// 2.825: els articles d'una fitxa de regularitzar stock (recompte.php a l'Oficina i recompte_fer.php al mòbil, la tauleta i la Caixa).
// #arts (camp amagat) porta data-d = els que ja hi són i data-url = on es busquen; #dins = els de la fitxa; #fora = els que es poden afegir.
(function () {
  var $ = function (i) { return document.getElementById(i); }, A = $('arts'); if (!A) return;
  var D = JSON.parse(A.dataset.d || '[]'), T = A.dataset.t.split('|'), F = [], ti = 0, vez = 0;
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }, hi = function (a) { return D.some(function (x) { return x.a === a; }); };
  var bt = function (k, i, t, s) { return '<button type="button" data-' + k + '="' + i + '" title="' + esc(t) + '" aria-label="' + esc(t) + '">' + s + '</button>'; };
  function pinta(canvi) {
    $('dins').innerHTML = D.map(function (x, i) { return '<tr><td class="n">' + x.a + '</td><td>' + esc(x.d) + '</td><td class="rcb">' + bt('p', i, T[0], '▲') + bt('b', i, T[1], '▼') + bt('x', i, T[2], '✖') + '</td></tr>'; }).join('');
    $('fora').innerHTML = F.map(function (x) { var s = hi(x.a); return '<tr data-a="' + x.a + '" class="' + (s ? 'ja' : '') + '"><td class="n">' + x.a + '</td><td>' + esc(x.d) + '</td><td class="rcb">' + (s ? '✔' : '<button type="button">＋</button>') + '</td></tr>'; }).join('');
    $('nart').textContent = D.length; $('ctots').disabled = !F.some(function (x) { return !hi(x.a); }); A.value = D.map(function (x) { return x.a; }).join(',');
    if (canvi) A.dispatchEvent(new Event('change', {bubbles: true}));
  }
  $('dins').onclick = function (e) {
    var b = e.target.closest('button'); if (!b) return; var s = b.dataset, k = s.x !== undefined ? 'x' : (s.p !== undefined ? 'p' : 'b'), i = +s[k], j = k === 'p' ? i - 1 : i + 1, x;
    if (k === 'x') D.splice(i, 1); else { if (j < 0 || j >= D.length) return; x = D[i]; D[i] = D[j]; D[j] = x; }
    pinta(true); var n = k !== 'x' && $('dins').querySelector('[data-' + k + '="' + j + '"]'); if (n) n.focus();
  };
  $('fora').onclick = function (e) { var r = e.target.closest('tr'); if (!r || hi(+r.dataset.a)) return; D.push(F.filter(function (x) { return x.a === +r.dataset.a; })[0]); pinta(true); };
  $('ctots').onclick = function () { F.forEach(function (x) { if (!hi(x.a)) D.push(x); }); pinta(true); };
  function cerca() { var n = ++vez; fetch(A.dataset.url + '?f=arts&gru=' + $('cgru').value + '&q=' + encodeURIComponent($('cq').value.trim()), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) { if (n !== vez) return; F = j.ls || []; pinta(); }); }
  $('cgru').onchange = function (e) { e.stopPropagation(); cerca(); }; $('cq').oninput = function (e) { e.stopPropagation(); clearTimeout(ti); ti = setTimeout(cerca, 250); }; $('cq').onchange = function (e) { e.stopPropagation(); };
  $('cq').onkeydown = function (e) { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(ti); cerca(); } };
  pinta();
})();
