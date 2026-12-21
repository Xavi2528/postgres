<?php
// 2.194 (28/11/2026, l'usuari: «ves haciéndolos todos»): els 12 llistats de Botigues Caixa › Informes Vendes (com el menú de FACWIN).
// Dades: tiquets de les botigues a la base de l'empresa (t21cab capçalera: tpv_tot total, tpv_efe entregat, tpv_can canvi, tpv_cob forma
// de cobrament t41tip (buit = efectiu), tpv_cai/tpv_nom caixer/a, tpv_hor hora · t21lin línies: tpv_art, tpv_can, tpv_imp amb IVA),
// moviments de caixa (t42mov, g_tip 0 entrada / 1 sortida) i els articles de l'Oficina (IVA tiva.tpci, cost art_cos / art_pcom).
// Sortida com tots els llistats (inc/llistat.php): Pantalla, Impressora, E-mail, Excel, CSV.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
@set_time_limit(120);
$TIT = ['art' => 'Informe Articles', 'artdia' => 'Informe Articles per dia', 'hor' => 'Informe Horari', 'horset' => 'Informe Horari Setmanal', 'horart' => 'Horari per article', 'caixa' => 'Informe Caixa',
        'iva' => 'Llistat d\'IVA', 'mov' => 'Informe Moviments Caixa', 'ben' => 'Informe Benefici', 'anual' => 'Informe Anual Venda', 'tiq' => 'Imprimir Tiquets',
        'esttiq' => 'Estadística Tiquets', 'caixer' => 'Informe Caixer/a',
        // 2.195: presència (t60pres), stock de cada botiga (t80alm), albarans del magatzem (t73alb/t73albl), Z i comanda del forn (t24cie/t72ped)
        'pres' => 'Informe Presència', 'stock' => 'Informe Stock Actual', 'albmag' => 'Llistat Albarans Magatzem', 'locz' => 'Localitzar Z i Comanda forn', 'cre' => 'Crèdits de les botigues'];
$g = $_GET;
$inf = isset($TIT[$g['inf'] ?? '']) ? (string)$g['inf'] : 'art';
$titol = t($TIT[$inf]);
$re = '/^\d{4}-\d{2}-\d{2}$/';
$des = preg_match($re, (string)($g['des'] ?? '')) ? (string)$g['des'] : date('Y-m-d');
$fin = preg_match($re, (string)($g['fin'] ?? '')) ? (string)$g['fin'] : $des;
if ($fin < $des) [$des, $fin] = [$fin, $des];
if ($inf === 'cre') { $des = preg_match($re, (string)($g['des'] ?? '')) ? (string)$g['des'] : '1990-01-01'; $fin = preg_match($re, (string)($g['fin'] ?? '')) ? (string)$g['fin'] : date('Y-m-d'); if ($fin < $des) [$des, $fin] = [$fin, $des]; }   // en blanc = des del principi
$any = max(2000, min(2100, (int)($g['any'] ?? date('Y')))); $any2 = (int)($g['any2'] ?? 0); if ($any2 && ($any2 < 2000 || $any2 > 2100 || $any2 === $any)) $any2 = 0;
if ($inf === 'anual') { $des = $any2 && $any2 < $any ? "$any2-01-01" : "$any-01-01"; $fin = $any2 && $any2 > $any ? "$any2-12-31" : "$any-12-31"; }
$sep = !empty($g['sep']);
$err = ''; $files = []; $hd = []; $land = false; $sub = '';
// ---- format ----
$e2 = fn($x) => number_format((float)$x, 2, ',', '.');
$q3 = fn($x) => abs((float)$x - round((float)$x)) < 0.0005 ? number_format((float)$x, 0, ',', '.') : rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ',');
$pc = fn($x, $t) => (float)$t != 0.0 ? number_format((float)$x / (float)$t * 100, 1, ',', '.') . ' %' : '';
$dm = fn(string $d) => substr($d, 8, 2) . '/' . substr($d, 5, 2) . '/' . substr($d, 0, 4);
$DIES = ['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'];
$diaNom = fn(string $d) => t($DIES[(int)date('w', strtotime($d))]);
$td = fn($v, bool $n = false) => '<td' . ($n ? ' class="n"' : '') . '>' . h((string)$v) . '</td>';
$fila = fn(array $cels, string $cls = '') => '<tr' . ($cls ? ' class="' . $cls . '"' : '') . '>' . implode('', $cels) . '</tr>';
try {
    $noms = []; foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $noms[(int)$r['em_cod']] = trim((string)$r['em_nom']);
    $nomB = fn(int $t) => $t . ' - ' . ($noms[$t] ?? t('Botiga') . ' ' . $t);
    $tdas = array_values(array_filter(array_map('intval', (array)($g['tda'] ?? [])), fn($x) => $x > 0));
    // botigues: les marcades o totes les que tenen tiquets
    $bw = $tdas ? 'tienda IN (' . implode(',', $tdas) . ')' : 'tienda > 0';
    $bwl = $tdas ? 'l.tienda IN (' . implode(',', $tdas) . ')' : 'l.tienda > 0';
    // filtre d'articles (per als informes d'articles)
    $aw = ''; $ap = [];
    foreach (['art_i' => 'l.tpv_art >= ?', 'art_f' => 'l.tpv_art <= ?'] as $k => $c) if (ctype_digit(trim((string)($g[$k] ?? '')))) { $aw .= " AND $c"; $ap[] = (int)$g[$k]; }
    foreach (['gru' => 'a.art_gru', 'cai' => 'a.art_tpv'] as $k => $c) if (trim((string)($g[$k] ?? '')) !== '') { $aw .= " AND $c = ?"; $ap[] = trim((string)$g[$k]); }
    $sub = t('Del') . ' ' . $dm($des) . ' ' . t('al') . ' ' . $dm($fin) . ($tdas ? ' · ' . t('Botigues') . ' ' . implode(', ', $tdas) : ' · ' . t('Totes les botigues'));
    // 2.862: filtre de torn (t21cab / t21lin.tpv_tur) als informes fets amb els tiquets
    if (($torn = (int)($g['torn'] ?? 0)) > 0 && in_array($inf, ['art', 'artdia', 'ben', 'hor', 'horset', 'iva', 'tiq', 'esttiq', 'caixer'], true)) {
        $bw .= " AND tpv_tur = $torn"; $bwl .= " AND l.tpv_tur = $torn"; $tnom = '';
        try { $tnom = trim((string)(q1('SELECT MAX(g_des) d FROM t49turno WHERE g_cod = ?', [$torn])['d'] ?? '')); } catch (Throwable $e) {}
        $sub .= ' · ' . t('Torn') . ' ' . $torn . ($tnom !== '' ? ' ' . $tnom : '');
    }

    switch ($inf) {
    // ============ ARTICLES / BENEFICI ============
    case 'art': case 'ben':
        $ben = $inf === 'ben';
        $rs = q('SELECT ' . ($sep ? 'l.tienda' : '0') . ' tie, l.tpv_art a, MAX(l.tpv_des) d, SUM(COALESCE(l.tpv_can,0)) q, SUM(COALESCE(l.tpv_imp,0)) i,
                 MAX(COALESCE(a.art_des, \'\')) da, MAX(COALESCE(NULLIF(a.art_cos, 0), a.art_pcom, 0)) cos, MAX(COALESCE(iv.tpci, 0)) iva
                 FROM t21lin l LEFT JOIN articles a ON a.art_cod = l.tpv_art LEFT JOIN tiva iv ON iv.g_cod = a.art_iva
                 WHERE ' . $bwl . ' AND l.tpv_fec BETWEEN ? AND ?' . $aw . ' GROUP BY tie, l.tpv_art', array_merge([$des, $fin], $ap));
        $ord = (string)($g['ord'] ?? 'cod');
        usort($rs, fn($x, $y) => ((int)$x['tie'] <=> (int)$y['tie']) ?: match ($ord) {
            'des' => strcasecmp((string)($x['da'] ?: $x['d']), (string)($y['da'] ?: $y['d'])), 'imp' => (float)$y['i'] <=> (float)$x['i'], 'can' => (float)$y['q'] <=> (float)$x['q'], default => (int)$x['a'] <=> (int)$y['a'] });
        $hd = $ben ? ['ART.' => 14, 'DESCRIPCIÓ' => 0, 'QUANTITAT' => 20, 'VENDA S/IVA' => 24, 'COST' => 22, 'BENEFICI' => 22, '% BEN.' => 16]
                   : ['ART.' => 14, 'DESCRIPCIÓ' => 0, 'QUANTITAT' => 22, 'IMPORT' => 24, 'PREU MITJÀ' => 22, '%' => 16];
        $totG = array_sum(array_map(fn($r) => (float)$r['i'], $rs));
        $acc = ['q' => 0.0, 'i' => 0.0, 'b' => 0.0, 'c' => 0.0]; $tot = $acc; $tieAra = null;
        $tanca = function () use (&$files, &$acc, $td, $fila, $e2, $q3, $pc, $ben, $totG) {
            $files[] = $ben ? $fila([$td(''), $td(t('Subtotal')), $td($q3($acc['q']), true), $td($e2($acc['b']), true), $td($e2($acc['c']), true), $td($e2($acc['b'] - $acc['c']), true), $td($pc($acc['b'] - $acc['c'], $acc['b']), true)], 'lsub')
                            : $fila([$td(''), $td(t('Subtotal')), $td($q3($acc['q']), true), $td($e2($acc['i']), true), $td(''), $td($pc($acc['i'], $totG), true)], 'lsub');
        };
        foreach ($rs as $r) {
            if ($sep && $tieAra !== (int)$r['tie']) { if ($tieAra !== null) $tanca(); $tieAra = (int)$r['tie']; $acc = ['q' => 0.0, 'i' => 0.0, 'b' => 0.0, 'c' => 0.0];
                $files[] = $fila(['<td colspan="' . count($hd) . '">' . h($nomB($tieAra)) . '</td>'], 'lgrup'); }
            $q = (float)$r['q']; $i = (float)$r['i']; $base = $i / (1 + (float)$r['iva'] / 100); $cost = $q * (float)$r['cos'];
            foreach (['q' => $q, 'i' => $i, 'b' => $base, 'c' => $cost] as $k => $v) { $acc[$k] += $v; $tot[$k] += $v; }
            $nom = trim((string)($r['da'] ?: $r['d']));
            $files[] = $ben ? $fila([$td($r['a']), $td($nom), $td($q3($q), true), $td($e2($base), true), $td($e2($cost), true), $td($e2($base - $cost), true), $td($pc($base - $cost, $base), true)])
                            : $fila([$td($r['a']), $td($nom), $td($q3($q), true), $td($e2($i), true), $td($q != 0.0 ? $e2($i / $q) : '', true), $td($pc($i, $totG), true)]);
        }
        if ($sep && $tieAra !== null) $tanca();
        if ($rs) $files[] = $ben ? $fila([$td(''), $td(t('TOTAL')), $td($q3($tot['q']), true), $td($e2($tot['b']), true), $td($e2($tot['c']), true), $td($e2($tot['b'] - $tot['c']), true), $td($pc($tot['b'] - $tot['c'], $tot['b']), true)], 'ltot')
                                 : $fila([$td(''), $td(t('TOTAL')), $td($q3($tot['q']), true), $td($e2($tot['i']), true), $td(''), $td('100,0 %', true)], 'ltot');
        if ($ben) $sub .= ' · ' . t('Cost = quantitat × cost de la fitxa de l\'article');
        break;

    // ============ ARTICLES PER DIA ============
    case 'artdia':
        $rs = q('SELECT l.tpv_fec f, ' . ($sep ? 'l.tienda' : '0') . ' tie, l.tpv_art a, MAX(l.tpv_des) d, MAX(COALESCE(a.art_des, \'\')) da, SUM(COALESCE(l.tpv_can,0)) q, SUM(COALESCE(l.tpv_imp,0)) i
                 FROM t21lin l LEFT JOIN articles a ON a.art_cod = l.tpv_art WHERE ' . $bwl . ' AND l.tpv_fec BETWEEN ? AND ?' . $aw . ' GROUP BY f, tie, l.tpv_art ORDER BY f, tie, l.tpv_art', array_merge([$des, $fin], $ap));
        $hd = ['ART.' => 14, 'DESCRIPCIÓ' => 0, 'QUANTITAT' => 24, 'IMPORT' => 26];
        $clau = null; $acc = [0.0, 0.0]; $tot = [0.0, 0.0];
        foreach ($rs as $r) {
            $k = $r['f'] . '|' . $r['tie'];
            if ($k !== $clau) { if ($clau !== null) $files[] = $fila([$td(''), $td(t('Subtotal')), $td($q3($acc[0]), true), $td($e2($acc[1]), true)], 'lsub');
                $clau = $k; $acc = [0.0, 0.0]; $files[] = $fila(['<td colspan="4">' . h($dm((string)$r['f']) . ' ' . $diaNom((string)$r['f']) . ($sep ? ' · ' . $nomB((int)$r['tie']) : '')) . '</td>'], 'lgrup'); }
            $acc[0] += (float)$r['q']; $acc[1] += (float)$r['i']; $tot[0] += (float)$r['q']; $tot[1] += (float)$r['i'];
            $files[] = $fila([$td($r['a']), $td(trim((string)($r['da'] ?: $r['d']))), $td($q3($r['q']), true), $td($e2($r['i']), true)]);
        }
        if ($clau !== null) { $files[] = $fila([$td(''), $td(t('Subtotal')), $td($q3($acc[0]), true), $td($e2($acc[1]), true)], 'lsub');
            $files[] = $fila([$td(''), $td(t('TOTAL')), $td($q3($tot[0]), true), $td($e2($tot[1]), true)], 'ltot'); }
        break;

    // ============ HORARI PER ARTICLE ============
    // 2.834 (19/12/2026, l'usuari: «un llistat que digui a quina hora s'ha venut l'article, quants se n'han venut, quants han sobrat i a quina hora
    // s'ha venut l'últim»): una taula per dia i botiga. HA ARRIBAT = full de comanda servit + entrades - sortides de magatzem (com Venda-Devolucions);
    // si la botiga no té ni full ni entrades, els albarans de l'Oficina. HA SOBRAT = les devolucions
    // (2.836, l'usuari: «lo sobrat es las devoluciones»): les apuntades a la Caixa o, si aquell dia la botiga no en té cap, les de l'albarà de l'Oficina.
    // 2.838 (19/12/2026, l'usuari: «tiempo del primer vendido, tiempo del último, después cada dos horas lo que se ha vendido, suma del artículo en los albaranes,
    // suma ventas, después devoluciones, diferencias entre albaranes - ventas menos devoluciones»). ALBARANS = tots els de l'Oficina a la botiga (també els d'encàrrecs:
    // la seva venda també és als tiquets); si aquell dia la botiga no en té cap, el que ha rebut ella (full servit + entrades - sortides).
    case 'horart':
        $suma = []; $cliB = []; foreach (q('SELECT em_cod, em_cli, em_ten1 FROM t49ten') as $r) { $cliB[(int)$r['em_cod']] = (int)$r['em_cli']; $suma[(int)$r['em_cod']] = (int)$r['em_ten1']; }
        $junt = !empty($g['junt']); $grup = function (int $t) use ($suma, $tdas, $junt): int { if ($junt) return 0; $s = $suma[$t] ?? 0; return $s && $s !== $t && (!$tdas || in_array($s, $tdas, true)) ? $s : $t; };   // «suma a» una altra botiga marcada
        $D = []; $des0 = ['d' => '', 'h' => [], 'ven' => 0.0, 'pri' => '', 'ult' => '', 'loc' => [], 'alb' => [], 'dev' => 0.0]; $ambAlb = []; $ambDev = []; $kbot = fn($f, $t): string => substr((string)$f, 0, 10) . '|' . (int)$t;
        // les caselles de la pantalla Horari de FACWIN: Z, caixer/a, torn, amb PVP a 0 i 30 minuts. Amb Z, caixer/a o torn només és una part del dia: no es pot dir què ha sobrat
        $pas = in_array((int)($g['int'] ?? 120), [30, 60], true) ? (int)$g['int'] : 120; $int = min(60, $pas); $vw = empty($g['pvp0']) ? ' AND COALESCE(l.tpv_imp, 0) <> 0' : ''; $vp = []; $parc = false;
        foreach (['z_i' => 'l.tpv_z >= ?', 'z_f' => 'l.tpv_z <= ?', 'caj' => 'l.tpv_cai = ?', 'tur' => 'l.tpv_tur = ?'] as $k => $c) if (ctype_digit(trim((string)($g[$k] ?? '')))) { $vw .= " AND $c"; $vp[] = (int)$g[$k]; $parc = true; }
        $posa = function ($f, $t, $a, $nom) use (&$D, $grup, $des0): ?array { $a = trim((string)$a); if ($a === '' || $a === '0') return null;
            $k = [substr((string)$f, 0, 10) . '|' . sprintf('%05d', $grup((int)$t)), $a]; $D[$k[0]][$a] ??= $des0; if ($D[$k[0]][$a]['d'] === '') $D[$k[0]][$a]['d'] = trim((string)$nom); return $k; };
        $awp = str_replace('l.tpv_art', 'l.lin_art', $aw); $par = array_merge([$des, $fin], $ap);
        foreach (q('SELECT l.tpv_fec f, l.tienda t, l.tpv_art a, l.tpv_des d, a.art_des da, COALESCE(l.tpv_can, 0) q, l.tpv_hor h, c.tpv_hor hc FROM t21lin l
                    LEFT JOIN t21cab c ON c.tienda = l.tienda AND c.`any` = l.`any` AND c.tpv_z = l.tpv_z AND c.tpv_doc = l.tpv_doc
                    LEFT JOIN articles a ON a.art_cod = l.tpv_art WHERE ' . $bwl . ' AND l.tpv_fec BETWEEN ? AND ?' . $aw . $vw, array_merge($par, $vp)) as $r) {
            if (!($k = $posa($r['f'], $r['t'], $r['a'], $r['da'] ?: $r['d']))) continue;
            $x = &$D[$k[0]][$k[1]]; $x['ven'] += (float)$r['q'];
            foreach ([$r['h'], $r['hc']] as $hh) if (preg_match('/^\s*(\d{1,2}):(\d{2})/', (string)$hh, $m) && (int)$m[1] < 24) {
                $fr = intdiv((int)$m[1] * 60 + (int)$m[2], $int) * $int; $x['h'][$fr] = ($x['h'][$fr] ?? 0.0) + (float)$r['q'];
                if ((float)$r['q'] > 0) { $hm1 = sprintf('%02d:%s', $m[1], $m[2]); $x['ult'] = max($x['ult'], $hm1); $x['pri'] = $x['pri'] === '' ? $hm1 : min($x['pri'], $hm1); } break; }
            unset($x);
        }
        if (!$parc) foreach (q('SELECT l.lin_fec f, l.tienda t, l.lin_art a, MAX(l.lin_des) d, MAX(a.art_des) da, SUM(COALESCE(l.lin_ser, 0)) q FROM t72ped l LEFT JOIN articles a ON a.art_cod = l.lin_art
                    WHERE ' . $bwl . ' AND l.lin_fec BETWEEN ? AND ?' . $awp . ' GROUP BY l.lin_fec, l.tienda, l.lin_art', $par) as $r)
            if ((float)$r['q'] != 0.0 && ($k = $posa($r['f'], $r['t'], $r['a'], $r['da'] ?: $r['d']))) { $kb = $kbot($r['f'], $r['t']); $D[$k[0]][$k[1]]['loc'][$kb] = ($D[$k[0]][$k[1]]['loc'][$kb] ?? 0.0) + (float)$r['q']; }
        if (!$parc) foreach (q('SELECT l.tpv_fec f, l.tienda t, l.tpv_art a, MAX(l.tpv_des) d, MAX(a.art_des) da, SUM(CASE WHEN l.tpv_cli = -1 OR l.tpv_reg = \'D\' THEN l.tpv_can ELSE 0 END) dv, SUM(CASE WHEN COALESCE(l.tpv_cli, 0) <> -1 AND COALESCE(l.tpv_reg, \'\') <> \'D\' THEN l.tpv_can ELSE 0 END) mg
                    FROM t73albl l LEFT JOIN articles a ON a.art_cod = l.tpv_art WHERE ' . $bwl . ' AND l.tpv_fec BETWEEN ? AND ?' . $aw . ' GROUP BY l.tpv_fec, l.tienda, l.tpv_art', $par) as $r)
            if (((float)$r['dv'] != 0.0 || (float)$r['mg'] != 0.0) && ($k = $posa($r['f'], $r['t'], $r['a'], $r['da'] ?: $r['d']))) { $D[$k[0]][$k[1]]['dev'] += (float)$r['dv']; $kb = $kbot($r['f'], $r['t']); $D[$k[0]][$k[1]]['loc'][$kb] = ($D[$k[0]][$k[1]]['loc'][$kb] ?? 0.0) + (float)$r['mg']; if ((float)$r['dv'] != 0.0) $ambDev[$kb] = 1; }
        $cb = []; foreach ($cliB as $t => $c) if ($c > 0 && (!$tdas || in_array($t, $tdas, true))) $cb[$c] ??= $t;
        if ($cb && !$parc) foreach (q('SELECT l.lin_fec f, l.lin_cli c, l.lin_art a, MAX(l.lin_des) d, MAX(a.art_des) da, SUM(COALESCE(l.lin_can, 0)) q, SUM(COALESCE(l.lin_dev, 0)) dv FROM alblin l LEFT JOIN articles a ON a.art_cod = l.lin_art
                    WHERE l.`any` BETWEEN ? AND ? AND l.lin_cli IN (' . implode(',', array_keys($cb)) . ") AND COALESCE(l.lin_serie, '') <> 'G' AND l.lin_fec BETWEEN ? AND ?" . $awp . ' GROUP BY l.lin_fec, l.lin_cli, l.lin_art',
                    array_merge([(int)substr($des, 0, 4), (int)substr($fin, 0, 4)], $par)) as $r)
        {
            $kb = $kbot($r['f'], $cb[(int)$r['c']]); $qa = (float)$r['q']; if ($qa != 0.0) $ambAlb[$kb] = 1; $qd = empty($ambDev[$kb]) ? (float)$r['dv'] : 0.0;
            if (($qa != 0.0 || $qd != 0.0) && ($k = $posa($r['f'], $cb[(int)$r['c']], $r['a'], $r['da'] ?: $r['d']))) { $D[$k[0]][$k[1]]['alb'][$kb] = $qa; $D[$k[0]][$k[1]]['dev'] += $qd; }
        }
        ksort($D); $nomes = !empty($g['arr']); $hs = []; $ord = (string)($g['ord'] ?? 'cod');
        foreach ($D as $k => $as) {
            foreach ($as as $a => $x) {
                $x['arr'] = array_sum($x['alb']) + array_sum(array_diff_key($x['loc'], $ambAlb));
                if (($nomes && abs($x['arr']) < 0.0005) || (abs($x['ven']) < 0.0005 && !$x['h'] && abs($x['arr']) < 0.0005 && abs($x['dev']) < 0.0005)) { unset($D[$k][$a]); continue; }
                $x['sob'] = $x['dev']; $x['dif'] = $x['arr'] - $x['ven'] - $x['dev'];
                foreach ($x['h'] as $h => $v) $hs[$h] = 1; $D[$k][$a] = $x;
            }
            if (!$D[$k]) { unset($D[$k]); continue; }
            uksort($D[$k], fn($p, $s) => match ($ord) { 'des' => strcasecmp($D[$k][$p]['d'], $D[$k][$s]['d']), 'can' => $D[$k][$s]['ven'] <=> $D[$k][$p]['ven'],
                'sob' => $D[$k][$s]['sob'] <=> $D[$k][$p]['sob'], 'dif' => abs($D[$k][$s]['dif']) <=> abs($D[$k][$p]['dif']), 'ult' => strcmp($D[$k][$p]['ult'] ?: '99', $D[$k][$s]['ult'] ?: '99'), default => 0 } ?: (int)$p <=> (int)$s);
        }
        $land = true; $h0 = $hs ? min(array_keys($hs)) : 0; $hs = $hs ? range($h0, max($h0, $h0 + intdiv(max(array_keys($hs)) - $h0, $pas) * $pas), $pas) : []; $petit = count($hs) > 18;
        // 2.837 (19/12/2026, l'usuari: «las horas de 2 en 2, el primero vendido es por la hora del ticket y después cada 2 horas, para que quepa mejor en el folio»)
        if ($pas > $int) foreach ($D as $k => $as) foreach ($as as $a => $x) { $n = []; foreach ($x['h'] as $h => $v) { $b = $h0 + intdiv($h - $h0, $pas) * $pas; $n[$b] = ($n[$b] ?? 0.0) + $v; } $D[$k][$a]['h'] = $n; }
        $hd = ['ART.' => 12, 'DESCRIPCIÓ' => 0, 'PRIMER' => 14, 'ÚLTIM' => 14]; foreach ($hs as $h) $hd[$pas === 120 ? intdiv($h, 60) . '-' . min(24, intdiv($h, 60) + 2) . ' h' : ($int === 30 ? intdiv($h, 60) . ':' . sprintf('%02d', $h % 60) : intdiv($h, 60) . ' h')] = round(min(14, 125 / max(1, count($hs))), 1); $hd += ['ALBARANS' => 20, 'VENUT' => 17, 'DEVOL.' => 16, 'DIF.' => 16];
        $sub .= ' · ' . ($parc ? t('Amb Z, caixer/a o torn no surten albarans, devolucions ni diferència: només és una part del dia') : t('DIF. = albarans - venut - devolucions')); $qb = fn($v) => abs((float)$v) < 0.0005 ? '' : $q3(round((float)$v, 3));
        foreach ($D as $k => $as) {
            [$f, $t] = explode('|', $k); $files[] = $fila(['<td colspan="' . count($hd) . '">' . h($dm($f) . ' ' . $diaNom($f) . ' · ' . ($junt ? t('Totes les botigues juntes') : $nomB((int)$t))) . '</td>'], 'lgrup'); $T = ['h' => [], 'arr' => 0.0, 'ven' => 0.0, 'sob' => 0.0, 'dif' => 0.0, 'pri' => '', 'ult' => ''];
            foreach ($as as $a => $x) {
                $c = [$td($a), $td($x['d']), $td($x['pri'] ?: '-', true), $td($x['ult'] ?: '-', true)]; foreach ($hs as $h) { $v = $x['h'][$h] ?? 0.0; $c[] = $td($qb($v), true); $T['h'][$h] = ($T['h'][$h] ?? 0.0) + $v; }
                $c[] = $td($qb($x['arr']), true); $c[] = '<td class="n"><b>' . h($q3(round($x['ven'], 3))) . '</b></td>'; $c[] = $td($qb($x['sob']), true); $c[] = '<td class="n"><b>' . h($parc ? '' : $q3(round($x['dif'], 3))) . '</b></td>'; $files[] = $fila($c);
                $T['arr'] += $x['arr']; $T['ven'] += $x['ven']; $T['sob'] += $x['sob']; $T['dif'] += $x['dif']; $T['ult'] = max($T['ult'], $x['ult']); if ($x['pri'] !== '') $T['pri'] = $T['pri'] === '' ? $x['pri'] : min($T['pri'], $x['pri']);
            }
            $c = [$td(''), $td(t('TOTAL')), $td($T['pri'], true), $td($T['ult'], true)]; foreach ($hs as $h) $c[] = $td($qb($T['h'][$h] ?? 0), true); $files[] = $fila(array_merge($c, [$td($qb($T['arr']), true), $td($qb($T['ven']), true), $td($qb($T['sob']), true), $td($parc ? '' : $q3(round($T['dif'], 3)), true)]), 'lsub');
        }
        break;

    // ============ HORARI ============
    case 'hor': case 'horset':
        $int = in_array((int)($g['int'] ?? 60), [15, 30, 60], true) ? (int)$g['int'] : 60;
        $rs = q('SELECT tpv_fec f, tpv_hor h, ' . tic_tot() . ' t FROM t21cab WHERE ' . $bw . ' AND tpv_fec BETWEEN ? AND ?', [$des, $fin]);
        $franja = function (string $h) use ($int): ?int { if (!preg_match('/^(\d{1,2}):(\d{2})/', $h, $m)) return null; $mi = (int)$m[1] * 60 + (int)$m[2]; return intdiv($mi, $int) * $int; };
        $hm = fn(int $m) => sprintf('%02d:%02d', intdiv($m, 60) % 24, $m % 60);
        $sub .= ' · ' . t('Interval') . ' ' . $int . ' min';
        if ($inf === 'hor') {
            $b = []; $tt = 0.0; $tn = 0;
            foreach ($rs as $r) { $f = $franja((string)$r['h']); if ($f === null) continue; $b[$f] ??= [0, 0.0]; $b[$f][0]++; $b[$f][1] += (float)$r['t']; $tt += (float)$r['t']; $tn++; }
            ksort($b);
            $hd = ['FRANJA' => 34, 'TIQUETS' => 22, 'IMPORT' => 28, 'MITJANA TIQUET' => 30, '%' => 18, '' => 0];
            $max = $b ? max(array_map(fn($x) => $x[1], $b)) : 0;
            foreach ($b as $f => [$n, $t]) $files[] = $fila([$td($hm($f) . ' - ' . $hm($f + $int)), $td($n, true), $td($e2($t), true), $td($n ? $e2($t / $n) : '', true), $td($pc($t, $tt), true),
                '<td><span style="display:inline-block;height:3mm;background:#888;width:' . ($max > 0 ? round($t / $max * 100) : 0) . '%"></span></td>']);
            if ($b) $files[] = $fila([$td(t('TOTAL')), $td($tn, true), $td($e2($tt), true), $td($tn ? $e2($tt / $tn) : '', true), $td('100,0 %', true), $td('')], 'ltot');
        } else {
            $m = []; $tc = array_fill(1, 7, 0.0); $tg = 0.0;
            foreach ($rs as $r) { $f = $franja((string)$r['h']); if ($f === null) continue; $d = (int)date('N', strtotime((string)$r['f'])); $m[$f] ??= array_fill(1, 7, 0.0); $m[$f][$d] += (float)$r['t']; $tc[$d] += (float)$r['t']; $tg += (float)$r['t']; }
            ksort($m); $land = true;
            $hd = ['FRANJA' => 30, 'DILLUNS' => 0, 'DIMARTS' => 0, 'DIMECRES' => 0, 'DIJOUS' => 0, 'DIVENDRES' => 0, 'DISSABTE' => 0, 'DIUMENGE' => 0, 'TOTAL' => 0];
            foreach ($m as $f => $ds) { $c = [$td($hm($f) . ' - ' . $hm($f + $int))]; foreach ($ds as $v) $c[] = $td($v != 0.0 ? $e2($v) : '', true); $c[] = $td($e2(array_sum($ds)), true); $files[] = $fila($c); }
            if ($m) { $c = [$td(t('TOTAL'))]; foreach ($tc as $v) $c[] = $td($e2($v), true); $c[] = $td($e2($tg), true); $files[] = $fila($c, 'ltot'); }
        }
        break;

    // ============ CAIXA ============
    case 'caixa':
        $formes = []; foreach (q('SELECT tienda, g_cod, g_des FROM t41tip') as $r) $formes[(int)$r['tienda'] . '|' . (int)$r['g_cod']] = trim((string)$r['g_des']);
        $d = [];
        foreach (q('SELECT tienda tie, tpv_fec f, tpv_cob cob, COUNT(*) n, SUM(' . tic_tot() . ') t,
                    SUM(GREATEST(LEAST(COALESCE(tpv_efe,0) - COALESCE(tpv_can,0), ' . tic_tot() . '), 0)) e
                    FROM t21cab WHERE ' . $bw . ' AND tpv_fec BETWEEN ? AND ? GROUP BY tie, f, cob', [$des, $fin]) as $r) {
            $k = $r['f'] . '|' . (int)$r['tie']; $d[$k] ??= ['f' => (string)$r['f'], 'tie' => (int)$r['tie'], 'n' => 0, 'v' => 0.0, 'efe' => 0.0, 'alt' => 0.0, 'ent' => 0.0, 'sor' => 0.0];
            $d[$k]['n'] += (int)$r['n']; $d[$k]['v'] += (float)$r['t'];
            if ($r['cob'] === null || (int)$r['cob'] === 0) $d[$k]['efe'] += (float)$r['t'];
            else { $d[$k]['efe'] += (float)$r['e']; $d[$k]['alt'] += (float)$r['t'] - (float)$r['e'];
                $fn = $formes[(int)$r['tie'] . '|' . (int)$r['cob']] ?? (t('Forma') . ' ' . (int)$r['cob']); $perForma[$fn] = ($perForma[$fn] ?? 0.0) + (float)$r['t'] - (float)$r['e']; }
        }
        // moviments del botó Moviment (tipus amb «Sale en el botón Moviment»): entrades i sortides d'efectiu
        foreach (q('SELECT m.tienda tie, m.g_fec f, m.g_tip tip, SUM(COALESCE(m.g_imp,0)) i FROM t42mov m WHERE m.' . $bw . ' AND m.g_fec BETWEEN ? AND ? AND m.g_tip IN (0, 1)
                    AND EXISTS (SELECT 1 FROM t41tip p WHERE p.tienda = m.tienda AND p.g_cod = m.g_cod AND p.g_sal = 1) GROUP BY tie, f, tip', [$des, $fin]) as $r) {
            $k = $r['f'] . '|' . (int)$r['tie']; $d[$k] ??= ['f' => (string)$r['f'], 'tie' => (int)$r['tie'], 'n' => 0, 'v' => 0.0, 'efe' => 0.0, 'alt' => 0.0, 'ent' => 0.0, 'sor' => 0.0];
            $d[$k][(int)$r['tip'] === 1 ? 'sor' : 'ent'] += abs((float)$r['i']);
        }
        ksort($d);
        $hd = ['DATA' => 22, 'BOTIGA' => 0, 'TIQUETS' => 16, 'VENDA' => 22, 'EFECTIU' => 22, 'ALTRES FORMES' => 24, 'ENTRADES' => 20, 'SORTIDES' => 20, 'EFECTIU NET' => 24];
        $land = true; $t = ['n' => 0, 'v' => 0.0, 'efe' => 0.0, 'alt' => 0.0, 'ent' => 0.0, 'sor' => 0.0];
        foreach ($d as $x) {
            foreach ($t as $k => $_) $t[$k] += $x[$k];
            $files[] = $fila([$td($dm($x['f'])), $td($nomB($x['tie'])), $td($x['n'], true), $td($e2($x['v']), true), $td($e2($x['efe']), true), $td($e2($x['alt']), true), $td($e2($x['ent']), true), $td($e2($x['sor']), true), $td($e2($x['efe'] + $x['ent'] - $x['sor']), true)]);
        }
        if ($d) {
            $files[] = $fila([$td(t('TOTAL')), $td(''), $td($t['n'], true), $td($e2($t['v']), true), $td($e2($t['efe']), true), $td($e2($t['alt']), true), $td($e2($t['ent']), true), $td($e2($t['sor']), true), $td($e2($t['efe'] + $t['ent'] - $t['sor']), true)], 'ltot');
            if (!empty($perForma)) { $files[] = $fila(['<td colspan="9">' . h(t('Altres formes de cobrament')) . '</td>'], 'lgrup');
                ksort($perForma); foreach ($perForma as $fn => $v) $files[] = $fila([$td(''), $td($fn), $td(''), $td(''), $td(''), $td($e2($v), true), $td(''), $td(''), $td('')]); }
        }
        break;

    // ============ IVA ============
    case 'iva':
        $perDia = !empty($g['dia']);
        $rs = q('SELECT ' . ($perDia ? 'l.tpv_fec' : '\'\'') . ' f, COALESCE(iv.tpci, 0) p, SUM(COALESCE(l.tpv_imp,0)) i FROM t21lin l LEFT JOIN articles a ON a.art_cod = l.tpv_art LEFT JOIN tiva iv ON iv.g_cod = a.art_iva
                 WHERE ' . $bwl . ' AND l.tpv_fec BETWEEN ? AND ? GROUP BY f, p ORDER BY f, p', [$des, $fin]);
        $hd = $perDia ? ['DATA' => 30, 'IVA %' => 20, 'BASE' => 0, 'QUOTA' => 0, 'TOTAL' => 0] : ['IVA %' => 30, 'BASE' => 0, 'QUOTA' => 0, 'TOTAL' => 0];
        $tp = []; $tg = [0.0, 0.0, 0.0]; $fAra = null; $acc = [0.0, 0.0, 0.0];
        foreach ($rs as $r) {
            $i = (float)$r['i']; $p = (float)$r['p']; $b = $i / (1 + $p / 100); $qv = $i - $b;
            if ($perDia && $fAra !== $r['f']) { if ($fAra !== null) $files[] = $fila([$td(''), $td(t('Subtotal')), $td($e2($acc[0]), true), $td($e2($acc[1]), true), $td($e2($acc[2]), true)], 'lsub'); $fAra = $r['f']; $acc = [0.0, 0.0, 0.0]; }
            $acc[0] += $b; $acc[1] += $qv; $acc[2] += $i; $tg[0] += $b; $tg[1] += $qv; $tg[2] += $i;
            $k = number_format($p, 2, ',', ''); $tp[$k] ??= [0.0, 0.0, 0.0]; $tp[$k][0] += $b; $tp[$k][1] += $qv; $tp[$k][2] += $i;
            if ($perDia) $files[] = $fila([$td($dm((string)$r['f'])), $td(number_format($p, 2, ',', '') . ' %', true), $td($e2($b), true), $td($e2($qv), true), $td($e2($i), true)]);
        }
        if ($perDia && $fAra !== null) { $files[] = $fila([$td(''), $td(t('Subtotal')), $td($e2($acc[0]), true), $td($e2($acc[1]), true), $td($e2($acc[2]), true)], 'lsub');
            $files[] = $fila(['<td colspan="5">' . h(t('Resum per tipus d\'IVA')) . '</td>'], 'lgrup'); }
        foreach ($tp as $k => [$b, $qv, $i]) $files[] = $fila(array_merge($perDia ? [$td('')] : [], [$td($k . ' %', $perDia), $td($e2($b), true), $td($e2($qv), true), $td($e2($i), true)]));
        if ($tp) $files[] = $fila(array_merge($perDia ? [$td('')] : [], [$td(t('TOTAL')), $td($e2($tg[0]), true), $td($e2($tg[1]), true), $td($e2($tg[2]), true)]), 'ltot');
        $sub .= ' · ' . t('Les línies dels tiquets porten l\'IVA inclòs; el tipus és el de la fitxa de l\'article');
        break;

    // ============ MOVIMENTS CAIXA ============
    case 'mov':
        $tm = (string)($g['tm'] ?? ''); $wt = in_array($tm, ['0', '1'], true) ? ' AND g_tip = ' . (int)$tm : ' AND g_tip IN (0, 1)';
        $rs = q('SELECT * FROM t42mov WHERE ' . $bw . ' AND g_fec BETWEEN ? AND ?' . $wt . ' ORDER BY g_fec, g_hor, tienda', [$des, $fin]);
        $hd = ['DATA' => 20, 'HORA' => 12, 'BOTIGA' => 34, 'TIPUS' => 30, 'CONCEPTE' => 0, 'CAIXER/A' => 26, 'ENTRADA' => 20, 'SORTIDA' => 20];
        $land = true; $te = 0.0; $ts = 0.0;
        foreach ($rs as $r) {
            $i = abs((float)$r['g_imp']); $s = (int)$r['g_tip'] === 1; if ($s) $ts += $i; else $te += $i;
            $conc = trim((string)$r['g_nom'] . ((string)($r['g_nomc'] ?? '') !== '' ? ' · ' . $r['g_nomc'] : ''));
            $files[] = $fila([$td($dm((string)$r['g_fec'])), $td((string)$r['g_hor']), $td($nomB((int)$r['tienda'])), $td(trim((string)$r['g_des'])), $td($conc), $td(trim((string)($r['g_nomj'] ?? ''))), $td($s ? '' : $e2($i), true), $td($s ? $e2($i) : '', true)]);
        }
        if ($rs) $files[] = $fila([$td(t('TOTAL')), $td(''), $td(''), $td(''), $td(count($rs) . ' ' . t('moviments')), $td(t('Diferència') . ' ' . $e2($te - $ts)), $td($e2($te), true), $td($e2($ts), true)], 'ltot');
        break;

    // ============ ANUAL ============
    case 'anual':
        $quant = !empty($g['tiq']); $anys = array_values(array_filter([$any, $any2]));
        $d = [];
        foreach (q('SELECT tienda tie, YEAR(tpv_fec) y, MONTH(tpv_fec) m, COUNT(*) n, SUM(' . tic_tot() . ') t FROM t21cab WHERE ' . $bw . ' AND YEAR(tpv_fec) IN (' . implode(',', $anys) . ') GROUP BY tie, y, m') as $r)
            $d[(int)$r['tie']][(int)$r['y']][(int)$r['m']] = $quant ? (float)$r['n'] : (float)$r['t'];
        ksort($d); $land = true;
        $hd = ['BOTIGA' => 40, 'ANY' => 12]; foreach (['GEN', 'FEB', 'MAR', 'ABR', 'MAI', 'JUN', 'JUL', 'AGO', 'SET', 'OCT', 'NOV', 'DES'] as $mn) $hd[$mn] = 0; $hd['TOTAL'] = 22;
        $fmt = fn($v) => $quant ? $q3($v) : $e2($v);
        $tg = [];
        foreach ($d as $tie => $ys) {
            foreach ($anys as $k => $y) {
                $c = [$td($k === 0 ? $nomB($tie) : ''), $td($y)]; $s = 0.0;
                for ($mm = 1; $mm <= 12; $mm++) { $v = (float)($ys[$y][$mm] ?? 0); $s += $v; $tg[$y][$mm] = ($tg[$y][$mm] ?? 0) + $v; $c[] = $td($v != 0.0 ? $fmt($v) : '', true); }
                $c[] = $td($fmt($s), true); $files[] = $fila($c, $k === 0 ? '' : '');
            }
            if (count($anys) === 2) { $c = [$td(''), $td('%')]; $s0 = 0.0; $s1 = 0.0;
                for ($mm = 1; $mm <= 12; $mm++) { $a0 = (float)($ys[$anys[0]][$mm] ?? 0); $a1 = (float)($ys[$anys[1]][$mm] ?? 0); $s0 += $a0; $s1 += $a1; $c[] = $td($a1 != 0.0 ? number_format(($a0 - $a1) / $a1 * 100, 1, ',', '.') : '', true); }
                $c[] = $td($s1 != 0.0 ? number_format(($s0 - $s1) / $s1 * 100, 1, ',', '.') . ' %' : '', true); $files[] = $fila($c, 'lsub'); }
        }
        if ($d) foreach ($anys as $k => $y) { $c = [$td($k === 0 ? t('TOTAL') : ''), $td($y)]; $s = 0.0; for ($mm = 1; $mm <= 12; $mm++) { $v = (float)($tg[$y][$mm] ?? 0); $s += $v; $c[] = $td($v != 0.0 ? $fmt($v) : '', true); } $c[] = $td($fmt($s), true); $files[] = $fila($c, 'ltot'); }
        $sub = t('Any') . ' ' . $any . ($any2 ? ' · ' . t('comparat amb') . ' ' . $any2 . ' (% = diferència)' : '') . ($tdas ? ' · ' . t('Botigues') . ' ' . implode(', ', $tdas) : '') . ' · ' . ($quant ? t('Nombre de tiquets') : t('Import'));
        break;

    // ============ IMPRIMIR TIQUETS ============
    case 'tiq':
        $w = $bw . ' AND tpv_fec BETWEEN ? AND ?'; $p = [$des, $fin];
        if (ctype_digit(trim((string)($g['t_i'] ?? '')))) { $w .= ' AND tpv_doc >= ?'; $p[] = (int)$g['t_i']; }
        if (ctype_digit(trim((string)($g['t_f'] ?? '')))) { $w .= ' AND tpv_doc <= ?'; $p[] = (int)$g['t_f']; }
        if (ctype_digit(trim((string)($g['caj'] ?? '')))) { $w .= ' AND tpv_cai = ?'; $p[] = (int)$g['caj']; }
        $cabs = q("SELECT * FROM t21cab WHERE $w ORDER BY tienda, tpv_fec, tpv_hor, tpv_doc LIMIT 1500", $p);
        $lins = [];
        if ($cabs) foreach (q('SELECT tienda, tpv_z, tpv_doc, tpv_des, tpv_can, tpv_pre, tpv_imp FROM t21lin WHERE ' . str_replace('tpv_doc', 'tpv_doc', $w) . ' ORDER BY tienda, tpv_z, tpv_doc, tpv_num', $p) as $l) $lins[$l['tienda'] . '|' . $l['tpv_z'] . '|' . $l['tpv_doc']][] = $l;
        $hd = ['QUANT.' => 18, 'DESCRIPCIÓ' => 0, 'PREU' => 22, 'IMPORT' => 24];
        $tt = 0.0;
        foreach ($cabs as $c) {
            $tt += $totC = tic_tot_fila($c);
            $files[] = $fila(['<td colspan="4">' . h($nomB((int)$c['tienda']) . ' · ' . t('Tiquet') . ' ' . $c['tpv_doc'] . ' (Z ' . $c['tpv_z'] . ') · ' . $dm((string)$c['tpv_fec']) . ' ' . $c['tpv_hor'] . ' · ' . trim((string)$c['tpv_nom'])) . '</td>'], 'lgrup');
            foreach ($lins[$c['tienda'] . '|' . $c['tpv_z'] . '|' . $c['tpv_doc']] ?? [] as $l) $files[] = $fila([$td($q3($l['tpv_can']), true), $td(trim((string)$l['tpv_des'])), $td($e2($l['tpv_pre']), true), $td($e2($l['tpv_imp']), true)]);
            $files[] = $fila([$td(''), $td(t('Total tiquet')), $td(''), $td($e2($totC), true)], 'lsub');
        }
        if ($cabs) $files[] = $fila([$td(''), $td(count($cabs) . ' ' . t('tiquets') . (count($cabs) >= 1500 ? ' (' . t('màxim 1500: estreny les dates') . ')' : '')), $td(''), $td($e2($tt), true)], 'ltot');
        break;

    // ============ ESTADÍSTICA TIQUETS ============
    case 'esttiq':
        $cs = q('SELECT tpv_fec f, COUNT(*) n, SUM(' . tic_tot() . ') t, MAX(' . tic_tot() . ') mx, MIN(' . tic_tot() . ') mn FROM t21cab WHERE ' . $bw . ' AND tpv_fec BETWEEN ? AND ? GROUP BY f ORDER BY f', [$des, $fin]);
        $ls = []; foreach (q('SELECT tpv_fec f, COUNT(*) n, SUM(COALESCE(tpv_can,0)) q FROM t21lin WHERE ' . $bw . ' AND tpv_fec BETWEEN ? AND ? GROUP BY f', [$des, $fin]) as $r) $ls[(string)$r['f']] = $r;
        $hd = ['DATA' => 34, 'TIQUETS' => 18, 'IMPORT' => 24, 'MITJANA' => 20, 'MÀXIM' => 20, 'MÍNIM' => 20, 'LÍNIES/TIQ.' => 20, 'UNITATS/TIQ.' => 22];
        $land = true; $T = ['n' => 0, 't' => 0.0, 'mx' => null, 'mn' => null, 'l' => 0, 'q' => 0.0];
        foreach ($cs as $r) {
            $n = (int)$r['n']; $l = $ls[(string)$r['f']] ?? ['n' => 0, 'q' => 0];
            $T['n'] += $n; $T['t'] += (float)$r['t']; $T['l'] += (int)$l['n']; $T['q'] += (float)$l['q'];
            $T['mx'] = $T['mx'] === null ? (float)$r['mx'] : max($T['mx'], (float)$r['mx']); $T['mn'] = $T['mn'] === null ? (float)$r['mn'] : min($T['mn'], (float)$r['mn']);
            $files[] = $fila([$td($dm((string)$r['f']) . ' ' . $diaNom((string)$r['f'])), $td($n, true), $td($e2($r['t']), true), $td($n ? $e2((float)$r['t'] / $n) : '', true), $td($e2($r['mx']), true), $td($e2($r['mn']), true),
                $td($n ? number_format((int)$l['n'] / $n, 1, ',', '.') : '', true), $td($n ? number_format((float)$l['q'] / $n, 1, ',', '.') : '', true)]);
        }
        if ($cs) $files[] = $fila([$td(t('TOTAL')), $td($T['n'], true), $td($e2($T['t']), true), $td($T['n'] ? $e2($T['t'] / $T['n']) : '', true), $td($e2($T['mx']), true), $td($e2($T['mn']), true),
            $td($T['n'] ? number_format($T['l'] / $T['n'], 1, ',', '.') : '', true), $td($T['n'] ? number_format($T['q'] / $T['n'], 1, ',', '.') : '', true)], 'ltot');
        break;

    // ============ CAIXER/A ============
    case 'caixer':
        $rs = q('SELECT tienda tie, tpv_cai c, MAX(tpv_nom) nom, COUNT(*) n, SUM(' . tic_tot() . ') t, MIN(tpv_fec) f1, MAX(tpv_fec) f2 FROM t21cab WHERE ' . $bw . ' AND tpv_fec BETWEEN ? AND ? GROUP BY tie, c ORDER BY tie, t DESC', [$des, $fin]);
        $tg = array_sum(array_map(fn($r) => (float)$r['t'], $rs)); $tn = 0;
        $hd = ['BOTIGA' => 40, 'CODI' => 14, 'CAIXER/A' => 0, 'TIQUETS' => 18, 'IMPORT' => 24, 'MITJANA' => 20, '%' => 16];
        foreach ($rs as $r) { $tn += (int)$r['n'];
            $files[] = $fila([$td($nomB((int)$r['tie'])), $td($r['c'], true), $td(trim((string)$r['nom'])), $td($r['n'], true), $td($e2($r['t']), true), $td((int)$r['n'] ? $e2((float)$r['t'] / (int)$r['n']) : '', true), $td($pc($r['t'], $tg), true)]); }
        if ($rs) $files[] = $fila([$td(t('TOTAL')), $td(''), $td(''), $td($tn, true), $td($e2($tg), true), $td($tn ? $e2($tg / $tn) : '', true), $td('100,0 %', true)], 'ltot');
        break;

    // ============ PRESÈNCIA (fitxatges del TPV, t60pres) ============
    case 'pres':
        $p = [$des, $fin]; $w = $bw . ' AND g_fec BETWEEN ? AND ?';
        if (ctype_digit(trim((string)($g['treb'] ?? '')))) { $w .= ' AND g_cod = ?'; $p[] = (int)$g['treb']; $sub .= ' · ' . t('Treballador/a') . ' ' . (int)$g['treb']; }
        $rs = q("SELECT tienda tie, g_cod c, g_des d, g_fec f, g_hore e, g_hors s FROM t60pres WHERE $w ORDER BY tienda, g_cod, g_fec, g_hore", $p);
        $hores = function ($a, $b) { if (!$a || !$b) return null; $x = strtotime('1970-01-01 ' . $b) - strtotime('1970-01-01 ' . $a); if ($x < 0) $x += 86400; return $x / 3600; };
        $hm = function (float $x) { $m = (int)round($x * 60); return intdiv($m, 60) . ':' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT); };
        $nomtot = !empty($g['nomtot']);
        $hd = $nomtot ? ['BOTIGA' => 45, 'CODI' => 14, 'TREBALLADOR/A' => 0, 'DIES' => 16, 'FITXATGES' => 20, 'HORES' => 20]
                      : ['DATA' => 22, 'DIA' => 22, 'ENTRADA' => 18, 'SORTIDA' => 18, 'HORES' => 18, '' => 0];
        $grups = [];
        foreach ($rs as $r) { $k = $r['tie'] . '|' . $r['c']; $grups[$k] ??= ['tie' => (int)$r['tie'], 'c' => (int)$r['c'], 'd' => trim((string)$r['d']), 'r' => []]; $grups[$k]['r'][] = $r; }
        $TH = 0.0;
        foreach ($grups as $gq) {
            $h = 0.0; $dies = [];
            if (!$nomtot) $files[] = $fila(['<td colspan="6">' . h($nomB($gq['tie']) . ' · ' . $gq['c'] . ' - ' . $gq['d']) . '</td>'], 'lgrup');
            foreach ($gq['r'] as $r) {
                $x = $hores($r['e'], $r['s']); if ($x !== null) $h += $x; $dies[(string)$r['f']] = 1;
                if (!$nomtot) $files[] = $fila([$td($dm((string)$r['f'])), $td($diaNom((string)$r['f'])), $td(substr((string)$r['e'], 0, 5)), $td($r['s'] ? substr((string)$r['s'], 0, 5) : '—'),
                                                $td($x === null ? '' : $hm($x), true), $td($x === null ? t('Sense sortida') : '')]);
            }
            $TH += $h;
            $files[] = $nomtot ? $fila([$td($nomB($gq['tie'])), $td($gq['c'], true), $td($gq['d']), $td(count($dies), true), $td(count($gq['r']), true), $td($hm($h), true)])
                               : $fila([$td(t('Subtotal')), $td(count($dies) . ' ' . t('dies')), $td(''), $td(''), $td($hm($h), true), $td('')], 'lsub');
        }
        if ($grups) $files[] = $nomtot ? $fila([$td(t('TOTAL')), $td(''), $td(''), $td(''), $td(count($rs), true), $td($hm($TH), true)], 'ltot')
                                       : $fila([$td(t('TOTAL')), $td(''), $td(''), $td(''), $td($hm($TH), true), $td('')], 'ltot');
        break;

    // ============ STOCK ACTUAL (t80alm de cada botiga) ============
    case 'stock':
        $p = []; $w = str_replace('tienda', 's.tienda', $bw);
        foreach (['art_i' => 's.tpv_art >= ?', 'art_f' => 's.tpv_art <= ?'] as $k => $c) if (ctype_digit(trim((string)($g[$k] ?? '')))) { $w .= " AND $c"; $p[] = (int)$g[$k]; }
        if (empty($g['zero'])) $w .= ' AND COALESCE(s.tpv_can, 0) <> 0';
        $rs = q("SELECT s.tienda tie, s.tpv_art a, s.tpv_des d, COALESCE(s.tpv_can, 0) q, COALESCE(a.art_des, '') da, COALESCE(NULLIF(a.art_cos, 0), a.art_pcom, 0) cos
                 FROM t80alm s LEFT JOIN articles a ON a.art_cod = s.tpv_art WHERE $w ORDER BY s.tienda, s.tpv_art", $p);
        $sub = t('Stock a') . ' ' . date('d/m/Y H:i') . ($tdas ? ' · ' . t('Botigues') . ' ' . implode(', ', $tdas) : ' · ' . t('Totes les botigues'));
        $hd = ['ART.' => 14, 'DESCRIPCIÓ' => 0, 'STOCK' => 22, 'COST' => 20, 'VALOR' => 24];
        $tieAra = null; $acc = [0, 0.0, 0.0]; $tot = [0, 0.0, 0.0];
        $tanca = function () use (&$files, &$acc, $td, $fila, $e2, $q3) { $files[] = $fila([$td(''), $td(t('Subtotal') . ' · ' . $acc[0] . ' ' . t('articles')), $td($q3($acc[1]), true), $td(''), $td($e2($acc[2]), true)], 'lsub'); };
        foreach ($rs as $r) {
            if ($tieAra !== (int)$r['tie']) { if ($tieAra !== null) $tanca(); $tieAra = (int)$r['tie']; $acc = [0, 0.0, 0.0]; $files[] = $fila(['<td colspan="5">' . h($nomB($tieAra)) . '</td>'], 'lgrup'); }
            $q = (float)$r['q']; $v = $q * (float)$r['cos'];
            $acc[0]++; $acc[1] += $q; $acc[2] += $v; $tot[0]++; $tot[1] += $q; $tot[2] += $v;
            $files[] = $fila([$td($r['a']), $td(trim((string)($r['da'] ?: $r['d']))), $td($q3($q), true), $td((float)$r['cos'] ? $e2($r['cos']) : '', true), $td($e2($v), true)], $q < 0 ? 'lneg' : '');
        }
        if ($tieAra !== null) { $tanca(); $files[] = $fila([$td(''), $td(t('TOTAL') . ' · ' . $tot[0] . ' ' . t('articles')), $td($q3($tot[1]), true), $td(''), $td($e2($tot[2]), true)], 'ltot'); }
        break;

    // ============ ALBARANS MAGATZEM (t73alb / t73albl de cada botiga) ============
    case 'albmag':
        $p = [$des, $fin]; $w = str_replace('tienda', 'c.tienda', $bw) . ' AND c.tpv_fec BETWEEN ? AND ?';
        $ta = (string)($g['ta'] ?? '');
        if ($ta === 'S' || $ta === 'D') { $w .= ' AND c.tpv_reg = ?'; $p[] = $ta; } elseif ($ta === 'E') $w .= " AND (c.tpv_reg IS NULL OR c.tpv_reg NOT IN ('S', 'D'))";
        $lw = ''; $lp = [];
        foreach (['art_i' => 'l.tpv_art >= ?', 'art_f' => 'l.tpv_art <= ?'] as $k => $c) if (ctype_digit(trim((string)($g[$k] ?? '')))) { $lw .= " AND $c"; $lp[] = (int)$g[$k]; }
        $rs = q("SELECT c.tienda tie, c.`any` y, c.tpv_doc doc, c.tpv_fec f, c.tpv_reg reg, c.tpv_ref ref, c.tpv_nom nom, l.tpv_num n, l.tpv_art a, l.tpv_des d, COALESCE(l.tpv_can, 0) q, l.tpv_can1 q1, l.tpv_pre1 p1
                 FROM t73alb c JOIN t73albl l ON l.tienda = c.tienda AND l.`any` = c.`any` AND l.tpv_doc = c.tpv_doc WHERE $w$lw ORDER BY c.tienda, c.tpv_fec, c.tpv_doc, l.tpv_num LIMIT 20000", array_merge($p, $lp));
        $tip = fn($x) => match (strtoupper(trim((string)$x))) { 'S' => t('Regularització'), 'D' => t('Devolució'), default => t('Entrada') };
        $det = !empty($g['det']);
        $albs = [];
        foreach ($rs as $r) { $k = $r['tie'] . '|' . $r['y'] . '|' . $r['doc']; $albs[$k] ??= ['r' => $r, 'l' => []]; $albs[$k]['l'][] = $r; }
        if ($det) {
            $hd = ['ART.' => 14, 'DESCRIPCIÓ' => 0, 'QUANTITAT' => 22, 'COMPTAT' => 20, 'STOCK ABANS' => 22];
            foreach ($albs as $al) { $c = $al['r'];
                $files[] = $fila(['<td colspan="5">' . h($dm((string)$c['f']) . ' · ' . t('Albarà') . ' ' . $c['doc'] . ' · ' . $tip($c['reg']) . ' · ' . $nomB((int)$c['tie']) . (trim((string)$c['ref']) !== '' ? ' · ' . trim((string)$c['ref']) : '')) . '</td>'], 'lgrup');
                $s = 0.0;
                foreach ($al['l'] as $l) { $s += (float)$l['q'];
                    $files[] = $fila([$td($l['a']), $td(trim((string)$l['d'])), $td($q3($l['q']), true), $td($l['q1'] === null ? '' : $q3($l['q1']), true), $td($l['p1'] === null ? '' : $q3($l['p1']), true)]); }
                $files[] = $fila([$td(''), $td(t('Subtotal') . ' · ' . count($al['l']) . ' ' . t('línies')), $td($q3($s), true), $td(''), $td('')], 'lsub');
            }
        } else {
            $hd = ['BOTIGA' => 45, 'DATA' => 22, 'ALBARÀ' => 16, 'TIPUS' => 26, 'REFERÈNCIA' => 0, 'LÍNIES' => 16, 'QUANTITAT' => 22];
            $tq = 0.0;
            foreach ($albs as $al) { $c = $al['r']; $s = array_sum(array_map(fn($l) => (float)$l['q'], $al['l'])); $tq += $s;
                $files[] = $fila([$td($nomB((int)$c['tie'])), $td($dm((string)$c['f'])), $td($c['doc'], true), $td($tip($c['reg'])), $td(trim((string)$c['ref'])), $td(count($al['l']), true), $td($q3($s), true)]); }
            if ($albs) $files[] = $fila([$td(t('TOTAL')), $td(''), $td(count($albs), true), $td(''), $td(''), $td(count($rs), true), $td($q3($tq), true)], 'ltot');
        }
        break;

    // ============ LOCALITZAR Z I COMANDA FORN (t24cie + t72ped) ============
    case 'locz':
        $zs = q('SELECT tienda tie, `any` y, num_z z, num_fec f, num_hor h, COALESCE(num_tic, 0) n, COALESCE(tic_tot, 0) t, num_cai c FROM t24cie WHERE ' . $bw . ' AND num_fec BETWEEN ? AND ? ORDER BY tienda, num_fec, num_z', [$des, $fin]);
        $com = []; $comL = [];
        foreach (q('SELECT tienda tie, lin_fec f, COUNT(*) n, SUM(COALESCE(lin_can, 0)) q FROM t72ped WHERE ' . $bw . ' AND lin_fec BETWEEN ? AND ? GROUP BY tie, f', [$des, $fin]) as $r) $com[$r['tie'] . '|' . $r['f']] = $r;
        $det = !empty($g['det']);
        if ($det) foreach (q('SELECT tienda tie, lin_fec f, lin_via v, lin_art a, lin_des d, COALESCE(lin_can, 0) q FROM t72ped WHERE ' . $bw . ' AND lin_fec BETWEEN ? AND ? ORDER BY tie, f, lin_via, lin_num', [$des, $fin]) as $r) $comL[$r['tie'] . '|' . $r['f']][] = $r;
        $hd = ['BOTIGA' => 45, 'DATA' => 22, 'Z' => 14, 'HORA' => 14, 'TIQUETS' => 18, 'VENDA' => 24, 'COMANDA' => 20, 'UNITATS' => 0];
        $vist = []; $T = [0, 0.0];
        $pintaCom = function (string $k) use (&$files, $comL, $td, $fila, $q3) {
            foreach ($comL[$k] ?? [] as $l) $files[] = $fila([$td(''), $td(t('Viatge') . ' ' . $l['v']), $td($l['a'], true), $td(''), $td(''), $td(trim((string)$l['d'])), $td(''), $td($q3($l['q']), true)], 'ldet');
        };
        foreach ($zs as $z) { $k = $z['tie'] . '|' . $z['f']; $c = isset($vist[$k]) ? null : ($com[$k] ?? null); $vist[$k] = 1; $T[0] += (int)$z['n']; $T[1] += (float)$z['t'];
            $files[] = $fila([$td($nomB((int)$z['tie'])), $td($dm((string)$z['f'])), $td($q3($z['z']), true), $td(substr((string)$z['h'], 0, 5)), $td($q3($z['n']), true), $td($e2($z['t']), true),
                              $td($c ? $c['n'] . ' ' . t('línies') : '', true), $td($c ? $q3($c['q']) : '', true)]);
            if ($det && $c) $pintaCom($k); }
        foreach ($com as $k => $c) if (!isset($vist[$k])) {    // dies amb comanda del forn però sense Z tancada
            $files[] = $fila([$td($nomB((int)$c['tie'])), $td($dm((string)$c['f'])), $td(t('sense Z')), $td(''), $td(''), $td(''), $td($c['n'] . ' ' . t('línies'), true), $td($q3($c['q']), true)]);
            if ($det) $pintaCom($k); }
        if ($zs || $com) $files[] = $fila([$td(t('TOTAL')), $td(''), $td(count($zs), true), $td(''), $td($T[0], true), $td($e2($T[1]), true), $td(''), $td('')], 'ltot');
        break;

    // ============ CRÈDITS DE LES BOTIGUES (2.789.7) ============
    case 'cre':
        require_once __DIR__ . '/inc/facwin_taules.php'; require_once __DIR__ . '/inc/credits.php';
        $est = in_array($g['est'] ?? '', ['C', 'T'], true) ? (string)$g['est'] : ''; $res = !empty($g['res']);
        $net = fn(string $x) => mb_strtoupper(strtr($x, ['à' => 'a', 'á' => 'a', 'è' => 'e', 'é' => 'e', 'í' => 'i', 'ï' => 'i', 'ò' => 'o', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'À' => 'A', 'Á' => 'A', 'È' => 'E', 'É' => 'E', 'Í' => 'I', 'Ï' => 'I', 'Ò' => 'O', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U']));
        $busca = $net(trim((string)($g['nom'] ?? '')));
        $jaC = []; if ($est !== 'C') foreach (cre_repetits($tdas) as [$t, $k]) $jaC[$t . '#' . $k] = true;   // ja consten pagats: no surten com a pendents
        $fich = []; foreach (q('SELECT tienda, cli_cod, cli_nom FROM t12cli WHERE ' . $bw) as $r) $fich[(int)$r['tienda'] . '|' . (int)$r['cli_cod']] = trim((string)$r['cli_nom']);
        $rs = [];
        foreach (q('SELECT * FROM t44cre WHERE ' . $bw . ' AND g_fec BETWEEN ? AND ?' . ($est === '' ? ' AND COALESCE(g_sal, 0) > 0 AND ' . CRE_PEND : ($est === 'C' ? " AND g_pag = 'C'" : '')) . ' ORDER BY g_fec, g_doc', [$des, $fin]) as $r) {
            $c = cre_cobrat($r); if (!$c && isset($jaC[(int)$r['tienda'] . '#' . cre_clau($r)])) continue;
            $n = trim((string)$r['g_nomc']); if ($n === '') $n = $fich[(int)$r['tienda'] . '|' . (int)$r['g_cli']] ?? '#' . (int)$r['g_cli'];
            if ($busca !== '' && !str_contains($net($n), $busca)) continue;
            $rs[] = [(int)$r['tienda'], $n, $net($n), (string)$r['g_fec'], (int)$r['g_doc'], $r['g_numz'], (float)$r['g_tot'], $c ? 0.0 : (float)$r['g_sal'], $c, trim((string)$r['g_any']) === 'E' ? 0 : (int)substr((string)$r['g_fec'], 0, 4)];
        }
        if (!$res && count($rs) > 6000) { $sub .= ' · ' . t('Massa crèdits: només el total de cada client'); $res = true; }
        usort($rs, fn($x, $y) => ($x[0] <=> $y[0]) ?: strcmp($x[2], $y[2]) ?: strcmp($x[3], $y[3]) ?: ($x[4] <=> $y[4]));
        if ($des === '1990-01-01') $sub = t('Fins al') . ' ' . $dm($fin) . ($tdas ? ' · ' . t('Botigues') . ' ' . implode(', ', $tdas) : ' · ' . t('Totes les botigues')) . ($res && count($rs) > 6000 ? ' · ' . t('Massa crèdits: només el total de cada client') : '');
        $sub .= ' · ' . t($est === '' ? 'Pendents de cobrar' : ($est === 'C' ? 'Cobrats' : 'Tots')) . ($busca !== '' ? ' · «' . trim((string)$g['nom']) . '»' : '');
        // 2.789.9 (16/12/2026, l'usuari: «estos tickets ¿se pueden ver de lo que están hechos?»): què porta cada tiquet (t21lin; n'hi ha des del 2022)
        $que = [];
        if (!$res && !empty($g['det'])) {
            $per = []; foreach ($rs as $r) if ($r[9] > 0) $per[$r[0] . '|' . $r[9]][(int)$r[5] . '|' . $r[4]] = '(tpv_z = ' . (int)$r[5] . ' AND tpv_doc = ' . $r[4] . ')';
            foreach ($per as $k => $l) { [$t, $y] = array_map('intval', explode('|', (string)$k));
                foreach (array_chunk($l, 150) as $tros) foreach (q('SELECT tpv_z, tpv_doc, tpv_fec, tpv_des, tpv_can FROM t21lin WHERE tienda = ? AND `any` = ? AND (' . implode(' OR ', $tros) . ') ORDER BY tpv_z, tpv_doc, tpv_num', [$t, $y]) as $x)
                    $que[$t . '|' . (int)$x['tpv_z'] . '|' . (int)$x['tpv_doc'] . '|' . substr((string)$x['tpv_fec'], 0, 10)][] = $q3($x['tpv_can']) . ' ' . trim((string)$x['tpv_des']); }
        }
        $hd = ['TDA.' => 11, 'CLIENT' => 0, 'DATA' => 24, 'TIQUET' => 20, 'Z' => 16, 'IMPORT' => 24, 'PENDENT' => 24, 'ESTAT' => 24];
        $T = [0, 0.0, 0.0]; $bot = null; $tanca = function (string $txt, array $a, string $cls) use (&$bot, $fila, $td, $e2) { return $fila([$td($cls === 'ltot' ? '' : $bot), $td($txt), $td(''), $td($a[0], true), $td(''), $td($e2($a[1]), true), $td($e2($a[2]), true), $td('')], $cls); };   // 2.789.9 (l'usuari: «han de tener el número delante de la tienda»)
        $cli = null; $B = $C = $T;
        $fiC = function () use (&$files, &$C, &$cli, $res, $tanca) { if ($cli !== null && ($res || $C[0] > 1)) $files[] = $tanca($res ? $cli : t('Total') . ' ' . $cli, $C, $res ? '' : 'lsub'); };
        foreach ($rs as [$t, $n, $nn, $f, $d, $z, $imp, $pen, $c, $y]) {
            if ($bot !== $t || $cli === null || $net($cli) !== $nn) { $fiC(); $C = [0, 0.0, 0.0]; $cli = $n; }
            if ($bot !== $t) { if ($bot !== null) $files[] = $tanca(t('Subtotal') . ' ' . $nomB($bot), $B, 'lsub'); $bot = $t; $B = [0, 0.0, 0.0]; $files[] = $fila(['<td colspan="8">' . h($nomB($t)) . '</td>'], 'lgrup'); }
            foreach ([&$C, &$B, &$T] as &$a) { $a[0]++; $a[1] += $imp; $a[2] += $pen; } unset($a);
            if (!$res) $files[] = $fila([$td($t), $td($n), $td($dm($f)), $td($d, true), $td($q3($z), true), $td($e2($imp), true), $td($c ? '' : $e2($pen), true), $td(t($c ? 'Cobrat' : 'Pendent'))]);
            if (!$res && !empty($g['det'])) { $ls = ['']; $i = 0;   // diverses files si no hi cap
                foreach ($que[$t . '|' . (int)$z . '|' . $d . '|' . substr($f, 0, 10)] ?? [t('(el detall no està guardat)')] as $x) { if ($ls[$i] !== '' && mb_strlen($ls[$i] . ' · ' . $x) > 75) $ls[++$i] = ''; $ls[$i] .= ($ls[$i] !== '' ? ' · ' : '') . $x; }
                foreach ($ls as $x) $files[] = $fila([$td(''), '<td colspan="7" style="padding-left:6mm">' . h($x) . '</td>']); }
        }
        $fiC(); if ($bot !== null) { $files[] = $tanca(t('Subtotal') . ' ' . $nomB($bot), $B, 'lsub'); $files[] = $tanca(t('TOTAL'), $T, 'ltot'); }
        break;
    }
} catch (Throwable $e) { error_log('erpweb informes_vendes ' . $inf . ': ' . $e->getMessage() . ' @' . $e->getLine()); $err = motivo_bd($e); }

// ---- pàgines (com els altres llistats de FACWIN) ----
$ncol = count($hd); $i0 = 0;
$cols = '<colgroup>' . implode('', array_map(fn($w) => $w ? '<col style="width:' . $w . 'mm">' : '<col>', $hd)) . '</colgroup><thead><tr>'
      . implode('', array_map(function ($x) use (&$i0) { $c = $i0++; return '<th' . ($c >= 1 && !in_array($x, ['DESCRIPCIÓ', 'BOTIGA', 'CLIENT', 'CAIXER/A', 'CONCEPTE', 'TIPUS', 'HORA', '', 'TREBALLADOR/A', 'DATA', 'ENTRADA', 'SORTIDA', 'REFERÈNCIA', 'DIA', 'ESTAT'], true) ? ' class="n"' : '') . '>' . h(t($x)) . '</th>'; }, array_keys($hd))) . '</tr></thead>';
$ara = date('d/m/Y') . '   ' . date('H:i');
$empN = (string)(ficha_empresa()['em_nom'] ?? '');
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1></div><div class="lemp"><span>' . h($empN) . '</span><span>' . h($ara) . '</span></div><div class="lsub">' . h($sub) . '</div>'
    . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$pagines = llistat_pagines($cap, $files, $land ? 34 : 52);
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="' . max(1, $ncol) . '">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol, '.ll td,.ll th{font-size:8pt}' . (!empty($petit) ? '.ll td,.ll th{font-size:6.4pt;padding-left:.2mm;padding-right:.3mm}' : ''), $land ? 297 : 210, $land ? 210 : 297);
