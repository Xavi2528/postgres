<?php
// 2.857 (20/12/2026, l'usuari: «arriba un icono invisible que cuando pase con el ratón me pida la llave maestra y yo lo active»):
// obre la carpeta Utilitats (i Registre d'activitat) en la sessió d'ara, 30 minuts des de l'últim ús; no dona cap altre permís (inc/menu.php utilitats_obert).
declare(strict_types=1);
require __DIR__ . '/inc/app.php';
require_login(true);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['error' => 'Petició no vàlida.'], 400);
csrf_check();
if (isset($_POST['tanca'])) { unset($_SESSION['mestra_ut']); json_out(['ok' => 1]); }
if (freno_bloqueado('mestra')) json_out(['error' => t('Massa intents. Torna-ho a provar d\'aquí a 15 minuts.')], 429);
if (!es_maestra((string)($_POST['clau_mestra'] ?? ''))) {
    freno_fallo('mestra'); registre('utilitats', 'llave incorrecta');
    json_out(['error' => t('La llave maestra no és correcta.')], 403);
}
freno_ok('mestra');
$_SESSION['mestra_ut'] = time() + UTILITATS_TEMPS;
registre('utilitats', 'obertes amb la llave maestra');
json_out(['ok' => 1]);
