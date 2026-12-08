<?php
// 2.93 (25/11/2026, l'usuari): pantalla de MÒBIL per als xòfers (entrada MÒBIL de la portada): càrregues de gasoil.
// Entra el xòfer amb el seu codi de treballador i la seva clau (la de la fitxa, la mateixa de la caixa); només els que són a
// General › Arxius Generals › Transports › Xòfers. La furgoneta: la de la seva ruta d'avui (Packing), si no la darrera que ha fet servir.
// 2.101 (l'usuari): «primer foto del comptaquilòmetres, després foto del sortidor quan hem omplert; si ho veu bé apunta km, preu litre
// i total; si li falta alguna dada demana que l'entri a mà, i surt». Les fotos les llegeix la IA (inc/ia.php). Foto del tiquet: només
// si la furgoneta la demana (Furgonetes › Foto tiquet; les que van amb targeta, no). Es guarden les 3 fotos, on i quan, i qui.
// Desa a furgo_gasoil (es veu a la fitxa de la furgoneta: furgoneta.php). No fa servir la sessió de l'Oficina.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/compres.php';
furgo_columnes();
$err = ''; $ok = '';
$xof = (int)($_SESSION['xofer'] ?? 0);
// 2.118 (l'usuari): «si el treballador deixa la pantalla 30 min inactiva, el treus de la sessió»
const XOF_INACTIU = 1800;
if ($xof && time() - (int)($_SESSION['xofer_ult'] ?? 0) > XOF_INACTIU) {
    registre('xofer_inactiu', (string)($_SESSION['xofer_nom'] ?? ''));
    unset($_SESSION['xofer'], $_SESSION['xofer_nom'], $_SESSION['xofer_mat'], $_SESSION['xofer_ult']);
    header('Location: xofer.php?inactiu=1'); exit;
}
if ($xof) $_SESSION['xofer_ult'] = time();
if (isset($_GET['sortir'])) { unset($_SESSION['xofer'], $_SESSION['xofer_nom'], $_SESSION['xofer_ult']); header('Location: xofer.php' . (isset($_GET['inactiu']) ? '?inactiu=1' : '')); exit; }
if (isset($_GET['inactiu'])) $err = 'Sessió tancada: 30 minuts sense fer res. Torna a entrar.';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['acc'] ?? '') === 'entrar') {
    csrf_check();
    $u = trim((string)($_POST['usuari'] ?? '')); $c = trim((string)($_POST['clau'] ?? ''));
    if (freno_bloqueado('xofer')) $err = 'Massa intents. Espera 15 minuts.';
    else {
        $t = ctype_digit($u) ? q1('SELECT g_cod, g_des, g_cla, g_baja FROM trabajo WHERE g_cod = ?', [(int)$u]) : null;
        $okC = $t && seg_clau_treb((int)$t['g_cod'], (string)$t['g_cla'], $c) && treb_actiu($t);
        $esX = $okC && q1('SELECT 1 x FROM reparte WHERE g_cod = ?', [(int)$t['g_cod']]);
        if ($esX) { freno_ok('xofer'); session_regenerate_id(true); $_SESSION['xofer'] = (int)$t['g_cod']; $_SESSION['xofer_nom'] = (string)$t['g_des']; $_SESSION['xofer_ult'] = time(); registre('xofer_entrar', (string)$t['g_des']); header('Location: xofer.php'); exit; }
        freno_fallo('xofer'); usleep(600000);
        $err = 'Codi o clau incorrectes, o aquest treballador no és xòfer (Arxius Generals › Xòfers).';   // 2.548: el mateix text sempre (abans deia si la clau era bona)
    }
}
/** Imatge pujada vàlida (JPEG/PNG/WEBP, fins a 8 MB): [tmp, ext] o null. */
function xof_imatge(string $camp): ?array {
    $f = $_FILES[$camp] ?? null; if (!$f || ($f['error'] ?? 4) !== UPLOAD_ERR_OK) return null;
    if ($f['size'] > 8 * 1024 * 1024) throw new RuntimeException('La foto és massa gran.');
    $info = @getimagesize($f['tmp_name']); $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if (!$ext) throw new RuntimeException('La foto no és una imatge.');
    return [$f['tmp_name'], $ext];
}
// 2.101: la IA llegeix el comptaquilòmetres i el sortidor (no es desa res; el mòbil omple les caselles)
if ($xof && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['acc'] ?? '') === 'llegir') {
    csrf_check(); session_write_close();
    try {
        require_once __DIR__ . '/inc/ia.php';
        if (!ia_disponible()) json_out(['ok' => 0, 'error' => t('Sense IA: escriu les dades a mà.')]);
        $fs = []; foreach (['km' => 'foto_km', 'sur' => 'foto_sur'] as $k => $c) if ($im = xof_imatge($c)) $fs[$k] = (string)file_get_contents($im[0]);
        json_out(['ok' => 1] + ia_llegir_carrega($fs));
    } catch (Throwable $e) { error_log('erpweb xofer llegir: ' . $e->getMessage()); json_out(['ok' => 0, 'error' => t($e instanceof RuntimeException ? $e->getMessage() : 'La IA no ha pogut llegir les fotos.')]); }
}
if ($xof && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['acc'] ?? '') === 'carrega') {
    csrf_check();
    try {
        $mat = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string)($_POST['mat'] ?? '')));
        $v = q1('SELECT id, g_km FROM vehiculo WHERE g_mat = ?', [$mat]); if (!$v) throw new RuntimeException('Tria la furgoneta.');
        $N = fn($x) => ($x = str_replace(',', '.', trim((string)$x))) === '' ? null : (float)$x;
        $km = (int)preg_replace('/\D/', '', (string)($_POST['km'] ?? '')) ?: null; $l = $N($_POST['litres'] ?? ''); $imp = $N($_POST['import'] ?? ''); $preu = $N($_POST['preu'] ?? '');
        if (!$km) throw new RuntimeException('Posa els km.');
        if (!$l) throw new RuntimeException('Posa els litres.');
        if (!$imp) throw new RuntimeException('Posa el total.');
        if ((int)($v['g_km'] ?? 0) > 0 && $km < (int)$v['g_km']) throw new RuntimeException(sprintf(t('Els km (%s) són menys que els de la darrera càrrega (%s). Revisa-ho.'), $km, (int)$v['g_km']));
        ex('INSERT INTO furgo_gasoil (mat, fec, km, litres, import, preu, doc, treb, hora, llegit_ia) VALUES (?, CURDATE(), ?, ?, ?, ?, ?, ?, NOW(), ?)',
           [$mat, $km, $l, $imp, $preu ?: ($l ? round($imp / $l, 3) : null), mb_substr(trim((string)($_POST['doc'] ?? '')), 0, 30) ?: null, $xof, !empty($_POST['llegit_ia']) ? 1 : 0]);
        $id = (int)db()->lastInsertId();
        ex('UPDATE vehiculo SET g_km = ? WHERE id = ? AND COALESCE(g_km, 0) < ?', [$km, (int)$v['id'], $km]);
        // les fotos (les redueix el mòbil abans d'enviar-les), a la carpeta privada: comptaquilòmetres, sortidor i tiquet
        $dir = furgo_dir_fotos() . '/' . date('Y'); if (!is_dir($dir)) @mkdir($dir, 0750, true);
        foreach (['foto_km' => ['foto_km', 'km'], 'foto_sur' => ['foto_sur', 'sortidor'], 'foto' => ['foto', 'tiquet']] as $camp => [$col, $suf]) {
            if (!($im = xof_imatge($camp))) continue;
            $nom = date('Y') . '/' . $mat . '_' . $id . '_' . $suf . '.' . $im[1];
            if (!move_uploaded_file($im[0], furgo_dir_fotos() . '/' . $nom)) throw new RuntimeException("No s'ha pogut desar la foto (la càrrega sí que està desada).");
            ex("UPDATE furgo_gasoil SET `$col` = ? WHERE id = ?", [$nom, $id]);
        }
        // 2.98: el moment de la primera foto (rellotge del mòbil; si no és creïble, l'hora d'arribada)
        $fh = (string)($_POST['foto_hora'] ?? ''); $ts = preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $fh) ? strtotime($fh) : false;
        ex('UPDATE furgo_gasoil SET foto_hora = ? WHERE id = ?', [$ts && abs($ts - time()) < 2 * 86400 ? $fh : date('Y-m-d H:i:s'), $id]);
        // 2.97: la ubicació (si el mòbil l'ha donada)
        $lat = $N($_POST['lat'] ?? ''); $lon = $N($_POST['lon'] ?? '');
        if ($lat !== null && $lon !== null && abs($lat) <= 90 && abs($lon) <= 180 && ($lat != 0.0 || $lon != 0.0))
            ex('UPDATE furgo_gasoil SET lat = ?, lon = ?, prec = ? WHERE id = ?', [round($lat, 6), round($lon, 6), (int)($_POST['prec'] ?? 0) ?: null, $id]);
        registre('xofer_gasoil', "$mat km $km, $l l, $imp €", (string)($_SESSION['xofer_nom'] ?? ''));
        // 2.100: desada la càrrega, el xòfer surt (la propera vegada torna a entrar)
        unset($_SESSION['xofer'], $_SESSION['xofer_nom'], $_SESSION['xofer_mat']);
        header('Location: xofer.php?fet=1'); exit;
    } catch (Throwable $e) { error_log('erpweb xofer: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['fet'])) $ok = 'Càrrega desada. Gràcies!';
// furgonetes (amb si demanen el tiquet i els km de la darrera càrrega); per defecte la de la ruta d'avui d'aquest xòfer o la darrera que ha fet servir
$furs = []; try { foreach (q("SELECT g_mat, g_des, g_km, g_tiq FROM vehiculo WHERE COALESCE(g_mat, '') <> '' ORDER BY g_des") as $r) $furs[(string)$r['g_mat']] = $r; } catch (Throwable $e) {}
$def = '';
if ($xof) {
    try { $def = (string)(q1('SELECT veh FROM ruta_dia WHERE fec = CURDATE() AND repr = ? ORDER BY generat DESC LIMIT 1', [$xof])['veh'] ?? ''); } catch (Throwable $e) {}
    if ($def === '') $def = (string)(q1('SELECT mat FROM furgo_gasoil WHERE treb = ? ORDER BY id DESC LIMIT 1', [$xof])['mat'] ?? '');
}
$J = fn($s) => json_encode(t($s), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h(t('Gasoil')) ?> · fleca360</title><link rel="icon" href="../tpvweb/assets/fleca360.ico?v=2">
<?php // 2.127: APP per al mòbil (Android), privada, sense Play Store: Chrome › «Instal·lar aplicació» (o el botó d'aquesta pantalla) ?>
<link rel="manifest" href="xofer.webmanifest"><meta name="theme-color" content="#8a5a1f"><meta name="mobile-web-app-capable" content="yes"><link rel="apple-touch-icon" href="../tpvweb/assets/apple-touch-icon.png?v=2">
<script>
if ('serviceWorker' in navigator) navigator.serviceWorker.register('xofer-sw.js', {scope: 'xofer.php'}).catch(function () {});
// botó «Instal·lar l'app» quan Chrome ho permet (no surt si ja està instal·lada i s'obre des de la icona)
window.addEventListener('beforeinstallprompt', function (e) {
  e.preventDefault(); var ev = e;
  var b = document.createElement('button'); b.type = 'button'; b.dataset.ins = '1'; b.textContent = '📲 ' + <?= $J('Instal·lar l\'app al mòbil') ?>;
  b.style.cssText = 'display:block;width:calc(100% - 28px);margin:10px 14px 0;font:700 18px system-ui;padding:12px;border:0;border-radius:8px;background:#2e7d32;color:#fff;cursor:pointer';
  b.onclick = function () { ev.prompt(); ev.userChoice.then(function () { b.remove(); }); };
  var ins = function () { var c = document.querySelector('.cap'); if (c && c.parentNode) c.parentNode.insertBefore(b, c.nextSibling); else document.body.prepend(b); };
  if (document.body) ins(); else document.addEventListener('DOMContentLoaded', ins);
});
window.addEventListener('appinstalled', function () { var b = document.querySelector('button[data-ins]'); if (b) b.remove(); });
</script>
<style>
body{margin:0;font:18px/1.35 system-ui,Arial;background:#f3efe8;color:#222}
.cap{background:#8a5a1f;color:#fff;padding:12px 16px;display:flex;justify-content:space-between;align-items:center}.cap a{color:#fff}
main{padding:14px;max-width:520px;margin:0 auto}
label{display:block;margin:12px 0 4px;font-weight:700}
input,select{width:100%;box-sizing:border-box;font-size:24px;padding:12px;border:2px solid #b9a58a;border-radius:10px;background:#fff}
input.falta{border-color:#c62828;background:#fff3f2}
button{width:100%;font-size:24px;font-weight:700;padding:16px;margin-top:18px;border:0;border-radius:12px;background:#2e7d32;color:#fff}
.pas{display:flex;align-items:center;gap:12px;padding:16px;border:2px dashed #8a5a1f;border-radius:12px;background:#fff;font-weight:700;cursor:pointer;margin-top:12px;font-size:20px}
.pas input{display:none}.pas.fet{border-style:solid;border-color:#2e7d32;background:#eef8ef}.pas.off{opacity:.45;pointer-events:none}
.pas img{width:64px;height:64px;object-fit:cover;border-radius:8px;margin-left:auto;display:none}.pas.fet img{display:block}
.fila{display:flex;gap:8px;align-items:stretch}.fila .pas{flex:1}
button.salta{width:64px;flex:0 0 64px;margin-top:12px;padding:0;font-size:30px;background:#fff;color:#c62828;border:2px solid #c62828}
.pas.off+.salta{opacity:.45;pointer-events:none}.pas.fet+.salta,.pas.salt+.salta{display:none}.pas.salt{border-style:solid;border-color:#999;background:#eee;opacity:.6;pointer-events:none}
.num{width:34px;height:34px;border-radius:50%;background:#8a5a1f;color:#fff;display:flex;align-items:center;justify-content:center;flex:0 0 34px}.pas.fet .num{background:#2e7d32}
#dades[hidden]{display:none}.info{margin:10px 0 0;color:#555;font-size:16px}
.err{background:#ffd9d6;color:#b71c1c;padding:10px;border-radius:8px;margin:10px 0}.ok{background:#d8f3dc;color:#1b5e20;padding:14px;border-radius:8px;margin:10px 0;font-size:22px;text-align:center}
</style></head><body>
<div class="cap"><b><?= h(t('Mòbil')) ?> · ⛽ <?= h(t('Gasoil')) ?></b><?= $xof ? '<span>' . h((string)($_SESSION['xofer_nom'] ?? '')) . ' · <a href="xofer.php?sortir=1">🚪 ' . h(t('Sortir')) . '</a></span>' : '<a href="../adeu.php">🚪 ' . h(t('Sortir')) . '</a>' ?></div>
<main>
<?= $err ? '<div class="err">' . h(t($err)) . '</div>' : '' ?>
<?php if ($ok && !$xof): // 2.100: càrrega desada i sortida feta: es tanca (si el mòbil ho deixa) ?>
<div class="ok">✔ <?= h(t($ok)) ?></div>
<p style="text-align:center;font-size:20px"><?= h(t('Ja pots tancar.')) ?></p>
<a href="xofer.php" style="display:block;text-align:center;margin-top:30px;font-size:18px"><?= h(t('Una altra càrrega')) ?></a>
<script>setTimeout(function () { try { window.close(); } catch (e) {} }, 1500);</script>
<?php elseif (!$xof): ?>
<form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="entrar">
  <label><?= h(t('Codi de treballador')) ?></label><input name="usuari" inputmode="numeric" required autofocus>
  <label><?= h(t('Clau')) ?></label><input name="clau" class="pwd" inputmode="numeric" required autocomplete="off" style="-webkit-text-security:disc">
  <button><?= h(t('Entrar')) ?></button>
</form>
<?php else: ?>
<form method="post" enctype="multipart/form-data" id="fg" novalidate><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="carrega">
  <label><?= h(t('Furgoneta')) ?></label><select name="mat" id="mat" required><option value=""></option><?php foreach ($furs as $k => $r) echo '<option value="' . h($k) . '" data-tiq="' . (int)$r['g_tiq'] . '" data-km="' . (int)$r['g_km'] . '"' . ($k === $def ? ' selected' : '') . '>' . h($r['g_des'] . ' · ' . $k) . '</option>'; ?></select>
  <div class="fila"><label class="pas" id="p1"><span class="num">1</span><span><?= h(t('Foto del comptaquilòmetres')) ?></span><img alt=""><input type="file" name="foto_km" accept="image/*" capture="environment"></label><button type="button" class="salta" data-i="0" title="<?= h(t('Sense foto: a mà')) ?>">✕</button></div>
  <div class="fila"><label class="pas off" id="p2"><span class="num">2</span><span><?= h(t('Foto del sortidor (quan has omplert)')) ?></span><img alt=""><input type="file" name="foto_sur" accept="image/*" capture="environment"></label><button type="button" class="salta" data-i="1" title="<?= h(t('Sense foto: a mà')) ?>">✕</button></div>
  <label class="pas off" id="p3"><span class="num">3</span><span><?= h(t('Foto del tiquet')) ?></span><img alt=""><input type="file" name="foto" accept="image/*" capture="environment"></label>
  <p class="info" id="info"></p>
  <div id="dades" hidden>
    <label><?= h(t('Km del comptaquilòmetres')) ?></label><input name="km" id="km" inputmode="numeric">
    <label><?= h(t('Litres')) ?></label><input name="litres" id="litres" inputmode="decimal">
    <label><?= h(t('Preu per litre')) ?> €</label><input name="preu" id="preu" inputmode="decimal">
    <label><?= h(t('Total')) ?> €</label><input name="import" id="import" inputmode="decimal">
    <button type="submit" id="bdesar"><?= h(t('Desar')) ?></button>
  </div>
  <input type="hidden" name="lat" id="lat"><input type="hidden" name="lon" id="lon"><input type="hidden" name="prec" id="prec"><input type="hidden" name="foto_hora" id="foto_hora"><input type="hidden" name="llegit_ia" id="llegit_ia">
</form>
<script>
(function () {
  var T = { llegint: <?= $J('La IA està llegint les fotos...') ?>, falta: <?= $J('Falta alguna dada: escriu-la a mà i toca Desar.') ?>, totbe: <?= $J('Llegit: tot correcte. Desant...') ?>,
            noia: <?= $J('No s\'han pogut llegir les fotos: escriu les dades a mà.') ?>, mat: <?= $J('Tria la furgoneta.') ?>, desant: <?= $J('Desant...') ?>, ama: <?= $J('Escriu les dades a mà i toca Desar.') ?> };
  // 2.118: 30 minuts sense tocar res → fora de la sessió (es mira l'hora, perquè el mòbil atura els rellotges en segon pla)
  var ult = Date.now(), MAX = <?= XOF_INACTIU ?> * 1000;
  ['touchstart', 'mousedown', 'keydown', 'input', 'change', 'scroll'].forEach(function (e) { document.addEventListener(e, function () { ult = Date.now(); }, true); });
  function mira() { if (Date.now() - ult > MAX) location = 'xofer.php?sortir=1&inactiu=1'; }
  setInterval(mira, 30000); document.addEventListener('visibilitychange', function () { if (!document.hidden) mira(); });
  var f = document.getElementById('fg'), mat = document.getElementById('mat'), info = document.getElementById('info'), dades = document.getElementById('dades');
  var blobs = {}, z = function (n) { return ('0' + n).slice(-2); };
  function demanaTiq() { var o = mat.options[mat.selectedIndex]; return !o || o.dataset.tiq !== '0'; }
  function km0() { var o = mat.options[mat.selectedIndex]; return o ? +o.dataset.km || 0 : 0; }
  function refa() { document.getElementById('p3').style.display = demanaTiq() ? '' : 'none'; }
  mat.addEventListener('change', refa); refa();
  // ubicació: en silenci si ja hi ha permís; si s'ha negat, no es torna a demanar; només la primera vegada pregunta el mòbil
  var estat = 'cap', esperant = [];
  function situa() {
    if (!navigator.geolocation || estat !== 'cap') return; estat = 'buscant';
    var fi = function () { estat = 'fet'; esperant.splice(0).forEach(function (fn) { fn(); }); };
    navigator.geolocation.getCurrentPosition(function (p) {
      document.getElementById('lat').value = p.coords.latitude.toFixed(6); document.getElementById('lon').value = p.coords.longitude.toFixed(6);
      document.getElementById('prec').value = Math.round(p.coords.accuracy || 0); fi();
    }, fi, { enableHighAccuracy: true, timeout: 15000, maximumAge: 120000 });
  }
  if (navigator.permissions && navigator.permissions.query)
    navigator.permissions.query({ name: 'geolocation' }).then(function (st) { if (st.state === 'granted') situa(); else if (st.state === 'denied') estat = 'fet'; }).catch(function () {});
  function ambUbicacio(fn) { if (estat !== 'buscant') return fn(); var fet = false, una = function () { if (!fet) { fet = true; fn(); } }; esperant.push(una); setTimeout(una, 8000); }
  // foto reduïda al mòbil (màx. 1600 px, JPEG): més ràpid i menys dades
  function redueix(fl, cb) {
    var img = new Image(); img.onload = function () {
      var s = Math.min(1, 1600 / Math.max(img.width, img.height)), c = document.createElement('canvas'); c.width = Math.round(img.width * s); c.height = Math.round(img.height * s);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); c.toBlob(function (b) { cb(b || fl); }, 'image/jpeg', 0.8);
    }; img.onerror = function () { cb(fl); }; img.src = URL.createObjectURL(fl);
  }
  [['p1', 'foto_km'], ['p2', 'foto_sur'], ['p3', 'foto']].forEach(function (x, i) {
    var p = document.getElementById(x[0]), inp = p.querySelector('input');
    inp.addEventListener('change', function () {
      var fl = inp.files && inp.files[0]; if (!fl) return;
      if (!mat.value) { alert(T.mat); inp.value = ''; return; }
      situa();
      if (i === 0) { var d = new Date(); document.getElementById('foto_hora').value = d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()) + ' ' + z(d.getHours()) + ':' + z(d.getMinutes()) + ':' + z(d.getSeconds()); }
      redueix(fl, function (b) {
        blobs[x[1]] = b; p.classList.add('fet'); p.querySelector('img').src = URL.createObjectURL(b);
        if (i === 0) document.getElementById('p2').classList.remove('off');
        if (i === 1) { document.getElementById('p3').classList.remove('off'); llegeix(); }
        if (i === 2) comprova();
      });
    });
  });
  // 2.118 (l'usuari): la X del costat salta la foto i es passa a entrar les dades a mà
  Array.prototype.forEach.call(document.querySelectorAll('.salta'), function (b) {
    b.addEventListener('click', function () {
      if (!mat.value) { alert(T.mat); return; }
      var i = +b.dataset.i; document.getElementById(i ? 'p2' : 'p1').classList.add('salt');
      dades.hidden = false;
      if (i === 0) { document.getElementById('p2').classList.remove('off'); document.getElementById('km').focus(); return; }
      document.getElementById('p3').classList.remove('off');
      if (blobs.foto_km) llegeix();   // la IA llegeix només el comptaquilòmetres
      else { llegit = true; info.textContent = T.ama; document.getElementById(num('km') ? 'litres' : 'km').focus(); }
    });
  });
  // la IA llegeix el comptaquilòmetres i el sortidor
  var llegit = false;
  function llegeix() {
    info.textContent = '⏳ ' + T.llegint;
    var fd = new FormData(); fd.append('csrf', f.querySelector('input[name=csrf]').value); fd.append('acc', 'llegir');
    if (blobs.foto_km) fd.append('foto_km', blobs.foto_km, 'km.jpg'); if (blobs.foto_sur) fd.append('foto_sur', blobs.foto_sur, 'sortidor.jpg');
    fetch('xofer.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      llegit = true;
      if (!d.ok) { info.textContent = '⚠ ' + (d.error || T.noia); mostra(); return; }
      document.getElementById('llegit_ia').value = '1';
      var posa = function (id, v, dec) { if (v > 0) document.getElementById(id).value = dec != null ? (+v).toFixed(dec) : v; };
      posa('km', d.km); posa('litres', d.litres, 2); posa('preu', d.preu, 3); posa('import', d.total, 2);
      // si falta un dels tres i els altres dos hi són, es calcula
      var L = num('litres'), P = num('preu'), I = num('import');
      if (!I && L && P) posa('import', L * P, 2); if (!L && I && P) posa('litres', I / P, 2); if (!P && L && I) posa('preu', I / L, 3);
      info.textContent = ''; comprova();
    }).catch(function () { llegit = true; info.textContent = '⚠ ' + T.noia; mostra(); });
  }
  function num(id) { var v = parseFloat(String(document.getElementById(id).value).replace(',', '.')); return isNaN(v) ? 0 : v; }
  // tot bé (km creïbles, litres × preu = total) i les fotos que calen → es desa sol; si no, es demana a mà el que falta
  function comprova() {
    if (!llegit) return;
    if (demanaTiq() && !blobs.foto) { mostra(true); document.getElementById('p3').scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
    var k = num('km'), L = num('litres'), P = num('preu'), I = num('import'), k0 = km0(), mal = [];
    if (!k || (k0 && (k < k0 || k - k0 > 3000))) mal.push('km');
    if (!L) mal.push('litres'); if (!I) mal.push('import');
    if (L && P && I && Math.abs(L * P - I) > Math.max(0.15, I * 0.01)) mal.push('litres', 'preu', 'import');
    ['km', 'litres', 'preu', 'import'].forEach(function (id) { document.getElementById(id).classList.toggle('falta', mal.indexOf(id) >= 0); });
    if (mal.length) { info.textContent = '⚠ ' + T.falta; mostra(); document.getElementById(mal[0]).focus(); return; }
    info.textContent = '✔ ' + T.totbe; envia();
  }
  function mostra(nomesFotos) { if (!nomesFotos) dades.hidden = false; }
  var enviant = false;
  function envia() {
    if (enviant) return; enviant = true; document.getElementById('bdesar').disabled = true;
    ambUbicacio(function () {
      var fd = new FormData(f); ['foto_km', 'foto_sur', 'foto'].forEach(function (c) { if (blobs[c]) fd.set(c, blobs[c], c + '.jpg'); else fd.delete(c); });
      fetch('xofer.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { location = r.url || 'xofer.php'; })
        .catch(function () { enviant = false; document.getElementById('bdesar').disabled = false; alert('Error'); });
    });
  }
  f.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var falta = ['km', 'litres', 'import'].filter(function (id) { return !num(id); });
    ['km', 'litres', 'import'].forEach(function (id) { document.getElementById(id).classList.toggle('falta', falta.indexOf(id) >= 0); });
    if (falta.length) { info.textContent = '⚠ ' + T.falta; document.getElementById(falta[0]).focus(); return; }
    if (!mat.value) { alert(T.mat); return; }
    info.textContent = '⏳ ' + T.desant; envia();
  });
})();
</script>
<?php endif; ?>
</main></body></html>
