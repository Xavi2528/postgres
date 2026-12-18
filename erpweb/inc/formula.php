<?php
// Fórmules (escandalls) com FACWIN (formula.pas): capçalera forcab, línies forlin.
//   2.822 (l'usuari: «si gramos es uno, kg es mil, todas las medidas se pasan a gramos para hacer los cálculos»; comprovat amb les 221 fórmules de FACWIN):
//   Grams = Quantitat x factor de la mesura (gmed, en quilos) x 1000; % Quan = grams x 100 / suma de grams; Quantitat Total (for_tcan) = suma en QUILOS.
//   Línia d'article: Cost = Preu (per quilo) x quilos; si la mesura va per unitats (gmed.g_uni: ous...), Preu x Quantitat. Cada línia té la SEVA mesura (lin_codm).
//   Línia de despesa (lin_car = 'G', taula fordes): sense % → despesa fixa (Preu x Quantitat);
//   amb % → despesa percentual: % sobre la Base (art_base) i/o sobre les Despeses Fixes (art_fijo).
//   Totals: Base (for_tot1), Despeses Fixes (for_tot2), Despeses (for_tot3), Cost Fabricació (for_pts) i Quantitat Total (for_tcan).
declare(strict_types=1);

/** Mesures (gmed): [codi => [des, eq (quilos d'una unitat), uni (1 = el preu va per unitat)]]. */
function for_mesures(): array {
    static $m = null; if ($m !== null) return $m; $m = [];
    foreach (q('SELECT g_cod, g_des, g_med, g_uni FROM gmed ORDER BY g_cod') as $r) $m[(int)$r['g_cod']] = ['des' => trim((string)$r['g_des']), 'eq' => (float)($r['g_med'] ?? 0) ?: 1.0, 'uni' => !empty($r['g_uni']) ? 1 : 0];
    return $m;
}
/** 2.824: mesura d'una línia desada. Mana el NOM (lin_med): FACWIN a vegades hi té el codi (lin_codm) equivocat (fórmula 33: SAL, «GRAMOS» amb el codi de LITROS). null = la de l'article. */
function for_mesura_linia(?string $med, $codm): ?int {
    $n = mb_strtoupper(trim((string)$med)); if ($n !== '') foreach (for_mesures() as $c => $m) if (mb_strtoupper($m['des']) === $n) return $c;
    return $codm !== null && isset(for_mesures()[(int)$codm]) ? (int)$codm : null;
}
/** Posa la mesura $cod a una línia (nom, equivalència i si va per unitats). */
function for_posa_mesura(array $l, ?int $cod): array { $m = for_mesures()[$cod ?? 0] ?? null; return ['codm' => $m ? $cod : null, 'med' => $m['des'] ?? '', 'eq' => $m['eq'] ?? 1.0, 'uni' => $m['uni'] ?? 0] + $l; }
/** Quantitat d'una línia en la unitat d'estoc i de preu: quilos, o unitats si la mesura va per unitats. */
function for_kg(array $l, float $can): float { return !empty($l['uni']) ? $can : $can * (float)($l['eq'] ?? 1); }
/** Preu actual d'un article per a la fórmula: si té fórmula (art_ctai), el cost de fabricació; si no, el preu de compra. Amb la mesura. */
function for_article(int $art): ?array {
    $a = q1('SELECT a.art_cod, a.art_des, a.art_cos, a.art_pcom, a.art_ctai, a.art_med FROM articles a WHERE a.art_cod = ?', [$art]);
    if (!$a) return null;
    $pre = trim((string)$a['art_ctai']) !== '' ? (float)$a['art_cos'] : (float)$a['art_pcom'];
    return for_posa_mesura(['des' => (string)$a['art_des'], 'pre' => round($pre, 4)], $a['art_med'] !== null ? (int)$a['art_med'] : null);
}
/** Despesa (fordes). */
function for_despesa(int $cod): ?array {
    $d = q1('SELECT art_cod, art_des, pvc, dto, art_base, art_fijo FROM fordes WHERE art_cod = ?', [$cod]);
    if (!$d) return null;
    return ['des' => (string)$d['art_des'], 'pre' => $d['pvc'] !== null ? (float)$d['pvc'] : null, 'dto' => $d['dto'] !== null ? (float)$d['dto'] : null, 'base' => !empty($d['art_base']), 'fix' => !empty($d['art_fijo'])];
}
/**
 * Calcula les línies i els totals. $ls: [art, des, pre, can, dto, g (bool), med, eq, codm, uni]. Torna [línies amb imp/can2/cme, totals].
 */
function for_calcula(array $ls): array {
    $sGr = 0.0; $s1 = 0.0; $s2 = 0.0; $s3 = 0.0;
    foreach ($ls as &$l) {
        $l['dto'] = (float)($l['dto'] ?? 0); $l['imp'] = 0.0;
        if (!$l['g']) { $l['gr'] = (float)$l['can'] * (float)($l['eq'] ?? 1) * 1000; $l['imp'] = round((float)$l['pre'] * for_kg($l, (float)$l['can']), 2); $sGr += $l['gr']; $s1 += $l['imp']; }
        elseif ($l['dto'] == 0) { $l['imp'] = round((float)$l['pre'] * (float)$l['can'], 2); $s2 += $l['imp']; }
    }
    unset($l); $s1 = round($s1, 2); $s2 = round($s2, 2);
    foreach ($ls as &$l) {
        $l['can2'] = (!$l['g'] && $sGr != 0) ? round($l['gr'] * 100 / $sGr, 2) : 0.0;
        $l['cme'] = $l['g'] ? ($l['dto'] == 0 ? (float)$l['can'] : null) : round((float)$l['can'] * (float)($l['eq'] ?? 1), 6);
        if ($l['g'] && $l['dto'] != 0) {
            $d = $l['art'] ? for_despesa((int)$l['art']) : null; $x = 0.0;
            if ($d && $d['base']) $x += round($s1 * $l['dto'] / 100, 2);
            if ($d && $d['fix']) $x += round($s2 * $l['dto'] / 100, 2);
            $l['imp'] = $x; $s3 += $x;
        }
    }
    unset($l); $s3 = round($s3, 2); $pts = round($s1 + $s2 + $s3, 2);
    $por = fn($x) => ($x != 0 && $pts != 0) ? round($x * 100 / $pts, 2) : null;
    return [$ls, ['for_tot1' => $s1, 'for_tot2' => $s2, 'for_tot3' => $s3, 'for_pts' => $pts, 'for_tcan' => round($sGr / 1000, 6), 'for_por1' => $por($s1), 'for_por2' => $por($s2), 'for_por3' => $por($s3)]];
}
/** Línies desades d'una fórmula, amb la descripció i el preu actuals dels articles i despeses (com FACWIN en obrir-la). */
function for_linies(float $cod, bool $actualitza = true): array {
    $ls = []; for_memo_taula(); $mem = []; foreach (q('SELECT num, tex FROM formemol WHERE for_cod = ?', [$cod]) as $r) $mem[(int)$r['num']] = (string)$r['tex'];
    foreach (q('SELECT * FROM forlin WHERE lin_for = ? ORDER BY lin_num', [$cod]) as $r) {
        $g = strtoupper((string)$r['lin_car']) === 'G';
        $l = ['art' => $r['lin_art'] !== null ? (int)$r['lin_art'] : null, 'des' => (string)$r['lin_des'], 'pre' => (float)$r['lin_pre'], 'can' => (float)$r['lin_can'], 'dto' => (float)($r['lin_dto'] ?? 0),
              'g' => $g, 'med' => (string)($r['lin_med'] ?? ''), 'eq' => $r['lin_eq'] !== null ? (float)$r['lin_eq'] : 1.0, 'codm' => $g ? null : for_mesura_linia($r['lin_med'], $r['lin_codm']), 'uni' => 0, 'base' => false, 'fix' => false];
        if (!$l['art'] && isset($mem[(int)$r['lin_num']]) && for_memo_curt($mem[(int)$r['lin_num']]) === rtrim($l['des'])) $l['des'] = $mem[(int)$r['lin_num']];   // 2.825: el text sencer del procés (si FACWIN l'ha canviat, mana FACWIN)
        if (!$g && $l['codm'] !== null) $l = for_posa_mesura($l, $l['codm']);   // la mesura de la línia mana sobre la de l'article (SAL: 60 GRAMS aquí, en KILOS a la fitxa)
        if ($actualitza && $l['art']) {
            if ($g) { $d = for_despesa($l['art']); if ($d) { $l['des'] = $d['des']; if ($d['pre'] !== null && $l['dto'] == 0) $l['pre'] = $d['pre']; $l['base'] = $d['base']; $l['fix'] = $d['fix']; } }
            else { $a = for_article($l['art']); if ($a) { $l['des'] = $a['des']; $l['pre'] = $a['pre']; if ($l['codm'] === null) $l = for_posa_mesura($l, $a['codm']); } }
        }
        $ls[] = $l;
    }
    return $ls;
}
/** Desa les línies i els totals d'una fórmula (dins d'una transacció). */
function for_desa_linies(float $cod, array $cab, array $ls): array {
    [$ls, $tot] = for_calcula($ls);
    ex('DELETE FROM forlin WHERE lin_for = ?', [$cod]); ex('DELETE FROM formemol WHERE for_cod = ?', [$cod]); $n = 0;
    foreach ($ls as $l) {
        if (!$l['art'] && trim($l['des']) === '') continue;
        ex('INSERT INTO forlin (lin_for, lin_num, lin_fec, lin_gru, lin_art, lin_des, lin_pre, lin_can, lin_imp, lin_can2, lin_dto, lin_car, lin_canf, lin_cme, lin_med, lin_eq, lin_codm) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
           [$cod, ++$n, $cab['for_fec'] ?? null, $cab['for_gru'] ?? null, $l['art'], for_memo_curt($l['des']), $l['pre'], $l['can'], $l['imp'], $l['can2'], $l['dto'] ?: null, $l['g'] ? 'G' : null,
            $cab['for_canf'] ?? null, $l['cme'], $l['g'] ? null : ($l['med'] ?: null), $l['g'] ? null : $l['eq'], $l['g'] ? null : $l['codm']]);
        if (!$l['art'] && for_memo_curt($l['des']) !== $l['des']) ex('INSERT INTO formemol (for_cod, num, tex) VALUES (?,?,?)', [$cod, $n, $l['des']]);   // text llarg o de diverses ratlles
    }
    $ss = []; $vv = []; foreach ($tot as $c => $v) { $ss[] = "`$c` = ?"; $vv[] = $v; }
    ex('UPDATE forcab SET ' . implode(', ', $ss) . ' WHERE for_cod = ?', array_merge($vv, [$cod]));
    return $tot;
}
/** Recalcula totes les fórmules amb els preus actuals i posa el cost de fabricació als articles que en tenen (com FACWIN). Torna [fórmules, articles]. */
function for_recalcula_totes(): array {
    $nf = 0; $na = 0;
    foreach (q('SELECT * FROM forcab ORDER BY for_cod') as $c) {
        $tot = for_desa_linies((float)$c['for_cod'], $c, for_linies((float)$c['for_cod'])); $nf++;
        foreach (q('SELECT art_cod, art_pf FROM articles WHERE TRIM(art_ctai) = ?', [rtrim(rtrim(number_format((float)$c['for_cod'], 2, '.', ''), '0'), '.')]) as $a) {
            $pf = (float)($a['art_pf'] ?? 0);
            $cos = ($pf == 0 || $tot['for_tcan'] == 0) ? $tot['for_pts'] : $tot['for_pts'] / ($tot['for_tcan'] / $pf);
            ex('UPDATE articles SET art_cos = ? WHERE art_cod = ?', [round($cos, 2), (int)$a['art_cod']]); $na++;
        }
    }
    return [$nf, $na];
}
// ---- 2.825: el comentari de la fórmula és UN camp memo (taula formemo). Les 4 ratlles de FACWIN (for_tex1..4) no es toquen: es veuen juntes fins que es desa el memo.
/** Fora de cap transacció (CREATE fa commit). */
function for_memo_taula(): void { static $f = false; if ($f) return; ex('CREATE TABLE IF NOT EXISTS formemo (for_cod DECIMAL(15,2) NOT NULL PRIMARY KEY, tex TEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex('CREATE TABLE IF NOT EXISTS formemol (for_cod DECIMAL(15,2) NOT NULL, num INT NOT NULL, tex TEXT NULL, PRIMARY KEY (for_cod, num)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); $f = true; }
/** El que cap a la línia de FACWIN (lin_des, 40 lletres, una ratlla); el text sencer va a formemol. */
function for_memo_curt(string $t): string { return rtrim(mb_substr((string)preg_replace('/\s+/u', ' ', $t), 0, 40)); }
function for_memo_facwin(array $c): string { $o = []; for ($i = 1; $i <= 4; $i++) $o[] = rtrim((string)($c["for_tex$i"] ?? '')); return trim(implode("\n", $o), "\n"); }
function for_memo(array $c): string { $m = q1('SELECT tex FROM formemo WHERE for_cod = ?', [$c['for_cod']]); return $m ? (string)$m['tex'] : for_memo_facwin($c); }
function for_memo_desa(float $cod, string $t): void {
    $t = mb_substr(rtrim(str_replace(["\r\n", "\r"], "\n", $t)), 0, 20000); $c = q1('SELECT * FROM forcab WHERE for_cod = ?', [$cod]) ?? [];
    ex('DELETE FROM formemo WHERE for_cod = ?', [$cod]);
    if ($t !== for_memo_facwin($c)) ex('INSERT INTO formemo (for_cod, tex) VALUES (?,?)', [$cod, $t]);   // igual que a FACWIN: no cal, i així segueix els canvis de FACWIN
}
