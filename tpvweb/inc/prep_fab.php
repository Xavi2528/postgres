<?php
// PREPARAT A LA BOTIGA (Caixa 4.35, 08/12/2026). L'usuari: «si hacemos un café, ¿de dónde descontamos la materia prima?» · «sería como una orden de
// fabricación en la tienda… del almacén de la tienda» · «uno por día: en el segundo café lo único que haríamos es modificar el albarán».
//   Articles amb la casella articles.art_pfab (fitxa › Dades Caixa): cafès, entrepans... el que es fa a la botiga amb la seva fórmula. Un croissant
//   també té fórmula, però el fa l'obrador: sense la casella no gasta res de la botiga.
//   Cada botiga té UNA fabricació per dia (taula fab_dia): document F amb els productes i el seu consum amb les matèries en negatiu, al magatzem de la
//   botiga (t49ten.em_alm). Cada cop que es cobra un d'aquests articles es refà sencera amb el que s'ha venut aquell dia: si un cop falla, el següent ho arregla.
//   Les línies de producte no porten magatzem: el cafè es fa i es ven al moment, no és estoc.
// Compta en COBRAR (un cafè cobrat directe no passa mai pel monitor). Mai no para la venda.
declare(strict_types=1);

/** Els articles preparats a la botiga: [codi => true]. Buit si no és botiga directa o encara no hi ha la columna. */
function prepfab_arts(): array {
    static $r = null; if ($r !== null) return $r;
    if (!directa_oficina() || ($B = base_empresa()) === '') return $r = [];
    try { return $r = array_fill_keys(array_map('intval', array_column(q("SELECT art_cod FROM `$B`.articles WHERE art_pfab = 1"), 'art_cod')), true); }
    catch (Throwable $e) { return $r = []; }
}
/** 5.75 (18/12/2026, l'usuari: «todas las medidas se pasan a gramos para hacer los cálculos»): matèries d'una fórmula, com erpweb/inc/formula.php.
 *  Cada línia té la seva mesura (el nom lin_med mana sobre el codi lin_codm, que a FACWIN a vegades és equivocat; si no en té, la de l'article). 'can' = quantitat en la unitat d'estoc i de preu: quilos (7 grams = 0,007), o unitats si la
 *  mesura va per unitats (gmed.g_uni: ous). Torna [línies, quilos de tota la fórmula]. Les 'G' són despeses. */
function fab_formula(callable $q, float $for): array {
    $kg = 0.0; $out = []; $ms = []; $nom = [];
    foreach ($q('SELECT g_cod, g_des, COALESCE(g_med, 0) eq, COALESCE(g_uni, 0) uni FROM gmed') as $m) { $ms[(int)$m['g_cod']] = $m; $nom[mb_strtoupper(trim((string)$m['g_des']))] = (int)$m['g_cod']; }
    $ls = $q("SELECT l.lin_art a, COALESCE(l.lin_can, 0) can, l.lin_med, l.lin_codm, m.art_cod, m.art_med, m.art_des d, m.art_gru gru, COALESCE(m.art_pcom, 0) pcom, COALESCE(m.art_cos, 0) cos, TRIM(COALESCE(m.art_ctai, '')) ctai
              FROM forlin l LEFT JOIN articles m ON m.art_cod = l.lin_art WHERE l.lin_for = ? AND COALESCE(l.lin_car, '') <> 'G'", [round($for, 2)]);
    foreach ($ls as $l) {
        $n = mb_strtoupper(trim((string)$l['lin_med']));
        $m = $ms[$nom[$n] ?? 0] ?? $ms[(int)$l['lin_codm']] ?? $ms[(int)$l['art_med']] ?? ['eq' => 1, 'uni' => 0];
        $k = (float)$l['can'] * ((float)$m['eq'] ?: 1.0); $kg += $k;   // el pes compta encara que la línia no tingui article; gastar, només els articles
        if ($l['art_cod'] !== null) $out[] = ['can' => (int)$m['uni'] ? (float)$l['can'] : $k] + $l;
    }
    return [$out, $kg];
}
/** Matèries que gasten els productes $prod [article => quantitat]: [article => ['a','d','can','pre','gru']].
 *  Amb «Pes art. fórmula» (art_pf), la part de la fórmula que pesa la peça; sense, la fórmula és d'una peça (com el cost, erpweb/inc/formula.php). Les 'G' són despeses. */
function prepfab_materies(callable $q, array $prod): array {
    $mat = [];
    foreach ($prod as $p) {
        if ($p['ctai'] === '' || $p['can'] <= 0) continue;
        [$ls, $tot] = fab_formula($q, (float)str_replace(',', '.', $p['ctai'])); $k = $p['pf'] > 0 && $tot > 0 ? $p['pf'] / $tot : 1.0;
        foreach ($ls as $l) {
            $a = (int)$l['a']; $mat[$a] ??= ['a' => $a, 'd' => (string)$l['d'], 'can' => 0.0, 'pre' => $l['ctai'] !== '' ? (float)$l['cos'] : (float)$l['pcom'], 'gru' => $l['gru']];
            $mat[$a]['can'] += $p['can'] * $k * (float)$l['can'];
        }
    }
    foreach ($mat as $a => &$m) { $m['can'] = round($m['can'], 4); if ($m['can'] <= 0) unset($mat[$a]); } unset($m);
    ksort($mat); return $mat;
}
/** S'ha cobrat un tiquet de la Z $z amb data $fec: refà la fabricació d'aquell dia. $arts = els articles del tiquet. No llança mai cap error. */
function prepfab_venda(array $arts, int $z, string $fec): void {
    try { if (array_intersect_key(array_flip(array_map('intval', $arts)), prepfab_arts())) prepfab_refa($z, $fec); }
    catch (Throwable $e) { error_log('tpvweb prepfab: ' . $e->getMessage()); }
}
function prepfab_refa(int $z, string $fec): void {
    $B = base_empresa(); $tie = (int)($_SESSION['tienda_cod'] ?? 0); $any = (int)substr($fec, 0, 4); $S = 'F';
    $pd = pdo_mysql($B);   // connexió a part: la de la caixa va per les vistes de la botiga
    $pd->exec('SET SESSION innodb_lock_wait_timeout = 4');   // la caixa no s'ha d'esperar
    $ex = function (string $s, array $p = []) use ($pd) { $st = $pd->prepare($s); $st->execute($p); return $st->rowCount(); };
    $q = function (string $s, array $p = []) use ($pd) { $st = $pd->prepare($s); $st->execute($p); return $st->fetchAll(); };
    $q1 = fn(string $s, array $p = []) => $q($s, $p)[0] ?? null;
    $alm = (int)($q1('SELECT em_alm FROM t49ten WHERE em_cod = ?', [$tie])['em_alm'] ?? 0);
    // 5.77: sense magatzem a la fitxa no es fa el document de fabricació de l'Oficina, però l'estoc de la Caixa sí que baixa (abans no baixava res)
    // taules abans de la transacció (CREATE fa commit); fabricacio és la mateixa que erpweb/obfab.php
    try { $q('SELECT tie FROM fab_dia LIMIT 1'); $q('SELECT fab_clave FROM fabricacio LIMIT 1'); }
    catch (Throwable $e) {
        $pd->exec('CREATE TABLE IF NOT EXISTS fabricacio (`any` SMALLINT NOT NULL, fab_clave VARCHAR(12) NOT NULL, cons_clave VARCHAR(12) NULL, ref VARCHAR(40) NULL,
            for_cod DECIMAL(15,2) NULL, for_des VARCHAR(40) NULL, hora VARCHAR(8) NULL, masses DECIMAL(15,4) NULL, acabat DATETIME NULL, creat DATETIME NULL, treb INT NULL,
            PRIMARY KEY (`any`, fab_clave)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $pd->exec('CREATE TABLE IF NOT EXISTS fab_dia (tie INT NOT NULL, data DATE NOT NULL, fab_clave VARCHAR(12) NULL, cons_clave VARCHAR(12) NULL, mat MEDIUMTEXT NULL, PRIMARY KEY (tie, data)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
    $ara = date('Y-m-d H:i:s'); $ref = 'PREPARADO TIENDA ' . $tie;
    $ex('INSERT IGNORE INTO fab_dia (tie, data) VALUES (?, ?)', [$tie, $fec]);
    $pd->beginTransaction();
    try {
        $fd = $q1('SELECT * FROM fab_dia WHERE tie = ? AND data = ? FOR UPDATE', [$tie, $fec]);   // dues caixes alhora: una darrere l'altra
        // el venut del dia, llegit ja amb el pany (per la connexió de la caixa: les vistes només ensenyen aquesta botiga). Avui n'hi ha prou amb les últimes Z
        $marca = prepfab_arts(); $ven = [];
        foreach (q('SELECT tpv_art a, SUM(tpv_can) n FROM t21lin WHERE tpv_fec = ?' . ($fec === date('Y-m-d') ? ' AND tpv_z >= ' . ($z - 20) : '') . ' GROUP BY tpv_art', [$fec]) as $r)
            if (isset($marca[(int)$r['a']]) && (float)$r['n'] > 0) $ven[(int)$r['a']] = round((float)$r['n'], 3);
        $prod = []; if ($ven) foreach ($q("SELECT art_cod, art_des, art_gru, COALESCE(art_cos, 0) cos, TRIM(COALESCE(art_ctai, '')) ctai, COALESCE(art_pf, 0) pf FROM articles WHERE art_cod IN (" . implode(',', array_keys($ven)) . ') ORDER BY art_cod') as $a)
            $prod[] = ['a' => (int)$a['art_cod'], 'd' => (string)$a['art_des'], 'can' => $ven[(int)$a['art_cod']], 'pre' => (float)$a['cos'], 'gru' => $a['art_gru'], 'ctai' => (string)$a['ctai'], 'pf' => (float)$a['pf']];
        $mat = prepfab_materies($q, $prod);
        // els documents del dia; si encara no hi són (o algú els ha esborrat a l'Oficina) se'n fan de nous
        $k = (string)$fd['fab_clave']; $kc = (string)$fd['cons_clave'];
        if ($alm) {
        $hiSon = $k !== '' && $kc !== '' && count($q('SELECT alb_clave FROM albmc WHERE `any` = ? AND alb_clave IN (?, ?)', [$any, $k, $kc])) === 2 && $q1('SELECT 1 x FROM fabricacio WHERE `any` = ? AND fab_clave = ?', [$any, $k]);
        // l'obrador d'aquest magatzem, si en té; si no, cap: no s'ha de barrejar amb el que fabrica l'obrador central
        $prov = (int)($q1("SELECT g_cod FROM proveed WHERE COALESCE(g_ob, 0) = 1 AND UPPER(TRIM(COALESCE(cli_serie, ''))) = 'F' AND g_alm = ? ORDER BY g_cod LIMIT 1", [$alm])['g_cod'] ?? 0);
        if (!$hiSon) {
            if ($k !== '') foreach ([$k, $kc] as $x) if ($q1('SELECT 1 x FROM albmc WHERE `any` = ? AND alb_clave = ? AND alb_ref = ?', [$any, $x, $ref])) { $ex('DELETE FROM albml WHERE `any` = ? AND lin_clave = ?', [$any, $x]); $ex('DELETE FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $x]); }   // en quedava només mig
            $n = (int)($q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $S])['n'] ?? 1); $k = $S . $n; $kc = $S . ($n + 1);
            foreach ([[$k, $n, $kc], [$kc, $n + 1, $k]] as [$c, $num, $veh])
                $ex("INSERT INTO albmc (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_fecf, alb_tip, alb_veh, alb_ref, alb_dto, alb_des, alb_iva1, alb_tiva1) VALUES (?,?,?,?,?,?,?, 'F', ?, ?, 0, 0, 0, 0)", [$any, $c, $num, $S, $prov, $fec, $fec, $veh, $ref]);
            $ex('INSERT INTO fabricacio (`any`, fab_clave, cons_clave, ref, for_des, hora, acabat, creat) VALUES (?,?,?,?,?,?,?,?)', [$any, $k, $kc, $ref, 'PREPARADO EN TIENDA', date('G:i'), $ara, $ara]);
        } else $ex('UPDATE fabricacio SET acabat = ? WHERE `any` = ? AND fab_clave = ?', [$ara, $any, $k]);
        // les línies, senceres
        foreach ([[$k, $prod, null, 1], [$kc, $mat, $alm, -1]] as [$c, $ls, $m, $sig]) {
            $ex('DELETE FROM albml WHERE `any` = ? AND lin_clave = ?', [$any, $c]); $i = 0; $tot = 0.0;
            foreach ($ls as $l) { $can = $sig * $l['can']; $imp = round($can * $l['pre'], 2); $tot += $imp;
                $ex('INSERT INTO albml (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm) VALUES (?,?,?,?,?,?,?,?,?,0,0,?,?,?,?,?)',
                    [$any, $c, ++$i, $S, (int)substr($c, 1), $l['a'], mb_substr($l['d'], 0, 35), $can, $l['pre'], $imp, $fec, $prov, $l['gru'], $m]); }
            $tot = round($tot, 2); $ex('UPDATE albmc SET alb_bru1 = ?, alb_bim1 = ?, alb_pts = ? WHERE `any` = ? AND alb_clave = ?', [$tot, $tot, $tot, $any, $c]);
        }
        }
        // l'estoc de la Caixa (t80alm, amb Control stock): només la diferència amb el que ja s'hi havia restat avui
        require_once __DIR__ . '/ajustes.php'; $vell = json_decode((string)$fd['mat'], true) ?: []; $nou = !empty(ajustes()['stock']) ? array_map(fn($m) => $m['can'], $mat) : $vell;
        $ex('UPDATE fab_dia SET fab_clave = ?, cons_clave = ?, mat = ? WHERE tie = ? AND data = ?', [$k ?: null, $kc ?: null, json_encode((object)$nou), $tie, $fec]);
        $pd->commit();
    } catch (Throwable $e) { if ($pd->inTransaction()) $pd->rollBack(); throw $e; }
    require_once __DIR__ . '/magatzem.php';   // 5.77: art_equiv, com la venda: si la matèria té «Codi Equiv. Stock», baixa l'article que porta l'estoc
    foreach ($nou + $vell as $a => $x) { $d = round((float)($nou[$a] ?? 0) - (float)($vell[$a] ?? 0), 4);
        if ($d != 0.0) ex('UPDATE ' . tcom('t80alm') . ' SET tpv_can = COALESCE(tpv_can, 0) - ? WHERE tpv_art = ?', [$d, art_equiv((int)$a)[0]]); }
}
