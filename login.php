<?php
/**
 * صفحة تسجيل الدخول
 * يجب تسجيل الدخول أولاً للوصول لأي صفحة
 */

session_start();

// إذا كان المستخدم مسجل دخول بالفعل، توجيهه للصفحة الرئيسية
if (isset($_SESSION['teacher_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'config/Database.php';

$error = '';
$success = '';

// معالجة تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'يرجى إدخال البريد الإلكتروني وكلمة المرور';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            
            $stmt = $db->prepare("SELECT * FROM teachers WHERE email = ?");
            $stmt->execute([$email]);
            $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($teacher && password_verify($password, $teacher['password'])) {
                // تسجيل الدخول بنجاح
                $_SESSION['teacher_id'] = $teacher['id'];
                $_SESSION['teacher_name'] = $teacher['name'];
                $_SESSION['teacher_email'] = $teacher['email'];
                $_SESSION['is_admin'] = $teacher['is_admin'] ?? 0;
                
                header('Location: index.php');
                exit;
            } else {
                $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة';
            }
        } catch (Exception $e) {
            $error = 'حدث خطأ في الاتصال بقاعدة البيانات';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام الاختبارات الذكي</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php include 'includes/common_css.php'; ?>
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
            background-color: #f7fafc; /* light gray background */
        }
        
        .login-container {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            width: 100%;
            max-width: 440px;
            border: 1px solid var(--border-color);
        }
        
        .login-header {
            background: var(--primary); /* Dark blue */
            padding: 40px 30px;
            text-align: center;
            color: #ffffff;
        }
        
        .login-form {
            padding: 45px 35px;
        }
        
        .login-header .icon {
            font-size: 45px;
            color: var(--secondary); /* Green accent */
            margin-bottom: 15px;
        }
        
        .login-header h1 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
            color: #ffffff;
        }
        
        .login-header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 15px;
            margin: 0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 14px;
        }
        
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            background: #ffffff;
            border: 1.5px solid var(--border-color);
            border-radius: 8px;
            font-size: 15px;
            color: var(--text-dark);
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(97, 208, 155, 0.15);
        }
        
        .btn-login {
            width: 100%;
            padding: 14px;
            background: var(--secondary);
            color: #1A202C;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-top: 15px;
        }
        
        .btn-login:hover {
            background: var(--secondary-hover, #4fc28b);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(97, 208, 155, 0.25);
        }
        
        .error-message, .success-message {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
            font-weight: 600;
        }
        
        .error-message {
            background: rgba(245, 101, 101, 0.1);
            color: #C53030;
            border: 1px solid rgba(245, 101, 101, 0.2);
        }
        
        .success-message {
            background: rgba(72, 187, 120, 0.1);
            color: #2F855A;
            border: 1px solid rgba(72, 187, 120, 0.2);
        }
        
        .login-footer {
            text-align: center;
            padding: 20px;
            background: #f8fafc;
            color: var(--text-muted);
            font-size: 13px;
            border-top: 1px solid var(--border-color);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="icon"><i class="fas fa-user-shield"></i></div>
            <h1>نظام الاختبارات الذكي</h1>
            <p>لوحة تحكم المعلمين والإدارة</p>
        </div>
        
        <form class="login-form" method="POST">
            <?php if ($error): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <div class="form-group">
                <label>📧 البريد الإلكتروني</label>
                <input type="email" name="email" required placeholder="أدخل بريدك الإلكتروني" 
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>🔒 كلمة المرور</label>
                <input type="password" name="password" required placeholder="أدخل كلمة المرور">
            </div>
            
            <button type="submit" class="btn-login">
                تسجيل الدخول
            </button>
        </form>
        
        <div class="login-footer">
            نظام الاختبارات الذكي © 2024
        </div>
    </div>
</body>
</html>
