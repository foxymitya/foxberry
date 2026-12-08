<?php
/**
 * Foxberry — базовые утилиты и хелперы (PHP 8.x, UTF-8).
 * Частично переосмыслено на базе inc/functions.inc.php из Strawberry 1.1.3 (GPLv2).
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function bz_js_str(mixed $value): string
{
    $json = json_encode((string) $value, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    return bz_e($json !== false ? $json : '""');
}

function bz_safe_http_url(string $url): string
{
    $u = trim($url);
    if ($u === '' || preg_match('/[\x00-\x20\x7f<>"]/', $u)) {
        return '';
    }
    return preg_match('#^https?://[^\s<>"]+$#i', $u) ? $u : '';
}

function bz_config(string $key, mixed $default = null): mixed
{
    global $config;
    return $config[$key] ?? $default;
}

function bz_base_url(): string
{
    $configured = rtrim((string) bz_config('site_url', ''), '/');
    if ($configured !== '') {
        return $configured;
    }
    return '';
}

function bz_pretty_urls_enabled(): bool
{
    return (bool) bz_config('pretty_urls', false);
}

function bz_script_base_path(): string
{
    if (PHP_SAPI === 'cli') {
        return '';
    }
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim(dirname($script), '/.');
    return $dir === '' ? '' : '/' . ltrim($dir, '/');
}

function bz_url(string $path = '', array $params = []): string
{
    $base = bz_base_url();
    $cleanPath = ltrim($path, '/');
    $pretty = bz_pretty_urls_enabled();

    if ($pretty && ($cleanPath === '' || $cleanPath === 'index.php')) {
        $prefix = $base !== '' ? $base : bz_script_base_path();
        $url = $prefix . '/';
    } elseif ($base !== '') {
        $url = $base . '/' . $cleanPath;
    } elseif ($pretty) {
        $url = bz_script_base_path() . '/' . $cleanPath;
    } else {
        $url = $cleanPath === '' ? './' : $cleanPath;
    }

    if (!empty($params)) {
        $filtered = array_filter($params, fn($v) => $v !== null && $v !== '');
        if (!empty($filtered)) {
            $sep = str_contains($url, '?') ? '&' : '?';
            $url .= $sep . http_build_query($filtered);
        }
    }
    return $url;
}

function bz_is_page(array $row): bool
{
    return ((string) ($row['post_type'] ?? 'post')) === 'page';
}

/**
 * Зарезервированные корневые slug, которые нельзя назначать отдельным страницам.
 *
 * @return array<int, string>
 */
function bz_reserved_slugs(): array
{
    return [
        'post', 'admin', 'api', 'rss', 'feed', 'search', 'print', 'install',
        '404', 'index', 'themes', 'plugins', 'assets', 'inc', 'data',
        'cache', 'backup', 'lang', 'tools', 'docs', 'router',
    ];
}

function bz_sanitize_page_slug(string $slug): string
{
    $clean = bz_slugify($slug, 'page');
    return mb_substr($clean, 0, 80, 'UTF-8');
}

function bz_page_slug_is_taken(string $slug, int $excludeId = 0): bool
{
    global $sql;
    $norm = strtolower(trim($slug));
    if ($norm === '') {
        return false;
    }
    if (in_array($norm, bz_reserved_slugs(), true)) {
        return true;
    }
    if (!isset($sql)) {
        return false;
    }
    foreach ($sql->select(['table' => 'news']) as $row) {
        if (!bz_is_page($row)) {
            continue;
        }
        if ($excludeId > 0 && (int) ($row['id'] ?? 0) === $excludeId) {
            continue;
        }
        if (strtolower(trim((string) ($row['url'] ?? ''))) === $norm) {
            return true;
        }
    }
    return false;
}

function bz_make_unique_page_slug(string $base, int $excludeId = 0): string
{
    $slug = bz_sanitize_page_slug($base);
    if ($slug === '' || in_array(strtolower($slug), bz_reserved_slugs(), true)) {
        $slug = 'page';
    }
    $candidate = $slug;
    $suffix = 2;
    while (bz_page_slug_is_taken($candidate, $excludeId)) {
        $candidate = $slug . '-' . $suffix;
        $suffix++;
    }
    return $candidate;
}

function bz_sanitize_post_slug(string $slug): string
{
    $clean = bz_slugify($slug, '');
    return mb_substr($clean, 0, 100, 'UTF-8');
}

function bz_post_slug_is_taken(string $slug, int $excludeId = 0): bool
{
    global $sql;
    $norm = strtolower(trim($slug));
    if ($norm === '') {
        return false;
    }
    // Чисто числовые slug запрещены, чтобы /post/<id> не конфликтовал с /post/<slug>
    if (ctype_digit($norm)) {
        return true;
    }
    if (!isset($sql)) {
        return false;
    }
    foreach ($sql->select(['table' => 'news']) as $row) {
        if (bz_is_page($row)) {
            continue;
        }
        if ($excludeId > 0 && (int) ($row['id'] ?? 0) === $excludeId) {
            continue;
        }
        if (strtolower(trim((string) ($row['url'] ?? ''))) === $norm) {
            return true;
        }
    }
    return false;
}

function bz_make_unique_post_slug(string $base, int $excludeId = 0): string
{
    $slug = bz_sanitize_post_slug($base);
    if ($slug === '' || ctype_digit($slug)) {
        $slug = 'post' . ($slug !== '' ? '-' . $slug : '');
    }
    $candidate = $slug;
    $suffix = 2;
    while (bz_post_slug_is_taken($candidate, $excludeId)) {
        $candidate = $slug . '-' . $suffix;
        $suffix++;
    }
    return $candidate;
}

function bz_page_url(array $page): string
{
    $slug = trim((string) ($page['url'] ?? ''));
    if ($slug !== '') {
        if (bz_pretty_urls_enabled() && preg_match('/^[a-zA-Z0-9\-_]+$/', $slug)) {
            return bz_url($slug);
        }
        return bz_url('index.php', ['p' => $slug]);
    }
    return bz_url('index.php', ['id' => (int) ($page['id'] ?? 0)]);
}

function bz_post_url(array $post): string
{
    if (bz_is_page($post)) {
        return bz_page_url($post);
    }
    $id = (int) ($post['id'] ?? 0);
    if (bz_pretty_urls_enabled()) {
        $slug = trim((string) ($post['url'] ?? ''));
        if ($slug !== '' && !ctype_digit($slug) && preg_match('/^[a-zA-Z0-9\-_]+$/', $slug)) {
            return bz_url('post/' . $slug);
        }
        if ($id > 0) {
            return bz_url('post/' . $id);
        }
    }
    return bz_url('index.php', ['id' => $id]);
}

function bz_slugify(string $text, string $fallback = 'post'): string
{
    $map = [
        'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo','ж'=>'zh','з'=>'z',
        'и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r',
        'с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sch',
        'ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
    ];
    $lower = mb_strtolower($text, 'UTF-8');
    $translit = strtr($lower, $map);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $translit);
    return trim((string) $slug, '-') ?: $fallback;
}

function bz_format_date(int|string $timestamp, ?string $format = null): string
{
    $ts = is_numeric($timestamp) ? (int) $timestamp : (strtotime((string) $timestamp) ?: 0);
    if ($ts <= 0) {
        return '';
    }
    $fmt = $format ?? (string) bz_config('date_format', 'd.m.Y H:i');
    return date($fmt, $ts);
}

function bz_source_label(string $sourceKey, string $sourceUrl = ''): string
{
    $source = trim($sourceKey);
    $url = trim($sourceUrl);

    // Поддерживаем новый sources_map и старый ключ sources для 100% обратной совместимости
    $map = array_merge(
        (array) bz_config('sources', []),
        (array) bz_config('sources_map', [])
    );

    if ($source !== '' && isset($map[$source])) {
        return (string) $map[$source];
    }
    if ($source !== '') {
        return $source;
    }
    if ($url !== '') {
        $host = (string) (parse_url($url, PHP_URL_HOST) ?? '');
        $host = (string) preg_replace('/^www\./i', '', $host);
        return $host !== '' ? $host : $url;
    }
    return '';
}

/**
 * Собирает список подсказок для <datalist> поля «Название источника»
 * из существующих постов и карты sources_map.
 *
 * @return string[]
 */
function bz_collect_source_suggestions(): array
{
    global $sql;
    $set = [];
    $map = array_merge(
        (array) bz_config('sources', []),
        (array) bz_config('sources_map', [])
    );
    foreach ($map as $k => $label) {
        $val = trim((string) $label);
        if ($val !== '' && $k !== 'manual') {
            $set[$val] = true;
        }
    }
    if (isset($sql) && $sql->table_exists('news')) {
        foreach ($sql->select(['table' => 'news', 'select' => ['source']]) as $row) {
            $s = trim((string) ($row['source'] ?? ''));
            if ($s !== '' && $s !== 'manual') {
                $set[bz_source_label($s)] = true;
            }
        }
    }
    $list = array_keys($set);
    sort($list, SORT_NATURAL | SORT_FLAG_CASE);
    return $list;
}

function bz_parse_tags(string|array $raw): array
{
    if (is_array($raw)) {
        $items = $raw;
    } else {
        $items = explode(',', $raw);
    }
    $out = [];
    foreach ($items as $t) {
        $clean = trim((string) $t);
        if ($clean !== '' && !in_array($clean, $out, true)) {
            $out[] = $clean;
        }
    }
    return $out;
}

function bz_save_config(array $newConfig): bool
{
    $export = var_export($newConfig, true);
    $php = "<?php\n/**\n * Foxberry — локальная конфигурация (генерируется автоматически).\n */\n\nreturn " . $export . ";\n";
    $tmp = config_file . '.tmp.' . getmypid();
    if (@file_put_contents($tmp, $php, LOCK_EX) === false) {
        @unlink($tmp);
        return false;
    }
    if (!@rename($tmp, config_file)) {
        @unlink($tmp);
        return false;
    }
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate(config_file, true);
    }
    return true;
}

function bz_render_pagination(int $page, int $totalPages, array $baseParams = []): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $html = '<nav class="bz-pagination" aria-label="' . bz_e_t('pagination.aria_label') . '">';
    if ($page > 1) {
        $prevUrl = bz_e(bz_url('index.php', array_merge($baseParams, ['page' => $page - 1])));
        $html .= '<a class="bz-page-link bz-page-prev" href="' . $prevUrl . '">&larr; ' . bz_e_t('pagination.prev') . '</a>';
    }

    $start = max(1, $page - 3);
    $end = min($totalPages, $page + 3);
    if ($start > 1) {
        $html .= '<a class="bz-page-link" href="' . bz_e(bz_url('index.php', array_merge($baseParams, ['page' => 1]))) . '">1</a>';
        if ($start > 2) {
            $html .= '<span class="bz-page-dots">&hellip;</span>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        if ($i === $page) {
            $html .= '<span class="bz-page-current">' . $i . '</span>';
        } else {
            $u = bz_e(bz_url('index.php', array_merge($baseParams, ['page' => $i])));
            $html .= '<a class="bz-page-link" href="' . $u . '">' . $i . '</a>';
        }
    }
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<span class="bz-page-dots">&hellip;</span>';
        }
        $html .= '<a class="bz-page-link" href="' . bz_e(bz_url('index.php', array_merge($baseParams, ['page' => $totalPages]))) . '">' . $totalPages . '</a>';
    }

    if ($page < $totalPages) {
        $nextUrl = bz_e(bz_url('index.php', array_merge($baseParams, ['page' => $page + 1])));
        $html .= '<a class="bz-page-link bz-page-next" href="' . $nextUrl . '">' . bz_e_t('pagination.next') . ' &rarr;</a>';
    }
    $html .= '</nav>';
    return $html;
}

function bz_sanitize_html(string $html): string
{
    // Удаляем потенциально опасные теги script/iframe/object/embed и inline-обработчики on*
    $clean = preg_replace('#<(script|style|iframe|object|embed|form)\b[^>]*>.*?</\1>#is', '', $html);
    $clean = preg_replace('#\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', (string) $clean);
    $clean = preg_replace('#(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2#i', '$1=$2#$2', (string) $clean);
    return (string) $clean;
}

function bz_redirect(string $url): never
{
    $clean = str_replace(["\r", "\n", "\0"], '', trim($url));
    header('Location: ' . ($clean !== '' ? $clean : './'));
    exit;
}

/**
 * Возвращает URL аватара Gravatar (SHA-256) для e-mail адреса.
 */
function bz_gravatar_url(string $email, int $size = 48, string $default = 'retro'): string
{
    $allowedDefaults = ['retro', 'identicon', 'mp', 'wavatar', 'monsterid'];
    $safeDefault = in_array($default, $allowedDefaults, true) ? $default : 'retro';
    $safeSize = max(16, min(256, $size));
    $hash = hash('sha256', strtolower(trim($email)));
    return 'https://www.gravatar.com/avatar/' . $hash . '?s=' . $safeSize . '&d=' . $safeDefault . '&r=g';
}

/**
 * Проверяет, запланирована ли запись к отложенной публикации по таймеру (date > now).
 */
function bz_is_post_scheduled(array $post, ?int $now = null): bool
{
    $status = (string) ($post['moderation_status'] ?? 'approved');
    if (!empty($post['hidden']) || $status === 'hidden' || $status === 'pending') {
        return false;
    }
    return (int) ($post['date'] ?? 0) > ($now ?? time());
}

/**
 * Проверяет, должна ли запись отображаться публично прямо сейчас
 * (не скрыта, не на модерации и дата публикации уже наступила).
 */
function bz_is_post_publicly_visible(array $post, ?int $now = null): bool
{
    $status = (string) ($post['moderation_status'] ?? 'approved');
    if (!empty($post['hidden']) || $status === 'hidden' || $status === 'pending') {
        return false;
    }
    return (int) ($post['date'] ?? 0) <= ($now ?? time());
}

/**
 * Возвращает Unix timestamp ближайшей отложенной публикации (или null, если таких нет).
 * Используется для автоматического протухания кэша ровно в момент выхода поста.
 */
function bz_next_scheduled_timestamp(?int $now = null): ?int
{
    global $sql;
    if (!isset($sql) || !$sql->table_exists('news')) {
        return null;
    }
    $t = $now ?? time();
    $nearest = null;
    foreach ($sql->select(['table' => 'news', 'select' => ['date', 'hidden', 'moderation_status']]) as $p) {
        if (bz_is_post_scheduled($p, $t)) {
            $ts = (int) ($p['date'] ?? 0);
            if ($nearest === null || $ts < $nearest) {
                $nearest = $ts;
            }
        }
    }
    return $nearest;
}

/**
 * Кнопки быстрого выбора даты публикации для админки (Сейчас, +1 час, Завтра 10:00).
 */
function bz_date_presets_html(string $inputId): string
{
    $id = bz_e($inputId);
    return '<div class="bz-date-presets" data-date-target="' . $id . '">'
        . '<button type="button" class="btn btn-sm btn-sec" data-preset="now">' . bz_e_t('date.preset_now') . '</button>'
        . '<button type="button" class="btn btn-sm btn-sec" data-preset="plus1h">' . bz_e_t('date.preset_plus1h') . '</button>'
        . '<button type="button" class="btn btn-sm btn-sec" data-preset="tomorrow10">' . bz_e_t('date.preset_tomorrow10') . '</button>'
        . '</div>';
}

function bz_date_presets_script(): string
{
    return <<<'HTML'
<script>
(function(){
  function pad(n){ return n < 10 ? '0' + n : '' + n; }
  function fmt(d){
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate())
      + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
  }
  document.querySelectorAll('.bz-date-presets').forEach(function(box){
    var inp = document.getElementById(box.getAttribute('data-date-target'));
    if (!inp) return;
    box.addEventListener('click', function(e){
      var btn = e.target.closest('button[data-preset]');
      if (!btn) return;
      var p = btn.getAttribute('data-preset');
      var d = new Date();
      if (p === 'plus1h') {
        d.setHours(d.getHours() + 1);
      } else if (p === 'tomorrow10') {
        d.setDate(d.getDate() + 1);
        d.setHours(10, 0, 0, 0);
      }
      inp.value = fmt(d);
    });
  });
})();
</script>
HTML;
}
