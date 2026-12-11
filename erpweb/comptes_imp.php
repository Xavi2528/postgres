<?php
// Llistats de comptabilitat a partir del diari (taula diario de l'exercici):
//   major: per subcompta, saldo anterior i cada apunt amb el saldo acumulat · sumes: deure, haver i saldo per compte (nivell 3 a 9)
//   pig / sit: amb la plantilla de balanç de FACWIN (taula balance: 21/22 pèrdues i guanys, 11/12 actiu i passiu).
// Per defecte no s'hi compten els apunts de regularització (tipus 10) ni de tancament (11), com l'Informe anual.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
@ini_set('memory_limit', '1024M'); @set_time_limit(300);   // 11/12/2026: el Diari i el Major de l'any sencer (~3.000 pàgines a cancoll) no hi cabien (HTTP 500)
$g = $_GET; $any = any_actual(); $m = in_array($g['m'] ?? '', ['major', 'sumes', 'pig', 'sit', 'dif', 'diari'], true) ? $g['m'] : 'sumes';
$titol = t(['diari' => 'Llibre Diari', 'major' => 'Llibre Major', 'sumes' => 'Sumes i Saldos', 'pig' => 'Compte de Pèrdues i Guanys', 'sit' => 'Balanç de Situació', 'dif' => 'Diferències Sumes Saldos i Previsió'][$m]);
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : "$any-01-01";
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : "$any-12-31";
$tips = empty($g['regul']) ? ' AND COALESCE(lin_tip, 0) NOT IN (10, 11)' : '';
$serieF = $m !== 'dif' && in_array($g['ser'] ?? '', ['A', 'B'], true) ? $g['ser'] : '';   // sèrie dels apunts (per defecte, totes)
if ($serieF !== '') { $tips .= " AND lin_ser = '$serieF'"; $titol .= ' - ' . t('Sèrie') . ' ' . $serieF; }
$en = fn($x) => number_format((float)$x, 2, '.', ','); $e0 = fn($x) => abs((float)$x) < 0.005 ? '' : number_format((float)$x, 2, '.', ',');
$emp = ficha_empresa(); $err = ''; $files = []; $cap = null; $salt = false;
$capBase = function (int $n, string $rang, string $cols) use ($titol, $emp, $any) {
    return '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($rang) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><span>' . h(t('Exercici')) . ' ' . $any . '</span></div>'
         . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
};
$dd = fn($d) => date('d/m/Y', strtotime($d));
try {
    $cta = fn($k) => trim((string)($g[$k] ?? ''));
    $wc = ''; $pc = [];
    if ($cta('cta_i') !== '') { $wc .= ' AND lin_cta >= ?'; $pc[] = $cta('cta_i'); } if ($cta('cta_f') !== '') { $wc .= ' AND lin_cta <= ?'; $pc[] = $cta('cta_f'); }
    $noms = []; foreach (q('SELECT g_cod, g_des FROM subcta WHERE `any` = ?', [$any]) as $x) $noms[(string)$x['g_cod']] = (string)$x['g_des'];
    // Nom d'un compte de 3 a 8 dígits: els títols del pla (btitulo, com FACWIN); si no en té, el del compte de sobre
    $titols = null;
    $nomCompte = function (string $c) use (&$titols): string {
        if ($titols === null) { $titols = []; foreach (q("SELECT g_cod, g_des FROM btitulo WHERE COALESCE(g_des, '') <> ''") as $x) $titols[(string)$x['g_cod']] = trim((string)$x['g_des']); }
        for ($k = $c; strlen($k) >= 3; $k = substr($k, 0, -1)) if (($titols[$k] ?? '') !== '') return $titols[$k];
        return '';
    };

    if ($m === 'dif') {
        // ---- Diferències Sumes Saldos i Previsió (com FACWIN): saldo de les subcomptes de clients (430-435) o proveïdors (400-419 i 523)
        //      comparat amb la suma dels venciments pendents (facrec / facrem amb alb_cta buida) de cada client / proveïdor (la seva subcompta cli_con)
        $prov = ($g['qui'] ?? 'cli') === 'prov';
        $serie = empty($g['totes']) ? (in_array($g['serie'] ?? 'A', ['A', 'B'], true) ? $g['serie'] : 'A') : null;
        $rangs = $prov ? [['400', '419'], ['523', '523']] : [['430', '435']];
        $sal = [];
        foreach ($rangs as [$a, $b]) foreach (q('SELECT lin_cta, SUM(COALESCE(lin_deb,0)) d, SUM(COALESCE(lin_hab,0)) h FROM diario WHERE `any` = ? AND LEFT(lin_cta, 3) BETWEEN ? AND ?' . ($serie ? ' AND lin_ser = ?' : '') . ' GROUP BY lin_cta', array_merge([$any, $a, $b], $serie ? [$serie] : [])) as $x)
            $sal[(string)$x['lin_cta']] = $prov ? (float)$x['h'] - (float)$x['d'] : (float)$x['d'] - (float)$x['h'];
        $prev = [];
        $sqlP = $prov ? 'SELECT p.cli_con cta, SUM(v.alb_pts) s FROM facrem v JOIN proveed p ON p.g_cod = v.alb_cli' : 'SELECT c.cli_con cta, SUM(v.alb_pts) s FROM facrec v JOIN clients c ON c.cli_cod = v.alb_cli';
        foreach (q($sqlP . " WHERE v.alb_anyt <= ? AND COALESCE(v.alb_cta, '') = ''" . ($serie ? ' AND v.alb_serie = ?' : '') . ' GROUP BY cta', array_merge([$any], $serie ? [$serie] : [])) as $x) if ((string)$x['cta'] !== '') $prev[(string)$x['cta']] = (float)$x['s'];
        $comptes = array_unique(array_merge(array_keys($sal), array_keys($prev))); sort($comptes, SORT_STRING);
        $cols = '<colgroup><col style="width:22mm"><col><col style="width:28mm"><col style="width:28mm"><col style="width:28mm"></colgroup><thead><tr><th>' . h(t('Subcompta')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Saldo comptable')) . '</th><th class="n">' . h(t('Previsió')) . '</th><th class="n">' . h(t('Diferència')) . '</th></tr></thead>';
        $cap = fn($n) => $capBase($n, t($prov ? 'Proveïdors' : 'Clients') . ($serie ? ' · ' . t('Sèrie') . ' ' . $serie : ''), $cols);
        $tS = $tP = 0.0;
        foreach ($comptes as $c) { $s1 = round($sal[$c] ?? 0, 2); $p1 = round($prev[$c] ?? 0, 2); if (abs($s1 - $p1) < 0.005) continue; $tS += $s1; $tP += $p1;
            $files[] = '<tr><td>' . h((string)$c) . '</td><td>' . h($noms[$c] ?? '') . '</td><td class="n">' . $en($s1) . '</td><td class="n">' . $en($p1) . '</td><td class="n"><b>' . $en($s1 - $p1) . '</b></td></tr>'; }
        if ($files) $files[] = '<tr class="ltot"><td></td><td>' . h(t('TOTAL')) . '</td><td class="n">' . $en($tS) . '</td><td class="n">' . $en($tP) . '</td><td class="n">' . $en($tS - $tP) . '</td></tr>';
        else $files[] = '<tr><td colspan="5">' . h(t('Totes les subcomptes quadren amb la previsió.')) . '</td></tr>';
    } elseif ($m === 'diari') {
        // ---- Llibre Diari (2.113, l'usuari: «falta en contabilidad un listado de asientos entre fechas»): cada apunt amb les seves línies,
        //      per data i número d'apunt, amb el total de cada apunt i el total general
        $cols = '<colgroup><col style="width:24mm"><col style="width:46mm"><col><col style="width:24mm"><col style="width:24mm"></colgroup><thead><tr><th>' . h(t('Subcompta')) . '</th><th>' . h(t('Descripció')) . '</th><th>' . h(t('Concepte')) . '</th><th class="n">' . h(t('Deure')) . '</th><th class="n">' . h(t('Haver')) . '</th></tr></thead>';
        $cap = fn($n) => $capBase($n, $dd($des) . ' ' . t('a') . ' ' . $dd($fin), $cols);
        $wa = ''; $pa = [];
        if (ctype_digit($cta('ap_i'))) { $wa .= ' AND lin_doc >= ?'; $pa[] = (int)$cta('ap_i'); } if (ctype_digit($cta('ap_f'))) { $wa .= ' AND lin_doc <= ?'; $pa[] = (int)$cta('ap_f'); }
        $rs = q("SELECT lin_doc, lin_fec, lin_num, lin_cta, lin_des, lin_deb, lin_hab FROM diario WHERE `any` = ? AND lin_fec BETWEEN ? AND ? $tips $wc $wa ORDER BY lin_fec, lin_doc, lin_num", array_merge([$any, $des, $fin], $pc, $pa));
        $tD = $tH = 0.0; $sd = $sh = 0.0; $n = 0; $ap = null; $clau = null;
        $total = fn(string $ap, float $d, float $h) => '<tr class="lsub"><td colspan="3">' . h(t('Total apunt')) . ' ' . h($ap) . (abs($d - $h) >= 0.005 ? ' · ' . h(t('NO QUADRA')) : '') . '</td><td class="n">' . $en($d) . '</td><td class="n">' . $en($h) . '</td></tr>';
        foreach ($rs as $x) {
            $k = (string)$x['lin_doc'] . '|' . (string)$x['lin_fec'];
            if ($k !== $clau) {
                if ($clau !== null) { $files[] = $total($ap, $sd, $sh); if (!empty($g['salt'])) $files[] = '__SALT__'; }
                $clau = $k; $ap = (string)$x['lin_doc']; $sd = $sh = 0.0; $n++;
                $files[] = '<tr class="lgrup"><td colspan="5">' . h(t('Apunt')) . ' ' . h($ap) . ' · ' . $dd((string)$x['lin_fec']) . '</td></tr>';
            }
            $sd += (float)$x['lin_deb']; $sh += (float)$x['lin_hab']; $tD += (float)$x['lin_deb']; $tH += (float)$x['lin_hab'];
            $c = (string)$x['lin_cta'];
            $files[] = '<tr><td>' . h($c) . '</td><td>' . h(mb_substr($noms[$c] ?? '', 0, 28)) . '</td><td>' . h((string)$x['lin_des']) . '</td><td class="n">' . $e0($x['lin_deb']) . '</td><td class="n">' . $e0($x['lin_hab']) . '</td></tr>';
        }
        if ($rs) { $files[] = $total($ap, $sd, $sh); $files[] = '<tr class="ltot"><td colspan="3">' . h(t('TOTAL')) . ' · ' . $n . ' ' . h(t('apunts')) . '</td><td class="n">' . $en($tD) . '</td><td class="n">' . $en($tH) . '</td></tr>'; }
    } elseif ($m === 'major') {
        // ---- Llibre Major ----
        $cols = '<colgroup><col style="width:18mm"><col style="width:14mm"><col><col style="width:24mm"><col style="width:24mm"><col style="width:26mm"></colgroup><thead><tr><th>' . h(t('Data')) . '</th><th>' . h(t('Apunt')) . '</th><th>' . h(t('Concepte')) . '</th><th class="n">' . h(t('Deure')) . '</th><th class="n">' . h(t('Haver')) . '</th><th class="n">' . h(t('Saldo')) . '</th></tr></thead>';
        $cap = fn($n) => $capBase($n, $dd($des) . ' ' . t('a') . ' ' . $dd($fin), $cols);
        $ants = []; foreach (q("SELECT lin_cta, SUM(COALESCE(lin_deb,0)) d, SUM(COALESCE(lin_hab,0)) h FROM diario WHERE `any` = ? AND lin_fec < ? $tips $wc GROUP BY lin_cta", array_merge([$any, $des], $pc)) as $x) $ants[(string)$x['lin_cta']] = (float)$x['d'] - (float)$x['h'];
        $movs = []; foreach (q("SELECT lin_cta, lin_fec, lin_doc, lin_des, lin_deb, lin_hab FROM diario WHERE `any` = ? AND lin_fec BETWEEN ? AND ? $tips $wc ORDER BY lin_cta, lin_fec, lin_doc, lin_num", array_merge([$any, $des, $fin], $pc)) as $x) $movs[(string)$x['lin_cta']][] = $x;
        $comptes = array_keys($movs + array_filter($ants, fn($v) => abs($v) >= 0.005));
        if (!empty($g['buides'])) foreach ($noms as $c => $_) if (($cta('cta_i') === '' || $c >= $cta('cta_i')) && ($cta('cta_f') === '' || $c <= $cta('cta_f'))) $comptes[] = $c;
        $comptes = array_unique($comptes); sort($comptes, SORT_STRING);
        $tD = 0.0; $tH = 0.0;
        foreach ($comptes as $i => $c) {
            if ($i && !empty($g['salt'])) $files[] = '__SALT__';
            $s = $ants[$c] ?? 0.0;
            $files[] = '<tr class="lgrup"><td colspan="3">' . h($c . ' - ' . ($noms[$c] ?? '')) . '</td><td colspan="2" class="n">' . h(t('Saldo anterior')) . '</td><td class="n">' . $en($s) . '</td></tr>';
            $sd = 0.0; $sh = 0.0;
            foreach ($movs[$c] ?? [] as $x) { $s += (float)$x['lin_deb'] - (float)$x['lin_hab']; $sd += (float)$x['lin_deb']; $sh += (float)$x['lin_hab'];
                $files[] = '<tr><td>' . $dd((string)$x['lin_fec']) . '</td><td>' . h((string)$x['lin_doc']) . '</td><td>' . h((string)$x['lin_des']) . '</td><td class="n">' . $e0($x['lin_deb']) . '</td><td class="n">' . $e0($x['lin_hab']) . '</td><td class="n">' . $en($s) . '</td></tr>'; }
            $files[] = '<tr class="lsub"><td colspan="3">' . h(t('Total')) . ' ' . h($c) . '</td><td class="n">' . $en($sd) . '</td><td class="n">' . $en($sh) . '</td><td class="n">' . $en($s) . '</td></tr>';
            $tD += $sd; $tH += $sh;
        }
        if ($comptes) $files[] = '<tr class="ltot"><td colspan="3">' . h(t('TOTAL')) . '</td><td class="n">' . $en($tD) . '</td><td class="n">' . $en($tH) . '</td><td></td></tr>';
    } elseif ($m === 'sumes') {
        // ---- Sumes i Saldos ----
        $niv = (int)($g['niv'] ?? 9); if ($niv < 3 || $niv > 9) $niv = 9;
        $cols = '<colgroup><col style="width:22mm"><col><col style="width:24mm"><col style="width:24mm"><col style="width:24mm"><col style="width:24mm"></colgroup><thead><tr><th>' . h(t('Compte')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Deure')) . '</th><th class="n">' . h(t('Haver')) . '</th><th class="n">' . h(t('Saldo Deutor')) . '</th><th class="n">' . h(t('Saldo Creditor')) . '</th></tr></thead>';
        $cap = fn($n) => $capBase($n, $dd($des) . ' ' . t('a') . ' ' . $dd($fin) . ' · ' . t('Nivell') . ' ' . $niv, $cols);
        $rs = q("SELECT LEFT(lin_cta, $niv) c, SUM(COALESCE(lin_deb,0)) d, SUM(COALESCE(lin_hab,0)) h FROM diario WHERE `any` = ? AND lin_fec BETWEEN ? AND ? $tips $wc GROUP BY LEFT(lin_cta, $niv) ORDER BY 1", array_merge([$any, $des, $fin], $pc));
        $bal = []; if ($niv < 9) foreach (q('SELECT bal_cta, bal_nom FROM balance WHERE bal_cta IS NOT NULL ORDER BY bal_tip, bal_cod') as $x) $bal[(string)$x['bal_cta']] ??= (string)$x['bal_nom'];
        $tD = $tH = $sD = $sH = 0.0;
        foreach ($rs as $r) {
            $s = (float)$r['d'] - (float)$r['h']; if (!empty($g['zero']) && abs($s) < 0.005) continue;
            $nom = $niv === 9 ? ($noms[$r['c']] ?? '') : ($bal[$r['c']] ?? $nomCompte((string)$r['c']));
            $files[] = '<tr><td>' . h((string)$r['c']) . '</td><td>' . h($nom) . '</td><td class="n">' . $en($r['d']) . '</td><td class="n">' . $en($r['h']) . '</td><td class="n">' . ($s > 0 ? $en($s) : '') . '</td><td class="n">' . ($s < 0 ? $en(-$s) : '') . '</td></tr>';
            $tD += (float)$r['d']; $tH += (float)$r['h']; if ($s > 0) $sD += $s; else $sH -= $s;
        }
        if ($rs) $files[] = '<tr class="ltot"><td></td><td>' . h(t('TOTAL')) . '</td><td class="n">' . $en($tD) . '</td><td class="n">' . $en($tH) . '</td><td class="n">' . $en($sD) . '</td><td class="n">' . $en($sH) . '</td></tr>';
    } else {
        // ---- Pèrdues i Guanys / Situació amb la plantilla de FACWIN ----
        $pig = $m === 'pig'; [$tA, $tB] = $pig ? ['21', '22'] : ['11', '12'];
        $niv = (int)($g['niv'] ?? 5);
        // 2.583 (l'usuari), com FACWIN: Nivell 4 a 9 = sota cada compte de la plantilla, la suma per aquests dígits (dig4..dig9, se'n poden marcar uns quants)
        $digits = array_values(array_filter(range(4, 9), fn($n) => !empty($g['dig' . $n])));
        if ($digits) $niv = 5;                                                               // els dígits pengen dels comptes: han de sortir tots
        if (in_array(9, $digits, true)) foreach (q('SELECT g_cod, MAX(g_des) d FROM subcta GROUP BY g_cod') as $x) $noms[(string)$x['g_cod']] ??= (string)$x['d'];   // subcomptes d'altres anys
        // Pèrdues i Guanys de data a data (21/11/2026, demanat per l'usuari: per veure altres anys o uns quants junts): no es limita a l'exercici.
        // Sense regularització ni tancament (per defecte), les despeses i ingressos de cada any no es barregen.
        $llegeix = function (int $a, string $d, string $f) use ($pig, $tips): array {
            $o = []; foreach (($pig ? q("SELECT lin_cta, SUM(COALESCE(lin_deb,0)) - SUM(COALESCE(lin_hab,0)) s FROM diario WHERE lin_fec BETWEEN ? AND ? $tips GROUP BY lin_cta", [$d, $f])
                                    : q("SELECT lin_cta, SUM(COALESCE(lin_deb,0)) - SUM(COALESCE(lin_hab,0)) s FROM diario WHERE `any` = ? AND lin_fec <= ? $tips GROUP BY lin_cta", [$a, $f])) as $x) $o[(string)$x['lin_cta']] = (float)$x['s'];
            return $o;
        };
        // 2.587 (l'usuari, «Empresa a Comparar» de FACWIN): comparar amb un altre exercici o unes altres dates. Cada base té la comptabilitat d'UNA empresa
        // (diario no porta empresa): per això només d'aquesta mateixa empresa.
        $cmp = !empty($g['cmp']); $saldos = [$llegeix($any, $des, $fin)];
        $data = fn($k, $def) => is_string($g[$k] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $g[$k]) ? $g[$k] : $def;
        $des2 = $data('des2', ($any - 1) . '-01-01'); $fin2 = $data('fin2', ($any - 1) . '-12-31');
        if ($cmp) $saldos[] = $llegeix((int)substr($fin2, 0, 4), $des2, $fin2);
        $P = array_keys($saldos); $nc = $cmp ? 5 : 3;
        $rang = fn($d, $f) => $pig ? $dd($d) . ' ' . t('a') . ' ' . $dd($f) : t('Fins a') . ' ' . $dd($f);
        $perPrefix = fn(array $s, string $pre) => array_sum(array_filter($s, fn($k) => str_starts_with((string)$k, $pre), ARRAY_FILTER_USE_KEY));
        if ($cmp) {
            $curt = fn($d) => date('d/m/y', strtotime($d)); $thP = fn($d, $f) => '<th class="n">' . h($pig ? $curt($d) . '-' . $curt($f) : $dd($f)) . '</th>';
            $cols = '<colgroup><col><col style="width:26mm"><col style="width:26mm"><col style="width:25mm"><col style="width:15mm"></colgroup><thead><tr><th>' . h(t('Concepte')) . '</th>' . $thP($des, $fin) . $thP($des2, $fin2) . '<th class="n">' . h(t('Diferència')) . '</th><th class="n">%</th></tr></thead>';
        } else $cols = '<colgroup><col><col style="width:30mm"><col style="width:30mm"></colgroup><thead><tr><th>' . h(t('Concepte')) . '</th><th class="n">' . h(t('Import')) . '</th><th class="n">' . h(t('Total')) . '</th></tr></thead>';
        $cap = fn($n) => $capBase($n, $rang($des, $fin) . ($digits ? ' · ' . t('Nivell') . ' ' . implode(', ', $digits) : ''), $cols);
        $perDigits = function (array $sal, string $pre, int $signe) use ($digits): array {   // compte => import (6280, 62800, 628000001...)
            $o = [];
            foreach ($sal as $c => $s) { $c = (string)$c; if (!str_starts_with($c, $pre)) continue;
                foreach ($digits as $n) if ($n > strlen($pre) && strlen($c) >= $n) { $k = substr($c, 0, $n); $o[$k] = ($o[$k] ?? 0.0) + $signe * $s; } }
            return $o;
        };
        // Una fila: $v = [import] o [import, import a comparar]; $total = a la columna Total (títols i totals)
        $fila = function (string $txt, float $mm, array $v, bool $total, string $cl = '', bool $neg = false) use ($cmp, $en): string {
            [$b1, $b2] = $neg ? ['<b>', '</b>'] : ['', '']; $n = fn($x) => '<td class="n">' . $b1 . $x . $b2 . '</td>';
            if ($cmp) { $d = $v[0] - $v[1]; $xs = $n($en($v[0])) . $n($en($v[1])) . $n($en($d)) . $n(abs($v[1]) < 0.005 ? '' : number_format($d / abs($v[1]) * 100, 1, '.', ',')); }
            else $xs = $total ? '<td></td>' . $n($en($v[0])) : $n($en($v[0])) . '<td></td>';
            return '<tr' . ($cl !== '' ? ' class="' . $cl . '"' : '') . '><td' . ($mm > 0 ? ' style="padding-left:' . $mm . 'mm"' : '') . '>' . $b1 . h($txt) . $b2 . '</td>' . $xs . '</tr>';
        };
        $buida = fn(array $v) => !empty($g['zero']) && !array_filter($v, fn($x) => abs($x) >= 0.005);
        $res = [];
        foreach ([$tA, $tB] as $tip) {
            $ls = q('SELECT bal_cod, bal_nom, bal_cta, bal_for, bal_niv FROM balance WHERE bal_tip = ? AND COALESCE(bal_mod, 1) = 1 ORDER BY id', [$tip]);
            $signe = in_array($tip, ['12', '22'], true) ? -1 : 1;
            $vals = []; foreach ($ls as $i => $l) if ($l['bal_cta'] !== null && $l['bal_cta'] !== '') foreach ($P as $p) $vals[$i][$p] = $signe * $perPrefix($saldos[$p], (string)$l['bal_cta']);
            // 2.586, com FACWIN: al Balanç de Situació, un compte que és a l'actiu i al passiu (473, 550-555) només surt al costat on el saldo és positiu
            $altre = [];
            if (!$pig) {
                $dos = array_map('strval', array_column(q('SELECT DISTINCT bal_cta FROM balance WHERE bal_tip = ? AND COALESCE(bal_mod, 1) = 1 AND COALESCE(bal_cta, \'\') <> \'\'', [$tip === $tA ? $tB : $tA]), 'bal_cta'));
                foreach ($vals as $i => $vp) foreach ($vp as $p => $v) if ($v < 0 && in_array((string)$ls[$i]['bal_cta'], $dos, true)) { $vals[$i][$p] = 0.0; $altre[$i][$p] = true; }
            }
            foreach ($P as $p) $res[$tip][$p] = array_sum(array_column($vals, $p));
            $files[] = '<tr class="lgrup"><td colspan="' . $nc . '">' . h(t(['11' => 'ACTIU', '12' => 'PASSIU', '21' => 'DEURE (Despeses)', '22' => 'HAVER (Ingressos)'][$tip])) . '</td></tr>';
            foreach ($ls as $i => $l) {
                $nv = (int)$l['bal_niv']; if ($nv > $niv) continue;
                if ($l['bal_cta'] === null || $l['bal_cta'] === '') {                       // títol: suma el que penja del seu codi
                    $pre = (string)($l['bal_for'] ?: $l['bal_cod']); $v = array_fill_keys($P, 0.0);
                    foreach ($ls as $j => $l2) if (isset($vals[$j]) && str_starts_with((string)$l2['bal_cod'], $pre)) foreach ($P as $p) $v[$p] += $vals[$j][$p];
                    if (!$buida($v)) $files[] = $fila((string)$l['bal_nom'], ($nv - 1) * 4, $v, true, $nv <= 2 ? 'lsub' : '');
                } else {
                    if ($buida($vals[$i])) continue;
                    $sub = []; if ($digits) foreach ($P as $p) if (empty($altre[$i][$p])) foreach ($perDigits($saldos[$p], (string)$l['bal_cta'], $signe) as $c => $v) { $sub[$c] ??= array_fill_keys($P, 0.0); $sub[$c][$p] = $v; }
                    ksort($sub, SORT_STRING);
                    $files[] = $fila($l['bal_cta'] . ' ' . $l['bal_nom'], ($nv - 1) * 4, $vals[$i], false, '', (bool)$sub);
                    foreach ($sub as $c => $v) {
                        $c = (string)$c; if ($buida($v)) continue;
                        $pas = array_search(strlen($c), $digits, true) + 1;                  // un pas més endins per cada nivell marcat
                        $files[] = $fila($c . ' ' . (strlen($c) >= 9 ? ($noms[$c] ?? '') : $nomCompte($c)), ($nv - 1 + $pas) * 4, $v, false);
                    }
                }
            }
            $files[] = $fila(t('TOTAL'), 0, $res[$tip], true, 'ltot');
        }
        $r = []; foreach ($P as $p) $r[$p] = $pig ? $res['22'][$p] - $res['21'][$p] : $res['11'][$p] - $res['12'][$p];
        $files[] = $fila($pig ? ($cmp ? t('RESULTAT') : ($r[0] >= 0 ? t('RESULTAT: BENEFICI') : t('RESULTAT: PÈRDUA'))) : t('Diferència (resultat de l\'exercici sense regularitzar)'), 0, $r, true, 'ltot');
        if ($cmp && !$saldos[1]) $files[] = '<tr><td colspan="' . $nc . '"><b>' . h(t('No hi ha apunts en les dates a comparar.')) . '</b></td></tr>';
    }
} catch (Throwable $e) { error_log('erpweb comptes: ' . $e->getMessage()); $err = motivo_bd($e); }
$blocs = [[]]; foreach ($files as $f) { if ($f === '__SALT__') { $blocs[] = []; continue; } $blocs[count($blocs) - 1][] = $f; }
$pagines = [];
if ($err || !$cap) $pagines = ['<div class="lfull"><p>' . h($err ?: t('No hi ha Dades entre aquests valors')) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="6">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
else foreach ($blocs as $b) foreach (llistat_pagines(fn($k) => $cap(count($pagines) + $k), $b, empty($cmp) ? 54 : 50) as $pg) $pagines[] = $pg;
llistat_sortida($pagines, $titol);
