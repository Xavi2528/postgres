<?php
// Comptabilitat › Llistat Factures IRPF (2.513, com FACWIN ListIrpf.pas): factures rebudes amb la base de cada tipus d'IVA, la retenció i el total a pagar.
// El llistat el fa irpf_imp.php (Pantalla, Impressora, E-mail, Excel o CSV).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$any = any_actual(); $f = ficha_empresa();
$ini = substr((string)($f['g_fei'] ?? ''), 0, 10) ?: "$any-01-01"; $fi = substr((string)($f['g_fef'] ?? ''), 0, 10) ?: "$any-12-31";
head('Llistat Factures IRPF');
finestra('Llistat Factures IRPF', 'major', llistat_botons());
?>
<form id="fitxa" class="fitxa comptes" onsubmit="return false" data-llistat="irpf_imp.php">
<div class="rs"><div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <div class="fila"><label class="k"><input type="radio" name="per" value="fec" checked> <?= h(t('Data')) ?></label><label class="k"><input type="radio" name="per" value="fecf"> <?= h(t('Data de la factura')) ?></label></div>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= h($ini) ?>" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= h($fi) ?>"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Proveïdor')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="prov_i" class="n" inputmode="numeric" style="width:8ch" data-cerca="proveidors"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="prov_f" class="n" inputmode="numeric" style="width:8ch" data-cerca="proveidors"></label></fieldset>
  <label class="k"><input type="checkbox" name="irpf" value="1" checked> <?= h(t('Només les factures amb IRPF')) ?></label>
  <fieldset class="caixeta fila"><legend><?= h(t('Ordenat per')) ?></legend><?php foreach (['fec' => 'Data', 'num' => 'Número', 'prov' => 'Codi', 'nom' => 'Nom'] as $ok => $ot) echo '<label class="k"><input type="radio" name="ord" value="' . $ok . '"' . ($ok === 'fec' ? ' checked' : '') . '> ' . h(t($ot)) . '</label>'; ?></fieldset>
  <?= series_caixes(true, 'facmc') ?>
</div></div>
</form>
<?php finestra_fi(); foot();
