<?php
// Documents de compra (com FACWIN): ?t=alb Albarans de Compra (albmc/albml) · ?t=com Comandes (albmped/albmlp) · ?t=fac Factures Rebudes (facmc/facml).
// Capçalera, línies (Art., Descripció, Caixa, Env., Quantitat, Preu, Dte, P.Verd, Import, Iva, Alm, Botiga) i totals per IVA
// (els preus de compra són sense IVA; amb R.Equiv. s'hi suma el recàrrec). Mateix ritme que l'albarà de venda (número, Enter, Esc...).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/venciments.php';
require __DIR__ . '/inc/obrador.php';   // proveïdors d'obrador (sèrie F, sense factures) i magatzem de cada proveïdor
require_login();
prov_alm_columna();
$any = any_actual();
$t = in_array($_GET['t'] ?? '', ['alb', 'com', 'fac'], true) ? $_GET['t'] : 'alb';
[$tc, $tl, $titol] = ['alb' => ['albmc', 'albml', 'Albarans de Compra'], 'com' => ['albmped', 'albmlp', 'Comandes'], 'fac' => ['facmc', 'facml', 'Factures Rebudes']][$t];
$url = 'compra.php?t=' . $t;
if ($t === 'fac') { require_once __DIR__ . '/inc/compres.php'; furgo_columnes(); }   // 2.92: furgoneta de les factures de manteniment (alb_fur)
if ($t === 'alb') { require_once __DIR__ . '/inc/compres.php'; compra_pv_columna(); }   // 2.374: P. Verd amb 6 decimals
require_once __DIR__ . '/inc/compres.php';   // 2.376: compra_fila_mu (preu per caixa)
if ($t === 'alb') { require_once __DIR__ . '/inc/lots.php'; lot_taules(); }   // 2.628: lot i caducitat de cada línia (matèria primera) i etiqueta dels sacs
// 2.647 (l'usuari): carpeta de documents de compra i articles pendents (les taules es fan aquí, fora de cap transacció: a MariaDB un CREATE la tancaria)
require_once __DIR__ . '/inc/bustia.php';
if ($t !== 'com') try { bustia_taules(); } catch (Throwable $e) { error_log('erpweb compra bustia: ' . $e->getMessage()); }
$bustiaId = $t !== 'com' ? (int)($_POST['bustia'] ?? $_GET['bustia'] ?? 0) : 0;
$k = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? ''));
if ($k === '' && isset($_GET['n'])) { $sn = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['s'] ?? 'A'))) ?: 'A'; $r = q1("SELECT alb_clave k FROM `$tc` WHERE `any` = ? AND alb_serie = ? AND alb_num = ?", [$any, $sn, (int)$_GET['n']]); $k = $r ? (string)$r['k'] : ''; }
$msg = ''; $err = '';
$N = fn($v) => (float)str_replace(',', '.', trim((string)$v));

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['util'] ?? '') === 'esborrar') {
    csrf_check();
    try { db()->beginTransaction(); $c = q1("SELECT alb_cont FROM `$tc` WHERE `any` = ? AND alb_clave = ? FOR UPDATE", [$any, $k]);
        if (!$c) throw new RuntimeException('Aquest document no existeix.'); if (strtoupper((string)$c['alb_cont']) === 'S') throw new RuntimeException('Ja està comptabilitzat: no es pot esborrar.');
        if ($t === 'fac') { venc_esborrar($any, $k, true); require_once __DIR__ . '/inc/comptabilitat.php'; cont_esborrar($any, '0/' . $k); }   // 2.88: i el seu assentament automàtic
        if ($t === 'alb') lot_esborra_compra($any, $k);   // 2.628: també els seus lots (si ja se n'han obert sacs, no es pot)
        if ($t === 'alb') ex("UPDATE albmped SET alb_fact = NULL WHERE `any` = ? AND alb_fact = ?", [$any, $k]);   // les comandes passades a aquest albarà tornen a quedar pendents
        if ($t === 'fac') ex("UPDATE albmc SET alb_fact = NULL WHERE `any` = ? AND alb_fact = ?", [$any, $k]);     // 2.650: els albarans d'aquesta factura tornen a quedar sense factura
        ex("DELETE FROM `$tl` WHERE `any` = ? AND lin_clave = ?", [$any, $k]); ex("DELETE FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [$any, $k]); db()->commit();
        header("Location: $url&esborrat=" . rawurlencode($k)); exit; }
    catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['util'] ?? '') === 'pendent' && $t === 'alb') {
    // 2.85 (l'usuari): el que falta d'un albarà respecte de les comandes passades queda en una comanda nova pendent (mateix proveïdor i preus)
    csrf_check();
    require_once __DIR__ . '/inc/compres.php';
    try {
        $alb = q1('SELECT alb_serie, alb_num, alb_cli FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
        if (!$alb) throw new RuntimeException('Aquest document no existeix.');
        $ref = mb_substr(t('Pendent albarà') . ' ' . $alb['alb_serie'] . '-' . $alb['alb_num'], 0, 40);
        if (q1('SELECT 1 x FROM albmped WHERE `any` = ? AND alb_cli = ? AND alb_ref = ?', [$any, (int)$alb['alb_cli'], $ref])) throw new RuntimeException('Ja hi ha la comanda del que falta d\'aquest albarà.');
        $falta = array_filter(compra_diferencies_comanda($any, $k), fn($d) => $d['dem'] - $d['arr'] > 0.0005);
        if (!$falta) throw new RuntimeException('No falta res de les comandes.');
        $ls = []; $n = 0;
        foreach ($falta as $art => $d) {
            $o = q1("SELECT l.lin_numc, l.lin_des, l.lin_pre, l.lin_dto, l.lin_iva, l.lin_alm, l.lin_ten, l.lin_uni, l.lin_env, l.lin_gru1, t.tpcr FROM albmped c JOIN albmlp l ON l.`any` = c.`any` AND l.lin_clave = c.alb_clave
                     LEFT JOIN articles a ON a.art_cod = l.lin_art LEFT JOIN tiva t ON t.g_cod = a.art_iva WHERE c.`any` = ? AND c.alb_fact = ? AND l.lin_art = ? ORDER BY c.alb_fec DESC LIMIT 1", [$any, $k, $art]);
            $can = round($d['dem'] - $d['arr'], 4); $pre = (float)($o['lin_pre'] ?? 0); $dl = (float)($o['lin_dto'] ?? 0);
            $ls[] = ['num' => ++$n, 'art' => $art, 'numc' => $o['lin_numc'] ?? null, 'des' => (string)($o['lin_des'] ?? $d['des']), 'uni' => $o['lin_uni'] ?? null, 'env' => $o['lin_env'] ?? null, 'can' => $can, 'pre' => $pre,
                     'dto' => $dl, 'pv' => null, 'imp' => round($can * $pre * (1 - $dl / 100), 2), 'iva' => (float)($o['lin_iva'] ?? 0), 'req' => (float)($o['tpcr'] ?? 0), 'alm' => $o['lin_alm'] ?? 1, 'ten' => $o['lin_ten'] ?? null, 'gru' => $o['lin_gru1'] ?? null];
        }
        $pdo = db(); $pdo->beginTransaction();
        $serie = 'A'; $num = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmped WHERE `any` = ? AND alb_serie = ? FOR UPDATE", [$any, $serie])['n'] ?? 1);
        $kc = $serie . $num; $fec = date('Y') == $any ? date('Y-m-d') : "$any-12-31";
        ex("INSERT INTO albmped (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_pts) VALUES (?,?,?,?,?,?,'F',0)", [$any, $kc, $num, $serie, (int)$alb['alb_cli'], $fec]);
        $set = ['alb_ref' => $ref] + compra_totals($ls, 0.0, false); $ss = []; $vv = []; foreach ($set as $c => $v) { $ss[] = "`$c` = ?"; $vv[] = $v; }
        ex('UPDATE albmped SET ' . implode(', ', $ss) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vv, [$any, $kc]));
        foreach ($ls as $l) ex("INSERT INTO albmlp (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_numc, lin_des, lin_uni, lin_env, lin_can, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm, lin_ten, lin_pv)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", [$any, $kc, $l['num'], $serie, $num, $l['art'], $l['numc'], $l['des'], $l['uni'], $l['env'], $l['can'], $l['pre'], $l['iva'], $l['dto'], $l['imp'], $fec, (int)$alb['alb_cli'], $l['gru'], $l['alm'], $l['ten'], $l['pv']]);
        $pdo->commit();
        header("Location: $url&k=" . rawurlencode($k) . '&pendent=' . rawurlencode("$serie-$num")); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $prov = (int)($_POST['alb_cli'] ?? 0); $fec = (string)($_POST['alb_fec'] ?? ''); if ($t === 'fac') control_any_doc($fec, true); else $any = any_doc($fec, $any, $k === '', $k === '' ? '' : (string)(q1("SELECT alb_fec FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [$any, $k])['alb_fec'] ?? ''));   // 2.790
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data.');   // d'un altre any: es pot, confirmant-ho (control_any_doc)
        if (!q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$prov])) throw new RuntimeException('Aquest proveïdor no existeix.');
        // 24/11/2026 (l'usuari): un proveïdor d'OBRADOR no pot tenir factures i treballa amb la sèrie F obligatòria
        $obr = prov_obrador($prov);
        if ($obr && $t === 'fac') throw new RuntimeException("Aquest proveïdor és d'obrador: no pot tenir factures.");
        $almP = prov_alm($prov);   // el magatzem del proveïdor (si en té, és el de totes les seves línies; si no, el de cada línia)
        $re = !empty($_POST['alb_re']); $dto = $N($_POST['alb_dto'] ?? 0);
        $ls = []; $n = 0;
        foreach ((array)($_POST['l'] ?? []) as $l) {
            // 2.83: la casella Art. Compra porta «article/fila» (706501/12) o només l'article
            $artTxt = trim((string)($l['art'] ?? '')); $numTxt = 0;
            if (preg_match('#^(\d+)\s*/\s*(\d+)$#', $artTxt, $mm)) { $artTxt = $mm[1]; $numTxt = (int)$mm[2]; }
            $l['numc'] = $numTxt ?: ($l['numc'] ?? 0);
            $art = (int)$artTxt; if (!$art && trim((string)($l['des'] ?? '')) === '') continue;
            $a = $art ? q1('SELECT a.art_cod, a.art_gru, t.tpcr FROM articles a LEFT JOIN tiva t ON t.g_cod = a.art_iva WHERE a.art_cod = ?', [$art]) : null;
            if ($art && !$a) throw new RuntimeException("L'article $art no existeix.");
            // 2.83 (l'usuari): article/fila del proveïdor (lin_numc = artprov.art_num, com FACWIN «706501/12»)
            $numc = $art ? ((int)($l['numc'] ?? 0) ?: null) : null;
            if ($numc && !q1('SELECT 1 x FROM artprov WHERE art_cod = ? AND art_num = ?', [$art, $numc])) throw new RuntimeException("L'article $art no té la fila $numc.");
            // 2.89 (l'usuari, com FACWIN): % d'IRPF de la fila del proveïdor (carpeta Comptabilitat) → lin_imp2; la retenció es resta del total a pagar
            $irpf = 0.0;
            if ($art && $t !== 'com') { $ri = $numc ? q1('SELECT art_ir FROM artprov WHERE art_cod = ? AND art_num = ?', [$art, $numc])
                                               : q1('SELECT art_ir FROM artprov WHERE art_cod = ? AND art_prov = ? ORDER BY art_num LIMIT 1', [$art, (int)($_POST['alb_cli'] ?? 0)]);
                $irpf = (float)($ri['art_ir'] ?? 0); }
            $can = $N($l['can'] ?? 0); $pre = $N($l['pre'] ?? 0); $dl = $N($l['dto'] ?? 0); $pvl = round($N($l['pv'] ?? 0), 6); $uni = $N($l['uni'] ?? 0);
            // 2.376 (l'usuari, com FACWIN AlbCompra.pas l.1204): fila amb «Càlcul per Caixes» → el preu (i el punt verd) és per CAIXA: import = caixes × preu
            $mu = $art && $uni != 0.0 && $can != 0.0 && compra_fila_mu($art, $numc, $prov);
            $base = $mu ? $uni : $can;
            // 2.374 (l'usuari, com FACWIN): l'import de la línia porta el punt verd (quantitat × P. Verd)
            $ls[] = ['num' => ++$n, 'art' => $art ?: null, 'numc' => $numc,'des' => mb_substr(trim((string)($l['des'] ?? '')), 0, 35), 'uni' => $uni ?: null, 'env' => $N($l['env'] ?? 0) ?: null, 'can' => $can, 'pre' => $pre,
                     'dto' => $dl, 'pv' => $pvl ?: null, 'imp' => round($base * $pre * (1 - $dl / 100) + $base * $pvl, 2), 'iva' => $N($l['iva'] ?? 0), 'req' => (float)($a['tpcr'] ?? 0),
                     'alm' => $almP ?: ((int)($l['alm'] ?? 0) ?: 1), 'ten' => (int)($l['ten'] ?? 0) ?: null, 'gru' => $a['art_gru'] ?? null,
                     'irpf' => $irpf, 'pdfk' => (string)($l['pdfk'] ?? ''), 'pdfref' => mb_substr(trim((string)($l['pdfref'] ?? '')), 0, 20),
                     'ant' => (int)($l['n'] ?? 0), 'lot' => (string)($l['lot'] ?? ''), 'cad' => (string)($l['cad'] ?? '')];   // 2.83: concepte del PDF d'on ve la línia (per aprendre'n l'article)
        }
        $pdo = db(); $pdo->beginTransaction();
        $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['alb_serie'] ?? 'A'))) ?: 'A';
        if ($obr) $serie = SERIE_OBRADOR;
        if ($k === '') {
            $num = (int)($_POST['num_nou'] ?? 0);
            if ($num > 0) { if (q1("SELECT 1 x FROM `$tc` WHERE `any` = ? AND alb_serie = ? AND alb_num = ? FOR UPDATE", [$any, $serie, $num])) throw new RuntimeException("Ja existeix el document $serie-$num."); }
            else $num = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM `$tc` WHERE `any` = ? AND alb_serie = ? FOR UPDATE", [$any, $serie])['n'] ?? 1);
            $k = $serie . $num; ex("INSERT INTO `$tc` (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_pts) VALUES (?,?,?,?,?,?,'F',0)", [$any, $k, $num, $serie, $prov, $fec]);
        }
        $cab = q1("SELECT * FROM `$tc` WHERE `any` = ? AND alb_clave = ? FOR UPDATE", [$any, $k]);
        if (strtoupper((string)($cab['alb_cont'] ?? '')) === 'S') throw new RuntimeException('Ja està comptabilitzat: no es pot modificar.');
        $nomesTotP = $t === 'fac' && !empty($_POST['nomes_tot']);
        if ($nomesTotP) $ls = [];   // 2.90: només totals → sense línies
        $tot = compra_totals($ls, $dto, $re);
        if ($nomesTotP) {
            // 2.90 (l'usuari): factura de serveis només amb totals: base i % d'IVA de cada tipus (fins a 3), sense descompte
            $per = [];
            for ($n = 1; $n <= 3; $n++) {
                $b = round($N($_POST['tb'][$n] ?? 0), 2); if ($b == 0.0) continue;
                $p = $N($_POST['tiva'][$n] ?? 0); $key = (string)$p;
                if (isset($per[$key])) { $per[$key]['b'] += $b; continue; }
                $rq = $re ? (float)(q1('SELECT tpcr FROM tiva WHERE tpci = ? LIMIT 1', [$p])['tpcr'] ?? 0) : 0.0;
                $per[$key] = ['p' => $p, 'b' => $b, 'rq' => $rq];
            }
            if (!$per) throw new RuntimeException('Posa la base (o el total) de la factura.');
            $tot = ['alb_pts' => 0.0, 'alb_des' => 0.0]; $i = 0;
            foreach ($per as $x) { $i++;
                $q = round($x['b'] * $x['p'] / 100, 2); $r = $re ? round($x['b'] * $x['rq'] / 100, 2) : 0.0;
                $tot["alb_bru$i"] = $x['b']; $tot["alb_bim$i"] = $x['b']; $tot["alb_iva$i"] = $q; $tot["alb_tiva$i"] = $x['p']; $tot["alb_req$i"] = $r; $tot["alb_treq$i"] = $re ? $x['rq'] : 0;
                $tot['alb_pts'] += $x['b'] + $q + $r; }
            for ($j = $i + 1; $j <= 3; $j++) foreach (['bru', 'bim', 'iva', 'tiva', 'req', 'treq'] as $c) $tot["alb_$c$j"] = 0;
            $tot['alb_pts'] = round($tot['alb_pts'], 2);
            $tot['alb_cta'] = preg_replace('/\D/', '', (string)($_POST['alb_cta'] ?? '')) ?: null;
            $irT = $N($_POST['irpf_tot'] ?? 0); $baseT = array_sum(array_column($per, 'b'));
            $retT = round($baseT * $irT / 100, 2);
        }
        // 2.89: IRPF (com FACWIN: alb_des2 = retenció, alb_pts2 = total a pagar; els venciments ja van pel líquid)
        $ret = 0.0; foreach ($ls as $l) if ($l['irpf'] != 0.0) $ret += $l['imp'] * (1 - $dto / 100) * $l['irpf'] / 100;
        $ret = round($ret, 2); if ($nomesTotP) $ret = $retT;
        $tot['alb_des2'] = $ret; $tot['alb_pts2'] = $ret != 0.0 ? round($tot['alb_pts'] - $ret, 2) : 0;
        $set = ['alb_cli' => $prov, 'alb_fec' => $fec, 'alb_re' => $re ? 1 : 0, 'alb_dto' => $dto, 'alb_veh' => mb_substr(trim((string)($_POST['alb_veh'] ?? '')), 0, $t === 'fac' ? 25 : 12) ?: null,
                'alb_fecf' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['alb_fecf'] ?? '')) ? $_POST['alb_fecf'] : null, 'alb_mon' => (int)($_POST['alb_mon'] ?? 0) ?: null,
                'alb_ref' => mb_substr(trim((string)($_POST['alb_ref'] ?? '')), 0, 40) ?: null] + $tot;
        if ($t === 'fac') { $fur = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string)($_POST['alb_fur'] ?? '')));
            if ($fur !== '' && !q1('SELECT 1 x FROM vehiculo WHERE g_mat = ?', [$fur])) throw new RuntimeException("La furgoneta $fur no existeix.");
            $set['alb_fur'] = $fur ?: null; }
        if ($t === 'fac') { $set['alb_pag'] = !empty($_POST['alb_pag']) ? 1 : 0; $set['alb_st'] = 'S';
            if (!(int)($cab['alb_pago'] ?? 0) || (int)$cab['alb_cli'] !== $prov) $set['alb_pago'] = (int)(q1('SELECT cli_for FROM proveed WHERE g_cod = ?', [$prov])['cli_for'] ?? 0) ?: null; }
        $ss = []; $vv = []; foreach ($set as $c => $v) { $ss[] = "`$c` = ?"; $vv[] = $v; }
        ex("UPDATE `$tc` SET " . implode(', ', $ss) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vv, [$any, $k]));
        if ($t === 'alb') $ls = lot_numera($any, $k, $ls);   // 2.628: amb lots, cada línia conserva el número (és a l'etiqueta dels sacs)
        ex("DELETE FROM `$tl` WHERE `any` = ? AND lin_clave = ?", [$any, $k]);
        foreach ($ls as $l) ex("INSERT INTO `$tl` (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_numc, lin_des, lin_uni, lin_env, lin_can, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm, lin_ten, lin_pv, lin_imp2)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", [$any, $k, $l['num'], $cab['alb_serie'], $cab['alb_num'], $l['art'], $l['numc'], $l['des'], $l['uni'], $l['env'], $l['can'], $l['pre'], $l['iva'], $l['dto'], $l['imp'], $fec, $prov, $l['gru'], $l['alm'], $l['ten'], $l['pv'], $l['irpf'] ?: null]);
        if ($t === 'alb') lot_desa_compra($any, $k, $ls);
        if ($t !== 'com') pendent_desar($t, (int)$any, $k, $prov, $ls);   // 2.647: línies del document sense article nostre → Articles pendents (botó vermell)
        if ($t === 'fac') venc_crear($any, q1("SELECT * FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [$any, $k]), true);   // venciments (Gestió Pagament) i entregues a compte
        if ($t === 'alb')   // comandes passades a l'albarà: queden marcades amb l'albarà (alb_fact), com FACWIN, i ja no surten com a pendents
            foreach (array_filter(explode(',', preg_replace('/[^A-Za-z0-9,]/', '', (string)($_POST['comandes'] ?? '')))) as $kc)
                ex("UPDATE albmped SET alb_fact = ? WHERE `any` = ? AND alb_clave = ? AND alb_cli = ? AND COALESCE(alb_fact, '') = ''", [$k, $any, $kc, $prov]);
        if ($t === 'fac')   // 2.650 (l'usuari): albarans passats a la factura: queden marcats amb la factura (alb_fact) i ja no surten com a pendents de facturar
            foreach (array_filter(explode(',', preg_replace('/[^A-Za-z0-9,]/', '', (string)($_POST['albarans'] ?? '')))) as $ka)
                ex("UPDATE albmc SET alb_fact = ? WHERE `any` = ? AND alb_clave = ? AND alb_cli = ? AND COALESCE(alb_fact, '') = ''", [$k, $any, $ka, $prov]);
        $pdo->commit();
        $nom = $cab['alb_serie'] . '-' . $cab['alb_num'];
        // 2.85 (l'usuari): l'albarà (i la factura) actualitzen el cost de la darrera compra de l'article i de la fila del proveïdor
        if ($t !== 'com') { require_once __DIR__ . '/inc/compres.php';
            try { compra_actualitzar_costos($tc, $tl, $any, $k); } catch (Throwable $e) { error_log('erpweb compra costos: ' . $e->getMessage()); } }
        // 2.88 (l'usuari): la factura rebuda es comptabilitza sola en desar-la (si no es pot, s'avisa i la factura queda desada igualment)
        $avisCont = '';
        if ($t === 'fac') { require_once __DIR__ . '/inc/comptabilitat.php';
            try { $avisCont = cont_factura_rebuda($any, $k); } catch (Throwable $e) { error_log('erpweb compra comptabilitat: ' . $e->getMessage()); $avisCont = t('No s\'ha pogut fer l\'assentament de la factura.'); } }
        // 2.81 (l'usuari): el PDF llegit amb «Llegir PDF» queda desat amb la factura (com si s'hagués pujat a «Document PDF»)
        // 2.83: aprèn l'article i la descripció de cada concepte del PDF (la propera factura d'aquest proveïdor ja sortirà amb els articles)
        // 2.374 (l'usuari): també als ALBARANS de compra (llegits del PDF o de la foto)
        if ($t !== 'com' && array_filter(array_column($ls, 'pdfk'))) {
            require_once __DIR__ . '/inc/pdf.php';
            pdf_apres_desar($prov, array_map(fn($l) => [$l['pdfk'], (int)$l['art'], $l['numc'], $l['des']], array_filter($ls, fn($l) => $l['pdfk'] !== '' && $l['art'])));
            // (l'usuari) el codi del proveïdor que porta la factura queda a la seva fila (Codi Article Fabricant) si encara no en té
            foreach ($ls as $l) if ($l['pdfref'] !== '' && $l['art'] && $l['numc'])
                try { ex("UPDATE artprov SET art_cfab = ? WHERE art_cod = ? AND art_num = ? AND art_prov = ? AND COALESCE(art_cfab, '') = ''", [$l['pdfref'], (int)$l['art'], (int)$l['numc'], $prov]); }
                catch (Throwable $e) { error_log('erpweb compra cfab: ' . $e->getMessage()); }
        }
        $u = $_FILES['pdf_llegit'] ?? null;
        // 2.444 (l'usuari: «en facturas y albaranes compra no está entrada foto o pdf»): també als albarans i també la FOTO llegida amb la IA
        if (($t === 'fac' || $t === 'alb') && $u && ($u['error'] ?? 1) === UPLOAD_ERR_OK) {
            require_once __DIR__ . '/inc/pdf.php';
            require_once __DIR__ . '/inc/efactura.php';
            // 2.562 (l'usuari): la factura electrònica (XML) es desa tal com ha arribat, a part del PDF o la foto
            if ($t === 'fac' && efac_es_xml((string)file_get_contents((string)$u['tmp_name'], false, null, 0, 200))) $e = pdf_desar_xml($u, (int)$any, $cab);
            else $e = pdf_desar_pujat($u, (int)$any, ($t === 'fac' ? pdf_noms_factura_compra($cab) : pdf_noms_albara_compra($cab))[0], false);
            if ($e !== '') { error_log('erpweb compra: document de ' . $k . ': ' . $e); $avisCont = trim($avisCont . ' ' . t('La factura s\'ha desat, però el document no') . ': ' . $e); }
            // 2.647: venia de la Carpeta de documents de compra: allà queda com a entrat (i el fitxer ja és el document d'aquest albarà o factura)
            elseif ($bustiaId > 0) try { bustia_entrat($bustiaId, $t, (int)$any, $k); } catch (Throwable $e2) { error_log('erpweb compra bustia entrat: ' . $e2->getMessage()); }
        }
        // 2.628 (l'usuari: «toda la materia prima debe entrar con lote y caducidad»): s'avisa del que falta, sense aturar res
        if ($t === 'alb' && !$obr) { $mp = array_flip(lot_materies()); $sl = count(array_filter($ls, fn($l) => $l['art'] && $l['can'] > 0 && isset($mp[$l['art']]) && (trim($l['lot']) === '' || !lot_data($l['cad']))));
            if ($sl) $avisCont = trim($avisCont . ' ' . sprintf(t('Matèries primeres sense lot o caducitat: %d.'), $sl)); }
        if (!empty($_POST['sortir'])) { header('Location: inici.php'); exit; }   // Sortir → Desar: desa i surt
        header('Location: ' . $url . (!empty($_POST['seguent']) ? '&nou=1&desat=' : '&k=' . rawurlencode($k) . '&desat=') . rawurlencode($nom) . '&dk=' . rawurlencode($k) . ($avisCont !== '' ? '&avisc=' . rawurlencode($avisCont) : '')); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb compra: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['desat'])) $msg = t('Document desat') . ': ' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$_GET['desat']);
if (isset($_GET['esborrat'])) $msg = t('Document esborrat') . ': ' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$_GET['esborrat']);
if (isset($_GET['avisc'])) $err = mb_substr((string)$_GET['avisc'], 0, 250);   // 2.88: la factura s'ha desat però no s'ha pogut comptabilitzar
if (isset($_GET['pendent'])) $msg = t('Comanda creada amb el que falta') . ': ' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$_GET['pendent']);
$cab = $k !== '' ? q1("SELECT * FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [$any, $k]) : null;
$nou = !$cab; $lin = $cab ? q("SELECT * FROM `$tl` WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", [$any, $k]) : [];
$numNou = $nou ? max(0, (int)($_GET['num'] ?? 0)) : 0;
$serieNova = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['s'] ?? 'A'))) ?: 'A';   // 2.523: la sèrie triada en donar d'alta un número
$cab = $cab ?? ['alb_serie' => $serieNova, 'alb_num' => $numNou ?: '', 'alb_fec' => $t !== 'fac' || date('Y') == $any ? date('Y-m-d') : "$any-01-01", 'alb_cli' => '', 'alb_dto' => 0, 'alb_re' => 0, 'alb_veh' => '', 'alb_fecf' => date('Y-m-d'), 'alb_mon' => ''];
$bloc = strtoupper((string)($cab['alb_cont'] ?? '')) === 'S';
$prov = $cab['alb_cli'] !== '' ? q1('SELECT * FROM proveed WHERE g_cod = ?', [(int)$cab['alb_cli']]) : null;
$ant = !$nou ? q1("SELECT alb_clave k FROM `$tc` WHERE `any` = ? AND alb_serie = ? AND alb_num < ? ORDER BY alb_num DESC LIMIT 1", [$any, $cab['alb_serie'], $cab['alb_num']]) : null;
$seg = !$nou ? q1("SELECT alb_clave k FROM `$tc` WHERE `any` = ? AND alb_serie = ? AND alb_num > ? ORDER BY alb_num LIMIT 1", [$any, $cab['alb_serie'], $cab['alb_num']]) : null;
$pdfUrl = (!$nou && $t !== 'com') ? 'pdf.php?t=' . ($t === 'fac' ? 'fcomp' : 'acomp') . '&k=' . rawurlencode($k) : null;   // 2.444: també albarans (PDF o foto)

head($titol);
$dk = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['dk'] ?? ''));   // document acabat de desar: enllaç per tornar-hi
$avis = ($msg ? '<span class="okmsg">' . ($dk !== '' && $dk !== $k ? '<a href="' . h($url) . '&amp;k=' . h(rawurlencode($dk)) . '" title="' . h(t('Tornar a obrir aquest document')) . '">' . h($msg) . '</a>' : h($msg)) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : '') . ($bloc ? '<span class="err">' . h(t('Comptabilitzat: només consulta')) . '</span>' : '')
       . (!$nou && $t === 'fac' && strtoupper((string)($cab['alb_cont'] ?? '')) === 'A'   // 2.88: assentament automàtic (es refà en desar)
          ? '<span class="okmsg cauto">' . h(t('Comptabilitzada automàticament')) . (($ap = q1('SELECT lin_clave FROM diario WHERE `any` = ? AND lin_tras = ? LIMIT 1', [$any, '0/' . $k])) ? ' · ' . h(t('Apunt')) . ' ' . h((string)$ap['lin_clave']) : '') . '</span>' : '');
finestra($titol, $t === 'fac' ? 'compra' : 'albara', array_merge([
    ['menys', 'Esborrar línia (F8)', $bloc ? null : 'id:bf8'], ['mes', 'Inserir línia (Ins)', $bloc ? null : 'id:bins'], '|',
    ...($t === 'com' ? [['copiar', 'Copiar comandes', 'href:compra_copiar.php' . ($nou ? '' : '?k=' . rawurlencode($k))], ['com_pend', 'Comprovar mínims', 'href:compra_minims.php']] : []),   // 2.610 (l'usuari): de comandes ja fetes, comandes noves · 2.611: el que s'ha de demanar
    ['llistat', 'Llistat'], ['imprimir', 'Imprimir', 'id:bimprang'], ['esborrar', 'Esborrar el document', ($nou || $bloc) ? null : 'id:besb'],
    ['desar', 'Desar (Ctrl+S)', $bloc ? null : 'submit:desar'], ['cercar', 'Cercar (F2)', 'id:bcerca'], ['pdf', 'Document (PDF o foto)', $pdfUrl ? 'pdf:' . $pdfUrl : null],
    ...($t === 'alb' ? [['etiqueta', 'Etiquetes dels sacs (lot i caducitat)', $nou ? null : 'pdf:lot_etiq.php?y=' . $any . '&k=' . rawurlencode($k)]] : []),   // 2.628
], $t === 'fac' && $nou ? [['llegirpdf', 'Llegir PDF de la factura', 'id:bllegirpdf'], ['llegiria', 'Llegir la factura amb IA (PDF o foto)', 'id:bllegiria'], ['llegirxml', 'Llegir factura electrònica (XML)', 'id:bllegirxml']]
 : ($t === 'alb' && $nou ? [['llegirpdf', 'Llegir PDF de l\'albarà', 'id:bllegirpdf'], ['llegiria', 'Llegir l\'albarà amb IA (PDF o foto)', 'id:bllegiria']] : []), [['sortir', 'Sortir', 'href:inici.php']]), $avis);
echo imp_rang_dades('c' . $t, $nou ? null : $cab);   // 2.151: Imprimir amb filtres (compra_imp.php)
finestra_cerca('Cercar document', 'api.php?f=compres&t=' . $t . '&s=' . rawurlencode((string)($cab['alb_serie'] ?? '')),$url . '&k=', 'Número, document del proveïdor, codi o nom...', 'c' . $t);
$fv = fn($x, $d = 2) => $x === null || $x === '' ? '' : number_format((float)$x, $d, '.', '');
?>
<?php
// 2.85 (l'usuari): ALBARÀ contra les COMANDES que s'hi han passat: el que falta, el que sobra i el que no s'havia demanat (fora del formulari #fitxa)
$difs = [];
if ($t === 'alb' && !$nou) { require_once __DIR__ . '/inc/compres.php'; try { $difs = compra_diferencies_comanda($any, $k); } catch (Throwable $e) { error_log('erpweb compra difs: ' . $e->getMessage()); } }
if ($difs) {
    $q3 = fn($v) => rtrim(rtrim(number_format((float)$v, 3, ',', '.'), '0'), ',');
    echo '<div id="avisdemanat"><b>' . h(t('Diferències amb la comanda')) . '</b><ul>';
    $falta = false;
    foreach ($difs as $a => $d) {
        $dif = $d['arr'] - $d['dem']; if ($dif < 0) $falta = true;
        $txt = $d['dem'] == 0.0 ? t('No demanat') : ($dif < 0 ? t('Falten') . ' ' . $q3(-$dif) : t('Sobren') . ' ' . $q3($dif));
        echo '<li class="' . ($dif < 0 ? 'falta' : 'sobra') . '">' . h("$a " . $d['des']) . ' · ' . h(t('Demanat')) . ' ' . h($q3($d['dem'])) . ' · ' . h(t('Arribat')) . ' ' . h($q3($d['arr'])) . ' → <b>' . h($txt) . '</b></li>';
    }
    echo '</ul>';
    if ($falta && !$bloc) echo '<form method="post" action="' . h($url) . '&amp;k=' . h(rawurlencode($k)) . '"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="util" value="pendent">'
                            . '<button class="bcopia">' . icona_f('compra', 16) . ' ' . h(t('Deixar pendent el que falta (comanda nova)')) . '</button></form>';
    echo '</div>';
}
?>
<?php if (!$nou && !$bloc): ?><form method="post" id="fesb" action="<?= h($url) ?>&amp;k=<?= h(rawurlencode($k)) ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="util" value="esborrar"></form><?php endif; ?>
<form method="post" id="fitxa" enctype="multipart/form-data" class="fitxa compra albara"<?= $t === 'fac' ? ' data-tancats="' . h(implode(',', anys_tancats())) . '"' : '' ?> action="<?= h($url) ?><?= $nou ? '' : '&amp;k=' . h(rawurlencode($k)) ?>" data-t="<?= $t ?>" data-num="<?= h((string)$cab['alb_num']) ?>" data-nou="<?= $nou ? 1 : 0 ?>" data-url="<?= h($url) ?>"
  data-msg-alta="<?= h(t('El document %s no existeix. El vols donar d\'alta?')) ?>" data-msg-esc="<?= h(t('És correcte? Es desarà el document i es passarà al següent.')) ?>" data-msg-treu="<?= h(t('Esborrar la línia «%s». És correcte?')) ?>"
  data-msg-esb="<?= h(t('Segur que vols esborrar el document') . ' ' . $cab['alb_serie'] . '-' . $cab['alb_num'] . '?') ?>"
  data-msg-com-prov="<?= h(t('Primer posa el proveïdor.')) ?>" data-msg-com-cap="<?= h(t('Aquest proveïdor no té comandes pendents.')) ?>"
  data-msg-com-titol="<?= h(t('Comandes pendents')) ?>" data-msg-com-ok="<?= h(t('Passar a l\'albarà')) ?>"
  data-msg-alb-titol="<?= h(t('Albarans sense factura')) ?>" data-msg-alb-ok="<?= h(t('Passar a la factura')) ?>" data-msg-alb-cap="<?= h(t('Aquest proveïdor no té albarans sense factura.')) ?>" data-k="<?= h($nou ? '' : $k) ?>"
  data-msg-cop-titol="<?= h(t(['com' => 'Copiar comanda', 'alb' => 'Copiar albarà', 'fac' => 'Copiar factura'][$t])) ?>" data-msg-cop-cap="<?= h(t('Aquest proveïdor no té documents anteriors.')) ?>"
  data-msg-altafila="<?= h(t('Aquest proveïdor no té l\'article %s. Li afegeixo (fila nova)?')) ?>" data-msg-altaqual="<?= h(t('Posa\'t a la línia sense article (en groc) que vols donar d\'alta.')) ?>"
  data-msg-altaart="<?= h(t('Donar d\'alta l\'article «%s» (de compra) per a aquest proveïdor?')) ?>" data-msg-altafet="<?= h(t('Article %s donat d\'alta. Quan puguis, completa\'n la fitxa (grup, subcomptes...).')) ?>"
  data-msg-pacte="<?= h(t('Pactat %p · Factura %f · Diferència %d')) ?>" data-msg-pacmes="<?= h(t('%n línies més cares que el pactat: %i € de més. Cal reclamar-ho al proveïdor.')) ?>"
  data-msg-pacmenys="<?= h(t('%n línies més barates que el pactat: %i €.')) ?>"
  data-msg-caixa="<?= h(t('Preu per caixa (Càlcul per Caixes)')) ?>"
  data-reqs="<?php $rqs = []; try { foreach (q('SELECT tpci, tpcr FROM tiva WHERE tpci IS NOT NULL') as $r) $rqs[(string)(float)$r['tpci']] = (float)$r['tpcr']; } catch (Throwable $e) {} echo h(json_encode($rqs)); /* 2.377: totals al moment (R.Equiv. de cada IVA) */ ?>"
  data-tt="<?= h(json_encode(['brut' => t('Total Brut'), 'base' => t('Base Imp.'), 'dte' => t('Descompte'), 'iva' => t('I.V.A.'), 'req' => t('R. Equiv.'), 'tot' => t('Total')], JSON_UNESCAPED_UNICODE)) ?>"
  <?php if ($t === 'alb') echo 'data-mp="' . h(json_encode(lot_materies())) . '" data-msg-mp="' . h(t('Matèria primera: falta el lot o la caducitat')) . '"'; ?> data-msg-nocodi="<?= h(t('No hi ha codi d\'article.')) ?>" data-msg-si="<?= h(t('Sí')) ?>" data-msg-no="<?= h(t('No')) ?>" data-msg-artp="<?= h(t('Articles del proveïdor')) ?>" data-msg-arts="<?= h(t('Tots els articles')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="comandes" id="comandes" value=""><?php if ($t === 'fac'): ?><input type="hidden" name="albarans" id="albarans" value=""><?php endif; ?><input type="hidden" name="num_nou" value="<?= $numNou ?: '' ?>"><input type="hidden" name="seguent" id="seguent" value=""><input type="hidden" name="sortir" id="sortir" value="">
<?php if ($t !== 'com' && $nou): require_once __DIR__ . '/inc/ia.php'; $esAlb = $t === 'alb'; ?><input type="file" name="pdf_llegit" id="pdf_llegit" accept="application/pdf,.pdf,image/jpeg,image/png,image/webp" hidden data-ia="<?= ia_disponible() ? '1' : '' ?>" data-csrf="<?= h(csrf()) ?>"<?php if ($bustiaId > 0 && ($bxx = q1('SELECT nom FROM compra_bustia WHERE id = ? AND estat = 0', [$bustiaId]))): ?> data-bustia="<?= $bustiaId ?>" data-bustianom="<?= h((string)$bxx['nom']) ?>" data-bustiaia="<?= !empty($_GET['ia']) ? '1' : '' ?>"<?php endif; ?> data-msg="<?= h(json_encode([
  // 2.647: Carpeta de documents de compra
  // 2.650 (l'usuari): factura → primer els albarans
  'noalbs' => t('No he trobat cap albarà de %s sense factura. Vols entrar la factura?'), 'albstitol' => t('Albarans de %s sense factura'),
  'albsfer' => t('Fer la factura amb els albarans marcats'), 'albsno' => t('Entrar la factura llegida (sense albarans)'), 'cancel' => t('Cancel·lar'),
  'albsmarcats' => t('Marcats'), 'albsposats' => t('Albarans passats a la factura'), 'totalbs' => t('Total dels albarans'),
  'bustia' => t('Document de la carpeta'), 'nobustia' => t('No s\'ha pogut obrir el document de la carpeta.'), 'rellegir' => t('Ja hi ha línies llegides d\'aquest document. Es treuen i es torna a llegir?'),
  // 2.374 (l'usuari): també als albarans de compra, i FOTOS (només amb la IA)
  'foto' => t('Una foto només es pot llegir amb la IA: fes servir «Llegir amb IA».'), 'buscar' => t('Buscar el nostre article'),
  'ok1' => t('Article trobat'), 'dubte' => t('Comprova l\'article (trobat per semblança)'), 'ambdubte' => t('per comprovar (en taronja)'),
  'iallegint' => t($esAlb ? 'La IA està llegint l\'albarà... (pot trigar fins a un minut)' : 'La IA està llegint la factura... (pot trigar fins a un minut)'), 'iasenseclau' => t("Falta la clau de la IA al servidor (anthropic_api_key a config.local.php)."),
  'iacost' => t('Cost de la IA'), 'titolia' => t($esAlb ? 'Llegir l\'albarà amb IA' : 'Llegir la factura amb IA'), 'dadesia' => t('Dades llegides per la IA'),
  'llegint' => t('Llegint el PDF...'), 'nopdf' => t('No s\'ha pogut llegir el PDF.'), 'sensetext' => t('Aquest PDF no té text (és una foto o un escaneig): fes servir «Llegir amb IA».'),
  'titol' => t($esAlb ? 'Llegir PDF de l\'albarà' : 'Llegir PDF de la factura'), 'prov' => t('Proveïdor'), 'noprov' => t('No s\'ha trobat el proveïdor (ni pel NIF ni pel nom)'), 'fac' => t($esAlb ? 'Albarà' : 'Factura'), 'data' => t($esAlb ? 'Data Alb.' : 'Data Fra'),
  'linies' => t('Línies'), 'ambart' => t('amb article (en verd)'), 'senseart' => t('sense article (en groc: toca la lupa i tria\'n l\'article)'), 'cap' => t('No s\'ha trobat cap línia d\'articles.'),
  'totpdf' => t($esAlb ? 'Total de l\'albarà' : 'Total del PDF'), 'totcalc' => t('Total calculat'), 'quadra' => t('Quadra'), 'noquadra' => t('NO QUADRA: revisa les línies'), 'notrobat' => t('no trobat'),
  // 2.562 (l'usuari): factura electrònica (XML)
  'titolxml' => t('Llegir factura electrònica (XML)'), 'dadesxml' => t('Dades de la factura electrònica'), 'xmllegint' => t('Llegint la factura electrònica...'), 'noxml' => t('No s\'ha pogut llegir la factura electrònica.'),
  'totxml' => t('Total de la factura'), 'ajust' => t('Descomptes i càrrecs generals'), 'arrod' => t('Arrodoniment'), 'venc' => t('Venciment'), 'irpf' => t('comprova que surti a Total a pagar en desar'),
  'textpdf' => t('Text del PDF'), 'ok' => t('D\'acord'), 'jahiha' => t('Ja hi ha línies. Les del document s\'afegiran al final. Continuar?'),
], JSON_UNESCAPED_UNICODE)) ?>"><?php if (!empty($bxx)): ?><input type="hidden" name="bustia" value="<?= $bustiaId ?>"><?php endif; endif; ?>
<div class="albcap"><div class="col">
  <div class="fila">
    <?php $serOp = f_opciones('gserie', 'g_cod', 'g_cod'); try { foreach (q("SELECT DISTINCT alb_serie s FROM `$tc` WHERE `any` = ? AND COALESCE(alb_serie, '') <> ''", [$any]) as $r) $serOp[(string)$r['s']] ??= (string)$r['s']; } catch (Throwable $e) {} ksort($serOp, SORT_STRING);   // (2.26) també les sèries que ja hi ha (p. ex. F) ?>
    <?= $nou ? f_sel('alb_serie', 'Sèrie', ['alb_serie' => $serieNova], $serOp) : '<label class="c"><span>' . h(t('Sèrie')) . '</span><input id="serie" value="' . h($cab['alb_serie']) . '" readonly tabindex="-1" style="width:4ch"></label>' ?>
    <label class="c"><span><?= h(t('Document')) ?></span><input id="codi" value="<?= h((string)$cab['alb_num']) ?>" class="n" style="width:8ch" placeholder="<?= h(t('(nou)')) ?>"<?= $numNou ? '' : ' autofocus' ?>></label>
    <label class="c"><span><?= h(t('Data')) ?></span><input type="date" name="alb_fec" id="alb_fec" value="<?= h((string)$cab['alb_fec']) ?>" required<?= $numNou ? ' autofocus' : '' ?>></label>
    <?php if ($t !== 'com'): ?><label class="c"><span><?= h(t($t === 'fac' ? 'Factura' : 'Albarà')) ?></span><input name="alb_veh" value="<?= h((string)$cab['alb_veh']) ?>" style="width:14ch"></label>
    <label class="c"><span><?= h(t($t === 'fac' ? 'Data Fra' : 'Data Alb.')) ?></span><input type="date" name="alb_fecf" value="<?= h((string)$cab['alb_fecf']) ?>"></label><?php endif; ?>
    <?= $ant ? '<a class="fl" href="' . h($url) . '&amp;k=' . rawurlencode($ant['k']) . '">' . icona_f('ant', 22) . '</a>' : '' ?><?= $seg ? '<a class="fl" href="' . h($url) . '&amp;k=' . rawurlencode($seg['k']) . '">' . icona_f('seg', 22) . '</a>' : '' ?>
  </div>
  <div class="fila">
    <label class="c"><span><?= h(t('Proveïdor')) ?></span><input name="alb_cli" id="alb_cli" value="<?= h((string)$cab['alb_cli']) ?>" class="n" style="width:8ch" required data-cerca="proveidors" data-cerca-titol="<?= h(t('Cercar proveïdor')) ?> (F2)"></label>
    <label class="k"><input type="checkbox" name="alb_re" id="alb_re" value="1"<?= !empty($cab['alb_re']) ? ' checked' : '' ?>> <?= h(t('R.Equiv.')) ?></label>
    <?php if ($t === 'fac'): ?><label class="k"><input type="checkbox" name="alb_pag" value="1"<?= !empty($cab['alb_pag']) ? ' checked' : '' ?>> <?= h(t('Al Comptat')) ?></label><?php endif; ?>
    <label class="c"><span><?= h(t('Botiga')) ?></span><input name="alb_mon" value="<?= h((string)$cab['alb_mon']) ?>" class="n" style="width:6ch"></label>
    <label class="c"><span><?= h(t('Dte')) ?></span><input name="alb_dto" id="alb_dto" value="<?= h($fv($cab['alb_dto'])) ?>" class="n" style="width:6ch"></label>
  </div>
  <?php if (!$bloc): ?><div class="fila botsprov">
    <?php /* 2.471 (l'usuari: «trabajan igual que los albaranes»): fora «Articles del proveïdor (F3)» i «Tots els articles (F2)»; només F2 segons el camp */ ?>
    <?php if ($nou): // copiar: només en un document nou (demanat per l'usuari) ?><button type="button" id="bcopc" class="bcopia" title="<?= h(t(['com' => 'Copiar les línies d\'una comanda anterior d\'aquest proveïdor', 'alb' => 'Copiar les línies d\'un albarà anterior d\'aquest proveïdor', 'fac' => 'Copiar les línies d\'una factura anterior d\'aquest proveïdor'][$t])) ?>"><?= icona_f('albara', 16) ?> <?= h(t(['com' => 'Copiar comanda', 'alb' => 'Copiar albarà', 'fac' => 'Copiar factura'][$t])) ?></button><?php endif; ?><?php /* 2.875 (l'usuari: «en albaranes de compra también ha de estar modificar albarán») */ ?><button type="button" id="bmodc" class="bcopia" title="<?= h(t('Triar un document de qualsevol proveïdor per modificar-lo')) ?>"><?= icona_f('albara', 16) ?> <?= h(t(['com' => 'Modificar comanda', 'alb' => 'Modificar albarà', 'fac' => 'Modificar factura'][$t])) ?></button>
    <button type="button" id="baltaart" class="bcopia" title="<?= h(t('Donar d\'alta l\'article de la línia on ets (la que no en té, en groc)')) ?>"><?= icona_f('nou', 16) ?> <?= h(t('Alta article')) ?></button>
    <button type="button" id="bcxenv" class="bcopia" aria-pressed="true" title="<?= h(t('Veure o amagar les columnes Caixa i Env.')) ?>"><?= h(t('Caixa i envàs')) ?>: <b class="sino"><?= h(t('Sí')) ?></b></button>
    <?php if ($t !== 'com'): $nBus = bustia_n(); $nPen = pendent_n(); // 2.647 (l'usuari): la carpeta dels PDF i fotos per entrar, i el botó vermell dels articles que no hem sabut trobar ?>
    <a class="bcopia bbustia" href="bustia_compra.php" title="<?= h(t('PDF i fotos d\'albarans i factures per entrar')) ?>"><?= icona_f('obrir', 16) ?> <?= h(t('Carpeta de documents')) ?> (<?= $nBus ?>)</a>
    <?php if ($nPen): ?><a class="bcopia bpendent" href="compra_pendents.php" title="<?= h(t('Línies llegides dels documents que no tenen article nostre: digues quin article és')) ?>">⚠ <?= h(t('Articles pendents')) ?> (<?= $nPen ?>)</a><?php endif; ?>
    <?php endif; ?>
    <?php if ($t === 'alb'): ?><button type="button" id="bcom" class="bcopia" title="<?= h(t('Passar les comandes pendents d\'aquest proveïdor a l\'albarà')) ?>"><?= icona_f('compra', 16) ?> <?= h(t('Passar comandes')) ?></button><?php endif; ?>
    <?php if ($t === 'fac'): // 2.650 (l'usuari): la factura es fa amb els albarans del proveïdor que encara no tenen factura ?><button type="button" id="balbs" class="bcopia" title="<?= h(t('Passar els albarans d\'aquest proveïdor que encara no tenen factura')) ?>"><?= icona_f('albara', 16) ?> <?= h(t('Passar albarans')) ?></button><?php endif; ?>
  </div><?php endif; ?>
  <?php if ($t === 'fac' && !$nou) { $albsF = []; try { $albsF = q("SELECT alb_clave k, alb_serie s, alb_num n FROM albmc WHERE `any` = ? AND alb_fact = ? ORDER BY alb_fec, alb_num", [$any, $k]); } catch (Throwable $e) {}
    if ($albsF) echo '<div class="fila albsfac">' . h(t('Albarans d\'aquesta factura')) . ': ' . implode(' · ', array_map(fn($a) => '<a href="compra.php?t=alb&amp;k=' . h(rawurlencode((string)$a['k'])) . '">' . h($a['s'] . '-' . $a['n']) . '</a>', $albsF)) . '</div>'; } ?>
  <div class="fila"><label class="c"><span><?= h(t('Referència')) ?></span><input name="alb_ref" value="<?= h((string)($cab['alb_ref'] ?? '')) ?>" maxlength="40" style="width:40ch"></label>
  <?php // 2.90 (l'usuari, com la casella «Total» de FACWIN): factura de serveis només amb totals (bases i IVA), sense línies d'articles
  $nomesTot = $t === 'fac' && !$nou && !$lin && (float)($cab['alb_bim1'] ?? 0) != 0.0;
  if ($t === 'fac'): ?><label class="k"><input type="checkbox" name="nomes_tot" id="nomes_tot" value="1"<?= $nomesTot ? ' checked' : '' ?><?= $bloc ? ' disabled' : '' ?>> <?= h(t('Només totals')) ?></label>
  <?php // 2.92 (l'usuari): factura de manteniment d'una furgoneta (es veu a General › Arxius Generals › Furgonetes)
  $furs = []; try { foreach (q("SELECT g_mat, g_des FROM vehiculo WHERE COALESCE(g_mat, '') <> '' ORDER BY g_des") as $r) $furs[(string)$r['g_mat']] = (string)$r['g_des']; } catch (Throwable $e) {}
  if ($furs): ?><label class="c"><span><?= h(t('Furgoneta')) ?></span><select name="alb_fur"<?= $bloc ? ' disabled' : '' ?>><option value=""></option><?php foreach ($furs as $k2 => $d2) echo '<option value="' . h($k2) . '"' . ((string)($cab['alb_fur'] ?? '') === $k2 ? ' selected' : '') . '>' . h($d2 . ' · ' . $k2) . '</option>'; ?></select></label><?php endif; endif; ?></div>
 </div>
 <div class="clidades" id="clidades"><?php $c = $prov ?? [];
   echo '<span class="cd">' . h($c['g_des'] ?? '') . '</span><span class="cd">' . h($c['g_nom'] ?? '') . '</span><span class="cd">' . h(trim(($c['g_dom'] ?? '') . ' ' . ($c['g_pob'] ?? ''))) . '</span><span class="cd2"><span class="cd">' . h($c['g_dni'] ?? '') . '</span><span class="cd">' . h($c['g_te1'] ?? '') . '</span></span>'; ?></div>
</div>
<?php if ($t === 'fac'):
    $tivas = []; try { foreach (q('SELECT DISTINCT tpci FROM tiva WHERE tpci IS NOT NULL ORDER BY tpci') as $r) $tivas[] = (float)$r['tpci']; } catch (Throwable $e) {}
    $ctaDef = (string)($cab['alb_cta'] ?? '') ?: (string)($prov['g_par'] ?? '');
    $irTot = ((float)($cab['alb_des2'] ?? 0) != 0.0 && (float)($cab['alb_bim1'] ?? 0) + (float)($cab['alb_bim2'] ?? 0) + (float)($cab['alb_bim3'] ?? 0) != 0.0)
        ? round((float)$cab['alb_des2'] / ((float)$cab['alb_bim1'] + (float)$cab['alb_bim2'] + (float)$cab['alb_bim3']) * 100, 2) : '';
    $ro = $bloc ? ' readonly' : ''; ?>
<div id="paneltot" class="paneltot"<?= $nomesTot ? '' : ' hidden' ?>>
  <table><thead><tr><th class="n"><?= h(t('Base Imp.')) ?></th><th class="n"><?= h(t('% IVA')) ?></th><th class="n"><?= h(t('I.V.A.')) ?></th><th class="n"><?= h(t('Total')) ?></th></tr></thead><tbody>
  <?php for ($n = 1; $n <= 3; $n++): $tv = $nomesTot ? (float)($cab["alb_tiva$n"] ?? 0) : ($n === 1 ? 21.0 : 0.0); $bs = $nomesTot && (float)($cab["alb_bim$n"] ?? 0) != 0.0 ? (float)$cab["alb_bim$n"] : null; ?>
    <tr><td><input name="tb[<?= $n ?>]" class="n tb" value="<?= $bs !== null ? h(number_format($bs, 2, '.', '')) : '' ?>" style="width:11ch"<?= $ro ?>></td>
      <td><select name="tiva[<?= $n ?>]" class="tiva"<?= $bloc ? ' disabled' : '' ?>><?php foreach ($tivas as $p) echo '<option value="' . h((string)$p) . '"' . (abs($p - $tv) < 0.001 ? ' selected' : '') . '>' . h((string)($p + 0)) . '</option>'; ?></select></td>
      <td class="n tiv"></td><td><input class="n ttot" style="width:11ch" title="<?= h(t('Escriu el total (IVA inclòs) i es calcula la base')) ?>"<?= $ro ?>></td></tr>
  <?php endfor; ?>
  </tbody></table>
  <div class="fila">
    <label class="c"><span><?= h(t('Subcompta despesa')) ?></span><input name="alb_cta" value="<?= h($ctaDef) ?>" class="n" style="width:11ch" data-cerca="subctes"<?= $ro ?>></label>
    <label class="c"><span><?= h(t('% IRPF')) ?></span><input name="irpf_tot" value="<?= h((string)$irTot) ?>" class="n" style="width:6ch"<?= $ro ?>></label>
    <span class="totpag"><?= h(t('Total a pagar')) ?>: <b id="totpag"></b></span>
  </div>
</div>
<?php endif; ?>
<div class="rej linies" oncontextmenu="return false"><table id="linies"><thead><tr><th><?= h(t('Art. Compra')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Caixa')) ?></th><th class="n"><?= h(t('Env.')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><?php if ($t === 'alb') echo '<th>' . h(t('Lot')) . '</th><th>' . h(t('Caducitat')) . '</th>'; ?>
  <th class="n"><?= h(t('Preu')) ?></th><th class="n"><?= h(t('Dte')) ?></th><th class="n"><?= h(t('P. Verd')) ?></th><th class="n"><?= h(t('Import')) ?></th><th class="n"><?= h(t('Iva')) ?></th><th class="n"><?= h(t('Alm')) ?></th><th class="n"><?= h(t('Botiga')) ?></th></tr></thead><tbody>
<?php
// 2.83: preu net pactat de la fila del proveïdor de cada línia (per l'avís vermell / verd de les factures)
$pacs = [];
if ($t === 'fac') foreach ($lin as $l) if ((int)($l['lin_art'] ?? 0) && (int)($l['lin_numc'] ?? 0)) {
    $r = q1('SELECT art_pvf, art_fec1, art_fec2 FROM artprov WHERE art_cod = ? AND art_num = ?', [(int)$l['lin_art'], (int)$l['lin_numc']]);
    if ($r && (float)$r['art_pvf'] > 0) $pacs[$l['lin_art'] . '/' . $l['lin_numc']] = $r;
}
$lots = $t === 'alb' && !$nou ? lot_de_compra($any, $k) : [];   // 2.628
$pend = $t !== 'com' && !$nou ? pendent_doc($t, (int)$any, $k) : [];   // 2.647: línies sense article nostre (en vermell)
$fila = function (int $i, array $l) use ($bloc, $fv, $pacs, $t, $lots, $pend): string {
    $ro = $bloc ? ' readonly' : ''; $p = 'l[' . $i . ']';
    $in = fn($c, $cls, $v, $w, $extra = '') => '<td><input name="' . $p . '[' . $c . ']" class="' . $cls . '" value="' . h($v) . '" style="width:' . $w . 'ch"' . $ro . $extra . '></td>';
    $codi = (string)($l['lin_art'] ?? '') . ((int)($l['lin_numc'] ?? 0) ? '/' . (int)$l['lin_numc'] : '');
    $pc = $pacs[$codi] ?? null;
    $mu = (int)($l['lin_art'] ?? 0) && compra_fila_mu((int)$l['lin_art'], (int)($l['lin_numc'] ?? 0) ?: null, (int)($l['lin_cli'] ?? 0));   // 2.376: preu per caixa
    $pn = !(int)($l['lin_art'] ?? 0) ? ($pend[(int)($l['lin_num'] ?? -1)] ?? null) : null;
    // 2.647: la línia pendent porta amagats el concepte i el codi del proveïdor (si es torna a desar sense article, continua pendent; amb article, s'aprèn)
    $amag = $pn ? '<input type="hidden" name="' . $p . '[pdfk]" value="' . h((string)($pn['pdfk'] ?? '')) . '"><input type="hidden" name="' . $p . '[pdfref]" value="' . h((string)($pn['ref'] ?? '')) . '">' : '';
    $tr = '<tr' . ($pn ? ' class="pendent" title="' . h(t('Article pendent') . ': ' . trim(($pn['ref'] ? $pn['ref'] . ' ' : '') . (string)$pn['des'])) . '"' : '') . ($pc ? ' data-pac="' . h((string)(float)$pc['art_pvf']) . '" data-pacd="' . h((string)$pc['art_fec1']) . '" data-paca="' . h((string)$pc['art_fec2']) . '"' : '') . ($mu ? ' data-mu="1" title="' . h(t('Preu per caixa (Càlcul per Caixes)')) . '"' : '') . '>';
    $lt = $lots[(int)($l['lin_num'] ?? 0)] ?? null; $mes = ($lt['n'] ?? 0) > 1 ? ' readonly title="' . h(t('Aquesta línia té diversos lots (de FACWIN).')) . '"' : '';
    $ctl = $t !== 'alb' ? '' : '<td><input type="hidden" name="' . $p . '[n]" value="' . h((string)($l['lin_num'] ?? '')) . '"><input name="' . $p . '[lot]" class="llot" maxlength="' . ($mes ? 200 : 120) . '" autocomplete="off" value="' . h((string)($lt['lot'] ?? '')) . '" style="width:13ch"' . $ro . $mes . '></td>'
         . '<td><input type="date" name="' . $p . '[cad]" class="lcad" value="' . h((string)($lt['cad'] ?? '')) . '"' . $ro . ($mes ? ' readonly' : '') . '></td>';
    return $tr . substr($in('art', 'n art', $codi, 10, ' data-cerca="artcompra"'), 0, -5) . $amag . '</td>' . $in('des', 'des', (string)($l['lin_des'] ?? ''), 30, ' maxlength="35"')
         . $in('uni', 'n uni', $fv($l['lin_uni'] ?? '', 0), 5) . $in('env', 'n env', $fv($l['lin_env'] ?? '', 2), 6) . $in('can', 'n can', $fv($l['lin_can'] ?? '', 3), 8) . $ctl
         . $in('pre', 'n pre', $fv($l['lin_pre'] ?? '', 3), 8) . $in('dto', 'n dto', $fv($l['lin_dto'] ?? '', 2), 5) . $in('pv', 'n pv', ($l['lin_pv'] ?? '') === '' || $l['lin_pv'] === null ? '' : rtrim(rtrim(number_format((float)$l['lin_pv'], 5, '.', ''), '0'), '.'), 10)
         . '<td class="n imp">' . h($fv($l['lin_imp'] ?? '', 2)) . '</td>' . $in('iva', 'n iva', $fv($l['lin_iva'] ?? '', 0), 4, ' tabindex="-1"') . $in('alm', 'n', (string)($l['lin_alm'] ?? ''), 3, ' tabindex="-1"') . $in('ten', 'n', (string)($l['lin_ten'] ?? ''), 4, ' tabindex="-1"') . '</tr>';
};
foreach ($lin as $i => $l) echo $fila($i, $l);
if (!$bloc) echo $fila(count($lin), []);
?>
</tbody></table></div>
<template id="nova-linia"><?= $bloc ? '' : $fila(9999, []) ?></template>
<?php $m = fn($x) => number_format((float)$x, 2, '.', ','); $col = ['b' => [], 'bi' => [], 'iv' => [], 'rq' => []];
for ($j = 1; $j <= 3; $j++) if ((float)($cab["alb_bim$j"] ?? 0) != 0) { $col['b'][] = $m($cab["alb_bru$j"]); $col['bi'][] = $m($cab["alb_bim$j"]); $col['iv'][] = '<small>' . (float)$cab["alb_tiva$j"] . '</small> ' . $m($cab["alb_iva$j"]); $col['rq'][] = '<small>' . (float)$cab["alb_treq$j"] . '</small> ' . $m($cab["alb_req$j"]); }
$cx = fn($tt, $v) => '<div class="tcaixa"><b>' . h(t($tt)) . '</b><div>' . ($v ? implode('<br>', $v) : '0.00') . '</div></div>';
echo '<div class="totals albtot" id="totals">' . $cx('Total Brut', $col['b']) . $cx('Base Imp.', $col['bi']) . '<div class="tcaixa"><b>' . h(t('Descompte')) . '</b><div>' . $m($cab['alb_des'] ?? 0) . '</div></div>' . $cx('I.V.A.', $col['iv']) . $cx('R. Equiv.', $col['rq'])
   . '<div class="tcaixa gran"><b>' . h(t('Total')) . '</b><div>' . $m($cab['alb_pts'] ?? 0) . '</div></div>';
// 2.89 (com FACWIN): factura amb IRPF → la retenció i el total a pagar
if ((float)($cab['alb_des2'] ?? 0) != 0.0) {
    $pcs = array_values(array_unique(array_filter(array_map(fn($l) => (float)($l['lin_imp2'] ?? 0), $lin))));
    echo '<div class="tcaixa irpf"><b>' . h(t('IRPF')) . (count($pcs) === 1 ? ' ' . h((string)($pcs[0] + 0)) . '%' : '') . '</b><div>' . $m($cab['alb_des2']) . '</div></div>'
       . '<div class="tcaixa gran irpf"><b>' . h(t('Total a pagar')) . '</b><div>' . $m($cab['alb_pts2']) . '</div></div>';
}
echo '</div>'; ?>
</form>
<?php if ($t === 'alb'): ?><style>#linies tr.falot .llot,#linies tr.falot .lcad{background:#ffe0b2}</style><script src="assets/lot.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script><?php endif; ?>
<script src="assets/compra.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php if ($t !== 'com' && $nou): ?><script src="assets/llegirpdf.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script><?php endif; ?>
<?php finestra_fi(); foot();
