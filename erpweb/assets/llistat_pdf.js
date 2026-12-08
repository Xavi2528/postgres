// 2.584 (08/12/2026, l'usuari: «guardar como (pdf, excel, csv)»): desa en PDF el llistat que es veu a la pantalla, sense passar per la finestra
// d'imprimir. Es fa al navegador: cada .pag és un full; els textos hi van com a text (es poden buscar i copiar), amb Helvetica ajustada a l'amplada
// que tenen a la pantalla; les ratlles i els fons, dibuixats; les imatges, els SVG i els signes que Helvetica no té, com a imatge.
//   F360pdf(titol) → Promise (descarrega «titol AAAA-MM-DD.pdf»)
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
  function full(pag) {
    var P = pag.getBoundingClientRect(), H = P.height * PT, ops = [], imgs = [], feines = [];
    var X = function (x) { return n2((x - P.left) * PT); }, Y = function (y) { return n2(H - (y - P.top) * PT); };
    var rect = function (l, t, w, h) { return X(l) + ' ' + Y(t + h) + ' ' + n2(w * PT) + ' ' + n2(h * PT) + ' re'; };
    var posaImg = function (i, im, r) { imgs.push(im); ops[i] = 'q ' + (ops[i] || '') + n2(r.width * PT) + ' 0 0 ' + n2(r.height * PT) + ' ' + X(r.left) + ' ' + Y(r.top + r.height) + ' cm /I' + (imgs.length - 1) + ' Do Q'; };
    (function va(el, talla) {
      var cs = getComputedStyle(el); if (cs.display === 'none') return;
      var r = el.getBoundingClientRect(), veu = cs.visibility !== 'hidden';
      if (veu && el !== pag && r.width && r.height) {
        var f = color(cs.backgroundColor); if (f) ops.push(f + ' rg ' + rect(r.left, r.top, r.width, r.height) + ' f');
        ['Top', 'Right', 'Bottom', 'Left'].forEach(function (c) {
          var g = parseFloat(cs['border' + c + 'Width']), e = cs['border' + c + 'Style'], k = color(cs['border' + c + 'Color']);
          if (!g || e === 'none' || e === 'hidden' || !k) return;
          var hz = c === 'Top' || c === 'Bottom', y = c === 'Top' ? r.top + g / 2 : r.bottom - g / 2, x = c === 'Left' ? r.left + g / 2 : r.right - g / 2;
          ops.push('q ' + k + ' RG ' + n2(g * PT) + ' w ' + (e === 'dashed' ? '[3 2] 0 d ' : e === 'dotted' ? '[1 1] 0 d ' : '')
            + (hz ? X(r.left) + ' ' + Y(y) + ' m ' + X(r.right) + ' ' + Y(y) + ' l' : X(x) + ' ' + Y(r.top) + ' m ' + X(x) + ' ' + Y(r.bottom) + ' l') + ' S Q');
        });
      }
      var nom = el.tagName.toLowerCase();
      if (nom === 'img' || nom === 'svg' || nom === 'canvas') {
        if (!veu || !r.width || !r.height) return;
        var i = ops.push('') - 1, fes = function (o) { posaImg(i, imatge(r.width, r.height, function (g) { g.drawImage(o, 0, 0, r.width, r.height); }), r); };
        if (nom === 'svg') { var c2 = el.cloneNode(true); c2.setAttribute('xmlns', 'http://www.w3.org/2000/svg'); c2.setAttribute('width', r.width); c2.setAttribute('height', r.height);
          feines.push(carrega('data:image/svg+xml;charset=utf-8,' + encodeURIComponent(new XMLSerializer().serializeToString(c2))).then(fes)); }
        else if (nom === 'canvas') fes(el);
        else feines.push((el.complete && el.naturalWidth ? Promise.resolve(el) : carrega(el.src)).then(fes, function () {}));   // imatge que tampoc es veu a la pantalla
        return;
      }
      if (cs.overflowX !== 'visible' && el !== pag) {   // el que no hi cap queda tallat, com a la pantalla
        talla = talla ? { left: Math.max(talla.left, r.left), top: Math.max(talla.top, r.top), right: Math.min(talla.right, r.right), bottom: Math.min(talla.bottom, r.bottom) } : { left: r.left, top: r.top, right: r.right, bottom: r.bottom };
      }
      [].forEach.call(el.childNodes, function (nd) {
        if (nd.nodeType === 1) { if (!/^(SCRIPT|STYLE|DIALOG)$/.test(nd.tagName)) va(nd, talla); return; }
        if (nd.nodeType !== 3 || !veu) return;
        trossos(nd).forEach(function (x) {
          var t = x[0], q = x[1]; if (!t || !q.width) return;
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
    return Promise.all(feines).then(function () { return { w: P.width * PT, h: H, ops: ops.join('\n'), imgs: imgs }; });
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
  function fesBlob(titol) {
    var ps = [].slice.call(document.querySelectorAll('.pag')), fets = [], c = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
    if (!ps.length) return Promise.reject(new Error('cap full'));
    ps.forEach(function (p, i) { c = c.then(function () { return full(p); }).then(function (f) { fets.push(f); if (i % 10 === 9) return new Promise(function (ok) { setTimeout(ok, 0); }); }); });
    return c.then(function () { return munta(fets, titol); });
  }
  window.F360pdf = function (titol) {
    return fesBlob(titol).then(function (b) {
      var d = new Date(), z = function (x) { return ('0' + x).slice(-2); }, a = document.createElement('a'), u = URL.createObjectURL(b);
      a.href = u; a.download = (titol.replace(/[\\/:*?"<>|]+/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 100) || 'llistat') + ' ' + d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()) + '.pdf';
      document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(u); }, 60000);
    });
  };
  window.F360pdf.blob = fesBlob;
})();
