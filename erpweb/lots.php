<?php
// Llistat Lot / Llistat Traçabilitat (com FACWIN, LisLote / LisTraz): lots entrats amb els albarans de compra. El llistat el fa lots_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$m = ($_GET['m'] ?? '') === 'traz' ? 'traz' : 'lot';
$titol = $m === 'traz' ? 'Llistat Traçabilitat' : 'Llistat Lot';
head($titol);
finestra($titol, 'compra', llistat_botons());
?>
<form id="fitxa" class="fitxa" onsubmit="return false" data-llistat="lots_imp.php">
<input type="hidden" name="m" value="<?= $m ?>">
<nav class="gfmodes"><?php foreach (['lot' => 'Llistat Lot', 'traz' => 'Llistat Traçabilitat'] as $mk => $mt) echo '<a href="lots.php?m=' . $mk . '"' . ($mk === $m ? ' class="on"' : '') . '>' . h(t($mt)) . '</a>'; ?></nav>
<div class="rs"><div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= date('Y-m-01') ?>" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= date('Y-m-d') ?>"></label></fieldset>
  <div class="fila">
    <fieldset class="caixeta"><legend><?= h(t('Proveïdor')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="cli_i" class="n" style="width:8ch" data-cerca="proveidors"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cli_f" class="n" style="width:8ch" data-cerca="proveidors"></label></fieldset>
    <fieldset class="caixeta"><legend><?= h(t('Document')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="num_i" class="n" style="width:8ch"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="num_f" class="n" style="width:8ch"></label></fieldset>
  </div>
  <label class="c"><span><?= h(t('Article')) ?></span><input name="art" class="n" style="width:9ch" data-cerca="articles"></label>
  <label class="c"><span><?= h(t('Lot')) ?></span><input name="lot" style="width:20ch"></label>
  <p class="mut"><?= h(t("També surten els lots de FABRICACIÓ dels obradors (el proveïdor és l'obrador).")) ?></p>
  <?php if ($m === 'traz'): ?><p class="mut"><?= h(t('Només els albarans de compra marcats per a traçabilitat.')) ?></p><?php endif; ?>
</div></div>
</form>
<?php finestra_fi(); foot();
