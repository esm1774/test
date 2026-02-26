<?php
/**
 * ملف إصلاح - إضافة أعمدة جدولة الاختبار
 */

require_once 'config/Database.php';

echo "<!DOCTYPE html>
<html dir='rtl' lang='ar'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>إصلاح جدولة الاختبارات</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f0f2f5; padding: 20px; direction: rtl; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #1a73e8; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #e7f3ff; color: #004085; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .btn { display: inline-block; padding: 10px 20px; background: #1a73e8; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: right; }
        th { background: #f8f9fa; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🗓️ إصلاح جدولة الاختبارات</h1>";

try {
    $db = Database::getInstance()->getConnection();
    
    // الأعمدة المطلوب إضافتها
    $columns = [
        'is_scheduled' => "ALTER TABLE exams ADD COLUMN is_scheduled TINYINT(1) DEFAULT 0",
        'start_datetime' => "ALTER TABLE exams ADD COLUMN start_datetime DATETIME NULL",
        'end_datetime' => "ALTER TABLE exams ADD COLUMN end_datetime DATETIME NULL",
        'timezone' => "ALTER TABLE exams ADD COLUMN timezone VARCHAR(50) DEFAULT 'Asia/Riyadh'",
        'early_access_minutes' => "ALTER TABLE exams ADD COLUMN early_access_minutes INT DEFAULT 5",
        'late_submission_minutes' => "ALTER TABLE exams ADD COLUMN late_submission_minutes INT DEFAULT 0",
        'show_countdown' => "ALTER TABLE exams ADD COLUMN show_countdown TINYINT(1) DEFAULT 1",
        'auto_submit' => "ALTER TABLE exams ADD COLUMN auto_submit TINYINT(1) DEFAULT 1"
    ];
    
    // التحقق من الأعمدة الموجودة
    $stmt = $db->query("DESCRIBE exams");
    $existingColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $added = [];
    $skipped = [];
    
    foreach ($columns as $column => $sql) {
        if (!in_array($column, $existingColumns)) {
            try {
                $db->exec($sql);
                $added[] = $column;
            } catch (Exception $e) {
                // تجاهل إذا كان العمود موجود
            }
        } else {
            $skipped[] = $column;
        }
    }
    
    if (count($added) > 0) {
        echo "<div class='success'>✅ تم إضافة الأعمدة التالية: " . implode(', ', $added) . "</div>";
    }
    
    if (count($skipped) > 0) {
        echo "<div class='info'>ℹ️ الأعمدة التالية موجودة مسبقاً: " . implode(', ', $skipped) . "</div>";
    }
    
    // عرض هيكل الجدول بعد التحديث
    echo "<h3>📋 هيكل جدول exams بعد التحديث:</h3>";
    echo "<table><tr><th>العمود</th><th>النوع</th><th>الافتراضي</th></tr>";
    
    $stmt = $db->query("DESCRIBE exams");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $col) {
        $highlight = in_array($col['Field'], ['is_scheduled', 'start_datetime', 'end_datetime', 'timezone', 'early_access_minutes', 'late_submission_minutes', 'show_countdown', 'auto_submit']) ? 'style="background:#d4edda;"' : '';
        echo "<tr $highlight><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Default']}</td></tr>";
    }
    echo "</table>";
    
    echo "<div class='success'>
        <h3>✅ تم الإصلاح بنجاح!</h3>
        <p>الآن يمكنك جدولة الاختبارات بتاريخ ووقت محددين.</p>
    </div>";
    
    echo "<a href='admin.php' class='btn'>🔙 العودة للوحة التحكم</a>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ خطأ: " . $e->getMessage() . "</div>";
}

echo "</div></body></html>";
?>
