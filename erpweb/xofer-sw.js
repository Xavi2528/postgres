// Service worker de l'APP XÒFERS (2.127, l'usuari: «es podria passar a Android com a app per omplir aquests camps? Sense publicar a
// la Play Store, és privat»). Només per a xofer.php (scope), perquè Chrome la deixi instal·lar al mòbil (icona, pantalla completa).
// No guarda dades: sempre va al servidor; si no hi ha connexió, ho diu (la càrrega s'ha de fer amb connexió).
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', e => {
  if (e.request.mode !== 'navigate') return;
  e.respondWith(fetch(e.request).catch(() => new Response(
    '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font:22px system-ui;padding:40px;text-align:center;background:#f3efe8">'
    + 'Sense connexió amb el servidor.<br><small>Sin conexión con el servidor.</small><br><br><button onclick="location.reload()" style="font-size:22px;padding:12px 24px">Tornar-ho a provar</button></body>',
    {headers: {'Content-Type': 'text/html; charset=utf-8'}})));
});
