<?php
// 2.219 (l'usuari): «se ha de hacer el libro registro de jornada». Filtres del Llibre registre de jornada (registre diari de jornada:
// per treballador i mes, l'hora d'entrada i de sortida de cada dia, les hores, i les signatures de l'empresa i del treballador).
// Les dades: els fitxatges de les botigues (t60pres), els de l'Obrador/Oficina (jornadap) i la jornada entrada a mà amb concepte (jornada / gjornada).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$titol = 'Llibre registre de jornada';
head($titol);
finestra($titol, 'llistat', [['imprimir', 'Impressora', 'id:bimp'], ['pantalla', 'Pantalla', 'id:bpant'], ['sortir', 'Sortir', 'href:treballadors.php']]);   // 2.220: s'obre des de Treballadors i hi torna
$trebs = []; try { foreach (q('SELECT g_cod, g_des, g_baja FROM trabajo ORDER BY g_des, g_cod') as $r) $trebs[(int)$r['g_cod']] = trim((string)$r['g_des']) . (!empty($r['g_baja']) && (string)$r['g_baja'] <= date('Y-m-d') ? ' (' . t('baixa') . ')' : ''); } catch (Throwable $e) {}
?>
<form id="fitxa" class="fitxa" onsubmit="return false" data-llistat="registre_jornada_imp.php">
<div class="rs"><div class="col">
  <fieldset class="caixeta"><legend><?= h(t('Període')) ?></legend>
    <label class="c"><span><?= h(t('Des de')) ?></span><input type="date" name="des" value="<?= date('Y-m-01') ?>" autofocus></label>
    <label class="c"><span><?= h(t('Fins a')) ?></span><input type="date" name="fin" value="<?= date('Y-m-t') ?>"></label>
    <div class="fila" style="margin-top:4px">
     <button type="button" class="sec" data-mes="-1"><?= h(t('Mes anterior')) ?></button><button type="button" class="sec" data-mes="0"><?= h(t('Aquest mes')) ?></button></div></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Treballador')) ?></legend>
    <label class="c"><span><?= h(t('Treballador')) ?></span><select name="treb"><option value=""><?= h(t('Tots')) ?></option>
    <?php foreach ($trebs as $c => $n) echo '<option value="' . $c . '">' . $c . ' · ' . h($n) . '</option>'; ?></select></label>
    <label class="k"><input type="checkbox" name="actius" value="1" checked> <?= h(t('Només els que no són de baixa')) ?></label>
    <label class="k"><input type="checkbox" name="buits" value="1"> <?= h(t('També els que no tenen cap jornada al període')) ?></label></fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Llistat')) ?></legend>
    <label class="k"><input type="checkbox" name="dies" value="1" checked> <?= h(t('Tots els dies del període (també els que no ha treballat)')) ?></label>
    <label class="k"><input type="checkbox" name="salt" value="1" checked> <?= h(t('Un full per treballador')) ?></label></fieldset>
  <p class="mut"><?= h(t('Surten els fitxatges de les botigues (Presència de la Caixa), els de l\'Obrador i l\'Oficina, i la jornada entrada a mà amb el seu concepte (vacances, festa...). Cada full porta el total d\'hores i el lloc per signar l\'empresa i el treballador. S\'ha de guardar 4 anys.')) ?></p>
</div></div>
</form>
<script>
document.querySelectorAll('[data-mes]').forEach(function (b) { b.addEventListener('click', function () {
  var a = new Date(), d = new Date(a.getFullYear(), a.getMonth() + (+b.dataset.mes), 1), f = new Date(d.getFullYear(), d.getMonth() + 1, 0);
  var s = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
  document.querySelector('[name="des"]').value = s(d); document.querySelector('[name="fin"]').value = s(f); }); });
</script>
<?php finestra_fi(); foot();
