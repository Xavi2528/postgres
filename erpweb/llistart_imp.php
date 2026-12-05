<?php
// Impressió del Llistat Articles (FACWIN ListArt.pas). Tipus:
//   gen  General: codi, descripció, grup, IVA, cost i grup producció.
//   tar  Tarifes: preus de la tarifa i període triats (artpreu pvN / pvNs / dtoN); "Total" = PVP i S.IVA, "Iva Inc." = PVP, "No Iva Incl." = sense IVA.
//   eti  Etiqueta Impresora: A4 70x37 mm, 24 per full (descripció, codi i preu amb IVA de la tarifa).
//   ben  Benefici: totes les tarifes amb benefici (artpreu.ben <> 0): cost, PVP, S.IVA, % benefici, preu ideal, diferència.
//   prod Producció: codi equivalent de producció, grup producció, centre fabricació, mínim de producció i UME.
// El període per defecte és el vigent avui (artconf art_fecN .. art_fecNf), com BuscaTarAct de FACWIN.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $tipus = in_array($g['tipus'] ?? '', ['gen', 'tar', 'eti', 'ben', 'prod'], true) ? $g['tipus'] : 'gen';
$per = (int)($g['per'] ?? 0);
if ($per < 1 || $per > 7) {
    $per = 1; $avui = date('Y-m-d');
    try { $c = q1('SELECT * FROM artconf LIMIT 1') ?? [];
        for ($i = 1; $i <= 7; $i++) if (!empty($c['art_fec' . $i]) && $c['art_fec' . $i] <= $avui && (empty($c['art_fec' . $i . 'f']) || $c['art_fec' . $i . 'f'] >= $avui)) $per = $i; } catch (Throwable $e) {}
}
$pv = "p.pv$per"; $pvs = "p.pv{$per}s"; $dto = "p.dto$per";
$tar = (int)($g['tar'] ?? 0);
$w = ['a.art_tip = 1']; $pp = [];
if (in_array($tipus, ['tar', 'eti'], true)) {
    if (!$tar) { try { $tar = (int)(q1('SELECT g_cod FROM artnomt ORDER BY g_cod LIMIT 1')['g_cod'] ?? 1); } catch (Throwable $e) { $tar = 1; } }
    $w[] = 'p.art_tar = ?'; $pp[] = $tar;
    if (empty($g['zero'])) $w[] = 'COALESCE(' . (($g['preu'] ?? '') === 'sense' ? $pvs : $pv) . ', 0) <> 0';
}
if ($tipus === 'ben') $w[] = 'COALESCE(p.ben, 0) <> 0';
if (($g['fab'] ?? 'tots') === 'si') $w[] = 'a.art_fab = 1'; elseif (($g['fab'] ?? 'tots') === 'no') $w[] = 'COALESCE(a.art_fab, 0) = 0';
// 2.125: filtre Compost Caixa (Compost = té llista i no és Diada/Oferta; Diada / Oferta = la marca de la pestanya)
$comp = $g['comp'] ?? 'tots';
if (in_array($comp, ['C', 'D', 'O'], true)) {
    require_once __DIR__ . '/inc/artcontrol.php'; try { actl_taules(); } catch (Throwable $e) { error_log('erpweb llistart control: ' . $e->getMessage()); }
    $w[] = 'EXISTS (SELECT 1 FROM cen_t11artm m WHERE m.art_cod = a.art_cod)';
    $w[] = $comp === 'C' ? "NOT EXISTS (SELECT 1 FROM art_control c WHERE c.art_cod = a.art_cod AND c.tipus IN ('D', 'O'))"
                         : 'EXISTS (SELECT 1 FROM art_control c WHERE c.art_cod = a.art_cod AND c.tipus = ?)';
    if ($comp !== 'C') $pp[] = $comp;
}
if ((int)($g['art_i'] ?? 0)) { $w[] = 'a.art_cod >= ?'; $pp[] = (int)$g['art_i']; }
if ((int)($g['art_f'] ?? 0)) { $w[] = 'a.art_cod <= ?'; $pp[] = (int)$g['art_f']; }
foreach (['gart' => 'a.art_gru', 'gprod' => 'a.art_prod', 'gcai' => 'a.art_tpv', 'tip' => 'a.art_mod', 'cfab' => 'a.art_cfab'] as $k => $c) if (($g[$k] ?? '') !== '') { $w[] = "$c = ?"; $pp[] = (int)$g[$k]; }
$alta = !empty($g['alta']); $baixa = !empty($g['baixa']);
if ($alta && !$baixa) $w[] = 'a.art_baj IS NULL'; elseif ($baixa && !$alta) $w[] = 'a.art_baj IS NOT NULL';
$ord = $g['ord'] ?? 'codi';
$ordSql = ['alfa' => 'a.art_des, a.art_cod', 'gart' => 'a.art_gru, a.art_cod', 'gprod' => 'a.art_prod, a.art_cod'][$ord] ?? 'a.art_cod';
if ($tipus === 'ben') $ordSql .= ', p.art_tar';
$grup = in_array($ord, ['gart', 'gprod'], true) && $tipus !== 'eti';   // capçalera de grup (i salt de pàgina si es demana)
$join = in_array($tipus, ['tar', 'eti', 'ben'], true) ? 'JOIN artpreu p ON p.art_cod = a.art_cod LEFT JOIN artnomt nt ON nt.g_cod = p.art_tar' : '';
$err = ''; $rs = [];
try {
    $rs = q("SELECT a.*, iv.tpci, ga.g_des gart_des, gp.g_des gprod_des, fb.g_des cfab_des" . ($join ? ", nt.g_des tar_des, p.art_tar, $pv pv, $pvs pvs, $dto dto, p.ben, p.pvi, p.pvis, p.dif, p.bent" : '') . "
             FROM articles a LEFT JOIN tiva iv ON iv.g_cod = a.art_iva LEFT JOIN gart ga ON ga.g_cod = a.art_gru LEFT JOIN gprod gp ON gp.g_cod = a.art_prod LEFT JOIN gfab fb ON fb.g_cod = a.art_cfab $join
             WHERE " . implode(' AND ', $w) . " ORDER BY $ordSql", $pp);
} catch (Throwable $e) { error_log('erpweb llistart: ' . $e->getMessage()); $err = motivo_bd($e); }
$emp = ficha_empresa();
$e2 = fn($x) => $x === null || $x === '' ? '' : number_format((float)$x, 2, ',', '.');
$q0 = fn($x) => (float)$x == 0 ? '' : rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ',');
$nomTar = ''; if ($rs && isset($rs[0]['tar_des'])) $nomTar = (string)$rs[0]['tar_des'];
$titol = match ($tipus) { 'tar' => t('Tarifa') . ' ' . $nomTar, 'eti' => t('Etiquetes'), 'ben' => t('Llistat Articles') . ' ' . t('Benefici'), 'prod' => t('Llistat Articles') . ' ' . t('Producció'), default => t('Llistat Articles') . ' General' };
$preu = $g['preu'] ?? 'tot'; $ambDte = !empty($g['dte']);
// Columnes de cada tipus: [capçalera, amplada mm (0 = la resta), numèrica?, funció valor]
$C = match ($tipus) {
    'tar' => array_merge([['Codi', 14, false, fn($r) => $r['art_cod']], ['Descripció', 0, false, fn($r) => $r['art_des']]],
        $preu === 'tot' ? [['PVP', 22, true, fn($r) => $e2($r['pv'])], ['S.IVA', 22, true, fn($r) => $e2($r['pvs'])]] : [['PVP', 22, true, fn($r) => $e2($preu === 'sense' ? $r['pvs'] : $r['pv'])]],
        $ambDte ? [['Dte', 14, true, fn($r) => $q0($r['dto'])]] : []),
    'ben' => [['Codi', 13, false, fn($r) => $r['art_cod']], ['Descripció', 0, false, fn($r) => $r['art_des']], ['Tarifa', 26, false, fn($r) => $r['tar_des'] ?? $r['art_tar']],
        ['Cost', 16, true, fn($r) => $e2($r['art_cos'])], ['PVP', 16, true, fn($r) => $e2($r['pv'])], ['S.IVA', 16, true, fn($r) => $e2($r['pvs'])],
        ['% Ben.', 14, true, fn($r) => $q0($r['ben'])], ['P.Ideal', 16, true, fn($r) => $e2($r['pvi'])], ['Dif.', 15, true, fn($r) => $e2($r['dif'])]],
    'prod' => [['Codi', 14, false, fn($r) => $r['art_cod']], ['Descripció', 0, false, fn($r) => $r['art_des']], ['Equiv.', 14, true, fn($r) => $r['art_codp']],
        ['Grup Producció', 34, false, fn($r) => $r['gprod_des']], ['C.Fabricació', 28, false, fn($r) => $r['cfab_des']], ['Mín.', 14, true, fn($r) => $q0($r['art_minp'])], ['UME', 14, true, fn($r) => $q0($r['art_ca'])]],
    default => [['Codi', 14, false, fn($r) => $r['art_cod']], ['Descripció', 0, false, fn($r) => $r['art_des']], ['Grup Article', 34, false, fn($r) => $r['gart_des']],
        ['IVA', 14, true, fn($r) => $q0($r['tpci'])], ['Cost', 18, true, fn($r) => $e2($r['art_cos'])], ['G.Prod.', 14, true, fn($r) => $r['art_prod']]],
};
$cols = '<colgroup>'; foreach ($C as [, $mm]) $cols .= $mm ? '<col style="width:' . $mm . 'mm">' : '<col>';
$cols .= '</colgroup><thead><tr>'; foreach ($C as [$t0, , $n]) $cols .= '<th' . ($n ? ' class="n"' : '') . '>' . h(t($t0)) . '</th>'; $cols .= '</tr></thead>';
$sub = $tipus === 'tar' ? t('Periode') . ' ' . $per . '  ·  ' . ['tot' => 'Total', 'inc' => t('Iva Inc.'), 'sense' => t('No Iva Incl.')][$preu] : '';
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(mb_substr((string)($emp['em_nom'] ?? ''), 0, 30)) . '</span></div><div class="lsub">' . date('d/m/Y') . ' · ' . date('H:i') . ($sub ? '  ·  ' . h($sub) : '') . '</div>'
    . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$pagines = [];
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="' . count($C) . '">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
elseif ($tipus === 'eti') {
    // 24 etiquetes per full (3 × 8), 70 × 37 mm, sense marges
    foreach (array_chunk($rs, 24) as $tros) {
        $h = '<div class="lfull eti">';
        foreach ($tros as $r) $h .= '<div class="et"><b>' . h((string)$r['art_des']) . '</b><span class="cod">' . (int)$r['art_cod'] . '</span><span class="pr">' . $e2($r['pv']) . ' €</span></div>';
        $pagines[] = $h . '</div>';
    }
} else {
    $blocs = []; $ant = null; $k = $ord === 'gprod' ? 'art_prod' : 'art_gru'; $kd = $ord === 'gprod' ? 'gprod_des' : 'gart_des';
    foreach ($rs as $r) {
        if ($grup && $r[$k] !== $ant) { $blocs[] = ['<tr class="lgrup"><td colspan="' . count($C) . '">' . h($r[$k] . ' - ' . $r[$kd]) . '</td></tr>']; $ant = $r[$k]; }
        elseif (!$blocs) $blocs[] = [];
        $f = '<tr>'; foreach ($C as [, , $n, $fn]) $f .= '<td' . ($n ? ' class="n"' : '') . '>' . h((string)$fn($r)) . '</td>';
        $blocs[count($blocs) - 1][] = $f . '</tr>';
    }
    if ($grup && !empty($g['salt'])) foreach ($blocs as $b) { $ini = count($pagines); foreach (llistat_pagines(fn($n) => $cap($ini + $n), $b, 52) as $pg) $pagines[] = $pg; }
    else $pagines = llistat_pagines($cap, array_merge(...$blocs), 52);
}
llistat_sortida($pagines, $titol, '.lfull.eti{inset:0;display:grid;grid-template-columns:repeat(3,70mm);grid-auto-rows:37mm}'
    . '.et{box-sizing:border-box;padding:4mm 5mm;display:flex;flex-direction:column;justify-content:space-between;overflow:hidden}.et b{font-size:10pt;line-height:1.2}.et .cod{font-size:8pt}.et .pr{font-size:16pt;font-weight:700;text-align:right}');
