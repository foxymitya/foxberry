<?php
/**
 * Foxberry — система тем и шаблонизатор в стиле CuteNews / Strawberry.
 *
 * Каждая тема — самодостаточная папка themes/<theme-name>/ с файлами:
 *   theme.json, layout.tpl, active.tpl, full.tpl, comment.tpl, sidebar.tpl, style.css, assets/
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_sanitize_theme_slug(string $slug): string
{
    $clean = preg_replace('/[^a-zA-Z0-9_\-]/', '', $slug);
    return $clean !== '' ? $clean : 'default';
}

function bz_theme_exists(string $slug): bool
{
    $safe = bz_sanitize_theme_slug($slug);
    return is_dir(themes_directory . '/' . $safe);
}

/**
 * Возвращает список всех установленных тем в themes/.
 *
 * @return array<string, array<string, mixed>>
 */
function bz_list_themes(): array
{
    $themes = [];
    if (!is_dir(themes_directory)) {
        return $themes;
    }
    foreach (scandir(themes_directory) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) {
            continue;
        }
        $dir = themes_directory . '/' . $entry;
        if (!is_dir($dir)) {
            continue;
        }
        $meta = [
            'slug'        => $entry,
            'name'        => ucfirst($entry),
            'version'     => '1.0',
            'author'      => 'Unknown',
            'description' => '',
            'license'     => 'GPL-2.0-or-later',
            'path'        => $dir,
        ];
        $jsonFile = $dir . '/theme.json';
        if (is_file($jsonFile)) {
            $parsed = json_decode((string) file_get_contents($jsonFile), true);
            if (is_array($parsed)) {
                $meta = array_merge($meta, $parsed);
                $meta['slug'] = $entry;
                $meta['path'] = $dir;
                if (function_exists('bz_pick_i18n_field')) {
                    if (is_array($parsed['name_i18n'] ?? null)) {
                        $meta['name'] = bz_pick_i18n_field($parsed['name_i18n'], (string) $meta['name']);
                    }
                    if (is_array($parsed['description_i18n'] ?? null)) {
                        $meta['description'] = bz_pick_i18n_field($parsed['description_i18n'], (string) $meta['description']);
                    }
                }
            }
        }
        $themes[$entry] = $meta;
    }
    ksort($themes);
    return $themes;
}

/**
 * Определяет активную тему: явный override -> ?theme=... (если разрешено) -> config['theme'] -> default.
 */
function bz_active_theme(?string $override = null): string
{
    if ($override !== null && $override !== '' && bz_theme_exists($override)) {
        return bz_sanitize_theme_slug($override);
    }
    if (bz_config('allow_theme_preview', true) && !empty($_GET['theme'])) {
        $req = bz_sanitize_theme_slug((string) $_GET['theme']);
        if (bz_theme_exists($req)) {
            return $req;
        }
    }
    $cfgTheme = bz_sanitize_theme_slug((string) bz_config('theme', 'default'));
    return bz_theme_exists($cfgTheme) ? $cfgTheme : 'default';
}

function bz_theme_url(string $theme, string $asset = ''): string
{
    $base = bz_base_url();
    $prefix = ($base !== '' ? $base . '/' : '') . 'themes/' . rawurlencode($theme);
    return $asset !== '' ? $prefix . '/' . ltrim($asset, '/') : $prefix;
}

function bz_load_tpl(string $theme, string $tplName): string
{
    $safeTheme = bz_sanitize_theme_slug($theme);
    $safeTpl = basename($tplName);
    $primary = themes_directory . '/' . $safeTheme . '/' . $safeTpl;
    if (is_file($primary)) {
        return (string) file_get_contents($primary);
    }
    $fallback = themes_directory . '/default/' . $safeTpl;
    if (is_file($fallback)) {
        return (string) file_get_contents($fallback);
    }
    return '';
}

/**
 * Рендерит условный блок [tag]...[/tag]: оставляет содержимое при $condition=true, иначе удаляет блок.
 */
function bz_tpl_block(string $tpl, string $blockName, bool $condition, ?string $wrapOpen = null, ?string $wrapClose = null): string
{
    $pattern = '#\[' . preg_quote($blockName, '#') . '\](.*?)\[/' . preg_quote($blockName, '#') . '\]#s';
    return (string) preg_replace_callback($pattern, function (array $m) use ($condition, $wrapOpen, $wrapClose): string {
        if (!$condition) {
            return '';
        }
        $inner = $m[1];
        if ($wrapOpen !== null && $wrapClose !== null) {
            return $wrapOpen . $inner . $wrapClose;
        }
        return $inner;
    }, $tpl);
}

/**
 * Подстановка всех классических тегов CuteNews/Strawberry + архивных тегов Foxberry для поста.
 */
function bz_render_post_tpl(string $theme, string $tplFile, array $post, array $categoriesById = [], array $extraVars = []): string
{
    $tpl = bz_load_tpl($theme, $tplFile);
    if ($tpl === '') {
        return '';
    }

    $id = (int) ($post['id'] ?? 0);
    $postUrl = bz_post_url($post);
    $printUrl = bz_url('print.php', ['id' => $id]);
    $postFormat = (string) ($post['format'] ?? 'html');
    $rawShort = (string) ($post['short_story'] ?? '');
    $rawFull = (string) ($post['full_story'] ?? '');
    $shortStory = (string) bz_apply_filters('post_content', bz_format_post_content($rawShort, $postFormat), $post, 'short');
    $fullStory = $rawFull !== ''
        ? (string) bz_apply_filters('post_content', bz_format_post_content($rawFull, $postFormat), $post, 'full')
        : '';
    $hasFull = trim($rawFull) !== '';

    $beforeHtml = (string) bz_apply_filters('post_before_content', '', $post, $tplFile);
    if ($beforeHtml !== '') {
        if ($tplFile === 'full.tpl') {
            if ($hasFull) {
                $fullStory = $beforeHtml . $fullStory;
            } else {
                $shortStory = $beforeHtml . $shortStory;
            }
        } else {
            $shortStory = $beforeHtml . $shortStory;
        }
    }

    $afterHtml = (string) bz_apply_filters('post_after_content', '', $post, $tplFile);
    if ($afterHtml !== '') {
        if ($tplFile === 'full.tpl') {
            if ($hasFull) {
                $fullStory .= $afterHtml;
            } else {
                $shortStory .= $afterHtml;
            }
        } else {
            $shortStory .= $afterHtml;
        }
    }

    $catId = (string) ($post['category'] ?? '');
    $catName = '';
    if ($catId !== '' && isset($categoriesById[$catId])) {
        $catName = (string) $categoriesById[$catId]['name'];
    } elseif ($catId !== '') {
        $catName = $catId;
    }

    $sourceKey = trim((string) ($post['source'] ?? ''));
    $sourceUrl = bz_safe_http_url((string) ($post['source_url'] ?? ''));
    $sourceLabel = bz_source_label($sourceKey, $sourceUrl);
    $hasSource = ($sourceLabel !== '' || $sourceUrl !== '');
    $sourceLink = $sourceUrl !== ''
        ? '<a href="' . bz_e($sourceUrl) . '" target="_blank" rel="noopener nofollow">' . bz_e($sourceLabel !== '' ? $sourceLabel : $sourceUrl) . '</a>'
        : bz_e($sourceLabel);

    $tagsList = bz_parse_tags($post['tags'] ?? []);
    $tagsHtmlParts = [];
    foreach ($tagsList as $tag) {
        $tagHref = bz_e(bz_url('index.php', ['tag' => $tag]));
        $tagsHtmlParts[] = '<a class="bz-tag" href="' . $tagHref . '">#' . bz_e($tag) . '</a>';
    }
    $tagsHtml = implode(' ', $tagsHtmlParts);

    $authorNoteEnabled = (bool) bz_apply_filters('post_author_note_enabled', false, $post);
    $authorNoteRaw = trim((string) (($post['xfields']['author_note'] ?? '') !== '' ? $post['xfields']['author_note'] : ($post['author_note'] ?? '')));
    $authorNote = $authorNoteEnabled ? $authorNoteRaw : '';
    $modStatus = (string) ($post['moderation_status'] ?? 'approved');
    $commentsNum = (int) ($post['comments'] ?? 0);

    // Ссылочные блоки CuteNews/Strawberry
    $tpl = bz_tpl_block($tpl, 'full-link', true, '<a href="' . bz_e($postUrl) . '">', '</a>');
    $tpl = bz_tpl_block($tpl, 'com-link', true, '<a href="' . bz_e($postUrl . '#comments') . '">', '</a>');
    $tpl = bz_tpl_block($tpl, 'print-link', true, '<a href="' . bz_e($printUrl) . '" target="_blank" rel="noopener">', '</a>');

    // Условные блоки Foxberry
    $tpl = bz_tpl_block($tpl, 'author-note', $authorNote !== '');
    $tpl = bz_tpl_block($tpl, 'source', $hasSource);
    $tpl = bz_tpl_block($tpl, 'source-url', $sourceUrl !== '');
    $tpl = bz_tpl_block($tpl, 'tags', !empty($tagsList));
    $tpl = bz_tpl_block($tpl, 'category', $catName !== '');
    $tpl = bz_tpl_block($tpl, 'has-full', $hasFull);

    // xfields: {xfield:key}
    $xfields = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    $tpl = (string) preg_replace_callback('/\{xfield:([a-zA-Z0-9_\-]+)\}/', function (array $m) use ($xfields): string {
        return bz_e($xfields[$m[1]] ?? '');
    }, $tpl);

    $vars = array_merge([
        '{id}'                => (string) $id,
        '{title}'             => bz_e($post['title'] ?? bz_t('post.untitled')),
        '{short-story}'       => $shortStory,
        '{full-story}'        => $hasFull ? $fullStory : $shortStory,
        '{date}'              => bz_e(bz_format_date($post['date'] ?? 0)),
        '{date-iso}'          => bz_e(bz_format_date($post['date'] ?? 0, 'Y-m-d')),
        '{year}'              => bz_e(bz_format_date($post['date'] ?? 0, 'Y')),
        '{author}'            => bz_e($post['author'] ?? 'admin'),
        '{category}'          => bz_e($catName),
        '{category-id}'       => bz_e($catId),
        '{category-url}'      => bz_e(bz_url('index.php', ['category' => $catId])),
        '{comments-num}'      => (string) $commentsNum,
        '{views}'             => (string) ((int) ($post['views'] ?? 0)),
        '{url}'               => bz_e($postUrl),
        '{avatar}'            => bz_e($post['avatar'] ?? ''),
        '{source}'            => bz_e($sourceLabel),
        '{source-key}'        => bz_e($sourceKey),
        '{source-url}'        => bz_e($sourceUrl),
        '{source-link}'       => $sourceLink,
        '{tags}'              => $tagsHtml,
        '{tags-raw}'          => bz_e(implode(', ', $tagsList)),
        '{author-note}'       => $postFormat === 'markdown' ? bz_render_markdown($authorNote) : nl2br(bz_e($authorNote)),
        '{moderation-status}' => bz_e($modStatus),
        '{theme-url}'         => bz_e(bz_theme_url($theme)),
    ], $extraVars);

    $tpl = bz_tpl_translate($tpl, $theme);
    return strtr($tpl, $vars);
}

/**
 * Рендерит отдельную страницу (post_type = 'page').
 * Поддерживает опциональный шаблон page.tpl в теме или аккуратный встроенный рендер.
 */
function bz_render_page_tpl(string $theme, array $page, string $commentsHtml = '', string $commentFormHtml = ''): string
{
    $id = (int) ($page['id'] ?? 0);
    $pageUrl = bz_page_url($page);
    $postFormat = (string) ($page['format'] ?? 'html');
    $rawShort = (string) ($page['short_story'] ?? '');
    $rawFull = (string) ($page['full_story'] ?? '');
    $rawContent = trim($rawFull) !== '' ? $rawFull : $rawShort;
    $contentHtml = (string) bz_apply_filters('post_content', bz_format_post_content($rawContent, $postFormat), $page, 'page');
    $allowComments = !empty($page['allow_comments']);
    $hasCommentsBlock = $allowComments && ($commentsHtml !== '' || $commentFormHtml !== '');

    $themePageTpl = themes_directory . '/' . bz_sanitize_theme_slug($theme) . '/page.tpl';
    if (is_file($themePageTpl)) {
        $tpl = (string) file_get_contents($themePageTpl);
        $tpl = bz_tpl_block($tpl, 'comments', $hasCommentsBlock);
        $tpl = bz_tpl_translate($tpl, $theme);
        return strtr($tpl, [
            '{id}'           => (string) $id,
            '{title}'        => bz_e($page['title'] ?? bz_t('post.untitled')),
            '{slug}'         => bz_e((string) ($page['url'] ?? '')),
            '{content}'      => $contentHtml,
            '{date}'         => bz_e(bz_format_date($page['date'] ?? 0)),
            '{date-iso}'     => bz_e(bz_format_date($page['date'] ?? 0, 'Y-m-d')),
            '{author}'       => bz_e($page['author'] ?? 'admin'),
            '{url}'          => bz_e($pageUrl),
            '{views}'        => (string) ((int) ($page['views'] ?? 0)),
            '{comments-num}' => (string) ((int) ($page['comments'] ?? 0)),
            '{comments}'     => $allowComments ? $commentsHtml : '',
            '{comment-form}' => $allowComments ? $commentFormHtml : '',
            '{theme-url}'    => bz_e(bz_theme_url($theme)),
        ]);
    }

    $html = '<article class="bz-post bz-post-full bz-page">'
        . '<header class="bz-post-head">'
        . '<h1 class="bz-post-title">' . bz_e($page['title'] ?? bz_t('post.untitled')) . '</h1>'
        . '</header>'
        . '<div class="bz-post-body">' . $contentHtml . '</div>'
        . '</article>';

    if ($hasCommentsBlock) {
        $html .= '<section class="bz-comments-section" id="comments">'
            . $commentsHtml
            . $commentFormHtml
            . '</section>';
    }

    return $html;
}

/**
 * Возвращает системные мета-теги для <head> (noindex/nofollow + хук плагинов head_html).
 */
function bz_head_meta(): string
{
    $html = '';
    if (function_exists('bz_is_noindex_active') && bz_is_noindex_active()) {
        $html = '<meta name="robots" content="noindex, nofollow">';
    }
    if (function_exists('bz_apply_filters')) {
        $html = (string) bz_apply_filters('head_html', $html);
    }
    return trim($html);
}

function bz_render_layout(string $theme, array $vars): string
{
    $tpl = bz_load_tpl($theme, 'layout.tpl');
    $themeUrl = bz_theme_url($theme);

    $sysHead = bz_head_meta();
    $customHead = (string) ($vars['{head}'] ?? '');
    $mergedHead = trim($sysHead . ($sysHead !== '' && $customHead !== '' ? "\n    " : '') . $customHead);
    $vars['{head}'] = $mergedHead;

    $activePageSlug = (string) ($vars['__active_page_slug'] ?? '');
    $isHomeActive = !empty($vars['__is_home_active']);
    unset($vars['__active_page_slug'], $vars['__is_home_active']);

    $localeMeta = function_exists('bz_locale_meta') ? bz_locale_meta() : ['html_lang' => 'ru', 'dir' => 'ltr'];
    $defaults = [
        '{lang}'             => bz_e($localeMeta['html_lang']),
        '{dir}'              => bz_e($localeMeta['dir']),
        '{site-title}'       => bz_e(bz_config('site_title', 'Foxberry')),
        '{site-subtitle}'    => bz_e(bz_config('site_subtitle', '')),
        '{site-description}' => bz_e(bz_config('site_description', '')),
        '{page-title}'       => bz_e(bz_config('site_title', 'Foxberry')),
        '{theme-name}'       => bz_e($theme),
        '{theme-url}'        => bz_e($themeUrl),
        '{base-url}'         => bz_e(bz_url('index.php')),
        '{site-nav}'         => function_exists('bz_render_site_nav') ? bz_render_site_nav($activePageSlug, '', $isHomeActive, true) : '',
        '{site-nav-li}'      => function_exists('bz_render_site_nav_li') ? bz_render_site_nav_li($activePageSlug, $isHomeActive, true) : '',
        '{pages-nav}'        => function_exists('bz_render_pages_nav') ? bz_render_pages_nav($activePageSlug) : '',
        '{pages-nav-li}'     => function_exists('bz_render_pages_nav') ? bz_render_pages_nav_li($activePageSlug) : '',
        '{rss-url}'          => bz_e(bz_url('rss.php')),
        '{admin-url}'        => bz_e(bz_url('admin.php')),
        '{head}'             => $mergedHead,
        '{content}'          => '',
        '{sidebar}'          => '',
        '{footer}'           => '&copy; ' . date('Y') . ' ' . bz_e(bz_config('site_title', 'Foxberry')),
        '{powered-by}'       => 'Powered by <a href="https://mitya.su/foxberry/" rel="noopener">Foxberry</a> (fork of Strawberry 1.1.3 / CuteNews.RU, GPLv2)',
    ];

    $hasHeadTag = str_contains($tpl, '{head}');
    $tpl = bz_tpl_translate($tpl, $theme);
    if (function_exists('bz_render_site_nav') && str_contains($tpl, '{site-nav:')) {
        $tpl = (string) preg_replace_callback('/\{site-nav:([a-zA-Z0-9_\-\s]+)\}/', static function (array $m) use ($activePageSlug, $isHomeActive): string {
            return bz_render_site_nav($activePageSlug, trim($m[1]), $isHomeActive, true);
        }, $tpl);
    }
    if (function_exists('bz_render_pages_nav') && str_contains($tpl, '{pages-nav:')) {
        $tpl = (string) preg_replace_callback('/\{pages-nav:([a-zA-Z0-9_\-\s]+)\}/', static function (array $m) use ($activePageSlug): string {
            return bz_render_pages_nav($activePageSlug, trim($m[1]));
        }, $tpl);
    }
    $html = strtr($tpl, array_merge($defaults, $vars));

    // Фолбэк: только если в layout.tpl темы нет тега {head}, инжектируем $sysHead перед </head>
    if (!$hasHeadTag && $sysHead !== '' && stripos($html, '</head>') !== false) {
        $html = (string) preg_replace_callback('#</head>#i', static fn(): string => "    " . $sysHead . "\n</head>", $html, 1);
    }

    return $html;
}

/**
 * Рендерит содержимое страницы 404 (поддерживает 404.tpl темы или встроенный шаблон с лисой Foxberry).
 */
function bz_render_404_content(string $theme, string $reason = ''): string
{
    $homeUrl = bz_url('index.php');
    $imgUrl = bz_url('assets/foxberry-404.jpg');
    $reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $searchForm = '<form class="bz-search-form" method="get" action="' . bz_e(bz_url('index.php')) . '" style="display:flex;gap:.5rem;justify-content:center;max-width:380px;margin:1rem auto 0;">'
        . '<input type="search" name="q" placeholder="' . bz_e_t('search.placeholder') . '" style="flex:1;padding:.5rem .75rem;border:1px solid #d5cfc4;border-radius:6px;">'
        . '<button type="submit" style="padding:.5rem 1rem;background:#c84b31;color:#fff;border:0;border-radius:6px;cursor:pointer;font-weight:600;">' . bz_e_t('search.submit') . '</button>'
        . '</form>';

    $themeFile = themes_directory . '/' . bz_sanitize_theme_slug($theme) . '/404.tpl';
    if (is_file($themeFile)) {
        $tpl = bz_tpl_translate((string) file_get_contents($themeFile), $theme);
        return strtr($tpl, [
            '{home-url}'    => bz_e($homeUrl),
            '{404-image}'   => bz_e($imgUrl),
            '{search-form}' => $searchForm,
            '{request-uri}' => bz_e($reqUri),
            '{reason}'      => bz_e($reason),
            '{theme-url}'   => bz_e(bz_theme_url($theme)),
        ]);
    }

    $subtitle = $reason !== '' ? $reason : bz_t('error.404_subtitle');
    return '<div class="bz-empty bz-404" style="text-align:center;padding:2rem 1rem;">'
        . '<img src="' . bz_e($imgUrl) . '" alt="404 — Foxberry" style="max-width:280px;width:100%;height:auto;border-radius:12px;margin:0 auto 1.25rem;display:block;">'
        . '<h2 style="margin:0 0 .5rem;font-size:1.75rem;">' . bz_e_t('error.404_heading') . '</h2>'
        . '<p style="color:#645d54;max-width:460px;margin:0 auto 1rem;">' . bz_e($subtitle) . '</p>'
        . $searchForm
        . '<p style="margin-top:1.25rem;"><a href="' . bz_e($homeUrl) . '" style="color:#c84b31;font-weight:600;text-decoration:none;">&larr; ' . bz_e_t('nav.back_home') . '</a></p>'
        . '</div>';
}
