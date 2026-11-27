// Impressió a la impressora assignada (2.149, 27/11/2026; veure erpweb/inc/impressores.php).
// Es carrega a totes les pàgines de l'Oficina, l'Obrador i la caixa. Canvia window.print(): si el document d'aquesta pàgina té impressora
// per a aquest aparell (Utilitats › Impressores), s'envia al programa «fleca360 Impressió» de l'ordinador de la impressora; si no, la
// finestra d'imprimir del navegador, com sempre. També les finestres que s'obren per imprimir (tiquet sense connexió, etiquetes...).
(function () {
  'use strict';
  if (window.__f360imp) return; window.__f360imp = true;
  var me = document.currentScript, API = new URL('../imp_envia.php', me ? me.src : location.href).href;
  // Quin document és cada pàgina
  var PAG = {
    'ticket.php': 'tpv_tiquet', 'caja.php': 'tpv_tiquet', 'albtic.php': 'tpv_albtic', 'cerrar.php': 'tpv_z', 'parcial.php': 'tpv_parcial',
    'previsio.php': 'tpv_previsio', 'regul.php': 'tpv_regul',
    'albara_imp.php': 'ofi_albara', 'factura_imp.php': 'ofi_factura', 'compra_imp.php': 'ofi_compra',
    'obfab.php': 'obr_fab', 'produccio_imp.php': 'obr_repart', 'obpicking.php': 'obr_repart', 'appcc.php': 'obr_appcc'
  };
  function docDe(w) {
    if (w.__f360doc) return w.__f360doc;
    var p = (w.location.pathname || '').split('/'), f = p.pop() || '', app = p.pop() || '';
    if (f === 'llistart_imp.php' && /[?&]tipus=eti\b/.test(w.location.search)) return 'ofi_etiqueta';
    return PAG[f] || (app === 'tpvweb' ? 'tpv_altres' : 'ofi_llistat');
  }
  var cache = {};
  function mira(doc) {
    if (!cache[doc]) cache[doc] = fetch(API + '?a=mira&doc=' + encodeURIComponent(doc), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).catch(function () { return { cap: 1 }; });
    return cache[doc];
  }
  // Avís petit a baix (no fa servir res de la pàgina)
  function avis(w, txt, err, ms) {
    try {
      var d = w.document, el = d.getElementById('f360imp');
      if (!el) { el = d.createElement('div'); el.id = 'f360imp'; d.body.appendChild(el); }
      el.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:99999;padding:10px 18px;border-radius:8px;font:15px Arial,sans-serif;'
        + 'box-shadow:0 4px 18px rgba(0,0,0,.35);color:#fff;background:' + (err ? '#b3261e' : '#2e7d32') + ';max-width:90vw';
      el.className = 'np'; el.textContent = txt; clearTimeout(el._t);
      if (ms) el._t = setTimeout(function () { el.remove(); }, ms);
    } catch (e) {}
  }
  // Còpia del document per imprimir: sense scripts, sense les barres de la pantalla (.eines, .np) i amb l'adreça base per a imatges i estils
  function html(w) {
    var d = w.document, c = d.documentElement.cloneNode(true);
    c.querySelectorAll('script,.eines,.np,#f360imp,dialog').forEach(function (n) { n.remove(); });
    var head = c.querySelector('head'); if (!head) { head = d.createElement('head'); c.insertBefore(head, c.firstChild); }
    var b = d.createElement('base'); b.href = d.baseURI; head.insertBefore(b, head.firstChild);
    var st = d.createElement('style'); st.textContent = 'body{background:#fff!important}'; head.appendChild(st);
    // els valors escrits als camps (no són a l'HTML)
    var orig = d.querySelectorAll('input,textarea,select'), copia = c.querySelectorAll('input,textarea,select');
    for (var i = 0; i < orig.length && i < copia.length; i++) {
      var o = orig[i], k = copia[i];
      if (o.tagName === 'SELECT') { [].forEach.call(k.options, function (op, j) { if (o.options[j] && o.options[j].selected) op.setAttribute('selected', ''); else op.removeAttribute('selected'); }); }
      else if (o.type === 'checkbox' || o.type === 'radio') { if (o.checked) k.setAttribute('checked', ''); else k.removeAttribute('checked'); }
      else if (o.tagName === 'TEXTAREA') k.textContent = o.value; else k.setAttribute('value', o.value);
    }
    return '<!doctype html>' + c.outerHTML;
  }
  function text(w) {
    var b = w.document.body; if (!b) return '';
    var ocults = [].slice.call(b.querySelectorAll('.eines,.np,#f360imp,script,dialog')).filter(function (n) { return n.style.display !== 'none'; });
    ocults.forEach(function (n) { n.__d = n.style.display; n.style.display = 'none'; });
    var t = b.innerText;
    ocults.forEach(function (n) { n.style.display = n.__d; });
    return t.replace(/\n{3,}/g, '\n\n').trim();
  }
  function seguiment(w, id, on) {
    var n = 0;
    (function torna() {
      if (++n > 40) { avis(w, '⏳ ' + on + ': encara no ha dit res. Mira que l\'ordinador estigui engegat.', true, 8000); return; }
      setTimeout(function () {
        fetch(API + '?a=estat&id=' + id, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (e) {
          if (e.estat === 'F') avis(w, '✔ Imprès a ' + on, false, 3500);
          else if (e.estat === 'E') avis(w, '✗ ' + on + ': ' + (e.error || 'error'), true, 10000);
          else torna();
        }).catch(torna);
      }, 1000);
    })();
  }
  function imprimir(w, original) {
    var doc = docDe(w);
    return mira(doc).then(function (m) {
      if (!m || m.cap || !m.imp) { original(); return; }
      var on = m.imp + (m.pc ? ' (' + m.pc + ')' : '');
      if (!+m.connectat) { avis(w, '✗ L\'ordinador ' + (m.pc || '') + ' de la impressora no està connectat: surt la finestra del navegador.', true, 7000); setTimeout(original, 400); return; }
      avis(w, '🖨️ Enviant a ' + on + '...');
      var fd = new FormData(); fd.append('a', 'envia'); fd.append('doc', doc); fd.append('titol', w.document.title || '');
      fd.append('html', html(w)); fd.append('text', text(w));
      return fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
        if (r.ok) { avis(w, '🖨️ Enviat a ' + on); seguiment(w, r.id, on); return; }
        if (r.cap) { original(); return; }
        avis(w, '✗ ' + (r.error || 'No s\'ha pogut enviar') + ' · surt la finestra del navegador', true, 7000); setTimeout(original, 400);
      });
    }).catch(function () { original(); });
  }
  function enganxa(w) {
    try {
      if (!w || w.__f360print) return; var orig = w.print;
      w.__f360print = true;
      w.print = function () { imprimir(w, function () { orig.call(w); }); };
    } catch (e) {}
  }
  enganxa(window);
  mira(docDe(window));   // es pregunta ja, perquè en prémer Imprimir vagi de pressa
  // Finestres noves en blanc que s'omplen amb document.write i s'imprimeixen (tiquet sense connexió, etiquetes, producció):
  // agafen el document de la pàgina que les obre, o window.__f360docFinestra si la pàgina en diu un altre.
  var obre = window.open;
  window.open = function (url) {
    var w = obre.apply(window, arguments);
    if (w && (!url || url === 'about:blank')) {
      try { w.__f360doc = window.__f360docFinestra || docDe(window); enganxa(w); } catch (e) {}
      window.__f360docFinestra = null;
    }
    return w;
  };
  window.F360imp = { docDe: docDe, mira: mira };
})();
