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
    <style>
        :root {
            --primary-yellow: #ffcc00;
            --secondary-yellow: #ffb300;
            --dark-bg: #0f0f0f;
            --card-bg: #1a1a1a;
            --text-white: #ffffff;
            --text-muted: #aaaaaa;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background: var(--dark-bg);
            background-image: radial-gradient(circle at 20% 20%, rgba(255, 204, 0, 0.05) 0%, transparent 40%),
                              radial-gradient(circle at 80% 80%, rgba(255, 204, 0, 0.05) 0%, transparent 40%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: var(--card-bg);
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            width: 100%;
            max-width: 440px;
            border: 1px solid rgba(255, 204, 0, 0.1);
        }
        
        .login-header {
            background: linear-gradient(135deg, #1a1a1a 0%, #000 100%);
            color: white;
            padding: 50px 30px;
            text-align: center;
            border-bottom: 3px solid var(--primary-yellow);
        }
        
        .login-header .icon {
            font-size: 50px;
            color: var(--primary-yellow);
            margin-bottom: 20px;
            text-shadow: 0 0 20px rgba(255, 204, 0, 0.3);
        }
        
        .login-header h1 {
            font-size: 26px;
            font-weight: 800;
            margin-bottom: 10px;
        }
        
        .login-header p {
            color: var(--text-muted);
            font-size: 15px;
        }
        
        .login-form {
            padding: 45px 35px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--primary-yellow);
            font-size: 14px;
        }
        
        .form-group input {
            width: 100%;
            padding: 16px;
            background: #111;
            border: 2px solid #222;
            border-radius: 12px;
            font-size: 16px;
            color: white;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--primary-yellow);
            background: #000;
            box-shadow: 0 0 0 4px rgba(255, 204, 0, 0.1);
        }
        
        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary-yellow) 0%, var(--secondary-yellow) 100%);
            color: #000;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(255, 204, 0, 0.3);
        }
        
        .error-message {
            background: rgba(255, 68, 68, 0.1);
            color: #ff4444;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            border: 1px solid rgba(255, 68, 68, 0.2);
            font-size: 14px;
        }
        
        .success-message {
            background: rgba(0, 200, 81, 0.1);
            color: #00c851;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            border: 1px solid rgba(0, 200, 81, 0.2);
            font-size: 14px;
        }
        
        .login-footer {
            text-align: center;
            padding: 25px;
            background: #0a0a0a;
            color: var(--text-muted);
            font-size: 13px;
            border-top: 1px solid #1a1a1a;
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
