// 2.584 (08/12/2026, l'usuari: «guardar como (pdf, excel, csv)»): desa en PDF el llistat que es veu a la pantalla, sense passar per la finestra
// d'imprimir. Es fa al navegador: cada .pag és un full; els textos hi van com a text (es poden buscar i copiar), amb Helvetica ajustada a l'amplada
// que tenen a la pantalla; les ratlles i els fons, dibuixats; les imatges, els SVG i els signes que Helvetica no té, com a imatge.
//   F360pdf(titol) → Promise d'un Blob (el desa F360imp.desa, d'impressio.js, que pregunta on)
// 2.585 (l'usuari: «en todas las impresiones por pantalla»): també els documents que no són llistats (albarans, etiquetes, treballadors, menús):
// els .full més llargs que un A4 es parteixen entre files, i F360taula(csv) en treu l'Excel o el CSV (Blob) del que es veu.
(function () {
  'use strict';
  var PT = 0.75;   // px → punts
  var ESP = '€\u0081‚ƒ„…†‡ˆ‰Š‹Œ\u008dŽ\u008f\u0090‘’“”•–—˜™š›œ\u009džŸ';   // 0x80..0x9F de WinAnsi
  var n2 = function (x) { return String(Math.round(x * 100) / 100); };
  function codi(t) {   // text → bytes WinAnsi escapats, o null si hi ha algun signe que no hi és
    var o = '';
    for (var i = 0; i < t.length; i++) {
      var c = t.charCodeAt(i), k = c; if (c === 0x2212 || c === 0x2011) k = 45; else if (c === 0x202f || c === 0x2009) k = 32;
      if (k > 255 || (k >= 128 && k < 160)) { k = ESP.indexOf(t[i]); if (k < 0) return null; k += 128; }
      if (k < 32) k = 32;
      o += k === 40 || k === 41 || k === 92 ? '\\' + String.fromCharCode(k) : String.fromCharCode(k);
    }
    return o;
  }
  function bytes(s) { var b = new Uint8Array(s.length); for (var i = 0; i < s.length; i++) b[i] = s.charCodeAt(i) & 255; return b; }
  function comprimeix(b) {
    if (!window.CompressionStream) return Promise.resolve(null);
    try { return new Response(new Blob([b]).stream().pipeThrough(new CompressionStream('deflate'))).arrayBuffer().then(function (a) { return new Uint8Array(a); }, function () { return null; }); }
    catch (e) { return Promise.resolve(null); }
  }
  function color(c) { var m = /rgba?\(([\d.]+)[, ]+([\d.]+)[, ]+([\d.]+)(?:[, /]+([\d.]+))?/.exec(c || ''); if (!m || (m[4] !== undefined && +m[4] === 0)) return null;
    var a = m[4] === undefined ? 1 : +m[4]; return [1, 2, 3].map(function (i) { return n2((+m[i] * a + 255 * (1 - a)) / 255); }).join(' '); }
  var ctx = document.createElement('canvas').getContext('2d');
  function imatge(amp, alt, pinta) {   // llenç a 3x amb fons blanc → JPEG
    var c = document.createElement('canvas'), k = 3; c.width = Math.max(1, Math.round(amp * k)); c.height = Math.max(1, Math.round(alt * k));
    var g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.scale(k, k); pinta(g);
    return { w: c.width, h: c.height, d: bytes(atob(c.toDataURL('image/jpeg', 0.95).split(',')[1])) };
  }
  function carrega(src) { return new Promise(function (ok, no) { var i = new Image(); i.onload = function () { ok(i); }; i.onerror = function () { no(new Error('imatge')); }; i.src = src; }); }
  // Trossos d'un text, un per ratlla: [text, rectangle]
  function trossos(node) {
    var s = node.data, a = s.search(/\S/); if (a < 0) return [];
    var b = s.replace(/\s+$/, '').length, r = document.createRange(); r.setStart(node, a); r.setEnd(node, b);
    var rs = r.getClientRects(); if (!rs.length) return [];
    var net = function (t) { return t.replace(/[ \t\r\n\f]+/g, ' ').trim(); };
    if (rs.length === 1) return [[net(s.slice(a, b)), rs[0]]];
    var o = [], cur = null;
    for (var i = a; i < b; i++) {
      r.setStart(node, i); r.setEnd(node, i + 1); var q = r.getClientRects()[0]; if (!q || (!q.width && /\s/.test(s[i]))) { if (cur) cur.t += s[i]; continue; }
      if (!cur || Math.abs(q.top - cur.top) > q.height / 2) { cur = { t: '', top: q.top, left: q.left, right: q.right, height: q.height }; o.push(cur); }
      cur.t += s[i]; if (/\S/.test(s[i])) cur.right = Math.max(cur.right, q.right);
    }
    return o.map(function (x) { return [net(x.t), { left: x.left, top: x.top, width: x.right - x.left, height: x.height }]; });
  }
  // tros (només documents sense fulls fets): {y0, y1 des de dalt de pag, e escala, w i h del paper, dalt marge} en px
  function full(pag, tros) {
    var P = pag.getBoundingClientRect(), esc = tros ? tros.e : 1, PT = 0.75 * esc, W = tros ? tros.w * 0.75 : P.width * PT, H = tros ? tros.h * 0.75 : P.height * PT, ops = [], imgs = [], feines = [];
    var dx = tros ? (W - P.width * PT) / 2 : 0, dy = tros ? tros.dalt * 0.75 - tros.y0 * PT : 0;
    var X = function (x) { return n2(dx + (x - P.left) * PT); }, Y = function (y) { return n2(H - dy - (y - P.top) * PT); };
    var foraTros = function (r) { return tros && ((r.top + r.height / 2 - P.top) < tros.y0 || (r.top + r.height / 2 - P.top) >= tros.y1); };
    var rect = function (l, t, w, h) { return X(l) + ' ' + Y(t + h) + ' ' + n2(w * PT) + ' ' + n2(h * PT) + ' re'; };
    var posaImg = function (i, im, r) { imgs.push(im); ops[i] = 'q ' + (ops[i] || '') + n2(r.width * PT) + ' 0 0 ' + n2(r.height * PT) + ' ' + X(r.left) + ' ' + Y(r.top + r.height) + ' cm /I' + (imgs.length - 1) + ' Do Q'; };
    (function va(el, talla) {
      var cs = getComputedStyle(el); if (cs.display === 'none') return;
      var r = el.getBoundingClientRect(), veu = cs.visibility !== 'hidden';
      if (veu && el !== pag && (r.width || r.height) && cs.display !== 'contents' && !(tros && (r.bottom - P.top <= tros.y0 || r.top - P.top >= tros.y1))) {
        if (tros) r = { left: r.left, right: r.right, width: r.width, top: Math.max(r.top, P.top + tros.y0), bottom: Math.min(r.bottom, P.top + tros.y1) }; if (tros) r.height = r.bottom - r.top;
        var rad = parseFloat(cs.borderTopLeftRadius) || 0, g0 = parseFloat(cs.borderTopWidth) || 0;
        if (rad && /%/.test(cs.borderTopLeftRadius)) rad = rad / 100 * Math.min(r.width, r.height);
        if (rad && g0 && parseFloat(cs.borderLeftWidth)) {   // rodones i requadres amb les puntes rodones
          var l = r.left + g0 / 2, t0 = r.top + g0 / 2, d = r.right - g0 / 2, b0 = r.bottom - g0 / 2, R = Math.min(rad, (d - l) / 2, (b0 - t0) / 2), k1 = R * 0.4477, p = function (x, y) { return X(x) + ' ' + Y(y) + ' '; }, fo = color(cs.backgroundColor);
          ops.push('q ' + (color(cs.borderTopColor) || '0 0 0') + ' RG ' + (fo ? fo + ' rg ' : '') + n2(g0 * PT) + ' w ' + p(l + R, t0) + 'm ' + p(d - R, t0) + 'l ' + p(d - k1, t0) + p(d, t0 + k1) + p(d, t0 + R) + 'c ' + p(d, b0 - R) + 'l ' + p(d, b0 - k1) + p(d - k1, b0) + p(d - R, b0) + 'c '
            + p(l + R, b0) + 'l ' + p(l + k1, b0) + p(l, b0 - k1) + p(l, b0 - R) + 'c ' + p(l, t0 + R) + 'l ' + p(l, t0 + k1) + p(l + k1, t0) + p(l + R, t0) + 'c h ' + (fo ? 'B' : 'S') + ' Q');
        } else {
        var f = r.width && r.height && color(cs.backgroundColor); if (f) ops.push(f + ' rg ' + rect(r.left, r.top, r.width, r.height) + ' f');
        ['Top', 'Right', 'Bottom', 'Left'].forEach(function (c) {
          var g = parseFloat(cs['border' + c + 'Width']), e = cs['border' + c + 'Style'], k = color(cs['border' + c + 'Color']);
          if (!g || e === 'none' || e === 'hidden' || !k) return;
          var hz = c === 'Top' || c === 'Bottom', y = c === 'Top' ? r.top + g / 2 : r.bottom - g / 2, x = c === 'Left' ? r.left + g / 2 : r.right - g / 2;
          ops.push('q ' + k + ' RG ' + n2(g * PT) + ' w ' + (e === 'dashed' ? '[3 2] 0 d ' : e === 'dotted' ? '[1 1] 0 d ' : '')
            + (hz ? X(r.left) + ' ' + Y(y) + ' m ' + X(r.right) + ' ' + Y(y) + ' l' : X(x) + ' ' + Y(r.top) + ' m ' + X(x) + ' ' + Y(r.bottom) + ' l') + ' S Q');
        }); }
      }
      var nom = el.tagName.toLowerCase();
      if (nom === 'img' || nom === 'svg' || nom === 'canvas') {
        if (!veu || !r.width || !r.height || foraTros(r)) return;
        var i = ops.push('') - 1, fes = function (o) { posaImg(i, imatge(r.width, r.height, function (g) {
          var nw = o.naturalWidth || r.width, nh = o.naturalHeight || r.height, of = nom === 'img' ? cs.objectFit : 'fill', z = of === 'contain' ? Math.min(r.width / nw, r.height / nh) : of === 'cover' ? Math.max(r.width / nw, r.height / nh) : 0;
          if (z) g.drawImage(o, (r.width - nw * z) / 2, (r.height - nh * z) / 2, nw * z, nh * z); else g.drawImage(o, 0, 0, r.width, r.height); }), r); };
        if (nom === 'svg') { var c2 = el.cloneNode(true); c2.setAttribute('xmlns', 'http://www.w3.org/2000/svg'); c2.setAttribute('width', r.width); c2.setAttribute('height', r.height); c2.style.width = r.width + 'px'; c2.style.height = r.height + 'px';
          feines.push(carrega('data:image/svg+xml;charset=utf-8,' + encodeURIComponent(new XMLSerializer().serializeToString(c2))).then(fes)); }
        else if (nom === 'canvas') fes(el);
        else feines.push((el.complete && el.naturalWidth ? Promise.resolve(el) : carrega(el.src)).then(fes, function () {}));   // imatge que tampoc es veu a la pantalla
        return;
      }
      if (cs.overflowX !== 'visible' && el !== pag) {   // el que no hi cap queda tallat, com a la pantalla
        talla = talla ? { left: Math.max(talla.left, r.left), top: Math.max(talla.top, r.top), right: Math.min(talla.right, r.right), bottom: Math.min(talla.bottom, r.bottom) } : { left: r.left, top: r.top, right: r.right, bottom: r.bottom };
      }
      [].forEach.call(el.childNodes, function (nd) {
        if (nd.nodeType === 1) { if (!/^(SCRIPT|STYLE|DIALOG)$/.test(nd.tagName) && !nd.classList.contains('eines') && nd.id !== 'f360imp') va(nd, talla); return; }
        if (nd.nodeType !== 3 || !veu) return;
        trossos(nd).forEach(function (x) {
          var t = x[0], q = x[1]; if (!t || !q.width || foraTros(q)) return;
          if (cs.textTransform === 'uppercase') t = t.toUpperCase();
          var mida = parseFloat(cs.fontSize), neg = parseInt(cs.fontWeight, 10) >= 600, cur = /italic|oblique/.test(cs.fontStyle), est = (cur ? 'italic ' : '') + (neg ? 'bold ' : '') + mida + 'px ';
          ctx.font = est + cs.fontFamily; var m = ctx.measureText(t), A = m.fontBoundingBoxAscent || mida * 0.93, D = m.fontBoundingBoxDescent || mida * 0.22;
          var base = q.top + (q.height - A - D) / 2 + A, fora = talla && (q.left < talla.left - 0.5 || q.left + q.width > talla.right + 0.5 || q.top < talla.top - 2 || q.top + q.height > talla.bottom + 2);
          if (talla && (q.left >= talla.right || q.left + q.width <= talla.left || q.top >= talla.bottom || q.top + q.height <= talla.top)) return;
          var tall = fora ? rect(talla.left, talla.top, talla.right - talla.left, talla.bottom - talla.top) + ' W n ' : '', b = codi(t), k = color(cs.color) || '0 0 0';
          if (b === null) {   // signes que Helvetica no té (✔, ⚠, emojis...)
            posaImg(ops.push(tall) - 1, imatge(q.width, q.height, function (g) { g.font = est + cs.fontFamily; g.fillStyle = cs.color; g.textBaseline = 'alphabetic'; g.fillText(t, 0, base - q.top); }), q); return;
          }
          ctx.font = est + 'Arial, Helvetica, sans-serif'; var w = ctx.measureText(t).width || q.width;
          var txt = 'BT /F' + ((neg ? 1 : 0) + (cur ? 2 : 0)) + ' ' + n2(mida * PT) + ' Tf ' + n2(100 * q.width / w) + ' Tz ' + k + ' rg ' + X(q.left) + ' ' + Y(base) + ' Td (' + b + ') Tj ET';
          ops.push(tall ? 'q ' + tall + txt + ' Q' : txt);
        });
      });
    })(pag, null);
    return Promise.all(feines).then(function () { return { w: W, h: H, ops: ops.join('\n'), imgs: imgs }; });
  }
  function munta(fulls, titol) {
    var parts = [], pos = [], mida = 0, nObj = 0;
    var afegeix = function (x) { var b = typeof x === 'string' ? bytes(x) : x; parts.push(b); mida += b.length; };
    var obj = function (id, dic, dades) { pos[id] = mida; afegeix(id + ' 0 obj\n' + dic + '\n'); if (dades) { afegeix('stream\n'); afegeix(dades); afegeix('\nendstream\n'); } afegeix('endobj\n'); };
    afegeix('%PDF-1.4\n%\xe2\xe3\xcf\xd3\n');
    // 1 catàleg · 2 pàgines · 3 informació · 4-7 lletres
    nObj = 7; var fills = [];
    ['Helvetica', 'Helvetica-Bold', 'Helvetica-Oblique', 'Helvetica-BoldOblique'].forEach(function (f, i) { obj(4 + i, '<</Type/Font/Subtype/Type1/BaseFont/' + f + '/Encoding/WinAnsiEncoding>>'); });
    var cadena = Promise.resolve();
    fulls.forEach(function (p) {
      cadena = cadena.then(function () { var b = bytes(p.ops); return comprimeix(b).then(function (z) {
        var xo = p.imgs.map(function (im, i) { var id = ++nObj; obj(id, '<</Type/XObject/Subtype/Image/Width ' + im.w + '/Height ' + im.h + '/ColorSpace/DeviceRGB/BitsPerComponent 8/Filter/DCTDecode/Length ' + im.d.length + '>>', im.d); return '/I' + i + ' ' + id + ' 0 R'; });
        var c = ++nObj; obj(c, '<<' + (z ? '/Filter/FlateDecode' : '') + '/Length ' + (z || b).length + '>>', z || b);
        var g = ++nObj; obj(g, '<</Type/Page/Parent 2 0 R/MediaBox[0 0 ' + n2(p.w) + ' ' + n2(p.h) + ']/Contents ' + c + ' 0 R/Resources<</Font<</F0 4 0 R/F1 5 0 R/F2 6 0 R/F3 7 0 R>>' + (xo.length ? '/XObject<<' + xo.join('') + '>>' : '') + '>>>>');
        fills.push(g + ' 0 R');
      }); });
    });
    return cadena.then(function () {
      obj(2, '<</Type/Pages/Count ' + fills.length + '/Kids[' + fills.join(' ') + ']>>'); obj(1, '<</Type/Catalog/Pages 2 0 R>>');
      obj(3, '<</Title(' + (codi(titol) || 'Llistat') + ')/Producer(fleca360)>>');
      var x = mida, t = 'xref\n0 ' + (nObj + 1) + '\n0000000000 65535 f \n'; for (var i = 1; i <= nObj; i++) t += ('0000000000' + pos[i]).slice(-10) + ' 00000 n \n';
      afegeix(t + 'trailer\n<</Size ' + (nObj + 1) + '/Root 1 0 R/Info 3 0 R>>\nstartxref\n' + x + '\n%%EOF\n');
      return new Blob(parts, { type: 'application/pdf' });
    });
  }
  function fulls() { var p = [].slice.call(document.querySelectorAll('div.pag')); if (!p.length) p = [].slice.call(document.querySelectorAll('.full')); return p.length ? p : [document.body]; }
  // Els .pag ja són fulls; la resta (.full o la pàgina sencera) va en A4, dret o ajagut, i es parteix on no talli cap fila ni cap ratlla de text
  function trossosDoc() {
    var MM = 96 / 25.4, o = [];
    fulls().forEach(function (p) {
      if (p.matches('div.pag')) { o.push([p, null]); return; }
      var r = p.getBoundingClientRect(), ajagut = r.width > 225 * MM, w = (ajagut ? 297 : 210) * MM, h = (ajagut ? 210 : 297) * MM, e = Math.min(1, w / r.width), marge = 10 * MM;
      if (r.height * e <= h + 2) { o.push([p, { y0: 0, y1: r.height + 1, e: e, w: w, h: h, dalt: 0 }]); return; }
      var caixes = [].filter.call(p.querySelectorAll('tr,li,p,h1,h2,img,svg,dt,dd,.cap,.signa'), function (x) { return !x.closest('.eines') && !x.querySelector('li,tr'); }).map(function (x) { var b = x.getBoundingClientRect(); return [b.top - r.top, b.bottom - r.top]; }).filter(function (b) { return b[1] > b[0]; });
      var fi = caixes.reduce(function (m, b) { return Math.max(m, b[1]); }, 0) + 2, y = 0;
      while (y < fi) {
        var dalt = y ? marge : 0, cap = (h - dalt - marge) / e, y1 = y + cap;
        if (y1 >= fi) y1 = r.height + 1;
        else for (var v = 0; v < 50; v++) { var tall = caixes.filter(function (b) { return b[0] < y1 - 0.5 && b[1] > y1 + 0.5 && b[0] > y + 1; }); if (!tall.length) break; y1 = Math.min.apply(null, tall.map(function (b) { return b[0]; })); }
        o.push([p, { y0: y, y1: y1, e: e, w: w, h: h, dalt: dalt }]); y = y1;
      }
    });
    return o;
  }
  function fesBlob(titol) {
    var ps = trossosDoc(), fets = [], c = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
    if (!ps.length) return Promise.reject(new Error('cap full'));
    ps.forEach(function (p, i) { c = c.then(function () { return full(p[0], p[1]); }).then(function (f) { fets.push(f); if (i % 10 === 9) return new Promise(function (ok) { setTimeout(ok, 0); }); }); });
    return c.then(function () { return munta(fets, titol); });
  }
  window.F360pdf = fesBlob;

  // ---- Excel / CSV del document que es veu: les files de les taules tal com són; la resta de textos, per alçada i en la columna on són ----
  function files() {
    var o = [], net = function (t) { return t.replace(/\s+/g, ' ').trim(); };
    fulls().forEach(function (p) {
      var P = p.getBoundingClientRect(), ls = [], sol = [];
      [].forEach.call(p.querySelectorAll('tr'), function (tr) {
        var r = tr.getBoundingClientRect(), c = []; if (!r.height) return;
        [].forEach.call(tr.cells, function (td) { var cs = getComputedStyle(td); c.push({ v: net(td.innerText), d: /right|end/.test(cs.textAlign), b: td.tagName === 'TH' || parseInt(cs.fontWeight, 10) >= 600 }); for (var i = 1; i < td.colSpan; i++) c.push(null); });
        ls.push({ y: r.top + r.height / 2, x: 0, c: c });
      });
      var w = document.createTreeWalker(p, NodeFilter.SHOW_TEXT), nd;
      while ((nd = w.nextNode())) {
        var el = nd.parentElement; if (!/\S/.test(nd.data) || el.closest('table,script,style,dialog,svg,.eines,#f360imp')) continue;
        var cs = getComputedStyle(el); if (cs.visibility === 'hidden') continue;
        var e = el.closest('.e'), cx = (e || el).getBoundingClientRect().left;
        trossos(nd).forEach(function (t) { sol.push({ y: t[1].top + t[1].height / 2, x: e ? cx : t[1].left, v: t[0], d: !!e && cs.textAlign === 'right', b: parseInt(cs.fontWeight, 10) >= 600 }); });
      }
      var xs = [], qr = !ls.length && p.querySelector('.e');   // formats de FACWIN: cada camp té la seva columna
      if (qr) sol.map(function (s) { return s.x; }).sort(function (a, b) { return a - b; }).forEach(function (x) { if (!xs.length || x - xs[xs.length - 1] > 14) xs.push(x); });
      sol.sort(function (a, b) { return a.y - b.y || a.x - b.x; });
      var cur = null;
      sol.forEach(function (s) {
        if (!cur || s.y - cur.y > 5) { cur = { y: s.y, c: [], t: [] }; ls.push(cur); }
        cur.t.push(s);
      });
      ls.forEach(function (l) {
        if (!l.t) return;
        l.t.sort(function (a, b) { return a.x - b.x; }).forEach(function (s) {
          if (!qr) { l.c.push(s); return; }
          var i = 0; while (i + 1 < xs.length && xs[i + 1] <= s.x + 0.5) i++;
          if (l.c[i]) { l.c[i] = { v: l.c[i].v + ' ' + s.v, d: false, b: s.b }; } else l.c[i] = s;
        });
      });
      ls.sort(function (a, b) { return a.y - b.y; }).forEach(function (l) { if (l.c.some(function (c) { return c && c.v; })) o.push(l.c); });
    });
    // decimals amb coma o amb punt: ho diuen les xifres del mateix document (1,250 kg no és 1250)
    var coma = 0, punt = 0; o.forEach(function (f) { f.forEach(function (c) { if (c && c.d) { if (/,\d{1,2}\s*[€%]?$/.test(c.v)) coma++; if (/\.\d{1,2}\s*[€%]?$/.test(c.v)) punt++; } }); });
    var dec = coma > punt ? ',' : punt > coma ? '.' : '';
    o.forEach(function (f) { for (var i = 0; i < f.length; i++) { var c = f[i]; if (!c || !c.d) continue;
      var v = c.v.replace(/[\s€%]/g, ''), n = null;
      if (/^-?(0|[1-9]\d*)$/.test(v)) n = v;
      else if (dec && new RegExp('^-?(\\d+|\\d{1,3}(\\' + (dec === ',' ? '.' : ',') + '\\d{3})+)(\\' + dec + '\\d+)?$').test(v) && !/^-?0\d/.test(v)) n = v.split(dec === ',' ? '.' : ',').join('').replace(',', '.');
      if (n !== null && n.replace(/\D/g, '').length <= 15) f[i] = { v: c.v, n: n, b: c.b }; } });
    return o;
  }
  var CRC = null;
  function crc(b) { if (!CRC) { CRC = []; for (var n = 0; n < 256; n++) { var c = n; for (var k = 0; k < 8; k++) c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; CRC[n] = c >>> 0; } } var r = -1; for (var i = 0; i < b.length; i++) r = CRC[(r ^ b[i]) & 255] ^ (r >>> 8); return (r ^ -1) >>> 0; }
  function zip(fs) {   // ZIP sense comprimir
    var le = function (v, n) { var s = []; for (var i = 0; i < n; i++) { s.push(v & 255); v = Math.floor(v / 256); } return s; }, parts = [], cen = [], pos = 0;
    fs.forEach(function (f) { var nom = bytes(f[0]), d = new TextEncoder().encode(f[1]), c = [].concat(le(20, 2), le(0, 2), le(0, 2), le(0, 2), le(0x21, 2), le(crc(d), 4), le(d.length, 4), le(d.length, 4), le(nom.length, 2), le(0, 2));
      parts.push(new Uint8Array([80, 75, 3, 4].concat(c)), nom, d); cen.push(new Uint8Array([80, 75, 1, 2, 20, 0].concat(c, le(0, 2), le(0, 2), le(0, 2), le(0, 4), le(pos, 4))), nom); pos += 30 + nom.length + d.length; });
    var mc = cen.reduce(function (s, x) { return s + x.length; }, 0);
    return new Blob(parts.concat(cen, [new Uint8Array([80, 75, 5, 6, 0, 0, 0, 0].concat(le(fs.length, 2), le(fs.length, 2), le(mc, 4), le(pos, 4), [0, 0]))]), { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
  }
  function taula(csv) {
    var fs = files();
    if (csv) return new Blob(['\ufeff' + fs.map(function (f) { return Array.from(f, function (c) { var v = !c ? '' : c.n !== undefined ? c.n.replace('.', ',') : /^[=+@-]/.test(c.v) ? "'" + c.v : c.v; return /[;"\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }).join(';'); }).join('\r\n') + '\r\n'], { type: 'text/csv;charset=utf-8' });
    var X = function (t) { return t.replace(/[\x00-\x08\x0b\x0c\x0e-\x1f]/g, '').replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var col = function (i) { var s = ''; for (i++; i > 0; i = Math.floor((i - 1) / 26)) s = String.fromCharCode(65 + (i - 1) % 26) + s; return s; }, amp = [];
    var rs = fs.map(function (f, r) { return '<row r="' + (r + 1) + '">' + Array.from(f, function (c, i) { if (!c || !c.v) return ''; if (f.length > 1) amp[i] = Math.max(amp[i] || 8, Math.min(50, c.v.length + 2)); var a = '<c r="' + col(i) + (r + 1) + '" s="' + (c.b ? 1 : 0) + '"';
      return c.n !== undefined ? a + '><v>' + c.n + '</v></c>' : a + ' t="inlineStr"><is><t xml:space="preserve">' + X(c.v) + '</t></is></c>'; }).join('') + '</row>'; }).join('');
    var cap = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>', ns = 'http://schemas.openxmlformats.org/', M = ns + 'spreadsheetml/2006/main', OR = ns + 'officeDocument/2006/relationships', PR = ns + 'package/2006/relationships', ct = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
    var cols = Array.from(amp, function (w, i) { return '<col min="' + (i + 1) + '" max="' + (i + 1) + '" width="' + (w || 8) + '" customWidth="1"/>'; }).join('');
    return zip([
      ['[Content_Types].xml', cap + '<Types xmlns="' + ns + 'package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="' + ct + 'sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="' + ct + 'worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="' + ct + 'styles+xml"/></Types>'],
      ['_rels/.rels', cap + '<Relationships xmlns="' + PR + '"><Relationship Id="rId1" Type="' + OR + '/officeDocument" Target="xl/workbook.xml"/></Relationships>'],
      ['xl/workbook.xml', cap + '<workbook xmlns="' + M + '" xmlns:r="' + OR + '"><sheets><sheet name="fleca360" sheetId="1" r:id="rId1"/></sheets></workbook>'],
      ['xl/_rels/workbook.xml.rels', cap + '<Relationships xmlns="' + PR + '"><Relationship Id="rId1" Type="' + OR + '/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' + OR + '/styles" Target="styles.xml"/></Relationships>'],
      ['xl/styles.xml', cap + '<styleSheet xmlns="' + M + '"><fonts count="2"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs></styleSheet>'],
      ['xl/worksheets/sheet1.xml', cap + '<worksheet xmlns="' + M + '">' + (cols ? '<cols>' + cols + '</cols>' : '') + '<sheetData>' + rs + '</sheetData></worksheet>']
    ]);
  }
  window.F360taula = taula;
})();
