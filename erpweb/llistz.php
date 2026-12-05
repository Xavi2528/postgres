<?php
// Botigues Caixa > Informe Z (com FACWIN InformeZ, opció 1): dates, botigues marcades i opcions Subtotal / Terminal per data tiquets / Terminal.
// El llistat el fa llistz_imp.php a partir dels tiquets (t21cab) de la base de l'empresa.
require __DIR__ . '/inc/app.php';
require_login();
$avui = date('Y-m-d');
$bots = [];
try {
    foreach (q('SELECT DISTINCT tienda FROM t21cab WHERE tienda > 0 ORDER BY 1') as $r) $bots[(int)$r['tienda']] = t('Botiga') . ' ' . (int)$r['tienda'];
    foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) if (trim((string)$r['em_nom']) !== '') $bots[(int)$r['em_cod']] = trim((string)$r['em_nom']);
    ksort($bots);
} catch (Throwable $e) { error_log('erpweb llistz: ' . $e->getMessage()); }
// 2.347 (03/12/2026, l'usuari: «en el lista de z falta el filtro de turnos»): els torns de Torn (t49turno) i els que hi ha als tiquets
$torns = [];
try { foreach (q('SELECT DISTINCT tpv_tur t FROM t21cab WHERE tienda > 0 AND COALESCE(tpv_tur, 0) > 0') as $r) $torns[(int)$r['t']] = t('Torn') . ' ' . (int)$r['t']; } catch (Throwable $e) {}
try { foreach (q('SELECT g_cod, MAX(g_des) d FROM t49turno GROUP BY g_cod') as $r) if ((int)$r['g_cod'] > 0) $torns[(int)$r['g_cod']] = trim((string)$r['d']) !== '' ? trim((string)$r['d']) : t('Torn') . ' ' . (int)$r['g_cod']; } catch (Throwable $e) {}
ksort($torns);
head('Informe Z');
// 2.76 (l'usuari: «posa un botó a llistat de Z»): Esborrar Z, abans de Sortir
$bz = llistat_botons(); array_splice($bz, count($bz) - 1, 0, [['esborrar', 'Esborrar Z', 'href:esborrarz.php']]);
finestra('Informe Z', 'llistat', $bz);
?>
<form id="fitxa" class="fitxa llistz" onsubmit="return false" data-llistat="llistz_imp.php">
<div class="rs">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $avui ?>" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Torn')) ?></legend>
    <label class="c"><span><?= h(t('Torn')) ?></span><select name="tur"><option value=""><?= h(t('Tots')) ?></option>
    <?php foreach ($torns as $k => $v) echo '<option value="' . $k . '">' . h($k . ' · ' . $v) . '</option>'; ?></select></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Opcions')) ?></legend>
    <label class="k"><input type="checkbox" name="sub" value="1"> <?= h(t('Subtotal')) ?></label><br>
    <label class="k"><input type="checkbox" name="dia" value="1"> <?= h(t('Terminal Per Data Tiquets')) ?></label><br>
    <label class="k"><input type="checkbox" name="term" value="1"> <?= h(t('Terminal')) ?></label></fieldset>
 </div>
 <div class="col">
  <div class="rej grups"><table><thead><tr><th><input type="checkbox" id="ztotes" title="<?= h(t('Totes')) ?>"></th><th class="n"><?= h(t('Cod.')) ?></th><th><?= h(t('Botiga')) ?></th></tr></thead><tbody>
  <?php foreach ($bots as $k => $v) echo '<tr><td><input type="checkbox" name="tda[]" value="' . $k . '"></td><td class="n">' . $k . '</td><td>' . h($v) . '</td></tr>'; ?>
  </tbody></table></div>
  <p class="mut"><?= h(t('Sense cap botiga marcada: totes.')) ?></p>
 </div>
</div>
</form>
<script>
(function () {
  var a = document.getElementById('ztotes'), bs = document.querySelectorAll('input[name="tda[]"]');
  try { var s = JSON.parse(localStorage.getItem('erp_llistz_t') || '[]'); bs.forEach(function (b) { b.checked = s.indexOf(b.value) >= 0; }); } catch (e) {}
  var desa = function () { try { localStorage.setItem('erp_llistz_t', JSON.stringify([].filter.call(bs, function (b) { return b.checked; }).map(function (b) { return b.value; }))); } catch (e) {} };
  bs.forEach(function (b) { b.addEventListener('change', desa); });
  a.addEventListener('change', function () { bs.forEach(function (b) { b.checked = a.checked; }); desa(); });
})();
</script>
<?php finestra_fi(); foot();
