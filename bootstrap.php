<?php
// Public configuration & session bootstrap endpoint (never exposes secrets)
// Upload to: <public_html>/api/v1/bootstrap.php

declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

dm_api_require_method('GET');

$user = account_user();

$placementsStmt = db()->query(
    'SELECT id, ad_name, ad_type, placement_location, enabled, display_order, device_visibility '
    . 'FROM ad_placements WHERE enabled = 1 ORDER BY placement_location ASC, display_order ASC'
);
$placements = $placementsStmt ? $placementsStmt->fetchAll(PDO::FETCH_ASSOC) : [];

dm_api_json([
    'success' => true,
    'csrf' => csrf(),
    'config' => [
        'site_name' => (string)setting('site_name', 'Dark Media'),
        'hero_title' => (string)setting('hero_title', 'ভিডিও গ্যালারি'),
        'primary_color' => (string)setting('primary_color', '#8175ff'),
        'video_watch_seconds' => max(1, (int)setting('video_watch_seconds', '5')),
        'video_earn_points' => max(0, (int)setting('video_earn_points', '5')),
        'story_read_minutes' => max(1, (int)setting('story_read_minutes', '1')),
        'story_earn_points' => max(0, (int)setting('story_earn_points', '2')),
        'referral_reward_points' => max(0, (int)setting('referral_reward_points', '10')),
        'share_reward_points' => max(0, (int)setting('share_reward_points', '10')),
        'withdraw_min_points' => max(1, (int)setting('withdraw_min_points', '100')),
        'withdraw_points_per_unit' => max(1, (int)setting('withdraw_points_per_unit', '100')),
        'withdraw_money_per_unit' => (float)setting('withdraw_money_per_unit', '10.00'),
        'telegram_url' => dm_api_safe_url((string)setting('telegram_url', '')),
        'download_size_label' => (string)setting('download_size_label', 'Download'),
    ],
    'user' => dm_api_user_summary($user),
    'ad_placements' => $placements,
]);
