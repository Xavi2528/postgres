<?php
require __DIR__ . '/inc/app.php';
// 1.59 (l'usuari): en sortir de l'Obrador es va a la portada de la web (Botiga · Oficina · Obrador)
// 1.67 (l'usuari: «la oficina al salir se queda en pantalla trabajadores, ha de salir del todo»): l'Oficina també surt del tot, a la portada.
//   Es fa amb top.location perquè Empresa > Sortir s'obre dins del marc de l'Oficina i la portada no ha de quedar a dins.
if (!empty($_SESSION['botiga'])) { header('Location: pont.php?sortir=1'); exit; }   // sessió de botiga (des del TPV): torna a la caixa
if (!empty($_SESSION['ok'])) { registre('sortir'); actiu_treure(); }   // registre d'activitat i usuaris actius
$_SESSION = []; session_destroy();
header('Cache-Control: no-store');
echo '<!doctype html><meta charset="utf-8"><title>Fleca360</title><script>try { top.location.replace("../"); } catch (e) { location.replace("../"); }</script>'
   . '<noscript><meta http-equiv="refresh" content="0;url=../"></noscript>';
