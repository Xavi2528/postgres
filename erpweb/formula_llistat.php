<?php
// Formulació (2.514, l'usuari, foto del menú de FACWIN). Una pantalla de filtres per a tres llistats; els fa formula_imp.php:
//   Imprimir (aquesta pàgina, LISTFOR.pas): les fórmules amb costos, o «Fórmula Base»: només les quantitats multiplicades per 4 números de masses.
//   Informació Article (formula_info.php): a quines fórmules surt cada article.   Estadística Fórmula (formula_est.php): fabricat de cada fórmula entre dates.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$m = in_array($MF ?? '', ['info', 'est'], true) ? $MF : 'for';
$titol = ['for' => 'Imprimir Fórmules', 'info' => 'Informació Article', 'est' => 'Estadística Fórmula'][$m];
$ii = fn(string $n, string $cerca, string $et, bool $foc = false) => '<fieldset class="caixeta"><legend>' . h(t($et)) . '</legend><label class="c"><span>' . h(t('Inicial')) . '</span><input name="' . $n . '_i" class="n" style="width:8ch" data-cerca="' . $cerca . '"' . ($foc ? ' autofocus' : '') . '></label><label class="c"><span>' . h(t('Final')) . '</span><input name="' . $n . '_f" class="n" style="width:8ch" data-cerca="' . $cerca . '"></label></fieldset>';
$radio = function (string $nom, string $etq, array $ops): string { $o = '<fieldset class="caixeta"><legend>' . h(t($etq)) . '</legend>'; $p = true; foreach ($ops as $k => $v) { $o .= '<label class="k"><input type="radio" name="' . $nom . '" value="' . h($k) . '"' . ($p ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; $p = false; } return $o . '</fieldset>'; };
head($titol);
finestra($titol, 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa produccio" onsubmit="return false" data-llistat="formula_imp.php">
<input type="hidden" name="m" value="<?= $m ?>">
<div class="rs prod"><div class="col">
<?php if ($m === 'est'): ?>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= date('Y-m-01') ?>" autofocus></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= date('Y-m-d') ?>"></label></fieldset>
<?php endif; ?>
<?= $m === 'info' ? $ii('art', 'articles', 'Article', true) : '' ?>
<?= $ii('for', 'formules', 'Fórmula', $m === 'for') ?>
<?= f_sel('gru', 'Grup', [], f_opciones('gart')) ?><?= f_sel('ob', 'Obrador', [], f_opciones('gform')) ?>
</div><div class="col">
<?php if ($m === 'for'): ?>
  <?= $radio('tipus', 'Tipus', ['cost' => 'Fórmula amb costos', 'base' => 'Fórmula Base (només quantitats)']) ?>
  <fieldset class="caixeta fila"><legend><?= h(t('Fórmula Base: quantes masses a cada columna')) ?></legend><?php for ($i = 1; $i <= 4; $i++) echo '<input name="x' . $i . '" class="n" inputmode="decimal" style="width:6ch" value="' . $i . '">'; ?></fieldset>
  <label class="k"><input type="checkbox" name="salt" value="1" checked> <?= h(t('Cada fórmula en un full')) ?></label>
<?php elseif ($m === 'info'): ?>
  <label class="k"><input type="checkbox" name="prod" value="1"> <?= h(t('Veure els productes que es fan amb cada fórmula')) ?></label>
  <p class="mut"><?= h(t('Sense article: tots els que surten en alguna fórmula.')) ?></p>
<?php else: ?>
  <?= $radio('tipus', 'Tipus', ['for' => 'Per fórmula', 'art' => 'Per fórmula, amb els articles', 'mat' => 'Matèries gastades']) ?>
  <?= series_caixes() ?>
  <p class="mut" style="max-width:50ch"><?= h(t('Surt de les quantitats dels albarans de venda. Quilos = quantitat × «Pes art. fórmula» de la fitxa de l\'article.')) ?></p>
<?php endif; ?>
</div></div>
</form>
<?php finestra_fi(); foot();
