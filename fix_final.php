<?php
/**
 * ملف الإصلاح الشامل والنهائي
 * يصلح جميع مشاكل قاعدة البيانات ويتأكد من وجود جميع الأعمدة المطلوبة
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/Database.php';

echo "<!DOCTYPE html>
<html lang='ar' dir='rtl'>
<head>
    <meta charset='UTF-8'>
    <title>إصلاح شامل لقاعدة البيانات</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; direction: rtl; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #1e3c72; text-align: center; }
        .step { background: #f8f9fa; padding: 15px; margin: 15px 0; border-radius: 8px; border-right: 4px solid #667eea; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        .info { color: #17a2b8; }
        pre { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 5px; overflow-x: auto; font-size: 12px; }
        .btn { display: inline-block; padding: 12px 25px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn-success { background: #28a745; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: right; }
        th { background: #667eea; color: white; }
        tr:nth-child(even) { background: #f8f9fa; }
    </style>
</head>
<body>
<div class='container'>
<h1>🔧 إصلاح شامل لقاعدة البيانات</h1>";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo "<div class='step'><h3>✅ تم الاتصال بقاعدة البيانات بنجاح</h3></div>";
    
    $fixes = [];
    
    // ========================================
    // 1. إصلاح جدول teachers
    // ========================================
    echo "<div class='step'><h3>1️⃣ إصلاح جدول teachers</h3>";
    
    $columns_to_add = [
        'full_name' => "ALTER TABLE teachers ADD COLUMN full_name VARCHAR(100) NULL AFTER id",
        'is_admin' => "ALTER TABLE teachers ADD COLUMN is_admin TINYINT(1) DEFAULT 0"
    ];
    
    foreach ($columns_to_add as $col => $sql) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM teachers LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<p class='success'>✅ تم إضافة عمود $col</p>";
            } else {
                echo "<p class='info'>ℹ️ عمود $col موجود</p>";
            }
        } catch (Exception $e) {
            echo "<p class='warning'>⚠️ $col: " . $e->getMessage() . "</p>";
        }
    }
    
    // نسخ البيانات من name إلى full_name إذا لزم
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM teachers LIKE 'name'");
        if ($stmt->rowCount() > 0) {
            $pdo->exec("UPDATE teachers SET full_name = name WHERE full_name IS NULL OR full_name = ''");
            echo "<p class='success'>✅ تم نسخ الأسماء</p>";
        }
    } catch (Exception $e) {}
    
    // تعيين أول معلم كمدير
    $pdo->exec("UPDATE teachers SET is_admin = 1 WHERE id = (SELECT MIN(id) FROM (SELECT id FROM teachers) AS t)");
    echo "<p class='success'>✅ تم تعيين المدير</p>";
    echo "</div>";
    
    // ========================================
    // 2. إصلاح جدول subjects
    // ========================================
    echo "<div class='step'><h3>2️⃣ إصلاح جدول subjects</h3>";
    
    $columns = [
        'teacher_id' => "ALTER TABLE subjects ADD COLUMN teacher_id INT NULL",
        'is_active' => "ALTER TABLE subjects ADD COLUMN is_active TINYINT(1) DEFAULT 1",
        'num_questions' => "ALTER TABLE subjects ADD COLUMN num_questions INT DEFAULT 10"
    ];
    
    foreach ($columns as $col => $sql) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM subjects LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<p class='success'>✅ تم إضافة عمود $col</p>";
            } else {
                echo "<p class='info'>ℹ️ عمود $col موجود</p>";
            }
        } catch (Exception $e) {
            echo "<p class='warning'>⚠️ $col: " . $e->getMessage() . "</p>";
        }
    }
    
    // تفعيل جميع المواد وربطها بالمعلم الأول
    $stmt = $pdo->query("SELECT MIN(id) as min_id FROM teachers");
    $teacher = $stmt->fetch();
    if ($teacher['min_id']) {
        $pdo->exec("UPDATE subjects SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
        $pdo->exec("UPDATE subjects SET teacher_id = {$teacher['min_id']} WHERE teacher_id IS NULL");
        echo "<p class='success'>✅ تم تفعيل وربط المواد</p>";
    }
    echo "</div>";
    
    // ========================================
    // 3. إنشاء/إصلاح جدول exams
    // ========================================
    echo "<div class='step'><h3>3️⃣ إصلاح جدول exams</h3>";
    
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS exams (
                id INT PRIMARY KEY AUTO_INCREMENT,
                subject_id INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                description TEXT,
                num_questions INT DEFAULT 10,
                time_limit INT DEFAULT 30,
                total_score DECIMAL(10,2) DEFAULT 100,
                pass_score DECIMAL(10,2) DEFAULT 60,
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        echo "<p class='success'>✅ جدول exams جاهز</p>";
    } catch (Exception $e) {
        echo "<p class='warning'>⚠️ " . $e->getMessage() . "</p>";
    }
    
    // إضافة الأعمدة المفقودة
    $exam_columns = [
        'total_score' => "ALTER TABLE exams ADD COLUMN total_score DECIMAL(10,2) DEFAULT 100",
        'pass_score' => "ALTER TABLE exams ADD COLUMN pass_score DECIMAL(10,2) DEFAULT 60",
        'is_active' => "ALTER TABLE exams ADD COLUMN is_active TINYINT(1) DEFAULT 1"
    ];
    
    foreach ($exam_columns as $col => $sql) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM exams LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<p class='success'>✅ تم إضافة $col إلى exams</p>";
            }
        } catch (Exception $e) {}
    }
    
    // تفعيل جميع الاختبارات
    $pdo->exec("UPDATE exams SET is_active = 1 WHERE is_active IS NULL");
    echo "</div>";
    
    // ========================================
    // 4. إصلاح جدول questions - الأهم!
    // ========================================
    echo "<div class='step'><h3>4️⃣ إصلاح جدول questions (الأهم)</h3>";
    
    $question_columns = [
        'exam_id' => "ALTER TABLE questions ADD COLUMN exam_id INT NULL",
        'question_type' => "ALTER TABLE questions ADD COLUMN question_type ENUM('multiple_choice','true_false','fill_blank','matching','short_answer','essay') DEFAULT 'multiple_choice'",
        'num_options' => "ALTER TABLE questions ADD COLUMN num_options INT DEFAULT 4",
        'option_e' => "ALTER TABLE questions ADD COLUMN option_e VARCHAR(255) NULL",
        'option_f' => "ALTER TABLE questions ADD COLUMN option_f VARCHAR(255) NULL",
        'correct_answer_text' => "ALTER TABLE questions ADD COLUMN correct_answer_text TEXT NULL",
        'matching_pairs' => "ALTER TABLE questions ADD COLUMN matching_pairs TEXT NULL",
        'points' => "ALTER TABLE questions ADD COLUMN points DECIMAL(10,2) DEFAULT 1",
        'explanation' => "ALTER TABLE questions ADD COLUMN explanation TEXT NULL",
        'requires_manual_grading' => "ALTER TABLE questions ADD COLUMN requires_manual_grading TINYINT(1) DEFAULT 0"
    ];
    
    foreach ($question_columns as $col => $sql) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM questions LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<p class='success'>✅ تم إضافة عمود $col</p>";
            } else {
                echo "<p class='info'>ℹ️ عمود $col موجود</p>";
            }
        } catch (Exception $e) {
            echo "<p class='warning'>⚠️ $col: " . $e->getMessage() . "</p>";
        }
    }
    
    // إزالة القيد الأجنبي على subject_id
    try {
        $pdo->exec("ALTER TABLE questions DROP FOREIGN KEY questions_ibfk_1");
        echo "<p class='success'>✅ تم إزالة القيد الأجنبي</p>";
    } catch (Exception $e) {}
    
    // جعل subject_id اختياري
    try {
        $pdo->exec("ALTER TABLE questions MODIFY COLUMN subject_id INT NULL");
        echo "<p class='success'>✅ تم جعل subject_id اختياري</p>";
    } catch (Exception $e) {}
    
    echo "</div>";
    
    // ========================================
    // 5. إصلاح جدول sessions
    // ========================================
    echo "<div class='step'><h3>5️⃣ إصلاح جدول sessions</h3>";
    
    $session_columns = [
        'exam_id' => "ALTER TABLE sessions ADD COLUMN exam_id INT NULL",
        'total_points' => "ALTER TABLE sessions ADD COLUMN total_points DECIMAL(10,2) DEFAULT 0",
        'max_points' => "ALTER TABLE sessions ADD COLUMN max_points DECIMAL(10,2) DEFAULT 100",
        'requires_grading' => "ALTER TABLE sessions ADD COLUMN requires_grading TINYINT(1) DEFAULT 0",
        'is_fully_graded' => "ALTER TABLE sessions ADD COLUMN is_fully_graded TINYINT(1) DEFAULT 1"
    ];
    
    foreach ($session_columns as $col => $sql) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM sessions LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<p class='success'>✅ تم إضافة عمود $col</p>";
            }
        } catch (Exception $e) {}
    }
    echo "</div>";
    
    // ========================================
    // 6. إصلاح جدول answers
    // ========================================
    echo "<div class='step'><h3>6️⃣ إصلاح جدول answers</h3>";
    
    $answer_columns = [
        'answer_text' => "ALTER TABLE answers ADD COLUMN answer_text TEXT NULL",
        'matching_answers' => "ALTER TABLE answers ADD COLUMN matching_answers TEXT NULL",
        'points_earned' => "ALTER TABLE answers ADD COLUMN points_earned DECIMAL(10,2) DEFAULT 0",
        'max_points' => "ALTER TABLE answers ADD COLUMN max_points DECIMAL(10,2) DEFAULT 1",
        'is_graded' => "ALTER TABLE answers ADD COLUMN is_graded TINYINT(1) DEFAULT 1",
        'graded_by' => "ALTER TABLE answers ADD COLUMN graded_by INT NULL",
        'graded_at' => "ALTER TABLE answers ADD COLUMN graded_at DATETIME NULL",
        'teacher_comment' => "ALTER TABLE answers ADD COLUMN teacher_comment TEXT NULL"
    ];
    
    foreach ($answer_columns as $col => $sql) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM answers LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<p class='success'>✅ تم إضافة عمود $col</p>";
            }
        } catch (Exception $e) {}
    }
    echo "</div>";
    
    // ========================================
    // 7. إنشاء/إصلاح جدول session_questions
    // ========================================
    echo "<div class='step'><h3>7️⃣ إصلاح جدول session_questions</h3>";
    
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS session_questions (
                id INT PRIMARY KEY AUTO_INCREMENT,
                session_id INT NOT NULL,
                question_id INT NOT NULL,
                points DECIMAL(10,2) DEFAULT 1,
                UNIQUE KEY unique_session_question (session_id, question_id)
            )
        ");
        echo "<p class='success'>✅ جدول session_questions جاهز</p>";
    } catch (Exception $e) {
        echo "<p class='warning'>⚠️ " . $e->getMessage() . "</p>";
    }
    
    // إضافة عمود points
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM session_questions LIKE 'points'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE session_questions ADD COLUMN points DECIMAL(10,2) DEFAULT 1");
            echo "<p class='success'>✅ تم إضافة عمود points</p>";
        }
    } catch (Exception $e) {}
    echo "</div>";
    
    // ========================================
    // 8. إصلاح جدول classes
    // ========================================
    echo "<div class='step'><h3>8️⃣ إصلاح جدول classes</h3>";
    
    $class_columns = [
        'is_active' => "ALTER TABLE classes ADD COLUMN is_active TINYINT(1) DEFAULT 1",
        'description' => "ALTER TABLE classes ADD COLUMN description TEXT NULL",
        'grade_level' => "ALTER TABLE classes ADD COLUMN grade_level INT DEFAULT 1"
    ];
    
    foreach ($class_columns as $col => $sql) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM classes LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<p class='success'>✅ تم إضافة عمود $col</p>";
            }
        } catch (Exception $e) {}
    }
    
    // تفعيل جميع الفصول
    $pdo->exec("UPDATE classes SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
    echo "<p class='success'>✅ تم تفعيل جميع الفصول</p>";
    echo "</div>";
    
    // ========================================
    // 9. إنشاء اختبارات افتراضية
    // ========================================
    echo "<div class='step'><h3>9️⃣ إنشاء اختبارات افتراضية</h3>";
    
    $stmt = $pdo->query("SELECT id, name FROM subjects WHERE is_active = 1");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($subjects as $subject) {
        // التحقق من وجود اختبار للمادة
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM exams WHERE subject_id = ?");
        $stmt->execute([$subject['id']]);
        $exam_count = $stmt->fetchColumn();
        
        if ($exam_count == 0) {
            // إنشاء اختبارات افتراضية
            $default_exams = ['اختبار الفترة الأولى', 'اختبار الفترة الثانية', 'الاختبار النهائي'];
            $stmt = $pdo->prepare("INSERT INTO exams (subject_id, name, num_questions, time_limit, total_score, is_active) VALUES (?, ?, 10, 30, 100, 1)");
            foreach ($default_exams as $exam_name) {
                $stmt->execute([$subject['id'], $exam_name]);
            }
            echo "<p class='success'>✅ تم إنشاء اختبارات لمادة: {$subject['name']}</p>";
        } else {
            echo "<p class='info'>ℹ️ مادة {$subject['name']} لديها $exam_count اختبار</p>";
        }
    }
    echo "</div>";
    
    // ========================================
    // 10. ربط الأسئلة بالاختبارات
    // ========================================
    echo "<div class='step'><h3>🔟 ربط الأسئلة بالاختبارات</h3>";
    
    // جلب الأسئلة التي ليس لها exam_id
    $stmt = $pdo->query("SELECT id, subject_id FROM questions WHERE exam_id IS NULL AND subject_id IS NOT NULL");
    $unlinked_questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $linked_count = 0;
    foreach ($unlinked_questions as $q) {
        // البحث عن أول اختبار للمادة
        $stmt = $pdo->prepare("SELECT id FROM exams WHERE subject_id = ? LIMIT 1");
        $stmt->execute([$q['subject_id']]);
        $exam = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($exam) {
            $stmt = $pdo->prepare("UPDATE questions SET exam_id = ? WHERE id = ?");
            $stmt->execute([$exam['id'], $q['id']]);
            $linked_count++;
        }
    }
    
    if ($linked_count > 0) {
        echo "<p class='success'>✅ تم ربط $linked_count سؤال بالاختبارات</p>";
    } else {
        echo "<p class='info'>ℹ️ جميع الأسئلة مرتبطة بالاختبارات</p>";
    }
    echo "</div>";
    
    // ========================================
    // عرض الإحصائيات النهائية
    // ========================================
    echo "<div class='step'><h3>📊 الإحصائيات النهائية</h3>";
    
    $stats = [
        'المعلمين' => "SELECT COUNT(*) FROM teachers",
        'المواد' => "SELECT COUNT(*) FROM subjects WHERE is_active = 1",
        'الاختبارات' => "SELECT COUNT(*) FROM exams WHERE is_active = 1",
        'الأسئلة' => "SELECT COUNT(*) FROM questions",
        'الفصول' => "SELECT COUNT(*) FROM classes WHERE is_active = 1",
        'الجلسات' => "SELECT COUNT(*) FROM sessions"
    ];
    
    echo "<table><tr><th>العنصر</th><th>العدد</th></tr>";
    foreach ($stats as $name => $sql) {
        try {
            $count = $pdo->query($sql)->fetchColumn();
            $color = $count > 0 ? 'success' : 'warning';
            echo "<tr><td>$name</td><td class='$color'>$count</td></tr>";
        } catch (Exception $e) {
            echo "<tr><td>$name</td><td class='error'>خطأ</td></tr>";
        }
    }
    echo "</table></div>";
    
    // ========================================
    // عرض الاختبارات والأسئلة
    // ========================================
    echo "<div class='step'><h3>📋 الاختبارات المتاحة</h3>";
    
    $stmt = $pdo->query("
        SELECT e.id, e.name as exam_name, s.name as subject_name, e.num_questions,
               (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) as actual_questions
        FROM exams e
        JOIN subjects s ON e.subject_id = s.id
        WHERE e.is_active = 1
        ORDER BY s.name, e.name
    ");
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table><tr><th>ID</th><th>المادة</th><th>الاختبار</th><th>الأسئلة المطلوبة</th><th>الأسئلة الفعلية</th><th>الحالة</th></tr>";
    foreach ($exams as $exam) {
        $status = $exam['actual_questions'] >= $exam['num_questions'] ? 
            "<span class='success'>✅ جاهز</span>" : 
            "<span class='warning'>⚠️ يحتاج أسئلة</span>";
        echo "<tr>
            <td>{$exam['id']}</td>
            <td>{$exam['subject_name']}</td>
            <td>{$exam['exam_name']}</td>
            <td>{$exam['num_questions']}</td>
            <td>{$exam['actual_questions']}</td>
            <td>$status</td>
        </tr>";
    }
    echo "</table></div>";
    
    // ========================================
    // عرض عينة من الأسئلة
    // ========================================
    echo "<div class='step'><h3>📝 عينة من الأسئلة</h3>";
    
    $stmt = $pdo->query("
        SELECT q.id, q.question_text, q.exam_id, q.subject_id, e.name as exam_name
        FROM questions q
        LEFT JOIN exams e ON q.exam_id = e.id
        ORDER BY q.id DESC
        LIMIT 5
    ");
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($questions) > 0) {
        echo "<table><tr><th>ID</th><th>السؤال</th><th>exam_id</th><th>subject_id</th><th>الاختبار</th></tr>";
        foreach ($questions as $q) {
            $exam_name = $q['exam_name'] ?? '<span class="warning">غير مرتبط</span>';
            echo "<tr>
                <td>{$q['id']}</td>
                <td>" . mb_substr($q['question_text'], 0, 50) . "...</td>
                <td>{$q['exam_id']}</td>
                <td>{$q['subject_id']}</td>
                <td>$exam_name</td>
            </tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='warning'>⚠️ لا توجد أسئلة! أضف أسئلة من لوحة التحكم.</p>";
    }
    echo "</div>";
    
    // ========================================
    // اختبار API
    // ========================================
    echo "<div class='step'><h3>🧪 اختبار API</h3>";
    
    // جرب استعلام مشابه لما يستخدمه API
    $stmt = $pdo->query("SELECT id FROM exams WHERE is_active = 1 LIMIT 1");
    $test_exam = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($test_exam) {
        $stmt = $pdo->prepare("
            SELECT id, question_type, question_text, num_options,
                   option_a, option_b, option_c, option_d, option_e, option_f,
                   matching_pairs, points, requires_manual_grading
            FROM questions 
            WHERE exam_id = ? 
            ORDER BY RAND() 
            LIMIT 5
        ");
        $stmt->execute([$test_exam['id']]);
        $test_questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p>اختبار جلب أسئلة للاختبار #{$test_exam['id']}:</p>";
        echo "<p class='" . (count($test_questions) > 0 ? 'success' : 'warning') . "'>";
        echo "تم جلب " . count($test_questions) . " أسئلة</p>";
        
        if (count($test_questions) > 0) {
            echo "<pre>" . json_encode($test_questions[0], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "</pre>";
        }
    }
    echo "</div>";
    
    echo "
    <div style='text-align: center; margin-top: 30px;'>
        <h2 class='success'>✅ تم الإصلاح بنجاح!</h2>
        <p>جرب الآن مسح QR Code للدخول إلى الاختبار</p>
        <a href='index.php' class='btn'>🏠 الصفحة الرئيسية</a>
        <a href='admin.php' class='btn'>⚙️ لوحة التحكم</a>
        <a href='login.php' class='btn'>🔐 تسجيل الدخول</a>
    </div>";
    
} catch (Exception $e) {
    echo "<div class='step'><h3 class='error'>❌ خطأ</h3>";
    echo "<p class='error'>" . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
    echo "</div>";
}

echo "</div></body></html>";
?>
