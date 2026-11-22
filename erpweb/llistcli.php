<?php
// Llistat Clients (com FACWIN ListaCli): General, Dades Facturació o Telèfons; per codi, raó social o nom;
// condició (agrupat per grup de facturació, tipus de pagament, ruta o representant) amb salt de pàgina; filtres de codi, grups i alta/baixa.
// Data d'alta inicial i final (regla de l'usuari: tots els llistats amb dates; buides = totes).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$titol = 'Llistat Clients';
$sel = function (string $nom, string $etq, array $ops) { $h = '<label class="c"><span>' . h(t($etq)) . '</span><select name="' . $nom . '"><option value=""></option>';
    foreach ($ops as $k => $v) $h .= '<option value="' . h((string)$k) . '">' . h($k . ' - ' . $v) . '</option>'; return $h . '</select></label>'; };
$radio = function (string $nom, array $ops, string $def) { $h = ''; foreach ($ops as $k => $v) $h .= '<label class="k"><input type="radio" name="' . $nom . '" value="' . h($k) . '"' . ($k === $def ? ' checked' : '') . '> ' . h(t($v)) . '</label><br>'; return $h; };
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="llistcli_imp.php">
<div class="llart">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Llistat')) ?></legend><?= $radio('tipus', ['gen' => 'General', 'fac' => 'Dades Facturació', 'tel' => 'Telèfon'], 'gen') ?></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Ordre')) ?></legend><?= $radio('ord', ['codi' => 'Per Codi', 'raz' => 'Raó Social', 'nom' => 'Nom'], 'codi') ?></fieldset>
 </div>
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Condicions')) ?></legend><?= $radio('condi', ['' => 'Cap', 'gru' => 'G.Facturació', 'for' => 'Pagament', 'rut' => 'Ruta', 'rep' => 'Representant'], '') ?>
   <label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?></label></fieldset>
 </div>
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend>
   <div class="fila"><label class="c"><span><?= h(t('Inicial')) ?></span><input name="cli_i" class="n" style="width:8ch" data-cerca="clients" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cli_f" class="n" style="width:8ch" data-cerca="clients"></label></div>
   <div class="fila"><label class="k"><input type="checkbox" name="alta" value="1" checked> <?= h(t('Alta')) ?></label><label class="k"><input type="checkbox" name="baixa" value="1"> <?= h(t('Baixa')) ?></label></div>
  </fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Data Alta')) ?></legend>
   <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des"></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin"></label></fieldset>
 </div>
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Grups')) ?></legend>
   <?= $sel('gru', 'Grup Facturació', f_opciones('gfact')) ?><?= $sel('for', 'Tipus Pagament', f_opciones('fpago')) ?><?= $sel('rep', 'Representant', f_opciones('repres')) ?>
   <?= $sel('rut', 'Ruta', f_opciones('gruta')) ?><?= $sel('ven', 'Grup Venda', f_opciones('gcliven')) ?>
  </fieldset>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
