<?php
/**
 * الهيدر المكتبي
 */
$currentPage = $currentPage ?? '';
$isAdmin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
$teacherName = $_SESSION['teacher_name'] ?? $_SESSION['full_name'] ?? 'المستخدم';

// Some logic to highlight dashboard active correctly
$isDashboard = (isset($_GET['tab']) && $_GET['tab'] === 'dashboard');
?>
<header class="header desktop-header">
    <h1><i class="fas fa-microchip"></i> نظام الاختبارات الذكي</h1>
    <div class="header-links">
        <a href="index.php" class="<?= ($currentPage === 'home' && !$isDashboard) ? 'active' : '' ?>"><i class="fas fa-home"></i> الرئيسية</a>
        <a href="index.php?tab=dashboard" class="<?= ($currentPage === 'home' && $isDashboard) ? 'active' : '' ?>"><i class="fas fa-user-shield"></i> لوحة التحكم</a>
        <a href="results.php" class="<?= ($currentPage === 'results') ? 'active' : '' ?>"><i class="fas fa-chart-bar"></i> النتائج</a>
        <a href="external_results.php" class="<?= ($currentPage === 'external') ? 'active' : '' ?>"><i class="fas fa-file-import"></i> نتائج خارجية</a>
        <a href="guide.php" class="<?= ($currentPage === 'guide') ? 'active' : '' ?>"><i class="fas fa-book-open"></i> الدليل</a>
        <?php if ($isAdmin): ?>
        <a href="teachers.php" class="<?= ($currentPage === 'teachers') ? 'active' : '' ?>"><i class="fas fa-users-cog"></i> المعلمين</a>
        <a href="school_settings.php" class="<?= ($currentPage === 'school') ? 'active' : '' ?>"><i class="fas fa-cogs"></i> الإعدادات</a>
        <?php endif; ?>
    </div>
    <div class="user-info">
        <span><i class="fas fa-user-circle"></i> <?= htmlspecialchars($teacherName) ?><?= $isAdmin ? ' <span class="badge">مدير</span>' : '' ?></span>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> خروج</a>
    </div>
</header>
