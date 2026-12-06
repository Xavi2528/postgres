<?php
// Llistat d'albarans de venda de l'exercici (per obrir-ne un, o crear-ne un de nou).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$any = any_actual();
$des = (string)($_GET['des'] ?? date('Y-m-01', strtotime($any . '-' . date('m') . '-01')));
$fin = (string)($_GET['fin'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $des)) $des = "$any-01-01";
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fin)) $fin = "$any-12-31";
$cli = (int)($_GET['cli'] ?? 0); $serie = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['s'] ?? ''));

$w = '`any` = ? AND alb_fec BETWEEN ? AND ?'; $p = [$any, $des, $fin];
if ($cli) { $w .= ' AND alb_cli = ?'; $p[] = $cli; }
if ($serie !== '') { $w .= ' AND alb_serie = ?'; $p[] = $serie; }
$err = '';
try {
    $files = q("SELECT a.alb_clave, a.alb_serie, a.alb_num, a.alb_fec, a.alb_cli, c.cli_raz, a.alb_via, a.alb_pts, a.alb_fact
                FROM albcab a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE $w ORDER BY a.alb_fec DESC, a.alb_serie, a.alb_num DESC LIMIT 500", $p);
} catch (Throwable $e) { $files = []; $err = motivo_bd($e); }
head('Albarans de Venda');
?>
<div class="fitxa" style="max-width:1100px">
<div class="cap"><h1>Albarans de Venda · <?= $any ?></h1><span class="sp"></span><a class="btn" href="albara.php?nou=1">Nou albarà (Ins)</a></div>
<?php if ($err) echo '<p class="err">' . h($err) . '</p>'; ?>
<form method="get" class="fila filtre">
  <label class="c"><span><?= h(t('Des de')) ?></span><input type="date" name="des" value="<?= h($des) ?>"></label>
  <label class="c"><span><?= h(t('Fins a')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label>
  <label class="c"><span><?= h(t('Client')) ?></span><input name="cli" value="<?= $cli ?: '' ?>" inputmode="numeric" class="n" style="width:8ch"></label>
  <label class="c"><span><?= h(t('Sèrie')) ?></span><input name="s" value="<?= h($serie) ?>" maxlength="1" style="width:4ch"></label>
  <button><?= h(t('Mostrar')) ?></button>
</form>
<div class="rej" style="max-height:65vh"><table><thead><tr><th><?= h(t('Albarà')) ?></th><th><?= h(t('Data')) ?></th><th class="n"><?= h(t('Client')) ?></th><th><?= h(t('Raó Social')) ?></th><th class="n"><?= h(t('Viatge')) ?></th><th class="n"><?= h(t('Total')) ?></th><th><?= h(t('Factura')) ?></th></tr></thead><tbody>
<?php if (!$files) echo '<tr><td colspan="7" class="mut">No hi ha albarans amb aquests filtres.</td></tr>';
$tot = 0.0;
foreach ($files as $a) { $tot += (float)$a['alb_pts'];
    echo '<tr><td><a href="albara.php?k=' . rawurlencode((string)$a['alb_clave']) . '">' . h($a['alb_serie'] . '-' . $a['alb_num']) . '</a></td><td>' . h(date('d/m/Y', strtotime((string)$a['alb_fec']))) . '</td><td class="n">' . h($a['alb_cli'])
       . '</td><td>' . h($a['cli_raz']) . '</td><td class="n">' . h($a['alb_via']) . '</td><td class="n">' . number_format((float)$a['alb_pts'], 2, ',', '.') . '</td><td>' . h($a['alb_fact']) . '</td></tr>'; } ?>
</tbody><tfoot><tr><th colspan="5"><?= count($files) ?> albarans<?= count($files) >= 500 ? ' (només els 500 primers: afina els filtres)' : '' ?></th><th class="n"><?= number_format($tot, 2, ',', '.') ?></th><th></th></tr></tfoot></table></div>
</div>
<script>document.addEventListener('keydown', function (e) { if (e.key === 'Insert') location = 'albara.php?nou=1'; });</script>
<?php foot();
