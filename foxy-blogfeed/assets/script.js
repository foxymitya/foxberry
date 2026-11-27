/**
 * Blogzilla — Foxy Blogfeed Theme Script
 * Интерактивное раскрытие/скрытие оригинала под редакционной врезкой [author-note].
 */
(function () {
    'use strict';

    var REVEAL_TEXT = 'Всё равно прочитать оригинал (на свой страх и риск)';
    var HIDE_TEXT = 'Скрыть оригинал обратно';

    function initSpoilers() {
        var spoilers = document.querySelectorAll('[data-fb-spoiler]');
        for (var i = 0; i < spoilers.length; i++) {
            (function (spoiler) {
                var overlay = spoiler.querySelector('[data-fb-overlay]');
                var btn = spoiler.querySelector('[data-fb-toggle]');
                var stateEl = spoiler.querySelector('[data-fb-state]');

                if (!overlay || !btn) {
                    return;
                }

                if (!spoiler.classList.contains('is-unlocked')) {
                    spoiler.classList.add('is-locked');
                }

                btn.addEventListener('click', function () {
                    var unlocked = spoiler.classList.contains('is-unlocked');
                    spoiler.classList.toggle('is-unlocked', !unlocked);
                    spoiler.classList.toggle('is-locked', unlocked);
                    btn.textContent = unlocked ? REVEAL_TEXT : HIDE_TEXT;
                    btn.setAttribute('aria-expanded', unlocked ? 'false' : 'true');
                    if (stateEl) {
                        stateEl.textContent = unlocked ? 'оригинал скрыт' : 'оригинал открыт';
                    }
                });
            })(spoilers[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSpoilers);
    } else {
        initSpoilers();
    }
})();
