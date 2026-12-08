// Attendance sheet: tap Present / Late / Absent without reloading. Works without JavaScript too.
(function () {
  document.addEventListener('click', function (e) {                // "Excused" opens the reason box (the site policy blocks inline handlers)
    var b = e.target.closest ? e.target.closest('.xbtn') : null;
    if (!b) return;
    var row = b.closest('.arow'), f = row && row.querySelector('.xform');
    if (f) { f.hidden = false; b.hidden = true; var i = f.querySelector('input[name=note]'); if (i) i.focus(); }
  });
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
  var tm = document.querySelector('.timer[data-closes]');                 // countdown for a 20-minute activity sheet
  if (tm) {
    var skew = Date.now() / 1000 - Number(tm.getAttribute('data-now'));
    var end = Number(tm.getAttribute('data-closes')), out = tm.querySelector('.left');
    var tick = function () {
      var s = Math.round(end - (Date.now() / 1000 - skew));
      if (s <= 0) { out.textContent = 'Time is up.'; tm.className = 'flash error timer'; setTimeout(function () { location.reload(); }, 1500); return; }
      out.textContent = Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2) + ' left';
      if (s <= 300) tm.className = 'flash error timer';
      setTimeout(tick, 1000);
    };
    tick();
  }
  // Group photo: shrink on the phone (about 1600 px, a few hundred KB), then upload at once with progress.
  var gp = document.querySelector('form.gp-form');
  if (gp && window.FormData && window.XMLHttpRequest) {
    var fileIn = gp.querySelector('.gp-file'), stat = gp.querySelector('.gp-status'), sendBtn = gp.querySelector('.gp-send');
    if (sendBtn) sendBtn.style.display = 'none';
    var say = function (msg, cls) { stat.textContent = msg; stat.className = 'gp-status ' + (cls || ''); };
    var shrink = function (file) {
      return new Promise(function (resolve) {
        if (!window.createImageBitmap || file.size < 400 * 1024) { resolve(file); return; }
        createImageBitmap(file).then(function (bmp) {
          var k = Math.min(1, 1600 / Math.max(bmp.width, bmp.height));
          var c = document.createElement('canvas');
          c.width = Math.round(bmp.width * k); c.height = Math.round(bmp.height * k);
          c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
          c.toBlob(function (b) { resolve(b && b.size > 0 ? b : file); }, 'image/jpeg', 0.82);
        }).catch(function () { resolve(file); });          // could not read it here: send the original
      });
    };
    var send = function (blob) {
      var fd = new FormData(gp);
      fd.delete ? fd.delete('photo') : null;
      fd.append('photo', blob, 'group.jpg');
      var x = new XMLHttpRequest();
      x.open('POST', gp.action);
      x.setRequestHeader('Accept', 'application/json');
      x.upload.onprogress = function (e) { if (e.lengthComputable) say('Uploading… ' + Math.round(e.loaded / e.total * 100) + '%'); };
      x.onload = function () {
        var d = null;
        try { d = JSON.parse(x.responseText); } catch (err) { d = null; }
        if (d && d.ok) { say('Photo saved.', 'ok'); setTimeout(function () { location.reload(); }, 600); return; }
        say((d && d.error) || 'Upload failed (' + x.status + '). Tap the button to try again.', 'bad');
        fileIn.value = '';
      };
      x.onerror = function () { say('No connection. Move to a spot with signal and tap the button to try again.', 'bad'); fileIn.value = ''; };
      x.timeout = 120000;
      x.ontimeout = function () { say('The upload took too long. Tap the button to try again.', 'bad'); fileIn.value = ''; };
      x.send(fd);
    };
    fileIn.addEventListener('change', function () {
      var f = fileIn.files && fileIn.files[0];
      if (!f) return;
      say('Preparing the photo…');
      shrink(f).then(send);
    });
  }
  var box = document.getElementById('arows');
  if (!box || !window.fetch) return;
  var flt = document.getElementById('flt');
  if (flt) flt.addEventListener('input', function () {
    var q = flt.value.trim().toLowerCase();
    box.querySelectorAll('.arow').forEach(function (r) { r.style.display = !q || r.getAttribute('data-name').indexOf(q) !== -1 ? '' : 'none'; });
  });
  box.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.classList.contains('astat') || f.querySelector('input[name=note]')) return;
    e.preventDefault();
    var row = f.closest('.arow');
    var btns = row.querySelectorAll('.astat button');
    btns.forEach(function (b) { b.disabled = true; });
    fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        btns.forEach(function (b) { b.disabled = false; });
        if (!d.ok) { alert(d.error || 'Could not save.'); return; }
        row.className = 'arow a-' + d.status;
        row.querySelectorAll('.astat button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-s') === d.status); });
        var n = row.querySelector('.xnote'); if (n) n.textContent = '';
        ['present', 'late', 'excused', 'absent', 'unmarked'].forEach(function (k) { var el = document.getElementById('c-' + k); if (el) el.textContent = d.counts[k]; });
      })
      .catch(function () { btns.forEach(function (b) { b.disabled = false; }); alert('No connection. Your last tap may not be saved. Reload to check.'); });
  });
})();
