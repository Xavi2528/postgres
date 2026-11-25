<?php
// Picking de l'Obrador (2.61, 25/11/2026, l'usuari: «el picking es el listado de reparto de la oficina» amb els filtres
// «data, totals o detallats, ruta, viatge, vehicle» i «pantalla o impresora»). Fa el Llistat de Repartiment (produccio_imp.php?m=rep).
//   Totals    = cada article amb la quantitat total (tipus=tot)
//   Detallats = cada article amb una columna per client (el llistat de l'Oficina, amb la columna Total)
// 2.62 (l'usuari: «la hemos de hacer como pantalla tactil»): tot amb botons grans, sense desplegables ni caselles petites.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$dema = date('Y-m-d', strtotime('+1 day'));
// botó gran que és un radio o una casella (l'input amagat, el botó es pinta segons si està marcat)
$tb = fn(string $tipus, string $nom, string $val, string $txt, bool $on = false, string $cls = '') => '<label class="tb' . ($cls ? ' ' . $cls : '') . '"><input type="' . $tipus . '" name="' . h($nom) . '" value="' . h($val) . '"' . ($on ? ' checked' : '') . '><span>' . h($txt) . '</span></label>';
$rutes = f_opciones('gruta'); $vehicles = f_opciones('vehiculo', 'g_mat');
head('Picking');
?>
<form id="fitxa" class="obpick" onsubmit="return false" data-llistat="produccio_imp.php">
<input type="hidden" name="m" value="rep"><input type="hidden" name="total" value="1">
<input type="hidden" name="des" id="pdes" value="<?= $dema ?>"><input type="hidden" name="fin" id="pfin" value="<?= $dema ?>">
<h2 class="obnom"><?= h(t('Picking')) ?></h2>

<div class="pfila"><b><?= h(t('Data')) ?></b><div class="pbots">
  <button type="button" class="tb fl" data-dies="-1" aria-label="<?= h(t('Dia anterior')) ?>">◀</button>
  <span class="pdata" id="pdtxt"></span>
  <button type="button" class="tb fl" data-dies="1" aria-label="<?= h(t('Dia següent')) ?>">▶</button>
  <button type="button" class="tb" data-dia="0"><?= h(t('Avui')) ?></button>
  <button type="button" class="tb" data-dia="1"><?= h(t('Demà')) ?></button>
</div></div>

<div class="pfila"><b><?= h(t('Llistat')) ?></b><div class="pbots">
  <?= $tb('radio', 'tipus', 'tot', t('Totals')) . $tb('radio', 'tipus', 'det', t('Detallats'), true) ?>
</div></div>

<div class="pfila"><b><?= h(t('Ruta')) ?></b><div class="pbots">
  <?php echo $tb('radio', 'ruta', '', t('Totes'), true); foreach ($rutes as $k => $v) echo $tb('radio', 'ruta', (string)$k, trim($k . ' ' . $v)); ?>
</div></div>

<div class="pfila"><b><?= h(t('Viatge')) ?></b><div class="pbots" id="pvia">
  <button type="button" class="tb on" id="pviaTots"><?= h(t('Tots')) ?></button>
  <?php for ($i = 1; $i <= 9; $i++) echo $tb('checkbox', 'via[]', (string)$i, (string)$i, false, 'num'); ?>
</div></div>

<div class="pfila"><b><?= h(t('Vehicle')) ?></b><div class="pbots">
  <?php echo $tb('radio', 'veh', '', t('Tots'), true); foreach ($vehicles as $k => $v) echo $tb('radio', 'veh', (string)$k, trim($k . ' ' . $v)); ?>
</div></div>

<div class="pfila paccions">
  <button type="button" class="obt" id="bpant"><?= icona_f('pantalla', 48) ?><span><?= h(t('Pantalla')) ?></span></button>
  <button type="button" class="obt" id="bimp"><?= icona_f('imprimir', 48) ?><span><?= h(t('Impressora')) ?></span></button>
  <a class="obt sortir" href="obrepart.php"><?= icona_f('sortir', 48) ?><span><?= h(t('Sortir')) ?></span></a>
</div>
</form>
<script>
(function () {
  var dies = <?= json_encode(array_map('t', ['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'])) ?>;
  var des = document.getElementById('pdes'), fin = document.getElementById('pfin'), txt = document.getElementById('pdtxt');
  var d0 = function (s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); };
  var ymd = function (d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); };
  var posa = function (d) { des.value = fin.value = ymd(d); txt.textContent = dies[d.getDay()] + ' ' + ('0' + d.getDate()).slice(-2) + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + '/' + d.getFullYear(); };
  posa(d0(des.value));
  document.querySelectorAll('[data-dies]').forEach(function (b) { b.addEventListener('click', function () { var d = d0(des.value); d.setDate(d.getDate() + +b.dataset.dies); posa(d); }); });
  document.querySelectorAll('[data-dia]').forEach(function (b) { b.addEventListener('click', function () { var d = new Date(); d.setDate(d.getDate() + +b.dataset.dia); posa(d); }); });
  // Viatge: «Tots» = cap marcat
  var tots = document.getElementById('pviaTots'), vies = document.querySelectorAll('#pvia input');
  var mira = function () { tots.classList.toggle('on', !Array.prototype.some.call(vies, function (i) { return i.checked; })); };
  tots.addEventListener('click', function () { vies.forEach(function (i) { i.checked = false; }); mira(); });
  vies.forEach(function (i) { i.addEventListener('change', mira); });
})();
</script>
<?php foot();
