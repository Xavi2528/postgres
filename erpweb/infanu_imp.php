<?php
// Llistat de l'Informe anual (com FACWIN): comptes 600-799 del diari de l'exercici, per trimestres (el mes = lin_gru),
// agrupats en Vendes (7..., en positiu), Compra (600-612), Personal (640-649) i Despeses (620-639, 650-699). Per import o per %.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $any = any_actual();
$niv = ($g['niv'] ?? '3') === '9' ? 9 : 3; $pc = ($g['per'] ?? 'imp') === 'pc';
$w = ['`any` = ?', 'lin_tip <> 10', "lin_cta >= '600000000'", "lin_cta <= '799999999'"]; $p = [$any];
if (empty($g['totes'])) { $w[] = 'lin_ser = ?'; $p[] = in_array($g['serie'] ?? 'A', ['A', 'B'], true) ? $g['serie'] : 'A'; }
$cens = !empty($g['percen']) ? array_values(array_filter(array_map('intval', (array)($g['cen'] ?? [])))) : [];
if ($cens) { $w[] = 'lin_cen IN (' . implode(',', array_fill(0, count($cens), '?')) . ')'; $p = array_merge($p, $cens); }
$err = ''; $comptes = [];
try {
    foreach (q('SELECT lin_gru, lin_cta, SUM(COALESCE(lin_deb, 0)) d, SUM(COALESCE(lin_hab, 0)) h FROM diario WHERE ' . implode(' AND ', $w) . ' GROUP BY lin_gru, lin_cta', $p) as $r) {
        $cta = substr((string)$r['lin_cta'], 0, $niv); $mes = (int)$r['lin_gru']; $tri = $mes >= 10 ? 4 : ($mes >= 7 ? 3 : ($mes >= 4 ? 2 : 1));
        $tot = (float)$r['d'] - (float)$r['h']; $c3 = substr($cta, 0, 3);
        if ($cta[0] === '7') { $tot = -$tot; $grup = [1, t('Vendes')]; }
        elseif ($c3 >= '600' && $c3 <= '612') $grup = [2, 'COMPRA'];
        elseif ($c3 >= '640' && $c3 <= '649') $grup = [3, 'PERSONAL'];
        else $grup = [4, mb_strtoupper(t('Despesses'))];
        $comptes[$cta] ??= ['g' => $grup, 'cta' => $cta, 't' => [1 => 0.0, 0.0, 0.0, 0.0]];
        $comptes[$cta]['t'][$tri] += $tot;
    }
    // noms: nivell 3 = balanç; nivell 9 = subcompta
    foreach ($comptes as $cta => &$c) {
        $n = $niv === 3 ? q1('SELECT bal_nom n FROM balance WHERE bal_cta LIKE ? ORDER BY bal_cta, id LIMIT 1', [$cta . '%']) : q1('SELECT g_des n FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $cta]);
        $c['nom'] = (string)($n['n'] ?? '');
    }
    unset($c);
    uasort($comptes, fn($a, $b) => [$a['g'][0], $a['cta']] <=> [$b['g'][0], $b['cta']]);
} catch (Throwable $e) { error_log('erpweb infanu: ' . $e->getMessage()); $err = motivo_bd($e); }

$emp = ficha_empresa();
$en = fn($x) => number_format((float)$x, 2, '.', ',');
$cel = function (float $v, float $tot) use ($pc, $en) { return $pc ? ($tot != 0 ? number_format($v * 100 / $tot, 1, '.', '') . ' %' : '') : ($v != 0 ? $en($v) : ''); };
$titol = ($pc ? '% ' : '') . t('Informe Exercici') . ' ' . $any . ' ' . mb_substr((string)($emp['em_nom'] ?? ''), 0, 20) . (empty($g['totes']) ? (($g['serie'] ?? 'A') === 'B' ? ' - B' : '') : ' - ' . t('Total'));
$cap = function (int $pag) use ($titol, $cens) {
    return '<div class="lcap"><h1>' . h($titol) . '</h1></div><div class="lsub">' . date('d/m/Y H:i') . ($cens ? ' · ' . h(t('Centre Cost')) . ' - ' . implode(' - ', $cens) : '') . '</div><div class="lpag">' . h(t('Pag.')) . ' ' . $pag . '</div>'
         . '<table class="ll"><colgroup><col style="width:22mm"><col><col style="width:23mm"><col style="width:23mm"><col style="width:23mm"><col style="width:23mm"><col style="width:25mm"></colgroup>'
         . '<thead><tr><th>' . h(t('Compte')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Trim.')) . ' 1</th><th class="n">' . h(t('Trim.')) . ' 2</th><th class="n">' . h(t('Trim.')) . ' 3</th><th class="n">' . h(t('Trim.')) . ' 4</th><th class="n">' . h(t('Total')) . '</th></tr></thead><tbody>';
};
$files = []; $perGrup = [];
foreach ($comptes as $c) $perGrup[$c['g'][0]][] = $c;
$sumG = []; $vendes = 0.0;
foreach ($perGrup as $gk => $cs) {
    $files[] = '<tr class="lgrup"><td colspan="7">' . h($cs[0]['g'][1]) . '</td></tr>';
    $s = [1 => 0.0, 0.0, 0.0, 0.0];
    foreach ($cs as $c) {
        $tot = array_sum($c['t']); foreach ($c['t'] as $k => $v) $s[$k] += $v;
        $files[] = '<tr><td>' . h($c['cta']) . '</td><td>' . h($c['nom']) . '</td>' . implode('', array_map(fn($v) => '<td class="n">' . $cel($v, $tot) . '</td>', $c['t'])) . '<td class="n">' . ($pc ? '100 %' : $en($tot)) . '</td></tr>';
    }
    $tg = array_sum($s); $sumG[$gk] = $s; if ($gk === 1) $vendes = $tg;
    $files[] = '<tr class="lsub"><td></td><td>' . h(t('Total') . ' ' . $cs[0]['g'][1]) . '</td>' . implode('', array_map(fn($v) => '<td class="n">' . $cel($v, $tg) . '</td>', $s)) . '<td class="n">' . ($pc ? '100 %' : $en($tg)) . '</td></tr>';
}
// Resultat: vendes - (compra + personal + despeses)
$res = [1 => 0.0, 0.0, 0.0, 0.0];
foreach ($sumG as $gk => $s) foreach ($s as $k => $v) $res[$k] += $gk === 1 ? $v : -$v;
$tr = array_sum($res);
if ($comptes) $files[] = '<tr class="ltot"><td></td><td>' . h(t('RESULTAT')) . '</td>' . implode('', array_map(fn($v) => '<td class="n">' . $cel($v, $tr) . '</td>', $res)) . '<td class="n">' . ($pc ? '100 %' : $en($tr)) . '</td></tr>';
$pagines = llistat_pagines($cap, $files, 52);
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$comptes) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="7">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, t('Informe anual'));
