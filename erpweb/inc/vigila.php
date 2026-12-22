<?php
// 2.926 (22/12/2026, l'usuari: «detectar si han hecho cambios rápidos en los albaranes» · «no es una incidencia, es un aviso que me has de dar a mí
// cuando yo entre» · «solo ha de salir en mi persona»): una persona tarda uns segons per albarà; un programa o una IA en fa molts en un minut.
// Es mira el Registre d'activitat (cada desar de l'Oficina ja hi queda apuntat: qui, quan, terminal) i es busquen RATXES: el mateix usuari
// desant VIG_N o més albarans (venda, compra, comandes, factures) en VIG_SEG segons. Només ho veu qui entra amb la llave maestra, a l'Inici.

const VIG_N = 6;      // més de 5 ...
const VIG_SEG = 60;   // ... en menys d'1 minut

/** L'últim id del registre que l'usuari ja ha vist (taula tres_conf, clau vig_vist). */
function vig_vist(): int {
    try { return (int)(q1("SELECT v FROM tres_conf WHERE k = 'vig_vist'")['v'] ?? 0); } catch (Throwable $e) { return 0; }
}
function vig_marca_vist(int $id): void {
    try {
        ex("CREATE TABLE IF NOT EXISTS tres_conf (k VARCHAR(40) NOT NULL PRIMARY KEY, v VARCHAR(255) NULL)");
        ex("DELETE FROM tres_conf WHERE k = 'vig_vist'"); ex("INSERT INTO tres_conf (k, v) VALUES ('vig_vist', ?)", [(string)$id]);
    } catch (Throwable $e) { error_log('erpweb vig_marca_vist: ' . $e->getMessage()); }
}
/** Les ratxes ràpides des de l'últim cop vist (com a molt 60 dies enrere): [[usuari, ini, fi, n, terminal, pantalles], ...] i l'últim id mirat. */
function vig_ratxes(): array {
    if (!registre_taula()) return [[], 0];
    $des = vig_vist(); $o = []; $max = $des;
    try {
        $rs = q("SELECT id, data, usuari, terminal, detall FROM registre WHERE id > ? AND accio = 'desar' AND data >= DATE_SUB(NOW(), INTERVAL 60 DAY)
                 AND (detall LIKE 'albara.php%' OR detall LIKE 'compra.php%' OR detall LIKE 'obalb.php%' OR detall LIKE 'factura.php%') ORDER BY usuari, data, id", [$des]);
    } catch (Throwable $e) { error_log('erpweb vig_ratxes: ' . $e->getMessage()); return [[], $des]; }
    $per = [];
    foreach ($rs as $r) { $max = max($max, (int)$r['id']); $per[(string)($r['usuari'] ?? '')][] = $r; }
    try { $max = max($max, (int)(q1('SELECT MAX(id) m FROM registre')['m'] ?? 0)); } catch (Throwable $e) {}
    foreach ($per as $u => $ls) {
        $n = count($ls); $i = 0;
        while ($i < $n) {
            $t0 = strtotime((string)$ls[$i]['data']); $j = $i;
            while ($j + 1 < $n && strtotime((string)$ls[$j + 1]['data']) - $t0 <= VIG_SEG) $j++;
            if ($j - $i + 1 >= VIG_N) {
                // s'allarga la ratxa mentre cada desar arriba a menys de VIG_SEG de l'anterior
                while ($j + 1 < $n && strtotime((string)$ls[$j + 1]['data']) - strtotime((string)$ls[$j]['data']) <= VIG_SEG) $j++;
                $pg = []; foreach (array_slice($ls, $i, $j - $i + 1) as $x) { $p = strtok((string)$x['detall'], ' ?'); $pg[$p] = ($pg[$p] ?? 0) + 1; }
                $o[] = [$u !== '' ? $u : '?', (string)$ls[$i]['data'], (string)$ls[$j]['data'], $j - $i + 1, $ls[$i]['terminal'], $pg];
                $i = $j + 1;
            } else $i++;
        }
    }
    usort($o, fn($a, $b) => strcmp($b[1], $a[1]));
    return [$o, $max];
}
