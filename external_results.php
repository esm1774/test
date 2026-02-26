<?php
session_start();
require_once 'config/Database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

$teacher_id = $_SESSION['teacher_id'];
$is_admin = $_SESSION['is_admin'] ?? false;

try {
    $db = Database::getInstance()->getConnection();
} catch (Exception $e) {
    die("خطأ في الاتصال بقاعدة البيانات");
}

$message = '';
$error = '';

// معالجة إضافة اختبار خارجي جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'add_exam') {
        $exam_name = trim($_POST['exam_name'] ?? '');
        $subject_name = trim($_POST['subject_name'] ?? '');
        $total_score = floatval($_POST['total_score'] ?? 100);
        $exam_date = $_POST['exam_date'] ?? date('Y-m-d');
        
        // بيانات المدرسة
        $school_name = trim($_POST['school_name'] ?? '');
        $ministry_name = trim($_POST['ministry_name'] ?? 'وزارة التعليم');
        $education_dept = trim($_POST['education_dept'] ?? '');
        $principal_name = trim($_POST['principal_name'] ?? '');
        $principal_title = trim($_POST['principal_title'] ?? 'مدير المدرسة');
        $teacher_name = trim($_POST['teacher_name'] ?? '');
        $stage = trim($_POST['stage'] ?? '');
        $grade = trim($_POST['grade'] ?? '');
        $class_name = trim($_POST['class_name'] ?? '');
        $academic_year = trim($_POST['academic_year'] ?? '');
        $semester = trim($_POST['semester'] ?? '');
        
        if (!empty($exam_name)) {
            try {
                $stmt = $db->prepare("
                    INSERT INTO external_exams (
                        teacher_id, exam_name, subject_name, total_score, exam_date,
                        school_name, ministry_name, education_dept, principal_name, principal_title,
                        teacher_name, stage, grade, class_name, academic_year, semester
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $teacher_id, $exam_name, $subject_name, $total_score, $exam_date,
                    $school_name, $ministry_name, $education_dept, $principal_name, $principal_title,
                    $teacher_name, $stage, $grade, $class_name, $academic_year, $semester
                ]);
                $message = "تم إضافة الاختبار بنجاح";
            } catch (PDOException $e) {
                $error = "خطأ: " . $e->getMessage();
            }
        } else {
            $error = "يرجى إدخال اسم الاختبار";
        }
    }
    
    // إضافة نتيجة يدوية
    if ($_POST['action'] === 'add_result') {
        $external_exam_id = intval($_POST['external_exam_id'] ?? 0);
        $student_name = trim($_POST['student_name'] ?? '');
        $class_name = trim($_POST['class_name'] ?? '');
        $score = floatval($_POST['score'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');
        
        if ($external_exam_id > 0 && !empty($student_name)) {
            try {
                $stmt = $db->prepare("INSERT INTO external_results (external_exam_id, student_name, class_name, score, notes) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$external_exam_id, $student_name, $class_name, $score, $notes]);
                $message = "تم إضافة النتيجة بنجاح";
            } catch (PDOException $e) {
                $error = "خطأ: " . $e->getMessage();
            }
        }
    }
    
    // استيراد من CSV
    if ($_POST['action'] === 'import_csv' && isset($_FILES['csv_file'])) {
        $external_exam_id = intval($_POST['external_exam_id'] ?? 0);
        $file = $_FILES['csv_file'];
        
        if ($file['error'] === UPLOAD_ERR_OK && $external_exam_id > 0) {
            $content = file_get_contents($file['tmp_name']);
            $content = mb_convert_encoding($content, 'UTF-8', 'auto');
            $lines = explode("\n", $content);
            
            $imported = 0;
            $stmt = $db->prepare("INSERT INTO external_results (external_exam_id, student_name, class_name, score, notes) VALUES (?, ?, ?, ?, ?)");
            
            foreach ($lines as $index => $line) {
                if ($index === 0) continue; // تخطي الهيدر
                
                $line = trim($line);
                if (empty($line)) continue;
                
                $data = str_getcsv($line);
                if (count($data) >= 3) {
                    $student_name = trim($data[0] ?? '');
                    $class_name = trim($data[1] ?? '');
                    $score = floatval($data[2] ?? 0);
                    $notes = trim($data[3] ?? '');
                    
                    if (!empty($student_name)) {
                        $stmt->execute([$external_exam_id, $student_name, $class_name, $score, $notes]);
                        $imported++;
                    }
                }
            }
            
            $message = "تم استيراد $imported نتيجة بنجاح";
        } else {
            $error = "خطأ في رفع الملف";
        }
    }
    
    // حذف اختبار
    if ($_POST['action'] === 'delete_exam') {
        $exam_id = intval($_POST['exam_id'] ?? 0);
        if ($exam_id > 0) {
            try {
                $stmt = $db->prepare("DELETE FROM external_exams WHERE id = ? AND teacher_id = ?");
                $stmt->execute([$exam_id, $teacher_id]);
                $message = "تم حذف الاختبار بنجاح";
            } catch (PDOException $e) {
                $error = "خطأ في الحذف";
            }
        }
    }
    
    // حذف نتيجة
    if ($_POST['action'] === 'delete_result') {
        $result_id = intval($_POST['result_id'] ?? 0);
        if ($result_id > 0) {
            try {
                $stmt = $db->prepare("DELETE FROM external_results WHERE id = ?");
                $stmt->execute([$result_id]);
                $message = "تم حذف النتيجة بنجاح";
            } catch (PDOException $e) {
                $error = "خطأ في الحذف";
            }
        }
    }
}

// جلب الاختبارات الخارجية
$query = "SELECT * FROM external_exams WHERE teacher_id = ? ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$teacher_id]);
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب تفاصيل اختبار محدد
$selected_exam = null;
$results = [];
if (isset($_GET['exam_id'])) {
    $exam_id = intval($_GET['exam_id']);
    $stmt = $db->prepare("SELECT * FROM external_exams WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$exam_id, $teacher_id]);
    $selected_exam = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($selected_exam) {
        $stmt = $db->prepare("SELECT * FROM external_results WHERE external_exam_id = ? ORDER BY class_name, student_name");
        $stmt->execute([$exam_id]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>النتائج الخارجية - نظام الاختبارات</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 1.8em;
        }
        
        .header-links a {
            color: #667eea;
            text-decoration: none;
            margin-right: 20px;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .header-links a:hover {
            color: #764ba2;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .grid {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 20px;
        }
        
        @media (max-width: 1024px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .card-title {
            color: #2c3e50;
            font-size: 1.3em;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #34495e;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-family: inherit;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-success {
            background: #27ae60;
            color: white;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-info {
            background: #3498db;
            color: white;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 0.9em;
        }
        
        .btn-block {
            width: 100%;
        }
        
        .exam-list {
            list-style: none;
        }
        
        .exam-item {
            padding: 15px;
            border: 2px solid #eee;
            border-radius: 10px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .exam-item:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .exam-item.active {
            border-color: #667eea;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        }
        
        .exam-item h4 {
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .exam-item .meta {
            font-size: 0.9em;
            color: #7f8c8d;
        }
        
        .exam-item .meta span {
            margin-left: 15px;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: right;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }
        
        tr:hover {
            background: #f8f9ff;
        }
        
        .grade-excellent { color: #27ae60; font-weight: bold; }
        .grade-very-good { color: #2980b9; font-weight: bold; }
        .grade-good { color: #f39c12; font-weight: bold; }
        .grade-pass { color: #e67e22; font-weight: bold; }
        .grade-fail { color: #e74c3c; font-weight: bold; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }
        
        .stat-card.excellent { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); }
        .stat-card.very-good { background: linear-gradient(135deg, #2980b9 0%, #3498db 100%); }
        .stat-card.good { background: linear-gradient(135deg, #f39c12 0%, #f1c40f 100%); }
        .stat-card.pass { background: linear-gradient(135deg, #e67e22 0%, #d35400 100%); }
        .stat-card.fail { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); }
        
        .stat-card .number {
            font-size: 2em;
            font-weight: bold;
        }
        
        .stat-card .label {
            font-size: 0.9em;
            opacity: 0.9;
        }
        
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
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 700px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5em;
            cursor: pointer;
            color: #999;
        }
        
        .section-title {
            color: #667eea;
            font-size: 1.1em;
            margin: 20px 0 10px;
            padding-bottom: 5px;
            border-bottom: 2px solid #eee;
        }
        
        .actions {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
        }
        
        .empty-state i {
            font-size: 3em;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
        <?php
        // الهيدر المتجاوب الجديد (يظهر على الموبايل والتابلت فقط)
    $currentPage = 'external_results';
    include 'includes/responsive_header.php';
    ?>
    <div class="container">
        <div class="header">
            <h1>📥 النتائج الخارجية</h1>
            <div class="header-links">
                <a href="admin.php">🎛️ لوحة التحكم</a>
                <a href="results.php">📊 نتائج الاختبارات</a>
                <a href="index.php">🏠 الرئيسية</a>
            </div>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="grid">
            <!-- القائمة الجانبية -->
            <div>
                <div class="card">
                    <h3 class="card-title">➕ إضافة اختبار خارجي</h3>
                    <button class="btn btn-primary btn-block" onclick="openAddExamModal()">
                        إضافة اختبار جديد
                    </button>
                </div>
                
                <div class="card" style="margin-top: 20px;">
                    <h3 class="card-title">📋 الاختبارات الخارجية</h3>
                    
                    <?php if (empty($exams)): ?>
                        <div class="empty-state">
                            <p>لا توجد اختبارات خارجية</p>
                            <p>اضغط على "إضافة اختبار جديد" للبدء</p>
                        </div>
                    <?php else: ?>
                        <ul class="exam-list">
                            <?php foreach ($exams as $exam): ?>
                                <?php
                                // حساب عدد النتائج
                                $stmt = $db->prepare("SELECT COUNT(*) FROM external_results WHERE external_exam_id = ?");
                                $stmt->execute([$exam['id']]);
                                $count = $stmt->fetchColumn();
                                ?>
                                <li class="exam-item <?php echo ($selected_exam && $selected_exam['id'] == $exam['id']) ? 'active' : ''; ?>"
                                    onclick="window.location='?exam_id=<?php echo $exam['id']; ?>'">
                                    <h4><?php echo htmlspecialchars($exam['exam_name']); ?></h4>
                                    <div class="meta">
                                        <span>📚 <?php echo htmlspecialchars($exam['subject_name'] ?: 'غير محدد'); ?></span>
                                        <span>👥 <?php echo $count; ?> طالب</span>
                                        <span>📊 <?php echo $exam['total_score']; ?> درجة</span>
                                    </div>
                                    <?php if ($exam['school_name']): ?>
                                        <div class="meta" style="margin-top: 5px;">
                                            <span>🏫 <?php echo htmlspecialchars($exam['school_name']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- المحتوى الرئيسي -->
            <div>
                <?php if ($selected_exam): ?>
                    <div class="card">
                        <h3 class="card-title">
                            <?php echo htmlspecialchars($selected_exam['exam_name']); ?>
                            <?php if ($selected_exam['school_name']): ?>
                                - <?php echo htmlspecialchars($selected_exam['school_name']); ?>
                            <?php endif; ?>
                        </h3>
                        
                        <div class="actions">
                            <button class="btn btn-primary" onclick="openAddResultModal()">➕ إضافة نتيجة</button>
                            <button class="btn btn-success" onclick="openImportModal()">📥 استيراد CSV</button>
                            <a href="report.php?external_id=<?php echo $selected_exam['id']; ?>" class="btn btn-info" target="_blank">📊 تقرير احترافي</a>
                            <a href="report.php?external_id=<?php echo $selected_exam['id']; ?>&type=excel" class="btn btn-success">📥 تحميل Excel</a>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من الحذف؟')">
                                <input type="hidden" name="action" value="delete_exam">
                                <input type="hidden" name="exam_id" value="<?php echo $selected_exam['id']; ?>">
                                <button type="submit" class="btn btn-danger">🗑️ حذف الاختبار</button>
                            </form>
                        </div>
                        
                        <?php if (!empty($results)): ?>
                            <?php
                            // حساب الإحصائيات
                            $total = count($results);
                            $total_score = $selected_exam['total_score'];
                            $grades = ['excellent' => 0, 'very_good' => 0, 'good' => 0, 'pass' => 0, 'fail' => 0];
                            $sum = 0;
                            
                            foreach ($results as $r) {
                                $percentage = ($r['score'] / $total_score) * 100;
                                $sum += $percentage;
                                
                                if ($percentage >= 90) $grades['excellent']++;
                                elseif ($percentage >= 80) $grades['very_good']++;
                                elseif ($percentage >= 70) $grades['good']++;
                                elseif ($percentage >= 60) $grades['pass']++;
                                else $grades['fail']++;
                            }
                            
                            $avg = $total > 0 ? round($sum / $total, 1) : 0;
                            ?>
                            
                            <div class="stats-grid">
                                <div class="stat-card">
                                    <div class="number"><?php echo $total; ?></div>
                                    <div class="label">إجمالي الطلاب</div>
                                </div>
                                <div class="stat-card excellent">
                                    <div class="number"><?php echo $grades['excellent']; ?></div>
                                    <div class="label">ممتاز</div>
                                </div>
                                <div class="stat-card very-good">
                                    <div class="number"><?php echo $grades['very_good']; ?></div>
                                    <div class="label">جيد جداً</div>
                                </div>
                                <div class="stat-card good">
                                    <div class="number"><?php echo $grades['good']; ?></div>
                                    <div class="label">جيد</div>
                                </div>
                                <div class="stat-card pass">
                                    <div class="number"><?php echo $grades['pass']; ?></div>
                                    <div class="label">مقبول</div>
                                </div>
                                <div class="stat-card fail">
                                    <div class="number"><?php echo $grades['fail']; ?></div>
                                    <div class="label">ضعيف</div>
                                </div>
                            </div>
                            
                            <div class="table-container">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>اسم الطالب</th>
                                            <th>الفصل</th>
                                            <th>الدرجة</th>
                                            <th>النسبة</th>
                                            <th>التقدير</th>
                                            <th>ملاحظات</th>
                                            <th>إجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($results as $index => $result): ?>
                                            <?php
                                            $percentage = ($result['score'] / $total_score) * 100;
                                            if ($percentage >= 90) { $grade = 'ممتاز'; $gradeClass = 'grade-excellent'; }
                                            elseif ($percentage >= 80) { $grade = 'جيد جداً'; $gradeClass = 'grade-very-good'; }
                                            elseif ($percentage >= 70) { $grade = 'جيد'; $gradeClass = 'grade-good'; }
                                            elseif ($percentage >= 60) { $grade = 'مقبول'; $gradeClass = 'grade-pass'; }
                                            else { $grade = 'ضعيف'; $gradeClass = 'grade-fail'; }
                                            ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($result['student_name']); ?></td>
                                                <td><?php echo htmlspecialchars($result['class_name']); ?></td>
                                                <td><?php echo $result['score']; ?>/<?php echo $total_score; ?></td>
                                                <td><?php echo round($percentage, 1); ?>%</td>
                                                <td class="<?php echo $gradeClass; ?>"><?php echo $grade; ?></td>
                                                <td><?php echo htmlspecialchars($result['notes'] ?? ''); ?></td>
                                                <td>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('حذف هذه النتيجة؟')">
                                                        <input type="hidden" name="action" value="delete_result">
                                                        <input type="hidden" name="result_id" value="<?php echo $result['id']; ?>">
                                                        <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <p>لا توجد نتائج لهذا الاختبار</p>
                                <p>اضغط على "إضافة نتيجة" أو "استيراد CSV" للبدء</p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="empty-state">
                            <h2>📥 نظام النتائج الخارجية</h2>
                            <p>يمكنك من هنا استيراد نتائج اختبارات من مصادر خارجية وتحليلها</p>
                            <p>اختر اختباراً من القائمة أو أضف اختباراً جديداً</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal إضافة اختبار -->
    <div class="modal" id="addExamModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>➕ إضافة اختبار خارجي جديد</h3>
                <button class="modal-close" onclick="closeModal('addExamModal')">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="add_exam">
                
                <h4 class="section-title">📝 بيانات الاختبار</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>اسم الاختبار *</label>
                        <input type="text" name="exam_name" required placeholder="مثال: اختبار الفترة الأولى">
                    </div>
                    <div class="form-group">
                        <label>اسم المادة</label>
                        <input type="text" name="subject_name" placeholder="مثال: الرياضيات">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>الدرجة الكلية</label>
                        <input type="number" name="total_score" value="100" min="1">
                    </div>
                    <div class="form-group">
                        <label>تاريخ الاختبار</label>
                        <input type="date" name="exam_date" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                
                <h4 class="section-title">🏫 بيانات المدرسة (للتقارير)</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>اسم المدرسة</label>
                        <input type="text" name="school_name" placeholder="مثال: مدرسة الأمل الابتدائية">
                    </div>
                    <div class="form-group">
                        <label>الوزارة</label>
                        <input type="text" name="ministry_name" value="وزارة التعليم">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>إدارة التعليم</label>
                        <input type="text" name="education_dept" placeholder="مثال: إدارة تعليم الرياض">
                    </div>
                    <div class="form-group">
                        <label>المرحلة الدراسية</label>
                        <select name="stage">
                            <option value="">-- اختر --</option>
                            <option value="ابتدائي">المرحلة الابتدائية</option>
                            <option value="متوسط">المرحلة المتوسطة</option>
                            <option value="ثانوي">المرحلة الثانوية</option>
                            <option value="جامعي">المرحلة الجامعية</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>الصف</label>
                        <input type="text" name="grade" placeholder="مثال: الصف الأول">
                    </div>
                    <div class="form-group">
                        <label>الفصل</label>
                        <input type="text" name="class_name" placeholder="مثال: 1/أ">
                    </div>
                </div>
                
                <h4 class="section-title">👤 بيانات المسؤولين</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>اسم المعلم/ة</label>
                        <input type="text" name="teacher_name" placeholder="مثال: أ. محمد أحمد">
                    </div>
                    <div class="form-group">
                        <label>اسم المدير/ة</label>
                        <input type="text" name="principal_name" placeholder="مثال: أ. خالد العتيبي">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>المسمى الوظيفي للمدير/ة</label>
                        <select name="principal_title">
                            <option value="مدير المدرسة">مدير المدرسة</option>
                            <option value="مديرة المدرسة">مديرة المدرسة</option>
                            <option value="قائد المدرسة">قائد المدرسة</option>
                            <option value="قائدة المدرسة">قائدة المدرسة</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>العام الدراسي</label>
                        <input type="text" name="academic_year" placeholder="مثال: 1445/1446">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>الفصل الدراسي</label>
                    <select name="semester">
                        <option value="">-- اختر --</option>
                        <option value="الفصل الدراسي الأول">الفصل الدراسي الأول</option>
                        <option value="الفصل الدراسي الثاني">الفصل الدراسي الثاني</option>
                        <option value="الفصل الدراسي الثالث">الفصل الدراسي الثالث</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">💾 حفظ الاختبار</button>
            </form>
        </div>
    </div>
    
    <!-- Modal إضافة نتيجة -->
    <div class="modal" id="addResultModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>➕ إضافة نتيجة</h3>
                <button class="modal-close" onclick="closeModal('addResultModal')">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="add_result">
                <input type="hidden" name="external_exam_id" value="<?php echo $selected_exam['id'] ?? ''; ?>">
                
                <div class="form-group">
                    <label>اسم الطالب (ثلاثي) *</label>
                    <input type="text" name="student_name" required placeholder="أحمد محمد علي">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>الفصل</label>
                        <input type="text" name="class_name" placeholder="1/أ">
                    </div>
                    <div class="form-group">
                        <label>الدرجة *</label>
                        <input type="number" name="score" required min="0" max="<?php echo $selected_exam['total_score'] ?? 100; ?>" step="0.5">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>ملاحظات</label>
                    <textarea name="notes" rows="2" placeholder="ملاحظات إضافية..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">💾 حفظ النتيجة</button>
            </form>
        </div>
    </div>
    
    <!-- Modal استيراد CSV -->
    <div class="modal" id="importModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📥 استيراد من ملف CSV</h3>
                <button class="modal-close" onclick="closeModal('importModal')">&times;</button>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="import_csv">
                <input type="hidden" name="external_exam_id" value="<?php echo $selected_exam['id'] ?? ''; ?>">
                
                <div class="form-group">
                    <label>ملف CSV</label>
                    <input type="file" name="csv_file" accept=".csv" required>
                </div>
                
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                    <strong>📋 تنسيق الملف المطلوب:</strong>
                    <pre style="margin: 10px 0; font-family: monospace; direction: ltr;">اسم الطالب,الفصل,الدرجة,ملاحظات
أحمد محمد علي,1أ,85,
محمد خالد أحمد,1أ,92,ممتاز</pre>
                    <button type="button" class="btn btn-info btn-sm" onclick="downloadTemplate()">📥 تحميل قالب فارغ</button>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">📤 استيراد</button>
            </form>
        </div>
    </div>
    
    <script>
        function openAddExamModal() {
            document.getElementById('addExamModal').classList.add('active');
        }
        
        function openAddResultModal() {
            document.getElementById('addResultModal').classList.add('active');
        }
        
        function openImportModal() {
            document.getElementById('importModal').classList.add('active');
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        
        // إغلاق Modal بالضغط خارجها
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
        
        // تحميل قالب CSV
        function downloadTemplate() {
            const csvContent = "اسم الطالب,الفصل,الدرجة,ملاحظات\n" +
                "أحمد محمد علي,1أ,85,\n" +
                "محمد خالد أحمد,1أ,92,ممتاز\n" +
                "علي عبدالله محمد,1ب,78,\n" +
                "خالد سعد العتيبي,1ب,65,يحتاج متابعة\n" +
                "عبدالرحمن فهد الشمري,1ج,88,\n" +
                "سعود محمد الدوسري,1ج,95,متميز";
            
            const blob = new Blob(["\uFEFF" + csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'قالب_النتائج.csv';
            link.click();
        }
        
        // Escape للإغلاق
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.active').forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });
    </script>
</body>
</html>
