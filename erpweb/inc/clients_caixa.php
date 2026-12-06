<?php
// 2.537 (06/12/2026, l'usuari): Oficina › Clients, els colors del quadre de noms: verd = amb albarà o factura aquest any, taronja = caixa, vermell = de baixa.
// 2.539 (l'usuari: «client de caixa i client que és una botiga són el mateix»): CLIENT DE CAIXA = LA BOTIGA (t49ten.em_cli), no la gent apuntada a cada caixa
// (t12cli / clitpv), que aquí no surt. Una botiga sense «Equiv. Client» també surt, amb una fitxa per mirar (clients.php?botiga=N).
declare(strict_types=1);
require_once __DIR__ . '/llista_quadre.php';
require_once __DIR__ . '/grafic_anys.php';

/** Les botigues: [codi => fila], amb bx = de baixa. */
function ccx_botigues(): array {
    $o = [];
    foreach (q("SELECT em_cod, em_nom, em_dir, em_pos, em_pob, em_pro, em_te1, em_te2, em_cli, (COALESCE(em_baja, '1000-01-01') > '1901-01-01' AND em_baja <= CURDATE()) bx FROM t49ten WHERE em_cod > 0 ORDER BY em_cod") as $r) $o[(int)$r['em_cod']] = $r;
    return $o;
}
function ccx_nom(array $r): string { return trim((string)$r['em_nom']) ?: t('Botiga') . ' ' . (int)$r['em_cod']; }
/** Els quadrets de les botigues que no tenen cap client d'aquests ($clis: codi => ...). */
function ccx_items(array $bot, array $clis): array {
    $o = [];
    foreach ($bot as $k => $r) if (!isset($clis[(int)$r['em_cli']])) { $bx = !empty($r['bx']);
        $o[] = ['c' => 'botiga ' . $k, 'n' => ccx_nom($r), 'x' => trim($r['em_pob'] . ' ' . $r['em_te1']), 'h' => 'clients.php?botiga=' . $k,
                'tit' => t('Botiga') . ' ' . $k . ($bx ? ' · ' . t('Baixa') : ''), 'f' => $bx ? ['baixa'] : ['act', 'caixa'], 'cls' => $bx ? 'llqverm' : 'llqtar']; }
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

/** La fitxa d'una botiga sense client: dades i Estadística (tiquets), només per mirar. */
function client_botiga(int $cod): void {
    $r = null; $err = '';
    try { $r = ccx_botigues()[$cod] ?? null; if (!$r) $err = 'Aquesta botiga no existeix.'; }
    catch (Throwable $e) { error_log('erpweb client_botiga: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
    head('Clients');
    finestra('Client de caixa', 'clients', [['exit', 'Sortir', 'href:clients.php']], $err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
    if ($r) {
        $bx = !empty($r['bx']);
        echo '<div class="fitxa" style="flex:1;min-height:0;display:flex;flex-direction:column"><p style="align-self:flex-start;margin:4px 0;background:' . ($bx ? '#f6aca4' : '#ffc27a') . ';color:#000;border-radius:8px;padding:6px 14px;font:700 18px system-ui">' . h(ccx_nom($r)) . ($bx ? ' · ' . h(t('Baixa')) : '') . '</p>'
           . '<p class="mut">' . h(t('Aquesta botiga no té client: posa\'l a Botigues Caixa > Botigues (Equiv. Client).')) . '</p>'
           . f_pestanyes(['dd' => 'Dades', 'gr' => 'Estadística']) . '<section id="dd" class="pest" role="tabpanel"><div class="rej"><table><tbody>';
        foreach (['Botiga' => $cod, 'Domicili' => $r['em_dir'], 'Població' => trim($r['em_pos'] . ' ' . $r['em_pob']), 'Província' => $r['em_pro'], 'Telèfon' => implode(' · ', array_filter([trim((string)$r['em_te1']), trim((string)$r['em_te2'])]))] as $et => $v)
            if (trim((string)$v) !== '') echo '<tr><th style="text-align:left">' . h(t($et)) . '</th><td>' . h((string)$v) . '</td></tr>';
        echo '</tbody></table></div></section><section id="gr" class="pest" role="tabpanel" hidden>' . grafic_anys('t21cab', $cod, 'Consum per mes') . '</section></div>';
    }
    finestra_fi(); foot();
}
