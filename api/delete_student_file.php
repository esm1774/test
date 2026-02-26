<?php
/**
 * API لحذف ملفات إجابات الطلاب
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/Database.php';

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $sessionId = $data['session_id'] ?? '';
    $questionId = $data['question_id'] ?? '';
    $filePath = $data['file_path'] ?? '';
    
    if (empty($sessionId) || empty($questionId) || empty($filePath)) {
        throw new Exception('بيانات غير مكتملة');
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // جلب الإجابة الحالية
    $stmt = $pdo->prepare("SELECT file_paths FROM answers WHERE session_id = ? AND question_id = ?");
    $stmt->execute([$sessionId, $questionId]);
    $answer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$answer || empty($answer['file_paths'])) {
        throw new Exception('لا توجد ملفات لحذفها');
    }
    
    $files = json_decode($answer['file_paths'], true) ?: [];
    
    // البحث عن الملف وحذفه
    $found = false;
    $newFiles = [];
    foreach ($files as $file) {
        if ($file['path'] === $filePath) {
            // حذف الملف من الخادم
            $fullPath = '../' . $filePath;
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
            $found = true;
        } else {
            $newFiles[] = $file;
        }
    }
    
    if (!$found) {
        throw new Exception('الملف غير موجود');
    }
    
    // تحديث قاعدة البيانات
    $stmt = $pdo->prepare("UPDATE answers SET file_paths = ?, uploaded_files = ?, updated_at = NOW() WHERE session_id = ? AND question_id = ?");
    $stmt->execute([json_encode($newFiles), count($newFiles), $sessionId, $questionId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'تم حذف الملف بنجاح',
        'remaining_files' => count($newFiles)
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
