// Service worker mínimo: solo sirve para que el navegador deje instalar el TPV como aplicación.
// No guarda nada en caché: ventas, precios y caja siempre se piden al servidor.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', e => {
  if (e.request.mode !== 'navigate') return;
  e.respondWith(fetch(e.request).catch(() => new Response(
    '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font:22px system-ui;padding:40px;text-align:center">' +
    'Sin conexión con el servidor del TPV.<br><br><button onclick="location.reload()" style="font-size:22px;padding:12px 24px">Reintentar</button></body>',
    {headers: {'Content-Type': 'text/html; charset=utf-8'}})));
});
