<?php
/**
 * Foxberry Plugin: Blog Importer (v1.0.0)
 *
 * Импорт прямо из админки (6 источников):
 * 1. WordPress (WXR .xml) — посты, даты, категории, теги, комментарии
 * 2. LiveJournal (.xml экспорт) — посты, даты, теги
 * 3. RSS 2.0 / Atom (.xml файл или URL) — Teletype, Дзен, Tumblr, Medium, Substack, Blogger и др.
 * 4. Telegraph (telegra.ph URL) — прямой импорт через api.telegra.ph
 * 5. Markdown (.md файл или .zip с .md + YAML frontmatter) — Obsidian, Hugo, Jekyll
 * 6. Foxberry / JSON-архив (.json)
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_bi_is_public_url(string $url): bool
{
    $parts = parse_url($url);
    if (!is_array($parts)) {
        return false;
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if ($scheme !== 'http' && $scheme !== 'https') {
        return false;
    }
    $host = strtolower((string) ($parts['host'] ?? ''));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        return false;
    }
    $ips = @gethostbynamel($host);
    if (!is_array($ips) || empty($ips)) {
        return false;
    }
    foreach ($ips as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
    }
    return true;
}

function bz_bi_http_get(string $url, int $timeout = 10): ?string
{
    if (!bz_bi_is_public_url($url)) {
        return null;
    }
    $ua = 'Foxberry-Importer/' . FOXBERRY_VERSION;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT      => $ua,
            ];
            curl_setopt_array($ch, $opts);
            $res = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (is_string($res) && $code >= 200 && $code < 300) {
                return $res;
            }
        }
        return null;
    }
    return null;
}

/**
 * Рекурсивный рендер дерева узлов Telegraph API в безопасный HTML.
 */
function bz_bi_telegraph_nodes_to_html(mixed $nodes): string
{
    if (is_string($nodes)) {
        return bz_e($nodes);
    }
    if (!is_array($nodes)) {
        return '';
    }
    $allowedTags = ['p', 'h3', 'h4', 'blockquote', 'pre', 'code', 'strong', 'em', 'b', 'i', 'u', 's', 'a', 'img', 'figure', 'figcaption', 'ul', 'ol', 'li', 'br', 'hr', 'aside'];
    $out = '';
    foreach ($nodes as $node) {
        if (is_string($node)) {
            $out .= bz_e($node);
            continue;
        }
        if (!is_array($node)) {
            continue;
        }
        $tag = strtolower((string) ($node['tag'] ?? ''));
        $children = isset($node['children']) ? bz_bi_telegraph_nodes_to_html($node['children']) : '';
        if (!in_array($tag, $allowedTags, true)) {
            $out .= $children;
            continue;
        }
        $attrs = '';
        if ($tag === 'a' && !empty($node['attrs']['href'])) {
            $href = (string) $node['attrs']['href'];
            if (preg_match('#^https?://#i', $href)) {
                $attrs = ' href="' . bz_e($href) . '" target="_blank" rel="noopener"';
            }
        } elseif ($tag === 'img' && !empty($node['attrs']['src'])) {
            $src = (string) $node['attrs']['src'];
            if (str_starts_with($src, '/')) {
                $src = 'https://telegra.ph' . $src;
            }
            if (preg_match('#^https?://[^\s<>"]+$#i', $src)) {
                $attrs = ' src="' . bz_e($src) . '" loading="lazy" alt=""';
            }
        }
        if (in_array($tag, ['br', 'hr', 'img'], true)) {
            $out .= '<' . $tag . $attrs . '>';
        } else {
            $out .= '<' . $tag . $attrs . '>' . $children . '</' . $tag . '>';
        }
    }
    return $out;
}

/**
 * Парсер YAML frontmatter (--- ... ---) для Markdown-файлов.
 *
 * @return array{meta: array<string, mixed>, body: string}
 */
function bz_bi_parse_markdown_frontmatter(string $raw): array
{
    $text = str_replace(["\r\n", "\r"], "\n", $raw);
    $meta = [];
    $body = $text;

    if (preg_match('/\A---\n(.*?)\n---\n?(.*)\z/s', $text, $m)) {
        $yaml = $m[1];
        $body = $m[2];
        foreach (explode("\n", $yaml) as $line) {
            if (preg_match('/^\s*([a-zA-Z0-9_\-]+)\s*:\s*(.+)$/', $line, $kv)) {
                $k = strtolower(trim($kv[1]));
                $v = trim($kv[2]);
                if (str_starts_with($v, '[') && str_ends_with($v, ']')) {
                    $inner = trim($v, '[]');
                    $items = array_map(fn($x) => trim($x, " \t\"'"), explode(',', $inner));
                    $meta[$k] = array_values(array_filter($items, fn($x) => $x !== ''));
                } else {
                    $meta[$k] = trim($v, "\"'");
                }
            }
        }
    }

    return ['meta' => $meta, 'body' => trim($body)];
}

/**
 * Парсер WordPress WXR XML.
 */
function bz_bi_parse_wordpress(string $xmlContent): array
{
    libxml_use_internal_errors(true);
    $xml = @simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NOCDATA);
    if ($xml === false || empty($xml->channel->item)) {
        return [];
    }

    $records = [];
    foreach ($xml->channel->item as $item) {
        $wp = $item->children('http://wordpress.org/export/1.2/');
        if (empty($wp->post_type)) {
            $wp = $item->children('http://wordpress.org/export/1.1/');
        }
        $postType = (string) ($wp->post_type ?? 'post');
        if ($postType !== 'post' && $postType !== '') {
            continue;
        }

        $contentNs = $item->children('http://purl.org/rss/1.0/modules/content/');
        $dcNs = $item->children('http://purl.org/dc/elements/1.1/');
        $body = trim((string) ($contentNs->encoded ?? $item->description ?? ''));
        $title = trim((string) ($item->title ?? ''));
        $pubDate = (string) ($wp->post_date ?? $item->pubDate ?? '');
        $ts = strtotime($pubDate) ?: time();

        $tags = [];
        foreach ($item->category as $cat) {
            $domain = (string) ($cat['domain'] ?? '');
            $val = trim((string) $cat);
            if ($val !== '' && ($domain === 'post_tag' || $domain === 'category' || $domain === '')) {
                $tags[] = $val;
            }
        }

        $comments = [];
        if (!empty($wp->comment)) {
            foreach ($wp->comment as $cm) {
                if ((string) ($cm->comment_approved ?? '1') === 'spam') {
                    continue;
                }
                $cBody = trim((string) ($cm->comment_content ?? ''));
                if ($cBody === '') {
                    continue;
                }
                $comments[] = [
                    'author' => trim((string) ($cm->comment_author ?? 'Гость')),
                    'date'   => strtotime((string) ($cm->comment_date ?? '')) ?: $ts,
                    'text'   => $cBody,
                ];
            }
        }

        $records[] = [
            'external_id' => 'wp-' . (string) ($wp->post_id ?? md5($title . $ts)),
            'title'       => $title,
            'date'        => $ts,
            'author'      => trim((string) ($dcNs->creator ?? '')),
            'short_story' => $body,
            'format'      => 'html',
            'source'      => 'WordPress',
            'source_url'  => trim((string) ($item->link ?? '')),
            'tags'        => $tags,
            'comments'    => $comments,
        ];
    }
    return $records;
}

/**
 * Парсер LiveJournal XML экспорта.
 */
function bz_bi_parse_lj(string $xmlContent): array
{
    libxml_use_internal_errors(true);
    $xml = @simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NOCDATA);
    if ($xml === false) {
        return [];
    }

    $entries = $xml->xpath('//entry') ?: $xml->xpath('//item') ?: [];
    $records = [];
    foreach ($entries as $e) {
        $title = trim((string) ($e->subject ?? $e->title ?? ''));
        $body = trim((string) ($e->event ?? $e->description ?? $e->content ?? ''));
        $dateRaw = (string) ($e->eventtime ?? $e->date ?? $e->pubDate ?? '');
        $ts = strtotime($dateRaw) ?: time();
        $url = trim((string) ($e->url ?? $e->link ?? ''));
        $itemid = trim((string) ($e->itemid ?? $e->ditemid ?? ''));

        $tags = [];
        if (!empty($e->props->taglist)) {
            $tags = bz_parse_tags((string) $e->props->taglist);
        } elseif (!empty($e->taglist)) {
            $tags = bz_parse_tags((string) $e->taglist);
        }

        if ($title === '' && $body === '') {
            continue;
        }
        $records[] = [
            'external_id' => $itemid !== '' ? 'lj-' . $itemid : '',
            'title'       => $title,
            'date'        => $ts,
            'short_story' => $body,
            'format'      => 'html',
            'source'      => 'LiveJournal',
            'source_url'  => $url,
            'tags'        => $tags,
        ];
    }
    return $records;
}

/**
 * Парсер RSS 2.0 / Atom XML (Teletype, Дзен, Tumblr, Medium, Substack, Blogger и т.д.).
 */
function bz_bi_parse_rss_atom(string $xmlContent, string $sourceName = ''): array
{
    libxml_use_internal_errors(true);
    $xml = @simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NOCDATA);
    if ($xml === false) {
        return [];
    }

    $records = [];
    // RSS 2.0
    if (!empty($xml->channel->item)) {
        $feedTitle = trim((string) ($xml->channel->title ?? ''));
        $src = $sourceName !== '' ? $sourceName : ($feedTitle !== '' ? $feedTitle : 'RSS');
        foreach ($xml->channel->item as $item) {
            $contentNs = $item->children('http://purl.org/rss/1.0/modules/content/');
            $body = trim((string) ($contentNs->encoded ?? $item->description ?? ''));
            $title = trim((string) ($item->title ?? ''));
            $ts = strtotime((string) ($item->pubDate ?? '')) ?: time();
            $link = trim((string) ($item->link ?? ''));
            $guid = trim((string) ($item->guid ?? ''));
            $tags = [];
            foreach ($item->category as $c) {
                $t = trim((string) $c);
                if ($t !== '') {
                    $tags[] = $t;
                }
            }
            $records[] = [
                'external_id' => $guid !== '' ? 'rss-' . sha1($guid) : '',
                'title'       => $title,
                'date'        => $ts,
                'short_story' => $body,
                'format'      => 'html',
                'source'      => $src,
                'source_url'  => $link,
                'tags'        => $tags,
            ];
        }
        return $records;
    }

    // Atom
    $xml->registerXPathNamespace('a', 'http://www.w3.org/2005/Atom');
    $entries = $xml->xpath('//a:entry') ?: ($xml->entry ?? []);
    $feedTitle = trim((string) ($xml->title ?? ''));
    $src = $sourceName !== '' ? $sourceName : ($feedTitle !== '' ? $feedTitle : 'Atom');

    foreach ($entries as $entry) {
        $title = trim((string) ($entry->title ?? ''));
        $body = trim((string) ($entry->content ?? $entry->summary ?? ''));
        $ts = strtotime((string) ($entry->published ?? $entry->updated ?? '')) ?: time();
        $link = '';
        foreach ($entry->link as $lnk) {
            $href = (string) ($lnk['href'] ?? '');
            if ($href !== '') {
                $link = $href;
                if ((string) ($lnk['rel'] ?? '') === 'alternate') {
                    break;
                }
            }
        }
        $tags = [];
        foreach ($entry->category as $c) {
            $t = trim((string) ($c['term'] ?? $c['label'] ?? (string) $c));
            if ($t !== '') {
                $tags[] = $t;
            }
        }
        $records[] = [
            'external_id' => !empty($entry->id) ? 'atom-' . sha1((string) $entry->id) : '',
            'title'       => $title,
            'date'        => $ts,
            'short_story' => $body,
            'format'      => 'html',
            'source'      => $src,
            'source_url'  => $link,
            'tags'        => $tags,
        ];
    }

    return $records;
}

/**
 * Сохраняет массив нормализованных записей в FlatFileDB с дедупликацией.
 *
 * @return array{imported: int, skipped: int, comments: int}
 */
function bz_bi_import_records(array $records, array $actor, string $defaultStatus = 'approved'): array
{
    global $sql;

    $existingExt = [];
    $existingUrl = [];
    $existingTitleDate = [];
    foreach ($sql->select(['table' => 'news']) as $row) {
        if (!empty($row['external_id'])) {
            $existingExt[(string) $row['external_id']] = true;
        }
        if (!empty($row['source_url'])) {
            $existingUrl[(string) $row['source_url']] = true;
        }
        $tdKey = mb_strtolower(trim((string) ($row['title'] ?? '')), 'UTF-8') . '|' . date('Y-m-d', (int) ($row['date'] ?? 0));
        $existingTitleDate[$tdKey] = true;
    }

    $imported = 0;
    $skipped = 0;
    $commentsImported = 0;
    $status = in_array($defaultStatus, ['approved', 'pending', 'hidden'], true) ? $defaultStatus : 'approved';
    $hidden = ($status === 'hidden' || $status === 'pending') ? 1 : 0;

    foreach ($records as $rec) {
        if (!is_array($rec)) {
            continue;
        }
        $extId = trim((string) ($rec['external_id'] ?? $rec['id'] ?? ''));
        $srcUrl = trim((string) ($rec['source_url'] ?? $rec['original_url'] ?? $rec['url'] ?? ''));
        $rawDate = $rec['date'] ?? $rec['published_at'] ?? time();
        $ts = is_numeric($rawDate) ? (int) $rawDate : (strtotime((string) $rawDate) ?: time());

        $short = (string) ($rec['short_story'] ?? $rec['body_html'] ?? $rec['content'] ?? $rec['body'] ?? $rec['text'] ?? '');
        $full = (string) ($rec['full_story'] ?? '');
        $title = trim((string) ($rec['title'] ?? $rec['subject'] ?? ''));
        if ($title === '') {
            $plain = trim((string) preg_replace('/\s+/u', ' ', strip_tags($short)));
            $title = $plain !== '' ? mb_substr($plain, 0, 72, 'UTF-8') : ('Запись от ' . date('d.m.Y', $ts));
        }

        $tdKey = mb_strtolower($title, 'UTF-8') . '|' . date('Y-m-d', $ts);
        if (
            ($extId !== '' && isset($existingExt[$extId]))
            || ($srcUrl !== '' && isset($existingUrl[$srcUrl]))
            || isset($existingTitleDate[$tdKey])
        ) {
            $skipped++;
            continue;
        }

        $format = (($rec['format'] ?? 'html') === 'markdown') ? 'markdown' : 'html';
        $author = trim((string) ($rec['author'] ?? '')) ?: bz_user_display_name($actor);
        $source = trim((string) ($rec['source'] ?? $rec['platform'] ?? ''));
        $tags = bz_parse_tags($rec['tags'] ?? []);
        $comments = is_array($rec['comments'] ?? null) ? $rec['comments'] : [];

        $newId = $sql->insert([
            'table'  => 'news',
            'values' => [
                'date'              => $ts,
                'author'            => $author,
                'author_id'         => (int) ($actor['id'] ?? 0),
                'title'             => $title,
                'short'             => mb_strlen($short, 'UTF-8'),
                'full'              => mb_strlen($full, 'UTF-8'),
                'category'          => trim((string) ($rec['category'] ?? '')),
                'url'               => bz_slugify($title),
                'comments'          => count($comments),
                'hidden'            => $hidden,
                'source'            => $source,
                'source_url'        => $srcUrl,
                'external_id'       => $extId,
                'tags'              => $tags,
                'moderation_status' => $status,
                'author_note'       => trim((string) ($rec['author_note'] ?? '')),
                'format'            => $format,
                'xfields'           => is_array($rec['xfields'] ?? null) ? $rec['xfields'] : [],
            ],
        ]);

        if ($newId) {
            $sql->insert([
                'table'  => 'story',
                'values' => ['post_id' => (int) $newId, 'short' => $short, 'full' => $full],
            ]);
            foreach ($comments as $cm) {
                if (!is_array($cm)) {
                    continue;
                }
                $cText = trim((string) ($cm['text'] ?? $cm['comment'] ?? ''));
                if ($cText === '') {
                    continue;
                }
                $sql->insert([
                    'table'  => 'comments',
                    'values' => [
                        'date'     => is_numeric($cm['date'] ?? null) ? (int) $cm['date'] : (strtotime((string) ($cm['date'] ?? '')) ?: $ts),
                        'author'   => trim((string) ($cm['author'] ?? 'Гость')),
                        'comment'  => $cText,
                        'post_id'  => (int) $newId,
                        'approved' => 1,
                    ],
                ]);
                $commentsImported++;
            }
            if ($extId !== '') {
                $existingExt[$extId] = true;
            }
            if ($srcUrl !== '') {
                $existingUrl[$srcUrl] = true;
            }
            $existingTitleDate[$tdKey] = true;
            $imported++;
        }
    }

    if ($imported > 0) {
        bz_cache_clear();
    }

    return ['imported' => $imported, 'skipped' => $skipped, 'comments' => $commentsImported];
}

// Регистрируем пункт меню «Перенос блога» в админке (Создатель и Админ)
bz_register_admin_page(
    'blog-importer',
    'Перенос блога',
    function (?array $currentUser): void {
        $flashOk = '';
        $flashErr = '';
        $activePlatform = trim((string) ($_GET['platform'] ?? $_POST['platform'] ?? ''));

        $platforms = [
            'wordpress' => ['title' => 'WordPress (WXR)', 'desc' => 'Импорт .xml экспорта WordPress: записи, даты, теги и комментарии.', 'mode' => 'file', 'accept' => '.xml'],
            'lj'        => ['title' => 'LiveJournal', 'desc' => 'Импорт .xml архива записей Живого Журнала с датами и тегами.', 'mode' => 'file', 'accept' => '.xml'],
            'rss'       => ['title' => 'RSS 2.0 / Atom', 'desc' => 'Teletype, Дзен, Tumblr, Medium, Substack, Blogger — по URL ленты или из .xml файла.', 'mode' => 'url_or_file', 'accept' => '.xml,.rss,.atom'],
            'telegraph' => ['title' => 'Telegraph (telegra.ph)', 'desc' => 'Прямой перенос статьи по ссылке через официальный API Telegraph.', 'mode' => 'url', 'accept' => ''],
            'markdown'  => ['title' => 'Markdown (Obsidian / Hugo / Jekyll)', 'desc' => 'Загрузка .md файла или .zip архива с .md и YAML frontmatter.', 'mode' => 'file', 'accept' => '.md,.markdown,.zip'],
            'json'      => ['title' => 'Foxberry / JSON-архив', 'desc' => 'Импорт нормализованного .json архива (массив постов или {posts: [...]}).', 'mode' => 'file', 'accept' => '.json'],
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'run_import') {
            if (!bz_csrf_verify()) {
                $flashErr = 'Ошибка CSRF.';
            } elseif (!isset($platforms[$activePlatform])) {
                $flashErr = 'Выберите платформу для переноса.';
            } else {
                $defaultStatus = (string) ($_POST['default_status'] ?? 'approved');
                $records = [];
                $upload = $_FILES['import_file'] ?? null;
                $fileContent = '';
                $fileName = '';
                if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && !empty($upload['tmp_name'])) {
                    $fileContent = (string) @file_get_contents((string) $upload['tmp_name']);
                    $fileName = (string) ($upload['name'] ?? '');
                }
                $urlInput = trim((string) ($_POST['import_url'] ?? ''));

                if ($activePlatform === 'wordpress') {
                    if ($fileContent === '') {
                        $flashErr = 'Загрузите файл WordPress WXR (.xml).';
                    } else {
                        $records = bz_bi_parse_wordpress($fileContent);
                    }
                } elseif ($activePlatform === 'lj') {
                    if ($fileContent === '') {
                        $flashErr = 'Загрузите файл экспорта LiveJournal (.xml).';
                    } else {
                        $records = bz_bi_parse_lj($fileContent);
                    }
                } elseif ($activePlatform === 'rss') {
                    $xmlRaw = $fileContent !== '' ? $fileContent : ($urlInput !== '' ? (bz_bi_http_get($urlInput, 12) ?? '') : '');
                    if ($xmlRaw === '') {
                        $flashErr = 'Укажите рабочий URL RSS/Atom ленты или загрузите .xml файл.';
                    } else {
                        $records = bz_bi_parse_rss_atom($xmlRaw);
                    }
                } elseif ($activePlatform === 'telegraph') {
                    if (!preg_match('#^https?://(?:www\.)?telegra\.ph/([^/?\#]+)#i', $urlInput, $tm)) {
                        $flashErr = 'Укажите корректную ссылку на статью telegra.ph (например https://telegra.ph/My-Article-01-01).';
                    } else {
                        $apiRaw = bz_bi_http_get('https://api.telegra.ph/getPage/' . rawurlencode($tm[1]) . '?return_content=true', 10);
                        $apiData = is_string($apiRaw) ? json_decode($apiRaw, true) : null;
                        if (!is_array($apiData) || empty($apiData['ok']) || empty($apiData['result'])) {
                            $flashErr = 'Не удалось загрузить статью из Telegraph API.';
                        } else {
                            $res = $apiData['result'];
                            $records[] = [
                                'external_id' => 'telegraph-' . $tm[1],
                                'title'       => (string) ($res['title'] ?? 'Статья Telegraph'),
                                'date'        => time(),
                                'author'      => (string) ($res['author_name'] ?? ''),
                                'short_story' => bz_bi_telegraph_nodes_to_html($res['content'] ?? []),
                                'format'      => 'html',
                                'source'      => 'Telegraph',
                                'source_url'  => (string) ($res['url'] ?? $urlInput),
                            ];
                        }
                    }
                } elseif ($activePlatform === 'markdown') {
                    if ($fileContent === '') {
                        $flashErr = 'Загрузите .md файл или .zip архив с Markdown-файлами.';
                    } else {
                        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                        $mdFiles = [];
                        if ($ext === 'zip' && class_exists('ZipArchive') && !empty($upload['tmp_name'])) {
                            $zip = new ZipArchive();
                            if ($zip->open((string) $upload['tmp_name']) === true) {
                                for ($i = 0; $i < $zip->numFiles; $i++) {
                                    $nm = (string) $zip->getNameIndex($i);
                                    if (preg_match('/\.(md|markdown)$/i', $nm) && !str_contains($nm, '__MACOSX')) {
                                        $mdFiles[basename($nm)] = (string) $zip->getFromIndex($i);
                                    }
                                }
                                $zip->close();
                            }
                        } else {
                            $mdFiles[$fileName !== '' ? $fileName : 'post.md'] = $fileContent;
                        }
                        foreach ($mdFiles as $fn => $mdRaw) {
                            $parsed = bz_bi_parse_markdown_frontmatter($mdRaw);
                            $m = $parsed['meta'];
                            $records[] = [
                                'external_id' => 'md-' . sha1($fn . substr($parsed['body'], 0, 200)),
                                'title'       => (string) ($m['title'] ?? pathinfo($fn, PATHINFO_FILENAME)),
                                'date'        => $m['date'] ?? time(),
                                'short_story' => $parsed['body'],
                                'format'      => 'markdown',
                                'source'      => (string) ($m['source'] ?? 'Markdown'),
                                'source_url'  => (string) ($m['source_url'] ?? $m['url'] ?? ''),
                                'tags'        => $m['tags'] ?? [],
                                'category'    => (string) ($m['category'] ?? ''),
                            ];
                        }
                    }
                } elseif ($activePlatform === 'json') {
                    $decoded = $fileContent !== '' ? json_decode($fileContent, true) : null;
                    if (!is_array($decoded)) {
                        $flashErr = 'Загрузите корректный .json файл.';
                    } else {
                        $records = array_is_list($decoded) ? $decoded : (array) ($decoded['posts'] ?? $decoded['items'] ?? []);
                    }
                }

                if ($flashErr === '') {
                    if (empty($records)) {
                        $flashErr = 'В источнике не найдено записей для импорта.';
                    } else {
                        $stats = bz_bi_import_records($records, $currentUser ?? [], $defaultStatus);
                        bz_audit_log(
                            'blog_import',
                            'Платформа ' . $activePlatform . ': импортировано ' . $stats['imported'] . ', дубликатов ' . $stats['skipped'] . ', комментариев ' . $stats['comments'],
                            $currentUser
                        );
                        $flashOk = 'Перенос завершён! Импортировано записей: ' . $stats['imported']
                            . ', пропущено дубликатов: ' . $stats['skipped']
                            . ', комментариев: ' . $stats['comments'] . '.';
                    }
                }
            }
        }
        ?>
        <h2>Перенос блога</h2>
        <p>Выберите платформу, чтобы перенести записи в Foxberry с автоматической дедупликацией.</p>

        <?php if ($flashOk !== ''): ?><div class="alert alert-ok"><?php echo bz_e($flashOk); ?></div><?php endif; ?>
        <?php if ($flashErr !== ''): ?><div class="alert alert-err"><?php echo bz_e($flashErr); ?></div><?php endif; ?>

        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));">
            <?php foreach ($platforms as $key => $p):
                $sel = ($activePlatform === $key);
            ?>
            <div class="card" style="<?php echo $sel ? 'border-color:#b91c1c;border-width:2px;' : ''; ?>">
                <h3 style="margin-top:0"><?php echo bz_e($p['title']); ?></h3>
                <p style="font-size:.86rem;color:#475569;min-height:42px"><?php echo bz_e($p['desc']); ?></p>
                <a class="btn btn-sm <?php echo $sel ? '' : 'btn-sec'; ?>" href="admin.php?mod=plugin_page&page=blog-importer&platform=<?php echo rawurlencode($key); ?>">
                    <?php echo $sel ? 'Выбрано' : 'Перенести &rarr;'; ?>
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (isset($platforms[$activePlatform])):
            $cur = $platforms[$activePlatform];
        ?>
        <form method="post" enctype="multipart/form-data" class="card">
            <?php echo bz_csrf_field(); ?>
            <input type="hidden" name="action" value="run_import">
            <input type="hidden" name="platform" value="<?php echo bz_e($activePlatform); ?>">
            <h3 style="margin-top:0">Импорт: <?php echo bz_e($cur['title']); ?></h3>

            <?php if ($cur['mode'] === 'url' || $cur['mode'] === 'url_or_file'): ?>
                <label>URL <?php echo $activePlatform === 'telegraph' ? 'статьи telegra.ph' : 'RSS / Atom ленты'; ?>
                    <input type="url" name="import_url" placeholder="<?php echo $activePlatform === 'telegraph' ? 'https://telegra.ph/...' : 'https://example.com/rss.xml'; ?>" value="<?php echo bz_e($_POST['import_url'] ?? ''); ?>">
                </label>
            <?php endif; ?>

            <?php if ($cur['mode'] === 'file' || $cur['mode'] === 'url_or_file'): ?>
                <label><?php echo $cur['mode'] === 'url_or_file' ? 'Или загрузите файл экспорта' : 'Загрузите файл экспорта'; ?> (<code><?php echo bz_e($cur['accept']); ?></code>)
                    <input type="file" name="import_file" accept="<?php echo bz_e($cur['accept']); ?>">
                </label>
            <?php endif; ?>

            <label style="max-width:320px">Статус импортируемых записей
                <select name="default_status">
                    <option value="approved">approved (опубликовать сразу)</option>
                    <option value="pending">pending (на модерацию, скрыты)</option>
                    <option value="hidden">hidden (скрытые черновики)</option>
                </select>
            </label>

            <button type="submit" class="btn">Запустить перенос</button>
        </form>
        <?php endif; ?>
        <?php
    },
    'manage_settings',
    '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2.5v8M5 7.5l3 3 3-3M2.5 13h11"/></svg>'
);
