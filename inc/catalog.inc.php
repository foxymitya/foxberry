<?php
/**
 * Foxberry — встроенный каталог официальных тем и плагинов (GitHub).
 *
 * Загружает catalog.json из веток themes / plugins официального репозитория Foxberry,
 * проверяет наличие обновлений и устанавливает/обновляет пакеты в 1 клик с верификацией
 * детерминированной контрольной суммы tree_sha256 и атомарной заменой директории.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_catalog_repo(): string
{
    return 'foxymitya/foxberry';
}

function bz_catalog_is_allowed_host(string $url): bool
{
    $parts = parse_url($url);
    if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
        return false;
    }
    if (isset($parts['port']) || isset($parts['user']) || isset($parts['pass'])) {
        return false;
    }
    $host = strtolower((string) ($parts['host'] ?? ''));
    return in_array($host, [
        'raw.githubusercontent.com',
        'codeload.github.com',
        'api.github.com',
        'github.com',
        'objects.githubusercontent.com',
        'release-assets.githubusercontent.com',
    ], true);
}

function bz_catalog_http_get(string $url, int $timeout = 10, int $maxBytes = 2097152): ?string
{
    if (!bz_catalog_is_allowed_host($url)) {
        return null;
    }
    $ua = 'Foxberry-Catalog/' . FOXBERRY_VERSION;
    $currentUrl = $url;

    for ($hop = 0; $hop <= 3; $hop++) {
        if (!bz_catalog_is_allowed_host($currentUrl)) {
            return null;
        }
        if (function_exists('curl_init')) {
            $ch = curl_init($currentUrl);
            if ($ch === false) {
                return null;
            }
            $buf = '';
            $overflow = false;
            $location = '';
            $opts = [
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT      => $ua,
                CURLOPT_HTTPHEADER     => ['Accept: application/json'],
                CURLOPT_HEADERFUNCTION => static function ($ch, string $header) use (&$location): int {
                    if (stripos($header, 'Location:') === 0) {
                        $location = trim(substr($header, 9));
                    }
                    return strlen($header);
                },
                CURLOPT_WRITEFUNCTION  => static function ($ch, string $chunk) use (&$buf, &$overflow, $maxBytes): int {
                    if (strlen($buf) + strlen($chunk) > $maxBytes) {
                        $overflow = true;
                        return 0;
                    }
                    $buf .= $chunk;
                    return strlen($chunk);
                },
            ];
            if (defined('CURLPROTO_HTTPS')) {
                $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
            }
            curl_setopt_array($ch, $opts);
            $ok = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            unset($ch);

            if ($overflow) {
                return null;
            }
            if ($code >= 300 && $code < 400 && $location !== '') {
                $currentUrl = $location;
                continue;
            }
            return ($ok && $code >= 200 && $code < 300) ? $buf : null;
        }

        if (ini_get('allow_url_fopen')) {
            $ctx = stream_context_create([
                'http' => [
                    'method'          => 'GET',
                    'header'          => "User-Agent: {$ua}\r\nAccept: application/json\r\n",
                    'timeout'         => $timeout,
                    'follow_location' => 0,
                ],
                'ssl' => [
                    'verify_peer'      => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $stream = @fopen($currentUrl, 'rb', false, $ctx);
            if ($stream === false) {
                return null;
            }
            $buf = '';
            while (!feof($stream)) {
                $chunk = fread($stream, 65536);
                if ($chunk === false) {
                    fclose($stream);
                    return null;
                }
                $buf .= $chunk;
                if (strlen($buf) > $maxBytes) {
                    fclose($stream);
                    return null;
                }
            }
            fclose($stream);
            return $buf !== '' ? $buf : null;
        }
        return null;
    }

    return null;
}

function bz_catalog_http_download(string $url, string $destPath, int $timeout = 30, int $maxBytes = 33554432): bool
{
    if (!bz_catalog_is_allowed_host($url)) {
        return false;
    }
    $ua = 'Foxberry-Catalog/' . FOXBERRY_VERSION;
    $currentUrl = $url;

    for ($hop = 0; $hop <= 3; $hop++) {
        if (!bz_catalog_is_allowed_host($currentUrl)) {
            return false;
        }
        if (function_exists('curl_init')) {
            $fp = @fopen($destPath, 'wb');
            if ($fp === false) {
                return false;
            }
            $ch = curl_init($currentUrl);
            if ($ch === false) {
                fclose($fp);
                @unlink($destPath);
                return false;
            }
            $written = 0;
            $overflow = false;
            $location = '';
            $opts = [
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT      => $ua,
                CURLOPT_HEADERFUNCTION => static function ($ch, string $header) use (&$location): int {
                    if (stripos($header, 'Location:') === 0) {
                        $location = trim(substr($header, 9));
                    }
                    return strlen($header);
                },
                CURLOPT_WRITEFUNCTION  => static function ($ch, string $chunk) use ($fp, &$written, &$overflow, $maxBytes): int {
                    $len = strlen($chunk);
                    if ($written + $len > $maxBytes) {
                        $overflow = true;
                        return 0;
                    }
                    $n = fwrite($fp, $chunk);
                    if ($n === false || $n !== $len) {
                        return 0;
                    }
                    $written += $n;
                    return $n;
                },
            ];
            if (defined('CURLPROTO_HTTPS')) {
                $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
            }
            curl_setopt_array($ch, $opts);
            $ok = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            unset($ch);
            fclose($fp);

            if ($overflow) {
                @unlink($destPath);
                return false;
            }
            if ($code >= 300 && $code < 400 && $location !== '') {
                @unlink($destPath);
                $currentUrl = $location;
                continue;
            }
            if ($ok && $code >= 200 && $code < 300 && $written > 0) {
                return true;
            }
            @unlink($destPath);
            return false;
        }

        if (ini_get('allow_url_fopen')) {
            $ctx = stream_context_create([
                'http' => [
                    'method'          => 'GET',
                    'header'          => "User-Agent: {$ua}\r\n",
                    'timeout'         => $timeout,
                    'follow_location' => 0,
                ],
                'ssl' => [
                    'verify_peer'      => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $in = @fopen($currentUrl, 'rb', false, $ctx);
            if ($in === false) {
                return false;
            }
            $out = @fopen($destPath, 'wb');
            if ($out === false) {
                fclose($in);
                return false;
            }
            $written = 0;
            $ok = true;
            while (!feof($in)) {
                $chunk = fread($in, 65536);
                if ($chunk === false) {
                    $ok = false;
                    break;
                }
                $written += strlen($chunk);
                if ($written > $maxBytes) {
                    $ok = false;
                    break;
                }
                if (fwrite($out, $chunk) === false) {
                    $ok = false;
                    break;
                }
            }
            fclose($in);
            fclose($out);
            if ($ok && $written > 0) {
                return true;
            }
            @unlink($destPath);
            return false;
        }
        return false;
    }

    return false;
}

/**
 * Вычисляет детерминированный SHA-256 дерева файлов директории.
 * Формат манифеста: отсортированные по strcmp строки "<relPath>\0<sha256(bytes)>\n".
 */
function bz_catalog_compute_tree_sha256(string $dir): string
{
    $dir = rtrim($dir, '/\\');
    if (!is_dir($dir)) {
        return '';
    }
    $files = [];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $fileInfo) {
        if ($fileInfo->isLink() || !$fileInfo->isFile()) {
            continue;
        }
        $base = $fileInfo->getFilename();
        if ($base === '.DS_Store') {
            continue;
        }
        $abs = $fileInfo->getPathname();
        $rel = str_replace('\\', '/', substr($abs, strlen($dir) + 1));
        if ($rel === '' || str_starts_with($rel, '.git/')) {
            continue;
        }
        $files[$rel] = $abs;
    }
    uksort($files, 'strcmp');
    $manifest = '';
    foreach ($files as $rel => $abs) {
        $fileHash = hash_file('sha256', $abs);
        if ($fileHash === false) {
            return '';
        }
        $manifest .= $rel . "\0" . $fileHash . "\n";
    }
    return hash('sha256', $manifest);
}

/**
 * Рекурсивно удаляет временную директорию каталога.
 */
function bz_catalog_rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $item) {
        if ($item->isDir() && !$item->isLink()) {
            @rmdir($item->getPathname());
        } else {
            @unlink($item->getPathname());
        }
    }
    @rmdir($dir);
}

/**
 * Загружает официальный каталог тем или плагинов (кэш 6 часов в cache/).
 *
 * @return array{ok: bool, items: array<string, array<string, mixed>>, fetched_at: int, error: string}
 */
function bz_catalog_fetch(string $kind, bool $force = false): array
{
    if (!in_array($kind, ['themes', 'plugins'], true)) {
        return ['ok' => false, 'items' => [], 'fetched_at' => 0, 'error' => 'Invalid catalog kind'];
    }

    $cacheFile = cache_directory . '/catalog_' . $kind . '.json';
    $ttl = 6 * 3600;
    if (!$force && is_file($cacheFile)) {
        $cached = json_decode((string) @file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached['ok']) && (time() - (int) ($cached['fetched_at'] ?? 0)) < $ttl) {
            return $cached;
        }
    }

    $repo = bz_catalog_repo();
    $url = 'https://raw.githubusercontent.com/' . $repo . '/' . $kind . '/catalog.json';
    $raw = bz_catalog_http_get($url, 10);
    if ($raw === null) {
        return [
            'ok'         => false,
            'items'      => [],
            'fetched_at' => time(),
            'error'      => bz_t('catalog.err_fetch'),
        ];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || !is_array($decoded['items'] ?? null)) {
        return [
            'ok'         => false,
            'items'      => [],
            'fetched_at' => time(),
            'error'      => bz_t('catalog.err_invalid_json'),
        ];
    }

    $items = [];
    foreach ($decoded['items'] as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $slug = trim((string) ($entry['slug'] ?? ''));
        if ($slug === '' || !preg_match('/^[a-z0-9][a-z0-9_\-]{0,63}$/', $slug)) {
            continue;
        }
        $items[$slug] = $entry;
    }
    ksort($items);

    $result = [
        'ok'         => true,
        'items'      => $items,
        'fetched_at' => time(),
        'error'      => '',
    ];

    if (is_dir(cache_directory) || @mkdir(cache_directory, 0755, true)) {
        @file_put_contents($cacheFile, json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    return $result;
}

/**
 * Возвращает локализованное название/описание записи каталога.
 */
function bz_catalog_item_text(array $item, string $field, string $fallback = ''): string
{
    $i18nKey = $field . '_i18n';
    $base = (string) ($item[$field] ?? $fallback);
    if (is_array($item[$i18nKey] ?? null) && function_exists('bz_pick_i18n_field')) {
        return bz_pick_i18n_field($item[$i18nKey], $base);
    }
    return $base;
}

/**
 * Устанавливает или обновляет тему или плагин из официального каталога GitHub.
 *
 * @return array{ok: bool, updated: bool, version: string, name: string, error: string}
 */
function bz_catalog_install(string $kind, string $slug): array
{
    $fail = static fn(string $msg): array => [
        'ok'      => false,
        'updated' => false,
        'version' => '',
        'name'    => $slug,
        'error'   => $msg,
    ];

    if (!in_array($kind, ['themes', 'plugins'], true)) {
        return $fail('Invalid catalog kind');
    }

    $slug = trim($slug);
    if ($slug === '' || !preg_match('/^[a-z0-9][a-z0-9_\-]{0,63}$/', $slug)) {
        return $fail(bz_t('catalog.err_invalid_slug'));
    }

    if ($kind === 'themes' && in_array($slug, ['default', 'simple-modern'], true)) {
        return $fail(bz_t('catalog.err_builtin_theme'));
    }

    if (!class_exists('ZipArchive')) {
        return $fail(bz_t('catalog.err_no_zip'));
    }

    $baseDir = $kind === 'themes' ? themes_directory : plugins_directory;
    if (!is_dir($baseDir) && !@mkdir($baseDir, 0755, true)) {
        return $fail(bz_t('catalog.err_dir_not_writable'));
    }
    if (!is_writable($baseDir)) {
        return $fail(bz_t('catalog.err_dir_not_writable'));
    }

    $catalog = bz_catalog_fetch($kind, true);
    if (empty($catalog['ok']) || !isset($catalog['items'][$slug])) {
        return $fail($catalog['error'] !== '' ? $catalog['error'] : bz_t('catalog.err_not_found', ['slug' => $slug]));
    }

    $entry = $catalog['items'][$slug];
    $itemName = bz_catalog_item_text($entry, 'name', $slug);
    $itemVersion = (string) ($entry['version'] ?? '1.0.0');
    $expectedSha = strtolower(trim((string) ($entry['tree_sha256'] ?? '')));
    if (!preg_match('/^[a-f0-9]{64}$/', $expectedSha)) {
        return $fail(bz_t('catalog.err_missing_checksum'));
    }

    $minVer = trim((string) ($entry['min_foxberry'] ?? ''));
    if ($minVer !== '' && version_compare(ltrim(FOXBERRY_VERSION, 'vV'), ltrim($minVer, 'vV'), '<')) {
        return $fail(bz_t('catalog.err_min_version', ['min' => $minVer, 'current' => FOXBERRY_VERSION]));
    }

    if (!is_dir(cache_directory) && !@mkdir(cache_directory, 0755, true)) {
        return $fail(bz_t('catalog.err_cache_dir'));
    }

    $token = bin2hex(random_bytes(8));
    $zipPath = cache_directory . '/catalog_' . $kind . '_' . $slug . '_' . $token . '.zip';
    $stagingDir = $baseDir . '/.' . $slug . '.stage.' . $token;

    $repo = bz_catalog_repo();
    $zipUrl = 'https://codeload.github.com/' . $repo . '/zip/refs/heads/' . $kind;
    if (!bz_catalog_http_download($zipUrl, $zipPath, 30, 33554432)) {
        return $fail(bz_t('catalog.err_download'));
    }

    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        @unlink($zipPath);
        return $fail(bz_t('catalog.err_zip_open'));
    }

    if (!@mkdir($stagingDir, 0755, true)) {
        $zip->close();
        @unlink($zipPath);
        return $fail(bz_t('catalog.err_dir_not_writable'));
    }

    $extractedFiles = 0;
    $extractedBytes = 0;
    $maxFiles = 500;
    $maxBytes = 33554432;
    $extractErr = '';

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $stat = $zip->statIndex($i);
        if (!is_array($stat)) {
            continue;
        }
        $name = str_replace('\\', '/', (string) $stat['name']);
        if (str_ends_with($name, '/')) {
            continue;
        }
        // Первый сегмент — корневая папка архива GitHub (например foxberry-themes/)
        $firstSlash = strpos($name, '/');
        if ($firstSlash === false) {
            continue;
        }
        $inside = substr($name, $firstSlash + 1);
        $prefix = $slug . '/';
        if (!str_starts_with($inside, $prefix)) {
            continue;
        }
        $rel = substr($inside, strlen($prefix));
        if (
            $rel === ''
            || str_starts_with($rel, '/')
            || str_contains($rel, '..')
            || str_contains($rel, "\0")
            || str_contains($rel, ':')
            || in_array('.git', explode('/', $rel), true)
        ) {
            $extractErr = bz_t('catalog.err_unsafe_path');
            break;
        }
        if (basename($rel) === '.DS_Store') {
            continue;
        }
        // Защита от симлинков в ZIP (UNIX external attributes через getExternalAttributesIndex)
        $opsys = 0;
        $extAttr = 0;
        if ($zip->getExternalAttributesIndex($i, $opsys, $extAttr)) {
            if ($opsys === ZipArchive::OPSYS_UNIX && ((($extAttr >> 16) & 0170000) === 0120000)) {
                $extractErr = bz_t('catalog.err_unsafe_path');
                break;
            }
        }

        $extractedFiles++;
        if ($extractedFiles > $maxFiles) {
            $extractErr = bz_t('catalog.err_size_limit');
            break;
        }

        $dest = $stagingDir . '/' . $rel;
        $parent = dirname($dest);
        if (!is_dir($parent) && !@mkdir($parent, 0755, true)) {
            $extractErr = bz_t('catalog.err_dir_not_writable');
            break;
        }

        $inStream = $zip->getStreamIndex($i);
        if (!is_resource($inStream)) {
            $extractErr = bz_t('catalog.err_zip_open');
            break;
        }
        $outStream = @fopen($dest, 'wb');
        if ($outStream === false) {
            fclose($inStream);
            $extractErr = bz_t('catalog.err_dir_not_writable');
            break;
        }
        while (!feof($inStream)) {
            $chunk = fread($inStream, 65536);
            if ($chunk === false) {
                $extractErr = bz_t('catalog.err_zip_open');
                break;
            }
            $extractedBytes += strlen($chunk);
            if ($extractedBytes > $maxBytes) {
                $extractErr = bz_t('catalog.err_size_limit');
                break;
            }
            if ($chunk !== '' && fwrite($outStream, $chunk) === false) {
                $extractErr = bz_t('catalog.err_dir_not_writable');
                break;
            }
        }
        fclose($inStream);
        fclose($outStream);
        if ($extractErr !== '') {
            break;
        }
    }

    $zip->close();
    @unlink($zipPath);

    if ($extractErr !== '' || $extractedFiles === 0) {
        bz_catalog_rrmdir($stagingDir);
        return $fail($extractErr !== '' ? $extractErr : bz_t('catalog.err_not_found', ['slug' => $slug]));
    }

    $actualSha = bz_catalog_compute_tree_sha256($stagingDir);
    if ($actualSha === '' || !hash_equals($expectedSha, $actualSha)) {
        bz_catalog_rrmdir($stagingDir);
        return $fail(bz_t('catalog.err_checksum_mismatch'));
    }

    $targetDir = $baseDir . '/' . $slug;
    $backupDir = $baseDir . '/.' . $slug . '.bak.' . $token;
    $wasInstalled = is_dir($targetDir);

    if ($wasInstalled) {
        if (!@rename($targetDir, $backupDir)) {
            bz_catalog_rrmdir($stagingDir);
            return $fail(bz_t('catalog.err_replace_failed'));
        }
    }

    if (!@rename($stagingDir, $targetDir)) {
        if ($wasInstalled && is_dir($backupDir)) {
            @rename($backupDir, $targetDir);
        }
        bz_catalog_rrmdir($stagingDir);
        return $fail(bz_t('catalog.err_replace_failed'));
    }

    if ($wasInstalled && is_dir($backupDir)) {
        bz_catalog_rrmdir($backupDir);
    }

    bz_cache_clear();
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }

    return [
        'ok'      => true,
        'updated' => $wasInstalled,
        'version' => $itemVersion,
        'name'    => $itemName,
        'error'   => '',
    ];
}
