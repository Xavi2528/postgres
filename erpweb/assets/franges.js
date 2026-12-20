// 2.594: menú central per franges (inc/franges.php): Ctrl + números (franja, carpeta, opció), ⌫ = un pas enrere (o clic al títol), Esc = menú net i, si ja ho era, sortir.
(function () {
  'use strict';
  var M = document.getElementById('frmenu'); if (!M) return;
  // 2.651 (l'usuari): pocs permisos = només les seves rajoles grosses; Ctrl + número obre la rajola, Esc = sortir del programa
  if (M.classList.contains('pocs')) {
    var surtP = function () { var u = null; try { u = parent.document.getElementById('busuari'); } catch (e) {} if (u) u.click(); };
    window.erpMenuSortir = surtP;
    window.erpMenuTecla = function (ev) {
      if (ev.altKey || ev.metaKey) return false;
      if (ev.ctrlKey) { if (!/^[1-9]$/.test(ev.key)) return false; var a = M.querySelector('.frp[data-o="' + ev.key + '"]'); if (a && !ev.repeat) a.click(); return true; }
      if (ev.key === 'Escape') { if (!ev.repeat) surtP(); return true; }
      return false;
    };
    return;
  }
  var f = 0, c = 0, anant = false;
  function franja(n) { return M.querySelector('.fr[data-f="' + n + '"]'); }
  function pinta() {
    M.querySelectorAll('.fr').forEach(function (s) {
      var on = +s.dataset.f === f, t = on && c ? s.querySelector('.frc[data-c="' + c + '"] span') : null; s.classList.toggle('on', on);
      s.querySelector('.frruta') && (s.querySelector('.frruta').textContent = t ? '› ' + t.textContent : '');
      s.querySelectorAll('.frc').forEach(function (b) { b.setAttribute('aria-expanded', on && +b.dataset.c === c ? 'true' : 'false'); });
      s.querySelectorAll('.frops').forEach(function (d) { d.hidden = !(on && +d.dataset.c === c); });
    });
    M.classList.toggle('sub', !!f); M.classList.toggle('car', !!c); if (f) window.scrollTo(0, 0);   // 2.597: el submenú sol, gros i al mig
  }
  function net() { f = c = 0; pinta(); }
  // 2.855: carpeta d'una sola pantalla (Clients, Proveïdors): s'obre directament
  function directa(nf, nc) {
    if (!nc || !franja(nf).querySelector('.frc[data-d][data-c="' + nc + '"]')) return false;
    var a = franja(nf).querySelector('.frops[data-c="' + nc + '"] a.fro'); if (a && !anant) { anant = true; a.click(); } return true;
  }
  function numero(n) {
    if (anant) return;
    if (!f) { if (franja(n)) { f = n; pinta(); } return; }
    if (!c) { if (directa(f, n)) return; if (franja(f).querySelector('.frc[data-c="' + n + '"]')) { c = n; pinta(); } return; }
    var o = franja(f).querySelector('.frops[data-c="' + c + '"] .fro[data-o="' + n + '"]'); if (!o || !o.href) return;   // sense href = sense permís (en gris)
    anant = true; o.click();
  }
  M.addEventListener('click', function (ev) {
    // 2.861 (l'usuari: «entramos en botigues, estamos en informes de artículos, y ahora salimos al menú general, cuando tendríamos de salir al menú de botigues»):
    // en obrir una pantalla s'apunta el submenú d'on surt; en tornar-ne, es veu aquell submenú
    if (ev.target.closest('a.fro')) { try { if (f) sessionStorage.setItem('erp_submenu', f + ',' + c); else sessionStorage.removeItem('erp_submenu'); } catch (e) {} return; }
    var b = ev.target.closest('button'); if (!b) return;
    var nf = +b.closest('.fr').dataset.f, nc = +(b.dataset.c || 0), ja = nf === f && nc === c;
    if (directa(nf, nc)) return;
    if (f && !nc) { net(); b.blur(); return; }   // 2.860 (l'usuari: «para entrar entramos con un botón, pero para salir necesitamos dos»): Tornar va sempre al menú general, com l'Esc
    f = ja ? 0 : nf; c = ja ? 0 : nc; pinta(); b.blur();
  });
  // Esc i la icona Sortir (2.626): d'un submenú, al menú general; del menú general, sortir del programa (ho pregunta)
  function surt() { if (f) net(); else { var u = null; try { u = parent.document.getElementById('busuari'); } catch (e) {} if (u) u.click(); } }
  window.erpMenuSortir = surt;
  // 2.864: el botó Utilitats de la línia de dalt (marc_franges) obre aquell submenú; si ja hi és, torna al menú general
  window.erpMenuUtilitats = function () { var b = M.querySelector('.frc.frutc'); if (!b || anant) return; var nf = +b.closest('.fr').dataset.f, nc = +b.dataset.c; if (f === nf && c === nc) { net(); return; } f = nf; c = nc; pinta(); };
  // erp.js el crida amb les tecles d'aquí i amb les del marc (si el focus era fora). Torna true si la tecla era del menú.
  window.erpMenuTecla = function (ev) {
    if (ev.altKey || ev.metaKey) return false;
    // 2.595 (l'usuari): Ctrl + número (sense deixar anar Ctrl o prement-lo cada vegada); el número sol no fa res
    if (ev.ctrlKey) { if (!/^[1-9]$/.test(ev.key)) return false; if (!ev.repeat) numero(+ev.key); return true; }
    if (ev.key === 'Escape') {
      if (ev.repeat) return true;
      surt(); return true;
    }
    if (ev.key === 'Backspace') { if (c) c = 0; else f = 0; pinta(); return true; }
    return false;
  };
  window.addEventListener('pageshow', function () {
    anant = false; net();
    var s = null; try { s = /^([1-9]\d?),(\d{1,2})$/.exec(sessionStorage.getItem('erp_submenu') || ''); sessionStorage.removeItem('erp_submenu'); } catch (e) {}
    if (s && franja(+s[1]) && (s[2] === '0' || franja(+s[1]).querySelector('.frops[data-c="' + s[2] + '"]'))) { f = +s[1]; c = +s[2]; pinta(); }
  });
  pinta();
})();
