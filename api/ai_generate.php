<?php
/**
 * API توليد الأسئلة بالذكاء الاصطناعي
 * يدعم: Google Gemini, OpenAI, Claude
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

// تسجيل الأخطاء للتشخيص
ini_set('display_errors', 0);
error_reporting(E_ALL);

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(['success' => false, 'error' => 'يجب تسجيل الدخول أولاً']);
    exit;
}

require_once __DIR__ . '/../config/Database.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'خطأ في الاتصال بقاعدة البيانات']);
    exit;
}

// جلب إعدادات AI
$settings = [];
try {
    $stmt = $pdo->query("SELECT * FROM ai_settings WHERE id = 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    // جدول غير موجود
}

$provider = $settings['provider'] ?? 'gemini';
$apiKey = $settings['api_key'] ?? '';
$model = $settings['model'] ?? 'gemini-2.5-flash';

if (empty($apiKey)) {
    echo json_encode(['success' => false, 'error' => 'يرجى إعداد مفتاح API أولاً من إعدادات الذكاء الاصطناعي']);
    exit;
}

// قراءة البيانات
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'لم يتم استلام بيانات']);
    exit;
}

// ===== قراءة البيانات من JavaScript =====
$content = $input['content'] ?? '';
$fileData = $input['file'] ?? null;      // ملف PDF/DOC
$imageData = $input['image'] ?? null;    // صورة
$numQuestions = intval($input['question_count'] ?? $input['num_questions'] ?? 10);
$difficulty = $input['difficulty'] ?? 'medium';
$questionTypes = $input['question_types'] ?? ['multiple_choice'];
$additionalInstructions = $input['additional_instructions'] ?? '';
$examId = $input['exam_id'] ?? null;

// تحديد نوع المحتوى والبيانات
$contentType = 'text';
$base64Data = null;
$mimeType = null;

if ($imageData && isset($imageData['data'])) {
    $contentType = 'image';
    $base64Data = $imageData['data'];
    $mimeType = $imageData['type'] ?? 'image/jpeg';
} elseif ($fileData && isset($fileData['data'])) {
    $contentType = 'file';
    $base64Data = $fileData['data'];
    $mimeType = $fileData['type'] ?? 'application/pdf';
}

// التحقق من وجود محتوى
if (empty($content) && empty($base64Data)) {
    echo json_encode(['success' => false, 'error' => 'يرجى إدخال محتوى أو رفع ملف']);
    exit;
}

// تحويل مستوى الصعوبة للعربية
$difficultyArabic = [
    'easy' => 'سهل',
    'medium' => 'متوسط',
    'hard' => 'صعب',
    'mixed' => 'متنوع'
];

// تحويل أنواع الأسئلة للعربية
$questionTypesArabic = [
    'multiple_choice' => 'اختيار من متعدد (4 خيارات: أ، ب، ج، د)',
    'true_false' => 'صح وخطأ',
    'fill_blank' => 'أكمل الفراغات (سحب وإفلات) - يجب أن يحتوي على عدة فقرات وكلمات للسحب',
    'short_answer' => 'إجابة قصيرة'
];

$typesText = '';
foreach ($questionTypes as $type) {
    if (isset($questionTypesArabic[$type])) {
        $typesText .= "- " . $questionTypesArabic[$type] . "\n";
    }
}

// إذا كان هناك ملف بدون نص، أضف تعليمات لقراءة الملف
$contentText = $content;
if (empty($content) && !empty($base64Data)) {
    if ($contentType === 'image') {
        $contentText = "اقرأ النص الموجود في الصورة المرفقة وأنشئ أسئلة منه.";
    } else {
        $contentText = "اقرأ محتوى الملف المرفق وأنشئ أسئلة منه.";
    }
}

// بناء التعليمات للذكاء الاصطناعي
$prompt = "أنت مساعد تعليمي متخصص في إنشاء أسئلة الاختبارات باللغة العربية.

المطلوب: إنشاء {$numQuestions} سؤال من المحتوى التالي.

مستوى الصعوبة: " . ($difficultyArabic[$difficulty] ?? 'متوسط') . "

أنواع الأسئلة المطلوبة:
{$typesText}

" . ($additionalInstructions ? "تعليمات إضافية: {$additionalInstructions}\n\n" : "") . "

المحتوى:
---
{$contentText}
---

يجب إرجاع الأسئلة بتنسيق JSON فقط بدون أي نص إضافي، بالشكل التالي:
{
    \"questions\": [
        {
            \"type\": \"multiple_choice\",
            \"question\": \"نص السؤال\",
            \"options\": [\"الخيار أ\", \"الخيار ب\", \"الخيار ج\", \"الخيار د\"],
            \"correct_answer\": \"A\",
            \"explanation\": \"شرح مختصر للإجابة الصحيحة\"
        },
        {
            \"type\": \"true_false\",
            \"question\": \"نص السؤال\",
            \"correct_answer\": \"true\",
            \"explanation\": \"شرح\"
        },
        {
            \"type\": \"fill_blank\",
            \"question\": \"أكمل الفراغات التالية بسحب الكلمة المناسبة إلى الفراغ:\",
            \"words\": [\"الكلمة1\", \"الكلمة2\", \"الكلمة3\", \"الكلمة4\", \"كلمة_تمويه1\", \"كلمة_تمويه2\"],
            \"paragraphs\": [
                {\"text\": \"الجملة الأولى مع _____ في المكان المناسب.\", \"answer\": \"الكلمة1\"},
                {\"text\": \"الجملة الثانية تحتوي على _____ هنا.\", \"answer\": \"الكلمة2\"},
                {\"text\": \"وفي الجملة الثالثة نضع _____ للإكمال.\", \"answer\": \"الكلمة3\"},
                {\"text\": \"أما الجملة الرابعة فتحتاج _____ لتكتمل.\", \"answer\": \"الكلمة4\"}
            ],
            \"explanation\": \"شرح مختصر\"
        },
        {
            \"type\": \"short_answer\",
            \"question\": \"السؤال\",
            \"correct_answer\": \"الإجابة النموذجية\",
            \"explanation\": \"شرح\"
        }
    ]
}

ملاحظات مهمة:
- أرجع JSON فقط بدون أي نص قبله أو بعده
- لا تستخدم markdown أو code blocks
- correct_answer للاختيار من متعدد يكون: A أو B أو C أو D
- correct_answer لصح وخطأ يكون: true أو false
- لأسئلة أكمل الفراغات (fill_blank):
  * يجب أن يكون السؤال الرئيسي: \"أكمل الفراغات التالية بسحب الكلمة المناسبة إلى الفراغ:\"
  * words: مصفوفة تحتوي على الكلمات الصحيحة + كلمات تمويه إضافية (غير مرتبة)
  * paragraphs: مصفوفة من الفقرات، كل فقرة تحتوي على text (النص مع _____ للفراغ) و answer (الإجابة الصحيحة)
  * يجب أن يكون عدد الفقرات 3-5 فقرات على الأقل
  * أضف 2-3 كلمات تمويه إضافية في مصفوفة words
- تأكد أن الأسئلة متنوعة وتغطي المحتوى بشكل جيد";

// استدعاء API حسب المزود
$result = null;

switch ($provider) {
    case 'gemini':
        $result = callGeminiAPI($apiKey, $model, $prompt, $base64Data, $mimeType, $contentType);
        break;
    case 'openai':
        $result = callOpenAIAPI($apiKey, $model, $prompt, $base64Data, $mimeType, $contentType);
        break;
    case 'claude':
        $result = callClaudeAPI($apiKey, $model, $prompt);
        break;
    default:
        echo json_encode(['success' => false, 'error' => 'مزود AI غير مدعوم']);
        exit;
}

if ($result['success']) {
    echo json_encode([
        'success' => true,
        'questions' => $result['questions'],
        'model_used' => $result['model_used'] ?? $model
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => $result['error'],
        'debug' => $result['debug'] ?? null
    ]);
}

/**
 * استدعاء Google Gemini API
 */
function callGeminiAPI($apiKey, $model, $prompt, $base64Data = null, $mimeType = null, $contentType = 'text') {
    // النماذج المفضلة بالترتيب
    $preferredModels = [
        'gemini-2.5-flash',
        'gemini-2.5-pro',
        'gemini-2.0-flash',
        'gemini-2.0-flash-001',
        'gemini-1.5-flash',
        'gemini-1.5-pro'
    ];
    
    // جلب النماذج المتاحة
    $availableModels = getAvailableGeminiModels($apiKey);
    
    // دمج القوائم - النماذج المتاحة أولاً
    $modelsToTry = [];
    foreach ($preferredModels as $m) {
        if (in_array($m, $availableModels)) {
            $modelsToTry[] = $m;
        }
    }
    // إضافة أي نماذج أخرى من القائمة المتاحة
    foreach ($availableModels as $m) {
        if (!in_array($m, $modelsToTry) && strpos($m, 'gemini') === 0) {
            $modelsToTry[] = $m;
        }
    }
    
    if (empty($modelsToTry)) {
        $modelsToTry = $preferredModels;
    }
    
    $errors = [];
    
    foreach ($modelsToTry as $currentModel) {
        foreach (['v1beta', 'v1'] as $version) {
            $url = "https://generativelanguage.googleapis.com/{$version}/models/{$currentModel}:generateContent?key={$apiKey}";
            
            // بناء الطلب
            $parts = [];
            
            // إضافة النص
            $parts[] = ['text' => $prompt];
            
            // إضافة الملف/الصورة إذا وجد
            if ($base64Data && $contentType !== 'text') {
                // تنظيف base64
                $cleanBase64 = $base64Data;
                if (strpos($cleanBase64, ',') !== false) {
                    $cleanBase64 = explode(',', $cleanBase64)[1];
                }
                $cleanBase64 = preg_replace('/\s+/', '', $cleanBase64);
                
                // تحديد MIME type
                $mime = $mimeType ?: 'image/jpeg';
                if (strpos($mime, '/') === false) {
                    if ($contentType === 'image') {
                        $mime = 'image/jpeg';
                    } elseif ($contentType === 'file') {
                        $mime = 'application/pdf';
                    }
                }
                
                $parts[] = [
                    'inlineData' => [
                        'mimeType' => $mime,
                        'data' => $cleanBase64
                    ]
                ];
            }
            
            $requestData = [
                'contents' => [
                    [
                        'parts' => $parts
                    ]
                ],
                'generationConfig' => [
                    'temperature' => 0.7,
                    'maxOutputTokens' => 8192,
                    'topP' => 0.95
                ]
            ];
            
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($requestData),
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json'
                ],
                CURLOPT_TIMEOUT => 180,
                CURLOPT_CONNECTTIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($curlError) {
                $errors[] = "{$currentModel} ({$version}): cURL error - {$curlError}";
                continue;
            }
            
            if ($httpCode !== 200) {
                $errorData = json_decode($response, true);
                $errorMsg = $errorData['error']['message'] ?? "HTTP {$httpCode}";
                $errors[] = "{$currentModel} ({$version}): {$errorMsg}";
                continue;
            }
            
            $data = json_decode($response, true);
            
            if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                $errors[] = "{$currentModel} ({$version}): لا يوجد نص في الرد";
                continue;
            }
            
            $text = $data['candidates'][0]['content']['parts'][0]['text'];
            
            // استخراج JSON من الرد
            $questions = parseQuestionsFromResponse($text);
            
            if ($questions) {
                return [
                    'success' => true,
                    'questions' => $questions,
                    'model_used' => $currentModel
                ];
            } else {
                $errors[] = "{$currentModel} ({$version}): فشل في تحليل JSON - النص: " . substr($text, 0, 200);
            }
        }
    }
    
    return [
        'success' => false,
        'error' => 'فشل الاتصال بجميع النماذج',
        'debug' => $errors
    ];
}

/**
 * جلب قائمة النماذج المتاحة
 */
function getAvailableGeminiModels($apiKey) {
    $url = "https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}";
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        return [];
    }
    
    $data = json_decode($response, true);
    $models = [];
    
    if (isset($data['models'])) {
        foreach ($data['models'] as $model) {
            $name = str_replace('models/', '', $model['name']);
            // فقط النماذج التي تدعم generateContent
            if (isset($model['supportedGenerationMethods']) && 
                in_array('generateContent', $model['supportedGenerationMethods'])) {
                $models[] = $name;
            }
        }
    }
    
    return $models;
}

/**
 * استخراج الأسئلة من رد الذكاء الاصطناعي
 */
function parseQuestionsFromResponse($text) {
    // تنظيف النص
    $text = trim($text);
    
    // إزالة markdown code blocks
    $text = preg_replace('/```json\s*/i', '', $text);
    $text = preg_replace('/```\s*/', '', $text);
    $text = trim($text);
    
    // محاولة 1: تحليل مباشر
    $data = json_decode($text, true);
    if ($data && isset($data['questions'])) {
        return $data['questions'];
    }
    
    // محاولة 2: البحث عن JSON في النص
    if (preg_match('/\{[\s\S]*"questions"[\s\S]*\}/m', $text, $matches)) {
        $data = json_decode($matches[0], true);
        if ($data && isset($data['questions'])) {
            return $data['questions'];
        }
    }
    
    // محاولة 3: البحث عن مصفوفة مباشرة
    if (preg_match('/\[[\s\S]*\]/m', $text, $matches)) {
        $data = json_decode($matches[0], true);
        if (is_array($data) && count($data) > 0 && isset($data[0]['question'])) {
            return $data;
        }
    }
    
    return null;
}

/**
 * استدعاء OpenAI API
 */
function callOpenAIAPI($apiKey, $model, $prompt, $base64Data = null, $mimeType = null, $contentType = 'text') {
    $url = 'https://api.openai.com/v1/chat/completions';
    
    $messages = [
        [
            'role' => 'system',
            'content' => 'أنت مساعد تعليمي متخصص في إنشاء أسئلة الاختبارات. أرجع الإجابات بتنسيق JSON فقط.'
        ]
    ];
    
    // إذا كان هناك صورة، استخدم GPT-4 Vision
    if ($base64Data && $contentType === 'image') {
        $messages[] = [
            'role' => 'user',
            'content' => [
                [
                    'type' => 'text',
                    'text' => $prompt
                ],
                [
                    'type' => 'image_url',
                    'image_url' => [
                        'url' => "data:{$mimeType};base64,{$base64Data}"
                    ]
                ]
            ]
        ];
        $model = 'gpt-4-vision-preview';
    } else {
        $messages[] = [
            'role' => 'user',
            'content' => $prompt
        ];
    }
    
    $requestData = [
        'model' => $model ?: 'gpt-4',
        'messages' => $messages,
        'temperature' => 0.7,
        'max_tokens' => 4000
    ];
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($requestData),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ],
        CURLOPT_TIMEOUT => 120
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        $error = json_decode($response, true);
        return [
            'success' => false,
            'error' => $error['error']['message'] ?? 'خطأ في OpenAI API'
        ];
    }
    
    $data = json_decode($response, true);
    $text = $data['choices'][0]['message']['content'] ?? '';
    
    $questions = parseQuestionsFromResponse($text);
    
    if ($questions) {
        return [
            'success' => true,
            'questions' => $questions,
            'model_used' => $model
        ];
    }
    
    return [
        'success' => false,
        'error' => 'فشل في تحليل الأسئلة من رد OpenAI'
    ];
}

/**
 * استدعاء Claude API
 */
function callClaudeAPI($apiKey, $model, $prompt) {
    $url = 'https://api.anthropic.com/v1/messages';
    
    $requestData = [
        'model' => $model ?: 'claude-3-sonnet-20240229',
        'max_tokens' => 4000,
        'messages' => [
            [
                'role' => 'user',
                'content' => $prompt
            ]
        ]
    ];
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($requestData),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-api-key: ' . $apiKey,
            'anthropic-version: 2023-06-01'
        ],
        CURLOPT_TIMEOUT => 120
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        $error = json_decode($response, true);
        return [
            'success' => false,
            'error' => $error['error']['message'] ?? 'خطأ في Claude API'
        ];
    }
    
    $data = json_decode($response, true);
    $text = $data['content'][0]['text'] ?? '';
    
    $questions = parseQuestionsFromResponse($text);
    
    if ($questions) {
        return [
            'success' => true,
            'questions' => $questions,
            'model_used' => $model
        ];
    }
    
    return [
        'success' => false,
        'error' => 'فشل في تحليل الأسئلة من رد Claude'
    ];
}
