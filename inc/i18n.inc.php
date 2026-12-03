<?php
/**
 * Foxberry — система локализаций (i18n) без внешних зависимостей.
 *
 * Словари хранятся в UTF-8 JSON-файлах:
 *   - Ядро:    lang/<locale>.json
 *   - Темы:    themes/<slug>/lang/<locale>.json   (домен "theme:<slug>")
 *   - Плагины: plugins/<slug>/lang/<locale>.json  (домен "plugin:<slug>")
 *
 * Copyright (C) 2026 foxymitya (Foxberry)
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

$GLOBALS['bz_i18n'] = [
    'locale'         => null,
    'locales_cache'  => null,
    'domains'        => [],
    'domain_dirs'    => [],
];

function bz_sanitize_locale(string $code): string
{
    $clean = strtolower((string) preg_replace('/[^a-zA-Z0-9_\-]/', '', $code));
    return substr($clean, 0, 16);
}

/**
 * Сканирует lang/*.json и возвращает список установленных локалей ядра.
 *
 * @return array<string, array{code: string, name: string, native_name: string, html_lang: string, dir: string, date_format: string}>
 */
function bz_available_locales(): array
{
    if (is_array($GLOBALS['bz_i18n']['locales_cache'])) {
        return $GLOBALS['bz_i18n']['locales_cache'];
    }

    $locales = [];
    $dir = defined('lang_directory') ? lang_directory : (root_directory . '/lang');
    if (is_dir($dir)) {
        foreach (scandir($dir) ?: [] as $entry) {
            if (!str_ends_with($entry, '.json')) {
                continue;
            }
            $code = bz_sanitize_locale(substr($entry, 0, -5));
            if ($code === '') {
                continue;
            }
            $raw = @file_get_contents($dir . '/' . $entry);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            $meta = is_array($decoded['_meta'] ?? null) ? $decoded['_meta'] : [];
            $locales[$code] = [
                'code'        => $code,
                'name'        => (string) ($meta['name'] ?? strtoupper($code)),
                'native_name' => (string) ($meta['native_name'] ?? ($meta['name'] ?? strtoupper($code))),
                'html_lang'   => (string) ($meta['html_lang'] ?? $code),
                'dir'         => ((string) ($meta['dir'] ?? 'ltr')) === 'rtl' ? 'rtl' : 'ltr',
                'date_format' => (string) ($meta['date_format'] ?? 'd.m.Y H:i'),
            ];
        }
    }

    if (empty($locales)) {
        $locales['ru'] = [
            'code'        => 'ru',
            'name'        => 'Russian',
            'native_name' => 'Русский',
            'html_lang'   => 'ru',
            'dir'         => 'ltr',
            'date_format' => 'd.m.Y H:i',
        ];
    }

    ksort($locales);
    $GLOBALS['bz_i18n']['locales_cache'] = $locales;
    return $locales;
}

function bz_set_locale(string $locale): void
{
    $safe = bz_sanitize_locale($locale);
    if ($safe !== '') {
        $GLOBALS['bz_i18n']['locale'] = $safe;
    }
}

function bz_locale(): string
{
    if (is_string($GLOBALS['bz_i18n']['locale']) && $GLOBALS['bz_i18n']['locale'] !== '') {
        return $GLOBALS['bz_i18n']['locale'];
    }
    $cfg = bz_sanitize_locale((string) bz_config('language', 'ru'));
    return $cfg !== '' ? $cfg : 'ru';
}

/**
 * @return array{code: string, name: string, native_name: string, html_lang: string, dir: string, date_format: string}
 */
function bz_locale_meta(?string $locale = null): array
{
    $code = $locale !== null ? bz_sanitize_locale($locale) : bz_locale();
    $all = bz_available_locales();
    if (isset($all[$code])) {
        return $all[$code];
    }
    if (isset($all['en'])) {
        return $all['en'];
    }
    return reset($all);
}

/**
 * Определяет лучший доступный язык по заголовку Accept-Language браузера.
 */
function bz_detect_browser_locale(string $fallback = 'ru'): string
{
    $available = bz_available_locales();
    $header = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    if ($header !== '') {
        $candidates = [];
        foreach (explode(',', $header) as $idx => $part) {
            $segs = explode(';', trim($part));
            $tag = strtolower(trim((string) ($segs[0] ?? '')));
            if ($tag === '' || $tag === '*') {
                continue;
            }
            $q = 1.0;
            for ($i = 1, $n = count($segs); $i < $n; $i++) {
                $param = trim($segs[$i]);
                if (stripos($param, 'q=') === 0) {
                    $q = (float) substr($param, 2);
                }
            }
            if ($q <= 0.0) {
                continue;
            }
            $candidates[] = ['tag' => $tag, 'q' => $q, 'idx' => $idx];
        }
        usort($candidates, static fn(array $a, array $b): int => ($b['q'] <=> $a['q']) ?: ($a['idx'] <=> $b['idx']));
        foreach ($candidates as $c) {
            $tag = $c['tag'];
            if (isset($available[$tag])) {
                return $tag;
            }
            $primary = explode('-', $tag)[0];
            if (isset($available[$primary])) {
                return $primary;
            }
        }
    }
    return isset($available[$fallback]) ? $fallback : (string) array_key_first($available);
}

/**
 * @return array<string, string>
 */
function bz_i18n_load_json_dict(string $path): array
{
    if (!is_file($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return [];
    }
    unset($data['_meta']);
    $out = [];
    foreach ($data as $k => $v) {
        if (is_string($k) && (is_string($v) || is_int($v) || is_float($v))) {
            $out[$k] = (string) $v;
        }
    }
    return $out;
}

/**
 * Регистрирует директорию словарей для домена (тема или плагин).
 */
function bz_load_textdomain(string $domain, string $dir): void
{
    if ($domain === '' || $dir === '' || !is_dir($dir)) {
        return;
    }
    $GLOBALS['bz_i18n']['domain_dirs'][$domain] = rtrim($dir, '/\\');
}

/**
 * @return array<string, string>
 */
function bz_i18n_get_dict(string $domain, string $locale): array
{
    $locale = bz_sanitize_locale($locale);
    if ($locale === '') {
        return [];
    }
    if (isset($GLOBALS['bz_i18n']['domains'][$domain][$locale])) {
        return $GLOBALS['bz_i18n']['domains'][$domain][$locale];
    }

    if ($domain === 'core') {
        $dir = defined('lang_directory') ? lang_directory : (root_directory . '/lang');
    } else {
        $dir = (string) ($GLOBALS['bz_i18n']['domain_dirs'][$domain] ?? '');
    }

    $dict = ($dir !== '' && $locale !== '')
        ? bz_i18n_load_json_dict($dir . '/' . $locale . '.json')
        : [];

    $GLOBALS['bz_i18n']['domains'][$domain][$locale] = $dict;
    return $dict;
}

/**
 * Возвращает список локалей в порядке поиска (текущая -> базовый код -> en -> ru).
 *
 * @return string[]
 */
function bz_i18n_fallback_chain(string $locale): array
{
    $chain = [$locale];
    if (str_contains($locale, '-')) {
        $chain[] = explode('-', $locale)[0];
    }
    if (!in_array('en', $chain, true)) {
        $chain[] = 'en';
    }
    if (!in_array('ru', $chain, true)) {
        $chain[] = 'ru';
    }
    return $chain;
}

/**
 * Возвращает переведённую строку с подстановкой плейсхолдеров {param}.
 *
 * @param array<string, string|int|float> $params
 */
function bz_t(string $key, array $params = [], ?string $domain = null): string
{
    $locale = bz_locale();
    $chain = bz_i18n_fallback_chain($locale);
    $found = null;

    if ($domain !== null && $domain !== '' && $domain !== 'core') {
        foreach ($chain as $loc) {
            $dict = bz_i18n_get_dict($domain, $loc);
            if (array_key_exists($key, $dict)) {
                $found = $dict[$key];
                break;
            }
        }
    }

    if ($found === null) {
        foreach ($chain as $loc) {
            $dict = bz_i18n_get_dict('core', $loc);
            if (array_key_exists($key, $dict)) {
                $found = $dict[$key];
                break;
            }
        }
    }

    $text = $found ?? $key;
    if (!empty($params)) {
        $replace = [];
        foreach ($params as $pKey => $pVal) {
            $replace['{' . $pKey . '}'] = (string) $pVal;
        }
        $text = strtr($text, $replace);
    }

    return $text;
}

/**
 * Возвращает HTML-экранированный перевод (bz_e(bz_t(...))).
 *
 * @param array<string, string|int|float> $params
 */
function bz_e_t(string $key, array $params = [], ?string $domain = null): string
{
    return bz_e(bz_t($key, $params, $domain));
}

/**
 * Удобный хелпер перевода для плагина (домен plugin:<slug> с фолбэком на core).
 *
 * @param array<string, string|int|float> $params
 */
function bz_pt(string $pluginSlug, string $key, array $params = []): string
{
    return bz_t($key, $params, 'plugin:' . $pluginSlug);
}

/**
 * @param array<string, string|int|float> $params
 */
function bz_e_pt(string $pluginSlug, string $key, array $params = []): string
{
    return bz_e(bz_pt($pluginSlug, $key, $params));
}

/**
 * Вычисляет категорию множественного числа CLDR (one / few / many / other).
 */
function bz_plural_category(int $count, ?string $locale = null): string
{
    $loc = $locale !== null ? bz_sanitize_locale($locale) : bz_locale();
    $base = explode('-', $loc)[0];
    $n = abs($count);

    if (in_array($base, ['ru', 'uk', 'be', 'sr', 'hr', 'bs'], true)) {
        $mod10 = $n % 10;
        $mod100 = $n % 100;
        if ($mod10 === 1 && $mod100 !== 11) {
            return 'one';
        }
        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return 'few';
        }
        return 'many';
    }

    if (in_array($base, ['ja', 'zh', 'ko', 'vi', 'th'], true)) {
        return 'other';
    }

    return $n === 1 ? 'one' : 'other';
}

/**
 * Выбирает локализованное значение из карты вида ["en" => "...", "ru" => "..."] по цепочке фолбэков.
 */
function bz_pick_i18n_field(array $map, string $fallback = ''): string
{
    foreach (bz_i18n_fallback_chain(bz_locale()) as $loc) {
        if (isset($map[$loc]) && is_string($map[$loc]) && trim($map[$loc]) !== '') {
            return $map[$loc];
        }
    }
    return $fallback;
}

/**
 * Перевод с учётом множественного числа: сначала перебирает локали из fallback-цепочки, внутри — категории CLDR.
 *
 * @param array<string, string|int|float> $params
 */
function bz_plural(string $key, int $count, array $params = [], ?string $domain = null): string
{
    $params['count'] = $count;
    $locale = bz_locale();
    $chain = bz_i18n_fallback_chain($locale);
    $domainsToCheck = ($domain !== null && $domain !== '' && $domain !== 'core')
        ? [$domain, 'core']
        : ['core'];

    foreach ($domainsToCheck as $dom) {
        foreach ($chain as $loc) {
            $dict = bz_i18n_get_dict($dom, $loc);
            if (empty($dict)) {
                continue;
            }
            $cat = bz_plural_category($count, $loc);
            foreach (array_unique([$key . '.' . $cat, $key . '.other', $key . '.many', $key]) as $cand) {
                if (array_key_exists($cand, $dict)) {
                    $text = $dict[$cand];
                    $replace = [];
                    foreach ($params as $pKey => $pVal) {
                        $replace['{' . $pKey . '}'] = (string) $pVal;
                    }
                    return strtr($text, $replace);
                }
            }
        }
    }

    return bz_t($key, $params, $domain);
}

/**
 * @param array<string, string|int|float> $params
 */
function bz_e_plural(string $key, int $count, array $params = [], ?string $domain = null): string
{
    return bz_e(bz_plural($key, $count, $params, $domain));
}

/**
 * Подставляет теги {t:key} в шаблоне темы (.tpl) с использованием домена "theme:<slug>" и фолбэком на ядро.
 */
function bz_tpl_translate(string $tpl, string $theme): string
{
    if (!str_contains($tpl, '{t:')) {
        return $tpl;
    }
    $domain = 'theme:' . bz_sanitize_theme_slug($theme);
    $themeLangDir = themes_directory . '/' . bz_sanitize_theme_slug($theme) . '/lang';
    if (is_dir($themeLangDir)) {
        bz_load_textdomain($domain, $themeLangDir);
    }
    return (string) preg_replace_callback('/\{t:([a-zA-Z0-9_.\-]+)\}/', static function (array $m) use ($domain): string {
        return bz_e_t($m[1], [], $domain);
    }, $tpl);
}
