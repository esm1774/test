<?php
/**
 * إعدادات المدرسة
 * School Settings
 */

session_start();
require_once 'config/Database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

// فقط المدير يمكنه تعديل إعدادات المدرسة
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];

$db = Database::getInstance();
$pdo = $db->getConnection();
$message = '';
$messageType = '';

// إنشاء جدول الإعدادات إذا لم يكن موجوداً
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS school_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Exception $e) {
    // الجدول موجود
}

// معالجة حفظ الإعدادات
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    $settings = [
        'school_name' => $_POST['school_name'] ?? '',
        'school_logo' => $_POST['school_logo'] ?? '',
        'principal_name' => $_POST['principal_name'] ?? '',
        'principal_title' => $_POST['principal_title'] ?? 'مدير المدرسة',
        'school_stage' => $_POST['school_stage'] ?? '',
        'school_address' => $_POST['school_address'] ?? '',
        'school_phone' => $_POST['school_phone'] ?? '',
        'school_email' => $_POST['school_email'] ?? '',
        'ministry_name' => $_POST['ministry_name'] ?? 'وزارة التعليم',
        'education_dept' => $_POST['education_dept'] ?? '',
        'school_year' => $_POST['school_year'] ?? date('Y') . '/' . (date('Y') + 1),
        'semester' => $_POST['semester'] ?? 'الفصل الدراسي الأول'
    ];
    
    try {
        foreach ($settings as $key => $value) {
            $stmt = $pdo->prepare("INSERT INTO school_settings (setting_key, setting_value) 
                                   VALUES (?, ?) 
                                   ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $value, $value]);
        }
        
        // رفع الشعار إذا تم اختياره
        if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileName = 'school_logo_' . time() . '.' . pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION);
            $uploadPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['logo_file']['tmp_name'], $uploadPath)) {
                $stmt = $pdo->prepare("INSERT INTO school_settings (setting_key, setting_value) 
                                       VALUES ('school_logo', ?) 
                                       ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$uploadPath, $uploadPath]);
            }
        }
        
        $message = 'تم حفظ الإعدادات بنجاح';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'حدث خطأ: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// جلب الإعدادات الحالية
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM school_settings");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    // الجدول قد لا يكون موجوداً
}

// القيم الافتراضية
$defaults = [
    'school_name' => '',
    'school_logo' => '',
    'principal_name' => '',
    'principal_title' => 'مدير المدرسة',
    'school_stage' => '',
    'school_address' => '',
    'school_phone' => '',
    'school_email' => '',
    'ministry_name' => 'وزارة التعليم',
    'education_dept' => '',
    'school_year' => date('Y') . '/' . (date('Y') + 1),
    'semester' => 'الفصل الدراسي الأول'
];

$settings = array_merge($defaults, $settings);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعدادات المدرسة - نظام الاختبارات</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #333;
            font-size: 1.5rem;
        }
        
        .header-links a {
            color: #667eea;
            text-decoration: none;
            margin-right: 15px;
            font-weight: 500;
        }
        
        .header-links a:hover {
            text-decoration: underline;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            margin-bottom: 20px;
        }
        
        .card-title {
            font-size: 1.3rem;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .logo-preview {
            width: 150px;
            height: 150px;
            border: 2px dashed #ccc;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            overflow: hidden;
            background: #f5f5f5;
        }
        
        .logo-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .logo-preview .placeholder {
            color: #999;
            text-align: center;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .preview-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            margin-top: 30px;
        }
        
        .preview-header {
            text-align: center;
            padding: 20px;
            border: 2px solid #ddd;
            border-radius: 10px;
            background: white;
        }
        
        .preview-header img {
            max-height: 80px;
            margin-bottom: 10px;
        }
        
        .preview-header h2 {
            font-size: 1.2rem;
            color: #333;
            margin-bottom: 5px;
        }
        
        .preview-header p {
            color: #666;
            font-size: 0.9rem;
            margin: 3px 0;
        }
        
        .readonly-notice {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
        <?php
        // الهيدر المتجاوب الجديد (يظهر على الموبايل والتابلت فقط)
    $currentPage = 'school_settings';
    include 'includes/responsive_header.php';
    ?>
    <div class="container">
        <div class="header">
            <h1>⚙️ إعدادات المدرسة</h1>
            <div class="header-links">
                <a href="admin.php">🎛️ لوحة التحكم</a>
                <a href="results.php">📊 النتائج</a>
                <a href="index.php">🏠 الرئيسية</a>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!$isAdmin): ?>
            <div class="readonly-notice">
                ⚠️ عرض فقط - فقط مدير النظام يمكنه تعديل إعدادات المدرسة
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <!-- معلومات المدرسة الأساسية -->
            <div class="card">
                <h2 class="card-title">🏫 معلومات المدرسة الأساسية</h2>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>شعار المدرسة</label>
                        <div class="logo-preview" id="logoPreview">
                            <?php if (!empty($settings['school_logo']) && file_exists($settings['school_logo'])): ?>
                                <img src="<?php echo htmlspecialchars($settings['school_logo']); ?>" alt="شعار المدرسة">
                            <?php else: ?>
                                <div class="placeholder">📷<br>اختر صورة</div>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="logo_file" id="logoFile" accept="image/*" <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label>اسم المدرسة *</label>
                        <input type="text" name="school_name" value="<?php echo htmlspecialchars($settings['school_name']); ?>" 
                               placeholder="مثال: مدرسة الأمل الابتدائية" required <?php echo !$isAdmin ? 'readonly' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label>المرحلة الدراسية</label>
                        <select name="school_stage" <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                            <option value="">اختر المرحلة</option>
                            <option value="ابتدائي" <?php echo $settings['school_stage'] === 'ابتدائي' ? 'selected' : ''; ?>>المرحلة الابتدائية</option>
                            <option value="متوسط" <?php echo $settings['school_stage'] === 'متوسط' ? 'selected' : ''; ?>>المرحلة المتوسطة</option>
                            <option value="ثانوي" <?php echo $settings['school_stage'] === 'ثانوي' ? 'selected' : ''; ?>>المرحلة الثانوية</option>
                            <option value="جامعي" <?php echo $settings['school_stage'] === 'جامعي' ? 'selected' : ''; ?>>المرحلة الجامعية</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>اسم المدير/ة</label>
                        <input type="text" name="principal_name" value="<?php echo htmlspecialchars($settings['principal_name']); ?>" 
                               placeholder="مثال: أ. محمد أحمد الشمري" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label>المسمى الوظيفي للمدير</label>
                        <select name="principal_title" <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                            <option value="مدير المدرسة" <?php echo $settings['principal_title'] === 'مدير المدرسة' ? 'selected' : ''; ?>>مدير المدرسة</option>
                            <option value="مديرة المدرسة" <?php echo $settings['principal_title'] === 'مديرة المدرسة' ? 'selected' : ''; ?>>مديرة المدرسة</option>
                            <option value="قائد المدرسة" <?php echo $settings['principal_title'] === 'قائد المدرسة' ? 'selected' : ''; ?>>قائد المدرسة</option>
                            <option value="قائدة المدرسة" <?php echo $settings['principal_title'] === 'قائدة المدرسة' ? 'selected' : ''; ?>>قائدة المدرسة</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- معلومات الجهة التعليمية -->
            <div class="card">
                <h2 class="card-title">🏛️ معلومات الجهة التعليمية</h2>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>اسم الوزارة</label>
                        <input type="text" name="ministry_name" value="<?php echo htmlspecialchars($settings['ministry_name']); ?>" 
                               placeholder="مثال: وزارة التعليم" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label>إدارة التعليم</label>
                        <input type="text" name="education_dept" value="<?php echo htmlspecialchars($settings['education_dept']); ?>" 
                               placeholder="مثال: إدارة تعليم الرياض" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label>العام الدراسي</label>
                        <input type="text" name="school_year" value="<?php echo htmlspecialchars($settings['school_year']); ?>" 
                               placeholder="مثال: 1445/1446" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label>الفصل الدراسي</label>
                        <select name="semester" <?php echo !$isAdmin ? 'disabled' : ''; ?>>
                            <option value="الفصل الدراسي الأول" <?php echo $settings['semester'] === 'الفصل الدراسي الأول' ? 'selected' : ''; ?>>الفصل الدراسي الأول</option>
                            <option value="الفصل الدراسي الثاني" <?php echo $settings['semester'] === 'الفصل الدراسي الثاني' ? 'selected' : ''; ?>>الفصل الدراسي الثاني</option>
                            <option value="الفصل الدراسي الثالث" <?php echo $settings['semester'] === 'الفصل الدراسي الثالث' ? 'selected' : ''; ?>>الفصل الدراسي الثالث</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- معلومات التواصل -->
            <div class="card">
                <h2 class="card-title">📞 معلومات التواصل</h2>
                
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>عنوان المدرسة</label>
                        <input type="text" name="school_address" value="<?php echo htmlspecialchars($settings['school_address']); ?>" 
                               placeholder="مثال: حي النزهة، شارع الملك فهد، الرياض" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label>رقم الهاتف</label>
                        <input type="text" name="school_phone" value="<?php echo htmlspecialchars($settings['school_phone']); ?>" 
                               placeholder="مثال: 0112345678" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label>البريد الإلكتروني</label>
                        <input type="email" name="school_email" value="<?php echo htmlspecialchars($settings['school_email']); ?>" 
                               placeholder="مثال: info@school.edu.sa" <?php echo !$isAdmin ? 'readonly' : ''; ?>>
                    </div>
                </div>
            </div>
            
            <?php if ($isAdmin): ?>
            <div class="actions">
                <button type="submit" class="btn btn-primary">💾 حفظ الإعدادات</button>
            </div>
            <?php endif; ?>
            
            <!-- معاينة -->
            <div class="preview-section">
                <h3 style="text-align: center; margin-bottom: 20px; color: #333;">👁️ معاينة ترويسة التقرير</h3>
                <div class="preview-header">
                    <?php if (!empty($settings['school_logo']) && file_exists($settings['school_logo'])): ?>
                        <img src="<?php echo htmlspecialchars($settings['school_logo']); ?>" alt="شعار المدرسة">
                    <?php endif; ?>
                    <p style="color: #666; font-size: 0.85rem;"><?php echo htmlspecialchars($settings['ministry_name']); ?></p>
                    <p style="color: #666; font-size: 0.85rem;"><?php echo htmlspecialchars($settings['education_dept']); ?></p>
                    <h2><?php echo htmlspecialchars($settings['school_name']) ?: 'اسم المدرسة'; ?></h2>
                    <p><?php echo htmlspecialchars($settings['school_stage']); ?></p>
                    <p style="margin-top: 10px; font-size: 0.85rem;">
                        العام الدراسي: <?php echo htmlspecialchars($settings['school_year']); ?> | 
                        <?php echo htmlspecialchars($settings['semester']); ?>
                    </p>
                </div>
            </div>
        </form>
    </div>
    
    <script>
        // معاينة الشعار عند اختياره
        document.getElementById('logoFile')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('logoPreview').innerHTML = 
                        '<img src="' + e.target.result + '" alt="معاينة الشعار">';
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>
