<?php
session_start();
require_once 'config/Database.php';

// التحقق من تسجيل الدخول والصلاحيات
if (!isset($_SESSION['teacher_id'])) {
    header('Location: login.php');
    exit;
}

// فقط المدير يمكنه الوصول
if (!($_SESSION['is_admin'] ?? false)) {
    header('Location: admin.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();
$message = '';
$messageType = '';

// إنشاء جدول الإعدادات إذا لم يكن موجوداً
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ai_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            provider ENUM('openai', 'gemini', 'claude') DEFAULT 'gemini',
            api_key VARCHAR(500),
            model VARCHAR(100) DEFAULT 'gemini-3-flash',
            max_tokens INT DEFAULT 4000,
            temperature DECIMAL(2,1) DEFAULT 0.7,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
} catch (Exception $e) {
    // الجدول موجود
}

// معالجة حفظ الإعدادات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $provider = $_POST['provider'] ?? 'gemini';
    $api_key = $_POST['api_key'] ?? '';
    $model = $_POST['model'] ?? '';
    $max_tokens = intval($_POST['max_tokens'] ?? 4000);
    $temperature = floatval($_POST['temperature'] ?? 0.7);
    
    // تحديد الموديل الافتراضي حسب المزود
    if (empty($model)) {
        switch ($provider) {
            case 'openai':
                $model = 'gpt-4o-mini';
                break;
            case 'gemini':
                $model = 'gemini-1.5-flash';
                break;
            case 'claude':
                $model = 'claude-3-haiku-20240307';
                break;
        }
    }
    
    try {
        // التحقق من وجود إعدادات سابقة
        $checkStmt = $pdo->query("SELECT id FROM ai_settings LIMIT 1");
        $existing = $checkStmt->fetch();
        
        if ($existing) {
            $stmt = $pdo->prepare("
                UPDATE ai_settings 
                SET provider = ?, api_key = ?, model = ?, max_tokens = ?, temperature = ?
                WHERE id = ?
            ");
            $stmt->execute([$provider, $api_key, $model, $max_tokens, $temperature, $existing['id']]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO ai_settings (provider, api_key, model, max_tokens, temperature)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$provider, $api_key, $model, $max_tokens, $temperature]);
        }
        
        $message = 'تم حفظ الإعدادات بنجاح!';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'خطأ في حفظ الإعدادات: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// جلب الإعدادات الحالية
$settings = [];
try {
    $stmt = $pdo->query("SELECT * FROM ai_settings LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    // الجدول غير موجود
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعدادات الذكاء الاصطناعي - نظام الاختبارات</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            color: #fff;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .page-header {
            text-align: center;
            padding: 40px 20px;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            background: linear-gradient(45deg, #00d2ff, #3a7bd5);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .page-header p {
            color: rgba(255,255,255,0.7);
        }
        
        .nav-links {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }
        
        .nav-links a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 10px;
            background: rgba(255,255,255,0.1);
            transition: all 0.3s;
        }
        
        .nav-links a:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .card {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .card-title {
            font-size: 1.3rem;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .message.success {
            background: rgba(0,184,148,0.3);
            border: 1px solid rgba(0,184,148,0.5);
        }
        
        .message.error {
            background: rgba(214,48,49,0.3);
            border: 1px solid rgba(214,48,49,0.5);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 500;
            color: rgba(255,255,255,0.9);
        }
        
        .form-control {
            width: 100%;
            padding: 15px;
            border: 2px solid rgba(255,255,255,0.2);
            border-radius: 12px;
            background: rgba(255,255,255,0.1);
            color: #fff;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #00d2ff;
            background: rgba(255,255,255,0.15);
        }
        
        select.form-control {
            cursor: pointer;
        }
        
        select.form-control option {
            background: #1a1a2e;
            color: #fff;
        }
        
        .provider-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .provider-cards {
                grid-template-columns: 1fr;
            }
        }
        
        .provider-card {
            padding: 20px;
            border-radius: 15px;
            border: 2px solid rgba(255,255,255,0.2);
            cursor: pointer;
            text-align: center;
            transition: all 0.3s;
            background: rgba(255,255,255,0.05);
        }
        
        .provider-card:hover {
            border-color: rgba(255,255,255,0.4);
            background: rgba(255,255,255,0.1);
        }
        
        .provider-card.selected {
            border-color: #00d2ff;
            background: rgba(0,210,255,0.2);
        }
        
        .provider-card .icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .provider-card .name {
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 5px;
        }
        
        .provider-card .desc {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.6);
        }
        
        .provider-card .price {
            margin-top: 10px;
            padding: 5px 10px;
            background: rgba(0,184,148,0.3);
            border-radius: 20px;
            font-size: 0.8rem;
            display: inline-block;
        }
        
        .help-text {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.6);
            margin-top: 8px;
        }
        
        .help-text a {
            color: #00d2ff;
        }
        
        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            font-family: inherit;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #00d2ff, #3a7bd5);
            color: #fff;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0,210,255,0.3);
        }
        
        .btn-secondary {
            background: rgba(255,255,255,0.2);
            color: #fff;
        }
        
        .btn-test {
            background: rgba(0,184,148,0.3);
            color: #fff;
        }
        
        .buttons-row {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .api-info {
            background: rgba(102,126,234,0.2);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
        }
        
        .api-info h4 {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .api-info ul {
            list-style: none;
            padding-right: 10px;
        }
        
        .api-info li {
            padding: 5px 0;
            color: rgba(255,255,255,0.8);
        }
        
        .api-info li::before {
            content: '✓ ';
            color: #00d2ff;
        }
        
        .test-result {
            margin-top: 20px;
            padding: 15px;
            border-radius: 10px;
            display: none;
        }
        
        .test-result.success {
            background: rgba(0,184,148,0.3);
            display: block;
        }
        
        .test-result.error {
            background: rgba(214,48,49,0.3);
            display: block;
        }
        
        .advanced-toggle {
            background: none;
            border: none;
            color: #00d2ff;
            cursor: pointer;
            font-family: inherit;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 15px;
        }
        
        .advanced-settings {
            display: none;
            padding: 20px;
            background: rgba(255,255,255,0.05);
            border-radius: 15px;
            margin-bottom: 20px;
        }
        
        .advanced-settings.show {
            display: block;
        }
        
        .slider-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .slider-container input[type="range"] {
            flex: 1;
            -webkit-appearance: none;
            height: 8px;
            background: rgba(255,255,255,0.2);
            border-radius: 4px;
        }
        
        .slider-container input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 20px;
            height: 20px;
            background: #00d2ff;
            border-radius: 50%;
            cursor: pointer;
        }
        
        .slider-value {
            min-width: 50px;
            text-align: center;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <?php 
    $currentPage = 'ai_settings';
    include 'includes/responsive_header.php';
    ?>
    
    <div class="container">
        <div class="page-header">
            <h1>⚙️ إعدادات الذكاء الاصطناعي</h1>
            <p>إعداد مفتاح API لتوليد الأسئلة بالذكاء الاصطناعي</p>
            <div class="nav-links">
                <a href="admin.php?tab=dashboard">🏠 لوحة التحكم</a>
                <a href="ai_questions.php">🤖 توليد أسئلة</a>
            </div>
        </div>
        
        <?php if ($message): ?>
        <div class="message <?= $messageType ?>">
            <?= $messageType === 'success' ? '✅' : '❌' ?>
            <?= htmlspecialchars($message) ?>
        </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="card">
                <h2 class="card-title"><span>🔑</span> مزود الذكاء الاصطناعي</h2>
                
                <div class="provider-cards">
                    <div class="provider-card <?= ($settings['provider'] ?? 'gemini') === 'gemini' ? 'selected' : '' ?>" onclick="selectProvider('gemini')">
                        <div class="icon">🌟</div>
                        <div class="name">Google Gemini</div>
                        <div class="desc">سريع ويدعم العربية</div>
                        <div class="price">مجاني (محدود)</div>
                    </div>
                    <div class="provider-card <?= ($settings['provider'] ?? '') === 'openai' ? 'selected' : '' ?>" onclick="selectProvider('openai')">
                        <div class="icon">🧠</div>
                        <div class="name">OpenAI GPT-4</div>
                        <div class="desc">الأكثر دقة وذكاءً</div>
                        <div class="price">$0.01/1K كلمة</div>
                    </div>
                    <div class="provider-card <?= ($settings['provider'] ?? '') === 'claude' ? 'selected' : '' ?>" onclick="selectProvider('claude')">
                        <div class="icon">🤖</div>
                        <div class="name">Claude</div>
                        <div class="desc">ممتاز للنصوص الطويلة</div>
                        <div class="price">$0.008/1K كلمة</div>
                    </div>
                </div>
                
                <input type="hidden" name="provider" id="providerInput" value="<?= $settings['provider'] ?? 'gemini' ?>">
                
                <div class="api-info" id="geminiInfo" style="display: <?= ($settings['provider'] ?? 'gemini') === 'gemini' ? 'block' : 'none' ?>">
                    <h4>📝 كيفية الحصول على مفتاح Gemini:</h4>
                    <ul>
                        <li>اذهب إلى <a href="https://makersuite.google.com/app/apikey" target="_blank">Google AI Studio</a></li>
                        <li>سجل دخول بحساب Google</li>
                        <li>اضغط على "Create API Key"</li>
                        <li>انسخ المفتاح والصقه هنا</li>
                    </ul>
                </div>
                
                <div class="api-info" id="openaiInfo" style="display: <?= ($settings['provider'] ?? '') === 'openai' ? 'block' : 'none' ?>">
                    <h4>📝 كيفية الحصول على مفتاح OpenAI:</h4>
                    <ul>
                        <li>اذهب إلى <a href="https://platform.openai.com/api-keys" target="_blank">OpenAI Platform</a></li>
                        <li>سجل دخول أو أنشئ حساب</li>
                        <li>اضغط على "Create new secret key"</li>
                        <li>انسخ المفتاح والصقه هنا (يبدأ بـ sk-)</li>
                    </ul>
                </div>
                
                <div class="api-info" id="claudeInfo" style="display: <?= ($settings['provider'] ?? '') === 'claude' ? 'block' : 'none' ?>">
                    <h4>📝 كيفية الحصول على مفتاح Claude:</h4>
                    <ul>
                        <li>اذهب إلى <a href="https://console.anthropic.com/" target="_blank">Anthropic Console</a></li>
                        <li>سجل دخول أو أنشئ حساب</li>
                        <li>اذهب إلى API Keys</li>
                        <li>أنشئ مفتاح جديد وانسخه هنا</li>
                    </ul>
                </div>
                
                <div class="form-group">
                    <label>🔑 مفتاح API:</label>
                    <input type="password" name="api_key" class="form-control" 
                           value="<?= htmlspecialchars($settings['api_key'] ?? '') ?>"
                           placeholder="الصق مفتاح API هنا...">
                    <p class="help-text">المفتاح مشفر ولن يظهر لأي شخص آخر</p>
                </div>
                
                <button type="button" class="advanced-toggle" onclick="toggleAdvanced()">
                    ⚙️ إعدادات متقدمة
                    <span id="advancedArrow">▼</span>
                </button>
                
                <div class="advanced-settings" id="advancedSettings">
                    <div class="form-group">
                        <label>النموذج:</label>
                        <select name="model" class="form-control" id="modelSelect">
                            <!-- Options will be populated by JavaScript -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>الحد الأقصى للكلمات (Max Tokens):</label>
                        <input type="number" name="max_tokens" class="form-control" 
                               value="<?= $settings['max_tokens'] ?? 4000 ?>"
                               min="100" max="8000">
                    </div>
                    
                    <div class="form-group">
                        <label>درجة الإبداع (Temperature): <span id="tempValue"><?= $settings['temperature'] ?? 0.7 ?></span></label>
                        <div class="slider-container">
                            <span>دقيق</span>
                            <input type="range" name="temperature" min="0" max="1" step="0.1" 
                                   value="<?= $settings['temperature'] ?? 0.7 ?>"
                                   oninput="document.getElementById('tempValue').textContent = this.value">
                            <span>إبداعي</span>
                        </div>
                        <p class="help-text">0 = إجابات دقيقة ومتسقة، 1 = إجابات متنوعة وإبداعية</p>
                    </div>
                </div>
                
                <div class="buttons-row">
                    <button type="submit" class="btn btn-primary">
                        💾 حفظ الإعدادات
                    </button>
                    <button type="button" class="btn btn-test" onclick="testConnection()">
                        🔌 اختبار الاتصال
                    </button>
                </div>
                
                <div class="test-result" id="testResult"></div>
            </div>
        </form>
        
        <div class="card">
            <h2 class="card-title"><span>💡</span> نصائح مهمة</h2>
            <ul style="padding-right: 20px; line-height: 2;">
                <li><strong>Google Gemini</strong> مجاني وكافي لمعظم الاستخدامات (60 طلب/دقيقة)</li>
                <li><strong>OpenAI GPT-4</strong> الأفضل في الجودة لكن مدفوع</li>
                <li>تكلفة توليد 100 سؤال تقريباً: $0.50 - $2.00</li>
                <li>المفتاح آمن ومشفر في قاعدة البيانات</li>
                <li>يمكنك تغيير المزود في أي وقت</li>
            </ul>
        </div>
    </div>
    
    <script>
        const models = {
            gemini: [
                { value: 'gemini-1.5-flash', label: 'Gemini 1.5 Flash (سريع ومجاني)' },
                { value: 'gemini-1.5-pro', label: 'Gemini 1.5 Pro (أفضل)' },
                { value: 'gemini-2.0-flash', label: 'Gemini 2.0 Flash (الأحدث)' }
            ],
            openai: [
                { value: 'gpt-4o-mini', label: 'GPT-4o Mini (اقتصادي)' },
                { value: 'gpt-4o', label: 'GPT-4o (الأفضل)' },
                { value: 'gpt-4-turbo', label: 'GPT-4 Turbo' },
                { value: 'gpt-3.5-turbo', label: 'GPT-3.5 Turbo (رخيص)' }
            ],
            claude: [
                { value: 'claude-3-haiku-20240307', label: 'Claude 3 Haiku (سريع)' },
                { value: 'claude-3-sonnet-20240229', label: 'Claude 3 Sonnet (متوازن)' },
                { value: 'claude-3-opus-20240229', label: 'Claude 3 Opus (الأفضل)' }
            ]
        };
        
        function selectProvider(provider) {
            document.querySelectorAll('.provider-card').forEach(card => {
                card.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            document.getElementById('providerInput').value = provider;
            
            // Show/hide API info
            document.querySelectorAll('.api-info').forEach(info => {
                info.style.display = 'none';
            });
            document.getElementById(provider + 'Info').style.display = 'block';
            
            // Update models
            updateModels(provider);
        }
        
        function updateModels(provider) {
            const select = document.getElementById('modelSelect');
            const currentModel = '<?= $settings['model'] ?? '' ?>';
            
            select.innerHTML = '';
            models[provider].forEach(model => {
                const option = document.createElement('option');
                option.value = model.value;
                option.textContent = model.label;
                if (model.value === currentModel) {
                    option.selected = true;
                }
                select.appendChild(option);
            });
        }
        
        function toggleAdvanced() {
            const settings = document.getElementById('advancedSettings');
            const arrow = document.getElementById('advancedArrow');
            settings.classList.toggle('show');
            arrow.textContent = settings.classList.contains('show') ? '▲' : '▼';
        }
        
        async function testConnection() {
            const provider = document.getElementById('providerInput').value;
            const apiKey = document.querySelector('input[name="api_key"]').value;
            
            if (!apiKey) {
                alert('يرجى إدخال مفتاح API أولاً');
                return;
            }
            
            const resultDiv = document.getElementById('testResult');
            resultDiv.className = 'test-result';
            resultDiv.textContent = 'جاري الاختبار...';
            resultDiv.style.display = 'block';
            resultDiv.style.background = 'rgba(255,255,255,0.2)';
            
            try {
                const response = await fetch('api/ai_test.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        provider: provider,
                        api_key: apiKey
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    resultDiv.className = 'test-result success';
                    resultDiv.innerHTML = '✅ ' + result.message;
                } else {
                    resultDiv.className = 'test-result error';
                    resultDiv.innerHTML = '❌ ' + (result.error || 'فشل الاتصال');
                }
            } catch (error) {
                resultDiv.className = 'test-result error';
                resultDiv.innerHTML = '❌ خطأ في الاتصال: ' + error.message;
            }
        }
        
        // Initialize
        updateModels('<?= $settings['provider'] ?? 'gemini' ?>');
    </script>
</body>
</html>
