<?php
// Llistats de comptabilitat (com FACWIN): ?m=major Llibre Major · ?m=sumes Sumes i Saldos · ?m=pig Compte de Pèrdues i Guanys · ?m=sit Balanç de Situació.
// El llistat el fa comptes_imp.php (Pantalla, Impressora o E-mail).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$m = in_array($_GET['m'] ?? '', ['major', 'sumes', 'pig', 'sit', 'dif', 'diari'], true) ? $_GET['m'] : 'sumes';
$titol = ['diari' => 'Llistat d\'Apunts entre dates', 'major' => 'Llistat Llibre Major', 'sumes' => 'Sumes i Saldos', 'pig' => 'Compte de Pèrdues i Guanys', 'sit' => 'Balanç de Situació', 'dif' => 'Diferències Sumes Saldos i Previsió'][$m];
$any = any_actual(); $f = ficha_empresa();
$ini = (string)($f['g_fei'] ?? "$any-01-01"); $fi = (string)($f['g_fef'] ?? "$any-12-31");
head($titol);
finestra($titol, 'major', llistat_botons());
?>
<form id="fitxa" class="fitxa comptes" onsubmit="return false" data-llistat="comptes_imp.php">
<input type="hidden" name="m" value="<?= $m ?>">
<nav class="gfmodes"><?php foreach (['sumes' => 'Sumes i Saldos', 'pig' => 'Compte de Pèrdues i Guanys', 'sit' => 'Balanç de Situació', 'major' => 'Llistat Llibre Major', 'diari' => 'Llistat d\'Apunts entre dates', 'dif' => 'Diferències Sumes Saldos i Previsió'] as $mk => $mt) echo '<a href="' . ($mk === 'diari' ? 'diari.php' : 'comptes.php?m=' . $mk) . '"' . ($mk === $m ? ' class="on"' : '') . '>' . h(t($mt)) . '</a>'; ?></nav>
<div class="rs"><div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <?php $dosDates = in_array($m, ['major', 'sumes', 'pig', 'diari'], true); ?>
    <?php if ($dosDates): ?><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= h(substr($ini, 0, 10)) ?>" autofocus></label><?php endif; ?>
    <label class="c"><span><?= h(t($dosDates ? 'Final' : 'Fins a')) ?></span><input type="date" name="fin" value="<?= h(substr($fi, 0, 10)) ?>"></label></fieldset>
  <?php if ($m === 'diari'): // 2.113 (l'usuari): llistat d'apunts entre dates ?>
  <fieldset class="caixeta"><legend><?= h(t('Apunt')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="ap_i" class="n" inputmode="numeric" style="width:9ch"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="ap_f" class="n" inputmode="numeric" style="width:9ch"></label></fieldset>
  <?php endif; ?>
  <?php if ($m === 'major' || $m === 'sumes' || $m === 'diari'): ?>
  <fieldset class="caixeta"><legend><?= h(t('Subcompta')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="cta_i" style="width:11ch" data-cerca="subctes"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cta_f" style="width:11ch" data-cerca="subctes"></label></fieldset>
  <?php endif; ?>
  <?php if ($m === 'sumes'): ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Nivell')) ?></legend><?php foreach (range(3, 9) as $n) echo '<label class="k"><input type="radio" name="niv" value="' . $n . '"' . ($n === 9 ? ' checked' : '') . '> ' . $n . '</label>'; ?></fieldset>
  <label class="k"><input type="checkbox" name="zero" value="1" checked> <?= h(t('Treure les que tenen saldo 0')) ?></label>
  <?php elseif ($m === 'major'): ?>
  <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?> (<?= h(t('per subcompta')) ?>)</label>
  <label class="k"><input type="checkbox" name="buides" value="1"> <?= h(t('També les subcomptes sense moviments')) ?></label>
  <?php elseif ($m === 'diari'): ?>
  <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?> (<?= h(t('per apunt')) ?>)</label>
  <p class="mut"><?= h(t('Cada apunt amb les seves línies, per data i número. Amb subcompta, només les línies d\'aquelles subcomptes.')) ?></p>
  <?php elseif ($m === 'dif'): ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus LListat')) ?></legend><label class="k"><input type="radio" name="qui" value="cli" checked> <?= h(t('Clients')) ?></label><label class="k"><input type="radio" name="qui" value="prov"> <?= h(t('Proveïdors')) ?></label></fieldset>
  <?php if (veu_serie()): ?><fieldset class="caixeta fila"><label class="k"><input type="checkbox" name="totes" value="1"> <?= h(t('Sèrie')) ?>: <?= h(t('Totes')) ?></label><select name="serie"><option>A</option><option>B</option></select></fieldset><?php endif; ?>
  <p class="mut"><?= h(t('Surten només les subcomptes on el saldo comptable no coincideix amb els venciments pendents (previsió).')) ?></p>
  <?php else: ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Detall')) ?></legend><?php foreach ([2 => 'Grups', 3 => 'Apartats', 5 => 'Comptes'] as $n => $tx) echo '<label class="k"><input type="radio" name="niv" value="' . $n . '"' . ($n === 5 ? ' checked' : '') . '> ' . h(t($tx)) . '</label>'; ?></fieldset>
  <?php // 2.583 (l'usuari: «faltan los dígitos para el filtro por cuentas»): com FACWIN, Nivell 4 a 9; se'n poden marcar uns quants ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Nivell')) ?> (<?= h(t('dígits del compte')) ?>)</legend><?php foreach (range(4, 9) as $n) echo '<label class="k"><input type="checkbox" name="dig' . $n . '" value="1"> ' . $n . '</label>'; ?></fieldset>
  <label class="k"><input type="checkbox" name="zero" value="1" checked> <?= h(t('Treure les línies a 0')) ?></label>
  <?php if ($m === 'pig'): ?><p class="mut"><?= h(t('Es pot posar qualsevol data, també d\'altres anys o uns quants anys junts.')) ?></p><?php endif; ?>
  <?php endif; ?>
  <?php if ($m !== 'dif' && veu_serie()): ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Sèrie')) ?></legend><?php foreach (['' => 'Total', 'A' => 'A', 'B' => 'B'] as $sv => $st) echo '<label class="k"><input type="radio" name="ser" value="' . $sv . '"' . ($sv === 'A' ? ' checked' : '') . '> ' . h(t($st)) . '</label>'; ?></fieldset>
  <?php endif; ?>
  <label class="k"><input type="checkbox" name="regul" value="1"> <?= h(t('Incloure regularització i tancament')) ?></label>
</div></div>
</form>
<?php finestra_fi(); foot();
