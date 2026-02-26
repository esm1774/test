<?php
/**
 * ملف إصلاح - إضافة دعم الصور للأسئلة
 */

session_start();
require_once 'config/Database.php';

echo "<!DOCTYPE html>
<html dir='rtl' lang='ar'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>إضافة دعم الصور للأسئلة</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #1a1a2e; color: white; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: rgba(255,255,255,0.1); padding: 30px; border-radius: 15px; }
        h1 { text-align: center; margin-bottom: 30px; }
        .step { background: rgba(0,0,0,0.3); padding: 15px; margin: 10px 0; border-radius: 8px; }
        .success { color: #4ade80; }
        .error { color: #f87171; }
        .info { color: #60a5fa; }
        .btn { display: inline-block; padding: 12px 25px; background: #4ade80; color: #000; text-decoration: none; border-radius: 8px; margin-top: 20px; }
    </style>
</head>
<body>
<div class='container'>
<h1>📷 إضافة دعم الصور للأسئلة</h1>";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // 1. إضافة عمود question_image إلى جدول questions
    echo "<div class='step'>";
    echo "<strong>1. إضافة عمود question_image...</strong><br>";
    
    try {
        $pdo->exec("ALTER TABLE questions ADD COLUMN question_image VARCHAR(500) DEFAULT NULL AFTER question_text");
        echo "<span class='success'>✅ تمت إضافة عمود question_image بنجاح</span>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "<span class='info'>ℹ️ العمود موجود مسبقاً</span>";
        } else {
            echo "<span class='error'>❌ خطأ: " . $e->getMessage() . "</span>";
        }
    }
    echo "</div>";
    
    // 2. إنشاء مجلد الرفع
    echo "<div class='step'>";
    echo "<strong>2. إنشاء مجلد رفع الصور...</strong><br>";
    
    $uploadDir = __DIR__ . '/uploads/questions';
    if (!is_dir($uploadDir)) {
        if (mkdir($uploadDir, 0755, true)) {
            echo "<span class='success'>✅ تم إنشاء مجلد uploads/questions</span>";
        } else {
            echo "<span class='error'>❌ فشل في إنشاء المجلد</span>";
        }
    } else {
        echo "<span class='info'>ℹ️ المجلد موجود مسبقاً</span>";
    }
    echo "</div>";
    
    // 3. إنشاء ملف .htaccess للحماية
    echo "<div class='step'>";
    echo "<strong>3. إنشاء ملف حماية .htaccess...</strong><br>";
    
    $htaccessContent = '# منع تنفيذ ملفات PHP في مجلد الرفع
<FilesMatch "\.php$">
    Order Allow,Deny
    Deny from all
</FilesMatch>

# السماح فقط بالصور
<FilesMatch "\.(jpg|jpeg|png|gif|webp)$">
    Order Allow,Deny
    Allow from all
</FilesMatch>';
    
    $htaccessPath = $uploadDir . '/.htaccess';
    if (file_put_contents($htaccessPath, $htaccessContent)) {
        echo "<span class='success'>✅ تم إنشاء ملف .htaccess للحماية</span>";
    } else {
        echo "<span class='error'>❌ فشل في إنشاء ملف .htaccess</span>";
    }
    echo "</div>";
    
    // 4. التحقق من هيكل جدول questions
    echo "<div class='step'>";
    echo "<strong>4. التحقق من هيكل جدول questions...</strong><br>";
    
    $stmt = $pdo->query("DESCRIBE questions");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<div style='background: rgba(0,0,0,0.3); padding: 10px; border-radius: 5px; margin-top: 10px;'>";
    echo "<strong>الأعمدة الموجودة:</strong><br>";
    echo implode(', ', $columns);
    echo "</div>";
    
    if (in_array('question_image', $columns)) {
        echo "<br><span class='success'>✅ عمود question_image موجود</span>";
    } else {
        echo "<br><span class='error'>❌ عمود question_image غير موجود!</span>";
    }
    echo "</div>";
    
    echo "<div class='step' style='background: #065f46; border: 2px solid #4ade80;'>";
    echo "<h3 style='margin: 0;'>✅ تم الإصلاح بنجاح!</h3>";
    echo "<p>الآن يمكنك رفع صور للأسئلة من لوحة التحكم.</p>";
    echo "</div>";
    
    echo "<div style='text-align: center;'>";
    echo "<a href='admin.php' class='btn'>🔙 العودة للوحة التحكم</a>";
    echo "<a href='index.php' class='btn' style='margin-right: 10px;'>🏠 الصفحة الرئيسية</a>";
    echo "</div>";
    
    echo "<div class='step' style='background: #7f1d1d; margin-top: 20px;'>";
    echo "<strong>⚠️ تنبيه أمني:</strong><br>";
    echo "احذف هذا الملف (fix_images.php) بعد الانتهاء من الإصلاح!";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='step' style='background: #7f1d1d;'>";
    echo "<strong>❌ خطأ:</strong> " . $e->getMessage();
    echo "</div>";
}

echo "</div></body></html>";
