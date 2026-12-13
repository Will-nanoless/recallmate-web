<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/gemini.php';

send_cors_headers();
$pdo = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $tag = trim($_GET['tag'] ?? '');
    if ($tag !== '') {
        $stmt = $pdo->prepare('
            SELECT n.* FROM notes n
            INNER JOIN note_tags nt ON n.id = nt.note_id
            INNER JOIN tags t ON nt.tag_id = t.id
            WHERE t.name = ?
            ORDER BY n.created_at DESC
        ');
        $stmt->execute([$tag]);
    } else {
        $stmt = $pdo->query('SELECT * FROM notes ORDER BY created_at DESC');
    }

    $notes = $stmt->fetchAll();
    foreach ($notes as &$note) {
        $tagStmt = $pdo->prepare('
            SELECT t.name FROM tags t
            INNER JOIN note_tags nt ON t.id = nt.tag_id
            WHERE nt.note_id = ?
        ');
        $tagStmt->execute([$note['id']]);
        $note['tags'] = array_column($tagStmt->fetchAll(), 'name');

        $cardStmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM flashcards WHERE note_id = ?');
        $cardStmt->execute([$note['id']]);
        $note['card_count'] = (int) $cardStmt->fetch()['cnt'];
    }

    json_response(['notes' => $notes]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $title = trim($input['title'] ?? '');
    $content = trim($input['content'] ?? '');

    if ($title === '' || $content === '') {
        json_response(['error' => '筆記標題與內容不可為空'], 400);
    }

    $assets = generate_study_assets($title, $content);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO notes (user_id, title, content, summary) VALUES (1, ?, ?, ?)');
        $stmt->execute([$title, $content, $assets['summary']]);
        $noteId = (int) $pdo->lastInsertId();

        $cardStmt = $pdo->prepare('INSERT INTO flashcards (note_id, question, answer) VALUES (?, ?, ?)');
        foreach ($assets['flashcards'] as $card) {
            $cardStmt->execute([$noteId, $card['question'], $card['answer']]);
        }

        $tagInsert = $pdo->prepare('INSERT IGNORE INTO tags (name) VALUES (?)');
        $tagSelect = $pdo->prepare('SELECT id FROM tags WHERE name = ?');
        $linkStmt = $pdo->prepare('INSERT IGNORE INTO note_tags (note_id, tag_id) VALUES (?, ?)');

        foreach ($assets['tags'] as $tagName) {
            $cleanTag = mb_substr(trim((string) $tagName), 0, 50);
            if ($cleanTag === '') continue;
            $tagInsert->execute([$cleanTag]);
            $tagSelect->execute([$cleanTag]);
            $tagId = (int) $tagSelect->fetch()['id'];
            $linkStmt->execute([$noteId, $tagId]);
        }

        $pdo->commit();
        json_response([
            'message' => '筆記已儲存並完成 AI 卡片生成',
            'note_id' => $noteId,
            'ai_mode' => $assets['ai_mode'],
            'generated_cards' => count($assets['flashcards']),
            'tags' => $assets['tags'],
        ], 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['error' => '儲存失敗：' . $e->getMessage()], 500);
    }
}

if ($method === 'DELETE') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        json_response(['error' => '無效的筆記 ID'], 400);
    }
    $stmt = $pdo->prepare('DELETE FROM notes WHERE id = ?');
    $stmt->execute([$id]);
    json_response(['message' => '筆記已刪除']);
}

json_response(['error' => 'Method not allowed'], 405);
