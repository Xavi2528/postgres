<?php
require __DIR__ . '/inc/app.php';
if (isset($_GET['salir'])) { if (!empty($_SESSION['ok'])) { registre_tpv('sortir'); actiu_tpv_treure(); } $_SESSION = []; session_destroy(); header('Location: login.php'); exit; }
if (es_multi()) { header('Location: entrar.php'); exit; }   // multiempresa: sin nombre no se entra; entrar.php pide la empresa o la tienda
$err = ''; $okDesb = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['desbloquear'])) {      // entrada bloqueada: se quita con la llave maestra
    csrf_check();
    if (desbloquear_maestra((string)($_POST['maestra'] ?? ''))) $okDesb = 'Entrada desbloqueada. Ya puedes entrar.';
    else $err = freno_bloqueado('maestra') ? 'Demasiados intentos con la llave maestra. Espera 15 minutos.' : 'Llave maestra incorrecta.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (freno_bloqueado('login')) { usleep(600000); http_response_code(429); $err = 'Demasiados intentos. Espera 15 minutos.'; goto vista; }
    $pw = (string)cfg('admin_password'); $in = (string)($_POST['clave'] ?? '');
    $ok = str_starts_with($pw, '$2y$') || str_starts_with($pw, '$argon') ? password_verify($in, $pw) : hash_equals($pw, $in);
    if (es_maestra($in)) $ok = true;
    if ($ok && config_insegura() && !es_local()) { http_response_code(403); $err = 'La web está bloqueada desde fuera del servidor hasta que se arregle config.php: ' . implode(' ', config_insegura()); goto vista; }
    if ($ok && $pw !== '' && !str_starts_with($pw, 'CAMBIA_')) {
        freno_ok('login'); session_regenerate_id(true); $_SESSION['ok'] = 1; header('Location: caja.php'); exit;
    }
    freno_fallo('login'); usleep(600000);
    $err = str_starts_with($pw, 'CAMBIA_') ? 'Primero cambia admin_password en config.php.' : 'Clave incorrecta.';
}
vista:
?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Entrar</title><link rel="stylesheet" href="assets/style.css?v=<?= h(rawurlencode(VERSION)) ?>"><?= APP_HEAD ?></head><body class="login">
<a href="../adeu.php?l=es" target="_top" style="position:fixed;top:8px;right:8px;z-index:60;font:700 18px system-ui;padding:8px 16px;text-decoration:none;background:#ffd6d1;color:#000;border:2px solid #b3261e;border-radius:10px">🚪 Salir</a>
<form method="post" class="card"><h1><?= h(cfg('nombre')) ?></h1>
<?php if ($err) echo '<p class="aviso" role="alert">⚠️ ' . h($err) . '</p>'; if ($okDesb) echo '<p class="okmsg" role="status"><b>✔ ' . h($okDesb) . '</b></p>';
if (!is_file(__DIR__ . '/config.local.php') && !is_file(__DIR__ . '/data/instalado.lock') && is_file(__DIR__ . '/install.php')) echo '<p class="err">Este TPV aún no está instalado: <a href="install.php">INSTALAR</a></p>'; ?>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="lrow"><label>Clave<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="clave" value=""<?= freno_bloqueado('login') ? '' : ' autofocus' ?>></label><button>Entrar</button></div><p class="mut" style="text-align:center;font-size:13px;margin:12px 0 0">Versión <?= h(VERSION) ?></p></form>
<?php if (freno_bloqueado('login')): ?>
<form method="post" class="card" style="margin-top:12px"><h2 style="margin:0 0 6px">🔒 Entrada bloqueada</h2>
<p>Ha habido demasiados intentos fallidos. Se desbloquea sola 15 minutos después del último fallo, o ahora con la llave maestra:</p>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="desbloquear" value="1">
<div class="lrow"><label>Llave maestra<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="maestra" inputmode="numeric" required autofocus></label>
<button>🔓 Desbloquear</button></div></form>
<?php endif; ?><script src="assets/pwd.js"></script><script src="assets/android.js?v=1.71"></script></body></html>
