<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(['success' => false, 'error' => 'غير مصرح']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$provider = $input['provider'] ?? 'gemini';
$apiKey = $input['api_key'] ?? '';

if (empty($apiKey)) {
    echo json_encode(['success' => false, 'error' => 'مفتاح API مطلوب']);
    exit;
}

try {
    switch ($provider) {
        case 'gemini':
            $result = testGemini($apiKey);
            break;
        case 'openai':
            $result = testOpenAI($apiKey);
            break;
        case 'claude':
            $result = testClaude($apiKey);
            break;
        default:
            throw new Exception('مزود غير مدعوم');
    }
    echo json_encode($result);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function callGeminiAPI($apiKey, $model, $prompt) {
    // تنسيقات الروابط المختلفة
    $urls = [
        "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
        "https://generativelanguage.googleapis.com/v1/models/{$model}:generateContent?key={$apiKey}",
    ];

    $data = [
        'contents' => [
            ['parts' => [['text' => $prompt]]]
        ],
        'generationConfig' => [
            'maxOutputTokens' => 100,
            'temperature' => 0.7
        ]
    ];

    foreach ($urls as $url) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) continue;

        $result = json_decode($response, true);

        if ($httpCode === 200 && isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            return [
                'success' => true,
                'text' => $result['candidates'][0]['content']['parts'][0]['text'],
                'url' => $url
            ];
        }
    }

    $errorMsg = '';
    if (isset($result['error']['message'])) {
        $errorMsg = $result['error']['message'];
    }

    return ['success' => false, 'error' => $errorMsg];
}

function getAvailableModels($apiKey) {
    $urls = [
        "https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}",
        "https://generativelanguage.googleapis.com/v1/models?key={$apiKey}",
    ];

    foreach ($urls as $url) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);

        if (isset($result['models'])) {
            $models = [];
            foreach ($result['models'] as $model) {
                $methods = $model['supportedGenerationMethods'] ?? [];
                if (in_array('generateContent', $methods)) {
                    $models[] = str_replace('models/', '', $model['name']);
                }
            }
            return $models;
        }
    }
    return [];
}

function testGemini($apiKey) {
    // جلب النماذج المتاحة أولاً
    $availableModels = getAvailableModels($apiKey);

    // قائمة النماذج الحديثة للتجربة
    $preferredModels = [
        'gemini-2.5-flash-preview-05-20',
        'gemini-2.5-flash',
        'gemini-2.5-pro',
        'gemini-2.0-flash',
        'gemini-2.0-flash-001',
        'gemini-2.0-flash-exp-image-generation',
        'gemini-1.5-flash',
        'gemini-1.5-pro',
        'gemini-1.0-pro',
        'gemini-pro',
    ];

    // دمج النماذج المتاحة مع المفضلة
    $modelsToTry = [];

    // أضف النماذج المتاحة أولاً
    if (!empty($availableModels)) {
        foreach ($availableModels as $model) {
            $modelsToTry[] = $model;
        }
    }

    // أضف النماذج المفضلة
    foreach ($preferredModels as $model) {
        if (!in_array($model, $modelsToTry)) {
            $modelsToTry[] = $model;
        }
    }

    $lastError = '';

    foreach ($modelsToTry as $model) {
        $result = callGeminiAPI($apiKey, $model, 'قل مرحبا باللغة العربية في جملة واحدة');

        if ($result['success']) {
            return [
                'success' => true,
                'message' => "✅ تم الاتصال بنجاح!\n📌 النموذج: {$model}\n💬 الرد: " . mb_substr($result['text'], 0, 100),
                'model' => $model
            ];
        }

        if (!empty($result['error'])) {
            $lastError = $result['error'];
        }
    }

    $errorMsg = '❌ فشل الاتصال بجميع النماذج.';
    if (!empty($availableModels)) {
        $errorMsg .= "\n📋 النماذج المتاحة في حسابك: " . implode(', ', $availableModels);
    }
    $errorMsg .= "\n⚠️ آخر خطأ: " . $lastError;

    return [
        'success' => false,
        'error' => $errorMsg,
        'available_models' => $availableModels
    ];
}

function testOpenAI($apiKey) {
    $url = 'https://api.openai.com/v1/chat/completions';
    $data = [
        'model' => 'gpt-3.5-turbo',
        'messages' => [['role' => 'user', 'content' => 'قل مرحبا باللغة العربية']],
        'max_tokens' => 50
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) return ['success' => false, 'error' => 'خطأ في الاتصال: ' . $error];

    $result = json_decode($response, true);
    if ($httpCode !== 200) {
        return ['success' => false, 'error' => 'خطأ من OpenAI: ' . ($result['error']['message'] ?? 'خطأ غير معروف')];
    }

    return [
        'success' => true,
        'message' => '✅ تم الاتصال بنجاح مع OpenAI!\n💬 الرد: ' . mb_substr($result['choices'][0]['message']['content'] ?? '', 0, 100)
    ];
}

function testClaude($apiKey) {
    $url = 'https://api.anthropic.com/v1/messages';
    $data = [
        'model' => 'claude-3-haiku-20240307',
        'max_tokens' => 100,
        'messages' => [['role' => 'user', 'content' => 'قل مرحبا باللغة العربية']]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'x-api-key: ' . $apiKey,
        'anthropic-version: 2023-06-01'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) return ['success' => false, 'error' => 'خطأ في الاتصال: ' . $error];

    $result = json_decode($response, true);
    if ($httpCode !== 200) {
        return ['success' => false, 'error' => 'خطأ من Claude: ' . ($result['error']['message'] ?? 'خطأ غير معروف')];
    }

    return [
        'success' => true,
        'message' => '✅ تم الاتصال بنجاح مع Claude!\n💬 الرد: ' . mb_substr($result['content'][0]['text'] ?? '', 0, 100)
    ];
}
