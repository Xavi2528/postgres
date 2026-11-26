<?php
// 2.114 (l'usuari: «el listado de asientos no lo encuentro»): Comptabilitat › Llistat d'Apunts entre dates (Llibre Diari).
// És la pantalla de comptes.php?m=diari amb adreça pròpia, així té el seu permís al semàfor i no depèn del de Balanç / Major.
$_GET['m'] = 'diari';
require __DIR__ . '/comptes.php';
