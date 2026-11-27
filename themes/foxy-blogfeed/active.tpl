<article class="fb-post" id="post-{id}" data-source="{source-key}" data-status="{moderation-status}">
    <header class="fb-title-bar">
        <span class="fb-postdate"><time datetime="{date-iso}">{date}</time></span>
        <span class="fb-dash">&mdash;</span>
        <h2 class="fb-post-title">[full-link]{title}[/full-link]</h2>
        <span class="fb-source-badge fb-src-{source-key}">{source}</span>
        [category]<a class="fb-cat-link" href="{category-url}">[{category}]</a>[/category]
    </header>

    <div class="fb-entry">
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
                {short-story}
            </div>
        </div>

        <footer class="fb-postinfo">
            <div class="fb-post-tags">[tags]Метки: {tags}[/tags]</div>
            <div class="fb-post-links">
                [has-full]<span class="fb-more">[full-link]Читать полностью &raquo;[/full-link]</span>[/has-full]
                <span>[com-link]Комментарии ({comments-num})[/com-link]</span>
                [source-url]<a href="{source-url}" target="_blank" rel="noopener">Оригинал &nearr;</a>[/source-url]
            </div>
        </footer>
    </div>
</article>
