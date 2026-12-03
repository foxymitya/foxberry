<?php
/**
 * Foxberry — лёгкая система плагинов и хуков (filters / actions) без внешних зависимостей.
 *
 * Каждый плагин живёт в самодостаточной папке plugins/<slug>/:
 *   plugin.json — метаданные (name, slug, version, author, description, license)
 *   plugin.php  — точка входа, регистрирующая хуки через bz_add_filter / bz_add_action
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

$GLOBALS['bz_hooks'] = [
    'filters' => [],
    'actions' => [],
];
$GLOBALS['bz_admin_pages'] = [];

/**
 * Регистрирует собственную страницу плагина в левом меню админки (admin.php?mod=plugin_page&page=<slug>).
 */
function bz_register_admin_page(
    string $slug,
    string $title,
    callable $renderer,
    string $capability = 'manage_settings',
    string $iconSvg = ''
): void {
    $safe = bz_sanitize_plugin_slug($slug);
    if ($safe === '') {
        return;
    }
    $GLOBALS['bz_admin_pages'][$safe] = [
        'slug'       => $safe,
        'title'      => $title,
        'renderer'   => $renderer,
        'capability' => $capability,
        'icon_svg'   => $iconSvg,
    ];
}

/**
 * @return array<string, array{slug: string, title: string, renderer: callable, capability: string, icon_svg: string}>
 */
function bz_get_admin_pages(): array
{
    return $GLOBALS['bz_admin_pages'] ?? [];
}

function bz_add_filter(string $hook, callable $callback, int $priority = 10): void
{
    $GLOBALS['bz_hooks']['filters'][$hook][$priority][] = $callback;
}

function bz_apply_filters(string $hook, mixed $value, mixed ...$args): mixed
{
    $bucket = $GLOBALS['bz_hooks']['filters'][$hook] ?? [];
    if (empty($bucket)) {
        return $value;
    }
    ksort($bucket);
    foreach ($bucket as $callbacks) {
        foreach ($callbacks as $cb) {
            $value = $cb($value, ...$args);
        }
    }
    return $value;
}

function bz_add_action(string $hook, callable $callback, int $priority = 10): void
{
    $GLOBALS['bz_hooks']['actions'][$hook][$priority][] = $callback;
}

function bz_do_action(string $hook, mixed ...$args): void
{
    $bucket = $GLOBALS['bz_hooks']['actions'][$hook] ?? [];
    if (empty($bucket)) {
        return;
    }
    ksort($bucket);
    foreach ($bucket as $callbacks) {
        foreach ($callbacks as $cb) {
            $cb(...$args);
        }
    }
}

function bz_has_action(string $hook): bool
{
    return !empty($GLOBALS['bz_hooks']['actions'][$hook]);
}

function bz_is_plugin_active(string $slug): bool
{
    $safe = bz_sanitize_plugin_slug($slug);
    $active = array_map('strval', (array) bz_config('active_plugins', []));
    return $safe !== '' && in_array($safe, $active, true);
}

function bz_sanitize_plugin_slug(string $slug): string
{
    return (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', $slug);
}

function bz_plugin_url(string $slug, string $asset = ''): string
{
    $safe = bz_sanitize_plugin_slug($slug);
    $base = bz_base_url();
    $prefix = ($base !== '' ? $base . '/' : '') . 'plugins/' . rawurlencode($safe);
    return $asset !== '' ? $prefix . '/' . ltrim($asset, '/') : $prefix;
}

/**
 * Сканирует plugins/<slug>/plugin.json и возвращает список всех установленных плагинов.
 *
 * @return array<string, array<string, mixed>>
 */
function bz_discover_plugins(): array
{
    $plugins = [];
    if (!defined('plugins_directory') || !is_dir(plugins_directory)) {
        return $plugins;
    }

    foreach (scandir(plugins_directory) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $safe = bz_sanitize_plugin_slug($entry);
        if ($safe !== $entry) {
            continue;
        }
        $dir = plugins_directory . '/' . $safe;
        $jsonPath = $dir . '/plugin.json';
        $entryPath = $dir . '/plugin.php';
        if (!is_dir($dir) || !is_file($jsonPath) || !is_file($entryPath)) {
            continue;
        }

        $meta = [
            'slug'        => $safe,
            'name'        => ucfirst($safe),
            'version'     => '1.0.0',
            'author'      => 'Unknown',
            'description' => '',
            'license'     => 'GPL-2.0-or-later',
            'path'        => $dir,
            'entry'       => $entryPath,
        ];
        $parsed = json_decode((string) @file_get_contents($jsonPath), true);
        if (is_array($parsed)) {
            $meta = array_merge($meta, $parsed);
            $meta['slug'] = $safe;
            $meta['path'] = $dir;
            $meta['entry'] = $entryPath;
            if (function_exists('bz_locale')) {
                $loc = bz_locale();
                if (is_array($parsed['name_i18n'] ?? null)) {
                    $meta['name'] = (string) ($parsed['name_i18n'][$loc] ?? $parsed['name_i18n']['en'] ?? $meta['name']);
                }
                if (is_array($parsed['description_i18n'] ?? null)) {
                    $meta['description'] = (string) ($parsed['description_i18n'][$loc] ?? $parsed['description_i18n']['en'] ?? $meta['description']);
                }
            }
        }
        $plugins[$safe] = $meta;
    }

    ksort($plugins);
    return $plugins;
}

/**
 * Подключает активные плагины, перечисленные в config['active_plugins'].
 */
function bz_load_active_plugins(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $active = (array) bz_config('active_plugins', []);
    if (empty($active)) {
        return;
    }

    $discovered = bz_discover_plugins();
    foreach ($active as $slug) {
        $safe = bz_sanitize_plugin_slug((string) $slug);
        if ($safe !== '' && isset($discovered[$safe]) && is_file($discovered[$safe]['entry'])) {
            if (function_exists('bz_load_textdomain') && is_dir($discovered[$safe]['path'] . '/lang')) {
                bz_load_textdomain('plugin:' . $safe, $discovered[$safe]['path'] . '/lang');
            }
            require_once $discovered[$safe]['entry'];
        }
    }
}
