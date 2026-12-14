// 4.31 (08/12/2026, l'usuari: «la tecla escape en todas las pantallas tira una pantalla hacia atrás. Si hay algo para grabar, pregunta sí o no y sale.
// Todas las pantallas con el escape funcionan igual»): l'Esc de totes les pantalles de la Caixa (el de l'Oficina i l'Obrador és a erpweb/assets/erp.js).
// 1) amb una finestra oberta, el seu botó de tornar; 2) si hi ha dades escrites, pregunta (un altre Esc = sortir sense desar);
// 3) el botó Sortir o Tornar de la pantalla. Només prem botons que ja hi són: mai cobra, ni tanca la caixa.
(function () {
  'use strict';
  var CAPES = '.modal.on, .tz-r.on, .tz-q.on, .ant-cli, .clau, .anyd, #mImpCfg';
  // dins d'una finestra, primer el pas de dins i després la finestra
  var DINS = ['formNoC', 'encKbX', 'plCx', 'pfNo', 'gnNo', 'encV3no', 'movAtras', 'creAtras', 'payNo', 'formNo', 'dlgNo', 'packNo', 'encPagNo', 'ecfNo', 'cuaTanca', 'visTanca', 'presCerrar', 'msgTanc', 'msgDesp', 'tNo', 'mSal', 'encAtras'];
  // formularis de la venda que es graven: botó d'acceptar → què es pregunta. El cobrament no hi és: Esc només el cancel·la
  var GRAVA = { mEnc: ['encOk'], mMov: ['movOk'] };
  var foto = null, fotoDe = '', vell = {};
  function $(id) { return document.getElementById(id); }
  function text(e) { return (e.textContent || e.value || '').replace(/\s+/g, ' ').trim(); }
  function esVeu(e) { return !!e && !e.hidden && e.getClientRects().length > 0 && getComputedStyle(e).visibility !== 'hidden'; }
  function lliure(e) { return esVeu(e) && !e.disabled; }
  function capa() {
    var l = Array.prototype.filter.call(document.querySelectorAll(CAPES), esVeu); if (!l.length) return null;
    var z = function (e) { return parseInt(getComputedStyle(e).zIndex, 10) || 0; };
    return l.reduce(function (a, b) { return z(b) >= z(a) ? b : a; });
  }
  function camps(arrel) { return Array.prototype.map.call(arrel.querySelectorAll('input, select, textarea'), function (e) { return /^(search|button|submit)$/.test(e.type) || e.name === 'csrf' ? '' : e.type === 'checkbox' || e.type === 'radio' ? String(e.checked) : e.value; }).join('\n'); }
  function botoGrava(c) { return c && (GRAVA[c.id] || []).map($).filter(lliure)[0]; }
  function posts() { return Array.prototype.filter.call(document.querySelectorAll('form'), function (f) { return f.method === 'post' && !f.closest(CAPES) && !f.hasAttribute('data-no-pregunta'); }); }
  // com eren les dades abans de tocar res (la pantalla i cada finestra que s'obre)
  function mira() {
    if (!foto) foto = posts().map(function (f) { return [f, camps(f)]; });
    var c = capa(), b = botoGrava(c), k = b ? c.id + b.id : '';
    if (k !== fotoDe) { fotoDe = k; vell = k ? { c: c, v: camps(c) } : {}; }
  }
  window.addEventListener('pointerdown', mira, true); window.addEventListener('keydown', mira, true);
  /** 'desar', 'sortir' o null (continuar aquí). Amb nomesSortir no hi ha el botó de gravar. */
  function pregunta(nomesSortir) {
    return new Promise(function (res) {
      var d = document.createElement('dialog'), fet = false;
      d.style.cssText = 'border:3px solid #8a5a1f;border-radius:10px;padding:24px 30px;background:#fff;color:#000;text-align:center;max-width:min(560px,92vw);font:20px system-ui,sans-serif';
      var bt = 'color:#000;border:2px solid #999;border-radius:8px;padding:14px 20px;margin:6px;font:700 19px system-ui,sans-serif;cursor:pointer;background:';
      d.innerHTML = '<p style="margin:0 0 16px;font-weight:700">' + (nomesSortir ? 'Hay datos sin grabar. ¿Salir sin grabarlos?' : '¿Quieres grabar los cambios antes de salir?') + '</p>'
        + (nomesSortir ? '' : '<button type="button" data-r="desar" style="' + bt + '#cdeecb">Sí, grabar y salir</button>')
        + '<button type="button" data-r="sortir" style="' + bt + '#f3e3cf">' + (nomesSortir ? 'Sí, salir' : 'No, salir sin grabar') + '</button>'
        + '<br><button type="button" data-r="" style="color:#000;background:none;border:0;box-shadow:none;text-decoration:underline;font-size:17px;margin-top:12px;cursor:pointer">Continuar aquí</button>';
      function fi(v) { if (fet) return; fet = true; d.close(); d.remove(); res(v); }
      d.addEventListener('click', function (ev) { var b = ev.target.closest('button'); if (b) fi(b.dataset.r || null); });
      d.addEventListener('cancel', function (ev) { ev.preventDefault(); fi('sortir'); });
      d.addEventListener('keydown', function (ev) { ev.stopPropagation(); if (ev.key === 'Escape') { ev.preventDefault(); if (!ev.repeat) fi('sortir'); } });
      document.body.appendChild(d); d.showModal(); d.querySelector('button').focus();
    });
  }
  function tornaCapa(c) {
    if (c.id === 'quad') { var q = $('qOk'); if (q) q.click(); return; }   // ERROR QUADRAMENT: revisar les monedes (l'altre botó tancaria la caixa)
    if (c.id === 'mDlg' && /^¿?(Sortir sense desar|Salir sin guardar)/.test(text($('dlgTxt')))) { $('dlgOk').click(); return; }   // la pregunta ja és «sortir sense desar?»: un altre Esc surt (5.34: també en castellà)
    if (c.classList.contains('anyd')) { location.hash = ''; return; }
    var bs = DINS.map($).filter(function (e) { return e && c.contains(e) && lliure(e); });
    var b = bs[0] || Array.prototype.filter.call(c.querySelectorAll('[data-close]'), lliure)[0]
      || Array.prototype.filter.call(c.querySelectorAll('button, a'), function (e) { return lliure(e) && /^\W*(sortir|salir|cancel|tancar|cerrar|tornar|volver|atr[aà]s|no$|$)/i.test(text(e)); })[0];
    if (!b && c.id === 'mDlg') b = $('dlgOk');   // avís amb un sol botó
    if (b) b.click(); else if (c.classList.contains('clau')) c.style.display = 'none';
  }
  function boto() {
    var b = ['bSor', 'bCan'].map($).filter(lliure)[0]; if (b) return b;
    var l = Array.prototype.filter.call(document.querySelectorAll('a[href], button[type=button]'), function (e) { return lliure(e) && !e.closest(CAPES); });
    var t = function (re) { return l.filter(function (e) { return re.test(text(e)); })[0]; };
    return t(/^← (?!Anterior)/) || document.querySelector('a.salir, a.sal') || t(/^\W*(SORTIR|SALIR|Volver)\b/i);   // 5.34: SALIR = la Caixa en castellà
  }
  function surt() { var b = boto(); if (b) b.click(); }
  window.f360Esc = function () {
    if (document.querySelector('dialog[open]')) return;
    mira();
    var av = $('avCob'); if (esVeu(av)) { av.click(); return; }
    var c = capa();
    if (c) {
      var g = botoGrava(c);
      if (g && vell.c === c && camps(c) !== vell.v) pregunta().then(function (r) { if (r === 'desar') g.click(); else if (r === 'sortir') { fotoDe = ''; tornaCapa(c); } });
      else tornaCapa(c);
      return;
    }
    if ($('btnSor')) { $('btnSor').click(); return; }                       // la venda: com el botó Sortir (amb un tiquet a mig fer, avisa)
    if (window.escDades) {                                                  // pantalles que guarden amb el seu propi botó (regul.php)
      if (!window.escDades.hi()) { surt(); return; }
      pregunta().then(function (r) { if (r === 'desar') window.escDades.desa(); else if (r === 'sortir') surt(); }); return;
    }
    var ch = (foto || []).filter(function (p) { return p[0].isConnected && camps(p[0]) !== p[1]; }).map(function (p) { return p[0]; });
    if (!ch.length) { surt(); return; }
    var bs = ch.length === 1 && !$('bCan') ? Array.prototype.filter.call(ch[0].elements, function (e) { return e.type === 'submit' && !e.disabled; }) : [];
    var fitxa = /\/(articulos|clientes|botiga|pantalla|tabla|trabajadores|terminals)\.php$/.test(location.pathname);
    if (fitxa && bs.length === 1 && /^\W*(guardar|grabar|desar|gravar|aceptar|acceptar)\b/i.test(text(bs[0]))) {
      pregunta().then(function (r) {
        if (r === 'sortir') surt();
        else if (r === 'desar') { try { var bt = boto(); sessionStorage.setItem('caixa_esc', JSON.stringify([Date.now(), bt && bt.href || ''])); } catch (e) {} bs[0].click(); }
      });
    } else pregunta(true).then(function (r) { if (r === 'sortir') surt(); });
  };
  // després de «Sí, grabar y salir»: només se surt si el servidor ha desat (torna amb una redirecció i sense cap error)
  window.addEventListener('load', function () {
    var t = null; try { t = JSON.parse(sessionStorage.getItem('caixa_esc') || 'null'); sessionStorage.removeItem('caixa_esc'); } catch (e) {}
    if (!t || Date.now() - t[0] > 30000) return;
    var n = (performance.getEntriesByType('navigation') || [])[0];
    var err = Array.prototype.some.call(document.querySelectorAll('.err, p.bad, p.ko, div.bad, div.ko'), function (e) { return esVeu(e) && text(e) !== ''; });
    if (!n || !(n.redirectCount > 0) || err) return;
    var b = boto(), jaHiEs = t[1] && new URL(t[1]).pathname === location.pathname && !(b && /^←/.test(text(b)));   // el servidor ja ha tornat a la llista
    if (!jaHiEs) { if (t[1]) location = t[1]; else surt(); }
  });
  window.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape' || ev.repeat || document.querySelector('dialog[open]')) return;
    var t = ev.target, sel = false; try { sel = !!(t.matches && t.matches('select:open')); } catch (e) {}
    if (sel || !capa()) return;                                             // sense finestra: més avall, si ningú més no l'ha fet servir
    ev.preventDefault(); ev.stopImmediatePropagation(); window.f360Esc();   // una finestra cada vegada (algunes ja tenien el seu Esc)
  }, true);
  window.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape' || ev.repeat || ev.defaultPrevented) return;
    var t = ev.target; try { if (t.matches && t.matches('select:open')) return; } catch (e) {}
    if (t && t.type === 'search' && t.value) return;                        // buscador escrit: el primer Esc el buida
    ev.preventDefault(); window.f360Esc();
  });
})();
