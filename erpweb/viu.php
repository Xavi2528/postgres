<?php
// 2.385: «la sessió és viva» — erp.js hi crida cada 10 minuts mentre l'Oficina és oberta, perquè el servidor no esborri la sessió per inactivitat
// (només en toca la data del fitxer; NO compta com a ús: les 4 h sense fer res de require_login segueixen igual).
require __DIR__ . '/inc/app.php';
header('Content-Type: application/json');
echo json_encode(['ok' => !empty($_SESSION['ok']) ? 1 : 0]);
