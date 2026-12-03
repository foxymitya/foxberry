<section class="ri-widget" id="archive-tags">
    <h3 class="ri-widget-title">{t:ri.tab_tags}</h3>
    <div class="ri-widget-body">
        {tags-cloud}
    </div>
</section>

<section class="ri-widget">
    <h3 class="ri-widget-title">{t:ri.about_archive}</h3>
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
            {t:ri.posts_in_archive}: <strong>{stats-posts}</strong>.<br>
            {t:sidebar.stats_comments}: <strong>{stats-comments}</strong>.
        </p>
    </div>
</section>

<section class="ri-widget" id="archive-search">
    <h3 class="ri-widget-title">{t:sidebar.search}</h3>
    <div class="ri-widget-body">
        {search-form}
    </div>
</section>

<section class="ri-widget" id="archive-sources">
    <h3 class="ri-widget-title">{t:sidebar.sources}</h3>
    <div class="ri-widget-body">
        {sources-list}
    </div>
</section>

<section class="ri-widget">
    <h3 class="ri-widget-title">{t:ri.links_banners}</h3>
    <div class="ri-widget-body">
        <div class="ri-px88-grid">
            <a class="ri-px88 ri-px88-sage" href="{base-url}" title="Foxberry Engine">
                <span class="ri-px88-ico">
                    <svg width="14" height="14" viewBox="0 0 8 8" shape-rendering="crispEdges" aria-hidden="true">
                        <rect x="3" y="1" width="2" height="1" fill="#f7f4ec"/>
                        <rect x="2" y="2" width="4" height="1" fill="#f7f4ec"/>
                        <rect x="1" y="3" width="6" height="4" fill="#d9e4db"/>
                        <rect x="3" y="5" width="2" height="2" fill="#5e7364"/>
                    </svg>
                </span>
                <span class="ri-px88-txt"><strong>FOX</strong><span>BERRY</span></span>
            </a>
            <a class="ri-px88 ri-px88-sakura" href="{rss-url}" title="RSS 2.0 Feed">
                <span class="ri-px88-ico">
                    <svg width="14" height="14" viewBox="0 0 8 8" shape-rendering="crispEdges" aria-hidden="true">
                        <rect x="1" y="6" width="1" height="1" fill="#fff7f5"/>
                        <rect x="1" y="4" width="2" height="1" fill="#fff7f5"/>
                        <rect x="3" y="5" width="1" height="2" fill="#fff7f5"/>
                        <rect x="1" y="2" width="4" height="1" fill="#fff7f5"/>
                        <rect x="5" y="3" width="1" height="4" fill="#fff7f5"/>
                    </svg>
                </span>
                <span class="ri-px88-txt"><strong>RSS 2.0</strong><span>SYNDICATE</span></span>
            </a>
            <a class="ri-px88 ri-px88-olive" href="{admin-url}" title="Панель управления">
                <span class="ri-px88-ico">
                    <svg width="14" height="14" viewBox="0 0 8 8" shape-rendering="crispEdges" aria-hidden="true">
                        <rect x="1" y="1" width="6" height="6" fill="#eef2e6"/>
                        <rect x="2" y="2" width="4" height="1" fill="#5d6e4e"/>
                        <rect x="2" y="4" width="3" height="1" fill="#5d6e4e"/>
                        <rect x="2" y="5" width="2" height="1" fill="#899c78"/>
                    </svg>
                </span>
                <span class="ri-px88-txt"><strong>ADMIN</strong><span>PANEL</span></span>
            </a>
            <span class="ri-px88 ri-px88-cream" title="Retro Ikigai Theme">
                <span class="ri-px88-ico">
                    <svg width="14" height="14" viewBox="0 0 8 8" shape-rendering="crispEdges" aria-hidden="true">
                        <rect x="3" y="1" width="2" height="2" fill="#d9939a"/>
                        <rect x="1" y="3" width="2" height="2" fill="#d9939a"/>
                        <rect x="5" y="3" width="2" height="2" fill="#d9939a"/>
                        <rect x="3" y="5" width="2" height="2" fill="#d9939a"/>
                        <rect x="3" y="3" width="2" height="2" fill="#f7e5b7"/>
                    </svg>
                </span>
                <span class="ri-px88-txt"><strong>RETRO</strong><span>IKIGAI</span></span>
            </span>
        </div>
        <div class="ri-px88-counter-wrap">
            <div class="ri-px88-counter" title="Статистика архива">
                <span class="ri-px88-c-head">ARCHIVE</span>
                <span class="ri-px88-c-lcd">{stats-posts} / {stats-comments}</span>
            </div>
        </div>
    </div>
</section>

<section class="ri-widget">
    <h3 class="ri-widget-title">{t:sidebar.years}</h3>
    <div class="ri-widget-body">
        {years-archive}
    </div>
</section>

<section class="ri-widget">
    <h3 class="ri-widget-title">{t:sidebar.categories}</h3>
    <div class="ri-widget-body">
        {categories-list}
    </div>
</section>
