<?php
// Entrada (multiempresa). La regla del .htaccess lleva /<nombre> a entrar.php?e=<nombre>, donde <nombre> es:
//  - el de la base de una tienda (p. ej. /rie001): la empresa y la tienda ya se saben, solo se pide código y contraseña;
//  - o el de una empresa (p. ej. /cangirabent): se pide código, tienda y contraseña.
// Sin nombre (localhost/tpvweb) no se entra en ninguna caja: se pide la empresa o tienda, o crear una nueva.
require __DIR__ . '/inc/app.php';
if (!es_multi()) { header('Location: login.php'); exit; }
require_once __DIR__ . '/inc/central.php';

$slug = strtolower(trim((string)($_GET['e'] ?? $_POST['e'] ?? '')));
// L'empresa només es demana la primera vegada (21/11/2026): després, aquest aparell va directe a la darrera (enllaç «Otra empresa» = ?otra=1)
if ($slug === '' && !isset($_GET['otra'])) { $u0 = (string)($_COOKIE['tpv_ult'] ?? ''); if (preg_match('/^[a-z0-9_-]{2,64}$/', $u0)) $slug = $u0; }
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';   // carpeta del programa (p. ej. /tpvweb/)
$err = ''; $emp = null; $tiendas = [];
$fija = null;   // tienda fijada por la dirección
try {
    if ($slug !== '' && nombre_base_ok($slug) && ($fija = central_tienda_por_base($slug))) {
        $emp = qc1('SELECT * FROM empresas WHERE id = ?', [(int)$fija['empresa_id']]); $tiendas = [$fija];
    } else { $emp = central_empresa($slug); if ($emp) $tiendas = central_tiendas((int)$emp['id']); }
} catch (Throwable $e) { $err = 'No se puede abrir la base central: ' . err_msg($e); }
if (!$emp && $err === '') $err = $slug === '' ? '' : 'No hay ninguna empresa ni tienda activa con el nombre «' . $slug . '».';
$ckTienda = $emp ? 'tpv_tienda_' . (int)$emp['id'] : '';
// Nom de l'usuari quan s'escriu el codi (21/11/2026): només si aquest aparell ja és un terminal autoritzat de l'empresa
if ($emp && isset($_GET['nomusu'])) {
    $n = ''; $cod = trim((string)$_GET['nomusu']);
    try {
        $ok = false; $bd = (string)($emp['base_datos'] ?? '');
        if (nombre_base_ok($bd) && preg_match('/^[a-f0-9]{32}$/', (string)($_COOKIE['tpv_disp'] ?? ''))) {
            $s = pdo_mysql('')->prepare('SELECT 1 FROM `' . $bd . '`.terminal WHERE em_disp = ? LIMIT 1'); $s->execute([(string)$_COOKIE['tpv_disp']]); $ok = (bool)$s->fetch();
        }
        if ($ok && $cod !== '') { $u = qc1('SELECT nombre FROM usuarios WHERE empresa_id = ? AND codigo = ? AND activo = 1', [(int)$emp['id'], $cod]); $n = (string)($u['nombre'] ?? '');
            if ($n === '' && ctype_digit($cod)) { $s = pdo_mysql('')->prepare("SELECT g_des FROM `$bd`.trabajo WHERE g_cod = ? AND (g_baja IS NULL OR g_baja > CURDATE())"); $s->execute([(int)$cod]); $n = trim((string)($s->fetch()['g_des'] ?? '')); } }
    } catch (Throwable $e) {}
    json_out(['n' => $n]);
}

/** Dependentes de l'Oficina a les botigues directes (21/11/2026). UNA sola contrasenya per a tot arreu: la Clau de Treballadors (Dades, 4 a 9 xifres).
 *  Torna null si el codi no és cap treballador de l'empresa (entra com sempre), true si la Clau és bona (l'usuari de la central es fa o s'actualitza
 *  amb aquesta clau) i false si és un treballador però la clau no és la seva. La llave maestra obre sempre (central_entrar). Un usuari desactivat no es reactiva. */
function treb_empresa_sync(?array $emp, array $tiendas, string $codigo, string $clave): ?bool {
    $bd = (string)($emp['base_datos'] ?? '');
    if (!$emp || !ctype_digit($codigo) || !nombre_base_ok($bd)) return null;
    if (!array_filter($tiendas, fn($t) => !empty($t['en_empresa']))) return null;
    try {
        $pd = pdo_mysql('');
        $s = $pd->prepare("SELECT * FROM `$bd`.trabajo WHERE g_cod = ? AND (g_baja IS NULL OR g_baja > CURDATE())"); $s->execute([(int)$codigo]); $w = $s->fetch();
        if (!$w) return null;
        $cod = (string)(int)$codigo; $nom = mb_substr(trim((string)$w['g_des']) ?: 'Trabajador ' . $cod, 0, 60);
        $u = qc1('SELECT id, clave, activo FROM usuarios WHERE empresa_id = ? AND codigo = ?', [(int)$emp['id'], $cod]);
        if (es_maestra($clave)) { if (!$u) exc('INSERT INTO usuarios (empresa_id, codigo, nombre, clave, creado) VALUES (?,?,?,?,NOW())', [(int)$emp['id'], $cod, $nom, '']); return null; }
        $cla = trim((string)($w['g_cla'] ?? ''));
        if ($cla === '' || !preg_match('/^\d{4,9}$/', trim($clave)) || !hash_equals($cla, trim($clave))) return false;
        if (!$u) { exc('INSERT INTO usuarios (empresa_id, codigo, nombre, clave, creado) VALUES (?,?,?,?,NOW())', [(int)$emp['id'], $cod, $nom, password_hash(trim($clave), PASSWORD_DEFAULT)]); return true; }
        if (empty($u['activo'])) return false;
        if (!password_verify(trim($clave), (string)$u['clave'])) exc('UPDATE usuarios SET clave = ?, nombre = ? WHERE id = ?', [password_hash(trim($clave), PASSWORD_DEFAULT), $nom, (int)$u['id']]);
        return true;
    } catch (Throwable $e) { error_log('tpvweb treb_empresa_sync: ' . $e->getMessage()); return null; }
}
$okDesb = '';
if ($emp && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['desbloquear'])) {     // entrada bloqueada: se quita con la llave maestra
    csrf_check();
    if (desbloquear_maestra((string)($_POST['maestra'] ?? ''))) { central_log('desbloquear_maestra', '', (int)$emp['id']); $okDesb = 'Entrada desbloqueada. Ya puedes entrar.'; }
    else $err = freno_bloqueado('maestra') ? 'Demasiados intentos con la llave maestra. Espera 15 minutos.' : 'Llave maestra incorrecta.';
} elseif ($emp && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $codigo = trim((string)($_POST['codigo'] ?? '')); $tid = (int)($_POST['tienda'] ?? 0); $clave = (string)($_POST['clave'] ?? '');
    if (freno_bloqueado('login')) { usleep(600000); http_response_code(429); $err = 'Demasiados intentos. Espera 15 minutos.'; }
    else {
        // un treballador de l'Oficina només entra amb la seva Clau (o la llave maestra); la contrasenya antiga de la caixa ja no val
        $tr = treb_empresa_sync($emp, $tiendas, $codigo, $clave);
        $acc = $tr === false ? null : central_entrar((int)$emp['id'], $codigo, $tid, $clave);
        if ($acc) {
            freno_ok('login');
            $u = $acc['usuario']; $t = $acc['tienda'];
            // v1.48: la tienda que ya trabaja en la base de la empresa entra por la base de vistas (y db() pone @tienda y @any)
            $enEmp = !empty($t['en_empresa']) && nombre_base_ok((string)($emp['base_tpv'] ?? ''));
            $_SESSION = []; session_regenerate_id(true);
            $_SESSION += ['ok' => 1, 'emp_id' => (int)$emp['id'], 'emp_slug' => $emp['slug'], 'emp_nom' => $emp['nombre'],
                'tienda_id' => (int)$t['id'], 'tienda_db' => $enEmp ? $emp['base_tpv'] : $t['db_nombre'], 'en_empresa' => $enEmp ? 1 : 0,
                'tienda_nom' => $t['nombre'], 'tienda_cod' => (int)$t['codigo'],
                'usuario_id' => (int)$u['id'], 'usuario_nom' => $u['nombre'], 'tra_cod' => $t['tra_cod'] !== null ? (int)$t['tra_cod'] : null,
                'responsable' => (int)$u['responsable'], 'central_chk' => time(), 'mestra' => !empty($acc['mestra']) ? 1 : 0];
            $tc = $t['tra_cod'] !== null ? (int)$t['tra_cod'] : (ctype_digit((string)$u['codigo']) ? (int)$u['codigo'] : 0);
            $modeVisor = ($_POST['modo'] ?? '') === 'visor';   // 2.49: botó «Visor» de l'entrada → triar el terminal i obrir el visor de client (no entra a la caixa ni fitxa)
            if ($tc > 0 && !$modeVisor) $_SESSION['fitxar_entrada'] = $tc;   // a la caixa queda fitxada a la presència (api caja)
            exc('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?', [(int)$u['id']]);
            central_log('entrar', $u['codigo'] . ' ' . $u['nombre'] . (!empty($acc['mestra']) ? ' (llave maestra)' : ''), (int)$emp['id'], (int)$u['id'], (int)$t['id']);
            $ck = ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'];
            registre_tpv('entrar', (string)$u['codigo'] . (!empty($acc['mestra']) ? ' (llau mestra)' : ''));   // registre d'activitat de l'empresa
            setcookie('tpv_ult', $slug, $ck);                         // la próxima vez sale escrito en la entrada sin nombre
            // y la tienda sale ya elegida; un terminal de «Totes les botigues» no la recuerda: cada vez se elige la tienda (21/11/2026)
            if (term_totes_botigues()) setcookie($ckTienda, '', ['expires' => time() - 3600] + $ck);
            else setcookie($ckTienda, (string)(int)$t['id'], $ck);
            header('Location: ' . ($modeVisor ? 'visor_tria.php?e=' . rawurlencode($slug) : 'caja.php')); exit;
        }
        freno_fallo('login'); usleep(600000);
        central_log('entrar_fallo', mb_substr($codigo, 0, 20), (int)$emp['id'], null, $tid ?: null);
        $err = 'Código, tienda o contraseña incorrectos.';
    }
}
$tSel = (int)($_POST['tienda'] ?? ($ckTienda !== '' ? ($_COOKIE[$ckTienda] ?? 0) : 0));
// La botiga del terminal d'aquest aparell (fitxa de terminals de l'Oficina): si és la caixa d'una botiga concreta, surt fixada
$tFixa = null;
if ($emp && count($tiendas) > 1 && nombre_base_ok((string)($emp['base_datos'] ?? ''))) {
    try {
        $s = pdo_mysql('')->prepare('SELECT em_tie FROM `' . $emp['base_datos'] . '`.terminal WHERE em_disp = ? AND em_tpv = 1 ORDER BY em_ter LIMIT 1');
        $s->execute([(string)($_COOKIE['tpv_disp'] ?? '-')]); $r = $s->fetch();
        if ($r && (int)$r['em_tie'] > 0) foreach ($tiendas as $t) if ((int)$t['codigo'] === (int)$r['em_tie']) $tFixa = $t;
        $totes = $r && (int)$r['em_tie'] === 0;
    } catch (Throwable $e) { $totes = false; }
    // si no, la botiga que aquest aparell va triar l'última vegada (també directa); «Canviar botiga» = ?botiga=1. Els de totes les botigues la trien sempre.
    if (!$tFixa && empty($totes) && !isset($_GET['botiga']) && $tSel) foreach ($tiendas as $t) if ((int)$t['id'] === $tSel) $tFixa = $t;
}
// Dependentes de la botiga com a botons (21/11/2026, com quan es tria qui despatxa): les de la fitxa Botigues de l'Oficina (pestanya Caixer/a, t13ten)
// que poden entrar (usuari actiu de l'empresa amb el mateix codi). «Totes»: desplegable amb les de les altres botigues. Només en aparells autoritzats.
$deps = []; $altresDeps = [];
$tieDeps = $tFixa ?: (count($tiendas) === 1 ? $tiendas[0] : null);
$bdE = (string)($emp['base_datos'] ?? '');
if ($emp && $tieDeps && nombre_base_ok($bdE) && preg_match('/^[a-f0-9]{32}$/', (string)($_COOKIE['tpv_disp'] ?? ''))) {
    try {
        $pd = pdo_mysql('');
        $s = $pd->prepare("SELECT 1 FROM `$bdE`.terminal WHERE em_disp = ? LIMIT 1"); $s->execute([(string)$_COOKIE['tpv_disp']]);
        if ($s->fetch()) {
            // directament dels Treballadors de l'Oficina (trabajo): les de la fitxa de la botiga i, a «Todas», les altres dependentes (g_caj)
            $s = $pd->prepare("SELECT DISTINCT t.g_cod, t.g_des FROM `$bdE`.t13ten c JOIN `$bdE`.trabajo t ON t.g_cod = c.g_cod WHERE c.g_tie = ? AND (t.g_baja IS NULL OR t.g_baja > CURDATE()) ORDER BY t.g_des");
            $s->execute([(int)$tieDeps['codigo']]);
            foreach ($s->fetchAll() as $r) $deps[(string)(int)$r['g_cod']] = trim((string)$r['g_des']) ?: 'Treballador ' . (int)$r['g_cod'];
            foreach ($pd->query("SELECT g_cod, g_des FROM `$bdE`.trabajo WHERE g_caj = 1 AND (g_baja IS NULL OR g_baja > CURDATE())")->fetchAll() as $r)
                if (!isset($deps[(string)(int)$r['g_cod']])) $altresDeps[(string)(int)$r['g_cod']] = trim((string)$r['g_des']) ?: 'Treballador ' . (int)$r['g_cod'];
            asort($altresDeps, SORT_NATURAL | SORT_FLAG_CASE);
        }
    } catch (Throwable $e) { error_log('tpvweb entrar deps: ' . $e->getMessage()); }
}
// 2.49: el botó «Visor» només està actiu si alguna caixa de la botiga (la fixada, o qualsevol de les que es poden triar) està oberta ara
$visorOk = false;
if ($emp) {
    foreach ($tFixa ? [$tFixa] : $tiendas as $t) {
        $enEmp = !empty($t['en_empresa']) && nombre_base_ok((string)($emp['base_tpv'] ?? ''));
        if (visor_actius(botiga_clau_de((string)($enEmp ? $emp['base_tpv'] : $t['db_nombre']), (int)$t['codigo']))) { $visorOk = true; break; }
    }
}
$reintento = $err !== '' && trim((string)($_POST['codigo'] ?? '')) !== '';   // clave equivocada: el cuadro de la clave sale vacío y con el cursor
$ult = (string)($_COOKIE['tpv_ult'] ?? ''); if (!preg_match('/^[a-z0-9_-]{2,64}$/', $ult)) $ult = '';
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<base href="<?= h($base) ?>">
<title><?= h($emp['nombre'] ?? 'tpvweb') ?></title><link rel="stylesheet" href="assets/style.css?v=<?= h(rawurlencode(VERSION)) ?>">
<link rel="manifest" href="manifest.webmanifest"><meta name="theme-color" content="#8a5a1f"><link rel="icon" href="assets/fleca360.ico?v=2" sizes="any"><link rel="icon" type="image/png" href="assets/icon-192.png?v=2">
<script>if (window.top === window) location.replace(<?= json_encode($base . 'tpv.html?p=' . rawurlencode('entrar.php?e=' . $slug)) ?>);
// Pantalla completa: NO en tocar les caselles ni les tecles (a Android sortia en teclejar la contrasenya, 21/11/2026),
// sinó en prémer «Entrar» o «Aceptar ⏎» (el navegador exigeix un toc). El marc tpv.html la manté a la caixa.
document.addEventListener('click', function (e) {
  var b = e.target.closest && e.target.closest('form.card button:not([type=button]), [data-k="ok"]'); if (!b) return;
  try { var t = window.top.document; if (!t.fullscreenElement && t.documentElement.requestFullscreen) t.documentElement.requestFullscreen({ navigationUI: 'hide' }).catch(function () {}); } catch (x) {}
}, true);
</script>
<style>
.ent-tq{display:flex;flex-direction:column;width:min(1100px,98vw);height:clamp(200px,38vh,340px);margin-top:10px;user-select:none;-webkit-user-select:none}
.ent-tq .tq-f{display:flex;flex:1}.ent-tq button{font:700 clamp(16px,2.8vh,26px) system-ui,sans-serif;border:1px solid #aaa;background:linear-gradient(#fff,#e8e8e8);margin:0;min-width:0;cursor:pointer;color:#111;border-radius:0;padding:0}
.ent-tq button.vac{visibility:hidden}.ent-tq button.on,.ent-tq button:active{background:#ffe08a}
.ent-pin{width:min(420px,96vw);margin-top:10px}
/* 2.49: amb la fila Tienda / Visor no hi cabia tot: sense el marge de dalt (3vh + 3em) i el teclat numèric una mica més baix */
body.login:has(.entmodes){padding-top:6px}body.login:has(.entmodes) .card{margin-bottom:6px}
body.login .entdreta #entPin button{min-height:0;height:clamp(46px,8.5vh,78px)}
.entmodes{display:flex;gap:8px;margin:2px 0 8px}.entmode{flex:1;font-size:17px;padding:5px 8px;min-height:0;line-height:1.2;background:#fff;color:#8a5a1f;border:2px solid #c9b48f}
.entmode small{display:inline!important;margin-left:6px}.entmode:disabled{opacity:.6;cursor:not-allowed}
.entmode.on{background:#8a5a1f;color:#fff;border-color:#8a5a1f}
.entvis{background:#fff6e3;border:1px solid #e0c48a;border-radius:6px;padding:8px 10px;margin:0 0 10px;font-size:15px}
.entvisult{display:inline-block;margin:6px 0 2px;font-size:18px;font-weight:700}
</style>
</head><body class="login">
<?php if (!$emp): ?>
<form method="get" action="entrar.php" class="card" data-enter-envia><h1>tpvweb</h1>
<?php if ($err) echo '<p class="aviso" role="alert">⚠️ ' . h($err) . '</p>'; ?>
<label>Empresa o tienda (p. ej. rie001)<input name="e" value="<?= h($slug !== '' ? $slug : $ult) ?>" autocomplete="organization" autocapitalize="none" required autofocus></label>
<button>Continuar</button>
<p style="text-align:center;margin:14px 0 0"><a href="multi.php">¿Empresa nueva? Crear una</a></p>
<p class="mut" style="text-align:center;font-size:13px;margin:12px 0 0">Versión <?= h(VERSION) ?></p></form>
<div class="tq ent-tq" data-teclado></div><script src="assets/teclado.js?v=<?= h(rawurlencode(VERSION)) ?>"></script>
<?php else: ?>
<form method="post" action="entrar.php?e=<?= h(rawurlencode($slug)) ?>" class="card"><h1 style="margin:0 0 4px;font-size:22px"><?= h($emp['nombre']) ?><?php if (!empty($tFixa)): ?> · <?= (int)$tFixa['codigo'] . ' ' . h($tFixa['nombre']) ?><?php endif; ?></h1>
<?php if ($fija) echo '<p style="margin:-6px 0 6px"><b>' . h($fija['nombre']) . '</b> <span class="mut">(' . h($fija['db_nombre']) . ')</span></p>'; ?>
<?php if ($err) echo '<p class="aviso" role="alert">⚠️ ' . h($err) . '</p>'; if ($okDesb) echo '<p class="okmsg" role="status"><b>✔ ' . h($okDesb) . '</b></p>'; ?>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="e" value="<?= h($slug) ?>">
<?php // 2.49: TIENDA (entrar a la caixa, com sempre) o VISOR (aquest aparell fa de pantalla per al client: es tria el terminal i ja està) ?>
<input type="hidden" name="modo" id="modo" value="<?= ($_POST['modo'] ?? '') === 'visor' && $visorOk ? 'visor' : 'tienda' ?>">
<div class="entmodes" role="group" aria-label="Qué abrir"><button type="button" class="entmode" data-m="tienda">🏪 Tienda</button><button type="button" class="entmode" data-m="visor"<?= $visorOk ? '' : ' disabled title="Ninguna caja abierta ahora en esta tienda"' ?>>🖥 Visor<?= $visorOk ? '' : '<small style="font-size:12px;font-weight:400">· ninguna caja abierta</small>' ?></button></div>
<div id="visAv" class="entvis" hidden><b>Visor de cliente:</b> esta pantalla mostrará al cliente lo que se vende en un terminal.
  <span id="visUlt" hidden><br><a href="#" id="visUltA" target="_top" class="entvisult"></a></span>
  <br><small>Para elegir el terminal, entra una vez con tu código y contraseña (no se queda abierta la caja).</small></div>
<?php $grid = $deps || $altresDeps; if ($grid): // 21/11/2026: dependentes a l'esquerra; a la dreta usuari (3 xifres) i a sota contrasenya (9); abaix a la dreta «Todas» ?>
<div class="entgrid"><div class="deps" role="group" aria-label="Dependentes">
  <?php foreach ($deps as $c => $n) echo '<button type="button" class="dep" data-c="' . h($c) . '"><span class="ic" aria-hidden="true">👤</span>' . h($n) . '</button>'; ?>
  <?php if (!$deps) echo '<p class="mut">Esta tienda no tiene dependientas en su ficha (Oficina › Botigues › Caixer/a).</p>'; ?>
</div><div class="entdreta">
<?php endif; ?>
<?php if (count($tiendas) === 1 && !$fija) echo '<p style="margin:4px 0;font-size:18px">Tienda: <b>' . (int)$tiendas[0]['codigo'] . ' ' . h($tiendas[0]['nombre']) . '</b> <span class="mut" style="font-size:13px">(la única activa de la empresa)</span></p>'; elseif (!$tiendas) echo '<p class="err">Esta empresa aún no tiene ninguna tienda activa.</p>'; ?>
<div class="lrow">
<label>Código de trabajador<input name="codigo" id="codigo" value="<?= h($_POST['codigo'] ?? '') ?>" inputmode="numeric" autocomplete="off" required<?= $reintento ? '' : ' autofocus' ?>><b id="nomusu" class="nomusu" aria-live="polite"></b></label>
<script>
// En escriure el codi: surt el nom del treballador (només en aparells autoritzats), 21/11/2026
(function () {
  var c = document.getElementById('codigo'), n = document.getElementById('nomusu'), t = null;
  function mira() { var v = c.value.trim(); if (!v) { n.textContent = ''; return; }
    fetch('entrar.php?e=<?= h(rawurlencode($slug)) ?>&nomusu=' + encodeURIComponent(v), { credentials: 'same-origin' }).then(function (r) { return r.json(); })
      .then(function (d) { if (c.value.trim() === v) n.textContent = d.n || ''; }).catch(function () {}); }
  c.addEventListener('input', function () { clearTimeout(t); t = setTimeout(mira, 250); });
  c.addEventListener('change', mira);
  setInterval(function () { if (c.value.trim() !== (c.dataset.vist || '')) { c.dataset.vist = c.value.trim(); mira(); } }, 400);   // també quan s'escriu amb el teclat de la pantalla
})();
</script>
<?php if (count($tiendas) === 1): ?>
<input type="hidden" name="tienda" value="<?= (int)$tiendas[0]['id'] ?>">
<?php elseif ($tFixa): ?>
<input type="hidden" name="tienda" value="<?= (int)$tFixa['id'] ?>">
<?php elseif ($tiendas): ?>
<label>Tienda<select name="tienda" required><?php foreach ($tiendas as $t) echo '<option value="' . (int)$t['id'] . '"' . ((int)$t['id'] === $tSel ? ' selected' : '') . '>' . h($t['nombre']) . ' (' . (int)$t['codigo'] . ')</option>'; ?></select></label>
<?php endif; ?>
<label>Contraseña<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="clave" value="" required<?= $reintento ? ' autofocus' : '' ?>></label>
<button>Entrar</button>
</div>
<?php if ($grid): ?>
<?php $totesDeps = $deps + $altresDeps; asort($totesDeps, SORT_NATURAL | SORT_FLAG_CASE); ?>
<div class="depsfoot"><button type="button" id="btotes" class="sec">👥 Todas</button></div>
</div></div>
<div class="totespop" id="totespop" hidden><div class="tpbox"><div class="tptit"><b>Todas las dependientas de la empresa</b><button type="button" id="tptanca" class="sec">✕ Cerrar</button></div>
  <div class="tplist"><?php foreach ($totesDeps as $c => $n) echo '<button type="button" class="dep" data-c="' . h($c) . '"><span class="ic" aria-hidden="true">👤</span>' . h($n) . (isset($deps[$c]) ? '' : ' <small class="mut">otra tienda</small>') . '</button>'; ?></div></div></div>
<script>
// Tocar una dependenta (aquí o a «Todas»): el seu codi queda posat i es demana la contrasenya
(function () {
  var pop = document.getElementById('totespop');
  // el teclat numèric va a la dreta, a sota de Todas / Entrar (esbós de l'usuari)
  document.addEventListener('DOMContentLoaded', function () { var k = document.getElementById('entPin'), d = document.querySelector('.entdreta'); if (k && d) d.appendChild(k); });
  function tria(c) { var i = document.getElementById('codigo'), p = document.querySelector('input[name=clave]'); if (!i) return; i.value = c; i.dispatchEvent(new Event('input', { bubbles: true }));
    document.querySelectorAll('.dep').forEach(function (b) { b.classList.toggle('on', b.dataset.c === c); }); if (pop) pop.hidden = true; if (p) { p.value = ''; p.focus(); } }
  document.querySelectorAll('.dep').forEach(function (b) { b.addEventListener('click', function () { tria(b.dataset.c); }); });
  document.getElementById('btotes').addEventListener('click', function () { pop.hidden = false; });
  document.getElementById('tptanca').addEventListener('click', function () { pop.hidden = true; });
  pop.addEventListener('click', function (e) { if (e.target === pop) pop.hidden = true; });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) pop.hidden = true; });
})();
</script>
<?php endif; ?>
<p class="mut" style="text-align:center;font-size:13px;margin:12px 0 0"><?php if (!empty($tFixa) && count($tiendas) > 1): ?><a href="entrar.php?e=<?= h(rawurlencode($slug)) ?>&amp;botiga=1">Cambiar tienda</a> · <?php endif; ?><a href="entrar.php?otra=1">Otra empresa</a> · Versión <?= h(VERSION) ?></p></form>
<script>
// 2.49: Tienda / Visor. En mode Visor el botó d'entrar porta a triar el terminal; si aquest aparell ja feia de visor, enllaç directe al darrer.
(function () {
  var m = document.getElementById('modo'); if (!m) return;
  var av = document.getElementById('visAv'), bt = document.querySelector('form.card button:not([type])');
  function pon(v) {
    m.value = v; document.querySelectorAll('.entmode').forEach(function (b) { b.classList.toggle('on', b.dataset.m === v); });
    av.hidden = v !== 'visor'; if (bt) bt.textContent = v === 'visor' ? 'Elegir terminal ›' : 'Entrar';
  }
  document.querySelectorAll('.entmode').forEach(function (b) { b.addEventListener('click', function () { pon(b.dataset.m); }); });
  try {
    var u = JSON.parse(localStorage.getItem('tpv_visor_ult') || 'null');
    if (u && /^visor\.php\?k=[0-9a-f]{24}/.test(u.u)) { var a = document.getElementById('visUltA'); a.href = u.u; a.textContent = '▶ Abrir el último visor: ' + (u.n || 'terminal'); document.getElementById('visUlt').hidden = false; }
  } catch (e) {}
  pon(m.value);
})();
</script>
<?php if (freno_bloqueado('login')): ?>
<form method="post" action="entrar.php?e=<?= h(rawurlencode($slug)) ?>" class="card" style="margin-top:12px"><h2 style="margin:0 0 6px">🔒 Entrada bloqueada</h2>
<p>Ha habido demasiados intentos fallidos. Se desbloquea sola 15 minutos después del último fallo, o ahora con la llave maestra:</p>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="e" value="<?= h($slug) ?>"><input type="hidden" name="desbloquear" value="1">
<div class="lrow"><label>Llave maestra<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="maestra" inputmode="numeric" required autofocus></label>
<button>🔓 Desbloquear</button></div></form>
<?php endif; ?>
<div class="pin-k ent-pin" id="entPin"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="del" class="sec">⌫ Borrar</button><button type="button" data-k="0">0</button><button type="button" data-k="ok" class="okk">Aceptar ⏎</button></div>
<script>
// Teclado numérico del trabajador: escribe en la última casilla tocada (código, contraseña o llave maestra).
// Aceptar pasa a la casilla siguiente; en la última, entra.
(function () {
  const sel = 'input[name=codigo],input[name=clave],input[name=maestra]';
  let campo = document.querySelector('[autofocus]') || document.querySelector(sel);
  document.addEventListener('focusin', e => { if (e.target.matches(sel)) campo = e.target; });
  document.getElementById('entPin').addEventListener('pointerdown', e => {
    const b = e.target.closest('button'); if (!b || !campo) return; e.preventDefault();
    const k = b.dataset.k;
    if (k === 'del') campo.value = campo.value.slice(0, -1);
    else if (k === 'ok') {
      const l = [...campo.form.querySelectorAll(sel)], i = l.indexOf(campo);
      if (campo.value === '') { campo.focus(); return; }
      if (i >= 0 && i < l.length - 1) { campo = l[i + 1]; campo.focus(); return; }
      campo.form.requestSubmit ? campo.form.requestSubmit() : campo.form.submit(); return;
    } else campo.value += k;
    campo.focus({preventScroll: true});
  });
})();
</script>
<?php endif; ?>
<script src="assets/pwd.js"></script><script src="assets/android.js?v=1.69"></script><script>(function () { const a = document.querySelector('[name="maestra"]') || document.querySelector("[autofocus]"); if (a) a.focus(); })();</script></body></html>
