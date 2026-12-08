<?php
/**
 * Foxberry — лёгкий REST JSON API для сторонних приложений
 * (Telegram-боты, iOS Shortcuts, Obsidian, CLI-скрипты и т.д.).
 *
 * Авторизация:
 *   Authorization: Bearer <token>
 *   или X-API-Key: <token>
 *
 * Эндпоинты:
 *   GET             api.php?action=ping
 *   GET             api.php?action=posts[&limit=20&offset=0&source=...&tag=...&category=...&status=...]
 *   GET             api.php?action=post&id=N
 *   POST            api.php?action=create_post         (требует токен)
 *   POST|PUT|PATCH  api.php?action=update_post&id=N    (требует токен)
 *   POST|DELETE     api.php?action=delete_post&id=N    (требует токен)
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/inc/bootstrap.inc.php';
require_once includes_directory . '/show.news.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');

function bz_api_json(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

function bz_api_extract_token(): string
{
    $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($auth === '' && function_exists('getallheaders')) {
        foreach (getallheaders() ?: [] as $k => $v) {
            if (strtolower((string) $k) === 'authorization') {
                $auth = (string) $v;
                break;
            }
        }
    }
    if (preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $auth, $m)) {
        return trim($m[1]);
    }
    if (!empty($_SERVER['HTTP_X_API_KEY'])) {
        return trim((string) $_SERVER['HTTP_X_API_KEY']);
    }
    if (function_exists('getallheaders')) {
        foreach (getallheaders() ?: [] as $k => $v) {
            if (strtolower((string) $k) === 'x-api-key') {
                return trim((string) $v);
            }
        }
    }
    return '';
}

function bz_api_read_input(): array
{
    $raw = (string) file_get_contents('php://input');
    if (trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return is_array($_POST) ? $_POST : [];
}

function bz_api_capabilities(): array
{
    $base = [
        'markdown'        => true,
        'scheduled_posts' => true,
        'rbac'            => true,
    ];
    return (array) bz_apply_filters('api_capabilities', $base);
}

function bz_api_serialize_post(array $p): array
{
    $format = (string) ($p['format'] ?? 'html');
    $shortRaw = (string) ($p['short_story'] ?? '');
    $fullRaw = (string) ($p['full_story'] ?? '');
    $srcKey = (string) ($p['source'] ?? '');
    $srcUrl = (string) ($p['source_url'] ?? '');

    $payload = [
        'id'                => (int) ($p['id'] ?? 0),
        'title'             => (string) ($p['title'] ?? ''),
        'date'              => (int) ($p['date'] ?? 0),
        'date_iso'          => bz_format_date($p['date'] ?? 0, 'c'),
        'author'            => (string) ($p['author'] ?? 'admin'),
        'format'            => $format,
        'short_story'       => $shortRaw,
        'full_story'        => $fullRaw,
        'short_html'        => bz_format_post_content($shortRaw, $format),
        'full_html'         => $fullRaw !== '' ? bz_format_post_content($fullRaw, $format) : '',
        'category'          => (string) ($p['category'] ?? ''),
        'tags'              => bz_parse_tags($p['tags'] ?? []),
        'source'            => $srcKey,
        'source_label'      => bz_source_label($srcKey, $srcUrl),
        'source_url'        => $srcUrl,
        'moderation_status' => (string) ($p['moderation_status'] ?? 'approved'),
        'scheduled'         => bz_is_post_scheduled($p),
        'hidden'            => !empty($p['hidden']),
        'sticky'            => !empty($p['sticky']),
        'views'             => (int) ($p['views'] ?? 0),
        'comments'          => (int) ($p['comments'] ?? 0),
        'xfields'           => is_array($p['xfields'] ?? null) ? $p['xfields'] : [],
        'post_type'         => bz_is_page($p) ? 'page' : 'post',
        'slug'              => (string) ($p['url'] ?? ''),
        'show_in_nav'       => !empty($p['show_in_nav']),
        'nav_order'         => (int) ($p['nav_order'] ?? 0),
        'allow_comments'    => array_key_exists('allow_comments', $p) ? !empty($p['allow_comments']) : !bz_is_page($p),
        'url'               => bz_post_url($p),
    ];

    return (array) bz_apply_filters('api_serialize_post', $payload, $p);
}

// 1. Проверяем, включён ли API
if (!bz_config('api_enabled', false)) {
    bz_api_json(403, ['ok' => false, 'error' => 'REST API is disabled in settings.']);
}

// 2. Проверяем API-токен (SHA-256 + hash_equals)
$providedToken = bz_api_extract_token();
$storedTokenHash = trim((string) bz_config('api_token_hash', ''));
$isAuthed = ($providedToken !== '' && $storedTokenHash !== '' && hash_equals($storedTokenHash, hash('sha256', $providedToken)));

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = strtolower(trim((string) ($_GET['action'] ?? 'ping')));

// 3. При включённом site_lock_enabled даже GET-запросы требуют валидный API-токен
if (bz_config('site_lock_enabled', false) && !$isAuthed) {
    bz_api_json(401, ['ok' => false, 'error' => 'Site is locked. Valid API token required.']);
}

// 4. Роутинг эндпоинтов
if ($action === 'ping' || $action === 'capabilities') {
    if ($method !== 'GET') {
        bz_api_json(405, ['ok' => false, 'error' => 'Method not allowed. Use GET.']);
    }
    $payload = [
        'ok'            => true,
        'engine'        => FOXBERRY_NAME,
        'authenticated' => $isAuthed,
        'site_lock'     => (bool) bz_config('site_lock_enabled', false),
        'noindex'       => bz_is_noindex_active(),
    ];
    if ($isAuthed) {
        $payload['version']        = FOXBERRY_VERSION;
        $payload['active_plugins'] = array_values(array_map('strval', (array) bz_config('active_plugins', [])));
        $payload['capabilities']   = bz_api_capabilities();
    }
    bz_api_json(200, $payload);
}

if ($action === 'posts') {
    if ($method !== 'GET') {
        bz_api_json(405, ['ok' => false, 'error' => 'Method not allowed. Use GET.']);
    }

    $limit = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
    $offset = max(0, (int) ($_GET['offset'] ?? 0));
    $statusFilter = trim((string) ($_GET['status'] ?? ''));

    // Фильтр по скрытым/неотмодерированным статусам доступен только авторизованному токену
    $includeHidden = false;
    if ($statusFilter !== '' && in_array($statusFilter, ['pending', 'hidden', 'all'], true)) {
        if (!$isAuthed) {
            bz_api_json(401, ['ok' => false, 'error' => 'Authentication required to view non-public posts.']);
        }
        $includeHidden = true;
    }

    $typeFilter = strtolower(trim((string) ($_GET['type'] ?? 'post')));
    if (!in_array($typeFilter, ['post', 'page', 'all'], true)) {
        $typeFilter = 'post';
    }

    $res = bz_query_posts([
        'post_type'      => $typeFilter === 'all' ? 'any' : $typeFilter,
        'source'         => trim((string) ($_GET['source'] ?? '')),
        'tag'            => trim((string) ($_GET['tag'] ?? '')),
        'category'       => trim((string) ($_GET['category'] ?? '')),
        'q'              => trim((string) ($_GET['q'] ?? '')),
        'include_hidden' => $includeHidden,
        'per_page'       => 100000,
        'page'           => 1,
    ]);

    $rows = $res['posts'];
    if ($statusFilter !== '' && $statusFilter !== 'all') {
        $rows = array_values(array_filter(
            $rows,
            fn(array $r): bool => (string) ($r['moderation_status'] ?? 'approved') === $statusFilter
        ));
    }

    $total = count($rows);
    $sliced = array_slice($rows, $offset, $limit);

    bz_api_json(200, [
        'ok'     => true,
        'total'  => $total,
        'limit'  => $limit,
        'offset' => $offset,
        'posts'  => array_map('bz_api_serialize_post', $sliced),
    ]);
}

if ($action === 'post') {
    if ($method !== 'GET') {
        bz_api_json(405, ['ok' => false, 'error' => 'Method not allowed. Use GET.']);
    }
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        bz_api_json(400, ['ok' => false, 'error' => 'Parameter "id" is required.']);
    }
    $res = bz_query_posts(['id' => $id, 'include_hidden' => $isAuthed, 'per_page' => 1]);
    if (empty($res['posts'])) {
        bz_api_json(404, ['ok' => false, 'error' => 'Post not found.']);
    }
    bz_api_json(200, [
        'ok'   => true,
        'post' => bz_api_serialize_post($res['posts'][0]),
    ]);
}

if ($action === 'create_post') {
    if ($method !== 'POST') {
        bz_api_json(405, ['ok' => false, 'error' => 'Method not allowed. Use POST.']);
    }
    if (!$isAuthed) {
        bz_api_json(401, ['ok' => false, 'error' => 'Valid API token required.']);
    }

    $data = bz_api_read_input();
    $title = trim((string) ($data['title'] ?? ''));
    $short = trim((string) ($data['short_story'] ?? $data['content'] ?? ''));
    $full = trim((string) ($data['full_story'] ?? ''));

    if ($title === '' && $short === '') {
        bz_api_json(400, ['ok' => false, 'error' => 'Fields "title" and "short_story" (or "content") are required.']);
    }
    if ($title === '') {
        $plain = trim((string) preg_replace('/\s+/u', ' ', strip_tags($short)));
        $title = mb_substr($plain, 0, 72, 'UTF-8') ?: bz_t('post.untitled');
    }

    $format = strtolower(trim((string) ($data['format'] ?? 'markdown')));
    if (!in_array($format, ['markdown', 'html'], true)) {
        $format = 'markdown';
    }

    $rawDate = $data['date'] ?? time();
    $ts = is_numeric($rawDate) ? (int) $rawDate : (strtotime((string) $rawDate) ?: time());

    $status = (string) ($data['moderation_status'] ?? 'approved');
    if (!in_array($status, ['approved', 'edited', 'pending', 'hidden'], true)) {
        $status = 'approved';
    }
    $hidden = ($status === 'hidden' || $status === 'pending') ? 1 : 0;

    $xfields = is_array($data['xfields'] ?? null) ? $data['xfields'] : [];
    $xfields = (array) bz_apply_filters('api_save_post', $xfields, $data, null);

    $postType = (strtolower(trim((string) ($data['post_type'] ?? 'post'))) === 'page') ? 'page' : 'post';
    $rawSlug = trim((string) ($data['slug'] ?? $data['url'] ?? ''));
    if ($postType === 'page') {
        if ($rawSlug !== '') {
            $slugVal = bz_sanitize_page_slug($rawSlug);
            if (bz_page_slug_is_taken($slugVal, 0)) {
                bz_api_json(409, ['ok' => false, 'error' => 'Page slug "' . $slugVal . '" is already in use.']);
            }
        } else {
            $slugVal = bz_make_unique_page_slug($title, 0);
        }
    } else {
        if ($rawSlug !== '') {
            $slugVal = bz_sanitize_post_slug($rawSlug);
            if ($slugVal === '' || bz_post_slug_is_taken($slugVal, 0)) {
                bz_api_json(409, ['ok' => false, 'error' => 'Post slug "' . ($slugVal !== '' ? $slugVal : $rawSlug) . '" is invalid or already in use.']);
            }
        } else {
            $slugVal = bz_make_unique_post_slug($title, 0);
        }
    }

    $newId = $sql->insert([
        'table'  => 'news',
        'values' => [
            'date'              => $ts,
            'author'            => trim((string) ($data['author'] ?? 'admin')) ?: 'admin',
            'title'             => $title,
            'short'             => mb_strlen($short, 'UTF-8'),
            'full'              => mb_strlen($full, 'UTF-8'),
            'category'          => trim((string) ($data['category'] ?? '')),
            'url'               => $slugVal,
            'hidden'            => $hidden,
            'sticky'            => !empty($data['sticky']) ? 1 : 0,
            'source'            => $postType === 'page' ? '' : (trim((string) ($data['source'] ?? 'api')) ?: 'api'),
            'source_url'        => bz_safe_http_url((string) ($data['source_url'] ?? '')),
            'tags'              => bz_parse_tags($data['tags'] ?? []),
            'moderation_status' => $status,
            'author_note'       => trim((string) ($xfields['author_note'] ?? '')),
            'format'            => $format,
            'xfields'           => $xfields,
            'post_type'         => $postType,
            'show_in_nav'       => !empty($data['show_in_nav']) ? 1 : 0,
            'nav_order'         => (int) ($data['nav_order'] ?? 0),
            'allow_comments'    => array_key_exists('allow_comments', $data) ? (!empty($data['allow_comments']) ? 1 : 0) : ($postType === 'page' ? 0 : 1),
        ],
    ]);

    if (!$newId) {
        bz_api_json(500, ['ok' => false, 'error' => 'Failed to create post.']);
    }

    $sql->insert([
        'table'  => 'story',
        'values' => [
            'post_id' => (int) $newId,
            'short'   => $short,
            'full'    => $full,
        ],
    ]);
    if ($postType === 'page' && function_exists('bz_menu_sync_page')) {
        bz_menu_sync_page((int) $newId, !empty($data['show_in_nav']));
    }
    bz_cache_clear();
    bz_audit_log('api_post_create', 'Создана запись #' . (int) $newId . ' через REST API', ['id' => 0, 'username' => 'api', 'usergroup' => BZ_ROLE_ADMIN]);

    $created = bz_query_posts(['id' => (int) $newId, 'include_hidden' => true, 'per_page' => 1]);
    bz_api_json(201, [
        'ok'   => true,
        'id'   => (int) $newId,
        'post' => !empty($created['posts']) ? bz_api_serialize_post($created['posts'][0]) : null,
    ]);
}

if ($action === 'update_post') {
    if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
        bz_api_json(405, ['ok' => false, 'error' => 'Method not allowed. Use POST, PUT, or PATCH.']);
    }
    if (!$isAuthed) {
        bz_api_json(401, ['ok' => false, 'error' => 'Valid API token required.']);
    }

    $data = bz_api_read_input();
    $id = (int) ($_GET['id'] ?? $data['id'] ?? 0);
    if ($id <= 0) {
        bz_api_json(400, ['ok' => false, 'error' => 'Parameter "id" is required.']);
    }

    $existing = bz_query_posts(['id' => $id, 'include_hidden' => true, 'per_page' => 1]);
    if (empty($existing['posts'])) {
        bz_api_json(404, ['ok' => false, 'error' => 'Post not found.']);
    }
    $cur = $existing['posts'][0];

    $newsValues = [];
    if (array_key_exists('title', $data)) {
        $newsValues['title'] = trim((string) $data['title']);
    }
    if (array_key_exists('date', $data)) {
        $d = $data['date'];
        $newsValues['date'] = is_numeric($d) ? (int) $d : (strtotime((string) $d) ?: (int) $cur['date']);
    }
    if (array_key_exists('author', $data)) {
        $newsValues['author'] = trim((string) $data['author']);
    }
    if (array_key_exists('category', $data)) {
        $newsValues['category'] = trim((string) $data['category']);
    }
    if (array_key_exists('source', $data)) {
        $newsValues['source'] = trim((string) $data['source']);
    }
    if (array_key_exists('source_url', $data)) {
        $newsValues['source_url'] = bz_safe_http_url((string) $data['source_url']);
    }
    if (array_key_exists('tags', $data)) {
        $newsValues['tags'] = bz_parse_tags($data['tags']);
    }
    if (array_key_exists('format', $data)) {
        $fmt = strtolower(trim((string) $data['format']));
        if (in_array($fmt, ['markdown', 'html'], true)) {
            $newsValues['format'] = $fmt;
        }
    }
    if (array_key_exists('moderation_status', $data)) {
        $st = (string) $data['moderation_status'];
        if (in_array($st, ['approved', 'edited', 'pending', 'hidden'], true)) {
            $newsValues['moderation_status'] = $st;
            $newsValues['hidden'] = ($st === 'hidden' || $st === 'pending') ? 1 : 0;
        }
    }
    if (array_key_exists('sticky', $data)) {
        $newsValues['sticky'] = !empty($data['sticky']) ? 1 : 0;
    }
    if (array_key_exists('post_type', $data)) {
        $pt = strtolower(trim((string) $data['post_type']));
        if (in_array($pt, ['post', 'page'], true)) {
            $newsValues['post_type'] = $pt;
        }
    }
    $effectiveType = (string) ($newsValues['post_type'] ?? (bz_is_page($cur) ? 'page' : 'post'));
    if (array_key_exists('slug', $data) || array_key_exists('url', $data)) {
        $rawSlug = trim((string) ($data['slug'] ?? $data['url']));
        if ($rawSlug !== '') {
            if ($effectiveType === 'page') {
                $newSlug = bz_sanitize_page_slug($rawSlug);
                if (bz_page_slug_is_taken($newSlug, $id)) {
                    bz_api_json(409, ['ok' => false, 'error' => 'Page slug "' . $newSlug . '" is already in use.']);
                }
            } else {
                $newSlug = bz_sanitize_post_slug($rawSlug);
                if ($newSlug === '' || bz_post_slug_is_taken($newSlug, $id)) {
                    bz_api_json(409, ['ok' => false, 'error' => 'Post slug "' . ($newSlug !== '' ? $newSlug : $rawSlug) . '" is invalid or already in use.']);
                }
            }
            $newsValues['url'] = $newSlug;
        }
    } elseif ($effectiveType === 'page' && !bz_is_page($cur)) {
        $curSlug = trim((string) ($cur['url'] ?? ''));
        if ($curSlug === '' || bz_page_slug_is_taken($curSlug, $id)) {
            $newsValues['url'] = bz_make_unique_page_slug($curSlug !== '' ? $curSlug : (string) ($cur['title'] ?? 'page'), $id);
        }
    }
    if (array_key_exists('show_in_nav', $data)) {
        $newsValues['show_in_nav'] = !empty($data['show_in_nav']) ? 1 : 0;
    }
    if (array_key_exists('nav_order', $data)) {
        $newsValues['nav_order'] = (int) $data['nav_order'];
    }
    if (array_key_exists('allow_comments', $data)) {
        $newsValues['allow_comments'] = !empty($data['allow_comments']) ? 1 : 0;
    }

    $curXfields = is_array($cur['xfields'] ?? null) ? $cur['xfields'] : [];
    if (array_key_exists('xfields', $data) && is_array($data['xfields'])) {
        $curXfields = array_merge($curXfields, $data['xfields']);
    }
    $newXfields = (array) bz_apply_filters('api_save_post', $curXfields, $data, $cur);
    if ($newXfields !== ($cur['xfields'] ?? [])) {
        $newsValues['xfields'] = $newXfields;
        if (array_key_exists('author_note', $newXfields)) {
            $newsValues['author_note'] = trim((string) $newXfields['author_note']);
        }
    }

    $storyValues = [];
    if (array_key_exists('short_story', $data) || array_key_exists('content', $data)) {
        $newShort = (string) ($data['short_story'] ?? $data['content']);
        $storyValues['short'] = $newShort;
        $newsValues['short'] = mb_strlen($newShort, 'UTF-8');
    }
    if (array_key_exists('full_story', $data)) {
        $newFull = (string) $data['full_story'];
        $storyValues['full'] = $newFull;
        $newsValues['full'] = mb_strlen($newFull, 'UTF-8');
    }

    if (!empty($newsValues)) {
        $sql->update(['table' => 'news', 'where' => ['id' => $id], 'values' => $newsValues]);
    }
    if (!empty($storyValues)) {
        $stRows = $sql->select(['table' => 'story', 'where' => ['post_id' => $id]]);
        if (empty($stRows)) {
            $sql->insert([
                'table'  => 'story',
                'values' => [
                    'post_id' => $id,
                    'short'   => $storyValues['short'] ?? '',
                    'full'    => $storyValues['full'] ?? '',
                ],
            ]);
        } else {
            $sql->update(['table' => 'story', 'where' => ['post_id' => $id], 'values' => $storyValues]);
        }
    }
    if ($effectiveType === 'page' && array_key_exists('show_in_nav', $data) && function_exists('bz_menu_sync_page')) {
        bz_menu_sync_page($id, !empty($data['show_in_nav']));
    } elseif ($effectiveType !== 'page' && function_exists('bz_menu_remove_page')) {
        bz_menu_remove_page($id);
    }
    bz_cache_clear();
    bz_audit_log('api_post_update', 'Обновлена запись #' . (int) $id . ' через REST API', ['id' => 0, 'username' => 'api', 'usergroup' => BZ_ROLE_ADMIN]);

    $updated = bz_query_posts(['id' => $id, 'include_hidden' => true, 'per_page' => 1]);
    bz_api_json(200, [
        'ok'   => true,
        'post' => !empty($updated['posts']) ? bz_api_serialize_post($updated['posts'][0]) : null,
    ]);
}

if ($action === 'delete_post') {
    if (!in_array($method, ['POST', 'DELETE'], true)) {
        bz_api_json(405, ['ok' => false, 'error' => 'Method not allowed. Use POST or DELETE.']);
    }
    if (!$isAuthed) {
        bz_api_json(401, ['ok' => false, 'error' => 'Valid API token required.']);
    }

    $data = bz_api_read_input();
    $id = (int) ($_GET['id'] ?? $data['id'] ?? 0);
    if ($id <= 0) {
        bz_api_json(400, ['ok' => false, 'error' => 'Parameter "id" is required.']);
    }

    $deleted = $sql->delete(['table' => 'news', 'where' => ['id' => $id]]);
    if ($deleted === 0) {
        bz_api_json(404, ['ok' => false, 'error' => 'Post not found.']);
    }
    $sql->delete(['table' => 'story', 'where' => ['post_id' => $id]]);
    $sql->delete(['table' => 'comments', 'where' => ['post_id' => $id]]);
    if (function_exists('bz_menu_remove_page')) {
        bz_menu_remove_page($id);
    }
    bz_cache_clear();
    bz_audit_log('api_post_delete', 'Удалена запись #' . (int) $id . ' через REST API', ['id' => 0, 'username' => 'api', 'usergroup' => BZ_ROLE_ADMIN]);

    bz_api_json(200, ['ok' => true, 'deleted_id' => $id]);
}

// Пользовательские эндпоинты активных плагинов: api_action_<action>
$safeAction = preg_replace('/[^a-z0-9_\-]/', '', $action);
if ($safeAction !== '' && bz_has_action('api_action_' . $safeAction)) {
    bz_do_action('api_action_' . $safeAction, [
        'method'    => $method,
        'is_authed' => $isAuthed,
        'data'      => bz_api_read_input(),
        'files'     => $_FILES,
    ]);
    exit;
}

bz_api_json(400, ['ok' => false, 'error' => 'Unknown action: ' . $action]);
