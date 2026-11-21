<?php
// Llistats de comptabilitat (com FACWIN): ?m=major Llibre Major · ?m=sumes Sumes i Saldos · ?m=pig Compte de Pèrdues i Guanys · ?m=sit Balanç de Situació.
// El llistat el fa comptes_imp.php (Pantalla, Impressora o E-mail).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$m = in_array($_GET['m'] ?? '', ['major', 'sumes', 'pig', 'sit', 'dif'], true) ? $_GET['m'] : 'sumes';
$titol = ['major' => 'Llistat Llibre Major', 'sumes' => 'Sumes i Saldos', 'pig' => 'Compte de Pèrdues i Guanys', 'sit' => 'Balanç de Situació', 'dif' => 'Diferències Sumes Saldos i Previsió'][$m];
$any = any_actual(); $f = ficha_empresa();
$ini = (string)($f['g_fei'] ?? "$any-01-01"); $fi = (string)($f['g_fef'] ?? "$any-12-31");
head($titol);
finestra($titol, 'major', llistat_botons());
?>
<form id="fitxa" class="fitxa comptes" onsubmit="return false" data-llistat="comptes_imp.php">
<input type="hidden" name="m" value="<?= $m ?>">
<nav class="gfmodes"><?php foreach (['sumes' => 'Sumes i Saldos', 'pig' => 'Compte de Pèrdues i Guanys', 'sit' => 'Balanç de Situació', 'major' => 'Llistat Llibre Major', 'dif' => 'Diferències Sumes Saldos i Previsió'] as $mk => $mt) echo '<a href="comptes.php?m=' . $mk . '"' . ($mk === $m ? ' class="on"' : '') . '>' . h(t($mt)) . '</a>'; ?></nav>
<div class="rs"><div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <?php if ($m === 'major' || $m === 'sumes' || $m === 'pig'): ?><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= h(substr($ini, 0, 10)) ?>" autofocus></label><?php endif; ?>
    <label class="c"><span><?= h(t($m === 'major' || $m === 'sumes' || $m === 'pig' ? 'Final' : 'Fins a')) ?></span><input type="date" name="fin" value="<?= h(substr($fi, 0, 10)) ?>"></label></fieldset>
  <?php if ($m === 'major' || $m === 'sumes'): ?>
  <fieldset class="caixeta"><legend><?= h(t('Subcompta')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="cta_i" style="width:11ch" data-cerca="subctes"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cta_f" style="width:11ch" data-cerca="subctes"></label></fieldset>
  <?php endif; ?>
  <?php if ($m === 'sumes'): ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Nivell')) ?></legend><?php foreach ([3, 4, 5, 9] as $n) echo '<label class="k"><input type="radio" name="niv" value="' . $n . '"' . ($n === 9 ? ' checked' : '') . '> ' . $n . '</label>'; ?></fieldset>
  <label class="k"><input type="checkbox" name="zero" value="1" checked> <?= h(t('Treure les que tenen saldo 0')) ?></label>
  <?php elseif ($m === 'major'): ?>
  <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?> (<?= h(t('per subcompta')) ?>)</label>
  <label class="k"><input type="checkbox" name="buides" value="1"> <?= h(t('També les subcomptes sense moviments')) ?></label>
  <?php elseif ($m === 'dif'): ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus LListat')) ?></legend><label class="k"><input type="radio" name="qui" value="cli" checked> <?= h(t('Clients')) ?></label><label class="k"><input type="radio" name="qui" value="prov"> <?= h(t('Proveïdors')) ?></label></fieldset>
  <?php if (veu_serie()): ?><fieldset class="caixeta fila"><label class="k"><input type="checkbox" name="totes" value="1" checked> <?= h(t('Sèrie')) ?>: <?= h(t('Totes')) ?></label><select name="serie"><option>A</option><option>B</option></select></fieldset><?php endif; ?>
  <p class="mut"><?= h(t('Surten només les subcomptes on el saldo comptable no coincideix amb els venciments pendents (previsió).')) ?></p>
  <?php else: ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Detall')) ?></legend><?php foreach ([2 => 'Grups', 3 => 'Apartats', 5 => 'Comptes'] as $n => $tx) echo '<label class="k"><input type="radio" name="niv" value="' . $n . '"' . ($n === 5 ? ' checked' : '') . '> ' . h(t($tx)) . '</label>'; ?></fieldset>
  <label class="k"><input type="checkbox" name="zero" value="1" checked> <?= h(t('Treure les línies a 0')) ?></label>
  <?php if ($m === 'pig'): ?><p class="mut"><?= h(t('Es pot posar qualsevol data, també d\'altres anys o uns quants anys junts.')) ?></p><?php endif; ?>
  <?php endif; ?>
  <?php if ($m !== 'dif' && veu_serie()): ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Sèrie')) ?></legend><?php foreach (['' => 'Total', 'A' => 'A', 'B' => 'B'] as $sv => $st) echo '<label class="k"><input type="radio" name="ser" value="' . $sv . '"' . ($sv === '' ? ' checked' : '') . '> ' . h(t($st)) . '</label>'; ?></fieldset>
  <?php endif; ?>
  <label class="k"><input type="checkbox" name="regul" value="1"> <?= h(t('Incloure regularització i tancament')) ?></label>
</div></div>
</form>
<?php finestra_fi(); foot();
