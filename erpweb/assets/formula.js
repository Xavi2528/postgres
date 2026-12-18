// Entrada Fórmula: codi + Enter (obre o dona d'alta), línies amb fletxes, F8 / Ins, F2 per cercar l'article o la despesa,
// G marca la línia com a despesa (vermell = fixa, verd = percentual), totals al moment (com FACWIN).
(function () {
  'use strict';
  var form = document.querySelector('form.formula'); if (!form) return;
  var tbody = document.querySelector('#linies tbody'), plantilla = document.getElementById('nova-linia'), codi = document.getElementById('codi');
  var nfila = tbody.rows.length + 1;
  function pregunta(t, avis) { return window.erpPregunta(t, avis); }
  function num(v) { var n = parseFloat(String(v || '').replace(',', '.')); return isNaN(n) ? 0 : n; }
  function api(p) { return fetch('api.php?' + p, { credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json(); }); }
  function q(tr, c) { return tr.querySelector('.' + c); }
  function esG(tr) { return q(tr, 'g').checked; }
  function buida(tr) { return !q(tr, 'art').value.trim() && !q(tr, 'des').value.trim(); }
  function f2(x) { return (Math.round(x * 100) / 100).toFixed(2); }
  function fn(x, d) { return String(Math.round(x * Math.pow(10, d)) / Math.pow(10, d)); }
  function afegeix() { tbody.insertAdjacentHTML('beforeend', plantilla.innerHTML.replace(/\[9999\]/g, '[' + (nfila++) + ']')); return tbody.lastElementChild; }
  function enfoca(tr, c) { var a = tr && q(tr, c || 'art'); if (a) { a.focus(); if (a.tagName === 'TEXTAREA') a.setSelectionRange(a.value.length, a.value.length); else a.select(); } }
  // 2.825 (l'usuari: «entre las líneas, campos memos para dividir los procesos; si hacemos intro sin código hemos de escribir»): línia sense codi = memo.
  // A baix, el resum: «Línia 3: explicació». Una línia sense codi però amb quantitat (de FACWIN, pesa a la massa) continua com una d'article.
  function esMemo(tr) { return !esG(tr) && !q(tr, 'art').value.trim() && num(q(tr, 'can').value) === 0 && (tr.dataset.mem === '1' || q(tr, 'des').value.trim() !== ''); }
  function alt(t) { t.style.height = 'auto'; t.style.height = Math.max(24, t.scrollHeight) + 'px'; }
  function numera() {
    var n = 0, R = document.getElementById('resum'); R.textContent = '';
    Array.prototype.forEach.call(tbody.rows, function (tr) {
      var m = esMemo(tr), d = q(tr, 'des'), v = !buida(tr); q(tr, 'nl').textContent = v ? ++n : '';
      if ((tr.className === 'mem') !== m) tipus(tr);
      d.closest('td').colSpan = m ? 8 : 1; d.placeholder = m ? form.dataset.mem : ''; alt(d);
      if (m && v) { var p = document.createElement('p'), b = document.createElement('b'); b.textContent = R.dataset.t + ' ' + n + ': '; p.appendChild(b); p.appendChild(document.createTextNode(d.value.trim())); p.onclick = function () { enfoca(tr, 'des'); tr.scrollIntoView({block: 'center'}); }; R.appendChild(p); }
    });
    R.hidden = !R.firstChild;
  }
  function tipus(tr) {
    var g = esG(tr), pc = g && num(q(tr, 'dto').value) !== 0;
    tr.className = g ? (pc ? 'gpc' : 'gfix') : esMemo(tr) ? 'mem' : ''; q(tr, 'dto').disabled = !g; q(tr, 'art').dataset.cerca = g ? 'despeses' : 'articles';
    q(tr, 'codm').disabled = g;
    // 2.823 (l'usuari: «ves los gastos i donde afectan»): a les despeses per %, sobre què es calculen
    var af = q(tr, 'afe'), on = [tr.dataset.base === '1' ? form.dataset.afeMp : '', tr.dataset.fix === '1' ? form.dataset.afeT : ''].filter(Boolean);
    af.textContent = !pc ? '' : on.length ? form.dataset.afeSob + ' ' + on.join(' + ') : '⚠ ' + form.dataset.afeCap; af.classList.toggle('afno', pc && !on.length);
  }
  // 2.822: cada línia té la seva mesura; tot es passa a GRAMS (equivalència en quilos × 1000). El preu és per quilo, o per unitat si la mesura va per unitats
  function mesura(tr) { var o = q(tr, 'codm').selectedOptions[0]; return { eq: o ? num(o.dataset.eq) || 1 : 1, uni: !!o && o.dataset.uni === '1' }; }
  function grams(tr) { return num(q(tr, 'can').value) * mesura(tr).eq * 1000; }
  // Càlculs com FACWIN: Base = articles; Despeses Fixes = despeses sense %; Despeses = % sobre la Base i/o les Fixes
  function calcula() {
    var files = Array.prototype.slice.call(tbody.rows), sGr = 0, s1 = 0, s2 = 0, s3 = 0;
    files.forEach(function (tr) {
      if (buida(tr)) { q(tr, 'imp').textContent = ''; return; }
      var can = num(q(tr, 'can').value), imp = num(q(tr, 'pre').value) * can;
      if (!esG(tr)) { var m = mesura(tr); if (!m.uni) imp *= m.eq; sGr += grams(tr); s1 += Math.round(imp * 100) / 100; q(tr, 'imp').textContent = f2(imp); }
      else if (num(q(tr, 'dto').value) === 0) { s2 += Math.round(imp * 100) / 100; q(tr, 'imp').textContent = f2(imp); }
    });
    s1 = Math.round(s1 * 100) / 100; s2 = Math.round(s2 * 100) / 100;
    files.forEach(function (tr) {
      if (buida(tr)) { q(tr, 'can2').textContent = ''; q(tr, 'cme').textContent = ''; return; }
      var d = num(q(tr, 'dto').value);
      if (!esG(tr)) { q(tr, 'can2').textContent = sGr ? fn(grams(tr) * 100 / sGr, 2) : '0'; q(tr, 'cme').textContent = fn(grams(tr), 2); return; }
      q(tr, 'can2').textContent = ''; q(tr, 'cme').textContent = '';
      if (d !== 0) { var x = 0; if (tr.dataset.base === '1') x += Math.round(s1 * d) / 100; if (tr.dataset.fix === '1') x += Math.round(s2 * d) / 100; s3 += x; q(tr, 'imp').textContent = f2(x); }
    });
    s3 = Math.round(s3 * 100) / 100; var pts = s1 + s2 + s3;
    var p = function (x) { return x && pts ? f2(x * 100 / pts) : '0.00'; };
    document.getElementById('t1').textContent = f2(s1); document.getElementById('p1').textContent = p(s1);
    document.getElementById('t2').textContent = f2(s2); document.getElementById('p2').textContent = p(s2);
    document.getElementById('t3').textContent = f2(s3); document.getElementById('p3').textContent = p(s3);
    document.getElementById('tpts').textContent = f2(pts); document.getElementById('tcan').textContent = fn(sGr / 1000, 3);
    numera();
  }
  var dd = document.getElementById('ddesp'), ddFila = null;
  function obreDesp(tr) { ddFila = tr && tbody.contains(tr) && buida(tr) ? tr : null; if (dd && !dd.open) dd.showModal(); }
  // Codi + Enter: obre la fórmula o pregunta si es dona d'alta
  codi.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation();
    var v = codi.value.trim();
    if (v === '' && form.dataset.cod) { location = (form.dataset.urlNou || 'formula.php') + '?nou=1'; return; }   // 2.384 NORMA GENERAL: en blanc + Intro → fórmula nova
    if (v === '' || v === form.dataset.cod) { var n = document.getElementById('for_des'); n.focus(); n.select(); return; }
    if (!/^\d+([.,]\d{1,2})?$/.test(v)) return; v = v.replace(',', '.');
    api('f=formula_num&c=' + encodeURIComponent(v)).then(function (d) {
      if (d.existeix) { location = 'formula.php?c=' + encodeURIComponent(v); return; }
      pregunta(form.dataset.msgAlta.replace('%s', v)).then(function (si) { if (si) location = 'formula.php?nou=1&c=' + encodeURIComponent(v); else { codi.value = form.dataset.cod || ''; codi.select(); } });
    });
  });
  // Article o despesa: descripció, preu, mesura; si no existeix, avís i s'esborra
  tbody.addEventListener('change', function (ev) {
    var i = ev.target, tr = i.closest('tr'); if (!tr) return;
    if (i.classList.contains('g')) {   // 2.822: canviar el tipus de la línia. Buida: surten els conceptes. Amb codi: el codi ja no val (article i concepte són llistes diferents), es pregunta
      if (!q(tr, 'art').value.trim()) { tipus(tr); if (i.checked && buida(tr)) obreDesp(tr); else calcula(); return; }
      var g1 = i.checked; i.checked = !g1;
      pregunta(form.dataset.msgTipus.replace('%s', (q(tr, 'art').value + ' ' + q(tr, 'des').value).trim())).then(function (si) { if (!si) return;
        ['art', 'des', 'pre', 'can', 'dto', 'codm'].forEach(function (c) { q(tr, c).value = ''; }); i.checked = g1; tipus(tr); calcula(); if (g1) obreDesp(tr); else enfoca(tr); });
      return;
    }
    if (!i.classList.contains('art')) return;
    var v = i.value.trim(), mg = /^g\s*(\d*)$/i.exec(v); if (!v) return;
    if (mg) { q(tr, 'g').checked = true; tipus(tr); i.value = v = mg[1]; if (!v) { obreDesp(tr); return; } }   // 2.822: «G» = llista de conceptes, «G6» = el concepte 6
    api('f=' + (esG(tr) ? 'despesa' : 'formart') + '&c=' + encodeURIComponent(v)).then(function (d) {
      if (d.error) { pregunta(d.error, true).then(function () { i.value = ''; i.focus(); }); return; }
      q(tr, 'des').value = d.des;
      if (esG(tr)) { tr.dataset.base = d.base ? '1' : '0'; tr.dataset.fix = d.fix ? '1' : '0'; if (d.pre !== null) q(tr, 'pre').value = d.pre.toFixed(2); else if (!q(tr, 'pre').value) q(tr, 'pre').value = '0.00';
        if (!d.pre && d.dto) q(tr, 'dto').value = d.dto; }
      else { q(tr, 'pre').value = d.pre.toFixed(2); q(tr, 'codm').value = d.codm || ''; }
      tipus(tr); calcula(); enfoca(tr, esG(tr) && num(q(tr, 'dto').value) !== 0 ? 'dto' : 'can');
    });
  });
  tbody.addEventListener('input', function (ev) { var tr = ev.target.closest('tr'); if (ev.target.classList.contains('dto')) tipus(tr); calcula(); if (tr === tbody.lastElementChild && !buida(tr)) afegeix(); });
  var actual = null; tbody.addEventListener('focusin', function (ev) { actual = ev.target.closest('tr'); });
  // 2.821: l'icona Articles de la capçalera obre l'article de la línia on és el cursor (una despesa no és cap article: obre Articles en blanc)
  var aArt = document.querySelector('.finestra .feines a[href^="articles.php"]'), artBase = aArt ? aArt.getAttribute('href') : '';
  function enllacArt() {
    if (!aArt) return;
    var c = actual && tbody.contains(actual) && !esG(actual) ? q(actual, 'art').value.trim() : '';
    aArt.setAttribute('href', /^[1-9]\d*$/.test(c) ? artBase + (artBase.indexOf('?') < 0 ? '?' : '&') + 'c=' + c : artBase);
  }
  if (aArt) ['pointerdown', 'focus', 'click'].forEach(function (n) { aArt.addEventListener(n, enllacArt, true); });
  // Enter passa de camp; després de la Quantitat (o el %), a la línia següent. Fletxes amunt/avall entre línies.
  tbody.addEventListener('keydown', function (ev) {
    var tr = ev.target.closest('tr'); if (!tr) return;
    if (ev.key === 'Enter') {
      ev.stopPropagation(); var c = ev.target.classList, t = ev.target;
      if (c.contains('des') && tr.className === 'mem') {   // memo: Intro = ratlla nova; en una ratlla buida al final (o amb Ctrl), línia següent
        if (!ev.ctrlKey && !(t.selectionStart === t.value.length && /(^|\n)[ \t]*$/.test(t.value))) return;
        ev.preventDefault(); t.value = t.value.replace(/\s+$/, ''); var s = tr.nextElementSibling || (t.value ? afegeix() : null); if (!t.value) delete tr.dataset.mem; calcula(); enfoca(s || tr); return;
      }
      ev.preventDefault();
      if (c.contains('art')) { if (!ev.target.value.trim()) { if (!esG(tr)) { tr.dataset.mem = '1'; numera(); } enfoca(tr, 'des'); } else enfoca(tr, esG(tr) && num(q(tr, 'dto').value) !== 0 ? 'dto' : 'can'); return; }
      if (c.contains('des')) { enfoca(tr, 'pre'); return; }
      if (c.contains('pre')) { enfoca(tr, 'can'); return; }
      if (c.contains('can') && esG(tr)) { enfoca(tr, 'dto'); return; }
      if (buida(tr)) return; var d = tr.nextElementSibling || afegeix(); enfoca(d); return;
    }
    if ((ev.key !== 'ArrowDown' && ev.key !== 'ArrowUp') || ev.target.classList.contains('codm')) return;
    if (ev.target.tagName === 'TEXTAREA') { var ta = ev.target, av = ev.key === 'ArrowDown'; if (av ? ta.value.indexOf('\n', ta.selectionEnd) >= 0 : ta.value.slice(0, ta.selectionStart).indexOf('\n') >= 0) return; }   // dins del memo, les fletxes es mouen pel text
    ev.preventDefault();
    var d2 = ev.key === 'ArrowDown' ? tr.nextElementSibling : tr.previousElementSibling; if (!d2 && ev.key === 'ArrowDown') { if (buida(tr)) return; d2 = afegeix(); } enfoca(d2);
  });
  function esborra() { var tr = actual; if (!tr || !tbody.contains(tr) || buida(tr)) return;
    pregunta(form.dataset.msgTreu.replace('%s', (q(tr, 'art').value + ' ' + q(tr, 'des').value).trim())).then(function (si) { if (!si) return;
      if (tr === tbody.lastElementChild) { delete tr.dataset.mem; tr.querySelectorAll('input,textarea').forEach(function (x) { if (x.type === 'checkbox') x.checked = false; else x.value = ''; }); q(tr, 'codm').value = ''; tipus(tr); } else tr.remove();
      actual = null; calcula(); enfoca(tbody.lastElementChild); }); }
  function insereix() { var tr = actual && tbody.contains(actual) ? actual : null; var h = plantilla.innerHTML.replace(/\[9999\]/g, '[' + (nfila++) + ']');
    if (tr) tr.insertAdjacentHTML('beforebegin', h); else tbody.insertAdjacentHTML('beforeend', h); calcula(); enfoca(tr ? tr.previousElementSibling : tbody.lastElementChild); }
  function util(acc) { document.getElementById('uaccio').value = acc; document.getElementById('futil').submit(); }
  document.addEventListener('keydown', function (ev) {
    if (document.querySelector('dialog[open]')) return;
    if (ev.key === 'F8') { ev.preventDefault(); esborra(); } else if (ev.key === 'Insert') { ev.preventDefault(); insereix(); }
  });
  var b;
  if ((b = document.getElementById('bf8'))) b.addEventListener('click', esborra);
  if ((b = document.getElementById('bins'))) b.addEventListener('click', insereix);
  if ((b = document.getElementById('besb'))) b.addEventListener('click', function () { pregunta(form.dataset.msgEsb).then(function (si) { if (si) util('esborrar'); }); });
  if ((b = document.getElementById('brecalc'))) b.addEventListener('click', function () { pregunta(form.dataset.msgRecalc).then(function (si) { if (si) util('recalcular'); }); });
  if ((b = document.getElementById('bcopia'))) b.addEventListener('click', function () {
    window.erpDemana(form.dataset.msgCopia, '').then(function (v) { v = String(v || '').trim().replace(',', '.'); if (!/^\d+(\.\d{1,2})?$/.test(v)) return;
      location = 'formula.php?' + (form.dataset.cod ? 'c=' + encodeURIComponent(form.dataset.cod) + '&' : 'nou=1&') + 'copia=' + encodeURIComponent(v); });
  });
  // 2.822: conceptes de despeses: el que es toca va a la primera línia buida, marcada G (el preu o el % els posa el mateix «change» de l'article)
  if (dd && (b = document.getElementById('bdesp'))) {
    b.addEventListener('click', function () { obreDesp(actual); });
    dd.addEventListener('close', function () { if (ddFila && buida(ddFila)) { q(ddFila, 'g').checked = false; tipus(ddFila); enfoca(ddFila); } ddFila = null; });   // tancada sense triar: la línia torna a ser d'article
    dd.addEventListener('click', function (ev) {
      if (ev.target === dd) { dd.close(); return; }
      var x = ev.target.closest('[data-d]'); if (!x) return; var tr = ddFila; ddFila = null; dd.close();
      if (!tr) { tr = tbody.lastElementChild; if (!tr || !buida(tr)) tr = afegeix(); }
      q(tr, 'g').checked = true; tipus(tr); q(tr, 'art').value = x.dataset.d; if (tr === tbody.lastElementChild) afegeix(); q(tr, 'art').dispatchEvent(new Event('change', { bubbles: true }));
    });
    var df = document.getElementById('despfit');   // a la fitxa de conceptes: si hi ha canvis sense desar, abans pregunta
    if (df) df.addEventListener('click', function (ev) { if (!window.erpCanvis || !window.erpCanvis()) return; ev.preventDefault(); dd.close();
      window.erpPregunta(form.dataset.msgPerd).then(function (si) { if (si) location = df.getAttribute('href'); }); });
  }
  tbody.addEventListener('focusout', function (ev) { var tr = ev.target.closest('tr'); if (tr && tr.dataset.mem && ev.target.classList.contains('des') && buida(tr)) { delete tr.dataset.mem; numera(); } });   // memo deixat en blanc: torna a ser una línia normal
  window.addEventListener('resize', numera);
  Array.prototype.forEach.call(tbody.rows, tipus); calcula();
})();
