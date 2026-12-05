// Service worker de l'APP fleca360 per a ANDROID (ERP 2.431, 05/12/2026, l'usuari: «fer l'entrada per a Android · i demanarà terminal i
// contrasenya»). Abast = tota la web (Caixa, Obrador i Oficina dins la mateixa app, a pantalla completa); obre erpweb/entrada.php.
// No guarda res: tot va al servidor. Només, si no hi ha connexió en obrir una pàgina, ho diu amb un botó per tornar-ho a provar.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', e => {
  if (e.request.mode !== 'navigate' || e.request.method !== 'GET') return;
  e.respondWith(fetch(e.request).catch(() => new Response(
    '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font:22px system-ui;padding:40px;text-align:center;background:#f6f4ef;color:#000">'
    + 'Sin conexión con el servidor.<br><small>Mira el wifi o los datos del aparato.</small><br><br><button onclick="location.reload()" style="font-size:22px;padding:12px 24px;color:#000">Volver a probar</button></body>',
    {headers: {'Content-Type': 'text/html; charset=utf-8'}})));
});
