<?php
// 2.88 (l'usuari): imprimir l'ALBARÀ DE VENDA fet a la botiga (client de facturació) com un tiquet de la botiga (mateixa capçalera i peu,
// Configuració Tiquet), amb el nom del client. Dades de la base de l'empresa (albcab, alblin, clients, albpag). ?any=2026&k=A123[&caj=nom][&print=1]
require __DIR__ . '/inc/app.php'; require_login();
$any = (int)($_GET['any'] ?? 0); $k = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? ''));
$B = base_empresa(); if ($B === '' || !nombre_base_ok($B) || !$any || $k === '') { http_response_code(404); exit('Albarán no encontrado'); }
try {
    $pd = pdo_mysql($B);
    $st = $pd->prepare('SELECT * FROM albcab WHERE `any` = ? AND alb_clave = ?'); $st->execute([$any, $k]); $c = $st->fetch();
    if (!$c) { http_response_code(404); exit('Albarán no encontrado'); }
    $st = $pd->prepare('SELECT * FROM alblin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num'); $st->execute([$any, $k]); $lin = $st->fetchAll();
    $st = $pd->prepare('SELECT * FROM clients WHERE cli_cod = ?'); $st->execute([(int)$c['alb_cli']]); $cl = $st->fetch() ?: [];
    $cob = 0.0; try { $st = $pd->prepare('SELECT COALESCE(SUM(lin_can), 0) s FROM albpag WHERE `any` = ? AND lin_clave = ?'); $st->execute([$any, $k]); $cob = round((float)($st->fetch()['s'] ?? 0), 2); } catch (Throwable $e) {}
} catch (Throwable $e) { error_log('tpvweb albtic: ' . $e->getMessage()); http_response_code(500); exit('No se puede leer el albarán.'); }
$emp = tiquet_fila();   // Configuració Tiquet de la botiga (com els tiquets)
$n = fn($v) => rtrim(rtrim(number_format((float)$v, 3, ',', ''), '0'), ',');
$e2 = fn($v) => number_format((float)$v, 2, ',', '');
$nomCli = trim((string)($cl['cli_raz'] ?? '')) ?: trim((string)($cl['cli_nom'] ?? ''));
$tot = round((float)$c['alb_pts'], 2);
?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><title>Albarán <?= h($c['alb_serie'] . '-' . $c['alb_num']) ?></title><?= IMP_SCRIPT ?>
<style>body{font:13px/1.35 "Courier New",monospace;width:72mm;margin:6px auto;color:#000}h1{font-size:16px;text-align:center;margin:0 0 4px}h2{font-size:15px;text-align:center;margin:4px 0}
.c{text-align:center}hr{border:0;border-top:1px dashed #000}table{width:100%;border-collapse:collapse}td{padding:1px 0;vertical-align:top}.r{text-align:right;white-space:nowrap}
.t{font-size:17px;font-weight:bold}.cli{border:1px solid #000;padding:3px 4px;margin:4px 0}@media print{.np{display:none}}</style></head>
<body<?= isset($_GET['print']) ? ' onload="window.print()"' : '' ?>>
<h1><?= h(trim((string)($emp['em_cab1'] ?? '')) ?: cfg('nombre')) ?></h1>
<div class="c"><?php foreach (['em_cab2', 'em_cab3', 'em_cab4'] as $f) if (trim((string)($emp[$f] ?? '')) !== '') echo h(trim($emp[$f])) . '<br>'; if (trim((string)($emp['em_dni'] ?? '')) !== '') echo 'NIF: ' . h(trim($emp['em_dni'])); ?></div>
<h2>ALBARÁN <?= h($c['alb_serie'] . '-' . $c['alb_num']) ?></h2>
<div class="c"><?= fecha_es((string)$c['alb_fec']) ?> <?= date('H:i') ?><?= trim((string)($_GET['caj'] ?? '')) !== '' ? '<br>Le atendió: ' . h(mb_substr(trim((string)$_GET['caj']), 0, 30)) : '' ?></div>
<div class="cli"><b><?= h($nomCli !== '' ? $nomCli : 'Cliente ' . (int)$c['alb_cli']) ?></b> <small>(#<?= (int)$c['alb_cli'] ?>)</small>
<?php if (trim((string)($cl['cli_dni'] ?? '')) !== '') echo '<br>NIF: ' . h(trim($cl['cli_dni']));
      $dir = trim(trim((string)($cl['cli_dom'] ?? '')) . ' ' . trim(trim((string)($cl['cli_cpo'] ?? '')) . ' ' . trim((string)($cl['cli_pob'] ?? ''))));
      if ($dir !== '') echo '<br>' . h($dir); ?></div><hr>
<table><?php foreach ($lin as $l): $dto = (float)$l['lin_dto']; ?>
<tr><td colspan="2"><?= h(trim((string)$l['lin_des'])) ?></td></tr>
<tr><td><?= $n($l['lin_can']) ?> x <?= $e2($l['lin_pre']) ?><?= $dto ? ' -' . $n($dto) . '%' : '' ?></td><td class="r"><?= $e2($l['lin_imp']) ?></td></tr>
<?php endforeach; ?></table><hr>
<table><?php for ($i = 1; $i <= 3; $i++) if ((float)($c["alb_bim$i"] ?? 0) != 0) echo '<tr><td>Base ' . $n($c["alb_tiva$i"]) . '% ' . $e2($c["alb_bim$i"]) . '</td><td class="r">IVA ' . $e2($c["alb_iva$i"]) . '</td></tr>'; ?>
<tr class="t"><td>TOTAL</td><td class="r"><?= $e2($tot) ?> €</td></tr>
<?php if ($cob > 0): ?><tr><td>Cobrado</td><td class="r"><?= $e2($cob) ?></td></tr><tr><td>Pendiente</td><td class="r"><?= $e2(max(0, $tot - $cob)) ?></td></tr>
<?php else: ?><tr><td colspan="2">Pendiente de cobro (irá a su factura)</td></tr><?php endif; ?></table><hr>
<div class="c"><?php $pie = array_filter(array_map(fn($f) => trim((string)($emp[$f] ?? '')), ['em_lin1', 'em_lin2', 'em_lin3'])); echo $pie ? implode('<br>', array_map('h', $pie)) : 'IVA incluido · Gracias por su visita'; ?></div>
<p class="np c"><button onclick="window.print()">Imprimir</button></p></body></html>
