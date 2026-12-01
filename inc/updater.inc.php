<?php
/**
 * Foxberry — проверка обновлений через GitHub Releases API, детекция Critical Updates
 * и безопасный Auto-Updater по кнопке.
 *
 * Перед обновлением автоматически создаёт полный бэкап БД (pre-update) и обновляет
 * только системные файлы ядра, строго НЕ трогая data/, backup/, cache/, plugins/ и сторонние темы.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_updater_repo(): string
{
    // Фиксированный официальный репозиторий Foxberry (нельзя подменить через config.php)
    return 'foxymitya/foxberry';
}

function bz_updater_is_allowed_host(string $url): bool
{
    $parts = parse_url($url);
    if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
        return false;
    }
    $host = strtolower((string) ($parts['host'] ?? ''));
    return in_array($host, [
        'api.github.com',
        'github.com',
        'codeload.github.com',
        'objects.githubusercontent.com',
        'release-assets.githubusercontent.com',
    ], true);
}

function bz_updater_http_get(string $url, int $timeout = 6): ?string
{
    if (!bz_updater_is_allowed_host($url)) {
        return null;
    }
    $ua = 'Foxberry-Updater/' . FOXBERRY_VERSION;
    $raw = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 3,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT      => $ua,
                CURLOPT_HTTPHEADER     => ['Accept: application/vnd.github+json'],
            ];
            if (defined('CURLPROTO_HTTPS')) {
                $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
                $opts[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTPS;
            }
            curl_setopt_array($ch, $opts);
            $res = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $effUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            curl_close($ch);
            if (is_string($res) && $code >= 200 && $code < 300 && ($effUrl === '' || bz_updater_is_allowed_host($effUrl))) {
                $raw = $res;
            }
        }
    } elseif (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create([
            'http' => [
                'method'          => 'GET',
                'header'          => "User-Agent: {$ua}\r\nAccept: application/vnd.github+json\r\n",
                'timeout'         => $timeout,
                'follow_location' => 0,
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);
        $res = @file_get_contents($url, false, $ctx);
        if (is_string($res) && $res !== '') {
            $raw = $res;
        }
    }

    return is_string($raw) ? $raw : null;
}

function bz_updater_has_critical_marker(string $name, string $body): bool
{
    $haystack = $name . "\n" . $body;
    return (bool) preg_match('/(\[CRITICAL\]|\[SECURITY\]|Severity\s*:\s*critical)/i', $haystack);
}

/**
 * Проверяет доступность новых релизов на GitHub (кэш 6 часов в cache/).
 *
 * @return array{
 *   ok: bool,
 *   current: string,
 *   latest: string,
 *   has_update: bool,
 *   is_critical: bool,
 *   release_name: string,
 *   release_notes: string,
 *   html_url: string,
 *   zip_url: string,
 *   published_at: string,
 *   checked_at: int,
 *   error: string
 * }
 */
function bz_updater_check(bool $force = false): array
{
    $current = ltrim(FOXBERRY_VERSION, 'vV');
    $repo = bz_updater_repo();
    $base = [
        'ok'            => false,
        'current'       => $current,
        'latest'        => $current,
        'has_update'    => false,
        'is_critical'   => false,
        'release_name'  => '',
        'release_notes' => '',
        'html_url'      => 'https://github.com/' . $repo . '/releases',
        'zip_url'       => '',
        'published_at'  => '',
        'checked_at'    => time(),
        'error'         => '',
    ];

    if (!$force && !bz_config('update_check_enabled', true)) {
        $base['error'] = 'Проверка обновлений отключена в настройках.';
        return $base;
    }

    $cacheKey = 'github_updater:' . $repo . ':' . $current;
    if (!$force) {
        $cached = bz_cache_get($cacheKey, 21600); // 6 часов
        if (is_array($cached)) {
            return $cached;
        }
    }

    $apiUrl = 'https://api.github.com/repos/' . $repo . '/releases?per_page=10';
    $raw = bz_updater_http_get($apiUrl, 6);
    if ($raw === null) {
        $base['error'] = 'Не удалось связаться с GitHub Releases API (таймаут или нет сети).';
        return $base;
    }

    $releases = json_decode($raw, true);
    if (!is_array($releases)) {
        $base['error'] = 'Некорректный ответ GitHub API.';
        return $base;
    }

    // Фильтруем черновики/пререлизы и ищем самый свежий релиз + проверяем все пропущенные на Critical
    $valid = [];
    foreach ($releases as $rel) {
        if (!is_array($rel) || !empty($rel['draft']) || !empty($rel['prerelease'])) {
            continue;
        }
        $tag = trim((string) ($rel['tag_name'] ?? ''));
        $ver = ltrim($tag, 'vV');
        if ($ver === '') {
            continue;
        }
        $rel['_ver'] = $ver;
        $valid[] = $rel;
    }

    if (empty($valid)) {
        $base['ok'] = true;
        bz_cache_set($cacheKey, $base, time() + 21600);
        return $base;
    }

    usort($valid, fn(array $a, array $b): int => version_compare($b['_ver'], $a['_ver']));
    $latest = $valid[0];
    $latestVer = (string) $latest['_ver'];
    $hasUpdate = version_compare($latestVer, $current, '>');

    $isCritical = false;
    if ($hasUpdate) {
        foreach ($valid as $rel) {
            if (version_compare((string) $rel['_ver'], $current, '>')) {
                if (bz_updater_has_critical_marker((string) ($rel['name'] ?? ''), (string) ($rel['body'] ?? ''))) {
                    $isCritical = true;
                    break;
                }
            }
        }
    }

    // Предпочитаем официальный ZIP-архив из assets, иначе zipball_url
    $zipUrl = (string) ($latest['zipball_url'] ?? '');
    foreach ((array) ($latest['assets'] ?? []) as $asset) {
        $aName = strtolower((string) ($asset['name'] ?? ''));
        $aUrl = (string) ($asset['browser_download_url'] ?? '');
        if ($aUrl !== '' && str_ends_with($aName, '.zip')) {
            $zipUrl = $aUrl;
            break;
        }
    }

    $result = [
        'ok'            => true,
        'current'       => $current,
        'latest'        => $latestVer,
        'has_update'    => $hasUpdate,
        'is_critical'   => $isCritical,
        'release_name'  => trim((string) ($latest['name'] ?? ('v' . $latestVer))),
        'release_notes' => trim((string) ($latest['body'] ?? '')),
        'html_url'      => (string) ($latest['html_url'] ?? $base['html_url']),
        'zip_url'       => $zipUrl,
        'published_at'  => (string) ($latest['published_at'] ?? ''),
        'checked_at'    => time(),
        'error'         => '',
    ];

    bz_cache_set($cacheKey, $result, time() + 21600);
    return $result;
}

function bz_updater_is_allowed_core_path(string $relPath): bool
{
    $norm = ltrim(str_replace('\\', '/', $relPath), '/');
    if ($norm === '' || str_contains($norm, '..')) {
        return false;
    }

    // Никогда не возвращаем install.php, если он уже был удалён
    if ($norm === 'install.php' && !is_file(root_directory . '/install.php')) {
        return false;
    }

    // Строго запрещённые пользовательские директории
    foreach (['data/', 'backup/', 'cache/', 'plugins/', '.git/'] as $forbiddenPrefix) {
        if (str_starts_with($norm, $forbiddenPrefix)) {
            return false;
        }
    }

    // Разрешённые директории ядра и базовых тем
    foreach (['inc/', 'assets/', 'themes/default/', 'themes/simple-modern/', 'tools/'] as $allowedPrefix) {
        if (str_starts_with($norm, $allowedPrefix)) {
            return true;
        }
    }

    // Разрешённые корневые файлы ядра
    $allowedRootFiles = [
        'index.php', 'admin.php', 'api.php', 'show_news.php', 'show_search.php',
        'rss.php', 'print.php', 'LICENSE', 'README.md', 'CHANGELOG.md',
        'themes/README.md', 'plugins/README.md',
    ];
    return in_array($norm, $allowedRootFiles, true);
}

/**
 * Выполняет безопасное обновление ядра из ZIP-архива GitHub релиза.
 *
 * @return array{ok: bool, updated_files: int, pre_backup: string, error: string}
 */
function bz_updater_apply(string $zipUrl, string $targetVersion): array
{
    if (!class_exists('ZipArchive')) {
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => '', 'error' => 'Расширение PHP ZipArchive недоступно. Скачайте релиз вручную с GitHub.'];
    }
    if (!is_writable(root_directory)) {
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => '', 'error' => 'Нет прав на запись в корневую папку Foxberry. Обновите файлы вручную по FTP/SFTP.'];
    }
    if (!bz_updater_is_allowed_host($zipUrl)) {
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => '', 'error' => 'Недопустимый URL архива обновления (разрешены только официальные HTTPS-хосты GitHub).'];
    }
    if (!preg_match('/^v?\d+\.\d+\.\d+(?:-[a-zA-Z0-9\.\-]+)?$/', $targetVersion)) {
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => '', 'error' => 'Некорректный формат версии релиза.'];
    }
    if (function_exists('set_time_limit')) {
        @set_time_limit(120);
    }

    // 1. Обязательный страховочный бэкап БД перед обновлением
    $backup = bz_backup_create('pre-update');
    $preBackup = $backup['ok'] ? $backup['filename'] : '';

    // 2. Скачиваем ZIP во временный файл в cache/
    if (!is_dir(cache_directory)) {
        @mkdir(cache_directory, BZ_CHMOD_DIR, true);
    }
    $tmpZip = rtrim(cache_directory, '/\\') . '/update-' . getmypid() . '-' . mt_rand(1000, 9999) . '.zip';
    $zipBinary = bz_updater_http_get($zipUrl, 25);
    if ($zipBinary === null || strlen($zipBinary) < 1000) {
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => $preBackup, 'error' => 'Не удалось скачать ZIP-архив с GitHub.'];
    }
    if (@file_put_contents($tmpZip, $zipBinary, LOCK_EX) === false) {
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => $preBackup, 'error' => 'Не удалось сохранить временный ZIP в cache/.'];
    }

    // 3. Распаковываем только разрешённые системные файлы ядра
    $zip = new ZipArchive();
    if ($zip->open($tmpZip) !== true) {
        @unlink($tmpZip);
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => $preBackup, 'error' => 'Повреждённый ZIP-архив обновления.'];
    }

    // Определяем общий префикс папки внутри GitHub zipball (например foxymitya-foxberry-abc1234/)
    $commonPrefix = '';
    if ($zip->numFiles > 0) {
        $first = str_replace('\\', '/', (string) $zip->getNameIndex(0));
        if (str_contains($first, '/')) {
            $candidate = substr($first, 0, strpos($first, '/') + 1);
            $allShare = true;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nm = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if (!str_starts_with($nm, $candidate)) {
                    $allShare = false;
                    break;
                }
            }
            if ($allShare) {
                $commonPrefix = $candidate;
            }
        }
    }

    $updated = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $rawName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
        if (str_ends_with($rawName, '/')) {
            continue; // директория
        }
        $rel = ($commonPrefix !== '' && str_starts_with($rawName, $commonPrefix))
            ? substr($rawName, strlen($commonPrefix))
            : $rawName;

        if (!bz_updater_is_allowed_core_path($rel)) {
            continue;
        }

        $content = $zip->getFromIndex($i);
        if (!is_string($content)) {
            continue;
        }

        $dest = root_directory . '/' . $rel;
        $destDir = dirname($dest);
        if (!is_dir($destDir)) {
            @mkdir($destDir, BZ_CHMOD_DIR, true);
        }

        $tmpDest = $dest . '.upd.' . getmypid();
        if (@file_put_contents($tmpDest, $content, LOCK_EX) !== false && @rename($tmpDest, $dest)) {
            $updated++;
        } else {
            @unlink($tmpDest);
        }
    }

    $zip->close();
    @unlink($tmpZip);

    bz_cache_clear();
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }

    return [
        'ok'            => $updated > 0,
        'updated_files' => $updated,
        'pre_backup'    => $preBackup,
        'error'         => $updated > 0 ? '' : 'Не удалось обновить ни одного файла ядра (проверьте права записи).',
    ];
}
