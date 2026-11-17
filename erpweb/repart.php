<?php
// Llistat Repartidor i Llistat Comisió (com FACWIN, ListVeh i ListComi). ?m=rep o ?m=com. El llistat el fa repart_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$com = ($_GET['m'] ?? '') === 'com'; $titol = $com ? 'Llistat Comisió' : 'Llistat Repartidor';
$ii = fn($n, $w = 6, $cerca = '') => '<label class="c"><span>' . h(t('Inicial')) . '</span><input name="' . $n . '_i" class="n" style="width:' . $w . 'ch"' . ($cerca ? ' data-cerca="' . $cerca . '"' : '') . '></label>'
    . '<label class="c"><span>' . h(t('Final')) . '</span><input name="' . $n . '_f" class="n" style="width:' . $w . 'ch"' . ($cerca ? ' data-cerca="' . $cerca . '"' : '') . '></label>';
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa repart" onsubmit="return false" data-llistat="repart_imp.php">
<input type="hidden" name="m" value="<?= $com ? 'com' : 'rep' ?>">
<div class="rs"><div class="col">
  <?php if (!$com && veu_serie()): ?><fieldset class="caixeta fila"><label class="k"><input type="checkbox" name="totes" value="1" checked> <?= h(t('Sèrie')) ?>: <?= h(t('Totes')) ?></label>
    <select name="serie"><?php foreach (f_opciones('gserie', 'g_cod', 'g_des') as $k => $v) echo '<option value="' . h((string)$k) . '">' . h($k . ' - ' . $v) . '</option>'; ?></select></fieldset><?php endif; ?>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= date('Y-m-01') ?>" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= date('Y-m-d') ?>"></label></fieldset>
  <?php if ($com): ?>
  <fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend><?= $ii('cli', 8, 'clients') ?></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus LListat')) ?></legend><label class="k"><input type="radio" name="per" value="com" checked> <?= h(t('Representant')) ?></label><label class="k"><input type="radio" name="per" value="rep"> <?= h(t('Repartidor')) ?></label></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Ordenat')) ?></legend><label class="k"><input type="radio" name="ord" value="data" checked> <?= h(t('Per Data')) ?></label><label class="k"><input type="radio" name="ord" value="cli"> <?= h(t('Per Client')) ?></label></fieldset>
  <?php else: ?>
  <div class="fila"><fieldset class="caixeta"><legend><?= h(t('Viatge')) . ' ' . h(t('Des de')) ?></legend><?= $ii('via', 4) ?></fieldset><fieldset class="caixeta"><legend><?= h(t('Ruta')) . ' ' . h(t('Des de')) ?></legend><?= $ii('ruta', 4) ?></fieldset></div>
  <fieldset class="caixeta fila"><legend><?= h(t('Ordenat')) ?></legend><label class="k"><input type="radio" name="ord" value="veh" checked> <?= h(t('Vehicle')) ?></label><label class="k"><input type="radio" name="ord" value="ruta"> <?= h(t('Ruta')) ?></label></fieldset>
  <?php endif; ?>
  <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?></label>
</div></div>
</form>
<?php finestra_fi(); foot();
