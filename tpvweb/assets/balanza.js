// BALANÇA pel port sèrie (Web Serial: Chrome o Edge al PC). 04/12/2026.
// El protocol de cada model és a l'ARXIU DE BALANCES (Gestió › Balances, inc/balanzas.php):
//   baud/bits/par/stop, envia (el que es demana; <13> = caràcter 13), des/lon (on és el pes a la resposta), dec (decimals sense punt).
// Model 0 tret del TPVWIN.exe: 9600 8N1, envia «$», resposta «x00.250<13>» → pes des del 2n caràcter, 6 de llarg.
// Cada port triat es recorda per «paper» (bal / vis) perquè la balança i el visor USB no es trepitgin.
const BAL = {
  port: null, obert: '', ultim: '',
  info(p) { try { return JSON.stringify(p.getInfo() || {}); } catch (e) { return '{}'; } },
  desa(rol, p, ports) { try { localStorage.setItem('port_' + rol, JSON.stringify({i: ports.indexOf(p), info: this.info(p)})); } catch (e) {} },
  // el port que es va triar per a aquest paper (sense preguntar); si no n'hi ha, null
  async guardat(rol) {
    if (!('serial' in navigator)) return null;
    const ports = await navigator.serial.getPorts(); if (!ports.length) return null;
    let g = null; try { g = JSON.parse(localStorage.getItem('port_' + rol) || 'null'); } catch (e) {}
    if (!g || g.off) return null;
    const mateixos = ports.filter(p => this.info(p) === g.info);
    if (mateixos.length === 1) return mateixos[0];
    return ports[g.i] && this.info(ports[g.i]) === g.info ? ports[g.i] : (mateixos[0] || null);
  },
  // 5.79 (l'usuari: «en los com han de poder desconectarse»): desconnectat a mà; queda així en aquest PC fins que es torni a triar el port
  fora(rol) { try { return !!(JSON.parse(localStorage.getItem('port_' + rol) || 'null') || {}).off; } catch (e) { return false; } },
  async desconnecta(rol, obert) {
    if (!('serial' in navigator)) return;
    const p = obert || (rol === 'bal' ? this.port : null) || await this.guardat(rol), r2 = rol === 'bal' ? 'vis' : 'bal', altre = await this.guardat(r2);
    if (p && (p.readable || p.writable)) await p.close();          // si s'està llegint, el navegador no deixa: surt l'error i no es canvia res
    if (rol === 'bal') { this.port = null; this.obert = ''; }
    try { localStorage.setItem('port_' + rol, JSON.stringify({off: 1})); } catch (e) {}
    if (p && p !== altre && p.forget) { try { await p.forget(); } catch (e) {} if (altre) this.desa(r2, altre, await navigator.serial.getPorts()); }
  },
  // port per a un paper que no tenia res desat (instal·lacions d'abans): el primer que no fa servir l'altre paper
  async lliure(rol) {
    if (!('serial' in navigator) || this.fora(rol)) return null;
    const altre = await this.guardat(rol === 'bal' ? 'vis' : 'bal');
    return (await navigator.serial.getPorts()).find(p => p !== altre) || null;
  },
  async tria(rol) {   // obre la finestra del navegador per triar el port (cal que vingui d'un clic)
    const p = await navigator.serial.requestPort();
    this.desa(rol, p, await navigator.serial.getPorts());
    if (rol === 'bal' && this.port && this.port !== p) { try { await this.port.close(); } catch (e) {} this.port = null; }
    return p;
  },
  async obre(c, demanar) {
    if (!('serial' in navigator)) throw new Error('Este navegador no puede leer la balanza: usa Chrome o Edge en el PC');
    let p = this.port || await this.guardat('bal');
    if (!p) { if (!demanar) throw new Error('Falta elegir el puerto de la balanza'); p = await this.tria('bal'); }
    const k = [c.baud, c.bits, c.par, c.stop].join();
    if (p.readable && this.port === p && this.obert !== k) { try { await p.close(); } catch (e) {} }   // s'ha canviat la velocitat…: es torna a obrir
    if (!p.readable) {
      try { await p.open({baudRate: +c.baud || 9600, dataBits: +c.bits === 7 ? 7 : 8, parity: {E: 'even', O: 'odd'}[c.par] || 'none', stopBits: +c.stop === 2 ? 2 : 1, flowControl: 'none'}); }
      catch (e) { if (!p.readable) throw new Error('No se puede abrir el puerto de la balanza (¿está el TPVWIN abierto o el cable desconectado?): ' + e.message); }
    }
    this.port = p; this.obert = k; return p;
  },
  // «$<13>» → bytes
  bytes(s) { const a = []; String(s || '').replace(/<(\d{1,3})>|([\s\S])/g, (m, n, ch) => { a.push(n !== undefined ? +n & 255 : ch.charCodeAt(0) & 255); return ''; }); return new Uint8Array(a); },
  // Llegeix el pes amb el protocol c (una fila de l'arxiu de balances). Torna {kg, raw}. Llança Error si no contesta.
  async pes(c, demanar) {
    const p = await this.obre(c, demanar);
    let raw = '';
    for (let intent = 0; intent < 3; intent++) {
      const env = this.bytes(c.envia);
      if (env.length) { const w = p.writable.getWriter(); try { await w.write(env); } finally { w.releaseLock(); } }
      const r = p.readable.getReader(); let txt = '';
      const fi = Date.now() + 1200, tall = setTimeout(() => r.cancel().catch(() => {}), 1300);
      try {
        while (Date.now() < fi) {
          const {value, done} = await r.read(); if (done) break;
          for (const b of value) txt += String.fromCharCode(b);
          const kg = this.llegeix(txt, c); if (kg !== null) { this.ultim = txt; return {kg, raw: txt}; }
        }
      } catch (e) {} finally { clearTimeout(tall); try { r.releaseLock(); } catch (e) {} }
      raw = txt;
    }
    this.ultim = raw;
    throw new Error(raw ? 'La balanza contesta algo que no se entiende: ' + this.visible(raw) : 'La balanza no contesta (mira el cable, que esté encendida y el protocolo en Gestió › Balances)');
  },
  // El pes: «lon» caràcters a partir del «des» (comptant des de l'1). Si el protocol no envia res, es busca l'última trama completa.
  llegeix(txt, c) {
    const des = Math.max(1, +c.des || 1), lon = Math.max(1, +c.lon || 6);
    let ini = des - 1;
    if (!this.bytes(c.envia).length) { const k = txt.lastIndexOf('\r', txt.length - 2); if (k >= 0) ini = k + des; }
    if (txt.length < ini + lon) return null;
    const s = txt.substr(ini, lon).replace(',', '.').replace(/\s/g, '');
    if (!/^[-+]?\d*\.?\d+$/.test(s)) return null;
    let n = parseFloat(s); if (!s.includes('.') && +c.dec) n = n / Math.pow(10, +c.dec);
    return Math.round(n * 1000) / 1000;
  },
  visible(s) { return [...s].map(c => { const n = c.charCodeAt(0); return n < 32 || n > 126 ? '<' + n + '>' : c; }).join(''); },
};
if ('serial' in navigator) navigator.serial.addEventListener('disconnect', e => { if (e.target === BAL.port) BAL.port = null; });
