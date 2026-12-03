<article class="bz-post" data-source="{source-key}" data-status="{moderation-status}">
    <header class="bz-post-head">
        <div class="bz-post-meta">
            <time datetime="{date-iso}">{date}</time>
            [source]<span class="bz-badge bz-source-{source-key}">{t:filter.source}: {source-link}</span>[/source]
            [category]<a class="bz-cat-link" href="{category-url}">{category}</a>[/category]
        </div>
        <h2 class="bz-post-title">[full-link]{title}[/full-link]</h2>
    </header>

    <div class="bz-post-body">
        {short-story}
    </div>

    [author-note]
    <aside class="bz-author-note">
        <strong>{t:post.author_note_label}:</strong>
        <div>{author-note}</div>
    </aside>
    [/author-note]

    <footer class="bz-post-foot">
        <div class="bz-post-tags">[tags]{tags}[/tags]</div>
        <div class="bz-post-actions">
            [has-full][full-link]{t:post.read_more} &rarr;[/full-link][/has-full]
            [com-link]{t:post.comments_link} ({comments-num})[/com-link]
            [source-url]<a href="{source-url}" target="_blank" rel="noopener">{t:post.original} &nearr;</a>[/source-url]
        </div>
    </footer>
</article>
