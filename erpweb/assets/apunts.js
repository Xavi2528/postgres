// Entrada d'Apunts com FACWIN: número (o *), data, predefinit i línies; a baix, la subcompta de la línia, el seu saldo i el descuadre.
(function () {
  'use strict';
  var form = document.querySelector('form.apunts'); if (!form) return;
  var tbody = document.querySelector('#linies tbody'), plantilla = document.getElementById('nova-linia');
  var codi = document.getElementById('codi'), fec = document.getElementById('fec'), pred = document.getElementById('pred'), panPred = document.getElementById('appred');
  var nfila = tbody.rows.length;
  var banc = document.getElementById('banc'), panBanc = document.getElementById('apbanc');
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
  // 2.513 (com FACWIN): amb el Banc posat, la línia 1 d'un apunt nou porta la subcompta del banc; Pagament (7) va a l'Haver, Cobrament (8) al Deure
  function primera() {
    var tr = tbody.firstElementChild, c = q(tr, 'cta'), bk = banc && !panBanc.hidden ? banc.value.trim() : '';
    if (bk && form.dataset.num === '' && buida(tr)) {
      c.value = bk; c.dispatchEvent(new Event('input', { bubbles: true })); c.dispatchEvent(new Event('change', { bubbles: true }));
      var tp = document.getElementById('tip').value; c = q(tr, tp === '7' ? 'hab' : (tp === '8' ? 'deb' : 'des'));
    }
    c.focus(); c.select();
  }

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
  // 2.513 (com FACWIN): número a Concepte = el text d'aquell concepte; «número+text» = concepte i text. Un centre de cost porta el seu projecte, departament i secció.
  var CONC = JSON.parse(form.dataset.conc || '{}'), CENS = JSON.parse(form.dataset.cens || '{}');
  tbody.addEventListener('change', function (ev) {
    var i = ev.target, m;
    if (i.classList.contains('des') && (m = /^\s*(\d+)\s*(?:\+(.*))?$/.exec(i.value)) && CONC[parseInt(m[1], 10)]) i.value = (CONC[parseInt(m[1], 10)] + (m[2] ? ' ' + m[2].trim() : '')).substr(0, 30);
    if (i.classList.contains('cen') && CENS[i.value.trim()]) { var tr = i.closest('tr'); ['pro', 'dep', 'sec'].forEach(function (c, n) { var v = CENS[i.value.trim()][n]; if (v) q(tr, c).value = v; }); }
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
    window.erpSortidaDocument({ form: form, urlNou: form.dataset.torna || U + 'nou=1', potDesar: true, totSortir: true,
      ocupat: function () { return aplicant; },
      teContingut: function () { return form.dataset.num !== '' || Array.prototype.some.call(tbody.querySelectorAll('tr'), function (tr) { return !buida(tr); }); } });
  });
  var b; if ((b = document.getElementById('bf8'))) b.addEventListener('click', esborra);
  if ((b = document.getElementById('bins'))) b.addEventListener('click', insereix);
  if ((b = document.getElementById('besb'))) b.addEventListener('click', function () { pregunta(form.dataset.msgEsb).then(function (si) { if (si) document.getElementById('fesb').submit(); }); });

  // ---- 2.512 (l'usuari, foto de FACWIN): finestres de la paperera (Anul·lar apunts) i de la impressora, amb el mateix aspecte que la d'albarans
  var es = document.documentElement.lang === 'es', T = function (ca, e) { return es ? e : ca; };
  var lupa = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M15.5 15.5L21 21" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg>';
  function finestraRang(ico, titol, dalt, peu, botons, accio) {
    var sub = function (n, t) { return '<label>' + t + '<span class="amb"><input name="' + n + '" maxlength="10" autocomplete="off" data-cerca="subctes" data-cerca-titol="' + T('Cercar subcompta', 'Buscar subcuenta') + ' (F2)"><button type="button" class="lupa" data-lupa="' + n + '" title="F2">' + lupa + '</button></span></label>'; };
    var d = document.createElement('dialog'); d.className = 'dimpnou';
    d.innerHTML = '<form autocomplete="off"><header><span class="ico">' + ico + '</span><div><b>' + titol + '</b><small>' + T('Sèrie', 'Serie') + ' ' + SER + ' · Esc = ' + T('tancar', 'cerrar') + '</small></div><span class="sp"></span>'
      + '<button type="button" class="x" data-m="sortir" aria-label="' + T('Tancar', 'Cerrar') + '">✕</button></header><div class="cos">' + dalt
      + '<section><h4>' + T('Per data', 'Por fecha') + '</h4><div class="par"><label>Inicial<input name="f1" type="date"></label><label>Final<input name="f2" type="date"></label></div></section>'
      + '<section><h4>' + T('Per apunt', 'Por asiento') + '</h4><div class="par"><label>Inicial<input name="n1" class="n" inputmode="numeric"></label><label>Final<input name="n2" class="n" inputmode="numeric"></label></div></section>'
      + '<section class="tot"><h4>' + T('Subcompta', 'Subcuenta') + '<small>' + T('en blanc = totes', 'en blanco = todas') + '</small></h4><div class="par">' + sub('c1', 'Inicial') + sub('c2', 'Final') + '</div></section></div>'
      + '<footer><small>' + peu + '</small><span class="sp"></span><button type="button" class="b" data-m="sortir">' + T('Sortir', 'Salir') + '</button>' + botons + '</footer></form>';
    document.body.appendChild(d);
    var fm = d.querySelector('form');
    d.addEventListener('close', function (ev) { if (ev.target === d) d.remove(); });
    fm.addEventListener('submit', function (ev) { ev.preventDefault(); });
    [['n1', 'n2'], ['c1', 'c2']].forEach(function (p) { fm[p[0]].addEventListener('change', function () { if (fm[p[0]].value.trim() && !fm[p[1]].value.trim()) fm[p[1]].value = fm[p[0]].value; }); });   // un de sol: final = inicial
    d.addEventListener('click', function (ev) {
      var l = ev.target.closest('button[data-lupa]'); if (l) { window.erpCercaCamp(fm[l.dataset.lupa]); return; }
      var x = ev.target.closest('button[data-m]'); if (!x) return;
      if (x.dataset.m === 'sortir') d.close(); else accio(x.dataset.m, fm, d, x);
    });
    d.showModal(); return fm;
  }
  function avui() { return new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10); }
  function teLinies() { return Array.prototype.some.call(tbody.rows, function (tr) { return !buida(tr); }); }

  // Paperera sense cap apunt obert: primer es compten (sense tocar res), es pregunta i després es demana la contrasenya (erp.js)
  if ((b = document.getElementById('banul'))) b.addEventListener('click', function () {
    if (teLinies()) { pregunta(T("Primer desa l'apunt que estàs fent o surt-ne.", 'Primero graba el asiento que estás haciendo o sal de él.'), true); return; }
    var tipus = '<section class="tot"><h4>' + T('Tipus Apunt', 'Tipo de asiento') + '</h4><select name="tip">' + document.getElementById('tip').innerHTML + '</select></section>';
    var fm = finestraRang('🗑️', T('Anul·lar apunts', 'Anular asientos'), tipus, T('Si poses números, les dates no compten. S\'esborren els apunts sencers.', 'Si pones números, las fechas no cuentan. Se borran los asientos enteros.'),
      '<button type="button" class="b pri" data-m="ok">✔ ' + T('Acceptar', 'Aceptar') + '</button>', function (m, fm, d, bt) {
        var envia = function (util, esperats) {
          var f = new FormData(fm); f.set('util', util); f.set('csrf', form.querySelector('input[name="csrf"]').value); if (esperats != null) f.set('esperats', String(esperats));
          return fetch('apunts.php?s=' + SER + '&nou=1', { method: 'POST', body: f, credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); })
            .then(function (j) { if (!j.ok) throw new Error(j.error || 'Error'); return j; });
        };
        bt.disabled = true;
        envia('compta').then(function (j) {
          var rec = j.rec ? ' ' + T('(%s de recollides de Z no es toquen: es desfan a Tresoreria.)', '(%s de recogidas de Z no se tocan: se deshacen en Tresoreria.)').replace('%s', j.rec) : '';
          if (!j.n) return pregunta(T('No hi ha cap apunt per esborrar amb aquestes dades.', 'No hay ningún asiento para borrar con estos datos.') + rec, true);
          return pregunta(T("S'esborraran %n apunts sencers (del %a al %b) i no es poden recuperar. És correcte?", 'Se borrarán %n asientos enteros (del %a al %b) y no se pueden recuperar. ¿Es correcto?')
            .replace('%n', j.n).replace('%a', j.pri).replace('%b', j.dar) + rec).then(function (si) {
              if (!si) return;
              return envia('esborrar_rang', j.n).then(function (k) { location = U + 'nou=1&esborrats=' + k.n; });
            });
        }).catch(function (e) { return pregunta(e.message, true); }).then(function () { bt.disabled = false; });
      });
    fm.tip.selectedIndex = 0; fm.f1.value = avui(); fm.f2.value = avui(); fm.tip.focus();
  });

  // Impressora: el Llibre Diari (comptes_imp.php) de l'apunt obert o d'apunt a apunt, de data a data i per subcompta
  if ((b = document.getElementById('bapimp'))) b.addEventListener('click', function () {
    var titol = T('Imprimir apunts', 'Imprimir asientos');
    var fm = finestraRang('🖨️', titol, '', T("En blanc = sense límit. S'imprimeix el que està desat.", 'En blanco = sin límite. Se imprime lo que está grabado.'),
      '<button type="button" class="b" data-m="pant">🖥️ Pantalla</button><button type="button" class="b pri" data-m="imp">🖨️ ' + T('Impressora', 'Impresora') + '</button>', function (m, fm, d) {
        var p = new URLSearchParams({ m: 'diari', ser: SER, regul: '1' });
        [['f1', 'des'], ['f2', 'fin'], ['n1', 'ap_i'], ['n2', 'ap_f'], ['c1', 'cta_i'], ['c2', 'cta_f']].forEach(function (c) { var v = fm[c[0]].value.trim(); if (v) p.set(c[1], v); });
        if (![].some.call(['f1', 'f2', 'n1', 'n2', 'c1', 'c2'], function (c) { return fm[c].value.trim(); })) { pregunta(T('Posa un número, una data o una subcompta.', 'Pon un número, una fecha o una subcuenta.'), true).then(function () { fm.n1.focus(); }); return; }
        if (m === 'imp') p.set('imprimir', '1');
        var url = 'comptes_imp.php?' + p.toString(); d.close();
        if (m === 'imp' && window.F360imp && F360imp.marc && F360imp.marc(url)) return;
        var a = document.createElement('a'); a.href = '#'; a.dataset.pdf = url; a.dataset.titol = titol; document.body.appendChild(a); a.click(); a.remove();
      });
    if (form.dataset.num) { fm.n1.value = fm.n2.value = form.dataset.num; fm.f1.value = fm.f2.value = fec.defaultValue || fec.value; }
    else if (form.dataset.ultim) { fm.n1.value = fm.n2.value = form.dataset.ultim; fm.f1.value = fm.f2.value = form.dataset.ultimFec; }   // 2.513: l'últim que s'ha fet
    fm.n1.focus(); fm.n1.select();
  });

  // ---- 2.513: Ordenar, Banc i Copiar (com FACWIN) ----
  function ocupat() { if (form.dataset.num === '' && teLinies()) { pregunta(T("Primer desa l'apunt que estàs fent o surt-ne.", 'Primero graba el asiento que estás haciendo o sal de él.'), true); return true; } return false; }
  if ((b = document.getElementById('bord'))) b.addEventListener('click', function () { if (!ocupat()) location = 'utilapunts.php?m=ordenar'; });
  var KB = 'erp_apbanc';   // el banc es queda posat d'un apunt a l'altre fins que es torna a clicar la icona (o es tanca el programa)
  function desaBanc() { try { if (panBanc.hidden) sessionStorage.removeItem(KB); else sessionStorage.setItem(KB, banc.value.trim()); } catch (e) {} }
  function nomBanc() {
    var v = banc.value.trim(), o = document.getElementById('bancnom'); o.textContent = ''; if (!v) return Promise.resolve(true);
    return api('f=subcta&c=' + encodeURIComponent(v) + S).then(function (d) { if (d.error) { banc.value = ''; desaBanc(); return pregunta(d.error, true).then(function () { banc.focus(); return false; }); } o.textContent = d.des; return true; }).catch(function () { return true; });
  }
  if ((b = document.getElementById('bbanc'))) b.addEventListener('click', function () { panBanc.hidden = !panBanc.hidden; desaBanc(); if (!panBanc.hidden) { banc.focus(); banc.select(); } });
  banc.addEventListener('change', function () { desaBanc(); nomBanc(); });
  banc.addEventListener('keydown', function (ev) { if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation(); fec.focus(); });
  try { var bk0 = sessionStorage.getItem(KB); if (bk0 !== null) { panBanc.hidden = false; banc.value = bk0; nomBanc(); } } catch (e) {}

  if ((b = document.getElementById('bcopi'))) b.addEventListener('click', function () {
    if (ocupat()) return;
    var d = document.createElement('dialog'); d.className = 'dimpnou';
    d.innerHTML = '<form autocomplete="off"><header><span class="ico">📄</span><div><b>' + T('Copiar apunts', 'Copiar asientos') + '</b><small>' + T('Sèrie', 'Serie') + ' ' + SER + ' · Esc = ' + T('tancar', 'cerrar') + '</small></div><span class="sp"></span>'
      + '<button type="button" class="x" data-m="sortir" aria-label="' + T('Tancar', 'Cerrar') + '">✕</button></header><div class="cos">'
      + '<section><h4><label><input type="radio" name="que" value="un" checked> ' + T('Un apunt', 'Un asiento') + '</label></h4><label>' + T('Número', 'Número') + '<input name="num" class="n" inputmode="numeric"></label></section>'
      + '<section><h4><label><input type="radio" name="que" value="nom"> ' + T("Les nòmines d'un dia", 'Las nóminas de un día') + '</label></h4><label>' + T('Data de les nòmines', 'Fecha de las nóminas') + '<input name="org" type="date"></label></section>'
      + '<section class="tot"><h4>' + T('Copiar a la data', 'Copiar a la fecha') + '</h4><label><input name="dst" type="date"></label></section></div>'
      + '<footer><small>' + T('Cada còpia és un apunt nou amb el número següent.', 'Cada copia es un asiento nuevo con el número siguiente.') + '</small><span class="sp"></span><button type="button" class="b" data-m="sortir">' + T('Sortir', 'Salir') + '</button><button type="button" class="b pri" data-m="ok">✔ ' + T('Copiar', 'Copiar') + '</button></footer></form>';
    document.body.appendChild(d); var fm = d.querySelector('form');
    d.addEventListener('close', function (ev) { if (ev.target === d) d.remove(); });
    fm.addEventListener('submit', function (ev) { ev.preventDefault(); });
    fm.num.addEventListener('input', function () { fm.que.value = 'un'; }); fm.org.addEventListener('change', function () { if (fm.org.value) fm.que.value = 'nom'; });
    d.addEventListener('click', function (ev) {
      var x = ev.target.closest('button[data-m]'); if (!x) return; if (x.dataset.m === 'sortir') { d.close(); return; }
      var nom = fm.que.value === 'nom', bu = nom ? (fm.org.value ? null : fm.org) : (fm.num.value.trim() ? null : fm.num); if (!bu && !fm.dst.value) bu = fm.dst;
      if (bu) { bu.focus(); return; }
      pregunta((nom ? T('Copiar les nòmines al %s?', '¿Copiar las nóminas al %s?') : T("Copiar l'apunt %n al %s?", '¿Copiar el asiento %n al %s?').replace('%n', fm.num.value.trim())).replace('%s', fm.dst.value.split('-').reverse().join('/'))).then(function (si) {
        if (!si) return; x.disabled = true;
        var f = new FormData(fm); f.set('util', 'copiar'); f.set('csrf', form.querySelector('input[name="csrf"]').value);
        return fetch('apunts.php?s=' + SER + '&nou=1', { method: 'POST', body: f, credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) {
          if (!j.ok) throw new Error(j.error || 'Error');
          location = U + (j.n === 1 ? 'n=' + j.dar : 'nou=1') + '&copiats=' + j.n + '&cpri=' + j.pri + '&cdar=' + j.dar;
        }).catch(function (e) { x.disabled = false; return pregunta(e.message, true); });
      });
    });
    d.showModal(); fm.num.value = form.dataset.num || form.dataset.ultim || ''; fm.dst.value = avui(); fm.num.focus(); fm.num.select();
  });
  descuadre();
  if (form.dataset.pred === '1') { panPred.hidden = false; fec.focus(); }
})();
