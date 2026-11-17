<?php
// Entrada a l'Oficina. De moment, amb la mateixa clau que el TPV (més endavant, amb els usuaris de la central).
require __DIR__ . '/inc/app.php';
$err = '';
$terms = terminals();                                                   // terminal d'aquest ordinador (es recorda en aquest navegador)
$termTriat = (int)($_POST['term'] ?? ($_COOKIE['erp_term'] ?? 0)); if ($terms && !isset($terms[$termTriat])) $termTriat = (int)array_key_first($terms);
$posaTerm = function () use ($terms, $termTriat) { if (!$terms) return; $_SESSION['term'] = $termTriat;
    $tr = terminal_actual(); if ($tr && (int)($tr['em_pan'] ?? 0) > 0) { $_SESSION['obrador'] = 1; try { if (in_array((int)date('Y'), anys_empresa(empresa_actual()), true)) $_SESSION['any'] = (int)date('Y'); } catch (Throwable $e) {} } setcookie('erp_term', (string)$termTriat, ['expires' => time() + 3 * 365 * 86400, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']); };
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    if (freno_bloqueado()) { usleep(600000); http_response_code(429); $err = 'Massa intents. Espera 15 minuts.'; }
    elseif ($tr = treballador_ok((string)($_POST['usuari'] ?? ''), (string)($_POST['clave'] ?? ''))) {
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
</form><script src="assets/erp.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script></body></html>
