// Caixa 5.29 · DATÀFON (14/12/2026, l'usuari: «datafons» + manual Redsys «Integración TpvpcImplantado Slim Pack» v1.17).
// El datàfon va connectat a l'ordinador de la caixa i el programa del banc (dllTpvpcLatente.dll) el fa servir el programa fleca360.exe 1.33
// (api.datafon): la web no hi pot parlar directament. Es configura al programa amb Ctrl+B. Només dins de fleca360.exe.
// Cobrament: fleca360.exe crida fnDllOperPinPad i espera que el client passi la targeta; torna {ok, pedido, rts, targeta} o {denegada, motiu}
// o {error, dubte} (sense resposta: cal mirar el datàfon). El rebut de la targeta l'imprimeix el programa del banc.
(function () {
  'use strict';
  const LS = 'tpv_df_log';
  const dorm = ms => new Promise(r => setTimeout(r, ms));
  const es = v => (Math.round(v * 100) / 100).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2});
  const dinsExe = () => { try { return !!window.__f360fin; } catch (e) { return false; } };
  function apiExe() { try { const a = window.top.pywebview && window.top.pywebview.api; return a && a.datafon ? a : null; } catch (e) { return null; } }
  async function esperaExe() { for (let i = 0; i < 40 && !apiExe(); i++) await dorm(200); return apiExe(); }
  async function crida(ordre, q, ms) {
    const a = apiExe(); if (!a) throw new Error('el programa fleca360 no contesta');
    let t; try { return await Promise.race([a.datafon(ordre, q || {}), new Promise((_, no) => { t = setTimeout(() => no(new Error('el programa no contesta')), ms || 320000); })]); }
    finally { clearTimeout(t); }
  }

  // ---- finestra «passi la targeta» (lletres negres, fons clar). No té CANCEL·LAR: es cancel·la amb la tecla vermella del datàfon ----
  let el = null;
  function finestra() {
    if (el) return el;
    const st = document.createElement('style');
    st.textContent = '#dfOv{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9650;display:none;align-items:center;justify-content:center}'
      + '#dfOv.on{display:flex}#dfBox{background:#fff;color:#000;border-radius:14px;padding:20px 28px;min-width:min(520px,94vw);max-width:94vw;box-shadow:0 10px 40px rgba(0,0,0,.4);font-family:system-ui,sans-serif;text-align:center}'
      + '#dfBox h2{margin:0 0 8px;font-size:24px;color:#000}#dfBox .dfi{font-size:52px;font-weight:800;margin:6px 0 10px;color:#000}'
      + '#dfBox .dfq{font-size:22px;margin:6px 0;color:#000}#dfBox .dfp{font-size:16px;color:#333;margin-top:12px}';
    document.head.appendChild(st);
    el = document.createElement('div'); el.id = 'dfOv';
    el.innerHTML = '<div id="dfBox"><h2>💳 DATÀFON</h2><div class="dfi" id="dfImp"></div><div class="dfq" id="dfQ">El client ha de passar la targeta pel datàfon</div>'
      + '<div class="dfp">Per cancel·lar: tecla vermella del datàfon</div>'
      + '<button type="button" id="dfVeu" style="display:none;margin-top:10px;font-size:15px;padding:8px 14px;border-radius:8px;border:1px solid #888;background:#fff;color:#000">🪟 Veure la finestra del banc</button></div>';
    document.body.appendChild(el);
    document.getElementById('dfVeu').onclick = () => { crida('msg', {mostra: 1}, 3000).catch(() => {}); };   // 1.40: per si la del banc demana alguna cosa que aquí no surt
    return el;
  }
  // 5.59 + fleca360.exe 1.40 (17/12/2026, l'usuari: «me has de sacar este letrero que queda encima de las teclas» · «en la caja lo has de
  // esconder» · «ponerla en el visor»): mentre es cobra, es pregunta cada mig segon què diu la finestra del banc. El programa l'amaga
  // mentre la Caixa pregunta; el text surt aquí (dfQ) i al visor del client (event «datafon-msg»), i els botons (Imprimir, Cancelar...) aquí.
  let vigT = null, vigUlt = '', vigImp = 0, vigFons = false;
  let vigRel = null;   // 5.101: es cobra per a una altra caixa → el text va allà, no al visor d'aquesta
  const avisa = d => { if (vigRel) { vigRel(d.txt || ''); return; } try { window.dispatchEvent(new CustomEvent('datafon-msg', {detail: d})); } catch (e) {} };
  function vigPinta(m, def) {
    const txt = (m && m.txt || []).join(' · '), bot = (m && m.botons) || [], k = txt + '|' + JSON.stringify(bot);
    if (k === vigUlt) return; vigUlt = k;
    // 5.62 (17/12/2026, l'usuari: «imprimir copia al cliente, hemos quedado que no se tenía que hacer; lo haríamos después en el ticket»):
    // a «¿Desea imprimir copia al cliente?» la Caixa contesta Cancelar sola (les dades de la targeta surten al tiquet de fleca360)
    const no = /imprimir/i.test(txt) && bot.find(x => /^(cancelar|no)$/i.test(String(x.t).trim()));
    if (no) { crida('clic', {id: no.id}, 5000).catch(() => {}); avisa({imp: vigImp, txt}); return; }
    // 5.65 (l'usuari: «está tapando la pantalla; tendría de salir cuando sale algún error, si no, no haría falta que se viese»):
    // un avís de tot correcte (Autorizada...) amb només Aceptar/OK es contesta sol; els errors sí que surten
    const okb = /autoriz|aceptad|aprobad|realizad/i.test(txt) && !/cancel|error|deneg|rechaz|fall/i.test(txt) && bot.length === 1 && bot.find(x => /^(aceptar|ok|acepto)$/i.test(String(x.t).trim()));
    if (okb) { crida('clic', {id: okb.id}, 5000).catch(() => {}); avisa({imp: vigImp, txt}); return; }
    finestra();
    if (bot.length || !vigFons) { el.classList.add('on'); document.getElementById('dfImp').textContent = (vigImp < 0 ? '− ' : '') + es(Math.abs(vigImp)) + ' €'; }
    document.getElementById('dfQ').textContent = txt || def;
    let b = document.getElementById('dfBot');
    if (!b) { b = document.createElement('div'); b.id = 'dfBot'; b.style.cssText = 'display:flex;flex-wrap:wrap;gap:12px;justify-content:center;margin:14px 0 4px';
              document.getElementById('dfBox').insertBefore(b, document.querySelector('#dfBox .dfp')); }
    b.textContent = '';
    bot.forEach(x => { const t = document.createElement('button'); t.type = 'button'; t.textContent = x.t;
      t.style.cssText = 'font-size:24px;font-weight:700;padding:14px 26px;border-radius:12px;border:2px solid #555;background:#f1f1f1;color:#000;min-width:150px';
      t.onclick = () => { t.disabled = true; crida('clic', {id: x.id}, 5000).catch(() => {}); }; b.appendChild(t); });
    if (vigFons && !bot.length && el) el.classList.remove('on');
    avisa({imp: vigImp, txt});
  }
  function vigInicia(imp, fons, def) {
    vigImp = imp; vigFons = !!fons; vigUlt = ''; clearTimeout(vigT);
    avisa({imp, txt: ''});
    if (!DF.v2) return;
    let primer = true;
    const t = async () => {
      try { const m = await crida('msg', primer ? {inici: 1} : {}, 3000); primer = false; if (vigT !== null) vigPinta(m, def); } catch (e) {}
      if (vigT !== null) vigT = setTimeout(t, 500);
    };
    vigT = setTimeout(t, 0);
  }
  function vigAcaba(r) {
    clearTimeout(vigT); vigT = null;
    const b = document.getElementById('dfBot'); if (b) b.textContent = '';
    if (DF.v2) crida('msg', {fi: 1}, 3000).catch(() => {});
    avisa({imp: vigImp, fi: !!(r && r.ok), can: !(r && r.ok)});
  }
  function apunta(r, imp) {   // les últimes 200 operacions, a l'aparell (per si cal buscar-ne una)
    try {
      const l = JSON.parse(localStorage.getItem(LS) || '[]'); l.unshift({ts: Date.now(), imp, ok: !!r.ok, den: !!r.denegada, err: r.error || '', pedido: r.pedido || '', rts: r.rts || '', fac: r.factura || '', ped0: r.ped0 || ''});
      localStorage.setItem(LS, JSON.stringify(l.slice(0, 200)));
    } catch (e) {}
  }

  // 5.101 (20/12/2026): amb aparells compartits, els cobraments d'aquesta caixa i els de les altres van d'un en un
  let torn = Promise.resolve();
  const enTorn = fn => { if (!window.APR_ON) return fn(); const p = torn.then(fn); torn = p.catch(() => {}); return p; };
  /** 5.101: cobrament o devolució amb el datàfon d'una altra caixa (assets/aparells.js). */
  async function remot(que, imp, dades, fons) {
    const nom = (DF.remot && DF.remot.nom) || '', def = 'Datàfon de' + ' ' + nom, sg = que === 'torna' ? -1 : 1; let ult = null;
    const pinta = t => { if (t === ult) return; ult = t; DF.remTxt = t; if (!fons) document.getElementById('dfQ').textContent = t; avisa({imp: sg * imp, txt: t}); };
    if (!fons) { finestra(); el.classList.add('on'); document.getElementById('dfImp').textContent = (sg < 0 ? '− ' : '') + es(imp) + ' €'; document.getElementById('dfVeu').style.display = 'none'; }
    pinta(def);
    let r; try { r = await window.Aparells.demana(que, Object.assign({imp: Math.round(imp * 100)}, dades), (e, txt) => pinta(e === 'E' ? def + (txt ? ' · ' + txt : '') : def + ' · esperant')); }
    catch (e) { r = {error: 'Datàfon: ' + e.message, dubte: 1}; }
    r = r || {error: 'Sense resposta del datàfon.', dubte: 1};
    if (r.error && nom) r.error += ' (' + nom + ')';
    if (el) el.classList.remove('on');
    DF.remTxt = ''; avisa({imp: sg * imp, fi: !!r.ok, can: !r.ok}); apunta(Object.assign({}, r, que === 'torna' ? {ped0: dades.pedido} : {}), sg * imp);
    return r;
  }

  const DF = {
    actiu: false, prova: false, remot: null, segur: false, remTxt: '',
    /** 5.101: el datàfon d'una altra caixa. Un cop vist, es manté fins a tornar a obrir la Caixa: si aquella es tanca, cobrar dona error
     *  (si es tragués, TARGETA gravaria el tiquet com a cobrat sense haver passat cap targeta). */
    posaRemot(m) {
      if (!m || (DF.actiu && !DF.remot)) return;
      const nou = !DF.remot || DF.remot.ter !== m.ter; DF.remot = m; DF.actiu = true; DF.prova = !!m.prova; DF.terminal = m.terminal || ''; DF.v2 = false;
      if (nou) try { window.dispatchEvent(new CustomEvent('datafon-remot')); } catch (e) {}
    },
    /** 5.101: feina d'una altra caixa. abans() ha de dir que sí just abans de començar; torna null si no s'ha començat. */
    fesPer(f, o) {
      return enTorn(async () => {
        if (!DF.actiu || DF.remot || !(await o.abans())) return null;
        vigRel = o.txt; const imp = f.imp / 100;
        try {
          if (f.que === 'cobra') return await DF.cobraAqui(imp, f.factura, true);
          if (f.que === 'torna') return await DF.tornaAqui(imp, f.pedido, f.rts, f.factura);
          return DF.prova ? await DF.opsAqui(31) : {error: 'No hi ha cap cobrament guardat per tornar'};   // la consulta al banc de veritat fa caure el programa (5.84)
        } finally { vigRel = null; }
      });
    },
    /** Hi ha un datàfon configurat a fleca360.exe d'aquest ordinador? */
    async detecta() {
      if (!dinsExe()) { DF.segur = true; return false; }
      if (!(await esperaExe())) return false;
      try { const j = await crida('estat', {}, 5000); DF.actiu = !!(j && j.conf); DF.segur = !!j; if (DF.actiu) DF.remot = null; DF.prova = !!(j && j.prova); DF.v2 = !!(j && j.v >= 2); DF.terminal = String((j && j.terminal) || ''); } catch (e) { DF.actiu = false; }
      return DF.actiu;
    },
    /** La forma de cobrament és la targeta? (pel nom: Targeta, Tarjeta, Visa, Datàfon...) */
    esTargeta(f) { return !!f && /targ|tarj|card|visa|dat[àa]f|tpv/i.test(f.n || ''); },
    /** Cobra «imp» euros amb el datàfon. */
    /** 5.40: fons = sense la finestra «passi la targeta» (el tiquet espera a la llista de baix; la caixa segueix). */
    cobra(imp, factura, fons) { return DF.remot ? remot('cobra', imp, {factura: factura || ''}, fons) : enTorn(() => DF.cobraAqui(imp, factura, fons)); },
    async cobraAqui(imp, factura, fons) {
      const def = 'El client ha de passar la targeta pel datàfon' + (DF.prova ? ' (PROVA)' : '');
      if (!fons) {
        finestra(); el.classList.add('on'); document.getElementById('dfImp').textContent = es(imp) + ' €';
        document.getElementById('dfQ').textContent = def;
        document.getElementById('dfVeu').style.display = DF.v2 && !DF.prova ? '' : 'none';
      }
      vigInicia(imp, fons, def);
      let r;
      try { r = await crida('cobra', {import: (Math.round(imp * 100) / 100).toFixed(2), factura: factura || ''}); }
      catch (e) { r = {error: 'Datàfon: ' + e.message, dubte: 1}; }
      r = r || {error: 'Sense resposta del datàfon.', dubte: 1};
      vigAcaba(r);
      if (el) el.classList.remove('on');
      apunta(r, imp);
      return r;
    },
    /** Devolució a la targeta d'una operació d'abans (pedido o rts). */
    torna(imp, pedido, rts, factura) { return DF.remot ? remot('torna', imp, {pedido: pedido || '', rts: rts || '', factura: factura || ''}, false) : enTorn(() => DF.tornaAqui(imp, pedido, rts, factura)); },
    async tornaAqui(imp, pedido, rts, factura) {
      // 5.65: la devolució no necessita la targeta (és comptable): sense la finestra gran, només surt si el banc pregunta o hi ha un error
      finestra(); document.getElementById('dfImp').textContent = '− ' + es(imp) + ' €';
      document.getElementById('dfQ').textContent = 'Devolució a la targeta';
      document.getElementById('dfVeu').style.display = DF.v2 && !DF.prova ? '' : 'none';
      vigInicia(-imp, true, 'Devolució a la targeta');
      let r; try { r = await crida('torna', {import: (Math.round(imp * 100) / 100).toFixed(2), pedido: pedido || '', rts: rts || '', factura: factura || ''}); }
      catch (e) { r = {error: 'Datàfon: ' + e.message}; }
      r = r || {error: 'Sense resposta del datàfon.'}; vigAcaba(r);
      el.classList.remove('on'); apunta(Object.assign({}, r, {ped0: pedido}), -imp); return r;
    },
    /** Caixa 5.35: cobraments autoritzats dels últims «dies» (per triar quin es torna). Cal fleca360.exe 1.38. */
    ops(dies) { return DF.remot ? window.Aparells.demana('ops', {}) : enTorn(() => DF.opsAqui(dies)); },
    async opsAqui(dies) {
      try { return await crida('ops', {dies: dies || 31}, 90000) || {error: 'Sense resposta del datàfon.'}; }
      catch (e) { return {error: 'Datàfon: ' + e.message}; }
    },
    /** Pedidos que ja s'han tornat des d'aquest aparell (per avisar). */
    tornats() {
      const m = {}; try { JSON.parse(localStorage.getItem(LS) || '[]').forEach(x => { if (x.ok && x.imp < 0 && x.ped0) m[x.ped0] = (m[x.ped0] || 0) - x.imp; }); } catch (e) {}
      return m;
    },
    configura() { const a = apiExe(); if (a && a.datafon_conf) { a.datafon_conf(); return true; } return false; }
  };
  window.Datafon = DF;
})();
