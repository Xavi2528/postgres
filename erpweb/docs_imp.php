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
// 2.450 (l'usuari: la pantalla d'imprimir d'albarans i comandes com la de FACWIN, més moderna): diverses sèries (sers=A,B),
//   client c1..c2, viatge v1..v2, ruta r1..r2 (la del client), ordenat ord=vr (viatge+ruta) | doc | cod, format f=NOM.QR2
$vendes = in_array($doc, ['alb', 'com', 'fac'], true);
$sers = array_values(array_filter(array_map(fn($x) => strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $x)), explode(',', (string)($_GET['sers'] ?? '')))));
if ($sers) { $w[] = 'alb_serie IN (' . implode(',', array_fill(0, count($sers), '?')) . ')'; array_push($p, ...$sers); $ser = implode(',', $sers); }
foreach (['c1' => ['alb_cli', '>='], 'c2' => ['alb_cli', '<='], 'v1' => ["CAST(COALESCE(NULLIF(alb_via, ''), '0') AS UNSIGNED)", '>='], 'v2' => ["CAST(COALESCE(NULLIF(alb_via, ''), '0') AS UNSIGNED)", '<='],
          'r1' => ['COALESCE(c.cli_rut, 0)', '>='], 'r2' => ['COALESCE(c.cli_rut, 0)', '<=']] as $k => [$col, $op]) {
    if ((string)($_GET[$k] ?? '') === '' || ($k[0] !== 'c' && !$vendes)) continue;
    $w[] = "$col $op ?"; $p[] = (int)$_GET[$k];
}
if ($doc === 'alb') filtre_grup_cam($_GET, 'c.cli_gcli', "COALESCE(NULLIF(a.alb_veh, ''), c.cli_veh)", $w, $p);   // 2.571
$ord = (string)($_GET['ord'] ?? '');
$orderBy = $ord === 'vr' && $vendes ? "CAST(COALESCE(NULLIF(alb_via, ''), '0') AS UNSIGNED), COALESCE(c.cli_rut, 0), alb_cli, alb_fec, alb_serie, alb_num"
         : ($ord === 'cod' ? 'alb_cli, alb_fec, alb_serie, alb_num' : ($ord === 'doc' ? 'alb_serie, alb_num, alb_fec' : 'alb_fec, alb_serie, alb_num'));
$fmt = ($doc === 'alb' || $doc === 'com') && !empty($_GET['f']) ? basename(str_replace('\\', '/', (string)$_GET['f'])) : '';
if (!veu_serie()) { $w[] = "COALESCE(alb_serie, '') <> ?"; $p[] = SERIE_PRIVADA; }   // la sèrie privada només qui la pot veure
$n1 = (int)($_GET['n1'] ?? 0); $n2 = (int)($_GET['n2'] ?? 0);
if ($n1 > 0) { $w[] = 'alb_num >= ?'; $p[] = $n1; }
if ($n2 > 0) { $w[] = 'alb_num <= ?'; $p[] = $n2; }
foreach (['f1' => '>=', 'f2' => '<='] as $k => $op) {
    $f = (string)($_GET[$k] ?? '');
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) { $w[] = "alb_fec $op ?"; $p[] = $f; }
}
try { $ks = array_map(fn($r) => (int)$r['any'] . '.' . $r['alb_clave'], q("SELECT a.`any`, a.alb_clave FROM `$tc` a" . ($vendes ? ' LEFT JOIN clients c ON c.cli_cod = a.alb_cli' : '')
        . ' WHERE ' . implode(' AND ', $w) . " ORDER BY $orderBy LIMIT 501", $p)); }
catch (Throwable $e) { error_log('erpweb docs_imp: ' . $e->getMessage()); $avis(motivo_bd($e)); }
if (!$ks) $avis(t('Cap document amb aquests filtres') . ' (' . ($ser !== '' ? t('sèrie') . ' ' . $ser : t('totes les sèries'))
    . ($n1 || $n2 ? ' · ' . t('núm.') . ' ' . ($n1 ?: '…') . '–' . ($n2 ?: '…') : '')
    . (!empty($_GET['f1']) || !empty($_GET['f2']) ? ' · ' . t('dates') . ' ' . (!empty($_GET['f1']) ? date('d/m/Y', strtotime((string)$_GET['f1'])) : '…') . '–' . (!empty($_GET['f2']) ? date('d/m/Y', strtotime((string)$_GET['f2'])) : '…') : '') . ').');
if (count($ks) > 500) $avis(t('Hi ha més de 500 documents: estreny els filtres.'));
registre('imprimir_docs', $doc . ' ' . count($ks) . ' docs' . ($ser !== '' ? " sèrie $ser" : '') . ($n1 || $n2 ? " núm. $n1-$n2" : '') . (!empty($_GET['f1']) || !empty($_GET['f2']) ? ' dates ' . ($_GET['f1'] ?? '') . '/' . ($_GET['f2'] ?? '') : ''));
header('Location: ' . $pag . '?ks=' . rawurlencode(implode(',', $ks)) . $extra . ($fmt !== '' ? '&f=' . rawurlencode($fmt) : '') . (!empty($_GET['imprimir']) ? '&imprimir=1' : ''));
