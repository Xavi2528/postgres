<?php
require __DIR__ . '/inc/app.php';
$obrador = !empty($_SESSION['obrador']);   // 1.59 (l'usuari): en sortir de l'Obrador es va a la portada de la web (Botiga · Oficina · Obrador)
if (!empty($_SESSION['ok'])) { registre('sortir'); actiu_treure(); }   // registre d'activitat i usuaris actius
$_SESSION = []; session_destroy();
header('Location: ' . ($obrador ? '../' : 'login.php'));
