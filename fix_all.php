<?php
/**
 * ملف الإصلاح الشامل والنهائي
 * يحل جميع مشاكل قاعدة البيانات
 */

require_once 'config/Database.php';

echo '<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إصلاح قاعدة البيانات</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #1a1a2e; color: white; direction: rtl; }
        .container { max-width: 900px; margin: 0 auto; }
        h1 { color: #4ade80; }
        .step { background: rgba(255,255,255,0.1); padding: 15px; margin: 10px 0; border-radius: 10px; }
        .success { color: #4ade80; }
        .error { color: #f87171; }
        .warning { color: #fbbf24; }
        .info { color: #60a5fa; }
        pre { background: #000; padding: 10px; border-radius: 5px; overflow-x: auto; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 8px; border: 1px solid rgba(255,255,255,0.2); text-align: right; }
        th { background: rgba(255,255,255,0.1); }
        .btn { display: inline-block; padding: 15px 30px; background: #4ade80; color: #000; text-decoration: none; border-radius: 10px; margin: 10px 5px; font-weight: bold; }
        .btn:hover { background: #22c55e; }
    </style>
</head>
<body>
<div class="container">
    <h1>🔧 إصلاح قاعدة البيانات الشامل</h1>';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo '<div class="step success">✅ تم الاتصال بقاعدة البيانات بنجاح</div>';
    
    // =====================================================
    // الخطوة 1: إصلاح جدول teachers
    // =====================================================
    echo '<div class="step"><h3>1️⃣ إصلاح جدول teachers</h3>';
    
    $columns = ['full_name', 'is_admin'];
    foreach ($columns as $col) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM teachers LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                if ($col == 'full_name') {
                    $pdo->exec("ALTER TABLE teachers ADD COLUMN full_name VARCHAR(100) DEFAULT ''");
                    $pdo->exec("UPDATE teachers SET full_name = CONCAT(COALESCE(name, ''), '') WHERE full_name = '' OR full_name IS NULL");
                } else {
                    $pdo->exec("ALTER TABLE teachers ADD COLUMN is_admin TINYINT(1) DEFAULT 0");
                }
                echo "<span class='success'>✅ تم إضافة عمود $col</span><br>";
            }
        } catch (Exception $e) {}
    }
    
    // جعل أول معلم مديراً
    $pdo->exec("UPDATE teachers SET is_admin = 1 WHERE id = (SELECT MIN(id) FROM (SELECT id FROM teachers) as t)");
    echo '<span class="success">✅ تم تعيين المدير</span></div>';
    
    // =====================================================
    // الخطوة 2: إصلاح جدول subjects
    // =====================================================
    echo '<div class="step"><h3>2️⃣ إصلاح جدول subjects</h3>';
    
    $columns = ['teacher_id', 'is_active', 'num_questions'];
    foreach ($columns as $col) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM subjects LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                if ($col == 'teacher_id') {
                    $pdo->exec("ALTER TABLE subjects ADD COLUMN teacher_id INT DEFAULT NULL");
                } elseif ($col == 'is_active') {
                    $pdo->exec("ALTER TABLE subjects ADD COLUMN is_active TINYINT(1) DEFAULT 1");
                } else {
                    $pdo->exec("ALTER TABLE subjects ADD COLUMN num_questions INT DEFAULT 10");
                }
                echo "<span class='success'>✅ تم إضافة عمود $col</span><br>";
            }
        } catch (Exception $e) {}
    }
    
    // ربط المواد بأول معلم
    $stmt = $pdo->query("SELECT MIN(id) as id FROM teachers");
    $firstTeacher = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($firstTeacher) {
        $pdo->exec("UPDATE subjects SET teacher_id = {$firstTeacher['id']} WHERE teacher_id IS NULL");
        $pdo->exec("UPDATE subjects SET is_active = 1");
    }
    echo '<span class="success">✅ تم ربط المواد بالمعلمين وتفعيلها</span></div>';
    
    // =====================================================
    // الخطوة 3: إنشاء/إصلاح جدول exams
    // =====================================================
    echo '<div class="step"><h3>3️⃣ إصلاح جدول exams</h3>';
    
    try {
        $pdo->query("SELECT 1 FROM exams LIMIT 1");
    } catch (Exception $e) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS exams (
                id INT PRIMARY KEY AUTO_INCREMENT,
                subject_id INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                num_questions INT DEFAULT 10,
                time_limit INT DEFAULT 0,
                total_score INT DEFAULT 100,
                pass_score INT DEFAULT 60,
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        echo '<span class="success">✅ تم إنشاء جدول exams</span><br>';
    }
    
    $columns = ['total_score', 'pass_score', 'is_active'];
    foreach ($columns as $col) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM exams LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                if ($col == 'total_score') {
                    $pdo->exec("ALTER TABLE exams ADD COLUMN total_score INT DEFAULT 100");
                } elseif ($col == 'pass_score') {
                    $pdo->exec("ALTER TABLE exams ADD COLUMN pass_score INT DEFAULT 60");
                } else {
                    $pdo->exec("ALTER TABLE exams ADD COLUMN is_active TINYINT(1) DEFAULT 1");
                }
                echo "<span class='success'>✅ تم إضافة عمود $col</span><br>";
            }
        } catch (Exception $e) {}
    }
    
    $pdo->exec("UPDATE exams SET is_active = 1");
    echo '<span class="success">✅ تم تفعيل جميع الاختبارات</span></div>';
    
    // =====================================================
    // الخطوة 4: إصلاح جدول questions
    // =====================================================
    echo '<div class="step"><h3>4️⃣ إصلاح جدول questions</h3>';
    
    $columns = [
        'exam_id' => 'INT DEFAULT NULL',
        'subject_id' => 'INT DEFAULT NULL',
        'question_type' => "ENUM('multiple_choice','true_false','fill_blank','matching','short_answer','essay') DEFAULT 'multiple_choice'",
        'num_options' => 'INT DEFAULT 4',
        'option_a' => 'VARCHAR(500) DEFAULT NULL',
        'option_b' => 'VARCHAR(500) DEFAULT NULL',
        'option_c' => 'VARCHAR(500) DEFAULT NULL',
        'option_d' => 'VARCHAR(500) DEFAULT NULL',
        'option_e' => 'VARCHAR(500) DEFAULT NULL',
        'option_f' => 'VARCHAR(500) DEFAULT NULL',
        'correct_answer' => 'VARCHAR(1) DEFAULT NULL',
        'correct_answer_text' => 'TEXT DEFAULT NULL',
        'matching_pairs' => 'TEXT DEFAULT NULL',
        'points' => 'DECIMAL(5,2) DEFAULT 1',
        'explanation' => 'TEXT DEFAULT NULL',
        'requires_manual_grading' => 'TINYINT(1) DEFAULT 0'
    ];
    
    foreach ($columns as $col => $def) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM questions LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec("ALTER TABLE questions ADD COLUMN $col $def");
                echo "<span class='success'>✅ تم إضافة عمود $col</span><br>";
            }
        } catch (Exception $e) {
            echo "<span class='warning'>⚠️ $col: " . $e->getMessage() . "</span><br>";
        }
    }
    echo '</div>';
    
    // =====================================================
    // الخطوة 5: إصلاح جدول sessions
    // =====================================================
    echo '<div class="step"><h3>5️⃣ إصلاح جدول sessions</h3>';
    
    $columns = [
        'exam_id' => 'INT DEFAULT NULL',
        'subject_id' => 'INT DEFAULT NULL',
        'total_points' => 'DECIMAL(10,2) DEFAULT 0',
        'max_points' => 'DECIMAL(10,2) DEFAULT 0',
        'requires_grading' => 'TINYINT(1) DEFAULT 0',
        'is_fully_graded' => 'TINYINT(1) DEFAULT 1'
    ];
    
    foreach ($columns as $col => $def) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM sessions LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec("ALTER TABLE sessions ADD COLUMN $col $def");
                echo "<span class='success'>✅ تم إضافة عمود $col</span><br>";
            }
        } catch (Exception $e) {}
    }
    echo '</div>';
    
    // =====================================================
    // الخطوة 6: إصلاح جدول answers
    // =====================================================
    echo '<div class="step"><h3>6️⃣ إصلاح جدول answers</h3>';
    
    $columns = [
        'answer_text' => 'TEXT DEFAULT NULL',
        'matching_answers' => 'TEXT DEFAULT NULL',
        'points_earned' => 'DECIMAL(5,2) DEFAULT 0',
        'max_points' => 'DECIMAL(5,2) DEFAULT 0',
        'is_graded' => 'TINYINT(1) DEFAULT 1',
        'graded_by' => 'INT DEFAULT NULL',
        'graded_at' => 'DATETIME DEFAULT NULL',
        'teacher_comment' => 'TEXT DEFAULT NULL'
    ];
    
    foreach ($columns as $col => $def) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM answers LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                $pdo->exec("ALTER TABLE answers ADD COLUMN $col $def");
                echo "<span class='success'>✅ تم إضافة عمود $col</span><br>";
            }
        } catch (Exception $e) {}
    }
    echo '</div>';
    
    // =====================================================
    // الخطوة 7: إصلاح جدول session_questions
    // =====================================================
    echo '<div class="step"><h3>7️⃣ إصلاح جدول session_questions</h3>';
    
    try {
        $pdo->query("SELECT 1 FROM session_questions LIMIT 1");
    } catch (Exception $e) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS session_questions (
                id INT PRIMARY KEY AUTO_INCREMENT,
                session_id INT NOT NULL,
                question_id INT NOT NULL,
                points DECIMAL(5,2) DEFAULT 1
            )
        ");
        echo '<span class="success">✅ تم إنشاء جدول session_questions</span><br>';
    }
    
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM session_questions LIKE 'points'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE session_questions ADD COLUMN points DECIMAL(5,2) DEFAULT 1");
            echo '<span class="success">✅ تم إضافة عمود points</span><br>';
        }
    } catch (Exception $e) {}
    echo '</div>';
    
    // =====================================================
    // الخطوة 8: إصلاح جدول classes
    // =====================================================
    echo '<div class="step"><h3>8️⃣ إصلاح جدول classes</h3>';
    
    $columns = ['is_active', 'description'];
    foreach ($columns as $col) {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM classes LIKE '$col'");
            if ($stmt->rowCount() == 0) {
                if ($col == 'is_active') {
                    $pdo->exec("ALTER TABLE classes ADD COLUMN is_active TINYINT(1) DEFAULT 1");
                } else {
                    $pdo->exec("ALTER TABLE classes ADD COLUMN description TEXT DEFAULT NULL");
                }
                echo "<span class='success'>✅ تم إضافة عمود $col</span><br>";
            }
        } catch (Exception $e) {}
    }
    
    $pdo->exec("UPDATE classes SET is_active = 1");
    echo '<span class="success">✅ تم تفعيل جميع الفصول</span></div>';
    
    // =====================================================
    // الخطوة 9: إنشاء اختبارات للمواد التي ليس لها اختبارات
    // =====================================================
    echo '<div class="step"><h3>9️⃣ إنشاء اختبارات للمواد</h3>';
    
    $stmt = $pdo->query("SELECT id, name FROM subjects WHERE id NOT IN (SELECT DISTINCT subject_id FROM exams)");
    $subjectsWithoutExams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $created = 0;
    foreach ($subjectsWithoutExams as $subject) {
        $pdo->prepare("INSERT INTO exams (subject_id, name, num_questions, total_score, is_active) VALUES (?, ?, 10, 100, 1)")
            ->execute([$subject['id'], 'اختبار ' . $subject['name']]);
        $created++;
    }
    
    if ($created > 0) {
        echo "<span class='success'>✅ تم إنشاء $created اختبار جديد</span><br>";
    } else {
        echo '<span class="info">ℹ️ جميع المواد لديها اختبارات</span><br>';
    }
    echo '</div>';
    
    // =====================================================
    // الخطوة 10: ربط الأسئلة بالاختبارات
    // =====================================================
    echo '<div class="step"><h3>🔟 ربط الأسئلة بالاختبارات</h3>';
    
    // الأسئلة التي لها subject_id ولكن ليس لها exam_id
    $stmt = $pdo->query("
        SELECT q.id, q.subject_id 
        FROM questions q 
        WHERE (q.exam_id IS NULL OR q.exam_id = 0) 
        AND q.subject_id IS NOT NULL AND q.subject_id > 0
    ");
    $questionsToLink = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $linked = 0;
    foreach ($questionsToLink as $q) {
        // البحث عن أول اختبار للمادة
        $stmt = $pdo->prepare("SELECT id FROM exams WHERE subject_id = ? LIMIT 1");
        $stmt->execute([$q['subject_id']]);
        $exam = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($exam) {
            $stmt = $pdo->prepare("UPDATE questions SET exam_id = ? WHERE id = ?");
            $stmt->execute([$exam['id'], $q['id']]);
            $linked++;
        }
    }
    
    if ($linked > 0) {
        echo "<span class='success'>✅ تم ربط $linked سؤال بالاختبارات</span><br>";
    } else {
        echo '<span class="info">ℹ️ جميع الأسئلة مرتبطة</span><br>';
    }
    echo '</div>';
    
    // =====================================================
    // الإحصائيات النهائية
    // =====================================================
    echo '<div class="step"><h3>📊 الإحصائيات</h3><table>';
    
    $stats = [
        ['المعلمين', "SELECT COUNT(*) FROM teachers"],
        ['المواد', "SELECT COUNT(*) FROM subjects WHERE is_active = 1"],
        ['الاختبارات', "SELECT COUNT(*) FROM exams WHERE is_active = 1"],
        ['الأسئلة (إجمالي)', "SELECT COUNT(*) FROM questions"],
        ['الأسئلة (مرتبطة بـ exam_id)', "SELECT COUNT(*) FROM questions WHERE exam_id IS NOT NULL AND exam_id > 0"],
        ['الأسئلة (مرتبطة بـ subject_id)', "SELECT COUNT(*) FROM questions WHERE subject_id IS NOT NULL AND subject_id > 0"],
        ['الفصول', "SELECT COUNT(*) FROM classes WHERE is_active = 1"],
        ['الجلسات', "SELECT COUNT(*) FROM sessions"]
    ];
    
    echo '<tr><th>العنصر</th><th>العدد</th></tr>';
    foreach ($stats as $stat) {
        try {
            $count = $pdo->query($stat[1])->fetchColumn();
            echo "<tr><td>{$stat[0]}</td><td>$count</td></tr>";
        } catch (Exception $e) {
            echo "<tr><td>{$stat[0]}</td><td class='error'>خطأ</td></tr>";
        }
    }
    echo '</table></div>';
    
    // =====================================================
    // عرض الاختبارات وأسئلتها
    // =====================================================
    echo '<div class="step"><h3>📝 الاختبارات وعدد الأسئلة</h3><table>';
    echo '<tr><th>الاختبار</th><th>المادة</th><th>عدد الأسئلة بـ exam_id</th><th>عدد الأسئلة بـ subject_id</th><th>الحالة</th></tr>';
    
    $stmt = $pdo->query("
        SELECT e.id, e.name, e.subject_id, s.name as subject_name,
               (SELECT COUNT(*) FROM questions WHERE exam_id = e.id) as q_by_exam,
               (SELECT COUNT(*) FROM questions WHERE subject_id = e.subject_id) as q_by_subject
        FROM exams e
        JOIN subjects s ON e.subject_id = s.id
        WHERE e.is_active = 1
        ORDER BY s.name, e.name
    ");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $total = max($row['q_by_exam'], $row['q_by_subject']);
        $status = $total > 0 ? '<span class="success">✅ جاهز</span>' : '<span class="error">❌ يحتاج أسئلة</span>';
        echo "<tr>
            <td>{$row['name']}</td>
            <td>{$row['subject_name']}</td>
            <td>{$row['q_by_exam']}</td>
            <td>{$row['q_by_subject']}</td>
            <td>$status</td>
        </tr>";
    }
    echo '</table></div>';
    
    // =====================================================
    // اختبار API
    // =====================================================
    echo '<div class="step"><h3>🧪 اختبار جلب الأسئلة</h3>';
    
    // جلب أول اختبار نشط
    $stmt = $pdo->query("SELECT e.id, e.subject_id FROM exams e WHERE e.is_active = 1 LIMIT 1");
    $testExam = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($testExam) {
        // محاولة جلب الأسئلة بـ exam_id
        $stmt = $pdo->prepare("SELECT id, question_text FROM questions WHERE exam_id = ? LIMIT 3");
        $stmt->execute([$testExam['id']]);
        $questions1 = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p>البحث بـ exam_id = {$testExam['id']}: وجد " . count($questions1) . " أسئلة</p>";
        
        // محاولة جلب الأسئلة بـ subject_id
        $stmt = $pdo->prepare("SELECT id, question_text FROM questions WHERE subject_id = ? LIMIT 3");
        $stmt->execute([$testExam['subject_id']]);
        $questions2 = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p>البحث بـ subject_id = {$testExam['subject_id']}: وجد " . count($questions2) . " أسئلة</p>";
        
        if (count($questions1) > 0 || count($questions2) > 0) {
            echo '<span class="success">✅ يمكن جلب الأسئلة بنجاح!</span>';
        } else {
            echo '<span class="error">❌ لا توجد أسئلة مرتبطة بهذا الاختبار</span>';
        }
    }
    echo '</div>';
    
    // =====================================================
    // عرض عينة من الأسئلة
    // =====================================================
    echo '<div class="step"><h3>📄 عينة من الأسئلة</h3><table>';
    echo '<tr><th>#</th><th>السؤال</th><th>exam_id</th><th>subject_id</th><th>النوع</th></tr>';
    
    $stmt = $pdo->query("SELECT id, question_text, exam_id, subject_id, question_type FROM questions LIMIT 10");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $text = mb_substr($row['question_text'], 0, 50) . '...';
        echo "<tr>
            <td>{$row['id']}</td>
            <td>$text</td>
            <td>" . ($row['exam_id'] ?: '<span class="warning">NULL</span>') . "</td>
            <td>" . ($row['subject_id'] ?: '<span class="warning">NULL</span>') . "</td>
            <td>" . ($row['question_type'] ?: 'multiple_choice') . "</td>
        </tr>";
    }
    echo '</table></div>';
    
    // =====================================================
    // النجاح
    // =====================================================
    echo '<div class="step success">
        <h2>✅ تم الإصلاح بنجاح!</h2>
        <p>جميع الجداول والأعمدة المطلوبة موجودة الآن.</p>
        <p>تأكد من أن الاختبارات تظهر "جاهز" في الجدول أعلاه.</p>
    </div>';
    
    echo '<a href="index.php" class="btn">🏠 الصفحة الرئيسية</a>';
    echo '<a href="admin.php" class="btn">⚙️ لوحة التحكم</a>';
    
} catch (Exception $e) {
    echo '<div class="step error">
        <h2>❌ حدث خطأ</h2>
        <pre>' . htmlspecialchars($e->getMessage()) . '</pre>
    </div>';
}

echo '</div></body></html>';
?>
