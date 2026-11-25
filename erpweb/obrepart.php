<?php
// Repartiment de l'Obrador (2.59, 25/11/2026, l'usuari: «al entrar en reparto dos iconos picking i packing»).
// De moment només els dos botons, encara sense pantalla (l'usuari explicarà què han de fer).
require __DIR__ . '/inc/app.php';
require_login();
head('Repartiment');
$botons = [['Picking', 'obpicking.php', 'llistat'], ['Packing', 'obpacking.php', 'compra']];   // 2.91: Packing = ruta del dia
?>
<div class="obbotons obrepart">
  <h2 class="obnom"><?= h(t('Repartiment')) ?></h2>
  <?php foreach ($botons as [$t, $pg, $ic]): $in = icona_f($ic, 56) . '<span>' . h(t($t)) . '</span>'; ?>
  <?= $pg ? '<a class="obt" href="' . h($pg) . '">' . $in . '</a>' : '<span class="obt off" title="' . h(t('Encara no està fet')) . '">' . $in . '</span>' ?>
  <?php endforeach; ?>
  <a class="obt sortir" href="inici.php"><?= icona_f('sortir', 56) ?><span><?= h(t('Sortir')) ?></span></a>
</div>
<?php foot();
