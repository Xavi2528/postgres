<?php
// 2.832 (19/12/2026, l'usuari: «la media del día de las cuatro últimas semanas» · «exceptuando que el día haya sido fiesta» ·
// «las fiestas entre semana ha de buscar las cuatro últimas fiestas entre semana»): els dies de FESTA.
// Les de Catalunya es calculen soles (amb la Setmana Santa); les locals s'escriuen a Empresa › Caixa › Comparativa de caixa
// (em_festes), una per línia: «20/01/2026» = totes les botigues; «20/01/2026 5» = només la botiga 5.

/** Diumenge de Pasqua (càlcul de Gauss/Meeus; no depèn de l'extensió calendar). */
function festa_pasqua(int $y): string {
    $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100; $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
    $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4; $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $x = $h + $l - 7 * $m + 114; return sprintf('%04d-%02d-%02d', $y, intdiv($x, 31), $x % 31 + 1);
}
/** Les festes de Catalunya d'un any: [data => true]. */
function festes_any(int $y): array {
    static $c = []; if (isset($c[$y])) return $c[$y];
    $p = festa_pasqua($y); $r = [date('Y-m-d', strtotime($p . ' -2 days')) => true, date('Y-m-d', strtotime($p . ' +1 day')) => true];   // Divendres Sant i Dilluns de Pasqua
    foreach (['01-01', '01-06', '05-01', '06-24', '08-15', '09-11', '10-12', '11-01', '12-06', '12-08', '12-25', '12-26'] as $md) $r[$y . '-' . $md] = true;
    return $c[$y] = $r;
}
/** Text de les festes locals → [data => [botiga => true]] (0 = totes). $mal: les línies que no s'entenen. */
function festes_llegeix(string $txt, array &$mal = []): array {
    $r = []; $mal = [];
    foreach (preg_split('/[\r\n;,]+/', $txt) as $li) {
        $li = trim($li); if ($li === '') continue;
        if (!preg_match('~^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4}|\d{2})(?:\s+(\d{1,4}))?$~', $li, $m)) { $mal[] = $li; continue; }
        $y = (int)$m[3] + (strlen($m[3]) === 2 ? 2000 : 0); if (!checkdate((int)$m[2], (int)$m[1], $y)) { $mal[] = $li; continue; }
        $r[sprintf('%04d-%02d-%02d', $y, (int)$m[2], (int)$m[1])][(int)($m[4] ?? 0)] = true;
    }
    ksort($r); return $r;
}
function es_festa(string $d, int $tie, array $loc): bool { return isset(festes_any((int)substr($d, 0, 4))[$d]) || isset($loc[$d][0]) || ($tie > 0 && isset($loc[$d][$tie])); }
/** Festa de dilluns a divendres. */
function es_festa_setmana(string $d, int $tie, array $loc): bool { return (int)date('N', strtotime($d)) <= 5 && es_festa($d, $tie, $loc); }
/** Els dies amb què es pot comparar $d, del més nou al més vell: si és festa entre setmana, les festes entre setmana d'abans; si no, els mateixos dies
 *  de la setmana que no eren festa. N'hi ha més de $n perquè la botiga pot haver tancat algun d'aquests dies. */
function festes_candidats(string $d, int $tie, array $loc, int $n): array {
    $r = [];
    if (es_festa_setmana($d, $tie, $loc)) { for ($k = 1; $k <= 800 && count($r) < $n * 2 + 4; $k++) { $x = date('Y-m-d', strtotime("$d -$k days")); if (es_festa_setmana($x, $tie, $loc)) $r[] = $x; } }
    else for ($k = 1; $k <= $n * 2 + 2; $k++) { $x = date('Y-m-d', strtotime("$d -" . (7 * $k) . ' days')); if (!es_festa($x, $tie, $loc)) $r[] = $x; }
    return $r;
}
