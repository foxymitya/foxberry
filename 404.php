<?php
/**
 * Foxberry — обработчик страницы 404 (ErrorDocument 404 /404.php).
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/inc/bootstrap.inc.php';
bz_enforce_site_lock(false);
require_once includes_directory . '/show.news.php';

http_response_code(404);
header('Content-Type: text/html; charset=UTF-8');

$theme = bz_active_theme($theme ?? $template ?? null);
$siteTitle = (string) bz_config('site_title', FOXBERRY_NAME);
$contentHtml = bz_render_404_content($theme);
$sidebarHtml = bz_render_sidebar($theme, []);

echo bz_render_layout($theme, [
    '{page-title}' => bz_e(bz_t('error.404_heading') . ' — ' . $siteTitle),
    '{content}'    => $contentHtml,
    '{sidebar}'    => $sidebarHtml,
]);
