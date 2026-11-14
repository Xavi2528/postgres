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
head('Funciones', 'funciones.php', true);
$quien = q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [(int)($_SESSION['func_caj'] ?? 0)]);

// [texto, icono, página (null = aún no disponible en la web), permiso]
$tiles = [
    ['CONFIGURACIO PROGRAMA', '⚙️', 'programa.php', 1], ['CONFIGURACIO TICKET', '🎫', 'ticketcfg.php', 2], ['GRUPS', '📒', 'tabla.php?t=gventa', 7], ['TARIFES', '€', 'tabla.php?t=tarifas', 7],
    ['ARTICLES', '🧮', 'articulos.php', 8], ["LLISTAT D'ARTICLES<br>CANVI PREUS", '📋', 'articulos.php', 9], ['CONFIGURACIO PANTALLA', '👆', 'pantalla.php', 10], ['TREBALLADORS', '👥', 'trabajadores.php', 11],
    ['TAULA', '🧑‍🍳', 'tabla.php?t=mesas', 25], ['TEXTES', '💬', 'tabla.php?t=textos', 15], ['TEXTES ENCARRECS', '📝', 'tabla.php?t=textosenc', 15], ['TIPUS MOVIMENTS', '👛', 'tabla.php?t=tipos', 14],
    ['UTILITATS', '🛠️', 'utilidades.php', 27], ["CANVI D'ANY", '📂', '#any', 16], ['RESTAURAR COPIA', '🗄️', null, 13], ['INFORMES VENDES', '🗒️', 'ventas.php', 18],
    ['CAIXA PARCIAL', '💰', 'parcial.php', 17],
    ['TANCAR CAIXA (Z)', '🔒', 'cerrar.php', 6], ['CIERRES Z', '🗂️', 'cierres.php', 19], ['ENVIAMENT CENTRAL', '📤', 'central.php', 32], ['PRESÈNCIA / HORARI', '🕘', 'presencia.php', 24], ['CLIENTS', '🧑‍🤝‍🧑', 'clientes.php', 12], ['RESUM', '📊', 'index.php', 18],
];
?>
<style>
.ft{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;max-width:980px;margin:0 auto}
.ft a,.ft div.t{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;min-height:104px;padding:8px;background:linear-gradient(#fff,#ece6d8);border:1px solid #b9b19c;border-radius:4px;color:#1d2fd0;font-weight:700;font-size:13px;text-align:center;text-decoration:none;letter-spacing:.2px}
.ft a:hover{background:#fff7dd}.ft .ic{font-size:34px;line-height:1}.ft .off{opacity:.38;pointer-events:none;filter:grayscale(.6)}
.ft .sal{grid-column:4}.fb{max-width:980px;margin:0 auto 10px}
@media(max-width:700px){.ft{grid-template-columns:repeat(2,1fr)}.ft .sal{grid-column:2}}
</style>
<div class="fb"><h1 style="margin:6px 0">Funciones <small style="font-weight:400;font-size:14px">· <?= h($quien['g_des'] ?? '') ?></small></h1>
<?php if ($msg) echo '<p style="color:#b00020;font-weight:bold">' . $msg . '</p>'; ?>
<form method="post" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <span>🔑 Llave maestra:</span><input type="password" name="maestra" autocomplete="off" style="width:150px"><button class="sec">Abrir todo</button></form></div>
<div class="ft">
<?php foreach ($tiles as [$t, $ic, $u, $perm]):
    $ok = $u !== null && puede($perm);
    $tit = $u === null ? 'Aún no disponible en la web' : (!puede($perm) ? 'Sin permiso: ' . PERMISOS[$perm - 1] : '');
    if ($ok): ?><a href="<?= h($u) ?>"><span class="ic"><?= $ic ?></span><?= $t ?></a>
    <?php else: ?><div class="t off" title="<?= h($tit) ?>"><span class="ic"><?= $ic ?></span><?= $t ?></div><?php endif;
endforeach; ?>
<a class="sal" href="funciones.php?fin=1"><span class="ic">🚪</span>SORTIR</a>
</div>
<div id="any" class="fb" style="margin-top:14px"><b>Año de trabajo:</b>
<?php foreach (cfg('years') as $y) echo '<a class="btn' . ($y === year() ? '' : ' sec') . '" href="funciones.php?setyear2=' . $y . '">' . $y . '</a> '; ?></div>
<?php foot();
