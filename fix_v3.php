<?php
/**
 * ملف إصلاح وتحديث قاعدة البيانات - الإصدار 3
 * يضيف دعم أنواع الأسئلة المتعددة والدرجات
 */

require_once 'config/Database.php';

echo "<!DOCTYPE html>
<html dir='rtl' lang='ar'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>تحديث قاعدة البيانات - الإصدار 3</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, sans-serif; }
        body { background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); min-height: 100vh; padding: 20px; margin: 0; }
        .container { max-width: 900px; margin: 0 auto; background: white; border-radius: 20px; padding: 30px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        h1 { color: #1e3c72; text-align: center; margin-bottom: 30px; }
        h2 { color: #2a5298; border-bottom: 2px solid #e0e0e0; padding-bottom: 10px; margin-top: 30px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 10px; margin: 10px 0; border-right: 4px solid #28a745; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 10px; margin: 10px 0; border-right: 4px solid #dc3545; }
        .info { background: #cce5ff; color: #004085; padding: 15px; border-radius: 10px; margin: 10px 0; border-right: 4px solid #007bff; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 10px; margin: 10px 0; border-right: 4px solid #ffc107; }
        .btn { display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 10px; margin: 10px 5px; font-weight: bold; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(102,126,234,0.4); }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 12px; text-align: right; border: 1px solid #ddd; }
        th { background: #f8f9fa; }
        code { background: #f4f4f4; padding: 2px 8px; border-radius: 4px; font-size: 14px; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔧 تحديث قاعدة البيانات - الإصدار 3</h1>
    <p class='info'>هذا التحديث يضيف دعم أنواع الأسئلة المتعددة والدرجات الكلية للاختبار</p>";

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $updates = [];
    $errors = [];
    
    // 1. تحديث جدول exams - إضافة درجة الاختبار الكلية
    echo "<h2>1️⃣ تحديث جدول الاختبارات (exams)</h2>";
    
    $examColumns = [
        'total_score' => "ALTER TABLE exams ADD COLUMN total_score INT DEFAULT 100 AFTER time_limit",
        'pass_score' => "ALTER TABLE exams ADD COLUMN pass_score INT DEFAULT 60 AFTER total_score",
        'auto_distribute_scores' => "ALTER TABLE exams ADD COLUMN auto_distribute_scores TINYINT(1) DEFAULT 1 AFTER pass_score",
        'shuffle_questions' => "ALTER TABLE exams ADD COLUMN shuffle_questions TINYINT(1) DEFAULT 1 AFTER auto_distribute_scores",
        'shuffle_options' => "ALTER TABLE exams ADD COLUMN shuffle_options TINYINT(1) DEFAULT 1 AFTER shuffle_questions",
        'show_result_details' => "ALTER TABLE exams ADD COLUMN show_result_details TINYINT(1) DEFAULT 0 AFTER shuffle_options"
    ];
    
    foreach ($examColumns as $column => $sql) {
        try {
            $pdo->exec($sql);
            echo "<div class='success'>✅ تمت إضافة عمود <code>$column</code> إلى جدول exams</div>";
            $updates[] = "exams.$column";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "<div class='info'>ℹ️ العمود <code>$column</code> موجود مسبقاً</div>";
            } else {
                echo "<div class='error'>❌ خطأ في إضافة $column: " . $e->getMessage() . "</div>";
                $errors[] = $e->getMessage();
            }
        }
    }
    
    // 2. تحديث جدول questions - إضافة أنواع الأسئلة
    echo "<h2>2️⃣ تحديث جدول الأسئلة (questions)</h2>";
    
    // تغيير نوع السؤال ليدعم أنواع أكثر
    try {
        $pdo->exec("ALTER TABLE questions MODIFY COLUMN question_type ENUM('multiple_choice', 'true_false', 'fill_blank', 'matching', 'essay', 'short_answer') DEFAULT 'multiple_choice'");
        echo "<div class='success'>✅ تم تحديث أنواع الأسئلة المدعومة</div>";
    } catch (PDOException $e) {
        echo "<div class='info'>ℹ️ " . $e->getMessage() . "</div>";
    }
    
    $questionColumns = [
        'num_options' => "ALTER TABLE questions ADD COLUMN num_options INT DEFAULT 4 AFTER question_type",
        'option_e' => "ALTER TABLE questions ADD COLUMN option_e VARCHAR(500) NULL AFTER option_d",
        'option_f' => "ALTER TABLE questions ADD COLUMN option_f VARCHAR(500) NULL AFTER option_e",
        'matching_pairs' => "ALTER TABLE questions ADD COLUMN matching_pairs TEXT NULL AFTER option_f",
        'correct_answer_text' => "ALTER TABLE questions ADD COLUMN correct_answer_text TEXT NULL AFTER correct_answer",
        'points' => "ALTER TABLE questions ADD COLUMN points DECIMAL(5,2) DEFAULT 1 AFTER correct_answer_text",
        'explanation' => "ALTER TABLE questions ADD COLUMN explanation TEXT NULL AFTER points",
        'requires_manual_grading' => "ALTER TABLE questions ADD COLUMN requires_manual_grading TINYINT(1) DEFAULT 0 AFTER explanation"
    ];
    
    foreach ($questionColumns as $column => $sql) {
        try {
            $pdo->exec($sql);
            echo "<div class='success'>✅ تمت إضافة عمود <code>$column</code> إلى جدول questions</div>";
            $updates[] = "questions.$column";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "<div class='info'>ℹ️ العمود <code>$column</code> موجود مسبقاً</div>";
            } else {
                echo "<div class='error'>❌ خطأ: " . $e->getMessage() . "</div>";
                $errors[] = $e->getMessage();
            }
        }
    }
    
    // 3. تحديث جدول answers - لدعم الإجابات النصية والتصحيح اليدوي
    echo "<h2>3️⃣ تحديث جدول الإجابات (answers)</h2>";
    
    $answerColumns = [
        'answer_text' => "ALTER TABLE answers ADD COLUMN answer_text TEXT NULL AFTER student_answer",
        'matching_answers' => "ALTER TABLE answers ADD COLUMN matching_answers TEXT NULL AFTER answer_text",
        'points_earned' => "ALTER TABLE answers ADD COLUMN points_earned DECIMAL(5,2) DEFAULT 0 AFTER score",
        'max_points' => "ALTER TABLE answers ADD COLUMN max_points DECIMAL(5,2) DEFAULT 1 AFTER points_earned",
        'is_graded' => "ALTER TABLE answers ADD COLUMN is_graded TINYINT(1) DEFAULT 1 AFTER max_points",
        'graded_by' => "ALTER TABLE answers ADD COLUMN graded_by INT NULL AFTER is_graded",
        'graded_at' => "ALTER TABLE answers ADD COLUMN graded_at DATETIME NULL AFTER graded_by",
        'teacher_comment' => "ALTER TABLE answers ADD COLUMN teacher_comment TEXT NULL AFTER graded_at"
    ];
    
    foreach ($answerColumns as $column => $sql) {
        try {
            $pdo->exec($sql);
            echo "<div class='success'>✅ تمت إضافة عمود <code>$column</code> إلى جدول answers</div>";
            $updates[] = "answers.$column";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "<div class='info'>ℹ️ العمود <code>$column</code> موجود مسبقاً</div>";
            } else {
                echo "<div class='error'>❌ خطأ: " . $e->getMessage() . "</div>";
                $errors[] = $e->getMessage();
            }
        }
    }
    
    // 4. تحديث جدول sessions - لدعم حالة التصحيح
    echo "<h2>4️⃣ تحديث جدول الجلسات (sessions)</h2>";
    
    $sessionColumns = [
        'requires_grading' => "ALTER TABLE sessions ADD COLUMN requires_grading TINYINT(1) DEFAULT 0 AFTER is_completed",
        'is_fully_graded' => "ALTER TABLE sessions ADD COLUMN is_fully_graded TINYINT(1) DEFAULT 1 AFTER requires_grading",
        'total_points' => "ALTER TABLE sessions ADD COLUMN total_points DECIMAL(7,2) DEFAULT 0 AFTER max_score",
        'max_points' => "ALTER TABLE sessions ADD COLUMN max_points DECIMAL(7,2) DEFAULT 0 AFTER total_points"
    ];
    
    foreach ($sessionColumns as $column => $sql) {
        try {
            $pdo->exec($sql);
            echo "<div class='success'>✅ تمت إضافة عمود <code>$column</code> إلى جدول sessions</div>";
            $updates[] = "sessions.$column";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                echo "<div class='info'>ℹ️ العمود <code>$column</code> موجود مسبقاً</div>";
            } else {
                echo "<div class='error'>❌ خطأ: " . $e->getMessage() . "</div>";
                $errors[] = $e->getMessage();
            }
        }
    }
    
    // 5. تحديث الاختبارات الموجودة بالدرجة الكلية الافتراضية
    echo "<h2>5️⃣ تحديث الاختبارات الموجودة</h2>";
    
    try {
        $stmt = $pdo->exec("UPDATE exams SET total_score = 100, pass_score = 60 WHERE total_score IS NULL OR total_score = 0");
        echo "<div class='success'>✅ تم تحديث الدرجات الافتراضية للاختبارات</div>";
    } catch (PDOException $e) {
        echo "<div class='info'>ℹ️ " . $e->getMessage() . "</div>";
    }
    
    // 6. ملخص التحديثات
    echo "<h2>📊 ملخص التحديثات</h2>";
    
    if (count($updates) > 0) {
        echo "<div class='success'><strong>✅ تم تنفيذ " . count($updates) . " تحديث بنجاح:</strong><br>";
        echo "<ul>";
        foreach ($updates as $update) {
            echo "<li>$update</li>";
        }
        echo "</ul></div>";
    }
    
    if (count($errors) > 0) {
        echo "<div class='error'><strong>❌ حدثت " . count($errors) . " أخطاء:</strong><br>";
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li>$error</li>";
        }
        echo "</ul></div>";
    }
    
    // 7. عرض أنواع الأسئلة المدعومة
    echo "<h2>📝 أنواع الأسئلة المدعومة الآن</h2>";
    echo "<table>
        <tr>
            <th>النوع</th>
            <th>الوصف</th>
            <th>التصحيح</th>
        </tr>
        <tr>
            <td><strong>اختيار من متعدد</strong></td>
            <td>2 إلى 6 خيارات حسب اختيار المعلم</td>
            <td>تلقائي</td>
        </tr>
        <tr>
            <td><strong>صح وخطأ</strong></td>
            <td>خياران فقط: صح أو خطأ</td>
            <td>تلقائي</td>
        </tr>
        <tr>
            <td><strong>أكمل الفراغ</strong></td>
            <td>الطالب يكتب الإجابة الناقصة</td>
            <td>تلقائي (مع مرونة)</td>
        </tr>
        <tr>
            <td><strong>وصّل</strong></td>
            <td>ربط العناصر من عمودين</td>
            <td>تلقائي</td>
        </tr>
        <tr>
            <td><strong>إجابة قصيرة</strong></td>
            <td>إجابة نصية قصيرة</td>
            <td>يدوي</td>
        </tr>
        <tr>
            <td><strong>إجابة مقالية</strong></td>
            <td>إجابة نصية طويلة</td>
            <td>يدوي</td>
        </tr>
    </table>";
    
    echo "<div class='warning'>
        <strong>⚠️ ملاحظة هامة:</strong><br>
        الأسئلة المقالية والإجابات القصيرة تتطلب تصحيحاً يدوياً من المعلم.
        ستظهر في صفحة النتائج مع خيار 'تصحيح' لوضع الدرجة.
    </div>";
    
    echo "<div style='text-align: center; margin-top: 30px;'>
        <a href='admin.php' class='btn'>⚙️ لوحة التحكم</a>
        <a href='index.php' class='btn'>🏠 الصفحة الرئيسية</a>
    </div>";
    
    echo "<div class='warning' style='margin-top: 20px; text-align: center;'>
        <strong>🗑️ احذف هذا الملف بعد الانتهاء لأسباب أمنية!</strong>
    </div>";
    
} catch (Exception $e) {
    echo "<div class='error'>
        <strong>❌ خطأ عام:</strong><br>
        " . $e->getMessage() . "
    </div>";
}

echo "</div></body></html>";
?>
