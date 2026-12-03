/**
 * Foxberry — Retro Ikigai Theme Script
 * 1. Интерактивное раскрытие/скрытие постов под открыткой [author-note].
 * 2. Панель быстрых утилит читателя (избранное в localStorage, заметки автора, поиск, случайный пост, наверх).
 */
(function () {
    'use strict';

    var DEFAULT_REVEAL_TEXT = 'Read original anyway';
    var DEFAULT_HIDE_TEXT = 'Hide original';
    var DEFAULT_HIDDEN_LABEL = 'Original hidden';
    var DEFAULT_SHOWN_LABEL = 'Original visible';
    var FAV_STORAGE_KEY = 'ri_foxberry_favorites_v1';

    function loadFavorites() {
        try {
            var raw = window.localStorage.getItem(FAV_STORAGE_KEY);
            var parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function saveFavorites(list) {
        try {
            window.localStorage.setItem(FAV_STORAGE_KEY, JSON.stringify(list));
        } catch (e) {
            // ignore storage quota / private mode errors
        }
    }

    var toastTimer = null;
    function showToast(message) {
        var existing = document.querySelector('.ri-toast');
        if (existing) {
            existing.remove();
        }
        var el = document.createElement('div');
        el.className = 'ri-toast';
        el.setAttribute('role', 'status');
        el.textContent = message;
        document.body.appendChild(el);
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            if (el.parentNode) {
                el.parentNode.removeChild(el);
            }
        }, 2600);
    }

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

                var revealText = btn.getAttribute('data-reveal-text') || btn.textContent.trim() || DEFAULT_REVEAL_TEXT;
                var hideText = btn.getAttribute('data-hide-text') || DEFAULT_HIDE_TEXT;
                var hiddenLabel = stateLabel ? (stateLabel.getAttribute('data-hidden-label') || DEFAULT_HIDDEN_LABEL) : DEFAULT_HIDDEN_LABEL;
                var shownLabel = stateLabel ? (stateLabel.getAttribute('data-shown-label') || DEFAULT_SHOWN_LABEL) : DEFAULT_SHOWN_LABEL;

                if (!spoiler.classList.contains('is-unlocked')) {
                    spoiler.classList.add('is-locked');
                }

                btn.addEventListener('click', function () {
                    var isUnlocked = spoiler.classList.contains('is-unlocked');
                    if (isUnlocked) {
                        spoiler.classList.remove('is-unlocked');
                        spoiler.classList.add('is-locked');
                        btn.textContent = revealText;
                        btn.setAttribute('aria-expanded', 'false');
                        if (stateLabel) {
                            stateLabel.textContent = hiddenLabel;
                        }
                    } else {
                        spoiler.classList.remove('is-locked');
                        spoiler.classList.add('is-unlocked');
                        btn.textContent = hideText;
                        btn.setAttribute('aria-expanded', 'true');
                        if (stateLabel) {
                            stateLabel.textContent = shownLabel;
                        }
                    }
                });
            })(spoilers[i]);
        }
    }

    function initReaderUtilities() {
        var cards = Array.prototype.slice.call(document.querySelectorAll('.ri-card'));
        var favButtons = Array.prototype.slice.call(document.querySelectorAll('[data-ri-fav]'));
        var favCountBadge = document.querySelector('[data-ri-fav-count]');
        var btnFavorites = document.querySelector('[data-ri-action="favorites"]');
        var btnNotes = document.querySelector('[data-ri-action="notes"]');
        var btnSearch = document.querySelector('[data-ri-action="search"]');
        var btnRandom = document.querySelector('[data-ri-action="random"]');
        var btnTop = document.querySelector('[data-ri-action="top"]');
        var mainEl = document.querySelector('.ri-main');
        var railEl = document.querySelector('.ri-bookmark-rail');
        var i18n = {
            favAdd: (railEl && railEl.getAttribute('data-fav-add')) || 'Add to favorites',
            favRemove: (railEl && railEl.getAttribute('data-fav-remove')) || 'Remove from favorites',
            showAll: (railEl && railEl.getAttribute('data-show-all')) || 'Show all',
            favCountPrefix: (railEl && railEl.getAttribute('data-fav-count-prefix')) || 'Favorite posts on this page:',
            favEmpty: (railEl && railEl.getAttribute('data-fav-empty')) || 'No favorite posts on this page yet.',
            notesCountPrefix: (railEl && railEl.getAttribute('data-notes-count-prefix')) || 'Posts with author notes:',
            notesEmpty: (railEl && railEl.getAttribute('data-notes-empty')) || 'No posts with author notes on this page.',
            toastFavAdd: (railEl && railEl.getAttribute('data-toast-fav-add')) || 'Added to favorites',
            toastFavRemove: (railEl && railEl.getAttribute('data-toast-fav-remove')) || 'Removed from favorites',
            toastNoNote: (railEl && railEl.getAttribute('data-toast-no-note')) || 'This post has no author note'
        };

        var favorites = loadFavorites();
        var activeMode = null; // null | 'favorites' | 'notes'
        var noticeEl = null;

        function syncFavUI() {
            favButtons.forEach(function (btn) {
                var id = btn.getAttribute('data-ri-fav');
                var isFav = favorites.indexOf(id) !== -1;
                btn.classList.toggle('is-fav', isFav);
                btn.setAttribute('aria-pressed', isFav ? 'true' : 'false');
                var label = isFav ? i18n.favRemove : i18n.favAdd;
                btn.title = label;
                btn.setAttribute('aria-label', label);
            });

            if (favCountBadge) {
                if (favorites.length > 0) {
                    favCountBadge.textContent = String(favorites.length);
                    favCountBadge.hidden = false;
                } else {
                    favCountBadge.hidden = true;
                }
            }
        }

        function removeNotice() {
            if (noticeEl && noticeEl.parentNode) {
                noticeEl.parentNode.removeChild(noticeEl);
            }
            noticeEl = null;
        }

        function showNotice(text, count) {
            if (!mainEl) return;
            removeNotice();
            noticeEl = document.createElement('div');
            noticeEl.className = 'ri-rail-notice';
            var span = document.createElement('span');
            span.textContent = String(text);
            if (typeof count === 'number') {
                span.appendChild(document.createTextNode(' '));
                var strong = document.createElement('strong');
                strong.textContent = String(count);
                span.appendChild(strong);
            }
            var resetBtn = document.createElement('button');
            resetBtn.type = 'button';
            resetBtn.className = 'ri-pill-btn ri-pill-sakura';
            resetBtn.textContent = i18n.showAll;
            resetBtn.addEventListener('click', function () {
                activeMode = null;
                applyMode();
            });
            noticeEl.appendChild(span);
            noticeEl.appendChild(resetBtn);
            mainEl.insertBefore(noticeEl, mainEl.firstChild);
        }

        function applyMode() {
            if (btnFavorites) {
                btnFavorites.classList.toggle('is-active', activeMode === 'favorites');
                btnFavorites.setAttribute('aria-pressed', activeMode === 'favorites' ? 'true' : 'false');
            }
            if (btnNotes) {
                btnNotes.classList.toggle('is-active', activeMode === 'notes');
                btnNotes.setAttribute('aria-pressed', activeMode === 'notes' ? 'true' : 'false');
            }

            if (!activeMode) {
                cards.forEach(function (card) { card.classList.remove('is-hidden'); });
                removeNotice();
                return;
            }

            var shown = 0;
            cards.forEach(function (card) {
                var visible = true;
                if (activeMode === 'favorites') {
                    visible = favorites.indexOf(card.id) !== -1;
                } else if (activeMode === 'notes') {
                    visible = Boolean(card.querySelector('[data-ri-overlay]'));
                }
                card.classList.toggle('is-hidden', !visible);
                if (visible) shown++;
            });

            if (activeMode === 'favorites') {
                if (shown > 0) {
                    showNotice(i18n.favCountPrefix, shown);
                } else {
                    showNotice(i18n.favEmpty);
                }
            } else if (activeMode === 'notes') {
                if (shown > 0) {
                    showNotice(i18n.notesCountPrefix, shown);
                } else {
                    showNotice(i18n.notesEmpty);
                }
            }
        }

        favButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.getAttribute('data-ri-fav');
                var idx = favorites.indexOf(id);
                if (idx === -1) {
                    favorites.push(id);
                    showToast(i18n.toastFavAdd);
                } else {
                    favorites.splice(idx, 1);
                    showToast(i18n.toastFavRemove);
                }
                saveFavorites(favorites);
                syncFavUI();
                if (activeMode === 'favorites') {
                    applyMode();
                }
            });
        });

        if (btnFavorites) {
            btnFavorites.addEventListener('click', function () {
                activeMode = activeMode === 'favorites' ? null : 'favorites';
                applyMode();
            });
        }

        if (btnNotes) {
            btnNotes.addEventListener('click', function () {
                if (cards.length === 1) {
                    var overlay = cards[0].querySelector('[data-ri-overlay]');
                    if (overlay) {
                        overlay.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    } else {
                        showToast(i18n.toastNoNote);
                    }
                    return;
                }
                activeMode = activeMode === 'notes' ? null : 'notes';
                applyMode();
            });
        }

        if (btnSearch) {
            btnSearch.addEventListener('click', function () {
                var input = document.querySelector('#archive-search input[type="search"], #archive-search input[type="text"], .bz-search-form input');
                if (input) {
                    input.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    setTimeout(function () { input.focus(); }, 250);
                }
            });
        }

        if (btnRandom) {
            btnRandom.addEventListener('click', function () {
                if (cards.length === 0) return;
                if (activeMode) {
                    activeMode = null;
                    applyMode();
                }
                var pick = cards[Math.floor(Math.random() * cards.length)];
                cards.forEach(function (c) { c.classList.remove('is-highlighted'); });
                pick.classList.add('is-highlighted');
                pick.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(function () {
                    pick.classList.remove('is-highlighted');
                }, 2400);
            });
        }

        if (btnTop) {
            btnTop.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        syncFavUI();
    }

    function init() {
        initPostcardSpoilers();
        initReaderUtilities();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
