<?php
/**
 * واجهة API للنظام
 * تدعم أنواع الأسئلة المتعددة والتصحيح اليدوي
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/Database.php';

function response($success, $message = '', $data = null) {
    $response = [
        'success' => $success,
        'message' => $message
    ];
    
    // دمج البيانات مباشرة في الاستجابة
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $response[$key] = $value;
        }
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $action = $_GET['action'] ?? '';
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    switch ($action) {
        case 'start_session':
            startSession($pdo, $input);
            break;
            
        case 'submit_answer':
            submitAnswer($pdo, $input);
            break;
            
        case 'submit_all_answers':
            submitAllAnswers($pdo, $input);
            break;
            
        case 'end_session':
            endSession($pdo, $input);
            break;
            
        case 'get_results':
            getResults($pdo, $input);
            break;
            
        case 'grade_answer':
            gradeAnswer($pdo, $input);
            break;
            
        default:
            response(false, 'الإجراء غير معروف');
    }
    
} catch (Exception $e) {
    response(false, 'خطأ في الخادم: ' . $e->getMessage());
}

/**
 * بدء جلسة اختبار جديدة
 */
function startSession($pdo, $input) {
    $student_name = trim($input['student_name'] ?? '');
    $exam_id = intval($input['exam_id'] ?? 0);
    $class_id = intval($input['class_id'] ?? 0);
    
    // التحقق من الاسم الثلاثي
    $name_parts = preg_split('/\s+/', $student_name);
    if (count($name_parts) < 3) {
        response(false, 'يجب كتابة الاسم الثلاثي على الأقل');
    }
    
    if ($exam_id <= 0 || $class_id <= 0) {
        response(false, 'بيانات غير مكتملة');
    }
    
    // جلب معلومات الاختبار
    $stmt = $pdo->prepare("
        SELECT e.*, s.id as subject_id 
        FROM exams e 
        JOIN subjects s ON e.subject_id = s.id 
        WHERE e.id = ? AND e.is_active = 1
    ");
    $stmt->execute([$exam_id]);
    $exam = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$exam) {
        response(false, 'الاختبار غير موجود');
    }
    
    $num_questions = $exam['num_questions'];
    $total_score = $exam['total_score'] ?? 100;
    
    // جلب أسئلة عشوائية - أولاً محاولة من exam_id
    $stmt = $pdo->prepare("
        SELECT id, question_type, question_text, question_image, num_options,
               option_a, option_b, option_c, option_d, option_e, option_f,
               correct_answer, correct_answer_text, matching_pairs, fill_blank_text,
               available_words, points, requires_manual_grading
        FROM questions 
        WHERE exam_id = ? 
        ORDER BY RAND() 
        LIMIT ?
    ");
    $stmt->execute([$exam_id, $num_questions]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // إذا لم توجد أسئلة مرتبطة بالاختبار، جرب البحث بالمادة
    if (count($questions) === 0) {
        $stmt = $pdo->prepare("
            SELECT id, question_type, question_text, question_image, num_options,
                   option_a, option_b, option_c, option_d, option_e, option_f,
                   correct_answer, correct_answer_text, matching_pairs, fill_blank_text,
                   available_words, points, requires_manual_grading
            FROM questions 
            WHERE subject_id = ? 
            ORDER BY RAND() 
            LIMIT ?
        ");
        $stmt->execute([$exam['subject_id'], $num_questions]);
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    if (count($questions) === 0) {
        response(false, 'لا توجد أسئلة في هذا الاختبار. يرجى إضافة أسئلة من لوحة التحكم.');
    }
    
    // تجهيز الأسئلة للعرض (إضافة مصفوفة options كنصوص مباشرة)
    foreach ($questions as &$q) {
        $options = [];
        if (!empty($q['option_a'])) $options[] = $q['option_a'];
        if (!empty($q['option_b'])) $options[] = $q['option_b'];
        if (!empty($q['option_c'])) $options[] = $q['option_c'];
        if (!empty($q['option_d'])) $options[] = $q['option_d'];
        if (!empty($q['option_e'])) $options[] = $q['option_e'];
        if (!empty($q['option_f'])) $options[] = $q['option_f'];
        $q['options'] = $options;
        
        // تحديد النوع الافتراضي
        if (empty($q['question_type'])) {
            $q['question_type'] = 'multiple_choice';
        }
        
        // تحديد عدد الخيارات الافتراضي
        if (empty($q['num_options'])) {
            $q['num_options'] = count($options) > 0 ? count($options) : 4;
        }
        
        // معالجة أسئلة التوصيل - خلط العمود الثاني
        if ($q['question_type'] === 'matching' && !empty($q['matching_pairs'])) {
            $pairs = json_decode($q['matching_pairs'], true);
            if (is_array($pairs)) {
                // استخراج العمود الأيمن وخلطه
                $rightColumn = array_column($pairs, 'right');
                shuffle($rightColumn);
                $q['shuffled_right'] = $rightColumn;
            }
        }
        
        // معالجة أسئلة أكمل الفراغ - خلط الكلمات
        if ($q['question_type'] === 'fill_blank' && !empty($q['available_words'])) {
            $words = array_map('trim', explode(',', $q['available_words']));
            shuffle($words);
            $q['shuffled_words'] = $words;
        }
    }
    unset($q);
    
    // حساب درجة كل سؤال (توزيع تلقائي)
    $points_per_question = $total_score / count($questions);
    
    // إنشاء معرف الجلسة
    $session_id = 'sess_' . uniqid() . '_' . time();
    
    // التحقق من عدد المحاولات
    $allow_multiple = isset($exam['allow_multiple_attempts']) ? $exam['allow_multiple_attempts'] : 0;
    $max_attempts = isset($exam['max_attempts']) ? intval($exam['max_attempts']) : 1;
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as attempt_count FROM sessions 
        WHERE student_name = ? AND exam_id = ? AND is_completed = 1
    ");
    $stmt->execute([$student_name, $exam_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $current_attempts = intval($result['attempt_count']);
    
    // إذا لم يكن مسموح بتعدد المحاولات وأجاب مسبقاً
    if (!$allow_multiple && $current_attempts > 0) {
        response(false, 'لقد أجبت على هذا الاختبار مسبقاً');
    }
    
    // إذا وصل للحد الأقصى من المحاولات
    if ($allow_multiple && $current_attempts >= $max_attempts) {
        response(false, "لقد استنفدت جميع المحاولات المسموحة ({$max_attempts} محاولات)");
    }
    
    $attempt_number = $current_attempts + 1;
    
    // التحقق من وجود أسئلة تتطلب تصحيح يدوي
    $requires_grading = false;
    foreach ($questions as $q) {
        if (!empty($q['requires_manual_grading'])) {
            $requires_grading = true;
            break;
        }
    }
    
    // إنشاء الجلسة
    $stmt = $pdo->prepare("
        INSERT INTO sessions (session_id, student_name, exam_id, subject_id, class_id, num_questions, max_score, max_points, requires_grading, attempt_number) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $session_id, 
        $student_name, 
        $exam_id, 
        $exam['subject_id'], 
        $class_id, 
        count($questions),
        count($questions),
        $total_score,
        $requires_grading ? 1 : 0,
        $attempt_number
    ]);
    $session_db_id = $pdo->lastInsertId();
    
    // حفظ الأسئلة المختارة للجلسة وتحديث درجاتها
    $stmt = $pdo->prepare("INSERT INTO session_questions (session_id, question_id, points) VALUES (?, ?, ?)");
    foreach ($questions as &$q) {
        $q['points'] = $points_per_question;
        $stmt->execute([$session_db_id, $q['id'], $points_per_question]);
    }
    
    response(true, 'تم بدء الاختبار', [
        'session_id' => $session_id,
        'questions' => $questions,
        'total_questions' => count($questions),
        'total_score' => $total_score,
        'points_per_question' => $points_per_question,
        'attempt_number' => $attempt_number,
        'max_attempts' => $max_attempts,
        'allow_multiple_attempts' => $allow_multiple
    ]);
}

/**
 * تسجيل إجابة
 */
function submitAnswer($pdo, $input) {
    $session_id = $input['session_id'] ?? '';
    $question_id = intval($input['question_id'] ?? 0);
    $student_answer = $input['student_answer'] ?? null;
    $answer_text = $input['answer_text'] ?? null;
    $matching_answers = $input['matching_answers'] ?? null;
    $fill_blank_answers = $input['fill_blank_answers'] ?? null;
    
    // فك تشفير الإجابة الموحدة إذا كانت مرسلة كـ JSON من نظام exam.php
    if (is_string($student_answer) && strpos($student_answer, '{') === 0) {
        $decoded = json_decode($student_answer, true);
        if ($decoded) {
            $type = $decoded['type'] ?? '';
            // استخراج القيمة الأساسية
            if (isset($decoded['answer'])) {
                $raw_val = $decoded['answer'];
                if ($type == 'multiple_choice' || $type == 'true_false') {
                    $student_answer = $raw_val;
                } else {
                    if (empty($answer_text)) $answer_text = $raw_val;
                }
            }
            // معالجة أكمل الفراغ
            if (isset($decoded['answers']) && is_array($decoded['answers'])) {
                $simple_fill = [];
                foreach ($decoded['answers'] as $a) {
                    $simple_fill[] = $a['answer'] ?? '';
                }
                $fill_blank_answers = json_encode($simple_fill, JSON_UNESCAPED_UNICODE);
            }
            // معالجة التوصيل
            if (isset($decoded['pairs']) && is_array($decoded['pairs'])) {
                $matching_answers = json_encode($decoded['pairs'], JSON_UNESCAPED_UNICODE);
            }
        }
    }
    
    // جلب الجلسة
    $stmt = $pdo->prepare("SELECT id, exam_id FROM sessions WHERE session_id = ?");
    $stmt->execute([$session_id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$session) {
        response(false, 'الجلسة غير موجودة');
    }
    
    // جلب السؤال
    $stmt = $pdo->prepare("
        SELECT q.*, sq.points as assigned_points
        FROM questions q
        JOIN session_questions sq ON sq.question_id = q.id
        WHERE q.id = ? AND sq.session_id = ?
    ");
    $stmt->execute([$question_id, $session['id']]);
    $question = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$question) {
        response(false, 'السؤال غير موجود');
    }
    
    $is_correct = false;
    $points_earned = 0;
    $max_points = $question['assigned_points'];
    $is_graded = 1;
    
    // تحديد صحة الإجابة حسب نوع السؤال
    switch ($question['question_type']) {
        case 'multiple_choice':
        case 'true_false':
            // تنظيف وتوحيد الإجابات للمقارنة
            $student_clean = strtoupper(trim($student_answer ?? ''));
            $correct_clean = strtoupper(trim($question['correct_answer'] ?? ''));
            $is_correct = ($student_clean === $correct_clean);
            $points_earned = $is_correct ? $max_points : 0;
            
            // تسجيل للتشخيص
            error_log("Answer Check: Student='$student_clean', Correct='$correct_clean', IsCorrect=" . ($is_correct ? 'YES' : 'NO'));
            break;
            
        case 'fill_blank':
            // التحقق من إجابات أكمل الفراغ (متعددة الفراغات)
            if (!empty($fill_blank_answers)) {
                $student_answers = json_decode($fill_blank_answers, true);
                $correct_answers = [];
                
                // جلب الإجابات الصحيحة من الفقرات (من fill_blank_text أو correct_answer_text)
                $fill_data_json = !empty($question['fill_blank_text']) ? $question['fill_blank_text'] : ($question['correct_answer_text'] ?? '');
                if (!empty($fill_data_json)) {
                    $decoded_fill = json_decode($fill_data_json, true);
                    // التعامل مع كلا التنسيقين: مصفوفة مباشرة من الفقرات، أو كائن يحتوي على paragraphs
                    $paragraphs = isset($decoded_fill['paragraphs']) ? $decoded_fill['paragraphs'] : $decoded_fill;
                    if (is_array($paragraphs)) {
                        foreach ($paragraphs as $para) {
                            if (isset($para['answer'])) {
                                $correct_answers[] = mb_strtolower(trim((string)$para['answer']));
                            }
                        }
                    }
                }
                
                // حساب الإجابات الصحيحة
                $correct_count = 0;
                if (is_array($student_answers) && count($correct_answers) > 0) {
                    foreach ($student_answers as $i => $ans) {
                        if (isset($correct_answers[$i]) && mb_strtolower(trim($ans)) === $correct_answers[$i]) {
                            $correct_count++;
                        }
                    }
                    $points_earned = ($correct_count / count($correct_answers)) * $max_points;
                    $is_correct = ($correct_count === count($correct_answers));
                }
                
                $answer_text = json_encode($student_answers, JSON_UNESCAPED_UNICODE);
            } else {
                // فراغ واحد فقط
                $correct_answers = array_map('trim', explode(',', $question['correct_answer_text'] ?? ''));
                $student_text = trim($answer_text ?? '');
                
                foreach ($correct_answers as $correct) {
                    if (mb_strtolower($student_text) === mb_strtolower($correct)) {
                        $is_correct = true;
                        break;
                    }
                }
                $points_earned = $is_correct ? $max_points : 0;
            }
            break;
            
        case 'matching':
            $pairs = json_decode($question['matching_pairs'] ?? '[]', true);
            $student_matches = json_decode($matching_answers ?? '[]', true);
            
            $correct_count = 0;
            foreach ($pairs as $i => $pair) {
                $correct_right = $pair['right'] ?? $pair['match'] ?? '';
                $correct_left = $pair['left'] ?? $pair['item'] ?? '';
                
                $match_found = false;
                // 1. محاولة المطابقة بالفهرس (التنسيق القديم المختصر)
                if (isset($student_matches[$i]) && !is_array($student_matches[$i]) && $student_matches[$i] === $correct_right) {
                    $match_found = true;
                } 
                // 2. محاولة المطابقة بالنص (التنسيق الكائن الكامل)
                else {
                    if (is_array($student_matches)) {
                        foreach ($student_matches as $sm) {
                            if (is_array($sm) && ($sm['left'] ?? '') === $correct_left && ($sm['right'] ?? '') === $correct_right) {
                                $match_found = true;
                                break;
                            }
                        }
                    }
                }
                
                if ($match_found) $correct_count++;
            }
            
            // درجة جزئية للمطابقة
            if (count($pairs) > 0) {
                $points_earned = ($correct_count / count($pairs)) * $max_points;
                $is_correct = ($correct_count === count($pairs));
            }
            break;
            
        case 'short_answer':
        case 'essay':
            // تحتاج تصحيح يدوي
            $is_graded = 0;
            $points_earned = 0;
            break;
    }
    
    // حفظ الإجابة
    $stmt = $pdo->prepare("
        INSERT INTO answers (session_id, question_id, student_answer, answer_text, matching_answers, 
                            correct_answer, is_correct, score, points_earned, max_points, is_graded)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            student_answer = VALUES(student_answer),
            answer_text = VALUES(answer_text),
            matching_answers = VALUES(matching_answers),
            is_correct = VALUES(is_correct),
            score = VALUES(score),
            points_earned = VALUES(points_earned),
            is_graded = VALUES(is_graded)
    ");
    $stmt->execute([
        $session['id'],
        $question_id,
        $student_answer,
        $answer_text,
        $matching_answers,
        $question['correct_answer'] ?? $question['correct_answer_text'],
        $is_correct ? 1 : 0,
        $is_correct ? 1 : 0,
        $points_earned,
        $max_points,
        $is_graded
    ]);
    
    response(true, 'تم حفظ الإجابة', [
        'is_correct' => $is_correct,
        'points_earned' => $points_earned,
        'max_points' => $max_points,
        'is_graded' => $is_graded
    ]);
}

/**
 * تسجيل الإجابات دفعة واحدة
 */
function submitAllAnswers($pdo, $input) {
    $session_id = $input['session_id'] ?? '';
    $answers_list = $input['answers'] ?? []; // مصفوفة تحتوي على {question_id, student_answer}

    if (empty($session_id) || !is_array($answers_list)) {
        response(false, 'بيانات غير مكتملة أو غير صالحة');
    }

    // جلب الجلسة للتأكد من وجودها
    $stmt = $pdo->prepare("SELECT id FROM sessions WHERE session_id = ?");
    $stmt->execute([$session_id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session) {
        response(false, 'الجلسة غير موجودة');
    }

    try {
        $pdo->beginTransaction();

        foreach ($answers_list as $ans_item) {
            $question_id = intval($ans_item['question_id'] ?? 0);
            $student_answer = $ans_item['student_answer'] ?? null;
            
            // في حالة الإرسال الدفعي، نفترض أن البيانات تأتي بتنسيق JSON الموحد
            $answer_text = null;
            $matching_answers = null;
            $fill_blank_answers = null;
            
            if (is_string($student_answer) && strpos($student_answer, '{') === 0) {
                $decoded = json_decode($student_answer, true);
                if ($decoded) {
                    $type = $decoded['type'] ?? '';
                    if (isset($decoded['answer'])) {
                        $raw_val = $decoded['answer'];
                        if ($type == 'multiple_choice' || $type == 'true_false') {
                            $student_answer = $raw_val;
                        } else {
                            $answer_text = $raw_val;
                        }
                    }
                    if (isset($decoded['answers']) && is_array($decoded['answers'])) {
                        $simple_fill = [];
                        foreach ($decoded['answers'] as $a) {
                            $simple_fill[] = $a['answer'] ?? '';
                        }
                        $fill_blank_answers = json_encode($simple_fill, JSON_UNESCAPED_UNICODE);
                    }
                    if (isset($decoded['pairs']) && is_array($decoded['pairs'])) {
                        $matching_answers = json_encode($decoded['pairs'], JSON_UNESCAPED_UNICODE);
                    }
                }
            }

            // جلب بيانات السؤال لحساب الدرجة
            $stmt_q = $pdo->prepare("
                SELECT q.*, sq.points as assigned_points
                FROM questions q
                JOIN session_questions sq ON sq.question_id = q.id
                WHERE q.id = ? AND sq.session_id = ?
            ");
            $stmt_q->execute([$question_id, $session['id']]);
            $question = $stmt_q->fetch(PDO::FETCH_ASSOC);

            if (!$question) continue;

            $is_correct = false;
            $points_earned = 0;
            $max_points = $question['assigned_points'];
            $is_graded = 1;

            // معالجة نفس منطق التصحيح
            switch ($question['question_type']) {
                case 'multiple_choice':
                case 'true_false':
                    $student_clean = strtoupper(trim((string)$student_answer));
                    $correct_clean = strtoupper(trim((string)$question['correct_answer']));
                    $is_correct = ($student_clean === $correct_clean);
                    $points_earned = $is_correct ? $max_points : 0;
                    break;
                case 'fill_blank':
                    if (!empty($fill_blank_answers)) {
                        $student_answers = json_decode($fill_blank_answers, true);
                        $correct_answers = [];
                        $fill_data_json = !empty($question['fill_blank_text']) ? $question['fill_blank_text'] : ($question['correct_answer_text'] ?? '');
                        if (!empty($fill_data_json)) {
                            $decoded_fill = json_decode($fill_data_json, true);
                            $paragraphs = isset($decoded_fill['paragraphs']) ? $decoded_fill['paragraphs'] : $decoded_fill;
                            if (is_array($paragraphs)) {
                                foreach ($paragraphs as $para) {
                                    if (isset($para['answer'])) $correct_answers[] = mb_strtolower(trim((string)$para['answer']));
                                }
                            }
                        }
                        $correct_count = 0;
                        if (is_array($student_answers) && count($correct_answers) > 0) {
                            foreach ($student_answers as $i => $ans) {
                                if (isset($correct_answers[$i]) && mb_strtolower(trim($ans)) === $correct_answers[$i]) $correct_count++;
                            }
                            $points_earned = ($correct_count / count($correct_answers)) * $max_points;
                            $is_correct = ($correct_count === count($correct_answers));
                        }
                    } else {
                        $correct_answers = array_map('trim', explode(',', $question['correct_answer_text'] ?? ''));
                        foreach ($correct_answers as $correct) {
                            if (mb_strtolower(trim((string)$answer_text)) === mb_strtolower($correct)) { $is_correct = true; break; }
                        }
                        $points_earned = $is_correct ? $max_points : 0;
                    }
                    break;
                case 'matching':
                    $pairs = json_decode($question['matching_pairs'] ?? '[]', true);
                    $student_matches = json_decode($matching_answers ?? '[]', true);
                    $correct_count = 0;
                    foreach ($pairs as $i => $pair) {
                        $correct_right = $pair['right'] ?? $pair['match'] ?? '';
                        $correct_left = $pair['left'] ?? $pair['item'] ?? '';
                        $match_found = false;
                        if (is_array($student_matches)) {
                            foreach ($student_matches as $sm) {
                                if (is_array($sm) && ($sm['left'] ?? '') === $correct_left && ($sm['right'] ?? '') === $correct_right) { $match_found = true; break; }
                            }
                        }
                        if ($match_found) $correct_count++;
                    }
                    if (count($pairs) > 0) {
                        $points_earned = ($correct_count / count($pairs)) * $max_points;
                        $is_correct = ($correct_count === count($pairs));
                    }
                    break;
                case 'short_answer':
                case 'essay':
                    $is_graded = 0;
                    break;
            }

            // حفظ التعديل
            $stmt_save = $pdo->prepare("
                INSERT INTO answers (session_id, question_id, student_answer, answer_text, matching_answers, 
                                    correct_answer, is_correct, score, points_earned, max_points, is_graded)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    student_answer = VALUES(student_answer),
                    answer_text = VALUES(answer_text),
                    matching_answers = VALUES(matching_answers),
                    is_correct = VALUES(is_correct),
                    score = VALUES(score),
                    points_earned = VALUES(points_earned),
                    is_graded = VALUES(is_graded)
            ");
            $stmt_save->execute([
                $session['id'], $question_id, $student_answer, $answer_text, $matching_answers,
                $question['correct_answer'] ?? $question['correct_answer_text'],
                $is_correct ? 1 : 0, $is_correct ? 1 : 0, $points_earned, $max_points, $is_graded
            ]);
        }

        $pdo->commit();
        response(true, 'تم حفظ جميع الإجابات بنجاح');
    } catch (Exception $e) {
        $pdo->rollBack();
        response(false, 'حدث خطأ أثناء حفظ الإجابات: ' . $e->getMessage());
    }
}

/**
 * إنهاء الجلسة
 */
function endSession($pdo, $input) {
    $session_id = $input['session_id'] ?? '';
    
    // جلب الجلسة مع إعدادات الاختبار
    $stmt = $pdo->prepare("
        SELECT s.*, e.show_result_to_student, e.show_correct_answers, e.allow_multiple_attempts, e.max_attempts
        FROM sessions s
        LEFT JOIN exams e ON s.exam_id = e.id
        WHERE s.session_id = ?
    ");
    $stmt->execute([$session_id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$session) {
        response(false, 'الجلسة غير موجودة');
    }
    
    // حساب المجموع
    $stmt = $pdo->prepare("
        SELECT 
            SUM(points_earned) as total_points,
            SUM(max_points) as max_points,
            SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct_count,
            COUNT(*) as total_count,
            SUM(CASE WHEN is_graded = 0 THEN 1 ELSE 0 END) as ungraded_count
        FROM answers 
        WHERE session_id = ?
    ");
    $stmt->execute([$session['id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $total_points = floatval($result['total_points'] ?? 0);
    $max_points = floatval($result['max_points'] ?? 0);
    $percentage = $max_points > 0 ? ($total_points / $max_points) * 100 : 0;
    $is_fully_graded = ($result['ungraded_count'] == 0) ? 1 : 0;
    
    // تحديث الجلسة
    $stmt = $pdo->prepare("
        UPDATE sessions 
        SET is_completed = 1,
            end_time = NOW(),
            total_score = ?,
            total_points = ?,
            max_points = ?,
            percentage = ?,
            is_fully_graded = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $result['correct_count'],
        $total_points,
        $max_points,
        $percentage,
        $is_fully_graded,
        $session['id']
    ]);
    
    $responseData = [
        'total_score' => $total_points,
        'max_score' => $max_points,
        'total_points' => $total_points,
        'max_points' => $max_points,
        'percentage' => round($percentage, 2),
        'correct_count' => $result['correct_count'],
        'total_count' => $result['total_count'],
        'is_fully_graded' => $is_fully_graded,
        'attempt_number' => $session['attempt_number'] ?? 1,
        'max_attempts' => $session['max_attempts'] ?? 1
    ];
    
    // إضافة تفاصيل الإجابات إذا كان مسموحاً بعرض الإجابات الصحيحة
    if (!empty($session['show_correct_answers'])) {
        $stmt = $pdo->prepare("
            SELECT a.student_answer, a.is_correct, a.correct_answer, q.question_text
            FROM answers a
            LEFT JOIN questions q ON a.question_id = q.id
            WHERE a.session_id = ?
            ORDER BY a.id
        ");
        $stmt->execute([$session['id']]);
        $responseData['answers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    response(true, 'تم إنهاء الاختبار', $responseData);
}

/**
 * تصحيح إجابة يدوياً
 */
function gradeAnswer($pdo, $input) {
    session_start();
    
    if (!isset($_SESSION['teacher_id'])) {
        response(false, 'يجب تسجيل الدخول');
    }
    
    $answer_id = intval($input['answer_id'] ?? 0);
    $points_earned = floatval($input['points_earned'] ?? 0);
    $comment = trim($input['comment'] ?? '');
    
    // جلب الإجابة
    $stmt = $pdo->prepare("SELECT * FROM answers WHERE id = ?");
    $stmt->execute([$answer_id]);
    $answer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$answer) {
        response(false, 'الإجابة غير موجودة');
    }
    
    // التأكد من عدم تجاوز الدرجة القصوى
    if ($points_earned > $answer['max_points']) {
        $points_earned = $answer['max_points'];
    }
    
    $is_correct = ($points_earned >= $answer['max_points'] * 0.5) ? 1 : 0;
    
    // تحديث الإجابة
    $stmt = $pdo->prepare("
        UPDATE answers 
        SET points_earned = ?,
            is_correct = ?,
            is_graded = 1,
            graded_by = ?,
            graded_at = NOW(),
            teacher_comment = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $points_earned,
        $is_correct,
        $_SESSION['teacher_id'],
        $comment,
        $answer_id
    ]);
    
    // إعادة حساب مجموع الجلسة
    $stmt = $pdo->prepare("
        SELECT 
            SUM(points_earned) as total_points,
            SUM(max_points) as max_points,
            SUM(CASE WHEN is_graded = 0 THEN 1 ELSE 0 END) as ungraded_count
        FROM answers 
        WHERE session_id = ?
    ");
    $stmt->execute([$answer['session_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $total_points = floatval($result['total_points'] ?? 0);
    $max_points = floatval($result['max_points'] ?? 0);
    $percentage = $max_points > 0 ? ($total_points / $max_points) * 100 : 0;
    $is_fully_graded = ($result['ungraded_count'] == 0) ? 1 : 0;
    
    // تحديث الجلسة
    $stmt = $pdo->prepare("
        UPDATE sessions 
        SET total_points = ?,
            percentage = ?,
            is_fully_graded = ?
        WHERE id = ?
    ");
    $stmt->execute([$total_points, $percentage, $is_fully_graded, $answer['session_id']]);
    
    response(true, 'تم تصحيح الإجابة', [
        'points_earned' => $points_earned,
        'total_points' => $total_points,
        'percentage' => round($percentage, 2),
        'is_fully_graded' => $is_fully_graded
    ]);
}

/**
 * جلب النتائج
 */
function getResults($pdo, $input) {
    $session_id = $input['session_id'] ?? $_GET['session_id'] ?? '';
    
    if (empty($session_id)) {
        response(false, 'معرف الجلسة مطلوب');
    }
    
    // جلب بيانات الجلسة
    $stmt = $pdo->prepare("
        SELECT s.*, 
               sub.name as subject_name,
               e.name as exam_name,
               c.name as class_name
        FROM sessions s
        LEFT JOIN subjects sub ON s.subject_id = sub.id
        LEFT JOIN exams e ON s.exam_id = e.id
        LEFT JOIN classes c ON s.class_id = c.id
        WHERE s.session_id = ?
    ");
    $stmt->execute([$session_id]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$session) {
        response(false, 'الجلسة غير موجودة');
    }
    
    // جلب الإجابات مع تفاصيل الأسئلة
    $stmt = $pdo->prepare("
        SELECT a.id, a.question_id, a.student_answer, a.answer_text, a.matching_answers,
               a.correct_answer, a.is_correct, a.score, a.points_earned, a.max_points,
               a.is_graded, a.teacher_comment,
               q.question_text, q.question_image, q.question_type,
               q.option_a, q.option_b, q.option_c, q.option_d, q.option_e, q.option_f,
               q.matching_pairs, q.correct_answer_text, q.fill_blank_text, q.available_words
        FROM answers a
        LEFT JOIN questions q ON a.question_id = q.id
        WHERE a.session_id = ?
        ORDER BY a.id
    ");
    $stmt->execute([$session['id']]);
    $answers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // إذا لم توجد إجابات في جدول answers، جرب من session_questions
    if (count($answers) === 0) {
        $stmt = $pdo->prepare("
            SELECT sq.question_id, sq.points as max_points,
                   q.question_text, q.question_image, q.question_type,
                   q.option_a, q.option_b, q.option_c, q.option_d, q.option_e, q.option_f,
                   q.correct_answer, q.matching_pairs, q.correct_answer_text
            FROM session_questions sq
            LEFT JOIN questions q ON sq.question_id = q.id
            WHERE sq.session_id = ?
            ORDER BY sq.id
        ");
        $stmt->execute([$session['id']]);
        $answers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // إضافة قيم افتراضية
        foreach ($answers as &$ans) {
            $ans['student_answer'] = $ans['student_answer'] ?? '';
            $ans['is_correct'] = $ans['is_correct'] ?? 0;
            $ans['points_earned'] = $ans['points_earned'] ?? 0;
            $ans['is_graded'] = $ans['is_graded'] ?? 1;
        }
    }
    
    response(true, 'تم جلب النتائج', [
        'data' => [
            'session' => $session,
            'answers' => $answers
        ]
    ]);
}
?>
