// Oficina (ERP): comportamiento de teclado como en FACWIN y menús.
(function () {
  'use strict';

  // ---- Enter = pasar al campo siguiente (como Delphi), sin enviar el formulario ----
  // Se guarda solo con el botón Desar o Ctrl+S. En un botón, Enter lo pulsa como siempre.
  function enfocables(form) {
    return Array.from(form.querySelectorAll('input,select,textarea,button')).filter(function (e) {
      return !e.disabled && e.type !== 'hidden' && e.tabIndex !== -1 && !e.readOnly && e.offsetParent !== null;
    });
  }
  document.addEventListener('keydown', function (ev) {
    var t = ev.target;
    if (ev.key === 'Enter' && !ev.ctrlKey && !ev.altKey && t.form && /^(INPUT|SELECT)$/.test(t.tagName) && t.type !== 'submit' && t.type !== 'button') {
      if (t.closest('form.caixa')) return;                       // en la entrada, Enter entra
      ev.preventDefault();
      var l = enfocables(t.form), i = l.indexOf(t);
      var sig = l.slice(i + 1).find(function (e) { return e.tagName !== 'BUTTON'; }) || l[i + 1];
      if (sig) { sig.focus(); if (sig.select && sig.tagName === 'INPUT' && sig.type !== 'checkbox' && sig.type !== 'radio') sig.select(); }
    }
    // Ctrl+S = Desar
    if ((ev.ctrlKey || ev.metaKey) && (ev.key === 's' || ev.key === 'S')) {
      var b = document.querySelector('button[name="desar"]');
      if (b) { ev.preventDefault(); b.click(); }
    }
    // Esc cierra el menú abierto
    if (ev.key === 'Escape') cerrarMenus();
  });

  // ---- Menús desplegables (clic, y teclado: flechas dentro del menú) ----
  function cerrarMenus(excepto) {
    document.querySelectorAll('.menu.abierto').forEach(function (m) { if (m !== excepto) { m.classList.remove('abierto'); m.querySelector('.mb').setAttribute('aria-expanded', 'false'); } });
  }
  document.querySelectorAll('.menu').forEach(function (m) {
    var b = m.querySelector('.mb');
    b.addEventListener('click', function () {
      var abrir = !m.classList.contains('abierto'); cerrarMenus(); if (abrir) { m.classList.add('abierto'); b.setAttribute('aria-expanded', 'true'); var p = m.querySelector('a.op'); if (p) p.focus(); }
    });
    m.addEventListener('mouseenter', function () { if (document.querySelector('.menu.abierto') && !m.classList.contains('abierto')) { cerrarMenus(); m.classList.add('abierto'); b.setAttribute('aria-expanded', 'true'); } });
    m.addEventListener('keydown', function (ev) {
      if (ev.key !== 'ArrowDown' && ev.key !== 'ArrowUp') return;
      var ops = Array.from(m.querySelectorAll('a.op')); if (!ops.length) return;
      ev.preventDefault(); var i = ops.indexOf(document.activeElement);
      (ops[(i + (ev.key === 'ArrowDown' ? 1 : -1) + ops.length) % ops.length] || ops[0]).focus();
    });
  });
  document.addEventListener('click', function (ev) { if (!ev.target.closest('.menu')) cerrarMenus(); });

  // ---- Pestañas ----
  document.querySelectorAll('.pestanyes').forEach(function (bar) {
    var tabs = Array.from(bar.querySelectorAll('[role="tab"]'));
    function mostrar(tb) {
      tabs.forEach(function (x) { var on = x === tb; x.setAttribute('aria-selected', on ? 'true' : 'false'); document.getElementById(x.dataset.p).hidden = !on; });
      try { sessionStorage.setItem('pest:' + location.pathname, tb.dataset.p); } catch (e) {}
    }
    tabs.forEach(function (tb) { tb.addEventListener('click', function () { mostrar(tb); }); });
    try { var g = sessionStorage.getItem('pest:' + location.pathname); var tg = tabs.find(function (x) { return x.dataset.p === g; }); if (tg) mostrar(tg); } catch (e) {}
  });

  // ---- Pantalla completa (botón de la barra de título). Instalada como aplicación ya no hace falta y el botón se esconde ----
  var pc = document.getElementById('pcompleta');
  if (pc) {
    var instalada = window.matchMedia && (matchMedia('(display-mode: standalone)').matches || matchMedia('(display-mode: fullscreen)').matches);
    if (instalada || !document.documentElement.requestFullscreen) pc.hidden = true;
    pc.addEventListener('click', function () {
      if (document.fullscreenElement) document.exitFullscreen().catch(function () {});
      else document.documentElement.requestFullscreen({ navigationUI: 'hide' }).catch(function () {});
    });
    document.addEventListener('fullscreenchange', function () { pc.textContent = document.fullscreenElement ? 'Sortir de pantalla completa' : 'Pantalla completa'; });
  }

  // ---- Reloj de la barra de estado ----
  var hora = document.getElementById('hora');
  if (hora) setInterval(function () { var d = new Date(); hora.textContent = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); }, 15000);
})();
