<?php
// ENTRADA PER NÚMERO DE TERMINAL (2.235, 29/11/2026, l'usuari): la primera pantalla del programa. Vegeu inc/entrada.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/entrada.php';
ent_taules();
$err = ''; $msg = ''; $confT = null;   // $confT: terminal que és un altre ordinador (es pregunta si aquest el substitueix)
$disp = disp_token();
$numPre = (int)($_COOKIE['f360_term'] ?? 0);   // tauletes i mòbils: el número ja surt escrit, només es demana la contrasenya
$teMestra = !empty($_SESSION['ent_mestra']) && time() - (int)$_SESSION['ent_mestra'] < 900;   // llau mestra: 15 minuts per omplir la fitxa
$agentPc = mb_substr(trim((string)($_POST['agpc'] ?? '')), 0, 40);

/** La darrera sol·licitud «Demanar entrada» d'aquest aparell. */
$solMeva = function () use ($disp): ?array {
    try { return q1("SELECT * FROM terminal_sol WHERE disp = ? AND tipus = 'ENT' ORDER BY id DESC LIMIT 1", [$disp]); } catch (Throwable $e) { return null; }
};
$terDe = fn(int $n): ?array => $n > 0 ? q1('SELECT * FROM terminal WHERE em_ter = ?', [$n]) : null;

// L'aparell que espera pregunta cada pocs segons si l'Oficina ja l'ha acceptat: llavors rep el número i la contrasenya (l'usuari: «le puede abrir
// una ventana al terminal con el código de terminal y la contraseña para que entren»)
// 2.236: «Sortir» de la fitxa oberta amb la llau mestra → torna a l'entrada (es tanca aquella sessió)
// 2.243: empresa nova sense cap terminal → directament a l'Oficina (allà es crea el primer treballador i després els terminals)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && !$_GET && ent_sense_terminals() && in_array(empw_ara(), ['', '0'], true)) { header('Location: login.php?m=oficina'); exit; }
if (isset($_GET['sortir_fitxa'])) { if (!empty($_SESSION['ent_fitxa'])) $_SESSION = []; header('Location: entrada.php'); exit; }
// 2.387 (04/12/2026, l'usuari: «cuando el terminal entre solo pedirá usuario y contraseña» · «para cualquier cambio del terminal se hará desde la
// oficina»): l'ordinador instal·lat amb el programa fleca360 (instal_term.php, em_fix) entra sol al seu terminal, sense número ni contrasenya.
// Amb ?canvi=1 (menú general: «canviar de terminal») surt l'entrada de sempre.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && !isset($_GET['canvi']) && !isset($_GET['mira']) && !isset($_GET['fitxa']) && ($tFix = ent_fix_aparell())) {
    // 2.393 (04/12/2026, l'usuari: «he instalado de nuevo para ir a TPV y no lo ha tenido en cuenta, me tenía que haber pedido la tienda o el
    // obrador»): el programa s'ha instal·lat per a un altre lloc (TPV / Obrador / Oficina) que el del terminal guardat → es demana el terminal
    // (on entra, la botiga, i l'Oficina l'accepta); el terminal d'abans no es toca fins llavors. L'Administrador entra a tot arreu.
    $volF = (string)($_GET['vol'] ?? ''); $tipT = ent_tipus($tFix);
    // 2.486: un terminal d'Oficina que també té marcada la Caixa / l'Obrador pot anar-hi directament (programa instal·lat per a la caixa o l'obrador)
    $teUs = $tipT === 'ofi' && (($volF === 'tpv' && (int)($tFix['em_tpv'] ?? 0) === 1) || ($volF === 'obr' && ((int)($tFix['em_obr'] ?? 0) === 1 || (int)($tFix['em_pan'] ?? 0) > 0)));
    if (in_array($volF, ['tpv', 'obr', 'ofi'], true) && $tipT !== 'adm' && $tipT !== $volF && !$teUs) { header('Location: instal_term.php?prog=' . $volF . '&pc=' . rawurlencode(trim((string)($tFix['em_pc'] ?? '')))); exit; }
    $tipF = ent_marcar($tFix);
    header('Location: ' . ent_desti($teUs ? $volF : $tipF)); exit;
}
// 2.769 (14/12/2026, l'usuari: «la pantalla de cocina en Android, entrar directamente al visor»): la tauleta que ja és monitor de cuina va
// directa al monitor, sense número ni contrasenya (?canvi=1 = l'entrada de sempre)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && !isset($_GET['canvi']) && !isset($_GET['mira']) && !isset($_GET['fitxa']) && ($tMon = ent_monitor_aparell())) {
    ent_marcar($tMon); registre('entrada_terminal', 'terminal ' . (int)$tMon['em_ter'] . ' · monitor de cuina (entra sol)');
    header('Location: treballs_fer.php'); exit;
}
if (isset($_GET['mira'])) {
    $s = $solMeva();
    if (!$s) json_out(['estat' => '']);
    if ($s['estat'] === 'A') {
        $t = q1('SELECT * FROM terminal WHERE em_disp = ? ORDER BY em_ter LIMIT 1', [$disp]);
        // 2.236: també l'empresa i el centre, perquè l'aparell entri sol (Botiga → caixa, Obrador → «Qui treballa ara?» per fitxar)
        if ($t && (string)$t['em_clau'] !== '' && strtotime((string)$s['resolt']) > time() - 86400)
            json_out(['estat' => 'A', 'ter' => (int)$t['em_ter'], 'nom' => trim((string)$t['em_des']), 'clau' => (string)$t['em_clau'], 'emp' => trim((string)($t['em_emp'] ?? '')), 'cen' => ent_cen_de($t)]);
        json_out(['estat' => 'A0']);
    }
    json_out(['estat' => (string)$s['estat']]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $a = (string)($_POST['a'] ?? '');
    try {
        if ($a === 'agent') {
            // PC amb «fleca360 Impressió»: si és el mateix aparell i el mateix ordinador d'aquest terminal, entra sense contrasenya
            $t = $terDe((int)($_POST['ter'] ?? 0));
            $ok = $t && $agentPc !== '' && !empty($t['em_disp']) && hash_equals((string)$t['em_disp'], $disp) && strcasecmp(trim((string)($t['em_agpc'] ?? '')), $agentPc) === 0 && ent_tipus($t) !== '';
            if (!$ok || tc_bloqueja($t)) json_out(['ok' => 0]);   // 2.413: «Només amb el programa»
            $tip = ent_marcar($t, $agentPc); registre('entrada_terminal', 'terminal ' . (int)$t['em_ter'] . ' · ordinador ' . $agentPc . ' (sense contrasenya)');
            json_out(['ok' => 1, 'desti' => ent_desti($tip)]);
        }
        if ($a === 'entrar') {
            $n = (int)($_POST['ter'] ?? 0); $clau = trim((string)($_POST['clau'] ?? ''));
            // 2.237 (30/11/2026, l'usuari: «en la entrada solo ha de salir terminal y contraseña, teclado numérico y pedir entrada»):
            // l'empresa i el centre de treball surten de la fitxa del terminal (només es demanen a «Demanar entrada»)
            $tR = $n > 0 ? $terDe($n) : null;
            $emp = trim((string)($tR['em_emp'] ?? '')) ?: (string)preg_replace('/\D/', '', (string)($_COOKIE['f360_emp'] ?? ''));
            $cen = $tR ? ent_cen_de($tR) : (string)($_COOKIE['f360_cen'] ?? '');
            if (!preg_match('/^(tpv:\d+|obr|ofi|adm)$/', $cen)) $cen = '';
            if (freno_bloqueado('term')) throw new RuntimeException('Massa intents fallits. Espera 15 minuts.');
            // 2.302 (l'usuari: «un terminal maestro que solo sirve para arreglar cosas: se entra con el código de terminal 2528 y la contraseña
            // maestra, y entra en oficina para arreglar cosas»): no és cap fitxa de terminal ni s'apunta l'aparell; només amb la llau mestra
            if ($n === TERM_MESTRE) {
                if ($clau === '' || !es_maestra($clau)) { freno_fallo('term'); usleep(600000); registre('entrada_terminal_error', 'terminal mestre ' . TERM_MESTRE . ' · contrasenya incorrecta'); throw new RuntimeException('Contrasenya incorrecta.'); }
                freno_ok('term');
                session_regenerate_id(true);
                $_SESSION = ['ok' => 1, 'vist' => time(), 'usuari' => 'Mestre ' . TERM_MESTRE, 'emp' => empresa_entrada(), 'nega' => [], 'mestra' => 1, 'term_mestre' => 1];
                registre('entrada_terminal', 'terminal mestre ' . TERM_MESTRE . ' · llau mestra → Oficina');
                header('Location: index.php'); exit;
            }
            if ($clau !== '' && es_maestra($clau)) {   // només la llau mestra obre la fitxa del terminal
                // 2.236 (30/11/2026, l'usuari: «ha de salir la misma ficha de la oficina cuando lo hagamos por llave maestra»): s'obre la fitxa
                // d'Empresa › Terminal (com si s'entrés a l'Oficina amb la llau mestra); en desar-la, aquest aparell entra com aquell terminal.
                freno_ok('term');
                // 2.268 (30/11/2026, l'usuari: «con llave maestra se ha de forzar la entrada»): si el terminal ja existeix i té dit on entra,
                // s'hi entra directament (sense contrasenya del terminal ni preguntar si és un altre ordinador: aquest aparell passa a ser-ho)
                if ($tR && ent_tipus($tR) !== '') {
                    $tip = ent_marcar($tR, $agentPc, $emp, $cen);
                    registre('entrada_terminal', 'terminal ' . $n . ' · llau mestra (entrada forçada)');
                    header('Location: ' . ent_desti($tip)); exit;
                }
                if ($emp === '') $emp = (string)cfg('empresa');
                session_regenerate_id(true);
                $_SESSION = ['ok' => 1, 'vist' => time(), 'usuari' => 'Mestra', 'emp' => $emp, 'nega' => [], 'mestra' => 1,
                             'ent_fitxa' => ['t' => time(), 'num' => $n, 'emp' => $emp, 'cen' => $cen, 'agpc' => $agentPc]];
                registre('entrada_terminal', 'llau mestra · fitxa del terminal ' . ($n ?: 'nou'));
                header('Location: terminal.php?' . ($n > 0 && $terDe($n) ? 'c=' . $n : 'nou=1' . ($n > 0 ? '&num=' . $n : ''))); exit;
            }
            if ($n < 1) throw new RuntimeException('Escriu el número del terminal.');
            $t = $terDe($n);
            if (!$t) { freno_fallo('term'); throw new RuntimeException('El terminal ' . $n . ' no existeix. Si no saps el número, toca «Demanar entrada».'); }
            $mt = ent_mestra_term();
            $bona = $clau !== '' && ((trim((string)($t['em_clau'] ?? '')) !== '' && hash_equals(trim((string)$t['em_clau']), $clau)) || ($mt !== '' && hash_equals($mt, $clau)));
            if (!$bona) { freno_fallo('term'); usleep(500000); registre('entrada_terminal_error', 'terminal ' . $n . ' · contrasenya incorrecta'); throw new RuntimeException('Contrasenya incorrecta.'); }
            if (ent_tipus($t) === '') throw new RuntimeException('El terminal ' . $n . ' no té dit on entra (Botiga, Obrador, Oficina o Administrador). Amb la llau mestra pots omplir-ne la fitxa.');
            freno_ok('term');
            // 2.413 (punt 3, l'usuari: «Sí, bloquéalo»): terminal «Només amb el programa fleca360» → des del navegador no s'hi entra (la llau mestra, sí)
            if (tc_bloqueja($t)) { registre('entrada_terminal_bloquejada', 'terminal ' . $n . ' · navegador (només amb el programa)'); throw new RuntimeException(tc_bloqueja_txt($t)); }
            // 30/11/2026 (l'usuari: «después comprobar que es el ordenador que está con el nombre en terminal»): si el terminal ja és un altre
            // aparell, es diu quin ordinador és i es pregunta si aquest el substitueix (l'altre ja no hi podrà entrar)
            if (!empty($t['em_disp']) && !hash_equals((string)$t['em_disp'], $disp)) {
                $_SESSION['ent_conf'] = ['n' => $n, 't' => time(), 'agpc' => $agentPc, 'mt' => $mt !== '' && hash_equals($mt, $clau)];
                $confT = $t; throw new RuntimeException('');
            }
            $tip = ent_marcar($t, $agentPc, $emp, $cen);
            registre('entrada_terminal', 'terminal ' . $n . ($mt !== '' && hash_equals($mt, $clau) ? ' · contrasenya mestra dels terminals' : ''));
            header('Location: ' . ent_desti($tip)); exit;
        }
        if ($a === 'confirmar') {   // «Sí»: aquest aparell passa a ser el terminal (l'altre ordinador en surt)
            $cf = $_SESSION['ent_conf'] ?? null; unset($_SESSION['ent_conf']);
            if (!is_array($cf) || time() - (int)$cf['t'] > 180 || !($t = $terDe((int)$cf['n']))) throw new RuntimeException('Ha passat massa estona: torna a escriure el número i la contrasenya.');
            if (tc_bloqueja($t)) throw new RuntimeException(tc_bloqueja_txt($t));   // 2.413
            $anterior = trim((string)($t['em_agpc'] ?: ($t['em_pc'] ?: $t['em_tipo'])));
            $tip = ent_marcar($t, (string)($cf['agpc'] ?? ''), '', '');
            registre('entrada_terminal', 'terminal ' . (int)$t['em_ter'] . ' · canvi d\'aparell (abans: ' . $anterior . ')' . (!empty($cf['mt']) ? ' · contrasenya mestra dels terminals' : ''));
            header('Location: ' . ent_desti($tip)); exit;
        }
        if ($a === 'demanar') {
            $nom = mb_substr(trim((string)($_POST['nom'] ?? '')), 0, 20); $pc = $agentPc !== '' ? $agentPc : $nom;
            // 2.236 (30/11/2026, l'usuari: «al pedir terminal nuevo nos ha de hacer rellenar la empresa»): empresa i centre de treball
            $emp = (string)preg_replace('/\D/', '', (string)($_POST['emp'] ?? '')); $cen = (string)($_POST['cen'] ?? '');
            // 2.280 (01/12/2026, l'usuari: «cuando pide entrada no hace falta que diga lo que quiere, solo pide entrada y la oficina le pone los datos:
            // terminal, empresa y tienda u obrador»): ja no es demanen l'empresa ni el centre (si no hi són, els posa l'Oficina)
            if (!preg_match('/^(tpv:\d+|obr|ofi|adm)$/', $cen)) $cen = '';
            $tieS = str_starts_with($cen, 'tpv:') ? (int)substr($cen, 4) : null;
            $usosS = $tieS !== null ? ['TPV'] : ($cen === 'obr' ? ['OBR'] : ($cen === 'ofi' ? ['OFI'] : []));
            terminal_demanar('ENT', $tieS, null, $nom !== '' ? $nom : mb_substr(aparell_tipus(), 0, 20), $pc, '', $usosS);
            ex("UPDATE terminal_sol SET emp = ?, adm = ? WHERE disp = ? AND tipus = 'ENT' AND estat = 'P'", [$emp !== '' ? $emp : null, $cen === 'adm' ? 1 : 0, $disp]);
            // 08/12/2026 (l'usuari: «y miraremos qué pantalla tiene»): la pantalla de l'aparell ja surt a la petició
            $mida = mb_substr((string)preg_replace('/[^0-9×x·,. a-zA-Zàèéíòóú]/u', '', (string)($_POST['pant'] ?? '')), 0, 60);
            if ($mida !== '') { try { ex("UPDATE terminal_sol SET mida = ? WHERE disp = ? AND tipus = 'ENT' AND estat = 'P'", [$mida, $disp]); } catch (Throwable $e) { error_log('erpweb sol mida: ' . $e->getMessage()); } }
            // 2.276 (l'usuari: «cuando llegue al terminal, borra la información anterior y pone la nueva»): en demanar entrada, fora el número
            // de terminal i el pas d'avui que tenia aquest aparell; quan l'Oficina l'envia, s'hi posen els nous (ent_marcar en entrar)
            foreach (['f360_term', 'f360_ent'] as $ck) { setcookie($ck, '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS'])]); unset($_COOKIE[$ck]); }
            registre('terminal_demanat', 'entrada · ' . ($nom !== '' ? $nom : aparell_tipus()));
            header('Location: entrada.php'); exit;
        }
        if ($a === 'cancel') { ex("DELETE FROM terminal_sol WHERE disp = ? AND tipus = 'ENT' AND estat = 'P'", [$disp]); header('Location: entrada.php'); exit; }
        if ($a === 'fitxa') {
            if (!$teMestra) throw new RuntimeException('Ha passat massa estona: torna a escriure la llau mestra.');
            $c = ent_desar_fitxa($_POST, $agentPc);
            unset($_SESSION['ent_mestra'], $_SESSION['ent_num'], $_SESSION['ent_emp'], $_SESSION['ent_cen']);
            $ftip = (string)($_POST['tip'] ?? '');
            $tip = ent_marcar($terDe($c), $agentPc, (string)preg_replace('/\D/', '', (string)($_POST['emp'] ?? '')), $ftip === 'tpv' ? 'tpv:' . (int)($_POST['tie'] ?? 0) : $ftip);
            header('Location: ' . ent_desti($tip)); exit;
        }
    } catch (Throwable $e) { error_log('erpweb entrada: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}

$fitxa = $teMestra && (isset($_GET['fitxa']) || ($_POST['a'] ?? '') === 'fitxa');
$sol = $fitxa ? null : $solMeva();
$espera = $sol && $sol['estat'] === 'P';
if ($espera) $numPre = 0;   // 2.276: mentre espera, no surt el número de terminal d'abans (el donarà l'Oficina)
// 2.271 (01/12/2026, l'usuari: «al entrar un nuevo terminal la tienda no sale en el desplegable; han de estar todas activas»): una data de baixa
// buida, «0000-00-00» o de FACWIN (1899/1900) no és baixa; només ho és una data de veritat d'avui o d'abans
$botigues = []; try { $botigues = q("SELECT em_cod, em_nom FROM t49ten WHERE em_cod > 0 AND NOT (COALESCE(em_baja, 0) <> 0) ORDER BY em_cod"); } catch (Throwable $e) { try { $botigues = q('SELECT em_cod, em_nom FROM t49ten ORDER BY em_cod'); } catch (Throwable $e2) {} }
$empreses = ent_empreses(); $centres = ent_centres($botigues);
$empPre = (string)preg_replace('/\D/', '', (string)($_POST['emp'] ?? ($_SESSION['ent_emp'] ?? ($_COOKIE['f360_emp'] ?? ''))));
if (!isset($empreses[$empPre])) $empPre = isset($empreses[(string)cfg('empresa')]) ? (string)cfg('empresa') : (string)(array_key_first($empreses) ?? '');
$cenPre = (string)($_POST['cen'] ?? ($_SESSION['ent_cen'] ?? ($_COOKIE['f360_cen'] ?? '')));
if (!isset($centres[$cenPre])) $cenPre = '';
if ($fitxa) {
    $fn = (int)($_POST['num'] ?? ($_SESSION['ent_num'] ?? 0));
    if ($fn < 1) $fn = (int)(q1('SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM terminal')['n'] ?? 1);
    $fv = $terDe($fn);
    $F = ['num' => $fn, 'nom' => (string)($_POST['nom'] ?? ($fv['em_des'] ?? '')), 'tip' => (string)($_POST['tip'] ?? ($fv ? ent_tipus($fv) : '')),
          'tie' => (string)($_POST['tie'] ?? ($fv && (int)($fv['em_tpv'] ?? 0) === 1 ? (string)(int)$fv['em_tie'] : '')),
          'clau' => (string)($_POST['clau'] ?? (trim((string)($fv['em_clau'] ?? '')) ?: ent_atzar(4)))];
    // 2.236: si el terminal és nou, surt marcat el centre triat a l'entrada
    if ($F['tip'] === '' && $cenPre !== '') { if (str_starts_with($cenPre, 'tpv:')) { $F['tip'] = 'tpv'; $F['tie'] = substr($cenPre, 4); } else $F['tip'] = $cenPre; }
    $totsT = []; try { foreach (q('SELECT em_ter, em_des FROM terminal ORDER BY em_ter') as $x) $totsT[(int)$x['em_ter']] = trim((string)$x['em_des']); } catch (Throwable $e) {}
}
$esWin = stripos((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 'Windows') !== false;
?><!doctype html><html lang="ca" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Entrada - fleca360</title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>"><?= str_replace('href="manifest.webmanifest"', 'href="../app.webmanifest"', ERP_APP_HEAD) /* 2.431: l'app fleca360 per a Android (tota la web) */ ?>
<style>
/* 2.623: height:auto, que si no el que no hi cap surt per dalt i no s'hi pot pujar */
body.entter{height:auto;min-height:100vh;margin:0;display:flex;align-items:center;justify-content:center;background:#f6f4ef;padding:14px;box-sizing:border-box}
.entbox{background:#fff;border:2px solid #e3d3b8;border-radius:12px;box-shadow:0 8px 26px rgba(120,70,10,.15);padding:18px 22px;width:min(760px,98vw);max-width:100%;box-sizing:border-box}
.entbox h1{margin:0 0 10px;font-size:26px;color:#c94a05;display:flex;align-items:center;gap:10px}
.entcols{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:20px;align-items:start}
.entcols label{display:flex;flex-direction:column;gap:4px;font-weight:700;font-size:17px;margin-bottom:10px;color:#000}
.entcols input{font-size:30px;padding:8px 12px;border:2px solid #9db6dc;border-radius:8px;width:100%;box-sizing:border-box}
.entcols input.actiu{outline:3px solid #e09a00}
.entcols select{font-size:20px;padding:8px 10px;border:2px solid #9db6dc;border-radius:8px;width:100%;box-sizing:border-box;color:#000;background:#fff}
.entbtn{font-size:22px;font-weight:800;padding:12px 18px;border-radius:8px;border:2px solid #2e9d3a;background:#c8efc9;color:#000;cursor:pointer;width:100%}
.entsec{font-size:17px;font-weight:700;padding:10px 14px;border-radius:8px;border:2px solid #c9a46b;background:#fff8ea;color:#000;cursor:pointer;width:100%;margin-top:10px}
.entpin{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;user-select:none;-webkit-user-select:none}
.entpin button{min-height:64px;font:800 30px system-ui,sans-serif;color:#000;background:#fff;border:2px solid #9db6dc;border-radius:8px;cursor:pointer;padding:0;touch-action:manipulation}
.entpin button.sec{font-size:16px;font-weight:700}.entpin button.okk{font-size:17px;background:#c8efc9;border-color:#2e9d3a}.entpin button:active{background:#ffe3b0}
.enterr{background:#fde7e5;border:1px solid #b3261e;color:#7a120b;border-radius:6px;padding:8px 10px;margin:0 0 10px;font-weight:700}
.entok{background:#e8f6e8;border:1px solid #2e9d3a;color:#000;border-radius:6px;padding:8px 10px;margin:0 0 10px}
.entmut{color:#555;font-size:13px;margin:8px 0 0}
.entesp{text-align:center;padding:10px}.entesp .gran{font-size:20px;font-weight:800;margin:8px 0}
.entfx label{display:flex;flex-direction:column;gap:3px;font-weight:700;margin:0 0 10px;color:#000}
.entfx input,.entfx select{font-size:20px;padding:6px 10px;border:2px solid #9db6dc;border-radius:6px}
.enttips{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:0 0 10px}
.enttips label{flex-direction:row;align-items:center;justify-content:center;gap:6px;border:2px solid #c9a46b;border-radius:8px;padding:12px 6px;background:#fff8ea;cursor:pointer;font-size:17px;margin:0}
.enttips label:has(input:checked){background:#ffe3b0;border-color:#c94a05}
.entfin{position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;z-index:100;padding:12px}
.entfin[hidden]{display:none}.entfin>div{background:#fff;border:3px solid #2e9d3a;border-radius:12px;padding:18px 24px;text-align:center;max-width:420px}
.entfin .xif{font-size:44px;font-weight:900;letter-spacing:.12em;margin:4px 0 12px;color:#000}
/* 2.269 (01/12/2026, l'usuari: «con tablet, en el código de terminal no se activa el teclado numérico; tendría que abrirlo y si quieres lo cierras»): a la tauleta el teclat surt flotant a baix i es tanca amb ✖ */
.entpin .tanca{display:none;grid-column:1/-1;min-height:46px;font-size:18px;font-weight:800;background:#fde7e5;border-color:#b3261e;color:#000}
.entpin.flot{position:fixed;left:0;right:0;bottom:0;z-index:90;max-width:560px;margin:0 auto;background:#eef3fb;border:3px solid #9db6dc;border-bottom:0;border-radius:12px 12px 0 0;padding:8px;box-shadow:0 -4px 16px rgba(0,0,0,.25)}
.entpin.flot .tanca{display:block}.entpin.amagat{display:none}
/* 2.273 (l'usuari: «el teclado numérico al salir, a la derecha de la entrada, a la misma altura»): pantalla ampla → al seu lloc, a la dreta de
   les caselles; el ✖ a sota (així els números queden a l'altura de les caselles). Només flota a baix en pantalles estretes (mòbil). */
.entpin.toc .tanca{display:block;order:99}.entpin.amagat:not(.flot){display:grid;visibility:hidden}
.entteclat{border:0;background:transparent;font-size:13px;color:#555;cursor:pointer;text-decoration:underline;padding:0;margin-top:6px}
@media (max-width:700px){.entcols{grid-template-columns:1fr}.enttips{grid-template-columns:repeat(2,1fr)}}
</style></head>
<body class="entter">
<?php if ($confT): $nomPc = trim((string)($confT['em_agpc'] ?: ($confT['em_pc'] ?: ($confT['em_tipo'] ?: 'un altre aparell')))); ?>
<div class="entfin"><div style="border-color:#b3261e;max-width:520px">
 <p style="font-size:21px;font-weight:800;margin:0 0 8px">⚠️ El terminal <?= (int)$confT['em_ter'] ?> <?= h(trim((string)$confT['em_des'])) ?> és un altre ordinador</p>
 <p style="font-size:18px;margin:0 0 4px">Ordinador del terminal: <b><?= h($nomPc) ?></b></p>
 <?php if (!empty($confT['em_ult'])): ?><p class="entmut" style="margin:0 0 8px">Darrera entrada: <?= h(date('d/m/Y H:i', strtotime((string)$confT['em_ult']))) ?></p><?php endif; ?>
 <p style="font-size:18px;font-weight:700;margin:10px 0 14px">Aquest aparell passa a ser el terminal <?= (int)$confT['em_ter'] ?>? L'altre ordinador ja no hi podrà entrar.</p>
 <form method="post" style="display:flex;gap:10px;justify-content:center"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="confirmar">
  <button class="entbtn" style="width:auto">✔ Sí</button><a class="entsec" href="entrada.php" style="width:auto;margin:0;text-decoration:none;display:flex;align-items:center">✖ No</a></form>
</div></div>
<?php endif; ?>
<div class="entbox">
<?php if ($fitxa): // ---- FITXA DEL TERMINAL (llau mestra) ---- ?>
 <h1>🔑 Fitxa del terminal</h1>
 <?php if ($err) echo '<p class="enterr" role="alert">' . h($err) . '</p>'; ?>
 <form method="post" class="entfx" autocomplete="off" id="entFx">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="fitxa"><input type="hidden" name="agpc" class="agpc">
  <div style="display:flex;gap:12px;flex-wrap:wrap">
   <label>Número<input name="num" value="<?= (int)$F['num'] ?>" inputmode="numeric" style="width:7ch" required></label>
   <label style="flex:1">Nom del terminal<input name="nom" maxlength="20" value="<?= h($F['nom']) ?>" placeholder="p. ex. CAIXA 1 AIGUAFREDA"></label>
  </div>
  <label>Empresa<select name="emp" required><?php foreach ($empreses as $k => $tx) echo '<option value="' . h($k) . '"' . ((string)$k === $empPre ? ' selected' : '') . '>' . h($tx) . '</option>'; ?></select></label>
  <p style="margin:0 0 6px;font-weight:700">On entra aquest terminal</p>
  <div class="enttips">
   <?php foreach (['tpv' => '🏪 Botiga', 'obr' => '🏭 Obrador', 'ofi' => '🏢 Oficina', 'adm' => '⭐ Administrador'] as $k => $tx) echo '<label><input type="radio" name="tip" value="' . $k . '"' . ($F['tip'] === $k ? ' checked' : '') . ' required> ' . h($tx) . '</label>'; ?>
  </div>
  <label id="entTie"<?= $F['tip'] === 'tpv' ? '' : ' hidden' ?>>Quina botiga<select name="tie"><option value=""></option><option value="0"<?= $F['tie'] === '0' ? ' selected' : '' ?>>0 - Totes les botigues</option>
   <?php foreach ($botigues as $b) echo '<option value="' . (int)$b['em_cod'] . '"' . ($F['tie'] === (string)(int)$b['em_cod'] ? ' selected' : '') . '>' . (int)$b['em_cod'] . ' - ' . h(trim((string)$b['em_nom'])) . '</option>'; ?></select></label>
  <label>Contrasenya del terminal (4 xifres)<span style="display:flex;gap:6px"><input name="clau" value="<?= h($F['clau']) ?>" inputmode="numeric" maxlength="9" style="width:9ch;letter-spacing:.15em" required>
   <button type="button" class="entsec" style="width:auto;margin:0" id="entAtz">🎲 Una altra a l'atzar</button></span></label>
  <p class="entmut">⭐ Administrador: sempre entra al menú general (Botiga, Oficina, Obrador). Apunta't la contrasenya: la necessitaràs per entrar amb aquest terminal en un altre aparell.</p>
  <?php if (!empty($totsT)): ?><p class="entmut">Terminals que ja hi ha: <?= h(implode(' · ', array_map(fn($k, $v) => $k . ' ' . $v, array_keys($totsT), $totsT))) ?></p><?php endif; ?>
  <button class="entbtn" style="margin-top:12px">✔ Desar i entrar</button>
  <a class="entsec" style="display:block;text-align:center;text-decoration:none;box-sizing:border-box" href="entrada.php">Cancel·lar</a>
 </form>
 <script>(function () {
   var f = document.getElementById('entFx'), t = document.getElementById('entTie');
   f.addEventListener('change', function () { var r = f.querySelector('input[name=tip]:checked'); t.hidden = !r || r.value !== 'tpv'; });
   document.getElementById('entAtz').onclick = function () { f.clau.value = String(Math.floor(Math.random() * 10000)).padStart(4, '0'); };
 })();</script>
<?php elseif ($espera): // ---- ESPERANT QUE L'OFICINA ACCEPTI ---- ?>
 <h1>⏳ Terminal demanat</h1>
 <div class="entesp">
  <p class="gran">S'ha enviat l'avís a l'Oficina.</p>
  <p>Quan l'acceptin (Empresa › Terminal), aquí sortirà el número del terminal i la contrasenya per entrar.<br>També te'ls poden dir: escriu-los a sota.</p>
  <p class="entmut">Demanat el <?= h(date('d/m/Y H:i', strtotime((string)$sol['data']))) ?> · <?= h((string)$sol['tipo']) ?></p>
  <form method="post" style="margin-top:10px"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="cancel"><button class="entsec" style="width:auto">✖ Anul·lar la petició</button></form>
 </div>
<?php endif; ?>
<?php if (!$fitxa): // ---- PANTALLA D'ENTRADA ---- ?>
 <?php if (!$espera): ?><h1><img src="../tpvweb/assets/icon-192.png?v=2" alt="" width="40" height="40" style="border-radius:8px"> Entrada</h1><?php endif; ?>
 <?= ent_tria_empresa('entrada.php') ?>
 <?php if (ent_sense_terminals()): // 2.623: segona empresa de la web acabada de crear ?><p class="entok">🆕 Empresa nova, encara sense terminals. <a href="login.php?m=oficina" style="color:#000;font-weight:800">➜ Entrar a l'Oficina amb la llave maestra</a></p><?php endif; ?>
 <?php if ($err) echo '<p class="enterr" role="alert">' . h($err) . '</p>'; ?>
 <?php if ($sol && $sol['estat'] === 'R') echo '<p class="enterr">L\'Oficina no ha acceptat la petició de terminal.</p>'; ?>
 <form method="post" autocomplete="off" id="entF">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="entrar"><input type="hidden" name="agpc" class="agpc">
  <div class="entcols">
   <div>
    <label>Terminal número<input name="ter" id="entTer" inputmode="numeric" maxlength="4" value="<?= (int)($_POST['ter'] ?? $numPre) ?: '' ?>"<?= $numPre ? '' : ' autofocus' ?> autocomplete="off" data-lpignore="true" data-1p-ignore></label>
    <label>Contrasenya<input name="clau" id="entClau" type="text" class="pwd" inputmode="numeric" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore<?= $numPre ? ' autofocus' : '' ?>></label>
    <button class="entbtn">Entrar ⏎</button>
    <p class="entmut" id="entAg" hidden></p>
    <?php if (!$espera): ?><button type="button" class="entsec" id="entDem">📨 Demanar entrada</button><?php endif; ?>
    <?php // 2.580 (07/12/2026, l'usuari: «a l'entrada no hi ha un sortir quan va malament»): sempre es pot sortir, també amb error o esperant l'Oficina ?>
    <a class="entsec" id="entSortir" href="../adeu.php" style="display:block;text-align:center;text-decoration:none;box-sizing:border-box;background:#ffd6d1;border-color:#b3261e">✖ Sortir</a>
    <button type="button" class="entteclat" id="entKb">⌨ Teclat de l'aparell (per a lletres)</button>
   </div>
   <div class="entpin" id="entPin"><button type="button" data-k="x" class="tanca">✖ Tancar el teclat</button><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="del" class="sec">⌫ Esborrar</button><button type="button" data-k="0">0</button><button type="button" data-k="ok" class="okk">Acceptar ⏎</button></div>
  </div>
 </form>
 <p class="entmut">Si no saps el número del terminal, toca «Demanar entrada»: l'Oficina rebrà l'avís. · v<?= h(ERP_VERSION) ?></p>
 <?php // 2.338: la PDA del magatzem no és un terminal: entra directament amb el codi del treballador ?>
 <a class="entsec" href="pda.php" style="display:block;text-align:center;text-decoration:none;box-sizing:border-box">📦 PDA del magatzem</a>
 <a class="entsec" href="recompte_fer.php" style="display:block;text-align:center;text-decoration:none;box-sizing:border-box">📋 Regularitzar stock de la botiga</a>
 <?php // 2.387: terminal fix d'aquest ordinador amb el codi de 6 xifres de l'Oficina (o la llau mestra): després hi entra sol ?>
 <a class="entsec" href="instal_term.php" style="display:block;text-align:center;text-decoration:none;box-sizing:border-box">🖥 Instal·lar aquest ordinador (codi de l'Oficina)</a>
 <p class="entmut" id="entPant"></p>
 <dialog id="entDemD" style="border:2px solid #c9a46b;border-radius:10px;padding:16px 20px;max-width:420px"><form method="post" autocomplete="off">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="demanar"><input type="hidden" name="agpc" class="agpc">
  <h3 style="margin:0 0 8px">📨 Demanar entrada</h3>
  <p class="entmut" style="margin:0 0 8px">El número de terminal i la contrasenya te'ls donarà l'Oficina.</p>
  <label style="display:flex;flex-direction:column;gap:4px;font-weight:700;margin-bottom:8px">Empresa<select name="emp" id="entDemEmp" required style="font-size:18px;padding:6px 8px"><?php foreach ($empreses as $k => $tx) echo '<option value="' . h($k) . '"' . ((string)$k === $empPre ? ' selected' : '') . '>' . h($tx) . '</option>'; ?></select></label>
  <label style="display:flex;flex-direction:column;gap:4px;font-weight:700;margin-bottom:8px">Centre de treball<select name="cen" id="entDemCen" required style="font-size:18px;padding:6px 8px"><option value="">— tria —</option><?php foreach ($centres as $k => $tx) echo '<option value="' . h($k) . '"' . ($k === $cenPre ? ' selected' : '') . '>' . h($tx) . '</option>'; ?></select></label>
  <label style="display:flex;flex-direction:column;gap:4px;font-weight:700">Nom d'aquest aparell (per saber qui és)<input name="nom" maxlength="20" placeholder="p. ex. TAULETA MOSTRADOR" style="font-size:18px;padding:6px 8px"></label>
  <p style="text-align:right;margin:12px 0 0"><button type="button" class="entsec" style="width:auto;margin:0" onclick="this.closest('dialog').close()">Cancel·lar</button> <button class="entbtn" style="width:auto">Enviar</button></p>
 </form></dialog>
 <div class="entfin" id="entFin" hidden><div><p style="font-size:20px;font-weight:800;margin:0 0 6px">✔ L'Oficina ha acceptat el terminal</p>
  <?php // 2.275 (l'usuari: «tiene que salir un letrero que diga: eres el terminal nº XXX y tu contraseña para entrar es XXXX») ?>
  <p style="margin:0;font-size:19px">Ets el terminal nº</p><p class="xif" id="entFinT"></p><p style="margin:0;font-size:19px">i la teva contrasenya per entrar és</p><p class="xif" id="entFinC"></p>
  <p class="entmut" style="margin:0 0 10px">Apunta-te-la: la demanarà cada dia.</p><button type="button" class="entbtn" id="entFinB">Entrar ⏎</button></div></div>
 <script>
 (function () {
   // 2.338 (l'usuari: PDA de 320×534 «solo pide terminal sin teclado ni nada»): navegadors antics sense PointerEvent ni closest()
   if (!Element.prototype.closest) Element.prototype.closest = function (s) { var e = this, m = e.matches || e.webkitMatchesSelector || e.msMatchesSelector; while (e && e.nodeType === 1) { if (m.call(e, s)) return e; e = e.parentElement; } return null; };
   var PD = window.PointerEvent ? 'pointerdown' : ('ontouchstart' in window ? 'touchstart' : 'mousedown');
   var f = document.getElementById('entF'), ter = document.getElementById('entTer'), cl = document.getElementById('entClau'), pin = document.getElementById('entPin');
   var tactil = window.matchMedia && matchMedia('(pointer: coarse)').matches;
   // 2.269: també tauletes que diuen «ratolí» (Windows) → es mira si la pantalla és tàctil
   var toc = tactil || (navigator.maxTouchPoints || 0) > 0, lletres = false;
   if (tactil) { ter.setAttribute('inputmode', 'none'); cl.setAttribute('inputmode', 'none'); }
   document.getElementById('entKb').onclick = function () { lletres = true; tanca(); [ter, cl].forEach(function (i) { i.setAttribute('inputmode', 'text'); }); camp.blur(); setTimeout(function () { camp.focus(); }, 30); };
   var camp = document.activeElement === ter ? ter : (ter.value ? cl : ter);
   function marca(i) { camp = i; [ter, cl].forEach(function (x) { x.classList.toggle('actiu', x === i); }); }
   [ter, cl].forEach(function (i) { i.addEventListener('focus', function () { marca(i); }); });
   function obre(i) { marca(i); if (!lletres) i.setAttribute('inputmode', 'none'); pin.classList.add('toc'); pin.classList.remove('amagat');
     if (innerWidth > 700) { pin.classList.remove('flot'); document.body.style.paddingBottom = ''; return; }   // 2.273: a la dreta, al seu lloc
     pin.classList.add('flot');
     document.body.style.paddingBottom = (pin.offsetHeight + 12) + 'px'; i.scrollIntoView({block: 'center'});
     // 2.623: amb diverses empreses, que es vegi quina és, si la casella no queda sota el teclat
     var ne = document.querySelector('nav[aria-label=Empresa]'); if (ne) { ne.scrollIntoView(); if (i.getBoundingClientRect().bottom > pin.getBoundingClientRect().top) i.scrollIntoView({block: 'center'}); } }
   function tanca() { pin.classList.add('amagat'); document.body.style.paddingBottom = ''; }
   // tocar el camp amb el dit obre el teclat numèric; ✖ el tanca
   [ter, cl].forEach(function (i) { i.addEventListener(PD, function (e) { if (e.pointerType === 'mouse' || (PD === 'mousedown' && !toc) || lletres) return; obre(i); }); });
   ter.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); marca(cl); cl.focus(); } }, true);
   cl.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); f.requestSubmit ? f.requestSubmit() : f.submit(); } }, true);
   pin.addEventListener(PD, function (e) { var b = e.target.closest ? e.target.closest('[data-k]') : null; if (!b) return; e.preventDefault(); var v = b.getAttribute('data-k');
     if (v === 'x') { tanca(); camp.blur(); return; }
     if (v === 'ok') { if (camp === ter) { marca(cl); cl.focus({preventScroll: true}); return; } f.requestSubmit ? f.requestSubmit() : f.submit(); return; }
     camp.value = v === 'del' ? camp.value.slice(0, -1) : camp.value + v; camp.focus({preventScroll: true}); });
   marca(camp);
   if (toc) obre(camp); // a la tauleta el teclat ja surt obert
   // 2.280 (l'usuari: «solo pide entrada»): sense preguntes; s'envia la petició directament i l'Oficina hi posa terminal, empresa i botiga/obrador
   var dem = document.getElementById('entDem'); if (dem) dem.onclick = function () { dem.disabled = true; var fd = document.querySelector('#entDemD form'); fd.querySelector('[name=emp]').required = false; fd.querySelector('[name=cen]').required = false; fd.querySelector('[name=emp]').value = ''; fd.querySelector('[name=cen]').value = ''; fd.submit(); };
   <?php if ($espera): ?>
   // esperant: es pregunta cada 2 s si l'Oficina ja ha acceptat (2.606, l'usuari: «al moment d'acceptar, el terminal ha d'entrar automàticament»)
   var fin = document.getElementById('entFin');
   (function mira() {
     fetch('entrada.php?mira=1', { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
       if (d.estat === 'A' && d.ter) { document.getElementById('entFinT').textContent = d.ter + (d.nom ? ' · ' + d.nom : ''); document.getElementById('entFinC').textContent = d.clau; fin.hidden = false;
         var entra = function () { ter.value = d.ter; cl.value = d.clau; f.submit(); };
         document.getElementById('entFinB').onclick = entra;
         // 2.236 (l'usuari: «si está abierto el programa entraremos directamente»): entra sol al cap de 3 segons (2.606; abans 8): la contrasenya la posa l'Oficina
         var seg = 3, bt = document.getElementById('entFinB'), tic = function () { if (seg <= 0) { entra(); return; } bt.textContent = 'Entrar ⏎ (' + seg + ')'; seg--; setTimeout(tic, 1000); }; tic(); return; }
       if (d.estat === 'R' || d.estat === 'C' || d.estat === 'A0') { location.reload(); return; }
       setTimeout(mira, 2000);
     }).catch(function () { setTimeout(mira, 4000); });
   })();
   <?php endif; ?>
 })();
 </script>
<?php endif; ?>
</div>
<?php if ($esWin): // PC amb «fleca360 Impressió»: el nom de l'ordinador; si ja era aquest terminal en aquest mateix aparell, entra sense contrasenya ?>
<script>
(function () {
  var ctl = window.AbortController ? new AbortController() : null; if (ctl) setTimeout(function () { ctl.abort(); }, 2500);
  fetch('http://127.0.0.1:47360/estat', { cache: 'no-store', signal: ctl ? ctl.signal : undefined, targetAddressSpace: 'local' }).then(function (r) { return r.json(); }).then(function (d) {
    if (!d || d.app !== 'fleca360-impressio' || !d.pc) return;
    document.querySelectorAll('.agpc').forEach(function (i) { i.value = d.pc; });
    var ter = document.getElementById('entTer'), ag = document.getElementById('entAg'); if (ag) { ag.hidden = false; ag.textContent = '🖨 Ordinador ' + d.pc + ' (fleca360 Impressió)'; }
    if (!ter || !ter.value || <?= $fitxa || $err !== '' || isset($_GET['canvi']) ? 'true' : 'false' ?>) return;
    var fd = new FormData(); fd.append('csrf', <?= json_encode(csrf()) ?>); fd.append('a', 'agent'); fd.append('ter', ter.value); fd.append('agpc', d.pc);
    fetch('entrada.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (x) {
      if (x && x.ok && x.desti) { if (ag) ag.textContent = '✔ Ordinador ' + d.pc + ': entrant…'; location.href = x.desti; } });
  }).catch(function () {});
})();
</script>
<?php endif; ?>
<script>
// 2.270 (01/12/2026, l'usuari: «consultar la definición de pantalla cuando entramos en terminal»): es mostra a sota i s'envia amb l'entrada
// (es desa a la fitxa del terminal: Oficina › Empresa › Terminal)
(function () {
  var s = window.screen || {}, v = window.visualViewport, r = window.devicePixelRatio || 1;
  var fw = Math.round(v ? v.width : innerWidth), fh = Math.round(v ? v.height : innerHeight);
  var toc = (navigator.maxTouchPoints || 0) > 0 || (window.matchMedia && matchMedia('(pointer: coarse)').matches);
  var tx = (s.width ? s.width + '×' + s.height + ' · ' : '') + 'finestra ' + fw + '×' + fh + (r !== 1 ? ' · zoom ' + (Math.round(r * 100) / 100) : '') + (toc ? ' · tàctil' : '');
  var p = document.getElementById('entPant'); if (p) p.textContent = '🖥 Pantalla: ' + tx;
  document.querySelectorAll('form[method=post]').forEach(function (f) { var i = document.createElement('input'); i.type = 'hidden'; i.name = 'pant'; i.value = tx; f.appendChild(i); });
})();
</script>
<?php // 2.431 (l'usuari: «fer l'entrada per a Android»): en un Android, el service worker de l'app fleca360 (perquè el Chrome la deixi instal·lar) ?>
<script>(function () { let m = null; try { m = sessionStorage.getItem('tpv_fora'); sessionStorage.removeItem('tpv_fora'); } catch (e) {} if (!m) return;   // 2.433: la caixa que l'Oficina ha tret (tpvweb/caja.php)
  const d = document.createElement('div'); d.setAttribute('role', 'alert'); d.style.cssText = 'position:fixed;left:50%;top:8px;transform:translateX(-50%);z-index:9999;background:#fff3cd;color:#000;border:2px solid #c98a00;border-radius:10px;padding:12px 18px;font:700 18px system-ui,sans-serif;box-shadow:0 4px 16px #0004;max-width:92vw;text-align:center';
  d.textContent = '🔒 ' + m; d.onclick = () => d.remove(); document.body.appendChild(d); setTimeout(() => d.remove(), 30000); })();</script>
<script>if (/Android/i.test(navigator.userAgent) && 'serviceWorker' in navigator) navigator.serviceWorker.register('../app-sw.js', {scope: '../'}).catch(function () {});</script>
<script src="assets/erp.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script></body></html>
