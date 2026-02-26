<?php
/**
 * الهيدر المتجاوب - يتضمن CSS و HTML و JavaScript
 * استخدم: include 'includes/responsive_header.php';
 * تأكد من تعريف $currentPage قبل التضمين
 */

if (!isset($currentPage)) {
    $currentPage = '';
}

$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
$teacherName = $_SESSION['teacher_name'] ?? $_SESSION['full_name'] ?? 'المستخدم';
$userRole = $isAdmin ? 'مدير النظام' : 'معلم';
?>

<!-- CSS للهيدر المتجاوب -->
<style>
/* ========================================
   إخفاء الهيدر القديم على الموبايل والتابلت
   ======================================== */
@media (max-width: 1024px) {
    /* إخفاء الهيدر القديم */
    .header,
    header:not(.mobile-header-new),
    .navbar,
    .nav-container,
    .top-nav,
    .main-header,
    nav.main-nav,
    .desktop-nav,
    .header-container,
    body > header:first-of-type,
    .page-header > nav,
    div[class*="header"]:not(.mobile-header-new):not(.mobile-header-new *),
    nav:not(.mobile-sidebar-new):not(.mobile-bottom-nav-new) {
        display: none !important;
    }
    
    /* إضافة padding للمحتوى */
    body {
        padding-top: 70px !important;
        padding-bottom: 80px !important;
    }
    
    main, .main-content, .container, .content {
        padding-top: 10px !important;
    }
}

@media (min-width: 1025px) {
    .mobile-header-new,
    .mobile-sidebar-new,
    .mobile-overlay-new,
    .mobile-bottom-nav-new {
        display: none !important;
    }
}

/* ========================================
   الهيدر العلوي للموبايل
   ======================================== */
.mobile-header-new {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 60px;
    background: #000;
    color: #ffcc00;
    z-index: 9999;
    box-shadow: 0 2px 15px rgba(0,0,0,0.4);
    padding: 0 15px;
    align-items: center;
    justify-content: space-between;
    direction: rtl;
    border-bottom: 2px solid #ffcc00;
}

@media (max-width: 1024px) {
    .mobile-header-new {
        display: flex !important;
    }
}

.mobile-header-new .header-logo-new {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 16px;
    font-weight: bold;
}

.mobile-header-new .menu-toggle-new {
    background: rgba(255, 204, 0, 0.15);
    border: 1px solid rgba(255, 204, 0, 0.4);
    color: #ffcc00;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    font-size: 24px;
}

/* ========================================
   الأوفرلاي
   ======================================== */
.mobile-overlay-new {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.8);
    backdrop-filter: blur(4px);
    z-index: 10000;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.mobile-overlay-new.active-new {
    display: block;
    opacity: 1;
}

/* ========================================
   القائمة الجانبية (من اليمين)
   ======================================== */
.mobile-sidebar-new {
    display: none;
    position: fixed;
    top: 0;
    right: -300px;
    width: 280px;
    height: 100vh;
    background: #0a0a0a;
    z-index: 10001;
    transition: right 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow-y: auto;
    box-shadow: -10px 0 30px rgba(0,0,0,0.8);
    direction: rtl;
    border-left: 1px solid #222;
}

@media (max-width: 1024px) {
    .mobile-sidebar-new {
        display: block;
    }
}

.mobile-sidebar-new.active-new {
    right: 0;
}

.mobile-sidebar-new .sidebar-header-new {
    background: #000;
    color: #ffcc00;
    padding: 30px 20px;
    text-align: center;
    border-bottom: 2px solid #ffcc00;
    position: relative;
}

.mobile-sidebar-new .sidebar-header-new .close-btn-new {
    position: absolute;
    top: 15px;
    left: 15px;
    background: rgba(255, 204, 0, 0.1);
    border: 1px solid rgba(255, 204, 0, 0.3);
    color: #ffcc00;
    width: 38px;
    height: 38px;
    border-radius: 12px;
    font-size: 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.mobile-sidebar-new .nav-item-new {
    color: #eee;
    padding: 14px 20px;
    border-right: 4px solid transparent;
}

.mobile-sidebar-new .nav-item-new:hover, .mobile-sidebar-new .nav-item-new.active-new {
    background: rgba(255, 204, 0, 0.05);
    color: #ffcc00;
    border-right-color: #ffcc00;
}

/* ========================================
   القائمة السفلية
   ======================================== */
.mobile-bottom-nav-new {
    background: #000;
    border-top: 1px solid #222;
}

.mobile-bottom-nav-new .bottom-nav-item-new {
    color: #888;
}

.mobile-bottom-nav-new .bottom-nav-item-new.active-new {
    color: #ffcc00;
    background: rgba(255, 204, 0, 0.05);
}

.mobile-bottom-nav-new .bottom-nav-item-new.active-new .nav-icon-new {
    transform: scale(1.1);
}

.mobile-bottom-nav-new .bottom-nav-item-new.menu-btn-new {
    color: #667eea;
}
</style>

<!-- الهيدر العلوي للموبايل -->
<header class="mobile-header-new">
    <div class="header-logo-new">
        <span>📝</span>
        <span>نظام الاختبارات</span>
    </div>
    <button class="menu-toggle-new" onclick="toggleMobileSidebar()">
        ☰
    </button>
</header>

<!-- الأوفرلاي -->
<div class="mobile-overlay-new" onclick="closeMobileSidebar()"></div>

<!-- القائمة الجانبية -->
<nav class="mobile-sidebar-new">
    <div class="sidebar-header-new">
        <button class="close-btn-new" onclick="closeMobileSidebar()">✕</button>
        <div class="user-avatar-new">👤</div>
        <div class="user-name-new"><?php echo htmlspecialchars($teacherName); ?></div>
        <div class="user-role-new"><?php echo $userRole; ?></div>
    </div>
    
    <div class="sidebar-nav-new">
        <a href="index.php" class="nav-item-new <?php echo $currentPage === 'home' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new">🏠</span>
            <span>الرئيسية</span>
        </a>
        
        <a href="admin.php?tab=dashboard" class="nav-item-new <?php echo $currentPage === 'admin' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new">⚙️</span>
            <span>لوحة التحكم</span>
        </a>
        
        <a href="results.php" class="nav-item-new <?php echo $currentPage === 'results' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new">📊</span>
            <span>النتائج</span>
        </a>
        
        <a href="external_results.php" class="nav-item-new <?php echo $currentPage === 'external' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new">📥</span>
            <span>نتائج خارجية</span>
        </a>
        
        <a href="guide.php" class="nav-item-new <?php echo $currentPage === 'guide' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new">📖</span>
            <span>دليل الاستخدام</span>
        </a>
        
        <?php if ($isAdmin): ?>
        <div class="nav-divider-new"></div>
        
        <a href="teachers.php" class="nav-item-new <?php echo $currentPage === 'teachers' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new">👥</span>
            <span>إدارة المعلمين</span>
        </a>
        
        <a href="school_settings.php" class="nav-item-new <?php echo $currentPage === 'school' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new">🏫</span>
            <span>إعدادات المدرسة</span>
        </a>
        <?php endif; ?>
        
        <div class="nav-divider-new"></div>
        
        <a href="logout.php" class="nav-item-new logout-new">
            <span class="nav-icon-new">🚪</span>
            <span>تسجيل الخروج</span>
        </a>
    </div>
</nav>

<!-- القائمة السفلية -->
<nav class="mobile-bottom-nav-new">
    <div class="bottom-nav-container-new">
        <a href="index.php" class="bottom-nav-item-new <?php echo $currentPage === 'home' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new">🏠</span>
            <span>الرئيسية</span>
        </a>
        
        <a href="admin.php?tab=dashboard" class="bottom-nav-item-new <?php echo $currentPage === 'admin' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new">⚙️</span>
            <span>التحكم</span>
        </a>
        
        <a href="results.php" class="bottom-nav-item-new <?php echo $currentPage === 'results' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new">📊</span>
            <span>النتائج</span>
        </a>
        
        <a href="guide.php" class="bottom-nav-item-new <?php echo $currentPage === 'guide' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new">📖</span>
            <span>الدليل</span>
        </a>
        
        <button class="bottom-nav-item-new menu-btn-new" onclick="toggleMobileSidebar()">
            <span class="nav-icon-new">☰</span>
            <span>المزيد</span>
        </button>
    </div>
</nav>

<!-- JavaScript للقوائم -->
<script>
function toggleMobileSidebar() {
    const sidebar = document.querySelector('.mobile-sidebar-new');
    const overlay = document.querySelector('.mobile-overlay-new');
    
    if (sidebar && overlay) {
        sidebar.classList.toggle('active-new');
        overlay.classList.toggle('active-new');
        document.body.style.overflow = sidebar.classList.contains('active-new') ? 'hidden' : '';
    }
}

function closeMobileSidebar() {
    const sidebar = document.querySelector('.mobile-sidebar-new');
    const overlay = document.querySelector('.mobile-overlay-new');
    
    if (sidebar && overlay) {
        sidebar.classList.remove('active-new');
        overlay.classList.remove('active-new');
        document.body.style.overflow = '';
    }
}

// إغلاق بـ Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeMobileSidebar();
    }
});

// إغلاق عند تغيير حجم الشاشة
window.addEventListener('resize', function() {
    if (window.innerWidth > 1024) {
        closeMobileSidebar();
    }
});
</script>
