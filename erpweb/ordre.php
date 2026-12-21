<?php
// Ordre d'Entrega (com FACWIN, Orden): els albarans filtrats amb el format d'Ordre d'Entrega de cada client,
// o bé el Repartiment de Viatges (per client, quantitat de cada article a cada viatge).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$avui = date('Y-m-d');
$ii = fn($n, $w = 8, $cerca = '') => '<label class="c"><span>' . h(t('Inicial')) . '</span><input name="' . $n . '_i" class="n" style="width:' . $w . 'ch"' . ($cerca ? ' data-cerca="' . $cerca . '"' : '') . '></label>'
    . '<label class="c"><span>' . h(t('Final')) . '</span><input name="' . $n . '_f" class="n" style="width:' . $w . 'ch"' . ($cerca ? ' data-cerca="' . $cerca . '"' : '') . '></label>';
$sel = function (string $nom, string $etq, array $ops) { $h = '<label class="c"><span>' . h(t($etq)) . '</span><select name="' . $nom . '"><option value=""></option>';
    foreach ($ops as $k => $v) $h .= '<option value="' . h((string)$k) . '">' . h($v) . '</option>'; return $h . '</select></label>'; };
head("Ordre d'Entrega");
finestra("Ordre d'Entrega", 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa ordre" onsubmit="return false" data-llistat="ordre_imp.php">
<div class="rs">
 <div class="col">
<?= series_caixes() ?><?php // (2.28) tothom; la B només amb el permís ?>
  <?php // 2.872 (l'usuari, captura del FACWIN): Setmana, Centre Fabricació i Repartidor, com el FACWIN ?>
  <label class="k"><input type="checkbox" name="setm" value="1"> <b><?= h(t('Setmana')) ?></b> <small class="mut"><?= h(t('(de dilluns a diumenge de la data inicial)')) ?></small></label>
  <fieldset class="caixeta"><legend><?= h(t('Per Data')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $avui ?>" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <div class="fila">
    <fieldset class="caixeta"><legend><?= h(t('Document')) ?></legend><?= $ii('num') ?></fieldset>
    <fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend><?= $ii('cli', 8, 'clients') ?></fieldset>
  </div>
  <div class="fila">
    <fieldset class="caixeta"><legend><?= h(t('Viatge')) ?></legend><?= $ii('via', 4) ?></fieldset>
    <fieldset class="caixeta"><legend><?= h(t('Ruta')) ?></legend><?= $ii('ruta', 4) ?></fieldset>
    <fieldset class="caixeta"><legend><?= h(t('Repartidor')) ?></legend><?= $ii('rep', 6) ?></fieldset>
  </div>
 </div>
 <div class="col">
  <?= $sel('gven', 'Grup Client', f_opciones('gcliven')) ?><?= $sel('cfab', 'Centre Fabricació', f_opciones('gfab')) ?><?= $sel('gart', 'Grup Article', f_opciones('gart')) ?><?= $sel('gprod', 'Grup Producció', f_opciones('gprod')) ?>
  <label class="k"><input type="checkbox" name="rep" value="1" id="orep"> <b><?= h(t('Repartiment Viatges')) ?></b></label>
  <div class="rep-op">
    <fieldset class="caixeta fila"><legend><?= h(t('Ordenat')) ?></legend><label class="k"><input type="radio" name="ord" value="codi" checked> <?= h(t('Codi')) ?></label><label class="k"><input type="radio" name="ord" value="doc"> <?= h(t('Document')) ?></label></fieldset>
    <label class="k"><input type="checkbox" name="val" value="1"> <?= h(t('Valoració')) ?></label>
  </div>
  <label class="k"><input type="checkbox" name="zero" value="1"> <?= h(t('Imprimir també les línies a 0')) ?></label>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
