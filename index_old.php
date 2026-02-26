<?php
/**
 * الصفحة الرئيسية - عرض المواد والاختبارات
 * يجب تسجيل الدخول للوصول
 */

session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/Database.php';

$db = Database::getInstance();
$pdo = $db->getConnection();

$teacherId = $_SESSION['teacher_id'];
$isAdmin = $_SESSION['is_admin'] ?? false;
$teacherName = $_SESSION['teacher_name'] ?? 'المعلم';

// جلب الاختبارات مع المواد
try {
    if ($isAdmin) {
        $stmt = $pdo->query("
            SELECT e.*, s.name as subject_name, t.full_name as teacher_name,
                   (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) as questions_count
            FROM exams e
            LEFT JOIN subjects s ON e.subject_id = s.id
            LEFT JOIN teachers t ON s.teacher_id = t.id
            WHERE e.is_active = 1
            ORDER BY s.name, e.name
        ");
    } else {
        $stmt = $pdo->prepare("
            SELECT e.*, s.name as subject_name, t.full_name as teacher_name,
                   (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) as questions_count
            FROM exams e
            LEFT JOIN subjects s ON e.subject_id = s.id
            LEFT JOIN teachers t ON s.teacher_id = t.id
            WHERE e.is_active = 1 AND s.teacher_id = ?
            ORDER BY s.name, e.name
        ");
        $stmt->execute([$teacherId]);
    }
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $exams = [];
}

// بناء الرابط الأساسي
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$baseUrl = $protocol . '://' . $host . $path;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام الاختبارات الذكي</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <!-- CSS responsive is now included in responsive_header.php -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            color: #fff;
        }
        
        .navbar {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
            text-decoration: none;
        }
        
        .navbar-nav {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .navbar-nav a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .navbar-nav a:hover, .navbar-nav a.active {
            background: rgba(255,255,255,0.2);
            color: #fff;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255,255,255,0.8);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        .page-title {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .page-title h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .page-title p {
            color: rgba(255,255,255,0.7);
            font-size: 1.1rem;
        }
        
        .exams-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .exam-card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(255,255,255,0.1);
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .exam-card:hover {
            transform: translateY(-5px);
            background: rgba(255,255,255,0.15);
            border-color: rgba(255,255,255,0.2);
        }
        
        .exam-card h3 {
            font-size: 1.3rem;
            margin-bottom: 10px;
            color: #fff;
        }
        
        .exam-card .subject-name {
            color: #4facfe;
            font-size: 0.95rem;
            margin-bottom: 15px;
        }
        
        .exam-card .exam-info {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }
        
        .exam-card .info-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
            color: rgba(255,255,255,0.7);
        }
        
        .exam-card .teacher-name {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.6);
            padding-top: 15px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 500;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Tajawal', sans-serif;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: #1a1a2e;
        }
        
        .btn-primary:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(79, 172, 254, 0.3);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: #fff;
        }
        
        .btn-success:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(56, 239, 125, 0.3);
        }
        
        .btn-secondary {
            background: rgba(255,255,255,0.2);
            color: #fff;
        }
        
        .btn-secondary:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .no-exams {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255,255,255,0.05);
            border-radius: 16px;
            color: rgba(255,255,255,0.7);
        }
        
        .no-exams h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: #fff;
        }
        
        /* صفحة QR Code المنبثقة */
        .qr-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.9);
            z-index: 1000;
            overflow-y: auto;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .qr-modal.show {
            display: flex;
        }
        
        .qr-modal-content {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            border-radius: 24px;
            padding: 40px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.1);
            max-width: 500px;
            width: 100%;
            position: relative;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .qr-close-btn {
            position: absolute;
            top: 15px;
            left: 15px;
            background: rgba(255,255,255,0.1);
            border: none;
            color: #fff;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 1.5rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .qr-close-btn:hover {
            background: rgba(255,0,0,0.3);
        }
        
        .qr-exam-title {
            font-size: 1.8rem;
            margin-bottom: 10px;
            color: #fff;
            padding-top: 20px;
        }
        
        .qr-subject-name {
            color: #4facfe;
            font-size: 1.1rem;
            margin-bottom: 30px;
        }
        
        .qr-container {
            background: #fff;
            padding: 20px;
            border-radius: 16px;
            display: inline-block;
            margin-bottom: 25px;
        }
        
        .qr-container img {
            display: block;
            max-width: 250px;
            height: auto;
        }
        
        .qr-link {
            background: rgba(255,255,255,0.1);
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            word-break: break-all;
        }
        
        .qr-link-label {
            font-size: 0.9rem;
            color: rgba(255,255,255,0.6);
            margin-bottom: 5px;
        }
        
        .qr-link-url {
            color: #4facfe;
            font-size: 0.9rem;
            direction: ltr;
        }
        
        .qr-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }
        
        .qr-instructions {
            padding-top: 25px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .qr-instructions h4 {
            margin-bottom: 15px;
            color: rgba(255,255,255,0.9);
        }
        
        .qr-instructions ol {
            text-align: right;
            color: rgba(255,255,255,0.7);
            padding-right: 20px;
            font-size: 0.95rem;
        }
        
        .qr-instructions li {
            margin-bottom: 8px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: none;
        }
        
        .alert-success {
            background: rgba(56, 239, 125, 0.2);
            border: 1px solid rgba(56, 239, 125, 0.3);
            color: #38ef7d;
        }
        
        .alert.show {
            display: block;
        }
        
        @media (max-width: 768px) {
            /* إخفاء الهيدر القديم على الموبايل */
            .navbar {
                display: none !important;
            }
            
            .page-title h1 {
                font-size: 1.8rem;
            }
            
            .exams-grid {
                grid-template-columns: 1fr;
            }
            
            .qr-modal-content {
                padding: 20px;
                margin: 10px;
            }
            
            .qr-actions {
                flex-direction: column;
            }
            
            .qr-actions .btn {
                width: 100%;
            }
            
            /* مساحة للقوائم السفلية */
            body {
                padding-bottom: 80px;
            }
        }
        
        @media (max-width: 1024px) and (min-width: 769px) {
            /* إخفاء الهيدر القديم على التابلت أيضاً */
            .navbar.desktop-only-nav {
                display: none !important;
            }
        }
        
        /* إخفاء الهيدر القديم على الموبايل والتابلت */
        @media (max-width: 1024px) {
            .navbar.desktop-only-nav {
                display: none !important;
            }
        }
        
        /* إخفاء الهيدر الجديد على الديسكتوب */
        @media (min-width: 1025px) {
            .main-header-new {
                display: none !important;
            }
            .bottom-nav-new {
                display: none !important;
            }
            .mobile-sidebar-new {
                display: none !important;
            }
            .sidebar-overlay-new {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <?php 
    // الهيدر المتجاوب الجديد (يظهر على الموبايل والتابلت)
    $currentPage = 'home';
    include 'includes/responsive_header.php';
    ?>
    
    <!-- الهيدر القديم - يظهر فقط على Desktop -->
    <nav class="navbar desktop-only-nav">
        <a href="index.php" class="navbar-brand">📝 نظام الاختبارات الذكي</a>
        <div class="navbar-nav">
            <a href="index.php" class="active">🏠 الرئيسية</a>
            <a href="admin.php">⚙️ لوحة التحكم</a>
            <a href="results.php">📊 النتائج</a>
            <?php if ($isAdmin): ?>
            <a href="teachers.php">👥 المعلمين</a>
            <?php endif; ?>
        </div>
        <div class="user-info">
            <span>👋 مرحباً، <?php echo htmlspecialchars($teacherName); ?></span>
            <a href="logout.php" class="btn" style="padding: 6px 12px; font-size: 0.9rem; background: rgba(255,255,255,0.1);">خروج</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="page-title">
            <h1>📚 الاختبارات المتاحة</h1>
            <p>اختر اختبار لعرض رمز QR الخاص به</p>
        </div>
        
        <?php if (empty($exams)): ?>
        <div class="no-exams">
            <h3>لا توجد اختبارات متاحة</h3>
            <p>يرجى إضافة اختبارات من لوحة التحكم</p>
            <a href="admin.php" class="btn btn-primary" style="margin-top: 20px;">الذهاب للوحة التحكم</a>
        </div>
        <?php else: ?>
        <div class="exams-grid">
            <?php foreach ($exams as $exam): 
                $examUrl = $baseUrl . '/exam.php?exam_id=' . $exam['id'];
            ?>
            <div class="exam-card" data-exam='<?php echo htmlspecialchars(json_encode([
                'id' => $exam['id'],
                'name' => $exam['name'],
                'subject_name' => $exam['subject_name'] ?? 'غير محدد',
                'questions_count' => $exam['questions_count'] ?? 0,
                'num_questions' => $exam['num_questions'] ?? 10,
                'url' => $examUrl
            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>' onclick="showQRModal(this)">
                <h3><?php echo htmlspecialchars($exam['name']); ?></h3>
                <div class="subject-name">📚 <?php echo htmlspecialchars($exam['subject_name'] ?? 'غير محدد'); ?></div>
                <div class="exam-info">
                    <span class="info-item">❓ <?php echo $exam['questions_count'] ?? 0; ?> سؤال</span>
                    <span class="info-item">📝 <?php echo $exam['num_questions'] ?? 10; ?> سؤال بالاختبار</span>
                    <?php if (!empty($exam['time_limit'])): ?>
                    <span class="info-item">⏱️ <?php echo $exam['time_limit']; ?> دقيقة</span>
                    <?php endif; ?>
                </div>
                <div class="teacher-name">👨‍🏫 <?php echo htmlspecialchars($exam['teacher_name'] ?? 'غير محدد'); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- نافذة QR Code -->
    <div id="qrModal" class="qr-modal" onclick="if(event.target === this) closeQRModal();">
        <div class="qr-modal-content">
            <button class="qr-close-btn" onclick="closeQRModal()">×</button>
            
            <h2 class="qr-exam-title" id="modalExamTitle"></h2>
            <div class="qr-subject-name" id="modalSubjectName"></div>
            
            <div class="qr-container">
                <img id="qrCodeImage" src="" alt="QR Code">
            </div>
            
            <div class="qr-link">
                <div class="qr-link-label">🔗 رابط الاختبار:</div>
                <div class="qr-link-url" id="modalExamUrl"></div>
            </div>
            
            <div id="copyAlert" class="alert alert-success">
                ✅ تم نسخ الرابط بنجاح!
            </div>
            
            <div class="qr-actions">
                <button class="btn btn-primary" onclick="downloadQR()">
                    📥 تحميل QR Code
                </button>
                <button class="btn btn-success" onclick="copyExamLink()">
                    📋 نسخ الرابط
                </button>
            </div>
            
            <div class="qr-instructions">
                <h4>📱 تعليمات للطلاب:</h4>
                <ol>
                    <li>افتح تطبيق الكاميرا على هاتفك</li>
                    <li>وجّه الكاميرا نحو رمز QR</li>
                    <li>اضغط على الرابط الذي يظهر</li>
                    <li>أدخل اسمك الثلاثي واختر الفصل</li>
                    <li>ابدأ الاختبار وأجب على الأسئلة</li>
                </ol>
            </div>
        </div>
    </div>
    
    <script>
        let currentExamData = null;
        
        function showQRModal(element) {
            try {
                // قراءة البيانات من data-exam
                const examDataStr = element.getAttribute('data-exam');
                if (!examDataStr) {
                    alert('خطأ: لم يتم العثور على بيانات الاختبار');
                    return;
                }
                
                currentExamData = JSON.parse(examDataStr);
                
                // تعبئة البيانات
                document.getElementById('modalExamTitle').textContent = currentExamData.name;
                document.getElementById('modalSubjectName').textContent = '📚 ' + currentExamData.subject_name;
                document.getElementById('modalExamUrl').textContent = currentExamData.url;
                
                // إنشاء QR Code باستخدام API خارجي
                const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(currentExamData.url);
                document.getElementById('qrCodeImage').src = qrUrl;
                
                // عرض النافذة
                document.getElementById('qrModal').classList.add('show');
                document.body.style.overflow = 'hidden';
            } catch (error) {
                console.error('Error parsing exam data:', error);
                alert('خطأ في تحميل بيانات الاختبار: ' + error.message);
            }
        }
        
        function closeQRModal() {
            document.getElementById('qrModal').classList.remove('show');
            document.body.style.overflow = '';
            document.getElementById('copyAlert').classList.remove('show');
        }
        
        function downloadQR() {
            if (!currentExamData) return;
            
            // إنشاء canvas لتحميل الصورة
            const img = document.getElementById('qrCodeImage');
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            
            // حجم الصورة النهائية
            const padding = 40;
            const titleHeight = 50;
            const urlHeight = 30;
            canvas.width = 330;
            canvas.height = 330 + titleHeight + urlHeight;
            
            // خلفية بيضاء
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            
            // رسم العنوان
            ctx.fillStyle = '#1a1a2e';
            ctx.font = 'bold 18px Tajawal, Arial, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(currentExamData.name, canvas.width / 2, 30);
            
            // رسم QR Code
            const tempImg = new Image();
            tempImg.crossOrigin = 'anonymous';
            tempImg.onload = function() {
                ctx.drawImage(tempImg, 40, titleHeight, 250, 250);
                
                // رسم الرابط
                ctx.font = '10px Arial, sans-serif';
                ctx.fillStyle = '#666666';
                const shortUrl = currentExamData.url.length > 45 ? currentExamData.url.substring(0, 45) + '...' : currentExamData.url;
                ctx.fillText(shortUrl, canvas.width / 2, canvas.height - 10);
                
                // تحميل الصورة
                const link = document.createElement('a');
                link.download = 'QR_' + currentExamData.name.replace(/\s+/g, '_') + '.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
            };
            tempImg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&format=png&data=' + encodeURIComponent(currentExamData.url);
        }
        
        function copyExamLink() {
            if (!currentExamData) return;
            
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(currentExamData.url).then(function() {
                    showCopyAlert();
                }).catch(function() {
                    fallbackCopy();
                });
            } else {
                fallbackCopy();
            }
        }
        
        function fallbackCopy() {
            const textArea = document.createElement('textarea');
            textArea.value = currentExamData.url;
            textArea.style.position = 'fixed';
            textArea.style.left = '-9999px';
            document.body.appendChild(textArea);
            textArea.select();
            try {
                document.execCommand('copy');
                showCopyAlert();
            } catch (err) {
                alert('فشل نسخ الرابط');
            }
            document.body.removeChild(textArea);
        }
        
        function showCopyAlert() {
            const alert = document.getElementById('copyAlert');
            alert.classList.add('show');
            setTimeout(function() {
                alert.classList.remove('show');
            }, 2000);
        }
        
        // إغلاق بـ Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeQRModal();
            }
        });
    </script>
</body>
</html>
