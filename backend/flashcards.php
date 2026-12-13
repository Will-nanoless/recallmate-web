<?php
require_once __DIR__ . '/db.php';

send_cors_headers();
$pdo = get_db();

$dueOnly = ($_GET['due'] ?? '1') === '1';

if ($dueOnly) {
    $stmt = $pdo->query('
        SELECT f.*, n.title AS note_title
        FROM flashcards f
        INNER JOIN notes n ON f.note_id = n.id
        WHERE f.next_review_at <= NOW()
        ORDER BY f.next_review_at ASC
    ');
} else {
    $stmt = $pdo->query('
        SELECT f.*, n.title AS note_title
        FROM flashcards f
        INNER JOIN notes n ON f.note_id = n.id
        ORDER BY f.created_at DESC
    ');
}

json_response(['flashcards' => $stmt->fetchAll()]);
