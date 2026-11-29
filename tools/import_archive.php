#!/usr/bin/env php
<?php
/**
 * Foxberry CLI: Импортер нормализованной базы архива (JSON) в FlatFileDB.
 *
 * Поддерживает входной JSON:
 *   - либо массив постов: [ { ... }, { ... } ]
 *   - либо объект с ключом posts/items: { "posts": [ ... ] }
 *
 * Поля каждого поста (с гибкими синонимами):
 *   external_id / id, title / subject, date / published_at / timestamp,
 *   author, source / platform, source_url / url / original_url,
 *   short_story / body_html / content / text / body, full_story,
 *   tags (массив или строка), category, moderation_status (approved|pending|hidden|edited),
 *   author_note / note_2026 / commentary, xfields / meta, comments (массив).
 *
 * Использование:
 *   php tools/import_archive.php /path/to/normalized.json [--author=admin] [--default-status=approved] [--reset] [--dry-run]
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

require_once dirname(__DIR__) . '/inc/bootstrap.inc.php';

$args = array_slice($argv, 1);
$jsonPath = '';
$defaultAuthor = 'admin';
$defaultStatus = 'approved';
$reset = false;
$dryRun = false;

foreach ($args as $a) {
    if ($a === '--reset') {
        $reset = true;
    } elseif ($a === '--dry-run') {
        $dryRun = true;
    } elseif (str_starts_with($a, '--author=')) {
        $defaultAuthor = substr($a, 9);
    } elseif (str_starts_with($a, '--default-status=')) {
        $defaultStatus = substr($a, 17);
    } elseif (!str_starts_with($a, '--') && $jsonPath === '') {
        $jsonPath = $a;
    }
}

if ($jsonPath === '' || !is_file($jsonPath)) {
    fwrite(STDERR, "Использование: php tools/import_archive.php <normalized.json> [--author=admin] [--default-status=approved] [--reset] [--dry-run]\n");
    exit(1);
}

$raw = file_get_contents($jsonPath);
$decoded = json_decode((string) $raw, true);
if (!is_array($decoded)) {
    fwrite(STDERR, "Ошибка: не удалось распарсить JSON в {$jsonPath}\n");
    exit(1);
}

$items = array_is_list($decoded) ? $decoded : (array) ($decoded['posts'] ?? $decoded['items'] ?? []);
echo "Найдено записей в файле: " . count($items) . "\n";

if ($reset && !$dryRun) {
    $sql->delete(['table' => 'news']);
    $sql->delete(['table' => 'story']);
    $sql->delete(['table' => 'comments']);
    echo "[RESET] Таблицы news, story, comments очищены.\n";
}

// Индекс существующих external_id и source_url для дедупликации
$existingExt = [];
$existingUrls = [];
foreach ($sql->select(['table' => 'news']) as $row) {
    if (!empty($row['external_id'])) {
        $existingExt[(string) $row['external_id']] = true;
    }
    if (!empty($row['source_url'])) {
        $existingUrls[(string) $row['source_url']] = true;
    }
}

$imported = 0;
$skipped = 0;
$commentsImported = 0;

foreach ($items as $idx => $item) {
    if (!is_array($item)) {
        continue;
    }

    $extId = trim((string) ($item['external_id'] ?? $item['uid'] ?? $item['id'] ?? ''));
    $source = trim((string) ($item['source'] ?? $item['platform'] ?? 'manual'));
    $sourceUrl = trim((string) ($item['source_url'] ?? $item['original_url'] ?? $item['url'] ?? ''));

    if (($extId !== '' && isset($existingExt[$extId])) || ($sourceUrl !== '' && isset($existingUrls[$sourceUrl]))) {
        $skipped++;
        continue;
    }

    $title = trim((string) ($item['title'] ?? $item['subject'] ?? ''));
    $rawDate = $item['date'] ?? $item['published_at'] ?? $item['created_at'] ?? $item['timestamp'] ?? time();
    $ts = is_numeric($rawDate) ? (int) $rawDate : (strtotime((string) $rawDate) ?: time());

    $short = (string) ($item['short_story'] ?? $item['body_html'] ?? $item['html'] ?? $item['content'] ?? $item['body'] ?? $item['text'] ?? '');
    $full = (string) ($item['full_story'] ?? '');

    if ($title === '') {
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($short)));
        $title = $plain !== '' ? mb_substr($plain, 0, 72, 'UTF-8') : ('Запись от ' . date('d.m.Y', $ts));
    }

    $tags = bz_parse_tags($item['tags'] ?? []);
    $status = (string) ($item['moderation_status'] ?? $item['status'] ?? $defaultStatus);
    $hidden = ($status === 'hidden' || $status === 'pending') ? 1 : 0;
    $author = trim((string) ($item['author'] ?? $defaultAuthor)) ?: $defaultAuthor;
    $authorNote = trim((string) ($item['author_note'] ?? $item['note_2026'] ?? $item['commentary'] ?? ''));
    $xfields = is_array($item['xfields'] ?? null)
        ? $item['xfields']
        : (is_array($item['meta'] ?? null) ? $item['meta'] : []);

    $postComments = is_array($item['comments'] ?? null) ? $item['comments'] : [];

    if ($dryRun) {
        $imported++;
        continue;
    }

    $newId = $sql->insert([
        'table'  => 'news',
        'values' => [
            'date'              => $ts,
            'author'            => $author,
            'title'             => $title,
            'short'             => mb_strlen($short, 'UTF-8'),
            'full'              => mb_strlen($full, 'UTF-8'),
            'category'          => (string) ($item['category'] ?? ''),
            'url'               => bz_slugify($title),
            'comments'          => count($postComments),
            'hidden'            => $hidden,
            'sticky'            => !empty($item['sticky']) ? 1 : 0,
            'source'            => $source,
            'source_url'        => $sourceUrl,
            'external_id'       => $extId,
            'tags'              => $tags,
            'moderation_status' => $status,
            'author_note'       => $authorNote,
            'xfields'           => $xfields,
        ],
    ]);

    if ($newId) {
        $sql->insert([
            'table'  => 'story',
            'values' => [
                'post_id' => (int) $newId,
                'short'   => $short,
                'full'    => $full,
            ],
        ]);

        foreach ($postComments as $cm) {
            if (!is_array($cm)) {
                continue;
            }
            $cDate = $cm['date'] ?? $cm['published_at'] ?? $ts;
            $cTs = is_numeric($cDate) ? (int) $cDate : (strtotime((string) $cDate) ?: $ts);
            $sql->insert([
                'table'  => 'comments',
                'values' => [
                    'date'     => $cTs,
                    'author'   => trim((string) ($cm['author'] ?? 'Гость')),
                    'comment'  => trim((string) ($cm['comment'] ?? $cm['text'] ?? $cm['body'] ?? '')),
                    'reply'    => trim((string) ($cm['reply'] ?? '')),
                    'post_id'  => (int) $newId,
                    'approved' => 1,
                ],
            ]);
            $commentsImported++;
        }

        if ($extId !== '') {
            $existingExt[$extId] = true;
        }
        if ($sourceUrl !== '') {
            $existingUrls[$sourceUrl] = true;
        }
        $imported++;
    }
}

if (!$dryRun && $imported > 0) {
    bz_cache_clear();
}

echo ($dryRun ? "[DRY-RUN] " : "[OK] ")
    . "Импортировано: {$imported}, пропущено дубликатов: {$skipped}, комментариев: {$commentsImported}\n";
