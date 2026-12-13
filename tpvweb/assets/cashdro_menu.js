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
      const p = (n.peces || []).slice().sort((x, y) => y.valor - x.valor);
      let tR = 0, tC = 0, bR = 0, mR = 0;
      const fil = p.map(x => {
        const r = x.recicl * x.valor / 100, c = x.casete * x.valor / 100; tR += r; tC += c; if (x.tipus === 2) bR += r; else mR += r;
        const av = x.estat >= 0 ? (ALERTA[x.estat] || 'avís ' + x.estat) : '';
        return '<tr><td><b>' + den(x.valor) + '</b> <span class="mut">' + (x.tipus === 2 ? 'bitllet' : 'moneda') + '</span></td><td class="n">' + x.recicl + '</td><td class="n">' + es(r) + ' €</td><td class="n">' + x.casete + '</td><td class="n">' + es(c) + ' €</td><td class="' + (av ? 'no' : '') + '">' + h(av) + '</td></tr>';
      }).join('');
      const al = a && a.ok ? (a.alertes || []) : [];
      panel((d && d.ok && d.error_maquina ? '<p class="no"><b>⚠ El CashDro diu que té un error: mira la pantalla de Diagnòstic de la màquina.</b></p>' : '')
        + '<p class="est ok">TOTAL ' + es(tR + tC) + ' €</p>'
        + '<p>Per tornar canvi (recicladors): <b>' + es(tR) + ' €</b> (bitllets ' + es(bR) + ' € · monedes ' + es(mR) + ' €) · Al casete: <b>' + es(tC) + ' €</b></p>'
        + '<table><thead><tr><th></th><th class="n">Reciclador</th><th class="n">€</th><th class="n">Casete</th><th class="n">€</th><th>Avís</th></tr></thead><tbody>' + fil
        + '<tr><th>TOTAL</th><th></th><th class="n">' + es(tR) + ' €</th><th></th><th class="n">' + es(tC) + ' €</th><th></th></tr></tbody></table>'
        + (al.length ? '<p class="no"><b>Avisos:</b> ' + al.map(x => h(den(x.valor) + ' (' + (ORIGEN[x.origen] || '') + '): ' + (ALERTA[x.tipus] || x.tipus))).join(' · ') + '</p>' : '<p class="ok">Cap avís de canvi.</p>')
        + '<p class="mut">' + new Date().toLocaleTimeString() + '</p>');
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
      if (!confirm('El CashDro donarà ' + es(imp) + ' €. Continuar?')) return;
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
    await carregaTipus();
    panel('<h3>➕ CARREGAR CANVI: posar monedes i bitllets al CashDro</h3>'
      + '<p>Concepte <input id="mTxt" maxlength="22" value="CÀRREGA CANVI" style="font-size:18px;width:260px;padding:6px"></p>'
      + '<p>Apuntar-ho a la caixa com a ' + selTipus(0, 'carrega') + '</p><p><button type="button" id="mOk" class="on">➕ COMENÇAR</button></p><div id="mRes"></div>');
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
      } finally { botons(true); }
    };
  }

  // ---------------- RETIRAR ----------------
  async function retirar() {
    botons(false); panel('<p><b>Mirant què hi ha al CashDro...</b></p>');
    let n; try { [n] = await Promise.all([crida('nivells', '', 15000), carregaTipus()]); } finally { botons(true); }
    if (!n || !n.ok) { panel(err(errProg(n))); return; }
    const p = (n.peces || []).filter(x => x.recicl > 0).sort((x, y) => y.valor - x.valor);
    if (!p.length) { panel('<p>Als recicladors no hi ha res per retirar.</p>'); return; }
    panel('<h3>🏧 RETIRAR DINERS DEL CASHDRO</h3><p class="mut">Tria quantes peces de cada valor (de les que hi ha als recicladors). El que es retira ja no es pot tornar de canvi.</p>'
      + '<p><button type="button" id="mBit">TOTS ELS BITLLETS</button><button type="button" id="mRes0">RES</button></p>'
      + '<table><thead><tr><th></th><th class="n">Hi ha</th><th class="n">Retirar</th><th class="n">€</th></tr></thead><tbody>'
      + p.map((x, i) => '<tr><td><b>' + den(x.valor) + '</b> <span class="mut">' + (x.tipus === 2 ? 'bitllet' : 'moneda') + '</span></td><td class="n">' + x.recicl + '</td><td class="n"><input data-i="' + i + '" type="number" min="0" max="' + x.recicl + '" value="0" style="font-size:18px;width:90px;padding:4px"></td><td class="n" id="mE' + i + '">0,00 €</td></tr>').join('')
      + '<tr><th>TOTAL</th><th></th><th></th><th class="n" id="mTot">0,00 €</th></tr></tbody></table>'
      + '<p>Concepte <input id="mTxt" maxlength="22" value="RETIRADA" style="font-size:18px;width:260px;padding:6px"> &nbsp; Apuntar-ho a la caixa com a ' + selTipus(1, 'retira') + '</p>'
      + '<p><button type="button" id="mOk" class="on">🏧 RETIRAR</button></p><div id="mRes"></div>');
    const ins = [...document.querySelectorAll('#opPanel input[data-i]')];
    const llista = () => ins.map(e => { const x = p[+e.dataset.i]; let q = Math.max(0, Math.min(x.recicl, parseInt(e.value, 10) || 0)); return {valor: x.valor, nivell: q, bitllet: x.tipus === 2}; }).filter(x => x.nivell > 0);
    const total = () => { let t = 0; ins.forEach(e => { const x = p[+e.dataset.i], q = Math.max(0, Math.min(x.recicl, parseInt(e.value, 10) || 0)); $('mE' + e.dataset.i).textContent = es(q * x.valor / 100) + ' €'; t += q * x.valor / 100; }); $('mTot').textContent = es(t) + ' €'; return t; };
    ins.forEach(e => { e.oninput = total; });
    $('mBit').onclick = () => { ins.forEach(e => { const x = p[+e.dataset.i]; if (x.tipus === 2) e.value = x.recicl; }); total(); };
    $('mRes0').onclick = () => { ins.forEach(e => { e.value = 0; }); total(); };
    $('mOk').onclick = async () => {
      const ll = llista(), t = total(); if (!ll.length) { $('mRes').innerHTML = err('Posa quantes peces vols retirar.'); return; }
      if (!confirm('El CashDro donarà ' + es(t) + ' €:\n' + ll.map(x => x.nivell + ' × ' + den(x.valor)).join('\n') + '\n\nContinuar?')) return;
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
