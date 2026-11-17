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

/** Preu d'un article per a un client (la tarifa del client; si no, la 1), IVA de l'article i descripció. */
function alb_preu_article(int $art, int $cli): ?array {
    $a = q1('SELECT a.art_cod, a.art_des, a.art_gru, a.art_alm, t.tpci FROM articles a LEFT JOIN tiva t ON t.g_cod = a.art_iva WHERE a.art_cod = ?', [$art]);
    if (!$a) return null;
    $c = $cli ? q1('SELECT cli_tar, cli_esp FROM clients WHERE cli_cod = ?', [$cli]) : null;
    $tars = array_values(array_filter([(int)($c['cli_esp'] ?? -1), (int)($c['cli_tar'] ?? 1), 1], fn($x) => $x > 0));
    $p = null; foreach ($tars as $tar) { $p = q1('SELECT pv1, dto1 FROM artpreu WHERE art_cod = ? AND art_tar = ?', [$art, $tar]); if ($p) break; }
    return ['cod' => (int)$a['art_cod'], 'des' => (string)$a['art_des'], 'iva' => (float)($a['tpci'] ?? 0), 'pre' => (float)($p['pv1'] ?? 0), 'dto' => (float)($p['dto1'] ?? 0),
            'gru' => $a['art_gru'], 'alm' => $a['art_alm']];
}
