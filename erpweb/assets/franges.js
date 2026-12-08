// 2.594: menú central per franges (inc/franges.php): Ctrl + números (franja, carpeta, opció), ⌫ = un pas enrere, Esc = menú net i, si ja ho era, sortir.
(function () {
  'use strict';
  var M = document.getElementById('frmenu'); if (!M) return;
  var f = 0, c = 0, anant = false;
  function franja(n) { return M.querySelector('.fr[data-f="' + n + '"]'); }
  function pinta() {
    M.querySelectorAll('.fr').forEach(function (s) {
      var on = +s.dataset.f === f; s.classList.toggle('on', on);
      s.querySelectorAll('.frc').forEach(function (b) { b.setAttribute('aria-expanded', on && +b.dataset.c === c ? 'true' : 'false'); });
      s.querySelectorAll('.frops').forEach(function (d) { d.hidden = !(on && +d.dataset.c === c); });
    });
    if (f) franja(f).scrollIntoView({ block: 'nearest' });
  }
  function net() { f = c = 0; pinta(); }
  function numero(n) {
    if (anant) return;
    if (!f) { if (franja(n)) { f = n; pinta(); } return; }
    if (!c) { if (franja(f).querySelector('.frc[data-c="' + n + '"]')) { c = n; pinta(); } return; }
    var o = franja(f).querySelector('.frops[data-c="' + c + '"] .fro[data-o="' + n + '"]'); if (!o || !o.href) return;   // sense href = sense permís (en gris)
    anant = true; o.click();
  }
  M.addEventListener('click', function (ev) {
    var b = ev.target.closest('button'); if (!b) return;
    var nf = +b.closest('.fr').dataset.f, nc = +(b.dataset.c || 0), ja = nf === f && nc === c;
    f = ja ? 0 : nf; c = ja ? 0 : nc; pinta(); b.blur();
  });
  // erp.js el crida amb les tecles d'aquí i amb les del marc (si el focus era fora). Torna true si la tecla era del menú.
  window.erpMenuTecla = function (ev) {
    if (ev.altKey || ev.metaKey) return false;
    // 2.595 (l'usuari): Ctrl + número (sense deixar anar Ctrl o prement-lo cada vegada); el número sol no fa res
    if (ev.ctrlKey) { if (!/^[1-9]$/.test(ev.key)) return false; if (!ev.repeat) numero(+ev.key); return true; }
    if (ev.key === 'Escape') {
      if (ev.repeat) return true;
      if (f) net(); else { var u = null; try { u = parent.document.getElementById('busuari'); } catch (e) {} if (u) u.click(); }
      return true;
    }
    if (ev.key === 'Backspace') { if (c) c = 0; else f = 0; pinta(); return true; }
    return false;
  };
  window.addEventListener('pageshow', function () { anant = false; net(); });
  pinta();
})();
