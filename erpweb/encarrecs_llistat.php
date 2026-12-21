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
<div class="rs enccal">
 <?php // 2.835 (19/12/2026, l'usuari: «s'ha de fer com a la tenda, es posa el mes amb les inicials del que ja hi ha, si es clica surt el dia per imprimir amb les condicions que posi») ?>
 <div class="col">
  <div class="ecbar"><button type="button" id="ecant" title="<?= h(t('Mes anterior')) ?>">◀</button><b id="ecmes"></b><button type="button" id="ecseg" title="<?= h(t('Mes següent')) ?>">▶</button><button type="button" id="ecavui"><?= h(t('Avui')) ?></button></div>
  <div class="ecal" id="ecal"></div>
  <p class="eclleg"><b class="eM">M</b> <?= h(t('Manual')) ?> <b class="eW">W</b> WEB <b class="eP">P</b> <?= h(t('Plantilla')) ?> <b class="eA">A</b> Amics</p>
  <p class="mut"><?= h(t('Posa les condicions i toca un dia: surt el llistat d\'aquell dia per imprimir. Les lletres són els encàrrecs que compleixen les condicions.')) ?></p>
  <p class="err" id="ecerr" role="status"></p>
 </div>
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
   <label class="k"><input type="radio" name="fmt" value="" checked> <?= h(t('Per clients')) ?></label><label class="k"><input type="radio" name="fmt" value="q4"> 🖨 <?= h(t('4 encàrrecs per pàgina (A4)')) ?></label><label class="k"><input type="radio" name="fmt" value="art"> <?= h(t('Per articles')) ?></label>
   <label class="k"><input type="radio" name="fmt" value="cap"> <?= h(t('Només el total de cada encàrrec')) ?></label><label class="k"><input type="radio" name="fmt" value="res"> <?= h(t('Resum total')) ?></label></fieldset>
 </div>
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('De qui')) ?></legend>
   <label class="k"><input type="radio" name="qui" value="" checked> <?= h(t('Tots')) ?></label> <label class="k"><input type="radio" name="qui" value="c"> <?= h(t('Clients')) ?></label> <label class="k"><input type="radio" name="qui" value="t"> <?= h(t('Treballadors')) ?></label>
   <label class="c"><span><?= h(t('Codi inicial')) ?></span><input name="cli_i" class="n" inputmode="numeric" style="width:9ch"></label><label class="c"><span><?= h(t('Codi final')) ?></span><input name="cli_f" class="n" inputmode="numeric" style="width:9ch"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend>
   <label class="c"><span><?= h(t('Inicial')) ?></span><input name="art_i" class="n" style="width:8ch" data-cerca="articles"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="art_f" class="n" style="width:8ch" data-cerca="articles"></label>
   <?php // 2.880 (l'usuari: «el grupo de artículos para seleccionar varios», com la llista groga del FACWIN): caselles, cap marcada = tots ?>
   <div class="c"><span><?= h(t('Grup Article')) ?> <small class="mut">(<?= h(t('cap marcat = tots')) ?>)</small></span>
    <div class="grullista"><?php foreach (f_opciones('gart') as $k => $v) echo '<label class="k"><input type="checkbox" name="gru[]" value="' . h((string)$k) . '"> ' . h($k . ' - ' . $v) . '</label>'; ?></div></div>
   <label class="c"><span><?= h(t('Tipus Article')) ?></span><select name="tipa"><?= $opt(f_opciones('gtipo')) ?></select></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Encàrrec')) ?></legend>
   <label class="c"><span><?= h(t('Número inicial')) ?></span><input name="doc_i" class="n" inputmode="numeric" style="width:9ch"></label><label class="c"><span><?= h(t('Número final')) ?></span><input name="doc_f" class="n" inputmode="numeric" style="width:9ch"></label>
   <label class="c"><span><?= h(t('Hora inicial')) ?></span><input type="time" name="h_i"></label><label class="c"><span><?= h(t('Hora final')) ?></span><input type="time" name="h_f"></label>
   <label class="k"><input type="checkbox" name="obs" value="1"> <?= h(t('Només amb observacions')) ?></label></fieldset>
 </div>
</div>
</form>
<style>.grullista{max-height:190px;overflow-y:auto;border:1px solid #9fb3d6;border-radius:6px;background:#fffde8;padding:4px 8px;margin:4px 0 8px;color:#000}.grullista label.k{display:block;margin:1px 0}
.fdat{display:flex;align-items:center;gap:6px;margin:3px 0}.fdia{color:#000;background:#fff;border:1px solid #9fb3d6;border-radius:6px;font-size:17px;padding:5px 12px;cursor:pointer}
.rs.enccal{display:flex;flex-wrap:wrap}.rs.enccal>.col{flex:1 1 300px;min-width:0;max-width:560px}.rs.enccal>.col:first-child{flex:0 0 560px;max-width:100%}.ecbar{display:flex;align-items:center;gap:8px;margin-bottom:6px}.ecbar{max-width:560px}.ecbar b{flex:1;text-align:center;font-size:20px;color:#000}.ecbar button{color:#000;background:#fff;border:1px solid #9fb3d6;border-radius:6px;font-size:17px;padding:7px 14px;cursor:pointer}
.ecal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:5px;max-width:560px}.ecal span{text-align:center;font-weight:700;font-size:14px;color:#000}
.ecal button{position:relative;min-width:0;height:60px;margin:0;padding:22px 0 2px;font:700 21px/1 system-ui,sans-serif;color:#000;background:#fff;border:1px solid #999;border-radius:6px;cursor:pointer}.ecal button.buit{background:#f3f0ea;font-weight:400}.ecal button.avui{border:2px solid #1d56a5}.ecal button.on{background:#b9efbf;border:3px solid #1b7f2a}
.ecal i{position:absolute;top:2px;transform:translateX(-50%)}.ecal i,.eclleg b{font:700 13px/19px system-ui,sans-serif;min-width:19px;height:19px;text-align:center;color:#000;border-radius:4px;display:inline-block}
.ecal i.eM{left:12.5%}.ecal i.eW{left:37.5%}.ecal i.eP{left:62.5%}.ecal i.eA{left:87.5%}.eM{background:#ffd27a}.eW{background:#a8d4ff}.eP{background:#d9b8f0}.eA{background:#ffb3c7}.eclleg{margin:8px 0 4px;color:#000}.eclleg b{margin-left:10px}</style>
<script>
(function () {   // la fletxa de la data inicial mou totes dues (els mateixos dies); la de la final, només la final
  var F = document.getElementById('fitxa'), des = F.elements.des, fin = F.elements.fin;
  var mou = function (i, n) { var x = new Date((i.value || des.value || fin.value) + 'T12:00:00'); if (isNaN(x)) x = new Date(); x.setDate(x.getDate() + n);
    i.value = x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); i.dispatchEvent(new Event('change', { bubbles: true })); };
  F.querySelectorAll('.fdia').forEach(function (b) { b.onclick = function () { var n = +b.dataset.d;
    if (b.dataset.c === 'des') { mou(des, n); mou(fin, n); } else { mou(fin, n); if (fin.value < des.value) { des.value = fin.value; des.dispatchEvent(new Event('change', { bubbles: true })); } } }; });
  // ---- 2.835: el calendari del mes. Les lletres surten de encarrecs_imp.php?cal=, amb les condicions del formulari
  var $ = function (i) { return document.getElementById(i); }, es = document.documentElement.lang === 'es', lloc = es ? 'es-ES' : 'ca-ES', D = {}, n = 0, tmr = 0;
  var iso = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
  var mes = new Date((des.value || iso(new Date())) + 'T12:00:00'); mes.setDate(1);
  function pinta() {
    var y = mes.getFullYear(), m = mes.getMonth(), h = '', i, b = (mes.getDay() + 6) % 7, ult = new Date(y, m + 1, 0).getDate(), avui = iso(new Date());
    $('ecmes').textContent = mes.toLocaleDateString(lloc, { month: 'long', year: 'numeric' }).toUpperCase();
    for (i = 0; i < 7; i++) h += '<span>' + new Date(2024, 0, 1 + i, 12).toLocaleDateString(lloc, { weekday: 'short' }).replace('.', '').toUpperCase() + '</span>';
    for (i = 0; i < b; i++) h += '<span></span>';
    for (i = 1; i <= ult; i++) { var f = iso(new Date(y, m, i, 12)), c = D[f] || {}, on = f >= des.value && f <= (fin.value || des.value);
      var L = [['n', 'M'], ['w', 'W'], ['p', 'P'], ['a', 'A']].filter(function (x) { return c[x[0]]; });
      h += '<button type="button" data-f="' + f + '" class="' + (on ? 'on ' : '') + (f === avui ? 'avui ' : '') + (L.length ? '' : 'buit') + '" title="' + L.map(function (x) { return x[1] + ': ' + c[x[0]]; }).join(' · ') + '">' + L.map(function (x) { return '<i class="e' + x[1] + '">' + x[1] + '</i>'; }).join('') + i + '</button>'; }
    $('ecal').innerHTML = h;
  }
  function carrega() {
    var k = ++n, q = new URLSearchParams(new FormData(F)); q.set('cal', iso(mes).slice(0, 7));
    fetch(F.dataset.llistat + '?' + q.toString(), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).catch(function () { return { error: es ? 'Sin conexión con el servidor.' : 'Sense connexió amb el servidor.' }; })
      .then(function (j) { if (k !== n) return; $('ecerr').textContent = j.error || ''; D = j.d || {}; pinta(); });
  }
  function vesA(x) { x.setDate(1); mes = x; D = {}; pinta(); carrega(); }
  $('ecant').onclick = function () { vesA(new Date(mes.getFullYear(), mes.getMonth() - 1, 1, 12)); };
  $('ecseg').onclick = function () { vesA(new Date(mes.getFullYear(), mes.getMonth() + 1, 1, 12)); };
  $('ecavui').onclick = function () { vesA(new Date()); };
  $('ecal').onclick = function (ev) { var b = ev.target.closest('[data-f]'); if (!b) return; des.value = fin.value = b.dataset.f; pinta(); $('bpant').click(); };   // el dia, a la pantalla, a punt d'imprimir
  F.addEventListener('change', function (ev) {
    if (ev.target === des || ev.target === fin) { var x = new Date(des.value + 'T12:00:00'); if (!isNaN(x) && iso(x).slice(0, 7) !== iso(mes).slice(0, 7)) { clearTimeout(tmr); tmr = setTimeout(function () { vesA(x); }, 50); } else pinta(); return; }
    clearTimeout(tmr); tmr = setTimeout(carrega, 250); });
  // com surt (per clients, 4 per pàgina...): es recorda en aquest aparell
  try { var fm = localStorage.getItem('erp_encll_fmt'); F.querySelectorAll('input[name=fmt]').forEach(function (r) { if (r.value === fm) r.checked = true; r.addEventListener('change', function () { try { localStorage.setItem('erp_encll_fmt', r.value); } catch (e) {} }); }); } catch (e) {}
  pinta(); carrega();
})();
</script>
<?php finestra_fi(); foot();
