<?php
// Magatzem (com FACWIN, ListAlm): ?m=stock Llistat Stock Actual · ?m=mov Llistat Moviments Magatzem. El llistat el fa estoc_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$m = ($_GET['m'] ?? '') === 'mov' ? 'mov' : 'stock';
$titol = $m === 'mov' ? 'Llistat Moviments Magatzem' : 'Llistat Stock Actual';
$avui = date('Y-m-d');
head($titol);
finestra($titol, 'compra', llistat_botons());
?>
<form id="fitxa" class="fitxa" onsubmit="return false" data-llistat="estoc_imp.php">
<input type="hidden" name="m" value="<?= $m ?>">
<nav class="gfmodes"><?php foreach (['stock' => 'Llistat Stock Actual', 'mov' => 'Llistat Moviments Magatzem'] as $mk => $mt) echo '<a href="estoc.php?m=' . $mk . '"' . ($mk === $m ? ' class="on"' : '') . '>' . h(t($mt)) . '</a>'; ?></nav>
<div class="rs"><div class="col">
  <?php if ($m === 'mov'): ?>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= date('Y-m-01') ?>" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <?php endif; ?>
  <fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="art_i" class="n" style="width:9ch" data-cerca="articles"<?= $m === 'stock' ? ' autofocus' : '' ?>></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input name="art_f" class="n" style="width:9ch" data-cerca="articles"></label></fieldset>
  <div class="fila"><?= f_sel('gru', 'Grup Article', [], f_opciones('gart')) ?><?= f_sel('alm', 'Magatzem', [], f_opciones('almacen')) ?></div>
  <fieldset class="caixeta fila"><legend><?= h(t('Ordenat')) ?></legend>
    <label class="k"><input type="radio" name="ord" value="alm"<?= $m === 'stock' ? ' checked' : '' ?>> <?= h(t('Magatzem')) ?></label>
    <label class="k"><input type="radio" name="ord" value="art"<?= $m === 'mov' ? ' checked' : '' ?>> <?= h(t('Article')) ?></label>
    <?php if ($m === 'mov'): ?><label class="k"><input type="radio" name="ord" value="data"> <?= h(t('Data')) ?></label><?php endif; ?></fieldset>
  <?php if ($m === 'stock'): ?>
  <label class="k"><input type="checkbox" name="min" value="1"> <?= h(t('Només els que estan per sota del Stock Mínim')) ?></label>
  <label class="k"><input type="checkbox" name="zero" value="1" checked> <?= h(t('Treure els que tenen stock 0')) ?></label>
  <?php else: ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus LListat')) ?></legend>
    <label class="k"><input type="radio" name="tip" value="det" checked> <?= h(t('Detallat')) ?></label><label class="k"><input type="radio" name="tip" value="tot"> <?= h(t('Total')) ?></label></fieldset>
  <p class="mut"><?= h(t('Entrades = albarans de compra · Sortides = albarans de venda. Només articles amb Control Stock i línies amb magatzem.')) ?></p>
  <?php endif; ?>
</div></div>
</form>
<?php finestra_fi(); foot();
