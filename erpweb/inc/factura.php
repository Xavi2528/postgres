<?php
// Factures de venda (com FACWIN): la factura (faccabc) agrupa albarans; cada albarà porta alb_fact = clau de la factura
// (sèrie + número). Les línies de la factura són les dels seus albarans sumades per article i preu (més les de faclin, si n'hi ha).
declare(strict_types=1);
require_once __DIR__ . '/albara.php';
require_once __DIR__ . '/venciments.php';
require_once __DIR__ . '/vf_docs.php';   // 2.546: VeriFactu (apagat)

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
/** Columna lin_dalb de FACLIN (21/11/2026): 1 = línia que ve dels albarans (la factura la refà), 0 = feta a mà.
 *  Buida = d'abans (FACWIN): ve dels albarans si la factura en té. */
function fac_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'faclin' AND column_name = 'lin_dalb'")) ex('ALTER TABLE faclin ADD COLUMN IF NOT EXISTS lin_dalb TINYINT(1) NULL'); }
    catch (Throwable $e) { error_log('erpweb faclin lin_dalb: ' . $e->getMessage()); }
}
function fac_te_albarans(int $any, string $k): bool { return (bool)q1('SELECT 1 x FROM albcab WHERE `any` = ? AND alb_fact = ? LIMIT 1', [$any, $k]); }
/** La línia de FACLIN ve dels albarans? */
function fac_es_dalb(array $l, bool $teAlb): bool { $d = $l['lin_dalb'] ?? null; return ($d === null || $d === '') ? $teAlb : (int)$d === 1; }
/** Torna a fer les línies de la factura que vénen dels seus albarans (en generar-la, o després de modificar un albarà des de la
 *  factura); les fetes a mà es queden, al final. Dins d'una transacció. Després cal fac_recalcular(). */
function fac_refer_albarans(int $any, string $k): void {
    fac_no_registrada($any, $k);
    fac_taula();
    $cab = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]); if (!$cab) return;
    $teAlb = fac_te_albarans($any, $k);
    $ma = array_values(array_filter(q('SELECT * FROM faclin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $k]), fn($l) => !fac_es_dalb($l, $teAlb)));
    ex('DELETE FROM faclin WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
    $n = 0;
    foreach (fac_linies_albarans($any, $k) as $l)   // com FACWIN (FactAlb.pas «Pasa lineas al faclin»)
        ex('INSERT INTO faclin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_uni, lin_en1, lin_can, lin_can1, lin_dev, lin_dev1, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm, lin_lot, lin_dalb)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)',
           [$any, $k, ++$n, $cab['alb_serie'], $cab['alb_num'], $l['lin_art'], $l['lin_des'], (float)$l['lin_uni'] ?: null, $l['lin_en1'], $l['lin_can'], $l['lin_can'], $l['lin_dev'], $l['lin_dev'], $l['lin_pre'], $l['lin_iva'], $l['lin_dto'],
            round((float)$l['lin_imp'], 2), $cab['alb_fec'], $cab['alb_cli'], $l['lin_gru1'], $l['lin_alm'] ?: 1, $l['lin_lot']]);
    foreach ($ma as $l) {   // les fetes a mà, darrere
        unset($l['id']); $l['lin_num'] = ++$n; $l['lin_dalb'] = 0;
        ex('INSERT INTO faclin (`' . implode('`,`', array_keys($l)) . '`) VALUES (' . implode(',', array_fill(0, count($l), '?')) . ')', array_values($l));
    }
}
/** Per què NO es pot esborrar des de la factura el seu apunt de comptabilitat (null = sí que es pot). 21/11/2026. */
function fac_apunt_bloqueig(int $any, string $k, string $apunt): ?string {
    $altres = q1("SELECT lin_tras FROM diario WHERE `any` = ? AND lin_clave = ? AND COALESCE(lin_tras, '') <> '' AND NOT (lin_tras = ? OR lin_tras LIKE ?) LIMIT 1", [$any, $apunt, '3/' . $k, '3/' . $k . '-%']);
    if ($altres) return "L'apunt " . $apunt . ' també porta altres documents (' . $altres['lin_tras'] . '): s\'ha d\'esborrar des de Comptabilitat > Apunts.';
    $pagat = q1("SELECT 1 x FROM facrec WHERE alb_clavef = ? AND alb_any = ? AND ((TRIM(COALESCE(alb_cta, '')) <> '' AND COALESCE(alb_est, '') <> 'A') OR COALESCE(alb_rem, 0) <> 0) LIMIT 1", [$k, $any]);
    if ($pagat) return 'Aquesta factura ja té venciments cobrats o remesats: no es pot esborrar l\'apunt. Primer torna els cobraments a previsió.';
    $cobr = q1("SELECT lin_cta FROM diario WHERE `any` = ? AND lin_clave = ? AND lin_cta LIKE '57%' LIMIT 1", [$any, $apunt]);
    if ($cobr) return "L'apunt " . $apunt . ' porta també el cobrament (compte ' . $cobr['lin_cta'] . '): no es pot esborrar des d\'aquí.';
    return null;
}
/** 2.546 VeriFactu (apagat): la factura ja registrada no es canvia ni s'esborra mai; es corregeix amb una rectificativa. */
function fac_registrada(int $any, string $k): bool { return VF_DISPONIBLE && vf_registrat(db(), '', vf_origen_fac($any, $k)); }
function fac_no_registrada(int $any, string $k): void { if (fac_registrada($any, $k)) throw new RuntimeException('Aquesta factura ja està registrada a VeriFactu: no es pot canviar ni esborrar. S\'ha de corregir amb una rectificativa.'); }
/** Les dades de VeriFactu de l'Oficina, o null si està apagat. FORA de la transacció. */
function fac_vf(): ?array {
    if (!VF_DISPONIBLE) return null;
    $x = vf_ences(db(), '', empresa_actual(), 'OFI', trim(explode('·', ERP_VERSION)[0])); if ($x) fac_rect_taula();
    return $x;
}
/** Registra la factura acabada de fer (l'usuari: «al guardarla»). Dins la transacció que la desa, al final de tot. */
function fac_vf_registra(?array $vf, int $any, string $k): void {
    if (!$vf) return;
    $cab = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
    if (!$cab) throw new RuntimeException('Aquesta factura no existeix.');
    $r = fac_rect($any, $k);
    if (!$r && strtoupper((string)$cab['alb_serie']) === FAC_SERIE_RECT) throw new RuntimeException('La sèrie R és només per a les factures rectificatives: es fan des de la factura que s\'ha de corregir.');
    vf_registra_factura(db(), $vf, $any, $cab, q1('SELECT * FROM clients WHERE cli_cod = ?', [(int)$cab['alb_cli']]) ?? [], null, $r ? ['tipus' => $r['tipus'], 'num' => $r['o_num'], 'data' => substr((string)$r['o_fec'], 0, 10), 'motiu' => $r['motiu']] : null);
}

// ---------- RECTIFICATIVES (2.547, 07/12/2026, l'usuari: «Sí, sigue»). 2.564 (l'usuari: «Sí, hazlo»): també amb VeriFactu apagat ----------
// Es fan des de la factura que s'ha de corregir, per diferències: surten totes les seves línies en negatiu i s'hi deixa només el que es corregeix.
// Van a la sèrie R (han d'anar en una sèrie pròpia). La factura corregida no es toca. Taula fac_rect: quina factura corregeix cada rectificativa.
// Un cop desada no es canvia: s'esborra i es torna a fer. I la factura corregida no es pot canviar ni esborrar mentre tingui una rectificativa.
const FAC_SERIE_RECT = 'R';
/** Per què es rectifica: text, tipus de VeriFactu i codi de motiu de Facturae (EFAC_MOTIUS). */
const FAC_RECT_CAUSES = ['D' => ['Devolució de gènere', 'R1', '16'], 'C' => ['Descompte', 'R1', '83'], 'P' => ['Error de preu o de quantitat', 'R1', '10'], 'E' => ['Altres errors (client equivocat, factura repetida...)', 'R4', '16']];
/** FORA de cap transacció. */
function fac_rect_taula(): void {
    ex('CREATE TABLE IF NOT EXISTS fac_rect (`any` SMALLINT NOT NULL, clave VARCHAR(12) NOT NULL, o_any SMALLINT NOT NULL, o_clave VARCHAR(12) NOT NULL, o_num VARCHAR(60) NOT NULL, o_fec DATE NOT NULL,
        causa CHAR(1) NOT NULL, tipus CHAR(2) NOT NULL, motiu VARCHAR(200) NOT NULL, PRIMARY KEY (`any`, clave))');
}
function fac_rect_q(string $sql, array $p): array {
    try { return q($sql, $p); } catch (PDOException $e) { if ((int)($e->errorInfo[1] ?? 0) === 1146) return []; throw $e; }
}
/** Si és una rectificativa, quina factura corregeix; si no, null. */
function fac_rect(int $any, string $k): ?array { return fac_rect_q('SELECT * FROM fac_rect WHERE `any` = ? AND clave = ?', [$any, $k])[0] ?? null; }
/** Les rectificatives d'una factura. */
function fac_rects_de(int $any, string $k): array {
    return fac_rect_q('SELECT r.`any` a, r.clave k, c.alb_serie, c.alb_num, c.alb_fec, c.alb_pts FROM fac_rect r JOIN faccabc c ON c.`any` = r.`any` AND c.alb_clave = r.clave WHERE r.o_any = ? AND r.o_clave = ? ORDER BY c.alb_fec, c.alb_num', [$any, $k]);
}
/** 2.564: per què no es pot canviar una factura que és una rectificativa o que en té alguna (null = es pot). */
function fac_rect_motiu(int $any, string $k): ?string {
    if (fac_rect($any, $k)) return 'Una rectificativa desada no es canvia: esborra-la i torna-la a fer.';
    return fac_rects_de($any, $k) ? 'Aquesta factura té una rectificativa: no es pot canviar ni esborrar.' : null;
}
/** La factura que es vol corregir («2026.A5»). Dins la transacció, amb $bloq, la deixa bloquejada fins al final. */
function fac_rect_origen(string $clau, bool $bloq = false): array {
    if (!preg_match('/^(\d{4})\.([A-Za-z0-9]{1,12})$/', $clau, $m)) throw new RuntimeException('Aquesta factura no existeix.');
    $o = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?' . ($bloq ? ' FOR UPDATE' : ''), [(int)$m[1], $m[2]]);
    if (!$o) throw new RuntimeException('Aquesta factura no existeix.');
    if (fac_rect((int)$m[1], $m[2])) throw new RuntimeException('Aquesta ja és una rectificativa. Fes-ne una altra des de la factura original.');
    if (strtoupper(trim((string)$o['alb_serie'])) === SERIE_PRIVADA) throw new RuntimeException('Les factures d\'aquesta sèrie no es poden rectificar.');
    if ((float)$o['alb_pts'] <= 0) throw new RuntimeException('Aquesta factura no té un import positiu: no es pot rectificar des d\'aquí.');
    for ($j = 1; $j <= 3; $j++) if ((float)($o["alb_req$j"] ?? 0) != 0) throw new RuntimeException('Aquesta factura porta recàrrec d\'equivalència: encara no es pot rectificar des d\'aquí.');
    return $o;
}
/** Les línies de la factura original en negatiu. */
function fac_rect_linies(array $o): array {
    return array_map(fn($l) => ['lin_art' => $l['lin_art'], 'lin_des' => $l['lin_des'], 'lin_can' => -round((float)$l['lin_can'] - (float)($l['lin_dev'] ?? 0), 3), 'lin_dev' => 0, 'lin_pre' => round((float)$l['lin_pre'], 4),
        'lin_dto' => round((float)$l['lin_dto'], 2), 'lin_iva' => (float)$l['lin_iva'], 'lin_imp' => -round((float)$l['lin_imp'], 2)], fac_linies((int)$o['any'], (string)$o['alb_clave']));
}
/** Les línies que s'han desat són TOTES les de l'original? (llavors els totals han de ser els mateixos, sense cap cèntim de diferència) */
function fac_rect_sencera(array $o, array $ls, float $dto): bool {
    if (abs($dto - (float)$o['alb_dto']) > 0.004) return false;
    $sig = function (array $x): string { return implode('|', [(int)$x[0], number_format($x[1], 3, '.', ''), number_format($x[2], 4, '.', ''), number_format($x[3], 2, '.', ''), number_format($x[4], 2, '.', '')]); };
    $a = array_map(fn($l) => $sig([$l['lin_art'], (float)$l['lin_can'], (float)$l['lin_pre'], (float)$l['lin_dto'], (float)$l['lin_iva']]), fac_rect_linies($o));
    $b = array_map(fn($l) => $sig([$l['art'], (float)$l['can'] - (float)$l['dev'], (float)$l['pre'], (float)$l['dto'], (float)$l['iva']]), $ls);
    sort($a); sort($b); return $a === $b;
}
/** Apunta què corregeix la rectificativa $k acabada de desar i comprova que no es torni més del que val la factura. Dins la transacció, abans de registrar-la. */
function fac_rect_desa(int $any, string $k, array $o, string $causa, string $motiu, array $ls, float $dto): void {
    if (!isset(FAC_RECT_CAUSES[$causa])) throw new RuntimeException('Tria per què es rectifica la factura.');
    $motiu = mb_substr(trim($motiu), 0, 200); if ($motiu === '') throw new RuntimeException('Escriu el motiu de la rectificació.');
    $oa = (int)$o['any']; $ok = (string)$o['alb_clave'];
    ex('INSERT INTO fac_rect (`any`, clave, o_any, o_clave, o_num, o_fec, causa, tipus, motiu) VALUES (?,?,?,?,?,?,?,?,?)', [$any, $k, $oa, $ok, trim((string)$o['alb_serie']) . '-' . (int)$o['alb_num'], substr((string)$o['alb_fec'], 0, 10), $causa, FAC_RECT_CAUSES[$causa][1], $motiu]);
    if (fac_rect_sencera($o, $ls, $dto)) {
        $set = []; $v = []; foreach (['alb_pts', 'alb_des'] as $c) { $set[] = "`$c` = ?"; $v[] = -round((float)$o[$c], 2); }
        for ($j = 1; $j <= 3; $j++) { foreach (['bru', 'bim', 'iva'] as $c) { $set[] = "`alb_$c$j` = ?"; $v[] = -round((float)($o["alb_$c$j"] ?? 0), 2); } $set[] = "`alb_tiva$j` = ?"; $v[] = (float)($o["alb_tiva$j"] ?? 0); }
        ex('UPDATE faccabc SET ' . implode(', ', $set) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($v, [$any, $k]));
        venc_crear($any, q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]), false); fac_comptabilitzar($any, $k);
    }
    $s = array_sum(array_map(fn($r) => (float)$r['alb_pts'], fac_rects_de($oa, $ok)));
    if ((float)$o['alb_pts'] + $s < -0.01) throw new RuntimeException('Es rectifica més del que val la factura (' . number_format((float)$o['alb_pts'], 2, ',', '.') . ' €, comptant les rectificatives que ja té).');
}
/** 2.661 (11/12/2026, l'usuari: «la sacas 1, la firmas i la subes 2, la envías por email 3, queda bloqueada 4»): enviaments de la factura
 *  signada per correu (efactura.php). Una factura enviada ja no es pot modificar ni esborrar: es corregeix amb una rectificativa. */
function fac_env_taula(): void {
    static $fet = false; if ($fet) return;
    ex('CREATE TABLE IF NOT EXISTS fac_env (id INT NOT NULL AUTO_INCREMENT, `any` INT NOT NULL, alb_clave VARCHAR(20) NOT NULL, data DATETIME NOT NULL,
        email VARCHAR(200) NOT NULL, usuari VARCHAR(60) NULL, PRIMARY KEY (id), KEY k_fac_env (`any`, alb_clave)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $fet = true;
}
/** L'últim enviament per correu de la factura signada (['data', 'email']) o null si no s'ha enviat mai. */
function fac_enviada(int $any, string $k): ?array {
    try { fac_env_taula(); return q1('SELECT data, email FROM fac_env WHERE `any` = ? AND alb_clave = ? ORDER BY data DESC, id DESC LIMIT 1', [$any, $k]); }
    catch (Throwable $e) { error_log('erpweb fac_env: ' . $e->getMessage()); return null; }
}
/** La factura està passada a comptabilitat? (no es pot tocar) */
function fac_comptabilitzada(array $cab): bool { return strtoupper((string)($cab['alb_cont'] ?? '')) === 'S'; }
/** 2.88: la factura no es pot tocar? Comptabilitzada per FACWIN (alb_cont 'S'), o amb apunts fets a mà / de FACWIN.
 *  L'assentament AUTOMÀTIC (alb_cont 'A', lin_tras exacte '3/clau') no la bloqueja: es refà en desar-la. */
function fac_bloquejada(int $any, string $k, ?array $cab = null): bool {
    if (fac_registrada($any, $k)) return true;
    $cab = $cab ?? q1('SELECT alb_cont FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]) ?? [];
    $c = strtoupper((string)($cab['alb_cont'] ?? ''));
    if ($c === 'S') return true;
    if ($c === 'A') return (bool)q1('SELECT 1 x FROM diario WHERE `any` = ? AND lin_tras LIKE ? LIMIT 1', [$any, '3/' . $k . '-%']);
    return (bool)q1('SELECT 1 x FROM diario WHERE `any` = ? AND (lin_tras = ? OR lin_tras LIKE ?) LIMIT 1', [$any, '3/' . $k, '3/' . $k . '-%']);
}

/**
 * Crea una factura amb uns albarans pendents (del mateix client). Suma els totals per tipus d'IVA dels albarans, posa el
 * període a la referència i marca els albarans amb la factura. S'ha de cridar dins d'una transacció. Torna la clau.
 */
function fac_crear(int $any, string $serie, int $cli, string $fec, array $albs, ?int $pago, ?float $dto): string {
    // 24/11/2026 (l'usuari): les BOTIGUES PRÒPIES no es facturen (es controlen pels tiquets); només els clients sense botiga
    if (q1('SELECT 1 x FROM t49ten WHERE em_cli = ? AND em_cli > 0 LIMIT 1', [$cli])) throw new RuntimeException(t('Aquest client és el d\'una botiga pròpia: els seus albarans no es facturen.'));
    $num =(int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM faccabc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1);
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
    fac_refer_albarans($any, $k);   // com FACWIN: les línies dels albarans es copien a la factura, sumades per article i preu
    if (function_exists('albpag_a_compte')) albpag_a_compte($any, $k);           // 1.42: el que ja s'ha cobrat dels albarans → entrega a compte
    venc_crear($any, $c, false);                                                 // venciments (Gestió Cobrament) i entregues a compte
    fac_comptabilitzar($any, $k);                                                // 2.88: assentament automàtic
    return $k;
}
/**
 * Recalcula els totals d'una factura: els dels seus albarans (per tipus d'IVA, com fac_crear) més les línies fetes a mà
 * (faclin, amb el dte general de la factura). Refà els venciments si no n'hi ha cap de cobrat. Dins d'una transacció.
 */
function fac_recalcular(int $any, string $k): void {
    fac_no_registrada($any, $k);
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
    fac_comptabilitzar($any, $k);
}
/** 2.88 (l'usuari): la factura de venda es comptabilitza sola cada cop que es desa o es recalcula. Si no es pot, l'avís queda a cont_avis()
 *  i la factura es desa igualment (mai fa fallar el desat). */
function fac_comptabilitzar(int $any, string $k): void {
    require_once __DIR__ . '/comptabilitat.php';
    try { cont_avis(cont_factura_emesa($any, $k)); }
    catch (Throwable $e) { error_log('erpweb factura comptabilitat: ' . $e->getMessage()); cont_avis(t('No s\'ha pogut fer l\'assentament de la factura.')); }
}
/** Desa les línies fetes a mà d'una factura (faclin, lin_dalb = 0). Les que vénen dels albarans no es toquen (es canvien a
 *  l'albarà, entrant-hi des de la factura). $ls: art, des, uni, en1, can, dev, pre, iva, dto. Dins d'una transacció. */
function fac_desa_linies(int $any, array $cab, array $ls): void {
    fac_no_registrada($any, (string)$cab['alb_clave']);
    fac_taula();
    $k = (string)$cab['alb_clave']; $teAlb = fac_te_albarans($any, $k);
    // factura d'abans de la web, amb albarans però sense les seves línies a FACLIN: primer s'hi posen
    if ($teAlb && !q1('SELECT 1 x FROM faclin WHERE `any` = ? AND lin_clave = ? AND (lin_dalb = 1 OR lin_dalb IS NULL) LIMIT 1', [$any, $k])) fac_refer_albarans($any, $k);
    ex('DELETE FROM faclin WHERE `any` = ? AND lin_clave = ? AND (lin_dalb = 0 OR (lin_dalb IS NULL AND ? = 0))', [$any, $k, $teAlb ? 1 : 0]);
    $n = (int)(q1('SELECT COALESCE(MAX(lin_num), 0) n FROM faclin WHERE `any` = ? AND lin_clave = ?', [$any, $k])['n'] ?? 0);
    foreach ($ls as $l) {
        $dev = (float)($l['dev'] ?? 0);
        $imp = alb_import_linia((float)$l['can'], $dev, (float)$l['pre'], (float)$l['dto']);
        ex('INSERT INTO faclin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_dev1, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm, lin_uni, lin_en1, lin_dalb)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0)', [$any, $k, ++$n, $cab['alb_serie'], $cab['alb_num'], $l['art'] ?: null, mb_substr((string)$l['des'], 0, 35), (float)$l['can'], (float)$l['can'], $dev, $dev, (float)$l['pre'],
            (float)$l['iva'], (float)$l['dto'], $imp, $cab['alb_fec'], $cab['alb_cli'], $l['gru'] ?? null, ($l['alm'] ?? null) ?: 1,
            (float)($l['uni'] ?? 0) ?: null, (float)($l['en1'] ?? 0) ?: null]);   // Caixa i Env. (com FACWIN)
    }
}
/** Esborra una factura no comptabilitzada: els seus albarans tornen a quedar pendents. */
function fac_esborrar(int $any, string $k): void {
    fac_no_registrada($any, $k);
    $cab = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ? FOR UPDATE', [$any, $k]);
    if (!$cab) throw new RuntimeException('Aquesta factura no existeix.');
    if (fac_comptabilitzada($cab)) throw new RuntimeException('Aquesta factura ja està comptabilitzada: no es pot esborrar.');
    if (fac_enviada($any, $k)) throw new RuntimeException('Aquesta factura ja s\'ha enviat signada al client: no es pot esborrar. Fes una rectificativa.');   // 2.661
    $esR = (bool)fac_rect($any, $k); if (!$esR && fac_rects_de($any, $k)) throw new RuntimeException('Aquesta factura té una rectificativa: no es pot canviar ni esborrar.');   // 2.564
    venc_esborrar($any, $k, false);
    require_once __DIR__ . '/comptabilitat.php'; cont_esborrar($any, '3/' . $k);   // 2.88: i el seu assentament automàtic
    ex('UPDATE albcab SET alb_fact = NULL WHERE `any` = ? AND alb_fact = ?', [$any, $k]);
    ex('DELETE FROM faclin WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
    ex('DELETE FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
    if ($esR) ex('DELETE FROM fac_rect WHERE `any` = ? AND clave = ?', [$any, $k]);   // el número pot tornar a sortir
}
