// Service worker del TPV.
// Fase 1 SENSE CONNEXIÓ (21/11/2026): guarda una còpia del marc (tpv.html), de la caixa (caja.php) i dels fitxers de assets/
// per poder obrir la caixa quan el servidor no contesta. Les dades (api.php) NO passen per aquí: la caixa en guarda la seva còpia.
// Sempre es prova primer el servidor (així no es queda mai amb una versió vella); la còpia només es fa servir si no contesta.
const CACHE = 'tpv-v1';
const PAGINES = ['tpv.html', 'caja.php', 'visor.php'];   // pàgines que es guarden (la darrera que ha arribat bé); visor.php: el 2n monitor segueix sense connexió
const ESPERA_PAG = 8000, ESPERA_FIT = 6000;         // amb wifi però sense internet, fetch es pot quedar esperant minuts

self.addEventListener('install', e => { self.skipWaiting(); e.waitUntil(caches.open(CACHE).then(c => c.add('tpv.html')).catch(() => {})); });
self.addEventListener('activate', e => e.waitUntil((async () => {
  for (const k of await caches.keys()) if (k !== CACHE) await caches.delete(k);
  await self.clients.claim();
})()));

self.addEventListener('fetch', e => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url), scope = new URL(self.registration.scope);
  if (url.origin !== scope.origin || !url.pathname.startsWith(scope.pathname)) return;
  const rel = url.pathname.slice(scope.pathname.length);
  if (req.mode === 'navigate') { e.respondWith(navega(req, rel)); return; }
  if (rel.startsWith('assets/bmp/')) { e.respondWith(primerCopia(req)); return; }   // imatges dels botons: no canvien gaire
  if (rel.startsWith('assets/') || rel === 'manifest.webmanifest') e.respondWith(primerServidor(req));
});

function ambTemps(p, ms) { return Promise.race([p, new Promise((_, no) => setTimeout(() => no(new Error('temps')), ms))]); }

async function navega(req, rel) {
  const clau = PAGINES.includes(rel) ? rel : null;
  try {
    const r = await ambTemps(fetch(req), ESPERA_PAG);
    // només la pàgina bona de debò (no una redirecció a login.php ni un error)
    if (clau && r.ok && r.type === 'basic' && !r.redirected) { const c = await caches.open(CACHE); await c.put(clau, r.clone()); }
    return r;
  } catch (err) {
    const c = await caches.open(CACHE);
    if (clau) { const g = await c.match(clau); if (g) return g; }
    const hiHaCaixa = !!(await c.match('caja.php'));
    return new Response('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font:22px system-ui;padding:40px;text-align:center;background:#f6f4ef">'
      + 'Sin conexión con el servidor de la Caja.<br><br>'
      + (hiHaCaixa ? '<a href="tpv.html?p=caja.php" target="_top" style="display:inline-block;font-size:22px;padding:12px 24px;background:#8a5a1f;color:#fff;border-radius:6px;text-decoration:none">Abrir la caja sin conexión</a> &nbsp; ' : '')
      + '<button onclick="location.reload()" style="font-size:22px;padding:12px 24px">Reintentar</button></body>',
      {headers: {'Content-Type': 'text/html; charset=utf-8'}});
  }
}

async function guarda(req, r, netejar = false) {
  if (!r.ok || r.type !== 'basic') return;
  const c = await caches.open(CACHE), u = new URL(req.url);
  // els fitxers porten ?v=versió: es treuen les versions velles del mateix fitxer (les imatges no, que són moltes i no en porten)
  if (netejar) for (const k of await c.keys()) { const ku = new URL(k.url); if (ku.pathname === u.pathname && ku.search !== u.search) await c.delete(k); }
  await c.put(req, r);
}
async function primerServidor(req) {
  try { const r = await ambTemps(fetch(req), ESPERA_FIT); await guarda(req, r.clone(), true); return r; }
  catch (err) { const g = await caches.match(req) || await caches.match(req, {ignoreSearch: true}); if (g) return g; return Response.error(); }
}
async function primerCopia(req) {
  const g = await caches.match(req);
  const nou = fetch(req).then(async r => { await guarda(req, r.clone()); return r; });
  if (g) { nou.catch(() => {}); return g; }
  try { return await ambTemps(nou, ESPERA_FIT); } catch (err) { return Response.error(); }
}
