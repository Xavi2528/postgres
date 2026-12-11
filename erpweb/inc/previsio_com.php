<?php
// 2.528 / TPV 4.18 (06/12/2026, l'usuari: «la proposta de previsió ha de ser el mateix a la botiga que a l'Oficina; previsió = comanda»):
// el càlcul de la PROPOSTA i el desat de la PREVISIÓ / COMANDA, un sol codi per als dos llocs:
//   - Oficina: Vendes › Proposta de previsió (erpweb/previsio.php)
//   - Caixa: Funcions › PREVISIÓ / COMANDA (tpvweb/previsio.php?m=com, tàctil, amb forma de tiquet; tpvweb/api.php com / com_guardar)
// El document és la COMANDA DE VENDA de la botiga (comcab / comlin amb com_tie = botiga, com_tip = P producció · R revenda): una per botiga, dia,
// viatge i tipus. Es pot canviar dels dos llocs fins que passa a albarà. prvcab / prvlin guarden la proposta (mitjana, últim, devolucions) i el «Preparat».
// Tot amb la connexió a la base de l'empresa ($pd): no fa servir res de l'Oficina ni de la caixa.
declare(strict_types=1);
require_once __DIR__ . '/../../tpvweb/inc/albara_tpv.php';   // comt_*: comandes de venda de la botiga

const PRV_MESOS = 6, PRV_DEV = 4, PRV_MES = 1.05;   // 6 mesos de mitjana, 4 dies de devolucions, +5 %

function prv_q(PDO $pd, string $sql, array $p = []): array { $s = $pd->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); }
function prv_q1(PDO $pd, string $sql, array $p = []): ?array { $r = prv_q($pd, $sql, $p); return $r[0] ?? null; }

function prv_taules(PDO $pd): void {
    static $fet = false; if ($fet) return; $fet = true;
    $pd->exec("CREATE TABLE IF NOT EXISTS prvcab (id INT AUTO_INCREMENT PRIMARY KEY, tienda SMALLINT NOT NULL, data DATE NOT NULL, via SMALLINT NOT NULL DEFAULT 1,
        creat DATETIME NULL, usuari VARCHAR(40) NULL, com_key VARCHAR(30) NULL, UNIQUE KEY prv_dia (tienda, data, via)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pd->exec("CREATE TABLE IF NOT EXISTS prvlin (cab INT NOT NULL, num INT NOT NULL, art INT NOT NULL, des VARCHAR(40) NULL, mitj DOUBLE NULL, ult DOUBLE NULL,
        dev DOUBLE NULL, prop DOUBLE NULL, can DOUBLE NULL, prep TINYINT NOT NULL DEFAULT 0, PRIMARY KEY (cab, num)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // 2.328 (l'usuari: «falta un botó al costat per seleccionar i posar-lo en verd conforme es prepara»)
    try { prv_q1($pd, 'SELECT prep FROM prvlin LIMIT 1'); } catch (Throwable $e) { $pd->exec('ALTER TABLE prvlin ADD prep TINYINT NOT NULL DEFAULT 0'); }
    try { prv_q1($pd, 'SELECT enc FROM prvlin LIMIT 1'); } catch (Throwable $e) { $pd->exec('ALTER TABLE prvlin ADD enc DOUBLE NULL'); }   // 2.330 encàrrecs manuals
    // 2.331: tipus de previsió (P producció per dia · R revenda per setmana); una de cada per botiga + dia + viatge
    try { prv_q1($pd, 'SELECT tip FROM prvcab LIMIT 1'); } catch (Throwable $e) {
        $pd->exec("ALTER TABLE prvcab ADD tip CHAR(1) NOT NULL DEFAULT 'P'");
        try { $pd->exec('ALTER TABLE prvcab DROP INDEX prv_dia'); } catch (Throwable $e2) {}
        $pd->exec('ALTER TABLE prvcab ADD UNIQUE KEY prv_dia (tienda, data, via, tip)');
    }
}

/** 2.509 (l'usuari: «a comparativa caixa posa els camps per a la proposta, seran mesos, tres quantitats; si està plena, a la proposta fa la mitjana;
 *  si la segona està plena, una segona columna, i la tercera el mateix»): Empresa › Caixa › Proposta de previsió (em_prv1..3). [m1, m2?, m3?] */
function prv_mesos(PDO $pd, string $emp): array {
    $o = [PRV_MESOS];
    try {
        $r = prv_q1($pd, 'SELECT em_prv1, em_prv2, em_prv3 FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [$emp]);
        if ($r) { $o = [(int)$r['em_prv1'] > 0 ? min(36, (int)$r['em_prv1']) : PRV_MESOS]; foreach (['em_prv2', 'em_prv3'] as $k) if ((int)$r[$k] > 0) $o[] = min(36, (int)$r[$k]); }
    } catch (Throwable $e) {}
    return $o;
}

/** El càlcul: per article, mitjana dels N mesos aquell dia de la setmana (i les columnes 2 i 3), l'últim, devolucions dels 4 últims i la proposta. */
function prv_calcul(PDO $pd, string $emp, int $tda, string $dia, string $gru, string $tip = 'P', ?callable $peces = null): array {
    $M = prv_mesos($pd, $emp); $ini = array_map(fn($m) => date('Y-m-d', strtotime($dia . ' -' . $m . ' months')), $M);   // inici de cada columna
    $des = min($ini); $fin = date('Y-m-d', strtotime($dia . ' -1 day'));
    $y1 = (int)substr($des, 0, 4); $y2 = (int)substr($fin, 0, 4);
    // sumes de cada columna: q (1a), q2, q3
    $cq = ''; $pq = []; foreach ($ini as $i => $d) { $cq .= ', SUM(CASE WHEN tpv_fec >= ? THEN COALESCE(tpv_can,0) ELSE 0 END) q' . $i; $pq[] = $d; }
    $fila = function (array $r) use ($ini): array { $o = ['d' => (string)$r['d'], 'u' => (float)$r['u'], 'v' => 0.0, 'dc' => (int)$r['dc'], 'q' => (float)$r['q0']]; foreach ($ini as $i => $x) if ($i) $o['q' . ($i + 1)] = (float)$r['q' . $i]; return $o; };
    $src = []; $nn = [];
    if ($tip === 'R') {
        // 2.331 (l'usuari: «una selecció de quins productes hem de fer la previsió; per exemple revenda mirarem el que s'ha venut en tota la setmana i la proposta»):
        // REVENDA = els articles SENSE «Article de Producció»; per setmanes: mitjana setmanal dels 6 mesos (total / setmanes amb tiquets),
        // l'última setmana (els 7 dies abans del dia), devolucions de les 4 últimes setmanes (per setmana) i els encàrrecs manuals de la setmana que comença.
        foreach ($ini as $i => $d) $nn[$i] = (int)(prv_q1($pd, 'SELECT COUNT(DISTINCT YEARWEEK(tpv_fec, 3)) n FROM t21cab WHERE tienda = ? AND `any` BETWEEN ? AND ? AND tpv_fec BETWEEN ? AND ?', [$tda, (int)substr($d, 0, 4), $y2, $d, $fin])['n'] ?? 0);
        $n = $nn[0]; $nMax = max($nn);
        $u1 = date('Y-m-d', strtotime($dia . ' -7 days')); $v1 = date('Y-m-d', strtotime($dia . ' -' . (7 * PRV_DEV) . ' days'));
        $ult = $nMax ? $u1 : null; $ndev = PRV_DEV;
        if ($nMax) {
            foreach (prv_q($pd, "SELECT tpv_art a, MAX(tpv_des) d$cq, SUM(CASE WHEN tpv_fec >= ? THEN COALESCE(tpv_can,0) ELSE 0 END) u, MAX(CASE WHEN ABS(COALESCE(tpv_can,0) - ROUND(COALESCE(tpv_can,0))) > 0.0001 THEN 1 ELSE 0 END) dc FROM t21lin
                        WHERE tienda = ? AND `any` BETWEEN ? AND ? AND tpv_fec BETWEEN ? AND ? AND COALESCE(tpv_imp,0) <> 0 AND COALESCE(tpv_art,0) > 0 GROUP BY tpv_art",
                        array_merge($pq, [$u1, $tda, $y1, $y2, $des, $fin])) as $r) $src[(int)$r['a']] = $fila($r);
            foreach (prv_q($pd, 'SELECT tpv_art a, MAX(tpv_des) d, SUM(COALESCE(tpv_can,0)) q FROM t73albl WHERE tienda = ? AND tpv_cli = -1 AND tpv_fec BETWEEN ? AND ? AND COALESCE(tpv_art,0) > 0 GROUP BY tpv_art',
                        [$tda, $v1, $fin]) as $r) { $src[(int)$r['a']] ??= ['d' => (string)$r['d'], 'q' => 0.0, 'u' => 0.0, 'v' => 0.0]; $src[(int)$r['a']]['v'] = abs((float)$r['q']); }
        }
        $eDes = $dia; $eFin = date('Y-m-d', strtotime($dia . ' +6 days'));
    } else {
        $w = (int)date('w', strtotime($dia)) + 1;                          // DAYOFWEEK de MySQL: 1 = diumenge
        $dies = array_column(prv_q($pd, 'SELECT DISTINCT tpv_fec d FROM t21cab WHERE tienda = ? AND `any` BETWEEN ? AND ? AND tpv_fec BETWEEN ? AND ? AND DAYOFWEEK(tpv_fec) = ? ORDER BY 1 DESC',
                              [$tda, $y1, $y2, $des, $fin, $w]), 'd');
        foreach ($ini as $i => $d) $nn[$i] = count(array_filter($dies, fn($x) => (string)$x >= $d));   // dies amb tiquets de cada columna
        $n = $nn[0]; $ult = $dies[0] ?? null; $dev4 = array_slice($dies, 0, PRV_DEV); $ndev = count($dev4);
        // sumes per l'article venut: q = total dels dies (q2, q3 les altres columnes), u = l'últim dia, v = devolucions dels 4 últims
        if ($dies) {
            foreach (prv_q($pd, "SELECT tpv_art a, MAX(tpv_des) d$cq, SUM(CASE WHEN tpv_fec = ? THEN COALESCE(tpv_can,0) ELSE 0 END) u, MAX(CASE WHEN ABS(COALESCE(tpv_can,0) - ROUND(COALESCE(tpv_can,0))) > 0.0001 THEN 1 ELSE 0 END) dc FROM t21lin
                        WHERE tienda = ? AND `any` BETWEEN ? AND ? AND tpv_fec BETWEEN ? AND ? AND DAYOFWEEK(tpv_fec) = ? AND COALESCE(tpv_imp,0) <> 0 AND COALESCE(tpv_art,0) > 0 GROUP BY tpv_art",
                        array_merge($pq, [$ult, $tda, $y1, $y2, $des, $fin, $w])) as $r) $src[(int)$r['a']] = $fila($r);
            $ph = implode(',', array_fill(0, count($dev4), '?'));
            foreach (prv_q($pd, "SELECT tpv_art a, MAX(tpv_des) d, SUM(COALESCE(tpv_can,0)) q FROM t73albl WHERE tienda = ? AND tpv_cli = -1 AND tpv_fec IN ($ph) AND COALESCE(tpv_art,0) > 0 GROUP BY tpv_art",
                        array_merge([$tda], $dev4)) as $r) { $src[(int)$r['a']] ??= ['d' => (string)$r['d'], 'q' => 0.0, 'u' => 0.0, 'v' => 0.0]; $src[(int)$r['a']]['v'] = abs((float)$r['q']); }
        }
        $eDes = $eFin = $dia;
    }
    // 2.330 (l'usuari: «si hi ha articles encarregats manuals s'ha de posar una columna nova i sumar a la proposta»):
    // encàrrecs MANUALS (no de plantilla: tpv_dia <> 'SI') de la botiga per a aquell dia (revenda: la setmana)
    try {
        foreach (prv_q($pd, "SELECT l.tpv_art a, MAX(l.tpv_des) d, SUM(COALESCE(l.tpv_can,0)) q FROM t71enc e JOIN t71encl l ON l.tienda = e.tienda AND l.`any` = e.`any` AND l.tpv_doc = e.tpv_doc
                    WHERE e.tienda = ? AND e.tpv_fec BETWEEN ? AND ? AND COALESCE(e.tpv_dia,'') <> 'SI' AND COALESCE(l.tpv_art,0) > 0 GROUP BY l.tpv_art", [$tda, $eDes, $eFin]) as $r) {
            $src[(int)$r['a']] ??= ['d' => (string)$r['d'], 'q' => 0.0, 'u' => 0.0, 'v' => 0.0];
            $src[(int)$r['a']]['e'] = (float)$r['q'];
        }
    } catch (Throwable $e) { error_log('erpweb previsio encarrecs: ' . $e->getMessage()); }
    $art = [];
    if ($src) {
        // 2.329 (l'usuari: «s'ha de treballar amb el codi d'equivalència producció»): cada article venut se suma al seu Equiv. Producció
        // (articles.art_codp; buit = ell mateix). El nom, el grup, «Article de Producció» i la mesura són els de l'article de producció.
        $info = [];
        $llegeix = function (array $cods) use (&$info, $pd) {
            $cods = array_values(array_diff(array_unique($cods), array_keys($info))); if (!$cods) return;
            foreach (prv_q($pd, 'SELECT a.art_cod, a.art_codp, a.art_des, a.art_gru, a.art_std, a.art_pes, m.g_des med FROM articles a LEFT JOIN gmed m ON m.g_cod = a.art_med WHERE a.art_cod IN ('
                       . implode(',', array_fill(0, count($cods), '?')) . ')', $cods) as $r) $info[(int)$r['art_cod']] = $r;
        };
        $llegeix(array_keys($src));
        $eq = []; foreach ($src as $a => $s) { $p = (int)($info[$a]['art_codp'] ?? 0); $eq[$a] = $p > 0 ? $p : $a; }
        $llegeix(array_values($eq));
        // 2.326 (l'usuari: «només són els productes marcats amb producció»): només els articles amb «Article de Producció» (art_std) marcat
        $prod = fn($v) => !in_array(strtoupper(trim((string)$v)), ['', '0', 'N', 'F', 'FALSE', 'NO'], true);
        foreach ($src as $a => $s) {
            $p = $eq[$a]; $ip = $info[$p] ?? null;
            if (!$ip || $prod($ip['art_std']) !== ($tip !== 'R')) continue;          // producció: marcats · revenda: sense marcar
            if ($gru !== '' && trim((string)($ip['art_gru'] ?? '')) !== $gru) continue;
            // 2.357 (l'usuari: «com pot sortir al consum de sis mesos una quantitat amb decimals si els venem sense?» · «si l'article és amb
            // decimals són els articles a pes»): decimals només si l'article de producció té marcat «Pes» (art_pes); abans es mirava el nom de la mesura
            $art[$p] ??= ['a' => $p, 'd' => trim((string)$ip['art_des']) ?: trim($s['d']), 'q' => 0.0, 'u' => 0.0, 'v' => 0.0, 'e' => 0.0, 'uni' => !$prod($ip['art_pes'] ?? '')];
            $art[$p]['q'] += $s['q']; $art[$p]['u'] += $s['u']; $art[$p]['v'] += $s['v']; $art[$p]['e'] += $s['e'] ?? 0.0;
            for ($c = 2; $c <= count($M); $c++) $art[$p]['q' . $c] = ($art[$p]['q' . $c] ?? 0.0) + ($s['q' . $c] ?? 0.0);   // 2.509: columnes 2 i 3
        }
        // 2.329 (l'usuari: «la mitjana són els venuts partit pels dies; no entenc que els articles que són unitats els donis en decimals»)
        foreach ($art as &$x) {
            $m = $n ? $x['q'] / $n : 0.0; $v = $ndev ? $x['v'] / $ndev : 0.0;
            if ($x['uni']) { $m = round($m); $v = round($v); $x['u'] = round($x['u']); } else { $m = round($m, 2); $v = round($v, 2); }
            $x['m'] = $m; $x['v'] = $v;
            for ($c = 2; $c <= count($M); $c++) { $mc = !empty($nn[$c - 1]) ? ($x['q' . $c] ?? 0.0) / $nn[$c - 1] : 0.0; $x['m' . $c] = $x['uni'] ? round($mc) : round($mc, 2); unset($x['q' . $c]); }
            $p = $m * PRV_MES; $x['p'] = $m > 0 ? ($x['uni'] ? (float)ceil(round($p, 3)) : ceil(round($p, 3) * 10) / 10) : 0.0;   // la mitjana és el mínim: +5 % arrodonit amunt
            $x['e'] = round($x['e'], 3); $x['p'] = round($x['p'] + $x['e'], 3);                                                   // + els encàrrecs manuals
            // 2.358: article de pes amb el pes d'una peça → la proposta en peces i en llaunes (envàs per defecte); la pantalla ho recalcula si es canvia
            if ($peces && !$x['uni']) { try { $pc = $peces((int)$x['a']); if ($pc) { $x['pw'] = $pc['pw']; $x['en'] = $pc['en']; $x['ec'] = $pc['ec']; } } catch (Throwable $e) {} }
            unset($x['q'], $x['uni']);
        }
        unset($x);
    }
    ksort($art);
    return ['dies' => $n, 'ult' => $ult, 'tip' => $tip, 'mes' => $M, 'l' => array_values($art)];
}

/** Com està aquella previsió: ['doc' => prvcab o null, 'com' => comcab o null, 'bloq' => l'albarà on ha passat o '']. */
function prv_estat(PDO $pd, int $tda, string $dia, string $via, string $tip): array {
    $doc = prv_q1($pd, 'SELECT id, creat, usuari, com_key FROM prvcab WHERE tienda = ? AND data = ? AND via = ? AND tip = ?', [$tda, $dia, (int)$via, $tip]);
    $key = trim((string)($doc['com_key'] ?? ''));
    $c = comt_cab($pd, $tda, $dia, $via, false, $tip);
    if (!$c && preg_match('/^(?:comanda|pedido) ([A-Za-z0-9]+)-(\d+)$/u', $key, $m)) {   // comandes fetes amb la 2.509 (sense la botiga): ara són de la botiga
        albt_ex($pd, 'UPDATE comcab SET com_tie = ?, com_tip = ? WHERE `any` = ? AND alb_serie = ? AND alb_num = ? AND alb_fec = ? AND alb_via = ? AND com_tie IS NULL',
                [$tda, $tip, (int)substr($dia, 0, 4), $m[1], (int)$m[2], $dia, $via]);
        $c = comt_cab($pd, $tda, $dia, $via, false, $tip);
    }
    $bloq = $c ? trim((string)$c['alb_fact']) : '';
    if ($bloq === '' && preg_match('/^albar\S* (\S+)$/u', $key, $m)) $bloq = $m[1];        // passada directament a albarà (2.509)
    return ['doc' => $doc, 'com' => $c, 'bloq' => $bloq];
}

/** La proposta amb les quantitats que ja hi hagi: 'l' = línies (c = quantitat desada; sense c = encara val la proposta p). */
function prv_carregar(PDO $pd, string $emp, int $tda, string $dia, string $via, string $tip, string $gru = '', ?callable $peces = null): array {
    $r = prv_calcul($pd, $emp, $tda, $dia, $gru, $tip, $peces);
    $e = prv_estat($pd, $tda, $dia, $via, $tip); $doc = $e['doc']; $c = $e['com']; $any = (int)substr($dia, 0, 4);
    $vias = array_map('strval', array_column(prv_q($pd, "SELECT DISTINCT alb_via v FROM comcab WHERE `any` = ? AND com_tie = ? AND alb_fec = ? AND COALESCE(com_tip, 'P') = ? ORDER BY 1", [$any, $tda, $dia, $tip]), 'v'));
    $prv = []; $prep = [];
    if ($doc) foreach (prv_q($pd, 'SELECT art, des, can, prep FROM prvlin WHERE cab = ? ORDER BY num', [(int)$doc['id']]) as $l) { $prv[(int)$l['art']] = ['d' => trim((string)$l['des']), 'c' => (float)$l['can']]; $prep[(int)$l['art']] = (int)$l['prep']; }
    $desat = null;
    if ($c) {                                                           // la comanda mana (també si s'ha modificat a Comandes de Venda)
        $desat = [];
        foreach (prv_q($pd, 'SELECT lin_art, lin_des, lin_can FROM comlin WHERE `any` = ? AND lin_clave = ? AND COALESCE(lin_art, 0) > 0 ORDER BY lin_num', [$any, $c['alb_clave']]) as $l) {
            $a = (int)$l['lin_art']; $desat[$a] ??= ['d' => trim((string)$l['lin_des']), 'c' => 0.0]; $desat[$a]['c'] += (float)$l['lin_can'];
        }
    } elseif ($doc) $desat = $prv;                                      // previsió desada abans de la 2.528, sense comanda
    else {
        if ($tip === 'P') {                                             // PREVISIO FORN d'abans (t72ped), encara sense comanda
            try {
                foreach (prv_q($pd, 'SELECT lin_art, lin_des, lin_can FROM t72ped WHERE tienda = ? AND lin_fec = ? AND lin_via = ? AND COALESCE(lin_art, 0) > 0 ORDER BY lin_num', [$tda, $dia, $via]) as $l) {
                    $a = (int)$l['lin_art']; $desat ??= []; $desat[$a] ??= ['d' => trim((string)$l['lin_des']), 'c' => 0.0]; $desat[$a]['c'] += (float)$l['lin_can'];
                }
            } catch (Throwable $ex) { error_log('previsio t72ped: ' . $ex->getMessage()); }
        }
        if ($desat === null && $vias) $desat = [];                      // el dia ja té comanda en un altre viatge: aquest comença buit (no es demana dues vegades)
    }
    if ($desat !== null) {
        foreach ($r['l'] as &$x) { $a = (int)$x['a']; $x['c'] = isset($desat[$a]) ? $desat[$a]['c'] : 0.0; $x['ok'] = $prep[$a] ?? 0; unset($desat[$a]); }
        unset($x);
        foreach ($desat as $a => $l) $r['l'][] = ['a' => $a, 'd' => $l['d'], 'm' => 0, 'u' => 0, 'v' => 0, 'e' => 0, 'p' => 0, 'c' => $l['c'], 'ok' => $prep[$a] ?? 0];
    }
    $r['doc'] = $doc || $c ? ['creat' => !empty($doc['creat']) ? date('d/m/Y H:i', strtotime((string)$doc['creat'])) : '', 'usuari' => (string)($doc['usuari'] ?? '')] : null;
    $r['com'] = $c ? ['num' => $c['alb_serie'] . '-' . $c['alb_num'], 'k' => (string)$c['alb_clave'], 'total' => round((float)$c['alb_pts'], 2)] : null;
    $r['bloq'] = $e['bloq']; $r['vias'] = $vias;
    return $r;
}

/** Fa (o modifica) la PREVISIÓ / COMANDA de la botiga. $ls: [['a' => article, 'c' => quantitat, 'd','m','u','v','e','p', 'ok' (opcional)]].
 *  $ori 'O' Oficina · 'T' botiga. $nou: la pantalla la dona per nova (si aquell viatge ja té comanda, no la trepitja). Torna ['k','num','total']. */
function prv_desar(PDO $pd, int $tda, string $dia, string $via, string $tip, array $ls, string $usuari, string $ori, bool $nou): array {
    $e = prv_estat($pd, $tda, $dia, $via, $tip);
    if ($e['bloq'] !== '') throw new RuntimeException("Aquesta previsió ja està passada a l'albarà " . $e['bloq'] . ': no es pot canviar.');
    if ($nou && $e['com']) throw new RuntimeException("El viatge $via d'aquest dia ja té la previsió " . $e['com']['alb_serie'] . '-' . $e['com']['alb_num'] . ": tria aquest viatge per modificar-la.");
    $ls = array_values(array_filter($ls, fn($l) => is_array($l) && (int)($l['a'] ?? 0) > 0 && round((float)($l['c'] ?? 0), 3) != 0.0));
    if (!$ls) throw new RuntimeException('Cap article amb quantitat.');
    $r = comt_guardar($pd, $tda, $dia, $via, array_map(fn($l) => ['art' => (int)$l['a'], 'can' => (float)$l['c']], $ls), $tip, $ori);
    $pd->beginTransaction();
    try {
        $prep = [];
        if ($e['doc']) {
            $id = (int)$e['doc']['id'];
            foreach (prv_q($pd, 'SELECT art, prep FROM prvlin WHERE cab = ?', [$id]) as $l) $prep[(int)$l['art']] = (int)$l['prep'];
            albt_ex($pd, 'DELETE FROM prvlin WHERE cab = ?', [$id]);
            albt_ex($pd, 'UPDATE prvcab SET creat = NOW(), usuari = ?, com_key = ? WHERE id = ?', [mb_substr($usuari, 0, 40), 'comanda ' . $r['num'], $id]);
        } else {
            albt_ex($pd, 'INSERT INTO prvcab (tienda, data, via, tip, creat, usuari, com_key) VALUES (?, ?, ?, ?, NOW(), ?, ?)', [$tda, $dia, (int)$via, $tip, mb_substr($usuari, 0, 40), 'comanda ' . $r['num']]);
            $id = (int)$pd->lastInsertId();
        }
        $n = 0;
        foreach ($ls as $l) albt_ex($pd, 'INSERT INTO prvlin (cab, num, art, des, mitj, ult, dev, enc, prop, can, prep) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, ++$n, (int)$l['a'], mb_substr(trim((string)($l['d'] ?? '')), 0, 40), (float)($l['m'] ?? 0), (float)($l['u'] ?? 0), (float)($l['v'] ?? 0), (float)($l['e'] ?? 0), (float)($l['p'] ?? 0), (float)$l['c'],
             isset($l['ok']) ? (empty($l['ok']) ? 0 : 1) : ($prep[(int)$l['a']] ?? 0)]);
        prv_forn($pd, $tda, $dia, $via);
        $pd->commit();
    } catch (Throwable $ex) { if ($pd->inTransaction()) $pd->rollBack(); throw $ex; }
    return $r;
}

/** Esborra la previsió i la seva comanda (si no ha passat a albarà). */
function prv_esborrar(PDO $pd, int $tda, string $dia, string $via, string $tip, string $ori): void {
    $e = prv_estat($pd, $tda, $dia, $via, $tip);
    if ($e['bloq'] !== '') throw new RuntimeException("Aquesta previsió ja està passada a l'albarà " . $e['bloq'] . ': no es pot canviar.');
    if (!$e['doc'] && !$e['com']) throw new RuntimeException('No hi ha previsió.');
    if ($e['com']) comt_guardar($pd, $tda, $dia, $via, [], $tip, $ori);   // sense línies = s'esborra
    if ($e['doc']) { albt_ex($pd, 'DELETE FROM prvlin WHERE cab = ?', [(int)$e['doc']['id']]); albt_ex($pd, 'DELETE FROM prvcab WHERE id = ?', [(int)$e['doc']['id']]); }
    prv_forn($pd, $tda, $dia, $via);
}

/** La comanda (tots els tipus d'aquell dia i viatge) també queda a t72ped, la PREVISIO FORN de la caixa: d'aquí surten VALORACIO FULLA (quan arriba
 *  el gènere) i Llistat Previsió-Comanda. Si la botiga ja l'ha rebuda (lin_alb) o enviada (.MMM), no es toca. Si falla, la comanda es fa igual. */
function prv_forn(PDO $pd, int $tda, string $dia, string $via): void {
    if ($tda < 1 || $via === '') return;
    try {
        if (prv_q1($pd, "SELECT 1 x FROM t72ped WHERE tienda = ? AND lin_fec = ? AND lin_via = ? AND (COALESCE(lin_alb, 0) <> 0 OR COALESCE(lin_env, '') = 'SI') LIMIT 1", [$tda, $dia, $via])) return;
        $any = 0; try { $any = (int)(prv_q1($pd, 'SELECT em_any FROM t52acc WHERE tienda = ? LIMIT 1', [$tda])['em_any'] ?? 0); } catch (Throwable $ex) {}   // l'any de treball de la caixa
        if ($any < 2000 || $any > 2100) $any = (int)date('Y');
        $ls = prv_q($pd, 'SELECT l.lin_art a, MAX(l.lin_des) d, SUM(l.lin_can) c FROM comlin l JOIN comcab k ON k.`any` = l.`any` AND k.alb_clave = l.lin_clave
                          WHERE k.`any` = ? AND k.com_tie = ? AND k.alb_fec = ? AND k.alb_via = ? AND COALESCE(l.lin_art, 0) > 0 GROUP BY l.lin_art ORDER BY MIN(l.lin_num)', [(int)substr($dia, 0, 4), $tda, $dia, $via]);
        $ult = []; try { foreach (prv_q($pd, 'SELECT l.art, MAX(l.ult) u FROM prvlin l JOIN prvcab c ON c.id = l.cab WHERE c.tienda = ? AND c.data = ? AND c.via = ? GROUP BY l.art', [$tda, $dia, (int)$via]) as $l) $ult[(int)$l['art']] = (float)$l['u']; } catch (Throwable $ex) {}
        albt_ex($pd, 'DELETE FROM t72ped WHERE tienda = ? AND lin_fec = ? AND lin_via = ?', [$tda, $dia, $via]);
        $n = 0;
        foreach ($ls as $l) albt_ex($pd, 'INSERT INTO t72ped (tienda, `any`, lin_fec, lin_via, lin_num, lin_art, lin_des, lin_can, lin_can1, lin_ser, lin_alb) VALUES (?,?,?,?,?,?,?,?,?,?,0)',
            [$tda, $any, $dia, $via, ++$n, (int)$l['a'], mb_substr((string)$l['d'], 0, 27), (float)$l['c'], $ult[(int)$l['a']] ?? null, (float)$l['c']]);
    } catch (Throwable $ex) { error_log('previsio prv_forn: ' . $ex->getMessage()); }
}

/** Equiv. Producció: article venut => [article de producció, nom]. A la caixa, en tocar un botó la línia va a l'article de producció, com la proposta. */
function prv_equiv(PDO $pd): array {
    $o = [];
    foreach (prv_q($pd, 'SELECT a.art_cod c, p.art_cod p, p.art_des d FROM articles a JOIN articles p ON p.art_cod = a.art_codp WHERE a.art_codp > 0 AND a.art_codp <> a.art_cod') as $r) $o[(int)$r['c']] = [(int)$r['p'], trim((string)$r['d'])];
    return $o;
}
