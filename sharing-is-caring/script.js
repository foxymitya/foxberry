(function () {
    'use strict';

    function hitShare(postId, net, bar) {
        if (!postId || !net) return;
        var body = new URLSearchParams({ post_id: String(postId), network: String(net) });
        fetch('index.php?bz_plugin_action=share_hit', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
            credentials: 'same-origin'
        })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (data && data.ok && typeof data.shares_count === 'number') {
                    var badge = bar.querySelector('.bz-share-count-num');
                    if (badge) badge.textContent = String(data.shares_count);
                }
            })
            .catch(function () {});
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.bz-share-btn');
        if (!btn) return;
        var bar = btn.closest('.bz-share-bar');
        if (!bar) return;

        var postId = bar.getAttribute('data-post-id');
        var net = btn.getAttribute('data-net');

        if (net === 'copy') {
            e.preventDefault();
            var url = btn.getAttribute('data-url') || window.location.href;
            var done = function () {
                var orig = btn.textContent;
                btn.classList.add('is-copied');
                btn.textContent = btn.getAttribute('data-copied') || 'Copied!';
                setTimeout(function () {
                    btn.classList.remove('is-copied');
                    btn.textContent = orig;
                }, 1800);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done).catch(function () {});
            } else {
                try {
                    var ta = document.createElement('textarea');
                    ta.value = url;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    if (document.execCommand('copy')) {
                        done();
                    }
                    document.body.removeChild(ta);
                } catch (err) {}
            }
            hitShare(postId, net, bar);
            return;
        }

        hitShare(postId, net, bar);
    });
})();
