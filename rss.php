<?php
/**
 * Blogzilla — RSS 2.0 лента в UTF-8.
 *
 * @package Blogzilla
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/inc/bootstrap.inc.php';
bz_enforce_site_lock(true);
require_once includes_directory . '/show.news.php';

header('Content-Type: application/rss+xml; charset=UTF-8');

$res = bz_query_posts(['per_page' => 20, 'page' => 1]);
$siteTitle = (string) bz_config('site_title', 'Blogzilla');
$siteDesc = (string) bz_config('site_description', '');
$siteLink = bz_url('index.php');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0">
<channel>
    <title><?php echo bz_e($siteTitle); ?></title>
    <link><?php echo bz_e($siteLink); ?></link>
    <description><?php echo bz_e($siteDesc); ?></description>
    <language>ru</language>
    <generator><?php echo bz_e(BLOGZILLA_NAME . ' ' . BLOGZILLA_VERSION); ?></generator>
<?php foreach ($res['posts'] as $post): ?>
    <item>
        <title><?php echo bz_e($post['title'] ?? 'Без заголовка'); ?></title>
        <link><?php echo bz_e(bz_post_url($post)); ?></link>
        <guid isPermaLink="false">blogzilla-post-<?php echo (int) ($post['id'] ?? 0); ?></guid>
        <pubDate><?php echo date(DATE_RSS, (int) ($post['date'] ?? time())); ?></pubDate>
        <description><![CDATA[<?php echo bz_format_post_content((string) ($post['short_story'] ?? ''), (string) ($post['format'] ?? 'html')); ?>]]></description>
    </item>
<?php endforeach; ?>
</channel>
</rss>
