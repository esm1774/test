<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إصلاح قاعدة البيانات - الإصدار 2</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; direction: rtl; }
        .container { max-width: 800px; margin: 0 auto; background: white; border-radius: 20px; padding: 30px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        h1 { color: #333; margin-bottom: 20px; text-align: center; }
        h2 { color: #444; margin: 20px 0 10px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 10px; margin: 10px 0; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 10px; margin: 10px 0; }
        a { display: inline-block; margin: 5px; padding: 15px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 10px; }
        a:hover { background: #5a6fd6; }
        code { background: #f4f4f4; padding: 2px 8px; border-radius: 4px; font-family: monospace; direction: ltr; display: inline-block; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 10px; overflow-x: auto; direction: ltr; text-align: left; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 إصلاح قاعدة البيانات - الإصدار 2</h1>
        
        <?php
        error_reporting(E_ALL);
        ini_set('display_errors', 1);
        
        require_once 'config/Database.php';
        
        try {
            $db = Database::getInstance()->getConnection();
            echo '<div class="success">✅ تم الاتصال بقاعدة البيانات بنجاح</div>';
            
            $fixes = [];
            $errors = [];
            
            // 1. إضافة عمود is_active إلى جدول subjects
            try {
                $db->exec("ALTER TABLE subjects ADD COLUMN is_active BOOLEAN DEFAULT TRUE");
                $fixes[] = "تمت إضافة عمود <code>is_active</code> إلى جدول <code>subjects</code>";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                    $fixes[] = "عمود <code>is_active</code> موجود مسبقاً ✓";
                } else {
                    $errors[] = "is_active: " . $e->getMessage();
                }
            }
            
            // 2. إضافة عمود teacher_id إلى جدول subjects
            try {
                $db->exec("ALTER TABLE subjects ADD COLUMN teacher_id INT NULL");
                $fixes[] = "تمت إضافة عمود <code>teacher_id</code> إلى جدول <code>subjects</code>";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                    $fixes[] = "عمود <code>teacher_id</code> موجود مسبقاً ✓";
                } else {
                    $errors[] = "teacher_id: " . $e->getMessage();
                }
            }
            
            // 3. إضافة عمود num_questions إلى جدول subjects
            try {
                $db->exec("ALTER TABLE subjects ADD COLUMN num_questions INT DEFAULT 5");
                $fixes[] = "تمت إضافة عمود <code>num_questions</code> إلى جدول <code>subjects</code>";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                    $fixes[] = "عمود <code>num_questions</code> موجود مسبقاً ✓";
                } else {
                    $errors[] = "num_questions: " . $e->getMessage();
                }
            }
            
            // 4. إضافة عمود is_admin إلى جدول teachers
            try {
                $db->exec("ALTER TABLE teachers ADD COLUMN is_admin BOOLEAN DEFAULT FALSE");
                $fixes[] = "تمت إضافة عمود <code>is_admin</code> إلى جدول <code>teachers</code>";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                    $fixes[] = "عمود <code>is_admin</code> موجود مسبقاً ✓";
                } else {
                    $errors[] = "is_admin: " . $e->getMessage();
                }
            }
            
            // 5. إضافة عمود full_name إلى جدول teachers إذا لم يكن موجوداً
            try {
                $db->exec("ALTER TABLE teachers ADD COLUMN full_name VARCHAR(255) NULL");
                $fixes[] = "تمت إضافة عمود <code>full_name</code> إلى جدول <code>teachers</code>";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                    $fixes[] = "عمود <code>full_name</code> موجود مسبقاً ✓";
                } else {
                    $errors[] = "full_name: " . $e->getMessage();
                }
            }
            
            // 6. تحديث full_name من name إذا كان فارغاً
            try {
                // التحقق من وجود عمود name
                $stmt = $db->query("SHOW COLUMNS FROM teachers LIKE 'name'");
                if ($stmt->fetch()) {
                    $db->exec("UPDATE teachers SET full_name = name WHERE full_name IS NULL OR full_name = ''");
                    $fixes[] = "تم نسخ الأسماء من <code>name</code> إلى <code>full_name</code>";
                }
            } catch (PDOException $e) {
                // تجاهل الخطأ
            }
            
            // 7. ربط المواد بالمعلم الأول وتفعيلها
            try {
                $stmt = $db->query("SELECT id FROM teachers ORDER BY id LIMIT 1");
                $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($teacher) {
                    $teacherId = $teacher['id'];
                    $db->exec("UPDATE subjects SET teacher_id = $teacherId WHERE teacher_id IS NULL OR teacher_id = 0");
                    $db->exec("UPDATE subjects SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
                    $db->exec("UPDATE teachers SET is_admin = 1 WHERE id = $teacherId");
                    $fixes[] = "تم ربط المواد بالمعلم الأول وتفعيلها وتعيينه كمدير (ID: $teacherId)";
                }
            } catch (PDOException $e) {
                $errors[] = "تحديث المواد: " . $e->getMessage();
            }
            
            // 8. إضافة عمود allow_retake إلى exam_settings
            try {
                $db->exec("ALTER TABLE exam_settings ADD COLUMN allow_retake BOOLEAN DEFAULT FALSE");
                $fixes[] = "تمت إضافة عمود <code>allow_retake</code> إلى جدول <code>exam_settings</code>";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                    $fixes[] = "عمود <code>allow_retake</code> موجود مسبقاً ✓";
                }
            }
            
            // 9. إضافة عمود updated_at إلى exam_settings
            try {
                $db->exec("ALTER TABLE exam_settings ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
                $fixes[] = "تمت إضافة عمود <code>updated_at</code> إلى جدول <code>exam_settings</code>";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                    $fixes[] = "عمود <code>updated_at</code> موجود مسبقاً ✓";
                }
            }
            
            // عرض النتائج
            echo '<h2>📋 نتائج الإصلاح:</h2>';
            
            foreach ($fixes as $fix) {
                echo '<div class="success">✅ ' . $fix . '</div>';
            }
            
            foreach ($errors as $error) {
                echo '<div class="error">❌ ' . $error . '</div>';
            }
            
            // التحقق النهائي
            echo '<h2>🔍 التحقق النهائي:</h2>';
            
            // هيكل جدول subjects
            echo '<h3>هيكل جدول subjects:</h3>';
            echo '<pre>';
            $stmt = $db->query("DESCRIBE subjects");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo $row['Field'] . ' - ' . $row['Type'] . "\n";
            }
            echo '</pre>';
            
            // هيكل جدول teachers
            echo '<h3>هيكل جدول teachers:</h3>';
            echo '<pre>';
            $stmt = $db->query("DESCRIBE teachers");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo $row['Field'] . ' - ' . $row['Type'] . "\n";
            }
            echo '</pre>';
            
            // اختبار الاستعلام الرئيسي
            echo '<h3>اختبار الاستعلام الرئيسي:</h3>';
            try {
                $stmt = $db->query("
                    SELECT s.id, s.name, s.is_active, s.teacher_id, t.full_name as teacher_name,
                           (SELECT COUNT(*) FROM questions WHERE subject_id = s.id) as questions_count
                    FROM subjects s
                    LEFT JOIN teachers t ON s.teacher_id = t.id
                    WHERE s.is_active = 1
                    ORDER BY s.name
                ");
                $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo '<div class="success">✅ الاستعلام يعمل! عدد المواد: ' . count($subjects) . '</div>';
                
                if (count($subjects) > 0) {
                    echo '<ul style="margin: 10px 20px;">';
                    foreach ($subjects as $sub) {
                        echo '<li><strong>' . htmlspecialchars($sub['name']) . '</strong> - ' . 
                             $sub['questions_count'] . ' سؤال - المعلم: ' . 
                             htmlspecialchars($sub['teacher_name'] ?? 'غير محدد') . '</li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<div class="warning">⚠️ لا توجد مواد نشطة. يرجى إضافة مواد من لوحة التحكم.</div>';
                }
                
            } catch (PDOException $e) {
                echo '<div class="error">❌ خطأ في الاستعلام: ' . $e->getMessage() . '</div>';
            }
            
            // المعلمين
            echo '<h3>المعلمين:</h3>';
            $stmt = $db->query("SELECT id, full_name, email, is_admin FROM teachers ORDER BY id");
            $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($teachers) > 0) {
                echo '<ul style="margin: 10px 20px;">';
                foreach ($teachers as $t) {
                    $admin = $t['is_admin'] ? ' (مدير)' : '';
                    echo '<li><strong>' . htmlspecialchars($t['full_name'] ?? $t['email']) . '</strong> - ' . 
                         $t['email'] . $admin . '</li>';
                }
                echo '</ul>';
            }
            
            echo '<div class="success" style="margin-top: 30px; text-align: center;">';
            echo '<h2>🎉 تم الإصلاح بنجاح!</h2>';
            echo '</div>';
            
        } catch (PDOException $e) {
            echo '<div class="error">❌ فشل الاتصال: ' . $e->getMessage() . '</div>';
        }
        ?>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="index.php">🏠 الصفحة الرئيسية</a>
            <a href="login.php">🔐 تسجيل الدخول</a>
            <a href="admin.php">⚙️ لوحة التحكم</a>
        </div>
        
        <div class="warning" style="margin-top: 30px; text-align: center;">
            ⚠️ <strong>مهم:</strong> احذف هذا الملف (fix.php) بعد الانتهاء!
        </div>
    </div>
</body>
</html>
