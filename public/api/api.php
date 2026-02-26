<?php
/**
 * واجهة REST API
 * Smart Quiz System API
 * 
 * نظام الاختبارات الذكي - كل طالب يحصل على أسئلة عشوائية مختلفة
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config/Database.php';

class API {
    private $db;
    private $pdo;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->pdo = $this->db->getConnection();
    }
    
    /**
     * معالجة الطلبات
     */
    public function handleRequest() {
        $action = $_GET['action'] ?? '';
        $method = $_SERVER['REQUEST_METHOD'];
        
        try {
            switch ($action) {
                // جلب البيانات الأساسية
                case 'get_subjects':
                    return $this->getSubjects();
                case 'get_classes':
                    return $this->getClasses();
                case 'get_questions':
                    return $this->getQuestions();
                case 'get_settings':
                    return $this->getSettings();
                    
                // إدارة الجلسات
                case 'start_session':
                    return $this->startSession();
                case 'submit_answer':
                    return $this->submitAnswer();
                case 'end_session':
                    return $this->endSession();
                case 'get_results':
                    return $this->getResults();
                case 'check_student':
                    return $this->checkStudent();
                    
                // إدارة المواد
                case 'add_subject':
                    return $this->addSubject();
                case 'delete_subject':
                    return $this->deleteSubject();
                    
                // إدارة الفصول
                case 'add_class':
                    return $this->addClass();
                case 'delete_class':
                    return $this->deleteClass();
                    
                // إدارة الأسئلة
                case 'add_question':
                    return $this->addQuestion();
                case 'update_question':
                    return $this->updateQuestion();
                case 'delete_question':
                    return $this->deleteQuestion();
                    
                // الإعدادات
                case 'save_settings':
                    return $this->saveSettings();
                    
                // الإحصائيات
                case 'get_statistics':
                    return $this->getStatistics();
                case 'get_sessions':
                    return $this->getSessions();
                    
                default:
                    return $this->error('الإجراء غير معروف', 400);
            }
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
    
    /**
     * جلب المواد
     */
    private function getSubjects() {
        $stmt = $this->pdo->query("SELECT * FROM subjects ORDER BY name");
        $subjects = $stmt->fetchAll();
        return $this->success($subjects);
    }
    
    /**
     * جلب الفصول
     */
    private function getClasses() {
        $stmt = $this->pdo->query("SELECT * FROM classes ORDER BY grade_level, name");
        $classes = $stmt->fetchAll();
        return $this->success($classes);
    }
    
    /**
     * جلب الأسئلة
     */
    private function getQuestions() {
        $subjectId = $_GET['subject_id'] ?? null;
        
        if ($subjectId) {
            $stmt = $this->pdo->prepare("SELECT * FROM questions WHERE subject_id = ? ORDER BY id DESC");
            $stmt->execute([$subjectId]);
        } else {
            $stmt = $this->pdo->query("SELECT * FROM questions ORDER BY id DESC");
        }
        
        $questions = $stmt->fetchAll();
        return $this->success($questions);
    }
    
    /**
     * جلب الإعدادات
     */
    private function getSettings() {
        $stmt = $this->pdo->query("SELECT * FROM exam_settings WHERE id = 1");
        $settings = $stmt->fetch();
        
        if (!$settings) {
            // إنشاء إعدادات افتراضية
            $this->pdo->exec("INSERT INTO exam_settings (id, num_questions, time_limit, pass_percentage, shuffle_questions, allow_retake) VALUES (1, 5, 15, 60, 1, 0)");
            $settings = [
                'id' => 1,
                'num_questions' => 5,
                'time_limit' => 15,
                'pass_percentage' => 60,
                'shuffle_questions' => 1,
                'allow_retake' => 0
            ];
        }
        
        return $this->success($settings);
    }
    
    /**
     * حفظ الإعدادات
     */
    private function saveSettings() {
        $data = $this->getJsonInput();
        
        $numQuestions = $data['num_questions'] ?? 5;
        $timeLimit = $data['time_limit'] ?? 15;
        $passPercentage = $data['pass_percentage'] ?? 60;
        $shuffleQuestions = $data['shuffle_questions'] ?? 1;
        $allowRetake = $data['allow_retake'] ?? 0;
        
        $stmt = $this->pdo->prepare("
            INSERT INTO exam_settings (id, num_questions, time_limit, pass_percentage, shuffle_questions, allow_retake)
            VALUES (1, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                num_questions = VALUES(num_questions),
                time_limit = VALUES(time_limit),
                pass_percentage = VALUES(pass_percentage),
                shuffle_questions = VALUES(shuffle_questions),
                allow_retake = VALUES(allow_retake)
        ");
        $stmt->execute([$numQuestions, $timeLimit, $passPercentage, $shuffleQuestions, $allowRetake]);
        
        return $this->success(null, 'تم حفظ الإعدادات بنجاح');
    }
    
    /**
     * التحقق من الطالب - هل أجاب سابقاً؟
     */
    private function checkStudent() {
        $data = $this->getJsonInput();
        
        $studentName = trim($data['student_name'] ?? '');
        $subjectId = $data['subject_id'] ?? 0;
        $classId = $data['class_id'] ?? 0;
        
        if (empty($studentName) || !$subjectId || !$classId) {
            return $this->error('جميع الحقول مطلوبة');
        }
        
        // جلب الإعدادات
        $stmt = $this->pdo->query("SELECT allow_retake FROM exam_settings WHERE id = 1");
        $settings = $stmt->fetch();
        $allowRetake = $settings['allow_retake'] ?? 0;
        
        // التحقق من وجود جلسة سابقة مكتملة
        $stmt = $this->pdo->prepare("
            SELECT id, total_score, max_score, percentage 
            FROM sessions 
            WHERE student_name = ? AND subject_id = ? AND class_id = ? AND is_completed = 1
            ORDER BY end_time DESC
            LIMIT 1
        ");
        $stmt->execute([$studentName, $subjectId, $classId]);
        $existingSession = $stmt->fetch();
        
        if ($existingSession && !$allowRetake) {
            return $this->success([
                'can_take_exam' => false,
                'already_completed' => true,
                'previous_result' => $existingSession,
                'message' => 'لقد أجبت على هذا الاختبار مسبقاً. لا يمكنك الإجابة مرة أخرى.'
            ]);
        }
        
        return $this->success([
            'can_take_exam' => true,
            'already_completed' => false
        ]);
    }
    
    /**
     * بدء جلسة اختبار جديدة
     * كل طالب يحصل على أسئلة عشوائية مختلفة
     */
    private function startSession() {
        $data = $this->getJsonInput();
        
        $studentName = trim($data['student_name'] ?? '');
        $subjectId = $data['subject_id'] ?? 0;
        $classId = $data['class_id'] ?? 0;
        
        if (empty($studentName) || !$subjectId || !$classId) {
            return $this->error('جميع الحقول مطلوبة');
        }
        
        // جلب الإعدادات
        $stmt = $this->pdo->query("SELECT * FROM exam_settings WHERE id = 1");
        $settings = $stmt->fetch();
        $numQuestions = $settings['num_questions'] ?? 5;
        $allowRetake = $settings['allow_retake'] ?? 0;
        
        // التحقق من وجود جلسة سابقة مكتملة
        $stmt = $this->pdo->prepare("
            SELECT id, total_score, max_score, percentage 
            FROM sessions 
            WHERE student_name = ? AND subject_id = ? AND class_id = ? AND is_completed = 1
            ORDER BY end_time DESC
            LIMIT 1
        ");
        $stmt->execute([$studentName, $subjectId, $classId]);
        $existingSession = $stmt->fetch();
        
        if ($existingSession && !$allowRetake) {
            return $this->error('لقد أجبت على هذا الاختبار مسبقاً. لا يمكنك الإجابة مرة أخرى.');
        }
        
        // التحقق من وجود جلسة غير مكتملة وإلغائها
        $stmt = $this->pdo->prepare("
            DELETE FROM sessions 
            WHERE student_name = ? AND subject_id = ? AND class_id = ? AND is_completed = 0
        ");
        $stmt->execute([$studentName, $subjectId, $classId]);
        
        // إنشاء معرف الجلسة
        $sessionId = 'sess_' . bin2hex(random_bytes(8)) . '_' . time();
        
        // جلب أسئلة عشوائية للطالب
        // كل طالب يحصل على أسئلة مختلفة عشوائياً
        $stmt = $this->pdo->prepare("
            SELECT id, question_text, question_type, option_a, option_b, option_c, option_d, 
                   difficulty, points
            FROM questions 
            WHERE subject_id = ? 
            ORDER BY RAND() 
            LIMIT ?
        ");
        $stmt->execute([$subjectId, $numQuestions]);
        $questions = $stmt->fetchAll();
        
        if (count($questions) === 0) {
            return $this->error('لا توجد أسئلة متاحة لهذه المادة');
        }
        
        // حساب الدرجة القصوى
        $maxScore = array_sum(array_column($questions, 'points'));
        
        // إنشاء الجلسة
        $stmt = $this->pdo->prepare("
            INSERT INTO sessions (session_id, student_name, subject_id, class_id, num_questions, max_score, start_time)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$sessionId, $studentName, $subjectId, $classId, count($questions), $maxScore]);
        
        $sessionDbId = $this->pdo->lastInsertId();
        
        // حفظ الأسئلة المختارة للجلسة (لضمان الاتساق)
        $stmt = $this->pdo->prepare("
            INSERT INTO session_questions (session_id, question_id, question_order)
            VALUES (?, ?, ?)
        ");
        
        foreach ($questions as $index => $question) {
            $stmt->execute([$sessionDbId, $question['id'], $index + 1]);
        }
        
        // تحضير الأسئلة للإرسال (بدون الإجابات الصحيحة)
        $questionsForClient = array_map(function($q) {
            return [
                'id' => $q['id'],
                'question_text' => $q['question_text'],
                'question_type' => $q['question_type'],
                'option_a' => $q['option_a'],
                'option_b' => $q['option_b'],
                'option_c' => $q['option_c'],
                'option_d' => $q['option_d'],
                'difficulty' => $q['difficulty'],
                'points' => $q['points']
            ];
        }, $questions);
        
        return $this->success([
            'session_id' => $sessionId,
            'session_db_id' => $sessionDbId,
            'questions' => $questionsForClient,
            'total_questions' => count($questions),
            'max_score' => $maxScore,
            'time_limit' => $settings['time_limit'] ?? null
        ], 'تم بدء الجلسة بنجاح - أسئلتك فريدة!');
    }
    
    /**
     * تسجيل إجابة
     */
    private function submitAnswer() {
        $data = $this->getJsonInput();
        
        $sessionId = $data['session_id'] ?? '';
        $questionId = $data['question_id'] ?? 0;
        $studentAnswer = $data['student_answer'] ?? '';
        
        if (empty($sessionId) || !$questionId) {
            return $this->error('بيانات غير صحيحة');
        }
        
        // جلب الجلسة
        $stmt = $this->pdo->prepare("SELECT id, is_completed FROM sessions WHERE session_id = ?");
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch();
        
        if (!$session) {
            return $this->error('الجلسة غير موجودة');
        }
        
        if ($session['is_completed']) {
            return $this->error('هذه الجلسة منتهية مسبقاً');
        }
        
        // جلب السؤال والإجابة الصحيحة
        $stmt = $this->pdo->prepare("SELECT correct_answer, points FROM questions WHERE id = ?");
        $stmt->execute([$questionId]);
        $question = $stmt->fetch();
        
        if (!$question) {
            return $this->error('السؤال غير موجود');
        }
        
        $isCorrect = strtoupper($studentAnswer) === strtoupper($question['correct_answer']);
        $score = $isCorrect ? $question['points'] : 0;
        
        // حفظ الإجابة
        $stmt = $this->pdo->prepare("
            INSERT INTO answers (session_id, question_id, student_answer, correct_answer, is_correct, score, answered_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE 
                student_answer = VALUES(student_answer),
                is_correct = VALUES(is_correct),
                score = VALUES(score),
                answered_at = NOW()
        ");
        $stmt->execute([
            $session['id'],
            $questionId,
            $studentAnswer,
            $question['correct_answer'],
            $isCorrect ? 1 : 0,
            $score
        ]);
        
        return $this->success([
            'is_correct' => $isCorrect,
            'score' => $score,
            'correct_answer' => $question['correct_answer']
        ], $isCorrect ? 'إجابة صحيحة!' : 'إجابة خاطئة');
    }
    
    /**
     * إنهاء الجلسة
     */
    private function endSession() {
        $data = $this->getJsonInput();
        $sessionId = $data['session_id'] ?? '';
        
        if (empty($sessionId)) {
            return $this->error('معرف الجلسة مطلوب');
        }
        
        // جلب الجلسة
        $stmt = $this->pdo->prepare("SELECT id, max_score, is_completed FROM sessions WHERE session_id = ?");
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch();
        
        if (!$session) {
            return $this->error('الجلسة غير موجودة');
        }
        
        if ($session['is_completed']) {
            return $this->error('هذه الجلسة منتهية مسبقاً');
        }
        
        // حساب الدرجة الإجمالية
        $stmt = $this->pdo->prepare("SELECT SUM(score) as total_score, COUNT(*) as answered FROM answers WHERE session_id = ?");
        $stmt->execute([$session['id']]);
        $result = $stmt->fetch();
        
        $totalScore = $result['total_score'] ?? 0;
        $percentage = $session['max_score'] > 0 ? round(($totalScore / $session['max_score']) * 100, 2) : 0;
        
        // تحديث الجلسة
        $stmt = $this->pdo->prepare("
            UPDATE sessions 
            SET total_score = ?, percentage = ?, is_completed = 1, end_time = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$totalScore, $percentage, $session['id']]);
        
        // تحديد التقدير
        $grade = $this->calculateGrade($percentage);
        
        // جلب الإعدادات للحد الأدنى للنجاح
        $stmt = $this->pdo->query("SELECT pass_percentage FROM exam_settings WHERE id = 1");
        $settings = $stmt->fetch();
        $passPercentage = $settings['pass_percentage'] ?? 60;
        
        return $this->success([
            'total_score' => $totalScore,
            'max_score' => $session['max_score'],
            'percentage' => $percentage,
            'grade' => $grade,
            'passed' => $percentage >= $passPercentage
        ], 'تم إنهاء الجلسة بنجاح');
    }
    
    /**
     * جلب النتائج
     */
    private function getResults() {
        $sessionId = $_GET['session_id'] ?? '';
        
        if ($sessionId) {
            // جلب نتيجة جلسة محددة
            $stmt = $this->pdo->prepare("
                SELECT s.*, sub.name as subject_name, c.name as class_name
                FROM sessions s
                LEFT JOIN subjects sub ON s.subject_id = sub.id
                LEFT JOIN classes c ON s.class_id = c.id
                WHERE s.session_id = ?
            ");
            $stmt->execute([$sessionId]);
            $session = $stmt->fetch();
            
            if (!$session) {
                return $this->error('الجلسة غير موجودة');
            }
            
            // جلب الإجابات
            $stmt = $this->pdo->prepare("
                SELECT a.*, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d
                FROM answers a
                LEFT JOIN questions q ON a.question_id = q.id
                WHERE a.session_id = ?
                ORDER BY a.id
            ");
            $stmt->execute([$session['id']]);
            $answers = $stmt->fetchAll();
            
            return $this->success([
                'session' => $session,
                'answers' => $answers
            ]);
        } else {
            // جلب جميع الجلسات
            $stmt = $this->pdo->query("
                SELECT s.*, sub.name as subject_name, c.name as class_name
                FROM sessions s
                LEFT JOIN subjects sub ON s.subject_id = sub.id
                LEFT JOIN classes c ON s.class_id = c.id
                WHERE s.is_completed = 1
                ORDER BY s.end_time DESC
                LIMIT 100
            ");
            $sessions = $stmt->fetchAll();
            
            return $this->success($sessions);
        }
    }
    
    /**
     * إضافة مادة
     */
    private function addSubject() {
        $data = $this->getJsonInput();
        
        $name = $data['name'] ?? '';
        $code = $data['code'] ?? '';
        $description = $data['description'] ?? '';
        
        if (empty($name)) {
            return $this->error('اسم المادة مطلوب');
        }
        
        $stmt = $this->pdo->prepare("INSERT INTO subjects (name, code, description) VALUES (?, ?, ?)");
        $stmt->execute([$name, $code, $description]);
        
        return $this->success(['id' => $this->pdo->lastInsertId()], 'تم إضافة المادة بنجاح');
    }
    
    /**
     * حذف مادة
     */
    private function deleteSubject() {
        $data = $this->getJsonInput();
        $id = $data['id'] ?? 0;
        
        if (!$id) {
            return $this->error('معرف المادة مطلوب');
        }
        
        $stmt = $this->pdo->prepare("DELETE FROM subjects WHERE id = ?");
        $stmt->execute([$id]);
        
        return $this->success(null, 'تم حذف المادة بنجاح');
    }
    
    /**
     * إضافة فصل
     */
    private function addClass() {
        $data = $this->getJsonInput();
        
        $name = $data['name'] ?? '';
        $gradeLevel = $data['grade_level'] ?? 1;
        
        if (empty($name)) {
            return $this->error('اسم الفصل مطلوب');
        }
        
        $stmt = $this->pdo->prepare("INSERT INTO classes (name, grade_level) VALUES (?, ?)");
        $stmt->execute([$name, $gradeLevel]);
        
        return $this->success(['id' => $this->pdo->lastInsertId()], 'تم إضافة الفصل بنجاح');
    }
    
    /**
     * حذف فصل
     */
    private function deleteClass() {
        $data = $this->getJsonInput();
        $id = $data['id'] ?? 0;
        
        if (!$id) {
            return $this->error('معرف الفصل مطلوب');
        }
        
        $stmt = $this->pdo->prepare("DELETE FROM classes WHERE id = ?");
        $stmt->execute([$id]);
        
        return $this->success(null, 'تم حذف الفصل بنجاح');
    }
    
    /**
     * إضافة سؤال
     */
    private function addQuestion() {
        $data = $this->getJsonInput();
        
        $subjectId = $data['subject_id'] ?? 0;
        $questionText = $data['question_text'] ?? '';
        $questionType = $data['question_type'] ?? 'multiple_choice';
        $optionA = $data['option_a'] ?? '';
        $optionB = $data['option_b'] ?? '';
        $optionC = $data['option_c'] ?? '';
        $optionD = $data['option_d'] ?? '';
        $correctAnswer = $data['correct_answer'] ?? 'A';
        $difficulty = $data['difficulty'] ?? 'medium';
        $points = $data['points'] ?? 1;
        
        if (!$subjectId || empty($questionText)) {
            return $this->error('المادة ونص السؤال مطلوبان');
        }
        
        $stmt = $this->pdo->prepare("
            INSERT INTO questions (subject_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer, difficulty, points)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $subjectId, $questionText, $questionType,
            $optionA, $optionB, $optionC, $optionD,
            $correctAnswer, $difficulty, $points
        ]);
        
        return $this->success(['id' => $this->pdo->lastInsertId()], 'تم إضافة السؤال بنجاح');
    }
    
    /**
     * تحديث سؤال
     */
    private function updateQuestion() {
        $data = $this->getJsonInput();
        
        $id = $data['id'] ?? 0;
        $subjectId = $data['subject_id'] ?? 0;
        $questionText = $data['question_text'] ?? '';
        $optionA = $data['option_a'] ?? '';
        $optionB = $data['option_b'] ?? '';
        $optionC = $data['option_c'] ?? '';
        $optionD = $data['option_d'] ?? '';
        $correctAnswer = $data['correct_answer'] ?? 'A';
        $difficulty = $data['difficulty'] ?? 'medium';
        $points = $data['points'] ?? 1;
        
        if (!$id) {
            return $this->error('معرف السؤال مطلوب');
        }
        
        $stmt = $this->pdo->prepare("
            UPDATE questions 
            SET subject_id = ?, question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?,
                correct_answer = ?, difficulty = ?, points = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $subjectId, $questionText, $optionA, $optionB, $optionC, $optionD,
            $correctAnswer, $difficulty, $points, $id
        ]);
        
        return $this->success(null, 'تم تحديث السؤال بنجاح');
    }
    
    /**
     * حذف سؤال
     */
    private function deleteQuestion() {
        $data = $this->getJsonInput();
        $id = $data['id'] ?? 0;
        
        if (!$id) {
            return $this->error('معرف السؤال مطلوب');
        }
        
        $stmt = $this->pdo->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->execute([$id]);
        
        return $this->success(null, 'تم حذف السؤال بنجاح');
    }
    
    /**
     * جلب الإحصائيات
     */
    private function getStatistics() {
        // إجمالي الجلسات
        $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM sessions WHERE is_completed = 1");
        $totalSessions = $stmt->fetch()['total'];
        
        // متوسط الدرجات
        $stmt = $this->pdo->query("SELECT AVG(percentage) as avg FROM sessions WHERE is_completed = 1");
        $avgScore = round($stmt->fetch()['avg'] ?? 0, 2);
        
        // نسبة النجاح
        $stmt = $this->pdo->query("SELECT pass_percentage FROM exam_settings WHERE id = 1");
        $settings = $stmt->fetch();
        $passPercentage = $settings['pass_percentage'] ?? 60;
        
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as passed FROM sessions WHERE is_completed = 1 AND percentage >= ?");
        $stmt->execute([$passPercentage]);
        $passedCount = $stmt->fetch()['passed'];
        $passRate = $totalSessions > 0 ? round(($passedCount / $totalSessions) * 100, 2) : 0;
        
        // أعلى وأقل درجة
        $stmt = $this->pdo->query("SELECT MAX(percentage) as highest, MIN(percentage) as lowest FROM sessions WHERE is_completed = 1");
        $scores = $stmt->fetch();
        
        // إحصائيات المواد
        $stmt = $this->pdo->query("
            SELECT sub.name, sub.id, COUNT(s.id) as count, AVG(s.percentage) as avg
            FROM subjects sub
            LEFT JOIN sessions s ON sub.id = s.subject_id AND s.is_completed = 1
            GROUP BY sub.id, sub.name
            ORDER BY count DESC
        ");
        $subjectStats = $stmt->fetchAll();
        
        // عدد الأسئلة
        $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM questions");
        $totalQuestions = $stmt->fetch()['total'];
        
        // عدد الطلاب الفريدين
        $stmt = $this->pdo->query("SELECT COUNT(DISTINCT student_name) as total FROM sessions WHERE is_completed = 1");
        $uniqueStudents = $stmt->fetch()['total'];
        
        return $this->success([
            'total_sessions' => $totalSessions,
            'average_score' => $avgScore,
            'pass_rate' => $passRate,
            'highest_score' => $scores['highest'] ?? 0,
            'lowest_score' => $scores['lowest'] ?? 0,
            'total_questions' => $totalQuestions,
            'unique_students' => $uniqueStudents,
            'subject_stats' => $subjectStats
        ]);
    }
    
    /**
     * جلب جميع الجلسات
     */
    private function getSessions() {
        $subjectId = $_GET['subject_id'] ?? null;
        $classId = $_GET['class_id'] ?? null;
        $limit = $_GET['limit'] ?? 100;
        
        $sql = "
            SELECT s.*, sub.name as subject_name, c.name as class_name
            FROM sessions s
            LEFT JOIN subjects sub ON s.subject_id = sub.id
            LEFT JOIN classes c ON s.class_id = c.id
            WHERE s.is_completed = 1
        ";
        $params = [];
        
        if ($subjectId) {
            $sql .= " AND s.subject_id = ?";
            $params[] = $subjectId;
        }
        
        if ($classId) {
            $sql .= " AND s.class_id = ?";
            $params[] = $classId;
        }
        
        $sql .= " ORDER BY s.end_time DESC LIMIT " . intval($limit);
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $sessions = $stmt->fetchAll();
        
        return $this->success($sessions);
    }
    
    /**
     * حساب التقدير
     */
    private function calculateGrade($percentage) {
        if ($percentage >= 90) return 'A+';
        if ($percentage >= 80) return 'A';
        if ($percentage >= 70) return 'B';
        if ($percentage >= 60) return 'C';
        return 'F';
    }
    
    /**
     * الحصول على البيانات المرسلة JSON
     */
    private function getJsonInput() {
        $json = file_get_contents('php://input');
        return json_decode($json, true) ?? [];
    }
    
    /**
     * إرسال رد ناجح
     */
    private function success($data, $message = '') {
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    /**
     * إرسال رد خطأ
     */
    private function error($message, $code = 400) {
        http_response_code($code);
        echo json_encode([
            'success' => false,
            'message' => $message
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// تشغيل API
$api = new API();
$api->handleRequest();
