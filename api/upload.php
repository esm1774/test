<?php
/**
 * API لرفع الصور
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول أولاً']);
    exit;
}

// التحقق من وجود ملف
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'حجم الملف أكبر من المسموح به',
        UPLOAD_ERR_FORM_SIZE => 'حجم الملف أكبر من المسموح به في النموذج',
        UPLOAD_ERR_PARTIAL => 'تم رفع جزء من الملف فقط',
        UPLOAD_ERR_NO_FILE => 'لم يتم اختيار ملف',
        UPLOAD_ERR_NO_TMP_DIR => 'مجلد الملفات المؤقتة غير موجود',
        UPLOAD_ERR_CANT_WRITE => 'فشل في كتابة الملف',
        UPLOAD_ERR_EXTENSION => 'امتداد الملف غير مسموح'
    ];
    $errorCode = $_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE;
    $message = $errors[$errorCode] ?? 'حدث خطأ غير معروف';
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

$file = $_FILES['image'];

// التحقق من نوع الملف
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'نوع الملف غير مسموح. يُسمح فقط بـ JPG, PNG, GIF, WEBP']);
    exit;
}

// التحقق من حجم الملف (5MB كحد أقصى)
$maxSize = 5 * 1024 * 1024; // 5MB
if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'حجم الملف أكبر من 5 ميجابايت']);
    exit;
}

// إنشاء مجلد الرفع إذا لم يكن موجوداً
$uploadDir = '../uploads/questions/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// إنشاء اسم فريد للملف
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$newFileName = 'q_' . time() . '_' . uniqid() . '.' . strtolower($extension);
$uploadPath = $uploadDir . $newFileName;

// رفع الملف
if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
    // إرجاع المسار النسبي للملف
    $relativePath = 'uploads/questions/' . $newFileName;
    echo json_encode([
        'success' => true, 
        'message' => 'تم رفع الصورة بنجاح',
        'path' => $relativePath,
        'url' => $relativePath
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'فشل في رفع الملف']);
}
