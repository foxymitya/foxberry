<!DOCTYPE html>
<html lang="{lang}" dir="{dir}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{site-description}">
    <title>{page-title}</title>
    <link rel="alternate" type="application/rss+xml" title="{site-title} RSS" href="{rss-url}">
    <link rel="stylesheet" href="{theme-url}/style.css">
    {head}
</head>
<body class="ri-body theme-{theme-name}">

<!-- Декоративная ветка сакуры слева (чистый inline SVG) -->
<div class="ri-bg-sakura" aria-hidden="true">
    <svg viewBox="0 0 220 340" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M-10 250 C45 210, 95 175, 165 130 M58 198 C82 150, 102 125, 130 92 M95 170 C130 165, 165 172, 200 162" stroke="#6c5246" stroke-width="5" stroke-linecap="round"/>
        <path d="M25 225 C45 190, 62 170, 82 145 M120 156 C145 130, 168 115, 195 102" stroke="#7d6154" stroke-width="2.5" stroke-linecap="round"/>
        <g fill="#f0b6ba" stroke="#c8838a" stroke-width="1">
            <circle cx="82" cy="142" r="9"/><circle cx="94" cy="136" r="8"/><circle cx="88" cy="150" r="8"/>
            <circle cx="132" cy="90" r="10"/><circle cx="144" cy="86" r="8"/><circle cx="138" cy="99" r="8"/>
            <circle cx="166" cy="128" r="10"/><circle cx="177" cy="122" r="8"/><circle cx="171" cy="137" r="8"/>
            <circle cx="198" cy="162" r="8"/><circle cx="206" cy="156" r="7"/>
            <circle cx="48" cy="186" r="8"/><circle cx="58" cy="180" r="7"/>
        </g>
        <g fill="#d97f8a">
            <circle cx="88" cy="142" r="2.5"/><circle cx="138" cy="92" r="2.5"/><circle cx="171" cy="129" r="2.5"/><circle cx="53" cy="183" r="2"/>
        </g>
    </svg>
</div>

<!-- Декоративный бамбук и водяной знак справа (чистый inline SVG) -->
<div class="ri-bg-bamboo" aria-hidden="true">
    <svg viewBox="0 0 180 620" fill="none" xmlns="http://www.w3.org/2000/svg">
        <g opacity="0.22" fill="#4f6155" font-family="serif" font-size="38">
            <text x="26" y="72">生</text>
            <text x="26" y="116">甲</text>
            <text x="26" y="160">斐</text>
        </g>
        <!-- Стебли бамбука -->
        <g stroke="#6c8266" stroke-width="10" stroke-linecap="butt">
            <line x1="125" y1="160" x2="125" y2="620"/>
            <line x1="152" y1="210" x2="152" y2="620" stroke="#7b9174" stroke-width="8"/>
        </g>
        <g stroke="#4e6249" stroke-width="2">
            <line x1="118" y1="220" x2="132" y2="220"/><line x1="118" y1="300" x2="132" y2="300"/>
            <line x1="118" y1="380" x2="132" y2="380"/><line x1="118" y1="460" x2="132" y2="460"/>
            <line x1="118" y1="540" x2="132" y2="540"/>
            <line x1="146" y1="270" x2="158" y2="270"/><line x1="146" y1="350" x2="158" y2="350"/>
            <line x1="146" y1="430" x2="158" y2="430"/><line x1="146" y1="510" x2="158" y2="510"/>
        </g>
        <!-- Листья бамбука -->
        <g fill="#738b6b" opacity="0.85">
            <path d="M122 218 C92 204, 72 214, 56 232 C80 228, 102 224, 122 222 Z"/>
            <path d="M122 222 C96 228, 78 242, 66 262 C88 250, 106 238, 122 225 Z"/>
            <path d="M122 300 C88 288, 64 294, 46 310 C74 306, 98 304, 122 303 Z"/>
            <path d="M148 270 C118 252, 98 256, 82 268 C106 268, 128 270, 148 273 Z"/>
            <path d="M122 460 C92 448, 70 456, 54 472 C80 468, 102 465, 122 463 Z"/>
        </g>
    </svg>
</div>

<div class="ri-page-wrap">
    <div class="ri-window">
        <!-- Шалфейная шапка с пиксельным домиком и вкладками -->
        <header class="ri-header">
            <div class="ri-header-sparkle" aria-hidden="true"></div>
            <div class="ri-brand-row">
                <div class="ri-brand-text">
                    <h1 class="ri-site-title"><a href="{base-url}">{site-title}</a></h1>
                    <p class="ri-site-subtitle">{site-subtitle}</p>
                </div>
                <!-- Пиксельный домик (inline SVG) -->
                <a class="ri-pixel-house" href="{base-url}" title="{site-title}" aria-label="{t:ri.tab_home}">
                    <svg width="46" height="42" viewBox="0 0 16 14" shape-rendering="crispEdges" xmlns="http://www.w3.org/2000/svg">
                        <rect x="7" y="1" width="2" height="1" fill="#8c5848"/>
                        <rect x="5" y="2" width="6" height="1" fill="#9c6452"/>
                        <rect x="3" y="3" width="10" height="1" fill="#8c5848"/>
                        <rect x="2" y="4" width="12" height="1" fill="#7c4c3d"/>
                        <rect x="1" y="5" width="14" height="1" fill="#6b4033"/>
                        <rect x="11" y="2" width="2" height="2" fill="#b47b68"/>
                        <rect x="3" y="6" width="10" height="7" fill="#f3ead9"/>
                        <rect x="3" y="6" width="1" height="7" fill="#d7cbb5"/>
                        <rect x="12" y="6" width="1" height="7" fill="#d7cbb5"/>
                        <rect x="7" y="8" width="2" height="5" fill="#8b6650"/>
                        <rect x="4" y="8" width="2" height="2" fill="#8db2a2"/>
                        <rect x="10" y="8" width="2" height="2" fill="#8db2a2"/>
                        <rect x="1" y="12" width="2" height="2" fill="#749470"/>
                        <rect x="13" y="12" width="2" height="2" fill="#749470"/>
                        <rect x="2" y="11" width="1" height="1" fill="#e89fa6"/>
                        <rect x="13" y="11" width="1" height="1" fill="#e89fa6"/>
                    </svg>
                </a>
            </div>

            <nav class="ri-tabs" aria-label="{t:nav.main_sections}">
                <a class="ri-tab is-active" href="{base-url}">{t:ri.tab_home}</a>
                {pages-nav:ri-tab}
                <a class="ri-tab" href="{base-url}#archive-sources">{t:ri.tab_sources}</a>
                <a class="ri-tab" href="{base-url}#archive-tags">{t:ri.tab_tags}</a>
                <a class="ri-tab" href="{rss-url}">{t:ri.tab_rss}</a>
                <a class="ri-tab" href="{admin-url}">{t:ri.tab_admin}</a>
            </nav>
        </header>

        <!-- Основная кремовая область: левые закладки + лента + сайдбар -->
        <div class="ri-body-shell">
            <aside class="ri-bookmark-rail" aria-label="{t:ri.rail_aria}"
                data-fav-add="{t:ri.fav_add}"
                data-fav-remove="{t:ri.fav_remove}"
                data-show-all="{t:ri.show_all}"
                data-fav-count-prefix="{t:ri.fav_count_prefix}"
                data-fav-empty="{t:ri.fav_empty}"
                data-notes-count-prefix="{t:ri.notes_count_prefix}"
                data-notes-empty="{t:ri.notes_empty}"
                data-toast-fav-add="{t:ri.toast_fav_add}"
                data-toast-fav-remove="{t:ri.toast_fav_remove}"
                data-toast-no-note="{t:ri.toast_no_note}">
                <button type="button" class="ri-rail-tab" data-ri-action="favorites" data-tooltip="{t:ri.rail_favorites}" title="{t:ri.rail_favorites}" aria-pressed="false">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="#c47a74" aria-hidden="true"><path d="M8 14s-5.5-3.4-5.5-7.4C2.5 4.4 4.1 3 6 3c1.1 0 2 .6 2 1.4C8 3.6 8.9 3 10 3c1.9 0 3.5 1.4 3.5 3.6C13.5 10.6 8 14 8 14z"/></svg>
                    <span class="ri-rail-badge" data-ri-fav-count hidden>0</span>
                </button>
                <button type="button" class="ri-rail-tab" data-ri-action="notes" data-tooltip="{t:ri.rail_notes}" title="{t:ri.rail_notes}" aria-pressed="false">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="#8c544e" stroke-width="1.4" aria-hidden="true"><path d="M12.5 2.5l1 1-7.5 7.5-2.5.7.7-2.5z"/><path d="M2.5 13.5h11"/></svg>
                </button>
                <button type="button" class="ri-rail-tab" data-ri-action="search" data-tooltip="{t:ri.rail_search}" title="{t:ri.rail_search}">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="#4f6154" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="M10.5 10.5L14 14"/></svg>
                </button>
                <button type="button" class="ri-rail-tab" data-ri-action="random" data-tooltip="{t:ri.rail_random}" title="{t:ri.rail_random}">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="#4f6154" stroke-width="1.3" aria-hidden="true"><rect x="2.2" y="2.2" width="11.6" height="11.6" rx="2"/><circle cx="5.6" cy="5.6" r="1" fill="#4f6154"/><circle cx="10.4" cy="10.4" r="1" fill="#4f6154"/><circle cx="8" cy="8" r="1" fill="#4f6154"/></svg>
                </button>
                <a class="ri-rail-tab" href="{rss-url}" data-tooltip="RSS 2.0" title="RSS 2.0">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="#637b69" aria-hidden="true"><circle cx="3.5" cy="12.5" r="1.5"/><path d="M2 7.5a6.5 6.5 0 0 1 6.5 6.5h2A8.5 8.5 0 0 0 2 5.5v2z"/><path d="M2 3a11 11 0 0 1 11 11h2A13 13 0 0 0 2 1v2z"/></svg>
                </a>
                <button type="button" class="ri-rail-tab" data-ri-action="top" data-tooltip="{t:ri.rail_top}" title="{t:ri.rail_top}">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="#4f6154" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 13V3"/><path d="M4 7l4-4 4 4"/></svg>
                </button>
            </aside>

            <div class="ri-grid">
                <main class="ri-main">
                    {content}
                </main>
                <aside class="ri-sidebar">
                    {sidebar}
                    <div class="ri-sidebar-twig" aria-hidden="true">
                        <svg width="56" height="36" viewBox="0 0 56 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M8 34 C18 24, 30 16, 48 6" stroke="#768772" stroke-width="1.6" stroke-linecap="round"/>
                            <ellipse cx="22" cy="19" rx="5" ry="2.4" transform="rotate(-35 22 19)" fill="#899c84"/>
                            <ellipse cx="32" cy="21" rx="5" ry="2.4" transform="rotate(20 32 21)" fill="#7d9178"/>
                            <ellipse cx="36" cy="12" rx="4.5" ry="2.2" transform="rotate(-40 36 12)" fill="#8ea389"/>
                            <ellipse cx="45" cy="13" rx="4" ry="2" transform="rotate(15 45 13)" fill="#7d9178"/>
                        </svg>
                    </div>
                </aside>
            </div>
        </div>
    </div>

    <!-- Ретро-подвал под окном -->
    <footer class="ri-footer">
        <div class="ri-footer-badges">
            <span class="ri-mini-twig" aria-hidden="true">&#10047;</span>
            <a class="ri-micro-btn" href="{base-url}">88&times;31</a>
            <a class="ri-micro-btn" href="{rss-url}">RSS 2.0</a>
            <span class="ri-micro-btn">valid XHTML</span>
            <span class="ri-micro-btn ri-micro-btn-warm">valid CSS</span>
            <span class="ri-micro-btn ri-micro-btn-warm">best viewed at 1024&times;768</span>
            <span class="ri-mini-twig" aria-hidden="true">&#10047;</span>
        </div>
        <div class="ri-footer-meta">
            <div>{footer}</div>
            <div class="ri-powered">{powered-by}</div>
        </div>
    </footer>
</div>

<script src="{theme-url}/assets/script.js" defer></script>
</body>
</html>
