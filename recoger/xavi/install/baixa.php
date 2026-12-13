<?php
// Dona el programa (a erpweb/descarregues no es pot baixar directament, 2.578) amb el domini d'aquesta web al nom:
// fleca360_cangirabent.es.exe (el programa el llegeix en instal·lar-se). ?b=32 = el de 32 bits.
// 2.726 (l'usuari: «un instalador para cada tienda y poner qué terminal»): ?tie=2&ter=3&p=tpv → fleca360_cangirabent.es_b2_t3_tpv.exe:
// el programa (1.25) ja sap la botiga, el terminal (0 = el següent) i on entra, i en instal·lar-se només demana la llave maestra.
declare(strict_types=1);
$dom = strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
$dom = (string)preg_replace('/^www\./', '', $dom);
if (!preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $dom)) { http_response_code(400); exit('Web?'); }
$f = __DIR__ . '/../../../erpweb/descarregues/' . (($_GET['b'] ?? '') === '32' ? 'fleca36032.exe' : 'fleca360.exe');
if (!is_file($f)) { http_response_code(404); exit('El programa no és a la web.'); }
$suf = '';
$p = (string)($_GET['p'] ?? '');
if (in_array($p, ['tpv', 'obr', 'ofi'], true)) {
    $tie = max(0, min(9999, (int)($_GET['tie'] ?? 0))); $ter = max(0, min(9999, (int)($_GET['ter'] ?? 0)));
    $suf = '';   // 2.735 (l'usuari: «solo ha de preguntar qué terminal»): ja no porta botiga ni terminal al nom
}
// 2.735 (l'usuari: «se puede llamar instalarcaixa»): el de botiga = instalarcaixa_<web>_b5_t5.exe (programa 1.29); el general, instalador_acces_fleca360
$pref = ['tpv' => 'instalarcaixa_', 'obr' => 'instalarobrador_', 'ofi' => 'instalaroficina_'][$p] ?? 'instalador_acces_fleca360_';
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $pref . $dom . $suf . '.exe"');
header('Content-Length: ' . filesize($f));
header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('X-Robots-Tag: noindex, nofollow');
readfile($f);
