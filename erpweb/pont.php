<?php
// PONT des del TPV (tpvweb/oficina.php), 24/11/2026: la caixa obre FABRICACIÓ o COMPRES (les pantalles de l'Obrador) amb la seva botiga.
//   Entrada: ?d=dades (base64url JSON: a, t botiga, c caixer, n nom, b base, ts) & s=HMAC-SHA256 amb la clau del TPV (admin_password).
//   Es comprova la signatura, que no tingui més de 2 minuts, que la base sigui la d'aquesta Oficina i que la botiga existeixi.
//   Sessió de BOTIGA: només les pantalles BOTIGA_PERMESES (inc/botiga_pont.php); en sortir (?sortir) es tanca i es torna al TPV.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/botiga_pont.php';
if (isset($_GET['sortir'])) {
    if (!empty($_SESSION['botiga'])) registre('botiga_sortir', 'Botiga ' . (int)$_SESSION['botiga']);
    $_SESSION = []; session_regenerate_id(true);
    header('Location: ../tpvweb/funciones.php'); exit;
}
$no = function (string $m) { http_response_code(403); echo '<!doctype html><meta charset="utf-8"><title>fleca360</title><body style="font:18px system-ui;padding:40px;text-align:center"><p>' . h($m) . '</p><p><a href="../tpvweb/funciones.php">⬅ Caixa</a></p>'; exit; };
global $TPVCFG;
$d = (string)($_GET['d'] ?? ''); $s = (string)($_GET['s'] ?? '');
$clau = (string)($TPVCFG['admin_password'] ?? '');
if ($clau === '' || $d === '' || !preg_match('/^[a-f0-9]{64}$/', $s) || !hash_equals(hash_hmac('sha256', $d, 'fleca360-pont|' . $clau), $s)) $no('Enllaç no vàlid. Torna-ho a obrir des de la caixa.');
$x = json_decode((string)base64_decode(strtr($d, '-_', '+/')), true);
if (!is_array($x) || !in_array($x['a'] ?? '', ['fab', 'com', 'rec', 'llis'], true)) $no('Enllaç no vàlid. Torna-ho a obrir des de la caixa.');   // des de la caixa: Fabricació i Compres
if (abs(time() - (int)($x['ts'] ?? 0)) > 120) $no("L'enllaç ha caducat. Torna-ho a obrir des de la caixa.");
if ((string)($x['b'] ?? '') !== (string)cfg('base')) $no("Aquesta Oficina és d'una altra empresa.");
$tie = (int)($x['t'] ?? 0);
$bot = q1('SELECT em_cod, em_nom FROM t49ten WHERE em_cod = ?', [$tie]); if (!$bot) $no('Aquesta botiga no és a la fitxa de Botigues de l\'Oficina.');
if (empw_ara() !== '') empw_galeta(empw_ara());   // 2.623: la signatura és bona: aquest aparell és d'aquesta empresa
session_regenerate_id(true);
if ($x['a'] === 'rec' || $x['a'] === 'llis') {   // 2.825: Regularitzar stock i Fer llista (recompte_fer.php): no obre sessió de l'Oficina, només la del recompte
    $_SESSION['rcf'] = ['treb' => (int)($x['c'] ?? 0), 'nom' => mb_substr(trim((string)($x['n'] ?? '')) ?: 'Botiga ' . $tie, 0, 40), 'pot' => 1, 'caixa' => 1, 'tie' => $tie, 'ult' => time()];
    registre('recompte_entrar', 'Caixa, botiga ' . $tie, $_SESSION['rcf']['nom']); header('Location: recompte_fer.php' . ($x['a'] === 'llis' ? '?ll=' : '?c=1')); exit;
}
$_SESSION = ['ok' => 1, 'vist' => time(), 'usuari' => mb_substr(trim((string)($x['n'] ?? '')) ?: 'Botiga ' . $tie, 0, 20), 'emp' => (string)cfg('empresa'), 'nega' => [],
             'botiga' => $tie, 'botiga_nom' => trim((string)$bot['em_nom']), 'botiga_caj' => (int)($x['c'] ?? 0), 'obrador' => 1];
try { if (in_array((int)date('Y'), anys_empresa(empresa_actual()), true)) $_SESSION['any'] = (int)date('Y'); } catch (Throwable $e) {}
registre('botiga_entrar', 'Botiga ' . $tie . ' · ' . ($x['a'] === 'fab' ? 'Fabricació' : 'Compres'));
header('Location: index.php?p=' . rawurlencode($x['a'] === 'fab' ? 'obfab.php' : 'obcompra.php?t=alb')); exit;
