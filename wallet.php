<?php
// Wallet, ledger, referrals, withdrawals, and missions JSON endpoint
// Upload to: htdocs/api/v1/wallet.php (or public_html/api/v1/wallet.php)

declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$user = dm_api_require_user();
$uid = (int)$user['id'];
ensure_earn_wallet_tables();
ensure_account_referral_tables();

if ($method === 'GET') {
    $ledgerStmt = db()->prepare('SELECT id, amount, type, reference_id, note, created_at FROM dm_points_ledger WHERE user_id = ? ORDER BY id DESC LIMIT 30');
    $ledgerStmt->execute([$uid]);

    $wdStmt = db()->prepare('SELECT id, points, amount, method, account_details, status, admin_note, created_at FROM dm_user_withdrawals WHERE user_id = ? ORDER BY id DESC LIMIT 20');
    $wdStmt->execute([$uid]);

    $stats = referral_account_stats($uid);
    $purchased = referral_purchased_channel_ids($uid);
    $channels = [];
    foreach (referral_premium_channels() as $ch) {
        $cid = (int)($ch['id'] ?? 0);
        $channels[] = [
            'id' => $cid,
            'name' => (string)($ch['name'] ?? ''),
            'cost' => (int)($ch['cost'] ?? 50),
            'required_referrals' => (int)($ch['required_referrals'] ?? 0),
            'purchased' => in_array($cid, $purchased, true),
        ];
    }

    ensure_v2_tables();
    $missions = [];
    $mStmt = db()->query('SELECT id, title, description, points, type, target_count, daily FROM dm_v2_missions WHERE active = 1 ORDER BY id ASC');
    if ($mStmt) {
        foreach ($mStmt->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $mid = (int)$m['id'];
            $pDate = !empty($m['daily']) ? date('Y-m-d') : '1000-01-01';
            $mType = (string)($m['type'] ?? 'custom');
            if ($mType === 'watch') {
                $progStmt = db()->prepare('SELECT COUNT(*) FROM dm_v2_mission_progress WHERE mission_id = ? AND user_id = ? AND progress_date = ?');
                $progStmt->execute([$mid, $uid, $pDate]);
                $progress = (int)$progStmt->fetchColumn();
            } else {
                $progStmt = db()->prepare('SELECT 1 FROM dm_v2_mission_task_progress WHERE mission_id = ? AND user_id = ? AND progress_date = ? LIMIT 1');
                $progStmt->execute([$mid, $uid, $pDate]);
                $progress = $progStmt->fetchColumn() ? max(1, (int)$m['target_count']) : 0;
            }
            $clmStmt = db()->prepare('SELECT 1 FROM dm_v2_mission_claims WHERE mission_id = ? AND user_id = ? AND claim_date = ? LIMIT 1');
            $clmStmt->execute([$mid, $uid, $pDate]);
            $missions[] = [
                'id' => $mid,
                'title' => (string)$m['title'],
                'description' => (string)($m['description'] ?? ''),
                'points' => (int)$m['points'],
                'type' => $mType,
                'progress' => $progress,
                'target' => max(1, (int)$m['target_count']),
                'daily' => !empty($m['daily']),
                'claimed' => (bool)$clmStmt->fetchColumn(),
            ];
        }
    }

    $referralMissions = [];
    if (function_exists('referral_missions') && function_exists('referral_mission_progress') && function_exists('referral_mission_claimed')) {
        foreach (referral_missions() as $rm) {
            $key = (string)($rm['key'] ?? '');
            $referralMissions[] = [
                'key' => $key,
                'title' => (string)($rm['title'] ?? ''),
                'points' => (int)($rm['points'] ?? 0),
                'progress' => (int)referral_mission_progress($uid, $key),
                'target' => max(1, (int)($rm['target'] ?? 1)),
                'claimed' => (bool)referral_mission_claimed($uid, $key),
            ];
        }
    }

    dm_api_json([
        'success' => true,
        'user' => dm_api_user_summary($user),
        'referral_stats' => [
            'valid_referrals' => (int)($stats['valid'] ?? 0),
            'referral_code' => (string)($user['referral_code'] ?? ''),
        ],
        'ledger' => $ledgerStmt->fetchAll(PDO::FETCH_ASSOC),
        'withdrawals' => $wdStmt->fetchAll(PDO::FETCH_ASSOC),
        'referral_channels' => $channels,
        'missions' => $missions,
        'referral_missions' => $referralMissions,
    ]);
}

if ($method === 'POST') {
    $body = dm_api_body();
    dm_api_require_csrf($body);
    $action = (string)($body['action'] ?? '');

    try {
        if ($action === 'withdraw_request') {
            $points = (int)($body['points'] ?? 0);
            $methodName = (string)($body['method'] ?? '');
            $details = trim((string)($body['account_details'] ?? ''));
            $minimum = max(1, (int)setting('withdraw_min_points', '100'));
            if (!in_array($methodName, ['bKash', 'Nagad', 'Rocket', 'Bank'], true) || $details === '') {
                dm_api_json(['success' => false, 'error' => 'INVALID_PAYMENT_DETAILS'], 400);
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $balStmt = $pdo->prepare('SELECT points FROM dm_users WHERE id = ? FOR UPDATE');
                $balStmt->execute([$uid]);
                $balance = (int)$balStmt->fetchColumn();

                $resStmt = $pdo->prepare("SELECT COALESCE(SUM(points), 0) FROM dm_user_withdrawals WHERE user_id = ? AND status IN ('pending','approved')");
                $resStmt->execute([$uid]);
                $reserved = (int)$resStmt->fetchColumn();
                $available = max(0, $balance - $reserved);

                if ($points < $minimum || $points > $available) {
                    throw new Exception('INSUFFICIENT_OR_BELOW_MINIMUM');
                }
                $ins = $pdo->prepare('INSERT INTO dm_user_withdrawals(user_id, points, amount, method, account_details) VALUES(?, ?, ?, ?, ?)');
                $ins->execute([$uid, $points, earn_money_value($points), $methodName, substr($details, 0, 190)]);
                $pdo->commit();
            } catch (Throwable $inner) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $inner;
            }
            dm_api_json(['success' => true, 'user' => dm_api_user_summary(account_user())]);
        } elseif ($action === 'purchase_channel') {
            $channelId = max(1, (int)($body['channel_id'] ?? 0));
            purchase_referral_channel($channelId);
            dm_api_json(['success' => true, 'user' => dm_api_user_summary(account_user())]);
        } elseif ($action === 'claim_mission') {
            $missionId = max(1, (int)($body['mission_id'] ?? 0));
            ensure_v2_tables();
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $mStmt = $pdo->prepare('SELECT id, points, type, target_count, daily FROM dm_v2_missions WHERE id = ? AND active = 1 LIMIT 1');
                $mStmt->execute([$missionId]);
                $mission = $mStmt->fetch(PDO::FETCH_ASSOC);
                if (!$mission) {
                    throw new Exception('MISSION_NOT_FOUND');
                }
                $pDate = !empty($mission['daily']) ? date('Y-m-d') : '1000-01-01';
                $target = max(1, (int)$mission['target_count']);
                $mType = (string)($mission['type'] ?? 'custom');
                if ($mType === 'watch') {
                    $progStmt = $pdo->prepare('SELECT COUNT(*) FROM dm_v2_mission_progress WHERE mission_id = ? AND user_id = ? AND progress_date = ?');
                    $progStmt->execute([$missionId, $uid, $pDate]);
                    $progress = (int)$progStmt->fetchColumn();
                } else {
                    $progStmt = $pdo->prepare('SELECT 1 FROM dm_v2_mission_task_progress WHERE mission_id = ? AND user_id = ? AND progress_date = ? LIMIT 1');
                    $progStmt->execute([$missionId, $uid, $pDate]);
                    $progress = $progStmt->fetchColumn() ? $target : 0;
                }
                if ($progress < $target) {
                    throw new Exception('MISSION_NOT_COMPLETED');
                }
                $pts = max(0, (int)$mission['points']);
                $insClaim = $pdo->prepare('INSERT INTO dm_v2_mission_claims(user_id, mission_id, claim_date, points_awarded) VALUES(?, ?, ?, ?)');
                try {
                    $insClaim->execute([$uid, $missionId, $pDate, $pts]);
                } catch (PDOException $dup) {
                    if ((string)$dup->getCode() === '23000') {
                        throw new Exception('MISSION_ALREADY_CLAIMED');
                    }
                    throw $dup;
                }
                if ($pts > 0) {
                    $pdo->prepare('UPDATE dm_users SET points = points + ? WHERE id = ?')->execute([$pts, $uid]);
                    $pdo->prepare('INSERT INTO dm_points_ledger(user_id, amount, type, reference_id, note) VALUES(?, ?, ?, ?, ?)')
                        ->execute([$uid, $pts, 'mission_claim', $missionId, 'Mission reward']);
                }
                $pdo->commit();
            } catch (Throwable $inner) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $inner;
            }
            dm_api_json(['success' => true, 'user' => dm_api_user_summary(account_user())]);
        } elseif ($action === 'claim_referral_mission') {
            $missionKey = trim((string)($body['mission_key'] ?? ''));
            if ($missionKey === '') {
                dm_api_json(['success' => false, 'error' => 'MISSION_NOT_FOUND'], 404);
            }
            $res = claim_referral_mission($missionKey);
            dm_api_json(['success' => true, 'result' => $res, 'user' => dm_api_user_summary(account_user())]);
        } else {
            dm_api_json(['success' => false, 'error' => 'UNKNOWN_ACTION'], 400);
        }
    } catch (Throwable $e) {
        $mapped = dm_api_map_domain_error($e, 'wallet:' . $action, 'WALLET_ACTION_FAILED');
        dm_api_json(['success' => false, 'error' => $mapped['code']], $mapped['status']);
    }
}

dm_api_json(['success' => false, 'error' => 'METHOD_NOT_ALLOWED'], 405);
