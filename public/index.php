<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام الاختبارات الذكي</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo" onclick="location.reload()">
                    <div class="logo-icon">📚</div>
                    <div class="logo-text">
                        <h1>نظام الاختبارات الذكي</h1>
                        <span>Smart Quiz System</span>
                    </div>
                </div>
                <nav class="nav">
                    <a href="index.php" class="nav-link active">
                        <span class="nav-icon">🏠</span>
                        <span>الرئيسية</span>
                    </a>
                    <a href="admin.php" class="nav-link">
                        <span class="nav-icon">⚙️</span>
                        <span>لوحة التحكم</span>
                    </a>
                    <a href="results.php" class="nav-link">
                        <span class="nav-icon">📊</span>
                        <span>النتائج</span>
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <main class="main">
        <!-- Welcome Screen -->
        <div id="welcome-screen" class="screen active">
            <div class="welcome-card">
                <div class="welcome-icon">✨</div>
                <h2>مرحباً بك في نظام الاختبارات الذكي</h2>
                <p>استعد لخوض تجربة اختبار تفاعلية وممتعة</p>
                <div class="welcome-buttons">
                    <button class="btn btn-primary btn-lg" onclick="showQRModal()">
                        <span>📱</span> مسح QR Code
                    </button>
                    <button class="btn btn-secondary btn-lg" onclick="showScreen('form-screen')">
                        <span>▶️</span> ابدأ مباشرة
                    </button>
                </div>
            </div>
        </div>

        <!-- Form Screen -->
        <div id="form-screen" class="screen">
            <div class="form-card">
                <div class="form-header">
                    <div class="form-icon">👤</div>
                    <h2>أدخل بياناتك</h2>
                    <p>قم بتعبئة المعلومات التالية لبدء الاختبار</p>
                </div>
                <form id="student-form" onsubmit="startQuiz(event)">
                    <div class="form-group">
                        <label>
                            <span class="label-icon">👤</span>
                            اسم الطالب
                        </label>
                        <input type="text" id="student-name" placeholder="أدخل اسمك الكامل" required>
                    </div>
                    <div class="form-group">
                        <label>
                            <span class="label-icon">📖</span>
                            المادة
                        </label>
                        <select id="subject-select" required>
                            <option value="">اختر المادة</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>
                            <span class="label-icon">🏫</span>
                            الفصل
                        </label>
                        <select id="class-select" required>
                            <option value="">اختر الفصل</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-success btn-lg btn-block">
                        <span>▶️</span> ابدأ الاختبار
                    </button>
                    <button type="button" class="btn btn-link" onclick="showScreen('welcome-screen')">
                        رجوع
                    </button>
                </form>
            </div>
        </div>

        <!-- Quiz Screen -->
        <div id="quiz-screen" class="screen">
            <div class="quiz-container">
                <!-- Progress Bar -->
                <div class="progress-card">
                    <div class="progress-info">
                        <span id="question-counter">السؤال 1 من 5</span>
                        <span id="progress-percent">20%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" id="progress-fill" style="width: 20%"></div>
                    </div>
                </div>

                <!-- Question Card -->
                <div class="question-card">
                    <div class="question-meta">
                        <span class="difficulty-badge" id="difficulty-badge">متوسط</span>
                        <span class="points-badge" id="points-badge">2 نقاط</span>
                    </div>
                    <h3 class="question-text" id="question-text">نص السؤال هنا؟</h3>
                    
                    <div class="options-list" id="options-list">
                        <!-- Options will be inserted here -->
                    </div>

                    <div class="question-nav">
                        <button class="btn btn-secondary" id="prev-btn" onclick="prevQuestion()" disabled>
                            السابق ←
                        </button>
                        <button class="btn btn-primary" id="next-btn" onclick="nextQuestion()" disabled>
                            ← التالي
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Result Screen -->
        <div id="result-screen" class="screen">
            <div class="result-card">
                <div class="result-icon" id="result-icon">🎉</div>
                <h2>تم إنهاء الاختبار!</h2>
                <p class="result-message" id="result-message">أداء ممتاز!</p>
                
                <div class="result-stats">
                    <div class="stat-item">
                        <span class="stat-value" id="stat-score">8/10</span>
                        <span class="stat-label">الدرجة</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value" id="stat-percent">80%</span>
                        <span class="stat-label">النسبة المئوية</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value" id="stat-correct">4/5</span>
                        <span class="stat-label">الإجابات الصحيحة</span>
                    </div>
                </div>

                <div class="result-grade" id="result-grade">A</div>

                <!-- Answers Review -->
                <div class="answers-review" id="answers-review">
                    <h3>مراجعة الإجابات:</h3>
                    <div class="answers-list" id="answers-list">
                        <!-- Answers will be inserted here -->
                    </div>
                </div>

                <button class="btn btn-primary btn-lg btn-block" onclick="resetQuiz()">
                    بدء اختبار جديد
                </button>
            </div>
        </div>
    </main>

    <!-- QR Modal -->
    <div class="modal" id="qr-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>رمز QR للاختبار</h3>
                <button class="modal-close" onclick="closeQRModal()">×</button>
            </div>
            <div class="modal-body">
                <div class="qr-code" id="qr-code">
                    <!-- QR Code will be generated here -->
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" id="qr-image" alt="QR Code">
                </div>
                <p>امسح هذا الرمز للوصول إلى الاختبار</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeQRModal()">إغلاق</button>
                <button class="btn btn-primary" onclick="closeQRModal(); showScreen('form-screen');">متابعة</button>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loading-overlay">
        <div class="loading-spinner"></div>
        <p>جاري التحميل...</p>
    </div>

    <script src="js/app.js"></script>
</body>
</html>
