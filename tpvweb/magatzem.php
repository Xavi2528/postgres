<?php
// Funcions > MAGATZEM (5.77, 19/12/2026, l'usuari: «podemos tener un icono de almacén, y en este regularizar, entrar albaranes y albaranes de compra»).
//   REGULARITZAR (regul.php) · ENTRAR ALBARANS: els de l'Oficina, que sumen en tocar REBUT (entrar_alb.php) · ALBARANS DE COMPRA: els del proveïdor (oficina.php?a=com).
// Només per a les botigues que treballen amb l'Oficina i tenen client (previsio_oficina); les altres tenen les icones de sempre a Funcions.
require __DIR__ . '/inc/app.php'; require_login();
if (!previsio_oficina() || !(puede(34) || puede(35))) { header('Location: funciones.php' . (previsio_oficina() ? '?no=35' : '')); exit; }
head(tr('MAGATZEM'), 'funciones.php', true, true);
$c = [];
if (puede(35)) $c[] = ['regul.php', '📋', 'REGULARITZAR', 'Comptar el que hi ha'];
if (puede(34)) $c[] = ['entrar_alb.php', '🚚', 'ENTRAR ALBARANS', 'Els de l\'Oficina: sumen en tocar REBUT'];
$c[] = ['estoc.php', '📦', 'STOCK', 'El que queda de cada article'];   // 5.160
if (puede(35)) $c[] = ['oficina.php?a=com', '🧾', 'ALBARANS DE COMPRA', 'Els del proveïdor'];
?>
<style>.rgm{display:flex;flex-wrap:wrap;gap:22px;justify-content:center;max-width:980px;margin:5vh auto}.rgm a{width:270px;min-height:230px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;border:3px solid #8a5a1f;border-radius:18px;background:#fff6e6;color:#000;font:800 25px system-ui;text-align:center;text-decoration:none;padding:12px}.rgm a b{font-size:72px;line-height:1}.rgm a small{font:400 17px system-ui}.rgm a.sur{background:#ffd6d1;border-color:#b3261e;min-height:90px;width:100%;max-width:854px;flex-direction:row}.rgm a.sur b{font-size:38px}</style>
<div class="rgm"><?php foreach ($c as [$u, $ic, $t, $s]) echo '<a href="' . h($u) . '"><b>' . $ic . '</b>' . h(tr($t)) . '<small>' . h(tr($s)) . '</small></a>'; ?><a class="sur bsurt" href="funciones.php"><b>🚪</b><?= h(tr('SORTIR')) ?></a></div>
<?php foot();
