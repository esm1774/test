<?php
/**
 * ملف إصلاح مشكلة بدء الاختبار
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/Database.php';

$pdo = Database::getInstance()->getConnection();

$results = [];

try {
    // 1. إضافة الأعمدة المفقودة في جدول exams
    $examsColumns = [
        'is_active' => "ALTER TABLE exams ADD COLUMN is_active TINYINT(1) DEFAULT 1",
        'num_questions' => "ALTER TABLE exams ADD COLUMN num_questions INT DEFAULT 10",
        'total_score' => "ALTER TABLE exams ADD COLUMN total_score INT DEFAULT 100",
        'show_result_to_student' => "ALTER TABLE exams ADD COLUMN show_result_to_student TINYINT(1) DEFAULT 1",
        'show_correct_answers' => "ALTER TABLE exams ADD COLUMN show_correct_answers TINYINT(1) DEFAULT 0",
        'allow_multiple_attempts' => "ALTER TABLE exams ADD COLUMN allow_multiple_attempts TINYINT(1) DEFAULT 0",
        'max_attempts' => "ALTER TABLE exams ADD COLUMN max_attempts INT DEFAULT 1"
    ];
    
    foreach ($examsColumns as $col => $sql) {
        try {
            $check = $pdo->query("SHOW COLUMNS FROM exams LIKE '$col'")->rowCount();
            if ($check == 0) {
                $pdo->exec($sql);
                $results[] = "✅ تم إضافة عمود $col إلى جدول exams";
            }
        } catch (Exception $e) {
            // تجاهل إذا موجود
        }
    }
    
    // 2. تفعيل جميع الاختبارات
    $pdo->exec("UPDATE exams SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
    $results[] = "✅ تم تفعيل جميع الاختبارات";
    
    // 3. إضافة الأعمدة المفقودة في جدول questions
    $questionsColumns = [
        'exam_id' => "ALTER TABLE questions ADD COLUMN exam_id INT NULL",
        'question_type' => "ALTER TABLE questions ADD COLUMN question_type VARCHAR(50) DEFAULT 'multiple_choice'",
        'num_options' => "ALTER TABLE questions ADD COLUMN num_options INT DEFAULT 4",
        'fill_blank_text' => "ALTER TABLE questions ADD COLUMN fill_blank_text TEXT NULL",
        'available_words' => "ALTER TABLE questions ADD COLUMN available_words TEXT NULL",
        'requires_manual_grading' => "ALTER TABLE questions ADD COLUMN requires_manual_grading TINYINT(1) DEFAULT 0"
    ];
    
    foreach ($questionsColumns as $col => $sql) {
        try {
            $check = $pdo->query("SHOW COLUMNS FROM questions LIKE '$col'")->rowCount();
            if ($check == 0) {
                $pdo->exec($sql);
                $results[] = "✅ تم إضافة عمود $col إلى جدول questions";
            }
        } catch (Exception $e) {
            // تجاهل
        }
    }
    
    // 4. إضافة الأعمدة المفقودة في جدول sessions
    $sessionsColumns = [
        'exam_id' => "ALTER TABLE sessions ADD COLUMN exam_id INT NULL",
        'max_points' => "ALTER TABLE sessions ADD COLUMN max_points FLOAT DEFAULT 0",
        'total_points' => "ALTER TABLE sessions ADD COLUMN total_points FLOAT DEFAULT 0",
        'requires_grading' => "ALTER TABLE sessions ADD COLUMN requires_grading TINYINT(1) DEFAULT 0",
        'is_fully_graded' => "ALTER TABLE sessions ADD COLUMN is_fully_graded TINYINT(1) DEFAULT 1",
        'attempt_number' => "ALTER TABLE sessions ADD COLUMN attempt_number INT DEFAULT 1"
    ];
    
    foreach ($sessionsColumns as $col => $sql) {
        try {
            $check = $pdo->query("SHOW COLUMNS FROM sessions LIKE '$col'")->rowCount();
            if ($check == 0) {
                $pdo->exec($sql);
                $results[] = "✅ تم إضافة عمود $col إلى جدول sessions";
            }
        } catch (Exception $e) {
            // تجاهل
        }
    }
    
    // 5. إنشاء جدول session_questions إذا لم يكن موجوداً
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS session_questions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            session_id INT NOT NULL,
            question_id INT NOT NULL,
            points FLOAT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_session (session_id),
            INDEX idx_question (question_id)
        )
    ");
    $results[] = "✅ تم التأكد من وجود جدول session_questions";
    
    // 6. إضافة الأعمدة المفقودة في جدول answers
    $answersColumns = [
        'answer_text' => "ALTER TABLE answers ADD COLUMN answer_text TEXT NULL",
        'matching_answers' => "ALTER TABLE answers ADD COLUMN matching_answers TEXT NULL",
        'points_earned' => "ALTER TABLE answers ADD COLUMN points_earned FLOAT DEFAULT 0",
        'max_points' => "ALTER TABLE answers ADD COLUMN max_points FLOAT DEFAULT 0",
        'is_graded' => "ALTER TABLE answers ADD COLUMN is_graded TINYINT(1) DEFAULT 1",
        'graded_by' => "ALTER TABLE answers ADD COLUMN graded_by INT NULL",
        'graded_at' => "ALTER TABLE answers ADD COLUMN graded_at DATETIME NULL",
        'teacher_comment' => "ALTER TABLE answers ADD COLUMN teacher_comment TEXT NULL"
    ];
    
    foreach ($answersColumns as $col => $sql) {
        try {
            $check = $pdo->query("SHOW COLUMNS FROM answers LIKE '$col'")->rowCount();
            if ($check == 0) {
                $pdo->exec($sql);
                $results[] = "✅ تم إضافة عمود $col إلى جدول answers";
            }
        } catch (Exception $e) {
            // تجاهل
        }
    }
    
    // 7. ربط الأسئلة بالاختبارات
    $stmt = $pdo->query("SELECT COUNT(*) FROM questions WHERE exam_id IS NULL OR exam_id = 0");
    $unlinkedCount = $stmt->fetchColumn();
    
    if ($unlinkedCount > 0) {
        // جلب الاختبارات
        $exams = $pdo->query("SELECT id, subject_id FROM exams")->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($exams as $exam) {
            $pdo->prepare("UPDATE questions SET exam_id = ? WHERE subject_id = ? AND (exam_id IS NULL OR exam_id = 0)")
                ->execute([$exam['id'], $exam['subject_id']]);
        }
        $results[] = "✅ تم ربط الأسئلة غير المرتبطة بالاختبارات";
    }
    
    // 8. عرض الإحصائيات
    $examCount = $pdo->query("SELECT COUNT(*) FROM exams WHERE is_active = 1")->fetchColumn();
    $questionCount = $pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();
    $linkedQuestions = $pdo->query("SELECT COUNT(*) FROM questions WHERE exam_id IS NOT NULL AND exam_id > 0")->fetchColumn();
    
    $results[] = "";
    $results[] = "📊 الإحصائيات:";
    $results[] = "- عدد الاختبارات النشطة: $examCount";
    $results[] = "- عدد الأسئلة الإجمالي: $questionCount";
    $results[] = "- عدد الأسئلة المرتبطة باختبارات: $linkedQuestions";
    
    // 9. اختبار بدء الاختبار
    $results[] = "";
    $results[] = "🔍 اختبار بدء الاختبار:";
    
    $stmt = $pdo->query("SELECT e.id, e.name, e.num_questions, e.is_active, s.name as subject_name 
                         FROM exams e 
                         LEFT JOIN subjects s ON e.subject_id = s.id 
                         LIMIT 3");
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($exams as $exam) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM questions WHERE exam_id = ?");
        $stmt->execute([$exam['id']]);
        $qCount = $stmt->fetchColumn();
        
        $status = $exam['is_active'] ? '✅ نشط' : '❌ غير نشط';
        $qStatus = $qCount > 0 ? "✅ $qCount سؤال" : '❌ لا توجد أسئلة';
        
        $results[] = "- {$exam['name']} ({$exam['subject_name']}): $status | $qStatus";
    }
    
} catch (Exception $e) {
    $results[] = "❌ خطأ: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إصلاح مشكلة بدء الاختبار</title>
    <style>
        body {
            font-family: 'Tajawal', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea, #764ba2);
            min-height: 100vh;
            padding: 20px;
            direction: rtl;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        h1 {
            color: #333;
            margin-bottom: 20px;
        }
        .result {
            padding: 10px 15px;
            margin: 5px 0;
            border-radius: 8px;
            font-size: 14px;
        }
        .result.success {
            background: #d4edda;
            color: #155724;
        }
        .result.info {
            background: #e3f2fd;
            color: #1565c0;
        }
        .result.stat {
            background: #f5f5f5;
            color: #333;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            margin-top: 20px;
            font-weight: bold;
        }
        .btn:hover {
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 إصلاح مشكلة بدء الاختبار</h1>
        
        <?php foreach ($results as $result): ?>
            <?php 
            $class = 'info';
            if (strpos($result, '✅') !== false) $class = 'success';
            if (strpos($result, '📊') !== false || strpos($result, '🔍') !== false) $class = 'stat';
            ?>
            <div class="result <?php echo $class; ?>"><?php echo $result; ?></div>
        <?php endforeach; ?>
        
        <a href="index.php" class="btn">🏠 الصفحة الرئيسية</a>
        <a href="admin.php" class="btn">⚙️ لوحة التحكم</a>
    </div>
</body>
</html>
