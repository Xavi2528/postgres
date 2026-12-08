<?php
// LOTS I SACS DE MATÈRIA PRIMERA (ERP 2.628, 08/12/2026). Normes de l'usuari:
//   - tota la matèria primera entra amb LOT i CADUCITAT (taula lotes de FACWIN: lin_clave = albarà de compra, lin_nl = línia);
//   - cada sac porta l'ETIQUETA de la seva línia («A123.2.26» = albarà A123, línia 2, any 26; totes iguals per als sacs de la mateixa línia);
//   - cada OBRADOR té els seus sacs actius: en llegir-ne un de nou, l'anterior de la mateixa matèria es dona per ACABAT («Darlo por acabado»)
//     i el que encara hi constava surt de l'estoc com a MERMA. Obrir un sac no canvia l'estoc: el canvien les fórmules;
//   - fabricar resta del sac actiu i en guarda el lot (taula fab_lot). Si el sac s'acaba a mitges, es reparteix entre els dos i es guarden tots dos lots;
//   - sense sac actiu NO s'atura la fabricació: s'avisa en vermell, surt del magatzem (com sempre) i queda marcat SENSE LOT.
// Les línies del document de consum (albml) no es toquen mai: el repartiment per lots és a part, a fab_lot (fab_pesada va per la posició de la línia).
// Carregar-lo DESPRÉS d'inc/obrador.php i (si cal) d'inc/botiga_pont.php.
declare(strict_types=1);

/** Taules i columnes. SEMPRE abans d'obrir una transacció (CREATE i ALTER la tancarien). */
function lot_taules(): void {
    static $fet = false; if ($fet) return;   // no a la sessió: en canviar d'empresa la base és una altra
    try { q1('SELECT resta FROM materia LIMIT 1'); q1('SELECT pend FROM fab_lot LIMIT 1'); $fet = true; return; } catch (PDOException $e) {}   // ja hi són
    ex('CREATE TABLE IF NOT EXISTS materia (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, art INT NOT NULL, des VARCHAR(35) NULL, alb_any SMALLINT NOT NULL, alb_clave VARCHAR(12) NOT NULL,
        lin_num INT NOT NULL, prov INT NULL, lot VARCHAR(35) NULL, cad DATE NULL, env DECIMAL(15,4) NULL, alm INT NULL, obr INT NULL, obert DATETIME NULL, treb INT NULL,
        actiu TINYINT(1) NOT NULL DEFAULT 1, tancat DATETIME NULL, KEY k_actiu (actiu, art), KEY k_alb (alb_any, alb_clave, lin_num)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    // cont = el que porta el sac · resta = el que en queda · merma = el que hi quedava en donar-lo per acabat (i el seu document, sèrie F) · tanca_id = el sac que l'ha fet acabar
    if (!q1("SHOW COLUMNS FROM materia LIKE 'resta'")) {
        ex('ALTER TABLE materia ADD COLUMN cont DECIMAL(15,4) NULL, ADD COLUMN resta DECIMAL(15,4) NULL, ADD COLUMN merma DECIMAL(15,4) NOT NULL DEFAULT 0,
            ADD COLUMN merma_any SMALLINT NULL, ADD COLUMN merma_clave VARCHAR(12) NULL, ADD COLUMN tanca_id INT NULL');
        ex('UPDATE materia SET cont = env, resta = env WHERE actiu = 1');
    }
    // de quin sac (lot) ha sortit cada matèria de cada fabricació. materia NULL = SENSE LOT; pend = 1: el sac es va acabar a mitges (va al proper sac que es llegeixi)
    ex('CREATE TABLE IF NOT EXISTS fab_lot (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, `any` SMALLINT NOT NULL, fab_clave VARCHAR(12) NOT NULL, lin INT NOT NULL, art INT NOT NULL, obr INT NULL,
        can DECIMAL(15,4) NOT NULL, materia INT NULL, alb_any SMALLINT NULL, alb_clave VARCHAR(12) NULL, alb_lin INT NULL, lot VARCHAR(35) NULL, cad DATE NULL, pend TINYINT(1) NOT NULL DEFAULT 0,
        creat DATETIME NULL, KEY k_fab (`any`, fab_clave), KEY k_mat (materia), KEY k_lot (lot), KEY k_alb (alb_any, alb_clave, alb_lin)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $fet = true;
}
function lot_ara(): string { return date('Y-m-d H:i:s'); }
function lot_data($d): ?string { $d = trim((string)$d); return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $d : null; }
function lot_net($s): string { return mb_substr(trim((string)preg_replace('/[\x00-\x1F\s]+/u', ' ', (string)$s)), 0, 35); }
function lot_dma(?string $d): string { return $d ? substr($d, 8, 2) . '/' . substr($d, 5, 2) . '/' . substr($d, 2, 2) : ''; }
function lot_q3($v): string { return rtrim(rtrim(number_format((float)$v, 3, ',', ''), '0'), ','); }
/** El codi de l'etiqueta dels sacs: albarà.línia.any (l'any evita confondre l'A123 d'enguany amb el de l'any passat). */
function lot_codi(int $y, string $k, int $n): string { return $k . '.' . $n . '.' . sprintf('%02d', $y % 100); }

/** Codi de fàbrica GS1 (el que porten molts sacs): article (01/02), lot (10) i caducitat (17, o 15 = consum preferent). null = no ho és.
 *  El mateix al navegador: assets/lot.js (si es canvia aquí, s'ha de canviar allà). */
function lot_gs1(string $c): ?array {
    $c = (string)preg_replace('/^\][A-Za-z]\d/', '', trim($c, " \t\r\n")); $v = [];
    if (preg_match('/^\(\d{2,4}\)/', $c)) { preg_match_all('/\((\d{2,4})\)([^(]*)/', $c, $mm, PREG_SET_ORDER); foreach ($mm as $m) $v[$m[1]] = trim($m[2], " \x1d"); }
    else {
        if (preg_match('/^0[12](\d{14})/', $c, $m)) { if (!lot_gtin_ok($m[1])) return null; }
        elseif (!preg_match('/^1[57]\d{6}10./', $c) && !preg_match('/^00\d{18}./', $c)) return null;
        $fix = ['00' => 18, '01' => 14, '02' => 14, '11' => 6, '12' => 6, '13' => 6, '15' => 6, '16' => 6, '17' => 6, '20' => 2];
        for ($i = 0, $n = strlen($c); $i < $n;) {
            if ($c[$i] === "\x1d") { $i++; continue; }
            $a = substr($c, $i, 2);
            if (isset($fix[$a])) { $v[$a] = substr($c, $i + 2, $fix[$a]); $i += 2 + $fix[$a]; continue; }
            if (preg_match('/^3[1-6]/', $a)) { $i += 10; continue; }                                   // pesos i mides: 4 + 6
            $l = in_array($a, ['10', '21', '22', '30', '37'], true) ? 2 : (preg_match('/^(24|25|40|41|42)/', $a) ? 3 : 0); if (!$l) break;
            $f = strpos($c, "\x1d", $i); $f = $f === false ? $n : $f; $v[substr($c, $i, $l)] = substr($c, $i + $l, $f - $i - $l); $i = $f + 1;
        }
    }
    $cad = null;
    foreach (['17', '15'] as $a) if (!$cad && preg_match('/^(\d{2})(\d{2})(\d{2})$/', $v[$a] ?? '', $m) && (int)$m[2] >= 1 && (int)$m[2] <= 12)
        $cad = lot_data(sprintf('20%s-%s-%s', $m[1], $m[2], $m[3] === '00' ? date('t', (int)strtotime("20$m[1]-$m[2]-01")) : $m[3]));
    $o = ['gtin' => $v['01'] ?? $v['02'] ?? '', 'lot' => lot_net($v['10'] ?? ''), 'cad' => $cad];
    return $o['gtin'] === '' && $o['lot'] === '' && !$cad ? null : $o;
}
function lot_gtin_ok(string $g): bool { if (!preg_match('/^\d{14}$/', $g)) return false; $s = 0; for ($i = 0; $i < 13; $i++) $s += (int)$g[$i] * ($i % 2 ? 1 : 3); return (10 - $s % 10) % 10 === (int)$g[13]; }
/** Articles amb aquest codi de barres (el de la fitxa o el del proveïdor), amb zeros davant o sense. */
function lot_articles_codi(string $c): array {
    $c = trim($c); if ($c === '') return []; $cs = array_values(array_unique(array_filter([$c, ltrim($c, '0')], fn($x) => $x !== ''))); $in = implode(',', array_fill(0, count($cs), '?'));
    $o = []; foreach (q("SELECT art_cod FROM articles WHERE TRIM(art_bar) IN ($in) UNION SELECT art_cod FROM artprov WHERE TRIM(art_cfab) IN ($in)", array_merge($cs, $cs)) as $r) $o[] = (int)$r['art_cod'];
    return array_values(array_unique($o));
}
/** Matèries primeres: els articles que surten en alguna fórmula (no les despeses G). A les compres se'ls demana el lot (s'avisa, mai s'atura). */
function lot_materies(): array {
    try { return array_map(fn($r) => (int)$r['a'], q("SELECT DISTINCT lin_art a FROM forlin WHERE lin_art IS NOT NULL AND COALESCE(lin_car, '') <> 'G'")); } catch (Throwable $e) { return []; }
}

// ============ ENTRADA: lot i caducitat de cada línia de l'albarà de compra ============
/** [línia => ['lot', 'cad', 'n']] (n > 1: una línia vinguda de FACWIN amb diversos lots; no es toca). */
function lot_de_compra(int $any, string $k): array {
    $o = []; if ($k === '') return $o;
    foreach (q('SELECT lin_nl, lin_lot, lin_fec FROM lotes WHERE lin_any = ? AND lin_clave = ? AND lin_nl IS NOT NULL ORDER BY lin_num', [(string)$any, $k]) as $r) {
        $n = (int)$r['lin_nl']; if (isset($o[$n])) { $o[$n]['n']++; $o[$n]['lot'] .= ' + ' . trim((string)$r['lin_lot']); } else $o[$n] = ['lot' => trim((string)$r['lin_lot']), 'cad' => $r['lin_fec'] ?: null, 'n' => 1];
    }
    return $o;
}
/** Un albarà amb lots o amb sacs oberts conserva el NÚMERO de cada línia (és a l'etiqueta enganxada als sacs); les línies noves van al final.
 *  Sense lots, 1..n com sempre. $ls: cada línia amb 'num' i 'ant' (el número que tenia, 0 = nova). Dins de la transacció, abans d'esborrar les línies. */
function lot_numera(int $any, string $k, array $ls): array {
    $m1 = (int)(q1('SELECT MAX(lin_nl) m FROM lotes WHERE lin_any = ? AND lin_clave = ?', [(string)$any, $k])['m'] ?? 0);
    $m2 = (int)(q1('SELECT MAX(lin_num) m FROM materia WHERE alb_any = ? AND alb_clave = ?', [$any, $k])['m'] ?? 0);
    if (!$m1 && !$m2) return $ls;
    $hi = []; foreach (q('SELECT lin_num FROM albml WHERE `any` = ? AND lin_clave = ?', [$any, $k]) as $r) $hi[(int)$r['lin_num']] = true;
    $max = max($m1, $m2, $hi ? max(array_keys($hi)) : 0);
    foreach ($ls as &$l) { $a = (int)($l['ant'] ?? 0); if ($a && isset($hi[$a])) { $l['num'] = $a; unset($hi[$a]); } else $l['num'] = ++$max; } unset($l);
    return $ls;
}
/** Desa els lots de l'albarà. $ls: num, art, des, uni, env, can, lot, cad. Dins de la transacció, quan les línies ja hi són. */
function lot_desa_compra(int $any, string $k, array $ls): void {
    $per = []; foreach ($ls as $l) $per[(int)$l['num']] = $l;
    foreach (q('SELECT DISTINCT lin_num, art FROM materia WHERE alb_any = ? AND alb_clave = ?', [$any, $k]) as $m)   // traçabilitat: una línia amb sacs oberts no es pot treure
        if ((int)($per[(int)$m['lin_num']]['art'] ?? 0) !== (int)$m['art']) throw new RuntimeException(sprintf(t('De la línia %d ja s\'han obert sacs: no es pot treure ni canviar-ne l\'article.'), (int)$m['lin_num']));
    $hi = []; foreach (q('SELECT lin_num, lin_nl FROM lotes WHERE lin_any = ? AND lin_clave = ? AND lin_nl IS NOT NULL', [(string)$any, $k]) as $r) $hi[(int)$r['lin_nl']][] = (int)$r['lin_num'];
    $seg = (int)(q1('SELECT MAX(lin_num) m FROM lotes WHERE lin_any = ? AND lin_clave = ?', [(string)$any, $k])['m'] ?? 0);
    foreach ($hi as $nl => $ns) if (!isset($per[$nl])) ex('DELETE FROM lotes WHERE lin_any = ? AND lin_clave = ? AND lin_nl = ?', [(string)$any, $k, $nl]);
    foreach ($per as $n => $l) {
        $ns = $hi[$n] ?? []; if (count($ns) > 1) continue;
        $lot = lot_net($l['lot'] ?? ''); $cad = lot_data($l['cad'] ?? '');
        if (!$l['art'] || ($lot === '' && !$cad)) { if ($ns) ex('DELETE FROM lotes WHERE lin_any = ? AND lin_clave = ? AND lin_nl = ?', [(string)$any, $k, $n]); $lot = ''; $cad = null; }
        elseif ($ns) ex('UPDATE lotes SET lin_art = ?, lin_des = ?, lin_uni = ?, lin_env = ?, lin_can = ?, lin_lot = ?, lin_fec = ? WHERE lin_any = ? AND lin_clave = ? AND lin_num = ?',
                        [$l['art'], mb_substr((string)$l['des'], 0, 35), $l['uni'], $l['env'], $l['can'], $lot ?: null, $cad, (string)$any, $k, $ns[0]]);
        else ex('INSERT INTO lotes (lin_any, lin_clave, lin_num, lin_nl, lin_art, lin_des, lin_uni, lin_env, lin_can, lin_lot, lin_fec) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [(string)$any, $k, ++$seg, $n, $l['art'], mb_substr((string)$l['des'], 0, 35), $l['uni'], $l['env'], $l['can'], $lot ?: null, $cad]);
        // lot corregit després d'obrir-ne sacs: també als sacs i a les fabricacions
        ex('UPDATE materia SET lot = ?, cad = ? WHERE alb_any = ? AND alb_clave = ? AND lin_num = ?', [$lot ?: null, $cad, $any, $k, $n]);
        ex('UPDATE fab_lot SET lot = ?, cad = ? WHERE alb_any = ? AND alb_clave = ? AND alb_lin = ?', [$lot ?: null, $cad, $any, $k, $n]);
    }
}
/** En esborrar l'albarà: també els seus lots; si ja se n'han obert sacs, no es pot (traçabilitat). Dins de la transacció. */
function lot_esborra_compra(int $any, string $k): void {
    if (q1('SELECT 1 x FROM materia WHERE alb_any = ? AND alb_clave = ? LIMIT 1', [$any, $k])) throw new RuntimeException(t('D\'aquest albarà ja s\'han obert sacs: no es pot esborrar (traçabilitat).'));
    ex('DELETE FROM lotes WHERE lin_any = ? AND lin_clave = ?', [(string)$any, $k]);
}

// ============ SACS ============
const LOT_SQL_LINIA = 'SELECT l.`any` y, l.lin_clave k, l.lin_num n, c.alb_serie s, c.alb_num nd, l.lin_art a, l.lin_des d, l.lin_uni uni, l.lin_env env, l.lin_can can, l.lin_alm alm, c.alb_fec f, c.alb_cli p, v.g_des pd,
    t.lin_lot lot, t.lin_fec cad, (SELECT COUNT(*) FROM materia m WHERE m.alb_any = l.`any` AND m.alb_clave = l.lin_clave AND m.lin_num = l.lin_num) oberts
    FROM albml l JOIN albmc c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave LEFT JOIN proveed v ON v.g_cod = c.alb_cli
    LEFT JOIN lotes t ON t.lin_any = CAST(l.`any` AS CHAR) AND t.lin_clave = l.lin_clave AND (t.lin_nl = l.lin_num OR (t.lin_nl IS NULL AND t.lin_art = l.lin_art))';
function lot_arregla(array $l): array { $l['cont'] = lot_contingut($l); $l['sacs'] = lot_sacs($l, $l['cont']); $l['codi'] = lot_codi((int)$l['y'], (string)$l['k'], (int)$l['n']); return $l; }
/** Línia d'un albarà de compra amb el seu lot, la caducitat, el que porta cada sac i quants se n'han obert. */
function lot_linia(int $y, string $k, int $n): ?array { $l = q1(LOT_SQL_LINIA . ' WHERE l.`any` = ? AND l.lin_clave = ? AND l.lin_num = ? LIMIT 1', [$y, $k, $n]); return $l ? lot_arregla($l) : null; }
/** El que porta un sac: l'envàs de la línia; si no en té, el del proveïdor; si no, quantitat / caixes; si no, tota la línia és un sol envàs. Mai més del que ha entrat. */
function lot_contingut(array $l): float {
    $can = (float)$l['can']; $e = (float)($l['env'] ?? 0);
    if ($e <= 0) $e = (float)(q1('SELECT MAX(COALESCE(art_cenv, 0)) e FROM artprov WHERE art_cod = ? AND art_prov = ?', [(int)$l['a'], (int)$l['p']])['e'] ?? 0);
    if ($e <= 0 && (float)($l['uni'] ?? 0) > 0) $e = $can / (float)$l['uni'];
    return round($e > 0 && $e < $can ? $e : $can, 4);
}
function lot_sacs(array $l, ?float $c = null): int { $c ??= lot_contingut($l); return $c > 0 ? max(1, (int)ceil(round((float)$l['can'] / $c, 3))) : 0; }

/** Document de la MERMA d'un sac acabat (sèrie F, la matèria en negatiu al magatzem del sac), sempre igual a materia.merma: es fa, es corregeix o s'esborra. Dins de la transacció. */
function lot_merma(int $id, float $q): void {
    $m = q1('SELECT * FROM materia WHERE id = ?', [$id]); if (!$m) return;
    $q = round($q, 4); if ($q < 0.0005) $q = 0.0;
    $y = (int)$m['merma_any']; $k = (string)$m['merma_clave']; $num = 0; $ref = 'SAC' . $id;
    if ($k !== '') {   // el document d'abans, només si encara és el d'aquest sac
        $c = q1('SELECT alb_num FROM albmc WHERE `any` = ? AND alb_clave = ? AND alb_veh = ?', [$y, $k, $ref]);
        if ($c) { $num = (int)$c['alb_num']; ex('DELETE FROM albml WHERE `any` = ? AND lin_clave = ?', [$y, $k]); ex('DELETE FROM albmc WHERE `any` = ? AND alb_clave = ?', [$y, $k]); }
    }
    if ($q > 0) {
        if (!$num) { $y = (int)date('Y'); $num = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmc WHERE `any` = ? AND alb_serie = 'F' FOR UPDATE", [$y])['n'] ?? 1); $k = 'F' . $num; }
        $a = q1('SELECT COALESCE(art_pcom, 0) pcom, art_gru FROM articles WHERE art_cod = ?', [(int)$m['art']]); $pre = (float)($a['pcom'] ?? 0); $imp = -round($q * $pre, 2);
        $fec = $m['tancat'] && (int)substr((string)$m['tancat'], 0, 4) === $y ? substr((string)$m['tancat'], 0, 10) : date('Y-m-d'); $prov = (int)($m['obr'] ?: $m['prov']);
        ex("INSERT INTO albmc (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_fecf, alb_tip, alb_veh, alb_ref, alb_dto, alb_des, alb_bru1, alb_bim1, alb_iva1, alb_tiva1, alb_pts) VALUES (?,?,?,'F',?,?,?,'F',?,?,0,0,?,?,0,0,?)",
           [$y, $k, $num, $prov, $fec, $fec, $ref, mb_substr('MERMA SAC ' . $m['alb_clave'] . '.' . $m['lin_num'], 0, 30), $imp, $imp, $imp]);
        ex("INSERT INTO albml (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm) VALUES (?,?,1,'F',?,?,?,?,?,0,0,?,?,?,?,?)",
           [$y, $k, $num, (int)$m['art'], (string)$m['des'], -$q, $pre, $imp, $fec, $prov, $a['art_gru'] ?? null, (int)$m['alm'] ?: 1]);
    }
    if (function_exists('botiga_sessio') && botiga_sessio()) botiga_stock([(int)$m['art'] => (float)$m['merma'] - $q]);   // des de la caixa: també al stock de la botiga
    ex('UPDATE materia SET merma = ?, merma_any = ?, merma_clave = ? WHERE id = ?', [$q, $q > 0 ? $y : null, $q > 0 ? $k : null, $id]);
}
/** Dona un sac per ACABAT: el que encara hi constava passa a merma. $per = el sac nou que l'ha fet acabar. */
function lot_acaba(array $m, ?int $per): void {
    ex('UPDATE materia SET actiu = 0, tancat = ?, tanca_id = ?, resta = 0 WHERE id = ?', [lot_ara(), $per, (int)$m['id']]);
    lot_merma((int)$m['id'], max(0.0, (float)$m['resta']));
}
/** OBRIR un sac: queda actiu, l'anterior de la mateixa matèria i obrador s'acaba, i el que va quedar a mitges (pend) surt d'aquest. Dins d'una transacció. Torna ['id', 'abans' => [...]]. */
function lot_obre(array $l, int $obr, int $alm, ?int $treb): array {
    if ((float)$l['can'] <= 0 || !(int)$l['a']) throw new RuntimeException(t('Aquesta línia no és una entrada de mercaderia.'));
    $cont = lot_contingut($l);
    ex('INSERT INTO materia (art, des, alb_any, alb_clave, lin_num, prov, lot, cad, env, alm, obr, obert, treb, actiu, cont, resta, merma) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1,?,?,0)',
       [(int)$l['a'], mb_substr((string)$l['d'], 0, 35), (int)$l['y'], $l['k'], (int)$l['n'], (int)$l['p'] ?: null, $l['lot'] ?: null, $l['cad'] ?: null, $l['env'], $alm ?: ((int)$l['alm'] ?: null), $obr ?: null, lot_ara(), $treb, $cont, $cont]);
    $id = (int)db()->lastInsertId(); $abans = [];
    foreach (q('SELECT * FROM materia WHERE actiu = 1 AND art = ? AND COALESCE(obr, ?) = ? AND id <> ? FOR UPDATE', [(int)$l['a'], $obr, $obr, $id]) as $m) { lot_acaba($m, $id); $abans[] = ['codi' => lot_codi((int)$m['alb_any'], (string)$m['alb_clave'], (int)$m['lin_num']), 'resta' => (float)$m['resta']]; }
    // el sac d'abans es va acabar a mitja fabricació (darreres 24 h): la part que faltava surt d'aquest
    $queda = $cont;
    foreach (q('SELECT * FROM fab_lot WHERE pend = 1 AND materia IS NULL AND art = ? AND COALESCE(obr, 0) = ? AND creat >= ? ORDER BY id FOR UPDATE', [(int)$l['a'], $obr, date('Y-m-d H:i:s', time() - 86400)]) as $r) {
        if ($queda < 0.00005) break; $t = round(min($queda, (float)$r['can']), 4); $queda = round($queda - $t, 4);
        ex('UPDATE fab_lot SET can = ?, materia = ?, alb_any = ?, alb_clave = ?, alb_lin = ?, lot = ?, cad = ? WHERE id = ?', [$t, $id, (int)$l['y'], $l['k'], (int)$l['n'], $l['lot'] ?: null, $l['cad'] ?: null, (int)$r['id']]);
        if ((float)$r['can'] - $t > 0.00005) lot_apunta(['can' => round((float)$r['can'] - $t, 4), 'materia' => null] + $r);
    }
    ex('UPDATE materia SET resta = ?, actiu = ?, tancat = ? WHERE id = ?', [$queda, $queda > 0 ? 1 : 0, $queda > 0 ? null : lot_ara(), $id]);
    return ['id' => $id, 'abans' => $abans];
}
/** DESFER l'obertura d'un sac: desapareix i l'anterior torna a estar actiu amb el que hi quedava. Si ja se n'ha fabricat, no es pot. Dins d'una transacció. */
function lot_desfes(int $id): array {
    $m = q1('SELECT * FROM materia WHERE id = ? FOR UPDATE', [$id]); if (!$m) throw new RuntimeException(t('Aquest sac ja no hi és.'));
    if (q1('SELECT 1 x FROM fab_lot WHERE materia = ? AND pend = 0 LIMIT 1', [$id])) throw new RuntimeException(t('Ja s\'ha fabricat amb aquest sac: no es pot desfer.'));
    if (q1('SELECT 1 x FROM materia WHERE art = ? AND COALESCE(obr, 0) = COALESCE(?, 0) AND id > ? LIMIT 1', [(int)$m['art'], $m['obr'], $id])) throw new RuntimeException(t('Després se n\'ha obert un altre: desfés primer el darrer.'));
    if ((float)$m['merma'] > 0) lot_merma($id, 0);
    ex('UPDATE fab_lot SET materia = NULL, alb_any = NULL, alb_clave = NULL, alb_lin = NULL, lot = NULL, cad = NULL WHERE materia = ?', [$id]);
    ex('DELETE FROM materia WHERE id = ?', [$id]);
    foreach (q('SELECT * FROM materia WHERE tanca_id = ? ORDER BY id FOR UPDATE', [$id]) as $a) lot_torna_activa($a);
    return $m;
}
function lot_torna_activa(array $a): void { $q = (float)$a['merma']; lot_merma((int)$a['id'], 0); ex('UPDATE materia SET actiu = 1, tancat = NULL, tanca_id = NULL, resta = ? WHERE id = ?', [$q, (int)$a['id']]); }

// ============ FABRICAR: d'on surt cada matèria ============
function lot_apunta(array $r): void {
    $amb = !empty($r['materia']);
    ex('INSERT INTO fab_lot (`any`, fab_clave, lin, art, obr, can, materia, alb_any, alb_clave, alb_lin, lot, cad, pend, creat) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
       [(int)$r['any'], $r['fab_clave'], (int)$r['lin'], (int)$r['art'], $r['obr'] ?: null, round((float)$r['can'], 4), $amb ? (int)$r['materia'] : null, $amb ? $r['alb_any'] : null, $amb ? $r['alb_clave'] : null,
        $amb ? $r['alb_lin'] : null, $amb ? ($r['lot'] ?: null) : null, $amb ? ($r['cad'] ?: null) : null, (int)($r['pend'] ?? 0), $r['creat'] ?? lot_ara()]);
}
/** Torna a un sac el que una fabricació ja no gasta. Si el sac ja està acabat, és merma; si s'havia buidat sol i no n'hi ha cap altre d'actiu, torna a estar actiu. */
function lot_torna(int $id, float $q): void {
    $m = q1('SELECT * FROM materia WHERE id = ? FOR UPDATE', [$id]); if (!$m || $q < 0.00005) return;
    if ((int)$m['actiu']) { ex('UPDATE materia SET resta = ? WHERE id = ?', [round((float)$m['resta'] + $q, 4), $id]); return; }
    $altre = q1('SELECT 1 x FROM materia WHERE actiu = 1 AND art = ? AND COALESCE(obr, 0) = COALESCE(?, 0) LIMIT 1', [(int)$m['art'], $m['obr']]);
    if (!$altre && !$m['tanca_id'] && (float)$m['merma'] < 0.0005) { ex('UPDATE materia SET actiu = 1, tancat = NULL, resta = ? WHERE id = ?', [round($q, 4), $id]); return; }
    lot_merma($id, (float)$m['merma'] + $q);
}
/** Reparteix les matèries PESADES d'una fabricació entre els sacs. $ls: ['lin', 'a', 'd', 'can' (positiu)]. Dins de la transacció de la fabricació.
 *  - tornar a desar: es respecten els sacs que ja tenia (no els d'ara); el que sobra torna al seu sac i el que falta surt del sac actiu;
 *  - $segons = el que fa que es pesa: si mentrestant s'ha canviat de sac, primer el que quedava de l'anterior i la resta del nou (tots dos lots).
 *  Torna els avisos: ['a', 'd', 'can', 'mig'] de cada matèria sense sac actiu (mig = el sac s'ha acabat a mitges). $ls buit = la fabricació s'esborra. */
function lot_consum(int $any, string $k, int $obr, array $ls, int $segons = 0): array {
    $bossa = []; foreach (q('SELECT * FROM fab_lot WHERE `any` = ? AND fab_clave = ? ORDER BY id FOR UPDATE', [$any, $k]) as $r) if ($r['materia']) $bossa[(int)$r['art']][] = $r;
    ex('DELETE FROM fab_lot WHERE `any` = ? AND fab_clave = ?', [$any, $k]);
    $av = []; $des = date('Y-m-d H:i:s', time() - max(0, min(43200, $segons)));
    foreach ($ls as $l) {
        $a = (int)$l['a']; $falta = round((float)$l['can'], 4); $tret = false; $base = ['any' => $any, 'fab_clave' => $k, 'lin' => (int)$l['lin'], 'art' => $a, 'obr' => $obr];
        while ($falta > 0.00005 && !empty($bossa[$a])) {
            $r = &$bossa[$a][0]; $t = round(min($falta, (float)$r['can']), 4); lot_apunta($base + ['can' => $t] + $r);
            $falta = round($falta - $t, 4); $r['can'] = round((float)$r['can'] - $t, 4); $buit = $r['can'] < 0.00005; unset($r); if ($buit) array_shift($bossa[$a]);
        }
        if ($falta > 0.00005) {
            $sacs = $segons > 0 ? q('SELECT * FROM materia WHERE actiu = 0 AND merma > 0 AND art = ? AND COALESCE(obr, ?) = ? AND tancat >= ? ORDER BY id FOR UPDATE', [$a, $obr, $obr, $des]) : [];
            foreach (array_merge($sacs, q('SELECT * FROM materia WHERE actiu = 1 AND art = ? AND COALESCE(obr, ?) = ? ORDER BY id DESC FOR UPDATE', [$a, $obr, $obr])) as $m) {
                $hi = (float)((int)$m['actiu'] ? $m['resta'] : $m['merma']); $t = round(min($falta, $hi), 4); if ($t < 0.00005) continue;
                lot_apunta($base + ['can' => $t, 'materia' => (int)$m['id'], 'alb_any' => $m['alb_any'], 'alb_clave' => $m['alb_clave'], 'alb_lin' => $m['lin_num'], 'lot' => $m['lot'], 'cad' => $m['cad']]);
                if ((int)$m['actiu']) { $q = round($hi - $t, 4); ex('UPDATE materia SET resta = ?, actiu = ?, tancat = ? WHERE id = ?', [$q, $q > 0.00005 ? 1 : 0, $q > 0.00005 ? null : lot_ara(), (int)$m['id']]); }
                else lot_merma((int)$m['id'], $hi - $t);
                $falta = round($falta - $t, 4); $tret = true; if ($falta < 0.00005) break;
            }
        }
        if ($falta > 0.00005) {   // sense lot: no s'atura res, però queda dit
            lot_apunta($base + ['can' => $falta, 'materia' => null, 'pend' => $tret ? 1 : 0]);
            if ($tret || lot_cal($any, $a)) $av[] = ['a' => $a, 'd' => (string)$l['d'], 'can' => $falta, 'mig' => $tret ? 1 : 0];
        }
    }
    foreach ($bossa as $rs) foreach ($rs as $r) lot_torna((int)$r['materia'], (float)$r['can']);
    return $av;
}
/** Cal avisar d'aquesta matèria si no té sac? Només si es compra (l'aigua, o el que es fa a casa, no). */
function lot_cal(int $any, int $art): bool {
    return (bool)q1("SELECT 1 x FROM albml l JOIN albmc c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave WHERE l.lin_art = ? AND l.`any` >= ? AND l.lin_can > 0 AND COALESCE(c.alb_serie, '') <> 'F' LIMIT 1", [$art, $any - 1]);
}
/** El text vermell dels avisos: «Sal sense sac actiu». */
function lot_text_avis(array $av): string {
    return implode(' · ', array_map(fn($x) => trim($x['d']) . ' ' . ($x['mig'] ? sprintf(t('el sac s\'ha acabat i en falten %s: llegeix el sac nou'), lot_q3($x['can'])) : t('sense sac actiu')), $av));
}

// ============ ACCIONS DE LES PANTALLES (materia.php i obfab.php) ============
/** Línies d'albarà que corresponen al codi llegit: l'etiqueta nostra, el codi de fàbrica (GS1 o codi de barres) o el lot escrit. */
function lot_busca_codi(string $c, int $any): array {
    $c = trim($c); if ($c === '') throw new RuntimeException(t('Llegeix l\'etiqueta del sac.'));
    if (preg_match('/^([A-Z0-9]+)\.(\d{1,5})(?:\.(\d{2}))?$/', strtoupper($c), $m)) {
        foreach (isset($m[3]) ? [2000 + (int)$m[3]] : [$any, $any - 1] as $y) if ($l = lot_linia($y, $m[1], (int)$m[2])) return [$l];
    }
    $g = lot_gs1($c); $arts = lot_articles_codi($g ? $g['gtin'] : $c); $lot = $g ? $g['lot'] : lot_net($c);
    $w = ["COALESCE(c.alb_serie, '') <> 'F'", 'l.lin_can > 0', 'c.alb_fec >= ?']; $p = [date('Y-m-d', strtotime('-400 days'))];
    if ($g && $arts) { $w[] = 'l.lin_art IN (' . implode(',', $arts) . ')'; if ($lot !== '') { $w[] = 't.lin_lot = ?'; $p[] = $lot; } }
    elseif ($arts) $w[] = 'l.lin_art IN (' . implode(',', $arts) . ')';
    elseif ($lot !== '') { $w[] = 't.lin_lot = ?'; $p[] = $lot; }
    else throw new RuntimeException(t('No trobo cap entrada amb aquest codi') . ': ' . $c);
    $ls = array_map('lot_arregla', q(LOT_SQL_LINIA . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY (t.lin_fec IS NULL), t.lin_fec, c.alb_fec LIMIT 60', $p));
    $queden = array_values(array_filter($ls, fn($l) => (int)$l['oberts'] < $l['sacs']));
    if (!$ls) throw new RuntimeException(t('No trobo cap entrada amb aquest codi') . ': ' . $c . ($lot !== '' && $g ? ' (' . t('Lot') . " $lot)" : ''));
    return array_slice($queden ?: $ls, 0, 12);
}
/** $f: sacs · estat · etiqueta · obrir · desfer · tancar · reobrir. $obr = obrador; $alm = el seu magatzem. Les taules, ja fetes. null = no és d'aquí. */
function lot_accio(string $f, int $any, int $obr, int $alm, array $p): ?array {
    $treb = (int)($_SESSION['treb'] ?? 0) ?: null;
    if (in_array($f, ['obrir', 'desfer', 'tancar', 'reobrir'], true) && !$obr) throw new RuntimeException(t("Tria l'obrador."));
    $fes = function (callable $c) { db()->beginTransaction(); $r = $c(); db()->commit(); return $r; };   // si falla, el catch de la pantalla fa el rollBack
    $meu = function (int $id) use ($obr): array { $m = q1('SELECT * FROM materia WHERE id = ? FOR UPDATE', [$id]); if (!$m || ($m['obr'] && (int)$m['obr'] !== $obr)) throw new RuntimeException(t('Aquest sac ja no hi és.')); return $m; };
    switch ($f) {
        case 'estat':   // mentre es pesa: el sac actiu de cada matèria (o cal = 1: es compra i no en té cap)
            $o = []; foreach (array_slice(array_unique(array_filter(array_map('intval', explode(',', (string)($p['arts'] ?? ''))))), 0, 80) as $a) {
                $m = $obr ? q1('SELECT lot, cad, resta FROM materia WHERE actiu = 1 AND art = ? AND COALESCE(obr, ?) = ? ORDER BY id DESC LIMIT 1', [$a, $obr, $obr]) : null;
                $o[$a] = $m ?: ['cal' => lot_cal($any, $a) ? 1 : 0]; }
            return ['ok' => 1, 'e' => (object)$o];
        case 'sacs':
            return ['ok' => 1, 'ls' => q('SELECT m.id, m.obert, m.art a, m.des d, m.lot, m.cad, m.cont, m.resta, m.alb_any y, m.alb_clave k, m.lin_num n, v.g_des pd, m.alm, m.obr FROM materia m LEFT JOIN proveed v ON v.g_cod = m.prov WHERE m.actiu = 1'
                . ($obr ? ' AND COALESCE(m.obr, ?) = ?' : '') . ' ORDER BY m.des, m.obert', $obr ? [$obr, $obr] : [])];
        case 'etiqueta':
            $ls = lot_busca_codi((string)($p['codi'] ?? ''), $any); return ['ok' => 1, 'ls' => $ls];
        case 'obrir':
            $l = lot_linia((int)($p['y'] ?? 0), strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', (string)($p['k'] ?? ''))), (int)($p['n'] ?? 0)); if (!$l) throw new RuntimeException(t('No trobo cap entrada amb aquest codi'));
            $r = $fes(fn() => lot_obre($l, $obr, $alm, $treb));
            $aq = implode(', ', array_map(fn($x) => $x['codi'] . ($x['resta'] > 0.0005 ? ' (' . t('quedaven') . ' ' . lot_q3($x['resta']) . ')' : ''), $r['abans']));
            registre('materia_obrir', "{$l['d']} · {$l['codi']}" . ($l['lot'] ? " · lot {$l['lot']}" : ' · SENSE LOT') . ($l['cad'] && $l['cad'] < date('Y-m-d') ? ' · CADUCAT' : '') . " · obrador $obr" . ($aq ? " · acabat $aq" : ''));
            return ['ok' => 1, 'id' => $r['id'], 'a' => (int)$l['a'], 'msg' => t('Sac actiu') . ': ' . trim((string)$l['d']) . ' · ' . ($l['lot'] ? t('Lot') . ' ' . $l['lot'] : t('SENSE LOT')) . ' · ' . lot_q3($l['cont']) . ($aq ? ' — ' . t('Acabat l\'anterior') . ': ' . $aq : '')];
        case 'desfer':
            $m = $fes(function () use ($meu, $p) { $meu((int)($p['id'] ?? 0)); return lot_desfes((int)$p['id']); });
            registre('materia_desfer', "{$m['des']} · {$m['alb_clave']}.{$m['lin_num']}");
            return ['ok' => 1, 'msg' => t('Desfet') . ': ' . trim((string)$m['des'])];
        case 'tancar':
            $m = $fes(function () use ($meu, $p) { $m = $meu((int)($p['id'] ?? 0)); if ((int)$m['actiu']) lot_acaba($m, null); return $m; });
            registre('materia_acabar', "{$m['des']} · {$m['alb_clave']}.{$m['lin_num']} · quedaven " . lot_q3($m['resta']));
            return ['ok' => 1, 'id' => (int)$m['id'], 'msg' => t('Sac acabat') . ': ' . trim((string)$m['des']) . ((float)$m['resta'] > 0.0005 ? ' · ' . t('merma') . ' ' . lot_q3($m['resta']) : '')];
        case 'reobrir':
            $m = $fes(function () use ($meu, $p) { $m = $meu((int)($p['id'] ?? 0));
                if ((int)$m['actiu'] || $m['tanca_id'] || q1('SELECT 1 x FROM materia WHERE actiu = 1 AND art = ? AND COALESCE(obr, 0) = COALESCE(?, 0) LIMIT 1', [(int)$m['art'], $m['obr']])) throw new RuntimeException(t('Després se n\'ha obert un altre: desfés primer el darrer.'));
                lot_torna_activa($m); return $m; });
            registre('materia_desfer', "acabat · {$m['des']} · {$m['alb_clave']}.{$m['lin_num']}");
            return ['ok' => 1, 'msg' => t('Desfet') . ': ' . trim((string)$m['des'])];
    }
    return null;
}
