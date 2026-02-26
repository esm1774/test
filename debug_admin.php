<?php
/**
 * ملف تشخيص تفصيلي لـ admin_new.php
 * يختبر كل ملف على حدة ويعرض الأخطاء
 */

// تفعيل عرض جميع الأخطاء
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

echo "<!DOCTYPE html>
<html dir='rtl' lang='ar'>
<head>
    <meta charset='UTF-8'>
    <title>تشخيص تفصيلي</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; direction: rtl; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
        .test { padding: 15px; margin: 10px 0; border-radius: 8px; border: 1px solid #ddd; }
        .success { background: #d4edda; border-color: #28a745; }
        .error { background: #f8d7da; border-color: #dc3545; }
        .warning { background: #fff3cd; border-color: #ffc107; }
        .info { background: #d1ecf1; border-color: #17a2b8; }
        pre { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 5px; overflow-x: auto; font-size: 12px; white-space: pre-wrap; word-wrap: break-word; }
        .btn { display: inline-block; padding: 10px 20px; background: #4CAF50; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn-danger { background: #dc3545; }
        code { background: #e9ecef; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
<div class='container'>
<h1>🔍 تشخيص تفصيلي للملفات</h1>";

$errors = [];
$step = 1;

// الخطوة 1: التحقق من وجود الملفات
echo "<div class='test info'><strong>الخطوة {$step}: التحقق من وجود الملفات</strong></div>";
$step++;

$files = [
    'admin_new.php' => __DIR__ . '/admin_new.php',
    'includes/admin_header.php' => __DIR__ . '/includes/admin_header.php',
    'includes/admin_actions.php' => __DIR__ . '/includes/admin_actions.php',
    'includes/admin_questions.php' => __DIR__ . '/includes/admin_questions.php',
    'includes/admin_exams.php' => __DIR__ . '/includes/admin_exams.php',
    'includes/admin_subjects.php' => __DIR__ . '/includes/admin_subjects.php',
    'includes/admin_classes.php' => __DIR__ . '/includes/admin_classes.php',
    'includes/admin_scripts.php' => __DIR__ . '/includes/admin_scripts.php',
    'includes/responsive_header.php' => __DIR__ . '/includes/responsive_header.php',
    'config/Database.php' => __DIR__ . '/config/Database.php',
];

foreach ($files as $name => $path) {
    if (file_exists($path)) {
        echo "<div class='test success'>✅ {$name} - موجود (" . filesize($path) . " bytes)</div>";
    } else {
        echo "<div class='test error'>❌ {$name} - غير موجود!</div>";
        $errors[] = "الملف {$name} غير موجود";
    }
}

// الخطوة 2: التحقق من صحة PHP syntax لكل ملف
echo "<div class='test info'><strong>الخطوة {$step}: فحص أخطاء PHP في كل ملف</strong></div>";
$step++;

foreach ($files as $name => $path) {
    if (file_exists($path)) {
        $output = [];
        $return = 0;
        exec("php -l " . escapeshellarg($path) . " 2>&1", $output, $return);
        $result = implode("\n", $output);
        
        if ($return === 0 || strpos($result, 'No syntax errors') !== false) {
            echo "<div class='test success'>✅ {$name} - لا توجد أخطاء syntax</div>";
        } else {
            echo "<div class='test error'>❌ {$name} - خطأ syntax:<br><pre>{$result}</pre></div>";
            $errors[] = "خطأ syntax في {$name}";
        }
    }
}

// الخطوة 3: اختبار الاتصال بقاعدة البيانات
echo "<div class='test info'><strong>الخطوة {$step}: اختبار الاتصال بقاعدة البيانات</strong></div>";
$step++;

try {
    require_once __DIR__ . '/config/Database.php';
    $database = new Database();
    $pdo = $database->getConnection();
    echo "<div class='test success'>✅ تم الاتصال بقاعدة البيانات بنجاح</div>";
} catch (Exception $e) {
    echo "<div class='test error'>❌ فشل الاتصال: " . htmlspecialchars($e->getMessage()) . "</div>";
    $errors[] = "فشل الاتصال بقاعدة البيانات";
}

// الخطوة 4: اختبار الجلسة
echo "<div class='test info'><strong>الخطوة {$step}: اختبار الجلسة</strong></div>";
$step++;

if (isset($_SESSION['teacher_id'])) {
    echo "<div class='test success'>✅ الجلسة نشطة - teacher_id: " . $_SESSION['teacher_id'] . "</div>";
} else {
    echo "<div class='test warning'>⚠️ لا توجد جلسة نشطة - سيتم إنشاء جلسة تجريبية</div>";
    
    // محاولة جلب أول معلم
    if (isset($pdo)) {
        try {
            $stmt = $pdo->query("SELECT id, COALESCE(full_name, name, 'معلم') as name, COALESCE(is_admin, 0) as is_admin FROM teachers LIMIT 1");
            $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($teacher) {
                $_SESSION['teacher_id'] = $teacher['id'];
                $_SESSION['teacher_name'] = $teacher['name'];
                $_SESSION['is_admin'] = $teacher['is_admin'];
                echo "<div class='test success'>✅ تم إنشاء جلسة تجريبية للمعلم: " . htmlspecialchars($teacher['name']) . "</div>";
            } else {
                echo "<div class='test error'>❌ لا يوجد معلمين في قاعدة البيانات</div>";
                $errors[] = "لا يوجد معلمين";
            }
        } catch (Exception $e) {
            echo "<div class='test error'>❌ خطأ في جلب المعلم: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}

// الخطوة 5: اختبار تضمين كل ملف على حدة
echo "<div class='test info'><strong>الخطوة {$step}: اختبار تضمين كل ملف</strong></div>";
$step++;

// تخزين المتغيرات المطلوبة
$currentPage = 'admin';
$isAdmin = isset($_SESSION['is_admin']) ? $_SESSION['is_admin'] : 0;
$teacherId = isset($_SESSION['teacher_id']) ? $_SESSION['teacher_id'] : 0;
$teacherName = isset($_SESSION['teacher_name']) ? $_SESSION['teacher_name'] : 'معلم';

// اختبار كل ملف
$testFiles = [
    'admin_header.php',
    'admin_actions.php',
    'admin_questions.php',
    'admin_exams.php',
    'admin_subjects.php',
    'admin_classes.php',
    'admin_scripts.php',
];

foreach ($testFiles as $file) {
    $path = __DIR__ . '/includes/' . $file;
    if (file_exists($path)) {
        try {
            ob_start();
            $includeResult = @include_once $path;
            $output = ob_get_clean();
            
            $lastError = error_get_last();
            if ($lastError && $lastError['type'] === E_ERROR) {
                echo "<div class='test error'>❌ {$file} - خطأ: " . htmlspecialchars($lastError['message']) . "</div>";
                $errors[] = "خطأ في {$file}";
            } else {
                $size = strlen($output);
                echo "<div class='test success'>✅ {$file} - تم تضمينه بنجاح (الناتج: {$size} حرف)</div>";
            }
        } catch (Throwable $e) {
            echo "<div class='test error'>❌ {$file} - استثناء: " . htmlspecialchars($e->getMessage()) . "<br>السطر: " . $e->getLine() . "</div>";
            $errors[] = "استثناء في {$file}";
        }
    }
}

// الخطوة 6: محاولة تشغيل admin_new.php مع التقاط الأخطاء
echo "<div class='test info'><strong>الخطوة {$step}: محاولة تشغيل admin_new.php</strong></div>";
$step++;

echo "<div class='test warning'>
    <p>لمحاولة تشغيل الملف مع عرض الأخطاء، استخدم الرابط التالي:</p>
    <a href='admin_new.php?debug=1' class='btn' target='_blank'>🚀 فتح admin_new.php مع التصحيح</a>
</div>";

// ملخص
echo "<div class='test info'><strong>📋 ملخص التشخيص</strong></div>";

if (empty($errors)) {
    echo "<div class='test success'>
        <h3>✅ جميع الاختبارات نجحت!</h3>
        <p>جرب فتح الملف مباشرة:</p>
        <a href='admin_new.php' class='btn'>فتح admin_new.php</a>
    </div>";
} else {
    echo "<div class='test error'>
        <h3>❌ توجد " . count($errors) . " مشكلة:</h3>
        <ul>";
    foreach ($errors as $error) {
        echo "<li>{$error}</li>";
    }
    echo "</ul></div>";
}

// عرض محتوى admin_new.php
echo "<div class='test info'><strong>📄 محتوى admin_new.php</strong></div>";
$adminContent = file_get_contents(__DIR__ . '/admin_new.php');
echo "<pre>" . htmlspecialchars($adminContent) . "</pre>";

// عرض محتوى admin_header.php (أول 100 سطر)
echo "<div class='test info'><strong>📄 أول 50 سطر من admin_header.php</strong></div>";
if (file_exists(__DIR__ . '/includes/admin_header.php')) {
    $headerContent = file_get_contents(__DIR__ . '/includes/admin_header.php');
    $lines = explode("\n", $headerContent);
    $first50 = implode("\n", array_slice($lines, 0, 50));
    echo "<pre>" . htmlspecialchars($first50) . "</pre>";
}

echo "
<div style='margin-top: 20px; text-align: center;'>
    <a href='admin.php' class='btn'>العودة لـ admin.php القديم</a>
    <a href='index.php' class='btn'>الصفحة الرئيسية</a>
</div>
</div>
</body>
</html>";
?>
