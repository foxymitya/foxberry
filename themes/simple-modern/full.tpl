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
                            <span>Заметка автора</span>
                            <span class="sm-note-pill" data-sm-state>Оригинал скрыт</span>
                        </div>
                        <div class="sm-note-body">{author-note}</div>
                        <button type="button" class="sm-reveal-btn" data-sm-toggle aria-expanded="false">
                            Всё равно прочитать оригинал (на свой страх и риск)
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
        <span class="sm-meta-item">Автор: {author}</span>
        <span class="sm-meta-item">Просмотров: {views}</span>
        [tags]<span class="sm-meta-item sm-meta-tags">{tags}</span>[/tags]
        [source-url]<span class="sm-meta-item"><a href="{source-url}" target="_blank" rel="noopener">Оригинал ({source}) &nearr;</a></span>[/source-url]
        <span class="sm-meta-item">[print-link]Версия для печати[/print-link]</span>
    </footer>
</article>

<section id="comments" class="sm-comments-card">
    <h3 class="sm-comments-title">Комментарии ({comments-num})</h3>
    <div class="sm-comments-list">
        {comments}
    </div>
    <h4 class="sm-comments-subtitle">Добавить комментарий</h4>
    {comment-form}
</section>
