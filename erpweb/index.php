<?php
// Oficina (ERP): ventana principal, como la de FACWIN (menús, barra d'icones, exercici i barra d'estat).
require __DIR__ . '/inc/app.php';
require_login();
head('Inici');
$f = null; $err = '';
try { $f = ficha_empresa(); } catch (Throwable $e) { error_log('erpweb: ' . $e->getMessage()); $err = 'No es pot llegir la base de dades «' . cfg('base') . '».'; }
?>
<div class="benvinguda">
<?php if ($err): ?><p class="err"><?= h($err) ?></p>
<?php elseif (!$f): ?><p class="err">La base «<?= h(cfg('base')) ?>» no té la fitxa de l'empresa <?= h(empresa_actual()) ?> per a l'any <?= any_actual() ?> (taula <code>empresa</code>). Importa els fitxers de les taules globals.</p>
<?php else: ?>
<h1><?= h($f['em_nom']) ?></h1>
<p class="mut"><?= h($f['em_dir']) ?> · <?= h($f['em_pob']) ?> · NIF <?= h($f['em_dni']) ?></p>
<p>Exercici <b><?= any_actual() ?></b> · període comptable <?= h(date('d/m/Y', strtotime((string)$f['g_fei']))) ?> – <?= h(date('d/m/Y', strtotime((string)$f['g_fef']))) ?></p>
<p class="mut">Les opcions en gris dels menús encara s'estan fent. Ja funciona: <a href="empresa.php">Empresa</a>.</p>
<?php endif; ?>
</div>
<?php foot();
