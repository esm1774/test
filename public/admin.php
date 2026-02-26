<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - نظام الاختبارات الذكي</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo" onclick="location.href='index.php'">
                    <div class="logo-icon">📚</div>
                    <div class="logo-text">
                        <h1>نظام الاختبارات الذكي</h1>
                        <span>Smart Quiz System</span>
                    </div>
                </div>
                <nav class="nav">
                    <a href="index.php" class="nav-link">
                        <span class="nav-icon">🏠</span>
                        <span>الرئيسية</span>
                    </a>
                    <a href="admin.php" class="nav-link active">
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

    <main class="admin-main">
        <div class="container">
            <div class="admin-layout">
                <!-- Sidebar -->
                <aside class="admin-sidebar">
                    <div class="sidebar-card">
                        <h3>لوحة التحكم</h3>
                        <nav class="sidebar-nav">
                            <a href="#" class="sidebar-link active" data-tab="questions">
                                <span>❓</span> الأسئلة
                            </a>
                            <a href="#" class="sidebar-link" data-tab="subjects">
                                <span>📖</span> المواد
                            </a>
                            <a href="#" class="sidebar-link" data-tab="classes">
                                <span>🏫</span> الفصول
                            </a>
                            <a href="#" class="sidebar-link" data-tab="qrcodes">
                                <span>📱</span> رموز QR
                            </a>
                            <a href="#" class="sidebar-link" data-tab="reports">
                                <span>📊</span> التقارير
                            </a>
                            <a href="#" class="sidebar-link" data-tab="settings">
                                <span>⚙️</span> الإعدادات
                            </a>
                        </nav>
                    </div>
                </aside>

                <!-- Main Content -->
                <div class="admin-content">
                    <!-- Questions Tab -->
                    <div class="tab-content active" id="questions-tab">
                        <div class="content-header">
                            <div>
                                <h2>إدارة الأسئلة</h2>
                                <p id="questions-count-info" style="color: #6b7280; font-size: 14px; margin-top: 4px;">إجمالي الأسئلة: 0</p>
                            </div>
                            <button class="btn btn-primary" onclick="showAddQuestionModal()">
                                <span>➕</span> إضافة سؤال
                            </button>
                        </div>
                        
                        <div class="info-box" style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
                            <p style="color: #166534; margin: 0;">
                                <strong>💡 معلومة:</strong> كل طالب يحصل على أسئلة عشوائية مختلفة من بنك الأسئلة. 
                                عدد الأسئلة يُحدد من الإعدادات.
                            </p>
                        </div>
                        
                        <div class="table-card">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>السؤال</th>
                                        <th>المادة</th>
                                        <th>الصعوبة</th>
                                        <th>النقاط</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody id="questions-table-body">
                                    <!-- Questions will be loaded here -->
                                </tbody>
                            </table>
                            <div class="table-empty" id="questions-empty">
                                <span>📝</span>
                                <p>لا توجد أسئلة. أضف سؤالك الأول!</p>
                            </div>
                        </div>
                    </div>

                    <!-- Subjects Tab -->
                    <div class="tab-content" id="subjects-tab">
                        <div class="content-header">
                            <h2>إدارة المواد</h2>
                        </div>
                        
                        <div class="form-card-inline">
                            <h3>إضافة مادة جديدة</h3>
                            <form id="add-subject-form" onsubmit="addSubject(event)">
                                <div class="form-row">
                                    <input type="text" id="new-subject-name" placeholder="اسم المادة" required>
                                    <input type="text" id="new-subject-code" placeholder="الكود (اختياري)">
                                    <button type="submit" class="btn btn-primary">
                                        <span>➕</span> إضافة
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <div class="table-card">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>اسم المادة</th>
                                        <th>الكود</th>
                                        <th>عدد الأسئلة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody id="subjects-table-body">
                                    <!-- Subjects will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Classes Tab -->
                    <div class="tab-content" id="classes-tab">
                        <div class="content-header">
                            <h2>إدارة الفصول</h2>
                        </div>
                        
                        <div class="form-card-inline">
                            <h3>إضافة فصل جديد</h3>
                            <form id="add-class-form" onsubmit="addClass(event)">
                                <div class="form-row">
                                    <input type="text" id="new-class-name" placeholder="اسم الفصل" required>
                                    <input type="number" id="new-class-level" placeholder="المستوى" min="1" max="12" value="1">
                                    <button type="submit" class="btn btn-primary">
                                        <span>➕</span> إضافة
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <div class="table-card">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>اسم الفصل</th>
                                        <th>المستوى</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody id="classes-table-body">
                                    <!-- Classes will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- QR Codes Tab -->
                    <div class="tab-content" id="qrcodes-tab">
                        <div class="content-header">
                            <h2>توليد رموز QR</h2>
                        </div>
                        
                        <div class="info-box" style="background: #eff6ff; border: 1px solid #93c5fd; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
                            <p style="color: #1e40af; margin: 0;">
                                <strong>📱 QR Code واحد لجميع الطلاب:</strong> 
                                عند مسح الرمز، كل طالب يحصل على أسئلة عشوائية مختلفة تلقائياً!
                            </p>
                        </div>
                        
                        <div class="qr-grid">
                            <div class="qr-generator-card">
                                <h3>إنشاء رمز QR</h3>
                                <div class="form-group">
                                    <label>اختر المادة</label>
                                    <select id="qr-subject-select">
                                        <option value="0">جميع المواد (QR عام)</option>
                                    </select>
                                </div>
                                <div class="qr-preview">
                                    <img src="" id="qr-preview-image" alt="QR Code">
                                </div>
                                <p id="qr-info-text" style="text-align: center; color: #6b7280; font-size: 14px; margin-bottom: 16px;">
                                    هذا الرمز يسمح للطلاب باختيار أي مادة
                                </p>
                                <button class="btn btn-primary btn-block" onclick="downloadQR()">
                                    <span>⬇️</span> تحميل رمز QR
                                </button>
                            </div>
                            
                            <div class="qr-list-card">
                                <h3>رموز QR للمواد</h3>
                                <div class="qr-subjects-grid" id="qr-subjects-grid">
                                    <!-- QR codes will be loaded here -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Reports Tab -->
                    <div class="tab-content" id="reports-tab">
                        <div class="content-header">
                            <h2>التقارير والإحصائيات</h2>
                        </div>
                        
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon">👥</div>
                                <div class="stat-info">
                                    <span class="stat-value" id="stat-total-sessions">0</span>
                                    <span class="stat-label">إجمالي الجلسات</span>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">📊</div>
                                <div class="stat-info">
                                    <span class="stat-value" id="stat-avg-score">0%</span>
                                    <span class="stat-label">متوسط الدرجات</span>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">✅</div>
                                <div class="stat-info">
                                    <span class="stat-value" id="stat-pass-rate">0%</span>
                                    <span class="stat-label">نسبة النجاح</span>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">📝</div>
                                <div class="stat-info">
                                    <span class="stat-value" id="stat-total-questions">0</span>
                                    <span class="stat-label">عدد الأسئلة</span>
                                </div>
                            </div>
                        </div>

                        <div class="table-card">
                            <h3>آخر الجلسات</h3>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>الطالب</th>
                                        <th>المادة</th>
                                        <th>الفصل</th>
                                        <th>الدرجة</th>
                                        <th>النسبة</th>
                                        <th>التاريخ</th>
                                    </tr>
                                </thead>
                                <tbody id="sessions-table-body">
                                    <!-- Sessions will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Settings Tab -->
                    <div class="tab-content" id="settings-tab">
                        <div class="content-header">
                            <h2>إعدادات الاختبار</h2>
                        </div>
                        
                        <div class="settings-card">
                            <div class="info-box" style="background: #fef3c7; border: 1px solid #fcd34d; border-radius: 12px; padding: 16px; margin-bottom: 24px;">
                                <p style="color: #92400e; margin: 0;">
                                    <strong>⚠️ مهم:</strong> هذه الإعدادات تؤثر على جميع الاختبارات الجديدة.
                                </p>
                            </div>
                            
                            <form id="settings-form">
                                <div class="settings-grid">
                                    <div class="form-group">
                                        <label>عدد الأسئلة لكل طالب</label>
                                        <input type="number" id="default-questions" value="5" min="1" max="50">
                                        <small style="color: #6b7280;">كم سؤال يظهر لكل طالب عند مسح QR</small>
                                    </div>
                                    <div class="form-group">
                                        <label>الحد الزمني (بالدقائق)</label>
                                        <input type="number" id="time-limit" value="15" min="1" max="120">
                                        <small style="color: #6b7280;">الوقت المسموح لإنهاء الاختبار</small>
                                    </div>
                                    <div class="form-group">
                                        <label>الحد الأدنى للنجاح (%)</label>
                                        <input type="number" id="pass-percentage" value="60" min="0" max="100">
                                        <small style="color: #6b7280;">النسبة المطلوبة للنجاح</small>
                                    </div>
                                </div>
                                
                                <h3 style="margin: 24px 0 16px; font-size: 18px;">خيارات الاختبار</h3>
                                
                                <div class="settings-checks">
                                    <label class="checkbox-label">
                                        <input type="checkbox" id="shuffle-questions" checked>
                                        <span>خلط ترتيب الأسئلة (عشوائي لكل طالب)</span>
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" id="allow-retake">
                                        <span>السماح بإعادة الاختبار</span>
                                    </label>
                                </div>
                                
                                <div class="info-box" style="background: #fef2f2; border: 1px solid #fca5a5; border-radius: 12px; padding: 16px; margin: 24px 0;">
                                    <p style="color: #991b1b; margin: 0;">
                                        <strong>❌ إعادة الاختبار معطلة:</strong> 
                                        عند تعطيل هذا الخيار، كل طالب يمكنه الإجابة مرة واحدة فقط على كل مادة في كل فصل.
                                    </p>
                                </div>
                                
                                <button type="button" class="btn btn-primary" onclick="saveSettings()">
                                    <span>💾</span> حفظ الإعدادات
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Add/Edit Question Modal -->
    <div class="modal" id="question-modal">
        <div class="modal-content modal-lg">
            <div class="modal-header">
                <h3 id="question-modal-title">إضافة سؤال جديد</h3>
                <button class="modal-close" onclick="closeQuestionModal()">×</button>
            </div>
            <div class="modal-body">
                <form id="question-form" onsubmit="saveQuestion(event)">
                    <input type="hidden" id="question-id">
                    
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>المادة</label>
                            <select id="question-subject" required>
                                <option value="">اختر المادة</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>الصعوبة</label>
                            <select id="question-difficulty" required>
                                <option value="easy">سهل (1 نقطة)</option>
                                <option value="medium" selected>متوسط (2 نقاط)</option>
                                <option value="hard">صعب (3 نقاط)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>نص السؤال</label>
                        <textarea id="question-text" rows="3" placeholder="اكتب نص السؤال هنا..." required></textarea>
                    </div>
                    
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>الخيار أ</label>
                            <input type="text" id="option-a" required>
                        </div>
                        <div class="form-group">
                            <label>الخيار ب</label>
                            <input type="text" id="option-b" required>
                        </div>
                    </div>
                    
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>الخيار ج</label>
                            <input type="text" id="option-c" required>
                        </div>
                        <div class="form-group">
                            <label>الخيار د</label>
                            <input type="text" id="option-d" required>
                        </div>
                    </div>
                    
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>الإجابة الصحيحة</label>
                            <select id="correct-answer" required>
                                <option value="A">أ</option>
                                <option value="B">ب</option>
                                <option value="C">ج</option>
                                <option value="D">د</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>النقاط</label>
                            <input type="number" id="question-points" value="1" min="1" max="10" required>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeQuestionModal()">إلغاء</button>
                <button class="btn btn-primary" onclick="document.getElementById('question-form').requestSubmit()">
                    <span>💾</span> حفظ السؤال
                </button>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loading-overlay">
        <div class="loading-spinner"></div>
        <p>جاري التحميل...</p>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <span class="toast-icon">✓</span>
        <span class="toast-message" id="toast-message">تمت العملية بنجاح</span>
    </div>

    <script src="js/admin.js"></script>
</body>
</html>
