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

  // ---- Buscador al momento (fetch + JSON), con teclado: flechas para moverse, Enter para abrir ----
  var cerca = document.getElementById('cerca'), res = document.getElementById('resultats');
  if (cerca && res) {
    var temp = null, ultim = null, sel = -1;
    function pintar(files) {
      res.innerHTML = ''; sel = -1;
      files.forEach(function (f) {
        var li = document.createElement('li'), a = document.createElement('a');
        a.href = cerca.dataset.url + encodeURIComponent(f.c);
        a.textContent = f.c + ' · ' + (f.r || f.n || '');
        var s = document.createElement('small'); s.textContent = [f.n && f.n !== f.r ? f.n : '', f.p || '', f.t || '', f.b || ''].filter(Boolean).join(' · ');
        if (s.textContent) a.appendChild(s);
        li.appendChild(a); res.appendChild(li);
      });
      if (!files.length) { var li = document.createElement('li'); li.className = 'mut'; li.textContent = 'Cap resultat.'; res.appendChild(li); }
    }
    function cercar() {
      var q = cerca.value.trim(); if (q === ultim) return; ultim = q;
      fetch(cerca.dataset.api + '&q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json(); })
        .then(function (d) { if (q === cerca.value.trim()) pintar(d.files || []); })
        .catch(function () {});
    }
    cerca.addEventListener('input', function () { clearTimeout(temp); temp = setTimeout(cercar, 180); });
    cerca.addEventListener('keydown', function (ev) {
      var ll = res.querySelectorAll('a'); if (!ll.length) return;
      if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
        ev.preventDefault(); if (sel >= 0) ll[sel].classList.remove('sel');
        sel = (sel + (ev.key === 'ArrowDown' ? 1 : -1) + ll.length) % ll.length; ll[sel].classList.add('sel'); ll[sel].scrollIntoView({ block: 'nearest' });
      } else if (ev.key === 'Enter') { ev.preventDefault(); location = ll[sel >= 0 ? sel : 0].href; }
    });
    cercar();
  }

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
