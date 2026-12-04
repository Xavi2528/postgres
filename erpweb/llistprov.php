<?php
// Llistat Proveïdors (com FACWIN ListProv + RepLProv, ampliat com el de clients): General, Dades Comptables o Telèfons;
// per codi, raó social o contrapartida; codi inicial i final, alta/baixa i data d'alta inicial i final (buides = totes).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$titol = 'Llistat Proveïdors';
$pc = max(0, (int)($_GET['c'] ?? 0));   // 2.380: obert des de la fitxa d'un proveïdor
$radio = function (string $nom, array $ops, string $def) { $h = ''; foreach ($ops as $k => $v) $h .= '<label class="k"><input type="radio" name="' . $nom . '" value="' . h($k) . '"' . ($k === $def ? ' checked' : '') . '> ' . h(t($v)) . '</label><br>'; return $h; };
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="llistprov_imp.php">
<div class="llart">
 <div class="col">
  <?php // 2.380 (l'usuari): també el llistat dels ARTICLES que ens porta cada proveïdor (preu, article i última compra); des de la fitxa (?c=) ja surt triat ?>
  <fieldset class="caixeta"><legend><?= h(t('Llistat')) ?></legend><?= $radio('tipus', ['gen' => 'General', 'cpt' => 'Dades Comptables', 'tel' => 'Telèfon', 'art' => 'Articles (preu i última compra)'], $pc ? 'art' : 'gen') ?>
   <label class="k"><input type="checkbox" name="anul" value="1"> <?= h(t('Articles anul·lats (de baixa)')) ?></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Ordre')) ?></legend><?= $radio('ord', ['codi' => 'Per Codi', 'raz' => 'Raó Social', 'par' => 'Contrapartida'], 'codi') ?></fieldset>
 </div>
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Proveïdor')) ?></legend>
   <div class="fila"><label class="c"><span><?= h(t('Inicial')) ?></span><input name="prov_i" class="n" style="width:8ch" data-cerca="proveidors" autofocus value="<?= $pc ?: '' ?>"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="prov_f" class="n" style="width:8ch" data-cerca="proveidors" value="<?= $pc ?: '' ?>"></label></div>
   <div class="fila"><label class="k"><input type="checkbox" name="alta" value="1" checked> <?= h(t('Alta')) ?></label><label class="k"><input type="checkbox" name="baixa" value="1"> <?= h(t('Baixa')) ?></label></div>
  </fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Data Alta')) ?></legend>
   <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des"></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin"></label></fieldset>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
