<?php
// 2.410 (05/12/2026, l'usuari): «quan fan un encàrrec per web de la diada, ha de fer un avís a l'Oficina ... parpellejant fins que el miren».
// GET: {n, l: [encàrrecs web que l'Oficina encara no ha mirat]} (el marc ho pregunta cada 30 s) · POST ids[] = mirats (vist_of).
// Només per a qui pot obrir el Llistat d'Encàrrecs.
require __DIR__ . '/inc/app.php';
require_login(true);
require __DIR__ . '/inc/botigaweb.php';
if (!pot_entrar('encarrecs.php')) json_out(['n' => 0, 'l' => []]);
try { bw_taules(); } catch (Throwable $e) { error_log('erpweb avis_encweb: ' . $e->getMessage()); json_out(['n' => 0, 'l' => []]); }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    foreach ((array)($_POST['ids'] ?? []) as $id)
        ex('UPDATE web_enc SET vist_of = ?, vist_of_per = ? WHERE id = ? AND vist_of IS NULL', [date('Y-m-d H:i:s'), mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40), (int)$id]);
}
$l = [];
try {
    foreach (q("SELECT w.id, w.tienda, w.`any` a, w.tpv_doc, w.total, w.vist_bot, e.tpv_win, e.tpv_nomc, e.tpv_fec, e.tpv_hor, t.em_nom FROM web_enc w
                LEFT JOIN t71enc e ON e.tienda = w.tienda AND e.`any` = w.`any` AND e.tpv_doc = w.tpv_doc
                LEFT JOIN t49ten t ON t.em_cod = w.tienda WHERE w.vist_of IS NULL ORDER BY w.id LIMIT 30") as $r) {
        $bot = trim((string)($r['em_nom'] ?? '')) ?: t('Botiga') . ' ' . (int)$r['tienda'];
        // 2.427 (l'usuari: «l'encàrrec no s'obre a l'Oficina»): botiga, dia i nº per obrir-lo directament
        $l[] = ['id' => (int)$r['id'], 't' => (int)$r['tienda'], 'd' => (string)($r['tpv_fec'] ?? ''), 'doc' => (int)$r['tpv_doc'], 'txt' => sprintf('%s%s · Nº %s · %s · %s %s%s · %s €%s', (trim((string)($r['tpv_win'] ?? '')) === 'OBS' ? '🎁 A · Amics · ' : ''), $bot, (int)$r['a'] . '-' . (int)$r['tpv_doc'], trim((string)($r['tpv_nomc'] ?? '')),
            t('per al'), $r['tpv_fec'] ? date('d/m', strtotime((string)$r['tpv_fec'])) : '?', trim((string)($r['tpv_hor'] ?? '')) !== '' ? ' ' . trim((string)$r['tpv_hor']) : '',
            number_format((float)$r['total'], 2, ',', '.'), $r['vist_bot'] === null ? ' · ' . t('la botiga encara no l\'ha mirat') : ' · ' . t('la botiga ja l\'ha mirat'))];
    }
} catch (Throwable $e) { error_log('erpweb avis_encweb: ' . $e->getMessage()); }
json_out(['n' => count($l), 'l' => $l]);
