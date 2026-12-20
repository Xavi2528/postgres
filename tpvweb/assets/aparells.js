// Caixa 5.101 · DATÀFON I BALANÇA D'UNA ALTRA CAIXA de la botiga (20/12/2026; inc/aparells_remot.php). Una caixa que té l'aparell atén les altres;
// la que no en té el fa servir per la xarxa. Només si window.APR_ON (de moment, la web de proves). L'aparell propi sempre passa davant.
(function () {
  'use strict';
  const LS = 'tpv_apr_res', dorm = ms => new Promise(r => setTimeout(r, ms));
  const nouId = () => [...crypto.getRandomValues(new Uint8Array(10))].map(b => b.toString(16).padStart(2, '0')).join('');
  async function srv(a, body, ms) {
    const c = new AbortController(), t = setTimeout(() => c.abort(), ms || 8000);
    try {
      const r = await fetch('api.php?a=' + a, Object.assign({cache: 'no-store', credentials: 'same-origin', signal: c.signal},
        body ? {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify(body)} : {}));
      const j = await r.json(); if (!r.ok && !j.error) throw new Error('servidor ' + r.status); return j;
    } finally { clearTimeout(t); }
  }
  // Resultats que encara no han arribat al servidor (a l'aparell: si la caixa es tanca, s'envien en tornar a obrir)
  const llegeix = () => { try { return JSON.parse(localStorage.getItem(LS) || '{}') || {}; } catch (e) { return {}; } };
  const escriu = m => { try { localStorage.setItem(LS, JSON.stringify(m)); } catch (e) {} };
  async function acaba(id, d) {
    const m = llegeix(); m[id] = d; escriu(m);
    while (true) {
      try { const r = await srv('apr_posa', Object.assign({id}, d)); if (r && (r.ok || r.perdut)) break; } catch (e) {}
      await dorm(2000);
    }
    const n = llegeix(); delete n[id]; escriu(n);
  }

  let cfg = null, torn = Promise.resolve();
  const fent = new Set();
  const A = {
    on: !!window.APR_ON, df: null, bal: null,
    /** Aquest ordinador té balança pròpia (port triat)? */
    async balLocal() {
      if (!cfg || !cfg.on || typeof BAL === 'undefined' || !('serial' in navigator) || BAL.fora('bal')) return false;
      try { return !!(BAL.port || await BAL.guardat('bal')); } catch (e) { return false; }
    },
    /** La balança d'aquí, d'un en un (la dependenta d'aquesta caixa i les altres caixes). */
    pesLocal(c, demanar) { const p = torn.then(() => BAL.pes(c, demanar)); torn = p.catch(() => {}); return p; },

    /** Demana una feina a l'altra caixa i espera. Torna el resultat, o {error, dubte} (dubte = pot ser que el banc ho hagi fet). */
    async demana(que, dades, pas) {
      const id = nouId(), diners = que === 'cobra' || que === 'torna', t0 = Date.now(), maxP = que === 'bal' ? 6000 : 15000;
      let vist = false;
      try { const j = await srv('apr_demana', Object.assign({id, que}, dades)); if (j && j.error) return {error: j.error}; } catch (e) {}
      const cancela = () => srv('apr_cancela', {id}).catch(() => null);
      while (true) {
        let o = null; try { o = await srv('apr_estat&id=' + id); } catch (e) {}
        if (o && o.ok) {
          vist = true;
          if (o.estat === 'F') return o.res || {error: 'Sense resposta.', dubte: diners ? 1 : 0};
          if (o.estat === 'X') return {error: o.error || 'No s\'ha pogut fer.', dubte: o.dubte ? 1 : 0};
          if (o.estat === 'C') return {error: 'La caixa de l\'aparell no contesta'};
          if (o.estat === 'P' && Date.now() - t0 > maxP) await cancela();
          if (o.estat === 'A' && o.mut > 25) await cancela();
          if (o.estat === 'E' && o.mut > 45) return {error: 'La caixa de l\'aparell ha deixat de contestar', dubte: diners ? 1 : 0};
          if (pas) pas(o.estat, o.txt || '');
        } else if (o && o.perdut && !vist) await cancela();         // l'enviament s'ha perdut: es deixa cancel·lat i es torna a mirar
        else if (Date.now() - t0 > (que === 'bal' ? 12000 : 330000)) { await cancela(); return {error: 'Sense connexió amb el servidor', dubte: diners ? 1 : 0}; }
        await dorm(que === 'bal' ? 350 : 700);
      }
    },

    /** Pes de la balança de l'altra caixa, ensenyant-lo abans. Torna kg, 'ma' (escriure'l) o null (cancel·lat). */
    pesRemot(titol) {
      return new Promise(res => {
        const m = document.createElement('div'); m.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9650;display:flex;align-items:center;justify-content:center;font-family:system-ui,sans-serif';
        const bt = 'font:700 20px system-ui,sans-serif;padding:14px 20px;border-radius:10px;border:2px solid #999;background:#f1f1f1;color:#000;cursor:pointer';
        m.innerHTML = '<div style="background:#fff;color:#000;border-radius:14px;padding:20px 26px;min-width:min(520px,94vw);max-width:94vw;text-align:center">'
          + '<div data-t style="font-size:20px;font-weight:700"></div><div style="font-size:18px;margin-top:4px">⚖️ <b data-n></b></div>'
          + '<div data-k role="status" style="font-size:56px;font-weight:800;min-height:72px;margin:8px 0"></div><div data-e role="alert" style="font-size:18px;min-height:24px;color:#b00000;font-weight:700"></div>'
          + '<div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:12px"><button type="button" data-b="si" style="' + bt + ';background:#a5dca9;border-color:#2e7d32" disabled>✔ ACCEPTAR</button>'
          + '<button type="button" data-b="re" style="' + bt + '">↻ TORNAR A PESAR</button><button type="button" data-b="ma" style="' + bt + '">⌨ ESCRIURE EL PES</button><button type="button" data-b="no" style="' + bt + '">✖ CANCEL·LAR</button></div></div>';
        const q = s => m.querySelector(s); let kg = 0, n = 0, viu = true;
        q('[data-t]').textContent = titol; q('[data-n]').textContent = (A.bal && A.bal.nom) || '';
        const llegir = async () => {
          const jo = ++n; kg = 0; q('[data-b=si]').disabled = true; q('[data-b=re]').disabled = true; q('[data-k]').textContent = '…'; q('[data-e]').textContent = '';
          const r = await A.demana('bal', {}); if (!viu || jo !== n) return;
          q('[data-b=re]').disabled = false; const v = r && +r.kg;
          if (v > 0) { kg = v; q('[data-k]').textContent = v.toFixed(3).replace('.', ',') + ' kg'; q('[data-b=si]').disabled = false; q('[data-b=si]').focus(); }
          else { q('[data-k]').textContent = r && r.error ? '—' : '0,000 kg'; q('[data-e]').textContent = r && r.error ? r.error : 'La balança marca 0'; }
        };
        m.onclick = e => {
          const b = e.target.closest('[data-b]'); if (!b || b.disabled) return; const k = b.dataset.b;
          if (k === 're') { llegir(); return; }
          if (k === 'si' && !(kg > 0)) return;
          viu = false; m.remove(); res(k === 'si' ? kg : k === 'ma' ? 'ma' : null);
        };
        document.body.appendChild(m); llegir();
      });
    },

    inicia(balanza) { if (!A.on || cfg) return; cfg = balanza || {}; for (const [id, d] of Object.entries(llegeix())) { fent.add(id); acaba(id, d).finally(() => fent.delete(id)); } volta(); }
  };

  // ---- la caixa que té l'aparell fa la feina d'una altra ----
  async function fes(f) {
    try {
      if (f.que === 'bal') {
        let d; try { const r = await A.pesLocal(cfg.cfg || {}, false); d = {estat: 'F', res: {kg: r.kg}}; } catch (e) { d = {estat: 'X', error: e.message}; }
        await srv('apr_posa', Object.assign({id: f.id}, d)).catch(() => null); return;
      }
      let ult = '';
      const r = await Datafon.fesPer(f, {
        // cap cobrament no comença si el servidor no confirma que l'encàrrec encara val
        async abans() { try { const j = await srv('apr_posa', {id: f.id, estat: 'E'}); return !!(j && j.ok); } catch (e) { return false; } },
        txt(t) { if (t && t !== ult) { ult = t; srv('apr_posa', {id: f.id, txt: t}).catch(() => null); } }
      });
      await acaba(f.id, r === null ? {estat: 'X', error: 'La connexió ha fallat abans de començar: no s\'ha cobrat res'} : {estat: 'F', res: r});
    } finally { fent.delete(f.id); }
  }
  let tMira = 0, tDet = Date.now();
  async function volta() {
    let altres = 0;
    try {
      const D = window.Datafon, df = !!(D && D.actiu && !D.remot), bal = await A.balLocal();
      if (df || bal) {
        const j = await srv('apr_mare', {df: df ? 1 : 0, bal: bal ? 1 : 0, prova: df && D.prova ? 1 : 0, terminal: df ? D.terminal : '', fets: [...fent]});
        altres = j && j.altres;
        ((j && j.feina) || []).forEach(f => { if (!fent.has(f.id)) { fent.add(f.id); fes(f); } });
      }
      if ((!df || !bal) && Date.now() - tMira > 10000) {
        tMira = Date.now(); const j = await srv('apr_hi_ha');
        if (j && j.ok) {
          A.bal = j.bal;
          if (D && !df && D.segur) D.posaRemot(j.df);
        }
      }
      if (D && !df && !D.segur && Date.now() - tDet > 20000) { tDet = Date.now(); D.detecta(); }   // el programa no havia contestat: es torna a mirar
    } catch (e) {}
    setTimeout(volta, altres || fent.size ? 1000 : 4000);
  }
  window.Aparells = A;
})();
