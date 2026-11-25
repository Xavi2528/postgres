<?php
// 2.87 (25/11/2026, l'usuari): des d'una línia d'albarà / factura / comanda de compra, PREGUNTANT abans (compra.js):
//   acc=fila    → l'article existeix però el proveïdor no hi té fila: se li crea (descripció, preu, envàs, dte i codi del proveïdor de la línia).
//   acc=article → l'article no existeix: es dona d'alta (de compra) amb la descripció, el preu i l'IVA de la línia, i la fila del proveïdor.
// La comptabilitat de la fila nova (subcompta compra, devolució, IRPF, centre de cost) es copia d'una altra fila del mateix article
// (com FACWIN) o, si no n'hi ha, de la darrera fila d'aquest proveïdor. Torna JSON {ok, art, num}.
require __DIR__ . '/inc/app.php';
require_login(true);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['error' => 'POST'], 405);
csrf_check();
$N = fn($v) => ($v = str_replace(',', '.', trim((string)$v))) === '' ? null : (float)$v;
try {
    $acc = (string)($_POST['acc'] ?? ''); $prov = (int)($_POST['prov'] ?? 0);
    if (!$prov || !q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$prov])) throw new RuntimeException('Primer posa el proveïdor.');
    $des = mb_substr(trim((string)($_POST['des'] ?? '')), 0, 40); $cfab = mb_substr(trim((string)($_POST['cfab'] ?? '')), 0, 20) ?: null;
    $pre = $N($_POST['pre'] ?? ''); $env = $N($_POST['env'] ?? ''); $dto = $N($_POST['dto'] ?? '');
    $pdo = db(); $pdo->beginTransaction();
    if ($acc === 'article') {
        if ($des === '') throw new RuntimeException('La línia no té descripció.');
        $iva = $N($_POST['iva'] ?? '');
        $tiva = $iva !== null ? q1('SELECT g_cod FROM tiva WHERE tpci = ? ORDER BY g_cod LIMIT 1', [$iva]) : null;
        $art = (int)(q1('SELECT COALESCE(MAX(art_cod), 0) + 1 m FROM articles FOR UPDATE')['m'] ?? 1);
        // article de COMPRA (no de venda ni TPV): s'ha de completar la fitxa (grup, subcomptes...) quan es pugui
        ex("INSERT INTO articles (art_cod, art_des, art_tip, art_tipc, art_tie, art_car, art_enc, art_env, art_alm, art_iva, art_pcom) VALUES (?,?,0,1,0,'N','N','N',1,?,?)",
           [$art, mb_substr($des, 0, 27), $tiva['g_cod'] ?? null, $pre]);
    } elseif ($acc === 'fila') {
        $art = (int)($_POST['art'] ?? 0);
        if (!$art || !q1('SELECT 1 x FROM articles WHERE art_cod = ?', [$art])) throw new RuntimeException('Aquest article no existeix.');
        if ($des === '') $des = mb_substr((string)(q1('SELECT art_des FROM articles WHERE art_cod = ?', [$art])['art_des'] ?? ''), 0, 40);
    } else throw new RuntimeException('Acció no vàlida.');
    $com = q1('SELECT art_cta, art_va, art_irc, art_ir, art_cen FROM artprov WHERE art_cod = ? AND COALESCE(art_cta, \'\') <> \'\' ORDER BY art_num DESC LIMIT 1', [$art])
        ?? q1('SELECT art_cta, art_va, art_irc, art_ir, art_cen FROM artprov WHERE art_prov = ? AND COALESCE(art_cta, \'\') <> \'\' ORDER BY art_al DESC, art_num DESC LIMIT 1', [$prov]) ?? [];
    $num = (int)(q1('SELECT COALESCE(MAX(art_num), 0) + 1 n FROM artprov WHERE art_cod = ? FOR UPDATE', [$art])['n'] ?? 1);
    ex('INSERT INTO artprov (art_cod, art_num, art_prov, art_des, art_en, art_cenv, art_dto, art_cfab, art_al, art_uc, art_uv, art_cta, art_va, art_irc, art_ir, art_cen)
        VALUES (?,?,?,?,?,?,?,?,CURDATE(),1,1,?,?,?,?,?)',
       [$art, $num, $prov, $des, $pre, $env, $dto, $cfab, $com['art_cta'] ?? null, $com['art_va'] ?? null, $com['art_irc'] ?? null, $com['art_ir'] ?? null, $com['art_cen'] ?? null]);
    $pdo->commit();
    json_out(['ok' => 1, 'art' => $art, 'num' => $num, 'nou' => $acc === 'article']);
} catch (Throwable $e) {
    if (db()->inTransaction()) db()->rollBack();
    if (!$e instanceof RuntimeException) error_log('erpweb compra_alta: ' . $e->getMessage());
    json_out(['error' => $e instanceof RuntimeException ? t($e->getMessage()) : ($e instanceof PDOException ? motivo_bd($e) : t("No s'ha pogut fer l'alta."))]);
}
