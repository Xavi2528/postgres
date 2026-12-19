<?php
// 2.303 (02/12/2026, l'usuari: «una pantalla que le daremos una dirección fija, por ejemplo dominio/pantalla/oficina»):
// PANTALLA DEL DIA A DIA de les botigues, a una adreça fixa (/pantalla/oficina, regla al .htaccess de l'arrel) per tenir-la oberta
// en una tele o un ordinador. L'usuari va triar: Vendes del dia + Encàrrecs + Avisos i incidències, i que la vegi
// QUALSEVOL que tingui l'enllaç (sense clau). Per això no surten telèfons ni noms sencers dels clients.
// 2.304 (l'usuari): a sota de les vendes, TRES COLUMNES que es desplacen amb el ratolí i en clicar obren una finestra:
//   - esquerra TIQUETS d'avui (a sobre es tria la botiga) → capçalera i línies del tiquet (t21cab / t21lin);
//   - al mig INCIDÈNCIES obertes (nom, botiga i el color del concepte) + els avisos (Z d'ahir, diades/ofertes) → detall;
//   - dreta ENCÀRRECS (a sobre botiga i Manuals / Tots, Avui / Demà) → títol de l'encàrrec i les seves línies (t71enc / t71encl).
//   - Es refresca sola cada minut (?f=dades torna el JSON; ?f=tiq i ?f=enc el detall).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/artcontrol.php';
require __DIR__ . '/inc/festes.php';

const PANTALLES = ['oficina' => 'Oficina'];
const PT_CONC = ['urg' => ['Urgent', '#ffd6d6', '#c00'], 'imp' => ['Important', '#ffe4c4', '#e07b00'], 'avis' => ['Avís', '#fff6c2', '#c9a400'], 'inf' => ['Informe', '#dcebfb', '#3a78c2']];
$v = strtolower((string)($_GET['v'] ?? 'oficina'));
if (!isset(PANTALLES[$v])) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('Aquesta pantalla no existeix.'); }

function pt_e2($x): string { return number_format((float)$x, 2, ',', '.'); }
function pt_q3($x): string { $x = (float)$x; return abs($x - round($x)) < 0.0005 ? number_format($x, 0, ',', '.') : rtrim(rtrim(number_format($x, 3, ',', '.'), '0'), ','); }
/** «9:05», «09:05:33» → minuts del dia (o null). */
function pt_min(string $h): ?int { return preg_match('/^(\d{1,2}):(\d{2})/', trim($h), $m) ? (int)$m[1] * 60 + (int)$m[2] : null; }
/** Només el primer nom del client (la pantalla la pot veure tothom). */
function pt_nom1(string $n): string { $n = trim($n); return $n === '' ? '—' : mb_substr((string)strtok($n, ' '), 0, 18); }
function pt_noms(): array { static $n = null; if ($n !== null) return $n; $n = []; try { foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $n[(int)$r['em_cod']] = trim((string)$r['em_nom']); } catch (Throwable $x) {} return $n; }
function pt_nomB(int $t): string { $n = pt_noms(); return ($n[$t] ?? '') !== '' ? $n[$t] : 'Botiga ' . $t; }
function pt_enc_alb(): bool { static $b = null; if ($b === null) { try { $b = (bool)q1("SELECT 1 x FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'enc_alb'"); } catch (Throwable $x) { $b = false; } } return $b; }

function pt_dades(): array {
    // 2.351: abans de llegir les incidències, l'avís de la nit dels missatges no llegits (dies ja acabats)
    try { require_once __DIR__ . '/inc/missatges.php'; msg_revisar_dies(); } catch (Throwable $x) { error_log('pantalla missatges: ' . $x->getMessage()); }
    $avui = date('Y-m-d'); $dema = date('Y-m-d', strtotime('+1 day')); $ahir = date('Y-m-d', strtotime('-1 day'));
    // (l'usuari: «cangirabent solo trabaja recibiendo datos») si avui no hi ha cap tiquet, vendes i tiquets del DARRER DIA que en té
    $dv = $avui; try { $dv = (string)(q1('SELECT MAX(tpv_fec) f FROM t21cab WHERE tienda > 0 AND tpv_fec <= ?', [$avui])['f'] ?? '') ?: $avui; } catch (Throwable $x) {}
    // 2.492 (l'usuari: «la comparativa ho podem posar a l'empresa: 1 = el mateix dia de la setmana passada; 4 o 6 = la mitjana dels
    // últims 4 o 6 mateixos dies de la setmana») → Empresa › Caixa › Comparativa de caixa (em_comp, 1–12)
    // 2.832 (19/12/2026, usuari: "la media de las cuatro ultimas semanas"): de serie 4. em_compm = el que es tria a Empresa; em_comp (abans, de serie 1) nomes val si era mes gran que 1
    $nComp = 0; foreach (['em_compm' => 1, 'em_comp' => 2] as $k => $min) if (!$nComp) try { $v = (int)(q1("SELECT $k v FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1", [(string)(cfg('empresa') ?? '1')])['v'] ?? 0); if ($v >= $min) $nComp = min(12, $v); } catch (Throwable $x) {}
    $nComp = $nComp ?: 4;
    // 2.832: les festes no compten; i si avui és festa entre setmana, es compara amb les darreres festes entre setmana (inc/festes.php)
    $loc = []; try { $loc = festes_llegeix((string)(q1('SELECT em_festes v FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')])['v'] ?? '')); } catch (Throwable $x) {}
    $fesAvui = es_festa_setmana($dv, 0, $loc);
    $ara = $dv === $avui ? (int)date('G') * 60 + (int)date('i') : 24 * 60;   // un dia passat es compara sencer
    $tTiq = (int)($_GET['tt'] ?? 0); $tEnc = (int)($_GET['te'] ?? 0); $man = ($_GET['man'] ?? '') === '1'; $deO = ($_GET['de'] ?? '') === 'dema' ? 1 : max(-60, min(60, (int)($_GET['de'] ?? 0))); $dEnc = date('Y-m-d', strtotime($deO . ' days'));   // 2.482: fletxes ◀ ▶ (dies des d'avui)

    // ---- VENDES ----
    $bots = [];
    try { foreach (q('SELECT DISTINCT tienda FROM t21cab WHERE tienda > 0 AND tpv_fec BETWEEN ? AND ? ORDER BY 1', [date('Y-m-d', strtotime('-14 days')), $avui]) as $r) $bots[(int)$r['tienda']] = true; }
    catch (Throwable $x) { error_log('pantalla vendes: ' . $x->getMessage()); }
    $ven = []; $nou = fn(int $t) => ['t' => $t, 'n' => pt_nomB($t), 'imp' => 0.0, 'tiq' => 0, 'ult' => '', 'ant' => 0.0];
    foreach (array_keys($bots) as $t) $ven[$t] = $nou($t);
    try {
        foreach (q("SELECT tienda, COUNT(*) n, SUM(" . tic_tot() . ") t, TIME_FORMAT(MAX(CAST(TRIM(tpv_hor) AS TIME)), '%H:%i:%s') u FROM t21cab WHERE tpv_fec = ? AND tienda > 0 GROUP BY tienda", [$dv]) as $r) {
            $t = (int)$r['tienda']; $ven[$t] ??= $nou($t);
            $ven[$t]['imp'] = (float)$r['t']; $ven[$t]['tiq'] = (int)$r['n']; $ven[$t]['ult'] = substr(trim((string)$r['u']), 0, 8);   // 2.341 (l'usuari): amb els segons
        }
        // 2.341 (l'usuari: «el reloj que marca último no se actualiza»): botigues amb tpvwin → darrer contacte del programa conexion_fleca360
        // vist = NOW() de la base de dades (pot anar en una altra zona horària): es mira quants segons fa i l'hora es fa amb el rellotge del PHP
        try { foreach (q('SELECT botiga, TIMESTAMPDIFF(SECOND, MAX(vist), NOW()) fa FROM tpvwin_agent WHERE token_h IS NOT NULL GROUP BY botiga') as $r) { $t = (int)$r['botiga']; if (!isset($ven[$t]) || $r['fa'] === null) continue;
            $ts = time() - (int)$r['fa']; $ven[$t]['con'] = date(date('Y-m-d', $ts) === $avui ? 'H:i:s' : 'd/m H:i', $ts); $ven[$t]['off'] = (int)$r['fa'] > 90 ? 1 : 0; } }
        catch (Throwable $x) {}
        // mateix dia de la setmana passada (o la mitjana dels últims N), fins a la mateixa hora
        // 2.832: per a cada botiga, els $nComp darrers dies bons en què va vendre (un dia tancat o sense dades no compta)
        $cand = []; $tots = []; foreach (array_keys($ven) as $t) { $cand[$t] = festes_candidats($dv, (int)$t, $loc, $nComp); foreach ($cand[$t] as $x) $tots[$x] = true; }
        $hi = []; if ($tots) foreach (q('SELECT tienda, tpv_fec f FROM t21cab WHERE tpv_fec IN (' . implode(',', array_fill(0, count($tots), '?')) . ') AND tienda > 0 GROUP BY tienda, tpv_fec', array_keys($tots)) as $r) $hi[(int)$r['tienda']][substr((string)$r['f'], 0, 10)] = true;
        $tri = []; $dies4 = []; foreach ($cand as $t => $ds) { $tri[$t] = array_slice(array_values(array_filter($ds, fn($x) => isset($hi[$t][$x]))), 0, $nComp); foreach ($tri[$t] as $x) $dies4[$x] = true; $ven[$t]['cf'] = es_festa_setmana($dv, (int)$t, $loc) ? 1 : 0; $ven[$t]['cn'] = count($tri[$t]); $ven[$t]['cd'] = implode(', ', array_map(fn($x) => date('d/m/y', strtotime($x)), $tri[$t])); }
        if ($dies4) foreach (q('SELECT tienda, tpv_fec f, tpv_hor h, ' . tic_tot() . ' t FROM t21cab WHERE tpv_fec IN (' . implode(',', array_fill(0, count($dies4), '?')) . ') AND tienda > 0', array_keys($dies4)) as $r) {
            $t = (int)$r['tienda']; if (!in_array(substr((string)$r['f'], 0, 10), $tri[$t] ?? [], true)) continue;
            $m = pt_min((string)$r['h']); if ($m !== null && $m <= $ara) $ven[$t]['ant'] += (float)$r['t'] / count($tri[$t]);
        }
    } catch (Throwable $x) { error_log('pantalla vendes: ' . $x->getMessage()); }
    ksort($ven);
    // 2.477 (l'usuari: «si tanca la Z es posa vermella»): la Z de l'últim tiquet de la botiga ja està tancada?
    foreach ($ven as $t => $r) {
        try {
            $u = q1('SELECT `any` a, tpv_z z FROM t21cab WHERE tienda = ? AND tpv_fec >= ? ORDER BY `any` DESC, tpv_z DESC LIMIT 1', [$t, date('Y-m-d', strtotime('-14 days'))]);
            // 2.478 (l'usuari: «en vermell és quan ha fet la Z, només surt el mateix dia»): només si la Z s'ha tancat avui
            $ven[$t]['z'] = $u ? (int)$u['z'] : 0;   // 2.481 (l'usuari): la Z va al quadre de la botiga
            // 2.483 (l'usuari: «quan no quadri la Z amb l'import, un botó a dalt a la dreta per veure les dates i totals de la Z»):
            // la Z té tiquets d'un altre dia, o tancada amb un nombre de tiquets diferent dels que hi ha a la base
            $ven[$t]['zd'] = 0;
            if ($u) {
                $zi = q1('SELECT COUNT(DISTINCT tpv_fec) d, COUNT(*) n FROM t21cab WHERE tienda = ? AND `any` = ? AND tpv_z = ?', [$t, (int)$u['a'], (int)$u['z']]);
                $zc = q1('SELECT num_tic FROM t24cie WHERE tienda = ? AND `any` = ? AND num_z = ? AND num_fec IS NOT NULL LIMIT 1', [$t, (int)$u['a'], (int)$u['z']]);
                if ((int)($zi['d'] ?? 0) > 1 || ($zc && (int)$zc['num_tic'] !== (int)($zi['n'] ?? 0))) { $ven[$t]['zd'] = 1; $ven[$t]['zk'] = $t . '|' . (int)$u['a'] . '|' . (int)$u['z']; }
            }
            $ven[$t]['tz'] = $u && q1('SELECT 1 x FROM t24cie WHERE tienda = ? AND `any` = ? AND num_z = ? AND DATE(num_fec) = ? LIMIT 1', [$t, (int)$u['a'], (int)$u['z'], $avui]) ? 1 : 0;
        } catch (Throwable $x) { $ven[$t]['tz'] = 0; }
    }
    $pc =fn($a, $b) => $b > 0 ? (int)round(($a - $b) / $b * 100) : null;
    $tot = ['imp' => 0.0, 'tiq' => 0, 'ant' => 0.0]; $vo = [];
    foreach ($ven as $r) {
        // 2.479/2.481 (l'usuari: «si no té dades no compta ni a la suma total» · «han de sortir les botigues encara que no tinguin dades, en taronja»)
        $buida = (int)$r['tiq'] === 0;
        if (!$buida) { $tot['imp'] += $r['imp']; $tot['tiq'] += $r['tiq']; $tot['ant'] += $r['ant']; }
        $vo[] = ['t' => $r['t'], 'n' => $r['n'], 'imp' => pt_e2($r['imp']), 'tiq' => $r['tiq'], 'ult' => $r['ult'], 'con' => $r['con'] ?? '', 'off' => $r['off'] ?? 0, 'tz' => $r['tz'] ?? 0, 'z' => $r['z'] ?? 0, 'zd' => $r['zd'] ?? 0, 'zk' => $r['zk'] ?? '', 'bu' => $buida ? 1 : 0, 'cf' => $r['cf'] ?? 0, 'cn' => $r['cn'] ?? 0, 'cd' => $r['cd'] ?? '', 'ant' => pt_e2($r['ant']), 'pc' => $pc($r['imp'], $r['ant'])];
    }
    $to = ['imp' => pt_e2($tot['imp']), 'tiq' => $tot['tiq'], 'ant' => pt_e2($tot['ant']), 'pc' => $pc($tot['imp'], $tot['ant'])];

    // ---- TIQUETS d'avui de la botiga triada (0 = totes) ----
    $tq = [];
    try {
        $w = 'tpv_fec = ? AND tienda > 0'; $p = [$dv]; if ($tTiq > 0) { $w .= ' AND tienda = ?'; $p[] = $tTiq; }
        foreach (q("SELECT tienda, tpv_z z, tpv_doc d, tpv_hor h, tpv_nom c, " . tic_tot() . " t FROM t21cab WHERE $w ORDER BY CAST(TRIM(tpv_hor) AS TIME) DESC, tpv_doc DESC LIMIT 300", $p) as $r)
            $tq[] = ['k' => (int)$r['tienda'] . '|' . (int)$r['z'] . '|' . (int)$r['d'] . '|' . $dv, 'b' => pt_nomB((int)$r['tienda']), 'd' => (int)$r['d'], 'h' => substr(trim((string)$r['h']), 0, 8), 'c' => mb_substr(trim((string)$r['c']), 0, 16), 't' => pt_e2($r['t'])];
        // 2.350 (l'usuari: «cuando cierran la Z, es una línea después del último tiquet hecho, y la lista sigue»): cada Z tancada (t24cie)
        // surt com una línia just a sobre de l'últim tiquet d'aquella Z (la llista va de més nou a més vell); els tiquets nous queden a sobre
        $zt = [];
        try { $w = 'tienda > 0 AND num_fec BETWEEN ? AND ?'; $p = [$dv, date('Y-m-d', strtotime($dv . ' +1 day'))];   // (una Z tancada passada la mitjanit és del dia següent)
              if ($tTiq > 0) { $w .= ' AND tienda = ?'; $p[] = $tTiq; }
              foreach (q("SELECT tienda, `any` y, num_z z, num_fec f, num_hor h, COALESCE(num_tic, 0) n, COALESCE(tic_tot, 0) t FROM t24cie WHERE $w", $p) as $r)
                  $zt[(int)$r['tienda'] . '|' . (int)$r['z']] = ['zt' => 1, 'z' => (int)$r['z'], 'k' => (int)$r['tienda'] . '|' . (int)$r['y'] . '|' . (int)$r['z'], 'b' => pt_nomB((int)$r['tienda']), 'h' => substr(trim((string)$r['h']), 0, 8),
                      'f' => (string)$r['f'] !== $dv ? date('d/m', strtotime((string)$r['f'])) : '', 'n' => (int)$r['n'], 't' => pt_e2($r['t'])]; }
        catch (Throwable $x) { error_log('pantalla Z tancades: ' . $x->getMessage()); }
        if ($zt) {
            $o = [];
            foreach ($tq as $t) { [$tb, $tz] = explode('|', $t['k']); $kz = $tb . '|' . $tz;
                if (isset($zt[$kz])) { $o[] = $zt[$kz]; unset($zt[$kz]); }
                $o[] = $t; }
            $tq = $o;
        }
    } catch (Throwable $x) { error_log('pantalla tiquets: ' . $x->getMessage()); }

    // ---- ENCÀRRECS del dia triat (avui / demà), botiga, manuals o tots ----
    $enc = []; $ecomp = ['p' => 0, 'pr' => 0, 's' => 0];
    try {
        $w = 'e.tpv_fec = ? AND e.tienda > 0'; $p = [$dEnc];
        if ($tEnc > 0) { $w .= ' AND e.tienda = ?'; $p[] = $tEnc; }
        if ($man) $w .= " AND COALESCE(e.tpv_dia, '') <> 'SI'";
        $ea = pt_enc_alb();
        $sql = "SELECT e.tienda, e.`any` y, e.tpv_doc doc, e.tpv_hor h, e.tpv_nomc nc, (CASE WHEN e.tpv_dia = 'SI' THEN 1 ELSE 0 END) pl, (CASE WHEN COALESCE(e.tpv_tic, '') <> '' THEN 1 ELSE 0 END) ser, "
             . ($ea ? '(CASE WHEN a.alb_num IS NOT NULL THEN 1 ELSE 0 END)' : '0') . ' prep,
                (SELECT COUNT(*) FROM t71encl l WHERE l.tienda = e.tienda AND l.`any` = e.`any` AND l.tpv_doc = e.tpv_doc) nl FROM t71enc e '
             . ($ea ? 'LEFT JOIN enc_alb x ON x.tienda = e.tienda AND x.`any` = e.`any` AND x.tpv_doc = e.tpv_doc LEFT JOIN albcab a ON a.`any` = x.alb_any AND a.alb_clave = x.alb_clave ' : '')
             . "WHERE $w ORDER BY e.tpv_hor IS NULL, CAST(TRIM(e.tpv_hor) AS TIME), e.tienda, e.tpv_doc LIMIT 400";
        foreach (q($sql, $p) as $r) {
            $st = $r['ser'] ? 's' : ($r['prep'] ? 'pr' : 'p'); $ecomp[$st]++;
            $enc[] = ['k' => (int)$r['tienda'] . '|' . (int)$r['y'] . '|' . (int)$r['doc'], 'b' => pt_nomB((int)$r['tienda']), 'h' => substr(trim((string)$r['h']), 0, 5),
                      'c' => pt_nom1((string)$r['nc']), 'nl' => (int)$r['nl'], 'st' => $st, 'pl' => (int)$r['pl']];
        }
    } catch (Throwable $x) { error_log('pantalla encarrecs: ' . $x->getMessage()); }

    // ---- INCIDÈNCIES obertes (Treballadors › Incidències): nom, botiga i color ----
    $inc = [];
    try {
        $tieTreb = []; try { foreach (q('SELECT g_cod, MIN(g_tie) t FROM t13ten GROUP BY g_cod') as $r) $tieTreb[(int)$r['g_cod']] = (int)$r['t']; } catch (Throwable $x) {}
        pt_inc_cols();
        foreach (q("SELECT id, conc, tip, cod, nom, data_ini FROM incid_treb WHERE data_ini <= ? AND (data_fi IS NULL OR data_fi >= ?) AND COALESCE(estat, '') = '' AND COALESCE(per, '') = ''
                    ORDER BY FIELD(COALESCE(conc, 'avis'), 'urg', 'imp', 'avis', 'inf'), data_ini DESC LIMIT 200", [$avui, $avui]) as $r) {
            $tip = (string)$r['tip']; $bot = '';
            if ($tip === 'tie') $bot = pt_nomB((int)$r['cod']);
            elseif ($tip === 'treb' && !empty($tieTreb[(int)$r['cod']])) $bot = pt_nomB($tieTreb[(int)$r['cod']]);
            elseif ($tip === 'ofi') $bot = 'Oficina';
            elseif ($tip === 'obr') $bot = 'Obrador';
            $c = isset(PT_CONC[(string)$r['conc']]) ? (string)$r['conc'] : 'avis';
            $inc[] = ['id' => (int)$r['id'], 'c' => $c, 'n' => $tip === 'tie' ? 'Botiga' : trim((string)$r['nom']), 'b' => $bot, 'd' => date('d/m', strtotime((string)$r['data_ini']))];
        }
    } catch (Throwable $x) { /* sense taula d'incidències */ }

    // ---- AVISOS automàtics ----
    $av = [];
    try {
        $ambZ = array_map('intval', array_column(q('SELECT DISTINCT tienda FROM t24cie WHERE num_fec = ?', [$ahir]), 'tienda'));
        foreach (q('SELECT tienda, COUNT(*) n FROM t21cab WHERE tpv_fec = ? AND tienda > 0 GROUP BY tienda', [$ahir]) as $r)
            if (!in_array((int)$r['tienda'], $ambZ, true)) $av[] = ['n' => 'imp', 'tx' => pt_nomB((int)$r['tienda']) . ': no consta la Z d\'ahir (' . (int)$r['n'] . ' tiquets).', 'esb' => 1];
    } catch (Throwable $x) { error_log('pantalla Z: ' . $x->getMessage()); }
    try {
        // 2.429 (l'usuari: «de la diada a encàrrecs me'n surten 17 i a incidències només 7»): com la caixa i la fitxa (2.426), el control va
        // de la primera a la darrera data (dies d'encàrrec Del dia–Al dia i dies de recollida); abans només Del dia–Al dia i no es comptaven
        // els encàrrecs per recollir després de «Al dia»
        foreach (q("SELECT c.art_cod, c.tipus, LEAST(c.fec1, COALESCE(c.rec1, c.fec1)) fec1, IF(c.fec2 IS NULL, NULL, GREATEST(c.fec2, COALESCE(c.rec2, c.fec2))) fec2, c.maxim, a.art_des FROM art_control c LEFT JOIN articles a ON a.art_cod = c.art_cod
                    WHERE c.tipus IN ('D', 'O') AND LEAST(c.fec1, COALESCE(c.rec1, c.fec1)) <= ? AND (c.fec2 IS NULL OR GREATEST(c.fec2, COALESCE(c.rec2, c.fec2)) >= ?) AND COALESCE(c.maxim, 0) > 0", [$avui, $avui]) as $r) {
            $pt = actl_portat((int)$r['art_cod'], (string)$r['fec1'], (string)($r['fec2'] ?: '2100-12-31'));
            $mx = (float)$r['maxim']; $q = $mx - $pt['tot']; $f = $pt['tot'] / $mx;
            $av[] = ['n' => $f >= 1 ? 'urg' : ($f >= 0.9 ? 'imp' : 'inf'), 'tx' => ($r['tipus'] === 'D' ? 'Diada' : 'Oferta') . ' ' . trim((string)$r['art_des']) . ': ' . pt_q3($pt['tot']) . ' de ' . pt_q3($mx)
                     . ($q > 0 ? ' · en queden ' . pt_q3($q) : ' · ja s\'ha arribat al màxim')];
        }
    } catch (Throwable $x) { error_log('pantalla diades: ' . $x->getMessage()); }
    // 2.319 (l'usuari: «si le clicamos tendría de tener un borrar aviso»): cada avís té la seva clau (el text sense xifres);
    // els esborrats avui no surten (a totes les pantalles); demà, si encara passa, torna a sortir
    $trets = pt_trets();
    // (l'usuari) el de les diades no s'esborra: s'actualitza amb la quantitat i marxa sol amb les dates del compost
    foreach ($av as $i => $a) { if (empty($a['esb'])) continue; $av[$i]['k'] = pt_clau_avis($a['tx']); if (isset($trets[$av[$i]['k']])) unset($av[$i]); }
    $av = array_values($av);

    $dies = ['diumenge', 'dilluns', 'dimarts', 'dimecres', 'dijous', 'divendres', 'dissabte'];
    $bl = []; foreach (pt_noms() as $k => $n) $bl[$k] = $n !== '' ? $n : 'Botiga ' . $k;
    foreach (array_keys($bots) as $k) $bl[$k] ??= pt_nomB($k);
    ksort($bl);
    $wd = (int)date('w', strtotime($dv));
    return ['ok' => 1, 'ara' => date('H:i:s'), 'avui' => $dies[(int)date('w')] . ' ' . date('d/m/Y'), 'setd' => ($fesAvui ? 'la mitjana de les últimes ' . $nComp . ' festes entre setmana' : 'la mitjana dels últims ' . $nComp . ' ' . $dies[$wd] . ($wd === 0 || $wd === 6 ? 's' : '') . ' (sense les festes)'), 'compn' => $nComp, 'compf' => $fesAvui ? 1 : 0,
            'vdia' => $dv === $avui ? '' : $dies[$wd] . ' ' . date('d/m/Y', strtotime($dv)), 'fins' => $dv === $avui ? date('H:i') : '',
            'bots' => array_map(fn($k, $n) => ['t' => $k, 'n' => $n], array_keys($bl), array_values($bl)),
            'v' => $vo, 'vt' => $to, 'tq' => $tq, 'e' => $enc, 'ec' => $ecomp, 'edia' => ['Dg', 'Dl', 'Dt', 'Dc', 'Dj', 'Dv', 'Ds'][(int)date('w', strtotime($dEnc))] . ' ' . date('d/m', strtotime($dEnc)) . ($deO === 0 ? ' · avui' : ($deO === 1 ? ' · demà' : ($deO === -1 ? ' · ahir' : ''))), 'i' => $inc, 'av' => $av];
}

function pt_clau_avis(string $tx): string { return md5(preg_replace('/[\d.,]+/', '#', $tx)); }
function pt_trets_taula(): void { static $ok = false; if ($ok) return; ex('CREATE TABLE IF NOT EXISTS pantalla_avis_tret (dia DATE NOT NULL, clau CHAR(32) NOT NULL, creat DATETIME NULL, PRIMARY KEY (dia, clau)) ENGINE=InnoDB'); $ok = true; }
function pt_trets(): array { try { pt_trets_taula(); $o = []; foreach (q('SELECT clau FROM pantalla_avis_tret WHERE dia = CURDATE()') as $r) $o[(string)$r['clau']] = 1; return $o; } catch (Throwable $x) { return []; } }
function pt_treu_avis(string $k): array {
    if (!preg_match('/^[0-9a-f]{32}$/', $k)) return ['error' => 'Avís no vàlid.'];
    pt_trets_taula();
    ex('INSERT IGNORE INTO pantalla_avis_tret (dia, clau, creat) VALUES (CURDATE(), ?, NOW())', [$k]);
    ex('DELETE FROM pantalla_avis_tret WHERE dia < DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
    return ['ok' => 1];
}

/** Detall d'un tiquet d'avui: «botiga|z|doc». */
function pt_tiquet(string $k): array {
    if (!preg_match('/^(\d+)\|(\d+)\|(\d+)\|(\d{4}-\d{2}-\d{2})$/', $k, $m)) return ['error' => 'Tiquet no vàlid.'];
    if ($m[4] < date('Y-m-d', strtotime('-60 days'))) return ['error' => 'Tiquet massa antic.'];
    $p = [(int)$m[1], (int)$m[2], (int)$m[3], $m[4]];
    $c = q1('SELECT * FROM t21cab WHERE tienda = ? AND tpv_z = ? AND tpv_doc = ? AND tpv_fec = ? LIMIT 1', $p);
    if (!$c) return ['error' => 'Aquest tiquet no existeix.'];
    $cob = trim((string)($c['tpv_cob'] ?? ''));
    if ($cob !== '') { try { $tp = q1('SELECT * FROM t41tip WHERE g_cod = ? LIMIT 1', [$cob]); if ($tp) $cob = trim((string)($tp['g_des'] ?? $cob)); } catch (Throwable $x) {} }
    $ls = [];
    foreach (q('SELECT tpv_des, tpv_can, tpv_pre, tpv_imp FROM t21lin WHERE tienda = ? AND tpv_z = ? AND tpv_doc = ? AND tpv_fec = ? ORDER BY tpv_num', $p) as $l)
        $ls[] = ['d' => trim((string)$l['tpv_des']), 'q' => pt_q3($l['tpv_can']), 'p' => pt_e2($l['tpv_pre']), 'i' => pt_e2($l['tpv_imp'])];
    return ['ok' => 1, 'tit' => 'Tiquet ' . (int)$c['tpv_doc'], 'cap' => [
        ['Botiga', pt_nomB((int)$c['tienda'])], ['Dia i hora', date('d/m/Y', strtotime((string)$c['tpv_fec'])) . ' ' . substr(trim((string)$c['tpv_hor']), 0, 8) . ' · Z ' . (int)$c['tpv_z']], ['Caixer/a', trim((string)$c['tpv_nom'])],
        ['Cobrament', $cob === '' ? 'Efectiu' : $cob], ['Entregat', pt_e2($c['tpv_efe'] ?? 0) . ' €'], ['Canvi', pt_e2($c['tpv_can'] ?? 0) . ' €'], ['TOTAL', pt_e2(tic_tot_fila($c)) . ' €']],
        'hd' => ['Quant.', 'Descripció', 'Preu', 'Import'], 'ls' => array_map(fn($l) => [$l['q'], $l['d'], $l['p'], $l['i']], $ls)];
}
/** 2.350 (l'usuari: «si le damos a la línea Z, enseñará la Z entera con sus movimientos y descuadre si hay»): «botiga|any|z»,
 *  com l'Informe Tresoreria (tresoreria_imp.php): saldo anterior, efectiu, crèdit, cada moviment de caixa, total, sortida, canvi i quadrament. */
/** 2.483: dates i totals d'una Z (quan no quadra amb l'import del dia): per cada dia, tiquets, primera i última hora i import; i el que diu el tancament. */
function pt_zdies(string $k): array {
    if (!preg_match('/^(\d+)\|(\d+)\|(\d+)$/', $k, $m)) return ['error' => 'Z no vàlida.'];
    $id = [(int)$m[1], (int)$m[2], (int)$m[3]];
    $ls = []; $n = 0; $tot = 0.0;
    foreach (q("SELECT tpv_fec f, COUNT(*) n, SUM(" . tic_tot() . ") t, MIN(tpv_doc) d1, MAX(tpv_doc) d2, TIME_FORMAT(MIN(CAST(TRIM(tpv_hor) AS TIME)), '%H:%i') h1, TIME_FORMAT(MAX(CAST(TRIM(tpv_hor) AS TIME)), '%H:%i') h2
                FROM t21cab WHERE tienda = ? AND `any` = ? AND tpv_z = ? GROUP BY tpv_fec ORDER BY tpv_fec", $id) as $r) {
        $dw = ['Dg', 'Dl', 'Dt', 'Dc', 'Dj', 'Dv', 'Ds'][(int)date('w', strtotime((string)$r['f']))];
        $ls[] = [(string)(int)$r['n'], $dw . ' ' . date('d/m/Y', strtotime((string)$r['f'])) . ' · nº ' . (int)$r['d1'] . ((int)$r['d2'] !== (int)$r['d1'] ? '–' . (int)$r['d2'] : ''), $r['h1'] . ((string)$r['h2'] !== (string)$r['h1'] ? '–' . $r['h2'] : ''), pt_e2($r['t'])];
        $n += (int)$r['n']; $tot += (float)$r['t'];
    }
    if (!$ls) return ['error' => 'Aquesta Z no té tiquets.'];
    $c = q1('SELECT * FROM t24cie WHERE tienda = ? AND `any` = ? AND num_z = ? AND num_fec IS NOT NULL LIMIT 1', $id);
    $peu = [['Total tiquets a la base', $n . ' tiquets · ' . pt_e2($tot) . ' €']];
    $txt = [];
    if ($c) {
        $peu[] = ['Tancament de la Z', date('d/m/Y', strtotime((string)$c['num_fec'])) . ' ' . substr(trim((string)$c['num_hor']), 0, 5) . ' · ' . (int)$c['num_tic'] . ' tiquets · ' . pt_e2($c['tic_tot']) . ' €'];
        if ((int)$c['num_tic'] !== $n) $txt[] = '⚠ El tancament diu ' . (int)$c['num_tic'] . ' tiquets i a la base n\'hi ha' . $n . '.';
    } else $peu[] = ['Tancament de la Z', 'encara oberta'];
    if (count($ls) > 1) $txt[] = '⚠ Aquesta Z té tiquets de ' . count($ls) . ' dies diferents: el quadre només compta els del dia.';
    return ['ok' => 1, 'tit' => 'Z ' . $id[2] . ' · ' . pt_nomB($id[0]) . ' · dates i totals', 'cap' => [], 'txt' => $txt, 'hd' => ['Tiquets', 'Dia', 'Hores', 'Import'], 'ls' => $ls, 'peu' => $peu];
}
function pt_z(string $k): array {
    if (!preg_match('/^(\d+)\|(\d+)\|(\d+)$/', $k, $m)) return ['error' => 'Z no vàlida.'];
    $id = [(int)$m[1], (int)$m[2], (int)$m[3]];
    $c = q1('SELECT * FROM t24cie WHERE tienda = ? AND `any` = ? AND num_z = ? AND num_fec IS NOT NULL LIMIT 1', $id);
    if (!$c) return ['error' => 'Aquesta Z no està tancada.'];
    if ((string)$c['num_fec'] < date('Y-m-d', strtotime('-60 days'))) return ['error' => 'Z massa antiga.'];
    $ef = $c['tic_efe'] ?? null;
    if ($ef === null) { try { $ef = q1('SELECT SUM(CASE WHEN COALESCE(tpv_efe,0) < ' . tic_tot() . ' THEN GREATEST(COALESCE(tpv_efe,0),0) ELSE ' . tic_tot() . ' END) e FROM t21cab WHERE tienda = ? AND `any` = ? AND tpv_z = ?', $id)['e'] ?? 0; } catch (Throwable $x) { $ef = 0; } }
    $cai = ''; try { $cai = trim((string)(q1('SELECT g_des FROM trabajo WHERE g_cod = ?', [(int)$c['num_cai']])['g_des'] ?? '')); } catch (Throwable $x) {}
    $e = fn($x) => pt_e2($x) . ' €';
    $cap = [['Botiga', pt_nomB((int)$c['tienda'])], ['Tancada', date('d/m/Y', strtotime((string)$c['num_fec'])) . ' ' . substr(trim((string)$c['num_hor']), 0, 8)],
            ['Caixer/a', $cai !== '' ? pt_nom1($cai) : (string)$c['num_cai']], ['Tiquets', (string)(int)$c['num_tic']], ['Vendes', $e($c['tic_tot'])],
            ['Saldo anterior', $e($c['tic_zant'])], ['Efectiu', $e($ef)]];
    if ((float)($c['tic_cre'] ?? 0) != 0) $cap[] = ['Crèdit', $e($c['tic_cre'])];
    if ((float)($c['tic_por'] ?? 0) != 0) $cap[] = ['A compte', $e($c['tic_por'])];
    $ls = [];
    try {
        $tips = []; foreach (q('SELECT g_cod, MAX(g_des) d FROM t41tip WHERE tienda = ? GROUP BY g_cod', [$id[0]]) as $t) $tips[(int)$t['g_cod']] = trim((string)$t['d']);
        foreach (q('SELECT g_hor, g_cod, g_des, g_nom, g_tip, COALESCE(g_imp, 0) i FROM t42mov WHERE tienda = ? AND `any` = ? AND g_numz = ? ORDER BY g_fec, g_hor, g_doc', $id) as $x) {
            $sg = (int)$x['g_tip'] === 0 ? '+' : ((int)$x['g_tip'] === 1 ? '−' : '');
            $nm = ($tips[(int)$x['g_cod']] ?? '') ?: trim((string)$x['g_des']);
            $ds = trim((string)$x['g_nom']);
            $ls[] = [trim((string)$x['g_hor']), $sg . ' ' . $nm . ($ds !== '' && $ds !== $nm ? ' · ' . $ds : ''), pt_e2($x['i'])];
        }
    } catch (Throwable $x) { error_log('pantalla Z moviments: ' . $x->getMessage()); }
    $peu = [['TOTAL caixa', $e($c['tot_cai'])], ['Sortida', $e($c['tic_sal'])]];
    $txt = [];
    if ((float)($c['tic_can'] ?? 0) != 0) {
        $peu[] = ['Saldo', $e($c['tot_sal'])]; $peu[] = ['Canvi', $e($c['tic_can'])];
        $q = (float)$c['tic_cua'];
        $peu[] = [abs($q) < 0.005 ? 'Quadrament' : ($q > 0 ? 'DESQUADRAMENT NEGATIU' : 'DESQUADRAMENT POSITIU'), abs($q) < 0.005 ? 'quadra ✔' : $e(abs($q))];
        if (abs($q) >= 0.005) $txt[] = ($q > 0 ? '⚠ Falten ' : '⚠ Sobren ') . $e(abs($q)) . ' a la caixa.';
    }
    if (trim((string)($c['tic_des'] ?? '')) !== '') { $peu[] = ['Real', $e($c['tic_cua1'])]; $txt[] = trim((string)$c['tic_des']); }
    return ['ok' => 1, 'tit' => 'Z ' . (int)$c['num_z'] . ' · ' . pt_nomB((int)$c['tienda']), 'cap' => $cap, 'txt' => $txt, 'hd' => ['Hora', 'Moviment de caixa', 'Import'], 'ls' => $ls, 'peu' => $peu];
}
/** Detall d'un encàrrec: «botiga|any|doc» (títol i línies, sense telèfon ni imports). */
function pt_encarrec(string $k): array {
    if (!preg_match('/^(\d+)\|(\d+)\|(\d+)$/', $k, $m)) return ['error' => 'Encàrrec no vàlid.'];
    $id = [(int)$m[1], (int)$m[2], (int)$m[3]];
    $e = q1('SELECT * FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', $id);
    if (!$e) return ['error' => 'Aquest encàrrec no existeix.'];
    if ((string)$e['tpv_fec'] < date('Y-m-d', strtotime('-60 days'))) return ['error' => 'Encàrrec massa antic.'];
    $alb = '';
    if (pt_enc_alb()) { $x = q1('SELECT CONCAT(a.alb_serie, \'-\', a.alb_num) n FROM enc_alb x JOIN albcab a ON a.`any` = x.alb_any AND a.alb_clave = x.alb_clave WHERE x.tienda = ? AND x.`any` = ? AND x.tpv_doc = ?', $id); $alb = (string)($x['n'] ?? ''); }
    $tic = trim((string)($e['tpv_tic'] ?? ''));
    $est = $tic !== '' ? 'Servit (tiquet ' . $tic . ')' : ($alb !== '' ? 'Preparat (albarà ' . $alb . ')' : 'Pendent');
    // 2.548: aquesta pantalla s'obre sense contrasenya: fora el correu del client (línia «EMAIL …», partida cada 36 lletres) i els telèfons
    $txt = []; $mail = false;
    for ($i = 1; $i <= 12; $i++) {
        $l = trim((string)($e['tpv_des' . $i] ?? '')); if ($l === '') { $mail = false; continue; }
        if ($mail || str_starts_with($l, 'EMAIL ')) { $mail = mb_strlen($l) >= 36; continue; }
        $txt[] = trim((string)preg_replace(['/\S+@\S+/u', '/(?<!\d)(?:\+?34[ .-]?)?[6-9](?:[ .-]?\d){8}(?!\d)/'], '…', $l));
    }
    $notes = [];
    try { foreach (q('SELECT tpv_num, nota FROM `' . str_replace('`', '', (string)cfg('base')) . '_tpv`.tpw_encnotes WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', $id) as $n) $notes[(int)$n['tpv_num']] = trim((string)$n['nota']); } catch (Throwable $x) {}
    $ls = []; $i = 0;
    foreach (q('SELECT tpv_des, tpv_can FROM t71encl WHERE tienda = ? AND `any` = ? AND tpv_doc = ? ORDER BY tpv_num', $id) as $l) {
        $i++; $ls[] = [pt_q3($l['tpv_can']), trim((string)$l['tpv_des']) . (($notes[$i] ?? '') !== '' ? ' — ' . $notes[$i] : '')];
    }
    $cap = [['Botiga', pt_nomB((int)$e['tienda'])], ['Entrega', date('d/m/Y', strtotime((string)$e['tpv_fec'])) . (trim((string)$e['tpv_hor']) !== '' ? ' ' . substr(trim((string)$e['tpv_hor']), 0, 5) : '')],
            ['Client', pt_nom1((string)$e['tpv_nomc'])], ['Tipus', trim((string)$e['tpv_dia']) === 'SI' ? 'De plantilla' : 'Manual'], ['Estat', $est]];
    if ((int)($e['tpv_per'] ?? 0) > 0) $cap[] = ['Persones', (string)(int)$e['tpv_per']];
    return ['ok' => 1, 'tit' => 'Encàrrec ' . (int)$e['any'] . '-' . (int)$e['tpv_doc'], 'cap' => $cap, 'txt' => $txt, 'hd' => ['Quant.', 'Article'], 'ls' => $ls];
}
/** Detall d'una incidència oberta. */
// 2.321 (l'usuari): una incidència es pot donar per RESOLTA o ANUL·LAR des de la pantalla: data final = avui, estat R/A, i ja no surt
function pt_inc_cols(): void {
    static $ok = false; if ($ok) return; $ok = true;
    require_once __DIR__ . '/inc/incid.php'; incid_taules();
}
function pt_inc_tancar(int $id, string $e): array {
    if (!in_array($e, ['R', 'A'], true)) return ['error' => 'Acció no vàlida.'];
    pt_inc_cols();
    if (ex("UPDATE incid_treb SET estat = ?, tancat = NOW(), data_fi = CURDATE() WHERE id = ? AND COALESCE(estat, '') = '' AND COALESCE(per, '') = ''", [$e, $id]))
        try { incid_contesta(['nom' => trim((string)($_SESSION['usuari'] ?? '')) ?: 'Pantalla', 'treb' => (int)($_SESSION['treb'] ?? -1), 'lloc' => 'Pantalla', 'ter' => (int)($_SESSION['term'] ?? 0), 'B' => ''], $id, $e === 'R' ? '✔ Resolta' : '✖ Anul·lada', $e === 'R' ? 'T' : 'A'); } catch (Throwable $x) { error_log('pantalla incid hist: ' . $x->getMessage()); }   // 2.601: traçabilitat
    return ['ok' => 1];
}
function pt_incidencia(int $id): array {
    pt_inc_cols();
    $r = q1("SELECT * FROM incid_treb WHERE id = ? AND data_ini <= ? AND (data_fi IS NULL OR data_fi >= ?) AND COALESCE(estat, '') = '' AND COALESCE(per, '') = ''", [$id, date('Y-m-d'), date('Y-m-d')]);
    if (!$r) return ['error' => 'Aquesta incidència ja no està oberta.'];
    $c = PT_CONC[(string)$r['conc']] ?? PT_CONC['avis'];
    $tips = ['treb' => 'Treballador', 'cli' => 'Client', 'prov' => 'Proveïdor', 'tie' => 'Tenda', 'obr' => 'Obrador', 'ofi' => 'Oficina'];
    return ['ok' => 1, 'tit' => $c[0] . ' · ' . trim((string)$r['nom']), 'cap' => [['De', $tips[(string)$r['tip']] ?? ''], ['Nom', trim((string)$r['nom'])],
        ['Des de', date('d/m/Y', strtotime((string)$r['data_ini']))], ['Fins', $r['data_fi'] ? date('d/m/Y', strtotime((string)$r['data_fi'])) : 'oberta']],
        'txt' => [trim((string)$r['descr'])], 'ls' => [], 'inc' => (int)$r['id']];
}

$f = (string)($_GET['f'] ?? '');
if ($f !== '') {
    try {
        if ($f === 'dades') json_out(pt_dades());
        if ($f === 'tiq') json_out(pt_tiquet((string)($_GET['k'] ?? '')));
        if ($f === 'z') json_out(pt_z((string)($_GET['k'] ?? '')));
        if ($f === 'zdies') json_out(pt_zdies((string)($_GET['k'] ?? '')));
        if ($f === 'enc') json_out(pt_encarrec((string)($_GET['k'] ?? '')));
        if ($f === 'inc') json_out(pt_incidencia((int)($_GET['id'] ?? 0)));
        if ($f === 'inctanc' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') json_out(pt_inc_tancar((int)($_GET['id'] ?? 0), (string)($_GET['e'] ?? '')));
        if ($f === 'treu' &&($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') json_out(pt_treu_avis((string)($_GET['k'] ?? '')));
        json_out(['error' => 'f?']);
    } catch (Throwable $e) { error_log('erpweb pantalla: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : 'No es poden llegir les dades.']); }
}

$emp = ''; try { $emp = trim((string)(q1('SELECT em_nom FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')])['em_nom'] ?? '')); } catch (Throwable $e) {}
?><!doctype html>
<html lang="ca" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Pantalla <?= h(PANTALLES[$v]) ?> · fleca360</title>
<style>
*{box-sizing:border-box}
html,body{margin:0;height:100%;background:#f4f1ea;color:#000;font:16px/1.3 system-ui,"Segoe UI",Arial,sans-serif}
body{display:flex;flex-direction:column;font-size:clamp(14px,1.05vw,22px);overflow:hidden}
header{display:flex;align-items:center;gap:1em;padding:.4em 1em;background:#fff;border-bottom:3px solid #e07b00}
header h1{margin:0;font-size:1.4em}
header .emp{font-weight:600}
header .esp{flex:1}
header .hora{font-size:1.9em;font-weight:700;font-variant-numeric:tabular-nums}
header .cref{width:1.9em;height:1.9em;flex:0 0 auto}button,select{font:inherit;color:#000;background:#fff;border:2px solid #555;border-radius:8px;padding:.2em .6em;cursor:pointer;font-weight:700}
button:hover{background:#ffe8c7}
button.on{background:#ffd9a3;border-color:#e07b00}
#sven{margin:.6em .8em 0;background:#fff;border-radius:12px;box-shadow:0 1px 4px #0002;padding:.4em .7em}
#sven h2{margin:0 0 .3em;font-size:1.1em}
#sven h2 small{font-weight:400;font-size:.75em}
.tiles{display:flex;gap:.5em;overflow-x:auto;padding-bottom:.2em}
.tile{flex:0 0 auto;min-width:11em;border:2px solid #ddd;border-radius:10px;padding:.3em .6em;background:#fffdf8}
.tile.tot{border-color:#e07b00;background:#fff3e0}
/* 2.477 (l'usuari): la botiga triada en verd, Z tancada vermella transparent, la triada amb la Z tancada meitat verd meitat vermell; clic = tiquets d'aquella botiga */
.tile{cursor:pointer;color:#000}
/* 2.623 (l'usuari): totes les de Z tancada amb els dos colors (verd i vermell) igual; l'activa, amb el color més fort */
.tile.tz{background:linear-gradient(90deg,#dcefdc 50%,#fbd9d7 50%);border-color:#c9a9a7}
.tile.sel{background:#7ccf80;border-color:#1b5e20;box-shadow:inset 0 0 0 2px #1b5e20}
.tile.sel.tz{background:linear-gradient(90deg,#66c46b 50%,#f47c78 50%);border-color:#1b5e20}
.tile.tot.sel{background:#7ccf80;border-color:#1b5e20}
.tile.bu{background:#ffcc80;border-color:#ef8f00}
.tile.sel.bu{background:linear-gradient(90deg,#66c46b 50%,#ffb74d 50%);border-color:#1b5e20}
.tile .zq{font-weight:700;font-size:.9em}
.tile{position:relative}
.tile .zdb{position:absolute;top:.25em;right:.25em;width:1.9em;height:1.9em;border-radius:50%;border:2px solid #b3261e;background:#fff;color:#b3261e;font-weight:900;font-size:.95em;padding:0;line-height:1;cursor:pointer}
.tile .zdb:hover{background:#ffebee}
.tile .bn{padding-right:2em}
section .cap .fl{font-size:1.15em;font-weight:900;padding:.1em .55em;color:#000}
#edia{font-weight:700;white-space:nowrap;margin:0 .35em}
section .cap.cenc h2{-webkit-flex:0 1 auto;flex:0 1 auto}
section .cap .omple{-webkit-flex:1 1 auto;flex:1 1 auto;margin:0}
section .cap .dia{display:-webkit-flex;display:flex;-webkit-align-items:center;align-items:center;white-space:nowrap}
.tile .bn{font-weight:700;white-space:nowrap}
.tile .imp{font-size:1.6em;font-weight:800;font-variant-numeric:tabular-nums}
.tile .det{font-size:.8em}
.pc{font-weight:700;padding:0 .3em;border-radius:4px}
.pc.up{background:#d6f5d6}.pc.dn{background:#ffd6d6}
main{flex:1;padding:.6em .8em .8em;min-height:0}
section{background:#fff;border-radius:12px;box-shadow:0 1px 4px #0002;display:flex;flex-direction:column;min-height:0}
section .cap{padding:.5em .7em;border-bottom:2px solid #eee;display:flex;flex-wrap:wrap;gap:.4em;align-items:center}
section .cap h2{margin:0;font-size:1.15em;flex:1 0 100%}
section .cap .tot{margin-left:auto;font-size:.85em}
section .llista{flex:1;overflow-y:auto;min-height:0}
.fila{display:flex;gap:.5em;align-items:center;padding:.35em .7em;border-bottom:1px solid #eee;cursor:pointer}
.fila:hover{background:#fff3e0}
.fila .h{font-weight:700;font-variant-numeric:tabular-nums;min-width:3.2em;flex:0 0 auto}
.fila .x{flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.fila .x small{color:#333}
.fila .n{font-variant-numeric:tabular-nums;font-weight:700;text-align:right}
.fila.zt{background:#e8e8e8;border-top:3px solid #555;border-bottom:3px solid #555;font-weight:700}
.fila.zt:hover{background:#d6d6d6}
dialog dl.peu{margin:.7em 0 0;padding-top:.5em;border-top:2px solid #555}
.fila.inc{border-left:10px solid var(--v);background:var(--f);margin:.25em .5em;border-radius:8px;border-bottom:0}
.fila.av[data-av]{cursor:pointer}
.fila.av{cursor:default;border-left:10px solid var(--v);background:var(--f);margin:.25em .5em;border-radius:8px;border-bottom:0}
.chip{display:inline-block;border-radius:6px;font-weight:700;padding:0 .35em;font-size:.85em}
.cp{background:#cfe3ff}.cpr{background:#ffe0b3}.cs{background:#d6f5d6}.cpl{background:#e8d9ff}
.buit{padding:.7em;font-style:italic}
#err{color:#900;font-weight:700}
dialog{width:min(44em,94vw);max-height:88vh;border:2px solid #555;border-radius:12px;color:#000;padding:0}
dialog .dcap{display:flex;align-items:center;padding:.6em .9em;background:#fff3e0;border-bottom:2px solid #e07b00;position:sticky;top:0}
dialog .dcap h3{margin:0;flex:1}
dialog .dcos{padding:.7em .9em}
dialog dl{display:grid;grid-template-columns:max-content 1fr;gap:.2em .8em;margin:0 0 .7em}
dialog dt{font-weight:700}
dialog dd{margin:0}
dialog table{border-collapse:collapse;width:100%}
dialog th,dialog td{padding:.25em .4em;border-bottom:1px solid #e5e5e5;text-align:left}
dialog td.n,dialog th.n{text-align:right;font-variant-numeric:tabular-nums}
dialog .txt{background:#fffbe6;border-radius:8px;padding:.4em .6em;margin-bottom:.7em;white-space:pre-wrap}
.bots{display:grid;grid-template-columns:repeat(auto-fill,minmax(11em,1fr));gap:.6em}
.bots button{padding:.9em .6em;font-size:1.15em;background:#fffdf8;border-color:#bbb}
.bots button.on{background:#ffd9a3;border-color:#e07b00}
.bots button.tot{grid-column:1/-1;background:#fff3e0}
/* 2.309 (l'usuari: «no em surten les tres columnes en vertical»): sempre tres columnes una al costat de l'altra; només al mòbil, una sota l'altra
   2.310 (l'usuari, en una tele de 50"): el navegador de la tele pot ser antic i no entendre «grid» → columnes amb flex i marges (sense gap) */
main{display:-webkit-box;display:-webkit-flex;display:flex;-webkit-flex-direction:row;flex-direction:row;padding:.6em .5em .8em}
main>section{-webkit-flex:1 1 0;flex:1 1 0;width:33%;min-width:0;margin:0 .3em}
section .cap>*{margin:.15em .2em}
section .cap .salt{-webkit-flex:1 0 100%;flex:1 0 100%;height:0;margin:0}
/* 2.313 (l'usuari: «el nombre de la tienda puede ser 10 letras más»): el nom de la botiga sencer, al triador i a cada tiquet */
section .cap select{-webkit-flex:0 0 auto;flex:0 0 auto;min-width:17em;max-width:100%}
.fila .x{white-space:normal;overflow:visible}
.fila .x small.bt{white-space:nowrap}
.tiles>.tile{margin-right:.5em}
dialog:not([open]){display:none}
dialog[open]{display:block;position:fixed;top:6vh;left:0;right:0;margin:0 auto;z-index:50;overflow:auto;background:#fff}
@media (max-width:1100px){body{font-size:13px}header{gap:.5em;padding:.3em .6em}header .emp,#dia,#act{display:none}.tile{min-width:9em}.fila{padding:.3em .45em;gap:.35em}section .cap{padding:.4em .5em}}
@media (max-width:560px){body{overflow:auto}main{flex-direction:column}main>section{width:auto;min-height:60vh;margin:.3em 0}}
</style></head><body>
<header>
 <h1>📊 <?= h(PANTALLES[$v]) ?></h1>
 <span class="emp"><?= h($emp) ?></span>
 <span id="dia"></span>
 <span class="esp"></span>
 <span id="err" role="status"></span>
 <span id="act"></span>
 <span class="hora" id="hora"></span>
 <svg class="cref" viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="15.9" fill="none" stroke="#eadfcd" stroke-width="4"/><circle id="cref" cx="18" cy="18" r="15.9" fill="none" stroke="#e07b00" stroke-width="4" pathLength="100" stroke-dasharray="100" stroke-dashoffset="100" transform="rotate(-90 18 18)"/></svg>
 <button type="button" id="bbot" title="Canviar de botiga">🏪 <span id="nbot"><?= h(t('Botiga')) ?></span></button>
 <button type="button" id="bfull" title="Pantalla completa">⛶</button>
 <button type="button" id="binf" title="Què ensenya aquesta pantalla">INF</button>
</header>
<div id="sven"><h2><span id="vtit">Vendes d'avui</span> <small id="vsub"></small></h2><div class="tiles" id="ven"></div></div>
<main>
 <section>
  <div class="cap"><h2 id="ttit">🧾 Tiquets d'avui</h2><?php // 2.476 (l'usuari): fora el desplegable; la botiga dels tiquets es tria amb el botó 🏪 de dalt ?><span class="tot" id="ttot"></span></div>
  <div class="llista" id="tiq"></div>
 </section>
 <section>
  <div class="cap"><h2><?= h(t('⚠ Incidències')) ?></h2><span class="tot" id="itot"></span></div>
  <div class="llista" id="inc"></div>
 </section>
 <section>
  <?php // 2.484 (l'usuari): les fletxes a la mateixa línia del rètol Encàrrecs, a la dreta; Tots / Pendents / Servits / Manuals en una línia a sota
        // 2.480: sense desplegable; els encàrrecs són de la botiga activa (la dels tiquets) ?>
  <div class="cap cenc"><h2><?= h(t('📦 Encàrrecs')) ?></h2><span class="omple"></span><span class="dia"><button type="button" class="fl" id="eant" title="Dia anterior">◀</button><small id="edia"></small><button type="button" class="fl" id="eseg" title="Dia següent">▶</button></span>
   <span class="salt"></span>
   <button type="button" data-man="0"><?= h(t('📋 Tots')) ?></button><button type="button" data-man="p"><?= h(t('⏳ Pendents')) ?></button><button type="button" data-man="s"><?= h(t('✔ Servits')) ?></button><button type="button" data-man="1"><?= h(t('✋ Manuals')) ?></button>
   <span class="tot" id="etot"></span></div>
  <div class="llista" id="enc"></div>
 </section>
</main>
<dialog id="dbot"><div class="dcap"><h3><?= h(t('Tria la botiga')) ?></h3></div><div class="dcos"><div class="bots" id="lbots"></div></div></dialog>
<dialog id="ddet"><div class="dcap"><h3 id="dtit"></h3><button type="button" id="dtan"><?= h(t('✖ Tancar')) ?></button></div><div class="dcos" id="dcos"></div></dialog>
<dialog id="dinf"><div class="dcap"><h3>Pantalla <?= h(PANTALLES[$v]) ?></h3><button type="button" onclick="this.closest('dialog').close()"><?= h(t('✖ Tancar')) ?></button></div><div class="dcos">
 <p><b>Vendes d'avui</b> (a dalt): el que porta venut cada botiga, tiquets i hora de l'últim; el % compara amb la mitjana dels últims 4 mateixos dies de la setmana (els últims 4 dissabtes, per exemple) <b>fins a la mateixa hora</b>; els dies de festa i els que la botiga no va vendre no hi compten. Si avui és festa entre setmana, es compara amb les últimes 4 festes entre setmana. Amb el ratolí a sobre de «mitjana» es veuen els dies. A Empresa › Caixa › <b>Comparativa de caixa</b> es pot canviar el nombre de setmanes.</p>
 <p><b>Colors dels quadres</b>: clica el quadre d'una botiga (o TOTAL) i a l'esquerra surten els seus tiquets. Verd fort = la botiga activa · meitat verd i meitat vermell = avui ja ha fet la Z (només el mateix dia): suau a totes i amb el color fort a l'activa.</p>
 <p><b>Tiquets</b> (esquerra): en obrir surt la primera botiga; la botiga (o totes) es tria clicant el quadre o amb el botó 🏪 de dalt. Clica un tiquet per veure'n la capçalera i les línies. Quan es tanca una Z surt una línia grisa <b>🔒 Z tancada</b> (hora, tiquets i total) a sobre de l'últim tiquet d'aquella Z; els tiquets nous van sortint a sobre. Clica-la per veure la Z sencera: saldo anterior, efectiu, cada moviment de caixa, total, sortida, canvi i el desquadrament si n'hi ha.</p>
 <p><b>Incidències</b> (al mig): les obertes de Treballadors › Incidències, amb el nom, la botiga i el color (vermell urgent, taronja important, groc avís, blau informe). A sota, els avisos automàtics (Z d'ahir que no consta, diades i ofertes). Clica-les per veure la descripció.</p>
 <p><b>Encàrrecs</b> (dreta): de la botiga activa (la mateixa dels tiquets),<b>Tots</b> (també els de plantilla), <b>Pendents</b> (els que encara no s'han servit), <b>Servits</b> o <b>Manuals</b> (fets a la caixa), i amb les fletxes ◀ ▶ del costat del títol es passa al dia anterior o al següent. Clica un encàrrec per veure el títol i les línies. Colors: blau pendent, taronja preparat, verd servit.</p>
 <p>Cada columna es desplaça amb la roda del ratolí. Es refresca sola cada 10 segons (el cercle del costat del rellotge s'omple fins al refresc). Només surt el primer nom del client: aquesta pantalla la pot veure qualsevol que tingui l'enllaç.</p>
</div></dialog>
<script>
// 2.310: navegadors antics (teles): closest() i <dialog> que potser no tenen
if (!Element.prototype.closest) Element.prototype.closest = function (s) { var e = this, m = e.matches || e.webkitMatchesSelector || e.msMatchesSelector; while (e && e.nodeType === 1) { if (m.call(e, s)) return e; e = e.parentElement; } return null; };
Array.prototype.forEach.call(document.getElementsByTagName('dialog'), function (d) {
  if (typeof d.showModal !== 'function') { d.showModal = function () { this.setAttribute('open', ''); }; d.close = function () { this.removeAttribute('open'); }; }
});
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var pc = function (p) { return p == null ? '' : ' <span class="pc ' + (p >= 0 ? 'up' : 'dn') + '">' + (p > 0 ? '+' : '') + p + ' %</span>'; };
  var CONC = <?= json_encode(array_map(fn($c) => ['n' => $c[0], 'f' => $c[1], 'v' => $c[2]], PT_CONC), JSON_UNESCAPED_UNICODE) ?>;
  var ST = { p: ['cp', 'pendent'], pr: ['cpr', 'preparat'], s: ['cs', 'servit'] };
  var ls = function (k, d) { try { var v = localStorage.getItem('f360pant_' + k); return v == null ? d : v; } catch (e) { return d; } };
  var lsSet = function (k, v) { try { localStorage.setItem('f360pant_' + k, v); } catch (e) {} };
  var est = { tt: '0', te: '0', man: ls('man', '0'), de: 0 };
  // 2.305 (l'usuari: «la dirección para ver la tienda 1»): /pantalla/oficina?botiga=1 obre les dues columnes amb aquesta botiga
  var pb = (location.search.match(/[?&]botiga=(\d+)/) || [])[1]; if (pb && /^\d+$/.test(pb)) { est.tt = pb; est.te = pb; }
  // 2.592 (08/12/2026, l'usuari: «no hace falta pedir qué tienda quieres, siempre que salga con la primera y después puedes cambiar»): ja no es demana (2.306)
  var triada = !!(pb && /^\d+$/.test(pb)), darrersBots = [], darrersV = [];
  function nomBot(t) { if (t === '0') return 'Totes les botigues'; for (var i = 0; i < darrersBots.length; i++) if (String(darrersBots[i].t) === t) return darrersBots[i].n; return 'Botiga ' + t; }
  function obreBots() {
    var h = '<button type="button" class="tot' + (est.tt === '0' ? ' on' : '') + '" data-bot="0">Totes les botigues</button>';
    // 2.345 (l'usuari: «me está enseñando Aiguafreda»): al costat de cada botiga, els tiquets d'avui; la triada abans surt marcada i amb el focus
    darrersBots.forEach(function (b) { var v = darrersV.filter(function (x) { return x.t === b.t; })[0]; h += '<button type="button" data-bot="' + b.t + '"' + (String(b.t) === est.tt ? ' class="on"' : '') + '>' + esc(b.t + ' · ' + b.n) + (v ? ' <small>(' + v.tiq + ' tiquets' + (v.ult ? ' · ' + esc(v.ult.slice(0, 5)) : '') + ')</small>' : '') + '</button>'; });
    var obert = $('dbot').hasAttribute('open'); if (obert && $('lbots').innerHTML === h) return; $('lbots').innerHTML = h;
    if (!obert) $('dbot').showModal();
    var on = $('lbots').querySelector('.on'); if (on) on.focus();
  }
  var botsFet = '';

  // 2.317 (l'usuari): rellotge amb segons i, al costat, un cercle que s'omple en els 10 segons fins al refresc següent
  var REFR = 10, falta = REFR;
  function rellotge() {
    var d = new Date(), z = function (x) { return ('0' + x).slice(-2); };
    $('hora').textContent = z(d.getHours()) + ':' + z(d.getMinutes()) + ':' + z(d.getSeconds());
    var c = $('cref'); if (c) c.style.strokeDashoffset = String(100 * falta / REFR);
  }
  function botons() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-man]'), function (b) { b.classList.toggle('on', b.dataset.man === est.man); });
    Array.prototype.forEach.call(document.querySelectorAll('[data-de]'), function (b) { b.classList.toggle('on', b.dataset.de === est.de); });
  }
  function selectors(bots) {
    var k = JSON.stringify(bots); if (k === botsFet) return; botsFet = k;
    [].forEach(function (id) {
      var s = $(id), cur = est.tt;
      s.innerHTML = '<option value="0">Totes les botigues</option>' + bots.map(function (b) { return '<option value="' + b.t + '">' + esc(b.t + ' · ' + b.n) + '</option>'; }).join('');
      s.value = cur; if (s.value !== cur) s.value = '0';
    });
  }
  function pinta(d) {
    $('dia').textContent = d.avui; $('act').textContent = 'Actualitzat ' + d.ara;
    $('vtit').textContent = d.vdia ? 'Vendes del ' + d.vdia + ' (darrer dia amb tiquets)' : "Vendes d'avui";
    $('ttit').textContent = '🧾 ' + (d.vdia ? 'Tiquets del ' + d.vdia : "Tiquets d'avui");
    $('vsub').textContent = '· comparat amb ' + d.setd + (d.fins ? ' fins a les ' + d.fins : ' (dia sencer)');
    var compT = function (n, f) { return f ? 'mitjana ' + n + (n === 1 ? ' festa' : ' festes') : 'mitjana ' + n + (n === 1 ? ' dia' : ' dies'); };   // 2.492: Empresa › Caixa › Comparativa de caixa · 2.832: festes
    selectors(d.bots);
    darrersBots = d.bots; darrersV = d.v || []; $('nbot').textContent = nomBot(est.tt);
    var h = '';
    d.v.forEach(function (b) {
      h += '<div class="tile' + (String(b.t) === String(est.tt) ? ' sel' : '') + (b.tz ? ' tz' : '') + (b.bu ? ' bu' : '') + '" data-tile="' + b.t + '" title="' + (b.bu ? 'Sense tiquets' : b.tz ? 'Z tancada' : 'Z oberta') + '"><div class="bn">' + esc(b.n) + '</div>'
         + (b.zd ? '<button type="button" class="zdb" data-zdies="' + esc(b.zk) + '" title="La Z no quadra amb l\'import del dia: veure dates i totals">!</button>' : '')
         + (b.z ? '<div class="zq">Z ' + b.z + (b.tz ? ' 🔒 tancada' : '') + ' · ' + b.tiq + ' tiquets</div>' : '<div class="zq">' + b.tiq + ' tiquets</div>') + '<div class="imp">' + esc(b.imp) + ' €</div>'
         + (b.ult ? '<div class="det">últim ' + esc(b.ult) + '</div>' : '')
         + (b.con ? '<div class="det"' + (b.off ? ' style="background:#ffcdd2;color:#000;font-weight:700;border-radius:4px;padding:0 3px"' : '') + '>' + (b.off ? '⚠ tpvwin sense connexió · ' : '📡 tpvwin ') + esc(b.con) + '</div>' : '')
         + (b.cn ? '<div class="det" title="' + esc(b.cd) + '">' + compT(b.cn, b.cf) + ' ' + esc(b.ant) + ' €' + pc(b.pc) + '</div>' : '<div class="det">sense dies per comparar</div>') + '</div>';
    });
    if (d.v.length > 1) h += '<div class="tile tot' + (String(est.tt) === '0' ? ' sel' : '') + '" data-tile="0"><div class="bn">TOTAL</div><div class="imp">' + esc(d.vt.imp) + ' €</div><div class="det">' + d.vt.tiq + ' tiquets</div><div class="det">' + compT(d.compn, d.compf) + ' ' + esc(d.vt.ant) + ' €' + pc(d.vt.pc) + '</div></div>';
    $('ven').innerHTML = h || '<p class="buit">Cap botiga amb vendes aquests dies.</p>';
    // tiquets
    $('tiq').innerHTML = d.tq.length ? d.tq.map(function (t) {
      // 2.350 (l'usuari): la Z tancada, una línia a sobre de l'últim tiquet d'aquella Z
      if (t.zt) return '<div class="fila zt" data-z="' + esc(t.k) + '"><span class="h">' + esc(t.h) + '</span><span class="x">🔒 <b>Z ' + t.z + ' tancada</b>' + (t.f ? ' el ' + esc(t.f) : '') + (est.tt === '0' ? ' · <small class="bt">' + esc(t.b) + '</small>' : '') + ' · ' + t.n + ' tiquets</span><span class="n">' + esc(t.t) + ' €</span></div>';
      return '<div class="fila" data-tiq="' + esc(t.k) + '"><span class="h">' + esc(t.h) + '</span><span class="x"><b>Z ' + t.k.split('|')[1] + '</b> · nº ' + t.d + (est.tt === '0' ? ' · <small class="bt">' + esc(t.b) + '</small>' : '') + (t.c ? ' · <small>' + esc(t.c) + '</small>' : '') + '</span><span class="n">' + esc(t.t) + ' €</span></div>';
    }).join('') : '<p class="buit">Cap tiquet avui.</p>';
    // 2.312 (l'usuari): amb una botiga triada, la Z en directe (la de l'últim tiquet) al costat del nom
    var tt = d.tq.filter(function (t) { return !t.zt; });
    var zs = {}; tt.forEach(function (t) { zs[t.k.split('|')[1]] = 1; });
    var zTxt = est.tt !== '0' && d.tq.length ? 'Z ' + (d.tq[0].zt ? d.tq[0].z + ' tancada' : d.tq[0].k.split('|')[1]) + ' · ' : '';
    // 2.481 (l'usuari): la Z i els tiquets van al quadre de la botiga, no aquí
    $('ttot').textContent = ''; if (0) zTxt + tt.length + (tt.length >= 300 ? '+' : '') + ' tiquets' + (Object.keys(zs).length > 1 && est.tt !== '0' ? ' (' + Object.keys(zs).length + ' Z)' : '');
    // incidències + avisos
    h = d.i.map(function (x) { var c = CONC[x.c];
      return '<div class="fila inc" style="--v:' + c.v + ';--f:' + c.f + '" data-inc="' + x.id + '"><span class="x"><b>' + esc(x.n) + '</b>' + (x.b ? ' · ' + esc(x.b) : '') + '</span><span class="n" style="font-weight:400">' + esc(x.d) + '</span></div>';
    }).join('');
    h += d.av.map(function (a) { var c = CONC[a.n]; return '<div class="fila av" style="--v:' + c.v + ';--f:' + c.f + '"' + (a.k ? ' data-av="' + esc(a.k) + '" data-avtx="' + esc(a.tx) + '"' : '') + '><span class="x" style="white-space:normal">' + esc(a.tx) + '</span></div>'; }).join('');
    $('inc').innerHTML = h || '<p class="buit">Cap incidència oberta. ✔</p>';
    $('itot').textContent = d.i.length + ' obertes';
    // encàrrecs
    $('edia').textContent = d.edia;
    var ee = est.man === 'p' ? d.e.filter(function (e) { return e.st === 'p'; }) : est.man === 's' ? d.e.filter(function (e) { return e.st === 's'; }) : d.e;
    $('enc').innerHTML = ee.length ? ee.map(function (e) { var s = ST[e.st];
      return '<div class="fila" data-enc="' + esc(e.k) + '"><span class="h">' + esc(e.h || '—') + '</span><span class="x"><b>' + esc(e.c) + '</b>' + (est.tt === '0' ? ' · <small>' + esc(e.b) + '</small>' : '') + ' · <small>' + e.nl + ' art.</small>'
           + (e.pl ? ' <span class="chip cpl">plantilla</span>' : '') + '</span><span class="chip ' + s[0] + '">' + s[1] + '</span></div>';
    }).join('') : '<p class="buit">' + (est.man === 'p' && d.e.length ? 'Cap encàrrec pendent.' : est.man === 's' && d.e.length ? 'Cap encàrrec servit.' : 'Cap encàrrec.') + '</p>';
    $('etot').innerHTML = '<span class="chip cp">' + d.ec.p + '</span> <span class="chip cpr">' + d.ec.pr + '</span> <span class="chip cs">' + d.ec.s + '</span>';
    botons();
  }
  var PW = <?= json_encode(empw_w('&')) ?>;   // 2.623: l'empresa d'aquesta pantalla
  var carregant = false;
  function carrega() {
    if (carregant) return; carregant = true;
    var q = '?f=dades&tt=' + encodeURIComponent(est.tt) + '&te=' + encodeURIComponent(est.tt) + '&man=' + est.man + '&de=' + est.de;
    return fetch(q + PW, { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
      if (d.error) { $('err').textContent = d.error; return; }
      $('err').textContent = '';
      // 2.592: en obrir, la primera botiga (el primer quadre); es torna a demanar ja amb els seus tiquets i encàrrecs
      var b1 = !triada && ((d.v || [])[0] || (d.bots || [])[0]);
      if (b1) { triada = true; est.tt = est.te = String(b1.t); carregant = false; return carrega(); }
      pinta(d);
    }).catch(function () { $('err').textContent = 'Sense connexió amb el servidor.'; }).then(function () { carregant = false; });
  }
  function detall(url) {
    $('dtit').textContent = '…'; $('dcos').innerHTML = ''; if (!$('ddet').hasAttribute('open')) $('ddet').showModal();
    fetch(url + PW, { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
      if (d.error) { $('dtit').textContent = 'Avís'; $('dcos').innerHTML = '<p>' + esc(d.error) + '</p>'; return; }
      $('dtit').textContent = d.tit;
      var h = '<dl>' + d.cap.map(function (c) { return '<dt>' + esc(c[0]) + '</dt><dd>' + esc(c[1]) + '</dd>'; }).join('') + '</dl>';
      if (d.txt && d.txt.length) h += '<div class="txt">' + esc(d.txt.join('\n')) + '</div>';
      if (d.ls && d.ls.length) {
        h += '<table><thead><tr>' + d.hd.map(function (x, i) { return '<th' + (i !== 1 ? ' class="n"' : '') + '>' + esc(x) + '</th>'; }).join('') + '</tr></thead><tbody>'
           + d.ls.map(function (l) { return '<tr>' + l.map(function (x, i) { return '<td' + (i !== 1 ? ' class="n"' : '') + '>' + esc(x) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table>';
      } else if (d.hd) h += '<p class="buit">' + (d.peu ? 'Sense moviments de caixa.' : 'Sense línies.') + '</p>';
      if (d.peu) h += '<dl class="peu">' + d.peu.map(function (c) { return '<dt>' + esc(c[0]) + '</dt><dd>' + esc(c[1]) + '</dd>'; }).join('') + '</dl>';
      if (d.inc) h += '<p class="itanc"><button type="button" data-inctanc="R" data-id="' + d.inc + '">✔ Resolta</button> <button type="button" data-inctanc="A" data-id="' + d.inc + '">✖ Anul·lar</button></p>'
                    + '<p><small>Posa avui com a data final i la incidència deixa de sortir.</small></p>';
      $('dcos').innerHTML = h;
    }).catch(function () { $('dcos').innerHTML = '<p>Sense connexió amb el servidor.</p>'; });
  }
  document.addEventListener('click', function (ev) {
    var bi = ev.target.closest('[data-inctanc]');
    if (bi) { if (!confirm(bi.dataset.inctanc === 'R' ? 'Donar la incidència per resolta?' : 'Anul·lar la incidència?')) return; bi.disabled = true;
      fetch('?f=inctanc&id=' + encodeURIComponent(bi.dataset.id) + '&e=' + bi.dataset.inctanc + PW, { method: 'POST', cache: 'no-store' }).then(function (r) { return r.json(); })
        .then(function (d) { if (d.error) { $('dcos').insertAdjacentHTML('beforeend', '<p>' + esc(d.error) + '</p>'); return; } $('ddet').close(); carrega(); })
        .catch(function () { bi.disabled = false; $('dcos').insertAdjacentHTML('beforeend', '<p>Sense connexió amb el servidor.</p>'); }); return; }
    var bt = ev.target.closest('[data-treu]');
    if (bt) { bt.disabled = true;
      fetch('?f=treu&k=' + encodeURIComponent(bt.dataset.treu) + PW, { method: 'POST', cache: 'no-store' }).then(function (r) { return r.json(); })
        .then(function (d) { if (d.error) { $('dcos').innerHTML = '<p>' + esc(d.error) + '</p>'; return; } $('ddet').close(); carrega(); })
        .catch(function () { bt.disabled = false; $('dcos').insertAdjacentHTML('beforeend', '<p>Sense connexió amb el servidor.</p>'); }); return; }
    // 2.477: clic al quadre d'una botiga (o TOTAL) = els tiquets d'aquella botiga
    var zdb = ev.target.closest('[data-zdies]');
    if (zdb) { ev.stopPropagation(); detall('?f=zdies&k=' + encodeURIComponent(zdb.dataset.zdies)); return; }
    var ti = ev.target.closest('[data-tile]');
    if (ti) { est.tt = ti.dataset.tile; triada = true; $('nbot').textContent = nomBot(est.tt);
      Array.prototype.forEach.call(document.querySelectorAll('[data-tile]'), function (x) { x.classList.toggle('sel', x === ti); }); carrega(); return; }
    var f = ev.target.closest('[data-tiq],[data-enc],[data-inc],[data-av],[data-z]'); if (!f) return;
    if (f.dataset.z) { detall('?f=z&k=' + encodeURIComponent(f.dataset.z)); return; }
    if (f.dataset.av) { $('dtit').textContent = 'Avís automàtic';
      $('dcos').innerHTML = '<p>' + esc(f.dataset.avtx) + '</p><p><button type="button" data-treu="' + esc(f.dataset.av) + '">🗑 Esborrar l\'avís</button></p><p><small>Es treu per avui a totes les pantalles. Si demà encara passa, tornarà a sortir.</small></p>';
      if (!$('ddet').hasAttribute('open')) $('ddet').showModal(); return; }
    if (f.dataset.tiq) detall('?f=tiq&k=' + encodeURIComponent(f.dataset.tiq));
    else if (f.dataset.enc) detall('?f=enc&k=' + encodeURIComponent(f.dataset.enc));
    else detall('?f=inc&id=' + encodeURIComponent(f.dataset.inc));
  });
  Array.prototype.forEach.call(document.querySelectorAll('[data-man]'), function (b) { b.onclick = function () { est.man = b.dataset.man; lsSet('man', est.man); botons(); carrega(); }; });
  $('eant').onclick = function () { if (est.de > -60) { est.de--; carrega(); } };
  $('eseg').onclick = function () { if (est.de < 60) { est.de++; carrega(); } };
  $('bbot').onclick = obreBots;
  $('lbots').addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-bot]'); if (!b) return;
    est.tt = est.te = b.dataset.bot; triada = true;
    $('nbot').textContent = nomBot(est.tt);
    $('dbot').close(); carrega();
  });
  $('dbot').addEventListener('cancel', function () { triada = true; });   // Esc: es queda amb la que hi havia
  $('dtan').onclick = function () { $('ddet').close(); };
  $('ddet').addEventListener('click', function (ev) { if (ev.target === this) this.close(); });
  $('binf').onclick = function () { $('dinf').showModal(); };
  $('bfull').onclick = function () { if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen().catch(function () {}); };
  botons(); falta = REFR; carrega(); rellotge();
  setInterval(function () { if (--falta <= 0) { falta = REFR; carrega(); } rellotge(); }, 1000);
})();
</script>
</body></html>
