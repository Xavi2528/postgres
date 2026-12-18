<?php
// 2.611 (08/12/2026, l'usuari: «las comandas se podría poner una condición, comprobar mínimos y proponer mientras se consuma»): COMPROVAR MÍNIMS (compra_minims.php).
//   Surt l'article amb «Stock Mínim» (articles.art_min) quan el que hi ha + el que ja s'ha demanat i no s'ha rebut és per sota del mínim.
//   Proposta = el que falta fins al mínim + el consum dels dies que es vulguin cobrir (0 = només fins al mínim), en caixes senceres si la fila té envàs.
//   Estoc: el dels informes (inc/estoc.php): darrer inventari + entrades − sortides; un magatzem sense inventari, el que va venir de FACWIN (no es mou).
//   Consum: el que surt, de mitjana al dia: albarans de venda + matèries i envasos gastats a l'Obrador (línies negatives de la sèrie F).
//   Els proveïdors d'obrador no hi entren: les seves comandes són ordres de producció.
declare(strict_types=1);
require_once __DIR__ . '/estoc.php';
require_once __DIR__ . '/obrador.php';

const MIN_FINESTRA = 60;   // dies que es miren per al consum, i fins quan una comanda sense rebre compta com a pendent (més vella: oblidada)

/** El que s'ha demanat i encara no s'ha rebut: [article => quantitat]. Només comandes sense albarà, dels últims MIN_FINESTRA dies i les de més endavant. */
function min_pendent(array $arts, int $alm = 0): array {
    if (!$arts) return []; $o = []; $des = date('Y-m-d', strtotime('-' . MIN_FINESTRA . ' days'));
    foreach (q("SELECT l.lin_art a, SUM(l.lin_can) n FROM albmped c JOIN albmlp l ON l.`any` = c.`any` AND l.lin_clave = c.alb_clave
                WHERE COALESCE(c.alb_fact, '') = '' AND c.alb_fec >= ? AND COALESCE(c.alb_serie, '') <> ? AND l.lin_art IN (" . implode(',', array_map('intval', $arts)) . ')' . ($alm ? ' AND l.lin_alm = ' . $alm : '') . ' GROUP BY l.lin_art',
               [$des, SERIE_OBRADOR]) as $r) $o[(int)$r['a']] = max(0.0, (float)$r['n']);
    return $o;
}
/** Estoc de tots els articles (o d'un magatzem): [article => quantitat]. A $sense, els magatzems que no tenen cap inventari (el seu estoc no es mou). */
function min_estoc(int $alm, ?array &$sense = null): array {
    $inv = inv_magatzems(); $o = []; $sense = [];
    foreach ($inv as $m) if (!$alm || $alm === $m) foreach (estoc_magatzem($m, date('Y-m-d')) as $a => $n) $o[$a] = ($o[$a] ?? 0) + $n;
    foreach (q('SELECT art_alm m, art_cod a, SUM(art_st) n FROM artst' . ($alm ? ' WHERE art_alm = ' . $alm : '') . ' GROUP BY art_alm, art_cod') as $r)
        if (!in_array((int)$r['m'], $inv, true)) { $o[(int)$r['a']] = ($o[(int)$r['a']] ?? 0) + (float)$r['n']; $sense[(int)$r['m']] = true; }
    if ($alm && !in_array($alm, $inv, true)) $sense[$alm] = true;
    $sense = array_keys($sense);
    return $o;
}
/** Consum mitjà per dia: [article => quantitat], dels últims MIN_FINESTRA dies (si l'article va començar més tard, des de llavors, amb 14 dies com a mínim). */
function min_consum(array $arts, int $alm = 0): array {
    if (!$arts) return []; $avui = date('Y-m-d'); $des = date('Y-m-d', strtotime('-' . (MIN_FINESTRA - 1) . ' days')); $y = (int)substr($des, 0, 4);
    $w = ' AND c.alb_fec BETWEEN ? AND ? AND l.lin_art IN (' . implode(',', array_map('intval', $arts)) . ')' . ($alm ? ' AND l.lin_alm = ' . $alm : ''); $s = [];
    foreach ([['SELECT l.lin_art a, SUM(l.lin_can) n, MIN(c.alb_fec) f FROM alblin l JOIN albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave WHERE COALESCE(c.alb_serie, \'\') <> \'G\' AND l.`any` >= ?' . $w . ' GROUP BY l.lin_art', [$y, $des, $avui]],
              ['SELECT l.lin_art a, -SUM(l.lin_can) n, MIN(c.alb_fec) f FROM albml l JOIN albmc c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave WHERE l.`any` >= ?' . $w . ' AND c.alb_serie = ? AND l.lin_can < 0 GROUP BY l.lin_art', [$y, $des, $avui, SERIE_OBRADOR]]] as [$sql, $p])
        foreach (q($sql, $p) as $r) { $a = (int)$r['a']; $s[$a] ??= [0.0, $avui]; $s[$a][0] += (float)$r['n']; $s[$a][1] = min($s[$a][1], (string)$r['f']); }
    $o = []; foreach ($s as $a => [$n, $f]) if ($n > 0) $o[$a] = $n / max(14, (int)round((strtotime($avui) - strtotime($f)) / 86400) + 1);
    return $o;
}
/** Files de compra actives (artprov) dels articles, de proveïdors actius que no són d'obrador: [article => [fila, ...]], primer la de l'última compra. */
function min_files(array $arts, int $prov = 0): array {
    if (!$arts) return []; $avui = date('Y-m-d'); $o = [];
    foreach (q("SELECT f.art_cod, f.art_num, f.art_prov, f.art_des fdes, f.art_en, f.art_dto, f.art_pp, f.art_mu, f.art_cenv, p.g_des provd, p.g_req, a.art_des, a.art_gru, a.art_pcom, a.art_alm, t.tpci, t.tpcr
                FROM artprov f JOIN proveed p ON p.g_cod = f.art_prov JOIN articles a ON a.art_cod = f.art_cod LEFT JOIN tiva t ON t.g_cod = a.art_iva
                WHERE f.art_cod IN (" . implode(',', array_map('intval', $arts)) . ') AND (f.art_baj IS NULL OR f.art_baj > ?) AND (p.g_baj IS NULL OR p.g_baj > ?) AND (a.art_baj IS NULL OR a.art_baj > ?) AND NOT (' . SQL_ES_OBRADOR . ')'
               . ($prov ? ' AND f.art_prov = ' . $prov : '') . ' ORDER BY f.art_cod, (f.art_fec IS NULL), f.art_fec DESC, f.art_num', [$avui, $avui, $avui]) as $r) $o[(int)$r['art_cod']][] = $r;
    return $o;
}
/** Arrodoneix amunt: a caixes senceres si hi ha envàs; si no, a unitats (o quilos) senceres. */
function min_arrodonir(float $n, float $env): float { $e = $env > 0 ? $env : 1.0; return round(ceil(round($n / $e, 6)) * $e, 4); }

/** La proposta: ['ls' => [línia...], 'nmin' => articles amb mínim, 'sense' => magatzems sense inventari]. $prov / $alm = 0: tots. $dies = dies de consum a cobrir. */
function min_proposta(int $dies, int $prov = 0, int $alm = 0): array {
    $arts = []; foreach (q('SELECT art_cod, art_des, art_min FROM articles WHERE art_min > 0 AND (art_baj IS NULL OR art_baj > ?) ORDER BY art_des', [date('Y-m-d')]) as $r) $arts[(int)$r['art_cod']] = $r;
    $st = min_estoc($alm, $sense); $pen = min_pendent(array_keys($arts), $alm); $sota = [];
    foreach ($arts as $a => $r) { $te = max(0.0, $st[$a] ?? 0.0) + ($pen[$a] ?? 0.0); if ($te < (float)$r['art_min'] - 0.0005) $sota[$a] = (float)$r['art_min'] - $te; }   // estoc negatiu (mal comptat) = 0
    $ids = array_keys($sota); $con = min_consum($ids, $alm); $fil = min_files($ids, $prov); $ls = [];
    foreach ($sota as $a => $falta) {
        $f = $fil[$a] ?? []; if ($prov && !$f) continue;
        $c = $con[$a] ?? 0.0; $s = $st[$a] ?? 0.0;
        $ls[] = ['art' => $a, 'des' => trim((string)$arts[$a]['art_des']), 'min' => (float)$arts[$a]['art_min'], 'st' => $s, 'pen' => $pen[$a] ?? 0.0, 'con' => $c, 'dura' => $c > 0 ? (int)floor(max(0.0, $s) / $c) : null,
                 'cal' => $falta + $c * $dies, 'can' => min_arrodonir($falta + $c * $dies, (float)($f[0]['art_cenv'] ?? 0)), 'files' => $f];
    }
    return ['ls' => $ls, 'nmin' => count($arts), 'sense' => $sense];
}
/** Fa les comandes amb les línies triades ([['art', 'num' => fila, 'can', 'pen' => pendent que es veia], ...]): una per proveïdor, sèrie A, amb els preus actuals.
 *  Dins de la transacció de qui la crida. Torna [comandes fetes, línies o proveïdors que no s'han pogut fer ([què, motiu])]. */
function min_crear(array $tria, int $any, string $fec, int $alm = 0): array {
    $arts = array_column($tria, 'art'); $fil = min_files($arts); $pen = min_pendent($arts, $alm); $per = []; $no = []; $fets = [];
    foreach ($tria as $x) {
        $f = null; foreach ($fil[$x['art']] ?? [] as $y) if ((int)$y['art_num'] === $x['num']) $f = $y;
        if (!$f) { $no[] = [(string)$x['art'], t('de baixa o sense proveïdor')]; continue; }
        if (($pen[$x['art']] ?? 0.0) > $x['pen'] + 0.0005) { $no[] = [$x['art'] . ' ' . $f['art_des'], t('algú altre ja l\'acaba de demanar')]; continue; }   // pantalla oberta de fa estona
        $fi = (float)$f['art_en'] > 0; $env = (float)$f['art_cenv'];
        $per[(int)$f['art_prov']][] = ['art' => $x['art'], 'numc' => $x['num'], 'des' => mb_substr(trim((string)$f['fdes']) ?: trim((string)$f['art_des']), 0, 35), 'env' => $env ?: null, 'uni' => $env > 0 ? round($x['can'] / $env, 3) : null, 'can' => $x['can'],
            'pre' => $fi ? (float)$f['art_en'] : (float)$f['art_pcom'], 'dto' => (float)$f['art_dto'], 'pv' => (float)$f['art_pp'], 'iva' => (float)$f['tpci'], 'req' => (float)$f['tpcr'], 'gru' => $f['art_gru'], 'mu' => !empty($f['art_mu']),
            'alm' => $alm ?: (prov_alm((int)$f['art_prov']) ?: ((int)$f['art_alm'] ?: 1)), 'ten' => null, '_p' => $f];
    }
    foreach ($per as $p => $ls) {
        $nom = trim($p . ' ' . $ls[0]['_p']['provd']);
        try { $fets[] = ['prov' => $nom] + compra_crear_comanda($any, 'A', $p, $fec, ['alb_re' => !empty($ls[0]['_p']['g_req']) ? 1 : 0, 'alb_dto' => 0.0], $ls); }
        catch (PDOException $e) { throw $e; }
        catch (RuntimeException $e) { $no[] = [$nom, t($e->getMessage())]; }
    }
    return [$fets, $no];
}
