#!/usr/bin/env php
<?php
/**
 * Foxberry i18n CLI Validator & Scaffold Tool.
 *
 * Usage:
 *   php tools/i18n_check.php                      # Validate core lang/*.json against en.json
 *   php tools/i18n_check.php --dir=path/to/lang   # Validate a theme or plugin lang directory
 *   php tools/i18n_check.php --base=ru            # Use ru.json as reference
 *   php tools/i18n_check.php --scaffold=de        # Create lang/de.json template from base
 *
 * Copyright (C) 2026 foxymitya (Foxberry)
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$opts = getopt('', ['dir::', 'base::', 'scaffold::']);
$rootDir = dirname(__DIR__);
$langDir = isset($opts['dir']) && is_string($opts['dir']) && $opts['dir'] !== ''
    ? rtrim($opts['dir'], '/\\')
    : ($rootDir . '/lang');
$baseCode = isset($opts['base']) && is_string($opts['base']) && $opts['base'] !== ''
    ? preg_replace('/[^a-z0-9_\-]/i', '', $opts['base'])
    : 'en';

if (!is_dir($langDir)) {
    fwrite(STDERR, "ERROR: Directory not found: {$langDir}\n");
    exit(1);
}

$baseFile = $langDir . '/' . $baseCode . '.json';
if (!is_file($baseFile)) {
    fwrite(STDERR, "ERROR: Base locale file not found: {$baseFile}\n");
    exit(1);
}

$baseData = json_decode((string) file_get_contents($baseFile), true);
if (!is_array($baseData)) {
    fwrite(STDERR, "ERROR: Invalid JSON in base file: {$baseFile}\n");
    exit(1);
}

// Scaffold mode: generate a new locale file template
if (isset($opts['scaffold']) && is_string($opts['scaffold']) && $opts['scaffold'] !== '') {
    $newCode = strtolower((string) preg_replace('/[^a-zA-Z0-9_\-]/', '', $opts['scaffold']));
    if ($newCode === '') {
        fwrite(STDERR, "ERROR: Invalid locale code.\n");
        exit(1);
    }
    $targetFile = $langDir . '/' . $newCode . '.json';
    if (is_file($targetFile)) {
        fwrite(STDERR, "ERROR: File already exists: {$targetFile}\n");
        exit(1);
    }
    $out = $baseData;
    if (isset($out['_meta']) && is_array($out['_meta'])) {
        $out['_meta']['code'] = $newCode;
        $out['_meta']['name'] = strtoupper($newCode);
        $out['_meta']['native_name'] = strtoupper($newCode);
        $out['_meta']['html_lang'] = $newCode;
    }
    $json = json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    file_put_contents($targetFile, $json);
    echo "Created locale template: {$targetFile}\n";
    exit(0);
}

$baseStrings = $baseData;
unset($baseStrings['_meta']);

/**
 * @return string[]
 */
function extractPlaceholders(string $text): array
{
    if (!preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $text, $m)) {
        return [];
    }
    $list = array_values(array_unique($m[1]));
    sort($list);
    return $list;
}

$files = glob($langDir . '/*.json') ?: [];
sort($files);
$errors = 0;

foreach ($files as $file) {
    $code = basename($file, '.json');
    $raw = (string) file_get_contents($file);
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        fwrite(STDERR, "[FAIL] {$code}.json: invalid JSON\n");
        $errors++;
        continue;
    }

    $strings = $data;
    unset($strings['_meta']);

    $missing = array_diff(array_keys($baseStrings), array_keys($strings));
    $extra = array_diff(array_keys($strings), array_keys($baseStrings));
    $empty = [];
    $placeholderMismatches = [];

    foreach ($baseStrings as $k => $baseVal) {
        if (!array_key_exists($k, $strings)) {
            continue;
        }
        $val = (string) $strings[$k];
        if (trim($val) === '') {
            $empty[] = $k;
            continue;
        }
        $basePh = extractPlaceholders((string) $baseVal);
        $curPh = extractPlaceholders($val);
        if ($basePh !== $curPh) {
            $placeholderMismatches[] = "{$k} (expected {" . implode('},{', $basePh) . "}, got {" . implode('},{', $curPh) . "})";
        }
    }

    if (!empty($missing) || !empty($extra) || !empty($empty) || !empty($placeholderMismatches)) {
        fwrite(STDERR, "[FAIL] {$code}.json:\n");
        if (!empty($missing)) {
            fwrite(STDERR, "  Missing (" . count($missing) . "): " . implode(', ', array_slice($missing, 0, 15)) . "\n");
        }
        if (!empty($extra)) {
            fwrite(STDERR, "  Extra (" . count($extra) . "): " . implode(', ', array_slice($extra, 0, 15)) . "\n");
        }
        if (!empty($empty)) {
            fwrite(STDERR, "  Empty (" . count($empty) . "): " . implode(', ', array_slice($empty, 0, 15)) . "\n");
        }
        if (!empty($placeholderMismatches)) {
            fwrite(STDERR, "  Placeholder mismatch: " . implode('; ', array_slice($placeholderMismatches, 0, 10)) . "\n");
        }
        $errors++;
    } else {
        echo "[OK] {$code}.json (" . count($strings) . " keys)\n";
    }
}

if ($errors > 0) {
    fwrite(STDERR, "i18n validation failed with {$errors} error(s).\n");
    exit(1);
}

echo "All locale files in {$langDir} PASSED.\n";
exit(0);
