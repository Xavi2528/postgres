<?php
// Resum Vendes (com FACWIN): filtres i el llistat a la pantalla (visor). El llistat el fa resum_imp.php amb els mateixos filtres.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$avui = date('Y-m-d');
$opc = fn($t, $k = 'g_cod', $d = 'g_des') => f_opciones($t, $k, $d);
$sel = function (string $nom, string $etq, array $ops) { $h = '<label class="c"><span>' . h(t($etq)) . '</span><select name="' . $nom . '"><option value=""></option>';
    foreach ($ops as $k => $v) $h .= '<option value="' . h((string)$k) . '">' . h($v) . '</option>'; return $h . '</select></label>'; };
head('Resum Vendes');
finestra('Resum Vendes', 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa resum" onsubmit="return false" data-llistat="resum_imp.php">
<div class="rs">
 <div class="col">
  <fieldset class="caixeta fila"><label class="k"><input type="radio" name="doc" value="alb" checked> <?= h(t('Albarà')) ?></label><label class="k"><input type="radio" name="doc" value="fac"> <?= h(t('Factura')) ?></label><label class="k"><input type="radio" name="doc" value="tiq"> <?= h(t('Tiquets')) ?></label></fieldset>
  <?php // (2.107, l'usuari) Tiquets = vendes de les botigues (t21lin); la botiga només compta amb Tiquets
  $bots = []; try { $nb = []; foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $nb[(int)$r['em_cod']] = trim((string)$r['em_nom']);
      foreach (q('SELECT DISTINCT tienda FROM t21cab WHERE tienda > 0 ORDER BY 1') as $r) $bots[(int)$r['tienda']] = (int)$r['tienda'] . ' - ' . ($nb[(int)$r['tienda']] ?? t('Botiga')); } catch (Throwable $e) {}
  echo $sel('tda', 'Botiga (Tiquets)', $bots); ?>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $avui ?>" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <label class="k"><input type="checkbox" name="grup" value="1"> <?= h(t('Per Grup Article')) ?></label>
  <label class="k"><input type="checkbox" name="val" value="1"> <?= h(t('Valoració')) ?></label>
  <?= $sel('prod', 'Grup Producció', $opc('gprod')) ?><?= $sel('ruta', 'Ruta', $opc('gruta')) ?><?= $sel('veh', 'Vehicle', $opc('vehiculo', 'g_mat')) ?><?= $sel('gfac', 'Grup Facturació', $opc('gfact')) ?>
  <div class="fila">
    <fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="art_i" class="n" style="width:8ch" data-cerca="articles"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="art_f" class="n" style="width:8ch" data-cerca="articles"></label></fieldset>
    <fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="cli_i" class="n" style="width:8ch" data-cerca="clients"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cli_f" class="n" style="width:8ch" data-cerca="clients"></label></fieldset>
  </div>
  <?= $sel('tip', 'Tipus Article', $opc('gtipo')) ?>
  <label class="k vermell"><input type="checkbox" name="noiva" value="1"> <?= h(t('Clients Preu No iva inc. NO sumar IVA')) ?></label>
  <fieldset class="caixeta fila"><legend><?= h(t('Ordenar')) ?></legend>
    <?php foreach (['codi' => 'Codi', 'alfa' => 'Alfabètic', 'quant' => 'Quantitat', 'imp' => 'Import'] as $k => $v) echo '<label class="k"><input type="radio" name="ord" value="' . $k . '"' . ($k === 'codi' ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?>
  </fieldset>
 </div>
 <div class="col">
<?= series_caixes() ?><?php // (2.28) tothom; la B només amb el permís ?>
  <fieldset class="caixeta"><legend><?= h(t('Viatge')) ?></legend><div class="viatges"><?php for ($i = 1; $i <= 9; $i++) echo '<label class="k"><input type="checkbox" name="via[]" value="' . $i . '"> ' . $i . '</label>'; ?></div></fieldset>
 </div>
 <div class="col">
  <div class="rej grups"><table><thead><tr><th></th><th class="n"><?= h(t('Cod.')) ?></th><th><?= h(t('Grup Client')) ?></th></tr></thead><tbody>
  <?php foreach ($opc('gclien') as $k => $v) echo '<tr><td><input type="checkbox" name="gcli[]" value="' . h((string)$k) . '"></td><td class="n">' . h((string)$k) . '</td><td>' . h($v) . '</td></tr>'; ?>
  </tbody></table></div>
  <p class="mut"><?= h(t('Sense cap grup marcat: tots els clients.')) ?></p>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
