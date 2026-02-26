<?php
/**
 * ملف اختبار وتشخيص
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>اختبار التشخيص</h1>";

// 1. التحقق من وجود الملفات
$files = [
    'includes/admin_header.php',
    'includes/admin_actions.php',
    'includes/admin_questions.php',
    'includes/admin_exams.php',
    'includes/admin_subjects.php',
    'includes/admin_classes.php',
    'includes/admin_scripts.php',
    'includes/responsive_header.php',
    'config/Database.php'
];

echo "<h2>التحقق من الملفات:</h2>";
echo "<ul>";
foreach ($files as $file) {
    if (file_exists($file)) {
        echo "<li style='color:green'>✅ $file - موجود</li>";
    } else {
        echo "<li style='color:red'>❌ $file - غير موجود</li>";
    }
}
echo "</ul>";

// 2. التحقق من الاتصال بقاعدة البيانات
echo "<h2>اختبار قاعدة البيانات:</h2>";
try {
    require_once 'config/Database.php';
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    echo "<p style='color:green'>✅ تم الاتصال بقاعدة البيانات بنجاح</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>❌ خطأ في الاتصال: " . $e->getMessage() . "</p>";
}

// 3. التحقق من الجلسة
echo "<h2>اختبار الجلسة:</h2>";
session_start();
if (isset($_SESSION['teacher_id'])) {
    echo "<p style='color:green'>✅ الجلسة نشطة - Teacher ID: " . $_SESSION['teacher_id'] . "</p>";
} else {
    echo "<p style='color:orange'>⚠️ لا توجد جلسة نشطة</p>";
}

echo "<hr>";
echo "<p><a href='admin.php'>العودة لـ admin.php القديم</a></p>";
echo "<p><a href='admin_new.php'>تجربة admin_new.php</a></p>";
?>
