<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>النتائج - نظام الاختبارات الذكي</title>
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
                    <a href="admin.php" class="nav-link">
                        <span class="nav-icon">⚙️</span>
                        <span>لوحة التحكم</span>
                    </a>
                    <a href="results.php" class="nav-link active">
                        <span class="nav-icon">📊</span>
                        <span>النتائج</span>
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <main class="results-main">
        <div class="container">
            <div class="page-header">
                <h1>النتائج والتقارير</h1>
                <p>عرض وتحليل نتائج الاختبارات</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card purple">
                    <div class="stat-icon">👥</div>
                    <div class="stat-info">
                        <span class="stat-value" id="total-sessions">0</span>
                        <span class="stat-label">إجمالي الجلسات</span>
                    </div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-icon">📊</div>
                    <div class="stat-info">
                        <span class="stat-value" id="avg-score">0%</span>
                        <span class="stat-label">متوسط الدرجات</span>
                    </div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon">✅</div>
                    <div class="stat-info">
                        <span class="stat-value" id="pass-rate">0%</span>
                        <span class="stat-label">نسبة النجاح</span>
                    </div>
                </div>
                <div class="stat-card orange">
                    <div class="stat-icon">🏆</div>
                    <div class="stat-info">
                        <span class="stat-value" id="highest-score">0%</span>
                        <span class="stat-label">أعلى درجة</span>
                    </div>
                </div>
            </div>

            <div class="results-grid">
                <!-- Subject Performance -->
                <div class="chart-card">
                    <h3>أداء المواد</h3>
                    <div class="subject-bars" id="subject-bars">
                        <!-- Subject bars will be loaded here -->
                    </div>
                </div>

                <!-- Grade Distribution -->
                <div class="chart-card">
                    <h3>توزيع الدرجات</h3>
                    <div class="grade-distribution" id="grade-distribution">
                        <!-- Grade distribution will be loaded here -->
                    </div>
                </div>
            </div>

            <!-- Sessions Table -->
            <div class="table-card">
                <div class="table-header">
                    <h3>جميع الجلسات</h3>
                    <div class="table-filters">
                        <div class="search-box">
                            <input type="text" id="search-input" placeholder="البحث باسم الطالب..." oninput="filterSessions()">
                            <span class="search-icon">🔍</span>
                        </div>
                        <select id="filter-subject" onchange="filterSessions()">
                            <option value="">جميع المواد</option>
                        </select>
                        <select id="filter-class" onchange="filterSessions()">
                            <option value="">جميع الفصول</option>
                        </select>
                        <button class="btn btn-primary" onclick="exportCSV()">
                            <span>📥</span> تصدير CSV
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>اسم الطالب</th>
                                <th>المادة</th>
                                <th>الفصل</th>
                                <th>الدرجة</th>
                                <th>النسبة</th>
                                <th>التقدير</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody id="results-table-body">
                            <!-- Results will be loaded here -->
                        </tbody>
                    </table>
                </div>
                <div class="table-footer" id="table-footer">
                    عرض <span id="showing-count">0</span> من <span id="total-count">0</span> نتيجة
                </div>
            </div>
        </div>
    </main>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loading-overlay">
        <div class="loading-spinner"></div>
        <p>جاري التحميل...</p>
    </div>

    <script src="js/results.js"></script>
</body>
</html>
