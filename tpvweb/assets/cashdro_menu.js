// Caixa 4.50 · Funcions › CASHDRO › OPERACIONS (09/12/2026, l'usuari: «un menú de todo lo que puede hacer el CashDro: retirar dinero, pagar,
// contar lo que hay en la caja»). Manual «CashDro Integración por Web Service» v4.19:
//   COMPTAR  = 6.3 getPiecesCurrency (nivells) + 6.4 getAlerts + 6.5 getDiagnosis
//   PAGAR    = 5.2 pagament (type=3): la màquina dona l'import → SORTIDA a Moviments de la caixa
//   CARREGAR = 5.7 càrrega (type=1): s'hi posa canvi i es toca ACABAR → ENTRADA a Moviments
//   RETIRAR  = 5.9 retirada sense la pantalla del CashDro (type=2): es trien les peces → SORTIDA a Moviments
// Només a l'ordinador que té el CashDro (programa fleca360 1.21, assets/cashdro.js → CashDro.crida). window.CDM = {pot, caj}.
(function () {
  const $ = id => document.getElementById(id), CD = window.CashDro, CDM = window.CDM || {};
  const es = n => (Math.round(n * 100) / 100).toFixed(2).replace('.', ',');
  const h = t => String(t == null ? '' : t).replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'})[c]);
  const dorm = ms => new Promise(r => setTimeout(r, ms));
  const den = v => v >= 100 ? (v % 100 ? es(v / 100) : String(v / 100)) + ' €' : v + ' cèntims';
  const ALERTA = {0: 'nivell crític', 1: 'nivell d\'inhibició', 2: 'per sota del mínim', 3: 'per sobre del màxim', 5: 'a zero'};
  const ORIGEN = {1: 'moneda', 2: 'bitllet', 3: 'casete de monedes', 4: 'casete de bitllets', 5: 'reciclador de monedes'};
  let ocupat = false, tipus = null;

  const panel = html => { $('opPanel').innerHTML = html; };
  // 4.80 (13/12/2026, l'usuari: «al cargar y retirar saldrá la pantalla de monedas; y en contar la pantalla de monedas y sus movimientos»):
  //   una fitxa per cada valor (moneda 🪙 / bitllet 💵) amb quantes n'hi ha; a RETIRAR, amb − i + per tocar amb el dit
  // 5.38 (l'usuari: «que quepa todo sin bajar»): fitxes més petites (la pantalla ja no baixa; cashdro.php la redueix si cal)
  const MCSS = '<style>.mon{display:grid;grid-template-columns:repeat(auto-fill,minmax(118px,1fr));gap:8px;margin:8px 0}'
    + '.mon .pc{border:2px solid #c9c9c9;border-radius:14px;padding:6px 6px;text-align:center;background:linear-gradient(#fff,#f1f1f1);color:#000}'
    + '.mon .pc.b{border-color:#7fae7f;background:linear-gradient(#f6fff4,#e3f3df)}.mon .pc.av{border-color:#c00}'
    + '.mon .pc .ico{font-size:24px;line-height:1}.mon .pc .v{font:900 22px system-ui,sans-serif}.mon .pc .q{font:800 20px system-ui,sans-serif}'
    + '.mon .pc .e{font-size:16px;color:#333}.mon .pc .cs{font-size:15px;color:#444}.mon .pc .avs{font-size:14px;color:#c00;font-weight:700}'
    + '.mon .pc .pm{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:6px}'
    + '.mon .pc .pm button{min-width:46px;width:46px;min-height:50px;margin:0;padding:0;font:900 28px system-ui;border-radius:12px}'
    + '.mon .pc .pm b{min-width:34px;font:900 24px system-ui}.mon .pc.sel{outline:4px solid #e0a000}.mon.r{grid-template-columns:repeat(auto-fill,minmax(146px,1fr))}</style>';
  const ordena = ll => (ll || []).slice().sort((x, y) => y.valor - x.valor);
  function fitxes(p, opc) {   // opc: {casete: true} (COMPTAR), {retira: true} (RETIRAR, amb − i +)
    opc = opc || {};
    return MCSS + '<div class="mon' + (opc.retira ? ' r' : '') + '">' + p.map((x, i) => {
      const bit = x.tipus === 2, av = x.estat >= 0 ? (ALERTA[x.estat] || 'avís ' + x.estat) : '';
      return '<div class="pc' + (bit ? ' b' : '') + (av ? ' av' : '') + '" data-i="' + i + '"><div class="ico">' + (bit ? '💵' : '🪙') + '</div><div class="v">' + den(x.valor) + '</div>'
        + '<div class="q">× ' + x.recicl + '</div><div class="e">' + es(x.recicl * x.valor / 100) + ' €</div>'
        + (opc.casete && x.casete ? '<div class="cs">casete ' + x.casete + ' · ' + es(x.casete * x.valor / 100) + ' €</div>' : '')
        + (av ? '<div class="avs">⚠ ' + h(av) + '</div>' : '')
        + (opc.retira ? '<div class="pm"><button type="button" data-m="-1">−</button><b id="mQ' + i + '">0</b><button type="button" data-m="1">+</button></div><div class="e" id="mE' + i + '">0,00 €</div>' : '')
        + '</div>';
    }).join('') + '</div>';
  }
  async function moviments() {   // els moviments de caixa del CashDro d'aquesta Z (els que apunten PAGAR, CARREGAR i RETIRAR)
    let j = null; try { j = await (await fetch('api.php?a=movs', {cache: 'no-store', credentials: 'same-origin'})).json(); } catch (e) {}
    const ll = ((j && j.movs) || []).filter(m => /CASHDRO/i.test((m.n || '') + ' ' + (m.d || '')));
    return '<h3>📋 Moviments del CashDro (aquesta Z)</h3>' + (ll.length
      ? '<table><thead><tr><th>Hora</th><th>Moviment</th><th>Concepte</th><th>Qui</th><th class="n">Import</th></tr></thead><tbody>'
        + ll.map(m => '<tr><td>' + h(String(m.h || '').slice(0, 5)) + '</td><td>' + (+m.t === 0 ? '➕ ' : +m.t === 1 ? '➖ ' : '') + h(m.d) + '</td><td>' + h(m.n) + '</td><td>' + h(m.j) + '</td><td class="n ' + (+m.t === 1 ? 'no' : 'ok') + '"><b>' + (+m.t === 1 ? '−' : '+') + es(+m.i) + ' €</b></td></tr>').join('')
        + '</tbody></table>'
      : '<p class="mut">Encara cap moviment del CashDro en aquesta Z.</p>');
  }
  const err = t => '<p class="no"><b>❌ ' + h(t) + '</b></p>';
  function errProg(e) {
    const t = (e && (e.error || e.message)) || 'Sense resposta';
    return /desconeguda|falta el número d'operació/i.test(t) ?   // el programa 1.20 contesta «Falta el número d'operació» a les ordres noves
      "Cal la versió nova del programa fleca360 (1.21): torna'l a instal·lar des de la pàgina d'instal·lar (/recoger/xavi/install)." : t;
  }
  function botons(on) { document.querySelectorAll('#opsBtns button').forEach(b => { b.disabled = !on; }); ocupat = !on; }
  async function crida(o, q, ms) { try { return await CD.crida(o, q || '', ms || 20000); } catch (e) { return {error: e.message}; } }

  // ---- tipus de moviment (els del botó Moviment de la caixa) i apuntar-ho a la caixa (api.php?a=mover) ----
  async function carregaTipus() {
    if (tipus) return tipus;
    try { tipus = (await (await fetch('api.php?a=movs', {cache: 'no-store', credentials: 'same-origin'})).json()).tipos || []; } catch (e) { tipus = []; }
    return tipus;
  }
  function selTipus(t, clau) {
    let ult = ''; try { ult = localStorage.getItem('cdm_' + clau) || ''; } catch (e) {}
    const ll = (tipus || []).filter(x => +x.t === t);
    return '<select id="mTip" style="font-size:18px;padding:6px">' + ll.map(x => '<option value="' + (+x.c) + '"' + (String(x.c) === ult ? ' selected' : '') + '>' + h(x.d) + '</option>').join('')
      + '<option value="0"' + (ult === '0' ? ' selected' : '') + '>— no apuntar-ho a la caixa —</option></select>'
      + (ll.length ? '' : ' <span class="mut">(no hi ha cap tipus de ' + (t ? 'SORTIDA' : 'ENTRADA') + ': Gestió › TIPUS MOVIMENTS)</span>');
  }
  async function apunta(tip, imp, txt, clau) {
    try { localStorage.setItem('cdm_' + clau, String(tip)); } catch (e) {}
    if (!+tip || imp <= 0.004) return '<p class="mut">No s\'ha apuntat a la caixa.</p>';
    let j; try {
      const r = await fetch('api.php?a=mover', {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', 'X-CSRF': window.CSRF},
        body: JSON.stringify({cajero: CDM.caj, tipo: +tip, importe: Math.round(imp * 100) / 100, texto: txt.slice(0, 30)})});
      j = await r.json().catch(() => ({error: 'HTTP ' + r.status}));
    } catch (e) { j = {error: e.message}; }
    return j && j.ok ? '<p class="ok">✔ Apuntat a MOVIMENTS de la caixa: ' + es(imp) + ' €.</p>'
      : '<p class="no"><b>⚠ No s\'ha pogut apuntar a la caixa (' + h(j && j.error || '') + '). Apunta-ho a mà a Funcions › MOVIMENTS: ' + es(imp) + ' €.</b></p>';
  }
  /** Mira l'operació fins que «fi(o)»; cada volta crida «pinta(o)». Torna l'última resposta bona. */
  async function segueix(id, pinta, fi) {
    let errs = 0;
    while (true) {
      const o = await crida('mira', 'id=' + id, 9000);
      if (o && o.ok) { errs = 0; if (pinta) pinta(o); if (fi(o)) return o; }
      else if (++errs > 40) return {error: (o && o.error) || 'El CashDro no contesta'};
      await dorm(700);
    }
  }

  // ---------------- COMPTAR ----------------
  async function comptar() {
    botons(false); panel('<p><b>Comptant el que hi ha al CashDro...</b></p>');
    try {
      const [n, a, d] = await Promise.all([crida('nivells', '', 15000), crida('alertes', '', 15000), crida('diagnosi', '', 15000)]);
      if (!n || !n.ok) { panel(err(errProg(n))); return; }
      const p = ordena(n.peces);
      let tR = 0, tC = 0, bR = 0, mR = 0;
      p.forEach(x => { const r = x.recicl * x.valor / 100, c = x.casete * x.valor / 100; tR += r; tC += c; if (x.tipus === 2) bR += r; else mR += r; });
      const al = a && a.ok ? (a.alertes || []) : [];
      panel((d && d.ok && d.error_maquina ? '<p class="no"><b>⚠ El CashDro diu que té un error: mira la pantalla de Diagnòstic de la màquina.</b></p>' : '')
        + '<h3>🧮 Què hi ha al CashDro</h3><p class="est ok">TOTAL ' + es(tR + tC) + ' €</p>'
        + '<p>Per tornar canvi: <b>' + es(tR) + ' €</b> (💵 bitllets ' + es(bR) + ' € · 🪙 monedes ' + es(mR) + ' €) · Al casete: <b>' + es(tC) + ' €</b></p>'
        + fitxes(p, {casete: true})
        + (al.length ? '<p class="no"><b>Avisos:</b> ' + al.map(x => h(den(x.valor) + ' (' + (ORIGEN[x.origen] || '') + '): ' + (ALERTA[x.tipus] || x.tipus))).join(' · ') + '</p>' : '<p class="ok">Cap avís de canvi.</p>')
        + '<p class="mut">' + new Date().toLocaleTimeString() + '</p>');
      // 5.38: els moviments, amb un botó (en lloc de les fitxes), perquè tot càpiga sense baixar
      const tFit = $('opPanel').innerHTML;
      const ensenya = async mov => {
        if (!mov) { panel(tFit + '<p><button type="button" id="mMovB">📋 MOVIMENTS DEL CASHDRO</button></p>'); $('mMovB').onclick = () => ensenya(true); return; }
        panel('<p><button type="button" id="mMovB">🧮 TORNAR A QUÈ HI HA</button></p><div id="mMov"><p class="mut">Mirant els moviments...</p></div>'); $('mMovB').onclick = () => ensenya(false);
        const m = await moviments(); if ($('mMov')) $('mMov').innerHTML = m;
      };
      await ensenya(false);
    } finally { botons(true); }
  }

  // ---------------- PAGAR ----------------
  async function pagar() {
    await carregaTipus();
    panel('<h3>➖ PAGAR: el CashDro dona els diners</h3>'
      + '<p>Import <input id="mImp" inputmode="decimal" style="font-size:22px;width:140px;padding:6px"> € &nbsp; Concepte <input id="mTxt" maxlength="22" style="font-size:18px;width:260px;padding:6px" placeholder="p. ex. proveïdor, vale..."></p>'
      + '<p>Apuntar-ho a la caixa com a ' + selTipus(1, 'paga') + '</p><p><button type="button" id="mOk" class="on">➖ PAGAR</button></p><div id="mRes"></div>');
    $('mImp').focus();
    $('mOk').onclick = async () => {
      const imp = Math.round(parseFloat(($('mImp').value || '').replace(',', '.')) * 100) / 100, txt = $('mTxt').value.trim();
      if (!(imp > 0)) { $('mRes').innerHTML = err('Posa l\'import.'); return; }
      if (!await f360Pregunta('El CashDro donarà ' + es(imp) + ' €. Continuar?')) return;
      const tip = $('mTip').value; botons(false); $('mOk').disabled = true;
      try {
        $('mRes').innerHTML = '<p><b>Començant...</b></p>';
        const j = await crida('paga', 'import=' + Math.round(imp * 100) + '&qui=' + encodeURIComponent(CDM.nom || '') + '&alias=PAG');
        if (!j || !j.ok) { $('mRes').innerHTML = err(errProg(j)); return; }
        $('mRes').innerHTML = '<p class="est">Donant els diners...</p><p><button type="button" id="mCan" class="off">CANCEL·LAR</button></p><div id="mViu"></div>';
        $('mCan').onclick = async () => { $('mCan').disabled = true; await crida('cancela', 'id=' + j.id); };
        const o = await segueix(j.id, o => { $('mViu').textContent = 'Donat ' + es(o.totalout / 100) + ' € de ' + es(imp) + ' €'; }, o => o.state === 'F');
        if (o.error) { $('mRes').innerHTML = err(o.error + ' (operació ' + j.id + '): mira la pantalla del CashDro.'); return; }
        const donat = o.totalout / 100; await CD.importa(j.id);
        $('mRes').innerHTML = '<p class="est ' + (donat + 0.004 >= imp ? 'ok' : 'no') + '">Pagat ' + es(donat) + ' €' + (donat + 0.004 < imp ? ' · FALTEN ' + es(imp - donat) + ' € (el CashDro no tenia prou canvi)' : '') + '</p>'
          + await apunta(tip, donat, 'CASHDRO ' + (txt || 'PAGAMENT'), 'paga');
      } finally { botons(true); }
    };
  }

  // ---------------- CARREGAR CANVI ----------------
  async function carregar() {
    botons(false); let n0 = null; try { [n0] = await Promise.all([crida('nivells', '', 15000), carregaTipus()]); } finally { botons(true); }
    panel('<h3>➕ CARREGAR CANVI: posar monedes i bitllets al CashDro</h3>'
      + '<p>Concepte <input id="mTxt" maxlength="22" value="CÀRREGA CANVI" style="font-size:18px;width:260px;padding:6px"></p>'
      + '<p>Apuntar-ho a la caixa com a ' + selTipus(0, 'carrega') + '</p><p><button type="button" id="mOk" class="on">➕ COMENÇAR</button></p><div id="mRes"></div>'
      + '<div id="mMon">' + (n0 && n0.ok ? '<h3>Ara hi ha</h3>' + fitxes(ordena(n0.peces)) : '') + '</div>');
    $('mOk').onclick = async () => {
      const tip = $('mTip').value, txt = $('mTxt').value.trim(); botons(false); $('mOk').disabled = true;
      try {
        $('mRes').innerHTML = '<p><b>Començant...</b></p>';
        const j = await crida('carrega', 'qui=' + encodeURIComponent(CDM.nom || '') + '&alias=CAR');
        if (!j || !j.ok) { $('mRes').innerHTML = err(errProg(j)); return; }
        let acabant = false;
        $('mRes').innerHTML = '<p class="est">Posa les monedes i els bitllets al CashDro.</p><p id="mViu" class="est ok">Entrat 0,00 €</p><p><button type="button" id="mFi" class="on">✔ ACABAR</button></p>';
        $('mFi').onclick = async () => { if (acabant) return; acabant = true; $('mFi').disabled = true; $('mFi').textContent = 'Acabant...'; const r = await crida('acaba', 'id=' + j.id); if (r && r.error) { acabant = false; $('mFi').disabled = false; $('mFi').textContent = '✔ ACABAR'; alert(r.error); } };
        const o = await segueix(j.id, o => { $('mViu').textContent = 'Entrat ' + es(o.totalin / 100) + ' €'; }, o => o.state === 'F');
        if (o.error) { $('mRes').innerHTML = err(o.error + ' (operació ' + j.id + '): mira la pantalla del CashDro.'); return; }
        const entrat = o.totalin / 100; await CD.importa(j.id);
        $('mRes').innerHTML = '<p class="est ok">Carregat ' + es(entrat) + ' €</p>' + await apunta(tip, entrat, 'CASHDRO ' + (txt || 'CÀRREGA'), 'carrega');
        const n1 = await crida('nivells', '', 15000); if (n1 && n1.ok) $('mMon').innerHTML = '<h3>Després de carregar hi ha</h3>' + fitxes(ordena(n1.peces));
      } finally { botons(true); }
    };
  }

  // ---------------- RETIRAR ----------------
  async function retirar() {
    botons(false); panel('<p><b>Mirant què hi ha al CashDro...</b></p>');
    let n; try { [n] = await Promise.all([crida('nivells', '', 15000), carregaTipus()]); } finally { botons(true); }
    if (!n || !n.ok) { panel(err(errProg(n))); return; }
    const p = ordena((n.peces || []).filter(x => x.recicl > 0));
    if (!p.length) { panel('<p>Als recicladors no hi ha res per retirar.</p>'); return; }
    panel('<h3>🏧 RETIRAR DINERS DEL CASHDRO</h3><p class="mut">Toca + i − a cada moneda o bitllet (dels que hi ha per tornar canvi). El que es retira ja no es pot tornar de canvi.</p>'
      + '<p><button type="button" id="mBit">💵 TOTS ELS BITLLETS</button><button type="button" id="mRes0">↺ RES</button></p>'
      + fitxes(p, {retira: true})
      + '<p class="est">TOTAL A RETIRAR <span id="mTot">0,00 €</span></p>'
      + '<p>Concepte <input id="mTxt" maxlength="22" value="RETIRADA" style="width:260px"> &nbsp; Apuntar-ho a la caixa com a ' + selTipus(1, 'retira') + '</p>'
      + '<p><button type="button" id="mOk" class="on">🏧 RETIRAR</button></p><div id="mRes"></div>');
    const q = p.map(() => 0);
    const total = () => { let t = 0; p.forEach((x, i) => { $('mQ' + i).textContent = q[i]; $('mE' + i).textContent = es(q[i] * x.valor / 100) + ' €'; document.querySelector('#opPanel .pc[data-i="' + i + '"]').classList.toggle('sel', q[i] > 0); t += q[i] * x.valor / 100; }); $('mTot').textContent = es(t) + ' €'; return t; };
    const llista = () => p.map((x, i) => ({valor: x.valor, nivell: q[i], bitllet: x.tipus === 2})).filter(x => x.nivell > 0);
    document.querySelector('#opPanel .mon').addEventListener('click', e => { const b = e.target.closest('button[data-m]'); if (!b) return; const i = +b.closest('.pc').dataset.i; q[i] = Math.max(0, Math.min(p[i].recicl, q[i] + (+b.dataset.m))); total(); });
    $('mBit').onclick = () => { p.forEach((x, i) => { if (x.tipus === 2) q[i] = x.recicl; }); total(); };
    $('mRes0').onclick = () => { q.fill(0); total(); };
    $('mOk').onclick = async () => {
      const ll = llista(), t = total(); if (!ll.length) { $('mRes').innerHTML = err('Posa quantes peces vols retirar.'); return; }
      if (!await f360Pregunta('El CashDro donarà ' + es(t) + ' €:\n' + ll.map(x => x.nivell + ' × ' + den(x.valor)).join('\n') + '\n\nContinuar?')) return;
      const tip = $('mTip').value, txt = $('mTxt').value.trim(); botons(false); $('mOk').disabled = true;
      try {
        $('mRes').innerHTML = '<p><b>Començant...</b></p>';
        const j = await crida('retira', 'qui=' + encodeURIComponent(CDM.nom || '') + '&alias=RET');
        if (!j || !j.ok) { $('mRes').innerHTML = err(errProg(j)); return; }
        // 5.9: quan l'operació és en marxa (E) es diu quines peces
        let t0 = Date.now(), en = null;
        while (Date.now() - t0 < 25000) { const o = await crida('mira', 'id=' + j.id, 9000); if (o && o.ok && (o.state === 'E' || o.state === 'F')) { en = o; break; } await dorm(700); }
        if (!en || en.state === 'F') { await crida('retira_cancela', 'id=' + j.id); $('mRes').innerHTML = err('El CashDro no ha començat la retirada (operació ' + j.id + '). Torna-ho a provar.'); return; }
        const f = await crida('retira_fes', 'id=' + j.id + '&peces=' + encodeURIComponent(JSON.stringify(ll)), 30000);
        if (!f || !f.ok) { await crida('retira_cancela', 'id=' + j.id); $('mRes').innerHTML = err(errProg(f)); return; }
        $('mRes').innerHTML = '<p class="est">Retirant...</p><p id="mViu"></p>';
        const o = await segueix(j.id, o => { $('mViu').textContent = 'Donat ' + es(o.totalout / 100) + ' € de ' + es(t) + ' €'; }, o => o.state === 'F');
        if (o.error) { $('mRes').innerHTML = err(o.error + ' (operació ' + j.id + '): mira la pantalla del CashDro.'); return; }
        const ret = o.totalout / 100; await CD.importa(j.id);
        $('mRes').innerHTML = '<p class="est ' + (Math.abs(ret - t) < 0.005 ? 'ok' : 'no') + '">Retirat ' + es(ret) + ' €' + (Math.abs(ret - t) >= 0.005 ? ' (s\'havien demanat ' + es(t) + ' €)' : '') + '</p>'
          + await apunta(tip, ret, 'CASHDRO ' + (txt || 'RETIRADA'), 'retira');
      } finally { botons(true); }
    };
  }

  window.CDMenu = {
    mostra(on) {
      $('opsBox').style.display = on ? '' : 'none';
      if (!on || $('opsBtns').dataset.fet) return; $('opsBtns').dataset.fet = 1;
      if (!CDM.pot) { $('opsBtns').innerHTML = '<p class="mut" style="grid-column:1/-1;margin:0">Per pagar, retirar o carregar cal permís de TANCAR CAIXA o GESTIÓ (o entrar a Funcions amb la llave maestra). COMPTAR sí que es pot fer.</p><button type="button" id="oCom"><span class="ic">🧮</span>COMPTAR<br>QUÈ HI HA</button>'; $('oCom').onclick = comptar; return; }
      $('oCom').onclick = comptar; $('oPag').onclick = () => { if (!ocupat) pagar(); }; $('oCar').onclick = () => { if (!ocupat) carregar(); }; $('oRet').onclick = () => { if (!ocupat) retirar(); };
    }
  };
})();
