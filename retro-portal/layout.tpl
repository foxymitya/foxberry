<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{site-description}">
    <title>{page-title}</title>
    <link rel="alternate" type="application/rss+xml" title="{site-title} RSS" href="{rss-url}">
    <link rel="stylesheet" href="{theme-url}/style.css">
    {head}
</head>
<body class="rp-body theme-{theme-name}">
<div class="rp-topbar">
    <div class="rp-container rp-topbar-inner">
        <div><strong>{site-title}</strong> :: archive :: index.php</div>
        <div class="rp-topbar-links">
            <a href="{base-url}">[index]</a>
            <a href="{rss-url}">[rss 2.0]</a>
            <a href="{admin-url}">[admin]</a>
        </div>
    </div>
</div>

<header class="rp-header">
    <div class="rp-container">
        <div class="rp-brand-row">
            <div class="rp-logo">
                <a class="rp-logo-emblem" href="{base-url}" aria-label="{site-title}">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="2" stroke="currentColor" stroke-width="2"/>
                        <path d="M3 9H21" stroke="currentColor" stroke-width="2"/>
                        <path d="M7 13H12M7 16H15" stroke="currentColor" stroke-width="2" stroke-linecap="square"/>
                    </svg>
                </a>
                <div>
                    <h1 class="rp-site-title"><a href="{base-url}">{site-title}</a></h1>
                    <p class="rp-site-subtitle">{site-subtitle}</p>
                </div>
            </div>
            <div class="rp-status-box">
                <span class="rp-status-led" aria-hidden="true"></span>ARCHIVE_ONLINE
            </div>
        </div>

        <nav class="rp-nav" aria-label="Основная навигация">
            <a class="rp-nav-item rp-nav-home" href="{base-url}">Лента записей</a>
            {pages-nav:rp-nav-item}
            <a class="rp-nav-item" href="{rss-url}">RSS-поток</a>
            <a class="rp-nav-item" href="{admin-url}">Управление</a>
        </nav>
    </div>
</header>

<div class="rp-container rp-wrap">
    <div class="rp-grid">
        <main class="rp-main">
            {content}
        </main>
        <aside class="rp-sidebar">
            {sidebar}
        </aside>
    </div>

    <footer class="rp-footer">
        <div>{footer}</div>
        <div class="rp-powered">{powered-by}</div>
    </footer>
</div>

<script src="{theme-url}/assets/script.js" defer></script>
</body>
</html>
