<?php
// 2.717 (13/12/2026, l'usuari: «poner encima de una contraseña, botón derecho, clave maestra, y que se vea»): assets/erp.js ho crida.
// POST mestra (llave maestra) + que (què s'ha desat: 'ftp' = la clau de l'FTP de FACWIN, tpvweb/data/ftp.php). Si la llave és bona:
// {ok:1, clau: la desada o ''}; si no, {error}.
require __DIR__ . '/inc/app.php'; require_login(true);
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('{}'); }
csrf_check();
if (!es_maestra((string)($_POST['mestra'] ?? ''))) { usleep(500000); echo json_encode(['error' => function_exists('t') ? t('La llave maestra no és correcta.') : 'La llave maestra no és correcta.'], JSON_UNESCAPED_UNICODE); exit; }
$clau = '';
if (($_POST['que'] ?? '') === 'ftp') { $f = dirname(__DIR__) . '/tpvweb/data/ftp.php'; $c = is_file($f) ? (array)(include $f) : []; $clau = (string)($c['clave'] ?? ''); }
echo json_encode(['ok' => 1, 'clau' => $clau], JSON_UNESCAPED_UNICODE);
