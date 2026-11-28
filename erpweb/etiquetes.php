<?php
// 2.186 (28/11/2026, l'usuari, captura de FACWIN): Producció › Imprimir Etiqueta. Com la de FACWIN: Etiqueta Venda / Etiqueta Traçabilitat,
// Etiqueta (format; en blanc = el de la fitxa de cada article), Article inicial i final, Còpies, Tarifa, Data Fabricació, Lot i Empresa.
// Icones: REPARTIMENT (encara no), Imprimir (va a la impressora d'«Etiquetes d'articles», Utilitats › Impressores), Vista prèvia i Sortir.
require __DIR__ . '/inc/app.php';
require_login();
$etiq = []; $tarifes = [];
try { $etiq = q("SELECT g_cod, g_des, g_dbf FROM gimpres WHERE COALESCE(g_eti, 0) = 1 OR UPPER(g_dbf) LIKE 'ETI%' ORDER BY g_des"); } catch (Throwable $e) { error_log('erpweb etiquetes: ' . $e->getMessage()); }
try { $tarifes = q('SELECT g_cod, g_des FROM artnomt ORDER BY g_cod'); } catch (Throwable $e) {}
$emp = (string)(ficha_empresa()['em_nom'] ?? '');
$titol = 'Imprimir Etiqueta';
head($titol);
finestra($titol, 'imprimir', [['txt', 'REPARTIMENT', null], ['imprimir', 'Imprimir', 'id:bEtImp'], ['cercar', 'Vista prèvia', 'id:bEtVeu'], ['exit', 'Sortir', 'href:inici.php']]);
?>
<style>
.feti{max-width:760px;font-size:14px}
.feti .fila{display:flex;gap:14px;align-items:center;margin:8px 0;flex-wrap:wrap}
.feti fieldset{border:1px solid #aaa;padding:6px 10px;margin:0}
.feti label.c{display:flex;align-items:center;gap:6px}
.feti .et{width:9em;color:#333}
.feti input[type=number]{width:7em}
.feti .art{color:#1d3f73;font-weight:600;min-height:1.2em}
.feti .err{color:#b3261e;font-weight:700}
</style>
<form class="feti" id="fEti" onsubmit="return false" autocomplete="off">
 <div class="fila">
  <fieldset><legend><?= h(t('Etiqueta Venda')) ?></legend>
   <label class="c" style="display:inline-flex"><input type="radio" name="tipus" value="V" checked> <?= h(t('Etiqueta Venda')) ?></label>
   <label class="c" style="display:inline-flex;margin-left:18px"><input type="radio" name="tipus" value="T"> <?= h(t('Etiqueta Traçabilitat')) ?></label></fieldset>
  <fieldset><label class="c"><?= h(t('Etiqueta')) ?> <select name="eti" style="min-width:16em"><option value=""><?= h(t('— la de la fitxa de l\'article —')) ?></option>
   <?php foreach ($etiq as $x) echo '<option value="' . (int)$x['g_cod'] . '">' . h(trim((string)$x['g_des'])) . ' · ' . h((string)$x['g_dbf']) . '</option>'; ?></select></label></fieldset>
 </div>
 <div class="fila"><span class="et"></span><b style="width:7em"><?= h(t('Inicial')) ?></b><b style="width:7em"><?= h(t('Final')) ?></b></div>
 <div class="fila"><span class="et"><?= h(t('Article')) ?></span><input type="number" name="ai" id="ai" min="1" required><input type="number" name="af" id="af" min="1"><span class="art" id="artNom"></span></div>
 <div class="fila"><span class="et"><?= h(t('Còpies')) ?></span><input type="number" name="cop" value="1" min="1" max="500">
  <label class="c" style="margin-left:40px"><?= h(t('Tarifa')) ?> <select name="tar"><?php foreach ($tarifes as $x) echo '<option value="' . (int)$x['g_cod'] . '">' . (int)$x['g_cod'] . ' · ' . h((string)$x['g_des']) . '</option>'; ?></select></label></div>
 <div class="fila"><span class="et"><?= h(t('Data Fabricació')) ?></span><input type="date" name="fab" value="<?= date('Y-m-d') ?>"></div>
 <div class="fila"><span class="et"><?= h(t('Lot')) ?></span><input type="text" name="lot" maxlength="40" style="width:14em"></div>
 <div class="fila"><span class="et"><?= h(t('Empresa')) ?></span><input type="text" name="emp" maxlength="60" style="width:30em" value="<?= h($emp) ?>"></div>
 <p class="err" id="etErr"></p>
 <p class="mut"><?= h(t('Imprimir: va a la impressora d\'«Etiquetes d\'articles» (Utilitats › Impressores). Vista prèvia: les etiquetes a la pantalla. Article final en blanc = només l\'inicial.')) ?></p>
</form>
<script>
(function () {
  var F = document.getElementById('fEti'), E = document.getElementById('etErr');
  function url(imp) {
    var d = new FormData(F), q = new URLSearchParams();
    d.forEach(function (v, k) { if (String(v).trim() !== '') q.append(k, v); });
    if (imp) q.append('imprimir', '1');
    return 'etiquetes_imp.php?' + q.toString();
  }
  function ok() { if (!F.ai.value) { E.textContent = <?= json_encode(t('Posa el codi de l\'article.'), JSON_UNESCAPED_UNICODE) ?>; F.ai.focus(); return false; } E.textContent = ''; return true; }
  document.getElementById('bEtImp').onclick = function () { if (ok()) window.open(url(true), '_blank'); };
  document.getElementById('bEtVeu').onclick = function () { if (ok()) window.open(url(false), '_blank', 'width=900,height=800'); };
  // el nom de l'article inicial (i, si el final és buit, el mateix)
  var tm; F.ai.addEventListener('input', function () { clearTimeout(tm); tm = setTimeout(function () {
    var c = F.ai.value.trim(); if (!c) { document.getElementById('artNom').textContent = ''; return; }
    fetch('api.php?f=articles&q=' + encodeURIComponent(c), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (l) {
      var a = (l || []).find(function (x) { return String(x.c) === c; }); document.getElementById('artNom').textContent = a ? (a.r || a.n || '') : '';
    }).catch(function () {});
  }, 300); });
  F.ai.focus();
})();
</script>
<?php finestra_fi(); foot();
