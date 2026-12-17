// 5.58.5 (16/12/2026, l'usuari: «se queda la pantalla colgada» · «es tactil no hay esc»): els avisos i preguntes del navegador (alert/confirm) a pantalla completa
// poden quedar amagats al darrere i ho bloquegen tot. Aquí es fan dins la pàgina, amb botons grans per tocar amb el dit.
// alert(text) com sempre; f360Pregunta(text) torna una promesa: true = Sí. Els onclick/onsubmit="return confirm('...')" dels formularis es canvien sols.
(function () {
  'use strict';
  function quadre(txt, preg) {
    return new Promise(function (res) {
      var d = document.createElement('dialog'), fet = false, p = document.createElement('p');
      d.style.cssText = 'border:3px solid #8a5a1f;border-radius:14px;padding:24px 28px;background:#fff;color:#000;text-align:center;max-width:min(680px,92vw);max-height:90vh;overflow:auto;font:22px system-ui,sans-serif';
      p.style.cssText = 'margin:0 0 20px;font-weight:700;white-space:pre-line;line-height:1.35'; p.textContent = String(txt == null ? '' : txt); d.appendChild(p);
      function fi(v) { if (fet) return; fet = true; d.close(); d.remove(); res(v); }
      function bt(t, v, c) { var b = document.createElement('button'); b.type = 'button'; b.textContent = t; b.style.cssText = 'color:#000;border:2px solid #999;border-radius:12px;padding:16px 34px;margin:6px;min-width:150px;min-height:64px;font:700 24px system-ui,sans-serif;cursor:pointer;background:' + c; b.onclick = function () { fi(v); }; d.appendChild(b); return b; }
      var b = preg ? bt('No', false, '#f3e3cf') : bt('OK', true, '#cdeecb'); if (preg) bt('Sí', true, '#cdeecb');
      d.addEventListener('cancel', function (ev) { ev.preventDefault(); fi(false); });
      d.addEventListener('keydown', function (ev) { ev.stopPropagation(); if (ev.key === 'Escape') { ev.preventDefault(); if (!ev.repeat) fi(false); } });
      (document.body || document.documentElement).appendChild(d); d.showModal(); b.focus();
    });
  }
  window.alert = function (t) { quadre(t, false); };
  window.f360Pregunta = function (t) { return quadre(t, true); };
  function formularis() {
    ['onclick', 'onsubmit'].forEach(function (at) {
      document.querySelectorAll('[' + at + '^="return confirm("]').forEach(function (e) {
        var m = /^return confirm\('((?:[^'\\]|\\.)*)'\);?$/.exec(e.getAttribute(at).trim()), si = false; if (!m) return;
        var t = m[1].replace(/\\n/g, '\n').replace(/\\(.)/g, '$1'); e.removeAttribute(at);
        e.addEventListener(at.slice(2), function (ev) {
          if (si) { si = false; return; }
          ev.preventDefault(); ev.stopImmediatePropagation(); var qui = ev.submitter;
          quadre(t, true).then(function (r) { if (!r) return; si = true; if (at === 'onclick') e.click(); else e.requestSubmit(qui && qui.form === e ? qui : undefined); si = false; });
        });
      });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', formularis); else formularis();
})();
