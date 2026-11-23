<?php
// ESTOC per INVENTARI (2.31, l'usuari: «Iniciar stock» = inventari en una data).
//   Un INVENTARI és, per a un magatzem i un dia, les existències reals de cada article (comptades a primera hora d'aquell dia).
//   Estoc d'un magatzem = el darrer inventari + ENTRADES (línies d'albarans de compra, fabricació i consum: albml, amb el seu signe)
//                         − SORTIDES (línies d'albarans de venda: alblin) des del dia de l'inventari.
//   Els magatzems sense cap inventari continuen amb l'estoc que va venir de FACWIN (artst).
declare(strict_types=1);

/** Taules inventari / inventari_lin. Fora de cap transacció (CREATE fa commit). */
function inv_taules(): void {
    if (!empty($_SESSION['inv_ok'])) return;
    ex('CREATE TABLE IF NOT EXISTS inventari (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, alm INT NOT NULL, data DATE NOT NULL, creat DATETIME NULL, treb INT NULL, nota VARCHAR(60) NULL,
        UNIQUE KEY k_alm_data (alm, data)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex('CREATE TABLE IF NOT EXISTS inventari_lin (inv INT NOT NULL, art INT NOT NULL, can DECIMAL(15,4) NOT NULL DEFAULT 0, calc DECIMAL(15,4) NULL, PRIMARY KEY (inv, art)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $_SESSION['inv_ok'] = 1;
}
/** Darrer inventari d'un magatzem fins a una data (inclosa), o null. */
function inv_darrer(int $alm, string $fins): ?array {
    return q1('SELECT * FROM inventari WHERE alm = ? AND data <= ? ORDER BY data DESC LIMIT 1', [$alm, $fins]);
}
/** Magatzems que tenen algun inventari. */
function inv_magatzems(): array { try { return array_map('intval', array_column(q('SELECT DISTINCT alm FROM inventari'), 'alm')); } catch (Throwable $e) { return []; } }
/**
 * Estoc de cada article d'un magatzem a una data (a primera hora si $abans; si no, al final del dia).
 * Torna [art => quantitat] i, a $info, l'inventari de partida (o null si el magatzem no en té: llavors [] ).
 */
function estoc_magatzem(int $alm, string $fins, bool $abans = false, ?array &$info = null): array {
    $limit = $abans ? date('Y-m-d', strtotime($fins . ' -1 day')) : $fins;   // moviments fins a aquest dia (inclòs)
    $inv = inv_darrer($alm, $fins); $info = $inv;
    if (!$inv) return [];
    $st = []; foreach (q('SELECT art, can FROM inventari_lin WHERE inv = ?', [(int)$inv['id']]) as $r) $st[(int)$r['art']] = (float)$r['can'];
    if ($abans && $inv['data'] === $fins) {   // a primera hora del dia d'un inventari: l'anterior + moviments
        $ant = q1('SELECT * FROM inventari WHERE alm = ? AND data < ? ORDER BY data DESC LIMIT 1', [$alm, $fins]); $info = $ant;
        if (!$ant) return [];
        $inv = $ant; $st = []; foreach (q('SELECT art, can FROM inventari_lin WHERE inv = ?', [(int)$inv['id']]) as $r) $st[(int)$r['art']] = (float)$r['can'];
    }
    $des = (string)$inv['data'];
    // entrades (compres, fabricació +, consum −) i sortides (vendes) del magatzem des del dia de l'inventari
    foreach (q('SELECT l.lin_art a, SUM(l.lin_can) q FROM albml l JOIN albmc c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave
                WHERE l.lin_alm = ? AND c.alb_fec BETWEEN ? AND ? GROUP BY l.lin_art', [$alm, $des, $limit]) as $r) $st[(int)$r['a']] = ($st[(int)$r['a']] ?? 0) + (float)$r['q'];
    foreach (q('SELECT l.lin_art a, SUM(l.lin_can) q FROM alblin l JOIN albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave
                WHERE l.lin_alm = ? AND c.alb_fec BETWEEN ? AND ? GROUP BY l.lin_art', [$alm, $des, $limit]) as $r) $st[(int)$r['a']] = ($st[(int)$r['a']] ?? 0) - (float)$r['q'];
    unset($st[0]);
    return array_map(fn($v) => round($v, 4), $st);
}
