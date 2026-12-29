<?php
// Paginated stories & story detail endpoint preserving stories table and earn tokens
// Upload to: <public_html>/api/v1/stories.php

declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

dm_api_require_method('GET');

$id = max(0, (int)($_GET['id'] ?? 0));
$user = account_user();

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM stories WHERE id = ? AND active = 1 LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        dm_api_json(['success' => false, 'error' => 'STORY_NOT_FOUND'], 404);
    }

    db()->prepare('UPDATE stories SET views = views + 1 WHERE id = ?')->execute([$id]);
    $row['views'] = (int)($row['views'] ?? 0) + 1;

    $unlocked = !empty($_SESSION['story_unlocked'][$id]);
    $earnNonce = null;
    $alreadyClaimed = false;
    if ($user) {
        ensure_earn_wallet_tables();
        $chk = db()->prepare("SELECT 1 FROM dm_earn_claims WHERE user_id = ? AND content_type = 'story' AND content_id = ? LIMIT 1");
        $chk->execute([(int)$user['id'], $id]);
        $alreadyClaimed = (bool)$chk->fetchColumn();
        if ($unlocked && !$alreadyClaimed) {
            $earnNonce = issue_earn_token('story', $id, (int)$user['id']);
        }
    }

    $pageNonce = bin2hex(random_bytes(24));
    $_SESSION['story_pages'][$pageNonce] = ['story_id' => $id, 'created' => time()];

    dm_api_json([
        'success' => true,
        'story' => [
            'id' => (int)$row['id'],
            'title' => (string)($row['title'] ?? ''),
            'excerpt' => (string)($row['excerpt'] ?? ''),
            'content' => $unlocked ? (string)($row['content'] ?? '') : null,
            'image_url' => image_url((string)($row['image_path'] ?? '')),
            'views' => (int)$row['views'],
            'created_at' => (string)($row['created_at'] ?? ''),
            'unlocked' => $unlocked,
            'unlock_page_nonce' => $pageNonce,
            'earn_reward_points' => max(0, (int)setting('story_earn_points', '2')),
            'earn_read_minutes' => max(1, (int)setting('story_read_minutes', '1')),
            'earn_already_claimed' => $alreadyClaimed,
            'earn_nonce' => $earnNonce,
        ],
    ]);
}

$limit = max(1, min(50, (int)($_GET['limit'] ?? 20)));
$offset = max(0, (int)($_GET['offset'] ?? 0));
$stmt = db()->prepare('SELECT id, title, excerpt, image_path, views, created_at FROM stories WHERE active = 1 ORDER BY id DESC LIMIT ? OFFSET ?');
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();

$items = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $items[] = [
        'id' => (int)$row['id'],
        'title' => (string)($row['title'] ?? ''),
        'excerpt' => (string)($row['excerpt'] ?? ''),
        'image_url' => image_url((string)($row['image_path'] ?? '')),
        'views' => (int)($row['views'] ?? 0),
        'created_at' => (string)($row['created_at'] ?? ''),
    ];
}

dm_api_json(['success' => true, 'items' => $items, 'offset' => $offset, 'limit' => $limit]);
