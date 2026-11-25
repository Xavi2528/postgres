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
  <?php // (2.107/2.108, l'usuari) Tiquets = vendes de les botigues (t21lin). En marcar-ho s'obre la finestra per triar les botigues;
        // amb Tiquets s'amaguen els filtres que només són dels albarans (client, ruta, vehicle, viatge, sèries, grups de client).
  $bots = []; try { $nb = []; foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $nb[(int)$r['em_cod']] = trim((string)$r['em_nom']);
      foreach (q('SELECT DISTINCT tienda FROM t21cab WHERE tienda > 0 ORDER BY 1') as $r) $bots[(int)$r['tienda']] = ($nb[(int)$r['tienda']] ?? '') !== '' ? $nb[(int)$r['tienda']] : t('Botiga') . ' ' . (int)$r['tienda']; } catch (Throwable $e) {} ?>
  <div class="nomestiq fila"><span id="tdatria" class="mut"></span> <button type="button" id="btdas" class="sec"><?= h(t('Botigues…')) ?></button></div>
  <dialog class="dpregunta dbotigues" id="dtdas"><p><b><?= h(t('Tria les botigues dels tiquets')) ?></b></p>
   <div class="rej grups"><table><thead><tr><th><input type="checkbox" id="ttotes" title="<?= h(t('Totes')) ?>"></th><th class="n"><?= h(t('Cod.')) ?></th><th><?= h(t('Botiga')) ?></th></tr></thead><tbody>
   <?php foreach ($bots as $k => $v) echo '<tr><td><input type="checkbox" name="tda[]" value="' . $k . '"></td><td class="n">' . $k . '</td><td>' . h($v) . '</td></tr>'; ?>
   <?php if (!$bots) echo '<tr><td colspan="3">' . h(t('No hi ha tiquets de cap botiga.')) . '</td></tr>'; ?>
   </tbody></table></div>
   <p class="mut"><?= h(t('Sense cap botiga marcada: totes.')) ?></p>
   <div class="botons"><button type="button" class="si" id="tdaok"><?= h(t("D'acord")) ?></button></div></dialog>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $avui ?>" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <label class="k"><input type="checkbox" name="grup" value="1"> <?= h(t('Per Grup Article')) ?></label>
  <label class="k"><input type="checkbox" name="val" value="1"> <?= h(t('Valoració')) ?></label>
  <?= $sel('prod', 'Grup Producció', $opc('gprod')) ?><div class="nomesalb"><?= $sel('ruta', 'Ruta', $opc('gruta')) ?><?= $sel('veh', 'Vehicle', $opc('vehiculo', 'g_mat')) ?><?= $sel('gfac', 'Grup Facturació', $opc('gfact')) ?></div>
  <div class="fila">
    <fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="art_i" class="n" style="width:8ch" data-cerca="articles"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="art_f" class="n" style="width:8ch" data-cerca="articles"></label></fieldset>
    <fieldset class="caixeta nomesalb"><legend><?= h(t('Client')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="cli_i" class="n" style="width:8ch" data-cerca="clients"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cli_f" class="n" style="width:8ch" data-cerca="clients"></label></fieldset>
  </div>
  <?= $sel('tip', 'Tipus Article', $opc('gtipo')) ?>
  <label class="k vermell nomesalb"><input type="checkbox" name="noiva" value="1"> <?= h(t('Clients Preu No iva inc. NO sumar IVA')) ?></label>
  <fieldset class="caixeta fila"><legend><?= h(t('Ordenar')) ?></legend>
    <?php foreach (['codi' => 'Codi', 'alfa' => 'Alfabètic', 'quant' => 'Quantitat', 'imp' => 'Import'] as $k => $v) echo '<label class="k"><input type="radio" name="ord" value="' . $k . '"' . ($k === 'codi' ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?>
  </fieldset>
 </div>
 <div class="col nomesalb">
<?= series_caixes() ?><?php // (2.28) tothom; la B només amb el permís ?>
  <fieldset class="caixeta"><legend><?= h(t('Viatge')) ?></legend><div class="viatges"><?php for ($i = 1; $i <= 9; $i++) echo '<label class="k"><input type="checkbox" name="via[]" value="' . $i . '"> ' . $i . '</label>'; ?></div></fieldset>
 </div>
 <div class="col nomesalb">
  <div class="rej grups"><table><thead><tr><th></th><th class="n"><?= h(t('Cod.')) ?></th><th><?= h(t('Grup Client')) ?></th></tr></thead><tbody>
  <?php foreach ($opc('gclien') as $k => $v) echo '<tr><td><input type="checkbox" name="gcli[]" value="' . h((string)$k) . '"></td><td class="n">' . h((string)$k) . '</td><td>' . h($v) . '</td></tr>'; ?>
  </tbody></table></div>
  <p class="mut"><?= h(t('Sense cap grup marcat: tots els clients.')) ?></p>
 </div>
</div>
</form>
<style>
form.resum .nomestiq{display:none;gap:8px;align-items:center;margin:2px 0 6px}
form.resum.tiq .nomestiq{display:flex}
form.resum.tiq .nomesalb{display:none}
dialog.dbotigues .rej{max-height:55vh;overflow:auto;text-align:left;margin:0 0 8px}
</style>
<script>
(function () {
  var f = document.getElementById('fitxa'), d = document.getElementById('dtdas'), a = document.getElementById('ttotes'),
      bs = d.querySelectorAll('input[name="tda[]"]'), txt = document.getElementById('tdatria'), k = 'erp_resum_t';
  var es = document.documentElement.lang === 'es';
  function marcades() { return [].filter.call(bs, function (b) { return b.checked; }); }
  function pinta() {
    var m = marcades();
    txt.textContent = !m.length ? (es ? 'Todas las tiendas' : 'Totes les botigues')
      : m.map(function (b) { return b.closest('tr').cells[2].textContent; }).join(', ');
    a.checked = m.length && m.length === bs.length;
  }
  function desa() { try { localStorage.setItem(k, JSON.stringify(marcades().map(function (b) { return b.value; }))); } catch (e) {} pinta(); }
  try { var s = JSON.parse(localStorage.getItem(k) || '[]'); bs.forEach(function (b) { b.checked = s.indexOf(b.value) >= 0; }); } catch (e) {}
  bs.forEach(function (b) { b.addEventListener('change', desa); });
  a.addEventListener('change', function () { bs.forEach(function (b) { b.checked = a.checked; }); desa(); });
  function obre() { d.showModal(); (bs[0] || document.getElementById('tdaok')).focus(); }
  function tanca() { d.close(); desa(); }
  document.getElementById('tdaok').addEventListener('click', tanca);
  d.addEventListener('cancel', function (ev) { ev.preventDefault(); tanca(); });
  d.addEventListener('keydown', function (ev) { ev.stopPropagation(); if (ev.key === 'Enter') { ev.preventDefault(); tanca(); } });
  document.getElementById('btdas').addEventListener('click', obre);
  function mode(obrir) { var t = f.querySelector('input[name="doc"]:checked').value === 'tiq'; f.classList.toggle('tiq', t); if (t && obrir) obre(); }
  f.querySelectorAll('input[name="doc"]').forEach(function (r) { r.addEventListener('change', function () { mode(true); }); });
  pinta(); mode(false);
})();
</script>
<?php finestra_fi(); foot();
