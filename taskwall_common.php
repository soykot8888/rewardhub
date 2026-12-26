<?php
declare(strict_types=1);

/**
 * Shared TaskWall helpers for RewardHub.
 * All credentials are read from server environment variables.
 */

function tw_env(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false ? $default : trim((string)$value);
}

function tw_config(): array
{
    return [
        'app_id' => tw_env('TASKWALL_APP_ID'),
        'iframe_base_url' => tw_env('TASKWALL_IFRAME_BASE_URL'),
        'postback_password' => tw_env('TASKWALL_POSTBACK_PASSWORD'),
        'db_dsn' => tw_env('REWARDHUB_DB_DSN'),
        'db_user' => tw_env('REWARDHUB_DB_USER'),
        'db_password' => tw_env('REWARDHUB_DB_PASSWORD'),
    ];
}

function tw_db(array $config): PDO
{
    if ($config['db_dsn'] === '' || $config['db_user'] === '') {
        throw new RuntimeException('RewardHub database configuration is missing.');
    }

    return new PDO($config['db_dsn'], $config['db_user'], $config['db_password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

/**
 * Replace/extend these session keys to match RewardHub's real login backend.
 * Never accept a user ID from a query string or browser form for crediting.
 */
function tw_logged_in_user_id(): ?string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $candidates = [
        $_SESSION['user_id'] ?? null,
        $_SESSION['uid'] ?? null,
        $_SESSION['userId'] ?? null,
        $_SESSION['user']['id'] ?? null,
        $_SESSION['user']['user_id'] ?? null,
    ];

    foreach ($candidates as $candidate) {
        if (is_scalar($candidate)) {
            $value = trim((string)$candidate);
            if ($value !== '' && strlen($value) <= 100 &&
                preg_match('/^[A-Za-z0-9_.@-]+$/', $value)) {
                return $value;
            }
        }
    }

    return null;
}

/**
 * TaskWall's docs specify app_id and userid parameters but the exact iframe
 * base URL is placement-specific. Set it from the Publisher Dashboard.
 */
function tw_build_iframe_url(array $config, string $userId): ?string
{
    $base = $config['iframe_base_url'];
    if ($base === '' || $config['app_id'] === '') {
        return null;
    }

    $parts = parse_url($base);
    if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https' ||
        !empty($parts['user']) || !empty($parts['pass']) || !empty($parts['fragment']) ||
        !empty($parts['port'])) {
        return null;
    }

    $host = strtolower((string)($parts['host'] ?? ''));
    $allowedHost = $host === 'taskwall.io' || $host === 'taskwall.ai' ||
        str_ends_with($host, '.taskwall.io') || str_ends_with($host, '.taskwall.ai');
    if (!$allowedHost) {
        return null;
    }

    $query = [];
    parse_str((string)($parts['query'] ?? ''), $query);
    $query['app_id'] = $config['app_id'];
    $query['userid'] = $userId;

    $url = 'https://' . $host . (string)($parts['path'] ?? '/');
    return $url . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

function tw_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function tw_limit(string $value, int $maxLength): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength, 'UTF-8');
    }
    return substr($value, 0, $maxLength);
}

function tw_send_text(int $status, string $body): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $body;
    exit;
}
