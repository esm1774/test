<?php
/**
 * Admin Actions - معالجة الإجراءات (إضافة، تعديل، حذف)
 */

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    try {
        switch ($action) {
            // ============ المواد ============
            case 'add_subject':
                $name = trim($_POST['name'] ?? '');
                $code = trim($_POST['code'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $subject_teacher_id = $is_admin ? ($_POST['teacher_id'] ?? $teacher_id) : $teacher_id;
                
                if (empty($name)) {
                    throw new Exception('اسم المادة مطلوب');
                }
                
                $stmt = $pdo->prepare("INSERT INTO subjects (name, code, description, teacher_id, is_active) VALUES (?, ?, ?, ?, 1)");
                $stmt->execute([$name, $code, $description, $subject_teacher_id]);
                
                $message = 'تم إضافة المادة بنجاح';
                $messageType = 'success';
                break;
                
            case 'edit_subject':
                $subject_id = $_POST['subject_id'];
                $name = trim($_POST['name'] ?? '');
                $code = trim($_POST['code'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                $subject_teacher_id = $is_admin ? ($_POST['teacher_id'] ?? null) : null;
                
                if ($is_admin && $subject_teacher_id) {
                    $stmt = $pdo->prepare("UPDATE subjects SET name = ?, code = ?, description = ?, teacher_id = ?, is_active = ? WHERE id = ?");
                    $stmt->execute([$name, $code, $description, $subject_teacher_id, $is_active, $subject_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE subjects SET name = ?, code = ?, description = ?, is_active = ? WHERE id = ?");
                    $stmt->execute([$name, $code, $description, $is_active, $subject_id]);
                }
                
                $message = 'تم تعديل المادة بنجاح';
                $messageType = 'success';
                break;
                
            case 'delete_subject':
                $subject_id = $_POST['subject_id'];
                $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
                $stmt->execute([$subject_id]);
                
                $message = 'تم حذف المادة بنجاح';
                $messageType = 'success';
                break;
                
            // ============ الاختبارات ============
            case 'add_exam':
                $name = trim($_POST['name'] ?? '');
                $subject_id = $_POST['subject_id'] ?? '';
                $num_questions = $_POST['num_questions'] ?? 10;
                $total_score = $_POST['total_score'] ?? 100;
                $time_limit = $_POST['time_limit'] ?? null;
                $show_result = isset($_POST['show_result_to_student']) ? 1 : 0;
                $show_answers = isset($_POST['show_correct_answers']) ? 1 : 0;
                $shuffle_q = isset($_POST['shuffle_questions']) ? 1 : 0;
                $shuffle_o = isset($_POST['shuffle_options']) ? 1 : 0;
                $allow_retake = isset($_POST['allow_multiple_attempts']) ? 1 : 0;
                $max_attempts = $_POST['max_attempts'] ?? 1;
                $is_scheduled = isset($_POST['is_scheduled']) ? 1 : 0;
                $start_datetime = $_POST['start_datetime'] ?? null;
                $end_datetime = $_POST['end_datetime'] ?? null;
                
                if (empty($name) || empty($subject_id)) {
                    throw new Exception('اسم الاختبار والمادة مطلوبان');
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO exams (name, subject_id, num_questions, total_score, time_limit, 
                                      show_result_to_student, show_correct_answers, shuffle_questions, shuffle_options,
                                      allow_multiple_attempts, max_attempts, is_scheduled, start_datetime, end_datetime, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                ");
                $stmt->execute([
                    $name, $subject_id, $num_questions, $total_score, $time_limit,
                    $show_result, $show_answers, $shuffle_q, $shuffle_o,
                    $allow_retake, $max_attempts, $is_scheduled, $start_datetime, $end_datetime
                ]);
                
                $message = 'تم إضافة الاختبار بنجاح';
                $messageType = 'success';
                break;
                
            case 'edit_exam':
                $exam_id = $_POST['exam_id'];
                $name = trim($_POST['name'] ?? '');
                $subject_id = $_POST['subject_id'] ?? '';
                $num_questions = $_POST['num_questions'] ?? 10;
                $total_score = $_POST['total_score'] ?? 100;
                $time_limit = $_POST['time_limit'] ?? null;
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                $show_result = isset($_POST['show_result_to_student']) ? 1 : 0;
                $show_answers = isset($_POST['show_correct_answers']) ? 1 : 0;
                $shuffle_q = isset($_POST['shuffle_questions']) ? 1 : 0;
                $shuffle_o = isset($_POST['shuffle_options']) ? 1 : 0;
                $allow_retake = isset($_POST['allow_multiple_attempts']) ? 1 : 0;
                $max_attempts = $_POST['max_attempts'] ?? 1;
                $is_scheduled = isset($_POST['is_scheduled']) ? 1 : 0;
                $start_datetime = $_POST['start_datetime'] ?? null;
                $end_datetime = $_POST['end_datetime'] ?? null;
                
                $stmt = $pdo->prepare("
                    UPDATE exams SET name = ?, subject_id = ?, num_questions = ?, total_score = ?, time_limit = ?,
                                    show_result_to_student = ?, show_correct_answers = ?, shuffle_questions = ?, shuffle_options = ?,
                                    allow_multiple_attempts = ?, max_attempts = ?, is_scheduled = ?, start_datetime = ?, end_datetime = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $name, $subject_id, $num_questions, $total_score, $time_limit,
                    $show_result, $show_answers, $shuffle_q, $shuffle_o,
                    $allow_retake, $max_attempts, $is_scheduled, $start_datetime, $end_datetime, $is_active, $exam_id
                ]);
                
                $message = 'تم تعديل الاختبار بنجاح';
                $messageType = 'success';
                break;
                
            case 'delete_exam':
                $exam_id = $_POST['exam_id'];
                $stmt = $pdo->prepare("DELETE FROM exams WHERE id = ?");
                $stmt->execute([$exam_id]);
                
                $message = 'تم حذف الاختبار بنجاح';
                $messageType = 'success';
                break;
                
            // ============ الأسئلة ============
            case 'add_question':
                $exam_id = $_POST['exam_id'] ?? '';
                $question_type = $_POST['question_type'] ?? 'multiple_choice';
                $question_text = trim($_POST['question_text'] ?? '');
                $points = $_POST['points'] ?? 1;
                $explanation = trim($_POST['explanation'] ?? '');
                
                if (empty($exam_id)) {
                    throw new Exception('يجب اختيار الاختبار');
                }
                
                // جلب subject_id من الاختبار
                $stmt = $pdo->prepare("SELECT subject_id FROM exams WHERE id = ?");
                $stmt->execute([$exam_id]);
                $exam = $stmt->fetch(PDO::FETCH_ASSOC);
                $subject_id = $exam['subject_id'] ?? null;
                
                // معالجة الصورة
                $question_image = null;
                if (isset($_FILES['question_image']) && $_FILES['question_image']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = 'uploads/questions/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $fileName = uniqid() . '_' . basename($_FILES['question_image']['name']);
                    $targetPath = $uploadDir . $fileName;
                    if (move_uploaded_file($_FILES['question_image']['tmp_name'], $targetPath)) {
                        $question_image = $targetPath;
                    }
                }
                
                // بناء البيانات حسب نوع السؤال
                $option_a = $option_b = $option_c = $option_d = $option_e = $option_f = null;
                $correct_answer = null;
                $correct_answer_text = null;
                $matching_pairs = null;
                $requires_manual_grading = 0;
                $num_options = 4;
                $file_upload_settings = null;
                
                switch ($question_type) {
                    case 'multiple_choice':
                        $num_options = $_POST['num_options'] ?? 4;
                        $option_a = $_POST['option_a'] ?? '';
                        $option_b = $_POST['option_b'] ?? '';
                        $option_c = $_POST['option_c'] ?? '';
                        $option_d = $_POST['option_d'] ?? '';
                        $option_e = $_POST['option_e'] ?? '';
                        $option_f = $_POST['option_f'] ?? '';
                        $correct_answer = $_POST['correct_answer'] ?? 'A';
                        break;
                        
                    case 'true_false':
                        $num_options = 2;
                        $option_a = 'صح';
                        $option_b = 'خطأ';
                        $correct_answer = $_POST['correct_answer_tf'] === 'true' ? 'A' : 'B';
                        break;
                        
                    case 'fill_blank':
                        $words = $_POST['fill_words'] ?? '';
                        $paragraphs = [];
                        for ($i = 1; $i <= 10; $i++) {
                            if (!empty($_POST['fill_paragraph_' . $i])) {
                                $paragraphs[] = [
                                    'text' => $_POST['fill_paragraph_' . $i],
                                    'answer' => $_POST['fill_answer_' . $i] ?? ''
                                ];
                            }
                        }
                        $correct_answer_text = json_encode([
                            'words' => array_map('trim', explode(',', $words)),
                            'paragraphs' => $paragraphs
                        ], JSON_UNESCAPED_UNICODE);
                        break;
                        
                    case 'matching':
                        $pairs = [];
                        for ($i = 1; $i <= 10; $i++) {
                            if (!empty($_POST['match_left_' . $i]) && !empty($_POST['match_right_' . $i])) {
                                $pairs[] = [
                                    'left' => $_POST['match_left_' . $i],
                                    'right' => $_POST['match_right_' . $i]
                                ];
                            }
                        }
                        $matching_pairs = json_encode($pairs, JSON_UNESCAPED_UNICODE);
                        break;
                        
                    case 'short_answer':
                    case 'essay':
                        $correct_answer_text = $_POST['model_answer'] ?? '';
                        $requires_manual_grading = 1;
                        break;
                        
                    case 'file_upload':
                        $requires_manual_grading = 1;
                        $file_upload_settings = json_encode([
                            'instructions' => $_POST['file_instructions'] ?? '',
                            'allowed_types' => $_POST['allowed_file_types'] ?? 'images',
                            'max_size' => $_POST['max_file_size'] ?? 5,
                            'max_files' => $_POST['max_files'] ?? 3
                        ], JSON_UNESCAPED_UNICODE);
                        break;
                }
                
                // التحقق من الأعمدة الموجودة
                $columns = [];
                $values = [];
                $params = [];
                
                // الأعمدة الأساسية
                $columns[] = 'exam_id'; $values[] = '?'; $params[] = $exam_id;
                $columns[] = 'subject_id'; $values[] = '?'; $params[] = $subject_id;
                $columns[] = 'question_text'; $values[] = '?'; $params[] = $question_text;
                $columns[] = 'question_type'; $values[] = '?'; $params[] = $question_type;
                $columns[] = 'points'; $values[] = '?'; $params[] = $points;
                
                // الأعمدة الاختيارية
                $optionalColumns = [
                    'option_a' => $option_a,
                    'option_b' => $option_b,
                    'option_c' => $option_c,
                    'option_d' => $option_d,
                    'option_e' => $option_e,
                    'option_f' => $option_f,
                    'correct_answer' => $correct_answer,
                    'correct_answer_text' => $correct_answer_text,
                    'matching_pairs' => $matching_pairs,
                    'num_options' => $num_options,
                    'requires_manual_grading' => $requires_manual_grading,
                    'question_image' => $question_image,
                    'explanation' => $explanation,
                    'file_upload_settings' => $file_upload_settings
                ];
                
                // التحقق من وجود كل عمود
                $existingColumns = $pdo->query("SHOW COLUMNS FROM questions")->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($optionalColumns as $col => $val) {
                    if (in_array($col, $existingColumns)) {
                        $columns[] = $col;
                        $values[] = '?';
                        $params[] = $val;
                    }
                }
                
                $sql = "INSERT INTO questions (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ")";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                
                $message = 'تم إضافة السؤال بنجاح';
                $messageType = 'success';
                break;
                
            case 'edit_question':
                $question_id = $_POST['question_id'];
                $exam_id = $_POST['exam_id'] ?? '';
                $question_text = trim($_POST['question_text'] ?? '');
                $points = $_POST['points'] ?? 1;
                $correct_answer = $_POST['correct_answer'] ?? null;
                $option_a = $_POST['option_a'] ?? null;
                $option_b = $_POST['option_b'] ?? null;
                $option_c = $_POST['option_c'] ?? null;
                $option_d = $_POST['option_d'] ?? null;
                
                $stmt = $pdo->prepare("
                    UPDATE questions SET exam_id = ?, question_text = ?, points = ?, 
                                        option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_answer = ?
                    WHERE id = ?
                ");
                $stmt->execute([$exam_id, $question_text, $points, $option_a, $option_b, $option_c, $option_d, $correct_answer, $question_id]);
                
                $message = 'تم تعديل السؤال بنجاح';
                $messageType = 'success';
                break;
                
            case 'delete_question':
                $question_id = $_POST['question_id'];
                $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
                $stmt->execute([$question_id]);
                
                $message = 'تم حذف السؤال بنجاح';
                $messageType = 'success';
                break;
                
            // ============ الفصول (للأدمن فقط) ============
            case 'add_class':
                if (!$is_admin) {
                    throw new Exception('ليس لديك صلاحية لهذا الإجراء');
                }
                
                $name = trim($_POST['name'] ?? '');
                $grade_level = $_POST['grade_level'] ?? null;
                $description = trim($_POST['description'] ?? '');
                
                if (empty($name)) {
                    throw new Exception('اسم الفصل مطلوب');
                }
                
                $stmt = $pdo->prepare("INSERT INTO classes (name, grade_level, description, is_active) VALUES (?, ?, ?, 1)");
                $stmt->execute([$name, $grade_level, $description]);
                
                $message = 'تم إضافة الفصل بنجاح';
                $messageType = 'success';
                break;
                
            case 'edit_class':
                if (!$is_admin) {
                    throw new Exception('ليس لديك صلاحية لهذا الإجراء');
                }
                
                $class_id = $_POST['class_id'];
                $name = trim($_POST['name'] ?? '');
                $grade_level = $_POST['grade_level'] ?? null;
                $description = trim($_POST['description'] ?? '');
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $stmt = $pdo->prepare("UPDATE classes SET name = ?, grade_level = ?, description = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$name, $grade_level, $description, $is_active, $class_id]);
                
                $message = 'تم تعديل الفصل بنجاح';
                $messageType = 'success';
                break;
                
            case 'delete_class':
                if (!$is_admin) {
                    throw new Exception('ليس لديك صلاحية لهذا الإجراء');
                }
                
                $class_id = $_POST['class_id'];
                $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
                $stmt->execute([$class_id]);
                
                $message = 'تم حذف الفصل بنجاح';
                $messageType = 'success';
                break;
        }
        
        // إعادة تحميل الصفحة لتحديث البيانات
        if ($messageType === 'success') {
            header('Location: admin.php?msg=' . urlencode($message) . '&type=success');
            exit;
        }
        
    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

// قراءة الرسائل من URL
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $messageType = $_GET['type'] ?? 'info';
}
?>
