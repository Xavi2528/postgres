// Oficina (ERP): comportamiento de teclado como en FACWIN y menús.
(function () {
  'use strict';

  // ---- Marc: la ventana principal fija (index.php) con cada pantalla dentro del iframe "pantalla" ----
  var dins = false; try { dins = window.top !== window.self; } catch (e) { dins = true; }
  if (dins) {
    // L'entrada (sessió caducada) i el marc sencer sempre a la finestra de dalt, mai dins d'una altra
    if (document.body.classList.contains('entrar') || document.body.classList.contains('marc')) { try { top.__deixaSortir(); } catch (e) {} top.location.href = location.href; return; }
    document.body.classList.add('dins');   // navegador sense Sec-Fetch-Dest: amaga la capçalera repetida
  }
  // ---- 25/11/2026 (l'usuari: «que no es pugui tancar amb la X» i «pantalla completa del tot») ----
  // El marc (Oficina i Obrador) avisa abans de tancar la finestra o la pestanya («Vols sortir del lloc?»). Les sortides de debò
  // (Sortir, enllaços i formularis cap a la finestra de dalt, sessió caducada) ho diuen abans amb top.__deixaSortir().
  // I es posa a pantalla completa al primer toc (el navegador exigeix un toc), si no està instal·lada com a aplicació.
  if (!dins && document.body.classList.contains('marc')) {
    var deixa = false, deixaT = 0;
    window.__deixaSortir = function () { deixa = true; clearTimeout(deixaT); deixaT = setTimeout(function () { deixa = false; }, 5000); };
    // 25/11/2026 (l'usuari: «no surto i es queda tot bloquejat»): fora l'avís en tancar; en mode quiosc ja no hi ha X i l'avís hi feia nosa
    // window.addEventListener('beforeunload', function (e) { if (deixa) return; e.preventDefault(); e.returnValue = ''; });
    var app = window.matchMedia && (matchMedia('(display-mode: fullscreen)').matches || matchMedia('(display-mode: standalone)').matches);
    var vigila = function (doc) {
      if (!doc || doc.__vigilat) return; doc.__vigilat = 1;
      doc.addEventListener('click', function (e) { var a = e.target.closest && e.target.closest('a[target="_top"]'); if (a) window.__deixaSortir(); }, true);
      doc.addEventListener('submit', function (e) { if ((e.target.getAttribute('target') || '') === '_top') window.__deixaSortir(); }, true);
    };
    vigila(document);
    document.querySelectorAll('iframe').forEach(function (f) { try { vigila(f.contentDocument); } catch (x) {} f.addEventListener('load', function () { try { vigila(f.contentDocument); } catch (x) {} }); });
    // 25/11/2026 (l'usuari: «quan toquem una icona es veu malament»): abans la pantalla completa es posava al primer toc, a mig fer
    //   el que tocaves. Ara, en entrar, surt AL MIG un botó gran «Pantalla completa». Si se'n surt (Esc llarg), torna a sortir.
    //   «Continuar sense pantalla completa» = no es torna a oferir en aquesta sessió (com el botó de la barra de títol).
    // 2.660 (11/12/2026, l'usuari: «ya se tendría de poner pantalla completa siempre cuando entramos»): fora el botó gran «Pantalla completa».
    //   El navegador no deixa posar-la sense un toc o una tecla, així que es posa SOLA amb el primer toc o la primera tecla, a qualsevol lloc
    //   (també dins de la pantalla de l'iframe). Aquell primer clic NO fa res més: en créixer la pantalla tot es mou i podria tocar una altra
    //   icona (el que l'usuari va trobar el 25/11). Si se'n surt (Esc llarg), el toc següent la torna a posar, llevat que s'hagi tret amb el
    //   botó de la barra de títol (erp_nofs) o que ja ocupi tota la pantalla (quiosc, F11): així no surt el rètol del navegador.
    var menjaClic = false, fsNo = false;
    var posaPC = function (e) {
      if (app || document.fullscreenElement || !document.documentElement.requestFullscreen) return;
      try { if (sessionStorage.getItem('erp_nofs')) return; } catch (x) {}
      if (window.innerWidth >= screen.width - 2 && window.innerHeight >= screen.height - 2) return;
      // 2.691 (l'usuari: «con Windows 11 se divide la pantalla en dos, y ahora no se puede»): amb la finestra a mitja pantalla (Windows + ← / →)
      //   o més petita, no es torna a posar sola la pantalla completa; només quan la finestra torna a ocupar tota l'amplada
      try { var tp = window.top; if (tp.outerWidth < screen.availWidth - 40 || tp.outerHeight < screen.availHeight - 80) return; } catch (x) {}
      if (e.type === 'keydown' && (e.key === 'Escape' || e.key === 'F11')) return;
      // 2.703 (l'usuari: «antes lo hemos hecho por aquí, ¿por qué ahora no?»): demanar la pantalla completa gasta el toc, i llavors «Triar fitxers»
      //   no obria la finestra de Windows. Ni sobre un camp de fitxer, ni més cops si el navegador ja l'ha refusada una vegada.
      if (fsNo || (e.target && e.target.closest && e.target.closest('input[type=file], label, .fwtriab, [data-fitxer]'))) return;
      document.documentElement.requestFullscreen({ navigationUI: 'hide' }).then(function () {}, function () { fsNo = true; });
      if (e.type === 'pointerdown') { menjaClic = true; setTimeout(function () { menjaClic = false; }, 1000); }
    };
    // 2.701 (l'usuari: «quiero abrir tienda y no sale nada»): només es menja el clic si la pantalla completa s'ha posat de debò (si no, el clic es perdia)
    var menja = function (e) { if (!menjaClic) return; menjaClic = false; if (!document.fullscreenElement) return; e.preventDefault(); e.stopPropagation(); e.stopImmediatePropagation(); };
    var escoltaPC = function (doc) {
      if (!doc || doc.__pcEscolta) return; doc.__pcEscolta = 1;
      doc.addEventListener('pointerdown', posaPC, true); doc.addEventListener('keydown', posaPC, true); doc.addEventListener('click', menja, true);
    };
    escoltaPC(document);
    document.querySelectorAll('iframe').forEach(function (f) { try { escoltaPC(f.contentDocument); } catch (x) {} f.addEventListener('load', function () { try { escoltaPC(f.contentDocument); } catch (x) {} }); });
  }
  // ---- 2.604 (08/12/2026, l'usuari: «la tecla escape en todas las pantallas tira una pantalla hacia atrás. Si hay algo para grabar, pregunta
  //      sí o no y sale. Todas las pantallas con el escape funcionan igual»): amb qualsevol menú, a l'Oficina i a l'Obrador.
  //      1) tanca el que hi hagi obert; 2) si hi ha res per desar, pregunta (un altre Esc = sortir sense desar); 3) pantalla anterior.
  //      Al menú general de l'Oficina, Esc = sortir del programa (amb la pregunta de sempre).
  var DIR = false, OBR = false, FE = null;
  try { FE = window.frameElement; DIR = dins && !!FE && FE.id === 'pantalla'; OBR = DIR && parent.document.body.classList.contains('obrador'); } catch (e) {}
  window.erpEsc = true;
  if (DIR) escEnrere();
  else if (dins && FE) window.addEventListener('keydown', function (ev) {   // pantalla dins d'una finestreta (visor de llistats): Esc la tanca
    if (ev.key !== 'Escape' || ev.repeat || ev.defaultPrevented || document.querySelector('dialog[open]')) return;
    var d = FE.closest('dialog[open]'); if (d) { ev.preventDefault(); d.close(); }
  });
  // «Una pantalla enrere»: la llista de pantalles per on s'ha passat des del menú (sessionStorage). Una mateixa pantalla amb un altre filtre
  // o un altre codi no és un pas nou; de la llista a la fitxa, sí.
  function pilaLlegeix() { try { return JSON.parse(sessionStorage.getItem('erp_pila') || '[]') || []; } catch (e) { return []; } }
  function pilaClau(u) {
    var p = new URLSearchParams(u.search), s = u.pathname.split('/').pop(), doc = /^(albara|comanda|compra|factura|apunts|formula)\.php$/.test(s), m = [], r = [], te = function (k) { return (p.get(k) || '') !== ''; };
    ['m', 't', 'tip', 'tipus', 'inf', 'doc'].forEach(function (k) { if (te(k)) m.push(k + '=' + p.get(k)); });
    if (['c', 'k', 'id', 'num', 'cod'].some(te) || (!doc && ['nou', 'nova', 'alta'].some(te))) r.push('R');
    ['n', 'e', 'fitxa', 'veure', 'llista', 'llistat'].forEach(function (k) { if (te(k)) r.push(k); });
    return [s + '|' + m.join('&'), r.join(',')];
  }
  function pilaPosa() {
    var s = location.pathname.split('/').pop(), p = pilaLlegeix(), c = pilaClau(location), q = new URLSearchParams(location.search), i;
    if (s === 'inici.php' || s === '') { try { sessionStorage.removeItem('erp_pila'); } catch (e) {} return; }
    // el que només val una vegada (avisos de «desat», imprimir...) no es repeteix en tornar-hi
    ['desat', 'desada', 'ok', 'fet', 'esborrat', 'esborrada', 'esborrats', 'copiat', 'copiats', 'duplicat', 'apunt_esb', 'autoritzat', 'imprimir', 'impcua', 'avisc', 'tret', 'rebutjat', 'err', 'recalc', 'decom', 'pendent', 'dk', 'copia'].forEach(function (k) { q.delete(k); });
    var nova = { b: c[0], r: c[1], u: s + (q.toString() ? '?' + q.toString() : '') }, dalt = p[p.length - 1];
    for (i = 0; i < p.length; i++) if (p[i].b === nova.b && p[i].r === nova.r) break;
    if (i < p.length) p = p.slice(0, i);
    else if (dalt && dalt.b === nova.b && dalt.r !== '' && nova.r === '') p.pop();   // desada la fitxa, torna en blanc: no és un pas nou
    p.push(nova); try { sessionStorage.setItem('erp_pila', JSON.stringify(p.slice(-20))); } catch (e) {}
  }
  function escEnrere() {
    var abans = null, tocat = false, mira = null, vist = [], buida = false, es = document.documentElement.lang === 'es';
    function dades(f) { var s = [], c = document.getElementById('codi'); try { new FormData(f).forEach(function (v, k) { if (c && c.form === f && c.name === k) return; s.push(k + '=' + (typeof v === 'string' ? v : v.name + ':' + v.size)); }); } catch (e) {} return s.join('\n'); }
    function formularis() { var d = window.__sortidaOpc; return Array.prototype.filter.call(document.querySelectorAll('form'), function (f) { return (d && f === d.form) || (f.method === 'post' && !f.hasAttribute('data-llistat') && !f.hasAttribute('data-no-pregunta') && !f.closest('dialog')); }); }
    // com eren els formularis abans de tocar res (les pantalles n'acaben d'omplir en carregar)
    function foto() { if (!abans) abans = formularis().map(function (f) { return [f, dades(f)]; }); }
    window.addEventListener('pointerdown', foto, true); window.addEventListener('keydown', foto, true);
    ['input', 'change'].forEach(function (n) { document.addEventListener(n, function (ev) { if (ev.isTrusted && ev.target.id !== 'codi' && (!ev.target.form || ev.target.form.id === 'fitxa') && !(ev.target.closest && ev.target.closest('dialog'))) tocat = true; }, true); });
    function canviats() { return (abans || []).filter(function (p) { return p[0].isConnected && dades(p[0]) !== p[1]; }).map(function (p) { return p[0]; }); }
    window.erpCanvis = function () { return tocat || canviats().length > 0; };   // 2.605: l'avís de terminals no tanca una pantalla a mig omplir
    function enrere() { var p = pilaLlegeix(); return p.length > 1 ? p[p.length - 2].u : 'inici.php'; }
    function ves() { location = enrere(); }
    function tornada(doc) { try { sessionStorage.setItem('erp_sortir', String(Date.now())); sessionStorage.setItem('erp_sortir_url', enrere()); if (doc) sessionStorage.setItem('erp_sortir_doc', '1'); } catch (x) {} }
    function camp(form) { var s = form.querySelector('input[name="sortir"]'); if (!s) { s = document.createElement('input'); s.type = 'hidden'; s.name = 'sortir'; form.appendChild(s); } s.value = '1'; }
    function demana(desar, noDesar) { window.erpSortida().then(function (r) { if (r === 'desar') desar(); else if (r === 'sortir') (noDesar || ves)(); }); }
    // 2.883 (l'usuari: «si es sí, me pongo en el código para entrar otro nuevo; si es no, me pongo en el código sin grabar; si estás en el código
    // y haces escape, vas a la pantalla anterior»): on és el codi en blanc d'aquesta pantalla (null = pantalla d'un sol registre: Sí/No en surten)
    function urlCodi(form) {
      if (window.__urlNou) return window.__urlNou;
      if (!form) return null;
      if (form.dataset.urlNou) return form.dataset.urlNou;
      if (form.dataset.blanc) return form.dataset.blanc;
      return form.querySelector('input[name="seguent"]') ? location.pathname.split('/').pop() : null;
    }
    function desaICodi(form, b, url) {   // desa i, si no hi ha error, al codi en blanc
      var s = form.querySelector('input[name="seguent"]');
      if (s) s.value = '1'; else try { sessionStorage.setItem('erp_nou', JSON.stringify({ t: Date.now(), url: url })); } catch (x) {}
      if (b) { b.dataset.directe = '1'; b.click(); } else form.submit();
    }
    function visible(e) { if (!e || e.disabled || !e.getClientRects().length) return false; var r = e.getBoundingClientRect(), q = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2); return !q || e.contains(q); }
    window.erpEscMenu = function () {
      if (document.querySelector('dialog[open]')) return;
      if (/(^|\/)(inici\.php)?$/.test(location.pathname)) { var u = OBR ? null : parent.document.getElementById('busuari'); if (u) u.click(); return; }
      // Obrador: el Sortir de cada pantalla (ja pregunta i ja sap on torna)
      var propi = ['vSortirE', 'fSortirE', 'obsortir', 'vCliSortir', 'vSortir', 'fSortir', 'obinisortir', 'mSortir'].map(function (id) { return document.getElementById(id); }).filter(visible)[0];
      if (propi) { propi.click(); return; }
      var err = document.querySelector('.favis .err, .err[role=alert]');   // no s'ha pogut desar: les dades encara són aquí
      // documents: un de nou amb contingut sempre es pregunta; un de desat, només si s'ha canviat
      var d = window.__sortidaOpc;
      if (d) {
        if (d.ocupat && d.ocupat()) return;
        var q = new URLSearchParams(location.search), nou = !q.get('k') && !q.get('n');
        if (!d.potDesar || !d.teContingut() || !(nou || tocat || err || canviats().length)) { ves(); return; }
        var uD = d.urlNou;   // 2.883: el document desat (o no) torna al codi en blanc (document nou)
        if (uD) { demana(function () { desaICodi(d.form, null, uD); }, function () { location = uD; }); return; }
        demana(function () { tornada(true); camp(d.form); d.form.submit(); }); return;
      }
      var form = document.querySelector('form#fitxa'), x = document.querySelector('.finestra > .ftitol a.ftancar'), ch = canviats();
      if (form && form.method === 'post' && !form.hasAttribute('data-llistat') && !form.hasAttribute('data-no-pregunta') && !form.hasAttribute('data-buida')) {
        var b = document.querySelector('.finestra .feines button.fb[form="fitxa"]');
        if (b && (ch.indexOf(form) >= 0 || tocat || err)) {
          var uF = urlCodi(form);   // 2.883: amb codi d'entrada → Sí desa i al codi en blanc; No, al codi en blanc sense desar
          if (uF) { demana(function () { desaICodi(form, b, uF); }, function () { location = uF; }); return; }
          demana(function () { tornada(); camp(form); b.dataset.directe = '1'; b.click(); }); return;
        }
      } else if (x) {
        // pantalles amb la seva pròpia pregunta a la X: es fa aquella; si no en té, l'Esc torna a la pantalla anterior
        var seva = false, prova = function (ev) { seva = ev.defaultPrevented; ev.preventDefault(); };
        window.addEventListener('click', prova); x.click(); window.removeEventListener('click', prova);
        if (seva) return;
      }
      if (!ch.length) { ves(); return; }
      // un altre formulari escrit: només es prem el seu botó si és de desar (mai un d'acció)
      var bs = ch.length === 1 ? Array.prototype.filter.call(ch[0].elements, function (e) { return e.type === 'submit' && !e.disabled; }) : [];
      if (bs.length === 1 && /^\W*(desar|desa|gravar|grabar|guardar)(\s|$)/i.test((bs[0].textContent || bs[0].value || '').trim())) { demana(function () { tornada(); bs[0].dataset.directe = '1'; bs[0].click(); }); return; }
      window.erpPregunta(es ? 'Hay datos sin grabar. ¿Salir sin grabarlos?' : 'Hi ha dades sense desar. Vols sortir sense desar-les?', false, true).then(function (si) { if (si) ves(); });
    };
    // 2.616 (l'usuari, Articles: «si ens movem amb les fletxes i hem tocat alguna cosa, pregunta gravar sí/no i segueix movent-se»): fletxes d'una fitxa.
    // Grabar = desa i va a l'altra fitxa; si no s'ha pogut desar, es queda aquí amb l'error. No = hi va sense desar. Esc = es queda
    document.addEventListener('click', function (ev) {
      var a = ev.target.closest && ev.target.closest('.navega a[href]'), form = document.querySelector('form#fitxa'); if (!a || ev.ctrlKey || ev.shiftKey || ev.metaKey) return;
      if (!form || form.method !== 'post' || form.hasAttribute('data-buida') || form.hasAttribute('data-no-pregunta')) return;
      var b = document.querySelector('.finestra .feines button.fb[form="fitxa"]');
      if (!b || !(tocat || canviats().indexOf(form) >= 0 || document.querySelector('.favis .err, .err[role=alert]'))) return;
      ev.preventDefault(); ev.stopImmediatePropagation();
      window.erpSortida(true).then(function (r) {
        if (r === 'sortir') { location = a.href; return; }
        if (r !== 'desar' || !form.reportValidity()) return;
        try { sessionStorage.setItem('erp_sortir', String(Date.now())); sessionStorage.setItem('erp_sortir_url', a.getAttribute('href')); } catch (x) {}
        b.dataset.directe = '1'; b.click();
      });
    }, true);
    // Esc tanca primer el que hi hagi obert (finestreta, menú, desplegable, buscador escrit): només si no ha fet res, una pantalla enrere
    window.addEventListener('keydown', function (ev) {
      buida = false; if (mira) { mira.disconnect(); mira = null; }
      if (ev.key !== 'Escape') return;
      var t = ev.target, obert = false; try { obert = !!(t.matches && t.matches('select:open')); } catch (e) {}
      if (ev.repeat || obert || document.querySelector('dialog[open]') || (t.type === 'search' && t.value)) return;
      buida = true; vist = []; mira = new MutationObserver(function (l) { vist = vist.concat(l); });   // els canvis arriben entre un «keydown» i l'altre
      mira.observe(document.documentElement, { subtree: true, childList: true, attributes: true, attributeOldValue: true });
    }, true);
    window.addEventListener('keydown', function (ev) {
      if (window.erpMenuTecla) { if (!ev.defaultPrevented && !document.querySelector('dialog[open]') && (ev.ctrlKey || !/^(INPUT|SELECT|TEXTAREA)$/.test(ev.target.tagName || '')) && window.erpMenuTecla(ev)) ev.preventDefault(); return; }
      if (ev.key !== 'Escape' || !buida) return;
      var fet = vist.concat(mira.takeRecords()).some(function (r) { return r.type !== 'attributes' || r.oldValue !== r.target.getAttribute(r.attributeName); });
      mira.disconnect(); mira = null; buida = false;
      if (ev.defaultPrevented || fet) return;
      ev.preventDefault(); window.erpEscMenu();
    });
  }
  // el marc: Esc amb el focus fora de la pantalla, botó «Esc Enrere» (menú per franges) i pantalles sense aquest fitxer
  if (!dins && document.body.classList.contains('marc') && document.getElementById('pantalla')) (function () {
    var p = document.getElementById('pantalla'), be = document.getElementById('fresc');
    function esc() { var w = p.contentWindow; try { w.focus(); if (w.erpEscMenu && !w.erpMenuTecla) w.erpEscMenu(); else if (!w.erpMenuTecla) p.src = 'inici.php'; } catch (e) { p.src = 'inici.php'; } }
    if (be) be.addEventListener('click', esc);
    document.addEventListener('click', function (ev) { var a = ev.target.closest && ev.target.closest('a[target="pantalla"]'); if (a && !ev.defaultPrevented) try { sessionStorage.removeItem('erp_pila'); } catch (e) {} });   // opció del menú: es comença de nou
    document.addEventListener('keydown', function (ev) {
      if (ev.defaultPrevented || document.querySelector('dialog[open], .menu.abierto') || (!ev.ctrlKey && /^(INPUT|SELECT|TEXTAREA)$/.test(ev.target.tagName))) return;
      var w = p.contentWindow, menu = null; try { menu = w.erpMenuTecla; } catch (e) {}
      if (menu) { if (menu(ev)) ev.preventDefault(); } else if (ev.key === 'Escape' && !ev.repeat) { ev.preventDefault(); esc(); }
    });
    p.addEventListener('load', function () { try { var w = p.contentWindow; if (w.erpEsc !== undefined) return;
      w.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && !ev.repeat && !ev.defaultPrevented && !w.document.querySelector('dialog[open]')) { ev.preventDefault(); p.src = 'inici.php'; } }); } catch (e) {} });
    // a pantalla completa, l'Esc curt és del programa (Chrome i Edge); per sortir-ne, Esc mantingut
    document.addEventListener('fullscreenchange', function () { try { if (navigator.keyboard && navigator.keyboard.lock) { if (document.fullscreenElement) navigator.keyboard.lock(['Escape']).catch(function () {}); else navigator.keyboard.unlock(); } } catch (e) {} });
  })();
  // ---- Document d'un altre any (22/11/2026, l'usuari): si la data no és de l'exercici de treball, dues preguntes i la contrasenya
  //      del treballador (o la llau mestra) abans de gravar. El servidor ho torna a comprovar (control_any_doc).
  (function () {
    var fx = document.getElementById('fitxa'), anyT = +(document.body.dataset.any || 0);
    if (!anyT) return;
    // 2.790: el que es desa va a l'any que ensenya aquesta pantalla, i el desplegable «Exercici» de dalt diu sempre quin any s'està mirant
    // (a l'Obrador no: és una sola pantalla que no es torna a carregar; mana la sessió)
    if (!document.querySelector('.obpos')) document.addEventListener('formdata', function (ev) { var f = ev.target; if (String(f.method).toLowerCase() === 'post' && !ev.formData.has('cambiar_any') && !ev.formData.has('any_pant')) ev.formData.append('any_pant', anyT); });
    try { if (window.parent !== window) { var pd = window.parent.document, sy = pd.querySelector('select[name="cambiar_any"]');
      if (sy && +sy.value !== anyT) { if (![].some.call(sy.options, function (o) { return +o.value === anyT; })) sy.add(new Option(String(anyT)), 0); sy.value = String(anyT);
        var tb = pd.querySelector('header.titol b'); if (tb && tb.firstChild && tb.firstChild.nodeType === 3) tb.firstChild.nodeValue = tb.firstChild.nodeValue.replace(/ - 20\d\d\b/, ' - ' + anyT); } } } catch (e) {}
    if (!fx) return;
    var camp = fx.querySelector('input[type="date"][name="alb_fec"], input[type="date"][name="fec"]');
    if (!camp) return;
    var hid = function (n, v) { var i = fx.querySelector('input[type="hidden"][name="' + n + '"]'); if (!i) { i = document.createElement('input'); i.type = 'hidden'; i.name = n; fx.appendChild(i); } i.value = v; };
    function demanaClau(fet) {
      var d = document.createElement('dialog'); d.className = 'dclau';
      d.innerHTML = '<form method="dialog"><p><b>Contrasenya del treballador</b></p><p>Per gravar un document d\'un altre any, posa la teva contrasenya (o la llau mestra).</p>'
        + '<input type="' + (window.CSS && CSS.supports && CSS.supports('-webkit-text-security', 'disc') ? 'text' : 'password') + '" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="font-size:16px;width:100%"><p style="text-align:right;margin:10px 0 0"><button value="no">Cancel·lar</button> <button value="si">Gravar</button></p></form>';
      document.body.appendChild(d); var inp = d.querySelector('input');
      d.addEventListener('close', function () { var v = d.returnValue === 'si' ? inp.value : ''; d.remove(); fet(v); });
      d.showModal(); inp.focus();
    }
    fx.addEventListener('submit', function (ev) {
      var sb = ev.submitter;
      if (sb && sb.name && !/^(desar|alta)$/.test(sb.name)) return;          // només en gravar el document
      if (camp.readOnly || !/^\d{4}-/.test(camp.value)) return;
      var a = +camp.value.slice(0, 4);
      if (a === anyT || fx.querySelector('input[name="ok_any"][value="1"]')) return;
      // factures rebudes i comptabilitat: només si l'any de la data ja està tancat
      // 2.790: la resta de documents es graven a l'any de la seva data; només es pregunta si no és ni l'any d'avui ni el que s'està mirant (una errada en escriure)
      if (!fx.hasAttribute('data-tancats')) {
        if (a !== new Date().getFullYear() && !confirm('La data és de l\'any ' + a + '. El document es gravarà a l\'any ' + a + '.\n\nÉs correcte?')) { ev.preventDefault(); camp.focus(); }
        return;
      }
      if (fx.hasAttribute('data-tancats') && fx.dataset.tancats.split(',').indexOf(String(a)) < 0) return;
      ev.preventDefault();
      var dt = camp.value.slice(8, 10) + '/' + camp.value.slice(5, 7) + '/' + a;
      if (!confirm('ATENCIÓ: la data ' + dt + ' és de l\'any ' + a + ', però estàs treballant a l\'exercici ' + anyT + '.\n\nÉs correcte?')) { camp.focus(); return; }
      if (!confirm('Segur? El document es gravarà a l\'exercici ' + anyT + ' amb una data de l\'any ' + a + '.')) { camp.focus(); return; }
      demanaClau(function (cl) {
        if (!cl) { camp.focus(); return; }
        hid('ok_any', '1'); hid('clau_any', cl);
        if (sb) fx.requestSubmit(sb); else fx.requestSubmit();
      });
    });
  })();

  // Títol de la pantalla al mig de la línia de l'empresa, en verd (22/11/2026); a l'inici (sense finestra), res
  if (dins) try {
    var pt = parent.document.getElementById('ptitol'), tb = document.querySelector('.finestra > .ftitol b');
    if (pt) { pt.textContent = tb ? tb.textContent : ''; pt.hidden = !tb; }
  } catch (e) {}
  if (document.body.classList.contains('entrar')) { try { sessionStorage.removeItem('nofs'); sessionStorage.removeItem('erp_nofs'); sessionStorage.removeItem('erp_pc_vist'); } catch (e) {} }   // en entrar, torna la pantalla completa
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
      // 2.383 (l'usuari, Botigues: «si hacemos intro nos pone el siguiente y nos da de alta»): codi buit + Enter → el següent codi lliure (data-seguent)
      // 2.384 NORMA GENERAL (l'usuari: «en todos los códigos… si está vacío y damos al intro damos uno nuevo»): o la pantalla d'alta (data-nou-url)
      if (t.dataset.anar && t.value.trim() === '' && (t.dataset.seguent || t.dataset.nouUrl)) { location = t.dataset.seguent ? t.dataset.anar + encodeURIComponent(t.dataset.seguent) : t.dataset.nouUrl; return; }
      var l = enfocables(t.form), i = l.indexOf(t);
      var sigCamp = l.slice(i + 1).find(function (e) { return e.tagName !== 'BUTTON'; });
      // 2.885 (21/12/2026, l'usuari: Intro a l'últim camp d'una fitxa també fa la pregunta «És correcte? Sí / No»): com la ✓ verda (no als documents)
      if (!sigCamp && t.form.id === 'fitxa' && !window.__sortidaDoc && !t.form.hasAttribute('data-llistat') && !t.form.hasAttribute('data-no-pregunta')
          && !t.dataset.anar && typeof window.erpCanvis === 'function' && window.erpCanvis()) {   // només si s'ha escrit alguna cosa (no a les cerques ni als codis)
        var bd = document.querySelector('.finestra .feines button.fdesar[form="fitxa"]'); if (bd && !bd.disabled) { bd.click(); return; }
      }
      var sig = sigCamp || l[i + 1];
      if (sig) { sig.focus(); if (sig.select && sig.tagName === 'INPUT' && sig.type !== 'checkbox' && sig.type !== 'radio') sig.select(); }
    }
    // Ctrl+S = Desar
    if ((ev.ctrlKey || ev.metaKey) && (ev.key === 's' || ev.key === 'S')) {
      var dp = docPantalla(), b = document.querySelector('button[name="desar"],button[name="alta"]') || (dp && dp.querySelector('button[name="desar"],button[name="alta"]'));
      if (b) { ev.preventDefault(); b.dataset.directe = '1'; b.click(); }   // Ctrl+S desa sense preguntar (norma de la ✓ verda)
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
      var ops = Array.from(m.querySelectorAll('a.op')).filter(function (a) { return a.offsetParent !== null; }); if (!ops.length) return;   // 2.193: només les que es veuen (submenús tancats, no)
      ev.preventDefault(); var i = ops.indexOf(document.activeElement);
      (ops[(i + (ev.key === 'ArrowDown' ? 1 : -1) + ops.length) % ops.length] || ops[0]).focus();
    });
  });
  document.addEventListener('click', function (ev) { if (!ev.target.closest('.menu')) cerrarMenus(); });
  // 2.193: submenú: tocar-lo l'obre (pantalles tàctils, sense ratolí); tocar-ne un altre tanca l'anterior
  document.querySelectorAll('.drop .opsub').forEach(function (s) { s.addEventListener('click', function (ev) { ev.stopPropagation();
    var sub = s.parentNode, obert = sub.classList.contains('obert');
    sub.parentNode.querySelectorAll(':scope > .sub.obert').forEach(function (x) { x.classList.remove('obert'); });
    if (!obert) { sub.classList.add('obert'); var p = sub.querySelector('.drop2 a.op'); if (p) p.focus(); } }); });
  // 2.515: si el submenú no cap a la dreta (Utilitats, en pantalles petites), s'obre cap a l'esquerra
  document.querySelectorAll('.drop .sub').forEach(function (s) { var d = s.querySelector('.drop2'); if (!d) return;
    ['mouseenter', 'focusin', 'click'].forEach(function (e) { s.addEventListener(e, function () { setTimeout(function () { d.style.left = ''; d.style.right = ''; if (d.getBoundingClientRect().right > document.documentElement.clientWidth) { d.style.left = 'auto'; d.style.right = '100%'; } }, 0); }, true); }); });
  window.addEventListener('blur', function () { cerrarMenus(); });   // clic dins de la pantalla: es tanca el menú

  // ---- Oberta com a aplicació (accés directe amb --app): la finestra ocupa tota la pantalla. En una pestanya normal el navegador ho ignora.
  if ((fr || document.body.classList.contains('entrar')) && !dins && window.resizeTo && (window.outerWidth < screen.availWidth - 8 || window.outerHeight < screen.availHeight - 8)) {
    try { window.moveTo(screen.availLeft || 0, screen.availTop || 0); window.resizeTo(screen.availWidth, screen.availHeight); } catch (e) {}
  }

  // ---- Pantalla completa automàtica: TRETA (17/11/2026). El navegador sempre hi mostra l'avís "Prem Esc per sortir" i no es pot
  //      amagar. L'Oficina s'obre com a aplicació maximitzada (accés directe), sense barres del navegador; F11 si es vol la completa.
  function posarPC() {}

  // ---- Marc: en carregar cada pantalla, adreça (per poder actualitzar), títol, opció marcada i focus a la pantalla ----
  if (fr) {
    // 2.462: si la pantalla ja s'havia carregat abans que aquest fitxer (Ctrl+F5 amb index.php?p=albara.php), es fa ara mateix
    setTimeout(function () { try { var d0 = fr.contentDocument; if (d0 && d0.readyState === 'complete' && fr.contentWindow.location.href !== 'about:blank' && !d0.__marcat) fr.dispatchEvent(new Event('load')); } catch (e) {} }, 0);
    fr.addEventListener('load', function () {
      var d = docPantalla(); if (!d) return;
      d.__marcat = 1;
      var u = fr.contentWindow.location, p = u.pathname.split('/').pop() + u.search;
      try { history.replaceState(null, '', p === 'inici.php' ? 'index.php' : 'index.php?p=' + encodeURIComponent(p)); } catch (e) {}
      document.title = d.title || 'Oficina';
      var pa = document.getElementById('pactual'); if (pa) pa.value = p;
      var pag = u.pathname.split('/').pop();
      // Amb una pantalla oberta (Articles, Albarans...), la finestra tapa la barra d'icones: només queda la línia de menús (com FACWIN)
      document.body.classList.toggle('obert', pag !== 'inici.php' && pag !== '');
      // 2.461 (l'usuari: «cuando estamos en las líneas de albarán, solo están activas las líneas; del menú no se puede tocar nada hasta que salgamos»):
      // amb una Comanda, un Albarà o una Factura de venda oberts, els menús de dalt queden apagats fins que se'n surt (Sortir o Esc)
      document.body.classList.toggle('docobert', /^(albara|comanda|factura|compra)\.php$/.test(pag));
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
        // una fila per resultat, en columnes: codi | nom | la resta
        var c1 = document.createElement('span'); c1.className = 'rc'; c1.textContent = f.c;
        var c2 = document.createElement('span'); c2.textContent = f.r || f.n || '';
        var s = document.createElement('small'); s.textContent = [f.n && f.n !== f.r ? f.n : '', f.p || '', f.t || '', f.b && String(f.b) !== String(f.c) ? f.b : ''].filter(Boolean).join(' · ');
        s.title = s.textContent; a.appendChild(c1); a.appendChild(c2); a.appendChild(s);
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
  // ---- Pregunta Sí/No (o avís amb D'acord) al mig de la pantalla, com els missatges de FACWIN. Retorna una promesa (true = Sí).
  //      Enter = Sí (o D'acord), Esc = No.
  window.erpPregunta = function (text, nomesAvis, escSi) {   // escSi (2.604): true = Esc és Sí; null (2.605) = Esc no respon ni Sí ni No
    var vEsc = escSi === null ? null : !!(nomesAvis || escSi);
    return new Promise(function (resol) {
      var es = document.documentElement.lang === 'es';
      var d = document.createElement('dialog'); d.className = 'dpregunta';
      d.innerHTML = '<p></p><div class="botons"><button type="button" class="si"></button>' + (nomesAvis ? '' : '<button type="button" class="no sec"></button>') + '</div>';
      d.querySelector('p').textContent = text;
      d.querySelector('.si').textContent = nomesAvis ? (es ? 'Aceptar' : "D'acord") : 'Sí';
      if (!nomesAvis) d.querySelector('.no').textContent = 'No';
      var fet = false;
      function fi(v) { if (fet) return; fet = true; d.close(); d.remove(); resol(v); }
      d.querySelector('.si').addEventListener('click', function () { fi(true); });
      if (!nomesAvis) d.querySelector('.no').addEventListener('click', function () { fi(false); });
      d.addEventListener('cancel', function (ev) { ev.preventDefault(); fi(vEsc); });
      d.addEventListener('keydown', function (ev) {
        ev.stopPropagation();
        if (ev.key === 'Escape') { ev.preventDefault(); if (!ev.repeat) fi(vEsc); return; }   // 2.604: Esc mantingut no compta
        if (ev.key === 'ArrowLeft' || ev.key === 'ArrowRight') { var bs = d.querySelectorAll('button'), i = Array.prototype.indexOf.call(bs, document.activeElement); bs[(i + 1) % bs.length].focus(); }
      });
      document.body.appendChild(d); d.showModal(); d.querySelector('.si').focus();
    });
  };

  // ---- Sortir d'un document (icona Sortir, X o Esc): Desar o Sortir sense desar, o continuar aquí.
  //      2.604 (l'usuari: «si volvemos a darle escape, saldremos de la pantalla»): Esc a la pregunta = sortir sense desar (a la ✓ verda, continuar).
  //      Retorna una promesa: 'desar', 'sortir' o null.
  //      acceptar = true: la pregunta de la ✓ verde («Desar» / «No desar»).
  window.erpSortida = function (acceptar, escQueda) {
    return new Promise(function (resol) {
      var es = document.documentElement.lang === 'es';
      var d = document.createElement('dialog'); d.className = 'dpregunta';
      // 2.883 (21/12/2026, l'usuari: «con un escape o con un intro solo hemos de tener una pregunta» · «no hace falta el salir sin grabar o grabar
      // y seguir, sino ¿es correcto sí o no?»): UNA sola pregunta a totes les pantalles. Sí = desar; No = no desar (cada pantalla sap on va després)
      // 2.883 (l'usuari: «dos iconos, el sí y el no, que se puedan hacer con el teclado, con el ratón o con el dedo» · «norma general»)
      d.className = 'dpregunta dcorrecte';
      d.innerHTML = '<p></p><div class="botons"><button type="button" class="si"><span class="ic">✔</span><span>Sí</span></button><button type="button" class="no sec"><span class="ic">✖</span><span>No</span></button></div>';
      var vEsc = acceptar || escQueda ? null : 'sortir', bq = null;
      d.querySelector('p').textContent = es ? '¿Es correcto?' : 'És correcte?';
      var fet = false; function fi(v) { if (fet) return; fet = true; d.close(); d.remove(); resol(v); }
      d.querySelector('.si').addEventListener('click', function () { fi('desar'); });
      d.querySelector('.no').addEventListener('click', function () { fi('sortir'); });
      d.addEventListener('cancel', function (ev) { ev.preventDefault(); fi(vEsc); });
      if (bq) bq.addEventListener('click', function () { fi(null); });
      d.addEventListener('keydown', function (ev) { ev.stopPropagation();
        if (ev.key === 'Escape') { ev.preventDefault(); if (!ev.repeat) fi(vEsc); return; }   // 2.604: Esc mantingut no compta
        if (ev.key === 'ArrowLeft' || ev.key === 'ArrowRight') { var bs = d.querySelectorAll('button'), i = Array.prototype.indexOf.call(bs, document.activeElement); bs[(i + 1) % bs.length].focus(); return; }
        var k = (ev.key || '').toLowerCase(); if (ev.ctrlKey || ev.altKey) return;   // 2.883: S = Sí, N = No
        if (k === 's' || k === 'y') { ev.preventDefault(); fi('desar'); } else if (k === 'n') { ev.preventDefault(); fi('sortir'); } });
      document.body.appendChild(d); d.showModal(); d.querySelector('.si').focus();
    });
  };
  // 2.681 (l'usuari: «els botons de sortir, si no tenen res per gravar, que surtin com un Esc»): el Sortir només pregunta si s'ha tocat alguna cosa
  //       o si hi ha un error de desar (com l'Esc, erpCanvis); sense saber-ho (fora del marc), pregunta com abans.
  window.erpCalPreguntar = function () {
    if (document.querySelector('.favis .err, .err[role=alert]')) return true;
    return typeof window.erpCanvis === 'function' ? !!window.erpCanvis() : true;
  };
  /** Documents (comandes, albarans, factures): Sortir i X sempre pregunten (Esc: escEnrere, 2.604). opc: { form, teContingut(), urlNou, potDesar }.
   *  Desar: desa i a la pantalla principal (camp sortir). Sortir: no es desa res. */
  window.erpSortidaDocument = function (opc) {
    window.__sortidaDoc = true;   // aquesta pantalla ja pregunta a la seva manera (la norma general de sota no s'hi aplica)
    window.__sortidaOpc = opc;
    window.__urlNou = opc.urlNou;  // la ✓ verde amb «No desar» hi va (document nou)
    var form = opc.form;
    function vesA(desti) { location = desti === 'nou' ? opc.urlNou : desti; }
    function surt(desti) {
      if (!opc.potDesar || !opc.teContingut()) { vesA(desti); return; }
      var q = new URLSearchParams(location.search), nou = !q.get('k') && !q.get('n');   // 2.681: com l'Esc: un document nou amb contingut sempre pregunta; un de desat, només si s'ha canviat
      if (!nou && !window.erpCalPreguntar()) { vesA(desti); return; }
      window.erpSortida().then(function (r) {
        if (r === 'desar') { var c = form.querySelector(desti === 'nou' ? 'input[name="seguent"]' : 'input[name="sortir"]'); if (c) c.value = '1'; form.submit(); }
        else if (r === 'sortir') vesA(desti);
      });
    }
    document.querySelectorAll('.finestra .feines a[href="inici.php"], .finestra .ftancar[href="inici.php"]' + (opc.totSortir ? ', .finestra .feines a.fsortir:not([href="inici.php"])' : '')).forEach(function (a) {   // 2.513: totSortir = també el Sortir que torna a una altra pantalla
      a.addEventListener('click', function (ev) { ev.preventDefault(); surt(a.getAttribute('href')); });
    });
  };

  // ---- 25/11/2026 (l'usuari): NORMA GENERAL: en sortir de qualsevol fitxa (icona Sortir o la X de la finestra) es pregunta sempre
  //      «Desar» o «Sortir sense desar». Desar = el botó de desar de la barra i, si es desa bé, a la pantalla principal.
  //      No s'aplica a les pantalles que ja pregunten (erpSortidaDocument) ni als formularis de llistats (data-llistat).
  var tSortir = +(sessionStorage.getItem('erp_sortir') || 0);
  if (tSortir && !document.body.classList.contains('marc')) {   // tornada després de desar per sortir (com a molt 30 s): si no hi ha cap error, a la pantalla principal
    sessionStorage.removeItem('erp_sortir');
    var dSortir = sessionStorage.getItem('erp_sortir_url') || 'inici.php'; sessionStorage.removeItem('erp_sortir_url');   // 2.94: on anava el Sortir
    var docS = sessionStorage.getItem('erp_sortir_doc'), araS = location.pathname.split('/').pop(); sessionStorage.removeItem('erp_sortir_doc');   // 2.604: document desat amb Esc: el servidor torna a inici.php només si s'ha desat bé
    if (Date.now() - tSortir < 30000 && !document.querySelector('.favis .err, .err[role=alert]') && (!docS || araS === 'inici.php') && araS + location.search !== dSortir) { location = dSortir; return; }
  }
  // ---- 25/11/2026 (l'usuari): NORMA GENERAL de la ✓ VERDA (Desar) a totes les pantalles: pregunta «Desar» / «No desar»
  //      i després la pantalla queda en blanc per fer una entrada nova (Sortir fa el mateix però torna al menú).
  //      Desar: si la pantalla en sap (camp «seguent») el servidor ja torna en blanc; si no, es fa aquí després de desar sense error.
  //      Ctrl+S desa directament, sense preguntar. No s'aplica a «Generar» ni a «Alta» (botons sense la classe fdesar).
  var nouDesat = null; try { nouDesat = JSON.parse(sessionStorage.getItem('erp_nou') || 'null'); } catch (x) {}
  if (nouDesat && !document.body.classList.contains('marc')) {
    sessionStorage.removeItem('erp_nou');
    if (Date.now() - (+nouDesat.t || 0) < 30000 && nouDesat.url && !document.querySelector('.favis .err, .err[role=alert]')) { location = nouDesat.url; return; }
  }
  if (DIR) pilaPosa();   // 2.604: pantalla per on s'ha passat (Esc = una enrere)
  window.addEventListener('load', function () {
    var form = document.querySelector('form#fitxa'); if (!form || form.hasAttribute('data-llistat') || form.hasAttribute('data-no-pregunta')) return;
    // on es fa l'entrada nova: el document nou, la fitxa en blanc o, a les pantalles d'un sol registre (Empresa, APPCC...), la mateixa pantalla
    var urlNou = window.__urlNou || form.dataset.urlNou || form.dataset.blanc || location.href;
    // 2.488 (l'usuari: «les pantalles que són úniques i no tenen carpetes, el botó Desar surt de la pantalla» · «comandes, albarans, factures,
    // assentaments, les que tenen un codi per entrar, es queden al codi inicial per seguir treballant»): pantalla d'un sol registre (sense
    // entrada nova, sense camp «seguent») i sense carpetes → la ✓ fa com Sortir: «Desar i sortir» / «Sortir sense desar»
    var unica = !window.__urlNou && !form.dataset.urlNou && !form.dataset.blanc && !form.querySelector('input[name="seguent"]') && !document.querySelector('.pestanyes');
    var aSortir = document.querySelector('.finestra .feines a.fsortir');
    document.querySelectorAll('.finestra .feines button.fdesar[form="fitxa"]').forEach(function (b) {
      b.addEventListener('click', function (ev) {
        if (b.dataset.directe) { delete b.dataset.directe; return; }   // Ctrl+S o la resposta «Desar»: desa com sempre
        ev.preventDefault(); ev.stopImmediatePropagation();
        if (unica && !form.hasAttribute('data-desar-directe')) {
          var desti = (aSortir && aSortir.getAttribute('href')) || 'inici.php';
          window.erpSortida(false, true).then(function (r) {
            if (r === 'sortir') { location = desti; return; }
            if (r !== 'desar') return;
            try { sessionStorage.setItem('erp_sortir', String(Date.now())); sessionStorage.setItem('erp_sortir_url', desti); } catch (x) {}
            b.dataset.directe = '1'; b.click();
          });
          return;
        }
        // 2.181 (l'usuari, Articles: «grabar sin preguntar»): data-desar-directe = la ✓ desa directament i després entrada nova
        var pregunta = form.hasAttribute('data-desar-directe') ? Promise.resolve('desar') : window.erpSortida(true);
        pregunta.then(function (r) {
          if (r === 'sortir') { location = urlNou; return; }   // No desar: entrada nova sense desar res
          if (r !== 'desar') return;                            // Esc a la pregunta: continua a la pantalla
          var s = form.querySelector('input[name="seguent"]');
          if (s) s.value = '1';
          else try { sessionStorage.setItem('erp_nou', JSON.stringify({ t: Date.now(), url: urlNou })); } catch (x) {}
          b.dataset.directe = '1'; b.click();
        });
      }, true);
    });
  });
  // 2.696 (l'usuari: «al moverte por las tiendas con la flecha de dirección, comprobar si se ha de grabar; si se ha modificado algo, grabar sí/no»):
  //       les fletxes de fitxa anterior / següent (a.fnav), si s'ha tocat alguna cosa, pregunten «Grabar» / «No grabar» (Esc = es queda aquí).
  //       Grabar: desa i, si no hi ha cap error, va a la fitxa de la fletxa. Sense canvis, hi va directe.
  window.addEventListener('load', function () {
    var form = document.querySelector('form#fitxa'); if (!form) return;
    var bDesar = document.querySelector('.finestra .feines button.fdesar[form="fitxa"]') || document.querySelector('.finestra .feines button.fb[form="fitxa"]');
    document.querySelectorAll('.finestra .feines a.fnav').forEach(function (a) {
      a.addEventListener('click', function (ev) {
        if (typeof window.erpCanvis !== 'function' || !window.erpCanvis()) return;
        ev.preventDefault(); ev.stopImmediatePropagation();
        var desti = a.getAttribute('href');
        window.erpSortida(true).then(function (r) {
          if (r === 'sortir') { location = desti; return; }
          if (r !== 'desar') return;
          try { sessionStorage.setItem('erp_sortir', String(Date.now())); sessionStorage.setItem('erp_sortir_url', desti); } catch (x) {}
          if (bDesar) { bDesar.dataset.directe = '1'; bDesar.click(); } else if (form.requestSubmit) form.requestSubmit(); else form.submit();
        });
      }, true);
    });
  });
  window.addEventListener('load', function () {
    var form = document.querySelector('form#fitxa'); if (!form || window.__sortidaDoc || form.hasAttribute('data-llistat') || form.hasAttribute('data-no-pregunta')) return;
    var bDesar = document.querySelector('.finestra .feines button.fb[form="fitxa"]');
    // 2.94 (l'usuari, NORMA GENERAL): «el Sortir fa la pregunta, l'EXIT no»: tots els Sortir (a.fsortir), vagin on vagin, i la X
    document.querySelectorAll('.finestra .feines a[href="inici.php"]:not(.fexit), .finestra .feines a.fsortir, .finestra .ftancar[href="inici.php"]').forEach(function (a) {
      if (a.querySelector('.fexit')) return;
      a.addEventListener('click', function (ev) {
        ev.preventDefault(); ev.stopImmediatePropagation();
        var desti = a.getAttribute('href') || 'inici.php';
        if (!window.erpCalPreguntar()) { location = desti; return; }   // 2.681: res per desar → surt com l'Esc
        window.erpSortida().then(function (r) {
          if (r === 'sortir') { location = desti; return; }
          if (r !== 'desar') return;
          try { sessionStorage.setItem('erp_sortir', String(Date.now())); sessionStorage.setItem('erp_sortir_url', desti); } catch (x) {}
          var s = form.querySelector('input[name="sortir"]'); if (!s) { s = document.createElement('input'); s.type = 'hidden'; s.name = 'sortir'; form.appendChild(s); } s.value = '1';
          if (bDesar) { bDesar.dataset.directe = '1'; bDesar.click(); } else if (form.requestSubmit) form.requestSubmit(); else form.submit();
        });
      }, true);
    });
  });

  // ---- 25/11/2026 (l'usuari): en entrar a un camp de NÚMERO amb el ratolí (o el dit), el valor queda seleccionat sencer,
  //      com amb Intro: el que s'escriu substitueix l'anterior. Un segon clic, ja dins, posa el cursor on es vol.
  document.addEventListener('pointerdown', function (e) {
    var i = e.target; if (i && i.matches && i.matches('input.n:not([readonly]):not([disabled])') && document.activeElement !== i) i.__selClic = true;
  }, true);
  document.addEventListener('click', function (e) {
    var i = e.target; if (i && i.__selClic) { i.__selClic = false; try { i.select(); } catch (x) {} }
  }, true);

  // ---- Demanar un valor al mig de la pantalla (com els predefinits de FACWIN). Retorna el text o null (Esc).
  window.erpDemana = function (text, perDefecte) {
    return new Promise(function (resol) {
      var d = document.createElement('dialog'); d.className = 'dpregunta';
      d.innerHTML = '<p></p><input type="text" class="demana" autocomplete="off"><div class="botons"><button type="button" class="si">' + (document.documentElement.lang === 'es' ? 'Aceptar' : "D'acord") + '</button></div>';
      d.querySelector('p').textContent = text;
      var i = d.querySelector('input'); i.value = perDefecte == null ? '' : perDefecte;
      var fet = false;
      function fi(v) { if (fet) return; fet = true; d.close(); d.remove(); resol(v); }
      d.querySelector('.si').addEventListener('click', function () { fi(i.value); });
      i.addEventListener('keydown', function (ev) { ev.stopPropagation(); if (ev.key === 'Enter') { ev.preventDefault(); fi(i.value); } });
      d.addEventListener('cancel', function (ev) { ev.preventDefault(); fi(null); });
      document.body.appendChild(d); d.showModal(); i.focus(); i.select();
    });
  };

  // ---- 2.151 (l'usuari: «la impressora a tot arreu ha d'estar activa i demana de document a document i de data a data com a filtres»):
  //      la icona Imprimir dels documents (id bimprang) obre els filtres; les dades del document actual són a #imprang (docs_imp.php fa la resta)
  (function () {
    var bir = document.getElementById('bimprang'), dir = document.getElementById('imprang'); if (!bir || !dir) return;
    var es = document.documentElement.lang === 'es', T = function (ca, e) { return es ? e : ca; };
    // 2.169 (l'usuari: «estando en un albarán o saliendo de él, en la ficha de impresión ha de estar el último que hemos visualizado; si no hemos
    // abierto ningún albarán nos pedirá el número y si hacemos Intro se rellena la fecha del día»): l'últim document vist, per tipus i pestanya
    var clauVist = 'imprang_vist_' + dir.dataset.doc;
    if (dir.dataset.vist === '1' && dir.dataset.num) { try { sessionStorage.setItem(clauVist, JSON.stringify({ ser: dir.dataset.ser || '', num: dir.dataset.num, fec: dir.dataset.fec || '' })); } catch (e) {} }
    var vist = function () { try { return JSON.parse(sessionStorage.getItem(clauVist) || 'null'); } catch (e) { return null; } };
    // ---- 2.450 (l'usuari, 06/12/2026: «esta es la pantalla de impresora, me la puedes hacer así más moderna»; «es la impresión de albaranes
    //      i impresión de comandas»): com la de FACWIN (sèries marcades, document, data, client, ordenat, viatge, ruta, format) però moderna
    var esc = function (x) { return String(x).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var llista = function (k) { try { return JSON.parse(dir.dataset[k] || '[]'); } catch (e) { return []; } };
    function obreNova() {
      var avui = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
      var com = dir.dataset.doc === 'com', v = vist(), serAct = v ? v.ser : (dir.dataset.ser || '');
      var icoLupa = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M15.5 15.5L21 21" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg>';
      var rutes = llista('rutes'), fmts = llista('formats');
      var selRuta = function (n) { return rutes.length ? '<select name="' + n + '"><option value=""></option>' + rutes.map(function (r) { return '<option value="' + esc(r[0]) + '">' + esc(r[0] + ' · ' + (r[1] || '')) + '</option>'; }).join('') + '</select>' : '<input name="' + n + '" type="number" min="0">'; };
      var selVia = function (n) { var o = '<select name="' + n + '"><option value=""></option>'; for (var i = 1; i <= 9; i++) o += '<option>' + i + '</option>'; return o + '</select>'; };
      var d = document.createElement('dialog'); d.className = 'dimpnou';
      d.innerHTML = '<form autocomplete="off">'
        + '<header><span class="ico">🖨️</span><div><b>' + (com ? T('Imprimir comandes', 'Imprimir comandas') : T('Imprimir albarans', 'Imprimir albaranes')) + '</b>'
        + '<small>' + T('Esc = tancar sense imprimir', 'Esc = cerrar sin imprimir') + '</small></div><span class="sp"></span>'
        + '<button type="button" class="x" data-m="sortir" aria-label="' + T('Tancar', 'Cerrar') + '">✕</button></header>'
        + '<div class="cos">'
        + '<section class="tot"><h4>' + T('Sèries', 'Series') + ' <button type="button" class="enll" data-m="totes">' + T('Totes', 'Todas') + '</button><button type="button" class="enll" data-m="cap">' + T('Cap', 'Ninguna') + '</button><small>' + T('cap marcada = totes', 'ninguna marcada = todas') + '</small></h4>'
        + '<div class="chips">' + llista('series').map(function (s) { return '<label class="chip"><input type="checkbox" name="sers" value="' + esc(s[0]) + '"' + (s[0] === serAct ? ' checked' : '') + '><b>' + esc(s[0]) + '</b><span>' + esc(s[1] || '') + '</span></label>'; }).join('') + '</div></section>'
        + '<section><h4>' + T('Document', 'Documento') + '</h4><div class="par"><label>' + T('Inicial', 'Inicial') + '<input name="n1" type="number" min="0"></label><label>' + T('Final', 'Final') + '<input name="n2" type="number" min="0"></label></div></section>'
        + '<section><h4>' + T('Data', 'Fecha') + '</h4><div class="par"><label>' + T('Inicial', 'Inicial') + '<input name="f1" type="date"></label><label>' + T('Final', 'Final') + '<input name="f2" type="date"></label></div></section>'
        + '<section><h4>' + T('Client', 'Cliente') + '</h4><div class="par">'
        + '<label>' + T('Inicial', 'Inicial') + '<span class="amb"><input name="c1" inputmode="numeric" data-cerca="clients" data-cerca-titol="' + T('Client', 'Cliente') + '"><button type="button" class="lupa" data-lupa="c1" title="F2">' + icoLupa + '</button></span></label>'
        + '<label>' + T('Final', 'Final') + '<span class="amb"><input name="c2" inputmode="numeric" data-cerca="clients" data-cerca-titol="' + T('Client', 'Cliente') + '"><button type="button" class="lupa" data-lupa="c2" title="F2">' + icoLupa + '</button></span></label></div></section>'
        + '<section><h4>' + T('Ordenat per', 'Ordenado por') + '</h4><div class="seg">'
        + [['vr', T('Viatge + Ruta', 'Viaje + Ruta')], ['doc', T('Document', 'Documento')], ['cod', T('Codi client', 'Código cliente')]].map(function (o, i) { return '<label><input type="radio" name="ord" value="' + o[0] + '"' + (i === 0 ? ' checked' : '') + '><span>' + o[1] + '</span></label>'; }).join('') + '</div></section>'
        + '<section><h4>' + T('Viatge', 'Viaje') + '</h4><div class="par"><label>' + T('Des de', 'Desde') + selVia('v1') + '</label><label>' + T('Al', 'Al') + selVia('v2') + '</label></div></section>'
        + '<section><h4>' + T('Ruta', 'Ruta') + '</h4><div class="par"><label>' + T('Des de', 'Desde') + selRuta('r1') + '</label><label>' + T('Al', 'Al') + selRuta('r2') + '</label></div></section>'
        + '<section class="tot"><h4>' + T('Format del document', 'Formato del documento') + '</h4><select name="f"><option value="">' + T('El de cada client (com sempre)', 'El de cada cliente (como siempre)') + '</option>'
        + fmts.map(function (f) { return '<option value="' + esc(f[0]) + '">' + esc(f[1]) + '</option>'; }).join('') + '</select></section>'
        + '</div>'
        + '<footer><small>' + T('En blanc = sense límit. Impressora = la assignada a Utilitats › Impressores.', 'En blanco = sin límite. Impresora = la asignada en Utilitats › Impressores.') + '</small><span class="sp"></span>'
        + '<button type="button" class="b" data-m="sortir">' + T('Sortir', 'Salir') + '</button>'
        + '<button type="button" class="b" data-m="pant">🖥️ ' + T('Pantalla', 'Pantalla') + '</button>'
        + '<button type="button" class="b pri" data-m="imp">🖨️ ' + T('Impressora', 'Impresora') + '</button></footer></form>';
      document.body.appendChild(d);
      var fm = d.querySelector('form');
      d.addEventListener('close', function () { d.remove(); });   // 2.165: la propera vegada torna a començar amb el document actual
      // 2.170: el document que es veu (o l'últim vist): número i data
      fm.n1.value = v ? v.num : ''; fm.n2.value = v ? v.num : ''; fm.f1.value = v ? (v.fec || '') : ''; fm.f2.value = v ? (v.fec || '') : '';
      // 2.169: Intro al número sense res → la data d'avui
      fm.n1.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Enter' || fm.n1.value.trim() !== '') return;
        ev.preventDefault(); fm.n2.value = ''; if (!fm.f1.value) fm.f1.value = avui; if (!fm.f2.value) fm.f2.value = avui; fm.f1.focus();
      });
      fm.n1.addEventListener('change', function () { if (fm.n1.value.trim() !== '' && fm.n2.value.trim() === '') fm.n2.value = fm.n1.value; });
      fm.c1.addEventListener('change', function () { if (fm.c1.value.trim() !== '' && fm.c2.value.trim() === '') fm.c2.value = fm.c1.value; });   // un sol client
      fm.v1.addEventListener('change', function () { if (fm.v1.value && !fm.v2.value) fm.v2.value = fm.v1.value; });
      fm.r1.addEventListener('change', function () { if (fm.r1.value && !fm.r2.value) fm.r2.value = fm.r1.value; });
      fm.addEventListener('submit', function (ev) { ev.preventDefault(); d.querySelector('button[data-m="pant"]').click(); });   // Intro = Pantalla
      d.addEventListener('click', function (ev) {
        var l = ev.target.closest('button[data-lupa]');
        if (l) { var inp = fm[l.dataset.lupa]; if (window.erpCercaCamp) window.erpCercaCamp(inp); return; }
        var b = ev.target.closest('button[data-m]'); if (!b) return;
        var m = b.dataset.m;
        if (m === 'sortir') { d.close(); return; }
        if (m === 'totes' || m === 'cap') { fm.querySelectorAll('input[name="sers"]').forEach(function (c) { c.checked = m === 'totes'; }); return; }
        if (!b.dataset.ok && !['n1', 'n2', 'f1', 'f2', 'c1', 'c2', 'v1', 'v2', 'r1', 'r2'].some(function (k) { return String(fm[k].value).trim() !== ''; })) {   // 2.167
          var pr = window.erpPregunta ? window.erpPregunta(T('No has posat cap número, data ni client: s\'imprimiran tots els documents (fins a 500). Continuar?', 'No has puesto ningún número, fecha ni cliente: se imprimirán todos los documentos (hasta 500). ¿Continuar?')) : Promise.resolve(confirm('?'));
          pr.then(function (si) { if (si) { b.dataset.ok = '1'; b.click(); delete b.dataset.ok; } else fm.n1.focus(); });
          return;
        }
        var q = new URLSearchParams(); q.set('doc', dir.dataset.doc);
        ['n1', 'n2', 'f1', 'f2', 'c1', 'c2', 'v1', 'v2', 'r1', 'r2', 'f'].forEach(function (k) { var x = String(fm[k].value).trim(); if (x !== '') q.set(k, x); });
        var sers = Array.prototype.map.call(fm.querySelectorAll('input[name="sers"]:checked'), function (c) { return c.value; });
        if (sers.length) q.set('sers', sers.join(','));
        q.set('ord', (fm.querySelector('input[name="ord"]:checked') || { value: 'vr' }).value);
        if (m === 'imp') q.set('imprimir', '1');
        d.close();
        if (m === 'imp' && window.F360imp && F360imp.marc && F360imp.marc('docs_imp.php?' + q.toString())) return;   // 2.153: directe
        var a = document.createElement('a'); a.href = '#'; a.dataset.pdf = 'docs_imp.php?' + q.toString(); a.dataset.titol = com ? T('Imprimir comandes', 'Imprimir comandas') : T('Imprimir albarans', 'Imprimir albaranes'); document.body.appendChild(a); a.click(); a.remove();
      });
      d.showModal(); fm.n1.focus(); if (fm.n1.value) fm.n1.select();
    }
    bir.addEventListener('click', function () {
      if (dir.dataset.doc === 'alb' || dir.dataset.doc === 'com') { obreNova(); return; }
      var d = document.getElementById('dimprang'), avui = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
      if (!d) {
        d = document.createElement('dialog'); d.id = 'dimprang'; d.className = 'dcerca';
        d.innerHTML = '<div class="ftitol"><b>' + T('Imprimir documents', 'Imprimir documentos') + '</b><span class="sp"></span><form method="dialog"><button class="ftancar" aria-label="Tancar"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></button></form></div>'
          + '<form class="dcos" id="fimprang" autocomplete="off" style="display:grid;grid-template-columns:auto auto auto auto;gap:8px 10px;align-items:center;padding:14px 18px">'
          + '<span>' + T('Sèrie', 'Serie') + '</span><select name="ser" style="grid-column:2/-1;max-width:260px"><option value="">' + T('Totes les sèries', 'Todas las series') + '</option>'
          + (function () { var o = ''; try { JSON.parse(dir.dataset.series || '[]').forEach(function (s) { var e = function (x) { return String(x).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
              o += '<option value="' + e(s[0]) + '">' + e(s[1] || s[0]) + '</option>'; /* (l'usuari) el nom de la sèrie, com al document */ }); } catch (x) {} return o; })() + '</select>'
          + '<span>' + T('Del document', 'Del documento') + '</span><input name="n1" type="number" min="0" style="width:10ch"><span>' + T('al', 'al') + '</span><input name="n2" type="number" min="0" style="width:10ch">'
          + '<span>' + T('De data', 'De fecha') + '</span><input name="f1" type="date"><span>' + T('a', 'a') + '</span><input name="f2" type="date">'
          + '<span style="grid-column:1/-1;color:#666;font-size:12px">' + T('En blanc = sense límit. Impressora = surt per la impressora assignada (Utilitats › Impressores).', 'En blanco = sin límite. Impresora = sale por la impresora asignada (Utilitats › Impressores).') + '</span>'
          + '<span style="grid-column:1/-1;display:flex;gap:8px;justify-content:flex-end"><button type="button" class="btn sec" data-m="pant">' + T('Pantalla', 'Pantalla') + '</button><button type="button" class="btn" data-m="imp">🖨️ ' + T('Impressora', 'Impresora') + '</button></span></form>';
        document.body.appendChild(d);
        // 2.165 (l'usuari: «cuando salimos de impresora se han de dejar los números inicializados para la próxima, que no queden en memoria»):
        // en tancar-se (Imprimir, Pantalla, X o Esc) la finestra s'esborra; la propera vegada es torna a fer amb els valors del document actual
        d.addEventListener('close', function () { d.remove(); });
        // 2.169: Intro al número del document sense escriure res → la data d'avui a «De data» i «a» (es pot canviar o deixar)
        var fm0 = d.querySelector('form.dcos');
        fm0.n1.addEventListener('keydown', function (ev) {
          if (ev.key !== 'Enter' || fm0.n1.value.trim() !== '') return;
          ev.preventDefault(); fm0.n2.value = '';
          if (!fm0.f1.value) fm0.f1.value = avui; if (!fm0.f2.value) fm0.f2.value = avui;
          fm0.f1.focus();
        });
        fm0.n1.addEventListener('change', function () { if (fm0.n1.value.trim() !== '' && fm0.n2.value.trim() === '') fm0.n2.value = fm0.n1.value; });   // un sol document: «al» = el mateix
        d.querySelector('form.dcos').addEventListener('submit', function (ev) { ev.preventDefault(); d.querySelector('button[data-m="pant"]').click(); });   // Intro = Pantalla
        d.addEventListener('click', function (ev) {
          var b = ev.target.closest('button[data-m]'); if (!b) return;
          var fmx = d.querySelector('form.dcos');
          if (!b.dataset.ok && !['n1', 'n2', 'f1', 'f2'].some(function (k) { return String(fmx[k].value).trim() !== ''; })) {   // 2.167: tot en blanc → es pregunta
            var pr = window.erpPregunta ? window.erpPregunta(T('No has posat cap número ni data: s\'imprimiran tots els documents de l\'exercici (fins a 500). Continuar?', 'No has puesto ningún número ni fecha: se imprimirán todos los documentos del ejercicio (hasta 500). ¿Continuar?')) : Promise.resolve(confirm('?'));
            pr.then(function (si) { if (si) { b.dataset.ok = '1'; b.click(); delete b.dataset.ok; } else fmx.n1.focus(); });
            return;
          }
          var f = new FormData(fmx), q = new URLSearchParams(); q.set('doc', dir.dataset.doc);
          f.forEach(function (v, k) { if (String(v).trim() !== '') q.set(k, String(v).trim()); });
          if (b.dataset.m === 'imp') q.set('imprimir', '1');
          d.close();
          if (b.dataset.m === 'imp' && window.F360imp && F360imp.marc && F360imp.marc('docs_imp.php?' + q.toString())) return;   // 2.153: directe, sense passar per la pantalla
          var a = document.createElement('a'); a.href = '#'; a.dataset.pdf = 'docs_imp.php?' + q.toString(); a.dataset.titol = T('Imprimir documents', 'Imprimir documentos'); document.body.appendChild(a); a.click(); a.remove();
        });
      }
      var fm = d.querySelector('form.dcos');
      // 2.169: el document que es veu o l'últim que s'ha vist (només el número; les dates en blanc); si no se n'ha vist cap, tot en blanc
      var v = vist();
      // 2.170 (l'usuari: «cuando estamos en un albarán y mandamos imprimir, se rellena tanto el número como las fechas»)
      fm.ser.value = v ? v.ser : (dir.dataset.ser || ''); fm.n1.value = v ? v.num : ''; fm.n2.value = v ? v.num : ''; fm.f1.value = v ? (v.fec || '') : ''; fm.f2.value = v ? (v.fec || '') : '';
      d.showModal(); fm.n1.focus(); if (fm.n1.value) fm.n1.select();
    });
  })();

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
        // 2.604: Esc amb el focus dins del llistat també tanca el visor (els PDF del navegador no deixen llegir la tecla)
        d.querySelector('iframe').addEventListener('load', function () { try { var w = this.contentWindow; if (w.erpEsc === undefined) w.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && !ev.repeat && !ev.defaultPrevented && !w.document.querySelector('dialog[open]')) { ev.preventDefault(); d.close(); } }); } catch (e) {} });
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

  // ---- Llistats: Impressora / Pantalla / E-mail amb els filtres del formulari (form#fitxa[data-llistat]) ----
  var fl = document.querySelector('form[data-llistat]');
  // 2.684 (l'usuari: «es pot posar la mida de la lletra amb cada llistat, posa el número que té i si el podem fer més gros»): a cada pantalla de llistat,
  //      «Mida de lletra» amb el número de sempre (8,6); es recorda per a cada llistat en aquest aparell; va al llistat com ?lletra= (inc/llistat.php)
  if (fl && !fl.elements.lletra) {
    var esL = document.documentElement.lang === 'es', clauL = 'erp_lletra_' + location.pathname.replace(/^.*\//, '') + location.search.replace(/[?&](nou|k)=[^&]*/g, '');
    var lb = document.createElement('label'); lb.className = 'c llletra'; lb.style.cssText = 'display:flex;align-items:center;gap:8px;margin-top:10px';
    lb.innerHTML = '<span>' + (esL ? 'Tamaño de letra' : 'Mida de lletra') + '</span><input type="number" name="lletra" min="6" max="20" step="0.5" value="8.6" style="width:7ch" class="n"><small>' + (esL ? 'normal: 8,6' : 'normal: 8,6') + '</small>';
    var col = fl.querySelector('.col') || fl; col.appendChild(lb);
    var il = lb.querySelector('input'); try { var gl = localStorage.getItem(clauL); if (gl) il.value = gl; } catch (e) {}
    il.addEventListener('change', function () { var v = parseFloat(String(il.value).replace(',', '.')); if (!(v >= 6 && v <= 20)) v = 8.6; il.value = v; try { if (v === 8.6) localStorage.removeItem(clauL); else localStorage.setItem(clauL, String(v)); } catch (e) {} });
  }
  // 2.871 (l'usuari: «en los listados debajo de la fecha se ha de poner el nombre de los filtros que lleva»): el que s'ha triat al formulari
  //      (botigues marcades, torn, sèrie, grups, opcions…), en text, va al llistat com &_filt= (inc/llistat.php el posa sota la capçalera)
  var filtresLl = function (f) {
    var net = function (s) { return String(s || '').replace(/\s+/g, ' ').trim(); }, parts = [], grups = {};
    Array.prototype.forEach.call(f.elements, function (el) {
      if (!el.name || el.disabled || /^(lletra|des|fin|csrf|_filt)$/.test(el.name) || el.type === 'hidden' || el.type === 'date' || el.type === 'button' || el.type === 'submit') return;
      var lab = el.closest('label'), nom = '';
      if (lab) { var sp = lab.querySelector('span'); nom = net(sp ? sp.textContent : ''); }
      if (el.type === 'checkbox' || el.type === 'radio') {
        if (!el.checked) return;
        var tr = el.closest('tr');
        if (tr) {   // llista de botigues, grups... amb casella: el text de la fila, agrupat pel títol de la taula
          var th = tr.closest('table') && tr.closest('table').querySelector('thead th:last-child'), g = net(th ? th.textContent : el.name);
          (grups[g] = grups[g] || []).push(net(tr.textContent)); return;
        }
        var tx = net(lab ? lab.textContent : el.value); if (tx) parts.push(tx); return;
      }
      if (el.tagName === 'SELECT') { if (el.selectedIndex <= 0) return; parts.push((nom ? nom + ': ' : '') + net(el.options[el.selectedIndex].textContent)); return; }
      var v = net(el.value); if (v === '') return; parts.push((nom ? nom + ': ' : '') + v);
    });
    Object.keys(grups).forEach(function (g) { parts.push(g + ': ' + grups[g].join(', ')); });
    return parts.join(' · ').slice(0, 400);
  };
  if (fl) {
    var obreLl = function (extra) {
      var url = fl.dataset.llistat + '?' + new URLSearchParams(new FormData(fl)).toString() + '&_filt=' + encodeURIComponent(filtresLl(fl)) + (extra || '');
      if (extra === '&imprimir=1' && window.F360imp && F360imp.marc && F360imp.marc(url)) return;   // 2.153: Impressora = directe, sense passar per la pantalla
      var a = document.createElement('a'); a.href = '#'; a.dataset.pdf = url; a.dataset.titol = document.title; document.body.appendChild(a); a.click(); a.remove();
    };
    var bb;
    if ((bb = document.getElementById('bpant'))) bb.addEventListener('click', function () { obreLl(''); });
    if ((bb = document.getElementById('bimp'))) bb.addEventListener('click', function () { obreLl('&imprimir=1'); });
    // E-mail: s'obre el llistat a pantalla amb la casella del correu, així es veu el que s'envia
    if ((bb = document.getElementById('bmail'))) bb.addEventListener('click', function () { obreLl('&mail=1'); });
    // 2.585 (l'usuari: «el Excel tendría que ser guardar y elegir qué formato quieres»): un sol botó que pregunta PDF, Excel o CSV
    if ((bb = document.getElementById('bgua'))) bb.addEventListener('click', function () {
      var es = document.documentElement.lang === 'es', d = document.createElement('dialog');
      d.setAttribute('style', 'border:1px solid #888;border-radius:10px;padding:18px 22px;font:16px system-ui,Arial,sans-serif;color:#000;background:#fff');
      d.innerHTML = '<p style="margin:0 0 14px;font-weight:700">💾 ' + (es ? '¿En qué formato lo quieres guardar?' : 'En quin format el vols guardar?') + '</p><div style="display:flex;gap:10px">'
        + [['pdf', '📄', 'PDF'], ['excel', '📊', 'Excel'], ['csv', '🧾', 'CSV']].map(function (f) { return '<button type="button" data-f="' + f[0] + '" style="font:700 16px Arial;color:#000;background:#fbf5ea;border:1px solid #c9a46b;border-radius:8px;padding:12px 22px;cursor:pointer"><span style="display:block;font-size:28px">' + f[1] + '</span>' + f[2] + '</button>'; }).join('')
        + '</div><div style="text-align:right;margin-top:14px"><button type="button" data-f="" style="font:15px Arial;color:#000;padding:6px 14px;cursor:pointer">' + (es ? 'Cancelar' : 'Cancel·lar') + '</button></div>';
      d.addEventListener('close', function () { d.remove(); });
      d.addEventListener('click', function (ev) { var b = ev.target.closest('button[data-f]'); if (!b) return; var f = b.dataset.f; d.close(); if (!f) return;
        var u = fl.dataset.llistat + '?' + new URLSearchParams(new FormData(fl)).toString() + '&_filt=' + encodeURIComponent(filtresLl(fl)); F360imp.desa(document.title.replace(/ - Oficina$/, ''), f === 'excel' ? 'xlsx' : f, f === 'pdf' ? { pag: u } : { url: u + '&' + f + '=1' }); });
      document.body.appendChild(d); d.showModal();
    });
    document.addEventListener('keydown', function (ev) { if ((ev.ctrlKey || ev.metaKey) && /^[sp]$/i.test(ev.key) && !document.querySelector('dialog[open]')) { ev.preventDefault(); obreLl(ev.key.toLowerCase() === 'p' ? '&imprimir=1' : ''); } });
  }

  // Finestra de cerca (lupa de la barra o F2), com FACWIN: la cerca no ocupa la pantalla fins que la demanes
  var dcerca = document.getElementById('dcerca'), bcerca = document.getElementById('bcerca');
  function obrirCerca() { if (!dcerca || dcerca.open) return;
    if (dcerca.dataset.doc && window.erpCercaDocs && !document.querySelector('dialog.dcopia[open]')) { window.erpCercaDocs(dcerca.dataset.doc, cerca ? cerca.dataset.url : '', dcerca.getAttribute('aria-label') || ''); return; }   // 2.878
    dcerca.showModal(); if (cerca) { cerca.focus(); cerca.select(); } }
  if (bcerca) bcerca.addEventListener('click', obrirCerca);
  if (dcerca) dcerca.addEventListener('click', function (ev) { if (ev.target === dcerca) dcerca.close(); });   // clic fora: tanca

  // ---- F2 dins d'un camp amb data-cerca (client, article...): obre la cerca d'AQUELL camp i, en triar, hi posa el codi (com FACWIN).
  //      F2 fora d'aquests camps: la cerca de la pantalla (lupa).
  var dcamp = null, campDesti = null;
  // opc (opcional): { tipus, titol, extra } — una altra cerca per al mateix camp (p. ex. articles del proveïdor); extra = paràmetres '&prov=..'
  function cercaCamp(input, opc) {
    opc = opc || {};
    var tipus = opc.tipus || input.dataset.cerca;
    if (!dcamp) {
      dcamp = document.createElement('dialog'); dcamp.className = 'dcerca ample'; dcamp.id = 'dcamp';
      dcamp.innerHTML = '<div class="ftitol"><b></b><span class="sp"></span><form method="dialog"><button class="ftancar" aria-label="Tancar"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></button></form></div>'
        + '<div class="dcos"><div class="cinfo" hidden></div><input type="search" autocomplete="off"><ul class="resultats cols" role="listbox"></ul></div>';
      document.body.appendChild(dcamp);
      var inp = dcamp.querySelector('input'), ul = dcamp.querySelector('ul'), temp = null, sel = -1, ultim = null;
      function triar(c) {
        dcamp.close();
        if (!campDesti) return;
        campDesti.value = c;
        campDesti.dispatchEvent(new Event('input', { bubbles: true }));
        campDesti.dispatchEvent(new Event('change', { bubbles: true }));
        campDesti.focus();
      }
      function pintar(files) {
        ul.innerHTML = ''; sel = -1;
        files.forEach(function (f) {
          // una fila per resultat, en columnes: codi | nom | la resta (com les reixes de FACWIN)
          var li = document.createElement('li'), a = document.createElement('a'); a.href = '#'; a.dataset.c = f.c;
          var c1 = document.createElement('span'); c1.className = 'rc'; c1.textContent = f.c;
          var c2 = document.createElement('span'); c2.textContent = f.r || f.n || '';
          var s = document.createElement('small'); s.textContent = [f.n && f.n !== f.r ? f.n : '', f.p || '', f.t || '', f.b && String(f.b) !== String(f.c) ? f.b : ''].filter(Boolean).join(' · ');
          s.title = s.textContent; a.appendChild(c1); a.appendChild(c2); a.appendChild(s);
          li.appendChild(a); ul.appendChild(li);
        });
        if (!files.length) { var li = document.createElement('li'); li.className = 'mut'; li.textContent = '—'; ul.appendChild(li); }
      }
      function cercar() {
        var q = inp.value.trim(), k = dcamp.dataset.tipus + '|' + (dcamp.dataset.extra || '') + '|' + q; if (k === ultim) return; ultim = k;
        fetch('api.php?f=' + encodeURIComponent(dcamp.dataset.tipus) + (dcamp.dataset.extra || '') + '&q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
          .then(function (r) { return r.json(); }).then(function (d) { if (q === inp.value.trim()) pintar(d.files || []); }).catch(function () {});
      }
      inp.addEventListener('input', function () { clearTimeout(temp); temp = setTimeout(cercar, 180); });
      inp.addEventListener('keydown', function (ev) {
        var ll = ul.querySelectorAll('a'); if (!ll.length) return;
        if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
          ev.preventDefault(); if (sel >= 0) ll[sel].classList.remove('sel');
          sel = (sel + (ev.key === 'ArrowDown' ? 1 : -1) + ll.length) % ll.length; ll[sel].classList.add('sel'); ll[sel].scrollIntoView({ block: 'nearest' });
        } else if (ev.key === 'Enter') { ev.preventDefault(); ev.stopPropagation(); triar(ll[sel >= 0 ? sel : 0].dataset.c); }
      });
      ul.addEventListener('click', function (ev) { var a = ev.target.closest('a'); if (a) { ev.preventDefault(); triar(a.dataset.c); } });
      dcamp.addEventListener('click', function (ev) { if (ev.target === dcamp) dcamp.close(); });
      dcamp.addEventListener('close', function () { if (campDesti && document.activeElement !== campDesti) campDesti.focus(); });
      dcamp._cercar = function () { ultim = null; cercar(); };
    }
    campDesti = input;
    dcamp.dataset.tipus = tipus; dcamp.dataset.extra = opc.extra || input.dataset.cercaExtra || '';   // data-cerca-extra: filtres fixos del camp (p. ex. &venda=1)
    dcamp.querySelector('b').textContent = opc.titol || input.dataset.cercaTitol || (document.documentElement.lang === 'es' ? 'Buscar' : 'Cercar');
    // 2.649 (l'usuari: «al fer el F2, a dalt s'ha de veure les dades que tenim de l'article: caixes, envasos, nom, preu, tota la informació de la línia»):
    // a dalt de la cerca, el que se sap de la línia (opc.info, window.erpCercaInfo(input) de la pantalla o data-cerca-info del camp): [[etiqueta, valor], ...]
    var info = opc.info || (window.erpCercaInfo ? window.erpCercaInfo(input) : null);
    if (!info && input.dataset.cercaInfo) { try { info = JSON.parse(input.dataset.cercaInfo); } catch (e) { info = null; } }
    var ci = dcamp.querySelector('.cinfo'); ci.innerHTML = '';
    (info || []).forEach(function (p) { if (p[1] === '' || p[1] == null) return; var s = document.createElement('span'), b = document.createElement('b'); b.textContent = p[0] + ': '; s.appendChild(b); s.appendChild(document.createTextNode(String(p[1]))); ci.appendChild(s); });
    ci.hidden = !ci.childNodes.length;
    var i = dcamp.querySelector('input'); i.value = opc.q || '';   // 2.374: text inicial de la cerca (p. ex. la descripció del proveïdor)
    dcamp.showModal(); i.focus(); dcamp._cercar();
  }
  window.erpCercaCamp = cercaCamp;
  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'F2') return;
    var a = document.activeElement;
    if (a && a.dataset && a.dataset.cerca && !a.readOnly && !a.disabled) { ev.preventDefault(); cercaCamp(a); return; }
    if (dcerca) { ev.preventDefault(); obrirCerca(); return; }
    // 2.531: sense lupa a la barra, F2 ho fa tot: Cobraments / Pagaments (bbusca) i, amb el cursor al menú, la pantalla oberta
    var bb = document.getElementById('bbusca'); if (bb) { ev.preventDefault(); if (!document.querySelector('dialog[open]')) bb.click(); return; }
    var dp = docPantalla(); if (dp && dp !== document) { ev.preventDefault(); fr.contentWindow.focus(); dp.dispatchEvent(new fr.contentWindow.KeyboardEvent('keydown', { key: 'F2', bubbles: true, cancelable: true })); }
  });

  // ---- Pantalla completa (botón de la barra de título). Instalada como aplicación ya no hace falta y el botón se esconde ----
  var pc = document.getElementById('pcompleta');
  if (pc) {
    var instalada = window.matchMedia && (matchMedia('(display-mode: standalone)').matches || matchMedia('(display-mode: fullscreen)').matches);
    if (instalada || !document.documentElement.requestFullscreen) pc.hidden = true;
    pc.addEventListener('click', function () {
      // 25/11/2026: si se'n surt amb el botó, ja no s'hi torna sola al tocar (fins que es torni a prémer)
      if (document.fullscreenElement) { try { sessionStorage.setItem('erp_nofs', '1'); } catch (e) {} document.exitFullscreen().catch(function () {}); }
      else { try { sessionStorage.removeItem('erp_nofs'); } catch (e) {} document.documentElement.requestFullscreen({ navigationUI: 'hide' }).catch(function () {}); }
    });
    // En pantalla completa l'Esc el fan servir les pantalles (com FACWIN: desar/sortir del document), no el navegador per reduir-la.
    // Keyboard Lock (Chrome/Edge): Esc curt arriba a la pàgina; per sortir de la pantalla completa, mantenir Esc premut o el botó.
    document.addEventListener('fullscreenchange', function () {
      pc.textContent = document.fullscreenElement ? 'Sortir de pantalla completa' : 'Pantalla completa';
      try { if (navigator.keyboard && navigator.keyboard.lock) { if (document.fullscreenElement) navigator.keyboard.lock(['Escape']).catch(function () {}); else navigator.keyboard.unlock(); } } catch (e) {}
    });
  }

  // ---- X de dalt a la dreta: tanca la sessió i, si el navegador ho deixa, la finestra; si no, torna a l'entrada ----
  var tancar = document.getElementById('tancar');
  // 25/11/2026 (l'usuari): a l'Oficina, en sortir es pregunta qui surt (salir.php); per això ja no es tanca la sessió d'amagat
  if (tancar) tancar.addEventListener('click', function (ev) {
    ev.preventDefault();
    try { top.__deixaSortir(); } catch (e) {}
    try { top.location.href = tancar.getAttribute('href') || 'salir.php'; } catch (e) { location.href = 'salir.php'; }
  });

  // ---- Claus (1.40): caselles de text amb els caràcters tapats (class="pwd"), perquè el navegador no demani desar la contrasenya.
  //      Si el navegador no les sap tapar (algun Firefox antic), tornen a ser de contrasenya normals.
  if (!(window.CSS && CSS.supports && (CSS.supports('-webkit-text-security', 'disc') || CSS.supports('text-security', 'disc'))))
    document.querySelectorAll('input.pwd').forEach(function (i) { i.type = 'password'; });
  // ---- Ull al costat de cada contrasenya: mantenint-lo premut (o tocant-lo) es veu el que s'ha escrit
  document.querySelectorAll('input[type=password], input.pwd').forEach(function (i) {
    var b = document.createElement('button'); b.type = 'button'; b.className = 'ull'; b.tabIndex = -1; b.textContent = '👁';
    b.title = document.documentElement.lang === 'es' ? 'Ver lo escrito' : 'Veure el que has escrit';
    b.addEventListener('click', function (ev) {
      // 2.761 (14/12/2026, l'usuari: «no funciona» veure la clau de l'FTP): casella buida amb data-veure (clau desada) → el mateix que el botó dret: llave maestra i es veu la desada
      if (i.value === '' && i.hasAttribute('data-veure') && window.erpVeureClau) { var rc = b.getBoundingClientRect(); window.erpVeureClau(i, rc.left, rc.bottom + 4); return; }
      var veu = i.type === 'password' || (i.classList.contains('pwd') && !i.classList.contains('vist'));
      if (i.classList.contains('pwd') && i.type !== 'password') i.classList.toggle('vist', veu); else i.type = veu ? 'text' : 'password';
      b.classList.toggle('on', veu); i.focus(); });
    i.insertAdjacentElement('afterend', b);
  });
  // 2.717 (13/12/2026, l'usuari: «ponerme encima de una contraseña, botón derecho, clave maestra, y que se vea»): botó dret sobre una
  // contrasenya → demana la llave maestra → es veu 20 segons. Si la casella és buida i té data-veure (p. ex. «ftp»), surt la desada.
  (function () {
    // 2.761: el csrf del formulari o, si la pantalla no en té (p. ex. Connexió FTP), el de la capçalera
    var csrf = document.querySelector('input[name=csrf]') || (function () { var m = document.querySelector('meta[name=csrf]'); return m ? { value: m.content } : null; })(); if (!csrf) return;   // sense sessió (entrada): res
    var box = null, cur = null, tm = null;
    function tanca() { if (box) { box.remove(); box = null; } }
    function mostra(i) {
      i.classList.add('vist'); if (i.type === 'password') i.type = 'text';
      clearTimeout(tm); tm = setTimeout(function () { i.classList.remove('vist'); }, 20000);
    }
    function obre(i, x, y) {
      tanca(); cur = i;
      box = document.createElement('div');
      box.style.cssText = 'position:fixed;z-index:99999;background:#fff;border:2px solid #333;border-radius:8px;padding:10px;box-shadow:0 4px 16px #0006;font:600 16px system-ui;color:#000;display:flex;flex-direction:column;gap:8px';
      box.style.left = Math.min(x, innerWidth - 300) + 'px'; box.style.top = Math.min(y, innerHeight - 140) + 'px';
      box.innerHTML = '<span>Llave maestra per veure la clau</span><input type="text" class="pwd" autocomplete="off" data-lpignore="true" data-1p-ignore style="font-size:18px;padding:4px;width:260px">'
        + '<div style="display:flex;gap:8px"><button type="button" data-v style="flex:1;font:800 16px system-ui;color:#000;padding:6px">Veure</button><button type="button" data-x style="font:800 16px system-ui;color:#000;padding:6px 12px">✖</button></div><b data-e style="color:#c00"></b>';
      document.body.appendChild(box);
      var m = box.querySelector('input'), e = box.querySelector('[data-e]');
      function veure() {
        var fd = new FormData(); fd.append('mestra', m.value); fd.append('que', cur.getAttribute('data-veure') || ''); fd.append('csrf', csrf.value);
        fetch('veure_clau.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
          m.value = '';
          if (!j.ok) { e.textContent = j.error || 'No.'; m.focus(); return; }
          if (cur.value === '' && j.clau) cur.value = j.clau;
          if (cur.value === '') { e.textContent = 'No hi ha cap clau desada.'; return; }
          tanca(); mostra(cur);
        }).catch(function () { e.textContent = 'No s\'ha pogut comprovar.'; });
      }
      box.querySelector('[data-v]').onclick = veure; box.querySelector('[data-x]').onclick = tanca;
      m.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); ev.stopPropagation(); veure(); } if (ev.key === 'Escape') { ev.stopPropagation(); tanca(); } });
      setTimeout(function () { m.focus(); }, 0);
    }
    window.erpVeureClau = obre;   // 2.761: també des de l'ull
    document.addEventListener('contextmenu', function (ev) {
      var i = ev.target && ev.target.closest && ev.target.closest('input.pwd, input[type=password]');
      if (!i || (box && box.contains(i))) return;
      ev.preventDefault(); obre(i, ev.clientX, ev.clientY);
    });
  })();

  // ---- Rejilles editables (table.rej-ed, com les DBGrid de FACWIN): en escriure a l'última línia se n'afegeix una altra en blanc;
  //      la casella d'esborrar ratlla la línia; en un codi amb data-cerca (proveïdor, article) surt el nom a la casella .nomref de la fila.
  document.querySelectorAll('table.rej-ed').forEach(function (t) {
    var tb = t.tBodies[0]; if (!tb) return;
    var seg = 0;
    tb.querySelectorAll('[name]').forEach(function (e) { var m = /\[(\d+)\]/.exec(e.name); if (m) seg = Math.max(seg, +m[1] + 1); });
    function nova() {
      var u = tb.rows[tb.rows.length - 1]; if (!u) return;
      var c = u.cloneNode(true), i = seg++;
      c.classList.remove('esb');
      c.querySelectorAll('[name]').forEach(function (e) {
        e.name = e.name.replace(/\[\d+\]/, '[' + i + ']');
        if (e.type === 'checkbox' || e.type === 'radio') e.checked = false; else if (e.tagName === 'SELECT') e.selectedIndex = 0; else e.value = '';
      });
      c.querySelectorAll('td.nomref, td.ro').forEach(function (e) { e.textContent = ''; });
      c.querySelectorAll('input[name$="[x]"]').forEach(function (e) { var l = e.closest('label'); (l || e).remove(); });
      tb.appendChild(c);
    }
    function mira(ev) {
      var e = ev.target, tr = e.closest && e.closest('tr'); if (!tr || tr.parentNode !== tb) return;
      if (/\[x\]$/.test(e.name || '')) { tr.classList.toggle('esb', e.checked); return; }
      if (tr === tb.rows[tb.rows.length - 1] && e.value !== '') nova();
    }
    tb.addEventListener('input', mira); tb.addEventListener('change', mira);
    tb.addEventListener('change', function (ev) {
      var e = ev.target; if (!e.dataset || !e.dataset.cerca) return;
      var td = e.closest('tr').querySelector('td.nomref'); if (!td) return;
      var v = e.value.trim(); if (!/^\d+$/.test(v)) { td.textContent = ''; return; }
      fetch('api.php?f=' + encodeURIComponent(e.dataset.cerca) + '&q=' + encodeURIComponent(v), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); }).then(function (d) {
          var x = (d.files || []).filter(function (f) { return String(f.c) === v; })[0];
          td.textContent = x ? (x.r || x.n || '') : (document.documentElement.lang === 'es' ? '(no existe)' : '(no existeix)');
        }).catch(function () {});
    });
  });

  // ---- Fitxa en blanc (data-buida): es veuen tots els camps buits, però només es pot escriure el codi
  (function () {
    var f = document.querySelector('form#fitxa[data-buida]'); if (!f) return;
    f.querySelectorAll('input, select, textarea').forEach(function (e) { if (e.id !== 'codi' && e.type !== 'hidden') e.disabled = true; });
    var c = document.getElementById('codi'); if (c) c.focus();
  })();

  // ---- 1.64 (l'usuari): NORMA GENERAL dels camps de SUBCOMPTA: l'asterisc s'omple amb zeros fins als dígits de la subcompta
  //      (57*1 → 570000001 amb 9 dígits). Es fa abans que la pantalla miri el camp (change / Enter / Tab, en captura) i en desar.
  var SUBL = parseInt(document.body.dataset.subl, 10) || 9;
  var CAMPS_SUBCTA = 'input[data-cerca="subctes"],input[data-subcta],input[name="art_cta"],input[name="g_ctd"],input[name="g_par"],input[name="em_cta"],input[name="tq_em_cta"]';
  function ompleSubcta(i) {
    if (!i || i.readOnly || !i.matches || !i.matches(CAMPS_SUBCTA)) return;
    // 25/11/2026 (l'usuari): també amb el «+» al mig (57+1 → 570000001), com FACWIN; el «+» només si als dos costats hi ha xifres
    var v = i.value.trim(), p = v.indexOf('*');
    if (p < 0 && /^\d+\+\d*$/.test(v)) { p = v.indexOf('+'); v = v.replace('+', '*'); }
    if (p < 0) return;
    var a = v.slice(0, p).replace(/\*/g, ''), b = v.slice(p + 1).replace(/\*/g, '');
    var nou = a + '0'.repeat(Math.max(0, SUBL - a.length - b.length)) + b;
    if (nou !== i.value) { i.value = nou; i.dispatchEvent(new Event('input', { bubbles: true })); }
  }
  document.addEventListener('change', function (ev) { ompleSubcta(ev.target); }, true);
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === 'Tab') ompleSubcta(ev.target); }, true);
  document.addEventListener('submit', function (ev) { if (ev.target.querySelectorAll) ev.target.querySelectorAll('input').forEach(ompleSubcta); }, true);

  // ---- Reloj de la barra de estado ----
  var hora = document.getElementById('hora');
  if (hora) setInterval(function () { var d = new Date(); hora.textContent = d.getHours() + ':' + String(d.getMinutes()).padStart(2, '0') + ':' + String(d.getSeconds()).padStart(2, '0'); }, 1000);
})();

// ---- 2.355 (03/12/2026, l'usuari: «per esborrar alguna cosa cal la clau mestra» → «sí, a totes»): abans d'enviar res que esborri
//      (botó Esborrar, línia de graella marcada ✖, imatge, document...) es demana la llave maestra. Va al camp mestra_esb (formularis)
//      o a la capçalera X-Mestra (fetch). El servidor la torna a comprovar (inc/app.php, esborrar_amb_mestra).
(function () {
  var ACC = /^(esb|borrar|eliminar)/i, KEYS = ['util', 'accio', 'acc', 'a', 'doc_accio', 'f'];
  var ple = function (v) { return typeof v === 'string' && v !== '' && v !== '0'; };
  // 2.356: articles, clients, proveïdors, factures i albarans s'esborren amb la contrasenya de qui ho fa (sense llave maestra)
  var SENSE = ['articles.php', 'clients.php', 'proveidors.php'];   // 2.523: factures i albarans també la demanen (norma 2.513)
  var nomUrl = function (u) { try { return new URL(u || location.href, location.href).pathname.split('/').pop(); } catch (e) { return ''; } };
  function esborra(parells, url) {
    if (SENSE.indexOf(nomUrl(url)) >= 0) return false;
    var jaClau = false, si = false;
    parells.forEach(function (p) {
      var n = p[0], v = typeof p[1] === 'string' ? p[1] : '';
      if ((n === 'clau' || n === 'esb_mestra' || n === 'mestra_esb') && v.trim() !== '') jaClau = true;
      if ((n === 'esborrar' || n === 'esborrar_tot') && ple(v)) si = true;
      if (/^(esb|treure)\[/.test(n) && ple(v)) si = true;
      if (KEYS.indexOf(n) >= 0 && ACC.test(v)) si = true;
      if (/^[^\[]+\[[^\]]*\]\[x\]$/.test(n) && v === '1') si = true;
    });
    if (url) { try { var f = new URL(url, location.href).searchParams; KEYS.forEach(function (k) { if (ACC.test(f.get(k) || '')) si = true; }); } catch (e) {} }
    return si && !jaClau;
  }
  function parellsDe(body) {
    var o = [];
    try {
      if (!body) return o;
      if (body instanceof FormData || body instanceof URLSearchParams) { body.forEach(function (v, k) { o.push([k, typeof v === 'string' ? v : '']); }); return o; }
      if (typeof body === 'string') {
        var s = body.trim();
        if (s.charAt(0) === '{') { var j = JSON.parse(s); Object.keys(j).forEach(function (k) { var v = j[k]; if (Array.isArray(v)) v.forEach(function (x) { o.push([k + '[]', String(x)]); }); else if (v !== null && typeof v !== 'object') o.push([k, String(v)]); }); }
        else new URLSearchParams(s).forEach(function (v, k) { o.push([k, v]); });
      }
    } catch (e) {}
    return o;
  }
  // la finestra de la llave maestra (promesa: el text, o null si cancel·la)
  window.erpMestra = function () {
    return new Promise(function (resol) {   // 2.513 (l'usuari): es demana la contrasenya de l'operador (la llave maestra també val)
      var es = document.documentElement.lang === 'es';
      var d = document.createElement('dialog'); d.className = 'dpregunta';
      d.innerHTML = '<p></p><p><input type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:22ch;font-size:18px;padding:6px"></p><div class="botons"><button type="button" class="si"></button><button type="button" class="no sec"></button></div>';
      d.querySelector('p').textContent = es ? 'Para borrar, escribe tu contraseña.' : 'Per esborrar, escriu la teva contrasenya.';
      d.querySelector('.si').textContent = es ? 'Borrar' : 'Esborrar';
      d.querySelector('.no').textContent = es ? 'Cancelar' : 'Cancel·lar';
      var inp = d.querySelector('input'), fet = false;
      function fi(v) { if (fet) return; fet = true; d.close(); d.remove(); resol(v); }
      d.querySelector('.si').addEventListener('click', function () { if (!inp.value.trim()) { inp.focus(); return; } fi(inp.value); });
      d.querySelector('.no').addEventListener('click', function () { fi(null); });
      d.addEventListener('cancel', function (ev) { ev.preventDefault(); fi(null); });
      d.addEventListener('keydown', function (ev) { ev.stopPropagation(); if (ev.key === 'Enter') { ev.preventDefault(); d.querySelector('.si').click(); } });
      document.body.appendChild(d); d.showModal(); inp.focus();
    });
  };
  function posaClau(form, k) { var i = form.querySelector('input[name="mestra_esb"]'); if (!i) { i = document.createElement('input'); i.type = 'hidden'; i.name = 'mestra_esb'; form.appendChild(i); } i.value = k; }
  function parellsForm(form, sub) {
    var o = []; try { var fd = sub ? new FormData(form, sub) : new FormData(form); fd.forEach(function (v, k) { o.push([k, typeof v === 'string' ? v : '']); }); } catch (e) { try { new FormData(form).forEach(function (v, k) { o.push([k, typeof v === 'string' ? v : '']); }); } catch (e2) {} if (sub && sub.name) o.push([sub.name, sub.value || '']); }
    return o;
  }
  var cal = function (form, sub) { return (form.method || '').toLowerCase() === 'post' && !form.querySelector('input[name="mestra_esb"]') && esborra(parellsForm(form, sub), form.action); };
  // formularis enviats amb un botó o Enter
  window.addEventListener('submit', function (ev) {
    var form = ev.target, sub = ev.submitter || null;
    if (!(form instanceof HTMLFormElement) || !cal(form, sub)) return;
    ev.preventDefault(); ev.stopImmediatePropagation();
    window.erpMestra().then(function (k) { if (k === null) return; posaClau(form, k); if (form.requestSubmit) form.requestSubmit(sub && sub.form === form ? sub : undefined); else HTMLFormElement.prototype.submit.call(form); });
  }, true);
  // formularis enviats des del codi (form.submit())
  var sub0 = HTMLFormElement.prototype.submit;
  HTMLFormElement.prototype.submit = function () {
    var form = this; if (!cal(form, null)) return sub0.call(form);
    window.erpMestra().then(function (k) { if (k === null) return; posaClau(form, k); sub0.call(form); });
  };
  // fetch (esborrar línies, imatges, documents de treballadors...)
  if (window.fetch) {
    var f0 = window.fetch;
    window.fetch = function (input, init) {
      var url = typeof input === 'string' ? input : (input && input.url) || '', met = ((init && init.method) || (input && input.method) || 'GET').toUpperCase();
      if (met !== 'POST' || !esborra(parellsDe(init && init.body), url)) return f0.apply(this, arguments);
      var self = this;
      return window.erpMestra().then(function (k) {
        if (k === null) throw new Error(document.documentElement.lang === 'es' ? 'No se ha borrado: falta la contraseña.' : 'No s\'ha esborrat: falta la contrasenya.');
        var h = new Headers((init && init.headers) || (input && input.headers) || undefined); h.set('X-Mestra', encodeURIComponent(k));
        return f0.call(self, input, Object.assign({}, init, { headers: h }));
      });
    };
  }
})();
// 2.385 (l'usuari: «se me cierra la sesión de Oficina»): mentre la pantalla és oberta, cada 10 minuts es diu al servidor que la sessió és viva
// (viu.php no compta com a ús: si no es fa res en 4 h, la sessió segueix caducant com sempre). Només la finestra de dalt.
(function () {
  try { if (window.top !== window) return; } catch (e) { return; }
  setInterval(function () { fetch('viu.php', { credentials: 'same-origin', cache: 'no-store' }).catch(function () {}); }, 10 * 60 * 1000);
})();
// 2.443 (aspecte modern): la columna d'icones s'obre amb el nom de cada icona si el ratolí s'hi queda mig segon; es tanca en sortir-ne.
// Sense animacions (feien taques en repintar). A la pantalla tàctil no s'obre.
(function () {
  // 2.445: dins del disseny nou amb l'aspecte modern, les icones van a la columna esquerra del marc (menu.php marc_nou_modern_js): aquí s'amaguen
  try { var pb = window.parent !== window && parent.document.body; if (pb && pb.classList.contains('dmod') && !pb.classList.contains('dtancat') && document.querySelector('.finestra > .feines')) document.documentElement.classList.add('icesq'); } catch (e) {}
  if (!document.body || !document.body.classList.contains('modern') || !(window.matchMedia && matchMedia('(hover:hover)').matches)) return;
  document.querySelectorAll('.finestra > .feines').forEach(function (c) {
    var tm = 0;
    c.addEventListener('mouseenter', function () { clearTimeout(tm); tm = setTimeout(function () { c.classList.add('obre'); }, 500); });
    c.addEventListener('mouseleave', function () { clearTimeout(tm); c.classList.remove('obre'); });
    c.addEventListener('click', function () { clearTimeout(tm); c.classList.remove('obre'); });
  });
})();

// ---- 2.464 (l'usuari: «cuando está en las líneas no puede salir el foco fuera de las líneas; ni la fecha ni el cliente se pueden modificar»):
//      COMANDA / ALBARÀ / FACTURA DE VENDA (form.albara amb #linies i .albcap): un cop el cursor és a les línies, la capçalera (sèrie, número,
//      data, client, viatge, dte, referència...) queda bloquejada; el focus no en surt fins que es surt del document (Esc / Sortir).
//      Es poden fer servir la barra d'icones de la pantalla, els avisos i les cerques (F2).
(function () {
  'use strict';
  var form = document.querySelector('form.albara'), tb = document.querySelector('#linies tbody'), cap = form && form.querySelector('.albcap');
  if (!form || !tb || !cap || form.classList.contains('formula')) return;   // 2.471: també les compres (comanda, albarà i factura)
  var dins = false, darrer = null;
  function torna() { var i = (darrer && document.contains(darrer) && !darrer.readOnly) ? darrer : tb.querySelector('input.can:not([readonly]), input.art:not([readonly])'); if (i) { i.focus(); if (i.select) i.select(); } }
  function entra() { if (dins) return; dins = true; form.classList.add('enlinies'); }
  tb.addEventListener('focusin', function (ev) { if (ev.target.matches('input:not([readonly])')) { darrer = ev.target; entra(); } });
  // si ja s'obre amb el cursor a les línies (document existent)
  setTimeout(function () { if (tb.contains(document.activeElement)) { darrer = document.activeElement; entra(); } }, 0);
  // 2.471: els botons de dalt (Copiar, Alta article, Caixa i envàs, Passar comandes...) sí que es poden fer servir
  function boto(t) { return t && t.closest && t.closest('button, a.bcopia'); }
  document.addEventListener('focusin', function (ev) {
    if (!dins || !cap.contains(ev.target) || boto(ev.target)) return;
    setTimeout(torna, 0);
  }, true);
  ['mousedown', 'pointerdown', 'click', 'dblclick'].forEach(function (tp) { cap.addEventListener(tp, function (ev) {
    if (!dins || boto(ev.target)) return; ev.preventDefault(); ev.stopImmediatePropagation(); if (tp === 'click') torna();
  }, true); });
})();

// ---- 2.454 (l'usuari): DATES. Es poden ESCRIURE com dd/mm/aa (l'any amb 2 xifres; també ddmmaa, dd/mm = aquest any, dd/mm/aaaa)
//      o obrir el CALENDARI amb el ratolí (botó 📅). Cada <input type="date"> queda amagat (porta el valor aaaa-mm-dd al formulari i
//      als programes de cada pantalla) i al seu lloc hi ha un camp de text dd/mm/aa. Val també per als camps que es creen després.
(function () {
  'use strict';
  var desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
  if (!desc || !desc.set) return;
  var es = document.documentElement.lang === 'es';
  function aTxt(iso) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || ''); return m ? m[3] + '/' + m[2] + '/' + m[1].slice(2) : ''; }
  function dos(n) { return (n < 10 ? '0' : '') + n; }
  // text escrit → aaaa-mm-dd ('' si és buit, null si no és una data bona)
  function aIso(t) {
    t = String(t || '').trim(); if (!t) return '';
    var p = t.split(/[\/\-\.\s,]+/).filter(Boolean);
    if (p.length === 1 && /^(\d{4}|\d{6}|\d{8})$/.test(p[0])) { var s = p[0]; p = [s.slice(0, 2), s.slice(2, 4)]; if (s.length > 4) p.push(s.slice(4)); }
    if (p.length < 1 || p.length > 3 || p.some(function (x) { return !/^\d+$/.test(x); })) return null;
    var avui = new Date(), d = +p[0], m = p.length > 1 ? +p[1] : avui.getMonth() + 1, a = p.length > 2 ? +p[2] : avui.getFullYear();
    if (p.length > 2 && p[2].length <= 2) a += 2000;
    if (p.length > 2 && p[2].length === 3) return null;
    var dt = new Date(a, m - 1, d);
    if (dt.getFullYear() !== a || dt.getMonth() !== m - 1 || dt.getDate() !== d) return null;
    return a + '-' + dos(m) + '-' + dos(d);
  }
  // 2.455 (l'usuari: «los calendarios podrían ser un poco más grandes… elegir en Empresa»): calendari propi.
  //   Empresa › Configuració › Calendari (em_calen → body data-cal): 0 = el del navegador (petit), 1 = Gran, 2 = Gran amb dos mesos,
  //   3 = Molt gran (al mig de la pantalla, per a pantalla tàctil). Teclat: fletxes = dia, Re Pàg / Av Pàg = mes, Inici = avui, Intro = triar, Esc = tancar.
  var MESOS = es ? ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre']
                 : ['Gener', 'Febrer', 'Març', 'Abril', 'Maig', 'Juny', 'Juliol', 'Agost', 'Setembre', 'Octubre', 'Novembre', 'Desembre'];
  var DIES = es ? ['L', 'M', 'X', 'J', 'V', 'S', 'D'] : ['Dl', 'Dt', 'Dc', 'Dj', 'Dv', 'Ds', 'Dg'];
  function isoDe(dt) { return dt.getFullYear() + '-' + dos(dt.getMonth() + 1) + '-' + dos(dt.getDate()); }
  function deIso(s) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || ''); return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null; }
  function calendari(estil, ancora, valor, min, max, tria, tanca) {
    var vell = document.getElementById('dtcalp'); if (vell) vell.__tanca();
    var avui = new Date(); avui.setHours(0, 0, 0, 0);
    var sel = deIso(valor), focus = new Date((sel || avui).getTime()), mesos = estil === 2 ? 2 : 1;
    var fons = null, p = document.createElement('div'); p.id = 'dtcalp'; p.className = 'dtcalp e' + estil; p.tabIndex = -1;
    p.setAttribute('role', 'dialog'); p.setAttribute('aria-label', es ? 'Calendario' : 'Calendari');
    if (estil === 3) { fons = document.createElement('div'); fons.className = 'dtcalfons'; document.body.appendChild(fons); fons.addEventListener('mousedown', function (e) { e.preventDefault(); fi(); }); }
    function fora(dt) { var s = isoDe(dt); return (min && s < min) || (max && s > max); }
    function pinta() {
      var h = '<div class="dtcap"><button type="button" data-m="-12" title="' + (es ? 'Año anterior' : 'Any anterior') + '">«</button><button type="button" data-m="-1" title="' + (es ? 'Mes anterior' : 'Mes anterior') + '">‹</button>'
            + '<b>' + (mesos === 2 ? focus.getFullYear() + (focus.getMonth() === 11 ? ' – ' + (focus.getFullYear() + 1) : '') : MESOS[focus.getMonth()] + ' ' + focus.getFullYear()) + '</b>'
            + '<button type="button" data-m="1" title="' + (es ? 'Mes siguiente' : 'Mes següent') + '">›</button><button type="button" data-m="12" title="' + (es ? 'Año siguiente' : 'Any següent') + '">»</button></div><div class="dtmesos">';
      for (var k = 0; k < mesos; k++) {
        var pr = new Date(focus.getFullYear(), focus.getMonth() + k, 1), mes = pr.getMonth();
        h += '<table class="dtmes"><thead>' + (mesos === 2 ? '<tr><th colspan="7" class="dtnom">' + MESOS[mes] + '</th></tr>' : '') + '<tr>' + DIES.map(function (d, i) { return '<th' + (i > 4 ? ' class="fs"' : '') + '>' + d + '</th>'; }).join('') + '</tr></thead><tbody>';
        var d = new Date(pr.getTime()); d.setDate(1 - ((pr.getDay() + 6) % 7));
        for (var s = 0; s < 6; s++) {
          h += '<tr>';
          for (var j = 0; j < 7; j++) {
            var iso = isoDe(d), c = [];
            if (d.getMonth() !== mes) c.push('alt'); if (j > 4) c.push('fs');
            if (d.getTime() === avui.getTime()) c.push('avui'); if (sel && d.getTime() === sel.getTime()) c.push('sel');
            if (d.getTime() === focus.getTime() && d.getMonth() === mes) c.push('foc');
            h += '<td><button type="button" class="' + c.join(' ') + '" data-d="' + iso + '"' + (fora(d) ? ' disabled' : '') + '>' + d.getDate() + '</button></td>';
            d.setDate(d.getDate() + 1);
          }
          h += '</tr>';
        }
        h += '</tbody></table>';
      }
      h += '</div><div class="dtpeu"><button type="button" data-avui="1">' + (es ? 'Hoy' : 'Avui') + '</button><button type="button" data-tanca="1">' + (es ? 'Cerrar' : 'Tancar') + '</button></div>';
      p.innerHTML = h;
    }
    function col() {
      if (estil === 3) return;
      var r = ancora.getBoundingClientRect(), pw = p.offsetWidth, ph = p.offsetHeight;
      var x = Math.max(4, Math.min(r.left, innerWidth - pw - 4)), y = r.bottom + 3;
      if (y + ph > innerHeight - 4 && r.top - ph - 3 > 4) y = r.top - ph - 3;
      p.style.left = x + 'px'; p.style.top = Math.max(4, y) + 'px';
    }
    function fi(iso) {
      document.removeEventListener('mousedown', foraClic, true); window.removeEventListener('resize', fi0);
      p.remove(); if (fons) fons.remove();
      if (iso) tria(iso); else tanca();
    }
    function fi0() { fi(); }
    p.__tanca = function () { document.removeEventListener('mousedown', foraClic, true); window.removeEventListener('resize', fi0); p.remove(); if (fons) fons.remove(); };
    function foraClic(e) { if (!p.contains(e.target) && !ancora.contains(e.target)) fi(); }
    function mouMes(n) { var dia = focus.getDate(); focus = new Date(focus.getFullYear(), focus.getMonth() + n, 1); focus.setDate(Math.min(dia, new Date(focus.getFullYear(), focus.getMonth() + 1, 0).getDate())); pinta(); }
    p.addEventListener('mousedown', function (e) { if (e.target.closest('button')) e.preventDefault(); });   // el focus no marxa del calendari
    p.addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b || b.disabled) return;
      if (b.dataset.m) mouMes(+b.dataset.m);
      else if (b.dataset.d) fi(b.dataset.d);
      else if (b.dataset.avui) fi(isoDe(avui));
      else if (b.dataset.tanca) fi();
      p.focus();
    });
    p.addEventListener('keydown', function (e) {
      var k = e.key, n = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[k];
      e.stopPropagation();
      if (n) { e.preventDefault(); focus.setDate(focus.getDate() + n); pinta(); }
      else if (k === 'PageUp' || k === 'PageDown') { e.preventDefault(); mouMes((k === 'PageUp' ? -1 : 1) * (e.shiftKey ? 12 : 1)); }
      else if (k === 'Home') { e.preventDefault(); focus = new Date(avui.getTime()); pinta(); }
      else if (k === 'Enter') { e.preventDefault(); if (!fora(focus)) fi(isoDe(focus)); }
      else if (k === 'Escape' || k === 'Tab') { e.preventDefault(); fi(); }
    });
    pinta(); document.body.appendChild(p); col(); p.focus();
    setTimeout(function () { document.addEventListener('mousedown', foraClic, true); window.addEventListener('resize', fi0); }, 0);
  }
  function avisa(txt, fet) { if (window.erpPregunta) window.erpPregunta(txt, true).then(fet); else { alert(txt); fet(); } }
  function millora(el) {
    if (el.__dtx || el.type !== 'date') return; el.__dtx = 1;
    var tx = document.createElement('input');
    tx.type = 'text'; tx.className = 'dtx ' + el.className; tx.autocomplete = 'off'; tx.spellcheck = false;
    tx.setAttribute('inputmode', 'numeric'); tx.placeholder = 'dd/mm/aa'; tx.maxLength = 10;
    tx.title = el.title || (es ? 'Escribe la fecha dd/mm/aa o abre el calendario' : 'Escriu la data dd/mm/aa o obre el calendari');
    tx.value = aTxt(el.value); tx.readOnly = el.readOnly; tx.disabled = el.disabled;
    if (el.required) { tx.required = true; el.required = false; }
    if (el.getAttribute('aria-label')) tx.setAttribute('aria-label', el.getAttribute('aria-label'));
    var w = document.createElement('span'); w.className = 'dtw';
    var b = document.createElement('button'); b.type = 'button'; b.className = 'dtcal'; b.tabIndex = -1; b.textContent = '📅';
    b.title = es ? 'Calendario' : 'Calendari'; b.disabled = el.readOnly || el.disabled;
    el.parentNode.insertBefore(w, el); w.appendChild(tx); w.appendChild(b); w.appendChild(el);
    el.tabIndex = -1; el.classList.add('dtamagat'); el.setAttribute('aria-hidden', 'true');
    // el valor que posen els programes (el.value = ...) també es veu al text
    Object.defineProperty(el, 'value', { configurable: true, get: function () { return desc.get.call(el); }, set: function (v) { desc.set.call(el, v); tx.value = aTxt(desc.get.call(el)); } });
    el.focus = function () { tx.focus(); tx.select(); };
    var posa = function (iso) {
      if (iso === desc.get.call(el)) { tx.value = aTxt(iso); return; }
      desc.set.call(el, iso); tx.value = aTxt(iso);
      el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true }));
    };
    var avisant = false;
    var confirma = function () {
      if (avisant) return false;
      var iso = aIso(tx.value);
      if (iso === null) { avisant = true; var vell = desc.get.call(el); tx.value = aTxt(vell);   // torna la data d'abans (el canvi en perdre el focus ja no torna a avisar)
        avisa(es ? 'Fecha incorrecta. Escríbela así: dd/mm/aa' : 'Data incorrecta. Escriu-la així: dd/mm/aa', function () { avisant = false; tx.focus(); tx.select(); }); return false; }
      posa(iso); return true;
    };
    tx.addEventListener('change', confirma);
    // Enter: es valida abans que la pantalla passi al camp següent (Enter = camp següent, erp.js)
    tx.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter') { if (!confirma()) { ev.preventDefault(); ev.stopImmediatePropagation(); } }
      else if (ev.key === 'F4' || (ev.altKey && ev.key === 'ArrowDown')) { ev.preventDefault(); obre(); }
    });
    tx.addEventListener('focus', function () { tx.select(); });
    el.addEventListener('change', function () { tx.value = aTxt(desc.get.call(el)); });   // triada al calendari
    var obre = function () {
      if (tx.readOnly || tx.disabled) return;
      var cal = document.body.dataset.cal === undefined ? 1 : +document.body.dataset.cal;   // sense fitxa d'empresa: Gran
      if (cal >= 1 && cal <= 3) { calendari(cal, w, desc.get.call(el), el.min, el.max, function (iso) { posa(iso); tx.focus(); tx.select(); }, function () { tx.focus(); }); return; }
      try { el.showPicker(); } catch (e) { desc.get.call(el); }
    };
    b.addEventListener('click', obre);
    if (el.autofocus || document.activeElement === el) { tx.autofocus = true; setTimeout(function () { tx.focus(); tx.select(); }, 0); }
    // readonly/disabled canviats després pels programes
    new MutationObserver(function () { tx.readOnly = el.readOnly; tx.disabled = el.disabled; b.disabled = el.readOnly || el.disabled; }).observe(el, { attributes: true, attributeFilter: ['readonly', 'disabled'] });
  }
  function tots(arrel) { if (arrel.querySelectorAll) arrel.querySelectorAll('input[type="date"]').forEach(millora); if (arrel.matches && arrel.matches('input[type="date"]')) millora(arrel); }
  function inicia() {
    if (!document.body || document.body.classList.contains('entrar')) return;
    if (window.matchMedia && matchMedia('(hover:none) and (pointer:coarse)').matches) return;   // tauletes i mòbils (sense ratolí): el calendari del sistema
    tots(document);
    new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1 && !(n.classList && n.classList.contains('dtw'))) tots(n); }); }); })
      .observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', inicia); else inicia();
})();

// ---- 2.599 (l'usuari: «en las pantallas que ocupamos 1/3 de pantalla haz la letra más grande; si ocupas 1/4, como en previsión / copia») ----
//      En obrir la pantalla es mesura quant ocupa el contingut: fins a 1/4, tan gran com Generar Previsió (erp.css, form.generar); fins a 1/3, entremig.
//      Només les pantalles de filtres dels llistats (data-llistat) i les petites de PAG; mai fitxes, documents ni pantalles que s'omplen soles.
//      No fa mai sortir barres de desplaçament: si no hi cap, es fa menys gran. Si després el contingut creix, torna enrere.
(function () {
  'use strict';
  var PAG = /\/(artcopi|pdfs|generar_fac|inventari|exportar|formats|incidencies)\.php$/;
  function inicia() {
    var C = document.querySelector('.finestra > .fcos'); if (!C || !document.body.classList.contains('dins') || innerWidth < 700) return;
    if (!C.querySelector('form[data-llistat]') && !PAG.test(location.pathname)) return;
    if (!window.CSS || !CSS.supports('zoom', '1.5')) return;
    var z = 1;
    // el rectangle que ocupa el que es veu (textos i caselles), sense els marges buits dels requadres
    function caixa() {
      var x1 = 1e9, y1 = 1e9, x2 = -1e9, y2 = -1e9, w = document.createTreeWalker(C, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, { acceptNode: function (n) {
        return n.nodeType === 1 && /^(DIALOG|SCRIPT|STYLE|OPTION|TEMPLATE)$/.test(n.tagName) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT; } }), n, r = document.createRange();
      while ((n = w.nextNode())) {
        var rs;
        if (n.nodeType === 3) { if (!n.data.trim()) continue; r.selectNodeContents(n); rs = r.getClientRects(); }
        else if (/^(INPUT|SELECT|TEXTAREA|BUTTON|IMG|svg)$/.test(n.tagName) && !n.classList.contains('dtamagat')) rs = n.getClientRects();
        else continue;
        for (var i = 0; i < rs.length; i++) { var b = rs[i]; if (b.width < 2 || b.height < 2) continue; x1 = Math.min(x1, b.left); y1 = Math.min(y1, b.top); x2 = Math.max(x2, b.right); y2 = Math.max(y2, b.bottom); }
      }
      return x2 < x1 ? null : { w: x2 - x1, h: y2 - y1, x2: x2, y2: y2 };
    }
    function posa(v) { z = v; C.style.zoom = v > 1 ? v : ''; C.style.setProperty('--zinv', String(1 / v)); C.classList.toggle('lletragran', v > 1); }
    function hiCap() {
      var b = caixa(), c = C.getBoundingClientRect(); if (!b || b.x2 > c.right - 4 || b.y2 > c.bottom - 4) return false;
      return ![C].concat(Array.prototype.slice.call(C.querySelectorAll('form,fieldset,.rej'))).some(function (e) { return e.scrollWidth > e.clientWidth + 2 && e.clientWidth > 0 && getComputedStyle(e).overflowX !== 'visible' || e === C && e.scrollHeight > e.clientHeight + 2; });
    }
    function mesura(max) {
      posa(1); var b = caixa(), c = C.getBoundingClientRect(); if (!b || !c.width || !c.height) return;
      var part = b.w * b.h / (c.width * c.height), gran = Math.min(25, Math.max(17, innerWidth * 0.013)) / 13;   // la lletra de form.generar / els 13 px d'ara
      var v = part <= 0.255 ? gran : part <= 0.34 ? 1 + (gran - 1) * 0.6 : 1; v = Math.min(v, max);
      for (; v > 1.05; v -= 0.06) { posa(Math.round(v * 100) / 100); if (hiCap()) return; }
      posa(1);
    }
    mesura(9);
    addEventListener('resize', function () { mesura(9); });
    // el contingut ha canviat (una altra opció, un resultat): mai creix, només s'encongeix si ja no hi cap
    var t = 0; function canvi() { clearTimeout(t); t = setTimeout(function () { if (z > 1 && !hiCap()) mesura(z); }, 60); }
    new MutationObserver(canvi).observe(C, { childList: true, subtree: true, attributes: true, attributeFilter: ['hidden', 'class', 'open'] });
    C.addEventListener('change', canvi);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', inicia); else inicia();
})();

// 2.875 (l'usuari: «en albaranes de compra también ha de estar modificar albarán, y tanto copiar como modificar ha de enseñar las cabeceras como ahora
//       y las líneas como en albaranes de venta»): la finestra del FACWIN «COPIAR del Client», comuna a vendes (albara.js) i compres (compra.js).
//   window.erpTriaDoc({titol, ok, files, cols: [[títol, camp o funció(f), 'n'|'c'|'']], linies: function(f) → Promise([{art, des, can, dev, pre, dto, iva, tot}])})
//   → Promise(el document triat o null). A dalt els documents (el més antic a dalt, el més nou a baix i marcat); a baix les línies del marcat.
(function () {
  'use strict';
  window.erpTriaDoc = function (o) {
    return new Promise(function (resol) {
      var es = document.documentElement.lang === 'es', T = function (ca, cs) { return es ? cs : ca; };
      var n2 = function (x) { x = +x || 0; return x ? String(Math.round(x * 100) / 100) : '0'; };
      var fs = (o.files || []).slice().reverse();
      var d = document.createElement('dialog'); d.className = 'dcopia';
      d.innerHTML = '<div class="dchead"><b></b><span class="sp"></span>' + (o.cerca ? '<input type="search" class="dcq" autocomplete="off" placeholder="' + T('Número, codi o nom, data (dd/mm)...', 'Número, código o nombre, fecha (dd/mm)...') + '">' : '') + '<button type="button" class="dcok">✔</button><button type="button" class="dcno bsurt">✖</button></div>'
        + '<div class="dcalb"><table><thead><tr></tr></thead><tbody></tbody></table></div>'
        + '<div class="dclin"><table><thead><tr><th>Art.</th><th>' + T('Descripció', 'Descripción') + '</th><th class="n">' + T('Quantitat', 'Cantidad') + '</th><th class="n">Dev.</th><th class="n">' + T('Preu', 'Precio') + '</th><th class="n">Dte</th><th class="n">%IVA</th><th class="n">TOTAL</th></tr></thead><tbody></tbody></table></div>';
      d.querySelector('b').textContent = o.titol || '';
      d.querySelector('.dcok').title = o.ok || T('Copiar', 'Copiar'); d.querySelector('.dcno').title = T('Sortir', 'Salir');
      var hA = d.querySelector('.dcalb thead tr'), tbA = d.querySelector('.dcalb tbody'), tbL = d.querySelector('.dclin tbody'), sel = fs.length - 1, triat = null, cache = {}, nreq = 0;
      o.cols.forEach(function (c) { var th = document.createElement('th'); th.textContent = c[0]; if (c[2] === 'n') th.className = 'n'; hA.appendChild(th); });
      function omple() {
        tbA.textContent = '';
        fs.forEach(function (f, i) {
          var tr = document.createElement('tr'); tr.dataset.i = i;
          o.cols.forEach(function (c) { var td = document.createElement('td'), v = typeof c[1] === 'function' ? c[1](f) : f[c[1]]; td.textContent = v == null ? '' : v; if (c[2]) td.className = c[2]; tr.appendChild(td); });
          tbA.appendChild(tr);
        });
        if (!fs.length) tbL.textContent = '';
      }
      omple();
      // 2.878: amb o.cerca(text) → Promise(files): la casella de dalt torna a buscar mentre s'escriu (F2 dels documents)
      var qi = d.querySelector('.dcq'), tq = 0;
      if (qi) qi.addEventListener('input', function () { clearTimeout(tq); tq = setTimeout(function () { o.cerca(qi.value.trim()).then(function (nf) { fs = (nf || []).slice().reverse(); sel = fs.length - 1; omple(); marca(sel); }).catch(function () {}); }, 250); });
      function linies(ls) {
        tbL.textContent = '';
        ls.forEach(function (l) {
          var can = +l.can || 0, dev = +l.dev || 0, pre = +l.pre || 0, dto = +l.dto || 0, tr = document.createElement('tr');
          var tot = l.tot != null ? +l.tot : (can - dev) * pre * (1 - dto / 100);
          [l.art || '', l.des || '', n2(can), n2(dev), n2(pre), n2(dto), l.iva == null ? '' : +l.iva, n2(tot)].forEach(function (v, j) { var td = document.createElement('td'); td.textContent = v; if (j !== 1) td.className = 'n'; tr.appendChild(td); });
          tbL.appendChild(tr);
        });
      }
      function marca(i) {
        var trs = tbA.children; if (!trs.length) return;
        sel = Math.max(0, Math.min(trs.length - 1, i));
        Array.prototype.forEach.call(trs, function (tr, k) { tr.classList.toggle('on', k === sel); });
        trs[sel].scrollIntoView({ block: 'nearest' });
        var f = fs[sel], k = f.c, my = ++nreq;
        if (cache[k]) { linies(cache[k]); return; }
        tbL.textContent = '';
        o.linies(f).then(function (ls) { cache[k] = ls || []; if (my === nreq) linies(cache[k]); }).catch(function () {});
      }
      d.addEventListener('keydown', function (ev) {
        ev.stopPropagation();
        if (ev.key === 'ArrowDown') { ev.preventDefault(); marca(sel + 1); } else if (ev.key === 'ArrowUp') { ev.preventDefault(); marca(sel - 1); }
        else if (ev.key === 'PageDown') { ev.preventDefault(); marca(sel + 8); } else if (ev.key === 'PageUp') { ev.preventDefault(); marca(sel - 8); }
        else if (ev.key === 'Enter') { ev.preventDefault(); if (fs[sel]) { triat = fs[sel]; d.close(); } }
      });
      tbA.addEventListener('click', function (ev) { var tr = ev.target.closest('tr'); if (tr) marca(+tr.dataset.i); });
      tbA.addEventListener('dblclick', function (ev) { var tr = ev.target.closest('tr'); if (tr) { triat = fs[+tr.dataset.i]; d.close(); } });
      d.querySelector('.dcok').addEventListener('click', function () { if (fs[sel]) { triat = fs[sel]; d.close(); } });
      d.querySelector('.dcno').addEventListener('click', function () { d.close(); });
      d.addEventListener('close', function () { d.remove(); resol(triat); });
      document.body.appendChild(d); d.showModal(); d.tabIndex = -1; if (qi) qi.focus(); else d.focus(); marca(sel);
    });
  };
  // 2.878 (l'usuari: «en albaranes de compra, venta y facturas, cuando hacemos F2, que se vean cabeceras y líneas»): la cerca de la pantalla
  //       (finestra_cerca amb data-doc) obre aquesta finestra amb TOTS els documents i un cercador; ✔ / Intro obre el triat
  window.erpCercaDocs = function (doc, url, titol) {
    var es = document.documentElement.lang === 'es', T = function (ca, cs) { return es ? cs : ca; }, E = window.erpTriaDoc, compra = doc.charAt(0) === 'c';
    var cerca = function (q) { return fetch('api.php?f=docs&doc=' + encodeURIComponent(doc) + '&q=' + encodeURIComponent(q || ''), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { return j.files || []; }); };
    return cerca('').then(function (fs) {
      var cols = [[T('SÈRIE', 'SERIE'), 's', 'c'], ['NÚM.', 'nu', 'c']];
      if (!compra && doc !== 'fac') cols.push([T('VIATGE', 'VIAJE'), 'v', 'c']);
      cols.push([T('DATA', 'FECHA'), function (f) { return E.data(f.f); }, ''], [compra ? T('PROVEÏDOR', 'PROVEEDOR') : 'CLIENT', function (f) { return (f.cl || '') + ' ' + (f.cn || ''); }, ''],
                ['TOTAL', function (f) { return E.n2(f.t); }, 'n'], [T('REFERÈNCIA', 'REFERENCIA'), 'rf', '']);
      return E({ titol: titol, ok: T('Obrir', 'Abrir'), files: fs, cols: cols, cerca: cerca,
                 linies: function (f) { return fetch('api.php?f=doc_linies&doc=' + encodeURIComponent(doc) + '&k=' + encodeURIComponent(f.c), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { return j.linies || []; }); } })
        .then(function (a) { if (a) location = url + encodeURIComponent(a.c); });
    });
  };
  window.erpTriaDoc.data = function (f) { var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(f || ''); return m ? m[3] + '/' + m[2] + '/' + m[1] : (f || ''); };
  window.erpTriaDoc.n2 = function (x) { x = +x || 0; return x ? String(Math.round(x * 100) / 100) : '0'; };
})();
// 2.887 (21/12/2026, l'usuari: «cuando ya tiene el cliente abajo, lo de arriba no se puede modificar: sèrie, albarà i data bloquejades; una secretaria amb el ratolí ha anat a albarà»)
// Previsió, Comandes, Albarans, Factures i Compres: amb el client (o proveïdor) posat, la sèrie, el número i la data ja no es poden tocar
(function () {
  'use strict';
  var cl = document.getElementById('alb_cli'), co = document.getElementById('codi'), fe = document.getElementById('alb_fec');
  if (!cl || !co || !fe || !cl.form) return;
  var se = document.getElementById('alb_serie') || document.getElementById('serie');
  function bloca() {
    var b = cl.value.trim() !== '';
    [se, co, fe].forEach(function (e) {
      if (!e) return;
      if (e.tagName === 'SELECT') e.style.pointerEvents = b ? 'none' : ''; else e.readOnly = b || e.id === 'serie';
      // 2.895 (l'usuari: «después de la data hace una parada que no existe»): el camp de data AMAGAT (dtamagat, el de veritat darrere el text dd/mm/aa) mai no és una parada
      e.tabIndex = (b || e.id === 'serie' || e.classList.contains('dtamagat')) ? -1 : 0; e.classList.toggle('bloc', b);
    });
    // 2.891: la data que es veu és el camp de text del calendari (.dtx) i el botó 📅: també bloquejats
    var w = fe.closest('.dtw'), tx = w && w.querySelector('input.dtx'), bc = w && w.querySelector('.dtcal');
    if (tx) { tx.readOnly = b; tx.tabIndex = b ? -1 : 0; tx.classList.toggle('bloc', b); }
    if (bc) bc.disabled = b;
    var ae = document.activeElement;
    if (b && (ae === co || ae === fe || (tx && ae === tx))) { cl.focus(); if (cl.select) cl.select(); }
  }
  bloca(); cl.addEventListener('change', bloca);
  window.addEventListener('load', function () { setTimeout(bloca, 0); });
  // 2.887 (l'usuari: «cuando le doy intro a cliente, un cuadrado falso para poder copiar albarán o modificar albarán»): Intro al client → la parada;
  // des d'allà Tab va a Copiar / Modificar i un altre Intro a les línies (dos Intros = directe als codis)
  var lin = document.querySelector('#linies tbody'); if (!lin || cl.readOnly) return;
  var pa = document.createElement('span'); pa.className = 'paradacli'; pa.tabIndex = 0; pa.title = 'Intro → línies · Tab → Copiar / Modificar';
  var lb = cl.closest('label') || cl; lb.parentNode.insertBefore(pa, lb.nextSibling);
  function aLinies() { var a = lin.querySelector('input.art:not([readonly])') || lin.querySelector('input:not([readonly]):not([type=hidden])'); if (a) { a.focus(); if (a.select) a.select(); } }
  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter' || ev.ctrlKey || ev.altKey) return;
    if (ev.target === cl && cl.value.trim() !== '') { ev.preventDefault(); ev.stopImmediatePropagation(); cl.dispatchEvent(new Event('change', { bubbles: true })); pa.focus(); }
    else if (ev.target === pa) { ev.preventDefault(); ev.stopImmediatePropagation(); aLinies(); }
  }, true);
  // 2.890 (l'usuari: «podrías anular el F2… tenemos el copiar albarán o el modificar»): F2 a la parada no fa res (2.889 obria Modificar)
  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'F2' || ev.target !== pa) return;
    ev.preventDefault(); ev.stopImmediatePropagation();
  }, true);
})();
