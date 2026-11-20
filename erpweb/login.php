<?php
// Entrada a l'Oficina. De moment, amb la mateixa clau que el TPV (més endavant, amb els usuaris de la central).
require __DIR__ . '/inc/app.php';
$err = '';
$terms = terminals(true);                                               // terminal d'aquest ordinador (es recorda en aquest navegador); no les caixes de botiga
$termTriat = (int)($_POST['term'] ?? ($_COOKIE['erp_term'] ?? 0)); if ($terms && !isset($terms[$termTriat])) $termTriat = (int)array_key_first($terms);
$posaTerm = function () use ($terms, $termTriat) { if (!$terms) return; $_SESSION['term'] = $termTriat;
    $tr = terminal_actual(); if ($tr && (int)($tr['em_pan'] ?? 0) > 0) { $_SESSION['obrador'] = 1; try { if (in_array((int)date('Y'), anys_empresa(empresa_actual()), true)) $_SESSION['any'] = (int)date('Y'); } catch (Throwable $e) {} } setcookie('erp_term', (string)$termTriat, ['expires' => time() + 3 * 365 * 86400, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']); };
$okDesb = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['desbloquear'])) {   // entrada bloquejada: es treu amb la llave mestra (fre propi)
    csrf_check();
    if (!freno_bloqueado('mestra') && es_maestra((string)($_POST['maestra'] ?? ''))) { freno_ok('mestra'); freno_ok(); $okDesb = 'Entrada desbloquejada. Ja pots entrar.'; }
    else { if (!freno_bloqueado('mestra')) freno_fallo('mestra'); usleep(600000); $err = freno_bloqueado('mestra') ? 'Massa intents amb la llave mestra. Espera 15 minuts.' : 'Llave mestra incorrecta.'; }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    if (freno_bloqueado()) { usleep(600000); http_response_code(429); $err = 'Massa intents. Espera 15 minuts.'; }
    elseif (es_maestra((string)($_POST['clave'] ?? ''))) {
        // Llave maestra: entra amb el treballador escrit (si existeix) i sense límits de permisos
        $us = trim((string)($_POST['usuari'] ?? '')); $tm = null;
        try { if ($us !== '') $tm = ctype_digit($us) ? q1('SELECT g_cod, g_des FROM trabajo WHERE g_cod = ?', [(int)$us]) : q1('SELECT g_cod, g_des FROM trabajo WHERE UPPER(TRIM(g_des)) = UPPER(?) ORDER BY g_cod LIMIT 1', [$us]); } catch (Throwable $e) {}
        freno_ok(); session_regenerate_id(true);
        $_SESSION = ['ok' => 1, 'vist' => time(), 'usuari' => mb_substr($tm ? (string)$tm['g_des'] : ($us !== '' ? $us : 'Mestra'), 0, 20), 'emp' => (string)cfg('empresa'), 'nega' => []] + ($tm ? ['treb' => (int)$tm['g_cod']] : []);
        $posaTerm(); header('Location: index.php'); exit;
    } elseif ($tr = treballador_ok((string)($_POST['usuari'] ?? ''), (string)($_POST['clave'] ?? ''))) {
        // Treballador (com FACWIN): el seu nom, el seu semàfor de permisos i el seu correu
        freno_ok(); session_regenerate_id(true);
        $_SESSION = ['ok' => 1, 'vist' => time(), 'usuari' => (string)$tr['g_des'], 'treb' => (int)$tr['g_cod'], 'emp' => (string)cfg('empresa'),
                     'nega' => pagines_negades((string)($tr['g_ac'] ?? ''))];
        $posaTerm(); header('Location: index.php'); exit;
    } elseif (clave_ok((string)($_POST['clave'] ?? ''))) {
        // Clau general (la del TPV): responsable, sense límits
        freno_ok(); session_regenerate_id(true);
        $_SESSION = ['ok' => 1, 'vist' => time(), 'usuari' => mb_substr(trim((string)($_POST['usuari'] ?? '')), 0, 20), 'emp' => (string)cfg('empresa'), 'nega' => []];
        $posaTerm(); header('Location: index.php'); exit;
    } else { freno_fallo(); usleep(600000); $err = 'Usuari o clau incorrectes.'; }
}
?><!doctype html><html lang="ca" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Oficina - fleca360</title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>"><?= ERP_APP_HEAD ?></head>
<body class="entrar"><form method="post" class="caixa" autocomplete="off">
<h1>Oficina</h1>
<?php if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<label>Usuari<input name="usuari" value="<?= h($_POST['usuari'] ?? '') ?>" maxlength="25" autofocus placeholder="codi o nom del treballador" autocomplete="username"></label>
<label>Clau<input name="clave" type="password" required<?= $err ? ' autofocus' : '' ?>></label>
<?php if ($terms): ?><label>Terminal<select name="term"><?php foreach ($terms as $k => $v) echo '<option value="' . $k . '"' . ($k === $termTriat ? ' selected' : '') . '>' . $k . ' - ' . h($v) . '</option>'; ?></select></label><?php endif; ?>
<button>Entrar</button>
<p class="mut"><a href="../">← Portada</a> · v<?= h(ERP_VERSION) ?></p>
</form>
<?php if ($okDesb) echo '<p class="okmsg" role="status" style="text-align:center"><b>✔ ' . h($okDesb) . '</b></p>'; ?>
<?php if (freno_bloqueado()): ?>
<form method="post" class="caixa" autocomplete="off" style="margin-top:12px"><h2>🔒 Entrada bloquejada</h2>
<p>Massa intents fallits. Es desbloqueja sola 15 minuts després de l'últim error, o ara amb la llave mestra:</p>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="desbloquear" value="1">
<label>Llave mestra<input name="maestra" type="password" inputmode="numeric" autocomplete="off" required></label>
<button>🔓 Desbloquejar</button></form>
<?php endif; ?><script src="assets/erp.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script></body></html>
