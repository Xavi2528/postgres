<?php
// 2.382 (04/12/2026): Llistat de despeses de les botigues (llistdesp.php): per botiga, la línia fixa del % (sobre descomptes o preu cost)
// i les despeses amb import diari i subcompta; total diari per botiga i general. Pantalla, Impressora, E-mail, Excel o CSV (llistat_sortida).
require_once __DIR__ . '/inc/app.php';
require_once __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET;
$bi = ctype_digit(trim((string)($g['bot_i'] ?? ''))) ? (int)$g['bot_i'] : 0;
$bf = ctype_digit(trim((string)($g['bot_f'] ?? ''))) ? (int)$g['bot_f'] : 0;
$w = []; $p = [];
if ($bi > 0) { $w[] = 'b.em_cod >= ?'; $p[] = $bi; }
if ($bf > 0) { $w[] = 'b.em_cod <= ?'; $p[] = $bf; }
if (empty($g['baixa'])) $w[] = '(b.em_baja IS NULL OR b.em_baja = 0)';
$titol = t('Despeses de les botigues');
$err = ''; $rs = [];
try {
    ex("CREATE TABLE IF NOT EXISTS botdes (g_tie INT NOT NULL, g_lin INT NOT NULL, g_des VARCHAR(35) NULL, g_imp DECIMAL(12,2) NULL, g_pct DECIMAL(6,2) NULL,
        g_bas CHAR(1) NULL, g_cta VARCHAR(9) NULL, PRIMARY KEY (g_tie, g_lin)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");   // la mateixa que botiga.php
    $rs = q('SELECT b.em_cod, b.em_nom, d.g_lin, d.g_des, d.g_imp, d.g_pct, d.g_bas, d.g_cta, COALESCE(s.g_des, \'\') nc
             FROM t49ten b JOIN botdes d ON d.g_tie = b.em_cod
             LEFT JOIN subcta s ON s.`any` = ? AND s.g_cod = d.g_cta
             ' . ($w ? 'WHERE ' . implode(' AND ', $w) : '') . '
             ORDER BY b.em_cod, d.g_lin', array_merge([any_actual()], $p));
} catch (Throwable $e) { error_log('erpweb despeses_imp: ' . $e->getMessage()); $err = motivo_bd($e); }
$n2 = fn($v) => $v === null || $v === '' ? '' : number_format((float)$v, 2, ',', '.');
$cols = '<colgroup><col style="width:70mm"><col style="width:24mm"><col style="width:34mm"><col style="width:24mm"><col></colgroup>'
      . '<thead><tr><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Import Diari')) . '</th><th>%</th><th>' . h(t('Subcompta')) . '</th><th>' . h(t('Nom subcompta')) . '</th></tr></thead>';
$files = []; $ant = null; $sub = 0.0; $tot = 0.0;
$tanca = function () use (&$files, &$sub) { $files[] = '<tr class="lsub"><td>' . h(t('Total diari')) . '</td><td class="n">' . h(number_format($sub, 2, ',', '.')) . '</td><td colspan="3"></td></tr>'; };
foreach ($rs as $r) {
    if ($r['em_cod'] !== $ant) { if ($ant !== null) $tanca(); $ant = $r['em_cod']; $sub = 0.0;
        $files[] = '<tr class="lgrup"><td colspan="5">' . h(t('Botiga')) . ' ' . (int)$r['em_cod'] . ' · ' . h(trim((string)$r['em_nom'])) . '</td></tr>'; }
    $pc = (int)$r['g_lin'] === 0 ? ($r['g_pct'] === null ? '' : $n2($r['g_pct']) . ' % ' . t('sobre') . ' ' . t($r['g_bas'] === 'C' ? 'Preu cost' : 'Descomptes')) : '';
    if ((int)$r['g_lin'] === 0 && $pc === '' && !$r['g_cta']) continue;   // la línia del % sense res
    $sub += (float)$r['g_imp']; $tot += (float)$r['g_imp'];
    $files[] = '<tr><td>' . h(t((string)$r['g_des'])) . '</td><td class="n">' . h($n2($r['g_imp'])) . '</td><td>' . h($pc) . '</td><td>' . h((string)$r['g_cta']) . '</td><td>' . h((string)$r['nc']) . '</td></tr>';
}
if ($ant !== null) { $tanca(); $files[] = '<tr class="ltot"><td>' . h(t('Total diari de totes')) . '</td><td class="n">' . h(number_format($tot, 2, ',', '.')) . '</td><td colspan="3"></td></tr>'; }
$cap = fn(int $pg) => '<div class="lcap"><h1>' . h($titol) . '</h1></div><div class="lemp"><b>' . h((string)(ficha_empresa()['em_nom'] ?? '')) . '</b></div>'
    . '<div class="lpag">' . h(t('Pag.')) . ' ' . $pg . '</div><table class="ll">' . $cols . '<tbody>';
$pagines = llistat_pagines($cap, $files, 50);
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="5">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol);
