<?php
// Llibre Registre Factures (com FACWIN, LisImpos tipus 71/76): Emeses (IVA repercutit, 477) o Rebudes (IVA suportat, 472 i 631)
// a partir dels apunts de factura del diari. El llistat el fa llibreiva_imp.php (Pantalla, Impressora o E-mail).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$any = any_actual();
head('Llibre Registre Factures');
finestra('Llibre Registre Factures', 'major', llistat_botons());
?>
<form id="fitxa" class="fitxa comptes" onsubmit="return false" data-llistat="llibreiva_imp.php">
<div class="rs"><div class="col">
  <div class="fila">
    <fieldset class="caixeta fila"><label class="k"><input type="radio" name="qui" value="em" checked autofocus> <?= h(t('Emeses')) ?></label><label class="k"><input type="radio" name="qui" value="reb"> <?= h(t('Rebudes')) ?></label></fieldset>
    <fieldset class="caixeta"><legend><?= h(t('Subcompta')) ?></legend>
      <label class="c"><span><?= h(t('Inicial')) ?></span><input name="cta_i" style="width:11ch" data-cerca="subctes"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cta_f" style="width:11ch" data-cerca="subctes"></label></fieldset>
  </div>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $any ?>-01-01"></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $any ?>-12-31"></label>
    <label class="c"><span><?= h(t('Trimestre')) ?></span><select id="trim"><option value=""></option><?php for ($i = 1; $i <= 4; $i++) echo '<option value="' . $i . '">' . $i . 'T</option>'; ?></select></label>
    <label class="k"><input type="checkbox" name="caixa" value="1"> <?= h(t('Règim especial del criteri de caixa')) ?></label>
  </fieldset>
</div></div>
</form>
<script>
(function () {
  var f = document.getElementById('fitxa'), any = <?= (int)$any ?>, ul = ['03-31', '06-30', '09-30', '12-31'];
  document.getElementById('trim').addEventListener('change', function () {
    var t = parseInt(this.value, 10); if (!t) return;
    f.des.value = any + '-' + ('0' + (t * 3 - 2)).slice(-2) + '-01'; f.fin.value = any + '-' + ul[t - 1];
  });
})();
</script>
<?php finestra_fi(); foot();
