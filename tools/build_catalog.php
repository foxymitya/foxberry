<?php
/**
 * Foxberry CLI: генератор и валидатор catalog.json для веток themes и plugins.
 *
 * Использование:
 *   php tools/build_catalog.php themes  /path/to/themes-dir
 *   php tools/build_catalog.php plugins /path/to/plugins-dir
 *   php tools/build_catalog.php themes  /path/to/themes-dir --check
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require_once __DIR__ . '/../inc/defined.inc.php';
require_once __DIR__ . '/../inc/catalog.inc.php';

$kind = (string) ($argv[1] ?? '');
$targetDir = rtrim((string) ($argv[2] ?? ''), '/\\');
$checkOnly = in_array('--check', $argv, true);

if (!in_array($kind, ['themes', 'plugins'], true) || $targetDir === '' || !is_dir($targetDir)) {
    fwrite(STDERR, "Usage: php tools/build_catalog.php <themes|plugins> <dir> [--check]\n");
    exit(1);
}

$manifestName = $kind === 'themes' ? 'theme.json' : 'plugin.json';
$items = [];

foreach (scandir($targetDir) ?: [] as $entry) {
    if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) {
        continue;
    }
    $pkgDir = $targetDir . '/' . $entry;
    if (!is_dir($pkgDir)) {
        continue;
    }
    $manifestFile = $pkgDir . '/' . $manifestName;
    if (!is_file($manifestFile)) {
        continue;
    }
    $meta = json_decode((string) file_get_contents($manifestFile), true);
    if (!is_array($meta)) {
        fwrite(STDERR, "Invalid JSON in {$manifestFile}\n");
        exit(1);
    }

    $locales = [];
    $langDir = $pkgDir . '/lang';
    if (is_dir($langDir)) {
        foreach (scandir($langDir) ?: [] as $lf) {
            if (preg_match('/^([a-z]{2}(?:_[A-Z]{2})?)\.json$/', $lf, $m)) {
                $locales[] = $m[1];
            }
        }
        sort($locales);
    }

    $item = [
        'slug'        => $entry,
        'name'        => (string) ($meta['name'] ?? ucfirst($entry)),
        'version'     => (string) ($meta['version'] ?? '1.0.0'),
        'author'      => (string) ($meta['author'] ?? 'foxymitya'),
        'description' => (string) ($meta['description'] ?? ''),
        'license'     => (string) ($meta['license'] ?? 'GPL-2.0-or-later'),
        'tree_sha256' => bz_catalog_compute_tree_sha256($pkgDir),
    ];
    if (is_array($meta['name_i18n'] ?? null)) {
        $item['name_i18n'] = $meta['name_i18n'];
    }
    if (is_array($meta['description_i18n'] ?? null)) {
        $item['description_i18n'] = $meta['description_i18n'];
    }
    if (!empty($locales)) {
        $item['locales'] = $locales;
    }
    if (!empty($meta['min_foxberry'])) {
        $item['min_foxberry'] = (string) $meta['min_foxberry'];
    }
    $items[] = $item;
}

usort($items, static fn(array $a, array $b): int => strcmp($a['slug'], $b['slug']));

$catalogPath = $targetDir . '/catalog.json';

if ($checkOnly) {
    if (!is_file($catalogPath)) {
        fwrite(STDERR, "Missing {$catalogPath}\n");
        exit(1);
    }
    $existing = json_decode((string) file_get_contents($catalogPath), true);
    if (!is_array($existing) || !is_array($existing['items'] ?? null)) {
        fwrite(STDERR, "Invalid {$catalogPath}\n");
        exit(1);
    }
    $existingBySlug = [];
    foreach ($existing['items'] as $e) {
        if (is_array($e) && !empty($e['slug'])) {
            $existingBySlug[(string) $e['slug']] = $e;
        }
    }
    $errors = 0;
    foreach ($items as $it) {
        $slug = $it['slug'];
        if (!isset($existingBySlug[$slug])) {
            fwrite(STDERR, "Catalog missing entry: {$slug}\n");
            $errors++;
            continue;
        }
        $gotSha = (string) ($existingBySlug[$slug]['tree_sha256'] ?? '');
        if (!hash_equals($it['tree_sha256'], $gotSha)) {
            fwrite(STDERR, "Checksum mismatch for {$slug}: catalog={$gotSha} actual={$it['tree_sha256']}\n");
            $errors++;
        }
    }
    if ($errors > 0) {
        exit(1);
    }
    echo "OK catalog ({$kind}): " . count($items) . " items verified.\n";
    exit(0);
}

$payload = [
    'schema' => 1,
    'kind'   => $kind,
    'items'  => $items,
];

file_put_contents(
    $catalogPath,
    json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
);
echo "Generated {$catalogPath} with " . count($items) . " items.\n";
