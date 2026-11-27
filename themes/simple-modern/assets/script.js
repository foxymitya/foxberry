/**
 * Blogzilla — Simple Modern Theme Script
 * 1. Раскрытие/скрытие плашки-спойлера [author-note].
 * 2. Переключение мобильного меню сайдбара.
 */
(function () {
    'use strict';

    var REVEAL_TEXT = 'Всё равно прочитать оригинал (на свой страх и риск)';
    var HIDE_TEXT = 'Скрыть оригинал';

    function initSpoilers() {
        var spoilers = document.querySelectorAll('[data-sm-spoiler]');
        for (var i = 0; i < spoilers.length; i++) {
            (function (spoiler) {
                var overlay = spoiler.querySelector('[data-sm-overlay]');
                var btn = spoiler.querySelector('[data-sm-toggle]');
                var stateEl = spoiler.querySelector('[data-sm-state]');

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
                        stateEl.textContent = unlocked ? 'Оригинал скрыт' : 'Оригинал открыт';
                    }
                });
            })(spoilers[i]);
        }
    }

    function initMobileMenu() {
        var toggleBtn = document.querySelector('[data-sm-menu-toggle]');
        var secondary = document.getElementById('sm-secondary');
        if (!toggleBtn || !secondary) {
            return;
        }
        toggleBtn.addEventListener('click', function () {
            var open = secondary.classList.toggle('is-open');
            toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    function init() {
        initSpoilers();
        initMobileMenu();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
