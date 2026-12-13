<?php
// 4.76 (13/12/2026, l'usuari: «poner encima de una contraseña, botón derecho, clave maestra, y que se vea»): assets/pwd.js ho crida.
// POST mestra (llave maestra) + que (què s'ha desat: 'ftp'). Si la llave és bona: {ok:1, clau: la desada o ''}; si no, {error}.
require __DIR__ . '/inc/app.php'; require_login(true);
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('{}'); }
csrf_check();
if (!es_maestra((string)($_POST['mestra'] ?? ''), true)) { usleep(500000); echo json_encode(['error' => 'La llave maestra no és correcta.'], JSON_UNESCAPED_UNICODE); exit; }
$clau = '';
if (($_POST['que'] ?? '') === 'ftp') { require_once __DIR__ . '/inc/ftp.php'; $clau = (string)ftp_cfg()['clave']; }
echo json_encode(['ok' => 1, 'clau' => $clau], JSON_UNESCAPED_UNICODE);
