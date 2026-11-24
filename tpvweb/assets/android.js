// Terminal Android: el teclado del sistema NO sale al tocar una casilla (tapa la caja).
// Se saca y se esconde con el icono ⌨ de abajo a la izquierda. El teclado táctil del TPV,
// los lectores de código de barras y los teclados físicos siguen escribiendo igual.
(function () {
  // 25/11/2026 (l'usuari: a la tauleta el teclat sortia sol a les caselles de lletres i no hi havia la icona ⌨): Chrome a les tauletes
  // Android es presenta com un ordinador Linux («versió per a ordinador»). També compta com a Android: pantalla tàctil sense ratolí amb
  // Linux (o Mac = iPad). Els ordinadors Windows amb pantalla tàctil no, que tenen teclat de debò.
  const ua = navigator.userAgent;
  const tauleta = (navigator.maxTouchPoints || 0) > 1 && /Linux|X11|Macintosh/i.test(ua) && !/Windows/i.test(ua)
    && !!(window.matchMedia && matchMedia('(pointer: coarse)').matches && !matchMedia('(any-pointer: fine)').matches);
  if (!/Android/i.test(ua) && !tauleta) return;
  const SEL = 'input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=date]):not([type=time]):not([type=datetime-local]):not([type=month]):not([type=color]):not([type=range]):not([type=file]):not([type=submit]):not([type=button]),textarea';
  let on = false, ultimo = null;

  function prepara(el) {   // guarda el inputmode original (numeric, decimal, tel...) para cuando se saque el teclado
    if (el.hasAttribute('data-kb-sistema')) return;   // 25/11/2026: casillas sin teclado propio en pantalla (nombre del terminal, clave): el de Android sale siempre
    if (!el.hasAttribute('data-im')) el.setAttribute('data-im', el.getAttribute('inputmode') || '');
    if (on) { const im = el.getAttribute('data-im'); if (im) el.setAttribute('inputmode', im); else el.removeAttribute('inputmode'); }
    else el.setAttribute('inputmode', 'none');
  }
  function todos(raiz) {
    if (raiz.matches && raiz.matches(SEL)) prepara(raiz);
    if (raiz.querySelectorAll) raiz.querySelectorAll(SEL).forEach(prepara);
  }
  todos(document);
  // Casillas que se crean después (modales, líneas de encargo...)
  new MutationObserver(ms => ms.forEach(m => m.addedNodes.forEach(n => { if (n.nodeType === 1) todos(n); })))
    .observe(document.documentElement, {childList: true, subtree: true});
  document.addEventListener('focusin', e => { if (e.target.matches && e.target.matches(SEL)) { prepara(e.target); ultimo = e.target; } }, true);

  // Icono para sacar / esconder el teclado de Android
  const b = document.createElement('button');
  b.type = 'button'; b.id = 'kbAndroid'; b.textContent = '⌨'; b.title = 'Treure / amagar el teclat';
  b.style.cssText = 'position:fixed;left:6px;bottom:6px;z-index:2147483647;width:46px;height:46px;padding:0;border-radius:50%;'
    + 'border:2px solid #8a5a1f;background:#fff;color:#8a5a1f;font-size:26px;line-height:1;opacity:.75;box-shadow:0 1px 4px rgba(0,0,0,.3)';
  b.addEventListener('pointerdown', e => e.preventDefault());   // que no se lleve el foco de la casilla
  b.addEventListener('click', () => {
    on = !on;
    b.style.background = on ? '#8a5a1f' : '#fff'; b.style.color = on ? '#fff' : '#8a5a1f'; b.style.opacity = on ? '1' : '.75';
    todos(document);
    const a = document.activeElement;
    const c = (a && a.matches && a.matches(SEL)) ? a : (ultimo && ultimo.isConnected && ultimo.offsetParent !== null ? ultimo
      : [...document.querySelectorAll(SEL)].find(x => x.offsetParent !== null && !x.disabled && !x.readOnly));
    if (!c) return;
    c.blur();   // al volver a entrar en la casilla, Android mira el inputmode nuevo
    setTimeout(() => { c.focus({preventScroll: !on}); }, 30);
  });
  const pon = () => { if (!document.getElementById('kbAndroid')) document.body.appendChild(b); };
  if (document.body) pon(); else document.addEventListener('DOMContentLoaded', pon);
})();
