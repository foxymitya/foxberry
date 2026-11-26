/**
 * Blogzilla — Retro Ikigai Theme Script
 * Интерактивное раскрытие/скрытие постов под открыткой [author-note]...[/author-note].
 */
(function () {
    'use strict';

    var REVEAL_TEXT = 'Всё равно прочитать оригинал (на свой страх и риск)';
    var HIDE_TEXT = 'Спрятать оригинал под открытку';

    function initPostcardSpoilers() {
        var spoilers = document.querySelectorAll('[data-ri-spoiler]');
        for (var i = 0; i < spoilers.length; i++) {
            (function (spoiler) {
                var overlay = spoiler.querySelector('[data-ri-overlay]');
                var btn = spoiler.querySelector('[data-ri-toggle]');
                var stateLabel = spoiler.querySelector('[data-ri-state]');

                if (!overlay || !btn) {
                    return;
                }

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
                        if (stateLabel) {
                            stateLabel.textContent = 'оригинал скрыт';
                        }
                    } else {
                        spoiler.classList.remove('is-locked');
                        spoiler.classList.add('is-unlocked');
                        btn.textContent = HIDE_TEXT;
                        btn.setAttribute('aria-expanded', 'true');
                        if (stateLabel) {
                            stateLabel.textContent = 'оригинал открыт';
                        }
                    }
                });
            })(spoilers[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPostcardSpoilers);
    } else {
        initPostcardSpoilers();
    }
})();
