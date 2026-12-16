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
  // Caixa 5.49 (14/12/2026, l'usuari: «en la Caixa, en todos los campos de escribir ha de salir el teclado, son pantallas táctiles, revísalo todo»):
  // a la Caixa (?s=1) surt a TOTES les caselles d'escriure (no només als buscadors); a les de xifres, un teclat de números.
  // No surt: caselles amb teclat propi a la pantalla (inputmode="none", o un [data-teclado] a la vista), només lectura, dates/hores, data-no-tecflot.
  var nums = [['7', '8', '9'], ['4', '5', '6'], ['1', '2', '3'], [['0', '0', 1], [',', ',', 1], ['.', '.', 1]], [['⌫', 'bs', 1], ['ENTER ⏎', 'ent', 1.4], ['✖', 'tanca', 1]]];
  var camp = null, T = null, N = null;
  function css() {
    var s = document.createElement('style');
    s.textContent = '#tecFlot{position:fixed;left:0;right:0;bottom:0;z-index:99999;background:#d9d4c7;border-top:3px solid #8a5a2b;padding:6px;box-shadow:0 -6px 18px rgba(0,0,0,.3);touch-action:manipulation;user-select:none}'
      + '#tecFlot[hidden]{display:none}#tecFlot .tf{display:flex;gap:5px;margin:4px auto;max-width:1100px}'
      + '#tecFlot button{flex:1;min-height:54px;font:700 22px system-ui,sans-serif;color:#000;background:linear-gradient(#fff,#ece6d7);border:1px solid #9c9583;border-radius:9px;padding:0;cursor:pointer}'
      + '#tecFlot button:active{background:#c8e9cb}#tecFlot button[data-c=ent]{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}#tecFlot button[data-c=tanca]{background:#ffd6d1;border-color:#b3261e}';
    // 5.57.3 (l'usuari: «has de abrirlo más para arriba y abajo poner el teclado entero»): amb el teclat de lletres, la finestra puja i queda sencera a sobre
    s.textContent += 'body.tecObert .modal.on{bottom:var(--tecH);align-items:start}body.tecObert .modal.on>.box{max-height:calc(100vh - var(--tecH) - 8px)!important;margin-top:4px}';
    document.head.appendChild(s);
  }
  function fes(num) {
    if (num) {   // 5.49: teclat de números, petit, a baix a la dreta
      if (N) return N; if (!T) css();
      N = document.createElement('div'); N.id = 'tecFlot'; N.className = 'tfnum'; N.hidden = true; N.setAttribute('role', 'group'); N.setAttribute('aria-label', 'Teclado numérico');
      var s = document.createElement('style'); s.textContent = '#tecFlot.tfnum{left:auto;right:8px;bottom:8px;width:330px;border:3px solid #8a5a2b;border-radius:12px}#tecFlot.tfnum .tf{max-width:none}#tecFlot.tfnum button{min-height:62px;font-size:28px}';
      document.head.appendChild(s);
      omple(N, nums); document.body.appendChild(N); return N;
    }
    if (T) return T; css();
    T = document.createElement('div'); T.id = 'tecFlot'; T.hidden = true; T.setAttribute('role', 'group'); T.setAttribute('aria-label', 'Teclado');
    omple(T, files); document.body.appendChild(T);
    return T;
  }
  function omple(T, files) {
    files.forEach(function (f) { var r = document.createElement('div'); r.className = 'tf';
      f.forEach(function (k) { var a = Array.isArray(k) ? k : [k, k, 1], b = document.createElement('button');
        b.type = 'button'; b.textContent = a[0]; b.dataset.c = a[1]; b.style.flex = a[2];
        b.addEventListener('pointerdown', function (ev) { ev.preventDefault(); pulsa(a[1], a[0]); });   // sense treure el focus de la casella
        b.addEventListener('click', function (ev) { ev.preventDefault(); });
        r.appendChild(b); });
      T.appendChild(r); });
  }
  function escriu(t) {
    if (!camp) return;
    var i = camp.selectionStart != null ? camp.selectionStart : camp.value.length, j = camp.selectionEnd != null ? camp.selectionEnd : camp.value.length;
    if (camp.maxLength > 0 && camp.value.length - (j - i) + t.length > camp.maxLength) return;   // 5.57.3: com el teclat de debò, no passa del màxim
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
  var K = null;   // el teclat que es veu (T lletres o N números)
  function amaga() { if (T) T.hidden = true; if (N) N.hidden = true; K = null; document.body.style.paddingBottom = ''; document.body.classList.remove('tecObert'); camp = null; }
  function mostra(el) {
    var num = esNum(el), k = fes(num);
    if (K && K !== k) K.hidden = true;
    camp = el; K = k; k.hidden = false;
    document.body.style.paddingBottom = num ? '' : k.offsetHeight + 'px';
    document.body.style.setProperty('--tecH', k.offsetHeight + 'px'); document.body.classList.toggle('tecObert', !num);
    try { el.scrollIntoView({ block: 'nearest' }); } catch (e) {}
  }
  function imOrig(el) { return (el.hasAttribute('data-im') ? el.getAttribute('data-im') : el.getAttribute('inputmode')) || ''; }   // android.js guarda l'original a data-im
  function esNum(el) { var im = imOrig(el).toLowerCase(); return el.type === 'number' || el.type === 'tel' || im === 'numeric' || im === 'decimal' || im === 'tel'; }
  var NO_TIPUS = /^(hidden|checkbox|radio|date|time|datetime-local|month|week|color|range|file|submit|button|reset|image)$/i;
  function teclatPropi(el) {   // 5.49: la pantalla ja té el seu teclat per a aquesta casella
    if (imOrig(el).toLowerCase() === 'none') return true;
    var tq = document.querySelectorAll('[data-teclado]');
    var fin = el.closest('.modal');   // 5.57.3: només el teclat de la MATEIXA finestra (el d'una de sota queda tapat)
    for (var i = 0; i < tq.length; i++) if (tq[i].offsetParent !== null && tq[i].childElementCount && tq[i].closest('.modal') === fin) return true;
    // la mateixa finestra ja té tecles de números (p. ex. COBRAR: EFECTIU amb el teclat 7 8 9…)
    // 5.57.3 (16/12/2026, l'usuari: «en movimientos falta el teclado para la descripción» · «en todos los campos ha de haber un teclado»):
    // aquestes tecles només serveixen per a xifres i contrasenyes; a les caselles de lletres (descripció, motiu…) surt el teclat sencer
    if (!esNum(el) && !el.classList.contains('pwd')) return false;
    var box = el.closest('.box, .modal, form') || null, t7 = box && box.querySelector('button[data-k="7"], button[data-t="7"], button[data-n="7"]');
    return !!(t7 && t7.offsetParent !== null);
  }
  function esBuscador(el) {
    if (!el || !/^(INPUT|TEXTAREA)$/.test(el.tagName) || el.readOnly || el.disabled) return false;   // 4.30: també els textos llargs que porten data-tecflot (incidències)
    if (el.hasAttribute('data-no-tecflot')) return false;
    if (el.hasAttribute('data-tecflot')) return true;
    if (el.type === 'search') return true;
    if (!sempre || NO_TIPUS.test(el.type || '')) return false;   // 5.49: a la Caixa, totes les caselles d'escriure
    return !teclatPropi(el);
  }
  document.addEventListener('focusin', function (e) {
    var el = e.target;
    if (K && !K.hidden && !K.contains(el) && el !== camp) { if (esBuscador(el) && sempre) mostra(el); else amaga(); }
  });
  // en TOCAR el buscador (encara que ja tingués el cursor): surt el teclat
  document.addEventListener('pointerdown', function (e) {
    var el = e.target.closest ? e.target.closest('input, textarea') : null;
    if (!esBuscador(el)) return;
    if (!sempre && e.pointerType !== 'touch' && e.pointerType !== 'pen') return;
    if (K && !K.hidden && camp === el) return;
    // 5.49: a la Caixa, el teclat del sistema (Windows tàctil, Android) no surt: surt el nostre
    if (sempre && !el.hasAttribute('data-tecflot-sistema')) { if (!el.hasAttribute('data-im')) el.setAttribute('data-im', el.getAttribute('inputmode') || ''); el.setAttribute('inputmode', 'none'); }
    // si el sistema obre el seu teclat (la pantalla visible s'encongeix), no cal el nostre
    var h0 = window.visualViewport ? window.visualViewport.height : window.innerHeight;
    setTimeout(function () {
      var h1 = window.visualViewport ? window.visualViewport.height : window.innerHeight;
      if (h1 < h0 * 0.8) return;
      try { el.focus({ preventScroll: true }); } catch (x) {}
      mostra(el);
    }, sempre ? 80 : 350);   // 5.49: a la Caixa el del sistema ja no surt, no cal esperar tant
  }, true);
  // tocar fora del teclat i de la casella: es tanca
  document.addEventListener('pointerdown', function (e) { if (!K || K.hidden) return; if (K.contains(e.target) || e.target === camp) return; var el = e.target.closest ? e.target.closest('input, textarea') : null; if (el && esBuscador(el)) return; amaga(); });
  // una finestra que es tanca o canvia: si la casella ja no es veu, fora el teclat
  setInterval(function () { if (K && !K.hidden && (!camp || !camp.isConnected || camp.offsetParent === null)) amaga(); }, 700);
})();
