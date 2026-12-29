<?php
// Paginated videos & video detail endpoint preserving media table and earn tokens
// Upload to: <public_html>/api/v1/videos.php

declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

dm_api_require_method('GET');
ensure_media_video_url_column();

$id = max(0, (int)($_GET['id'] ?? 0));
$user = account_user();

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM media WHERE id = ? AND active = 1 LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        dm_api_json(['success' => false, 'error' => 'VIDEO_NOT_FOUND'], 404);
    }

    // Increment view count matching post.php behavior
    db()->prepare('UPDATE media SET views = views + 1 WHERE id = ?')->execute([$id]);
    $row['views'] = (int)($row['views'] ?? 0) + 1;

    $dlStmt = db()->prepare('SELECT id, size_label, target_url FROM downloads WHERE media_id = ? ORDER BY id ASC');
    $dlStmt->execute([$id]);
    $downloads = [];
    foreach ($dlStmt->fetchAll(PDO::FETCH_ASSOC) as $dl) {
        $safe = dm_api_safe_url((string)($dl['target_url'] ?? ''));
        if ($safe !== null) {
            $downloads[] = [
                'id' => (int)$dl['id'],
                'size_label' => (string)($dl['size_label'] ?? 'Download'),
                'has_url' => true,
            ];
        }
    }

    $earnNonce = null;
    $missionToken = null;
    $alreadyClaimed = false;
    if ($user) {
        ensure_earn_wallet_tables();
        $chk = db()->prepare("SELECT 1 FROM dm_earn_claims WHERE user_id = ? AND content_type = 'video' AND content_id = ? LIMIT 1");
        $chk->execute([(int)$user['id'], $id]);
        $alreadyClaimed = (bool)$chk->fetchColumn();
        if (!$alreadyClaimed) {
            $earnNonce = issue_earn_token('video', $id, (int)$user['id']);
        }
        $missionToken = bin2hex(random_bytes(24));
        $_SESSION['dm_mission_watch_tokens'][$missionToken] = [
            'user_id' => (int)$user['id'],
            'video_id' => $id,
            'created' => time(),
        ];
    }

    dm_api_json([
        'success' => true,
        'video' => [
            'id' => (int)$row['id'],
            'title' => (string)($row['title'] ?? ''),
            'description' => (string)($row['description'] ?? ''),
            'thumbnail_url' => image_url((string)($row['image_path'] ?? '')),
            'source' => dm_api_media_source($row),
            'duration' => (string)($row['duration'] ?? ''),
            'quality' => (string)($row['quality'] ?? '720p'),
            'views' => (int)$row['views'],
            'likes' => (int)video_like_count($id),
            'liked' => (bool)video_liked_by_current_visitor($id),
            'created_at' => (string)($row['created_at'] ?? ''),
            'downloads' => $downloads,
            'earn_reward_points' => max(0, (int)setting('video_earn_points', '5')),
            'earn_watch_seconds' => max(1, (int)setting('video_watch_seconds', '5')),
            'earn_already_claimed' => $alreadyClaimed,
            'earn_nonce' => $earnNonce,
            'mission_watch_token' => $missionToken,
            'ad_gate_configured' => dm_api_safe_url((string)setting('post_unlock_ad_url', '')) !== null,
        ],
    ]);
}

$q = trim((string)($_GET['q'] ?? ''));
$sort = ((string)($_GET['sort'] ?? 'latest')) === 'popular' ? 'popular' : 'latest';
$limit = max(1, min(50, (int)($_GET['limit'] ?? 24)));
$offset = max(0, (int)($_GET['offset'] ?? 0));
$orderSql = $sort === 'popular' ? 'views DESC, id DESC' : 'id DESC';

if ($q !== '') {
    $stmt = db()->prepare("SELECT id, title, image_path, video_url, embed_code, duration, quality, views, created_at FROM media WHERE active = 1 AND title LIKE ? ORDER BY $orderSql LIMIT ? OFFSET ?");
    $stmt->bindValue(1, '%' . $q . '%', PDO::PARAM_STR);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
} else {
    $stmt = db()->prepare("SELECT id, title, image_path, video_url, embed_code, duration, quality, views, created_at FROM media WHERE active = 1 ORDER BY $orderSql LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
}

$items = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $src = dm_api_media_source($row);
    $items[] = [
        'id' => (int)$row['id'],
        'title' => (string)($row['title'] ?? ''),
        'thumbnail_url' => image_url((string)($row['image_path'] ?? '')),
        'duration' => (string)($row['duration'] ?? ''),
        'quality' => (string)($row['quality'] ?? '720p'),
        'views' => (int)($row['views'] ?? 0),
        'created_at' => (string)($row['created_at'] ?? ''),
        'playable' => $src !== null,
        'source_type' => $src['type'] ?? null,
    ];
}

dm_api_json([
    'success' => true,
    'items' => $items,
    'offset' => $offset,
    'limit' => $limit,
]);
