<article class="sm-card" id="post-{id}" data-source="{source-key}" data-status="{moderation-status}">
    <div class="sm-card-main">
        <header class="sm-entry-header">
            <div class="sm-entry-kicker">
                [source]<span class="sm-source-dot sm-src-{source-key}">{source-link}</span>[/source]
                [category]<a class="sm-cat-label" href="{category-url}">{category}</a>[/category]
            </div>
            <h2 class="sm-entry-title">[full-link]{title}[/full-link]</h2>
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
                    {short-story}
                </div>
            </div>

            [has-full]
            <p class="sm-more-wrap">[full-link]{t:post.read_more} &rarr;[/full-link]</p>
            [/has-full]
        </div>
    </div>

    <footer class="sm-entry-footer">
        <span class="sm-meta-item">
            <time datetime="{date-iso}">{date}</time>
        </span>
        [tags]
        <span class="sm-meta-item sm-meta-tags">{tags}</span>
        [/tags]
        <span class="sm-meta-item">
            [com-link]{t:post.comments_link} ({comments-num})[/com-link]
        </span>
        [source-url]
        <span class="sm-meta-item">
            <a href="{source-url}" target="_blank" rel="noopener">{t:post.original} &nearr;</a>
        </span>
        [/source-url]
    </footer>
</article>
