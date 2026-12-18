<?php
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/menu.php';
if (isset($_GET['fin'])) { unset($_SESSION['func'], $_SESSION['perm'], $_SESSION['func_caj']); header('Location: caja.php'); exit; }
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maestra'])) {          // llave maestra: abre todos los permisos
    csrf_check();
    if (es_maestra($_POST['maestra'], true)) { $_SESSION['perm'] = str_repeat('S', 40); header('Location: funciones.php'); exit; }
    usleep(600000); $msg = 'Código incorrecto.';
}
if (isset($_GET['no'])) $msg = 'No tienes permiso para: ' . h(PERMISOS[(int)$_GET['no'] - 1] ?? '') . '. Usa la llave maestra para entrar.';
if (isset($_GET['setyear2'])) { $y = (int)$_GET['setyear2']; if (in_array($y, cfg('years'), true)) { $_SESSION['year'] = $y; header('Location: funciones.php'); exit; } }
$_SESSION['menu'] = 'funciones.php';   // SORTIR de las pantallas abiertas desde aquí vuelve aquí
$quien = q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [(int)($_SESSION['func_caj'] ?? 0)]);

// Botones como en Funcions del tpvwin, en el mismo orden (4 columnas). [texto, icono, página (null = aún no en la web), permiso]
$tiles = [
    // 4.77 (13/12/2026, l'usuari reorganitza Funcions: «rebre dades y enviar dades de aquí ya pueden desaparecer» → són a GESTIO ›
    //   Configuració programa › Comunicacions › Connexió amb FACWIN; primera fila: Gestió, Previsió, Valoració fulla, Regularitzar magatzem)
    ['GESTIO', '🛠️', 'gestion.php', 37], ['PREVISIO FORN', '🧺', 'previsio.php', 33], ['VALORACIO FULLA', '📄', 'previsio.php?m=val', 34], ['REGULARITZAR MAGATZEM', '📋', 'regul.php', 35],
    ['COMPRES', '🛒', 'oficina.php?a=com', 35], ['FABRICACIÓ', '🏭', 'oficina.php?a=fab', 35], ['CASHDRO', '💶', 'cashdro.php', 0],   // 4.77: segona fila (l'usuari), falta la 4a
    ['COPIA SEGURETAT', '💾', null, 4], ['ALBARA MAGATZEM', '🚚', null, 35],
    ['RESUM FACTURES SIMPLIFICADES', '👥', 'ventas.php', 18], ['MODIFICAR CLIENTS', '🧑‍🤝‍🧑', 'clientes.php', 12], ['CANVI Torn/Calaix', '🗄️', 'torn.php', 17], ['TANCAR CAIXA', '💰', 'cerrar.php', 6],
    ['TIQUETS ANTERIORS', '🎫', 'anteriores.php', 22], ['MISSATGE CENTRAL', '💬', null, 0], ['TASQUES CENTRAL', '📅', null, 0], ['DEVOLUCIONS', '🛒', 'regul.php?m=dev', 39],
    ['TANCAR Torn/Calaix', '🧰', 'torn.php?m=tancar', 17], ['CREAR MISSATGE', '✏️', null, 0], ['REPARAR', '🔧', null, 3], ['MODIFICAR ARTICLES', '🧮', 'articulos.php', 31],
    ['ETIQUETA/MODIFICAR', '🏷️', null, 0], ['E-MAIL', '✉️', null, 0], ['OBRADOR<br>FACWIN', '', null, 0], ['RESUM VENDES', '📊', 'index.php', 18],
    ['PRESENCIA', '🕒', 'presencia.php', 24], ['TECNICO SIAC', '', null, 0], ['PREVISIÓ OFICINA', '📦', 'previsio.php?m=com', 33],
    ['MOVIMENTS', '👛', 'caja.php?mov=1', 0],   // 25/11/2026 (l'usuari): abans era un botó de la pantalla de la caixa
    // CASHDRO: 4.49 (l'usuari: «el control de cashdro tendrá de ir en un icono nuevo en Funciones, CashDro»)
    'SORTIR',   // 2.98: comanda de venda a l'Oficina · 24/11/2026: Fabricació i Compres (pantalles de l'Obrador) a la botiga
];
// Terminals (tpvwin TpvFun.FormActivate): si no és el terminal mare no rep ni envia; amb "1 Z" tampoc tanca caixa ni canvia torn/calaix
foreach ($tiles as &$tl) {
    if (!is_array($tl)) continue;
    if (!term_es_mare() && in_array($tl[2], ['rebre.php', 'central.php'], true)) { $tl[2] = null; $tl[4] = 'Només des del terminal mare'; }
    if (!term_pot_tancar() && in_array($tl[2], ['cerrar.php', 'torn.php', 'torn.php?m=tancar'], true)) { $tl[2] = null; $tl[4] = "Aquest terminal fa servir el Z del terminal mare (Sense Tancament de Caixa, 1 Z): la caixa es tanca des del terminal mare.\nPer tancar-la des d'aquí: " . (term_oficina() !== '' ? "a l'Oficina, Empresa › Terminal, marcar aquest terminal com a «Terminal mare» (o treure-li «Sense tancament de caixa (1 Z)»)." : "Funcions › GESTIO › Terminals, treure la marca «Sense Tancament de Caixa (1 Z)» d'aquest terminal (o fer-lo terminal mare)."); }
}
unset($tl);
// 4.18 (l'usuari: «previsió = comanda»): amb l'Oficina, un sol botó fa la previsió / comanda (la mateixa proposta que Vendes)
if (previsio_oficina()) $tiles = array_values(array_filter(array_map(fn($x) => is_array($x) && $x[2] === 'previsio.php' ? ['PREVISIÓ', '🧺', 'previsio.php?m=com', 33] : $x, $tiles), fn($x) => !is_array($x) || $x[0] !== 'PREVISIÓ OFICINA'));
// 5.77 (19/12/2026, l'usuari: «podemos tener un icono de almacén, y en este regularizar, entrar albaranes y albaranes de compra»): amb l'Oficina, una sola icona.
// VALORACIO FULLA ja no hi és: l'estoc el suma ENTRAR ALBARANS (si hi fossin totes dues, el mateix gènere sumaria dues vegades)
if (previsio_oficina()) $tiles = array_values(array_filter(array_map(fn($x) => is_array($x) && $x[2] === 'regul.php' ? ['MAGATZEM', '🏬', 'magatzem.php', puede(34) && !puede(35) ? 34 : 35] : $x, $tiles), fn($x) => !is_array($x) || !in_array($x[2], ['previsio.php?m=val', 'oficina.php?a=com'], true)));
// 5.58 (15/12/2026, l'usuari: «cuando una dependienta tiene devoluciones le envías directamente a devoluciones, entra y sale, no pidas contraseña»):
// si al semàfor només té DEVOLUCIONS, no surt cap menú ni la llave maestra: s'obre la pantalla i, en sortir (regul.php), torna a la venda
$pd = []; foreach ($tiles as $tl) if (is_array($tl) && $tl[2] !== null && $tl[3] > 0 && puede($tl[3])) $pd[] = (int)$tl[3];
$_SESSION['nomes_dev'] = $pd === [39];
if ($_SESSION['nomes_dev'] && $_SERVER['REQUEST_METHOD'] === 'GET') { header('Location: regul.php?m=dev'); exit; }
head('Funcions', 'funciones.php', true, true);   // sin la barra de menú: todo está en los botones
echo idioma_js();   // 5.35 (l'usuari: «Sí, Funcions»): amb l'empresa en Castellano, Funcions surt en castellà (com la pantalla de venda, 5.34)
?>
<?= MENU_CSS ?>
<?php // Sin línea de arriba: la llave maestra sale en una ventana al tocar un botón sin permiso (o si hay un aviso)
$verClau = $msg !== '' || isset($_GET['clau']); ?>
<div id="clau" class="clau"<?= $verClau ? ' style="display:flex"' : '' ?>><form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <h2>🔑 Llave maestra</h2><?php if ($msg) echo '<p style="color:#b00020;font-weight:bold">' . $msg . '</p>'; ?>
  <p><?= h($quien['g_des'] ?? '') ?> no tiene permiso para esta opción. Con la llave maestra se abre todo.</p>
  <input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="maestra" style="width:220px;font-size:20px" autofocus>
  <p><button style="font-size:18px;padding:8px 20px">Aceptar</button> <a class="btn sec" href="funciones.php" style="font-size:18px;padding:8px 20px">Cancel·lar</a></p></form></div>
<style>.clau{display:none;position:fixed;inset:0;background:#0007;align-items:center;justify-content:center;z-index:5}.clau form{background:#fff;padding:20px 30px;border-radius:8px;text-align:center;max-width:420px}.clau h2{margin:0 0 8px}</style>
<?php
// 5.02 (l'usuari: «farem com a l'Obrador: si la dependenta només pot entrar a quatre icones, s'omplirà la pantalla amb 4 icones, o dues si
// només en té dues»): amb 1 a 9 icones en verd (5.03, l'usuari: «si són més de 9 icones, s'obre tot») al seu semàfor (Accés Caixa), només surten aquestes, grosses. Les que no tenen permís propi
// (MOVIMENTS, CASHDRO...) no compten, com a l'Oficina. Amb la llave maestra (tot S) surt la pantalla de sempre.
$pocs = [];
if (str_contains((string)($_SESSION['perm'] ?? ''), 'N')) foreach ($tiles as $tl) if (is_array($tl) && ($tl[2] !== null || isset($tl[4])) && $tl[3] > 0 && puede($tl[3])) $pocs[] = $tl;
// 5.58.4 (16/12/2026, l'usuari: «la Susana té permís per tancar caixa, per què no surt»): amb permís però amb el terminal que no pot (1 Z), surt en gris i, en tocar-la, diu el motiu
if ($pocs && count($pocs) <= 9):
    $n = count($pocs); $cols = $n === 1 ? 1 : ($n <= 4 ? 2 : 3);   // 1 · 2 · 2×2 · 3×2 · 3×3
    $files = (int)ceil($n / $cols); ?>
<style>
.fpocs{flex:1;display:grid;grid-template-columns:repeat(<?= $cols ?>,1fr);grid-template-rows:repeat(<?= $files ?>,1fr);gap:14px;padding:10px;min-height:0}
.fpocs a{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;background:linear-gradient(#fff,#ececec);border:2px solid #b9b9b9;border-radius:22px;box-shadow:0 3px 8px #0003;color:#000;font-weight:800;font-size:clamp(20px,4.5vh,44px);text-align:center;text-decoration:none;padding:8px}
.fpocs .off{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;background:#ddd;border:2px dashed #999;border-radius:22px;color:#000;font-weight:800;font-size:clamp(20px,4.5vh,44px);text-align:center;padding:8px;cursor:pointer}.fpocs .off .ic{opacity:.45}.fpocs a:active{background:#ffe08a}.fpocs .ic{font-size:clamp(40px,12vh,120px);line-height:1}
.fpsal{display:flex;justify-content:center;padding:0 10px 8px}.fpsal a{font-size:22px;padding:10px 30px;border-radius:14px;background:linear-gradient(#fff,#ececec);border:2px solid #b9b9b9;color:#000;font-weight:700;text-decoration:none}
</style>
<div class="fpocs"><?php foreach ($pocs as $tl) { [$t, $ic, $u] = $tl; echo ($u !== null ? '<a href="' . h($u) . '">' : '<div class="off" role="button" title="' . h($tl[4]) . '" onclick="alert(this.title)">') . ($ic !== '' ? '<span class="ic">' . $ic . '</span>' : '') . '<span>' . $t . '</span>' . ($u !== null ? '</a>' : '</div>'); } ?></div>
<div class="fpsal"><a class="bsurt" href="funciones.php?fin=1">🚪 SORTIR</a></div>
<?php else: menu_tiles($tiles, 'funciones.php?fin=1'); endif; ?>
<p style="text-align:center;color:#555;margin:6px 0"><?= h(term_txt()) ?><?= term_es_mare() ? ' · terminal mare' : '' ?></p>
<?php foot();
