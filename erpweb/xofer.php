<?php
// 2.93 (25/11/2026, l'usuari): pantalla de MÒBIL per als xòfers: «pedirá km, litros de gasoil y total» + foto del tiquet.
// Entra el xòfer amb el seu codi de treballador i la seva clau (la de la fitxa, la mateixa de la caixa); només els que són a
// General › Arxius Generals › Xòfers. La furgoneta: la de la seva ruta d'avui (Packing), si no la darrera que ha fet servir.
// Desa a furgo_gasoil (es veu a la fitxa de la furgoneta: furgoneta.php) amb qui, quan i la foto (carpeta privada, fora de la web).
// No fa servir la sessió de l'Oficina: el xòfer només pot fer això.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/compres.php';
furgo_columnes();
$err = ''; $ok = '';
$xof = (int)($_SESSION['xofer'] ?? 0);
if (isset($_GET['sortir'])) { unset($_SESSION['xofer'], $_SESSION['xofer_nom']); header('Location: xofer.php'); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['acc'] ?? '') === 'entrar') {
    csrf_check();
    $u = trim((string)($_POST['usuari'] ?? '')); $c = trim((string)($_POST['clau'] ?? ''));
    if (freno_bloqueado('xofer')) $err = 'Massa intents. Espera 15 minuts.';
    else {
        $t = ctype_digit($u) ? q1('SELECT g_cod, g_des, g_cla, g_baja FROM trabajo WHERE g_cod = ?', [(int)$u]) : null;
        $okC = $t && trim((string)$t['g_cla']) !== '' && hash_equals(trim((string)$t['g_cla']), $c) && treb_actiu($t);
        $esX = $okC && q1('SELECT 1 x FROM reparte WHERE g_cod = ?', [(int)$t['g_cod']]);
        if ($esX) { freno_ok('xofer'); session_regenerate_id(true); $_SESSION['xofer'] = (int)$t['g_cod']; $_SESSION['xofer_nom'] = (string)$t['g_des']; registre('xofer_entrar', (string)$t['g_des']); header('Location: xofer.php'); exit; }
        freno_fallo('xofer'); usleep(600000);
        $err = $okC ? 'Aquest treballador no és xòfer (Arxius Generals › Xòfers).' : 'Codi o clau incorrectes.';
    }
}
if ($xof && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['acc'] ?? '') === 'carrega') {
    csrf_check();
    try {
        $mat = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string)($_POST['mat'] ?? '')));
        $v = q1('SELECT id, g_km FROM vehiculo WHERE g_mat = ?', [$mat]); if (!$v) throw new RuntimeException('Tria la furgoneta.');
        $N = fn($x) => ($x = str_replace(',', '.', trim((string)$x))) === '' ? null : (float)$x;
        $km = (int)preg_replace('/\D/', '', (string)($_POST['km'] ?? '')) ?: null; $l = $N($_POST['litres'] ?? ''); $imp = $N($_POST['import'] ?? '');
        if (!$km) throw new RuntimeException('Posa els km.');
        if (!$l) throw new RuntimeException('Posa els litres.');
        if (!$imp) throw new RuntimeException('Posa el total.');
        if ((int)($v['g_km'] ?? 0) > 0 && $km < (int)$v['g_km']) throw new RuntimeException(sprintf(t('Els km (%s) són menys que els de la darrera càrrega (%s). Revisa-ho.'), $km, (int)$v['g_km']));
        ex('INSERT INTO furgo_gasoil (mat, fec, km, litres, import, doc, treb, hora) VALUES (?, CURDATE(), ?, ?, ?, ?, ?, NOW())', [$mat, $km, $l, $imp, mb_substr(trim((string)($_POST['doc'] ?? '')), 0, 30) ?: null, $xof]);
        $id = (int)db()->lastInsertId();
        ex('UPDATE vehiculo SET g_km = ? WHERE id = ? AND COALESCE(g_km, 0) < ?', [$km, (int)$v['id'], $km]);
        // foto del tiquet (la redueix el mòbil abans d'enviar-la): JPEG/PNG, fins a 8 MB, a la carpeta privada
        $f = $_FILES['foto'] ?? null;
        if ($f && ($f['error'] ?? 4) === UPLOAD_ERR_OK) {
            if ($f['size'] > 8 * 1024 * 1024) throw new RuntimeException('La foto és massa gran.');
            $info = @getimagesize($f['tmp_name']); $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
            if (!$ext) throw new RuntimeException('La foto no és una imatge.');
            $dir = furgo_dir_fotos(); if (!is_dir($dir)) @mkdir($dir, 0750, true);
            $nom = date('Y') . '/' . $mat . '_' . $id . '.' . $ext; if (!is_dir($dir . '/' . date('Y'))) @mkdir($dir . '/' . date('Y'), 0750, true);
            if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nom)) throw new RuntimeException("No s'ha pogut desar la foto (la càrrega sí que està desada).");
            // 2.98 (l'usuari): el moment de fer la foto (rellotge del mòbil; si no és creïble, l'hora d'arribada)
            $fh = (string)($_POST['foto_hora'] ?? ''); $ts = preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $fh) ? strtotime($fh) : false;
            ex('UPDATE furgo_gasoil SET foto = ?, foto_hora = ? WHERE id = ?', [$nom, $ts && abs($ts - time()) < 2 * 86400 ? $fh : date('Y-m-d H:i:s'), $id]);
        }
        // 2.97 (l'usuari): la ubicació on s'ha fet la foto (si el mòbil l'ha donada)
        $lat = $N($_POST['lat'] ?? ''); $lon = $N($_POST['lon'] ?? '');
        if ($lat !== null && $lon !== null && abs($lat) <= 90 && abs($lon) <= 180 && ($lat != 0.0 || $lon != 0.0))
            ex('UPDATE furgo_gasoil SET lat = ?, lon = ?, prec = ? WHERE id = ?', [round($lat, 6), round($lon, 6), (int)($_POST['prec'] ?? 0) ?: null, $id]);
        registre('xofer_gasoil', "$mat km $km, $l l, $imp €", (string)($_SESSION['xofer_nom'] ?? ''));
        // 2.100 (l'usuari): «quan has fet la foto ja pot sortir i tancar»: desada la càrrega, el xòfer surt (la propera vegada torna a entrar)
        unset($_SESSION['xofer'], $_SESSION['xofer_nom'], $_SESSION['xofer_mat']);
        header('Location: xofer.php?fet=1'); exit;
    } catch (Throwable $e) { error_log('erpweb xofer: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['fet'])) $ok = 'Càrrega desada. Gràcies!';
// furgoneta per defecte: la de la ruta d'avui d'aquest xòfer; si no, la darrera que ha fet servir
$furs = []; try { foreach (q("SELECT g_mat, g_des FROM vehiculo WHERE COALESCE(g_mat, '') <> '' ORDER BY g_des") as $r) $furs[(string)$r['g_mat']] = (string)$r['g_des']; } catch (Throwable $e) {}
$def = '';
if ($xof) {
    try { $def = (string)(q1('SELECT veh FROM ruta_dia WHERE fec = CURDATE() AND repr = ? ORDER BY generat DESC LIMIT 1', [$xof])['veh'] ?? ''); } catch (Throwable $e) {}
    if ($def === '') $def = (string)($_SESSION['xofer_mat'] ?? (q1('SELECT mat FROM furgo_gasoil WHERE treb = ? ORDER BY id DESC LIMIT 1', [$xof])['mat'] ?? ''));
}
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h(t('Gasoil')) ?> · fleca360</title><link rel="icon" href="../tpvweb/assets/fleca360.ico?v=2">
<style>
body{margin:0;font:18px/1.35 system-ui,Arial;background:#f3efe8;color:#222}
.cap{background:#8a5a1f;color:#fff;padding:12px 16px;display:flex;justify-content:space-between;align-items:center}.cap a{color:#fff}
main{padding:14px;max-width:520px;margin:0 auto}
label{display:block;margin:12px 0 4px;font-weight:700}
input,select{width:100%;box-sizing:border-box;font-size:24px;padding:12px;border:2px solid #b9a58a;border-radius:10px;background:#fff}
button{width:100%;font-size:24px;font-weight:700;padding:16px;margin-top:18px;border:0;border-radius:12px;background:#2e7d32;color:#fff}
.foto{display:flex;align-items:center;justify-content:center;gap:10px;padding:16px;border:2px dashed #8a5a1f;border-radius:12px;background:#fff;font-weight:700;cursor:pointer;margin-top:12px}
.foto input{display:none}#prev{max-width:100%;margin-top:10px;border-radius:8px;display:none}
.ubi{margin:8px 0 0;color:#555;font-size:15px}
.err{background:#ffd9d6;color:#b71c1c;padding:10px;border-radius:8px;margin:10px 0}.ok{background:#d8f3dc;color:#1b5e20;padding:14px;border-radius:8px;margin:10px 0;font-size:22px;text-align:center}
</style></head><body>
<div class="cap"><b><?= h(t('Mòbil')) ?> · ⛽ <?= h(t('Gasoil')) ?></b><?= $xof ? '<span>' . h((string)($_SESSION['xofer_nom'] ?? '')) . ' · <a href="xofer.php?sortir=1">' . h(t('Sortir')) . '</a></span>' : '' ?></div>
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
<form method="post" enctype="multipart/form-data" id="fg"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="carrega">
  <label><?= h(t('Furgoneta')) ?></label><select name="mat" required><option value=""></option><?php foreach ($furs as $k => $d) echo '<option value="' . h($k) . '"' . ($k === $def ? ' selected' : '') . '>' . h($d . ' · ' . $k) . '</option>'; ?></select>
  <label><?= h(t('Km del comptaquilòmetres')) ?></label><input name="km" inputmode="numeric" required>
  <label><?= h(t('Litres')) ?></label><input name="litres" inputmode="decimal" required>
  <label><?= h(t('Total')) ?> €</label><input name="import" inputmode="decimal" required>
  <label><?= h(t('Núm. tiquet o factura')) ?> <small>(<?= h(t('opcional')) ?>)</small></label><input name="doc" maxlength="30">
  <label class="foto">📷 <span id="ftx"><?= h(t('Fer foto del tiquet')) ?></span><input type="file" name="foto" id="foto" accept="image/*" capture="environment"></label>
  <img id="prev" alt="">
  <input type="hidden" name="lat" id="lat"><input type="hidden" name="lon" id="lon"><input type="hidden" name="prec" id="prec"><input type="hidden" name="foto_hora" id="foto_hora">
  <p id="ubi" class="ubi"></p>
  <button id="bdesar"><?= h(t('Desar')) ?></button>
</form>
<script>
// la foto es redueix al mòbil (màx. 1600 px, JPEG) abans d'enviar-la: més ràpid i menys dades
(function () {
  var inp = document.getElementById('foto'), prev = document.getElementById('prev'), f = document.getElementById('fg'), petita = null;
  // 2.97 (l'usuari): en fer la foto es guarda on és el mòbil (el mòbil demana permís la primera vegada)
  var ubi = document.getElementById('ubi');
  // 2.100 (l'usuari): «si ja té permís, no ha de preguntar»: amb permís, la ubicació es busca en silenci en obrir la pantalla;
  // si el mòbil l'ha negada, no es torna a demanar; només la primera vegada (estat «prompt») el mòbil pregunta.
  var estat = 'cap', esperant = [];   // cap → buscant → fet
  function situa() {
    if (!navigator.geolocation || estat !== 'cap') return; estat = 'buscant';
    navigator.geolocation.getCurrentPosition(function (p) {
      estat = 'fet';
      document.getElementById('lat').value = p.coords.latitude.toFixed(6); document.getElementById('lon').value = p.coords.longitude.toFixed(6);
      document.getElementById('prec').value = Math.round(p.coords.accuracy || 0); ubi.textContent = '📍 ' + <?= json_encode(t('Ubicació desada'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?> + ' (± ' + Math.round(p.coords.accuracy || 0) + ' m)';
      esperant.splice(0).forEach(function (fn) { fn(); });
    }, function () { estat = 'fet'; esperant.splice(0).forEach(function (fn) { fn(); }); }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 120000 });
  }
  if (navigator.permissions && navigator.permissions.query) {
    navigator.permissions.query({ name: 'geolocation' }).then(function (st) { if (st.state === 'granted') situa(); else if (st.state === 'denied') estat = 'fet'; }).catch(function () {});
  }
  // espera la ubicació (si s'està buscant) com a molt 8 segons; si no arriba, es desa igual sense
  function ambUbicacio(fn) { if (estat !== 'buscant') return fn(); var fet = false, una = function () { if (!fet) { fet = true; fn(); } }; esperant.push(una); setTimeout(una, 8000); }
  inp.addEventListener('change', function () {
    var fl = inp.files && inp.files[0]; if (!fl) return; petita = null; situa();
    // 2.98: el moment de fer la foto (hora del mòbil)
    var d = new Date(), z = function (n) { return ('0' + n).slice(-2); };
    document.getElementById('foto_hora').value = d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()) + ' ' + z(d.getHours()) + ':' + z(d.getMinutes()) + ':' + z(d.getSeconds());
    var img = new Image(); img.onload = function () {
      var s = Math.min(1, 1600 / Math.max(img.width, img.height)), c = document.createElement('canvas'); c.width = Math.round(img.width * s); c.height = Math.round(img.height * s);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      c.toBlob(function (b) { petita = b; prev.src = URL.createObjectURL(b); prev.style.display = 'block'; document.getElementById('ftx').textContent = '✔ <?= h(t('Foto feta (toca per tornar-la a fer)')) ?>';
        // 2.100 (l'usuari): «quan has fet la foto ja pot sortir i tancar»: si les dades hi són, es desa sola
        if (f.checkValidity()) envia(); else f.reportValidity();
      }, 'image/jpeg', 0.8);
    }; img.src = URL.createObjectURL(fl);
  });
  var enviant = false;
  function envia() {
    if (enviant) return; enviant = true; document.getElementById('bdesar').disabled = true;
    ubi.textContent = '⏳ ' + <?= json_encode(t('Desant...'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    ambUbicacio(function () {
      var fd = new FormData(f); if (petita) fd.set('foto', petita, 'tiquet.jpg');
      fetch('xofer.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { location = r.url || 'xofer.php'; })
        .catch(function () { enviant = false; document.getElementById('bdesar').disabled = false; alert('Error'); });
    });
  }
  f.addEventListener('submit', function (ev) { ev.preventDefault(); if (f.checkValidity()) envia(); });
})();
</script>
<?php endif; ?>
</main></body></html>
