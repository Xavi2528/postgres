<?php
// Albarà de Venda (com FACWIN): capçalera (sèrie, número, data, client, viatge), línies i totals per tipus d'IVA.
// Els albarans ja facturats (alb_fact) només es poden consultar.
// 1.60: la mateixa pantalla fa les COMANDES DE VENDA (comanda.php: $DOC = 'com'; taules comcab / comlin, inc/comanda.php).
//   Una comanda passada a albarà (alb_fact = l'albarà) només es pot consultar. A l'albarà, el botó Comandes porta les pendents del client.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/albara.php'; require_once __DIR__ . '/inc/enc_hores.php';   // 2.577: enc_marques()
require __DIR__ . '/inc/comanda.php';
require_once __DIR__ . '/inc/previsio_com.php';   // 2.528: la comanda d'una botiga també és la seva PREVISIO FORN (prv_forn)
require_login();
comanda_taula();   // fora de cap transacció (CREATE fa commit)
$COM = ($DOC ?? '') === 'com';
[$TC, $TL, $SELF] = $COM ? ['comcab', 'comlin', 'comanda.php'] : ['albcab', 'alblin', 'albara.php'];
// 2.912: columna lin_gpr (grup de producció triat a la línia), fora de cap transacció
try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = 'lin_gpr'", [$TL])) ex("ALTER TABLE `$TL` ADD COLUMN IF NOT EXISTS lin_gpr INT NULL"); }
catch (Throwable $e) { error_log('erpweb lin_gpr col: ' . $e->getMessage()); }
$any = any_actual();
$k = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? ''));
if ($k === '' && isset($_GET['n'])) {   // Albarà: sèrie + número escrits a la capçalera
    $sn = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['s'] ?? 'A'))) ?: 'A';
    $r = q1("SELECT alb_clave k FROM `$TC` WHERE `any` = ? AND alb_serie = ? AND alb_num = ?", [any_actual(), $sn, (int)$_GET['n']]);
    $k = $r ? (string)$r['k'] : $sn . (int)$_GET['n'];
}
$msg = ''; $err = '';
// Albarà facturat (21/11/2026): bloquejat per la factura; només es pot modificar entrant-hi DES DE LA SEVA FACTURA (?fac=), si la factura
// no està comptabilitzada. En desar es torna a la factura, que es refà amb les línies noves i es recalcula.
$fac = $COM ? '' : preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['fac'] ?? $_POST['fac'] ?? ''));
function fac_modificable(int $any, string $f): bool {
    if ($f === '') return false;
    require_once __DIR__ . '/inc/vf_docs.php'; if (vf_registrat(db(), '', vf_origen_fac($any, $f))) return false;   // 2.546: VeriFactu (apagat)
    require_once __DIR__ . '/inc/factura.php'; if (fac_rect_motiu($any, $f) !== null) return false;   // 2.564: la factura té una rectificativa
    if (fac_enviada($any, $f)) return false;   // 2.661: la factura ja s'ha enviat signada al client
    $fc = q1('SELECT alb_cont FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $f]); if (!$fc || strtoupper((string)$fc['alb_cont']) === 'S') return false;
    // 2.88: l'assentament automàtic (alb_cont 'A', lin_tras exacte '3/clau') no bloqueja: es refà en desar la factura
    if (strtoupper((string)$fc['alb_cont']) === 'A') return !q1('SELECT 1 x FROM diario WHERE `any` = ? AND lin_tras LIKE ? LIMIT 1', [$any, '3/' . $f . '-%']);
    return !q1('SELECT 1 x FROM diario WHERE `any` = ? AND (lin_tras = ? OR lin_tras LIKE ?) LIMIT 1', [$any, '3/' . $f, '3/' . $f . '-%']);   // 3/ = factura de venda (TrasCon.pas)
}

// 2.903 (22/12/2026, l'usuari: «ha de haber la papelera para borrar de tal albarán a tal albarán»): esborrar de cop d'un número a un altre
// d'una sèrie. Demana la contrasenya de qui ho fa (util = esb..., control central 2.513). Se salten els facturats, els rebuts per la botiga
// i els de recompte d'stock (sèrie G): es diu quants.
// 2.904 (l'usuari: «hago intro, no me enseña nada; tendría de ver qué albaranes son, la cabecera al menos»): la llista abans d'esborrar
if (isset($_GET['rang_veure'])) {
    $sr = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['s'] ?? ''))); $de = (int)($_GET['de'] ?? 0); $fins = (int)($_GET['a'] ?? 0);
    if ($fins < $de) [$de, $fins] = [$fins, $de];
    $l = ($sr !== '' && $de > 0 && $fins - $de <= 499) ? q("SELECT a.alb_serie, a.alb_num, a.alb_clave, a.alb_fec, a.alb_cli, c.cli_raz, a.alb_via, a.alb_pts, a.alb_fact, a.alb_ref FROM `$TC` a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE a.`any` = ? AND a.alb_serie = ? AND a.alb_num BETWEEN ? AND ? ORDER BY a.alb_num", [$any, $sr, $de, $fins]) : [];
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_map(fn($r) => ['n' => $r['alb_serie'] . '-' . $r['alb_num'], 'f' => $r['alb_fec'] ? date('d/m/y', strtotime((string)$r['alb_fec'])) : '', 'c' => $r['alb_cli'], 'r' => trim((string)$r['cli_raz']), 'v' => $r['alb_via'], 't' => number_format((float)$r['alb_pts'], 2, ',', '.'), 'fa' => (string)($r['alb_fact'] ?? ''), 're' => trim((string)($r['alb_ref'] ?? '')), 'rb' => !$COM && alb_rebut($any, (string)$r['alb_clave']) ? 1 : 0], $l), JSON_UNESCAPED_UNICODE);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['util'] ?? '') === 'esb_rang') {
    csrf_check();
    try {
        $sr = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['r_serie'] ?? ''))); $de = (int)($_POST['r_de'] ?? 0); $fins = (int)($_POST['r_a'] ?? 0);
        if ($sr === '' || $de <= 0 || $fins <= 0) throw new RuntimeException('Posa la sèrie i els números de i a.');
        if ($fins < $de) [$de, $fins] = [$fins, $de];
        if ($fins - $de > 499) throw new RuntimeException('Com a molt 500 de cop.');
        $pdo = db(); $pdo->beginTransaction(); $fets = []; $salt = [];
        foreach (q("SELECT * FROM `$TC` WHERE `any` = ? AND alb_serie = ? AND alb_num BETWEEN ? AND ? ORDER BY alb_num FOR UPDATE", [$any, $sr, $de, $fins]) as $c) {
            $kk = (string)$c['alb_clave']; $nm = $c['alb_serie'] . '-' . $c['alb_num'];
            if (!empty($c['alb_fact']) || (!$COM && ($sr === SERIE_REGUL || alb_rebut($any, $kk)))) { $salt[] = $nm; continue; }
            ex("DELETE FROM `$TL` WHERE `any` = ? AND lin_clave = ?", [$any, $kk]);
            ex("DELETE FROM `$TC` WHERE `any` = ? AND alb_clave = ?", [$any, $kk]);
            prv_alliberar($any, $COM, (string)$c['alb_serie'], (int)$c['alb_num']);
            if ($COM && !empty($c['com_tie'])) prv_forn($pdo, (int)$c['com_tie'], (string)$c['alb_fec'], (string)$c['alb_via']);
            if (!$COM) { albpag_baixa($any, $kk); ex("UPDATE comcab SET alb_fact = NULL WHERE `any` = ? AND alb_fact = ?", [$any, $kk]); }
            $fets[] = $nm;
        }
        $pdo->commit();
        $txt = count($fets) . ' esborrats' . ($fets ? ' (' . $fets[0] . (count($fets) > 1 ? ' … ' . end($fets) : '') . ')' : '') . ($salt ? '; no esborrats (facturats o rebuts): ' . implode(', ', array_slice($salt, 0, 20)) : '');
        header("Location: $SELF?nou=1&s=" . rawurlencode($sr) . '&esbr=' . rawurlencode($txt)); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb albara esb_rang: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
// Utilitats de l'albarà (botó d'eines): duplicar-lo o esborrar-lo
elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['util'])) {
    csrf_check();
    try {
        $pdo = db(); $pdo->beginTransaction();
        $cab = q1("SELECT * FROM `$TC` WHERE `any` = ? AND alb_clave = ? FOR UPDATE", [$any, $k]);
        if (!$cab) throw new RuntimeException($COM ? 'Aquesta previsió no existeix.' : 'Aquest albarà no existeix.');
        if (!$COM && (string)$cab['alb_serie'] === SERIE_REGUL) throw new RuntimeException('Aquest albarà és d\'un recompte d\'stock: només consulta. Per corregir-lo, torna a comptar.');   // 2.828
        if ($_POST['util'] === 'esborrar') {
            if (!empty($cab['alb_fact'])) throw new RuntimeException($COM ? 'Aquesta previsió ja està passada a l\'albarà ' . $cab['alb_fact'] . ': no es pot esborrar.' : 'Aquest albarà ja està facturat (' . $cab['alb_fact'] . '): no es pot esborrar.');
            if (!$COM && alb_rebut($any, $k)) throw new RuntimeException('La botiga ja ha rebut aquest albarà: no es pot esborrar. Primer, a la Caixa: Magatzem › Entrar albarans › Desfer.');   // 2.829
            ex("DELETE FROM `$TL` WHERE `any` = ? AND lin_clave = ?", [$any, $k]);
            ex("DELETE FROM `$TC` WHERE `any` = ? AND alb_clave = ?", [$any, $k]);
            prv_alliberar($any, $COM, (string)$cab['alb_serie'], (int)$cab['alb_num']);   // 2.523
            if ($COM && !empty($cab['com_tie'])) prv_forn($pdo, (int)$cab['com_tie'], (string)$cab['alb_fec'], (string)$cab['alb_via']);   // 2.528
            if (!$COM) {
                albpag_baixa($any, $k);   // 1.42: i la seva fila de cobrament
                ex("UPDATE comcab SET alb_fact = NULL WHERE `any` = ? AND alb_fact = ?", [$any, $k]);   // 1.60: les comandes passades a aquest albarà tornen a quedar pendents
            }
            $pdo->commit();
            header("Location: $SELF?nou=1&esborrat=" . rawurlencode($cab['alb_serie'] . '-' . $cab['alb_num'])); exit;
        }
        if ($_POST['util'] === 'duplicar') {   // còpia amb la data d'avui (o l'1 de gener si l'exercici no és l'actual), sense facturar
            $fec = date('Y-m-d'); $aN = any_treball($fec);   // 2.790: la còpia és d'avui i de l'any d'avui
            $num = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM `$TC` WHERE `any` = ? AND alb_serie = ? FOR UPDATE", [$aN, $cab['alb_serie']])['n'] ?? 1);
            $nk = $cab['alb_serie'] . $num;
            $c2 = $cab; $c2['any'] = $aN; $c2['alb_clave'] = $nk; $c2['alb_num'] = $num; $c2['alb_fec'] = $fec; $c2['alb_abo'] = $fec; $c2['alb_fact'] = null;
            if ($COM) { $c2['com_tie'] = null; $c2['com_ori'] = 'O'; }   // 2.528: la còpia és de l'Oficina (si no, seria una altra comanda de la botiga)
            unset($c2['id']);
            ex("INSERT INTO `$TC` (`" . implode('`,`', array_keys($c2)) . '`) VALUES (' . implode(',', array_fill(0, count($c2), '?')) . ')', array_values($c2));
            foreach (q("SELECT * FROM `$TL` WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", [$any, $k]) as $l) {
                $l['any'] = $aN; $l['lin_clave'] = $nk; $l['lin_doc'] = $num; $l['lin_fec'] = $fec; $l['lin_abo'] = $fec; unset($l['id']);
                ex("INSERT INTO `$TL` (`" . implode('`,`', array_keys($l)) . '`) VALUES (' . implode(',', array_fill(0, count($l), '?')) . ')', array_values($l));
            }
            if (!$COM) albpag_alta($aN, $nk);   // 1.42: cobrament d'albarà de la còpia (si el client en té)
            $pdo->commit();
            header("Location: $SELF?k=" . rawurlencode($nk) . '&duplicat=' . rawurlencode($cab['alb_serie'] . '-' . $cab['alb_num'])); exit;
        }
        if ($_POST['util'] === 'passar' && $COM) {   // 1.60: la comanda passa a ALBARÀ (amb els seus preus) i s'obre l'albarà
            $ka = comanda_a_albara($any, $k);
            $pdo->commit();
            header('Location: albara.php?k=' . rawurlencode($ka) . '&decom=' . rawurlencode($cab['alb_serie'] . '-' . $cab['alb_num'])); exit;
        }
        throw new RuntimeException('Utilitat desconeguda.');
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb albara util: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $pdo = db(); $pdo->beginTransaction();
        $cli = (int)($_POST['alb_cli'] ?? 0); $fec = (string)($_POST['alb_fec'] ?? ''); $any = any_doc($fec, $any, $k === '', $k === '' ? '' : (string)(q1("SELECT alb_fec FROM `$TC` WHERE `any` = ? AND alb_clave = ?", [$any, $k])['alb_fec'] ?? ''));   // 2.790: l'any és el de la data
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data de l\'albarà.');
        $c = q1('SELECT cli_cod, cli_for FROM clients WHERE cli_cod = ?', [$cli]); if (!$c) throw new RuntimeException('El client ' . $cli . ' no existeix.');
        $via = trim((string)($_POST['alb_via'] ?? '')); $via = preg_match('/^[1-9]$/', $via) ? $via : null;
        $dto = (float)str_replace(',', '.', (string)($_POST['alb_dto'] ?? '0'));
        // 2.903 (l'usuari: «si hacemos un albarán que no hay nada, no puede generar un número nuevo»): un document nou sense cap línia no es desa
        // 2.903 (l'usuari: «si está a cero, no se graba»): un albarà NOU amb total 0 tampoc (les previsions sí: poden no tenir preu)
        $pl = fn($l, $c) => (float)str_replace(',', '.', (string)($l[$c] ?? '0'));
        $postL = array_filter((array)($_POST['l'] ?? []), fn($l) => (int)($l['art'] ?? 0) > 0 || trim((string)($l['des'] ?? '')) !== '');
        if ($k === '' && !$postL)
            throw new RuntimeException(($COM ? 'La previsió' : 'L\'albarà') . ' no té cap línia: no s\'ha desat i no gasta cap número.');
        if ($k === '' && !$COM && abs(array_sum(array_map(fn($l) => alb_import_linia($pl($l, 'can'), $pl($l, 'dev'), $pl($l, 'pre'), $pl($l, 'dto')), $postL))) < 0.005)
            throw new RuntimeException('L\'albarà està a zero: no s\'ha desat i no gasta cap número.');
        if ($k === '') {                                                         // albarà nou: següent número de la sèrie
            $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['alb_serie'] ?? 'A'))) ?: 'A';
            if (!$COM && $serie === SERIE_REGUL) throw new RuntimeException('La sèrie G és dels recomptes d\'stock (Regularitzar stock botigues): tria\'n una altra.');   // 2.828
            $num = (int)($_POST['alb_num_nou'] ?? 0);                           // número triat al camp Albarà (com FACWIN)
            if ($num > 0) { if (q1("SELECT 1 x FROM `$TC` WHERE `any` = ? AND alb_serie = ? AND alb_num = ? FOR UPDATE", [$any, $serie, $num])) throw new RuntimeException(($COM ? 'Ja existeix la previsió' : "Ja existeix l'albarà") . " $serie-$num."); }
            else $num = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM `$TC` WHERE `any` = ? AND alb_serie = ? FOR UPDATE", [$any, $serie])['n'] ?? 1);
            $k = $serie . $num;
            ex("INSERT INTO `$TC` (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_via, alb_abo, alb_pago, alb_dto, alb_pts) VALUES (?,?,?,?,?,?, 'T', ?, ?, ?, ?, 0)",
               [$any, $k, $num, $serie, $cli, $fec, $via, $fec, $c['cli_for'], $dto]);
        }
        $cab = q1("SELECT * FROM `$TC` WHERE `any` = ? AND alb_clave = ? FOR UPDATE", [$any, $k]);
        if (!$cab) throw new RuntimeException($COM ? 'Aquesta previsió no existeix.' : 'Aquest albarà no existeix.');
        if (!$COM && (string)$cab['alb_serie'] === SERIE_REGUL) throw new RuntimeException('Aquest albarà és d\'un recompte d\'stock: només consulta. Per corregir-lo, torna a comptar.');   // 2.828
        if ($COM && !empty($cab['alb_fact'])) throw new RuntimeException('Aquesta previsió ja està passada a l\'albarà ' . $cab['alb_fact'] . ': no es pot modificar.');
        if (!empty($cab['alb_fact']) && !($fac === (string)$cab['alb_fact'] && fac_modificable($any, $fac)))
            throw new RuntimeException('Aquest albarà ja està facturat (' . $cab['alb_fact'] . '): només es pot modificar entrant-hi des de la factura (si no està comptabilitzada).');
        ex("UPDATE `$TC` SET alb_cli = ?, alb_fec = ?, alb_abo = ?, alb_via = ?, alb_dto = ?, alb_ref = ? WHERE `any` = ? AND alb_clave = ?",
           [$cli, $fec, $fec, $via, $dto, mb_substr(trim((string)($_POST['alb_ref'] ?? '')), 0, 40) ?: null, $any, $k]);
        // Línies: es tornen a escriure totes en l'ordre de la pantalla
        $linies = []; $n = 0;
        foreach ((array)($_POST['l'] ?? []) as $l) {
            $art = (int)($l['art'] ?? 0); $can = (float)str_replace(',', '.', (string)($l['can'] ?? '0'));
            if (!$art && trim((string)($l['des'] ?? '')) === '') continue;     // línia buida
            $dev = (float)str_replace(',', '.', (string)($l['dev'] ?? '0')); $pre = (float)str_replace(',', '.', (string)($l['pre'] ?? '0'));
            $dtoL = (float)str_replace(',', '.', (string)($l['dto'] ?? '0')); $iva = (float)str_replace(',', '.', (string)($l['iva'] ?? '0'));
            $info = $art ? alb_preu_article($art, $cli) : null;
            if ($art && !$info) throw new RuntimeException("L'article $art no existeix.");
            $imp = alb_import_linia($can, $dev, $pre, $dtoL);
            $uni = (float)str_replace(',', '.', (string)($l['uni'] ?? '0')); $en1 = (float)str_replace(',', '.', (string)($l['en1'] ?? '0'));   // Caixa i Env. (com FACWIN)
            $linies[] = ['lin_num' => ++$n, 'lin_art' => $art ?: null, 'lin_des' => mb_substr(trim((string)($l['des'] ?? '')) ?: (string)($info['des'] ?? ''), 0, 35),
                         'lin_uni' => $uni ?: null, 'lin_en1' => $en1 ?: null,
                         'lin_can' => $can, 'lin_can1' => $can, 'lin_dev' => $dev, 'lin_pre' => $pre, 'lin_iva' => $iva, 'lin_dto' => $dtoL, 'lin_imp' => $imp, 'lin_imp1' => $imp,
                         'lin_gru1' => $info['gru'] ?? null, 'lin_alm' => (int)($l['alm'] ?? 0) ?: ($info['alm'] ?? 1), 'lin_artp' => (int)($l['artp'] ?? 0) ?: ($art ?: null),
                         'lin_cfab' => (int)($l['cfab'] ?? 0) ?: null, 'lin_mod' => (int)($l['mod'] ?? 0) ?: 1, 'lin_lot' => mb_substr(trim((string)($l['lot'] ?? '')), 0, 25) ?: null];
        }
        $gprs = []; foreach ((array)($_POST['l'] ?? []) as $l) { if (!(int)($l['art'] ?? 0) && trim((string)($l['des'] ?? '')) === '') continue; $gprs[] = (string)($l['gpr'] ?? '') !== '' ? (int)$l['gpr'] : null; }   // 2.912
        $mEnc = $COM ? [] : enc_marques(array_map(fn($l) => [(int)$l['lin_art'], (float)$l['lin_can']], $linies), $any, $k);   // 2.577: les línies d'encàrrec ho continuen sent (abans es perdia la marca)
        ex("DELETE FROM `$TL` WHERE `any` = ? AND lin_clave = ?", [$any, $k]);
        foreach ($linies as $nl => $l) {
            ex("INSERT INTO `$TL` (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_pre, lin_iva, lin_dto, lin_imp, lin_imp1, lin_fec, lin_cli, lin_gru1, lin_via, lin_abo, lin_artp, lin_alm, lin_cfab, lin_mod, lin_lot, lin_uni, lin_en1, lin_car, lin_env, lin_enc, lin_st)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'N','N','" . (isset($mEnc[$nl]) ? 'S' : 'N') . "', 1)",
               [$any, $k, $l['lin_num'], $cab['alb_serie'], $cab['alb_num'], $l['lin_art'], $l['lin_des'], $l['lin_can'], $l['lin_can1'], $l['lin_dev'], $l['lin_pre'], $l['lin_iva'], $l['lin_dto'],
                $l['lin_imp'], $l['lin_imp1'], $fec, $cli, $l['lin_gru1'], $via, $fec, $l['lin_artp'], $l['lin_alm'], $l['lin_cfab'], $l['lin_mod'], $l['lin_lot'], $l['lin_uni'], $l['lin_en1']]);
            // 2.912 (l'usuari: «producción como fabricación y tipo de artículo: con la flecha»): grup de producció triat a la línia (buit = el de l'article)
            if (!empty($gprs[$nl])) { try { ex("UPDATE `$TL` SET lin_gpr = ? WHERE `any` = ? AND lin_clave = ? AND lin_num = ?", [$gprs[$nl], $any, $k, $l['lin_num']]); } catch (Throwable $e) { error_log('erpweb lin_gpr: ' . $e->getMessage()); } }
        }
        $t = alb_totals($linies, (string)($cab['alb_tip'] ?: 'T'), $dto);
        $set = []; $vals = []; foreach ($t as $c2 => $v) { $set[] = "`$c2` = ?"; $vals[] = $v; }
        ex("UPDATE `$TC` SET " . implode(', ', $set) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vals, [$any, $k]));
        if (!$COM) {
            albpag_alta($any, $k);   // 1.42: cobrament d'albarà (com FACWIN CreaAlbC), si el client en té
            // 1.60: comandes de venda portades a l'albarà (botó Comandes): queden marcades amb l'albarà, com a les compres
            foreach (array_filter(explode(',', preg_replace('/[^A-Za-z0-9,]/', '', (string)($_POST['comandes'] ?? '')))) as $kc)
                ex("UPDATE comcab SET alb_fact = ? WHERE `any` = ? AND alb_clave = ? AND alb_cli = ? AND COALESCE(alb_fact, '') = ''", [$k, $any, $kc, $cli]);
        }
        if ($COM && !empty($cab['com_tie'])) foreach (array_unique([$cab['alb_fec'] . '|' . $cab['alb_via'], $fec . '|' . $via]) as $dv) { [$d1, $v1] = explode('|', $dv); prv_forn($pdo, (int)$cab['com_tie'], $d1, $v1); }   // 2.528
        $pdo->commit();
        // Esc (com FACWIN): desa i passa a un albarà nou, amb el cursor al número. Ctrl+S / ✔: desa i s'hi queda.
        $nomAlb = $cab['alb_serie'] . '-' . $cab['alb_num'];
        if (!$COM && !empty($cab['alb_fact'])) { header('Location: factura.php?k=' . rawurlencode((string)$cab['alb_fact']) . '&recalc=1'); exit; }   // albarà facturat: torna a la factura, que es recalcula
        if (!empty($_POST['sortir'])) { header('Location: inici.php'); exit; }   // Sortir → Desar: desa i surt
        if (!empty($_POST['seguent'])) { header("Location: $SELF?nou=1&s=" . rawurlencode($cab['alb_serie']) . '&desat=' . rawurlencode($nomAlb) . '&dk=' . rawurlencode($k)); exit; }
        header("Location: $SELF?k=" . rawurlencode($k) . '&desat=' . rawurlencode($nomAlb)); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb albara: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['desat'])) $msg = t($COM ? 'Previsió desada' : 'Albarà desat') . ': ' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$_GET['desat']) . '.';
if (isset($_GET['duplicat'])) $msg = t($COM ? 'Previsió copiada de' : 'Albarà copiat de') . ' ' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$_GET['duplicat']) . '.';
if (isset($_GET['esbr'])) $msg = mb_substr(preg_replace('/[^\p{L}0-9 ,.;:()…-]/u', '', (string)$_GET['esbr']), 0, 300);   // 2.903
if (isset($_GET['esborrat'])) $msg = t($COM ? 'Previsió esborrada' : 'Albarà esborrat') . ': ' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$_GET['esborrat']) . '.';
if (isset($_GET['decom'])) $msg = t('Albarà fet de la previsió') . ' ' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$_GET['decom']) . '.';

$cab = $k !== '' ? q1("SELECT * FROM `$TC` WHERE `any` = ? AND alb_clave = ?", [$any, $k]) : null;
if ($k !== '' && !$cab) $err = $err ?: ($COM ? 'Aquesta previsió no existeix a l\'exercici ' : 'Aquest albarà no existeix a l\'exercici ') . $any . '.';
$lin = $cab ? q("SELECT * FROM `$TL` WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", [$any, $k]) : [];
$nou = !$cab;
$numNou = $nou ? max(0, (int)($_GET['num'] ?? 0)) : 0;                   // número triat per donar d'alta (camp Albarà)
$serieNova = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['s'] ?? 'A'))) ?: 'A';
$cab = $cab ?? ['alb_serie' => $serieNova, 'alb_num' => $numNou ?: '', 'alb_fec' => date('Y-m-d'), 'alb_cli' => '', 'alb_via' => '', 'alb_dto' => 0, 'alb_tip' => 'T'];
$desDeFac = !$COM && !empty($cab['alb_fact']) && $fac === (string)$cab['alb_fact'] && fac_modificable($any, $fac);   // entrat des de la seva factura
$regul = !$COM && !$nou && (string)$cab['alb_serie'] === SERIE_REGUL;   // 2.828: d'un recompte d'stock, només consulta
$bloquejat = $regul || (!empty($cab['alb_fact']) && !$desDeFac);   // comanda: passada a albarà
$rebut = !$COM && !$nou ? alb_rebut($any, $k) : null; $nqr = fn($v) => rtrim(rtrim(number_format((float)$v, 3, ',', ''), '0'), ',');   // 2.829
$client = $cab['alb_cli'] !== '' ? q1('SELECT * FROM clients WHERE cli_cod = ?', [(int)$cab['alb_cli']]) : null;
$ant = !$nou ? q1("SELECT alb_clave k FROM `$TC` WHERE `any` = ? AND alb_serie = ? AND alb_num < ? ORDER BY alb_num DESC LIMIT 1", [$any, $cab['alb_serie'], $cab['alb_num']]) : null;
$seg = !$nou ? q1("SELECT alb_clave k FROM `$TC` WHERE `any` = ? AND alb_serie = ? AND alb_num > ? ORDER BY alb_num LIMIT 1", [$any, $cab['alb_serie'], $cab['alb_num']]) : null;
$botiga = ($COM && !$nou && (int)($cab['com_tie'] ?? 0)) ? (trim((string)(q1('SELECT em_nom FROM t49ten WHERE em_cod = ?', [(int)$cab['com_tie']])['em_nom'] ?? '')) ?: t('Botiga') . ' ' . (int)$cab['com_tie']) : '';
head($COM ? 'Previsió' : 'Albarà de Venda');
// El document que s'acaba de desar: el missatge és un enllaç per tornar-hi a entrar i modificar-lo (21/11/2026)
$dk = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['dk'] ?? ''));
$avis = ($msg ? '<span class="okmsg" role="status">' . ($dk !== '' && $dk !== $k ? '<a href="' . $SELF . '?k=' . h(rawurlencode($dk)) . '" title="' . h(t($COM ? 'Tornar a obrir aquesta previsió' : 'Tornar a obrir aquest albarà')) . '">' . h(t($msg)) . '</a>' : h(t($msg))) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '')
      . ($botiga !== '' ? '<span class="okmsg">' . h(t('Feta per la botiga') . ': ' . $botiga) . '</span>' : '')
      . ($bloquejat && $COM ? '<span class="err">' . h(t('Passada a l\'albarà')) . ' ' . h($cab['alb_fact']) . ': ' . h(t('només consulta')) . '</span>'
                     . ' <a class="bcopia" href="albara.php?k=' . h(rawurlencode((string)$cab['alb_fact'])) . '">' . h(t('Obrir l\'albarà')) . ' ' . h($cab['alb_fact']) . ' →</a>' : '')
      . ($regul ? '<span class="okmsg">' . h(t('Albarà de regularització d\'stock: només consulta')) . '</span>' : '')
      . ($rebut ? '<span class="' . ($rebut['difs'] ? 'err' : 'okmsg') . '">' . h(t('Rebut per la botiga') . ' ' . date('d/m/Y H:i', strtotime((string)$rebut['hora'])) . ' · ' . $rebut['treb_nom']
                     . ($rebut['difs'] ? ' · ' . t('Ha arribat') . ': ' . implode(', ', array_map(fn($l) => $l['des'] . ' ' . $nqr($l['reb']) . ' (' . t('de') . ' ' . $nqr($l['can']) . ')', $rebut['difs'])) : '')) . '</span>' : '')
      . ($bloquejat && !$COM && !$regul ? '<span class="err">' . h(t('Facturat')) . ' (' . h($cab['alb_fact']) . '): ' . h(t('només consulta; es modifica entrant-hi des de la factura')) . '</span>'
                     . ' <a class="bcopia" href="factura.php?k=' . h(rawurlencode((string)$cab['alb_fact'])) . '">← ' . h(t('Tornar a la factura')) . ' ' . h($cab['alb_fact']) . '</a>' : '')
      . ($desDeFac ? '<span class="okmsg">' . h(t('Albarà de la factura') . ' ' . $cab['alb_fact'] . ': ' . t('en desar es torna a la factura i es recalcula')) . '</span>'
                     . ' <a class="bcopia" href="factura.php?k=' . h(rawurlencode((string)$cab['alb_fact'])) . '">← ' . h(t('Tornar sense desar')) . '</a>' : '');
// Barra d'icones com la de FACWIN
if ($COM) {   // 1.60: comanda de venda
    finestra('Previsió', 'compra', [
        ['menys', 'Esborrar línia (F8)', $bloquejat ? null : 'id:bf8'], ['mes', 'Inserir línia (Ins)', $bloquejat ? null : 'id:bins'], ['txt', 'Envàs SÍ', 'id:bcxenv'], '|',
        ['albara', 'Passar a albarà', ($nou || $bloquejat) ? null : 'id:bpassar'], ['com_pend', 'Previsions pendents', 'href:comandes.php?torna=' . rawurlencode('comanda.php' . ($nou ? '' : '?k=' . $k))], ['calendari', 'Generar Previsió', 'href:generar_com.php'], ['eines', 'Utilitats', $nou ? null : 'id:butil'],
        ['imprimir', 'Imprimir', 'id:bimprang'], '|',
        ['desar', 'Desar (Ctrl+S)', $bloquejat ? null : 'submit:desar'], ['cercar', 'Cercar previsió (F2)', 'id:bcerca'], ['inf', 'INF', 'id:ainfb'], ['sortir', 'Sortir', 'href:inici.php'],
    ], $avis);
    echo imp_rang_dades('com', $nou ? null : $cab);
    finestra_cerca('Cercar previsió', 'api.php?f=albarans&d=com', 'comanda.php?k=', 'Número, codi o nom del client, data (dd/mm)...', 'com');
} else {
finestra('Albarans de Venda', 'albara', [
    ['menys', 'Esborrar línia (F8)', $bloquejat ? null : 'id:bf8'], ['mes', 'Inserir línia (Ins)', $bloquejat ? null : 'id:bins'], ['txt', 'Envàs SÍ', 'id:bcxenv'], '|',
    ['compra', 'Previsions', $bloquejat ? null : 'id:bcom'], ['etiqueta', 'Etiqueta'], ['calendari', 'Albarans del dia', 'href:albarans.php?des=' . rawurlencode((string)$cab['alb_fec']) . '&fin=' . rawurlencode((string)$cab['alb_fec'])],
    ['llistat', 'Llistat Albarans', 'href:llistalb.php?doc=alb&torna=' . rawurlencode('albara.php' . ($nou ? '' : '?k=' . $k))],   // 2.199 (l'usuari): amb Impressora, Pantalla i Tornar
    ['eines', 'Utilitats', $nou ? null : 'id:butil'],   // 2.522: havia quedat dins del comentari de dalt i no sortia
    ['esb_rang', 'Esborrar albarans (de… a…)', 'id:besbr'],   // 2.903 · 2.904: icona pròpia (paperera DEL·AL)
    ['imprimir', 'Imprimir', 'id:bimprang'], '|',   // 2.151: filtres de document a document i de data a data
    ['desar', 'Desar (Ctrl+S)', $bloquejat ? null : 'submit:desar'], ['cercar', 'Cercar albarà (F2)', 'id:bcerca'], ['inf', 'INF', 'id:ainfb'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
echo imp_rang_dades('alb', $nou ? null : $cab);
finestra_cerca('Cercar albarà', 'api.php?f=albarans', 'albara.php?k=', 'Número, codi o nom del client, data (dd/mm)...', 'alb');
}
$m = fn($x) => number_format((float)$x, 2, ',', '.');
?>
<?php if (!$nou): ?>
<div id="mutil" class="mutil" hidden role="menu">
  <form method="post" action="<?= $SELF ?>?k=<?= h(rawurlencode($k)) ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <button name="util" value="duplicar" role="menuitem"><?= h(t($COM ? 'Duplicar la previsió (data d\'avui)' : 'Duplicar l\'albarà (data d\'avui)')) ?></button>
    <?php if (!$bloquejat): ?><button name="util" value="esborrar" role="menuitem" class="perill" data-confirma="<?= h(t($COM ? 'Segur que vols esborrar la previsió' : 'Segur que vols esborrar l\'albarà') . ' ' . $cab['alb_serie'] . '-' . $cab['alb_num'] . '?') ?>"><?= h(t($COM ? 'Esborrar la previsió' : 'Esborrar l\'albarà')) ?></button><?php endif; ?>
  </form>
</div>
<?php if ($COM && !$bloquejat): // 1.60: Passar a albarà (amb els preus de la comanda) ?>
<form method="post" id="fpassar" action="comanda.php?k=<?= h(rawurlencode($k)) ?>" hidden data-msg="<?= h(t('Passar la previsió') . ' ' . $cab['alb_serie'] . '-' . $cab['alb_num'] . ' ' . t('a albarà? (els canvis sense desar no hi aniran)')) ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="util" value="passar"></form>
<?php endif; ?>
<?php endif; ?>
<?php if (!$COM): // 2.903: la paperera «de tal albarà a tal albarà» ?>
<form method="post" id="fesbr" action="<?= $SELF ?>" hidden style="background:#fff3f3;border:2px solid #c00;border-radius:8px;padding:10px 14px;margin:6px 0;color:#000">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="util" value="esb_rang">
  <b>🗑 <?= h(t('Esborrar albarans')) ?></b> &nbsp;
  <label><?= h(t('Sèrie')) ?> <input name="r_serie" value="<?= h($cab['alb_serie']) ?>" style="width:4ch" required></label> &nbsp;
  <label><?= h(t('Del')) ?> <input name="r_de" inputmode="numeric" class="n" style="width:8ch" required></label> &nbsp;
  <label><?= h(t('al')) ?> <input name="r_a" inputmode="numeric" class="n" style="width:8ch" required></label> &nbsp;
  <button type="submit" style="color:#000;background:#ffd6d6;border:1px solid #c00"><?= h(t('Esborrar')) ?></button>
  <button type="button" class="sec" id="fesbr_no" style="color:#000"><?= h(t('Cancel·lar')) ?></button>
  <span class="mut"><?= h(t('Els facturats o rebuts per la botiga no s\'esborren.')) ?></span>
  <div id="fesbr_l" style="margin-top:8px;max-height:45vh;overflow:auto"></div>
</form>
<script>(function () { var f = document.getElementById('fesbr'), b = document.getElementById('besbr'); if (!f || !b) return;
  var bE = f.querySelector('button[type="submit"]'), caixa = document.getElementById('fesbr_l'), nE = 0;
  var e_ = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; }); };
  // 2.904: Intro passa de camp; a «al», ensenya els albarans (capçalera) abans d'esborrar
  function veure() {
    var s = f.elements.r_serie.value.trim(), a = f.elements.r_de.value.trim(), z = f.elements.r_a.value.trim() || a; nE = 0; bE.disabled = true;
    if (!s || !a) { caixa.innerHTML = ''; return; }
    caixa.textContent = '…';
    fetch('<?= $SELF ?>?rang_veure=1&s=' + encodeURIComponent(s) + '&de=' + encodeURIComponent(a) + '&a=' + encodeURIComponent(z), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (l) {
      if (!l.length) { caixa.innerHTML = '<b style="color:#c00"><?= h(t('No hi ha cap albarà en aquests números.')) ?></b>'; return; }
      caixa.innerHTML = '<table style="border-collapse:collapse;background:#fff;color:#000;font-size:15px"><tr style="background:#f3d6d6"><th style="padding:2px 8px"><?= h(t('Albarà')) ?></th><th style="padding:2px 8px"><?= h(t('Data')) ?></th><th style="padding:2px 8px"><?= h(t('Client')) ?></th><th style="padding:2px 8px;text-align:left"><?= h(t('Raó Social')) ?></th><th style="padding:2px 8px"><?= h(t('Viatge')) ?></th><th style="padding:2px 8px;text-align:right"><?= h(t('Total')) ?></th><th style="padding:2px 8px;text-align:left"><?= h(t('Referència')) ?></th><th></th></tr>'
        + l.map(function (x) { var no = x.fa ? '<?= h(t('facturat')) ?> ' + x.fa : x.rb ? '<?= h(t('rebut per la botiga')) ?>' : ''; if (!no) nE++;
          return '<tr style="border-top:1px solid #ddd' + (no ? ';color:#888' : '') + '"><td style="padding:2px 8px"><b>' + e_(x.n) + '</b></td><td style="padding:2px 8px">' + e_(x.f) + '</td><td style="padding:2px 8px;text-align:right">' + e_(x.c) + '</td><td style="padding:2px 8px">' + e_(x.r) + '</td><td style="padding:2px 8px;text-align:center">' + e_(x.v) + '</td><td style="padding:2px 8px;text-align:right">' + e_(x.t) + '</td><td style="padding:2px 8px">' + e_(x.re) + '</td><td style="padding:2px 8px;color:#c00">' + (no ? '<?= h(t('no s\'esborra')) ?>: ' + e_(no) : '') + '</td></tr>'; }).join('') + '</table>'
        + '<p style="margin:6px 0 0"><b>' + nE + ' <?= h(t('albarans per esborrar')) ?></b></p>';
      bE.disabled = !nE; if (nE) bE.focus();
    }).catch(function () { caixa.textContent = '?'; });
  }
  ['r_serie', 'r_de', 'r_a'].forEach(function (n, i, a) { var el = f.elements[n];
    el.addEventListener('keydown', function (ev) { if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopImmediatePropagation(); if (i < 2) { f.elements[a[i + 1]].focus(); f.elements[a[i + 1]].select(); } if (i > 0) veure(); }, true);
    el.addEventListener('change', veure); });
  bE.disabled = true;
  // 2.905 (l'usuari: «cuando entras en un albarán y lo quieres borrar, también te lo tendría de dejar borrar»): dins d'un albarà, la paperera ja ve amb aquest
  b.addEventListener('click', function (e) { e.preventDefault(); f.hidden = !f.hidden; if (f.hidden) return;
    <?php if (!$nou): ?>f.elements.r_serie.value = <?= json_encode((string)$cab['alb_serie']) ?>; f.elements.r_de.value = f.elements.r_a.value = <?= json_encode((string)$cab['alb_num']) ?>; veure();<?php else: ?>f.elements.r_de.focus();<?php endif; ?> });
  document.getElementById('fesbr_no').onclick = function () { f.hidden = true; };
  var ok = false; f.addEventListener('submit', function (e) { if (ok) return; e.preventDefault(); e.stopImmediatePropagation(); if (!nE) return;
    var s = f.elements.r_serie.value.trim().toUpperCase(), a = f.elements.r_de.value.trim(), z = f.elements.r_a.value.trim();
    (window.erpPregunta ? window.erpPregunta('<?= h(t('Esborrar els albarans')) ?> ' + s + '-' + a + ' … ' + s + '-' + z + '?') : Promise.resolve(confirm('?')))
      .then(function (si) { if (si) { ok = true; if (f.requestSubmit) f.requestSubmit(); else f.submit(); } }); }, true);
})();</script>
<?php endif; ?>
<?php // 2.510 (l'usuari: «en albarans i comandes també falta l'INF»): manual de la pantalla ?>
<div id="ainf" hidden style="background:#fffbe6;border:1px solid #e0c96a;padding:8px 12px;border-radius:4px;margin:6px 0;color:#000">
 <p><b>ℹ️ <?= h(t($COM ? 'Previsió' : 'Albarans de Venda')) ?></b></p>
 <ul>
  <li><b><?= h(t($COM ? 'Previsió' : 'Albarà')) ?></b>: <?= h(t('número buit + Intro = nou; un número que existeix + Intro l\'obre; un que no existeix, pregunta si el vols donar d\'alta. Les fletxes ◀ ▶ passen a l\'anterior i al següent.')) ?></li>
  <li><b><?= h(t('Client')) ?></b>: <?= h(t('el codi del client (F2 per cercar-lo). A la dreta surten les seves dades.')) ?></li>
  <li><b><?= h(t('Línies')) ?></b>: <?= h(t('codi d\'article (F2 per cercar), quantitat i preu (surt el de la tarifa del client). Ins = inserir línia, F8 = esborrar la línia.')) ?></li>
  <li><b><?= h(t('Envàs SÍ / NO')) ?></b>: <?= h(t('amb SÍ, es posen caixes i la quantitat surt de caixes × unitats per envàs.')) ?></li>
<?php if ($COM): ?>
  <li><b><?= h(t('Passar a albarà')) ?></b>: <?= h(t('fa l\'albarà amb les línies i els preus de la previsió; després la previsió queda només de consulta.')) ?></li>
  <li><b><?= h(t('Previsions pendents')) ?></b>: <?= h(t('la llista de les previsions que encara no s\'han passat a albarà.')) ?></li>
<?php else: ?>
  <li><b><?= h(t('Previsions')) ?></b>: <?= h(t('porta a l\'albarà les línies d\'una previsió pendent del client.')) ?></li>
  <li><b><?= h(t('Albarans del dia')) ?></b> · <b><?= h(t('Llistat Albarans')) ?></b>: <?= h(t('els albarans d\'aquell dia i el llistat amb filtres.')) ?></li>
  <li><?= h(t('Un albarà facturat només es pot consultar: es modifica entrant-hi des de la factura.')) ?></li>
<?php endif; ?>
  <li><b><?= h(t($COM ? 'Copiar previsió' : 'Copiar albarà')) ?></b>: <?= h(t('en un document nou, copia les línies d\'un anterior del mateix client.')) ?></li>
  <li><b><?= h(t('Utilitats')) ?></b>: <?= h(t('duplicar-lo amb la data d\'avui o esborrar-lo.')) ?></li>
  <li><b><?= h(t('Imprimir')) ?></b>: <?= h(t('d\'un document a un altre o d\'una data a una altra.')) ?></li>
  <li><b><?= h(t('Desar (Ctrl+S)')) ?></b> · <b><?= h(t('Cercar (F2)')) ?></b>: <?= h(t('desa el document; cerca per número, client o data.')) ?></li>
 </ul>
 <p class="mut"><?= h(t('La Proposta de previsió de les botigues també pot fer previsions i albarans (menú Vendes).')) ?></p>
</div>
<script>document.getElementById('ainfb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('ainf'); p.hidden = !p.hidden; };</script>
<form method="post" id="fitxa" class="fitxa albara" action="<?= $SELF ?><?= $nou ? '' : '?k=' . rawurlencode($k) . ($desDeFac ? '&amp;fac=' . rawurlencode($fac) : '') ?>" data-tip="<?= h($cab['alb_tip'] ?: 'T') ?>"
  data-self="<?= $SELF ?>" data-d="<?= $COM ? 'com' : '' ?>" data-msg-com-titol="<?= h(t('Previsions pendents del client')) ?>" data-msg-com-cap="<?= h(t('Aquest client no té cap previsió pendent.')) ?>" data-msg-com="<?= h(t('Portar les línies de la previsió %s a l\'albarà?')) ?>"
  data-msg-nocodi="<?= h(t('No hi ha codi d\'article.')) ?>" data-msg-artc="<?= h(t('Articles del client')) ?>" data-msg-arts="<?= h(t('Tots els articles')) ?>" data-nou="<?= $nou ? 1 : 0 ?>" data-num="<?= h((string)$cab['alb_num']) ?>" data-msg-alta="<?= h(t($COM ? 'La previsió %s no existeix. La vols donar d\'alta?' : 'L\'albarà %s no existeix. El vols donar d\'alta?')) ?>" data-msg-esc="<?= h(t($COM ? 'És correcte? Es desarà la previsió i es passarà a la següent.' : 'És correcte? Es desarà l\'albarà i es passarà al següent.')) ?>"
  data-msg-treu="<?= h(t('Esborrar la línia «%s». És correcte?')) ?>" data-msg-suma="<?= h(t('Suma de línies (abans de desar):')) ?>"
  data-k="<?= h($k) ?>" data-msg-copia-cli="<?= h(t('Primer posa el client.')) ?>" data-msg-copia-titol="<?= h(t($COM ? 'Copiar d\'una previsió del client' : 'Copiar d\'un albarà del client')) ?>"
  data-msg-copia="<?= h(t($COM ? 'Afegir les línies de la previsió %s?' : 'Afegir les línies de l\'albarà %s?')) ?>" data-msg-copia-cap="<?= h(t($COM ? 'Aquest client no té cap altra previsió aquest exercici.' : 'Aquest client no té cap altre albarà aquest exercici.')) ?>" data-msg-noart="<?= h(t('Aquest article no existeix.')) ?>"
  data-msg-si="<?= h(t('Envàs SÍ')) ?>" data-msg-no="<?= h(t('Envàs NO')) ?>" data-cxdef="<?= !empty(ficha_empresa()['em_env']) ? 1 : 0 ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<input type="hidden" name="alb_num_nou" value="<?= $numNou ?: '' ?>"><input type="hidden" name="seguent" id="seguent" value=""><input type="hidden" name="sortir" value=""><input type="hidden" name="comandes" id="comandes" value="">
<div class="albcap">
 <div class="col">
  <div class="fila">
    <?= $nou ? f_sel('alb_serie', 'Sèrie', ['alb_serie' => $serieNova], f_opciones('gserie', 'g_cod', 'g_des'))
             : '<label class="c"><span>' . h(t('Sèrie')) . '</span><input id="serie" value="' . h($cab['alb_serie']) . '" readonly tabindex="-1" style="width:4ch"></label>' ?>
    <label class="c"><span><?= h(t($COM ? 'Previsió' : 'Albarà')) ?></span><input id="codi" value="<?= h($cab['alb_num']) ?>" inputmode="numeric" class="n" style="width:8ch" placeholder="<?= h(t('(nou)')) ?>"
      title="<?= h(t('Escriu un número i prem Enter')) ?>"<?= $numNou ? '' : ' autofocus' ?>></label>
    <label class="c"><span><?= h(t('Data')) ?></span><input type="date" name="alb_fec" id="alb_fec" value="<?= h($cab['alb_fec']) ?>" required<?= $numNou ? ' autofocus' : '' ?>></label>
    <?php // 2.906 (22/12/2026, l'usuari: «al lado de los números, dos iconos grandes para esborrar»): esborrar aquest albarà · esborrar de… a…
    // 2.910 (l'usuari: «el botón rojo de esborrar del… al… quítalo de la cabecera»): fora; queda la icona DEL·AL de la barra d'eines
    if (false): ?><span class="besbg" style="display:inline-flex;gap:6px;margin-left:10px;vertical-align:middle">
      <?php if (!$nou && !$bloquejat): ?><button type="button" id="besb1" tabindex="-1" title="<?= h(t('Esborrar aquest albarà')) ?>" style="display:inline-flex;align-items:center;gap:4px;font-size:16px;font-weight:700;color:#000;background:#ffe3e3;border:2px solid #c62828;border-radius:8px;padding:3px 10px"><?= icona_f('esborrar', 26) ?> <?= h(t('Esborrar')) ?></button><?php endif; ?>
      <button type="button" id="besbr2" tabindex="-1" title="<?= h(t('Esborrar albarans (de… a…)')) ?>" style="display:inline-flex;align-items:center;gap:4px;font-size:16px;font-weight:700;color:#000;background:#ffe3e3;border:2px solid #c62828;border-radius:8px;padding:3px 10px"><?= icona_f('esb_rang', 30) ?> <?= h(t('Del… al…')) ?></button>
    </span><script>(function () { var a = document.getElementById('besbr2'), b = document.getElementById('besbr'), u = document.getElementById('besb1');
      if (a && b) a.onclick = function () { b.click(); };
      if (u) u.onclick = function () { var x = document.querySelector('#mutil button[value="esborrar"]'); if (x) x.click(); }; })();</script><?php endif; ?>
    <?php /* 2.888 (21/12/2026, l'usuari: «esas dos flechas ya las puedes eliminar, no sirven para nada, porque tenemos buscar, F2»): fora les fletxes anterior/següent dels documents */ ?>
  </div>
  <div class="fila">
    <label class="c"><span><?= h(t('Client')) ?></span><input name="alb_cli" id="alb_cli" data-cerca="clients" data-cerca-titol="<?= h(t('Cercar client')) ?> (F2)" title="F2: <?= h(t('Cercar client')) ?>" value="<?= h($cab['alb_cli']) ?>" inputmode="numeric" class="n" style="width:8ch" required></label>
    <?php if (!$bloquejat): ?><?php if ($nou): // copiar: només en un document nou (demanat per l'usuari) ?><button type="button" id="bcopia" class="bcopia" title="<?= h(t($COM ? 'Copiar les línies d\'una comanda anterior d\'aquest client' : 'Copiar les línies d\'un albarà anterior d\'aquest client')) ?>"><?= icona_f('albara', 16) ?> <?= h(t($COM ? 'Copiar comanda' : 'Copiar albarà')) ?></button><?php endif; ?><?php endif; ?><?php /* 2.873 (l'usuari: «al lado de copiar, uno de modificar albarán, la misma pantalla pero de todos») */ ?><button type="button" id="bmodif" class="bcopia" title="<?= h(t($COM ? 'Triar una previsió de qualsevol client per modificar-la' : 'Triar un albarà de qualsevol client per modificar-lo')) ?>"><?= icona_f('albara', 16) ?> <?= h(t($COM ? 'Modificar previsió' : 'Modificar albarà')) ?></button><?php /* 2.457 (l'usuari): fora els botons «Articles del client (F3)» i «Tots els articles (F2)»: només hi ha F2, que cerca segons el camp (article, client o document) */ ?>    <label class="c off" title="<?= h(t('Encara no està fet')) ?>"><span><?= h(t('Copiar de Plantilla')) ?></span><select disabled style="width:14ch"><option></option></select></label>
    <?= f_sel('alb_via', 'Viatge', $cab, array_combine(range(1, 9), range(1, 9))) ?>
    <?= f_num('alb_dto', 'Dte', $cab, 6) ?>
    <?= f_txt('alb_ref', 'Referència', $cab, 40, 18) ?>
  </div>
 </div>
 <div class="clidades" id="clidades"><?php
   if ($client) echo '<span class="cd">' . h($client['cli_raz']) . '</span><span class="cd">' . h($client['cli_nom']) . '</span><span class="cd">' . h(trim($client['cli_dom'] . ' ' . $client['cli_pob'])) . '</span>'
                   . '<span class="cd2"><span class="cd">' . h($client['cli_dni']) . '</span><span class="cd">' . h($client['cli_te1']) . '</span></span>';
   else echo '<span class="cd mut">' . h(t('Escriu el codi del client.')) . '</span><span class="cd"></span><span class="cd"></span><span class="cd2"><span class="cd"></span><span class="cd"></span></span>';
 ?></div>
</div>

<div class="rej linies" oncontextmenu="return false"><table id="linies" style="width:auto"><?php /* 2.899 (l'usuari: «está muy desequilibrado»): cada columna tan ampla com necessita; abans la taula anava a tota la pantalla i el que sobrava es repartia entre totes */ ?><thead><tr><th><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n cx"><?= h(t('Caixa')) ?></th><th class="n cx"><?= h(t('Env.')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><th class="n"><?= h(t('Devol.')) ?></th>
  <th class="n"><?= h(t('Preu')) ?></th><th class="n"><?= h(t('Iva')) ?></th><th class="n"><?= h(t('Dte')) ?></th><th class="n"><?= h(t('Import')) ?></th>
  <th><?= h(t('Prod')) ?></th><th><?= h(t('Alm')) ?></th><th><?= h(t('Fab')) ?></th><th><?= h(t('T.Art')) ?></th><th><?= h(t('Lote')) ?></th></tr></thead><tbody>
<?php
// Articles de les línies que ja no existeixen: la línia surt en vermell
$artsNo = [];
$codis = array_values(array_unique(array_filter(array_map(fn($l) => (int)$l['lin_art'], $lin))));
if ($codis) {
    $hi = array_map('intval', array_column(q('SELECT art_cod FROM articles WHERE art_cod IN (' . implode(',', array_fill(0, count($codis), '?')) . ')', $codis), 'art_cod'));
    $artsNo = array_flip(array_diff($codis, $hi));
}
// 2.893 (l'usuari): la columna Prod ensenya el GRUP DE PRODUCCIÓ de l'article (art_prod, taula gprod), no l'equivalència.
// lin_artp (equivalència) es continua desant amagat: el fan servir els llistats de producció.
$grupsProd = [];
if ($codis) {
    try {
        foreach (q('SELECT a.art_cod, a.art_prod, g.g_des FROM articles a LEFT JOIN gprod g ON g.g_cod = a.art_prod WHERE a.art_cod IN (' . implode(',', array_fill(0, count($codis), '?')) . ')', $codis) as $r)
            $grupsProd[(int)$r['art_cod']] = ['cod' => $r['art_prod'], 'des' => (string)($r['g_des'] ?? '')];
    } catch (Throwable $e) { error_log('albara grups producció: ' . $e->getMessage()); }
}
// 2.893: Alm, Fab i T.Art també amb el nom (magatzem, centre de fabricació, tipus d'article); el codi es desa amagat com sempre
$nomsAlm = []; $nomsFab = f_opciones('gfab'); $nomsTip = f_opciones('gtipo');   // 2.894 (l'usuari: «el almacén se pone el número, no hace falta el nombre»)
// 2.894 (l'usuari: «aún me falta sitio para los letreros» · «en producción, tipo de artículo y fabricación sí que ha de caber»): cada columna tan ampla com el nom més llarg de la seva taula
$ampla = fn(array $noms) => max(6, min(30, 1 + max(array_map(fn($x) => mb_strlen(trim((string)$x)), $noms ?: ['']))));
// 2.894 (l'usuari: «la producción la has hecho muy ancha» · «fabricación como producción son muy grandes»): només els noms de les línies d'aquest albarà
$wProd = min(25, 5 + $ampla(array_column($grupsProd, 'des')));   // 2.900 (l'usuari: «pa llarga fermentació no se ve» · «en lo que son letras, 5 espacios más»): 5 lletres més
$usats = fn(string $k, array $noms) => array_map(fn($l) => $noms[(string)($l[$k] ?? '')] ?? '', $lin);
$wFab = min(21, 5 + $ampla($usats('lin_cfab', $nomsFab))); $wTip = min(21, 5 + $ampla($usats('lin_mod', $nomsTip)));   // 2.900: 5 lletres més
// 2.912 (l'usuari: «producción, como fabricación y tipo de artículo: se abre la flecha y eliges»): desplegable dels grups de producció
$nomsProd = f_opciones('gprod');
$selProd = function (string $p, string $c, int $ample) use ($nomsProd): string {
    $op = '<option value=""></option>'; if ($c !== '' && !isset($nomsProd[$c])) $op .= '<option value="' . h($c) . '" selected>' . h($c) . '</option>';
    foreach ($nomsProd as $kk => $x) $op .= '<option value="' . h((string)$kk) . '"' . ((string)$kk === $c ? ' selected' : '') . '>' . h(trim((string)$x)) . '</option>';
    return '<select name="' . $p . '[gpr]" class="gprod" title="' . h($c) . '" style="width:' . ($ample + 3) . 'ch;color:#000" tabindex="-1">' . $op . '</select>';
};
$fila = function (int $i, array $l) use ($bloquejat, $artsNo, $grupsProd, $nomsAlm, $nomsFab, $nomsTip, $wProd, $wFab, $wTip, $selProd): string {
    $gp = $grupsProd[(int)($l['lin_art'] ?? 0)] ?? ['cod' => '', 'des' => ''];
    // camp amagat amb el codi (el que es desa) + casella de només lectura amb el nom
    $amb = function (string $camp, $cod, array $noms, int $ample) use ($i): string {
        $c = $cod === null ? '' : (string)$cod; $n = $c !== '' ? ($noms[$c] ?? $c) : '';
        // 2.911 (22/12/2026, l'usuari: «tipo de artículo y fabricación se han de poder modificar con la flecha y elegir»): desplegable amb la taula
        if (in_array($camp, ['cfab', 'mod'], true) && $noms) {
            $op = '<option value=""></option>'; if ($c !== '' && !isset($noms[$c])) $op .= '<option value="' . h($c) . '" selected>' . h($c) . '</option>';
            foreach ($noms as $k => $x) $op .= '<option value="' . h((string)$k) . '"' . ((string)$k === $c ? ' selected' : '') . '>' . h(trim((string)$x)) . '</option>';
            return '<td><select name="l[' . $i . '][' . $camp . ']" class="nom-' . $camp . '" title="' . h($c) . '" style="width:' . ($ample + 3) . 'ch;color:#000" tabindex="-1">' . $op . '</select></td>';
        }
        return '<td><input type="hidden" name="l[' . $i . '][' . $camp . ']" value="' . h($c) . '"><input class="nom-' . $camp . '" value="' . h($n) . '" title="' . h($c) . '" style="width:' . $ample . 'ch" tabindex="-1" readonly></td>';
    };
    $ro = $bloquejat ? ' readonly' : '';
    $v = fn($x, $d = 2) => $x === null || $x === '' ? '' : number_format((float)$x, $d, '.', '');
    $p = 'l[' . $i . ']';
    $no = isset($artsNo[(int)($l['lin_art'] ?? 0)]);
    return '<tr' . ($no ? ' class="noexist" title="' . h(t('Aquest article no existeix.')) . '"' : '') . '><td><input name="' . $p . '[art]" class="n art" data-cerca="articles" data-cerca-extra="&amp;venda=1" data-cerca-titol="' . h(t('Cercar article')) . ' (F2)" title="F2: ' . h(t('Cercar article')) . '" value="' . h($l['lin_art'] ?? '') . '" style="width:6ch"' . $ro . '></td>'
         . '<td><input name="' . $p . '[des]" class="des" value="' . h($l['lin_des'] ?? '') . '" maxlength="35" style="width:35ch"' . $ro . '>' . (($l['lin_enc'] ?? '') === 'S' ? ' <b title="' . h(t('Línia d\'encàrrec')) . '" style="background:#ffe4c4;color:#111;padding:1px 5px;border-radius:4px">ENC</b>' : '') . '</td>'
         . '<td class="cx"><input name="' . $p . '[uni]" class="n uni" value="' . h($v($l['lin_uni'] ?? '', 0)) . '" style="width:5ch"' . $ro . '></td>'
         . '<td class="cx"><input name="' . $p . '[en1]" class="n en1" value="' . h($v($l['lin_en1'] ?? '', 2)) . '" style="width:6ch"' . $ro . '></td>'
         . '<td><input name="' . $p . '[can]" class="n can" value="' . h($v($l['lin_can'] ?? '', 3)) . '" style="width:10ch"' . $ro . '></td>'
         . '<td><input name="' . $p . '[dev]" class="n dev" value="' . h($v($l['lin_dev'] ?? '', 3)) . '" style="width:8ch"' . $ro . '></td>'
         . '<td><input name="' . $p . '[pre]" class="n pre" value="' . h($v($l['lin_pre'] ?? '')) . '" style="width:8ch"' . $ro . '></td>'
         . '<td><input name="' . $p . '[iva]" class="n iva" value="' . h($v($l['lin_iva'] ?? '', 0)) . '" style="width:5ch" tabindex="-1" readonly></td>'
         . '<td><input name="' . $p . '[dto]" class="n dto" value="' . h($v($l['lin_dto'] ?? '')) . '" style="width:7ch"' . $ro . '></td>'
         . '<td class="n imp" style="min-width:9ch">' . h($v($l['lin_imp'] ?? '')) . '</td>'
         . '<td><input type="hidden" name="' . $p . '[artp]" value="' . h($l['lin_artp'] ?? '') . '">' . $selProd($p, ($l['lin_gpr'] ?? null) !== null && $l['lin_gpr'] !== '' ? (string)$l['lin_gpr'] : (string)$gp['cod'], $wProd) . '</td>'
         . $amb('alm', $l['lin_alm'] ?? null, $nomsAlm, 3)
         . $amb('cfab', $l['lin_cfab'] ?? null, $nomsFab, $wFab)
         . $amb('mod', $l['lin_mod'] ?? null, $nomsTip, $wTip)
         . '<td><input name="' . $p . '[lot]" value="' . h($l['lin_lot'] ?? '') . '" maxlength="25" style="width:15ch" tabindex="-1"' . $ro . '></td></tr>';
};
foreach ($lin as $i => $l) echo $fila($i, $l);
if (!$bloquejat) echo $fila(count($lin), []);
?>
</tbody></table></div>
<template id="nova-linia"><?= $bloquejat ? '' : $fila(9999, []) ?></template>

<?php
// Totals com FACWIN: Total Brut, Base Imp., Descompte, I.V.A., R. Equiv. i Total (fins a 3 tipus d'IVA)
$col = ['brut' => [], 'base' => [], 'iva' => [], 'req' => []];
for ($j = 1; $j <= 3; $j++) if ((float)($cab["alb_bru$j"] ?? 0) != 0) {
    $col['brut'][] = $m($cab["alb_bru$j"]); $col['base'][] = $m($cab["alb_bim$j"]);
    $col['iva'][] = '<small>' . (float)$cab["alb_tiva$j"] . '%</small> ' . $m($cab["alb_iva$j"]); $col['req'][] = '<small>' . (float)($cab["alb_treq$j"] ?? 0) . '%</small> ' . $m($cab["alb_req$j"] ?? 0);
}
$caixa = fn($t, $vals) => '<div class="tcaixa"><b>' . h(t($t)) . '</b><div>' . ($vals ? implode('<br>', $vals) : '0,00') . '</div></div>';
echo '<div class="totals albtot" id="totals">' . $caixa('Total Brut', $col['brut']) . $caixa('Base Imp.', $col['base'])
   . '<div class="tcaixa"><b>' . h(t('Descompte')) . '</b><div>' . $m($cab['alb_des'] ?? 0) . '</div></div>'
   . $caixa('I.V.A.', $col['iva']) . $caixa('R. Equiv.', $col['req'])
   . '<div class="tcaixa gran"><b>' . h(t('Total')) . '</b><div>' . $m($cab['alb_pts'] ?? 0) . '</div></div></div>';
?>
</form>
<script src="assets/albara.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php finestra_fi(); foot();
