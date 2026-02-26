<?php
/**
 * API لرفع ملفات إجابات الطلاب
 */

header('Content-Type: application/json; charset=utf-8');

// السماح بالوصول من أي مصدر (CORS)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/Database.php';

try {
    // التحقق من وجود ملف
    if (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
        throw new Exception('لم يتم رفع أي ملف');
    }
    
    $file = $_FILES['file'];
    $sessionId = $_POST['session_id'] ?? '';
    $questionId = $_POST['question_id'] ?? '';
    
    if (empty($sessionId) || empty($questionId)) {
        throw new Exception('بيانات غير مكتملة');
    }
    
    // التحقق من أخطاء الرفع
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'حجم الملف أكبر من الحد المسموح',
            UPLOAD_ERR_FORM_SIZE => 'حجم الملف أكبر من الحد المسموح',
            UPLOAD_ERR_PARTIAL => 'تم رفع جزء من الملف فقط',
            UPLOAD_ERR_NO_FILE => 'لم يتم رفع أي ملف',
            UPLOAD_ERR_NO_TMP_DIR => 'خطأ في الخادم',
            UPLOAD_ERR_CANT_WRITE => 'خطأ في الخادم',
            UPLOAD_ERR_EXTENSION => 'نوع الملف غير مسموح',
        ];
        throw new Exception($errorMessages[$file['error']] ?? 'خطأ في رفع الملف');
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // جلب إعدادات السؤال
    $stmt = $pdo->prepare("SELECT allowed_file_types, max_file_size, max_files FROM questions WHERE id = ?");
    $stmt->execute([$questionId]);
    $question = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $allowedTypes = $question['allowed_file_types'] ?? 'jpg,jpeg,png,pdf';
    $maxSize = ($question['max_file_size'] ?? 5) * 1024 * 1024; // تحويل إلى بايت
    $maxFiles = $question['max_files'] ?? 1;
    
    // التحقق من نوع الملف
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExtensions = array_map('trim', explode(',', strtolower($allowedTypes)));
    
    if (!in_array($extension, $allowedExtensions)) {
        throw new Exception('نوع الملف غير مسموح. الأنواع المسموحة: ' . $allowedTypes);
    }
    
    // التحقق من حجم الملف
    if ($file['size'] > $maxSize) {
        throw new Exception('حجم الملف أكبر من الحد المسموح (' . ($maxSize / 1024 / 1024) . ' ميجابايت)');
    }
    
    // التحقق من عدد الملفات المرفوعة مسبقاً
    $stmt = $pdo->prepare("SELECT file_paths FROM answers WHERE session_id = ? AND question_id = ?");
    $stmt->execute([$sessionId, $questionId]);
    $existingAnswer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $existingFiles = [];
    if ($existingAnswer && !empty($existingAnswer['file_paths'])) {
        $existingFiles = json_decode($existingAnswer['file_paths'], true) ?: [];
    }
    
    if (count($existingFiles) >= $maxFiles) {
        throw new Exception('لقد وصلت للحد الأقصى من الملفات المسموحة (' . $maxFiles . ' ملفات)');
    }
    
    // إنشاء مجلد الرفع إذا لم يكن موجوداً
    $uploadDir = '../student_uploads/' . date('Y/m');
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // توليد اسم فريد للملف
    $newFileName = 'answer_' . $sessionId . '_' . $questionId . '_' . time() . '_' . uniqid() . '.' . $extension;
    $uploadPath = $uploadDir . '/' . $newFileName;
    $relativePath = 'student_uploads/' . date('Y/m') . '/' . $newFileName;
    
    // نقل الملف
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new Exception('فشل في حفظ الملف');
    }
    
    // إضافة الملف الجديد للقائمة
    $existingFiles[] = [
        'path' => $relativePath,
        'name' => $file['name'],
        'size' => $file['size'],
        'type' => $extension,
        'uploaded_at' => date('Y-m-d H:i:s')
    ];
    
    // تحديث قاعدة البيانات
    if ($existingAnswer) {
        $stmt = $pdo->prepare("UPDATE answers SET file_paths = ?, uploaded_files = ?, answer_text = 'file_uploaded', updated_at = NOW() WHERE session_id = ? AND question_id = ?");
        $stmt->execute([json_encode($existingFiles), count($existingFiles), $sessionId, $questionId]);
    } else {
        // جلب session_id الفعلي
        $stmt = $pdo->prepare("SELECT id FROM sessions WHERE session_id = ?");
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$session) {
            throw new Exception('الجلسة غير موجودة');
        }
        
        $stmt = $pdo->prepare("INSERT INTO answers (session_id, question_id, student_answer, answer_text, file_paths, uploaded_files, is_correct, requires_manual_grading, answered_at) VALUES (?, ?, 'file_uploaded', 'file_uploaded', ?, ?, 0, 1, NOW())");
        $stmt->execute([$session['id'], $questionId, json_encode($existingFiles), count($existingFiles)]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'تم رفع الملف بنجاح',
        'file' => [
            'path' => $relativePath,
            'name' => $file['name'],
            'size' => $file['size'],
            'type' => $extension
        ],
        'total_files' => count($existingFiles),
        'max_files' => $maxFiles
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
