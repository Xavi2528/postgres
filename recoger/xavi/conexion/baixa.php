<?php
// Dona conexion_fleca360.exe, el programa de les botigues amb tpvwin (a erpweb/descarregues no es pot baixar directament, 2.578).
declare(strict_types=1);
$f = __DIR__ . '/../../../erpweb/descarregues/conexion_fleca360.exe';
if (!is_file($f)) { http_response_code(404); exit('El programa no és a la web.'); }
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="conexion_fleca360.exe"');
header('Content-Length: ' . filesize($f));
header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('X-Robots-Tag: noindex, nofollow');
readfile($f);
