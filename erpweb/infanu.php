<?php
// Informe anual / Informe Exercici (com FACWIN, InfAnu): resultats de l'exercici per trimestres des de la comptabilitat
// (comptes 600 a 799): Vendes, Compra, Personal i Despeses. El llistat el fa infanu_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
head('Informe anual');
finestra('Informe anual', 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa infanu" onsubmit="return false" data-llistat="infanu_imp.php">
<div class="rs">
 <div class="col">
<?php if (veu_serie()): ?>  <fieldset class="caixeta fila"><label class="k"><input type="checkbox" name="totes" value="1" checked> <?= h(t('Sèrie')) ?>: <?= h(t('Total')) ?></label>
    <select name="serie"><option>A</option><option>B</option></select></fieldset><?php endif; ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Nivell')) ?></legend><label class="k"><input type="radio" name="niv" value="3" checked> <?= h(t('Nivell')) ?> 3</label><label class="k"><input type="radio" name="niv" value="9"> <?= h(t('Nivell')) ?> 9</label></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus LListat')) ?></legend><label class="k"><input type="radio" name="per" value="imp" checked> <?= h(t('Per Import')) ?></label><label class="k"><input type="radio" name="per" value="pc"> <?= h(t('Per Percentatge')) ?></label></fieldset>
  <label class="k"><input type="checkbox" id="percen" name="percen" value="1"> <?= h(t('Per Centre de Cost')) ?></label>
 </div>
 <div class="col" id="centres" hidden>
  <div class="rej grups"><table><thead><tr><th></th><th class="n"><?= h(t('Cod.')) ?></th><th><?= h(t('Centre Cost')) ?></th></tr></thead><tbody>
  <?php foreach (f_opciones('gcentro') as $k => $v) echo '<tr><td><input type="checkbox" name="cen[]" value="' . h((string)$k) . '"></td><td class="n">' . h((string)$k) . '</td><td>' . h($v) . '</td></tr>'; ?>
  </tbody></table></div>
 </div>
</div>
</form>
<script>document.getElementById('percen').addEventListener('change', function () { document.getElementById('centres').hidden = !this.checked; });</script>
<?php finestra_fi(); foot();
