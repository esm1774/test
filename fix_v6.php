<?php
/**
 * ملف إصلاح شامل v7 - إصلاح جميع مشاكل قاعدة البيانات
 */

require_once 'config/Database.php';

echo "<!DOCTYPE html>
<html lang='ar' dir='rtl'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>إصلاح قاعدة البيانات v7</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; direction: rtl; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        h1 { color: #1e3c72; text-align: center; }
        .success { color: #28a745; background: #d4edda; padding: 10px 15px; border-radius: 5px; margin: 5px 0; }
        .error { color: #dc3545; background: #f8d7da; padding: 10px 15px; border-radius: 5px; margin: 5px 0; }
        .info { color: #0c5460; background: #d1ecf1; padding: 10px 15px; border-radius: 5px; margin: 5px 0; }
        .warning { color: #856404; background: #fff3cd; padding: 10px 15px; border-radius: 5px; margin: 5px 0; }
        .section { margin: 20px 0; padding: 20px; background: #f8f9fa; border-radius: 8px; }
        .section h3 { margin-top: 0; color: #333; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 14px; }
        th, td { border: 1px solid #dee2e6; padding: 8px; text-align: right; }
        th { background: #667eea; color: white; }
        tr:nth-child(even) { background: #f8f9fa; }
        .btn { display: inline-block; padding: 12px 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; margin: 10px 5px; font-weight: bold; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(102,126,234,0.4); }
        pre { background: #2d2d2d; color: #fff; padding: 15px; border-radius: 8px; overflow-x: auto; font-size: 13px; }
        code { color: #e83e8c; }
    </style>
</head>
<body>
<div class='container'>
<h1>🔧 إصلاح قاعدة البيانات v7</h1>";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo "<div class='success'>✅ تم الاتصال بقاعدة البيانات بنجاح</div>";
    
    // ===== 1. إضافة الأعمدة المفقودة =====
    echo "<div class='section'><h3>1️⃣ إضافة الأعمدة المفقودة</h3>";
    
    $alterations = [
        // جدول questions
        "ALTER TABLE questions ADD COLUMN IF NOT EXISTS exam_id INT NULL" => "exam_id في questions",
        "ALTER TABLE questions ADD COLUMN IF NOT EXISTS question_type VARCHAR(50) DEFAULT 'multiple_choice'" => "question_type في questions",
        "ALTER TABLE questions ADD COLUMN IF NOT EXISTS num_options INT DEFAULT 4" => "num_options في questions",
        "ALTER TABLE questions ADD COLUMN IF NOT EXISTS option_e VARCHAR(500) NULL" => "option_e في questions",
        "ALTER TABLE questions ADD COLUMN IF NOT EXISTS option_f VARCHAR(500) NULL" => "option_f في questions",
        "ALTER TABLE questions ADD COLUMN IF NOT EXISTS correct_answer_text TEXT NULL" => "correct_answer_text في questions",
        "ALTER TABLE questions ADD COLUMN IF NOT EXISTS matching_pairs TEXT NULL" => "matching_pairs في questions",
        "ALTER TABLE questions ADD COLUMN IF NOT EXISTS points DECIMAL(10,2) DEFAULT 1" => "points في questions",
        "ALTER TABLE questions ADD COLUMN IF NOT EXISTS explanation TEXT NULL" => "explanation في questions",
        "ALTER TABLE questions ADD COLUMN IF NOT EXISTS requires_manual_grading TINYINT(1) DEFAULT 0" => "requires_manual_grading في questions",
        
        // جدول exams
        "ALTER TABLE exams ADD COLUMN IF NOT EXISTS total_score INT DEFAULT 100" => "total_score في exams",
        "ALTER TABLE exams ADD COLUMN IF NOT EXISTS pass_score INT DEFAULT 60" => "pass_score في exams",
        "ALTER TABLE exams ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1" => "is_active في exams",
        
        // جدول sessions
        "ALTER TABLE sessions ADD COLUMN IF NOT EXISTS exam_id INT NULL" => "exam_id في sessions",
        "ALTER TABLE sessions ADD COLUMN IF NOT EXISTS total_points DECIMAL(10,2) DEFAULT 0" => "total_points في sessions",
        "ALTER TABLE sessions ADD COLUMN IF NOT EXISTS max_points DECIMAL(10,2) DEFAULT 0" => "max_points في sessions",
        "ALTER TABLE sessions ADD COLUMN IF NOT EXISTS requires_grading TINYINT(1) DEFAULT 0" => "requires_grading في sessions",
        "ALTER TABLE sessions ADD COLUMN IF NOT EXISTS is_fully_graded TINYINT(1) DEFAULT 1" => "is_fully_graded في sessions",
        
        // جدول answers
        "ALTER TABLE answers ADD COLUMN IF NOT EXISTS answer_text TEXT NULL" => "answer_text في answers",
        "ALTER TABLE answers ADD COLUMN IF NOT EXISTS matching_answers TEXT NULL" => "matching_answers في answers",
        "ALTER TABLE answers ADD COLUMN IF NOT EXISTS points_earned DECIMAL(10,2) DEFAULT 0" => "points_earned في answers",
        "ALTER TABLE answers ADD COLUMN IF NOT EXISTS max_points DECIMAL(10,2) DEFAULT 0" => "max_points في answers",
        "ALTER TABLE answers ADD COLUMN IF NOT EXISTS is_graded TINYINT(1) DEFAULT 1" => "is_graded في answers",
        "ALTER TABLE answers ADD COLUMN IF NOT EXISTS graded_by INT NULL" => "graded_by في answers",
        "ALTER TABLE answers ADD COLUMN IF NOT EXISTS graded_at DATETIME NULL" => "graded_at في answers",
        "ALTER TABLE answers ADD COLUMN IF NOT EXISTS teacher_comment TEXT NULL" => "teacher_comment في answers",
        
        // جدول session_questions
        "ALTER TABLE session_questions ADD COLUMN IF NOT EXISTS points DECIMAL(10,2) DEFAULT 1" => "points في session_questions",
        
        // جدول classes
        "ALTER TABLE classes ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1" => "is_active في classes",
        "ALTER TABLE classes ADD COLUMN IF NOT EXISTS description TEXT NULL" => "description في classes",
        "ALTER TABLE classes ADD COLUMN IF NOT EXISTS grade_level INT NULL" => "grade_level في classes",
        
        // جدول subjects
        "ALTER TABLE subjects ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1" => "is_active في subjects",
        "ALTER TABLE subjects ADD COLUMN IF NOT EXISTS teacher_id INT NULL" => "teacher_id في subjects",
        "ALTER TABLE subjects ADD COLUMN IF NOT EXISTS num_questions INT DEFAULT 10" => "num_questions في subjects",
        
        // جدول teachers
        "ALTER TABLE teachers ADD COLUMN IF NOT EXISTS is_admin TINYINT(1) DEFAULT 0" => "is_admin في teachers",
        "ALTER TABLE teachers ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1" => "is_active في teachers",
    ];
    
    foreach ($alterations as $sql => $description) {
        try {
            // MySQL لا يدعم IF NOT EXISTS في ALTER TABLE، لذا نستخدم طريقة بديلة
            $column = '';
            if (preg_match('/ADD COLUMN (?:IF NOT EXISTS )?(\w+)/', $sql, $matches)) {
                $column = $matches[1];
            }
            $table = '';
            if (preg_match('/ALTER TABLE (\w+)/', $sql, $matches)) {
                $table = $matches[1];
            }
            
            // التحقق من وجود العمود
            $checkStmt = $pdo->prepare("
                SELECT COUNT(*) as cnt 
                FROM information_schema.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = ? 
                AND COLUMN_NAME = ?
            ");
            $checkStmt->execute([$table, $column]);
            $exists = $checkStmt->fetch(PDO::FETCH_ASSOC)['cnt'] > 0;
            
            if (!$exists) {
                // إزالة IF NOT EXISTS من الاستعلام لأن MySQL لا يدعمها
                $cleanSql = str_replace('IF NOT EXISTS ', '', $sql);
                $pdo->exec($cleanSql);
                echo "<div class='success'>✅ تم إضافة: $description</div>";
            } else {
                echo "<div class='info'>ℹ️ موجود مسبقاً: $description</div>";
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "<div class='info'>ℹ️ موجود مسبقاً: $description</div>";
            } else {
                echo "<div class='error'>❌ خطأ في $description: " . $e->getMessage() . "</div>";
            }
        }
    }
    echo "</div>";
    
    // ===== 2. التأكد من عمود full_name في teachers =====
    echo "<div class='section'><h3>2️⃣ التأكد من عمود full_name في teachers</h3>";
    
    // التحقق من وجود عمود name
    $checkName = $pdo->query("
        SELECT COUNT(*) as cnt 
        FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'teachers' 
        AND COLUMN_NAME = 'name'
    ")->fetch()['cnt'];
    
    // التحقق من وجود عمود full_name
    $checkFullName = $pdo->query("
        SELECT COUNT(*) as cnt 
        FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'teachers' 
        AND COLUMN_NAME = 'full_name'
    ")->fetch()['cnt'];
    
    if ($checkName > 0 && $checkFullName == 0) {
        // إعادة تسمية name إلى full_name
        $pdo->exec("ALTER TABLE teachers CHANGE COLUMN name full_name VARCHAR(100) NOT NULL");
        echo "<div class='success'>✅ تم تغيير اسم العمود من name إلى full_name</div>";
    } elseif ($checkFullName == 0) {
        // إضافة full_name
        $pdo->exec("ALTER TABLE teachers ADD COLUMN full_name VARCHAR(100) NOT NULL DEFAULT 'معلم'");
        echo "<div class='success'>✅ تم إضافة عمود full_name</div>";
    } else {
        echo "<div class='info'>ℹ️ عمود full_name موجود</div>";
    }
    echo "</div>";
    
    // ===== 3. إزالة القيود الأجنبية المسببة للمشاكل =====
    echo "<div class='section'><h3>3️⃣ إزالة القيود الأجنبية</h3>";
    
    // جلب اسم القيد
    $constraints = $pdo->query("
        SELECT CONSTRAINT_NAME 
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'questions' 
        AND COLUMN_NAME = 'subject_id'
        AND REFERENCED_TABLE_NAME IS NOT NULL
    ")->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($constraints as $constraint) {
        try {
            $pdo->exec("ALTER TABLE questions DROP FOREIGN KEY $constraint");
            echo "<div class='success'>✅ تم إزالة القيد: $constraint</div>";
        } catch (Exception $e) {
            echo "<div class='info'>ℹ️ القيد غير موجود أو تم إزالته: $constraint</div>";
        }
    }
    
    // جعل subject_id اختياري
    try {
        $pdo->exec("ALTER TABLE questions MODIFY COLUMN subject_id INT NULL");
        echo "<div class='success'>✅ تم جعل subject_id اختياري</div>";
    } catch (Exception $e) {
        echo "<div class='info'>ℹ️ subject_id معدّل مسبقاً</div>";
    }
    echo "</div>";
    
    // ===== 4. إنشاء اختبارات افتراضية للمواد =====
    echo "<div class='section'><h3>4️⃣ إنشاء اختبارات افتراضية</h3>";
    
    // جلب المواد التي ليس لها اختبارات
    $subjects = $pdo->query("
        SELECT s.id, s.name 
        FROM subjects s 
        WHERE s.id NOT IN (SELECT DISTINCT subject_id FROM exams WHERE subject_id IS NOT NULL)
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($subjects) > 0) {
        $insertExam = $pdo->prepare("
            INSERT INTO exams (subject_id, name, num_questions, time_limit, total_score, is_active) 
            VALUES (?, ?, 10, 30, 100, 1)
        ");
        
        foreach ($subjects as $subject) {
            $exams = [
                'اختبار الفترة الأولى',
                'اختبار الفترة الثانية',
                'الاختبار النهائي'
            ];
            foreach ($exams as $examName) {
                $insertExam->execute([$subject['id'], $examName]);
            }
            echo "<div class='success'>✅ تم إنشاء 3 اختبارات للمادة: {$subject['name']}</div>";
        }
    } else {
        echo "<div class='info'>ℹ️ جميع المواد لها اختبارات</div>";
    }
    echo "</div>";
    
    // ===== 5. ربط الأسئلة الموجودة بالاختبارات =====
    echo "<div class='section'><h3>5️⃣ ربط الأسئلة بالاختبارات</h3>";
    
    // جلب الأسئلة التي ليس لها exam_id
    $questionsWithoutExam = $pdo->query("
        SELECT q.id, q.subject_id 
        FROM questions q 
        WHERE q.exam_id IS NULL AND q.subject_id IS NOT NULL
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($questionsWithoutExam) > 0) {
        $updateQuestion = $pdo->prepare("UPDATE questions SET exam_id = ? WHERE id = ?");
        
        // تجميع الأسئلة حسب المادة
        $subjectQuestions = [];
        foreach ($questionsWithoutExam as $q) {
            $subjectQuestions[$q['subject_id']][] = $q['id'];
        }
        
        foreach ($subjectQuestions as $subjectId => $questionIds) {
            // جلب أول اختبار للمادة
            $exam = $pdo->prepare("SELECT id, name FROM exams WHERE subject_id = ? LIMIT 1");
            $exam->execute([$subjectId]);
            $examData = $exam->fetch(PDO::FETCH_ASSOC);
            
            if ($examData) {
                foreach ($questionIds as $qId) {
                    $updateQuestion->execute([$examData['id'], $qId]);
                }
                echo "<div class='success'>✅ تم ربط " . count($questionIds) . " سؤال بالاختبار: {$examData['name']}</div>";
            }
        }
    } else {
        echo "<div class='info'>ℹ️ جميع الأسئلة مرتبطة باختبارات</div>";
    }
    echo "</div>";
    
    // ===== 6. تفعيل جميع المواد والاختبارات =====
    echo "<div class='section'><h3>6️⃣ تفعيل المواد والاختبارات</h3>";
    
    $pdo->exec("UPDATE subjects SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
    $pdo->exec("UPDATE exams SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
    $pdo->exec("UPDATE classes SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
    
    echo "<div class='success'>✅ تم تفعيل جميع المواد والاختبارات والفصول</div>";
    echo "</div>";
    
    // ===== 7. ربط المواد بالمعلم الأول =====
    echo "<div class='section'><h3>7️⃣ ربط المواد بالمعلمين</h3>";
    
    // جلب أول معلم
    $firstTeacher = $pdo->query("SELECT id, full_name FROM teachers LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    
    if ($firstTeacher) {
        // جعل المعلم الأول مديراً
        $pdo->exec("UPDATE teachers SET is_admin = 1 WHERE id = {$firstTeacher['id']}");
        echo "<div class='success'>✅ تم تعيين {$firstTeacher['full_name']} كمدير</div>";
        
        // ربط المواد التي ليس لها معلم
        $pdo->exec("UPDATE subjects SET teacher_id = {$firstTeacher['id']} WHERE teacher_id IS NULL");
        echo "<div class='success'>✅ تم ربط المواد بالمعلم {$firstTeacher['full_name']}</div>";
    }
    echo "</div>";
    
    // ===== 8. عرض الإحصائيات =====
    echo "<div class='section'><h3>8️⃣ إحصائيات قاعدة البيانات</h3>";
    
    echo "<table>
        <tr><th>الجدول</th><th>عدد السجلات</th></tr>";
    
    $tables = ['teachers', 'subjects', 'exams', 'questions', 'classes', 'sessions', 'answers'];
    foreach ($tables as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        echo "<tr><td>$table</td><td>$count</td></tr>";
    }
    echo "</table></div>";
    
    // ===== 9. عرض الاختبارات والأسئلة =====
    echo "<div class='section'><h3>9️⃣ الاختبارات والأسئلة</h3>";
    
    $examsInfo = $pdo->query("
        SELECT e.id, e.name as exam_name, s.name as subject_name, e.num_questions, e.total_score, e.is_active,
               (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) as questions_count
        FROM exams e
        JOIN subjects s ON e.subject_id = s.id
        ORDER BY s.name, e.name
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($examsInfo) > 0) {
        echo "<table>
            <tr>
                <th>المادة</th>
                <th>الاختبار</th>
                <th>عدد الأسئلة المطلوبة</th>
                <th>عدد الأسئلة الفعلية</th>
                <th>الدرجة الكلية</th>
                <th>الحالة</th>
            </tr>";
        
        foreach ($examsInfo as $exam) {
            $status = $exam['questions_count'] >= $exam['num_questions'] 
                ? "<span style='color:green'>✅ جاهز</span>" 
                : "<span style='color:red'>⚠️ يحتاج " . ($exam['num_questions'] - $exam['questions_count']) . " سؤال</span>";
            $active = $exam['is_active'] ? '🟢 نشط' : '🔴 غير نشط';
            
            echo "<tr>
                <td>{$exam['subject_name']}</td>
                <td>{$exam['exam_name']}</td>
                <td>{$exam['num_questions']}</td>
                <td>{$exam['questions_count']}</td>
                <td>{$exam['total_score']}</td>
                <td>$status<br>$active</td>
            </tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='warning'>⚠️ لا توجد اختبارات</div>";
    }
    echo "</div>";
    
    // ===== 10. عرض عينة من الأسئلة =====
    echo "<div class='section'><h3>🔟 عينة من الأسئلة</h3>";
    
    $sampleQuestions = $pdo->query("
        SELECT q.id, q.question_text, q.question_type, q.option_a, q.option_b, q.option_c, q.option_d,
               q.correct_answer, q.exam_id, e.name as exam_name
        FROM questions q
        LEFT JOIN exams e ON q.exam_id = e.id
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($sampleQuestions) > 0) {
        echo "<table>
            <tr>
                <th>ID</th>
                <th>السؤال</th>
                <th>النوع</th>
                <th>الاختبار</th>
                <th>الخيارات</th>
                <th>الإجابة</th>
            </tr>";
        
        foreach ($sampleQuestions as $q) {
            $options = implode(' | ', array_filter([$q['option_a'], $q['option_b'], $q['option_c'], $q['option_d']]));
            $examName = $q['exam_name'] ?? '<span style="color:red">غير مرتبط</span>';
            echo "<tr>
                <td>{$q['id']}</td>
                <td>" . mb_substr($q['question_text'], 0, 50) . "...</td>
                <td>{$q['question_type']}</td>
                <td>$examName</td>
                <td style='font-size:12px'>$options</td>
                <td>{$q['correct_answer']}</td>
            </tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='warning'>⚠️ لا توجد أسئلة</div>";
    }
    echo "</div>";
    
    echo "<div class='section' style='text-align: center; background: #d4edda;'>
        <h3 style='color: #155724; border: none;'>🎉 تم الإصلاح بنجاح!</h3>
        <p>يمكنك الآن استخدام النظام</p>
        <a href='index.php' class='btn'>🏠 الصفحة الرئيسية</a>
        <a href='admin.php' class='btn'>⚙️ لوحة التحكم</a>
        <a href='login.php' class='btn'>🔐 تسجيل الدخول</a>
    </div>";
    
    echo "<div class='warning' style='margin-top: 20px; text-align: center;'>
        ⚠️ <strong>مهم:</strong> احذف هذا الملف (fix_v7.php) بعد الانتهاء لأسباب أمنية!
    </div>";

} catch (Exception $e) {
    echo "<div class='error'>❌ خطأ: " . $e->getMessage() . "</div>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "</div></body></html>";
?>
