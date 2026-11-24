<?php
// Pantalla d'inici (dins del marc): dades de l'empresa i exercici.
require __DIR__ . '/inc/app.php';
require_login();
// Sessió de BOTIGA (des del TPV): «Sortir» de Fabricació / Compres torna a la caixa (Funcions)
if (!empty($_SESSION['botiga'])) { header('Cache-Control: no-store'); echo '<!doctype html><meta charset="utf-8"><title>fleca360</title><script>try { top.__deixaSortir(); } catch (e) {} top.location.replace("pont.php?sortir=1");</script><a href="pont.php?sortir=1" target="_top">TPV</a>'; exit; }
head('Inici');
$f = null; $err = '';
try { $f = ficha_empresa(); } catch (Throwable $e) { error_log('erpweb: ' . $e->getMessage()); $err = motivo_bd($e); }
?>
<?php // Com a FACWIN, la zona de treball buida; només s'hi posa un avís si la base no respon ?>
<?php if ($err): ?><div class="benvinguda"><p class="err"><?= h($err) ?></p></div>
<?php elseif (!$f): ?><div class="benvinguda"><p class="err">La base «<?= h(cfg('base')) ?>» no té la fitxa de l'empresa <?= h(empresa_actual()) ?> per a l'any <?= any_actual() ?> (taula <code>empresa</code>). Importa els fitxers de les taules globals.</p></div>
<?php endif; ?>
<?php foot();
