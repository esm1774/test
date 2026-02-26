<?php
/**
 * صفحة اختبار API
 * لتشخيص مشكلة بدء الاختبار
 */
require_once 'config/Database.php';
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اختبار API</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; direction: rtl; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #667eea; }
        h2 { color: #333; margin-top: 30px; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        pre { background: #2d2d2d; color: #f8f8f2; padding: 15px; border-radius: 5px; overflow-x: auto; font-size: 12px; white-space: pre-wrap; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: right; }
        th { background: #667eea; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn:hover { background: #5a6fd6; }
    </style>
</head>
<body>
<div class="container">
    <h1>🔧 اختبار API - تشخيص المشاكل</h1>
    
    <?php
    try {
        $db = Database::getInstance();
        $pdo = $db->getConnection();
        echo '<div class="success">✅ تم الاتصال بقاعدة البيانات بنجاح</div>';
        
        // 1. فحص الاختبارات المتاحة
        echo '<h2>1️⃣ الاختبارات المتاحة</h2>';
        
        $examsQuery = "SELECT e.*, s.name as subject_name, 
                       (SELECT COUNT(*) FROM questions q WHERE q.exam_id = e.id) as questions_by_exam_id,
                       (SELECT COUNT(*) FROM questions q WHERE q.subject_id = e.subject_id) as questions_by_subject_id
                       FROM exams e 
                       LEFT JOIN subjects s ON e.subject_id = s.id 
                       ORDER BY e.id";
        $exams = $pdo->query($examsQuery)->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($exams) > 0) {
            echo '<table>';
            echo '<tr><th>ID</th><th>الاختبار</th><th>المادة</th><th>أسئلة (exam_id)</th><th>أسئلة (subject_id)</th><th>عدد الأسئلة المطلوب</th><th>الحالة</th></tr>';
            foreach ($exams as $exam) {
                $status = '';
                if ($exam['questions_by_exam_id'] > 0) {
                    $status = '<span style="color:green">✅ جاهز</span>';
                } elseif ($exam['questions_by_subject_id'] > 0) {
                    $status = '<span style="color:orange">⚠️ أسئلة بدون ربط</span>';
                } else {
                    $status = '<span style="color:red">❌ لا أسئلة</span>';
                }
                echo "<tr>
                    <td>{$exam['id']}</td>
                    <td>{$exam['name']}</td>
                    <td>{$exam['subject_name']}</td>
                    <td>{$exam['questions_by_exam_id']}</td>
                    <td>{$exam['questions_by_subject_id']}</td>
                    <td>{$exam['num_questions']}</td>
                    <td>{$status}</td>
                </tr>";
            }
            echo '</table>';
        } else {
            echo '<div class="error">❌ لا توجد اختبارات</div>';
        }
        
        // 2. فحص هيكل جدول questions
        echo '<h2>2️⃣ هيكل جدول questions</h2>';
        $columns = $pdo->query("SHOW COLUMNS FROM questions")->fetchAll(PDO::FETCH_ASSOC);
        echo '<table>';
        echo '<tr><th>العمود</th><th>النوع</th><th>Null</th><th>Key</th><th>Default</th></tr>';
        foreach ($columns as $col) {
            echo "<tr>
                <td>{$col['Field']}</td>
                <td>{$col['Type']}</td>
                <td>{$col['Null']}</td>
                <td>{$col['Key']}</td>
                <td>{$col['Default']}</td>
            </tr>";
        }
        echo '</table>';
        
        // 3. فحص الأسئلة
        echo '<h2>3️⃣ عينة من الأسئلة</h2>';
        $questions = $pdo->query("SELECT id, question_text, exam_id, subject_id, option_a, option_b, correct_answer, points FROM questions LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($questions) > 0) {
            echo '<table>';
            echo '<tr><th>ID</th><th>السؤال</th><th>exam_id</th><th>subject_id</th><th>خيار أ</th><th>خيار ب</th><th>الإجابة</th><th>الدرجة</th></tr>';
            foreach ($questions as $q) {
                echo "<tr>
                    <td>{$q['id']}</td>
                    <td>" . mb_substr($q['question_text'], 0, 30) . "...</td>
                    <td>" . ($q['exam_id'] ?: '<span style=\"color:red\">NULL</span>') . "</td>
                    <td>" . ($q['subject_id'] ?: '<span style=\"color:red\">NULL</span>') . "</td>
                    <td>" . mb_substr($q['option_a'] ?? '', 0, 20) . "</td>
                    <td>" . mb_substr($q['option_b'] ?? '', 0, 20) . "</td>
                    <td>{$q['correct_answer']}</td>
                    <td>" . ($q['points'] ?? '1') . "</td>
                </tr>";
            }
            echo '</table>';
        } else {
            echo '<div class="error">❌ لا توجد أسئلة في قاعدة البيانات</div>';
        }
        
        // 4. اختبار API مباشرة
        echo '<h2>4️⃣ اختبار start_session API</h2>';
        
        // اختر أول اختبار متاح
        if (count($exams) > 0) {
            $testExam = $exams[0];
            $testExamId = $testExam['id'];
            $subjectId = $testExam['subject_id'];
            
            echo "<div class='info'>جاري اختبار الاختبار رقم: {$testExamId} ({$testExam['name']})</div>";
            
            // جلب فصل
            $class = $pdo->query("SELECT id FROM classes LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            $classId = $class ? $class['id'] : 1;
            
            // محاكاة start_session
            $numQuestions = $testExam['num_questions'] ?: 5;
            
            // البحث عن الأسئلة بنفس طريقة API
            echo '<h3>محاولة جلب الأسئلة:</h3>';
            
            // أولاً: بـ exam_id
            $stmt = $pdo->prepare("SELECT * FROM questions WHERE exam_id = ? ORDER BY RAND() LIMIT ?");
            $stmt->execute([$testExamId, $numQuestions]);
            $questionsByExamId = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<div class='info'>البحث بـ exam_id = {$testExamId}: وجد " . count($questionsByExamId) . " سؤال</div>";
            
            // ثانياً: بـ subject_id
            $stmt = $pdo->prepare("SELECT * FROM questions WHERE subject_id = ? ORDER BY RAND() LIMIT ?");
            $stmt->execute([$subjectId, $numQuestions]);
            $questionsBySubjectId = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<div class='info'>البحث بـ subject_id = {$subjectId}: وجد " . count($questionsBySubjectId) . " سؤال</div>";
            
            // النتيجة النهائية
            $finalQuestions = count($questionsByExamId) > 0 ? $questionsByExamId : $questionsBySubjectId;
            
            if (count($finalQuestions) > 0) {
                echo '<div class="success">✅ تم العثور على ' . count($finalQuestions) . ' سؤال</div>';
                
                echo '<h3>الأسئلة التي سيتم إرسالها:</h3>';
                echo '<pre>';
                $questionsForApi = [];
                foreach ($finalQuestions as $q) {
                    $options = [];
                    if (!empty($q['option_a'])) $options[] = ['key' => 'A', 'text' => $q['option_a']];
                    if (!empty($q['option_b'])) $options[] = ['key' => 'B', 'text' => $q['option_b']];
                    if (!empty($q['option_c'])) $options[] = ['key' => 'C', 'text' => $q['option_c']];
                    if (!empty($q['option_d'])) $options[] = ['key' => 'D', 'text' => $q['option_d']];
                    
                    $questionsForApi[] = [
                        'id' => $q['id'],
                        'text' => $q['question_text'],
                        'type' => $q['question_type'] ?? 'multiple_choice',
                        'options' => $options,
                        'points' => $q['points'] ?? 1
                    ];
                }
                echo json_encode($questionsForApi, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                echo '</pre>';
                
                // فحص الخيارات
                $hasEmptyOptions = false;
                foreach ($finalQuestions as $q) {
                    if (empty($q['option_a']) && empty($q['option_b'])) {
                        $hasEmptyOptions = true;
                        echo "<div class='warning'>⚠️ السؤال رقم {$q['id']} ليس له خيارات!</div>";
                    }
                }
                
                if (!$hasEmptyOptions) {
                    echo '<div class="success">✅ جميع الأسئلة لها خيارات</div>';
                }
                
            } else {
                echo '<div class="error">❌ لم يتم العثور على أي أسئلة!</div>';
                echo '<div class="warning">⚠️ يجب إضافة أسئلة وربطها بالاختبار</div>';
            }
        }
        
        // 5. فحص الفصول
        echo '<h2>5️⃣ الفصول المتاحة</h2>';
        $classes = $pdo->query("SELECT * FROM classes")->fetchAll(PDO::FETCH_ASSOC);
        if (count($classes) > 0) {
            echo '<table>';
            echo '<tr><th>ID</th><th>الاسم</th><th>الحالة</th></tr>';
            foreach ($classes as $c) {
                $active = isset($c['is_active']) ? ($c['is_active'] ? '✅ نشط' : '❌ معطل') : '⚠️ غير محدد';
                echo "<tr><td>{$c['id']}</td><td>{$c['name']}</td><td>{$active}</td></tr>";
            }
            echo '</table>';
        } else {
            echo '<div class="error">❌ لا توجد فصول</div>';
        }
        
        // 6. إصلاح سريع
        echo '<h2>6️⃣ إصلاح سريع</h2>';
        echo '<p>إذا كانت الأسئلة موجودة لكن غير مرتبطة بالاختبارات، اضغط الزر التالي:</p>';
        
        if (isset($_GET['fix'])) {
            // ربط الأسئلة بالاختبارات
            $fixed = 0;
            foreach ($exams as $exam) {
                $stmt = $pdo->prepare("UPDATE questions SET exam_id = ? WHERE subject_id = ? AND (exam_id IS NULL OR exam_id = 0)");
                $stmt->execute([$exam['id'], $exam['subject_id']]);
                $fixed += $stmt->rowCount();
            }
            echo "<div class='success'>✅ تم ربط {$fixed} سؤال بالاختبارات</div>";
            echo '<meta http-equiv="refresh" content="2">';
        } else {
            echo '<a href="?fix=1" class="btn">🔧 ربط الأسئلة بالاختبارات</a>';
        }
        
    } catch (Exception $e) {
        echo '<div class="error">❌ خطأ: ' . $e->getMessage() . '</div>';
    }
    ?>
    
    <h2>7️⃣ روابط مفيدة</h2>
    <a href="index.php" class="btn">🏠 الصفحة الرئيسية</a>
    <a href="admin.php" class="btn">⚙️ لوحة التحكم</a>
    <a href="login.php" class="btn">🔐 تسجيل الدخول</a>
    
    <p style="margin-top: 30px; color: #888;">⚠️ احذف هذا الملف بعد الانتهاء من التشخيص!</p>
</div>
</body>
</html>