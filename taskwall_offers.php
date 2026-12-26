<?php
declare(strict_types=1);

require_once __DIR__ . '/taskwall_common.php';

$config = tw_config();
$userId = tw_logged_in_user_id();

if ($userId === null) {
    http_response_code(401);
    $pageTitle = 'Login required';
    $message = 'Please log in to RewardHub before opening TaskWall.';
    $iframeUrl = null;
} else {
    $iframeUrl = tw_build_iframe_url($config, $userId);
    if ($iframeUrl === null) {
        http_response_code(503);
        $pageTitle = 'TaskWall is not configured';
        $message = 'TaskWall is not active yet. The publisher App ID and exact iframe base URL must be configured on the server.';
    } else {
        $pageTitle = 'TaskWall Offerwall';
        $message = '';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="strict-origin-when-cross-origin">
<title><?= tw_h($pageTitle) ?> | RewardHub</title>
<style>
:root{color-scheme:dark;--bg:#06122e;--panel:#0d1f4a;--line:#1f3a85;--text:#eef3ff;--muted:#a8b7dc;--blue:#168cff}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}
main{max-width:1200px;margin:0 auto;padding:22px 16px 40px}.top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}.brand{font-weight:900;font-size:1.2rem}.brand span{color:#ff9a1f}.back{color:var(--muted);text-decoration:none}.head{margin:12px 0 18px}.head h1{font-size:clamp(1.6rem,4vw,2.2rem);margin:0}.head p{color:var(--muted);margin:6px 0 0}.wall{width:100%;height:min(78vh,900px);min-height:600px;border:1px solid var(--line);border-radius:16px;background:#fff}.notice{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:20px;color:var(--muted)}.notice b{display:block;color:var(--text);font-size:1.1rem;margin-bottom:6px}
@media(max-width:640px){main{padding:16px 10px 28px}.wall{height:82vh;min-height:520px;border-radius:10px}}
</style>
</head>
<body><main>
<header class="top"><div class="brand">Reward<span>Hub</span></div><a class="back" href="/">← Back to RewardHub</a></header>
<section class="head"><h1>TaskWall Offerwall</h1><p>Complete eligible offers and earn RewardHub rewards after TaskWall confirms them.</p></section>
<?php if ($iframeUrl !== null): ?>
<iframe class="wall" src="<?= tw_h($iframeUrl) ?>" title="TaskWall Offerwall" loading="eager" referrerpolicy="strict-origin-when-cross-origin" allow="clipboard-read; clipboard-write"></iframe>
<?php else: ?>
<div class="notice"><b><?= tw_h($pageTitle) ?></b><?= tw_h($message) ?></div>
<?php endif; ?>
</main></body>
</html>
