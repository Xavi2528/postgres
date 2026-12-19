<?php
// Entrada a l'Oficina. De moment, amb la mateixa clau que el TPV (més endavant, amb els usuaris de la central).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/obrador.php';   // 24/11/2026 (l'usuari): a l'Obrador, primer es tria l'OBRADOR (proveïdors amb «Obrador» actiu) i després el treballador
$err = '';
// Entrada triada a la portada (20/11/2026): Oficina o Obrador (sense res = segons el terminal i el treballador)
$m = in_array($_REQUEST['m'] ?? '', ['oficina', 'obrador'], true) ? (string)$_REQUEST['m'] : '';
// 2.239 (30/11/2026, l'usuari: «cuando entramos nos ha de pedir terminal y contraseña»): primer l'entrada per número de terminal (entrada.php),
// quan està activada (Empresa › Terminal › icona de la clau: «Entrada per número de terminal obligatòria»)
require_once __DIR__ . '/inc/entrada.php';
// 2.393: l'entrada sap on es vol anar (?vol=obr|ofi): un ordinador fix d'un altre lloc demana el terminal nou (instal_term.php)
// 2.843 (19/12/2026, l'usuari: «esta no es la entrada al programa, lo tendrías de eliminar»): un aparell que encara no és cap terminal no veu mai aquesta pantalla
// (usuari i clau amb la sol·licitud d'alta): va a l'entrada per terminal, encara que no sigui obligatòria. Els que ja són terminals hi entren com sempre.
if (!in_array(ent_pas(), ['obr', 'ofi', 'adm'], true) && (ent_obligatoria() || (!ent_sense_terminals() && !terminal_aparell_oficina()))) { header('Location: entrada.php' . ($m === 'obrador' ? '?vol=obr' : ($m === 'oficina' ? '?vol=ofi' : ''))); exit; }
$obs = []; if ($m === 'obrador') { try { $obs = prov_obradors(); } catch (Throwable $e) { $obs = []; } }
$obrTriat = (int)($_POST['obr'] ?? 0); if (!array_filter($obs, fn($o) => $o['c'] === $obrTriat)) $obrTriat = count($obs) === 1 ? $obs[0]['c'] : 0;
// Terminal = AQUEST aparell (20/11/2026): només entra un aparell autoritzat a la fitxa de terminals (Oficina o obrador).
// Si no ho està, amb una clau bona s'envia la sol·licitud d'alta i a l'Oficina surt l'avís; amb la llau mestra s'autoritza a l'instant.
$controlAparell = terminal_te_us();                                     // sense les columnes noves (no s'han pogut crear) es fa com abans
// 2.243 (l'usuari: empresa nova en bucle): sense cap terminal encara no es controla l'aparell; sense terminals ni treballadors, s'entra sense contrasenya
if ($controlAparell && ent_sense_terminals()) $controlAparell = false;
$arrencada = ent_arrencada();
// 2.623: a les altres empreses de la web s'hi arriba des de l'entrada de qualsevol: el primer treballador es crea amb la llave maestra, mai sense contrasenya
$arrMestra = $arrencada && !in_array(empw_ara(), ['', '0'], true); if ($arrMestra) $arrencada = false;
if ($arrencada && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['primer'])) {
    csrf_check(); session_regenerate_id(true);
    $_SESSION = ['ok' => 1, 'vist' => time(), 'usuari' => 'Inicial', 'emp' => empresa_entrada(), 'nega' => [], 'mestra' => 1];
    registre('entrar', 'empresa nova sense treballadors: entrada inicial sense contrasenya'); ent_consumir();
    header('Location: treballadors.php'); exit;
}
$aparell = $controlAparell ? terminal_aparell_oficina() : null;
// 2.548: fora el pas antic per la galeta erp_term (qualsevol es podia quedar un terminal sense aparell només escrivint-ne el número)
// 2.241 (30/11/2026, l'usuari: «esta pantalla debe desaparecer»): si s'ha entrat per l'entrada de terminal (entrada.php), el terminal ja és
// el de la galeta f360_ent: no surt l'avís «aquest ordinador encara no és cap terminal autoritzat» ni la sol·licitud d'alta; només usuari i clau
$viaEnt = $controlAparell && ent_pas() !== '';
if ($viaEnt && ($pT = seg_pas())) {
    try { $rT = q1('SELECT * FROM terminal WHERE em_ter = ?', [$pT['ter']]); if ($rT) $aparell = $rT; else $viaEnt = false; } catch (Throwable $e) { $viaEnt = false; }
} else $viaEnt = false;
// Nom del treballador quan s'escriu l'usuari (21/11/2026): només a un aparell ja autoritzat (que no serveixi per endevinar noms des de fora)
if (isset($_GET['nom'])) {
    $u = trim((string)$_GET['nom']); $n = '';
    if ($u !== '' && (!$controlAparell || $aparell)) {
        try { $r = ctype_digit($u) ? q1('SELECT g_des, g_baja FROM trabajo WHERE g_cod = ?', [(int)$u]) : q1('SELECT g_des, g_baja FROM trabajo WHERE UPPER(TRIM(g_des)) = UPPER(?) LIMIT 1', [$u]);
              if ($r && treb_actiu($r)) $n = (string)$r['g_des']; } catch (Throwable $e) {}
    }
    json_out(['n' => $n]);
}
// 2.768 (l'usuari: «en la entrada de trabajadores falta poner un buscar, por si no saben su código»): 🔍 BUSCAR pel nom → llista de noms
// i codis (com a molt 30). Igual que ?nom, només a un aparell ja autoritzat (que des de fora no es puguin treure els noms) i a partir de 2 lletres.
if (isset($_GET['cerca'])) {
    $u = trim((string)$_GET['cerca']); $l = [];
    if (mb_strlen($u) >= 2 && (!$controlAparell || $aparell)) {
        try { foreach (q("SELECT g_cod, g_des, g_baja FROM trabajo WHERE UPPER(g_des) LIKE UPPER(?) AND TRIM(COALESCE(g_cla, '')) <> '' ORDER BY g_des LIMIT 60", ['%' . $u . '%']) as $r)
                  if (treb_actiu($r) && count($l) < 30) $l[] = ['c' => (int)$r['g_cod'], 'n' => trim((string)$r['g_des'])]; } catch (Throwable $e) {}
    }
    json_out(['l' => $l, 'no' => $controlAparell && !$aparell ? 1 : 0]);
}
// 2.57 (l'usuari): l'obrador d'aquest terminal (Empresa > Terminal, «Prov.») ja surt triat
if (!$obrTriat && $aparell && ($pv = (int)($aparell['em_prov'] ?? 0)) && array_filter($obs, fn($o) => $o['c'] === $pv)) $obrTriat = $pv;
$terms = $controlAparell ? [] : terminals(true);
$termTriat = (int)($_POST['term'] ?? ($_COOKIE['erp_term'] ?? 0)); if ($terms && !isset($terms[$termTriat])) $termTriat = (int)array_key_first($terms);
/** $mode: 'oficina' / 'obrador' segons el treballador i el terminal; null = pel terminal (llau mestra, clau general). */
$posaTerm = function (?string $mode = null) use (&$aparell, $terms, $termTriat, $obrTriat) {
    $t = $aparell ? (int)$aparell['em_ter'] : ($terms ? $termTriat : 0); if (!$t) return;
    $_SESSION['term'] = $t; if ($aparell) terminal_apuntar($t);
    $tr = terminal_actual(); if ($tr && ($mode === 'obrador' || ($mode === null && term_es_obrador($tr)))) { $_SESSION['obrador'] = 1; try { if (in_array((int)date('Y'), anys_empresa(empresa_actual()), true)) $_SESSION['any'] = (int)date('Y'); } catch (Throwable $e) {}
        if ($obrTriat) $_SESSION['obr'] = $obrTriat; }   // l'obrador triat en entrar (Fabricació treballa amb aquest)
    setcookie('erp_term', (string)$t, ['expires' => time() + 3 * 365 * 86400, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']); };
// 2.53 (l'usuari: a l'Obrador, sense terminal, no s'enviava l'alta): l'aparell ja és un terminal (p. ex. el PC de l'Oficina) però no té
// la marca de l'entrada triada → també s'envia la sol·licitud (abans només sortia l'error i no s'enviava res)
$faltaMarcaAp = fn(): bool => !$viaEnt && $controlAparell && $aparell && (($m === 'obrador' && !term_es_obrador($aparell)) || ($m === 'oficina' && (int)($aparell['em_ofi'] ?? 0) !== 1));
/** Aparell sense autoritzar (o sense la marca d'Obrador / Oficina) i clau bona: s'envia la sol·licitud (no s'entra). */
$demanar = function () use ($controlAparell, &$aparell, &$okDesb, $m, $faltaMarcaAp): bool {
    if (!$controlAparell || ($aparell && !$faltaMarcaAp())) return false;
    $pc = trim((string)($_POST['pc'] ?? '')); $us = trim((string)($_POST['usuari'] ?? ''));
    if ($pc === '' && $aparell) $pc = trim((string)($aparell['em_pc'] ?? ''));
    // 2.58 (l'usuari): on entrarà l'aparell (caselles Botiga / Oficina / Obrador); la botiga, si es marca Botiga
    $usos = array_values(array_intersect(['TPV', 'OFI', 'OBR'], array_map('strval', (array)($_POST['usos'] ?? []))));
    $tieS = trim((string)($_POST['us_tie'] ?? '')); $tieN = in_array('TPV', $usos, true) && $tieS !== '' ? (int)$tieS : null;
    if (in_array('TPV', $usos, true) && $tieN === null) $usos = array_values(array_diff($usos, ['TPV']));   // sense botiga triada no es pot fer caixa
    terminal_demanar($m === 'obrador' ? 'OBR' : 'OFI', $tieN, $aparell ? (int)$aparell['em_ter'] : null, $pc !== '' ? $pc : mb_substr(aparell_tipus(), 0, 20), $pc, $us, $usos);
    $on = $m === 'obrador' ? 'l\'Obrador' : 'l\'Oficina';
    $okDesb = 'Aquest ordinador encara no està autoritzat per entrar a ' . $on . '. S\'ha enviat la sol·licitud: quan l\'autoritzin (Empresa > Terminal) podràs entrar.';
    return true;
};
$okDesb = isset($_GET['autoritzat']) && $aparell ? 'Aquest ordinador ja està autoritzat. Ara entra amb el teu usuari i la teva clau.' : '';
/** Llau mestra: aquest ordinador queda autoritzat ara mateix com a terminal d'Oficina (o d'Obrador). Torna el número de terminal. */
$altaMestra = function () use ($m, &$aparell): int {
    $pc = mb_substr(trim((string)($_POST['pc'] ?? '')), 0, 40);
    $us = $m === 'obrador' ? 'em_obr' : 'em_ofi';
    // un aparell = UN terminal amb diversos usos: si ja és un terminal (p. ex. una caixa de botiga), s'hi afegeix l'ús
    $meu = q1('SELECT em_ter FROM terminal WHERE em_disp = ? ORDER BY em_ter LIMIT 1', [disp_token()]);
    if ($meu) { $n = (int)$meu['em_ter']; ex("UPDATE terminal SET $us = 1, em_pc = COALESCE(em_pc, ?) WHERE em_ter = ?", [$pc !== '' ? $pc : null, $n]); }
    else { $n = (int)(q1('SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM terminal')['n'] ?? 1);
        ex("INSERT INTO terminal (em_ter, em_des, $us, em_pc, em_emp, em_any) VALUES (?, ?, 1, ?, ?, ?)", [$n, mb_substr($pc !== '' ? $pc : ($m === 'obrador' ? 'Obrador ' : 'Oficina ') . $n, 0, 20), $pc !== '' ? $pc : null, (string)cfg('empresa'), (string)date('Y')]); }
    terminal_apuntar($n); $aparell = terminal_aparell_oficina();
    return $n;
};
/** Entra el treballador ja comprovat (usuari i clau bons, aparell autoritzat i amb permís en aquest terminal). */
$entraTreb = function (array $tr, string $mode) use ($posaTerm): void {
    session_regenerate_id(true);
    $_SESSION = ['ok' => 1, 'vist' => time(), 'usuari' => (string)$tr['g_des'], 'treb' => (int)$tr['g_cod'], 'emp' => empresa_entrada(),
                 'nega' => pagines_negades((string)($tr['g_ac'] ?? ''), isset($tr['g_acn']) ? (string)$tr['g_acn'] : null)];
    $posaTerm($mode); registre('entrar', $mode); ent_consumir(); header('Location: index.php'); exit;
};
$echar = [];   // 25/11/2026: sessions obertes del treballador que vol entrar (es pregunta si es tanquen)
/** Programa de la taula actius segons on s'entra: Obrador 'OBR', Oficina 'OFI' (la vigilància és per programa). */
$appDe = fn(string $mode): string => $mode === 'obrador' ? 'OBR' : 'OFI';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['echar'])) {   // «Tancar l'altra sessió i entrar»
    csrf_check();
    $p = $_SESSION['echar_pend'] ?? null; unset($_SESSION['echar_pend']);
    $tr = is_array($p) && (int)($p['until'] ?? 0) >= time() ? q1('SELECT * FROM trabajo WHERE g_cod = ?', [(int)$p['treb']]) : null;
    if (!$tr || !treb_actiu($tr)) $err = 'Ha passat massa estona. Torna a escriure l\'usuari i la clau.';
    else {
        // 25/11/2026 (l'usuari: no quedava reflectit): al registre, quina sessió s'ha tret (terminal, aparell i hora d'entrada)
        $appE = $appDe((string)$p['mode']);
        $desc = implode('; ', array_map(fn($d) => ($d['terminal'] ? 'terminal ' . (int)$d['terminal'] . ' ' : '') . ($d['aparell'] ? $d['aparell'] . ' ' : '') . 'des de ' . date('d/m H:i', strtotime((string)$d['entrada'])),
                 actius_de_treb((int)$tr['g_cod'], $appE))) ?: 'cap sessió activa';
        try { ex('DELETE FROM actius WHERE treb = ? AND app = ?', [(int)$tr['g_cod'], $appE]); } catch (Throwable $e) { error_log('erpweb echar: ' . $e->getMessage()); }   // les altres sessions ho veuen i en surten
        registre('tancar_sessio', 'en entrar ha tret la seva altra sessió ' . ($appE === 'OBR' ? 'de l\'Obrador' : 'de l\'Oficina') . ': ' . $desc, (string)$tr['g_des']);
        $entraTreb($tr, (string)$p['mode']);
    }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['clau_alta'])) {
    // 2.168 (l'usuari: «al entrar en cangirabent.es no me da de alta los terminales con la llave maestra»; «tendría de tener la clau en las tres
    // entradas»): icona 🔑 Clau, com a la caixa: amb la llau mestra aquest ordinador queda donat d'alta com a terminal d'Oficina / Obrador
    csrf_check();
    if (freno_bloqueado('mestra')) $err = 'Massa intents amb la llave mestra. Espera 15 minuts.';
    elseif (!es_maestra((string)($_POST['maestra'] ?? ''))) { freno_fallo('mestra'); usleep(600000); $err = 'Llave mestra incorrecta.'; }
    else {
        freno_ok('mestra');
        if (!$controlAparell) $okDesb = 'En aquesta instal·lació no cal donar d\'alta l\'ordinador: entra amb el teu usuari i la teva clau.';
        elseif ($aparell && !$faltaMarcaAp()) $okDesb = 'Aquest ordinador ja és el terminal ' . (int)$aparell['em_ter'] . ' (' . trim((string)$aparell['em_des']) . '). Entra amb el teu usuari i la teva clau.';
        else { $n = $altaMestra(); registre('terminal_autoritzat', 'llau mestra (icona Clau) · terminal ' . $n . ' · ' . ($m === 'obrador' ? 'Obrador' : 'Oficina')); header('Location: login.php?autoritzat=1' . ($m !== '' ? '&m=' . $m : '')); exit; }
    }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['desbloquear'])) {   // entrada bloquejada: es treu amb la llave mestra (fre propi)
    csrf_check();
    if (!freno_bloqueado('mestra') && es_maestra((string)($_POST['maestra'] ?? ''))) { freno_ok('mestra'); freno_ok(); $okDesb = 'Entrada desbloquejada. Ja pots entrar.'; }
    else { if (!freno_bloqueado('mestra')) freno_fallo('mestra'); usleep(600000); $err = freno_bloqueado('mestra') ? 'Massa intents amb la llave mestra. Espera 15 minuts.' : 'Llave mestra incorrecta.'; }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    // 25/11/2026 (norma general de l'usuari: a qualsevol pantalla, amb la llave maestra se segueix endavant): la llave escrita a «Usuari»
    // compta com a llave maestra (si no és el codi d'un treballador; els intents fallits ja els compta el fre de l'entrada)
    $u0 = trim((string)($_POST['usuari'] ?? ''));
    if ($u0 !== '' && !freno_bloqueado() && !(ctype_digit($u0) && q1('SELECT 1 x FROM trabajo WHERE g_cod = ?', [(int)$u0])) && es_maestra($u0)) { $_POST['clave'] = $u0; $_POST['usuari'] = ''; }
    if (freno_bloqueado()) { usleep(600000); http_response_code(429); $err = 'Massa intents. Espera 15 minuts.'; }
    elseif ($obs && !$obrTriat && (!$controlAparell || $aparell)) { $err = 'Primer tria l\'obrador.'; }
    elseif (es_maestra((string)($_POST['clave'] ?? ''))) {
        // Llave maestra: entra amb el treballador escrit (si existeix) i sense límits de permisos
        $us = trim((string)($_POST['usuari'] ?? '')); $tm = null;
        try { if ($us !== '') $tm = ctype_digit($us) ? q1('SELECT g_cod, g_des FROM trabajo WHERE g_cod = ?', [(int)$us]) : q1('SELECT g_cod, g_des FROM trabajo WHERE UPPER(TRIM(g_des)) = UPPER(?) ORDER BY g_cod LIMIT 1', [$us]); } catch (Throwable $e) {}
        freno_ok();
        // 1.58 (l'usuari): també si l'aparell ja és terminal però li falta la marca de l'entrada triada (p. ex. el PC de l'Oficina, a l'Obrador)
        $faltaMarca = !$viaEnt && $aparell && (($m === 'obrador' && !term_es_obrador($aparell)) || ($m === 'oficina' && (int)($aparell['em_ofi'] ?? 0) !== 1));
        if ($controlAparell && (!$aparell || $faltaMarca)) {   // llau mestra: aquest ordinador queda autoritzat ara mateix com a terminal d'Oficina (o d'Obrador)
            $n = $altaMestra();
            // 22/11/2026 (l'usuari): la llau mestra només autoritza l'aparell; per entrar cal el teu usuari i la teva clau
            // (si encara cap treballador no pot entrar amb la seva clau, es continua entrant com abans perquè ningú no quedi fora)
            if (!clau_general_activa()) {
                registre('terminal_autoritzat', 'llau mestra · terminal ' . $n);
                header('Location: login.php?autoritzat=1' . ($m !== '' ? '&m=' . $m : '')); exit;
            }
        }
        session_regenerate_id(true);
        $_SESSION = ['ok' => 1, 'vist' => time(), 'usuari' => mb_substr($tm ? (string)$tm['g_des'] : ($us !== '' ? $us : 'Mestra'), 0, 20), 'emp' => empresa_entrada(), 'nega' => [], 'mestra' => 1] + ($tm ? ['treb' => (int)$tm['g_cod']] : []);
        $tm2 = $aparell ?: terminal_per_codi($termTriat);
        $mm = $m === 'obrador' ? (term_es_obrador($tm2) ? 'obrador' : 'oficina') : ($m === 'oficina' ? 'oficina' : null);
        $posaTerm($mm); registre('entrar', 'llau mestra' . ($mm ? ' · ' . $mm : '')); ent_consumir(); header('Location: index.php'); exit;
    } elseif ($tr = treballador_ok((string)($_POST['usuari'] ?? ''), (string)($_POST['clave'] ?? ''))) {
        // Treballador (com FACWIN): el seu nom, el seu semàfor de permisos i el seu correu
        freno_ok();
        // Ha de poder entrar en AQUEST terminal: Oficina (treballador amb Oficina) o obrador (treballador d'obrador o d'Oficina)
        $tRow = $aparell ?: ($terms ? terminal_per_codi($termTriat) : null);
        $mode = treb_mode($tr, $tRow);
        if ($m === 'obrador') $mode = (term_es_obrador($tRow) && (!empty($tr['g_ob']) || !empty($tr['g_ofi']))) ? 'obrador' : '';
        if ($m === 'oficina') $mode = (!empty($tr['g_ofi']) && (!$tRow || (int)($tRow['em_ofi'] ?? 0) === 1 || (!term_es_obrador($tRow) && (int)($tRow['em_tpv'] ?? 0) === 0))) ? 'oficina' : '';
        $potTreb = $m === 'obrador' ? (!empty($tr['g_ob']) || !empty($tr['g_ofi'])) : ($m === 'oficina' ? !empty($tr['g_ofi']) : true);
        if ((!$aparell || $potTreb) && $demanar()) { registre('sol·licitud', 'aparell sense autoritzar', (string)$tr['g_des']); }
        elseif ($mode === '') { registre('entrar_no', 'sense permís en aquest terminal', (string)$tr['g_des']); $err = $m === 'obrador' ? 'No es pot entrar a l\'Obrador: el terminal ha de tenir marcat Obrador (Empresa > Terminal) i el treballador també (Empresa > Treballadors). Amb la llau mestra a la Clau, aquest ordinador queda marcat per a l\'Obrador ara mateix.' : 'Aquest treballador no té permís per entrar en aquest terminal (Empresa > Treballadors: Oficina / Obrador).'; }
        // 25/11/2026 (l'usuari): un usuari només pot ser dins una vegada a cada programa (Oficina o Obrador): si ja hi és, es pregunta si es tanca l'altra sessió
        elseif ($dins = actius_de_treb((int)$tr['g_cod'], $appDe($mode))) { $echar = $dins; $_SESSION['echar_pend'] = ['treb' => (int)$tr['g_cod'], 'mode' => $mode, 'until' => time() + 300]; }
        else $entraTreb($tr, $mode);
    } elseif (clave_ok((string)($_POST['clave'] ?? '')) && !clau_general_activa()) {
        freno_fallo(); usleep(600000); $err = 'La clau general ja no serveix: entra amb el teu usuari i la teva clau.';
    } elseif (clave_ok((string)($_POST['clave'] ?? ''))) {
        // Clau general (la de la Caixa): responsable, sense límits. Només mentre cap treballador no pugui entrar a l'Oficina amb la seva clau.
        freno_ok();
        if (!$demanar()) { session_regenerate_id(true);
        $_SESSION = ['ok' => 1, 'vist' => time(), 'usuari' => mb_substr(trim((string)($_POST['usuari'] ?? '')), 0, 20), 'emp' => empresa_entrada(), 'nega' => []];
        $posaTerm($m === 'oficina' ? 'oficina' : null); registre('entrar', 'clau general'); ent_consumir(); header('Location: index.php'); exit; }
    } else { freno_fallo(); registre('entrar_error', 'usuari o clau incorrectes', mb_substr(trim((string)($_POST['usuari'] ?? '')), 0, 40)); usleep(600000); $err = 'Usuari o clau incorrectes.'; }
}
// 1.54 (l'usuari): els usuaris de l'Oficina (o de l'Obrador) com a ICONES a la pantalla; en tocar-ne un es demana la contrasenya.
// Més de 20: es demana el nom (com abans). Només en un aparell ja autoritzat (que des de fora no es vegin els noms).
$usus = [];
if (!$controlAparell || $aparell) {
    try { $usus = q("SELECT g_cod, g_des FROM trabajo WHERE " . ($m === 'obrador' ? '(COALESCE(g_ob, 0) = 1 OR COALESCE(g_ofi, 0) = 1)' : 'COALESCE(g_ofi, 0) = 1')
                    . " AND (g_baja IS NULL OR g_baja > CURDATE()) AND TRIM(COALESCE(g_cla, '')) <> '' ORDER BY g_des LIMIT 21"); } catch (Throwable $e) { $usus = []; }
    if (count($usus) > 20) $usus = [];
}
?><!doctype html><html lang="ca" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Oficina - fleca360</title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>"><?= ERP_APP_HEAD ?></head>
<body class="entrar">
<?php if ($echar): // 25/11/2026 (l'usuari): el treballador ja és dins en un altre lloc → tancar aquella sessió i entrar ara mateix
    $nomApp = ['TPV' => 'Caixa', 'OFI' => 'Oficina', 'OBR' => 'Obrador']; ?>
<?php // 25/11/2026 (l'usuari): l'avís surt AL MIG de la pantalla, per sobre de tot (abans quedava amagat a dalt) ?>
<div style="position:fixed;inset:0;z-index:1000;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.5);padding:12px;overflow:auto">
<form method="post" class="caixa" style="border:3px solid #b3261e;margin:auto;width:min(760px,96vw);max-width:none;box-shadow:0 10px 40px rgba(0,0,0,.4)">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="m" value="<?= h($m) ?>"><input type="hidden" name="obr" value="<?= (int)$obrTriat ?>"><input type="hidden" name="echar" value="1">
<h2 style="margin:0 0 6px;color:#b3261e">⚠️ <?= h((string)($tr['g_des'] ?? 'Aquest usuari')) ?> ja és dins <?= $m === 'obrador' ? 'de l\'Obrador' : 'de l\'Oficina' ?></h2>
<ul style="margin:0 0 8px;padding-left:20px"><?php foreach ($echar as $d) echo '<li><b>' . h($nomApp[$d['app']] ?? $d['app']) . '</b>'
    . ($d['tienda'] ? ' · botiga ' . (int)$d['tienda'] : '') . ($d['terminal'] ? ' · terminal ' . (int)$d['terminal'] : '') . ($d['aparell'] ? ' · ' . h($d['aparell']) : '')
    . ' · des de ' . h(date('d/m H:i', strtotime((string)$d['entrada']))) . ' (darrer moviment ' . h(date('H:i', strtotime((string)$d['ult']))) . ')</li>'; ?></ul>
<p style="margin:0 0 10px">Un usuari només pot ser dins una vegada a cada programa. Si ets tu (per exemple, s'hi va quedar per un error), tanca aquella sessió i entra ara.</p>
<p style="margin:0"><button type="submit" autofocus style="background:#b3261e;color:#fff">Tancar l'altra sessió i entrar</button> &nbsp; <a href="login.php<?= $m !== '' ? '?m=' . h($m) : '' ?>">Cancel·lar</a></p>
<?php // 25/11/2026 (l'usuari): si s'ha tancat amb la X, el programa no sap que ha sortit i la sessió queda oberta ?>
<p style="margin:12px 0 0;padding:8px 10px;background:#fff4cc;border:1px solid #e0b400;border-radius:4px">⚠️ <b>No sortiu del programa amb la X de la pantalla.</b> Així el programa no sap que heu sortit i la sessió queda oberta. Sortiu sempre amb el botó <b>SORTIR</b>.</p></form></div>
<?php endif; ?>
<form method="post" class="caixa<?= $usus || ($obs && (!$controlAparell || $aparell)) ? ' ambusus' : '' ?><?= $m === 'obrador' ? ' entobrador' : '' ?>" autocomplete="off">
<h1 class="ambsurt"><?= $m === 'obrador' ? 'Obrador' : 'Oficina' ?><?php /* 2.373 (l'usuari): el domini a l'entrada i a la sortida */ ?> <small class="domini" style="font-weight:400;color:#555">· <?= h(empw_ara() !== '' ? base_nom() : domini_web()) ?><?php
  // 2.414 (l'usuari: «a l'entrada, al costat de l'empresa, ha de sortir el terminal»): el terminal d'aquest aparell
  $tEnt = null; try { $tEnt = q1('SELECT em_ter, em_des FROM terminal WHERE em_disp = ? ORDER BY COALESCE(em_fix, 0) DESC, em_ter LIMIT 1', [disp_token()]); } catch (Throwable $e) {}
  if ($tEnt) echo ' · <b style="color:#000">🖥 Terminal ' . (int)$tEnt['em_ter'] . ' ' . h(trim((string)$tEnt['em_des'])) . '</b>'; ?></small><a class="bsurt" href="../adeu.php" title="Sortir del programa"><?= icona_f('sortir', 26) ?><span>Sortir</span></a></h1><input type="hidden" name="m" value="<?= h($m) ?>">
<?php if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<?php if ($arrMestra): ?><p style="border:2px solid #2e7d32;background:#eef8ee;border-radius:10px;padding:10px 14px;color:#000"><b>🆕 Empresa nova: encara no hi ha cap treballador.</b><br>Posa la llave maestra a «Clau» per entrar i crear el primer.</p><?php endif; ?>
<?php if ($arrencada): // 2.243: empresa nova, sense cap treballador ni terminal ?>
<div style="border:2px solid #2e7d32;background:#eef8ee;border-radius:10px;padding:10px 14px;margin:6px 0 12px;color:#000">
 <b>🆕 Empresa nova: encara no hi ha cap treballador.</b><br>Entra sense contrasenya per crear el primer (posa-li una clau i marca «Oficina»). Després, a Empresa › Terminal, dona d'alta els terminals.
 <button name="primer" value="1" formnovalidate style="display:block;margin-top:8px;background:#c8e6c9;color:#000;border:2px solid #2e7d32;font-weight:700;padding:8px 14px">➜ Entrar per crear el primer treballador</button></div>
<?php endif; ?>
<?php // 24/11/2026: a l'Obrador, primer l'OBRADOR (proveïdors amb «Obrador» actiu) com a icones; després, els treballadors
if ($obs && (!$controlAparell || $aparell)): ?>
<input type="hidden" name="obr" id="obr" value="<?= $obrTriat ?: '' ?>">
<div class="entobrs" id="entobrs"><p class="enttit">1. <?= h('Obrador') ?><?php if (count($obs) > 1): ?> <small class="entcanvi">(toca'l per canviar)</small><?php endif; ?></p><div class="entusus"><?php foreach ($obs as $o) echo '<button type="button" class="entusu entobr' . ($o['c'] === $obrTriat ? ' on' : '') . '" data-c="' . $o['c'] . '"><span class="ic" aria-hidden="true">🏭</span>' . h($o['d'] ?: 'Obrador ' . $o['c']) . '<small class="entalm">' . h($o['alm'] ? 'Magatzem ' . $o['alm'] . ($o['almd'] !== '' ? ' · ' . $o['almd'] : '') : 'Sense magatzem') . '</small></button>'; ?></div></div>
<?php if ($usus): ?><p class="enttit enttit2">2. <?= h('Treballador') ?></p><?php endif; ?>
<script>
// tocar un obrador: queda triat i es passa als treballadors (sense obrador triat, no es mostren)
// 2.57 (l'usuari): amb l'obrador triat només es veu aquell (Usuari i Clau a la dreta); tocar-lo torna a mostrar tots per canviar
document.addEventListener('DOMContentLoaded', function () {
  var f = document.getElementById('entobrs').closest('form'), h = document.getElementById('obr');
  function estat() { f.classList.toggle('senseobr', !h.value); }
  document.querySelectorAll('.entobr').forEach(function (b) { b.addEventListener('click', function () {
    if (h.value === b.dataset.c && !f.classList.contains('canvi') && document.querySelectorAll('.entobr').length > 1) { f.classList.add('canvi'); return; }
    f.classList.remove('canvi');
    h.value = b.dataset.c; document.querySelectorAll('.entobr').forEach(function (x) { x.classList.toggle('on', x === b); }); estat();
    var u = document.getElementById('usuari'); if (u && !document.querySelector('.entusu:not(.entobr)')) u.focus();
  }); });
  estat();
});
</script>
<?php endif; ?>
<?php if ($usus): ?>
<div class="entusus" role="group" aria-label="Usuaris"><?php foreach ($usus as $u) echo '<button type="button" class="entusu" data-c="' . (int)$u['g_cod'] . '"><span class="ic" aria-hidden="true">👤</span>' . h(trim((string)$u['g_des']) ?: 'Usuari ' . (int)$u['g_cod']) . '</button>'; ?></div>
<script>
// tocar un usuari: el seu codi a «Usuari» (surt el nom) i el cursor a la Clau
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.entusu:not(.entobr)').forEach(function (b) { b.addEventListener('click', function () {
    var u = document.getElementById('usuari'), c = document.querySelector('input[name=clave]');
    u.value = b.dataset.c; u.dispatchEvent(new Event('input', {bubbles: true}));
    document.querySelectorAll('.entusu:not(.entobr)').forEach(function (x) { x.classList.toggle('on', x === b); });
    if (c) { c.value = ''; c.focus(); }
  }); });
});
</script>
<?php endif; ?>
<label>Usuari<input name="usuari" id="usuari" value="<?= h($_POST['usuari'] ?? '') ?>" maxlength="25" autofocus placeholder="codi o nom del treballador" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore></label><?php // 1.54: sense la llista d'usuaris/contrasenyes desats del navegador ?>
<p class="nomtreb" id="nomtreb" aria-live="polite"></p>
<?php if (!$controlAparell || $aparell): ?>
<button type="button" id="cercaBt" class="entcerca">🔍 Buscar el meu nom</button>
<div id="cercaP" class="entcercap" hidden><input id="cercaQ" placeholder="Escriu una part del teu nom" autocomplete="off" spellcheck="false" data-lpignore="true" data-1p-ignore data-tecflot><div id="cercaL"></div></div>
<style>.entcerca{width:auto;align-self:flex-start;background:#fff;color:#000;border:2px solid #9db6dc;font-size:16px;padding:6px 12px;margin:0 0 6px}
.entcercap{border:2px solid #e3d3b8;border-radius:8px;padding:8px;margin:0 0 8px;background:#fffaf0}.entcercap input{width:100%;box-sizing:border-box;font-size:20px;padding:6px 8px}
#cercaL{display:flex;flex-direction:column;gap:4px;margin-top:6px;max-height:40vh;overflow:auto}#cercaL button{text-align:left;background:#fff;color:#000;border:1px solid #ccc;font-size:18px;padding:8px 10px}
#cercaL button b{display:inline-block;min-width:4ch}#cercaL p{margin:4px 0;color:#555}</style>
<script>
(function () {
  var bt = document.getElementById('cercaBt'), p = document.getElementById('cercaP'), q = document.getElementById('cercaQ'), l = document.getElementById('cercaL'), t = null;
  bt.addEventListener('click', function () { p.hidden = !p.hidden; if (!p.hidden) { q.value = ''; l.innerHTML = ''; q.focus(); } });
  function busca() { var v = q.value.trim(); if (v.length < 2) { l.innerHTML = v ? '<p>Escriu almenys 2 lletres.</p>' : ''; return; }
    fetch('login.php?cerca=' + encodeURIComponent(v) + '&m=<?= h($m) ?>', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (q.value.trim() !== v) return;
      l.innerHTML = '';
      if (!d.l || !d.l.length) { l.innerHTML = '<p>No hi ha cap treballador amb aquest nom (o encara no té contrasenya).</p>'; return; }
      d.l.forEach(function (x) { var b = document.createElement('button'); b.type = 'button'; b.innerHTML = '<b></b> '; b.firstChild.textContent = x.c; b.appendChild(document.createTextNode(x.n));
        b.addEventListener('click', function () { var u = document.getElementById('usuari'), c = document.querySelector('input[name=clave]');
          u.value = x.c; u.dispatchEvent(new Event('input', {bubbles: true})); p.hidden = true; if (c) { c.value = ''; c.focus(); } });
        l.appendChild(b); });
    }).catch(function () {}); }
  q.addEventListener('input', function () { clearTimeout(t); t = setTimeout(busca, 250); });
  q.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); var b = l.querySelector('button'); if (b && l.querySelectorAll('button').length === 1) b.click(); else busca(); } if (ev.key === 'Escape') { ev.stopPropagation(); p.hidden = true; } });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'F2') { ev.preventDefault(); bt.click(); } });   // regla 2.531: F2 busca
})();
</script>
<?php endif; ?>
<script>
// En escriure l'usuari: surt el nom del treballador; Enter passa a la Clau (21/11/2026)
(function () {
  var u = document.getElementById('usuari'), n = document.getElementById('nomtreb'), t = null;
  function mira() { var v = u.value.trim(); if (!v) { n.textContent = ''; return; }
    fetch('login.php?nom=' + encodeURIComponent(v) + '&m=<?= h($m) ?>', { credentials: 'same-origin' }).then(function (r) { return r.json(); })
      .then(function (d) { if (u.value.trim() === v) { n.textContent = d.n || ''; n.classList.toggle('no', !d.n); } }).catch(function () {}); }
  u.addEventListener('input', function () { clearTimeout(t); t = setTimeout(mira, 250); });
  u.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); mira(); var c = document.querySelector('input[name=clave]'); if (c) c.focus(); } });
  if (u.value.trim()) mira();
})();
</script>
<label>Clau<input name="clave" type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore<?= $err ? ' autofocus' : '' ?>></label><?php // 25/11/2026: sense «required» (la llave maestra a Usuari entra sense clau) · 1.40: text tapat, sense «Desar la contrasenya?» ?>
<?php if ($controlAparell && !$aparell):
    $jaTerm = null; try { $jaTerm = q1('SELECT * FROM terminal WHERE em_disp = ? ORDER BY em_ter LIMIT 1', [disp_token()]); } catch (Throwable $e) {} ?>
<?php if ($jaTerm): ?>
<p class="err" style="max-width:36ch">⚠ <?= h('Aquest ordinador ja és el terminal ' . (int)$jaTerm['em_ter'] . ' (' . $jaTerm['em_des'] . ((int)$jaTerm['em_tpv'] === 1 ? ', caixa de botiga' : '') . '), però no té marcat «' . ($m === 'obrador' ? 'Obrador' : 'Oficina') . '». Amb la llau mestra a la Clau s\'hi afegeix ara mateix; si no, s\'enviarà la sol·licitud.') ?></p>
<?php else: ?>
<p class="mut" style="max-width:34ch">⚠ <?= h('Aquest ordinador (' . aparell_tipus() . ') encara no és cap terminal autoritzat. En entrar s\'enviarà la sol·licitud a l\'Oficina; amb la llau mestra queda autoritzat ara mateix.') ?></p>
<?php endif; ?>
<label>Nom d'aquest ordinador<input name="pc" maxlength="40" value="<?= h($_POST['pc'] ?? '') ?>" placeholder="p. ex. OFICINA-PC1"></label>
<?php elseif ($aparell && $faltaMarcaAp()): ?>
<p class="err" style="max-width:36ch">⚠ <?= h('Aquest ordinador és el terminal ' . (int)$aparell['em_ter'] . ' (' . $aparell['em_des'] . '), però no té marcat «' . ($m === 'obrador' ? 'Obrador' : 'Oficina') . '». En entrar amb el teu usuari i la teva clau s\'enviarà la sol·licitud a l\'Oficina; amb la llau mestra a la Clau s\'hi afegeix ara mateix.') ?></p>
<?php elseif ($aparell && !$viaEnt):   // 2.278 (01/12/2026, l'usuari: «al entrar sigue poniendo el terminal en la pantalla de la oficina, no lo ha de poner»): ja s'ha entrat per terminal ?><p class="mut">Terminal <?= (int)$aparell['em_ter'] ?> · <?= h($aparell['em_des']) ?></p><?php endif; ?>
<?php if ($controlAparell && (!$aparell || $faltaMarcaAp())):   // 2.58 (l'usuari): en demanar l'alta, on entrarà aquest aparell
    $usPost = isset($_POST['usos']) ? (array)$_POST['usos'] : [$m === 'obrador' ? 'OBR' : 'OFI'];
    $botsL = []; try { $botsL = q('SELECT em_cod, em_nom FROM t49ten ORDER BY em_cod'); } catch (Throwable $e) {} ?>
<fieldset class="entusos"><legend>Aquest aparell entrarà a</legend>
<label class="k"><input type="checkbox" name="usos[]" value="TPV"<?= in_array('TPV', $usPost, true) ? ' checked' : '' ?>> Botiga (caixa)</label>
<label class="k"><input type="checkbox" name="usos[]" value="OFI"<?= in_array('OFI', $usPost, true) ? ' checked' : '' ?><?= $m !== 'obrador' ? ' checked onclick="return false"' : '' ?>> Oficina</label>
<label class="k"><input type="checkbox" name="usos[]" value="OBR"<?= in_array('OBR', $usPost, true) ? ' checked' : '' ?><?= $m === 'obrador' ? ' checked onclick="return false"' : '' ?>> Obrador</label>
<label class="entustie">Botiga<select name="us_tie"><option value=""></option><option value="0">0 - Totes les botigues</option><?php foreach ($botsL as $b) echo '<option value="' . (int)$b['em_cod'] . '"' . ((string)($_POST['us_tie'] ?? '') === (string)(int)$b['em_cod'] ? ' selected' : '') . '>' . (int)$b['em_cod'] . ' - ' . h(trim((string)$b['em_nom'])) . '</option>'; ?></select></label>
</fieldset>
<script>(function () { var c = document.querySelector('.entusos input[value=TPV]'), t = document.querySelector('.entustie');
  function v() { t.hidden = !c.checked; } c.addEventListener('change', v); v(); })();</script>
<?php endif; ?>
<?php if ($terms): ?><label>Terminal<select name="term"><?php foreach ($terms as $k => $v) echo '<option value="' . $k . '"' . ($k === $termTriat ? ' selected' : '') . '>' . $k . ' - ' . h($v) . '</option>'; ?></select></label><?php endif; ?>
<button>Entrar</button>
<p class="mut"><a href="activar.php?de=<?= $m === 'obrador' ? 'obrador' : 'oficina' ?>">🔑 No tens contrasenya o no te'n recordes?</a></p>
<p class="mut"><a href="../index.php">← Portada</a> · v<?= h(ERP_VERSION) ?></p>
</form>
<?php if ($m === 'obrador'): // 2.192 (l'usuari: «la entrada del obrador tiene que ser igual que la de la tienda: usuarios y teclado numérico, es un táctil») ?>
<div class="pin-k obpin" id="obPin" hidden><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="del" class="sec">⌫ Esborrar</button><button type="button" data-k="0">0</button><button type="button" data-k="ok" class="okk">Acceptar ⏎</button></div>
<style>
/* com l'entrada de la botiga: a l'esquerra obradors i treballadors (icones); a la dreta Usuari, Clau, Entrar i el teclat numèric */
form.entobrador.obgrid{width:min(1100px,98vw);max-width:none}
.obgrid .obcols{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:18px;align-items:start}
.obgrid .obesq{min-width:0}.obgrid .obdre{border-left:2px solid #e3d3b8;padding-left:16px;display:flex;flex-direction:column;gap:6px}
.obgrid .obdre input{font-size:24px;padding:6px 10px}.obgrid .obdre button:not([data-k]){font-size:20px;padding:10px}
.obgrid .entusu{font-size:18px}
.obpin{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-top:8px;user-select:none;-webkit-user-select:none}
.obpin button{min-height:66px;font:800 30px system-ui,sans-serif;color:#000;background:#fff;border:2px solid #9db6dc;border-radius:8px;cursor:pointer;padding:0;touch-action:manipulation}
.obpin button.sec{font-size:17px;font-weight:700}.obpin button.okk{font-size:17px;font-weight:800;background:#c8efc9;border-color:#2e9d3a;color:#000}
.obpin button:active{background:#ffe3b0}
.obgrid .obdre input.actiu{outline:3px solid #e09a00}
@media (max-width:760px){.obgrid .obcols{grid-template-columns:1fr}.obgrid .obdre{border-left:0;padding-left:0}}
/* 2.297 (01/12/2026, l'usuari, foto de la tauleta: «la pantalla no se adapta al tablet»): pantalles baixes (tauleta 1280×800 amb la barra del
   navegador): tot més compacte i el teclat numèric amb l'alçada que hi càpiga; la llista de treballadors fa scroll a dins */
@media (max-height:860px){
 form.entobrador.obgrid{margin-top:4px!important;margin-bottom:4px!important;padding-top:8px!important;padding-bottom:8px!important}
 form.entobrador.obgrid h1{font-size:24px;margin:0 0 4px}
 .obgrid .obdre{gap:3px}.obgrid .obdre label,.obgrid .obdre p{margin:0}
 .obgrid .obdre input{font-size:20px;padding:4px 8px}
 .obgrid .obdre button:not([data-k]){font-size:18px;padding:6px}
 .obpin{gap:4px;margin-top:4px}
 .obpin button{min-height:clamp(38px, calc((100vh - 340px) / 4), 66px);font-size:24px}
 .obgrid .obesq{max-height:calc(100vh - 80px);overflow:auto}
}
</style>
<script>
(function () {
  var f = document.querySelector('form.entobrador'), k = document.getElementById('obPin'); if (!f || !k) return;
  var u = f.querySelector('input[name=usuari]'), c = f.querySelector('input[name=clave]'); if (!u || !c) return;
  // dues columnes: esquerra = obradors i treballadors; dreta = la resta (Usuari, Clau, Entrar...) + teclat
  var cols = document.createElement('div'); cols.className = 'obcols';
  var esq = document.createElement('div'), dre = document.createElement('div'); esq.className = 'obesq'; dre.className = 'obdre';
  var hiEsq = [].slice.call(f.querySelectorAll(':scope > .entobrs, :scope > .enttit2, :scope > .entusus'));
  if (!hiEsq.length) return;
  var primer = hiEsq[0]; f.insertBefore(cols, primer); cols.appendChild(esq); cols.appendChild(dre);
  hiEsq.forEach(function (x) { esq.appendChild(x); });
  [].slice.call(f.children).forEach(function (x) { if (x === cols || x.tagName === 'H1' || x.tagName === 'SCRIPT' || (x.tagName === 'INPUT' && x.type === 'hidden') || x.classList.contains('err')) return;
    if (x.classList.contains('mut') && x.querySelector('a[href="../index.php"]')) return; dre.appendChild(x); });
  dre.appendChild(k); k.hidden = false; f.classList.add('obgrid');
  // a la pantalla tàctil, sense el teclat del sistema (es fa servir el numèric)
  if (window.matchMedia && matchMedia('(pointer: coarse)').matches) { u.setAttribute('inputmode', 'none'); c.setAttribute('inputmode', 'none'); }
  var camp = document.activeElement === c ? c : u;
  function marca(i) { camp = i; [u, c].forEach(function (x) { x.classList.toggle('actiu', x === i); }); }
  [u, c].forEach(function (i) { i.addEventListener('focus', function () { marca(i); }); });
  // tocar un treballador posa el seu codi i passa a la Clau
  esq.addEventListener('click', function (e) { if (e.target.closest('.entusu:not(.entobr)')) setTimeout(function () { marca(c); }, 0); });
  k.addEventListener('pointerdown', function (e) { var b = e.target.closest('[data-k]'); if (!b) return; e.preventDefault(); var v = b.dataset.k;
    if (v === 'ok') { if (camp === u) { u.dispatchEvent(new Event('input', {bubbles: true})); marca(c); c.focus({preventScroll: true}); return; }
      var s = f.querySelector('button:not([type])'); if (f.requestSubmit) f.requestSubmit(s || undefined); else f.submit(); return; }
    camp.value = v === 'del' ? camp.value.slice(0, -1) : camp.value + v; camp.dispatchEvent(new Event('input', {bubbles: true})); camp.focus({preventScroll: true}); });
  marca(camp);
})();
</script>
<?php endif; ?>
<?php if ($okDesb) echo '<p class="okmsg" role="status" style="text-align:center"><b>✔ ' . h($okDesb) . '</b></p>'; ?>
<?php // 2.168: icona 🔑 Clau (com a l'entrada de la caixa): donar d'alta aquest ordinador amb la llau mestra ?>
<button type="button" id="bclau" class="bclau" title="Clau: donar d'alta aquest ordinador amb la llau mestra" aria-label="Clau">🔑</button>
<dialog id="dclau" class="dclauent"><form method="post" autocomplete="off">
 <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="clau_alta" value="1"><input type="hidden" name="m" value="<?= h($m) ?>">
 <h3>🔑 Clau</h3>
 <p class="mut"><?= h($aparell && !$faltaMarcaAp() ? 'Aquest ordinador ja és el terminal ' . (int)$aparell['em_ter'] . '.' : 'Amb la llau mestra, aquest ordinador queda donat d\'alta ara mateix com a terminal ' . ($m === 'obrador' ? 'de l\'Obrador' : 'de l\'Oficina') . '.') ?></p>
 <?php if (!$aparell): ?><label>Nom d'aquest ordinador<input name="pc" maxlength="40" placeholder="p. ex. OFICINA-PC1"></label><?php endif; ?>
 <label>Llau mestra<span class="clauf"><input name="maestra" type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore required><button type="button" class="ull" title="Veure">👁</button></span></label>
 <p class="botons"><button type="button" class="sec" onclick="this.closest('dialog').close()">Cancel·lar</button> <button>Acceptar</button></p>
</form></dialog>
<style>.bclau{position:fixed;left:8px;top:8px;border:0;background:transparent;font-size:22px;opacity:.3;cursor:pointer;z-index:50}.bclau:hover,.bclau:focus{opacity:1}
 .dclauent{border:1px solid #c9a46b;border-radius:8px;padding:14px 18px;max-width:360px}.dclauent h3{margin:0 0 6px}.dclauent label{display:flex;flex-direction:column;gap:3px;margin:8px 0}
 .dclauent .clauf{display:flex;gap:4px}.dclauent .clauf input{flex:1;font-size:16px}.dclauent .botons{text-align:right;margin:10px 0 0}</style>
<script>(function () {
  var d = document.getElementById('dclau'), b = document.getElementById('bclau'); if (!d || !b) return;
  b.addEventListener('click', function () { d.showModal(); var i = d.querySelector('input[name=pc]') || d.querySelector('input[name=maestra]'); i.focus(); });
  d.querySelector('.ull').addEventListener('click', function () { var i = d.querySelector('input[name=maestra]'); i.classList.toggle('pwd'); i.focus(); });
})();</script>
<?php if (freno_bloqueado()): ?>
<form method="post" class="caixa" autocomplete="off" style="margin-top:12px"><h2>🔒 Entrada bloquejada</h2>
<p>Massa intents fallits. Es desbloqueja sola 15 minuts després de l'últim error, o ara amb la llave mestra:</p>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="desbloquear" value="1">
<label>Llave mestra<input name="maestra" type="text" class="pwd" inputmode="numeric" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore required></label>
<button>🔓 Desbloquejar</button></form>
<?php endif; ?><script src="assets/erp.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script></body></html>
