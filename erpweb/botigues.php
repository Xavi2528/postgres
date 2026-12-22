<?php
// Botigues Caixa > Dia a dia: es tria la botiga i el dia; a l'esquerra els tiquets en vertical (fletxes amunt/avall),
// al mig el que porta el tiquet triat i a la dreta la caixa de cada Z: saldo inicial, vendes en efectiu, moviments i total de caixa.
// Llegeix les taules del tpvweb a la base de l'empresa (t21cab/t21lin, t23sal/t24cie, t42mov, t41tip), sempre filtrant per tienda.
// Pantalla nova (a FACWIN no existia).
require __DIR__ . '/inc/app.php';
$api = isset($_GET['f']);
require_login($api);

/** Botigues [codi => nom]: les de la fitxa Botigues (t49ten, sense baixa) i les que tenen dades de TPV a la base de l'empresa.
 *  El nom és el de la fitxa Botigues; si no hi és, el de la Configuració Tiquet del TPV (t51emp). */
function botigues(): array {
    $o = [];
    try {
        foreach (q('SELECT tienda FROM t24cie UNION SELECT tienda FROM t23sal UNION SELECT tienda FROM t21cab') as $r) if ((int)$r['tienda'] > 0) $o[(int)$r['tienda']] = t('Botiga') . ' ' . (int)$r['tienda'];
    } catch (Throwable $e) { error_log('erpweb botigues: ' . $e->getMessage()); }
    try { foreach (q('SELECT tienda, MAX(em_nom) n FROM t51emp GROUP BY tienda') as $r) if (isset($o[(int)$r['tienda']]) && trim((string)$r['n']) !== '') $o[(int)$r['tienda']] = trim((string)$r['n']); } catch (Throwable $e) {}
    try { foreach (q('SELECT em_cod, em_nom FROM t49ten WHERE COALESCE(em_baja, 0) = 0') as $r) if ((int)$r['em_cod'] > 0) $o[(int)$r['em_cod']] = trim((string)$r['em_nom']) ?: t('Botiga') . ' ' . (int)$r['em_cod']; } catch (Throwable $e) { error_log('erpweb botigues t49ten: ' . $e->getMessage()); }
    // Funcionament (fitxa Botigues): les que encara són de PROVES ho diuen al costat del nom
    botiga_real_col();
    if (!web_real()) { try { foreach (q('SELECT em_cod FROM t49ten WHERE COALESCE(em_real, 0) <> 1') as $r) if (isset($o[(int)$r['em_cod']])) $o[(int)$r['em_cod']] .= ' · ' . t('PROVES'); } catch (Throwable $e) {} }   // a la web real no hi ha PROVES
    ksort($o);
    return $o;
}
/** Botigues amb la caixa oberta a la base de l'empresa (tenen una Z oberta a T23SAL): les altres surten en vermell. */
function botigues_obertes(): array {
    $o = [];
    try { $o = array_map('intval', array_column(q('SELECT DISTINCT tienda FROM t23sal WHERE tienda > 0'), 'tienda')); }
    catch (Throwable $e) { error_log('erpweb botigues_obertes: ' . $e->getMessage()); }
    // 2.334: les que porten dades del tpvwin (conexion_fleca360 donat d'alta) també treballen amb l'Oficina
    try { foreach (q('SELECT DISTINCT botiga FROM tpvwin_agent WHERE token_h IS NOT NULL') as $r) $o[] = (int)$r['botiga']; } catch (Throwable $e) {}
    return array_values(array_unique($o));
}
/** 2.921: monedes i bitllets d'una Z tancada (t24cie em_xx = sortida, em_xxc = canvi): [[nom, sortida, canvi], ...] */
function bt_monedes(array $c): array {
    $N = ['01' => '1 cènt.', '02' => '2 cènt.', '05' => '5 cènt.', '10' => '10 cènt.', '20' => '20 cènt.', '50' => '50 cènt.', 'e1' => '1 €', 'e2' => '2 €', 'e5' => '5 €', 'e10' => '10 €', 'e20' => '20 €', 'e50' => '50 €', 'e100' => '100 €', 'e200' => '200 €'];
    $o = []; foreach ($N as $k => $nm) { $s = (int)round((float)($c['em_' . $k] ?? 0)); $q = (int)round((float)($c['em_' . $k . 'c'] ?? 0)); if ($s || $q) $o[] = [$nm, $s, $q]; }
    return $o;
}
// Efectiu que ha entrat a caixa per un tiquet (com el tpvweb: si ha pagat una part amb una altra forma, només l'efectiu)
// (tiquet en negatiu amb forma = devolució: els diners surten pel moviment de sortida, el tiquet no toca l'efectiu; tpvweb 1.92)
define('EFE_TIC', 'CASE WHEN ' . tic_tot('h.') . ' < 0 AND h.tpv_cob IS NOT NULL THEN 0 WHEN COALESCE(h.tpv_efe,0) < ' . tic_tot('h.') . ' THEN GREATEST(COALESCE(h.tpv_efe,0),0) ELSE ' . tic_tot('h.') . ' END');
// Moviments que són el cobrament d'un tiquet amb targeta o una altra forma: no són efectiu de caixa
const MOV_NO_EFE = "(COALESCE(m.g_pag,'') = 'T' OR (m.g_doc IS NOT NULL AND EXISTS (SELECT 1 FROM t41tip p WHERE p.tienda = m.tienda AND p.g_cod = m.g_cod AND p.g_cobt = 1)))";

if ($api) {
    try {
        $tda = (int)($_GET['tienda'] ?? 0);
        if (!isset(botigues()[$tda])) json_out(['error' => t('Aquesta botiga no té dades.')]);
        if ($_GET['f'] === 'lin') {                     // línies d'un tiquet
            $ls = q('SELECT tpv_art a, tpv_des d, tpv_can c, tpv_pre p, tpv_imp i FROM t21lin WHERE tienda = ? AND `any` = ? AND tpv_z = ? AND tpv_doc = ? ORDER BY tpv_num',
                    [$tda, (int)($_GET['any'] ?? 0), (int)($_GET['z'] ?? 0), (int)($_GET['doc'] ?? 0)]);
            json_out(['ok' => 1, 'ls' => $ls]);
        }
        // Es veu UNA Z: la que es demana (any+z), la veïna (dir -1/1: Z anterior/següent), l'última d'un dia (data) o, sense res, l'actual
        // (l'oberta d'aquest any, que no és a t24cie; si no n'hi ha, l'última tancada).
        $zKey = fn($r) => $r ? [(int)$r['y'], (int)$r['z']] : null;
        $Z = null; $dir = (int)($_GET['dir'] ?? 0);
        if (isset($_GET['z'])) {
            $y0 = (int)($_GET['any'] ?? 0); $z0 = (int)$_GET['z'];
            if ($dir) {
                $op = $dir < 0 ? '<' : '>'; $ord = $dir < 0 ? 'DESC' : 'ASC';
                $Z = $zKey(q1("SELECT y, z FROM (SELECT `any` y, num_z z FROM t24cie WHERE tienda = ? UNION SELECT `any`, tpv_z FROM t21cab WHERE tienda = ? UNION SELECT `any`, num_z FROM t23sal WHERE tienda = ?) x
                               WHERE (y = ? AND z $op ?) OR y $op ? ORDER BY y $ord, z $ord LIMIT 1", [$tda, $tda, $tda, $y0, $z0, $y0]));
                if (!$Z) json_out(['error' => $dir < 0 ? t('No hi ha cap Z anterior.') : t('No hi ha cap Z posterior.')]);
            } else $Z = [$y0, $z0];
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['data'] ?? ''))) {
            $f = (string)$_GET['data'];
            $Z = $zKey(q1('SELECT y, z FROM (SELECT `any` y, tpv_z z FROM t21cab WHERE tienda = ? AND tpv_fec = ? UNION SELECT `any`, num_z FROM t24cie WHERE tienda = ? AND num_fec = ?) x ORDER BY y DESC, z DESC LIMIT 1', [$tda, $f, $tda, $f]));
            if (!$Z) json_out(['ok' => 1, 'buit' => 1, 'tics' => [], 'caixes' => []]);
        }
        // Z actual = la Z oberta (T23SAL) on hi ha l'últim tiquet; si no, la primera Z oberta; si no, l'última tancada de debò.
        // (el tpvweb reserva a T24CIE el número de la Z oberta amb num_fec buit: això NO vol dir que estigui tancada)
        // 2.334/2.335 (03/12/2026, l'usuari: «el dia a dia botigues no se pone ni se está actualizando»; «en /pantalla/oficina sí salen»):
        // les botigues del tpvwin (programa conexion_fleca360) no porten T23SAL, i a la base hi pot quedar una Z oberta vella de les proves
        // del tpvweb: es mira la més nova entre la Z dels tiquets més nous / l'última tancada i la Z oberta sense tiquets.
        if (!$Z) $Z = $zKey(q1('SELECT h.`any` y, h.tpv_z z FROM t21cab h JOIN t23sal s ON s.tienda = h.tienda AND s.`any` = h.`any` AND s.num_z = h.tpv_z WHERE h.tienda = ? ORDER BY h.`any` DESC, h.tpv_z DESC LIMIT 1', [$tda]));
        if ($Z) {   // la Z oberta amb tiquets, només si no n'hi ha cap de més nova amb tiquets (tpvwin)
            $nou = $zKey(q1('SELECT `any` y, tpv_z z FROM t21cab WHERE tienda = ? ORDER BY `any` DESC, tpv_z DESC LIMIT 1', [$tda]));
            if ($nou && ($nou[0] > $Z[0] || ($nou[0] === $Z[0] && $nou[1] > $Z[1]))) $Z = $nou;
        } else {
            $b = $zKey(q1('SELECT y, z FROM (SELECT `any` y, tpv_z z FROM t21cab WHERE tienda = ? UNION SELECT `any`, num_z FROM t24cie WHERE tienda = ? AND num_fec IS NOT NULL) x
                           ORDER BY y DESC, z DESC LIMIT 1', [$tda, $tda]));
            $c = $zKey(q1('SELECT `any` y, num_z z FROM t23sal WHERE tienda = ? ORDER BY `any` DESC, num_z LIMIT 1', [$tda]));
            $Z = (!$b || ($c && ($c[0] > $b[0] || ($c[0] === $b[0] && $c[1] > $b[1])))) ? $c : $b;
        }
        if (!$Z) json_out(['ok' => 1, 'buit' => 1, 'tics' => [], 'caixes' => []]);
        // terminal: el número (tpv_term de les línies; tpvweb 1.68+) o, si no n'hi ha, el nom (tpv_win)
        // tpvweb 2.44+: els tiquets fets SENSE CONNEXIÓ porten a tpw_tic_uuid la referència del paper (T2-OFF-0015) i quan es van fer
        // (la taula la crea el tpvweb amb el primer tiquet; si encara no hi és, no es mira). Per Z + nº + data: el nº de Z pot repetir-se d'un any a l'altre.
        $ambOff = false; try { q('SELECT ref FROM tpw_tic_uuid LIMIT 1'); $ambOff = true; } catch (Throwable $e) {}
        $ambExt = false; try { q('SELECT cli_nom FROM tpw_tic_cliext LIMIT 1'); $ambExt = true; } catch (Throwable $e) {}
        $ambOrg = false; try { q('SELECT orig FROM tpw_tic_orig LIMIT 1'); $ambOrg = true; } catch (Throwable $e) {}   // 2.918: d'on ve el tiquet (Caixa 5.148)   // 2.917: clients d'altres botigues o de facturació
        $tics = q('SELECT h.`any` y, h.tpv_z z, h.tpv_doc d, h.tpv_fec f, h.tpv_hor h, h.tpv_nom nom,
                          COALESCE(NULLIF(CONCAT(\'\', (SELECT MAX(l.tpv_term) FROM t21lin l WHERE l.tienda = h.tienda AND l.`any` = h.`any` AND l.tpv_z = h.tpv_z AND l.tpv_doc = h.tpv_doc)), \'\'), CONCAT(\'\', h.tpv_win)) ter, h.tpv_cli cli, c.cli_nom clin, p.g_des cob, ' . tic_tot('h.') . ' tot, ' . EFE_TIC . ' efe'
                   . ($ambExt ? ', (SELECT MAX(x.cli_nom) FROM tpw_tic_cliext x WHERE x.tienda = h.tienda AND x.tpv_z = h.tpv_z AND x.tpv_doc = h.tpv_doc) cxn' : '')
                   . ($ambOrg ? ', (SELECT MAX(o.orig) FROM tpw_tic_orig o WHERE o.tienda = h.tienda AND o.tpv_z = h.tpv_z AND o.tpv_doc = h.tpv_doc) org, (SELECT MAX(o.ref) FROM tpw_tic_orig o WHERE o.tienda = h.tienda AND o.tpv_z = h.tpv_z AND o.tpv_doc = h.tpv_doc) orgr' : '')
                   . ($ambOff ? ', (SELECT MAX(u.ref) FROM tpw_tic_uuid u WHERE u.tienda = h.tienda AND u.tpv_z = h.tpv_z AND u.tpv_doc = h.tpv_doc AND u.ref IS NOT NULL AND DATE(u.fec_off) = h.tpv_fec) `off`,
                          (SELECT MAX(u.creat) FROM tpw_tic_uuid u WHERE u.tienda = h.tienda AND u.tpv_z = h.tpv_z AND u.tpv_doc = h.tpv_doc AND u.ref IS NOT NULL AND DATE(u.fec_off) = h.tpv_fec) `offe`' : '') . '
                   FROM t21cab h LEFT JOIN t12cli c ON c.tienda = h.tienda AND c.cli_cod = h.tpv_cli
                   LEFT JOIN (SELECT tienda, g_cod, MAX(g_des) g_des FROM t41tip GROUP BY tienda, g_cod) p ON p.tienda = h.tienda AND p.g_cod = h.tpv_cob
                   WHERE h.tienda = ? AND h.`any` = ? AND h.tpv_z = ? ORDER BY h.tpv_doc', [$tda, $Z[0], $Z[1]]);
        $caixes = [];
        foreach ([$Z] as [$y, $z]) {
            // Com l'INFORME TRESORERIA del tpvwin (TpvCie): saldo anterior + efectiu, la suma de cada tipus de moviment, fiat a clients i TOTAL
            // oberta = és a T23SAL (encara que el tpvweb n'hagi reservat el número a T24CIE)
            $sal = q1('SELECT num_fec, num_hor, tic_zant, num_ape FROM t23sal WHERE tienda = ? AND `any` = ? AND num_z = ?', [$tda, $y, $z]);
            $cie = $sal ? null : q1('SELECT * FROM t24cie WHERE tienda = ? AND `any` = ? AND num_z = ?', [$tda, $y, $z]);
            $cab = $cie ?? $sal ?? [];
            $ini = round((float)($cab['tic_zant'] ?? 0), 2);
            $v = q1('SELECT COUNT(*) n, SUM(CASE WHEN ' . tic_tot('h.') . ' < 0 THEN 1 ELSE 0 END) neg, MIN(h.tpv_fec) f1, MIN(h.tpv_hor) h1, COALESCE(SUM(' . tic_tot('h.') . '),0) tot, COALESCE(SUM(' . EFE_TIC . '),0) efe
                     FROM t21cab h WHERE h.tienda = ? AND h.`any` = ? AND h.tpv_z = ?', [$tda, $y, $z]);
            // suma de cada tipus de moviment de tresoreria de la Z; 'efe' = mou efectiu de caixa (entrada/sortida), si no, només informa (targeta, facturació...)
            $tipus = q('SELECT m.g_cod c, MAX(m.g_des) d, m.g_tip t, (m.g_tip IN (0,1) AND NOT ' . MOV_NO_EFE . ') efe, COUNT(*) n, SUM(COALESCE(m.g_imp,0)) i FROM t42mov m
                        WHERE m.tienda = ? AND m.`any` = ? AND m.g_numz = ? GROUP BY m.g_cod, m.g_tip, 4 ORDER BY m.g_cod, m.g_tip', [$tda, $y, $z]);
            $ent = 0.0; $sor = 0.0;
            foreach ($tipus as &$m) { $m['efe'] = (int)$m['efe']; $m['i'] = round((float)$m['i'], 2); if ($m['efe']) { if ((int)$m['t'] === 0) $ent += $m['i']; else $sor += $m['i']; } } unset($m);
            $fiat = q1('SELECT COALESCE(SUM(' . tic_tot('h.') . ' - ' . EFE_TIC . '),0) i FROM t21cab h WHERE h.tienda = ? AND h.`any` = ? AND h.tpv_z = ? AND h.tpv_cob = 1', [$tda, $y, $z]);
            $movs = q('SELECT m.g_hor h, m.g_des d, m.g_nom n, m.g_nomc c, m.g_nomj j, COALESCE(m.g_imp,0) i, m.g_tip t FROM t42mov m
                       WHERE m.tienda = ? AND m.`any` = ? AND m.g_numz = ? ORDER BY m.g_fec, m.g_hor', [$tda, $y, $z]);   // el detall, per desplegar
            $total = round($ini + (float)$v['efe'] + $ent - $sor, 2);
            $caixes[] = ['y' => $y, 'z' => $z, 'tancada' => (bool)$cie, 'fec' => $cab['num_fec'] ?? $v['f1'], 'hora' => $cab['num_hor'] ?? $v['h1'], 'ape' => (int)($cab['num_ape'] ?? 0),
                         'ini' => $ini, 'n' => (int)$v['n'], 'neg' => (int)$v['neg'], 'vendes' => round((float)$v['tot'], 2), 'efe' => round((float)$v['efe'], 2),
                         'tipus' => $tipus, 'fiat' => round((float)$fiat['i'], 2), 'total' => $total, 'movs' => $movs,
                         'mon' => $cie ? bt_monedes(array_change_key_case($cie, CASE_LOWER)) : [],   // 2.921
                         'tsal' => $cie ? round((float)$cie['tic_sal'], 2) : null, 'tcan' => $cie ? round((float)$cie['tic_can'], 2) : null, 'tcua' => $cie ? round((float)$cie['tic_cua'], 2) : null];
        }
        json_out(['ok' => 1, 'tics' => $tics, 'caixes' => $caixes]);
    } catch (Throwable $e) { error_log('erpweb botigues: ' . $e->getMessage());
        // 2.915 (22/12/2026, Centelles: «No es pot llegir la base… error 0»): es diu també el motiu de la base (sense el SQL) per poder-ho arreglar
        $det = $e instanceof PDOException ? trim(preg_replace('/\s+/', ' ', preg_replace('/(?s)(LINE|LÍNEA) \d+:.*$/u', '', (string)$e->getMessage()))) : '';
        json_out(['error' => $e instanceof PDOException ? motivo_bd($e) . ($det !== '' ? ' · ' . mb_substr($det, 0, 220) : '') : $e->getMessage()]); }
}

// 2.370 (04/12/2026, l'usuari: «quería la pantalla oficina en el día a día»): Dia a dia Botigues ensenya la PANTALLA OFICINA
// (pantalla.php: vendes de cada botiga, tiquets, incidències i encàrrecs) dins la finestra. La vista d'abans (tiquet per tiquet
// i la caixa de cada Z) segueix al botó «Caixes» (botigues.php?caixa=1).
if (!isset($_GET['caixa'])) {
    head('Dia a dia Botigues');
    finestra('Dia a dia Botigues', 'tresoreria', [['txt', 'Caixes', 'href:botigues.php?caixa=1'], '|', ['sortir', 'Sortir', 'href:inici.php']]);
    echo '<iframe class="dpant" src="pantalla.php?v=oficina" title="' . h(t('Pantalla Oficina')) . '"></iframe>'
       . '<style>.dpant{display:block;width:100%;flex:1;min-height:calc(100vh - 150px);border:0;border-radius:8px;background:#f4f1ea}</style>';
    finestra_fi(); foot(); exit;
}
$bots = botigues();
$TX = ['Tiquets' => t('Tiquets'), 'cap' => t('No hi ha tiquets aquest dia.'), 'tria' => t('Tria un tiquet de la llista.'), 'Saldo inicial' => t('Saldo anterior'),
       'Vendes efectiu' => t('Vendes en efectiu'), 'Entrades' => t('Entrades'), 'Sortides' => t('Sortides'), 'Total caixa' => t('Total caixa'),
       'Moviments' => t('Moviments'), 'capmov' => t('Cap moviment.'), 'Altres' => t('Cobrat amb altres formes (no és a la caixa)'), 'Vendes Z' => t('Vendes de la Z'),
       'oberta' => t('Oberta'), 'tancada' => t('Tancada'), 'Client' => t('Client'), 'Dependenta' => t('Dependenta'), 'Total' => t('Total'), 'capz' => t('Cap caixa aquest dia.'),
       'Efectiu' => t('Efectiu'), 'Monedes' => t('Monedes i bitllets'), 'Vendes' => t('Vendes'), 'Fiat' => t('FIAT CLIENTS'), 'Sortida' => t('SORTIDA'), 'Saldo' => t('SALDO'), 'Canvi' => t('CANVI'),
       'Quadra' => t('QUADRA'), 'Quad neg' => t('QUADRAMENT NEGATIU'), 'Quad pos' => t('QUADRAMENT POSITIU'), 'Saldo ara' => t('SALDO (a caixa ara)'),'Hora' => t('Hora'), 'Cobrament' => t('Cobrament'), 'Article' => t('Article'), 'Quant' => t('Quantitat'),
       'Sense' => t('Fet sense connexió'), 'Paper' => t('referència del paper'), 'Arribat' => t('arribat al servidor el'), 'Preu' => t('Preu'), 'Import' => t('Import')];
$titD = isset($_GET['tiq']) ? 'Imprimir Tiquets' : 'Dia a dia Botigues';   // 2.914
head($titD);
finestra($titD, 'tresoreria', [['txt', 'Pantalla', 'href:botigues.php'], '|', ['refrescar', 'Refrescar', 'id:bref'], '|', ['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.diadia{display:flex;flex-direction:column;gap:8px;flex:1;min-height:0}
.diadia .dbar{display:flex;flex-wrap:wrap;align-items:center;gap:6px}
.diadia .dbots button{padding:6px 14px;font-size:15px;font-weight:600;border:1px solid #9fb3d6;background:#fff;color:#1d3f73;border-radius:4px;cursor:pointer}
.diadia .dbots button.tanc{border-color:#d9534f;background:#fde8ea;color:#b00020}
.diadia .dbots button.on{background:#1d56a5;color:#fff;border-color:#1d56a5}
.diadia .ddata{display:flex;align-items:center;gap:4px;margin-left:auto}
.diadia .ddata input{font-size:15px;padding:3px 6px}
.diadia .ddata button{font-size:15px;padding:3px 10px;cursor:pointer}
.diadia .dcols{flex:1;min-height:0;display:grid;grid-template-columns:minmax(370px,450px) minmax(280px,1fr) minmax(400px,1.15fr);gap:8px}
.diadia .dcol{min-height:0;display:flex;flex-direction:column;gap:6px}
.diadia .dcol h3{margin:0;font-size:14px;color:#1d3f73;display:flex;gap:8px}
.diadia .dcol h3 b{margin-left:auto}
.diadia .rej{flex:1;max-height:none;min-height:200px}
.diadia .rej:focus{outline:2px solid #1d56a5}
.diadia .rej td.z{color:#888;font-size:11px}
.diadia .rej tr.ttic{cursor:pointer}   /* no «clic»: erp.js porta les files .clic a data-url */
.diadia .rej tr.zsep td{background:#e8eefb;font-weight:600;color:#1d3f73;cursor:default}
.diadia .dtic{border:1px solid #9fb3d6;background:#fff;border-radius:4px;padding:8px;flex:1;min-height:200px;overflow:auto}
.diadia .dtic .cap{display:grid;grid-template-columns:auto 1fr;gap:2px 10px;margin-bottom:8px}
.diadia .dtic .cap span{color:#666}
.diadia .dtic table{width:100%;border-collapse:collapse}
.diadia .dtic th{text-align:left;border-bottom:1px solid #9fb3d6;padding:3px}
.diadia .dtic td{padding:3px;border-bottom:1px dotted #ddd}
.diadia .dtic .n{text-align:right;font-variant-numeric:tabular-nums}
.diadia .dtic tfoot td{font-weight:700;font-size:15px;border-top:2px solid #1d56a5;border-bottom:0}
.diadia .dcaixes{flex:1;min-height:0;overflow:auto;display:flex;flex-direction:column;gap:8px}
.diadia .caixa{border:1px solid #2e7d32;background:#f6fbf5;border-radius:4px;padding:8px}
.diadia .caixa h4{margin:0 0 6px;display:flex;gap:10px;font-size:15px;align-items:baseline}
.diadia .caixa h4 b{white-space:nowrap}
.diadia .caixa h4 small{margin-left:auto;font-weight:400;color:#555;text-align:right}
.diadia .caixa table{width:100%;border-collapse:collapse}
.diadia .caixa td{padding:2px 4px}
.diadia .caixa .n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.diadia .caixa tr.tot td{border-top:2px solid #2e7d32;font-weight:700;font-size:16px}
.diadia .caixa tr.mov td{font-size:12px;color:#333}
.diadia .caixa tr.mov td:first-child{padding-left:14px}
.diadia .drefr{font-size:14px;color:#1d3f73;margin-right:10px;white-space:nowrap}.diadia .drefr b{display:inline-block;min-width:2ch;text-align:right;color:#2e7d32}
.diadia .dznav{display:flex;gap:4px}.diadia .dznav button{flex:1;padding:5px 6px;font-size:13px;font-weight:600;cursor:pointer}
.diadia .caixa .mes{color:#2e7d32}.diadia .caixa .menys{color:#b3261e}.diadia .caixa .neu{color:#1d56a5}
.diadia .caixa .itop{display:grid;grid-template-columns:1fr 1fr;gap:0 10px;font-size:12px;color:#444;border-bottom:1px solid #2e7d32;padding-bottom:4px;margin-bottom:4px}
.diadia .caixa table td{font-weight:600}
.diadia .caixa tr.sal td{font-size:17px;font-weight:700;background:#e6f2e6}
.diadia .caixa tr.quad td{font-weight:700}
.diadia .caixa details.det{margin-top:6px;font-size:12px}.diadia .caixa details.det td{font-weight:400}
.diadia .caixa details.det summary{cursor:pointer;color:#1d3f73}
.diadia .caixa .altres{margin-top:6px;border-top:1px dashed #999;padding-top:4px;font-size:12px;color:#444}
/* 2.916 (l'usuari, amb foto: «el ticket ha de ser más ancho y ha de poner el cliente»): Imprimir Tiquets sense la columna Caixa ni el refresc */
/* 2.919 (l'usuari: «déjamelo como estaba, solo poner el cliente»): la pantalla com abans, amb les 3 columnes i el refresc */
@media (max-width:900px){.diadia .dcols{grid-template-columns:1fr}}
</style>
<div class="diadia<?= isset($_GET['tiq']) ? ' tiq' : '' ?>" id="diadia" data-tx="<?= h(json_encode($TX, JSON_UNESCAPED_UNICODE)) ?>">
 <div class="dbar">
  <div class="dbots" id="dbots"><?php $obertes = botigues_obertes();
   foreach ($bots as $k => $n) { $ob = in_array((int)$k, $obertes, true);
     echo '<button type="button" data-t="' . $k . '"' . ($ob ? '' : ' class="tanc" title="' . h(t('Aquesta botiga encara no treballa amb l\'Oficina (no té la caixa oberta en aquesta base)')) . '"') . '>' . h($k . ' · ' . $n) . '</button> '; }
   if (!$bots) echo '<span class="err">' . h(t('Cap botiga té dades de Caixa en aquesta base.')) . '</span>'; ?>
   <small class="mut" style="margin-left:8px"><?= h(base_nom() . ' · ' . t('les botigues de la fitxa Botigues; les que no treballen en aquesta base no tenen tiquets')) ?></small></div>
  <div class="ddata"><span class="drefr" title="<?= h(t('Es refresca sol cada 10 segons')) ?>">⟳ <b id="drel">10</b> s · <?= h(t('últim')) ?> <span id="dult">—</span></span><button type="button" id="dant" title="<?= h(t('Dia anterior')) ?>">◀</button><input type="date" id="ddia" value="<?= date('Y-m-d') ?>"><button type="button" id="dseg" title="<?= h(t('Dia següent')) ?>">▶</button><button type="button" id="dav"><?= h(t('Avui')) ?></button></div>
 </div>
 <div class="dcols">
  <div class="dcol"><h3><?= h(t('Tiquets')) ?> <b id="dntic"></b></h3>
   <div class="rej" id="dllista" tabindex="0"><table><thead><tr><th class="n"><?= h(t('Núm.')) ?></th><th><?= h(t('Hora')) ?></th><th><?= h(t('Term.')) ?></th><th><?= h(t('Treballador')) ?></th><th><?= h(t('Client')) ?></th><th><?= h(t('Forma')) ?></th><th class="n"><?= h(t('Total')) ?></th></tr></thead><tbody id="dtics"></tbody></table></div></div>
  <?php // 2.913 (22/12/2026, l'usuari: «imprimir tickets: tienda y fecha, todos los tickets de arriba abajo, iluminamos el que queremos y al lado lo que tiene; después lo imprimimos o lo miramos»): botó per imprimir el tiquet triat ?>
  <div class="dcol"><h3><?= h(t('Tiquet')) ?> <b id="dtnum"></b><button type="button" id="dtimp"<?= isset($_GET['tiq']) ? '' : ' hidden' ?> style="margin-left:8px;font-size:14px;font-weight:700;color:#000;padding:2px 10px;cursor:pointer" title="<?= h(t('Imprimir aquest tiquet')) ?>">🖨 <?= h(t('Imprimir')) ?></button></h3><div class="dtic" id="dtic"></div></div>
  <div class="dcol"><h3><?= h(t('Caixa')) ?> <b id="dzn"></b></h3>
   <div class="dznav"><button type="button" id="dzant">◀ <?= h(t('Z anterior')) ?></button><button type="button" id="dzact"><?= h(t('Z actual')) ?></button><button type="button" id="dzseg"><?= h(t('Z següent')) ?> ▶</button></div>
   <div class="dcaixes" id="dcaixes"></div></div>
 </div>
 <p class="err" id="derr" role="status"></p>
</div>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, TX = JSON.parse($('diadia').dataset.tx);
  var tda = 0, tics = [], sel = -1, req = 0, reqL = 0, TIQ = $('diadia').classList.contains('tiq');
  var avui = function (x) { x = x || new Date(); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
  var eu = function (v) { return (+v || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  function get(qs) { return fetch('botigues.php?' + qs, {credentials: 'same-origin'}).then(function (r) { return r.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; }); }
  var clau = function (t) { return t ? t.y + '-' + t.z + '-' + t.d : ''; }, ultJson = '';
  // Es mira UNA Z (curZ). Com: 'act' = la Z actual, 'dia' = l'última Z del dia triat, -1/1 = Z anterior/següent, true = refresc automàtic (cada 10 s) de la mateixa Z:
  // en el refresc es manté el tiquet triat; si era l'últim, es passa al nou últim
  var curZ = null;
  function carrega(com) {
    if (!tda) return;
    var sol = com === true, qs = 'f=z&tienda=' + tda;
    if (com === 'dia') qs += '&data=' + encodeURIComponent($('ddia').value);
    else if (com !== 'act' && curZ) qs += '&any=' + curZ.y + '&z=' + curZ.z + (com === -1 || com === 1 ? '&dir=' + com : '');
    var n = ++req; if (!sol) $('derr').textContent = '';
    get(qs).then(function (j) {
      if (n !== req) return;
      if (j.error) { $('derr').textContent = j.error; return; }
      $('derr').textContent = '';
      var c0 = j.caixes[0]; if (!sol) curZ = c0 ? {y: c0.y, z: c0.z} : null;
      if (c0 && !sol && c0.fec) $('ddia').value = String(c0.fec).slice(0, 10);   // el dia de la Z que es mira
      $('dzn').textContent = c0 ? 'Z ' + c0.z : '';
      // sempre es va a l'últim tiquet de la Z (també en cada refresc); si no ha canviat res i ja hi és, no es toca res
      var js = JSON.stringify(j), igual = sol && js === ultJson; ultJson = js;
      if (igual && sel === tics.length - 1) return;
      var abans = clau(tics[sel]), scrC = $('dcaixes').scrollTop;
      if (!igual) { tics = j.tics; pintaTics(); pintaCaixes(j.caixes); if (sol) $('dcaixes').scrollTop = scrC; }
      if (!tics.length) { sel = -1; $('dtic').innerHTML = '<p class="mut">' + esc(TX.cap) + '</p>'; $('dtnum').textContent = ''; return; }
      var i = tics.length - 1;
      if (sol && abans) { for (var q = 0; q < tics.length; q++) if (clau(tics[q]) === abans && q < i) { sel = q; var tq = document.querySelector('#dtics tr[data-i="' + q + '"]'); if (tq) tq.classList.add('on'); return; } }   // 2.916: el que s'ha triat a mà es queda (abans saltava a l'últim)
      if (sol && clau(tics[i]) === abans) { sel = i; var tr = document.querySelector('#dtics tr[data-i="' + i + '"]'); if (tr) { tr.classList.add('on'); tr.scrollIntoView({block: 'nearest'}); } return; }   // ja era l'últim: no es tornen a demanar les línies
      tria(i);
    });
  }
  // rellotge del refresc: compte enrere de 10 s i hora de l'últim refresc
  var falta = 10, hhmmss = function () { var d = new Date(); return [d.getHours(), d.getMinutes(), d.getSeconds()].map(function (x) { return String(x).padStart(2, '0'); }).join(':'); };
  setInterval(function () {
    if (document.hidden) { $('drel').textContent = '⏸'; return; }
    // 2.919: també a Imprimir Tiquets es refresca (com abans); el tiquet triat a mà es queda
    if (--falta <= 0) { falta = 10; carrega(true); $('dult').textContent = hhmmss(); }
    $('drel').textContent = falta;
  }, 1000);
  // 2.918: lletra d'on ve el tiquet: M encàrrec a mà · P plantilla · W web · A Amics · 🅿 parking
  var ORGC = {M: '#ffe4c4', P: '#e9d5f5', W: '#cfe3ff', A: '#d6f5d6', K: '#eeeeee'};
  function orgB(t) { return '<b title="' + esc(t.orgr || '') + '" style="display:inline-block;min-width:1.6em;text-align:center;border:1px solid #888;border-radius:4px;font-size:11px;color:#000;background:' + (ORGC[t.org] || '#eee') + '">' + (t.org === 'K' ? '🅿' : esc(t.org)) + '</b>'; }
  function pintaTics() {
    var h = '', zAnt = null, tot = 0;
    tics.forEach(function (t, i) {
      if (t.z !== zAnt) { h += '<tr class="zsep"><td colspan="7">Z ' + t.z + '</td></tr>'; zAnt = t.z; }
      tot += +t.tot;
      h += '<tr class="ttic" data-i="' + i + '"><td class="n">' + (t.org ? orgB(t) + ' ' : '') + t.d + (t.off ? ' <span title="' + esc(TX.Sense + ' · ' + t.off) + '">📴</span>' : '') + '</td><td>' + esc(t.h) + '</td><td>' + esc(t.ter) + '</td><td>' + esc(t.nom) + '</td><td>' + (t.cli ? esc((t.clin || '').trim() || '#' + t.cli) : esc(t.cxn || '')) + '</td><td>' + esc(t.cob || TX.Efectiu) + '</td><td class="n">' + eu(t.tot) + '</td></tr>';
    });
    $('dtics').innerHTML = h || '<tr><td colspan="7" class="mut">' + esc(TX.cap) + '</td></tr>';
    $('dntic').textContent = tics.length ? tics.length + ' · ' + eu(tot) + ' €' : '';
  }
  function tria(i) {
    if (i < 0 || i >= tics.length) return;
    sel = i; var t = tics[i];
    document.querySelectorAll('#dtics tr.on').forEach(function (r) { r.classList.remove('on'); });
    var tr = document.querySelector('#dtics tr[data-i="' + i + '"]'); if (tr) { tr.classList.add('on'); tr.scrollIntoView({block: 'nearest'}); }
    $('dtnum').textContent = 'Z ' + t.z + ' · ' + t.d;
    var n = ++reqL;
    get('f=lin&tienda=' + tda + '&any=' + t.y + '&z=' + t.z + '&doc=' + t.d).then(function (j) {
      if (n !== reqL) return;
      if (j.error) { $('dtic').innerHTML = '<p class="err">' + esc(j.error) + '</p>'; return; }
      var h = '<div class="cap"><span>' + esc(TX.Dependenta) + '</span><b>' + esc(t.nom) + '</b><span>' + esc(TX.Client) + '</span><b>' + (t.cli ? esc(t.clin || '') + ' #' + t.cli : '—') + '</b>'
        + '<span>' + esc(TX.Hora) + '</span><b>' + esc(t.h) + '</b><span>' + esc(TX.Cobrament) + '</span><b>' + esc(t.cob || TX.Efectiu) + (t.cob && +t.efe > 0 ? ' (' + TX.Efectiu.toLowerCase() + ' ' + eu(t.efe) + ')' : '') + '</b></div>'
        + (t.off ? '<p style="margin:6px 0;padding:5px 8px;background:#fff3e0;border:1px solid #e07000;color:#8a4500;border-radius:4px">📴 <b>' + esc(TX.Sense) + '</b> · ' + esc(TX.Paper) + ' <b>' + esc(t.off) + '</b>' + (t.offe ? ' · ' + esc(TX.Arribat) + ' ' + esc(String(t.offe).slice(0, 16)) : '') + '</p>' : '');
      h += '<table><thead><tr><th>' + esc(TX.Article) + '</th><th class="n">' + esc(TX.Quant) + '</th><th class="n">' + esc(TX.Preu) + '</th><th class="n">' + esc(TX.Import) + '</th></tr></thead><tbody>';
      j.ls.forEach(function (l) { h += '<tr><td>' + esc(l.d) + '</td><td class="n">' + (+l.c).toLocaleString('es-ES', {maximumFractionDigits: 3}) + '</td><td class="n">' + eu(l.p) + '</td><td class="n">' + eu(l.i) + '</td></tr>'; });
      h += '</tbody><tfoot><tr><td colspan="3">' + esc(TX.Total) + '</td><td class="n">' + eu(t.tot) + ' €</td></tr></tfoot></table>';
      $('dtic').innerHTML = h;
    });
  }
  // 2.913: imprimir el tiquet triat. S'obre una finestra amb la vista prèvia (a dalt els botons Imprimir i Tancar) i no s'imprimeix res fins que es toca Imprimir.
  $('dtimp').onclick = function () {
    var t = tics[sel]; if (!t) { $('derr').textContent = TX.tria; return; }
    var bot = (document.querySelector('#dbots button.on') || {}).textContent || '';
    var w = window.open('', '_blank', 'width=460,height=720'); if (!w) { $('derr').textContent = 'El navegador ha bloquejat la finestra.'; return; }
    var dmy = String(t.f || '').slice(8, 10) + '/' + String(t.f || '').slice(5, 7) + '/' + String(t.f || '').slice(0, 4);
    w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>Tiquet ' + esc(t.z + '-' + t.d) + '</title><style>body{font:14px system-ui,sans-serif;margin:0;color:#000}.bar{position:sticky;top:0;background:#eef2f9;border-bottom:1px solid #9fb3d6;padding:8px;display:flex;gap:8px}.bar button{font:700 16px system-ui;padding:6px 16px;color:#000;cursor:pointer}.tq{max-width:80mm;margin:10px auto;padding:6px}.tq h2{font-size:16px;margin:0 0 4px;text-align:center}.tq p{margin:2px 0;text-align:center}.cap{display:grid;grid-template-columns:auto 1fr;gap:2px 8px;margin:8px 0}.cap span{color:#444}table{width:100%;border-collapse:collapse}th,td{padding:2px;text-align:left;font-size:13px}th{border-bottom:1px solid #000}.n{text-align:right}tfoot td{font-weight:700;font-size:15px;border-top:2px solid #000}@media print{.bar{display:none}.tq{margin:0}}</style></head><body>'
      + '<div class="bar"><button onclick="print()">🖨 Imprimir</button><button onclick="close()">✖ Tancar</button></div>'
      + '<div class="tq"><h2>' + esc(bot) + '</h2><p>' + dmy + ' · ' + esc(t.h) + ' · Z ' + esc(t.z) + ' · Tiquet ' + esc(t.d) + '</p>' + $('dtic').innerHTML + '</div></body></html>');
    w.document.close();
  };
  function pintaCaixes(cs) {
    if (!cs.length) { $('dcaixes').innerHTML = '<p class="mut">' + esc(TX.capz) + '</p>'; return; }
    // com l'INFORME TRESORERIA del tpvwin, sense quadrament mentre la Z és oberta. Verd = suma, vermell = resta, blau = neutre (no mou efectiu)
    var fila = function (txt, imp, cl, sig) { return '<tr><td>' + esc(txt) + '</td><td class="n ' + (cl || '') + '">' + (sig || '') + eu(imp) + '</td></tr>'; };
    var obertes = {}; document.querySelectorAll('#dcaixes details[open]').forEach(function (d) { obertes[d.dataset.z] = 1; });   // el detall obert es manté en refrescar
    var dmy = function (f) { return f ? String(f).slice(8, 10) + '/' + String(f).slice(5, 7) + '/' + String(f).slice(0, 4) : ''; };
    $('dcaixes').innerHTML = cs.map(function (c) {
      var h = '<div class="caixa"><h4><b>Z ' + c.z + '</b><small>' + dmy(c.fec) + (c.hora ? ' · ' + esc(c.tancada ? TX.tancada : TX.oberta) + ' ' + esc(c.hora) : ' · ' + esc(TX.oberta)) + '</small></h4>'
        + '<div class="itop"><span>' + esc(TX.Tiquets).toUpperCase() + ' <b>' + c.n + '</b></span><span>TICK. NEG. <b>' + c.neg + '</b></span><span>' + esc(TX.Vendes).toUpperCase() + ' <b>' + eu(c.vendes) + '</b></span><span>APER. <b>' + c.ape + '</b></span></div><table>';
      h += fila(TX['Saldo inicial'].toUpperCase(), c.ini, 'mes', '+ ');
      h += fila(TX.Efectiu.toUpperCase(), c.efe, 'mes', '+ ');
      c.tipus.forEach(function (m) { var cl = !m.efe ? 'neu' : (+m.t === 1 ? 'menys' : 'mes'); h += fila((m.d || '#' + m.c).toUpperCase(), m.i, cl, !m.efe ? '' : (+m.t === 1 ? '− ' : '+ ')); });
      if (+c.fiat) h += fila(TX.Fiat, c.fiat, 'neu');
      h += '<tr class="tot"><td>' + esc(TX.Total) + '</td><td class="n">' + eu(c.total) + ' €</td></tr>';
      if (c.tancada && c.tsal !== null && (+c.tsal || +c.tcan)) {      // Z tancada: el que es va fer en tancar (com el tpvwin)
        h += fila(TX.Sortida, c.tsal, 'menys', '− ') + fila(TX.Saldo, c.total - c.tsal) + fila(TX.Canvi, c.tcan);
        h += '<tr class="quad"><td>' + esc(+c.tcua === 0 ? TX.Quadra : (c.tcua > 0 ? TX['Quad neg'] : TX['Quad pos'])) + '</td><td class="n ' + (+c.tcua === 0 ? 'mes' : 'menys') + '">' + eu(Math.abs(c.tcua)) + '</td></tr>';
      } else if (!c.tancada) h += '<tr class="sal"><td>' + esc(TX['Saldo ara']) + '</td><td class="n">' + eu(c.total) + ' €</td></tr>';
      h += '</table>';
      // 2.921 (22/12/2026, l'usuari: «en la Z, que lo ves todo, tiene que haber monedas»): sortida i canvi de cada moneda i bitllet
      if (c.mon && c.mon.length) h += '<details class="det" data-z="m' + c.z + '"' + ' open' + '><summary>' + esc(TX.Monedes) + '</summary><table><tr class="mov"><td></td><td class="n"><b>' + esc(TX.Sortida) + '</b></td><td class="n"><b>' + esc(TX.Canvi) + '</b></td></tr>' + c.mon.map(function (m) {
        return '<tr class="mov"><td>' + esc(m[0]) + '</td><td class="n">' + (m[1] || '') + '</td><td class="n">' + (m[2] || '') + '</td></tr>';
      }).join('') + '<tr class="tot"><td>' + esc(TX.Total) + '</td><td class="n">' + eu(c.tsal || 0) + '</td><td class="n">' + eu(c.tcan || 0) + '</td></tr></table></details>';   // 2.924 (l'usuari: «el total de sortida y el total de cambio»)
      if (c.movs.length) h += '<details class="det" data-z="' + c.z + '"' + (obertes[c.z] ? ' open' : '') + '><summary>' + esc(TX.Moviments) + ' (' + c.movs.length + ')</summary><table>' + c.movs.map(function (m) {
        return '<tr class="mov"><td>' + esc(m.h) + ' ' + esc(m.d) + (m.n ? ' · ' + esc(m.n) : '') + (m.c ? ' · ' + esc(m.c) : '') + (m.j ? ' <span class="mut">(' + esc(m.j) + ')</span>' : '') + '</td><td class="n">' + eu(m.i) + '</td></tr>';
      }).join('') + (function () {   // 2.925 (l'usuari: «la suma de los movimientos abajo; en estas listas poner las sumas siempre va bien»)
        var s = {0: 0, 1: 0, x: 0}; c.movs.forEach(function (m) { var k = +m.t === 0 ? 0 : (+m.t === 1 ? 1 : 'x'); s[k] += +m.i || 0; });
        return '<tr class="tot"><td>' + esc(TX.Entrades) + '</td><td class="n mes">+ ' + eu(s[0]) + '</td></tr><tr class="tot"><td>' + esc(TX.Sortides) + '</td><td class="n menys">− ' + eu(s[1]) + '</td></tr>' + (s.x ? '<tr class="tot"><td>' + esc(TX.Total) + ' (altres)</td><td class="n neu">' + eu(s.x) + '</td></tr>' : '');
      })() + '</table></details>';
      return h + '</div>';
    }).join('');
  }
  $('dbots').onclick = function (e) {
    var b = e.target.closest('[data-t]'); if (!b) return;
    document.querySelectorAll('#dbots button').forEach(function (x) { x.classList.toggle('on', x === b); });
    tda = +b.dataset.t; curZ = null; carrega('dia'); $('dllista').focus();   // 2.920 (l'usuari: «cuando entras, con la fecha de hoy no sale nada; has de mover la fecha»): s'obre amb el dia que hi ha posat (avui)
  };
  $('dtics').onclick = function (e) { var r = e.target.closest('[data-i]'); if (r) { tria(+r.dataset.i); $('dllista').focus(); } };
  $('dllista').onkeydown = function (e) {
    var k = {ArrowDown: 1, ArrowUp: -1, PageDown: 10, PageUp: -10}[e.key];
    if (e.key === 'Home') k = -1e9; if (e.key === 'End') k = 1e9;
    if (!k || !tics.length) return; e.preventDefault();
    tria(Math.max(0, Math.min(tics.length - 1, (sel < 0 ? 0 : sel) + k)));
  };
  var mouDia = function (d) { var x = new Date($('ddia').value + 'T12:00:00'); if (isNaN(x)) x = new Date(); x.setDate(x.getDate() + d); $('ddia').value = avui(x); carrega('dia'); };
  $('dant').onclick = function () { mouDia(-1); }; $('dseg').onclick = function () { mouDia(1); };
  $('dav').onclick = function () { carrega('act'); };
  $('ddia').onchange = function () { carrega('dia'); };
  $('dzant').onclick = function () { carrega(-1); }; $('dzseg').onclick = function () { carrega(1); }; $('dzact').onclick = function () { carrega('act'); };
  if ($('bref')) $('bref').onclick = function () { carrega('mateixa'); };
  // 2.592 (l'usuari): sempre s'obre amb la primera botiga (abans, l'última que s'havia mirat)
  var b0 = document.querySelector('#dbots button[data-t]');
  if (b0) b0.click();
})();
</script>
<?php finestra_fi(); foot();
