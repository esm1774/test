<?php
/**
 * ملف إصلاح لإضافة دعم رفع الملفات للأسئلة
 */

require_once 'config/Database.php';

echo "<!DOCTYPE html>
<html dir='rtl' lang='ar'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>إصلاح - دعم رفع الملفات</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f0f2f5; padding: 20px; direction: rtl; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #1a73e8; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #e7f3ff; color: #004085; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .btn { display: inline-block; padding: 10px 20px; background: #1a73e8; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
        .btn:hover { background: #1557b0; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; direction: ltr; text-align: left; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔧 إضافة دعم رفع الملفات للأسئلة</h1>";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $updates = [];
    
    // 1. إضافة أعمدة جديدة لجدول questions
    $questionColumns = [
        'allowed_file_types' => "VARCHAR(255) DEFAULT 'jpg,jpeg,png,pdf'",
        'max_file_size' => "INT DEFAULT 5",
        'max_files' => "INT DEFAULT 1",
        'file_upload_instructions' => "TEXT"
    ];
    
    foreach ($questionColumns as $column => $definition) {
        try {
            $pdo->exec("ALTER TABLE questions ADD COLUMN $column $definition");
            $updates[] = "✅ تم إضافة عمود $column إلى جدول questions";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                $updates[] = "ℹ️ العمود $column موجود مسبقاً في questions";
            } else {
                throw $e;
            }
        }
    }
    
    // 2. إضافة أعمدة جديدة لجدول answers
    $answerColumns = [
        'uploaded_files' => "TEXT",
        'file_paths' => "TEXT"
    ];
    
    foreach ($answerColumns as $column => $definition) {
        try {
            $pdo->exec("ALTER TABLE answers ADD COLUMN $column $definition");
            $updates[] = "✅ تم إضافة عمود $column إلى جدول answers";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                $updates[] = "ℹ️ العمود $column موجود مسبقاً في answers";
            } else {
                throw $e;
            }
        }
    }
    
    // 3. إنشاء مجلد رفع ملفات الطلاب
    $uploadDir = __DIR__ . '/student_uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
        $updates[] = "✅ تم إنشاء مجلد student_uploads";
    } else {
        $updates[] = "ℹ️ مجلد student_uploads موجود مسبقاً";
    }
    
    // 4. إنشاء ملف .htaccess لحماية المجلد
    $htaccessContent = "# حماية مجلد رفع ملفات الطلاب
Options -Indexes
<FilesMatch '\.(php|php5|phtml|phps)$'>
    Order Deny,Allow
    Deny from all
</FilesMatch>

# السماح بالوصول للصور والملفات المسموحة فقط
<FilesMatch '\.(jpg|jpeg|png|gif|pdf|doc|docx)$'>
    Order Allow,Deny
    Allow from all
</FilesMatch>
";
    
    file_put_contents($uploadDir . '/.htaccess', $htaccessContent);
    $updates[] = "✅ تم إنشاء ملف .htaccess للحماية";
    
    // 5. تحديث question_type لإضافة نوع file_upload
    try {
        $pdo->exec("ALTER TABLE questions MODIFY COLUMN question_type ENUM('multiple_choice', 'true_false', 'fill_blank', 'matching', 'short_answer', 'essay', 'file_upload') DEFAULT 'multiple_choice'");
        $updates[] = "✅ تم إضافة نوع السؤال 'file_upload' إلى question_type";
    } catch (PDOException $e) {
        $updates[] = "ℹ️ نوع السؤال file_upload قد يكون موجوداً مسبقاً";
    }
    
    // عرض النتائج
    echo "<div class='success'><strong>✅ تم الإصلاح بنجاح!</strong></div>";
    
    echo "<h3>📋 التحديثات:</h3>";
    foreach ($updates as $update) {
        $class = strpos($update, '✅') !== false ? 'success' : 'info';
        echo "<div class='$class'>$update</div>";
    }
    
    // عرض هيكل الجداول المحدثة
    echo "<h3>📊 هيكل جدول questions (الأعمدة الجديدة):</h3>";
    echo "<pre>";
    $stmt = $pdo->query("DESCRIBE questions");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $newColumns = ['allowed_file_types', 'max_file_size', 'max_files', 'file_upload_instructions'];
    foreach ($columns as $col) {
        if (in_array($col['Field'], $newColumns)) {
            echo $col['Field'] . " - " . $col['Type'] . " - " . ($col['Null'] === 'YES' ? 'NULL' : 'NOT NULL') . "\n";
        }
    }
    echo "</pre>";
    
    echo "<h3>📊 هيكل جدول answers (الأعمدة الجديدة):</h3>";
    echo "<pre>";
    $stmt = $pdo->query("DESCRIBE answers");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $newColumns = ['uploaded_files', 'file_paths'];
    foreach ($columns as $col) {
        if (in_array($col['Field'], $newColumns)) {
            echo $col['Field'] . " - " . $col['Type'] . " - " . ($col['Null'] === 'YES' ? 'NULL' : 'NOT NULL') . "\n";
        }
    }
    echo "</pre>";
    
    echo "<div class='info'>
        <h4>📁 أنواع الملفات المسموحة افتراضياً:</h4>
        <ul>
            <li><strong>صور:</strong> JPG, JPEG, PNG, GIF</li>
            <li><strong>مستندات:</strong> PDF, DOC, DOCX</li>
        </ul>
        <p><strong>الحد الأقصى للحجم:</strong> 5 ميجابايت</p>
        <p><strong>عدد الملفات:</strong> 1-5 ملفات حسب إعدادات السؤال</p>
    </div>";
    
    echo "<a href='admin.php' class='btn'>🔙 العودة للوحة التحكم</a>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ حدث خطأ: " . $e->getMessage() . "</div>";
}

echo "</div></body></html>";
?>
