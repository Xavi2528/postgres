<?php
// Llistat Vendes/Dev. Setmana (FACWIN, captura del 19/11/2026): set dies a partir de la data inicial, per client,
// cada article amb quantitat i devolució de cada dia i els totals.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$titol = 'Llistat Vendes/Dev. Setmana';
$dilluns = date('Y-m-d', strtotime('monday this week'));
$ii = fn($n, $cerca = '', $amp = 8) => '<label class="c"><span>' . h(t('Inicial')) . '</span><input name="' . $n . '_i" class="n" style="width:' . $amp . 'ch"' . ($cerca ? ' data-cerca="' . $cerca . '"' : '') . '></label><label class="c"><span>' . h(t('Final')) . '</span><input name="' . $n . '_f" class="n" style="width:' . $amp . 'ch"' . ($cerca ? ' data-cerca="' . $cerca . '"' : '') . '></label>';
$sel = function (string $nom, string $etq, array $ops) { $h = '<label class="c"><span>' . h(t($etq)) . '</span><select name="' . $nom . '"><option value=""></option>';
    foreach ($ops as $k => $v) $h .= '<option value="' . h((string)$k) . '">' . h($v) . '</option>'; return $h . '</select></label>'; };
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="setmana_imp.php">
<div class="rs prod">
 <div class="col">
  <fieldset class="caixeta fila">
<?php if (veu_serie()): ?>   <label class="k"><input type="checkbox" name="totes" value="1" checked> <?= h(t('Sèrie')) ?>: <?= h(t('Totes')) ?></label>
   <select name="serie"><?php foreach (f_opciones('gserie', 'g_cod', 'g_des') as $k => $v) echo '<option value="' . h((string)$k) . '">' . h((string)$k) . '</option>'; ?></select>
<?php endif; ?>   <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $dilluns ?>" autofocus></label></fieldset>
  <?= $sel('gcli', 'Grup Client', f_opciones('gclien')) ?>
  <div class="fila"><fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend><?= $ii('cli', 'clients') ?></fieldset><fieldset class="caixeta"><legend><?= h(t('Repartidor')) ?></legend><?= $ii('rep') ?></fieldset></div>
  <?= $sel('cfab', 'Centre Fabricació', f_opciones('gfab')) ?><?= $sel('gart', 'Grup Article', f_opciones('gart')) ?><?= $sel('prod', 'Grup Producció', f_opciones('gprod')) ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Viatge')) ?></legend><?= $ii('via', '', 3) ?></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Ruta')) ?></legend><?= $ii('ruta', '', 3) ?></fieldset>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
