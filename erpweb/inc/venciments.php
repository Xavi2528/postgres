<?php
// Venciments de factures (com FACWIN, UCrear.CreaPago) i entregues a compte (bestretes).
//   facrec = cobraments (factures emeses, clients) · facrem = pagaments (factures rebudes, proveïdors).
//   Els venciments surten de la forma de pagament (fpago: fins a 4 terminis g_v dies / g_p %) i dels dies de pagament
//   del client o proveïdor (cli_pag1 / cli_pag2).
//   Entrega a compte: fila amb alb_clavef = 'ACOMPTE'; alb_ptsf = import entregat, alb_pts = el que encara queda per aplicar,
//   alb_cta = subcompta per on ha sortit/entrat el diner. Quan entra una factura d'aquell client/proveïdor s'hi aplica sola:
//   el venciment queda pagat (alb_est = 'A', alb_hor = 'AC' + número de l'entrega) i l'entrega es descompta.
declare(strict_types=1);

const VENC_ACOMPTE = 'ACOMPTE';

/** Dia de pagament del client/proveïdor (com FACWIN): mou el venciment al dia 1r o 2n de pagament. */
function venc_dia_pagament(string $vto, int $p1, int $p2): string {
    if ($p1 <= 0) return $vto;
    $d2 = $p2 > 0 ? $p2 : $p1;
    [$y, $m, $d] = array_map('intval', explode('-', $vto));
    if ($d < $p1) $d = $p1;
    if ($d > $p1 && $d < $d2) $d = $d2;
    if ($d > $d2 || ($m === 2 && $d > 28)) { $d = $p1 ?: $d2; if (++$m > 12) { $m = 1; $y++; } }
    return checkdate($m, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $m, $d) : $vto;
}

/**
 * Crea (o refà) els venciments d'una factura. $compra = factura rebuda (facmc → facrem) o emesa (faccabc → facrec).
 * Si algun venciment ja està pagat/cobrat o remesat no es toca res (com FACWIN). Després hi aplica les entregues a compte.
 * S'ha de cridar dins d'una transacció. Torna false si no s'ha pogut refer perquè ja hi ha res pagat.
 */
function venc_crear(int $any, array $fac, bool $compra): bool {
    $tb = $compra ? 'facrem' : 'facrec';
    $k = (string)$fac['alb_clave'];
    $ja = q("SELECT alb_cta, alb_rem FROM `$tb` WHERE alb_clavef = ? AND alb_any = ? FOR UPDATE", [$k, $any]);
    foreach ($ja as $v) if (trim((string)$v['alb_cta']) !== '' || (int)$v['alb_rem'] !== 0) return false;
    ex("DELETE FROM `$tb` WHERE alb_clavef = ? AND alb_any = ?", [$k, $any]);
    $fp = (int)($fac['alb_pago'] ?? 0) ? q1('SELECT * FROM fpago WHERE g_cod = ?', [(int)$fac['alb_pago']]) : null;
    if (!$fp) return true;                                                       // sense forma de pagament: sense venciments
    $ter = $compra ? q1('SELECT cli_pag1, cli_pag2 FROM proveed WHERE g_cod = ?', [(int)$fac['alb_cli']]) : q1('SELECT cli_pag1, cli_pag2 FROM clients WHERE cli_cod = ?', [(int)$fac['alb_cli']]);
    $fecF = (string)(($compra && !empty($fac['alb_fecf'])) ? $fac['alb_fecf'] : $fac['alb_fec']);
    $imp = round((float)(($compra && (float)($fac['alb_pts2'] ?? 0) != 0) ? $fac['alb_pts2'] : $fac['alb_pts']), 2);   // amb IRPF: el líquid
    $vto = $fecF; $num = 0; $suma = 0.0;
    for ($n = 1; $n <= 4; $n++) {
        $pc = (float)($fp["g_p$n"] ?? 0); if ($pc <= 0) continue;
        $vto = date('Y-m-d', strtotime($vto . ' +' . (int)($fp["g_v$n"] ?? 0) . ' days'));
        $vto = venc_dia_pagament($vto, (int)($ter['cli_pag1'] ?? 0), (int)($ter['cli_pag2'] ?? 0));
        $tot = round($imp * $pc / 100, 2); $suma += $tot;
        ex("INSERT INTO `$tb` (alb_clavef, alb_any, alb_num, alb_clave, alb_cli, alb_fec, alb_fecf, alb_pts, alb_fact, alb_serie, alb_rem, alb_ptsf, alb_cta, alb_ctab, alb_facp, alb_anyt)
            VALUES (?,?,?,?,?,?,?,?,?,?,0,?,'',?,?,?)",
           [$k, $any, ++$num, $fac['alb_serie'] . '/' . $fac['alb_num'] . ' ' . $n, (int)$fac['alb_cli'], $vto, $fecF, $tot, (int)$fac['alb_num'], $fac['alb_serie'], $imp,
            (string)($fp['g_ban'] ?? ''), mb_substr((string)($compra ? ($fac['alb_veh'] ?? '') : $k), 0, 12), $any]);
    }
    $dif = round($imp - $suma, 2);                                               // quadrar amb el total de la factura
    if ($num && $dif != 0) ex("UPDATE `$tb` SET alb_pts = alb_pts + ? WHERE alb_clavef = ? AND alb_any = ? AND alb_num = 1", [$dif, $k, $any]);
    venc_aplicar_acompte($any, $compra, (int)$fac['alb_cli'], $k);
    return true;
}

/** Esborra els venciments pendents d'una factura (si n'hi ha de pagats, no deixa esborrar-la). Dins d'una transacció. */
function venc_esborrar(int $any, string $k, bool $compra): void {
    $tb = $compra ? 'facrem' : 'facrec';
    foreach (q("SELECT alb_cta, alb_rem, alb_est FROM `$tb` WHERE alb_clavef = ? AND alb_any = ? FOR UPDATE", [$k, $any]) as $v)
        if ((trim((string)$v['alb_cta']) !== '' && $v['alb_est'] !== 'A') || (int)$v['alb_rem'] !== 0) throw new RuntimeException('Aquesta factura té venciments pagats o remesats: primer torna\'ls a previsió.');
    foreach (q("SELECT * FROM `$tb` WHERE alb_clavef = ? AND alb_any = ? AND alb_est = 'A'", [$k, $any]) as $v) venc_tornar_acompte($tb, $v);
    ex("DELETE FROM `$tb` WHERE alb_clavef = ? AND alb_any = ?", [$k, $any]);
}

/** Nova entrega a compte (diner donat al proveïdor o rebut del client abans de la factura). Torna el número. */
function venc_nou_acompte(int $any, bool $compra, int $cli, string $fec, float $imp, string $cta): int {
    $tb = $compra ? 'facrem' : 'facrec';
    $n = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM `$tb` WHERE alb_clavef = ? AND alb_any = ? FOR UPDATE", [VENC_ACOMPTE, $any])['n'] ?? 1);
    ex("INSERT INTO `$tb` (alb_clavef, alb_any, alb_num, alb_clave, alb_cli, alb_fec, alb_fecf, alb_pts, alb_fact, alb_serie, alb_rem, alb_ptsf, alb_cta, alb_ctab, alb_anyt)
        VALUES (?,?,?,?,?,?,?,?,0,'',0,?,?,?,?)", [VENC_ACOMPTE, $any, $n, 'A/C ' . $n, $cli, $fec, $fec, round($imp, 2), round($imp, 2), $cta, $cta, $any]);
    venc_aplicar_acompte($any, $compra, $cli, null);                              // si ja hi ha factures pendents, s'hi aplica
    return $n;
}

/** Aplica les entregues a compte del client/proveïdor als seus venciments pendents (d'una factura o de totes, per data). */
function venc_aplicar_acompte(int $any, bool $compra, int $cli, ?string $k): void {
    $tb = $compra ? 'facrem' : 'facrec';
    $acs = q("SELECT * FROM `$tb` WHERE alb_clavef = ? AND alb_cli = ? AND alb_pts > 0 ORDER BY alb_fec, alb_any, alb_num FOR UPDATE", [VENC_ACOMPTE, $cli]);
    if (!$acs) return;
    $vs = q("SELECT * FROM `$tb` WHERE alb_clavef <> ? AND alb_cli = ? AND COALESCE(alb_cta, '') = '' AND COALESCE(alb_rem, 0) = 0 AND alb_pts > 0" . ($k !== null ? ' AND alb_clavef = ? AND alb_any = ?' : '') . ' ORDER BY alb_fec, alb_any, alb_num FOR UPDATE',
            array_merge([VENC_ACOMPTE, $cli], $k !== null ? [$k, $any] : []));
    $i = 0;
    foreach ($vs as $v) {
        while ($i < count($acs) && round((float)$acs[$i]['alb_pts'], 2) <= 0) $i++;
        if ($i >= count($acs)) break;
        $ac = &$acs[$i]; $disp = round((float)$ac['alb_pts'], 2); $deu = round((float)$v['alb_pts'], 2);
        $paga = min($disp, $deu);
        $clau = [$v['alb_clavef'], (int)$v['alb_any'], (int)$v['alb_num']];
        ex("UPDATE `$tb` SET alb_pts = ?, alb_cta = ?, alb_est = 'A', alb_hor = ?, alb_anyt = ? WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?",
           array_merge([$paga, (string)$ac['alb_cta'], 'AC' . ((int)$ac['alb_any'] % 100) . '/' . $ac['alb_num'], $any], $clau));
        if ($deu - $paga > 0.004) {                                              // l'entrega no arriba: la resta queda pendent
            $n = (int)(q1("SELECT MAX(alb_num) m FROM `$tb` WHERE alb_clavef = ? AND alb_any = ?", [$clau[0], $clau[1]])['m'] ?? 0) + 1;
            $nou = $v; $nou['alb_num'] = $n; $nou['alb_clave'] = $v['alb_serie'] . '/' . $v['alb_fact'] . ' ' . $n; $nou['alb_pts'] = round($deu - $paga, 2); $nou['alb_cta'] = ''; $nou['alb_est'] = null; $nou['alb_hor'] = null;
            ex("INSERT INTO `$tb` (`" . implode('`,`', array_keys($nou)) . '`) VALUES (' . implode(',', array_fill(0, count($nou), '?')) . ')', array_values($nou));
        }
        $ac['alb_pts'] = round($disp - $paga, 2);
        ex("UPDATE `$tb` SET alb_pts = ? WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?", [$ac['alb_pts'], VENC_ACOMPTE, (int)$ac['alb_any'], (int)$ac['alb_num']]);
        unset($ac);
    }
}

/** Un venciment pagat amb una entrega a compte torna a previsió: l'import torna a l'entrega. */
function venc_tornar_acompte(string $tb, array $v): void {
    if (preg_match('~^AC(\d+)/(\d+)$~', (string)$v['alb_hor'], $m)) {
        $ac = q1("SELECT alb_any FROM `$tb` WHERE alb_clavef = ? AND MOD(alb_any, 100) = ? AND alb_num = ? FOR UPDATE", [VENC_ACOMPTE, (int)$m[1], (int)$m[2]]);
        if ($ac) ex("UPDATE `$tb` SET alb_pts = alb_pts + ? WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?", [round((float)$v['alb_pts'], 2), VENC_ACOMPTE, (int)$ac['alb_any'], (int)$m[2]]);
    }
}
