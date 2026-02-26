<?php
/**
 * ملف البيانات الرئيسية للوحة التحكم
 * يجب تضمينه في بداية admin.php
 */

// بدء الجلسة إذا لم تكن قد بدأت
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

// تضمين ملف قاعدة البيانات
require_once __DIR__ . '/../config/Database.php';

// إنشاء الاتصال بقاعدة البيانات باستخدام Singleton
try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    die('خطأ في الاتصال بقاعدة البيانات: ' . $e->getMessage());
}

// بيانات المستخدم الحالي
$currentTeacherId = $_SESSION['teacher_id'];
$isAdmin = $_SESSION['is_admin'] ?? false;
$teacherName = $_SESSION['teacher_name'] ?? 'المعلم';

// متغيرات بديلة للتوافق مع باقي الملفات
$teacher_id = $currentTeacherId;
$is_admin = $isAdmin;
$teacher_name = $teacherName;

// جلب المواد
if ($isAdmin) {
    $subjectsStmt = $pdo->query("SELECT s.*, t.full_name as teacher_name 
                                  FROM subjects s 
                                  LEFT JOIN teachers t ON s.teacher_id = t.id 
                                  ORDER BY s.name");
} else {
    $subjectsStmt = $pdo->prepare("SELECT * FROM subjects WHERE teacher_id = ? ORDER BY name");
    $subjectsStmt->execute([$currentTeacherId]);
}
$subjects = $subjectsStmt->fetchAll();

// جلب الاختبارات
if ($isAdmin) {
    $examsStmt = $pdo->query("SELECT e.*, s.name as subject_name, t.full_name as teacher_name 
                              FROM exams e 
                              LEFT JOIN subjects s ON e.subject_id = s.id 
                              LEFT JOIN teachers t ON s.teacher_id = t.id 
                              ORDER BY e.id DESC");
} else {
    $examsStmt = $pdo->prepare("SELECT e.*, s.name as subject_name 
                                FROM exams e 
                                LEFT JOIN subjects s ON e.subject_id = s.id 
                                WHERE s.teacher_id = ? 
                                ORDER BY e.id DESC");
    $examsStmt->execute([$currentTeacherId]);
}
$exams = $examsStmt->fetchAll();

// جلب الأسئلة
if ($isAdmin) {
    $questionsStmt = $pdo->query("SELECT q.*, e.name as exam_name, s.name as subject_name 
                                   FROM questions q 
                                   LEFT JOIN exams e ON q.exam_id = e.id 
                                   LEFT JOIN subjects s ON e.subject_id = s.id 
                                   ORDER BY q.id DESC");
} else {
    $questionsStmt = $pdo->prepare("SELECT q.*, e.name as exam_name, s.name as subject_name 
                                    FROM questions q 
                                    LEFT JOIN exams e ON q.exam_id = e.id 
                                    LEFT JOIN subjects s ON e.subject_id = s.id 
                                    WHERE s.teacher_id = ? 
                                    ORDER BY q.id DESC");
    $questionsStmt->execute([$currentTeacherId]);
}
$questions = $questionsStmt->fetchAll();

// جلب الفصول
$classesStmt = $pdo->query("SELECT * FROM classes ORDER BY name");
$classes = $classesStmt->fetchAll();

// جلب المعلمين (للأدمن فقط)
$teachers = [];
if ($isAdmin) {
    $teachersStmt = $pdo->query("SELECT * FROM teachers ORDER BY full_name");
    $teachers = $teachersStmt->fetchAll();
}

// رسائل النجاح والخطأ
$successMessage = $_SESSION['success_message'] ?? null;
$errorMessage = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message'], $_SESSION['error_message']);
