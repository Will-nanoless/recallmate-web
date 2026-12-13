<?php
require_once __DIR__ . '/config.php';

/**
 * 呼叫 Gemini API 生成主動回想問答卡與知識標籤
 */
function generate_study_assets(string $title, string $content): array {
    if (empty(GEMINI_API_KEY)) {
        return fallback_generate_assets($title, $content);
    }

    $prompt = <<<PROMPT
你是一位專精於「主動回想（Active Recall）」學習法的助教。請閱讀以下學習筆記，輸出嚴格的 JSON 格式（不要包含 Markdown ```json 標記）：
{
  "summary": "一句話重點摘要（50字以內）",
  "tags": ["標籤1", "標籤2", "標籤3"],
  "flashcards": [
    {"question": "測試核心概念的問題1", "answer": "簡潔精準的答案1"},
    {"question": "測試核心概念的問題2", "answer": "簡潔精準的答案2"},
    {"question": "測試核心概念的問題3", "answer": "簡潔精準的答案3"}
  ]
}

筆記標題：{$title}
筆記內容：{$content}
PROMPT;

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent?key=' . urlencode(GEMINI_API_KEY);
    $payload = [
        'contents' => [
            ['parts' => [['text' => $prompt]]]
        ],
        'generationConfig' => [
            'temperature' => 0.4,
            'responseMimeType' => 'application/json',
        ],
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 20,
    ]);

    $raw = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $httpCode >= 400) {
        return fallback_generate_assets($title, $content);
    }

    $decoded = json_decode($raw, true);
    $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
    $text = trim(preg_replace('/^```json|```$/m', '', $text));
    $parsed = json_decode($text, true);

    if (!is_array($parsed) || empty($parsed['flashcards'])) {
        return fallback_generate_assets($title, $content);
    }

    return [
        'summary' => $parsed['summary'] ?? mb_substr($content, 0, 50),
        'tags' => array_slice($parsed['tags'] ?? ['學習筆記'], 0, 5),
        'flashcards' => array_slice($parsed['flashcards'], 0, 5),
        'ai_mode' => 'gemini',
    ];
}

function fallback_generate_assets(string $title, string $content): array {
    $sentences = preg_split('/[。！？
]+/u', trim($content), -1, PREG_SPLIT_NO_EMPTY);
    $first = $sentences[0] ?? $content;
    $second = $sentences[1] ?? $first;

    return [
        'summary' => mb_substr($first, 0, 50) . (mb_strlen($first) > 50 ? '…' : ''),
        'tags' => [$title, '主動回想', '課堂筆記'],
        'flashcards' => [
            [
                'question' => "「{$title}」的核心重點為何？",
                'answer' => $first,
            ],
            [
                'question' => "關於「{$title}」，請說明其關鍵細節或應用方式。",
                'answer' => $second,
            ],
            [
                'question' => "若要用一句話向同學解釋「{$title}」，你會怎麼說？",
                'answer' => mb_substr($content, 0, 90),
            ],
        ],
        'ai_mode' => 'demo_fallback',
    ];
}
