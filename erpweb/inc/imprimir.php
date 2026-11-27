<?php
// Dades dels documents per al motor d'impressió (inc/qr2.php): albarans de venda amb el format de cada client (com FACWIN).
declare(strict_types=1);
require_once __DIR__ . '/qr2.php';

/** Format (fitxer .QR2) i còpies del document d'un client: tipus 'alb' (cli_impa/cli_ncop), 'fac' (cli_impf/cli_ncop1), 'ent' (cli_impe/cli_nce), 'res' (cli_impr/cli_ncopr). */
function imp_format_client(int $cli, string $tipus = 'alb'): array {
    [$cImp, $cCop, $marca] = ['alb' => ['cli_impa', 'cli_ncop', 'g_alb'], 'fac' => ['cli_impf', 'cli_ncop1', 'g_fac'], 'ent' => ['cli_impe', 'cli_nce', 'g_alb'], 'res' => ['cli_impr', 'cli_ncopr', 'g_alb']][$tipus] ?? ['cli_impa', 'cli_ncop', 'g_alb'];
    $c = q1("SELECT `$cImp` i, `$cCop` n FROM clients WHERE cli_cod = ?", [$cli]);
    $g = $c && $c['i'] ? q1('SELECT g_cod, g_des, g_dbf FROM gimpres WHERE g_cod = ?', [(int)$c['i']]) : null;
    if (!$g) $g = q1("SELECT g_cod, g_des, g_dbf FROM gimpres WHERE `$marca` = 1 ORDER BY g_cod LIMIT 1");   // el primer impres d'aquest tipus
    return ['g' => $g, 'copies' => max(1, (int)($c['n'] ?? 1))];
}
/** 2.152: clau de document amb el seu exercici («2025.A123») o sola («A123» = l'exercici de treball) → [any, clau]. */
function imp_any_clau(int $any, string $k): array {
    if (preg_match('/^(\d{4})\.([A-Za-z0-9]+)$/', $k, $m)) return [(int)$m[1], $m[2]];
    return [$any, (string)preg_replace('/[^A-Za-z0-9]/', '', $k)];
}
/** Un albarà de venda preparat per al motor: datasets per nom de taula de FACWIN i línies. */
function imp_doc_albara(int $any, string $k, string $tc = 'albcab', string $tl = 'alblin'): ?array {   // 2.151: també comandes (comcab/comlin)
    $cab = q1("SELECT * FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [$any, $k]); if (!$cab) return null;
    $lin = q("SELECT * FROM `$tl` WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", [$any, $k]);
    $cli = q1('SELECT * FROM clients WHERE cli_cod = ?', [(int)$cab['alb_cli']]) ?? [];
    $emp = ficha_empresa() ?? [];
    $pago = $cab['alb_pago'] ? (q1('SELECT * FROM fpago WHERE g_cod = ?', [(int)$cab['alb_pago']]) ?? []) : [];
    $arts = [];
    $codis = array_values(array_unique(array_filter(array_map(fn($l) => (int)$l['lin_art'], $lin))));
    if ($codis) foreach (q('SELECT * FROM articles WHERE art_cod IN (' . implode(',', array_fill(0, count($codis), '?')) . ')', $codis) as $a) $arts[(int)$a['art_cod']] = $a;
    $baixa = fn(array $r) => array_change_key_case($r, CASE_LOWER);
    return [
        'ds' => ['albcab' => $baixa($cab), 'albaran' => $baixa($cab), 'clients' => $baixa($cli), 'clientes' => $baixa($cli), 'empresa' => $baixa($emp), 'fpago' => $baixa($pago)],
        'linies' => array_map($baixa, $lin),
        'ds_linia' => fn(array $l) => ['articulos' => $arts[(int)($l['lin_art'] ?? 0)] ?? [], 'articles' => $arts[(int)($l['lin_art'] ?? 0)] ?? []],
        'cli' => (int)$cab['alb_cli'], 'nom' => $cab['alb_serie'] . '-' . $cab['alb_num'],
    ];
}
/**
 * HTML d'impressió d'uns quants albarans (tots en un sol treball, cada un amb el format i les còpies del seu client).
 * Torna null si cap client té format disponible (aleshores es fa servir la impressió senzilla).
 */
function imp_albarans(int $any, array $claus, ?string $forçaFormat = null, string $tipus = 'alb', ?callable $filtre = null, string $tc = 'albcab', string $tl = 'alblin'): ?array {
    $grups = []; $falten = [];
    foreach ($claus as $k) {
        [$anyK, $k] = imp_any_clau($any, (string)$k);   // 2.152: «2025.A123» = document d'un altre exercici
        $d = imp_doc_albara($anyK, $k, $tc, $tl); if (!$d) continue;
        if ($filtre) { $d['linies'] = array_values(array_filter($d['linies'], $filtre)); if (!$d['linies']) continue; }   // p. ex. Ordre d'Entrega: només les línies del grup
        $f = imp_format_client($d['cli'], $tipus);
        $fitxer = $forçaFormat !== null ? $forçaFormat : ($f['g'] ? (string)$f['g']['g_dbf'] : null);   // format guardat a la base (formats_qr2)
        if (!$fitxer || qr2_format($fitxer) === null) { $falten[] = $f['g']['g_dbf'] ?? '?'; continue; }
        $grups[] = [$fitxer, $d, $forçaFormat !== null ? 1 : $f['copies']];
    }
    if (!$grups) return ['pagines' => [], 'falten' => array_values(array_unique($falten))];
    $pagines = []; $ample = 0; $alt = 0; $cache = [];
    foreach ($grups as [$fitxer, $d, $copies]) {
        $cache[$fitxer] ??= qr2_llegir((string)qr2_format($fitxer));
        $r = qr2_html($cache[$fitxer], [$d], $copies);
        $pagines = array_merge($pagines, $r['pagines']); $ample = max($ample, $r['ample']); $alt = max($alt, $r['alt']);
    }
    return ['pagines' => $pagines, 'ample' => $ample, 'alt' => $alt, 'falten' => array_values(array_unique($falten))];
}
