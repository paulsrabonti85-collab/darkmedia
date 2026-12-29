<?php
// Health check endpoint verifying PHP runtime, DB connection, and core tables (no secrets/PII exposed)
// Upload to: <public_html>/api/v1/health.php

declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

dm_api_require_method('GET');

try {
    $pdo = db();
    $pdo->query('SELECT 1')->fetchColumn();

    $required = [
        'media',
        'stories',
        'dm_users',
        'dm_points_ledger',
        'dm_earn_claims',
        'dm_user_withdrawals',
        'dm_notifications',
        'dm_v2_missions',
        'ad_placements',
        'settings',
    ];
    $existingStmt = $pdo->query('SHOW TABLES');
    $existing = $existingStmt ? $existingStmt->fetchAll(PDO::FETCH_COLUMN) : [];
    $missing = array_values(array_diff($required, $existing));

    dm_api_json([
        'success' => count($missing) === 0,
        'status' => count($missing) === 0 ? 'ok' : 'degraded',
        'php_version' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
        'db_connected' => true,
        'table_count' => count($existing),
        'missing_core_tables' => $missing,
        'timestamp' => gmdate('c'),
    ], count($missing) === 0 ? 200 : 500);
} catch (PDOException $e) {
    dm_api_json([
        'success' => false,
        'status' => 'error',
        'error' => 'DB_CONNECTION_FAILED',
        'db_connected' => false,
    ], 500);
}
