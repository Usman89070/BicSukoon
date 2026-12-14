<?php
/**
 * Admin: "Share Videos". Upload a video (or name one already on the server),
 * give it a link https://<domain>/<name>, and share that link: it opens a
 * page with just that video. Links can be renamed, hidden or deleted.
 */
declare(strict_types=1);
require dirname(__DIR__) . '/lib/bootstrap.php';
require dirname(__DIR__) . '/lib/shares.php';
require dirname(__DIR__) . '/api/_site_url.php';

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name(SESSION_NAME);
session_set_cookie_params(['lifetime' => 0, 'path' => '/admin', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; media-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self'; form-action 'self'; frame-ancestors 'none'");

$authed = !empty($_SESSION['admin']) && ($_SESSION['expires'] ?? 0) > time();
if (!$authed) {
    header('Location: ./');   // sign in on the main admin page
    exit;
}
$_SESSION['expires'] = time() + SESSION_LIFETIME;
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = [$msg, $type]; }
function back(string $query = ''): never
{
    header('Location: shares.php' . ($query !== '' ? '?' . $query : ''));
    exit;
}

// the website's address, e.g. https://bic.org.au (one level above /admin)
$root = preg_replace('~/admin$~', '', site_root_url());
$shares = load_shares();
$find = function (string $id) use (&$shares): ?int {
    foreach ($shares as $i => $s) if (($s['id'] ?? '') === $id) return $i;
    return null;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('That video is larger than the server allows (' . ini_get('post_max_size') . '). Upload it with the File Manager into bic-videos/bic/ (or bic-videos/sukoon/) and type its file name in the form instead.', 'error');
    back('new=1');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        flash('Your session expired. Please try again.', 'error');
        back();
    }
    $action = (string) ($_POST['action'] ?? '');
    $id = (string) ($_POST['id'] ?? '');
    $i = $id !== '' ? $find($id) : null;

    if ($action === 'save') {
        $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 200);
        $site = isset(SHARE_SITES[$_POST['site'] ?? '']) ? (string) $_POST['site'] : 'bic';
        $wanted = share_slug((string) ($_POST['slug'] ?? ''));
        $fileName = trim((string) ($_POST['video_name'] ?? ''));
        $upload = $_FILES['video'] ?? null;
        $hasUpload = $upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $backTo = $i === null ? 'new=1' : 'edit=' . urlencode($id);

        $item = $i === null
            ? ['id' => bin2hex(random_bytes(6)), 'slug' => '', 'title' => '', 'site' => $site, 'video' => null, 'video_uploaded' => false, 'hidden' => false, 'created' => date('c')]
            : $shares[$i];
        if ($i !== null && $item['site'] !== $site && !empty($item['video_uploaded']) && !empty($item['video'])) {
            // the uploaded file moves to the other website's video folder
            @rename(gallery_video_dir($item['site']) . $item['video'], gallery_video_dir($site) . $item['video']);
        }
        $item['site'] = $site;
        $item['title'] = $title;

        try {
            if ($hasUpload) {
                $old = !empty($item['video_uploaded']) ? $item['video'] : null;
                $item['video'] = store_video($upload, 'share-' . ($wanted ?: share_slug($title) ?: 'video'), $site);
                $item['video_uploaded'] = true;
                if ($old && valid_video_name($old)) @unlink(gallery_video_dir($site) . $old);
            } elseif ($fileName !== '' && $fileName !== ($item['video'] ?? '')) {
                if (!gallery_video_exists($site, $fileName)) throw new RuntimeException('No video named “' . $fileName . '” was found in bic-videos/' . $site . '/. Check the spelling (spaces and capitals too) or upload it.');
                $item['video'] = $fileName;
                $item['video_uploaded'] = false;
            }
            if (empty($item['video'])) throw new RuntimeException('Add the video: upload a file, or type the file name of a video already in bic-videos/' . $site . '/.');
        } catch (RuntimeException $ex) {
            flash($ex->getMessage(), 'error');
            back($backTo);
        }

        // the link: the name typed, else from the title, else from the video's file name
        if ($wanted !== '') {
            if ($problem = share_slug_problem($wanted, $shares, $item['id'])) {
                flash($problem, 'error');
                back($backTo);
            }
            $item['slug'] = $wanted;
        } elseif ($item['slug'] === '') {
            $item['slug'] = share_free_slug(share_slug($title) ?: share_slug(pathinfo((string) $item['video'], PATHINFO_FILENAME)), $shares, $item['id']);
        }

        if ($i === null) array_unshift($shares, $item);
        else $shares[$i] = $item;
        save_shares($shares);
        flash('Saved. The link is ' . $root . '/' . $item['slug']);
        back('#s-' . $item['id']);
    }

    if ($i !== null && $action === 'toggle') {
        $shares[$i]['hidden'] = empty($shares[$i]['hidden']);
        save_shares($shares);
        flash(($shares[$i]['hidden'] ? 'Link turned off: ' : 'Link turned on: ') . $root . '/' . $shares[$i]['slug']);
        back();
    }

    if ($i !== null && $action === 'delete') {
        $s = $shares[$i];
        $stillUsed = false;   // another link may use the same file
        foreach ($shares as $k => $o) if ($k !== $i && ($o['video'] ?? '') === $s['video'] && ($o['site'] ?? '') === $s['site']) $stillUsed = true;
        if (!$stillUsed && !empty($s['video_uploaded']) && !empty($s['video']) && valid_video_name($s['video'])) @unlink(gallery_video_dir($s['site']) . $s['video']);
        array_splice($shares, $i, 1);
        save_shares($shares);
        flash('Deleted the link ' . $root . '/' . $s['slug']);
        back();
    }
    back();
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$editing = isset($_GET['edit']) && ($n = $find((string) $_GET['edit'])) !== null ? $shares[$n] : null;
$creating = isset($_GET['new']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Share Videos · Admin · Brisbane Islamic Centre</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="admin.css?v=<?= (int) @filemtime(__DIR__ . '/admin.css') ?>">
</head>
<body>
  <header class="top">
    <div class="top__inner">
      <a class="top__brand" href="./"><span class="mark" aria-hidden="true">☾</span> BIC <small>Admin</small></a>
      <nav class="top__tabs" aria-label="Lists">
        <?php foreach (COLLECTIONS as $key => $c): ?><a href="./?list=<?= e($key) ?>"><?= e($c['label']) ?></a><?php endforeach; ?>
        <a href="shares.php" aria-current="page">Share Videos</a>
      </nav>
      <nav class="top__nav">
        <a href="./?password=1">Change password</a>
      </nav>
    </div>
  </header>

  <main class="wrap">
    <?php if ($flash): ?><p class="flash flash--<?= e($flash[1]) ?>" role="status"><?= e($flash[0]) ?></p><?php endif; ?>

    <?php if ($creating || $editing): $s = $editing ?? ['id' => '', 'slug' => '', 'title' => '', 'site' => 'bic', 'video' => null, 'video_uploaded' => false]; ?>
      <form class="card form" method="post" enctype="multipart/form-data" action="shares.php">
        <h2><?= $editing ? 'Edit video link' : 'Share a video' ?></h2>
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($s['id']) ?>">
        <div class="form__fields">
          <label>Title <small>(shown above the video and in WhatsApp / Facebook previews)</small> <input name="title" value="<?= e($s['title']) ?>" maxlength="200" placeholder="e.g. Sukoon Drive update"></label>
          <label>Link <small>(optional: letters, numbers and dashes; left empty, it is made from the title)</small>
            <span class="share-link"><span class="share-link__root"><?= e($root) ?>/</span><input name="slug" value="<?= e($s['slug']) ?>" maxlength="80" placeholder="sukoon-drive-update" pattern="[A-Za-z0-9 -]*"></span>
          </label>
          <label>Website <small>(logo and colours of the video page)</small>
            <select name="site"><?php foreach (SHARE_SITES as $k => $label): ?><option value="<?= e($k) ?>" <?= $s['site'] === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
          </label>
          <?php if (!empty($s['video'])): ?><p class="muted">Current video: <code><?= e($s['video']) ?></code><?= !empty($s['video_uploaded']) ? ' (uploaded here)' : '' ?></p><?php endif; ?>
          <label>Upload a video <small>(MP4, WebM or MOV, up to <?= e(ini_get('upload_max_filesize')) ?>)</small> <input name="video" type="file" accept="video/mp4,video/webm,video/quicktime"></label>
          <label>…or the file name of a video already on the server <small>(in bic-videos/bic/ or bic-videos/sukoon/, for the website chosen above)</small> <input name="video_name" value="<?= e(empty($s['video_uploaded']) ? (string) ($s['video'] ?? '') : '') ?>" maxlength="200" placeholder="e.g. Sukoon drive update.mp4"></label>
        </div>
        <div class="form__actions"><button class="btn btn--primary" type="submit">Save and get the link</button><a class="btn" href="shares.php">Cancel</a></div>
      </form>

    <?php else: ?>
      <div class="head">
        <div>
          <h1>Share Videos</h1>
          <p class="muted">Each video gets its own link that opens a page with just that video. These videos are not listed anywhere on the website; only people with the link see them.</p>
        </div>
        <a class="btn btn--primary" href="shares.php?new=1">+ Share a video</a>
      </div>
      <?php if (!$shares): ?><p class="muted">No shared videos yet.</p><?php endif; ?>
      <ol class="list">
        <?php foreach ($shares as $n => $s): $link = $root . '/' . $s['slug']; ?>
          <li class="row row--gallery<?= !empty($s['hidden']) ? ' row--hidden' : '' ?>" id="s-<?= e($s['id']) ?>">
            <span class="row__num"><?= $n + 1 ?></span>
            <span class="row__thumb row__thumb--wide"><?php if (!empty($s['video'])): ?><video src="../videos/<?= e($s['site']) ?>/<?= e(rawurlencode($s['video'])) ?>#t=0.5" preload="metadata" muted playsinline></video><?php else: ?><span class="mono">▶</span><?php endif; ?></span>
            <span class="row__text">
              <strong><?= ($s['title'] ?? '') !== '' ? e($s['title']) : '<span class="muted">(no title)</span>' ?></strong>
              <span class="share-row__link"><a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e($link) ?></a></span>
              <span class="tag"><?= e(SHARE_SITES[$s['site']] ?? 'BIC') ?></span>
              <?php if (!empty($s['hidden'])): ?><span class="tag">Link off</span><?php endif; ?>
            </span>
            <span class="row__actions">
              <button class="btn btn--sm js-copy" type="button" data-copy="<?= e($link) ?>">Copy link</button>
              <a class="btn btn--sm" href="shares.php?edit=<?= e(urlencode($s['id'])) ?>">Edit</a>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= e($s['id']) ?>"><button class="btn btn--sm" type="submit"><?= !empty($s['hidden']) ? 'Turn on' : 'Turn off' ?></button></form>
              <form method="post" class="js-confirm" data-confirm="Delete the link <?= e($link) ?>? It will stop working. This cannot be undone."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($s['id']) ?>"><button class="btn btn--sm btn--danger" type="submit">Delete</button></form>
            </span>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </main>
  <script src="admin.js?v=<?= (int) @filemtime(__DIR__ . '/admin.js') ?>"></script>
</body>
</html>
