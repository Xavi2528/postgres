<?php
// Magatzem > LLISTAT FABRICACIÓ (2.31, l'usuari): les fabricacions dels obradors (obfab.php) entre dues dates.
//   General: una línia per fabricació (fórmula, masses, peces, cost de matèries, estat, qui ha pesat).
//   Detallat: a més, les línies de peces (envàs, lot, treballador) i les matèries gastades. El llistat el fa llistfab_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$titol = 'Llistat Fabricació';
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa" onsubmit="return false" data-llistat="llistfab_imp.php">
<div class="rs"><div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= date('Y-m-01') ?>" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= date('Y-m-d') ?>"></label></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus LListat')) ?></legend>
    <label class="k"><input type="radio" name="tip" value="gen" checked> <?= h(t('General')) ?></label>
    <label class="k"><input type="radio" name="tip" value="det"> <?= h(t('Detallat')) ?></label>
    <label class="k"><input type="radio" name="tip" value="tot"> <?= h(t('Total per producte')) ?></label></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Estat')) ?></legend>
    <?php foreach (['' => 'Totes', 'pen' => 'Pendents', 'aca' => 'Acabades'] as $k => $v) echo '<label class="k"><input type="radio" name="est" value="' . $k . '"' . ($k === '' ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?></fieldset>
  <div class="fila">
    <fieldset class="caixeta"><legend><?= h(t('Obrador')) ?></legend><label class="c"><span><?= h(t('Codi')) ?></span><input name="obr" class="n" style="width:8ch" data-cerca="proveidors"></label></fieldset>
    <fieldset class="caixeta"><legend><?= h(t('Fórmula')) ?></legend><label class="c"><span><?= h(t('Codi')) ?></span><input name="for" class="n" style="width:8ch"></label></fieldset>
  </div>
  <label class="c"><span><?= h(t('Article')) ?></span><input name="art" class="n" style="width:9ch" data-cerca="articles"></label>
  <label class="c"><span><?= h(t('Treballador')) ?></span><input name="treb" class="n" style="width:8ch"></label>
  <p class="mut"><?= h(t("Entrant per un obrador, només surten les seves fabricacions.")) ?></p>
</div></div>
</form>
<?php finestra_fi(); foot();
