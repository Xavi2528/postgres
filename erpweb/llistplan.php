<?php
// 25/11/2026 (l'usuari): Llistat Plantilles: per a cada client i viatge, els articles amb la quantitat de cada dia de la setmana.
// El llistat el fa llistplan_imp.php (Impressora, Pantalla, E-mail, Excel, CSV com els altres llistats).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$titol = 'Llistat Plantilles';
head($titol);
finestra($titol, 'viatge', llistat_botons());
?>
<form id="fitxa" class="fitxa" onsubmit="return false" data-llistat="llistplan_imp.php">
<div class="rs"><div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="cli_i" class="n" style="width:8ch" data-cerca="clients" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input name="cli_f" class="n" style="width:8ch" data-cerca="clients"></label></fieldset>
  <label class="c"><span><?= h(t('Viatge')) ?></span><select name="via"><option value=""><?= h(t('Tots')) ?></option><?php for ($i = 1; $i <= 9; $i++) echo '<option>' . $i . '</option>'; ?></select></label>
  <p class="mut"><?= h(t('Per a cada client i viatge, els articles de la plantilla amb la quantitat de cada dia.')) ?></p>
</div></div>
</form>
<?php finestra_fi(); foot();
