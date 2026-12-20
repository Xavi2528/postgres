<?php
// 2.789.7 (16/12/2026, l'usuari: «salen los tickets que teóricamente ya están pagados y salen como sin pagar»; «un listado de créditos de una tienda o
// de todas»): CRÈDITS de les botigues (t44cre). La taula no té clau: quan un crèdit es cobrava al tpvwin, la fila cobrada (g_pag = 'C') entrava com a
// nova i la pendent d'abans s'hi quedava. Aquí, un crèdit és el mateix si coincideixen Z, tiquet, any, data, hora i client:
//   · cre_separa / cre_canvia: el que arriba del tpvwin (programa al moment i paquets) actualitza la fila que ja hi és.
//   · cre_repetits / cre_arregla: treu les pendents que ja tenen la fila cobrada (còpia prèvia a t44cre_copia).
//   · cre_compara / cre_aplica: compara amb el T44CRE.DB de la caixa (Botigues › Crèdits).
// Mai no es torna a obrir un crèdit cobrat aquí ni es puja un saldo.
declare(strict_types=1);

const CRE_PEND = "(g_pag IS NULL OR g_pag <> 'C')";

function cre_num($x): string { return $x === null || $x === '' ? '0' : fw_val((float)$x); }
/** [z, tiquet, any, data, hora, client] d'una fila. */
function cre_parts(array $f): array {
    return [cre_num($f['g_numz'] ?? null), (string)(int)($f['g_doc'] ?? 0), trim((string)($f['g_any'] ?? '')), substr((string)($f['g_fec'] ?? ''), 0, 10), trim((string)($f['g_hor'] ?? '')), (string)(int)($f['g_cli'] ?? 0)];
}
function cre_clau(array $f): string { return implode('|', cre_parts($f)); }
function cre_cobrat(array $f): bool { return strtoupper(trim((string)($f['g_pag'] ?? ''))) === 'C'; }
function cre_sal(array $f): float { return round((float)($f['g_sal'] ?? 0), 2); }
/** Condició SQL i paràmetres per trobar aquest crèdit. */
function cre_on(int $tie, string $clau): array {
    [$z, $d, $a, $f, $h, $c] = explode('|', $clau);
    $w = "tienda = ? AND COALESCE(g_numz, 0) = ? AND COALESCE(g_doc, 0) = ? AND TRIM(COALESCE(g_any, '')) = ? AND TRIM(COALESCE(g_hor, '')) = ? AND COALESCE(g_cli, 0) = ?"; $p = [$tie, (float)$z, (int)$d, $a, $h, (int)$c];
    if ($f === '') $w .= ' AND g_fec IS NULL'; else { $w .= ' AND g_fec = ?'; $p[] = $f; }
    return [$w, $p];
}
/** Els crèdits d'una botiga que ja hi són: clau => [té la fila cobrada, saldo pendent més petit o null]. */
function cre_hi(int $tie, ?string $des = null): array {
    $hi = []; $p = [$tie]; $w = ''; if ($des !== null) { $w = ' AND (g_fec >= ? OR g_fec IS NULL)'; $p[] = $des; }
    $st = db()->prepare('SELECT g_numz, g_doc, g_any, g_fec, g_hor, g_cli, g_pag, g_sal FROM t44cre WHERE tienda = ?' . $w); $st->execute($p);
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) { $k = cre_clau($r); $hi[$k] ??= [false, null];
        if (cre_cobrat($r)) $hi[$k][0] = true; else { $s = cre_sal($r); if ($hi[$k][1] === null || $s < $hi[$k][1]) $hi[$k][1] = $s; } }
    return $hi;
}
/** Què cal fer amb les files que arriben: [les que no hi són, canvis [clau, 'C' cobrat | saldo nou]]. */
function cre_separa(int $tie, array $files, ?array $hi = null): array {
    if (!$files) return [[], []];
    if ($hi === null) { $min = null; foreach ($files as $f) { $d = substr((string)($f['g_fec'] ?? ''), 0, 10); if ($d === '') { $min = null; break; } if ($min === null || $d < $min) $min = $d; } $hi = cre_hi($tie, $min); }
    $nou = []; $can = [];
    foreach ($files as $f) {
        $k = cre_clau($f); $c = cre_cobrat($f); $s = cre_sal($f);
        if (!isset($hi[$k])) { $hi[$k] = [$c, $c ? null : $s]; $nou[] = $f; continue; }
        if ($hi[$k][1] === null) continue;                                   // aquí ja és cobrat: no es toca
        if ($c) { $can[] = [$k, 'C']; $hi[$k][1] = null; }
        elseif ($s < $hi[$k][1] - 0.004) { $can[] = [$k, $s]; $hi[$k][1] = $s; }   // n'han pagat una part
    }
    return [$nou, $can];
}
/** Aplica els canvis de cre_separa. Torna quants crèdits han canviat. */
function cre_canvia(int $tie, array $can): int {
    $n = 0;
    foreach ($can as [$k, $v]) { [$w, $p] = cre_on($tie, $k);
        $n += min(1, $v === 'C' ? ex("UPDATE t44cre SET g_pag = 'C' WHERE $w AND " . CRE_PEND, $p) : ex("UPDATE t44cre SET g_sal = ? WHERE $w AND " . CRE_PEND, array_merge([$v], $p))); }
    return $n;
}
function cre_botigues(array $tdas = []): array {
    return $tdas ?: array_map(fn($r) => (int)$r['tienda'], q('SELECT DISTINCT tienda FROM t44cre WHERE tienda > 0 ORDER BY tienda'));
}
/** Crèdits pendents que ja tenen la fila cobrada: [[botiga, clau]]. */
function cre_repetits(array $tdas = []): array {
    $o = []; foreach (cre_botigues($tdas) as $t) foreach (cre_hi($t) as $k => $x) if ($x[0] && $x[1] !== null) $o[] = [$t, (string)$k];
    return $o;
}
function cre_copia_taula(): void {
    ex('CREATE TABLE IF NOT EXISTS t44cre_copia (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, creat DATETIME NOT NULL, tienda INT NOT NULL, files MEDIUMTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');   // abans de la transacció (CREATE fa commit)
}
function cre_copia(int $tie, array $files): void {
    if ($files) ex('INSERT INTO t44cre_copia (creat, tienda, files) VALUES (?, ?, ?)', [date('Y-m-d H:i:s'), $tie, json_encode($files, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)]);
}
/** Treu les files pendents dels crèdits que ja consten cobrats (la fila cobrada es queda). */
function cre_arregla(): int {
    cre_copia_taula(); $per = []; foreach (cre_repetits() as [$t, $k]) $per[$t][] = $k;
    $n = 0; db()->beginTransaction();
    try {
        foreach ($per as $t => $ks) { $copia = [];
            foreach ($ks as $k) { [$w, $p] = cre_on((int)$t, $k); array_push($copia, ...q("SELECT * FROM t44cre WHERE $w AND " . CRE_PEND, $p)); if (ex("DELETE FROM t44cre WHERE $w AND " . CRE_PEND, $p)) $n++; }
            cre_copia((int)$t, $copia); }
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    if ($n) registre('credits_arreglar', $n . ' crèdits que ja constaven cobrats');
    return $n;
}

/** Quants crèdits pendents té una botiga i quant sumen. */
function cre_compta(int $tie): array {
    $r = q1('SELECT COUNT(*) n, COALESCE(SUM(g_sal), 0) s, MIN(g_fec) a, MAX(g_fec) b FROM t44cre WHERE tienda = ? AND COALESCE(g_sal, 0) > 0 AND ' . CRE_PEND, [$tie]);
    return ['n' => (int)($r['n'] ?? 0), 's' => round((float)($r['s'] ?? 0), 2), 'de' => substr((string)($r['a'] ?? ''), 0, 10), 'a' => substr((string)($r['b'] ?? ''), 0, 10)];
}
/** 2.789.9 (16/12/2026, l'usuari: «Hostalets no tiene créditos, es un error»): treu tots els crèdits pendents d'una botiga (còpia prèvia a t44cre_copia; els cobrats es queden). */
function cre_buida(int $tie): int {
    cre_copia_taula(); db()->beginTransaction();
    try {
        cre_copia($tie, q('SELECT * FROM t44cre WHERE tienda = ? AND ' . CRE_PEND, [$tie]));
        $n = ex('DELETE FROM t44cre WHERE tienda = ? AND ' . CRE_PEND, [$tie]); db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    if ($n) registre('credits_buidar', "botiga $tie: $n crèdits pendents trets");
    return $n;
}

/** Compara el T44CRE.DB d'una caixa amb la base. No canvia res. files: clau => [tipus P cobrat allà | S saldo més petit allà | F pendent allà i aquí no hi és | N pendent aquí i allà no hi és, data, z, tiquet, codi client, nom, total, saldo aquí, saldo allà, fila]. */
function cre_compara(int $tie, string $ruta): array {
    $cap = fw_px_cap($ruta); $mal = t('Aquest fitxer no és el dels crèdits. Ha de ser T44CRE.DB.');
    if ($cap === '') throw new RuntimeException($mal);
    try { $camps = array_map(fn($c) => strtolower((string)$c[0]), fw_px_esquema($cap)['camps']); } catch (Throwable $e) { throw new RuntimeException($mal); }
    if (array_diff(['g_numz', 'g_doc', 'g_fec', 'g_hor', 'g_cli', 'g_nomc', 'g_tot', 'g_sal', 'g_pag', 'g_any'], $camps)) throw new RuntimeException($mal);
    $hi = cre_hi($tie); $o = ['files' => [], 'comuns' => 0, 'alla' => 0, 'aqui' => count(array_filter($hi, fn($x) => $x[1] !== null))]; $vist = []; $darrer = '';
    $off = 0; $tros = fw_px_tros($ruta);
    do {
        [$fs, $tot] = fw_px_files($ruta, $off, $tros); $off += count($fs);
        foreach ($fs as $f) {
            $k = cre_clau($f); $c = cre_cobrat($f); $s = cre_sal($f); $x = $hi[$k] ?? null; if ($x) { $o['comuns']++; $vist[$k] = true; } $darrer = max($darrer, substr((string)$f['g_fec'], 0, 10)); if (!$c && $s > 0.004) $o['alla']++;
            if ($x) { if ($x[1] === null) continue; $t = $c ? 'P' : ($s < $x[1] - 0.004 ? 'S' : ''); if ($t === '') continue; }
            else { if ($c || $s <= 0.004) continue; $t = 'F'; }
            $o['files'][$k] = [$t, substr((string)$f['g_fec'], 0, 10), cre_num($f['g_numz']), (int)$f['g_doc'], (int)$f['g_cli'], trim((string)$f['g_nomc']), round((float)$f['g_tot'], 2), $x ? $x[1] : 0, $c ? 0 : $s, $f];
        }
    } while ($fs && $off < $tot);
    if ($off < $tot) throw new RuntimeException(t('El fitxer està incomplet: tanca el tpvwin i torna-hi.'));
    // 2.846: els pendents d'aquí que el tpvwin no té (fins a l'últim dia del fitxer); no es marquen sols
    foreach (q('SELECT * FROM t44cre WHERE tienda = ? AND COALESCE(g_sal, 0) > 0.004 AND ' . CRE_PEND, [$tie]) as $f) { $k = cre_clau($f); $d = substr((string)$f['g_fec'], 0, 10);
        if (isset($vist[$k]) || $d > $darrer) continue;
        $o['files'][$k] = ['N', $d, cre_num($f['g_numz']), (int)$f['g_doc'], (int)$f['g_cli'], trim((string)$f['g_nomc']), round((float)$f['g_tot'], 2), cre_sal($f), 0, $f]; }
    uasort($o['files'], fn($a, $b) => strcmp($b[1], $a[1]) ?: $a[3] <=> $b[3]);
    return $o;
}
/** Deixa com al fitxer els crèdits triats (claus). */
function cre_aplica(int $tie, string $ruta, array $tria): int {
    cre_copia_taula(); $c = cre_compara($tie, $ruta); $cols = array_map(fn($x) => strtolower((string)$x['Field']), q('SHOW COLUMNS FROM t44cre')); $n = 0; $copia = [];
    db()->beginTransaction();
    try {
        foreach (array_unique(array_map('strval', $tria)) as $k) { $x = $c['files'][$k] ?? null; if (!$x) continue;
            if ($x[0] === 'F') { $f = ['tienda' => $tie] + array_intersect_key($x[9], array_flip($cols));
                ex('INSERT INTO t44cre (' . implode(', ', array_map(fn($y) => "`$y`", array_keys($f))) . ') VALUES (' . implode(', ', array_fill(0, count($f), '?')) . ')', array_values($f)); $n++; continue; }
            [$w, $p] = cre_on($tie, $k); array_push($copia, ...q("SELECT * FROM t44cre WHERE $w", $p));
            $n += cre_canvia($tie, [[$k, $x[0] === 'P' || $x[0] === 'N' ? 'C' : $x[8]]]);
        }
        cre_copia($tie, $copia); db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    if ($n) registre('credits_tpvwin', "botiga $tie: $n crèdits com al tpvwin");
    return $n;
}
