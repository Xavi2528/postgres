<?php
// Comprovació Albarans (com FACWIN, UtilAlb): tots els clients amb els seus albarans del període; els que no en tenen
// surten amb "----------" per veure qui s'ha quedat sense albarà.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$avui = date('Y-m-d');
head('Comprovació Albarans');
finestra('Comprovació Albarans', 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa comprova" onsubmit="return false" data-llistat="comprova_imp.php">
<div class="rs">
 <div class="col">
<?php if (veu_serie()): ?>  <fieldset class="caixeta fila"><label class="k"><input type="checkbox" name="totes" value="1" checked> <?= h(t('Sèrie')) ?>: <?= h(t('Totes')) ?></label>
    <select name="serie"><?php foreach (f_opciones('gserie', 'g_cod', 'g_des') as $k => $v) echo '<option value="' . h((string)$k) . '">' . h($k . ' - ' . $v) . '</option>'; ?></select></fieldset><?php endif; ?>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $avui ?>" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="cli_i" class="n" style="width:8ch" data-cerca="clients"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cli_f" class="n" style="width:8ch" data-cerca="clients"></label></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus LListat')) ?></legend><label class="k"><input type="radio" name="tip" value="tot" checked> <?= h(t('Total')) ?></label><label class="k"><input type="radio" name="tip" value="det"> <?= h(t('Detallat')) ?></label></fieldset>
  <label class="k"><input type="checkbox" name="nomes" value="1"> <?= h(t('Només els clients sense albarà')) ?></label>
  <label class="k"><input type="checkbox" name="baixa" value="1" checked> <?= h(t('Treure els clients de baixa')) ?></label>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
