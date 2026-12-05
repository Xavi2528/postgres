<?php
// Botigues Caixa > Botigues Tresoreria (?m=tes, com FACWIN Tesoreria) i Botigues Desquadrament (?m=des, com FACWIN InformeZ opció 4):
// dates, botigues marcades i opcions. El llistat el fa tresoreria_imp.php a partir dels tancaments (t24cie) i moviments (t42mov).
require __DIR__ . '/inc/app.php';
require_login();
$m = ($_GET['m'] ?? '') === 'des' ? 'des' : 'tes';
$titol = $m === 'des' ? 'Botigues Desquadrament' : 'Botigues Tresoreria';
$avui = date('Y-m-d');
$bots = [];
try {
    foreach (q('SELECT DISTINCT tienda FROM t24cie WHERE tienda > 0 ORDER BY 1') as $r) $bots[(int)$r['tienda']] = t('Botiga') . ' ' . (int)$r['tienda'];
    foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) if (trim((string)$r['em_nom']) !== '') $bots[(int)$r['em_cod']] = trim((string)$r['em_nom']);
    ksort($bots);
} catch (Throwable $e) { error_log('erpweb tresoreria: ' . $e->getMessage()); }
head($titol);
finestra($titol, 'tresoreria', llistat_botons());
?>
<form id="fitxa" class="fitxa llistz" onsubmit="return false" data-llistat="tresoreria_imp.php">
<input type="hidden" name="m" value="<?= $m ?>">
<div class="rs">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $avui ?>" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Opcions')) ?></legend>
  <?php if ($m === 'tes'): ?>
    <label class="k"><input type="checkbox" name="mon" value="1"> <?= h(t('Imprimir Plantilla monedes')) ?></label><br>
    <label class="k"><input type="checkbox" name="tot" value="1"> <?= h(t('Total per botiga al final')) ?></label>
  <?php else: ?>
    <label class="k"><input type="checkbox" name="ord" value="1"> <?= h(t('Ordenar per desquadrament')) ?></label>
  <?php endif; ?>
  </fieldset>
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
  var a = document.getElementById('ztotes'), bs = document.querySelectorAll('input[name="tda[]"]'), k = 'erp_tres_t';
  try { var s = JSON.parse(localStorage.getItem(k) || '[]'); bs.forEach(function (b) { b.checked = s.indexOf(b.value) >= 0; }); } catch (e) {}
  var desa = function () { try { localStorage.setItem(k, JSON.stringify([].filter.call(bs, function (b) { return b.checked; }).map(function (b) { return b.value; }))); } catch (e) {} };
  bs.forEach(function (b) { b.addEventListener('change', desa); });
  a.addEventListener('change', function () { bs.forEach(function (b) { b.checked = a.checked; }); desa(); });
})();
</script>
<?php finestra_fi(); foot();
