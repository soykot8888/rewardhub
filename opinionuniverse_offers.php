<?php
declare(strict_types=1);

require_once __DIR__ . '/opinionuniverse_common.php';

$config = ou_config();
$userId = ou_logged_in_user_id();
if ($userId === null) {
    ou_send_text(401, 'Please log in to RewardHub before opening the OpinionUniverse offerwall. Connect ou_logged_in_user_id() to your real login session first.');
}

if ($config['pub_id'] === '' || $config['api_key'] === '' || $config['app_id'] === '') {
    ou_send_text(503, 'OpinionUniverse API credentials are not configured on the server.');
}

$country = $config['country'];
$detectedCountry = strtoupper((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? $_SERVER['HTTP_X_COUNTRY_CODE'] ?? ''));
if (preg_match('/^[A-Z]{2}$/', $detectedCountry)) {
    $country = $detectedCountry;
}
if ($country !== 'All' && !preg_match('/^[A-Z]{2}$/', $country)) {
    $country = 'All';
}

$userAgent = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
$platform = 'All';
if (str_contains($userAgent, 'ipad')) {
    $platform = 'iPad';
} elseif (str_contains($userAgent, 'iphone')) {
    $platform = 'iPhone';
} elseif (str_contains($userAgent, 'android')) {
    $platform = 'Android';
}

$query = http_build_query([
    'pubid' => $config['pub_id'],
    'key' => $config['api_key'],
    'app_id' => $config['app_id'],
    'platform' => $platform,
    'country' => $country,
]);
$apiUrl = 'https://api.opinionuniverse.com/publisher/offersFeed?' . $query;
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 15,
        'header' => "Accept: application/json\r\nUser-Agent: RewardHub-OpinionUniverse/1.0\r\n",
        'ignore_errors' => true,
    ],
]);
$responseBody = @file_get_contents($apiUrl, false, $context);
if ($responseBody === false) {
    http_response_code(502);
    $apiError = 'Could not reach OpinionUniverse API. Check the hosting server outbound connection.';
    $offers = [];
    $apiData = [];
} else {
    $apiData = json_decode($responseBody, true);
    $offers = $apiData['data']['response']['offers']
        ?? $apiData['data']['offers']
        ?? $apiData['offers']
        ?? [];
    $apiError = '';
    if (!is_array($offers)) {
        $offers = [];
        $apiError = 'OpinionUniverse returned an unexpected response.';
    } elseif (isset($apiData['code']) && (int)$apiData['code'] !== 200) {
        $apiError = (string)($apiData['message'] ?? 'OpinionUniverse API request failed.');
        $offers = [];
    }
}

$currencyName = (string)($apiData['data']['response']['currency_name'] ?? 'Reward Points');
$displayOffers = [];
foreach ($offers as $offer) {
    if (!is_array($offer) || empty($offer['offer_url_easy']) || empty($offer['offer_id'])) {
        continue;
    }

    $trackingUrl = (string)$offer['offer_url_easy'];
    $parts = parse_url($trackingUrl);
    $host = strtolower((string)($parts['host'] ?? ''));
    if (($parts['scheme'] ?? '') !== 'https' ||
        !($host === 'opinionuniverse.com' || str_ends_with($host, '.opinionuniverse.com'))) {
        continue;
    }

    // SID is the authenticated RewardHub user ID. SID2 is a fresh per-offer
    // click token so the postback can distinguish repeated offer clicks.
    $sourceId = bin2hex(random_bytes(16));
    $trackingUrl = str_ireplace(
        ['{YOUR_CLICK_ID}', '%7BYOUR_CLICK_ID%7D', '{YOUR_SOURCE_ID}', '%7BYOUR_SOURCE_ID%7D'],
        [rawurlencode($userId), rawurlencode($userId), rawurlencode($sourceId), rawurlencode($sourceId)],
        $trackingUrl
    );

    $displayOffers[] = [
        'id' => (string)$offer['offer_id'],
        'name' => (string)($offer['offer_name'] ?? 'Offer'),
        'description' => (string)($offer['offer_desc'] ?? $offer['call_to_action'] ?? ''),
        'payout' => (string)($offer['payout'] ?? ''),
        'image' => (string)($offer['image_url'] ?? ''),
        'url' => $trackingUrl,
        'devices' => (string)($offer['devices'] ?? 'All'),
        'loi' => (string)($offer['loi'] ?? ''),
    ];
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>OpinionUniverse Offers | RewardHub</title>
<style>
:root{color-scheme:dark;--bg:#06122e;--panel:#0d1f4a;--line:#1f3a85;--text:#eef3ff;--muted:#a8b7dc;--gold:#ffad28}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}
main{max-width:1100px;margin:0 auto;padding:28px 18px 60px}.top{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:26px}.brand{font-size:1.25rem;font-weight:850}.brand span{color:var(--gold)}a{color:inherit}.back{color:var(--muted);text-decoration:none}.intro{margin-bottom:24px}.intro h1{margin:0 0 6px;font-size:clamp(1.8rem,4vw,2.5rem)}.intro p{color:var(--muted);margin:0}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px}.offer{background:var(--panel);border:1px solid var(--line);border-radius:16px;padding:16px;display:flex;flex-direction:column;min-height:210px}.offer img{width:52px;height:52px;object-fit:contain;border-radius:10px;margin-bottom:12px}.offer h2{font-size:1.05rem;margin:0 0 7px}.offer p{color:var(--muted);font-size:.9rem;flex:1;margin:0 0 12px}.meta{display:flex;flex-wrap:wrap;gap:8px;color:var(--muted);font-size:.78rem;margin-bottom:12px}.pay{font-weight:800;color:#5df2a6;margin-bottom:10px}.go{display:block;text-align:center;background:linear-gradient(135deg,var(--gold),#ff7a18);color:#06122e;text-decoration:none;font-weight:800;border-radius:10px;padding:10px}.notice{border:1px solid var(--line);background:var(--panel);border-radius:12px;padding:16px;color:var(--muted)}
</style>
</head>
<body><main>
<header class="top"><div class="brand">Reward<span>Hub</span></div><a class="back" href="/">← Back to RewardHub</a></header>
<section class="intro"><h1>OpinionUniverse Offerwall</h1><p>Choose an available offer and complete its requirements to earn RewardHub points.</p></section>
<?php if ($apiError !== ''): ?><p class="notice"><?= ou_h($apiError) ?></p>
<?php elseif (!$displayOffers): ?><p class="notice">No offers are currently available for your country or device. Please check again later.</p>
<?php else: ?><section class="grid" aria-label="Available offers">
<?php foreach ($displayOffers as $offer): ?>
<article class="offer">
<?php if ($offer['image'] !== '' && str_starts_with($offer['image'], 'https://')): ?><img src="<?= ou_h($offer['image']) ?>" alt="" loading="lazy"><?php endif; ?>
<h2><?= ou_h($offer['name']) ?></h2>
<p><?= ou_h($offer['description']) ?></p>
<div class="meta"><span>Offer #<?= ou_h($offer['id']) ?></span><span><?= ou_h($offer['devices']) ?></span><?php if ($offer['loi'] !== ''): ?><span><?= ou_h($offer['loi']) ?> min</span><?php endif; ?></div>
<?php if (is_numeric($offer['payout'])): ?><div class="pay"><?= ou_h(number_format((float)$offer['payout'], 2)) ?> <?= ou_h($currencyName) ?></div><?php endif; ?>
<a class="go" href="<?= ou_h($offer['url']) ?>" target="_blank" rel="noopener noreferrer">Start Offer</a>
</article>
<?php endforeach; ?>
</section><?php endif; ?>
</main></body></html>
