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
    albpag_alta($any, $k);   // 1.42: cobrament d'albarà (si el client en té)
}

// ---- COBRAMENT D'ALBARÀ (1.42, com FACWIN: UCrear.CreaAlbC i AlbPag) — taula albpag, una fila per albarà ----
//   lin_tot = total de l'albarà · lin_can = el que se n'ha cobrat · lin_sal = saldo ACUMULAT del client (suma de totals − cobrats, fila a fila)
//   Si el client té «Cobrament albarà» (cli_albc), en desar cada albarà se'n crea (o actualitza el total de) la fila, amb cobrat 0.
/** Recalcula el saldo acumulat del client a l'exercici (com AlbPag.RecalSaldo): per data i ordre d'entrada. */
function albpag_saldo(int $any, int $cli): void {
    $s = 0.0;
    foreach (q('SELECT id, lin_tot, lin_can FROM albpag WHERE `any` = ? AND lin_cli = ? ORDER BY lin_fec, id', [$any, $cli]) as $r) {
        $s = round($s + (float)$r['lin_tot'] - (float)$r['lin_can'], 2);
        ex('UPDATE albpag SET lin_sal = ? WHERE id = ?', [$s, (int)$r['id']]);
    }
}
/** Després de desar un albarà: si el client cobra per albarà, la seva fila (nova amb cobrat 0, o el total al dia). Dins d'una transacció. */
function albpag_alta(int $any, string $k, bool $forca = false): void {   // $forca: «Afegir albarà» de la pantalla Cobrament albarà (encara que el client no en tingui)
    if ($forca) { albpag_alta_fer($any, $k, true); return; }
    try { albpag_alta_fer($any, $k, false); } catch (Throwable $e) { error_log('erpweb albpag_alta ' . $k . ': ' . $e->getMessage()); }   // mai fa fallar el desar de l'albarà
}
function albpag_alta_fer(int $any, string $k, bool $forca): void {
    $c = q1('SELECT a.alb_clave, a.alb_num, a.alb_serie, a.alb_cli, a.alb_fec, a.alb_pts, a.alb_rep, c.cli_albc FROM albcab a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE a.`any` = ? AND a.alb_clave = ?', [$any, $k]);
    if (!$c) return;
    $ja = q1('SELECT id, lin_cli FROM albpag WHERE `any` = ? AND lin_clave = ? ORDER BY id LIMIT 1', [$any, $k]);
    if (!$ja && empty($c['cli_albc']) && !$forca) return;                          // el client no cobra per albarà
    if ($ja) {
        ex('UPDATE albpag SET lin_tot = ?, lin_cli = ?, lin_serie = ?, lin_doc = ? WHERE id = ?', [round((float)$c['alb_pts'], 2), (int)$c['alb_cli'], $c['alb_serie'], (int)$c['alb_num'], (int)$ja['id']]);
        if ((int)$ja['lin_cli'] !== (int)$c['alb_cli']) albpag_saldo($any, (int)$ja['lin_cli']);   // ha canviat de client
    } else ex('INSERT INTO albpag (`any`, lin_fec, lin_cli, lin_serie, lin_clave, lin_doc, lin_num, lin_con, lin_can, lin_can1, lin_tot, lin_sal, lin_rep) VALUES (?,?,?,?,?,?,1,NULL,0,0,?,?,?)',
        [$any, $c['alb_fec'], (int)$c['alb_cli'], $c['alb_serie'], $k, (int)$c['alb_num'], round((float)$c['alb_pts'], 2), round((float)$c['alb_pts'], 2), $c['alb_rep'] !== null && $c['alb_rep'] !== '' ? (int)$c['alb_rep'] : null]);
    albpag_saldo($any, (int)$c['alb_cli']);
}
/** Columna lin_ac (1.42): número de l'entrega a compte en què s'ha convertit el cobrament en fer la factura. Fora de cap transacció (ALTER fa commit). */
function albpag_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'albpag' AND column_name = 'lin_ac'")) ex('ALTER TABLE albpag ADD COLUMN IF NOT EXISTS lin_ac INT NULL'); }
    catch (Throwable $e) { error_log('erpweb albpag lin_ac: ' . $e->getMessage()); }
}
/** En fer la factura (1.42, l'usuari: «quan féssim la factura aniria en un a compte per a comptabilitat»): el que s'ha cobrat dels seus
 *  albarans passa a ENTREGA A COMPTE del client (facrec 'ACOMPTE', data i subcompta del cobrament) i venc_crear la descompta d'aquesta factura.
 *  Cada cobrament només un cop (lin_ac). Si el cobrament no porta una subcompta vàlida, la primera de caixa (570...). Dins d'una transacció. */
function albpag_a_compte(int $any, string $facK): void {
    try {
        $rs = q("SELECT p.id, p.lin_cli, p.lin_can, p.lin_fec, p.lin_con FROM albpag p JOIN albcab a ON a.`any` = p.`any` AND a.alb_clave = p.lin_clave
                 WHERE a.`any` = ? AND a.alb_fact = ? AND COALESCE(p.lin_can, 0) > 0 AND p.lin_ac IS NULL FOR UPDATE", [$any, $facK]);
    } catch (Throwable $e) { error_log('erpweb albpag_a_compte: ' . $e->getMessage()); return; }
    if (!$rs) return;
    $caixa = null;
    foreach ($rs as $r) {
        $cta = trim((string)$r['lin_con']);
        if ($cta === '' || !q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $cta])) {
            $caixa ??= (string)(q1("SELECT g_cod FROM subcta WHERE `any` = ? AND g_cod LIKE '570%' ORDER BY g_cod LIMIT 1", [$any])['g_cod'] ?? '570000000');
            $cta = $caixa;
        }
        $n = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM facrec WHERE alb_clavef = 'ACOMPTE' AND alb_any = ? FOR UPDATE", [$any])['n'] ?? 1);
        $fec = $r['lin_fec'] ?: date('Y-m-d'); $imp = round((float)$r['lin_can'], 2);
        ex("INSERT INTO facrec (alb_clavef, alb_any, alb_num, alb_clave, alb_cli, alb_fec, alb_fecf, alb_pts, alb_fact, alb_serie, alb_rem, alb_ptsf, alb_cta, alb_ctab, alb_anyt)
            VALUES ('ACOMPTE',?,?,?,?,?,?,?,0,'',0,?,?,?,?)", [$any, $n, 'A/C ' . $n, (int)$r['lin_cli'], $fec, $fec, $imp, $imp, $cta, $cta, $any]);
        ex('UPDATE albpag SET lin_ac = ? WHERE id = ?', [$n, (int)$r['id']]);
    }
}
/** En esborrar un albarà: fora la seva fila de cobrament i el saldo del client al dia. */
function albpag_baixa(int $any, string $k): void {
    $r = q1('SELECT lin_cli FROM albpag WHERE `any` = ? AND lin_clave = ? LIMIT 1', [$any, $k]); if (!$r) return;
    ex('DELETE FROM albpag WHERE `any` = ? AND lin_clave = ?', [$any, $k]); albpag_saldo($any, (int)$r['lin_cli']);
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
