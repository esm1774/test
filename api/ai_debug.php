<?php
/**
 * ملف تشخيص مشكلة توليد الأسئلة بالذكاء الاصطناعي
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// تفعيل عرض الأخطاء
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(['success' => false, 'error' => 'يجب تسجيل الدخول أولاً']);
    exit;
}

require_once '../config/Database.php';

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'خطأ في الاتصال بقاعدة البيانات: ' . $e->getMessage()]);
    exit;
}

// جلب إعدادات AI
$stmt = $pdo->query("SELECT * FROM ai_settings WHERE id = 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$settings || empty($settings['api_key'])) {
    echo json_encode(['success' => false, 'error' => 'لم يتم إعداد مفتاح API']);
    exit;
}

$apiKey = $settings['api_key'];

$debug = [
    'step' => 'start',
    'api_key_length' => strlen($apiKey),
    'api_key_preview' => substr($apiKey, 0, 10) . '...',
    'models_found' => [],
    'attempts' => [],
    'success' => false
];

// جلب النماذج المتاحة
$listUrl = "https://generativelanguage.googleapis.com/v1beta/models?key=" . $apiKey;
$ch = curl_init($listUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_TIMEOUT => 30
]);
$listResponse = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$debug['list_models_http_code'] = $httpCode;

$availableModels = [];
if ($httpCode === 200) {
    $listData = json_decode($listResponse, true);
    if (isset($listData['models'])) {
        foreach ($listData['models'] as $model) {
            $modelName = str_replace('models/', '', $model['name']);
            // فقط النماذج التي تدعم generateContent
            if (isset($model['supportedGenerationMethods']) && 
                in_array('generateContent', $model['supportedGenerationMethods'])) {
                $availableModels[] = $modelName;
            }
        }
    }
}

$debug['models_found'] = $availableModels;
$debug['total_models'] = count($availableModels);

// ترتيب النماذج المفضلة
$preferredModels = [
    'gemini-2.5-flash-preview-05-20',
    'gemini-2.5-flash',
    'gemini-2.5-pro',
    'gemini-2.0-flash',
    'gemini-2.0-flash-001',
    'gemini-1.5-flash',
    'gemini-1.5-flash-latest',
    'gemini-1.5-pro',
    'gemini-pro'
];

// دمج القوائم
$modelsToTry = [];
foreach ($preferredModels as $model) {
    if (in_array($model, $availableModels)) {
        $modelsToTry[] = $model;
    }
}
foreach ($availableModels as $model) {
    if (!in_array($model, $modelsToTry) && strpos($model, 'gemini') !== false) {
        $modelsToTry[] = $model;
    }
}

$debug['models_to_try'] = array_slice($modelsToTry, 0, 5);

// نص تجريبي بسيط
$testPrompt = "قم بإنشاء سؤال اختيار من متعدد واحد فقط عن عاصمة السعودية. أرجع الإجابة بص��غة JSON فقط بدون أي نص إضافي.";

// تجربة النماذج
foreach (array_slice($modelsToTry, 0, 3) as $model) {
    $attempt = [
        'model' => $model,
        'urls_tried' => []
    ];
    
    $urls = [
        "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
        "https://generativelanguage.googleapis.com/v1/models/{$model}:generateContent?key={$apiKey}"
    ];
    
    foreach ($urls as $url) {
        $urlInfo = [
            'url' => preg_replace('/key=.*/', 'key=***', $url),
            'http_code' => 0,
            'error' => null,
            'response_preview' => null
        ];
        
        $requestBody = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $testPrompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 1024
            ]
        ];
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($requestBody),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 60
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        $urlInfo['http_code'] = $httpCode;
        
        if ($curlError) {
            $urlInfo['error'] = 'cURL Error: ' . $curlError;
        } elseif ($httpCode === 200) {
            $data = json_decode($response, true);
            if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                $urlInfo['success'] = true;
                $urlInfo['response_preview'] = substr($data['candidates'][0]['content']['parts'][0]['text'], 0, 200);
                $debug['success'] = true;
                $debug['working_model'] = $model;
                $debug['working_url'] = preg_replace('/key=.*/', 'key=***', $url);
            } else {
                $urlInfo['error'] = 'استجابة غير متوقعة';
                $urlInfo['response_structure'] = array_keys($data ?? []);
            }
        } else {
            $errorData = json_decode($response, true);
            $urlInfo['error'] = $errorData['error']['message'] ?? "HTTP $httpCode";
        }
        
        $attempt['urls_tried'][] = $urlInfo;
        
        if (isset($urlInfo['success']) && $urlInfo['success']) {
            break 2; // الخروج من الحلقتين
        }
    }
    
    $debug['attempts'][] = $attempt;
}

$debug['step'] = 'complete';

echo json_encode($debug, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
