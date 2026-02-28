<?php
/**
 * لوحة التحكم الرئيسية - بطاقات ورسوم بيانية
 */

// جلب الإحصائيات
try {
    // إجمالي الطلاب المختبرين
    if ($is_admin) {
        $totalStudents = $pdo->query("SELECT COUNT(DISTINCT student_name) FROM sessions")->fetchColumn();
        $totalSessions = $pdo->query("SELECT COUNT(*) FROM sessions WHERE is_completed = 1")->fetchColumn();
        $totalQuestions = $pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();
        $totalExams = $pdo->query("SELECT COUNT(*) FROM exams")->fetchColumn();
        $totalSubjects = $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
        $totalTeachers = $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
        
        // متوسط الدرجات
        $avgScore = $pdo->query("SELECT ROUND(AVG(percentage), 1) FROM sessions WHERE is_completed = 1 AND percentage > 0")->fetchColumn();
        
        // نسبة النجاح
        $passRate = $pdo->query("SELECT ROUND(COUNT(CASE WHEN percentage >= 60 THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0), 1) FROM sessions WHERE is_completed = 1 AND percentage > 0")->fetchColumn();
        
        // أعلى درجة
        $topScore = $pdo->query("SELECT MAX(percentage) FROM sessions WHERE is_completed = 1")->fetchColumn();
        
        // أحدث الجلسات
        $recentSessions = $pdo->query("SELECT s.*, sub.name as subject_name, e.name as exam_name, c.name as class_name
                                        FROM sessions s 
                                        LEFT JOIN exams e ON s.exam_id = e.id 
                                        LEFT JOIN subjects sub ON e.subject_id = sub.id 
                                        LEFT JOIN classes c ON s.class_id = c.id 
                                        WHERE s.is_completed = 1 
                                        ORDER BY s.created_at DESC LIMIT 10")->fetchAll();
        
        // توزيع التقديرات
        $gradeDistribution = $pdo->query("SELECT 
            COUNT(CASE WHEN percentage >= 90 THEN 1 END) as excellent,
            COUNT(CASE WHEN percentage >= 80 AND percentage < 90 THEN 1 END) as very_good,
            COUNT(CASE WHEN percentage >= 70 AND percentage < 80 THEN 1 END) as good,
            COUNT(CASE WHEN percentage >= 60 AND percentage < 70 THEN 1 END) as acceptable,
            COUNT(CASE WHEN percentage < 60 THEN 1 END) as weak
            FROM sessions WHERE is_completed = 1 AND percentage > 0")->fetch();
        
        // إحصائيات حسب المادة
        $subjectStats = $pdo->query("SELECT sub.name, 
            COUNT(s.id) as total_students,
            ROUND(AVG(s.percentage), 1) as avg_score,
            ROUND(COUNT(CASE WHEN s.percentage >= 60 THEN 1 END) * 100.0 / NULLIF(COUNT(s.id), 0), 1) as pass_rate
            FROM sessions s 
            LEFT JOIN exams e ON s.exam_id = e.id 
            LEFT JOIN subjects sub ON e.subject_id = sub.id 
            WHERE s.is_completed = 1 AND s.percentage > 0 AND sub.name IS NOT NULL
            GROUP BY sub.id, sub.name 
            ORDER BY avg_score DESC")->fetchAll();
        
        // إحصائيات حسب الفصل
        $classStats = $pdo->query("SELECT c.name, 
            COUNT(s.id) as total_students,
            ROUND(AVG(s.percentage), 1) as avg_score
            FROM sessions s 
            LEFT JOIN classes c ON s.class_id = c.id 
            WHERE s.is_completed = 1 AND s.percentage > 0 AND c.name IS NOT NULL
            GROUP BY c.id, c.name 
            ORDER BY avg_score DESC")->fetchAll();
        
        // اختبارات تحتاج تصحيح
        $needsGrading = $pdo->query("SELECT COUNT(*) FROM sessions WHERE is_completed = 1 AND (requires_grading = 1 OR is_fully_graded = 0) AND requires_grading IS NOT NULL")->fetchColumn();
        
        // اختبارات اليوم
        $todaySessions = $pdo->query("SELECT COUNT(*) FROM sessions WHERE DATE(created_at) = CURDATE()")->fetchColumn();
        
        // إحصائيات هذا الأسبوع
        $weekSessions = $pdo->query("SELECT COUNT(*) FROM sessions WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
        
        // نشاط آخر 7 أيام
        $dailyActivity = $pdo->query("SELECT DATE(created_at) as day, COUNT(*) as count 
                                       FROM sessions 
                                       WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
                                       GROUP BY DATE(created_at) 
                                       ORDER BY day")->fetchAll();
        
    } else {
        $totalStudents = $pdo->prepare("SELECT COUNT(DISTINCT s.student_name) FROM sessions s LEFT JOIN exams e ON s.exam_id = e.id LEFT JOIN subjects sub ON e.subject_id = sub.id WHERE sub.teacher_id = ?");
        $totalStudents->execute([$teacher_id]);
        $totalStudents = $totalStudents->fetchColumn();
        
        $totalSessions_stmt = $pdo->prepare("SELECT COUNT(*) FROM sessions s LEFT JOIN exams e ON s.exam_id = e.id LEFT JOIN subjects sub ON e.subject_id = sub.id WHERE sub.teacher_id = ? AND s.is_completed = 1");
        $totalSessions_stmt->execute([$teacher_id]);
        $totalSessions = $totalSessions_stmt->fetchColumn();
        
        $totalQuestions = count($questions);
        $totalExams = count($exams);
        $totalSubjects = count($subjects);
        $totalTeachers = 1;
        
        $avgScore_stmt = $pdo->prepare("SELECT ROUND(AVG(s.percentage), 1) FROM sessions s LEFT JOIN exams e ON s.exam_id = e.id LEFT JOIN subjects sub ON e.subject_id = sub.id WHERE sub.teacher_id = ? AND s.is_completed = 1 AND s.percentage > 0");
        $avgScore_stmt->execute([$teacher_id]);
        $avgScore = $avgScore_stmt->fetchColumn();
        
        $passRate_stmt = $pdo->prepare("SELECT ROUND(COUNT(CASE WHEN s.percentage >= 60 THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0), 1) FROM sessions s LEFT JOIN exams e ON s.exam_id = e.id LEFT JOIN subjects sub ON e.subject_id = sub.id WHERE sub.teacher_id = ? AND s.is_completed = 1 AND s.percentage > 0");
        $passRate_stmt->execute([$teacher_id]);
        $passRate = $passRate_stmt->fetchColumn();
        
        $topScore_stmt = $pdo->prepare("SELECT MAX(s.percentage) FROM sessions s LEFT JOIN exams e ON s.exam_id = e.id LEFT JOIN subjects sub ON e.subject_id = sub.id WHERE sub.teacher_id = ? AND s.is_completed = 1");
        $topScore_stmt->execute([$teacher_id]);
        $topScore = $topScore_stmt->fetchColumn();
        
        $recentSessions_stmt = $pdo->prepare("SELECT s.*, sub.name as subject_name, e.name as exam_name, c.name as class_name
                                               FROM sessions s 
                                               LEFT JOIN exams e ON s.exam_id = e.id 
                                               LEFT JOIN subjects sub ON e.subject_id = sub.id 
                                               LEFT JOIN classes c ON s.class_id = c.id 
                                               WHERE sub.teacher_id = ? AND s.is_completed = 1 
                                               ORDER BY s.created_at DESC LIMIT 10");
        $recentSessions_stmt->execute([$teacher_id]);
        $recentSessions = $recentSessions_stmt->fetchAll();
        
        $gradeDistribution_stmt = $pdo->prepare("SELECT 
            COUNT(CASE WHEN s.percentage >= 90 THEN 1 END) as excellent,
            COUNT(CASE WHEN s.percentage >= 80 AND s.percentage < 90 THEN 1 END) as very_good,
            COUNT(CASE WHEN s.percentage >= 70 AND s.percentage < 80 THEN 1 END) as good,
            COUNT(CASE WHEN s.percentage >= 60 AND s.percentage < 70 THEN 1 END) as acceptable,
            COUNT(CASE WHEN s.percentage < 60 THEN 1 END) as weak
            FROM sessions s LEFT JOIN exams e ON s.exam_id = e.id LEFT JOIN subjects sub ON e.subject_id = sub.id 
            WHERE sub.teacher_id = ? AND s.is_completed = 1 AND s.percentage > 0");
        $gradeDistribution_stmt->execute([$teacher_id]);
        $gradeDistribution = $gradeDistribution_stmt->fetch();
        
        $subjectStats_stmt = $pdo->prepare("SELECT sub.name, 
            COUNT(s.id) as total_students,
            ROUND(AVG(s.percentage), 1) as avg_score,
            ROUND(COUNT(CASE WHEN s.percentage >= 60 THEN 1 END) * 100.0 / NULLIF(COUNT(s.id), 0), 1) as pass_rate
            FROM sessions s LEFT JOIN exams e ON s.exam_id = e.id LEFT JOIN subjects sub ON e.subject_id = sub.id 
            WHERE sub.teacher_id = ? AND s.is_completed = 1 AND s.percentage > 0 AND sub.name IS NOT NULL
            GROUP BY sub.id, sub.name ORDER BY avg_score DESC");
        $subjectStats_stmt->execute([$teacher_id]);
        $subjectStats = $subjectStats_stmt->fetchAll();
        
        $classStats_stmt = $pdo->prepare("SELECT c.name, 
            COUNT(s.id) as total_students,
            ROUND(AVG(s.percentage), 1) as avg_score
            FROM sessions s LEFT JOIN exams e ON s.exam_id = e.id LEFT JOIN subjects sub ON e.subject_id = sub.id 
            LEFT JOIN classes c ON s.class_id = c.id 
            WHERE sub.teacher_id = ? AND s.is_completed = 1 AND s.percentage > 0 AND c.name IS NOT NULL
            GROUP BY c.id, c.name ORDER BY avg_score DESC");
        $classStats_stmt->execute([$teacher_id]);
        $classStats = $classStats_stmt->fetchAll();
        
        $needsGrading = 0;
        $todaySessions = 0;
        $weekSessions = 0;
        $dailyActivity = [];
    }
    
    // القيم الافتراضية
    $avgScore = $avgScore ?: 0;
    $passRate = $passRate ?: 0;
    $topScore = $topScore ?: 0;
    $needsGrading = $needsGrading ?: 0;
    $todaySessions = $todaySessions ?: 0;
    $weekSessions = $weekSessions ?: 0;
    if (!$gradeDistribution) {
        $gradeDistribution = ['excellent' => 0, 'very_good' => 0, 'good' => 0, 'acceptable' => 0, 'weak' => 0];
    }
    
} catch (Exception $e) {
    $totalStudents = $totalSessions = $totalQuestions = $totalExams = $totalSubjects = $totalTeachers = 0;
    $avgScore = $passRate = $topScore = $needsGrading = $todaySessions = $weekSessions = 0;
    $gradeDistribution = ['excellent' => 0, 'very_good' => 0, 'good' => 0, 'acceptable' => 0, 'weak' => 0];
    $subjectStats = $classStats = $recentSessions = $dailyActivity = [];
}
?>

<!-- مرحباً -->
<div style="margin-bottom: 30px; border-bottom: 1px solid var(--border-color); padding-bottom: 18px;">
    <h2 style="font-size: 1.8rem; color: var(--primary); margin-bottom: 6px; font-weight: 700;">
       <i class="fas fa-chart-pie"></i> نظرة عامة على النظام
    </h2>
    <p style="color: var(--text-muted); font-size: 1rem; margin: 0;">
        <i class="fas fa-calendar-day"></i> <?php echo date('l, j F Y'); ?> | 
        <i class="fas fa-user-tag"></i> <?php echo $is_admin ? 'مدير النظام' : 'معلم المادة'; ?>
    </p>
</div>

<!-- البطاقات الإحصائية الرئيسية -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px;">
    
    <!-- طلاب مختبرين -->
    <div class="card" style="border-right: 4px solid var(--primary); padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">طالب مختبر</div>
                <div style="font-size: 2rem; font-weight: 800; color: var(--primary);"><?php echo number_format($totalStudents); ?></div>
            </div>
            <div style="width: 56px; height: 56px; background: rgba(27, 42, 74, 0.15); border-radius: 14px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-user-graduate" style="font-size: 1.8rem; color: var(--primary);"></i>
            </div>
        </div>
    </div>
    
    <!-- اختبارات مكتملة -->
    <div class="card" style="border-right: 4px solid var(--secondary); padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">اختبار مكتمل</div>
                <div style="font-size: 2rem; font-weight: 800; color: #2F855A;"><?php echo number_format($totalSessions); ?></div>
            </div>
            <div style="width: 56px; height: 56px; background: rgba(97, 208, 155, 0.2); border-radius: 14px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-check-double" style="font-size: 1.8rem; color: #2F855A;"></i>
            </div>
        </div>
    </div>
    
    <!-- متوسط الدرجات -->
    <div class="card" style="border-right: 4px solid var(--accent); padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">متوسط الدرجات</div>
                <div style="font-size: 2rem; font-weight: 800; color: var(--accent);"><?php echo $avgScore; ?>%</div>
            </div>
            <div style="width: 56px; height: 56px; background: rgba(59, 130, 246, 0.15); border-radius: 14px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-percentage" style="font-size: 1.8rem; color: var(--accent);"></i>
            </div>
        </div>
    </div>
    
    <!-- نسبة النجاح -->
    <div class="card" style="border-right: 4px solid var(--warning); padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">نسبة النجاح</div>
                <div style="font-size: 2rem; font-weight: 800; color: #975A16;"><?php echo $passRate; ?>%</div>
            </div>
            <div style="width: 56px; height: 56px; background: rgba(236, 201, 75, 0.2); border-radius: 14px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-trophy" style="font-size: 1.8rem; color: #B7791F;"></i>
            </div>
        </div>
    </div>
</div>

<!-- البطاقات الصغيرة -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; margin-bottom: 30px;">
    
    <div class="card" style="text-align: center; padding: 20px;">
        <div style="width: 50px; height: 50px; background: rgba(27, 42, 74, 0.12); border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 10px;">
            <i class="fas fa-question-circle" style="font-size: 1.6rem; color: var(--primary);"></i>
        </div>
        <div style="font-size: 1.6rem; font-weight: 800; color: var(--text-dark);"><?php echo number_format($totalQuestions); ?></div>
        <div style="font-size: 0.8rem; color: var(--text-muted);">سؤال مسجل</div>
    </div>
    
    <div class="card" style="text-align: center; padding: 20px;">
        <div style="width: 50px; height: 50px; background: rgba(59, 130, 246, 0.12); border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 10px;">
            <i class="fas fa-file-alt" style="font-size: 1.6rem; color: var(--accent);"></i>
        </div>
        <div style="font-size: 1.6rem; font-weight: 800; color: var(--text-dark);"><?php echo number_format($totalExams); ?></div>
        <div style="font-size: 0.8rem; color: var(--text-muted);">اختبار نشط</div>
    </div>
    
    <div class="card" style="text-align: center; padding: 20px;">
        <div style="width: 50px; height: 50px; background: rgba(97, 208, 155, 0.15); border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 10px;">
            <i class="fas fa-book" style="font-size: 1.6rem; color: #2F855A;"></i>
        </div>
        <div style="font-size: 1.6rem; font-weight: 800; color: var(--text-dark);"><?php echo number_format($totalSubjects); ?></div>
        <div style="font-size: 0.8rem; color: var(--text-muted);">مادة تعليمية</div>
    </div>
    
    <div class="card" style="text-align: center; padding: 20px;">
        <div style="width: 50px; height: 50px; background: rgba(245, 101, 101, 0.12); border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 10px;">
            <i class="fas fa-fire" style="font-size: 1.6rem; color: #C53030;"></i>
        </div>
        <div style="font-size: 1.6rem; font-weight: 800; color: var(--text-dark);"><?php echo $topScore; ?>%</div>
        <div style="font-size: 0.8rem; color: var(--text-muted);">أعلى إنجاز</div>
    </div>
    
    <?php if ($needsGrading > 0): ?>
    <div class="card" style="text-align: center; padding: 20px; border: 1.5px solid var(--warning); animation: pulse 2s infinite;">
        <div style="width: 50px; height: 50px; background: rgba(236, 201, 75, 0.2); border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 10px;">
            <i class="fas fa-hourglass-half" style="font-size: 1.6rem; color: #B7791F;"></i>
        </div>
        <div style="font-size: 1.6rem; font-weight: 800; color: #975A16;"><?php echo $needsGrading; ?></div>
        <div style="font-size: 0.8rem; color: #975A16;">في انتظار التصحيح</div>
    </div>
    <?php endif; ?>
</div>

<!-- الرسوم البيانية -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 20px; margin-bottom: 30px;">
    
    <!-- رسم دائري -->
    <div class="card">
        <h3 style="font-size: 1.1rem; color: var(--primary); margin-bottom: 20px; font-weight: 700;">
            <i class="fas fa-chart-pie"></i> توزيع مستويات الطلاب
        </h3>
        <div style="position: relative; height: 300px;">
            <canvas id="gradeChart"></canvas>
        </div>
    </div>
    
    <!-- رسم أعمدة -->
    <div class="card">
        <h3 style="font-size: 1.1rem; color: var(--primary); margin-bottom: 20px; font-weight: 700;">
            <i class="fas fa-chart-bar"></i> كفاءة المواد (المتوسط %)
        </h3>
        <div style="position: relative; height: 300px;">
            <canvas id="subjectChart"></canvas>
        </div>
    </div>
</div>

<!-- جدول أحدث النتائج -->
<div class="card" style="margin-bottom: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3 style="font-size: 1.1rem; color: var(--primary); margin: 0; font-weight: 700;">
            <i class="fas fa-history"></i> آخر نشاطات الطلاب
        </h3>
        <a href="results.php" class="btn btn-sm btn-outline" style="font-size: 0.8rem;">مشاهدة الكل <i class="fas fa-arrow-left"></i></a>
    </div>
    
    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th>الطالب</th>
                    <th>الاختبار</th>
                    <th style="text-align: center;">النتيجة</th>
                    <th style="text-align: center;">الحالة</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentSessions as $session): 
                    $pct = $session['percentage'] ?? 0;
                    if ($pct >= 90) { $grade = 'ممتاز'; $color = '#2F855A'; }
                    elseif ($pct >= 80) { $grade = 'جيد جداً'; $color = '#2B6CB0'; }
                    elseif ($pct >= 60) { $grade = 'ناجح'; $color = '#975A16'; }
                    else { $grade = 'راسب'; $color = '#C53030'; }
                ?>
                <tr>
                    <td>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($session['student_name']); ?></div>
                        <div style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($session['class_name'] ?? 'لا يوجد فصل'); ?></div>
                    </td>
                    <td style="color: var(--text-muted);"><?php echo htmlspecialchars($session['exam_name'] ?? 'اختبار عام'); ?></td>
                    <td style="text-align: center; font-weight: 700; color: <?php echo $color; ?>;"><?php echo $pct; ?>%</td>
                    <td style="text-align: center;">
                        <span style="background: <?php echo $color; ?>15; color: <?php echo $color; ?>; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; border: 1px solid <?php echo $color; ?>25;">
                            <?php echo $grade; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- روابط سريعة -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; margin-bottom: 30px;">
    <a href="javascript:void(0)" onclick="switchTab('questions');" class="card" style="text-decoration: none; display: flex; align-items: center; gap: 16px; border-right: 4px solid var(--secondary); padding: 18px;">
        <div style="width: 46px; height: 46px; background: rgba(97, 208, 155, 0.1); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--secondary); flex-shrink: 0;">
            <i class="fas fa-plus" style="font-size: 1.2rem;"></i>
        </div>
        <div>
            <div style="font-weight: 700; color: var(--text-dark);">إضافة سؤال</div>
            <div style="font-size: 0.8rem; color: var(--text-muted);">توسيع بنك الأسئلة الخاص بك</div>
        </div>
    </a>
    
    <a href="javascript:void(0)" onclick="switchTab('exams');" class="card" style="text-decoration: none; display: flex; align-items: center; gap: 16px; border-right: 4px solid var(--accent); padding: 18px;">
        <div style="width: 46px; height: 46px; background: rgba(59, 130, 246, 0.08); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--accent); flex-shrink: 0;">
            <i class="fas fa-file-signature" style="font-size: 1.2rem;"></i>
        </div>
        <div>
            <div style="font-weight: 700; color: var(--text-dark);">إنشاء اختبار جديد</div>
            <div style="font-size: 0.8rem; color: var(--text-muted);">تحويل الأسئلة إلى اختبار جاهز</div>
        </div>
    </a>
    
    <a href="results.php" class="card" style="text-decoration: none; display: flex; align-items: center; gap: 16px; border-right: 4px solid var(--primary); padding: 18px;">
        <div style="width: 46px; height: 46px; background: rgba(27, 42, 74, 0.08); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--primary); flex-shrink: 0;">
            <i class="fas fa-chart-bar" style="font-size: 1.2rem;"></i>
        </div>
        <div>
            <div style="font-weight: 700; color: var(--text-dark);">عرض النتائج</div>
            <div style="font-size: 0.8rem; color: var(--text-muted);">تصفح نتائج الطلاب بالتفصيل</div>
        </div>
    </a>
</div>

        <?php if (empty($subjectStats)): ?>
            <div style="text-align: center; padding: 40px; color: var(--text-muted);">
                <div style="font-size: 2.5rem; margin-bottom: 10px;">📊</div>
                <p>لا توجد بيانات كافية</p>
            </div>
        <?php else: ?>
            <?php foreach ($subjectStats as $stat): 
                $avg = $stat['avg_score'] ?? 0;
                if ($avg >= 90) $barColor = '#2F855A';
                elseif ($avg >= 80) $barColor = '#2B6CB0';
                elseif ($avg >= 70) $barColor = '#975A16';
                elseif ($avg >= 60) $barColor = '#C05621';
                else $barColor = '#C53030';
            ?>
            <div style="margin-bottom: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <span style="font-weight: 600; color: var(--text-dark);"><?php echo htmlspecialchars($stat['name']); ?></span>
                    <div style="display: flex; gap: 12px; font-size: 0.8rem; color: var(--text-muted);">
                        <span>👥 <?php echo $stat['total_students']; ?></span>
                        <span style="font-weight: 700; color: <?php echo $barColor; ?>;"><?php echo $avg; ?>%</span>
                    </div>
                </div>
                <div style="background: var(--border-color); border-radius: 8px; height: 10px; overflow: hidden;">
                    <div style="background: <?php echo $barColor; ?>; height: 100%; border-radius: 8px; width: <?php echo $avg; ?>%; transition: width 1s ease;"></div>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: var(--text-muted); margin-top: 3px;">
                    <span>نسبة النجاح: <?php echo $stat['pass_rate'] ?? 0; ?>%</span>
                    <span><?php echo $stat['total_students']; ?> طالب</span>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Chart.defaults.font.family = "'Tajawal', sans-serif";
    
    // رسم دائري
    const gradeCtx = document.getElementById('gradeChart');
    if (gradeCtx) {
        new Chart(gradeCtx, {
            type: 'doughnut',
            data: {
                labels: ['ممتاز', 'جيد جداً', 'ناجح', 'راسب'],
                datasets: [{
                    data: [
                        <?php echo $gradeDistribution['excellent']; ?>,
                        <?php echo $gradeDistribution['very_good']; ?>,
                        <?php echo ($gradeDistribution['good'] + $gradeDistribution['acceptable']); ?>,
                        <?php echo $gradeDistribution['weak']; ?>
                    ],
                    backgroundColor: ['#48BB78', '#4299E1', '#ECC94B', '#F56565'],
                    borderWidth: 2,
                    borderColor: '#fff',
                    borderRadius: 4,
                    spacing: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#718096', padding: 16, font: { size: 12 } }
                    },
                    tooltip: {
                        backgroundColor: '#1B2A4A',
                        titleColor: '#61D09B',
                        bodyColor: '#fff',
                        padding: 12,
                        displayColors: true
                    }
                }
            }
        });
    }
    
    // رسم أعمدة
    const subjectCtx = document.getElementById('subjectChart');
    if (subjectCtx) {
        new Chart(subjectCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function($s) { return "'" . addslashes($s['name']) . "'"; }, $subjectStats)); ?>],
                datasets: [{
                    label: 'متوسط الدرجات %',
                    data: [<?php echo implode(',', array_map(function($s) { return $s['avg_score'] ?? 0; }, $subjectStats)); ?>],
                    backgroundColor: '#3B82F6',
                    hoverBackgroundColor: '#2563EB',
                    borderRadius: 6,
                    barThickness: 24
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { 
                        beginAtZero: true, 
                        max: 100, 
                        grid: { color: '#E2E8F0' },
                        ticks: { color: '#718096' }
                    },
                    x: { 
                        grid: { display: false },
                        ticks: { color: '#4A5568' }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
    
    // رسم خطي
    const activityCtx = document.getElementById('activityChart');
    if (activityCtx) {
        <?php
        $days = [];
        $counts = [];
        $dayNames = ['أحد', 'إثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت'];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $dayOfWeek = date('w', strtotime($date));
            $foundStat = null;
            foreach ($dailyActivity as $stat) {
                if ($stat['day'] == $date) {
                    $foundStat = $stat;
                    break;
                }
            }
            $days[] = $dayNames[$dayOfWeek];
            $counts[] = $foundStat ? $foundStat['count'] : 0;
        }
        ?>
        
        new Chart(activityCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function($d) { return "'" . $d . "'"; }, $days)); ?>],
                datasets: [{
                    label: 'الاختبارات',
                    data: [<?php echo implode(',', $counts); ?>],
                    borderColor: '#3B82F6',
                    backgroundColor: 'rgba(59, 130, 246, 0.08)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#3B82F6',
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { grid: { color: '#E2E8F0' }, ticks: { color: '#718096', stepSize: 1 } },
                    x: { grid: { display: false }, ticks: { color: '#4A5568' } }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
});
</script>

<style>
@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.02); }
}

@media (max-width: 768px) {
    #gradeChart, #subjectChart, #classChart, #activityChart {
        height: 250px !important;
    }
}

@media (max-width: 500px) {
    [style*="grid-template-columns: repeat(auto-fit, minmax(380px"] {
        grid-template-columns: 1fr !important;
    }
    [style*="grid-template-columns: repeat(auto-fit, minmax(200px"] {
        grid-template-columns: repeat(2, 1fr) !important;
    }
}
</style>

