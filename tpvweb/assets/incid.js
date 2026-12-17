// Caixa 4.30 / ERP 2.601 (08/12/2026, l'usuari): avís parpellejant d'INCIDÈNCIES sense llegir i la seva finestra (llegir, contestar, crear-ne una
// per a un altre treballador, resoldre). El mateix a l'Oficina, a l'Obrador (../tpvweb/assets/incid.js) i a la Caixa. El servidor: erpweb/inc/incid.php.
// 4.32 / 2.607 (l'usuari): «Enviar a un altre treballador», amb un comentari, a un o uns quants dels que tenen Incidències en verd al semàfor (G).
// F360Incid({btn, url(f, qui), qui(), csrf(), txt, foto(id, n), obert(sí/no), cada}) → {mira, obre}
// qui() = el treballador d'ara (null = ningú: sense botó). La finestra és un <dialog open> sense showModal: el teclat flotant hi ha de quedar a sobre.
window.F360Incid = function (o) {
  var B = o.btn, D = null, Q = null, L = [], G = [], resp = 0, env = null, nova = null, n = 0, ocupat = false, avisat = false, tec = 0;
  if (!B) return { mira: function () {}, obre: function () {} };
  var T = function (s) { return (o.txt && o.txt[s]) || s; };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var C = { urg: ['🔴', 'Urgent', '#ffd6d6'], imp: ['🟠', 'Important', '#ffe4c4'], avis: ['🟡', 'Avís', '#fff6c2'], inf: ['🔵', 'Informe', '#dcebfb'] };
  if (!document.getElementById('incCss')) { var s = document.createElement('style'); s.id = 'incCss'; s.textContent =
    '@keyframes incparpa{0%,100%{background:#ff8a80;border-color:#b00000}50%{background:#fff;border-color:#ff8a80}}'
    + 'button.incbtn{background:#fff6c2;color:#000!important;font:700 14px system-ui,sans-serif;border:2px solid #cfb53b;border-radius:6px;padding:3px 12px;margin-left:10px;cursor:pointer;white-space:nowrap}'
    + 'button.incbtn[hidden]{display:none}button.incbtn.on{animation:incparpa 1s infinite;background:#ff8a80}'
    + '#incD{position:fixed;inset:0;width:100%;height:100%;max-width:none;max-height:none;margin:0;padding:0;border:0;background:rgba(0,0,0,.45);z-index:9600;display:flex;align-items:center;justify-content:center;color:#000;font:17px system-ui,sans-serif}'
    + '#incD *{box-sizing:border-box}#incD .ib{background:#fff;border-radius:12px;width:min(980px,97vw);max-height:97%;display:flex;flex-direction:column;overflow:hidden}'
    + '#incD .ic{display:flex;gap:8px;align-items:center;flex-wrap:wrap;background:#fff3c4;border-bottom:2px solid #e0b000;padding:10px 14px}#incD .ic b{flex:1;font-size:20px;min-width:180px}'
    + '#incD button{font:700 17px system-ui,sans-serif;color:#000;background:linear-gradient(#fff,#ece6d7);border:2px solid #cfc8b3;border-radius:9px;padding:9px 14px;cursor:pointer}'
    + '#incD button.v{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}#incD button.r{background:#f6d5d2;border-color:#b3261e}#incD button:disabled{opacity:.5}'
    + '#incD .il{overflow:auto;padding:12px;display:flex;flex-direction:column;gap:12px;min-height:120px}'
    + '#incD .it{border:2px solid #cfc8b3;border-radius:10px;padding:10px 12px;flex:none}#incD .it.no{border:3px solid #b00000}'
    + '#incD .it .q{display:flex;gap:6px 12px;flex-wrap:wrap;font-size:15px;align-items:center}#incD .it .q i{font-style:normal;font-weight:800;border-radius:6px;padding:2px 8px}#incD .it .q u{text-decoration:none;font-weight:800;color:#b00000}'
    + '#incD .it .t{white-space:pre-line;overflow-wrap:anywhere;font-size:20px;line-height:1.35;margin:8px 0}#incD .it img{max-width:100%;max-height:45vh;border-radius:6px;margin:0 8px 8px 0}'
    + '#incD .irep{margin:6px 0 6px 16px;border-left:4px solid #9cc2e5;padding:4px 10px;white-space:pre-line;overflow-wrap:anywhere}#incD .irep.jo{border-color:#2e7d32}#incD .irep small,#incD .ll{display:block;color:#333;font-size:14px}'
    + '#incD .bs{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}#incD textarea{width:100%;font:20px system-ui,sans-serif;color:#000;background:#fff;padding:8px;border:2px solid #6b8fd6;border-radius:8px;margin-top:8px}'
    + '#incD .gr{display:grid;grid-template-columns:repeat(auto-fill,minmax(165px,1fr));gap:8px;max-height:34vh;overflow:auto}#incD .gr button{text-align:left;overflow-wrap:anywhere}#incD .gr .on,#incD .co .on{box-shadow:0 0 0 3px #2e7d32 inset;border-color:#2e7d32}#incD .gr .on{background:#c8e9cb}'
    + '#incD .co{display:flex;gap:8px;flex-wrap:wrap}#incD h3{margin:2px 0;font-size:17px}#incD .er{color:#b00020;font-weight:800;padding:0 14px 8px;margin:0}#incD .er:empty{display:none}'
    + '@media (prefers-reduced-motion:reduce){button.incbtn.on{animation:none}}'; document.head.appendChild(s); }
  function crida(f, dades) {
    var op = { credentials: 'same-origin' };
    if (dades) { var fd = new FormData(); fd.append('csrf', o.csrf()); for (var k in dades) fd.append(k, dades[k]); op.method = 'POST'; op.body = fd; }
    return fetch(o.url(f, D ? Q : o.qui()), op).then(function (r) { return r.json(); }).catch(function () { return { error: T('Sense connexió amb el servidor.') }; });
  }
  function pinta() {
    B.hidden = o.qui() === null || (!!o.nomesAmb && !(n > 0)); B.classList.toggle('on', n > 0);   // Caixa 5.66: nomesAmb = només si n'hi ha sense llegir
    B.textContent = n > 0 ? '⚠ ' + T('Incidències sense llegir') + ': ' + n : '⚠ ' + T('Incidències');
  }
  function mira() {
    var q = o.qui(); if (q === null) { n = 0; pinta(); return Promise.resolve(); }
    if (D) return Promise.resolve();
    return crida('n').then(function (j) { if (o.qui() !== q || D) return; if (j.ningu) { B.hidden = true; return; } if (!j.error) n = j.n; pinta(); if (o.rebut) o.rebut(j); });
  }
  // amb el teclat flotant a la pantalla, la finestra es fa petita i el text que s'escriu queda a la vista
  function teclat() { var k = document.getElementById('tecFlot'), h = k && !k.hidden ? k.offsetHeight + 'px' : ''; if (!D || D.style.paddingBottom === h) return; D.style.paddingBottom = h; var x = D.querySelector('textarea'); if (h && x) x.scrollIntoView({ block: 'center' }); }
  function error(t) { var e = D && D.querySelector('.er'); if (e) e.textContent = t || ''; }
  function escrit() { var x = D && D.querySelector('textarea'); return !!(x && x.value.trim()); }
  function tanca() {
    if (!D) return;
    if (escrit() && !avisat) { avisat = true; error(T('Hi ha un text sense enviar. Torna a prémer Tancar per sortir sense enviar-lo.')); return; }
    clearInterval(tec); D.remove(); D = null; window.removeEventListener('keydown', tecla, true); if (o.obert) o.obert(false); mira();
  }
  function tecla(ev) { if (ev.key === 'Escape') { ev.preventDefault(); ev.stopImmediatePropagation(); if (!ev.repeat) tanca(); } }
  function carrega() { return crida('llista').then(function (j) { if (!D) return; if (j.error) { error(j.error); return; } L = j.l || []; G = j.grup || []; n = j.n || 0; pinta(); mostra(); }); }
  function targeta(x) {
    var c = C[x.conc] || C.avis;
    return '<div class="it' + (x.no ? ' no' : '') + '" data-id="' + x.id + '"><div class="q"><i style="background:' + c[2] + '">' + c[0] + ' ' + esc(T(c[1])) + '</i><span>' + T('Núm.') + ' ' + x.id + ' · ' + esc(x.d) + (x.fi ? ' → ' + esc(x.fi) : '') + '</span>'
      + '<span><b>' + esc(x.usuari) + '</b>' + (x.nom ? ' · ' + esc(x.nom) : '') + '</span>' + (x.per.length ? '<span>➜ ' + T('Per a') + ' <b>' + esc(x.per.join(', ')) + '</b></span>' : '') + (x.no ? '<u>' + T('Sense llegir') + '</u>' : '') + '</div>'
      + '<div class="t">' + esc(x.txt) + '</div>' + (o.foto && x.fotos ? Array.apply(null, Array(x.fotos)).map(function (_, i) { return '<img src="' + esc(o.foto(x.id, i + 1)) + '" alt="">'; }).join('') : '')
      + x.rs.map(function (r) { return '<div class="irep' + (r.treb === Q ? ' jo' : '') + '"><small><b>' + esc(r.n) + '</b> · ' + esc(r.lloc) + ' · ' + esc(r.d) + (r.a && r.a.length ? ' · ➜ ' + T('Enviada a') + ' <b>' + esc(r.a.join(', ')) + '</b>' : '') + '</small>' + esc(r.txt) + '</div>'; }).join('')
      + (x.qui.length ? '<small class="ll">👁 ' + T('Llegida per') + ': ' + esc(x.qui.join(' · ')) + '</small>' : '')
      + (resp === x.id && env ? '<h3>' + T('A qui l\'envies?') + '</h3><div class="gr">' + G.map(function (w) { return '<button type="button" data-a="aqui" data-c="' + w.c + '">👤 ' + esc(w.n) + '</button>'; }).join('') + '</div>'
        + '<textarea rows="3" maxlength="4000" data-tecflot placeholder="' + esc(T('Comentari')) + '"></textarea><div class="bs"><button type="button" class="v" data-a="passa">➤ ' + T('Enviar') + '</button><button type="button" data-a="deixa">' + T('Deixar-ho') + '</button></div>'
        : resp === x.id ? '<textarea rows="3" maxlength="4000" data-tecflot placeholder="' + esc(T('Escriu la resposta')) + '"></textarea><div class="bs"><button type="button" class="v" data-a="envia">➤ ' + T('Enviar la resposta') + '</button><button type="button" data-a="tanca">✔ ' + T('Resolta') + '</button><button type="button" data-a="deixa">' + T('Deixar-ho') + '</button></div>'
        : '<div class="bs">' + (x.no ? '<button type="button" class="v" data-a="llegit">✔ ' + T('Llegida') + '</button>' : '') + (x.res ? '' : '<button type="button" data-a="contesta">↩ ' + T('Contestar o resoldre') + '</button><button type="button" data-a="altre">➜ ' + T('Enviar a un altre treballador') + '</button>') + '</div>') + '</div>';
  }
  function mostra() {
    var pend = L.filter(function (x) { return x.no; }).length, h;
    avisat = false;
    if (nova) h = '<h3>' + T('Per a qui és?') + '</h3><div class="gr"><button type="button" data-a="tots"' + (nova.tots ? ' class="on"' : '') + '>👥 ' + T('Tots els que reben incidències') + '</button>'
        + nova.l.map(function (w) { return '<button type="button" data-a="qui" data-c="' + w.c + '"' + (nova.per.indexOf(w.c) >= 0 ? ' class="on"' : '') + '>👤 ' + esc(w.n) + '</button>'; }).join('') + '</div>'
        + '<h3>' + T('Concepte') + '</h3><div class="co">' + Object.keys(C).map(function (k) { return '<button type="button" data-a="conc" data-c="' + k + '" style="background:' + C[k][2] + '"' + (nova.conc === k ? ' class="on"' : '') + '>' + C[k][0] + ' ' + T(C[k][1]) + '</button>'; }).join('') + '</div>'
        + '<textarea rows="4" maxlength="4000" data-tecflot placeholder="' + esc(T('Descripció del problema')) + '"></textarea><div class="bs"><button type="button" class="v" data-a="crea">➤ ' + T('Enviar la incidència') + '</button><button type="button" data-a="torna">' + T('Deixar-ho') + '</button></div>';
    else h = L.length ? L.map(targeta).join('') : '<p>' + T('No tens cap incidència oberta.') + '</p>';
    D.innerHTML = '<div class="ib"><div class="ic"><b>⚠ ' + T(nova ? 'Nova incidència' : 'Incidències') + '</b>' + (nova ? '' : '<button type="button" class="v" data-a="nova">➕ ' + T('Nova incidència') + '</button>' + (pend > 1 ? '<button type="button" data-a="totes">✔ ' + T('Totes llegides') + '</button>' : ''))
      + '<button type="button" class="r" data-a="surt">✖ ' + T('Tancar') + '</button></div><div class="il">' + h + '</div><p class="er" role="alert"></p></div>';
  }
  function envia(f, dades, fet) {
    if (ocupat) return; ocupat = true; error('');
    crida(f, dades).then(function (j) { ocupat = false; if (!D) return; if (!j || j.error) { error((j && j.error) || T('No s\'ha pogut desar.')); return; } fet(); carrega(); });
  }
  function clic(ev) {
    var b = ev.target.closest('button[data-a]'); if (!b) return;
    var a = b.dataset.a, it = b.closest('.it'), id = it ? +it.dataset.id : 0, x = L.filter(function (y) { return y.id === id; })[0], ta = D.querySelector('textarea'), v = ta ? ta.value.trim() : '';
    if (a === 'surt') { tanca(); return; }
    if (a === 'contesta' || a === 'altre') {
      if (escrit() && !avisat) { avisat = true; error(T('Primer envia la resposta que tens a mitges (o prem Deixar-ho).')); return; }
      if (a === 'altre' && !G.length) { error(T('Cap altre treballador té Incidències en verd al semàfor.')); return; }
      resp = id; env = a === 'altre' ? [] : null; mostra();
      if (env) { D.querySelector('.it[data-id="' + id + '"] .bs').scrollIntoView({ block: 'nearest' }); return; }   // primer es tria a qui: sense obrir el teclat
      ta = D.querySelector('textarea'); ta.focus(); ta.scrollIntoView({ block: 'nearest' }); return; }
    if (a === 'deixa') { resp = 0; mostra(); return; }
    if (a === 'aqui') { var w = +b.dataset.c, p = env.indexOf(w); if (p >= 0) env.splice(p, 1); else env.push(w); b.classList.toggle('on', p < 0); error(''); return; }
    if (a === 'passa') { if (!env.length) { error(T('Tria a quin treballador l\'envies.')); return; } envia('env', { id: id, ur: x.ur, per: env.join(','), txt: v }, function () { resp = 0; }); return; }
    if (a === 'llegit') { if (escrit()) { error(T('Primer envia la resposta que tens a mitges (o prem Deixar-ho).')); return; } envia('llegit', { id: id, ur: x.ur }, function () {}); return; }
    if (a === 'totes') { if (escrit()) { error(T('Primer envia la resposta que tens a mitges (o prem Deixar-ho).')); return; } envia('totes', { ids: L.filter(function (y) { return y.no; }).map(function (y) { return y.id + ':' + y.ur; }).join(',') }, function () {}); return; }
    if (a === 'envia') { if (!v) { error(T('Escriu la resposta.')); ta.focus(); return; } envia('resp', { id: id, ur: x.ur, txt: v }, function () { resp = 0; }); return; }
    if (a === 'tanca') { envia('tanca', { id: id, ur: x.ur, txt: v }, function () { resp = 0; }); return; }
    if (a === 'nova') { if (escrit()) { error(T('Primer envia la resposta que tens a mitges (o prem Deixar-ho).')); return; }
      crida('treb').then(function (j) { if (!D) return; if (j.error) { error(j.error); return; } resp = 0; nova = { l: j.l, per: [], tots: false, conc: 'avis' }; mostra(); }); return; }
    if (a === 'torna') { nova = null; mostra(); return; }
    // triar a qui va i el concepte: només es repinten els botons (el text escrit no es toca)
    if (a === 'tots') { nova.tots = !nova.tots; if (nova.tots) nova.per = []; }
    if (a === 'qui') { var c = +b.dataset.c, i = nova.per.indexOf(c); if (i >= 0) nova.per.splice(i, 1); else nova.per.push(c); nova.tots = false; }
    if (a === 'conc') nova.conc = b.dataset.c;
    if (a === 'tots' || a === 'qui' || a === 'conc') { error('');
      D.querySelectorAll('button[data-a]').forEach(function (z) { var k = z.dataset.a; if (k === 'tots') z.classList.toggle('on', nova.tots); if (k === 'qui') z.classList.toggle('on', nova.per.indexOf(+z.dataset.c) >= 0); if (k === 'conc') z.classList.toggle('on', nova.conc === z.dataset.c); }); return; }
    if (a === 'crea') {
      if (!nova.tots && !nova.per.length) { error(T('Tria per a qui és.')); return; }
      if (!v) { error(T('Escriu la descripció del problema.')); ta.focus(); return; }
      envia('nova', { per: nova.per.join(','), tots: nova.tots ? 1 : '', conc: nova.conc, txt: v }, function () { nova = null; }); }
  }
  function obre() {
    if (D || o.qui() === null) return;
    Q = o.qui(); L = []; resp = 0; env = null; nova = null; ocupat = false;
    D = document.createElement('dialog'); D.id = 'incD'; D.setAttribute('open', ''); D.tabIndex = -1; D.setAttribute('aria-label', T('Incidències')); D.innerHTML = '<div class="ib"><div class="ic"><b>⚠ ' + T('Incidències') + '</b><button type="button" class="r" data-a="surt">✖ ' + T('Tancar') + '</button></div><div class="il">…</div><p class="er" role="alert"></p></div>';
    D.addEventListener('click', clic); D.addEventListener('keydown', function (ev) { ev.stopPropagation(); }); D.addEventListener('input', function () { avisat = false; error(''); });
    document.body.appendChild(D); D.focus(); window.addEventListener('keydown', tecla, true); if (o.obert) o.obert(true); tec = setInterval(teclat, 200);
    carrega();
  }
  B.classList.add('incbtn'); B.addEventListener('click', obre); pinta(); mira(); setInterval(mira, o.cada || 20000);
  return { mira: function () { n = 0; pinta(); return mira(); }, obre: obre };
};
