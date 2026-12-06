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
