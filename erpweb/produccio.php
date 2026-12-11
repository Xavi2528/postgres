<?php
// Llistat de Producció (?m=prod) i Llistat de Repartiment (?m=rep) (com FACWIN, Fabricacio modes 0 i 4).
// Filtres comuns; a la dreta: clients, grups d'article i grups de producció (marcant-ne uns quants; cap = tots).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$rep = ($_GET['m'] ?? '') === 'rep'; $titol = $rep ? 'Llistat de Repartiment' : 'Llistat de Producció';
$dema = date('Y-m-d', strtotime('+1 day'));
// 2.359 (l'usuari: «posarem una icona a dalt, que serà ORDRE DE PRODUCCIÓ; a la pantalla ens ha de demanar data, grup d'article (panaderia,
// brioixeria) i obrador; si ho deixem en blanc és tot» · «ho posarem en columnes: envasos, kg i unitats»): ve dels albarans, com el llistat
// 2.360 (l'usuari: «la pantalla que ja hi ha, icona d'estadística»): la pantalla principal és l'Ordre de producció; el llistat d'abans (?m=prod) és la icona Estadística
// 2.690 (l'usuari: «aquesta Ordre de producció no la vull, no serveix»): el menú obre directament el Llistat de Producció; l'Ordre només amb ?m=ord (línies antigues de la Impressió de la nit)
if (($_GET['m'] ?? '') === 'ord') {
    head('Ordre de producció');
    $bo = llistat_botons(); array_splice($bo, count($bo) - 1, 0, ['|', ['estadistica', 'Estadística (llistat de producció)', 'href:produccio.php?m=prod']]);
    finestra('Ordre de producció', 'llistat', $bo); ?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="produccio_imp.php">
<input type="hidden" name="m" value="ord">
<div class="col" style="display:flex;flex-direction:column;gap:10px;max-width:520px">
 <label class="c"><span><?= h(t('Data')) ?></span><input type="date" name="des" value="<?= $dema ?>" autofocus></label>
 <label class="c"><span><?= h(t('Grup Article')) ?></span><select name="gart"><option value=""><?= h(t('Tots')) ?></option><?php foreach (f_opciones('gart') as $k => $v) echo '<option value="' . h((string)$k) . '">' . h($k . ' - ' . $v) . '</option>'; ?></select></label>
 <?php // 2.363 (l'usuari: «no és grup d'obrador, és obrador» · «l'obrador és un proveïdor que té marcat Obrador i la sèrie és la F»): Aiguafreda, Riera...
       require_once __DIR__ . '/inc/obrador.php'; $obs = []; try { $obs = prov_obradors(); } catch (Throwable $e) {} ?>
 <label class="c"><span><?= h(t('Obrador')) ?></span><select name="pob"><option value=""><?= h(t('Tots')) ?></option><?php foreach ($obs as $o) echo '<option value="' . $o['c'] . '">' . h($o['c'] . ' - ' . $o['d']) . '</option>'; ?></select></label>
 <?php // 2.365: departament de l'obrador (Proveïdors › Departaments): surt a la capçalera de l'ordre ?>
 <label class="c"><span><?= h(t('Departament')) ?></span><select name="pdep"><option value=""><?= h(t('Tots')) ?></option><?php foreach (obr_deps() as $d) echo '<option value="' . $d['id'] . '" data-ob="' . $d['prov'] . '">' . h($d['provd'] . ' › ' . $d['cod'] . ' - ' . $d['des']) . '</option>'; ?></select></label>
 <script>(function () { var f = document.getElementById('fitxa'), o = f.elements.pob, d = f.elements.pdep;
   function filtra() { var v = o.value; Array.prototype.forEach.call(d.options, function (x) { if (!x.value) return; var ok = !v || x.dataset.ob === v; x.hidden = !ok; x.disabled = !ok; });
     if (d.selectedOptions[0] && d.selectedOptions[0].disabled) d.value = ''; }
   o.addEventListener('change', filtra); filtra(); })();</script>
 <p class="mut"><?= h(t('Els articles marcats «Article de Producció» dels albarans d\'aquest dia (sense la sèrie F), sumats per l\'equivalent de producció: envasos, kg i unitats. En blanc = tots.')) ?></p>
</div>
</form>
<?php finestra_fi(); foot(); exit;
}
$ii = fn($n, $cerca) => '<label class="c"><span>' . h(t('Inicial')) . '</span><input name="' . $n . '_i" class="n" style="width:8ch" data-cerca="' . $cerca . '"></label><label class="c"><span>' . h(t('Final')) . '</span><input name="' . $n . '_f" class="n" style="width:8ch" data-cerca="' . $cerca . '"></label>';
$sel = function (string $nom, string $etq, array $ops) { $h = '<label class="c"><span>' . h(t($etq)) . '</span><select name="' . $nom . '"><option value=""></option>';
    foreach ($ops as $k => $v) $h .= '<option value="' . h((string)$k) . '">' . h($v) . '</option>'; return $h . '</select></label>'; };
$llista = function (string $nom, array $ops) { $h = '<div class="mllista">'; foreach ($ops as $k => $v) $h .= '<label><input type="checkbox" name="' . $nom . '[]" value="' . h((string)$k) . '"> ' . h($k . ' - ' . $v) . '</label>'; return $h . '</div>'; };
head($titol);
$bo = llistat_botons();   // 2.690: fora la icona que anava a l'Ordre de producció
finestra($titol, 'llistat', $bo);
?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="produccio_imp.php">
<input type="hidden" name="m" value="<?= $rep ? 'rep' : 'prod' ?>">
<?php // 2.361 (l'usuari: «a dalt quatre dates, inici i final, dos i dos, servirà per fer les estadístiques»): el 2n període és per comparar (en blanc = llistat normal) ?>
<div class="fila" style="gap:12px;margin-bottom:8px;align-items:flex-end">
 <fieldset class="caixeta fila"><legend><?= h(t($rep ? 'Data' : 'Període 1')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $dema ?>" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $dema ?>"></label></fieldset>
 <?php if (!$rep): ?><fieldset class="caixeta fila"><legend><?= h(t('Període 2 (per comparar)')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des2"></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin2"></label></fieldset><?php endif; ?>
</div>
<div class="rs prod">
 <div class="col">
  <?= $sel('cfab', 'C.Fabricació', f_opciones('gfab')) ?>
  <label class="k"><input type="checkbox" name="total" value="1"> <?= h(t($rep ? 'Imprimir Totals' : 'Imprimir Total Quantitat')) ?></label>
  <label class="k"><input type="checkbox" name="detgrup" value="1"> <?= h(t('Detallat Grup Producció')) ?></label>
  <?= $sel('prod', 'Grup Producció', f_opciones('gprod')) ?><?= $sel('ruta', 'Ruta', f_opciones('gruta')) ?><?= $sel('veh', 'Vehicle', f_opciones('vehiculo', 'g_mat')) ?>
  <?= $rep ? $sel('repr', 'Representant', f_opciones('repres')) : '' ?>
  <div class="fila"><fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend><?= $ii('art', 'articles') ?></fieldset><fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend><?= $ii('cli', 'clients') ?></fieldset></div>
  <?= $sel('tip', 'Tipus Article', f_opciones('gtipo')) ?>
  <?= $rep ? '' : $sel('obr', 'G.Obrador', f_opciones('gobr')) ?>
 </div>
 <div class="col">
<?= series_caixes() ?><?php // (2.28) tothom; la B només amb el permís ?>
  <fieldset class="caixeta"><legend><?= h(t('Ordenar Per')) ?></legend>
    <?php foreach (['codi' => $rep ? 'Codi' : 'Codi Equiv.', 'grup' => 'Grup Article', 'form' => 'Codi Fórmula', 'alfa' => 'Alfabètic'] as $k => $v) echo '<label class="k"><input type="radio" name="ord" value="' . $k . '"' . ($k === 'codi' ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Viatge')) ?></legend><div class="viatges" style="display:grid;grid-template-columns:repeat(3,auto);gap:2px 14px;width:max-content"><?php for ($i = 1; $i <= 9; $i++) echo '<label class="k"><input type="checkbox" name="via[]" value="' . $i . '"> ' . $i . '</label>'; ?></div></fieldset>
  <?= $rep ? '<label class="k"><input type="checkbox" name="nomcli" value="1"> ' . h(t('Nom Conf. Rep. Client')) . '</label>' : '<label class="k"><input type="checkbox" name="detvia" value="1"> ' . h(t('Detallat Per Viatge')) . '</label>' ?>
 </div>
 <div class="col">
  <?= $llista('cli', array_slice(f_opciones('clients', 'cli_cod', 'cli_raz'), 0, 400, true)) ?>
  <?= $llista('gart', f_opciones('gart')) ?>
  <?= $llista('gprod', f_opciones('gprod')) ?>
  <p class="mut"><?= h(t('Sense cap marcat: tots.')) ?></p>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
