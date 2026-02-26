<?php
/**
 * إصلاح جداول النتائج الخارجية
 * Fix External Results Tables
 */

session_start();

// التحقق من تسجيل الدخول كمدير
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/Database.php';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
} catch (Exception $e) {
    die('خطأ في الاتصال بقاعدة البيانات: ' . $e->getMessage());
}

$messages = [];

// إنشاء جدول الاختبارات الخارجية
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS external_exams (
            id INT PRIMARY KEY AUTO_INCREMENT,
            exam_name VARCHAR(255) NOT NULL,
            subject_name VARCHAR(255),
            subject_id INT DEFAULT NULL,
            teacher_id INT NOT NULL,
            total_score INT DEFAULT 100,
            exam_date DATE,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $messages[] = ['type' => 'success', 'text' => '✅ تم إنشاء/التحقق من جدول external_exams'];
} catch (Exception $e) {
    $messages[] = ['type' => 'error', 'text' => '❌ خطأ في جدول external_exams: ' . $e->getMessage()];
}

// إنشاء جدول النتائج الخارجية
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS external_results (
            id INT PRIMARY KEY AUTO_INCREMENT,
            external_exam_id INT NOT NULL,
            student_name VARCHAR(255) NOT NULL,
            class_name VARCHAR(100),
            score DECIMAL(10,2) NOT NULL,
            percentage DECIMAL(5,2),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (external_exam_id) REFERENCES external_exams(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $messages[] = ['type' => 'success', 'text' => '✅ تم إنشاء/التحقق من جدول external_results'];
} catch (Exception $e) {
    $messages[] = ['type' => 'error', 'text' => '❌ خطأ في جدول external_results: ' . $e->getMessage()];
}

// إضافة عمود subject_id إذا لم يكن موجوداً
try {
    $pdo->exec("ALTER TABLE external_exams ADD COLUMN IF NOT EXISTS subject_id INT DEFAULT NULL");
    $messages[] = ['type' => 'success', 'text' => '✅ تم التحقق من عمود subject_id'];
} catch (Exception $e) {
    // قد يكون موجوداً بالفعل
}

// إضافة عمود subject_name إذا لم يكن موجوداً
try {
    $pdo->exec("ALTER TABLE external_exams ADD COLUMN IF NOT EXISTS subject_name VARCHAR(255)");
    $messages[] = ['type' => 'success', 'text' => '✅ تم التحقق من عمود subject_name'];
} catch (Exception $e) {
    // قد يكون موجوداً بالفعل
}

// إضافة عمود percentage إذا لم يكن موجوداً
try {
    $pdo->exec("ALTER TABLE external_results ADD COLUMN IF NOT EXISTS percentage DECIMAL(5,2)");
    $messages[] = ['type' => 'success', 'text' => '✅ تم التحقق من عمود percentage'];
} catch (Exception $e) {
    // قد يكون موجوداً بالفعل
}

// تحديث النسب المئوية للنتائج الموجودة
try {
    $pdo->exec("
        UPDATE external_results er
        JOIN external_exams ee ON er.external_exam_id = ee.id
        SET er.percentage = (er.score / ee.total_score * 100)
        WHERE er.percentage IS NULL OR er.percentage = 0
    ");
    $messages[] = ['type' => 'success', 'text' => '✅ تم تحديث النسب المئوية'];
} catch (Exception $e) {
    $messages[] = ['type' => 'warning', 'text' => '⚠️ تحديث النسب: ' . $e->getMessage()];
}

// عرض هيكل الجداول
$tables = ['external_exams', 'external_results'];
$structures = [];

foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("DESCRIBE $table");
        $structures[$table] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $structures[$table] = ['error' => $e->getMessage()];
    }
}

// إحصائيات
$stats = [];
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM external_exams");
    $stats['exams'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM external_results");
    $stats['results'] = $stmt->fetchColumn();
} catch (Exception $e) {
    $stats['error'] = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إصلاح جداول النتائج الخارجية</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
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
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 1.8em;
        }
        .message {
            padding: 12px 20px;
            border-radius: 10px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .message.success { background: #d4edda; color: #155724; }
        .message.error { background: #f8d7da; color: #721c24; }
        .message.warning { background: #fff3cd; color: #856404; }
        
        .section {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        .section h3 {
            margin-bottom: 15px;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 20px;
        }
        th, td {
            padding: 10px 15px;
            text-align: right;
            border-bottom: 1px solid #eee;
        }
        th { background: #667eea; color: white; }
        tr:hover { background: #f0f0f0; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 15px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .stat-number { font-size: 2em; font-weight: bold; }
        .stat-label { opacity: 0.9; }
        
        .btn {
            display: inline-block;
            padding: 12px 25px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin-top: 20px;
            transition: all 0.3s;
        }
        .btn:hover { background: #5a6fd6; transform: translateY(-2px); }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        
        .actions {
            text-align: center;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 إصلاح جداول النتائج الخارجية</h1>
        
        <div class="messages">
            <?php foreach ($messages as $msg): ?>
            <div class="message <?php echo $msg['type']; ?>">
                <?php echo $msg['text']; ?>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="section">
            <h3>📊 إحصائيات</h3>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['exams'] ?? 0; ?></div>
                    <div class="stat-label">اختبارات خارجية</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['results'] ?? 0; ?></div>
                    <div class="stat-label">نتائج مسجلة</div>
                </div>
            </div>
        </div>
        
        <?php foreach ($structures as $table => $columns): ?>
        <div class="section">
            <h3>📋 هيكل جدول: <?php echo $table; ?></h3>
            <?php if (isset($columns['error'])): ?>
            <p style="color: #dc3545;">❌ <?php echo $columns['error']; ?></p>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>العمود</th>
                        <th>النوع</th>
                        <th>Null</th>
                        <th>المفتاح</th>
                        <th>الافتراضي</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($columns as $col): ?>
                    <tr>
                        <td><strong><?php echo $col['Field']; ?></strong></td>
                        <td><?php echo $col['Type']; ?></td>
                        <td><?php echo $col['Null']; ?></td>
                        <td><?php echo $col['Key']; ?></td>
                        <td><?php echo $col['Default'] ?? '-'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        
        <div class="actions">
            <a href="external_results.php" class="btn">📥 الذهاب للنتائج الخارجية</a>
            <a href="results.php" class="btn">📊 الذهاب للنتائج</a>
            <a href="admin.php" class="btn">🏠 لوحة التحكم</a>
        </div>
        
        <p style="text-align: center; margin-top: 30px; color: #dc3545;">
            ⚠️ يرجى حذف هذا الملف بعد الانتهاء من الإصلاح
        </p>
    </div>
</body>
</html>
