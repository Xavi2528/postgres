<?php
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/menu.php';
if (isset($_GET['fin'])) { unset($_SESSION['func'], $_SESSION['perm'], $_SESSION['func_caj']); header('Location: caja.php'); exit; }
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maestra'])) {          // llave maestra: abre todos los permisos
    csrf_check();
    if (es_maestra($_POST['maestra'])) { $_SESSION['perm'] = str_repeat('S', 38); header('Location: funciones.php'); exit; }
    usleep(600000); $msg = 'Código incorrecto.';
}
if (isset($_GET['no'])) $msg = 'No tienes permiso para: ' . h(PERMISOS[(int)$_GET['no'] - 1] ?? '') . '. Usa la llave maestra para entrar.';
if (isset($_GET['setyear2'])) { $y = (int)$_GET['setyear2']; if (in_array($y, cfg('years'), true)) { $_SESSION['year'] = $y; header('Location: funciones.php'); exit; } }
head('Funcions', 'funciones.php', true, true);   // sin la barra de menú: todo está en los botones
$quien = q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [(int)($_SESSION['func_caj'] ?? 0)]);

// Botones como en Funcions del tpvwin, en el mismo orden (4 columnas). [texto, icono, página (null = aún no en la web), permiso]
$tiles = [
    ['GESTIO', '🛠️', 'gestion.php', 37], ['COPIA SEGURETAT', '💾', null, 4], ['REBRE DADES', '⬇️', null, 5], ['ENVIAR DADES CENTRAL', '⬆️', 'central.php', 32],
    ['PREVISIO FORN', '🧺', null, 33], ['VALORACIO FULLA', '📄', null, 34], ['ALBARA MAGATZEM', '🚚', null, 35], ['REGULARITZAR MAGATZEM', '📋', null, 35],
    ['RESUM FACTURES SIMPLIFICADES', '👥', 'ventas.php', 18], ['MODIFICAR CLIENTS', '🧑‍🤝‍🧑', 'clientes.php', 12], ['CANVI Torn/Calaix', '🗄️', null, 17], ['TANCAR CAIXA', '💰', 'cerrar.php', 6],
    ['TIQUETS ANTERIORS', '🎫', 'cierres.php', 22], ['MISSATGE CENTRAL', '💬', null, 0], ['TASQUES CENTRAL', '📅', null, 0], ['DEVOLUCIONS', '🛒', null, 0],
    ['TANCAR Torn/Calaix', '🧰', 'parcial.php', 17], ['CREAR MISSATGE', '✏️', null, 0], ['REPARAR', '🔧', null, 3], ['MODIFICAR ARTICLES', '🧮', 'articulos.php', 31],
    ['ETIQUETA/MODIFICAR', '🏷️', null, 0], ['E-MAIL', '✉️', null, 0], ['OBRADOR<br>FACWIN', '', null, 0], null,
    null, ['TECNICO SIAC', '', null, 0], null, 'SORTIR',
];
?>
<?= MENU_CSS ?>
<div class="fb"><h1>Funcions <small style="font-weight:400;font-size:13px">· <?= h($quien['g_des'] ?? '') ?></small></h1>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <span>🔑</span><input type="password" name="maestra" autocomplete="off" placeholder="Llave maestra" style="width:130px"><button class="sec">Abrir todo</button></form>
<span class="mut" style="font-size:12px">v<?= h(VERSION) ?> · Any <?= year() ?></span>
<?php if ($msg) echo '<span style="color:#b00020;font-weight:bold">' . $msg . '</span>';
?></div>
<?php menu_tiles($tiles, 'funciones.php?fin=1'); ?>
<?php foot();
