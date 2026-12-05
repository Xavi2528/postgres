<?php
// Botigues Caixa > Previsió Botigues: la PREVISIÓ FORN (comanda a l'obrador) que fa cada botiga al tpvweb, llegida DIRECTAMENT
// de la base de l'empresa (t72ped, columnes tienda i any), sense paquets .MMM (els .MMM només per a emergències, 19/11/2026).
// Es tria la botiga (o TOTES: suma per article de totes les botigues) i el dia; cada viatge surt a part.
// t72ped: lin_can = demanat, lin_can1 = venut (referència), lin_ser = servit, lin_env 'SI' = enviada per .MMM, lin_alb = passada al magatzem de la botiga.
// Pantalla nova (a FACWIN la previsió arribava per .MMM).
require __DIR__ . '/inc/app.php';
$api = isset($_GET['f']);
require_login($api);

/** Botigues amb previsions o TPV a la base de l'empresa [codi => nom]. */
function botigues_prev(): array {
    $o = [];
    try {
        foreach (q('SELECT tienda FROM t72ped UNION SELECT tienda FROM t24cie UNION SELECT tienda FROM t23sal ORDER BY 1') as $r) if ((int)$r['tienda'] > 0) $o[(int)$r['tienda']] = t('Botiga') . ' ' . (int)$r['tienda'];
        foreach (q('SELECT tienda, MAX(em_nom) n FROM t51emp GROUP BY tienda') as $r) if (isset($o[(int)$r['tienda']]) && trim((string)$r['n']) !== '') $o[(int)$r['tienda']] = trim((string)$r['n']);
    } catch (Throwable $e) { error_log('erpweb prevbotigues: ' . $e->getMessage()); }
    return $o;
}

if ($api) {
    try {
        $bots = botigues_prev();
        $tda = (int)($_GET['tienda'] ?? 0);                       // 0 = TOTES
        if ($tda && !isset($bots[$tda])) json_out(['error' => t('Aquesta botiga no té dades.')]);
        $f = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['data'] ?? '')) ? (string)$_GET['data'] : date('Y-m-d', strtotime('+1 day'));
        if ($tda) {
            $l = q("SELECT lin_via v, lin_num n, lin_art a, lin_des d, COALESCE(lin_can,0) c, lin_can1 ven, lin_ser s, (COALESCE(lin_env,'') = 'SI') env, (COALESCE(lin_alb,0) <> 0) alb
                    FROM t72ped WHERE tienda = ? AND lin_fec = ? ORDER BY lin_via, lin_num", [$tda, $f]);
            json_out(['ok' => 1, 'data' => $f, 'l' => $l]);
        }
        // TOTES: per viatge i article, la suma i el que demana cada botiga
        $l = q('SELECT lin_via v, lin_art a, MAX(lin_des) d, tienda t, SUM(COALESCE(lin_can,0)) c FROM t72ped WHERE lin_fec = ? AND tienda > 0 GROUP BY lin_via, lin_art, tienda ORDER BY lin_via, lin_art, tienda', [$f]);
        $nb = []; foreach ($bots as $k => $n) $nb[] = ['t' => $k, 'n' => $n];
        json_out(['ok' => 1, 'data' => $f, 'tot' => $l, 'bots' => $nb]);
    } catch (Throwable $e) { error_log('erpweb prevbotigues: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()]); }
}

$bots = botigues_prev();
$TX = ['cap' => t('Cap previsió aquest dia.'), 'Viatge' => t('Viatge'), 'Article' => t('Article'), 'Demanat' => t('Demanat'), 'Venut' => t('Venut'), 'Servit' => t('Servit'),
       'Estat' => t('Estat'), 'Enviada' => t('Enviada (.MMM)'), 'Magatzem' => t('Al magatzem'), 'Oberta' => t('Oberta'), 'Total' => t('Total'), 'Totes' => t('TOTES')];
head('Previsió Botigues');
finestra('Previsió Botigues', 'tresoreria', [['refrescar', 'Refrescar', 'id:bref'], '|', ['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.prevb{display:flex;flex-direction:column;gap:8px;flex:1;min-height:0}
.prevb .dbar{display:flex;flex-wrap:wrap;align-items:center;gap:6px}
.prevb .dbots button{padding:6px 14px;font-size:15px;font-weight:600;border:1px solid #9fb3d6;background:#fff;color:#1d3f73;border-radius:4px;cursor:pointer}
.prevb .dbots button.on{background:#1d56a5;color:#fff;border-color:#1d56a5}
.prevb .ddata{display:flex;align-items:center;gap:4px;margin-left:auto}
.prevb .ddata input{font-size:15px;padding:3px 6px}.prevb .ddata button{font-size:15px;padding:3px 10px;cursor:pointer}
.prevb .vias{flex:1;min-height:0;overflow:auto;display:flex;flex-wrap:wrap;gap:10px;align-content:flex-start}
.prevb .via{border:1px solid #9fb3d6;background:#fff;border-radius:4px;padding:8px;min-width:420px;flex:1}
.prevb .via h3{margin:0 0 6px;font-size:15px;color:#1d3f73;display:flex;gap:10px}.prevb .via h3 small{margin-left:auto;font-weight:400;color:#555}
.prevb table{width:100%;border-collapse:collapse}.prevb th{text-align:left;border-bottom:1px solid #9fb3d6;padding:3px;font-size:13px}
.prevb td{padding:3px;border-bottom:1px dotted #ddd}.prevb .n{text-align:right;font-variant-numeric:tabular-nums}
.prevb tfoot td{font-weight:700;border-top:2px solid #1d56a5;border-bottom:0}
.prevb .env{color:#b45f00;font-weight:700}.prevb .alb{color:#2e7d32;font-weight:700}
</style>
<div class="prevb" id="prevb" data-tx="<?= h(json_encode($TX, JSON_UNESCAPED_UNICODE)) ?>">
 <div class="dbar">
  <div class="dbots" id="dbots"><button type="button" data-t="0"><?= h(t('TOTES')) ?></button> <?php foreach ($bots as $k => $n) echo '<button type="button" data-t="' . $k . '">' . h($k . ' · ' . $n) . '</button> ';
   if (!$bots) echo '<span class="err">' . h(t('Cap botiga té dades de Caixa en aquesta base.')) . '</span>'; ?></div>
  <div class="ddata"><button type="button" id="dant" title="<?= h(t('Dia anterior')) ?>">◀</button><input type="date" id="ddia" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"><button type="button" id="dseg" title="<?= h(t('Dia següent')) ?>">▶</button><button type="button" id="ddem"><?= h(t('Demà')) ?></button></div>
 </div>
 <div class="vias" id="dvias"></div>
 <p class="err" id="derr" role="status"></p>
</div>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, TX = JSON.parse($('prevb').dataset.tx);
  var tda = -1, req = 0;
  var dia = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
  var nq = function (v) { return v === null || v === undefined || v === '' ? '' : (+v).toLocaleString('es-ES', {maximumFractionDigits: 3}); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  function carrega() {
    if (tda < 0) return;
    var n = ++req; $('derr').textContent = '';
    try { localStorage.setItem('erp_prevb_t', tda); } catch (e) {}
    fetch('prevbotigues.php?f=1&tienda=' + tda + '&data=' + encodeURIComponent($('ddia').value), {credentials: 'same-origin'}).then(function (r) { return r.json(); })
      .catch(function () { return {error: 'Sense connexió amb el servidor.'}; }).then(function (j) {
        if (n !== req) return;
        if (j.error) { $('derr').textContent = j.error; return; }
        $('dvias').innerHTML = tda ? pintaBotiga(j.l) : pintaTotes(j.tot, j.bots);
      });
  }
  function perVia(ls) { var o = {}; ls.forEach(function (l) { (o[l.v] = o[l.v] || []).push(l); }); return o; }
  function pintaBotiga(ls) {
    if (!ls.length) return '<p class="mut">' + esc(TX.cap) + '</p>';
    var g = perVia(ls);
    return Object.keys(g).sort().map(function (v) {
      var x = g[v], tot = 0, env = x.some(function (l) { return +l.env; }), alb = x.some(function (l) { return +l.alb; });
      var h = '<div class="via"><h3>' + esc(TX.Viatge) + ' ' + esc(v) + '<small>' + (alb ? '<span class="alb">' + esc(TX.Magatzem) + '</span>' : env ? '<span class="env">' + esc(TX.Enviada) + '</span>' : esc(TX.Oberta)) + '</small></h3>';
      h += '<table><thead><tr><th class="n">#</th><th>' + esc(TX.Article) + '</th><th class="n">' + esc(TX.Demanat) + '</th><th class="n">' + esc(TX.Venut) + '</th><th class="n">' + esc(TX.Servit) + '</th></tr></thead><tbody>';
      x.forEach(function (l) { tot += +l.c; h += '<tr><td class="n">' + l.a + '</td><td>' + esc(l.d) + '</td><td class="n"><b>' + nq(l.c) + '</b></td><td class="n">' + nq(l.ven) + '</td><td class="n">' + nq(l.s) + '</td></tr>'; });
      return h + '</tbody><tfoot><tr><td></td><td>' + esc(TX.Total) + '</td><td class="n">' + nq(tot) + '</td><td></td><td></td></tr></tfoot></table></div>';
    }).join('');
  }
  function pintaTotes(ls, bots) {
    if (!ls.length) return '<p class="mut">' + esc(TX.cap) + '</p>';
    var g = perVia(ls), bs = bots.filter(function (b) { return ls.some(function (l) { return +l.t === +b.t; }); });
    return Object.keys(g).sort().map(function (v) {
      var arts = {}, ord = [];
      g[v].forEach(function (l) { if (!arts[l.a]) { arts[l.a] = {d: l.d, t: {}, s: 0}; ord.push(l.a); } arts[l.a].t[l.t] = +l.c; arts[l.a].s += +l.c; });
      var h = '<div class="via"><h3>' + esc(TX.Viatge) + ' ' + esc(v) + '</h3><table><thead><tr><th class="n">#</th><th>' + esc(TX.Article) + '</th>'
        + bs.map(function (b) { return '<th class="n" title="' + esc(b.n) + '">' + b.t + '</th>'; }).join('') + '<th class="n">' + esc(TX.Total) + '</th></tr></thead><tbody>';
      ord.forEach(function (a) { var x = arts[a]; h += '<tr><td class="n">' + a + '</td><td>' + esc(x.d) + '</td>' + bs.map(function (b) { return '<td class="n">' + nq(x.t[b.t]) + '</td>'; }).join('') + '<td class="n"><b>' + nq(x.s) + '</b></td></tr>'; });
      return h + '</tbody></table></div>';
    }).join('');
  }
  $('dbots').onclick = function (e) {
    var b = e.target.closest('[data-t]'); if (!b) return;
    document.querySelectorAll('#dbots button').forEach(function (x) { x.classList.toggle('on', x === b); });
    tda = +b.dataset.t; carrega();
  };
  var mou = function (d) { var x = new Date($('ddia').value + 'T12:00:00'); if (isNaN(x)) x = new Date(); x.setDate(x.getDate() + d); $('ddia').value = dia(x); carrega(); };
  $('dant').onclick = function () { mou(-1); }; $('dseg').onclick = function () { mou(1); };
  $('ddem').onclick = function () { var x = new Date(); x.setDate(x.getDate() + 1); $('ddia').value = dia(x); carrega(); };
  $('ddia').onchange = carrega;
  if ($('bref')) $('bref').onclick = carrega;
  var ult = -1; try { var s = localStorage.getItem('erp_prevb_t'); if (s !== null) ult = +s; } catch (e) {}
  var b0 = document.querySelector('#dbots button[data-t="' + ult + '"]') || document.querySelector('#dbots button[data-t]');
  if (b0) b0.click();
})();
</script>
<?php finestra_fi(); foot();
