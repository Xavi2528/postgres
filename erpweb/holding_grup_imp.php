<?php
// 2.627: Balanç del grup (inc/holding.php, ho_grup): una columna per empresa, suma, eliminacions i grup. m=res resum · m=cta per comptes de 3 xifres.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_once __DIR__ . '/inc/holding.php';
require_login();
ho_entra('comptes.php');
$any = any_actual(); $cta = ($_GET['m'] ?? '') === 'cta'; $fin = ho_data(is_string($_GET['fin'] ?? null) ? $_GET['fin'] : '') ?: "$any-12-31";
$f = ficha_empresa() ?? []; $titol = t('Balanç del grup'); $files = []; $err = ''; $emps = []; $cap = null;
$n = fn($x): string => abs((float)$x) < 0.005 ? '' : number_format((float)$x, 2, ',', '.');
try {
    ho_taules(); $tria = array_map('intval', array_filter((array)($_GET['emp'] ?? []), 'is_scalar')); $ids = [];
    foreach (q("SELECT * FROM hold_emp WHERE COALESCE(base, '') <> '' ORDER BY nom, id") as $e) if (in_array((int)$e['id'], $tria, true) && nombre_base_ok((string)$e['base'])) { $ids[] = (int)$e['id']; $emps[] = ['nom' => $e['nom'], 'base' => $e['base'], 'pct' => $e['pct'], 'nif' => $e['nif']]; }
    if (in_array(0, $tria, true)) array_unshift($emps, ['nom' => (string)($f['em_nom'] ?? 'Holding'), 'base' => (string)cfg('base'), 'pct' => null, 'nif' => (string)($f['em_dni'] ?? ''), 'fixes' => ho_fixes($any, $ids)]);
    if (!$emps) throw new RuntimeException(t('Marca alguna empresa.'));
    if (count($emps) > 8) throw new RuntimeException(t('A la fulla hi caben 8 empreses: marca\'n menys.'));
    $g = ho_grup($emps, $any, $fin); $I = array_keys($emps); $varies = count($emps) > 1; $nc = 1 + count($emps) + ($varies ? 3 : 0);
    if ($varies) foreach ($emps as $e) if (ho_nif($e['nif']) === '') $g['avis'][] = $e['nom'] . ': ' . t('no té NIF a la fitxa: no es pot eliminar el que és amb ella.');
    $w = min(30, (int)floor(205 / ($nc - 1)));
    $cols = '<colgroup><col>' . str_repeat('<col style="width:' . $w . 'mm">', $nc - 1) . '</colgroup><thead><tr><th>' . h(t($cta ? 'Compte' : 'Concepte')) . '</th>';
    foreach ($emps as $e) $cols .= '<th class="n" title="' . h($e['nom']) . '">' . h(mb_substr($e['nom'], 0, 16)) . '</th>';
    if ($varies) foreach (['Suma', 'Entre elles', 'GRUP'] as $x) $cols .= '<th class="n">' . h(t($x)) . '</th>';
    $cols .= '</tr></thead>';
    $cap = fn(int $p) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t('Fins a') . ' ' . date('d/m/Y', strtotime($fin))) . '</span></div><div class="lemp"><b>' . h((string)($f['em_nom'] ?? '')) . '</b><span>' . h(t('Exercici')) . ' ' . $any . '</span></div><div class="lpag">' . h(t('Pag.')) . ' ' . $p . '</div><table class="ll">' . $cols . '<tbody>';
    $fila = function (string $tx, array $vs, ?float $el = null, string $cl = '') use ($n, $varies): string {   // $el = el que s'elimina
        $h = '<tr' . ($cl ? ' class="' . $cl . '"' : '') . '><td>' . h($tx) . '</td>'; foreach ($vs as $v) $h .= '<td class="n">' . $n($v) . '</td>';
        if ($varies) $h .= '<td class="n">' . $n(array_sum($vs)) . '</td><td class="n">' . $n($el ?? 0) . '</td><td class="n"><b>' . $n(array_sum($vs) + ($el ?? 0)) . '</b></td>';
        return $h . '</tr>';
    };
    $grup = fn(string $tx) => '<tr class="lgrup"><td colspan="' . $nc . '">' . h(t($tx)) . '</td></tr>'; $zero = array_fill_keys($I, 0.0);
    if ($cta) {
        $noms = []; foreach (q("SELECT g_cod, g_des FROM btitulo WHERE LENGTH(g_cod) = 3 AND COALESCE(g_des, '') <> ''") as $x) $noms[(string)$x['g_cod']] = (string)$x['g_des'];
        $noms = ['240' => 'Participaciones empresas del grupo', '242' => 'Créditos l/p a partes vinculadas', '532' => 'Créditos c/p a partes vinculadas', '163' => 'Deudas l/p con partes vinculadas', '513' => 'Deudas c/p con partes vinculadas', '760' => 'Ingresos de participaciones (dividendos)', '762' => 'Ingresos de créditos', '662' => 'Intereses de deudas', '433' => 'Clientes, empresas del grupo', '705' => 'Prestaciones de servicios'] + $noms;
        $tots = $zero; $tE = 0.0;
        foreach ($g['cta'] as $k => $vs) { $k = (string)$k; $v = $zero; foreach ($vs as $i => $x) { $v[$i] = $x; $tots[$i] += $x; } $el = $g['elimc'][$k] ?? 0.0; $tE += $el; $files[] = $fila($k . ' ' . ($noms[$k] ?? ''), $v, $el); }
        if ($varies) { $files[] = $fila(t('Participacions i dividends, contra capital i reserves'), $zero, $g['adj']); $files[] = $fila(t('Diferències entre empreses'), $zero, $g['dif']); $tE += $g['adj'] + $g['dif']; }
        $files[] = $fila(t('TOTAL') . ' (' . t('ha de ser 0') . ')', $tots, $tE, 'ltot');
        $files[] = '<tr><td colspan="' . $nc . '">' . h(t('Saldo deutor en positiu i creditor en negatiu.')) . '</td></tr>';
    } else {
        $l = fn(string $k, string $tx, string $cl = '') => $fila(t($tx), array_map(fn($i) => $g['col'][$i][$k], $I), $g['elim'][$k], $cl);
        $files[] = $grup('RESULTATS'); foreach (HO_RES as $k => $tx) $files[] = $l($k, $tx, $k === '=res' ? 'ltot' : ($k[0] === '=' ? 'lsub' : ''));
        if (array_filter($emps, fn($e) => $e['pct'] !== null)) {
            $h = '<tr><td>' . h(t('Part de la holding en el resultat')) . '</td>'; foreach ($I as $i) $h .= '<td class="n">' . ($emps[$i]['pct'] !== null ? $n($g['col'][$i]['=res'] * (float)$emps[$i]['pct'] / 100) : '') . '</td>';
            $files[] = $h . ($varies ? '<td></td><td></td><td></td>' : '') . '</tr>';
        }
        $sum = function (array $ks, string $tx, float $mes = 0.0) use ($g, $I, $fila): string { $v = []; foreach ($I as $i) { $v[$i] = 0.0; foreach ($ks as $k) $v[$i] += $g['col'][$i][$k]; } $e = $mes; foreach ($ks as $k) $e += $g['elim'][$k]; return $fila(t($tx), $v, $e, 'ltot'); };
        $files[] = $grup('ACTIU'); foreach (HO_ACT as $k => $tx) $files[] = $l($k, $tx); $files[] = $sum(array_keys(HO_ACT), 'TOTAL ACTIU');
        $files[] = $grup('PATRIMONI I DEUTES'); foreach (HO_PAS as $k => $tx) $files[] = $l($k, $tx);
        if ($varies && $g['dif'] != 0.0) $files[] = $fila(t('Diferències entre empreses'), $zero, -$g['dif']);
        $files[] = $sum(array_keys(HO_PAS), 'TOTAL PATRIMONI I DEUTES', -$g['dif']);
    }
    if ($varies && $g['dif'] != 0.0) $g['avis'][] = sprintf(t('Hi ha %s € de diferències entre els llibres de les empreses: una ho té apuntat i l\'altra no, o falta el NIF a la subcompta.'), number_format($g['dif'], 2, ',', '.'));
    foreach ($g['avis'] as $a) $files[] = '<tr class="av"><td colspan="' . $nc . '"><b>⚠</b> ' . h($a) . '</td></tr>';
} catch (Throwable $e) { if ($e instanceof PDOException) error_log('erpweb holding_grup: ' . $e->getMessage()); $err = $e instanceof PDOException ? t('No es pot llegir la base d\'alguna empresa: torna-la a connectar a «Balanç del grup».') : $e->getMessage(); }
llistat_sortida($err || !$cap ? ['<div class="lfull"><p>' . h($err) . '</p></div>'] : llistat_pagines($cap, $files, 32), $titol, '.ll tr.av td{white-space:normal}', 297, 210);
