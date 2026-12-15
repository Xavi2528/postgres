<?php
// L'ANY SURT DE LA DATA (Caixa 5.58, 15/12/2026). L'usuari: «el día 1 de enero todas las numeraciones empiezan a 1» · «el año de trabajo ha
// de desaparecer» · «que todo vaya con el año de cuando lo hacemos». Les taules de cada any porten la columna `any` i les vistes de la Caixa
// només ensenyen l'any de la connexió (@any). Abans @any era l'any de treball (T52ACC.EM_ANY), que ningú no canviava mai. Ara:
//  - @any = l'any d'avui. L'1 de gener, sol, tiquets, Z i encàrrecs tornen a començar per l'1.
//  - La Z que queda oberta de l'any passat: si no té res, passa a l'any nou amb el seu saldo (Z 1); si té tiquets, aquest calaix segueix
//    a l'any passat fins que es tanca (i llavors la següent ja és de l'any nou).
//  - Encàrrecs: l'any és el del dia que es fan i el número es veu «2027-1». Els del desembre per al gener es continuen veient, cobrant i servint.
//  - Comandes al forn i albarans de magatzem: l'any és el de la seva data.
// Només per a les botigues que treballen a la base de l'empresa (en_empresa); les de base pròpia no tenen columna `any`.

/** L'any amb què treballa aquest calaix (0 = botiga amb base pròpia, sense any). */
function any_ara(): int { db(); return (int)($GLOBALS['F360_ANY_ARA'] ?? 0); }
/** L'any que té posat ara mateix la connexió. */
function any_posat(): int { db(); return (int)($GLOBALS['F360_ANY_POSAT'] ?? 0); }
/** Posa l'any de la connexió. Sempre s'envia: a PostgreSQL, un ROLLBACK també desfà el SET. */
function any_posa(int $y): void {
    $pdo = db(); if (empty($GLOBALS['F360_ANY_ARA']) || $y < 2000 || $y > 2100) return;
    $pdo->exec('SET @any = ' . $y); $GLOBALS['F360_ANY_POSAT'] = $y;
}
/** Torna a l'any de treball del calaix (després de mirar o tocar un document d'un altre any). */
function any_torna(): void { any_posa(any_ara()); }
/** Els documents d'un dia (comanda al forn, albarà de magatzem) són de l'any d'aquell dia. */
function any_de_data(string $f): void { if (preg_match('/^(\d{4})-\d{2}/', $f, $m)) any_posa((int)$m[1]); }
/** Pantalles de consulta (Z, tiquets anteriors): ?any=2026 mira un altre any. Torna l'any que es mira. */
function any_consulta(): int {
    $a = any_ara(); $v = (int)($_GET['any'] ?? 0);
    if ($a && $v >= 2000 && $v <= $a + 1 && $v !== $a) { any_posa($v); return $v; }
    return $a;
}
/** Clau de la Z a les taules pròpies que no tenen columna `any` (tpw_tic_cliext, tpw_zmotiu): des del 2027 porta l'any davant
 *  (2027 Z 5 → 202700005); les d'abans es queden com estaven. Mateix càlcul a erpweb/recollides.php. */
function z_clau(int $z): int { $y = any_posat(); return $y >= 2027 ? $y * 100000 + $z : $z; }

/** En obrir la connexió (db()): decideix l'any del calaix. Torna l'any. */
function any_calaix(PDO $pdo, int $y): int {
    try {
        $pdo->exec('SET @any = ' . ($y - 1));
        $vells = $pdo->query('SELECT * FROM t23sal ORDER BY num_z')->fetchAll();
        $pdo->exec('SET @any = ' . $y);
        if (!$vells) return $y;                                                // el cas normal: cap Z oberta de l'any passat
        $cal = function_exists('term_calaix') ? term_calaix() : 1;
        $vell = null; foreach ($vells as $r) if ((int)($r['num_cal'] ?? 1 ?: 1) === $cal) { $vell = $r; break; }
        if (!$vell) return $y;
        foreach (q('SELECT * FROM t23sal') as $r) if ((int)($r['num_cal'] ?? 1 ?: 1) === $cal) return $y;   // ja en té una d'aquest any
        $zo = (int)$vell['num_z'];
        $pdo->exec('SET @any = ' . ($y - 1));
        $ult = (string)(q1('SELECT MAX(tpv_fec) f FROM t21cab WHERE tpv_z = ?', [$zo])['f'] ?? '');
        $mov = (string)(q1('SELECT MAX(g_fec) f FROM t42mov WHERE g_numz = ?', [$zo])['f'] ?? '');
        $ult = substr(max($ult, $mov), 0, 10);
        if ($ult !== '') {
            if ($ult >= date('Y-m-d', strtotime('-40 days'))) return $y - 1;   // Z de l'any passat amb tiquets: primer s'ha de tancar
            $pdo->exec('SET @any = ' . $y); return $y;                         // Z oblidada de fa molt: es queda allà
        }
        $ocupades = array_map(fn($r) => (int)$r['num_z'], array_filter($vells, fn($r) => (int)$r['num_z'] !== $zo));
        return any_muda_z($pdo, $y, $vell, $ocupades) ? $y : $y - 1;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('tpvweb any_calaix: ' . $e->getMessage());
        $pdo->exec('SET @any = ' . $y); return $y;
    }
}
/** Passa a l'any $y la Z oberta $vell de l'any anterior, que no té cap tiquet ni moviment, amb el saldo del calaix i els tiquets aparcats. */
function any_muda_z(PDO $pdo, int $y, array $vell, array $ocupades): bool {
    $zo = (int)$vell['num_z']; $n = 0;
    $posa = function (string $t, array $r): void {
        $c = array_keys($r); foreach ($c as $k) if (!preg_match('/^[A-Za-z0-9_]+$/', (string)$k)) throw new RuntimeException('Columna no vàlida.');
        ex("INSERT INTO $t (" . implode(', ', $c) . ') VALUES (' . implode(',', array_fill(0, count($c), '?')) . ')', array_map(fn($v) => is_bool($v) ? (int)$v : $v, array_values($r)));
    };
    $pdo->exec('SET @any = ' . ($y - 1));
    try {
        $pdo->beginTransaction();
        if (!ex('DELETE FROM t23sal WHERE num_z = ?', [$zo])) { $pdo->rollBack(); $pdo->exec('SET @any = ' . $y); return true; }   // una altra pantalla ja ho ha fet
        ex('DELETE FROM t24cie WHERE num_z = ? AND num_fec IS NULL', [$zo]);   // el número que tenia reservat
        // els tiquets aparcats: tots menys els de les Z que encara té obertes un altre calaix
        $apC = array_values(array_filter(q('SELECT * FROM t22pcab'), fn($r) => !in_array((int)$r['tpv_z'], $ocupades, true)));
        $apL = array_values(array_filter(q('SELECT * FROM t22plin'), fn($r) => !in_array((int)$r['tpv_z'], $ocupades, true)));
        foreach (array_unique(array_map(fn($r) => (int)$r['tpv_z'], array_merge($apC, $apL))) as $z) { ex('DELETE FROM t22plin WHERE tpv_z = ?', [$z]); ex('DELETE FROM t22pcab WHERE tpv_z = ?', [$z]); }
        $pdo->exec('SET @any = ' . $y);
        $n = z_seguent(); $vell['num_z'] = $n; $posa('t23sal', $vell);
        if (!q1('SELECT 1 x FROM t24cie WHERE num_z = ?', [$n])) ex('INSERT INTO t24cie (num_z) VALUES (?)', [$n]);
        foreach ($apC as $r) { if ((int)$r['tpv_z'] === $zo) $r['tpv_z'] = $n; $posa('t22pcab', $r); }
        foreach ($apL as $r) { if ((int)$r['tpv_z'] === $zo) $r['tpv_z'] = $n; $posa('t22plin', $r); }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('tpvweb any_muda_z: ' . $e->getMessage());
        $pdo->exec('SET @any = ' . ($y - 1)); return false;                    // no s'ha pogut: la Caixa segueix amb la Z que tenia
    }
    $pdo->exec('SET @any = ' . $y);
    try { if (($B = feina_base()) !== '' && $apC) ex("UPDATE {$B}treball_com SET z = ? WHERE tie = ? AND z = ? AND viu = 1", [$n, (int)($_SESSION['tienda_cod'] ?? 0), $zo]); } catch (Throwable $e) {}
    try { registre_tpv('any_nou', 'Any ' . $y . ': la Z oberta ' . $zo . ' de l\'any passat no tenia tiquets; el calaix comença per la Z ' . $n); } catch (Throwable $e) {}
    return true;
}

// ---- ENCÀRRECS: número amb l'any davant («2027-1»). A la base segueix sent tpv_doc + any. ----
/** El codi que es veu de l'encàrrec $doc ($y = el seu any; per defecte, el que té posat la connexió). */
function enc_codi(int $doc, ?int $y = null): string { $y = $y ?? any_posat(); return $y ? $y . '-' . $doc : (string)$doc; }
/** Els encàrrecs nous són sempre de l'any d'avui (encara que el calaix tingui oberta la Z de l'any passat). */
function enc_any_nou(): int { return any_ara() ? (int)date('Y') : 0; }
/** Només el número («2027-15» → 15), sense tocar l'any de la connexió. */
function enc_num_de($v): int { return preg_match('/^\s*20\d\d\s*[-\/]\s*(\d{1,7})\s*$/', (string)$v, $m) ? (int)$m[1] : (int)$v; }
/** Llegeix un número d'encàrrec escrit o llegit («2027-15», «202700015» del codi de barres, o «15») i deixa la connexió a l'any de
 *  l'encàrrec. Sense any: el d'aquest any i, si no hi és, el de l'any passat. */
function enc_doc($v): int {
    $s = trim((string)$v); $Y = enc_any_nou();
    if (preg_match('/^(20\d\d)\s*[-\/]\s*(\d{1,7})$/', $s, $m) || preg_match('/^(20\d\d)(\d{5})$/', $s, $m)) { if ($Y) any_posa((int)$m[1]); return (int)$m[2]; }
    $n = ctype_digit($s) && strlen($s) <= 9 ? (int)$s : 0; if ($n < 1 || !$Y) return $n;
    foreach ([$Y, $Y - 1] as $y) { any_posa($y); if (q1('SELECT 1 x FROM t71enc WHERE tpv_doc = ?', [$n])) return $n; }
    any_posa($Y); return $n;
}
/** Executa $f (que torna files) per a l'any d'avui i l'anterior i les ajunta; si porten 'doc', amb l'any davant. Deixa l'any del calaix. */
function enc_anys(callable $f): array {
    if (!($Y = enc_any_nou())) return $f();
    $o = [];
    foreach ([$Y - 1, $Y] as $y) { any_posa($y); foreach ($f() as $r) { if (isset($r['doc'])) $r['doc'] = enc_codi((int)$r['doc'], $y); $o[] = $r; } }
    any_torna(); return $o;
}
/** Ordena files ajuntades de dos anys per aquestes columnes (text). */
function enc_ordena(array $l, array $cols): array {
    usort($l, function ($a, $b) use ($cols) { foreach ($cols as $c) { $x = strcasecmp((string)($a[$c] ?? ''), (string)($b[$c] ?? '')); if ($x) return $x; } return strnatcmp((string)($a['doc'] ?? ''), (string)($b['doc'] ?? '')); });
    return $l;
}
