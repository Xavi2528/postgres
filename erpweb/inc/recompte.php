<?php
// 2.825 (18/12/2026, l'usuari): REGULARITZAR STOCK DE LES BOTIGUES AMB EL MÒBIL.
//   «que la caixera vagi baixant per la quantitat i col·locant el que veu; si hi ha més del 5 % de diferència, un avís: torna a comptar;
//    si després encara n'hi ha, contrasenya per validar» · «a cada botiga, unes fitxes dels productes: fitxa 1 begudes, fitxa 2 pastisseria».
//   - Fitxes (rec_fitxa / rec_fart): es fan a l'Oficina (recompte.php); cada una és d'una botiga.
//   - Recomptes (recompte / recompte_lin): es fan amb el mòbil (recompte_fer.php). Cada quantitat es desa al moment.
//   - L'estoc és el de la CAIXA de la botiga (t80alm, columna tienda), no l'inventari per magatzems de l'Oficina (inc/estoc.php).
//   - Es compta amb la botiga oberta: de cada línia es guarda l'estoc que hi havia en comptar-la (calc) i, en acabar, se suma o es resta
//     només la DIFERÈNCIA. El que s'ha venut entremig queda ben descomptat.
//   - En acabar queda un albarà de regularització (t73alb / t73albl, tpv_reg = 'S'), com el de Funcions › Regularitzar magatzem de la Caixa.
//   - 2.828: i un ALBARÀ DE L'OFICINA al client de la botiga (t49ten.em_cli), sèrie G, amb les diferències en positiu o en negatiu (rec_albara).
declare(strict_types=1);

const REC_PCT = 5.0;   // % de diferència que fa tornar a comptar (es pot canviar a cada fitxa)

/** Taules. Fora de cap transacció (CREATE fa commit). */
function rec_taules(): void {
    if (!empty($_SESSION['rec_tau2'])) return;
    ex('CREATE TABLE IF NOT EXISTS rec_fitxa (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tie INT NOT NULL, num INT NOT NULL DEFAULT 1, nom VARCHAR(40) NOT NULL, pct DECIMAL(6,2) NOT NULL DEFAULT 5, baixa DATE NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex('CREATE TABLE IF NOT EXISTS rec_fart (fit INT NOT NULL, art INT NOT NULL, ord INT NOT NULL DEFAULT 0, PRIMARY KEY (fit, art)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex("CREATE TABLE IF NOT EXISTS recompte (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, fit INT NOT NULL, tie INT NOT NULL, nom VARCHAR(40) NULL, pct DECIMAL(6,2) NOT NULL DEFAULT 5, estat CHAR(1) NOT NULL DEFAULT 'O',
        ini DATETIME NULL, fi DATETIME NULL, treb INT NULL, treb_nom VARCHAR(40) NULL, val_nom VARCHAR(40) NULL, doc INT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    ex('CREATE TABLE IF NOT EXISTS recompte_lin (rec INT NOT NULL, art INT NOT NULL, ord INT NOT NULL DEFAULT 0, des VARCHAR(40) NULL, can1 DECIMAL(15,4) NULL, can DECIMAL(15,4) NULL, calc DECIMAL(15,4) NULL,
        cops INT NOT NULL DEFAULT 0, hora DATETIME NULL, dif DECIMAL(15,4) NULL, PRIMARY KEY (rec, art)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    // 2.828: l'albarà de l'Oficina del recompte
    if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'recompte' AND column_name = 'alb'")) ex('ALTER TABLE recompte ADD COLUMN IF NOT EXISTS alb VARCHAR(12) NULL');
    $_SESSION['rec_tau2'] = 1;
}
/** Botigues: [codi => nom]. */
function rec_botigues(): array { $o = []; foreach (q('SELECT em_cod, em_nom FROM t49ten ORDER BY em_cod') as $r) $o[(int)$r['em_cod']] = trim((string)$r['em_nom']); return $o; }
/** Fitxes actives d'una botiga, amb el nombre d'articles, el recompte a mitges i l'últim acabat. */
function rec_fitxes(int $tie): array {
    $fs = q('SELECT f.id, f.num, f.nom, f.pct, (SELECT COUNT(*) FROM rec_fart a WHERE a.fit = f.id) n, (SELECT MAX(r.fi) FROM recompte r WHERE r.fit = f.id AND r.estat = \'T\') darrer FROM rec_fitxa f WHERE f.tie = ? AND f.baixa IS NULL ORDER BY f.num, f.id', [$tie]);
    $ob = []; foreach (q("SELECT r.fit, r.id, (SELECT COUNT(*) FROM recompte_lin l WHERE l.rec = r.id AND l.can IS NOT NULL) fets, (SELECT COUNT(*) FROM recompte_lin l WHERE l.rec = r.id) n FROM recompte r WHERE r.tie = ? AND r.estat = 'O'", [$tie]) as $r) $ob[(int)$r['fit']] = $r;
    foreach ($fs as &$f) $f['ob'] = $ob[(int)$f['id']] ?? null; unset($f);
    return $fs;
}
/** La botiga té el Control Stock activat (fitxa Empresa de la botiga, com tpvweb empresa_oficina)? */
function rec_control(int $tie): bool {
    $emp = trim((string)(q1('SELECT em_emp FROM t49ten WHERE em_cod = ?', [$tie])['em_emp'] ?? '')) ?: '1';
    return !empty(q1('SELECT em_st FROM empresa WHERE em_cod = ? AND CAST(em_any AS UNSIGNED) <= ? ORDER BY CAST(em_any AS UNSIGNED) DESC, id LIMIT 1', [$emp, (int)date('Y')])['em_st']);
}
/** Estoc de la Caixa: [article => quantitat]; els que no hi són no han tingut mai estoc. */
function rec_estoc(int $tie, array $arts): array {
    $arts = array_values(array_filter(array_map('intval', $arts))); if (!$arts) return [];
    $o = []; foreach (q('SELECT tpv_art, tpv_can FROM t80alm WHERE tienda = ? AND tpv_art IN (' . implode(',', $arts) . ')', [$tie]) as $r) $o[(int)$r['tpv_art']] = (float)$r['tpv_can'];
    return $o;
}
/** 2.826: EQUIV. STOCK, com la Caixa (tpvweb/inc/magatzem.php art_equiv): un article amb «Codi Equiv. Stock» (art_enva) mou l'estoc d'un altre, i és aquell el que
 *  s'ha de comptar. Torna [article => [article que porta l'estoc, nom, control stock]]; els que no hi són porten el seu. */
function rec_equiv(array $arts): array {
    $arts = array_values(array_filter(array_map('intval', $arts))); if (!$arts) return [];
    $f = dirname(__DIR__, 2) . '/tpvweb/data/gestio.php'; $c = is_file($f) ? (array)(include $f) : []; if (empty($c['equiv_stock'] ?? true)) return [];   // Gestió › Caixer › Equiv. Stock
    $o = []; foreach (q('SELECT a.art_cod, e.art_cod eq, e.art_des, e.art_st FROM articles a JOIN articles e ON e.art_cod = a.art_enva WHERE a.art_enva <> 0 AND a.art_enva <> a.art_cod AND a.art_tie = 1 AND e.art_tie = 1 AND a.art_cod IN (' . implode(',', $arts) . ')') as $r)
        $o[(int)$r['art_cod']] = [(int)$r['eq'], (string)$r['art_des'], !empty($r['art_st'])];
    return $o;
}
/** Hi ha més diferència de la permesa? Un article sense estoc anterior, o amb l'estoc en negatiu (2.827, l'usuari: «sí, que valga»), no es pot comparar: el primer recompte val. */
function rec_massa(float $can, ?float $calc, float $pct): bool { return $calc !== null && $calc >= 0 && abs($can - $calc) > abs($calc) * $pct / 100 + 0.00005; }
/** Estat d'una línia: '' sense comptar · R cal tornar-lo a comptar · V cal validar-lo amb contrasenya · K bé. */
function rec_estat(array $l, float $pct): string {
    if ($l['can'] === null) return (int)$l['cops'] > 0 ? 'R' : '';
    return rec_massa((float)$l['can'], $l['calc'] === null ? null : (float)$l['calc'], $pct) ? 'V' : 'K';
}
/** Comença el recompte d'una fitxa, o torna el que hi ha a mitges (dos mòbils alhora fan el mateix). */
function rec_obre(int $fit, int $tie, int $treb, string $nom): int {
    db()->beginTransaction();
    try {
        $f = q1('SELECT * FROM rec_fitxa WHERE id = ? AND tie = ? AND baixa IS NULL FOR UPDATE', [$fit, $tie]); if (!$f) throw new RuntimeException('Aquesta fitxa no existeix.');
        $r = q1("SELECT id FROM recompte WHERE fit = ? AND estat = 'O' ORDER BY id LIMIT 1", [$fit]);
        if ($r) { db()->commit(); return (int)$r['id']; }
        $as = q('SELECT a.art, a.ord, m.art_des FROM rec_fart a JOIN articles m ON m.art_cod = a.art WHERE a.fit = ? ORDER BY a.ord, a.art', [$fit]);
        if (!$as) throw new RuntimeException('Aquesta fitxa no té articles.');
        ex("INSERT INTO recompte (fit, tie, nom, pct, estat, ini, treb, treb_nom) VALUES (?,?,?,?,'O',?,?,?)", [$fit, $tie, $f['nom'], $f['pct'], date('Y-m-d H:i:s'), $treb ?: null, mb_substr($nom, 0, 40)]);
        $id = (int)db()->lastInsertId();
        $eq = rec_equiv(array_column($as, 'art')); $n = 0; $hi = [];
        foreach ($as as $a) {   // dos articles amb el mateix estoc es compten junts, en una sola línia
            [$art, $des] = $eq[(int)$a['art']] ?? [(int)$a['art'], (string)$a['art_des']]; if (isset($hi[$art])) continue; $hi[$art] = 1;
            ex('INSERT INTO recompte_lin (rec, art, ord, des, cops) VALUES (?,?,?,?,0)', [$id, $art, ++$n, mb_substr(trim($des), 0, 40)]);
        }
        db()->commit(); return $id;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
}
/** Desa el que s'ha comptat d'un article. $cops = el que sabia el mòbil: si ja ha canviat (reintent), no es torna a comptar. Torna estat + cops («R1»).
 *  Un article ja comptat queda tancat (icona vermella): per canviar-lo, rec_modifica amb contrasenya. */
function rec_posa(int $rec, int $tie, int $art, float $v, int $cops): string {
    db()->beginTransaction();
    try {
        [$r, $l] = rec_linia($rec, $tie, $art); $pct = (float)$r['pct']; $ara = date('Y-m-d H:i:s');
        if ((int)$l['cops'] !== $cops || ($l['can'] !== null && abs((float)$l['can'] - $v) < 0.00005)) { db()->commit(); return rec_estat($l, $pct) . (int)$l['cops']; }
        if ($l['can'] !== null) throw new RuntimeException('Aquest article ja està comptat: toca MODIFICAR.');
        $calc = rec_estoc($tie, [$art])[$art] ?? null;
        if (!rec_massa($v, $calc, $pct)) ex('UPDATE recompte_lin SET can1 = COALESCE(can1, ?), can = ?, calc = ?, hora = ? WHERE rec = ? AND art = ?', [$v, $v, $calc, $ara, $rec, $art]);
        elseif ($cops === 0) ex('UPDATE recompte_lin SET can1 = ?, calc = ?, cops = 1, hora = ? WHERE rec = ? AND art = ?', [$v, $calc, $ara, $rec, $art]);   // primera vegada: es torna a comptar
        else ex('UPDATE recompte_lin SET can = ?, calc = ?, cops = cops + 1, hora = ? WHERE rec = ? AND art = ?', [$v, $calc, $ara, $rec, $art]);
        $l = q1('SELECT * FROM recompte_lin WHERE rec = ? AND art = ?', [$rec, $art]);
        db()->commit(); return rec_estat($l, $pct) . (int)$l['cops'];
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
}
/** El recompte (obert) i la seva línia, amb el recompte bloquejat. Dins d'una transacció. */
function rec_linia(int $rec, int $tie, int $art): array {
    $r = q1('SELECT * FROM recompte WHERE id = ? AND tie = ? FOR UPDATE', [$rec, $tie]); if (!$r) throw new RuntimeException('Aquest recompte no existeix.');
    if ($r['estat'] !== 'O') throw new RuntimeException('Aquest recompte ja està acabat.');
    $l = q1('SELECT * FROM recompte_lin WHERE rec = ? AND art = ?', [$rec, $art]); if (!$l) throw new RuntimeException('Aquest article no és a la fitxa.');
    return [$r, $l];
}
/** MODIFICAR una línia ja comptada (l'usuari: «si se ha de modificar por un error, botón modificar y contraseña»): torna a quedar per comptar. Torna el que hi havia. */
function rec_modifica(int $rec, int $tie, int $art): ?float {
    db()->beginTransaction();
    try {
        [, $l] = rec_linia($rec, $tie, $art);
        ex('UPDATE recompte_lin SET can1 = NULL, can = NULL, calc = NULL, cops = 0, hora = NULL WHERE rec = ? AND art = ?', [$rec, $art]);
        db()->commit(); return $l['can'] === null ? null : (float)$l['can'];
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
}
/** Pot fer llistes i validar: té l'Oficina, o «Regularitzar magatzem» en verd a la Caixa (permís 35). */
function rec_pot(array $t): bool { return treb_actiu($t) && (!empty($t['g_ofi']) || strtoupper(substr((string)($t['g_acc'] ?? ''), 34, 1)) === 'S'); }
/** Qui valida les diferències: un treballador que pot (rec_pot) o la llave maestra. Torna el nom, o null. */
function rec_validador(string $clau): ?string {
    $clau = trim($clau); if ($clau === '') return null;
    foreach (q("SELECT * FROM trabajo WHERE COALESCE(g_cla, '') <> '' ORDER BY g_cod") as $t) if (rec_pot($t) && seg_clau_igual((string)$t['g_cla'], $clau)) return trim((string)$t['g_des']) ?: (string)$t['g_cod'];
    return es_maestra($clau) ? 'Llave maestra' : null;
}
/** Articles per afegir a una fitxa: d'un grup i/o pel nom o el codi. */
function rec_cerca(int $gru, string $cq): array {
    $cq = trim($cq); if (!$gru && $cq === '') return []; $w = ['(art_baj IS NULL OR art_baj > ?)']; $p = [date('Y-m-d')];
    if ($gru === -1) $w[] = 'art_st = 1'; elseif ($gru) { $w[] = 'art_gru = ?'; $p[] = $gru; }   // 2.826: -1 = tots els que tenen Control Stock
    if ($cq !== '') { if (ctype_digit($cq)) { $w[] = 'art_cod = ?'; $p[] = (int)$cq; } else foreach (preg_split('/\s+/', $cq) as $x) { $w[] = 'UPPER(art_des) LIKE ?'; $p[] = '%' . mb_strtoupper($x) . '%'; } }
    return array_map(fn($r) => ['a' => (int)$r['art_cod'], 'd' => trim((string)$r['art_des'])], q('SELECT art_cod, art_des FROM articles WHERE ' . implode(' AND ', $w) . ' ORDER BY art_des, art_cod LIMIT 400', $p));
}
/** Articles d'una fitxa, per ordre. */
function rec_articles(int $id): array { return q('SELECT m.art_cod, m.art_des, m.art_st, m.art_tie FROM rec_fart a JOIN articles m ON m.art_cod = a.art WHERE a.fit = ? ORDER BY a.ord, a.art', [$id]); }
/** Els codis que envia la pantalla («12,45,7»), sense repetir. */
function rec_codis(string $s): array { return array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', $s)), fn($x) => $x > 0))), 0, 1000); }
function rec_num_nou(int $tie): int { return (int)(q1('SELECT COALESCE(MAX(num), 0) + 1 n FROM rec_fitxa WHERE tie = ? AND baixa IS NULL', [$tie])['n'] ?? 1); }
/** Desa una fitxa (nova si $id = 0) amb els seus articles. Torna l'id. */
function rec_desa(int $id, int $tie, int $num, string $nom, float $pct, array $as): int {
    $nom = mb_substr(trim($nom), 0, 40); if ($nom === '') throw new RuntimeException('Posa el nom de la fitxa.');
    if ($pct < 0 || $pct > 100) throw new RuntimeException('El % ha d\'anar de 0 a 100.'); if (!$as) throw new RuntimeException('Afegeix algun article a la fitxa.');
    db()->beginTransaction();
    try {
        if ($id) {
            $f = q1('SELECT tie FROM rec_fitxa WHERE id = ? AND baixa IS NULL FOR UPDATE', [$id]); if (!$f) throw new RuntimeException('Aquesta fitxa no existeix.');
            if ((int)$f['tie'] !== $tie && q1("SELECT 1 x FROM recompte WHERE fit = ? AND estat = 'O'", [$id])) throw new RuntimeException('Hi ha un recompte a mitges d\'aquesta fitxa: acabeu-lo abans.');
            ex('UPDATE rec_fitxa SET tie = ?, num = ?, nom = ?, pct = ? WHERE id = ?', [$tie, $num, $nom, $pct, $id]);
        } else { ex('INSERT INTO rec_fitxa (tie, num, nom, pct) VALUES (?,?,?,?)', [$tie, $num, $nom, $pct]); $id = (int)db()->lastInsertId(); }
        ex('DELETE FROM rec_fart WHERE fit = ?', [$id]); foreach ($as as $i => $a) ex('INSERT INTO rec_fart (fit, art, ord) VALUES (?,?,?)', [$id, $a, $i + 1]);
        db()->commit(); return $id;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
}
/** El client de la botiga a l'Oficina (t49ten.em_cli), o 0 si no en té o no existeix. */
function rec_client(int $tie): int { return (int)(q1('SELECT c.cli_cod FROM t49ten t JOIN clients c ON c.cli_cod = t.em_cli WHERE t.em_cod = ? AND t.em_cli > 0', [$tie])['cli_cod'] ?? 0); }
/** 2.828 ALBARÀ DE REGULARITZACIÓ (sèrie G) al client de la botiga: $ls = [[article, descripció, diferència], ...]; positiu = n'hi havia més, negatiu = en faltaven.
 *  Sense preu (no canvia vendes ni cobraments) i sense magatzem (lin_alm): no treu res del central. lin_artp = 0: no és gènere per fabricar (inc/enc_hores.php).
 *  L'estoc de la Caixa ja l'ha posat rec_acaba: aquest albarà no l'ha de tornar a moure. Dins d'una transacció. Torna la clau, o null si no hi ha client o diferències. */
function rec_albara(int $tie, int $rec, string $nom, string $fec, array $ls): ?string {
    $ls = array_values(array_filter($ls, fn($l) => abs($l[2]) > 0.00005)); $cli = rec_client($tie); if (!$ls || !$cli) return null;
    $any = (int)substr($fec, 0, 4); $s = SERIE_REGUL;
    $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albcab WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $s])['n'] ?? 1); $k = $s . $num;
    ex("INSERT INTO albcab (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_abo, alb_dto, alb_des, alb_pts, alb_ref) VALUES (?,?,?,?,?,?, 'T', ?, 0, 0, 0, ?)",
       [$any, $k, $num, $s, $cli, $fec, $fec, mb_substr('REGULARITZAR STOCK ' . $rec . ' ' . $nom, 0, 40)]);
    foreach ($ls as $i => [$art, $des, $dif])
        ex("INSERT INTO alblin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_pre, lin_iva, lin_dto, lin_imp, lin_imp1, lin_fec, lin_cli, lin_abo, lin_artp, lin_car, lin_env, lin_enc, lin_st)
            VALUES (?,?,?,?,?,?,?,?,?, 0, 0, 0, 0, 0, 0, ?,?,?, 0, 'N', 'N', 'N', 1)", [$any, $k, $i + 1, $s, $num, $art, mb_substr($des, 0, 35), $dif, $dif, $fec, $cli, $fec]);
    return $k;
}
/** Acaba el recompte: l'estoc de la Caixa queda com s'ha comptat. $valida = nom de qui ha validat les diferències grans (null = ningú). Torna quants articles. */
function rec_acaba(int $rec, int $tie, ?string $valida): int {
    serie_regul_alta();   // 2.928: la sèrie G, donada d'alta (fora de la transacció)
    db()->beginTransaction();
    try {
        $r = q1('SELECT * FROM recompte WHERE id = ? AND tie = ? FOR UPDATE', [$rec, $tie]); if (!$r) throw new RuntimeException('Aquest recompte no existeix.');
        if ($r['estat'] !== 'O') throw new RuntimeException('Aquest recompte ja està acabat.');
        $ls = [];
        foreach (q('SELECT * FROM recompte_lin WHERE rec = ? ORDER BY ord', [$rec]) as $l) {
            $e = rec_estat($l, (float)$r['pct']);
            if ($e === 'R') throw new RuntimeException('Encara hi ha articles per tornar a comptar.');
            if ($e === 'V' && $valida === null) throw new RuntimeException('Cal la contrasenya per validar les diferències.');
            if ($e !== '') $ls[] = $l;
        }
        if (!$ls) throw new RuntimeException('Encara no has comptat cap article.');
        $ara = date('Y-m-d H:i:s'); $avui = substr($ara, 0, 10); $any = (int)substr($ara, 0, 4);
        $doc = (int)(q1('SELECT COALESCE(MAX(tpv_doc), 0) + 1 n FROM t73alb WHERE tienda = ? AND `any` = ?', [$tie, $any])['n'] ?? 1);
        ex("INSERT INTO t73alb (tienda, `any`, tpv_doc, tpv_fec, tpv_nom, tpv_ser, tpv_reg, tpv_ref) VALUES (?,?,?,?,?,1,'S',?)", [$tie, $any, $doc, $avui, mb_substr((string)$r['treb_nom'], 0, 25), mb_substr('RECOMPTE ' . $r['nom'], 0, 25)]);
        $difs = [];
        foreach ($ls as $i => $l) {
            $art = (int)$l['art']; $can = (float)$l['can']; $calc = (float)($l['calc'] ?? 0);
            // el mateix article en una altra fitxa acabada després de comptar-lo aquí: aquella diferència ja és a l'estoc
            $ja = (float)(q1("SELECT COALESCE(SUM(l.dif), 0) s FROM recompte_lin l JOIN recompte r ON r.id = l.rec WHERE r.tie = ? AND r.estat = 'T' AND r.fi >= ? AND l.art = ? AND r.id <> ?", [$tie, $l['hora'], $art, $rec])['s'] ?? 0);
            $dif = round($can - $calc - $ja, 4);
            ex('INSERT INTO t80alm (tienda, tpv_art, tpv_des, tpv_can) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE tpv_can = COALESCE(tpv_can, 0) + VALUES(tpv_can)', [$tie, $art, mb_substr((string)$l['des'], 0, 25), $dif]);
            ex("INSERT INTO t73albl (tienda, `any`, tpv_doc, tpv_num, tpv_fec, tpv_art, tpv_des, tpv_can, tpv_reg, tpv_can1, tpv_pre1) VALUES (?,?,?,?,?,?,?,?,'S',?,?)", [$tie, $any, $doc, $i + 1, $avui, $art, mb_substr((string)$l['des'], 0, 27), $dif, $can, $calc + $ja]);
            ex('UPDATE recompte_lin SET dif = ? WHERE rec = ? AND art = ?', [$dif, $rec, $art]); $difs[] = [$art, (string)$l['des'], $dif];
            ex('UPDATE articles SET art_st = 1 WHERE COALESCE(art_st, 0) = 0 AND art_tie = 1 AND art_cod = ?', [$art]);   // 2.826: com regul_guardar de la Caixa; sense Control Stock, en vendre'l no baixaria mai
        }
        $alb = rec_albara($tie, $rec, (string)$r['nom'], $avui, $difs);   // 2.828
        ex("UPDATE recompte SET estat = 'T', fi = ?, val_nom = ?, doc = ?, alb = ? WHERE id = ?", [$ara, $valida !== null ? mb_substr($valida, 0, 40) : null, $doc, $alb, $rec]);
        db()->commit(); return count($ls);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
}
