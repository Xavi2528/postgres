<?php
// Llistat Articles (FACWIN ListArt.pas + captura del 19/11/2026): General, Tarifes, Etiqueta Impresora (A4 70x37, 24 per full),
// Benefici i Producció. Només articles de venda (art_tip).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$titol = 'Llistat Articles';
$sel = function (string $nom, string $etq, array $ops, bool $buit = true) { $h = '<label class="c"><span>' . h(t($etq)) . '</span><select name="' . $nom . '">' . ($buit ? '<option value=""></option>' : '');
    foreach ($ops as $k => $v) $h .= '<option value="' . h((string)$k) . '">' . h($v) . '</option>'; return $h . '</select></label>'; };
$radio = function (string $nom, array $ops, string $def) { $h = ''; foreach ($ops as $k => $v) $h .= '<label class="k"><input type="radio" name="' . $nom . '" value="' . h($k) . '"' . ($k === $def ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; return $h; };
// Períodes de tarifa (artconf art_fecN .. art_fecNf), com el desplegable de FACWIN
$periodes = [];
try { $c = q1('SELECT * FROM artconf LIMIT 1') ?? [];
    for ($i = 1; $i <= 7; $i++) if (!empty($c['art_fec' . $i])) $periodes[$i] = date('d/m/Y', strtotime($c['art_fec' . $i])) . ' ' . t('al') . ' ' . (!empty($c['art_fec' . $i . 'f']) ? date('d/m/Y', strtotime($c['art_fec' . $i . 'f'])) : ''); } catch (Throwable $e) {}
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="llistart_imp.php">
<div class="rs prod">
 <div class="col">
  <p class="mut"><?= h(t('Etiqueta A4 70x37 mm. (24 etiquetes)')) ?></p>
  <fieldset class="caixeta"><?= $radio('tipus', ['gen' => 'General', 'eti' => 'Etiqueta Impresora', 'prod' => 'Producció', 'tar' => 'Tarifes', 'ben' => 'Benefici'], 'gen') ?></fieldset>
  <fieldset class="caixeta">
   <?= $sel('tar', 'Tarifa', f_opciones('artnomt'), false) ?>
   <?= $sel('per', 'Periode Tarifa', $periodes) ?>
   <label class="k"><input type="checkbox" name="zero" value="1" checked> <?= h(t('Imprimir a 0')) ?></label>
   <label class="k"><input type="checkbox" name="dte" value="1" checked> <?= h(t('Dte')) ?></label>
   <fieldset class="caixeta"><?= $radio('preu', ['tot' => 'Total', 'inc' => 'Iva Inc.', 'sense' => 'No Iva Incl.'], 'tot') ?></fieldset>
  </fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Article')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="art_i" class="n" style="width:8ch" data-cerca="articles"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="art_f" class="n" style="width:8ch" data-cerca="articles"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Tipus Article')) ?></legend><?= $radio('fab', ['si' => 'De Fabricació', 'no' => 'No Fabricació', 'tots' => 'Tots'], 'tots') ?></fieldset>
  <?= $sel('gart', 'Grup Article', f_opciones('gart')) ?><?= $sel('gprod', 'Grup Producció', f_opciones('gprod')) ?><?= $sel('gcai', 'Grup Caixa', f_opciones('cen_t32cai')) ?>
  <?= $sel('tip', 'Tipus Article', f_opciones('gtipo')) ?><?= $sel('cfab', 'C. Fabricació', f_opciones('gfab')) ?>
  <fieldset class="caixeta"><?= $radio('ord', ['codi' => 'Per Codi', 'alfa' => 'Alfabètic', 'gart' => 'Grup Article', 'gprod' => 'Grup Producció'], 'codi') ?></fieldset>
 </div>
 <div class="col">
  <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina Per Grup')) ?></label>
  <fieldset class="caixeta fila"><label class="k"><input type="checkbox" name="alta" value="1" checked> <?= h(t('Alta')) ?></label><label class="k"><input type="checkbox" name="baixa" value="1"> <?= h(t('Baixa')) ?></label></fieldset>
  <p class="mut"><?= h(t('Per a Excel o CSV, fes servir els botons de dalt.')) ?></p>
  <fieldset class="caixeta"><legend><?= h(t('Modificar articles amb Excel')) ?></legend>
   <button type="button" id="artxls">📊 <?= h(t('Excel per modificar')) ?></button>
   <a class="btn sec" href="art_importar.php">⬆ <?= h(t('Entrar Excel modificat')) ?></a>
   <p class="mut"><?= h(t('Tots els camps dels articles filtrats. En vermell, els que no es poden modificar. No canviïs la fila 1 ni la columna art_cod.')) ?></p>
  </fieldset>
  <script>document.getElementById('artxls').addEventListener('click', function () { location.href = 'art_excel.php?' + new URLSearchParams(new FormData(document.getElementById('fitxa'))).toString(); });</script>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
