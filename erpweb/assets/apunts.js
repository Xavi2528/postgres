// Entrada d'Apunts com FACWIN: número (o *), data, predefinit i línies; a baix, la subcompta de la línia, el seu saldo i el descuadre.
(function () {
  'use strict';
  var form = document.querySelector('form.apunts'); if (!form) return;
  var tbody = document.querySelector('#linies tbody'), plantilla = document.getElementById('nova-linia');
  var codi = document.getElementById('codi'), fec = document.getElementById('fec'), pred = document.getElementById('pred'), panPred = document.getElementById('appred');
  var nfila = tbody.rows.length;
  // 1.65: sèrie A / B (FACWIN F5, aquí F9). Tot el que es busca i s'obre és de la sèrie de la pantalla.
  var SER = form.dataset.ser || 'A', S = '&s=' + SER, U = 'apunts.php?s=' + SER + '&';
  function canviaSerie() {
    if (form.dataset.veuser !== '1') return;
    var altra = SER === 'B' ? 'A' : 'B', ves = function () { location = 'apunts.php?s=' + altra + '&nou=1'; };
    var res = form.dataset.num === '' && Array.prototype.every.call(tbody.rows, function (tr) { return buida(tr); });   // apunt nou buit: sense preguntar
    if (res) ves(); else pregunta((form.dataset.msgSer || '%s?').replace('%s', altra)).then(function (si) { if (si) ves(); });
  }
  document.addEventListener('keydown', function (ev) { if (ev.key === 'F9' && !document.querySelector('dialog[open]')) { ev.preventDefault(); canviaSerie(); } });
  var bser = document.getElementById('bser'); if (bser) bser.addEventListener('click', canviaSerie);
  function pregunta(t, avis) { return window.erpPregunta(t, avis); }
  function num(v) { var n = parseFloat(String(v || '').replace(',', '.')); return isNaN(n) ? 0 : n; }
  function f2(n) { return (Math.round(n * 100) / 100).toFixed(2); }
  function api(p) { return fetch('api.php?' + p, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) { if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json(); }); }
  function q(tr, c) { return tr.querySelector('.' + c); }
  function buida(tr) { return !q(tr, 'cta').value.trim() && !q(tr, 'des').value.trim() && !num(q(tr, 'deb').value) && !num(q(tr, 'hab').value); }
  function afegeix() { tbody.insertAdjacentHTML('beforeend', plantilla.innerHTML.replace(/\[9999\]/g, '[' + (nfila++) + ']')); return tbody.lastElementChild; }
  function filaBuida() { var u = tbody.lastElementChild; return (u && buida(u)) ? u : afegeix(); }
  function primera() { var c = q(tbody.firstElementChild, 'cta'); c.focus(); c.select(); }

  // ---- Descuadre i saldo de la subcompta de la línia ----
  function descuadre() {
    var d = 0, h = 0; tbody.querySelectorAll('tr').forEach(function (tr) { d += num(q(tr, 'deb').value); h += num(q(tr, 'hab').value); });
    var o = document.getElementById('desq'); o.textContent = f2(d - h).replace('.', ',');
    return d - h;
  }
  var cacheSal = {};
  function mostraSaldo(tr) {
    var c = q(tr, 'cta').value.trim(), nom = document.getElementById('apnom');
    nom.textContent = tr.dataset.nom || '';
    var pinta = function (s) { document.getElementById('sdeb').textContent = f2(s.deb); document.getElementById('shab').textContent = f2(s.hab); document.getElementById('ssal').textContent = f2(s.deb - s.hab); };
    if (!c) { pinta({ deb: 0, hab: 0 }); return; }
    if (cacheSal[c]) { pinta(cacheSal[c]); nom.textContent = cacheSal[c].des; return; }
    api('f=subcta&c=' + encodeURIComponent(c) + S).then(function (d) { if (d.ok) { cacheSal[c] = d; tr.dataset.nom = d.des; nom.textContent = d.des; pinta(d); } }).catch(function () {});
  }
  tbody.addEventListener('focusin', function (ev) { var tr = ev.target.closest('tr'); if (tr) { actual = tr; mostraSaldo(tr); } });
  tbody.addEventListener('input', function (ev) {
    descuadre();
    var tr = ev.target.closest('tr'); if (tr === tbody.lastElementChild && !buida(tr)) afegeix();
  });
  // Subcompta (o contrapartida) que no existeix: avís al mig i s'esborra
  tbody.addEventListener('change', function (ev) {
    var i = ev.target; if (!i.classList.contains('cta') && !i.classList.contains('par')) return;
    var v = i.value.trim(); if (!v) return;
    api('f=subcta&c=' + encodeURIComponent(v) + S).then(function (d) {
      if (d.error) { pregunta(d.error, true).then(function () { i.value = ''; i.focus(); }); return; }
      cacheSal[v] = d; if (i.classList.contains('cta')) { i.closest('tr').dataset.nom = d.des; mostraSaldo(i.closest('tr')); }
    }).catch(function () {});
  });

  // ---- Capçalera: número / * / data / predefinit ----
  codi.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation();
    var v = codi.value.trim();
    if (v === '*') {                                                    // apunt nou amb predefinit
      if (form.dataset.num) { location = U + 'nou=1&pred=1'; return; }
      codi.value = ''; panPred.hidden = false; fec.focus(); return;
    }
    if (v === '' && form.dataset.num) { location = U + 'nou=1'; return; }   // 2.384 NORMA GENERAL: en blanc + Intro → apunt nou
    if (v === '' || v === String(form.dataset.num || '')) { fec.focus(); return; }
    if (!/^\d+$/.test(v)) { codi.select(); return; }
    api('f=apunt_num&n=' + encodeURIComponent(v) + S).then(function (d) {
      if (d.k) { location = U + 'n=' + encodeURIComponent(v); return; }
      pregunta(form.dataset.msgAlta.replace('%s', v)).then(function (si) { if (si) location = U + 'nou=1&num=' + encodeURIComponent(v); else { codi.value = form.dataset.num || ''; codi.select(); } });
    }).catch(function () {});
  });
  fec.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation();
    if (!panPred.hidden) { pred.focus(); pred.select(); } else primera();
  });
  pred.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation();
    var v = pred.value.trim(); if (!v) { primera(); return; }
    aplicaPrede(v);
  });
  pred.addEventListener('change', function () { var v = pred.value.trim(); if (v && v !== pred.dataset.fet) aplicaPrede(v); });   // triat amb F2

  // ---- Predefinit (plantilla d'assentament), com FACWIN ----
  //  compte que comença per "A" = el de la línia anterior · concepte "ANT" = l'anterior, "+text" = text, "?F text" = text + data
  //  import: "N1", "N2"... es demana (i es reaprofita si torna a sortir) · "C..." (CUADRE) = el que falta perquè quadri
  //  línies 472/477 amb IVA: % d'IVA, registre i base imposable
  var aplicant = false;
  function aplicaPrede(codiP) {
    if (aplicant) return; aplicant = true; pred.dataset.fet = codiP;
    api('f=prede&c=' + encodeURIComponent(codiP)).then(function (d) {
      if (d.error) { aplicant = false; pregunta(d.error, true).then(function () { pred.value = ''; pred.focus(); }); return; }
      document.getElementById('predes').textContent = d.des;
      var vars = {}, ls = d.linies || [], i = 0, data = fec.value ? fec.value.split('-').reverse().join('/') : '';
      function demana(txt, def) { return window.erpDemana(txt, def); }
      // 25/11/2026 apunts predefinits: subcompta variable ("CTA 1"...): es demana la primera vegada i es reaprofita a les línies següents
      function compteVar(nom, tr, camp) {
        var k = nom.toUpperCase().replace(/\s+/g, ' ').trim();
        if (vars[k] != null) { q(tr, camp).value = vars[k]; return; }
        return demana((form.dataset.msgSubcta || 'Subcompta') + ' (' + nom + ')', '').then(function (v) { if (v === null) throw 'stop'; v = String(v).trim(); q(tr, camp).value = v; vars[k] = v; });
      }
      function seg() {
        if (i >= ls.length) { aplicant = false; descuadre(); var u = filaBuida(); q(u, 'cta').focus(); return; }
        var l = ls[i++], tr = filaBuida(), ant = tr.previousElementSibling;
        var cta = String(l.cta || ''), par = String(l.par || ''), des = String(l.des || ''), fo = String(l.fo || '').toUpperCase(), col = l.dh === 'H' ? 'hab' : 'deb';
        var pas = Promise.resolve();
        // subcompta
        pas = pas.then(function () {
          if (/^A/i.test(cta)) { q(tr, 'cta').value = ant ? q(ant, 'cta').value : ''; return; }
          if (/^C/i.test(cta)) return compteVar(cta, tr, 'cta');   // 25/11/2026 apunts predefinits: "CTA 1"... = subcompta variable (com FACWIN BuscarPrede)
          if (cta) { q(tr, 'cta').value = cta; return; }
          return demana(form.dataset.msgSubcta || 'Subcompta', '').then(function (v) { if (v === null) throw 'stop'; q(tr, 'cta').value = v; });
        });
        // concepte
        pas = pas.then(function () {
          if (/^ANT/i.test(des) && ant) { q(tr, 'des').value = q(ant, 'des').value; return; }
          if (des.charAt(1).toUpperCase() === 'F') { q(tr, 'des').value = (des.substr(2) + ' ' + data).trim(); return; }
          if (des.charAt(0) === '+') { q(tr, 'des').value = des.substr(1); return; }
          return demana(form.dataset.msgConcepte || 'Concepte', /^ANT/i.test(des) ? '' : des).then(function (v) { if (v === null) throw 'stop'; q(tr, 'des').value = v; });
        });
        // contrapartida i analítica
        pas = pas.then(function () {
          ['cen', 'pro', 'dep', 'sec'].forEach(function (c) { if (l[c] != null) q(tr, c).value = l[c]; });
          if (/^C/i.test(par)) return compteVar(par, tr, 'par');   // 25/11/2026 apunts predefinits: contrapartida variable
          q(tr, 'par').value = /^A/i.test(par) ? (ant ? q(ant, 'par').value : '') : par;
        });
        // import
        pas = pas.then(function () {
          if (fo.charAt(0) === 'C') {
            var dif = 0; tbody.querySelectorAll('tr').forEach(function (x) { if (x !== tr) dif += num(q(x, 'deb').value) - num(q(x, 'hab').value); });
            if (dif > 0) q(tr, 'hab').value = f2(dif); else if (dif < 0) q(tr, 'deb').value = f2(-dif);
            return;
          }
          if (fo.charAt(0) === 'N' && vars[fo] != null) { q(tr, col).value = vars[fo]; return; }
          return demana((q(tr, 'des').value || '') + ' — ' + (col === 'deb' ? 'Deure' : 'Haver'), '').then(function (v) {
            if (v === null) throw 'stop'; v = f2(num(v)); q(tr, col).value = num(v) ? v : ''; if (fo.charAt(0) === 'N') vars[fo] = v;
          });
        });
        // IVA
        pas = pas.then(function () {
          var c3 = q(tr, 'cta').value.substr(0, 3), iva = num(l.iva);
          if ((c3 === '472' || c3 === '477') && iva) {
            var imp = num(q(tr, col).value);
            q(tr, 'iva').value = String(iva); if (l.serf && l.serf !== '0') q(tr, 'reg').value = l.serf;
            q(tr, 'imp').value = f2(imp * 100 / iva);
          }
          descuadre();
        });
        pas.then(seg).catch(function () { aplicant = false; descuadre(); });
      }
      seg();
    }).catch(function () { aplicant = false; });
  }

  // ---- Línies: fletxes, inserir (Ins), esborrar (F8) ----
  var actual = null;
  tbody.addEventListener('keydown', function (ev) {
    // 2.511 (l'usuari: «com els albarans: Intro una de nova»): Intro a l'Haver passa a la subcompta de la línia següent (n'hi ha una de nova al final);
    // les línies d'IVA (472 / 477) continuen pels camps d'IVA, registre i base, i Intro a la base també passa a la línia següent.
    if (ev.key === 'Enter' && !ev.ctrlKey && !ev.altKey) {
      var tE = ev.target, trE = tE.closest('tr'); if (!trE || buida(trE)) return;
      var c3 = q(trE, 'cta').value.trim().substr(0, 3), iva = c3 === '472' || c3 === '477';
      if (!(tE.classList.contains('hab') && !iva) && !tE.classList.contains('imp')) return;
      ev.preventDefault(); ev.stopPropagation();
      var nx = trE.nextElementSibling || afegeix(); var cn = q(nx, 'cta'); cn.focus(); cn.select(); return;
    }
    if (ev.key !== 'ArrowDown' && ev.key !== 'ArrowUp') return;
    var tr = ev.target.closest('tr'); if (!tr) return; ev.preventDefault();
    var dst = ev.key === 'ArrowDown' ? tr.nextElementSibling : tr.previousElementSibling;
    if (!dst && ev.key === 'ArrowDown') { if (buida(tr)) return; dst = afegeix(); }
    if (dst) { var c = dst.querySelector('.' + ev.target.className.split(' ').pop()) || q(dst, 'cta'); c.focus(); c.select(); }
  });
  function esborra() {
    var tr = actual; if (!tr || !tbody.contains(tr)) return;
    if (buida(tr)) return;
    pregunta(form.dataset.msgTreu.replace('%s', (q(tr, 'cta').value + ' ' + q(tr, 'des').value).trim())).then(function (si) {
      if (!si) return;
      if (tr === tbody.lastElementChild) tr.querySelectorAll('input').forEach(function (i) { i.value = ''; }); else tr.remove();
      descuadre(); actual = null; primera();
    });
  }
  function insereix() { var tr = actual; var html = plantilla.innerHTML.replace(/\[9999\]/g, '[' + (nfila++) + ']'); if (tr && tbody.contains(tr)) tr.insertAdjacentHTML('beforebegin', html); else tbody.insertAdjacentHTML('beforeend', html); var n = tr && tbody.contains(tr) ? tr.previousElementSibling : tbody.lastElementChild; q(n, 'cta').focus(); }
  document.addEventListener('keydown', function (ev) {
    if (document.querySelector('dialog[open]')) return;
    if (ev.key === 'F8') { ev.preventDefault(); esborra(); }
    else if (ev.key === 'Insert') { ev.preventDefault(); insereix(); }
  });
  // 2.511 (l'usuari: «la pantalla d'assentaments hauria de funcionar com la d'albarans: Intro un de nou, F2 cerques al camp actiu i Esc sortir o
  // desar»): Sortir (icona, X o Esc) com als albarans (erp.js): «Desar» / «Sortir sense desar». Esc + Desar → desa i apunt nou; icona → desa i al menú.
  document.addEventListener('DOMContentLoaded', function () {   // erp.js es carrega després d'aquest fitxer
    window.erpSortidaDocument({ form: form, urlNou: U + 'nou=1', potDesar: true,
      ocupat: function () { return aplicant; },
      teContingut: function () { return form.dataset.num !== '' || Array.prototype.some.call(tbody.querySelectorAll('tr'), function (tr) { return !buida(tr); }); } });
  });
  var b; if ((b = document.getElementById('bf8'))) b.addEventListener('click', esborra);
  if ((b = document.getElementById('bins'))) b.addEventListener('click', insereix);
  if ((b = document.getElementById('besb'))) b.addEventListener('click', function () { pregunta(form.dataset.msgEsb).then(function (si) { if (si) document.getElementById('fesb').submit(); }); });
  descuadre();
  if (form.dataset.pred === '1') { panPred.hidden = false; fec.focus(); }
})();
