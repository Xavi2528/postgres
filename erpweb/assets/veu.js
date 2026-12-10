// 2.636 (10/12/2026, l'usuari: «se puede activar con voz?» → «sí, añade un botón en el menú general»): VEU.
// - window.erpParla(text, llengua): llegeix un text en veu alta (frase a frase; una altra crida o erpCalla() el para). Ho fa servir resum_ia.php.
// - Botó del micròfon (#bveu, a la barra del Menú general, inc/franges.php): s'escolta una ordre i
//     «resum» / «resumen» (+ «ahir/ayer», «abans d'ahir/anteayer») → fa el Resum del dia amb IA, el llegeix i l'obre;
//     el nom d'una opció del menú («albarans de venda», «clients»...) → l'obre.
//   El reconeixement de veu és el del navegador (Chrome o Edge; Firefox no en té) i necessita permís per al micròfon.
(function () {
  'use strict';
  var S = window.speechSynthesis;
  function veuDe(ll) {
    if (!S) return null;
    var vs = S.getVoices(), p = ll.slice(0, 2);
    return vs.filter(function (v) { return v.lang.replace('_', '-').toLowerCase() === ll.toLowerCase(); })[0]
        || vs.filter(function (v) { return v.lang.toLowerCase().indexOf(p) === 0; })[0] || null;
  }
  window.erpCalla = function () { if (S) S.cancel(); };
  window.erpParla = function (text, ll) {
    if (!S || !text) return false;
    S.cancel();
    var v = veuDe(ll || 'ca-ES');
    String(text).replace(/^\s*-\s*/gm, '').split(/\n+|(?<=[.!?;:])\s+/).forEach(function (f) {   // frase a frase: els textos llargs Chrome els talla
      f = f.trim(); if (!f) return;
      var u = new SpeechSynthesisUtterance(f); u.lang = v ? v.lang : (ll || 'ca-ES'); if (v) u.voice = v; u.rate = 1.02;
      S.speak(u);
    });
    return true;
  };
  if (S && S.getVoices().length === 0) S.addEventListener('voiceschanged', function () {}, { once: true });   // Chrome carrega les veus tard

  var b = document.getElementById('bveu'); if (!b) return;
  var ll = b.dataset.lang || 'ca-ES', est = document.getElementById('veuest'), M = JSON.parse(b.dataset.msg || '{}');
  var SR = window.SpeechRecognition || window.webkitSpeechRecognition, rec = null;
  function diu(t, parla) { est.textContent = t || ''; est.hidden = !t; if (parla && t) window.erpParla(t, ll); }
  function norm(s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); }
  function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function dia(f) {
    var d = new Date();
    if (/abans d ahir|anteayer|antes de ayer/.test(f)) d.setDate(d.getDate() - 2);
    else if (/\b(ahir|ayer)\b/.test(f)) d.setDate(d.getDate() - 1);
    return iso(d);
  }
  function pantalla() { return document.getElementById('pantalla'); }
  function resum(d) {
    if (b.dataset.resum !== '1') { diu(M.sensepermis, true); return; }
    var fd = new FormData(), cs = document.querySelector('form.exercici input[name="csrf"]');
    fd.append('csrf', cs ? cs.value : ''); fd.append('d', d);
    diu(M.fent);
    fetch('resum_ia.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (r.error) { diu(r.error, true); return; }
      diu(''); window.erpParla(r.text, ll);
      try { pantalla().contentWindow.location.href = 'resum_ia.php?d=' + encodeURIComponent(d); } catch (e) {}
    }).catch(function () { diu(M.error, true); });
  }
  function ordre(txt) {
    var f = norm(txt);
    if (/\bresum|\bresumen/.test(f)) { resum(dia(f)); return; }
    f = f.replace(/^(obre|obrir|obre m|vull|ves a|anar a|abre|abrir|ir a|quiero|ensenya|ensename|muestra|mostrar)\s+(el |la |els |les |los |las |l )?/, '');
    var doc = null; try { doc = pantalla().contentDocument; } catch (e) {}
    var ops = doc ? [].slice.call(doc.querySelectorAll('a.fro[href]')) : [], millor = null, llarg = 0;
    ops.forEach(function (a) {   // l'opció del menú que surt sencera en el que s'ha dit (la de nom més llarg)
      var n = norm(a.lastElementChild ? a.lastElementChild.textContent : a.textContent);
      if (n && (' ' + f + ' ').indexOf(' ' + n + ' ') >= 0 && n.length > llarg) { millor = a; llarg = n.length; }
    });
    if (!millor && f.length >= 4) ops.some(function (a) {   // o el que s'ha dit, dins del nom d'una opció
      var n = norm(a.lastElementChild ? a.lastElementChild.textContent : a.textContent);
      if (n.indexOf(f) >= 0) { millor = a; return true; } return false;
    });
    if (millor) { diu(''); millor.click(); return; }
    diu(M.noentes.replace('%s', txt), true);
  }
  b.addEventListener('click', function () {
    if (S && (S.speaking || S.pending)) { S.cancel(); diu(''); return; }   // si està parlant, el botó el fa callar
    if (rec) { rec.stop(); return; }
    if (!SR) { diu(M.nonav, false); return; }
    rec = new SR(); rec.lang = ll; rec.interimResults = false; rec.maxAlternatives = 1;
    rec.onresult = function (ev) { var t = ev.results[0] && ev.results[0][0] ? ev.results[0][0].transcript : ''; if (t) ordre(t); };
    rec.onerror = function (ev) { diu(ev.error === 'not-allowed' || ev.error === 'service-not-allowed' ? M.micro : (ev.error === 'no-speech' ? M.res : M.error), false); };
    rec.onend = function () { rec = null; b.classList.remove('on'); if (est.textContent === M.escolto) diu(''); };
    b.classList.add('on'); diu(M.escolto);
    try { rec.start(); } catch (e) { rec = null; b.classList.remove('on'); diu(M.error, false); }
  });
})();
