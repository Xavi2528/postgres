<?php
// Càlcul d'albarans de venda (com FACWIN). Comprovat amb l'albarà A-3 de 02/01/2026:
//   import línia = (quantitat - devolució) × preu × (1 - dte/100)
//   per cada tipus d'IVA (fins a 3): brut = suma d'imports; si els preus porten IVA (alb_tip 'T'): base = brut / (1 + IVA/100),
//   IVA = brut - base; total = suma de bruts. Si no porten IVA (alb_tip 'F', confirmat): base = brut, IVA = base × IVA/100, total = base + IVA.
//   Descompte general de l'albarà (alb_dto %) s'aplica al brut de cada tipus.
declare(strict_types=1);

function alb_import_linia(float $can, float $dev, float $pre, float $dto): float { return round(($can - $dev) * $pre * (1 - $dto / 100), 2); }

/** Totals de l'albarà a partir de les línies: [camps de albcab => valor]. */
function alb_totals(array $linies, string $tip, float $dtoGeneral): array {
    $per = [];
    foreach ($linies as $l) { $iva = (string)(float)$l['lin_iva']; $per[$iva] = ($per[$iva] ?? 0) + (float)$l['lin_imp']; }
    ksort($per, SORT_NUMERIC);
    $t = ['alb_pts' => 0.0, 'alb_des' => 0.0];
    $i = 0;
    foreach ($per as $iva => $brut) {
        if (++$i > 3) throw new RuntimeException('Un albarà no pot tenir més de 3 tipus d\'IVA.');
        $desc = round($brut * $dtoGeneral / 100, 2); $brutD = $brut - $desc; $iv = (float)$iva;
        if ($tip === 'F') { $base = round($brutD, 2); $quota = round($base * $iv / 100, 2); $total = $base + $quota; }
        else { $base = round($brutD / (1 + $iv / 100), 2); $quota = round($brutD - $base, 2); $total = $brutD; }
        $t["alb_bru$i"] = round($brut, 2); $t["alb_bim$i"] = $base; $t["alb_iva$i"] = $quota; $t["alb_tiva$i"] = $iv; $t["alb_req$i"] = 0; $t["alb_treq$i"] = 0;
        $t['alb_pts'] += $total; $t['alb_des'] += $desc;
    }
    for ($j = $i + 1; $j <= 3; $j++) { $t["alb_bru$j"] = 0; $t["alb_bim$j"] = 0; $t["alb_iva$j"] = 0; $t["alb_tiva$j"] = 0; $t["alb_req$j"] = 0; $t["alb_treq$j"] = 0; }
    $t['alb_pts'] = round($t['alb_pts'], 2); $t['alb_des'] = round($t['alb_des'], 2);
    return $t;
}

/**
 * Crea un albarà de venda (albcab + alblin) a l'exercici $any amb el següent número de la sèrie. $ls: línies amb
 * art, des, can, pre, iva, dto, artp, alm, cfab, mod, gru. Retorna la clau (sèrie + número). S'ha de cridar dins d'una transacció.
 */
function alb_crear(int $any, string $serie, int $cli, string $fec, ?string $via, array $ls, ?int $pago = null, float $dtoG = 0.0): string {
    $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albcab WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1);
    $k = $serie . $num;
    ex("INSERT INTO albcab (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_via, alb_abo, alb_pago, alb_dto, alb_pts) VALUES (?,?,?,?,?,?, 'T', ?, ?, ?, ?, 0)",
       [$any, $k, $num, $serie, $cli, $fec, $via, $fec, $pago, $dtoG]);
    alb_desa_linies($any, $k, ['serie' => $serie, 'num' => $num, 'cli' => $cli, 'fec' => $fec, 'via' => $via, 'dto' => $dtoG], $ls);
    return $k;
}

/** (Re)desa les línies d'un albarà i en recalcula els totals. $c: serie, num, cli, fec, via, dto. Dins d'una transacció. */
function alb_desa_linies(int $any, string $k, array $c, array $ls): void {
    [$serie, $num, $cli, $fec, $via, $dtoG] = [$c['serie'], $c['num'], $c['cli'], $c['fec'], $c['via'], (float)$c['dto']];
    ex('DELETE FROM alblin WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
    $linies = []; $n = 0;
    foreach ($ls as $l) {
        $dev = (float)($l['dev'] ?? 0); $imp = alb_import_linia((float)$l['can'], $dev, (float)$l['pre'], (float)$l['dto']);
        $linies[] = ['lin_iva' => (float)$l['iva'], 'lin_imp' => $imp];
        ex("INSERT INTO alblin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_pre, lin_iva, lin_dto, lin_imp, lin_imp1, lin_fec, lin_cli, lin_gru1, lin_via, lin_abo, lin_artp, lin_alm, lin_cfab, lin_mod, lin_car, lin_env, lin_enc, lin_st)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'N','N','N', 1)",
           [$any, $k, ++$n, $serie, $num, $l['art'] ?: null, mb_substr((string)$l['des'], 0, 35), (float)$l['can'], (float)$l['can'], $dev, (float)$l['pre'], (float)$l['iva'], (float)$l['dto'], $imp, $imp,
            $fec, $cli, $l['gru'] ?? null, $via, $fec, ($l['artp'] ?? null) ?: ($l['art'] ?: null), ($l['alm'] ?? null) ?: 1, ($l['cfab'] ?? null) ?: null, ($l['mod'] ?? null) ?: 1]);
    }
    $t = alb_totals($linies, 'T', $dtoG);
    $set = []; $vals = []; foreach ($t as $c => $v) { $set[] = "`$c` = ?"; $vals[] = $v; }
    ex('UPDATE albcab SET ' . implode(', ', $set) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vals, [$any, $k]));
}

/** Preu d'un article per a un client (la tarifa del client; si no, la 1), IVA de l'article i descripció. */
function alb_preu_article(int $art, int $cli): ?array {
    $a = q1('SELECT a.art_cod, a.art_des, a.art_gru, a.art_alm, a.art_cenv, t.tpci FROM articles a LEFT JOIN tiva t ON t.g_cod = a.art_iva WHERE a.art_cod = ?', [$art]);
    if (!$a) return null;
    $c = $cli ? q1('SELECT cli_tar, cli_esp FROM clients WHERE cli_cod = ?', [$cli]) : null;
    $tars = array_values(array_filter([(int)($c['cli_esp'] ?? -1), (int)($c['cli_tar'] ?? 1), 1], fn($x) => $x > 0));
    $p = null; foreach ($tars as $tar) { $p = q1('SELECT pv1, dto1 FROM artpreu WHERE art_cod = ? AND art_tar = ?', [$art, $tar]); if ($p) break; }
    return ['cod' => (int)$a['art_cod'], 'des' => (string)$a['art_des'], 'iva' => (float)($a['tpci'] ?? 0), 'pre' => (float)($p['pv1'] ?? 0), 'dto' => (float)($p['dto1'] ?? 0),
            'gru' => $a['art_gru'], 'alm' => $a['art_alm'], 'env' => (float)($a['art_cenv'] ?? 0)];   // env: unitats per envàs (Caixa × Env. = Quantitat, com FACWIN)
}
