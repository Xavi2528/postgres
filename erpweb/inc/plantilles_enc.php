<?php
// PLANTILLES D'ENCÀRRECS (2.777, 15/12/2026, l'usuari: a la botiga 5 «ha hecho como 12, o sea que coge cosas que ya no existen»; «tú vas arreglando las
// plantillas»). En entrar les dades del tpvwin, les plantilles noves s'afegien però les que allà ja s'havien tret es quedaven aquí, i GENERAR
// ENCARRECS de la Caixa feia encàrrecs de més. Carpeta «Plantilles» d'Actualitzar dades de FACWIN (facwin.php): es tria la botiga i el fitxer
// T70ENCL.DB del seu tpvwin (C:\tpvwin), surt la llista del que sobra, canvia o falta, i el que es marca queda igual que al tpvwin.
//   · Les fetes o canviades a la Caixa (historial tpw_planlog) surten avisades i SENSE marcar: poden ser més noves que les del tpvwin.
//   · Abans de canviar res, les files que hi havia es desen a t70encl_copia.
declare(strict_types=1);

const PLE_DIES = ['', 'Dl', 'Dt', 'Dc', 'Dj', 'Dv', 'Ds', 'Dg', 'F1', 'F2'];

/** Les línies del fitxer T70ENCL.DB, agrupades per «client|treballador|dia». */
function ple_fitxer(string $ruta): array {
    $cap = fw_px_cap($ruta); if ($cap === '') throw new RuntimeException(t('El fitxer no és una taula del tpvwin.'));
    try { $s = fw_px_esquema($cap); } catch (Throwable $e) { throw new RuntimeException(t('El fitxer no és una taula del tpvwin.')); }
    $camps = array_map(fn($c) => strtolower((string)$c[0]), $s['camps']);
    if (array_diff(['tpv_cli', 'tpv_tra', 'tpv_dia', 'tpv_num', 'tpv_art', 'tpv_can', 'tpv_fes'], $camps)) throw new RuntimeException(t('Aquest fitxer no és el de les plantilles. Ha de ser T70ENCL.DB.'));
    [$fs, $tot] = fw_px_files($ruta); if (count($fs) !== $tot) throw new RuntimeException(t('El fitxer està incomplet: tanca el tpvwin i torna-hi.'));
    $g = []; foreach ($fs as $f) if ((int)($f['tpv_cli'] ?? 0) > 0 && (int)($f['tpv_dia'] ?? 0) >= 1 && (int)$f['tpv_dia'] <= 9) $g[ple_clau($f)][] = $f;
    if (!$g) throw new RuntimeException(t('El fitxer no porta cap plantilla: no es toca res.'));
    return $g;
}
function ple_clau(array $f): string { return (int)$f['tpv_cli'] . '|' . (trim((string)($f['tpv_tra'] ?? '')) === '' ? '' : 'T') . '|' . (int)$f['tpv_dia']; }
/** El que compta d'un dia de plantilla per saber si és igual: articles, quantitats, preu lliure, extres que encara valen, hora i festiu. */
function ple_signa(array $ls): string {
    $avui = date('Y-m-d'); $o = [];
    foreach ($ls as $l) {
        $tar = trim((string)($l['tpv_tar'] ?? '')); $f2 = substr((string)($l['tpv_fec2'] ?? ''), 0, 10); $ex = $f2 !== '' && $f2 >= $avui;
        $o[] = implode(':', [(int)$l['tpv_art'], round((float)($l['tpv_can'] ?? 0), 3), $tar, $tar === '' ? round((float)($l['tpv_pre'] ?? 0), 4) : '', $ex ? substr((string)$l['tpv_fec1'], 0, 10) . $f2 . round((float)($l['tpv_can1'] ?? 0), 3) : '']);
    }
    sort($o); return implode(';', $o) . '#' . trim((string)($ls[0]['tpv_hor'] ?? '')) . '#' . (int)($ls[0]['tpv_fes'] ?? 0);
}
function ple_text(array $ls): string {
    return implode(' · ', array_map(fn($l) => rtrim(rtrim(number_format((float)($l['tpv_can'] ?? 0), 3, ',', ''), '0'), ',') . ' ' . trim((string)($l['tpv_des'] ?? ('#' . $l['tpv_art']))), $ls));
}
/** Compara. No canvia res. 'files' => [clau «S|cli|tra» => [tipus S sobra / C canvia / F falta, client, tra, nom, dies, ara, nou, tocada a la Caixa]]. */
function ple_compara(int $tie, array $nou): array {
    $ara = []; foreach (q('SELECT * FROM t70encl WHERE tienda = ? ORDER BY tpv_cli, tpv_dia, tpv_num', [$tie]) as $r) $ara[ple_clau($r)][] = $r;
    $noms = []; foreach (q('SELECT cli_cod, cli_nom FROM t12cli WHERE tienda = ?', [$tie]) as $r) $noms[(int)$r['cli_cod']] = trim((string)$r['cli_nom']);
    $toc = [];
    try { foreach (q('SELECT DISTINCT tpv_cli, tpv_tra, tpv_dia FROM `' . str_replace('`', '', (string)cfg('base')) . "_tpv`.tpw_planlog WHERE tienda = ? AND tpv_dia IS NOT NULL", [$tie]) as $r) $toc[ple_clau($r)] = true; } catch (Throwable $e) { error_log('erpweb plantilles historial: ' . $e->getMessage()); }   // encara no s'ha creat: ningú ha tocat cap plantilla a la Caixa
    $o = ['files' => [], 'iguals' => 0, 'aqui' => [], 'alla' => [], 'claus' => [], 'ara' => $ara];
    $ks = array_keys($ara + $nou); usort($ks, fn($a, $b) => array_map('intval', explode('|', $a)) <=> array_map('intval', explode('|', $b)));
    foreach ($ks as $k) {
        [$c, $tra, $d] = explode('|', $k); $a = $ara[$k] ?? []; $n = $nou[$k] ?? [];
        if ($a) $o['aqui']["$c|$tra"] = 1; if ($n) $o['alla']["$c|$tra"] = 1;
        if ($a && $n && ple_signa($a) === ple_signa($n)) { $o['iguals']++; continue; }
        $tip = !$n ? 'S' : (!$a ? 'F' : 'C'); $kk = "$tip|$c|$tra";
        $o['files'][$kk] ??= [$tip, (int)$c, $tra, $tra === '' ? ($noms[(int)$c] ?? '') : '', [], ple_text($a), ple_text($n), 0];
        $o['files'][$kk][4][] = PLE_DIES[(int)$d]; if (isset($toc[$k])) $o['files'][$kk][7] = 1; $o['claus'][$kk][] = $k;
    }
    uasort($o['files'], fn($x, $y) => [strpos('SCF', $x[0]), mb_strtolower($x[3])] <=> [strpos('SCF', $y[0]), mb_strtolower($y[3])]);
    $o['aqui'] = count($o['aqui']); $o['alla'] = count($o['alla']);
    return $o;
}
/** Deixa com al tpvwin el que s'ha triat (claus de 'files'). Torna quants clients s'han canviat. */
function ple_aplica(int $tie, array $nou, array $tria): int {
    $cols = array_map(fn($c) => strtolower((string)$c['Field']), q('SHOW COLUMNS FROM t70encl')); $txt = in_array('tpv_txt', $cols, true);
    ex('CREATE TABLE IF NOT EXISTS t70encl_copia (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, creat DATETIME NOT NULL, tienda INT NOT NULL, files MEDIUMTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');   // abans de la transacció (CREATE fa commit)
    $n = 0; $log = []; $c = ple_compara($tie, $nou); $copia = [];   // fora de la transacció: a PostgreSQL, una taula que falta (tpw_planlog) l'anul·laria
    db()->beginTransaction();
    try {
        foreach (array_unique(array_map('strval', $tria)) as $kk) {
            if (!isset($c['files'][$kk])) continue;
            foreach ($c['claus'][$kk] as $k) {
                [$cli, $tra, $d] = explode('|', $k); $vell = $c['ara'][$k] ?? []; array_push($copia, ...$vell);
                if ($vell) ex("DELETE FROM t70encl WHERE tienda = ? AND tpv_cli = ? AND tpv_dia = ? AND COALESCE(tpv_tra, '') " . ($tra === '' ? "= ''" : "<> ''"), [$tie, (int)$cli, (int)$d]);
                foreach ($nou[$k] ?? [] as $f) {
                    $x = ['tienda' => $tie] + array_intersect_key($f, array_flip($cols)); if ($txt && $vell) $x['tpv_txt'] = $vell[0]['tpv_txt'] ?? null;   // els textos posats a la Caixa es queden
                    ex('INSERT INTO t70encl (' . implode(', ', array_map(fn($y) => "`$y`", array_keys($x))) . ') VALUES (' . implode(', ', array_fill(0, count($x), '?')) . ')', array_values($x));
                }
            }
            $log[] = $kk; $n++;
        }
        if ($copia) ex('INSERT INTO t70encl_copia (creat, tienda, files) VALUES (?, ?, ?)', [date('Y-m-d H:i:s'), $tie, json_encode($copia, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)]);
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    if ($n) { registre('plantilles_tpvwin', "botiga $tie: $n clients com al tpvwin"); foreach (array_chunk($log, 20) as $t) registre('plantilles_tpvwin', implode(' · ', $t)); }
    return $n;
}