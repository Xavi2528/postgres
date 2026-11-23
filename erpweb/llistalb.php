<?php
// Llistat Albarans (com FACWIN, ListAlb): filtres i llistat General / Total per client / Detallat per client.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$avui = date('Y-m-d'); $ini = date('Y-m-01');
$doc = in_array($_GET['doc'] ?? '', ['fac', 'albc', 'com'], true) ? $_GET['doc'] : 'alb'; $fac = $doc === 'fac'; $compra = in_array($doc, ['albc', 'com'], true);
$titol = ['alb' => 'Llistat Albarans', 'fac' => 'Llistat Factures', 'albc' => 'Llistat Albarans de Compra', 'com' => 'Llistat Comandes'][$doc];   // Llistat Factures = el mateix sobre les factures (com FACWIN)
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa llistalb" onsubmit="return false" data-llistat="llistalb_imp.php">
<input type="hidden" name="doc" value="<?= $doc ?>">
<div class="rs">
 <div class="col">
<?php if (veu_serie()): ?>  <fieldset class="caixeta fila"><legend><?= h(t('Sèrie')) ?></legend><?php // (l'usuari, 2.24) UNA o VÀRIES sèries; cap de marcada (o Totes) = totes ?>
    <label class="k"><input type="checkbox" name="totes" value="1" id="serTotes"> <?= h(t('Totes')) ?></label>
    <?php foreach (f_opciones('gserie', 'g_cod', 'g_des') as $k => $v) echo '<label class="k"><input type="checkbox" name="series[]" value="' . h((string)$k) . '" class="serX"> ' . h($k . ' - ' . $v) . '</label>'; ?></fieldset>
  <script>(function () { var t = document.getElementById('serTotes'), xs = document.querySelectorAll('.serX');   // Totes ⇄ les sèries
    t.addEventListener('change', function () { if (t.checked) xs.forEach(function (x) { x.checked = false; }); });
    xs.forEach(function (x) { x.addEventListener('change', function () { if (x.checked) t.checked = false; }); }); })();</script><?php endif; ?>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= $ini ?>" autofocus></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Ordenat')) ?></legend>
    <?php foreach (['data' => 'Data', 'num' => 'Número', 'codi' => 'Codi', 'alfa' => 'Alfabètic'] as $k => $v) echo '<label class="k"><input type="radio" name="ord" value="' . $k . '"' . ($k === 'data' ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus LListat')) ?></legend>
    <label class="k"><input type="radio" name="tip" value="gen" checked> <?= h(t('General')) ?></label><label class="k"><input type="radio" name="tip" value="tot"> <?= h(t('Total')) ?></label>
    <label class="k"><input type="radio" name="tip" value="det"> <?= h(t('Detallat')) ?></label><label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?></label></fieldset>
  <div class="fila">
    <fieldset class="caixeta"><legend><?= h(t($compra ? 'Proveïdor' : 'Client')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="cli_i" class="n" style="width:8ch" data-cerca="<?= $compra ? 'proveidors' : 'clients' ?>"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="cli_f" class="n" style="width:8ch" data-cerca="<?= $compra ? 'proveidors' : 'clients' ?>"></label></fieldset>
    <fieldset class="caixeta"><legend><?= h(t('Document')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input name="num_i" class="n" style="width:8ch"></label><label class="c"><span><?= h(t('Final')) ?></span><input name="num_f" class="n" style="width:8ch"></label></fieldset>
  </div>
  <?php if (!$compra): ?><fieldset class="caixeta fila"><legend><?= h(t('Viatge')) ?></legend><?php for ($i = 1; $i <= 9; $i++) echo '<label class="k"><input type="checkbox" name="via[]" value="' . $i . '"> ' . $i . '</label>'; ?></fieldset><?php endif; ?>
 </div>
 <?php if (!$compra): ?><div class="col">
  <div class="rej grups"><table><thead><tr><th></th><th class="n"><?= h(t('Cod.')) ?></th><th><?= h(t('Grup Client')) ?></th></tr></thead><tbody>
  <?php foreach (f_opciones('gclien') as $k => $v) echo '<tr><td><input type="checkbox" name="gcli[]" value="' . h((string)$k) . '"></td><td class="n">' . h((string)$k) . '</td><td>' . h($v) . '</td></tr>'; ?>
  </tbody></table></div>
  <p class="mut"><?= h(t('Sense cap grup marcat: tots els clients.')) ?></p>
 </div><?php endif; ?>
</div>
</form>
<?php finestra_fi(); foot();
