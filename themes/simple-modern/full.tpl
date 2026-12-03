<article class="sm-card sm-card-full" id="post-{id}" data-source="{source-key}" data-status="{moderation-status}">
    <div class="sm-card-main">
        <header class="sm-entry-header">
            <div class="sm-entry-kicker">
                [source]<span class="sm-source-dot sm-src-{source-key}">{source-link}</span>[/source]
                [category]<a class="sm-cat-label" href="{category-url}">{category}</a>[/category]
            </div>
            <h1 class="sm-entry-title">{title}</h1>
        </header>

        <div class="sm-entry-content">
            <div class="sm-spoiler" data-sm-spoiler>
                [author-note]
                <div class="sm-spoiler-overlay" data-sm-overlay>
                    <div class="sm-note-box">
                        <div class="sm-note-meta">
                            <span>{t:post.author_note_short}</span>
                            <span class="sm-note-pill" data-sm-state data-hidden-label="{t:spoiler.hidden}" data-shown-label="{t:spoiler.shown}">{t:spoiler.hidden}</span>
                        </div>
                        <div class="sm-note-body">{author-note}</div>
                        <button type="button" class="sm-reveal-btn" data-sm-toggle data-reveal-text="{t:spoiler.reveal}" data-hide-text="{t:spoiler.hide}" aria-expanded="false">
                            {t:spoiler.reveal}
                        </button>
                    </div>
                </div>
                [/author-note]

                <div class="sm-story">
                    {full-story}
                </div>
            </div>
        </div>
    </div>

    <footer class="sm-entry-footer">
        <span class="sm-meta-item"><time datetime="{date-iso}">{date}</time></span>
        <span class="sm-meta-item">{t:post.author_label}: {author}</span>
        <span class="sm-meta-item">{t:post.views_label}: {views}</span>
        [tags]<span class="sm-meta-item sm-meta-tags">{tags}</span>[/tags]
        [source-url]<span class="sm-meta-item"><a href="{source-url}" target="_blank" rel="noopener">{t:post.original} ({source}) &nearr;</a></span>[/source-url]
        <span class="sm-meta-item">[print-link]{t:post.print_version}[/print-link]</span>
    </footer>
</article>

<section id="comments" class="sm-comments-card">
    <h3 class="sm-comments-title">{t:post.comments_link} ({comments-num})</h3>
    <div class="sm-comments-list">
        {comments}
    </div>
    <h4 class="sm-comments-subtitle">{t:comments.leave_title}</h4>
    {comment-form}
</section>
