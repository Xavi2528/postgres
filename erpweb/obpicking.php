<?php
// Picking de l'Obrador (2.61, 25/11/2026, l'usuari: «el picking es el listado de reparto de la oficina» amb els filtres
// «data, totals o detallats, ruta, viatge, vehicle»). Fa el Llistat de Repartiment (produccio_imp.php?m=rep) amb només aquests filtres.
//   Totals   = cada article amb la quantitat total (tipus=tot)
//   Detallats = cada article amb una columna per client (el llistat de l'Oficina, amb la columna Total)
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$dema = date('Y-m-d', strtotime('+1 day'));
$sel = function (string $nom, string $etq, array $ops) { $h = '<label class="c"><span>' . h(t($etq)) . '</span><select name="' . $nom . '"><option value="">' . h(t('Totes')) . '</option>';
    foreach ($ops as $k => $v) $h .= '<option value="' . h((string)$k) . '">' . h($k . ' - ' . $v) . '</option>'; return $h . '</select></label>'; };
head('Picking');
finestra('Picking', 'llistat', [['imprimir', 'Impressora', 'id:bimp'], ['pantalla', 'Pantalla', 'id:bpant'], ['sortir', 'Sortir', 'href:obrepart.php']]);
?>
<form id="fitxa" class="fitxa obpicking" onsubmit="return false" data-llistat="produccio_imp.php">
<input type="hidden" name="m" value="rep"><input type="hidden" name="total" value="1">
<input type="hidden" name="des" id="pdes" value="<?= $dema ?>"><input type="hidden" name="fin" id="pfin" value="<?= $dema ?>">
 <label class="c"><span><?= h(t('Data')) ?></span><input type="date" id="pdata" value="<?= $dema ?>" required
   oninput="document.getElementById('pdes').value=document.getElementById('pfin').value=this.value"></label>
 <fieldset class="caixeta"><legend><?= h(t('Llistat')) ?></legend>
   <label class="k"><input type="radio" name="tipus" value="tot"> <?= h(t('Totals')) ?></label>
   <label class="k"><input type="radio" name="tipus" value="det" checked> <?= h(t('Detallats')) ?></label></fieldset>
 <?= $sel('ruta', 'Ruta', f_opciones('gruta')) ?>
 <fieldset class="caixeta"><legend><?= h(t('Viatge')) ?></legend><div class="viatges"><?php for ($i = 1; $i <= 9; $i++) echo '<label class="k"><input type="checkbox" name="via[]" value="' . $i . '"> ' . $i . '</label>'; ?></div></fieldset>
 <?= $sel('veh', 'Vehicle', f_opciones('vehiculo', 'g_mat')) ?>
 <p class="mut"><?= h(t('Sense cap viatge marcat: tots.')) ?></p>
</form>
<?php finestra_fi(); foot();
