<article class="ri-card" id="post-{id}" data-source="{source-key}" data-status="{moderation-status}">
    <header class="ri-card-head">
        <div class="ri-card-title-row">
            <h2 class="ri-card-title">[full-link]{title}[/full-link]</h2>
            <button type="button" class="ri-heart-btn" data-ri-fav="post-{id}" title="Добавить в избранное" aria-label="Добавить в избранное" aria-pressed="false">
                <svg width="15" height="15" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 14s-5.5-3.4-5.5-7.4C2.5 4.4 4.1 3 6 3c1.1 0 2 .6 2 1.4C8 3.6 8.9 3 10 3c1.9 0 3.5 1.4 3.5 3.6C13.5 10.6 8 14 8 14z"/></svg>
            </button>
        </div>
        <div class="ri-card-meta">
            <time datetime="{date-iso}">{date}</time>
            <span class="ri-meta-folder">
                <svg width="12" height="12" viewBox="0 0 16 16" fill="#d9b977" stroke="#99804b" stroke-width="1" aria-hidden="true"><path d="M1.5 4.5h4.2l1.4 1.5h7.4v7h-13z"/></svg>
                [source]<span class="ri-source-pill ri-src-{source-key}">{source}</span>[/source]
                [category]<a class="ri-cat-link" href="{category-url}">{category}</a>[/category]
            </span>
        </div>
    </header>

    <div class="ri-card-body">
        <div class="ri-spoiler" data-ri-spoiler>
            [author-note]
            <div class="ri-spoiler-overlay" data-ri-overlay>
                <div class="ri-postcard">
                    <div class="ri-postcard-head">
                        <span class="ri-sakura-icon" aria-hidden="true">&#10048;</span>
                        <strong>Заметка автора из будущего</strong>
                        <span class="ri-postcard-state" data-ri-state>оригинал скрыт</span>
                    </div>
                    <div class="ri-postcard-text">{author-note}</div>
                    <button type="button" class="ri-pill-btn ri-pill-sakura" data-ri-toggle aria-expanded="false">
                        Всё равно прочитать оригинал (на свой страх и риск)
                    </button>
                </div>
            </div>
            [/author-note]

            <div class="ri-story">
                {short-story}
            </div>
        </div>
    </div>

    <footer class="ri-card-foot">
        <div class="ri-card-actions">
            [has-full]<span class="ri-pill-wrap">[full-link]Читать далее[/full-link]</span>[/has-full]
            <span class="ri-pill-wrap">[com-link]Комментарии ({comments-num})[/com-link]</span>
            [source-url]<a class="ri-pill-btn ri-pill-subtle" href="{source-url}" target="_blank" rel="noopener">Оригинал &nearr;</a>[/source-url]
        </div>
        [tags]<div class="ri-card-tags">{tags}</div>[/tags]
    </footer>
</article>
