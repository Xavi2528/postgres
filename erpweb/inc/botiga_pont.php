<?php
// Sessió de BOTIGA oberta des del TPV (tpvweb/oficina.php → pont.php), 24/11/2026: la caixa fa servir les pantalles de l'Obrador
// FABRICACIÓ (obfab.php) i COMPRES (obcompra.php) amb la seva botiga. Normes:
//   - només pot entrar en aquestes pantalles (BOTIGA_PERMESES);
//   - les línies van al MAGATZEM de la botiga (t49ten.em_alm);
//   - el STOCK del TPV de la botiga (t80alm, base de l'empresa, columna tienda) suma el que es compra i el que es fabrica i resta el que es consumeix.
declare(strict_types=1);

const BOTIGA_PERMESES = ['obfab.php', 'obcompra.php', 'lot_etiq.php', 'index.php', 'inici.php', 'pont.php', 'salir.php'];

/** Botiga de la sessió (0 = no és una sessió de botiga). */
function botiga_sessio(): int { return (int)($_SESSION['botiga'] ?? 0); }
/** Magatzem de la botiga de la sessió (t49ten.em_alm), o 0. */
function botiga_alm(): int {
    static $m = null; if ($m !== null) return $m;
    $t = botiga_sessio(); if (!$t) return $m = 0;
    try { return $m = (int)(q1('SELECT em_alm FROM t49ten WHERE em_cod = ?', [$t])['em_alm'] ?? 0); } catch (Throwable $e) { return $m = 0; }
}
/** Suma (o resta) al stock del TPV de la botiga de la sessió: [art => delta]. Si la taula no hi és, no fa res (queda al registre). Dins de la transacció del document. */
function botiga_stock(array $deltes): void {
    $t = botiga_sessio(); if (!$t) return;
    foreach ($deltes as $art => $dl) {
        $dl = round((float)$dl, 4); if (!$art || abs($dl) < 0.00005) continue;
        try {
            $des = (string)(q1('SELECT art_des FROM articles WHERE art_cod = ?', [(int)$art])['art_des'] ?? '');
            ex('INSERT INTO t80alm (tienda, tpv_art, tpv_des, tpv_can) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE tpv_can = COALESCE(tpv_can, 0) + VALUES(tpv_can)', [$t, (int)$art, mb_substr($des, 0, 25), $dl]);
        } catch (Throwable $e) { error_log('erpweb botiga_stock: ' . $e->getMessage()); }
    }
}
/** Quantitat per article d'un document de compra (albml), per calcular el que canvia en reescriure'l. */
function botiga_doc_quant(int $any, string $k): array {
    $o = []; if ($k === '') return $o;
    foreach (q('SELECT lin_art a, SUM(COALESCE(lin_can, 0)) c FROM albml WHERE `any` = ? AND lin_clave = ? AND lin_art IS NOT NULL GROUP BY lin_art', [$any, $k]) as $r) $o[(int)$r['a']] = (float)$r['c'];
    return $o;
}
/** Diferència entre dos estats d'un document: [art => nou - abans]. */
function botiga_diferencia(array $abans, array $ara): array {
    $o = []; foreach ($abans + $ara as $a => $_) $o[$a] = ($ara[$a] ?? 0) - ($abans[$a] ?? 0); return $o;
}
