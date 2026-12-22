<?php
// 5.160 (22/12/2026, l'usuari: «en la tienda, el listado de stock, ¿cómo se sabe?» · «tendría de estar ya, ¿lo pones?»): Funcions › MAGATZEM › STOCK.
// El que queda de cada article a la Caixa d'aquesta botiga (t80alm): el posa el recompte, sumen els albarans REBUT, resten els tiquets. Només consulta.
require __DIR__ . '/inc/app.php'; require_login();
if (!(puede(34) || puede(35))) { header('Location: funciones.php?no=35'); exit; }
require_once __DIR__ . '/inc/ajustes.php'; $sinStock = empty(ajustes()['stock']);
$ls = []; $err = '';
try { $ls = q('SELECT s.tpv_art a, COALESCE(NULLIF(TRIM(t.art_des), \'\'), s.tpv_des) d, s.tpv_can c FROM ' . tcom('t80alm') . ' s LEFT JOIN t11art t ON t.art_cod = s.tpv_art ORDER BY d'); }
catch (Throwable $e) { error_log('tpvweb estoc: ' . $e->getMessage()); $err = 'No s\'ha pogut llegir l\'estoc.'; }
head(tr('STOCK'), 'magatzem.php', true, true);
$q3 = fn($v) => rtrim(rtrim(number_format((float)$v, 3, ',', '.'), '0'), ',');
?>
<style>.stk{max-width:900px;margin:12px auto;font:16px system-ui;color:#000}.stk .bar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:10px}
.stk .bar input{font-size:22px;padding:8px 10px;flex:1;min-width:220px;border:2px solid #8a5a1f;border-radius:10px}
.stk .bar button,.stk .bar a{font:700 18px system-ui;padding:10px 16px;border:2px solid #8a5a1f;border-radius:10px;background:#fff6e6;color:#000;text-decoration:none;cursor:pointer}
.stk .bar button.on{background:#c8e9cb;border-color:#2e7d32}.stk .bar a.sur{background:#ffd6d1;border-color:#b3261e}
.stk table{width:100%;border-collapse:collapse;font-size:19px}.stk th{position:sticky;top:0;background:#f3e2c4;text-align:left;padding:8px}.stk td{padding:8px;border-bottom:1px solid #ddd}
.stk td.n,.stk th.n{text-align:right;white-space:nowrap}.stk tr.neg td.n{color:#b3261e;font-weight:800}.stk tr.zer{color:#888}.stk .avis{background:#fff3cd;border:2px solid #c9a227;border-radius:10px;padding:10px;margin-bottom:10px}</style>
<main class="wide"><div class="stk">
<?php if ($sinStock) echo '<p class="avis">⚠️ ' . h(tr('Control Stock no està actiu a l\'EMPRESA: aquestes quantitats no es van posant al dia.')) . '</p>'; ?>
<?php if ($err) echo '<p class="avis">' . h($err) . '</p>'; ?>
<div class="bar"><input id="stQ" placeholder="<?= h(tr('Cercar article…')) ?>" autocomplete="off"><button type="button" id="stZ" class="on"><?= h(tr('Amagar els 0')) ?></button>
<button type="button" onclick="print()">🖨 <?= h(tr('Imprimir')) ?></button><a class="sur bsurt" href="magatzem.php">🚪 <?= h(tr('SORTIR')) ?></a></div>
<table><thead><tr><th><?= h(tr('Codi')) ?></th><th><?= h(tr('Article')) ?></th><th class="n"><?= h(tr('Queda')) ?></th></tr></thead><tbody id="stB">
<?php foreach ($ls as $r) { $c = (float)$r['c']; echo '<tr class="' . ($c < -0.0005 ? 'neg' : (abs($c) < 0.0005 ? 'zer' : '')) . '"><td>' . (int)$r['a'] . '</td><td>' . h((string)$r['d']) . '</td><td class="n">' . $q3($c) . '</td></tr>'; } ?>
</tbody></table>
<p id="stN" style="margin-top:8px"></p>
</div></main>
<script>(function () {
  var q = document.getElementById('stQ'), z = document.getElementById('stZ'), rs = [].slice.call(document.querySelectorAll('#stB tr')), n = document.getElementById('stN');
  function pinta() { var t = q.value.trim().toLowerCase(), amaga = z.classList.contains('on'), v = 0;
    rs.forEach(function (r) { var ok = (!t || r.textContent.toLowerCase().indexOf(t) >= 0) && !(amaga && r.classList.contains('zer')); r.style.display = ok ? '' : 'none'; if (ok) v++; });
    n.textContent = v + ' / ' + rs.length + ' <?= h(tr('articles')) ?>'; }
  q.addEventListener('input', pinta); z.addEventListener('click', function () { z.classList.toggle('on'); pinta(); }); pinta();
})();</script>
<?php foot();
