<?php
// ALBARANS DE VENDA QUE SOBREN (2.629, 09/12/2026, l'usuari va comparar la producció de FACWIN i la de la web: al novembre n'hi havia 60 de més).
// El traspàs de FACWIN afegeix i actualitza, però no esborra: si a FACWIN s'esborra un albarà o una línia que ja havia entrat, aquí s'hi queda.
// Aquí es busca el que hi ha a la base i no és al paquet. Només s'ensenya; s'esborra el que es marca, amb la contrasenya de l'operador.
//   tipus 'alb' = l'albarà sencer no és al paquet · 'lin' = l'albarà hi és, però té línies de més.
//   bloc ≠ ''   = no es pot esborrar des d'aquí (facturat, any tancat, un altre client o una altra data).
require_once __DIR__ . '/albara.php';

const FW_SOBRA_MAX = 300;   // com a molt, els albarans que s'ensenyen de cop

/** Les files d'una taula del paquet, d'una en una (a trossos, com el traspàs). */
function fw_sobra_files(string $ruta): Generator {
    $off = 0; $tros = fw_px_tros($ruta);
    do { [$fs, $tot] = fw_px_files($ruta, $off, $tros); $off += count($fs); foreach ($fs as $f) yield $f; } while ($fs && $off < $tot);
}

/** Capçaleres del paquet: [clau => fila, sèrie => [número més petit, número més gran]]. */
function fw_sobra_caps(string $rc): array {
    $caps = []; $lim = [];
    foreach (fw_sobra_files($rc) as $f) {
        $k = (string)($f['alb_clave'] ?? ''); if ($k === '') continue;
        $caps[$k] = $f; $s = (string)($f['alb_serie'] ?? ''); $n = (int)($f['alb_num'] ?? 0);
        $lim[$s] = isset($lim[$s]) ? [min($lim[$s][0], $n), max($lim[$s][1], $n)] : [$n, $n];
    }
    return [$caps, $lim];
}

/** El que hi ha a la base i no és al paquet. $rc / $rl = albcab.db i alblin.db del paquet; $des = des de quina data ('' = tot l'any);
 *  $nomes = només aquests albarans (null = tots). Torna [albarans, capçaleres del paquet, línies del paquet dels albarans trobats]. */
function fw_sobra(string $rc, string $rl, int $any, string $des = '', ?array $nomes = null): array {
    [$caps, $lim] = fw_sobra_caps($rc);
    $nums = []; foreach (fw_sobra_files($rl) as $f) { $k = (string)($f['lin_clave'] ?? ''); if ($k !== '') $nums[$k][(int)($f['lin_num'] ?? 0)] = round((float)($f['lin_imp'] ?? 0), 2); }
    if (!$caps || !$nums) throw new RuntimeException(t('El paquet no porta els albarans de venda.'));
    $w = ['c.`any` = ?']; $p = [$any];
    if ($des !== '') { $w[] = 'c.alb_fec >= ?'; $p[] = $des; }
    if ($nomes !== null) { if (!$nomes) return [[], $caps, $nums]; $w[] = 'c.alb_clave IN (' . implode(',', array_fill(0, count($nomes), '?')) . ')'; $p = array_merge($p, $nomes); }
    if (!veu_serie()) { $w[] = "COALESCE(c.alb_serie, '') <> ?"; $p[] = SERIE_PRIVADA; }
    $tancat = in_array($any, anys_tancats(), true); $o = [];
    $tots = q('SELECT c.alb_clave, c.alb_serie, c.alb_num, c.alb_cli, c.alb_fec, c.alb_fact, c.alb_pts, cl.cli_raz FROM albcab c LEFT JOIN clients cl ON cl.cli_cod = c.alb_cli WHERE ' . implode(' AND ', $w) . ' ORDER BY c.alb_fec, c.alb_serie, c.alb_num', $p);
    foreach (array_chunk($tots, 500) as $bloc) {
        $ls = [];
        // les línies sense quantitat, devolució ni import no compten: FACWIN les neteja sovint i no canvien res
        foreach (q('SELECT lin_clave, lin_num, lin_art, lin_des, lin_can, lin_dev, lin_imp FROM alblin WHERE `any` = ? AND lin_clave IN (' . implode(',', array_fill(0, count($bloc), '?')) . ')
                    AND (COALESCE(lin_can, 0) <> 0 OR COALESCE(lin_dev, 0) <> 0 OR COALESCE(lin_imp, 0) <> 0) ORDER BY lin_clave, lin_num', array_merge([$any], array_column($bloc, 'alb_clave'))) as $l) $ls[(string)$l['lin_clave']][] = $l;
        foreach ($bloc as $c) {
            $k = (string)$c['alb_clave']; $fw = $caps[$k] ?? null; $fec = substr((string)$c['alb_fec'], 0, 10); $bl = '';
            if (!$fw) {
                // un número més gran que l'últim del paquet (o d'una sèrie que no hi és) s'ha fet després o en aquest programa: no sobra
                $m = $lim[(string)$c['alb_serie']] ?? null; $n = (int)$c['alb_num'];
                if (!$m || $n < $m[0] || $n > $m[1]) continue;
                $tipus = 'alb'; $sobren = $ls[$k] ?? [];
            } else {
                $tipus = 'lin'; $sobren = array_values(array_filter($ls[$k] ?? [], fn($l) => !isset($nums[$k][(int)$l['lin_num']])));
                if (!$sobren) continue;
                if ((int)$c['alb_cli'] !== (int)($fw['alb_cli'] ?? 0) || $fec !== substr((string)($fw['alb_fec'] ?? ''), 0, 10)) $bl = t('A FACWIN aquest número és d\'un altre client o d\'una altra data: mira\'l.');
            }
            if (trim((string)$c['alb_fact']) !== '') $bl = t('facturat') . ' (' . trim((string)$c['alb_fact']) . ')';
            if ($tancat) $bl = t('Exercici tancat');
            $o[] = ['k' => $k, 'tipus' => $tipus, 'ser' => (string)$c['alb_serie'], 'num' => (int)$c['alb_num'], 'fec' => $fec, 'cli' => (int)$c['alb_cli'], 'nom' => (string)$c['cli_raz'], 'bloc' => $bl,
                    'ls' => array_map(fn($l) => ['n' => (int)$l['lin_num'], 'art' => (int)$l['lin_art'], 'des' => (string)$l['lin_des'], 'can' => (float)$l['lin_can'], 'dev' => (float)$l['lin_dev'], 'imp' => round((float)$l['lin_imp'], 2)], $sobren)];
        }
    }
    return [$o, $caps, $nums];
}

/** Els totals que ha de tenir l'albarà quan ja no hi ha les línies de més: si ha quedat com a FACWIN, els de FACWIN; si no, els de les seves línies. */
function fw_sobra_totals(array $cab, array $queden, array $fw, array $numsFw): array {
    $igual = true; $vist = [];
    foreach ($queden as $l) {
        $n = (int)$l['lin_num']; $imp = round((float)$l['lin_imp'], 2); $vist[$n] = true;
        if (abs($imp - ($numsFw[$n] ?? 0.0)) >= 0.011) { $igual = false; break; }
    }
    if ($igual) foreach ($numsFw as $n => $imp) if (!isset($vist[$n]) && abs($imp) >= 0.011) { $igual = false; break; }
    if ($igual) {
        $t = ['alb_pts' => round((float)($fw['alb_pts'] ?? 0), 2), 'alb_des' => round((float)($fw['alb_des'] ?? 0), 2)];
        for ($i = 1; $i <= 3; $i++) foreach (['bru', 'bim', 'iva', 'tiva', 'req', 'treq'] as $c) $t["alb_$c$i"] = round((float)($fw["alb_$c$i"] ?? 0), 2);
        return $t;
    }
    for ($i = 1; $i <= 3; $i++) if (abs((float)($cab["alb_req$i"] ?? 0)) >= 0.005) throw new RuntimeException(t('porta recàrrec i no és igual que a FACWIN: traspassa\'l primer (Matxacar).'));
    return alb_totals(array_map(fn($l) => ['lin_iva' => (float)$l['lin_iva'], 'lin_imp' => (float)$l['lin_imp']], $queden), (string)(($cab['alb_tip'] ?? '') ?: 'T'), (float)($cab['alb_dto'] ?? 0));
}

/** Esborra els albarans i les línies de més dels albarans triats (clau => números de línia que s'han vist a la pantalla). Es torna a mirar tot
 *  abans: només surt el que encara sobra i és el mateix que s'ha ensenyat. Cada albarà, amb la seva transacció. */
function fw_sobra_esborra(string $rc, string $rl, int $any, array $tria): array {
    $r = ['albarans' => 0, 'linies' => 0, 'avisos' => []];
    albpag_taula();   // fora de cap transacció (CREATE / ALTER fan commit)
    [$o, $caps, $nums] = fw_sobra($rc, $rl, $any, '', array_map('strval', array_keys($tria)));
    $hi = array_column($o, null, 'k');
    foreach ($tria as $k => $vistes) {
        $k = (string)$k; $a = $hi[$k] ?? null; $nom = $a ? $a['ser'] . '-' . $a['num'] : $k;
        if (!$a) { $r['avisos'][] = $nom . ': ' . t('ja no sobra.'); continue; }
        if ($a['bloc'] !== '') { $r['avisos'][] = $nom . ': ' . $a['bloc']; continue; }
        $ara = array_column($a['ls'], 'n'); $vistes = array_map('intval', (array)$vistes); sort($ara); sort($vistes);
        if ($ara !== $vistes) { $r['avisos'][] = $nom . ': ' . t('ha canviat: torna a mirar-ho.'); continue; }
        db()->beginTransaction();
        try {
            $cab = q1('SELECT * FROM albcab WHERE `any` = ? AND alb_clave = ? FOR UPDATE', [$any, $k]);
            if (!$cab || trim((string)$cab['alb_fact']) !== '') throw new RuntimeException(t('ha canviat: torna a mirar-ho.'));
            if ($a['tipus'] === 'alb') {   // com albara.php › Esborrar l'albarà
                ex('DELETE FROM alblin WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
                ex('DELETE FROM albcab WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
                prv_alliberar($any, false, (string)$cab['alb_serie'], (int)$cab['alb_num']);
                albpag_baixa($any, $k);
                try { ex('UPDATE comcab SET alb_fact = NULL WHERE `any` = ? AND alb_fact = ?', [$any, $k]); } catch (PDOException $e) { if ((int)($e->errorInfo[1] ?? 0) !== 1146) throw $e; }
            } else {
                ex('DELETE FROM alblin WHERE `any` = ? AND lin_clave = ? AND lin_num IN (' . implode(',', array_fill(0, count($ara), '?')) . ')', array_merge([$any, $k], $ara));
                $t = fw_sobra_totals($cab, q('SELECT lin_num, lin_iva, lin_imp FROM alblin WHERE `any` = ? AND lin_clave = ?', [$any, $k]), $caps[$k], $nums[$k] ?? []);
                ex('UPDATE albcab SET ' . implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($t))) . ' WHERE `any` = ? AND alb_clave = ?', array_merge(array_values($t), [$any, $k]));
                albpag_alta($any, $k);
            }
            db()->commit();
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('erpweb facwin sobra ' . $k . ': ' . $e->getMessage()); $r['avisos'][] = $nom . ': ' . ($e instanceof PDOException ? motivo_bd($e) : $e->getMessage()); continue;
        }
        if ($a['tipus'] === 'alb') $r['albarans']++; else $r['linies'] += count($ara);
        registre('facwin_sobra', "$any $nom · client " . $a['cli'] . ' · ' . $a['fec'] . ' · ' . ($a['tipus'] === 'alb' ? 'albarà sencer' : 'línies de més') . ': '
            . mb_substr(implode(', ', array_map(fn($l) => $l['art'] . ' ' . $l['des'] . ' × ' . $l['can'], $a['ls'])), 0, 400));
    }
    return $r;
}
