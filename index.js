// Upload page: show polaroid previews and catch obvious problems before the upload starts.
// The server repeats every check; this is only for quicker feedback.
(function () {
  var input = document.getElementById('photos');
  var stack = document.getElementById('stack');
  var err = document.getElementById('clientError');
  var form = document.getElementById('uploadForm');
  var send = document.getElementById('send');
  var okTypes = ['image/jpeg', 'image/png', 'image/webp'];

  function showError(msg) { err.textContent = msg; err.hidden = !msg; }

  input.addEventListener('change', function () {
    stack.innerHTML = '';
    showError('');
    var files = Array.prototype.slice.call(input.files);
    if (files.length > window.LIMITS.maxFiles) {
      showError('Pick at most ' + window.LIMITS.maxFiles + ' photos.');
    }
    files.forEach(function (f) {
      var fig = document.createElement('figure');
      var cap = document.createElement('figcaption');
      cap.textContent = f.name;
      if (okTypes.indexOf(f.type) === -1 || f.size > window.LIMITS.maxBytes) {
        fig.className = 'bad';
        showError('"' + f.name + '" is not a JPEG/PNG/WebP under the size limit and will be skipped.');
      } else {
        var img = document.createElement('img');
        img.alt = '';
        img.src = URL.createObjectURL(f);
        img.onload = function () { URL.revokeObjectURL(img.src); };
        fig.appendChild(img);
      }
      fig.appendChild(cap);
      stack.appendChild(fig);
    });
  });

  form.addEventListener('submit', function (ev) {
    if (!form.name.value.trim() || !input.files.length || !form.consent.checked) {
      ev.preventDefault();
      showError('Add your name, choose a photo and tick the consent box.');
      return;
    }
    send.disabled = true;           // stops accidental double uploads
    send.textContent = 'Uploading...';
  });
})();
