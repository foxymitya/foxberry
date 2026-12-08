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
<body class="sm-body theme-{theme-name}">
<div class="sm-shell">
    <div class="sm-sidebar-col">
        <header class="sm-site-header">
            <div class="sm-branding">
                <h1 class="sm-site-title"><a href="{base-url}">{site-title}</a></h1>
                <p class="sm-site-subtitle">{site-subtitle}</p>
            </div>
            <button type="button" class="sm-menu-toggle" data-sm-menu-toggle aria-expanded="false" aria-controls="sm-secondary">
                {t:theme.menu_widgets}
            </button>
        </header>

        <div class="sm-secondary" id="sm-secondary">
            <nav class="sm-quick-links" aria-label="{t:nav.main_sections}">
                {site-nav}
            </nav>

            <aside class="sm-widgets" aria-label="{t:nav.archive_navigation}">
                {sidebar}
            </aside>
        </div>
    </div>

    <div class="sm-content-col">
        <main class="sm-main">
            {content}
        </main>

        <footer class="sm-footer">
            <div>{footer}</div>
            <div class="sm-service-links" aria-label="{t:nav.service_links}">
                <a class="sm-rss-link" href="{rss-url}">RSS</a>
                <span aria-hidden="true">&middot;</span>
                <a href="{admin-url}">{t:nav.admin}</a>
            </div>
            <div class="sm-powered">{powered-by}</div>
        </footer>
    </div>
</div>

<script src="{theme-url}/assets/script.js" defer></script>
</body>
</html>
