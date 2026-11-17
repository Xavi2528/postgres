<?php
// Llistat Cobrament (com FACWIN, ListCobro): cobraments d'albarans (taula albpag) Cobrat o Pendents.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$avui = date('Y-m-d');
head('Llistat Cobrament');
finestra('Llistat Cobrament', 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa cobrament" onsubmit="return false" data-llistat="cobrament_imp.php">
<div class="rs">
 <div class="col">
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus LListat')) ?></legend><label class="k"><input type="radio" name="tip" value="cob" checked> <?= h(t('Cobrat')) ?></label><label class="k"><input type="radio" name="tip" value="pen"> <?= h(t('Pendents')) ?></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= date('Y-m-01') ?>" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <div class="fila">
    <fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="cli_i" class="n" style="width:8ch" data-cerca="clients"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cli_f" class="n" style="width:8ch" data-cerca="clients"></label></fieldset>
    <fieldset class="caixeta"><legend><?= h(t('Repartidor')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="rep_i" class="n" style="width:6ch"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="rep_f" class="n" style="width:6ch"></label></fieldset>
  </div>
  <fieldset class="caixeta fila"><legend><?= h(t('Ordenat')) ?></legend><label class="k"><input type="radio" name="ord" value="data" checked> <?= h(t('Data')) ?></label><label class="k"><input type="radio" name="ord" value="alb"> <?= h(t('Albarà')) ?></label>
    <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?></label></fieldset>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
