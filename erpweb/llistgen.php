<?php
// Llistat General Factures: fet el 25/11/2026 a petició de l'usuari, com FACWIN Comptabilitat > «Llistats Generals»
// (LisImpos, Produc 76). Factures Emeses (IVA repercutit, 477) o Rebudes (IVA suportat, 472 i 631) a partir dels apunts
// de factura del diari, entre dates, per subcompta de client/proveïdor (contrapartida) i per sèrie d'apunts.
// El llistat el fa llistgen_imp.php (Pantalla, Impressora, E-mail, Excel o CSV).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$any = any_actual(); $f = ficha_empresa();
$ini = (string)($f['g_fei'] ?? '') ?: "$any-01-01"; $fi = (string)($f['g_fef'] ?? '') ?: "$any-12-31";
head('Llistat General Factures');
finestra('Llistat General Factures', 'major', llistat_botons());
?>
<form id="fitxa" class="fitxa comptes" onsubmit="return false" data-llistat="llistgen_imp.php">
<div class="rs"><div class="col">
  <fieldset class="caixeta fila"><label class="k"><input type="radio" name="qui" value="em" checked autofocus> <?= h(t('Emeses')) ?></label><label class="k"><input type="radio" name="qui" value="reb"> <?= h(t('Rebudes')) ?></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= h(substr($ini, 0, 10)) ?>"></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= h(substr($fi, 0, 10)) ?>"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Subcompta')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="cta_i" style="width:11ch" data-cerca="subctes"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cta_f" style="width:11ch" data-cerca="subctes"></label></fieldset>
  <?php if (veu_serie()): ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Sèrie')) ?></legend><?php foreach (['' => 'Total', 'A' => 'A', 'B' => 'B'] as $sv => $st) echo '<label class="k"><input type="radio" name="ser" value="' . $sv . '"' . ($sv === 'A' ? ' checked' : '') . '> ' . h(t($st)) . '</label>'; ?></fieldset>
  <?php endif; ?>
  <p class="mut"><?= h(t('Columna Cont.: C = cobrada/pagada per caixa (570), B = per banc, P = pendent. A les rebudes, davant hi surt la partida del proveïdor.')) ?></p>
</div></div>
</form>
<?php finestra_fi(); foot();
