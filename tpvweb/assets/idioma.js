// 5.34 (14/12/2026, l'usuari: la Caixa en castellà quan l'empresa té l'idioma Castellano): traductor de la pantalla.
// Només es carrega en castellà (inc/idioma.php › idioma_js()), amb window.IDI_ES = diccionari català → castellà.
// Tradueix els textos que surten a la pàgina (també els que es pinten després: finestres, avisos, toasts), els atributs
// title / placeholder / aria-label, els alert/confirm/prompt i les finestres que s'obren per imprimir.
// 1) El text sencer és al diccionari → la traducció. 2) Si no, s'hi canvien les frases del diccionari que hi surten
//    (missatges fets amb trossos: «Anul·lar l'encàrrec nº » + n + « ?»). Dins de [data-notr] (noms d'articles, línies del tiquet)
//    només el text sencer, perquè no es toquin els noms.
(function () {
  'use strict';
  var D = window.IDI_ES; if (!D || typeof D !== 'object') return;
  var E = Object.create(null);
  function norm(s) { return String(s).replace(/\s+/g, ' ').trim(); }
  Object.keys(D).forEach(function (k) {
    var n = norm(k), v = String(D[k]); if (!n || v === n) return;
    E[n] = v;
    var u = n.toUpperCase(); if (u !== n && !(u in E)) E[u] = v.toUpperCase();
  });
  var ks = Object.keys(E).filter(function (k) { return k.length >= 2; }).sort(function (a, b) { return b.length - a.length; });
  var RE = null;
  try {
    RE = new RegExp('(^|[^\\p{L}\\p{N}])(' + ks.map(function (k) { return k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&').replace(/ /g, '\\s+'); }).join('|') + ')(?![\\p{L}\\p{N}])', 'gu');
  } catch (e) { RE = null; }
  var LLETRA = /[A-Za-zÀ-ÿ]/;

  function T(s, nomesSencer) {
    if (typeof s !== 'string' || !s || !LLETRA.test(s)) return s;
    var n = norm(s), v = E[n];
    if (v !== undefined) return s.match(/^\s*/)[0] + v + s.match(/\s*$/)[0];
    if (nomesSencer || !RE) return s;
    var r = s.replace(RE, function (a, p, k) { var t = E[norm(k)]; return p + (t === undefined ? k : t); });
    // una pregunta d'una sola frase feta a trossos («Anul·lar l'encàrrec nº 12?»): en castellà comença amb «¿»
    if (r !== s && /\?\s*$/.test(r) && r.indexOf('¿') < 0 && r.indexOf('?') === r.lastIndexOf('?') && !/[.!:\n]\s/.test(r)) r = r.replace(/[A-Za-zÀ-ÿ]/, '¿$&');
    return r;
  }
  window.trCx = T;

  var SALTA = {SCRIPT: 1, STYLE: 1, TEXTAREA: 2, NOSCRIPT: 1, CODE: 1, PRE: 0};   // 5.39: 2 = no es toca el text (el que s'escriu) però sí el placeholder
  var ATR = ['title', 'placeholder', 'aria-label'];
  function salta(el) { return !el || SALTA[el.nodeName] > 0 || el.isContentEditable; }
  function saltaA(el) { return !el || SALTA[el.nodeName] === 1 || el.isContentEditable; }   // per als atributs (title, placeholder)
  function nomes(el) { return !!(el && el.closest && el.closest('[data-notr]')); }

  function fesText(t) {
    var p = t.parentNode; if (salta(p)) return;
    var v = t.data, r = T(v, nomes(p));
    if (r !== v) t.data = r;
  }
  function fesAtr(el, a) {
    var v = el.getAttribute(a); if (!v) return;
    var r = T(v, false); if (r !== v) el.setAttribute(a, r);
  }
  function fesEl(el) {
    if (el.nodeType === 3) { fesText(el); return; }
    if (el.nodeType !== 1 || saltaA(el)) return;
    for (var i = 0; i < ATR.length; i++) if (el.hasAttribute(ATR[i])) fesAtr(el, ATR[i]);
    if ((el.nodeName === 'INPUT') && /^(button|submit|reset)$/i.test(el.type) && el.value) { var r = T(el.value); if (r !== el.value) el.value = r; }
    var w = document.createTreeWalker(el, 5, null), n;   // 5 = elements + texts
    while ((n = w.nextNode())) {
      if (n.nodeType === 3) fesText(n);
      else if (saltaA(n)) { /* el TreeWalker hi entraria igualment: els textos de dins els salta fesText */ }
      else {
        for (var j = 0; j < ATR.length; j++) if (n.hasAttribute(ATR[j])) fesAtr(n, ATR[j]);
        if (n.nodeName === 'INPUT' && /^(button|submit|reset)$/i.test(n.type) && n.value) { var r2 = T(n.value); if (r2 !== n.value) n.value = r2; }
      }
    }
  }

  var obs = new MutationObserver(function (ms) {
    for (var i = 0; i < ms.length; i++) {
      var m = ms[i];
      if (m.type === 'childList') { for (var j = 0; j < m.addedNodes.length; j++) fesEl(m.addedNodes[j]); }
      else if (m.type === 'characterData') fesText(m.target);
      else if (m.type === 'attributes' && !saltaA(m.target)) fesAtr(m.target, m.attributeName);
    }
  });
  obs.observe(document.documentElement, {childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATR});
  fesEl(document.documentElement);
  document.addEventListener('DOMContentLoaded', function () { fesEl(document.body); document.title = T(document.title); });

  // alert / confirm / prompt del navegador
  ['alert', 'confirm'].forEach(function (f) { var o = window[f]; if (o) window[f] = function (m) { return o.call(window, T(String(m == null ? '' : m))); }; });
  var oP = window.prompt; if (oP) window.prompt = function (m, d) { return oP.call(window, T(String(m == null ? '' : m)), d); };

  // finestres per imprimir (window.open + document.write): els textos entre etiquetes, fora de <script>/<style>
  function trHtml(h) {
    if (typeof h !== 'string') return h;
    var dins = false;
    return h.replace(/(<[^>]*>)|([^<]+)/g, function (a, tag, txt) {
      if (tag) { if (/^<(script|style)\b/i.test(tag)) dins = true; else if (/^<\/(script|style)/i.test(tag)) dins = false; return tag; }
      return dins ? txt : T(txt);
    });
  }
  window.trCxHtml = trHtml;
  var oOpen = window.open;
  if (oOpen) window.open = function () {
    var w = oOpen.apply(window, arguments);
    try { if (w && w.document && w.document.write) { var dw = w.document.write; w.document.write = function () { var a = Array.prototype.map.call(arguments, trHtml); return dw.apply(this, a); }; } } catch (e) {}
    return w;
  };
})();
