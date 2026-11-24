<?php
// Informes Anuals (fet el 25/11/2026, demanat per l'usuari): com FACWIN Comptabilitat > Informes.
//   ?m=tes Informe Tresoreria (FACWIN TFrmListCta, Produc 70) · ?m=exp Informe Explotació (TFrmListCta, Produc 71)
//   ?m=exe Informe Exercici (FACWIN inf4Click → TFrmInfAnu): ja el fa infanu.php, s'hi va directament.
// Són de tot l'exercici (FACWIN no hi deixa posar dates). El llistat el fa informes_imp.php (Pantalla, Impressora, E-mail, Excel o CSV).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$m = in_array($_GET['m'] ?? '', ['tes', 'exp', 'exe'], true) ? $_GET['m'] : 'tes';
if ($m === 'exe') { header('Location: infanu.php'); exit; }
$titol = $m === 'tes' ? 'Informe Tresoreria' : 'Informe Explotació';
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa informes" onsubmit="return false" data-llistat="informes_imp.php">
<input type="hidden" name="m" value="<?= h($m) ?>">
<nav class="gfmodes"><?php foreach (['tes' => 'Informe Tresoreria', 'exp' => 'Informe Explotació', 'exe' => 'Informe Exercici'] as $mk => $mt) echo '<a href="' . ($mk === 'exe' ? 'infanu.php' : 'informes.php?m=' . $mk) . '"' . ($mk === $m ? ' class="on"' : '') . '>' . h(t($mt)) . '</a>'; ?></nav>
<div class="rs">
 <div class="col">
  <p class="mut"><?= h(t('Exercici')) ?> <?= (int)any_actual() ?>.
   <?= h($m === 'tes'
       ? t('Moviments mensuals de les comptes de tresoreria (57), sense els traspassos entre elles, amb el saldo de l\'apertura i el saldo acumulat.')
       : t('Per mesos: Ingressos (grup 7), Compra (600-612), Personal (640-649), Despesses (620-639 i 650-699) i el Resultat.')) ?></p>
<?php if (veu_serie()): ?>  <fieldset class="caixeta fila"><label class="k"><input type="checkbox" name="totes" value="1"> <?= h(t('Sèrie')) ?>: <?= h(t('Total')) ?></label>
    <select name="serie"><option>A</option><option>B</option></select></fieldset><?php endif; ?>
<?php if ($m === 'exp'): ?>
  <label class="k"><input type="checkbox" id="percen" name="percen" value="1"> <?= h(t('Per Centre de Cost')) ?></label>
<?php endif; ?>
 </div>
<?php if ($m === 'exp'): ?>
 <div class="col" id="centres" hidden>
  <div class="rej grups"><table><thead><tr><th></th><th class="n"><?= h(t('Cod.')) ?></th><th><?= h(t('Centre Cost')) ?></th></tr></thead><tbody>
  <?php foreach (f_opciones('gcentro') as $k => $v) echo '<tr><td><input type="checkbox" name="cen[]" value="' . h((string)$k) . '"></td><td class="n">' . h((string)$k) . '</td><td>' . h($v) . '</td></tr>'; ?>
  </tbody></table></div>
 </div>
<?php endif; ?>
</div>
</form>
<?php if ($m === 'exp'): ?><script>document.getElementById('percen').addEventListener('change', function () { document.getElementById('centres').hidden = !this.checked; });</script><?php endif; ?>
<?php finestra_fi(); foot();
