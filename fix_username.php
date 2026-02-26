<?php
/**
 * إصلاح مشكلة عمود username في جدول teachers
 */

require_once 'config/Database.php';

echo "<!DOCTYPE html>
<html lang='ar' dir='rtl'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>إصلاح جدول المعلمين</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f0f2f5; min-height: 100vh; padding: 30px; }
        .container { max-width: 800px; margin: 0 auto; background: white; border-radius: 15px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-bottom: 20px; }
        .step { padding: 15px; margin: 10px 0; border-radius: 10px; }
        .step.success { background: #d1fae5; color: #059669; }
        .step.error { background: #fee2e2; color: #dc2626; }
        .step.info { background: #dbeafe; color: #1d4ed8; }
        pre { background: #f1f5f9; padding: 15px; border-radius: 8px; margin: 10px 0; overflow-x: auto; font-size: 12px; }
        .btn { display: inline-block; padding: 12px 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 10px; margin-top: 20px; }
    </style>
</head>
<body>
<div class='container'>
<h1>🔧 إصلاح جدول المعلمين</h1>";

try {
    $db = Database::getInstance()->getConnection();
    
    // 1. عرض هيكل جدول teachers الحالي
    echo "<div class='step info'>📋 <strong>الخطوة 1:</strong> فحص هيكل جدول teachers...</div>";
    
    $stmt = $db->query("DESCRIBE teachers");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<pre>";
    echo "الأعمدة الحالية:\n";
    echo str_pad("العمود", 20) . str_pad("النوع", 25) . str_pad("Null", 10) . str_pad("Key", 10) . "Default\n";
    echo str_repeat("-", 80) . "\n";
    foreach ($columns as $col) {
        echo str_pad($col['Field'], 20);
        echo str_pad($col['Type'], 25);
        echo str_pad($col['Null'], 10);
        echo str_pad($col['Key'], 10);
        echo ($col['Default'] ?? 'NULL') . "\n";
    }
    echo "</pre>";
    
    // 2. التحقق من وجود عمود username
    $hasUsername = false;
    $hasFullName = false;
    foreach ($columns as $col) {
        if ($col['Field'] === 'username') $hasUsername = true;
        if ($col['Field'] === 'full_name') $hasFullName = true;
    }
    
    // 3. إصلاح عمود username
    if ($hasUsername) {
        echo "<div class='step info'>📋 <strong>الخطوة 2:</strong> إصلاح عمود username...</div>";
        
        // تحديث قيم username الفارغة
        $db->exec("UPDATE teachers SET username = CONCAT('teacher_', id) WHERE username IS NULL OR username = ''");
        echo "<div class='step success'>✅ تم تحديث قيم username الفارغة</div>";
        
        // إزالة قيد UNIQUE من username إذا كان موجوداً
        try {
            $db->exec("ALTER TABLE teachers DROP INDEX username");
            echo "<div class='step success'>✅ تم إزالة قيد UNIQUE من username</div>";
        } catch (Exception $e) {
            echo "<div class='step info'>ℹ️ قيد UNIQUE غير موجود أو تم إزالته مسبقاً</div>";
        }
        
        // جعل username يقبل NULL
        try {
            $db->exec("ALTER TABLE teachers MODIFY COLUMN username VARCHAR(100) NULL DEFAULT NULL");
            echo "<div class='step success'>✅ تم جعل username يقبل NULL</div>";
        } catch (Exception $e) {
            echo "<div class='step error'>❌ خطأ في تعديل username: " . $e->getMessage() . "</div>";
        }
    } else {
        echo "<div class='step success'>✅ عمود username غير موجود - لا حاجة للإصلاح</div>";
    }
    
    // 4. التأكد من وجود عمود full_name
    if (!$hasFullName) {
        echo "<div class='step info'>📋 <strong>الخطوة 3:</strong> إضافة عمود full_name...</div>";
        
        try {
            $db->exec("ALTER TABLE teachers ADD COLUMN full_name VARCHAR(255) NULL AFTER id");
            echo "<div class='step success'>✅ تم إضافة عمود full_name</div>";
            
            // نسخ البيانات من name إلى full_name إذا كان موجوداً
            $hasName = false;
            foreach ($columns as $col) {
                if ($col['Field'] === 'name') $hasName = true;
            }
            
            if ($hasName) {
                $db->exec("UPDATE teachers SET full_name = name WHERE full_name IS NULL OR full_name = ''");
                echo "<div class='step success'>✅ تم نسخ البيانات من name إلى full_name</div>";
            }
        } catch (Exception $e) {
            echo "<div class='step info'>ℹ️ عمود full_name موجود مسبقاً</div>";
        }
    } else {
        echo "<div class='step success'>✅ عمود full_name موجود</div>";
    }
    
    // 5. إضافة عمود is_admin إذا لم يكن موجوداً
    $hasIsAdmin = false;
    foreach ($columns as $col) {
        if ($col['Field'] === 'is_admin') $hasIsAdmin = true;
    }
    
    if (!$hasIsAdmin) {
        try {
            $db->exec("ALTER TABLE teachers ADD COLUMN is_admin TINYINT(1) DEFAULT 0");
            echo "<div class='step success'>✅ تم إضافة عمود is_admin</div>";
        } catch (Exception $e) {
            echo "<div class='step info'>ℹ️ عمود is_admin موجود مسبقاً</div>";
        }
    }
    
    // 6. عرض هيكل الجدول بعد الإصلاح
    echo "<div class='step info'>📋 <strong>الخطوة 4:</strong> التحقق من هيكل الجدول بعد الإصلاح...</div>";
    
    $stmt = $db->query("DESCRIBE teachers");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<pre>";
    echo "الأعمدة بعد الإصلاح:\n";
    echo str_pad("العمود", 20) . str_pad("النوع", 25) . str_pad("Null", 10) . str_pad("Key", 10) . "Default\n";
    echo str_repeat("-", 80) . "\n";
    foreach ($columns as $col) {
        echo str_pad($col['Field'], 20);
        echo str_pad($col['Type'], 25);
        echo str_pad($col['Null'], 10);
        echo str_pad($col['Key'], 10);
        echo ($col['Default'] ?? 'NULL') . "\n";
    }
    echo "</pre>";
    
    // 7. عرض المعلمين الحاليين
    echo "<div class='step info'>📋 <strong>الخطوة 5:</strong> عرض المعلمين الحاليين...</div>";
    
    $stmt = $db->query("SELECT * FROM teachers");
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<pre>";
    echo "المعلمين (" . count($teachers) . "):\n";
    echo str_repeat("-", 80) . "\n";
    foreach ($teachers as $teacher) {
        echo "ID: " . $teacher['id'];
        echo " | الاسم: " . ($teacher['full_name'] ?? $teacher['name'] ?? 'غير محدد');
        echo " | البريد: " . ($teacher['email'] ?? 'غير محدد');
        echo " | مدير: " . (($teacher['is_admin'] ?? 0) ? 'نعم' : 'لا');
        echo "\n";
    }
    echo "</pre>";
    
    echo "<div class='step success'>✅ <strong>تم الإصلاح بنجاح!</strong></div>";
    
} catch (Exception $e) {
    echo "<div class='step error'>❌ حدث خطأ: " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "
<br>
<a href='teachers.php' class='btn'>👥 الذهاب لصفحة المعلمين</a>
<a href='admin.php' class='btn' style='margin-right: 10px;'>⚙️ لوحة التحكم</a>
<br><br>
<p style='color: #666; margin-top: 20px;'>⚠️ <strong>مهم:</strong> احذف هذا الملف بعد الإصلاح (fix_username.php)</p>
</div>
</body>
</html>";
?>
