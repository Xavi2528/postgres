// Documents de compra: mateix ritme que l'albarà de venda (número → data → proveïdor → línies; fletxa avall; F8; Ins; Esc desa i en fa un de nou).
(function () {
  'use strict';
  var form = document.querySelector('form.compra'); if (!form) return;
  var tbody = document.querySelector('#linies tbody'), plantilla = document.getElementById('nova-linia');
  var prov = document.getElementById('alb_cli'), cd = document.querySelectorAll('#clidades .cd'), codi = document.getElementById('codi'), fec = document.getElementById('alb_fec');
  var nfila = tbody.rows.length;
  function pregunta(t, avis) { return window.erpPregunta(t, avis); }
  function num(v) { var n = parseFloat(String(v || '').replace(',', '.')); return isNaN(n) ? 0 : n; }
  function api(p) { return fetch('api.php?' + p, { credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json(); }); }
  function q(tr, c) { return tr.querySelector('.' + c); }
  function buida(tr) { return !q(tr, 'art').value.trim() && !q(tr, 'des').value.trim(); }
  // 2.374 (l'usuari, com FACWIN): l'import porta el punt verd (quantitat × P. Verd)
  // 2.376 (l'usuari, com FACWIN): fila amb «Càlcul per Caixes» (data-mu) → preu i punt verd per CAIXA: import = caixes × (preu + P. Verd)
  function recalcula(tr) { if (!tr || !q(tr, 'can')) return; var c = num(q(tr, 'can').value), u = num(q(tr, 'uni').value); if (tr.dataset.mu === '1' && u && c) c = u;
    var i = c * num(q(tr, 'pre').value) * (1 - num(q(tr, 'dto').value) / 100) + c * num(q(tr, 'pv').value); q(tr, 'imp').textContent = buida(tr) ? '' : i.toFixed(2); pacte(tr); avisPactes(); totals(); faltaLot(tr); }
  // ---- 2.628 (l'usuari: «toda la materia prima debe entrar con lote y caducidad»): als albarans, la matèria primera sense lot o caducitat, en taronja (avisa, no atura) ----
  var MP = {}; try { JSON.parse(form.dataset.mp || '[]').forEach(function (a) { MP[a] = 1; }); } catch (e) {}
  function camp(tr, c) { return tr.querySelector('input[name$="[' + c + ']"]'); }
  function faltaLot(tr) { var l = camp(tr, 'lot'); if (!l) return; var f = !!MP[parseInt(q(tr, 'art').value, 10)] && num(q(tr, 'can').value) > 0 && (!l.value.trim() || !camp(tr, 'cad').value);
    tr.classList.toggle('falot', f); if (!l.readOnly) l.title = f ? form.dataset.msgMp || '' : ''; }
  // codi de fàbrica (GS1) llegit al Lot: en surten el lot i la caducitat. Intro: lot → caducitat → lot de la línia següent
  function gs1(tr) { var l = camp(tr, 'lot'), g = window.F360lot && window.F360lot.gs1(l.value); if (!g) return false; l.value = g.lot; if (g.cad) camp(tr, 'cad').value = g.cad; faltaLot(tr); return !!(g.lot && g.cad); }
  tbody.addEventListener('change', function (ev) { if (ev.target.classList.contains('llot')) gs1(ev.target.closest('tr')); if (/\b(llot|lcad)\b/.test(ev.target.className)) faltaLot(ev.target.closest('tr')); });
  tbody.addEventListener('keydown', function (ev) { var i = ev.target, m = /\b(llot|lcad)\b/.exec(i.className || ''); if (ev.key !== 'Enter' || !m) return; var tr = i.closest('tr'); ev.preventDefault(); ev.stopPropagation();
    if (m[1] === 'llot' && !gs1(tr)) { camp(tr, 'cad').focus(); return; }
    var d = tr.nextElementSibling; if (!d) d = afegeix(); if (buida(d)) { enfoca(d); return; } actual = d; var x = camp(d, 'lot'); x.focus(); x.select(); });
  // ---- 2.377 (l'usuari): els TOTALS es calculen al moment (abans de desar), igual que en desar (compra_totals de compra.php) ----
  var reqs = {}, TT = {}; try { reqs = JSON.parse(form.dataset.reqs || '{}'); TT = JSON.parse(form.dataset.tt || '{}'); } catch (e) {}
  var tempsTot = null;
  ['alb_dto', 'alb_re'].forEach(function (id) { var e = document.getElementById(id); if (e) { e.addEventListener('input', totals); e.addEventListener('change', totals); } });
  function totals() { clearTimeout(tempsTot); tempsTot = setTimeout(fesTotals, 30); }
  function fesTotals() {
    var bx = document.getElementById('totals'); if (!bx || !tbody) return;
    var per = {}, ordre = [];
    Array.prototype.forEach.call(tbody.rows, function (tr) {
      if (buida(tr) || !q(tr, 'imp')) return;
      var iv = String(num(q(tr, 'iva').value)); if (!(iv in per)) { per[iv] = 0; ordre.push(iv); }
      per[iv] += num(q(tr, 'imp').textContent);
    });
    ordre.sort(function (a, b) { return num(a) - num(b); });
    var dto = num((document.getElementById('alb_dto') || {}).value), re = !!(document.getElementById('alb_re') || {}).checked;
    var r2 = function (v) { return Math.round((v + (v >= 0 ? 1e-9 : -1e-9)) * 100) / 100; };
    var m = function (v) { return v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var col = { b: [], bi: [], iv: [], rq: [] }, desT = 0, tot = 0;
    ordre.slice(0, 3).forEach(function (iv) {
      var b = per[iv], des = r2(b * dto / 100), base = r2(b - des), quota = r2(base * num(iv) / 100), pr = re ? (reqs[iv] || 0) : 0, rq = re ? r2(base * pr / 100) : 0;
      if (!base) return;
      col.b.push(m(r2(b))); col.bi.push(m(base)); col.iv.push('<small>' + num(iv) + '</small> ' + m(quota)); col.rq.push('<small>' + pr + '</small> ' + m(rq));
      desT += des; tot += base + quota + rq;
    });
    var cx = function (t, v) { return '<div class="tcaixa"><b>' + (t || '') + '</b><div>' + (v.length ? v.join('<br>') : '0.00') + '</div></div>'; };
    var irpf = Array.prototype.map.call(bx.querySelectorAll('.tcaixa.irpf'), function (d) { return d.outerHTML; }).join('');
    bx.innerHTML = cx(TT.brut, col.b) + cx(TT.base, col.bi) + '<div class="tcaixa"><b>' + (TT.dte || '') + '</b><div>' + m(r2(desT)) + '</div></div>' + cx(TT.iva, col.iv) + cx(TT.req, col.rq)
      + '<div class="tcaixa gran"><b>' + (TT.tot || '') + '</b><div>' + m(r2(tot)) + '</div></div>' + irpf;
  }
  // ---- 2.83 (l'usuari): preu net pactat de la fila del proveïdor. A les FACTURES: més car que el pactat → vermell (reclamar); més barat → verd ----
  function dataFra() { var f = form.querySelector('input[name="alb_fecf"]') || fec; return (f && f.value) || ''; }
  function pacte(tr) {
    tr.classList.remove('pacmes', 'pacmenys'); tr.removeAttribute('title'); tr.dataset.pacdif = '';
    if (form.dataset.t !== 'fac' || !tr.dataset.pac || buida(tr)) return;
    var d = dataFra(); if (tr.dataset.pacd && d && d < tr.dataset.pacd) return; if (tr.dataset.paca && d && d > tr.dataset.paca) return;   // fora del període DEL–AL
    var pac = num(tr.dataset.pac), net = num(q(tr, 'pre').value) * (1 - num(q(tr, 'dto').value) / 100), dif = Math.round((net - pac) * 10000) / 10000;
    if (Math.abs(dif) < 0.0005) return;
    tr.classList.add(dif > 0 ? 'pacmes' : 'pacmenys'); tr.dataset.pacdif = (dif * num(q(tr, 'can').value)).toFixed(2);
    tr.title = (form.dataset.msgPacte || 'Pactat %p · Factura %f · Diferència %d').replace('%p', pac.toFixed(4)).replace('%f', net.toFixed(4)).replace('%d', (dif > 0 ? '+' : '') + dif.toFixed(4));
  }
  function avisPactes() {
    if (form.dataset.t !== 'fac') return;
    var av = document.getElementById('avispactes');
    if (!av) { av = document.createElement('div'); av.id = 'avispactes'; var rj = form.querySelector('.rej.linies'); if (!rj) return; rj.parentNode.insertBefore(av, rj); }
    var mes = 0, nm = 0, menys = 0, nn = 0;
    Array.prototype.forEach.call(tbody.rows, function (tr) { var v = num(tr.dataset.pacdif); if (tr.classList.contains('pacmes')) { nm++; mes += v; } else if (tr.classList.contains('pacmenys')) { nn++; menys += v; } });
    var t = [];
    if (nm) t.push('<span class="pacmes">' + (form.dataset.msgPacmes || '%n línies més cares que el pactat: %i € de més. Cal reclamar-ho al proveïdor.').replace('%n', nm).replace('%i', mes.toFixed(2)) + '</span>');
    if (nn) t.push('<span class="pacmenys">' + (form.dataset.msgPacmenys || '%n línies més barates que el pactat: %i €.').replace('%n', nn).replace('%i', Math.abs(menys).toFixed(2)) + '</span>');
    av.innerHTML = t.join(' '); av.hidden = !t.length;
  }
  function afegeix() { if (plantilla && plantilla.innerHTML.trim()) tbody.insertAdjacentHTML('beforeend', plantilla.innerHTML.replace(/\[9999\]/g, '[' + (nfila++) + ']')); return tbody.lastElementChild; }
  function enfoca(tr) { var a = tr && q(tr, 'art'); if (a) { a.focus(); a.select(); } }
  function serie() { var s = document.getElementById('alb_serie') || document.getElementById('serie'); return (s && s.value) || 'A'; }
  // Número
  codi.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation();
    var v = codi.value.trim();
    if (v === '' && form.dataset.nou === '0') { location = form.dataset.url + '&nou=1'; return; }   // 2.384 NORMA GENERAL: en blanc + Intro → document nou
    if (v === '' || v === String(form.dataset.num || '')) { fec.focus(); return; }
    if (!/^\d+$/.test(v)) return;
    api('f=compres&t=' + form.dataset.t + '&q=' + encodeURIComponent(serie() + v)).then(function (d) {
      var x = (d.files || []).filter(function (f) { return f.c === serie() + v; })[0];
      if (x) { location = form.dataset.url + '&k=' + encodeURIComponent(x.c); return; }
      pregunta(form.dataset.msgAlta.replace('%s', serie() + '-' + v)).then(function (si) { if (si) location = form.dataset.url + '&nou=1&s=' + encodeURIComponent(serie()) + '&num=' + v; else { codi.value = form.dataset.num || ''; codi.select(); } });
    });
  });
  fec.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); ev.stopPropagation(); prov.focus(); prov.select(); } });
  // Proveïdor: les seves dades i el R.Equiv.; Enter → línies
  prov.addEventListener('change', function () {
    var c = prov.value.trim(); if (!c) return;
    api('f=proveidor&c=' + encodeURIComponent(c)).then(function (d) {
      cd.forEach(function (s) { s.textContent = ''; });
      if (d.error) { pregunta(d.error, true).then(function () { prov.value = ''; prov.focus(); }); return; }
      [d.raz, d.nom, d.dom, d.dni, d.tel].forEach(function (t, i) { if (cd[i]) cd[i].textContent = t || ''; });
      var re = document.getElementById('alb_re'); if (re && !form.dataset.num) { re.checked = form.dataset.xmlre ? form.dataset.xmlre === '1' : !!d.req; totals(); }   // 2.562: si ve d'una factura electrònica, mana la factura
      if (!form.dataset.num && aplicaProvTot) aplicaProvTot(d);   // 2.90: condicions del proveïdor (factura per totals, IRPF)
    });
  });
  prov.addEventListener('keydown', function (ev) { if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation(); prov.dispatchEvent(new Event('change')); enfoca(tbody.firstElementChild); });
  // Article: preu del proveïdor, IVA...; si no existeix, avís i s'esborra
  tbody.addEventListener('change', function (ev) {
    var i = ev.target; if (!i.classList.contains('art')) return;
    var tr = i.closest('tr'), v = i.value.trim(); if (!v) return;
    var mm = /^(\d+)\s*\/\s*(\d+)$/.exec(v), art = mm ? mm[1] : v, nfila = mm ? mm[2] : '';   // 2.83: article/fila (706501/12)
    api('f=preucompra&art=' + encodeURIComponent(art) + '&prov=' + encodeURIComponent(prov.value) + (nfila ? '&num=' + nfila : '')).then(function (d) {
      if (d.error) { pregunta(d.error, true).then(function () { i.value = ''; i.focus(); }); return; }
      i.value = art + (d.num ? '/' + d.num : '');
      // 2.87 (l'usuari): el proveïdor no té fila per a aquest article → preguntar si se li crea (amb la descripció, el preu i el codi de la línia)
      if (!d.num && prov.value.trim()) {
        var desPdf = tr.dataset.pdfdes || '', prePdf = tr.dataset.pdfpre || '';
        pregunta((form.dataset.msgAltafila || 'Aquest proveïdor no té l\'article %s. Li afegeixo (fila nova)?').replace('%s', art + ' ' + d.des)).then(function (si) {
          if (!si) return;
          altaCompra({ acc: 'fila', art: art, des: desPdf || val(tr, 'des'), pre: prePdf || val(tr, 'pre'), env: val(tr, 'env'), dto: tr.dataset.pdfdto || val(tr, 'dto'), cfab: refDe(tr) })
            .then(function (x) { if (x) { i.value = x.art + '/' + x.num; if (desPdf) q(tr, 'des').value = desPdf.slice(0, 35); } });
        });
      }
      if (d.pac) { tr.dataset.pac = d.pac.p; tr.dataset.pacd = d.pac.d || ''; tr.dataset.paca = d.pac.a || ''; } else { delete tr.dataset.pac; delete tr.dataset.pacd; delete tr.dataset.paca; }
      q(tr, 'des').value = d.des; q(tr, 'pre').value = d.pre.toFixed(3); q(tr, 'iva').value = d.iva; if (!q(tr, 'dto').value) q(tr, 'dto').value = d.dto ? d.dto.toFixed(2) : '';
      if (!q(tr, 'env').value && d.env) q(tr, 'env').value = d.env;
      // 2.376: preu per caixa (Càlcul per Caixes de la fila) i el punt verd de la fila si la línia no en té
      if (d.mu) { tr.dataset.mu = '1'; tr.title = form.dataset.msgCaixa || ''; } else delete tr.dataset.mu;
      if (!q(tr, 'pv').value && d.pp && !tr.dataset.pdfpre) q(tr, 'pv').value = String(d.pp);
      if (d.mu && !num(q(tr, 'uni').value) && num(q(tr, 'env').value) && num(q(tr, 'can').value)) q(tr, 'uni').value = Math.round(num(q(tr, 'can').value) / num(q(tr, 'env').value) * 1000) / 1000;
      // 2.81: línia llegida del PDF sense article: en triar-lo, la quantitat, el preu i el dte són els de la factura, no els de la fitxa
      // 2.376: el preu del document es guarda per UNITAT (data-pdfpre); si la fila va per caixes, es passa a preu per caixa (× unitats per caixa)
      if (tr.dataset.pdfpre) { var ux = d.mu && num(q(tr, 'env').value) ? num(q(tr, 'env').value) : 1;
        q(tr, 'pre').value = (num(tr.dataset.pdfpre) * ux).toFixed(3); q(tr, 'pv').value = num(tr.dataset.pdfpv) ? String(Math.round(num(tr.dataset.pdfpv) * ux * 100000) / 100000) : '';
        q(tr, 'dto').value = tr.dataset.pdfdto || ''; tr.classList.remove('pdfsense', 'pdfdubte'); tr.classList.add('pdfok');
        var lp = tr.querySelector('.lupapdf'); if (lp) lp.remove(); }   // 2.374: triat l'article, la línia queda en verd (en desar s'aprèn)
      recalcula(tr); var c = q(tr, 'can'); c.focus(); c.select();
    });
  });
  tbody.addEventListener('input', function (ev) { var tr = ev.target.closest('tr'); recalcula(tr); if (tr === tbody.lastElementChild && !buida(tr)) afegeix(); });
  // Enter al codi d'article buit (com FACWIN): avís «no hi ha codi» i el cursor no es mou. Amb codi, Enter passa de camp en camp (erp.js).
  tbody.addEventListener('keydown', function (ev) {
    var i = ev.target; if (ev.key !== 'Enter' || !i.classList.contains('art') || i.value.trim() !== '') return;
    ev.preventDefault(); ev.stopPropagation();
    pregunta(form.dataset.msgNocodi, true).then(function () { i.focus(); });
  });
  var actual = null; tbody.addEventListener('focusin', function (ev) { actual = ev.target.closest('tr'); });
  tbody.addEventListener('keydown', function (ev) {
    if (ev.key !== 'ArrowDown' && ev.key !== 'ArrowUp') return; var tr = ev.target.closest('tr'); if (!tr) return; ev.preventDefault(); recalcula(tr);
    var d = ev.key === 'ArrowDown' ? tr.nextElementSibling : tr.previousElementSibling; if (!d && ev.key === 'ArrowDown') { if (buida(tr)) return; d = afegeix(); } enfoca(d);
  });
  function esborra() { var tr = actual; if (!tr || !tbody.contains(tr) || buida(tr)) return;
    pregunta(form.dataset.msgTreu.replace('%s', (q(tr, 'art').value + ' ' + q(tr, 'des').value).trim())).then(function (si) { if (!si) return;
      if (tr === tbody.lastElementChild) tr.querySelectorAll('input').forEach(function (x) { x.value = ''; }); else tr.remove(); actual = null; enfoca(tbody.lastElementChild); }); }
  // Inserir (+ / Ins): línia nova a sobre de la línia on s'és i s'obre la cerca d'articles (els del proveïdor si n'hi ha);
  // si no se'n tria cap, la línia es treu (no queda en blanc)
  function insereix() { var tr = actual && tbody.contains(actual) ? actual : null; var h = plantilla.innerHTML.replace(/\[9999\]/g, '[' + (nfila++) + ']');
    if (tr) tr.insertAdjacentHTML('beforebegin', h); else tbody.insertAdjacentHTML('beforeend', h);
    var nova = tr ? tr.previousElementSibling : tbody.lastElementChild; enfoca(nova); actual = nova;
    var a = q(nova, 'art'); if (!a || !window.erpCercaCamp) return;
    if (prov && prov.value.trim()) window.erpCercaCamp(a, { tipus: 'artprov', titol: form.dataset.msgArtp, extra: '&prov=' + encodeURIComponent(prov.value.trim()) });
    else window.erpCercaCamp(a, { tipus: 'artcompra', titol: form.dataset.msgArts });
    var d = document.getElementById('dcamp');
    if (d) d.addEventListener('close', function () { setTimeout(function () { if (nova.isConnected && buida(nova) && nova !== tbody.lastElementChild) { nova.remove(); actual = null; enfoca(tbody.lastElementChild); } }, 120); }, { once: true });
  }
  // ---- Sortir (icona Sortir, X o Esc): sempre pregunta Desar o Sortir. Sortir no desa res: el document queda com estava.
  //      Esc → després de desar o sortir, document nou (com FACWIN); icona → a la pantalla principal. Esc a la pregunta = continuar aquí.
  document.addEventListener('DOMContentLoaded', function () {   // erp.js es carrega després d'aquest fitxer
    window.erpSortidaDocument({ form: form, urlNou: form.dataset.url + '&nou=1', potDesar: !!plantilla.innerHTML.trim(),
      teContingut: function () { return !!form.dataset.num || prov.value.trim() !== '' || Array.prototype.some.call(tbody.rows, function (tr) { return !buida(tr); }); } });
  });
  document.addEventListener('keydown', function (ev) {
    if (document.querySelector('dialog[open]') || !plantilla.innerHTML.trim()) return;
    if (ev.key === 'F8') { ev.preventDefault(); esborra(); } else if (ev.key === 'Insert') { ev.preventDefault(); insereix(); }
  });
  // ---- Lupes d'articles: F3 = articles del proveïdor (artprov), F2 = tots els articles (amb els seus proveïdors) ----
  function filaDesti() { var tr = actual && tbody.contains(actual) && !q(actual, 'art').value.trim() ? actual : null;
    if (!tr) { tr = tbody.lastElementChild; if (!tr || !buida(tr)) tr = afegeix(); } return tr; }
  function senseProv() { if (prov.value.trim()) return false; pregunta(form.dataset.msgComProv, true).then(function () { prov.focus(); }); return true; }
  function lupaProv() { if (senseProv() || !window.erpCercaCamp) return; window.erpCercaCamp(q(filaDesti(), 'art'), { tipus: 'artprov', titol: form.dataset.msgArtp, extra: '&prov=' + encodeURIComponent(prov.value.trim()) }); }
  function lupaTots() { if (window.erpCercaCamp) window.erpCercaCamp(q(filaDesti(), 'art'), { tipus: 'artcompra', titol: form.dataset.msgArts }); }
  // 2.471 (l'usuari: «trabajan igual que los albaranes»): fora F3 i els botons; només F2 segons el camp (al codi d'article: els del proveïdor si n'hi ha)

  // ---- Copiar un document anterior / passar comandes a l'albarà (com FACWIN: tria i se n'afegeixen les línies al final) ----
  function triaDocs(files, titol, multi, boto) {
    return new Promise(function (resol) {
      var d = document.createElement('dialog'); d.className = 'dcerca ample';
      d.innerHTML = '<div class="ftitol"><b></b><span class="sp"></span><form method="dialog"><button class="ftancar" aria-label="Tancar"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></button></form></div><div class="dcos"><ul class="resultats cols" role="listbox"></ul></div>';
      d.querySelector('b').textContent = titol || '';
      var ul = d.querySelector('ul'), sel = 0, triats = null;
      files.forEach(function (f, i) {
        var li = document.createElement('li'), a = document.createElement('a'); a.href = '#'; a.dataset.i = i;
        var c1 = document.createElement('span'); c1.className = 'rc';
        if (multi) { var ck = document.createElement('input'); ck.type = 'checkbox'; ck.tabIndex = -1; ck.checked = !!f.marca; c1.appendChild(ck); }   // 2.650: els trobats al document, ja marcats
        var c2 = document.createElement('span'); c2.textContent = f.r; a.appendChild(c1); a.appendChild(c2); var s = document.createElement('small'); s.textContent = f.n || ''; a.appendChild(s); li.appendChild(a); ul.appendChild(li);
      });
      var ll = ul.querySelectorAll('a'), ok = null;
      if (multi) { ok = document.createElement('button'); ok.type = 'button'; ok.className = 'bcopia'; ok.textContent = boto || 'OK'; ok.style.margin = '8px'; d.querySelector('.dcos').appendChild(ok);
        ok.addEventListener('click', function () { triats = files.filter(function (f, i) { return ll[i].querySelector('input').checked; }); d.close(); }); }
      ll[0].classList.add('sel');
      function mou(n) { ll[sel].classList.remove('sel'); sel = (sel + n + ll.length) % ll.length; ll[sel].classList.add('sel'); ll[sel].focus(); }
      function marca(i) { var c = ll[i].querySelector('input'); c.checked = !c.checked; }
      d.addEventListener('keydown', function (ev) {
        ev.stopPropagation();
        if (ev.key === 'ArrowDown') { ev.preventDefault(); mou(1); } else if (ev.key === 'ArrowUp') { ev.preventDefault(); mou(-1); }
        else if (ev.key === ' ' && multi && ev.target !== ok) { ev.preventDefault(); marca(sel); }
        else if (ev.key === 'Enter' && ev.target !== ok) { ev.preventDefault();
          if (!multi) { triats = [files[sel]]; d.close(); return; }
          var cap = !Array.prototype.some.call(ll, function (a) { return a.querySelector('input').checked; }); if (cap) marca(sel); ok.click(); }
      });
      ul.addEventListener('click', function (ev) { var a = ev.target.closest('a'); if (!a) return; ev.preventDefault();
        if (multi) { sel = +a.dataset.i; if (ev.target.tagName !== 'INPUT') marca(sel); } else { triats = [files[+a.dataset.i]]; d.close(); } });
      d.addEventListener('click', function (ev) { if (ev.target === d) d.close(); });
      d.addEventListener('close', function () { d.remove(); resol(triats && triats.length ? triats : null); });
      document.body.appendChild(d); d.showModal(); ll[0].focus();
    });
  }
  function posaLinies(ls) {
    while (tbody.lastElementChild && buida(tbody.lastElementChild) && tbody.rows.length > 1) tbody.lastElementChild.remove();
    var fixa = function (tr, c, v) { var i = tr.querySelector('input[name$="[' + c + ']"]'); if (i) i.value = v == null ? '' : v; };
    var f = function (v, d) { return v == null || v === '' ? '' : num(v).toFixed(d); };
    var fetes = [];
    ls.forEach(function (l) {
      var tr = tbody.lastElementChild; if (!tr || !buida(tr)) tr = afegeix(); fetes.push(tr);
      fixa(tr, 'art', l.art != null && l.art !== '' && l.numc ? l.art + '/' + l.numc : l.art); fixa(tr, 'des', l.des); fixa(tr, 'uni', l.uni == null || l.uni === '' ? '' : num(l.uni)); fixa(tr, 'env', f(l.env, 2)); fixa(tr, 'can', f(l.can, 3));
      var p4 = Math.round(num(l.pre) * 10000) / 10000; fixa(tr, 'pre', l.pre == null || l.pre === '' ? '' : (p4 === Math.round(p4 * 1000) / 1000 ? p4.toFixed(3) : String(p4)));   // 2.376: fins a 4 decimals (preu per unitat d'una caixa)
      fixa(tr, 'dto', num(l.dto) ? f(l.dto, 2) : ''); fixa(tr, 'pv', num(l.pv) ? String(Math.round(num(l.pv) * 100000) / 100000) : ''); fixa(tr, 'iva', l.iva == null ? '' : num(l.iva)); fixa(tr, 'alm', l.alm); fixa(tr, 'ten', l.ten);
      if (l.mu) { tr.dataset.mu = '1'; tr.title = form.dataset.msgCaixa || ''; }   // 2.376: preu per caixa
      recalcula(tr);
    });
    afegeix();
    // 2.471: com a l'albarà de venda, el cursor a la Quantitat de la primera línia copiada (per anar baixant amb Intro)
    var c0 = fetes[0] && q(fetes[0], 'can'); if (c0) { actual = fetes[0]; c0.focus(); c0.select(); } else enfoca(tbody.lastElementChild);
    return fetes;
  }
  // ---- 2.90 (l'usuari, com la casella «Total» de FACWIN): factura només amb totals (bases i IVA, sense línies) ----
  var aplicaProvTot = null, nt =document.getElementById('nomes_tot'), pt = document.getElementById('paneltot');
  if (nt && pt) {
    var mostraNt = function () { form.classList.toggle('nomestot', nt.checked); pt.hidden = !nt.checked; calcTot(); };
    var calcTot = function () {
      var tot = 0, base = 0;
      Array.prototype.forEach.call(pt.querySelectorAll('tbody tr'), function (tr) {
        var b = num(tr.querySelector('.tb').value), p = num(tr.querySelector('.tiva').value), iv = Math.round(b * p) / 100;
        tr.querySelector('.tiv').textContent = b ? iv.toFixed(2) : '';
        var tt = tr.querySelector('.ttot'); if (document.activeElement !== tt) tt.value = b ? (b + iv).toFixed(2) : '';
        tot += b + iv; base += b;
      });
      var ir = num((pt.querySelector('input[name="irpf_tot"]') || {}).value), ret = Math.round(base * ir) / 100;
      document.getElementById('totpag').textContent = (tot - ret).toFixed(2) + (ret ? ' (IRPF ' + ret.toFixed(2) + ')' : '');
    };
    pt.addEventListener('input', function (ev) {
      if (ev.target.classList.contains('ttot')) {   // s'escriu el total (IVA inclòs): es calcula la base
        var tr = ev.target.closest('tr'), p = num(tr.querySelector('.tiva').value), t = num(ev.target.value);
        tr.querySelector('.tb').value = t ? (Math.round(t / (1 + p / 100) * 100) / 100).toFixed(2) : '';
      }
      calcTot();
    });
    pt.addEventListener('change', calcTot);
    nt.addEventListener('change', mostraNt); mostraNt();
    aplicaProvTot = function (d) {
      var nolin = !Array.prototype.some.call(tbody.rows, function (tr) { return !buida(tr); });
      if (d.tot && nolin) nt.checked = true;
      var ir = pt.querySelector('input[name="irpf_tot"]'); if (ir && !ir.value && d.irpf) ir.value = d.irpf;
      var ct = pt.querySelector('input[name="alb_cta"]'); if (ct && !ct.value && d.cta) ct.value = d.cta;
      mostraNt();
    };
  }
  // ---- 2.87 (l'usuari): altes des de la línia, sempre preguntant (compra_alta.php) ----
  function val(tr, c) { var x = q(tr, c); return x ? x.value : ''; }
  function refDe(tr) { var h = tr.querySelector('input[name$="[pdfref]"]'); return h ? h.value : ''; }
  function altaCompra(dades) {
    var fd = new FormData(); var cs = form.querySelector('input[name="csrf"]'); fd.append('csrf', cs ? cs.value : ''); fd.append('prov', prov.value.trim());
    Object.keys(dades).forEach(function (k) { fd.append(k, dades[k] == null ? '' : dades[k]); });
    return fetch('compra_alta.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json(); })
      .then(function (x) { if (x.error) { pregunta(x.error, true); return null; } return x; }).catch(function () { return null; });
  }
  // Botó «Alta article»: la línia on s'és té descripció però no article → es dona d'alta l'article (de compra) i la fila del proveïdor
  var balta = document.getElementById('baltaart');
  if (balta) balta.addEventListener('click', function () {
    if (senseProv()) return;
    var tr = actual && tbody.contains(actual) ? actual : null;
    if (!tr || q(tr, 'art').value.trim() || !q(tr, 'des').value.trim()) { pregunta(form.dataset.msgAltaqual || 'Posa\'t a la línia sense article (en groc) que vols donar d\'alta.', true); return; }
    var des = tr.dataset.pdfdes || q(tr, 'des').value.trim();
    pregunta((form.dataset.msgAltaart || 'Donar d\'alta l\'article «%s» (de compra) per a aquest proveïdor?').replace('%s', des)).then(function (si) {
      if (!si) return;
      altaCompra({ acc: 'article', des: des, pre: val(tr, 'pre'), env: val(tr, 'env'), dto: val(tr, 'dto'), iva: val(tr, 'iva'), cfab: refDe(tr) }).then(function (x) {
        if (!x) return;
        q(tr, 'art').value = x.art + '/' + x.num; tr.classList.remove('pdfsense', 'pdfdubte'); if (tr.dataset.pdfpre) tr.classList.add('pdfok');
        var lp = tr.querySelector('.lupapdf'); if (lp) lp.remove();
        pregunta((form.dataset.msgAltafet || 'Article %s donat d\'alta. Quan puguis, completa\'n la fitxa (grup, subcomptes...).').replace('%s', x.art), true)
          .then(function () { window.open('articles.php?c=' + x.art, '_blank'); });
      });
    });
  });
  // 2.83: avís del pactat en obrir la factura i quan canvia la Data Fra (el pactat va per períodes)
  Array.prototype.forEach.call(tbody.rows, pacte); avisPactes(); Array.prototype.forEach.call(tbody.rows, faltaLot);
  var dff = form.querySelector('input[name="alb_fecf"]'); if (dff) dff.addEventListener('change', function () { Array.prototype.forEach.call(tbody.rows, pacte); avisPactes(); });
  // 2.81: per a «Llegir PDF» (llegirpdf.js)
  // 2.649 (l'usuari): F2 a l'article d'una línia llegida d'un document (o pendent): a dalt de la cerca, tot el que diu la línia
  window.erpCercaInfo = function (input) {
    var tr = input && input.closest && input.closest('#linies tr'); if (!tr) return null;
    if (!/\bpdf(ok|dubte|sense)\b|\bpendent\b/.test(tr.className)) return null;   // només les línies que vénen d'un document
    var v = function (c) { var i = tr.querySelector('input[name$="[' + c + ']"]'); return i ? i.value.trim() : ''; };
    var es = document.documentElement.lang === 'es', T = function (ca, s) { return es ? s : ca; };
    var imp = tr.querySelector('.imp'), nom = tr.dataset.pdfdes || v('des'); if (!nom && !v('can')) return null;
    return [[T('Línia del document', 'Línea del documento'), nom], [T('Codi del proveïdor', 'Código del proveedor'), v('pdfref')],
            [T('Caixes', 'Cajas'), v('uni')], [T('Envàs', 'Envase'), v('env')], [T('Quantitat', 'Cantidad'), v('can')], [T('Preu', 'Precio'), v('pre')],
            [T('Dte', 'Dto'), v('dto')], [T('P. Verd', 'P. Verde'), v('pv')], [T('Import', 'Importe'), imp ? imp.textContent.trim() : ''], ['IVA', v('iva') ? v('iva') + ' %' : '']];
  };
  window.erpCompra = { posaLinies: posaLinies, api: api, pregunta: pregunta, prov: prov, buida: buida, tbody: tbody,
                       triaDocs: triaDocs, passaAlbarans: function (d) { return passaAlbarans(d); }, albaransPend: function () { return albaransPend(); },
                       repassa: function () { Array.prototype.forEach.call(tbody.rows, pacte); avisPactes(); } };
  // Porta les línies dels documents triats (en ordre); el dte general i la botiga de la comanda si l'albarà no en té
  function portaDocs(t, docs) {
    return docs.reduce(function (p, doc) {
      return p.then(function () { return api('f=compra_linies&t=' + t + '&k=' + encodeURIComponent(doc.c)).then(function (d) {
        if (d.error) return pregunta(d.error, true);
        var dto = document.getElementById('alb_dto'); if (dto && !num(dto.value) && d.dto) dto.value = num(d.dto).toFixed(2);
        var bo = form.querySelector('input[name="alb_mon"]'), l0 = (d.linies || [])[0]; if (bo && !bo.value.trim() && l0 && l0.ten) bo.value = l0.ten;
        posaLinies(d.linies || []);
      }); });
    }, Promise.resolve());
  }
  // Veure Caixa i Env. (Sí/No): amaga les dues columnes; es recorda en aquest navegador. Els valors es desen igual.
  var bcx = document.getElementById('bcxenv');
  if (bcx) {
    var posaCx = function (veu) { form.classList.toggle('sensecx', !veu); bcx.setAttribute('aria-pressed', veu ? 'true' : 'false'); bcx.querySelector('.sino').textContent = veu ? form.dataset.msgSi : form.dataset.msgNo; };
    var veuCx = true; try { veuCx = localStorage.getItem('erp_compra_cx') !== '0'; } catch (e) {}
    posaCx(veuCx);
    bcx.addEventListener('click', function () { veuCx = !veuCx; posaCx(veuCx); try { localStorage.setItem('erp_compra_cx', veuCx ? '1' : '0'); } catch (e) {} });
  }
  if ((b = document.getElementById('bartp'))) b.addEventListener('click', lupaProv);
  if ((b = document.getElementById('barts'))) b.addEventListener('click', lupaTots);
  if ((b = document.getElementById('bcopc'))) b.addEventListener('click', function () {
    if (senseProv()) return; var t = form.dataset.t;
    api('f=compres_prov&t=' + t + '&prov=' + encodeURIComponent(prov.value.trim()) + '&no=' + encodeURIComponent(form.dataset.k || '')).then(function (d) {
      if (!(d.files || []).length) { pregunta(form.dataset.msgCopCap, true); return; }
      // 2.875: la finestra com a les vendes (capçaleres a dalt, línies a baix); ✔ / Intro copia
      triaCompra(t, d.files, false).then(function (a) { if (a) portaDocs(t, [a]); });
    }).catch(function () {});
  });
  // 2.875 (l'usuari: «en albaranes de compra también ha de estar modificar albarán, y tanto copiar como modificar ha de enseñar las cabeceras
  //       como ahora y las líneas como en albaranes de venta»): erpTriaDoc (erp.js) amb els documents d'aquest proveïdor o de tots
  function triaCompra(t, fs, tots) {
    var es = document.documentElement.lang === 'es', T = function (ca, cs) { return es ? cs : ca; }, E = window.erpTriaDoc;
    var nom = { alb: T('albarà', 'albarán'), com: T('comanda', 'pedido'), fac: T('factura', 'factura') }[t] || '';
    return E({
      titol: tots ? T('MODIFICAR ', 'MODIFICAR ') + nom + (prov.value.trim() ? T(' del Proveïdor ', ' del Proveedor ') + prov.value.trim() : '') : T('COPIAR del Proveïdor ', 'COPIAR del Proveedor ') + prov.value.trim(),
      ok: tots ? 'Modificar' : 'Copiar', files: fs,
      cols: [[T('SÈRIE', 'SERIE'), 's', 'c'], ['NÚM.', 'nu', 'c'], [T('DATA', 'FECHA'), function (f) { return E.data(f.f); }, ''],
             [T('PROVEÏDOR', 'PROVEEDOR'), function (f) { return (f.cl || '') + (f.cn ? ' ' + f.cn : ''); }, ''], ['TOTAL', function (f) { return E.n2(f.t); }, 'n'], [T('REFERÈNCIA', 'REFERENCIA'), 'rf', '']],
      linies: function (f) {
        return api('f=compra_linies&t=' + t + '&k=' + encodeURIComponent(f.c)).then(function (d) {
          return (d.linies || []).map(function (l) {
            var q = +l.mu && +l.uni ? +l.uni : +l.can || 0;   // 2.376: preu per caixa
            return { art: l.art != null && l.art !== '' && l.numc ? l.art + '/' + l.numc : l.art, des: l.des, can: l.can, pre: l.pre, dto: l.dto, iva: l.iva, tot: q * (+l.pre || 0) * (1 - (+l.dto || 0) / 100) };
          });
        });
      }
    });
  }
  if ((b = document.getElementById('bmodc'))) b.addEventListener('click', function () {
    var t = form.dataset.t, pv = prov.value.trim();   // 2.878: amb proveïdor, només els seus; sense, tots
    api(pv ? 'f=compres_prov&t=' + t + '&prov=' + encodeURIComponent(pv) + '&no=' + encodeURIComponent(form.dataset.k || '') : 'f=compres_tots&t=' + t).then(function (d) {
      if (!(d.files || []).length) { pregunta(form.dataset.msgCopCap, true); return; }
      triaCompra(t, d.files, true).then(function (a) { if (a) location = form.dataset.url + '&k=' + encodeURIComponent(a.c); });
    }).catch(function () {});
  });
  // 2.650 (l'usuari: «en facturas tendría que buscar primero en albaranes»): passar a la factura els albarans del proveïdor sense factura
  function passaAlbarans(docs) {
    var h = document.getElementById('albarans'), ja = h ? (h.value || '').split(',').filter(Boolean) : [];
    docs = docs.filter(function (x) { return ja.indexOf(x.c) < 0; });
    return portaDocs('alb', docs).then(function () { if (h) h.value = ja.concat(docs.map(function (x) { return x.c; })).join(','); });
  }
  function albaransPend() {
    var h = document.getElementById('albarans'), ja = h ? (h.value || '').split(',').filter(Boolean) : [];
    return api('f=albarans_pend&prov=' + encodeURIComponent(prov.value.trim())).then(function (d) { return (d.files || []).filter(function (f) { return ja.indexOf(f.c) < 0; }); });
  }
  if ((b = document.getElementById('balbs'))) b.addEventListener('click', function () {
    if (senseProv()) return;
    albaransPend().then(function (fs) {
      if (!fs.length) { pregunta(form.dataset.msgAlbCap, true); return; }
      triaDocs(fs, form.dataset.msgAlbTitol, true, form.dataset.msgAlbOk).then(function (docs) { if (docs) passaAlbarans(docs); });
    }).catch(function () {});
  });
  if ((b = document.getElementById('bcom'))) b.addEventListener('click', function () {
    if (senseProv()) return;
    api('f=comandes_pend&prov=' + encodeURIComponent(prov.value.trim())).then(function (d) {
      var ja = (document.getElementById('comandes').value || '').split(',').filter(Boolean);
      var fs = (d.files || []).filter(function (f) { return ja.indexOf(f.c) < 0; });
      if (!fs.length) { pregunta(form.dataset.msgComCap, true); return; }
      triaDocs(fs, form.dataset.msgComTitol, true, form.dataset.msgComOk).then(function (docs) {
        if (!docs) return;
        portaDocs('com', docs).then(function () { document.getElementById('comandes').value = ja.concat(docs.map(function (x) { return x.c; })).join(','); });
      });
    }).catch(function () {});
  });

  // ---- 2.471 (l'usuari: «las pantallas de pedidos, albaranes y facturas de compra trabajan igual que los albaranes de venta») ----
  if (plantilla.innerHTML.trim()) {
    // Intro a Caixa, Env., Quantitat, Preu, Dte o P. Verd → es calcula la línia i es baixa a la MATEIXA columna de la línia següent;
    // si la següent és la buida del final (o no n'hi ha), al seu codi per escriure un article nou. Esc surt, com sempre.
    tbody.addEventListener('keydown', function (ev) {
      var i = ev.target, m = /\b(uni|env|can|pre|dto|pv)\b/.exec(i.className || '');
      if (ev.key !== 'Enter' || ev.ctrlKey || ev.altKey || i.readOnly || !m) return;
      var tr = i.closest('tr'); if (!tr) return;
      ev.preventDefault(); ev.stopPropagation(); recalcula(tr);
      var dest = tr.nextElementSibling;
      if (!dest) { if (buida(tr)) { enfoca(tr); return; } dest = afegeix(); }
      if (buida(dest)) { enfoca(dest); return; }
      var x = q(dest, m[1]); if (x) { actual = dest; x.focus(); x.select(); }
    });
    // 2.876 (l'usuari: «en albaranes, en artículos el F2 nos enseña los artículos y la tecla F3 los artículos del proveedor mismo»):
    //       al codi d'article, F2 = tots els articles de compra; F3 = només els del proveïdor. Si amb F2 es tria un article que el proveïdor
    //       no té, ja pregunta si se li dona d'alta la fila a la fitxa de l'article (el «change» de més amunt, 2.87)
    tbody.addEventListener('keydown', function (ev) {
      if ((ev.key !== 'F2' && ev.key !== 'F3') || !ev.target.classList.contains('art') || ev.target.readOnly || !window.erpCercaCamp) return;
      ev.preventDefault(); ev.stopPropagation();
      if (ev.key === 'F2') { window.erpCercaCamp(ev.target, { tipus: 'artcompra', titol: form.dataset.msgArts }); return; }
      if (senseProv()) return;
      window.erpCercaCamp(ev.target, { tipus: 'artprov', titol: form.dataset.msgArtp, extra: '&prov=' + encodeURIComponent(prov.value.trim()) });
    });
    // Sempre que ens movem es recalcula (també en sortir d'un camp de la línia)
    tbody.addEventListener('focusout', function (ev) { var tr = ev.target.closest && ev.target.closest('tr'); if (tr) recalcula(tr); });
    // En obrir un document per modificar-lo: es recalculen totes les línies i els totals (si en té; «Només totals» queda com està)
    var ambLinies = Array.prototype.some.call(tbody.rows, function (tr) { return !buida(tr); });
    if (ambLinies && !(nt && nt.checked)) Array.prototype.forEach.call(tbody.rows, function (tr) { if (!buida(tr)) recalcula(tr); });
    // Número + Intro → el document s'obre amb el cursor a la PRIMERA QUANTITAT (no passa pels camps de dalt)
    if (form.dataset.nou !== '1') {
      var c1 = Array.prototype.map.call(tbody.rows, function (tr) { return !buida(tr) && q(tr, 'can'); }).filter(Boolean)[0];
      if (c1 && !c1.readOnly) { if (codi) codi.removeAttribute('autofocus'); actual = c1.closest('tr'); c1.focus(); c1.select(); }
    }
  }
  var b; if ((b = document.getElementById('bf8'))) b.addEventListener('click', esborra); if ((b = document.getElementById('bins'))) b.addEventListener('click', insereix);
  if ((b = document.getElementById('besb'))) b.addEventListener('click', function () { pregunta(form.dataset.msgEsb).then(function (si) { if (si) document.getElementById('fesb').submit(); }); });
})();
