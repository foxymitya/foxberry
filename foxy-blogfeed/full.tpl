<article class="fb-post fb-post-full" id="post-{id}" data-source="{source-key}" data-status="{moderation-status}">
    <header class="fb-title-bar">
        <span class="fb-postdate"><time datetime="{date-iso}">{date}</time></span>
        <span class="fb-dash">&mdash;</span>
        <h1 class="fb-post-title">{title}</h1>
        [source]<span class="fb-source-badge fb-src-{source-key}">{source}</span>[/source]
        [category]<a class="fb-cat-link" href="{category-url}">[{category}]</a>[/category]
    </header>

    <div class="fb-entry">
        <div class="fb-full-meta">
            <span>Автор: <strong>{author}</strong></span>
            <span>&middot;</span>
            <span>Просмотров: <strong>{views}</strong></span>
            [source-url]<span>&middot;</span> <a href="{source-url}" target="_blank" rel="noopener nofollow">Оригинал ({source}) &nearr;</a>[/source-url]
        </div>

        <div class="fb-spoiler" data-fb-spoiler>
            [author-note]
            <div class="fb-spoiler-overlay" data-fb-overlay>
                <div class="fb-editorial-note">
                    <div class="fb-editorial-head">
                        <span>РЕДАКЦИОННАЯ ВРЕЗКА // КОММЕНТАРИЙ АВТОРА</span>
                        <span class="fb-editorial-state" data-fb-state>оригинал скрыт</span>
                    </div>
                    <div class="fb-editorial-text">{author-note}</div>
                    <button type="button" class="fb-reveal-btn" data-fb-toggle aria-expanded="false">
                        Всё равно прочитать оригинал (на свой страх и риск)
                    </button>
                </div>
            </div>
            [/author-note]

            <div class="fb-story">
                {full-story}
            </div>
        </div>

        <footer class="fb-postinfo">
            <div class="fb-post-tags">[tags]Метки: {tags}[/tags]</div>
            <div class="fb-post-links">
                <span>[print-link]Версия для печати[/print-link]</span>
            </div>
        </footer>
    </div>
</article>

<section id="comments" class="fb-comments">
    <h3>Комментарии ({comments-num})</h3>
    <div class="fb-comments-list">
        {comments}
    </div>
    <h4>Оставить комментарий</h4>
    {comment-form}
</section>
