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
<body class="fb-body theme-{theme-name}">
<div class="fb-container">
    <header class="fb-header">
        <div class="fb-site-title">
            <h1>
                <a href="{base-url}">
                    <span class="fb-logo-mark" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <rect x="2" y="2" width="20" height="20" fill="#000000"/>
                            <path d="M6 7h12M6 12h9M6 17h12" stroke="#d4d496" stroke-width="2"/>
                            <rect x="16" y="10.5" width="3" height="3" fill="#cc0000"/>
                        </svg>
                    </span>
                    {site-title}
                </a>
            </h1>
            <p class="fb-site-subtitle">{site-subtitle}</p>
        </div>

        <nav class="fb-topmenu" aria-label="Основная навигация">
            <ul>
                <li><a href="{base-url}">Главная</a></li>
                {pages-nav-li}
                <li><a href="#fb-directory">Источники</a></li>
                <li><a href="#fb-directory">Архив</a></li>
                <li><a href="#fb-directory">Метки</a></li>
                <li><a href="{rss-url}">RSS</a></li>
                <li><a href="{admin-url}">Админка</a></li>
            </ul>
        </nav>
    </header>

    <main class="fb-page">
        <div class="fb-feed-banner">
            <a class="fb-xml-badge" href="{rss-url}" title="RSS 2.0">XML</a>
            <span>Последние записи</span>
        </div>

        {content}
    </main>

    <aside class="fb-directory" id="fb-directory" aria-label="Навигация по архиву">
        {sidebar}
    </aside>

    <footer class="fb-footer">
        <hr class="fb-hr">
        <div class="fb-footer-inner">
            <div>{footer}</div>
            <div class="fb-powered">{powered-by}</div>
        </div>
        <hr class="fb-hr">
    </footer>
</div>

<script src="{theme-url}/assets/script.js" defer></script>
</body>
</html>
