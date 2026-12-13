<?php
// Funcions > GESTIO: menú de gestión del tpvwin (CONFIGURACIO PROGRAMA, TICKET, GRUPS, TARIFES, ARTICLES...).
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/menu.php';
if (isset($_GET['setyear2'])) { $y = (int)$_GET['setyear2']; if (in_array($y, cfg('years'), true)) { $_SESSION['year'] = $y; header('Location: gestion.php?ok=any'); exit; } }
$_SESSION['menu'] = 'gestion.php';
head('Gestió', 'funciones.php', true, true);

$tiles = [
    ['CONFIGURACIO PROGRAMA', '⚙️', 'gestio.php', 1], ['CONFIGURACIO TICKET', '🎫', 'ticketcfg.php', 2], ['GRUPS', '📒', 'tabla.php?t=gventa', 7], ['TARIFES', '💶', 'tabla.php?t=tarifas', 7],
    ['ARTICLES', '🧮', 'articulos.php', 8], ["LLISTAT D'ARTICLES<br>CANVI PREUS", '📋', 'articulos.php', 9], ['CONFIGURACIO PANTALLA', '👆', 'pantalla.php', 10], ['TREBALLADORS', '👥', 'trabajadores.php', 11],
    ['TAULA', '🧑‍🍳', 'tabla.php?t=mesas', 25], ['TEXTES', '💬', 'tabla.php?t=textos', 15], ['TEXTES ENCARRECS', '📝', 'tabla.php?t=textosenc', 15], ['TIPUS MOVIMENTS', '👛', 'tabla.php?t=tipos', 14],
    ['UTILITATS', '🛠️', 'utilidades.php', 27], ["CANVI D'ANY", '📂', count(cfg('years')) > 1 ? '#any' : null, 16], ['RESTAURAR COPIA', '🗄️', null, 13], ['INFORMES VENDES', '🗒️', 'ventas.php', 18],
    ['CAIXA PARCIAL', '💰', 'parcial.php', 17], ['TERMINALS', '🖥️', 'terminals.php', 1], directa_oficina() ? ['FITXA BOTIGA', '🏪', 'botiga.php', 2] : null,
    ['COMPROVAR TERMINAL', '🩺', 'comprovar.php', 0], ['COMPROVAR DADES TPVWIN', '🔎', 'comprova.php', 27],   // 4.88 (l'usuari): C:\tpvwin\<any> amb l'Oficina   // 4.65 (l'usuari: «el programa se pierde con los terminales y sus impresoras»)
    null, null, 'SORTIR',   // 4.88: un forat menys (hi ha COMPROVAR DADES TPVWIN): SORTIR al mateix lloc   // 4.75: CONNEXIÓ AMB FACWIN passa a Configuració programa › Comunicacions
];
echo MENU_CSS;
// Sin línea de arriba (como el tpvwin); solo un aviso flotante un momento al guardar
$ok = ['gestio' => 'Configuració guardada.', 'ticket' => 'Configuració ticket guardada.', 'botiga' => 'Fitxa botiga desada.', 'any' => 'Any canviat a ' . year() . '.'][$_GET['ok'] ?? ''] ?? '';
if ($ok) echo '<div id="av" style="position:fixed;top:10px;left:50%;transform:translateX(-50%);background:#e5f4e5;color:#060;font-weight:bold;padding:8px 18px;border-radius:8px;box-shadow:0 2px 8px #0004;z-index:5">' . h($ok) . '</div><script>setTimeout(() => document.getElementById("av").remove(), 2500)</script>';
menu_tiles($tiles, 'funciones.php');
// CANVI D'ANY: elegir el año de trabajo
echo '<div id="any" class="anyd"><div><h2>Canvi d\'any</h2><p>';
foreach (cfg('years') as $y) echo '<a class="btn' . ($y === year() ? '' : ' sec') . '" style="font-size:22px;padding:10px 24px;margin:4px" href="gestion.php?setyear2=' . $y . '">' . $y . '</a>';
echo '</p><a class="btn sec" href="#">🚪 SORTIR</a></div></div>';
echo '<style>.anyd{display:none;position:fixed;inset:0;background:#0006;align-items:center;justify-content:center}.anyd:target{display:flex}.anyd>div{background:#fff;padding:20px 30px;border-radius:8px;text-align:center}</style>';
foot();
