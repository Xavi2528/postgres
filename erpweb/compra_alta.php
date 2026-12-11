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
    require_once __DIR__ . '/inc/compres.php';   // 2.647: les altes són a compra_article_nou / compra_fila_nova (també les fa Articles pendents)
    $pdo = db(); $pdo->beginTransaction();
    if ($acc === 'article') {
        // article de COMPRA (no de venda ni TPV): s'ha de completar la fitxa (grup, subcomptes...) quan es pugui
        $art = compra_article_nou($des, $N($_POST['iva'] ?? ''), $pre);
    } elseif ($acc === 'fila') {
        $art = (int)($_POST['art'] ?? 0);
        if (!$art || !q1('SELECT 1 x FROM articles WHERE art_cod = ?', [$art])) throw new RuntimeException('Aquest article no existeix.');
    } else throw new RuntimeException('Acció no vàlida.');
    $num = compra_fila_nova($art, $prov, $des, $cfab, $pre, $env, $dto);
    $pdo->commit();
    json_out(['ok' => 1, 'art' => $art, 'num' => $num, 'nou' => $acc === 'article']);
} catch (Throwable $e) {
    if (db()->inTransaction()) db()->rollBack();
    if (!$e instanceof RuntimeException) error_log('erpweb compra_alta: ' . $e->getMessage());
    json_out(['error' => $e instanceof RuntimeException ? t($e->getMessage()) : ($e instanceof PDOException ? motivo_bd($e) : t("No s'ha pogut fer l'alta."))]);
}
