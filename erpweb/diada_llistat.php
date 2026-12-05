<?php
// LLISTAT ARTICLES DE LA DIADA per fabricar (ERP 2.430, 05/12/2026). L'usuari: «falta fer un llistat d'articles de la diada, per poder
// fabricar i sumar els productes que posem als articles del grup». Es tria la diada / oferta (article mare amb Control de quantitat) i surten
// els seus articles (Compost Caixa) amb el que hi ha encarregat per botiga i dia de recollida, els albarans de clients i el total; a sota,
// el total del grup (quantitat × el que compta cada article). El llistat el fa diada_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/encarrecs.php';   // botigues_enc()
require __DIR__ . '/inc/artcontrol.php';
require_login();
$ds = [];
try {
    actl_taules();
    $ds = q("SELECT c.art_cod, c.tipus, LEAST(c.fec1, COALESCE(c.rec1, c.fec1)) f1, GREATEST(COALESCE(c.fec2, c.fec1), COALESCE(c.rec2, c.fec2, c.fec1)) f2, a.art_des
             FROM art_control c LEFT JOIN articles a ON a.art_cod = c.art_cod WHERE c.tipus IN ('D', 'O') ORDER BY (COALESCE(c.fec2, '9999-12-31') >= CURDATE()) DESC, c.fec1 DESC, c.art_cod");
} catch (Throwable $e) { error_log('erpweb diada_llistat: ' . $e->getMessage()); }
$sel = (int)($_GET['art'] ?? ($ds[0]['art_cod'] ?? 0));
$bots = botigues_enc();
head('Llistat Articles Diada');
finestra('Llistat Articles Diada', 'llistat', llistat_botons());
?>
<form id="fitxa" class="fitxa" onsubmit="return false" data-llistat="diada_imp.php">
<div class="rs">
 <div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Diada / Oferta')) ?></legend>
   <select name="art" id="dlart" style="font-size:15px;min-width:360px" autofocus>
    <?php foreach ($ds as $d) echo '<option value="' . (int)$d['art_cod'] . '" data-f1="' . h((string)$d['f1']) . '" data-f2="' . h((string)$d['f2']) . '"' . ((int)$d['art_cod'] === $sel ? ' selected' : '') . '>'
        . h($d['art_cod'] . ' · ' . trim((string)$d['art_des']) . ' (' . ($d['tipus'] === 'D' ? t('Diada') : t('Oferta')) . ' ' . date('d/m/Y', strtotime((string)$d['f1'])) . ' – ' . date('d/m/Y', strtotime((string)$d['f2'])) . ')') . '</option>';
    if (!$ds) echo '<option value="">' . h(t('Cap article amb marca Diada o Oferta')) . '</option>'; ?>
   </select></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Dia de recollida')) ?></legend><label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" id="dldes"></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" id="dlfin"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Botigues')) ?> <small class="mut">(<?= h(t('cap marcada = totes')) ?>)</small></legend>
   <?php foreach ($bots as $k => $n) echo '<label class="k"><input type="checkbox" name="bot[]" value="' . $k . '"> ' . h($k . ' · ' . $n) . '</label> '; ?></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Opcions')) ?></legend>
   <label class="k"><input type="radio" name="per" value="dia" checked> 📅 <?= h(t('Per dia')) ?></label><label class="k"><input type="radio" name="per" value="tot"> Σ <?= h(t('Tot junt')) ?></label>
   <label class="k"><input type="checkbox" name="alb" value="1" checked> <?= h(t('Sumar albarans de clients')) ?></label>
   <label class="k"><input type="checkbox" name="pen" value="1"> <?= h(t('Només encàrrecs no recollits')) ?></label></fieldset>
 </div>
</div>
</form>
<script>
(function () {
  var s = document.getElementById('dlart');
  function dates() { var o = s.options[s.selectedIndex]; if (!o || !o.dataset.f1) return; document.getElementById('dldes').value = o.dataset.f1; document.getElementById('dlfin').value = o.dataset.f2; }
  s.addEventListener('change', dates); dates();
})();
</script>
<?php finestra_fi(); foot();
