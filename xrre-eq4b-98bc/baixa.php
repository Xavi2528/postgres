<?php
// Dona els programes (a erpweb/descarregues no es poden baixar directament, 2.578):
//   baixa.php        fleca360.exe amb el domini d'aquesta web al nom: fleca360_cangirabent.es.exe (el programa el llegeix en instal·lar-se)
//   baixa.php?b=32   el mateix, de 32 bits
//   baixa.php?p=tpv  conexion_fleca360.exe (botigues amb tpvwin)
declare(strict_types=1);
$dom = strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
$dom = (string)preg_replace('/^www\./', '', $dom);
if (!preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $dom)) { http_response_code(400); exit('Web?'); }
$tpv = ($_GET['p'] ?? '') === 'tpv';
$f = __DIR__ . '/../erpweb/descarregues/' . ($tpv ? 'conexion_fleca360.exe' : (($_GET['b'] ?? '') === '32' ? 'fleca36032.exe' : 'fleca360.exe'));
if (!is_file($f)) { http_response_code(404); exit('El programa no és a la web.'); }
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . ($tpv ? 'conexion_fleca360.exe' : 'fleca360_' . $dom . '.exe') . '"');
header('Content-Length: ' . filesize($f));
header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('X-Robots-Tag: noindex, nofollow');
readfile($f);
