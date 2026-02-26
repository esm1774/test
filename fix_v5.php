<?php
/**
 * ملف إصلاح v5 - إضافة عمود points والأعمدة المفقودة الأخرى
 */

// عرض الأخطاء للتشخيص
ini_set('display_errors', 1);
error_reporting(E_ALL);

// بيانات الاتصال
require_once 'config/Database.php';

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إصلاح قاعدة البيانات v5</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { 
            max-width: 900px; 
            margin: 0 auto; 
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 { color: #333; margin-bottom: 20px; text-align: center; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .info { background: #e7f3ff; color: #0c5460; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .btn { 
            display: inline-block; 
            padding: 15px 30px; 
            background: #667eea; 
            color: white; 
            text-decoration: none; 
            border-radius: 10px; 
            margin: 10px 5px;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        .btn:hover { background: #5a6fd6; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: right; }
        th { background: #667eea; color: white; }
        tr:nth-child(even) { background: #f8f9fa; }
        code { background: #f4f4f4; padding: 2px 8px; border-radius: 4px; font-family: monospace; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 إصلاح قاعدة البيانات - الإصدار 5</h1>
        <p style="text-align: center; color: #666; margin-bottom: 30px;">إضافة الأعمدة المفقودة في جدول questions</p>

<?php
try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo '<div class="success">✅ تم الاتصال بقاعدة البيانات بنجاح</div>';
    
    // قائمة الأعمدة المطلوب إضافتها لجدول questions
    $questionsColumns = [
        "points" => "ALTER TABLE questions ADD COLUMN points DECIMAL(5,2) DEFAULT 1 AFTER difficulty",
        "exam_id" => "ALTER TABLE questions ADD COLUMN exam_id INT NULL AFTER subject_id",
        "question_type" => "ALTER TABLE questions ADD COLUMN question_type ENUM('multiple_choice', 'true_false', 'fill_blank', 'matching', 'short_answer', 'essay') DEFAULT 'multiple_choice' AFTER question_text",
        "num_options" => "ALTER TABLE questions ADD COLUMN num_options INT DEFAULT 4 AFTER question_type",
        "option_e" => "ALTER TABLE questions ADD COLUMN option_e VARCHAR(500) NULL AFTER option_d",
        "option_f" => "ALTER TABLE questions ADD COLUMN option_f VARCHAR(500) NULL AFTER option_e",
        "correct_answer_text" => "ALTER TABLE questions ADD COLUMN correct_answer_text TEXT NULL AFTER correct_answer",
        "matching_pairs" => "ALTER TABLE questions ADD COLUMN matching_pairs TEXT NULL AFTER correct_answer_text",
        "requires_manual_grading" => "ALTER TABLE questions ADD COLUMN requires_manual_grading TINYINT(1) DEFAULT 0 AFTER matching_pairs"
    ];
    
    echo '<h3 style="margin-top: 30px;">📋 إضافة أعمدة لجدول questions:</h3>';
    
    foreach ($questionsColumns as $columnName => $sql) {
        try {
            // التحقق من وجود العمود
            $checkStmt = $pdo->query("SHOW COLUMNS FROM questions LIKE '$columnName'");
            if ($checkStmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<div class='success'>✅ تمت إضافة عمود <code>$columnName</code></div>";
            } else {
                echo "<div class='info'>ℹ️ عمود <code>$columnName</code> موجود بالفعل</div>";
            }
        } catch (PDOException $e) {
            echo "<div class='warning'>⚠️ $columnName: " . $e->getMessage() . "</div>";
        }
    }
    
    // إضافة أعمدة لجدول exams
    $examsColumns = [
        "total_score" => "ALTER TABLE exams ADD COLUMN total_score DECIMAL(5,2) DEFAULT 100 AFTER num_questions",
        "pass_score" => "ALTER TABLE exams ADD COLUMN pass_score DECIMAL(5,2) DEFAULT 60 AFTER total_score",
        "auto_distribute_scores" => "ALTER TABLE exams ADD COLUMN auto_distribute_scores TINYINT(1) DEFAULT 1 AFTER pass_score"
    ];
    
    echo '<h3 style="margin-top: 30px;">📋 إضافة أعمدة لجدول exams:</h3>';
    
    foreach ($examsColumns as $columnName => $sql) {
        try {
            $checkStmt = $pdo->query("SHOW COLUMNS FROM exams LIKE '$columnName'");
            if ($checkStmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<div class='success'>✅ تمت إضافة عمود <code>$columnName</code></div>";
            } else {
                echo "<div class='info'>ℹ️ عمود <code>$columnName</code> موجود بالفعل</div>";
            }
        } catch (PDOException $e) {
            echo "<div class='warning'>⚠️ $columnName: " . $e->getMessage() . "</div>";
        }
    }
    
    // إضافة أعمدة لجدول answers
    $answersColumns = [
        "manual_score" => "ALTER TABLE answers ADD COLUMN manual_score DECIMAL(5,2) NULL AFTER score",
        "graded_by" => "ALTER TABLE answers ADD COLUMN graded_by INT NULL AFTER manual_score",
        "graded_at" => "ALTER TABLE answers ADD COLUMN graded_at DATETIME NULL AFTER graded_by",
        "teacher_comment" => "ALTER TABLE answers ADD COLUMN teacher_comment TEXT NULL AFTER graded_at"
    ];
    
    echo '<h3 style="margin-top: 30px;">📋 إضافة أعمدة لجدول answers:</h3>';
    
    foreach ($answersColumns as $columnName => $sql) {
        try {
            $checkStmt = $pdo->query("SHOW COLUMNS FROM answers LIKE '$columnName'");
            if ($checkStmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<div class='success'>✅ تمت إضافة عمود <code>$columnName</code></div>";
            } else {
                echo "<div class='info'>ℹ️ عمود <code>$columnName</code> موجود بالفعل</div>";
            }
        } catch (PDOException $e) {
            echo "<div class='warning'>⚠️ $columnName: " . $e->getMessage() . "</div>";
        }
    }
    
    // إضافة أعمدة لجدول sessions
    $sessionsColumns = [
        "needs_grading" => "ALTER TABLE sessions ADD COLUMN needs_grading TINYINT(1) DEFAULT 0 AFTER is_completed",
        "grading_completed" => "ALTER TABLE sessions ADD COLUMN grading_completed TINYINT(1) DEFAULT 0 AFTER needs_grading"
    ];
    
    echo '<h3 style="margin-top: 30px;">📋 إضافة أعمدة لجدول sessions:</h3>';
    
    foreach ($sessionsColumns as $columnName => $sql) {
        try {
            $checkStmt = $pdo->query("SHOW COLUMNS FROM sessions LIKE '$columnName'");
            if ($checkStmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<div class='success'>✅ تمت إضافة عمود <code>$columnName</code></div>";
            } else {
                echo "<div class='info'>ℹ️ عمود <code>$columnName</code> موجود بالفعل</div>";
            }
        } catch (PDOException $e) {
            echo "<div class='warning'>⚠️ $columnName: " . $e->getMessage() . "</div>";
        }
    }
    
    // إضافة أعمدة لجدول classes
    $classesColumns = [
        "is_active" => "ALTER TABLE classes ADD COLUMN is_active TINYINT(1) DEFAULT 1",
        "description" => "ALTER TABLE classes ADD COLUMN description TEXT NULL"
    ];
    
    echo '<h3 style="margin-top: 30px;">📋 إضافة أعمدة لجدول classes:</h3>';
    
    foreach ($classesColumns as $columnName => $sql) {
        try {
            $checkStmt = $pdo->query("SHOW COLUMNS FROM classes LIKE '$columnName'");
            if ($checkStmt->rowCount() == 0) {
                $pdo->exec($sql);
                echo "<div class='success'>✅ تمت إضافة عمود <code>$columnName</code></div>";
            } else {
                echo "<div class='info'>ℹ️ عمود <code>$columnName</code> موجود بالفعل</div>";
            }
        } catch (PDOException $e) {
            echo "<div class='warning'>⚠️ $columnName: " . $e->getMessage() . "</div>";
        }
    }
    
    // عرض هيكل جدول questions الحالي
    echo '<h3 style="margin-top: 30px;">📊 هيكل جدول questions الحالي:</h3>';
    echo '<table>';
    echo '<tr><th>اسم العمود</th><th>النوع</th><th>Null</th><th>المفتاح</th><th>القيمة الافتراضية</th></tr>';
    
    $columns = $pdo->query("DESCRIBE questions")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td><code>{$col['Field']}</code></td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "</tr>";
    }
    echo '</table>';
    
    // عرض هيكل جدول exams الحالي
    echo '<h3 style="margin-top: 30px;">📊 هيكل جدول exams الحالي:</h3>';
    echo '<table>';
    echo '<tr><th>اسم العمود</th><th>النوع</th><th>Null</th><th>المفتاح</th><th>القيمة الافتراضية</th></tr>';
    
    $columns = $pdo->query("DESCRIBE exams")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td><code>{$col['Field']}</code></td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "</tr>";
    }
    echo '</table>';
    
    echo '<div class="success" style="margin-top: 30px; font-size: 18px; text-align: center;">
        <strong>🎉 تم الإصلاح بنجاح!</strong><br>
        يمكنك الآن إضافة الأسئلة بجميع أنواعها
    </div>';
    
    echo '<div style="text-align: center; margin-top: 20px;">';
    echo '<a href="admin.php" class="btn">🏠 لوحة التحكم</a>';
    echo '<a href="index.php" class="btn">📚 الصفحة الرئيسية</a>';
    echo '</div>';
    
    echo '<div class="warning" style="margin-top: 30px; text-align: center;">
        ⚠️ <strong>مهم:</strong> احذف هذا الملف (fix_v5.php) بعد الانتهاء لأسباب أمنية!
    </div>';
    
} catch (PDOException $e) {
    echo '<div class="error">❌ خطأ في الاتصال: ' . $e->getMessage() . '</div>';
}
?>

    </div>
</body>
</html>
