<?php
// Llistat Articles (FACWIN ListArt.pas + captura del 19/11/2026): General, Tarifes, Etiqueta Impresora (A4 70x37, 24 per full),
// Benefici i Producció. Només articles de venda (art_tip).
// Modificar articles amb Excel: dues icones a la barra (baixar l'Excel / entrar l'Excel modificat). Pantalla en horitzontal (19/11/2026).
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
$botons = llistat_botons();
array_splice($botons, count($botons) - 1, 0, ['|', ['xlsbaixar', 'Excel per modificar articles (tots, amb tots els camps)', 'href:art_excel.php'], ['xlspujar', 'Entrar Excel modificat', 'href:art_importar.php'], '|']);
head($titol);
finestra($titol, 'llistat', $botons);
?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="llistart_imp.php">
<div class="llart">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Llistat')) ?></legend><?= $radio('tipus', ['gen' => 'General', 'eti' => 'Etiqueta Impresora', 'prod' => 'Producció', 'tar' => 'Tarifes', 'ben' => 'Benefici'], 'gen') ?></fieldset>
  <p class="mut"><?= h(t('Etiqueta A4 70x37 mm. (24 etiquetes)')) ?></p>
  <fieldset class="caixeta"><legend><?= h(t('Ordre')) ?></legend><?= $radio('ord', ['codi' => 'Per Codi', 'alfa' => 'Alfabètic', 'gart' => 'Grup Article', 'gprod' => 'Grup Producció'], 'codi') ?></fieldset>
  <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina Per Grup')) ?></label>
 </div>
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Tarifa')) ?></legend>
   <?= $sel('tar', 'Tarifa', f_opciones('artnomt'), false) ?>
   <?= $sel('per', 'Periode Tarifa', $periodes) ?>
   <div class="fila"><label class="k"><input type="checkbox" name="zero" value="1" checked> <?= h(t('Imprimir a 0')) ?></label>
   <label class="k"><input type="checkbox" name="dte" value="1" checked> <?= h(t('Dte')) ?></label></div>
   <div class="fila"><?= $radio('preu', ['tot' => 'Total', 'inc' => 'Iva Inc.', 'sense' => 'No Iva Incl.'], 'tot') ?></div>
  </fieldset>
 </div>
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend>
   <div class="fila"><label class="c"><span><?= h(t('Inicial')) ?></span><input name="art_i" class="n" style="width:8ch" data-cerca="articles"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="art_f" class="n" style="width:8ch" data-cerca="articles"></label></div>
   <div class="fila"><label class="k"><input type="checkbox" name="alta" value="1" checked> <?= h(t('Alta')) ?></label><label class="k"><input type="checkbox" name="baixa" value="1"> <?= h(t('Baixa')) ?></label></div>
  </fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Tipus Article')) ?></legend><?= $radio('fab', ['si' => 'De Fabricació', 'no' => 'No Fabricació', 'tots' => 'Tots'], 'tots') ?></fieldset>
 </div>
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Grups')) ?></legend>
   <?= $sel('gart', 'Grup Article', f_opciones('gart')) ?><?= $sel('gprod', 'Grup Producció', f_opciones('gprod')) ?><?= $sel('gcai', 'Grup Caixa', f_opciones('cen_t32cai')) ?>
   <?= $sel('tip', 'Tipus Article', f_opciones('gtipo')) ?><?= $sel('cfab', 'C. Fabricació', f_opciones('gfab')) ?>
  </fieldset>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
