<?php
/**
 * ملف الإصلاح والتحديث - الإصدار 2
 * يضيف جدول الاختبارات ويحدث هيكل قاعدة البيانات
 */

require_once 'config/Database.php';

$messages = [];
$errors = [];

try {
    $db = Database::getInstance()->getConnection();
    
    // 1. إنشاء جدول الاختبارات (exams)
    $sql = "CREATE TABLE IF NOT EXISTS exams (
        id INT PRIMARY KEY AUTO_INCREMENT,
        subject_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        num_questions INT DEFAULT 5,
        time_limit INT DEFAULT 0,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $db->exec($sql);
    $messages[] = "✅ تم إنشاء/التحقق من جدول exams";
    
    // 2. إضافة عمود exam_id إلى جدول questions
    try {
        $db->exec("ALTER TABLE questions ADD COLUMN exam_id INT NULL AFTER subject_id");
        $messages[] = "✅ تم إضافة عمود exam_id إلى جدول questions";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            $messages[] = "ℹ️ عمود exam_id موجود مسبقاً في جدول questions";
        }
    }
    
    // 3. إضافة Foreign Key لـ exam_id
    try {
        $db->exec("ALTER TABLE questions ADD FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE SET NULL");
        $messages[] = "✅ تم إضافة Foreign Key لـ exam_id";
    } catch (PDOException $e) {
        $messages[] = "ℹ️ Foreign Key موجود مسبقاً أو لم يتم إضافته";
    }
    
    // 4. التأكد من وجود جميع الأعمدة في جدول subjects
    $subjectColumns = [
        "is_active" => "BOOLEAN DEFAULT TRUE",
        "teacher_id" => "INT NULL",
        "num_questions" => "INT DEFAULT 5",
        "description" => "TEXT NULL"
    ];
    
    foreach ($subjectColumns as $column => $definition) {
        try {
            $db->exec("ALTER TABLE subjects ADD COLUMN $column $definition");
            $messages[] = "✅ تم إضافة عمود $column إلى جدول subjects";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                $messages[] = "ℹ️ عمود $column موجود مسبقاً في subjects";
            }
        }
    }
    
    // 5. التأكد من وجود جميع الأعمدة في جدول teachers
    $teacherColumns = [
        "full_name" => "VARCHAR(100) NOT NULL DEFAULT ''",
        "is_admin" => "BOOLEAN DEFAULT FALSE",
        "is_active" => "BOOLEAN DEFAULT TRUE"
    ];
    
    foreach ($teacherColumns as $column => $definition) {
        try {
            $db->exec("ALTER TABLE teachers ADD COLUMN $column $definition");
            $messages[] = "✅ تم إضافة عمود $column إلى جدول teachers";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                $messages[] = "ℹ️ عمود $column مو��ود مسبقاً في teachers";
            }
        }
    }
    
    // 6. نسخ البيانات من name إلى full_name إذا كان فارغاً
    try {
        $db->exec("UPDATE teachers SET full_name = name WHERE full_name = '' OR full_name IS NULL");
        $messages[] = "✅ تم تحديث أسماء المعلمين";
    } catch (PDOException $e) {
        // تجاهل إذا لم يوجد عمود name
    }
    
    // 7. التأكد من وجود جميع الأعمدة في جدول classes
    $classColumns = [
        "grade_level" => "INT DEFAULT 1",
        "description" => "TEXT NULL",
        "is_active" => "BOOLEAN DEFAULT TRUE"
    ];
    
    foreach ($classColumns as $column => $definition) {
        try {
            $db->exec("ALTER TABLE classes ADD COLUMN $column $definition");
            $messages[] = "✅ تم إضافة عمود $column إلى جدول classes";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                $messages[] = "ℹ️ عمود $column موجود مسبقاً في classes";
            }
        }
    }
    
    // 8. إضافة عمود exam_id إلى sessions
    try {
        $db->exec("ALTER TABLE sessions ADD COLUMN exam_id INT NULL AFTER subject_id");
        $messages[] = "✅ تم إضافة عمود exam_id إلى جدول sessions";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            $messages[] = "ℹ️ عمود exam_id موجود مسبقاً في sessions";
        }
    }
    
    // 9. تفعيل جميع المواد
    $db->exec("UPDATE subjects SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
    $messages[] = "✅ تم تفعيل جميع المواد";
    
    // 10. تفعيل جميع الفصول
    $db->exec("UPDATE classes SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
    $messages[] = "✅ تم تفعيل جميع الفصول";
    
    // 11. ربط المواد بالمعلم الأول إذا لم تكن مرتبطة
    $stmt = $db->query("SELECT id FROM teachers LIMIT 1");
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($teacher) {
        $db->exec("UPDATE subjects SET teacher_id = {$teacher['id']} WHERE teacher_id IS NULL OR teacher_id = 0");
        $messages[] = "✅ تم ربط المواد بالمعلم الأول";
    }
    
    // 12. إنشاء اختبارات افتراضية للمواد التي ليس لها اختبارات
    $stmt = $db->query("SELECT s.id, s.name FROM subjects s LEFT JOIN exams e ON s.id = e.subject_id WHERE e.id IS NULL");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($subjects as $subject) {
        $examTypes = ['اختبار الفترة الأولى', 'اختبار الفترة الثانية', 'الاختبار النهائي'];
        foreach ($examTypes as $examName) {
            $stmt = $db->prepare("INSERT INTO exams (subject_id, name, num_questions) VALUES (?, ?, 5)");
            $stmt->execute([$subject['id'], $examName]);
        }
        $messages[] = "✅ تم إنشاء اختبارات افتراضية للمادة: {$subject['name']}";
    }
    
    // عرض الجداول
    $messages[] = "";
    $messages[] = "📊 هيكل الجداول:";
    
    // جدول exams
    $stmt = $db->query("DESCRIBE exams");
    $messages[] = "\n🔹 جدول exams:";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $messages[] = "   - {$row['Field']}: {$row['Type']}";
    }
    
    // عرض الاختبارات الموجودة
    $stmt = $db->query("SELECT e.*, s.name as subject_name FROM exams e JOIN subjects s ON e.subject_id = s.id ORDER BY s.name, e.name");
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $messages[] = "\n📝 الاختبارات الموجودة:";
    foreach ($exams as $exam) {
        $active = $exam['is_active'] ? '✅' : '❌';
        $messages[] = "   $active {$exam['subject_name']} - {$exam['name']} ({$exam['num_questions']} سؤال)";
    }
    
    $success = true;
    
} catch (PDOException $e) {
    $errors[] = "❌ خطأ: " . $e->getMessage();
    $success = false;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تحديث قاعدة البيانات - الإصدار 2</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, sans-serif; 
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            padding: 20px;
            color: #fff;
        }
        .container { max-width: 800px; margin: 0 auto; }
        h1 { text-align: center; margin-bottom: 30px; color: #4ade80; }
        .card {
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            backdrop-filter: blur(10px);
        }
        .message { 
            padding: 10px; 
            margin: 5px 0; 
            border-radius: 8px;
            background: rgba(74, 222, 128, 0.1);
            border-right: 4px solid #4ade80;
        }
        .error { 
            background: rgba(239, 68, 68, 0.1);
            border-right-color: #ef4444;
        }
        .btn {
            display: inline-block;
            padding: 15px 30px;
            background: linear-gradient(135deg, #4ade80, #22c55e);
            color: #000;
            text-decoration: none;
            border-radius: 10px;
            font-weight: bold;
            margin: 10px;
        }
        .btn:hover { transform: scale(1.05); }
        .btn-danger { background: linear-gradient(135deg, #ef4444, #dc2626); color: #fff; }
        .links { text-align: center; margin-top: 30px; }
        pre { 
            white-space: pre-wrap; 
            font-family: inherit;
            line-height: 1.8;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 تحديث قاعدة البيانات - الإصدار 2</h1>
        
        <div class="card">
            <h2 style="margin-bottom: 20px;">📋 نتائج التحديث:</h2>
            <pre><?php 
                foreach ($messages as $msg) {
                    echo "<div class='message'>$msg</div>";
                }
                foreach ($errors as $err) {
                    echo "<div class='message error'>$err</div>";
                }
            ?></pre>
        </div>
        
        <?php if ($success): ?>
        <div class="card" style="text-align: center; background: rgba(74, 222, 128, 0.2);">
            <h2 style="color: #4ade80;">✅ تم التحديث بنجاح!</h2>
            <p style="margin-top: 10px;">يمكنك الآن استخدام النظام مع الميزات الجديدة</p>
        </div>
        <?php endif; ?>
        
        <div class="links">
            <a href="login.php" class="btn">🔐 تسجيل الدخول</a>
            <a href="index.php" class="btn">🏠 الصفحة الرئيسية</a>
            <a href="admin.php" class="btn">⚙️ لوحة التحكم</a>
        </div>
        
        <div class="card" style="background: rgba(239, 68, 68, 0.1); margin-top: 30px;">
            <h3 style="color: #ef4444;">⚠️ تنبيه أمني</h3>
            <p style="margin-top: 10px;">يرجى حذف هذا الملف (fix_v2.php) بعد الانتهاء من التحديث!</p>
        </div>
    </div>
</body>
</html>
