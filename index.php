<?php
/**
 * Foxberry — публичный фронт-контроллер блога-архива.
 *
 * Поддерживает:
 *   index.php                  — лента постов
 *   index.php?id=123           — полная страница поста + комментарии
 *   index.php?p=about          — отдельная страница вне ленты блога
 *   index.php?source=livejournal — фильтр по источнику
 *   index.php?tag=games        — фильтр по тегу
 *   index.php?category=1       — фильтр по категории
 *   index.php?year=2008        — фильтр по году
 *   index.php?q=слово          — поиск по архиву
 *   index.php?theme=retro-portal — предпросмотр темы (если allow_theme_preview=true)
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/inc/bootstrap.inc.php';
if (is_file(__DIR__ . '/install.php') && !is_file(config_file) && $sql->table_count('users') === 0) {
    bz_redirect(bz_url('install.php'));
}
bz_enforce_site_lock(false);
require_once includes_directory . '/show.news.php';
require_once includes_directory . '/show.comments.php';

bz_do_action('public_request', $_GET, $_SERVER);

header('Content-Type: text/html; charset=UTF-8');

$theme = bz_active_theme($theme ?? $template ?? null);
$catsMap = bz_get_categories_map();

$postId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$postSlug = trim((string) ($_GET['post'] ?? ''));
$pageSlug = trim((string) ($_GET['p'] ?? ''));
$routeNotFound = false;

// Поддержка ЧПУ (Nginx try_files / Apache / php -S router.php), если GET-параметры не переданы напрямую
if ($postId <= 0 && $postSlug === '' && $pageSlug === '' && !empty($_SERVER['REQUEST_URI'])) {
    $reqPath = (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $basePath = bz_script_base_path();
    if ($basePath !== '' && str_starts_with($reqPath, $basePath)) {
        $reqPath = substr($reqPath, strlen($basePath));
    }
    $cleanPath = trim($reqPath, '/');
    if ($cleanPath !== '' && $cleanPath !== 'index.php') {
        if (preg_match('#^post/([a-zA-Z0-9\-_]+)$#', $cleanPath, $m)) {
            $postSlug = $m[1];
        } elseif (preg_match('#^([a-zA-Z0-9\-_]+)$#', $cleanPath, $m) && !in_array(strtolower($m[1]), bz_reserved_slugs(), true)) {
            $pageSlug = $m[1];
        } else {
            $routeNotFound = true;
        }
    }
}
if ($postId <= 0 && $postSlug !== '' && ctype_digit($postSlug)) {
    $postId = (int) $postSlug;
    $postSlug = '';
}
$activePageSlug = '';
$filters = [
    'source'   => trim((string) ($_GET['source'] ?? '')),
    'tag'      => trim((string) ($_GET['tag'] ?? '')),
    'category' => trim((string) ($_GET['category'] ?? '')),
    'year'     => isset($_GET['year']) ? (int) $_GET['year'] : 0,
    'q'        => trim((string) ($_GET['q'] ?? '')),
    'page'     => max(1, (int) ($_GET['page'] ?? 1)),
];

$siteTitle = (string) bz_config('site_title', 'Foxberry');
$pageTitle = $siteTitle;
$contentHtml = '';

if ($routeNotFound) {
    http_response_code(404);
    $pageTitle = bz_t('error.404_page_title') . ' — ' . $siteTitle;
    $contentHtml = bz_render_404_content($theme, bz_t('error.404_page_reason'));
} elseif ($pageSlug !== '') {
    $res = bz_query_posts(['post_type' => 'page', 'slug' => $pageSlug, 'per_page' => 1]);
    $isHiddenPreview = false;

    if (empty($res['posts']) && bz_is_logged_in() && bz_can('manage_pages')) {
        $privRes = bz_query_posts(['post_type' => 'page', 'slug' => $pageSlug, 'include_hidden' => true, 'per_page' => 1]);
        if (!empty($privRes['posts'])) {
            $res = $privRes;
            $isHiddenPreview = true;
        }
    }

    if (empty($res['posts'])) {
        http_response_code(404);
        $pageTitle = bz_t('error.404_page_title') . ' — ' . $siteTitle;
        $contentHtml = bz_render_404_content($theme, bz_t('error.404_page_reason'));
    } else {
        $pageRow = $res['posts'][0];
        $pageRowId = (int) ($pageRow['id'] ?? 0);
        $activePageSlug = (string) ($pageRow['url'] ?? $pageSlug);
        $allowComments = !empty($pageRow['allow_comments']);
        $flash = [];

        if ($allowComments && !$isHiddenPreview && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'add_comment') {
            $flash = bz_handle_comment_submit($pageRowId);
            $res = bz_query_posts(['id' => $pageRowId, 'post_type' => 'page', 'per_page' => 1]);
            $pageRow = $res['posts'][0] ?? $pageRow;
        }

        if (!$isHiddenPreview && $pageRowId > 0) {
            bz_session_start();
            if (!isset($_SESSION['bz_viewed']) || !is_array($_SESSION['bz_viewed'])) {
                $_SESSION['bz_viewed'] = [];
            }
            if (empty($_SESSION['bz_viewed'][$pageRowId])) {
                $sql->update([
                    'table'  => 'news',
                    'where'  => ['id' => $pageRowId],
                    'values' => ['views' => (int) ($pageRow['views'] ?? 0) + 1],
                ]);
                $pageRow['views'] = (int) ($pageRow['views'] ?? 0) + 1;
                $_SESSION['bz_viewed'][$pageRowId] = time();
            }
        }

        $pageTitle = ($pageRow['title'] ?? bz_t('post.default_title')) . ' — ' . $siteTitle;
        $commentsHtml = $allowComments ? bz_render_comments($theme, $pageRowId) : '';
        $commentFormHtml = ($allowComments && !$isHiddenPreview)
            ? bz_render_comment_form($pageRowId, $flash, bz_page_url($pageRow) . '#comments')
            : '';

        $previewBanner = '';
        if ($isHiddenPreview) {
            $previewBanner = '<div class="bz-filter-bar" style="background:#fef3c7;border-color:#fcd34d;color:#92400e">'
                . '<strong>' . bz_e_t('pages.hidden_preview_label') . '</strong> '
                . bz_e_t('pages.hidden_preview_body')
                . '</div>';
        }

        $contentHtml = $previewBanner . bz_render_page_tpl($theme, $pageRow, $commentsHtml, $commentFormHtml);
    }
} elseif ($postId > 0 || $postSlug !== '') {
    $postQuery = $postId > 0
        ? ['id' => $postId, 'per_page' => 1]
        : ['post_type' => 'post', 'slug' => $postSlug, 'per_page' => 1];
    $res = bz_query_posts($postQuery);
    $isScheduledPreview = false;

    // Авторизованные пользователи админки могут предпросматривать только доступные им запланированные посты
    if (empty($res['posts']) && bz_is_logged_in()) {
        $privRes = bz_query_posts(array_merge($postQuery, ['include_hidden' => true]));
        if (!empty($privRes['posts'])) {
            $privRow = $privRes['posts'][0];
            $canPreview = bz_is_page($privRow)
                ? bz_can('manage_pages')
                : (bz_is_post_scheduled($privRow) && bz_can('edit_post', $privRow));
            if ($canPreview) {
                $res = $privRes;
                $isScheduledPreview = true;
            }
        }
    }

    if (empty($res['posts'])) {
        http_response_code(404);
        $pageTitle = bz_t('error.404_post_title') . ' — ' . $siteTitle;
        $contentHtml = bz_render_404_content($theme, bz_t('error.404_post_reason'));
    } else {
        $post = $res['posts'][0];
        $postId = (int) ($post['id'] ?? $postId);
        $isPage = bz_is_page($post);
        $allowComments = !$isPage || !empty($post['allow_comments']);
        $flash = [];
        if ($allowComments && !$isScheduledPreview && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'add_comment') {
            $flash = bz_handle_comment_submit($postId);
            // Перечитываем пост ради обновлённого счётчика комментариев
            $res = bz_query_posts(['id' => $postId, 'per_page' => 1]);
            $post = $res['posts'][0] ?? $post;
        }

        // Увеличиваем просмотры (только для опубликованных постов, не чаще 1 раза за сессию на пост)
        if (!$isScheduledPreview) {
            bz_session_start();
            if (!isset($_SESSION['bz_viewed']) || !is_array($_SESSION['bz_viewed'])) {
                $_SESSION['bz_viewed'] = [];
            }
            if (empty($_SESSION['bz_viewed'][$postId])) {
                $sql->update([
                    'table'  => 'news',
                    'where'  => ['id' => $postId],
                    'values' => ['views' => (int) ($post['views'] ?? 0) + 1],
                ]);
                $post['views'] = (int) ($post['views'] ?? 0) + 1;
                $_SESSION['bz_viewed'][$postId] = time();
            }
        }

        $pageTitle = ($post['title'] ?? bz_t('post.default_title')) . ' — ' . $siteTitle;
        if ($isPage) {
            $activePageSlug = (string) ($post['url'] ?? '');
        }
        $commentsHtml = $allowComments ? bz_render_comments($theme, $postId) : '';
        $commentFormAction = ($isPage ? bz_page_url($post) : bz_post_url($post)) . '#comments';
        $commentFormHtml = ($allowComments && !$isScheduledPreview)
            ? bz_render_comment_form($postId, $flash, $commentFormAction)
            : '';

        $previewBanner = '';
        if ($isScheduledPreview) {
            $previewBanner = '<div class="bz-filter-bar" style="background:#f5f3ff;border-color:#c4b5fd;color:#5b21b6">'
                . '<strong>' . bz_e_t('post.scheduled_preview_label') . '</strong> '
                . bz_e_t('post.scheduled_preview_body', ['date' => bz_format_date($post['date'] ?? 0)])
                . '</div>';
        }

        if ($isPage) {
            $contentHtml = $previewBanner . bz_render_page_tpl($theme, $post, $commentsHtml, $commentFormHtml);
        } else {
            $contentHtml = $previewBanner . bz_render_post_tpl($theme, 'full.tpl', $post, $catsMap, [
                '{comments}'     => $commentsHtml,
                '{comment-form}' => $commentFormHtml,
            ]);
        }
    }
} else {
    $res = bz_query_posts($filters);

    // Плашка активного фильтра
    $activeBadges = [];
    if ($filters['source'] !== '') {
        $activeBadges[] = bz_e_t('filter.source') . ': <strong>' . bz_e(bz_source_label($filters['source'])) . '</strong>';
        $pageTitle = bz_source_label($filters['source']) . ' — ' . $siteTitle;
    }
    if ($filters['tag'] !== '') {
        $activeBadges[] = bz_e_t('filter.tag') . ': <strong>#' . bz_e($filters['tag']) . '</strong>';
        $pageTitle = '#' . $filters['tag'] . ' — ' . $siteTitle;
    }
    if ($filters['category'] !== '' && isset($catsMap[$filters['category']])) {
        $activeBadges[] = bz_e_t('filter.category') . ': <strong>' . bz_e($catsMap[$filters['category']]['name']) . '</strong>';
    }
    if ($filters['year'] > 0) {
        $activeBadges[] = bz_e_t('filter.year') . ': <strong>' . $filters['year'] . '</strong>';
        $pageTitle = bz_t('filter.archive_year', ['year' => $filters['year']]) . ' — ' . $siteTitle;
    }
    if ($filters['q'] !== '') {
        $activeBadges[] = bz_e_t('filter.search') . ': <strong>' . bz_e($filters['q']) . '</strong>';
        $pageTitle = bz_t('filter.search') . ': ' . $filters['q'] . ' — ' . $siteTitle;
    }

    if (!empty($activeBadges)) {
        $contentHtml .= '<div class="bz-filter-bar">'
            . implode(' &middot; ', $activeBadges)
            . ' <span class="bz-muted">(' . $res['total'] . ')</span>'
            . ' &nbsp; <a href="' . bz_e(bz_url('index.php')) . '">' . bz_e_t('filter.reset') . '</a>'
            . '</div>';
    }

    if (empty($res['posts'])) {
        $contentHtml .= '<div class="bz-empty"><h2>' . bz_e_t('feed.empty_title') . '</h2><p>' . bz_e_t('feed.empty_subtitle') . '</p></div>';
    } else {
        foreach ($res['posts'] as $post) {
            $contentHtml .= bz_render_post_tpl($theme, 'active.tpl', $post, $catsMap);
        }
        $paginationParams = array_filter([
            'source'   => $filters['source'],
            'tag'      => $filters['tag'],
            'category' => $filters['category'],
            'year'     => $filters['year'] > 0 ? $filters['year'] : '',
            'q'        => $filters['q'],
            'theme'    => !empty($_GET['theme']) ? bz_sanitize_theme_slug((string) $_GET['theme']) : '',
        ]);
        $contentHtml .= bz_render_pagination($res['page'], $res['total_pages'], $paginationParams);
    }
}

$sidebarHtml = bz_render_sidebar($theme, $filters);
$isHomeActive = (!$routeNotFound && $pageSlug === '' && $postId <= 0 && $postSlug === '');

echo bz_render_layout($theme, [
    '__active_page_slug' => $activePageSlug,
    '__is_home_active'   => $isHomeActive,
    '{page-title}'       => bz_e($pageTitle),
    '{content}'          => $contentHtml,
    '{sidebar}'          => $sidebarHtml,
]);
