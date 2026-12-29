<?php
// Dark Media Additive JSON API v1 Bootstrap
// Preserves the existing Core PHP backend (functions.php) and MySQL schema.
// Upload to: htdocs/api/v1/_bootstrap.php (or public_html/api/v1/_bootstrap.php)

declare(strict_types=1);

// Secure, opt-in CORS allowlist (never wildcard '*' with credentialed requests).
// Optionally configure extra comma-separated HTTPS origins via DM_ALLOWED_ORIGINS.
$allowedOrigins = [
    'https://darkmedia.site.je',
    'https://www.darkmedia.site.je',
];
$extraOriginsRaw = trim((string)(getenv('DM_ALLOWED_ORIGINS') ?: ''));
if ($extraOriginsRaw !== '') {
    foreach (explode(',', $extraOriginsRaw) as $candidate) {
        $origin = rtrim(trim($candidate), '/');
        if ($origin !== '' && preg_match('~^https://[a-z0-9.-]+(?::\d+)?$~i', $origin)) {
            $allowedOrigins[] = $origin;
        }
    }
    $allowedOrigins = array_values(array_unique($allowedOrigins));
}

$requestOrigin = rtrim(trim((string)($_SERVER['HTTP_ORIGIN'] ?? '')), '/');
if ($requestOrigin !== '' && in_array($requestOrigin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $requestOrigin);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
    header('Access-Control-Allow-Headers: Content-Type, X-DM-CSRF, X-Requested-With');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    if ($requestOrigin !== '' && !in_array($requestOrigin, $allowedOrigins, true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'CORS_ORIGIN_DENIED']);
        exit;
    }
    http_response_code(204);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function dm_api_log_error(string $context, Throwable $e): void {
    $type = get_class($e);
    $code = (string)$e->getCode();
    $file = basename($e->getFile());
    $line = $e->getLine();
    error_log('[DarkMedia API] ' . $context . ' | ' . $type . '(' . $code . ') at ' . $file . ':' . $line . ' - ' . $e->getMessage());
}

// Convert uncaught DB/PHP errors into safe structured JSON instead of HTML stack traces.
set_exception_handler(static function (Throwable $e): void {
    dm_api_log_error('uncaught', $e);
    $isDbError = $e instanceof PDOException;
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $isDbError ? 'DB_CONNECTION_FAILED' : 'INTERNAL_SERVER_ERROR',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
});

$functionsPath = dirname(__DIR__, 2) . '/functions.php';
if (!is_file($functionsPath)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'MISSING_FUNCTIONS_PHP']);
    exit;
}
require_once $functionsPath;

function dm_api_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function dm_api_map_domain_error(Throwable $e, string $context, string $fallbackCode = 'REQUEST_FAILED'): array {
    // Database / unexpected runtime errors are logged privately and never leaked to clients.
    if ($e instanceof PDOException) {
        dm_api_log_error($context, $e);
        return ['code' => 'DB_ERROR', 'status' => 500];
    }

    $msg = trim($e->getMessage());
    $exactMap = [
        'INSUFFICIENT_OR_BELOW_MINIMUM' => ['code' => 'INSUFFICIENT_OR_BELOW_MINIMUM', 'status' => 400],
        'LOGIN_REQUIRED' => ['code' => 'LOGIN_REQUIRED', 'status' => 401],
        'MISSION_NOT_FOUND' => ['code' => 'MISSION_NOT_FOUND', 'status' => 404],
        'MISSION_NOT_COMPLETED' => ['code' => 'MISSION_NOT_COMPLETED', 'status' => 400],
        'MISSION_ALREADY_CLAIMED' => ['code' => 'MISSION_ALREADY_CLAIMED', 'status' => 409],
        'Email অথবা password সঠিক নয়।' => ['code' => 'INVALID_CREDENTIALS', 'status' => 401],
        'নামটি সঠিকভাবে দিন।' => ['code' => 'INVALID_NAME', 'status' => 400],
        'সঠিক Email দিন।' => ['code' => 'INVALID_EMAIL', 'status' => 400],
        'Password কমপক্ষে 8 characters হতে হবে।' => ['code' => 'WEAK_PASSWORD', 'status' => 400],
        'এই Email দিয়ে ইতিমধ্যে Account আছে।' => ['code' => 'EMAIL_ALREADY_EXISTS', 'status' => 409],
        'Channel কিনতে Login করুন।' => ['code' => 'LOGIN_REQUIRED', 'status' => 401],
        'এই Premium Channel পাওয়া যায়নি।' => ['code' => 'CHANNEL_NOT_FOUND', 'status' => 404],
        'Account পাওয়া যায়নি।' => ['code' => 'ACCOUNT_NOT_FOUND', 'status' => 404],
        'Mission complete করতে Login করুন।' => ['code' => 'LOGIN_REQUIRED', 'status' => 401],
        'Mission পাওয়া যায়নি।' => ['code' => 'MISSION_NOT_FOUND', 'status' => 404],
        'Mission এখনও complete হয়নি।' => ['code' => 'MISSION_NOT_COMPLETED', 'status' => 400],
    ];
    if (isset($exactMap[$msg])) {
        return $exactMap[$msg];
    }

    // Known parameterized domain messages from purchase_referral_channel() in functions.php
    if (strpos($msg, 'এই Channel কিনতে আরও') !== false) {
        return ['code' => 'INSUFFICIENT_POINTS', 'status' => 400];
    }
    if (strpos($msg, 'Refer') !== false || strpos($msg, 'referral') !== false) {
        return ['code' => 'REFERRAL_REQUIREMENT_NOT_MET', 'status' => 400];
    }
    if (strpos($msg, 'ইতিমধ্যে') !== false && strpos($msg, 'Channel') !== false) {
        return ['code' => 'CHANNEL_ALREADY_PURCHASED', 'status' => 409];
    }

    dm_api_log_error($context, $e);
    return ['code' => $fallbackCode, 'status' => 400];
}

function dm_api_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST ?: [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : ($_POST ?: []);
}

function dm_api_require_method(string $method): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
        dm_api_json(['success' => false, 'error' => 'METHOD_NOT_ALLOWED'], 405);
    }
}

function dm_api_require_csrf(array $body): void {
    $token = (string)($_SERVER['HTTP_X_DM_CSRF'] ?? ($body['csrf'] ?? ''));
    if ($token === '' || !hash_equals((string)csrf(), $token)) {
        dm_api_json(['success' => false, 'error' => 'INVALID_CSRF'], 403);
    }
}

function dm_api_require_user(): array {
    $u = account_user();
    if (!$u) {
        dm_api_json(['success' => false, 'error' => 'LOGIN_REQUIRED'], 401);
    }
    return $u;
}

function dm_api_safe_url(?string $url): ?string {
    $u = trim((string)$url);
    if ($u === '' || !filter_var($u, FILTER_VALIDATE_URL)) {
        return null;
    }
    $scheme = strtolower((string)parse_url($u, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $u : null;
}

function dm_api_media_source(array $row): ?array {
    $embed = (string)($row['embed_code'] ?? '');
    if ($embed !== '' && preg_match('~<iframe\b[^>]*\bsrc=[\'"](https?://[^\'"]+)[\'"]~i', $embed, $m)) {
        $candidate = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $parts = parse_url($candidate);
        $host = strtolower((string)($parts['host'] ?? ''));
        $allowed = (bool)preg_match('/(^|\.)(youtube\.com|youtube-nocookie\.com|youtu\.be|vimeo\.com|dailymotion\.com)$/', $host);
        if ($allowed && in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)) {
            return ['type' => 'iframe', 'src' => $candidate];
        }
    }
    return media_video_source((string)($row['video_url'] ?? ''));
}

function dm_api_user_summary(?array $u): ?array {
    if (!$u) {
        return null;
    }
    ensure_earn_wallet_tables();
    $bal = earn_balance((int)$u['id']);
    $stmt = db()->prepare("SELECT COALESCE(SUM(points), 0) FROM dm_user_withdrawals WHERE user_id = ? AND status IN ('pending','approved')");
    $stmt->execute([(int)$u['id']]);
    $reserved = (int)$stmt->fetchColumn();
    return [
        'id' => (int)$u['id'],
        'name' => (string)($u['name'] ?? ''),
        'email' => (string)($u['email'] ?? ''),
        'referral_code' => (string)($u['referral_code'] ?? ''),
        'points' => $bal,
        'reserved_points' => $reserved,
        'available_points' => max(0, $bal - $reserved),
        'estimated_value' => (float)earn_money_value(max(0, $bal - $reserved)),
        'premium_unlocked' => !empty($u['premium_unlocked']),
    ];
}
