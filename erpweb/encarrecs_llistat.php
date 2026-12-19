<?php
// LLISTAT ENCÀRRECS amb condicions (ERP 2.405, 05/12/2026). L'usuari: «en els encàrrecs ha d'haver-hi un llistat amb les condicions
// entre dates, per botigues i si són normal, plantilla o web, no recollits». El llistat el fa encarrecs_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/encarrecs.php';   // botigues_enc()
require_login();
$avui = date('Y-m-d');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d'] ?? '')) ? (string)$_GET['d'] : $avui;
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['fin'] ?? '')) ? (string)$_GET['fin'] : $des;
$tip = (string)($_GET['tip'] ?? ''); $ami = $tip === 'a'; $bt = (int)($_GET['bot'] ?? 0);   // obert des d'Encàrrecs Botigues: les mateixes dates, botiga i tipus
$bots = botigues_enc();
head('Llistat Encàrrecs');
finestra('Llistat Encàrrecs', 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa" onsubmit="return false" data-llistat="encarrecs_imp.php">
<div class="rs">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Dia d\'entrega')) ?></legend><?php // 2.834 (19/12/2026, l'usuari: «en listado de encargos las fechas han de llevar flecha derecha e izquierda»)
   $fle = fn(string $c, int $d) => '<button type="button" class="fdia" data-c="' . $c . '" data-d="' . $d . '" tabindex="-1" title="' . h(t($d < 0 ? 'Dia anterior' : 'Dia següent')) . '">' . ($d < 0 ? '◀' : '▶') . '</button>'; ?>
   <div class="fdat"><?= $fle('des', -1) ?><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= h($des) ?>" autofocus></label><?= $fle('des', 1) ?></div>
   <div class="fdat"><?= $fle('fin', -1) ?><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label><?= $fle('fin', 1) ?></div></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Botigues')) ?> <small class="mut">(<?= h(t('cap marcada = totes')) ?>)</small></legend>
   <?php foreach ($bots as $k => $n) echo '<label class="k"><input type="checkbox" name="bot[]" value="' . $k . '"' . ($bt === (int)$k ? ' checked' : '') . '> ' . h($k . ' · ' . $n) . '</label> ';
   if (!$bots) echo '<span class="err">' . h(t('Cap botiga té dades de Caixa en aquesta base.')) . '</span>'; ?></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus')) ?> <small class="mut">(<?= h(t('cap marcat = tots')) ?>)</small></legend>
   <label class="k"><input type="checkbox" name="tip[]" value="n"<?= $tip === 'n' ? ' checked' : '' ?>> M · <?= h(t('Manual')) ?></label><label class="k"><input type="checkbox" name="tip[]" value="p"<?= $tip === 'p' ? ' checked' : '' ?>> P · <?= h(t('Plantilla')) ?></label><label class="k"><input type="checkbox" name="tip[]" value="w"<?= $tip === 'w' ? ' checked' : '' ?>> W · WEB</label><label class="k"><input type="checkbox" name="tip[]" value="a"<?= $ami ? ' checked' : '' ?>> A · Amics</label></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Estat')) ?></legend>
   <label class="k"><input type="radio" name="est" value="pen"<?= $ami ? '' : ' checked' ?>> ⏳ <?= h(t('No recollits')) ?></label><label class="k"><input type="radio" name="est" value="ser"> ✔ <?= h(t('Recollits')) ?></label><label class="k"><input type="radio" name="est" value="tots"<?= $ami ? ' checked' : '' ?>> 📋 <?= h(t('Tots')) ?></label>
   <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?> (<?= h(t('cada botiga')) ?>)</label></fieldset>
  <?php // 2.834 (19/12/2026, l'usuari: «aquesta és la pantalla del llistat d'encàrrecs», foto de FACWIN): les condicions que faltaven
  $opt = fn(array $o) => '<option value=""></option>' . implode('', array_map(fn($k, $v) => '<option value="' . h((string)$k) . '">' . h($k . ' - ' . $v) . '</option>', array_keys($o), $o)); ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Com surt')) ?></legend>
   <label class="k"><input type="radio" name="fmt" value="" checked> <?= h(t('Per clients')) ?></label><label class="k"><input type="radio" name="fmt" value="art"> <?= h(t('Per articles')) ?></label>
   <label class="k"><input type="radio" name="fmt" value="cap"> <?= h(t('Només el total de cada encàrrec')) ?></label><label class="k"><input type="radio" name="fmt" value="res"> <?= h(t('Resum total')) ?></label></fieldset>
 </div>
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('De qui')) ?></legend>
   <label class="k"><input type="radio" name="qui" value="" checked> <?= h(t('Tots')) ?></label> <label class="k"><input type="radio" name="qui" value="c"> <?= h(t('Clients')) ?></label> <label class="k"><input type="radio" name="qui" value="t"> <?= h(t('Treballadors')) ?></label>
   <label class="c"><span><?= h(t('Codi inicial')) ?></span><input name="cli_i" class="n" inputmode="numeric" style="width:9ch"></label><label class="c"><span><?= h(t('Codi final')) ?></span><input name="cli_f" class="n" inputmode="numeric" style="width:9ch"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend>
   <label class="c"><span><?= h(t('Inicial')) ?></span><input name="art_i" class="n" style="width:8ch" data-cerca="articles"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="art_f" class="n" style="width:8ch" data-cerca="articles"></label>
   <label class="c"><span><?= h(t('Grup Article')) ?></span><select name="gru"><?= $opt(f_opciones('gart')) ?></select></label><label class="c"><span><?= h(t('Tipus Article')) ?></span><select name="tipa"><?= $opt(f_opciones('gtipo')) ?></select></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Encàrrec')) ?></legend>
   <label class="c"><span><?= h(t('Número inicial')) ?></span><input name="doc_i" class="n" inputmode="numeric" style="width:9ch"></label><label class="c"><span><?= h(t('Número final')) ?></span><input name="doc_f" class="n" inputmode="numeric" style="width:9ch"></label>
   <label class="c"><span><?= h(t('Hora inicial')) ?></span><input type="time" name="h_i"></label><label class="c"><span><?= h(t('Hora final')) ?></span><input type="time" name="h_f"></label>
   <label class="k"><input type="checkbox" name="obs" value="1"> <?= h(t('Només amb observacions')) ?></label></fieldset>
 </div>
</div>
</form>
<style>.fdat{display:flex;align-items:center;gap:6px;margin:3px 0}.fdia{color:#000;background:#fff;border:1px solid #9fb3d6;border-radius:6px;font-size:17px;padding:5px 12px;cursor:pointer}</style>
<script>
(function () {   // la fletxa de la data inicial mou totes dues (els mateixos dies); la de la final, només la final
  var F = document.getElementById('fitxa'), des = F.elements.des, fin = F.elements.fin;
  var mou = function (i, n) { var x = new Date((i.value || des.value || fin.value) + 'T12:00:00'); if (isNaN(x)) x = new Date(); x.setDate(x.getDate() + n);
    i.value = x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); i.dispatchEvent(new Event('change', { bubbles: true })); };
  F.querySelectorAll('.fdia').forEach(function (b) { b.onclick = function () { var n = +b.dataset.d;
    if (b.dataset.c === 'des') { mou(des, n); mou(fin, n); } else { mou(fin, n); if (fin.value < des.value) { des.value = fin.value; des.dispatchEvent(new Event('change', { bubbles: true })); } } }; });
})();
</script>
<?php finestra_fi(); foot();
