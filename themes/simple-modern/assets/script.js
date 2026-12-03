/**
 * Foxberry — Simple Modern Theme Script
 * 1. Раскрытие/скрытие плашки-спойлера [author-note].
 * 2. Переключение мобильного меню сайдбара.
 */
(function () {
    'use strict';

    var DEFAULT_REVEAL_TEXT = 'Show original anyway';
    var DEFAULT_HIDE_TEXT = 'Hide original';
    var DEFAULT_HIDDEN_LABEL = 'Original hidden';
    var DEFAULT_SHOWN_LABEL = 'Original visible';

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

                var revealText = btn.getAttribute('data-reveal-text') || btn.textContent.trim() || DEFAULT_REVEAL_TEXT;
                var hideText = btn.getAttribute('data-hide-text') || DEFAULT_HIDE_TEXT;
                var hiddenLabel = stateEl ? (stateEl.getAttribute('data-hidden-label') || DEFAULT_HIDDEN_LABEL) : DEFAULT_HIDDEN_LABEL;
                var shownLabel = stateEl ? (stateEl.getAttribute('data-shown-label') || DEFAULT_SHOWN_LABEL) : DEFAULT_SHOWN_LABEL;

                if (!spoiler.classList.contains('is-unlocked')) {
                    spoiler.classList.add('is-locked');
                }

                btn.addEventListener('click', function () {
                    var unlocked = spoiler.classList.contains('is-unlocked');
                    spoiler.classList.toggle('is-unlocked', !unlocked);
                    spoiler.classList.toggle('is-locked', unlocked);
                    btn.textContent = unlocked ? revealText : hideText;
                    btn.setAttribute('aria-expanded', unlocked ? 'false' : 'true');
                    if (stateEl) {
                        stateEl.textContent = unlocked ? hiddenLabel : shownLabel;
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
