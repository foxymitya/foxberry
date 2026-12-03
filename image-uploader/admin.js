/* Foxberry Plugin: Image Uploader — AJAX insert into post textarea */
(function () {
  var box = document.querySelector('.bz-inline-uploader');
  if (!box) return;

  var fileInput = box.querySelector('[data-iu-file]');
  var btn = box.querySelector('[data-iu-btn]');
  var status = box.querySelector('[data-iu-status]');
  var ajaxUrl = box.getAttribute('data-ajax-url');
  var csrf = box.getAttribute('data-csrf');
  var msgSelect = box.getAttribute('data-msg-select') || 'Please select an image first.';
  var msgUploading = box.getAttribute('data-msg-uploading') || 'Uploading...';
  var msgErrorPrefix = box.getAttribute('data-msg-error-prefix') || 'Error: ';
  var msgUploadFailed = box.getAttribute('data-msg-upload-failed') || 'upload failed';
  var msgDone = box.getAttribute('data-msg-done') || 'Done! Image inserted into the post.';
  var msgNetworkError = box.getAttribute('data-msg-network-error') || 'Network error during upload.';

  btn.addEventListener('click', function () {
    if (!fileInput.files || !fileInput.files.length) {
      status.textContent = msgSelect;
      return;
    }
    var fd = new FormData();
    fd.append('csrf_token', csrf);
    fd.append('file', fileInput.files[0]);

    btn.disabled = true;
    status.textContent = msgUploading;

    fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.ok || !res.image) {
          status.textContent = msgErrorPrefix + ((res && res.error) ? res.error : msgUploadFailed);
          return;
        }
        var url = res.image.url || '';
        var formatSel = document.querySelector('select[name="format"]');
        var isMd = !formatSel || formatSel.value === 'markdown';
        var snippet = isMd
          ? '\n![](' + url + ')\n'
          : '\n<img src="' + url + '" alt="" loading="lazy" decoding="async">\n';

        var target = document.getElementById('add_short_story')
          || document.getElementById('edit_short_story')
          || document.querySelector('textarea[name="short_story"]');

        if (target) {
          var start = typeof target.selectionStart === 'number' ? target.selectionStart : target.value.length;
          var end = typeof target.selectionEnd === 'number' ? target.selectionEnd : target.value.length;
          target.value = target.value.substring(0, start) + snippet + target.value.substring(end);
          target.focus();
        }
        fileInput.value = '';
        status.textContent = msgDone;
      })
      .catch(function () {
        status.textContent = msgNetworkError;
      })
      .finally(function () {
        btn.disabled = false;
      });
  });
})();
