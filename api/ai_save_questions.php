<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(['success' => false, 'error' => 'غير مصرح']);
    exit;
}

require_once '../config/Database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    // قراءة البيانات المرسلة
    $input = json_decode(file_get_contents('php://input'), true);
    
    $examId = $input['exam_id'] ?? '';
    $questions = $input['questions'] ?? [];
    
    if (empty($examId)) {
        throw new Exception('يرجى تحديد الاختبار');
    }
    
    if (empty($questions)) {
        throw new Exception('لا توجد أسئلة للحفظ');
    }
    
    // التحقق من وجود الاختبار
    $examStmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
    $examStmt->execute([$examId]);
    $exam = $examStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$exam) {
        throw new Exception('الاختبار غير موجود');
    }
    
    // جلب الأعمدة الموجودة في جدول questions
    $columnsStmt = $pdo->query("SHOW COLUMNS FROM questions");
    $existingColumns = [];
    while ($col = $columnsStmt->fetch(PDO::FETCH_ASSOC)) {
        $existingColumns[] = $col['Field'];
    }
    
    $savedCount = 0;
    
    foreach ($questions as $q) {
        // تحديد نوع السؤال
        $type = $q['type'] ?? 'multiple_choice';
        $questionText = $q['question'] ?? '';
        $correctAnswer = $q['correct_answer'] ?? '';
        $options = $q['options'] ?? [];
        
        // بناء بيانات السؤال
        $columns = ['question_text'];
        $values = [$questionText];
        $placeholders = ['?'];
        
        // إضافة exam_id إذا كان العمود موجوداً
        if (in_array('exam_id', $existingColumns)) {
            $columns[] = 'exam_id';
            $values[] = $examId;
            $placeholders[] = '?';
        }
        
        // إضافة subject_id من الاختبار إذا كان العمود موجوداً
        if (in_array('subject_id', $existingColumns) && isset($exam['subject_id'])) {
            $columns[] = 'subject_id';
            $values[] = $exam['subject_id'];
            $placeholders[] = '?';
        }
        
        // إضافة نوع السؤال
        if (in_array('question_type', $existingColumns)) {
            $columns[] = 'question_type';
            $values[] = $type;
            $placeholders[] = '?';
        }
        
        // إضافة الخيارات للأسئلة المتعددة
        if ($type === 'multiple_choice' && !empty($options)) {
            $optionColumns = ['option_a', 'option_b', 'option_c', 'option_d'];
            for ($i = 0; $i < min(4, count($options)); $i++) {
                if (in_array($optionColumns[$i], $existingColumns)) {
                    $columns[] = $optionColumns[$i];
                    $values[] = $options[$i];
                    $placeholders[] = '?';
                }
            }
            
            // إضافة عدد الخيارات
            if (in_array('num_options', $existingColumns)) {
                $columns[] = 'num_options';
                $values[] = count($options);
                $placeholders[] = '?';
            }
        }
        
        // إضافة الإجابة الصحيحة
        if (in_array('correct_answer', $existingColumns)) {
            // تحويل الإجابة للتنسيق المناسب
            if ($type === 'multiple_choice') {
                // تحويل "أ" إلى "A" إذا لزم الأمر
                $answerMap = ['أ' => 'A', 'ب' => 'B', 'ج' => 'C', 'د' => 'D'];
                $answer = $answerMap[$correctAnswer] ?? strtoupper($correctAnswer);
                $columns[] = 'correct_answer';
                $values[] = $answer;
                $placeholders[] = '?';
            } elseif ($type === 'true_false') {
                $answer = ($correctAnswer === 'صح' || $correctAnswer === 'true') ? 'A' : 'B';
                $columns[] = 'correct_answer';
                $values[] = $answer;
                $placeholders[] = '?';
                
                // إضافة خيارات صح/خطأ
                if (in_array('option_a', $existingColumns)) {
                    $columns[] = 'option_a';
                    $values[] = 'صح';
                    $placeholders[] = '?';
                }
                if (in_array('option_b', $existingColumns)) {
                    $columns[] = 'option_b';
                    $values[] = 'خطأ';
                    $placeholders[] = '?';
                }
                if (in_array('num_options', $existingColumns)) {
                    $columns[] = 'num_options';
                    $values[] = 2;
                    $placeholders[] = '?';
                }
            }
        }
        
        // إضافة الإجابة النصية للأسئلة النصية
        if (in_array('correct_answer_text', $existingColumns) && ($type === 'fill_blank' || $type === 'short_answer')) {
            $columns[] = 'correct_answer_text';
            $values[] = $correctAnswer;
            $placeholders[] = '?';
        }
        
        // إضافة النقاط
        if (in_array('points', $existingColumns)) {
            $columns[] = 'points';
            $values[] = 1;
            $placeholders[] = '?';
        }
        
        // إضافة علامة التصحيح اليدوي
        if (in_array('requires_manual_grading', $existingColumns)) {
            $requiresManual = in_array($type, ['short_answer', 'essay']) ? 1 : 0;
            $columns[] = 'requires_manual_grading';
            $values[] = $requiresManual;
            $placeholders[] = '?';
        }
        
        // بناء وتنفيذ الاستعلام
        $sql = "INSERT INTO questions (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        
        $savedCount++;
    }
    
    echo json_encode([
        'success' => true,
        'saved_count' => $savedCount,
        'message' => "تم حفظ {$savedCount} سؤال بنجاح"
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
