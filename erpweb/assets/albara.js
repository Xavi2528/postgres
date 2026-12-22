// Albarà de Venda: ritme i línies com FACWIN (codi d'article → descripció, preu i IVA; import al moment; línia nova al final).
// Les preguntes (alta, esborrar línia, desar amb Esc...) surten al mig de la pantalla amb Sí / No (erpPregunta d'erp.js).
(function () {
  'use strict';
  var form = document.querySelector('form.albara'); if (!form) return;
  // 1.60: la mateixa fitxa fa les comandes de venda (comanda.php, data-d="com")
  var SELF = form.dataset.self || 'albara.php', D = form.dataset.d ? '&d=' + encodeURIComponent(form.dataset.d) : '';
  var tbody = document.querySelector('#linies tbody'), plantilla = document.getElementById('nova-linia');
  var cli = document.getElementById('alb_cli'), clidades = document.getElementById('clidades');
  var nfila = tbody ? tbody.rows.length : 0;
  function pregunta(text, avis) { return window.erpPregunta ? window.erpPregunta(text, avis) : Promise.resolve(avis ? (alert(text), true) : confirm(text)); }
  function num(v) { v = String(v || '').replace(',', '.'); var n = parseFloat(v); return isNaN(n) ? 0 : n; }
  // 2.903 (22/12/2026, l'usuari: «si un albarán no tiene nada, no se graba; lo has de bloquear antes»): un document NOU sense cap línia
  // no s'envia mai (ni Desar, ni Intro al final, ni Esc, ni Sortir › Desar): no gasta número. Amb Sortir, simplement surt.
  function buit() {
    if (form.dataset.nou !== '1' || !tbody) return false;
    var ple = Array.prototype.filter.call(tbody.querySelectorAll('tr'), function (tr) { var a = tr.querySelector('.art'), d = tr.querySelector('.des'); return (a && a.value.trim() !== '' && a.value.trim() !== '0') || (d && d.value.trim() !== ''); });
    if (!ple.length) return true;
    if (form.dataset.d === 'com') return false;   // previsió: pot anar sense preu
    var t = 0; ple.forEach(function (tr) { var q = function (c) { var e = tr.querySelector('.' + c); return e ? num(e.value) : 0; }; t += (q('can') - q('dev')) * q('pre') * (1 - q('dto') / 100); });
    return Math.abs(t) < 0.005;   // «si está a cero, no se graba»
  }
  function aturaBuit() {
    if (!buit()) return false;
    var s = form.querySelector('input[name="sortir"]'); if (s && s.value === '1') { location = 'inici.php'; return true; }
    var g = form.querySelector('input[name="seguent"]'); if (g) g.value = '';
    pregunta('L\'albarà no té cap línia o està a zero: no es desa i no gasta cap número.', true); return true;
  }
  form.addEventListener('submit', function (ev) { if (aturaBuit()) { ev.preventDefault(); ev.stopImmediatePropagation(); } }, true);
  var envia = form.submit; form.submit = function () { if (!aturaBuit()) envia.call(form); };
  function fix(n, d) { return (Math.round(n * Math.pow(10, d)) / Math.pow(10, d)).toFixed(d); }
  function api(params) {
    return fetch('api.php?' + params, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json(); });
  }
  function recalcula(tr) {
    if (!tr) return;
    var q = function (c) { return tr.querySelector('.' + c); };
    if (!q('can')) return;
    var imp = (num(q('can').value) - num(q('dev').value)) * num(q('pre').value) * (1 - num(q('dto').value) / 100);
    q('imp').textContent = (q('art').value || q('des').value) ? fix(imp, 2) : '';
    totals();
  }
  // 2.456 (l'usuari: «al hacer intro no calcula el albarán; siempre que nos movamos ha de recalcular»): els TOTALS de baix
  // (Total Brut, Base Imp., Descompte, IVA, Total) es recalculen a la pantalla a cada canvi, igual que el servidor (inc/albara.php alb_totals)
  function r2(n) { return Math.round((n + (n >= 0 ? 1e-9 : -1e-9)) * 100) / 100; }
  function eur(n) { var s = Math.abs(n).toFixed(2).split('.'); return (n < 0 ? '-' : '') + s[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',' + s[1]; }
  function totals() {
    var caixes = document.querySelectorAll('#totals .tcaixa > div'); if (caixes.length < 6 || !tbody) return;
    var per = {}, tip = form.dataset.tip || 'T', dtoG = num(form.alb_dto ? form.alb_dto.value : 0);
    tbody.querySelectorAll('tr').forEach(function (tr) {
      var a = tr.querySelector('.art'), d = tr.querySelector('.des'), c = tr.querySelector('.can'); if (!c || !((a && a.value.trim()) || (d && d.value.trim()))) return;
      var imp = r2((num(c.value) - num(tr.querySelector('.dev').value)) * num(tr.querySelector('.pre').value) * (1 - num(tr.querySelector('.dto').value) / 100));
      var iva = String(num(tr.querySelector('.iva').value)); per[iva] = (per[iva] || 0) + imp;
    });
    var ivas = Object.keys(per).sort(function (x, y) { return +x - +y; }), col = { brut: [], base: [], iva: [], req: [] }, total = 0, des = 0;
    ivas.forEach(function (iv) {
      var brut = per[iv], dsc = r2(brut * dtoG / 100), bd = brut - dsc, t = +iv, base, quota, tot;
      if (tip === 'F') { base = r2(bd); quota = r2(base * t / 100); tot = base + quota; } else { base = r2(bd / (1 + t / 100)); quota = r2(bd - base); tot = bd; }
      if (r2(brut) === 0) { total += tot; des += dsc; return; }
      col.brut.push(eur(r2(brut))); col.base.push(eur(base)); col.iva.push('<small>' + t + '%</small> ' + eur(quota)); col.req.push('<small>0%</small> 0,00');
      total += tot; des += dsc;
    });
    var posa = function (i, v) { caixes[i].innerHTML = v.length ? v.join('<br>') : '0,00'; };
    posa(0, col.brut); posa(1, col.base); caixes[2].textContent = eur(r2(des)); posa(3, col.iva); posa(4, col.req); caixes[5].textContent = eur(r2(total));
    var p = document.getElementById('provisional'); if (p) p.remove();
  }
  if (form.alb_dto) form.alb_dto.addEventListener('input', totals);
  function novaFila() { return plantilla.innerHTML.replace(/\[9999\]/g, '[' + (nfila++) + ']'); }
  function afegeixFila() { if (plantilla) tbody.insertAdjacentHTML('beforeend', novaFila()); }

  // ---- Es comença al camp Albarà ----
  //  número que existeix + Enter → l'obre · número que no existeix → pregunta si es dona d'alta · buit + Enter → Data
  var codi = document.getElementById('codi'), fec = document.getElementById('alb_fec');
  function serie() { var s = document.getElementById('alb_serie') || document.getElementById('serie'); return (s && s.value) || 'A'; }
  if (codi) codi.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter') return;
    ev.preventDefault(); ev.stopPropagation();
    var v = codi.value.trim();
    // 2.384 NORMA GENERAL (l'usuari): número en blanc + Intro en un document obert → document nou
    if (v === '' && form.dataset.nou !== '1') { location = SELF + '?nou=1&s=' + encodeURIComponent(serie()) + D; return; }
    if (v === '' || v === String(form.dataset.num || '')) { if (fec) fec.focus(); return; }
    if (!/^\d+$/.test(v)) { codi.select(); return; }
    api('f=albara_num&s=' + encodeURIComponent(serie()) + '&n=' + encodeURIComponent(v) + D).then(function (d) {
      if (d.k) { location = SELF + '?k=' + encodeURIComponent(d.k); return; }
      pregunta((form.dataset.msgAlta || '%s?').replace('%s', serie() + '-' + v)).then(function (si) {
        if (si) location = SELF + '?nou=1&s=' + encodeURIComponent(serie()) + '&num=' + encodeURIComponent(v);
        else { codi.value = form.dataset.num || ''; codi.focus(); codi.select(); }
      });
    }).catch(function () {});
  });
  // Client + Enter → a les línies (el viatge, dte i referència es poden tocar amb el ratolí o Tab)
  if (cli) cli.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter' || !tbody) return;
    var a = tbody.querySelector('input.art:not([readonly])'); if (!a) return;
    ev.preventDefault(); ev.stopPropagation();
    cli.dispatchEvent(new Event('change', { bubbles: true }));
    a.focus(); a.select();
  });
  if (cli) cli.addEventListener('change', function () {
    var c = cli.value.trim(); if (!c) return;
    api('f=client&c=' + encodeURIComponent(c)).then(function (d) {
      var cd = clidades.querySelectorAll('.cd');
      cd.forEach(function (s) { s.textContent = ''; s.classList.remove('mut'); });
      if (d.error) { pregunta(d.error, true).then(function () { cli.value = ''; cli.focus(); }); return; }
      [d.raz, d.nom, d.dom, d.dni, d.tel].forEach(function (t, i) { if (cd[i]) cd[i].textContent = t || ''; });
      if (d.via && form.alb_via && !form.alb_via.value) form.alb_via.value = d.via;
    }).catch(function () {});
  });

  // ---- Utilitats (botó d'eines): duplicar / esborrar l'albarà (esborrar pregunta abans) ----
  var butil = document.getElementById('butil'), mutil = document.getElementById('mutil');
  if (butil && mutil) {
    butil.addEventListener('click', function (ev) {
      ev.stopPropagation(); var r = butil.getBoundingClientRect();
      mutil.style.left = r.left + 'px'; mutil.style.top = (r.bottom + 2) + 'px'; mutil.hidden = !mutil.hidden;
      if (!mutil.hidden) { var b = mutil.querySelector('button'); if (b) b.focus(); }
    });
    document.addEventListener('click', function (ev) { if (!ev.target.closest('#mutil')) mutil.hidden = true; });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && !mutil.hidden) { mutil.hidden = true; ev.preventDefault(); } });   // Esc tanca el menú (no surt de l'albarà)
    mutil.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-confirma]'); if (!b) return;
      ev.preventDefault(); mutil.hidden = true;
      pregunta(b.dataset.confirma).then(function (si) {
        if (!si) return;
        if (b.form.requestSubmit) { b.form.requestSubmit(b); return; }   // 2.523: sense camp afegit (si es cancel·la la contrasenya, no queda «esborrar» al formulari)
        var f = b.form, h = document.createElement('input'); h.type = 'hidden'; h.name = b.name; h.value = b.value; f.appendChild(h); f.submit();
      });
    });
  }
  if (!tbody || !plantilla || !plantilla.innerHTML.trim()) return;     // albarà facturat: només consulta

  // 2.459 (l'usuari: «en modificar un documento también ha de recalcular por las líneas»): en obrir-lo es recalculen
  // tots els imports i els totals, i en sortir de qualsevol camp d'una línia (Enter, fletxes, Tab o ratolí) també
  Array.prototype.forEach.call(tbody.rows, function (tr) { recalcula(tr); });
  totals();
  tbody.addEventListener('focusout', function (ev) { var tr = ev.target.closest && ev.target.closest('tr'); if (tr) recalcula(tr); });
  // 2.463 (l'usuari: «al poner el número y con Intro sale el albarán, el foco se pone en la primera cantidad, no pasa por los campos»)
  if (form.dataset.nou !== '1') {
    var q1 = tbody.querySelector('tr input.can:not([readonly])');
    if (q1 && descrFila(q1.closest('tr'))) { if (codi) codi.removeAttribute('autofocus'); q1.setAttribute('autofocus', ''); ultimaFila = q1.closest('tr'); q1.focus(); q1.select(); }
  }

  // ---- Línies ----
  var ultimaFila;   // 2.523: sense «= null» (esborrava la línia on s'ha posat el cursor en obrir-lo i F8 no feia res)
  tbody.addEventListener('focusin', function (ev) { ultimaFila = ev.target.closest('tr'); });
  function filaActual() { return (ultimaFila && tbody.contains(ultimaFila)) ? ultimaFila : null; }
  function descrFila(tr) { var a = tr.querySelector('.art').value.trim(), d = tr.querySelector('.des').value.trim(); return (a + ' ' + d).trim(); }
  function enfocaArt(tr) { var a = tr && tr.querySelector('input.art'); if (a) { a.focus(); a.select(); } }

  // Esborrar línia (botó "–" de la barra o F8): pregunta al mig "és correcte?"
  function esborraLinia() {
    var tr = filaActual(); if (!tr) return;
    var d = descrFila(tr);
    if (!d) { enfocaArt(tr); return; }                                  // línia buida: no cal preguntar
    pregunta((form.dataset.msgTreu || '%s?').replace('%s', d)).then(function (si) {
      if (!si) { enfocaArt(tr); return; }
      if (tr === tbody.lastElementChild) { tr.querySelectorAll('input:not([readonly])').forEach(function (i) { i.value = ''; }); recalcula(tr); enfocaArt(tr); return; }
      var seg = tr.nextElementSibling; tr.remove(); recalcula(tbody.lastElementChild); ultimaFila = seg; enfocaArt(seg);
    });
  }
  // Inserir línia (botó "+" de la barra o Ins): una línia buida damunt de la línia on és el cursor (o al final)
  function insereixLinia() {
    var tr = filaActual();
    if (tr) tr.insertAdjacentHTML('beforebegin', novaFila()); else afegeixFila();
    var nova = tr ? tr.previousElementSibling : tbody.lastElementChild; ultimaFila = nova; enfocaArt(nova);
  }
  document.addEventListener('keydown', function (ev) {
    if (document.querySelector('dialog[open]')) return;
    if (ev.key === 'F8') { ev.preventDefault(); esborraLinia(); }
    else if (ev.key === 'Insert') { ev.preventDefault(); insereixLinia(); }
  });
  var bf8 = document.getElementById('bf8'); if (bf8) bf8.addEventListener('click', esborraLinia);
  var bins = document.getElementById('bins'); if (bins) bins.addEventListener('click', insereixLinia);

  // ---- Copiar albarà: tria un albarà anterior del mateix client i n'afegeix les línies (al final) ----
  function triaAlbara(files, titol) {
    return new Promise(function (resol) {
      var d = document.createElement('dialog'); d.className = 'dcerca ample';
      d.innerHTML = '<div class="ftitol"><b></b><span class="sp"></span><form method="dialog"><button class="ftancar" aria-label="Tancar"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></button></form></div><div class="dcos"><ul class="resultats cols" role="listbox"></ul></div>';
      d.querySelector('b').textContent = titol || form.dataset.msgCopiaTitol || '';
      var ul = d.querySelector('ul'), sel = 0, triat = null;
      files.forEach(function (f, i) {
        var li = document.createElement('li'), a = document.createElement('a'); a.href = '#'; a.dataset.i = i;
        var c1 = document.createElement('span'); c1.className = 'rc'; a.appendChild(c1);
        var c2 = document.createElement('span'); c2.textContent = f.r; a.appendChild(c2);
        var s = document.createElement('small'); s.textContent = f.n || ''; a.appendChild(s); li.appendChild(a); ul.appendChild(li);
      });
      var ll = ul.querySelectorAll('a'); ll[0].classList.add('sel');
      function mou(n) { ll[sel].classList.remove('sel'); sel = (sel + n + ll.length) % ll.length; ll[sel].classList.add('sel'); ll[sel].focus(); }
      d.addEventListener('keydown', function (ev) {
        ev.stopPropagation();
        if (ev.key === 'ArrowDown') { ev.preventDefault(); mou(1); } else if (ev.key === 'ArrowUp') { ev.preventDefault(); mou(-1); }
        else if (ev.key === 'Enter') { ev.preventDefault(); triat = files[sel]; d.close(); }
      });
      ul.addEventListener('click', function (ev) { var a = ev.target.closest('a'); if (a) { ev.preventDefault(); triat = files[+a.dataset.i]; d.close(); } });
      d.addEventListener('click', function (ev) { if (ev.target === d) d.close(); });
      d.addEventListener('close', function () { d.remove(); resol(triat); });
      document.body.appendChild(d); d.showModal(); ll[0].focus();
    });
  }
  function posaLinies(ls) {
    // treu les línies buides del final i afegeix les copiades
    while (tbody.lastElementChild && !descrFila(tbody.lastElementChild)) tbody.lastElementChild.remove();
    var fixa = function (tr, camp, v) { var i = tr.querySelector('input[name$="[' + camp + ']"]'); if (i) i.value = v == null ? '' : v; };
    var primera = null;
    ls.forEach(function (l) {
      afegeixFila(); var tr = tbody.lastElementChild; if (!primera) primera = tr;
      fixa(tr, 'art', l.art); fixa(tr, 'des', l.des); fixa(tr, 'can', l.can == null ? '' : fix(num(l.can), 3)); fixa(tr, 'pre', fix(num(l.pre), 2));
      if (l.noart) { tr.classList.add('noexist'); tr.title = form.dataset.msgNoart || ''; }
      fixa(tr, 'uni', num(l.uni) ? fix(num(l.uni), 0) : ''); fixa(tr, 'en1', num(l.en1) ? fix(num(l.en1), 2) : '');   // 2.460: Caixa i Env.
      fixa(tr, 'iva', l.iva == null ? '' : +l.iva); fixa(tr, 'dto', num(l.dto) ? fix(num(l.dto), 2) : ''); fixa(tr, 'artp', l.artp); fixa(tr, 'alm', l.alm); fixa(tr, 'cfab', l.cfab); fixa(tr, 'mod', l.mod);
      recalcula(tr);
    });
    afegeixFila(); var ultima = tbody.lastElementChild;
    // 2.453: després de copiar, el cursor a la Quantitat de la primera línia copiada (per anar baixant amb Enter)
    var q = primera && primera.querySelector('input.can');
    if (q) { ultimaFila = primera; q.focus(); q.select(); } else { ultimaFila = ultima; enfocaArt(ultima); }
  }
  // 2.873 (l'usuari, captura del FACWIN «COPIAR del Client»): a dalt els albarans del client (Sèrie, Núm., Viatge, Data, Total, Referència),
  //      el més nou a baix i marcat; a baix les línies de l'albarà marcat. Fletxes per moure's, Intro o ✔ copia, Esc surt.
  // 2.873 (l'usuari: «al lado de copiar, uno de modificar albarán, la misma pantalla pero de todos»): tots = albarans de tots els clients, ✔ l'obre per modificar-lo
  function triaCopia(fs, c, tots) {
    // 2.875: la finestra és comuna (erp.js erpTriaDoc), la mateixa a les compres
    var es = document.documentElement.lang === 'es', T = function (ca, cs) { return es ? cs : ca; }, E = window.erpTriaDoc;
    return E({
      titol: tots ? (D ? T('MODIFICAR previsió', 'MODIFICAR previsión') : T('MODIFICAR albarà', 'MODIFICAR albarán')) + (c ? T(' del Client ', ' del Cliente ') + c : '') : T('COPIAR del Client ', 'COPIAR del Cliente ') + c,
      ok: tots ? T('Modificar', 'Modificar') : T('Copiar', 'Copiar'), files: fs,
      cols: [[T('SÈRIE', 'SERIE'), 's', 'c'], ['NÚM.', 'nu', 'c'], [T('VIATGE', 'VIAJE'), 'v', 'c'], [T('DATA', 'FECHA'), function (f) { return E.data(f.f); }, ''],
             ['CLIENT', function (f) { return tots ? (f.cl || '') + ' ' + (f.cn || '') : c; }, ''], ['TOTAL', function (f) { return E.n2(f.t); }, 'n'], [T('REFERÈNCIA', 'REFERENCIA'), 'rf', '']],
      linies: function (f) { return api('f=albara_linies&preus=com&k=' + encodeURIComponent(f.c) + '&cli=' + encodeURIComponent(tots ? (f.cl || '') : c) + D).then(function (r) { return r.linies || []; }); }
    });
  }  var bcopia = document.getElementById('bcopia');
  if (bcopia) bcopia.addEventListener('click', function () {
    var c = cli ? cli.value.trim() : '';
    if (!c) { pregunta(form.dataset.msgCopiaCli || '?', true).then(function () { if (cli) cli.focus(); }); return; }
    api('f=albarans_client&c=' + encodeURIComponent(c) + '&no=' + encodeURIComponent(form.dataset.k || '') + D).then(function (d) {
      var fs = d.files || [];
      if (!fs.length) { pregunta(form.dataset.msgCopiaCap || '—', true); return; }
      // 2.873: ja es veuen les línies abans de triar: ✔ / Intro copia directament (com el FACWIN)
      triaCopia(fs, c).then(function (a) {
        if (!a) return;
        api('f=albara_linies&k=' + encodeURIComponent(a.c) + '&cli=' + encodeURIComponent(c) + D).then(function (d2) { posaLinies(d2.linies || []); }).catch(function () {});
      });
    }).catch(function () {});
  });
  // 2.873: Modificar albarà: la mateixa finestra amb els albarans de tots els clients; ✔ / Intro l'obre
  var bmodif = document.getElementById('bmodif');
  if (bmodif) bmodif.addEventListener('click', function () {
    // 2.878 (l'usuari: «en copiar y modificar lo que se ve es solo del cliente o del proveedor»): amb client, només els seus; sense, tots (F2 també els busca tots)
    var c = cli ? cli.value.trim() : '';
    api(c ? 'f=albarans_client&c=' + encodeURIComponent(c) + '&no=' + encodeURIComponent(form.dataset.k || '') + D : 'f=albarans_tots' + D).then(function (d) {
      var fs = d.files || [];
      if (!fs.length) { pregunta(form.dataset.msgCopiaCap || '—', true); return; }
      if (c) fs.forEach(function (f) { f.cl = f.cl || c; });
      triaCopia(fs, c, true).then(function (a) { if (a) location = SELF + '?k=' + encodeURIComponent(a.c); });
    }).catch(function () {});
  });
  // 1.60: ALBARÀ › Comandes: les comandes de venda pendents del client; se'n porten les línies (amb els preus de la comanda)
  // i, en desar l'albarà, la comanda queda passada a aquest albarà (com a les compres)
  var bcom = document.getElementById('bcom');
  if (bcom && !D) bcom.addEventListener('click', function () {
    var c = cli ? cli.value.trim() : '';
    if (!c) { pregunta(form.dataset.msgCopiaCli || '?', true).then(function () { if (cli) cli.focus(); }); return; }
    api('f=comandesv_pend&c=' + encodeURIComponent(c)).then(function (d) {
      var hi = document.getElementById('comandes'), ja = (hi.value || '').split(',').filter(Boolean);
      var fs = (d.files || []).filter(function (f) { return ja.indexOf(f.c) < 0; });
      if (!fs.length) { pregunta(form.dataset.msgComCap || '—', true); return; }
      triaAlbara(fs, form.dataset.msgComTitol).then(function (a) {
        if (!a) return;
        pregunta((form.dataset.msgCom || '%s?').replace('%s', a.r)).then(function (si) {
          if (!si) return;
          api('f=albara_linies&d=com&preus=com&k=' + encodeURIComponent(a.c) + '&cli=' + encodeURIComponent(c)).then(function (d2) {
            posaLinies(d2.linies || []); ja.push(a.c); hi.value = ja.join(',');
          }).catch(function () {});
        });
      });
    }).catch(function () {});
  });
  // 1.60: COMANDA › Passar a albarà
  var bpassar = document.getElementById('bpassar'), fpassar = document.getElementById('fpassar');
  if (bpassar && fpassar) bpassar.addEventListener('click', function () { pregunta(fpassar.dataset.msg || '?').then(function (si) { if (si) fpassar.submit(); }); });

  // Fletxa avall: es calcula la línia i es passa al codi de la següent (si és l'última, se'n crea una de nova). Fletxa amunt: a l'anterior.
  tbody.addEventListener('keydown', function (ev) {
    if (ev.key !== 'ArrowDown' && ev.key !== 'ArrowUp') return;
    var tr = ev.target.closest('tr'); if (!tr || ev.target.tagName !== 'INPUT') return;
    ev.preventDefault();
    recalcula(tr);
    var dest = ev.key === 'ArrowDown' ? tr.nextElementSibling : tr.previousElementSibling;
    if (!dest && ev.key === 'ArrowDown') {
      if (!tr.querySelector('.art').value && !tr.querySelector('.des').value) return;   // última línia buida: no se'n fan més
      afegeixFila(); dest = tbody.lastElementChild;
    }
    enfocaArt(dest);
  });

  // Sortir (icona, X o Esc): sempre Desar o Sortir sense desar (erp.js). Esc + Desar → desa i albarà nou; Sortir → no es desa res.
  document.addEventListener('DOMContentLoaded', function () {   // erp.js es carrega després d'aquest fitxer
    window.erpSortidaDocument({ form: form, urlNou: SELF + '?nou=1', potDesar: !!(plantilla && plantilla.innerHTML.trim()),
      ocupat: function () { return !!(mutil && !mutil.hidden); },
      teContingut: function () { return form.dataset.nou !== '1' || !!(cli && cli.value.trim()) || Array.prototype.some.call(tbody.querySelectorAll('input.art, input.des'), function (i) { return i.value.trim() !== ''; }); } });
  });
  // Lupes: F3 articles del client (el que ha comprat aquest exercici), F2 tots els articles. L'article triat va a la línia buida.
  var filaAct = null; if (tbody) tbody.addEventListener('focusin', function (ev) { filaAct = ev.target.closest('tr'); });
  function filaDesti() { var tr = filaAct && tbody.contains(filaAct) && !filaAct.querySelector('.art').value.trim() ? filaAct : null;
    if (!tr) { tr = tbody.lastElementChild; if (!tr || tr.querySelector('.art').value.trim() || tr.querySelector('.des').value.trim()) { afegeixFila(); tr = tbody.lastElementChild; } } return tr; }
  function lupaCli() { if (!cli || !cli.value.trim()) { pregunta(form.dataset.msgCopiaCli || '?', true).then(function () { if (cli) cli.focus(); }); return; }
    window.erpCercaCamp(filaDesti().querySelector('.art'), { tipus: 'artclient', titol: form.dataset.msgArtc, extra: '&cli=' + encodeURIComponent(cli.value.trim()) }); }
  // 2.457 (l'usuari): sense botons ni F3; només F2 segons el camp actiu (erp.js)
  var bl; if ((bl = document.getElementById('bartc'))) bl.addEventListener('click', lupaCli);
  if ((bl = document.getElementById('barts'))) bl.addEventListener('click', function () { window.erpCercaCamp(filaDesti().querySelector('.art'), { tipus: 'articles', titol: form.dataset.msgArts, extra: '&venda=1' }); });   // albarà de venda: només articles de venda
  // 2.453 (l'usuari: «normalmente copiaremos documentos y, al ponernos en cantidad, con el intro bajaremos por la columna»):
  // Enter a Quantitat (o Devol., Preu, Dte) → es calcula la línia i es baixa a la MATEIXA columna de la línia següent.
  // Si la següent és la línia buida del final (o no n'hi ha), es va al seu codi per escriure un article nou. Esc surt, com sempre.
  tbody.addEventListener('keydown', function (ev) {
    var i = ev.target, m = /\b(uni|en1|can|dev|pre|dto)\b/.exec(i.className);   // 2.460: també Caixa i Env.
    if (ev.key !== 'Enter' || ev.ctrlKey || ev.altKey || i.readOnly || !m) return;
    var tr = i.closest('tr'); if (!tr) return;
    ev.preventDefault(); ev.stopPropagation();
    recalcula(tr);
    var dest = tr.nextElementSibling;
    if (!dest) { if (!descrFila(tr)) { enfocaArt(tr); return; } afegeixFila(); dest = tbody.lastElementChild; }   // línia buida: no se'n fan més
    ultimaFila = dest;
    var c = descrFila(dest) && dest.querySelector('input.' + m[1]);
    if (c && !c.readOnly) { c.focus(); c.select(); } else enfocaArt(dest);
  });
  // Enter al codi d'article buit (com FACWIN): avís «no hi ha codi» i el cursor no es mou
  if (tbody) tbody.addEventListener('keydown', function (ev) {
    var i = ev.target; if (ev.key !== 'Enter' || !i.classList.contains('art') || i.value.trim() !== '' || i.readOnly) return;
    ev.preventDefault(); ev.stopPropagation(); pregunta(form.dataset.msgNocodi || '?', true).then(function () { i.focus(); });
  });

  tbody.addEventListener('input', function (ev) {
    var tr = ev.target.closest('tr'); if (!tr) return;
    if (tr === tbody.lastElementChild && (ev.target.classList.contains('art') || ev.target.classList.contains('des')) && ev.target.value) afegeixFila();
    // Caixa × Env. = Quantitat (com FACWIN)
    if (ev.target.classList.contains('uni') || ev.target.classList.contains('en1')) {
      var u = num(tr.querySelector('.uni').value), e = num(tr.querySelector('.en1').value);
      if (u && e) tr.querySelector('.can').value = fix(u * e, 3);
    }
    recalcula(tr);
  });
  // Botó «Caixa i envàs: Sí/No» (com Compres): amaga les dues columnes; es recorda en aquest navegador (de primeres, segons Envàs a les vendes de l'empresa)
  var bcx = document.getElementById('bcxenv');
  function veuCx() { return !form.classList.contains('sensecx'); }
  if (bcx) {
    var posaCx = function (veu) { form.classList.toggle('sensecx', !veu); bcx.setAttribute('aria-pressed', veu ? 'true' : 'false');
      var tx = bcx.querySelector('.ftxt') || bcx.querySelector('.sino'); if (tx) tx.textContent = veu ? (form.dataset.msgSi || 'Envàs SÍ') : (form.dataset.msgNo || 'Envàs NO');
      bcx.classList.toggle('envsi', veu); bcx.classList.toggle('envno', !veu); };   // botó de la barra: verd SÍ / vermell NO
    var v = form.dataset.cxdef === '1'; try { var g = localStorage.getItem('erp_venda_cx'); if (g !== null) v = g === '1'; } catch (e) {}
    posaCx(v);
    bcx.addEventListener('click', function () { var n = !veuCx(); posaCx(n); try { localStorage.setItem('erp_venda_cx', n ? '1' : '0'); } catch (e) {} });
  }
  // Codi d'article: si existeix, posa descripció, preu i IVA i passa a la quantitat; si no, ho diu i esborra el codi
  tbody.addEventListener('change', function (ev) {
    if (!ev.target.classList.contains('art')) return;
    var inp = ev.target, tr = inp.closest('tr'), art = inp.value.trim(); if (!art) return;
    api('f=preu&art=' + encodeURIComponent(art) + '&cli=' + encodeURIComponent(cli ? cli.value : '')).then(function (d) {
      if (d.error) {
        pregunta(d.error, true).then(function () { inp.value = ''; tr.querySelector('.des').value = ''; recalcula(tr); inp.focus(); });
        return;
      }
      tr.classList.remove('noexist'); tr.title = '';
      tr.querySelector('.des').value = d.des; tr.querySelector('.pre').value = fix(d.pre, 2); tr.querySelector('.iva').value = d.iva;
      if (!tr.querySelector('.dto').value) tr.querySelector('.dto').value = fix(d.dto, 2);
      var en1 = tr.querySelector('.en1'); if (en1 && !en1.value && d.env) en1.value = fix(d.env, 2);   // envàs de l'article
      recalcula(tr);
      // com FACWIN: si l'article té envàs i es veuen les columnes, es va a Caixa; si no, a Quantitat
      var seg = (d.env && veuCx() && tr.querySelector('.uni')) ? tr.querySelector('.uni') : tr.querySelector('.can'); seg.focus(); seg.select();
    }).catch(function () {});
  });
})();
