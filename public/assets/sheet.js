// Collection sheet: tick without reloading, filter by name. Everything still works without JavaScript.
(function () {
  var box = document.getElementById('srows');
  var flt = document.getElementById('flt');
  if (flt && box) {
    flt.addEventListener('input', function () {
      var q = flt.value.trim().toLowerCase();
      box.querySelectorAll('.srow').forEach(function (r) {
        r.style.display = !q || r.getAttribute('data-name').indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });
  if (!box || !window.fetch) return;
  box.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.classList.contains('tickform')) return;
    e.preventDefault();
    var btn = f.querySelector('button');
    var row = f.closest('.srow');
    btn.disabled = true;                                   // blocks a double tap
    fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) { alert(d.error || 'Could not save that tick.'); btn.disabled = false; return; }
        var on = d.state === 'ticked';
        row.classList.toggle('s-ticked', on);
        row.classList.toggle('s-open', !on);
        btn.textContent = on ? '✔' : '';
        f.querySelector('input[name=on]').value = on ? '0' : '1';
        row.querySelector('.amt .a').textContent = on ? d.amount : row.querySelector('.amt .a').textContent;
        document.getElementById('s-count').textContent = d.count;
        document.getElementById('s-total').textContent = d.total;
        btn.disabled = false;
      })
      .catch(function () { alert('No connection. Your last tick may not be saved. Reload the page to check.'); btn.disabled = false; });
  });
})();
