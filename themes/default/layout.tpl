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
<body>
<header class="bz-header">
    <div class="bz-container bz-header-inner">
        <div>
            <h1 class="bz-site-title"><a href="{base-url}">{site-title}</a></h1>
            <p class="bz-site-subtitle">{site-subtitle}</p>
        </div>
        <nav class="bz-top-nav" aria-label="{t:nav.main_sections}">
            {site-nav}
        </nav>
    </div>
</header>

<div class="bz-container bz-layout">
    <main class="bz-main">
        {content}
    </main>
    <aside class="bz-sidebar">
        {sidebar}
    </aside>
</div>

<footer class="bz-footer">
    <div class="bz-container bz-footer-inner">
        <div>{footer}</div>
        <div class="bz-service-links" aria-label="{t:nav.service_links}">
            <a class="bz-rss-link" href="{rss-url}">RSS</a>
            <span aria-hidden="true">&middot;</span>
            <a class="bz-admin-link" href="{admin-url}">{t:nav.admin}</a>
        </div>
        <div class="bz-powered">{powered-by}</div>
    </div>
</footer>
</body>
</html>
