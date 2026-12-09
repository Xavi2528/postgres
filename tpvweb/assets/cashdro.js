// TPV 3.54 · CashDro (29/11/2026, l'usuari: «al pulsar efectivo la venta irá por la máquina»).
// La web no pot parlar directament amb el CashDro (xarxa de la botiga, certificat propi): ho fa el programa «fleca360 Impressió» 1.8
// de l'ordinador (http://127.0.0.1:47360/cashdro/...), on es configura el CashDro (icona › CashDro...).
// Venda (manual CashDro v4.19, 5.1): startOperation type=4 + acknowledge → es pregunta l'estat fins que és F → el TPV grava el tiquet →
// setOperationImported. Si la pàgina es tanca a mig cobrament, l'operació queda a localStorage i en tornar es mira (recupera).
(function () {
  'use strict';
  const BASE = 'http://127.0.0.1:47360/cashdro/', LS = 'tpv_cd_op';
  const r2 = v => Math.round((v + Number.EPSILON) * 100) / 100;
  const es = v => r2(v).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  const MSGS = {0: 'Peça rebutjada per falta de canvi', 1: 'Peça no reciclable', 2: 'Peça no acceptada temporalment', 3: 'Peça no acceptada', 4: 'Peça no reconeguda',
    5: 'Reciclador ple', 6: 'Escrow ple', 7: 'Reciclador i escrow plens', 8: 'No reciclable o reciclador ple'};
  const dorm = ms => new Promise(r => setTimeout(r, ms));

  // 4.48 (09/12/2026, l'usuari: «sigue con el puente en fleca360.exe»): dins del programa fleca360.exe (1.20) el pont és el mateix programa
  // (api.cashdro), sense «fleca360 Impressió» ni permís de xarxa local; el CashDro es configura amb Ctrl+D.
  const dinsExe = () => { try { return !!window.__f360fin; } catch (e) { return false; } };
  function apiExe() { try { const a = window.top.pywebview && window.top.pywebview.api; return a && a.cashdro ? a : null; } catch (e) { return null; } }
  async function esperaExe() { for (let i = 0; i < 40 && !apiExe(); i++) await dorm(200); return apiExe(); }
  async function crida(ordre, q, ms) {
    const a = dinsExe() ? apiExe() : null;
    if (a) {
      const o = {}; new URLSearchParams(q || '').forEach((v, k) => { o[k] = v; });
      let t; try { return await Promise.race([a.cashdro(ordre, o), new Promise((_, no) => { t = setTimeout(() => no(new Error('el programa no contesta')), ms || 20000); })]); }
      finally { clearTimeout(t); }
    }
    const ctl = window.AbortController ? new AbortController() : null; const t = setTimeout(() => { if (ctl) ctl.abort(); }, ms || 20000);
    try {
      const r = await fetch(BASE + ordre + (q ? '?' + q : ''), Object.assign({cache: 'no-store'}, ctl ? {signal: ctl.signal} : {}));
      return await r.json();
    } finally { clearTimeout(t); }
  }

  // 4.49 (l'usuari: «si hay una tablet también se puede cobrar» · «el windows es la madre, después hay tablets que no tienen caja»):
  // la TAULETA no té CashDro: demana el cobrament al servidor (api.php?a=cdr_..., inc/cashdro_remot.php) i la CAIXA MARE, que té el CashDro
  // obert (CD.serveix), el fa a la màquina i va dient com va. Mateixa finestra i mateix resultat per a la caixa.
  const RID = /^[0-9a-f]{20}$/;
  const csrf = () => CD.csrf || (typeof CSRF !== 'undefined' ? CSRF : '');
  async function srv(a, body, ms) {
    const ctl = window.AbortController ? new AbortController() : null; const t = setTimeout(() => { if (ctl) ctl.abort(); }, ms || 10000);
    try {
      const r = await fetch('api.php?a=' + a + (body ? '' : ''), Object.assign({cache: 'no-store', credentials: 'same-origin'}, ctl ? {signal: ctl.signal} : {},
        body ? {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': csrf()}, body: JSON.stringify(body)} : {}));
      return await r.json();
    } finally { clearTimeout(t); }
  }
  const srvGet = (a, q, ms) => srv(a + (q ? '&' + q : ''), null, ms);

  // ---- finestra del cobrament (lletres negres, fons clars) ----
  let el = null;
  function finestra() {
    if (el) return el;
    const st = document.createElement('style');
    st.textContent = '#cdOv{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9600;display:none;align-items:center;justify-content:center}'
      + '#cdOv.on{display:flex}#cdBox{background:#fff;color:#000;border-radius:14px;padding:18px 26px;min-width:min(560px,94vw);max-width:94vw;box-shadow:0 10px 40px rgba(0,0,0,.4);font-family:system-ui,sans-serif}'
      + '#cdBox h2{margin:0 0 6px;font-size:22px;color:#000}#cdBox .cdq{font-size:20px;margin:4px 0 12px;color:#000}'
      + '#cdBox .cdr{display:flex;justify-content:space-between;align-items:baseline;font-size:26px;padding:6px 0;border-bottom:1px solid #ddd;color:#000}#cdBox .cdr b{font-size:34px}'
      + '#cdBox .cdr.gros b{font-size:44px}#cdBox .cdr.canvi{background:#fff3b0}#cdBox .cdmsg{min-height:28px;font-size:18px;margin:10px 0;color:#000}#cdBox .cdmsg.err{color:#b00000;font-weight:700}'
      + '#cdBox .cdbt{display:flex;gap:12px;justify-content:flex-end;margin-top:10px}#cdBox .cdbt button{font:700 20px system-ui,sans-serif;padding:14px 22px;border-radius:10px;border:2px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#000;cursor:pointer}'
      + '#cdBox .cdbt button:disabled{opacity:.45}';
    document.head.appendChild(st);
    el = document.createElement('div'); el.id = 'cdOv';
    el.innerHTML = '<div id="cdBox"><h2>💶 CASHDRO</h2><div class="cdq" id="cdQ">Introdueix els diners a la màquina</div>'
      + '<div class="cdr gros"><span>A PAGAR</span><b id="cdTot"></b></div><div class="cdr"><span>ENTRAT</span><b id="cdIn">0,00</b></div>'
      + '<div class="cdr"><span id="cdFL">FALTA</span><b id="cdFa"></b></div><div class="cdr canvi" id="cdCanR" style="display:none"><span>CANVI</span><b id="cdCan"></b></div>'
      + '<div class="cdmsg" id="cdMsg"></div><div class="cdbt"><button type="button" id="cdTanca" style="display:none">TANCAR</button><button type="button" id="cdNo"><span style="color:#e00">✖</span> CANCEL·LAR</button></div></div>';
    document.body.appendChild(el);
    return el;
  }
  const $ = id => document.getElementById(id);
  function pinta(imp, o) {
    const ent = (+o.totalin || 0) / 100, tor = (+o.totalout || 0) / 100;
    $('cdTot').textContent = es(imp) + ' €'; $('cdIn').textContent = es(ent) + ' €';
    const falta = r2(imp - ent);
    $('cdFL').textContent = falta > 0 ? 'FALTA' : 'FALTA'; $('cdFa').textContent = es(Math.max(0, falta)) + ' €';
    if (tor > 0) { $('cdCanR').style.display = ''; $('cdCan').textContent = es(tor) + ' €'; }
  }
  function missatge(t, err) { const m = $('cdMsg'); m.textContent = t || ''; m.className = 'cdmsg' + (err ? ' err' : ''); }

  const CD = {
    actiu: false, ip: '',
    /** Hi ha programa 1.8 amb un CashDro configurat? (no fa sortir la pregunta del permís de xarxa local: si encara no s'ha donat, no) */
    async detecta() {
      try { if (localStorage.getItem('tpv_cashdro') === '0') return false; } catch (e) {}
      if (await CD.detectaLocal()) { CD.remot = false; CD.serveix(); return true; }   // 4.49: aquesta és la caixa del CashDro: atén també les tauletes
      return CD.detectaRemot();
    },
    /** 4.49: no té CashDro: n'hi ha un en una altra caixa oberta de la botiga? (es torna a mirar cada 20 s) */
    async detectaRemot() {
      let j = null; try { j = await srvGet('cdr_hi_ha', '', 6000); } catch (e) {}
      CD.remot = !!(j && j.actiu); CD.actiu = CD.remot; CD.mare = j && j.nom || '';
      if (!CD._rt) CD._rt = setInterval(() => { if (!CD.ocupat) CD.detectaRemot(); }, 20000);
      return CD.actiu;
    },
    async detectaLocal() {
      if (dinsExe() && await esperaExe()) {
        try { const j = await crida('estat', '', 5000); CD.actiu = !!(j && j.conf); CD.ip = j && j.ip || ''; CD.exe = true; } catch (e) { CD.actiu = false; }
        return CD.actiu;
      }
      if (!/Windows/i.test(navigator.userAgent) || /Android|Mobile/i.test(navigator.userAgent)) return false;
      try {
        if (navigator.permissions && navigator.permissions.query) {
          const p = await navigator.permissions.query({name: 'local-network-access'}).catch(() => null);
          if (p && p.state !== 'granted') return false;
        }
      } catch (e) {}
      try { const j = await crida('estat', '', 2500); CD.actiu = !!(j && j.conf); CD.ip = j && j.ip || ''; CD.error = j && j.error || ''; }
      catch (e) { CD.actiu = false; }
      return CD.actiu;
    },
    /** Cobra «imp» euros amb el CashDro. Torna {ok, id, entrat, tornat, nodisp} (entrat − tornat pot ser menys que imp si s'ha acabat a la màquina o pel redondeig)
     *  o {cancel:true} (no ha entrat res) o {error}. */
    async cobra(imp, o) {
      if (CD.remot) return CD.cobraRemot(imp, o);
      o = o || {}; finestra(); el.classList.add('on'); missatge('Connectant amb el CashDro...');
      $('cdTot').textContent = es(imp) + ' €'; $('cdIn').textContent = '0,00 €'; $('cdFa').textContent = es(imp) + ' €'; $('cdCanR').style.display = 'none';
      $('cdQ').textContent = 'Introdueix els diners a la màquina'; $('cdNo').disabled = true; $('cdTanca').style.display = 'none';
      let j;
      try { j = await crida('venda', 'import=' + Math.round(imp * 100) + '&qui=' + encodeURIComponent(o.qui || '') + '&alias=' + encodeURIComponent(o.alias || ''), 20000); }
      catch (e) { el.classList.remove('on'); return {error: 'No es pot parlar amb el programa ' + (CD.exe ? 'fleca360' : 'fleca360 Impressió') + " d'aquest ordinador (" + e.message + ')'}; }
      if (!j || j.error || !j.id) { el.classList.remove('on'); return {error: (j && j.error) || 'El CashDro no ha començat el cobrament.'}; }
      try { localStorage.setItem(LS, JSON.stringify({id: j.id, imp, ts: Date.now()})); } catch (e) {}
      return CD.segueix(j.id, imp);
    },
    /** Pregunta l'estat fins que l'operació s'acaba (state F). */
    async segueix(id, imp) {
      finestra(); el.classList.add('on'); $('cdNo').disabled = false; $('cdTanca').style.display = 'none';
      let cancelant = false, errs = 0, tancar = false;
      $('cdNo').onclick = async () => {
        if (cancelant) return; cancelant = true; $('cdNo').disabled = true; missatge('Cancel·lant... el CashDro torna els diners entrats.');
        try { const r = await crida('cancela', 'id=' + id, 10000); if (r && r.error && !/ja no s'est/i.test(r.error)) { missatge(r.error, true); cancelant = false; $('cdNo').disabled = false; } } catch (e) { cancelant = false; $('cdNo').disabled = false; missatge('No es pot cancel·lar: ' + e.message, true); }
      };
      $('cdTanca').onclick = () => { tancar = true; };
      while (true) {
        if (tancar) { el.classList.remove('on'); return {error: "S'ha tancat sense saber com ha acabat el CashDro (operació " + id + '). Mira la pantalla de la màquina: en tornar a obrir la caixa es comprovarà.'}; }
        let o;
        try { o = await crida('mira', 'id=' + id, 9000); }
        catch (e) { o = {error: 'Sense connexió amb el programa: ' + e.message}; }
        if (o && o.ok) {
          errs = 0; pinta(imp, o);
          const tx = (o.msgs || []).map(n => MSGS[n] || ('Avís ' + n)).join(' · ');
          if (o.witherror) missatge('⚠ El CashDro té un error (mira la pantalla de la màquina)' + (tx ? ' · ' + tx : ''), true);
          else if (!cancelant) missatge(o.state === 'Q' ? 'En cua al CashDro...' : (o.state === 'I' ? 'Començant...' : (tx || '')));
          if (o.state === 'F') {
            const entrat = r2((+o.totalin || 0) / 100), tornat = r2((+o.totalout || 0) / 100), nodisp = r2((+o.nodisp || 0) / 100);
            $('cdNo').disabled = true;
            const res = {ok: true, id, imp, entrat, tornat, nodisp, net: r2(entrat - tornat)};
            if (res.net <= 0.004) { try { await crida('importa', 'id=' + id, 8000); } catch (e) {} CD.oblida(id); el.classList.remove('on'); return {cancel: true, id}; }
            try { localStorage.setItem(LS, JSON.stringify(Object.assign({ts: Date.now(), fet: 1}, res))); } catch (e) {}
            if (tornat > 0) { $('cdQ').textContent = 'Recull el canvi'; await dorm(1200); }
            el.classList.remove('on');
            return res;
          }
        } else {
          errs++;
          missatge((o && o.error) || 'Sense resposta del CashDro...', true);
          if (errs >= 8) $('cdTanca').style.display = '';
        }
        await dorm(450);
      }
    },
    // ---------------- 4.51 COBRAMENT EN ESPERA (l'usuari: «la pantalla tiene que quedarse escondida para seguir cobrando, como una lista de espera;
    // si hay un problema, avisar por pantalla» · «no ha de quedar esperando la respuesta») ----------------
    // Sense la finestra: o.pas({estat, entrat, tornat, msg, err}) diu com va; o.id(id, remot) en començar. Torna el mateix que cobra().
    async cobraFons(imp, o) {
      o = o || {}; let j;
      if (CD.remot) {
        try { j = await srv('cdr_demana', {imp: Math.round(imp * 100), qui: o.qui || ''}, 10000); } catch (e) { return {error: 'Sense connexió amb el servidor (' + e.message + ')'}; }
        if (!j || j.error || !j.id) return {error: (j && j.error) || "No s'ha pogut enviar el cobrament a la caixa del CashDro."};
        if (o.id) o.id(String(j.id), true);
        return CD.esperaFons(String(j.id), imp, o.pas, true);
      }
      try { j = await crida('venda', 'import=' + Math.round(imp * 100) + '&qui=' + encodeURIComponent(o.qui || '') + '&alias=' + encodeURIComponent(o.alias || ''), 20000); }
      catch (e) { return {error: 'No es pot parlar amb el programa fleca360 (' + e.message + ')'}; }
      if (!j || j.error || !j.id) return {error: (j && j.error) || 'El CashDro no ha començat el cobrament.'};
      if (o.id) o.id(String(j.id), false);
      return CD.esperaFons(String(j.id), imp, o.pas, false);
    },
    async esperaFons(id, imp, pas, remot) {
      pas = pas || (() => {}); let errs = 0;
      while (true) {
        let o; try { o = remot ? await srvGet('cdr_estat', 'id=' + id, 8000) : await crida('mira', 'id=' + id, 9000); } catch (e) { o = {error: e.message}; }
        if (o && o.ok) {
          errs = 0;
          if (remot && o.estat === 'C') return {cancel: true, id};
          if (remot && o.estat === 'X') return {error: o.error || 'La caixa del CashDro no ha pogut fer el cobrament.'};
          const fi = remot ? o.estat === 'F' : o.state === 'F', ent = (+o.totalin || 0) / 100, tor = (+o.totalout || 0) / 100;
          const tx = (o.msgs || []).map(n => MSGS[n] || ('Avís ' + n)).join(' · ');
          pas({estat: remot && o.estat === 'P' ? 'P' : (o.state || 'E'), entrat: ent, tornat: tor, err: !!(o.witherror || o.avis || o.error),
               msg: o.witherror ? '⚠ El CashDro té un error (mira la pantalla de la màquina)' + (tx ? ' · ' + tx : '') : (o.avis || o.error || (remot && o.estat === 'P' ? 'Esperant la caixa del CashDro' : (o.state === 'Q' ? 'En cua al CashDro' : tx)))});
          if (fi) {
            const res = {ok: true, id, imp, entrat: r2(ent), tornat: r2(tor), nodisp: r2((+o.nodisp || 0) / 100), net: r2(ent - tor), remot: !!remot};
            if (res.net <= 0.004) { await CD.importa(id); return {cancel: true, id}; }
            return res;
          }
        } else {
          if (o && /no trobat/i.test(o.error || '')) return {error: o.error};
          if (++errs % 8 === 0) pas({msg: (o && o.error) || 'Sense resposta del CashDro', err: true});
        }
        await dorm(remot ? 700 : 500);
      }
    },
    cancelaFons(id, remot) { return (remot ? srv('cdr_cancela', {id}) : crida('cancela', 'id=' + id, 10000)).catch(e => ({error: e.message})); },

    /** El tiquet ja és gravat: el CashDro la dona per importada. */
    async importa(id) {
      CD.oblida(id); if (CD.pend && String(CD.pend.id) === String(id)) CD.pend = null;
      if (RID.test(String(id))) { for (let i = 0; i < 3; i++) { try { const r = await srv('cdr_fet', {id}); if (r && r.ok) return true; } catch (e) {} await dorm(800); } return false; }
      for (let i = 0; i < 3; i++) { try { const r = await crida('importa', 'id=' + id, 8000); if (r && r.ok) return true; } catch (e) {} await dorm(800); }
      return false;
    },
    oblida(id) { try { const p = JSON.parse(localStorage.getItem(LS) || 'null'); if (!p || String(p.id) === String(id)) localStorage.removeItem(LS); } catch (e) {} },
    /** En obrir la caixa: hi havia un cobrament a mitges? Si encara s'està fent, se segueix; si s'ha acabat sense tiquet, s'avisa. */
    async recupera(pregunta) {
      let p = null; try { p = JSON.parse(localStorage.getItem(LS) || 'null'); } catch (e) {}
      if (!p || !p.id) return;
      if (RID.test(String(p.id))) return CD.recuperaRemot(p, pregunta);
      let o; try { o = await crida('mira', 'id=' + p.id, 9000); } catch (e) { return; }
      if (!o || !o.ok) { if (o && /no trobada|not found/i.test(o.error || '')) CD.oblida(p.id); return; }
      let r = o;
      if (o.state !== 'F') { const s = await CD.segueix(p.id, +p.imp || (+o.total || 0) / 100); if (s.cancel || s.error) return; r = {totalin: s.entrat * 100, totalout: s.tornat * 100}; }
      const ent = r2((+r.totalin || 0) / 100), tor = r2((+r.totalout || 0) / 100);
      if (ent - tor <= 0.004) { await CD.importa(p.id); return; }
      const res = {ok: true, id: p.id, imp: +p.imp || 0, entrat: ent, tornat: tor, nodisp: r2((+r.nodisp || 0) / 100), net: r2(ent - tor)};
      // pregunta(text) → true = el tiquet ja hi és (s'oblida) · false = es tornarà a fer (en cobrar-lo es fa servir aquest cobrament)
      const jaHiEs = pregunta ? await pregunta('CASHDRO: un cobrament de ' + es(res.imp) + ' € (operació ' + p.id + ') es va acabar, però la caixa es va tancar abans d\'acabar el tiquet.\nEntrat ' + es(ent) + ' € · tornat ' + es(tor) + ' €.\n\nMira a TIQUETS ANTERIORS si el tiquet hi és.\nSi no hi és, torna a fer-lo: en tocar CAIXA es farà servir aquest cobrament (no es tornen a demanar els diners).') : false;
      if (jaHiEs) await CD.importa(p.id); else CD.pend = res;
    },
    // ---------------- 4.49 TAULETA: cobra amb el CashDro de la caixa mare ----------------
    async cobraRemot(imp, o) {
      o = o || {}; finestra(); el.classList.add('on'); missatge('Enviant el cobrament a la caixa del CashDro...');
      $('cdTot').textContent = es(imp) + ' €'; $('cdIn').textContent = '0,00 €'; $('cdFa').textContent = es(imp) + ' €'; $('cdCanR').style.display = 'none';
      $('cdQ').textContent = 'Introdueix els diners al CashDro'; $('cdNo').disabled = true; $('cdTanca').style.display = 'none';
      let j; try { j = await srv('cdr_demana', {imp: Math.round(imp * 100), qui: o.qui || ''}, 10000); }
      catch (e) { el.classList.remove('on'); return {error: 'Sense connexió amb el servidor (' + e.message + ')'}; }
      if (!j || j.error || !j.id) { el.classList.remove('on'); if (j && /no està oberta/.test(j.error || '')) CD.detectaRemot(); return {error: (j && j.error) || 'No s\'ha pogut enviar el cobrament.'}; }
      try { localStorage.setItem(LS, JSON.stringify({id: j.id, imp, ts: Date.now()})); } catch (e) {}
      if (j.mare_nom) $('cdQ').textContent = 'Introdueix els diners al CashDro (' + j.mare_nom + ')';
      return CD.segueixRemot(j.id, imp);
    },
    async segueixRemot(id, imp) {
      finestra(); el.classList.add('on'); $('cdNo').disabled = false; $('cdTanca').style.display = 'none'; CD.ocupat = true;
      let cancelant = false, errs = 0, tancar = false; const t0 = Date.now();
      $('cdNo').onclick = async () => {
        if (cancelant) return; cancelant = true; $('cdNo').disabled = true; missatge('Cancel·lant... el CashDro torna els diners entrats.');
        try { const r = await srv('cdr_cancela', {id}); if (r && r.error) { missatge(r.error, true); cancelant = false; $('cdNo').disabled = false; } } catch (e) { cancelant = false; $('cdNo').disabled = false; missatge('No es pot cancel·lar: ' + e.message, true); }
      };
      $('cdTanca').onclick = () => { tancar = true; };
      try {
        while (true) {
          if (tancar) { el.classList.remove('on'); return {error: "S'ha tancat sense saber com ha acabat el CashDro. Mira la pantalla de la màquina: en tornar a obrir la caixa es comprovarà."}; }
          let o; try { o = await srvGet('cdr_estat', 'id=' + id, 8000); } catch (e) { o = {error: 'Sense connexió amb el servidor'}; }
          if (o && o.ok) {
            errs = 0;
            if (o.estat === 'C') { CD.oblida(id); el.classList.remove('on'); return {cancel: true, id}; }
            if (o.estat === 'X') { CD.oblida(id); el.classList.remove('on'); return {error: o.error || 'El CashDro no ha pogut fer el cobrament.'}; }
            if (o.estat === 'P') {
              missatge(o.avis ? '⚠ ' + o.avis : 'Esperant la caixa del CashDro...', !!o.avis);
              if (Date.now() - t0 > 20000 && !cancelant) { await srv('cdr_cancela', {id}).catch(() => null); }   // ningú l'agafa: es cancel·la (si l'agafa ara, la caixa el cancel·larà)
            } else {
              pinta(imp, o);
              const tx = (o.msgs || []).map(n => MSGS[n] || ('Avís ' + n)).join(' · ');
              if (o.witherror) missatge('⚠ El CashDro té un error (mira la pantalla de la màquina)' + (tx ? ' · ' + tx : ''), true);
              else if (o.error) missatge(o.error, true);
              else if (!cancelant) missatge(o.state === 'Q' ? 'En cua al CashDro...' : (o.estat === 'A' || o.state === 'I' ? 'Començant...' : (tx || '')));
            }
            if (o.estat === 'F') {
              const entrat = r2((+o.totalin || 0) / 100), tornat = r2((+o.totalout || 0) / 100), nodisp = r2((+o.nodisp || 0) / 100);
              $('cdNo').disabled = true;
              const res = {ok: true, id, imp, entrat, tornat, nodisp, net: r2(entrat - tornat), remot: true};
              if (res.net <= 0.004) { await CD.importa(id); el.classList.remove('on'); return {cancel: true, id}; }
              try { localStorage.setItem(LS, JSON.stringify(Object.assign({ts: Date.now(), fet: 1}, res))); } catch (e) {}
              if (tornat > 0) { $('cdQ').textContent = 'Recull el canvi al CashDro'; await dorm(1200); }
              el.classList.remove('on');
              return res;
            }
          } else {
            errs++; missatge((o && o.error) || 'Sense resposta del servidor...', true);
            if (/no trobat/i.test((o && o.error) || '')) { CD.oblida(id); el.classList.remove('on'); return {error: o.error}; }
            if (errs >= 8) $('cdTanca').style.display = '';
          }
          await dorm(700);
        }
      } finally { CD.ocupat = false; }
    },
    async recuperaRemot(p, pregunta) {
      let o; try { o = await srvGet('cdr_estat', 'id=' + p.id, 8000); } catch (e) { return; }
      if (!o || !o.ok) { if (o && /no trobat/i.test(o.error || '')) CD.oblida(p.id); return; }
      if (o.estat === 'C' || o.estat === 'X') { CD.oblida(p.id); return; }
      let r = o;
      if (o.estat !== 'F') { const s = await CD.segueixRemot(p.id, +p.imp || (+o.imp || 0) / 100); if (s.cancel || s.error) return; r = {totalin: s.entrat * 100, totalout: s.tornat * 100, nodisp: s.nodisp * 100}; }
      const ent = r2((+r.totalin || 0) / 100), tor = r2((+r.totalout || 0) / 100);
      if (ent - tor <= 0.004) { await CD.importa(p.id); return; }
      const res = {ok: true, id: p.id, imp: +p.imp || 0, entrat: ent, tornat: tor, nodisp: r2((+r.nodisp || 0) / 100), net: r2(ent - tor), remot: true};
      const jaHiEs = pregunta ? await pregunta('CASHDRO: un cobrament de ' + es(res.imp) + ' € es va acabar, però la caixa es va tancar abans d\'acabar el tiquet.\nEntrat ' + es(ent) + ' € · tornat ' + es(tor) + ' €.\n\nMira a TIQUETS ANTERIORS si el tiquet hi és.\nSi no hi és, torna a fer-lo: en tocar CAIXA es farà servir aquest cobrament (no es tornen a demanar els diners).') : false;
      if (jaHiEs) await CD.importa(p.id); else CD.pend = res;
    },

    // ---------------- 4.49 CAIXA MARE: fa al CashDro els cobraments de les tauletes ----------------
    serveix() {
      if (CD._sv) return; CD._sv = true; CD.fent = new Set();
      const posa = d => srv('cdr_posa', d).catch(() => null);
      async function cobraPer(f) {   // un cobrament d'una tauleta, de cap a peus
        let op = f.op || '';
        try {
          if (f.fer === 'cobra') {
            const j = await crida('venda', 'import=' + f.imp + '&qui=' + encodeURIComponent(f.qui || '') + '&alias=' + encodeURIComponent(f.alias || ''), 20000).catch(e => ({error: e.message}));
            if (!j || j.error || !j.id) { await posa({id: f.id, estat: 'X', error: (j && j.error) || 'El CashDro no ha començat el cobrament.'}); return; }
            op = String(j.id); await posa({id: f.id, estat: 'E', op});
          }
          let errs = 0, cancelat = false;
          while (true) {
            const o = await crida('mira', 'id=' + op, 9000).catch(e => ({error: e.message}));
            if (o && o.ok) {
              errs = 0;
              const r = await posa({id: f.id, estat: o.state === 'F' ? 'F' : 'E', state: o.state, totalin: o.totalin, totalout: o.totalout, nodisp: o.nodisp, msgs: o.msgs || [], witherror: !!o.witherror, error: ''});
              if (o.state === 'F') return;
              if (r && r.cancel && !cancelat) { cancelat = true; await crida('cancela', 'id=' + op, 10000).catch(() => null); }
            } else if (++errs >= 40) { await posa({id: f.id, error: (o && o.error) || 'Sense resposta del CashDro'}); errs = 0; }
            await dorm(500);
          }
        } finally { CD.fent.delete(f.id); }
      }
      async function volta() {
        try {
          const j = await srv('cdr_mare', {fets: [...CD.fent]}, 8000);
          for (const f of (j && j.feina) || []) {
            if (CD.fent.has(f.id)) continue;
            if (f.fer === 'importa') {   // 4.50: si el CashDro no la troba (5 intents), es dona per feta: si no, es tornaria a provar per sempre
              CD.fent.add(f.id); CD.fimp = CD.fimp || {};
              crida('importa', 'id=' + f.op, 8000).then(r => { if (r && r.ok || (CD.fimp[f.id] = (CD.fimp[f.id] || 0) + 1) >= 5) return posa({id: f.id, importat: 1}); }).catch(() => null).finally(() => CD.fent.delete(f.id)); continue;
            }
            CD.fent.add(f.id); cobraPer(f);
          }
        } catch (e) {}
        setTimeout(volta, 1500);
      }
      volta();
    },

    /** Cobrament acabat al CashDro que encara no té tiquet (el servidor ha fallat, o s'ha tancat la caixa): {id, imp, entrat, tornat, net} */
    pend: null
  };
  // 4.49: per a la pantalla Funcions › CASHDRO (cashdro.php)
  CD.crida = crida; CD.local = () => dinsExe() ? 'exe' : 'impressio';
  CD.configura = async () => { const a = dinsExe() ? await esperaExe() : null; if (a && a.cashdro_conf) { await a.cashdro_conf(); return true; } return false; };
  window.CashDro = CD;
})();
