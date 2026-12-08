<?php
// 2.627: RESUM PER AL GESTOR (societat holding): Impost de Societats (200), pagaments a compte (202), operacions amb el grup (232) i retencions fetes (123).
// Orientatiu: no s'envia res a Hisenda. El llistat el fa holding_fiscal_imp.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/holding.php';
require_login();
ho_entra('llibreiva.php');
head('Resum per al gestor');
finestra('Resum per al gestor', 'major', array_merge([['inf', 'INF', 'id:hoinfb']], llistat_botons()));
?>
<div id="hoinf" hidden style="background:#fffbe6;border:1px solid #e0c96a;padding:8px 12px;border-radius:4px;margin:6px 0;color:#000"><ul>
 <li><?= h(t('Surt de la comptabilitat de l\'exercici i de les Operacions del grup. No s\'envia res a Hisenda: és per donar-ho al gestor.')) ?></li>
 <li><?= h(t('No hi són els ajustos que no són a la comptabilitat: pèrdues d\'anys anteriors, despeses no deduïbles, deduccions.')) ?></li>
 <li><?= h(t('El tipus d\'impost i el sistema del 202 els ha de dir el gestor.')) ?></li></ul></div>
<form id="fitxa" class="fitxa comptes" onsubmit="return false" data-llistat="holding_fiscal_imp.php"><div class="rs"><div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Exercici')) ?> <?= any_actual() ?></legend>
   <label class="c" style="grid-template-columns:1fr auto"><span><?= h(t('Tipus de l\'impost')) ?> %</span><input name="tipus" class="n" inputmode="decimal" style="width:7ch" value="25" autofocus></label>
   <label class="c" style="grid-template-columns:1fr auto"><span><?= h(t('Quota de l\'últim model 200 (casella 599)')) ?></span><input name="quota" class="n" inputmode="decimal" style="width:14ch"></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Què surt')) ?></legend><?php foreach (['200' => 'Impost de Societats (200)', '202' => 'Pagaments a compte (202)', '232' => 'Operacions amb el grup (232)', '123' => 'Retencions fetes (123)'] as $k => $tx) echo '<label class="k"><input type="checkbox" name="q[]" value="' . $k . '" checked> ' . h(t($tx)) . '</label>'; ?></fieldset>
</div></div></form>
<script>document.getElementById('hoinfb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('hoinf'); p.hidden = !p.hidden; };</script>
<?php finestra_fi(); foot();
