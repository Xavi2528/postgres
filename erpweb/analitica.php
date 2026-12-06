<?php
// Comptabilitat › Analítica (2.513, com FACWIN Gproy.pas): centres de cost, projectes, departaments i seccions.
if (!in_array($_GET['t'] ?? '', ['acen', 'apro', 'adep', 'asec'], true)) $_GET['t'] = 'acen';
require __DIR__ . '/fitxes_tpv.php';
