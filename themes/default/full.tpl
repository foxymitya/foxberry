<article class="bz-post bz-post-full" data-source="{source-key}" data-status="{moderation-status}">
    <header class="bz-post-head">
        <div class="bz-post-meta">
            <time datetime="{date-iso}">{date}</time>
            <span>{t:post.author_label}: {author}</span>
            [source]<span class="bz-badge bz-source-{source-key}">{t:filter.source}: {source-link}</span>[/source]
            [category]<a class="bz-cat-link" href="{category-url}">{category}</a>[/category]
            <span>{t:post.views_label}: {views}</span>
        </div>
        <h1 class="bz-post-title">{title}</h1>
    </header>

    <div class="bz-post-body">
        {full-story}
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
            [source-url]<a href="{source-url}" target="_blank" rel="noopener">{t:post.original} ({source}) &nearr;</a>[/source-url]
            [print-link]{t:post.print_version}[/print-link]
        </div>
    </footer>
</article>

<section id="comments" class="bz-comments-section">
    <h3>{t:post.comments_link} ({comments-num})</h3>
    {comments}
    <h4>{t:comments.leave_title}</h4>
    {comment-form}
</section>
