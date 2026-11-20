<?php
// Factures de venda (com FACWIN): la factura (faccabc) agrupa albarans; cada albarà porta alb_fact = clau de la factura
// (sèrie + número). Les línies de la factura són les dels seus albarans sumades per article i preu (més les de faclin, si n'hi ha).
declare(strict_types=1);
require_once __DIR__ . '/albara.php';
require_once __DIR__ . '/venciments.php';

/** Línies dels albarans d'una factura, sumades per article, preu, IVA i dte (com FactAlb.pas de FACWIN, per ordre d'article). */
function fac_linies_albarans(int $any, string $k): array {
    return q('SELECT l.lin_art, MAX(l.lin_des) lin_des, SUM(COALESCE(l.lin_uni, 0)) lin_uni, MAX(l.lin_en1) lin_en1, SUM(COALESCE(l.lin_can, 0)) lin_can, SUM(COALESCE(l.lin_dev, 0)) lin_dev,
                     l.lin_pre, l.lin_iva, l.lin_dto, SUM(COALESCE(l.lin_imp, 0)) lin_imp, MAX(l.lin_lot) lin_lot, MAX(l.lin_gru1) lin_gru1, MAX(l.lin_alm) lin_alm
              FROM alblin l JOIN albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave WHERE c.`any` = ? AND c.alb_fact = ?
              GROUP BY l.lin_art, l.lin_pre, l.lin_iva, l.lin_dto ORDER BY l.lin_art', [$any, $k]);
}
/** Línies d'una factura (21/11/2026, com FACWIN): les de FACLIN, que en generar la factura ja hi copia les dels albarans.
 *  Només si una factura no en té cap (les fetes abans per la web), les dels seus albarans. */
function fac_linies(int $any, string $k): array {
    $fl = q('SELECT * FROM faclin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $k]);
    return $fl ?: fac_linies_albarans($any, $k);
}
/** La factura està passada a comptabilitat? (no es pot tocar) */
function fac_comptabilitzada(array $cab): bool { return strtoupper((string)($cab['alb_cont'] ?? '')) === 'S'; }

/**
 * Crea una factura amb uns albarans pendents (del mateix client). Suma els totals per tipus d'IVA dels albarans, posa el
 * període a la referència i marca els albarans amb la factura. S'ha de cridar dins d'una transacció. Torna la clau.
 */
function fac_crear(int $any, string $serie, int $cli, string $fec, array $albs, ?int $pago, ?float $dto): string {
    $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM faccabc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1);
    $k = $serie . $num;
    $per = []; $des = 0.0; $pts = 0.0; $fecs = [];
    foreach ($albs as $a) {
        for ($j = 1; $j <= 3; $j++) {
            $iv = (string)(float)($a["alb_tiva$j"] ?? 0); if ((float)($a["alb_bru$j"] ?? 0) == 0 && (float)($a["alb_bim$j"] ?? 0) == 0) continue;
            $per[$iv] ??= ['bru' => 0.0, 'bim' => 0.0, 'iva' => 0.0, 'req' => 0.0, 'treq' => (float)($a["alb_treq$j"] ?? 0)];
            $per[$iv]['bru'] += (float)$a["alb_bru$j"]; $per[$iv]['bim'] += (float)$a["alb_bim$j"]; $per[$iv]['iva'] += (float)$a["alb_iva$j"]; $per[$iv]['req'] += (float)($a["alb_req$j"] ?? 0);
        }
        $des += (float)$a['alb_des']; $pts += (float)$a['alb_pts']; $fecs[] = (string)$a['alb_fec'];
    }
    ksort($per, SORT_NUMERIC);
    $c = ['any' => $any, 'alb_clave' => $k, 'alb_num' => $num, 'alb_serie' => $serie, 'alb_cli' => $cli, 'alb_fec' => $fec, 'alb_pts' => round($pts, 2), 'alb_tip' => $albs[0]['alb_tip'] ?? 'T',
          'alb_ref' => date('d/m/Y', strtotime(min($fecs))) . ' AL ' . date('d/m/Y', strtotime(max($fecs))), 'alb_pago' => $pago, 'alb_dto' => $dto ?? (float)($albs[0]['alb_dto'] ?? 0),
          'alb_fact' => '1', 'alb_des' => round($des, 2), 'alb_st' => 'S', 'alb_cont' => null, 'alb_fecf' => $fec];
    $i = 0;
    foreach ($per as $iv => $x) { if (++$i > 3) throw new RuntimeException('Una factura no pot tenir més de 3 tipus d\'IVA.');
        $c["alb_bru$i"] = round($x['bru'], 2); $c["alb_bim$i"] = round($x['bim'], 2); $c["alb_iva$i"] = round($x['iva'], 2); $c["alb_tiva$i"] = (float)$iv; $c["alb_req$i"] = round($x['req'], 2); $c["alb_treq$i"] = $x['treq']; }
    ex('INSERT INTO faccabc (`' . implode('`,`', array_keys($c)) . '`) VALUES (' . implode(',', array_fill(0, count($c), '?')) . ')', array_values($c));
    foreach ($albs as $a) ex('UPDATE albcab SET alb_fact = ? WHERE `any` = ? AND alb_clave = ? AND (alb_fact IS NULL OR alb_fact = \'\')', [$k, $any, $a['alb_clave']]);
    // com FACWIN (FactAlb.pas «Pasa lineas al faclin»): les línies dels albarans es copien a la factura, sumades per article i preu
    $n = 0;
    foreach (fac_linies_albarans($any, $k) as $l)
        ex('INSERT INTO faclin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_uni, lin_en1, lin_can, lin_can1, lin_dev, lin_dev1, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm, lin_lot)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
           [$any, $k, ++$n, $serie, $num, $l['lin_art'], $l['lin_des'], (float)$l['lin_uni'] ?: null, $l['lin_en1'], $l['lin_can'], $l['lin_can'], $l['lin_dev'], $l['lin_dev'], $l['lin_pre'], $l['lin_iva'], $l['lin_dto'],
            round((float)$l['lin_imp'], 2), $fec, $cli, $l['lin_gru1'], $l['lin_alm'] ?: 1, $l['lin_lot']]);
    venc_crear($any, $c, false);                                                 // venciments (Gestió Cobrament) i entregues a compte
    return $k;
}
/**
 * Recalcula els totals d'una factura: els dels seus albarans (per tipus d'IVA, com fac_crear) més les línies fetes a mà
 * (faclin, amb el dte general de la factura). Refà els venciments si no n'hi ha cap de cobrat. Dins d'una transacció.
 */
function fac_recalcular(int $any, string $k): void {
    $cab = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ? FOR UPDATE', [$any, $k]);
    if (!$cab) throw new RuntimeException('Aquesta factura no existeix.');
    $per = []; $des = 0.0; $pts = 0.0;
    $suma = function (array $a) use (&$per) {
        for ($j = 1; $j <= 3; $j++) {
            if ((float)($a["alb_bru$j"] ?? 0) == 0 && (float)($a["alb_bim$j"] ?? 0) == 0) continue;
            $iv = (string)(float)($a["alb_tiva$j"] ?? 0);
            $per[$iv] ??= ['bru' => 0.0, 'bim' => 0.0, 'iva' => 0.0, 'req' => 0.0, 'treq' => (float)($a["alb_treq$j"] ?? 0)];
            foreach (['bru', 'bim', 'iva', 'req'] as $c) $per[$iv][$c] += (float)($a["alb_$c$j"] ?? 0);
        }
    };
    // Com FACWIN: si la factura té línies (FACLIN, que ja porten les dels albarans), el total és el d'aquestes línies;
    // si no en té cap (factures fetes abans per la web), el dels seus albarans. Abans se sumaven les dues coses i sortia doble.
    $ml = q('SELECT lin_iva, lin_imp FROM faclin WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
    if ($ml) { $t = alb_totals($ml, (string)($cab['alb_tip'] ?: 'T'), (float)$cab['alb_dto']); $suma($t); $des += $t['alb_des']; $pts += $t['alb_pts']; }
    else foreach (q('SELECT * FROM albcab WHERE `any` = ? AND alb_fact = ?', [$any, $k]) as $a) { $suma($a); $des += (float)$a['alb_des']; $pts += (float)$a['alb_pts']; }
    ksort($per, SORT_NUMERIC);
    $set = ['alb_pts' => round($pts, 2), 'alb_des' => round($des, 2)]; $i = 0;
    foreach ($per as $iv => $x) { if (++$i > 3) throw new RuntimeException('Una factura no pot tenir més de 3 tipus d\'IVA.');
        $set["alb_bru$i"] = round($x['bru'], 2); $set["alb_bim$i"] = round($x['bim'], 2); $set["alb_iva$i"] = round($x['iva'], 2); $set["alb_tiva$i"] = (float)$iv; $set["alb_req$i"] = round($x['req'], 2); $set["alb_treq$i"] = $x['treq']; }
    for ($j = $i + 1; $j <= 3; $j++) foreach (['bru', 'bim', 'iva', 'tiva', 'req', 'treq'] as $c) $set["alb_$c$j"] = 0;
    $ss = []; $vv = []; foreach ($set as $c => $v) { $ss[] = "`$c` = ?"; $vv[] = $v; }
    ex('UPDATE faccabc SET ' . implode(', ', $ss) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vv, [$any, $k]));
    venc_crear($any, q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]), false);   // si ja hi ha cobraments, no es toquen
}
/** Desa les línies fetes a mà d'una factura (faclin). $ls: art, des, can, pre, iva, dto. Dins d'una transacció. */
function fac_desa_linies(int $any, array $cab, array $ls): void {
    $k = (string)$cab['alb_clave'];
    ex('DELETE FROM faclin WHERE `any` = ? AND lin_clave = ?', [$any, $k]); $n = 0;
    foreach ($ls as $l) {
        $dev = (float)($l['dev'] ?? 0);
        $imp = alb_import_linia((float)$l['can'], $dev, (float)$l['pre'], (float)$l['dto']);
        ex('INSERT INTO faclin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_dev1, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm, lin_uni, lin_en1)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [$any, $k, ++$n, $cab['alb_serie'], $cab['alb_num'], $l['art'] ?: null, mb_substr((string)$l['des'], 0, 35), (float)$l['can'], (float)$l['can'], $dev, $dev, (float)$l['pre'],
            (float)$l['iva'], (float)$l['dto'], $imp, $cab['alb_fec'], $cab['alb_cli'], $l['gru'] ?? null, ($l['alm'] ?? null) ?: 1,
            (float)($l['uni'] ?? 0) ?: null, (float)($l['en1'] ?? 0) ?: null]);   // Caixa i Env. (com FACWIN)
    }
}
/** Esborra una factura no comptabilitzada: els seus albarans tornen a quedar pendents. */
function fac_esborrar(int $any, string $k): void {
    $cab = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ? FOR UPDATE', [$any, $k]);
    if (!$cab) throw new RuntimeException('Aquesta factura no existeix.');
    if (fac_comptabilitzada($cab)) throw new RuntimeException('Aquesta factura ja està comptabilitzada: no es pot esborrar.');
    venc_esborrar($any, $k, false);
    ex('UPDATE albcab SET alb_fact = NULL WHERE `any` = ? AND alb_fact = ?', [$any, $k]);
    ex('DELETE FROM faclin WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
    ex('DELETE FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
}
