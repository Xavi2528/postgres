// Factures Emeses: número → data → client → línies fetes a mà (codi d'article → descripció, preu de la tarifa del client, IVA).
// Com els albarans: Enter de camp en camp, Enter al codi buit avisa, F2 tots els articles, F3 articles del client, F8/Ins línies,
// Copiar factura anterior, Sortir/Esc pregunten Desar o Sortir (erp.js).
(function () {
  'use strict';
  var form = document.querySelector('form.facvenda'); if (!form) return;
  var tbody = document.querySelector('#linies tbody'), plantilla = document.getElementById('nova-linia');
  var cli = document.getElementById('alb_cli'), cd = document.querySelectorAll('#clidades .cd'), codi = document.getElementById('codi'), fec = document.getElementById('alb_fec');
  var nfila = tbody.rows.length, actual = null, b;
  function pregunta(t, avis) { return window.erpPregunta(t, avis); }
  function num(v) { var n = parseFloat(String(v || '').replace(',', '.')); return isNaN(n) ? 0 : n; }
  function api(p) { return fetch('api.php?' + p, { credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json(); }); }
  function q(tr, c) { return tr.querySelector('.' + c); }
  function buida(tr) { return !q(tr, 'art').value.trim() && !q(tr, 'des').value.trim(); }
  function recalcula(tr) { if (!tr || !q(tr, 'can')) return; var i = (num(q(tr, 'can').value) - (q(tr, 'dev') ? num(q(tr, 'dev').value) : 0)) * num(q(tr, 'pre').value) * (1 - num(q(tr, 'dto').value) / 100); q(tr, 'imp').textContent = buida(tr) ? '' : i.toFixed(2); }
  function afegeix() { if (plantilla && plantilla.innerHTML.trim()) tbody.insertAdjacentHTML('beforeend', plantilla.innerHTML.replace(/\[9999\]/g, '[' + (nfila++) + ']')); return tbody.lastElementChild; }
  function enfoca(tr) { var a = tr && q(tr, 'art'); if (a) { a.focus(); a.select(); } }
  function serie() { var s = document.getElementById('alb_serie') || document.getElementById('serie'); return (s && s.value) || 'A'; }
  var obert = !!(plantilla && plantilla.innerHTML.trim());

  // Número: existeix → l'obre; no existeix → pregunta si es dona d'alta; buit/igual → Data
  codi.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation();
    var v = codi.value.trim();
    if (v === '' && form.dataset.k) { location = 'factura.php?nou=1'; return; }   // 2.384 NORMA GENERAL: en blanc + Intro → factura nova
    if (v === '' || v === String(form.dataset.num || '')) { fec.focus(); return; }
    if (!/^\d+$/.test(v)) return;
    api('f=factures&q=' + encodeURIComponent(v)).then(function (d) {
      var x = (d.files || []).filter(function (f) { return f.c === serie() + v; })[0];
      if (x) { location = 'factura.php?k=' + encodeURIComponent(x.c); return; }
      pregunta(form.dataset.msgAlta.replace('%s', serie() + '-' + v)).then(function (si) { if (si) location = 'factura.php?nou=1&num=' + v; else { codi.value = form.dataset.num || ''; codi.select(); } });
    });
  });
  // Client: les seves dades
  if (cli && !cli.readOnly) cli.addEventListener('change', function () {
    var c = cli.value.trim(); if (!c) return;
    api('f=client&c=' + encodeURIComponent(c)).then(function (d) {
      cd.forEach(function (s) { s.textContent = ''; });
      if (d.error) { pregunta(d.error, true).then(function () { cli.value = ''; cli.focus(); }); return; }
      [d.raz, d.nom, d.dom, d.dni, d.tel].forEach(function (t, i) { if (cd[i]) cd[i].textContent = t || ''; });
    });
  });
  // Article: descripció, preu de la tarifa del client, IVA i dte; si no existeix, avís i s'esborra
  tbody.addEventListener('change', function (ev) {
    var i = ev.target; if (!i.classList.contains('art')) return;
    var tr = i.closest('tr'), v = i.value.trim(); if (!v) return;
    api('f=preu&art=' + encodeURIComponent(v) + '&cli=' + encodeURIComponent(cli.value)).then(function (d) {
      if (d.error) { pregunta(d.error, true).then(function () { i.value = ''; i.focus(); }); return; }
      q(tr, 'des').value = d.des; q(tr, 'pre').value = num(d.pre).toFixed(2); q(tr, 'iva').value = d.iva; if (!q(tr, 'dto').value && num(d.dto)) q(tr, 'dto').value = num(d.dto).toFixed(2);
      var e1 = q(tr, 'en1'); if (e1 && !e1.value && num(d.env)) e1.value = num(d.env).toFixed(2);   // envàs de l'article
      recalcula(tr); var c = (num(d.env) && veuCx() && q(tr, 'uni')) ? q(tr, 'uni') : q(tr, 'can'); c.focus(); c.select();   // amb envàs: a Caixa (com FACWIN)
    });
  });
  tbody.addEventListener('input', function (ev) {
    var tr = ev.target.closest('tr'); if (!tr) return;
    if (ev.target.classList.contains('uni') || ev.target.classList.contains('en1')) {   // Caixa × Env. = Quantitat
      var u = num(q(tr, 'uni').value), e = num(q(tr, 'en1').value); if (u && e) q(tr, 'can').value = (u * e).toFixed(3);
    }
    recalcula(tr); if (tr === tbody.lastElementChild && !buida(tr)) afegeix();
  });
  // Botó «Caixa i envàs: Sí/No» (com Compres i Albarans; el mateix record en aquest navegador que l'albarà)
  var bcx = document.getElementById('bcxenv');
  function veuCx() { return !form.classList.contains('sensecx'); }
  if (bcx) {
    var posaCx = function (veu) { form.classList.toggle('sensecx', !veu); bcx.setAttribute('aria-pressed', veu ? 'true' : 'false');
      var tx = bcx.querySelector('.ftxt') || bcx.querySelector('.sino'); if (tx) tx.textContent = veu ? (form.dataset.msgSi || 'Envàs SÍ') : (form.dataset.msgNo || 'Envàs NO');
      bcx.classList.toggle('envsi', veu); bcx.classList.toggle('envno', !veu); };   // botó de la barra: verd SÍ / vermell NO
    var vc = form.dataset.cxdef === '1'; try { var g = localStorage.getItem('erp_venda_cx'); if (g !== null) vc = g === '1'; } catch (e) {}
    posaCx(vc);
    bcx.addEventListener('click', function () { var n = !veuCx(); posaCx(n); try { localStorage.setItem('erp_venda_cx', n ? '1' : '0'); } catch (e) {} });
  }
  tbody.addEventListener('focusin', function (ev) { actual = ev.target.closest('tr'); });
  tbody.addEventListener('keydown', function (ev) {
    var i = ev.target;
    if (ev.key === 'Enter' && i.classList.contains('art') && !i.readOnly && i.value.trim() === '') {   // codi buit: avís i no es mou (com FACWIN)
      ev.preventDefault(); ev.stopPropagation(); pregunta(form.dataset.msgNocodi, true).then(function () { i.focus(); }); return; }
    if (ev.key !== 'ArrowDown' && ev.key !== 'ArrowUp') return; var tr = i.closest('tr'); if (!tr) return; ev.preventDefault(); recalcula(tr);
    var d = ev.key === 'ArrowDown' ? tr.nextElementSibling : tr.previousElementSibling; if (!d && ev.key === 'ArrowDown') { if (buida(tr)) return; d = afegeix(); } enfoca(d);
  });
  function esborra() { var tr = actual; if (!tr || !tbody.contains(tr) || buida(tr) || tr.classList.contains('dalb')) return;   // les dels albarans no
    pregunta(form.dataset.msgTreu.replace('%s', (q(tr, 'art').value + ' ' + q(tr, 'des').value).trim())).then(function (si) { if (!si) return;
      if (tr === tbody.lastElementChild) tr.querySelectorAll('input').forEach(function (x) { x.value = ''; }); else tr.remove(); actual = null; enfoca(tbody.lastElementChild); }); }
  // Inserir (+ / Ins): línia nova a sobre de la línia on s'és i s'obre la cerca d'articles; si no se'n tria cap, la línia es treu (no queda en blanc)
  function insereix() { var tr = actual && tbody.contains(actual) && !actual.classList.contains('dalb') ? actual : null; var h = plantilla.innerHTML.replace(/\[9999\]/g, '[' + (nfila++) + ']');
    if (tr) tr.insertAdjacentHTML('beforebegin', h); else tbody.insertAdjacentHTML('beforeend', h);
    var nova = tr ? tr.previousElementSibling : tbody.lastElementChild; enfoca(nova); actual = nova;
    var a = q(nova, 'art'); if (!a || !window.erpCercaCamp) return;
    window.erpCercaCamp(a, { tipus: 'articles', titol: form.dataset.msgArts, extra: '&venda=1' });   // només articles de venda
    var d = document.getElementById('dcamp');
    if (d) d.addEventListener('close', function () { setTimeout(function () { if (nova.isConnected && buida(nova) && nova !== tbody.lastElementChild) { nova.remove(); actual = null; enfoca(tbody.lastElementChild); } }, 120); }, { once: true });
  }

  // Lupes: F3 articles del client (el que ha comprat), F2 tots els articles
  function filaDesti() { var tr = actual && tbody.contains(actual) && !q(actual, 'art').value.trim() ? actual : null;
    if (!tr) { tr = tbody.lastElementChild; if (!tr || !buida(tr)) tr = afegeix(); } return tr; }
  function senseCli() { if (cli.value.trim()) return false; pregunta(form.dataset.msgCli, true).then(function () { cli.focus(); }); return true; }
  function lupaCli() { if (senseCli()) return; window.erpCercaCamp(q(filaDesti(), 'art'), { tipus: 'artclient', titol: form.dataset.msgArtc, extra: '&cli=' + encodeURIComponent(cli.value.trim()) }); }
  function lupaTots() { window.erpCercaCamp(q(filaDesti(), 'art'), { tipus: 'articles', titol: form.dataset.msgArts, extra: '&venda=1' }); }   // només de venda
  if ((b = document.getElementById('bartc'))) b.addEventListener('click', lupaCli);
  if ((b = document.getElementById('barts'))) b.addEventListener('click', lupaTots);

  // Copiar factura anterior del client: tria i se n'afegeixen les línies al final
  function tria(files, titol) {
    return new Promise(function (resol) {
      var d = document.createElement('dialog'); d.className = 'dcerca ample';
      d.innerHTML = '<div class="ftitol"><b></b><span class="sp"></span><form method="dialog"><button class="ftancar" aria-label="Tancar"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></button></form></div><div class="dcos"><ul class="resultats cols" role="listbox"></ul></div>';
      d.querySelector('b').textContent = titol || '';
      var ul = d.querySelector('ul'), sel = 0, triat = null;
      files.forEach(function (f, i) { var li = document.createElement('li'), a = document.createElement('a'); a.href = '#'; a.dataset.i = i;
        var c1 = document.createElement('span'); c1.className = 'rc'; var c2 = document.createElement('span'); c2.textContent = f.r; var s = document.createElement('small'); s.textContent = f.n || '';
        a.appendChild(c1); a.appendChild(c2); a.appendChild(s); li.appendChild(a); ul.appendChild(li); });
      var ll = ul.querySelectorAll('a'); ll[0].classList.add('sel');
      function mou(n) { ll[sel].classList.remove('sel'); sel = (sel + n + ll.length) % ll.length; ll[sel].classList.add('sel'); ll[sel].focus(); }
      d.addEventListener('keydown', function (ev) { ev.stopPropagation();
        if (ev.key === 'ArrowDown') { ev.preventDefault(); mou(1); } else if (ev.key === 'ArrowUp') { ev.preventDefault(); mou(-1); } else if (ev.key === 'Enter') { ev.preventDefault(); triat = files[sel]; d.close(); } });
      ul.addEventListener('click', function (ev) { var a = ev.target.closest('a'); if (a) { ev.preventDefault(); triat = files[+a.dataset.i]; d.close(); } });
      d.addEventListener('click', function (ev) { if (ev.target === d) d.close(); });
      d.addEventListener('close', function () { d.remove(); resol(triat); });
      document.body.appendChild(d); d.showModal(); ll[0].focus();
    });
  }
  if ((b = document.getElementById('bcopc'))) b.addEventListener('click', function () {
    if (senseCli()) return;
    api('f=factures_cli&c=' + encodeURIComponent(cli.value.trim()) + '&no=' + encodeURIComponent(form.dataset.k || '')).then(function (d) {
      if (!(d.files || []).length) { pregunta(form.dataset.msgCopCap, true); return; }
      tria(d.files, form.dataset.msgCopTitol).then(function (f) {
        if (!f) return;
        api('f=factura_linies&k=' + encodeURIComponent(f.c)).then(function (d2) {
          while (tbody.lastElementChild && buida(tbody.lastElementChild) && tbody.rows.length > 1) tbody.lastElementChild.remove();
          var fixa = function (tr, c, v) { var i = tr.querySelector('input[name$="[' + c + ']"]'); if (i) i.value = v == null ? '' : v; };
          (d2.linies || []).forEach(function (l) { var tr = tbody.lastElementChild; if (!tr || !buida(tr)) tr = afegeix();
            fixa(tr, 'art', l.art); fixa(tr, 'des', l.des); fixa(tr, 'can', num(l.can).toFixed(3)); fixa(tr, 'pre', num(l.pre).toFixed(2)); fixa(tr, 'dto', num(l.dto) ? num(l.dto).toFixed(2) : ''); fixa(tr, 'iva', num(l.iva)); recalcula(tr); });
          enfoca(afegeix());
        });
      });
    }).catch(function () {});
  });

  document.addEventListener('keydown', function (ev) {
    if (document.querySelector('dialog[open]') || !obert) return;
    if (ev.key === 'F8') { ev.preventDefault(); esborra(); } else if (ev.key === 'Insert') { ev.preventDefault(); insereix(); }
    // 2.457 (l'usuari): F3 fora; només F2, segons el camp actiu (erp.js)
  });
  if ((b = document.getElementById('bf8'))) b.addEventListener('click', esborra); if ((b = document.getElementById('bins'))) b.addEventListener('click', insereix);
  if ((b = document.getElementById('besb'))) b.addEventListener('click', function () { pregunta(form.dataset.msgEsb).then(function (si) { if (si) document.getElementById('fesb').submit(); }); });
  document.addEventListener('DOMContentLoaded', function () {   // erp.js es carrega després d'aquest fitxer
    window.erpSortidaDocument({ form: form, urlNou: 'factura.php?nou=1', potDesar: obert,
      teContingut: function () { return !!form.dataset.k || cli.value.trim() !== '' || Array.prototype.some.call(tbody.rows, function (tr) { return !buida(tr); }); } });
  });
})();
