<?php
// 1.60 (l'usuari: «una ficha de comandes / previsió, lo mismo que albaranes pero con archivo de comanda venta, así tendríamos
// comanda / albarà / factura de venda igual que las compras»; «la tienda podría pedir y la oficina lo pasaría a albarán»).
// COMANDES DE VENDA: comcab / comlin, amb les MATEIXES columnes que albcab / alblin (CREATE TABLE ... LIKE), més:
//   comcab.com_tie = botiga que l'ha feta des del tpvweb (NULL = Oficina) · comcab.com_ori: 'O' Oficina · 'T' botiga
//   comcab.alb_fact = l'ALBARÀ en què s'ha passat (com albmped.alb_fact a les compres): ja no es pot modificar i no surt com a pendent.
// Les crea també el tpvweb (inc/albara_tpv.php, comt_taula): si es canvien, canviar-les als dos llocs.
declare(strict_types=1);
require_once __DIR__ . '/albara.php';

/** Crea comcab / comlin si no hi són. Fora de cap transacció (CREATE / ALTER fan commit). */
function comanda_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { q1('SELECT 1 x FROM comcab LIMIT 1'); q1('SELECT 1 x FROM comlin LIMIT 1'); return; } catch (Throwable $e) {}
    try {
        ex('CREATE TABLE IF NOT EXISTS comcab LIKE albcab');
        ex('CREATE TABLE IF NOT EXISTS comlin LIKE alblin');
        if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'comcab' AND column_name = 'com_tie'"))
            ex("ALTER TABLE comcab ADD COLUMN com_tie INT NULL, ADD COLUMN com_ori CHAR(1) NULL DEFAULT 'O'");
    } catch (Throwable $e) { error_log('erpweb comanda_taula: ' . $e->getMessage()); }
}

/** Passa una comanda a ALBARÀ de venda (amb els preus de la comanda): sèrie del client (o la de la comanda), data $fec
 *  (si és buida: la de la comanda, si és de l'exercici; si no, avui). Marca la comanda amb l'albarà. Torna la clau de l'albarà.
 *  Dins d'una transacció. */
function comanda_a_albara(int $any, string $kc, string $fec = ''): string {
    $c = q1('SELECT * FROM comcab WHERE `any` = ? AND alb_clave = ? FOR UPDATE', [$any, $kc]);
    if (!$c) throw new RuntimeException("La previsió $kc no existeix.");
    $nom = $c['alb_serie'] . '-' . $c['alb_num'];
    if (trim((string)$c['alb_fact']) !== '') throw new RuntimeException("La previsió $nom ja està passada a l'albarà " . $c['alb_fact'] . '.');
    $cl = q1('SELECT cli_cod, cli_for, cli_serie FROM clients WHERE cli_cod = ?', [(int)$c['alb_cli']]);
    if (!$cl) throw new RuntimeException("El client de la previsió $nom no existeix.");
    $ls = [];
    foreach (q('SELECT * FROM comlin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $kc]) as $l)
        $ls[] = ['art' => (int)$l['lin_art'] ?: null, 'des' => (string)$l['lin_des'], 'can' => (float)$l['lin_can'], 'dev' => (float)$l['lin_dev'], 'pre' => (float)$l['lin_pre'],
                 'iva' => (float)$l['lin_iva'], 'dto' => (float)$l['lin_dto'], 'artp' => (int)$l['lin_artp'] ?: null, 'alm' => (int)$l['lin_alm'] ?: null,
                 'cfab' => (int)$l['lin_cfab'] ?: null, 'mod' => (int)$l['lin_mod'] ?: null, 'gru' => $l['lin_gru1'],
                 'uni' => $l['lin_uni'], 'en1' => $l['lin_en1'], 'lot' => $l['lin_lot']];   // 2.523
    if (!$ls) throw new RuntimeException("La previsió $nom no té cap línia.");
    if ($fec === '') $fec = (int)substr((string)$c['alb_fec'], 0, 4) === $any ? (string)$c['alb_fec'] : (date('Y') == $any ? date('Y-m-d') : "$any-01-01");
    if ((int)substr($fec, 0, 4) !== $any) throw new RuntimeException("La data de l'albarà ha de ser de l'exercici $any.");
    $serie = strtoupper(trim((string)($cl['cli_serie'] ?? ''))) ?: ((string)$c['alb_serie'] ?: 'A');
    $via = $c['alb_via'] !== null && $c['alb_via'] !== '' ? (string)$c['alb_via'] : null;
    $k = alb_crear($any, $serie, (int)$c['alb_cli'], $fec, $via, $ls, $cl['cli_for'] !== null && $cl['cli_for'] !== '' ? (int)$cl['cli_for'] : null, (float)$c['alb_dto']);
    $ref = trim((string)($c['alb_ref'] ?? ''));
    ex('UPDATE albcab SET alb_ref = ? WHERE `any` = ? AND alb_clave = ?', [mb_substr($ref !== '' ? $ref : 'PREVISIÓ ' . $nom, 0, 40), $any, $k]);
    ex('UPDATE comcab SET alb_fact = ? WHERE `any` = ? AND alb_clave = ?', [$k, $any, $kc]);
    return $k;
}
