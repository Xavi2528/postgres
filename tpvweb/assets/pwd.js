// Campos de clave sin "¿Guardar contraseña?": son de texto con los caracteres tapados (class="pwd").
// Si el navegador no sabe taparlos (algún Firefox antiguo), vuelven a ser de contraseña normales.
(function () {
  if (window.CSS && CSS.supports && (CSS.supports('-webkit-text-security', 'disc') || CSS.supports('text-security', 'disc'))) return;
  document.querySelectorAll('input.pwd').forEach(function (i) { i.type = 'password'; });
})();
// 4.76 (13/12/2026, l'usuari: «ponerme encima de una contraseña, botón derecho, clave maestra, y que se vea»): botó dret sobre una
// contrasenya → demana la llave maestra → es veu 20 segons. Si la casella és buida i té data-veure (p. ex. «ftp»), surt la desada.
(function () {
  var csrf = document.querySelector('input[name=csrf]'); if (!csrf) return;   // sense sessió (entrada): res
  var box = null, cur = null, tm = null;
  function tanca() { if (box) { box.remove(); box = null; } }
  function mostra(i) {
    i.classList.add('vist'); if (i.type === 'password') i.type = 'text';
    clearTimeout(tm); tm = setTimeout(function () { i.classList.remove('vist'); }, 20000);
  }
  function obre(i, x, y) {
    tanca(); cur = i;
    box = document.createElement('div');
    box.style.cssText = 'position:fixed;z-index:99999;background:#fff;border:2px solid #333;border-radius:8px;padding:10px;box-shadow:0 4px 16px #0006;font:600 16px system-ui;color:#000;display:flex;flex-direction:column;gap:8px';
    box.style.left = Math.min(x, innerWidth - 300) + 'px'; box.style.top = Math.min(y, innerHeight - 140) + 'px';
    box.innerHTML = '<span>Llave maestra per veure la clau</span><input type="text" class="pwd" autocomplete="off" data-lpignore="true" data-1p-ignore style="font-size:18px;padding:4px;width:260px">'
      + '<div style="display:flex;gap:8px"><button type="button" data-v style="flex:1;font:800 16px system-ui;color:#000;padding:6px">Veure</button><button type="button" data-x style="font:800 16px system-ui;color:#000;padding:6px 12px">✖</button></div><b data-e style="color:#c00"></b>';
    document.body.appendChild(box);
    var m = box.querySelector('input'), e = box.querySelector('[data-e]');
    function veure() {
      var fd = new FormData(); fd.append('mestra', m.value); fd.append('que', cur.getAttribute('data-veure') || ''); fd.append('csrf', csrf.value);
      fetch('veure_clau.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
        m.value = '';
        if (!j.ok) { e.textContent = j.error || 'No.'; m.focus(); return; }
        if (cur.value === '' && j.clau) cur.value = j.clau;
        if (cur.value === '') { e.textContent = 'No hi ha cap clau desada.'; return; }
        tanca(); mostra(cur);
      }).catch(function () { e.textContent = 'No s\'ha pogut comprovar.'; });
    }
    box.querySelector('[data-v]').onclick = veure; box.querySelector('[data-x]').onclick = tanca;
    m.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); ev.stopPropagation(); veure(); } if (ev.key === 'Escape') { ev.stopPropagation(); tanca(); } });
    setTimeout(function () { m.focus(); }, 0);
  }
  document.addEventListener('contextmenu', function (ev) {
    var i = ev.target && ev.target.closest && ev.target.closest('input.pwd, input[type=password]');
    if (!i || (box && box.contains(i))) return;
    ev.preventDefault(); obre(i, ev.clientX, ev.clientY);
  });
})();
