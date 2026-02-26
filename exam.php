<?php
/**
 * صفحة الاختبار للطالب
 * يصل إليها الطالب عبر مسح QR Code
 */

// تشغيل الجلسة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تضمين ملف الاتصال بقاعدة البيانات
require_once 'config/Database.php';

// الحصول على معرف الاختبار من الرابط
$examId = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : (isset($_GET['exam']) ? intval($_GET['exam']) : 0);
// fallback: إذا أُرسل النموذج عبر POST وفُقد exam_id من GET
if ($examId <= 0 && isset($_POST['exam_id'])) {
    $examId = intval($_POST['exam_id']);
}

// التحقق من وجود معرف الاختبار
if ($examId <= 0) {
    $error = "رابط الاختبار غير صحيح";
}

// جلب بيانات الاختبار
$exam = null;
$subject = null;
$classes = [];
$examSettings = null;

if (!isset($error)) {
    try {
        $pdo = Database::getInstance()->getConnection();
        
        // جلب بيانات الاختبار
        $stmt = $pdo->prepare("
            SELECT e.*, s.name as subject_name, s.id as subject_id,
                   COALESCE(t.full_name, t.name, 'غير محدد') as teacher_name
            FROM exams e
            LEFT JOIN subjects s ON e.subject_id = s.id
            LEFT JOIN teachers t ON s.teacher_id = t.id
            WHERE e.id = ? AND e.is_active = 1
        ");
        $stmt->execute([$examId]);
        $exam = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$exam) {
            $error = "الاختبار غير موجود أو غير مفعّل";
        } else {
            $subject = [
                'id' => $exam['subject_id'],
                'name' => $exam['subject_name']
            ];
            
            // التحقق من جدولة الاختبار
            $isScheduled = isset($exam['is_scheduled']) && $exam['is_scheduled'];
            $startDatetime = $exam['start_datetime'] ?? null;
            $endDatetime = $exam['end_datetime'] ?? null;
            
            $now = new DateTime();
            $examNotStarted = false;
            $examEnded = false;
            
            if ($isScheduled) {
                if ($startDatetime && $now < new DateTime($startDatetime)) {
                    $examNotStarted = true;
                }
                if ($endDatetime && $now > new DateTime($endDatetime)) {
                    $examEnded = true;
                }
            }
            
            // جلب الفصول النشطة
            $classesQuery = "SELECT * FROM classes WHERE 1=1";
            if ($pdo->query("SHOW COLUMNS FROM classes LIKE 'is_active'")->rowCount() > 0) {
                $classesQuery .= " AND is_active = 1";
            }
            $classesQuery .= " ORDER BY name";
            $classes = $pdo->query($classesQuery)->fetchAll(PDO::FETCH_ASSOC);
            
            // إعدادات الاختبار
            $examSettings = [
                'num_questions' => $exam['num_questions'] ?? 10,
                'show_result' => $exam['show_result_to_student'] ?? 1,
                'show_correct_answers' => $exam['show_correct_answers'] ?? 0,
                'allow_retake' => $exam['allow_multiple_attempts'] ?? 0,
                'max_attempts' => $exam['max_attempts'] ?? 1
            ];
        }
    } catch (Exception $e) {
        $error = "حدث خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($exam) ? htmlspecialchars($exam['name']) : 'الاختبار'; ?></title>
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
            max-width: 800px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            margin-bottom: 20px;
        }
        
        .error-card {
            text-align: center;
            padding: 60px 30px;
        }
        
        .error-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .error-title {
            font-size: 24px;
            color: #e74c3c;
            margin-bottom: 10px;
        }
        
        .error-message {
            color: #666;
        }
        
        /* شاشة الجدولة */
        .schedule-card {
            text-align: center;
            padding: 60px 30px;
        }
        
        .schedule-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .schedule-title {
            font-size: 24px;
            color: #3498db;
            margin-bottom: 10px;
        }
        
        .countdown {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 30px 0;
        }
        
        .countdown-item {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            min-width: 70px;
            text-align: center;
        }
        
        .countdown-number {
            font-size: 28px;
            font-weight: bold;
        }
        
        .countdown-label {
            font-size: 12px;
            opacity: 0.9;
        }
        
        /* نموذج البيانات */
        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .form-icon {
            font-size: 60px;
            margin-bottom: 15px;
        }
        
        .form-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 5px;
        }
        
        .form-subtitle {
            color: #666;
        }
        
        .exam-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 25px;
            text-align: center;
        }
        
        .exam-name {
            font-size: 18px;
            font-weight: bold;
            color: #667eea;
        }
        
        .subject-name {
            color: #666;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        
        .form-group label .required {
            color: #e74c3c;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-hint {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            width: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        /* شاشة الاختبار */
        .quiz-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .progress-container {
            flex: 1;
            min-width: 200px;
        }
        
        .progress-text {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .progress-bar {
            height: 10px;
            background: #e0e0e0;
            border-radius: 5px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            transition: width 0.3s;
        }
        
        .timer {
            background: #f8f9fa;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: bold;
            color: #667eea;
        }
        
        .question-card {
            margin-bottom: 20px;
        }
        
        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .question-number {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        
        .question-type {
            background: #f0f0f0;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            color: #666;
        }
        
        .question-text {
            font-size: 18px;
            line-height: 1.8;
            color: #333;
            margin-bottom: 20px;
        }
        
        .question-image {
            max-width: 100%;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        /* خيارات الاختيار من متعدد */
        .options-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .option-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .option-item:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .option-item.selected {
            border-color: #667eea;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
        }
        
        .option-letter {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-left: 15px;
            transition: all 0.3s;
        }
        
        .option-item.selected .option-letter {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .option-text {
            flex: 1;
            font-size: 16px;
        }
        
        /* أسئلة صح وخطأ */
        .true-false-options {
            display: flex;
            gap: 15px;
        }
        
        .tf-option {
            flex: 1;
            padding: 20px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .tf-option:hover {
            border-color: #667eea;
        }
        
        .tf-option.selected {
            border-color: #667eea;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
        }
        
        .tf-option.true-option.selected {
            border-color: #27ae60;
            background: rgba(39, 174, 96, 0.1);
        }
        
        .tf-option.false-option.selected {
            border-color: #e74c3c;
            background: rgba(231, 76, 60, 0.1);
        }
        
        .tf-icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        
        .tf-text {
            font-size: 18px;
            font-weight: 500;
        }
        
        /* أسئلة أكمل الفراغ - السحب والإفلات */
        .fill-blank-container {
            margin-top: 15px;
        }
        
        .words-bank {
            background: linear-gradient(135deg, #e8f4fd, #d4e6f7);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            border: 2px dashed #3498db;
        }
        
        .words-bank-title {
            font-size: 14px;
            color: #2980b9;
            margin-bottom: 15px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .words-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        
        .draggable-word {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 10px 18px;
            border-radius: 25px;
            cursor: grab;
            font-weight: 500;
            font-size: 15px;
            transition: all 0.3s;
            user-select: none;
            box-shadow: 0 3px 10px rgba(102, 126, 234, 0.3);
        }
        
        .draggable-word:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .draggable-word:active {
            cursor: grabbing;
            transform: scale(1.05);
        }
        
        .draggable-word.used {
            opacity: 0.4;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .fill-hint {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 10px;
            padding: 12px 15px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #856404;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .paragraphs-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .paragraph-item {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 18px;
            border: 1px solid #e9ecef;
            font-size: 16px;
            line-height: 2;
        }
        
        .paragraph-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            background: #667eea;
            color: white;
            border-radius: 50%;
            font-size: 14px;
            font-weight: bold;
            margin-left: 10px;
        }
        
        .drop-zone {
            display: inline-flex;
            min-width: 120px;
            min-height: 40px;
            padding: 8px 15px;
            border: 2px dashed #667eea;
            border-radius: 8px;
            background: white;
            margin: 0 5px;
            vertical-align: middle;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .drop-zone.drag-over {
            background: rgba(102, 126, 234, 0.1);
            border-color: #764ba2;
            transform: scale(1.02);
        }
        
        .drop-zone.has-word {
            border-style: solid;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.15), rgba(118, 75, 162, 0.15));
        }
        
        .dropped-word {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .dropped-word:hover {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
        
        .dropped-word::after {
            content: ' ✕';
            font-size: 12px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .dropped-word:hover::after {
            opacity: 1;
        }
        
        /* أسئلة الإجابة النصية */
        .text-answer {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            font-family: inherit;
            resize: vertical;
            min-height: 100px;
            transition: border-color 0.3s;
        }
        
        .text-answer:focus {
            outline: none;
            border-color: #667eea;
        }
        
        /* أسئلة التوصيل */
        .matching-container {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .matching-column {
            flex: 1;
            min-width: 200px;
        }
        
        .matching-title {
            font-weight: bold;
            color: #667eea;
            margin-bottom: 15px;
            text-align: center;
            padding: 10px;
            background: #f8f9ff;
            border-radius: 10px;
        }
        
        .matching-items {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .matching-item {
            padding: 12px 15px;
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .matching-item:hover {
            border-color: #667eea;
        }
        
        .matching-item.selected {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.1);
        }
        
        .matching-item.matched {
            border-color: #27ae60;
            background: rgba(39, 174, 96, 0.1);
        }
        
        /* أزرار التنقل */
        .nav-buttons {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        
        .btn-nav {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-prev {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-next {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
        }
        
        /* شاشة النتيجة */
        .result-card {
            text-align: center;
            padding: 40px 30px;
        }
        
        .result-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .result-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 10px;
        }
        
        .result-message {
            color: #666;
            margin-bottom: 30px;
        }
        
        .result-score {
            font-size: 48px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .result-percentage {
            font-size: 24px;
            color: #666;
        }
        
        .student-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 25px;
            text-align: right;
        }
        
        .student-info p {
            margin-bottom: 8px;
            color: #555;
        }
        
        .student-info strong {
            color: #333;
        }
        
        /* رسائل */
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #ffeaea;
            color: #e74c3c;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background: #eafff3;
            color: #27ae60;
            border: 1px solid #c3e6cb;
        }
        
        .loading {
            text-align: center;
            padding: 40px;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #f0f0f0;
            border-top-color: #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* رفع الملفات */
        .file-upload-zone {
            border: 2px dashed #ccc;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #fafafa;
        }
        
        .file-upload-zone:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .file-upload-zone.drag-over {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.1);
        }
        
        .upload-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .uploaded-files {
            margin-top: 15px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .uploaded-file {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #e8f5e9;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        
        .remove-file {
            cursor: pointer;
            color: #e74c3c;
        }
        
        /* تجاوب */
        @media (max-width: 600px) {
            body {
                padding: 10px;
            }
            
            .card {
                padding: 20px;
                border-radius: 15px;
            }
            
            .countdown {
                gap: 8px;
            }
            
            .countdown-item {
                padding: 10px 12px;
                min-width: 55px;
            }
            
            .countdown-number {
                font-size: 22px;
            }
            
            .true-false-options {
                flex-direction: column;
            }
            
            .matching-container {
                flex-direction: column;
            }
            
            .nav-buttons {
                flex-direction: column-reverse;
            }
            
            .draggable-word {
                padding: 8px 14px;
                font-size: 14px;
            }
        }

        /* نظام التنقل السريع */
        .question-nav-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(40px, 1fr));
            gap: 10px;
            margin-bottom: 20px;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 12px;
            border: 1px solid #e9ecef;
        }

        .nav-item {
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
            transition: all 0.3s;
            color: #666;
        }

        .nav-item:hover {
            border-color: #667eea;
            color: #667eea;
        }

        .nav-item.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-color: transparent;
        }

        .nav-item.answered {
            background: #eafff3;
            border-color: #27ae60;
            color: #27ae60;
        }

        .nav-item.answered.active {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
        }

        .nav-status-legend {
            display: flex;
            gap: 15px;
            margin-bottom: 10px;
            font-size: 12px;
            color: #666;
            justify-content: center;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 2px;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
</head>
<body>
    <div class="container">
        <?php if (isset($error)): ?>
            <!-- شاشة الخطأ -->
            <div class="card error-card">
                <div class="error-icon">❌</div>
                <h2 class="error-title">خطأ</h2>
                <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php elseif (isset($examNotStarted) && $examNotStarted): ?>
            <!-- الاختبار لم يبدأ بعد -->
            <div class="card schedule-card">
                <div class="schedule-icon">⏰</div>
                <h2 class="schedule-title">الاختبار لم يبدأ بعد</h2>
                <p>موعد بدء الاختبار:</p>
                <h3><?php echo date('Y/m/d - H:i', strtotime($startDatetime)); ?></h3>
                <div class="countdown" id="countdown"></div>
                <p style="color: #999; font-size: 14px;">سيتم تحديث الصفحة تلقائياً عند بدء الاختبار</p>
            </div>
            <script>
                const startTime = new Date('<?php echo $startDatetime; ?>').getTime();
                
                function updateCountdown() {
                    const now = new Date().getTime();
                    const diff = startTime - now;
                    
                    if (diff <= 0) {
                        location.reload();
                        return;
                    }
                    
                    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((diff % (1000 * 60)) / 1000);
                    
                    document.getElementById('countdown').innerHTML = `
                        <div class="countdown-item"><div class="countdown-number">${days}</div><div class="countdown-label">يوم</div></div>
                        <div class="countdown-item"><div class="countdown-number">${hours}</div><div class="countdown-label">ساعة</div></div>
                        <div class="countdown-item"><div class="countdown-number">${minutes}</div><div class="countdown-label">دقيقة</div></div>
                        <div class="countdown-item"><div class="countdown-number">${seconds}</div><div class="countdown-label">ثانية</div></div>
                    `;
                }
                
                updateCountdown();
                setInterval(updateCountdown, 1000);
            </script>
        <?php elseif (isset($examEnded) && $examEnded): ?>
            <!-- الاختبار انتهى -->
            <div class="card schedule-card">
                <div class="schedule-icon">⏱️</div>
                <h2 class="schedule-title" style="color: #e74c3c;">انتهى وقت الاختبار</h2>
                <p>عذراً، لقد انتهت فترة الاختبار المحددة</p>
                <p style="margin-top: 20px;">انتهى الاختبار في: <strong><?php echo date('Y/m/d - H:i', strtotime($endDatetime)); ?></strong></p>
                <p style="color: #999; font-size: 14px; margin-top: 20px;">يرجى التواصل مع المعلم للحصول على مزيد من المعلومات</p>
            </div>
        <?php else: ?>
            <!-- نموذج بيانات الطالب -->
            <div class="card" id="student-form-card">
                <div class="form-header">
                    <div class="form-icon">📝</div>
                    <h2 class="form-title">أدخل بياناتك</h2>
                    <p class="form-subtitle">لبدء الاختبار</p>
                </div>
                
                <div class="exam-info">
                    <div class="exam-name"><?php echo htmlspecialchars($exam['name']); ?></div>
                    <div class="subject-name">📚 <?php echo htmlspecialchars($exam['subject_name']); ?></div>
                </div>
                
                <div id="form-error" class="alert alert-error" style="display: none;"></div>
                
                <form id="student-form" action="exam.php?exam_id=<?php echo $examId; ?>" method="POST">
                    <input type="hidden" id="exam_id" name="exam_id" value="<?php echo $examId; ?>">
                    
                    <div class="form-group">
                        <label>الاسم الثلاثي <span class="required">*</span></label>
                        <input type="text" id="student_name" name="student_name" class="form-control" placeholder="مثال: أحمد محمد علي" required>
                        <div class="form-hint">يجب كتابة الاسم الثلاثي على الأقل</div>
                    </div>
                    
                    <div class="form-group">
                        <label>الفصل <span class="required">*</span></label>
                        <select id="class_id" name="class_id" class="form-control" required>
                            <option value="">اختر الفصل</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="button" class="btn btn-primary" id="start-btn">
                        ▶️ ابدأ الاختبار
                    </button>
                </form>
            </div>
            
            <!-- شاشة التحميل -->
            <div class="card" id="loading-card" style="display: none;">
                <div class="loading">
                    <div class="spinner"></div>
                    <p>جاري تحميل الأسئلة...</p>
                </div>
            </div>
            
            <!-- شاشة الاختبار -->
            <div id="quiz-container" style="display: none;">
                <div class="card" id="nav-card" style="margin-bottom: 15px; padding: 15px;">
                    <div class="nav-status-legend">
                        <div class="legend-item"><span class="legend-dot" style="background: white; border: 1px solid #ccc;"></span> متبقي</div>
                        <div class="legend-item"><span class="legend-dot" style="background: #27ae60;"></span> تمت الإجابة</div>
                        <div class="legend-item"><span class="legend-dot" style="background: #667eea;"></span> الحالي</div>
                    </div>
                    <div class="question-nav-grid" id="question-nav"></div>
                </div>
                <div class="card" id="quiz-card"></div>
            </div>
            
            <!-- شاشة النتيجة -->
            <div class="card" id="result-card" style="display: none;"></div>
        <?php endif; ?>
    </div>
    
    <?php if (!isset($error) && empty($examNotStarted) && empty($examEnded)): ?>
    <script>
        // المتغيرات العامة
        let sessionId = null;
        let questions = [];
        let currentQuestion = 0;
        let answers = {};
        let studentData = {};
        let timerInterval = null;
        let timeLeft = 0; // بالثواني
        const examSettings = <?php echo json_encode($examSettings); ?>;
        const examDuration = <?php echo intval($exam['duration'] ?? 30); ?>; // مدة الاختبار بالدقائق من قاعدة البيانات
        
        // عناصر DOM
        const studentFormCard = document.getElementById('student-form-card');
        const loadingCard = document.getElementById('loading-card');
        const quizCard = document.getElementById('quiz-card');
        const resultCard = document.getElementById('result-card');
        const formError = document.getElementById('form-error');

        // مفتاح التخزين المحلى الفريد لهذا الاختبار
        const storageKey = 'exam_progress_' + <?php echo intval($examId); ?>;

        // حفظ التقدم تلقائياً
        function saveProgress() {
            const progress = {
                sessionId: sessionId,
                questions: questions,
                currentQuestion: currentQuestion,
                answers: answers,
                studentData: studentData,
                timeLeft: timeLeft,
                timestamp: new Date().getTime()
            };
            localStorage.setItem(storageKey, JSON.stringify(progress));
            console.log('تم حفظ التقدم تلقائياً');
        }

        // استعادة التقدم عند تحميل الصفحة
        function restoreProgress() {
            const saved = localStorage.getItem(storageKey);
            if (saved) {
                try {
                    const data = JSON.parse(saved);
                    // التحقق من صلاحية البيانات (لم تمر أكثر من ساعتين مثلاً)
                    const now = new Date().getTime();
                    if (now - data.timestamp < 2 * 60 * 60 * 1000) {
                        sessionId = data.sessionId;
                        questions = data.questions;
                        currentQuestion = data.currentQuestion;
                        answers = data.answers;
                        studentData = data.studentData;
                        timeLeft = data.timeLeft; // استعادة الوقت المتبقي
                        
                        if (sessionId && questions.length > 0) {
                            studentFormCard.style.display = 'none';
                            document.getElementById('quiz-container').style.display = 'block';
                            startTimer(); // استئناف المؤقت
                            renderQuestion();
                            return true;
                        }
                    } else {
                        localStorage.removeItem(storageKey);
                    }
                } catch (e) {
                    console.error('خطأ في استعادة التقدم:', e);
                }
            }
            return false;
        }

        // مسح التقدم عند الانتهاء
        function clearProgress() {
            localStorage.removeItem(storageKey);
        }

        // حفظ الإجابة في الخادم فوراً (Auto-save)
        async function saveAnswerToServer(questionId) {
            const answer = answers[questionId];
            if (!answer || !sessionId) return;

            try {
                const response = await fetch('api/api.php?action=submit_answer', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        session_id: sessionId,
                        question_id: questionId,
                        student_answer: JSON.stringify(answer)
                    })
                });
                console.log(`تم حفظ الإجابة للسؤال ${questionId} في الخادم`);
            } catch (error) {
                console.error('خطأ في الحفظ التلقائي:', error);
            }
        }

        // التحقق من وجود تقدم سابق عند تشغيل الصفحة
        window.addEventListener('load', () => {
            restoreProgress();
        });
        
        // نموذج بيانات الطالب
        async function handleFormSubmit() {
            const studentName = document.getElementById('student_name').value.trim();
            const classId = document.getElementById('class_id').value;
            const examId = document.getElementById('exam_id').value;
            
            // التحقق من الاسم الثلاثي
            const nameParts = studentName.split(/\s+/).filter(p => p.length > 0);
            if (nameParts.length < 3) {
                showError('يجب كتابة الاسم الثلاثي على الأقل (3 أسماء)');
                return;
            }
            
            if (!classId) {
                showError('يرجى اختيار الفصل');
                return;
            }
            
            studentData = {
                name: studentName,
                class_id: classId,
                exam_id: examId
            };
            
            // بدء الاختبار
            await startExam();
        }
        
        // ربط الزر بالدالة
        document.getElementById('start-btn').addEventListener('click', handleFormSubmit);
        
        // عرض رسالة خطأ
        function showError(message) {
            formError.textContent = message;
            formError.style.display = 'block';
            setTimeout(() => {
                formError.style.display = 'none';
            }, 5000);
        }
        
        // بدء الاختبار
        async function startExam() {
            console.log('=== بدء الاختبار ===');
            console.log('بيانات الطالب:', studentData);
            
            studentFormCard.style.display = 'none';
            loadingCard.style.display = 'block';
            
            try {
                const requestBody = {
                    student_name: studentData.name,
                    class_id: studentData.class_id,
                    exam_id: studentData.exam_id
                };
                console.log('إرسال البيانات:', JSON.stringify(requestBody));
                
                const response = await fetch('api/api.php?action=start_session', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(requestBody)
                });
                
                console.log('حالة الاستجابة:', response.status);
                const responseText = await response.text();
                console.log('نص الاستجابة:', responseText);
                
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch(parseErr) {
                    console.error('خطأ في تحليل JSON:', parseErr);
                    throw new Error('استجابة غير صالحة من الخادم: ' + responseText.substring(0, 200));
                }
                
                console.log('البيانات:', data);
                
                if (!data.success) {
                    throw new Error(data.message || 'حدث خطأ');
                }
                
                sessionId = data.session_id;
                questions = data.questions || [];
                timeLeft = examDuration * 60; // تحويل الدقائق لثواني
                
                console.log('عدد الأسئلة:', questions.length);
                
                if (questions.length === 0) {
                    throw new Error('لا توجد أسئلة في هذا الاختبار');
                }
                
                console.log('Questions loaded:', questions);
                
                // حفظ البيانات لأول مرة
                saveProgress();

                loadingCard.style.display = 'none';
                document.getElementById('quiz-container').style.display = 'block';
                startTimer();
                renderQuestion();
                
            } catch (error) {
                console.error('خطأ في بدء الاختبار:', error);
                loadingCard.style.display = 'none';
                studentFormCard.style.display = 'block';
                document.getElementById('quiz-container').style.display = 'none';
                showError('خطأ: ' + error.message);
                alert('خطأ: ' + error.message);
            }
        }
        
        // عرض السؤال
        function renderQuestion() {
            const question = questions[currentQuestion];
            const questionType = (question.question_type || question.type || 'multiple_choice').toLowerCase();
            
            console.log('Rendering question:', question);
            console.log('Question type:', questionType);

            renderNavigator();
            
            let html = `
                <div class="quiz-header">
                    <div class="progress-container">
                        <div class="progress-text">السؤال ${currentQuestion + 1} من ${questions.length}</div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: ${((currentQuestion + 1) / questions.length) * 100}%"></div>
                        </div>
                    </div>
                    <div class="timer" id="exam-timer">00:00</div>
                </div>
                
                <div class="question-card">
                    <div class="question-header">
                        <span class="question-number">السؤال ${currentQuestion + 1}</span>
                        <span class="question-type">${getQuestionTypeLabel(questionType)}</span>
                    </div>
            `;
            
            // صورة السؤال إن وجدت
            if (question.question_image) {
                html += `<img src="${question.question_image}" class="question-image" alt="صورة السؤال">`;
            }
            
            // عرض السؤال حسب نوعه
            switch (questionType) {
                case 'true_false':
                    html += renderTrueFalse(question);
                    break;
                case 'fill_blank':
                case 'fill_blanks':
                    html += renderFillBlank(question);
                    break;
                case 'matching':
                    html += renderMatching(question);
                    break;
                case 'short_answer':
                case 'essay':
                    html += renderTextAnswer(question, questionType);
                    break;
                case 'file_upload':
                    html += renderFileUpload(question);
                    break;
                default:
                    html += renderMultipleChoice(question);
            }
            
            html += `</div>`;
            
            // أزرار التنقل
            html += `
                <div class="nav-buttons">
                    ${currentQuestion > 0 ? '<button class="btn-nav btn-prev" onclick="prevQuestion()">→ السابق</button>' : '<div></div>'}
                    ${currentQuestion < questions.length - 1 
                        ? '<button class="btn-nav btn-next" onclick="nextQuestion()">التالي ←</button>'
                        : '<button class="btn-nav btn-submit" onclick="submitExam()">إنهاء الاختبار ✓</button>'
                    }
                </div>
            `;
            
            quizCard.innerHTML = html;
            
            // تطبيق الإجابة المحفوظة
            applyStoredAnswer(question, questionType);
            
            // تهيئة السحب والإفلات إذا كان سؤال أكمل الفراغ
            if (questionType === 'fill_blank' || questionType === 'fill_blanks') {
                initDragAndDrop();
            }
        }

        // عرض لوحة التنقل
        function renderNavigator() {
            const navContainer = document.getElementById('question-nav');
            let html = '';
            
            questions.forEach((q, index) => {
                const isAnswered = !!answers[q.id];
                const isActive = currentQuestion === index;
                const classes = `nav-item ${isAnswered ? 'answered' : ''} ${isActive ? 'active' : ''}`;
                
                html += `<div class="${classes}" onclick="goToQuestion(${index})">${index + 1}</div>`;
            });
            
            navContainer.innerHTML = html;
        }

        // الانتقال لسؤال محدد
        function goToQuestion(index) {
            currentQuestion = index;
            renderQuestion();
            saveProgress();
            window.scrollTo(0, 0);
        }

        // دالة بدء المؤقت
        function startTimer() {
            if (timerInterval) clearInterval(timerInterval);
            
            updateTimerDisplay(); // عرض أولي
            
            timerInterval = setInterval(() => {
                timeLeft--;
                updateTimerDisplay();
                
                if (timeLeft % 30 === 0) saveProgress(); // حفظ الوقت كل 30 ثانية
                
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    alert('انتهى وقت الاختبار! سيتم إرسال إجاباتك الآن.');
                    submitExam();
                }
                
                // تنبيه عند بقاء دقيقتين
                if (timeLeft === 120) {
                    const timerEl = document.getElementById('exam-timer');
                    if (timerEl) timerEl.style.color = '#e74c3c';
                    alert('تنبيه: تبقى دقيقتان فقط على نهاية الاختبار!');
                }
            }, 1000);
        }

        // تحديث عرض المؤقت
        function updateTimerDisplay() {
            const timerEl = document.getElementById('exam-timer');
            if (!timerEl) return;
            
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            const display = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            
            timerEl.textContent = display;
            
            // تغيير اللون للأحمر في آخر دقيقة
            if (timeLeft < 60) {
                timerEl.style.color = '#e74c3c';
                timerEl.style.animation = 'pulse 1s infinite';
            }
        }
        
        // الحصول على تسمية نوع السؤال
        function getQuestionTypeLabel(type) {
            const labels = {
                'multiple_choice': 'اختيار من متعدد',
                'true_false': 'صح وخطأ',
                'fill_blank': 'أكمل الفراغ',
                'fill_blanks': 'أكمل الفراغ',
                'matching': 'توصيل',
                'short_answer': 'إجابة قصيرة',
                'essay': 'إجابة مقالية',
                'file_upload': 'رفع ملف'
            };
            return labels[type] || 'اختيار من متعدد';
        }
        
        // عرض سؤال الاختيار من متعدد
        function renderMultipleChoice(question) {
            const questionText = question.question_text || question.question || '';
            let options = [];
            
            // جمع الخيارات
            if (question.options && Array.isArray(question.options) && question.options.length > 0) {
                options = question.options.map((opt, i) => {
                    if (typeof opt === 'object') {
                        return opt.text || opt.option || '';
                    }
                    return opt;
                });
            } else {
                // جمع من option_a, option_b, ...
                const letters = ['a', 'b', 'c', 'd', 'e', 'f'];
                letters.forEach(letter => {
                    const optKey = 'option_' + letter;
                    if (question[optKey]) {
                        options.push(question[optKey]);
                    }
                });
            }
            
            if (options.length === 0) {
                return `<div class="question-text">${questionText}</div><div class="alert alert-error">لا توجد خيارات لهذا السؤال</div>`;
            }
            
            const optionLetters = ['أ', 'ب', 'ج', 'د', 'هـ', 'و'];
            let html = `<div class="question-text">${questionText}</div><div class="options-list">`;
            
            options.forEach((option, index) => {
                if (option && option.trim()) {
                    const letter = String.fromCharCode(65 + index); // A, B, C, ...
                    html += `
                        <div class="option-item" onclick="selectOption(this, '${letter}')">
                            <span class="option-letter">${optionLetters[index]}</span>
                            <span class="option-text">${option}</span>
                        </div>
                    `;
                }
            });
            
            html += '</div>';
            return html;
        }
        
        // عرض سؤال صح وخطأ
        function renderTrueFalse(question) {
            const questionText = question.question_text || question.question || '';
            return `
                <div class="question-text">${questionText}</div>
                <div class="true-false-options">
                    <div class="tf-option true-option" onclick="selectTrueFalse(this, 'true')">
                        <div class="tf-icon">✓</div>
                        <div class="tf-text">صح</div>
                    </div>
                    <div class="tf-option false-option" onclick="selectTrueFalse(this, 'false')">
                        <div class="tf-icon">✕</div>
                        <div class="tf-text">خطأ</div>
                    </div>
                </div>
            `;
        }
        
        // عرض سؤال أكمل الفراغ - السحب والإفلات
        function renderFillBlank(question) {
            console.log('Rendering fill_blank question:', question);
            
            let words = [];
            let paragraphs = [];
            let questionText = question.question_text || question.question || '';
            
            // محاولة الحصول على البيانات من عدة مصادر
            let fillData = null;
            
            // 1. من fill_data مباشرة
            if (question.fill_data && typeof question.fill_data === 'object') {
                fillData = question.fill_data;
                console.log('Got fill_data from fill_data:', fillData);
            }
            
            // 2. من correct_answer_text
            if (!fillData && question.correct_answer_text) {
                try {
                    let parsed;
                    if (typeof question.correct_answer_text === 'string') {
                        parsed = JSON.parse(question.correct_answer_text);
                    } else {
                        parsed = question.correct_answer_text;
                    }
                    if (parsed && (parsed.words || parsed.paragraphs)) {
                        fillData = parsed;
                        console.log('Got fill_data from correct_answer_text:', fillData);
                    }
                } catch (e) {
                    console.log('Failed to parse correct_answer_text:', e);
                }
            }
            
            // 3. من question_text إذا كان JSON
            if (!fillData && questionText) {
                try {
                    let parsed = JSON.parse(questionText);
                    if (parsed && (parsed.words || parsed.paragraphs)) {
                        fillData = parsed;
                        questionText = parsed.title || 'أكمل الفراغات التالية:';
                        console.log('Got fill_data from question_text:', fillData);
                    }
                } catch (e) {
                    // ليس JSON، استمر
                }
            }
            
            // استخراج البيانات
            if (fillData) {
                words = fillData.words || [];
                paragraphs = fillData.paragraphs || [];
            }
            
            // إذا لم نجد بيانات، نحاول استخراجها من النص
            if (words.length === 0 && paragraphs.length === 0) {
                // نحاول البحث عن _____ في النص
                if (questionText.includes('_____') || questionText.includes('___')) {
                    paragraphs = [{ text: questionText, answer: '' }];
                    // لا توجد كلمات، المستخدم يكتب
                }
                
                // نحاول من options
                if (question.options && Array.isArray(question.options)) {
                    words = question.options.map(opt => typeof opt === 'object' ? (opt.text || opt) : opt).filter(w => w);
                }
            }
            
            console.log('Final words:', words);
            console.log('Final paragraphs:', paragraphs);
            
            // إذا لا توجد بيانات كافية، عرض حقل نص
            if (paragraphs.length === 0) {
                return `
                    <div class="question-text">${questionText}</div>
                    <div style="margin-top: 15px;">
                        <input type="text" class="form-control" id="fill-answer" placeholder="اكتب إجابتك هنا" 
                               onchange="saveFillAnswer(this.value)">
                    </div>
                `;
            }
            
            // خلط الكلمات عشوائياً
            const shuffledWords = [...words].sort(() => Math.random() - 0.5);
            
            let html = `
                <div class="question-text">${questionText.includes('_____') ? 'أكمل الفراغات التالية بسحب الكلمة المناسبة:' : questionText}</div>
                <div class="fill-blank-container">
            `;
            
            // بنك الكلمات
            if (shuffledWords.length > 0) {
                html += `
                    <div class="words-bank">
                        <div class="words-bank-title">📦 الكلمات المتاحة (اسحب إلى الفراغ المناسب):</div>
                        <div class="words-list" id="words-bank">
                `;
                shuffledWords.forEach((word, index) => {
                    html += `<div class="draggable-word" draggable="true" data-word="${word}" data-index="${index}">${word}</div>`;
                });
                html += `
                        </div>
                    </div>
                    <div class="fill-hint">💡 للتراجع: اضغط على الكلمة في الفراغ لإرجاعها</div>
                `;
            }
            
            // الفقرات
            html += `<div class="paragraphs-container">`;
            paragraphs.forEach((para, index) => {
                const paraText = para.text || para;
                // استبدال _____ بمنطقة الإفلات
                let displayText = paraText.replace(/_{3,}/g, `<span class="drop-zone" data-index="${index}" data-answer="${para.answer || ''}"></span>`);
                
                // إذا لم يكن هناك _____ في النص، نضيف منطقة الإفلات في النهاية
                if (!paraText.includes('___')) {
                    displayText = paraText + ` <span class="drop-zone" data-index="${index}" data-answer="${para.answer || ''}"></span>`;
                }
                
                html += `
                    <div class="paragraph-item">
                        <span class="paragraph-number">${index + 1}</span>
                        ${displayText}
                    </div>
                `;
            });
            html += `</div></div>`;
            
            return html;
        }
        
        // حفظ إجابة أكمل الفراغ (للحقل النصي)
        function saveFillAnswer(value) {
            const question = questions[currentQuestion];
            answers[question.id] = {
                type: 'fill_blank',
                answer: value
            };
            saveProgress();
            saveAnswerToServer(question.id);
        }
        
        // تهيئة السحب والإفلات
        function initDragAndDrop() {
            const words = document.querySelectorAll('.draggable-word');
            const dropZones = document.querySelectorAll('.drop-zone');
            
            words.forEach(word => {
                word.addEventListener('dragstart', handleDragStart);
                word.addEventListener('dragend', handleDragEnd);
            });
            
            dropZones.forEach(zone => {
                zone.addEventListener('dragover', handleDragOver);
                zone.addEventListener('dragleave', handleDragLeave);
                zone.addEventListener('drop', handleDrop);
            });
        }
        
        let draggedWord = null;
        
        function handleDragStart(e) {
            draggedWord = e.target;
            e.target.style.opacity = '0.5';
            e.dataTransfer.effectAllowed = 'move';
        }
        
        function handleDragEnd(e) {
            e.target.style.opacity = '1';
            draggedWord = null;
        }
        
        function handleDragOver(e) {
            e.preventDefault();
            e.currentTarget.classList.add('drag-over');
        }
        
        function handleDragLeave(e) {
            e.currentTarget.classList.remove('drag-over');
        }
        
        function handleDrop(e) {
            e.preventDefault();
            const dropZone = e.currentTarget;
            dropZone.classList.remove('drag-over');
            
            if (!draggedWord) return;
            
            const word = draggedWord.dataset.word;
            
            // إذا كان هناك كلمة موجودة، أعدها للبنك
            if (dropZone.querySelector('.dropped-word')) {
                const existingWord = dropZone.querySelector('.dropped-word').dataset.word;
                returnWordToBank(existingWord);
                dropZone.innerHTML = '';
            }
            
            // إضافة الكلمة الجديدة
            dropZone.innerHTML = `<span class="dropped-word" data-word="${word}" onclick="removeDroppedWord(this)">${word}</span>`;
            dropZone.classList.add('has-word');
            
            // إخفاء الكلمة من البنك
            draggedWord.classList.add('used');
            draggedWord.draggable = false;
            
            // حفظ الإجابة
            saveFillBlankAnswers();
            const question = questions[currentQuestion];
            saveAnswerToServer(question.id);
        }
        
        // إرجاع كلمة للبنك
        function returnWordToBank(word) {
            const bankWords = document.querySelectorAll('.draggable-word');
            bankWords.forEach(w => {
                if (w.dataset.word === word) {
                    w.classList.remove('used');
                    w.draggable = true;
                }
            });
        }
        
        // إزالة كلمة من منطقة الإفلات
        function removeDroppedWord(element) {
            const word = element.dataset.word;
            const dropZone = element.parentElement;
            
            returnWordToBank(word);
            dropZone.innerHTML = '';
            dropZone.classList.remove('has-word');
            
            saveFillBlankAnswers();
        }
        
        // حفظ إجابات أكمل الفراغ
        function saveFillBlankAnswers() {
            const question = questions[currentQuestion];
            const dropZones = document.querySelectorAll('.drop-zone');
            const answersList = [];
            
            dropZones.forEach((zone, index) => {
                const droppedWord = zone.querySelector('.dropped-word');
                answersList.push({
                    index: index,
                    answer: droppedWord ? droppedWord.dataset.word : ''
                });
            });
            
            answers[question.id] = {
                type: 'fill_blank',
                answers: answersList
            };
            
            saveProgress();
            console.log('Saved fill_blank answers:', answers[question.id]);
        }
        
        // عرض سؤال التوصيل
        function renderMatching(question) {
            const questionText = question.question_text || question.question || 'وصل بين العمودين:';
            let pairs = [];
            
            // محاولة الحصول على الأزواج
            if (question.matching_pairs) {
                try {
                    pairs = typeof question.matching_pairs === 'string' 
                        ? JSON.parse(question.matching_pairs) 
                        : question.matching_pairs;
                } catch (e) {}
            }
            
            if (pairs.length === 0) {
                return `<div class="question-text">${questionText}</div><div class="alert alert-error">لا توجد بيانات للتوصيل</div>`;
            }
            
            // خلط العمود الثاني
            const rightItems = [...pairs.map(p => p.right || p.match)].sort(() => Math.random() - 0.5);
            
            let html = `
                <div class="question-text">${questionText}</div>
                <div class="matching-container">
                    <div class="matching-column">
                        <div class="matching-title">العمود الأول</div>
                        <div class="matching-items" id="left-column">
            `;
            
            pairs.forEach((pair, index) => {
                html += `<div class="matching-item" data-index="${index}" data-value="${pair.left || pair.item}" onclick="selectMatchingItem(this, 'left')">${pair.left || pair.item}</div>`;
            });
            
            html += `
                        </div>
                    </div>
                    <div class="matching-column">
                        <div class="matching-title">العمود الثاني</div>
                        <div class="matching-items" id="right-column">
            `;
            
            rightItems.forEach((item, index) => {
                html += `<div class="matching-item" data-index="${index}" data-value="${item}" onclick="selectMatchingItem(this, 'right')">${item}</div>`;
            });
            
            html += `
                        </div>
                    </div>
                </div>
            `;
            
            return html;
        }
        
        let matchingSelection = { left: null, right: null };
        
        function selectMatchingItem(element, column) {
            const columnItems = document.querySelectorAll(`#${column}-column .matching-item`);
            columnItems.forEach(item => item.classList.remove('selected'));
            element.classList.add('selected');
            
            matchingSelection[column] = element.dataset.value;
            
            if (matchingSelection.left && matchingSelection.right) {
                // تم اختيار زوج
                saveMatchingAnswer();
                matchingSelection = { left: null, right: null };
            }
        }
        
        function saveMatchingAnswer() {
            const question = questions[currentQuestion];
            if (!answers[question.id]) {
                answers[question.id] = { type: 'matching', pairs: [] };
            }
            answers[question.id].pairs.push({
                left: matchingSelection.left,
                right: matchingSelection.right
            });
            saveProgress();
            saveAnswerToServer(question.id);
            
            // تلوين العناصر المتطابقة
            const leftItems = document.querySelectorAll('#left-column .matching-item');
            const rightItems = document.querySelectorAll('#right-column .matching-item');
            
            leftItems.forEach(item => {
                if (item.dataset.value === matchingSelection.left) {
                    item.classList.remove('selected');
                    item.classList.add('matched');
                }
            });
            
            rightItems.forEach(item => {
                if (item.dataset.value === matchingSelection.right) {
                    item.classList.remove('selected');
                    item.classList.add('matched');
                }
            });
        }
        
        // عرض سؤال الإجابة النصية
        function renderTextAnswer(question, type) {
            const questionText = question.question_text || question.question || '';
            const placeholder = type === 'essay' ? 'اكتب إجابتك المقالية هنا...' : 'اكتب إجابتك هنا...';
            const rows = type === 'essay' ? 8 : 3;
            
            return `
                <div class="question-text">${questionText}</div>
                <textarea class="text-answer" id="text-answer" rows="${rows}" placeholder="${placeholder}" onchange="saveTextAnswer(this.value)"></textarea>
            `;
        }
        
        function saveTextAnswer(value) {
            const question = questions[currentQuestion];
            answers[question.id] = {
                type: question.question_type || 'short_answer',
                answer: value
            };
            saveProgress();
            
            // استخدام Debounce لتقليل عدد الطلبات أثناء الكتابة
            clearTimeout(window.saveTimeout);
            window.saveTimeout = setTimeout(() => {
                saveAnswerToServer(question.id);
            }, 1000);
        }
        
        // عرض سؤال رفع الملف
        function renderFileUpload(question) {
            const questionText = question.question_text || question.question || '';
            const instructions = question.file_instructions || 'ارفع ملف إجابتك';
            
            return `
                <div class="question-text">${questionText}</div>
                <p style="color: #666; margin-bottom: 15px;">${instructions}</p>
                <div class="file-upload-zone" onclick="document.getElementById('file-input').click()">
                    <div class="upload-icon">📎</div>
                    <p>اضغط هنا أو اسحب الملف للرفع</p>
                    <p style="font-size: 12px; color: #999;">الأنواع المسموحة: صور، PDF</p>
                    <input type="file" id="file-input" style="display: none;" accept="image/*,.pdf" onchange="handleFileUpload(this.files)">
                </div>
                <div class="uploaded-files" id="uploaded-files"></div>
            `;
        }
        
        function handleFileUpload(files) {
            const question = questions[currentQuestion];
            const container = document.getElementById('uploaded-files');
            
            Array.from(files).forEach(file => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    if (!answers[question.id]) {
                        answers[question.id] = { type: 'file_upload', files: [] };
                    }
                    answers[question.id].files.push({
                        name: file.name,
                        data: e.target.result
                    });
                    
                    container.innerHTML += `
                        <div class="uploaded-file">
                            <span>📄 ${file.name}</span>
                            <span class="remove-file" onclick="this.parentElement.remove()">✕</span>
                        </div>
                    `;
                };
                reader.readAsDataURL(file);
            });
        }
        
        // اختيار خيار (اختيار من متعدد)
        function selectOption(element, letter) {
            document.querySelectorAll('.option-item').forEach(opt => opt.classList.remove('selected'));
            element.classList.add('selected');
            
            const question = questions[currentQuestion];
            answers[question.id] = {
                type: 'multiple_choice',
                answer: letter
            };
            saveProgress();
            saveAnswerToServer(question.id);
        }
        
        // اختيار صح أو خطأ
        function selectTrueFalse(element, value) {
            document.querySelectorAll('.tf-option').forEach(opt => opt.classList.remove('selected'));
            element.classList.add('selected');
            
            const question = questions[currentQuestion];
            // تحويل true/false إلى A/B لتتوافق مع قاعدة البيانات (A=صح، B=خطأ)
            const mappedValue = (value === 'true') ? 'A' : 'B';
            
            answers[question.id] = {
                type: 'true_false',
                answer: mappedValue
            };
            saveProgress();
            saveAnswerToServer(question.id);
        }
        
        // تطبيق الإجابة المحفوظة
        function applyStoredAnswer(question, type) {
            const stored = answers[question.id];
            if (!stored) return;
            
            switch (type) {
                case 'multiple_choice':
                    const options = document.querySelectorAll('.option-item');
                    options.forEach(opt => {
                        const letters = ['A', 'B', 'C', 'D', 'E', 'F'];
                        const index = Array.from(options).indexOf(opt);
                        if (letters[index] === stored.answer) {
                            opt.classList.add('selected');
                        }
                    });
                    break;
                case 'true_false':
                    document.querySelectorAll('.tf-option').forEach(opt => {
                        if ((opt.classList.contains('true-option') && (stored.answer === 'true' || stored.answer === 'A')) ||
                            (opt.classList.contains('false-option') && (stored.answer === 'false' || stored.answer === 'B'))) {
                            opt.classList.add('selected');
                        }
                    });
                    break;
                case 'short_answer':
                case 'essay':
                    const textarea = document.getElementById('text-answer');
                    if (textarea && stored.answer) {
                        textarea.value = stored.answer;
                    }
                    break;
            }
        }
        
        // السؤال التالي
        function nextQuestion() {
            if (currentQuestion < questions.length - 1) {
                currentQuestion++;
                renderQuestion();
                saveProgress();
                window.scrollTo(0, 0);
            }
        }
        
        // السؤال السابق
        function prevQuestion() {
            if (currentQuestion > 0) {
                currentQuestion--;
                renderQuestion();
                saveProgress();
                window.scrollTo(0, 0);
            }
        }
        
        // إنهاء الاختبار
        async function submitExam() {
            if (timerInterval) clearInterval(timerInterval);
            if (timeLeft > 0) {
                if (!confirm('هل أنت متأكد من إنهاء الاختبار؟')) {
                    startTimer(); // إعادة تشغيل المؤقت إذا ألغى الطالب
                    return;
                }
            }
            
            quizCard.innerHTML = '<div class="loading"><div class="spinner"></div><p>جاري إرسال الإجابات...</p></div>';
            
            try {
                // تحويل الإجابات إلى مصفوفة للإرسال الدفعي
                const answersList = [];
                for (const questionId in answers) {
                    answersList.push({
                        question_id: questionId,
                        student_answer: JSON.stringify(answers[questionId])
                    });
                }

                // إرسال جميع الإجابات في طلب واحد
                await fetch('api/api.php?action=submit_all_answers', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        session_id: sessionId,
                        answers: answersList
                    })
                });
                
                // إنهاء الجلسة
                const response = await fetch('api/api.php?action=end_session', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ session_id: sessionId })
                });
                
                // مسح التقدم من التخزين المحلي عند النجاح
                clearProgress();

                const data = await response.json();
                
                quizCard.style.display = 'none';
                resultCard.style.display = 'block';
                
                // إطلاق القصاصات الملونة احتفالاً بإنهاء الاختبار
                if (typeof confetti === 'function') {
                    confetti({
                        particleCount: 150,
                        spread: 70,
                        origin: { y: 0.6 },
                        colors: ['#667eea', '#764ba2', '#27ae60', '#ffc107']
                    });
                }

                if (examSettings.show_result) {
                    if (data.is_fully_graded) {
                        // إذا كان الاختبار مصححاً بالكامل (تلقائياً)
                        resultCard.innerHTML = `
                            <div class="result-card">
                                <div class="result-icon">✅</div>
                                <h2 class="result-title">تم إنهاء الاختبار بنجاح</h2>
                                <p class="result-message">شكراً لك على إكمال الاختبار، إليك نتيجتك:</p>
                                <div class="result-score">${data.total_score || 0} / ${data.max_score || 0}</div>
                                <div class="result-percentage">${data.percentage || 0}%</div>
                                <div class="student-info">
                                    <p><strong>الاسم:</strong> ${studentData.name}</p>
                                    <p><strong>الاختبار:</strong> <?php echo htmlspecialchars($exam['name']); ?></p>
                                </div>
                            </div>
                        `;
                    } else {
                        // إذا كان هناك أسئلة تتطلب تصحيحاً يدوياً
                        resultCard.innerHTML = `
                            <div class="result-card">
                                <div class="result-icon">⏳</div>
                                <h2 class="result-title">تم استلام إجاباتك بنجاح</h2>
                                <p class="result-message">شكراً لك، لقد أكملت تقديم الاختبار.</p>
                                <div class="alert alert-info" style="background: #eef2ff; color: #4f46e5; border: 1px solid #c7d2fe; padding: 20px; border-radius: 12px; margin: 25px 0; text-align: center;">
                                    <p style="font-weight: bold; margin-bottom: 5px;">ملاحظة الهامة:</p>
                                    <p>يحتوي هذا الاختبار على أسئلة مقالية تتطلب مراجعة وتصحيحاً يدوياً من قِبل المعلم. سيتم إظهار نتيجتك النهائية فور انتهاء المعلم من رصد الدرجات.</p>
                                </div>
                                <div class="student-info">
                                    <p><strong>الاسم:</strong> ${studentData.name}</p>
                                    <p><strong>الاختبار:</strong> <?php echo htmlspecialchars($exam['name']); ?></p>
                                    <p><strong>الحالة:</strong> <span style="color: #f39c12; font-weight: bold;">بانتظار مراجعة المعلم</span></p>
                                </div>
                            </div>
                        `;
                    }
                } else {
                    resultCard.innerHTML = `
                        <div class="result-card">
                            <div class="result-icon">✅</div>
                            <h2 class="result-title">تم استلام إجابتك</h2>
                            <p class="result-message">شكراً لك على إكمال الاختبار</p>
                            <div class="student-info">
                                <p><strong>الاسم:</strong> ${studentData.name}</p>
                                <p><strong>الاختبار:</strong> <?php echo htmlspecialchars($exam['name']); ?></p>
                            </div>
                        </div>
                    `;
                }
                
            } catch (error) {
                resultCard.style.display = 'block';
                quizCard.style.display = 'none';
                resultCard.innerHTML = `
                    <div class="result-card">
                        <div class="result-icon">⚠️</div>
                        <h2 class="result-title">تم استلام إجابتك</h2>
                        <p class="result-message">شكراً لك على إكمال الاختبار</p>
                    </div>
                `;
            }
        }
    </script>
    <?php endif; ?>
</body>
</html>
