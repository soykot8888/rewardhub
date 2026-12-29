<?php
declare(strict_types=1);

/**
 * RewardTym mobile-friendly launch endpoint.
 *
 * Required server environment variable:
 *   REWARDTYM_PARTNER_ID
 *
 * This redirects directly to RewardTym instead of embedding its mobile
 * hand-off screen inside another iframe. The user ID is read only from the
 * authenticated RewardHub session; it is never accepted from the URL.
 */

function rt_html(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rt_page(int $status, string $heading, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    ?>
    <!doctype html>
    <html lang="en">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <meta name="referrer" content="strict-origin-when-cross-origin">
      <title><?= rt_html($heading) ?> | RewardHub</title>
      <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:22px;background:#06122e;color:#eef3ff;font:16px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif}
        main{width:min(100%,560px);padding:26px;border:1px solid #1f3a85;border-radius:18px;background:#0d1f4a}
        h1{margin:0 0 8px;font-size:1.45rem}
        p{margin:0;color:#a8b7dc}
        a{display:inline-block;margin-top:20px;color:#9cc4ff;text-decoration:none}
      </style>
    </head>
    <body><main><h1><?= rt_html($heading) ?></h1><p><?= rt_html($message) ?></p><a href="/">← Back to RewardHub</a></main></body>
    </html>
    <?php
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$userCandidates = [
    $_SESSION['user_id'] ?? null,
    $_SESSION['uid'] ?? null,
    $_SESSION['userId'] ?? null,
    $_SESSION['user']['id'] ?? null,
    $_SESSION['user']['user_id'] ?? null,
];

$userId = null;
foreach ($userCandidates as $candidate) {
    if (!is_scalar($candidate)) {
        continue;
    }

    $candidate = trim((string)$candidate);
    // RewardTym expects a stable internal ID, not an email address.
    if ($candidate !== '' && strlen($candidate) <= 100 &&
        preg_match('/^[A-Za-z0-9_.-]+$/', $candidate) &&
        filter_var($candidate, FILTER_VALIDATE_EMAIL) === false) {
        $userId = $candidate;
        break;
    }
}

if ($userId === null) {
    rt_page(
        401,
        'Login required',
        'Please log in to RewardHub before opening the RewardTym Offerwall. The offerwall needs your authenticated RewardHub user ID.'
    );
}

$partnerId = trim((string)(getenv('REWARDTYM_PARTNER_ID') ?: ''));
if ($partnerId === '' || strlen($partnerId) > 200 ||
    !preg_match('/^[A-Za-z0-9_.-]+$/', $partnerId)) {
    rt_page(
        503,
        'RewardTym is not configured',
        'Set the REWARDTYM_PARTNER_ID environment variable in your hosting control panel to the Partner ID from your RewardTym publisher account.'
    );
}

$offerwallUrl = 'https://rewardtym.online/offerwall?' . http_build_query(
    ['partnerid' => $partnerId, 'userid' => $userId],
    '',
    '&',
    PHP_QUERY_RFC3986
);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Location: ' . $offerwallUrl, true, 302);
exit;
