<?php
// Estadística Compra Anual: compres de l'exercici per proveïdor o per article, mes a mes. El llistat el fa compranu_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
head('Estadística Compra Anual');
finestra('Estadística Compra Anual', 'compra', llistat_botons());
?>
<form id="fitxa" class="fitxa" onsubmit="return false" data-llistat="compranu_imp.php">
<div class="rs"><div class="col">
  <fieldset class="caixeta fila"><legend><?= h(t('Per')) ?></legend>
    <label class="k"><input type="radio" name="per" value="prov" checked autofocus> <?= h(t('Proveïdor')) ?></label><label class="k"><input type="radio" name="per" value="art"> <?= h(t('Article')) ?></label></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Documents')) ?></legend>
    <label class="k"><input type="radio" name="doc" value="alb" checked> <?= h(t('Albarans de Compra')) ?></label><label class="k"><input type="radio" name="doc" value="fac"> <?= h(t('Factures Rebudes')) ?></label></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Valor')) ?></legend>
    <label class="k"><input type="radio" name="val" value="imp" checked> <?= h(t('Import')) ?></label><label class="k"><input type="radio" name="val" value="can"> <?= h(t('Quantitat')) ?> (<?= h(t('per article')) ?>)</label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Proveïdor')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="cli_i" class="n" style="width:8ch" data-cerca="proveidors"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cli_f" class="n" style="width:8ch" data-cerca="proveidors"></label></fieldset>
  <?= f_sel('gru', 'Grup Article', [], f_opciones('gart')) ?>
  <label class="k"><input type="checkbox" name="pc" value="1"> <?= h(t('% sobre el total')) ?></label>
</div></div>
</form>
<?php finestra_fi(); foot();
