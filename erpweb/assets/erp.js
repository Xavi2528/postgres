// Oficina (ERP): comportamiento de teclado como en FACWIN y menús.
(function () {
  'use strict';

  // ---- Marc: la ventana principal fija (index.php) con cada pantalla dentro del iframe "pantalla" ----
  var dins = false; try { dins = window.top !== window.self; } catch (e) { dins = true; }
  if (dins) {
    // L'entrada (sessió caducada) i el marc sencer sempre a la finestra de dalt, mai dins d'una altra
    if (document.body.classList.contains('entrar') || document.body.classList.contains('marc')) { top.location.href = location.href; return; }
    document.body.classList.add('dins');   // navegador sense Sec-Fetch-Dest: amaga la capçalera repetida
  }
  if (document.body.classList.contains('entrar')) { try { sessionStorage.removeItem('nofs'); } catch (e) {} }   // en entrar, torna la pantalla completa
  var fr = document.getElementById('pantalla');
  function docPantalla() { try { return fr && fr.contentDocument; } catch (e) { return null; } }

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
      // Camp de codi (com FACWIN): escrius el codi i Enter obre aquesta fitxa
      if (t.dataset.anar && t.value.trim() !== '' && t.value.trim() !== t.defaultValue.trim()) { location = t.dataset.anar + encodeURIComponent(t.value.trim()); return; }
      var l = enfocables(t.form), i = l.indexOf(t);
      var sig = l.slice(i + 1).find(function (e) { return e.tagName !== 'BUTTON'; }) || l[i + 1];
      if (sig) { sig.focus(); if (sig.select && sig.tagName === 'INPUT' && sig.type !== 'checkbox' && sig.type !== 'radio') sig.select(); }
    }
    // Ctrl+S = Desar
    if ((ev.ctrlKey || ev.metaKey) && (ev.key === 's' || ev.key === 'S')) {
      var dp = docPantalla(), b = document.querySelector('button[name="desar"],button[name="alta"]') || (dp && dp.querySelector('button[name="desar"],button[name="alta"]'));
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
  window.addEventListener('blur', function () { cerrarMenus(); });   // clic dins de la pantalla: es tanca el menú

  // ---- Oberta com a aplicació (accés directe amb --app): la finestra ocupa tota la pantalla. En una pestanya normal el navegador ho ignora.
  if ((fr || document.body.classList.contains('entrar')) && !dins && window.resizeTo && (window.outerWidth < screen.availWidth - 8 || window.outerHeight < screen.availHeight - 8)) {
    try { window.moveTo(screen.availLeft || 0, screen.availTop || 0); window.resizeTo(screen.availWidth, screen.availHeight); } catch (e) {}
  }

  // ---- Pantalla completa automàtica: el navegador només la deixa posar després d'un clic o una tecla, així que es posa
  //      amb la primera acció a l'Oficina. Si l'usuari en surt (Esc), no es torna a posar fins que torni a entrar.
  function nofs() { try { return sessionStorage.getItem('nofs') === '1'; } catch (e) { return false; } }
  function posarPC() {
    var de = document.documentElement;
    if (!fr || document.fullscreenElement || !de.requestFullscreen || nofs()) return;
    de.requestFullscreen({ navigationUI: 'hide' }).catch(function () {});
  }
  if (fr) {
    document.addEventListener('pointerdown', posarPC, true); document.addEventListener('keydown', posarPC, true);
    var eraPC = false;
    document.addEventListener('fullscreenchange', function () {
      if (document.fullscreenElement) eraPC = true;
      else if (eraPC) { eraPC = false; try { sessionStorage.setItem('nofs', '1'); } catch (e) {} }
    });
  }

  // ---- Marc: en carregar cada pantalla, adreça (per poder actualitzar), títol, opció marcada i focus a la pantalla ----
  if (fr) {
    fr.addEventListener('load', function () {
      var d = docPantalla(); if (!d) return;
      var u = fr.contentWindow.location, p = u.pathname.split('/').pop() + u.search;
      try { history.replaceState(null, '', p === 'inici.php' ? 'index.php' : 'index.php?p=' + encodeURIComponent(p)); } catch (e) {}
      document.title = d.title || 'Oficina';
      var pa = document.getElementById('pactual'); if (pa) pa.value = p;
      var pag = u.pathname.split('/').pop();
      document.querySelectorAll('.drop a.op').forEach(function (a) { a.classList.toggle('on', a.getAttribute('href').split('?')[0] === pag); });
      cerrarMenus();
      d.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') cerrarMenus(); });
      d.addEventListener('pointerdown', posarPC, true); d.addEventListener('keydown', posarPC, true);   // clic dins de la pantalla
      try { fr.contentWindow.focus(); var af = d.querySelector('[autofocus]'); if (af) af.focus(); } catch (e) {}
    });
  }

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
        var s = document.createElement('small'); s.textContent = [f.n && f.n !== f.r ? f.n : '', f.p || '', f.t || '', f.b && String(f.b) !== String(f.c) ? f.b : ''].filter(Boolean).join(' · ');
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
  // ---- Visor de PDF: qualsevol element amb data-pdf obre el document en una finestra damunt de la pantalla ----
  document.addEventListener('click', function (ev) {
    var el = ev.target.closest('[data-pdf]');
    if (el) {
      ev.preventDefault();
      var d = document.getElementById('dpdf');
      if (!d) {
        d = document.createElement('dialog'); d.id = 'dpdf'; d.className = 'dpdf';
        d.innerHTML = '<div class="ftitol"><b></b><span class="sp"></span><a class="obrepdf" target="_blank" rel="noopener"></a>'
          + '<form method="dialog"><button class="ftancar" aria-label="Tancar"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></button></form></div><iframe title="PDF"></iframe>';
        document.body.appendChild(d);
        d.addEventListener('close', function () { d.querySelector('iframe').src = 'about:blank'; });
      }
      d.querySelector('b').textContent = el.dataset.titol || 'PDF';
      var o = d.querySelector('.obrepdf'); o.href = el.dataset.pdf; o.textContent = document.documentElement.lang === 'es' ? 'Abrir aparte' : 'Obrir a part';
      d.querySelector('iframe').src = el.dataset.pdf;
      d.showModal();
      return;
    }
    // Files de rejilla que es poden clicar senceres (p. ex. una factura per veure'n les línies)
    var tr = ev.target.closest('tr.clic');
    if (tr && !ev.target.closest('a,button,input,select')) location = tr.dataset.url;
  });

  // Finestra de cerca (lupa de la barra o F2), com FACWIN: la cerca no ocupa la pantalla fins que la demanes
  var dcerca = document.getElementById('dcerca'), bcerca = document.getElementById('bcerca');
  function obrirCerca() { if (!dcerca || dcerca.open) return; dcerca.showModal(); if (cerca) { cerca.focus(); cerca.select(); } }
  if (bcerca) bcerca.addEventListener('click', obrirCerca);
  if (dcerca) {
    document.addEventListener('keydown', function (ev) { if (ev.key === 'F2') { ev.preventDefault(); obrirCerca(); } });
    dcerca.addEventListener('click', function (ev) { if (ev.target === dcerca) dcerca.close(); });   // clic fora: tanca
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

  // ---- X de dalt a la dreta: tanca la sessió i, si el navegador ho deixa, la finestra; si no, torna a l'entrada ----
  var tancar = document.getElementById('tancar');
  if (tancar) tancar.addEventListener('click', function (ev) {
    ev.preventDefault();
    fetch('salir.php', { credentials: 'same-origin', redirect: 'manual' }).catch(function () {}).then(function () {
      try { window.close(); } catch (e) {}
      setTimeout(function () { location.href = 'login.php'; }, 300);   // el navegador no deixa tancar-la: a l'entrada
    });
  });

  // ---- Reloj de la barra de estado ----
  var hora = document.getElementById('hora');
  if (hora) setInterval(function () { var d = new Date(); hora.textContent = d.getHours() + ':' + String(d.getMinutes()).padStart(2, '0') + ':' + String(d.getSeconds()).padStart(2, '0'); }, 1000);
})();
