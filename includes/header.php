<?php
/**
 * الهيدر المتجاوب - Responsive Header
 * يمكن تضمينه في أي صفحة
 */

// التأكد من وجود الجلسة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// معلومات المستخدم
$userName = $_SESSION['teacher_name'] ?? $_SESSION['full_name'] ?? 'مستخدم';
$userRole = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] ? 'مدير النظام' : 'معلم';
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];

// الصفحة الحالية
$currentPage = basename($_SERVER['PHP_SELF']);

// روابط القائمة
$navLinks = [
    ['href' => 'index.php', 'icon' => '🏠', 'text' => 'الرئيسية', 'pages' => ['index.php', '']],
    ['href' => 'admin.php', 'icon' => '⚙️', 'text' => 'لوحة التحكم', 'pages' => ['admin.php']],
    ['href' => 'results.php', 'icon' => '📊', 'text' => 'النتائج', 'pages' => ['results.php']],
    ['href' => 'external_results.php', 'icon' => '📥', 'text' => 'نتائج خارجية', 'pages' => ['external_results.php']],
    ['href' => 'guide.php', 'icon' => '📖', 'text' => 'الدليل', 'pages' => ['guide.php']],
];

// روابط إضافية للمدير
if ($isAdmin) {
    array_splice($navLinks, 2, 0, [
        ['href' => 'teachers.php', 'icon' => '👥', 'text' => 'المعلمين', 'pages' => ['teachers.php']]
    ]);
    $navLinks[] = ['href' => 'school_settings.php', 'icon' => '🏫', 'text' => 'إعدادات المدرسة', 'pages' => ['school_settings.php']];
}

// دالة للتحقق من الصفحة الحالية
function isActivePage($pages, $currentPage) {
    return in_array($currentPage, $pages);
}
?>

<!-- CSS للقوائم المتجاوبة -->
<link rel="stylesheet" href="css/responsive-menu.css">

<!-- الهيدر الرئيسي -->
<header class="main-header">
    <div class="header-container">
        <!-- الشعار -->
        <a href="index.php" class="logo">
            <span class="logo-icon">📝</span>
            <span class="logo-text">
                <span class="logo-title">نظام الاختبارات</span>
                <span class="logo-subtitle">Smart Quiz System</span>
            </span>
        </a>
        
        <!-- القائمة الرئيسية - Desktop -->
        <nav class="main-nav">
            <?php foreach ($navLinks as $link): ?>
                <a href="<?= $link['href'] ?>" 
                   class="nav-link <?= isActivePage($link['pages'], $currentPage) ? 'active' : '' ?>">
                    <span class="nav-icon"><?= $link['icon'] ?></span>
                    <span><?= $link['text'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        
        <!-- معلومات المستخدم - Desktop -->
        <div class="user-info">
            <div class="user-name">
                <span class="user-avatar">👤</span>
                <span><?= htmlspecialchars($userName) ?></span>
            </div>
            <a href="logout.php" class="logout-btn">
                <span>🚪</span>
                <span>خروج</span>
            </a>
        </div>
        
        <!-- زر القائمة - Mobile -->
        <button class="menu-toggle" id="menuToggle" aria-label="فتح القائمة">
            <span>☰</span>
        </button>
    </div>
</header>

<!-- القائمة الجانبية - Mobile -->
<aside class="mobile-sidebar" id="mobileSidebar">
    <div class="sidebar-header">
        <a href="index.php" class="logo">
            <span class="logo-icon">📝</span>
            <span class="logo-text">
                <span class="logo-title">نظام الاختبارات</span>
            </span>
        </a>
        <button class="sidebar-close" id="sidebarClose" aria-label="إغلاق القائمة">
            <span>✕</span>
        </button>
    </div>
    
    <div class="sidebar-user">
        <div class="sidebar-avatar">👤</div>
        <div class="sidebar-username"><?= htmlspecialchars($userName) ?></div>
        <div class="sidebar-role"><?= $userRole ?></div>
    </div>
    
    <nav class="sidebar-nav">
        <?php foreach ($navLinks as $link): ?>
            <a href="<?= $link['href'] ?>" 
               class="sidebar-link <?= isActivePage($link['pages'], $currentPage) ? 'active' : '' ?>">
                <span class="link-icon"><?= $link['icon'] ?></span>
                <span><?= $link['text'] ?></span>
            </a>
        <?php endforeach; ?>
        
        <div class="sidebar-divider"></div>
        
        <a href="logout.php" class="sidebar-logout">
            <span class="link-icon">🚪</span>
            <span>تسجيل الخروج</span>
        </a>
    </nav>
</aside>

<!-- الأوفرلاي -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Bottom Navigation - Mobile -->
<nav class="bottom-nav">
    <div class="bottom-nav-container">
        <a href="index.php" class="bottom-nav-link <?= isActivePage(['index.php', ''], $currentPage) ? 'active' : '' ?>">
            <span class="nav-icon">🏠</span>
            <span>الرئيسية</span>
        </a>
        <a href="admin.php" class="bottom-nav-link <?= isActivePage(['admin.php'], $currentPage) ? 'active' : '' ?>">
            <span class="nav-icon">⚙️</span>
            <span>التحكم</span>
        </a>
        <a href="results.php" class="bottom-nav-link <?= isActivePage(['results.php'], $currentPage) ? 'active' : '' ?>">
            <span class="nav-icon">📊</span>
            <span>النتائج</span>
        </a>
        <a href="guide.php" class="bottom-nav-link <?= isActivePage(['guide.php'], $currentPage) ? 'active' : '' ?>">
            <span class="nav-icon">📖</span>
            <span>الدليل</span>
        </a>
        <button class="bottom-nav-link" onclick="openSidebar()">
            <span class="nav-icon">☰</span>
            <span>المزيد</span>
        </button>
    </div>
</nav>

<!-- JavaScript للقوائم المتجاوبة -->
<script src="js/responsive-menu.js"></script>
