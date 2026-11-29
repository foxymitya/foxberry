<article class="bz-post" data-source="{source-key}" data-status="{moderation-status}">
    <header class="bz-post-head">
        <div class="bz-post-meta">
            <time datetime="{date-iso}">{date}</time>
            [source]<span class="bz-badge bz-source-{source-key}">Источник: {source-link}</span>[/source]
            [category]<a class="bz-cat-link" href="{category-url}">{category}</a>[/category]
        </div>
        <h2 class="bz-post-title">[full-link]{title}[/full-link]</h2>
    </header>

    <div class="bz-post-body">
        {short-story}
    </div>

    [author-note]
    <aside class="bz-author-note">
        <strong>Комментарий автора:</strong>
        <div>{author-note}</div>
    </aside>
    [/author-note]

    <footer class="bz-post-foot">
        <div class="bz-post-tags">[tags]{tags}[/tags]</div>
        <div class="bz-post-actions">
            [has-full][full-link]Читать полностью &rarr;[/full-link][/has-full]
            [com-link]Комментарии ({comments-num})[/com-link]
            [source-url]<a href="{source-url}" target="_blank" rel="noopener">Оригинал &nearr;</a>[/source-url]
        </div>
    </footer>
</article>
