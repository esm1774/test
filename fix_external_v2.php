<?php
/**
 * إصلاح جداول النتائج الخارجية - إضافة حقول بيانات المدرسة
 */

require_once 'config/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    $messages = [];
    
    // التحقق من وجود جدول external_exams وإنشاؤه إذا لم يكن موجوداً
    $db->exec("
        CREATE TABLE IF NOT EXISTS external_exams (
            id INT PRIMARY KEY AUTO_INCREMENT,
            teacher_id INT,
            exam_name VARCHAR(255) NOT NULL,
            subject_name VARCHAR(255),
            total_score DECIMAL(10,2) DEFAULT 100,
            exam_date DATE,
            -- بيانات المدرسة
            school_name VARCHAR(255),
            school_logo VARCHAR(255),
            ministry_name VARCHAR(255) DEFAULT 'وزارة التعليم',
            education_dept VARCHAR(255),
            principal_name VARCHAR(255),
            principal_title VARCHAR(100) DEFAULT 'مدير المدرسة',
            teacher_name VARCHAR(255),
            stage VARCHAR(100),
            grade VARCHAR(100),
            class_name VARCHAR(100),
            academic_year VARCHAR(50),
            semester VARCHAR(50),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $messages[] = "✅ تم التحقق من جدول external_exams";
    
    // إضافة الأعمدة الجديدة إذا لم تكن موجودة
    $newColumns = [
        'school_name' => "VARCHAR(255)",
        'school_logo' => "VARCHAR(255)",
        'ministry_name' => "VARCHAR(255) DEFAULT 'وزارة التعليم'",
        'education_dept' => "VARCHAR(255)",
        'principal_name' => "VARCHAR(255)",
        'principal_title' => "VARCHAR(100) DEFAULT 'مدير المدرسة'",
        'teacher_name' => "VARCHAR(255)",
        'stage' => "VARCHAR(100)",
        'grade' => "VARCHAR(100)",
        'class_name' => "VARCHAR(100)",
        'academic_year' => "VARCHAR(50)",
        'semester' => "VARCHAR(50)",
        'notes' => "TEXT"
    ];
    
    foreach ($newColumns as $column => $type) {
        try {
            $db->exec("ALTER TABLE external_exams ADD COLUMN $column $type");
            $messages[] = "✅ تم إضافة عمود $column";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') === false) {
                // عمود موجود مسبقاً
            }
        }
    }
    
    // التحقق من وجود جدول external_results
    $db->exec("
        CREATE TABLE IF NOT EXISTS external_results (
            id INT PRIMARY KEY AUTO_INCREMENT,
            external_exam_id INT NOT NULL,
            student_name VARCHAR(255) NOT NULL,
            class_name VARCHAR(100),
            score DECIMAL(10,2),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (external_exam_id) REFERENCES external_exams(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $messages[] = "✅ تم التحقق من جدول external_results";
    
    // عرض هيكل الجدول
    $columns = $db->query("DESCRIBE external_exams")->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<!DOCTYPE html>
    <html dir='rtl' lang='ar'>
    <head>
        <meta charset='UTF-8'>
        <title>إصلاح جداول النتائج الخارجية</title>
        <style>
            body { font-family: 'Segoe UI', Tahoma, sans-serif; padding: 20px; background: #f0f0f0; }
            .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            h1 { color: #2c3e50; }
            .success { color: green; }
            .error { color: red; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 10px; text-align: right; }
            th { background: #3498db; color: white; }
            .btn { display: inline-block; padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <h1>🔧 إصلاح جداول النتائج الخارجية</h1>";
    
    foreach ($messages as $msg) {
        echo "<p class='success'>$msg</p>";
    }
    
    echo "<h2>📋 هيكل جدول external_exams:</h2>
    <table>
        <tr><th>العمود</th><th>النوع</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    foreach ($columns as $col) {
        echo "<tr>
            <td>{$col['Field']}</td>
            <td>{$col['Type']}</td>
            <td>{$col['Null']}</td>
            <td>{$col['Key']}</td>
            <td>{$col['Default']}</td>
        </tr>";
    }
    
    echo "</table>
        <a href='external_results.php' class='btn'>← العودة للنتائج الخارجية</a>
        </div>
    </body>
    </html>";
    
} catch (PDOException $e) {
    echo "<h1>❌ خطأ</h1><p>" . $e->getMessage() . "</p>";
}
