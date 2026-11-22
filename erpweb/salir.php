<?php
require __DIR__ . '/inc/app.php';
if (!empty($_SESSION['ok'])) { registre('sortir'); actiu_treure(); }   // registre d'activitat i usuaris actius
$_SESSION = []; session_destroy();
header('Location: login.php');
