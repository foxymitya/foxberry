<section class="ri-widget" id="archive-tags">
    <h3 class="ri-widget-title">Метки</h3>
    <div class="ri-widget-body">
        {tags-cloud}
    </div>
</section>

<section class="ri-widget">
    <h3 class="ri-widget-title">Об архиве</h3>
    <div class="ri-widget-body ri-about-box">
        <!-- Пиксель-арт аватар (чистый inline SVG) -->
        <div class="ri-pixel-avatar" aria-hidden="true">
            <svg width="76" height="76" viewBox="0 0 16 16" shape-rendering="crispEdges" xmlns="http://www.w3.org/2000/svg">
                <rect width="16" height="16" fill="#9fb2a4"/>
                <rect x="4" y="2" width="8" height="2" fill="#47362b"/>
                <rect x="3" y="3" width="10" height="4" fill="#523e31"/>
                <rect x="4" y="5" width="8" height="4" fill="#f3d5b5"/>
                <rect x="6" y="6" width="1" height="2" fill="#2c2420"/>
                <rect x="9" y="6" width="1" height="2" fill="#2c2420"/>
                <rect x="5" y="8" width="1" height="1" fill="#e3a69c"/>
                <rect x="10" y="8" width="1" height="1" fill="#e3a69c"/>
                <rect x="5" y="9" width="6" height="4" fill="#b45a52"/>
                <rect x="4" y="10" width="1" height="3" fill="#9e4c45"/>
                <rect x="11" y="10" width="1" height="3" fill="#9e4c45"/>
                <rect x="5" y="13" width="2" height="2" fill="#46525c"/>
                <rect x="9" y="13" width="2" height="2" fill="#46525c"/>
            </svg>
        </div>
        <p class="ri-about-text">
            Записей в архиве: <strong>{stats-posts}</strong>.<br>
            Комментариев: <strong>{stats-comments}</strong>.
        </p>
    </div>
</section>

<section class="ri-widget" id="archive-search">
    <h3 class="ri-widget-title">Поиск</h3>
    <div class="ri-widget-body">
        {search-form}
    </div>
</section>

<section class="ri-widget" id="archive-sources">
    <h3 class="ri-widget-title">Источники</h3>
    <div class="ri-widget-body">
        {sources-list}
    </div>
</section>

<section class="ri-widget">
    <h3 class="ri-widget-title">Ссылки и баннеры</h3>
    <div class="ri-widget-body ri-banner-stack">
        <a class="ri-glossy-banner" href="{base-url}">
            <span class="ri-b-ico">&#127793;</span><span>archive life</span>
        </a>
        <a class="ri-glossy-banner" href="{rss-url}">
            <span class="ri-b-ico">&#9786;</span><span>rss 2.0 feed</span>
        </a>
        <a class="ri-glossy-banner" href="{admin-url}">
            <span class="ri-b-ico">&#9998;</span><span>admin panel</span>
        </a>
        <div class="ri-retro-counter" title="Всего записей в архиве">
            <span>&#9733;</span><span>{stats-posts} posts</span>
        </div>
    </div>
</section>

<section class="ri-widget">
    <h3 class="ri-widget-title">Архив по годам</h3>
    <div class="ri-widget-body">
        {years-archive}
    </div>
</section>

<section class="ri-widget">
    <h3 class="ri-widget-title">Категории</h3>
    <div class="ri-widget-body">
        {categories-list}
    </div>
</section>
