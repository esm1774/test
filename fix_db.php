<?php
/**
 * ملف إصلاح قاعدة البيانات - إضافة الأعمدة المفقودة
 */

require_once 'config/Database.php';

header('Content-Type: text/html; charset=utf-8');

echo '<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إصلاح قاعدة البيانات</title>
    <style>
        body { font-family: Tahoma, Arial; background: #f5f5f5; padding: 20px; direction: rtl; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        h1 { color: #1e3c72; text-align: center; }
        .success { color: #28a745; background: #d4edda; padding: 10px 15px; border-radius: 5px; margin: 10px 0; }
        .error { color: #721c24; background: #f8d7da; padding: 10px 15px; border-radius: 5px; margin: 10px 0; }
        .info { color: #0c5460; background: #d1ecf1; padding: 10px 15px; border-radius: 5px; margin: 10px 0; }
        .warning { color: #856404; background: #fff3cd; padding: 10px 15px; border-radius: 5px; margin: 10px 0; }
        .section { margin: 20px 0; padding: 20px; background: #f8f9fa; border-radius: 10px; }
        .section h3 { margin-top: 0; color: #333; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: right; }
        th { background: #f0f0f0; }
        .btn { display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; margin: 10px 5px; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
    </style>
</head>
<body>
<div class="container">
<h1>🔧 إصلاح قاعدة البيانات</h1>';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $fixes = [];
    
    // ===== 1. إصلاح جدول questions =====
    echo '<div class="section"><h3>1️⃣ إصلاح جدول questions</h3>';
    
    $columnsToAdd = [
        'exam_id' => "INT NULL AFTER subject_id",
        'question_image' => "VARCHAR(255) NULL",
        'question_type' => "ENUM('multiple_choice','true_false','fill_blank','matching','short_answer','essay') DEFAULT 'multiple_choice'",
        'num_options' => "INT DEFAULT 4",
        'option_e' => "VARCHAR(500) NULL",
        'option_f' => "VARCHAR(500) NULL",
        'correct_answer_text' => "TEXT NULL",
        'matching_pairs' => "TEXT NULL",
        'fill_blank_text' => "TEXT NULL",
        'available_words' => "TEXT NULL",
        'points' => "DECIMAL(5,2) DEFAULT 1",
        'explanation' => "TEXT NULL",
        'requires_manual_grading' => "TINYINT(1) DEFAULT 0"
    ];
    
    foreach ($columnsToAdd as $col => $def) {
        try {
            $pdo->exec("ALTER TABLE questions ADD COLUMN IF NOT EXISTS $col $def");
            echo "<div class='success'>✅ تمت إضافة عمود $col</div>";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "<div class='info'>ℹ️ العمود $col موجود مسبقاً</div>";
            }
        }
    }
    echo '</div>';
    
    // ===== 2. إصلاح جدول exams =====
    echo '<div class="section"><h3>2️⃣ إصلاح جدول exams</h3>';
    
    $examColumns = [
        'total_score' => "INT DEFAULT 100",
        'pass_score' => "INT DEFAULT 60",
        'is_active' => "TINYINT(1) DEFAULT 1"
    ];
    
    foreach ($examColumns as $col => $def) {
        try {
            $pdo->exec("ALTER TABLE exams ADD COLUMN IF NOT EXISTS $col $def");
            echo "<div class='success'>✅ تمت إضافة عمود $col</div>";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "<div class='info'>ℹ️ العمود $col موجود مسبقاً</div>";
            }
        }
    }
    echo '</div>';
    
    // ===== 3. إصلاح جدول sessions =====
    echo '<div class="section"><h3>3️⃣ إصلاح جدول sessions</h3>';
    
    $sessionColumns = [
        'exam_id' => "INT NULL",
        'total_points' => "DECIMAL(10,2) DEFAULT 0",
        'max_points' => "DECIMAL(10,2) DEFAULT 0",
        'requires_grading' => "TINYINT(1) DEFAULT 0",
        'is_fully_graded' => "TINYINT(1) DEFAULT 1"
    ];
    
    foreach ($sessionColumns as $col => $def) {
        try {
            $pdo->exec("ALTER TABLE sessions ADD COLUMN IF NOT EXISTS $col $def");
            echo "<div class='success'>✅ تمت إضافة عمود $col</div>";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "<div class='info'>ℹ️ العمود $col موجود مسبقاً</div>";
            }
        }
    }
    echo '</div>';
    
    // ===== 4. إصلاح جدول answers =====
    echo '<div class="section"><h3>4️⃣ إصلاح جدول answers</h3>';
    
    $answerColumns = [
        'answer_text' => "TEXT NULL",
        'matching_answers' => "TEXT NULL",
        'points_earned' => "DECIMAL(5,2) DEFAULT 0",
        'max_points' => "DECIMAL(5,2) DEFAULT 1",
        'is_graded' => "TINYINT(1) DEFAULT 1",
        'graded_by' => "INT NULL",
        'graded_at' => "DATETIME NULL",
        'teacher_comment' => "TEXT NULL"
    ];
    
    foreach ($answerColumns as $col => $def) {
        try {
            $pdo->exec("ALTER TABLE answers ADD COLUMN IF NOT EXISTS $col $def");
            echo "<div class='success'>✅ تمت إضافة عمود $col</div>";
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "<div class='info'>ℹ️ العمود $col موجود مسبقاً</div>";
            }
        }
    }
    echo '</div>';
    
    // ===== 5. إنشاء اختبارات للمواد =====
    echo '<div class="section"><h3>5️⃣ إنشاء اختبارات افتراضية</h3>';
    
    $stmt = $pdo->query("SELECT id, name FROM subjects WHERE id NOT IN (SELECT DISTINCT subject_id FROM exams)");
    $subjectsWithoutExams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($subjectsWithoutExams as $subject) {
        $pdo->prepare("INSERT INTO exams (subject_id, name, num_questions, time_limit, is_active) VALUES (?, 'اختبار افتراضي', 10, 30, 1)")
            ->execute([$subject['id']]);
        echo "<div class='success'>✅ تم إنشاء اختبار للمادة: {$subject['name']}</div>";
    }
    
    if (count($subjectsWithoutExams) === 0) {
        echo "<div class='info'>ℹ️ جميع المواد لديها اختبارات</div>";
    }
    echo '</div>';
    
    // ===== 6. ربط الأسئلة بالاختبارات =====
    echo '<div class="section"><h3>6️⃣ ربط الأسئلة بالاختبارات</h3>';
    
    $stmt = $pdo->query("
        SELECT q.id, q.subject_id, e.id as exam_id 
        FROM questions q 
        JOIN exams e ON e.subject_id = q.subject_id 
        WHERE q.exam_id IS NULL
    ");
    $questionsToLink = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($questionsToLink) > 0) {
        $updateStmt = $pdo->prepare("UPDATE questions SET exam_id = ? WHERE id = ?");
        foreach ($questionsToLink as $q) {
            $updateStmt->execute([$q['exam_id'], $q['id']]);
        }
        echo "<div class='success'>✅ تم ربط " . count($questionsToLink) . " سؤال بالاختبارات</div>";
    } else {
        echo "<div class='info'>ℹ️ جميع الأسئلة مرتبطة بالاختبارات</div>";
    }
    echo '</div>';
    
    // ===== 7. إحصائيات =====
    echo '<div class="section"><h3>📊 إحصائيات قاعدة البيانات</h3>';
    echo '<table>';
    echo '<tr><th>الجدول</th><th>العدد</th></tr>';
    
    $tables = ['teachers', 'subjects', 'exams', 'questions', 'classes', 'sessions', 'answers'];
    foreach ($tables as $table) {
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            echo "<tr><td>$table</td><td>$count</td></tr>";
        } catch (Exception $e) {
            echo "<tr><td>$table</td><td style='color:red;'>خطأ</td></tr>";
        }
    }
    echo '</table></div>';
    
    // ===== 8. الاختبارات وأسئلتها =====
    echo '<div class="section"><h3>📝 الاختبارات والأسئلة</h3>';
    
    $stmt = $pdo->query("
        SELECT e.id, e.name as exam_name, s.name as subject_name,
               (SELECT COUNT(*) FROM questions WHERE exam_id = e.id) as q_count
        FROM exams e
        JOIN subjects s ON e.subject_id = s.id
        ORDER BY s.name, e.name
    ");
    $examsInfo = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo '<table>';
    echo '<tr><th>المادة</th><th>الاختبار</th><th>عدد الأسئلة</th><th>الحالة</th></tr>';
    foreach ($examsInfo as $exam) {
        $status = $exam['q_count'] > 0 ? '<span style="color:green;">✅ جاهز</span>' : '<span style="color:red;">⚠️ يحتاج أسئلة</span>';
        echo "<tr><td>{$exam['subject_name']}</td><td>{$exam['exam_name']}</td><td>{$exam['q_count']}</td><td>$status</td></tr>";
    }
    echo '</table></div>';
    
    echo '<div class="success" style="text-align:center; font-size: 1.2rem; margin-top: 30px;">
        <h3>✅ تم الإصلاح بنجاح!</h3>
        <p>يمكنك الآن استخدام النظام</p>
    </div>';
    
    echo '<div style="text-align: center; margin-top: 20px;">
        <a href="index.php" class="btn">🏠 الصفحة الرئيسية</a>
        <a href="admin.php" class="btn">⚙️ لوحة التحكم</a>
        <a href="results.php" class="btn">📊 النتائج</a>
    </div>';
    
    echo '<div class="warning" style="margin-top: 30px; text-align: center;">
        ⚠️ <strong>مهم:</strong> احذف هذا الملف (fix_db.php) بعد الانتهاء لأسباب أمنية!
    </div>';
    
} catch (Exception $e) {
    echo '<div class="error">❌ خطأ: ' . $e->getMessage() . '</div>';
}

echo '</div></body></html>';
?>
