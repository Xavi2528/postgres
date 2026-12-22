<?php
// Comptabilitat › Tresoreria (2.473, 06/12/2026, l'usuari: «en Contabilidad haz un menú nuevo Tesorería: verás las recogidas de Z; al clicarla
// saldrá una pantalla como la recogida del TPV, pondremos lo que recogemos del bolsito, y al aceptar nos comparará con lo recogido en tienda;
// si el total es igual, perfecto, prepara el asiento de ingreso. Las monedas y billetes en verde si concuerdan» · «y marca la Z recogida»).
// La «recollida» de la botiga és la SORTIDA del tancament de la Z (t24cie.tic_sal; per moneda/bitllet em_01..em_e200 = unitats).
// Aquí es compta la bosseta a l'Oficina; es compara en acceptar (a cegues, com a la caixa) i es fa l'assentament: Deure la subcompta on entren
// els diners (es recorda), Haver la Subcompta Caixa de la botiga (fitxa de la botiga). La Z queda marcada com a recollida (taula tres_rec).
require __DIR__ . '/inc/app.php';
const RC_DEN = ['01' => 0.01, '02' => 0.02, '05' => 0.05, '10' => 0.10, '20' => 0.20, '50' => 0.50,
                'e1' => 1, 'e2' => 2, 'e5' => 5, 'e10' => 10, 'e20' => 20, 'e50' => 50, 'e100' => 100, 'e200' => 200];
const RC_NOM = ['01' => '1 Ct', '02' => '2 Ct', '05' => '5 Ct', '10' => '10 Ct', '20' => '20 Ct', '50' => '50 Ct', 'e1' => '1 €', 'e2' => '2 €',
                'e5' => '5 €', 'e10' => '10 €', 'e20' => '20 €', 'e50' => '50 €', 'e100' => '100 €', 'e200' => '200 €'];
$api = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
require_login($api);

function rc_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    $e = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
    ex("CREATE TABLE IF NOT EXISTS tres_rec (tienda INT NOT NULL, `any` INT NOT NULL, num_z INT NOT NULL, data DATETIME NOT NULL, usuari VARCHAR(40) NULL,
        comptat TEXT NULL, total DECIMAL(12,2) NOT NULL DEFAULT 0, botiga DECIMAL(12,2) NOT NULL DEFAULT 0, dif DECIMAL(12,2) NOT NULL DEFAULT 0,
        diari_any INT NULL, diari_doc INT NULL, PRIMARY KEY (tienda, `any`, num_z))$e");
    ex("CREATE TABLE IF NOT EXISTS tres_conf (k VARCHAR(30) NOT NULL PRIMARY KEY, v VARCHAR(120) NULL)$e");
    // 2.475 (l'usuari: «si passa alguna cosa, una descripció per saber què ha passat»)
    try { if (!q1("SHOW COLUMNS FROM tres_rec LIKE 'nota'")) ex('ALTER TABLE tres_rec ADD nota VARCHAR(250) NULL'); } catch (Throwable $x) { error_log('erpweb tres_rec nota: ' . $x->getMessage()); }
}
/** 2.475 (l'usuari: «també un Veure moviments per comprovar l'error»): la Z sencera, com l'Informe Tresoreria (tresoreria_imp.php). */
function rc_moviments(array $c): array {
    $id = [(int)$c['tienda'], (int)$c['any'], (int)$c['num_z']];
    $e2 = fn($x) => number_format((float)$x, 2, ',', '.');
    $ef = $c['tic_efe'] ?? null;
    if ($ef === null) { try { $ef = q1('SELECT SUM(CASE WHEN COALESCE(tpv_efe,0) < ' . tic_tot() . ' THEN GREATEST(COALESCE(tpv_efe,0),0) ELSE ' . tic_tot() . ' END) e FROM t21cab WHERE tienda = ? AND `any` = ? AND tpv_z = ?', $id)['e'] ?? 0; } catch (Throwable $x) { $ef = 0; } }
    $cap = [[t('Tiquets'), (string)(int)$c['num_tic']], [t('Vendes'), $e2($c['tic_tot'])], [t('Saldo anterior'), '+ ' . $e2($c['tic_zant'])], [t('Efectiu'), '+ ' . $e2($ef)]];
    if ((float)($c['tic_cre'] ?? 0) != 0) $cap[] = [t('Crèdit'), $e2($c['tic_cre'])];
    if ((float)($c['tic_por'] ?? 0) != 0) $cap[] = [t('A compte'), $e2($c['tic_por'])];
    $ls = [];
    try {
        $tips = []; foreach (q('SELECT g_cod, MAX(g_des) d FROM t41tip WHERE tienda = ? GROUP BY g_cod', [$id[0]]) as $tp) $tips[(int)$tp['g_cod']] = trim((string)$tp['d']);
        foreach (q('SELECT g_hor, g_cod, g_des, g_nom, g_nomj, g_tip, COALESCE(g_imp, 0) i FROM t42mov WHERE tienda = ? AND `any` = ? AND g_numz = ? ORDER BY g_fec, g_hor, g_doc', $id) as $x) {
            $sg = (int)$x['g_tip'] === 0 ? '+' : ((int)$x['g_tip'] === 1 ? '−' : '');
            $nm = ($tips[(int)$x['g_cod']] ?? '') ?: trim((string)$x['g_des']); $ds = trim((string)$x['g_nom']);
            $ls[] = [substr(trim((string)$x['g_hor']), 0, 5), $nm . ($ds !== '' && $ds !== $nm ? ' · ' . $ds : ''), trim((string)$x['g_nomj']), $sg, $e2($x['i'])];
        }
    } catch (Throwable $x) { error_log('recollides moviments: ' . $x->getMessage()); }
    $peu = [[t('TOTAL caixa'), $e2($c['tot_cai'])], [t('Sortida (recollit)'), $e2($c['tic_sal'])]];
    if ((float)($c['tic_can'] ?? 0) != 0) {
        $q = (float)$c['tic_cua'];
        $peu[] = [t('Saldo'), $e2($c['tot_sal'])]; $peu[] = [t('Canvi'), $e2($c['tic_can'])];
        $peu[] = [abs($q) < 0.005 ? t('Quadrament') : t($q > 0 ? 'DESQUADRAMENT NEGATIU' : 'DESQUADRAMENT POSITIU'), abs($q) < 0.005 ? t('quadra') . ' ✔' : $e2(abs($q))];
    }
    $txt = trim((string)($c['tic_des'] ?? ''));
    $mon = [];
    foreach (RC_NOM as $k => $nm) { $s = (int)round((float)($c['em_' . $k] ?? 0)); $q2 = (int)round((float)($c['em_' . $k . 'c'] ?? 0)); if ($s || $q2) $mon[] = [$nm, $s ?: '', $q2 ?: '']; }
    return ['cap' => $cap, 'ls' => $ls, 'peu' => $peu, 'txt' => $txt, 'mon' => $mon];
}
/** 2.771 (14/12/2026, l'usuari: «en tesorería tiene de salir el mismo ticket que sale en Z cuando cerramos, con las monedas y totales»):
 *  la Z com la imprimeix la Caixa en tancar (tpvweb/cerrar.php ?hecho): SORTIDA i CANVI per moneda/bitllet, saldo, retirat, canvi i quadrament. */
// l'usuari (2.771): «en tesorería: tienda, monedas sí o no, movimientos sí o no, total Z»
function rc_zticket(array $c, string $botiga, string $caixera, bool $mon = true, bool $mov = false): string {
    $e2 = fn($x) => number_format((float)$x, 2, ',', '.');
    $z = (int)$c['num_z'];
    $h = '<h2 class="c">CIERRE DE CAJA · Z ' . $z . '</h2><p class="c"><b>' . h($botiga) . '</b><br>' . h(trim(date('d/m/Y', strtotime((string)$c['num_fec'])) . ' ' . trim((string)$c['num_hor']) . ($caixera !== '' ? ' · ' . $caixera : ''), ' ·')) . '</p>';
    $h .= '<table class="r"><tr class="t"><td>TOTAL Z (ventas)</td><td class="n">' . $e2($c['tic_tot'] ?? 0) . '</td></tr><tr><td>Tickets</td><td class="n">' . (int)($c['num_tic'] ?? 0) . '</td></tr>' . rc_zcaixa($c, false) . '</table>';
    foreach (['' => 'SALIDA (lo que se retira)', 'c' => 'CAMBIO (lo que queda)'] as $suf => $tit) {
        $tt = 0.0; $f = '';
        foreach (RC_DEN as $k => $v) { $q = (int)round((float)($c['em_' . $k . $suf] ?? 0)); if ($q <= 0) continue; $tt += $q * $v; if (!$mon) continue;
            $f .= '<tr><td>' . RC_NOM[$k] . '</td><td class="n">' . $q . '</td><td class="n">' . $e2($q * $v) . '</td></tr>'; }
        $h .= '<h3>' . $tit . '</h3><table>' . ($f ?: ($mon ? '<tr><td colspan="3">(nada)</td></tr>' : '')) . '<tr class="t"><td>TOTAL</td><td></td><td class="n">' . $e2($tt) . '</td></tr></table>';
    }
    $cu = round((float)($c['tic_cua'] ?? 0), 2);
    $cuT = (float)($c['tic_can'] ?? 0) == 0.0 ? 'SIN CAMBIO: EL SALDO PASA A LA PROXIMA Z' : ($cu == 0.0 ? 'CUADRA' : ($cu < 0 ? 'SOBRAN ' . $e2(-$cu) : 'FALTAN ' . $e2($cu)));
    $h .= '<table class="r"><tr><td>Saldo de caja</td><td class="n">' . $e2($c['tot_cai']) . '</td></tr><tr><td>Retirado</td><td class="n">' . $e2($c['tic_sal']) . '</td></tr><tr><td>Queda de cambio</td><td class="n">' . $e2($c['tic_can']) . '</td></tr></table><h3 class="c">' . h($cuT) . '</h3>';
    $mot = ''; try { $mot = trim((string)(q1('SELECT motiu FROM tpw_zmotiu WHERE tienda = ? AND num_z = ?', [(int)$c['tienda'], (int)($c['any'] ?? 0) >= 2027 ? (int)$c['any'] * 100000 + $z : $z])['motiu'] ?? '')); } catch (Throwable $e) {}
    if ($mot !== '') $h .= '<p><b>Motivo:</b> ' . h($mot) . '</p>';
    if ($mov) {   // com la Z de la Caixa amb «Tots els moviments a la Z»: agrupats per tipus, amb el total de cada un
        $hm = ''; $gr = null; $sm = 0.0;
        $tanca = function () use (&$gr, &$sm, &$hm, $e2) { if ($gr !== null) $hm .= '<tr class="t"><td>Total ' . h($gr) . '</td><td class="n">' . $e2($sm) . '</td></tr>'; };
        try {
            foreach (q('SELECT g_des, g_nom, g_nomc, COALESCE(g_imp, 0) g_imp FROM t42mov WHERE tienda = ? AND `any` = ? AND g_numz = ? ORDER BY g_des, g_fec, g_hor', [(int)$c['tienda'], (int)$c['any'], $z]) as $m) {
                $d = trim((string)$m['g_des']); if ($d !== $gr) { $tanca(); $gr = $d; $sm = 0.0; $hm .= '<tr><td colspan="2"><b>' . h($d) . '</b></td></tr>'; }
                $sm += (float)$m['g_imp']; $nm = trim((string)($m['g_nomc'] ?? '')) !== '' ? $m['g_nomc'] : $m['g_nom'];
                $hm .= '<tr><td>' . h(trim((string)$nm)) . '</td><td class="n">' . $e2($m['g_imp']) . '</td></tr>';
            }
        } catch (Throwable $e) { error_log('recollides zticket mov: ' . $e->getMessage()); }
        $tanca();
        $h .= '<h3>MOVIMIENTOS</h3><table>' . ($hm ?: '<tr><td>(ninguno)</td></tr>') . '</table>';
    }
    return $h;
}
/** 2.772 (l'usuari: «en la oficina los listados son por impresora A4, en este caso Brother»): la mateixa Z com a llistat A4
 *  (llistat_sortida: vista prèvia, impressora de l'Oficina, e-mail, Guardar com). Files de 3 columnes. */
function rc_zfiles(array $c, bool $mon, bool $mov): array {
    $e2 = fn($x) => number_format((float)$x, 2, ',', '.'); $z = (int)$c['num_z']; $f = [];
    $f[] = '<tr class="ltot"><td>TOTAL Z (ventas)</td><td></td><td class="n">' . $e2($c['tic_tot'] ?? 0) . '</td></tr>';
    $f[] = '<tr><td>Tickets</td><td></td><td class="n">' . (int)($c['num_tic'] ?? 0) . '</td></tr>';
    $f[] = rc_zcaixa($c, true);
    foreach (['' => 'SALIDA (lo que se retira)', 'c' => 'CAMBIO (lo que queda)'] as $suf => $tit) {
        $f[] = '<tr class="lgrup"><td colspan="3">' . $tit . '</td></tr>'; $tt = 0.0; $hi = false;
        foreach (RC_DEN as $k => $v) { $q = (int)round((float)($c['em_' . $k . $suf] ?? 0)); if ($q <= 0) continue; $tt += $q * $v; $hi = true; if (!$mon) continue;
            $f[] = '<tr><td>' . RC_NOM[$k] . '</td><td class="n">' . $q . '</td><td class="n">' . $e2($q * $v) . '</td></tr>'; }
        if (!$hi && $mon) $f[] = '<tr><td colspan="3">(nada)</td></tr>';
        $f[] = '<tr class="lsub"><td>TOTAL</td><td></td><td class="n">' . $e2($tt) . '</td></tr>';
    }
    $cu = round((float)($c['tic_cua'] ?? 0), 2);
    $cuT = (float)($c['tic_can'] ?? 0) == 0.0 ? 'SIN CAMBIO: EL SALDO PASA A LA PROXIMA Z' : ($cu == 0.0 ? 'CUADRA' : ($cu < 0 ? 'SOBRAN ' . $e2(-$cu) : 'FALTAN ' . $e2($cu)));
    $f[] = '<tr class="lgrup"><td colspan="3">CAJA</td></tr>';
    $f[] = '<tr><td>Saldo de caja</td><td></td><td class="n">' . $e2($c['tot_cai']) . '</td></tr>';
    $f[] = '<tr><td>Retirado</td><td></td><td class="n">' . $e2($c['tic_sal']) . '</td></tr>';
    $f[] = '<tr><td>Queda de cambio</td><td></td><td class="n">' . $e2($c['tic_can']) . '</td></tr>';
    $f[] = '<tr class="ltot"><td colspan="3">' . h($cuT) . '</td></tr>';
    $mot = ''; try { $mot = trim((string)(q1('SELECT motiu FROM tpw_zmotiu WHERE tienda = ? AND num_z = ?', [(int)$c['tienda'], (int)($c['any'] ?? 0) >= 2027 ? (int)$c['any'] * 100000 + $z : $z])['motiu'] ?? '')); } catch (Throwable $e) {}
    if ($mot !== '') $f[] = '<tr><td colspan="3"><b>Motivo:</b> ' . h($mot) . '</td></tr>';
    if ($mov) {
        $f[] = '<tr class="lgrup"><td colspan="3">MOVIMIENTOS</td></tr>'; $gr = null; $sm = 0.0; $n = 0;
        $tanca = function () use (&$gr, &$sm, &$f, $e2) { if ($gr !== null) $f[] = '<tr class="lsub"><td colspan="2">Total ' . h($gr) . '</td><td class="n">' . $e2($sm) . '</td></tr>'; };
        try {
            foreach (q('SELECT g_des, g_nom, g_nomc, COALESCE(g_imp, 0) g_imp FROM t42mov WHERE tienda = ? AND `any` = ? AND g_numz = ? ORDER BY g_des, g_fec, g_hor', [(int)$c['tienda'], (int)$c['any'], $z]) as $m) {
                $d = trim((string)$m['g_des']); if ($d !== $gr) { $tanca(); $gr = $d; $sm = 0.0; $f[] = '<tr class="lgrup"><td colspan="3" style="padding-left:6mm">' . h($d) . '</td></tr>'; }
                $sm += (float)$m['g_imp']; $n++; $nm = trim((string)($m['g_nomc'] ?? '')) !== '' ? $m['g_nomc'] : $m['g_nom'];
                $f[] = '<tr><td colspan="2">' . h(trim((string)$nm)) . '</td><td class="n">' . $e2($m['g_imp']) . '</td></tr>';
            }
        } catch (Throwable $e) { error_log('recollides zfiles mov: ' . $e->getMessage()); }
        $tanca();
        if (!$n) $f[] = '<tr><td colspan="3">(ninguno)</td></tr>';
    }
    return $f;
}
/** 2.921 (22/12/2026, l'usuari: «el informe de tesorería ha de enseñar todo lo que se ha hecho en la tienda»): saldo anterior, efectiu, crèdit i a compte */
function rc_zcaixa(array $c, bool $a4): string {
    $e2 = fn($x) => number_format((float)$x, 2, ',', '.'); $o = '';
    $rs = [['Saldo anterior', $c['tic_zant'] ?? 0, true], ['Efectivo', $c['tic_efe'] ?? null, true], ['Crédito (fiado)', $c['tic_cre'] ?? 0, false], ['A cuenta', $c['tic_por'] ?? 0, false]];
    foreach ($rs as [$n, $v, $sempre]) { if ($v === null || (!$sempre && (float)$v == 0.0)) continue;
        $o .= '<tr><td>' . $n . '</td>' . ($a4 ? '<td></td>' : '') . '<td class="n">' . $e2($v) . '</td></tr>'; }
    return $o;
}
function rc_conf(string $k): string { try { return (string)(q1('SELECT v FROM tres_conf WHERE k = ?', [$k])['v'] ?? ''); } catch (Throwable $e) { return ''; } }
function rc_z(int $tie, int $any, int $z): ?array { return q1('SELECT * FROM t24cie WHERE tienda = ? AND `any` = ? AND num_z = ? AND num_fec IS NOT NULL LIMIT 1', [$tie, $any, $z]); }
function rc_botiga(int $tie): array { try { return q1('SELECT em_nom, em_cta, em_cai FROM t49ten WHERE em_cod = ? LIMIT 1', [$tie]) ?: []; } catch (Throwable $e) { return []; } }
/** El que la botiga va treure (SORTIDA) per moneda/bitllet: [den => unitats] i el total. */
function rc_sortida(array $c): array {
    $u = []; foreach (RC_DEN as $k => $v) $u[$k] = (int)round((float)($c['em_' . $k] ?? 0));
    return ['u' => $u, 'total' => round((float)($c['tic_sal'] ?? 0), 2)];
}

if ($api) {
    csrf_check();
    try {
        rc_taules();
        $tie = (int)($_POST['tie'] ?? 0); $any = (int)($_POST['any'] ?? 0); $z = (int)($_POST['z'] ?? 0);
        $c = rc_z($tie, $any, $z); if (!$c) throw new RuntimeException(t('Aquesta Z no està tancada.'));
        $ja = q1('SELECT * FROM tres_rec WHERE tienda = ? AND `any` = ? AND num_z = ?', [$tie, $any, $z]);
        $a = (string)($_POST['a'] ?? '');
        // Acceptar: el que es va treure a la botiga (fins ara no es veia: es compta a cegues)
        if ($a === 'comparar') json_out(['ok' => 1] + rc_sortida($c));
        if ($a === 'moviments') json_out(['ok' => 1] + rc_moviments($c));
        if ($a === 'zticket') {   // 2.771
            $bo = rc_botiga($tie); $cai = ''; try { $cai = trim((string)(q1('SELECT g_des FROM trabajo WHERE g_cod = ?', [(int)$c['num_cai']])['g_des'] ?? '')); } catch (Throwable $e) {}
            json_out(['ok' => 1, 'html' => rc_zticket($c, $tie . ' · ' . (trim((string)($bo['em_nom'] ?? '')) ?: (t('Botiga') . ' ' . $tie)), $cai, ($_POST['mon'] ?? '1') !== '0', ($_POST['mov'] ?? '1') === '1')]);
        }
        if ($a === 'desar') {
            if ($ja) throw new RuntimeException(t('Aquesta Z ja està recollida.'));
            $u = []; $tot = 0.0;
            foreach (RC_DEN as $k => $v) { $n = max(0, min(100000, (int)($_POST['d' . $k] ?? 0))); $u[$k] = $n; $tot += $n * $v; }
            $tot = round($tot, 2); if ($tot <= 0) throw new RuntimeException(t('No has comptat res.'));
            $bo = rc_sortida($c)['total']; $dif = round($tot - $bo, 2);
            $fec = (string)($_POST['fec'] ?? ''); $deu = preg_replace('/\D/', '', (string)($_POST['deu'] ?? '')); $hav = preg_replace('/\D/', '', (string)($_POST['hav'] ?? ''));
            $des = mb_substr(trim((string)($_POST['des'] ?? '')), 0, 30);
            $any2 = any_actual();
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException(t('Falta la data de l\'assentament.'));
            if ((int)substr($fec, 0, 4) !== $any2) throw new RuntimeException(sprintf(t('La data ha de ser de l\'exercici %s.'), $any2));
            foreach ([$deu => 'Deure', $hav => 'Haver'] as $cta => $nm) {
                if ($cta === '') throw new RuntimeException(sprintf(t('Falta la subcompta del %s.'), t($nm)));
                if (!q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any2, $cta])) throw new RuntimeException(sprintf(t('la subcompta %s no existeix.'), $cta));
            }
            if ($deu === $hav) throw new RuntimeException(t('El Deure i l\'Haver no poden ser la mateixa subcompta.'));
            $e = ficha_empresa() ?? [];
            if (!empty($e['g_fec']) && $fec <= (string)$e['g_fec']) throw new RuntimeException(t('període tancat.'));
            if ($des === '') $des = mb_substr('RECOLLIDA Z ' . $z, 0, 30);
            $nota = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($_POST['nota'] ?? ''))), 0, 250);
            if ($dif != 0.0 && $nota === '') throw new RuntimeException(t('Hi ha diferència: escriu què ha passat.'));
            $pdo = db(); $pdo->beginTransaction();
            try {
                $num = (int)(q1("SELECT COALESCE(MAX(lin_doc), 0) + 1 m FROM diario WHERE `any` = ? AND lin_ser = 'A' FOR UPDATE", [$any2])['m'] ?? 1);
                $k = 'A' . $num; $mes = (int)substr($fec, 5, 2);
                // ingrés: línia 1 on entren els diners (Deure), línia 2 la caixa de la botiga (Haver)
                foreach ([[$deu, $tot, 0, $hav], [$hav, 0, $tot, $deu]] as $n => [$cta, $d, $h, $par])
                    ex('INSERT INTO diario (`any`, lin_clave, lin_num, lin_doc, lin_ser, lin_fec, lin_cta, lin_des, lin_deb, lin_hab, lin_par, lin_tip, lin_pro, lin_dep, lin_sec, lin_gru, lin_cen, lin_sal)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,1,1,1,1,?,1,0)', [$any2, $k, $n + 1, $num, 'A', $fec, $cta, $des, $d, $h, $par, $mes]);
                ex('INSERT INTO tres_rec (tienda, `any`, num_z, data, usuari, comptat, total, botiga, dif, diari_any, diari_doc, nota) VALUES (?,?,?,NOW(),?,?,?,?,?,?,?,?)',
                   [$tie, $any, $z, mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40), json_encode($u), $tot, $bo, $dif, $any2, $num, $nota !== '' ? $nota : null]);
                ex('REPLACE INTO tres_conf (k, v) VALUES (?, ?)', ['cta_deure', $deu]);   // es recorda per a la propera
                $pdo->commit();
            } catch (Throwable $x) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $x; }
            registre('recollida_z', 'botiga ' . $tie . ' · Z ' . $z . ' · ' . number_format($tot, 2, ',', '.') . ' € · assentament ' . $num . ($dif != 0.0 ? ' · diferència ' . number_format($dif, 2, ',', '.') : '') . ($nota !== '' ? ' · ' . $nota : ''));
            json_out(['ok' => 1, 'doc' => $num]);
        }
        // 2.474: desfer la recollida (llave maestra: erp.js la demana i csrf_check la comprova): s'esborra l'assentament i la Z torna a pendent
        if ($a === 'esborrar') {
            if (!$ja) throw new RuntimeException(t('Aquesta Z no està recollida.'));
            $da = (int)$ja['diari_any']; $dd = (int)$ja['diari_doc'];
            $fe = (string)(q1("SELECT MIN(lin_fec) f FROM diario WHERE `any` = ? AND lin_ser = 'A' AND lin_doc = ?", [$da, $dd])['f'] ?? '');
            $e = ficha_empresa() ?? [];
            if ($fe !== '' && !empty($e['g_fec']) && substr($fe, 0, 10) <= (string)$e['g_fec']) throw new RuntimeException(t('període tancat.'));
            $pdo = db(); $pdo->beginTransaction();
            try {
                if ($dd > 0) ex("DELETE FROM diario WHERE `any` = ? AND lin_ser = 'A' AND lin_doc = ?", [$da, $dd]);
                ex('DELETE FROM tres_rec WHERE tienda = ? AND `any` = ? AND num_z = ?', [$tie, $any, $z]);
                $pdo->commit();
            } catch (Throwable $x) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $x; }
            registre('recollida_z_desfeta', 'botiga ' . $tie . ' · Z ' . $z . ' · assentament ' . $dd . ' esborrat');
            json_out(['ok' => 1]);
        }
        throw new RuntimeException(t('Acció desconeguda.'));
    } catch (Throwable $e) { error_log('erpweb recollides: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400); }
}

// 2.772: ?zimp=botiga|any|z (&mon=0/1 &mov=0/1) → la Z com a llistat A4 de l'Oficina
if (preg_match('/^(\d+)\|(\d+)\|(\d+)$/', (string)($_GET['zimp'] ?? ''), $m)) {
    require __DIR__ . '/inc/llistat.php';
    [$tie, $any, $z] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    $c = null; try { $c = rc_z($tie, $any, $z); } catch (Throwable $e) { error_log('recollides zimp: ' . $e->getMessage()); }
    $titol = t('Tancament de caixa') . ' · Z ' . $z;
    if (!$c) { llistat_sortida(['<div class="lfull"><p>' . h(t('Aquesta Z no està tancada.')) . '</p></div>'], $titol); exit; }
    $bo = rc_botiga($tie); $nomB = $tie . ' · ' . (trim((string)($bo['em_nom'] ?? '')) ?: (t('Botiga') . ' ' . $tie));
    $cai = ''; try { $cai = trim((string)(q1('SELECT g_des FROM trabajo WHERE g_cod = ?', [(int)$c['num_cai']])['g_des'] ?? '')); } catch (Throwable $e) {}
    $sub = date('d/m/Y', strtotime((string)$c['num_fec'])) . ' ' . substr(trim((string)$c['num_hor']), 0, 5) . ($cai !== '' ? ' · ' . $cai : '');
    $cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($sub) . '</span></div>'
        . '<div class="lemp"><b>' . h((string)(ficha_empresa()['em_nom'] ?? '')) . '</b><span>' . h(t('Botiga')) . ': <b>' . h($nomB) . '</b></span></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div>'
        . '<table class="ll zl"><colgroup><col style="width:80mm"><col style="width:20mm"><col style="width:30mm"></colgroup><tbody>';
    $pagines = llistat_pagines($cap, rc_zfiles($c, ($_GET['mon'] ?? '1') !== '0', ($_GET['mov'] ?? '1') === '1'), 58);
    llistat_sortida($pagines, $titol, '.ll.zl{width:130mm}.ll.zl td{height:4.2mm}');
    exit;
}
$err = '';
try { rc_taules(); } catch (Throwable $e) { $err = motivo_bd($e); }
$bots = [];
try { foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $bots[(int)$r['em_cod']] = trim((string)$r['em_nom']); } catch (Throwable $e) {}

// ================= PANTALLA DE RECOMPTE (com la recollida de la caixa) =================
if (preg_match('/^(\d+)\|(\d+)\|(\d+)$/', (string)($_GET['k'] ?? ''), $m)) {
    [$tie, $any, $z] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    $c = null; $ja = null;
    try { $c = rc_z($tie, $any, $z); $ja = q1('SELECT * FROM tres_rec WHERE tienda = ? AND `any` = ? AND num_z = ?', [$tie, $any, $z]); } catch (Throwable $e) { $err = motivo_bd($e); }
    $bo = rc_botiga($tie); $nomB = $tie . ' ' . (($bo['em_nom'] ?? '') ?: ($bots[$tie] ?? ''));
    $cai = ''; try { if ($c) $cai = trim((string)(q1('SELECT g_des FROM trabajo WHERE g_cod = ?', [(int)$c['num_cai']])['g_des'] ?? '')); } catch (Throwable $e) {}
    head('Tresoreria');
    finestra('Tresoreria', 'tresoreria', [['exit', 'Sortir', 'href:recollides.php']], $err ? '<span class="err">' . h($err) . '</span>' : '');
    if (!$c) { echo '<p class="err">' . h(t('Aquesta Z no està tancada.')) . '</p>'; finestra_fi(); foot(); exit; }
    $desc = trim((string)($bo['em_cai'] ?? '')); $desc = mb_substr(($desc !== '' ? $desc : 'RECOLLIDA') . ' Z ' . $z, 0, 30);
    $comptat = $ja ? (json_decode((string)$ja['comptat'], true) ?: []) : [];
?>
<div class="rc" id="rc" data-tie="<?= $tie ?>" data-any="<?= $any ?>" data-z="<?= $z ?>"<?= $ja ? ' data-ja="1"' : '' ?>>
 <div class="rccap"><b><?= h(t('Recollida')) ?> · <?= h($nomB) ?> · Z <?= $z ?></b>
  <span><?= h(t('Tancada')) ?> <?= h(date('d/m/Y', strtotime((string)$c['num_fec']))) ?> <?= h(substr(trim((string)$c['num_hor']), 0, 5)) ?><?= $cai !== '' ? ' · ' . h($cai) : '' ?></span>
  <?php if ($ja): ?><span class="rcja">✔ <?= h(t('Recollida')) ?> <?= h(date('d/m/Y H:i', strtotime((string)$ja['data']))) ?> · <?= h(t('Assentament')) ?> <?= (int)$ja['diari_doc'] ?><?= (float)$ja['dif'] != 0.0 ? ' · ' . h(t('Diferència')) . ' ' . number_format((float)$ja['dif'], 2, ',', '.') : '' ?></span>
  <?php if (trim((string)($ja['nota'] ?? '')) !== ''): ?><span class="rcnota">📝 <?= h((string)$ja['nota']) ?></span><?php endif; ?>
  <button type="button" class="boto" id="rcdesf">↩ <?= h(t('Desfer la recollida')) ?></button><?php endif; ?>
  <button type="button" class="boto rcmovb">🔎 <?= h(t('Veure moviments')) ?></button> <button type="button" class="boto" id="rczb">🧾 <?= h(t('Veure la Z')) ?></button></div>
 <div class="rcgrid">
  <div class="rcp"><div class="rct"><?= h(t('BOSSETA')) ?></div><div class="rcs"><?= h(t('EL QUE HI HA A LA BOSSETA')) ?></div>
   <table id="rctau"><thead><tr><th><?= h(t('MONEDA')) ?></th><th><?= h(t('QUANT.')) ?></th><th class="n"><?= h(t('IMPORT')) ?></th><th class="bo"><?= h(t('BOTIGA')) ?></th></tr></thead><tbody>
   <?php foreach (RC_DEN as $k => $v) echo '<tr data-k="' . $k . '" data-v="' . $v . '"><td>' . RC_NOM[$k] . '</td><td><input class="rcq" inputmode="numeric" autocomplete="off" value="' . ((int)($comptat[$k] ?? 0) ?: '') . '"' . ($ja ? ' readonly' : '') . '></td><td class="n i"></td><td class="bo"></td></tr>'; ?>
   </tbody><tfoot><tr><td><?= h(t('TOTAL')) ?></td><td></td><td class="n" id="rctot">0.00</td><td class="bo" id="rcbot"></td></tr></tfoot></table></div>
  <div class="rcm">
   <div class="rcmon"><?php foreach (['01', '02', '05', '10', '20', '50', 'e1', 'e2'] as $k) {
       $cls = in_array($k, ['01', '02', '05'], true) ? 'cu' : (in_array($k, ['10', '20', '50'], true) ? 'au' : $k);
       echo '<button type="button" class="mo" data-k="' . $k . '"' . ($ja ? ' disabled' : '') . '><span class="' . $cls . '">' . (RC_DEN[$k] < 1 ? (int)round(RC_DEN[$k] * 100) . '<small>cent</small>' : (int)RC_DEN[$k] . '<small>euro</small>') . '</span></button>'; } ?></div>
   <div class="rcbil"><?php foreach (['e5', 'e10', 'e20', 'e50', 'e100', 'e200'] as $k) echo '<button type="button" class="bi" data-k="' . $k . '"' . ($ja ? ' disabled' : '') . '><span class="b' . (int)RC_DEN[$k] . '"><b>' . (int)RC_DEN[$k] . '</b><small>EURO</small></span></button>'; ?></div>
   <div class="rcvis" id="rcvis"></div>
   <div class="rcbot"><div class="rck"><?php foreach (['7', '8', '9', '4', '5', '6', '1', '2', '3', '0'] as $n) echo '<button type="button" data-t="' . $n . '"' . ($ja ? ' disabled' : '') . '>' . $n . '</button>'; ?><button type="button" data-t="del" class="del"<?= $ja ? ' disabled' : '' ?>>🗑️</button></div>
    <div class="rcb"><button type="button" id="rcok"<?= $ja ? ' disabled' : '' ?>><span class="ok">✔</span><?= h(t('ACCEPTAR')) ?></button><button type="button" id="rcno"><span class="ko">✖</span><?= h(t('CANCEL·LAR')) ?></button></div></div>
   <p class="mut rcaj"><?= h(t('Toca la moneda o el bitllet: cada toc és una unitat (o escriu la quantitat i toca-la). També pots escriure a la columna Quant. (Intro baixa).')) ?></p>
   <!-- 2.475 (l'usuari: «que surti bé en una pantalla damunt de les monedes; si has de tornar a comptar, menú anterior») -->
   <div class="rcres" id="rcres" hidden>
    <div class="rcmsg" id="rcmsg"></div>
    <div class="rcast"><?= h(t('Assentament d\'ingrés')) ?></div>
    <div class="rcform">
     <label><span><?= h(t('Data')) ?></span><input type="date" id="rcfec" value="<?= h(date('Y-m-d')) ?>"></label>
     <label><span><?= h(t('Import')) ?></span><input id="rcimp" readonly tabindex="-1" class="n"></label>
     <label class="ple"><span><?= h(t('Descripció')) ?></span><input id="rcdes" maxlength="30" value="<?= h($desc) ?>"></label>
     <label><span><?= h(t('Deure (on entren)')) ?></span><input id="rcdeu" value="<?= h(rc_conf('cta_deure')) ?>" inputmode="numeric" maxlength="9" data-cerca="subctes" data-cerca-titol="<?= h(t('Cercar subcompta')) ?> (F2)"></label>
     <label><span><?= h(t('Haver (caixa de la botiga)')) ?></span><input id="rchav" value="<?= h((string)($bo['em_cta'] ?? '')) ?>" inputmode="numeric" maxlength="9" data-cerca="subctes" data-cerca-titol="<?= h(t('Cercar subcompta')) ?> (F2)"></label>
     <label class="ple" id="rcnotal" hidden><span><?= h(t('Què ha passat? (obligatori si hi ha diferència)')) ?></span><textarea id="rcnota" maxlength="250" rows="2"></textarea></label>
    </div>
    <p class="err" id="rcerr" role="alert"></p>
    <div class="rcbots"><button type="button" id="rcrev"><span class="ko">⬅</span><?= h(t('Tornar a comptar')) ?></button><button type="button" class="rcmovb"><span>🔎</span><?= h(t('Veure moviments')) ?></button><button type="button" id="rcdesa"><span class="ok">✔</span><b id="rcdesat"><?= h(t('Fer l\'assentament i marcar la Z recollida')) ?></b></button></div>
   </div>
  </div>
 </div>
</div>
<style>
.rc{user-select:none;-webkit-user-select:none}.rccap{display:flex;flex-wrap:wrap;gap:6px 18px;align-items:baseline;margin:0 0 8px;color:#000}.rccap b{font-size:17px}.rcja{color:#1b5e20;font-weight:700}
.rcgrid{display:grid;grid-template-columns:minmax(300px,1fr) 1.5fr;gap:12px;max-width:1150px}
.rcp{background:#0000f5;color:#ffe600;padding:8px 12px;border-radius:4px}.rct{font:900 28px Arial,sans-serif;color:#fff}.rcs{font:700 12px Arial,sans-serif;color:#fff;margin:2px 0 8px}
.rcp table{width:100%;border-collapse:collapse;font:700 19px Arial,sans-serif}.rcp th{font-size:12px;color:#fff;text-align:left;border-bottom:2px solid #fff;padding:2px}
.rcp td{padding:2px 4px;border-bottom:1px solid rgba(255,255,255,.5);white-space:nowrap}.rcp td:first-child{text-align:right;padding-right:10px}.rcp .n{text-align:right}
.rcp input.rcq{width:6ch;font:700 18px Arial,sans-serif;text-align:right;border:1px solid #888;background:#fff;color:#000;padding:1px 4px}
.rcp .bo{display:none;text-align:right}.rc.fet .rcp .bo{display:table-cell}
.rcp tr.igual td{background:#2e9d3a;color:#fff}.rcp tr.difer td{background:#c62828;color:#fff}
.rcp tfoot td{border:0;padding-top:8px;font-size:22px;color:#fff}.rcp tfoot tr.igual td{background:#2e9d3a}.rcp tfoot tr.difer td{background:#c62828}
.rcm button{cursor:pointer;font-family:Arial,sans-serif}.rcm button:disabled{cursor:default;opacity:.5}
.rcmon{display:grid;grid-template-columns:repeat(4,1fr);border:1px solid #bbb;background:#f0f0f0}
.mo{height:76px;background:#f0f0f0;border:1px solid #ccc;display:grid;place-items:center;padding:0}
.mo span{width:62px;aspect-ratio:1;border-radius:50%;display:grid;place-content:center;font:900 22px Georgia,serif;line-height:.9;box-shadow:inset 0 0 0 3px rgba(0,0,0,.18),2px 3px 4px rgba(0,0,0,.35)}
.mo small{font:700 10px Arial,sans-serif}.mo .cu{background:radial-gradient(circle at 35% 30%,#f2b48d,#b8643a 70%);color:#6d2d10}.mo .au{background:radial-gradient(circle at 35% 30%,#fbe9a0,#c9a227 70%);color:#7a5a00}
.mo .e1{background:radial-gradient(circle,#e7e7e7 0 56%,#d8b546 57%);color:#555}.mo .e2{background:radial-gradient(circle,#d8b546 0 56%,#e2e2e2 57%);color:#555}
.rcbil{display:grid;grid-template-columns:repeat(3,1fr);border:1px solid #bbb;background:#f0f0f0;margin-top:4px}
.bi{height:72px;background:#f0f0f0;border:1px solid #ccc;padding:6px}.bi span{display:flex;flex-direction:column;justify-content:space-between;height:100%;border-radius:3px;padding:3px 8px;box-shadow:1px 2px 3px rgba(0,0,0,.3);color:#333}
.bi b{align-self:flex-end;font:900 26px Arial,sans-serif;opacity:.85}.bi small{font:700 10px Arial,sans-serif;text-align:left}
.b5{background:linear-gradient(90deg,#c9c9c9,#eee 60%,#aaa)}.b10{background:linear-gradient(90deg,#f6b4a8,#fde6df 60%,#e45d4a)}.b20{background:linear-gradient(90deg,#9ec4ea,#e5f0fb 60%,#4d84c4)}
.b50{background:linear-gradient(90deg,#f6c08a,#fde8cc 60%,#ec8a2e)}.b100{background:linear-gradient(90deg,#9fd29c,#e3f4e1 60%,#3e9b47)}.b200{background:linear-gradient(90deg,#f1dd7a,#fbf4cf 60%,#d5ae2c)}
.rcvis{height:40px;margin:6px 0;background:#fff;border:1px solid #888;font:700 26px Arial,sans-serif;padding:2px 10px;color:#00c}
.rcbot{display:grid;grid-template-columns:1.2fr 1fr;gap:12px;align-items:start}.rck{display:grid;grid-template-columns:repeat(3,1fr);gap:3px;background:#ddd;padding:2px}
.rck button{height:56px;font:900 32px Arial,sans-serif;color:#1a3fbf;background:linear-gradient(#fdfdfd,#c9d3df);border:2px outset #ccc;border-radius:4px}.rck .del{grid-column:span 2;font-size:26px}
.rcb{display:grid;gap:10px}.rcb button{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;height:72px;background:linear-gradient(#fafafa,#e8e8e8);border:2px outset #ddd;font:700 15px Arial,sans-serif;color:#000}
.rcb span{font-size:28px;line-height:1}.ok{color:#2aa52a}.ko{color:#e01b1b}.rcaj{font-size:12px;margin:6px 0 0}
.rcm{position:relative}
.rcres{position:absolute;inset:0;z-index:5;background:#f4f4f4;border:2px solid #888;border-radius:6px;box-shadow:0 4px 14px rgba(0,0,0,.35);padding:14px 16px;overflow:auto;display:flex;flex-direction:column;gap:10px;color:#000}
.rcres[hidden]{display:none}
.rcmsg{font:700 22px Arial,sans-serif;padding:12px 14px;border-radius:6px}
.rcmsg.bo{background:#e8f5e9;border:2px solid #2e9d3a;color:#1b5e20}.rcmsg.mal{background:#fdecea;border:2px solid #c62828;color:#b3261e}
.rcast{font:900 18px Arial,sans-serif;border-bottom:2px solid #888;padding-bottom:2px}
.rcform{display:grid;grid-template-columns:1fr 1fr;gap:10px 16px}.rcform label{display:flex;flex-direction:column;gap:3px;font:700 14px Arial,sans-serif}.rcform .ple{grid-column:span 2}
.rcform input,.rcform textarea{font:700 20px Arial,sans-serif;padding:6px 8px;border:1px solid #888;background:#fff;color:#000;width:100%;box-sizing:border-box}.rcform input[readonly]{background:#e6e6e6}
.rcform textarea{font-size:17px;resize:vertical}.rcform label[hidden]{display:none}.rcform textarea.falta{border:2px solid #c62828;background:#fff5f5}
.rcnota{color:#000;font-style:italic}
dialog.rcmov{max-width:760px;width:94vw;padding:14px 16px;color:#000}.rcmov h3{margin:0 0 8px;font-size:18px}
.rcmov table{width:100%;border-collapse:collapse;font-size:15px;margin:6px 0}.rcmov td,.rcmov th{padding:3px 6px;border-bottom:1px solid #ddd;text-align:left}.rcmov .n{text-align:right;white-space:nowrap}
.rcmov .cap td:first-child,.rcmov .peu td:first-child{font-weight:700;width:45%}.rcmov .peu tr:first-child td{border-top:2px solid #000}.rcmov .des td{color:#b3261e;font-weight:700}
.rcmov .txt{background:#fff8e1;border:1px solid #e0c060;padding:6px 8px;margin:6px 0}.rcmov .botons{text-align:right;margin-top:10px}.rcmov .buit{color:#555;font-style:italic}
.rcres .err{margin:0}
dialog.rcz{width:min(420px,94vw);padding:12px 14px;color:#000}
.rcz .zimp{text-align:left;font:14px/1.35 "Courier New",monospace;color:#000;border:1px dashed #999;padding:10px}.rcz .zimp table{width:100%;border-collapse:collapse}.rcz .zimp td{padding:1px 0}
.rcz .zimp .n{text-align:right}.rcz .zimp tr.t td{font-weight:bold;border-top:1px solid #000}.rcz .zimp h2,.rcz .zimp h3{margin:8px 0 4px;font-size:15px}.rcz .zimp .c{text-align:center}.rcz .botons{text-align:right;margin-top:10px}
.rcbots{display:grid;grid-template-columns:1fr 1fr 1.6fr;gap:10px;margin-top:auto}
.rcbots button{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;min-height:76px;background:linear-gradient(#fafafa,#e8e8e8);border:2px outset #ddd;border-radius:4px;font:700 15px Arial,sans-serif;color:#000;cursor:pointer;padding:6px}
.rcbots span{font-size:28px;line-height:1}.rcbots button:disabled{opacity:.5;cursor:default}
@media(max-width:900px){.rcgrid{grid-template-columns:1fr}}
</style>
<script>
(function () {
  var rc = document.getElementById('rc'), csrf = <?= json_encode(csrf()) ?>, vis = document.getElementById('rcvis'), txt = '', comparat = null;
  var files = [].slice.call(document.querySelectorAll('#rctau tbody tr'));
  var T = { igual: <?= json_encode(t('PERFECTE! El total és igual al que es va recollir a la botiga.')) ?>, mes: <?= json_encode(t('Hi ha MÉS diners a la bosseta que a la botiga')) ?>,
            menys: <?= json_encode(t('Hi ha MENYS diners a la bosseta que a la botiga')) ?>, desaIg: <?= json_encode(t('Fer l\'assentament igualment i marcar la Z recollida')) ?>,
            fet: <?= json_encode(t('Fet: assentament %s i Z marcada com a recollida.')) ?>, res: <?= json_encode(t('No has comptat res.')) ?>,
            movs: <?= json_encode(t('Moviments de caixa')) ?>, hora: <?= json_encode(t('Hora')) ?>, mov: <?= json_encode(t('Moviment')) ?>, qui: <?= json_encode(t('Qui')) ?>,
            imp: <?= json_encode(t('Import')) ?>, cap: <?= json_encode(t('Cap moviment de caixa en aquesta Z.')) ?>, mon: <?= json_encode(t('Monedes i bitllets de la botiga')) ?>,
            sor: <?= json_encode(t('Recollit')) ?>, can: <?= json_encode(t('Canvi')) ?>, tanca: <?= json_encode(t('Tancar')) ?> };
  var e2 = function (x) { return (Math.round(x * 100) / 100).toFixed(2); };
  function n(tr) { return parseInt(tr.querySelector('.rcq').value, 10) || 0; }
  function pinta() {
    var t = 0;
    files.forEach(function (tr) { var i = Math.round(n(tr) * parseFloat(tr.dataset.v) * 100) / 100; tr.querySelector('.i').textContent = n(tr) ? e2(i) : ''; t += i; });
    document.getElementById('rctot').textContent = e2(t); return Math.round(t * 100) / 100;
  }
  function desfesComparacio() { if (!comparat) return; comparat = null; rc.classList.remove('fet'); document.getElementById('rcres').hidden = true;
    files.concat([document.querySelector('#rctau tfoot tr')]).forEach(function (tr) { tr.classList.remove('igual', 'difer'); }); }
  // monedes i bitllets: sense número escrit, cada toc és una unitat; amb número, aquella quantitat
  document.querySelectorAll('.mo,.bi').forEach(function (b) { b.addEventListener('click', function () {
    var tr = rc.querySelector('tr[data-k="' + b.dataset.k + '"]'), q = tr.querySelector('.rcq');
    q.value = txt === '' ? (n(tr) + 1) : (parseInt(txt, 10) || 0); vis.textContent = txt === '' ? '+1 · ' + tr.cells[0].textContent : ''; txt = '';
    desfesComparacio(); pinta();
  }); });
  document.querySelectorAll('.rck button').forEach(function (b) { b.addEventListener('click', function () {
    if (b.dataset.t === 'del') txt = ''; else if (txt.length < 5) txt = (txt === '0' ? '' : txt) + b.dataset.t; vis.textContent = txt;
  }); });
  files.forEach(function (tr, i) { var q = tr.querySelector('.rcq');
    q.addEventListener('input', function () { q.value = q.value.replace(/\D/g, '').slice(0, 5); desfesComparacio(); pinta(); });
    q.addEventListener('focus', function () { q.select(); });
    q.addEventListener('keydown', function (ev) { if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation(); var s = files[i + 1]; if (s) s.querySelector('.rcq').focus(); else document.getElementById('rcok').focus(); });
  });
  function post(d) { var fd = new FormData(); fd.append('csrf', csrf); fd.append('tie', rc.dataset.tie); fd.append('any', rc.dataset.any); fd.append('z', rc.dataset.z);
    Object.keys(d).forEach(function (k) { fd.append(k, d[k]); });
    return fetch('recollides.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json(); })
      .then(function (j) { if (j.error) throw new Error(j.error); return j; }); }
  // ACCEPTAR: es compara amb el que es va treure a la botiga; en verd el que concorda
  document.getElementById('rcok').addEventListener('click', function () {
    var tot = pinta(); if (!tot) { window.erpPregunta ? window.erpPregunta(T.res, true) : alert(T.res); return; }
    post({ a: 'comparar' }).then(function (j) {
      comparat = j; rc.classList.add('fet');
      var ambDesglos = Object.keys(j.u).some(function (k) { return j.u[k] > 0; });
      files.forEach(function (tr) { var b = j.u[tr.dataset.k] || 0; tr.querySelector('.bo').textContent = ambDesglos ? (b || '') : '';
        tr.classList.remove('igual', 'difer'); if (ambDesglos && (b || n(tr))) tr.classList.add(b === n(tr) ? 'igual' : 'difer'); });
      var dif = Math.round((tot - j.total) * 100) / 100, ft = document.querySelector('#rctau tfoot tr');
      document.getElementById('rcbot').textContent = e2(j.total); ft.classList.remove('igual', 'difer'); ft.classList.add(dif === 0 ? 'igual' : 'difer');
      var m = document.getElementById('rcmsg'); m.className = 'rcmsg ' + (dif === 0 ? 'bo' : 'mal');
      m.textContent = dif === 0 ? '✔ ' + T.igual : '✖ ' + (dif > 0 ? T.mes : T.menys) + ': ' + e2(Math.abs(dif)) + ' € (' + e2(tot) + ' / ' + e2(j.total) + ')';
      document.getElementById('rcimp').value = e2(tot);
      document.getElementById('rcnotal').hidden = dif === 0; document.getElementById('rcnota').classList.remove('falta');
      document.getElementById('rcdesat').textContent = dif === 0 ? <?= json_encode(t('Fer l\'assentament i marcar la Z recollida')) ?> : T.desaIg;
      document.getElementById('rcerr').textContent = ''; var rs = document.getElementById('rcres'); rs.hidden = false;
      try { rs.parentNode.scrollIntoView({ block: 'nearest' }); } catch (e) {}
      var d = document.getElementById('rcdeu'); (d.value ? document.getElementById('rcdesa') : d).focus();
    }).catch(function (e) { window.erpPregunta ? window.erpPregunta(e.message, true) : alert(e.message); });
  });
  document.getElementById('rcrev').addEventListener('click', function () { desfesComparacio(); var q = files[0].querySelector('.rcq'); q.focus(); });
  document.getElementById('rcno').addEventListener('click', function () { location = 'recollides.php'; });
  var desf = document.getElementById('rcdesf');
  if (desf) desf.addEventListener('click', function () {
    var avis = function (m) { return window.erpPregunta ? window.erpPregunta(m, true) : Promise.resolve(alert(m)); };
    (window.erpPregunta ? window.erpPregunta(<?= json_encode(t('Desfer la recollida? S\'esborrarà l\'assentament i la Z tornarà a estar pendent.')) ?>) : Promise.resolve(confirm(<?= json_encode(t('Desfer la recollida? S\'esborrarà l\'assentament i la Z tornarà a estar pendent.')) ?>)))
      .then(function (si) { if (!si) return;
        desf.disabled = true;
        post({ a: 'esborrar' }).then(function () { return avis(<?= json_encode(t('Recollida desfeta: la Z torna a estar pendent.')) ?>); })
          .then(function () { location.reload(); })
          .catch(function (e) { desf.disabled = false; avis(e.message); }); });
  });
  document.getElementById('rcdesa').addEventListener('click', function () {
    var nt = document.getElementById('rcnota');
    if (!document.getElementById('rcnotal').hidden && !nt.value.trim()) { nt.classList.add('falta'); document.getElementById('rcerr').textContent = <?= json_encode(t('Hi ha diferència: escriu què ha passat.')) ?>; nt.focus(); return; }
    var b = this, d = { a: 'desar', fec: document.getElementById('rcfec').value, deu: document.getElementById('rcdeu').value, hav: document.getElementById('rchav').value, des: document.getElementById('rcdes').value, nota: nt.value };
    files.forEach(function (tr) { d['d' + tr.dataset.k] = n(tr); });
    b.disabled = true; document.getElementById('rcerr').textContent = '';
    post(d).then(function (j) {
      var msg = T.fet.replace('%s', j.doc);
      (window.erpPregunta ? window.erpPregunta(msg, true) : Promise.resolve(alert(msg))).then(function () { location = 'recollides.php'; });
    }).catch(function (e) { document.getElementById('rcerr').textContent = e.message; b.disabled = false; });
  });
  document.getElementById('rcnota').addEventListener('input', function () { this.classList.remove('falta'); });
  // 2.475: Veure moviments de la Z (per trobar l'error)
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  // 2.771: la Z com surt impresa en tancar la caixa (monedes, totals i quadrament), amb IMPRIMIR
  // Monedes Sí/No i Moviments Sí/No (es recorden en aquest ordinador)
  var zop = function (k, d) { try { var v = localStorage.getItem('rcz2_' + k); return v === null ? d : v; } catch (e) { return d; } };
  document.getElementById('rczb').addEventListener('click', function () {
    post({ a: 'zticket', mon: zop('mon', '1'), mov: zop('mov', '1') }).then(function (j) {
      var dl = document.createElement('dialog'); dl.className = 'rcz';
      var sn = function (k, txt, d) { var v = zop(k, d); return '<label style="margin-right:14px;font-weight:700">' + txt + ' <select data-op="' + k + '" style="font-size:16px;color:#000"><option value="1"' + (v === '1' ? ' selected' : '') + '><?= h(t('Sí')) ?></option><option value="0"' + (v === '0' ? ' selected' : '') + '>No</option></select></label>'; };
      dl.innerHTML = '<div style="margin-bottom:8px">' + sn('mon', <?= json_encode(t('Monedes')) ?>, '1') + sn('mov', <?= json_encode(t('Moviments')) ?>, '1') + '</div><div class="zimp">' + j.html + '</div><div class="botons"><button type="button" class="boto" data-p="1">🖨️ <?= h(t('Imprimir')) ?></button> <button type="button" class="boto" data-x="1"><?= h(t('Tancar')) ?></button></div>';
      document.body.appendChild(dl);
      dl.querySelectorAll('select[data-op]').forEach(function (s) { s.addEventListener('change', function () {
        try { localStorage.setItem('rcz2_' + s.dataset.op, s.value); } catch (e) {}
        post({ a: 'zticket', mon: zop('mon', '1'), mov: zop('mov', '1') }).then(function (j2) { dl.querySelector('.zimp').innerHTML = j2.html; })
          .catch(function (e) { window.erpPregunta ? window.erpPregunta(e.message, true) : alert(e.message); });
      }); });
      var tanca = function () { dl.close(); dl.remove(); };
      dl.addEventListener('cancel', function (ev) { ev.preventDefault(); tanca(); });
      dl.addEventListener('keydown', function (ev) { ev.stopPropagation(); });
      dl.addEventListener('click', function (ev) {
        if (ev.target.closest('[data-x]')) { tanca(); return; }
        if (!ev.target.closest('[data-p]')) return;
        // 2.772: com els altres llistats de l'Oficina (A4, vista prèvia amb impressora, e-mail i Guardar com)
        window.open('recollides.php?zimp=' + encodeURIComponent(rc.dataset.tie + '|' + rc.dataset.any + '|' + rc.dataset.z) + '&mon=' + zop('mon', '1') + '&mov=' + zop('mov', '1'), '_blank');
      });
      dl.showModal();
    }).catch(function (e) { window.erpPregunta ? window.erpPregunta(e.message, true) : alert(e.message); });
  });
  document.querySelectorAll('.rcmovb').forEach(function (bt) { bt.addEventListener('click', function () {
    post({ a: 'moviments' }).then(function (j) {
      var fil = function (rs, cls) { return rs.map(function (r) { return '<tr' + (cls && cls(r) ? ' class="' + cls(r) + '"' : '') + '><td>' + esc(r[0]) + '</td><td class="n">' + esc(r[1]) + '</td></tr>'; }).join(''); };
      var h = '<h3>' + esc(document.querySelector('.rccap b').textContent) + '</h3>'
        + '<table class="cap">' + fil(j.cap) + '</table>'
        + '<b>' + esc(T.movs) + '</b>'
        + (j.ls.length ? '<table><thead><tr><th>' + esc(T.hora) + '</th><th>' + esc(T.mov) + '</th><th>' + esc(T.qui) + '</th><th class="n">' + esc(T.imp) + '</th></tr></thead><tbody>'
            + j.ls.map(function (r) { return '<tr><td>' + esc(r[0]) + '</td><td>' + esc(r[1]) + '</td><td>' + esc(r[2]) + '</td><td class="n">' + esc(r[3] + ' ' + r[4]) + '</td></tr>'; }).join('') + '</tbody></table>'
          : '<p class="buit">' + esc(T.cap) + '</p>')
        + '<table class="peu">' + fil(j.peu, function (r) { return /DESQUADR|DESCUADR/i.test(r[0]) ? 'des' : ''; }) + '</table>'
        + (j.txt ? '<div class="txt">' + esc(j.txt) + '</div>' : '')
        + (j.mon.length ? '<b>' + esc(T.mon) + '</b><table><thead><tr><th></th><th class="n">' + esc(T.sor) + '</th><th class="n">' + esc(T.can) + '</th></tr></thead><tbody>'
            + j.mon.map(function (r) { return '<tr><td>' + esc(r[0]) + '</td><td class="n">' + esc(r[1]) + '</td><td class="n">' + esc(r[2]) + '</td></tr>'; }).join('') + '</tbody></table>' : '')
        + '<div class="botons"><button type="button" class="boto">' + esc(T.tanca) + '</button></div>';
      var dl = document.createElement('dialog'); dl.className = 'rcmov'; dl.innerHTML = h;
      var tanca = function () { dl.close(); dl.remove(); };
      dl.querySelector('.botons button').addEventListener('click', tanca);
      dl.addEventListener('cancel', function (ev) { ev.preventDefault(); tanca(); });
      dl.addEventListener('keydown', function (ev) { ev.stopPropagation(); });
      document.body.appendChild(dl); dl.showModal(); dl.querySelector('.botons button').focus();
    }).catch(function (e) { window.erpPregunta ? window.erpPregunta(e.message, true) : alert(e.message); });
  }); });
  // Esc amb la pantalla del resultat oberta = tornar a comptar (pantalla anterior)
  window.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape' || !comparat || document.querySelector('dialog[open]')) return;
    ev.preventDefault(); ev.stopImmediatePropagation(); document.getElementById('rcrev').click();
  }, true);
  // teclat físic: números al visor (si no s'escriu en una casella)
  document.addEventListener('keydown', function (ev) {
    if (rc.dataset.ja || document.querySelector('dialog[open]') || /^(INPUT|SELECT|TEXTAREA)$/.test(ev.target.tagName)) return;
    if (/^[0-9]$/.test(ev.key)) { ev.preventDefault(); if (txt.length < 5) txt = (txt === '0' ? '' : txt) + ev.key; vis.textContent = txt; }
    else if (ev.key === 'Backspace' || ev.key === 'Delete') { ev.preventDefault(); txt = ''; vis.textContent = ''; }
  });
  pinta();
  if (!rc.dataset.ja) files[0].querySelector('.rcq').focus();
})();
</script>
<?php
    finestra_fi(); foot(); exit;
}

// ================= LLISTA DE RECOLLIDES DE Z =================
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['des'] ?? '')) ? $_GET['des'] : date('Y-m-d', strtotime('-30 days'));
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['fin'] ?? '')) ? $_GET['fin'] : date('Y-m-d');
$tieF = (int)($_GET['tie'] ?? 0); $totes = !empty($_GET['totes']);
$zs = []; $cais = [];
if (!$err) try {
    if (!$bots) foreach (q('SELECT DISTINCT tienda FROM t24cie WHERE tienda > 0 ORDER BY 1') as $r) $bots[(int)$r['tienda']] = t('Botiga') . ' ' . (int)$r['tienda'];
    ksort($bots);
    $w = 'c.num_fec BETWEEN ? AND ? AND COALESCE(c.tic_sal, 0) <> 0'; $p = [$des, $fin]; if ($tieF) { $w .= ' AND c.tienda = ?'; $p[] = $tieF; }
    if (!$totes) $w .= ' AND r.num_z IS NULL';
    $zs = q("SELECT c.tienda, c.`any`, c.num_z, c.num_fec, c.num_hor, c.num_cai, c.tic_sal, r.data rdata, r.total rtotal, r.dif rdif, r.diari_doc rdoc, r.nota rnota
             FROM t24cie c LEFT JOIN tres_rec r ON r.tienda = c.tienda AND r.`any` = c.`any` AND r.num_z = c.num_z
             WHERE $w ORDER BY c.num_fec DESC, c.tienda, c.num_z DESC LIMIT 500", $p);
    try { foreach (q('SELECT g_cod, g_des FROM trabajo') as $r) $cais[(int)$r['g_cod']] = trim((string)$r['g_des']); } catch (Throwable $e) {}
} catch (Throwable $e) { error_log('erpweb recollides: ' . $e->getMessage()); $err = motivo_bd($e); }

head('Tresoreria');
finestra('Tresoreria', 'tresoreria', [['exit', 'Sortir', 'href:inici.php']], $err ? '<span class="err">' . h($err) . '</span>' : '');
?>
<form method="get" id="fitxa" class="fitxa" data-no-pregunta>
<div class="fila">
  <label class="c"><span><?= h(t('Des de')) ?></span><input type="date" name="des" value="<?= h($des) ?>"></label>
  <label class="c"><span><?= h(t('Fins a')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label>
  <label class="c"><span><?= h(t('Botiga')) ?></span><select name="tie"><option value="0"><?= h(t('Totes')) ?></option><?php foreach ($bots as $k => $v) echo '<option value="' . $k . '"' . ($k === $tieF ? ' selected' : '') . '>' . h($k . ' - ' . $v) . '</option>'; ?></select></label>
  <label class="k"><input type="checkbox" name="totes" value="1"<?= $totes ? ' checked' : '' ?>> <?= h(t('També les recollides')) ?></label>
  <button class="boto"><?= h(t('Mirar')) ?></button>
</div>
<p class="nota"><?= h(t('Recollides de Z de les botigues (la Sortida del tancament). Clica-la per comptar la bosseta: en acceptar es compara amb el que es va recollir a la botiga i es fa l\'assentament d\'ingrés.')) ?></p>
<div class="rej rcllista"><table><thead><tr><th><?= h(t('Botiga')) ?></th><th class="n">Z</th><th><?= h(t('Data')) ?></th><th><?= h(t('Hora')) ?></th><th><?= h(t('Caixer/a')) ?></th><th class="n"><?= h(t('Recollit a la botiga')) ?></th><th><?= h(t('Estat')) ?></th></tr></thead><tbody>
<?php foreach ($zs as $x) {
    $k = (int)$x['tienda'] . '|' . (int)$x['any'] . '|' . (int)$x['num_z']; $u = 'recollides.php?k=' . rawurlencode($k);
    $est = $x['rdata'] ? '<span class="rcok">✔ ' . h(t('Recollida')) . ' ' . h(date('d/m', strtotime((string)$x['rdata']))) . ' · ' . h(t('Assent.')) . ' ' . (int)$x['rdoc'] . '</span>' . ((float)$x['rdif'] != 0.0 ? ' <b class="rcdif">' . h(t('Dif.')) . ' ' . number_format((float)$x['rdif'], 2, ',', '.') . '</b>' : '')
                       . (trim((string)($x['rnota'] ?? '')) !== '' ? ' <i class="rcnt">📝 ' . h(mb_substr((string)$x['rnota'], 0, 60)) . '</i>' : '')
                       : '<span class="rcpen">' . h(t('Pendent')) . '</span>';
    echo '<tr data-u="' . h($u) . '" tabindex="0"><td>' . h((int)$x['tienda'] . ' ' . ($bots[(int)$x['tienda']] ?? '')) . '</td><td class="n"><b>' . (int)$x['num_z'] . '</b></td><td>' . h(date('d/m/Y', strtotime((string)$x['num_fec']))) . '</td><td>' . h(substr(trim((string)$x['num_hor']), 0, 5)) . '</td>'
       . '<td>' . h($cais[(int)$x['num_cai']] ?? (string)$x['num_cai']) . '</td><td class="n">' . number_format((float)$x['tic_sal'], 2, ',', '.') . '</td><td>' . $est . '</td></tr>';
}
if (!$zs) echo '<tr><td colspan="7" class="mut">' . h(t($totes ? 'No hi ha cap recollida entre aquestes dates.' : 'No hi ha cap recollida pendent entre aquestes dates.')) . '</td></tr>'; ?>
</tbody></table></div>
</form>
<style>.rcllista tbody tr{cursor:pointer}.rcllista tbody tr:hover td,.rcllista tbody tr:focus td{background:#fff3d6}.rcok{color:#1b5e20;font-weight:700}.rcpen{color:#b3261e;font-weight:700}.rcdif{color:#b3261e}.rcnt{color:#000}</style>
<script>
document.querySelectorAll('.rcllista tr[data-u]').forEach(function (tr) {
  tr.addEventListener('click', function () { location = tr.dataset.u; });
  tr.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') location = tr.dataset.u; });
});
</script>
<?php finestra_fi(); foot();
