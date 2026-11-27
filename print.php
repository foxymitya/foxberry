<?php
/**
 * Blogzilla — версия записи для печати.
 *
 * @package Blogzilla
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
    exit('Запись не найдена.');
}

$post = $res['posts'][0];
$postFormat = (string) ($post['format'] ?? 'html');
$rawBody = trim((string) ($post['full_story'] ?? '')) !== '' ? (string) $post['full_story'] : (string) ($post['short_story'] ?? '');
$body = bz_format_post_content($rawBody, $postFormat);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <?php echo bz_head_meta(); ?>
    <title><?php echo bz_e($post['title'] ?? ''); ?> — печать</title>
    <style>
        body { font-family: Georgia, serif; max-width: 720px; margin: 2rem auto; line-height: 1.6; color: #111; }
        .meta { color: #555; font-size: 0.9rem; margin-bottom: 1.5rem; border-bottom: 1px solid #ccc; padding-bottom: 0.5rem; }
        .note { background: #f8f6e8; border-left: 3px solid #b59b2a; padding: 0.75rem 1rem; margin-top: 1.5rem; }
    </style>
</head>
<body>
    <h1><?php echo bz_e($post['title'] ?? 'Без заголовка'); ?></h1>
    <div class="meta">
        <?php echo bz_e(bz_format_date($post['date'] ?? 0)); ?> &middot;
        Автор: <?php echo bz_e($post['author'] ?? 'admin'); ?> &middot;
        Источник: <?php echo bz_e(bz_source_label((string) ($post['source'] ?? 'manual'))); ?>
    </div>
    <article><?php echo (string) $body; ?></article>
    <?php if (trim((string) ($post['author_note'] ?? '')) !== ''): ?>
        <div class="note"><strong>Комментарий автора:</strong><br><?php echo nl2br(bz_e($post['author_note'])); ?></div>
    <?php endif; ?>
</body>
</html>
