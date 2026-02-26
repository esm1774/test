<?php
/**
 * لوحة التحكم - إدارة الأسئلة والمواد والاختبارات والفصول
 * مع دعم أنواع الأسئلة المتعددة والدرجات ورفع الصور
 */

session_start();
require_once 'config/Database.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

$teacher_id = $_SESSION['teacher_id'];
$teacher_name = $_SESSION['teacher_name'];
$is_admin = $_SESSION['is_admin'] ?? false;

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // جلب المواد (حسب صلاحيات المعلم)
    if ($is_admin) {
        $stmt = $pdo->query("SELECT s.*, t.full_name as teacher_name 
                             FROM subjects s 
                             LEFT JOIN teachers t ON s.teacher_id = t.id 
                             WHERE s.is_active = 1 
                             ORDER BY s.name");
    } else {
        $stmt = $pdo->prepare("SELECT s.*, t.full_name as teacher_name 
                               FROM subjects s 
                               LEFT JOIN teachers t ON s.teacher_id = t.id 
                               WHERE s.teacher_id = ? AND s.is_active = 1 
                               ORDER BY s.name");
        $stmt->execute([$teacher_id]);
    }
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // جلب الفصول
    $stmt = $pdo->query("SELECT * FROM classes WHERE is_active = 1 ORDER BY name");
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // جلب المعلمين (للمدير فقط)
    $teachers = [];
    if ($is_admin) {
        $stmt = $pdo->query("SELECT id, full_name FROM teachers WHERE is_active = 1 ORDER BY full_name");
        $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // جلب الاختبارات
    if ($is_admin) {
        $stmt = $pdo->query("SELECT e.*, s.name as subject_name, t.full_name as teacher_name
                             FROM exams e 
                             JOIN subjects s ON e.subject_id = s.id 
                             LEFT JOIN teachers t ON s.teacher_id = t.id
                             WHERE e.is_active = 1 
                             ORDER BY s.name, e.name");
    } else {
        $stmt = $pdo->prepare("SELECT e.*, s.name as subject_name 
                               FROM exams e 
                               JOIN subjects s ON e.subject_id = s.id 
                               WHERE s.teacher_id = ? AND e.is_active = 1 
                               ORDER BY s.name, e.name");
        $stmt->execute([$teacher_id]);
    }
    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // جلب الأسئلة (مع دعم الأسئلة القديمة بدون exam_id)
    if ($is_admin) {
        $stmt = $pdo->query("SELECT q.*, 
                                    COALESCE(s.name, s2.name, 'غير محدد') as subject_name, 
                                    COALESCE(e.name, 'غير محدد') as exam_name 
                             FROM questions q 
                             LEFT JOIN exams e ON q.exam_id = e.id 
                             LEFT JOIN subjects s ON e.subject_id = s.id 
                             LEFT JOIN subjects s2 ON q.subject_id = s2.id
                             ORDER BY q.id DESC 
                             LIMIT 100");
    } else {
        $stmt = $pdo->prepare("SELECT q.*, 
                                      COALESCE(s.name, s2.name, 'غير محدد') as subject_name, 
                                      COALESCE(e.name, 'غير محدد') as exam_name 
                               FROM questions q 
                               LEFT JOIN exams e ON q.exam_id = e.id 
                               LEFT JOIN subjects s ON e.subject_id = s.id 
                               LEFT JOIN subjects s2 ON q.subject_id = s2.id
                               WHERE s.teacher_id = ? OR s2.teacher_id = ?
                               ORDER BY q.id DESC 
                               LIMIT 100");
        $stmt->execute([$teacher_id, $teacher_id]);
    }
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    die("خطأ في الاتصال: " . $e->getMessage());
}

// معالجة الطلبات
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            // ===== إدارة المواد =====
            case 'add_subject':
                $name = trim($_POST['name'] ?? '');
                $assigned_teacher = $is_admin ? ($_POST['teacher_id'] ?? $teacher_id) : $teacher_id;
                
                if (empty($name)) {
                    throw new Exception("اسم المادة مطلوب");
                }
                
                $stmt = $pdo->prepare("INSERT INTO subjects (name, teacher_id, is_active) VALUES (?, ?, 1)");
                $stmt->execute([$name, $assigned_teacher]);
                $subject_id = $pdo->lastInsertId();
                
                // إنشاء اختبارات افتراضية
                $defaultExams = [
                    ['اختبار الفترة الأولى', 10, 30, 20],
                    ['اختبار الفترة الثانية', 10, 30, 20],
                    ['الاختبار النهائي', 20, 60, 40]
                ];
                
                $stmt = $pdo->prepare("INSERT INTO exams (subject_id, name, num_questions, time_limit, total_score, is_active) VALUES (?, ?, ?, ?, ?, 1)");
                foreach ($defaultExams as $exam) {
                    $stmt->execute([$subject_id, $exam[0], $exam[1], $exam[2], $exam[3]]);
                }
                
                $message = "تمت إضافة المادة بنجاح مع 3 اختبارات افتراضية";
                $messageType = "success";
                break;
                
            case 'edit_subject':
                $id = $_POST['id'] ?? 0;
                $name = trim($_POST['name'] ?? '');
                $assigned_teacher = $is_admin ? ($_POST['teacher_id'] ?? $teacher_id) : $teacher_id;
                
                if (!$is_admin) {
                    $stmt = $pdo->prepare("SELECT teacher_id FROM subjects WHERE id = ?");
                    $stmt->execute([$id]);
                    $subject = $stmt->fetch();
                    if ($subject['teacher_id'] != $teacher_id) {
                        throw new Exception("ليس لديك صلاحية تعديل هذه المادة");
                    }
                }
                
                $stmt = $pdo->prepare("UPDATE subjects SET name = ?, teacher_id = ? WHERE id = ?");
                $stmt->execute([$name, $assigned_teacher, $id]);
                $message = "تم تحديث المادة بنجاح";
                $messageType = "success";
                break;
                
            case 'delete_subject':
                $id = $_POST['id'] ?? 0;
                
                if (!$is_admin) {
                    $stmt = $pdo->prepare("SELECT teacher_id FROM subjects WHERE id = ?");
                    $stmt->execute([$id]);
                    $subject = $stmt->fetch();
                    if ($subject['teacher_id'] != $teacher_id) {
                        throw new Exception("ليس لديك صلاحية حذف هذه المادة");
                    }
                }
                
                $stmt = $pdo->prepare("UPDATE subjects SET is_active = 0 WHERE id = ?");
                $stmt->execute([$id]);
                $message = "تم حذف المادة بنجاح";
                $messageType = "success";
                break;
                
            // ===== إدارة الاختبارات =====
            case 'add_exam':
                $subject_id = $_POST['subject_id'] ?? 0;
                $name = trim($_POST['name'] ?? '');
                $num_questions = intval($_POST['num_questions'] ?? 10);
                $time_limit = intval($_POST['time_limit'] ?? 30);
                $total_score = intval($_POST['total_score'] ?? 20);
                $pass_score = intval($_POST['pass_score'] ?? 60);
                $show_result_to_student = isset($_POST['show_result_to_student']) ? 1 : 0;
                $show_correct_answers = isset($_POST['show_correct_answers']) ? 1 : 0;
                $allow_multiple_attempts = isset($_POST['allow_multiple_attempts']) ? 1 : 0;
                $max_attempts = intval($_POST['max_attempts'] ?? 1);
                $shuffle_questions = isset($_POST['shuffle_questions']) ? 1 : 0;
                $shuffle_options = isset($_POST['shuffle_options']) ? 1 : 0;
                
                // إعدادات الجدولة
                $is_scheduled = isset($_POST['is_scheduled']) ? 1 : 0;
                $start_datetime = null;
                $end_datetime = null;
                
                if ($is_scheduled) {
                    $start_date = $_POST['start_date'] ?? '';
                    $start_time = $_POST['start_time'] ?? '00:00';
                    $end_date = $_POST['end_date'] ?? '';
                    $end_time = $_POST['end_time'] ?? '23:59';
                    
                    if (!empty($start_date)) {
                        $start_datetime = $start_date . ' ' . $start_time . ':00';
                    }
                    if (!empty($end_date)) {
                        $end_datetime = $end_date . ' ' . $end_time . ':00';
                    }
                }
                
                $stmt = $pdo->prepare("INSERT INTO exams (subject_id, name, num_questions, time_limit, total_score, pass_score, 
                    show_result_to_student, show_correct_answers, allow_multiple_attempts, max_attempts, shuffle_questions, shuffle_options,
                    is_scheduled, start_datetime, end_datetime, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$subject_id, $name, $num_questions, $time_limit, $total_score, $pass_score,
                    $show_result_to_student, $show_correct_answers, $allow_multiple_attempts, $max_attempts, $shuffle_questions, $shuffle_options,
                    $is_scheduled, $start_datetime, $end_datetime]);
                $message = "تمت إضافة الاختبار بنجاح";
                $messageType = "success";
                break;
                
            case 'edit_exam':
                $id = $_POST['id'] ?? 0;
                $name = trim($_POST['name'] ?? '');
                $num_questions = intval($_POST['num_questions'] ?? 10);
                $time_limit = intval($_POST['time_limit'] ?? 30);
                $total_score = intval($_POST['total_score'] ?? 20);
                $pass_score = intval($_POST['pass_score'] ?? 60);
                $show_result_to_student = isset($_POST['show_result_to_student']) ? 1 : 0;
                $show_correct_answers = isset($_POST['show_correct_answers']) ? 1 : 0;
                $allow_multiple_attempts = isset($_POST['allow_multiple_attempts']) ? 1 : 0;
                $max_attempts = intval($_POST['max_attempts'] ?? 1);
                $shuffle_questions = isset($_POST['shuffle_questions']) ? 1 : 0;
                $shuffle_options = isset($_POST['shuffle_options']) ? 1 : 0;
                
                // إعدادات الجدولة
                $is_scheduled = isset($_POST['is_scheduled']) ? 1 : 0;
                $start_datetime = null;
                $end_datetime = null;
                
                if ($is_scheduled) {
                    $start_date = $_POST['start_date'] ?? '';
                    $start_time = $_POST['start_time'] ?? '00:00';
                    $end_date = $_POST['end_date'] ?? '';
                    $end_time = $_POST['end_time'] ?? '23:59';
                    
                    if (!empty($start_date)) {
                        $start_datetime = $start_date . ' ' . $start_time . ':00';
                    }
                    if (!empty($end_date)) {
                        $end_datetime = $end_date . ' ' . $end_time . ':00';
                    }
                }
                
                $stmt = $pdo->prepare("UPDATE exams SET name = ?, num_questions = ?, time_limit = ?, total_score = ?, pass_score = ?,
                    show_result_to_student = ?, show_correct_answers = ?, allow_multiple_attempts = ?, max_attempts = ?, 
                    shuffle_questions = ?, shuffle_options = ?, is_scheduled = ?, start_datetime = ?, end_datetime = ? WHERE id = ?");
                $stmt->execute([$name, $num_questions, $time_limit, $total_score, $pass_score,
                    $show_result_to_student, $show_correct_answers, $allow_multiple_attempts, $max_attempts,
                    $shuffle_questions, $shuffle_options, $is_scheduled, $start_datetime, $end_datetime, $id]);
                $message = "تم تحديث الاختبار بنجاح";
                $messageType = "success";
                break;
                
            case 'delete_exam':
                $id = $_POST['id'] ?? 0;
                $stmt = $pdo->prepare("UPDATE exams SET is_active = 0 WHERE id = ?");
                $stmt->execute([$id]);
                $message = "تم حذف الاختبار بنجاح";
                $messageType = "success";
                break;
                
            // ===== إدارة الفصول (للمدير فقط) =====
            case 'add_class':
                if (!$is_admin) {
                    throw new Exception("ليس لديك صلاحية إضافة فصول");
                }
                $name = trim($_POST['name'] ?? '');
                $grade_level = intval($_POST['grade_level'] ?? 1);
                
                if (empty($name)) {
                    throw new Exception("اسم الفصل مطلوب");
                }
                
                $stmt = $pdo->prepare("INSERT INTO classes (name, grade_level, is_active) VALUES (?, ?, 1)");
                $stmt->execute([$name, $grade_level]);
                $message = "تمت إضافة الفصل بنجاح";
                $messageType = "success";
                break;
                
            case 'edit_class':
                if (!$is_admin) {
                    throw new Exception("ليس لديك صلاحية تعديل الفصول");
                }
                $id = $_POST['id'] ?? 0;
                $name = trim($_POST['name'] ?? '');
                $grade_level = intval($_POST['grade_level'] ?? 1);
                
                $stmt = $pdo->prepare("UPDATE classes SET name = ?, grade_level = ? WHERE id = ?");
                $stmt->execute([$name, $grade_level, $id]);
                $message = "تم تحديث الفصل بنجاح";
                $messageType = "success";
                break;
                
            case 'delete_class':
                if (!$is_admin) {
                    throw new Exception("ليس لديك صلاحية حذف الفصول");
                }
                $id = $_POST['id'] ?? 0;
                $stmt = $pdo->prepare("UPDATE classes SET is_active = 0 WHERE id = ?");
                $stmt->execute([$id]);
                $message = "تم حذف الفصل بنجاح";
                $messageType = "success";
                break;
                
            // ===== إدارة الأسئلة =====
            case 'edit_question':
                $id = $_POST['id'] ?? 0;
                $exam_id = $_POST['exam_id'] ?? 0;
                $question_type = $_POST['question_type'] ?? 'multiple_choice';
                $question_text = trim($_POST['question_text'] ?? '');
                $question_image = trim($_POST['question_image'] ?? '');
                $num_options = intval($_POST['num_options'] ?? 4);
                $points = floatval($_POST['points'] ?? 1);
                $explanation = trim($_POST['explanation'] ?? '');
                
                // التحقق من صلاحية الوصول للسؤال
                if (!$is_admin) {
                    $stmt = $pdo->prepare("SELECT q.id FROM questions q 
                                           JOIN exams e ON q.exam_id = e.id 
                                           JOIN subjects s ON e.subject_id = s.id 
                                           WHERE q.id = ? AND s.teacher_id = ?");
                    $stmt->execute([$id, $teacher_id]);
                    if (!$stmt->fetch()) {
                        throw new Exception("ليس لديك صلاحية تعديل هذا السؤال");
                    }
                }
                
                // تحديد البيانات حسب نوع السؤال
                $option_a = $option_b = $option_c = $option_d = $option_e = $option_f = null;
                $correct_answer = null;
                $correct_answer_text = null;
                $matching_pairs = null;
                $requires_manual_grading = 0;
                
                switch ($question_type) {
                    case 'multiple_choice':
                        $option_a = trim($_POST['option_a'] ?? '');
                        $option_b = trim($_POST['option_b'] ?? '');
                        if ($num_options >= 3) $option_c = trim($_POST['option_c'] ?? '');
                        if ($num_options >= 4) $option_d = trim($_POST['option_d'] ?? '');
                        if ($num_options >= 5) $option_e = trim($_POST['option_e'] ?? '');
                        if ($num_options >= 6) $option_f = trim($_POST['option_f'] ?? '');
                        $correct_answer = strtoupper($_POST['correct_answer'] ?? 'A');
                        break;
                        
                    case 'true_false':
                        $option_a = 'صح';
                        $option_b = 'خطأ';
                        $num_options = 2;
                        $correct_answer = $_POST['correct_answer'] ?? 'A';
                        break;
                        
                    case 'fill_blank':
                        $words = [];
                        $available_words = trim($_POST['available_words'] ?? '');
                        if (!empty($available_words)) {
                            $words = array_map('trim', explode(',', $available_words));
                        }
                        
                        $paragraphs = [];
                        for ($i = 1; $i <= 5; $i++) {
                            $para_text = trim($_POST["paragraph_$i"] ?? '');
                            $para_answer = trim($_POST["paragraph_answer_$i"] ?? '');
                            if (!empty($para_text)) {
                                $paragraphs[] = [
                                    'text' => $para_text,
                                    'answer' => $para_answer
                                ];
                            }
                        }
                        
                        $correct_answer_text = json_encode([
                            'words' => $words,
                            'paragraphs' => $paragraphs
                        ], JSON_UNESCAPED_UNICODE);
                        break;
                        
                    case 'matching':
                        $pairs = [];
                        for ($i = 1; $i <= 6; $i++) {
                            $left = trim($_POST["match_left_$i"] ?? '');
                            $right = trim($_POST["match_right_$i"] ?? '');
                            if (!empty($left) && !empty($right)) {
                                $pairs[] = ['left' => $left, 'right' => $right];
                            }
                        }
                        $matching_pairs = json_encode($pairs, JSON_UNESCAPED_UNICODE);
                        break;
                        
                    case 'short_answer':
                    case 'essay':
                        $requires_manual_grading = 1;
                        $correct_answer_text = trim($_POST['model_answer'] ?? '');
                        break;
                }
                
                $stmt = $pdo->prepare("UPDATE questions SET 
                    exam_id = ?, question_type = ?, question_text = ?, question_image = ?, num_options = ?,
                    option_a = ?, option_b = ?, option_c = ?, option_d = ?, option_e = ?, option_f = ?,
                    correct_answer = ?, correct_answer_text = ?, matching_pairs = ?,
                    points = ?, explanation = ?, requires_manual_grading = ?
                    WHERE id = ?");
                $stmt->execute([
                    $exam_id, $question_type, $question_text, $question_image, $num_options,
                    $option_a, $option_b, $option_c, $option_d, $option_e, $option_f,
                    $correct_answer, $correct_answer_text, $matching_pairs,
                    $points, $explanation, $requires_manual_grading, $id
                ]);
                
                $message = "تم تعديل السؤال بنجاح";
                $messageType = "success";
                break;
                
            case 'add_question':
                $exam_id = $_POST['exam_id'] ?? 0;
                $question_type = $_POST['question_type'] ?? 'multiple_choice';
                $question_text = trim($_POST['question_text'] ?? '');
                $question_image = trim($_POST['question_image'] ?? '');
                $num_options = intval($_POST['num_options'] ?? 4);
                $points = floatval($_POST['points'] ?? 1);
                $explanation = trim($_POST['explanation'] ?? '');
                
                // التحقق من صلاحية الوصول للاختبار
                if (!$is_admin) {
                    $stmt = $pdo->prepare("SELECT e.id FROM exams e JOIN subjects s ON e.subject_id = s.id WHERE e.id = ? AND s.teacher_id = ?");
                    $stmt->execute([$exam_id, $teacher_id]);
                    if (!$stmt->fetch()) {
                        throw new Exception("ليس لديك صلاحية إضافة أسئلة لهذا الاختبار");
                    }
                }
                
                // تحديد البيانات حسب نوع السؤال
                $option_a = $option_b = $option_c = $option_d = $option_e = $option_f = null;
                $correct_answer = null;
                $correct_answer_text = null;
                $matching_pairs = null;
                $requires_manual_grading = 0;
                
                switch ($question_type) {
                    case 'multiple_choice':
                        $option_a = trim($_POST['option_a'] ?? '');
                        $option_b = trim($_POST['option_b'] ?? '');
                        if ($num_options >= 3) $option_c = trim($_POST['option_c'] ?? '');
                        if ($num_options >= 4) $option_d = trim($_POST['option_d'] ?? '');
                        if ($num_options >= 5) $option_e = trim($_POST['option_e'] ?? '');
                        if ($num_options >= 6) $option_f = trim($_POST['option_f'] ?? '');
                        $correct_answer = strtoupper($_POST['correct_answer'] ?? 'A');
                        break;
                        
                    case 'true_false':
                        $option_a = 'صح';
                        $option_b = 'خطأ';
                        $num_options = 2;
                        $correct_answer = $_POST['correct_answer'] ?? 'A';
                        break;
                        
                    case 'fill_blank':
                        $words = [];
                        $available_words = trim($_POST['available_words'] ?? '');
                        if (!empty($available_words)) {
                            $words = array_map('trim', explode(',', $available_words));
                        }
                        
                        $paragraphs = [];
                        for ($i = 1; $i <= 5; $i++) {
                            $para_text = trim($_POST["paragraph_$i"] ?? '');
                            $para_answer = trim($_POST["paragraph_answer_$i"] ?? '');
                            if (!empty($para_text)) {
                                $paragraphs[] = [
                                    'text' => $para_text,
                                    'answer' => $para_answer
                                ];
                            }
                        }
                        
                        $correct_answer_text = json_encode([
                            'words' => $words,
                            'paragraphs' => $paragraphs
                        ], JSON_UNESCAPED_UNICODE);
                        break;
                        
                    case 'matching':
                        $pairs = [];
                        for ($i = 1; $i <= 6; $i++) {
                            $left = trim($_POST["match_left_$i"] ?? '');
                            $right = trim($_POST["match_right_$i"] ?? '');
                            if (!empty($left) && !empty($right)) {
                                $pairs[] = ['left' => $left, 'right' => $right];
                            }
                        }
                        $matching_pairs = json_encode($pairs, JSON_UNESCAPED_UNICODE);
                        break;
                        
                    case 'short_answer':
                    case 'essay':
                        $requires_manual_grading = 1;
                        $correct_answer_text = trim($_POST['model_answer'] ?? '');
                        break;
                        
                    case 'file_upload':
                        $requires_manual_grading = 1;
                        $correct_answer_text = trim($_POST['model_answer'] ?? '');
                        // إعدادات رفع الملفات
                        $allowed_file_types = trim($_POST['allowed_file_types'] ?? 'jpg,jpeg,png,pdf');
                        $max_file_size = intval($_POST['max_file_size'] ?? 5);
                        $max_files = intval($_POST['max_files'] ?? 1);
                        $file_upload_instructions = trim($_POST['file_upload_instructions'] ?? '');
                        break;
                }
                
                $stmt = $pdo->prepare("INSERT INTO questions 
                    (exam_id, question_type, question_text, question_image, num_options, option_a, option_b, option_c, option_d, option_e, option_f, 
                     correct_answer, correct_answer_text, matching_pairs, points, explanation, requires_manual_grading) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $exam_id, $question_type, $question_text, $question_image, $num_options,
                    $option_a, $option_b, $option_c, $option_d, $option_e, $option_f,
                    $correct_answer, $correct_answer_text, $matching_pairs,
                    $points, $explanation, $requires_manual_grading
                ]);
                
                $message = "تمت إضافة السؤال بنجاح";
                $messageType = "success";
                break;
                
            case 'delete_question':
                $id = $_POST['id'] ?? 0;
                
                if (!$is_admin) {
                    $stmt = $pdo->prepare("SELECT q.id FROM questions q 
                                           JOIN exams e ON q.exam_id = e.id 
                                           JOIN subjects s ON e.subject_id = s.id 
                                           WHERE q.id = ? AND s.teacher_id = ?");
                    $stmt->execute([$id, $teacher_id]);
                    if (!$stmt->fetch()) {
                        throw new Exception("ليس لديك صلاحية حذف هذا السؤال");
                    }
                }
                
                $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
                $stmt->execute([$id]);
                $message = "تم حذف السؤال بنجاح";
                $messageType = "success";
                break;
        }
        
        // إعادة تحميل البيانات بعد التعديل
        header("Location: admin.php?msg=" . urlencode($message) . "&type=" . $messageType);
        exit;
        
    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = "error";
    }
}

// جلب الرسائل من URL
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $messageType = $_GET['type'] ?? 'info';
}

// أنواع الأسئلة
$questionTypes = [
    'multiple_choice' => ['name' => 'اختيار من متعدد', 'icon' => '📝'],
    'true_false' => ['name' => 'صح وخطأ', 'icon' => '✓✗'],
    'fill_blank' => ['name' => 'أكمل الفراغ (سحب وإفلات)', 'icon' => '🔤'],
    'matching' => ['name' => 'وصّل بين العمودين', 'icon' => '🔗'],
    'short_answer' => ['name' => 'إجابة قصيرة', 'icon' => '📄'],
    'essay' => ['name' => 'إجابة مقالية', 'icon' => '📝'],
    'file_upload' => ['name' => 'رفع ملف (ورقة عمل)', 'icon' => '📎']
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - نظام الاختبارات</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- CSS will be included in responsive_header.php -->
    <style>
        :root {
            --primary-yellow: #ffcc00;
            --secondary-yellow: #ffb300;
            --dark-bg: #0f0f0f;
            --card-bg: #1a1a1a;
            --text-white: #ffffff;
            --text-muted: #aaaaaa;
            --danger-red: #ff4444;
            --success-green: #00c851;
            --border-color: #2a2a2a;
            --gradient-yellow: linear-gradient(135deg, #ffcc00 0%, #ff9500 100%);
        }

        * {
            box-sizing: border-box;
            font-family: 'Tajawal', 'Segoe UI', Tahoma, Arial, sans-serif;
        }
        
        body {
            margin: 0;
            padding: 0;
            background: var(--dark-bg);
            color: var(--text-white);
            min-height: 100vh;
        }
        
        /* Header Customization */
        .header {
            background: #050505;
            color: var(--primary-yellow);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.5);
            border-bottom: 2px solid var(--primary-yellow);
        }
        
        .header h1 {
            margin: 0;
            font-size: 1.6rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .header-links a {
            color: var(--text-white);
            text-decoration: none;
            margin-right: 20px;
            padding: 10px 20px;
            border-radius: 12px;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .header-links a:hover {
            background: rgba(255, 204, 0, 0.1);
            color: var(--primary-yellow);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info span {
            background: rgba(255, 204, 0, 0.15);
            color: var(--primary-yellow);
            padding: 6px 18px;
            border-radius: 25px;
            border: 1px solid rgba(255, 204, 0, 0.3);
        }
        
        .logout-btn {
            background: var(--danger-red);
            color: white;
            padding: 8px 22px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            filter: brightness(1.2);
            transform: scale(1.05);
        }
        
        /* Layout Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        /* Futuristic Navigation Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            padding: 8px;
            background: var(--card-bg);
            border-radius: 18px;
            border: 1px solid var(--border-color);
            width: fit-content;
        }
        
        .tab {
            padding: 14px 30px;
            background: transparent;
            border: none;
            border-radius: 14px;
            cursor: pointer;
            font-size: 1rem;
            color: var(--text-muted);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-weight: 600;
        }
        
        .tab:hover {
            color: var(--text-white);
            background: rgba(255, 255, 255, 0.05);
        }
        
        .tab.active {
            background: var(--gradient-yellow);
            color: #000;
            box-shadow: 0 8px 20px rgba(255, 204, 0, 0.2);
        }
        
        /* Modern Content Area */
        .content {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            border: 1px solid var(--border-color);
        }
        
        .tab-content {
            display: none;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Premium Cards */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            margin-top: 25px;
        }
        
        .card {
            background: #222;
            border-radius: 20px;
            padding: 25px;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--primary-yellow);
            opacity: 0;
            transition: 0.3s;
        }
        
        .card:hover {
            transform: translateY(-8px);
            border-color: var(--primary-yellow);
            box-shadow: 0 12px 30px rgba(0,0,0,0.4);
        }
        
        .card:hover::before {
            opacity: 1;
        }
        
        .card h3 {
            margin: 0 0 15px 0;
            color: var(--primary-yellow);
            font-size: 1.4rem;
        }
        
        .card p {
            color: var(--text-muted);
            line-height: 1.6;
        }
        
        /* Buttons Redesign */
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 700;
        }
        
        .btn-primary {
            background: var(--gradient-yellow);
            color: #000;
        }
        
        .btn-success {
            background: var(--success-green);
            color: white;
        }
        
        .btn-danger {
            background: var(--danger-red);
            color: white;
        }
        
        .btn-secondary {
            background: #333;
            color: white;
            border: 1px solid #444;
        }
        
        .btn:hover {
            filter: brightness(1.1);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.3);
        }
        
        /* Form Styling */
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--primary-yellow);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 14px;
            background: #252525;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            font-size: 1rem;
            color: white;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-yellow);
            background: #2a2a2a;
            box-shadow: 0 0 0 3px rgba(255, 204, 0, 0.1);
        }
        
        /* Premium Table */
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
            margin-top: 20px;
        }
        
        th {
            background: transparent;
            color: var(--primary-yellow);
            font-weight: 700;
            padding: 15px;
            text-align: right;
            border-bottom: 2px solid var(--border-color);
            text-transform: uppercase;
            font-size: 0.85rem;
        }
        
        td {
            padding: 18px 15px;
            background: #222;
            color: var(--text-white);
            border-bottom: 1px solid transparent;
        }
        
        tr td:first-child { border-radius: 15px 0 0 15px; }
        tr td:last-child { border-radius: 0 15px 15px 0; }
        
        tr:hover td {
            background: #2a2a2a;
            border-bottom: 1px solid var(--primary-yellow);
        }
        
        /* Modals Glassmorphism */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.85);
            backdrop-filter: blur(8px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .modal.active {
            display: flex;
            opacity: 1;
        }
        
        .modal-content {
            background: #1a1a1a;
            border-radius: 30px;
            width: 95%;
            max-width: 900px;
            max-height: 85vh;
            overflow-y: auto;
            padding: 40px;
            border: 1px solid var(--primary-yellow);
            position: relative;
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }
        
        .modal.active .modal-content {
            transform: scale(1);
        }
        
        .modal-header {
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 {
            color: var(--primary-yellow);
            margin: 0;
            font-size: 1.8rem;
        }
        
        /* Alert Redesign */
        .alert {
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .alert-success {
            background: rgba(0, 200, 81, 0.15);
            color: var(--success-green);
            border: 1px solid var(--success-green);
        }
        
        /* Drop Zone */
        .image-upload-area {
            background: #252525;
            border: 2px dashed var(--border-color);
            border-radius: 20px;
            padding: 40px;
            transition: all 0.3s;
        }
        
        .image-upload-area:hover {
            border-color: var(--primary-yellow);
            background: #2a2a2a;
        }
        
        /* Tags/Badges */
        .badge {
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 700;
            background: var(--primary-yellow);
            color: #000;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container { padding: 20px 15px; }
            .tabs { width: 100%; overflow-x: auto; }
            .content { padding: 20px; }
        }
        
        /* Question with image */
        .question-cell {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .question-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        
        /* Question Type Selector */
        .question-type-selector {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .question-type-btn {
            padding: 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            background: white;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s;
        }
        
        .question-type-btn:hover {
            border-color: #667eea;
            background: #f8f9fa;
        }
        
        .question-type-btn.active {
            border-color: #667eea;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .question-type-btn .icon {
            font-size: 1.5rem;
            display: block;
            margin-bottom: 5px;
        }
        
        /* Options Container */
        .options-container {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 15px;
        }
        
        .option-row {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .option-row input[type="text"] {
            flex: 1;
        }
        
        .option-row input[type="radio"] {
            width: 20px;
            height: 20px;
        }
        
        /* Matching Container */
        .matching-container {
            background: #e8f4fd;
            border: 2px dashed #2196f3;
            border-radius: 10px;
            padding: 20px;
        }
        
        .matching-row {
            display: grid;
            grid-template-columns: 1fr 50px 1fr;
            gap: 15px;
            align-items: center;
            margin-bottom: 15px;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .matching-row input {
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 1rem;
        }
        
        .matching-arrow {
            font-size: 1.8rem;
            color: #2196f3;
            text-align: center;
        }
        
        .matching-label {
            font-weight: bold;
            color: #1e3c72;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
        }
        
        /* Fill Blank Container */
        .fill-blank-container {
            background: #fff8e1;
            border: 2px dashed #ff9800;
            border-radius: 10px;
            padding: 20px;
        }
        
        .words-input-area {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .paragraph-row {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .paragraph-row label {
            display: block;
            margin-bottom: 5px;
            color: #666;
            font-size: 0.9rem;
        }
        
        .paragraph-row textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            margin-bottom: 10px;
            resize: vertical;
        }
        
        .paragraph-row input {
            width: 100%;
            padding: 10px;
            border: 2px solid #4caf50;
            border-radius: 6px;
            background: #e8f5e9;
        }
        
        .help-text {
            color: #666;
            font-size: 0.85rem;
            margin-top: 5px;
            padding: 10px;
            background: #fff3cd;
            border-radius: 5px;
        }
        
        /* Badge */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .badge-primary { background: #e7f1ff; color: #0d6efd; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .tabs {
                justify-content: center;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .matching-row {
                grid-template-columns: 1fr;
                gap: 5px;
            }
            
            .matching-arrow {
                transform: rotate(90deg);
            }
        }
    </style>
</head>
<body>
    <?php 
    // الهيدر المتجاوب الجديد (يظهر على الموبايل والتابلت فقط)
    $currentPage = 'admin';
    include 'includes/responsive_header.php';
    ?>
    
    <!-- الهيدر للديسكتوب فقط (يظهر فقط على شاشات أكبر من 1024px) -->
    <header class="header desktop-header">
        <h1><i class="fas fa-microchip"></i> نظام الاختبارات الذكي</h1>
        <div class="header-links">
            <a href="index.php"><i class="fas fa-home"></i> الرئيسية</a>
            <a href="admin.php?tab=dashboard" style="background: rgba(255, 204, 0, 0.2); color: var(--primary-yellow);"><i class="fas fa-user-shield"></i> لوحة التحكم</a>
            <a href="results.php"><i class="fas fa-chart-bar"></i> النتائج</a>
            <a href="external_results.php"><i class="fas fa-file-import"></i> نتائج خارجية</a>
            <a href="guide.php"><i class="fas fa-book-open"></i> الدليل</a>
            <?php if ($is_admin): ?>
            <a href="teachers.php"><i class="fas fa-users-cog"></i> المعلمين</a>
            <a href="school_settings.php"><i class="fas fa-cogs"></i> الإعدادات</a>
            <?php endif; ?>
        </div>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($teacher_name); ?><?php if ($is_admin): ?> <span class="badge">مدير</span><?php endif; ?></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> خروج</a>
        </div>
    </header>
    
    <div class="container">
        <?php if ($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>
        
        <div class="tabs">
            <button class="tab active" data-tab="dashboard"><i class="fas fa-th-large"></i> الرئيسية</button>
            <button class="tab" data-tab="questions"><i class="fas fa-list-check"></i> الأسئلة</button>
            <button class="tab" data-tab="exams"><i class="fas fa-file-signature"></i> الاختبارات</button>
            <button class="tab" data-tab="subjects"><i class="fas fa-book"></i> المواد</button>
            <?php if ($is_admin): ?>
            <button class="tab" data-tab="classes"><i class="fas fa-graduation-cap"></i> الفصول</button>
            <?php endif; ?>
        </div>
        
        <div class="content">
            <!-- تبويب لوحة التحكم الرئيسية -->
            <div class="tab-content active" id="dashboard">
                <?php include 'includes/admin_dashboard.php'; ?>
            </div>
            
            <!-- تبويب الأسئلة -->
            <div class="tab-content" id="questions">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>📝 إدارة الأسئلة</h2>
                    <button class="btn btn-primary" onclick="openAddQuestionModal()">➕ إضافة سؤال جديد</button>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>السؤال</th>
                            <th>النوع</th>
                            <th>المادة</th>
                            <th>الاختبار</th>
                            <th>الدرجة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($questions as $i => $q): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td>
                                <div class="question-cell">
                                    <?php if (!empty($q['question_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($q['question_image']); ?>" class="question-thumb" alt="صورة السؤال">
                                    <?php endif; ?>
                                    <span><?php echo mb_substr(htmlspecialchars($q['question_text']), 0, 50) . (mb_strlen($q['question_text']) > 50 ? '...' : ''); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-info">
                                    <?php echo $questionTypes[$q['question_type']]['name'] ?? $q['question_type']; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($q['subject_name']); ?></td>
                            <td><?php echo htmlspecialchars($q['exam_name']); ?></td>
                            <td><?php echo $q['points'] ?? 1; ?></td>
                            <td>
                                <button class="btn btn-warning btn-sm" onclick='openEditQuestionModal(<?php echo json_encode($q, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>)'>✏️ تعديل</button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا السؤال؟');">
                                    <input type="hidden" name="action" value="delete_question">
                                    <input type="hidden" name="id" value="<?php echo $q['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">🗑️ حذف</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- تبويب الاختبارات -->
            <div class="tab-content" id="exams">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>📋 إدارة الاختبارات</h2>
                    <button class="btn btn-primary" onclick="openModal('addExamModal')">➕ إضافة اختبار</button>
                </div>
                
                <div class="cards-grid">
                    <?php foreach ($exams as $exam): ?>
                    <div class="card">
                        <h3><?php echo htmlspecialchars($exam['name']); ?></h3>
                        <p><strong>المادة:</strong> <?php echo htmlspecialchars($exam['subject_name']); ?></p>
                        <p><strong>عدد الأسئلة:</strong> <?php echo $exam['num_questions']; ?></p>
                        <p><strong>الدرجة الكلية:</strong> <?php echo $exam['total_score'] ?? 100; ?></p>
                        <p><strong>درجة النجاح:</strong> <?php echo $exam['pass_score'] ?? 60; ?>%</p>
                        <p><strong>الوقت:</strong> <?php echo $exam['time_limit'] ? $exam['time_limit'] . ' دقيقة' : 'بدون حد'; ?></p>
                        
                        <!-- إعدادات الاختبار -->
                        <div style="display: flex; flex-wrap: wrap; gap: 5px; margin-top: 10px;">
                            <?php if (isset($exam['show_result_to_student']) && $exam['show_result_to_student']): ?>
                            <span class="badge badge-success" title="إظهار النتيجة للطالب">👁️ النتيجة</span>
                            <?php else: ?>
                            <span class="badge badge-secondary" title="إخفاء النتيجة عن الطالب" style="background:#e0e0e0;color:#666;">🚫 النتيجة</span>
                            <?php endif; ?>
                            
                            <?php if (isset($exam['allow_multiple_attempts']) && $exam['allow_multiple_attempts']): ?>
                            <span class="badge badge-info" title="السماح بإعادة الاختبار">🔄 <?php echo $exam['max_attempts'] ?? 3; ?> محاولات</span>
                            <?php else: ?>
                            <span class="badge badge-warning" title="محاولة واحدة فقط">1️⃣ مرة واحدة</span>
                            <?php endif; ?>
                            
                            <?php if (isset($exam['shuffle_questions']) && $exam['shuffle_questions']): ?>
                            <span class="badge badge-primary" title="ترتيب عشوائي">🔀</span>
                            <?php endif; ?>
                            
                            <?php if (isset($exam['is_scheduled']) && $exam['is_scheduled']): ?>
                            <span class="badge badge-info" title="اختبار مجدول">🗓️ مجدول</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-actions">
                            <button class="btn btn-warning btn-sm" onclick="openEditExamModal(<?php echo htmlspecialchars(json_encode($exam)); ?>)">✏️ تعديل</button>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد؟');">
                                <input type="hidden" name="action" value="delete_exam">
                                <input type="hidden" name="id" value="<?php echo $exam['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">🗑️ حذف</button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- تبويب المواد -->
            <div class="tab-content" id="subjects">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>📚 إدارة المواد</h2>
                    <button class="btn btn-primary" onclick="openModal('addSubjectModal')">➕ إضافة مادة</button>
                </div>
                
                <div class="cards-grid">
                    <?php foreach ($subjects as $subject): ?>
                    <div class="card">
                        <h3><?php echo htmlspecialchars($subject['name']); ?></h3>
                        <?php if ($is_admin): ?>
                        <p><strong>المعلم:</strong> <?php echo htmlspecialchars($subject['teacher_name'] ?? 'غير محدد'); ?></p>
                        <?php endif; ?>
                        <div class="card-actions">
                            <button class="btn btn-warning btn-sm" onclick="openEditSubjectModal(<?php echo htmlspecialchars(json_encode($subject)); ?>)">✏️ تعديل</button>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد؟');">
                                <input type="hidden" name="action" value="delete_subject">
                                <input type="hidden" name="id" value="<?php echo $subject['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">🗑️ حذف</button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- تبويب الفصول (للمدير فقط) -->
            <?php if ($is_admin): ?>
            <div class="tab-content" id="classes">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>🏫 إدارة الفصول</h2>
                    <button class="btn btn-primary" onclick="openModal('addClassModal')">➕ إضافة فصل</button>
                </div>
                
                <div class="cards-grid">
                    <?php foreach ($classes as $class): ?>
                    <div class="card">
                        <h3><?php echo htmlspecialchars($class['name']); ?></h3>
                        <p><strong>المستوى:</strong> <?php echo $class['grade_level']; ?></p>
                        <div class="card-actions">
                            <button class="btn btn-warning btn-sm" onclick="openEditClassModal(<?php echo htmlspecialchars(json_encode($class)); ?>)">✏️ تعديل</button>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد؟');">
                                <input type="hidden" name="action" value="delete_class">
                                <input type="hidden" name="id" value="<?php echo $class['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">🗑️ حذف</button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal إضافة سؤال -->
    <div class="modal" id="addQuestionModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>➕ إضافة سؤال جديد</h2>
                <button class="close-btn" onclick="closeModal('addQuestionModal')">&times;</button>
            </div>
            <form method="POST" id="addQuestionForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_question">
                <input type="hidden" name="question_image" id="questionImagePath" value="">
                
                <div class="form-group">
                    <label>الاختبار</label>
                    <select name="exam_id" required>
                        <option value="">-- اختر الاختبار --</option>
                        <?php foreach ($exams as $exam): ?>
                        <option value="<?php echo $exam['id']; ?>">
                            <?php echo htmlspecialchars($exam['subject_name'] . ' - ' . $exam['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>نوع السؤال</label>
                    <div class="question-type-selector">
                        <?php foreach ($questionTypes as $type => $info): ?>
                        <div class="question-type-btn <?php echo $type === 'multiple_choice' ? 'active' : ''; ?>" 
                             data-type="<?php echo $type; ?>" onclick="selectQuestionType('<?php echo $type; ?>')">
                            <span class="icon"><?php echo $info['icon']; ?></span>
                            <span><?php echo $info['name']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="question_type" id="questionTypeInput" value="multiple_choice">
                </div>
                
                <!-- رفع صورة السؤال -->
                <div class="form-group">
                    <label>📷 صورة السؤال (اختياري)</label>
                    <div class="image-upload-area" id="imageUploadArea" onclick="document.getElementById('questionImageFile').click()">
                        <div class="upload-icon">📷</div>
                        <p>اضغط هنا لرفع صورة للسؤال</p>
                        <p style="font-size: 0.8rem; color: #999;">PNG, JPG, GIF - حد أقصى 5MB</p>
                        <input type="file" id="questionImageFile" accept="image/*" onchange="uploadImage(this)">
                    </div>
                    <div id="imagePreviewContainer" style="display: none; text-align: center; margin-top: 10px;">
                        <img id="imagePreview" class="image-preview" src="" alt="معاينة الصورة">
                        <br>
                        <button type="button" class="remove-image-btn" onclick="removeImage()">🗑️ إزالة الصورة</button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>نص السؤال</label>
                    <textarea name="question_text" rows="3" required placeholder="اكتب السؤال هنا... (يمكنك ترك هذا الحقل فارغاً إذا كان السؤال صورة فقط)"></textarea>
                </div>
                
                <!-- خيارات الاختيار من متعدد -->
                <div class="options-container" id="multipleChoiceOptions">
                    <div class="form-group">
                        <label>عدد الخيارات</label>
                        <select name="num_options" id="numOptionsSelect" onchange="updateOptionsCount()">
                            <option value="2">خياران</option>
                            <option value="3">3 خيارات</option>
                            <option value="4" selected>4 خيارات</option>
                            <option value="5">5 خيارات</option>
                            <option value="6">6 خيارات</option>
                        </select>
                    </div>
                    
                    <div id="optionsContainer">
                        <div class="option-row">
                            <input type="radio" name="correct_answer" value="A" checked>
                            <span>أ)</span>
                            <input type="text" name="option_a" placeholder="الخيار الأول">
                        </div>
                        <div class="option-row">
                            <input type="radio" name="correct_answer" value="B">
                            <span>ب)</span>
                            <input type="text" name="option_b" placeholder="الخيار الثاني">
                        </div>
                        <div class="option-row option-c">
                            <input type="radio" name="correct_answer" value="C">
                            <span>ج)</span>
                            <input type="text" name="option_c" placeholder="الخيار الثالث">
                        </div>
                        <div class="option-row option-d">
                            <input type="radio" name="correct_answer" value="D">
                            <span>د)</span>
                            <input type="text" name="option_d" placeholder="الخيار الرابع">
                        </div>
                        <div class="option-row option-e" style="display: none;">
                            <input type="radio" name="correct_answer" value="E">
                            <span>هـ)</span>
                            <input type="text" name="option_e" placeholder="الخيار الخامس">
                        </div>
                        <div class="option-row option-f" style="display: none;">
                            <input type="radio" name="correct_answer" value="F">
                            <span>و)</span>
                            <input type="text" name="option_f" placeholder="الخيار السادس">
                        </div>
                    </div>
                    <p style="color: #666; font-size: 0.9rem;">✓ حدد الإجابة الصحيحة بالضغط على الدائرة</p>
                </div>
                
                <!-- خيارات صح وخطأ -->
                <div class="options-container" id="trueFalseOptions" style="display: none;">
                    <div class="option-row">
                        <input type="radio" name="correct_answer" value="A" checked>
                        <span>✓ صح</span>
                    </div>
                    <div class="option-row">
                        <input type="radio" name="correct_answer" value="B">
                        <span>✗ خطأ</span>
                    </div>
                </div>
                
                <!-- أكمل الفراغ -->
                <div class="options-container fill-blank-container" id="fillBlankOptions" style="display: none;">
                    <h4 style="margin-top: 0; color: var(--primary-yellow);"><i class="fas fa-keyboard"></i> أكمل الفراغ بالسحب والإفلات</h4>
                    
                    <div class="words-input-area">
                        <label><strong>الكلمات المتاحة للسحب</strong></label>
                        <input type="text" name="available_words" placeholder="أدخل الكلمات مفصولة بفاصلة، مثال: التفاح، الموز، البرتقال">
                        <div class="help-text">
                            <i class="fas fa-lightbulb"></i> أدخل جميع الكلمات التي ستظهر للطالب ليختار منها
                        </div>
                    </div>
                    
                    <label><strong>الفقرات والفراغات</strong></label>
                    <div class="help-text" style="margin-bottom: 15px;">
                        <i class="fas fa-edit"></i> استخدم _____ (5 شرطات سفلية) لتحديد مكان الفراغ في الفقرة
                    </div>
                    
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <div class="paragraph-row">
                        <label>الفقرة <?php echo $i; ?></label>
                        <textarea name="paragraph_<?php echo $i; ?>" rows="2" placeholder="مثال: عاصمة المملكة العربية السعودية هي _____"></textarea>
                        <label style="color: #2e7d32;">الإجابة الصحيحة للفراغ</label>
                        <input type="text" name="paragraph_answer_<?php echo $i; ?>" placeholder="مثال: الرياض">
                    </div>
                    <?php endfor; ?>
                </div>
                
                <!-- وصّل بين العمودين -->
                <div class="options-container matching-container" id="matchingOptions" style="display: none;">
                    <h4 style="margin-top: 0; color: var(--primary-yellow);"><i class="fas fa-link"></i> وصّل بين العمودين</h4>
                    <div class="help-text" style="margin-bottom: 15px;">
                        <i class="fas fa-info-circle"></i> أدخل العناصر في العمود الأول ومقابلاتها الصحيحة في العمود الثاني. سيتم خلط العمود الثاني عشوائياً عند عرض السؤال للطالب.
                    </div>
                    
                    <div class="matching-label">
                        <span>العمود الأول (العناصر)</span>
                        <span>العمود الثاني (المقابل الصحيح)</span>
                    </div>
                    
                    <?php for ($i = 1; $i <= 6; $i++): ?>
                    <div class="matching-row">
                        <input type="text" name="match_left_<?php echo $i; ?>" placeholder="العنصر <?php echo $i; ?>">
                        <span class="matching-arrow">↔</span>
                        <input type="text" name="match_right_<?php echo $i; ?>" placeholder="المقابل الصحيح">
                    </div>
                    <?php endfor; ?>
                </div>
                
                <!-- إجابة قصيرة / مقالية -->
                <div class="options-container" id="essayOptions" style="display: none;">
                    <div class="form-group">
                        <label>الإجابة النموذجية (للمعلم فقط)</label>
                        <textarea name="model_answer" rows="4" placeholder="اكتب الإجابة النموذجية لتساعدك في التصحيح..."></textarea>
                        <p style="color: #666; font-size: 0.9rem;">⚠️ هذا النوع من الأسئلة يتطلب تصحيحاً يدوياً</p>
                    </div>
                </div>
                
                <!-- رفع ملف (ورقة عمل) -->
                <div class="options-container" id="fileUploadOptions" style="display: none; background: #e8f5e9; border: 2px dashed #4caf50;">
                    <h4 style="margin-top: 0; color: #2e7d32;">📎 إعدادات رفع الملفات</h4>
                    <p style="color: #666; margin-bottom: 20px;">
                        هذا النوع من الأسئلة يسمح للطالب بحل السؤال على ورقة ثم رفع صورة أو ملف الحل.
                    </p>
                    
                    <div class="form-group">
                        <label>تعليمات للطالب</label>
                        <textarea name="file_upload_instructions" rows="3" placeholder="مثال: قم بحل المسألة على ورقة ثم ارفع صورة واضحة للحل..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>أنواع الملفات المسموحة</label>
                            <select name="allowed_file_types">
                                <option value="jpg,jpeg,png">صور فقط (JPG, PNG)</option>
                                <option value="jpg,jpeg,png,pdf" selected>صور و PDF</option>
                                <option value="jpg,jpeg,png,pdf,doc,docx">صور و PDF و Word</option>
                                <option value="*">جميع الأنواع</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>الحد الأقصى لحجم الملف (MB)</label>
                            <select name="max_file_size">
                                <option value="2">2 ميجابايت</option>
                                <option value="5" selected>5 ميجابايت</option>
                                <option value="10">10 ميجابايت</option>
                                <option value="20">20 ميجابايت</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>عدد الملفات المسموح رفعها</label>
                        <select name="max_files">
                            <option value="1">ملف واحد</option>
                            <option value="2">ملفان</option>
                            <option value="3" selected>3 ملفات</option>
                            <option value="5">5 ملفات</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>الإجابة النموذجية (للمعلم فقط - اختياري)</label>
                        <textarea name="model_answer" rows="3" placeholder="يمكنك كتابة الحل النموذجي هنا لمساعدتك في التصحيح..."></textarea>
                    </div>
                    
                    <div class="help-text" style="background: #fff3cd; color: #856404;">
                        ⚠️ <strong>ملاحظة:</strong> هذا النوع من الأسئلة يتطلب تصحيحاً يدوياً. ستجد الملفات المرفوعة في صفحة النتائج.
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>درجة السؤال</label>
                        <input type="number" name="points" value="1" min="0.5" step="0.5">
                    </div>
                    <div class="form-group">
                        <label>شرح الإجابة (اختياري)</label>
                        <input type="text" name="explanation" placeholder="شرح يظهر بعد الإجابة">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 20px;">
                    💾 حفظ السؤال
                </button>
            </form>
        </div>
    </div>
    
    <!-- Modal إضافة اختبار -->
    <div class="modal" id="addExamModal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2>➕ إضافة اختبار جديد</h2>
                <button class="close-btn" onclick="closeModal('addExamModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_exam">
                
                <div class="form-group">
                    <label>المادة</label>
                    <select name="subject_id" required>
                        <option value="">-- اختر المادة --</option>
                        <?php foreach ($subjects as $subject): ?>
                        <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>اسم الاختبار</label>
                    <input type="text" name="name" required placeholder="مثال: اختبار الفترة الأولى">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>عدد الأسئلة</label>
                        <input type="number" name="num_questions" value="10" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>الوقت (بالدقائق)</label>
                        <input type="number" name="time_limit" value="30" min="0">
                        <small style="color:#666;">0 = بدون حد زمني</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>الدرجة الكلية</label>
                        <input type="number" name="total_score" value="20" min="1" required>
                        <small style="color:#666;">سيتم توزيعها على الأسئلة تلقائياً</small>
                    </div>
                    <div class="form-group">
                        <label>درجة النجاح (%)</label>
                        <input type="number" name="pass_score" value="60" min="0" max="100">
                    </div>
                </div>
                
                <!-- إعدادات الاختبار -->
                <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-top: 15px;">
                    <h4 style="margin-top: 0; color: #1e3c72;">⚙️ إعدادات الاختبار</h4>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="show_result_to_student" value="1" checked style="width: 20px; height: 20px;">
                            <span>👁️ إظهار النتيجة للطالب بعد الاختبار</span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="show_correct_answers" value="1" style="width: 20px; height: 20px;">
                            <span>✅ إظهار الإجابات الصحيحة للطالب</span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="allow_multiple_attempts" value="1" id="addAllowRetake" onchange="toggleMaxAttempts('add')" style="width: 20px; height: 20px;">
                            <span>🔄 السماح بإعادة الاختبار</span>
                        </label>
                    </div>
                    
                    <div class="form-group" id="addMaxAttemptsGroup" style="display: none; margin-right: 30px;">
                        <label>عدد المحاولات المسموحة</label>
                        <input type="number" name="max_attempts" value="3" min="2" max="10" style="width: 100px;">
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="shuffle_questions" value="1" checked style="width: 20px; height: 20px;">
                            <span>🔀 ترتيب عشوائي للأسئلة</span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="shuffle_options" value="1" checked style="width: 20px; height: 20px;">
                            <span>🔀 ترتيب عشوائي للخيارات</span>
                        </label>
                    </div>
                </div>
                
                <!-- إعدادات الجدولة -->
                <div style="background: #e3f2fd; padding: 15px; border-radius: 10px; margin-top: 15px;">
                    <h4 style="margin-top: 0; color: #1565c0;">🗓️ جدولة الاختبار</h4>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="is_scheduled" value="1" id="addIsScheduled" onchange="toggleScheduleFields('add')" style="width: 20px; height: 20px;">
                            <span>⏰ تحديد وقت محدد للاختبار</span>
                        </label>
                        <small style="color: #666; display: block; margin-top: 5px;">إذا تم تفعيله، لن يتمكن الطالب من الدخول للاختبار إلا في الوقت المحدد</small>
                    </div>
                    
                    <div id="addScheduleFields" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <label>📅 تاريخ البدء</label>
                                <input type="date" name="start_date" id="addStartDate">
                            </div>
                            <div class="form-group">
                                <label>⏰ وقت البدء</label>
                                <input type="time" name="start_time" id="addStartTime" value="08:00">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>📅 تاريخ الانتهاء</label>
                                <input type="date" name="end_date" id="addEndDate">
                            </div>
                            <div class="form-group">
                                <label>⏰ وقت الانتهاء</label>
                                <input type="time" name="end_time" id="addEndTime" value="23:59">
                            </div>
                        </div>
                        
                        <div class="help-text" style="background: #fff3cd; color: #856404;">
                            ⚠️ <strong>ملاحظة:</strong> الطالب لن يستطيع الدخول للاختبار قبل تاريخ البدء أو بعد تاريخ الانتهاء
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 20px;">💾 حفظ</button>
            </form>
        </div>
    </div>
    
    <!-- Modal تعديل اختبار -->
    <div class="modal" id="editExamModal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2>✏️ تعديل الاختبار</h2>
                <button class="close-btn" onclick="closeModal('editExamModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_exam">
                <input type="hidden" name="id" id="editExamId">
                
                <div class="form-group">
                    <label>اسم الاختبار</label>
                    <input type="text" name="name" id="editExamName" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>عدد الأسئلة</label>
                        <input type="number" name="num_questions" id="editExamQuestions" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>الوقت (بالدقائق)</label>
                        <input type="number" name="time_limit" id="editExamTime" min="0">
                        <small style="color:#666;">0 = بدون حد زمني</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>الدرجة الكلية</label>
                        <input type="number" name="total_score" id="editExamScore" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>درجة النجاح (%)</label>
                        <input type="number" name="pass_score" id="editExamPassScore" min="0" max="100">
                    </div>
                </div>
                
                <!-- إعدادات الاختبار -->
                <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-top: 15px;">
                    <h4 style="margin-top: 0; color: #1e3c72;">⚙️ إعدادات الاختبار</h4>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="show_result_to_student" value="1" id="editShowResult" style="width: 20px; height: 20px;">
                            <span>👁️ إظهار النتيجة للطالب بعد الاختبار</span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="show_correct_answers" value="1" id="editShowCorrect" style="width: 20px; height: 20px;">
                            <span>✅ إظهار الإجابات الصحيحة للطالب</span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="allow_multiple_attempts" value="1" id="editAllowRetake" onchange="toggleMaxAttempts('edit')" style="width: 20px; height: 20px;">
                            <span>🔄 السماح بإعادة الاختبار</span>
                        </label>
                    </div>
                    
                    <div class="form-group" id="editMaxAttemptsGroup" style="display: none; margin-right: 30px;">
                        <label>عدد المحاولات المسموحة</label>
                        <input type="number" name="max_attempts" id="editMaxAttempts" value="3" min="2" max="10" style="width: 100px;">
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="shuffle_questions" value="1" id="editShuffleQuestions" style="width: 20px; height: 20px;">
                            <span>🔀 ترتيب عشوائي للأسئلة</span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="shuffle_options" value="1" id="editShuffleOptions" style="width: 20px; height: 20px;">
                            <span>🔀 ترتيب عشوائي للخيارات</span>
                        </label>
                    </div>
                </div>
                
                <!-- إعدادات الجدولة -->
                <div style="background: #e3f2fd; padding: 15px; border-radius: 10px; margin-top: 15px;">
                    <h4 style="margin-top: 0; color: #1565c0;">🗓️ جدولة الاختبار</h4>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="is_scheduled" value="1" id="editIsScheduled" onchange="toggleScheduleFields('edit')" style="width: 20px; height: 20px;">
                            <span>⏰ تحديد وقت محدد للاختبار</span>
                        </label>
                        <small style="color: #666; display: block; margin-top: 5px;">إذا تم تفعيله، لن يتمكن الطالب من الدخول للاختبار إلا في الوقت المحدد</small>
                    </div>
                    
                    <div id="editScheduleFields" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <label>📅 تاريخ البدء</label>
                                <input type="date" name="start_date" id="editStartDate">
                            </div>
                            <div class="form-group">
                                <label>⏰ وقت البدء</label>
                                <input type="time" name="start_time" id="editStartTime" value="08:00">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>📅 تاريخ الانتهاء</label>
                                <input type="date" name="end_date" id="editEndDate">
                            </div>
                            <div class="form-group">
                                <label>⏰ وقت الانتهاء</label>
                                <input type="time" name="end_time" id="editEndTime" value="23:59">
                            </div>
                        </div>
                        
                        <div class="help-text" style="background: #fff3cd; color: #856404;">
                            ⚠️ <strong>ملاحظة:</strong> الطالب لن يستطيع الدخول للاختبار قبل تاريخ البدء أو بعد تاريخ الانتهاء
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 20px;">💾 حفظ التعديلات</button>
            </form>
        </div>
    </div>
    
    <!-- Modal إضافة مادة -->
    <div class="modal" id="addSubjectModal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>➕ إضافة مادة جديدة</h2>
                <button class="close-btn" onclick="closeModal('addSubjectModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_subject">
                
                <div class="form-group">
                    <label>اسم المادة</label>
                    <input type="text" name="name" required placeholder="مثال: الرياضيات">
                </div>
                
                <?php if ($is_admin): ?>
                <div class="form-group">
                    <label>المعلم المسؤول</label>
                    <select name="teacher_id">
                        <?php foreach ($teachers as $teacher): ?>
                        <option value="<?php echo $teacher['id']; ?>"><?php echo htmlspecialchars($teacher['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <button type="submit" class="btn btn-success" style="width: 100%;">💾 حفظ</button>
            </form>
        </div>
    </div>
    
    <!-- Modal تعديل مادة -->
    <div class="modal" id="editSubjectModal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>✏️ تعديل المادة</h2>
                <button class="close-btn" onclick="closeModal('editSubjectModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_subject">
                <input type="hidden" name="id" id="editSubjectId">
                
                <div class="form-group">
                    <label>اسم المادة</label>
                    <input type="text" name="name" id="editSubjectName" required>
                </div>
                
                <?php if ($is_admin): ?>
                <div class="form-group">
                    <label>المعلم المسؤول</label>
                    <select name="teacher_id" id="editSubjectTeacher">
                        <?php foreach ($teachers as $teacher): ?>
                        <option value="<?php echo $teacher['id']; ?>"><?php echo htmlspecialchars($teacher['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <button type="submit" class="btn btn-success" style="width: 100%;">💾 حفظ التعديلات</button>
            </form>
        </div>
    </div>
    
    <!-- Modal إضافة فصل -->
    <?php if ($is_admin): ?>
    <div class="modal" id="addClassModal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>➕ إضافة فصل جديد</h2>
                <button class="close-btn" onclick="closeModal('addClassModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_class">
                
                <div class="form-group">
                    <label>اسم الفصل</label>
                    <input type="text" name="name" required placeholder="مثال: الصف الأول - أ">
                </div>
                
                <div class="form-group">
                    <label>المستوى الدراسي</label>
                    <input type="number" name="grade_level" value="1" min="1" max="12">
                </div>
                
                <button type="submit" class="btn btn-success" style="width: 100%;">💾 حفظ</button>
            </form>
        </div>
    </div>
    
    <!-- Modal تعديل فصل -->
    <div class="modal" id="editClassModal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>✏️ تعديل الفصل</h2>
                <button class="close-btn" onclick="closeModal('editClassModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_class">
                <input type="hidden" name="id" id="editClassId">
                
                <div class="form-group">
                    <label>اسم الفصل</label>
                    <input type="text" name="name" id="editClassName" required>
                </div>
                
                <div class="form-group">
                    <label>المستوى الدراسي</label>
                    <input type="number" name="grade_level" id="editClassLevel" min="1" max="12">
                </div>
                
                <button type="submit" class="btn btn-success" style="width: 100%;">💾 حفظ التعديلات</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Modal تعديل سؤال -->
    <div class="modal" id="editQuestionModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>✏️ تعديل السؤال</h2>
                <button class="close-btn" onclick="closeModal('editQuestionModal')">&times;</button>
            </div>
            <form method="POST" id="editQuestionForm">
                <input type="hidden" name="action" value="edit_question">
                <input type="hidden" name="id" id="editQuestionId">
                <input type="hidden" name="question_image" id="editQuestionImagePath" value="">
                
                <div class="form-group">
                    <label>الاختبار</label>
                    <select name="exam_id" id="editQuestionExam" required>
                        <option value="">-- اختر الاختبار --</option>
                        <?php foreach ($exams as $exam): ?>
                        <option value="<?php echo $exam['id']; ?>">
                            <?php echo htmlspecialchars($exam['subject_name'] . ' - ' . $exam['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>نوع السؤال</label>
                    <div class="question-type-selector" id="editQuestionTypeSelector">
                        <?php foreach ($questionTypes as $type => $info): ?>
                        <div class="question-type-btn" data-type="<?php echo $type; ?>" onclick="selectEditQuestionType('<?php echo $type; ?>')">
                            <span class="icon"><?php echo $info['icon']; ?></span>
                            <span><?php echo $info['name']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="question_type" id="editQuestionTypeInput" value="multiple_choice">
                </div>
                
                <!-- رفع صورة السؤال في التعديل -->
                <div class="form-group">
                    <label>📷 صورة السؤال (اختياري)</label>
                    <div class="image-upload-area" id="editImageUploadArea" onclick="document.getElementById('editQuestionImageFile').click()">
                        <div class="upload-icon">📷</div>
                        <p>اضغط هنا لرفع صورة للسؤال</p>
                        <p style="font-size: 0.8rem; color: #999;">PNG, JPG, GIF - حد أقصى 5MB</p>
                        <input type="file" id="editQuestionImageFile" accept="image/*" onchange="uploadEditImage(this)">
                    </div>
                    <div id="editImagePreviewContainer" style="display: none; text-align: center; margin-top: 10px;">
                        <img id="editImagePreview" class="image-preview" src="" alt="معاينة الصورة">
                        <br>
                        <button type="button" class="remove-image-btn" onclick="removeEditImage()">🗑️ إزالة الصورة</button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>نص السؤال</label>
                    <textarea name="question_text" id="editQuestionText" rows="3" required></textarea>
                </div>
                
                <!-- خيارات الاختيار من متعدد -->
                <div class="options-container" id="editMultipleChoiceOptions">
                    <div class="form-group">
                        <label>عدد الخيارات</label>
                        <select name="num_options" id="editNumOptionsSelect" onchange="updateEditOptionsCount()">
                            <option value="2">خياران</option>
                            <option value="3">3 خيارات</option>
                            <option value="4">4 خيارات</option>
                            <option value="5">5 خيارات</option>
                            <option value="6">6 خيارات</option>
                        </select>
                    </div>
                    
                    <div id="editOptionsContainer">
                        <div class="option-row">
                            <input type="radio" name="correct_answer" value="A" id="editCorrectA">
                            <span>أ)</span>
                            <input type="text" name="option_a" id="editOptionA" placeholder="الخيار الأول">
                        </div>
                        <div class="option-row">
                            <input type="radio" name="correct_answer" value="B" id="editCorrectB">
                            <span>ب)</span>
                            <input type="text" name="option_b" id="editOptionB" placeholder="الخيار الثاني">
                        </div>
                        <div class="option-row edit-option-c">
                            <input type="radio" name="correct_answer" value="C" id="editCorrectC">
                            <span>ج)</span>
                            <input type="text" name="option_c" id="editOptionC" placeholder="الخيار الثالث">
                        </div>
                        <div class="option-row edit-option-d">
                            <input type="radio" name="correct_answer" value="D" id="editCorrectD">
                            <span>د)</span>
                            <input type="text" name="option_d" id="editOptionD" placeholder="الخيار الرابع">
                        </div>
                        <div class="option-row edit-option-e" style="display: none;">
                            <input type="radio" name="correct_answer" value="E" id="editCorrectE">
                            <span>هـ)</span>
                            <input type="text" name="option_e" id="editOptionE" placeholder="الخيار الخامس">
                        </div>
                        <div class="option-row edit-option-f" style="display: none;">
                            <input type="radio" name="correct_answer" value="F" id="editCorrectF">
                            <span>و)</span>
                            <input type="text" name="option_f" id="editOptionF" placeholder="الخيار السادس">
                        </div>
                    </div>
                    <p style="color: #666; font-size: 0.9rem;">✓ حدد الإجابة الصحيحة بالضغط على الدائرة</p>
                </div>
                
                <!-- خيارات صح وخطأ -->
                <div class="options-container" id="editTrueFalseOptions" style="display: none;">
                    <div class="option-row">
                        <input type="radio" name="correct_answer" value="A" id="editTFCorrectA">
                        <span>✓ صح</span>
                    </div>
                    <div class="option-row">
                        <input type="radio" name="correct_answer" value="B" id="editTFCorrectB">
                        <span>✗ خطأ</span>
                    </div>
                </div>
                
                <!-- أكمل الفراغ -->
                <div class="options-container fill-blank-container" id="editFillBlankOptions" style="display: none;">
                    <h4 style="margin-top: 0; color: #e65100;">🔤 أكمل الفراغ بالسحب والإفلات</h4>
                    
                    <div class="words-input-area">
                        <label><strong>الكلمات المتاحة للسحب</strong></label>
                        <input type="text" name="available_words" id="editAvailableWords" placeholder="أدخل الكلمات مفصولة بفاصلة">
                    </div>
                    
                    <label><strong>الفقرات والفراغات</strong></label>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <div class="paragraph-row">
                        <label>الفقرة <?php echo $i; ?></label>
                        <textarea name="paragraph_<?php echo $i; ?>" id="editParagraph<?php echo $i; ?>" rows="2"></textarea>
                        <label style="color: #2e7d32;">الإجابة الصحيحة</label>
                        <input type="text" name="paragraph_answer_<?php echo $i; ?>" id="editParagraphAnswer<?php echo $i; ?>">
                    </div>
                    <?php endfor; ?>
                </div>
                
                <!-- وصّل -->
                <div class="options-container matching-container" id="editMatchingOptions" style="display: none;">
                    <h4 style="margin-top: 0; color: #1565c0;">🔗 وصّل بين العمودين</h4>
                    <div class="matching-label">
                        <span>العمود الأول</span>
                        <span>العمود الثاني</span>
                    </div>
                    <?php for ($i = 1; $i <= 6; $i++): ?>
                    <div class="matching-row">
                        <input type="text" name="match_left_<?php echo $i; ?>" id="editMatchLeft<?php echo $i; ?>" placeholder="العنصر <?php echo $i; ?>">
                        <span class="matching-arrow">↔</span>
                        <input type="text" name="match_right_<?php echo $i; ?>" id="editMatchRight<?php echo $i; ?>" placeholder="المقابل الصحيح">
                    </div>
                    <?php endfor; ?>
                </div>
                
                <!-- إجابة قصيرة / مقالية -->
                <div class="options-container" id="editEssayOptions" style="display: none;">
                    <div class="form-group">
                        <label>الإجابة النموذجية (للمعلم فقط)</label>
                        <textarea name="model_answer" id="editModelAnswer" rows="4" placeholder="اكتب الإجابة النموذجية..."></textarea>
                        <p style="color: #666; font-size: 0.9rem;">⚠️ هذا النوع من الأسئلة يتطلب تصحيحاً يدوياً</p>
                    </div>
                </div>
                
                <!-- رفع ملف في التعديل -->
                <div class="options-container" id="editFileUploadOptions" style="display: none; background: #e8f5e9; border: 2px dashed #4caf50;">
                    <h4 style="margin-top: 0; color: #2e7d32;">📎 إعدادات رفع الملفات</h4>
                    
                    <div class="form-group">
                        <label>تعليمات للطالب</label>
                        <textarea name="file_upload_instructions" id="editFileUploadInstructions" rows="3" placeholder="مثال: قم بحل المسألة على ورقة..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>أنواع الملفات المسموحة</label>
                            <select name="allowed_file_types" id="editAllowedFileTypes">
                                <option value="jpg,jpeg,png">صور فقط</option>
                                <option value="jpg,jpeg,png,pdf">صور و PDF</option>
                                <option value="jpg,jpeg,png,pdf,doc,docx">صور و PDF و Word</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>الحد الأقصى للحجم (MB)</label>
                            <select name="max_file_size" id="editMaxFileSize">
                                <option value="2">2 MB</option>
                                <option value="5">5 MB</option>
                                <option value="10">10 MB</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>عدد الملفات</label>
                        <select name="max_files" id="editMaxFiles">
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                            <option value="5">5</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>الإجابة النموذجية</label>
                        <textarea name="model_answer" id="editFileModelAnswer" rows="3"></textarea>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>درجة السؤال</label>
                        <input type="number" name="points" id="editQuestionPoints" value="1" min="0.5" step="0.5">
                    </div>
                    <div class="form-group">
                        <label>شرح الإجابة (اختياري)</label>
                        <input type="text" name="explanation" id="editQuestionExplanation" placeholder="شرح يظهر بعد الإجابة">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 20px;">
                    💾 حفظ التعديلات
                </button>
            </form>
        </div>
    </div>
    
    <script>
        // التبويبات
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                openTab(this.dataset.tab);
            });
        });
        
        // دالة فتح التبويب (تُستخدم في روابط لوحة التحكم أيضاً)
        function openTab(tabName) {
            // إخفاء جميع التبويبات
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => {
                c.classList.remove('active');
                c.style.display = 'none';
            });
            
            // إظهار التبويب المطلوب
            const tabBtn = document.querySelector('.tab[data-tab="' + tabName + '"]');
            const tabContent = document.getElementById(tabName);
            
            if (tabBtn) tabBtn.classList.add('active');
            if (tabContent) {
                tabContent.classList.add('active');
                tabContent.style.display = 'block';
            }
        }
        
        // التحقق من وجود tab في الرابط عند التحميل
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const tabFromUrl = urlParams.get('tab');
            
            if (tabFromUrl) {
                openTab(tabFromUrl);
            } else {
                // التأكد من أن التبويب الأول (dashboard) ظاهر
                const dashboardTab = document.getElementById('dashboard');
                if (dashboardTab) {
                    dashboardTab.style.display = 'block';
                }
            }
        });
        
        // Modal functions
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        
        function openAddQuestionModal() {
            // إعادة تعيين النموذج
            document.getElementById('addQuestionForm').reset();
            document.getElementById('questionImagePath').value = '';
            document.getElementById('imagePreviewContainer').style.display = 'none';
            document.getElementById('imageUploadArea').classList.remove('has-image');
            selectQuestionType('multiple_choice');
            openModal('addQuestionModal');
        }
        
        // رفع الصورة
        function uploadImage(input) {
            if (input.files && input.files[0]) {
                var formData = new FormData();
                formData.append('image', input.files[0]);
                
                fetch('api/upload.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('questionImagePath').value = data.path;
                        document.getElementById('imagePreview').src = data.path;
                        document.getElementById('imagePreviewContainer').style.display = 'block';
                        document.getElementById('imageUploadArea').classList.add('has-image');
                    } else {
                        alert('خطأ: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('حدث خطأ أثناء رفع الصورة');
                    console.error(error);
                });
            }
        }
        
        function removeImage() {
            document.getElementById('questionImagePath').value = '';
            document.getElementById('imagePreview').src = '';
            document.getElementById('imagePreviewContainer').style.display = 'none';
            document.getElementById('imageUploadArea').classList.remove('has-image');
            document.getElementById('questionImageFile').value = '';
        }
        
        // رفع صورة في التعديل
        function uploadEditImage(input) {
            if (input.files && input.files[0]) {
                var formData = new FormData();
                formData.append('image', input.files[0]);
                
                fetch('api/upload.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('editQuestionImagePath').value = data.path;
                        document.getElementById('editImagePreview').src = data.path;
                        document.getElementById('editImagePreviewContainer').style.display = 'block';
                        document.getElementById('editImageUploadArea').classList.add('has-image');
                    } else {
                        alert('خطأ: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('حدث خطأ أثناء رفع الصورة');
                    console.error(error);
                });
            }
        }
        
        function removeEditImage() {
            document.getElementById('editQuestionImagePath').value = '';
            document.getElementById('editImagePreview').src = '';
            document.getElementById('editImagePreviewContainer').style.display = 'none';
            document.getElementById('editImageUploadArea').classList.remove('has-image');
            document.getElementById('editQuestionImageFile').value = '';
        }
        
        // اختيار نوع السؤال
        function selectQuestionType(type) {
            document.querySelectorAll('#addQuestionModal .question-type-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelector('#addQuestionModal [data-type="' + type + '"]').classList.add('active');
            document.getElementById('questionTypeInput').value = type;
            
            // إخفاء جميع الخيارات
            document.getElementById('multipleChoiceOptions').style.display = 'none';
            document.getElementById('trueFalseOptions').style.display = 'none';
            document.getElementById('fillBlankOptions').style.display = 'none';
            document.getElementById('matchingOptions').style.display = 'none';
            document.getElementById('essayOptions').style.display = 'none';
            document.getElementById('fileUploadOptions').style.display = 'none';
            
            // إظهار الخيارات المناسبة
            switch(type) {
                case 'multiple_choice':
                    document.getElementById('multipleChoiceOptions').style.display = 'block';
                    break;
                case 'true_false':
                    document.getElementById('trueFalseOptions').style.display = 'block';
                    break;
                case 'fill_blank':
                    document.getElementById('fillBlankOptions').style.display = 'block';
                    break;
                case 'matching':
                    document.getElementById('matchingOptions').style.display = 'block';
                    break;
                case 'short_answer':
                case 'essay':
                    document.getElementById('essayOptions').style.display = 'block';
                    break;
                case 'file_upload':
                    document.getElementById('fileUploadOptions').style.display = 'block';
                    break;
            }
        }
        
        // تحديث عدد الخيارات
        function updateOptionsCount() {
            const num = parseInt(document.getElementById('numOptionsSelect').value);
            
            document.querySelector('.option-c').style.display = num >= 3 ? 'flex' : 'none';
            document.querySelector('.option-d').style.display = num >= 4 ? 'flex' : 'none';
            document.querySelector('.option-e').style.display = num >= 5 ? 'flex' : 'none';
            document.querySelector('.option-f').style.display = num >= 6 ? 'flex' : 'none';
        }
        
        // تبديل إظهار حقل عدد المحاولات
        function toggleMaxAttempts(prefix) {
            const checkbox = document.getElementById(prefix + 'AllowRetake');
            const group = document.getElementById(prefix + 'MaxAttemptsGroup');
            if (checkbox && group) {
                group.style.display = checkbox.checked ? 'block' : 'none';
            }
        }
        
        // تبديل إظهار حقول الجدولة
        function toggleScheduleFields(prefix) {
            const checkbox = document.getElementById(prefix + 'IsScheduled');
            const fields = document.getElementById(prefix + 'ScheduleFields');
            if (checkbox && fields) {
                fields.style.display = checkbox.checked ? 'block' : 'none';
            }
        }
        
        // فتح modal تعديل الاختبار
        function openEditExamModal(exam) {
            document.getElementById('editExamId').value = exam.id;
            document.getElementById('editExamName').value = exam.name;
            document.getElementById('editExamQuestions').value = exam.num_questions;
            document.getElementById('editExamTime').value = exam.time_limit;
            document.getElementById('editExamScore').value = exam.total_score || 100;
            document.getElementById('editExamPassScore').value = exam.pass_score || 60;
            
            // إعدادات الاختبار
            document.getElementById('editShowResult').checked = exam.show_result_to_student == 1;
            document.getElementById('editShowCorrect').checked = exam.show_correct_answers == 1;
            document.getElementById('editAllowRetake').checked = exam.allow_multiple_attempts == 1;
            document.getElementById('editMaxAttempts').value = exam.max_attempts || 3;
            document.getElementById('editShuffleQuestions').checked = exam.shuffle_questions == 1;
            document.getElementById('editShuffleOptions').checked = exam.shuffle_options == 1;
            
            // إعدادات الجدولة
            document.getElementById('editIsScheduled').checked = exam.is_scheduled == 1;
            
            if (exam.start_datetime) {
                const startParts = exam.start_datetime.split(' ');
                document.getElementById('editStartDate').value = startParts[0];
                document.getElementById('editStartTime').value = startParts[1] ? startParts[1].substring(0, 5) : '08:00';
            } else {
                document.getElementById('editStartDate').value = '';
                document.getElementById('editStartTime').value = '08:00';
            }
            
            if (exam.end_datetime) {
                const endParts = exam.end_datetime.split(' ');
                document.getElementById('editEndDate').value = endParts[0];
                document.getElementById('editEndTime').value = endParts[1] ? endParts[1].substring(0, 5) : '23:59';
            } else {
                document.getElementById('editEndDate').value = '';
                document.getElementById('editEndTime').value = '23:59';
            }
            
            // تحديث إظهار حقل عدد المحاولات
            toggleMaxAttempts('edit');
            
            // تحديث إظهار حقول الجدولة
            toggleScheduleFields('edit');
            
            openModal('editExamModal');
        }
        
        // فتح modal تعديل المادة
        function openEditSubjectModal(subject) {
            document.getElementById('editSubjectId').value = subject.id;
            document.getElementById('editSubjectName').value = subject.name;
            if (document.getElementById('editSubjectTeacher')) {
                document.getElementById('editSubjectTeacher').value = subject.teacher_id;
            }
            openModal('editSubjectModal');
        }
        
        // فتح modal تعديل الفصل
        function openEditClassModal(classData) {
            document.getElementById('editClassId').value = classData.id;
            document.getElementById('editClassName').value = classData.name;
            document.getElementById('editClassLevel').value = classData.grade_level;
            openModal('editClassModal');
        }
        
        // فتح modal تعديل السؤال
        function openEditQuestionModal(question) {
            // البيانات الأساسية
            document.getElementById('editQuestionId').value = question.id;
            document.getElementById('editQuestionExam').value = question.exam_id;
            document.getElementById('editQuestionText').value = question.question_text;
            document.getElementById('editQuestionPoints').value = question.points || 1;
            document.getElementById('editQuestionExplanation').value = question.explanation || '';
            
            // صورة السؤال
            if (question.question_image) {
                document.getElementById('editQuestionImagePath').value = question.question_image;
                document.getElementById('editImagePreview').src = question.question_image;
                document.getElementById('editImagePreviewContainer').style.display = 'block';
                document.getElementById('editImageUploadArea').classList.add('has-image');
            } else {
                document.getElementById('editQuestionImagePath').value = '';
                document.getElementById('editImagePreviewContainer').style.display = 'none';
                document.getElementById('editImageUploadArea').classList.remove('has-image');
            }
            
            // نوع السؤال
            const questionType = question.question_type || 'multiple_choice';
            selectEditQuestionType(questionType);
            
            // ملء البيانات حسب نوع السؤال
            switch(questionType) {
                case 'multiple_choice':
                    document.getElementById('editNumOptionsSelect').value = question.num_options || 4;
                    document.getElementById('editOptionA').value = question.option_a || '';
                    document.getElementById('editOptionB').value = question.option_b || '';
                    document.getElementById('editOptionC').value = question.option_c || '';
                    document.getElementById('editOptionD').value = question.option_d || '';
                    document.getElementById('editOptionE').value = question.option_e || '';
                    document.getElementById('editOptionF').value = question.option_f || '';
                    
                    // تحديد الإجابة الصحيحة
                    const correctRadio = document.getElementById('editCorrect' + (question.correct_answer || 'A'));
                    if (correctRadio) correctRadio.checked = true;
                    
                    updateEditOptionsCount();
                    break;
                    
                case 'true_false':
                    const tfRadio = document.getElementById('editTFCorrect' + (question.correct_answer || 'A'));
                    if (tfRadio) tfRadio.checked = true;
                    break;
                    
                case 'fill_blank':
                    if (question.correct_answer_text) {
                        try {
                            const data = JSON.parse(question.correct_answer_text);
                            if (data.words) {
                                document.getElementById('editAvailableWords').value = data.words.join(', ');
                            }
                            if (data.paragraphs) {
                                data.paragraphs.forEach((para, index) => {
                                    const paraInput = document.getElementById('editParagraph' + (index + 1));
                                    const answerInput = document.getElementById('editParagraphAnswer' + (index + 1));
                                    if (paraInput) paraInput.value = para.text || '';
                                    if (answerInput) answerInput.value = para.answer || '';
                                });
                            }
                        } catch (e) {
                            document.getElementById('editAvailableWords').value = question.correct_answer_text;
                        }
                    }
                    break;
                    
                case 'matching':
                    if (question.matching_pairs) {
                        try {
                            const pairs = JSON.parse(question.matching_pairs);
                            pairs.forEach((pair, index) => {
                                const leftInput = document.getElementById('editMatchLeft' + (index + 1));
                                const rightInput = document.getElementById('editMatchRight' + (index + 1));
                                if (leftInput) leftInput.value = pair.left || '';
                                if (rightInput) rightInput.value = pair.right || '';
                            });
                        } catch (e) {}
                    }
                    break;
                    
                case 'short_answer':
                case 'essay':
                    document.getElementById('editModelAnswer').value = question.correct_answer_text || '';
                    break;
            }
            
            openModal('editQuestionModal');
        }
        
        // اختيار نوع السؤال في نموذج التعديل
        function selectEditQuestionType(type) {
            document.querySelectorAll('#editQuestionTypeSelector .question-type-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            const activeBtn = document.querySelector('#editQuestionTypeSelector [data-type="' + type + '"]');
            if (activeBtn) activeBtn.classList.add('active');
            
            document.getElementById('editQuestionTypeInput').value = type;
            
            // إخفاء جميع الخيارات
            document.getElementById('editMultipleChoiceOptions').style.display = 'none';
            document.getElementById('editTrueFalseOptions').style.display = 'none';
            document.getElementById('editFillBlankOptions').style.display = 'none';
            document.getElementById('editMatchingOptions').style.display = 'none';
            document.getElementById('editEssayOptions').style.display = 'none';
            document.getElementById('editFileUploadOptions').style.display = 'none';
            
            // إظهار الخيارات المناسبة
            switch(type) {
                case 'multiple_choice':
                    document.getElementById('editMultipleChoiceOptions').style.display = 'block';
                    break;
                case 'true_false':
                    document.getElementById('editTrueFalseOptions').style.display = 'block';
                    break;
                case 'fill_blank':
                    document.getElementById('editFillBlankOptions').style.display = 'block';
                    break;
                case 'matching':
                    document.getElementById('editMatchingOptions').style.display = 'block';
                    break;
                case 'short_answer':
                case 'essay':
                    document.getElementById('editEssayOptions').style.display = 'block';
                    break;
                case 'file_upload':
                    document.getElementById('editFileUploadOptions').style.display = 'block';
                    break;
            }
        }
        
        // تحديث عدد الخيارات في نموذج التعديل
        function updateEditOptionsCount() {
            const num = parseInt(document.getElementById('editNumOptionsSelect').value);
            
            document.querySelector('.edit-option-c').style.display = num >= 3 ? 'flex' : 'none';
            document.querySelector('.edit-option-d').style.display = num >= 4 ? 'flex' : 'none';
            document.querySelector('.edit-option-e').style.display = num >= 5 ? 'flex' : 'none';
            document.querySelector('.edit-option-f').style.display = num >= 6 ? 'flex' : 'none';
        }
        
        // إغلاق Modal عند النقر خارجها
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>
