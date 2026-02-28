<?php
session_start();
require_once 'config/Database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

$teacher_id = $_SESSION['teacher_id'];
$teacher_name = $_SESSION['teacher_name'] ?? 'المعلم';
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
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php include 'includes/common_css.php'; ?>
    <style>
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .card-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--primary);
            font-size: 1.1em;
            font-weight: 700;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding: 18px 24px;
            background: var(--card-bg);
            border-radius: var(--radius-md);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-sm);
        }

        .header-section h2 {
            color: var(--primary);
            margin: 0;
            font-weight: 700;
            font-size: 1.3em;
        }
        
        .exam-list {
            list-style: none;
            padding: 0;
        }

        .exam-item {
            padding: 14px;
            background: var(--hover-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .exam-item:hover {
            border-color: var(--accent);
            background: rgba(59, 130, 246, 0.04);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }
        
        .exam-item.active {
            border-color: var(--secondary);
            background: rgba(97, 208, 155, 0.08);
            box-shadow: 0 2px 8px rgba(97, 208, 155, 0.15);
        }

        .exam-item h4 {
            color: var(--text-dark);
            margin-bottom: 6px;
            font-size: 0.95em;
        }

        .exam-item .meta {
            font-size: 0.8em;
            color: var(--text-muted);
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 16px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        .empty-state {
            text-align: center;
            padding: 50px 30px;
            color: var(--text-muted);
            background: var(--hover-bg);
            border-radius: var(--radius-md);
            border: 2px dashed var(--border-color);
        }
        
        .empty-state i {
            font-size: 3.5em;
            margin-bottom: 16px;
            color: var(--accent);
            display: block;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            padding: 16px 12px;
            border-radius: 8px;
            text-align: center;
            transition: var(--transition);
        }

        .stat-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-3px);
        }
        
        .stat-card .number {
            font-size: 1.6em;
            font-weight: 800;
            color: var(--primary);
            display: block;
            margin-bottom: 4px;
        }
        
        .stat-card .label {
            font-size: 0.8em;
            color: var(--text-muted);
            font-weight: 600;
        }

        .grade-excellent { color: #2F855A; font-weight: 700; }
        .grade-very-good { color: #2B6CB0; font-weight: 700; }
        .grade-good { color: #975A16; font-weight: 700; }
        .grade-pass { color: #C05621; font-weight: 700; }
        .grade-fail { color: #C53030; font-weight: 700; }

        .section-title {
            color: var(--primary);
            font-weight: 700;
            margin: 20px 0 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--border-color);
            font-size: 1.05em;
        }
        
        .actions {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        .grid {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 20px;
        }

        @media (max-width: 1024px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php
        // الهيدر المتجاوب الجديد (يظهر على الموبايل والتابلت فقط)
    $currentPage = 'external';
    include 'includes/responsive_header.php';
    ?>

    <!-- الهيدر للديسكتوب فقط -->
    <header class="header desktop-header">
        <h1><i class="fas fa-file-import"></i> النتائج الخارجية</h1>
        <div class="header-links">
            <a href="index.php"><i class="fas fa-home"></i> الرئيسية</a>
            <a href="index.php?tab=dashboard"><i class="fas fa-user-shield"></i> لوحة التحكم</a>
            <a href="results.php"><i class="fas fa-chart-bar"></i> النتائج</a>
            <a href="external_results.php" class="active"><i class="fas fa-file-import"></i> نتائج خارجية</a>
            <a href="guide.php"><i class="fas fa-book-open"></i> الدليل</a>
        </div>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($teacher_name); ?><?php if ($is_admin): ?> <span class="badge">مدير</span><?php endif; ?></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> خروج</a>
        </div>
    </header>

    <div class="container">
        <div class="header-section">
            <h2>📥 نظام النتائج الخارجية</h2>
            <div class="actions">
                <button class="btn btn-primary" onclick="openAddExamModal()">➕ إضافة اختبار جديد</button>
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
                    <h3 class="card-title"><i class="fas fa-list-check"></i> الاختبارات الخارجية</h3>
                    
                    <?php if (empty($exams)): ?>
                        <div class="empty-state">
                            <i class="fas fa-folder-open"></i>
                            <p>لا توجد اختبارات خارجية</p>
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
                            <i class="fas fa-file-import"></i>
                            <h2>نظام النتائج الخارجية</h2>
                            <p>يمكنك من هنا استيراد نتائج اختبارات من مصادر خارجية وتحليلها</p>
                            <p>اختر اختباراً من القائمة أو أضف اختباراً جديداً للبدء</p>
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
