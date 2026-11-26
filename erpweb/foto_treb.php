<?php
// 2.117 (l'usuari: foto dels treballadors, «que salga en el icono de usuarios»): ensenya la foto d'un treballador (carpeta privada).
// A part de treballadors.php perquè la vegi tothom qui ha entrat (barra d'estat, Treballadors / Usuaris actius), encara que no tingui permís a Treballadors.
require __DIR__ . '/inc/app.php';
require_login();
$fit = treb_foto((int)($_GET['c'] ?? 0));
if (!is_file($fit)) { http_response_code(404); exit; }
header('Content-Type: image/jpeg'); header('Content-Length: ' . filesize($fit)); header('Cache-Control: private, max-age=86400');
readfile($fit);
