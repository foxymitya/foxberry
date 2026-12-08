<?php
/**
 * Foxberry — конструктор и рендер навигационного меню сайта ({site-nav}, {pages-nav}).
 *
 * Хранит элементы в $config['site_menu'] (data/config.php) со 100% обратной совместимостью:
 * если site_menu ещё не задан, меню автоматически строится из Главной и видимых страниц с show_in_nav=1.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

/**
 * Проверяет и очищает URL пользовательского пункта меню.
 * Разрешены http://, https://, mailto:, относительные пути (/, ?, #, foo/bar).
 * Запрещены javascript:, data:, vbscript: и управляющие символы.
 */
function bz_menu_sanitize_url(string $url): string
{
    $u = trim($url);
    if ($u === '' || preg_match('/[\x00-\x1F\x7F<>"\']/', $u)) {
        return '';
    }
    if (preg_match('#^//+#', $u)) {
        return '';
    }
    if (preg_match('/^([a-zA-Z][a-zA-Z0-9+\-.]*):/', $u, $m)) {
        $scheme = strtolower($m[1]);
        if (!in_array($scheme, ['http', 'https', 'mailto'], true)) {
            return '';
        }
    }
    return $u;
}

/**
 * Нормализует один элемент меню к единой схеме.
 *
 * @param array<string, mixed> $item
 * @return array<string, mixed>|null
 */
function bz_menu_normalize_item(array $item, int $fallbackOrder = 0): ?array
{
    $type = strtolower(trim((string) ($item['type'] ?? 'custom')));
    if (!in_array($type, ['home', 'page', 'custom'], true)) {
        return null;
    }

    $rawId = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) ($item['id'] ?? ''));
    $pageId = ($type === 'page') ? max(0, (int) ($item['page_id'] ?? 0)) : 0;
    $label = trim((string) ($item['label'] ?? ''));
    $url = ($type === 'custom') ? bz_menu_sanitize_url((string) ($item['url'] ?? '')) : '';
    $target = ((string) ($item['target'] ?? '_self') === '_blank') ? '_blank' : '_self';
    $enabled = array_key_exists('enabled', $item) ? (bool) $item['enabled'] : true;
    $order = array_key_exists('order', $item) ? (int) $item['order'] : $fallbackOrder;

    if ($type === 'page' && $pageId <= 0) {
        return null;
    }
    if ($type === 'custom' && ($url === '' || $label === '')) {
        return null;
    }

    if ($rawId === '') {
        if ($type === 'home') {
            $rawId = 'home';
        } elseif ($type === 'page') {
            $rawId = 'page_' . $pageId;
        } else {
            $rawId = 'link_' . substr(md5($label . '|' . $url . '|' . $fallbackOrder), 0, 8);
        }
    }

    return [
        'id'      => $rawId,
        'type'    => $type,
        'page_id' => $pageId,
        'label'   => $label,
        'url'     => $url,
        'target'  => $target,
        'enabled' => $enabled,
        'order'   => $order,
    ];
}

/**
 * Формирует меню по умолчанию (Главная + страницы с show_in_nav=1) для обратной совместимости.
 *
 * @return array<int, array<string, mixed>>
 */
function bz_menu_default_items(): array
{
    global $sql;

    $items = [[
        'id'      => 'home',
        'type'    => 'home',
        'page_id' => 0,
        'label'   => '',
        'url'     => '',
        'target'  => '_self',
        'enabled' => true,
        'order'   => 0,
    ]];

    if (!isset($sql) || !$sql->table_exists('news')) {
        return $items;
    }

    $all = $sql->select(['table' => 'news']);
    $pages = [];
    foreach ($all as $row) {
        if (bz_is_page($row) && !empty($row['show_in_nav'])) {
            $pages[] = $row;
        }
    }
    usort($pages, static function (array $a, array $b): int {
        $oa = (int) ($a['nav_order'] ?? 0);
        $ob = (int) ($b['nav_order'] ?? 0);
        if ($oa !== $ob) {
            return $oa <=> $ob;
        }
        return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
    });

    $ord = 10;
    foreach ($pages as $page) {
        $pid = (int) ($page['id'] ?? 0);
        if ($pid <= 0) {
            continue;
        }
        $items[] = [
            'id'      => 'page_' . $pid,
            'type'    => 'page',
            'page_id' => $pid,
            'label'   => '',
            'url'     => '',
            'target'  => '_self',
            'enabled' => true,
            'order'   => $ord,
        ];
        $ord += 10;
    }

    return $items;
}

/**
 * Возвращает список настроенных пунктов меню (отсортированный по order).
 *
 * @return array<int, array<string, mixed>>
 */
function bz_menu_get_raw_items(): array
{
    global $config;

    $raw = $config['site_menu'] ?? null;
    if (!is_array($raw)) {
        return bz_menu_default_items();
    }

    $items = [];
    $seenIds = [];
    $idx = 0;
    foreach ($raw as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $norm = bz_menu_normalize_item($entry, $idx * 10);
        if ($norm === null) {
            continue;
        }
        $id = $norm['id'];
        while (isset($seenIds[$id])) {
            $id .= '_' . ($idx + 1);
        }
        $norm['id'] = $id;
        $seenIds[$id] = true;
        $norm['__idx'] = $idx++;
        $items[] = $norm;
    }

    usort($items, static function (array $a, array $b): int {
        if ($a['order'] !== $b['order']) {
            return $a['order'] <=> $b['order'];
        }
        return $a['__idx'] <=> $b['__idx'];
    });

    foreach ($items as &$it) {
        unset($it['__idx']);
    }
    unset($it);

    return $items;
}

/**
 * Сохраняет пункты меню в $config['site_menu'] и очищает кэш.
 *
 * @param array<int, array<string, mixed>> $items
 */
function bz_menu_save_items(array $items): bool
{
    global $config;

    $normalized = [];
    $seenIds = [];
    $idx = 0;
    foreach ($items as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $norm = bz_menu_normalize_item($entry, $idx * 10);
        if ($norm === null) {
            continue;
        }
        $id = $norm['id'];
        while (isset($seenIds[$id])) {
            $id .= '_' . ($idx + 1);
        }
        $norm['id'] = $id;
        $seenIds[$id] = true;
        $norm['__idx'] = $idx++;
        $normalized[] = $norm;
    }

    usort($normalized, static function (array $a, array $b): int {
        if ($a['order'] !== $b['order']) {
            return $a['order'] <=> $b['order'];
        }
        return $a['__idx'] <=> $b['__idx'];
    });

    $clean = [];
    $step = 10;
    foreach ($normalized as $it) {
        unset($it['__idx']);
        $it['order'] = $step;
        $step += 10;
        $clean[] = $it;
    }

    $config['site_menu'] = $clean;
    if (!bz_save_config($config)) {
        return false;
    }
    if (function_exists('bz_cache_clear')) {
        bz_cache_clear();
    }
    return true;
}

/**
 * Синхронизирует флаг show_in_nav страницы с $config['site_menu'] (если меню уже сохранено).
 */
function bz_menu_sync_page(int $pageId, bool $showInNav): void
{
    global $config;

    if ($pageId <= 0 || !isset($config['site_menu']) || !is_array($config['site_menu'])) {
        return;
    }

    $items = bz_menu_get_raw_items();
    $found = false;
    $maxOrder = 0;
    foreach ($items as &$it) {
        $maxOrder = max($maxOrder, (int) $it['order']);
        if ($it['type'] === 'page' && (int) $it['page_id'] === $pageId) {
            $it['enabled'] = $showInNav;
            $found = true;
        }
    }
    unset($it);

    if (!$found && $showInNav) {
        $items[] = [
            'id'      => 'page_' . $pageId,
            'type'    => 'page',
            'page_id' => $pageId,
            'label'   => '',
            'url'     => '',
            'target'  => '_self',
            'enabled' => true,
            'order'   => $maxOrder + 10,
        ];
    }

    if ($found || $showInNav) {
        bz_menu_save_items($items);
    }
}

/**
 * Удаляет упоминание удалённой страницы из $config['site_menu'] (если меню уже сохранено).
 */
function bz_menu_remove_page(int $pageId): void
{
    global $config;

    if ($pageId <= 0 || !isset($config['site_menu']) || !is_array($config['site_menu'])) {
        return;
    }

    $items = bz_menu_get_raw_items();
    $filtered = [];
    $changed = false;
    foreach ($items as $it) {
        if ($it['type'] === 'page' && (int) $it['page_id'] === $pageId) {
            $changed = true;
            continue;
        }
        $filtered[] = $it;
    }
    if ($changed) {
        bz_menu_save_items($filtered);
    }
}

/**
 * Возвращает карту публично видимых отдельных страниц [id => row].
 *
 * @return array<int, array<string, mixed>>
 */
function bz_menu_public_pages_map(): array
{
    global $sql;

    if (!isset($sql) || !$sql->table_exists('news')) {
        return [];
    }

    $includeHidden = (bool) bz_config('show_hidden', false);
    $cacheKey = 'menu_public_pages:' . ($includeHidden ? '1' : '0');

    $loader = static function () use ($sql, $includeHidden): array {
        $all = $sql->select(['table' => 'news']);
        $now = time();
        $map = [];
        foreach ($all as $row) {
            if (!bz_is_page($row)) {
                continue;
            }
            if (!$includeHidden && !bz_is_post_publicly_visible($row, $now)) {
                continue;
            }
            $pid = (int) ($row['id'] ?? 0);
            if ($pid > 0) {
                $map[$pid] = $row;
            }
        }
        return $map;
    };

    return function_exists('bz_cache_remember')
        ? bz_cache_remember($cacheKey, null, $loader)
        : $loader();
}

/**
 * Разрешает активные пункты меню для публичного вывода.
 *
 * @return array<int, array{id:string,type:string,label:string,href:string,target:string,is_active:bool}>
 */
function bz_menu_resolve_items(bool $includeHome = true, string $activePageSlug = '', bool $isHomeActive = false): array
{
    $items = bz_menu_get_raw_items();
    $pagesMap = bz_menu_public_pages_map();
    $activeNorm = strtolower(trim($activePageSlug));
    $resolved = [];

    foreach ($items as $it) {
        if (empty($it['enabled'])) {
            continue;
        }
        $type = (string) $it['type'];

        if ($type === 'home') {
            if (!$includeHome) {
                continue;
            }
            $label = $it['label'] !== '' ? $it['label'] : bz_t('nav.feed');
            $resolved[] = [
                'id'        => (string) $it['id'],
                'type'      => 'home',
                'label'     => $label,
                'href'      => bz_url('index.php'),
                'target'    => (string) $it['target'],
                'is_active' => $isHomeActive,
            ];
        } elseif ($type === 'page') {
            $pid = (int) $it['page_id'];
            if (!isset($pagesMap[$pid])) {
                continue;
            }
            $page = $pagesMap[$pid];
            $slug = strtolower(trim((string) ($page['url'] ?? '')));
            $label = $it['label'] !== '' ? $it['label'] : (string) ($page['title'] ?? bz_t('post.untitled'));
            $resolved[] = [
                'id'        => (string) $it['id'],
                'type'      => 'page',
                'label'     => $label,
                'href'      => bz_page_url($page),
                'target'    => (string) $it['target'],
                'is_active' => ($activeNorm !== '' && $slug === $activeNorm),
            ];
        } elseif ($type === 'custom') {
            if ($it['url'] === '' || $it['label'] === '') {
                continue;
            }
            $resolved[] = [
                'id'        => (string) $it['id'],
                'type'      => 'custom',
                'label'     => (string) $it['label'],
                'href'      => (string) $it['url'],
                'target'    => (string) $it['target'],
                'is_active' => false,
            ];
        }
    }

    return $resolved;
}

/**
 * Рендерит пункты навигационного меню в виде ссылок <a> ({site-nav}, {site-nav:<class>}).
 */
function bz_render_site_nav(
    string $activePageSlug = '',
    string $linkClass = '',
    bool $isHomeActive = false,
    bool $includeHome = true
): string {
    $items = bz_menu_resolve_items($includeHome, $activePageSlug, $isHomeActive);
    if (empty($items)) {
        return '';
    }

    $parts = [];
    foreach ($items as $it) {
        $classes = [];
        if ($linkClass !== '') {
            $classes[] = $linkClass;
        } else {
            $classes[] = 'bz-nav-item';
            if ($it['type'] === 'home') {
                $classes[] = 'bz-nav-home';
            } elseif ($it['type'] === 'page') {
                $classes[] = 'bz-nav-page';
            } else {
                $classes[] = 'bz-nav-custom';
            }
        }
        if ($it['is_active']) {
            $classes[] = 'is-active';
        }
        $attrs = ' class="' . bz_e(implode(' ', $classes)) . '" href="' . bz_e($it['href']) . '"';
        if ($it['target'] === '_blank') {
            $attrs .= ' target="_blank" rel="noopener noreferrer"';
        }
        if ($it['is_active']) {
            $attrs .= ' aria-current="page"';
        }
        $parts[] = '<a' . $attrs . '>' . bz_e($it['label']) . '</a>';
    }

    $html = implode(' ', $parts);
    if (function_exists('bz_apply_filters')) {
        $html = (string) bz_apply_filters('site_nav_html', $html, $items);
    }
    return $html;
}

/**
 * Рендерит пункты навигационного меню в виде <li><a>...</a></li> ({site-nav-li}).
 */
function bz_render_site_nav_li(
    string $activePageSlug = '',
    bool $isHomeActive = false,
    bool $includeHome = true
): string {
    $items = bz_menu_resolve_items($includeHome, $activePageSlug, $isHomeActive);
    if (empty($items)) {
        return '';
    }

    $parts = [];
    foreach ($items as $it) {
        $liCls = $it['is_active'] ? ' class="is-active"' : '';
        $attrs = ' href="' . bz_e($it['href']) . '"';
        if ($it['target'] === '_blank') {
            $attrs .= ' target="_blank" rel="noopener noreferrer"';
        }
        if ($it['is_active']) {
            $attrs .= ' aria-current="page"';
        }
        $parts[] = '<li' . $liCls . '><a' . $attrs . '>' . bz_e($it['label']) . '</a></li>';
    }

    $html = implode('', $parts);
    if (function_exists('bz_apply_filters')) {
        $html = (string) bz_apply_filters('site_nav_li_html', $html, $items);
    }
    return $html;
}

/**
 * Рендерит ссылки меню (без «Главной») для обратной совместимости со старыми темами ({pages-nav}).
 */
function bz_render_pages_nav(string $activeSlug = '', string $linkClass = ''): string
{
    return bz_render_site_nav($activeSlug, $linkClass, false, false);
}

/**
 * Рендерит ссылки меню (без «Главной») в виде <li><a>...</a></li> ({pages-nav-li}).
 */
function bz_render_pages_nav_li(string $activeSlug = ''): string
{
    return bz_render_site_nav_li($activeSlug, false, false);
}
