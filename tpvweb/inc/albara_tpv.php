<?php
// 2.80 (l'usuari): un tiquet amb un client de FACTURACIÓ no compta a les vendes de la caixa: en acabar es fa un ALBARÀ DE VENDA
// a la base de l'empresa (Oficina), amb les condicions del client, com «Generar albarans» de l'Oficina (erpweb/inc/albara.php):
//   sèrie del client (o A), forma de pagament del client, número següent de la sèrie, data d'avui;
//   preu = tarifa especial del client → la seva tarifa → la 1 (artpreu), amb el descompte d'aquella tarifa; IVA de l'article.
// Mateixos càlculs que erpweb (alb_import_linia / alb_totals amb preus amb IVA, alb_tip 'T'). Tot amb la connexió a la base de l'empresa ($pd).
declare(strict_types=1);

function albt_q1(PDO $pd, string $sql, array $p = []): ?array { $s = $pd->prepare($sql); $s->execute($p); $r = $s->fetch(); return $r ?: null; }
function albt_ex(PDO $pd, string $sql, array $p = []): void { $pd->prepare($sql)->execute($p); }

/** Saldo acumulat del client a Cobrament albarà (com erpweb albpag_saldo / FACWIN AlbPag.RecalSaldo). */
function albt_saldo(PDO $pd, int $any, int $cli): void {
    $s = 0.0; $st = $pd->prepare('SELECT id, lin_tot, lin_can FROM albpag WHERE `any` = ? AND lin_cli = ? ORDER BY lin_fec, id'); $st->execute([$any, $cli]);
    foreach ($st->fetchAll() as $r) { $s = round($s + (float)$r['lin_tot'] - (float)$r['lin_can'], 2); albt_ex($pd, 'UPDATE albpag SET lin_sal = ? WHERE id = ?', [$s, (int)$r['id']]); }
}
/** 2.98: taula albcob de l'Oficina (un cobrament d'albarà per fila), igual que erpweb albpag_taula (inc/albara.php): si no hi és, la crea
 *  i hi posa els cobraments que ja hi havia a albpag. Ojo: ALTER / CREATE fan commit implícit → cridar-la ABANS d'obrir la transacció. */
function albt_cob_taula(PDO $pd): void {
    static $fet = []; $kk = spl_object_id($pd); if (isset($fet[$kk])) return; $fet[$kk] = true;
    try { $pd->query('SELECT 1 FROM albcob LIMIT 1'); return; } catch (Throwable $e) {}
    try {
        if (!albt_q1($pd, "SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'albpag' AND column_name = 'lin_ac'")) $pd->exec('ALTER TABLE albpag ADD COLUMN IF NOT EXISTS lin_ac INT NULL');
        $pd->exec("CREATE TABLE albcob (
            id INT NOT NULL AUTO_INCREMENT, `any` SMALLINT NOT NULL, lin_clave VARCHAR(12) NOT NULL,
            cob_fec DATE NOT NULL, cob_imp DECIMAL(15,2) NOT NULL, cob_cta VARCHAR(30) NULL,
            cob_ori CHAR(1) NOT NULL DEFAULT 'O', cob_tie INT NULL, cob_ac INT NULL, creat DATETIME NULL,
            PRIMARY KEY (id), KEY clau (`any`, lin_clave)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        $pd->exec("INSERT INTO albcob (`any`, lin_clave, cob_fec, cob_imp, cob_cta, cob_ori, cob_ac, creat)
            SELECT `any`, lin_clave, COALESCE(lin_fec, CURDATE()), ROUND(lin_can, 2), NULLIF(TRIM(lin_con), ''), 'M', lin_ac, NOW()
            FROM albpag WHERE COALESCE(lin_can, 0) > 0 AND lin_clave IS NOT NULL");
    } catch (Throwable $e) { error_log('tpvweb albcob: ' . $e->getMessage()); }
}
/** 2.98: un cobrament d'albarà fet a la botiga = una fila a albcob (dia, import, subcompta), com l'Oficina (albcob_nou). Dins de la transacció. */
function albt_cob_nou(PDO $pd, int $any, string $k, string $fec, float $imp, string $cta, int $tie): void {
    try { albt_ex($pd, "INSERT INTO albcob (`any`, lin_clave, cob_fec, cob_imp, cob_cta, cob_ori, cob_tie, creat) VALUES (?,?,?,?,?,'T',?,NOW())",
                  [$any, $k, $fec, round($imp, 2), mb_substr(trim($cta), 0, 30) ?: null, $tie ?: null]); }
    catch (PDOException $e) { if (($e->errorInfo[1] ?? 0) !== 1146) throw $e; error_log('tpvweb albcob (no hi és): ' . $e->getMessage()); }   // 1146: la taula no hi és → com abans
}
/** 2.99: cobra a l'Oficina els documents marcats d'un client de facturació (de mov_pendents: 'A|any|clau' albarà, 'F|clavef|any|num' venciment),
 *  $aplic = [[doc, import], ...]: albarà → albpag + albcob (dia, import, subcompta $cta); factura → venciment liquidat a $cta (si se'n paga
 *  una part, es parteix, com l'Oficina). Ho fan Moviments i Crèdit. Dins d'una transacció de $pdB (albt_cob_taula abans). */
function albt_aplica_docs(PDO $pdB, array $aplic, string $cta, int $cliF, int $tie): void {
    $avui = date('Y-m-d');
    foreach ($aplic as [$d, $p]) {
        $p = round((float)$p, 2); $pp = explode('|', (string)$d['id']);
        if ($d['tip'] === 'A') {                              // albarà: Cobrament albarà (albpag, una fila per albarà) + el cobrament a albcob
            [, $anyA, $kA] = $pp; $anyA = (int)$anyA;
            $ab = albt_q1($pdB, 'SELECT alb_serie, alb_num, alb_cli, alb_fec, alb_pts FROM albcab WHERE `any` = ? AND alb_clave = ?', [$anyA, $kA]); if (!$ab) continue;
            albt_cob_nou($pdB, $anyA, $kA, $avui, $p, $cta, $tie);
            $fi = albt_q1($pdB, 'SELECT id, lin_can FROM albpag WHERE `any` = ? AND lin_clave = ? ORDER BY id LIMIT 1 FOR UPDATE', [$anyA, $kA]);
            if ($fi) { $nou = round((float)$fi['lin_can'] + $p, 2); albt_ex($pdB, 'UPDATE albpag SET lin_can = ?, lin_can1 = ?, lin_tot = ?, lin_fec = ?, lin_con = ? WHERE id = ?', [$nou, $nou, round((float)$ab['alb_pts'], 2), $avui, $cta ?: null, (int)$fi['id']]); }
            else albt_ex($pdB, 'INSERT INTO albpag (`any`, lin_fec, lin_cli, lin_serie, lin_clave, lin_doc, lin_num, lin_con, lin_can, lin_can1, lin_tot, lin_sal, lin_rep) VALUES (?,?,?,?,?,?,1,?,?,?,?,0,NULL)',
                [$anyA, $avui, $cliF, (string)$ab['alb_serie'], $kA, (int)$ab['alb_num'], $cta ?: null, $p, $p, round((float)$ab['alb_pts'], 2)]);
            albt_saldo($pdB, $anyA, $cliF);
        } else {                                              // factura: el venciment liquidat a $cta (si se'n paga una part, es parteix)
            [, $cf, $ay, $nm] = $pp; $ay = (int)$ay; $nm = (int)$nm;
            $v = albt_q1($pdB, 'SELECT * FROM facrec WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ? FOR UPDATE', [$cf, $ay, $nm]); if (!$v) continue;
            $anyT = (int)date('Y');
            albt_ex($pdB, 'UPDATE facrec SET alb_fec = ?, alb_cta = ?, alb_ctab = ?, alb_anyt = ?, alb_pts = ? WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?', [$avui, $cta, $cta, $anyT, $p, $cf, $ay, $nm]);
            $resta = round((float)$v['alb_pts'] - $p, 2);
            if ($resta > 0.004) {
                $n2 = (int)(albt_q1($pdB, 'SELECT MAX(alb_num) m FROM facrec WHERE alb_clavef = ? AND alb_any = ?', [$cf, $ay])['m'] ?? 0) + 1;
                $nou = $v; $nou['alb_num'] = $n2; $nou['alb_clave'] = $v['alb_serie'] . '/' . $v['alb_fact'] . ' ' . $n2; $nou['alb_pts'] = $resta; $nou['alb_cta'] = ''; $nou['alb_rem'] = 0; $nou['alb_anyt'] = $anyT; unset($nou['id']);
                albt_ex($pdB, 'INSERT INTO facrec (`' . implode('`,`', array_keys($nou)) . '`) VALUES (' . implode(',', array_fill(0, count($nou), '?')) . ')', array_values($nou));
            }
        }
    }
}
// ---------- 2.98 (l'usuari: «la tienda podría pedir y la oficina lo pasaría a albarán»): COMANDA OFICINA ----------
// La botiga fa COMANDES DE VENDA a l'Oficina (comcab / comlin, com erpweb inc/comanda.php) al seu client equivalent (t49ten.em_cli),
// una per dia i viatge, amb els preus de la tarifa del client. A l'Oficina (Vendes › Comandes pendents) es passen a albarà;
// llavors comcab.alb_fact = l'albarà i la botiga ja no la pot tocar. comcab.com_tie = la botiga, com_ori = 'T'.
/** comcab / comlin a la base de l'empresa, si no hi són (igual que erpweb comanda_taula). ABANS de cap transacció (CREATE fa commit). */
function comt_taula(PDO $pd): void {
    static $fet = []; $kk = spl_object_id($pd); if (isset($fet[$kk])) return; $fet[$kk] = true;
    $hi = true; try { $pd->query('SELECT 1 FROM comcab LIMIT 1'); $pd->query('SELECT 1 FROM comlin LIMIT 1'); } catch (Throwable $e) { $hi = false; }
    if (!$hi) {
        $pd->exec('CREATE TABLE IF NOT EXISTS comcab LIKE albcab');
        $pd->exec('CREATE TABLE IF NOT EXISTS comlin LIKE alblin');
        if (!albt_q1($pd, "SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'comcab' AND column_name = 'com_tie'"))
            $pd->exec("ALTER TABLE comcab ADD COLUMN com_tie INT NULL, ADD COLUMN com_ori CHAR(1) NULL DEFAULT 'O'");
    }
    // 4.18: tipus de previsió de la comanda (NULL o P = producció, R = revenda)
    try { $pd->query('SELECT com_tip FROM comcab LIMIT 1'); } catch (Throwable $e) { $pd->exec('ALTER TABLE comcab ADD COLUMN com_tip CHAR(1) NULL'); }
}
/** El client equivalent de la botiga a l'Oficina (fitxa de la botiga: Equiv. Client). */
function comt_client(PDO $pd, int $tie): array {
    $c = (int)(albt_q1($pd, 'SELECT em_cli FROM t49ten WHERE em_cod = ?', [$tie])['em_cli'] ?? 0);
    if ($c < 1) throw new RuntimeException('Esta tienda no tiene cliente equivalente en la Oficina (Botigues › fitxa de la botiga › Equiv. Client).');
    $cli = albt_q1($pd, 'SELECT cli_cod, cli_raz, cli_nom, cli_baj, cli_tar, cli_esp, cli_serie, cli_for FROM clients WHERE cli_cod = ?', [$c]);
    if (!$cli) throw new RuntimeException('El cliente equivalente de la tienda (' . $c . ') no existe en la Oficina.');
    return $cli;
}
/** La comanda de la botiga d'aquell dia i viatge (o null). */
function comt_cab(PDO $pd, int $tie, string $fec, string $via, bool $bloca = false, string $tip = 'P'): ?array {
    return albt_q1($pd, "SELECT * FROM comcab WHERE `any` = ? AND com_tie = ? AND alb_fec = ? AND alb_via = ? AND COALESCE(com_tip, 'P') = ? ORDER BY alb_num LIMIT 1" . ($bloca ? ' FOR UPDATE' : ''), [(int)substr($fec, 0, 4), $tie, $fec, $via, $tip]);
}
/** Desa la comanda d'aquell dia i viatge (substitueix les línies). Sense línies: s'esborra. Torna ['k', 'num', 'total'].
 *  4.18: $tip P producció · R revenda; $ori 'T' feta a la botiga · 'O' a l'Oficina. La crida erpweb/inc/previsio_com.php (prv_desar), des dels dos llocs. */
function comt_guardar(PDO $pd, int $tie, string $fec, string $via, array $lineas, string $tip = 'P', string $ori = 'T'): array {
    if ($ori === 'T' && $fec < date('Y-m-d')) throw new RuntimeException('La previsión no puede ser de un día pasado.');
    $cli = comt_client($pd, $tie);
    if (!empty($cli['cli_baj']) && $cli['cli_baj'] <= date('Y-m-d')) throw new RuntimeException('El cliente equivalente de la tienda está de baja en la Oficina.');
    $any = (int)substr($fec, 0, 4);
    $lin = [];
    foreach ($lineas as $x) {
        $art = (int)($x['art'] ?? 0); $can = round((float)($x['can'] ?? 0), 3); if (!$art || $can == 0.0) continue;
        $p = albt_preu($pd, $art, $cli); if (!$p) throw new RuntimeException('El artículo ' . $art . ' no existe en la Oficina.');
        $lin[] = ['art' => $art, 'des' => mb_substr($p['des'], 0, 35), 'can' => $can, 'pre' => $p['pre'], 'iva' => $p['iva'], 'dto' => $p['dto'], 'imp' => round($can * $p['pre'] * (1 - $p['dto'] / 100), 2), 'gru' => $p['gru'], 'alm' => $p['alm'] ?: 1];
    }
    $pd->beginTransaction();
    try {
        $c = comt_cab($pd, $tie, $fec, $via, true, $tip);
        if ($c && trim((string)$c['alb_fact']) !== '') throw new RuntimeException('Esta previsión ya se ha pasado al albarán ' . $c['alb_fact'] . ' en la Oficina: NO MODIFICABLE.');
        if (!$lin) {                                                    // comanda buida: fora
            if ($c) { albt_ex($pd, 'DELETE FROM comlin WHERE `any` = ? AND lin_clave = ?', [$any, $c['alb_clave']]); albt_ex($pd, 'DELETE FROM comcab WHERE `any` = ? AND alb_clave = ?', [$any, $c['alb_clave']]); }
            $pd->commit(); return ['k' => null, 'num' => null, 'total' => 0];
        }
        if (!$c) {
            $bt = albt_q1($pd, 'SELECT em_nom, em_ser FROM t49ten WHERE em_cod = ?', [$tie]) ?? [];
            $serie = strtoupper(trim((string)($cli['cli_serie'] ?? ''))) ?: (strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($bt['em_ser'] ?? ''))) ?: 'A');   // la del client; si no, la de la botiga
            $num = (int)(albt_q1($pd, 'SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM comcab WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1);
            $nomT = trim((string)($bt['em_nom'] ?? ''));
            albt_ex($pd, "INSERT INTO comcab (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_via, alb_abo, alb_pago, alb_dto, alb_pts, alb_ref, com_tie, com_ori, com_tip) VALUES (?,?,?,?,?,?, 'T', ?, ?, ?, 0, 0, ?, ?, ?, ?)",
                [$any, $serie . $num, $num, $serie, (int)$cli['cli_cod'], $fec, $via, $fec, $cli['cli_for'] !== null && $cli['cli_for'] !== '' ? (int)$cli['cli_for'] : null, mb_substr('BOTIGA ' . $tie . ($tip === 'R' ? ' REVENDA' : '') . ($nomT !== '' ? ' ' . $nomT : ''), 0, 40), $tie, $ori, $tip]);
            $c = comt_cab($pd, $tie, $fec, $via, true, $tip);
        }
        $k = (string)$c['alb_clave']; $serie = (string)$c['alb_serie']; $num = (int)$c['alb_num']; $cliCod = (int)$cli['cli_cod'];
        albt_ex($pd, 'DELETE FROM comlin WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
        $n = 0; $per = [];
        foreach ($lin as $l) {
            albt_ex($pd, "INSERT INTO comlin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_pre, lin_iva, lin_dto, lin_imp, lin_imp1, lin_fec, lin_cli, lin_gru1, lin_via, lin_abo, lin_artp, lin_alm, lin_cfab, lin_mod, lin_car, lin_env, lin_enc, lin_st)
                VALUES (?,?,?,?,?,?,?,?,?,0,?,?,?,?,?,?,?,?,?,?,?,?,NULL,1, 'N','N','N', 1)",
                [$any, $k, ++$n, $serie, $num, $l['art'], $l['des'], $l['can'], $l['can'], $l['pre'], $l['iva'], $l['dto'], $l['imp'], $l['imp'], $fec, $cliCod, $l['gru'], $via, $fec, $l['art'], $l['alm']]);
            $iv = (string)(float)$l['iva']; $per[$iv] = ($per[$iv] ?? 0) + $l['imp'];
        }
        // totals (preus amb IVA, com alb_totals de l'Oficina amb alb_tip 'T' i sense descompte general)
        ksort($per, SORT_NUMERIC); if (count($per) > 3) throw new RuntimeException('Una previsión no puede tener más de 3 tipos de IVA.');
        $t = ['alb_pts' => 0.0, 'alb_des' => 0.0]; $i = 0;
        foreach ($per as $iva => $brut) { $i++; $iv = (float)$iva; $base = round($brut / (1 + $iv / 100), 2);
            $t["alb_bru$i"] = round($brut, 2); $t["alb_bim$i"] = $base; $t["alb_iva$i"] = round($brut - $base, 2); $t["alb_tiva$i"] = $iv; $t["alb_req$i"] = 0; $t["alb_treq$i"] = 0; $t['alb_pts'] += $brut; }
        for ($j = $i + 1; $j <= 3; $j++) { $t["alb_bru$j"] = 0; $t["alb_bim$j"] = 0; $t["alb_iva$j"] = 0; $t["alb_tiva$j"] = 0; $t["alb_req$j"] = 0; $t["alb_treq$j"] = 0; }
        $t['alb_pts'] = round($t['alb_pts'], 2);
        $set = []; $vals = []; foreach ($t as $cc => $v) { $set[] = "`$cc` = ?"; $vals[] = $v; }
        albt_ex($pd, 'UPDATE comcab SET ' . implode(', ', $set) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vals, [$any, $k]));
        $pd->commit();
        return ['k' => $k, 'num' => $serie . '-' . $num, 'total' => $t['alb_pts']];
    } catch (Throwable $e) { if ($pd->inTransaction()) $pd->rollBack(); throw $e; }
}
/** Preu de l'article per al client (com alb_preu_article de l'Oficina). */
function albt_preu(PDO $pd, int $art, array $cli): ?array {
    $a = albt_q1($pd, 'SELECT a.art_cod, a.art_des, a.art_gru, a.art_alm, t.tpci FROM articles a LEFT JOIN tiva t ON t.g_cod = a.art_iva WHERE a.art_cod = ?', [$art]);
    if (!$a) return null;
    $tars = array_values(array_filter([(int)($cli['cli_esp'] ?? -1), (int)($cli['cli_tar'] ?? 1), 1], fn($x) => $x > 0));
    $p = null; foreach ($tars as $tar) { $p = albt_q1($pd, 'SELECT pv1, dto1 FROM artpreu WHERE art_cod = ? AND art_tar = ?', [$art, $tar]); if ($p) break; }
    return ['des' => (string)$a['art_des'], 'iva' => (float)($a['tpci'] ?? 0), 'pre' => (float)($p['pv1'] ?? 0), 'dto' => (float)($p['dto1'] ?? 0), 'gru' => $a['art_gru'], 'alm' => $a['art_alm']];
}

/**
 * Crea l'albarà. $ls: [['art' => codi, 'can' => quantitat, 'pre' => preu de la caixa (si la tarifa no en té)]].
 * Torna ['k' => clau, 'serie', 'num', 'total', 'cli' => nom]. Llança RuntimeException si no es pot.
 */
function albt_crear(string $B, int $cliCod, array $ls, string $ref = ''): array {   // 5.127: $ref = «codi BOTIGA DEPENDENTA» (Referència de l'albarà)
    $pd = pdo_mysql($B);
    $cli = albt_q1($pd, 'SELECT cli_cod, cli_raz, cli_nom, cli_baj, cli_tar, cli_esp, cli_serie, cli_for, cli_albc FROM clients WHERE cli_cod = ?', [$cliCod]);
    if (!$cli) throw new RuntimeException('El cliente de facturación ' . $cliCod . ' no existe.');
    if (!empty($cli['cli_baj']) && $cli['cli_baj'] <= date('Y-m-d')) throw new RuntimeException('El cliente ' . $cliCod . ' está de baja.');
    $any = (int)date('Y'); $fec = date('Y-m-d'); $serie = strtoupper(trim((string)($cli['cli_serie'] ?? ''))) ?: 'A';
    $pago = $cli['cli_for'] !== null && $cli['cli_for'] !== '' ? (int)$cli['cli_for'] : null;
    // línies amb el preu del client (si un article no té preu a la tarifa, el de la caixa)
    $lin = [];
    foreach ($ls as $l) {
        $art = (int)($l['art'] ?? 0); $can = round((float)($l['can'] ?? 0), 3); if (!$art || $can == 0.0) continue;
        $p = albt_preu($pd, $art, $cli); if (!$p) throw new RuntimeException('El artículo ' . $art . ' no existe en la Oficina: no se puede hacer el albarán.');
        $pre = $p['pre'] > 0 ? $p['pre'] : round(max(0.0, (float)($l['pre'] ?? 0)), 4);
        $imp = round($can * $pre * (1 - $p['dto'] / 100), 2);
        $lin[] = ['art' => $art, 'des' => mb_substr($p['des'], 0, 35), 'can' => $can, 'pre' => $pre, 'iva' => $p['iva'], 'dto' => $p['dto'], 'imp' => $imp, 'gru' => $p['gru'], 'alm' => $p['alm'] ?: 1];
    }
    if (!$lin) throw new RuntimeException('El albarán no tiene ninguna línea.');
    // Caixa 5.132 (22/12/2026, l'usuari: «una devolución se pone en el primer albarán de venta y que no sea negativo la cantidad»):
    // les línies en negatiu NO fan albarà en negatiu: es descompten (columna Devol.) del PRIMER albarà d'avui d'aquest client sense facturar,
    // a la línia del mateix article, i mai poden deixar la quantitat d'aquell article en negatiu. Si no hi ha albarà o article, no s'accepta.
    $dev = array_values(array_filter($lin, fn($l) => $l['can'] < 0)); $lin = array_values(array_filter($lin, fn($l) => $l['can'] > 0));
    $pd->beginTransaction();
    try {
        $num = 0; $k = ''; $t = ['alb_pts' => 0.0];
        if ($lin) {
        $num = (int)(albt_q1($pd, 'SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albcab WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1);
        $k = $serie . $num;
        albt_ex($pd, "INSERT INTO albcab (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_via, alb_abo, alb_pago, alb_dto, alb_pts, alb_ref) VALUES (?,?,?,?,?,?, 'T', NULL, ?, ?, 0, 0, ?)",
            [$any, $k, $num, $serie, $cliCod, $fec, $fec, $pago, $ref !== '' ? mb_substr($ref, 0, 40) : null]);
        $n = 0; $per = [];
        foreach ($lin as $l) {
            albt_ex($pd, "INSERT INTO alblin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_pre, lin_iva, lin_dto, lin_imp, lin_imp1, lin_fec, lin_cli, lin_gru1, lin_via, lin_abo, lin_artp, lin_alm, lin_cfab, lin_mod, lin_car, lin_env, lin_enc, lin_st)
                VALUES (?,?,?,?,?,?,?,?,?,0,?,?,?,?,?,?,?,?,NULL,?,?,?,NULL,1, 'N','N','N', 1)",
                [$any, $k, ++$n, $serie, $num, $l['art'], $l['des'], $l['can'], $l['can'], $l['pre'], $l['iva'], $l['dto'], $l['imp'], $l['imp'], $fec, $cliCod, $l['gru'], $fec, $l['art'], $l['alm']]);
            $iv = (string)(float)$l['iva']; $per[$iv] = ($per[$iv] ?? 0) + $l['imp'];
        }
        // totals (preus amb IVA, com alb_totals de l'Oficina amb alb_tip 'T' i sense descompte general)
        ksort($per, SORT_NUMERIC); if (count($per) > 3) throw new RuntimeException('Un albarán no puede tener más de 3 tipos de IVA.');
        $t = ['alb_pts' => 0.0, 'alb_des' => 0.0]; $i = 0;
        foreach ($per as $iva => $brut) { $i++; $iv = (float)$iva; $base = round($brut / (1 + $iv / 100), 2);
            $t["alb_bru$i"] = round($brut, 2); $t["alb_bim$i"] = $base; $t["alb_iva$i"] = round($brut - $base, 2); $t["alb_tiva$i"] = $iv; $t["alb_req$i"] = 0; $t["alb_treq$i"] = 0; $t['alb_pts'] += $brut; }
        for ($j = $i + 1; $j <= 3; $j++) { $t["alb_bru$j"] = 0; $t["alb_bim$j"] = 0; $t["alb_iva$j"] = 0; $t["alb_tiva$j"] = 0; $t["alb_req$j"] = 0; $t["alb_treq$j"] = 0; }
        $t['alb_pts'] = round($t['alb_pts'], 2);
        $set = []; $vals = []; foreach ($t as $c => $v) { $set[] = "`$c` = ?"; $vals[] = $v; }
        albt_ex($pd, 'UPDATE albcab SET ' . implode(', ', $set) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vals, [$any, $k]));
        // 2.82: si el client té «Cobrament albarà», la seva fila a Cobrament albarà (com FACWIN CreaAlbC i l'Oficina albpag_alta)
        if (!empty($cli['cli_albc'])) {
            albt_ex($pd, 'INSERT INTO albpag (`any`, lin_fec, lin_cli, lin_serie, lin_clave, lin_doc, lin_num, lin_con, lin_can, lin_can1, lin_tot, lin_sal, lin_rep) VALUES (?,?,?,?,?,?,1,NULL,0,0,?,0,NULL)',
                [$any, $fec, $cliCod, $serie, $k, $num, $t['alb_pts']]);
            albt_saldo($pd, $any, $cliCod);
        }
        }   // fi albarà nou (5.132)
        $kDev = '';
        if ($dev) {
            // l'usuari: «si quedase en negativo, la cantidad que sobre se podría pasar al segundo o al tercer viaje de ese cliente»
            $st = $pd->prepare("SELECT alb_clave, alb_serie, alb_num FROM albcab WHERE `any` = ? AND alb_cli = ? AND alb_fec = ? AND (alb_fact IS NULL OR alb_fact = '') ORDER BY COALESCE(alb_via, '9'), alb_num FOR UPDATE");
            $st->execute([$any, $cliCod, $fec]); $albs = $st->fetchAll(PDO::FETCH_ASSOC);
            if (!$albs) throw new RuntimeException('Este cliente no tiene ningún albarán de hoy: la devolución no se puede hacer (nunca se hace un albarán en negativo).');
            $kDev = (string)$albs[0]['alb_clave']; $tocats = [];
            foreach ($dev as $d) {
                $q = round(-$d['can'], 3);
                foreach ($albs as $c) {
                    if ($q <= 0.0005) break;
                    $l = albt_q1($pd, 'SELECT lin_num, lin_can, lin_dev, lin_dev1, lin_pre, lin_dto FROM alblin WHERE `any` = ? AND lin_clave = ? AND lin_art = ? ORDER BY lin_num LIMIT 1', [$any, $c['alb_clave'], $d['art']]);
                    if (!$l) continue;
                    $lliure = round((float)$l['lin_can'] - (float)$l['lin_dev'], 3); if ($lliure <= 0.0005) continue;
                    $p = min($q, $lliure); $q = round($q - $p, 3); $nd = round((float)$l['lin_dev'] + $p, 3);
                    $i = round(((float)$l['lin_can'] - $nd) * (float)$l['lin_pre'] * (1 - (float)$l['lin_dto'] / 100), 2);
                    albt_ex($pd, 'UPDATE alblin SET lin_dev = ?, lin_dev1 = ?, lin_imp = ?, lin_imp1 = ? WHERE `any` = ? AND lin_clave = ? AND lin_num = ?', [$nd, round((float)$l['lin_dev1'] + $p, 3), $i, $i, $any, $c['alb_clave'], $l['lin_num']]);
                    $tocats[(string)$c['alb_clave']] = $c;
                }
                if ($q > 0.0005) throw new RuntimeException('Del artículo ' . $d['des'] . ' faltan ' . (0 + $q) . ' en los albaranes de hoy de este cliente: la cantidad quedaría en negativo y no se acepta.');
            }
            foreach ($tocats as $kk => $c) {
                $tt = albt_totals($pd, $any, $kk);
                if ($tt < -0.004) throw new RuntimeException('El albarán ' . $c['alb_serie'] . '-' . $c['alb_num'] . ' quedaría en negativo: no se acepta.');
                albt_ex($pd, 'UPDATE albpag SET lin_tot = ? WHERE `any` = ? AND lin_clave = ?', [$tt, $any, $kk]);
                if ($kk === $k) $t['alb_pts'] = $tt;
            }
            if (!empty($cli['cli_albc'])) albt_saldo($pd, $any, $cliCod);
            $kDev = (string)(array_key_first($tocats) ?? $kDev);
        }
        $pd->commit();
    } catch (Throwable $e) { if ($pd->inTransaction()) $pd->rollBack(); throw $e; }
    if (!$lin) { $c = albt_q1($pd, 'SELECT alb_serie, alb_num FROM albcab WHERE `any` = ? AND alb_clave = ?', [$any, $kDev]);   // només devolució: no hi ha res per cobrar
        return ['k' => $kDev, 'serie' => (string)$c['alb_serie'], 'num' => (int)$c['alb_num'], 'any' => $any, 'total' => 0.0, 'dev' => 1, 'cli' => trim((string)($cli['cli_raz'] ?: $cli['cli_nom']))]; }
    return ['k' => $k, 'serie' => $serie, 'num' => $num, 'any' => $any, 'total' => $t['alb_pts'], 'dev' => $dev ? 1 : 0, 'cli' => trim((string)($cli['cli_raz'] ?: $cli['cli_nom']))];
}
/** 5.132: torna a calcular els totals d'un albarà (preus amb IVA, alb_tip 'T', com el de dalt) i torna el total. */
function albt_totals(PDO $pd, int $any, string $k): float {
    $per = []; $st = $pd->prepare('SELECT lin_iva, lin_imp FROM alblin WHERE `any` = ? AND lin_clave = ?'); $st->execute([$any, $k]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $l) { $iv = (string)(float)$l['lin_iva']; $per[$iv] = ($per[$iv] ?? 0) + (float)$l['lin_imp']; }
    ksort($per, SORT_NUMERIC); if (count($per) > 3) throw new RuntimeException('Un albarán no puede tener más de 3 tipos de IVA.');
    $t = ['alb_pts' => 0.0]; $i = 0;
    foreach ($per as $iva => $brut) { $i++; $iv = (float)$iva; $base = round($brut / (1 + $iv / 100), 2);
        $t["alb_bru$i"] = round($brut, 2); $t["alb_bim$i"] = $base; $t["alb_iva$i"] = round($brut - $base, 2); $t["alb_tiva$i"] = $iv; $t['alb_pts'] += $brut; }
    for ($j = $i + 1; $j <= 3; $j++) { $t["alb_bru$j"] = 0; $t["alb_bim$j"] = 0; $t["alb_iva$j"] = 0; $t["alb_tiva$j"] = 0; }
    $t['alb_pts'] = round($t['alb_pts'], 2);
    $set = []; $vals = []; foreach ($t as $c => $v) { $set[] = "`$c` = ?"; $vals[] = $v; }
    albt_ex($pd, 'UPDATE albcab SET ' . implode(', ', $set) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vals, [$any, $k]));
    return $t['alb_pts'];
}
