<?php
/**
 * برنامج التثبيت التلقائي
 * Automatic Installation Script
 * نظام الاختبارات الذكي - كل طالب يحصل على أسئلة مختلفة
 */

// بيانات الاتصال - قم بتعديلها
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
    
    try {
        // محاولة الاتصال
        $pdo = new PDO("mysql:host=$DB_HOST", $DB_USER, $DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // إنشاء قاعدة البيانات
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$DB_NAME`");
        
        // إنشاء الجداول
        $sql = "
        -- جدول المواد
        CREATE TABLE IF NOT EXISTS subjects (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            code VARCHAR(10),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- جدول الفصول
        CREATE TABLE IF NOT EXISTS classes (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(50) NOT NULL UNIQUE,
            grade_level INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        -- جدول الأسئلة (بنك الأسئلة)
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

        -- جدول إعدادات الاختبار (إعدادات عامة)
        CREATE TABLE IF NOT EXISTS exam_settings (
            id INT PRIMARY KEY,
            num_questions INT DEFAULT 5,
            time_limit INT DEFAULT 15,
            pass_percentage INT DEFAULT 60,
            shuffle_questions BOOLEAN DEFAULT TRUE,
            allow_retake BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        // تنفيذ الاستعلامات
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        // إضافة الإعدادات الافتراضية
        $pdo->exec("INSERT IGNORE INTO exam_settings (id, num_questions, time_limit, pass_percentage, shuffle_questions, allow_retake) VALUES (1, 5, 15, 60, 1, 0)");
        
        // إضافة بيانات تجريبية
        $pdo->exec("
            INSERT IGNORE INTO subjects (id, name, code, description) VALUES 
            (1, 'الرياضيات', 'MATH', 'مادة الرياضيات للمرحلة الثانوية'),
            (2, 'اللغة العربية', 'ARAB', 'مادة اللغة العربية'),
            (3, 'العلوم', 'SCI', 'مادة العلوم الطبيعية'),
            (4, 'اللغة الإنجليزية', 'ENG', 'مادة اللغة الإنجليزية'),
            (5, 'التاريخ', 'HIST', 'مادة التاريخ والحضارة')
        ");
        
        $pdo->exec("
            INSERT IGNORE INTO classes (id, name, grade_level) VALUES 
            (1, 'الصف الأول', 1),
            (2, 'الصف الثاني', 2),
            (3, 'الصف الثالث', 3),
            (4, 'الصف الرابع', 4),
            (5, 'الصف الخامس', 5),
            (6, 'الصف السادس', 6)
        ");
        
        // إضافة أسئلة تجريبية (أكثر من 5 أسئلة لكل مادة)
        $pdo->exec("
            INSERT IGNORE INTO questions (id, subject_id, question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, points) VALUES 
            -- أسئلة الرياضيات (10 أسئلة)
            (1, 1, 'ما هو ناتج 25 × 4 ؟', '80', '100', '90', '110', 'B', 'easy', 1),
            (2, 1, 'ما هو الجذر التربيعي للعدد 144؟', '11', '13', '12', '14', 'C', 'easy', 1),
            (3, 1, 'إذا كان x + 5 = 12، فما قيمة x؟', '5', '6', '7', '8', 'C', 'medium', 2),
            (4, 1, 'ما هي مساحة مربع طول ضلعه 8 سم؟', '32 سم²', '64 سم²', '48 سم²', '16 سم²', 'B', 'medium', 2),
            (5, 1, 'ما هو محيط دائرة نصف قطرها 7 سم؟ (π = 22/7)', '22 سم', '44 سم', '88 سم', '154 سم', 'B', 'hard', 3),
            (6, 1, 'ما هو ناتج 15 + 27؟', '42', '52', '32', '62', 'A', 'easy', 1),
            (7, 1, 'كم يساوي 3 أس 4؟', '81', '64', '27', '12', 'A', 'medium', 2),
            (8, 1, 'ما هو ناتج 100 ÷ 25؟', '5', '4', '25', '3', 'B', 'easy', 1),
            (9, 1, 'إذا كان محيط مربع 20 سم، فما طول ضلعه؟', '4 سم', '5 سم', '10 سم', '8 سم', 'B', 'medium', 2),
            (10, 1, 'ما هو العدد الأولي بين الأعداد التالية؟', '15', '21', '17', '25', 'C', 'hard', 3),
            
            -- أسئلة اللغة العربية (10 أسئلة)
            (11, 2, 'ما هو جمع كلمة \"كتاب\"؟', 'كتابات', 'كتب', 'كاتبون', 'مكاتب', 'B', 'easy', 1),
            (12, 2, 'ما هو مضاد كلمة \"سعيد\"؟', 'فرح', 'مسرور', 'حزين', 'مبتهج', 'C', 'easy', 1),
            (13, 2, 'ما هو إعراب كلمة \"الطالبُ\" في جملة \"الطالبُ مجتهدٌ\"؟', 'فاعل مرفوع', 'مبتدأ مرفوع', 'خبر مرفوع', 'مفعول به', 'B', 'medium', 2),
            (14, 2, 'أي من التالي فعل ماضٍ؟', 'يكتب', 'اكتب', 'كتب', 'كاتب', 'C', 'easy', 1),
            (15, 2, 'ما هو نوع الهمزة في كلمة \"استغفر\"؟', 'همزة قطع', 'همزة وصل', 'همزة متوسطة', 'همزة متطرفة', 'B', 'hard', 3),
            (16, 2, 'ما هو مفرد كلمة \"أطباء\"؟', 'طب', 'طبيب', 'مطب', 'طابب', 'B', 'easy', 1),
            (17, 2, 'ما نوع الجملة: \"السماء صافية\"؟', 'جملة فعلية', 'جملة اسمية', 'شبه جملة', 'جملة شرطية', 'B', 'medium', 2),
            (18, 2, 'ما هو جذر كلمة \"مكتوب\"؟', 'كتب', 'مكت', 'كوب', 'توب', 'A', 'medium', 2),
            (19, 2, 'أي الكلمات التالية اسم فاعل؟', 'مكتوب', 'كاتب', 'كتابة', 'يكتب', 'B', 'hard', 3),
            (20, 2, 'ما إعراب الفاعل في الجملة؟', 'منصوب', 'مجرور', 'مرفوع', 'مجزوم', 'C', 'easy', 1),
            
            -- أسئلة العلوم (10 أسئلة)
            (21, 3, 'ما هو الرمز الكيميائي للماء؟', 'O2', 'CO2', 'H2O', 'NaCl', 'C', 'easy', 1),
            (22, 3, 'ما هو أكبر كوكب في المجموعة الشمسية؟', 'زحل', 'المشتري', 'أورانوس', 'نبتون', 'B', 'easy', 1),
            (23, 3, 'ما هي وحدة قياس التيار الكهربائي؟', 'فولت', 'واط', 'أمبير', 'أوم', 'C', 'medium', 2),
            (24, 3, 'أي من التالي ليس من حالات المادة؟', 'صلبة', 'سائلة', 'غازية', 'مركبة', 'D', 'easy', 1),
            (25, 3, 'ما هو العنصر الأكثر وفرة في الكون؟', 'الأكسجين', 'الكربون', 'الهيدروجين', 'النيتروجين', 'C', 'hard', 3),
            (26, 3, 'كم عدد عظام جسم الإنسان البالغ؟', '306', '206', '106', '256', 'B', 'medium', 2),
            (27, 3, 'ما هو أصغر كوكب في المجموعة الشمسية؟', 'المريخ', 'عطارد', 'الزهرة', 'بلوتو', 'B', 'easy', 1),
            (28, 3, 'ما هي الوحدة الأساسية للكائنات الحية؟', 'الذرة', 'الجزيء', 'الخلية', 'النسيج', 'C', 'medium', 2),
            (29, 3, 'ما هو الغاز الذي نتنفسه؟', 'النيتروجين', 'ثاني أكسيد الكربون', 'الأكسجين', 'الهيليوم', 'C', 'easy', 1),
            (30, 3, 'ما سرعة الضوء تقريباً؟', '300,000 كم/ث', '150,000 كم/ث', '500,000 كم/ث', '100,000 كم/ث', 'A', 'hard', 3),
            
            -- أسئلة اللغة الإنجليزية (10 أسئلة)
            (31, 4, 'What is the past tense of \"go\"?', 'goes', 'gone', 'went', 'going', 'C', 'easy', 1),
            (32, 4, 'Choose the correct article: \"___ apple a day keeps the doctor away.\"', 'A', 'An', 'The', 'No article', 'B', 'easy', 1),
            (33, 4, 'Which sentence is grammatically correct?', 'She don''t like coffee', 'She doesn''t likes coffee', 'She doesn''t like coffee', 'She not like coffee', 'C', 'medium', 2),
            (34, 4, 'What is the plural of \"child\"?', 'childs', 'childes', 'children', 'childrens', 'C', 'easy', 1),
            (35, 4, 'Choose the correct preposition: \"She is good ___ mathematics.\"', 'in', 'at', 'on', 'for', 'B', 'medium', 2),
            (36, 4, 'What is the opposite of \"big\"?', 'large', 'small', 'huge', 'tall', 'B', 'easy', 1),
            (37, 4, 'Complete: I ___ to school every day.', 'goes', 'go', 'going', 'gone', 'B', 'easy', 1),
            (38, 4, 'What is the past tense of \"eat\"?', 'eated', 'eaten', 'ate', 'eating', 'C', 'medium', 2),
            (39, 4, 'Choose the correct: \"There ___ many students in the class.\"', 'is', 'are', 'am', 'be', 'B', 'medium', 2),
            (40, 4, 'What is the comparative of \"good\"?', 'gooder', 'more good', 'better', 'best', 'C', 'hard', 3),
            
            -- أسئلة التاريخ (10 أسئلة)
            (41, 5, 'في أي عام تم فتح مكة؟', '6 هـ', '7 هـ', '8 هـ', '9 هـ', 'C', 'medium', 2),
            (42, 5, 'من هو مؤسس الدولة الأموية؟', 'عمر بن الخطاب', 'معاوية بن أبي سفيان', 'عبد الملك بن مروان', 'هارون الرشيد', 'B', 'medium', 2),
            (43, 5, 'أين وقعت معركة بدر الكبرى؟', 'المدينة المنورة', 'مكة المكرمة', 'بين مكة والمدينة', 'الطائف', 'C', 'easy', 1),
            (44, 5, 'ما هي أول جامعة في العالم الإسلامي؟', 'جامعة الأزهر', 'جامعة القرويين', 'جامعة بغداد', 'جامعة قرطبة', 'B', 'hard', 3),
            (45, 5, 'كم عدد الخلفاء الراشدين؟', '3', '4', '5', '6', 'B', 'easy', 1),
            (46, 5, 'من هو أول خليفة للمسلمين؟', 'عمر بن الخطاب', 'عثمان بن عفان', 'أبو بكر الصديق', 'علي بن أبي طالب', 'C', 'easy', 1),
            (47, 5, 'متى كانت غزوة أحد؟', '2 هـ', '3 هـ', '4 هـ', '5 هـ', 'B', 'medium', 2),
            (48, 5, 'من بنى قبة الصخرة؟', 'صلاح الدين', 'عبد الملك بن مروان', 'هارون الرشيد', 'المأمون', 'B', 'hard', 3),
            (49, 5, 'ما هي عاصمة الدولة العباسية؟', 'دمشق', 'بغداد', 'القاهرة', 'المدينة', 'B', 'easy', 1),
            (50, 5, 'من فتح الأندلس؟', 'صلاح الدين', 'طارق بن زياد', 'خالد بن الوليد', 'عمرو بن العاص', 'B', 'medium', 2)
        ");
        
        // تحديث ملف Database.php
        $configContent = "<?php
/**
 * فئة الاتصال بقاعدة البيانات
 * Database Connection Class using PDO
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
        
        $success = 'تم التثبيت بنجاح! يمكنك الآن استخدام النظام.';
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
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo h1 {
            color: #764ba2;
            font-size: 28px;
            margin-bottom: 10px;
        }
        .logo p {
            color: #666;
        }
        .steps {
            display: flex;
            justify-content: center;
            margin-bottom: 40px;
            gap: 10px;
        }
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            background: #e0e0e0;
            color: #999;
        }
        .step.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .step.done {
            background: #4caf50;
            color: white;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        input {
            width: 100%;
            padding: 14px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            font-family: 'Cairo', sans-serif;
            transition: border-color 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #764ba2;
        }
        .btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            font-family: 'Cairo', sans-serif;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }
        .alert {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
        }
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }
        .success-icon {
            text-align: center;
            margin-bottom: 20px;
        }
        .success-icon svg {
            width: 80px;
            height: 80px;
            color: #4caf50;
        }
        .links {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .links a {
            flex: 1;
            text-align: center;
            padding: 14px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .links a.primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .links a.secondary {
            background: #f5f5f5;
            color: #333;
        }
        .links a:hover {
            transform: translateY(-2px);
        }
        .warning {
            background: #fff3e0;
            color: #e65100;
            border: 1px solid #ffcc80;
            padding: 16px;
            border-radius: 12px;
            margin-top: 20px;
            text-align: center;
        }
        .feature-list {
            background: #f5f5f5;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
        }
        .feature-list h3 {
            margin-bottom: 12px;
            color: #333;
        }
        .feature-list ul {
            list-style: none;
        }
        .feature-list li {
            padding: 8px 0;
            color: #555;
        }
        .feature-list li::before {
            content: "✅ ";
        }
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
                    <li>كل طالب يحصل على أسئلة عشوائية مختلفة</li>
                    <li>QR Code واحد لجميع الطلاب</li>
                    <li>المعلم يحدد عدد الأسئلة في الإعدادات</li>
                    <li>الإجابة مرة واحدة فقط (لا يمكن إعادة الاختبار)</li>
                    <li>تخزين النتائج في قاعدة البيانات</li>
                    <li>50 سؤال تجريبي في 5 مواد</li>
                </ul>
            </div>
            
            <a href="?step=2" class="btn">ابدأ التثبيت</a>
            
        <?php elseif ($step == 2): ?>
            <h2 style="text-align: center; margin-bottom: 30px; color: #333;">إعداد قاعدة البيانات</h2>
            
            <form method="POST">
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
                    <input type="password" name="db_pass" value="<?php echo $DB_PASS; ?>">
                </div>
                <button type="submit" class="btn">تثبيت قاعدة البيانات</button>
            </form>
            
        <?php elseif ($step == 3): ?>
            <div class="success-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M9 12l2 2 4-4"/>
                </svg>
            </div>
            
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
            
            <h2 style="text-align: center; margin-bottom: 20px; color: #333;">تم التثبيت بنجاح! 🎉</h2>
            <p style="text-align: center; color: #666; margin-bottom: 20px;">
                تم إنشاء قاعدة البيانات مع 50 سؤال تجريبي في 5 مواد.<br>
                كل طالب سيحصل على أسئلة عشوائية مختلفة عند مسح QR Code!
            </p>
            
            <div class="links">
                <a href="index.php" class="primary">الصفحة الرئيسية</a>
                <a href="admin.php" class="secondary">لوحة التحكم</a>
            </div>
            
            <div class="warning">
                ⚠️ <strong>هام:</strong> يرجى حذف ملف install.php بعد التثبيت لأسباب أمنية.
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
