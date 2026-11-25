// Plantilles i Viatges: graella article × dia (com FACWIN). Enter = camp següent; fletxes amunt/avall = mateixa columna;
// Ins / "+" = afegir article; F8 / "X" = treure l'article (pregunta al mig); a baix, l'article i els totals de la fila.
(function () {
  'use strict';
  var form = document.querySelector('form.plantilla'); if (!form) return;
  var codi = document.getElementById('codi');
  // Client triat amb F2 (cerca del camp): s'obre directament
  if (codi) codi.addEventListener('change', function () { var v = codi.value.trim(); if (v && v !== codi.defaultValue) location = codi.dataset.anar + encodeURIComponent(v); });
  function pregunta(t, avis) { return window.erpPregunta ? window.erpPregunta(t, avis) : Promise.resolve(avis ? true : confirm(t)); }
  // 25/11/2026 (l'usuari): marcar «Plantilla» només TRIA la plantilla sencera (no pregunta res, totes les línies queden marcades).
  //   Amb la casella marcada, la X (Treure, F8) pregunta si s'esborra TOTA la plantilla i demana la contrasenya del treballador.
  var marca = document.getElementById('plmarca');
  if (marca) marca.addEventListener('change', function (ev) {
    ev.stopPropagation();
    var g = document.getElementById('plgraella'); if (g) g.classList.toggle('totsel', marca.checked);
  });
  function demanaClau(fet) {
    var m = marca.dataset, d = document.createElement('dialog'); d.className = 'dclau';
    d.innerHTML = '<form method="dialog"><p><b></b></p><p class="t"></p><input type="' + (window.CSS && CSS.supports && CSS.supports('-webkit-text-security', 'disc') ? 'text' : 'password') + '" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="font-size:16px;width:100%">'
      + '<p style="text-align:right;margin:10px 0 0"><button value="no" class="sec"></button> <button value="si"></button></p></form>';
    d.querySelector('b').textContent = m.clauT; d.querySelector('.t').textContent = m.clauP;
    d.querySelector('[value=no]').textContent = m.clauNo; d.querySelector('[value=si]').textContent = m.clauSi;
    document.body.appendChild(d); var inp = d.querySelector('input');
    d.addEventListener('close', function () { var v = d.returnValue === 'si' ? inp.value : ''; d.remove(); fet(v); });
    d.showModal(); inp.focus();
  }
  function esborraTot() {
    pregunta(marca.dataset.msg).then(function (si) { if (!si) return;
      demanaClau(function (cl) { if (!cl) return;
        [['esborrar_tot', '1'], ['clau_esb', cl]].forEach(function (x) { var h = document.createElement('input'); h.type = 'hidden'; h.name = x[0]; h.value = x[1]; form.appendChild(h); });
        form.submit(); }); });
  }
  var tbody = document.querySelector('#plgraella tbody'), plantilla = document.getElementById('plnova'); if (!tbody) return;
  function num(v) { var n = parseFloat(String(v || '').replace(',', '.')); return isNaN(n) ? 0 : n; }
  var actual = null;
  function resum(tr) {
    actual = tr; if (!tr) return;
    tbody.querySelectorAll('tr.sel').forEach(function (x) { x.classList.remove('sel'); }); tr.classList.add('sel');
    var a = tr.querySelector('.art').value, d = tr.querySelector('.des').textContent, t = 0;
    tr.querySelectorAll('input.q').forEach(function (i) { t += num(i.value); });
    document.getElementById('plart').textContent = a ? a + ' - ' + d : '';
    document.getElementById('pltq').textContent = t.toFixed(3);
    document.getElementById('pltd').textContent = num(tr.dataset.dev).toFixed(3);
  }
  tbody.addEventListener('focusin', function (ev) { var tr = ev.target.closest('tr'); if (tr) resum(tr); });
  tbody.addEventListener('input', function (ev) { if (ev.target.classList.contains('q')) resum(ev.target.closest('tr')); });
  // Fletxes: mateixa columna, fila de dalt / de baix
  tbody.addEventListener('keydown', function (ev) {
    var inp = ev.target;
    // 25/11/2026 (l'usuari: «m'he quedat parat a la primera línia»): Intro a l'últim dia de l'última línia (o fletxa avall a l'última
    //   línia) obre una línia nova a sota per al següent article, com FACWIN. Si l'última línia encara no té article, no se n'obre cap altra.
    if ((ev.key === 'Enter' || ev.key === 'ArrowDown') && inp.classList.contains('q')) {
      var fila = inp.closest('tr'), qs = fila.querySelectorAll('input.q');
      if (!fila.nextElementSibling && (ev.key === 'ArrowDown' || inp === qs[qs.length - 1])) {
        ev.preventDefault(); ev.stopPropagation();
        if (fila.querySelector('.art').readOnly) afegeix();
        return;
      }
    }
    if (ev.key !== 'ArrowDown' && ev.key !== 'ArrowUp') return;
    if (!inp.classList.contains('q')) return;
    var tr = ev.key === 'ArrowDown' ? inp.closest('tr').nextElementSibling : inp.closest('tr').previousElementSibling;
    if (!tr) return; ev.preventDefault();
    var dst = tr.querySelector('input.q[data-d="' + inp.dataset.d + '"]'); if (dst) { dst.focus(); dst.select(); }
  });
  // Afegir article: fila nova a baix amb el codi (F2 per cercar-lo)
  function afegeix() {
    tbody.insertAdjacentHTML('beforeend', plantilla.innerHTML);
    var tr = tbody.lastElementChild, a = tr.querySelector('.art'); a.focus();
    tr.scrollIntoView({ block: 'nearest' });
  }
  tbody.addEventListener('change', function (ev) {
    var a = ev.target; if (!a.classList.contains('art') || a.readOnly) return;
    var tr = a.closest('tr'), v = a.value.trim(); if (!v) return;
    if (Array.prototype.some.call(tbody.querySelectorAll('input.art[readonly]'), function (x) { return x.value === v; })) {
      pregunta(form.dataset.msgJa, true).then(function () { a.value = ''; a.focus(); }); return;
    }
    fetch('api.php?f=preu&art=' + encodeURIComponent(v) + '&cli=' + encodeURIComponent(form.cli.value), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (d.error) { pregunta(d.error, true).then(function () { a.value = ''; a.focus(); }); return; }
      a.readOnly = true; a.tabIndex = -1; tr.querySelector('.des').textContent = d.des;
      tr.querySelectorAll('input.q').forEach(function (i) { i.name = 'q[' + v + '][' + i.dataset.d + ']'; });
      var q1 = tr.querySelector('input.q'); q1.focus(); q1.select(); resum(tr);
    }).catch(function () {});
  });
  // Treure article (pregunta al mig)
  function treu() {
    if (marca && marca.checked) { esborraTot(); return; }   // amb «Plantilla» marcada: tota la plantilla
    var tr = actual; if (!tr || !tbody.contains(tr)) return;
    var a = tr.querySelector('.art').value;
    if (!a || !tr.querySelector('.art').readOnly) { tr.remove(); return; }
    pregunta((form.dataset.msgTreu || '%s?').replace('%s', a + ' ' + tr.querySelector('.des').textContent)).then(function (si) {
      if (!si) return;
      var h = document.createElement('input'); h.type = 'hidden'; h.name = 'treure[]'; h.value = a; form.appendChild(h);
      var seg = tr.nextElementSibling || tr.previousElementSibling; tr.remove(); actual = null;
      if (seg) { var q = seg.querySelector('input.q'); if (q) q.focus(); }
    });
  }
  document.addEventListener('keydown', function (ev) {
    if (document.querySelector('dialog[open]')) return;
    if (ev.key === 'Insert') { ev.preventDefault(); afegeix(); } else if (ev.key === 'F8') { ev.preventDefault(); treu(); }
  });
  var bi = document.getElementById('bins'), bf = document.getElementById('bf8');
  if (bi) bi.addEventListener('click', afegeix); if (bf) bf.addEventListener('click', treu);
  var primer = tbody.querySelector('input.q'); if (primer) { resum(primer.closest('tr')); }
  // 25/11/2026 (l'usuari): després d'esborrar la plantilla (o si el client encara no en té) es queda a la plantilla del client,
  //   amb una línia nova a punt per escriure el primer article: així es fa la plantilla nova
  else afegeix();
})();
