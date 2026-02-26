/**
 * ======================================
 * القوائم المتجاوبة - Responsive Menu
 * ======================================
 */

document.addEventListener('DOMContentLoaded', function() {
    initResponsiveMenu();
});

function initResponsiveMenu() {
    const menuToggle = document.getElementById('menuToggle');
    const mobileSidebar = document.getElementById('mobileSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarClose = document.getElementById('sidebarClose');
    
    // فتح القائمة الجانبية
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            openSidebar();
        });
    }
    
    // إغلاق القائمة الجانبية بزر الإغلاق
    if (sidebarClose) {
        sidebarClose.addEventListener('click', function() {
            closeSidebar();
        });
    }
    
    // إغلاق القائمة الجانبية بالضغط على الأوفرلاي
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            closeSidebar();
        });
    }
    
    // إغلاق القائمة بالضغط على Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeSidebar();
        }
    });
    
    // إغلاق القائمة عند تغيير حجم الشاشة
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            closeSidebar();
        }
    });
    
    // تحديد الصفحة الحالية في القائمة
    highlightCurrentPage();
    
    // إضافة تأثير التمرير للهيدر
    handleHeaderScroll();
}

function openSidebar() {
    const mobileSidebar = document.getElementById('mobileSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    
    if (mobileSidebar) {
        mobileSidebar.classList.add('active');
    }
    if (sidebarOverlay) {
        sidebarOverlay.classList.add('active');
    }
    
    // منع التمرير في الخلفية
    document.body.style.overflow = 'hidden';
}

function closeSidebar() {
    const mobileSidebar = document.getElementById('mobileSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    
    if (mobileSidebar) {
        mobileSidebar.classList.remove('active');
    }
    if (sidebarOverlay) {
        sidebarOverlay.classList.remove('active');
    }
    
    // إعادة التمرير
    document.body.style.overflow = '';
}

function highlightCurrentPage() {
    const currentPath = window.location.pathname;
    const currentPage = currentPath.split('/').pop() || 'index.php';
    
    // تحديد الروابط في القائمة الرئيسية
    document.querySelectorAll('.nav-link, .sidebar-link, .bottom-nav-link').forEach(link => {
        const href = link.getAttribute('href');
        if (href && (href === currentPage || href.includes(currentPage))) {
            link.classList.add('active');
        }
    });
}

function handleHeaderScroll() {
    const header = document.querySelector('.main-header');
    if (!header) return;
    
    let lastScroll = 0;
    
    window.addEventListener('scroll', function() {
        const currentScroll = window.pageYOffset;
        
        if (currentScroll <= 0) {
            header.classList.remove('header-hidden');
            header.classList.remove('header-shadow');
            return;
        }
        
        if (currentScroll > lastScroll && currentScroll > 60) {
            // التمرير للأسفل
            header.classList.add('header-hidden');
        } else {
            // التمرير للأعلى
            header.classList.remove('header-hidden');
        }
        
        // إضافة ظل عند التمرير
        if (currentScroll > 10) {
            header.classList.add('header-shadow');
        } else {
            header.classList.remove('header-shadow');
        }
        
        lastScroll = currentScroll;
    });
}

// دالة لإنشاء الهيدر المتجاوب
function createResponsiveHeader(options) {
    const {
        userName = 'مستخدم',
        userRole = 'معلم',
        isAdmin = false,
        currentPage = ''
    } = options;
    
    const navLinks = [
        { href: 'index.php', icon: '🏠', text: 'الرئيسية', pages: ['index.php', ''] },
        { href: 'admin.php', icon: '⚙️', text: 'لوحة التحكم', pages: ['admin.php'] },
        { href: 'results.php', icon: '📊', text: 'النتائج', pages: ['results.php'] },
        { href: 'external_results.php', icon: '📥', text: 'نتائج خارجية', pages: ['external_results.php'] },
        { href: 'guide.php', icon: '📖', text: 'الدليل', pages: ['guide.php'] }
    ];
    
    if (isAdmin) {
        navLinks.splice(2, 0, { href: 'teachers.php', icon: '👥', text: 'المعلمين', pages: ['teachers.php'] });
        navLinks.push({ href: 'school_settings.php', icon: '🏫', text: 'إعدادات المدرسة', pages: ['school_settings.php'] });
    }
    
    return navLinks;
}
