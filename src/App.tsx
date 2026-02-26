import { BookOpen, Server, FileCode, CheckCircle2, ExternalLink, FolderOpen, Zap, Users, Shield } from 'lucide-react';

export function App() {
  return (
    <div className="min-h-screen bg-gradient-to-br from-indigo-50 via-purple-50 to-pink-50" style={{ fontFamily: 'Cairo, sans-serif' }}>
      {/* Header */}
      <header className="bg-gradient-to-l from-indigo-600 via-purple-600 to-pink-500 text-white shadow-lg">
        <div className="container mx-auto px-4">
          <div className="flex items-center justify-center py-6">
            <div className="flex items-center gap-3">
              <div className="bg-white/20 p-3 rounded-xl backdrop-blur">
                <BookOpen className="w-10 h-10" />
              </div>
              <div className="text-center">
                <h1 className="text-2xl font-bold">نظام الاختبارات الذكي</h1>
                <p className="text-sm text-white/80">Smart Quiz System - PHP + MySQL</p>
              </div>
            </div>
          </div>
        </div>
      </header>

      <main className="container mx-auto px-4 py-12">
        {/* Info Card */}
        <div className="max-w-4xl mx-auto">
          <div className="bg-white rounded-3xl shadow-2xl p-8 md:p-12">
            <div className="text-center mb-8">
              <div className="w-20 h-20 bg-gradient-to-br from-green-400 to-emerald-500 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg">
                <Server className="w-10 h-10 text-white" />
              </div>
              <h2 className="text-2xl font-bold text-gray-800 mb-2">
                تم إنشاء مشروع PHP + MySQL بنجاح! 🎉
              </h2>
              <p className="text-gray-600">
                المشروع جاهز للرفع على استضافة Hostinger
              </p>
            </div>

            {/* Key Features */}
            <div className="bg-gradient-to-r from-purple-50 to-pink-50 rounded-2xl p-6 mb-8">
              <h3 className="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                <Zap className="w-5 h-5 text-purple-500" />
                الميزات الرئيسية المُنفذة:
              </h3>
              <div className="grid sm:grid-cols-2 gap-4">
                {[
                  { icon: Users, text: 'كل طالب يحصل على أسئلة عشوائية مختلفة' },
                  { icon: Shield, text: 'الإجابة مرة واحدة فقط لكل طالب' },
                  { icon: Zap, text: 'QR Code واحد لجميع الطلاب' },
                  { icon: CheckCircle2, text: 'عدد الأسئلة يحدده المعلم' },
                  { icon: CheckCircle2, text: '50 سؤال تجريبي في 5 مواد' },
                  { icon: CheckCircle2, text: 'حفظ النتائج في قاعدة البيانات' },
                  { icon: CheckCircle2, text: 'تقارير وإحصائيات شاملة' },
                  { icon: CheckCircle2, text: 'واجهة عربية متجاوبة بالكامل' },
                ].map((feature, index) => (
                  <div key={index} className="flex items-center gap-2 bg-white rounded-xl p-3">
                    <feature.icon className="w-5 h-5 text-green-500 shrink-0" />
                    <span className="text-gray-700 text-sm">{feature.text}</span>
                  </div>
                ))}
              </div>
            </div>

            {/* Files Created */}
            <div className="bg-gray-50 rounded-2xl p-6 mb-8">
              <h3 className="flex items-center gap-2 text-lg font-bold text-gray-800 mb-4">
                <FolderOpen className="w-5 h-5 text-purple-500" />
                الملفات المُنشأة في مجلد public/
              </h3>
              <div className="grid gap-3">
                {[
                  { name: 'index.php', desc: 'بوابة الطالب - مسح QR والاختبار' },
                  { name: 'admin.php', desc: 'لوحة التحكم - إدارة الأسئلة والإعدادات' },
                  { name: 'results.php', desc: 'صفحة النتائج والتقارير' },
                  { name: 'install.php', desc: 'معالج التثبيت التلقائي' },
                  { name: 'config/Database.php', desc: 'إعدادات الاتصال بقاعدة البيانات' },
                  { name: 'api/api.php', desc: 'واجهة REST API الكاملة' },
                  { name: 'css/style.css', desc: 'أنماط CSS المتجاوبة' },
                  { name: 'js/app.js + admin.js + results.js', desc: 'JavaScript للتطبيق' },
                ].map((file, index) => (
                  <div key={index} className="flex items-center gap-3 p-3 bg-white rounded-xl border border-gray-100">
                    <FileCode className="w-5 h-5 text-indigo-500 shrink-0" />
                    <div>
                      <span className="font-medium text-gray-800">{file.name}</span>
                      <span className="text-gray-400 mx-2">-</span>
                      <span className="text-gray-500 text-sm">{file.desc}</span>
                    </div>
                  </div>
                ))}
              </div>
            </div>

            {/* How it works */}
            <div className="bg-blue-50 rounded-2xl p-6 mb-8 border border-blue-200">
              <h3 className="text-lg font-bold text-blue-800 mb-4">🔄 كيف يعمل النظام:</h3>
              <ol className="space-y-3 text-blue-900">
                <li className="flex gap-3">
                  <span className="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center shrink-0 text-sm font-bold">1</span>
                  <span>المعلم يضيف الأسئلة في بنك الأسئلة ويحدد عدد الأسئلة لكل اختبار</span>
                </li>
                <li className="flex gap-3">
                  <span className="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center shrink-0 text-sm font-bold">2</span>
                  <span>المعلم يطبع QR Code واحد ويوزعه على جميع الطلاب</span>
                </li>
                <li className="flex gap-3">
                  <span className="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center shrink-0 text-sm font-bold">3</span>
                  <span>الطالب يمسح QR → يدخل اسمه ويختار المادة والفصل</span>
                </li>
                <li className="flex gap-3">
                  <span className="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center shrink-0 text-sm font-bold">4</span>
                  <span>النظام يختار أسئلة عشوائية مختلفة لكل طالب تلقائياً</span>
                </li>
                <li className="flex gap-3">
                  <span className="w-6 h-6 bg-blue-500 text-white rounded-full flex items-center justify-center shrink-0 text-sm font-bold">5</span>
                  <span>النتيجة تُحفظ في قاعدة البيانات ولا يمكن إعادة الاختبار</span>
                </li>
              </ol>
            </div>

            {/* Steps */}
            <div className="mb-8">
              <h3 className="text-lg font-bold text-gray-800 mb-4">
                📝 خطوات الرفع على Hostinger:
              </h3>
              <div className="space-y-4">
                {[
                  'أنشئ قاعدة بيانات MySQL من لوحة تحكم Hostinger',
                  'ارفع جميع ملفات مجلد public/ إلى public_html',
                  'افتح yourdomain.com/install.php لتثبيت قاعدة البيانات',
                  'احذف ملف install.php بعد التثبيت (أمان)',
                  'افتح لوحة التحكم وأضف أسئلتك!',
                  'اطبع QR Code ووزعه على الطلاب 🚀',
                ].map((step, index) => (
                  <div key={index} className="flex items-start gap-3">
                    <div className="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center shrink-0">
                      <span className="text-purple-600 font-bold text-sm">{index + 1}</span>
                    </div>
                    <p className="text-gray-700 pt-1">{step}</p>
                  </div>
                ))}
              </div>
            </div>

            {/* Documentation Link */}
            <div className="text-center">
              <p className="text-gray-500 mb-4">
                راجع ملف README.md في مجلد public للتوثيق الكامل
              </p>
              <a
                href="https://www.hostinger.com/tutorials/how-to-upload-website"
                target="_blank"
                rel="noopener noreferrer"
                className="inline-flex items-center gap-2 text-purple-600 hover:text-purple-700 font-medium"
              >
                <ExternalLink className="w-4 h-4" />
                دليل رفع الملفات على Hostinger
              </a>
            </div>
          </div>
        </div>
      </main>
    </div>
  );
}
