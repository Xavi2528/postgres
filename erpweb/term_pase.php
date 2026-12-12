<?php
// 2.411 (05/12/2026): LLAVE, PASE I HUELLA del programa fleca360 (1.16). Vegeu inc/term_clau.php.
//  POST JSON (el programa, des de Python, sense galetes):
//    a=pase   {ter, h, ts, n, th, sig}  → {estat: ok | espera | sense | firma | rebutjat | no}   (th = sha256 del pase que fa el programa)
//    a=renova {ter, ts, n, th, sig}     → {estat: ok | no}
//    a=nova   {ter, clau, h, pc}        → {estat: espera}  (clau nova o terminal d'abans sense clau: l'autoritza l'Oficina)
//  POST JSON a=alta {clau, h, csrf} (la pàgina instal_term.php, amb la galeta de l'aparell, just després de crear el terminal).
//  GET ?t=<pase>&r=<adreça>: el programa obre la web per aquí; es posa la galeta f360_pase i va a r.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/entrada.php';
ent_taules();

// 2.412: ?jo=1 (el programa 1.17, des de la pàgina, amb la galeta de l'aparell): quin terminal fix és aquest ordinador, perquè el programa
// el recordi (terminal.json) si no el va poder desar en instal·lar-se
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['jo'])) {
    $t = null; try { $t = q1('SELECT * FROM terminal WHERE em_disp = ? AND COALESCE(em_fix, 0) = 1 ORDER BY em_ter LIMIT 1', [disp_token()]); } catch (Throwable $e) {}
    if (!$t) json_out(['ter' => 0]);
    $prog = ent_tipus($t); $tie = $prog === 'tpv' ? (int)$t['em_tie'] : null;
    $tn = $tie ? trim((string)(q1('SELECT em_nom FROM t49ten WHERE em_cod = ?', [$tie])['em_nom'] ?? '')) : '';
    json_out(['ter' => (int)$t['em_ter'], 'nom' => trim((string)$t['em_des']), 'prog' => $prog, 'tie' => $tie, 'tie_nom' => $tie ? $tie . ' ' . $tn : '', 'emp' => trim((string)($t['em_emp'] ?? '')), 'clau' => tc_te_clau($t) ? 1 : 0]);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $r = (string)($_GET['r'] ?? '/');
    if (!preg_match('#^/(?![/\\\\])[^\s]*$#', $r)) $r = '/';
    $p = (string)($_GET['t'] ?? '');
    if (preg_match('/^[a-f0-9]{64}$/', $p)) {
        try {
            $t = q1('SELECT em_ter, em_disp FROM terminal WHERE em_pase_h = ? AND em_pase_fins > ? AND COALESCE(em_pase_act, 0) = 0', [hash('sha256', $p), date('Y-m-d H:i:s')]);
            if ($t) {
                ex('UPDATE terminal SET em_pase_act = 1 WHERE em_ter = ?', [(int)$t['em_ter']]);
                setcookie('f360_pase', $p, ['expires' => time() + 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS'])]);
                // 2.694 (l'usuari: «el programa se pierde con los terminales»): el programa (amb la seva llave) diu quin terminal és; la galeta de
                // l'aparell es torna a posar cada vegada, i així la pàgina no el pot perdre encara que s'esborri o canviï la galeta
                if (preg_match('/^[a-f0-9]{32}$/', (string)$t['em_disp'])) {
                    setcookie('tpv_disp', (string)$t['em_disp'], ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS'])]);
                    $_COOKIE['tpv_disp'] = (string)$t['em_disp'];
                }
            }
        } catch (Throwable $e) { error_log('erpweb term_pase GET: ' . $e->getMessage()); }
    }
    header('Cache-Control: no-store');
    header('Location: ' . $r); exit;
}

$in = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in)) json_out(['estat' => 'no', 'error' => 'petició'], 400);
$a = (string)($in['a'] ?? '');

// ---- La pàgina d'instal·lar dona d'alta la clau de l'ordinador (amb la galeta de l'aparell i la sessió)
if ($a === 'alta') {
    if (!hash_equals(csrf(), (string)($in['csrf'] ?? ''))) json_out(['error' => 'csrf'], 403);
    $clau = strtolower((string)($in['clau'] ?? '')); $hue = tc_huella_json($in['h'] ?? null);
    if (!preg_match('/^[a-f0-9]{64}$/', $clau) || $hue === '') json_out(['error' => 'Clau o huella no vàlides.'], 400);
    $t = q1('SELECT * FROM terminal WHERE em_disp = ? AND COALESCE(em_fix, 0) = 1 ORDER BY em_ter LIMIT 1', [disp_token()]);
    if (!$t) json_out(['error' => 'Aquest ordinador no és cap terminal.'], 404);
    if (tc_te_clau($t)) json_out(['error' => 'Aquest terminal ja té llave.'], 409);
    if (strtotime((string)($t['em_fixat'] ?? '')) < time() - TC_ALTA_SEG) json_out(['error' => 'Massa tard: torna a instal·lar el terminal.'], 409);
    ex('UPDATE terminal SET em_pclau = ?, em_huella = ?, em_nomesprog = 1 WHERE em_ter = ?', [$clau, $hue, (int)$t['em_ter']]);   // 2.413: des d'ara, només amb el programa
    registre('terminal_clau', 'terminal ' . (int)$t['em_ter'] . ' · llave de l\'ordinador ' . trim((string)($t['em_pc'] ?? '')));
    json_out(['ok' => 1, 'ter' => (int)$t['em_ter']]);
}

$ter = (int)($in['ter'] ?? 0);
$t = $ter > 0 ? q1('SELECT * FROM terminal WHERE em_ter = ? AND COALESCE(em_fix, 0) = 1', [$ter]) : null;
if (!$t) json_out(['estat' => 'no']);   // aquest terminal ja no és del programa (esborrat a l'Oficina)
$pc = mb_substr(trim((string)preg_replace('/[^\w .-]/u', '', (string)($in['pc'] ?? ''))), 0, 40);

// ---- Clau nova (o terminal d'abans de la 1.16): ho ha d'autoritzar l'Oficina
if ($a === 'nova') {
    $clau = strtolower((string)($in['clau'] ?? '')); $hue = tc_huella_json($in['h'] ?? null);
    if (!preg_match('/^[a-f0-9]{64}$/', $clau) || $hue === '') json_out(['estat' => 'no'], 400);
    if (freno_bloqueado('tclau')) json_out(['estat' => 'no', 'error' => 'massa intents'], 429);
    freno_fallo('tclau');   // compta les peticions (fre per IP)
    tc_demanar($t, $hue, $clau, $pc);
    registre('terminal_clau_demanada', 'terminal ' . $ter . ' · ordinador ' . $pc);
    json_out(['estat' => 'espera']);
}

if ($a !== 'pase' && $a !== 'renova') json_out(['estat' => 'no'], 400);
// sense clau al servidor: el programa en demana l'alta (a=nova) i mentrestant entra com abans
if (!tc_te_clau($t)) json_out(['estat' => 'sense']);
$ts = (int)($in['ts'] ?? 0); $n = (string)($in['n'] ?? ''); $th = strtolower((string)($in['th'] ?? '')); $sig = strtolower((string)($in['sig'] ?? ''));
if (abs(time() - $ts) > TC_MARGE_SEG) json_out(['estat' => 'rellotge', 'ara' => time()]);
if (!preg_match('/^[a-f0-9]{16,64}$/', $n) || !preg_match('/^[a-f0-9]{64}$/', $th)) json_out(['estat' => 'no'], 400);

if ($a === 'renova') {
    if (!hash_equals(tc_firma((string)$t['em_pclau'], "renova|$ter|$ts|$n|$th"), $sig)) json_out(['estat' => 'firma']);
    if (!hash_equals((string)($t['em_pase_h'] ?? ''), $th)) json_out(['estat' => 'no']);
    ex('UPDATE terminal SET em_pase_fins = ?, em_ult = ? WHERE em_ter = ?', [date('Y-m-d H:i:s', time() + TC_PASE_SEG), date('Y-m-d H:i:s'), $ter]);
    json_out(['estat' => 'ok']);
}

// ---- a=pase
$hue = tc_huella_json($in['h'] ?? null);
$h = is_array($in['h'] ?? null) ? $in['h'] : [];
$msg = "pase|$ter|$ts|$n|$th|" . strtolower((string)($h['mg'] ?? '')) . '|' . strtolower((string)($h['vol'] ?? '')) . '|' . strtolower((string)($h['mac'] ?? ''));
if (!hash_equals(tc_firma((string)$t['em_pclau'], $msg), $sig)) {
    // la clau no lliga (ordinador copiat, clau perduda): si l'Oficina l'ha rebutjat, es diu
    $s = q1("SELECT estat FROM terminal_sol WHERE tipus = 'HUE' AND ter_vol = ? ORDER BY id DESC LIMIT 1", [$ter]);
    $rebutjat = $s && $s['estat'] === 'R' && strtotime((string)$s['resolt']) > time() - 900;   // l'Oficina ha dit No fa poc
    json_out(['estat' => $s && $s['estat'] === 'P' ? 'espera' : ($rebutjat ? 'rebutjat' : 'firma')]);
}
if ($hue === '' || !tc_huella_igual((string)$t['em_huella'], $hue)) {
    $s = q1("SELECT * FROM terminal_sol WHERE tipus = 'HUE' AND ter_vol = ? ORDER BY id DESC LIMIT 1", [$ter]);
    if ($s && $s['estat'] === 'R' && (string)$s['hue'] === $hue) json_out(['estat' => 'rebutjat']);
    if (!($s && $s['estat'] === 'P' && (string)$s['hue'] === $hue)) {
        tc_demanar($t, $hue, '', $pc);
        registre('terminal_huella_diferent', 'terminal ' . $ter . ' · ordinador ' . $pc);
    }
    json_out(['estat' => 'espera']);
}
ex('UPDATE terminal SET em_pase_h = ?, em_pase_fins = ?, em_pase_act = 0, em_ult = ? WHERE em_ter = ?', [$th, date('Y-m-d H:i:s', time() + TC_PASE_SEG), date('Y-m-d H:i:s'), $ter]);
json_out(['estat' => 'ok']);
