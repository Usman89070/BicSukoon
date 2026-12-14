<?php
/**
 * A shared video's own page: https://<domain>/<slug> (routed here by
 * .htaccess). Shows just that video. An address that is not a shared video
 * gets the starting page, as before.
 */
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/shares.php';
require __DIR__ . '/api/_site_url.php';

$slug = (string) ($_GET['s'] ?? '');
$share = preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) ? find_share($slug) : null;
if (!$share || !empty($share['hidden']) || empty($share['video'])) {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    exit;
}

$site = isset(SHARE_SITES[$share['site'] ?? '']) ? $share['site'] : 'bic';
$e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$root = site_root_url();
// no title: the video's file name, e.g. "Eid open day"
$title = trim((string) ($share['title'] ?? '')) ?: (trim((string) preg_replace('/[_-]+/', ' ', pathinfo((string) $share['video'], PATHINFO_FILENAME))) ?: SHARE_SITES[$site]);
$videoPath = '/videos/' . $site . '/' . rawurlencode((string) $share['video']);
$picture = glob(__DIR__ . '/assets/portal-' . $site . '-1600-*.webp')[0] ?? null;
$pictureUrl = $picture ? $root . '/assets/' . basename($picture) : null;
$siteUrl = $root . '/' . $site . '/';
$theme = $site === 'sukoon' ? ['#1a1410', '#cb9b61'] : ['#0d0a2b', '#b4aeeb'];

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
?><!doctype html>
<html lang="en-AU">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($title) ?> · <?= $e(SHARE_SITES[$site]) ?></title>
<meta name="description" content="<?= $e($title) ?> — a video from <?= $e(SHARE_SITES[$site]) ?>.">
<link rel="canonical" href="<?= $e($root . '/' . $slug) ?>">
<meta property="og:type" content="video.other">
<meta property="og:site_name" content="<?= $e(SHARE_SITES[$site]) ?>">
<meta property="og:title" content="<?= $e($title) ?>">
<meta property="og:url" content="<?= $e($root . '/' . $slug) ?>">
<meta property="og:video" content="<?= $e($root . $videoPath) ?>">
<meta property="og:video:secure_url" content="<?= $e($root . $videoPath) ?>">
<meta property="og:video:type" content="video/mp4">
<?php if ($pictureUrl): ?><meta property="og:image" content="<?= $e($pictureUrl) ?>"><meta name="twitter:image" content="<?= $e($pictureUrl) ?>"><?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="<?= $e($theme[0]) ?>">
<link rel="icon" href="<?= $e($root) ?>/favicon-<?= $site ?>.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&display=swap">
<style>
*{box-sizing:border-box;margin:0}
body{min-height:100svh;display:flex;flex-direction:column;align-items:center;gap:22px;padding:24px 16px 32px;background:radial-gradient(80% 60% at 50% 0%,rgba(255,255,255,.08),transparent 70%),<?= $theme[0] ?>;color:#fff;font:16px/1.5 Manrope,system-ui,sans-serif}
.logo{display:block;height:<?= $site === 'sukoon' ? 64 : 48 ?>px;width:auto}
.player{width:min(1100px,100%);border-radius:22px;overflow:hidden;background:#000;box-shadow:0 40px 90px -40px rgba(0,0,0,.9)}
video{display:block;width:100%;max-height:calc(100svh - 230px);background:#000}
h1{font-weight:600;font-size:clamp(1.2rem,1rem + 1vw,1.7rem);text-align:center;max-width:900px}
.row{display:flex;flex-wrap:wrap;gap:10px;justify-content:center}
.btn{display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:999px;border:1px solid rgba(255,255,255,.35);color:#fff;text-decoration:none;font-weight:600;font-size:.9rem;background:transparent;cursor:pointer;font-family:inherit}
.btn--main{background:<?= $theme[1] ?>;border-color:<?= $theme[1] ?>;color:<?= $theme[0] ?>}
.btn:hover,.btn:focus-visible{filter:brightness(1.08)}
.note{font-size:.8rem;color:rgba(255,255,255,.65);text-align:center}
</style>
</head>
<body>
<a href="<?= $e($siteUrl) ?>"><img class="logo" src="<?= $e($root) ?>/share-assets/<?= $site ?>.png" alt="<?= $e(SHARE_SITES[$site]) ?>"></a>
<div class="player">
  <video id="v" src="<?= $e($videoPath) ?>" controls playsinline preload="auto" autoplay muted></video>
</div>
<h1><?= $e($title) ?></h1>
<div class="row">
  <button class="btn btn--main" id="sound" type="button">🔊 Play with sound</button>
  <a class="btn" href="<?= $e($siteUrl) ?>">Visit the <?= $e(SHARE_SITES[$site]) ?> website →</a>
</div>
<p class="note">All images and videos are architectural visualisations only</p>
<script>
(function () {
  var v = document.getElementById('v'), b = document.getElementById('sound')
  b.addEventListener('click', function () { v.muted = false; v.currentTime = 0; v.play(); b.style.display = 'none' })
  v.addEventListener('volumechange', function () { if (!v.muted) b.style.display = 'none' })
})()
</script>
</body>
</html>
