<?php
// Botigues Caixa > Informe Venda-Devolucions (com FACWIN InformeZ opció 7): per botiga i article, el que l'Oficina li ha servit
// (albarans al client de la botiga), la previsió i el real del full de comanda, les entrades i sortides de magatzem de la botiga,
// la venda i les devolucions. El llistat el fa vendev_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$avui = date('Y-m-d');
$bots = [];
try {
    foreach (q('SELECT DISTINCT tienda FROM t21cab WHERE tienda > 0 ORDER BY 1') as $r) $bots[(int)$r['tienda']] = t('Botiga') . ' ' . (int)$r['tienda'];
    foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) if (trim((string)$r['em_nom']) !== '') $bots[(int)$r['em_cod']] = trim((string)$r['em_nom']);
    ksort($bots);
} catch (Throwable $e) { error_log('erpweb vendev: ' . $e->getMessage()); }
$opt = fn(array $o) => '<option value=""></option>' . implode('', array_map(fn($k, $v) => '<option value="' . h((string)$k) . '">' . h($k . ' - ' . $v) . '</option>', array_keys($o), $o));
head('Informe Venda-Devolucions');
finestra('Informe Venda-Devolucions', 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa llistz" onsubmit="return false" data-llistat="vendev_imp.php">
<div class="rs">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $avui ?>" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="art_i" class="n" style="width:8ch" data-cerca="articles"></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input name="art_f" class="n" style="width:8ch" data-cerca="articles"></label>
    <label class="c"><span><?= h(t('Grup Article')) ?></span><select name="gru"><?= $opt(f_opciones('gart')) ?></select></label>
    <label class="c"><span><?= h(t('Grup Caixa')) ?></span><select name="cai"><?= $opt(f_opciones('cen_t32cai')) ?></select></label>
    <label class="c"><span><?= h(t('Tipus Article')) ?></span><select name="tip"><?= $opt(f_opciones('gtipo')) ?></select></label>
    <label class="k"><input type="checkbox" name="zero" value="1"> <?= h(t('Total a 0')) ?></label></fieldset>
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
  var a = document.getElementById('ztotes'), bs = document.querySelectorAll('input[name="tda[]"]'), k = 'erp_vendev_t';
  try { var s = JSON.parse(localStorage.getItem(k) || '[]'); bs.forEach(function (b) { b.checked = s.indexOf(b.value) >= 0; }); } catch (e) {}
  var desa = function () { try { localStorage.setItem(k, JSON.stringify([].filter.call(bs, function (b) { return b.checked; }).map(function (b) { return b.value; }))); } catch (e) {} };
  bs.forEach(function (b) { b.addEventListener('change', desa); });
  a.addEventListener('change', function () { bs.forEach(function (b) { b.checked = a.checked; }); desa(); });
})();
</script>
<?php finestra_fi(); foot();
