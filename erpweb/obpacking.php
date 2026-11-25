<?php
// 2.91 (25/11/2026, l'usuari): Obrador › Repartiment › Packing = la RUTA DEL DIA (inc/rutadia.php).
// Pantalla tàctil (com el Picking): dia → ruta → clients en ordre de repartiment (▲▼ per canviar-lo; tocar = va / no va; afegir-ne un d'una altra ruta)
// → furgoneta, repartidor i viatge → «Generar càrrega»: es grava als albarans del dia i surten el full de ruta i la càrrega de la furgoneta.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/rutadia.php';
require_login();
rutadia_taules();
$fec = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d'] ?? '')) ? $_GET['d'] : date('Y-m-d', strtotime('+1 day'));
$rut = (int)($_GET['r'] ?? 0);
$rutes = f_opciones('gruta');
$vehicles = []; try { foreach (q('SELECT g_mat, g_des FROM vehiculo WHERE COALESCE(g_mat, \'\') <> \'\' ORDER BY g_mat') as $r) $vehicles[(string)$r['g_mat']] = (string)$r['g_des']; } catch (Throwable $e) {}
$reparts = []; try { foreach (q('SELECT g_cod, g_des FROM reparte WHERE g_cod IS NOT NULL ORDER BY g_des') as $r) $reparts[(int)$r['g_cod']] = (string)$r['g_des']; } catch (Throwable $e) {}
$err = ''; $msg = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $rut) {
    csrf_check();
    try {
        $veh = (string)($_POST['veh'] ?? ''); $repr = (int)($_POST['repr'] ?? 0); $via = preg_replace('/[^1-9]/', '', (string)($_POST['via'] ?? '1')) ?: '1';
        if ($veh === '' || !isset($vehicles[$veh])) throw new RuntimeException('Tria la furgoneta.');
        if (!$repr || !isset($reparts[$repr])) throw new RuntimeException('Tria el repartidor.');
        $cl = []; $vist = [];
        foreach ((array)($_POST['c'] ?? []) as $c) { $c = (int)$c; if ($c <= 0 || isset($vist[$c])) continue; $vist[$c] = 1; $cl[] = [$c, !empty($_POST['va'][$c])]; }
        if (!$cl) throw new RuntimeException('La ruta no té cap client.');
        db()->beginTransaction();
        $r = rutadia_generar($fec, $rut, $veh, $repr, $via, $cl);
        db()->commit();
        registre('ruta_dia', "$fec ruta $rut: {$r['clients']} clients, {$r['albarans']} albarans, furgoneta $veh, repartidor $repr");
        header('Location: obpacking.php?d=' . $fec . '&r=' . $rut . '&fet=' . $r['clients'] . '-' . $r['albarans']); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb obpacking: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (preg_match('/^(\d+)-(\d+)$/', (string)($_GET['fet'] ?? ''), $mm)) $msg = sprintf(t('Càrrega generada: %d clients, %d albarans.'), (int)$mm[1], (int)$mm[2]);
$dies = ['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'];
$dtxt = t($dies[(int)date('w', strtotime($fec))]) . ' ' . date('d/m/Y', strtotime($fec));
$cls = $rut ? rutadia_clients($fec, $rut) : [];
$rd = $rut ? q1('SELECT * FROM ruta_dia WHERE fec = ? AND rut = ?', [$fec, $rut]) : null;
// furgoneta i repartidor: els d'aquell dia si ja s'ha generat; si no, els dels clients de la ruta (fitxa del client)
$vehDef = (string)($rd['veh'] ?? ''); $repDef = (int)($rd['repr'] ?? 0); $viaDef = (string)($rd['via'] ?? '1');
if (!$rd && $cls) { foreach ($cls as $c) { $f = q1('SELECT cli_veh, cli_repr FROM clients WHERE cli_cod = ?', [$c['cli']]); if (!$vehDef && !empty($f['cli_veh'])) $vehDef = (string)$f['cli_veh']; if (!$repDef && !empty($f['cli_repr'])) $repDef = (int)$f['cli_repr']; } }
$tb = fn(string $tipus, string $nom, string $val, string $txt, bool $on = false, string $cls = '') => '<label class="tb' . ($cls ? ' ' . $cls : '') . '"><input type="' . $tipus . '" name="' . h($nom) . '" value="' . h($val) . '"' . ($on ? ' checked' : '') . '><span>' . h($txt) . '</span></label>';
$m2 = fn($v) => number_format((float)$v, 2, ',', '.');

// ---- Full de ruta (imprimir) ----
if (isset($_GET['full']) && $rut) {
    head(t('Full de ruta'));
    echo '<div class="fullruta"><p class="noimp"><button type="button" class="obt" onclick="print()">' . icona_f('imprimir', 32) . ' ' . h(t('Imprimir')) . '</button> <a class="obt" href="obpacking.php?d=' . h($fec) . '&amp;r=' . $rut . '">' . icona_f('sortir', 32) . ' ' . h(t('Tornar')) . '</a></p>'
       . '<h2>' . h(t('Full de ruta')) . ' · ' . h($rut . ' ' . ($rutes[$rut] ?? '')) . ' · ' . h($dtxt) . '</h2>'
       . '<p>' . h(t('Furgoneta')) . ': <b>' . h($vehDef . ' ' . ($vehicles[$vehDef] ?? '')) . '</b> · ' . h(t('Repartidor')) . ': <b>' . h($reparts[$repDef] ?? '') . '</b> · ' . h(t('Viatge')) . ' ' . h($viaDef) . '</p>'
       . '<table class="llista"><thead><tr><th>#</th><th>' . h(t('Client')) . '</th><th>' . h(t('Adreça')) . '</th><th>' . h(t('Telèfon')) . '</th><th>' . h(t('Albarans')) . '</th><th class="n">' . h(t('Import')) . '</th><th>' . h(t('Signatura')) . '</th></tr></thead><tbody>';
    $i = 0; foreach ($cls as $c) { if (!$c['va']) continue;
        echo '<tr><td>' . ++$i . '</td><td><b>' . h($c['cli'] . ' ' . $c['cli_raz']) . '</b></td><td>' . h(trim($c['cli_dom'] . ' ' . $c['cli_pob'])) . '</td><td>' . h((string)$c['cli_te1']) . '</td><td>' . h($c['docs']) . '</td><td class="n">' . ($c['nalb'] ? h($m2($c['timp'])) : '') . '</td><td class="sig"></td></tr>'; }
    echo '</tbody></table></div>';
    foot(); exit;
}

head(t('Packing'));
?>
<form method="post" id="fitxa" class="obpick obpack" action="obpacking.php?d=<?= h($fec) ?>&amp;r=<?= $rut ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<h2 class="obnom"><?= h(t('Ruta del dia')) ?></h2>
<?= $msg ? '<p class="okmsg">' . h($msg) . '</p>' : '' ?><?= $err ? '<p class="err">' . h(t($err)) . '</p>' : '' ?>

<div class="pfila"><b><?= h(t('Data')) ?></b><div class="pbots">
  <a class="tb fl" href="obpacking.php?d=<?= date('Y-m-d', strtotime($fec . ' -1 day')) ?>&amp;r=<?= $rut ?>">◀</a>
  <span class="pdata"><?= h($dtxt) ?></span>
  <a class="tb fl" href="obpacking.php?d=<?= date('Y-m-d', strtotime($fec . ' +1 day')) ?>&amp;r=<?= $rut ?>">▶</a>
  <a class="tb" href="obpacking.php?d=<?= date('Y-m-d') ?>&amp;r=<?= $rut ?>"><?= h(t('Avui')) ?></a>
  <a class="tb" href="obpacking.php?d=<?= date('Y-m-d', strtotime('+1 day')) ?>&amp;r=<?= $rut ?>"><?= h(t('Demà')) ?></a>
</div></div>

<div class="pfila"><b><?= h(t('Ruta')) ?></b><div class="pbots">
  <?php foreach ($rutes as $k => $v) echo '<a class="tb' . ((int)$k === $rut ? ' on' : '') . '" href="obpacking.php?d=' . h($fec) . '&amp;r=' . (int)$k . '">' . h(trim($k . ' ' . $v)) . '</a>'; ?>
</div></div>

<?php if ($rut): ?>
<div class="pfila"><b><?= h(t('Clients')) ?><?= $rd ? '<small class="generada">' . h(t('Generada')) . ' ' . h(date('d/m H:i', strtotime((string)$rd['generat']))) . '</small>' : '' ?></b>
<div class="rdclients" id="rdclients">
<?php foreach ($cls as $c): ?>
  <div class="rdcli<?= $c['va'] ? '' : ' nova' ?><?= $c['nalb'] ? '' : ' sense' ?>" data-cli="<?= (int)$c['cli'] ?>">
    <input type="hidden" name="c[]" value="<?= (int)$c['cli'] ?>"><input type="hidden" name="va[<?= (int)$c['cli'] ?>]" value="<?= $c['va'] ? 1 : 0 ?>" class="va">
    <span class="ord"></span>
    <button type="button" class="tb fl amunt" aria-label="<?= h(t('Amunt')) ?>">▲</button><button type="button" class="tb fl avall" aria-label="<?= h(t('Avall')) ?>">▼</button>
    <button type="button" class="rdnom"><b><?= h($c['cli'] . ' ' . $c['cli_raz']) ?></b><small><?= h(trim($c['cli_pob'] . ($c['altra'] ? ' · ' . t('altra ruta') : ''))) ?></small>
      <small class="alb"><?= $c['nalb'] ? h($c['nalb'] . ' ' . t($c['nalb'] > 1 ? 'albarans' : 'albarà') . ' · ' . $m2($c['timp']) . ' €') : h(t('sense albarà')) ?></small>
      <span class="estat"><?= h(t($c['va'] ? 'Va' : 'No va')) ?></span></button>
  </div>
<?php endforeach; ?>
</div>
<div class="pbots"><label class="rdafeg"><span><?= h(t('Afegir client')) ?></span><input id="rdafegir" class="n" style="width:9ch" data-cerca="clients" data-cerca-titol="<?= h(t('Cercar client')) ?>" placeholder="<?= h(t('codi')) ?>"></label></div>
</div>

<div class="pfila"><b><?= h(t('Furgoneta')) ?></b><div class="pbots">
  <?php foreach ($vehicles as $k => $v) echo $tb('radio', 'veh', (string)$k, trim($k . ' ' . $v), (string)$k === $vehDef); ?>
</div></div>
<div class="pfila"><b><?= h(t('Repartidor')) ?></b><div class="pbots">
  <?php foreach ($reparts as $k => $v) echo $tb('radio', 'repr', (string)$k, $v, $k === $repDef); ?>
</div></div>
<div class="pfila"><b><?= h(t('Viatge')) ?></b><div class="pbots">
  <?php for ($i = 1; $i <= 3; $i++) echo $tb('radio', 'via', (string)$i, (string)$i, (string)$i === $viaDef, 'num'); ?>
</div></div>

<div class="pfila paccions">
  <button class="obt" id="bgenerar"><?= icona_f('ok', 48) ?><span><?= h(t('Generar càrrega')) ?></span></button>
  <?php if ($rd): ?>
  <a class="obt" href="obpacking.php?d=<?= h($fec) ?>&amp;r=<?= $rut ?>&amp;full=1"><?= icona_f('llistat', 48) ?><span><?= h(t('Full de ruta')) ?></span></a>
  <a class="obt" target="_blank" href="fabricacio_imp.php?m=car&amp;des=<?= h($fec) ?>&amp;fin=<?= h($fec) ?>&amp;veh=<?= h(rawurlencode((string)$rd['veh'])) ?>&amp;ruta=<?= $rut ?>"><?= icona_f('compra', 48) ?><span><?= h(t('Càrrega furgoneta')) ?></span></a>
  <?php endif; ?>
  <a class="obt sortir" href="obrepart.php"><?= icona_f('sortir', 48) ?><span><?= h(t('Sortir')) ?></span></a>
</div>
<?php else: ?>
<p class="mut"><?= h(t('Tria la ruta.')) ?></p>
<div class="pfila paccions"><a class="obt sortir" href="obrepart.php"><?= icona_f('sortir', 48) ?><span><?= h(t('Sortir')) ?></span></a></div>
<?php endif; ?>
</form>
<script>
(function () {
  var box = document.getElementById('rdclients'); if (!box) return;
  var T = <?= json_encode(['va' => t('Va'), 'no' => t('No va'), 'nou' => t('afegit'), 'ja' => t('Aquest client ja és a la ruta.')], JSON_UNESCAPED_UNICODE) ?>;
  function numera() { var n = 0; box.querySelectorAll('.rdcli').forEach(function (d) { d.querySelector('.ord').textContent = d.classList.contains('nova') ? '–' : ++n; }); }
  box.addEventListener('click', function (ev) {
    var d = ev.target.closest('.rdcli'); if (!d) return;
    if (ev.target.closest('.amunt')) { if (d.previousElementSibling) box.insertBefore(d, d.previousElementSibling); }
    else if (ev.target.closest('.avall')) { if (d.nextElementSibling) box.insertBefore(d.nextElementSibling, d); }
    else if (ev.target.closest('.rdnom')) { var no = !d.classList.contains('nova'); d.classList.toggle('nova', no); d.querySelector('.va').value = no ? 0 : 1; d.querySelector('.estat').textContent = no ? T.no : T.va; }
    numera();
  });
  // afegir un client d'una altra ruta (per aquell dia)
  var af = document.getElementById('rdafegir');
  af.addEventListener('change', function () {
    var c = parseInt(af.value, 10); if (!c) return;
    if (box.querySelector('.rdcli[data-cli="' + c + '"]')) { if (window.erpPregunta) erpPregunta(T.ja, true); af.value = ''; return; }
    fetch('api.php?f=clients&q=' + c, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (x) {
      var f = (x.files || []).filter(function (r) { return +r.c === c; })[0]; if (!f) return;
      var d = document.createElement('div'); d.className = 'rdcli'; d.dataset.cli = c;
      d.innerHTML = '<input type="hidden" name="c[]"><input type="hidden" class="va" value="1"><span class="ord"></span><button type="button" class="tb fl amunt">▲</button><button type="button" class="tb fl avall">▼</button>'
        + '<button type="button" class="rdnom"><b></b><small></small><small class="alb"></small><span class="estat"></span></button>';
      d.querySelector('input[name="c[]"]').value = c; d.querySelector('.va').name = 'va[' + c + ']';
      d.querySelector('b').textContent = c + ' ' + (f.r || ''); d.querySelector('small').textContent = (f.p || '') + ' · ' + T.nou; d.querySelector('.estat').textContent = T.va;
      box.appendChild(d); af.value = ''; numera();
    });
  });
  numera();
})();
</script>
<?php foot();
