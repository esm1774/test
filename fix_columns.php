<?php
/**
 * إصلاح الأعمدة المفقودة في قاعدة البيانات
 */

require_once 'config/Database.php';

$db = Database::getInstance();
$pdo = $db->getConnection();

$results = [];

echo "<!DOCTYPE html>
<html dir='rtl' lang='ar'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>إصلاح الأعمدة المفقودة</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f5f5f5; padding: 20px; direction: rtl; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2196F3; text-align: center; }
        .success { color: #4CAF50; }
        .error { color: #f44336; }
        .info { color: #2196F3; }
        .warning { color: #FF9800; }
        .step { background: #f9f9f9; padding: 15px; margin: 10px 0; border-radius: 8px; border-right: 4px solid #2196F3; }
        .btn { display: inline-block; padding: 12px 30px; background: #4CAF50; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .btn:hover { background: #388E3C; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: right; }
        th { background: #f5f5f5; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔧 إصلاح الأعمدة المفقودة</h1>";

try {
    // قائمة الأعمدة المطلوبة لكل جدول
    $columns_to_add = [
        'questions' => [
            'exam_id' => "INT NULL",
            'question_type' => "ENUM('multiple_choice', 'true_false', 'fill_blank', 'matching', 'short_answer', 'essay', 'file_upload') DEFAULT 'multiple_choice'",
            'num_options' => "INT DEFAULT 4",
            'option_e' => "VARCHAR(500) NULL",
            'option_f' => "VARCHAR(500) NULL",
            'correct_answer_text' => "TEXT NULL",
            'matching_pairs' => "TEXT NULL",
            'points' => "DECIMAL(5,2) DEFAULT 1",
            'explanation' => "TEXT NULL",
            'requires_manual_grading' => "TINYINT(1) DEFAULT 0",
            'file_upload_settings' => "TEXT NULL",
            'question_image' => "VARCHAR(255) NULL"
        ],
        'exams' => [
            'total_score' => "DECIMAL(10,2) DEFAULT 100",
            'pass_score' => "DECIMAL(5,2) DEFAULT 60",
            'is_active' => "TINYINT(1) DEFAULT 1",
            'show_result_to_student' => "TINYINT(1) DEFAULT 1",
            'show_correct_answers' => "TINYINT(1) DEFAULT 0",
            'allow_retake' => "TINYINT(1) DEFAULT 0",
            'max_attempts' => "INT DEFAULT 1",
            'shuffle_questions' => "TINYINT(1) DEFAULT 1",
            'shuffle_options' => "TINYINT(1) DEFAULT 1",
            'is_scheduled' => "TINYINT(1) DEFAULT 0",
            'start_datetime' => "DATETIME NULL",
            'end_datetime' => "DATETIME NULL"
        ],
        'sessions' => [
            'exam_id' => "INT NULL",
            'total_points' => "DECIMAL(10,2) DEFAULT 0",
            'max_points' => "DECIMAL(10,2) DEFAULT 0",
            'requires_grading' => "TINYINT(1) DEFAULT 0",
            'is_fully_graded' => "TINYINT(1) DEFAULT 1",
            'attempt_number' => "INT DEFAULT 1"
        ],
        'answers' => [
            'answer_text' => "TEXT NULL",
            'matching_answers' => "TEXT NULL",
            'points_earned' => "DECIMAL(5,2) DEFAULT 0",
            'max_points' => "DECIMAL(5,2) DEFAULT 1",
            'is_graded' => "TINYINT(1) DEFAULT 0",
            'graded_by' => "INT NULL",
            'graded_at' => "DATETIME NULL",
            'teacher_comment' => "TEXT NULL",
            'uploaded_files' => "TEXT NULL"
        ],
        'session_questions' => [
            'points' => "DECIMAL(5,2) DEFAULT 1"
        ],
        'classes' => [
            'is_active' => "TINYINT(1) DEFAULT 1",
            'description' => "TEXT NULL"
        ],
        'teachers' => [
            'full_name' => "VARCHAR(255) NULL",
            'is_admin' => "TINYINT(1) DEFAULT 0"
        ],
        'subjects' => [
            'teacher_id' => "INT NULL",
            'is_active' => "TINYINT(1) DEFAULT 1",
            'num_questions' => "INT DEFAULT 10"
        ]
    ];

    echo "<h2>📋 إضافة الأعمدة المفقودة</h2>";
    echo "<table><tr><th>الجدول</th><th>العمود</th><th>الحالة</th></tr>";

    foreach ($columns_to_add as $table => $columns) {
        foreach ($columns as $column => $definition) {
            try {
                // تحقق من وجود العمود
                $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
                if ($stmt->rowCount() == 0) {
                    // العمود غير موجود، أضفه
                    $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
                    echo "<tr><td>$table</td><td>$column</td><td class='success'>✅ تمت الإضافة</td></tr>";
                } else {
                    echo "<tr><td>$table</td><td>$column</td><td class='info'>✓ موجود مسبقاً</td></tr>";
                }
            } catch (Exception $e) {
                // قد يكون الجدول غير موجود
                echo "<tr><td>$table</td><td>$column</td><td class='warning'>⚠️ " . $e->getMessage() . "</td></tr>";
            }
        }
    }

    echo "</table>";

    // إنشاء جدول student_files إذا لم يكن موجوداً
    echo "<h2>📁 إنشاء جدول ملفات الطلاب</h2>";
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS student_files (
        id INT PRIMARY KEY AUTO_INCREMENT,
        session_id INT NOT NULL,
        question_id INT NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        original_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        file_type VARCHAR(100),
        file_size INT,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_session (session_id),
        INDEX idx_question (question_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    echo "<div class='step'><span class='success'>✅</span> جدول student_files جاهز</div>";

    // إنشاء مجلد رفع الملفات
    $upload_dir = 'uploads/student_files/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
        echo "<div class='step'><span class='success'>✅</span> تم إنشاء مجلد الرفع: $upload_dir</div>";
    } else {
        echo "<div class='step'><span class='info'>✓</span> مجلد الرفع موجود: $upload_dir</div>";
    }

    // إنشاء ملف .htaccess للحماية
    $htaccess_content = "# منع تنفيذ PHP
<FilesMatch \"\.php$\">
    Order Deny,Allow
    Deny from all
</FilesMatch>

# السماح بالملفات المسموحة فقط
<FilesMatch \"\.(jpg|jpeg|png|gif|pdf|doc|docx)$\">
    Order Allow,Deny
    Allow from all
</FilesMatch>";
    
    file_put_contents($upload_dir . '.htaccess', $htaccess_content);
    echo "<div class='step'><span class='success'>✅</span> تم إنشاء ملف الحماية .htaccess</div>";

    // تحديث الأسئلة القديمة
    echo "<h2>🔄 تحديث البيانات</h2>";
    
    // تحديث الأسئلة بدون exam_id
    $stmt = $pdo->query("SELECT COUNT(*) FROM questions WHERE exam_id IS NULL");
    $count = $stmt->fetchColumn();
    
    if ($count > 0) {
        // جلب الاختبارات حسب المادة
        $pdo->exec("
            UPDATE questions q
            JOIN exams e ON q.subject_id = e.subject_id
            SET q.exam_id = e.id
            WHERE q.exam_id IS NULL
        ");
        echo "<div class='step'><span class='success'>✅</span> تم ربط $count سؤال بالاختبارات</div>";
    } else {
        echo "<div class='step'><span class='info'>✓</span> جميع الأسئلة مرتبطة بالاختبارات</div>";
    }

    // تحديث نوع السؤال للأسئلة القديمة
    $pdo->exec("UPDATE questions SET question_type = 'multiple_choice' WHERE question_type IS NULL OR question_type = ''");
    echo "<div class='step'><span class='success'>✅</span> تم تحديث أنواع الأسئلة</div>";

    // تعيين requires_manual_grading للأسئلة المقالية ورفع الملفات
    $pdo->exec("UPDATE questions SET requires_manual_grading = 1 WHERE question_type IN ('essay', 'short_answer', 'file_upload')");
    echo "<div class='step'><span class='success'>✅</span> تم تعيين التصحيح اليدوي للأسئلة المقالية</div>";

    echo "<h2 class='success'>✅ تم الإصلا�� بنجاح!</h2>";
    
    echo "<div style='text-align: center; margin-top: 30px;'>
        <a href='admin.php' class='btn'>🔧 لوحة التحكم</a>
        <a href='index.php' class='btn' style='background: #2196F3;'>🏠 الصفحة الرئيسية</a>
    </div>";

    echo "<div class='step' style='background: #fff3e0; border-color: #FF9800; margin-top: 20px;'>
        <strong>⚠️ تنبيه أمني:</strong> يرجى حذف هذا الملف (fix_columns.php) بعد الانتهاء من الإصلاح.
    </div>";

} catch (Exception $e) {
    echo "<div class='step' style='border-color: #f44336;'>
        <span class='error'>❌ خطأ:</span> " . $e->getMessage() . "
    </div>";
}

echo "</div></body></html>";
?>
