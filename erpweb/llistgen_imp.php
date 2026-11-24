<?php
// Llistat General Factures: fet el 25/11/2026 a petició de l'usuari, com FACWIN Comptabilitat > «Llistats Generals»
// (LisImpos, Produc 76, informe Rep300d). Surt dels apunts de factura del diari de l'exercici (lin_par i lin_serf informats):
//   Emeses: línies de la 477 (IVA repercutit), per data, sèrie i número de factura.
//   Rebudes: línies de la 472 (IVA suportat) i de la 631 (una sola línia per assentament: base = total factura, «R. Equiv.»),
//            per partida del proveïdor (proveed.g_par), data, sèrie i número de factura.
//   Una línia per tipus d'IVA; les dades de la factura (data, factura, subcompta, nom, NIF, total) només a la primera.
//   Emeses de caixa (570) i factures manuals de clients (430 sense data de factura): el total es refà amb les línies 477 de l'assentament.
//   Cont.: estat del primer venciment (facrec / facrem): C = cobrat/pagat per caixa (570), B = per banc, P = pendent
//          (a les rebudes, davant, els 3 primers dígits de la partida del proveïdor).
//   Al peu de cada pàgina «Suma i segueix» (acumulat) i al final el TOTAL, com FACWIN. Sèrie B (privada) només amb veu_serie().
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $any = any_actual();
$reb = ($g['qui'] ?? 'em') === 'reb';
$titol = t('Llistat General Factures') . ' ' . t($reb ? 'Rebudes' : 'Emeses');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : "$any-01-01";
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : "$any-12-31";
$ctaI = trim((string)($g['cta_i'] ?? '')); $ctaF = trim((string)($g['cta_f'] ?? ''));
if ($ctaF === '' && $ctaI !== '') $ctaF = $ctaI;                                   // com FACWIN: final buida = la inicial
$serieF = in_array($g['ser'] ?? '', ['A', 'B'], true) ? $g['ser'] : '';           // sèrie dels apunts ('' = totes); sense permís serie_privada() hi posa la A
if (!veu_serie()) $serieF = 'A';
$en = fn($x) => number_format((float)$x, 2, '.', ','); $e0 = fn($x) => abs((float)$x) < 0.005 ? '' : number_format((float)$x, 2, '.', ',');
$pc = fn($x) => rtrim(rtrim(number_format((float)$x, 2, '.', ''), '0'), '.');
$dd = fn($d) => $d ? date('d/m/y', strtotime((string)$d)) : '';
$exporta = !empty($g['excel']) || !empty($g['csv']);
$emp = ficha_empresa(); $err = ''; $rows = [];
try {
    $w = ['d.`any` = ?', 'd.lin_fec BETWEEN ? AND ?', "COALESCE(d.lin_par, '') <> ''", "COALESCE(d.lin_serf, '') <> ''"]; $p = [$any, $des, $fin];
    $w[] = $reb ? "LEFT(d.lin_cta, 3) IN ('472', '631')" : "LEFT(d.lin_cta, 3) = '477'";
    if ($ctaI !== '') { $w[] = 'd.lin_par >= ?'; $p[] = $ctaI; }
    if ($ctaF !== '') { $w[] = 'd.lin_par <= ?'; $p[] = $ctaF; }
    if ($serieF !== '') { $w[] = 'd.lin_ser = ?'; $p[] = $serieF; }
    if (!veu_serie()) { $w[] = "COALESCE(d.lin_ser, '') <> ?"; $w[] = "COALESCE(d.lin_serf, '') <> ?"; $p[] = SERIE_PRIVADA; $p[] = SERIE_PRIVADA; }
    $sql = 'SELECT d.lin_clave, d.lin_num, d.lin_ser, d.lin_fec, d.lin_cta, d.lin_par, d.lin_fecf, d.lin_totf, d.lin_deb, d.lin_hab, d.lin_serf, d.lin_fra,'
         . ' d.lin_iva, d.lin_imp, d.lin_req, d.lin_totr, s.g_des, s.g_dni, ' . ($reb ? 'pv.g_par' : "'' g_par")
         . ' FROM diario d LEFT JOIN subcta s ON s.`any` = d.`any` AND s.g_cod = d.lin_par'
         . ($reb ? " LEFT JOIN (SELECT cli_con, MIN(g_par) g_par FROM proveed WHERE COALESCE(cli_con, '') <> '' GROUP BY cli_con) pv ON pv.cli_con = d.lin_par" : '')
         . ' WHERE ' . implode(' AND ', $w)
         . ($reb ? ' ORDER BY pv.g_par, d.lin_fec, d.lin_serf, d.lin_fra, d.lin_clave, d.lin_iva, d.lin_num'
                 : ' ORDER BY d.lin_fec, d.lin_serf, d.lin_fra, d.lin_par, d.lin_clave, d.lin_iva, d.lin_num');
    $rs = q($sql, $p);
    // Emeses de caixa / manuals: total de l'assentament a partir de les seves línies de la 477 (com FACWIN)
    $tot477 = [];
    if (!$reb && $rs) foreach (q("SELECT lin_clave, SUM(COALESCE(lin_hab, 0) + COALESCE(lin_imp, 0)) hi, SUM(COALESCE(lin_totf, 0)) tf FROM diario WHERE `any` = ? AND lin_fec BETWEEN ? AND ? AND LEFT(lin_cta, 3) = '477' GROUP BY lin_clave", [$any, $des, $fin]) as $x)
        $tot477[(string)$x['lin_clave']] = $x;
    // Estat del primer venciment de cada factura (cobrada/pagada per caixa, per banc o pendent)
    $venc = [];
    if ($rs) foreach (q('SELECT alb_clavef, alb_serie, alb_fact, alb_cta FROM ' . ($reb ? 'facrem' : 'facrec') . ' WHERE alb_any = ? AND alb_clavef <> ? ORDER BY alb_clavef, alb_num', [$any, 'ACOMPTE']) as $x) {
        $c = trim((string)$x['alb_cta']);
        $st = $c === '' ? 'P' : (substr($c, 0, 3) === '570' ? 'C' : 'B');
        if ((string)$x['alb_serie'] !== '' && $x['alb_fact'] !== null) $venc['s|' . $x['alb_serie'] . '|' . (int)$x['alb_fact']] ??= $st;
        $venc['k|' . $x['alb_clavef']] ??= $st;
    }
    $ant = null; $vist631 = [];
    foreach ($rs as $r) {
        $clave = (string)$r['lin_clave'];
        $es631 = substr((string)$r['lin_cta'], 0, 3) === '631';
        if ($es631) { if (isset($vist631[$clave])) continue; $vist631[$clave] = 1; }
        $base = $es631 ? (float)$r['lin_totf'] : (float)$r['lin_imp'];
        $quota = ($es631 || abs((float)$r['lin_imp']) < 0.005) ? 0.0 : ($reb ? (float)$r['lin_deb'] - (float)$r['lin_hab'] : (float)$r['lin_hab'] - (float)$r['lin_deb']);
        $nova = $clave !== $ant; $ant = $clave;
        $totf = 0.0; $cont = '';
        if ($nova) {
            $totf = (float)$r['lin_totf'];
            $part = substr((string)$r['lin_par'], 0, 3);
            if (!$reb && $part === '570') $totf = (float)($tot477[$clave]['hi'] ?? 0);
            elseif (!$reb && $part === '430' && empty($r['lin_fecf'])) $totf = (float)($tot477[$clave]['tf'] ?? 0);
            $est = '';
            if ((string)$r['lin_fra'] !== '')
                $est = $venc['s|' . $r['lin_serf'] . '|' . (int)$r['lin_fra']] ?? $venc['k|' . $r['lin_serf'] . $r['lin_fra']] ?? $venc['k|' . $r['lin_ser'] . $r['lin_fra']] ?? '';
            $cont = trim(($reb ? substr((string)$r['g_par'], 0, 3) . ' ' : '') . $est);
        }
        $html = '<tr><td>' . ($nova ? h($dd($r['lin_fec'])) : '') . '</td><td>' . ($nova ? h($dd($r['lin_fecf'])) : '') . '</td><td>' . ($nova ? h($r['lin_serf'] . ' ' . $r['lin_fra']) : '') . '</td>'
              . '<td>' . ($nova ? h((string)$r['lin_par']) : '') . '</td><td>' . ($nova ? h((string)$r['g_des']) : '') . '</td><td>' . ($nova ? h((string)$r['g_dni']) : '') . '</td>'
              . '<td class="n">' . $e0($base) . '</td><td class="n">' . h($es631 ? t('R. Equiv.') : $pc($r['lin_iva'])) . '</td><td class="n">' . $e0($quota) . '</td>'
              . '<td class="n">' . ((float)$r['lin_req'] ? h($pc($r['lin_req'])) : '') . '</td><td class="n">' . $e0($r['lin_totr']) . '</td>'
              . '<td class="n">' . ($nova ? $en($totf) : '') . '</td><td>' . h($cont) . '</td></tr>';
        $rows[] = ['h' => $html, 'b' => $base, 'q' => $quota, 'r' => (float)$r['lin_totr'], 't' => $totf];
    }
} catch (Throwable $e) { error_log('erpweb llistgen: ' . $e->getMessage()); $err = motivo_bd($e); }
$cols = '<colgroup><col style="width:15mm"><col style="width:15mm"><col style="width:18mm"><col style="width:20mm"><col><col style="width:22mm"><col style="width:22mm"><col style="width:16mm"><col style="width:19mm"><col style="width:10mm"><col style="width:16mm"><col style="width:22mm"><col style="width:16mm"></colgroup>'
      . '<thead><tr><th>' . h(t('Data')) . '</th><th>' . h(t('D.Fra.')) . '</th><th>' . h(t('Factura')) . '</th><th>' . h(t('Contrap.')) . '</th><th>' . h(t('Raó Social')) . '</th><th>' . h(t('NIF')) . '</th>'
      . '<th class="n">' . h(t('Base Imp.')) . '</th><th class="n">% ' . h(t('IVA')) . '</th><th class="n">' . h(t('IVA')) . '</th><th class="n">% ' . h(t('Eq.')) . '</th><th class="n">' . h(t('Equiv.')) . '</th><th class="n">' . h(t('Total')) . '</th><th>' . h(t('Cont.')) . '</th></tr></thead>';
$rang = t('Des de') . ' ' . date('d/m/Y', strtotime($des)) . ' ' . t('a') . ' ' . date('d/m/Y', strtotime($fin));
if ($ctaI !== '' || $ctaF !== '') $rang .= ' · ' . t('Subcompta') . ' ' . ($ctaI !== '' ? $ctaI : '…') . ' - ' . ($ctaF !== '' ? $ctaF : '…');
if ($serieF !== '') $rang .= ' · ' . t('Sèrie') . ' ' . $serieF;
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($rang) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><span>' . h(t('Exercici')) . ' ' . $any . '</span></div>'
                   . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$suma = fn(string $cls, string $tx, array $s) => '<tr class="' . $cls . '"><td colspan="6">' . h($tx) . '</td><td class="n">' . $en($s['b']) . '</td><td></td><td class="n">' . $en($s['q'])
                                             . '</td><td></td><td class="n">' . $e0($s['r']) . '</td><td class="n">' . $en($s['t']) . '</td><td></td></tr>';
$pagines = [];
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rows) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="13">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
else {
    $acc = ['b' => 0.0, 'q' => 0.0, 'r' => 0.0, 't' => 0.0];
    $trossos = $exporta ? [$rows] : array_chunk($rows, 33);                       // Excel / CSV: sense «Suma i segueix»
    $nt = count($trossos);
    foreach ($trossos as $i => $tros) {
        $fs = [];
        foreach ($tros as $x) { $fs[] = $x['h']; foreach (['b', 'q', 'r', 't'] as $k) $acc[$k] += $x[$k]; }
        $fs[] = $i < $nt - 1 ? $suma('lsub', t('Suma i segueix'), $acc) : $suma('ltot', t('TOTAL'), $acc);
        $pagines[] = '<div class="lfull">' . $cap($i + 1) . implode('', $fs) . '</tbody></table></div>';
    }
}
llistat_sortida($pagines, $titol, '', 297, 210);
