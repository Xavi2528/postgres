<?php
// 2.194 (28/11/2026, l'usuari: menú Botigues Caixa › Informes Vendes de FACWIN, «ves haciéndolos todos»): una sola pantalla de filtres
// per als 12 informes (?inf=...); cada informe ensenya només els filtres que fa servir. El llistat el fa informes_vendes_imp.php
// amb els tiquets de les botigues (t21cab / t21lin), els moviments (t42mov) i els articles de l'Oficina.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
const INF_VENDES = [
    'art' => ['Informe Articles', ['art', 'ord', 'sep']],
    'artdia' => ['Informe Articles per dia', ['art', 'sep']],
    'hor' => ['Informe Horari', ['interval']],
    'horset' => ['Informe Horari Setmanal', ['interval']],
    'horart' => ['Horari per article', ['art', 'ordh', 'arribat', 'interval']],   // 2.834 (19/12/2026): venut per hora, sobrat i última venda
    'caixa' => ['Informe Caixa', []],
    'iva' => ['Llistat d\'IVA', ['perdia']],
    'mov' => ['Informe Moviments Caixa', ['tipmov']],
    'ben' => ['Informe Benefici', ['art', 'ord', 'sep']],
    'anual' => ['Informe Anual Venda', ['any', 'quant']],
    'tiq' => ['Imprimir Tiquets', ['tiq']],
    'esttiq' => ['Estadística Tiquets', []],
    'caixer' => ['Informe Caixer/a', []],
    // 2.195 (l'usuari: «Sí, sigue», la resta d'opcions del menú Botigues Caixa)
    'pres' => ['Informe Presència', ['treb']],
    'stock' => ['Informe Stock Actual', ['nodata', 'artr', 'zero']],
    'albmag' => ['Llistat Albarans Magatzem', ['artr', 'tipalb']],
    'locz' => ['Localitzar Z i Comanda forn', ['detall']],
    'cre' => ['Crèdits de les botigues', ['credit']],   // 2.789.7 (16/12/2026, l'usuari: «un listado de créditos de una tienda o de todas»)
];
$inf = isset(INF_VENDES[$_GET['inf'] ?? '']) ? (string)$_GET['inf'] : 'art';
[$titol, $camps] = INF_VENDES[$inf];
// 2.914 (22/12/2026, l'usuari: «imprimir tickets: tienda y fecha, los tickets de arriba abajo, al lado lo que tiene, e imprimir el que queremos»):
//   Caixa i Z › Imprimir Tiquets obre la llista de tiquets (botigues.php?caixa=1&tiq=1); el llistat d'abans, amb &vell=1
if ($inf === 'tiq' && !isset($_GET['vell'])) { header('Location: botigues.php?caixa=1&tiq=1'); exit; }
if ($inf === 'cre') {
    require_once __DIR__ . '/inc/facwin_mmm.php'; require_once __DIR__ . '/inc/facwin_taules.php'; require_once __DIR__ . '/inc/credits.php';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {   // «esborrar_…»: csrf_check demana la contrasenya
        csrf_check(); @set_time_limit(120); $a = (string)($_POST['a'] ?? '');
        try {
            if ($a === 'esborrar_rep') json_out(['ok' => 1, 'n' => cre_arregla()]);
            if ($a === 'cre_compta' || $a === 'esborrar_tot') { $tie = (int)($_POST['botiga'] ?? 0); if ($tie < 1) throw new RuntimeException(t('Tria la botiga.')); json_out(['ok' => 1] + ($a === 'cre_compta' ? cre_compta($tie) : ['n' => cre_buida($tie)])); }   // 2.789.9
            if ($a !== 'cre_mirar' && $a !== 'esborrar_cre') throw new RuntimeException(t('Acció desconeguda.'));
            $tie = (int)($_POST['botiga'] ?? 0); if ($tie < 1) throw new RuntimeException(t('Tria la botiga.'));
            $f = $_FILES['dades'] ?? null; if (!$f || !is_uploaded_file((string)$f['tmp_name'])) throw new RuntimeException(t('Tria el fitxer T44CRE.DB.'));
            $n = null;
            if ($a === 'esborrar_cre') { $tria = json_decode((string)($_POST['tria'] ?? ''), true); if (!is_array($tria) || !$tria) throw new RuntimeException(t('No has marcat res.')); $n = cre_aplica($tie, (string)$f['tmp_name'], $tria); }
            $c = cre_compara($tie, (string)$f['tmp_name']); $l = []; foreach ($c['files'] as $k => $x) $l[] = array_merge([(string)$k], array_slice($x, 0, 9));
            json_out(['ok' => 1, 'n' => $n, 'files' => $l, 'comuns' => $c['comuns'], 'aqui' => $c['aqui'], 'alla' => $c['alla']]);
        } catch (Throwable $e) { error_log('erpweb credits: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400); }
    }
}
$te = fn(string $c) => in_array($c, $camps, true);
$avui = date('Y-m-d');
// 2.862 (20/12/2026, l'usuari: «en los listados de tiendas se ha de pedir por ese dato»): filtre de torn als informes fets amb els tiquets
$torns = [];
if (in_array($inf, ['art', 'artdia', 'ben', 'hor', 'horset', 'iva', 'tiq', 'esttiq', 'caixer'], true)) {
    $torns = [1 => t('Torn') . ' 1', 2 => t('Torn') . ' 2'];
    try { foreach (q('SELECT g_cod, MAX(g_des) d FROM t49turno GROUP BY g_cod') as $r) if ((int)$r['g_cod'] > 0) $torns[(int)$r['g_cod']] = trim((string)$r['d']) ?: t('Torn') . ' ' . (int)$r['g_cod']; } catch (Throwable $e) {}
    ksort($torns);
}
$bots = [];
try {
    foreach (q('SELECT DISTINCT tienda FROM t21cab WHERE tienda > 0 ORDER BY 1') as $r) $bots[(int)$r['tienda']] = t('Botiga') . ' ' . (int)$r['tienda'];
    foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) if (trim((string)$r['em_nom']) !== '') $bots[(int)$r['em_cod']] = trim((string)$r['em_nom']);
    ksort($bots);
} catch (Throwable $e) { error_log('erpweb informes_vendes: ' . $e->getMessage()); }
$opt = fn(array $o) => '<option value=""></option>' . implode('', array_map(fn($k, $v) => '<option value="' . h((string)$k) . '">' . h($k . ' - ' . $v) . '</option>', array_keys($o), $o));
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa llistz" onsubmit="return false" data-llistat="informes_vendes_imp.php">
<input type="hidden" name="inf" value="<?= h($inf) ?>">
<div class="rs">
 <div class="col">
  <?php if ($te('any')): ?>
  <fieldset class="caixeta"><legend><?= h(t('Any')) ?></legend>
    <label class="c"><span><?= h(t('Any')) ?></span><input type="number" name="any" value="<?= date('Y') ?>" min="2000" max="2100" style="width:8ch" autofocus></label>
    <label class="c"><span><?= h(t('Comparar amb')) ?></span><input type="number" name="any2" value="<?= date('Y') - 1 ?>" min="2000" max="2100" style="width:8ch"></label></fieldset>
  <?php elseif ($te('nodata')): ?>
  <p class="mut"><?= h(t('El stock que té ara cada botiga (el que envien les botigues).')) ?></p>
  <?php else: ?>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $te('credit') ? '' : $avui ?>" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <?php endif; ?>
  <?php if ($torns): ?>
  <fieldset class="caixeta"><legend><?= h(t('Torn')) ?></legend>
    <label class="c"><span><?= h(t('Torn')) ?></span><select name="torn"><option value=""><?= h(t('Tots')) ?></option><?php foreach ($torns as $k => $v) echo '<option value="' . $k . '">' . h($k . ' · ' . $v) . '</option>'; ?></select></label></fieldset>
  <?php endif; ?>
  <?php if ($te('art')): ?>
  <fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="art_i" class="n" style="width:8ch" data-cerca="articles"></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input name="art_f" class="n" style="width:8ch" data-cerca="articles"></label>
    <label class="c"><span><?= h(t('Grup Article')) ?></span><select name="gru"><?= $opt(f_opciones('gart')) ?></select></label>
    <label class="c"><span><?= h(t('Grup Caixa')) ?></span><select name="cai"><?= $opt(f_opciones('cen_t32cai')) ?></select></label></fieldset>
  <?php endif; ?>
  <?php if ($te('artr')): ?>
  <fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="art_i" class="n" style="width:8ch" data-cerca="articles"></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input name="art_f" class="n" style="width:8ch" data-cerca="articles"></label></fieldset>
  <?php endif; ?>
  <?php if ($te('ord')): ?>
  <fieldset class="caixeta"><legend><?= h(t('Ordre')) ?></legend>
    <label class="k"><input type="radio" name="ord" value="cod" checked> <?= h(t('Codi')) ?></label>
    <label class="k"><input type="radio" name="ord" value="des"> <?= h(t('Descripció')) ?></label>
    <label class="k"><input type="radio" name="ord" value="imp"> <?= h(t('Import')) ?></label>
    <label class="k"><input type="radio" name="ord" value="can"> <?= h(t('Quantitat')) ?></label></fieldset>
  <?php endif; ?>
  <?php if ($te('ordh')): ?>
  <fieldset class="caixeta"><legend><?= h(t('Ordre')) ?></legend>
    <label class="k"><input type="radio" name="ord" value="cod" checked> <?= h(t('Codi')) ?></label>
    <label class="k"><input type="radio" name="ord" value="des"> <?= h(t('Descripció')) ?></label>
    <label class="k"><input type="radio" name="ord" value="can"> <?= h(t('Més venuts')) ?></label>
    <label class="k"><input type="radio" name="ord" value="sob"> <?= h(t('Més devolucions')) ?></label>
    <label class="k"><input type="radio" name="ord" value="dif"> <?= h(t('Més diferència')) ?></label>
    <label class="k"><input type="radio" name="ord" value="ult"> <?= h(t('Els que s\'han acabat abans')) ?></label></fieldset>
  <?php endif; ?>
  <fieldset class="caixeta"><legend><?= h(t('Opcions')) ?></legend>
    <?php if ($te('arribat')): ?><label class="k"><input type="checkbox" name="arr" value="1"> <?= h(t('Només els articles que són als albarans')) ?></label><br>
    <label class="k"><input type="checkbox" name="junt" value="1"> <?= h(t('Totes les botigues juntes')) ?></label><br><label class="k"><input type="checkbox" name="pvp0" value="1" checked> <?= h(t('Amb PVP a 0')) ?></label><br>
    <label class="c"><span><?= h(t('Z inicial')) ?></span><input name="z_i" class="n" inputmode="numeric" style="width:9ch"></label><label class="c"><span><?= h(t('Z final')) ?></span><input name="z_f" class="n" inputmode="numeric" style="width:9ch"></label>
    <label class="c"><span><?= h(t('Caixer/a (codi)')) ?></span><input name="caj" class="n" inputmode="numeric" style="width:6ch"></label><label class="c"><span><?= h(t('Torn')) ?></span><input name="tur" class="n" inputmode="numeric" style="width:6ch"></label><?php endif; ?>
    <?php if ($te('sep')): ?><label class="k"><input type="checkbox" name="sep" value="1"> <?= h(t('Cada botiga per separat')) ?></label><br><?php endif; ?>
    <?php if ($te('interval')): ?><label class="c"><span><?= h(t('Interval')) ?></span><select name="int"><?php if ($te('arribat')): ?><option value="120">2 <?= h(t('hores')) ?></option><?php endif; ?><option value="60">1 <?= h(t('hora')) ?></option><option value="30">30 <?= h(t('minuts')) ?></option><?php if (!$te('arribat')): ?><option value="15">15 <?= h(t('minuts')) ?></option><?php endif; ?></select></label><br><?php endif; ?>
    <?php if ($te('perdia')): ?><label class="k"><input type="checkbox" name="dia" value="1"> <?= h(t('Detall per dia')) ?></label><br><?php endif; ?>
    <?php if ($te('quant')): ?><label class="k"><input type="checkbox" name="tiq" value="1"> <?= h(t('Nombre de tiquets en lloc de l\'import')) ?></label><br><?php endif; ?>
    <?php if ($te('tipmov')): ?><label class="c"><span><?= h(t('Moviments')) ?></span><select name="tm"><option value=""><?= h(t('Tots')) ?></option><option value="0"><?= h(t('Entrades')) ?></option><option value="1"><?= h(t('Sortides')) ?></option></select></label><br><?php endif; ?>
    <?php if ($te('tiq')): ?><label class="c"><span><?= h(t('Tiquet del')) ?></span><input name="t_i" class="n" style="width:9ch"></label><label class="c"><span><?= h(t('al')) ?></span><input name="t_f" class="n" style="width:9ch"></label>
      <label class="c"><span><?= h(t('Caixer/a (codi)')) ?></span><input name="caj" class="n" style="width:6ch"></label><?php endif; ?>
    <?php if ($te('treb')): ?><label class="c"><span><?= h(t('Treballador/a (codi)')) ?></span><input name="treb" class="n" style="width:6ch"></label><br>
      <label class="k"><input type="checkbox" name="nomtot" value="1"> <?= h(t('Només el total d\'hores')) ?></label><br><?php endif; ?>
    <?php if ($te('zero')): ?><label class="k"><input type="checkbox" name="zero" value="1"> <?= h(t('Treure també els que tenen stock 0')) ?></label><br><?php endif; ?>
    <?php if ($te('tipalb')): ?><label class="c"><span><?= h(t('Tipus')) ?></span><select name="ta"><option value=""><?= h(t('Tots')) ?></option><option value="E"><?= h(t('Entrades')) ?></option><option value="S"><?= h(t('Regularització')) ?></option><option value="D"><?= h(t('Devolucions')) ?></option></select></label><br>
      <label class="k"><input type="checkbox" name="det" value="1" checked> <?= h(t('Amb les línies')) ?></label><br><?php endif; ?>
    <?php if ($te('detall')): ?><label class="k"><input type="checkbox" name="det" value="1"> <?= h(t('Amb el detall de la comanda del forn')) ?></label><br><?php endif; ?>
    <?php if ($te('credit')): ?><label class="c"><span><?= h(t('Crèdits')) ?></span><select name="est"><option value=""><?= h(t('Pendents de cobrar')) ?></option><option value="C"><?= h(t('Cobrats')) ?></option><option value="T"><?= h(t('Tots')) ?></option></select></label><br>
      <label class="c"><span><?= h(t('Nom del client')) ?></span><input name="nom" style="width:22ch"></label><br>
      <label class="k"><input type="checkbox" name="res" value="1"> <?= h(t('Només el total de cada client')) ?></label><br>
      <label class="k"><input type="checkbox" name="det" value="1"> <?= h(t('Veure què porta cada tiquet')) ?></label><br><span class="mut"><?= h(t('Data inicial en blanc: des del principi.')) ?></span><?php endif; ?>
    <?php if (!$te('credit') && !$te('arribat') && !$te('sep') && !$te('interval') && !$te('perdia') && !$te('quant') && !$te('tipmov') && !$te('tiq') && !$te('treb') && !$te('zero') && !$te('tipalb') && !$te('detall')) echo '<span class="mut">' . h(t('Cap opció')) . '</span>'; ?>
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
(function () {   // les botigues marcades es recorden (les mateixes per a tots els informes de vendes)
  var a = document.getElementById('ztotes'), bs = document.querySelectorAll('input[name="tda[]"]'), k = 'erp_infvend_t';
  try { var s = JSON.parse(localStorage.getItem(k) || '[]'); bs.forEach(function (b) { b.checked = s.indexOf(b.value) >= 0; }); } catch (e) {}
  var desa = function () { try { localStorage.setItem(k, JSON.stringify([].filter.call(bs, function (b) { return b.checked; }).map(function (b) { return b.value; }))); } catch (e) {} };
  bs.forEach(function (b) { b.addEventListener('change', desa); });
  a.addEventListener('change', function () { bs.forEach(function (b) { b.checked = a.checked; }); desa(); });
})();
</script>
<?php if ($inf === 'cre') require __DIR__ . '/inc/credits_pantalla.php'; finestra_fi(); foot();
