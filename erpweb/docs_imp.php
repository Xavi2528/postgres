<?php
// 2.151 (l'usuari, 27/11/2026: «la impressora a tot arreu ha d'estar activa i demana de document a document i de data a data com a filtres, per enviar a la impressora»).
// La icona Imprimir dels documents obre els filtres (erp.js, #imprang) i ve aquí: es busquen els documents de l'exercici amb
//   ?doc=alb|com|fac|calb|ccom|cfac  ser (sèrie)  n1..n2 (números)  f1..f2 (dates)  [imprimir=1 → directe a la impressora assignada]
// i s'obre la impressió de sempre amb tots ells en un sol treball (albara_imp.php, factura_imp.php, compra_imp.php).
require __DIR__ . '/inc/app.php';
require_login();
$any = any_actual();
$D = [
    'alb'  => ['albcab', 'albara_imp.php', ''],         'com'  => ['comcab', 'albara_imp.php', '&t=com'],
    'fac'  => ['faccabc', 'factura_imp.php', ''],
    'calb' => ['albmc', 'compra_imp.php', '&t=alb'],    'ccom' => ['albmped', 'compra_imp.php', '&t=com'],   'cfac' => ['facmc', 'compra_imp.php', '&t=fac'],
];
$doc = (string)($_GET['doc'] ?? '');
$avis = function (string $txt) {
    echo '<!doctype html><html lang="' . idioma() . '" translate="no" class="notranslate"><meta charset="utf-8"><title>' . h(t('Imprimir')) . '</title>'
       . '<body style="font:16px Arial;display:grid;place-items:center;min-height:90vh;background:#f4f1ec"><p style="background:#fff;padding:18px 26px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,.15)">' . h($txt) . '</p></body></html>';
    exit;
};
if (!isset($D[$doc])) $avis(t('Document no vàlid.'));
[$tc, $pag, $extra] = $D[$doc];
$w = ['1 = 1']; $p = [];   // 2.152 (l'usuari: «no té res a veure l'exercici»): tots els exercicis; cada document va amb el seu any (ANY.CLAU)
$ser = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['ser'] ?? '')));
if ($ser !== '') { $w[] = 'alb_serie = ?'; $p[] = $ser; }
if (!veu_serie()) { $w[] = "COALESCE(alb_serie, '') <> ?"; $p[] = SERIE_PRIVADA; }   // la sèrie privada només qui la pot veure
$n1 = (int)($_GET['n1'] ?? 0); $n2 = (int)($_GET['n2'] ?? 0);
if ($n1 > 0) { $w[] = 'alb_num >= ?'; $p[] = $n1; }
if ($n2 > 0) { $w[] = 'alb_num <= ?'; $p[] = $n2; }
foreach (['f1' => '>=', 'f2' => '<='] as $k => $op) {
    $f = (string)($_GET[$k] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) { $w[] = "alb_fec $op ?"; $p[] = $f; }
}
try { $ks = array_map(fn($r) => (int)$r['any'] . '.' . $r['alb_clave'], q("SELECT `any`, alb_clave FROM `$tc` WHERE " . implode(' AND ', $w) . ' ORDER BY alb_fec, alb_serie, alb_num LIMIT 501', $p)); }
catch (Throwable $e) { error_log('erpweb docs_imp: ' . $e->getMessage()); $avis(motivo_bd($e)); }
if (!$ks) $avis(t('Cap document amb aquests filtres') . ' (' . ($ser !== '' ? t('sèrie') . ' ' . $ser : t('totes les sèries'))
    . ($n1 || $n2 ? ' · ' . t('núm.') . ' ' . ($n1 ?: '…') . '–' . ($n2 ?: '…') : '')
    . (!empty($_GET['f1']) || !empty($_GET['f2']) ? ' · ' . t('dates') . ' ' . (!empty($_GET['f1']) ? date('d/m/Y', strtotime((string)$_GET['f1'])) : '…') . '–' . (!empty($_GET['f2']) ? date('d/m/Y', strtotime((string)$_GET['f2'])) : '…') : '') . ').');
if (count($ks) > 500) $avis(t('Hi ha més de 500 documents: estreny els filtres.'));
registre('imprimir_docs', $doc . ' ' . count($ks) . ' docs' . ($ser !== '' ? " sèrie $ser" : '') . ($n1 || $n2 ? " núm. $n1-$n2" : '') . (!empty($_GET['f1']) || !empty($_GET['f2']) ? ' dates ' . ($_GET['f1'] ?? '') . '/' . ($_GET['f2'] ?? '') : ''));
header('Location: ' . $pag . '?ks=' . rawurlencode(implode(',', $ks)) . $extra . (!empty($_GET['imprimir']) ? '&imprimir=1' : ''));
