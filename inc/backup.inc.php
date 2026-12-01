<?php
/**
 * Foxberry — подсистема резервного копирования и восстановления flat-file БД (backup/).
 *
 * Создаёт ZIP-архивы (через ZipArchive) либо единый JSON-бандл (фолбэк, если ZipArchive недоступен).
 * Включает защиту от path traversal, автобэкап pre-restore перед откатом и авторотацию.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_backup_format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' Б';
    }
    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1, '.', ' ') . ' КБ';
    }
    return number_format($bytes / 1048576, 2, '.', ' ') . ' МБ';
}

function bz_backup_safe_filename(string $filename): ?string
{
    $base = basename($filename);
    if ($base !== $filename || str_contains($base, '..')) {
        return null;
    }
    if (!preg_match('/^foxberry-backup-[0-9]{4}-[0-9]{2}-[0-9]{2}-[0-9]{6}(?:-[a-z0-9_\-]+)?\.(?:zip|json)$/i', $base)) {
        return null;
    }
    return $base;
}

function bz_backup_path(string $filename): ?string
{
    $safe = bz_backup_safe_filename($filename);
    if ($safe === null) {
        return null;
    }
    return rtrim(backup_directory, '/\\') . '/' . $safe;
}

/**
 * Создаёт резервную копию всех таблиц data/db/base/*.json + manifest.json.
 *
 * @return array{ok: bool, filename: string, format: string, tables: int, bytes: int, error: string}
 */
function bz_backup_create(string $label = 'manual'): array
{
    if (!is_dir(backup_directory)) {
        @mkdir(backup_directory, BZ_CHMOD_DIR, true);
    }

    $dbDir = rtrim(data_directory, '/\\') . '/db/base';
    $tableFiles = is_dir($dbDir) ? (glob($dbDir . '/*.json') ?: []) : [];
    sort($tableFiles);

    $safeLabel = preg_replace('/[^a-z0-9_\-]/i', '', strtolower(trim($label)));
    $suffix = $safeLabel !== '' ? '-' . $safeLabel : '';
    $stamp = date('Y-m-d-His');

    $tableNames = array_map(fn(string $p): string => basename($p, '.json'), $tableFiles);
    $manifest = [
        'engine'           => FOXBERRY_NAME,
        'foxberry_version' => FOXBERRY_VERSION,
        'created_at'       => date('c'),
        'created_ts'       => time(),
        'label'            => $safeLabel !== '' ? $safeLabel : 'manual',
        'tables'           => $tableNames,
    ];

    // 1. Предпочтительно ZIP через ZipArchive
    if (class_exists('ZipArchive')) {
        $filename = 'foxberry-backup-' . $stamp . $suffix . '.zip';
        $fullPath = rtrim(backup_directory, '/\\') . '/' . $filename;
        $zip = new ZipArchive();
        if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $zip->addFromString(
                'manifest.json',
                (string) json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
            );
            foreach ($tableFiles as $tf) {
                $base = basename($tf);
                $zip->addFile($tf, 'tables/' . $base);
            }
            $zip->close();
            bz_backup_rotate($filename);
            return [
                'ok'       => true,
                'filename' => $filename,
                'format'   => 'zip',
                'tables'   => count($tableFiles),
                'bytes'    => (int) (@filesize($fullPath) ?: 0),
                'error'    => '',
            ];
        }
    }

    // 2. Фолбэк: единый JSON-бандл (если ZipArchive отсутствует на хостинге)
    $filename = 'foxberry-backup-' . $stamp . $suffix . '.json';
    $fullPath = rtrim(backup_directory, '/\\') . '/' . $filename;
    $tablesPayload = [];
    foreach ($tableFiles as $tf) {
        $name = basename($tf, '.json');
        $raw = @file_get_contents($tf);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            $tablesPayload[$name] = $decoded;
        }
    }

    $bundle = [
        'manifest' => $manifest,
        'tables'   => $tablesPayload,
    ];
    $json = json_encode($bundle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) {
        return ['ok' => false, 'filename' => '', 'format' => 'json', 'tables' => 0, 'bytes' => 0, 'error' => 'Ошибка сериализации JSON.'];
    }

    $tmp = $fullPath . '.tmp.' . getmypid();
    if (@file_put_contents($tmp, $json, LOCK_EX) === false || !@rename($tmp, $fullPath)) {
        @unlink($tmp);
        return ['ok' => false, 'filename' => '', 'format' => 'json', 'tables' => 0, 'bytes' => 0, 'error' => 'Не удалось записать файл бэкапа в backup/.'];
    }

    bz_backup_rotate($filename);
    return [
        'ok'       => true,
        'filename' => $filename,
        'format'   => 'json',
        'tables'   => count($tablesPayload),
        'bytes'    => (int) (@filesize($fullPath) ?: 0),
        'error'    => '',
    ];
}

/**
 * Возвращает список бэкапов в backup/, отсортированный от новых к старым.
 *
 * @return array<int, array{filename: string, size: int, mtime: int, type: string}>
 */
function bz_backup_list(): array
{
    if (!is_dir(backup_directory)) {
        return [];
    }

    $items = [];
    foreach (scandir(backup_directory) ?: [] as $entry) {
        $safe = bz_backup_safe_filename($entry);
        if ($safe === null) {
            continue;
        }
        $path = rtrim(backup_directory, '/\\') . '/' . $safe;
        if (!is_file($path)) {
            continue;
        }
        $ext = strtolower(pathinfo($safe, PATHINFO_EXTENSION));
        $items[] = [
            'filename' => $safe,
            'size'     => (int) (@filesize($path) ?: 0),
            'mtime'    => (int) (@filemtime($path) ?: 0),
            'type'     => $ext,
        ];
    }

    usort($items, fn(array $a, array $b): int => ($b['mtime'] <=> $a['mtime']) ?: strcmp($b['filename'], $a['filename']));
    return $items;
}

/**
 * Авторотация: удаляет самые старые бэкапы сверх config['backup_keep_last'].
 */
function bz_backup_rotate(?string $protectFilename = null): void
{
    $keep = (int) bz_config('backup_keep_last', 15);
    if ($keep <= 0) {
        return;
    }

    $list = bz_backup_list();
    if (count($list) <= $keep) {
        return;
    }

    $toRemove = array_slice($list, $keep);
    foreach ($toRemove as $item) {
        if ($protectFilename !== null && $item['filename'] === $protectFilename) {
            continue;
        }
        bz_backup_delete($item['filename']);
    }
}

function bz_backup_delete(string $filename): bool
{
    $path = bz_backup_path($filename);
    if ($path === null || !is_file($path)) {
        return false;
    }
    return @unlink($path);
}

function bz_backup_is_valid_table(mixed $decoded): bool
{
    return is_array($decoded)
        && isset($decoded['schema']) && is_array($decoded['schema'])
        && isset($decoded['rows']) && is_array($decoded['rows']);
}

/**
 * Безопасное восстановление БД из ZIP или JSON-бандла.
 * Перед откатом автоматически создаёт страховочный бэкап pre-restore.
 *
 * @return array{ok: bool, restored_tables: int, pre_backup: string, error: string}
 */
function bz_backup_restore(string $filename): array
{
    $path = bz_backup_path($filename);
    if ($path === null || !is_file($path)) {
        return ['ok' => false, 'restored_tables' => 0, 'pre_backup' => '', 'error' => 'Файл бэкапа не найден или недопустимое имя.'];
    }

    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $tablesToWrite = [];

    if ($ext === 'zip') {
        if (!class_exists('ZipArchive')) {
            return ['ok' => false, 'restored_tables' => 0, 'pre_backup' => '', 'error' => 'Расширение PHP ZipArchive недоступно на этом сервере.'];
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return ['ok' => false, 'restored_tables' => 0, 'pre_backup' => '', 'error' => 'Не удалось открыть ZIP-архив.'];
        }
        $maxFiles = 200;
        $maxTotalBytes = 128 * 1024 * 1024; // 128 МБ защиты от zip-bomb
        $totalUncompressed = 0;

        if ($zip->numFiles > $maxFiles) {
            $zip->close();
            return ['ok' => false, 'restored_tables' => 0, 'pre_backup' => '', 'error' => 'Слишком много файлов в ZIP-архиве бэкапа.'];
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (str_contains($entryName, '..') || str_starts_with($entryName, '/')) {
                continue;
            }
            // Строгий префикс tables/<table_name>.json
            if (!preg_match('/^tables\/([a-zA-Z0-9_\-]+\.json)$/', $entryName, $m)) {
                continue;
            }
            $base = $m[1];
            if ($base === 'manifest.json') {
                continue;
            }
            $stat = $zip->statIndex($i);
            $entrySize = is_array($stat) ? (int) ($stat['size'] ?? 0) : 0;
            if ($entrySize < 0 || ($totalUncompressed + $entrySize) > $maxTotalBytes) {
                $zip->close();
                return ['ok' => false, 'restored_tables' => 0, 'pre_backup' => '', 'error' => 'Превышен лимит размера распаковки ZIP-бэкапа.'];
            }
            $content = $zip->getFromIndex($i);
            if (!is_string($content)) {
                continue;
            }
            $totalUncompressed += strlen($content);
            if ($totalUncompressed > $maxTotalBytes) {
                $zip->close();
                return ['ok' => false, 'restored_tables' => 0, 'pre_backup' => '', 'error' => 'Превышен лимит размера распаковки ZIP-бэкапа.'];
            }
            $decoded = json_decode($content, true);
            if (bz_backup_is_valid_table($decoded)) {
                $tablesToWrite[$base] = $content;
            }
        }
        $zip->close();
    } elseif ($ext === 'json') {
        $raw = @file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded) || !is_array($decoded['tables'] ?? null)) {
            return ['ok' => false, 'restored_tables' => 0, 'pre_backup' => '', 'error' => 'Некорректный формат JSON-бэкапа.'];
        }
        foreach ($decoded['tables'] as $tName => $tData) {
            if (!preg_match('/^[a-zA-Z0-9_\-]+$/', (string) $tName) || !bz_backup_is_valid_table($tData)) {
                continue;
            }
            $encoded = json_encode($tData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            if ($encoded !== false) {
                $tablesToWrite[$tName . '.json'] = $encoded;
            }
        }
    } else {
        return ['ok' => false, 'restored_tables' => 0, 'pre_backup' => '', 'error' => 'Неподдерживаемый формат файла бэкапа.'];
    }

    if (empty($tablesToWrite)) {
        return ['ok' => false, 'restored_tables' => 0, 'pre_backup' => '', 'error' => 'В архиве не найдено валидных таблиц БД.'];
    }

    // Создаём страховочный бэкап перед откатом
    $pre = bz_backup_create('pre-restore');
    $preName = $pre['ok'] ? $pre['filename'] : '';

    $dbDir = rtrim(data_directory, '/\\') . '/db/base';
    if (!is_dir($dbDir)) {
        @mkdir($dbDir, BZ_CHMOD_DIR, true);
    }

    $restored = 0;
    foreach ($tablesToWrite as $baseName => $jsonContent) {
        $dest = $dbDir . '/' . $baseName;
        $tmp = $dest . '.tmp.' . getmypid() . '.' . mt_rand(1000, 9999);
        if (@file_put_contents($tmp, $jsonContent, LOCK_EX) !== false && @rename($tmp, $dest)) {
            $restored++;
        } else {
            @unlink($tmp);
        }
    }

    global $sql;
    if (isset($sql) && method_exists($sql, 'clearMemoryCache')) {
        $sql->clearMemoryCache();
    }
    bz_cache_clear();

    return [
        'ok'              => $restored > 0,
        'restored_tables' => $restored,
        'pre_backup'      => $preName,
        'error'           => $restored > 0 ? '' : 'Не удалось записать таблицы БД.',
    ];
}
