# نظام الاختبارات الذكي - Smart Quiz System

## 📋 نظرة عامة

نظام إدارة اختبارات ذكي يعتمد على مسح QR Code، مبني بـ PHP و MySQL.

## 🚀 خطوات التثبيت على Hostinger

### 1. إنشاء قاعدة البيانات

1. سجل الدخول إلى لوحة تحكم Hostinger (hPanel)
2. اذهب إلى **Databases** → **MySQL Databases**
3. أنشئ قاعدة بيانات جديدة:
   - Database name: `exam_system`
   - Username: اختر اسم مستخدم
   - Password: اختر كلمة مرور قوية
4. احفظ بيانات الاتصال

### 2. رفع الملفات

#### الطريقة الأولى: File Manager
1. اذهب إلى **File Manager** في hPanel
2. افتح مجلد `public_html`
3. ارفع جميع ملفات المشروع من مجلد `public`

#### الطريقة الثانية: FTP
1. استخدم برنامج FileZilla أو أي FTP Client
2. اتصل بالخادم باستخدام بيانات FTP من hPanel
3. ارفع الملفات إلى `public_html`

### 3. تعديل إعدادات قاعدة البيانات

افتح ملف `config/Database.php` وعدل البيانات:

```php
private const DB_HOST = 'localhost';
private const DB_NAME = 'u123456789_exam_system';  // اسم قاعدة البيانات
private const DB_USER = 'u123456789_admin';         // اسم المستخدم
private const DB_PASS = 'your_password';            // كلمة المرور
```

### 4. تشغيل معالج التثبيت

1. افتح المتصفح وانتقل إلى: `https://yourdomain.com/install.php`
2. أدخل بيانات قاعدة البيانات
3. اضغط "تثبيت قاعدة البيانات"
4. انتظر حتى يكتمل التثبيت

### 5. حذف ملف التثبيت (هام!)

بعد نجاح التثبيت، احذف ملف `install.php` لأسباب أمنية.

---

## 📁 هيكل الملفات

```
public_html/
├── index.php           # الصفحة الرئيسية (بوابة الطالب)
├── admin.php           # لوحة التحكم
├── results.php         # صفحة النتائج
├── install.php         # معالج التثبيت (احذفه بعد التثبيت)
├── .htaccess           # إعدادات Apache
├── config/
│   └── Database.php    # إعدادات قاعدة البيانات
├── api/
│   └── api.php         # واجهة REST API
├── css/
│   └── style.css       # أنماط CSS
└── js/
    ├── app.js          # JavaScript للطالب
    ├── admin.js        # JavaScript للإدارة
    └── results.js      # JavaScript للنتائج
```

---

## 🔌 واجهة API

### Endpoints متاحة:

| Action | Method | الوصف |
|--------|--------|-------|
| `get_subjects` | GET | جلب المواد |
| `get_classes` | GET | جلب الفصول |
| `get_questions` | GET | جلب الأسئلة |
| `start_session` | POST | بدء جلسة اختبار |
| `submit_answer` | POST | تسجيل إجابة |
| `end_session` | POST | إنهاء الجلسة |
| `get_results` | GET | جلب النتائج |
| `get_statistics` | GET | جلب الإحصائيات |
| `add_subject` | POST | إضافة مادة |
| `add_class` | POST | إضافة فصل |
| `add_question` | POST | إضافة سؤال |
| `update_question` | POST | تعديل سؤال |
| `delete_question` | POST | حذف سؤال |

### مثال على استخدام API:

```javascript
// بدء جلسة
fetch('api/api.php?action=start_session', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
        student_name: 'أحمد محمد',
        subject_id: 1,
        class_id: 2,
        num_questions: 5
    })
});
```

---

## 🔐 الأمان

- ✅ استخدام PDO Prepared Statements لمنع SQL Injection
- ✅ تنظيف المدخلات
- ✅ حماية ملفات الإعدادات عبر .htaccess
- ✅ Headers أمنية (XSS, Clickjacking)

---

## 📱 الميزات

- ✅ واجهة عربية متجاوبة
- ✅ بوابة الطالب مع مسح QR
- ✅ لوحة تحكم كاملة
- ✅ إدارة الأسئلة والمواد والفصول
- ✅ توليد رموز QR
- ✅ تقارير وإحصائيات
- ✅ تصدير النتائج CSV

---

## 🛠️ المتطلبات

- PHP 7.0 أو أحدث
- MySQL 5.6 أو أحدث
- Apache مع mod_rewrite

---

## 📞 الدعم

للمساعدة أو الاستفسارات، راجع ملف CONTEXT.md للتوثيق الشامل.
