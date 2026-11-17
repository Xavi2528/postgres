<?php
// Pantalla d'inici (dins del marc): dades de l'empresa i exercici.
require __DIR__ . '/inc/app.php';
require_login();
head('Inici');
$f = null; $err = '';
try { $f = ficha_empresa(); } catch (Throwable $e) { error_log('erpweb: ' . $e->getMessage()); $err = motivo_bd($e); }
?>
<div class="benvinguda">
<?php if ($err): ?><p class="err"><?= h($err) ?></p>
<?php elseif (!$f): ?><p class="err">La base «<?= h(cfg('base')) ?>» no té la fitxa de l'empresa <?= h(empresa_actual()) ?> per a l'any <?= any_actual() ?> (taula <code>empresa</code>). Importa els fitxers de les taules globals.</p>
<?php else: ?>
<h1><?= h($f['em_nom']) ?></h1>
<p class="mut"><?= h($f['em_dir']) ?> · <?= h($f['em_pob']) ?> · NIF <?= h($f['em_dni']) ?></p>
<p>Exercici <b><?= any_actual() ?></b> · període comptable <?= h(date('d/m/Y', strtotime((string)$f['g_fei']))) ?> – <?= h(date('d/m/Y', strtotime((string)$f['g_fef']))) ?></p>
<p class="mut">Les opcions en gris dels menús encara s'estan fent. Ja funciona: <a href="empresa.php">Empresa</a>, <a href="articles.php">Articles</a>, <a href="clients.php">Clients</a> i <a href="albarans.php">Albarans de Venda</a>.</p>
<?php endif; ?>
</div>
<?php foot();
