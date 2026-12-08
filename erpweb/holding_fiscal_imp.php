<?php
// 2.627: Resum per al gestor (societat holding). Vegeu holding_fiscal.php. Cada model, en una pàgina.
//   200: resultat abans d'impostos − 95 % dels dividends i beneficis de venda marcats com a exempts = base orientativa.
//   202: 18 % de l'última quota (art. 40.2) o 5/7 del tipus, arrodonit avall, sobre la base fins al 31/3, 30/9 i 30/11 (art. 40.3).
//   232: per empresa o soci i any; avís a partir de 250.000 € sumant factures i interessos. El capital dels préstecs i els dividends, a part (ho decideix el gestor).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_once __DIR__ . '/inc/holding.php';
require_login();
ho_entra('llibreiva.php');
$any = any_actual(); $f = ficha_empresa() ?? []; $titol = t('Resum per al gestor'); $err = ''; $pagines = [];
$ini = substr((string)($f['g_fei'] ?? ''), 0, 10) ?: "$any-01-01"; $fi = substr((string)($f['g_fef'] ?? ''), 0, 10) ?: "$any-12-31";
$N = fn($x): string => number_format((float)$x + 0.0, 2, ',', '.'); $N0 = fn($x): string => abs((float)$x) < 0.005 ? '' : $N($x); $D = fn($d): string => date('d/m/Y', strtotime((string)$d));
$txt = fn(string $k): string => is_string($_GET[$k] ?? null) ? $_GET[$k] : '';
$vol = array_map('strval', array_filter((array)($_GET['q'] ?? ['200', '202', '232', '123']), 'is_scalar'));
/** Una secció: títol, capçaleres (la primera és text) i files. */
$sec = function (string $tt, array $caps, array $files, array $notes) use (&$pagines, $f, $any, $titol): void {
    $c = count($caps); $w = $c > 3 ? 24 : 34; foreach ($notes as $x) $files[] = '<tr class="nota"><td colspan="' . $c . '">' . h(t($x)) . '</td></tr>';
    $cols = '<colgroup><col>' . str_repeat('<col style="width:' . $w . 'mm">', $c - 1) . '</colgroup><thead><tr>'; foreach ($caps as $i => $x) $cols .= '<th' . ($i ? ' class="n"' : '') . '>' . h(t($x)) . '</th>';
    $cap = function (int $n) use (&$pagines, $tt, $f, $any, $cols, $titol): string { return '<div class="lcap"><h1>' . h(t($tt)) . '</h1><span class="rang">' . h($titol) . '</span></div><div class="lemp"><b>' . h((string)($f['em_nom'] ?? '')) . '</b><span>' . h((string)($f['em_dni'] ?? '')) . ' · ' . h(t('Exercici')) . ' ' . $any . '</span></div><div class="lpag">' . h(t('Pag.')) . ' ' . (count($pagines) + $n) . '</div><table class="ll">' . $cols . '</tr></thead><tbody>'; };
    array_push($pagines, ...llistat_pagines($cap, $files, 46));
};
$fl = fn(string $tx, array $vs, string $cl = ''): string => '<tr' . ($cl ? ' class="' . $cl . '"' : '') . '><td>' . h($tx) . '</td>' . implode('', array_map(fn($v) => '<td class="n">' . $v . '</td>', $vs)) . '</tr>';
try {
    ho_taules();
    $tipus = ho_num($txt('tipus') === '' ? '25' : $txt('tipus'), true); $quota = ho_num($txt('quota'), false);
    if ($tipus === false || (float)$tipus > 100 || $quota === false) throw new RuntimeException(t('Els números no són correctes.'));
    $tipus = (float)$tipus; $emps = $socis = []; foreach (q('SELECT * FROM hold_emp') as $x) $emps[(int)$x['id']] = $x; foreach (q('SELECT * FROM hold_soci') as $x) $socis[(int)$x['id']] = $x;
    $ops = q('SELECT * FROM hold_op WHERE `any` = ? ORDER BY fec, id', [$any]); $qui = fn(array $o) => $o['soci_id'] ? ($socis[(int)$o['soci_id']] ?? null) : ($emps[(int)$o['emp_id']] ?? null);

    if (in_array('200', $vol, true)) {
        $b = ho_base_is($any, $fi); $r = []; $ret = ho_saldo($any, ['473'], $fi); $q = max(0.0, round($b['base'] * $tipus / 100, 2));
        $r[] = $fl(t('Resultat abans d\'impostos'), [$N($b['res'])]);
        $r[] = $fl(t('95 % dels dividends exempts') . ' (' . $N($b['div']) . ')', [$N(-round($b['div'] * 0.95, 2))]);
        $r[] = $fl(t('95 % dels beneficis exempts per venda de participacions') . ' (' . $N($b['ven']) . ')', [$N(-round($b['ven'] * 0.95, 2))]);
        $r[] = $fl(t('Base orientativa'), [$N($b['base'])], 'lsub'); $r[] = $fl(t('Quota orientativa') . ' (' . ($tipus + 0) . ' %)', [$N($q)]);
        $r[] = $fl(t('Retencions i pagaments a compte (473)'), [$N(-$ret)]); $r[] = $fl(t($q - $ret >= 0 ? 'A pagar, orientatiu' : 'A tornar, orientatiu'), [$N(abs($q - $ret))], 'ltot');
        $r[] = '<tr class="lgrup"><td colspan="2">' . h(t('Dividends i vendes de participacions')) . '</td></tr>'; $hi = false;
        foreach ($ops as $o) if (in_array($o['tip'], ['DR', 'VP'], true)) { $hi = true; $e = $qui($o) ?? []; $r[] = $fl($D($o['fec']) . ' · ' . t(HO_OPS[$o['tip']][0]) . ' · ' . ($e['nom'] ?? '?') . ' ' . ($e['nif'] ?? '') . ' · ' . (isset($e['pct']) ? ((float)$e['pct'] + 0) . ' % · ' : '') . t($o['exempt'] ? 'exempt 95 %' : 'no exempt') . ((float)$o['ret'] ? ' · ' . t('Retenció') . ' ' . $N($o['ret']) : ''), [$N($o['tip'] === 'DR' ? $o['imp'] : $o['imp'] - $o['cost'])]); }
        if (!$hi) $r[] = $fl(t('Encara no n\'hi ha cap.'), ['']);
        $sec('Impost de Societats (200)', ['Concepte', 'Import'], $r, ['Orientatiu. Falten els ajustos que no són a la comptabilitat: pèrdues d\'anys anteriors, despeses no deduïbles i deduccions.', 'Exempció del 95 % (art. 21 LIS): en general, amb un 5 % o més i un any de tinença. L\'any també es pot complir després de cobrar: ho ha de mirar el gestor.']);
    }
    if (in_array('202', $vol, true)) {
        $p = floor($tipus * 5 / 7 + 1e-9); $r = [];
        foreach ([['1P (abril)', "$any-03-31"], ['2P (octubre)', "$any-09-30"], ['3P (desembre)', "$any-11-30"]] as [$tx, $d]) { $b = ho_base_is($any, $d); $r[] = $fl(t($tx) . ' · ' . t('Fins a') . ' ' . $D($d), [$quota === null ? '' : $N((float)$quota * 0.18), $N($b['res']), $N(-$b['ex']), $N($b['base']), $N(max(0, $b['base'] * $p / 100))]); }
        $sec('Pagaments a compte (202)', ['Període', '18 % quota', 'Resultat', 'Exempt', 'Base', $p . ' % base'], $r, ['Hi ha dos sistemes: el 18 % de la quota de l\'últim model 200 (art. 40.2) o un percentatge de la base del període (art. 40.3). El gestor diu quin toca.', 'En el segon sistema encara s\'han de restar les retencions i els pagaments anteriors del mateix any.', 'Les dates són per a un exercici que va de gener a desembre.']);
    }
    if (in_array('232', $vol, true)) {
        $v = [];   // NIF o clau => [nom, facturat, comprat, interessos, capital de préstecs, dividends, participacions]
        $clau = fn(string $p, array $x): string => ho_nif($x['nif']) ?: $p . $x['id'];
        foreach ([['e', $emps], ['s', $socis]] as [$p, $l]) foreach ($l as $x) $v[$clau($p, $x)] ??= ['nom' => $x['nom'] . ' ' . $x['nif'], 'fac' => 0.0, 'com' => 0.0, 'int' => 0.0, 'pre' => 0.0, 'div' => 0.0, 'par' => 0.0];
        $noB = " AND COALESCE(a.alb_serie, '') <> '" . SERIE_PRIVADA . "'"; $bim = 'SUM(COALESCE(a.alb_bim1, 0) + COALESCE(a.alb_bim2, 0) + COALESCE(a.alb_bim3, 0)) b';
        foreach ([['fac', "SELECT c.cli_dni n, $bim FROM faccabc a JOIN clients c ON c.cli_cod = a.alb_cli WHERE a.`any` = ?$noB GROUP BY c.cli_dni"], ['com', "SELECT c.g_dni n, $bim FROM facmc a JOIN proveed c ON c.g_cod = a.alb_cli WHERE a.`any` = ?$noB GROUP BY c.g_dni"]] as [$k, $sql])
            foreach (q($sql, [$any]) as $x) if (isset($v[ho_nif($x['n'])])) $v[ho_nif($x['n'])][$k] += (float)$x['b'];
        foreach ($ops as $o) if ($x = $qui($o)) { $k = $clau($o['soci_id'] ? 's' : 'e', $x); $v[$k]['int'] += (float)$o['inte']; $v[$k][['D' => 'div', 'P' => 'pre', 'C' => 'par', 'V' => 'par'][$o['tip'][0]]] += (float)$o['imp']; }
        $r = []; foreach ($v as $x) { $s = round($x['fac'] + $x['com'] + $x['int'], 2); if ($s == 0.0 && !$x['pre'] && !$x['div'] && !$x['par']) continue; $r[] = $fl(($s > 250000 ? '⚠ ' : '') . $x['nom'], [$N0($x['fac']), $N0($x['com']), $N0($x['int']), '<b>' . $N0($s) . '</b>', $N0($x['pre']), $N0($x['par']), $N0($x['div'])], $s > 250000 ? 'lsub' : ''); }
        if (!$r) $r[] = $fl(t('Encara no n\'hi ha cap.'), array_fill(0, 7, ''));
        $sec('Operacions amb el grup (232)', ['Empresa o soci', 'Facturat', 'Comprat', 'Interessos', 'SUMA', 'Préstecs', 'Particip.', 'Dividends'], $r, ['⚠ = més de 250.000 € a l\'any amb la mateixa empresa o persona, sumant factures (sense IVA) i interessos: en general s\'ha de presentar el 232.', 'Hi ha altres casos amb un límit més baix, com la venda de participacions (100.000 €) o si les operacions són més de la meitat de la facturació.', 'El capital dels préstecs, les participacions i els dividends surten a part i no sumen: el gestor ha de dir si s\'hi han de posar.']);
    }
    if (in_array('123', $vol, true)) {
        $t4 = array_fill(1, 4, ['b' => 0.0, 'r' => 0.0]); $r = []; $det = [];
        foreach ($ops as $o) if ($o['tip'] === 'DP' || ($o['tip'] === 'PT' && (float)$o['inte'])) { $k = (int)ceil((int)substr((string)$o['fec'], 5, 2) / 3); $b = (float)($o['tip'] === 'DP' ? $o['imp'] : $o['inte']); $t4[$k]['b'] += $b; $t4[$k]['r'] += (float)$o['ret']; $x = $qui($o) ?? []; $det[] = $fl($D($o['fec']) . ' · ' . t($o['tip'] === 'DP' ? 'Dividend' : 'Interessos') . ' · ' . ($x['nom'] ?? '?') . ' ' . ($x['nif'] ?? ''), [$N($b), $N($o['ret'])]); }
        foreach ($t4 as $k => $x) $r[] = $fl(t('Trimestre') . ' ' . $k, [$N($x['b']), $N($x['r'])]);
        $r[] = $fl(t('TOTAL'), [$N(array_sum(array_column($t4, 'b'))), $N(array_sum(array_column($t4, 'r')))], 'ltot'); if ($det) { $r[] = '<tr class="lgrup"><td colspan="3">' . h(t('Detall')) . '</td></tr>'; array_push($r, ...$det); }
        $sec('Retencions fetes (123)', ['Període', 'Dividends i interessos', 'Retenció'], $r, ['Retencions que la holding ha fet en pagar dividends als socis i interessos de préstecs. El resum de l\'any és el 193.']);
    }
    if (!$pagines) throw new RuntimeException(t('Marca què ha de sortir.'));
} catch (Throwable $e) { if ($e instanceof PDOException) error_log('erpweb holding_fiscal: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
llistat_sortida($err ? ['<div class="lfull"><p>' . h($err) . '</p></div>'] : $pagines, $titol, '.ll tr.nota td{white-space:normal;padding-top:2.5mm}.ll td:first-child{white-space:normal}');
