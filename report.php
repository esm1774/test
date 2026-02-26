<?php
session_start();
require_once 'config/Database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
} catch (Exception $e) {
    die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
}

$exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : 0;
$external_id = isset($_GET['external_id']) ? intval($_GET['external_id']) : 0;
$type = $_GET['type'] ?? 'view';

// جلب إعدادات المدرسة
$school_settings = [];
try {
    $stmt = $db->query("SELECT * FROM school_settings WHERE id = 1");
    $school_settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    // الجدول غير موجود
}

$exam_data = null;
$results = [];
$is_external = false;

// جلب بيانات الاختبار (عادي أو خارجي)
if ($external_id > 0) {
    $is_external = true;
    $stmt = $db->prepare("SELECT * FROM external_exams WHERE id = ?");
    $stmt->execute([$external_id]);
    $exam_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($exam_data) {
        $stmt = $db->prepare("SELECT * FROM external_results WHERE external_exam_id = ? ORDER BY class_name, student_name");
        $stmt->execute([$external_id]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif ($exam_id > 0) {
    // جلب بيانات اختبار عادي
    $stmt = $db->prepare("
        SELECT e.*, s.name as subject_name, t.full_name as teacher_name
        FROM exams e
        LEFT JOIN subjects s ON e.subject_id = s.id
        LEFT JOIN teachers t ON s.teacher_id = t.id
        WHERE e.id = ?
    ");
    $stmt->execute([$exam_id]);
    $exam_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($exam_data) {
        $stmt = $db->prepare("
            SELECT s.*, c.name as class_name
            FROM sessions s
            LEFT JOIN classes c ON s.class_id = c.id
            WHERE s.exam_id = ? AND s.is_completed = 1
            ORDER BY c.name, s.student_name
        ");
        $stmt->execute([$exam_id]);
        $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // تحويل إلى تنسيق موحد
        foreach ($sessions as $session) {
            $results[] = [
                'student_name' => $session['student_name'],
                'class_name' => $session['class_name'],
                'score' => $session['total_score'],
                'percentage' => $session['percentage']
            ];
        }
    }
}

if (!$exam_data) {
    die("الاختبار غير موجود");
}

// تحديد الدرجة الكلية
$total_score = $is_external ? ($exam_data['total_score'] ?? 100) : ($exam_data['total_score'] ?? 100);

// حساب الإحصائيات
$stats = [
    'total' => count($results),
    'excellent' => 0,
    'very_good' => 0,
    'good' => 0,
    'pass' => 0,
    'fail' => 0,
    'sum' => 0,
    'max' => 0,
    'min' => 100
];

$by_class = [];

foreach ($results as $r) {
    $score = floatval($r['score']);
    $percentage = $is_external ? ($score / $total_score * 100) : ($r['percentage'] ?? ($score / $total_score * 100));
    
    $stats['sum'] += $percentage;
    if ($percentage > $stats['max']) $stats['max'] = $percentage;
    if ($percentage < $stats['min']) $stats['min'] = $percentage;
    
    // تصنيف التقدير
    if ($percentage >= 90) $stats['excellent']++;
    elseif ($percentage >= 80) $stats['very_good']++;
    elseif ($percentage >= 70) $stats['good']++;
    elseif ($percentage >= 60) $stats['pass']++;
    else $stats['fail']++;
    
    // تجميع حسب الفصل
    $class = $r['class_name'] ?: 'غير محدد';
    if (!isset($by_class[$class])) {
        $by_class[$class] = [
            'students' => [],
            'sum' => 0,
            'excellent' => 0,
            'very_good' => 0,
            'good' => 0,
            'pass' => 0,
            'fail' => 0
        ];
    }
    
    $by_class[$class]['students'][] = array_merge($r, ['percentage' => $percentage]);
    $by_class[$class]['sum'] += $percentage;
    
    if ($percentage >= 90) $by_class[$class]['excellent']++;
    elseif ($percentage >= 80) $by_class[$class]['very_good']++;
    elseif ($percentage >= 70) $by_class[$class]['good']++;
    elseif ($percentage >= 60) $by_class[$class]['pass']++;
    else $by_class[$class]['fail']++;
}

$stats['avg'] = $stats['total'] > 0 ? round($stats['sum'] / $stats['total'], 1) : 0;
$stats['pass_rate'] = $stats['total'] > 0 ? round(($stats['total'] - $stats['fail']) / $stats['total'] * 100, 1) : 0;

// دالة لتحديد التقدير
function getGrade($percentage) {
    if ($percentage >= 90) return ['text' => 'ممتاز', 'class' => 'excellent', 'color' => '#27ae60'];
    if ($percentage >= 80) return ['text' => 'جيد جداً', 'class' => 'very-good', 'color' => '#2980b9'];
    if ($percentage >= 70) return ['text' => 'جيد', 'class' => 'good', 'color' => '#f39c12'];
    if ($percentage >= 60) return ['text' => 'مقبول', 'class' => 'pass', 'color' => '#e67e22'];
    return ['text' => 'ضعيف', 'class' => 'fail', 'color' => '#e74c3c'];
}

// بيانات المدرسة (من الاختبار الخارجي أو إعدادات المدرسة)
$school_name = $is_external ? ($exam_data['school_name'] ?? '') : ($school_settings['school_name'] ?? '');
$ministry_name = $is_external ? ($exam_data['ministry_name'] ?? 'وزارة التعليم') : ($school_settings['ministry_name'] ?? 'وزارة التعليم');
$education_dept = $is_external ? ($exam_data['education_dept'] ?? '') : ($school_settings['education_dept'] ?? '');
$principal_name = $is_external ? ($exam_data['principal_name'] ?? '') : ($school_settings['principal_name'] ?? '');
$principal_title = $is_external ? ($exam_data['principal_title'] ?? 'مدير المدرسة') : ($school_settings['principal_title'] ?? 'مدير المدرسة');
$teacher_name = $is_external ? ($exam_data['teacher_name'] ?? '') : ($exam_data['teacher_name'] ?? '');
$stage = $is_external ? ($exam_data['stage'] ?? '') : ($school_settings['stage'] ?? '');
$academic_year = $is_external ? ($exam_data['academic_year'] ?? '') : ($school_settings['academic_year'] ?? '');
$semester = $is_external ? ($exam_data['semester'] ?? '') : ($school_settings['semester'] ?? '');

// تصدير Excel مع الرسوم البيانية
if ($type === 'excel') {
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="تقرير_' . ($exam_data['exam_name'] ?? 'الاختبار') . '_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    // إنشاء ملف HTML يُفتح في Excel مع رسوم بيانية كصور
    ?>
<!DOCTYPE html>
<html dir="rtl">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
        th, td { border: 1px solid #000; padding: 8px; text-align: center; }
        th { background-color: #4472C4; color: white; font-weight: bold; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h1 { margin: 5px 0; }
        .excellent { background-color: #C6EFCE; color: #006100; }
        .very-good { background-color: #BDD7EE; color: #1F4E79; }
        .good { background-color: #FFE699; color: #806000; }
        .pass { background-color: #F8CBAD; color: #974706; }
        .fail { background-color: #FFC7CE; color: #9C0006; }
        .stats-table td { font-size: 14px; font-weight: bold; }
        .section-title { background-color: #2F5496; color: white; font-size: 16px; font-weight: bold; padding: 10px; }
        .chart-container { text-align: center; margin: 20px 0; }
        .chart-container img { max-width: 400px; }
    </style>
</head>
<body>
    <!-- ترويسة المدرسة -->
    <div class="header">
        <h2><?php echo $ministry_name; ?></h2>
        <?php if ($education_dept): ?><h3><?php echo $education_dept; ?></h3><?php endif; ?>
        <?php if ($school_name): ?><h2><?php echo $school_name; ?></h2><?php endif; ?>
        <?php if ($stage): ?><h3><?php echo $stage; ?></h3><?php endif; ?>
        <?php if ($academic_year || $semester): ?>
            <h4><?php echo $academic_year; ?> <?php echo $semester; ?></h4>
        <?php endif; ?>
    </div>
    
    <table>
        <tr class="section-title"><td colspan="4">📊 تقرير تحليل نتائج الاختبار</td></tr>
    </table>
    
    <!-- معلومات الاختبار -->
    <table>
        <tr>
            <th>اسم الاختبار</th>
            <td><?php echo htmlspecialchars($exam_data['exam_name'] ?? $exam_data['name'] ?? ''); ?></td>
            <th>المادة</th>
            <td><?php echo htmlspecialchars($exam_data['subject_name'] ?? ''); ?></td>
        </tr>
        <tr>
            <th>المعلم/ة</th>
            <td><?php echo htmlspecialchars($teacher_name); ?></td>
            <th>الدرجة الكلية</th>
            <td><?php echo $total_score; ?></td>
        </tr>
        <tr>
            <th>عدد الطلاب</th>
            <td><?php echo $stats['total']; ?></td>
            <th>تاريخ التقرير</th>
            <td><?php echo date('Y-m-d'); ?></td>
        </tr>
        <?php if ($principal_name): ?>
        <tr>
            <th><?php echo $principal_title; ?></th>
            <td colspan="3"><?php echo htmlspecialchars($principal_name); ?></td>
        </tr>
        <?php endif; ?>
    </table>
    
    <!-- الإحصائيات -->
    <table>
        <tr class="section-title"><td colspan="6">📈 ملخص الإحصائيات</td></tr>
    </table>
    
    <table class="stats-table">
        <tr>
            <th>المتوسط العام</th>
            <th>أعلى درجة</th>
            <th>أدنى درجة</th>
            <th>نسبة النجاح</th>
            <th>عدد الناجحين</th>
            <th>عدد الراسبين</th>
        </tr>
        <tr>
            <td><?php echo $stats['avg']; ?>%</td>
            <td><?php echo round($stats['max'], 1); ?>%</td>
            <td><?php echo round($stats['min'], 1); ?>%</td>
            <td><?php echo $stats['pass_rate']; ?>%</td>
            <td><?php echo $stats['total'] - $stats['fail']; ?></td>
            <td><?php echo $stats['fail']; ?></td>
        </tr>
    </table>
    
    <!-- توزيع التقديرات -->
    <table>
        <tr class="section-title"><td colspan="6">📊 توزيع التقديرات</td></tr>
    </table>
    
    <table>
        <tr>
            <th class="excellent">ممتاز (90%+)</th>
            <th class="very-good">جيد جداً (80-89%)</th>
            <th class="good">جيد (70-79%)</th>
            <th class="pass">مقبول (60-69%)</th>
            <th class="fail">ضعيف (أقل من 60%)</th>
            <th>الإجمالي</th>
        </tr>
        <tr>
            <td class="excellent"><?php echo $stats['excellent']; ?></td>
            <td class="very-good"><?php echo $stats['very_good']; ?></td>
            <td class="good"><?php echo $stats['good']; ?></td>
            <td class="pass"><?php echo $stats['pass']; ?></td>
            <td class="fail"><?php echo $stats['fail']; ?></td>
            <td><strong><?php echo $stats['total']; ?></strong></td>
        </tr>
        <tr>
            <td class="excellent"><?php echo $stats['total'] > 0 ? round($stats['excellent']/$stats['total']*100,1) : 0; ?>%</td>
            <td class="very-good"><?php echo $stats['total'] > 0 ? round($stats['very_good']/$stats['total']*100,1) : 0; ?>%</td>
            <td class="good"><?php echo $stats['total'] > 0 ? round($stats['good']/$stats['total']*100,1) : 0; ?>%</td>
            <td class="pass"><?php echo $stats['total'] > 0 ? round($stats['pass']/$stats['total']*100,1) : 0; ?>%</td>
            <td class="fail"><?php echo $stats['total'] > 0 ? round($stats['fail']/$stats['total']*100,1) : 0; ?>%</td>
            <td>100%</td>
        </tr>
    </table>
    
    <!-- مقارنة الفصول -->
    <?php if (count($by_class) > 1): ?>
    <table>
        <tr class="section-title"><td colspan="10">📋 مقارنة الفصول</td></tr>
    </table>
    
    <table>
        <tr>
            <th>الفصل</th>
            <th>عدد الطلاب</th>
            <th class="excellent">ممتاز</th>
            <th class="very-good">جيد جداً</th>
            <th class="good">جيد</th>
            <th class="pass">مقبول</th>
            <th class="fail">ضعيف</th>
            <th>المتوسط</th>
            <th>نسبة النجاح</th>
        </tr>
        <?php foreach ($by_class as $class_name => $class_data): ?>
            <?php 
            $class_count = count($class_data['students']);
            $class_avg = $class_count > 0 ? round($class_data['sum'] / $class_count, 1) : 0;
            $class_pass_rate = $class_count > 0 ? round(($class_count - $class_data['fail']) / $class_count * 100, 1) : 0;
            ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($class_name); ?></strong></td>
                <td><?php echo $class_count; ?></td>
                <td class="excellent"><?php echo $class_data['excellent']; ?></td>
                <td class="very-good"><?php echo $class_data['very_good']; ?></td>
                <td class="good"><?php echo $class_data['good']; ?></td>
                <td class="pass"><?php echo $class_data['pass']; ?></td>
                <td class="fail"><?php echo $class_data['fail']; ?></td>
                <td><strong><?php echo $class_avg; ?>%</strong></td>
                <td><strong><?php echo $class_pass_rate; ?>%</strong></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
    
    <!-- تفاصيل كل فصل -->
    <?php foreach ($by_class as $class_name => $class_data): ?>
    <table>
        <tr class="section-title"><td colspan="6">🎓 نتائج <?php echo htmlspecialchars($class_name); ?> (<?php echo count($class_data['students']); ?> طالب)</td></tr>
    </table>
    
    <table>
        <tr>
            <th>#</th>
            <th>اسم الطالب</th>
            <th>الدرجة</th>
            <th>النسبة</th>
            <th>التقدير</th>
        </tr>
        <?php 
        // ترتيب حسب الدرجة تنازلياً
        usort($class_data['students'], function($a, $b) {
            return $b['percentage'] - $a['percentage'];
        });
        ?>
        <?php foreach ($class_data['students'] as $index => $student): ?>
            <?php $grade = getGrade($student['percentage']); ?>
            <tr>
                <td><?php echo $index + 1; ?></td>
                <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                <td><?php echo $student['score']; ?>/<?php echo $total_score; ?></td>
                <td><?php echo round($student['percentage'], 1); ?>%</td>
                <td class="<?php echo $grade['class']; ?>"><?php echo $grade['text']; ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endforeach; ?>
    
    <!-- التوقيعات -->
    <br><br>
    <table>
        <tr>
            <th>المعلم/ة</th>
            <th>المشرف/ة التربوي</th>
            <th><?php echo $principal_title; ?></th>
        </tr>
        <tr style="height: 50px;">
            <td><?php echo htmlspecialchars($teacher_name); ?></td>
            <td></td>
            <td><?php echo htmlspecialchars($principal_name); ?></td>
        </tr>
    </table>
    
    <p style="text-align: center; margin-top: 30px; color: #666;">
        تم إنشاء هذا التقرير بواسطة نظام الاختبارات الذكي - <?php echo date('Y-m-d H:i'); ?>
    </p>
</body>
</html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير نتائج الاختبار</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        /* الترويسة */
        .report-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .school-info {
            margin-bottom: 20px;
        }
        
        .school-info h2 {
            font-size: 1.5em;
            margin-bottom: 5px;
        }
        
        .school-info h3 {
            font-size: 1.2em;
            font-weight: 400;
            opacity: 0.9;
        }
        
        .report-title {
            background: rgba(255,255,255,0.1);
            padding: 15px 30px;
            border-radius: 10px;
            display: inline-block;
            margin-top: 15px;
        }
        
        .report-title h1 {
            font-size: 1.8em;
        }
        
        /* أزرار التصدير */
        .export-buttons {
            padding: 20px;
            background: #f8f9fa;
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            border-bottom: 1px solid #eee;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-family: inherit;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-success { background: #27ae60; color: white; }
        .btn-primary { background: #3498db; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        /* معلومات الاختبار */
        .exam-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            padding: 20px;
            background: #f8f9fa;
        }
        
        .info-item {
            background: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #eee;
        }
        
        .info-item label {
            display: block;
            color: #7f8c8d;
            font-size: 0.9em;
            margin-bottom: 5px;
        }
        
        .info-item span {
            font-size: 1.2em;
            font-weight: 600;
            color: #2c3e50;
        }
        
        /* الإحصائيات */
        .stats-section {
            padding: 20px;
        }
        
        .section-title {
            font-size: 1.3em;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #3498db;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            color: white;
        }
        
        .stat-card.total { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-card.excellent { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); }
        .stat-card.very-good { background: linear-gradient(135deg, #2980b9 0%, #3498db 100%); }
        .stat-card.good { background: linear-gradient(135deg, #f39c12 0%, #f1c40f 100%); }
        .stat-card.pass { background: linear-gradient(135deg, #e67e22 0%, #d35400 100%); }
        .stat-card.fail { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); }
        
        .stat-card .number {
            font-size: 2.5em;
            font-weight: bold;
        }
        
        .stat-card .label {
            font-size: 0.95em;
            opacity: 0.9;
        }
        
        /* الرسوم البيانية */
        .charts-section {
            padding: 20px;
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
        }
        
        .chart-container {
            background: white;
            border: 1px solid #eee;
            border-radius: 12px;
            padding: 20px;
        }
        
        .chart-container h4 {
            color: #2c3e50;
            margin-bottom: 15px;
            text-align: center;
        }
        
        /* الجداول */
        .table-section {
            padding: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: center;
            border: 1px solid #ddd;
        }
        
        th {
            background: #3498db;
            color: white;
            font-weight: 600;
        }
        
        tr:nth-child(even) {
            background: #f8f9fa;
        }
        
        tr:hover {
            background: #e8f4fc;
        }
        
        .grade-excellent { background: #d5f5e3 !important; color: #1e8449; font-weight: bold; }
        .grade-very-good { background: #d6eaf8 !important; color: #1a5276; font-weight: bold; }
        .grade-good { background: #fef9e7 !important; color: #9a7d0a; font-weight: bold; }
        .grade-pass { background: #fdebd0 !important; color: #9c640c; font-weight: bold; }
        .grade-fail { background: #fadbd8 !important; color: #922b21; font-weight: bold; }
        
        /* التوقيعات */
        .signatures {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            padding: 30px;
            margin-top: 30px;
            border-top: 2px solid #eee;
        }
        
        .signature-box {
            text-align: center;
        }
        
        .signature-box label {
            display: block;
            color: #7f8c8d;
            margin-bottom: 30px;
        }
        
        .signature-box .line {
            border-top: 1px solid #333;
            padding-top: 10px;
            font-weight: 500;
        }
        
        /* طباعة */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .container {
                box-shadow: none;
            }
            
            .export-buttons {
                display: none !important;
            }
            
            .chart-container {
                break-inside: avoid;
            }
            
            table {
                page-break-inside: auto;
            }
            
            tr {
                page-break-inside: avoid;
            }
        }
        
        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .signatures {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- ترويسة التقرير -->
        <div class="report-header">
            <div class="school-info">
                <h2><?php echo $ministry_name ?: 'وزارة التعليم'; ?></h2>
                <?php if ($education_dept): ?><h3><?php echo $education_dept; ?></h3><?php endif; ?>
                <?php if ($school_name): ?><h2><?php echo $school_name; ?></h2><?php endif; ?>
                <?php if ($stage): ?><h3><?php echo $stage; ?></h3><?php endif; ?>
                <?php if ($academic_year || $semester): ?>
                    <h3><?php echo $academic_year; ?> - <?php echo $semester; ?></h3>
                <?php endif; ?>
            </div>
            <div class="report-title">
                <h1>📊 تقرير تحليل نتائج الاختبار</h1>
            </div>
        </div>
        
        <!-- أزرار التصدير -->
        <div class="export-buttons">
            <?php 
            $export_param = $is_external ? "external_id=$external_id" : "exam_id=$exam_id";
            ?>
            <a href="report.php?<?php echo $export_param; ?>&type=excel" class="btn btn-success">📥 تحميل Excel</a>
            <button onclick="window.print()" class="btn btn-primary">🖨️ طباعة / PDF</button>
            <a href="<?php echo $is_external ? 'external_results.php' : 'results.php'; ?>" class="btn btn-secondary">← رجوع</a>
        </div>
        
        <!-- معلومات الاختبار -->
        <div class="exam-info">
            <div class="info-item">
                <label>📝 اسم الاختبار</label>
                <span><?php echo htmlspecialchars($exam_data['exam_name'] ?? $exam_data['name'] ?? ''); ?></span>
            </div>
            <div class="info-item">
                <label>📚 المادة</label>
                <span><?php echo htmlspecialchars($exam_data['subject_name'] ?? 'غير محدد'); ?></span>
            </div>
            <div class="info-item">
                <label>👨‍🏫 المعلم/ة</label>
                <span><?php echo htmlspecialchars($teacher_name ?: 'غير محدد'); ?></span>
            </div>
            <div class="info-item">
                <label>📊 الدرجة الكلية</label>
                <span><?php echo $total_score; ?></span>
            </div>
            <div class="info-item">
                <label>👥 عدد الطلاب</label>
                <span><?php echo $stats['total']; ?></span>
            </div>
            <div class="info-item">
                <label>📅 تاريخ التقرير</label>
                <span><?php echo date('Y-m-d'); ?></span>
            </div>
        </div>
        
        <!-- الإحصائيات -->
        <div class="stats-section">
            <h3 class="section-title">📈 ملخص الإحصائيات</h3>
            
            <div class="stats-grid">
                <div class="stat-card total">
                    <div class="number"><?php echo $stats['total']; ?></div>
                    <div class="label">إجمالي الطلاب</div>
                </div>
                <div class="stat-card excellent">
                    <div class="number"><?php echo $stats['excellent']; ?></div>
                    <div class="label">ممتاز</div>
                </div>
                <div class="stat-card very-good">
                    <div class="number"><?php echo $stats['very_good']; ?></div>
                    <div class="label">جيد جداً</div>
                </div>
                <div class="stat-card good">
                    <div class="number"><?php echo $stats['good']; ?></div>
                    <div class="label">جيد</div>
                </div>
                <div class="stat-card pass">
                    <div class="number"><?php echo $stats['pass']; ?></div>
                    <div class="label">مقبول</div>
                </div>
                <div class="stat-card fail">
                    <div class="number"><?php echo $stats['fail']; ?></div>
                    <div class="label">ضعيف</div>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card" style="background: linear-gradient(135deg, #00b894 0%, #00cec9 100%);">
                    <div class="number"><?php echo $stats['avg']; ?>%</div>
                    <div class="label">المتوسط العام</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #0984e3 0%, #74b9ff 100%);">
                    <div class="number"><?php echo round($stats['max'], 1); ?>%</div>
                    <div class="label">أعلى درجة</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #6c5ce7 0%, #a29bfe 100%);">
                    <div class="number"><?php echo $stats['pass_rate']; ?>%</div>
                    <div class="label">نسبة النجاح</div>
                </div>
            </div>
        </div>
        
        <!-- الرسوم البيانية -->
        <div class="charts-section">
            <h3 class="section-title">📊 الرسوم البيانية</h3>
            
            <div class="charts-grid">
                <div class="chart-container">
                    <h4>توزيع التقديرات</h4>
                    <canvas id="pieChart"></canvas>
                </div>
                
                <?php if (count($by_class) > 1): ?>
                <div class="chart-container">
                    <h4>مقارنة متوسط الفصول</h4>
                    <canvas id="barChart"></canvas>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if (count($by_class) > 1): ?>
            <div class="charts-grid" style="margin-top: 20px;">
                <div class="chart-container">
                    <h4>التقديرات حسب الفصول</h4>
                    <canvas id="stackedChart"></canvas>
                </div>
                
                <div class="chart-container">
                    <h4>نسب النجاح في الفصول</h4>
                    <canvas id="lineChart"></canvas>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- مقارنة الفصول -->
        <?php if (count($by_class) > 1): ?>
        <div class="table-section">
            <h3 class="section-title">📋 مقارنة الفصول</h3>
            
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
                    <?php foreach ($by_class as $class_name => $class_data): ?>
                        <?php 
                        $class_count = count($class_data['students']);
                        $class_avg = $class_count > 0 ? round($class_data['sum'] / $class_count, 1) : 0;
                        $class_pass_rate = $class_count > 0 ? round(($class_count - $class_data['fail']) / $class_count * 100, 1) : 0;
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($class_name); ?></strong></td>
                            <td><?php echo $class_count; ?></td>
                            <td class="grade-excellent"><?php echo $class_data['excellent']; ?></td>
                            <td class="grade-very-good"><?php echo $class_data['very_good']; ?></td>
                            <td class="grade-good"><?php echo $class_data['good']; ?></td>
                            <td class="grade-pass"><?php echo $class_data['pass']; ?></td>
                            <td class="grade-fail"><?php echo $class_data['fail']; ?></td>
                            <td><strong><?php echo $class_avg; ?>%</strong></td>
                            <td><strong><?php echo $class_pass_rate; ?>%</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- تفاصيل كل فصل -->
        <?php foreach ($by_class as $class_name => $class_data): ?>
        <div class="table-section">
            <h3 class="section-title">🎓 نتائج <?php echo htmlspecialchars($class_name); ?> (<?php echo count($class_data['students']); ?> طالب)</h3>
            
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>اسم الطالب</th>
                        <th>الدرجة</th>
                        <th>النسبة</th>
                        <th>التقدير</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    usort($class_data['students'], function($a, $b) {
                        return $b['percentage'] - $a['percentage'];
                    });
                    ?>
                    <?php foreach ($class_data['students'] as $index => $student): ?>
                        <?php $grade = getGrade($student['percentage']); ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                            <td><?php echo $student['score']; ?>/<?php echo $total_score; ?></td>
                            <td><?php echo round($student['percentage'], 1); ?>%</td>
                            <td class="grade-<?php echo $grade['class']; ?>"><?php echo $grade['text']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
        
        <!-- التوقيعات -->
        <div class="signatures">
            <div class="signature-box">
                <label>المعلم/ة</label>
                <div class="line"><?php echo htmlspecialchars($teacher_name); ?></div>
            </div>
            <div class="signature-box">
                <label>المشرف/ة التربوي</label>
                <div class="line"></div>
            </div>
            <div class="signature-box">
                <label><?php echo $principal_title; ?></label>
                <div class="line"><?php echo htmlspecialchars($principal_name); ?></div>
            </div>
        </div>
        
        <p style="text-align: center; padding: 20px; color: #7f8c8d; font-size: 0.9em;">
            تم إنشاء هذا التقرير بواسطة نظام الاختبارات الذكي - <?php echo date('Y-m-d H:i'); ?>
        </p>
    </div>
    
    <script>
        // بيانات الرسوم البيانية
        const gradesData = {
            labels: ['ممتاز', 'جيد جداً', 'جيد', 'مقبول', 'ضعيف'],
            datasets: [{
                data: [<?php echo $stats['excellent']; ?>, <?php echo $stats['very_good']; ?>, <?php echo $stats['good']; ?>, <?php echo $stats['pass']; ?>, <?php echo $stats['fail']; ?>],
                backgroundColor: ['#27ae60', '#2980b9', '#f39c12', '#e67e22', '#e74c3c']
            }]
        };
        
        // رسم دائري
        new Chart(document.getElementById('pieChart'), {
            type: 'doughnut',
            data: gradesData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        <?php if (count($by_class) > 1): ?>
        // بيانات الفصول
        const classLabels = [<?php echo "'" . implode("','", array_keys($by_class)) . "'"; ?>];
        const classAverages = [<?php 
            $avgs = [];
            foreach ($by_class as $c) {
                $count = count($c['students']);
                $avgs[] = $count > 0 ? round($c['sum'] / $count, 1) : 0;
            }
            echo implode(',', $avgs);
        ?>];
        const classPassRates = [<?php 
            $rates = [];
            foreach ($by_class as $c) {
                $count = count($c['students']);
                $rates[] = $count > 0 ? round(($count - $c['fail']) / $count * 100, 1) : 0;
            }
            echo implode(',', $rates);
        ?>];
        
        // رسم أعمدة
        new Chart(document.getElementById('barChart'), {
            type: 'bar',
            data: {
                labels: classLabels,
                datasets: [{
                    label: 'المتوسط %',
                    data: classAverages,
                    backgroundColor: '#3498db'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true, max: 100 }
                }
            }
        });
        
        // رسم مكدس
        new Chart(document.getElementById('stackedChart'), {
            type: 'bar',
            data: {
                labels: classLabels,
                datasets: [
                    {
                        label: 'ممتاز',
                        data: [<?php echo implode(',', array_column($by_class, 'excellent')); ?>],
                        backgroundColor: '#27ae60'
                    },
                    {
                        label: 'جيد جداً',
                        data: [<?php echo implode(',', array_column($by_class, 'very_good')); ?>],
                        backgroundColor: '#2980b9'
                    },
                    {
                        label: 'جيد',
                        data: [<?php echo implode(',', array_column($by_class, 'good')); ?>],
                        backgroundColor: '#f39c12'
                    },
                    {
                        label: 'مقبول',
                        data: [<?php echo implode(',', array_column($by_class, 'pass')); ?>],
                        backgroundColor: '#e67e22'
                    },
                    {
                        label: 'ضعيف',
                        data: [<?php echo implode(',', array_column($by_class, 'fail')); ?>],
                        backgroundColor: '#e74c3c'
                    }
                ]
            },
            options: {
                responsive: true,
                scales: {
                    x: { stacked: true },
                    y: { stacked: true }
                }
            }
        });
        
        // رسم خطي
        new Chart(document.getElementById('lineChart'), {
            type: 'line',
            data: {
                labels: classLabels,
                datasets: [{
                    label: 'نسبة النجاح %',
                    data: classPassRates,
                    borderColor: '#27ae60',
                    backgroundColor: 'rgba(39, 174, 96, 0.1)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true, max: 100 }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
