<?php
/**
 * Shared video links: a video uploaded (or named) in the admin panel's
 * "Share Videos" page gets its own address, https://<domain>/<slug>, that
 * opens a simple page with just that video. Saved in bic-data/shares.json.
 */
declare(strict_types=1);

const SHARE_SITES = ['bic' => 'Brisbane Islamic Centre', 'sukoon' => 'Sukoon Village'];
// first parts of addresses the website itself uses: never a video link
const SHARE_RESERVED = ['bic', 'sukoon', 'admin', 'api', 'assets', 'videos', 'lib', 'gallery-builtin', 'share-assets', 'cgi-bin',
    'well-known', 'index', 'share', 'robots', 'sitemap', 'sitemap-home', 'favicon', 'favicon-bic', 'favicon-sukoon', 'favicon-portal',
    'web', 'redirects', 'v', 'www', 'mail', 'cpanel', 'webmail', 'ftp'];

function shares_file(): string { return data_dir() . '/shares.json'; }

/** All shared videos, newest first. */
function load_shares(): array
{
    $items = read_json(shares_file(), ['items' => []])['items'] ?? [];
    return array_values(array_filter($items, 'is_array'));
}

function save_shares(array $items): void
{
    write_json(shares_file(), ['updated' => date('c'), 'items' => array_values($items)]);
}

/** The link's last part from any text: "Sukoon Drive Update!" → "sukoon-drive-update". */
function share_slug(string $text): string
{
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii)), '-');
    return substr($slug, 0, 80);
}

/** Why a slug cannot be used (null when it can), ignoring the share with id $self. */
function share_slug_problem(string $slug, array $items, ?string $self = null): ?string
{
    if ($slug === '' || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) return 'Use letters, numbers and dashes only.';
    if (in_array($slug, SHARE_RESERVED, true) || is_file(dirname(__DIR__) . '/' . $slug) || is_dir(dirname(__DIR__) . '/' . $slug)) {
        return '“' . $slug . '” is already used by the website. Please choose another name.';
    }
    foreach ($items as $s) if (($s['slug'] ?? '') === $slug && ($s['id'] ?? '') !== $self) return '“' . $slug . '” is already used by another video. Please choose another name.';
    return null;
}

/** A free slug based on $base (adds -2, -3 … when taken). */
function share_free_slug(string $base, array $items, ?string $self = null): string
{
    $base = $base !== '' ? $base : 'video';
    if (share_slug_problem($base, $items, $self) === null) return $base;
    for ($n = 2; $n < 1000; $n++) {
        $try = substr($base, 0, 75) . '-' . $n;
        if (share_slug_problem($try, $items, $self) === null) return $try;
    }
    return $base . '-' . bin2hex(random_bytes(3));
}

function find_share(string $slug): ?array
{
    foreach (load_shares() as $s) if (($s['slug'] ?? '') === $slug) return $s;
    return null;
}
