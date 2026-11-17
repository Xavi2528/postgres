// Albarà de Venda: línies com FACWIN (codi d'article → descripció, preu i IVA; import al moment; línia nova al final).
(function () {
  'use strict';
  var form = document.querySelector('form.albara'); if (!form) return;
  var tbody = document.querySelector('#linies tbody'), plantilla = document.getElementById('nova-linia');
  var cli = document.getElementById('alb_cli'), clidades = document.getElementById('clidades');
  var nfila = tbody ? tbody.rows.length : 0;
  function num(v) { v = String(v || '').replace(',', '.'); var n = parseFloat(v); return isNaN(n) ? 0 : n; }
  function fix(n, d) { return (Math.round(n * Math.pow(10, d)) / Math.pow(10, d)).toFixed(d); }
  function api(params) {
    return fetch('api.php?' + params, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json(); });
  }
  function recalcula(tr) {
    var q = function (c) { return tr.querySelector('.' + c); };
    if (!q('can')) return;
    var imp = (num(q('can').value) - num(q('dev').value)) * num(q('pre').value) * (1 - num(q('dto').value) / 100);
    q('imp').textContent = (q('art').value || q('des').value) ? fix(imp, 2) : '';
    var t = 0; tbody.querySelectorAll('td.imp').forEach(function (td) { t += num(td.textContent); });
    var p = document.getElementById('provisional'); if (!p) { p = document.createElement('p'); p.id = 'provisional'; p.className = 'mut'; document.getElementById('totals').after(p); }
    p.textContent = 'Suma de línies (abans de desar): ' + fix(t, 2).replace('.', ',') + ' €';
  }
  function afegeixFila() {
    if (!plantilla) return;
    var html = plantilla.innerHTML.replace(/\[9999\]/g, '[' + (nfila++) + ']');
    tbody.insertAdjacentHTML('beforeend', html);
  }
  if (!tbody || !plantilla || !plantilla.innerHTML.trim()) return;     // albarà facturat: només consulta

  tbody.addEventListener('input', function (ev) {
    var tr = ev.target.closest('tr'); if (!tr) return;
    if (tr === tbody.lastElementChild && (ev.target.classList.contains('art') || ev.target.classList.contains('des')) && ev.target.value) afegeixFila();
    recalcula(tr);
  });
  tbody.addEventListener('change', function (ev) {
    if (!ev.target.classList.contains('art')) return;
    var tr = ev.target.closest('tr'), art = ev.target.value.trim(); if (!art) return;
    api('f=preu&art=' + encodeURIComponent(art) + '&cli=' + encodeURIComponent(cli ? cli.value : '')).then(function (d) {
      if (d.error) { ev.target.setCustomValidity(d.error); ev.target.reportValidity(); return; }
      ev.target.setCustomValidity('');
      tr.querySelector('.des').value = d.des; tr.querySelector('.pre').value = fix(d.pre, 2); tr.querySelector('.iva').value = d.iva;
      if (!tr.querySelector('.dto').value) tr.querySelector('.dto').value = fix(d.dto, 2);
      recalcula(tr);
      var can = tr.querySelector('.can'); can.focus(); can.select();
    }).catch(function () {});
  });
  tbody.addEventListener('click', function (ev) {
    var b = ev.target.closest('button.treu'); if (!b) return;
    var tr = b.closest('tr'); if (tr === tbody.lastElementChild) { tr.querySelectorAll('input:not([readonly])').forEach(function (i) { i.value = ''; }); recalcula(tr); return; }
    tr.remove(); recalcula(tbody.lastElementChild);
  });
  if (cli) cli.addEventListener('change', function () {
    var c = cli.value.trim(); if (!c) return;
    api('f=client&c=' + encodeURIComponent(c)).then(function (d) {
      clidades.innerHTML = '';
      if (d.error) { clidades.textContent = d.error; cli.setCustomValidity(d.error); cli.reportValidity(); return; }
      cli.setCustomValidity('');
      [d.raz, d.nom, d.dom, [d.dni, d.tel].filter(Boolean).join('  ')].forEach(function (t, i) { var s = document.createElement(i ? 'span' : 'b'); s.textContent = t || ''; clidades.appendChild(s); clidades.appendChild(document.createElement('br')); });
      if (d.via && form.alb_via && !form.alb_via.value) form.alb_via.value = d.via;
    }).catch(function () {});
  });
  // Ins = albarà nou
  document.addEventListener('keydown', function (e) { if (e.key === 'Insert') location = 'albara.php?nou=1'; });
})();
