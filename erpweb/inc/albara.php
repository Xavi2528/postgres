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
 * 2.596: $com = true fa una PREVISIÓ (comcab + comlin, les mateixes columnes), sense cobrament d'albarà.
 */
function alb_crear(int $any, string $serie, int $cli, string $fec, ?string $via, array $ls, ?int $pago = null, float $dtoG = 0.0, bool $com = false): string {
    $tc = $com ? 'comcab' : 'albcab';
    $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM ' . $tc . ' WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1);
    $k = $serie . $num;
    ex("INSERT INTO $tc (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_via, alb_abo, alb_pago, alb_dto, alb_pts) VALUES (?,?,?,?,?,?, 'T', ?, ?, ?, ?, 0)",
       [$any, $k, $num, $serie, $cli, $fec, $via, $fec, $pago, $dtoG]);
    alb_desa_linies($any, $k, ['serie' => $serie, 'num' => $num, 'cli' => $cli, 'fec' => $fec, 'via' => $via, 'dto' => $dtoG], $ls, $com);
    return $k;
}

/** (Re)desa les línies d'un albarà i en recalcula els totals. $c: serie, num, cli, fec, via, dto. Dins d'una transacció. */
function alb_desa_linies(int $any, string $k, array $c, array $ls, bool $com = false): void {
    [$tc, $tl] = $com ? ['comcab', 'comlin'] : ['albcab', 'alblin'];
    [$serie, $num, $cli, $fec, $via, $dtoG] = [$c['serie'], $c['num'], $c['cli'], $c['fec'], $c['via'], (float)$c['dto']];
    ex('DELETE FROM ' . $tl . ' WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
    $linies = []; $n = 0;
    foreach ($ls as $l) {
        $dev = (float)($l['dev'] ?? 0); $imp = alb_import_linia((float)$l['can'], $dev, (float)$l['pre'], (float)$l['dto']);
        $linies[] = ['lin_iva' => (float)$l['iva'], 'lin_imp' => $imp];
        ex("INSERT INTO $tl (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_pre, lin_iva, lin_dto, lin_imp, lin_imp1, lin_fec, lin_cli, lin_gru1, lin_via, lin_abo, lin_artp, lin_alm, lin_cfab, lin_mod, lin_car, lin_env, lin_enc, lin_st, lin_uni, lin_en1, lin_lot)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'N','N', ?, 1, ?, ?, ?)",
           [$any, $k, ++$n, $serie, $num, $l['art'] ?: null, mb_substr((string)$l['des'], 0, 35), (float)$l['can'], (float)$l['can'], $dev, (float)$l['pre'], (float)$l['iva'], (float)$l['dto'], $imp, $imp,
            $fec, $cli, $l['gru'] ?? null, $via, $fec, ($l['artp'] ?? null) ?: ($l['art'] ?: null), ($l['alm'] ?? null) ?: 1, ($l['cfab'] ?? null) ?: null, ($l['mod'] ?? null) ?: 1,
            ($l['enc'] ?? '') === 'S' ? 'S' : 'N',
            (float)($l['uni'] ?? 0) ?: null, (float)($l['en1'] ?? 0) ?: null, mb_substr(trim((string)($l['lot'] ?? '')), 0, 25) ?: null]);   // 2.523: Caixa, Env. i Lot (es perdien en passar la comanda a albarà)
          // lin_enc 'S' = línia d'encàrrec (com FACWIN; ve del Display Encàrrecs > PREPARAT)
    }
    $t = alb_totals($linies, 'T', $dtoG);
    $set = []; $vals = []; foreach ($t as $c => $v) { $set[] = "`$c` = ?"; $vals[] = $v; }
    ex('UPDATE ' . $tc . ' SET ' . implode(', ', $set) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vals, [$any, $k]));
    if (!$com) albpag_alta($any, $k);   // 1.42: cobrament d'albarà (si el client en té)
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
/** 2.829 (19/12/2026): la botiga ha REBUT aquest albarà (Caixa 5.77, Funcions › Magatzem › Entrar albarans, tpvweb/inc/entrar_alb.php)? La fila d'alb_rebut amb 'difs' (línies on ha arribat una altra quantitat), o null. */
function alb_rebut(int $any, string $k): ?array {
    if (!q1("SELECT 1 x FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'alb_rebut_lin'")) return null;   // encara no se n'ha rebut mai cap
    $r = q1('SELECT * FROM alb_rebut WHERE `any` = ? AND alb_clave = ?', [$any, $k]); if (!$r) return null;
    $r['difs'] = q('SELECT art, des, can, reb FROM alb_rebut_lin WHERE `any` = ? AND alb_clave = ? AND can <> reb ORDER BY num', [$any, $k]); return $r;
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
/** Columna lin_ac (1.42) i taula albcob (1.60). Fora de cap transacció (ALTER / CREATE fan commit). */
function albpag_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'albpag' AND column_name = 'lin_ac'")) ex('ALTER TABLE albpag ADD COLUMN IF NOT EXISTS lin_ac INT NULL'); }
    catch (Throwable $e) { error_log('erpweb albpag lin_ac: ' . $e->getMessage()); }
    try { q1('SELECT 1 x FROM albcob LIMIT 1'); }
    catch (Throwable $e) {
        try { ex(ALBCOB_CREAR); ex(ALBCOB_OMPLIR); } catch (Throwable $e2) { error_log('erpweb albcob: ' . $e2->getMessage()); }
    }
    // 1.72: tiqcob = tiquets fiats (t44cre) cobrats a l'Oficina, un cobrament per fila amb la data i la subcompta (per a l'assentament)
    try { q1('SELECT 1 x FROM tiqcob LIMIT 1'); }
    catch (Throwable $e) {
        try { ex("CREATE TABLE IF NOT EXISTS tiqcob (id INT NOT NULL AUTO_INCREMENT, tienda SMALLINT NOT NULL, g_numz DOUBLE NULL, g_doc INT NULL, g_any VARCHAR(4) NULL,
            g_cli INT NULL, cob_fec DATE NOT NULL, cob_imp DECIMAL(15,2) NOT NULL, cob_cta VARCHAR(30) NULL, creat DATETIME NULL, PRIMARY KEY (id), KEY tiq (tienda, g_numz, g_doc))
            ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"); } catch (Throwable $e2) { error_log('erpweb tiqcob: ' . $e2->getMessage()); }
    }
}
// ---- 1.60 (l'usuari: «una fila por cobro», «esta pantalla es igual que el cobros i pagos de facturas») ----
// albcob: UN COBRAMENT PER FILA (dia, import, subcompta, d'on ve), com els venciments liquidats de les factures. albpag continua sent
// una fila per albarà (lin_can = suma dels cobraments; lin_fec / lin_con = dia i subcompta de l'últim) per al saldo, la botiga i FACWIN.
// En fer la factura, CADA cobrament passa a una entrega a compte amb el seu dia i la seva subcompta (abans, tot junt a la de l'últim).
// La mateixa taula la crea també tpvweb (inc/albara_tpv.php, albt_cob_taula): si es canvia, canviar-la als dos llocs.
const ALBCOB_CREAR = "CREATE TABLE albcob (
    id INT NOT NULL AUTO_INCREMENT, `any` SMALLINT NOT NULL, lin_clave VARCHAR(12) NOT NULL,
    cob_fec DATE NOT NULL, cob_imp DECIMAL(15,2) NOT NULL, cob_cta VARCHAR(30) NULL,
    cob_ori CHAR(1) NOT NULL DEFAULT 'O', cob_tie INT NULL, cob_ac INT NULL, creat DATETIME NULL,
    PRIMARY KEY (id), KEY clau (`any`, lin_clave)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";   // cob_ori: O Oficina · T botiga · M d'abans (albpag)
// Els cobraments que ja hi havia (un per albarà, amb el dia i la subcompta de l'últim): un cada un, amb la seva entrega a compte si ja en tenia
const ALBCOB_OMPLIR = "INSERT INTO albcob (`any`, lin_clave, cob_fec, cob_imp, cob_cta, cob_ori, cob_ac, creat)
    SELECT `any`, lin_clave, COALESCE(lin_fec, CURDATE()), ROUND(lin_can, 2), NULLIF(TRIM(lin_con), ''), 'M', lin_ac, NOW()
    FROM albpag WHERE COALESCE(lin_can, 0) > 0 AND lin_clave IS NOT NULL";
/** Un cobrament nou de l'albarà (fila d'albpag $p ja bloquejada amb FOR UPDATE): fila a albcob i albpag al dia. Dins d'una transacció. */
function albcob_nou(array $p, string $fec, float $imp, string $cta, string $ori = 'O'): void {
    $imp = round($imp, 2); $cta = mb_substr(trim($cta), 0, 30); $nou = round((float)$p['lin_can'] + $imp, 2);
    ex('INSERT INTO albcob (`any`, lin_clave, cob_fec, cob_imp, cob_cta, cob_ori, creat) VALUES (?,?,?,?,?,?,NOW())', [(int)$p['any'], (string)$p['lin_clave'], $fec, $imp, $cta !== '' ? $cta : null, $ori]);
    ex('UPDATE albpag SET lin_can = ?, lin_can1 = ?, lin_fec = ?, lin_con = ? WHERE id = ?', [$nou, $nou, $fec, $cta !== '' ? $cta : null, (int)$p['id']]);
}
/** Desfà un cobrament (Tornar a previsió): fora de albcob, i albpag amb el que queda (dia i subcompta de l'anterior). Dins d'una transacció. */
function albcob_desfer(int $id): void {
    $c = q1('SELECT b.*, a.alb_fec, a.alb_fact, a.alb_serie, a.alb_num FROM albcob b LEFT JOIN albcab a ON a.`any` = b.`any` AND a.alb_clave = b.lin_clave WHERE b.id = ? FOR UPDATE', [$id]); if (!$c) return;
    if (trim((string)$c['alb_fact']) !== '') throw new RuntimeException("L'albarà " . $c['alb_serie'] . '-' . $c['alb_num'] . ' ja està facturat (factura ' . trim((string)$c['alb_fact']) . '): el cobrament ja és una entrega a compte.');
    if ($c['cob_ac'] !== null) throw new RuntimeException("El cobrament de l'albarà " . $c['alb_serie'] . '-' . $c['alb_num'] . " ja és l'entrega a compte A/C " . $c['cob_ac'] . ': es treu des de «A Compte».');
    ex('DELETE FROM albcob WHERE id = ?', [$id]);
    $p = q1('SELECT id, lin_can FROM albpag WHERE `any` = ? AND lin_clave = ? ORDER BY id LIMIT 1 FOR UPDATE', [(int)$c['any'], (string)$c['lin_clave']]); if (!$p) return;
    $u = q1('SELECT cob_fec, cob_cta FROM albcob WHERE `any` = ? AND lin_clave = ? ORDER BY cob_fec DESC, id DESC LIMIT 1', [(int)$c['any'], (string)$c['lin_clave']]);
    $nou = max(0, round((float)$p['lin_can'] - (float)$c['cob_imp'], 2));
    ex('UPDATE albpag SET lin_can = ?, lin_can1 = ?, lin_fec = ?, lin_con = ? WHERE id = ?', [$nou, $nou, $u['cob_fec'] ?? $c['alb_fec'] ?? $c['cob_fec'], $u['cob_cta'] ?? null, (int)$p['id']]);
}
/** En fer la factura (1.42, l'usuari: «quan féssim la factura aniria en un a compte per a comptabilitat»): el que s'ha cobrat dels seus
 *  albarans passa a ENTREGA A COMPTE del client (facrec 'ACOMPTE') i venc_crear la descompta d'aquesta factura.
 *  1.60: una entrega a compte per COBRAMENT (albcob), amb el seu dia i la seva subcompta. Cada cobrament només un cop (cob_ac; albpag.lin_ac
 *  queda com a marca). Si el cobrament no porta una subcompta vàlida, la primera de caixa (570...). Dins d'una transacció. */
function albpag_a_compte(int $any, string $facK): void {
    $cobs = []; $vells = [];
    try {
        $cobs = q("SELECT b.id, b.cob_imp imp, b.cob_fec fec, b.cob_cta cta, a.alb_cli cli, b.lin_clave FROM albcob b JOIN albcab a ON a.`any` = b.`any` AND a.alb_clave = b.lin_clave
                   WHERE a.`any` = ? AND a.alb_fact = ? AND b.cob_imp > 0 AND b.cob_ac IS NULL ORDER BY b.cob_fec, b.id FOR UPDATE", [$any, $facK]);
    } catch (Throwable $e) { error_log('erpweb albpag_a_compte albcob: ' . $e->getMessage()); }
    try {   // el cobrat d'albpag que no és a albcob (si la taula albcob no es va poder omplir): com abans, tot junt amb el dia i la subcompta de l'últim
        $vells = q("SELECT p.id, p.lin_cli cli, p.lin_fec fec, p.lin_con cta, p.lin_clave, ROUND(p.lin_can - COALESCE((SELECT SUM(x.cob_imp) FROM albcob x WHERE x.`any` = p.`any` AND x.lin_clave = p.lin_clave), 0), 2) imp
                    FROM albpag p JOIN albcab a ON a.`any` = p.`any` AND a.alb_clave = p.lin_clave WHERE a.`any` = ? AND a.alb_fact = ? AND COALESCE(p.lin_can, 0) > 0 AND p.lin_ac IS NULL FOR UPDATE", [$any, $facK]);
    } catch (Throwable $e) {
        error_log('erpweb albpag_a_compte: ' . $e->getMessage());
        try { $vells = q("SELECT p.id, p.lin_cli cli, p.lin_fec fec, p.lin_con cta, p.lin_clave, p.lin_can imp FROM albpag p JOIN albcab a ON a.`any` = p.`any` AND a.alb_clave = p.lin_clave
                          WHERE a.`any` = ? AND a.alb_fact = ? AND COALESCE(p.lin_can, 0) > 0 AND p.lin_ac IS NULL FOR UPDATE", [$any, $facK]); } catch (Throwable $e2) { return; }
    }
    $caixa = null; $ultim = [];   // lin_clave => número de la darrera entrega a compte (per marcar albpag.lin_ac)
    $fer = function (array $r) use ($any, &$caixa): int {
        $cta = trim((string)$r['cta']);
        if ($cta === '' || !q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $cta])) {
            $caixa ??= (string)(q1("SELECT g_cod FROM subcta WHERE `any` = ? AND g_cod LIKE '570%' ORDER BY g_cod LIMIT 1", [$any])['g_cod'] ?? '570000000');
            $cta = $caixa;
        }
        $n = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM facrec WHERE alb_clavef = 'ACOMPTE' AND alb_any = ? FOR UPDATE", [$any])['n'] ?? 1);
        $fec = $r['fec'] ?: date('Y-m-d'); $imp = round((float)$r['imp'], 2);
        ex("INSERT INTO facrec (alb_clavef, alb_any, alb_num, alb_clave, alb_cli, alb_fec, alb_fecf, alb_pts, alb_fact, alb_serie, alb_rem, alb_ptsf, alb_cta, alb_ctab, alb_anyt)
            VALUES ('ACOMPTE',?,?,?,?,?,?,?,0,'',0,?,?,?,?)", [$any, $n, 'A/C ' . $n, (int)$r['cli'], $fec, $fec, $imp, $imp, $cta, $cta, $any]);
        return $n;
    };
    foreach ($cobs as $r) { $n = $fer($r); ex('UPDATE albcob SET cob_ac = ? WHERE id = ?', [$n, (int)$r['id']]); $ultim[(string)$r['lin_clave']] = $n; }
    foreach ($vells as $r) {
        if ((float)$r['imp'] > 0.004) $ultim[(string)$r['lin_clave']] = $fer($r);
        if (isset($ultim[(string)$r['lin_clave']])) ex('UPDATE albpag SET lin_ac = ? WHERE id = ?', [$ultim[(string)$r['lin_clave']], (int)$r['id']]);
    }
}
/** 2.523: en esborrar una comanda o un albarà fet des de la Previsió, la previsió torna a quedar lliure (es pot canviar i tornar a passar).
 *  prvcab.com_key = «comanda A-12» / «albarà A-12» (o en castellà), com ho escriu previsio.php. */
function prv_alliberar(int $any, bool $com, string $serie, int $num): void {
    $noms = array_values(array_unique($com ? ['comanda', 'pedido', t('comanda')] : ['albarà', 'albarán', t('albarà')]));
    try { ex('UPDATE prvcab SET com_key = NULL WHERE YEAR(data) = ? AND com_key IN (' . implode(',', array_fill(0, count($noms), '?')) . ')', array_merge([$any], array_map(fn($n) => $n . ' ' . $serie . '-' . $num, $noms))); }
    catch (Throwable $e) { error_log('erpweb prv_alliberar: ' . $e->getMessage()); }   // sense taula de previsions: res a fer
}
/** En esborrar un albarà: fora la seva fila de cobrament (i els seus cobraments) i el saldo del client al dia. */
function albpag_baixa(int $any, string $k): void {
    $r = q1('SELECT lin_cli FROM albpag WHERE `any` = ? AND lin_clave = ? LIMIT 1', [$any, $k]); if (!$r) return;
    ex('DELETE FROM albpag WHERE `any` = ? AND lin_clave = ?', [$any, $k]); albpag_saldo($any, (int)$r['lin_cli']);
    try { ex('DELETE FROM albcob WHERE `any` = ? AND lin_clave = ? AND cob_ac IS NULL', [$any, $k]); } catch (Throwable $e) { error_log('erpweb albcob baixa: ' . $e->getMessage()); }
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
