<?php
// Funcions > FABRICACIÓ i COMPRES (24/11/2026, demanat per l'usuari): les MATEIXES pantalles que l'Obrador de l'Oficina
// (erpweb/obfab.php i erpweb/obcompra.php), obertes des de la caixa amb la botiga i el caixer, sense tornar a entrar.
// PONT: es signa (HMAC amb la clau del TPV, admin_password, que també llegeix l'Oficina) la botiga, el caixer, la base de l'empresa i l'hora;
// erpweb/pont.php ho comprova (2 minuts) i obre una sessió de BOTIGA que només pot entrar en aquestes pantalles. En sortir, torna aquí (Funcions).
// Només per a botigues DIRECTES amb l'Oficina (treballen a la base de l'empresa).
require __DIR__ . '/inc/app.php'; require_login();
$a = in_array($_GET['a'] ?? '', ['fab', 'com', 'rec', 'llis'], true) ? (string)$_GET['a'] : '';
if ($a === '') { header('Location: funciones.php'); exit; }
if (!puede(35)) { header('Location: funciones.php?no=35'); exit; }
$err = '';
$B = base_empresa();
if (!directa_oficina() || $B === '') $err = "Aquesta botiga no treballa directament amb l'Oficina: la fabricació i les compres es fan des de l'Oficina.";
elseif (($tie = (int)($_SESSION['tienda_cod'] ?? 0)) < 1) $err = 'No se sap quina botiga és aquesta caixa.';
else {
    $caj = (int)($_SESSION['func_caj'] ?? ($_SESSION['caj'] ?? 0));
    $nom = ''; try { $nom = (string)(q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [$caj])['g_des'] ?? ''); } catch (Throwable $e) {}
    $dades = json_encode(['a' => $a, 't' => $tie, 'c' => $caj, 'n' => mb_substr(trim($nom), 0, 20), 'b' => $B, 'ts' => time(), 'r' => bin2hex(random_bytes(6))], JSON_UNESCAPED_UNICODE);
    $d = rtrim(strtr(base64_encode($dades), '+/', '-_'), '=');
    $s = hash_hmac('sha256', $d, 'fleca360-pont|' . (string)cfg('admin_password'));
    header('Location: ../erpweb/pont.php?d=' . $d . '&s=' . $s); exit;
}
head(['fab' => 'Fabricació', 'com' => 'Compres'][$a] ?? 'Regularitzar stock', 'funciones.php', true, true);
echo '<p class="err" style="margin:30px auto;max-width:560px;font-size:20px;text-align:center">' . h($err) . '</p><p style="text-align:center"><a class="btn" href="funciones.php" style="font-size:20px;padding:10px 24px">SORTIR</a></p>';
foot();
