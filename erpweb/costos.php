<?php
// Llistat Costos i Resum Costos (com FACWIN, Fabricacio modes 2 i 3): vendes, devolucions, import i cost de cada article
// (Llistat) o de cada client / grup d'article (Resum). El llistat el fa costos_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$res = ($_GET['m'] ?? '') === 'res'; $titol = $res ? 'Resum Costos' : 'Llistat Costos';
$avui = date('Y-m-d');
$ii = fn($n, $w = 8, $cerca = '') => '<label class="c"><span>' . h(t('Inicial')) . '</span><input name="' . $n . '_i" class="n" style="width:' . $w . 'ch"' . ($cerca ? ' data-cerca="' . $cerca . '"' : '') . '></label>'
    . '<label class="c"><span>' . h(t('Final')) . '</span><input name="' . $n . '_f" class="n" style="width:' . $w . 'ch"' . ($cerca ? ' data-cerca="' . $cerca . '"' : '') . '></label>';
$sel = function (string $nom, string $etq, array $ops) { $h = '<label class="c"><span>' . h(t($etq)) . '</span><select name="' . $nom . '"><option value=""></option>';
    foreach ($ops as $k => $v) $h .= '<option value="' . h((string)$k) . '">' . h($v) . '</option>'; return $h . '</select></label>'; };
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa costos" onsubmit="return false" data-llistat="costos_imp.php">
<input type="hidden" name="m" value="<?= $res ? 'res' : 'll' ?>">
<div class="rs">
 <div class="col">
  <fieldset class="caixeta fila"><label class="k"><input type="radio" name="doc" value="alb" checked> <?= h(t('Albarà')) ?></label><label class="k"><input type="radio" name="doc" value="fac"> <?= h(t('Factura')) ?></label></fieldset>
<?php if (veu_serie()): ?>  <fieldset class="caixeta fila"><label class="k"><input type="checkbox" name="totes" value="1" checked> <?= h(t('Sèrie')) ?>: <?= h(t('Totes')) ?></label>
    <select name="serie"><?php foreach (f_opciones('gserie', 'g_cod', 'g_des') as $k => $v) echo '<option value="' . h((string)$k) . '">' . h($k . ' - ' . $v) . '</option>'; ?></select></fieldset><?php endif; ?>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= date('Y-m-01') ?>" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= $avui ?>"></label></fieldset>
  <div class="fila">
    <fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend><?= $ii('cli', 8, 'clients') ?></fieldset>
    <fieldset class="caixeta"><legend><?= h(t('Article')) ?></legend><?= $ii('art', 8, 'articles') ?></fieldset>
    <fieldset class="caixeta"><legend><?= h(t('Viatge')) ?></legend><?= $ii('via', 4) ?></fieldset>
  </div>
 </div>
 <div class="col">
  <?= $sel('prod', 'Grup Producció', f_opciones('gprod')) ?><?= $sel('ruta', 'Ruta', f_opciones('gruta')) ?><?= $sel('veh', 'Vehicle', f_opciones('vehiculo', 'g_mat')) ?><?= $sel('gven', 'Grup Client', f_opciones('gcliven')) ?>
  <label class="k"><input type="checkbox" name="grup" value="1"> <?= h(t('Per Grup Article')) ?></label>
  <?php if (!$res): ?><label class="k"><input type="checkbox" name="salt" value="1"> <?= h(t('Salt de Pàgina')) ?> (<?= h(t('per client')) ?>)</label><?php endif; ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Ordenar')) ?></legend>
    <?php foreach (['codi' => 'Codi', 'alfa' => 'Alfabètic', 'quant' => 'Quantitat', 'imp' => 'Import'] as $k => $v) echo '<label class="k"><input type="radio" name="ord" value="' . $k . '"' . ($k === 'codi' ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?></fieldset>
  <p class="mut"><?= h($res ? t('Una línia per client (o per grup d\'article si es marca).') : t('Per article; si poses un rang de clients, per client i article.')) ?></p>
 </div>
</div>
</form>
<?php finestra_fi(); foot();
