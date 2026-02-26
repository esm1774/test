<?php
/**
 * صفحة النتائج والتقارير
 * مع دعم التصحيح اليدوي للأسئلة المقالية
 */

session_start();
require_once 'config/Database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

$teacherId = $_SESSION['teacher_id'];
$teacher_name = $_SESSION['teacher_name'];
$isAdmin = $_SESSION['is_admin'] ?? false;
// للتوافق مع الكود القديم
$teacher_id = $teacherId;
$is_admin = $isAdmin;

$successMessage = '';
$errorMessage = '';

// معالجة الإجراءات (حذف / تعديل)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $db = Database::getInstance();
        $pdo = $db->getConnection();
        
        // حذف نتيجة واحدة
        if ($_POST['action'] === 'delete_result' && isset($_POST['session_id'])) {
            $sessionId = (int)$_POST['session_id'];
            
            // حذف الإجابات
            $stmt = $pdo->prepare("DELETE FROM answers WHERE session_id = ?");
            $stmt->execute([$sessionId]);
            
            // حذف أسئلة الجلسة
            $stmt = $pdo->prepare("DELETE FROM session_questions WHERE session_id = ?");
            $stmt->execute([$sessionId]);
            
            // حذف الجلسة
            $stmt = $pdo->prepare("DELETE FROM sessions WHERE id = ?");
            $stmt->execute([$sessionId]);
            
            $successMessage = "تم حذف النتيجة بنجاح";
        }
        
        // تعديل نتيجة
        if ($_POST['action'] === 'update_result' && isset($_POST['session_id'])) {
            $sessionId = (int)$_POST['session_id'];
            $studentName = trim($_POST['student_name']);
            $classId = (int)$_POST['class_id'];
            $totalPoints = (float)$_POST['total_points'];
            $maxPoints = (float)$_POST['max_points'];
            $percentage = $maxPoints > 0 ? ($totalPoints / $maxPoints) * 100 : 0;
            
            $stmt = $pdo->prepare("UPDATE sessions SET 
                                   student_name = ?,
                                   class_id = ?,
                                   total_points = ?,
                                   max_points = ?,
                                   percentage = ?
                                   WHERE id = ?");
            $stmt->execute([$studentName, $classId, $totalPoints, $maxPoints, $percentage, $sessionId]);
            
            $successMessage = "تم تحديث النتيجة بنجاح";
        }
        
        // حذف جميع نتائج اختبار
        if ($_POST['action'] === 'delete_all_exam_results' && isset($_POST['exam_id'])) {
            $examId = (int)$_POST['exam_id'];
            
            // جلب الجلسات
            $stmt = $pdo->prepare("SELECT id FROM sessions WHERE exam_id = ?");
            $stmt->execute([$examId]);
            $sessionIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (!empty($sessionIds)) {
                $placeholders = implode(',', array_fill(0, count($sessionIds), '?'));
                
                // حذف الإجابات
                $stmt = $pdo->prepare("DELETE FROM answers WHERE session_id IN ($placeholders)");
                $stmt->execute($sessionIds);
                
                // حذف أسئلة الجلسات
                $stmt = $pdo->prepare("DELETE FROM session_questions WHERE session_id IN ($placeholders)");
                $stmt->execute($sessionIds);
                
                // حذف الجلسات
                $stmt = $pdo->prepare("DELETE FROM sessions WHERE exam_id = ?");
                $stmt->execute([$examId]);
                
                $successMessage = "تم حذف جميع نتائج الاختبار بنجاح (" . count($sessionIds) . " نتيجة)";
            } else {
                $successMessage = "لا توجد نتائج لهذا الاختبار";
            }
        }
    } catch (Exception $e) {
        $errorMessage = "خطأ: " . $e->getMessage();
    }
}

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // فلترة حسب المادة والاختبار
    $filter_exam = isset($_GET['exam']) ? intval($_GET['exam']) : 0;
    $filter_class = isset($_GET['class']) ? intval($_GET['class']) : 0;
    $filter_status = $_GET['status'] ?? 'all';
    
    // جلب النتائج
    $sql = "
        SELECT s.*, 
               sub.name as subject_name,
               e.name as exam_name,
               e.total_score as exam_total_score,
               e.pass_score as exam_pass_score,
               c.name as class_name
        FROM sessions s
        JOIN subjects sub ON s.subject_id = sub.id
        JOIN exams e ON s.exam_id = e.id
        JOIN classes c ON s.class_id = c.id
        WHERE s.is_completed = 1
    ";
    
    $params = [];
    
    if (!$is_admin) {
        $sql .= " AND sub.teacher_id = ?";
        $params[] = $teacher_id;
    }
    
    if ($filter_exam > 0) {
        $sql .= " AND s.exam_id = ?";
        $params[] = $filter_exam;
    }
    
    if ($filter_class > 0) {
        $sql .= " AND s.class_id = ?";
        $params[] = $filter_class;
    }
    
    if ($filter_status === 'needs_grading') {
        $sql .= " AND s.is_fully_graded = 0";
    } elseif ($filter_status === 'graded') {
        $sql .= " AND s.is_fully_graded = 1";
    }
    
    $sql .= " ORDER BY s.start_time DESC LIMIT 200";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // جلب الاختبارات للفلترة
    if ($is_admin) {
        $stmt = $pdo->query("SELECT e.id, e.name, s.name as subject_name 
                             FROM exams e 
                             JOIN subjects s ON e.subject_id = s.id 
                             WHERE e.is_active = 1 
                             ORDER BY s.name, e.name");
    } else {
        $stmt = $pdo->prepare("SELECT e.id, e.name, s.name as subject_name 
                               FROM exams e 
                               JOIN subjects s ON e.subject_id = s.id 
                               WHERE s.teacher_id = ? AND e.is_active = 1 
                               ORDER BY s.name, e.name");
        $stmt->execute([$teacher_id]);
    }
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // جلب الفصول
    $stmt = $pdo->query("SELECT * FROM classes WHERE is_active = 1 ORDER BY name");
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // إحصائيات
    $statsQuery = "
        SELECT 
            COUNT(*) as total_sessions,
            AVG(percentage) as avg_percentage,
            MAX(percentage) as max_percentage,
            MIN(percentage) as min_percentage,
            SUM(CASE WHEN is_fully_graded = 0 THEN 1 ELSE 0 END) as needs_grading
        FROM sessions s
        JOIN subjects sub ON s.subject_id = sub.id
        WHERE s.is_completed = 1
    ";
    
    if (!$is_admin) {
        $statsQuery .= " AND sub.teacher_id = ?";
        $stmt = $pdo->prepare($statsQuery);
        $stmt->execute([$teacher_id]);
    } else {
        $stmt = $pdo->query($statsQuery);
    }
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    die("خطأ: " . $e->getMessage());
}

// أنواع الأسئلة
$questionTypes = [
    'multiple_choice' => 'اختيار من متعدد',
    'true_false' => 'صح وخطأ',
    'fill_blank' => 'أكمل الفراغ',
    'matching' => 'وصّل',
    'short_answer' => 'إجابة قصيرة',
    'essay' => 'إجابة مقالية'
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>النتائج والتقارير - نظام الاختبارات</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
        }
        
        body {
            margin: 0;
            padding: 0;
            background: #f0f2f5;
            min-height: 100vh;
        }
        
        .header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .header h1 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .header-links a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .header-links a:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .stat-card .icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .stat-card .value {
            font-size: 2rem;
            font-weight: bold;
            color: #1e3c72;
        }
        
        .stat-card .label {
            color: #666;
            margin-top: 5px;
        }
        
        .stat-card.warning {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            color: white;
        }
        
        .stat-card.warning .value,
        .stat-card.warning .label {
            color: white;
        }
        
        /* Filters */
        .filters {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .filters select {
            padding: 10px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            min-width: 180px;
        }
        
        .filters select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.85rem;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        /* Table */
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: right;
            border-bottom: 1px solid #e9ecef;
        }
        
        th {
            background: #f8f9fa;
            font-weight: bold;
            color: #333;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        /* Badges */
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        
        /* Progress Bar */
        .progress-mini {
            width: 100px;
            height: 8px;
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
            margin-right: 10px;
        }
        
        .progress-mini .fill {
            height: 100%;
            transition: width 0.3s;
        }
        
        .progress-mini .fill.success { background: #28a745; }
        .progress-mini .fill.warning { background: #ffc107; }
        .progress-mini .fill.danger { background: #dc3545; }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 20px;
            width: 100%;
            max-width: 900px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }
        
        .modal-header h2 {
            margin: 0;
            color: #1e3c72;
        }
        
        .close-btn {
            background: #dc3545;
            color: white;
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.2rem;
        }
        
        /* Student Info */
        .student-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .student-info .info-item {
            text-align: center;
        }
        
        .student-info .label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .student-info .value {
            font-weight: bold;
            font-size: 1.1rem;
            color: #333;
        }
        
        /* Answer Card */
        .answer-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            border: 2px solid #e9ecef;
        }
        
        .answer-card.correct {
            border-color: #28a745;
            background: rgba(40, 167, 69, 0.05);
        }
        
        .answer-card.wrong {
            border-color: #dc3545;
            background: rgba(220, 53, 69, 0.05);
        }
        
        .answer-card.needs-grading {
            border-color: #ffc107;
            background: rgba(255, 193, 7, 0.1);
        }
        
        .answer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .question-number {
            font-weight: bold;
            color: #1e3c72;
        }
        
        .question-text {
            font-size: 1.1rem;
            margin-bottom: 15px;
            line-height: 1.8;
        }
        
        .options-review {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 15px;
        }
        
        .option-review {
            padding: 10px 15px;
            border-radius: 8px;
            background: white;
            border: 1px solid #e9ecef;
        }
        
        .option-review.correct-answer {
            background: #d4edda;
            border-color: #28a745;
        }
        
        .option-review.student-answer {
            border: 2px solid #007bff;
        }
        
        .option-review.student-answer.wrong {
            background: #f8d7da;
            border-color: #dc3545;
        }
        
        .essay-answer {
            background: white;
            padding: 15px;
            border-radius: 10px;
            border: 1px solid #e9ecef;
            margin-bottom: 15px;
        }
        
        .essay-answer h4 {
            margin: 0 0 10px 0;
            color: #666;
        }
        
        .grading-form {
            background: #fff3cd;
            padding: 15px;
            border-radius: 10px;
            margin-top: 15px;
        }
        
        .grading-form h4 {
            margin: 0 0 15px 0;
            color: #856404;
        }
        
        .grading-form .form-row {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .grading-form input[type="number"] {
            width: 100px;
            padding: 8px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .grading-form textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 1rem;
        }
        
        /* Score Summary */
        .score-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            margin-top: 20px;
        }
        
        .score-summary .score {
            font-size: 2.5rem;
            font-weight: bold;
        }
        
        .score-summary .percentage {
            font-size: 1.5rem;
            opacity: 0.9;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state .icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .filters select {
                width: 100%;
            }
            
            th, td {
                padding: 8px 10px;
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
        <?php 
$currentPage = 'results'; // غيّر الاسم حسب الصفحة
include 'includes/responsive_header.php';
?>
    <div class="header">
        <h1>📊 النتائج والتقارير</h1>
        <div class="header-links">
            <a href="index.php">🏠 الرئيسية</a>
            <a href="admin.php">⚙️ لوحة التحكم</a>
            <?php if ($is_admin): ?>
            <a href="teachers.php">👥 المعلمين</a>
            <?php endif; ?>
            <a href="logout.php">🚪 خروج</a>
        </div>
    </div>
    
    <div class="container">
        <!-- رسائل النجاح والخطأ -->
        <?php if ($successMessage): ?>
        <div style="background: #d4edda; color: #155724; padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
            <span>✅ <?= htmlspecialchars($successMessage) ?></span>
            <button onclick="this.parentElement.remove()" style="background: none; border: none; cursor: pointer; font-size: 1.2rem;">×</button>
        </div>
        <?php endif; ?>
        
        <?php if ($errorMessage): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
            <span>❌ <?= htmlspecialchars($errorMessage) ?></span>
            <button onclick="this.parentElement.remove()" style="background: none; border: none; cursor: pointer; font-size: 1.2rem;">×</button>
        </div>
        <?php endif; ?>
        
        <!-- تحليل وتصدير احترافي -->
        <div class="filters" style="margin-bottom: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 25px; border-radius: 15px;">
            <div style="color: white; width: 100%; margin-bottom: 15px;">
                <h3 style="margin: 0 0 5px 0; font-size: 1.3rem;">📊 تقارير وتحليل النتائج</h3>
                <p style="margin: 0; opacity: 0.9; font-size: 0.9rem;">تقارير احترافية مع رسوم بيانية للطباعة والتصدير</p>
            </div>
            <select id="exportExamSelect" style="padding: 12px 20px; border-radius: 10px; border: none; font-size: 14px; min-width: 300px; background: white;">
                <option value="">-- اختر الاختبار للتحليل --</option>
                <?php foreach ($exams as $exp): ?>
                <option value="<?= $exp['id'] ?>"><?= htmlspecialchars($exp['subject_name'] . ' - ' . $exp['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button onclick="openProfessionalReport()" class="btn" style="background: white; color: #667eea; font-weight: 600; padding: 12px 25px;">
                📊 تقرير احترافي للطباعة
            </button>
            <button onclick="openAnalysis()" class="btn" style="background: rgba(255,255,255,0.2); color: white; padding: 12px 25px;">
                📈 عرض التحليل
            </button>
            <button onclick="exportExcel()" class="btn" style="background: rgba(255,255,255,0.2); color: white; padding: 12px 25px;">
                📥 تحميل Excel
            </button>
            <?php if ($is_admin): ?>
            <button onclick="confirmDeleteAllExam()" class="btn" style="background: #dc3545; color: white; padding: 12px 25px;">
                🗑️ حذف جميع نتائج الاختبار
            </button>
            <?php endif; ?>
        </div>
        
        <script>
        function openProfessionalReport() {
            const examId = document.getElementById('exportExamSelect').value;
            if (!examId) {
                alert('يرجى اختيار الاختبار أولاً');
                return;
            }
            window.open('report.php?exam_id=' + examId, '_blank');
        }
        
        function openAnalysis() {
            const examId = document.getElementById('exportExamSelect').value;
            if (!examId) {
                alert('يرجى اختيار الاختبار أولاً');
                return;
            }
            window.open('export_excel.php?exam_id=' + examId + '&type=view', '_blank');
        }
        
        function exportExcel() {
            const examId = document.getElementById('exportExamSelect').value;
            if (!examId) {
                alert('يرجى اختيار الاختبار أولاً');
                return;
            }
            window.location.href = 'report.php?exam_id=' + examId + '&type=excel';
        }
        </script>
        
        <!-- الإحصائيات -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">📝</div>
                <div class="value"><?php echo $stats['total_sessions'] ?? 0; ?></div>
                <div class="label">إجمالي الاختبارات</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">📈</div>
                <div class="value"><?php echo round($stats['avg_percentage'] ?? 0, 1); ?>%</div>
                <div class="label">متوسط الدرجات</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">🏆</div>
                <div class="value"><?php echo round($stats['max_percentage'] ?? 0, 1); ?>%</div>
                <div class="label">أعلى درجة</div>
            </div>
            
            <?php if (($stats['needs_grading'] ?? 0) > 0): ?>
            <div class="stat-card warning">
                <div class="icon">⏳</div>
                <div class="value"><?php echo $stats['needs_grading']; ?></div>
                <div class="label">بانتظار التصحيح</div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- الفلاتر -->
        <div class="filters">
            <select id="filterExam" onchange="applyFilters()">
                <option value="">جميع الاختبارات</option>
                <?php foreach ($exams as $exam): ?>
                <option value="<?php echo $exam['id']; ?>" <?php echo $filter_exam == $exam['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($exam['subject_name'] . ' - ' . $exam['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
            
            <select id="filterClass" onchange="applyFilters()">
                <option value="">جميع الفصول</option>
                <?php foreach ($classes as $class): ?>
                <option value="<?php echo $class['id']; ?>" <?php echo $filter_class == $class['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($class['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
            
            <select id="filterStatus" onchange="applyFilters()">
                <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>جميع الحالات</option>
                <option value="needs_grading" <?php echo $filter_status === 'needs_grading' ? 'selected' : ''; ?>>بانتظار التصحيح</option>
                <option value="graded" <?php echo $filter_status === 'graded' ? 'selected' : ''; ?>>مصحح</option>
            </select>
            
            <button class="btn btn-primary" onclick="exportCSV()">📥 تصدير CSV</button>
        </div>
        
        <!-- جدول النتائج -->
        <div class="table-container">
            <?php if (count($results) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>اسم الطالب</th>
                        <th>المادة</th>
                        <th>الاختبار</th>
                        <th>الفصل</th>
                        <th>الدرجة</th>
                        <th>النسبة</th>
                        <th>الحالة</th>
                        <th>التاريخ</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $i => $result): ?>
                    <?php
                        $percentage = floatval($result['percentage']);
                        $passScore = $result['exam_pass_score'] ?? 60;
                        $progressClass = $percentage >= $passScore ? 'success' : ($percentage >= 50 ? 'warning' : 'danger');
                    ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><strong><?php echo htmlspecialchars($result['student_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($result['subject_name']); ?></td>
                        <td><?php echo htmlspecialchars($result['exam_name']); ?></td>
                        <td><?php echo htmlspecialchars($result['class_name']); ?></td>
                        <td>
                            <?php echo round($result['total_points'], 1); ?> / <?php echo round($result['max_points'], 1); ?>
                        </td>
                        <td>
                            <div class="progress-mini">
                                <div class="fill <?php echo $progressClass; ?>" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                            <?php echo round($percentage, 1); ?>%
                        </td>
                        <td>
                            <?php if ($result['is_fully_graded']): ?>
                                <span class="badge badge-success">✓ مصحح</span>
                            <?php else: ?>
                                <span class="badge badge-warning">⏳ بانتظار التصحيح</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('Y/m/d H:i', strtotime($result['start_time'])); ?></td>
                        <td>
                            <button class="btn btn-primary btn-sm" onclick="viewDetails('<?php echo $result['session_id']; ?>')">
                                👁️ التفاصيل
                            </button>
                            <?php if (!$result['is_fully_graded']): ?>
                            <button class="btn btn-warning btn-sm" onclick="viewDetails('<?php echo $result['session_id']; ?>')">
                                ✏️ تصحيح
                            </button>
                            <?php endif; ?>
                            <?php if ($is_admin): ?>
                            <button class="btn btn-success btn-sm" onclick="openEditModal(<?= $result['id'] ?>, '<?= htmlspecialchars(addslashes($result['student_name'])) ?>', <?= $result['class_id'] ?>, <?= round($result['total_points'], 1) ?>, <?= round($result['max_points'], 1) ?>)">
                                ✏️ تعديل
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?= $result['id'] ?>, '<?= htmlspecialchars(addslashes($result['student_name'])) ?>')">
                                🗑️ حذف
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <div class="icon">📭</div>
                <h3>لا توجد نتائج</h3>
                <p>لم يتم العثور على نتائج اختبارات تطابق معايير البحث</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal تعديل النتيجة -->
    <div class="modal" id="editModal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>✏️ تعديل النتيجة</h2>
                <button class="close-btn" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_result">
                <input type="hidden" name="session_id" id="edit_session_id">
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: bold;">اسم الطالب:</label>
                    <input type="text" name="student_name" id="edit_student_name" required
                           style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 1rem;">
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: bold;">الفصل:</label>
                    <select name="class_id" id="edit_class_id" required
                            style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 1rem;">
                        <?php foreach ($classes as $class): ?>
                        <option value="<?= $class['id'] ?>"><?= htmlspecialchars($class['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: bold;">الدرجة المحققة:</label>
                        <input type="number" name="total_points" id="edit_total_points" required step="0.5" min="0"
                               style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 1rem;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 8px; font-weight: bold;">الدرجة الكلية:</label>
                        <input type="number" name="max_points" id="edit_max_points" required step="0.5" min="1"
                               style="width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 1rem;">
                    </div>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeEditModal()" class="btn" style="background: #6c757d; color: white;">إلغاء</button>
                    <button type="submit" class="btn btn-success">💾 حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal تأكيد الحذف -->
    <div class="modal" id="deleteModal">
        <div class="modal-content" style="max-width: 450px;">
            <div class="modal-header">
                <h2>🗑️ تأكيد الحذف</h2>
                <button class="close-btn" onclick="closeDeleteModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete_result">
                <input type="hidden" name="session_id" id="delete_session_id">
                
                <div style="text-align: center; padding: 20px;">
                    <div style="font-size: 4rem; margin-bottom: 15px;">⚠️</div>
                    <p style="font-size: 1.1rem; margin-bottom: 10px;">هل أنت متأكد من حذف نتيجة الطالب:</p>
                    <p style="font-size: 1.3rem; font-weight: bold; color: #dc3545;" id="delete_student_name_display"></p>
                    <p style="color: #666; font-size: 0.9rem;">هذا الإجراء لا يمكن التراجع عنه!</p>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: center;">
                    <button type="button" onclick="closeDeleteModal()" class="btn" style="background: #6c757d; color: white;">إلغاء</button>
                    <button type="submit" class="btn btn-danger">🗑️ نعم، احذف</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal حذف جميع نتائج الاختبار -->
    <div class="modal" id="deleteAllModal">
        <div class="modal-content" style="max-width: 450px;">
            <div class="modal-header">
                <h2>🗑️ حذف جميع نتائج الاختبار</h2>
                <button class="close-btn" onclick="closeDeleteAllModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete_all_exam_results">
                <input type="hidden" name="exam_id" id="delete_all_exam_id">
                
                <div style="text-align: center; padding: 20px;">
                    <div style="font-size: 4rem; margin-bottom: 15px;">🚨</div>
                    <p style="font-size: 1.1rem; margin-bottom: 10px; color: #dc3545; font-weight: bold;">تحذير خطير!</p>
                    <p style="margin-bottom: 10px;">سيتم حذف <strong>جميع نتائج الطلاب</strong> لهذا الاختبار!</p>
                    <p style="color: #666; font-size: 0.9rem;">هذا الإجراء لا يمكن التراجع عنه!</p>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: center;">
                    <button type="button" onclick="closeDeleteAllModal()" class="btn" style="background: #6c757d; color: white;">إلغاء</button>
                    <button type="submit" class="btn btn-danger">🗑️ نعم، احذف الكل</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal تفاصيل النتيجة -->
    <div class="modal" id="detailsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>📋 تفاصيل إجابات الطالب</h2>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <div id="modalBody">
                <div class="empty-state">
                    <div class="spinner" style="width:40px;height:40px;border:4px solid #e9ecef;border-top-color:#667eea;border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 20px;"></div>
                    <p>جاري التحميل...</p>
                </div>
            </div>
        </div>
    </div>
    
    <style>
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
    
    <script>
        // تطبيق الفلاتر
        function applyFilters() {
            const exam = document.getElementById('filterExam').value;
            const classId = document.getElementById('filterClass').value;
            const status = document.getElementById('filterStatus').value;
            
            let url = 'results.php?';
            if (exam) url += 'exam=' + exam + '&';
            if (classId) url += 'class=' + classId + '&';
            if (status) url += 'status=' + status + '&';
            
            window.location.href = url;
        }
        
        // عرض تفاصيل النتيجة
        async function viewDetails(sessionId) {
            document.getElementById('detailsModal').classList.add('active');
            document.getElementById('modalBody').innerHTML = `
                <div class="empty-state">
                    <div class="spinner" style="width:40px;height:40px;border:4px solid #e9ecef;border-top-color:#667eea;border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 20px;"></div>
                    <p>جاري التحميل...</p>
                </div>
            `;
            
            try {
                const response = await fetch('api/api.php?action=get_results&session_id=' + sessionId);
                const result = await response.json();
                
                console.log('API Response:', result); // للتشخيص
                
                if (result.success && result.data) {
                    renderDetails(result.data);
                } else {
                    document.getElementById('modalBody').innerHTML = `
                        <div class="empty-state">
                            <div class="icon">❌</div>
                            <p>${result.message || 'لم يتم العثور على بيانات'}</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error:', error);
                document.getElementById('modalBody').innerHTML = `
                    <div class="empty-state">
                        <div class="icon">❌</div>
                        <p>حدث خطأ في جلب البيانات: ${error.message}</p>
                    </div>
                `;
            }
        }
        
        // عرض التفاصيل
        function renderDetails(data) {
            console.log('Render data:', data); // للتشخيص
            
            const session = data.session;
            const answers = data.answers || [];
            
            if (!session) {
                document.getElementById('modalBody').innerHTML = `
                    <div class="empty-state">
                        <div class="icon">❌</div>
                        <p>لم يتم العثور على بيانات الجلسة</p>
                    </div>
                `;
                return;
            }
            
            let html = `
                <div class="student-info">
                    <div class="info-item">
                        <div class="label">اسم الطالب</div>
                        <div class="value">${session.student_name}</div>
                    </div>
                    <div class="info-item">
                        <div class="label">المادة</div>
                        <div class="value">${session.subject_name}</div>
                    </div>
                    <div class="info-item">
                        <div class="label">الاختبار</div>
                        <div class="value">${session.exam_name}</div>
                    </div>
                    <div class="info-item">
                        <div class="label">الفصل</div>
                        <div class="value">${session.class_name}</div>
                    </div>
                    <div class="info-item">
                        <div class="label">التاريخ</div>
                        <div class="value">${new Date(session.start_time).toLocaleString('ar')}</div>
                    </div>
                </div>
            `;
            
            // عرض الإجابات
            answers.forEach((answer, index) => {
                let cardClass = '';
                if (!answer.is_graded) {
                    cardClass = 'needs-grading';
                } else if (answer.is_correct) {
                    cardClass = 'correct';
                } else {
                    cardClass = 'wrong';
                }
                
                html += `
                    <div class="answer-card ${cardClass}">
                        <div class="answer-header">
                            <span class="question-number">السؤال ${index + 1}</span>
                            <div>
                                <span class="badge badge-info">${getQuestionTypeName(answer.question_type)}</span>
                                ${answer.is_graded ? 
                                    (answer.is_correct ? 
                                        '<span class="badge badge-success">✓ صحيحة</span>' : 
                                        '<span class="badge badge-danger">✗ خاطئة</span>') : 
                                    '<span class="badge badge-warning">⏳ بانتظار التصحيح</span>'}
                                <span class="badge badge-info">${answer.points_earned} / ${answer.max_points}</span>
                            </div>
                        </div>
                        
                        <div class="question-text">${answer.question_text}</div>
                `;
                
                // عرض الإجابة حسب نوع السؤال
                switch (answer.question_type) {
                    case 'multiple_choice':
                    case 'true_false':
                        html += renderMultipleChoiceAnswer(answer);
                        break;
                    case 'fill_blank':
                        html += renderFillBlankAnswer(answer);
                        break;
                    case 'matching':
                        html += renderMatchingAnswer(answer);
                        break;
                    case 'short_answer':
                    case 'essay':
                        html += renderEssayAnswer(answer);
                        break;
                }
                
                html += '</div>';
            });
            
            // ملخص الدرجة
            html += `
                <div class="score-summary">
                    <div class="score">${parseFloat(session.total_points).toFixed(1)} / ${parseFloat(session.max_points).toFixed(1)}</div>
                    <div class="percentage">${parseFloat(session.percentage).toFixed(1)}%</div>
                </div>
            `;
            
            document.getElementById('modalBody').innerHTML = html;
        }
        
        // أسماء أنواع الأسئلة
        function getQuestionTypeName(type) {
            const types = {
                'multiple_choice': 'اختيار من متعدد',
                'true_false': 'صح وخطأ',
                'fill_blank': 'أكمل الفراغ',
                'matching': 'وصّل',
                'short_answer': 'إجابة قصيرة',
                'essay': 'إجابة مقالية'
            };
            return types[type] || type;
        }
        
        // عرض إجابة الاختيار من متعدد
        function renderMultipleChoiceAnswer(answer) {
            const options = [];
            const arabicLetters = ['أ', 'ب', 'ج', 'د', 'هـ', 'و'];
            
            if (answer.option_a) options.push({ key: 'A', text: answer.option_a });
            if (answer.option_b) options.push({ key: 'B', text: answer.option_b });
            if (answer.option_c) options.push({ key: 'C', text: answer.option_c });
            if (answer.option_d) options.push({ key: 'D', text: answer.option_d });
            if (answer.option_e) options.push({ key: 'E', text: answer.option_e });
            if (answer.option_f) options.push({ key: 'F', text: answer.option_f });
            
            // تحويل للأحرف الكبيرة للمقارنة
            const correctAnswer = (answer.correct_answer || '').toString().toUpperCase().trim();
            const studentAnswer = (answer.student_answer || '').toString().toUpperCase().trim();
            
            console.log('Correct Answer:', correctAnswer, 'Student Answer:', studentAnswer); // للتشخيص
            
            let html = '<div class="options-review">';
            
            options.forEach((opt, i) => {
                let classes = 'option-review';
                let label = '';
                
                const optKey = opt.key.toUpperCase();
                
                if (optKey === correctAnswer) {
                    classes += ' correct-answer';
                    label = ' ✓ الإجابة الصحيحة';
                }
                
                if (optKey === studentAnswer) {
                    classes += ' student-answer';
                    if (optKey !== correctAnswer) {
                        classes += ' wrong';
                    }
                    label += ' 👤 إجابتك';
                }
                
                html += `<div class="${classes}">${arabicLetters[i]}) ${opt.text} ${label}</div>`;
            });
            
            html += '</div>';
            return html;
        }
        
        // عرض إجابة أكمل الفراغ
        function renderFillBlankAnswer(answer) {
            let html = '';
            
            // محاولة تحليل البيانات من JSON
            let fillData = null;
            let studentAnswers = {};
            
            try {
                // تحليل بيانات السؤال من correct_answer_text
                if (answer.correct_answer_text) {
                    fillData = JSON.parse(answer.correct_answer_text);
                }
            } catch(e) {
                // ليس JSON، استخدم كنص عادي
            }
            
            try {
                // تحليل إجابات الطالب
                if (answer.answer_text) {
                    studentAnswers = JSON.parse(answer.answer_text);
                }
            } catch(e) {
                // ليس JSON، إجابة نصية عادية
                studentAnswers = answer.answer_text;
            }
            
            // إذا كانت البيانات بتنسيق JSON المتقدم (كلمات وفقرات)
            if (fillData && fillData.paragraphs && Array.isArray(fillData.paragraphs)) {
                // عرض الكلمات المتاحة
                if (fillData.words && Array.isArray(fillData.words)) {
                    html += `
                        <div style="background: #e7f1ff; padding: 10px; border-radius: 8px; margin-bottom: 15px;">
                            <strong>الكلمات المتاحة:</strong>
                            <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px;">
                                ${fillData.words.map(word => `<span style="background: #007bff; color: white; padding: 5px 12px; border-radius: 15px;">${word}</span>`).join('')}
                            </div>
                        </div>
                    `;
                }
                
                // عرض كل فقرة مع إجابة الطالب والإجابة الصحيحة
                html += '<div class="options-review">';
                
                fillData.paragraphs.forEach((para, index) => {
                    const studentAns = (typeof studentAnswers === 'object' && studentAnswers[index]) ? studentAnswers[index] : '';
                    const correctAns = para.answer || '';
                    const isCorrect = studentAns.trim().toLowerCase() === correctAns.trim().toLowerCase();
                    
                    // استبدال الفراغ في النص بإجابة الطالب والإجابة الصحيحة
                    let displayText = para.text.replace(/_+/g, `<span style="padding: 3px 10px; border-radius: 5px; ${isCorrect ? 'background: #d4edda; color: #155724;' : 'background: #f8d7da; color: #721c24;'}">${studentAns || '(فارغ)'}</span>`);
                    
                    html += `
                        <div class="option-review ${isCorrect ? 'correct-answer' : 'student-answer wrong'}">
                            <div style="margin-bottom: 8px;">
                                <strong>الفقرة ${index + 1}:</strong> ${displayText}
                            </div>
                            <div style="font-size: 0.9rem;">
                                <span style="color: ${isCorrect ? 'green' : 'red'};">
                                    إجابة الطالب: <strong>${studentAns || 'لم يُجب'}</strong>
                                </span>
                                ${!isCorrect ? `<span style="color: green; margin-right: 15px;">الإجابة الصحيحة: <strong>${correctAns}</strong></span>` : ' ✓'}
                            </div>
                        </div>
                    `;
                });
                
                html += '</div>';
            } else {
                // تنسيق بسيط (نص عادي)
                html = `
                    <div class="essay-answer">
                        <h4>إجابة الطالب:</h4>
                        <p>${typeof studentAnswers === 'string' ? studentAnswers : JSON.stringify(studentAnswers)}</p>
                    </div>
                    <div class="essay-answer" style="background: #d4edda;">
                        <h4>الإجابة الصحيحة:</h4>
                        <p>${answer.correct_answer || answer.correct_answer_text || 'غير محدد'}</p>
                    </div>
                `;
            }
            
            return html;
        }
        
        // عرض إجابة المطابقة
        function renderMatchingAnswer(answer) {
            let pairs = [];
            let studentMatches = {};
            
            try {
                // محاولة تحليل الأزواج من matching_pairs
                if (answer.matching_pairs) {
                    pairs = JSON.parse(answer.matching_pairs);
                }
            } catch(e) {
                console.log('Error parsing matching_pairs:', e);
            }
            
            try {
                // محاولة تحليل إجابات الطالب
                if (answer.matching_answers) {
                    studentMatches = JSON.parse(answer.matching_answers);
                } else if (answer.answer_text) {
                    studentMatches = JSON.parse(answer.answer_text);
                }
            } catch(e) {
                console.log('Error parsing student matches:', e);
            }
            
            // إذا لم نجد أزواج، حاول الحصول عليها من correct_answer_text
            if (pairs.length === 0 && answer.correct_answer_text) {
                try {
                    pairs = JSON.parse(answer.correct_answer_text);
                } catch(e) {}
            }
            
            if (pairs.length === 0) {
                return `
                    <div class="essay-answer">
                        <h4>لا توجد بيانات للعرض</h4>
                    </div>
                `;
            }
            
            let html = '<div style="overflow-x: auto;"><table style="width: 100%; border-collapse: collapse; margin: 10px 0;">';
            html += `
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding: 10px; border: 1px solid #dee2e6;">العنصر</th>
                        <th style="padding: 10px; border: 1px solid #dee2e6;">إجابة الطالب</th>
                        <th style="padding: 10px; border: 1px solid #dee2e6;">الإجابة الصحيحة</th>
                        <th style="padding: 10px; border: 1px solid #dee2e6;">النتيجة</th>
                    </tr>
                </thead>
                <tbody>
            `;
            
            pairs.forEach((pair, i) => {
                const studentAnswer = studentMatches[i] || studentMatches[pair.left] || 'لم يُجب';
                const correctAnswer = pair.right || pair.match || '';
                const isCorrect = studentAnswer.trim().toLowerCase() === correctAnswer.trim().toLowerCase();
                
                html += `
                    <tr style="background: ${isCorrect ? 'rgba(40, 167, 69, 0.1)' : 'rgba(220, 53, 69, 0.1)'};">
                        <td style="padding: 10px; border: 1px solid #dee2e6; font-weight: bold;">${pair.left || pair.item || ''}</td>
                        <td style="padding: 10px; border: 1px solid #dee2e6; color: ${isCorrect ? 'green' : 'red'};">${studentAnswer}</td>
                        <td style="padding: 10px; border: 1px solid #dee2e6; color: green;">${correctAnswer}</td>
                        <td style="padding: 10px; border: 1px solid #dee2e6; text-align: center;">
                            ${isCorrect ? '<span style="color: green; font-size: 1.2rem;">✓</span>' : '<span style="color: red; font-size: 1.2rem;">✗</span>'}
                        </td>
                    </tr>
                `;
            });
            
            html += '</tbody></table></div>';
            return html;
        }
        
        // عرض الإجابة المقالية
        function renderEssayAnswer(answer) {
            let html = `
                <div class="essay-answer">
                    <h4>إجابة الطالب:</h4>
                    <p>${answer.answer_text || 'لم يتم الإجابة'}</p>
                </div>
            `;
            
            if (answer.correct_answer_text) {
                html += `
                    <div class="essay-answer" style="background: #e7f1ff;">
                        <h4>الإجابة النموذجية:</h4>
                        <p>${answer.correct_answer_text}</p>
                    </div>
                `;
            }
            
            // نموذج التصحيح إذا لم يتم التصحيح
            if (!answer.is_graded) {
                html += `
                    <div class="grading-form">
                        <h4>✏️ تصحيح الإجابة</h4>
                        <div class="form-row">
                            <label>الدرجة:</label>
                            <input type="number" id="grade_${answer.id}" value="0" min="0" max="${answer.max_points}" step="0.5">
                            <span>من ${answer.max_points}</span>
                            <button class="btn btn-success btn-sm" onclick="submitGrade(${answer.id}, ${answer.max_points})">
                                💾 حفظ الدرجة
                            </button>
                        </div>
                        <textarea id="comment_${answer.id}" placeholder="تعليق المعلم (اختياري)"></textarea>
                    </div>
                `;
            } else if (answer.teacher_comment) {
                html += `
                    <div class="essay-answer" style="background: #fff3cd;">
                        <h4>تعليق المعلم:</h4>
                        <p>${answer.teacher_comment}</p>
                    </div>
                `;
            }
            
            return html;
        }
        
        // إرسال التصحيح
        async function submitGrade(answerId, maxPoints) {
            const points = parseFloat(document.getElementById('grade_' + answerId).value) || 0;
            const comment = document.getElementById('comment_' + answerId).value;
            
            if (points > maxPoints) {
                alert('الدرجة لا يمكن أن تتجاوز ' + maxPoints);
                return;
            }
            
            try {
                const response = await fetch('api/api.php?action=grade_answer', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        answer_id: answerId,
                        points_earned: points,
                        comment: comment
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('تم حفظ التصحيح بنجاح');
                    location.reload();
                } else {
                    alert('خطأ: ' + data.message);
                }
            } catch (error) {
                alert('حدث خطأ في حفظ التصحيح');
            }
        }
        
        // إغلاق Modal
        function closeModal() {
            document.getElementById('detailsModal').classList.remove('active');
        }
        
        // إغلاق Modal عند النقر خارجها
        document.getElementById('detailsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        // فتح نافذة التعديل
        function openEditModal(sessionId, studentName, classId, totalPoints, maxPoints) {
            document.getElementById('edit_session_id').value = sessionId;
            document.getElementById('edit_student_name').value = studentName;
            document.getElementById('edit_class_id').value = classId;
            document.getElementById('edit_total_points').value = totalPoints;
            document.getElementById('edit_max_points').value = maxPoints;
            document.getElementById('editModal').classList.add('active');
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }
        
        // تأكيد الحذف
        function confirmDelete(sessionId, studentName) {
            document.getElementById('delete_session_id').value = sessionId;
            document.getElementById('delete_student_name_display').textContent = studentName;
            document.getElementById('deleteModal').classList.add('active');
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
        }
        
        // حذف جميع نتائج الاختبار
        function confirmDeleteAllExam() {
            const examId = document.getElementById('exportExamSelect').value;
            if (!examId) {
                alert('يرجى اختيار الاختبار أولاً');
                return;
            }
            document.getElementById('delete_all_exam_id').value = examId;
            document.getElementById('deleteAllModal').classList.add('active');
        }
        
        function closeDeleteAllModal() {
            document.getElementById('deleteAllModal').classList.remove('active');
        }
        
        // إغلاق النوافذ عند النقر خارجها
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
        
        // إغلاق النوافذ بـ Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.active').forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });
        
        // تصدير CSV
        function exportCSV() {
            const table = document.querySelector('table');
            if (!table) {
                alert('لا توجد بيانات للتصدير');
                return;
            }
            
            let csv = '\ufeff'; // BOM for Arabic
            const rows = table.querySelectorAll('tr');
            
            rows.forEach(row => {
                const cols = row.querySelectorAll('td, th');
                const rowData = [];
                
                cols.forEach((col, index) => {
                    // تجاهل عمود الإجراءات
                    if (index < cols.length - 1) {
                        let text = col.innerText.replace(/"/g, '""');
                        rowData.push('"' + text + '"');
                    }
                });
                
                csv += rowData.join(',') + '\n';
            });
            
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'results_' + new Date().toISOString().split('T')[0] + '.csv';
            link.click();
        }
    </script>
</body>
</html>
