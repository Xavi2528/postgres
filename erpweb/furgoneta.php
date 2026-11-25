<?php
// 2.92 (25/11/2026, l'usuari): una FURGONETA (?m=matrícula) — «els km i les càrregues de gasoil, els tiquets o factures» i
// «controlar les factures de manteniment». Càrregues de gasoil (furgo_gasoil): data, km, litres, import, tiquet/factura, proveïdor;
// en calcula el consum (l/100 km) i el cost per km; els km de la furgoneta queden els de la darrera càrrega.
// Manteniment: les factures rebudes marcades amb aquesta furgoneta (Factures Rebudes › casella Furgoneta), amb el total de cada any.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/compres.php';
require_login();
furgo_columnes();
$mat = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string)($_GET['m'] ?? '')));
$v = $mat !== '' ? q1('SELECT * FROM vehiculo WHERE g_mat = ?', [$mat]) : null;
if (!$v) { header('Location: vehicles.php?t=veh'); exit; }
$url = 'furgoneta.php?m=' . rawurlencode($mat); $msg = ''; $err = '';
// 2.93: la foto del tiquet feta des del mòbil del xòfer (carpeta privada)
if (isset($_GET['foto'])) {
    $col = ['km' => 'foto_km', 'sur' => 'foto_sur'][$_GET['q'] ?? ''] ?? 'foto';   // 2.101: comptaquilòmetres, sortidor o tiquet
    $g = q1("SELECT `$col` f FROM furgo_gasoil WHERE id = ? AND mat = ?", [(int)$_GET['foto'], $mat]);
    $fit = $g && $g['f'] && !str_contains((string)$g['f'], '..') ? furgo_dir_fotos() . '/' . $g['f'] : '';
    if ($fit === '' || !is_file($fit)) { http_response_code(404); exit(t('No hi ha la foto.')); }
    header('Content-Type: ' . (['png' => 'image/png', 'webp' => 'image/webp'][strtolower(pathinfo($fit, PATHINFO_EXTENSION))] ?? 'image/jpeg'));
    header('Content-Length: ' . filesize($fit)); readfile($fit); exit;
}
$N = fn($x) => ($x = str_replace(',', '.', trim((string)$x))) === '' ? null : (float)$x;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $acc = (string)($_POST['acc'] ?? '');
        if ($acc === 'treure' || $acc === 'modificar') {
            // 2.103 (l'usuari): una lectura es pot esborrar o modificar (per errors), SEMPRE confirmant amb la contrasenya
            // (la Clau del treballador que ha entrat, o la llave maestra), com els documents d'un altre any
            $cl = trim((string)($_POST['clau'] ?? ''));
            if (freno_bloqueado('gasoil') && !es_maestra($cl)) throw new RuntimeException('Massa intents. Espera 15 minuts.');
            if ($cl === '' || !(es_maestra($cl) || (!empty($_SESSION['treb']) && treballador_ok((string)$_SESSION['treb'], $cl)))) { freno_fallo('gasoil'); usleep(600000); throw new RuntimeException('Contrasenya incorrecta: no s\'ha fet cap canvi.'); }
            freno_ok('gasoil');
            $id = (int)($_POST['id'] ?? 0); $vell = q1('SELECT * FROM furgo_gasoil WHERE id = ? AND mat = ?', [$id, $mat]);
            if (!$vell) throw new RuntimeException('Aquesta lectura ja no hi és.');
            $desc = fn($g) => $g['fec'] . ' km ' . $g['km'] . ', ' . $g['litres'] . ' l, ' . $g['import'] . ' €';
            if ($acc === 'treure') {
                ex('DELETE FROM furgo_gasoil WHERE id = ?', [$id]);
                foreach (['foto', 'foto_km', 'foto_sur'] as $c) if (!empty($vell[$c]) && !str_contains((string)$vell[$c], '..')) @unlink(furgo_dir_fotos() . '/' . $vell[$c]);
                registre('gasoil_esborrat', "$mat: " . $desc($vell)); $msg = t('Càrrega treta.');
            } else {
                $fec = (string)($_POST['fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data.');
                $km = (int)($_POST['km'] ?? 0) ?: null; $l = $N($_POST['litres'] ?? ''); $imp = $N($_POST['import'] ?? ''); $preu = $N($_POST['preu'] ?? '');
                if (!$l && !$imp) throw new RuntimeException('Posa els litres o l\'import.');
                ex('UPDATE furgo_gasoil SET fec = ?, km = ?, litres = ?, preu = ?, import = ?, doc = ? WHERE id = ?',
                   [$fec, $km, $l, $preu ?: ($l && $imp ? round($imp / $l, 3) : null), $imp, mb_substr(trim((string)($_POST['doc'] ?? '')), 0, 30) ?: null, $id]);
                $nou = q1('SELECT * FROM furgo_gasoil WHERE id = ?', [$id]);
                registre('gasoil_modificat', "$mat: " . $desc($vell) . ' → ' . $desc($nou)); $msg = t('Càrrega modificada.');
            }
            // els km de la furgoneta: els de la darrera lectura que quedi
            ex('UPDATE vehiculo SET g_km = (SELECT MAX(km) FROM furgo_gasoil WHERE mat = ?) WHERE g_mat = ?', [$mat, $mat]);
        }
        else {
            $fec = (string)($_POST['fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data.');
            $km = (int)($_POST['km'] ?? 0) ?: null; $l = $N($_POST['litres'] ?? ''); $imp = $N($_POST['import'] ?? '');
            if (!$l && !$imp) throw new RuntimeException('Posa els litres o l\'import.');
            $prov = (int)($_POST['prov'] ?? 0) ?: null; if ($prov && !q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$prov])) throw new RuntimeException('Aquest proveïdor no existeix.');
            ex('INSERT INTO furgo_gasoil (mat, fec, km, litres, import, doc, prov) VALUES (?,?,?,?,?,?,?)', [$mat, $fec, $km, $l, $imp, mb_substr(trim((string)($_POST['doc'] ?? '')), 0, 30) ?: null, $prov]);
            if ($km && $km > (int)($v['g_km'] ?? 0)) ex('UPDATE vehiculo SET g_km = ? WHERE id = ?', [$km, (int)$v['id']]);   // els km de la furgoneta
            header("Location: $url&desat=1"); exit;
        }
    } catch (Throwable $e) { error_log('erpweb furgoneta: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['desat'])) $msg = t('Càrrega desada.');
$v = q1('SELECT * FROM vehiculo WHERE g_mat = ?', [$mat]);
$gs = q('SELECT g.*, p.g_des prov_nom, tr.g_des treb_nom FROM furgo_gasoil g LEFT JOIN proveed p ON p.g_cod = g.prov LEFT JOIN trabajo tr ON tr.g_cod = g.treb WHERE g.mat = ? ORDER BY g.fec DESC, g.id DESC LIMIT 200', [$mat]);
// consum: entre la primera i la darrera càrrega amb km, els litres de totes menys la primera (el dipòsit s'omple cada vegada)
$ambKm = array_values(array_filter(array_reverse($gs), fn($g) => (int)$g['km'] > 0));
$cons = null; $costKm = null;
if (count($ambKm) >= 2) {
    $km = (int)end($ambKm)['km'] - (int)$ambKm[0]['km']; $lt = 0.0; $eu = 0.0;
    foreach (array_slice($ambKm, 1) as $g) { $lt += (float)$g['litres']; $eu += (float)$g['import']; }
    if ($km > 0) { $cons = $lt / $km * 100; $costKm = $eu / $km; }
}
$fs = q("SELECT f.`any`, f.alb_clave, f.alb_serie, f.alb_num, f.alb_fec, f.alb_veh, f.alb_pts, f.alb_ref, p.g_des FROM facmc f LEFT JOIN proveed p ON p.g_cod = f.alb_cli WHERE f.alb_fur = ? ORDER BY f.alb_fec DESC LIMIT 200", [$mat]);
$perAny = []; foreach ($fs as $f) $perAny[(int)$f['any']] = ($perAny[(int)$f['any']] ?? 0) + (float)$f['alb_pts'];
$m2 = fn($x, $d = 2) => $x === null || $x === '' ? '' : number_format((float)$x, $d, ',', '.');
$dt = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
$tit = t('Furgoneta') . ' ' . $mat . ' · ' . (string)$v['g_des'];
head($tit);
finestra($tit, 'viatge', [['sortir', 'Sortir', 'href:vehicles.php?t=veh']], ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : ''));
$seg = (string)($v['g_seg'] ?? '');
?>
<div class="furgo">
<p class="fcap"><b><?= h((string)$v['g_des']) ?></b> · <?= h($mat) ?> · <?= h((string)($v['g_mar'] ?? '')) ?> · <?= h(t('Km')) ?> <b><?= h($m2($v['g_km'] ?? null, 0)) ?></b>
  · <?= h(t('Assegurança')) ?>: <?= $seg ? '<b class="' . ($seg <= date('Y-m-d') ? 'segavis' : '') . '">' . h($dt($seg)) . '</b>' : h(t('sense data')) ?></p>

<h3><?= h(t('Càrregues de gasoil')) ?></h3>
<p class="fres"><?= h(t('Consum')) ?>: <b><?= $cons !== null ? h($m2($cons) . ' l/100 km') : '—' ?></b> · <?= h(t('Cost per km')) ?>: <b><?= $costKm !== null ? h($m2($costKm, 3) . ' €') : '—' ?></b>
  <small class="mut"><?= h(t('(entre la primera i la darrera càrrega amb km; cal omplir el dipòsit cada vegada)')) ?></small></p>
<form method="post" class="fila gasnou" action="<?= h($url) ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <label class="c"><span><?= h(t('Data')) ?></span><input type="date" name="fec" value="<?= date('Y-m-d') ?>" required></label>
  <label class="c"><span><?= h(t('Km')) ?></span><input name="km" class="n" style="width:9ch"></label>
  <label class="c"><span><?= h(t('Litres')) ?></span><input name="litres" class="n" style="width:8ch"></label>
  <label class="c"><span><?= h(t('Import')) ?> €</span><input name="import" class="n" style="width:9ch"></label>
  <label class="c"><span><?= h(t('Tiquet / factura')) ?></span><input name="doc" style="width:14ch" maxlength="30"></label>
  <label class="c"><span><?= h(t('Proveïdor')) ?></span><input name="prov" class="n" style="width:8ch" data-cerca="proveidors" data-cerca-titol="<?= h(t('Cercar proveïdor')) ?> (F2)"></label>
  <button class="bcopia"><?= icona_f('ok', 16) ?> <?= h(t('Afegir càrrega')) ?></button>
</form>
<table class="llista"><thead><tr><th><?= h(t('Data')) ?></th><th class="n"><?= h(t('Km')) ?></th><th class="n"><?= h(t('Litres')) ?></th><th class="n"><?= h(t('Import')) ?></th><th class="n">€/l</th><th><?= h(t('Tiquet / factura')) ?></th><th><?= h(t('Proveïdor')) ?></th><th><?= h(t('Xòfer')) ?></th><th><?= h(t('Foto')) ?></th><th><?= h(t('Lloc')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($gs as $g): ?>
  <tr><td><?= h($dt($g['fec'])) ?></td><td class="n"><?= h($m2($g['km'], 0)) ?></td><td class="n"><?= h($m2($g['litres'])) ?></td><td class="n"><?= h($m2($g['import'])) ?></td>
    <td class="n"><?= (float)$g['litres'] > 0 && (float)$g['import'] > 0 ? h($m2((float)$g['import'] / (float)$g['litres'], 3)) : '' ?></td><td><?= h((string)$g['doc']) ?></td><td><?= h((string)($g['prov_nom'] ?? '')) ?></td>
    <td><?= h((string)($g['treb_nom'] ?? '')) ?><?= !empty($g['hora']) ? ' <small class="mut">' . h(date('H:i', strtotime((string)$g['hora']))) . '</small>' : '' ?></td>
    <td class="fotos"><?php $fl = ''; foreach (['km' => ['foto_km', '🔢', 'Comptaquilòmetres'], 'sur' => ['foto_sur', '⛽', 'Sortidor'], 'tiq' => ['foto', '🧾', 'Tiquet']] as $q => [$col, $ic, $tt])
          if (!empty($g[$col])) $fl .= '<a href="' . h($url) . '&amp;foto=' . (int)$g['id'] . '&amp;q=' . $q . '" target="_blank" title="' . h(t($tt)) . '">' . $ic . '</a> ';
        echo $fl . (!empty($g['foto_hora']) && $fl !== '' ? '<small>' . h(date('d/m H:i', strtotime((string)$g['foto_hora']))) . '</small>' : '') . (!empty($g['llegit_ia']) ? ' <small title="' . h(t('Dades llegides per la IA')) . '">IA</small>' : ''); ?></td>
    <td><?= $g['lat'] !== null && $g['lon'] !== null ? '<a href="https://www.google.com/maps?q=' . h((string)(float)$g['lat']) . ',' . h((string)(float)$g['lon']) . '" target="_blank" rel="noopener" title="' . h(t('On s\'ha fet la foto')) . ($g['prec'] ? ' (± ' . (int)$g['prec'] . ' m)' : '') . '">📍</a>' : '' ?></td>
    <td class="gacc"><button type="button" class="bcopia" data-obre="ed<?= (int)$g['id'] ?>" title="<?= h(t('Modificar')) ?>">✏️</button><button type="button" class="bcopia" data-obre="es<?= (int)$g['id'] ?>" title="<?= h(t('Treure')) ?>"><?= icona_f('esborrar', 14) ?></button></td></tr>
  <?php // 2.103 (l'usuari): modificar o esborrar una lectura, sempre amb la contrasenya ?>
  <tr class="gedita" id="ed<?= (int)$g['id'] ?>" hidden><td colspan="11"><form method="post" action="<?= h($url) ?>" class="fila gasnou"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="modificar"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
    <label class="c"><span><?= h(t('Data')) ?></span><input type="date" name="fec" value="<?= h((string)$g['fec']) ?>" required></label>
    <label class="c"><span><?= h(t('Km')) ?></span><input name="km" class="n" style="width:9ch" value="<?= h((string)$g['km']) ?>"></label>
    <label class="c"><span><?= h(t('Litres')) ?></span><input name="litres" class="n" style="width:8ch" value="<?= h((string)(float)$g['litres']) ?>"></label>
    <label class="c"><span><?= h(t('Preu per litre')) ?></span><input name="preu" class="n" style="width:8ch" value="<?= $g['preu'] !== null ? h((string)(float)$g['preu']) : '' ?>"></label>
    <label class="c"><span><?= h(t('Import')) ?> €</span><input name="import" class="n" style="width:9ch" value="<?= h((string)(float)$g['import']) ?>"></label>
    <label class="c"><span><?= h(t('Tiquet / factura')) ?></span><input name="doc" style="width:14ch" maxlength="30" value="<?= h((string)$g['doc']) ?>"></label>
    <label class="c"><span><?= h(t('Contrasenya')) ?></span><input name="clau" class="pwd" style="width:10ch" required autocomplete="off"></label>
    <button class="bcopia"><?= icona_f('ok', 16) ?> <?= h(t('Desar el canvi')) ?></button></form></td></tr>
  <tr class="gedita" id="es<?= (int)$g['id'] ?>" hidden><td colspan="11"><form method="post" action="<?= h($url) ?>" class="fila gasnou"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="treure"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
    <span class="err"><?= h(t('Esborrar aquesta lectura (i les seves fotos)?')) ?></span>
    <label class="c"><span><?= h(t('Contrasenya')) ?></span><input name="clau" class="pwd" style="width:10ch" required autocomplete="off"></label>
    <button class="bcopia"><?= icona_f('esborrar', 16) ?> <?= h(t('Sí, esborrar')) ?></button></form></td></tr>
<?php endforeach; if (!$gs): ?><tr><td colspan="11" class="mut"><?= h(t('Cap càrrega.')) ?></td></tr><?php endif; ?>
</tbody></table>

<h3><?= h(t('Factures de manteniment')) ?></h3>
<p class="fres"><?php foreach ($perAny as $a => $tt) echo h((string)$a) . ': <b>' . h($m2($tt)) . ' €</b> &nbsp; '; if (!$perAny) echo h(t('Cap factura. A Factures Rebudes, tria la furgoneta a la casella «Furgoneta».')); ?></p>
<?php if ($fs): ?><table class="llista"><thead><tr><th><?= h(t('Data')) ?></th><th><?= h(t('Document')) ?></th><th><?= h(t('Proveïdor')) ?></th><th><?= h(t('Factura')) ?></th><th><?= h(t('Referència')) ?></th><th class="n"><?= h(t('Total')) ?></th></tr></thead><tbody>
<?php foreach ($fs as $f): ?>
  <tr><td><?= h($dt($f['alb_fec'])) ?></td><td><?= (int)$f['any'] === any_actual() ? '<a href="compra.php?t=fac&amp;k=' . h(rawurlencode((string)$f['alb_clave'])) . '">' . h($f['alb_serie'] . '-' . $f['alb_num']) . '</a>' : h($f['any'] . ' ' . $f['alb_serie'] . '-' . $f['alb_num']) ?></td>
    <td><?= h((string)$f['g_des']) ?></td><td><?= h((string)$f['alb_veh']) ?></td><td><?= h((string)$f['alb_ref']) ?></td><td class="n"><?= h($m2($f['alb_pts'])) ?></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?>
</div>
<script>
// 2.103: obrir la fila de modificar / esborrar una lectura (una sola oberta)
document.addEventListener('click', function (ev) {
  var b = ev.target.closest('[data-obre]'); if (!b) return;
  var tr = document.getElementById(b.dataset.obre), obert = tr && !tr.hidden;
  document.querySelectorAll('tr.gedita').forEach(function (x) { x.hidden = true; });
  if (tr && !obert) { tr.hidden = false; var c = tr.querySelector('input[name=clau]'); var p = tr.querySelector('input:not([type=hidden])'); (p || c).focus(); }
});
</script>
<?php finestra_fi(); foot();
