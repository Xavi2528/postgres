<?php
// Entrada a l'Oficina. De moment, amb la mateixa clau que el TPV (més endavant, amb els usuaris de la central).
require __DIR__ . '/inc/app.php';
$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    if (freno_bloqueado()) { usleep(600000); http_response_code(429); $err = 'Massa intents. Espera 15 minuts.'; }
    elseif (clave_ok((string)($_POST['clave'] ?? ''))) {
        freno_ok(); session_regenerate_id(true);
        $_SESSION = ['ok' => 1, 'vist' => time(), 'usuari' => mb_substr(trim((string)($_POST['usuari'] ?? '')), 0, 20), 'emp' => (string)cfg('empresa')];
        header('Location: index.php'); exit;
    } else { freno_fallo(); usleep(600000); $err = 'Clau incorrecta.'; }
}
?><!doctype html><html lang="ca" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Oficina - fleca360</title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>"><?= ERP_APP_HEAD ?></head>
<body class="entrar"><form method="post" class="caixa" autocomplete="off">
<h1>Oficina</h1>
<?php if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<label>Usuari<input name="usuari" value="<?= h($_POST['usuari'] ?? '') ?>" maxlength="20" autofocus></label>
<label>Clau<input name="clave" type="password" required<?= $err ? ' autofocus' : '' ?>></label>
<button>Entrar</button>
<p class="mut"><a href="../">← Portada</a> · v<?= h(ERP_VERSION) ?></p>
</form><script src="assets/erp.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script></body></html>
