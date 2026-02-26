<?php
/**
 * إصلاح شامل لقاعدة البيانات - الإصدار 4
 * يحدث هيكل قاعدة البيانات لدعم أنواع الأسئلة المتعددة والدرجات
 */

require_once 'config/Database.php';
session_start();

$messages = [];
$errors = [];

try {
    $db = Database::getInstance()->getConnection();
    
    $messages[] = "🔧 بدء تحديث قاعدة البيانات...";
    
    // 1. التأكد من وجود جدول exams
    $messages[] = "";
    $messages[] = "📋 1. التحقق من جدول الاختبارات (exams)...";
    
    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS exams (
                id INT PRIMARY KEY AUTO_INCREMENT,
                subject_id INT NOT NULL,
                name VARCHAR(255) NOT NULL,
                total_score DECIMAL(5,2) DEFAULT 100,
                num_questions INT DEFAULT 10,
                time_limit INT DEFAULT 30,
                pass_score INT DEFAULT 60,
                is_active BOOLEAN DEFAULT TRUE,
                shuffle_questions BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $messages[] = "✅ جدول exams جاهز";
    } catch (Exception $e) {
        $messages[] = "ℹ️ جدول exams: " . $e->getMessage();
    }
    
    // إضافة أعمدة مفقودة لجدول exams
    $examColumns = [
        'total_score' => 'DECIMAL(5,2) DEFAULT 100',
        'pass_score' => 'INT DEFAULT 60',
        'shuffle_questions' => 'BOOLEAN DEFAULT TRUE'
    ];
    
    foreach ($examColumns as $col => $def) {
        try {
            $db->exec("ALTER TABLE exams ADD COLUMN $col $def");
            $messages[] = "✅ تمت إضافة $col إلى exams";
        } catch (Exception $e) {
            // موجود مسبقاً
        }
    }
    
    // 2. إزالة القيود الأجنبية القديمة من جدول questions
    $messages[] = "";
    $messages[] = "📋 2. تحديث قيود جدول الأسئلة (questions)...";
    
    $stmt = $db->query("
        SELECT CONSTRAINT_NAME 
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'questions' 
        AND COLUMN_NAME = 'subject_id' 
        AND REFERENCED_TABLE_NAME IS NOT NULL
    ");
    $constraints = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($constraints as $constraint) {
        try {
            $db->exec("ALTER TABLE questions DROP FOREIGN KEY `$constraint`");
            $messages[] = "✅ تم إزالة القيد: $constraint";
        } catch (Exception $e) {
            // تجاهل
        }
    }
    
    // 3. جعل subject_id اختياري
    try {
        $db->exec("ALTER TABLE questions MODIFY COLUMN subject_id INT NULL");
        $messages[] = "✅ تم جعل subject_id اختياري";
    } catch (Exception $e) {
        // تجاهل
    }
    
    // 4. إضافة جميع الأعمدة المطلوبة لجدول questions
    $messages[] = "";
    $messages[] = "📋 3. إضافة الأعمدة الجديدة لجدول الأسئلة...";
    
    $questionColumns = [
        'exam_id' => 'INT NULL',
        'question_type' => "ENUM('multiple_choice', 'true_false', 'fill_blank', 'matching', 'short_answer', 'essay') DEFAULT 'multiple_choice'",
        'num_options' => 'INT DEFAULT 4',
        'option_a' => 'TEXT NULL',
        'option_b' => 'TEXT NULL',
        'option_c' => 'TEXT NULL',
        'option_d' => 'TEXT NULL',
        'option_e' => 'TEXT NULL',
        'option_f' => 'TEXT NULL',
        'correct_answer' => 'VARCHAR(10) NULL',
        'correct_answer_text' => 'TEXT NULL',
        'matching_pairs' => 'TEXT NULL',
        'points' => 'DECIMAL(5,2) DEFAULT 1',
        'explanation' => 'TEXT NULL',
        'requires_manual_grading' => 'BOOLEAN DEFAULT FALSE',
        'difficulty' => "ENUM('easy', 'medium', 'hard') DEFAULT 'medium'"
    ];
    
    foreach ($questionColumns as $col => $def) {
        try {
            $db->exec("ALTER TABLE questions ADD COLUMN $col $def");
            $messages[] = "✅ تمت إضافة عمود: $col";
        } catch (Exception $e) {
            // موجود مسبقاً - ربما نحتاج تعديله
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                // العمود موجود
            }
        }
    }
    
    // 5. تحديث جدول sessions
    $messages[] = "";
    $messages[] = "📋 4. تحديث جدول الجلسات (sessions)...";
    
    $sessionColumns = [
        'exam_id' => 'INT NULL',
        'needs_grading' => 'BOOLEAN DEFAULT FALSE',
        'is_graded' => 'BOOLEAN DEFAULT FALSE',
        'graded_at' => 'TIMESTAMP NULL'
    ];
    
    foreach ($sessionColumns as $col => $def) {
        try {
            $db->exec("ALTER TABLE sessions ADD COLUMN $col $def");
            $messages[] = "✅ تمت إضافة $col إلى sessions";
        } catch (Exception $e) {
            // موجود
        }
    }
    
    // 6. تحديث جدول answers
    $messages[] = "";
    $messages[] = "📋 5. تحديث جدول الإجابات (answers)...";
    
    $answerColumns = [
        'given_score' => 'DECIMAL(5,2) NULL',
        'teacher_comment' => 'TEXT NULL',
        'is_graded' => 'BOOLEAN DEFAULT FALSE',
        'graded_by' => 'INT NULL',
        'graded_at' => 'TIMESTAMP NULL'
    ];
    
    foreach ($answerColumns as $col => $def) {
        try {
            $db->exec("ALTER TABLE answers ADD COLUMN $col $def");
            $messages[] = "✅ تمت إضافة $col إلى answers";
        } catch (Exception $e) {
            // موجود
        }
    }
    
    // 7. التأكد من وجود عمود is_active في subjects
    $messages[] = "";
    $messages[] = "📋 6. التحقق من جدول المواد (subjects)...";
    
    try {
        $db->exec("ALTER TABLE subjects ADD COLUMN is_active BOOLEAN DEFAULT TRUE");
        $messages[] = "✅ تمت إضافة is_active إلى subjects";
    } catch (Exception $e) {
        // موجود
    }
    
    try {
        $db->exec("ALTER TABLE subjects ADD COLUMN teacher_id INT NULL");
        $messages[] = "✅ تمت إضافة teacher_id إلى subjects";
    } catch (Exception $e) {
        // موجود
    }
    
    // 8. التأكد من وجود عمود is_active في classes
    try {
        $db->exec("ALTER TABLE classes ADD COLUMN is_active BOOLEAN DEFAULT TRUE");
        $messages[] = "✅ تمت إضافة is_active إلى classes";
    } catch (Exception $e) {
        // موجود
    }
    
    // 9. تفعيل جميع السجلات
    $messages[] = "";
    $messages[] = "📋 7. تفعيل السجلات...";
    
    $db->exec("UPDATE subjects SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
    $db->exec("UPDATE classes SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
    $db->exec("UPDATE exams SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
    $messages[] = "✅ تم تفعيل جميع السجلات";
    
    // 10. ربط المواد بالمعلم الأول إذا لم تكن مرتبطة
    $stmt = $db->query("SELECT id FROM teachers LIMIT 1");
    $teacher = $stmt->fetch();
    if ($teacher) {
        $db->exec("UPDATE subjects SET teacher_id = {$teacher['id']} WHERE teacher_id IS NULL");
        $messages[] = "✅ تم ربط المواد بالمعلم";
    }
    
    // 11. إنشاء اختبارات للمواد التي ليس لها اختبارات
    $messages[] = "";
    $messages[] = "📋 8. إنشاء اختبارات للمواد...";
    
    $stmt = $db->query("
        SELECT s.id, s.name 
        FROM subjects s 
        LEFT JOIN exams e ON e.subject_id = s.id 
        WHERE e.id IS NULL
    ");
    $subjectsWithoutExams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($subjectsWithoutExams) > 0) {
        $insertExam = $db->prepare("INSERT INTO exams (subject_id, name, num_questions, time_limit, total_score, pass_score, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
        
        foreach ($subjectsWithoutExams as $subject) {
            $insertExam->execute([$subject['id'], 'اختبار الفترة الأولى', 10, 30, 20, 60]);
            $insertExam->execute([$subject['id'], 'اختبار الفترة الثانية', 10, 30, 20, 60]);
            $insertExam->execute([$subject['id'], 'الاختبار النهائي', 20, 60, 40, 60]);
            $messages[] = "✅ تم إنشاء اختبارات لمادة: " . $subject['name'];
        }
    } else {
        $messages[] = "ℹ️ جميع المواد لديها اختبارات";
    }
    
    // 12. عرض هيكل الجداول
    $messages[] = "";
    $messages[] = "📊 هيكل جدول الأسئلة الحالي:";
    
    $stmt = $db->query("DESCRIBE questions");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $tableHtml = "<table class='table'><tr><th>العمود</th><th>النوع</th><th>Null</th><th>افتراضي</th></tr>";
    foreach ($columns as $col) {
        $tableHtml .= "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Null']}</td><td>{$col['Default']}</td></tr>";
    }
    $tableHtml .= "</table>";
    
    // 13. عرض الاختبارات
    $messages[] = "";
    $messages[] = "📚 الاختبارات المتاحة:";
    
    $stmt = $db->query("
        SELECT e.id, e.name as exam_name, s.name as subject_name, e.num_questions, e.total_score
        FROM exams e
        JOIN subjects s ON e.subject_id = s.id
        WHERE e.is_active = 1
        ORDER BY s.name, e.name
    ");
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $examsHtml = "<table class='table'><tr><th>ID</th><th>المادة</th><th>الاختبار</th><th>عدد الأسئلة</th><th>الدرجة</th></tr>";
    foreach ($exams as $exam) {
        $examsHtml .= "<tr><td>{$exam['id']}</td><td>{$exam['subject_name']}</td><td>{$exam['exam_name']}</td><td>{$exam['num_questions']}</td><td>{$exam['total_score']}</td></tr>";
    }
    $examsHtml .= "</table>";
    
    $success = true;
    
} catch (Exception $e) {
    $errors[] = "❌ خطأ: " . $e->getMessage();
    $success = false;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إصلاح قاعدة البيانات - الإصدار 4</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }
        .message {
            padding: 10px 15px;
            margin: 5px 0;
            border-radius: 8px;
            background: #e8f5e9;
            color: #2e7d32;
        }
        .error {
            background: #ffebee;
            color: #c62828;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 0.9rem;
        }
        .table th, .table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: right;
        }
        .table th {
            background: #f5f5f5;
        }
        .success-box {
            background: #4caf50;
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin: 20px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin: 5px;
        }
        .btn:hover {
            background: #5a6fd6;
        }
        .links {
            text-align: center;
            margin-top: 20px;
        }
        .section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin: 15px 0;
        }
        .section h3 {
            margin-top: 0;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 إصلاح قاعدة البيانات - الإصدار 4</h1>
        
        <?php if ($success): ?>
            <div class="success-box">
                <h2>✅ تم التحديث بنجاح!</h2>
                <p>قاعدة البيانات جاهزة للاستخدام مع أنواع الأسئلة المتعددة</p>
            </div>
        <?php endif; ?>
        
        <div class="section">
            <h3>📋 سجل العمليات:</h3>
            <?php foreach ($messages as $msg): ?>
                <?php if (!empty($msg)): ?>
                    <div class="message"><?php echo $msg; ?></div>
                <?php endif; ?>
            <?php endforeach; ?>
            
            <?php foreach ($errors as $err): ?>
                <div class="message error"><?php echo $err; ?></div>
            <?php endforeach; ?>
        </div>
        
        <?php if (isset($tableHtml)): ?>
            <div class="section">
                <h3>📊 هيكل جدول الأسئلة:</h3>
                <?php echo $tableHtml; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($examsHtml)): ?>
            <div class="section">
                <h3>📚 الاختبارات المتاحة:</h3>
                <?php echo $examsHtml; ?>
                <p style="color: #666;">استخدم ID الاختبار عند إضافة الأسئلة</p>
            </div>
        <?php endif; ?>
        
        <div class="links">
            <a href="index.php" class="btn">🏠 الصفحة الرئيسية</a>
            <a href="admin.php" class="btn">⚙️ لوحة التحكم</a>
            <a href="results.php" class="btn">📊 النتائج</a>
        </div>
        
        <div style="margin-top: 30px; padding: 15px; background: #fff3e0; border-radius: 10px;">
            <h4>⚠️ تنبيه أمني:</h4>
            <p>يرجى حذف هذا الملف بعد الانتهاء من الإصلاح:</p>
            <code>rm fix_v4.php</code>
        </div>
    </div>
</body>
</html>
