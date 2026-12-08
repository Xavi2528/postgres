<?php
// FABRICACIÓ AUTOMÀTICA des de la caixa (24/11/2026, l'usuari): amb CONTROL STOCK, si es ven un producte de FABRICACIÓ (té fórmula a l'Oficina)
// i no n'hi ha prou estoc, la caixa pregunta «Vols fabricar-lo automàticament?» — només SÍ o NO.
//   SÍ = una fabricació a l'Oficina, com erpweb/obfab.php: document F amb el producte (+) i el seu CONSUM (−) amb les matèries de la fórmula
//   (peces × pes art. fórmula × % de la línia / 100, com FACWIN), al magatzem de la botiga; ja surt ACABADA (Fabricació de l'Obrador la llista).
//   L'estoc del TPV de la botiga (t80alm) suma el producte (i resta les matèries que hi són). L'obrador = proveïdor amb «Obrador» i sèrie F,
//   el del magatzem de la botiga si n'hi ha; si no, el primer.
declare(strict_types=1);

/** Només a les botigues directes amb l'Oficina i amb Control stock. */
function fabauto_actiu(): bool {
    require_once __DIR__ . '/ajustes.php';
    return directa_oficina() && base_empresa() !== '' && !empty(ajustes()['stock']);
}
/** Articles de la botiga que es fabriquen (tenen fórmula i pes a la fitxa de l'Oficina): la caixa només pregunta per aquests. */
function fabauto_arts(): array {
    if (!fabauto_actiu()) return [];
    $B = base_empresa(); require_once __DIR__ . '/prep_fab.php';   // 4.35: els que es preparen a la botiga es fabriquen sols en cobrar, sense pregunta
    try { return array_values(array_diff(array_map(fn($r) => (int)$r['art_cod'], q("SELECT a.art_cod FROM `$B`.articles a JOIN t11art t ON t.art_cod = a.art_cod
                                                               WHERE TRIM(COALESCE(a.art_ctai, '')) <> '' AND COALESCE(a.art_pf, 0) > 0")), array_keys(prepfab_arts()))); }
    catch (Throwable $e) { error_log('tpvweb fabauto_arts: ' . $e->getMessage()); return []; }
}
/** Quant en falta per vendre $can (0 = n'hi ha prou). L'estoc el porta l'article d'Equiv. Stock, si en té. */
function fabauto_falta(int $art, float $can): float {
    if (!fabauto_actiu() || $can <= 0 || !in_array($art, fabauto_arts(), true)) return 0.0;
    try { magatzem_tablas(); [$cod] = art_equiv($art); $st = (float)(stock_de($cod) ?? 0); } catch (Throwable $e) { error_log('tpvweb fabauto_falta: ' . $e->getMessage()); return 0.0; }
    return max(0.0, round($can - max(0.0, $st), 3));   // $can = tot el que hi ha d'aquest article al tiquet (ho envia la caixa)
}
/** Fa la fabricació. Torna el missatge. Llança RuntimeException si no es pot. */
function fabauto_fer(int $art, float $can): string {
    if (!fabauto_actiu()) throw new RuntimeException('Aquesta botiga no controla l\'estoc amb l\'Oficina.');
    if ($can <= 0 || $can > 100000) throw new RuntimeException('Quantitat no vàlida.');
    $B = base_empresa(); $pd = pdo_mysql($B);
    $q1 = function (string $s, array $p = []) use ($pd) { $st = $pd->prepare($s); $st->execute($p); return $st->fetch() ?: null; };
    $q = function (string $s, array $p = []) use ($pd) { $st = $pd->prepare($s); $st->execute($p); return $st->fetchAll(); };
    $ex = function (string $s, array $p = []) use ($pd) { $st = $pd->prepare($s); $st->execute($p); return $st->rowCount(); };
    $a = $q1('SELECT art_cod, art_des, TRIM(COALESCE(art_ctai, \'\')) ctai, COALESCE(art_pf, 0) pf, COALESCE(art_cos, 0) cos, art_gru, art_alm FROM articles WHERE art_cod = ?', [$art]);
    if (!$a || $a['ctai'] === '' || (float)$a['pf'] <= 0) throw new RuntimeException('Aquest article no té fórmula a l\'Oficina.');
    $fc = $q1('SELECT for_cod, for_des, COALESCE(for_tcan, 0) tcan FROM forcab WHERE for_cod = ?', [round((float)str_replace(',', '.', $a['ctai']), 2)]);
    if (!$fc) throw new RuntimeException('La fórmula de l\'article no existeix a l\'Oficina.');
    $tie = (int)($_SESSION['tienda_cod'] ?? 0);
    $alm = (int)($q1('SELECT em_alm FROM t49ten WHERE em_cod = ?', [$tie])['em_alm'] ?? 0);
    $pr = $q1("SELECT g_cod, g_alm FROM proveed WHERE COALESCE(g_ob, 0) = 1 AND UPPER(TRIM(COALESCE(cli_serie, ''))) = 'F' AND (g_baj IS NULL OR g_baj > CURDATE())
               ORDER BY (COALESCE(g_alm, 0) = ?) DESC, g_cod LIMIT 1", [$alm]);
    if (!$pr) throw new RuntimeException('A l\'Oficina no hi ha cap obrador (proveïdor amb Obrador i sèrie F).');
    $prov = (int)$pr['g_cod']; $alm = $alm ?: (int)($pr['g_alm'] ?? 0) ?: ((int)$a['art_alm'] ?: 1);
    // matèries de la fórmula (com FACWIN: pes total = peces × pes art. fórmula; cada matèria = pes × % / 100); les 'G' són despeses
    $pes = $can * (float)$a['pf']; $mat = [];
    foreach ($q("SELECT l.lin_art a, COALESCE(l.lin_can2, 0) pct, m.art_des d, COALESCE(m.art_pcom, 0) pcom, m.art_gru gru FROM forlin l JOIN articles m ON m.art_cod = l.lin_art
                 WHERE l.lin_for = ? AND COALESCE(l.lin_car, '') <> 'G'", [$fc['for_cod']]) as $l) {
        $qm = round($pes * (float)$l['pct'] / 100, 4); if ($qm <= 0) continue;
        $k = (int)$l['a']; $mat[$k] ??= ['a' => $k, 'd' => (string)$l['d'], 'can' => 0.0, 'pre' => (float)$l['pcom'], 'gru' => $l['gru']]; $mat[$k]['can'] += $qm;
    }
    // taula de fabricacions de l'Oficina (la mateixa que erpweb/obfab.php), abans de la transacció (CREATE fa commit)
    $pd->exec('CREATE TABLE IF NOT EXISTS fabricacio (`any` SMALLINT NOT NULL, fab_clave VARCHAR(12) NOT NULL, cons_clave VARCHAR(12) NULL, ref VARCHAR(40) NULL,
        for_cod DECIMAL(15,2) NULL, for_des VARCHAR(40) NULL, hora VARCHAR(8) NULL, masses DECIMAL(15,4) NULL, acabat DATETIME NULL, creat DATETIME NULL, treb INT NULL,
        PRIMARY KEY (`any`, fab_clave)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $any = (int)date('Y'); $fec = date('Y-m-d'); $S = 'F'; $ref = mb_substr('AUTO CAIXA BOTIGA ' . $tie, 0, 30);
    $doc = function (string $k, int $num, array $ls, string $veh) use ($ex, $any, $S, $prov, $fec, $ref, $alm) {
        $tot = 0.0; foreach ($ls as &$l) { $l['imp'] = round($l['can'] * $l['pre'], 2); $tot += $l['imp']; } unset($l); $tot = round($tot, 2);
        $ex("INSERT INTO albmc (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_fecf, alb_tip, alb_veh, alb_ref, alb_dto, alb_des, alb_bru1, alb_bim1, alb_iva1, alb_tiva1, alb_pts)
             VALUES (?,?,?,?,?,?,?, 'F', ?, ?, 0, 0, ?, ?, 0, 0, ?)", [$any, $k, $num, $S, $prov, $fec, $fec, $veh, $ref, $tot, $tot, $tot]);
        $n = 0; foreach ($ls as $l) $ex('INSERT INTO albml (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm) VALUES (?,?,?,?,?,?,?,?,?,0,0,?,?,?,?,?)',
            [$any, $k, ++$n, $S, $num, $l['a'], mb_substr((string)$l['d'], 0, 35), $l['can'], $l['pre'], $l['imp'], $fec, $prov, $l['gru'] ?? null, $alm]);
    };
    $pd->beginTransaction();
    try {
        $num = (int)($q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $S])['n'] ?? 1);
        $k = $S . $num; $kc = $mat ? $S . ($num + 1) : '';
        $doc($k, $num, [['a' => (int)$a['art_cod'], 'd' => (string)$a['art_des'], 'can' => $can, 'pre' => (float)$a['cos'], 'gru' => $a['art_gru']]], $kc);
        if ($mat) $doc($kc, $num + 1, array_map(fn($m) => ['can' => -round($m['can'], 4)] + $m, array_values($mat)), $k);
        $ex('INSERT INTO fabricacio (`any`, fab_clave, cons_clave, ref, for_cod, for_des, hora, masses, acabat, creat) VALUES (?,?,?,?,?,?,?,?,NOW(),NOW())',
            [$any, $k, $kc ?: null, $ref, $fc['for_cod'], $fc['for_des'], date('G:i'), (float)$fc['tcan'] > 0 ? round($pes / (float)$fc['tcan'], 4) : 1]);
        $pd->commit();
    } catch (Throwable $e) { if ($pd->inTransaction()) $pd->rollBack(); throw $e; }
    // estoc del TPV de la botiga: + el producte (el porta l'article d'Equiv. Stock, si en té); − les matèries que ja hi són
    try {
        [$cod, $des] = art_equiv($art); stock_mov($cod, $des ?? (string)$a['art_des'], $can);
        foreach ($mat as $m) ex('UPDATE ' . tcom('t80alm') . ' SET tpv_can = COALESCE(tpv_can, 0) - ? WHERE tpv_art = ?', [round($m['can'], 4), $m['a']]);
    } catch (Throwable $e) { error_log('tpvweb fabauto stock: ' . $e->getMessage()); }
    return 'Fabricat: ' . rtrim(rtrim(number_format($can, 3, ',', ''), '0'), ',') . ' × ' . trim((string)$a['art_des']) . " ($k)";
}
