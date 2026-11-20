<?php
require __DIR__ . '/inc/app.php';
if (!empty($_SESSION['ok'])) registre('sortir');   // registre d'activitat
$_SESSION = []; session_destroy();
header('Location: login.php');
