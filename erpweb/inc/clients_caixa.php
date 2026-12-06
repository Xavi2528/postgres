<?php
// 2.537 (06/12/2026, l'usuari: «els clients que són caixa també han de sortir, amb color taronja; els donats de baixa amb vermell; els actius aquest any
// amb albarà o factura amb verd»): Oficina › Clients, el quadre de noms. Els clients de la caixa són els de cada botiga: t12cli (caixa web) i
// clitpv (botigues amb tpvwin, inc/tpvwin.php). La seva fitxa aquí (clients.php?caixa=botiga-codi) és només per mirar: es canvia a la caixa.
declare(strict_types=1);
require_once __DIR__ . '/llista_quadre.php';
require_once __DIR__ . '/grafic_anys.php';

const CCX_CAMPS = 'cli_cod, cli_nom, cli_nom1, cli_dom, cli_cpo, cli_pob, cli_pro, cli_dni, cli_te1, cli_te2, cli_mail, cli_alta, cli_fecb, cli_tarf, cli_dto, cli_rdif';

/** Els clients de caixa de totes les botigues, o un de sol. Si una taula no hi és (1146), l'altra. El mateix client a les dues surt una vegada. */
function ccx_llista(?int $tie = null, ?int $cod = null): array {
    $o = [];
    foreach (['t12cli' => 'tienda', 'clitpv' => 'cli_tie'] as $tb => $cb) {
        $rs = ctot_q("SELECT `$cb` tie, " . CCX_CAMPS . " FROM `$tb`" . ($tie === null ? '' : " WHERE `$cb` = ? AND cli_cod = ?"), $tie === null ? [] : [$tie, $cod]);
        foreach ($rs as $r) $o[(int)$r['tie'] . '-' . (int)$r['cli_cod']] ??= $r;
    }
    return $o;
}
function ccx_baixa(array $r): bool { return !empty($r['cli_fecb']) && (string)$r['cli_fecb'] <= date('Y-m-d'); }
function ccx_botigues(): array { $o = []; foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $o[(int)$r['em_cod']] = trim((string)$r['em_nom']); return $o; }

/** Els quadrets taronja per a llista_quadre(). Els VARIS ja cobrats (clients d'un sol fiat, la caixa tampoc els ensenya) i els sense nom, no. */
function ccx_items(): array {
    $bot = ccx_botigues(); $o = [];
    foreach (ccx_llista() as $k => $r) {
        $n = trim((string)($r['cli_nom'] ?: $r['cli_nom1'])); $bx = ccx_baixa($r);
        if ($n === '' || ($bx && (string)$r['cli_rdif'] === 'VARIS')) continue;
        $o[] = ['c' => 'caixa ' . $k, 'n' => $n, 'x' => trim($r['cli_nom1'] . ' ' . $r['cli_dni'] . ' ' . $r['cli_te1'] . ' ' . $r['cli_te2']), 'h' => 'clients.php?caixa=' . $k,
                'tit' => t('Client de caixa') . ' · ' . ($bot[(int)$r['tie']] ?? t('Botiga') . ' ' . $r['tie']) . ($bx ? ' · ' . t('Baixa') : ''),
                'f' => $bx ? ['baixa'] : ['act', 'caixa'], 'cls' => $bx ? 'llqverm' : 'llqtar'];
    }
    return $o;
}
/** Ordre alfabètic sense mirar accents ni majúscules (com la base). */
function ccx_ordre(array $l): array {
    $cl = fn(string $s): string => strtr(mb_strtolower(trim($s)), ['à' => 'a', 'á' => 'a', 'ä' => 'a', 'è' => 'e', 'é' => 'e', 'ë' => 'e', 'í' => 'i', 'ï' => 'i', 'ò' => 'o', 'ó' => 'o', 'ö' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n']);
    $k = array_map(fn($r) => $cl((string)$r['n']), $l);
    array_multisort($k, SORT_ASC, SORT_STRING, $l);
    return $l;
}
/** Els clients (codi => 1) amb algun albarà o factura de l'any. */
function cli_amb_vendes(int $any): array {
    $o = [];
    foreach (['albcab', 'faccabc'] as $tb) foreach (q("SELECT DISTINCT alb_cli c FROM `$tb` WHERE `any` = ? AND alb_cli > 0", [$any]) as $r) $o[(int)$r['c']] = 1;
    return $o;
}

/** La fitxa d'un client de caixa, només per mirar. */
function client_caixa(string $k): void {
    $r = null; $err = ''; $bot = []; $tics = []; $deu = 0.0; $tie = $cod = 0;
    try {
        if (preg_match('~^(\d{1,6})-(\d{1,9})$~', $k, $m)) { $tie = (int)$m[1]; $cod = (int)$m[2]; $r = ccx_llista($tie, $cod)[$tie . '-' . $cod] ?? null; }
        if (!$r) $err = 'Aquest client no existeix.';
        else {
            $bot = ccx_botigues();
            $deu = (float)(ctot_q("SELECT COALESCE(SUM(g_sal), 0) s FROM t44cre WHERE tienda = ? AND g_cli = ? AND (g_pag IS NULL OR g_pag <> 'C')", [$tie, $cod])[0]['s'] ?? 0);
            $tics = ctot_q('SELECT tpv_fec f, tpv_hor h, tpv_doc d, tpv_tot t FROM t21cab WHERE tienda = ? AND tpv_cli = ? ORDER BY tpv_fec DESC, tpv_doc DESC LIMIT 20', [$tie, $cod]);
        }
    } catch (Throwable $e) { error_log('erpweb client_caixa: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
    $d = fn($x): string => $x ? date('d/m/Y', strtotime((string)$x)) : ''; $eu = fn($x): string => number_format((float)$x, 2, ',', '.') . ' €';
    head('Clients');
    finestra('Client de caixa', 'clients', [['exit', 'Sortir', 'href:clients.php']], $err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
    if ($r) {
        $bx = ccx_baixa($r);
        require_once __DIR__ . '/form.php';
        echo '<div class="fitxa" style="flex:1;min-height:0;display:flex;flex-direction:column"><p style="align-self:flex-start;margin:4px 0;background:' . ($bx ? '#f6aca4' : '#ffc27a') . ';color:#000;border-radius:8px;padding:6px 14px;font:700 18px system-ui">' . h(trim((string)($r['cli_nom'] ?: $r['cli_nom1']))) . ($bx ? ' · ' . h(t('Baixa')) : '') . '</p>'
           . '<p class="mut">' . h(t('És un client de la botiga: les dades es canvien a la Caixa.')) . '</p>' . f_pestanyes(['dd' => 'Dades', 'gr' => 'Estadística']) . '<section id="dd" class="pest" role="tabpanel"><div class="rej"><table><tbody>';
        foreach (['Botiga' => $tie . ' ' . ($bot[$tie] ?? ''), 'Codi' => $cod, 'Nom comercial' => $r['cli_nom1'], 'NIF' => $r['cli_dni'], 'Domicili' => $r['cli_dom'], 'Població' => trim($r['cli_cpo'] . ' ' . $r['cli_pob']), 'Província' => $r['cli_pro'],
                  'Telèfon' => implode(' · ', array_filter([trim((string)$r['cli_te1']), trim((string)$r['cli_te2'])])), 'E-mail' => $r['cli_mail'], 'Tarifa' => $r['cli_tarf'], 'Descompte %' => (float)$r['cli_dto'] ? str_replace('.', ',', (string)(float)$r['cli_dto']) : '',
                  'Data Alta' => $d($r['cli_alta']), 'Data Baixa' => $d($r['cli_fecb']), 'Pendent de cobrar' => abs($deu) > 0.004 ? $eu($deu) : ''] as $et => $v)
            if (trim((string)$v) !== '') echo '<tr><th style="text-align:left">' . h(t($et)) . '</th><td>' . h((string)$v) . '</td></tr>';
        echo '</tbody></table></div>';
        if ($tics) {
            echo '<h3>' . h(t('Últims tiquets')) . '</h3><div class="rej"><table><thead><tr><th>' . h(t('Data')) . '</th><th>' . h(t('Hora')) . '</th><th>' . h(t('Tiquet')) . '</th><th>' . h(t('Total')) . '</th></tr></thead><tbody>';
            foreach ($tics as $x) echo '<tr><td>' . h($d($x['f'])) . '</td><td>' . h(substr((string)$x['h'], 0, 5)) . '</td><td class="n">' . (int)$x['d'] . '</td><td class="n">' . h($eu($x['t'])) . '</td></tr>';
            echo '</tbody></table></div>';
        }
        echo '</section><section id="gr" class="pest" role="tabpanel" hidden>' . grafic_anys('t21cab', $cod, 'Consum per mes (tiquets)', $tie) . '</section></div>';
    }
    finestra_fi(); foot();
}
