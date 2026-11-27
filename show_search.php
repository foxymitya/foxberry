<?php
/**
 * Blogzilla — поиск по архиву (HTML редирект на index.php?q=... или JSON API ?format=json).
 *
 * @package Blogzilla
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/inc/bootstrap.inc.php';
$format = strtolower((string) ($_GET['format'] ?? 'html'));
bz_enforce_site_lock($format === 'json');
require_once includes_directory . '/show.news.php';

$q = trim((string) ($_GET['q'] ?? $_GET['story'] ?? ''));

if ($format === 'json') {
    header('Content-Type: application/json; charset=UTF-8');
    $res = bz_query_posts([
        'q'        => $q,
        'source'   => trim((string) ($_GET['source'] ?? '')),
        'tag'      => trim((string) ($_GET['tag'] ?? '')),
        'per_page' => min(100, max(1, (int) ($_GET['limit'] ?? 20))),
        'page'     => max(1, (int) ($_GET['page'] ?? 1)),
    ]);

    $items = array_map(fn(array $p): array => [
        'id'          => (int) ($p['id'] ?? 0),
        'title'       => (string) ($p['title'] ?? ''),
        'date'        => bz_format_date($p['date'] ?? 0),
        'date_iso'    => bz_format_date($p['date'] ?? 0, 'Y-m-d'),
        'source'      => (string) ($p['source'] ?? 'manual'),
        'source_name' => bz_source_label((string) ($p['source'] ?? 'manual')),
        'tags'        => bz_parse_tags($p['tags'] ?? []),
        'url'         => bz_post_url($p),
        'snippet'     => mb_substr(trim(strip_tags(bz_format_post_content((string) ($p['short_story'] ?? ''), (string) ($p['format'] ?? 'html')))), 0, 220, 'UTF-8'),
    ], $res['posts']);

    echo json_encode([
        'query' => $q,
        'total' => $res['total'],
        'page'  => $res['page'],
        'items' => $items,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

bz_redirect(bz_url('index.php', ['q' => $q]));
