/**
 * Blogzilla — Retro Portal Theme Script
 * Интерактивное раскрытие/скрытие постов под плашкой [author-note]...[/author-note].
 */
(function () {
    'use strict';

    var REVEAL_TEXT = 'Всё равно прочитать оригинал (на свой страх и риск)';
    var HIDE_TEXT = '[ Скрыть оригинал обратно ]';

    function initAuthorNoteSpoilers() {
        var spoilers = document.querySelectorAll('[data-rp-spoiler]');
        for (var i = 0; i < spoilers.length; i++) {
            (function (spoiler) {
                var overlay = spoiler.querySelector('[data-rp-overlay]');
                var btn = spoiler.querySelector('[data-rp-toggle]');
                var shield = spoiler.querySelector('[data-rp-shield]');

                if (!overlay || !btn) {
                    return;
                }

                // Фолбэк-класс для браузеров без CSS :has()
                if (!spoiler.classList.contains('is-unlocked')) {
                    spoiler.classList.add('is-locked');
                }

                btn.addEventListener('click', function () {
                    var isUnlocked = spoiler.classList.contains('is-unlocked');
                    if (isUnlocked) {
                        spoiler.classList.remove('is-unlocked');
                        spoiler.classList.add('is-locked');
                        btn.textContent = REVEAL_TEXT;
                        btn.setAttribute('aria-expanded', 'false');
                        if (shield) {
                            shield.textContent = '[ARCHIVE_SHIELD: ON]';
                        }
                    } else {
                        spoiler.classList.remove('is-locked');
                        spoiler.classList.add('is-unlocked');
                        btn.textContent = HIDE_TEXT;
                        btn.setAttribute('aria-expanded', 'true');
                        if (shield) {
                            shield.textContent = '[ARCHIVE_SHIELD: OFF]';
                        }
                    }
                });
            })(spoilers[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAuthorNoteSpoilers);
    } else {
        initAuthorNoteSpoilers();
    }
})();
