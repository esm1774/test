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
<div style="margin-bottom: 25px;">
    <h2 style="font-size: 1.8rem; color: #333; margin-bottom: 5px;">
        مرحباً، <?php echo htmlspecialchars($teacher_name); ?> 👋
    </h2>
    <p style="color: #666; font-size: 1rem;">
        <?php echo $is_admin ? '🔑 مدير النظام' : '👨‍🏫 معلم'; ?> | 
        📅 <?php echo date('l, j F Y'); ?>
    </p>
</div>

<!-- البطاقات الإحصائية الرئيسية -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
    
    <!-- طلاب مختبرين -->
    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 20px; padding: 25px; color: white; position: relative; overflow: hidden;">
        <div style="position: absolute; top: -20px; left: -20px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="position: relative; z-index: 1;">
            <div style="font-size: 2.5rem; margin-bottom: 5px;">👥</div>
            <div style="font-size: 2.2rem; font-weight: 700;"><?php echo number_format($totalStudents); ?></div>
            <div style="font-size: 0.95rem; opacity: 0.9;">طالب مختبر</div>
        </div>
    </div>
    
    <!-- اختبارات مكتملة -->
    <div style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); border-radius: 20px; padding: 25px; color: white; position: relative; overflow: hidden;">
        <div style="position: absolute; top: -20px; left: -20px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="position: relative; z-index: 1;">
            <div style="font-size: 2.5rem; margin-bottom: 5px;">📝</div>
            <div style="font-size: 2.2rem; font-weight: 700;"><?php echo number_format($totalSessions); ?></div>
            <div style="font-size: 0.95rem; opacity: 0.9;">اختبار مكتمل</div>
        </div>
    </div>
    
    <!-- متوسط الدرجات -->
    <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); border-radius: 20px; padding: 25px; color: white; position: relative; overflow: hidden;">
        <div style="position: absolute; top: -20px; left: -20px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="position: relative; z-index: 1;">
            <div style="font-size: 2.5rem; margin-bottom: 5px;">📊</div>
            <div style="font-size: 2.2rem; font-weight: 700;"><?php echo $avgScore; ?>%</div>
            <div style="font-size: 0.95rem; opacity: 0.9;">متوسط الدرجات</div>
        </div>
    </div>
    
    <!-- نسبة النجاح -->
    <div style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); border-radius: 20px; padding: 25px; color: white; position: relative; overflow: hidden;">
        <div style="position: absolute; top: -20px; left: -20px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="position: relative; z-index: 1;">
            <div style="font-size: 2.5rem; margin-bottom: 5px;">✅</div>
            <div style="font-size: 2.2rem; font-weight: 700;"><?php echo $passRate; ?>%</div>
            <div style="font-size: 0.95rem; opacity: 0.9;">نسبة النجاح</div>
        </div>
    </div>
</div>

<!-- البطاقات الصغيرة -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 30px;">
    
    <div style="background: white; border-radius: 15px; padding: 20px; text-align: center; box-shadow: 0 3px 15px rgba(0,0,0,0.08); border-right: 4px solid #667eea;">
        <div style="font-size: 1.5rem;">❓</div>
        <div style="font-size: 1.8rem; font-weight: 700; color: #333;"><?php echo number_format($totalQuestions); ?></div>
        <div style="font-size: 0.85rem; color: #666;">سؤال</div>
    </div>
    
    <div style="background: white; border-radius: 15px; padding: 20px; text-align: center; box-shadow: 0 3px 15px rgba(0,0,0,0.08); border-right: 4px solid #11998e;">
        <div style="font-size: 1.5rem;">📋</div>
        <div style="font-size: 1.8rem; font-weight: 700; color: #333;"><?php echo number_format($totalExams); ?></div>
        <div style="font-size: 0.85rem; color: #666;">اختبار</div>
    </div>
    
    <div style="background: white; border-radius: 15px; padding: 20px; text-align: center; box-shadow: 0 3px 15px rgba(0,0,0,0.08); border-right: 4px solid #f5576c;">
        <div style="font-size: 1.5rem;">📚</div>
        <div style="font-size: 1.8rem; font-weight: 700; color: #333;"><?php echo number_format($totalSubjects); ?></div>
        <div style="font-size: 0.85rem; color: #666;">مادة</div>
    </div>
    
    <div style="background: white; border-radius: 15px; padding: 20px; text-align: center; box-shadow: 0 3px 15px rgba(0,0,0,0.08); border-right: 4px solid #4facfe;">
        <div style="font-size: 1.5rem;">🏆</div>
        <div style="font-size: 1.8rem; font-weight: 700; color: #333;"><?php echo $topScore; ?>%</div>
        <div style="font-size: 0.85rem; color: #666;">أعلى درجة</div>
    </div>
    
    <div style="background: white; border-radius: 15px; padding: 20px; text-align: center; box-shadow: 0 3px 15px rgba(0,0,0,0.08); border-right: 4px solid #ff9a9e;">
        <div style="font-size: 1.5rem;">📅</div>
        <div style="font-size: 1.8rem; font-weight: 700; color: #333;"><?php echo number_format($todaySessions); ?></div>
        <div style="font-size: 0.85rem; color: #666;">اختبارات اليوم</div>
    </div>
    
    <?php if ($needsGrading > 0): ?>
    <div style="background: white; border-radius: 15px; padding: 20px; text-align: center; box-shadow: 0 3px 15px rgba(0,0,0,0.08); border-right: 4px solid #ffc107; animation: pulse 2s infinite;">
        <div style="font-size: 1.5rem;">⏳</div>
        <div style="font-size: 1.8rem; font-weight: 700; color: #856404;"><?php echo $needsGrading; ?></div>
        <div style="font-size: 0.85rem; color: #856404;">بانتظار التصحيح</div>
    </div>
    <?php endif; ?>
</div>

<!-- الرسوم البيانية -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 25px; margin-bottom: 30px;">
    
    <!-- رسم دائري - توزيع التقديرات -->
    <div style="background: white; border-radius: 20px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.08);">
        <h3 style="font-size: 1.2rem; color: #333; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            🎯 توزيع التقديرات
        </h3>
        <div style="position: relative; height: 300px;">
            <canvas id="gradeChart"></canvas>
        </div>
        <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 15px; justify-content: center;">
            <span style="display: flex; align-items: center; gap: 5px; font-size: 0.85rem;">
                <span style="width: 12px; height: 12px; background: #2ecc71; border-radius: 50%; display: inline-block;"></span>
                ممتاز (<?php echo $gradeDistribution['excellent']; ?>)
            </span>
            <span style="display: flex; align-items: center; gap: 5px; font-size: 0.85rem;">
                <span style="width: 12px; height: 12px; background: #3498db; border-radius: 50%; display: inline-block;"></span>
                جيد جداً (<?php echo $gradeDistribution['very_good']; ?>)
            </span>
            <span style="display: flex; align-items: center; gap: 5px; font-size: 0.85rem;">
                <span style="width: 12px; height: 12px; background: #f39c12; border-radius: 50%; display: inline-block;"></span>
                جيد (<?php echo $gradeDistribution['good']; ?>)
            </span>
            <span style="display: flex; align-items: center; gap: 5px; font-size: 0.85rem;">
                <span style="width: 12px; height: 12px; background: #e67e22; border-radius: 50%; display: inline-block;"></span>
                مقبول (<?php echo $gradeDistribution['acceptable']; ?>)
            </span>
            <span style="display: flex; align-items: center; gap: 5px; font-size: 0.85rem;">
                <span style="width: 12px; height: 12px; background: #e74c3c; border-radius: 50%; display: inline-block;"></span>
                ضعيف (<?php echo $gradeDistribution['weak']; ?>)
            </span>
        </div>
    </div>
    
    <!-- رسم أعمدة - أداء المواد -->
    <div style="background: white; border-radius: 20px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.08);">
        <h3 style="font-size: 1.2rem; color: #333; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            📚 متوسط الدرجات حسب المادة
        </h3>
        <div style="position: relative; height: 300px;">
            <canvas id="subjectChart"></canvas>
        </div>
    </div>
</div>

<!-- رسوم بيانية إضافية -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 25px; margin-bottom: 30px;">
    
    <!-- رسم أعمدة - مقارنة الفصول -->
    <div style="background: white; border-radius: 20px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.08);">
        <h3 style="font-size: 1.2rem; color: #333; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            🏫 مقارنة أداء الفصول
        </h3>
        <div style="position: relative; height: 300px;">
            <canvas id="classChart"></canvas>
        </div>
    </div>
    
    <!-- رسم خطي - النشاط اليومي -->
    <div style="background: white; border-radius: 20px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.08);">
        <h3 style="font-size: 1.2rem; color: #333; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            📈 النشاط خلال الأسبوع
        </h3>
        <div style="position: relative; height: 300px;">
            <canvas id="activityChart"></canvas>
        </div>
    </div>
</div>

<!-- جدول أحدث النتائج + إحصائيات المواد -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 25px; margin-bottom: 30px;">
    
    <!-- أحدث النتائج -->
    <div style="background: white; border-radius: 20px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.08);">
        <h3 style="font-size: 1.2rem; color: #333; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            🕐 أحدث النتائج
        </h3>
        <?php if (empty($recentSessions)): ?>
            <div style="text-align: center; padding: 40px; color: #999;">
                <div style="font-size: 3rem; margin-bottom: 10px;">📭</div>
                <p>لا توجد نتائج بعد</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8f9fa;">
                            <th style="padding: 10px; text-align: right; font-size: 0.85rem;">الطالب</th>
                            <th style="padding: 10px; text-align: right; font-size: 0.85rem;">الاختبار</th>
                            <th style="padding: 10px; text-align: center; font-size: 0.85rem;">النسبة</th>
                            <th style="padding: 10px; text-align: center; font-size: 0.85rem;">التقدير</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentSessions as $session): 
                            $pct = $session['percentage'] ?? 0;
                            if ($pct >= 90) { $grade = 'ممتاز'; $gradeColor = '#2ecc71'; $gradeBg = '#d4edda'; }
                            elseif ($pct >= 80) { $grade = 'جيد جداً'; $gradeColor = '#3498db'; $gradeBg = '#d1ecf1'; }
                            elseif ($pct >= 70) { $grade = 'جيد'; $gradeColor = '#f39c12'; $gradeBg = '#fff3cd'; }
                            elseif ($pct >= 60) { $grade = 'مقبول'; $gradeColor = '#e67e22'; $gradeBg = '#ffeaa7'; }
                            else { $grade = 'ضعيف'; $gradeColor = '#e74c3c'; $gradeBg = '#f8d7da'; }
                        ?>
                        <tr style="border-bottom: 1px solid #f0f0f0;">
                            <td style="padding: 10px; font-size: 0.9rem;">
                                <div style="font-weight: 600;"><?php echo htmlspecialchars($session['student_name']); ?></div>
                                <div style="font-size: 0.75rem; color: #999;"><?php echo htmlspecialchars($session['class_name'] ?? ''); ?></div>
                            </td>
                            <td style="padding: 10px; font-size: 0.85rem; color: #666;">
                                <?php echo htmlspecialchars($session['exam_name'] ?? $session['subject_name'] ?? '-'); ?>
                            </td>
                            <td style="padding: 10px; text-align: center;">
                                <span style="font-weight: 700; color: <?php echo $gradeColor; ?>;"><?php echo $pct; ?>%</span>
                            </td>
                            <td style="padding: 10px; text-align: center;">
                                <span style="background: <?php echo $gradeBg; ?>; color: <?php echo $gradeColor; ?>; padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600;">
                                    <?php echo $grade; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div style="text-align: center; margin-top: 15px;">
                <a href="results.php" style="color: #667eea; text-decoration: none; font-weight: 500;">عرض جميع النتائج ←</a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- إحصائيات المواد -->
    <div style="background: white; border-radius: 20px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.08);">
        <h3 style="font-size: 1.2rem; color: #333; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            📊 إحصائيات المواد
        </h3>
        <?php if (empty($subjectStats)): ?>
            <div style="text-align: center; padding: 40px; color: #999;">
                <div style="font-size: 3rem; margin-bottom: 10px;">📊</div>
                <p>لا توجد بيانات كافية</p>
            </div>
        <?php else: ?>
            <?php foreach ($subjectStats as $stat): 
                $avg = $stat['avg_score'] ?? 0;
                if ($avg >= 90) $barColor = '#2ecc71';
                elseif ($avg >= 80) $barColor = '#3498db';
                elseif ($avg >= 70) $barColor = '#f39c12';
                elseif ($avg >= 60) $barColor = '#e67e22';
                else $barColor = '#e74c3c';
            ?>
            <div style="margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <span style="font-weight: 600; color: #333;"><?php echo htmlspecialchars($stat['name']); ?></span>
                    <div style="display: flex; gap: 15px; font-size: 0.85rem; color: #666;">
                        <span>👥 <?php echo $stat['total_students']; ?></span>
                        <span style="font-weight: 700; color: <?php echo $barColor; ?>;"><?php echo $avg; ?>%</span>
                    </div>
                </div>
                <div style="background: #f0f0f0; border-radius: 10px; height: 12px; overflow: hidden;">
                    <div style="background: <?php echo $barColor; ?>; height: 100%; border-radius: 10px; width: <?php echo $avg; ?>%; transition: width 1s ease;"></div>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 0.75rem; color: #999; margin-top: 4px;">
                    <span>نسبة النجاح: <?php echo $stat['pass_rate'] ?? 0; ?>%</span>
                    <span><?php echo $stat['total_students']; ?> طالب</span>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- روابط سريعة -->
<div style="background: white; border-radius: 20px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); margin-bottom: 30px;">
    <h3 style="font-size: 1.2rem; color: #333; margin-bottom: 20px;">⚡ إجراءات سريعة</h3>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
        <a href="javascript:void(0)" onclick="openTab('questions'); if(typeof openModal === 'function') openModal('addQuestionModal');" 
           style="display: flex; align-items: center; gap: 12px; padding: 18px; background: linear-gradient(135deg, #667eea22 0%, #764ba222 100%); border-radius: 15px; text-decoration: none; color: #333; transition: all 0.3s; border: 2px solid transparent;"
           onmouseover="this.style.borderColor='#667eea'" onmouseout="this.style.borderColor='transparent'">
            <span style="font-size: 2rem;">❓</span>
            <div>
                <div style="font-weight: 600;">إضافة سؤال</div>
                <div style="font-size: 0.8rem; color: #666;">أضف سؤال جديد لاختباراتك</div>
            </div>
        </a>
        <a href="javascript:void(0)" onclick="openTab('exams'); if(typeof openModal === 'function') openModal('addExamModal');"
           style="display: flex; align-items: center; gap: 12px; padding: 18px; background: linear-gradient(135deg, #11998e22 0%, #38ef7d22 100%); border-radius: 15px; text-decoration: none; color: #333; transition: all 0.3s; border: 2px solid transparent;"
           onmouseover="this.style.borderColor='#11998e'" onmouseout="this.style.borderColor='transparent'">
            <span style="font-size: 2rem;">📝</span>
            <div>
                <div style="font-weight: 600;">إنشاء اختبار</div>
                <div style="font-size: 0.8rem; color: #666;">أنشئ اختبار جديد</div>
            </div>
        </a>
        <a href="results.php" 
           style="display: flex; align-items: center; gap: 12px; padding: 18px; background: linear-gradient(135deg, #f093fb22 0%, #f5576c22 100%); border-radius: 15px; text-decoration: none; color: #333; transition: all 0.3s; border: 2px solid transparent;"
           onmouseover="this.style.borderColor='#f5576c'" onmouseout="this.style.borderColor='transparent'">
            <span style="font-size: 2rem;">📊</span>
            <div>
                <div style="font-weight: 600;">عرض النتائج</div>
                <div style="font-size: 0.8rem; color: #666;">تصفح نتائج الطلاب</div>
            </div>
        </a>
        <a href="index.php" 
           style="display: flex; align-items: center; gap: 12px; padding: 18px; background: linear-gradient(135deg, #4facfe22 0%, #00f2fe22 100%); border-radius: 15px; text-decoration: none; color: #333; transition: all 0.3s; border: 2px solid transparent;"
           onmouseover="this.style.borderColor='#4facfe'" onmouseout="this.style.borderColor='transparent'">
            <span style="font-size: 2rem;">📱</span>
            <div>
                <div style="font-weight: 600;">عرض QR Code</div>
                <div style="font-size: 0.8rem; color: #666;">اختر اختبار وشارك رمز QR</div>
            </div>
        </a>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // تكوين Chart.js للعربية
    Chart.defaults.font.family = "'Tajawal', sans-serif";
    
    // 1. رسم دائري - توزيع التقديرات
    const gradeCtx = document.getElementById('gradeChart');
    if (gradeCtx) {
        new Chart(gradeCtx, {
            type: 'doughnut',
            data: {
                labels: ['ممتاز', 'جيد جداً', 'جيد', 'مقبول', 'ضعيف'],
                datasets: [{
                    data: [
                        <?php echo $gradeDistribution['excellent']; ?>,
                        <?php echo $gradeDistribution['very_good']; ?>,
                        <?php echo $gradeDistribution['good']; ?>,
                        <?php echo $gradeDistribution['acceptable']; ?>,
                        <?php echo $gradeDistribution['weak']; ?>
                    ],
                    backgroundColor: ['#2ecc71', '#3498db', '#f39c12', '#e67e22', '#e74c3c'],
                    borderWidth: 0,
                    borderRadius: 5,
                    spacing: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        padding: 12,
                        titleFont: { size: 14 },
                        bodyFont: { size: 13 },
                        callbacks: {
                            label: function(ctx) {
                                let total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                let pct = total > 0 ? ((ctx.raw / total) * 100).toFixed(1) : 0;
                                return ctx.label + ': ' + ctx.raw + ' (' + pct + '%)';
                            }
                        }
                    }
                }
            }
        });
    }
    
    // 2. رسم أعمدة - أداء المواد
    const subjectCtx = document.getElementById('subjectChart');
    if (subjectCtx) {
        new Chart(subjectCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function($s) { return "'" . addslashes($s['name']) . "'"; }, $subjectStats)); ?>],
                datasets: [{
                    label: 'متوسط الدرجات %',
                    data: [<?php echo implode(',', array_map(function($s) { return $s['avg_score'] ?? 0; }, $subjectStats)); ?>],
                    backgroundColor: [
                        'rgba(102, 126, 234, 0.8)',
                        'rgba(17, 153, 142, 0.8)',
                        'rgba(240, 147, 251, 0.8)',
                        'rgba(79, 172, 254, 0.8)',
                        'rgba(245, 87, 108, 0.8)',
                        'rgba(255, 159, 67, 0.8)'
                    ],
                    borderRadius: 10,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, max: 100, grid: { color: '#f0f0f0' } },
                    x: { grid: { display: false } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        padding: 12,
                        callbacks: {
                            label: function(ctx) { return 'المتوسط: ' + ctx.raw + '%'; }
                        }
                    }
                }
            }
        });
    }
    
    // 3. رسم أعمدة - مقارنة الفصول
    const classCtx = document.getElementById('classChart');
    if (classCtx) {
        const classData = [<?php echo implode(',', array_map(function($c) { return $c['avg_score'] ?? 0; }, $classStats)); ?>];
        const classColors = classData.map(v => {
            if (v >= 90) return 'rgba(46, 204, 113, 0.8)';
            if (v >= 80) return 'rgba(52, 152, 219, 0.8)';
            if (v >= 70) return 'rgba(243, 156, 18, 0.8)';
            if (v >= 60) return 'rgba(230, 126, 34, 0.8)';
            return 'rgba(231, 76, 60, 0.8)';
        });
        
        new Chart(classCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function($c) { return "'" . addslashes($c['name']) . "'"; }, $classStats)); ?>],
                datasets: [{
                    label: 'متوسط الدرجات %',
                    data: classData,
                    backgroundColor: classColors,
                    borderRadius: 10,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                scales: {
                    x: { beginAtZero: true, max: 100, grid: { color: '#f0f0f0' } },
                    y: { grid: { display: false } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        padding: 12,
                        callbacks: {
                            label: function(ctx) { return 'المتوسط: ' + ctx.raw + '%'; }
                        }
                    }
                }
            }
        });
    }
    
    // 4. رسم خطي - النشاط اليومي
    const activityCtx = document.getElementById('activityChart');
    if (activityCtx) {
        <?php
        $days = [];
        $counts = [];
        $dayNames = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
        
        if (!empty($dailyActivity)) {
            foreach ($dailyActivity as $day) {
                $dayOfWeek = date('w', strtotime($day['day']));
                $days[] = $dayNames[$dayOfWeek] . ' ' . date('m/d', strtotime($day['day']));
                $counts[] = $day['count'];
            }
        } else {
            for ($i = 6; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-$i days"));
                $dayOfWeek = date('w', strtotime($date));
                $days[] = $dayNames[$dayOfWeek];
                $counts[] = 0;
            }
        }
        ?>
        
        new Chart(activityCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function($d) { return "'" . $d . "'"; }, $days)); ?>],
                datasets: [{
                    label: 'عدد الاختبارات',
                    data: [<?php echo implode(',', $counts); ?>],
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#667eea',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f0f0f0' }, ticks: { stepSize: 1 } },
                    x: { grid: { display: false } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        padding: 12,
                        callbacks: {
                            label: function(ctx) { return ctx.raw + ' اختبار'; }
                        }
                    }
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
    [style*="grid-template-columns: repeat(auto-fit, minmax(400px"] {
        grid-template-columns: 1fr !important;
    }
    [style*="grid-template-columns: repeat(auto-fit, minmax(200px"] {
        grid-template-columns: repeat(2, 1fr) !important;
    }
    [style*="grid-template-columns: repeat(auto-fit, minmax(150px"] {
        grid-template-columns: repeat(2, 1fr) !important;
    }
}
</style>
