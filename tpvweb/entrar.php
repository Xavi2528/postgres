<?php
// Entrada (multiempresa). La regla del .htaccess lleva /<nombre> a entrar.php?e=<nombre>, donde <nombre> es:
//  - el de la base de una tienda (p. ej. /rie001): la empresa y la tienda ya se saben, solo se pide código y contraseña;
//  - o el de una empresa (p. ej. /cangirabent): se pide código, tienda y contraseña.
// Sin nombre (localhost/tpvweb) no se entra en ninguna caja: se pide la empresa o tienda, o crear una nueva.
require __DIR__ . '/inc/app.php';
if (!es_multi()) { header('Location: login.php'); exit; }
require_once __DIR__ . '/inc/central.php';

$slug = strtolower(trim((string)($_GET['e'] ?? $_POST['e'] ?? '')));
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
        $acc = central_entrar((int)$emp['id'], $codigo, $tid, $clave);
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
                'responsable' => (int)$u['responsable'], 'central_chk' => time()];
            exc('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?', [(int)$u['id']]);
            central_log('entrar', $u['codigo'] . ' ' . $u['nombre'] . (!empty($acc['mestra']) ? ' (llave maestra)' : ''), (int)$emp['id'], (int)$u['id'], (int)$t['id']);
            $ck = ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'];
            setcookie('tpv_ult', $slug, $ck);                         // la próxima vez sale escrito en la entrada sin nombre
            setcookie($ckTienda, (string)(int)$t['id'], $ck);         // y la tienda sale ya elegida
            header('Location: caja.php'); exit;
        }
        freno_fallo('login'); usleep(600000);
        central_log('entrar_fallo', mb_substr($codigo, 0, 20), (int)$emp['id'], null, $tid ?: null);
        $err = 'Código, tienda o contraseña incorrectos.';
    }
}
$tSel = (int)($_POST['tienda'] ?? ($ckTienda !== '' ? ($_COOKIE[$ckTienda] ?? 0) : 0));
$reintento = $err !== '' && trim((string)($_POST['codigo'] ?? '')) !== '';   // clave equivocada: el cuadro de la clave sale vacío y con el cursor
$ult = (string)($_COOKIE['tpv_ult'] ?? ''); if (!preg_match('/^[a-z0-9_-]{2,64}$/', $ult)) $ult = '';
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<base href="<?= h($base) ?>">
<title><?= h($emp['nombre'] ?? 'tpvweb') ?></title><link rel="stylesheet" href="assets/style.css?v=<?= h(rawurlencode(VERSION)) ?>">
<link rel="manifest" href="manifest.webmanifest"><meta name="theme-color" content="#8a5a1f"><link rel="icon" href="assets/icon-192.png">
<script>if (window.top === window) location.replace(<?= json_encode($base . 'tpv.html?p=' . rawurlencode('entrar.php?e=' . $slug)) ?>);
// Pantalla completa al primer toque, como el resto del TPV (el navegador exige un toque para permitirla)
document.addEventListener('pointerdown', () => { const t = window.top.document; if (!t.fullscreenElement && t.documentElement.requestFullscreen) t.documentElement.requestFullscreen({navigationUI: 'hide'}).catch(() => {}); });</script>
</head><body class="login">
<?php if (!$emp): ?>
<form method="get" action="entrar.php" class="card"><h1>tpvweb</h1>
<?php if ($err) echo '<p class="aviso" role="alert">⚠️ ' . h($err) . '</p>'; ?>
<label>Empresa o tienda (p. ej. rie001)<input name="e" value="<?= h($slug !== '' ? $slug : $ult) ?>" autocomplete="organization" autocapitalize="none" required autofocus></label>
<button>Continuar</button>
<p style="text-align:center;margin:14px 0 0"><a href="multi.php">¿Empresa nueva? Crear una</a></p>
<p class="mut" style="text-align:center;font-size:13px;margin:12px 0 0">Versión <?= h(VERSION) ?></p></form>
<?php else: ?>
<form method="post" action="entrar.php?e=<?= h(rawurlencode($slug)) ?>" class="card"><h1><?= h($emp['nombre']) ?></h1>
<?php if ($fija) echo '<p style="margin:-6px 0 6px"><b>' . h($fija['nombre']) . '</b> <span class="mut">(' . h($fija['db_nombre']) . ')</span></p>'; ?>
<?php if ($err) echo '<p class="aviso" role="alert">⚠️ ' . h($err) . '</p>'; if ($okDesb) echo '<p class="okmsg" role="status"><b>✔ ' . h($okDesb) . '</b></p>'; ?>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="e" value="<?= h($slug) ?>">
<?php if (count($tiendas) === 1 && !$fija) echo '<p style="margin:4px 0">Tienda: <b>' . h($tiendas[0]['nombre']) . '</b></p>'; elseif (!$tiendas) echo '<p class="err">Esta empresa aún no tiene ninguna tienda activa.</p>'; ?>
<div class="lrow">
<label>Código de trabajador<input name="codigo" value="<?= h($_POST['codigo'] ?? '') ?>" inputmode="numeric" autocomplete="off" required<?= $reintento ? '' : ' autofocus' ?>></label>
<?php if (count($tiendas) === 1): ?>
<input type="hidden" name="tienda" value="<?= (int)$tiendas[0]['id'] ?>">
<?php elseif ($tiendas): ?>
<label>Tienda<select name="tienda" required><?php foreach ($tiendas as $t) echo '<option value="' . (int)$t['id'] . '"' . ((int)$t['id'] === $tSel ? ' selected' : '') . '>' . h($t['nombre']) . ' (' . (int)$t['codigo'] . ')</option>'; ?></select></label>
<?php endif; ?>
<label>Contraseña<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="clave" value="" required<?= $reintento ? ' autofocus' : '' ?>></label>
<button>Entrar</button>
</div>
<p class="mut" style="text-align:center;font-size:13px;margin:12px 0 0"><a href="entrar.php">Otra empresa o tienda</a> · Versión <?= h(VERSION) ?></p></form>
<?php if (freno_bloqueado('login')): ?>
<form method="post" action="entrar.php?e=<?= h(rawurlencode($slug)) ?>" class="card" style="margin-top:12px"><h2 style="margin:0 0 6px">🔒 Entrada bloqueada</h2>
<p>Ha habido demasiados intentos fallidos. Se desbloquea sola 15 minutos después del último fallo, o ahora con la llave maestra:</p>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="e" value="<?= h($slug) ?>"><input type="hidden" name="desbloquear" value="1">
<div class="lrow"><label>Llave maestra<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="maestra" inputmode="numeric" required autofocus></label>
<button>🔓 Desbloquear</button></div></form>
<?php endif; ?>
<?php endif; ?>
<script src="assets/pwd.js"></script><script>(function () { const a = document.querySelector('[name="maestra"]') || document.querySelector("[autofocus]"); if (a) a.focus(); })();</script></body></html>
