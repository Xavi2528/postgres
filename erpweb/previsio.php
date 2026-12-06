<?php
// 2.325 (02/12/2026, l'usuari): PREVISIÓ DE PA que proposa el programa, per botiga i dia:
//   «mirarà cada dia de la setmana, per exemple el dilluns, quina és la mitjana venuda els sis últims mesos els dilluns (és el mínim que
//    s'ha de demanar), quant ha venut l'últim dilluns, quina és la mitjana de devolucions dels últims 4 dilluns, i què proposa el programa»;
//   «la mitjana és la mínima, que proposi un 5 % més arrodonint»; l'última columna surt amb la proposta: OK, o es modifica la quantitat,
//   i es crea la previsió amb un DOCUMENT DE PREVISIÓ (en vermell). Després es copiarà a comanda → albarà → factura i quedaran enllaçats.
//   VENDA = tiquets (t21lin, només línies amb import) · DEVOLUCIONS = albarans de devolució de la botiga (t73albl, tpv_cli = -1), com vendev_imp.php.
//   Els dies que compten són els que la botiga té tiquets (t21cab): un dilluns tancat no fa baixar la mitjana.
//   Document: prvcab / prvlin (taules noves, una previsió per botiga + dia + viatge). prvcab.com_key = la comanda on s'ha passat (més endavant).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/comanda.php';   // 2.509: fer comanda o albarà (inclou inc/albara.php)
require __DIR__ . '/inc/envas.php';   // 2.358: articles de pes → peces (fitxa › Pes) i llaunes (envàs per defecte)
$api = isset($_GET['f']);
require_login($api);

const PRV_MESOS = 6, PRV_DEV = 4, PRV_MES = 1.05;   // 6 mesos de mitjana, 4 dies de devolucions, +5 %

function prv_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex("CREATE TABLE IF NOT EXISTS prvcab (id INT AUTO_INCREMENT PRIMARY KEY, tienda SMALLINT NOT NULL, data DATE NOT NULL, via SMALLINT NOT NULL DEFAULT 1,
        creat DATETIME NULL, usuari VARCHAR(40) NULL, com_key VARCHAR(30) NULL, UNIQUE KEY prv_dia (tienda, data, via)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    ex("CREATE TABLE IF NOT EXISTS prvlin (cab INT NOT NULL, num INT NOT NULL, art INT NOT NULL, des VARCHAR(40) NULL, mitj DOUBLE NULL, ult DOUBLE NULL,
        dev DOUBLE NULL, prop DOUBLE NULL, can DOUBLE NULL, prep TINYINT NOT NULL DEFAULT 0, PRIMARY KEY (cab, num)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // 2.328 (l'usuari: «falta un botó al costat per seleccionar i posar-lo en verd conforme es prepara»)
    try { q1('SELECT prep FROM prvlin LIMIT 1'); } catch (Throwable $e) { ex('ALTER TABLE prvlin ADD prep TINYINT NOT NULL DEFAULT 0'); }
    try { q1('SELECT enc FROM prvlin LIMIT 1'); } catch (Throwable $e) { ex('ALTER TABLE prvlin ADD enc DOUBLE NULL'); }   // 2.330 encàrrecs manuals
    // 2.331: tipus de previsió (P producció per dia · R revenda per setmana); una de cada per botiga + dia + viatge
    try { q1('SELECT tip FROM prvcab LIMIT 1'); } catch (Throwable $e) {
        ex("ALTER TABLE prvcab ADD tip CHAR(1) NOT NULL DEFAULT 'P'");
        try { ex('ALTER TABLE prvcab DROP INDEX prv_dia'); } catch (Throwable $e2) {}
        ex('ALTER TABLE prvcab ADD UNIQUE KEY prv_dia (tienda, data, via, tip)');
    }
}

/** 2.509: comanda de venda (comcab / comlin, les mateixes columnes que l'albarà) des de la previsió. Dins d'una transacció. Torna la clau. */
function prv_com_crear(int $any, string $serie, int $cli, string $fec, string $via, array $ls, ?int $pago, string $ref): string {
    $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM comcab WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1);
    $k = $serie . $num;
    ex("INSERT INTO comcab (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_via, alb_abo, alb_pago, alb_dto, alb_pts, alb_ref, com_ori) VALUES (?,?,?,?,?,?, 'T', ?, ?, ?, 0, 0, ?, 'O')",
       [$any, $k, $num, $serie, $cli, $fec, $via, $fec, $pago, $ref]);
    $linies = []; $n = 0;
    foreach ($ls as $l) {
        $imp = alb_import_linia((float)$l['can'], 0, (float)$l['pre'], (float)$l['dto']); $linies[] = ['lin_iva' => (float)$l['iva'], 'lin_imp' => $imp];
        ex("INSERT INTO comlin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_pre, lin_iva, lin_dto, lin_imp, lin_imp1, lin_fec, lin_cli, lin_gru1, lin_via, lin_abo, lin_artp, lin_alm, lin_cfab, lin_mod, lin_car, lin_env, lin_enc, lin_st)
            VALUES (?,?,?,?,?,?,?,?,?,0,?,?,?,?,?,?,?,?,?,?,?,?, NULL, 1, 'N','N','N', 1)",
           [$any, $k, ++$n, $serie, $num, $l['art'], mb_substr((string)$l['des'], 0, 35), (float)$l['can'], (float)$l['can'], (float)$l['pre'], (float)$l['iva'], (float)$l['dto'], $imp, $imp,
            $fec, $cli, $l['gru'] ?? null, $via, $fec, $l['art'], ($l['alm'] ?? null) ?: 1]);
    }
    $t = alb_totals($linies, 'T', 0.0); $set = []; $vals = []; foreach ($t as $c => $v) { $set[] = "`$c` = ?"; $vals[] = $v; }
    ex('UPDATE comcab SET ' . implode(', ', $set) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vals, [$any, $k]));
    return $k;
}

/** Botigues [codi => nom]. */
function prv_botigues(): array {
    $o = [];
    try { foreach (q('SELECT em_cod, em_nom FROM t49ten WHERE em_cod > 0 ORDER BY em_cod') as $r) $o[(int)$r['em_cod']] = trim((string)$r['em_nom']) ?: t('Botiga') . ' ' . (int)$r['em_cod']; }
    catch (Throwable $e) { error_log('erpweb previsio: ' . $e->getMessage()); }
    return $o;
}

/** 2.509 (l'usuari: «a comparativa caixa posa els camps per a la proposta, seran mesos, tres quantitats; si està plena, a la proposta fa la mitjana;
 *  si la segona està plena, una segona columna, i la tercera el mateix»): Empresa › Caixa › Proposta de previsió (em_prv1..3). [m1, m2?, m3?] */
function prv_mesos(): array {
    $o = [PRV_MESOS];
    try {
        $r = q1('SELECT em_prv1, em_prv2, em_prv3 FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')]);
        if ($r) { $o = [(int)$r['em_prv1'] > 0 ? min(36, (int)$r['em_prv1']) : PRV_MESOS]; foreach (['em_prv2', 'em_prv3'] as $k) if ((int)$r[$k] > 0) $o[] = min(36, (int)$r[$k]); }
    } catch (Throwable $e) {}
    return $o;
}

/** El càlcul: per article, mitjana dels N mesos aquell dia de la setmana (i les columnes 2 i 3), l'últim, devolucions dels 4 últims i la proposta. */
function prv_calcul(int $tda, string $dia, string $gru, string $tip = 'P'): array {
    $M = prv_mesos(); $ini = array_map(fn($m) => date('Y-m-d', strtotime($dia . ' -' . $m . ' months')), $M);   // inici de cada columna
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
        foreach ($ini as $i => $d) $nn[$i] = (int)(q1('SELECT COUNT(DISTINCT YEARWEEK(tpv_fec, 3)) n FROM t21cab WHERE tienda = ? AND `any` BETWEEN ? AND ? AND tpv_fec BETWEEN ? AND ?', [$tda, (int)substr($d, 0, 4), $y2, $d, $fin])['n'] ?? 0);
        $n = $nn[0]; $nMax = max($nn);
        $u1 = date('Y-m-d', strtotime($dia . ' -7 days')); $v1 = date('Y-m-d', strtotime($dia . ' -' . (7 * PRV_DEV) . ' days'));
        $ult = $nMax ? $u1 : null; $ndev = PRV_DEV;
        if ($nMax) {
            foreach (q("SELECT tpv_art a, MAX(tpv_des) d$cq, SUM(CASE WHEN tpv_fec >= ? THEN COALESCE(tpv_can,0) ELSE 0 END) u, MAX(ABS(COALESCE(tpv_can,0) - ROUND(COALESCE(tpv_can,0))) > 0.0001) dc FROM t21lin
                        WHERE tienda = ? AND `any` BETWEEN ? AND ? AND tpv_fec BETWEEN ? AND ? AND COALESCE(tpv_imp,0) <> 0 AND COALESCE(tpv_art,0) > 0 GROUP BY tpv_art",
                        array_merge($pq, [$u1, $tda, $y1, $y2, $des, $fin])) as $r) $src[(int)$r['a']] = $fila($r);
            foreach (q('SELECT tpv_art a, MAX(tpv_des) d, SUM(COALESCE(tpv_can,0)) q FROM t73albl WHERE tienda = ? AND tpv_cli = -1 AND tpv_fec BETWEEN ? AND ? AND COALESCE(tpv_art,0) > 0 GROUP BY tpv_art',
                        [$tda, $v1, $fin]) as $r) { $src[(int)$r['a']] ??= ['d' => (string)$r['d'], 'q' => 0.0, 'u' => 0.0, 'v' => 0.0]; $src[(int)$r['a']]['v'] = abs((float)$r['q']); }
        }
        $eDes = $dia; $eFin = date('Y-m-d', strtotime($dia . ' +6 days'));
    } else {
        $w = (int)date('w', strtotime($dia)) + 1;                          // DAYOFWEEK de MySQL: 1 = diumenge
        $dies = array_column(q('SELECT DISTINCT tpv_fec d FROM t21cab WHERE tienda = ? AND `any` BETWEEN ? AND ? AND tpv_fec BETWEEN ? AND ? AND DAYOFWEEK(tpv_fec) = ? ORDER BY 1 DESC',
                              [$tda, $y1, $y2, $des, $fin, $w]), 'd');
        foreach ($ini as $i => $d) $nn[$i] = count(array_filter($dies, fn($x) => (string)$x >= $d));   // dies amb tiquets de cada columna
        $n = $nn[0]; $ult = $dies[0] ?? null; $dev4 = array_slice($dies, 0, PRV_DEV); $ndev = count($dev4);
        // sumes per l'article venut: q = total dels dies (q2, q3 les altres columnes), u = l'últim dia, v = devolucions dels 4 últims
        if ($dies) {
            foreach (q("SELECT tpv_art a, MAX(tpv_des) d$cq, SUM(CASE WHEN tpv_fec = ? THEN COALESCE(tpv_can,0) ELSE 0 END) u, MAX(ABS(COALESCE(tpv_can,0) - ROUND(COALESCE(tpv_can,0))) > 0.0001) dc FROM t21lin
                        WHERE tienda = ? AND `any` BETWEEN ? AND ? AND tpv_fec BETWEEN ? AND ? AND DAYOFWEEK(tpv_fec) = ? AND COALESCE(tpv_imp,0) <> 0 AND COALESCE(tpv_art,0) > 0 GROUP BY tpv_art",
                        array_merge($pq, [$ult, $tda, $y1, $y2, $des, $fin, $w])) as $r) $src[(int)$r['a']] = $fila($r);
            $ph = implode(',', array_fill(0, count($dev4), '?'));
            foreach (q("SELECT tpv_art a, MAX(tpv_des) d, SUM(COALESCE(tpv_can,0)) q FROM t73albl WHERE tienda = ? AND tpv_cli = -1 AND tpv_fec IN ($ph) AND COALESCE(tpv_art,0) > 0 GROUP BY tpv_art",
                        array_merge([$tda], $dev4)) as $r) { $src[(int)$r['a']] ??= ['d' => (string)$r['d'], 'q' => 0.0, 'u' => 0.0, 'v' => 0.0]; $src[(int)$r['a']]['v'] = abs((float)$r['q']); }
        }
        $eDes = $eFin = $dia;
    }
    // 2.330 (l'usuari: «si hi ha articles encarregats manuals s'ha de posar una columna nova i sumar a la proposta»):
    // encàrrecs MANUALS (no de plantilla: tpv_dia <> 'SI') de la botiga per a aquell dia (revenda: la setmana)
    try {
        foreach (q("SELECT l.tpv_art a, MAX(l.tpv_des) d, SUM(COALESCE(l.tpv_can,0)) q FROM t71enc e JOIN t71encl l ON l.tienda = e.tienda AND l.`any` = e.`any` AND l.tpv_doc = e.tpv_doc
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
        $llegeix = function (array $cods) use (&$info) {
            $cods = array_values(array_diff(array_unique($cods), array_keys($info))); if (!$cods) return;
            foreach (q('SELECT a.art_cod, a.art_codp, a.art_des, a.art_gru, a.art_std, a.art_pes, m.g_des med FROM articles a LEFT JOIN gmed m ON m.g_cod = a.art_med WHERE a.art_cod IN ('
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
            if (!$x['uni']) { try { $pc = art_peces((int)$x['a']); if ($pc) { $x['pw'] = $pc['pw']; $x['en'] = $pc['en']; $x['ec'] = $pc['ec']; } } catch (Throwable $e) {} }
            unset($x['q'], $x['uni']);
        }
        unset($x);
    }
    ksort($art);
    return ['dies' => $n, 'ult' => $ult, 'tip' => $tip, 'mes' => $M, 'l' => array_values($art)];
}

/** Botiga, dia, viatge i tipus (P producció · R revenda) d'una petició; surt amb error si falta la botiga o el dia. */
function prv_clau(array $in): array {
    $tda = (int)($in['tienda'] ?? 0); $dia = (string)($in['data'] ?? ''); $via = max(1, (int)($in['via'] ?? 1)); $tip = ($in['tip'] ?? '') === 'R' ? 'R' : 'P';
    if ($tda <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dia)) json_out(['error' => t('Tria la botiga i el dia.')]);
    return [$tda, $dia, $via, $tip];
}
function prv_doc(array $k, string $cols = 'id, com_key'): ?array {
    return q1("SELECT $cols FROM prvcab WHERE tienda = ? AND data = ? AND via = ? AND tip = ?", $k);
}

if ($api) {
    try {
        prv_taules();
        $f = (string)$_GET['f'];
        if ($f === 'calc') {
            $k = prv_clau($_GET);
            $r = prv_calcul($k[0], $k[1], trim((string)($_GET['gru'] ?? '')), $k[3]);
            $doc = prv_doc($k, 'id, creat, usuari, com_key');
            if ($doc) {                                                 // ja hi ha previsió: les quantitats desades
                $desat = []; foreach (q('SELECT art, des, can, prep FROM prvlin WHERE cab = ? ORDER BY num', [(int)$doc['id']]) as $l) $desat[(int)$l['art']] = $l;
                foreach ($r['l'] as &$x) if (isset($desat[$x['a']])) { $x['c'] = (float)$desat[$x['a']]['can']; $x['ok'] = (int)$desat[$x['a']]['prep']; unset($desat[$x['a']]); }
                unset($x);
                foreach ($desat as $a => $l) $r['l'][] = ['a' => $a, 'd' => trim((string)$l['des']), 'm' => 0, 'u' => 0, 'v' => 0, 'e' => 0, 'p' => 0, 'c' => (float)$l['can'], 'ok' => (int)$l['prep']];
                $doc['creat'] = date('d/m/Y H:i', strtotime((string)$doc['creat']));
            }
            $r['doc'] = $doc; $r['ok'] = 1;
            json_out($r);
        }
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        if ($f === 'desar' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            csrf_check();
            $k = prv_clau($in); [$tda, $dia, $via, $tip] = $k;
            $ls = array_values(array_filter((array)($in['l'] ?? []), fn($l) => (int)($l['a'] ?? 0) > 0 && (float)($l['c'] ?? 0) > 0));
            if (!$ls) json_out(['error' => t('Cap article amb quantitat.')]);
            $doc = prv_doc($k);
            if ($doc && trim((string)$doc['com_key']) !== '') json_out(['error' => t('Aquesta previsió ja està passada a comanda: no es pot canviar.')]);
            db()->beginTransaction();
            if ($doc) { $id = (int)$doc['id']; ex('DELETE FROM prvlin WHERE cab = ?', [$id]); ex('UPDATE prvcab SET creat = NOW(), usuari = ? WHERE id = ?', [(string)($_SESSION['usuari'] ?? ''), $id]); }
            else { ex('INSERT INTO prvcab (tienda, data, via, tip, creat, usuari) VALUES (?, ?, ?, ?, NOW(), ?)', [$tda, $dia, $via, $tip, (string)($_SESSION['usuari'] ?? '')]); $id = (int)db()->lastInsertId(); }
            $n = 0;
            foreach ($ls as $l) ex('INSERT INTO prvlin (cab, num, art, des, mitj, ult, dev, enc, prop, can, prep) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$id, ++$n, (int)$l['a'], mb_substr(trim((string)($l['d'] ?? '')), 0, 40), (float)($l['m'] ?? 0), (float)($l['u'] ?? 0), (float)($l['v'] ?? 0), (float)($l['e'] ?? 0), (float)($l['p'] ?? 0), (float)$l['c'], empty($l['ok']) ? 0 : 1]);
            db()->commit();
            registre('Previsió', "botiga $tda, $dia, viatge $via, " . ($tip === 'R' ? 'revenda' : 'producció') . ", $n línies");
            json_out(['ok' => 1, 'id' => $id]);
        }
        if ($f === 'prep' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {          // marcar / desmarcar una línia com a preparada
            csrf_check();
            $doc = prv_doc(prv_clau($in), 'id');
            if (!$doc) json_out(['ok' => 1, 'local' => 1]);
            ex('UPDATE prvlin SET prep = ? WHERE cab = ? AND art = ?', [empty($in['ok']) ? 0 : 1, (int)$doc['id'], (int)($in['a'] ?? 0)]);
            json_out(['ok' => 1]);
        }
        if ($f === 'treure' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            csrf_check();
            $k = prv_clau($in); $doc = prv_doc($k);
            if (!$doc) json_out(['error' => t('No hi ha previsió.')]);
            if (trim((string)$doc['com_key']) !== '') json_out(['error' => t('Aquesta previsió ja està passada a comanda: no es pot canviar.')]);
            ex('DELETE FROM prvlin WHERE cab = ?', [(int)$doc['id']]); ex('DELETE FROM prvcab WHERE id = ?', [(int)$doc['id']]);
            registre('Previsió esborrada', 'botiga ' . $k[0] . ', ' . $k[1] . ', viatge ' . $k[2]);
            json_out(['ok' => 1]);
        }
        // 2.509 (l'usuari: «fa la proposta i després ens deixa modificar el que vulguem; després tindrem fer comandes o albarans»):
        // la previsió desada passa a una COMANDA (comcab) o a un ALBARÀ (albcab) al client de la botiga (Botigues › Equiv. Client, sèrie de la botiga),
        // amb els preus de la seva tarifa. prvcab.com_key = «comanda A-12» / «albarà A-12»: després ja no es pot canviar.
        if ($f === 'fer' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            csrf_check();
            $k = prv_clau($in); [$tda, $dia, $via, $tip] = $k; $esAlb = ($in['doc'] ?? '') === 'A';
            $doc = prv_doc($k); if (!$doc) json_out(['error' => t('Primer fes OK per crear la previsió.')]);
            if (trim((string)$doc['com_key']) !== '') json_out(['error' => t('Aquesta previsió ja està passada a') . ' ' . $doc['com_key'] . '.']);
            $bot = q1('SELECT em_cli, em_ser FROM t49ten WHERE em_cod = ?', [$tda]); $cli = (int)($bot['em_cli'] ?? 0);
            if ($cli < 1) json_out(['error' => t("Aquesta botiga no té client per fer-li albarans: posa'l a Botigues Caixa > Botigues (Equiv. Client).")]);
            $cc = q1('SELECT cli_for FROM clients WHERE cli_cod = ?', [$cli]); if (!$cc) json_out(['error' => t('El client de la botiga no existeix.') . " ($cli)"]);
            $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($bot['em_ser'] ?? ''))) ?: 'A';
            $ls = []; $salt = [];
            foreach (q('SELECT art, des, can FROM prvlin WHERE cab = ? AND can > 0 ORDER BY num', [(int)$doc['id']]) as $l) {
                $a = alb_preu_article((int)$l['art'], $cli); if (!$a) { $salt[] = trim((string)$l['des']); continue; }
                $ls[] = ['art' => $a['cod'], 'des' => $a['des'], 'can' => (float)$l['can'], 'dev' => 0, 'pre' => $a['pre'], 'dto' => $a['dto'], 'iva' => $a['iva'], 'gru' => $a['gru'], 'alm' => $a['alm']];
            }
            if (!$ls) json_out(['error' => t('Cap article amb quantitat.')]);
            if (!$esAlb) comanda_taula();                                   // fora de la transacció
            $any = (int)substr($dia, 0, 4); $pago = (int)($cc['cli_for'] ?? 0) ?: null; $ref = mb_substr('PREVISIÓ ' . date('d/m/Y', strtotime($dia)) . ($tip === 'R' ? ' REVENDA' : ''), 0, 40);
            db()->beginTransaction();
            if ($esAlb) { $kd = alb_crear($any, $serie, $cli, $dia, (string)$via, $ls, $pago); ex('UPDATE albcab SET alb_ref = ? WHERE `any` = ? AND alb_clave = ?', [$ref, $any, $kd]); }
            else $kd = prv_com_crear($any, $serie, $cli, $dia, (string)$via, $ls, $pago, $ref);
            $nd = ($esAlb ? t('albarà') : t('comanda')) . ' ' . $serie . '-' . substr($kd, strlen($serie));
            ex('UPDATE prvcab SET com_key = ? WHERE id = ?', [mb_substr($nd, 0, 30), (int)$doc['id']]);
            db()->commit();
            registre('Previsió', "botiga $tda, $dia, viatge $via → $nd");
            json_out(['ok' => 1, 'doc' => $nd, 'salt' => $salt]);
        }
        json_out(['error' => 'f?']);
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('erpweb previsio: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()]);
    }
}

$bots = prv_botigues();
$grups = f_opciones('gart');
$DIES = array_map('t', ['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte']);
$TX = ['dies' => $DIES, 'cap' => t('No hi ha vendes aquest dia de la setmana els últims 6 mesos.'), 'nou' => t('Proposta nova: encara no hi ha previsió. Revisa les quantitats i fes OK.'),
       'doc' => t('PREVISIÓ CREADA'), 'per' => t('per'), 'com' => t('passada a'), 'desat' => t('Previsió desada.'), 'treta' => t('Previsió esborrada.'),
       'segur' => t('Esborrar aquesta previsió?'), 'setm' => t('setmanes'), 'cap_r' => t('No hi ha vendes d\'articles de revenda els últims 6 mesos.'),
       'hP' => [t('Mitjana 6 mesos'), t('Devol. 4 dies')], 'hR' => [t('Mitjana setmanal 6 mesos'), t('Devol. 4 setmanes (per setmana)')], 'ultset' => t('Última setmana'), 'qvia' => t('Quin viatge?'), 'prep' => t('Preparat: la línia es posa en verd'), 'basat' => t('dies'), 'ultim' => t('últim'), 'llau' => t('llaunes'),
       'mitj' => t('Mitjana'), 'mitjs' => t('Mitjana setmanal'), 'mesos' => t('mesos'), 'qC' => t('Fer la COMANDA de la botiga amb aquestes quantitats?'), 'qA' => t("Fer l'ALBARÀ de la botiga amb aquestes quantitats?"),
       'fet' => t('Fet:'), 'salt' => t("No són articles de l'Oficina (no hi són):")];
head('Previsió');
finestra('Previsió', 'tresoreria', [['refrescar', 'Refrescar', 'id:pref'], '|', ['inf', 'INF', 'id:pinfb'], ['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.prv{display:flex;flex-direction:column;gap:8px;flex:1;min-height:0}
.prv .bar{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.prv .bar label{display:flex;align-items:center;gap:4px;font-weight:600}
.prv .bar select,.prv .bar input{font-size:15px;padding:3px 6px}
.prv .bar button{font-size:15px;padding:4px 12px;cursor:pointer;color:#000}
.prv .wd{font-size:17px;font-weight:700;color:#1d3f73;min-width:7em}
.prv .tips button{font-size:16px;font-weight:700;padding:5px 14px;border:1px solid #9fb3d6;background:#fff;border-radius:4px;cursor:pointer;color:#000}
.prv .tips button.on{background:#cfe0f7;border-color:#1d56a5}
#dvia .vs{display:flex;flex-wrap:wrap;gap:8px;padding:10px}#dvia .vs button{font-size:20px;font-weight:700;min-width:3em;padding:10px;cursor:pointer;color:#000;background:#eef3fb;border:1px solid #1d56a5;border-radius:6px}#dvia .vs button.on{background:#c8e6c9;border-color:#2e7d32}
.prv .est{padding:6px 10px;border-radius:4px;font-weight:600;background:#eef3fb;border:1px solid #9fb3d6}
.prv .est.doc{background:#fde8e8;border-color:#c62828;color:#b71c1c}
.prv .taula{flex:1;min-height:0;overflow:auto;border:1px solid #9fb3d6;background:#fff;align-self:flex-start;max-width:100%}
/* 2.327 (l'usuari: «més ajustada i més gran els noms, els números al costat del nom; codi 6 dígits, nom 40, els números 4 dígits») */
.prv table{width:auto;border-collapse:collapse;table-layout:fixed;font-size:17px}
.prv col.c{width:7ch}.prv col.d{width:41ch}.prv col.x{width:8ch}.prv col.p{width:8ch}
.prv th{position:sticky;top:0;background:#e3ebf7;text-align:left;padding:4px 5px;font-size:13px;line-height:1.15;border-bottom:1px solid #9fb3d6;white-space:normal;vertical-align:bottom}
.prv td{padding:2px 5px;border-bottom:1px dotted #ddd;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.prv .n{text-align:right;font-variant-numeric:tabular-nums}
.prv td.mi{font-weight:700}.prv td.enc{color:#6a1b9a;font-weight:700}
.prv col.b{width:6ch}
.prv th.m2,.prv th.m3{width:8ch}.prv table:not(.amb2) .m2,.prv table:not(.amb3) .m3{display:none}.prv td.m2,.prv td.m3{color:#555}   /* 2.509: columnes 2 i 3 de mesos */
.prv .acc .fer{background:#fff3c4;border:1px solid #b8860b;font-weight:700;font-size:16px;padding:6px 14px;cursor:pointer;color:#000}
.prv button.pb{font-size:17px;width:2.2em;padding:1px 0;border:1px solid #9fb3d6;background:#fff;border-radius:4px;cursor:pointer;color:#000}
.prv tr.fet td{background:#c8e6c9}.prv tr.fet button.pb{background:#66bb6a;border-color:#2e7d32}
.prv input.q{width:5.5ch;box-sizing:content-box;text-align:right;font-size:17px;font-weight:700;padding:1px 3px}
.prv input.q.mod{background:#fff6c2}
.prv small.pz{display:block;font-size:12px;color:#000;white-space:nowrap;text-align:right}
.prv.doc input.q{color:#b71c1c;border-color:#c62828}
.prv tfoot td{font-weight:700;border-top:2px solid #1d56a5}
.prv .acc{display:flex;gap:8px;align-items:center}
.prv .acc .ok{background:#c8e6c9;border:1px solid #2e7d32;font-weight:700;font-size:16px;padding:6px 18px;cursor:pointer;color:#000}
.prv .acc .del{background:#fff;border:1px solid #c62828;padding:6px 12px;cursor:pointer;color:#000}
#pinf{display:none;background:#fffbe6;border:1px solid #e0c96a;padding:8px 12px;border-radius:4px}
#pinf.on{display:block}
</style>
<div class="prv" id="prv" data-tx="<?= h(json_encode($TX, JSON_UNESCAPED_UNICODE)) ?>" data-csrf="<?= h(csrf()) ?>">
 <div id="pinf">
  <p><b><?= h(t('Previsió')) ?></b>: <?= h(t('tria la botiga i el dia. Per a cada article, el programa mira el mateix dia de la setmana (per exemple, els dilluns):')) ?></p>
  <ul>
   <li><b><?= h(t('Mitjana 6 mesos')) ?></b>: <?= h(t('el que s\'ha venut de mitjana aquell dia de la setmana els últims 6 mesos. És el mínim que s\'ha de demanar.')) ?></li>
   <li><b><?= h(t('Últim')) ?></b>: <?= h(t('el que es va vendre l\'últim dia igual.')) ?></li>
   <li><b><?= h(t('Devol. 4 dies')) ?></b>: <?= h(t('la mitjana de devolucions dels 4 últims dies iguals.')) ?></li>
   <li><b><?= h(t('Encàrrecs manuals')) ?></b>: <?= h(t('el que hi ha encarregat a mà (no de plantilla) per a aquell dia. Se suma a la proposta.')) ?></li>
   <li><b><?= h(t('Proposta')) ?></b>: <?= h(t('la mitjana + 5 %, arrodonida amunt. Es pot canviar (surt en groc).')) ?></li>
  </ul>
  <p><?= h(t('Només surten els articles marcats amb «Article de Producció» a la fitxa de l\'article.')) ?></p>
  <p><b>🛒 <?= h(t('Revenda (per setmana)')) ?></b>: <?= h(t('els articles sense «Article de Producció». Mira tota la setmana: mitjana setmanal dels 6 mesos, l\'última setmana, devolucions de les 4 últimes setmanes i els encàrrecs manuals dels 7 dies que comencen el dia triat.')) ?></p>
  <p><?= h(t('En fer OK es demana el viatge.')) ?></p>
  <p><?= h(t('Cada article venut se suma al seu «Equiv. Producció» (fitxa de l\'article). La mitjana és el total venut partit pels dies; només els articles de pes (casella «Pes» de la fitxa) porten decimals.')) ?></p>
  <p><?= h(t('Amb OK es crea el document de previsió (en vermell). Després, amb «Fer comanda» o «Fer albarà», passa a una comanda o a un albarà del client de la botiga (Botigues › Equiv. Client), amb el que s\'hagi modificat; ja no es pot canviar.')) ?></p>
  <p><?= h(t('Els mesos de les columnes de mitjana es posen a Empresa › Caixa › Proposta de previsió (fins a 3 columnes).')) ?></p>
 </div>
 <div class="bar tips" id="ptip"><button type="button" data-tip="P" class="on">🍞 <?= h(t('Producció (per dia)')) ?></button><button type="button" data-tip="R">🛒 <?= h(t('Revenda (per setmana)')) ?></button></div>
 <div class="bar">
  <label><?= h(t('Botiga')) ?> <select id="pbot"><?php foreach ($bots as $k => $n) echo '<option value="' . $k . '">' . h($k . ' · ' . $n) . '</option>'; ?></select></label>
  <button type="button" id="pant">◀</button><input type="date" id="pdia" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"><button type="button" id="pseg">▶</button>
  <span class="wd" id="pwd"></span>
  <label><?= h(t('Viatge')) ?> <input type="number" id="pvia" value="1" min="1" max="9" style="width:4em"></label>
  <label><?= h(t('Grup Article')) ?> <select id="pgru"><option value=""><?= h(t('Tots')) ?></option><?php foreach ($grups as $k => $v) echo '<option value="' . h((string)$k) . '">' . h($k . ' - ' . $v) . '</option>'; ?></select></label>
 </div>
 <div class="est" id="pest"></div>
 <div class="taula"><table id="ptau"><colgroup><col class="c"><col class="d"><col class="x"><col class="x"><col class="x"><col class="x"><col class="p"><col class="b"></colgroup><thead><tr><th class="n"><?= h(t('Art.')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n" id="thm"><?= h(t('Mitjana 6 mesos')) ?></th><th class="n m2" id="thm2"></th><th class="n m3" id="thm3"></th>
   <th class="n" id="thult"><?= h(t('Últim')) ?></th><th class="n" id="thv"><?= h(t('Devol. 4 dies')) ?></th><th class="n"><?= h(t('Encàrrecs manuals')) ?></th><th class="n"><?= h(t('Proposta')) ?></th><th><?= h(t('Preparat')) ?></th></tr></thead>
   <tbody id="pcos"></tbody><tfoot><tr><td></td><td><?= h(t('Total')) ?></td><td class="n" id="tm"></td><td class="n m2" id="tm2"></td><td class="n m3" id="tm3"></td><td class="n" id="tu"></td><td class="n" id="tv"></td><td class="n" id="te"></td><td class="n" id="tc"></td><td class="n" id="tp"></td></tr></tfoot></table></div>
 <div class="acc"><button type="button" class="ok" id="pok">✔ OK · <?= h(t('Crear la previsió')) ?></button><button type="button" class="fer" id="pcom" hidden>📋 <?= h(t('Fer comanda')) ?></button><button type="button" class="fer" id="palb" hidden>📄 <?= h(t('Fer albarà')) ?></button><button type="button" class="del" id="pdel" hidden>🗑 <?= h(t('Esborrar la previsió')) ?></button>
  <span class="err" id="perr" role="status"></span></div>
 <dialog id="dvia"><div class="dcap"><h3><?= h(t('Quin viatge?')) ?></h3></div><div class="vs" id="lvia"></div><div class="vs"><button type="button" id="cvia" style="font-size:15px;background:#fff">✖ <?= h(t('Cancel·lar')) ?></button></div></dialog>
</div>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, P = $('prv'), TX = JSON.parse(P.dataset.tx), dades = null, req = 0, tip = 'P';
  // 2.331: botiga, dia, viatge i tipus (P producció per dia · R revenda per setmana)
  var clau = function () { return {tienda: +$('pbot').value, data: $('pdia').value, via: +$('pvia').value || 1, tip: tip}; };
  var nq = function (v) { v = +v || 0; return v ? v.toLocaleString('es-ES', {maximumFractionDigits: 2}) : ''; };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  var dia = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
  var fd = function (s) { return s ? s.substr(8, 2) + '/' + s.substr(5, 2) : ''; };
  try { var s = JSON.parse(localStorage.getItem('erp_prv') || '{}'); if (s.b && $('pbot').querySelector('option[value="' + s.b + '"]')) $('pbot').value = s.b; if (s.g !== undefined) $('pgru').value = s.g; if (s.t === 'R') tip = 'R'; } catch (e) {}
  function wd() { var x = new Date($('pdia').value + 'T12:00:00'); $('pwd').textContent = isNaN(x) ? '' : TX.dies[x.getDay()]; }
  function carrega() {
    wd(); $('perr').textContent = '';
    try { localStorage.setItem('erp_prv', JSON.stringify({b: $('pbot').value, g: $('pgru').value, t: tip}));
    document.querySelectorAll('#ptip button').forEach(function (b) { b.classList.toggle('on', b.dataset.tip === tip); });
    var hh = tip === 'R' ? TX.hR : TX.hP; $('thm').textContent = hh[0]; $('thv').textContent = hh[1]; } catch (e) {}
    var n = ++req;
    fetch('previsio.php?f=calc&tienda=' + $('pbot').value + '&data=' + $('pdia').value + '&via=' + ($('pvia').value || 1) + '&tip=' + tip + '&gru=' + encodeURIComponent($('pgru').value), {credentials: 'same-origin'})
      .then(function (r) { return r.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; }).then(function (j) {
        if (n !== req) return;
        if (j.error) { $('perr').textContent = j.error; $('pcos').innerHTML = ''; return; }
        dades = j; pinta();
      });
  }
  function pinta() {
    var d = dades, doc = d.doc, w = TX.dies[new Date($('pdia').value + 'T12:00:00').getDay()];
    P.classList.toggle('doc', !!doc); $('pdel').hidden = !doc || !!doc.com_key; $('pcom').hidden = $('palb').hidden = !doc || !!doc.com_key;
    // 2.509: columnes de mesos (Empresa › Caixa › Proposta de previsió)
    var ms = d.mes || [6], mt = function (m) { return (tip === 'R' ? TX.mitjs : TX.mitj) + ' ' + m + ' ' + TX.mesos; };
    $('ptau').classList.toggle('amb2', ms.length > 1); $('ptau').classList.toggle('amb3', ms.length > 2);
    $('thm').textContent = mt(ms[0]); $('thm2').textContent = ms[1] ? mt(ms[1]) : ''; $('thm3').textContent = ms[2] ? mt(ms[2]) : '';
    $('pest').className = 'est' + (doc ? ' doc' : '');
    $('pest').textContent = (doc ? '🟥 ' + TX.doc + ' ' + doc.creat + (doc.usuari ? ' ' + TX.per + ' ' + doc.usuari : '') + (doc.com_key ? ' · ' + TX.com + ' ' + doc.com_key : '') : TX.nou)
      + (tip === 'R' ? '  ·  ' + d.dies + ' ' + TX.setm : '  ·  ' + w + ': ' + d.dies + ' ' + TX.basat + (d.ult ? ' (' + TX.ultim + ' ' + fd(d.ult) + ')' : ''));
    $('thult').textContent = tip === 'R' ? TX.ultset + (d.ult ? ' ' + fd(d.ult) : '') : 'Últim ' + w.toLowerCase() + (d.ult ? ' ' + fd(d.ult) : '');
    if (!d.l.length) { $('pcos').innerHTML = '<tr><td colspan="10" class="mut">' + esc(tip === 'R' ? TX.cap_r : TX.cap) + '</td></tr>'; tot(); return; }
    $('pcos').innerHTML = d.l.map(function (l, i) {
      var c = l.c !== undefined ? l.c : l.p;
      return '<tr' + (l.ok ? ' class="fet"' : '') + '><td class="n">' + l.a + '</td><td>' + esc(l.d) + '</td><td class="n mi">' + nq(l.m) + '</td><td class="n m2">' + nq(l.m2) + '</td><td class="n m3">' + nq(l.m3) + '</td><td class="n">' + nq(l.u) + '</td><td class="n">' + nq(l.v) + '</td><td class="n enc">' + nq(l.e) + '</td>'
        + '<td class="n"><input class="q' + (+c !== +l.p ? ' mod' : '') + '" data-i="' + i + '" inputmode="decimal" value="' + (+c ? String(+c).replace('.', ',') : '') + '" title="Proposta: ' + nq(l.p) + '"' + (doc && doc.com_key ? ' disabled' : '') + '>'
        + (+l.pw > 0 ? '<small class="pz" data-i="' + i + '">' + esc(peces(l, c)) + '</small>' : '') + '</td>'
        + '<td><button type="button" class="pb" data-i="' + i + '" title="' + esc(TX.prep) + '">' + (l.ok ? '✔' : '☐') + '</button></td></tr>';
    }).join('');
    tot();
  }
  function val(x) { var v = parseFloat(String(x).replace(',', '.')); return isNaN(v) ? 0 : v; }
  // 2.358 (l'usuari: «si demanem 1 kg, l'article pesa 25 grams: seran 40 unitats, i 40 unitats són 1,25 llaunes»): kg → peces → llaunes
  function peces(l, kg) { kg = val(kg); if (!(+l.pw > 0) || !(kg > 0)) return ''; var u = Math.ceil(Math.round(kg / +l.pw * 1000) / 1000);
    return '= ' + nq(u) + ' u.' + (+l.ec > 0 ? ' · ' + nq(Math.round(u / +l.ec * 100) / 100) + ' ' + (l.en || TX.llau) : ''); }
  function tot() {
    var m = 0, m2 = 0, m3 = 0, u = 0, v = 0, e = 0, c = 0; (dades ? dades.l : []).forEach(function (l) { m += +l.m; m2 += +l.m2 || 0; m3 += +l.m3 || 0; u += +l.u; v += +l.v; e += +l.e || 0; });
    $('te').textContent = nq(e);
    document.querySelectorAll('#pcos input.q').forEach(function (q) { c += val(q.value); });
    var ls = dades ? dades.l : [], fets = ls.filter(function (l) { return l.ok; }).length; $('tp').textContent = ls.length ? fets + '/' + ls.length : '';
    $('tm').textContent = nq(m); $('tm2').textContent = nq(m2); $('tm3').textContent = nq(m3); $('tu').textContent = nq(u); $('tv').textContent = nq(v); $('tc').textContent = nq(c);
  }
  $('pcos').addEventListener('input', function (e) {
    var q = e.target.closest('input.q'); if (!q) return;
    var l = dades.l[+q.dataset.i]; q.classList.toggle('mod', val(q.value) !== +l.p); tot();
    var pz = q.parentNode.querySelector('small.pz'); if (pz) pz.textContent = peces(l, q.value);
  });
  $('pcos').addEventListener('click', function (e) {                    // 2.328: preparat → la línia en verd
    var b = e.target.closest('button.pb'); if (!b) return;
    var l = dades.l[+b.dataset.i]; l.ok = l.ok ? 0 : 1;
    b.closest('tr').classList.toggle('fet', !!l.ok); b.textContent = l.ok ? '✔' : '☐'; tot();
    envia('prep', Object.assign(clau(), {a: l.a, ok: l.ok})).then(function (j) { if (j.error) $('perr').textContent = j.error; });
  });
  $('pcos').addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
    var qs = [].slice.call(document.querySelectorAll('#pcos input.q')), i = qs.indexOf(e.target); if (i < 0) return;
    e.preventDefault(); var nx = qs[i + (e.key === 'ArrowUp' ? -1 : 1)]; if (nx) { nx.focus(); nx.select(); }
  });
  function envia(f, cos) {
    return fetch('previsio.php?f=' + f, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', 'X-CSRF': P.dataset.csrf}, body: JSON.stringify(cos)})
      .then(function (r) { return r.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; });
  }
  $('pok').onclick = function () {
    if (!dades) return;
    var ls = []; document.querySelectorAll('#pcos input.q').forEach(function (q) { var l = dades.l[+q.dataset.i]; ls.push({a: l.a, d: l.d, m: l.m, u: l.u, v: l.v, e: l.e, p: l.p, c: val(q.value), ok: l.ok ? 1 : 0}); });
    // 2.331 (l'usuari: «quan generem la proposta també hauríem de demanar el viatge»)
    var lv = ''; for (var v = 1; v <= 6; v++) lv += '<button type="button" data-v="' + v + '"' + (v === (+$('pvia').value || 1) ? ' class="on"' : '') + '>' + v + '</button>';
    $('lvia').innerHTML = lv; $('dvia').showModal();
    $('lvia').onclick = function (e) {
      var b = e.target.closest('[data-v]'); if (!b) return; $('dvia').close(); $('pvia').value = b.dataset.v; desa(ls);
    };
  };
  $('cvia').onclick = function () { $('dvia').close(); };
  function desa(ls) {
    $('pok').disabled = true;
    envia('desar', Object.assign(clau(), {l: ls})).then(function (j) {
      $('pok').disabled = false;
      if (j.error) { $('perr').textContent = j.error; return; }
      carrega(); setTimeout(function () { $('perr').textContent = TX.desat; }, 300);
    });
  }
  // 2.509: la previsió (amb el que s'hagi modificat) passa a comanda o a albarà de la botiga
  function fer(tp) {
    if (!dades || !dades.doc || !confirm(tp === 'A' ? TX.qA : TX.qC)) return;
    var ls = []; document.querySelectorAll('#pcos input.q').forEach(function (q) { var l = dades.l[+q.dataset.i]; ls.push({a: l.a, d: l.d, m: l.m, u: l.u, v: l.v, e: l.e, p: l.p, c: val(q.value), ok: l.ok ? 1 : 0}); });
    $('pcom').disabled = $('palb').disabled = true;
    envia('desar', Object.assign(clau(), {l: ls})).then(function (j) {
      if (j.error) return j;
      return envia('fer', Object.assign(clau(), {doc: tp}));
    }).then(function (j) {
      $('pcom').disabled = $('palb').disabled = false;
      if (j.error) { $('perr').textContent = j.error; return; }
      carrega(); setTimeout(function () { $('perr').textContent = '✔ ' + TX.fet + ' ' + j.doc + (j.salt && j.salt.length ? ' · ' + TX.salt + ' ' + j.salt.join(', ') : ''); }, 300);
    });
  }
  $('pcom').onclick = function () { fer('C'); }; $('palb').onclick = function () { fer('A'); };
  $('pdel').onclick = function () {
    if (!confirm(TX.segur)) return;
    envia('treure', clau()).then(function (j) { if (j.error) { $('perr').textContent = j.error; return; } carrega(); });
  };
  var mou = function (n) { var x = new Date($('pdia').value + 'T12:00:00'); if (isNaN(x)) x = new Date(); x.setDate(x.getDate() + n); $('pdia').value = dia(x); carrega(); };
  $('pant').onclick = function () { mou(-1); }; $('pseg').onclick = function () { mou(1); };
  ['pbot', 'pdia', 'pvia', 'pgru'].forEach(function (i) { $(i).onchange = carrega; });
  if ($('pref')) $('pref').onclick = carrega;
  $('ptip').onclick = function (e) { var b = e.target.closest('[data-tip]'); if (!b) return; tip = b.dataset.tip; carrega(); };
  if ($('pinfb')) $('pinfb').onclick = function (e) { e.preventDefault(); $('pinf').classList.toggle('on'); };
  carrega();
})();
</script>
<?php finestra_fi(); foot();
