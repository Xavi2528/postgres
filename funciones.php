<?php
require __DIR__ . '/inc/app.php'; require_login();
if (isset($_GET['fin'])) { unset($_SESSION['func'], $_SESSION['perm'], $_SESSION['func_caj']); header('Location: caja.php'); exit; }
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maestra'])) {          // llave maestra: abre todos los permisos
    csrf_check();
    if (es_maestra($_POST['maestra'])) { $_SESSION['perm'] = str_repeat('S', 38); header('Location: funciones.php'); exit; }
    usleep(600000); $msg = 'Código incorrecto.';
}
if (isset($_GET['no'])) $msg = 'No tienes permiso para: ' . h(PERMISOS[(int)$_GET['no'] - 1] ?? '') . '. Usa la llave maestra para entrar.';
if (isset($_GET['setyear2'])) { $y = (int)$_GET['setyear2']; if (in_array($y, cfg('years'), true)) { $_SESSION['year'] = $y; header('Location: funciones.php'); exit; } }
head('Funcions', 'funciones.php', true);
$quien = q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [(int)($_SESSION['func_caj'] ?? 0)]);

// Botones como en Funcions del tpvwin, en el mismo orden (4 columnas). [texto, icono, página (null = aún no en la web), permiso]
$tiles = [
    ['GESTIO', '🛠️', 'gestio.php', 37], ['COPIA SEGURETAT', '💾', null, 4], ['REBRE DADES', '⬇️', null, 5], ['ENVIAR DADES CENTRAL', '⬆️', 'central.php', 32],
    ['PREVISIO FORN', '🧺', null, 33], ['VALORACIO FULLA', '📄', null, 34], ['ALBARA MAGATZEM', '🚚', null, 35], ['REGULARITZAR MAGATZEM', '📋', null, 35],
    ['RESUM FACTURES SIMPLIFICADES', '👥', 'ventas.php', 18], ['MODIFICAR CLIENTS', '🧑‍🤝‍🧑', 'clientes.php', 12], ['CANVI Torn/Calaix', '🗄️', null, 17], ['TANCAR CAIXA', '💰', 'cerrar.php', 6],
    ['TIQUETS ANTERIORS', '🎫', 'cierres.php', 22], ['MISSATGE CENTRAL', '💬', null, 0], ['TASQUES CENTRAL', '📅', null, 0], ['DEVOLUCIONS', '🛒', null, 0],
    ['TANCAR Torn/Calaix', '🧰', 'parcial.php', 17], ['CREAR MISSATGE', '✏️', null, 0], ['REPARAR', '🔧', null, 3], ['MODIFICAR ARTICLES', '🧮', 'articulos.php', 31],
    ['ETIQUETA/MODIFICAR', '🏷️', null, 0], ['E-MAIL', '✉️', null, 0], ['OBRADOR<br>FACWIN', '', null, 0], null,
    null, ['TECNICO SIAC', '', null, 0], null, 'SORTIR',
];
// Lo que la web tiene de los menús de gestión del tpvwin, en una columna a la derecha
$altres = [
    ['Articles', 'articulos.php', 8], ['Grups', 'tabla.php?t=gventa', 7], ['Tarifes', 'tabla.php?t=tarifas', 7], ['Treballadors', 'trabajadores.php', 11],
    ['Textes', 'tabla.php?t=textos', 15], ['Textes encàrrecs', 'tabla.php?t=textosenc', 15], ['Taula', 'tabla.php?t=mesas', 25], ['Tipus moviments', 'tabla.php?t=tipos', 14],
    ['Config. pantalla', 'pantalla.php', 10], ['Config. tiquet', 'ticketcfg.php', 2], ['Config. programa', 'programa.php', 1], ['Utilitats', 'utilidades.php', 27],
    ['Informes vendes', 'ventas.php', 18], ['Cierres Z', 'cierres.php', 19], ['Presència', 'presencia.php', 24], ['Resum', 'index.php', 18],
];
?>
<style>
/* Como la pantalla Funcions del tpvwin: botones grises en 4 columnas; cabe en la pantalla sin desplazarse */
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#c0c0c0}
main.wide{margin:2px 4px;flex:1;display:flex;flex-direction:column;min-height:0}
.fb{display:flex;align-items:center;gap:8px 16px;flex-wrap:wrap;margin:0 0 4px}
.fb h1{margin:0;font-size:18px}.fb form,.fb .any{display:flex;gap:4px;align-items:center;flex-wrap:wrap}.fb .btn,.fb button{padding:4px 10px}
.fw{flex:1;display:flex;gap:10px;min-height:0}
.ft{flex:1;max-width:1040px;display:grid;grid-template-columns:repeat(4,1fr);grid-template-rows:repeat(7,minmax(46px,1fr));gap:3px}
.ft a,.ft div.t{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;padding:2px 4px;background:#f0f0f0;border:1px solid #fff;border-right-color:#808080;border-bottom-color:#808080;box-shadow:1px 1px 0 #404040;color:#1515e0;font-weight:700;font-size:clamp(11px,1.9vh,17px);line-height:1.1;text-align:center;text-decoration:none;overflow:hidden}
.ft a:active{border-color:#808080 #fff #fff #808080;box-shadow:none}
.ft .ic{font-size:clamp(18px,4.6vh,40px);line-height:1}.ft .off{opacity:.4;pointer-events:none;filter:grayscale(.7)}.ft .gr{font-size:clamp(14px,2.6vh,24px)}
.ft .vac{visibility:hidden}.ft .sal{font-size:clamp(14px,2.8vh,24px)}
.al{width:170px;display:flex;flex-direction:column;gap:2px;overflow:auto}.al b{font-size:12px;color:#333;margin:2px 0}
.al a,.al span{display:block;padding:4px 6px;background:#f0f0f0;border:1px solid #999;color:#1515e0;font-size:13px;font-weight:600;text-decoration:none}.al span{opacity:.4}
@media(max-width:800px),(max-height:420px){body{height:auto;overflow:auto}.fw{flex-direction:column}.ft{grid-template-columns:repeat(2,1fr);grid-template-rows:none;grid-auto-rows:70px}.al{width:auto}}
</style>
<div class="fb"><h1>Funcions <small style="font-weight:400;font-size:13px">· <?= h($quien['g_des'] ?? '') ?></small></h1>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <span>🔑</span><input type="password" name="maestra" autocomplete="off" placeholder="Llave maestra" style="width:130px"><button class="sec">Abrir todo</button></form>
<div class="any" id="any"><b>Any:</b>
<?php foreach (cfg('years') as $y) echo '<a class="btn' . ($y === year() ? '' : ' sec') . '" href="funciones.php?setyear2=' . $y . '">' . $y . '</a>'; ?></div>
<?php if ($msg) echo '<span style="color:#b00020;font-weight:bold">' . $msg . '</span>';
if (($_GET['ok'] ?? '') === 'gestio') echo '<span style="color:#060;font-weight:bold">Gestió guardada.</span>'; ?></div>
<div class="fw"><div class="ft">
<?php foreach ($tiles as $tl) {
    if ($tl === null) { echo '<div class="t vac"></div>'; continue; }
    if ($tl === 'SORTIR') { echo '<a class="sal" href="funciones.php?fin=1"><span class="ic">🚪</span>SORTIR</a>'; continue; }
    [$t, $ic, $u, $perm] = $tl;
    $ok = $u !== null && puede($perm);
    $tit = $u === null ? 'Aún no disponible en la web' : (!puede($perm) ? 'Sin permiso: ' . PERMISOS[$perm - 1] : '');
    $in = ($ic !== '' ? '<span class="ic">' . $ic . '</span>' : '') . '<span' . ($ic === '' ? ' class="gr"' : '') . '>' . $t . '</span>';
    echo $ok ? '<a href="' . h($u) . '">' . $in . '</a>' : '<div class="t off" title="' . h($tit) . '">' . $in . '</div>';
} ?>
</div>
<div class="al"><b>MÉS (gestió de la web)</b>
<?php foreach ($altres as [$t, $u, $perm]) echo puede($perm) ? '<a href="' . h($u) . '">' . h($t) . '</a>' : '<span title="Sin permiso: ' . h(PERMISOS[$perm - 1]) . '">' . h($t) . '</span>'; ?>
</div></div>
<?php foot();
