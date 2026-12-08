<?php
/**
 * Foxberry — классическая точка входа show_news.php в стиле CuteNews / Strawberry.
 *
 * Пример встраивания в любую PHP-страницу:
 *   <?php
 *   $theme    = 'retro-portal'; // или $template = 'retro-portal';
 *   $number   = 10;
 *   $source   = 'livejournal';  // опционально
 *   $tag      = '';             // опционально
 *   $category = '';             // опционально
 *   include __DIR__ . '/show_news.php';
 *   ?>
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/inc/bootstrap.inc.php';
bz_enforce_site_lock(false);
require_once includes_directory . '/show.news.php';
require_once includes_directory . '/show.comments.php';

$activeTheme = bz_active_theme($theme ?? $template ?? null);
$catsMap = bz_get_categories_map();

$reqId = isset($id) ? (int) $id : (isset($_GET['id']) ? (int) $_GET['id'] : 0);

if ($reqId > 0) {
    $res = bz_query_posts(['id' => $reqId, 'post_type' => 'post', 'per_page' => 1]);
    if (!empty($res['posts'])) {
        $post = $res['posts'][0];
        echo bz_render_post_tpl($activeTheme, 'full.tpl', $post, $catsMap, [
            '{comments}'     => bz_render_comments($activeTheme, $reqId),
            '{comment-form}' => bz_render_comment_form($reqId),
        ]);
    } else {
        echo '<div class="bz-empty">' . bz_e_t('error.post_not_found') . '</div>';
    }
} else {
    $res = bz_query_posts([
        'source'   => $source ?? (string) ($_GET['source'] ?? ''),
        'tag'      => $tag ?? (string) ($_GET['tag'] ?? ''),
        'category' => $category ?? (string) ($_GET['category'] ?? ''),
        'year'     => isset($year) ? (int) $year : (isset($_GET['year']) ? (int) $_GET['year'] : 0),
        'q'        => $q ?? (string) ($_GET['q'] ?? ''),
        'per_page' => isset($number) ? (int) $number : (int) bz_config('posts_per_page', 10),
        'page'     => max(1, (int) ($_GET['page'] ?? 1)),
    ]);

    foreach ($res['posts'] as $post) {
        echo bz_render_post_tpl($activeTheme, 'active.tpl', $post, $catsMap);
    }
    echo bz_render_pagination($res['page'], $res['total_pages']);
}

// Сбрасываем одноразовые переменные вставки (как в CuteNews/Strawberry)
unset($number, $category, $source, $tag, $year, $q, $id, $template, $theme);
