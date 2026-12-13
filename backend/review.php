<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/sm2.php';

send_cors_headers();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$cardId = (int) ($input['flashcard_id'] ?? 0);
$quality = (int) ($input['quality'] ?? 4);

if ($cardId <= 0) {
    json_response(['error' => '缺少 flashcard_id'], 400);
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT * FROM flashcards WHERE id = ?');
$stmt->execute([$cardId]);
$card = $stmt->fetch();

if (!$card) {
    json_response(['error' => '找不到該記憶卡片'], 404);
}

$next = calculate_sm2(
    (float) $card['ease_factor'],
    (int) $card['interval_days'],
    (int) $card['repetitions'],
    $quality
);

$update = $pdo->prepare('
    UPDATE flashcards
    SET ease_factor = ?, interval_days = ?, repetitions = ?, next_review_at = ?, last_reviewed_at = NOW()
    WHERE id = ?
');
$update->execute([
    $next['ease_factor'],
    $next['interval_days'],
    $next['repetitions'],
    $next['next_review_at'],
    $cardId,
]);

$log = $pdo->prepare('INSERT INTO review_logs (flashcard_id, quality) VALUES (?, ?)');
$log->execute([$cardId, $quality]);

json_response([
    'message' => '複習紀錄已更新',
    'sm2' => $next,
]);
