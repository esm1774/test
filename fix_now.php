<?php
/**
 * إصلاح فوري لقاعدة البيانات
 * يضيف جميع الأعمدة المفقودة مباشرة
 */

// تجاهل الأخطاء للأمان
error_reporting(0);

require_once 'config/Database.php';

$results = [];

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $results[] = "✅ تم الاتصال بقاعدة البيانات بنجاح";
    
    // قائمة الأعمدة المطلوبة لجدول questions
    $questionsColumns = [
        "requires_manual_grading TINYINT(1) DEFAULT 0",
        "question_type VARCHAR(50) DEFAULT 'multiple_choice'",
        "num_options INT DEFAULT 4",
        "option_e VARCHAR(500) DEFAULT NULL",
        "option_f VARCHAR(500) DEFAULT NULL",
        "correct_answer_text TEXT DEFAULT NULL",
        "matching_pairs TEXT DEFAULT NULL",
        "points DECIMAL(5,2) DEFAULT 1",
        "explanation TEXT DEFAULT NULL",
        "question_image VARCHAR(500) DEFAULT NULL",
        "exam_id INT DEFAULT NULL",
        "file_upload_settings TEXT DEFAULT NULL"
    ];
    
    // إضافة أعمدة جدول questions
    foreach ($questionsColumns as $colDef) {
        $colName = explode(' ', $colDef)[0];
        try {
            $pdo->exec("ALTER TABLE questions ADD COLUMN $colDef");
            $results[] = "✅ تمت إضافة عمود $colName إلى questions";
        } catch (Exception $e) {
            // العمود موجود مسبقاً
        }
    }
    
    // قائمة الأعمدة المطلوبة لجدول exams
    $examsColumns = [
        "total_score INT DEFAULT 100",
        "pass_score INT DEFAULT 60",
        "show_result_to_student TINYINT(1) DEFAULT 1",
        "show_correct_answers TINYINT(1) DEFAULT 0",
        "allow_multiple_attempts TINYINT(1) DEFAULT 0",
        "max_attempts INT DEFAULT 1",
        "shuffle_questions TINYINT(1) DEFAULT 1",
        "shuffle_options TINYINT(1) DEFAULT 1",
        "is_scheduled TINYINT(1) DEFAULT 0",
        "start_datetime DATETIME DEFAULT NULL",
        "end_datetime DATETIME DEFAULT NULL",
        "is_active TINYINT(1) DEFAULT 1"
    ];
    
    // إضافة أعمدة جدول exams
    foreach ($examsColumns as $colDef) {
        $colName = explode(' ', $colDef)[0];
        try {
            $pdo->exec("ALTER TABLE exams ADD COLUMN $colDef");
            $results[] = "✅ تمت إضافة عمود $colName إلى exams";
        } catch (Exception $e) {
            // العمود موجود مسبقاً
        }
    }
    
    // قائمة الأعمدة المطلوبة لجدول sessions
    $sessionsColumns = [
        "exam_id INT DEFAULT NULL",
        "attempt_number INT DEFAULT 1",
        "requires_grading TINYINT(1) DEFAULT 0",
        "is_fully_graded TINYINT(1) DEFAULT 0",
        "total_points DECIMAL(10,2) DEFAULT 0",
        "max_points DECIMAL(10,2) DEFAULT 0"
    ];
    
    foreach ($sessionsColumns as $colDef) {
        $colName = explode(' ', $colDef)[0];
        try {
            $pdo->exec("ALTER TABLE sessions ADD COLUMN $colDef");
            $results[] = "✅ تمت إضافة عمود $colName إلى sessions";
        } catch (Exception $e) {
            // العمود موجود مسبقاً
        }
    }
    
    // قائمة الأعمدة المطلوبة لجدول answers
    $answersColumns = [
        "answer_text TEXT DEFAULT NULL",
        "uploaded_files TEXT DEFAULT NULL",
        "is_graded TINYINT(1) DEFAULT 0",
        "manual_score DECIMAL(5,2) DEFAULT NULL",
        "teacher_comment TEXT DEFAULT NULL",
        "graded_by INT DEFAULT NULL",
        "graded_at DATETIME DEFAULT NULL",
        "points_earned DECIMAL(5,2) DEFAULT 0",
        "max_points DECIMAL(5,2) DEFAULT 0"
    ];
    
    foreach ($answersColumns as $colDef) {
        $colName = explode(' ', $colDef)[0];
        try {
            $pdo->exec("ALTER TABLE answers ADD COLUMN $colDef");
            $results[] = "✅ تمت إضافة عمود $colName إلى answers";
        } catch (Exception $e) {
            // العمود موجود مسبقاً
        }
    }
    
    // إنشاء جدول student_files إذا لم يكن موجوداً
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS student_files (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id INT NOT NULL,
            question_id INT NOT NULL,
            file_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_type VARCHAR(50),
            file_size INT,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $results[] = "✅ تم إنشاء جدول student_files";
    } catch (Exception $e) {
        // الجدول موجود مسبقاً
    }
    
    // إنشاء مجلد رفع الملفات
    $uploadDir = __DIR__ . '/uploads/student_files';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
        $results[] = "✅ تم إنشاء مجلد الرفع";
    }
    
    $results[] = "";
    $results[] = "✅✅ تم الإصلاح بنجاح! ✅✅";
    
} catch (Exception $e) {
    $results[] = "❌ خطأ: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إصلاح قاعدة البيانات</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
            direction: rtl;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        h1 {
            color: #1e3c72;
            text-align: center;
        }
        .result {
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            font-family: monospace;
        }
        .success { color: #155724; }
        .error { color: #721c24; background: #f8d7da; }
        .btn {
            display: inline-block;
            padding: 15px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            margin-top: 20px;
            font-size: 1.1rem;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }
        .warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 إصلاح قاعدة البيانات</h1>
        
        <?php foreach ($results as $result): ?>
            <div class="result <?php echo strpos($result, '❌') !== false ? 'error' : 'success'; ?>">
                <?php echo $result; ?>
            </div>
        <?php endforeach; ?>
        
        <div style="text-align: center;">
            <a href="admin.php" class="btn">🎯 الذهاب للوحة التحكم</a>
        </div>
        
        <div class="warning">
            ⚠️ <strong>مهم:</strong> احذف هذا الملف بعد الانتهاء من الإصلاح لأسباب أمنية!
        </div>
    </div>
</body>
</html>
