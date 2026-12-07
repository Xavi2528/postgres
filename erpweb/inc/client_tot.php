<?php
// 2.534 (06/12/2026, l'usuari: «esborrar qualsevol client demana el codi del treballador, però si poses la clau mestra ho esborra tot i el que
// pengi»): clients.php, paperera. Amb la llave maestra s'esborra el client i els seus documents de TOTS els anys: comandes, albarans, factures,
// cobraments, plantilles i els seus apunts. O tot o res: si és el client d'una botiga, té un cobrament PENDENT en una remesa amb altres clients o hi ha
// un exercici o període tancat, no s'esborra res i es diu què és.
// 2.536 (l'usuari: «em diu que està en remesa i no existeix»): el número de remesa dels cobraments JA COBRATS és només història (FACWIN): no bloqueja.
// Els apunts que també porten altres clients o documents (la remesa cobrada, l'obertura...) ES QUEDEN al diari: esborrar-los tocaria els altres.
declare(strict_types=1);
require_once __DIR__ . '/albara.php';
require_once __DIR__ . '/comptabilitat.php';
require_once __DIR__ . '/clients_sensenom.php';
require_once __DIR__ . '/vf_docs.php';   // 2.546: VeriFactu (apagat)

/** Executa i, si la taula no existeix (1146), res. */
function ctot_ex(string $sql, array $p): int { try { return ex($sql, $p); } catch (PDOException $x) { if ((int)($x->errorInfo[1] ?? 0) !== 1146) throw $x; return 0; } }
function ctot_q(string $sql, array $p): array { try { return q($sql, $p); } catch (PDOException $x) { if ((int)($x->errorInfo[1] ?? 0) !== 1146) throw $x; return []; } }

/** Què penja del client: ['facs', 'albs', 'coms', 'vens', 'plans', 'apunts' => [any => [clau, ...]], 'bloq' => [motius]]. */
function cli_penja(int $cod): array {
    $o = ['facs' => q('SELECT `any` a, alb_clave k, alb_fec f FROM faccabc WHERE alb_cli = ?', [$cod]), 'albs' => q("SELECT `any` a, alb_clave k, alb_serie s, alb_num n, TRIM(COALESCE(alb_fact, '')) fac FROM albcab WHERE alb_cli = ?", [$cod]),
          'coms' => ctot_q('SELECT `any` a, alb_clave k, alb_serie s, alb_num n FROM comcab WHERE alb_cli = ?', [$cod]), 'vens' => q('SELECT alb_clave k, alb_any a, COALESCE(alb_rem, 0) rem FROM facrec WHERE alb_cli = ?', [$cod]),
          'plans' => ctot_q('SELECT alb_clave k FROM albplanc WHERE alb_cli = ?', [$cod]), 'apunts' => [], 'queden' => 0, 'bloq' => []];
    if (q1('SELECT 1 x FROM t49ten WHERE em_cli = ? LIMIT 1', [$cod])) $o['bloq'][] = t('és el client d\'una botiga');
    if (VF_DISPONIBLE) foreach ($o['facs'] as $f) if (vf_registrat(db(), '', vf_origen_fac((int)$f['a'], (string)$f['k']))) { $o['bloq'][] = sprintf(t('la factura %s ja està registrada a VeriFactu'), $f['k']); break; }
    $facs = []; foreach ($o['facs'] as $f) $facs[$f['a'] . '|' . $f['k']] = 1;
    $vens = []; $rems = []; foreach ($o['vens'] as $v) { $vens['2/' . $v['k'] . '-' . $v['a']] = 1; if ((int)$v['rem'] !== 0) $rems[(int)$v['rem']] = 1; }
    // Remesa encara per cobrar amb rebuts d'altres clients: treure'n un en canviaria el total
    if ($rems) { $in = implode(',', array_map('intval', array_keys($rems)));
        $pr = q("SELECT DISTINCT v.alb_rem r FROM facrec v WHERE v.alb_cli = ? AND v.alb_rem IN ($in) AND TRIM(COALESCE(v.alb_cta, '')) = '' AND EXISTS (SELECT 1 FROM facrec x WHERE x.alb_rem = v.alb_rem AND x.alb_cli <> v.alb_cli AND TRIM(COALESCE(x.alb_cta, '')) = '') ORDER BY 1", [$cod]);
        if ($pr) $o['bloq'][] = t('té cobraments pendents en una remesa amb altres clients') . ' (' . implode(', ', array_slice(array_column($pr, 'r'), 0, 5)) . ')'; }
    // un albarà seu dins de la factura d'un altre client
    foreach ($o['albs'] as $a) if ($a['fac'] !== '' && !isset($facs[$a['a'] . '|' . $a['fac']]) && q1('SELECT 1 x FROM faccabc WHERE `any` = ? AND alb_clave = ?', [(int)$a['a'], $a['fac']])) { $o['bloq'][] = sprintf(t('l\'albarà %s és a la factura %s d\'un altre client'), $a['k'], $a['fac']); break; }
    // Apunts: els de les seves factures (3/) i cobraments (2/), i els de la seva subcompta si no la fa servir ningú més
    $meu = function (int $any, string $tras) use ($facs, $vens): bool { return isset($vens[$tras]) || (preg_match('~^3/([^-]+)~', $tras, $m) && isset($facs[$any . '|' . $m[1]])); };
    $cl = [];
    if ($facs || $vens) foreach (q("SELECT DISTINCT `any` a, lin_clave k, lin_tras t FROM diario WHERE lin_tras LIKE '2/%' OR lin_tras LIKE '3/%'") as $r) if ($meu((int)$r['a'], (string)$r['t'])) $cl[(int)$r['a']][(string)$r['k']] = 1;
    $cta = trim((string)(q1('SELECT cli_con FROM clients WHERE cli_cod = ?', [$cod])['cli_con'] ?? ''));
    if ($cta !== '' && !q1('SELECT 1 x FROM clients WHERE TRIM(cli_con) = ? AND cli_cod <> ? LIMIT 1', [$cta, $cod]) && !q1('SELECT 1 x FROM proveed WHERE TRIM(cli_con) = ? LIMIT 1', [$cta]))
        foreach (q('SELECT DISTINCT `any` a, lin_clave k FROM diario WHERE lin_cta = ?', [$cta]) as $r) $cl[(int)$r['a']][(string)$r['k']] = 1;
    foreach ($cl as $any => $ks) {
        $rec = cont_apunts_recollida($any); $ks = array_map('strval', array_keys($ks)); $comp = []; $dk = [];
        foreach (array_chunk($ks, 300) as $tros)
            foreach (q('SELECT lin_clave k, lin_fec f, lin_cta c, lin_tras t FROM diario WHERE `any` = ? AND lin_clave IN (' . implode(',', array_fill(0, count($tros), '?')) . ')', array_merge([$any], $tros)) as $l) {
                $tr = trim((string)$l['t']); $k = (string)$l['k'];
                // línia d'un altre document, o d'un altre client / proveïdor
                if ($tr !== '' ? !$meu($any, $tr) : (preg_match('~^4[013]~', (string)$l['c']) && trim((string)$l['c']) !== $cta)) $comp[$k] = 1;
                if (isset($rec[$k])) $comp[$k] = 1;   // apunt d'una recollida de Z
                $dk[$k] = substr((string)$l['f'], 0, 10);
            }
        $o['queden'] += count($comp);
        $o['apunts'][$any] = array_values(array_filter($ks, fn($k) => !isset($comp[$k])));
        foreach ($o['apunts'][$any] as $k) if (isset($dk[$k])) $o['dates'][$any][$dk[$k]] = 1;
    }
    foreach ($o['facs'] as $f) $o['dates'][(int)$f['a']][substr((string)$f['f'], 0, 10)] = 1;
    // Exercici o període tancat: no es toca
    foreach ($o['dates'] ?? [] as $any => $ds) { $m = cont_periode_obert((int)$any, (string)min(array_keys($ds))); if ($m !== '') { $o['bloq']['p'] = $any . ': ' . $m; break; } }
    $o['bloq'] = array_values($o['bloq']);
    return $o;
}
/** Resum per a la pregunta i el registre: «3 factures, 12 albarans...». */
function cli_penja_text(array $o, array $usos): string {
    $p = [];
    foreach (['facs' => 'factures', 'albs' => 'albarans', 'coms' => 'comandes', 'vens' => 'cobraments', 'plans' => 'plantilles'] as $k => $n) if ($o[$k]) $p[] = count($o[$k]) . ' ' . t($n);
    if ($n = array_sum(array_map('count', $o['apunts']))) $p[] = $n . ' ' . t('apunts comptables');
    $altres = array_diff_key($usos, array_flip(['albcab', 'alblin', 'comcab', 'comlin', 'faccabc', 'faclin', 'facrec', 'albpag', 'albplanc', 'albplanl', 'diario', 't49ten']));
    if ($altres) $p[] = csn_noms($altres);
    return implode(', ', $p) . ($o['queden'] ? ($p ? ' · ' : '') . sprintf(t('es queden al diari %d apunts que també porten altres clients o documents'), $o['queden']) : '');
}
/** Esborra el client i tot el que en penja. Qui la crida ja ha comprovat la llave maestra. Torna el resum. */
function cli_esborrar_tot(int $cod): string {
    albpag_taula();   // fora de la transacció (pot fer ALTER / CREATE)
    db()->beginTransaction();
    $c = q1('SELECT cli_cod, cli_raz, cli_nom FROM clients WHERE cli_cod = ? FOR UPDATE', [$cod]); if (!$c) throw new RuntimeException('Aquest client no existeix.');
    $o = cli_penja($cod); if ($o['bloq']) throw new RuntimeException(t('No s\'ha esborrat res') . ': ' . implode(' · ', $o['bloq']));
    $usos = csn_usos([$cod])[$cod] ?? []; $txt = cli_penja_text($o, $usos);
    foreach ($o['apunts'] as $any => $ks) foreach ($ks as $k) ex('DELETE FROM diario WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
    foreach ($o['facs'] as $f) {
        ex('UPDATE albcab SET alb_fact = NULL WHERE `any` = ? AND alb_fact = ? AND alb_cli <> ?', [$f['a'], $f['k'], $cod]);   // si hi havia un albarà d'un altre, torna a pendent
        ex('DELETE FROM faclin WHERE `any` = ? AND lin_clave = ?', [$f['a'], $f['k']]);
        ctot_ex('DELETE FROM fac_rect WHERE (`any` = ? AND clave = ?) OR (o_any = ? AND o_clave = ?)', [$f['a'], $f['k'], $f['a'], $f['k']]);   // 2.564: rectificatives
    }
    foreach ($o['albs'] as $a) {
        ctot_ex('DELETE FROM albcob WHERE `any` = ? AND lin_clave = ?', [$a['a'], $a['k']]);
        ctot_ex('DELETE FROM albpag WHERE `any` = ? AND lin_clave = ?', [$a['a'], $a['k']]);
        ex('DELETE FROM alblin WHERE `any` = ? AND lin_clave = ?', [$a['a'], $a['k']]);
        ctot_ex('UPDATE comcab SET alb_fact = NULL WHERE `any` = ? AND alb_fact = ? AND alb_cli <> ?', [$a['a'], $a['k'], $cod]);
        prv_alliberar((int)$a['a'], false, (string)$a['s'], (int)$a['n']);
    }
    foreach ($o['coms'] as $a) { ctot_ex('DELETE FROM comlin WHERE `any` = ? AND lin_clave = ?', [$a['a'], $a['k']]); prv_alliberar((int)$a['a'], true, (string)$a['s'], (int)$a['n']); }
    foreach ($o['plans'] as $a) ctot_ex('DELETE FROM albplanl WHERE lin_clave = ?', [$a['k']]);
    // Les capçaleres i la resta de taules on surt el seu codi
    foreach (csn_columnes() as [$tb, $col]) if ($tb !== 't49ten') ex("DELETE FROM `$tb` WHERE `$col` = ?", [$cod]);
    cli_esborrar_fitxa($cod);
    ex('DELETE FROM clients WHERE cli_cod = ?', [$cod]);
    db()->commit();
    registre('client_esborrar_tot', $cod . ' ' . trim((string)($c['cli_raz'] ?: $c['cli_nom'])) . ' · ' . $txt);
    return $txt;
}
