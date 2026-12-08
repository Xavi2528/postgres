<?php
// Llistat Lot / Llistat Traçabilitat (com FACWIN, LisLote / LisTraz): lots entrats amb els albarans de compra. El llistat el fa lots_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
// 2.628: m=cerca = TRAÇABILITAT D'UN LOT en els dos sentits (traca_imp.php): lot → fabricacions · fabricació → lots de matèria.
const LOTS_MODES = ['cerca' => 'Traçabilitat d\'un lot', 'lot' => 'Llistat Lot', 'traz' => 'Llistat Traçabilitat'];
$m = isset(LOTS_MODES[$_GET['m'] ?? '']) ? (string)$_GET['m'] : 'lot';
$titol = LOTS_MODES[$m];
head($titol);
finestra($titol, 'compra', llistat_botons());
?>
<form id="fitxa" class="fitxa" onsubmit="return false" data-llistat="<?= $m === 'cerca' ? 'traca_imp.php' : 'lots_imp.php' ?>">
<input type="hidden" name="m" value="<?= $m ?>">
<nav class="gfmodes"><?php foreach (LOTS_MODES as $mk => $mt) echo '<a href="lots.php?m=' . $mk . '"' . ($mk === $m ? ' class="on"' : '') . '>' . h(t($mt)) . '</a>'; ?></nav>
<?php if ($m === 'cerca'): ?>
<div class="rs"><div class="col">
  <label class="c"><span><?= h(t('Lot, etiqueta o fabricació')) ?></span><input name="q" id="tq" style="width:26ch;font-weight:700" autocomplete="off" spellcheck="false" autofocus></label>
  <p class="mut"><?= h(t('Llegeix o escriu el lot del proveïdor, l\'etiqueta del sac (A123.2.26), la fabricació (F480) o el lot del producte.')) ?></p>
  <p class="mut"><?= h(t('O bé, deixa-ho buit i busca per article i dates:')) ?></p>
  <label class="c"><span><?= h(t('Article')) ?></span><input name="art" class="n" style="width:9ch" data-cerca="articles"></label>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= date('Y-m-d', strtotime('-60 days')) ?>"></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= date('Y-m-d') ?>"></label></fieldset>
</div></div>
</form>
<script>document.getElementById('tq').addEventListener('keydown', function (e) { if (e.key === 'Enter' && this.value.trim()) { e.preventDefault(); e.stopPropagation(); document.getElementById('bpant').click(); this.select(); } });</script>
<?php finestra_fi(); foot(); exit; endif; ?>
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
