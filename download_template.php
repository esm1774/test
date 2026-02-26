<?php
/**
 * تحميل قالب CSV لاستيراد النتائج
 * لا يتطلب تسجيل الدخول - ملف عام
 */

// منع التخزين المؤقت
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// إنشاء محتوى CSV
$content = "\xEF\xBB\xBF"; // BOM for UTF-8
$content .= "اسم الطالب,الفصل,الدرجة,ملاحظات\n";
$content .= "أحمد محمد علي,1أ,85,\n";
$content .= "محمد خالد أحمد,1أ,92,ممتاز\n";
$content .= "علي عبدالله محمد,1ب,78,\n";
$content .= "خالد سعد العتيبي,1ب,65,يحتاج متابعة\n";
$content .= "عبدالرحمن فهد الشمري,1ج,88,\n";
$content .= "سعود محمد الدوسري,1ج,95,متميز\n";
$content .= "فهد عبدالله القحطاني,1أ,70,\n";
$content .= "عمر سلطان العنزي,1ب,82,\n";

// إعداد الهيدرات للتحميل
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="template_results.csv"');
header('Content-Length: ' . strlen($content));

// إخراج المحتوى
echo $content;
exit;
