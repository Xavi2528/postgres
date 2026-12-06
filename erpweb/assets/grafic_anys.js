// Gràfic per anys de Clients i Proveïdors (inc/grafic_anys.php). 25/11/2026 (l'usuari): caselles «Tots» + una per any.
(function () {
  'use strict';
  // paleta categòrica validada (ordre fix). El color va lligat a l'ANY (any mod 8): anys seguits, colors ben diferents,
  // i un any no canvia de color quan se'n marquen o desmarquen d'altres.
  var COLORS = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#6250d6', '#e34948'];
  function color(a) { return COLORS[((a % 8) + 8) % 8]; }
  function eur(v, dec) { return v.toLocaleString('es-ES', { minimumFractionDigits: dec, maximumFractionDigits: dec }); }
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt !== undefined) e.textContent = txt; return e; }

  document.querySelectorAll('.ganys:not([data-fet])').forEach(function (g) {
    g.dataset.fet = '1';
    var F = JSON.parse(g.dataset.g || '[]'), ANYS = (g.dataset.anys || '').split(',').map(Number), TX = JSON.parse(g.dataset.tx || '{}'), M = TX.mes || [];
    var tots = g.querySelector('.gTots'), xs = g.querySelectorAll('.gAny'), vista = g.querySelector('.gvista'), taula = g.querySelector('.gtaula');
    var tot = function (r) { return r.m.reduce(function (s, v) { return s + v; }, 0); };

    // 2.540 (l'usuari): «Sèrie A» marcada, només la A; sense marcar, A + B. «Albarans» marcada, albarans; sense marcar, factures (o tiquets, si és una botiga)
    var serA = g.querySelector('.gSerA'), alb = g.querySelector('.gAlb'), que = g.querySelector('.gque'), base = g.dataset.base || '';
    function suma() { var nomesA = serA && serA.checked, k = alb && alb.checked ? 'a' : base, o = {};
      if (que) que.textContent = '→ ' + TX[k] + (serA ? (nomesA ? ' A' : ' A + B') : '');
      var D = ANYS.map(function (a) { return o[a] = { a: a, m: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0] }; });
      F.forEach(function (r) { if (r.k !== k || (k && nomesA && r.s !== 'A')) return;
        if (o[r.a]) r.m.forEach(function (v, i) { o[r.a].m[i] = Math.round((o[r.a].m[i] + v) * 100) / 100; }); });
      return D; }

    function pinta() {
      var sel = suma().filter(function (r) { return tots.checked || g.querySelector('.gAny[value="' + r.a + '"]').checked; });
      vista.innerHTML = ''; taula.innerHTML = '';
      if (!sel.length) { vista.appendChild(el('p', 'mut', TX.cap)); return; }
      // colors repetits (anys separats 8 o més) o més de 8 anys: una barra per any
      var usats = {}, repe = sel.some(function (r) { var c = color(r.a); if (usats[c]) return true; usats[c] = 1; return false; });
      if (sel.length > 8 || repe) {
        var maxA = Math.max.apply(null, sel.map(tot)) || 1, gr = el('div', 'grafic gtots'); gr.style.gridTemplateColumns = 'repeat(' + sel.length + ',1fr)';
        sel.forEach(function (r) { var v = tot(r), b = el('div', 'bar'); b.title = r.a + ': ' + eur(v, 2) + ' €';
          b.appendChild(el('em', '', v ? eur(v, 0) : '')); var s = el('span'); s.style.height = (v / maxA * 100) + '%'; b.appendChild(s); b.appendChild(el('small', '', String(r.a))); gr.appendChild(b); });
        vista.appendChild(gr);
      } else {
        var ley = el('div', 'gley'), max = 0;
        sel.forEach(function (r) { r.m.forEach(function (v) { if (v > max) max = v; });
          var s = el('span'), i = el('i'); i.style.background = color(r.a); s.appendChild(i); s.appendChild(el('b', '', String(r.a))); s.appendChild(document.createTextNode(' ' + eur(tot(r), 2) + ' €')); ley.appendChild(s); });
        max = max || 1; ley.appendChild(el('span', 'gmax mut', TX.max + ' ' + eur(max, 2) + ' €')); vista.appendChild(ley);   // el màxim a la mateixa línia (menys alçada)
        var gr4 = el('div', 'grafic g4');
        for (var m = 0; m < 12; m++) { var c = el('div', 'mes'), bs = el('div', 'bars');
          sel.forEach(function (r) { var v = r.m[m], s = el('span'); s.style.height = (v / max * 100) + '%'; s.style.background = color(r.a); s.title = M[m] + ' ' + r.a + ': ' + eur(v, 2) + ' €'; bs.appendChild(s); });
          c.appendChild(bs); c.appendChild(el('small', '', M[m])); gr4.appendChild(c); }
        vista.appendChild(gr4);
      }
      // taula: els anys triats, del més nou al més antic
      var t = el('table'), th = el('thead'), tr = el('tr'); tr.appendChild(el('th', '', TX.any)); M.forEach(function (n) { tr.appendChild(el('th', 'n', n)); }); tr.appendChild(el('th', 'n', TX.tot)); th.appendChild(tr); t.appendChild(th);
      var tb = el('tbody'); sel.slice().reverse().forEach(function (r) { var f = el('tr'), a = el('td'); a.appendChild(el('b', '', String(r.a))); f.appendChild(a);
        r.m.forEach(function (v) { f.appendChild(el('td', 'n', v ? eur(v, 2) : '')); }); var z = el('td', 'n'); z.appendChild(el('b', '', eur(tot(r), 2))); f.appendChild(z); tb.appendChild(f); });
      t.appendChild(tb); taula.appendChild(t);
    }
    // Gràfic / Taula: es veu l'un o l'altre (sense barres de desplaçament)
    g.querySelectorAll('[data-vista]').forEach(function (b) { b.addEventListener('click', function () { var t = b.dataset.vista === 't';
      g.querySelectorAll('[data-vista]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      vista.hidden = t; taula.hidden = !t; }); });
    // com les Sèries: «Tots» desmarca els anys; un any desmarca «Tots». No compta com a canvi de la fitxa (stopPropagation).
    [tots].concat(Array.prototype.slice.call(xs)).forEach(function (x) {
      x.addEventListener('input', function (ev) { ev.stopPropagation(); });
      x.addEventListener('change', function (ev) { ev.stopPropagation();
        if (x === tots) { if (tots.checked) xs.forEach(function (y) { y.checked = false; }); }
        else if (x.checked) tots.checked = false;
        pinta(); });
    });
    [serA, alb].forEach(function (x) { if (!x) return;
      x.addEventListener('input', function (ev) { ev.stopPropagation(); });
      x.addEventListener('change', function (ev) { ev.stopPropagation(); pinta(); }); });
    pinta();
  });
})();
