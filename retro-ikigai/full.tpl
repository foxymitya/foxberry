<article class="ri-card ri-card-full" id="post-{id}" data-source="{source-key}" data-status="{moderation-status}">
    <header class="ri-card-head">
        <div class="ri-card-title-row">
            <h1 class="ri-card-title">{title}</h1>
            <button type="button" class="ri-heart-btn" data-ri-fav="post-{id}" title="{t:ri.fav_add}" aria-label="{t:ri.fav_add}" aria-pressed="false">
                <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 14s-5.5-3.4-5.5-7.4C2.5 4.4 4.1 3 6 3c1.1 0 2 .6 2 1.4C8 3.6 8.9 3 10 3c1.9 0 3.5 1.4 3.5 3.6C13.5 10.6 8 14 8 14z"/></svg>
            </button>
        </div>
        <div class="ri-card-meta">
            <time datetime="{date-iso}">{date}</time>
            <span>{t:post.author_label}: {author}</span>
            <span class="ri-meta-folder">
                <svg width="12" height="12" viewBox="0 0 16 16" fill="#d9b977" stroke="#99804b" stroke-width="1" aria-hidden="true"><path d="M1.5 4.5h4.2l1.4 1.5h7.4v7h-13z"/></svg>
                [source]<span class="ri-source-pill ri-src-{source-key}">{source}</span>[/source]
                [category]<a class="ri-cat-link" href="{category-url}">{category}</a>[/category]
            </span>
            <span>{t:post.views_label}: {views}</span>
        </div>
    </header>

    <div class="ri-card-body">
        <div class="ri-spoiler" data-ri-spoiler>
            [author-note]
            <div class="ri-spoiler-overlay" data-ri-overlay>
                <div class="ri-postcard">
                    <div class="ri-postcard-head">
                        <span class="ri-sakura-icon" aria-hidden="true">&#10048;</span>
                        <strong>{t:ri.note_from_future}</strong>
                        <span class="ri-postcard-state" data-ri-state data-hidden-label="{t:spoiler.hidden}" data-shown-label="{t:spoiler.shown}">{t:spoiler.hidden}</span>
                    </div>
                    <div class="ri-postcard-text">{author-note}</div>
                    <button type="button" class="ri-pill-btn ri-pill-sakura" data-ri-toggle data-reveal-text="{t:spoiler.reveal}" data-hide-text="{t:spoiler.hide}" aria-expanded="false">
                        {t:spoiler.reveal}
                    </button>
                </div>
            </div>
            [/author-note]

            <div class="ri-story">
                {full-story}
            </div>
        </div>
    </div>

    <footer class="ri-card-foot">
        <div class="ri-card-actions">
            [source-url]<a class="ri-pill-btn" href="{source-url}" target="_blank" rel="noopener nofollow">{t:post.original} ({source}) &nearr;</a>[/source-url]
            <span class="ri-pill-wrap">[print-link]{t:post.print_version}[/print-link]</span>
        </div>
        [tags]<div class="ri-card-tags">{tags}</div>[/tags]
    </footer>
</article>

<section id="comments" class="ri-comments-card">
    <h3 class="ri-comments-title">{t:post.comments_link} ({comments-num})</h3>
    <div class="ri-comments-list">
        {comments}
    </div>
    <h4 class="ri-comments-subtitle">{t:comments.leave_title}</h4>
    {comment-form}
</section>
