<?php
// 5.57.7: paper dels crèdits dels últims tres mesos: la persona i el total que deu (inc/credits_mati.php). ?print=1 imprimeix sol.
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/credits_mati.php';
try { $l = cm_llista(); } catch (Throwable $e) { error_log('tpvweb credits_mati: ' . $e->getMessage()); http_response_code(500); exit('No se pueden leer los créditos.'); }
$e2 = fn($v) => number_format((float)$v, 2, ',', '.');
$nom = trim((string)(es_multi() || !empty($_SESSION['tienda_nom']) ? ($_SESSION['tienda_nom'] ?? cfg('nombre')) : cfg('nombre')));
?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><title>Créditos pendientes</title><?= IMP_SCRIPT ?>
<style>body{font:14px/1.35 "Courier New",monospace;width:72mm;margin:6px auto;color:#000}h1{font-size:16px;text-align:center;margin:0 0 4px}.c{text-align:center}hr{border:0;border-top:1px dashed #000}table{width:100%;border-collapse:collapse}td{padding:2px 0;vertical-align:top}.r{text-align:right;white-space:nowrap;padding-left:6px}
.t{font-size:17px;font-weight:bold}button{color:#000}@media print{.np{display:none}}</style></head>
<body<?= isset($_GET['print']) ? ' onload="window.print()"' : '' ?>>
<h1>CRÉDITOS PENDIENTES</h1>
<div class="c"><?= h($nom) ?><br><?= date('d/m/Y H:i') ?><br>Desde el <?= h(fecha_es(cm_des())) ?> (<?= CM_MESOS ?> meses)</div><hr>
<table><?php foreach ($l as $x) echo '<tr><td>' . h($x['n']) . '</td><td class="r"><b>' . $e2($x['s']) . '</b></td></tr>'; if (!$l) echo '<tr><td>Nadie debe nada de estos meses.</td></tr>'; ?></table><hr>
<table><tr class="t"><td>TOTAL</td><td class="r"><?= $e2(array_sum(array_column($l, 's'))) ?> €</td></tr><tr><td><?= count($l) ?> persona<?= count($l) === 1 ? '' : 's' ?></td><td></td></tr></table>
<p class="np c"><button onclick="window.print()">Imprimir</button></p></body></html>
