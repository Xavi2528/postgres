<?php
// Generar Albarans (com FACWIN): crea els albarans d'un dia
//   · Per Plantilla: de les plantilles (Plantilles i Viatges) del dia triat (Dilluns... Festa), de cada client i viatge.
//   · Per Data: copiant els albarans d'un dia (filtres de sèrie, número i client).
// Els preus són els de la tarifa ACTUAL de cada client (com diu FACWIN: "si són diferents, revisa'ls"). Les quantitats a 0 no es copien.
// No es crea un albarà si el client ja en té un aquell dia i viatge, ni a clients de baixa o amb festa aquell dia.
// 2.596: amb $DOC = 'com' (generar_com.php) és GENERAR PREVISIÓ: d'un dia o de 7 dies seguits (cada dia, la plantilla o el dia copiat del seu mateix
//   dia de la setmana), de client a client o d'un grup de client. Si el client és una BOTIGA (t49ten.em_cli), la previsió és la SEVA (com_tie, com
//   inc/previsio_com.php): la veu i la pot canviar des de la caixa, i no se'n fa cap si ja en té.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/albara.php';
require_login();
$COM = ($DOC ?? '') === 'com'; $SELF = $COM ? 'generar_com.php' : 'generar.php';
if ($COM) {
    require_once __DIR__ . '/inc/comanda.php'; require_once __DIR__ . '/inc/previsio_com.php';
    comanda_taula(); try { prv_taules(db()); comt_taula(db()); } catch (Throwable $e) { error_log('erpweb generar_com: ' . $e->getMessage()); }   // fora de cap transacció
}
$any = any_actual();
$avui = date('Y-m-d'); $dema = date('Y-m-d', strtotime('+1 day'));
$p = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];
// 2.64 (l'usuari: «cuando entramos ha de estar vacío, aún no sabe lo que hacer»): cap tipus triat fins que es toca Còpia o Plantilla
$tipus = in_array($p['tipus'] ?? '', ['data', 'plantilla'], true) ? (string)$p['tipus'] : '';
$fecOri = (string)($p['fec_ori'] ?? $avui); $fecNova = (string)($p['fec_nova'] ?? $dema);
$serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($p['serie'] ?? ''))); $totes = !isset($p['serie']) || !empty($p['totes']);
$albI = (int)($p['alb_i'] ?? 0); $albF = (int)($p['alb_f'] ?? 0); $cliI = (int)($p['cli_i'] ?? 0); $cliF = (int)($p['cli_f'] ?? 0);
$dow = (int)date('N', strtotime($fecNova ?: $dema));                     // 1 = dilluns ... 7 = diumenge
$plant = (int)($p['plantilla'] ?? $dow);
$in = isset($_GET['veure']) ? $_GET : $p;                                // 2.596: només a Generar Previsió
$setm = $COM && ($in['per'] ?? '') === 'setmana'; $gcli = $COM ? trim((string)($in['gcli'] ?? '')) : ''; $deAlb = !$COM || ($in['de'] ?? '') === 'alb';
$fets = []; $saltats = []; $err = '';

// Orígens: [client, viatge, sèrie, línies, nom] de la plantilla o del dia triat
$origens = function () use (&$tipus, &$plant, &$fecOri, &$totes, &$serie, &$albI, &$albF, &$cliI, &$cliF, $COM, $gcli, $deAlb): array {   // per referència: la vista prèvia els canvia
    $orig = []; $wg = $gcli !== '' ? ' AND alb_cli IN (SELECT cli_cod FROM clients WHERE cli_gcli = ?)' : '';
    if ($tipus === 'plantilla') {
        $w = 'MONTH(c.alb_fec) = ?'; $pp = [$plant];
        if ($cliI) { $w .= ' AND c.alb_cli >= ?'; $pp[] = $cliI; } if ($cliF) { $w .= ' AND c.alb_cli <= ?'; $pp[] = $cliF; }
        if ($wg !== '') { $w .= $wg; $pp[] = $gcli; }
        foreach (q("SELECT c.* FROM albplanc c WHERE $w ORDER BY c.alb_cli, c.alb_via, c.alb_num", $pp) as $c) {
            $ls = q('SELECT lin_art art, lin_des des, lin_can can, lin_artp artp, lin_alm alm, lin_cfab cfab, lin_mod `mod` FROM albplanl WHERE lin_clave = ? AND lin_can <> 0 ORDER BY lin_num', [$c['alb_clave']]);
            $orig[] = ['cli' => (int)$c['alb_cli'], 'via' => $c['alb_via'], 'serie' => $COM ? '' : 'A', 'tip' => 'P', 'ls' => $ls, 'nom' => t('plantilla') . ' ' . $c['alb_clave']];
        }
    } else {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecOri)) return [];
        $w = "`any` = ? AND alb_fec = ? AND COALESCE(alb_serie, '') <> 'G'"; $pp = [(int)substr($fecOri, 0, 4), $fecOri];
        if (!$totes && $serie !== '') { $w .= ' AND alb_serie = ?'; $pp[] = $serie; }
        if ($albI) { $w .= ' AND alb_num >= ?'; $pp[] = $albI; } if ($albF) { $w .= ' AND alb_num <= ?'; $pp[] = $albF; }
        if ($cliI) { $w .= ' AND alb_cli >= ?'; $pp[] = $cliI; } if ($cliF) { $w .= ' AND alb_cli <= ?'; $pp[] = $cliF; }
        if ($wg !== '') { $w .= $wg; $pp[] = $gcli; }
        [$tc, $tl] = $deAlb ? ['albcab', 'alblin'] : ['comcab', 'comlin'];
        foreach (q("SELECT * FROM $tc WHERE $w ORDER BY alb_serie, alb_num", $pp) as $c) {
            $ls = q('SELECT lin_art art, lin_des des, lin_can - COALESCE(lin_dev, 0) can, lin_artp artp, lin_alm alm, lin_cfab cfab, lin_mod `mod` FROM ' . $tl . ' WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$c['any'], $c['alb_clave']]);
            $ls = array_values(array_filter($ls, fn($l) => (float)$l['can'] != 0));
            $orig[] = ['cli' => (int)$c['alb_cli'], 'via' => $c['alb_via'], 'serie' => $c['alb_serie'], 'tip' => ($c['com_tip'] ?? '') === 'R' ? 'R' : 'P', 'ls' => $ls, 'nom' => $c['alb_serie'] . '-' . $c['alb_num']];
        }
    }
    return $orig;
};
// Per què NO es farà (o '' si es farà) i la fitxa del client
$bots = [];                                                              // client => botiga [em_cod, em_nom] (si només n'és d'una)
if ($COM) try {
    foreach (q('SELECT em_cod, em_nom, em_cli FROM t49ten WHERE em_cod > 0 AND em_cli > 0 ORDER BY em_cod') as $b) { $c = (int)$b['em_cli']; $bots[$c] = isset($bots[$c]) ? false : $b; }
    $bots = array_filter($bots);
} catch (Throwable $e) { error_log('erpweb generar_com botigues: ' . $e->getMessage()); }
/** 2.596: el client ja té previsió (o l'albarà) aquell dia i viatge? El motiu, o ''. */
$jaPrev = function (array $o) use ($any, &$fecNova, $bots): string {
    $any = (int)substr($fecNova, 0, 4);   // 2.790: es mira a l'any de la data nova
    $b = $bots[$o['cli']] ?? null; $via = (string)$o['via'];
    if (q1("SELECT 1 x FROM comcab WHERE `any` = ? AND alb_cli = ? AND alb_fec = ? AND COALESCE(alb_via, '') = ?" . ($b ? " AND (com_tie IS NULL OR COALESCE(com_tip, 'P') = ?)" : ''),
           array_merge([$any, $o['cli'], $fecNova, $via], $b ? [$o['tip']] : []))) return t('ja té previsió aquest dia i viatge');
    if ($o['tip'] !== 'R' && q1("SELECT 1 x FROM albcab WHERE `any` = ? AND alb_cli = ? AND alb_fec = ? AND COALESCE(alb_via, '') = ? AND COALESCE(alb_serie, '') <> 'G'", [$any, $o['cli'], $fecNova, $via])) return t('ja té albarà aquest dia i viatge');
    if ($b) {                                                            // feta a Proposta de previsió o a la caixa
        $e = prv_estat(db(), (int)$b['em_cod'], $fecNova, $via, $o['tip']);
        if ($e['doc'] || $e['com'] || $e['bloq'] !== '') return t('ja té previsió aquest dia i viatge');
        if ($o['tip'] === 'P' && q1('SELECT 1 x FROM t72ped WHERE tienda = ? AND lin_fec = ? AND lin_via = ? LIMIT 1', [(int)$b['em_cod'], $fecNova, $via])) return t('ja té previsió aquest dia i viatge');
    }
    return '';
};
$motiu = function (array $o) use ($any, &$fecNova, $COM, $jaPrev): array {
    $any = (int)substr($fecNova, 0, 4);   // 2.790: cada document, a l'any de la seva data
    $diaNou = (string)date('N', strtotime($fecNova));
    $cl = q1('SELECT cli_cod, cli_raz, cli_baj, cli_fes, cli_for, cli_dto FROM clients WHERE cli_cod = ?', [$o['cli']]);
    if (!$cl) return [t('el client no existeix'), null];
    if (!empty($cl['cli_baj']) && $cl['cli_baj'] <= $fecNova) return [t('client de baixa'), $cl];
    if ((string)$cl['cli_fes'] === $diaNou) return [t('festa del client'), $cl];
    if (!$o['ls']) return [t('sense quantitats'), $cl];
    if ($COM) return [$jaPrev($o), $cl];
    if (q1('SELECT 1 x FROM albcab WHERE `any` = ? AND alb_cli = ? AND alb_fec = ? AND COALESCE(alb_via, \'\') = COALESCE(?, \'\') AND COALESCE(alb_serie, \'\') <> \'G\'', [$any, $o['cli'], $fecNova, $o['via']])) return [t('ja té albarà aquest dia i viatge'), $cl];
    return ['', $cl];
};
/** 2.596: els orígens de tots els dies a fer, cada un amb la seva data nova ('fec'). En un dia sol, com sempre. Deixa $fecNova, $fecOri i $plant com eren. */
$tots = function () use (&$fecNova, &$fecOri, &$plant, $setm, $COM, $bots, $origens): array {
    [$n0, $o0, $p0] = [$fecNova, $fecOri, $plant]; $r = []; $okOri = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $o0);
    for ($i = 0; $i < ($setm ? 7 : 1); $i++) {
        if ($setm) {
            $fecNova = date('Y-m-d', strtotime("$n0 +$i days")); $plant = (int)date('N', strtotime($fecNova));
            if ($okOri) $fecOri = date('Y-m-d', strtotime($o0 . ' +' . (($plant - (int)date('N', strtotime($o0)) + 7) % 7) . ' days'));   // el mateix dia de la setmana
        }
        foreach ($origens() as $o) {
            if ($COM && isset($bots[$o['cli']]) && trim((string)$o['via']) === '') $o['via'] = '1';   // la previsió d'una botiga sempre té viatge
            $r[] = $o + ['fec' => $fecNova, 'pl' => $plant];
        }
    }
    [$fecNova, $fecOri, $plant] = [$n0, $o0, $p0];
    return $r;
};
/** 2.603 (l'usuari: «salían los días de la semana y debajo las cantidades que pedían, para poder copiar el día a día»): la plantilla de cada client i
 *  viatge, article × dia. $estat["cli|via"][dia] = '' (es farà) o el motiu; $dates[dia] = la data que es farà amb aquell dia. */
$graella = function (array $estat, array $dates) use (&$cliI, &$cliF, $gcli, $COM, $bots, $setm): string {
    $w = 'l.lin_can <> 0 AND MONTH(c.alb_fec) BETWEEN 1 AND 8'; $pp = [];
    if ($cliI) { $w .= ' AND c.alb_cli >= ?'; $pp[] = $cliI; } if ($cliF) { $w .= ' AND c.alb_cli <= ?'; $pp[] = $cliF; }
    if ($gcli !== '') { $w .= ' AND cl.cli_gcli = ?'; $pp[] = $gcli; }
    $g = []; $de = []; $festa = isset($dates[8]);
    foreach (q("SELECT c.alb_clave k, c.alb_cli cli, cl.cli_raz raz, c.alb_via via, MONTH(c.alb_fec) dia, l.lin_art art, l.lin_des des, l.lin_can can
                FROM albplanc c JOIN albplanl l ON l.lin_clave = c.alb_clave LEFT JOIN clients cl ON cl.cli_cod = c.alb_cli
                WHERE $w ORDER BY c.alb_cli, CAST(c.alb_via AS UNSIGNED), c.alb_via, c.alb_num, l.lin_num", $pp) as $r) {
        $cli = (int)$r['cli']; $via = (string)$r['via']; $d = (int)$r['dia'];
        if ($COM && isset($bots[$cli]) && trim($via) === '') $via = '1';
        $k = $cli . '|' . $via; $de[$k][$d] ??= $r['k']; if ($de[$k][$d] !== $r['k']) continue;   // dues plantilles del mateix dia: només es fa la primera
        $g[$k] ??= ['cli' => $cli, 'raz' => (string)$r['raz'], 'via' => $via, 'arts' => []];
        $a = (int)$r['art'] ? (string)(int)$r['art'] : 'x' . $r['des'];
        $g[$k]['arts'][$a] ??= ['art' => (int)$r['art'], 'des' => trim((string)$r['des']), 'q' => []];
        $g[$k]['arts'][$a]['q'][$d] = ($g[$k]['arts'][$a]['q'][$d] ?? 0) + (float)$r['can']; if ($d === 8) $festa = true;
    }
    if (!$g) return '';
    $dies = [1 => 'Dilluns', 2 => 'Dimarts', 3 => 'Dimecres', 4 => 'Dijous', 5 => 'Divendres', 6 => 'Dissabte', 7 => 'Diumenge'] + ($festa ? [8 => 'Festa'] : []);
    $on = fn(int $d): string => isset($dates[$d]) ? ' gon' : '';
    $o = '<div class="rej gsetm"><table><thead><tr><th class="n">' . h(t('Codi')) . '</th><th>' . h(t('Descripció')) . '</th>';
    foreach ($dies as $d => $n) {
        $tx = h(t($n)) . (isset($dates[$d]) ? '<small>→ ' . h(date('d/m', strtotime($dates[$d]))) . '</small>' : '');
        $o .= '<th class="n' . $on($d) . '">' . ($setm ? $tx : '<button type="button" data-pl="' . $d . '" aria-pressed="' . (isset($dates[$d]) ? 'true' : 'false') . '">' . $tx . '</button>') . '</th>';
    }
    $o .= '</tr></thead><tbody>';
    foreach ($g as $k => $x) {
        $o .= '<tr class="gcap"><td colspan="2"><a href="plantilles.php?cli=' . $x['cli'] . '&amp;via=' . max(1, (int)$x['via']) . '" title="' . h(t('Plantilles i Viatges')) . '">' . h($x['cli'] . ' ' . $x['raz']) . '</a> · ' . h(t('Viatge') . ' ' . $x['via']) . '</td>';
        foreach ($dies as $d => $_) { $e = isset($dates[$d]) ? ($estat[$k][$d] ?? null) : null; $o .= '<td class="gest' . $on($d) . ($e === null ? '' : ($e === '' ? ' gsi' : ' gmal')) . '">' . ($e === null ? '' : ($e === '' ? '✔ ' . h(t('Es farà')) : '✖ ' . h($e))) . '</td>'; }
        $o .= '</tr>';
        foreach ($x['arts'] as $l) {
            $o .= '<tr><td class="n">' . ($l['art'] ?: '') . '</td><td>' . h($l['des']) . '</td>';
            foreach ($dies as $d => $_) $o .= '<td class="n' . $on($d) . '">' . (empty($l['q'][$d]) ? '' : rtrim(rtrim(number_format($l['q'][$d], 3, ',', ''), '0'), ',')) . '</td>';
            $o .= '</tr>';
        }
    }
    return $o . '</tbody></table></div>';
};
$nomDia = fn(string $d): string => t(['', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte', 'Diumenge'][(int)date('N', strtotime($d))]) . ' ' . date('d/m', strtotime($d));

// 2.63 (25/11/2026, l'usuari: «si es plantilla que ens enseñi lo que sa fer»): abans de generar, la llista del que es farà (sense crear res)
if (isset($_GET['veure'])) {
    $tipus = in_array($_GET['tipus'] ?? '', ['data', 'plantilla'], true) ? (string)$_GET['tipus'] : '';
    if ($tipus === '') exit;
    $plant = (int)($_GET['plantilla'] ?? 0); $fecOri = (string)($_GET['fec_ori'] ?? ''); $fecNova = (string)($_GET['fec_nova'] ?? '');
    $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['serie'] ?? ''))); $totes = !empty($_GET['totes']);
    $albI = (int)($_GET['alb_i'] ?? 0); $albF = (int)($_GET['alb_f'] ?? 0); $cliI = (int)($_GET['cli_i'] ?? 0); $cliF = (int)($_GET['cli_f'] ?? 0);
    header('Content-Type: text/html; charset=utf-8');
    try {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecNova)) { echo '<p class="mut">' . h(t('Posa les dates.')) . '</p>'; exit; }
        $os = $tots(); $fa = 0; $files = ''; $vist = []; $estat = []; $nova0 = $fecNova;
        foreach ($os as $o) {
            $fecNova = $o['fec']; [$mot, $cl] = $motiu($o);
            $kv = $o['cli'] . '|' . $o['fec'] . '|' . $o['via'] . '|' . $o['tip'];   // 2.596: dos del mateix client i viatge: en generar, el segon no es fa
            if ($mot === '' && isset($vist[$kv])) $mot = t($COM ? 'ja té previsió aquest dia i viatge' : 'ja té albarà aquest dia i viatge');
            if ($mot === '') { $fa++; $vist[$kv] = 1; }
            if ($tipus === 'plantilla') { $ke = $o['cli'] . '|' . $o['via']; if (($estat[$ke][$o['pl']] ?? 'x') !== '') $estat[$ke][$o['pl']] = $mot; continue; }   // 2.603
            $arts = implode(' · ', array_map(fn($l) => trim(($l['art'] ? $l['art'] . ' ' : '') . mb_substr(trim((string)$l['des']), 0, 22)) . ' × ' . rtrim(rtrim(number_format((float)$l['can'], 3, ',', ''), '0'), ','), $o['ls']));
            $files .= '<tr class="' . ($mot === '' ? 'gfa' : 'gno') . '">' . ($COM ? '<td class="gdia">' . h($nomDia($o['fec'])) . '</td>' : '') . '<td>' . h($o['nom']) . '</td><td>' . h($o['cli'] . ' ' . ($cl['cli_raz'] ?? '')) . '</td><td class="n">' . h((string)($o['via'] ?? '')) . '</td><td class="garts">' . h($arts) . '</td><td>' . ($mot === '' ? '✔ ' . h(t('Es farà')) : '✖ ' . h($mot)) . '</td></tr>';
        }
        $sg = '';
        if ($tipus === 'plantilla') {                                    // 2.603: els dies de la setmana i, a sota, les quantitats
            $dates = []; if ($setm) for ($i = 0; $i < 7; $i++) { $dx = date('Y-m-d', strtotime("$nova0 +$i days")); $dates[(int)date('N', strtotime($dx))] = $dx; } else $dates[$plant] = $nova0;
            $sg = $graella($estat, $dates);
        }
        if (!$os && $sg === '') { echo '<p class="mut">' . h(t('No hi ha res a copiar amb aquests filtres.')) . '</p>'; exit; }
        echo '<h3>' . h(t('Es generaran')) . ': ' . $fa . ' ' . h(t($COM ? ($fa === 1 ? 'previsió' : 'previsions') : ($fa === 1 ? 'albarà' : 'albarans'))) . ($fa < count($os) ? ' · ' . h(t('No generats')) . ': ' . (count($os) - $fa) : '') . ($sg !== '' && !$setm ? ' <small>' . h(t('Toca un dia per copiar-ne les quantitats a la data nova.')) . '</small>' : '') . '</h3>'
           . ($sg !== '' ? $sg : '<div class="rej"><table><thead><tr>' . ($COM ? '<th>' . h(t('Dia')) . '</th>' : '') . '<th>' . h(t('Origen')) . '</th><th>' . h(t('Client')) . '</th><th class="n">' . h(t('Viatge')) . '</th><th>' . h(t('Articles')) . '</th><th>' . h(t('Estat')) . '</th></tr></thead><tbody>' . $files . '</tbody></table></div>');
    } catch (Throwable $e) { error_log('erpweb generar veure: ' . $e->getMessage()); echo '<p class="err">' . h($e instanceof PDOException ? motivo_bd($e) : $e->getMessage()) . '</p>'; }
    exit;
}

if ($p) {
    csrf_check();
    try {
        if ($tipus === '') throw new RuntimeException('Tria Còpia o Plantilla.');
        foreach (['fec_nova' => $fecNova] + ($tipus === 'data' ? ['fec_ori' => $fecOri] : []) as $c => $v) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) throw new RuntimeException('Posa les dates.');
        $any0 = any_actual(); any_treball($fecNova);   // 2.790: l'any és el de la data (el 31 de desembre es fan els de l'1 de gener)
        $nova0 = $fecNova; $orig = $tots(); $preus = []; $forn = []; @set_time_limit(300);
        if (!$orig) throw new RuntimeException('No hi ha res a copiar amb aquests filtres.');
        $pdo = db(); $pdo->beginTransaction();
        foreach ($orig as $o) {
            $fecNova = $o['fec']; $any = any_treball($fecNova); [$mot, $cl] = $motiu($o);
            if ($mot !== '') { $saltats[] = [$o['nom'], $cl['cli_raz'] ?? $o['cli'], $mot]; continue; }
            $ls = [];
            foreach ($o['ls'] as $l) {
                $a = (int)$l['art'] ? ($preus[$o['cli'] . '|' . (int)$l['art']] ??= alb_preu_article((int)$l['art'], $o['cli'])) : null;
                if ((int)$l['art'] && !$a) { $saltats[] = [$o['nom'], $cl['cli_raz'], t('article') . ' ' . $l['art'] . ' ' . t('no existeix (línia no copiada)')]; continue; }
                $ls[] = ['art' => (int)$l['art'], 'des' => $l['des'] ?: ($a['des'] ?? ''), 'can' => (float)$l['can'], 'pre' => $a['pre'] ?? 0, 'iva' => $a['iva'] ?? 0, 'dto' => $a['dto'] ?? 0,
                         'artp' => $l['artp'], 'alm' => $l['alm'] ?: ($a['alm'] ?? 1), 'cfab' => $l['cfab'], 'mod' => $l['mod'], 'gru' => $a['gru'] ?? null];
            }
            if ($COM) {                                                  // 2.596: previsió (la d'una botiga, com comt_guardar)
                if (!$ls) continue;
                $b = $bots[$o['cli']] ?? null; $sc = q1('SELECT cli_serie FROM clients WHERE cli_cod = ?', [$o['cli']]);
                $se = strtoupper(trim((string)($o['serie'] ?: ($sc['cli_serie'] ?? '')))) ?: 'A'; $via = (string)$o['via'];
                $k = alb_crear($any, $se, $o['cli'], $fecNova, $via !== '' ? $via : null, $ls, $cl['cli_for'] !== null && $cl['cli_for'] !== '' ? (int)$cl['cli_for'] : null, 0.0, true);
                if ($b) {
                    ex('UPDATE comcab SET com_tie = ?, com_ori = \'O\', com_tip = ?, alb_ref = ? WHERE `any` = ? AND alb_clave = ?',
                       [(int)$b['em_cod'], $o['tip'], mb_substr(trim('BOTIGA ' . (int)$b['em_cod'] . ($o['tip'] === 'R' ? ' REVENDA' : '') . ' ' . trim((string)$b['em_nom'])), 0, 40), $any, $k]);
                    $forn[] = [(int)$b['em_cod'], $fecNova, $via];
                }
                $fets[] = [$k, $o['nom'], $cl['cli_raz']]; continue;
            }
            $k = alb_crear($any, $o['serie'] ?: 'A', $o['cli'], $fecNova, $o['via'] !== null && $o['via'] !== '' ? (string)$o['via'] : null, $ls, $cl['cli_for'] !== null ? (int)$cl['cli_for'] : null);
            $fets[] = [$k, $o['nom'], $cl['cli_raz']];
        }
        $fecNova = $nova0; $pdo->commit(); $_SESSION['any'] = $any0;
        foreach ($forn as [$bt, $bd, $bv]) prv_forn(db(), $bt, $bd, $bv);   // 2.596: també a la PREVISIO FORN de la caixa
        // 2.65 (l'usuari: «si le damos al aceptar lo graba y vuelve al inicio»): sense preguntar; es torna a la pantalla buida amb el resultat
        if (!$fets) throw new RuntimeException(t($COM ? 'No s\'ha generat cap previsió' : 'No s\'ha generat cap albarà') . ': ' . implode(' · ', array_unique(array_map(fn($s) => $s[2], $saltats))));
        $_SESSION['gen_msg'] = t($COM ? 'Previsions generades' : 'Albarans generats') . ': ' . count($fets) . ($saltats ? ' · ' . t('No generats') . ': ' . count($saltats) : '');
        registre($COM ? 'generar_previsio' : 'generar_albarans', $tipus . ' · ' . $fecNova . ($setm ? ' (7 dies)' : '') . ' · ' . count($fets));
        header('Location: ' . $SELF, true, 303); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); if (isset($any0)) $_SESSION['any'] = $any0; error_log('erpweb generar: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); $fets = []; $fecNova = $nova0 ?? $fecNova; }
}

$plantilles = []; foreach (q('SELECT g_cod, g_des FROM planalb ORDER BY g_cod') as $x) $plantilles[(int)$x['g_cod']] = (string)$x['g_des'];
$series = f_opciones('gserie', 'g_cod', 'g_des');
$emp = ficha_empresa();
head($COM ? 'Generar Previsió' : 'Generar Albarans');
$gm = (string)($_SESSION['gen_msg'] ?? ''); unset($_SESSION['gen_msg']);
$avis = $err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : ($gm !== '' ? '<span class="okmsg" role="status">' . h($gm) . '</span>' : '');
// 2.63 (l'usuari): Acceptar (✓ verda) i Sortir com la resta de pantalles (norma general)
finestra($COM ? 'Generar Previsió' : 'Generar Albarans', $COM ? 'compra' : 'albara', [['desar', 'Acceptar (Ctrl+S)', 'submit:desar'], ['viatge', 'Plantilles i Viatges', 'href:plantilles.php'], ...($COM ? [['com_pend', 'Previsions pendents', 'href:comandes.php?torna=generar_com.php']] : []), ['exit', 'Sortir', 'href:inici.php']], $avis);   // 2.66: EXIT verd (surt sense preguntar)
?>
<form method="post" id="fitxa" class="fitxa generar<?= $tipus === '' ? ' sensetipus' : '' ?>" action="<?= $SELF ?>" data-no-pregunta><?php // 2.65 (l'usuari): Sortir només surt, sense preguntar ?>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<?php // 2.63 (l'usuari: «ens demana copia o plantilla, seria millor amb dues icones; al marcar, verda») ?>
<div class="gentipus" role="radiogroup" aria-label="<?= h(t('Tipus Còpia')) ?>">
  <label class="gtip"><input type="radio" name="tipus" value="data"<?= $tipus === 'data' ? ' checked' : '' ?>><?= icona_f('albara', 44) ?><span><?= h(t('Còpia')) ?><small><?= h(t('Per Data')) ?></small></span></label>
  <label class="gtip"><input type="radio" name="tipus" value="plantilla"<?= $tipus === 'plantilla' ? ' checked' : '' ?>><?= icona_f('llistat', 44) ?><span><?= h(t('Plantilla')) ?><small><?= h(t('Plantilles i Viatges')) ?></small></span></label>
</div>
<p class="gentria"><?= h(t('Tria Còpia o Plantilla.')) ?></p>
<?php if ($COM): ?>
<div class="gentipus genper" role="radiogroup" aria-label="<?= h(t('Període')) ?>">
  <label class="gtip"><input type="radio" name="per" value="dia"<?= $setm ? '' : ' checked' ?>><span><?= h(t('Un dia')) ?></span></label>
  <label class="gtip"><input type="radio" name="per" value="setmana"<?= $setm ? ' checked' : '' ?>><span><?= h(t('Una setmana')) ?></span></label>
</div>
<?php endif; ?>
<div class="gen2">
  <fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="cli_i" value="<?= $cliI ?: '' ?>" class="n" style="width:8ch" data-cerca="clients"></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input name="cli_f" value="<?= $cliF ?: '' ?>" class="n" style="width:8ch" data-cerca="clients"></label>
<?php if ($COM): ?>    <label class="c"><span><?= h(t('Grup Client')) ?></span><select name="gcli"><option value=""><?= h(t('Tots')) ?></option><?php foreach (f_opciones('gclien') as $gk => $gd) echo '<option value="' . h((string)$gk) . '"' . ((string)$gk === $gcli ? ' selected' : '') . '>' . h($gk . ' - ' . $gd) . '</option>'; ?></select></label>
<?php endif; ?>  </fieldset>
  <fieldset class="caixeta perdata"><legend><?= h(t('Per Data')) ?></legend>
<?php if ($COM): ?>    <label class="c"><span><?= h(t('Copiar de')) ?></span><select name="de"><option value="com"><?= h(t('Previsions')) ?></option><option value="alb"<?= $deAlb ? ' selected' : '' ?>><?= h(t('Albarans')) ?></option></select></label>
<?php endif; ?>    <label class="c"><span><?= h(t('Copiar del')) ?></span><input type="date" name="fec_ori" value="<?= h($fecOri) ?>"></label>
<?php if ($COM): ?>    <span class="gfins" id="gfinsO"></span>
<?php else: ?>    <div class="fila"><label class="k"><input type="checkbox" name="totes" value="1"<?= $totes ? ' checked' : '' ?>> <?= h(t('Sèrie')) ?>: <?= h(t('Totes')) ?></label>
      <select name="serie"><?php foreach ($series as $sk => $sd) echo '<option value="' . h($sk) . '"' . ((string)$sk === $serie ? ' selected' : '') . '>' . h($sk . ' - ' . $sd) . '</option>'; ?></select></div>
    <div class="fila"><span><?= h(t('Per Albarà')) ?></span>
      <label class="c"><span><?= h(t('Inicial')) ?></span><input name="alb_i" value="<?= $albI ?: '' ?>" class="n" style="width:8ch"></label>
      <label class="c"><span><?= h(t('Final')) ?></span><input name="alb_f" value="<?= $albF ?: '' ?>" class="n" style="width:8ch"></label></div>
<?php endif; ?>  </fieldset>
  <fieldset class="caixeta perplant"><legend><?= h(t('Plantilla')) ?></legend>
    <select name="plantilla" class="groc"><?php foreach ($plantilles as $pk => $pd) echo '<option value="' . $pk . '"' . ($pk === $plant ? ' selected' : '') . '>' . h($pd) . '</option>'; ?></select>
<?php if ($COM): ?>    <span class="gfins" id="gcada" hidden><?= h(t('La de cada dia de la setmana')) ?></span>
<?php endif; ?>  </fieldset>
</div>
<div class="fila gen3">
  <label class="c"><span><b><?= h(t($COM ? 'Data de la previsió' : 'Data Albarans Nous')) ?></b></span><input type="date" name="fec_nova" id="fec_nova" value="<?= h($fecNova) ?>" required></label><?= $COM ? '<span class="gfins" id="gfinsN"></span>' : '' ?>
  <label class="c"><span><b><?= h(t($COM ? 'Generar Previsió a' : 'Generar Albarans a')) ?></b></span><select disabled><option><?= h(empresa_actual() . ' - ' . ($emp['em_nom'] ?? '')) ?></option></select></label>
  <label class="c"><span><?= h(t('Any')) ?></span><select disabled><option><?= $any ?></option></select></label>
</div>
<?php if ($COM): ?>
<p class="nota"><?= h(t('Els preus són els de la tarifa actual de cada client. No es fa cap previsió si el client ja en té (o ja té albarà) aquell dia i viatge.')) ?></p>
<?php else: ?>
<p class="nota"><?= h(t('Es copiaran els albarans amb els preus de la tarifa actual de cada client (empresa')) ?> <?= h(empresa_actual() . ' - ' . $any) ?>). <?= h(t('Si són diferents dels de l\'original, revisa\'ls.')) ?></p>
<?php endif; ?>
<?php if (!$fets && !$saltats): ?><div id="genveure" class="genveure" aria-live="polite"></div><?php endif; ?>
<?php if ($fets || $saltats): ?>
<div class="dues">
  <div><h3><?= h(t($COM ? 'Previsions generades' : 'Albarans generats')) ?> (<?= count($fets) ?>)</h3>
    <div class="rej"><table><thead><tr><th><?= h(t($COM ? 'Previsió' : 'Albarà')) ?></th><th><?= h(t('Copiat de')) ?></th><th><?= h(t('Client')) ?></th></tr></thead><tbody>
    <?php foreach ($fets as [$k, $de, $raz]) echo '<tr class="clic" data-url="albara.php?k=' . h(rawurlencode($k)) . '"><td><a href="albara.php?k=' . h(rawurlencode($k)) . '">' . h($k) . '</a></td><td>' . h($de) . '</td><td>' . h($raz) . '</td></tr>'; ?>
    </tbody></table></div></div>
  <div><h3><?= h(t('No generats')) ?> (<?= count($saltats) ?>)</h3>
    <div class="rej"><table><thead><tr><th><?= h(t('Origen')) ?></th><th><?= h(t('Client')) ?></th><th><?= h(t('Motiu')) ?></th></tr></thead><tbody>
    <?php foreach ($saltats as [$de, $raz, $mot]) echo '<tr><td>' . h($de) . '</td><td>' . h($raz) . '</td><td>' . h($mot) . '</td></tr>'; ?>
    </tbody></table></div></div>
</div>
<?php endif; ?>
</form>
<script>
(function () {
  var f = document.querySelector('form.generar'); if (!f) return;
  function mostra() { var pl = f.tipus.value === 'plantilla'; f.classList.toggle('sensetipus', !f.tipus.value);   // 2.64: res a la vista fins que es tria
    f.querySelector('.perdata').classList.toggle('apagat', pl); f.querySelector('.perplant').classList.toggle('apagat', !pl); f.classList.toggle('perpl', pl); setmana(); }
  // 2.596 (Generar Previsió): 7 dies seguits; en triar-ho proposa el dilluns que ve i copiar la setmana d'abans
  var dia0 = [f.fec_nova.value, f.fec_ori.value];
  function mes(iso, n) { var d = new Date(iso + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); }
  function curta(iso) { return iso.slice(8, 10) + '/' + iso.slice(5, 7) + '/' + iso.slice(0, 4); }
  function setmana() {
    if (!f.per) return; var s = f.per.value === 'setmana', al = <?= json_encode(t('al')) ?>;
    [['gfinsN', f.fec_nova], ['gfinsO', f.fec_ori]].forEach(function (x) { document.getElementById(x[0]).textContent = s && x[1].value ? al + ' ' + curta(mes(x[1].value, 6)) : ''; });
    f.plantilla.hidden = s; document.getElementById('gcada').hidden = !s;
  }
  // 2.63: el que es farà, abans d'acceptar (es torna a mirar en canviar qualsevol filtre)
  var vv = document.getElementById('genveure'), tv = 0, nv = 0;
  function veure() {
    if (!vv) return; clearTimeout(tv); if (!f.tipus.value) { vv.innerHTML = ''; return; }
    tv = setTimeout(function () {
      var q = new URLSearchParams(new FormData(f)); q.delete('csrf'); q.set('veure', '1');
      vv.innerHTML = '<p class="mut">…</p>';
      var n = ++nv;   // 2.596: si arriba tard una resposta d'abans, no es pinta
      fetch('<?= $SELF ?>?' + q.toString(), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { if (n === nv) vv.innerHTML = t; }).catch(function () { if (n === nv) vv.innerHTML = ''; });
    }, 300);
  }
  f.addEventListener('change', function (ev) {
    if (ev.target.name === 'tipus') mostra();
    if (ev.target.name === 'per') {
      if (ev.target.value === 'setmana') { var h = dia0[0] || f.fec_nova.value, w = new Date(h + 'T12:00:00Z').getUTCDay(); f.fec_nova.value = mes(h, (8 - w) % 7); f.fec_ori.value = mes(f.fec_nova.value, -7); }
      else { f.fec_nova.value = dia0[0]; f.fec_ori.value = dia0[1]; }
    }
    if (ev.target.name === 'fec_nova' && ev.target.value) { var d = new Date(ev.target.value + 'T12:00:00').getDay(); f.plantilla.value = String(d === 0 ? 7 : d); }   // la plantilla del dia de la setmana
    setmana();
    veure();
  });
  // 2.603: a la graella de la plantilla, tocar un dia el tria (la data nova no canvia)
  if (vv) vv.addEventListener('click', function (ev) { var b = ev.target.closest('button[data-pl]'); if (!b) return; f.plantilla.value = b.dataset.pl; veure(); });
  mostra(); veure();
  var enviant = false;
  f.addEventListener('submit', function (ev) {
    // 2.65 (l'usuari): Acceptar grava sense preguntar (la llista ja ensenya el que es farà); només s'evita enviar-ho dues vegades
    if (enviant) { ev.preventDefault(); return; }
    if (!f.tipus.value) { ev.preventDefault(); if (window.erpPregunta) window.erpPregunta(<?= json_encode(t('Tria Còpia o Plantilla.')) ?>, true); return; }
    enviant = true;
  });
})();
</script>
<?php finestra_fi(); foot();
