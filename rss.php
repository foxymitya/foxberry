<?php
/**
 * Foxberry — RSS 2.0 лента в UTF-8 (с файловым кэшированием).
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/inc/bootstrap.inc.php';
bz_enforce_site_lock(true);
require_once includes_directory . '/show.news.php';

header('Content-Type: application/rss+xml; charset=UTF-8');

$rssCacheKey = 'rss_xml:' . bz_locale() . ':' . (bz_pretty_urls_enabled() ? '1' : '0') . ':' . bz_base_url();
$nextSched = bz_next_scheduled_timestamp();
$xml = bz_cache_remember($rssCacheKey, null, function (): string {
    $res = bz_query_posts(['per_page' => 20, 'page' => 1]);
    $siteTitle = (string) bz_config('site_title', 'Foxberry');
    $siteDesc = (string) bz_config('site_description', '');
    $siteLink = bz_url('index.php');
    $rssLang = bz_locale_meta()['html_lang'];

    $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $out .= '<rss version="2.0">' . "\n";
    $out .= "<channel>\n";
    $out .= '    <title>' . bz_e($siteTitle) . "</title>\n";
    $out .= '    <link>' . bz_e($siteLink) . "</link>\n";
    $out .= '    <description>' . bz_e($siteDesc) . "</description>\n";
    $out .= '    <language>' . bz_e($rssLang) . "</language>\n";
    $out .= '    <generator>' . bz_e(FOXBERRY_NAME . ' ' . FOXBERRY_VERSION) . "</generator>\n";

    foreach ($res['posts'] as $post) {
        $desc = bz_format_post_content((string) ($post['short_story'] ?? ''), (string) ($post['format'] ?? 'html'));
        $desc = str_replace(']]>', ']]]]><![CDATA[>', $desc);
        $out .= "    <item>\n";
        $out .= '        <title>' . bz_e($post['title'] ?? bz_t('post.untitled')) . "</title>\n";
        $out .= '        <link>' . bz_e(bz_post_url($post)) . "</link>\n";
        $out .= '        <guid isPermaLink="false">foxberry-post-' . (int) ($post['id'] ?? 0) . "</guid>\n";
        $out .= '        <pubDate>' . date(DATE_RSS, (int) ($post['date'] ?? time())) . "</pubDate>\n";
        $out .= '        <description><![CDATA[' . $desc . "]]></description>\n";
        $extraItemXml = (string) bz_apply_filters('rss_item', '', $post);
        if ($extraItemXml !== '') {
            $out .= $extraItemXml . "\n";
        }
        $out .= "    </item>\n";
    }

    $out .= "</channel>\n</rss>\n";
    return $out;
}, $nextSched);

echo (string) $xml;
