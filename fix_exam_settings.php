<?php
/**
 * إصلاح جدول الاختبارات - إضافة إعدادات جديدة
 */

require_once 'config/Database.php';

echo "<!DOCTYPE html>
<html dir='rtl' lang='ar'>
<head>
    <meta charset='UTF-8'>
    <title>إصلاح إعدادات الاختبارات</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; direction: rtl; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #667eea; }
        .success { color: green; padding: 10px; background: #e8f5e9; border-radius: 5px; margin: 10px 0; }
        .error { color: red; padding: 10px; background: #ffebee; border-radius: 5px; margin: 10px 0; }
        .info { color: #1976d2; padding: 10px; background: #e3f2fd; border-radius: 5px; margin: 10px 0; }
        a { color: #667eea; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔧 إصلاح إعدادات الاختبارات</h1>";

try {
    $db = Database::getInstance()->getConnection();
    
    // إضافة أعمدة جديدة لجدول exams
    $columns = [
        'show_result_to_student' => "TINYINT(1) DEFAULT 1 COMMENT 'السماح للطالب برؤية النتيجة'",
        'allow_multiple_attempts' => "TINYINT(1) DEFAULT 0 COMMENT 'السماح بالإجابة أكثر من مرة'",
        'max_attempts' => "INT DEFAULT 1 COMMENT 'الحد الأقصى للمحاولات'",
        'show_correct_answers' => "TINYINT(1) DEFAULT 0 COMMENT 'عرض الإجابات الصحيحة للطالب'",
        'shuffle_questions' => "TINYINT(1) DEFAULT 1 COMMENT 'ترتيب عشوائي للأسئلة'",
        'shuffle_options' => "TINYINT(1) DEFAULT 1 COMMENT 'ترتيب عشوائي للخيارات'",
        'time_limit' => "INT DEFAULT 0 COMMENT 'الحد الزمني بالدقائق (0 = بدون حد)'",
        'start_date' => "DATETIME NULL COMMENT 'تاريخ بداية الاختبار'",
        'end_date' => "DATETIME NULL COMMENT 'تاريخ نهاية الاختبار'",
        'instructions' => "TEXT NULL COMMENT 'تعليمات الاختبار'"
    ];
    
    foreach ($columns as $column => $definition) {
        try {
            // التحقق من وجود العمود
            $checkStmt = $db->query("SHOW COLUMNS FROM exams LIKE '$column'");
            if ($checkStmt->rowCount() == 0) {
                $db->exec("ALTER TABLE exams ADD COLUMN $column $definition");
                echo "<div class='success'>✅ تم إضافة عمود: $column</div>";
            } else {
                echo "<div class='info'>ℹ️ العمود موجود مسبقاً: $column</div>";
            }
        } catch (Exception $e) {
            echo "<div class='error'>❌ خطأ في إضافة $column: " . $e->getMessage() . "</div>";
        }
    }
    
    // إضافة عمود attempt_number لجدول sessions
    try {
        $checkStmt = $db->query("SHOW COLUMNS FROM sessions LIKE 'attempt_number'");
        if ($checkStmt->rowCount() == 0) {
            $db->exec("ALTER TABLE sessions ADD COLUMN attempt_number INT DEFAULT 1 COMMENT 'رقم المحاولة'");
            echo "<div class='success'>✅ تم إضافة عمود attempt_number لجدول sessions</div>";
        } else {
            echo "<div class='info'>ℹ️ العمود attempt_number موجود مسبقاً في sessions</div>";
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ خطأ: " . $e->getMessage() . "</div>";
    }
    
    // تحديث القيم الافتراضية للاختبارات الموجودة
    $db->exec("UPDATE exams SET show_result_to_student = 1 WHERE show_result_to_student IS NULL");
    $db->exec("UPDATE exams SET allow_multiple_attempts = 0 WHERE allow_multiple_attempts IS NULL");
    $db->exec("UPDATE exams SET max_attempts = 1 WHERE max_attempts IS NULL OR max_attempts = 0");
    $db->exec("UPDATE exams SET shuffle_questions = 1 WHERE shuffle_questions IS NULL");
    $db->exec("UPDATE exams SET shuffle_options = 1 WHERE shuffle_options IS NULL");
    
    echo "<div class='success'>✅ تم تحديث القيم الافتراضية للاختبارات الموجودة</div>";
    
    // عرض هيكل الجدول
    echo "<h3>📋 هيكل جدول exams:</h3>";
    echo "<table border='1' style='width:100%; border-collapse: collapse;'>";
    echo "<tr style='background:#667eea; color:white;'><th>العمود</th><th>النوع</th><th>الافتراضي</th></tr>";
    $columns = $db->query("SHOW COLUMNS FROM exams")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Default']}</td></tr>";
    }
    echo "</table>";
    
    echo "<br><div class='success'>
        <h3>✅ تم الإصلاح بنجاح!</h3>
        <p>الآن يمكنك:</p>
        <ul>
            <li>تحديد هل يرى الطالب نتيجته أم لا</li>
            <li>السماح بالإجابة أكثر من مرة أو مرة واحدة فقط</li>
            <li>تحديد عدد المحاولات المسموحة</li>
            <li>عرض الإجابات الصحيحة للطالب</li>
            <li>ترتيب عشوائي للأسئلة والخيارات</li>
            <li>تحديد وقت للاختبار</li>
        </ul>
    </div>";
    
    echo "<br><a href='admin.php'>← العودة للوحة التحكم</a>";
    echo " | <a href='index.php'>🏠 الصفحة الرئيسية</a>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ خطأ: " . $e->getMessage() . "</div>";
}

echo "</div></body></html>";
?>
