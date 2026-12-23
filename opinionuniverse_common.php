<?php
declare(strict_types=1);

/** Shared helpers for the OpinionUniverse integration.
 * Secrets are read only from hosting environment variables. */

function ou_env(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false ? $default : trim((string)$value);
}

function ou_config(): array
{
    return [
        'pub_id' => ou_env('OPINIONUNIVERSE_PUB_ID'),
        'api_key' => ou_env('OPINIONUNIVERSE_API_KEY'),
        'app_id' => ou_env('OPINIONUNIVERSE_APP_ID'),
        'db_dsn' => ou_env('REWARDHUB_DB_DSN'),
        'db_user' => ou_env('REWARDHUB_DB_USER'),
        'db_password' => ou_env('REWARDHUB_DB_PASSWORD'),
        'allowed_postback_ip' => ou_env('OPINIONUNIVERSE_POSTBACK_IP', '147.182.172.173'),
        'enforce_postback_ip' => filter_var(ou_env('OPINIONUNIVERSE_ENFORCE_IP', 'true'), FILTER_VALIDATE_BOOLEAN),
        'country' => strtoupper(ou_env('OPINIONUNIVERSE_COUNTRY', 'All')),
    ];
}

function ou_db(array $config): PDO
{
    if ($config['db_dsn'] === '' || $config['db_user'] === '') {
        throw new RuntimeException('Database configuration is missing.');
    }

    return new PDO($config['db_dsn'], $config['db_user'], $config['db_password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

/**
 * Adapt this function to the authenticated session key used by the live site.
 * The current repository contains a static HTML demo, not a login backend.
 */
function ou_logged_in_user_id(): ?string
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
            if ($value !== '' && strlen($value) <= 100 && preg_match('/^[A-Za-z0-9_.@-]+$/', $value)) {
                return $value;
            }
        }
    }

    return null;
}

function ou_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ou_send_text(int $status, string $body): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $body;
    exit;
}
