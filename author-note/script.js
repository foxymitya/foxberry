/* Foxberry Plugin: Author Note Spoiler Toggle */
(function () {
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-an-toggle]');
    if (!btn) return;
    var wrap = btn.closest('[data-an-spoiler]');
    if (!wrap) return;
    var content = wrap.querySelector('[data-an-content]');
    var state = wrap.querySelector('[data-an-state]');
    if (!content) return;

    var collapsed = content.classList.toggle('is-collapsed');
    btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    btn.textContent = collapsed
      ? (btn.getAttribute('data-label-show') || 'Show original')
      : (btn.getAttribute('data-label-hide') || 'Hide original');
    if (state) {
      state.textContent = collapsed
        ? (state.getAttribute('data-state-hidden') || 'Original hidden')
        : (state.getAttribute('data-state-shown') || 'Original shown');
    }
  });
})();
