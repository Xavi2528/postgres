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
      + '<div class="dfp">Per cancel·lar: tecla vermella del datàfon</div></div>';
    document.body.appendChild(el);
    return el;
  }
  function apunta(r, imp) {   // les últimes 200 operacions, a l'aparell (per si cal buscar-ne una)
    try {
      const l = JSON.parse(localStorage.getItem(LS) || '[]'); l.unshift({ts: Date.now(), imp, ok: !!r.ok, den: !!r.denegada, err: r.error || '', pedido: r.pedido || '', rts: r.rts || '', fac: r.factura || '', ped0: r.ped0 || ''});
      localStorage.setItem(LS, JSON.stringify(l.slice(0, 200)));
    } catch (e) {}
  }

  const DF = {
    actiu: false, prova: false,
    /** Hi ha un datàfon configurat a fleca360.exe d'aquest ordinador? */
    async detecta() {
      if (!dinsExe() || !(await esperaExe())) return false;
      try { const j = await crida('estat', {}, 5000); DF.actiu = !!(j && j.conf); DF.prova = !!(j && j.prova); } catch (e) { DF.actiu = false; }
      return DF.actiu;
    },
    /** La forma de cobrament és la targeta? (pel nom: Targeta, Tarjeta, Visa, Datàfon...) */
    esTargeta(f) { return !!f && /targ|tarj|card|visa|dat[àa]f|tpv/i.test(f.n || ''); },
    /** Cobra «imp» euros amb el datàfon. */
    /** 5.40: fons = sense la finestra «passi la targeta» (el tiquet espera a la llista de baix; la caixa segueix). */
    async cobra(imp, factura, fons) {
      if (!fons) {
        finestra(); el.classList.add('on'); document.getElementById('dfImp').textContent = es(imp) + ' €';
        document.getElementById('dfQ').textContent = 'El client ha de passar la targeta pel datàfon' + (DF.prova ? ' (PROVA)' : '');
      }
      let r;
      try { r = await crida('cobra', {import: (Math.round(imp * 100) / 100).toFixed(2), factura: factura || ''}); }
      catch (e) { r = {error: 'Datàfon: ' + e.message, dubte: 1}; }
      if (el) el.classList.remove('on'); r = r || {error: 'Sense resposta del datàfon.', dubte: 1};
      apunta(r, imp);
      return r;
    },
    /** Devolució a la targeta d'una operació d'abans (pedido o rts). */
    async torna(imp, pedido, rts, factura) {
      finestra(); el.classList.add('on'); document.getElementById('dfImp').textContent = '− ' + es(imp) + ' €';
      document.getElementById('dfQ').textContent = 'Devolució a la targeta';
      let r; try { r = await crida('torna', {import: (Math.round(imp * 100) / 100).toFixed(2), pedido: pedido || '', rts: rts || '', factura: factura || ''}); }
      catch (e) { r = {error: 'Datàfon: ' + e.message}; }
      el.classList.remove('on'); r = r || {error: 'Sense resposta del datàfon.'}; apunta(Object.assign({}, r, {ped0: pedido}), -imp); return r;
    },
    /** Caixa 5.35: cobraments autoritzats dels últims «dies» (per triar quin es torna). Cal fleca360.exe 1.38. */
    async ops(dies) {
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
