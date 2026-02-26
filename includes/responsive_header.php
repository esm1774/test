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
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    z-index: 9999;
    box-shadow: 0 2px 15px rgba(0,0,0,0.2);
    padding: 0 15px;
    align-items: center;
    justify-content: space-between;
    direction: rtl;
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

.mobile-header-new .header-logo-new span {
    font-size: 24px;
}

.mobile-header-new .menu-toggle-new {
    background: rgba(255,255,255,0.2);
    border: none;
    color: white;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    font-size: 24px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.mobile-header-new .menu-toggle-new:hover {
    background: rgba(255,255,255,0.3);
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
    background: rgba(0,0,0,0.5);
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
    background: white;
    z-index: 10001;
    transition: right 0.3s ease;
    overflow-y: auto;
    box-shadow: -5px 0 25px rgba(0,0,0,0.15);
    direction: rtl;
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
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 25px 20px;
    text-align: center;
}

.mobile-sidebar-new .sidebar-header-new .close-btn-new {
    position: absolute;
    top: 15px;
    left: 15px;
    background: rgba(255,255,255,0.2);
    border: none;
    color: white;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    font-size: 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.mobile-sidebar-new .sidebar-header-new .close-btn-new:hover {
    background: rgba(255,255,255,0.3);
    transform: rotate(90deg);
}

.mobile-sidebar-new .sidebar-header-new .user-avatar-new {
    width: 70px;
    height: 70px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    margin: 10px auto;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
}

.mobile-sidebar-new .sidebar-header-new .user-name-new {
    font-size: 18px;
    font-weight: bold;
    margin-top: 10px;
}

.mobile-sidebar-new .sidebar-header-new .user-role-new {
    font-size: 13px;
    opacity: 0.9;
    background: rgba(255,255,255,0.2);
    padding: 4px 12px;
    border-radius: 20px;
    display: inline-block;
    margin-top: 8px;
}

.mobile-sidebar-new .sidebar-nav-new {
    padding: 15px 0;
}

.mobile-sidebar-new .nav-item-new {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 20px;
    color: #333;
    text-decoration: none;
    transition: all 0.3s ease;
    border-right: 4px solid transparent;
    font-size: 15px;
}

.mobile-sidebar-new .nav-item-new:hover {
    background: #f0f4ff;
    color: #667eea;
}

.mobile-sidebar-new .nav-item-new.active-new {
    background: linear-gradient(90deg, #f0f4ff 0%, #fff 100%);
    color: #667eea;
    border-right-color: #667eea;
    font-weight: bold;
}

.mobile-sidebar-new .nav-item-new .nav-icon-new {
    font-size: 20px;
    width: 28px;
    text-align: center;
}

.mobile-sidebar-new .nav-divider-new {
    height: 1px;
    background: #eee;
    margin: 10px 20px;
}

.mobile-sidebar-new .nav-item-new.logout-new {
    color: #e74c3c;
    margin-top: 10px;
}

.mobile-sidebar-new .nav-item-new.logout-new:hover {
    background: #fff5f5;
}

/* ========================================
   القائمة السفلية
   ======================================== */
.mobile-bottom-nav-new {
    display: none;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    height: 65px;
    background: white;
    z-index: 9998;
    box-shadow: 0 -3px 20px rgba(0,0,0,0.1);
    direction: rtl;
}

@media (max-width: 1024px) {
    .mobile-bottom-nav-new {
        display: flex !important;
    }
}

.mobile-bottom-nav-new .bottom-nav-container-new {
    display: flex;
    justify-content: space-around;
    align-items: center;
    height: 100%;
    width: 100%;
    max-width: 500px;
    margin: 0 auto;
}

.mobile-bottom-nav-new .bottom-nav-item-new {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    color: #666;
    font-size: 11px;
    padding: 8px 12px;
    border-radius: 12px;
    transition: all 0.3s ease;
    min-width: 60px;
}

.mobile-bottom-nav-new .bottom-nav-item-new .nav-icon-new {
    font-size: 22px;
    margin-bottom: 3px;
}

.mobile-bottom-nav-new .bottom-nav-item-new:hover {
    color: #667eea;
    background: #f0f4ff;
}

.mobile-bottom-nav-new .bottom-nav-item-new.active-new {
    color: #667eea;
    background: linear-gradient(180deg, #f0f4ff 0%, #fff 100%);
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
