<?php
// Botigues Caixa > Cobraments Botigues: com s'ha cobrat cada tiquet que no és tot en efectiu (targeta, fiat, altres formes),
// i sobretot els MIXTOS (una part en efectiu i la resta amb una altra forma). Llegeix directament el tpvweb a la base de l'empresa:
//   t21cab.tpv_tot = total, tpv_efe = el que va donar en efectiu, tpv_cob = l'altra forma (t41tip; 1 = CRÈDIT/fiat).
//   La resta (total − efectiu) és a t42mov (g_pag 'T', g_doc = tiquet) o, si és fiat, a t44cre. Aquí es calcula del tiquet.
// Les devolucions (tiquet en negatiu) no surten aquí: van per Moviments (sortida). Pantalla nova (a FACWIN no existia).
require __DIR__ . '/inc/app.php';
$api = isset($_GET['f']);
require_login($api);

function botigues_cob(): array {
    $o = [];
    try {
        foreach (q('SELECT tienda FROM t24cie UNION SELECT tienda FROM t23sal UNION SELECT tienda FROM t21cab ORDER BY 1') as $r) if ((int)$r['tienda'] > 0) $o[(int)$r['tienda']] = t('Botiga') . ' ' . (int)$r['tienda'];
        foreach (q('SELECT tienda, MAX(em_nom) n FROM t51emp GROUP BY tienda') as $r) if (isset($o[(int)$r['tienda']]) && trim((string)$r['n']) !== '') $o[(int)$r['tienda']] = trim((string)$r['n']);
    } catch (Throwable $e) { error_log('erpweb cobbotigues: ' . $e->getMessage()); }
    return $o;
}
// Efectiu d'un tiquet (com resumen_z del tpvweb): si va donar menys que el total, només el que va donar
define('EFE', 'CASE WHEN COALESCE(h.tpv_efe,0) < ' . tic_tot('h.') . ' THEN GREATEST(COALESCE(h.tpv_efe,0),0) ELSE ' . tic_tot('h.') . ' END');

if ($api) {
    try {
        $bots = botigues_cob();
        $tda = (int)($_GET['tienda'] ?? 0);
        if ($tda && !isset($bots[$tda])) json_out(['error' => t('Aquesta botiga no té dades.')]);
        $re = '/^\d{4}-\d{2}-\d{2}$/';
        $d1 = preg_match($re, (string)($_GET['d1'] ?? '')) ? (string)$_GET['d1'] : date('Y-m-d');
        $d2 = preg_match($re, (string)($_GET['d2'] ?? '')) ? (string)$_GET['d2'] : $d1;
        if ($d2 < $d1) [$d1, $d2] = [$d2, $d1];
        if ((strtotime($d2) - strtotime($d1)) > 92 * 86400) json_out(['error' => t('Com a molt 3 mesos.')]);
        $mixt = !empty($_GET['mixt']);
        $w = 'h.tpv_fec BETWEEN ? AND ? AND h.tpv_cob IS NOT NULL AND ' . tic_tot('h.') . ' > 0' . ($tda ? ' AND h.tienda = ?' : ' AND h.tienda > 0');
        $p = $tda ? [$d1, $d2, $tda] : [$d1, $d2];
        // (PostgreSQL: «HAVING efe > 0» sense GROUP BY no val; es filtra per fora de la subconsulta)
        $l = q('SELECT * FROM (SELECT h.tienda t, h.`any` y, h.tpv_z z, h.tpv_doc d, h.tpv_fec f, h.tpv_hor h, h.tpv_nom nom, h.tpv_cli cli, c.cli_nom clin, h.tpv_cob cob, p.g_des forma,
                       ' . tic_tot('h.') . ' tot, ' . EFE . ' efe
                FROM t21cab h LEFT JOIN t12cli c ON c.tienda = h.tienda AND c.cli_cod = h.tpv_cli
                LEFT JOIN (SELECT tienda, g_cod, MAX(g_des) g_des FROM t41tip GROUP BY tienda, g_cod) p ON p.tienda = h.tienda AND p.g_cod = h.tpv_cob
                WHERE ' . $w . ') x' . ($mixt ? ' WHERE efe > 0 AND efe < tot' : '') . ' ORDER BY f, t, z, d LIMIT 3000', $p);
        foreach ($l as &$r) {
            $r['tot'] = round((float)$r['tot'], 2); $r['efe'] = round((float)$r['efe'], 2); $resta = round($r['tot'] - $r['efe'], 2);
            $r['fiat'] = (int)$r['cob'] === 1 ? $resta : 0.0; $r['alt'] = (int)$r['cob'] === 1 ? 0.0 : $resta;
            $r['forma'] = trim((string)($r['forma'] ?? '')) ?: ('#' . $r['cob']);
        } unset($r);
        json_out(['ok' => 1, 'd1' => $d1, 'd2' => $d2, 'l' => $l, 'max' => count($l) >= 3000]);
    } catch (Throwable $e) { error_log('erpweb cobbotigues: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()]); }
}

$bots = botigues_cob();
$TX = ['cap' => t('Cap tiquet cobrat amb altres formes.'), 'Botiga' => t('Botiga'), 'Data' => t('Data'), 'Hora' => t('Hora'), 'Dependenta' => t('Dependenta'), 'Client' => t('Client'),
       'Forma' => t('Forma'), 'Total' => t('Total'), 'Efectiu' => t('Efectiu'), 'Altres' => t('Targeta / altres'), 'Fiat' => t('Fiat'), 'Mixt' => t('MIXT'),
       'Resum' => t('Resum per forma de cobrament'), 'Amb' => t('Amb la forma'), 'Tiquets' => t('Tiquets'), 'max' => t('Massa tiquets: només surten els 3000 primers. Escurça les dates.')];
head('Cobraments Botigues');
finestra('Cobraments Botigues', 'tresoreria', [['refrescar', 'Refrescar', 'id:bref'], '|', ['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.cobb{display:flex;flex-direction:column;gap:8px;flex:1;min-height:0}
.cobb .dbar{display:flex;flex-wrap:wrap;align-items:center;gap:6px}
.cobb .dbots button{padding:6px 14px;font-size:15px;font-weight:600;border:1px solid #9fb3d6;background:#fff;color:#1d3f73;border-radius:4px;cursor:pointer}
.cobb .dbots button.on{background:#1d56a5;color:#fff;border-color:#1d56a5}
.cobb .ddata{display:flex;align-items:center;gap:6px;margin-left:auto;flex-wrap:wrap}.cobb .ddata input[type=date]{font-size:15px;padding:3px 6px}
.cobb .ddata label{display:flex;align-items:center;gap:4px;font-weight:600}.cobb .ddata button{font-size:15px;padding:3px 10px;cursor:pointer}
.cobb .cols{flex:1;min-height:0;display:grid;grid-template-columns:1fr minmax(300px,380px);gap:8px}
.cobb .rej{min-height:200px;overflow:auto;max-height:none}
.cobb table{width:100%;border-collapse:collapse}.cobb th{text-align:left;position:sticky;top:0;background:#e8eefb;padding:4px;font-size:13px}
.cobb td{padding:3px 4px;border-bottom:1px dotted #ddd;white-space:nowrap}.cobb .n{text-align:right;font-variant-numeric:tabular-nums}
.cobb tr.mx td{background:#fff8e1}.cobb .tag{background:#e0a800;color:#fff;border-radius:3px;padding:0 4px;font-size:11px;font-weight:700}
.cobb tfoot td{font-weight:700;border-top:2px solid #1d56a5;position:sticky;bottom:0;background:#fff}
.cobb .res{border:1px solid #9fb3d6;background:#fff;border-radius:4px;padding:8px;overflow:auto}
.cobb .res h3{margin:0 0 6px;font-size:15px;color:#1d3f73}
@media (max-width:900px){.cobb .cols{grid-template-columns:1fr}}
</style>
<div class="cobb" id="cobb" data-tx="<?= h(json_encode($TX, JSON_UNESCAPED_UNICODE)) ?>">
 <div class="dbar">
  <div class="dbots" id="dbots"><button type="button" data-t="0"><?= h(t('TOTES')) ?></button> <?php foreach ($bots as $k => $n) echo '<button type="button" data-t="' . $k . '">' . h($k . ' · ' . $n) . '</button> '; ?></div>
  <div class="ddata"><input type="date" id="dd1" value="<?= date('Y-m-d') ?>"> – <input type="date" id="dd2" value="<?= date('Y-m-d') ?>"><button type="button" id="dav"><?= h(t('Avui')) ?></button>
   <label><input type="checkbox" id="dmix" checked> <?= h(t('Només cobraments mixtos')) ?></label></div>
 </div>
 <div class="cols">
  <div class="rej"><table><thead><tr><th><?= h(t('Data')) ?></th><th><?= h(t('Botiga')) ?></th><th class="n">Z</th><th class="n"><?= h(t('Núm.')) ?></th><th><?= h(t('Hora')) ?></th><th><?= h(t('Dependenta')) ?></th><th><?= h(t('Client')) ?></th><th><?= h(t('Forma')) ?></th>
   <th class="n"><?= h(t('Total')) ?></th><th class="n"><?= h(t('Efectiu')) ?></th><th class="n"><?= h(t('Targeta / altres')) ?></th><th class="n"><?= h(t('Fiat')) ?></th></tr></thead><tbody id="dl"></tbody><tfoot id="dft"></tfoot></table></div>
  <div class="res" id="dres"></div>
 </div>
 <p class="err" id="derr" role="status"></p>
</div>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, TX = JSON.parse($('cobb').dataset.tx);
  var tda = -1, req = 0;
  var eu = function (v) { return (+v || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  var dmy = function (f) { return f ? String(f).slice(8, 10) + '/' + String(f).slice(5, 7) : ''; };
  function carrega() {
    if (tda < 0) return;
    var n = ++req; $('derr').textContent = '';
    try { localStorage.setItem('erp_cobb_t', tda); } catch (e) {}
    var qs = 'f=1&tienda=' + tda + '&d1=' + $('dd1').value + '&d2=' + $('dd2').value + ($('dmix').checked ? '&mixt=1' : '');
    fetch('cobbotigues.php?' + qs, {credentials: 'same-origin'}).then(function (r) { return r.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; }).then(function (j) {
      if (n !== req) return;
      if (j.error) { $('derr').textContent = j.error; return; }
      if (j.max) $('derr').textContent = TX.max;
      var s = {tot: 0, efe: 0, alt: 0, fiat: 0}, per = {};
      $('dl').innerHTML = j.l.map(function (r) {
        s.tot += r.tot; s.efe += r.efe; s.alt += r.alt; s.fiat += r.fiat;
        var k = r.forma; per[k] = per[k] || {n: 0, mx: 0, efe: 0, resta: 0}; per[k].n++; per[k].efe += r.efe; per[k].resta += r.alt + r.fiat;
        var mx = r.efe > 0 && r.efe < r.tot; if (mx) per[k].mx++;
        return '<tr' + (mx ? ' class="mx"' : '') + '><td>' + dmy(r.f) + '</td><td>' + r.t + '</td><td class="n">' + r.z + '</td><td class="n">' + r.d + '</td><td>' + esc(r.h) + '</td><td>' + esc(r.nom) + '</td><td>' + (r.cli ? esc(r.clin || '') + ' #' + r.cli : '') + '</td>'
          + '<td>' + esc(r.forma) + (mx ? ' <span class="tag">' + esc(TX.Mixt) + '</span>' : '') + '</td><td class="n">' + eu(r.tot) + '</td><td class="n">' + (r.efe ? eu(r.efe) : '') + '</td><td class="n">' + (r.alt ? eu(r.alt) : '') + '</td><td class="n">' + (r.fiat ? eu(r.fiat) : '') + '</td></tr>';
      }).join('') || '<tr><td colspan="12" class="mut">' + esc(TX.cap) + '</td></tr>';
      $('dft').innerHTML = j.l.length ? '<tr><td colspan="8">' + esc(TX.Total) + ' · ' + j.l.length + ' ' + esc(TX.Tiquets).toLowerCase() + '</td><td class="n">' + eu(s.tot) + '</td><td class="n">' + eu(s.efe) + '</td><td class="n">' + eu(s.alt) + '</td><td class="n">' + eu(s.fiat) + '</td></tr>' : '';
      var ks = Object.keys(per).sort();
      $('dres').innerHTML = '<h3>' + esc(TX.Resum) + '</h3><table><thead><tr><th>' + esc(TX.Forma) + '</th><th class="n">' + esc(TX.Tiquets) + '</th><th class="n">' + esc(TX.Mixt) + '</th><th class="n">' + esc(TX.Efectiu) + '</th><th class="n">' + esc(TX.Amb) + '</th></tr></thead><tbody>'
        + ks.map(function (k) { var x = per[k]; return '<tr><td>' + esc(k) + '</td><td class="n">' + x.n + '</td><td class="n">' + (x.mx || '') + '</td><td class="n">' + eu(x.efe) + '</td><td class="n"><b>' + eu(x.resta) + '</b></td></tr>'; }).join('')
        + '</tbody></table>';
    });
  }
  $('dbots').onclick = function (e) {
    var b = e.target.closest('[data-t]'); if (!b) return;
    document.querySelectorAll('#dbots button').forEach(function (x) { x.classList.toggle('on', x === b); });
    tda = +b.dataset.t; carrega();
  };
  $('dd1').onchange = function () { if ($('dd2').value < $('dd1').value) $('dd2').value = $('dd1').value; carrega(); };
  $('dd2').onchange = carrega; $('dmix').onchange = carrega;
  $('dav').onclick = function () { var d = new Date(), s = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); $('dd1').value = $('dd2').value = s; carrega(); };
  if ($('bref')) $('bref').onclick = carrega;
  var ult = -1; try { var s = localStorage.getItem('erp_cobb_t'); if (s !== null) ult = +s; } catch (e) {}
  var b0 = document.querySelector('#dbots button[data-t="' + ult + '"]') || document.querySelector('#dbots button[data-t]');
  if (b0) b0.click();
})();
</script>
<?php finestra_fi(); foot();
