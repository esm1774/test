<?php
/**
 * تصدير نتائج الاختبارات إلى Excel/PDF
 * مع تحليل ورسوم بيانية
 */

session_start();
require_once 'config/Database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    // إذا كان الطلب من نفس الموقع، أعد التوجيه
    // وإلا اعرض رسالة خطأ
    if (isset($_GET['exam_id'])) {
        // حفظ الرابط المطلوب
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    }
    header('Location: login.php');
    exit;
}

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
} catch (Exception $e) {
    die('خطأ في الاتصال بقاعدة البيانات: ' . $e->getMessage());
}

$teacherId = $_SESSION['teacher_id'];
$isAdmin = $_SESSION['is_admin'] ?? false;

// جلب الاختبار المحدد
$examId = $_GET['exam_id'] ?? null;

if (!$examId) {
    // عرض قائمة الاختبارات المتاحة
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>اختر الاختبار للتصدير</title>
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: 'Segoe UI', Tahoma, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
            .container { max-width: 800px; margin: 0 auto; }
            .card { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); }
            h1 { color: #333; margin-bottom: 20px; }
            .exam-list { list-style: none; }
            .exam-item { padding: 15px; border: 1px solid #eee; border-radius: 8px; margin-bottom: 10px; cursor: pointer; transition: all 0.3s; }
            .exam-item:hover { background: #f8f9fa; border-color: #667eea; }
            .exam-item a { text-decoration: none; color: #333; display: block; }
            .back-btn { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 8px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="card">
                <h1>📊 اختر الاختبار للتصدير</h1>
                <ul class="exam-list">
                    <?php
                    $query = "SELECT e.id, e.name, s.name as subject_name 
                              FROM exams e 
                              LEFT JOIN subjects s ON e.subject_id = s.id 
                              WHERE e.is_active = 1";
                    if (!$isAdmin) {
                        $query .= " AND s.teacher_id = ?";
                        $stmt = $pdo->prepare($query);
                        $stmt->execute([$teacherId]);
                    } else {
                        $stmt = $pdo->query($query);
                    }
                    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($exams as $exam):
                    ?>
                    <li class="exam-item">
                        <a href="?exam_id=<?= $exam['id'] ?>">
                            📝 <?= htmlspecialchars($exam['name']) ?> - <?= htmlspecialchars($exam['subject_name']) ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <a href="results.php" class="back-btn">← العودة للنتائج</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// جلب بيانات الاختبار
$examQuery = "SELECT e.*, s.name as subject_name, 
              COALESCE(t.full_name, t.name, 'غير محدد') as teacher_name
              FROM exams e
              LEFT JOIN subjects s ON e.subject_id = s.id
              LEFT JOIN teachers t ON s.teacher_id = t.id
              WHERE e.id = ?";
if (!$isAdmin) {
    $examQuery .= " AND s.teacher_id = ?";
}

$stmt = $pdo->prepare($examQuery);
if ($isAdmin) {
    $stmt->execute([$examId]);
} else {
    $stmt->execute([$examId, $teacherId]);
}
$exam = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$exam) {
    die('<div style="text-align:center; padding:50px; font-family:Arial;">
         <h2>⚠️ الاختبار غير موجود أو ليس لديك صلاحية</h2>
         <a href="results.php" style="color:#667eea;">← العودة للنتائج</a>
         </div>');
}

// جلب جميع النتائج مع الفصول
$resultsQuery = "SELECT 
    s.id,
    s.student_name,
    COALESCE(c.name, 'غير محدد') as class_name,
    COALESCE(c.id, 0) as class_id,
    COALESCE(s.total_score, 0) as total_score,
    COALESCE(s.max_score, 0) as max_score,
    COALESCE(s.percentage, 0) as percentage,
    s.start_time,
    s.end_time,
    TIMESTAMPDIFF(MINUTE, s.start_time, s.end_time) as duration_minutes
FROM sessions s
LEFT JOIN classes c ON s.class_id = c.id
WHERE s.exam_id = ? AND s.is_completed = 1
ORDER BY c.name, s.percentage DESC";

$stmt = $pdo->prepare($resultsQuery);
$stmt->execute([$examId]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// حساب التقديرات
function getGrade($percentage) {
    if ($percentage >= 90) return ['grade' => 'ممتاز', 'color' => '#28a745', 'english' => 'Excellent'];
    if ($percentage >= 80) return ['grade' => 'جيد جداً', 'color' => '#17a2b8', 'english' => 'Very Good'];
    if ($percentage >= 70) return ['grade' => 'جيد', 'color' => '#ffc107', 'english' => 'Good'];
    if ($percentage >= 60) return ['grade' => 'مقبول', 'color' => '#fd7e14', 'english' => 'Pass'];
    return ['grade' => 'ضعيف', 'color' => '#dc3545', 'english' => 'Fail'];
}

// تحليل النتائج حسب الفصول
$classAnalysis = [];
$totalStats = [
    'total' => 0,
    'excellent' => 0,
    'very_good' => 0,
    'good' => 0,
    'pass' => 0,
    'fail' => 0,
    'sum_percentage' => 0
];

foreach ($results as $result) {
    $className = $result['class_name'] ?? 'غير محدد';
    $classId = $result['class_id'] ?? 0;
    
    if (!isset($classAnalysis[$classId])) {
        $classAnalysis[$classId] = [
            'name' => $className,
            'total' => 0,
            'excellent' => 0,
            'very_good' => 0,
            'good' => 0,
            'pass' => 0,
            'fail' => 0,
            'sum_percentage' => 0,
            'students' => []
        ];
    }
    
    $grade = getGrade($result['percentage']);
    $result['grade'] = $grade['grade'];
    $result['grade_color'] = $grade['color'];
    
    $classAnalysis[$classId]['students'][] = $result;
    $classAnalysis[$classId]['total']++;
    $classAnalysis[$classId]['sum_percentage'] += $result['percentage'];
    
    $totalStats['total']++;
    $totalStats['sum_percentage'] += $result['percentage'];
    
    switch ($grade['english']) {
        case 'Excellent':
            $classAnalysis[$classId]['excellent']++;
            $totalStats['excellent']++;
            break;
        case 'Very Good':
            $classAnalysis[$classId]['very_good']++;
            $totalStats['very_good']++;
            break;
        case 'Good':
            $classAnalysis[$classId]['good']++;
            $totalStats['good']++;
            break;
        case 'Pass':
            $classAnalysis[$classId]['pass']++;
            $totalStats['pass']++;
            break;
        case 'Fail':
            $classAnalysis[$classId]['fail']++;
            $totalStats['fail']++;
            break;
    }
}

// حساب المتوسطات
foreach ($classAnalysis as &$class) {
    $class['average'] = $class['total'] > 0 ? round($class['sum_percentage'] / $class['total'], 1) : 0;
    $class['pass_rate'] = $class['total'] > 0 ? round((($class['total'] - $class['fail']) / $class['total']) * 100, 1) : 0;
}
$totalStats['average'] = $totalStats['total'] > 0 ? round($totalStats['sum_percentage'] / $totalStats['total'], 1) : 0;
$totalStats['pass_rate'] = $totalStats['total'] > 0 ? round((($totalStats['total'] - $totalStats['fail']) / $totalStats['total']) * 100, 1) : 0;

// تحديد نوع التصدير
$exportType = $_GET['type'] ?? 'view';

// تصدير Excel
if ($exportType === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="تحليل_نتائج_' . preg_replace('/[^أ-يa-zA-Z0-9]/', '_', $exam['name']) . '_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM
    
    ?>
    <html dir="rtl">
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; }
            table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
            th, td { border: 1px solid #000; padding: 8px; text-align: center; }
            th { background-color: #4472C4; color: white; font-weight: bold; }
            .header { background-color: #2E75B6; color: white; font-size: 18px; }
            .subheader { background-color: #9BC2E6; }
            .excellent { background-color: #C6EFCE; color: #006100; }
            .very-good { background-color: #BDD7EE; color: #1F4E79; }
            .good { background-color: #FFEB9C; color: #9C5700; }
            .pass { background-color: #FCE4D6; color: #974706; }
            .fail { background-color: #FFC7CE; color: #9C0006; }
            .summary { background-color: #E2EFDA; }
            .total-row { background-color: #FFF2CC; font-weight: bold; }
            .section-title { background-color: #305496; color: white; font-size: 16px; font-weight: bold; }
        </style>
    </head>
    <body>
        <!-- معلومات الاختبار -->
        <table>
            <tr class="header">
                <td colspan="4">📊 تقرير تحليل نتائج الاختبار</td>
            </tr>
            <tr>
                <td><strong>الاختبار:</strong></td>
                <td><?= htmlspecialchars($exam['name']) ?></td>
                <td><strong>المادة:</strong></td>
                <td><?= htmlspecialchars($exam['subject_name']) ?></td>
            </tr>
            <tr>
                <td><strong>المعلم:</strong></td>
                <td><?= htmlspecialchars($exam['teacher_name'] ?? '-') ?></td>
                <td><strong>تاريخ التقرير:</strong></td>
                <td><?= date('Y-m-d H:i') ?></td>
            </tr>
            <tr>
                <td><strong>إجمالي الطلاب:</strong></td>
                <td><?= $totalStats['total'] ?></td>
                <td><strong>نسبة النجاح:</strong></td>
                <td><?= $totalStats['pass_rate'] ?>%</td>
            </tr>
            <tr>
                <td><strong>متوسط الدرجات:</strong></td>
                <td><?= $totalStats['average'] ?>%</td>
                <td><strong>عدد الفصول:</strong></td>
                <td><?= count($classAnalysis) ?></td>
            </tr>
        </table>
        
        <br>
        
        <!-- ملخص التقديرات الإجمالي -->
        <table>
            <tr class="section-title">
                <td colspan="7">📈 ملخص التقديرات الإجمالي</td>
            </tr>
            <tr class="subheader">
                <th>إجمالي الطلاب</th>
                <th>ممتاز (90-100)</th>
                <th>جيد جداً (80-89)</th>
                <th>جيد (70-79)</th>
                <th>مقبول (60-69)</th>
                <th>ضعيف (أقل من 60)</th>
                <th>المتوسط</th>
            </tr>
            <tr>
                <td><strong><?= $totalStats['total'] ?></strong></td>
                <td class="excellent"><?= $totalStats['excellent'] ?> (<?= $totalStats['total'] > 0 ? round($totalStats['excellent']/$totalStats['total']*100, 1) : 0 ?>%)</td>
                <td class="very-good"><?= $totalStats['very_good'] ?> (<?= $totalStats['total'] > 0 ? round($totalStats['very_good']/$totalStats['total']*100, 1) : 0 ?>%)</td>
                <td class="good"><?= $totalStats['good'] ?> (<?= $totalStats['total'] > 0 ? round($totalStats['good']/$totalStats['total']*100, 1) : 0 ?>%)</td>
                <td class="pass"><?= $totalStats['pass'] ?> (<?= $totalStats['total'] > 0 ? round($totalStats['pass']/$totalStats['total']*100, 1) : 0 ?>%)</td>
                <td class="fail"><?= $totalStats['fail'] ?> (<?= $totalStats['total'] > 0 ? round($totalStats['fail']/$totalStats['total']*100, 1) : 0 ?>%)</td>
                <td><strong><?= $totalStats['average'] ?>%</strong></td>
            </tr>
        </table>
        
        <br>
        
        <!-- مقارنة الفصول -->
        <table>
            <tr class="section-title">
                <td colspan="9">📋 مقارنة الفصول التفصيلية</td>
            </tr>
            <tr class="subheader">
                <th>الفصل</th>
                <th>عدد الطلاب</th>
                <th>ممتاز</th>
                <th>جيد جداً</th>
                <th>جيد</th>
                <th>مقبول</th>
                <th>ضعيف</th>
                <th>المتوسط</th>
                <th>نسبة النجاح</th>
            </tr>
            <?php foreach ($classAnalysis as $class): ?>
            <tr>
                <td><strong><?= htmlspecialchars($class['name']) ?></strong></td>
                <td><?= $class['total'] ?></td>
                <td class="excellent"><?= $class['excellent'] ?></td>
                <td class="very-good"><?= $class['very_good'] ?></td>
                <td class="good"><?= $class['good'] ?></td>
                <td class="pass"><?= $class['pass'] ?></td>
                <td class="fail"><?= $class['fail'] ?></td>
                <td><strong><?= $class['average'] ?>%</strong></td>
                <td style="background-color: <?= $class['pass_rate'] >= 60 ? '#C6EFCE' : '#FFC7CE' ?>;"><?= $class['pass_rate'] ?>%</td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td>الإجمالي</td>
                <td><?= $totalStats['total'] ?></td>
                <td><?= $totalStats['excellent'] ?></td>
                <td><?= $totalStats['very_good'] ?></td>
                <td><?= $totalStats['good'] ?></td>
                <td><?= $totalStats['pass'] ?></td>
                <td><?= $totalStats['fail'] ?></td>
                <td><?= $totalStats['average'] ?>%</td>
                <td><?= $totalStats['pass_rate'] ?>%</td>
            </tr>
        </table>
        
        <br>
        
        <!-- تفاصيل كل فصل -->
        <?php foreach ($classAnalysis as $class): ?>
        <table>
            <tr class="section-title">
                <td colspan="7">🎓 نتائج <?= htmlspecialchars($class['name']) ?> (<?= $class['total'] ?> طالب) - المتوسط: <?= $class['average'] ?>% - نسبة النجاح: <?= $class['pass_rate'] ?>%</td>
            </tr>
            <tr class="subheader">
                <th>#</th>
                <th>اسم الطالب</th>
                <th>الدرجة</th>
                <th>النسبة</th>
                <th>التقدير</th>
                <th>وقت البدء</th>
                <th>المدة (دقيقة)</th>
            </tr>
            <?php 
            $counter = 1;
            foreach ($class['students'] as $student): 
                $gradeClass = '';
                switch ($student['grade']) {
                    case 'ممتاز': $gradeClass = 'excellent'; break;
                    case 'جيد جداً': $gradeClass = 'very-good'; break;
                    case 'جيد': $gradeClass = 'good'; break;
                    case 'مقبول': $gradeClass = 'pass'; break;
                    case 'ضعيف': $gradeClass = 'fail'; break;
                }
            ?>
            <tr>
                <td><?= $counter++ ?></td>
                <td style="text-align: right;"><?= htmlspecialchars($student['student_name']) ?></td>
                <td><?= $student['total_score'] ?>/<?= $student['max_score'] ?></td>
                <td><?= round($student['percentage'], 1) ?>%</td>
                <td class="<?= $gradeClass ?>"><?= $student['grade'] ?></td>
                <td><?= $student['start_time'] ? date('Y-m-d H:i', strtotime($student['start_time'])) : '-' ?></td>
                <td><?= $student['duration_minutes'] ?? '-' ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="summary">
                <td colspan="3"><strong>إحصائيات الفصل</strong></td>
                <td colspan="2"><strong>المتوسط: <?= $class['average'] ?>%</strong></td>
                <td colspan="2"><strong>نسبة النجاح: <?= $class['pass_rate'] ?>%</strong></td>
            </tr>
        </table>
        <br>
        <?php endforeach; ?>
        
    </body>
    </html>
    <?php
    exit;
}

// تصدير PDF (طباعة)
if ($exportType === 'pdf') {
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>تحليل نتائج - <?= htmlspecialchars($exam['name']) ?></title>
        <style>
            @media print {
                @page { size: A4; margin: 1cm; }
                body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                .no-print { display: none !important; }
                .page-break { page-break-before: always; }
            }
            
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; font-size: 12px; line-height: 1.4; padding: 20px; background: white; }
            
            .header-section { text-align: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 3px solid #4472C4; }
            .header-section h1 { color: #2E75B6; font-size: 24px; margin-bottom: 10px; }
            .header-section .info { display: flex; justify-content: center; gap: 30px; flex-wrap: wrap; }
            .header-section .info span { background: #f0f0f0; padding: 5px 15px; border-radius: 5px; }
            
            .print-btn { position: fixed; top: 20px; left: 20px; z-index: 1000; }
            .print-btn button { padding: 15px 30px; font-size: 16px; background: #4472C4; color: white; border: none; border-radius: 8px; cursor: pointer; }
            .print-btn button:hover { background: #2E75B6; }
            
            .stats-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; margin-bottom: 20px; }
            .stat-box { text-align: center; padding: 15px 10px; border-radius: 8px; }
            .stat-box .number { font-size: 28px; font-weight: bold; }
            .stat-box .label { font-size: 11px; margin-top: 5px; }
            .stat-total { background: #E2EFDA; }
            .stat-total .number { color: #2E75B6; }
            .stat-excellent { background: #C6EFCE; }
            .stat-excellent .number { color: #006100; }
            .stat-very-good { background: #BDD7EE; }
            .stat-very-good .number { color: #1F4E79; }
            .stat-good { background: #FFEB9C; }
            .stat-good .number { color: #9C5700; }
            .stat-pass { background: #FCE4D6; }
            .stat-pass .number { color: #974706; }
            .stat-fail { background: #FFC7CE; }
            .stat-fail .number { color: #9C0006; }
            
            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }
            th { background: #4472C4; color: white; font-weight: bold; }
            .section-title { background: #2E75B6; color: white; font-size: 14px; font-weight: bold; }
            .total-row { background: #FFF2CC; font-weight: bold; }
            
            .excellent { background: #C6EFCE; color: #006100; }
            .very-good { background: #BDD7EE; color: #1F4E79; }
            .good { background: #FFEB9C; color: #9C5700; }
            .pass { background: #FCE4D6; color: #974706; }
            .fail { background: #FFC7CE; color: #9C0006; }
            
            .class-section { margin-bottom: 25px; }
            .class-header { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 10px 15px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center; }
            .class-header h3 { margin: 0; }
            .class-stats { display: flex; gap: 15px; }
            .class-stats span { background: rgba(255,255,255,0.2); padding: 5px 10px; border-radius: 5px; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="print-btn no-print">
            <button onclick="window.print()">🖨️ طباعة / حفظ PDF</button>
            <button onclick="window.close()" style="background: #6c757d; margin-right: 10px;">✕ إغلاق</button>
            <a href="?exam_id=<?= $examId ?>&type=excel" style="padding: 15px 30px; font-size: 16px; background: #28a745; color: white; border: none; border-radius: 8px; cursor: pointer; text-decoration: none; margin-right: 10px;">📥 Excel</a>
        </div>
        
        <div class="header-section">
            <h1>📊 تقرير تحليل نتائج الاختبار</h1>
            <div class="info">
                <span>📝 <?= htmlspecialchars($exam['name']) ?></span>
                <span>📚 <?= htmlspecialchars($exam['subject_name']) ?></span>
                <span>👨‍🏫 <?= htmlspecialchars($exam['teacher_name']) ?></span>
                <span>📅 <?= date('Y-m-d') ?></span>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-box stat-total">
                <div class="number"><?= $totalStats['total'] ?></div>
                <div class="label">إجمالي الطلاب</div>
            </div>
            <div class="stat-box stat-excellent">
                <div class="number"><?= $totalStats['excellent'] ?></div>
                <div class="label">ممتاز (90-100)</div>
            </div>
            <div class="stat-box stat-very-good">
                <div class="number"><?= $totalStats['very_good'] ?></div>
                <div class="label">جيد جداً (80-89)</div>
            </div>
            <div class="stat-box stat-good">
                <div class="number"><?= $totalStats['good'] ?></div>
                <div class="label">جيد (70-79)</div>
            </div>
            <div class="stat-box stat-pass">
                <div class="number"><?= $totalStats['pass'] ?></div>
                <div class="label">مقبول (60-69)</div>
            </div>
            <div class="stat-box stat-fail">
                <div class="number"><?= $totalStats['fail'] ?></div>
                <div class="label">ضعيف (&lt;60)</div>
            </div>
        </div>
        
        <table>
            <tr class="section-title">
                <td colspan="9">📋 مقارنة الفصول</td>
            </tr>
            <tr>
                <th>الفصل</th>
                <th>عدد الطلاب</th>
                <th>ممتاز</th>
                <th>جيد جداً</th>
                <th>جيد</th>
                <th>مقبول</th>
                <th>ضعيف</th>
                <th>المتوسط</th>
                <th>نسبة النجاح</th>
            </tr>
            <?php foreach ($classAnalysis as $class): ?>
            <tr>
                <td><strong><?= htmlspecialchars($class['name']) ?></strong></td>
                <td><?= $class['total'] ?></td>
                <td class="excellent"><?= $class['excellent'] ?></td>
                <td class="very-good"><?= $class['very_good'] ?></td>
                <td class="good"><?= $class['good'] ?></td>
                <td class="pass"><?= $class['pass'] ?></td>
                <td class="fail"><?= $class['fail'] ?></td>
                <td><strong><?= $class['average'] ?>%</strong></td>
                <td class="<?= $class['pass_rate'] >= 60 ? 'excellent' : 'fail' ?>"><?= $class['pass_rate'] ?>%</td>
            </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td>الإجمالي</td>
                <td><?= $totalStats['total'] ?></td>
                <td><?= $totalStats['excellent'] ?></td>
                <td><?= $totalStats['very_good'] ?></td>
                <td><?= $totalStats['good'] ?></td>
                <td><?= $totalStats['pass'] ?></td>
                <td><?= $totalStats['fail'] ?></td>
                <td><?= $totalStats['average'] ?>%</td>
                <td><?= $totalStats['pass_rate'] ?>%</td>
            </tr>
        </table>
        
        <?php foreach ($classAnalysis as $class): ?>
        <div class="class-section">
            <div class="class-header">
                <h3>🎓 <?= htmlspecialchars($class['name']) ?></h3>
                <div class="class-stats">
                    <span><?= $class['total'] ?> طالب</span>
                    <span>المتوسط: <?= $class['average'] ?>%</span>
                    <span>نسبة النجاح: <?= $class['pass_rate'] ?>%</span>
                </div>
            </div>
            <table style="margin-top: 0;">
                <tr>
                    <th>#</th>
                    <th>اسم الطالب</th>
                    <th>الدرجة</th>
                    <th>النسبة</th>
                    <th>التقدير</th>
                    <th>وقت البدء</th>
                    <th>المدة</th>
                </tr>
                <?php 
                $counter = 1;
                foreach ($class['students'] as $student): 
                    $gradeClass = '';
                    switch ($student['grade']) {
                        case 'ممتاز': $gradeClass = 'excellent'; break;
                        case 'جيد جداً': $gradeClass = 'very-good'; break;
                        case 'جيد': $gradeClass = 'good'; break;
                        case 'مقبول': $gradeClass = 'pass'; break;
                        case 'ضعيف': $gradeClass = 'fail'; break;
                    }
                ?>
                <tr>
                    <td><?= $counter++ ?></td>
                    <td style="text-align: right;"><?= htmlspecialchars($student['student_name']) ?></td>
                    <td><?= $student['total_score'] ?>/<?= $student['max_score'] ?></td>
                    <td><?= round($student['percentage'], 1) ?>%</td>
                    <td class="<?= $gradeClass ?>"><?= $student['grade'] ?></td>
                    <td><?= $student['start_time'] ? date('H:i', strtotime($student['start_time'])) : '-' ?></td>
                    <td><?= $student['duration_minutes'] ? $student['duration_minutes'] . ' د' : '-' ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <?php endforeach; ?>
        
        <script>
            // طباعة تلقائية عند الفتح (اختياري)
            // window.onload = function() { window.print(); }
        </script>
    </body>
    </html>
    <?php
    exit;
}

// عرض صفحة التحليل مع الرسوم البيانية
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تحليل نتائج الاختبار - <?= htmlspecialchars($exam['name']) ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #667eea;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --orange: #fd7e14;
            --danger: #dc3545;
        }
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container { max-width: 1400px; margin: 0 auto; }
        
        .header {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        .header h1 { color: #333; margin-bottom: 10px; }
        
        .header-info {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            color: #666;
        }
        
        .header-info span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            text-decoration: none;
            color: white;
        }
        
        .btn-primary { background: linear-gradient(135deg, #667eea, #764ba2); }
        .btn-success { background: linear-gradient(135deg, #28a745, #20c997); }
        .btn-danger { background: linear-gradient(135deg, #dc3545, #c82333); }
        .btn-secondary { background: #6c757d; }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stat-card .number { font-size: 2.5em; font-weight: bold; margin-bottom: 5px; }
        .stat-card .label { color: #666; font-size: 0.9em; }
        
        .stat-card.total .number { color: var(--primary); }
        .stat-card.excellent .number { color: var(--success); }
        .stat-card.very-good .number { color: var(--info); }
        .stat-card.good .number { color: var(--warning); }
        .stat-card.pass .number { color: var(--orange); }
        .stat-card.fail .number { color: var(--danger); }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .chart-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        .chart-card h3 { margin-bottom: 20px; color: #333; }
        .chart-container { position: relative; height: 300px; }
        
        .comparison-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        .comparison-section h3 { margin-bottom: 20px; color: #333; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: center; border-bottom: 1px solid #eee; }
        th { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        tr:hover { background: #f8f9fa; }
        .total-row { background: #fff3cd; font-weight: bold; }
        
        .grade-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        
        .grade-excellent { background: #d4edda; color: #155724; }
        .grade-very-good { background: #d1ecf1; color: #0c5460; }
        .grade-good { background: #fff3cd; color: #856404; }
        .grade-pass { background: #ffeeba; color: #856404; }
        .grade-fail { background: #f8d7da; color: #721c24; }
        
        .class-details {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        .class-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
        }
        
        .class-header h3 { color: #333; }
        
        .class-stats { display: flex; gap: 15px; }
        
        .class-stat {
            text-align: center;
            padding: 10px 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .class-stat .value { font-size: 1.5em; font-weight: bold; color: var(--primary); }
        .class-stat .label { font-size: 0.8em; color: #666; }
        
        @media (max-width: 768px) {
            .charts-grid { grid-template-columns: 1fr; }
            .chart-container { height: 250px; }
        }
        
        @media print {
            body { background: white; padding: 0; }
            .btn-group { display: none !important; }
            .chart-card, .class-details, .comparison-section { box-shadow: none; border: 1px solid #ddd; break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 تحليل نتائج الاختبار</h1>
            <div class="header-info">
                <span>📝 <strong><?= htmlspecialchars($exam['name']) ?></strong></span>
                <span>📚 <?= htmlspecialchars($exam['subject_name']) ?></span>
                <span>👨‍🏫 <?= htmlspecialchars($exam['teacher_name']) ?></span>
                <span>📅 <?= date('Y-m-d') ?></span>
            </div>
            <div class="btn-group">
                <a href="?exam_id=<?= $examId ?>&type=excel" class="btn btn-success">📥 تحميل Excel</a>
                <a href="?exam_id=<?= $examId ?>&type=pdf" class="btn btn-danger" target="_blank">📄 PDF / طباعة</a>
                <button onclick="window.print()" class="btn btn-primary">🖨️ طباعة مباشرة</button>
                <a href="results.php" class="btn btn-secondary">← العودة للنتائج</a>
            </div>
        </div>
        
        <?php if ($totalStats['total'] == 0): ?>
        <div class="chart-card" style="text-align: center; padding: 50px;">
            <h2>📭 لا توجد نتائج بعد</h2>
            <p style="color: #666; margin-top: 10px;">لم يقم أي طالب بإجراء هذا الاختبار حتى الآن</p>
        </div>
        <?php else: ?>
        
        <div class="stats-grid">
            <div class="stat-card total">
                <div class="number"><?= $totalStats['total'] ?></div>
                <div class="label">إجمالي الطلاب</div>
            </div>
            <div class="stat-card excellent">
                <div class="number"><?= $totalStats['excellent'] ?></div>
                <div class="label">ممتاز (90-100)</div>
            </div>
            <div class="stat-card very-good">
                <div class="number"><?= $totalStats['very_good'] ?></div>
                <div class="label">جيد جداً (80-89)</div>
            </div>
            <div class="stat-card good">
                <div class="number"><?= $totalStats['good'] ?></div>
                <div class="label">جيد (70-79)</div>
            </div>
            <div class="stat-card pass">
                <div class="number"><?= $totalStats['pass'] ?></div>
                <div class="label">مقبول (60-69)</div>
            </div>
            <div class="stat-card fail">
                <div class="number"><?= $totalStats['fail'] ?></div>
                <div class="label">ضعيف (&lt;60)</div>
            </div>
        </div>
        
        <div class="charts-grid">
            <div class="chart-card">
                <h3>📊 توزيع التقديرات</h3>
                <div class="chart-container">
                    <canvas id="gradesChart"></canvas>
                </div>
            </div>
            
            <div class="chart-card">
                <h3>📈 مقارنة متوسط الفصول</h3>
                <div class="chart-container">
                    <canvas id="classesChart"></canvas>
                </div>
            </div>
            
            <div class="chart-card">
                <h3>📊 التقديرات حسب الفصول</h3>
                <div class="chart-container">
                    <canvas id="classGradesChart"></canvas>
                </div>
            </div>
            
            <div class="chart-card">
                <h3>✅ نسب النجاح في الفصول</h3>
                <div class="chart-container">
                    <canvas id="passRateChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="comparison-section">
            <h3>📋 جدول مقارنة الفصول</h3>
            <table>
                <thead>
                    <tr>
                        <th>الفصل</th>
                        <th>عدد الطلاب</th>
                        <th>ممتاز</th>
                        <th>جيد جداً</th>
                        <th>جيد</th>
                        <th>مقبول</th>
                        <th>ضعيف</th>
                        <th>المتوسط</th>
                        <th>نسبة النجاح</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($classAnalysis as $class): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($class['name']) ?></strong></td>
                        <td><?= $class['total'] ?></td>
                        <td><span class="grade-badge grade-excellent"><?= $class['excellent'] ?></span></td>
                        <td><span class="grade-badge grade-very-good"><?= $class['very_good'] ?></span></td>
                        <td><span class="grade-badge grade-good"><?= $class['good'] ?></span></td>
                        <td><span class="grade-badge grade-pass"><?= $class['pass'] ?></span></td>
                        <td><span class="grade-badge grade-fail"><?= $class['fail'] ?></span></td>
                        <td><strong><?= $class['average'] ?>%</strong></td>
                        <td style="color: <?= $class['pass_rate'] >= 60 ? 'var(--success)' : 'var(--danger)' ?>;">
                            <strong><?= $class['pass_rate'] ?>%</strong>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td>الإجمالي</td>
                        <td><?= $totalStats['total'] ?></td>
                        <td><?= $totalStats['excellent'] ?></td>
                        <td><?= $totalStats['very_good'] ?></td>
                        <td><?= $totalStats['good'] ?></td>
                        <td><?= $totalStats['pass'] ?></td>
                        <td><?= $totalStats['fail'] ?></td>
                        <td><strong><?= $totalStats['average'] ?>%</strong></td>
                        <td><strong><?= $totalStats['pass_rate'] ?>%</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <?php foreach ($classAnalysis as $classId => $class): ?>
        <div class="class-details">
            <div class="class-header">
                <h3>🎓 <?= htmlspecialchars($class['name']) ?></h3>
                <div class="class-stats">
                    <div class="class-stat">
                        <div class="value"><?= $class['total'] ?></div>
                        <div class="label">طالب</div>
                    </div>
                    <div class="class-stat">
                        <div class="value" style="color: var(--success);"><?= $class['average'] ?>%</div>
                        <div class="label">المتوسط</div>
                    </div>
                    <div class="class-stat">
                        <div class="value" style="color: <?= $class['pass_rate'] >= 60 ? 'var(--success)' : 'var(--danger)' ?>;"><?= $class['pass_rate'] ?>%</div>
                        <div class="label">نسبة النجاح</div>
                    </div>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>اسم الطالب</th>
                        <th>الدرجة</th>
                        <th>النسبة</th>
                        <th>التقدير</th>
                        <th>وقت البدء</th>
                        <th>المدة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $counter = 1;
                    foreach ($class['students'] as $student): 
                        $gradeClass = '';
                        switch ($student['grade']) {
                            case 'ممتاز': $gradeClass = 'grade-excellent'; break;
                            case 'جيد جداً': $gradeClass = 'grade-very-good'; break;
                            case 'جيد': $gradeClass = 'grade-good'; break;
                            case 'مقبول': $gradeClass = 'grade-pass'; break;
                            case 'ضعيف': $gradeClass = 'grade-fail'; break;
                        }
                    ?>
                    <tr>
                        <td><?= $counter++ ?></td>
                        <td style="text-align: right;"><?= htmlspecialchars($student['student_name']) ?></td>
                        <td><?= $student['total_score'] ?>/<?= $student['max_score'] ?></td>
                        <td><?= round($student['percentage'], 1) ?>%</td>
                        <td><span class="grade-badge <?= $gradeClass ?>"><?= $student['grade'] ?></span></td>
                        <td><?= $student['start_time'] ? date('H:i', strtotime($student['start_time'])) : '-' ?></td>
                        <td><?= $student['duration_minutes'] ? $student['duration_minutes'] . ' د' : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
        
        <?php endif; ?>
    </div>
    
    <?php if ($totalStats['total'] > 0): ?>
    <script>
        const gradesData = {
            labels: ['ممتاز', 'جيد جداً', 'جيد', 'مقبول', 'ضعيف'],
            datasets: [{
                data: [<?= $totalStats['excellent'] ?>, <?= $totalStats['very_good'] ?>, <?= $totalStats['good'] ?>, <?= $totalStats['pass'] ?>, <?= $totalStats['fail'] ?>],
                backgroundColor: ['#28a745', '#17a2b8', '#ffc107', '#fd7e14', '#dc3545'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        };
        
        const classNames = [<?= implode(',', array_map(function($c) { return "'" . addslashes($c['name']) . "'"; }, $classAnalysis)) ?>];
        const classAverages = [<?= implode(',', array_map(function($c) { return $c['average']; }, $classAnalysis)) ?>];
        const classPassRates = [<?= implode(',', array_map(function($c) { return $c['pass_rate']; }, $classAnalysis)) ?>];
        
        const classGradesData = {
            excellent: [<?= implode(',', array_map(function($c) { return $c['excellent']; }, $classAnalysis)) ?>],
            veryGood: [<?= implode(',', array_map(function($c) { return $c['very_good']; }, $classAnalysis)) ?>],
            good: [<?= implode(',', array_map(function($c) { return $c['good']; }, $classAnalysis)) ?>],
            pass: [<?= implode(',', array_map(function($c) { return $c['pass']; }, $classAnalysis)) ?>],
            fail: [<?= implode(',', array_map(function($c) { return $c['fail']; }, $classAnalysis)) ?>]
        };
        
        // رسم دائري
        new Chart(document.getElementById('gradesChart'), {
            type: 'doughnut',
            data: gradesData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', rtl: true } }
            }
        });
        
        // رسم أعمدة للمتوسطات
        new Chart(document.getElementById('classesChart'), {
            type: 'bar',
            data: {
                labels: classNames,
                datasets: [{
                    label: 'المتوسط %',
                    data: classAverages,
                    backgroundColor: classAverages.map(v => v >= 60 ? '#28a745' : '#dc3545'),
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, max: 100 } },
                plugins: { legend: { display: false } }
            }
        });
        
        // رسم أعمدة مكدسة
        new Chart(document.getElementById('classGradesChart'), {
            type: 'bar',
            data: {
                labels: classNames,
                datasets: [
                    { label: 'ممتاز', data: classGradesData.excellent, backgroundColor: '#28a745' },
                    { label: 'جيد جداً', data: classGradesData.veryGood, backgroundColor: '#17a2b8' },
                    { label: 'جيد', data: classGradesData.good, backgroundColor: '#ffc107' },
                    { label: 'مقبول', data: classGradesData.pass, backgroundColor: '#fd7e14' },
                    { label: 'ضعيف', data: classGradesData.fail, backgroundColor: '#dc3545' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { x: { stacked: true }, y: { stacked: true } },
                plugins: { legend: { position: 'bottom', rtl: true } }
            }
        });
        
        // رسم خطي
        new Chart(document.getElementById('passRateChart'), {
            type: 'line',
            data: {
                labels: classNames,
                datasets: [{
                    label: 'نسبة النجاح %',
                    data: classPassRates,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: classPassRates.map(v => v >= 60 ? '#28a745' : '#dc3545'),
                    pointRadius: 8,
                    pointHoverRadius: 12
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, max: 100 } },
                plugins: { legend: { display: false } }
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
