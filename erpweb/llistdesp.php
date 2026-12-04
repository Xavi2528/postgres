<?php
// 2.382 (04/12/2026, l'usuari: «y listado, en la cabecera todas las diferentes formas de sacar listado»): Llistat de despeses de les botigues
// (arxiu botdes de la fitxa Botiga › Despeses): a la capçalera Impressora, Pantalla, E-mail, Excel i CSV (llistat_botons, com els altres llistats).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$titol = 'Llistat Despeses Botigues';
$bc = max(0, (int)($_GET['c'] ?? 0));   // obert des de la fitxa d'una botiga
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="despeses_imp.php">
<div class="llart">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Botiga')) ?></legend>
   <div class="fila"><label class="c"><span><?= h(t('Inicial')) ?></span><input name="bot_i" class="n" style="width:8ch" data-cerca="botigues" autofocus value="<?= $bc ?: '' ?>"></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input name="bot_f" class="n" style="width:8ch" data-cerca="botigues" value="<?= $bc ?: '' ?>"></label></div>
   <label class="k"><input type="checkbox" name="baixa" value="1"> <?= h(t('També les botigues de baixa')) ?></label>
  </fieldset>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
