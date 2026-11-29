<article class="bz-post bz-post-full" data-source="{source-key}" data-status="{moderation-status}">
    <header class="bz-post-head">
        <div class="bz-post-meta">
            <time datetime="{date-iso}">{date}</time>
            <span>Автор: {author}</span>
            [source]<span class="bz-badge bz-source-{source-key}">Источник: {source-link}</span>[/source]
            [category]<a class="bz-cat-link" href="{category-url}">{category}</a>[/category]
            <span>Просмотров: {views}</span>
        </div>
        <h1 class="bz-post-title">{title}</h1>
    </header>

    <div class="bz-post-body">
        {full-story}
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
            [source-url]<a href="{source-url}" target="_blank" rel="noopener">Оригинал ({source}) &nearr;</a>[/source-url]
            [print-link]Версия для печати[/print-link]
        </div>
    </footer>
</article>

<section id="comments" class="bz-comments-section">
    <h3>Комментарии ({comments-num})</h3>
    {comments}
    <h4>Оставить комментарий</h4>
    {comment-form}
</section>
