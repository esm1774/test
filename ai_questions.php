<?php
session_start();
require_once 'config/Database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();
$teacher_id = $_SESSION['teacher_id'];
$is_admin = $_SESSION['is_admin'] ?? false;
$teacher_name = $_SESSION['teacher_name'] ?? '';

// جلب الاختبارات
if ($is_admin) {
    $examsStmt = $pdo->query("
        SELECT e.*, s.name as subject_name 
        FROM exams e 
        LEFT JOIN subjects s ON e.subject_id = s.id 
        WHERE e.is_active = 1 
        ORDER BY e.created_at DESC
    ");
} else {
    $examsStmt = $pdo->prepare("
        SELECT e.*, s.name as subject_name 
        FROM exams e 
        LEFT JOIN subjects s ON e.subject_id = s.id 
        WHERE s.teacher_id = ? AND e.is_active = 1 
        ORDER BY e.created_at DESC
    ");
    $examsStmt->execute([$teacher_id]);
}
$exams = $examsStmt->fetchAll(PDO::FETCH_ASSOC);

// جلب إعدادات AI
$aiSettings = [];
try {
    $settingsStmt = $pdo->query("SELECT * FROM ai_settings LIMIT 1");
    $aiSettings = $settingsStmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    // الجدول غير موجود
}

$hasAiKey = !empty($aiSettings['api_key']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>توليد أسئلة بالذكاء الاصطناعي - نظام الاختبارات</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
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
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Header */
        .page-header {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            background: linear-gradient(45deg, #00d2ff, #3a7bd5);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .page-header p {
            color: rgba(255,255,255,0.7);
            font-size: 1.1rem;
        }
        
        /* Navigation */
        .nav-links {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .nav-links a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 10px;
            background: rgba(255,255,255,0.1);
            transition: all 0.3s;
        }
        
        .nav-links a:hover {
            background: rgba(255,255,255,0.2);
            color: #fff;
        }
        
        /* Main Content */
        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        @media (max-width: 968px) {
            .main-content {
                grid-template-columns: 1fr;
            }
        }
        
        /* Cards */
        .card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .card-title {
            font-size: 1.3rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card-title span {
            font-size: 1.5rem;
        }
        
        /* Form Elements */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: rgba(255,255,255,0.9);
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid rgba(255,255,255,0.2);
            border-radius: 12px;
            background: rgba(255,255,255,0.1);
            color: #fff;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #00d2ff;
            background: rgba(255,255,255,0.15);
        }
        
        .form-control::placeholder {
            color: rgba(255,255,255,0.5);
        }
        
        select.form-control {
            cursor: pointer;
        }
        
        select.form-control option {
            background: #1a1a2e;
            color: #fff;
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        /* Upload Area */
        .upload-area {
            border: 3px dashed rgba(255,255,255,0.3);
            border-radius: 15px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: rgba(255,255,255,0.05);
        }
        
        .upload-area:hover, .upload-area.dragover {
            border-color: #00d2ff;
            background: rgba(0,210,255,0.1);
        }
        
        .upload-area .icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        
        .upload-area p {
            color: rgba(255,255,255,0.7);
            margin-bottom: 10px;
        }
        
        .upload-area .supported {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.5);
        }
        
        .uploaded-file {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: rgba(0,210,255,0.2);
            border-radius: 10px;
            margin-top: 15px;
        }
        
        .uploaded-file .file-icon {
            font-size: 2rem;
        }
        
        .uploaded-file .file-info {
            flex: 1;
        }
        
        .uploaded-file .file-name {
            font-weight: 500;
        }
        
        .uploaded-file .file-size {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.6);
        }
        
        .uploaded-file .remove-file {
            background: rgba(255,0,0,0.3);
            border: none;
            color: #fff;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.2rem;
        }
        
        /* Checkboxes */
        .checkbox-group {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .checkbox-item:hover {
            background: rgba(255,255,255,0.15);
        }
        
        .checkbox-item input {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .checkbox-item.checked {
            background: rgba(0,210,255,0.2);
            border: 1px solid rgba(0,210,255,0.5);
        }
        
        /* Generate Button */
        .generate-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(45deg, #00d2ff, #3a7bd5);
            border: none;
            border-radius: 15px;
            color: #fff;
            font-size: 1.2rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-family: inherit;
        }
        
        .generate-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,210,255,0.4);
        }
        
        .generate-btn:disabled {
            background: rgba(255,255,255,0.2);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .generate-btn .spinner {
            width: 24px;
            height: 24px;
            border: 3px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Results Section */
        .results-section {
            grid-column: 1 / -1;
            display: none;
        }
        
        .results-section.show {
            display: block;
        }
        
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .results-count {
            font-size: 1.2rem;
        }
        
        .results-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 12px 25px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 500;
            font-family: inherit;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-success {
            background: linear-gradient(45deg, #00b894, #00cec9);
            color: #fff;
        }
        
        .btn-secondary {
            background: rgba(255,255,255,0.2);
            color: #fff;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        /* Question Cards */
        .questions-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .question-card {
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 20px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .question-number {
            background: linear-gradient(45deg, #00d2ff, #3a7bd5);
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 700;
        }
        
        .question-type {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            background: rgba(255,255,255,0.2);
        }
        
        .question-type.multiple { background: rgba(102,126,234,0.3); }
        .question-type.true_false { background: rgba(0,184,148,0.3); }
        .question-type.fill_blank { background: rgba(253,203,110,0.3); color: #333; }
        .question-type.essay { background: rgba(214,48,49,0.3); }
        
        .question-text {
            font-size: 1.1rem;
            line-height: 1.8;
            margin-bottom: 15px;
        }
        
        .question-options {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
        }
        
        .option.correct {
            background: rgba(0,184,148,0.3);
            border: 1px solid rgba(0,184,148,0.5);
        }
        
        .option-letter {
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            font-weight: 700;
        }
        
        .question-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .question-actions button {
            padding: 8px 15px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
            font-family: inherit;
            transition: all 0.3s;
        }
        
        .btn-edit {
            background: rgba(102,126,234,0.3);
            color: #fff;
        }
        
        .btn-delete {
            background: rgba(214,48,49,0.3);
            color: #fff;
        }
        
        /* No API Key Warning */
        .no-api-warning {
            background: linear-gradient(45deg, #f39c12, #e74c3c);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .no-api-warning h3 {
            margin-bottom: 10px;
        }
        
        .no-api-warning a {
            color: #fff;
            font-weight: 700;
        }
        
        /* Loading Overlay */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.8);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            flex-direction: column;
            gap: 20px;
        }
        
        .loading-overlay.show {
            display: flex;
        }
        
        .loading-spinner {
            width: 60px;
            height: 60px;
            border: 4px solid rgba(255,255,255,0.2);
            border-top-color: #00d2ff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        .loading-text {
            font-size: 1.2rem;
            color: #fff;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .checkbox-group {
                grid-template-columns: 1fr;
            }
            
            .upload-area {
                padding: 25px;
            }
            
            .results-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .results-actions {
                flex-direction: column;
            }
            
            .btn {
                justify-content: center;
            }
        }
        
        /* Input Source Tabs */
        .input-tabs {
            display: flex;
            gap: 5px;
            margin-bottom: 15px;
            background: rgba(255,255,255,0.1);
            padding: 5px;
            border-radius: 12px;
        }
        
        .input-tab {
            flex: 1;
            padding: 12px;
            text-align: center;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            background: transparent;
            border: none;
            color: rgba(255,255,255,0.7);
            font-family: inherit;
            font-size: 0.95rem;
        }
        
        .input-tab.active {
            background: linear-gradient(45deg, #00d2ff, #3a7bd5);
            color: #fff;
        }
        
        .input-content {
            display: none;
        }
        
        .input-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <?php 
    $currentPage = 'ai_questions';
    include 'includes/responsive_header.php';
    ?>
    
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <h1>🤖 توليد أسئلة بالذكاء الاصطناعي</h1>
            <p>ارفع محتوى الدرس ودع الذكاء الاصطناعي يُنشئ الأسئلة لك</p>
            <div class="nav-links">
                <a href="admin.php?tab=dashboard">🏠 لوحة التحكم</a>
                <a href="admin.php?tab=questions">❓ الأسئلة</a>
                <a href="results.php">📊 النتائج</a>
                <?php if ($is_admin): ?>
                <a href="ai_settings.php">⚙️ إعدادات AI</a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (!$hasAiKey): ?>
        <div class="no-api-warning">
            <h3>⚠️ لم يتم إعداد الذكاء الاصطناعي</h3>
            <p>يرجى إضافة مفتاح API من <a href="ai_settings.php">إعدادات الذكاء الاصطناعي</a></p>
        </div>
        <?php endif; ?>
        
        <div class="main-content">
            <!-- Input Section -->
            <div class="card">
                <h2 class="card-title"><span>📄</span> محتوى الدرس</h2>
                
                <!-- Input Source Tabs -->
                <div class="input-tabs">
                    <button class="input-tab active" onclick="switchInputTab('text')">📝 نص</button>
                    <button class="input-tab" onclick="switchInputTab('file')">📁 ملف</button>
                    <button class="input-tab" onclick="switchInputTab('image')">🖼️ صورة</button>
                </div>
                
                <!-- Text Input -->
                <div id="text-input" class="input-content active">
                    <div class="form-group">
                        <label>اكتب أو الصق محتوى الدرس:</label>
                        <textarea class="form-control" id="lessonContent" placeholder="الصق هنا محتوى الدرس أو الفصل الذي تريد إنشاء أسئلة منه..."></textarea>
                    </div>
                </div>
                
                <!-- File Upload -->
                <div id="file-input" class="input-content">
                    <div class="upload-area" id="fileUploadArea">
                        <div class="icon">📁</div>
                        <p>اسحب ملف PDF هنا أو اضغط للاختيار</p>
                        <p class="supported">الملفات المدعومة: PDF, DOC, DOCX, TXT</p>
                        <input type="file" id="fileInput" accept=".pdf,.doc,.docx,.txt" style="display:none">
                    </div>
                    <div id="uploadedFile" class="uploaded-file" style="display:none">
                        <div class="file-icon">📄</div>
                        <div class="file-info">
                            <div class="file-name"></div>
                            <div class="file-size"></div>
                        </div>
                        <button class="remove-file" onclick="removeFile()">×</button>
                    </div>
                </div>
                
                <!-- Image Upload -->
                <div id="image-input" class="input-content">
                    <div class="upload-area" id="imageUploadArea">
                        <div class="icon">🖼️</div>
                        <p>اسحب صورة هنا أو اضغط للاختيار</p>
                        <p class="supported">الصور المدعومة: JPG, PNG, GIF, WebP</p>
                        <input type="file" id="imageInput" accept="image/*" style="display:none">
                    </div>
                    <div id="uploadedImage" class="uploaded-file" style="display:none">
                        <div class="file-icon">🖼️</div>
                        <div class="file-info">
                            <div class="file-name"></div>
                            <div class="file-size"></div>
                        </div>
                        <button class="remove-file" onclick="removeImage()">×</button>
                    </div>
                    <div id="imagePreview" style="display:none; margin-top: 15px;">
                        <img src="" alt="معاينة" style="max-width: 100%; border-radius: 10px;">
                    </div>
                </div>
            </div>
            
            <!-- Settings Section -->
            <div class="card">
                <h2 class="card-title"><span>⚙️</span> إعدادات التوليد</h2>
                
                <div class="form-group">
                    <label>الاختبار:</label>
                    <select class="form-control" id="examSelect">
                        <option value="">-- اختر الاختبار --</option>
                        <?php foreach ($exams as $exam): ?>
                        <option value="<?= $exam['id'] ?>">
                            <?= htmlspecialchars($exam['name']) ?> - <?= htmlspecialchars($exam['subject_name'] ?? 'بدون مادة') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>عدد الأسئلة:</label>
                    <select class="form-control" id="questionCount">
                        <option value="5">5 أسئلة</option>
                        <option value="10" selected>10 أسئلة</option>
                        <option value="15">15 سؤال</option>
                        <option value="20">20 سؤال</option>
                        <option value="30">30 سؤال</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>مستوى الصعوبة:</label>
                    <select class="form-control" id="difficulty">
                        <option value="easy">سهل</option>
                        <option value="medium" selected>متوسط</option>
                        <option value="hard">صعب</option>
                        <option value="mixed">متنوع</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>أنواع الأسئلة:</label>
                    <div class="checkbox-group">
                        <label class="checkbox-item checked">
                            <input type="checkbox" name="questionTypes" value="multiple_choice" checked>
                            اختيار من متعدد
                        </label>
                        <label class="checkbox-item checked">
                            <input type="checkbox" name="questionTypes" value="true_false" checked>
                            صح وخطأ
                        </label>
                        <label class="checkbox-item">
                            <input type="checkbox" name="questionTypes" value="fill_blank">
                            أكمل الفراغ
                        </label>
                        <label class="checkbox-item">
                            <input type="checkbox" name="questionTypes" value="short_answer">
                            إجابة قصيرة
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>تعليمات إضافية (اختياري):</label>
                    <textarea class="form-control" id="additionalInstructions" rows="3" placeholder="مثال: ركز على الفصل الثالث، أو اجعل الأسئلة تتعلق بالتجارب العملية..."></textarea>
                </div>
                
                <button class="generate-btn" id="generateBtn" onclick="generateQuestions()" <?= !$hasAiKey ? 'disabled' : '' ?>>
                    <span>🤖</span>
                    توليد الأسئلة
                </button>
            </div>
            
            <!-- Results Section -->
            <div class="results-section card" id="resultsSection">
                <div class="results-header">
                    <h2 class="card-title"><span>📋</span> الأسئلة المُولّدة</h2>
                    <span class="results-count" id="resultsCount">0 سؤال</span>
                    <div class="results-actions">
                        <button class="btn btn-secondary" onclick="regenerateQuestions()">
                            🔄 إعادة التوليد
                        </button>
                        <button class="btn btn-success" onclick="saveAllQuestions()">
                            💾 حفظ جميع الأسئلة
                        </button>
                    </div>
                </div>
                <div class="questions-list" id="questionsList">
                    <!-- Questions will be inserted here -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
        <div class="loading-text">جاري توليد الأسئلة بالذكاء الاصطناعي...</div>
        <div class="loading-subtext" style="color: rgba(255,255,255,0.6); font-size: 0.9rem;">قد يستغرق هذا بضع ثوانٍ</div>
    </div>
    
    <script>
        let uploadedFileData = null;
        let uploadedImageData = null;
        let generatedQuestions = [];
        
        // Switch input tabs
        function switchInputTab(tab) {
            document.querySelectorAll('.input-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.input-content').forEach(c => c.classList.remove('active'));
            
            document.querySelector(`.input-tab[onclick*="${tab}"]`).classList.add('active');
            document.getElementById(`${tab}-input`).classList.add('active');
        }
        
        // File upload handling
        const fileUploadArea = document.getElementById('fileUploadArea');
        const fileInput = document.getElementById('fileInput');
        
        fileUploadArea.addEventListener('click', () => fileInput.click());
        fileUploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            fileUploadArea.classList.add('dragover');
        });
        fileUploadArea.addEventListener('dragleave', () => {
            fileUploadArea.classList.remove('dragover');
        });
        fileUploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            fileUploadArea.classList.remove('dragover');
            if (e.dataTransfer.files.length) {
                handleFileUpload(e.dataTransfer.files[0]);
            }
        });
        fileInput.addEventListener('change', () => {
            if (fileInput.files.length) {
                handleFileUpload(fileInput.files[0]);
            }
        });
        
        function handleFileUpload(file) {
            const allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain'];
            if (!allowedTypes.includes(file.type)) {
                alert('نوع الملف غير مدعوم. يرجى رفع ملف PDF, DOC, DOCX أو TXT');
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                uploadedFileData = {
                    name: file.name,
                    type: file.type,
                    size: file.size,
                    data: e.target.result.split(',')[1] // Base64
                };
                
                document.getElementById('uploadedFile').style.display = 'flex';
                document.querySelector('#uploadedFile .file-name').textContent = file.name;
                document.querySelector('#uploadedFile .file-size').textContent = formatFileSize(file.size);
                fileUploadArea.style.display = 'none';
            };
            reader.readAsDataURL(file);
        }
        
        function removeFile() {
            uploadedFileData = null;
            document.getElementById('uploadedFile').style.display = 'none';
            fileUploadArea.style.display = 'block';
            fileInput.value = '';
        }
        
        // Image upload handling
        const imageUploadArea = document.getElementById('imageUploadArea');
        const imageInput = document.getElementById('imageInput');
        
        imageUploadArea.addEventListener('click', () => imageInput.click());
        imageUploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            imageUploadArea.classList.add('dragover');
        });
        imageUploadArea.addEventListener('dragleave', () => {
            imageUploadArea.classList.remove('dragover');
        });
        imageUploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            imageUploadArea.classList.remove('dragover');
            if (e.dataTransfer.files.length) {
                handleImageUpload(e.dataTransfer.files[0]);
            }
        });
        imageInput.addEventListener('change', () => {
            if (imageInput.files.length) {
                handleImageUpload(imageInput.files[0]);
            }
        });
        
        function handleImageUpload(file) {
            if (!file.type.startsWith('image/')) {
                alert('يرجى رفع ملف صورة');
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                uploadedImageData = {
                    name: file.name,
                    type: file.type,
                    size: file.size,
                    data: e.target.result.split(',')[1] // Base64
                };
                
                document.getElementById('uploadedImage').style.display = 'flex';
                document.querySelector('#uploadedImage .file-name').textContent = file.name;
                document.querySelector('#uploadedImage .file-size').textContent = formatFileSize(file.size);
                imageUploadArea.style.display = 'none';
                
                // Preview
                document.getElementById('imagePreview').style.display = 'block';
                document.querySelector('#imagePreview img').src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
        
        function removeImage() {
            uploadedImageData = null;
            document.getElementById('uploadedImage').style.display = 'none';
            document.getElementById('imagePreview').style.display = 'none';
            imageUploadArea.style.display = 'block';
            imageInput.value = '';
        }
        
        function formatFileSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        }
        
        // Checkbox styling
        document.querySelectorAll('.checkbox-item input').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                this.closest('.checkbox-item').classList.toggle('checked', this.checked);
            });
        });
        
        // Generate questions
        async function generateQuestions() {
            const content = document.getElementById('lessonContent').value.trim();
            const examId = document.getElementById('examSelect').value;
            const questionCount = document.getElementById('questionCount').value;
            const difficulty = document.getElementById('difficulty').value;
            const additionalInstructions = document.getElementById('additionalInstructions').value;
            
            // Get selected question types
            const questionTypes = [];
            document.querySelectorAll('input[name="questionTypes"]:checked').forEach(cb => {
                questionTypes.push(cb.value);
            });
            
            // Validation
            if (!content && !uploadedFileData && !uploadedImageData) {
                alert('يرجى إدخال محتوى الدرس أو رفع ملف أو صورة');
                return;
            }
            
            if (!examId) {
                alert('يرجى اختيار الاختبار');
                return;
            }
            
            if (questionTypes.length === 0) {
                alert('يرجى اختيار نوع واحد على الأقل من الأسئلة');
                return;
            }
            
            // Show loading
            document.getElementById('loadingOverlay').classList.add('show');
            document.getElementById('generateBtn').disabled = true;
            
            try {
                const response = await fetch('api/ai_generate.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        content: content,
                        file: uploadedFileData,
                        image: uploadedImageData,
                        exam_id: examId,
                        question_count: questionCount,
                        difficulty: difficulty,
                        question_types: questionTypes,
                        additional_instructions: additionalInstructions
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    generatedQuestions = result.questions;
                    displayGeneratedQuestions(result.questions);
                } else {
                    alert('خطأ: ' + (result.error || 'حدث خطأ غير متوقع'));
                }
            } catch (error) {
                console.error('Error:', error);
                alert('حدث خطأ في الاتصال بالخادم');
            } finally {
                document.getElementById('loadingOverlay').classList.remove('show');
                document.getElementById('generateBtn').disabled = false;
            }
        }
        
        function displayGeneratedQuestions(questions) {
            const container = document.getElementById('questionsList');
            container.innerHTML = '';
            
            questions.forEach((q, index) => {
                const card = document.createElement('div');
                card.className = 'question-card';
                card.dataset.index = index;
                
                let optionsHtml = '';
                if (q.type === 'multiple_choice' && q.options) {
                    const letters = ['أ', 'ب', 'ج', 'د'];
                    optionsHtml = '<div class="question-options">';
                    q.options.forEach((opt, i) => {
                        const isCorrect = q.correct_answer === letters[i] || q.correct_answer === String.fromCharCode(65 + i);
                        optionsHtml += `
                            <div class="option ${isCorrect ? 'correct' : ''}">
                                <span class="option-letter">${letters[i]}</span>
                                <span>${opt}</span>
                                ${isCorrect ? '<span style="margin-right: auto;">✓</span>' : ''}
                            </div>
                        `;
                    });
                    optionsHtml += '</div>';
                } else if (q.type === 'true_false') {
                    optionsHtml = `
                        <div class="question-options">
                            <div class="option ${q.correct_answer === 'صح' || q.correct_answer === 'true' ? 'correct' : ''}">
                                <span>صح</span>
                                ${q.correct_answer === 'صح' || q.correct_answer === 'true' ? '<span style="margin-right: auto;">✓</span>' : ''}
                            </div>
                            <div class="option ${q.correct_answer === 'خطأ' || q.correct_answer === 'false' ? 'correct' : ''}">
                                <span>خطأ</span>
                                ${q.correct_answer === 'خطأ' || q.correct_answer === 'false' ? '<span style="margin-right: auto;">✓</span>' : ''}
                            </div>
                        </div>
                    `;
                } else if (q.type === 'fill_blank') {
                    // عرض سؤال أكمل الفراغات بالشكل الجديد
                    if (q.words && q.paragraphs) {
                        // الشكل الجديد مع كلمات وفقرات
                        let wordsHtml = '<div style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 15px;">';
                        q.words.forEach(word => {
                            wordsHtml += `<span style="padding: 8px 15px; background: rgba(253,203,110,0.4); border-radius: 20px; font-weight: 500;">${word}</span>`;
                        });
                        wordsHtml += '</div>';
                        
                        let paragraphsHtml = '<div style="display: flex; flex-direction: column; gap: 10px;">';
                        q.paragraphs.forEach((p, i) => {
                            paragraphsHtml += `
                                <div style="padding: 12px 15px; background: rgba(255,255,255,0.1); border-radius: 10px;">
                                    <div style="margin-bottom: 5px;">${p.text}</div>
                                    <div style="color: #00cec9; font-weight: 500;">الإجابة: ${p.answer}</div>
                                </div>
                            `;
                        });
                        paragraphsHtml += '</div>';
                        
                        optionsHtml = `
                            <div style="margin-top: 15px;">
                                <div style="margin-bottom: 10px; font-weight: 500; color: rgba(255,255,255,0.8);">📦 الكلمات المتاحة:</div>
                                ${wordsHtml}
                                <div style="margin-bottom: 10px; font-weight: 500; color: rgba(255,255,255,0.8);">📝 الفقرات:</div>
                                ${paragraphsHtml}
                            </div>
                        `;
                    } else {
                        // الشكل القديم (فقرة واحدة)
                        optionsHtml = `
                            <div style="padding: 12px 15px; background: rgba(0,184,148,0.2); border-radius: 10px; margin-top: 10px;">
                                <strong>الإجابة:</strong> ${q.correct_answer}
                            </div>
                        `;
                    }
                }
                
                const typeLabels = {
                    'multiple_choice': 'اختيار من متعدد',
                    'true_false': 'صح وخطأ',
                    'fill_blank': 'أكمل الفراغ',
                    'short_answer': 'إجابة قصيرة'
                };
                
                card.innerHTML = `
                    <div class="question-header">
                        <span class="question-number">السؤال ${index + 1}</span>
                        <span class="question-type ${q.type}">${typeLabels[q.type] || q.type}</span>
                    </div>
                    <div class="question-text">${q.question}</div>
                    ${optionsHtml}
                    <div class="question-actions">
                        <button class="btn-edit" onclick="editQuestion(${index})">✏️ تعديل</button>
                        <button class="btn-delete" onclick="deleteQuestion(${index})">🗑️ حذف</button>
                    </div>
                `;
                
                container.appendChild(card);
            });
            
            document.getElementById('resultsCount').textContent = questions.length + ' سؤال';
            document.getElementById('resultsSection').classList.add('show');
            
            // Scroll to results
            document.getElementById('resultsSection').scrollIntoView({ behavior: 'smooth' });
        }
        
        function editQuestion(index) {
            const q = generatedQuestions[index];
            const newText = prompt('تعديل نص السؤال:', q.question);
            if (newText !== null) {
                generatedQuestions[index].question = newText;
                displayGeneratedQuestions(generatedQuestions);
            }
        }
        
        function deleteQuestion(index) {
            if (confirm('هل أنت متأكد من حذف هذا السؤال؟')) {
                generatedQuestions.splice(index, 1);
                displayGeneratedQuestions(generatedQuestions);
            }
        }
        
        function regenerateQuestions() {
            if (confirm('هل تريد إعادة توليد الأسئلة؟ سيتم حذف الأسئلة الحالية.')) {
                generateQuestions();
            }
        }
        
        async function saveAllQuestions() {
            if (generatedQuestions.length === 0) {
                alert('لا توجد أسئلة للحفظ');
                return;
            }
            
            const examId = document.getElementById('examSelect').value;
            
            document.getElementById('loadingOverlay').classList.add('show');
            document.querySelector('.loading-text').textContent = 'جاري حفظ الأسئلة...';
            
            try {
                const response = await fetch('api/ai_save_questions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        exam_id: examId,
                        questions: generatedQuestions
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert(`تم حفظ ${result.saved_count} سؤال بنجاح!`);
                    // Clear and redirect
                    window.location.href = 'admin.php?tab=questions';
                } else {
                    alert('خطأ: ' + (result.error || 'حدث خطأ في حفظ الأسئلة'));
                }
            } catch (error) {
                console.error('Error:', error);
                alert('حدث خطأ في الاتصال بالخادم');
            } finally {
                document.getElementById('loadingOverlay').classList.remove('show');
            }
        }
    </script>
</body>
</html>
