<?php
// IMPRESSORES (2.149, 27/11/2026; l'usuari: «hem de tenir una pantalla d'impressores, per assignar la impressora al document, a oficina, tpv i obrador»).
// Una pàgina web no pot triar la impressora: cada ordinador amb impressores hi té el programa «fleca360 Impressió» (impressio/Impressio.cs),
// que va a buscar la feina a la cua del servidor (impagent.php). Les pàgines que imprimeixen (assets/impressio.js) miren si el seu document
// té impressora per a aquest aparell (imp_envia.php); si en té, l'envien a la cua, i si no, surt la finestra d'imprimir del navegador com sempre.
// Així també imprimeixen les tauletes i els mòbils: a la impressora d'un ordinador que tingui el programa.
// Taules a la base de l'empresa: imp_agent (ordinadors amb el programa), imp_assign (document → impressora, per aparell; 0 = tots), imp_cua (feina).
declare(strict_types=1);

/** Documents que es poden assignar: clau => [programa, nom]. La clau la posa assets/impressio.js segons la pàgina. */
// 2.164 (l'usuari: «los documentos también tendrían de tener impresora, y si están vacíos coge los generales del terminal»):
// cada programa té una impressora GENERAL (xxx_gen, la primera línia del grup); el document sense impressora fa servir la general
const IMP_DOCS = [
    'tpv_gen'      => ['TPV', 'General de la Botiga'],
    'tpv_tiquet'   => ['TPV', 'Tiquet de venda'],
    'tpv_albtic'   => ['TPV', 'Albarà del tiquet'],
    'tpv_z'        => ['TPV', 'Tancament de caixa (Z)'],
    'tpv_parcial'  => ['TPV', 'Caixa parcial'],
    'tpv_previsio' => ['TPV', 'Previsió Oficina'],
    'tpv_regul'    => ['TPV', 'Regularització / Devolucions'],
    'tpv_altres'   => ['TPV', 'Altres documents de la caixa'],
    'ofi_gen'      => ['OFI', 'General de l\'Oficina'],
    'ofi_albara'   => ['OFI', 'Albarans'],
    'ofi_factura'  => ['OFI', 'Factures'],
    'ofi_compra'   => ['OFI', 'Documents de compra'],
    'ofi_etiqueta' => ['OFI', "Etiquetes d'articles"],
    'ofi_llistat'  => ['OFI', 'Llistats'],
    'obr_gen'      => ['OBR', 'General de l\'Obrador'],
    'obr_fab'      => ['OBR', 'Fabricació i producció'],
    'obr_etiqueta' => ['OBR', 'Etiquetes de lot (fabricació)'],
    'obr_repart'   => ['OBR', 'Repartiment / Packing'],
    'obr_appcc'    => ['OBR', 'APPCC'],
];
const IMP_PROGRAMES = ['TPV' => 'Caixa', 'OFI' => 'Oficina', 'OBR' => 'Obrador'];

function imp_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    // 2.150: el MySQL del servidor no té l'hora d'aquí (NOW() anava endarrerit i l'ordinador sortia «no connectat»): la mateixa hora que el PHP
    try { ex('SET time_zone = ?', [date('P')]); } catch (Throwable $e) { error_log('erpweb imp time_zone: ' . $e->getMessage()); }
    $e = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
    ex("CREATE TABLE IF NOT EXISTS imp_agent (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(40) NOT NULL, pc VARCHAR(60) NULL, token_h CHAR(64) NULL,
        codi CHAR(6) NULL, codi_fins DATETIME NULL, imps TEXT NULL, versio VARCHAR(10) NULL, vist DATETIME NULL, ip VARCHAR(45) NULL, creat DATETIME NULL,
        demana_imps TINYINT(1) NOT NULL DEFAULT 0, KEY k_tok (token_h))$e");
    ex("CREATE TABLE IF NOT EXISTS imp_assign (ter INT NOT NULL, doc VARCHAR(20) NOT NULL, agent INT NOT NULL, imp VARCHAR(120) NOT NULL, mode CHAR(1) NOT NULL DEFAULT 'G',
        copies TINYINT NOT NULL DEFAULT 1, calaix TINYINT(1) NOT NULL DEFAULT 0, PRIMARY KEY (ter, doc))$e");
    ex("CREATE TABLE IF NOT EXISTS imp_cua (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, creat DATETIME NOT NULL, agent INT NOT NULL, imp VARCHAR(120) NOT NULL, mode CHAR(1) NOT NULL DEFAULT 'G',
        copies TINYINT NOT NULL DEFAULT 1, calaix TINYINT(1) NOT NULL DEFAULT 0, doc VARCHAR(20) NULL, ter INT NULL, usuari VARCHAR(40) NULL, titol VARCHAR(120) NULL,
        html MEDIUMTEXT NULL, text MEDIUMTEXT NULL, estat CHAR(1) NOT NULL DEFAULT 'P', enviat DATETIME NULL, fet DATETIME NULL, error VARCHAR(250) NULL, KEY k_ag (agent, estat))$e");
    // 2.466 (l'usuari: «imprimir a doble cara si/no»): per document i a la cua
    foreach (['imp_assign', 'imp_cua'] as $tb) {
        try { if (!q1("SHOW COLUMNS FROM $tb LIKE 'doble'")) ex("ALTER TABLE $tb ADD doble TINYINT(1) NOT NULL DEFAULT 0"); } catch (Throwable $e) { error_log("erpweb imp doble $tb: " . $e->getMessage()); }
    }
}

/** El programa està connectat si ha preguntat fa menys d'un minut. */
/** Opcions del desplegable d'impressora d'un document (Utilitats › Impressores i la carpeta Impressores del Terminal). */
function imp_opcions(array $agents, ?array $sel, bool $herencia, ?array $heretat): string {
    $o = '';
    // 2.164: el buit fa servir la General (o la de «Tots els aparells»); $heretat['de'] diu quina
    if ($herencia) $o .= '<option value="">— ' . h(t($heretat['de'] ?? 'com Tots els aparells')) . ($heretat ? ': ' . h($heretat['agent'] ? $heretat['imp'] : t('finestra del navegador')) : ': ' . h(t('finestra del navegador'))) . ' —</option>'
                      . '<option value="-1"' . ($sel && !(int)$sel['agent'] ? ' selected' : '') . '>' . h(t('Finestra del navegador (triar a mà)')) . '</option>';
    else $o .= '<option value="">' . h(t('Finestra del navegador (triar a mà)')) . '</option>';
    $trobat = false;
    foreach ($agents as $id => $a) {
        // 2.386: els ordinadors del programa fleca360.exe imprimeixen ells mateixos (no estan «connectats» a la cua)
        $exeAg = strncmp((string)($a['versio'] ?? ''), 'exe', 3) === 0;
        $o .= '<optgroup label="' . h($a['nom'] . ($exeAg ? ' · ' . t('programa fleca360') : (imp_connectat($a['vist']) ? '' : ' · ' . t('no connectat')))) . '">';
        foreach ($a['llista'] as $imp) { $s = $sel && (int)$sel['agent'] === $id && $sel['imp'] === $imp; $trobat = $trobat || $s; $o .= '<option value="' . $id . '|' . h($imp) . '"' . ($s ? ' selected' : '') . '>' . h($imp) . '</option>'; }
        if ($sel && (int)$sel['agent'] === $id && !$trobat && $sel['imp'] !== '') { $trobat = true; $o .= '<option value="' . $id . '|' . h($sel['imp']) . '" selected>' . h($sel['imp']) . ' (' . h(t('ja no hi és')) . ')</option>'; }
        $o .= '</optgroup>';
    }
    return $o;
}
function imp_connectat(?string $vist): bool { return $vist && strtotime($vist) > time() - 60; }

/** Impressores de cada ordinador: [id => ['nom' =>, 'imps' => [...], 'vist' =>, ...]]. */
function imp_agents(): array {
    imp_taules(); $l = [];
    foreach (q('SELECT * FROM imp_agent WHERE token_h IS NOT NULL ORDER BY nom, id') as $a) { $a['llista'] = json_decode((string)$a['imps'], true) ?: []; $l[(int)$a['id']] = $a; }
    return $l;
}

/** 2.465 (l'usuari: «las impresoras: solo puede ver las que tiene el propio terminal, de los otros terminales nada»):
 *  dels ordinadors amb impressores, només el del terminal $ter (el seu nom d'ordinador: em_agpc o em_pc = imp_agent.pc o .nom).
 *  També es deixen els que ja té assignats aquest terminal ($mantenir: ids), perquè no es perdin. $ter = 0 (Tots els aparells): tots. */
function imp_agents_de_ter(array $agents, int $ter, array $mantenir = []): array {
    if ($ter <= 0) return $agents;
    $noms = [];
    try { $t = q1('SELECT * FROM terminal WHERE em_ter = ?', [$ter]);
          foreach (['em_agpc', 'em_pc'] as $c) { $v = strtoupper(trim((string)($t[$c] ?? ''))); if ($v !== '') $noms[$v] = 1; } } catch (Throwable $e) {}
    $mant = array_flip(array_map('intval', $mantenir));
    return array_filter($agents, function ($a, $id) use ($noms, $mant) {
        return isset($mant[(int)$id]) || isset($noms[strtoupper(trim((string)($a['pc'] ?? '')))]) || isset($noms[strtoupper(trim((string)($a['nom'] ?? '')))]);
    }, ARRAY_FILTER_USE_BOTH);
}

/** 2.569: la xarxa d'una adreça, o '' si no se sap. Per internet, els ordinadors d'un mateix lloc surten amb la mateixa IP (IPv6: la mateixa /64);
 *  amb el servidor a la xarxa de casa (IP privada), la mateixa /24. */
function imp_xarxa(string $ip): string {
    $b = @inet_pton(trim($ip)); if ($b === false) return '';
    if (strlen($b) === 16 && substr($b, 0, 12) === str_repeat("\0", 10) . "\xff\xff") $b = substr($b, 12);   // IPv4 escrita com a IPv6
    if (strlen($b) === 16) return $b === inet_pton('::1') ? '' : '6:' . bin2hex(substr($b, 0, 8));
    if ($b[0] === "\x7f") return '';
    $priv = !filter_var(inet_ntop($b), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE);
    return '4:' . bin2hex($priv ? substr($b, 0, 3) : $b);
}
/** 2.569 (l'usuari: «las impresoras han de estar en la red que lo pida»), només per a la Impressió de la nit: l'ordinador del terminal i els
 *  altres de la mateixa xarxa que qui ho demana. 'propi' = el del terminal. Les altres pantalles segueixen la 2.465 (imp_agents_de_ter). */
function imp_agents_de_xarxa(array $agents, int $ter, string $ip): array {
    $propis = imp_agents_de_ter($agents, $ter); $x = imp_xarxa($ip); $l = [];
    foreach ($agents as $id => $a) { $p = isset($propis[$id]); if ($p || ($x !== '' && imp_xarxa((string)($a['ip'] ?? '')) === $x)) $l[$id] = $a + ['propi' => $p ? 1 : 0]; }
    return $l;
}

/** El terminal d'aquest aparell (la galeta tpv_disp), o 0. */
function imp_terminal_aparell(): int {
    $k = (string)($_COOKIE['tpv_disp'] ?? ''); if (!preg_match('/^[a-f0-9]{32}$/', $k)) return 0;
    try { $r = q1('SELECT em_ter FROM terminal WHERE em_disp = ? ORDER BY em_ter LIMIT 1', [$k]); } catch (Throwable $e) { return 0; }
    return $r ? (int)$r['em_ter'] : 0;
}

/** 2.164: el que fa servir un document que es deixa buit (per al text del desplegable). $as = [ter => [doc => fila]] amb els terminals 0 i $ter. */
function imp_heretat(array $as, int $ter, string $doc): ?array {
    $gen = imp_gen_de($doc); $cands = [];
    if ($ter > 0 && $doc !== $gen) $cands[] = [$ter, $gen, 'com la General del terminal'];
    if ($ter > 0) $cands[] = [0, $doc, 'com Tots els aparells'];
    if ($doc !== $gen) $cands[] = [0, $gen, 'com la General'];
    foreach ($cands as [$t, $d, $txt]) if (isset($as[$t][$d])) return $as[$t][$d] + ['de' => $txt];
    return null;
}
/** La impressora general del programa d'un document (tpv_tiquet → tpv_gen). */
function imp_gen_de(string $doc): ?string { $p = IMP_DOCS[$doc][0] ?? null; return $p ? strtolower($p) . '_gen' : null; }

/** La impressora d'un document per a un terminal. Per ordre (2.164): la del document al terminal, la General del terminal,
 *  la del document a «Tots els aparells», la General de «Tots els aparells». La primera que hi sigui mana; si és «finestra del navegador» (agent 0), res. */
function imp_de(int $ter, string $doc): ?array {
    imp_taules();
    $gen = imp_gen_de($doc);
    $docs = array_values(array_unique(array_filter([$doc, $gen])));
    $in = implode(',', array_fill(0, count($docs), '?'));
    $rs = q("SELECT s.*, a.nom agent_nom, a.vist agent_vist, a.imps agent_imps, a.versio agent_versio FROM imp_assign s LEFT JOIN imp_agent a ON a.id = s.agent AND a.token_h IS NOT NULL
             WHERE s.doc IN ($in) AND s.ter IN (?, 0) AND (s.agent = 0 OR a.id IS NOT NULL)", array_merge($docs, [$ter]));
    $pes = function (array $r) use ($doc, $ter): int { return ((int)$r['ter'] === $ter && $ter > 0 ? 0 : 2) + ($r['doc'] === $doc ? 0 : 1); };
    usort($rs, fn($x, $y) => $pes($x) <=> $pes($y));
    return isset($rs[0]) && (int)$rs[0]['agent'] > 0 ? $rs[0] : null;
}

/** Posa un document a la cua. */
/** 2.870 (l'usuari: «las impresiones todas son en vertical», «ninguna en horizontal»): si la pàgina del document és més ampla que alta
 *  (A4 apaisat, formats de FACWIN girats, llistats amples), va en un A4 vertical; si és més ample que l'A4, es fa petit fins que hi cap.
 *  Les etiquetes i els tiquets no hi entren (el seu paper és el que és). El programa d'impressió gira la pàgina només si és més ampla que alta. */
function imp_vertical(string $html, string $doc): string {
    if (in_array($doc, ['ofi_etiqueta', 'obr_etiqueta'], true) || str_starts_with($doc, 'tpv_')) return $html;
    if (!preg_match_all('/@page\s*\{[^}]*size\s*:\s*([^;}]+)/i', $html, $m)) return $html;
    $s = strtolower(trim(end($m[1])));
    $mides = ['a4' => [210, 297], 'a5' => [148, 210], 'a3' => [297, 420], 'letter' => [216, 279]];
    if (preg_match('/^(a3|a4|a5|letter)\b/', $s, $x)) { [$w, $h] = $mides[$x[1]]; if (str_contains($s, 'landscape')) [$w, $h] = [$h, $w]; }
    elseif (preg_match('/^([\d.]+)\s*mm\s+([\d.]+)\s*mm/', $s, $x)) { $w = (float)$x[1]; $h = (float)$x[2]; }
    else return $html;
    if ($w <= $h || $w < 120) return $html;   // ja és vertical, o és una etiqueta petita
    $css = '@page{size:210mm 297mm}' . ($w > 210 ? 'html{zoom:' . round(210 / $w, 4) . '}' : '');
    $st = '<style>' . $css . '</style>';
    return stripos($html, '</head>') !== false ? preg_replace('~</head>~i', $st . '</head>', $html, 1) : $st . $html;
}
function imp_a_la_cua(array $as, string $doc, int $ter, string $html, string $text, string $titol, string $usuari = ''): int {
    imp_taules();
    if ((string)$as['mode'] !== 'T') $html = imp_vertical($html, $doc);   // 2.870
    ex('INSERT INTO imp_cua (creat, agent, imp, mode, copies, calaix, doble, doc, ter, usuari, titol, html, text) VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
       [(int)$as['agent'], (string)$as['imp'], (string)$as['mode'], max(1, (int)$as['copies']), (int)$as['calaix'], (int)($as['doble'] ?? 0), $doc, $ter, mb_substr($usuari, 0, 40), mb_substr($titol, 0, 120), $html, $text]);
    $id = (int)db()->lastInsertId();
    // neteja: la feina acabada de fa més de 7 dies (i el contingut de la de fa més d'1 dia)
    // 2.162 (l'usuari: «el detalle de las impresiones… un mes»): les línies es guarden 40 dies; el contingut dels que han fallat, 7 dies
    if ($id % 50 === 0) { try { ex('DELETE FROM imp_cua WHERE creat < NOW() - INTERVAL 40 DAY'); ex("UPDATE imp_cua SET html = NULL, text = NULL WHERE estat IN ('F', 'E') AND creat < NOW() - INTERVAL 7 DAY"); } catch (Throwable $e) {} }
    return $id;
}

/** Pàgina de prova per a una impressora. */
function imp_pagina_prova(string $agent, string $imp, string $mode): array {
    $ara = date('d/m/Y H:i:s');
    $html = '<!doctype html><html><head><meta charset="utf-8"><style>@page{size:A4;margin:15mm}body{font:16px Arial}h1{color:#c46a10}</style></head><body>'
          . '<h1>fleca360 · ' . h(t('Prova d\'impressió')) . '</h1><p>' . h(t('Ordinador')) . ': <b>' . h($agent) . '</b><br>' . h(t('Impressora')) . ': <b>' . h($imp) . '</b><br>' . h($ara) . '</p>'
          . '<p>' . h(t('Si llegeixes això, aquesta impressora ja rep els documents de fleca360.')) . '</p></body></html>';
    $text = "fleca360 - PROVA D'IMPRESSIO\n" . str_repeat('-', 32) . "\nOrdinador: $agent\nImpressora: $imp\n$ara\n" . str_repeat('-', 32) . "\nAquesta impressora ja rep\nels tiquets de fleca360.\n";
    return [$html, $text];
}
