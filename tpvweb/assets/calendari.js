// Caixa 5.126 (22/12/2026, l'usuari: «todas las partes que salga un calendario, la medida ha de ser esta», la del calendari de l'Oficina 2.898):
// el MATEIX calendari que l'Oficina (erpweb/assets/erp.js, «DATES»), copiat aquí perquè la Caixa no carrega erp.js.
// Diferències: sempre el Gran, també a les pantalles tàctils; tocar la data obre el calendari; sense teclat del mòbil ni el flotant.
(function () {
  var st = document.createElement('style');
  st.textContent = '.dtw{display:inline-flex;align-items:center;position:relative;vertical-align:middle;white-space:nowrap}.dtcal{border:0;background:none;cursor:pointer;padding:0 3px;margin:0;font-size:15px;line-height:1;color:#000}.dtcal:disabled{opacity:.35;cursor:default}input.dtamagat{position:absolute!important;left:0;bottom:0;width:1px!important;min-width:0!important;height:1px!important;opacity:0;pointer-events:none;border:0!important;padding:0!important;margin:0!important}.dtcalp{position:fixed;z-index:3000;background:#fff;color:#000;border:1px solid #b9a27f;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.28);padding:10px;font-size:17px;outline:none;user-select:none}.dtcalp button{font:inherit;color:#000;cursor:pointer}.dtcalp .dtcap{display:flex;align-items:center;gap:4px;margin-bottom:6px}.dtcalp .dtcap b{flex:1;text-align:center;font-size:1.1em;white-space:nowrap;padding:0 8px}.dtcalp .dtcap button{border:1px solid #d8c8ae;background:#faf5ec;border-radius:6px;min-width:2em;height:2em;font-weight:700}.dtcalp .dtcap button:hover{background:#f1e3c8}.dtcalp .dtmesos{display:flex;gap:16px}.dtcalp table.dtmes{border-collapse:separate;border-spacing:3px}.dtcalp th{font-size:.8em;font-weight:700;color:#000;text-align:center;padding:2px 0}.dtcalp th.fs{color:#8a1f1f}.dtcalp th.dtnom{font-size:.95em;padding-bottom:4px}.dtcalp td{padding:0}.dtcalp td button{width:2.35em;height:2.35em;border:1px solid transparent;border-radius:7px;background:#fff;font-variant-numeric:tabular-nums}.dtcalp td button:hover{background:#f6ead3;border-color:#d8c8ae}.dtcalp td button.fs{color:#8a1f1f}.dtcalp td button.alt{color:#9a9a9a}.dtcalp td button.avui{border-color:#8a5a1f;font-weight:700}.dtcalp td button.sel{background:#ffd98a;border-color:#c98a1c;font-weight:700}.dtcalp td button.foc{outline:2px solid #2a6fd6;outline-offset:1px}.dtcalp td button:disabled{opacity:.3;cursor:default}.dtcalp .dtpeu{display:flex;justify-content:space-between;gap:8px;margin-top:8px}.dtcalp .dtpeu button{border:1px solid #d8c8ae;background:#faf5ec;border-radius:6px;padding:.3em 1em;font-weight:700}.dtcalp .dtpeu button:hover{background:#f1e3c8}.dtcalp.e2{font-size:16px}.dtcalp.e3{left:50%;top:50%;transform:translate(-50%,-50%);font-size:clamp(16px,3.6vh,26px);padding:18px}.dtcalp.e3 td button{width:2.6em;height:2.2em}.dtcalfons{position:fixed;inset:0;z-index:2999;background:rgba(0,0,0,.4)}.dtcal{font-size:24px;padding:0 4px}.dtcalp{font-size:19px}.dtcalp.e2{font-size:18px}.dtcalp td button{width:2.5em;height:2.5em}.dtcalp{font-size:min(32px,3.3vh)}.dtcalp.e2{font-size:min(28px,3.3vh)}   .dtx{font:inherit;width:9ch}.dtcalp{z-index:100001!important}.dtcalfons{z-index:100000!important}';
  document.head.appendChild(st);
})();(function () {
  'use strict';
  var desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
  if (!desc || !desc.set) return;
  var es = document.documentElement.lang === 'es';
  function aTxt(iso) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || ''); return m ? m[3] + '/' + m[2] + '/' + m[1].slice(2) : ''; }
  function dos(n) { return (n < 10 ? '0' : '') + n; }
  // text escrit → aaaa-mm-dd ('' si és buit, null si no és una data bona)
  function aIso(t) {
    t = String(t || '').trim(); if (!t) return '';
    var p = t.split(/[\/\-\.\s,]+/).filter(Boolean);
    if (p.length === 1 && /^(\d{4}|\d{6}|\d{8})$/.test(p[0])) { var s = p[0]; p = [s.slice(0, 2), s.slice(2, 4)]; if (s.length > 4) p.push(s.slice(4)); }
    if (p.length < 1 || p.length > 3 || p.some(function (x) { return !/^\d+$/.test(x); })) return null;
    var avui = new Date(), d = +p[0], m = p.length > 1 ? +p[1] : avui.getMonth() + 1, a = p.length > 2 ? +p[2] : avui.getFullYear();
    if (p.length > 2 && p[2].length <= 2) a += 2000;
    if (p.length > 2 && p[2].length === 3) return null;
    var dt = new Date(a, m - 1, d);
    if (dt.getFullYear() !== a || dt.getMonth() !== m - 1 || dt.getDate() !== d) return null;
    return a + '-' + dos(m) + '-' + dos(d);
  }
  // 2.455 (l'usuari: «los calendarios podrían ser un poco más grandes… elegir en Empresa»): calendari propi.
  //   Empresa › Configuració › Calendari (em_calen → body data-cal): 0 = el del navegador (petit), 1 = Gran, 2 = Gran amb dos mesos,
  //   3 = Molt gran (al mig de la pantalla, per a pantalla tàctil). Teclat: fletxes = dia, Re Pàg / Av Pàg = mes, Inici = avui, Intro = triar, Esc = tancar.
  var MESOS = es ? ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre']
                 : ['Gener', 'Febrer', 'Març', 'Abril', 'Maig', 'Juny', 'Juliol', 'Agost', 'Setembre', 'Octubre', 'Novembre', 'Desembre'];
  var DIES = es ? ['L', 'M', 'X', 'J', 'V', 'S', 'D'] : ['Dl', 'Dt', 'Dc', 'Dj', 'Dv', 'Ds', 'Dg'];
  function isoDe(dt) { return dt.getFullYear() + '-' + dos(dt.getMonth() + 1) + '-' + dos(dt.getDate()); }
  function deIso(s) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || ''); return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null; }
  function calendari(estil, ancora, valor, min, max, tria, tanca) {
    var vell = document.getElementById('dtcalp'); if (vell) vell.__tanca();
    var avui = new Date(); avui.setHours(0, 0, 0, 0);
    var sel = deIso(valor), focus = new Date((sel || avui).getTime()), mesos = estil === 2 ? 2 : 1;
    var fons = null, p = document.createElement('div'); p.id = 'dtcalp'; p.className = 'dtcalp e' + estil; p.tabIndex = -1;
    p.setAttribute('role', 'dialog'); p.setAttribute('aria-label', es ? 'Calendario' : 'Calendari');
    if (estil === 3) { fons = document.createElement('div'); fons.className = 'dtcalfons'; document.body.appendChild(fons); fons.addEventListener('mousedown', function (e) { e.preventDefault(); fi(); }); }
    function fora(dt) { var s = isoDe(dt); return (min && s < min) || (max && s > max); }
    function pinta() {
      var h = '<div class="dtcap"><button type="button" data-m="-12" title="' + (es ? 'Año anterior' : 'Any anterior') + '">«</button><button type="button" data-m="-1" title="' + (es ? 'Mes anterior' : 'Mes anterior') + '">‹</button>'
            + '<b>' + (mesos === 2 ? focus.getFullYear() + (focus.getMonth() === 11 ? ' – ' + (focus.getFullYear() + 1) : '') : MESOS[focus.getMonth()] + ' ' + focus.getFullYear()) + '</b>'
            + '<button type="button" data-m="1" title="' + (es ? 'Mes siguiente' : 'Mes següent') + '">›</button><button type="button" data-m="12" title="' + (es ? 'Año siguiente' : 'Any següent') + '">»</button></div><div class="dtmesos">';
      for (var k = 0; k < mesos; k++) {
        var pr = new Date(focus.getFullYear(), focus.getMonth() + k, 1), mes = pr.getMonth();
        h += '<table class="dtmes"><thead>' + (mesos === 2 ? '<tr><th colspan="7" class="dtnom">' + MESOS[mes] + '</th></tr>' : '') + '<tr>' + DIES.map(function (d, i) { return '<th' + (i > 4 ? ' class="fs"' : '') + '>' + d + '</th>'; }).join('') + '</tr></thead><tbody>';
        var d = new Date(pr.getTime()); d.setDate(1 - ((pr.getDay() + 6) % 7));
        for (var s = 0; s < 6; s++) {
          h += '<tr>';
          for (var j = 0; j < 7; j++) {
            var iso = isoDe(d), c = [];
            if (d.getMonth() !== mes) c.push('alt'); if (j > 4) c.push('fs');
            if (d.getTime() === avui.getTime()) c.push('avui'); if (sel && d.getTime() === sel.getTime()) c.push('sel');
            if (d.getTime() === focus.getTime() && d.getMonth() === mes) c.push('foc');
            h += '<td><button type="button" class="' + c.join(' ') + '" data-d="' + iso + '"' + (fora(d) ? ' disabled' : '') + '>' + d.getDate() + '</button></td>';
            d.setDate(d.getDate() + 1);
          }
          h += '</tr>';
        }
        h += '</tbody></table>';
      }
      h += '</div><div class="dtpeu"><button type="button" data-avui="1">' + (es ? 'Hoy' : 'Avui') + '</button><button type="button" data-tanca="1">' + (es ? 'Cerrar' : 'Tancar') + '</button></div>';
      p.innerHTML = h;
    }
    function col() {
      if (estil === 3) return;
      var r = ancora.getBoundingClientRect(), pw = p.offsetWidth, ph = p.offsetHeight;
      var x = Math.max(4, Math.min(r.left, innerWidth - pw - 4)), y = r.bottom + 3;
      if (y + ph > innerHeight - 4 && r.top - ph - 3 > 4) y = r.top - ph - 3;
      p.style.left = x + 'px'; p.style.top = Math.max(4, y) + 'px';
    }
    function fi(iso) {
      document.removeEventListener('mousedown', foraClic, true); window.removeEventListener('resize', fi0);
      p.remove(); if (fons) fons.remove();
      if (iso) tria(iso); else tanca();
    }
    function fi0() { fi(); }
    p.__tanca = function () { document.removeEventListener('mousedown', foraClic, true); window.removeEventListener('resize', fi0); p.remove(); if (fons) fons.remove(); };
    function foraClic(e) { if (!p.contains(e.target) && !ancora.contains(e.target)) fi(); }
    function mouMes(n) { var dia = focus.getDate(); focus = new Date(focus.getFullYear(), focus.getMonth() + n, 1); focus.setDate(Math.min(dia, new Date(focus.getFullYear(), focus.getMonth() + 1, 0).getDate())); pinta(); }
    p.addEventListener('mousedown', function (e) { if (e.target.closest('button')) e.preventDefault(); });   // el focus no marxa del calendari
    p.addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b || b.disabled) return;
      if (b.dataset.m) mouMes(+b.dataset.m);
      else if (b.dataset.d) fi(b.dataset.d);
      else if (b.dataset.avui) fi(isoDe(avui));
      else if (b.dataset.tanca) fi();
      p.focus();
    });
    p.addEventListener('keydown', function (e) {
      var k = e.key, n = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[k];
      e.stopPropagation();
      if (n) { e.preventDefault(); focus.setDate(focus.getDate() + n); pinta(); }
      else if (k === 'PageUp' || k === 'PageDown') { e.preventDefault(); mouMes((k === 'PageUp' ? -1 : 1) * (e.shiftKey ? 12 : 1)); }
      else if (k === 'Home') { e.preventDefault(); focus = new Date(avui.getTime()); pinta(); }
      else if (k === 'Enter') { e.preventDefault(); if (!fora(focus)) fi(isoDe(focus)); }
      else if (k === 'Escape' || k === 'Tab') { e.preventDefault(); fi(); }
    });
    pinta(); document.body.appendChild(p); col(); p.focus();
    setTimeout(function () { document.addEventListener('mousedown', foraClic, true); window.addEventListener('resize', fi0); }, 0);
  }
  function avisa(txt, fet) { alert(txt); fet(); }   // Caixa: alert = el quadre d'avis.js (mai el del navegador)
  function millora(el) {
    if (el.__dtx || el.type !== 'date') return; el.__dtx = 1;
    var tx = document.createElement('input');
    tx.type = 'text'; tx.className = 'dtx ' + el.className; tx.autocomplete = 'off'; tx.spellcheck = false;
    tx.setAttribute('inputmode', 'none'); tx.setAttribute('data-no-tecflot', '1'); tx.placeholder = 'dd/mm/aa'; tx.maxLength = 10;
    tx.title = el.title || (es ? 'Escribe la fecha dd/mm/aa o abre el calendario' : 'Escriu la data dd/mm/aa o obre el calendari');
    tx.value = aTxt(el.value); tx.readOnly = el.readOnly; tx.disabled = el.disabled;
    if (el.required) { tx.required = true; el.required = false; }
    if (el.getAttribute('aria-label')) tx.setAttribute('aria-label', el.getAttribute('aria-label'));
    var w = document.createElement('span'); w.className = 'dtw';
    var b = document.createElement('button'); b.type = 'button'; b.className = 'dtcal'; b.tabIndex = -1; b.textContent = '📅';
    b.title = es ? 'Calendario' : 'Calendari'; b.disabled = el.readOnly || el.disabled;
    el.parentNode.insertBefore(w, el); w.appendChild(tx); w.appendChild(b); w.appendChild(el);
    el.tabIndex = -1; el.classList.add('dtamagat'); el.setAttribute('aria-hidden', 'true');
    // el valor que posen els programes (el.value = ...) també es veu al text
    Object.defineProperty(el, 'value', { configurable: true, get: function () { return desc.get.call(el); }, set: function (v) { desc.set.call(el, v); tx.value = aTxt(desc.get.call(el)); } });
    el.focus = function () { tx.focus(); tx.select(); };
    var posa = function (iso) {
      if (iso === desc.get.call(el)) { tx.value = aTxt(iso); return; }
      desc.set.call(el, iso); tx.value = aTxt(iso);
      el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true }));
    };
    var avisant = false;
    var confirma = function () {
      if (avisant) return false;
      var iso = aIso(tx.value);
      if (iso === null) { avisant = true; var vell = desc.get.call(el); tx.value = aTxt(vell);   // torna la data d'abans (el canvi en perdre el focus ja no torna a avisar)
        avisa(es ? 'Fecha incorrecta. Escríbela así: dd/mm/aa' : 'Data incorrecta. Escriu-la així: dd/mm/aa', function () { avisant = false; tx.focus(); tx.select(); }); return false; }
      posa(iso); return true;
    };
    tx.addEventListener('change', confirma);
    // Enter: es valida abans que la pantalla passi al camp següent (Enter = camp següent, erp.js)
    tx.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter') { if (!confirma()) { ev.preventDefault(); ev.stopImmediatePropagation(); } }
      else if (ev.key === 'F4' || (ev.altKey && ev.key === 'ArrowDown')) { ev.preventDefault(); obre(); }
    });
    tx.addEventListener('focus', function () { tx.select(); });
    el.addEventListener('change', function () { tx.value = aTxt(desc.get.call(el)); });   // triada al calendari
    var obre = function () {
      if (tx.readOnly || tx.disabled) return;
      var cal = 1;   // Caixa: sempre el Gran, la mateixa mida que a l'Oficina
      if (cal >= 1 && cal <= 3) { calendari(cal, w, desc.get.call(el), el.min, el.max, function (iso) { posa(iso); tx.focus(); tx.select(); }, function () { tx.focus(); }); return; }
      try { el.showPicker(); } catch (e) { desc.get.call(el); }
    };
    b.addEventListener('click', obre); tx.addEventListener('click', obre);   // Caixa (tàctil): tocar la data obre el calendari
    if (el.autofocus || document.activeElement === el) { tx.autofocus = true; setTimeout(function () { tx.focus(); tx.select(); }, 0); }
    // readonly/disabled canviats després pels programes
    new MutationObserver(function () { tx.readOnly = el.readOnly; tx.disabled = el.disabled; b.disabled = el.readOnly || el.disabled; }).observe(el, { attributes: true, attributeFilter: ['readonly', 'disabled'] });
  }
  function tots(arrel) { if (arrel.querySelectorAll) arrel.querySelectorAll('input[type="date"]').forEach(millora); if (arrel.matches && arrel.matches('input[type="date"]')) millora(arrel); }
  function inicia() {
    if (!document.body || document.body.classList.contains('entrar')) return;
    tots(document);
    new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1 && !(n.classList && n.classList.contains('dtw'))) tots(n); }); }); })
      .observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', inicia); else inicia();
})();
