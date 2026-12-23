<?php
/**
 * RewardHub AdSpiritMedia S2S postback receiver.
 *
 * Configure these environment variables on your PHP hosting:
 *   ADSPIRIT_APP_ID
 *   ADSPIRIT_POSTBACK_PASSWORD
 *   REWARDHUB_DB_DSN       e.g. mysql:host=localhost;dbname=rewardhub;charset=utf8mb4
 *   REWARDHUB_DB_USER
 *   REWARDHUB_DB_PASSWORD
 *
 * This receiver maintains a separate offerwall wallet. Connect it to your
 * existing user balance system only after confirming that system's schema.
 */

declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');

$appId = getenv('ADSPIRIT_APP_ID') ?: '';
$postbackPassword = getenv('ADSPIRIT_POSTBACK_PASSWORD') ?: '';
$dsn = getenv('REWARDHUB_DB_DSN') ?: '';
$dbUser = getenv('REWARDHUB_DB_USER') ?: '';
$dbPassword = getenv('REWARDHUB_DB_PASSWORD') ?: '';

$userId = trim((string)($_GET['user_id'] ?? ''));
$rewardRaw = (string)($_GET['reward'] ?? '');
$status = (string)($_GET['status'] ?? '');
$signature = strtolower(trim((string)($_GET['sig'] ?? '')));
$offer = (string)($_GET['offer'] ?? '');
$payout = (string)($_GET['payout'] ?? '0');
$country = (string)($_GET['country'] ?? '');
$debug = (string)($_GET['debug'] ?? '0');

if ($appId === '' || $postbackPassword === '' || $dsn === '') {
    http_response_code(500);
    exit('server configuration missing');
}

if ($userId === '' || !preg_match('/^[A-Za-z0-9_-]{1,100}$/', $userId) ||
    !is_numeric($rewardRaw) || !in_array($status, ['1', '2'], true)) {
    http_response_code(400);
    exit('invalid parameters');
}

$expectedSignature = md5($appId . $userId . $postbackPassword);
if ($signature === '' || !hash_equals($expectedSignature, $signature)) {
    http_response_code(403);
    exit('invalid signature');
}

$reward = (float)$rewardRaw;
if (!is_finite($reward) || abs($reward) > 100000000) {
    http_response_code(400);
    exit('invalid reward amount');
}

// AdSpiritMedia test requests use debug=1 and do not include a valid sig.
// Signature validation above intentionally rejects those; use the dashboard's
// signature checker or a signed test URL to test this receiver.

try {
    $pdo = new PDO($dsn, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->beginTransaction();

    // Conversion ID isn't included in the documented signature, but is useful
    // for deduplication. If no transid is sent, derive a fallback identifier.
    $transId = trim((string)($_GET['transid'] ?? ''));
    if ($transId === '') {
        $transId = hash('sha256', $userId . '|' . $rewardRaw . '|' . $status . '|' . $offer . '|' . $payout);
    }

    $insert = $pdo->prepare(
        'INSERT INTO offerwall_transactions
         (trans_id, user_id, reward, status, offer_name, payout_usd, country, debug_flag, created_at)
         VALUES (:trans_id, :user_id, :reward, :status, :offer_name, :payout_usd, :country, :debug_flag, UTC_TIMESTAMP())'
    );
    try {
        $insert->execute([
            ':trans_id' => $transId,
            ':user_id' => $userId,
            ':reward' => $reward,
            ':status' => (int)$status,
            ':offer_name' => mb_substr($offer, 0, 255),
            ':payout_usd' => is_numeric($payout) ? (float)$payout : 0,
            ':country' => mb_substr($country, 0, 2),
            ':debug_flag' => $debug === '1' ? 1 : 0,
        ]);
    } catch (PDOException $e) {
        // Unique trans_id means an already-processed callback is not credited twice.
        if ($e->getCode() === '23000') {
            $pdo->commit();
            http_response_code(200);
            exit('duplicate OK');
        }
        throw $e;
    }

    $wallet = $pdo->prepare(
        'INSERT INTO offerwall_wallets (user_id, balance) VALUES (:user_id, :reward)
         ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)'
    );
    $wallet->execute([':user_id' => $userId, ':reward' => $reward]);

    $pdo->commit();
    http_response_code(200);
    echo 'OK';
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('AdSpiritMedia postback error: ' . $e->getMessage());
    http_response_code(500);
    echo 'processing error';
}
