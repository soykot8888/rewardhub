<?php
declare(strict_types=1);

require_once __DIR__ . '/opinionuniverse_common.php';

$config = ou_config();
if ($config['app_id'] === '' || $config['db_dsn'] === '') {
    ou_send_text(500, '0');
}

if ($config['enforce_postback_ip'] &&
    (string)($_SERVER['REMOTE_ADDR'] ?? '') !== $config['allowed_postback_ip']) {
    ou_send_text(403, '0');
}

$appId = trim((string)($_GET['app_id'] ?? ''));
$userId = trim((string)($_GET['user_id'] ?? ''));
$offerId = trim((string)($_GET['offer_id'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$rewardRaw = trim((string)($_GET['reward'] ?? ''));
$publisherPayoutRaw = trim((string)($_GET['publisher_payout'] ?? '0'));
$sid2 = trim((string)($_GET['sid2'] ?? ''));
$sid3 = trim((string)($_GET['sid3'] ?? ''));
$sid4 = trim((string)($_GET['sid4'] ?? ''));

if (!hash_equals($config['app_id'], $appId) ||
    $userId === '' || strlen($userId) > 100 || !preg_match('/^[A-Za-z0-9_.@-]+$/', $userId) ||
    $offerId === '' || strlen($offerId) > 64 || !preg_match('/^[A-Za-z0-9_-]+$/', $offerId) ||
    !in_array($status, ['1', '2'], true) ||
    !is_numeric($rewardRaw) || !is_finite((float)$rewardRaw) || (float)$rewardRaw < 0 || (float)$rewardRaw > 100000000 ||
    !is_numeric($publisherPayoutRaw) || !is_finite((float)$publisherPayoutRaw) || (float)$publisherPayoutRaw < 0 || (float)$publisherPayoutRaw > 100000000) {
    ou_send_text(400, '0');
}

// SID2 is generated uniquely by opinionuniverse_offers.php for each offer click.
$eventKey = hash('sha256', implode('|', [$appId, $userId, $offerId, $sid2, $sid3, $sid4]));
$reward = number_format((float)$rewardRaw, 4, '.', '');
$publisherPayout = number_format((float)$publisherPayoutRaw, 4, '.', '');

try {
    $pdo = ou_db($config);
    $pdo->beginTransaction();

    // Insert a pending row first. Its unique key serializes concurrent retries.
    $insert = $pdo->prepare(
        'INSERT IGNORE INTO opinionuniverse_transactions
         (event_key, app_id, user_id, offer_id, sid2, sid3, sid4, status, reward, publisher_payout, created_at, updated_at)
         VALUES (:event_key, :app_id, :user_id, :offer_id, :sid2, :sid3, :sid4, 0, 0, 0, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
    );
    $insert->execute([
        ':event_key' => $eventKey,
        ':app_id' => $appId,
        ':user_id' => $userId,
        ':offer_id' => $offerId,
        ':sid2' => mb_substr($sid2, 0, 128),
        ':sid3' => mb_substr($sid3, 0, 128),
        ':sid4' => mb_substr($sid4, 0, 128),
    ]);

    $select = $pdo->prepare('SELECT status, reward FROM opinionuniverse_transactions WHERE event_key = :event_key FOR UPDATE');
    $select->execute([':event_key' => $eventKey]);
    $existing = $select->fetch();
    if (!$existing) {
        throw new RuntimeException('Could not lock the transaction record.');
    }

    $currentStatus = (int)$existing['status'];
    if ($status === '1' && $currentStatus === 0) {
        $wallet = $pdo->prepare(
            'INSERT INTO offerwall_wallets (user_id, balance) VALUES (:user_id, :reward)
             ON DUPLICATE KEY UPDATE balance = balance + VALUES(balance)'
        );
        $wallet->execute([':user_id' => $userId, ':reward' => $reward]);

        $update = $pdo->prepare(
            'UPDATE opinionuniverse_transactions
             SET status = 1, reward = :reward, publisher_payout = :publisher_payout,
                 completed_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
             WHERE event_key = :event_key'
        );
        $update->execute([':reward' => $reward, ':publisher_payout' => $publisherPayout, ':event_key' => $eventKey]);
    } elseif ($status === '2' && $currentStatus === 1) {
        // Reverse only the amount actually credited. A repeated reversal cannot debit twice.
        $wallet = $pdo->prepare('UPDATE offerwall_wallets SET balance = balance - :reward WHERE user_id = :user_id');
        $wallet->execute([':reward' => $existing['reward'], ':user_id' => $userId]);

        $update = $pdo->prepare(
            'UPDATE opinionuniverse_transactions
             SET status = 2, publisher_payout = :publisher_payout,
                 reversed_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
             WHERE event_key = :event_key'
        );
        $update->execute([':publisher_payout' => $publisherPayout, ':event_key' => $eventKey]);
    } elseif ($status === '2' && $currentStatus === 0) {
        // Remember an early reversal so a delayed completion cannot credit it later.
        $update = $pdo->prepare(
            'UPDATE opinionuniverse_transactions SET status = 2, publisher_payout = :publisher_payout,
             reversed_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE event_key = :event_key'
        );
        $update->execute([':publisher_payout' => $publisherPayout, ':event_key' => $eventKey]);
    }
    // Existing status 1 + completion and status 2 + reversal are idempotent retries.

    $pdo->commit();
    ou_send_text(200, '1');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('OpinionUniverse postback error: ' . $e->getMessage());
    ou_send_text(500, '0');
}
