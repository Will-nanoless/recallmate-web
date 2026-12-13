<?php
require_once __DIR__ . '/db.php';

send_cors_headers();
$pdo = get_db();

$totalNotes = (int) $pdo->query('SELECT COUNT(*) FROM notes')->fetchColumn();
$totalCards = (int) $pdo->query('SELECT COUNT(*) FROM flashcards')->fetchColumn();
$dueCards = (int) $pdo->query('SELECT COUNT(*) FROM flashcards WHERE next_review_at <= NOW()')->fetchColumn();
$weeklyReviews = (int) $pdo->query('SELECT COUNT(*) FROM review_logs WHERE reviewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)')->fetchColumn();

$tags = $pdo->query('
    SELECT t.name, COUNT(nt.note_id) AS count
    FROM tags t
    INNER JOIN note_tags nt ON t.id = nt.tag_id
    GROUP BY t.id, t.name
    ORDER BY count DESC, t.name ASC
')->fetchAll();

json_response([
    'total_notes' => $totalNotes,
    'total_cards' => $totalCards,
    'due_cards' => $dueCards,
    'weekly_reviews' => $weeklyReviews,
    'tags' => $tags,
]);
