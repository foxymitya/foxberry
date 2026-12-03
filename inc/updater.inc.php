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

    // Предпочитаем официальный ZIP-архив из assets, иначе zipball_url; также ищем SHA-256 файл/хеш
    $zipUrl = (string) ($latest['zipball_url'] ?? '');
    $zipAssetName = '';
    $sha256Url = '';
    foreach ((array) ($latest['assets'] ?? []) as $asset) {
        $aRawName = (string) ($asset['name'] ?? '');
        $aName = strtolower($aRawName);
        $aUrl = (string) ($asset['browser_download_url'] ?? '');
        if ($aUrl !== '' && str_ends_with($aName, '.zip') && $zipAssetName === '') {
            $zipUrl = $aUrl;
            $zipAssetName = $aRawName;
        }
        if ($aUrl !== '' && (str_ends_with($aName, '.sha256') || str_contains($aName, 'sha256') || $aName === 'checksums.txt')) {
            $sha256Url = $aUrl;
        }
    }
    $expectedSha256 = '';
    $releaseBody = trim((string) ($latest['body'] ?? ''));
    if (preg_match('/sha-?256\s*[:=]\s*`?([a-f0-9]{64})`?/i', $releaseBody, $sm)) {
        $expectedSha256 = strtolower($sm[1]);
    }

    $result = [
        'ok'             => true,
        'current'        => $current,
        'latest'         => $latestVer,
        'has_update'     => $hasUpdate,
        'is_critical'    => $isCritical,
        'release_name'   => trim((string) ($latest['name'] ?? ('v' . $latestVer))),
        'release_notes'  => $releaseBody,
        'html_url'       => (string) ($latest['html_url'] ?? $base['html_url']),
        'zip_url'        => $zipUrl,
        'zip_asset_name' => $zipAssetName,
        'sha256'         => $expectedSha256,
        'sha256_url'     => $sha256Url,
        'published_at'   => (string) ($latest['published_at'] ?? ''),
        'checked_at'     => time(),
        'error'          => '',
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
    foreach (['inc/', 'lang/', 'assets/', 'themes/default/', 'themes/simple-modern/', 'tools/'] as $allowedPrefix) {
        if (str_starts_with($norm, $allowedPrefix)) {
            return true;
        }
    }

    // Разрешённые корневые файлы ядра
    $allowedRootFiles = [
        'index.php', 'admin.php', 'api.php', '404.php', 'show_news.php', 'show_search.php',
        'rss.php', 'print.php', 'LICENSE', 'README.md', 'README.ru.md', 'CHANGELOG.md',
        'themes/README.md', 'plugins/README.md',
    ];
    return in_array($norm, $allowedRootFiles, true);
}

function bz_updater_parse_sha256(string $text, string $assetName = ''): string
{
    $lines = preg_split('/\r?\n/', trim($text)) ?: [];
    $fallback = '';
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        if (preg_match('/^([a-f0-9]{64})(?:\s+\*?(.+))?$/i', $line, $m)) {
            $hash = strtolower($m[1]);
            $file = trim((string) ($m[2] ?? ''));
            if ($assetName !== '' && $file !== '' && basename($file) === basename($assetName)) {
                return $hash;
            }
            if ($fallback === '') {
                $fallback = $hash;
            }
        }
    }
    return $fallback;
}

function bz_updater_rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = scandir($dir) ?: [];
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $p = $dir . '/' . $item;
        if (is_dir($p)) {
            bz_updater_rrmdir($p);
        } else {
            @unlink($p);
        }
    }
    @rmdir($dir);
}

/**
 * Выполняет безопасное обновление ядра из ZIP-архива GitHub релиза
 * с проверкой SHA-256 (при наличии), staging-распаковкой и откатом при сбое.
 *
 * @return array{ok: bool, updated_files: int, pre_backup: string, error: string}
 */
function bz_updater_apply(
    string $zipUrl,
    string $targetVersion,
    string $expectedSha256 = '',
    string $sha256Url = '',
    string $zipAssetName = ''
): array {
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
    $runId = getmypid() . '-' . mt_rand(1000, 9999);
    $tmpZip = rtrim(cache_directory, '/\\') . '/update-' . $runId . '.zip';
    $zipBinary = bz_updater_http_get($zipUrl, 25);
    if ($zipBinary === null || strlen($zipBinary) < 1000) {
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => $preBackup, 'error' => 'Не удалось скачать ZIP-архив с GitHub.'];
    }

    // 2.1. Проверка SHA-256 (если задан хеш в релизе или приложен .sha256 файл)
    $expectedHash = strtolower(trim($expectedSha256));
    if ($expectedHash === '' && $sha256Url !== '' && bz_updater_is_allowed_host($sha256Url)) {
        $sumRaw = bz_updater_http_get($sha256Url, 10);
        if (is_string($sumRaw)) {
            $expectedHash = bz_updater_parse_sha256($sumRaw, $zipAssetName);
        }
    }
    if ($expectedHash !== '' && preg_match('/^[a-f0-9]{64}$/', $expectedHash)) {
        $actualHash = hash('sha256', $zipBinary);
        if (!hash_equals($expectedHash, $actualHash)) {
            return ['ok' => false, 'updated_files' => 0, 'pre_backup' => $preBackup, 'error' => 'Контрольная сумма SHA-256 архива обновления не совпала! Установка прервана.'];
        }
    }

    if (@file_put_contents($tmpZip, $zipBinary, LOCK_EX) === false) {
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => $preBackup, 'error' => 'Не удалось сохранить временный ZIP в cache/.'];
    }

    // 3. Распаковываем все разрешённые файлы ядра сначала в staging-директорию
    $zip = new ZipArchive();
    if ($zip->open($tmpZip) !== true) {
        @unlink($tmpZip);
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => $preBackup, 'error' => 'Повреждённый ZIP-архив обновления.'];
    }

    $maxFiles = 2000;
    $maxTotalBytes = 64 * 1024 * 1024; // 64 МБ
    if ($zip->numFiles > $maxFiles) {
        $zip->close();
        @unlink($tmpZip);
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => $preBackup, 'error' => 'Архив обновления содержит слишком много файлов.'];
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

    $stageDir = rtrim(cache_directory, '/\\') . '/update-stage-' . $runId;
    $rollbackDir = rtrim(cache_directory, '/\\') . '/update-rollback-' . $runId;
    if (!@mkdir($stageDir, BZ_CHMOD_DIR, true) || !@mkdir($rollbackDir, BZ_CHMOD_DIR, true)) {
        $zip->close();
        @unlink($tmpZip);
        bz_updater_rrmdir($stageDir);
        bz_updater_rrmdir($rollbackDir);
        return ['ok' => false, 'updated_files' => 0, 'pre_backup' => $preBackup, 'error' => 'Не удалось создать staging-директорию в cache/.'];
    }

    $stagedFiles = [];
    $totalBytes = 0;
    $stageError = '';

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $rawName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
        if (str_ends_with($rawName, '/')) {
            continue;
        }
        $rel = ($commonPrefix !== '' && str_starts_with($rawName, $commonPrefix))
            ? substr($rawName, strlen($commonPrefix))
            : $rawName;

        if (!bz_updater_is_allowed_core_path($rel)) {
            continue;
        }

        $content = $zip->getFromIndex($i);
        if (!is_string($content)) {
            $stageError = 'Не удалось прочитать файл из ZIP: ' . $rel;
            break;
        }
        $totalBytes += strlen($content);
        if ($totalBytes > $maxTotalBytes) {
            $stageError = 'Превышен лимит размера распаковки архива обновления.';
            break;
        }

        $stagePath = $stageDir . '/' . $rel;
        $stageParent = dirname($stagePath);
        if (!is_dir($stageParent) && !@mkdir($stageParent, BZ_CHMOD_DIR, true)) {
            $stageError = 'Не удалось создать директорию staging: ' . $rel;
            break;
        }
        if (@file_put_contents($stagePath, $content, LOCK_EX) === false) {
            $stageError = 'Не удалось записать файл в staging: ' . $rel;
            break;
        }
        $stagedFiles[] = $rel;
    }

    $zip->close();
    @unlink($tmpZip);

    if ($stageError !== '' || empty($stagedFiles)) {
        bz_updater_rrmdir($stageDir);
        bz_updater_rrmdir($rollbackDir);
        return [
            'ok'            => false,
            'updated_files' => 0,
            'pre_backup'    => $preBackup,
            'error'         => $stageError !== '' ? $stageError : 'В архиве не найдено разрешённых файлов ядра.',
        ];
    }

    // 4. Применяем файлы из staging в root_directory с резервированием для отката
    $applied = []; // list of ['rel' => string, 'had_prev' => bool]
    $applyError = '';

    foreach ($stagedFiles as $rel) {
        $stagePath = $stageDir . '/' . $rel;
        $destPath = root_directory . '/' . $rel;
        $destDir = dirname($destPath);
        if (!is_dir($destDir) && !@mkdir($destDir, BZ_CHMOD_DIR, true)) {
            $applyError = 'Не удалось создать директорию ' . dirname($rel);
            break;
        }

        $hadPrev = is_file($destPath);
        if ($hadPrev) {
            $rbPath = $rollbackDir . '/' . $rel;
            $rbDir = dirname($rbPath);
            if (!is_dir($rbDir)) {
                @mkdir($rbDir, BZ_CHMOD_DIR, true);
            }
            if (!@copy($destPath, $rbPath)) {
                $applyError = 'Не удалось сохранить резервную копию файла ' . $rel;
                break;
            }
        }

        if (!@rename($stagePath, $destPath)) {
            $applyError = 'Не удалось обновить файл ' . $rel;
            break;
        }
        $applied[] = ['rel' => $rel, 'had_prev' => $hadPrev];
    }

    // 5. Если произошла ошибка на полпути — откатываем все затронутые файлы
    if ($applyError !== '') {
        foreach (array_reverse($applied) as $item) {
            $destPath = root_directory . '/' . $item['rel'];
            if ($item['had_prev']) {
                $rbPath = $rollbackDir . '/' . $item['rel'];
                if (is_file($rbPath)) {
                    @copy($rbPath, $destPath);
                }
            } else {
                @unlink($destPath);
            }
        }
        bz_updater_rrmdir($stageDir);
        bz_updater_rrmdir($rollbackDir);
        return [
            'ok'            => false,
            'updated_files' => 0,
            'pre_backup'    => $preBackup,
            'error'         => $applyError . '. Выполнен автоматический откат файлов ядра.',
        ];
    }

    bz_updater_rrmdir($stageDir);
    bz_updater_rrmdir($rollbackDir);

    bz_cache_clear();
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }

    return [
        'ok'            => true,
        'updated_files' => count($applied),
        'pre_backup'    => $preBackup,
        'error'         => '',
    ];
}
