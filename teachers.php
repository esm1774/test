<?php
/**
 * صفحة إدارة المعلمين - للمدير فقط
 */

session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

// التحقق من صلاحيات المدير
if (!($_SESSION['is_admin'] ?? 0)) {
    header('Location: index.php');
    exit;
}

require_once 'config/Database.php';

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// معالجة الإجراءات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // إضافة معلم جديد
    if ($action === 'add_teacher') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $isAdmin = isset($_POST['is_admin']) ? 1 : 0;
        
        if (empty($name) || empty($email) || empty($password)) {
            $error = 'يرجى ملء جميع الحقول';
        } else {
            try {
                // التحقق من عدم وجود البريد مسبقاً
                $stmt = $db->prepare("SELECT id FROM teachers WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = 'البريد الإلكتروني مستخدم مسبقاً';
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    
                    // إنشاء username من البريد الإلكتروني
                    $username = explode('@', $email)[0] . '_' . time();
                    
                    // التحقق من وجود الأعمدة
                    $stmt = $db->query("DESCRIBE teachers");
                    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    if (in_array('username', $columns) && in_array('full_name', $columns)) {
                        $stmt = $db->prepare("INSERT INTO teachers (full_name, username, email, password, is_admin) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$name, $username, $email, $hashedPassword, $isAdmin]);
                    } elseif (in_array('full_name', $columns)) {
                        $stmt = $db->prepare("INSERT INTO teachers (full_name, email, password, is_admin) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, $email, $hashedPassword, $isAdmin]);
                    } elseif (in_array('name', $columns)) {
                        $stmt = $db->prepare("INSERT INTO teachers (name, email, password, is_admin) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, $email, $hashedPassword, $isAdmin]);
                    } else {
                        $stmt = $db->prepare("INSERT INTO teachers (email, password, is_admin) VALUES (?, ?, ?)");
                        $stmt->execute([$email, $hashedPassword, $isAdmin]);
                    }
                    
                    $message = 'تم إضافة المعلم بنجاح';
                }
            } catch (Exception $e) {
                $error = 'حدث خطأ: ' . $e->getMessage();
            }
        }
    }
    
    // حذف معلم
    if ($action === 'delete_teacher') {
        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        
        // منع حذف المدير نفسه
        if ($teacherId == $_SESSION['teacher_id']) {
            $error = 'لا يمكنك حذف حسابك الخاص';
        } else {
            try {
                $stmt = $db->prepare("DELETE FROM teachers WHERE id = ?");
                $stmt->execute([$teacherId]);
                $message = 'تم حذف المعلم بنجاح';
            } catch (Exception $e) {
                $error = 'حدث خطأ: ' . $e->getMessage();
            }
        }
    }
    
    // تعديل معلم
    if ($action === 'edit_teacher') {
        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $isAdmin = isset($_POST['is_admin']) ? 1 : 0;
        
        if (empty($name) || empty($email)) {
            $error = 'يرجى ملء الاسم والبريد الإلكتروني';
        } else {
            try {
                if (!empty($password)) {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE teachers SET full_name = ?, email = ?, password = ?, is_admin = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $hashedPassword, $isAdmin, $teacherId]);
                } else {
                    $stmt = $db->prepare("UPDATE teachers SET full_name = ?, email = ?, is_admin = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $isAdmin, $teacherId]);
                }
                $message = 'تم تحديث بيانات المعلم بنجاح';
            } catch (Exception $e) {
                $error = 'حدث خطأ: ' . $e->getMessage();
            }
        }
    }
}

// جلب قائمة المعلمين
try {
    // التحقق من الأعمدة الموجودة
    $stmt = $db->query("DESCRIBE teachers");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $nameColumn = in_array('full_name', $columns) ? 'full_name' : 'name';
    
    $stmt = $db->query("
        SELECT t.*, 
               COALESCE(t.full_name, t.name, t.email) as display_name,
               (SELECT COUNT(*) FROM subjects WHERE teacher_id = t.id) as subjects_count,
               (SELECT COUNT(*) FROM questions q LEFT JOIN exams e ON q.exam_id = e.id LEFT JOIN subjects s ON e.subject_id = s.id WHERE s.teacher_id = t.id) as questions_count
        FROM teachers t 
        ORDER BY t.created_at DESC
    ");
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $teachers = [];
    $error = 'خطأ في جلب المعلمين: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المعلمين - نظام الاختبارات الذكي</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php include 'includes/common_css.php'; ?>
</head>
<body>
    <?php
        // الهيدر المتجاوب الجديد (يظهر على الموبايل والتابلت فقط)
    $currentPage = 'teachers';
    include 'includes/responsive_header.php';
    ?>
    <header class="header desktop-header">
        <h1><i class="fas fa-users-cog"></i> إدارة المعلمين</h1>
        <div class="header-links">
            <a href="index.php"><i class="fas fa-home"></i> الرئيسية</a>
            <a href="index.php?tab=dashboard"><i class="fas fa-user-shield"></i> لوحة التحكم</a>
            <a href="results.php"><i class="fas fa-chart-bar"></i> النتائج</a>
            <a href="logout.php" style="background: rgba(255, 68, 68, 0.2); color: #ff4444;"><i class="fas fa-sign-out-alt"></i> خروج</a>
        </div>
    </header>
    
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">👥 إدارة المعلمين</h1>
            <button class="btn btn-primary" onclick="openAddModal()">
                <span>➕</span>
                <span>إضافة معلم جديد</span>
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="message success">✅ <?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error">❌ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="teachers-table-container">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الاسم</th>
                        <th>البريد الإلكتروني</th>
                        <th>الصلاحية</th>
                        <th>المواد</th>
                        <th>الأسئلة</th>
                        <th>تاريخ الإنشاء</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($teachers as $i => $teacher): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo htmlspecialchars($teacher['display_name'] ?? $teacher['full_name'] ?? $teacher['name'] ?? 'غير محدد'); ?></td>
                        <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                        <td>
                            <span class="badge <?php echo $teacher['is_admin'] ? 'admin' : 'teacher'; ?>">
                                <?php echo $teacher['is_admin'] ? '👑 مدير' : '👨‍🏫 معلم'; ?>
                            </span>
                        </td>
                        <td><?php echo $teacher['subjects_count']; ?> مادة</td>
                        <td><?php echo $teacher['questions_count']; ?> سؤال</td>
                        <td><?php echo date('Y-m-d', strtotime($teacher['created_at'])); ?></td>
                        <td>
                            <button class="btn-action btn-edit" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($teacher)); ?>)">
                                ✏️ تعديل
                            </button>
                            <?php if ($teacher['id'] != $_SESSION['teacher_id']): ?>
                            <button class="btn-action btn-delete" onclick="deleteTeacher(<?php echo $teacher['id']; ?>, '<?php echo htmlspecialchars($teacher['full_name']); ?>')">
                                🗑️ حذف
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Modal إضافة معلم -->
    <div class="modal" id="addModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>➕ إضافة معلم جديد</h2>
                <button class="close-btn" onclick="closeModal('addModal')">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_teacher">
                    
                    <div class="form-group">
                        <label>👤 اسم المعلم</label>
                        <input type="text" name="name" required placeholder="أدخل اسم المعلم">
                    </div>
                    
                    <div class="form-group">
                        <label>📧 البريد الإلكتروني</label>
                        <input type="email" name="email" required placeholder="example@domain.com">
                    </div>
                    
                    <div class="form-group">
                        <label>🔒 كلمة المرور</label>
                        <input type="password" name="password" required placeholder="أدخل كلمة المرور">
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" name="is_admin" value="1" style="width: 20px; height: 20px;">
                            <span>👑 صلاحية مدير (أدمن)</span>
                        </label>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" onclick="closeModal('addModal')">إلغاء</button>
                        <button type="submit" class="btn btn-success">💾 حفظ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal تعديل معلم -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">✏️ تعديل بيانات المعلم</h2>
                <button class="btn-close" onclick="closeModal('editModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_teacher">
                <input type="hidden" name="teacher_id" id="edit_teacher_id">
                
                <div class="form-group">
                    <label>👤 اسم المعلم</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                
                <div class="form-group">
                    <label>📧 البريد الإلكتروني</label>
                    <input type="email" name="email" id="edit_email" required>
                </div>
                
                <div class="form-group">
                    <label>🔒 كلمة المرور الجديدة (اتركها فارغة إذا لم ترد تغييرها)</label>
                    <input type="password" name="password" placeholder="كلمة المرور الجديدة">
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" name="is_admin" id="edit_is_admin">
                        <label for="edit_is_admin">👑 صلاحيات مدير</label>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success">💾 حفظ التغييرات</button>
            </form>
        </div>
    </div>
    
    <!-- Form حذف معلم -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_teacher">
        <input type="hidden" name="teacher_id" id="delete_teacher_id">
    </form>
    
    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }
        
        function openEditModal(teacher) {
            document.getElementById('edit_teacher_id').value = teacher.id;
            document.getElementById('edit_name').value = teacher.display_name || teacher.full_name || teacher.name || '';
            document.getElementById('edit_email').value = teacher.email || '';
            document.getElementById('edit_is_admin').checked = teacher.is_admin == 1;
            document.getElementById('editModal').classList.add('active');
        }
        
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        
        function deleteTeacher(id, name) {
            if (confirm('هل أنت متأكد من حذف المعلم: ' + name + '؟\n\nسيتم حذف جميع مواده وأسئلته!')) {
                document.getElementById('delete_teacher_id').value = id;
                document.getElementById('deleteForm').submit();
            }
        }
        
        // إغلاق Modal عند النقر خارجه
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>
