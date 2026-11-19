<?php
// Llistats de Producció de la mateixa pantalla de FACWIN (Fabricacio.pas, modes 5-8):
//   ?m=dev  Llistat Devolucions (lin_dev, article × client)      ?m=car  Llistat Càrrega Vehicle (per vehicle, article × client)
//   ?m=inc  Llistat Incidències (línies marcades Càrrec/Encàrrec/Envasat)   ?m=info  Informació Article (línies de cada article)
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
//   ?m=est  Estadística Producció (EstFabricacio.pas: fins a 4 períodes en columnes)   ?m=enc  Llistat Encàrrecs amb Text (LisEnc.pas, taula cargos)
$m = $_GET['m'] ?? 'dev'; if (!in_array($m, ['dev', 'car', 'inc', 'info', 'est', 'enc'], true)) $m = 'dev';
$titol = ['dev' => 'Llistat Devolucions', 'car' => 'Llistat Càrrega Vehicle', 'inc' => 'Llistat Incidències', 'info' => 'Informació Article', 'est' => 'Estadística Producció', 'enc' => 'Llistat Encàrrecs amb Text'][$m];
$avui = date('Y-m-d');
$ii = fn($n, $cerca) => '<label class="c"><span>' . h(t('Inicial')) . '</span><input name="' . $n . '_i" class="n" style="width:8ch" data-cerca="' . $cerca . '"></label><label class="c"><span>' . h(t('Final')) . '</span><input name="' . $n . '_f" class="n" style="width:8ch" data-cerca="' . $cerca . '"></label>';
$sel = function (string $nom, string $etq, array $ops) { $h = '<label class="c"><span>' . h(t($etq)) . '</span><select name="' . $nom . '"><option value=""></option>';
    foreach ($ops as $k => $v) $h .= '<option value="' . h((string)$k) . '">' . h($v) . '</option>'; return $h . '</select></label>'; };
$llista = function (string $nom, array $ops) { $h = '<div class="mllista">'; foreach ($ops as $k => $v) $h .= '<label><input type="checkbox" name="' . $nom . '[]" value="' . h((string)$k) . '"> ' . h($k . ' - ' . $v) . '</label>'; return $h . '</div>'; };
$radio = function (string $nom, string $etq, array $ops) { $h = '<fieldset class="caixeta"><legend>' . h(t($etq)) . '</legend>'; $p = true;
    foreach ($ops as $k => $v) { $h .= '<label class="k"><input type="radio" name="' . $nom . '" value="' . h($k) . '"' . ($p ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; $p = false; } return $h . '</fieldset>'; };
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="fabricacio_imp.php">
<input type="hidden" name="m" value="<?= h($m) ?>">
<?php if ($m === 'enc'): ?>
<div class="rs prod">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $avui ?>" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend><?= $ii('cli', 'clients') ?></fieldset>
  <?= $radio('ord', 'Ordenat', ['data' => 'Data', 'des' => 'Descripció', 'cli' => 'Client']) ?>
 </div>
</div>
</form>
<?php finestra_fi(); foot(); return; endif; ?>
<div class="rs prod">
<?php if ($m === 'est'): ?>
 <div class="col">
  <label class="k"><input type="checkbox" name="comp" value="1"> <?= h(t('Comparar amb devolucions')) ?></label>
<?php for ($i = 1; $i <= 4; $i++): ?>
  <fieldset class="caixeta"><legend><?= $i > 2 ? '<input type="checkbox" name="per' . $i . '" value="1"> ' : '' ?><?= h(t('Quantitat')) ?> <?= $i ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des<?= $i ?>" value="<?= $avui ?>"<?= $i === 1 ? ' autofocus' : '' ?>></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin<?= $i ?>" value="<?= $avui ?>"></label></fieldset>
<?php endfor; ?>
  <label class="k"><input type="checkbox" name="detgrup" value="1"> <?= h(t('Detallat Grup Producció')) ?></label>
 </div>
<?php endif; ?>
 <div class="col">
<?php if ($m !== 'est'): ?>  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $avui ?>" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
<?php endif; ?>
  <?= $sel('prod', 'Grup Producció', f_opciones('gprod')) ?><?= $sel('ruta', 'Ruta', f_opciones('gruta')) ?><?= $sel('veh', 'Vehicle', f_opciones('vehiculo', 'g_mat')) ?>
  <div class="fila"><fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend><?= $ii('art', 'articles') ?></fieldset><fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend><?= $ii('cli', 'clients') ?></fieldset></div>
<?php if ($m === 'inc'): ?>
  <?= $radio('tipus', 'Tipus', ['car' => 'Càrrec', 'enc' => 'Encàrrec', 'env' => 'Envasat']) ?>
  <label class="k"><input type="checkbox" name="det" value="1"> <?= h(t('Detallat')) ?></label>
  <?= $radio('ord', 'Ordenat', ['cli' => 'Per Client', 'alb' => 'Albarà']) ?>
<?php elseif ($m === 'info'): ?>
  <?= $radio('tipus', 'Tipus', ['can' => 'Quantitat', 'dev' => 'Devol.']) ?>
  <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?></label>
  <label class="k"><input type="checkbox" name="percli" value="1"> <?= h(t('Ordenat Per Client')) ?></label>
<?php endif; ?>
 </div>
 <div class="col">
<?php if (veu_serie()): ?>  <fieldset class="caixeta fila"><label class="k"><input type="checkbox" name="totes" value="1" checked> <?= h(t('Sèrie')) ?>: <?= h(t('Totes')) ?></label>
    <select name="serie"><?php foreach (f_opciones('gserie', 'g_cod', 'g_des') as $k => $v) echo '<option value="' . h((string)$k) . '">' . h((string)$k) . '</option>'; ?></select></fieldset><?php endif; ?>
  <fieldset class="caixeta"><legend><?= h(t('Viatge')) ?></legend><div class="viatges"><?php for ($i = 1; $i <= 9; $i++) echo '<label class="k"><input type="checkbox" name="via[]" value="' . $i . '"> ' . $i . '</label>'; ?></div></fieldset>
 </div>
 <div class="col">
  <?= $llista('cli', array_slice(f_opciones('clients', 'cli_cod', 'cli_raz'), 0, 400, true)) ?>
  <?= $llista('gart', f_opciones('gart')) ?>
  <p class="mut"><?= h(t('Sense cap marcat: tots.')) ?></p>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
