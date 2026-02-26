<?php
/**
 * برنامج التثبيت التلقائي
 * Automatic Installation Script
 * نظام الاختبارات الذكي - مع نظام حسابات المعلمين
 */

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'exam_system';

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// معالجة النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $DB_HOST = $_POST['db_host'] ?? $DB_HOST;
    $DB_USER = $_POST['db_user'] ?? $DB_USER;
    $DB_PASS = $_POST['db_pass'] ?? $DB_PASS;
    $DB_NAME = $_POST['db_name'] ?? $DB_NAME;
    $admin_username = $_POST['admin_username'] ?? 'admin';
    $admin_password = $_POST['admin_password'] ?? 'admin123';
    $admin_name = $_POST['admin_name'] ?? 'المدير';
    
    try {
        $pdo = new PDO("mysql:host=$DB_HOST", $DB_USER, $DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$DB_NAME`");
        
        // إنشاء الجداول
        $sql = "
        -- جدول المعلمين
        CREATE TABLE IF NOT EXISTS teachers (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(100),
            is_admin BOOLEAN DEFAULT FALSE,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- جدول المواد (مرتبطة بالمعلم)
        CREATE TABLE IF NOT EXISTS subjects (
            id INT PRIMARY KEY AUTO_INCREMENT,
            teacher_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            code VARCHAR(10),
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- جدول الفصول
        CREATE TABLE IF NOT EXISTS classes (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(50) NOT NULL UNIQUE,
            grade_level INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- جدول الأسئلة
        CREATE TABLE IF NOT EXISTS questions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            subject_id INT NOT NULL,
            question_text TEXT NOT NULL,
            question_type ENUM('multiple_choice', 'true_false', 'short_answer') DEFAULT 'multiple_choice',
            option_a VARCHAR(500),
            option_b VARCHAR(500),
            option_c VARCHAR(500),
            option_d VARCHAR(500),
            correct_answer VARCHAR(1),
            difficulty ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
            points INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- جدول الجلسات
        CREATE TABLE IF NOT EXISTS sessions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            session_id VARCHAR(100) NOT NULL UNIQUE,
            student_name VARCHAR(100) NOT NULL,
            subject_id INT NOT NULL,
            class_id INT NOT NULL,
            num_questions INT NOT NULL,
            start_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            end_time DATETIME,
            total_score INT DEFAULT 0,
            max_score INT DEFAULT 0,
            percentage DECIMAL(5,2) DEFAULT 0,
            is_completed BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
            INDEX idx_student_lookup (student_name, subject_id, class_id, is_completed)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- جدول الأسئلة المختارة لكل جلسة
        CREATE TABLE IF NOT EXISTS session_questions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            session_id INT NOT NULL,
            question_id INT NOT NULL,
            question_order INT NOT NULL,
            FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE,
            FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
            UNIQUE KEY unique_session_question (session_id, question_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- جدول الإجابات
        CREATE TABLE IF NOT EXISTS answers (
            id INT PRIMARY KEY AUTO_INCREMENT,
            session_id INT NOT NULL,
            question_id INT NOT NULL,
            student_answer VARCHAR(500),
            correct_answer VARCHAR(500),
            is_correct BOOLEAN DEFAULT FALSE,
            score INT DEFAULT 0,
            answered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE,
            FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
            UNIQUE KEY unique_answer (session_id, question_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- جدول إعدادات الاختبار لكل مادة
        CREATE TABLE IF NOT EXISTS exam_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            subject_id INT NOT NULL UNIQUE,
            num_questions INT DEFAULT 5,
            time_limit INT DEFAULT 15,
            pass_percentage INT DEFAULT 60,
            shuffle_questions BOOLEAN DEFAULT TRUE,
            allow_retake BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        // إضافة المدير
        $hashedPassword = password_hash($admin_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT IGNORE INTO teachers (id, username, password, full_name, is_admin) VALUES (1, ?, ?, ?, 1)");
        $stmt->execute([$admin_username, $hashedPassword, $admin_name]);
        
        // إضافة الفصول
        $pdo->exec("
            INSERT IGNORE INTO classes (id, name, grade_level) VALUES 
            (1, 'الصف الأول', 1),
            (2, 'الصف الثاني', 2),
            (3, 'الصف الثالث', 3),
            (4, 'الصف الرابع', 4),
            (5, 'الصف الخامس', 5),
            (6, 'الصف السادس', 6)
        ");
        
        // تحديث ملف Database.php
        $configContent = "<?php
/**
 * فئة الاتصال بقاعدة البيانات
 */

class Database {
    private const DB_HOST = '$DB_HOST';
    private const DB_NAME = '$DB_NAME';
    private const DB_USER = '$DB_USER';
    private const DB_PASS = '$DB_PASS';
    private const DB_CHARSET = 'utf8mb4';
    
    private static \$instance = null;
    private \$connection;
    
    private function __construct() {
        try {
            \$dsn = \"mysql:host=\" . self::DB_HOST . \";dbname=\" . self::DB_NAME . \";charset=\" . self::DB_CHARSET;
            \$options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => \"SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci\"
            ];
            
            \$this->connection = new PDO(\$dsn, self::DB_USER, self::DB_PASS, \$options);
        } catch (PDOException \$e) {
            die(json_encode([
                'success' => false,
                'message' => 'فشل الاتصال بقاعدة البيانات: ' . \$e->getMessage()
            ]));
        }
    }
    
    public static function getInstance(): self {
        if (self::\$instance === null) {
            self::\$instance = new self();
        }
        return self::\$instance;
    }
    
    public function getConnection(): PDO {
        return \$this->connection;
    }
    
    private function __clone() {}
    
    public function __wakeup() {
        throw new Exception(\"Cannot unserialize singleton\");
    }
}
";
        
        file_put_contents(__DIR__ . '/config/Database.php', $configContent);
        
        $success = 'تم التثبيت بنجاح!';
        $step = 3;
        
    } catch (PDOException $e) {
        $error = 'خطأ في الاتصال: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تثبيت نظام الاختبارات الذكي</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 24px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.2);
            max-width: 600px;
            width: 100%;
            padding: 40px;
        }
        .logo { text-align: center; margin-bottom: 30px; }
        .logo h1 { color: #764ba2; font-size: 28px; margin-bottom: 10px; }
        .logo p { color: #666; }
        .steps { display: flex; justify-content: center; margin-bottom: 40px; gap: 10px; }
        .step {
            width: 40px; height: 40px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: bold; background: #e0e0e0; color: #999;
        }
        .step.active { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .step.done { background: #4caf50; color: white; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        input {
            width: 100%; padding: 14px; border: 2px solid #e0e0e0;
            border-radius: 12px; font-size: 16px; font-family: 'Cairo', sans-serif;
        }
        input:focus { outline: none; border-color: #764ba2; }
        .btn {
            width: 100%; padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; border: none; border-radius: 12px;
            font-size: 18px; font-weight: 700; cursor: pointer;
            font-family: 'Cairo', sans-serif;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4); }
        .alert { padding: 16px; border-radius: 12px; margin-bottom: 20px; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .success-icon { text-align: center; margin-bottom: 20px; font-size: 80px; }
        .links { display: flex; gap: 10px; margin-top: 20px; }
        .links a {
            flex: 1; text-align: center; padding: 14px; border-radius: 12px;
            text-decoration: none; font-weight: 600;
        }
        .links a.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .links a.secondary { background: #f5f5f5; color: #333; }
        .warning {
            background: #fff3e0; color: #e65100; border: 1px solid #ffcc80;
            padding: 16px; border-radius: 12px; margin-top: 20px; text-align: center;
        }
        .section-title { font-size: 14px; color: #764ba2; margin: 20px 0 10px; font-weight: 700; }
        .feature-list { background: #f5f5f5; padding: 20px; border-radius: 12px; margin: 20px 0; }
        .feature-list h3 { margin-bottom: 12px; color: #333; }
        .feature-list ul { list-style: none; }
        .feature-list li { padding: 8px 0; color: #555; }
        .feature-list li::before { content: "✅ "; }
        .credentials {
            background: #e3f2fd; padding: 20px; border-radius: 12px;
            margin: 20px 0; border: 1px solid #90caf9;
        }
        .credentials h4 { color: #1565c0; margin-bottom: 10px; }
        .credentials p { color: #1976d2; margin: 5px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>🎓 نظام الاختبارات الذكي</h1>
            <p>معالج التثبيت التلقائي</p>
        </div>
        
        <div class="steps">
            <div class="step <?php echo $step >= 1 ? ($step > 1 ? 'done' : 'active') : ''; ?>">1</div>
            <div class="step <?php echo $step >= 2 ? ($step > 2 ? 'done' : 'active') : ''; ?>">2</div>
            <div class="step <?php echo $step >= 3 ? 'active' : ''; ?>">3</div>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($step == 1): ?>
            <h2 style="text-align: center; margin-bottom: 30px; color: #333;">مرحباً بك في معالج التثبيت</h2>
            
            <div class="feature-list">
                <h3>مميزات النظام:</h3>
                <ul>
                    <li>نظام حسابات للمعلمين - كل معلم يرى اختباراته فقط</li>
                    <li>اختيار المادة أولاً ثم يظهر QR Code</li>
                    <li>كل طالب يحصل على أسئلة عشوائية مختلفة</li>
                    <li>المعلم يحدد عدد الأسئلة في الإعدادات</li>
                    <li>الإجابة مرة واحدة فقط</li>
                </ul>
            </div>
            
            <a href="?step=2" class="btn">ابدأ التثبيت</a>
            
        <?php elseif ($step == 2): ?>
            <h2 style="text-align: center; margin-bottom: 30px; color: #333;">إعداد النظام</h2>
            
            <form method="POST">
                <div class="section-title">⚙️ إعدادات قاعدة البيانات</div>
                <div class="form-group">
                    <label>خادم قاعدة البيانات</label>
                    <input type="text" name="db_host" value="<?php echo $DB_HOST; ?>" required>
                </div>
                <div class="form-group">
                    <label>اسم قاعدة البيانات</label>
                    <input type="text" name="db_name" value="<?php echo $DB_NAME; ?>" required>
                </div>
                <div class="form-group">
                    <label>اسم المستخدم</label>
                    <input type="text" name="db_user" value="<?php echo $DB_USER; ?>" required>
                </div>
                <div class="form-group">
                    <label>كلمة المرور</label>
                    <input type="password" name="db_pass" value="">
                </div>
                
                <div class="section-title">👨‍💼 حساب المدير</div>
                <div class="form-group">
                    <label>اسم المستخدم</label>
                    <input type="text" name="admin_username" value="admin" required>
                </div>
                <div class="form-group">
                    <label>كلمة المرور</label>
                    <input type="password" name="admin_password" value="admin123" required>
                </div>
                <div class="form-group">
                    <label>الاسم الكامل</label>
                    <input type="text" name="admin_name" value="المدير" required>
                </div>
                
                <button type="submit" class="btn">تثبيت النظام</button>
            </form>
            
        <?php elseif ($step == 3): ?>
            <div class="success-icon">✅</div>
            
            <div class="alert alert-success"><?php echo $success; ?></div>
            
            <h2 style="text-align: center; margin-bottom: 20px; color: #333;">تم التثبيت بنجاح! 🎉</h2>
            
            <div class="credentials">
                <h4>🔐 بيانات تسجيل الدخول:</h4>
                <p><strong>اسم المستخدم:</strong> <?php echo $_POST['admin_username'] ?? 'admin'; ?></p>
                <p><strong>كلمة المرور:</strong> <?php echo $_POST['admin_password'] ?? 'admin123'; ?></p>
            </div>
            
            <div class="links">
                <a href="index.php" class="primary">الصفحة الرئيسية</a>
                <a href="admin.php" class="secondary">لوحة التحكم</a>
            </div>
            
            <div class="warning">
                ⚠️ <strong>هام:</strong> احذف ملف install.php بعد التثبيت لأسباب أمنية.
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
