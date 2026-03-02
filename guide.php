<?php
/**
 * دليل استخدام نظام الاختبارات الذكي
 * User Guide
 */

session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

$teacher_name = $_SESSION['teacher_name'] ?? 'المستخدم';
$is_admin = $_SESSION['is_admin'] ?? false;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دليل الاستخدام - نظام الاختبارات الذكي</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php include 'includes/common_css.php'; ?>
    <style>
        .container {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 30px;
        }
        
        .sidebar {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 30px;
            height: fit-content;
            position: sticky;
            top: 20px;
            border: 1px solid var(--border-color);
        }
        
        .sidebar h3 {
            margin-bottom: 20px;
            font-size: 1.2rem;
            color: var(--primary);
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 10px;
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-dark);
            font-weight: 500;
            transition: all 0.3s;
            border: 1px solid transparent;
        }

        .sidebar-nav a:hover {
            background: var(--hover-bg);
            border-color: var(--border-color);
        }

        .sidebar-nav a.active {
            background: var(--primary);
            color: #fff;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        @media (max-width: 1024px) {
            .container {
                grid-template-columns: 1fr;
            }
        }
        
        .main-content {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 45px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            border: 1px solid var(--border-color);
        }
        
        .section {
            display: none;
            animation: fadeIn 0.5s ease;
        }
        
        .section.active {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .section-title {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            padding-bottom: 20px;
            border-bottom: 3px solid var(--primary);
        }
        
        .question-types {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .question-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 25px;
            border: 1px solid var(--border-color);
            border-right: 5px solid var(--primary);
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .question-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }
        
        .question-card h4 { color: var(--primary); margin-bottom: 15px; }
        
        .faq-item {
            background: var(--card-bg);
            border-radius: 15px;
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
            overflow: hidden;
        }
        
        .faq-question {
            padding: 20px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            color: var(--text-dark);
            font-weight: 600;
        }
        
        .faq-answer {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: 0.3s;
        }
        
        .faq-item.open .faq-answer {
            padding: 0 20px 20px;
            max-height: 500px;
        }
    </style>
</head>
<body>
    <?php 
    // الهيدر المتجاوب الجديد (يظهر على الموبايل والتابلت فقط)
    $currentPage = 'guide';
    include 'includes/responsive_header.php';
    ?>
    <?php include 'includes/desktop_header.php'; ?>
    
    <div class="container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <h3>📋 محتويات الدليل</h3>
            <nav class="sidebar-nav">
                <a href="#intro" class="active" onclick="showSection('intro')">
                    <span class="icon">🏠</span>
                    <span>مقدمة عامة</span>
                </a>
                <a href="#multiple-choice" onclick="showSection('multiple-choice')">
                    <span class="icon">🔘</span>
                    <span>اختيار من متعدد</span>
                </a>
                <a href="#true-false" onclick="showSection('true-false')">
                    <span class="icon">✓✗</span>
                    <span>صح وخطأ</span>
                </a>
                <a href="#fill-blank" onclick="showSection('fill-blank')">
                    <span class="icon">📝</span>
                    <span>أكمل الفراغ</span>
                </a>
                <a href="#matching" onclick="showSection('matching')">
                    <span class="icon">🔗</span>
                    <span>التوصيل</span>
                </a>
                <a href="#short-answer" onclick="showSection('short-answer')">
                    <span class="icon">✍️</span>
                    <span>إجابة قصيرة</span>
                </a>
                <a href="#essay" onclick="showSection('essay')">
                    <span class="icon">📄</span>
                    <span>إجابة مقالية</span>
                </a>
                <a href="#images" onclick="showSection('images')">
                    <span class="icon">🖼️</span>
                    <span>إضافة صور</span>
                </a>
                <a href="#exams" onclick="showSection('exams')">
                    <span class="icon">📋</span>
                    <span>إدارة الاختبارات</span>
                </a>
                <a href="#results" onclick="showSection('results')">
                    <span class="icon">📊</span>
                    <span>النتائج والتحليل</span>
                </a>
                <a href="#faq" onclick="showSection('faq')">
                    <span class="icon">❓</span>
                    <span>الأسئلة الشائعة</span>
                </a>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            
            <!-- Introduction Section -->
            <section id="intro" class="section active">
                <h2 class="section-title">
                    <span class="emoji">🏠</span>
                    مرحباً بك في دليل الاستخدام
                </h2>
                
                <p style="font-size: 1.1rem; line-height: 2; color: #555; margin-bottom: 30px;">
                    نظام الاختبارات الذكي يتيح لك إنشاء اختبارات إلكترونية متنوعة بسهولة تامة.
                    يدعم النظام 6 أنواع مختلفة من الأسئلة، ويوفر تحليلاً شاملاً للنتائج.
                </p>
                
                <div class="question-types">
                    <div class="question-card" onclick="showSection('multiple-choice')">
                        <h4>🔘 اختيار من متعدد</h4>
                        <p>أسئلة مع خيارات متعددة (2-6 خيارات) يختار الطالب منها الإجابة الصحيحة.</p>
                    </div>
                    
                    <div class="question-card" onclick="showSection('true-false')">
                        <h4>✓✗ صح وخطأ</h4>
                        <p>عبارات يحدد الطالب صحتها أو خطأها.</p>
                    </div>
                    
                    <div class="question-card" onclick="showSection('fill-blank')">
                        <h4>📝 أكمل الفراغ</h4>
                        <p>جمل بها فراغات يسحب الطالب الكلمات المناسبة لملئها.</p>
                    </div>
                    
                    <div class="question-card" onclick="showSection('matching')">
                        <h4>🔗 التوصيل</h4>
                        <p>عمودين يقوم الطالب بالتوصيل بين عناصرهما.</p>
                    </div>
                    
                    <div class="question-card" onclick="showSection('short-answer')">
                        <h4>✍️ إجابة قصيرة</h4>
                        <p>أسئلة يكتب الطالب إجابة قصيرة (يصححها المعلم).</p>
                    </div>
                    
                    <div class="question-card" onclick="showSection('essay')">
                        <h4>📄 إجابة مقالية</h4>
                        <p>أسئلة تحتاج إجابة طويلة (يصححها المعلم).</p>
                    </div>
                </div>
                
                <div class="tip-box info" style="margin-top: 30px;">
                    <span class="tip-icon">💡</span>
                    <div class="tip-content">
                        <h5>نصيحة للبدء</h5>
                        <p>ابدأ بإنشاء المادة والاختبار أولاً، ثم أضف الأسئلة. يمكنك دمج أنواع مختلفة من الأسئلة في اختبار واحد.</p>
                    </div>
                </div>
            </section>
            
            <!-- Multiple Choice Section -->
            <section id="multiple-choice" class="section">
                <h2 class="section-title">
                    <span class="emoji">🔘</span>
                    أسئلة الاختيار من متعدد
                </h2>
                
                <p style="font-size: 1.1rem; line-height: 2; color: #555; margin-bottom: 20px;">
                    أكثر أنواع الأسئلة شيوعاً. يمكنك تحديد عدد الخيارات من 2 إلى 6 خيارات.
                </p>
                
                <div class="steps">
                    <h5>📋 خطوات إضافة سؤال اختيار من متعدد:</h5>
                    
                    <div class="step">
                        <span class="step-number">1</span>
                        <div class="step-content">
                            <strong>اختر الاختبار</strong>
                            <span>حدد الاختبار الذي تريد إضافة السؤال إليه من القائمة المنسدلة.</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">2</span>
                        <div class="step-content">
                            <strong>اختر نوع السؤال: "اختيار من متعدد"</strong>
                            <span>سيظهر لك حقول الخيارات.</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">3</span>
                        <div class="step-content">
                            <strong>حدد عدد الخيارات</strong>
                            <span>اختر من 2 إلى 6 خيارات حسب حاجتك.</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">4</span>
                        <div class="step-content">
                            <strong>اكتب نص السؤال</strong>
                            <span>مثال: "ما هي عاصمة المملكة العربية السعودية؟"</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">5</span>
                        <div class="step-content">
                            <strong>اكتب الخيارات</strong>
                            <span>أدخل كل خيار في الحقل المخصص له (أ، ب، ج، د، ...).</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">6</span>
                        <div class="step-content">
                            <strong>حدد الإجابة الصحيحة</strong>
                            <span>اختر الحرف الذي يمثل الإجابة الصحيحة (A, B, C, D, E, F).</span>
                        </div>
                    </div>
                </div>
                
                <div class="preview-box">
                    <h5>👁️ معاينة شكل السؤال للطالب:</h5>
                    <div class="preview-content">
                        <p style="font-size: 1.2rem; margin-bottom: 20px; font-weight: bold;">
                            ما هي عاصمة المملكة العربية السعودية؟
                        </p>
                        <div style="padding: 15px;">
                            <label style="display: block; padding: 12px; margin-bottom: 10px; background: #f0f4f8; border-radius: 10px; cursor: pointer;">
                                <input type="radio" name="demo" style="margin-left: 10px;">
                                أ) جدة
                            </label>
                            <label style="display: block; padding: 12px; margin-bottom: 10px; background: #d4edda; border-radius: 10px; cursor: pointer; border: 2px solid #28a745;">
                                <input type="radio" name="demo" checked style="margin-left: 10px;">
                                ب) الرياض ✓
                            </label>
                            <label style="display: block; padding: 12px; margin-bottom: 10px; background: #f0f4f8; border-radius: 10px; cursor: pointer;">
                                <input type="radio" name="demo" style="margin-left: 10px;">
                                ج) مكة المكرمة
                            </label>
                            <label style="display: block; padding: 12px; background: #f0f4f8; border-radius: 10px; cursor: pointer;">
                                <input type="radio" name="demo" style="margin-left: 10px;">
                                د) الدمام
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="tip-box success">
                    <span class="tip-icon">✅</span>
                    <div class="tip-content">
                        <h5>نصائح لأسئلة أفضل</h5>
                        <p>• اجعل الخيارات متقاربة في الطول<br>
                        • تجنب "كل ما سبق" أو "لا شيء مما سبق"<br>
                        • اجعل الإجابة الخاطئة منطقية وليست واضحة الخطأ</p>
                    </div>
                </div>
            </section>
            
            <!-- True/False Section -->
            <section id="true-false" class="section">
                <h2 class="section-title">
                    <span class="emoji">✓✗</span>
                    أسئلة صح وخطأ
                </h2>
                
                <p style="font-size: 1.1rem; line-height: 2; color: #555; margin-bottom: 20px;">
                    أسئلة بسيطة تحتوي على عبارة يحدد الطالب صحتها أو خطأها.
                </p>
                
                <div class="steps">
                    <h5>📋 خطوات إضافة سؤال صح وخطأ:</h5>
                    
                    <div class="step">
                        <span class="step-number">1</span>
                        <div class="step-content">
                            <strong>اختر نوع السؤال: "صح وخطأ"</strong>
                            <span>سيظهر لك خياران فقط (صح / خطأ).</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">2</span>
                        <div class="step-content">
                            <strong>اكتب العبارة</strong>
                            <span>مثال: "الأرض كروية الشكل"</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">3</span>
                        <div class="step-content">
                            <strong>حدد الإجابة الصحيحة</strong>
                            <span>اختر "صح" أو "خطأ".</span>
                        </div>
                    </div>
                </div>
                
                <div class="preview-box">
                    <h5>👁️ معاينة شكل السؤال للطالب:</h5>
                    <div class="preview-content">
                        <p style="font-size: 1.2rem; margin-bottom: 20px; font-weight: bold;">
                            الأرض كروية الشكل
                        </p>
                        <div style="display: flex; gap: 20px; justify-content: center;">
                            <label style="display: flex; align-items: center; gap: 10px; padding: 15px 40px; background: #d4edda; border-radius: 15px; cursor: pointer; border: 2px solid #28a745;">
                                <span style="font-size: 2rem;">✓</span>
                                <span style="font-size: 1.2rem; font-weight: bold;">صح</span>
                            </label>
                            <label style="display: flex; align-items: center; gap: 10px; padding: 15px 40px; background: #f0f4f8; border-radius: 15px; cursor: pointer;">
                                <span style="font-size: 2rem;">✗</span>
                                <span style="font-size: 1.2rem; font-weight: bold;">خطأ</span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="tip-box warning">
                    <span class="tip-icon">⚠️</span>
                    <div class="tip-content">
                        <h5>تحذير</h5>
                        <p>تجنب العبارات التي تحتوي على "دائماً" أو "أبداً" لأنها غالباً ما تكون خاطئة، مما يجعل السؤال سهلاً جداً.</p>
                    </div>
                </div>
            </section>
            
            <!-- Fill in the Blank Section -->
            <section id="fill-blank" class="section">
                <h2 class="section-title">
                    <span class="emoji">📝</span>
                    أسئلة أكمل الفراغ (سحب وإفلات)
                </h2>
                
                <p style="font-size: 1.1rem; line-height: 2; color: #555; margin-bottom: 20px;">
                    أسئلة تفاعلية حيث يسحب الطالب الكلمات من بنك الكلمات ويضعها في الفراغات المناسبة.
                    يمكن إضافة عدة فقرات في سؤال واحد!
                </p>
                
                <div class="tip-box info">
                    <span class="tip-icon">💡</span>
                    <div class="tip-content">
                        <h5>مهم جداً</h5>
                        <p>استخدم <strong>_____</strong> (5 شرطات سفلية) لتحديد مكان الفراغ في الجملة.</p>
                    </div>
                </div>
                
                <div class="steps">
                    <h5>📋 خطوات إضافة سؤال أكمل الفراغ:</h5>
                    
                    <div class="step">
                        <span class="step-number">1</span>
                        <div class="step-content">
                            <strong>اختر نوع السؤال: "أكمل الفراغ (سحب وإفلات)"</strong>
                            <span>ستظهر حقول الكلمات والفقرات.</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">2</span>
                        <div class="step-content">
                            <strong>أدخل الكلمات المتاحة</strong>
                            <span>اكتب جميع الكلمات مفصولة بفاصلة (،) أو (,)</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">3</span>
                        <div class="step-content">
                            <strong>اكتب الفقرة الأولى</strong>
                            <span>اكتب الجملة واستخدم _____ لتحديد مكان الفراغ</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">4</span>
                        <div class="step-content">
                            <strong>أدخل الإجابة الصحيحة للفقرة</strong>
                            <span>اكتب الكلمة الصحيحة التي يجب وضعها في الفراغ</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">5</span>
                        <div class="step-content">
                            <strong>أضف فقرات إضافية (اختياري)</strong>
                            <span>اضغط "إضافة فقرة" لإضافة المزيد من الجمل</span>
                        </div>
                    </div>
                </div>
                
                <div class="example-box">
                    <div class="comment">// مثال على الكلمات المتاحة:</div>
                    القاهرة، الإسكندرية، السعودية، مصر، الأردن
                    <br><br>
                    <div class="comment">// مثال على الفقرة 1:</div>
                    عاصمة مصر هي <span class="highlight">_____</span>
                    <br>
                    <div class="comment">// الإجابة: القاهرة</div>
                    <br>
                    <div class="comment">// مثال على الفقرة 2:</div>
                    <span class="highlight">_____</span> من أجمل المدن الساحلية
                    <br>
                    <div class="comment">// الإجابة: الإسكندرية</div>
                </div>
                
                <div class="preview-box">
                    <h5>👁️ معاينة شكل السؤال للطالب:</h5>
                    <div class="fill-blank-visual">
                        <h5 style="margin-bottom: 15px;">📦 اسحب الكلمات إلى الفراغات المناسبة:</h5>
                        <div class="word-bank">
                            <div class="word-item">القاهرة</div>
                            <div class="word-item">الإسكندرية</div>
                            <div class="word-item">السعودية</div>
                            <div class="word-item">مصر</div>
                            <div class="word-item">الأردن</div>
                        </div>
                        <p style="color: #666; margin-bottom: 15px; font-size: 0.9rem;">
                            💡 للتراجع: اضغط على الكلمة في الفراغ لإرجاعها
                        </p>
                        <div class="blank-sentence">
                            عاصمة مصر هي <span class="blank-space"></span>
                        </div>
                        <div class="blank-sentence">
                            <span class="blank-space"></span> من أجمل المدن الساحلية
                        </div>
                    </div>
                </div>
                
                <div class="tip-box success">
                    <span class="tip-icon">✅</span>
                    <div class="tip-content">
                        <h5>نصائح مهمة</h5>
                        <p>• يمكنك إضافة كلمات زائدة للتمويه<br>
                        • الكلمات ستُخلط عشوائياً عند عرضها للطالب<br>
                        • يمكن للطالب التراجع عن إجابته بالضغط على الكلمة في الفراغ</p>
                    </div>
                </div>
            </section>
            
            <!-- Matching Section -->
            <section id="matching" class="section">
                <h2 class="section-title">
                    <span class="emoji">🔗</span>
                    أسئلة التوصيل
                </h2>
                
                <p style="font-size: 1.1rem; line-height: 2; color: #555; margin-bottom: 20px;">
                    أسئلة تحتوي على عمودين، يقوم الطالب بالتوصيل بين عناصر العمود الأول والعمود الثاني بالسحب والإفلات.
                </p>
                
                <div class="steps">
                    <h5>📋 خطوات إضافة سؤال توصيل:</h5>
                    
                    <div class="step">
                        <span class="step-number">1</span>
                        <div class="step-content">
                            <strong>اختر نوع السؤال: "وصّل بين العمودين"</strong>
                            <span>ستظهر حقول العمودين.</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">2</span>
                        <div class="step-content">
                            <strong>اكتب نص السؤال</strong>
                            <span>مثال: "وصّل بين الدولة وعاصمتها"</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">3</span>
                        <div class="step-content">
                            <strong>أدخل عناصر العمود الأول ومقابلاتها الصحيحة</strong>
                            <span>ضع كل عنصر في الحقل الأول، وإجابته الصحيحة في الحقل المقابل</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">4</span>
                        <div class="step-content">
                            <strong>أضف المزيد من الأزواج</strong>
                            <span>يمكنك إضافة حتى 6 أزواج للتوصيل</span>
                        </div>
                    </div>
                </div>
                
                <div class="tip-box info">
                    <span class="tip-icon">🔀</span>
                    <div class="tip-content">
                        <h5>ملاحظة مهمة</h5>
                        <p>أدخل الإجابات الصحيحة مقابل كل عنصر. عند عرض السؤال للطالب، سيتم خلط العمود الثاني عشوائياً.</p>
                    </div>
                </div>
                
                <div class="example-box">
                    <div class="comment">// مثال على إدخال البيانات:</div>
                    <br>
                    العنصر 1: السعودية  ↔  المقابل: الرياض
                    <br>
                    العنصر 2: مصر  ↔  المقابل: القاهرة
                    <br>
                    العنصر 3: الأردن  ↔  المقابل: عمّان
                    <br>
                    العنصر 4: لبنان  ↔  المقابل: بيروت
                </div>
                
                <div class="preview-box">
                    <h5>👁️ معاينة شكل السؤال للطالب:</h5>
                    <div class="matching-visual">
                        <div class="matching-column">
                            <h5>العمود الأول</h5>
                            <div class="matching-item">السعودية <span class="blank-space" style="width: 80px; display: inline-block;"></span></div>
                            <div class="matching-item">مصر <span class="blank-space" style="width: 80px; display: inline-block;"></span></div>
                            <div class="matching-item">الأردن <span class="blank-space" style="width: 80px; display: inline-block;"></span></div>
                            <div class="matching-item">لبنان <span class="blank-space" style="width: 80px; display: inline-block;"></span></div>
                        </div>
                        <div class="matching-arrows">⟷</div>
                        <div class="matching-column">
                            <h5>العمود الثاني (مخلوط)</h5>
                            <div class="matching-item" style="cursor: move; background: #e0e7ff;">القاهرة</div>
                            <div class="matching-item" style="cursor: move; background: #e0e7ff;">عمّان</div>
                            <div class="matching-item" style="cursor: move; background: #e0e7ff;">الرياض</div>
                            <div class="matching-item" style="cursor: move; background: #e0e7ff;">بيروت</div>
                        </div>
                    </div>
                    <p style="text-align: center; color: #666; margin-top: 15px;">
                        الطالب يسحب من العمود الثاني ويضع بجانب العنصر المناسب في العمود الأول
                    </p>
                </div>
            </section>
            
            <!-- Short Answer Section -->
            <section id="short-answer" class="section">
                <h2 class="section-title">
                    <span class="emoji">✍️</span>
                    أسئلة الإجابة القصيرة
                </h2>
                
                <p style="font-size: 1.1rem; line-height: 2; color: #555; margin-bottom: 20px;">
                    أسئلة يكتب فيها الطالب إجابة قصيرة (كلمة أو جملة قصيرة).
                    <strong>هذه الأسئلة تحتاج تصحيح يدوي من المعلم.</strong>
                </p>
                
                <div class="steps">
                    <h5>📋 خطوات إضافة سؤال إجابة قصيرة:</h5>
                    
                    <div class="step">
                        <span class="step-number">1</span>
                        <div class="step-content">
                            <strong>اختر نوع السؤال: "إجابة قصيرة"</strong>
                            <span>سيظهر حقل للإجابة النموذجية.</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">2</span>
                        <div class="step-content">
                            <strong>اكتب نص السؤال</strong>
                            <span>مثال: "ما هو العنصر الكيميائي الذي رمزه Fe؟"</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">3</span>
                        <div class="step-content">
                            <strong>اكتب الإجابة النموذجية</strong>
                            <span>هذه ستظهر للمعلم عند التصحيح للمساعدة. مثال: "الحديد"</span>
                        </div>
                    </div>
                </div>
                
                <div class="preview-box">
                    <h5>👁️ معاينة شكل السؤال للطالب:</h5>
                    <div class="preview-content">
                        <p style="font-size: 1.2rem; margin-bottom: 20px; font-weight: bold;">
                            ما هو العنصر الكيميائي الذي رمزه Fe؟
                        </p>
                        <input type="text" placeholder="اكتب إجابتك هنا..." style="width: 100%; padding: 15px; border: 2px solid #ddd; border-radius: 10px; font-size: 1.1rem;">
                    </div>
                </div>
                
                <div class="tip-box warning">
                    <span class="tip-icon">⚠️</span>
                    <div class="tip-content">
                        <h5>ملاحظة مهمة</h5>
                        <p>هذه الأسئلة لا تُصحح تلقائياً. ستظهر في صفحة النتائج بحالة "بانتظار التصحيح" ويجب على المعلم تصحيحها يدوياً ووضع الدرجة.</p>
                    </div>
                </div>
            </section>
            
            <!-- Essay Section -->
            <section id="essay" class="section">
                <h2 class="section-title">
                    <span class="emoji">📄</span>
                    أسئلة الإجابة المقالية
                </h2>
                
                <p style="font-size: 1.1rem; line-height: 2; color: #555; margin-bottom: 20px;">
                    أسئلة تحتاج إجابة طويلة ومفصلة.
                    <strong>هذه الأسئلة تحتاج تصحيح يدوي من المعلم.</strong>
                </p>
                
                <div class="steps">
                    <h5>📋 خطوات إضافة سؤال مقالي:</h5>
                    
                    <div class="step">
                        <span class="step-number">1</span>
                        <div class="step-content">
                            <strong>اختر نوع السؤال: "إجابة مقالية"</strong>
                            <span>سيظهر حقل للإجابة النموذجية.</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">2</span>
                        <div class="step-content">
                            <strong>اكتب نص السؤال</strong>
                            <span>مثال: "اشرح أهمية الماء في حياة الكائنات الحية"</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">3</span>
                        <div class="step-content">
                            <strong>اكتب الإجابة النموذجية</strong>
                            <span>اكتب إجابة مثالية تساعدك عند التصحيح.</span>
                        </div>
                    </div>
                </div>
                
                <div class="preview-box">
                    <h5>👁️ معاينة شكل السؤال للطالب:</h5>
                    <div class="preview-content">
                        <p style="font-size: 1.2rem; margin-bottom: 20px; font-weight: bold;">
                            اشرح أهمية الماء في حياة الكائنات الحية
                        </p>
                        <textarea placeholder="اكتب إجابتك هنا..." style="width: 100%; height: 200px; padding: 15px; border: 2px solid #ddd; border-radius: 10px; font-size: 1.1rem; resize: vertical;"></textarea>
                    </div>
                </div>
            </section>
            
            <!-- Images Section -->
            <section id="images" class="section">
                <h2 class="section-title">
                    <span class="emoji">🖼️</span>
                    إضافة صور للأسئلة
                </h2>
                
                <p style="font-size: 1.1rem; line-height: 2; color: #555; margin-bottom: 20px;">
                    يمكنك إرفاق صورة مع أي نوع من الأسئلة. مفيد جداً لأسئلة الرياضيات والعلوم والرسومات.
                </p>
                
                <div class="steps">
                    <h5>📋 خطوات إضافة صورة للسؤال:</h5>
                    
                    <div class="step">
                        <span class="step-number">1</span>
                        <div class="step-content">
                            <strong>اختر نوع السؤال</strong>
                            <span>اختر أي نوع من أنواع الأسئلة.</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">2</span>
                        <div class="step-content">
                            <strong>اضغط على منطقة رفع الصورة</strong>
                            <span>أو اسحب الصورة وأفلتها في المنطقة المحددة.</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">3</span>
                        <div class="step-content">
                            <strong>اختر الصورة من جهازك</strong>
                            <span>الأنواع المدعومة: PNG, JPG, GIF, WEBP (الحد الأقصى 5 ميجابايت)</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">4</span>
                        <div class="step-content">
                            <strong>ستظهر معاينة للصورة</strong>
                            <span>يمكنك حذفها وإعادة الرفع إذا أردت.</span>
                        </div>
                    </div>
                </div>
                
                <div class="tip-box success">
                    <span class="tip-icon">✅</span>
                    <div class="tip-content">
                        <h5>متى تستخدم الصور؟</h5>
                        <p>• معادلات رياضية معقدة<br>
                        • رسومات بيانية<br>
                        • صور علمية (خلايا، كائنات، ...)<br>
                        • خرائط جغرافية<br>
                        • أي محتوى يصعب كتابته نصياً</p>
                    </div>
                </div>
            </section>
            
            <!-- Exams Management Section -->
            <section id="exams" class="section">
                <h2 class="section-title">
                    <span class="emoji">📋</span>
                    إدارة الاختبارات
                </h2>
                
                <p style="font-size: 1.1rem; line-height: 2; color: #555; margin-bottom: 20px;">
                    كل مادة يمكن أن تحتوي على عدة اختبارات (فترة أولى، فترة ثانية، نهائي، ...).
                </p>
                
                <table class="guide-table">
                    <thead>
                        <tr>
                            <th>الإعداد</th>
                            <th>الوصف</th>
                            <th>مثال</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>اسم الاختبار</strong></td>
                            <td>اسم وصفي للاختبار</td>
                            <td>اختبار الفترة الأولى</td>
                        </tr>
                        <tr>
                            <td><strong>الدرجة الكلية</strong></td>
                            <td>مجموع درجات الاختبار</td>
                            <td>20 درجة</td>
                        </tr>
                        <tr>
                            <td><strong>عدد الأسئلة</strong></td>
                            <td>كم سؤال يظهر للطالب</td>
                            <td>10 أسئلة</td>
                        </tr>
                        <tr>
                            <td><strong>الوقت المحدد</strong></td>
                            <td>المدة بالدقائق (اختياري)</td>
                            <td>30 دقيقة</td>
                        </tr>
                        <tr>
                            <td><strong>درجة النجاح</strong></td>
                            <td>الحد الأدنى للنجاح</td>
                            <td>60%</td>
                        </tr>
                    </tbody>
                </table>
                
                <div class="tip-box info">
                    <span class="tip-icon">📊</span>
                    <div class="tip-content">
                        <h5>التوزيع التلقائي للدرجات</h5>
                        <p>إذا حددت الدرجة الكلية = 20 وعدد الأسئلة = 5، سيكون كل سؤال من 4 درجات تلقائياً.</p>
                    </div>
                </div>
            </section>
            
            <!-- Results Section -->
            <section id="results" class="section">
                <h2 class="section-title">
                    <span class="emoji">📊</span>
                    النتائج والتحليل
                </h2>
                
                <p style="font-size: 1.1rem; line-height: 2; color: #555; margin-bottom: 20px;">
                    يمكنك متابعة نتائج الطلاب وتحليل أدائهم من صفحة النتائج.
                </p>
                
                <div class="steps">
                    <h5>📋 ما يمكنك فعله في صفحة النتائج:</h5>
                    
                    <div class="step">
                        <span class="step-number">1</span>
                        <div class="step-content">
                            <strong>عرض جميع النتائج</strong>
                            <span>قائمة بجميع الطلاب الذين أدوا الاختبار مع درجاتهم.</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">2</span>
                        <div class="step-content">
                            <strong>عرض تفاصيل إجابات الطالب</strong>
                            <span>اضغط "تفاصيل" لرؤية كل سؤال وإجابة الطالب والإجابة الصحيحة.</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">3</span>
                        <div class="step-content">
                            <strong>تصحيح الأسئلة المقالية</strong>
                            <span>الأسئلة التي تحتاج تصحيح يدوي ستظهر بزر "تصحيح".</span>
                        </div>
                    </div>
                    
                    <div class="step">
                        <span class="step-number">4</span>
                        <div class="step-content">
                            <strong>تصدير النتائج</strong>
                            <span>تحميل ملف Excel أو PDF مع تحليل شامل ورسوم بيانية.</span>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- FAQ Section -->
            <section id="faq" class="section">
                <h2 class="section-title">
                    <span class="emoji">❓</span>
                    الأسئلة الشائعة
                </h2>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFaq(this)">
                        <span>كيف أنشئ اختباراً جديداً؟</span>
                        <span class="arrow">▼</span>
                    </div>
                    <div class="faq-answer">
                        <p>1. اذهب للوحة التحكم → تبويب "المواد"<br>
                        2. أنشئ مادة جديدة أو اختر مادة موجودة<br>
                        3. اذهب لتبويب "الاختبارات" وأضف اختبار جديد<br>
                        4. اذهب لتبويب "الأسئلة" وأضف أسئلة للاختبار</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFaq(this)">
                        <span>كيف يبدأ الطلاب الاختبار؟</span>
                        <span class="arrow">▼</span>
                    </div>
                    <div class="faq-answer">
                        <p>1. من الصفحة الرئيسية، اختر الاختبار<br>
                        2. سيظهر رمز QR Code<br>
                        3. الطالب يمسح الرمز بكاميرا هاتفه<br>
                        4. أو يمكنك نسخ الرابط وإرساله للطلاب</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFaq(this)">
                        <span>هل يمكن للطالب إعادة الاختبار؟</span>
                        <span class="arrow">▼</span>
                    </div>
                    <div class="faq-answer">
                        <p>بشكل افتراضي، لا يمكن للطالب إعادة الاختبار بنفس الاسم والفصل. إذا حاول سيظهر له رسالة "لقد أجبت على هذا الاختبار مسبقاً".</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFaq(this)">
                        <span>هل الأسئلة تظهر بنفس الترتيب لجميع الطلاب؟</span>
                        <span class="arrow">▼</span>
                    </div>
                    <div class="faq-answer">
                        <p>لا، الأسئلة تُخلط عشوائياً لكل طالب. كما أن الخيارات في أسئلة الاختيار من متعدد تُخلط أيضاً.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFaq(this)">
                        <span>ماذا يعني "بانتظار التصحيح"؟</span>
                        <span class="arrow">▼</span>
                    </div>
                    <div class="faq-answer">
                        <p>يعني أن الاختبار يحتوي على أسئلة مقالية أو إجابة قصيرة تحتاج تصحيح يدوي من المعلم. اذهب لصفحة النتائج واضغط "تصحيح" لوضع الدرجة.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question" onclick="toggleFaq(this)">
                        <span>كيف أستخدم علامة الفراغ _____؟</span>
                        <span class="arrow">▼</span>
                    </div>
                    <div class="faq-answer">
                        <p>استخدم 5 شرطات سفلية متتالية (<strong>_____</strong>) في أي مكان تريد وضع فراغ فيه. مثال:<br>
                        "عاصمة مصر هي _____"</p>
                    </div>
                </div>
            </section>
            
        </main>
    </div>
    
    <script>
        // Show section
        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
            // Show selected section
            document.getElementById(sectionId).classList.add('active');
            
            // Update nav
            document.querySelectorAll('.sidebar-nav a').forEach(a => a.classList.remove('active'));
            document.querySelector(`[href="#${sectionId}"]`).classList.add('active');
            
            // Scroll to top of content
            document.querySelector('.main-content').scrollIntoView({ behavior: 'smooth' });
        }
        
        // Toggle FAQ
        function toggleFaq(element) {
            const item = element.parentElement;
            item.classList.toggle('open');
        }
        
        // Handle hash in URL
        window.addEventListener('load', function() {
            const hash = window.location.hash.replace('#', '');
            if (hash) {
                showSection(hash);
            }
        });
    </script>
</body>
</html>
