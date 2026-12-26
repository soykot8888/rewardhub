<?php
declare(strict_types=1);

/**
 * RewardHub TaskWall server-to-server postback receiver.
 * TaskWall's published postback macros do not include a transaction ID or
 * reversal status. This endpoint therefore credits positive user_amount
 * callbacks once per deterministic event key; it does not process chargebacks.
 */

require_once __DIR__ . '/taskwall_common.php';

$config = tw_config();
$expectedPassword = $config['postback_password'];
if ($expectedPassword === '') {
    tw_send_text(500, 'server configuration missing');
}

// TaskWall's example uses $_REQUEST; accept GET and POST without cookies.
$params = array_merge($_GET, $_POST);
$receivedPassword = (string)($params['password'] ?? '');
if ($receivedPassword === '' || !hash_equals($expectedPassword, $receivedPassword)) {
    tw_send_text(403, 'invalid password');
}

$userId = trim((string)($params['userid'] ?? ''));
$amountRaw = trim((string)($params['user_amount'] ?? ''));
$offerId = trim((string)($params['offer_id'] ?? ''));
$offerName = trim((string)($params['offer_name'] ?? ''));
$date = trim((string)($params['date'] ?? ''));
$payoutRaw = trim((string)($params['payout'] ?? '0'));
$currencyName = trim((string)($params['currency_name'] ?? ''));
$appName = trim((string)($params['app_name'] ?? ''));
$ipAddress = trim((string)($params['ip_address'] ?? ''));

if ($userId === '' || !preg_match('/^[A-Za-z0-9_.@-]{1,100}$/', $userId) ||
    !is_numeric($amountRaw) || !is_numeric($payoutRaw) ||
    $offerId === '' || $date === '') {
    tw_send_text(400, 'invalid parameters');
}

$amount = (float)$amountRaw;
$payout = (float)$payoutRaw;
if (!is_finite($amount) || $amount <= 0 || $amount > 100000000 ||
    !is_finite($payout) || $payout < 0 || $payout > 100000000) {
    tw_send_text(400, 'invalid reward amount');
}

// A transaction ID is not listed in TaskWall's published macro table.
// Use the fields they do publish to make retries idempotent.
$eventKey = hash('sha256', implode("\0", [
    $userId,
    $offerId,
    $date,
    $amountRaw,
    $offerName,
    $payoutRaw,
]));

try {
    $pdo = tw_db($config);
    $pdo->beginTransaction();

    $insert = $pdo->prepare(
        'INSERT INTO taskwall_transactions
         (event_key, user_id, offer_id, offer_name, reward, payout_usd, currency_name,
          app_name, ip_address, callback_date, created_at)
         VALUES
         (:event_key, :user_id, :offer_id, :offer_name, :reward, :payout_usd, :currency_name,
          :app_name, :ip_address, :callback_date, UTC_TIMESTAMP())'
    );

    try {
        $insert->execute([
            ':event_key' => $eventKey,
            ':user_id' => $userId,
            ':offer_id' => tw_limit($offerId, 100),
            ':offer_name' => tw_limit($offerName, 255),
            ':reward' => number_format($amount, 4, '.', ''),
            ':payout_usd' => number_format($payout, 4, '.', ''),
            ':currency_name' => tw_limit($currencyName, 64),
            ':app_name' => tw_limit($appName, 128),
            ':ip_address' => filter_var($ipAddress, FILTER_VALIDATE_IP) ? $ipAddress : '',
            ':callback_date' => tw_limit($date, 64),
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            $pdo->rollBack();
            tw_send_text(200, 'duplicate OK');
        }
        throw $e;
    }

    $wallet = $pdo->prepare(
        'INSERT INTO offerwall_wallets (user_id, balance)
         VALUES (:user_id, :reward)
         ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)'
    );
    $wallet->execute([
        ':user_id' => $userId,
        ':reward' => number_format($amount, 4, '.', ''),
    ]);

    $pdo->commit();
    tw_send_text(200, 'OK');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('TaskWall postback error: ' . $e->getMessage());
    tw_send_text(500, 'processing error');
}
