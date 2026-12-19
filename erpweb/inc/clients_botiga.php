<?php
// CLIENTS DE LES BOTIGUES (2.830, 19/12/2026, l'usuari: «en la tienda 2 figaro no han entrado los clientes de la tienda 2»; «hemos de comprobar los
// clientes de todas las tiendas»; «ha de estar en la misma oficina i buscar por tienda»). Pantalla: clients_botiga.php.
// La Caixa busca els clients a t12cli. Els que arriben del programa vell (Connexió tpvwin i FACWIN) van a clitpv (i els dels paquets, a t12tras) i res
// no els passava a t12cli: en canviar una botiga a la Caixa nova, hi faltaven. Aquí es comparen i s'afegeixen NOMÉS els que falten:
//   · cap client de la Caixa no es canvia ni s'esborra;
//   · si el codi ja és d'un altre client a la Caixa, només s'avisa (passar-lo barrejaria crèdits i plantilles).
declare(strict_types=1);

function cb_botigues(): array {
    $o = []; foreach (q('SELECT em_cod, em_nom FROM t49ten WHERE em_cod > 0 AND NOT (COALESCE(em_baja, 0) <> 0) ORDER BY em_cod') as $r) $o[(int)$r['em_cod']] = trim((string)$r['em_nom']);
    return $o;
}
/** Clients del programa vell que ja són a la base, per codi. Mana clitpv; els de t12tras només hi posen els que allà no hi són (l'any més nou primer). */
function cb_vells(int $tie, string $camps = '*'): array {
    $o = [];
    foreach (["SELECT $camps FROM clitpv WHERE cli_tie = ?", "SELECT $camps FROM t12tras WHERE tienda = ? ORDER BY `any` DESC"] as $sql) {
        try { foreach (q($sql, [$tie]) as $r) if ((int)($r['cli_cod'] ?? 0) > 0 && trim((string)($r['cli_nom'] ?? '')) !== '') $o[(int)$r['cli_cod']] ??= $r; }
        catch (Throwable $e) { error_log('erpweb clients botiga: ' . $e->getMessage()); }   // una base sense una d'aquestes taules
    }
    return $o;
}
/** Clients del fitxer, per codi: T12CLI.DB de C:\tpvwin\<any> de la botiga, o CLITPV.DB de C:\facwin\1 (2.842: porta totes les botigues, columna cli_tie; només les files de $tie). */
function cb_fitxer(string $ruta, int $tie): array {
    $cap = fw_px_cap($ruta); if ($cap === '') throw new RuntimeException(t('El fitxer no és una taula del tpvwin.'));
    try { $s = fw_px_esquema($cap); } catch (Throwable $e) { throw new RuntimeException(t('El fitxer no és una taula del tpvwin.')); }
    if (array_diff(['cli_cod', 'cli_nom', 'cli_te1'], array_map(fn($c) => strtolower((string)$c[0]), $s['camps']))) throw new RuntimeException(t('Aquest fitxer no és el dels clients. Ha de ser T12CLI.DB o CLITPV.DB.'));
    [$fs, $tot] = fw_px_files($ruta); if (count($fs) !== $tot) throw new RuntimeException(t('El fitxer està incomplet: tanca el tpvwin i torna-hi.'));
    $o = []; foreach ($fs as $f) if ((!array_key_exists('cli_tie', $f) || (int)$f['cli_tie'] === $tie) && (int)($f['cli_cod'] ?? 0) > 0 && trim((string)($f['cli_nom'] ?? '')) !== '') $o[(int)$f['cli_cod']] = $f;
    if (!$o) throw new RuntimeException(t('El fitxer no porta cap client d\'aquesta botiga.'));
    return $o;
}
function cb_net($s): string { return mb_strtoupper(trim((string)preg_replace('/\s+/u', ' ', (string)$s))); }
/** Compara. Cada fila: [codi, nom, telèfon, població, estat, nom al programa vell]. Estat: '' hi és · 'F' falta · 'D' el codi és d'un altre client. */
function cb_compara(int $tie, array $vells): array {
    $l = []; $n = ['caixa' => 0, 'vell' => count($vells), 'F' => 0, 'D' => 0];
    foreach (q('SELECT cli_cod, cli_nom, cli_te1, cli_pob FROM t12cli WHERE tienda = ?', [$tie]) as $r) {
        $c = (int)$r['cli_cod']; $n['caixa']++; $v = $vells[$c] ?? null; $d = $v && cb_net($v['cli_nom']) !== cb_net($r['cli_nom']); if ($d) $n['D']++;
        $l[$c] = [$c, trim((string)$r['cli_nom']), trim((string)$r['cli_te1']), trim((string)$r['cli_pob']), $d ? 'D' : '', $d ? trim((string)$v['cli_nom']) : ''];
    }
    foreach ($vells as $c => $v) if (!isset($l[$c])) { $n['F']++; $l[$c] = [$c, trim((string)$v['cli_nom']), trim((string)($v['cli_te1'] ?? '')), trim((string)($v['cli_pob'] ?? '')), 'F', '']; }
    usort($l, fn($a, $b) => [$a[4] === 'F' ? 0 : ($a[4] === 'D' ? 1 : 2), $a[0]] <=> [$b[4] === 'F' ? 0 : ($b[4] === 'D' ? 1 : 2), $b[0]]);
    return ['l' => $l, 'n' => $n];
}
/** Afegeix a la Caixa els que falten. Torna quants. */
function cb_afegeix(int $tie, array $vells): int {
    $cols = array_map(fn($c) => strtolower((string)$c['Field']), q('SHOW COLUMNS FROM t12cli')); $n = 0;
    db()->beginTransaction();
    try {
        $te = []; foreach (q('SELECT cli_cod FROM t12cli WHERE tienda = ?', [$tie]) as $r) $te[(int)$r['cli_cod']] = 1;
        foreach ($vells as $c => $v) {
            if (isset($te[$c])) continue;
            $x = ['tienda' => $tie];
            foreach ($cols as $k) if ($k !== 'tienda' && array_key_exists($k, $v)) $x[$k] = is_string($v[$k]) ? (rtrim($v[$k]) === '' ? null : rtrim($v[$k])) : $v[$k];
            ex('INSERT INTO t12cli (' . implode(', ', array_map(fn($y) => "`$y`", array_keys($x))) . ') VALUES (' . implode(', ', array_fill(0, count($x), '?')) . ')', array_values($x)); $n++;
        }
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    if ($n) registre('clients_botiga', "botiga $tie: $n clients afegits a la Caixa");
    return $n;
}
