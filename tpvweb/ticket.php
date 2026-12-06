<?php
require __DIR__ . '/inc/app.php'; require_login();
$z = (int)($_GET['z'] ?? 0); $doc = (int)($_GET['doc'] ?? 0);
$c = q1('SELECT h.*, c.cli_nom, t.g_des cobro FROM t21cab h LEFT JOIN t12cli c ON c.cli_cod = h.tpv_cli LEFT JOIN t41tip t ON t.g_cod = h.tpv_cob WHERE h.tpv_z = ? AND h.tpv_doc = ?', [$z, $doc]);
if (!$c) { http_response_code(404); exit('Ticket no encontrado'); }
// 2.79: client d'una altra botiga o de facturació (no és al fitxer de la botiga)
if (empty($c['cli_nom'])) { try { $x = q1('SELECT origen, cli_cod, cli_tie, cli_nom FROM tpw_tic_cliext WHERE tienda = ? AND tpv_z = ? AND tpv_doc = ?', [!empty($_SESSION['en_empresa']) ? (int)($_SESSION['tienda_cod'] ?? 0) : 0, $z, $doc]);
    if ($x) $c['cli_nom'] = $x['cli_nom'] . ' (' . ($x['origen'] === 'F' ? 'fact. ' : 'tda. ' . (int)$x['cli_tie'] . ' · ') . '#' . (int)$x['cli_cod'] . ')'; } catch (Throwable $e) {} }
$lin = q('SELECT * FROM t21lin WHERE tpv_z = ? AND tpv_doc = ? ORDER BY tpv_num', [$z, $doc]);
$emp = tiquet_fila();   // botiga directa: la Configuració Tiquet de la fitxa Botiga de l'Oficina (t49emp)
require_once __DIR__ . '/inc/vf_caixa.php'; $vf = vfc_de($z, $doc);   // 4.19: VeriFactu (apagat): null
$vfIva = $vf ? (json_decode((string)$vf['dades'], true)['desglos'] ?? []) : [];
$n = fn($v) => rtrim(rtrim(number_format((float)$v, 3, ',', ''), '0'), ',');
?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><title>Ticket <?= $doc ?></title><?= IMP_SCRIPT ?>
<style>body{font:13px/1.35 "Courier New",monospace;width:72mm;margin:6px auto;color:#000}h1{font-size:16px;text-align:center;margin:0 0 4px}
.c{text-align:center}hr{border:0;border-top:1px dashed #000}table{width:100%;border-collapse:collapse}td{padding:1px 0;vertical-align:top}.r{text-align:right;white-space:nowrap}
.t{font-size:17px;font-weight:bold}@media print{.np{display:none}}</style></head>
<body<?= isset($_GET['print']) ? ' onload="window.print()"' : '' ?>>
<?= $vf ? vf_qr_html($vf) : '' ?><h1><?= h(trim((string)($emp['em_cab1'] ?? '')) ?: cfg('nombre')) ?></h1>
<div class="c"><?php foreach (['em_cab2', 'em_cab3', 'em_cab4'] as $f) if (trim((string)($emp[$f] ?? '')) !== '') echo h(trim($emp[$f])) . '<br>'; if (trim((string)($emp['em_dni'] ?? '')) !== '') echo 'NIF: ' . h(trim($emp['em_dni'])); ?></div>
<div class="c"><?= fecha_es($c['tpv_fec']) ?> <?= h($c['tpv_hor']) ?> · Ticket <?= $z ?>/<?= $doc ?><?= $vf ? '<br>Factura simplificada<br><b>' . h($vf['num_serie']) . '</b>' : '' ?><br>Le atendió: <?= h($c['tpv_nom']) ?><?= $c['cli_nom'] ? '<br>Cliente: ' . h($c['cli_nom']) : '' ?></div><hr>
<table><?php foreach ($lin as $l): ?>
<tr><td colspan="2"><?= h($l['tpv_des']) ?></td></tr>
<tr><td><?= $n($l['tpv_can']) ?> x <?= number_format((float)$l['tpv_pre'], 2, ',', '') ?></td><td class="r"><?= number_format((float)$l['tpv_imp'], 2, ',', '') ?></td></tr>
<?php endforeach; ?></table><hr>
<table><tr class="t"><td>TOTAL</td><td class="r"><?= number_format((float)$c['tpv_tot'], 2, ',', '') ?> €</td></tr>
<?php $conEnc = abs(((float)$c['tpv_efe'] - (float)$c['tpv_tot']) - (float)$c['tpv_can']) > 0.005 && (float)$c['tpv_efe'] < (float)$c['tpv_tot'];   // recogida de encargo: lo entregado a cuenta se descontó
if ($conEnc): ?><tr><td>A cuenta</td><td class="r"><?= number_format((float)$c['tpv_tot'] - (float)$c['tpv_efe'], 2, ',', '') ?></td></tr><?php endif;
if (!$c['tpv_cob']): ?><tr><td>Entregado</td><td class="r"><?= number_format((float)$c['tpv_efe'] + ($conEnc ? (float)$c['tpv_can'] : 0), 2, ',', '') ?></td></tr><tr><td>Cambio</td><td class="r"><?= number_format((float)$c['tpv_can'], 2, ',', '') ?></td></tr>
<?php else: ?><tr><td>Cobro</td><td class="r"><?= h($c['cobro']) ?></td></tr><?php endif; ?></table><hr>
<?php if ($vfIva): ?><table><tr><td></td><td class="r">Base</td><td class="r">Cuota</td></tr><?php foreach ($vfIva as $x) echo '<tr><td>IVA ' . h($n($x['tipus'])) . '%</td><td class="r">' . number_format((float)$x['base'], 2, ',', '') . '</td><td class="r">' . number_format((float)$x['quota'], 2, ',', '') . '</td></tr>'; ?></table><hr><?php endif; ?>
<div class="c"><?php $pie = array_filter(array_map(fn($f) => trim((string)($emp[$f] ?? '')), ['em_lin1', 'em_lin2', 'em_lin3'])); echo $pie ? implode('<br>', array_map('h', $pie)) : 'IVA incluido · Gracias por su visita'; ?></div>
<p class="np c"><button onclick="window.print()">Imprimir</button></p>
<?php
// TPV 3.33 (28/11/2026, l'usuari: «la cabecera tendría de estar centrada i las líneas del ticket el nombre i precio en la misma línea»):
// el text per a la impressora de tiquets (mode Text, 48 lletres): capçalera i peu centrats, cada línia «quant. article preu import».
// El programa d'impressió alinea les línies amb tabulador (esquerra ... dreta) i fa el TOTAL a doble.
$A = 48;
$ml = fn($s) => mb_strlen($s, 'UTF-8');
$tall = fn($s, $w) => mb_substr($s, 0, $w, 'UTF-8');
$cen = function ($s) use ($A, $ml, $tall) { $s = $tall(trim($s), $A); return str_repeat(' ', intdiv($A - $ml($s), 2)) . $s; };
$esq = fn($s, $w) => $tall($s, $w) . str_repeat(' ', max(0, $w - $ml($tall($s, $w))));
$dre = fn($s, $w) => str_repeat(' ', max(0, $w - $ml($s))) . $s;
$eu = fn($v) => number_format((float)$v, 2, ',', '');
$tx = [$cen(trim((string)($emp['em_cab1'] ?? '')) ?: cfg('nombre'))];
foreach (['em_cab2', 'em_cab3', 'em_cab4'] as $f) if (trim((string)($emp[$f] ?? '')) !== '') $tx[] = $cen($emp[$f]);
if (trim((string)($emp['em_dni'] ?? '')) !== '') $tx[] = $cen('NIF: ' . trim($emp['em_dni']));
// 3.37 (l'usuari): data, tiquet, qui l'ha atès (i el client) també en LLETRA NORMAL
$tx[] = '@@N ' . $cen(fecha_es($c['tpv_fec']) . ' ' . $c['tpv_hor'] . ' · Ticket ' . $z . '/' . $doc);
$tx[] = '@@N ' . $cen('Le atendió: ' . $c['tpv_nom']);
if ($c['cli_nom']) $tx[] = '@@N ' . $cen('Cliente: ' . $c['cli_nom']);
$tx[] = str_repeat('-', $A);
foreach ($lin as $l) $tx[] = '@@N ' . $esq(   // «@@N » = línia a mida normal (l'usuari: les línies d'article, més petites; Impressió 1.2)
$n($l['tpv_can']), 5) . $esq((string)$l['tpv_des'], 25) . $dre($eu($l['tpv_pre']), 8) . $dre($eu($l['tpv_imp']), 10);
$tx[] = str_repeat('-', $A);
$tx[] = "TOTAL\t" . $eu($c['tpv_tot']) . ' €';
if ($conEnc) $tx[] = "A cuenta\t" . $eu((float)$c['tpv_tot'] - (float)$c['tpv_efe']);
if (!$c['tpv_cob']) { $tx[] = "Entregado\t" . $eu((float)$c['tpv_efe'] + ($conEnc ? (float)$c['tpv_can'] : 0)); $tx[] = "Cambio\t" . $eu($c['tpv_can']); }
else $tx[] = "Cobro\t" . $c['cobro'];
$tx[] = '';
foreach ($pie ?: ['IVA incluido · Gracias por su visita'] as $p) $tx[] = '@@N ' . $cen($p);   // 3.36 (l'usuari): el peu també en LLETRA NORMAL
?>
<pre id="f360text" hidden><?= h(implode("\n", $tx)) ?></pre></body></html>
