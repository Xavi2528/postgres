// Pantalla encendida desde cada pantalla del TPV (no depende de que el aparato tenga el tpv.html nuevo:
// algunos se quedan con una copia vieja guardada). Si el marco tpv.html ya lo hace (tiene #avLuz), no hace nada.
(function () {
  try { if (window.parent !== window && window.parent.document.getElementById('avLuz')) return; } catch (e) {}
  const av = document.createElement('div');
  av.style.cssText = 'position:fixed;right:6px;bottom:6px;z-index:9999;color:#fff;font:600 13px system-ui,sans-serif;padding:4px 8px;border-radius:6px;display:none;max-width:70vw;cursor:pointer';
  // PRUEBA (quitar cuando funcione): verde = pantalla retenida encendida; rojo = no, con el motivo
  const pinta = (ok, t) => { av.style.background = ok ? '#0a0' : '#c00'; av.textContent = ok ? '☀ v3' : '☾ Pantalla: ' + t; av.title = t || 'activa'; av.style.display = ''; };
  av.onclick = () => alert('Pantalla: ' + av.title + '\n\nSi es "NotAllowedError", suele ser el AHORRO DE BATERÍA de Android: desactívalo (o quita Chrome del ahorro de batería).');
  const pon = () => { if (!av.isConnected && document.body) document.body.appendChild(av); };
  if (!('wakeLock' in navigator)) { pon(); pinta(false, isSecureContext ? 'este navegador no lo permite' : 'hace falta https'); return; }
  let lock = null;
  async function pide() {
    pon();
    if (lock || document.visibilityState !== 'visible') return;
    try { lock = await navigator.wakeLock.request('screen'); pinta(true); lock.addEventListener('release', () => { lock = null; pinta(false, 'soltada ' + new Date().toLocaleTimeString()); }); }
    catch (e) { lock = null; pinta(false, (e && e.name ? e.name + ' ' : '') + (e && e.message ? e.message : '')); }
  }
  ['pointerdown', 'keydown'].forEach(ev => document.addEventListener(ev, pide, true));   // un toque también la vuelve a pedir
  document.addEventListener('visibilitychange', pide);
  setInterval(pide, 60 * 1000);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', pide); else pide();
})();
