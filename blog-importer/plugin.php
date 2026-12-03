<?php
/**
 * Foxberry Plugin: Blog Importer (v1.1.0)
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

/**
 * Проверяет, что URL публичный (без user:pass, только порты 80/443, только публичные IPv4/IPv6),
 * и возвращает данные для привязки IP через CURLOPT_RESOLVE (защита от DNS rebinding / SSRF).
 *
 * @return array{host: string, port: int, ip: string}|null
 */
function bz_bi_resolve_public_url(string $url): ?array
{
    $parts = parse_url($url);
    if (!is_array($parts)) {
        return null;
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
        return null;
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if ($scheme !== 'http' && $scheme !== 'https') {
        return null;
    }
    $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
    if ($port !== 80 && $port !== 443) {
        return null;
    }
    $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        return null;
    }

    $ips = [];
    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        $ips[] = $host;
    } else {
        if (function_exists('dns_get_record')) {
            $recs = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($recs)) {
                foreach ($recs as $r) {
                    if (!empty($r['ip'])) {
                        $ips[] = (string) $r['ip'];
                    } elseif (!empty($r['ipv6'])) {
                        $ips[] = (string) $r['ipv6'];
                    }
                }
            }
        }
        if (empty($ips)) {
            $v4 = @gethostbynamel($host);
            if (is_array($v4)) {
                $ips = $v4;
            }
        }
    }

    if (empty($ips)) {
        return null;
    }
    foreach ($ips as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return null;
        }
    }

    return ['host' => $host, 'port' => $port, 'ip' => $ips[0]];
}

function bz_bi_is_public_url(string $url): bool
{
    return bz_bi_resolve_public_url($url) !== null;
}

function bz_bi_http_get(string $url, int $timeout = 10, int $maxBytes = 10485760): ?string
{
    $resolved = bz_bi_resolve_public_url($url);
    if ($resolved === null) {
        return null;
    }
    $ua = 'Foxberry-Importer/' . FOXBERRY_VERSION;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            $buffer = '';
            $overflow = false;
            $pinIp = str_contains($resolved['ip'], ':') ? ('[' . $resolved['ip'] . ']') : $resolved['ip'];
            $opts = [
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT      => $ua,
                CURLOPT_RESOLVE        => [$resolved['host'] . ':' . $resolved['port'] . ':' . $pinIp],
                CURLOPT_WRITEFUNCTION  => static function ($chHandle, string $chunk) use (&$buffer, &$overflow, $maxBytes): int {
                    $len = strlen($chunk);
                    if (strlen($buffer) + $len > $maxBytes) {
                        $overflow = true;
                        return 0;
                    }
                    $buffer .= $chunk;
                    return $len;
                },
            ];
            curl_setopt_array($ch, $opts);
            $ok = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($ok && !$overflow && $code >= 200 && $code < 300) {
                return $buffer;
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
    $xml = @simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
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
                    'author' => trim((string) ($cm->comment_author ?? bz_pt('blog-importer', 'guest_author'))),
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
    $xml = @simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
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
    $xml = @simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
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
        $srcUrl = bz_safe_http_url((string) ($rec['source_url'] ?? $rec['original_url'] ?? $rec['url'] ?? ''));
        $rawDate = $rec['date'] ?? $rec['published_at'] ?? time();
        $ts = is_numeric($rawDate) ? (int) $rawDate : (strtotime((string) $rawDate) ?: time());

        $format = (($rec['format'] ?? 'html') === 'markdown') ? 'markdown' : 'html';
        $short = (string) ($rec['short_story'] ?? $rec['body_html'] ?? $rec['content'] ?? $rec['body'] ?? $rec['text'] ?? '');
        $full = (string) ($rec['full_story'] ?? '');
        if ($format === 'html' && function_exists('bz_sanitize_html')) {
            $short = bz_sanitize_html($short);
            $full = bz_sanitize_html($full);
        }
        $title = trim((string) ($rec['title'] ?? $rec['subject'] ?? ''));
        if ($title === '') {
            $plain = trim((string) preg_replace('/\s+/u', ' ', strip_tags($short)));
            $title = $plain !== '' ? mb_substr($plain, 0, 72, 'UTF-8') : bz_pt('blog-importer', 'untitled_post', ['date' => date('d.m.Y', $ts)]);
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

        $author = trim((string) ($rec['author'] ?? '')) ?: bz_user_display_name($actor);
        $source = trim((string) ($rec['source'] ?? $rec['platform'] ?? ''));
        $rawTags = $rec['tags'] ?? [];
        $tags = (is_array($rawTags) || is_string($rawTags)) ? bz_parse_tags($rawTags) : [];
        $comments = is_array($rec['comments'] ?? null) ? $rec['comments'] : [];

        // Фильтруем произвольные xfields (только безопасные скалярные ключи)
        $cleanXfields = [];
        if (is_array($rec['xfields'] ?? null)) {
            foreach ($rec['xfields'] as $xk => $xv) {
                $xkStr = (string) $xk;
                if (preg_match('/^[a-zA-Z0-9_\-]{1,40}$/', $xkStr) && is_scalar($xv)) {
                    $cleanXfields[$xkStr] = mb_substr((string) $xv, 0, 2000, 'UTF-8');
                }
            }
        }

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
                'xfields'           => $cleanXfields,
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
                        'author'   => trim((string) ($cm['author'] ?? bz_pt('blog-importer', 'guest_author'))),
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
    bz_pt('blog-importer', 'menu_title'),
    function (?array $currentUser): void {
        $flashOk = '';
        $flashErr = '';
        $activePlatform = trim((string) ($_GET['platform'] ?? $_POST['platform'] ?? ''));

        $platforms = [
            'wordpress' => ['title' => bz_pt('blog-importer', 'platform_wordpress_title'), 'desc' => bz_pt('blog-importer', 'platform_wordpress_desc'), 'mode' => 'file', 'accept' => '.xml'],
            'lj'        => ['title' => bz_pt('blog-importer', 'platform_lj_title'), 'desc' => bz_pt('blog-importer', 'platform_lj_desc'), 'mode' => 'file', 'accept' => '.xml'],
            'rss'       => ['title' => bz_pt('blog-importer', 'platform_rss_title'), 'desc' => bz_pt('blog-importer', 'platform_rss_desc'), 'mode' => 'url_or_file', 'accept' => '.xml,.rss,.atom'],
            'telegraph' => ['title' => bz_pt('blog-importer', 'platform_telegraph_title'), 'desc' => bz_pt('blog-importer', 'platform_telegraph_desc'), 'mode' => 'url', 'accept' => ''],
            'markdown'  => ['title' => bz_pt('blog-importer', 'platform_markdown_title'), 'desc' => bz_pt('blog-importer', 'platform_markdown_desc'), 'mode' => 'file', 'accept' => '.md,.markdown,.zip'],
            'json'      => ['title' => bz_pt('blog-importer', 'platform_json_title'), 'desc' => bz_pt('blog-importer', 'platform_json_desc'), 'mode' => 'file', 'accept' => '.json'],
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'run_import') {
            if (!bz_csrf_verify()) {
                $flashErr = bz_pt('blog-importer', 'err_csrf');
            } elseif (!isset($platforms[$activePlatform])) {
                $flashErr = bz_pt('blog-importer', 'err_select_platform');
            } else {
                $defaultStatus = (string) ($_POST['default_status'] ?? 'approved');
                $records = [];
                $upload = $_FILES['import_file'] ?? null;
                $fileContent = '';
                $fileName = '';
                $maxUploadBytes = 20 * 1024 * 1024; // 20 МБ
                if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && !empty($upload['tmp_name'])) {
                    $tmpPath = (string) $upload['tmp_name'];
                    $upSize = (int) ($upload['size'] ?? 0);
                    if (!is_uploaded_file($tmpPath)) {
                        $flashErr = bz_pt('blog-importer', 'err_invalid_upload');
                    } elseif ($upSize <= 0 || $upSize > $maxUploadBytes) {
                        $flashErr = bz_pt('blog-importer', 'err_file_too_large');
                    } else {
                        $fileName = (string) ($upload['name'] ?? '');
                        $upExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                        if ($upExt !== 'zip') {
                            $fileContent = (string) @file_get_contents($tmpPath);
                        } else {
                            $fileContent = '__ZIP__';
                        }
                    }
                }
                $urlInput = trim((string) ($_POST['import_url'] ?? ''));

                if ($flashErr !== '') {
                    // ошибка валидации загрузки
                } elseif ($activePlatform === 'wordpress') {
                    if ($fileContent === '') {
                        $flashErr = bz_pt('blog-importer', 'err_upload_wp');
                    } else {
                        $records = bz_bi_parse_wordpress($fileContent);
                    }
                } elseif ($activePlatform === 'lj') {
                    if ($fileContent === '') {
                        $flashErr = bz_pt('blog-importer', 'err_upload_lj');
                    } else {
                        $records = bz_bi_parse_lj($fileContent);
                    }
                } elseif ($activePlatform === 'rss') {
                    $xmlRaw = $fileContent !== '' ? $fileContent : ($urlInput !== '' ? (bz_bi_http_get($urlInput, 12) ?? '') : '');
                    if ($xmlRaw === '') {
                        $flashErr = bz_pt('blog-importer', 'err_rss_input');
                    } else {
                        $records = bz_bi_parse_rss_atom($xmlRaw);
                    }
                } elseif ($activePlatform === 'telegraph') {
                    if (!preg_match('#^https?://(?:www\.)?telegra\.ph/([^/?\#]+)#i', $urlInput, $tm)) {
                        $flashErr = bz_pt('blog-importer', 'err_telegraph_url');
                    } else {
                        $apiRaw = bz_bi_http_get('https://api.telegra.ph/getPage/' . rawurlencode($tm[1]) . '?return_content=true', 10);
                        $apiData = is_string($apiRaw) ? json_decode($apiRaw, true) : null;
                        if (!is_array($apiData) || empty($apiData['ok']) || empty($apiData['result'])) {
                            $flashErr = bz_pt('blog-importer', 'err_telegraph_fetch');
                        } else {
                            $res = $apiData['result'];
                            $records[] = [
                                'external_id' => 'telegraph-' . $tm[1],
                                'title'       => (string) ($res['title'] ?? bz_pt('blog-importer', 'telegraph_default_title')),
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
                        $flashErr = bz_pt('blog-importer', 'err_upload_markdown');
                    } else {
                        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                        $mdFiles = [];
                        if ($ext === 'zip' && class_exists('ZipArchive') && !empty($upload['tmp_name'])) {
                            $zip = new ZipArchive();
                            if ($zip->open((string) $upload['tmp_name']) === true) {
                                $maxZipFiles = 500;
                                $maxEntryBytes = 2 * 1024 * 1024;
                                $maxTotalBytes = 32 * 1024 * 1024;
                                $totalBytes = 0;
                                $limit = min($zip->numFiles, $maxZipFiles);
                                for ($i = 0; $i < $limit; $i++) {
                                    $nm = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                                    if (str_contains($nm, '..') || str_contains($nm, '__MACOSX') || !preg_match('/\.(md|markdown)$/i', $nm)) {
                                        continue;
                                    }
                                    $st = $zip->statIndex($i);
                                    $eSize = is_array($st) ? (int) ($st['size'] ?? 0) : 0;
                                    if ($eSize <= 0 || $eSize > $maxEntryBytes || ($totalBytes + $eSize) > $maxTotalBytes) {
                                        continue;
                                    }
                                    $rawEntry = $zip->getFromIndex($i);
                                    if (is_string($rawEntry) && strlen($rawEntry) <= $maxEntryBytes && ($totalBytes + strlen($rawEntry)) <= $maxTotalBytes) {
                                        $totalBytes += strlen($rawEntry);
                                        $mdFiles[$nm] = $rawEntry;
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
                            $metaTitle = is_scalar($m['title'] ?? null) ? trim((string) $m['title']) : '';
                            $metaSource = is_scalar($m['source'] ?? null) ? trim((string) $m['source']) : '';
                            $metaUrl = is_scalar($m['source_url'] ?? null) ? (string) $m['source_url'] : (is_scalar($m['url'] ?? null) ? (string) $m['url'] : '');
                            $metaCat = is_scalar($m['category'] ?? null) ? trim((string) $m['category']) : '';
                            $metaDate = is_scalar($m['date'] ?? null) ? $m['date'] : time();
                            $records[] = [
                                'external_id' => 'md-' . sha1($fn . substr($parsed['body'], 0, 200)),
                                'title'       => $metaTitle !== '' ? $metaTitle : pathinfo($fn, PATHINFO_FILENAME),
                                'date'        => $metaDate,
                                'short_story' => $parsed['body'],
                                'format'      => 'markdown',
                                'source'      => $metaSource !== '' ? $metaSource : 'Markdown',
                                'source_url'  => bz_safe_http_url($metaUrl),
                                'tags'        => $m['tags'] ?? [],
                                'category'    => $metaCat,
                            ];
                        }
                    }
                } elseif ($activePlatform === 'json') {
                    $decoded = $fileContent !== '' ? json_decode($fileContent, true) : null;
                    if (!is_array($decoded)) {
                        $flashErr = bz_pt('blog-importer', 'err_upload_json');
                    } else {
                        $records = array_is_list($decoded) ? $decoded : (array) ($decoded['posts'] ?? $decoded['items'] ?? []);
                    }
                }

                if ($flashErr === '') {
                    if (empty($records)) {
                        $flashErr = bz_pt('blog-importer', 'err_no_records');
                    } else {
                        $stats = bz_bi_import_records($records, $currentUser ?? [], $defaultStatus);
                        bz_audit_log(
                            'blog_import',
                            bz_pt('blog-importer', 'audit_imported', [
                                'platform' => $activePlatform,
                                'imported' => $stats['imported'],
                                'skipped'  => $stats['skipped'],
                                'comments' => $stats['comments'],
                            ]),
                            $currentUser
                        );
                        $flashOk = bz_pt('blog-importer', 'import_done', [
                            'imported' => $stats['imported'],
                            'skipped'  => $stats['skipped'],
                            'comments' => $stats['comments'],
                        ]);
                    }
                }
            }
        }
        ?>
        <h2><?php echo bz_e_pt('blog-importer', 'page_heading'); ?></h2>
        <p><?php echo bz_e_pt('blog-importer', 'page_intro'); ?></p>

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
                    <?php echo $sel ? bz_e_pt('blog-importer', 'btn_selected') : (bz_e_pt('blog-importer', 'btn_migrate') . ' &rarr;'); ?>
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
            <h3 style="margin-top:0"><?php echo bz_e_pt('blog-importer', 'form_heading', ['platform' => $cur['title']]); ?></h3>

            <?php if ($cur['mode'] === 'url' || $cur['mode'] === 'url_or_file'): ?>
                <label><?php echo $activePlatform === 'telegraph' ? bz_e_pt('blog-importer', 'label_url_telegraph') : bz_e_pt('blog-importer', 'label_url_rss'); ?>
                    <input type="url" name="import_url" placeholder="<?php echo $activePlatform === 'telegraph' ? 'https://telegra.ph/...' : 'https://example.com/rss.xml'; ?>" value="<?php echo bz_e($_POST['import_url'] ?? ''); ?>">
                </label>
            <?php endif; ?>

            <?php if ($cur['mode'] === 'file' || $cur['mode'] === 'url_or_file'): ?>
                <label><?php echo $cur['mode'] === 'url_or_file' ? bz_e_pt('blog-importer', 'label_file_or_upload') : bz_e_pt('blog-importer', 'label_file_upload'); ?> (<code><?php echo bz_e($cur['accept']); ?></code>)
                    <input type="file" name="import_file" accept="<?php echo bz_e($cur['accept']); ?>">
                </label>
            <?php endif; ?>

            <label style="max-width:320px"><?php echo bz_e_pt('blog-importer', 'label_default_status'); ?>
                <select name="default_status">
                    <option value="approved"><?php echo bz_e_pt('blog-importer', 'status_approved'); ?></option>
                    <option value="pending"><?php echo bz_e_pt('blog-importer', 'status_pending'); ?></option>
                    <option value="hidden"><?php echo bz_e_pt('blog-importer', 'status_hidden'); ?></option>
                </select>
            </label>

            <button type="submit" class="btn"><?php echo bz_e_pt('blog-importer', 'btn_run_import'); ?></button>
        </form>
        <?php endif; ?>
        <?php
    },
    'manage_settings',
    '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2.5v8M5 7.5l3 3 3-3M2.5 13h11"/></svg>'
);
