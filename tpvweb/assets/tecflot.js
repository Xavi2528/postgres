// 3.72 (30/11/2026, l'usuari: «en las pantallas táctiles como TPV y obrador, cuando activas el buscar con letras has de abrir el teclado»).
// TECLAT FLOTANT de lletres: en tocar amb el DIT un buscador de lletres (input type=search o amb data-tecflot), surt a baix de la pantalla.
// Si el sistema ja ha obert el seu teclat (tauletes Android: la pantalla visible s'encongeix), no surt el nostre.
// Es tanca amb ✖, amb ENTER o en tocar fora. Lletra negra, tecles clares (norma de l'usuari). També el fa servir l'Oficina (../tpvweb/assets/tecflot.js).
(function () {
  if (window.__tecflot) return; window.__tecflot = 1;
  // 3.75 (l'usuari: «en la entrada, en presencia, en funciones trabajadores, clientes» no sortia): moltes pantalles tàctils de caixa diuen que
  // el toc és un ratolí. Amb ?s=1 (la caixa i l'Obrador) surt SEMPRE en tocar el buscador; sense, només amb el dit (Oficina amb ratolí).
  var sempre = /[?&]s=1\b/.test((document.currentScript && document.currentScript.src) || '');
  var files = [
    ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0', ['⌫', 'bs', 1.6]],
    ['Q', 'W', 'E', 'R', 'T', 'Y', 'U', 'I', 'O', 'P', ['·', '·', 1]],
    ['A', 'S', 'D', 'F', 'G', 'H', 'J', 'K', 'L', 'Ñ', 'Ç'],
    ['Z', 'X', 'C', 'V', 'B', 'N', 'M', ',', '.', '-', ['À', 'À', 1]],
    [['É', 'É', 1], ['Í', 'Í', 1], ['Ó', 'Ó', 1], ['Ú', 'Ú', 1], [' ', 'esp', 4], ['ENTER ⏎', 'ent', 2.2], ['✖', 'tanca', 1.2]]
  ];
  var camp = null, T = null;
  function css() {
    var s = document.createElement('style');
    s.textContent = '#tecFlot{position:fixed;left:0;right:0;bottom:0;z-index:99999;background:#d9d4c7;border-top:3px solid #8a5a2b;padding:6px;box-shadow:0 -6px 18px rgba(0,0,0,.3);touch-action:manipulation;user-select:none}'
      + '#tecFlot[hidden]{display:none}#tecFlot .tf{display:flex;gap:5px;margin:4px auto;max-width:1100px}'
      + '#tecFlot button{flex:1;min-height:54px;font:700 22px system-ui,sans-serif;color:#000;background:linear-gradient(#fff,#ece6d7);border:1px solid #9c9583;border-radius:9px;padding:0;cursor:pointer}'
      + '#tecFlot button:active{background:#c8e9cb}#tecFlot button[data-c=ent]{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}#tecFlot button[data-c=tanca]{background:#ffd6d1;border-color:#b3261e}';
    document.head.appendChild(s);
  }
  function fes() {
    if (T) return T; css();
    T = document.createElement('div'); T.id = 'tecFlot'; T.hidden = true; T.setAttribute('role', 'group'); T.setAttribute('aria-label', 'Teclado');
    files.forEach(function (f) { var r = document.createElement('div'); r.className = 'tf';
      f.forEach(function (k) { var a = Array.isArray(k) ? k : [k, k, 1], b = document.createElement('button');
        b.type = 'button'; b.textContent = a[0]; b.dataset.c = a[1]; b.style.flex = a[2];
        b.addEventListener('pointerdown', function (ev) { ev.preventDefault(); pulsa(a[1], a[0]); });   // sense treure el focus de la casella
        b.addEventListener('click', function (ev) { ev.preventDefault(); });
        r.appendChild(b); });
      T.appendChild(r); });
    document.body.appendChild(T);
    return T;
  }
  function escriu(t) {
    if (!camp) return;
    var i = camp.selectionStart != null ? camp.selectionStart : camp.value.length, j = camp.selectionEnd != null ? camp.selectionEnd : camp.value.length;
    try { camp.setRangeText(t, i, j, 'end'); } catch (e) { camp.value += t; }
    camp.dispatchEvent(new Event('input', { bubbles: true }));
  }
  function pulsa(c, txt) {
    if (!camp) return;
    if (c === 'tanca') { amaga(); return; }
    if (c === 'bs') {
      var i = camp.selectionStart != null ? camp.selectionStart : camp.value.length, j = camp.selectionEnd != null ? camp.selectionEnd : camp.value.length;
      try { camp.setRangeText('', i === j ? Math.max(0, i - 1) : i, j, 'end'); } catch (e) { camp.value = camp.value.slice(0, -1); }
      camp.dispatchEvent(new Event('input', { bubbles: true }));
    } else if (c === 'ent') {
      var cc = camp; amaga();
      if (cc.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true })) && cc.form && cc.form.hasAttribute('data-enter-envia')) { cc.form.requestSubmit ? cc.form.requestSubmit() : cc.form.submit(); }
      return;
    } else escriu(c === 'esp' ? ' ' : txt);
    try { camp.focus({ preventScroll: true }); } catch (e) {}
  }
  function amaga() { if (T) T.hidden = true; document.body.style.paddingBottom = ''; camp = null; }
  function mostra(el) {
    camp = el; fes().hidden = false;
    document.body.style.paddingBottom = T.offsetHeight + 'px';
    try { el.scrollIntoView({ block: 'nearest' }); } catch (e) {}
  }
  function esBuscador(el) {
    if (!el || !/^(INPUT|TEXTAREA)$/.test(el.tagName) || el.readOnly || el.disabled) return false;   // 4.30: també els textos llargs que porten data-tecflot (incidències)
    if (el.hasAttribute('data-tecflot')) return true;
    return el.type === 'search';
  }
  document.addEventListener('focusin', function (e) {
    var el = e.target;
    if (!esBuscador(el) && T && !T.hidden && !T.contains(el)) amaga();
  });
  // en TOCAR el buscador (encara que ja tingués el cursor): surt el teclat
  document.addEventListener('pointerdown', function (e) {
    var el = e.target.closest ? e.target.closest('input, textarea') : null;
    if (!esBuscador(el)) return;
    if (!sempre && e.pointerType !== 'touch' && e.pointerType !== 'pen') return;
    if (T && !T.hidden && camp === el) return;
    // si el sistema obre el seu teclat (la pantalla visible s'encongeix), no cal el nostre
    var h0 = window.visualViewport ? window.visualViewport.height : window.innerHeight;
    setTimeout(function () {
      var h1 = window.visualViewport ? window.visualViewport.height : window.innerHeight;
      if (h1 < h0 * 0.8) return;
      try { el.focus({ preventScroll: true }); } catch (x) {}
      mostra(el);
    }, 350);
  }, true);
  // tocar fora del teclat i de la casella: es tanca
  document.addEventListener('pointerdown', function (e) { if (!T || T.hidden) return; if (T.contains(e.target) || e.target === camp) return; amaga(); });
  // una finestra que es tanca o canvia: si la casella ja no es veu, fora el teclat
  setInterval(function () { if (T && !T.hidden && (!camp || !camp.isConnected || camp.offsetParent === null)) amaga(); }, 700);
})();
