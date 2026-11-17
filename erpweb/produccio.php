<?php
// Llistat de Producció (?m=prod) i Llistat de Repartiment (?m=rep) (com FACWIN, Fabricacio modes 0 i 4).
// Filtres comuns; a la dreta: clients, grups d'article i grups de producció (marcant-ne uns quants; cap = tots).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$rep = ($_GET['m'] ?? '') === 'rep'; $titol = $rep ? 'Llistat de Repartiment' : 'Llistat de Producció';
$dema = date('Y-m-d', strtotime('+1 day'));
$ii = fn($n, $cerca) => '<label class="c"><span>' . h(t('Inicial')) . '</span><input name="' . $n . '_i" class="n" style="width:8ch" data-cerca="' . $cerca . '"></label><label class="c"><span>' . h(t('Final')) . '</span><input name="' . $n . '_f" class="n" style="width:8ch" data-cerca="' . $cerca . '"></label>';
$sel = function (string $nom, string $etq, array $ops) { $h = '<label class="c"><span>' . h(t($etq)) . '</span><select name="' . $nom . '"><option value=""></option>';
    foreach ($ops as $k => $v) $h .= '<option value="' . h((string)$k) . '">' . h($v) . '</option>'; return $h . '</select></label>'; };
$llista = function (string $nom, array $ops) { $h = '<div class="mllista">'; foreach ($ops as $k => $v) $h .= '<label><input type="checkbox" name="' . $nom . '[]" value="' . h((string)$k) . '"> ' . h($k . ' - ' . $v) . '</label>'; return $h . '</div>'; };
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="produccio_imp.php">
<input type="hidden" name="m" value="<?= $rep ? 'rep' : 'prod' ?>">
<div class="rs prod">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $dema ?>" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $dema ?>"></label></fieldset>
  <?= $sel('cfab', 'C.Fabricació', f_opciones('gfab')) ?>
  <label class="k"><input type="checkbox" name="total" value="1"> <?= h(t($rep ? 'Imprimir Totals' : 'Imprimir Total Quantitat')) ?></label>
  <label class="k"><input type="checkbox" name="detgrup" value="1"> <?= h(t('Detallat Grup Producció')) ?></label>
  <?= $sel('prod', 'Grup Producció', f_opciones('gprod')) ?><?= $sel('ruta', 'Ruta', f_opciones('gruta')) ?><?= $sel('veh', 'Vehicle', f_opciones('vehiculo', 'g_mat')) ?>
  <?= $rep ? $sel('repr', 'Representant', f_opciones('repres')) : '' ?>
  <div class="fila"><fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend><?= $ii('art', 'articles') ?></fieldset><fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend><?= $ii('cli', 'clients') ?></fieldset></div>
  <?= $sel('tip', 'Tipus Article', f_opciones('gtipo')) ?>
  <?= $rep ? '' : $sel('obr', 'G.Obrador', f_opciones('gobr')) ?>
 </div>
 <div class="col">
<?php if (veu_serie()): ?>  <fieldset class="caixeta fila"><label class="k"><input type="checkbox" name="totes" value="1" checked> <?= h(t('Sèrie')) ?>: <?= h(t('Totes')) ?></label>
    <select name="serie"><?php foreach (f_opciones('gserie', 'g_cod', 'g_des') as $k => $v) echo '<option value="' . h((string)$k) . '">' . h((string)$k) . '</option>'; ?></select></fieldset><?php endif; ?>
  <fieldset class="caixeta"><legend><?= h(t('Ordenar Per')) ?></legend>
    <?php foreach (['codi' => $rep ? 'Codi' : 'Codi Equiv.', 'grup' => 'Grup Article', 'form' => 'Codi Fórmula', 'alfa' => 'Alfabètic'] as $k => $v) echo '<label class="k"><input type="radio" name="ord" value="' . $k . '"' . ($k === 'codi' ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Viatge')) ?></legend><div class="viatges"><?php for ($i = 1; $i <= 9; $i++) echo '<label class="k"><input type="checkbox" name="via[]" value="' . $i . '"> ' . $i . '</label>'; ?></div></fieldset>
  <?= $rep ? '<label class="k"><input type="checkbox" name="nomcli" value="1"> ' . h(t('Nom Conf. Rep. Client')) . '</label>' : '<label class="k"><input type="checkbox" name="detvia" value="1"> ' . h(t('Detallat Per Viatge')) . '</label>' ?>
 </div>
 <div class="col">
  <?= $llista('cli', array_slice(f_opciones('clients', 'cli_cod', 'cli_raz'), 0, 400, true)) ?>
  <?= $llista('gart', f_opciones('gart')) ?>
  <?= $llista('gprod', f_opciones('gprod')) ?>
  <p class="mut"><?= h(t('Sense cap marcat: tots.')) ?></p>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
