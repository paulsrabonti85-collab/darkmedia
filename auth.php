<?php
// Session-based auth endpoint preserving dm_users password hashes
// Upload to: htdocs/api/v1/auth.php (or public_html/api/v1/auth.php)

declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

dm_api_require_method('POST');
$body = dm_api_body();
$action = (string)($body['action'] ?? '');

try {
    if ($action === 'login') {
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        if ($email === '' || $password === '') {
            dm_api_json(['success' => false, 'error' => 'MISSING_CREDENTIALS'], 400);
        }
        // login_account() verifies password_verify() and calls session_regenerate_id(true)
        login_account($email, $password);
        dm_api_json([
            'success' => true,
            'csrf' => csrf(),
            'user' => dm_api_user_summary(account_user()),
        ]);
    } elseif ($action === 'register') {
        $name = trim((string)($body['name'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $ref = trim((string)($body['referral_code'] ?? ''));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            dm_api_json(['success' => false, 'error' => 'INVALID_REGISTRATION'], 400);
        }
        register_account($name, $email, $password, $ref);
        session_regenerate_id(true);
        dm_api_json([
            'success' => true,
            'csrf' => csrf(),
            'user' => dm_api_user_summary(account_user()),
        ]);
    } elseif ($action === 'logout') {
        dm_api_require_csrf($body);
        logout_account();
        dm_api_json(['success' => true, 'user' => null, 'csrf' => csrf()]);
    } else {
        dm_api_json(['success' => false, 'error' => 'UNKNOWN_ACTION'], 400);
    }
} catch (Throwable $e) {
    $mapped = dm_api_map_domain_error($e, 'auth:' . $action, 'AUTH_FAILED');
    dm_api_json(['success' => false, 'error' => $mapped['code']], $mapped['status']);
}
