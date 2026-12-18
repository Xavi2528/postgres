<?php
// LLISTAT ENCÀRRECS amb condicions (ERP 2.405, 05/12/2026). L'usuari: «en els encàrrecs ha d'haver-hi un llistat amb les condicions
// entre dates, per botigues i si són normal, plantilla o web, no recollits». El llistat el fa encarrecs_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/encarrecs.php';   // botigues_enc()
require_login();
$avui = date('Y-m-d');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d'] ?? '')) ? (string)$_GET['d'] : $avui;
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['fin'] ?? '')) ? (string)$_GET['fin'] : $des;
$tip = (string)($_GET['tip'] ?? ''); $ami = $tip === 'a'; $bt = (int)($_GET['bot'] ?? 0);   // obert des d'Encàrrecs Botigues: les mateixes dates, botiga i tipus
$bots = botigues_enc();
head('Llistat Encàrrecs');
finestra('Llistat Encàrrecs', 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa" onsubmit="return false" data-llistat="encarrecs_imp.php">
<div class="rs">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Dia d\'entrega')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= h($des) ?>" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Botigues')) ?> <small class="mut">(<?= h(t('cap marcada = totes')) ?>)</small></legend>
   <?php foreach ($bots as $k => $n) echo '<label class="k"><input type="checkbox" name="bot[]" value="' . $k . '"' . ($bt === (int)$k ? ' checked' : '') . '> ' . h($k . ' · ' . $n) . '</label> ';
   if (!$bots) echo '<span class="err">' . h(t('Cap botiga té dades de Caixa en aquesta base.')) . '</span>'; ?></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus')) ?> <small class="mut">(<?= h(t('cap marcat = tots')) ?>)</small></legend>
   <label class="k"><input type="checkbox" name="tip[]" value="n"<?= $tip === 'n' ? ' checked' : '' ?>> M · <?= h(t('Manual')) ?></label><label class="k"><input type="checkbox" name="tip[]" value="p"<?= $tip === 'p' ? ' checked' : '' ?>> P · <?= h(t('Plantilla')) ?></label><label class="k"><input type="checkbox" name="tip[]" value="w"<?= $tip === 'w' ? ' checked' : '' ?>> W · WEB</label><label class="k"><input type="checkbox" name="tip[]" value="a"<?= $ami ? ' checked' : '' ?>> A · Amics</label></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Estat')) ?></legend>
   <label class="k"><input type="radio" name="est" value="pen"<?= $ami ? '' : ' checked' ?>> ⏳ <?= h(t('No recollits')) ?></label><label class="k"><input type="radio" name="est" value="ser"> ✔ <?= h(t('Recollits')) ?></label><label class="k"><input type="radio" name="est" value="tots"<?= $ami ? ' checked' : '' ?>> 📋 <?= h(t('Tots')) ?></label>
   <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?> (<?= h(t('cada botiga')) ?>)</label></fieldset>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
