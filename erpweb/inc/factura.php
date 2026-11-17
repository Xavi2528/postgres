<?php
// Factures de venda (com FACWIN): la factura (faccabc) agrupa albarans; cada albarà porta alb_fact = clau de la factura
// (sèrie + número). Les línies de la factura són les dels seus albarans sumades per article i preu (més les de faclin, si n'hi ha).
declare(strict_types=1);
require_once __DIR__ . '/albara.php';
require_once __DIR__ . '/venciments.php';

/** Línies d'una factura: alblin dels albarans de la factura, sumades per article, descripció, preu, IVA i dte. */
function fac_linies(int $any, string $k): array {
    $ls = q('SELECT l.lin_art, MAX(l.lin_des) lin_des, SUM(COALESCE(l.lin_can, 0)) lin_can, SUM(COALESCE(l.lin_dev, 0)) lin_dev, l.lin_pre, l.lin_iva, l.lin_dto, SUM(COALESCE(l.lin_imp, 0)) lin_imp, MAX(l.lin_lot) lin_lot
             FROM alblin l JOIN albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave WHERE c.`any` = ? AND c.alb_fact = ?
             GROUP BY l.lin_art, l.lin_pre, l.lin_iva, l.lin_dto ORDER BY MIN(c.alb_fec), MIN(l.lin_num)', [$any, $k]);
    foreach (q('SELECT * FROM faclin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $k]) as $l) $ls[] = $l;   // factures fetes a mà
    return $ls;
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
    venc_crear($any, $c, false);                                                 // venciments (Gestió Cobrament) i entregues a compte
    return $k;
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
