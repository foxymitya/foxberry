<?php
/**
 * Foxberry — выборка и рендер постов и сайдбара.
 * Переосмыслено на базе inc/show.news.php из Strawberry 1.1.3 (GPLv2).
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

/**
 * Загружает категории в виде словаря [id => row].
 */
function bz_get_categories_map(): array
{
    global $sql;
    $rows = $sql->select(['table' => 'categories', 'orderby' => ['id', 'ASC']]);
    $map = [];
    foreach ($rows as $row) {
        $map[(string) ($row['id'] ?? '')] = $row;
    }
    return $map;
}

/**
 * Присоединяет тексты short/full из таблицы story к массиву постов news.
 */
function bz_attach_stories(array $posts): array
{
    global $sql;
    if (empty($posts)) {
        return [];
    }
    $stories = $sql->select(['table' => 'story']);
    $storyMap = [];
    foreach ($stories as $st) {
        $storyMap[(int) ($st['post_id'] ?? 0)] = $st;
    }
    foreach ($posts as &$post) {
        $pid = (int) ($post['id'] ?? 0);
        $post['short_story'] = (string) ($storyMap[$pid]['short'] ?? '');
        $post['full_story']  = (string) ($storyMap[$pid]['full'] ?? '');
    }
    unset($post);
    return $posts;
}

/**
 * Возвращает отфильтрованные посты + метаданные пагинации.
 *
 * @param array{
 *   id?: int,
 *   post_type?: string,
 *   slug?: string,
 *   source?: string,
 *   tag?: string,
 *   category?: string,
 *   year?: int,
 *   q?: string,
 *   page?: int,
 *   per_page?: int,
 *   include_hidden?: bool
 * } $filters
 * @return array{posts: array, total: int, page: int, per_page: int, total_pages: int}
 */
function bz_query_posts(array $filters = []): array
{
    global $sql;

    $includeHidden = (bool) ($filters['include_hidden'] ?? bz_config('show_hidden', false));
    $all = $sql->select([
        'table'   => 'news',
        'orderby' => [['sticky', 'DESC'], ['date', 'DESC'], ['id', 'DESC']],
    ]);

    $all = bz_attach_stories($all);

    $filtered = [];
    $filterId = isset($filters['id']) ? (int) $filters['id'] : 0;
    $filterType = isset($filters['post_type'])
        ? trim((string) $filters['post_type'])
        : ($filterId > 0 ? 'any' : 'post');
    $filterSlug = strtolower(trim((string) ($filters['slug'] ?? '')));
    $filterSource = trim((string) ($filters['source'] ?? ''));
    $filterTag = mb_strtolower(trim((string) ($filters['tag'] ?? '')), 'UTF-8');
    $filterCat = trim((string) ($filters['category'] ?? ''));
    $filterYear = isset($filters['year']) ? (int) $filters['year'] : 0;
    $filterQuery = mb_strtolower(trim((string) ($filters['q'] ?? '')), 'UTF-8');

    $now = time();
    foreach ($all as $post) {
        if (!$includeHidden && !bz_is_post_publicly_visible($post, $now)) {
            continue;
        }
        if ($filterType === 'page' && !bz_is_page($post)) {
            continue;
        }
        if ($filterType === 'post' && bz_is_page($post)) {
            continue;
        }
        if ($filterId > 0 && (int) ($post['id'] ?? 0) !== $filterId) {
            continue;
        }
        if ($filterSlug !== '' && strtolower(trim((string) ($post['url'] ?? ''))) !== $filterSlug) {
            continue;
        }
        if ($filterSource !== '' && (string) ($post['source'] ?? 'manual') !== $filterSource) {
            continue;
        }
        if ($filterCat !== '' && (string) ($post['category'] ?? '') !== $filterCat) {
            continue;
        }
        if ($filterYear > 0) {
            $postYear = (int) date('Y', (int) ($post['date'] ?? 0));
            if ($postYear !== $filterYear) {
                continue;
            }
        }
        if ($filterTag !== '') {
            $tags = array_map(fn($t) => mb_strtolower($t, 'UTF-8'), bz_parse_tags($post['tags'] ?? []));
            if (!in_array($filterTag, $tags, true)) {
                continue;
            }
        }
        if ($filterQuery !== '') {
            $haystack = mb_strtolower(
                ($post['title'] ?? '') . ' ' .
                strip_tags($post['short_story'] ?? '') . ' ' .
                strip_tags($post['full_story'] ?? '') . ' ' .
                ($post['author_note'] ?? '') . ' ' .
                implode(' ', bz_parse_tags($post['tags'] ?? [])),
                'UTF-8'
            );
            if (!str_contains($haystack, $filterQuery)) {
                continue;
            }
        }
        $filtered[] = $post;
    }

    $total = count($filtered);
    $perPage = max(1, (int) ($filters['per_page'] ?? bz_config('posts_per_page', 10)));
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($totalPages, (int) ($filters['page'] ?? 1)));
    $offset = ($page - 1) * $perPage;

    return [
        'posts'       => array_slice($filtered, $offset, $perPage),
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => $totalPages,
    ];
}

/**
 * Рендерит боковую панель темы (sidebar.tpl).
 */
function bz_render_sidebar(string $theme, array $activeFilters = []): string
{
    global $sql;

    $tpl = bz_load_tpl($theme, 'sidebar.tpl');
    if ($tpl === '') {
        return '';
    }

    $includeHidden = (bool) bz_config('show_hidden', false);
    $cacheKey = 'sidebar_agg:' . $theme . ':' . bz_base_url() . ':' . ($includeHidden ? '1' : '0');
    $nextSched = $includeHidden ? null : bz_next_scheduled_timestamp();

    $agg = bz_cache_remember($cacheKey, null, function () use ($sql, $includeHidden): array {
        $allNews = $sql->select(['table' => 'news']);
        $now = time();
        $visibleNews = array_values(array_filter($allNews, function (array $p) use ($includeHidden, $now): bool {
            if (bz_is_page($p)) {
                return false;
            }
            if ($includeHidden) {
                return true;
            }
            return bz_is_post_publicly_visible($p, $now);
        }));

        $sourceCounts = [];
        $tagCounts = [];
        $yearCounts = [];

        foreach ($visibleNews as $p) {
            $src = trim((string) ($p['source'] ?? ''));
            if ($src !== '') {
                $sourceCounts[$src] = ($sourceCounts[$src] ?? 0) + 1;
            }

            foreach (bz_parse_tags($p['tags'] ?? []) as $t) {
                $tagCounts[$t] = ($tagCounts[$t] ?? 0) + 1;
            }

            $ts = (int) ($p['date'] ?? 0);
            if ($ts > 0) {
                $y = date('Y', $ts);
                $yearCounts[$y] = ($yearCounts[$y] ?? 0) + 1;
            }
        }

        arsort($sourceCounts);
        arsort($tagCounts);
        krsort($yearCounts);

        return [
            'visible_count'  => count($visibleNews),
            'source_counts'  => $sourceCounts,
            'tag_counts'     => $tagCounts,
            'year_counts'    => $yearCounts,
            'categories'     => bz_get_categories_map(),
            'comments_count' => $sql->table_count('comments'),
        ];
    }, $nextSched);

    $visibleCount = (int) ($agg['visible_count'] ?? 0);
    $sourceCounts = (array) ($agg['source_counts'] ?? []);
    $tagCounts = (array) ($agg['tag_counts'] ?? []);
    $yearCounts = (array) ($agg['year_counts'] ?? []);
    $cats = (array) ($agg['categories'] ?? []);
    $commentsCount = (int) ($agg['comments_count'] ?? 0);

    // Источники
    $sourcesHtml = '<ul class="bz-list bz-sources-list">';
    $sourcesHtml .= '<li><a href="' . bz_e(bz_url('index.php')) . '">' . bz_e_t('sidebar.all_posts') . ' <span class="bz-count">' . $visibleCount . '</span></a></li>';
    foreach ($sourceCounts as $srcKey => $cnt) {
        $activeCls = (($activeFilters['source'] ?? '') === $srcKey) ? ' class="is-active"' : '';
        $u = bz_e(bz_url('index.php', ['source' => $srcKey]));
        $sourcesHtml .= '<li' . $activeCls . '><a href="' . $u . '">' . bz_e(bz_source_label($srcKey)) . ' <span class="bz-count">' . $cnt . '</span></a></li>';
    }
    $sourcesHtml .= '</ul>';

    // Облако тегов (топ-30)
    $tagsHtml = '<div class="bz-tags-cloud">';
    $topTags = array_slice($tagCounts, 0, 30, true);
    if (empty($topTags)) {
        $tagsHtml .= '<span class="bz-muted">' . bz_e_t('sidebar.no_tags') . '</span>';
    } else {
        foreach ($topTags as $tag => $cnt) {
            $u = bz_e(bz_url('index.php', ['tag' => $tag]));
            $tagsHtml .= '<a class="bz-tag" href="' . $u . '">#' . bz_e($tag) . ' <span>(' . $cnt . ')</span></a> ';
        }
    }
    $tagsHtml .= '</div>';

    // Архив по годам
    $yearsHtml = '<ul class="bz-list bz-years-list">';
    foreach ($yearCounts as $y => $cnt) {
        $activeCls = ((string) ($activeFilters['year'] ?? '') === (string) $y) ? ' class="is-active"' : '';
        $u = bz_e(bz_url('index.php', ['year' => $y]));
        $yearsHtml .= '<li' . $activeCls . '><a href="' . $u . '">' . bz_e($y) . ' <span class="bz-count">' . $cnt . '</span></a></li>';
    }
    $yearsHtml .= '</ul>';

    // Категории
    $catsHtml = '<ul class="bz-list bz-categories-list">';
    if (empty($cats)) {
        $catsHtml .= '<li class="bz-muted">' . bz_e_t('sidebar.no_categories') . '</li>';
    } else {
        foreach ($cats as $cid => $c) {
            $u = bz_e(bz_url('index.php', ['category' => $cid]));
            $catsHtml .= '<li><a href="' . $u . '">' . bz_e($c['name']) . '</a></li>';
        }
    }
    $catsHtml .= '</ul>';

    // Форма поиска
    $qVal = bz_e($activeFilters['q'] ?? '');
    $searchForm = '<form class="bz-search-form" method="get" action="' . bz_e(bz_url('index.php')) . '">'
        . '<input type="search" name="q" value="' . $qVal . '" placeholder="' . bz_e_t('search.placeholder') . '">'
        . '<button type="submit">' . bz_e_t('search.submit') . '</button>'
        . '</form>';

    $tpl = bz_tpl_translate($tpl, $theme);
    return strtr($tpl, [
        '{search-form}'     => $searchForm,
        '{sources-list}'    => $sourcesHtml,
        '{tags-cloud}'      => $tagsHtml,
        '{years-archive}'   => $yearsHtml,
        '{categories-list}' => $catsHtml,
        '{stats-posts}'     => (string) $visibleCount,
        '{stats-comments}'  => (string) $commentsCount,
        '{base-url}'        => bz_e(bz_url('index.php')),
        '{rss-url}'         => bz_e(bz_url('rss.php')),
        '{admin-url}'       => bz_e(bz_url('admin.php')),
    ]);
}

/**
 * Возвращает список публичных отдельных страниц, отмеченных для показа в меню сайта.
 *
 * @return array<int, array<string, mixed>>
 */
function bz_get_nav_pages(): array
{
    global $sql;

    $includeHidden = (bool) bz_config('show_hidden', false);
    $cacheKey = 'nav_pages:' . ($includeHidden ? '1' : '0');

    return bz_cache_remember($cacheKey, null, function () use ($sql, $includeHidden): array {
        $all = $sql->select(['table' => 'news']);
        $now = time();
        $pages = [];
        foreach ($all as $row) {
            if (!bz_is_page($row) || empty($row['show_in_nav'])) {
                continue;
            }
            if (!$includeHidden && !bz_is_post_publicly_visible($row, $now)) {
                continue;
            }
            $pages[] = $row;
        }
        usort($pages, static function (array $a, array $b): int {
            $oa = (int) ($a['nav_order'] ?? 0);
            $ob = (int) ($b['nav_order'] ?? 0);
            if ($oa !== $ob) {
                return $oa <=> $ob;
            }
            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        });
        return $pages;
    });
}

/**
 * Рендерит ссылки на отдельные страницы для вставки в навигацию темы ({pages-nav}).
 */
function bz_render_pages_nav(string $activeSlug = '', string $linkClass = ''): string
{
    $pages = bz_get_nav_pages();
    if (empty($pages)) {
        return '';
    }
    $activeNorm = strtolower(trim($activeSlug));
    $parts = [];
    foreach ($pages as $page) {
        $slug = strtolower(trim((string) ($page['url'] ?? '')));
        $isActive = ($activeNorm !== '' && $slug === $activeNorm);
        $classes = [];
        if ($linkClass !== '') {
            $classes[] = $linkClass;
        } else {
            $classes[] = 'bz-page-link';
        }
        if ($isActive) {
            $classes[] = 'is-active';
        }
        $href = bz_e(bz_page_url($page));
        $title = bz_e($page['title'] ?? bz_t('post.untitled'));
        $aria = $isActive ? ' aria-current="page"' : '';
        $parts[] = '<a class="' . bz_e(implode(' ', $classes)) . '" href="' . $href . '"' . $aria . '>' . $title . '</a>';
    }
    return implode(' ', $parts);
}

/**
 * Рендерит ссылки на отдельные страницы в виде <li><a>...</a></li> ({pages-nav-li}).
 */
function bz_render_pages_nav_li(string $activeSlug = ''): string
{
    $pages = bz_get_nav_pages();
    if (empty($pages)) {
        return '';
    }
    $activeNorm = strtolower(trim($activeSlug));
    $parts = [];
    foreach ($pages as $page) {
        $slug = strtolower(trim((string) ($page['url'] ?? '')));
        $isActive = ($activeNorm !== '' && $slug === $activeNorm);
        $href = bz_e(bz_page_url($page));
        $title = bz_e($page['title'] ?? bz_t('post.untitled'));
        $cls = $isActive ? ' class="is-active"' : '';
        $aria = $isActive ? ' aria-current="page"' : '';
        $parts[] = '<li' . $cls . '><a href="' . $href . '"' . $aria . '>' . $title . '</a></li>';
    }
    return implode('', $parts);
}
