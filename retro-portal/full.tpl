<article class="rp-entry rp-entry-full" id="post-{id}" data-source="{source-key}" data-status="{moderation-status}">
    <header class="rp-entry-head">
        <div class="rp-entry-title-row">
            <span class="rp-entry-id">#{id}</span>
            <h1 class="rp-entry-title">{title}</h1>
        </div>
        <div class="rp-entry-meta">
            [source]<span class="rp-src-tag rp-src-{source-key}">{source}</span>[/source]
            [category]<a class="rp-cat-tag" href="{category-url}">{category}</a>[/category]
            <span>author: {author}</span>
            <time datetime="{date-iso}">[{date}]</time>
            <span>views: {views}</span>
        </div>
    </header>

    <div class="rp-entry-body">
        <div class="rp-spoiler" data-rp-spoiler>
            [author-note]
            <div class="rp-spoiler-overlay" data-rp-overlay>
                <div class="rp-dialog">
                    <div class="rp-hazard-stripe"></div>
                    <div class="rp-dialog-inner">
                        <div class="rp-dialog-head">
                            <span>DIRECTOR'S CUT // КОММЕНТАРИЙ АВТОРА</span>
                            <span class="rp-shield-badge" data-rp-shield>[ARCHIVE_SHIELD: ON]</span>
                        </div>
                        <div class="rp-dialog-text">{author-note}</div>
                        <button type="button" class="rp-reveal-btn" data-rp-toggle aria-expanded="false">
                            Всё равно прочитать оригинал (на свой страх и риск)
                        </button>
                    </div>
                </div>
            </div>
            [/author-note]

            <div class="rp-original-body">
                {full-story}
            </div>
        </div>
    </div>

    <footer class="rp-entry-foot">
        <div class="rp-entry-tags">
            [tags]<span class="rp-tags-label">tags:</span> {tags}[/tags]
        </div>
        <div class="rp-entry-actions">
            [source-url]<a class="rp-action-orig" href="{source-url}" target="_blank" rel="noopener nofollow">Оригинал ({source}) &nearr;</a>[/source-url]
            <span class="rp-action-print">[print-link]Версия для печати[/print-link]</span>
        </div>
    </footer>
</article>

<section id="comments" class="rp-comments-box">
    <h3 class="rp-section-title">Комментарии ({comments-num})</h3>
    <div class="rp-comments-list">
        {comments}
    </div>
    <h4 class="rp-subsection-title">Добавить комментарий</h4>
    {comment-form}
</section>
