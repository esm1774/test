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
<!-- التنسيقات موجودة الآن في ملفات CSS منفصلة -->

<!-- الهيدر العلوي للموبايل -->
<header class="mobile-header-new">
    <div class="header-logo-new">
        <i class="fas fa-microchip"></i>
        <span>نظام الاختبارات</span>
    </div>
    <button class="menu-toggle-new" onclick="toggleMobileSidebar()">
        <i class="fas fa-bars"></i>
    </button>
</header>

<!-- الأوفرلاي -->
<div class="mobile-overlay-new" onclick="closeMobileSidebar()"></div>

<!-- القائمة الجانبية -->
<nav class="mobile-sidebar-new">
    <div class="sidebar-header-new">
        <button class="close-btn-new" onclick="closeMobileSidebar()"><i class="fas fa-times"></i></button>
        <div class="user-avatar-new"><i class="fas fa-user-circle"></i></div>
        <div class="user-name-new"><?php echo htmlspecialchars($teacherName); ?></div>
        <div class="user-role-new"><?php echo $userRole; ?></div>
    </div>
    
    <div class="sidebar-nav-new">
        <a href="index.php" class="nav-item-new <?php echo $currentPage === 'home' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new"><i class="fas fa-home"></i></span>
            <span>الرئيسية</span>
        </a>
        
        <a href="index.php?tab=dashboard" class="nav-item-new <?php echo $currentPage === 'admin' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new"><i class="fas fa-user-shield"></i></span>
            <span>لوحة التحكم</span>
        </a>
        
        <a href="results.php" class="nav-item-new <?php echo $currentPage === 'results' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new"><i class="fas fa-chart-bar"></i></span>
            <span>النتائج</span>
        </a>
        
        <a href="external_results.php" class="nav-item-new <?php echo $currentPage === 'external' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new"><i class="fas fa-file-import"></i></span>
            <span>نتائج خارجية</span>
        </a>
        
        <a href="guide.php" class="nav-item-new <?php echo $currentPage === 'guide' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new"><i class="fas fa-book-open"></i></span>
            <span>دليل الاستخدام</span>
        </a>
        
        <?php if ($isAdmin): ?>
        <div class="nav-divider-new"></div>
        
        <a href="teachers.php" class="nav-item-new <?php echo $currentPage === 'teachers' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new"><i class="fas fa-users-cog"></i></span>
            <span>إدارة المعلمين</span>
        </a>
        
        <a href="school_settings.php" class="nav-item-new <?php echo $currentPage === 'school' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new"><i class="fas fa-cogs"></i></span>
            <span>إعدادات المدرسة</span>
        </a>
        <?php endif; ?>
        
        <div class="nav-divider-new"></div>
        
        <a href="logout.php" class="nav-item-new logout-new">
            <span class="nav-icon-new"><i class="fas fa-sign-out-alt"></i></span>
            <span>تسجيل الخروج</span>
        </a>
    </div>
</nav>

<!-- القائمة السفلية -->
<nav class="mobile-bottom-nav-new">
    <div class="bottom-nav-container-new">
        <a href="index.php" class="bottom-nav-item-new <?php echo $currentPage === 'home' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new"><i class="fas fa-home"></i></span>
            <span>الرئيسية</span>
        </a>
        
        <a href="index.php?tab=dashboard" class="bottom-nav-item-new <?php echo $currentPage === 'admin' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new"><i class="fas fa-user-shield"></i></span>
            <span>التحكم</span>
        </a>
        
        <a href="results.php" class="bottom-nav-item-new <?php echo $currentPage === 'results' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new"><i class="fas fa-chart-bar"></i></span>
            <span>النتائج</span>
        </a>
        
        <a href="guide.php" class="bottom-nav-item-new <?php echo $currentPage === 'guide' ? 'active-new' : ''; ?>">
            <span class="nav-icon-new"><i class="fas fa-book-open"></i></span>
            <span>الدليل</span>
        </a>
        
        <button class="bottom-nav-item-new menu-btn-new" onclick="toggleMobileSidebar()">
            <span class="nav-icon-new"><i class="fas fa-bars"></i></span>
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
