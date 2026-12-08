<?php
// Oficina (ERP): el marc, com la ventana principal de FACWIN. Menús, barra d'icones, exercici i barra d'estat es carreguen
// una sola vegada; cada pantalla s'obre a dins (?p=pantalla.php). Així la pantalla completa es manté.
require __DIR__ . '/inc/app.php';
require_login();
if (en_marc()) {   // p. ex. després de canviar d'empresa: es torna a carregar el marc sencer, no un marc dins d'un altre
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>Oficina</title><script>try { top.__deixaSortir(); } catch (e) {} top.location.href = "index.php";</script><a href="index.php" target="_top">Continuar</a>';
    exit;
}
$p = (string)($_GET['p'] ?? '');
if (!pantalla_valida($p)) $p = 'inici.php';
if (!empty($_SESSION['botiga'])) marc_botiga($p);           // des del TPV (pont.php): només Fabricació / Compres
elseif (!empty($_SESSION['obrador'])) marc_obrador($p); else marc($p);
