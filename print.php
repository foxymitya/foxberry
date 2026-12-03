<?php
/**
 * Foxberry — версия записи для печати.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/inc/bootstrap.inc.php';
bz_enforce_site_lock(false);
require_once includes_directory . '/show.news.php';

header('Content-Type: text/html; charset=UTF-8');

$postId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$res = bz_query_posts(['id' => $postId, 'per_page' => 1]);
if (empty($res['posts'])) {
    http_response_code(404);
    exit(bz_e_t('error.post_not_found'));
}

$post = $res['posts'][0];
$postFormat = (string) ($post['format'] ?? 'html');
$rawBody = trim((string) ($post['full_story'] ?? '')) !== '' ? (string) $post['full_story'] : (string) $post['short_story'];
$body = bz_format_post_content($rawBody, $postFormat);
$body = (string) bz_apply_filters('post_content', $body, $post, 'full');

$siteTitle = (string) bz_config('site_title', FOXBERRY_NAME);
$postUrl = bz_url('index.php?id=' . (int) ($post['id'] ?? $postId));
$extSource = trim((string) ($post['source'] ?? ''));
$extSourceUrl = bz_safe_http_url((string) ($post['source_url'] ?? ''));
$extSourceLabel = ($extSource !== '' || $extSourceUrl !== '') ? bz_source_label($extSource, $extSourceUrl) : '';
$dateTs = (int) ($post['date'] ?? 0);
$localeMeta = bz_locale_meta();
$headMeta = bz_head_meta();
?>
<!DOCTYPE html>
<html lang="<?php echo bz_e($localeMeta['html_lang']); ?>" dir="<?php echo bz_e($localeMeta['dir']); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php echo $headMeta; ?>
    <title><?php echo bz_e($post['title'] ?? ''); ?> — <?php echo bz_e($siteTitle); ?> (<?php echo bz_e_t('print.badge'); ?>)</title>
    <style>
        body { font-family: Georgia, "Times New Roman", serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; line-height: 1.65; color: #111; }
        .print-bar { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1.5rem; padding-bottom: .75rem; border-bottom: 1px solid #e5e5e5; font-family: system-ui, -apple-system, sans-serif; font-size: .88rem; }
        .print-bar a { color: #555; text-decoration: none; }
        .print-bar button { padding: .4rem .85rem; background: #262b30; color: #fff; border: 0; border-radius: 5px; cursor: pointer; font-size: .85rem; }
        h1 { margin: 0 0 .5rem; line-height: 1.25; }
        .meta { color: #555; font-size: .9rem; margin-bottom: 1.5rem; border-bottom: 1px solid #ccc; padding-bottom: .65rem; }
        .meta-url { display: block; margin-top: .25rem; font-size: .82rem; color: #666; word-break: break-all; }
        article img { max-width: 100%; height: auto; }
        .note { background: #f8f6e8; border-left: 3px solid #b59b2a; padding: .75rem 1rem; margin-top: 1.5rem; }
        .print-footer { margin-top: 2rem; padding-top: .75rem; border-top: 1px solid #ddd; font-size: .82rem; color: #666; }
        @media print {
            body { margin: 0; max-width: none; }
            .print-bar { display: none; }
            a { color: #111; text-decoration: none; }
        }
    </style>
</head>
<body>
    <div class="print-bar">
        <a href="<?php echo bz_e($postUrl); ?>">&larr; <?php echo bz_e_t('print.back_to_post'); ?></a>
        <button type="button" onclick="window.print()"><?php echo bz_e_t('print.button'); ?></button>
    </div>
    <main>
        <article>
            <h1><?php echo bz_e($post['title'] ?? bz_t('post.untitled')); ?></h1>
            <div class="meta">
                <time datetime="<?php echo bz_e(date('c', $dateTs)); ?>"><?php echo bz_e(bz_format_date($dateTs)); ?></time>
                &middot; <?php echo bz_e_t('post.author_label'); ?>: <?php echo bz_e($post['author'] ?? 'admin'); ?>
                <?php if ($extSourceLabel !== '' && $extSource !== 'manual'): ?>
                    &middot; <?php echo bz_e_t('filter.source'); ?>: <?php if ($extSourceUrl !== ''): ?><a href="<?php echo bz_e($extSourceUrl); ?>" rel="noopener nofollow"><?php echo bz_e($extSourceLabel); ?></a><?php else: ?><?php echo bz_e($extSourceLabel); ?><?php endif; ?>
                <?php endif; ?>
                <span class="meta-url"><?php echo bz_e($siteTitle); ?> — <?php echo bz_e($postUrl); ?></span>
            </div>
            <?php echo $body; ?>
            <?php
            $showNote = (bool) bz_apply_filters('post_author_note_enabled', false, $post);
            if ($showNote && trim((string) ($post['author_note'] ?? '')) !== ''): ?>
                <div class="note"><strong><?php echo bz_e_t('post.author_note_label'); ?>:</strong><br><?php echo nl2br(bz_e($post['author_note'])); ?></div>
            <?php endif; ?>
        </article>
    </main>
    <footer class="print-footer">
        <?php echo bz_e_t('print.original_on', ['site' => $siteTitle, 'url' => $postUrl]); ?>
    </footer>
</body>
</html>
