<?php
// Pujar PDF de documents de cop (la carpeta PDF de FACWIN, p. ex. C:\gestio forn\usuaris\pdf2026) a la carpeta privada del servidor.
// Tries la carpeta (o els fitxers) i el navegador els va pujant d'un en un. Els que ja hi són iguals se salten.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/pdf.php';
require_login();

$anys = []; try { $anys = anys_empresa(empresa_actual()); } catch (Throwable $e) {}
if (!in_array(any_actual(), $anys, true)) array_unshift($anys, any_actual());

// Pujada d'un fitxer (fetch del navegador): respon JSON
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $any = (int)($_POST['any'] ?? 0);
    if (!in_array($any, $anys, true)) json_out(['error' => t('Exercici no vàlid.')], 400);
    $u = $_FILES['pdf'] ?? null;
    if (!$u || ($u['error'] ?? 1) !== UPLOAD_ERR_OK) json_out(['error' => ($u['error'] ?? 0) === UPLOAD_ERR_INI_SIZE ? t('El fitxer és massa gran (màxim 25 MB).') : t('No s\'ha pogut pujar el fitxer.')]);
    $nom = basename(str_replace('\\', '/', (string)$u['name']));
    if (!preg_match('/^[\p{L}\p{N} ._()\-]{1,120}\.pdf$/iu', $nom)) json_out(['error' => t('Nom de fitxer no vàlid.')]);
    if ($u['size'] > 25 * 1024 * 1024) json_out(['error' => t('El fitxer és massa gran (màxim 25 MB).')]);
    if (file_get_contents($u['tmp_name'], false, null, 0, 5) !== '%PDF-') json_out(['error' => t('El fitxer no és un PDF.')]);
    $dir = pdf_dir($any);
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) json_out(['error' => t('No es pot crear la carpeta dels PDF al servidor.')], 500);
    $ja = pdf_trobar($dir, [$nom]);
    if ($ja && filesize($ja) === (int)$u['size'] && hash_file('sha256', $ja) === hash_file('sha256', $u['tmp_name'])) json_out(['ok' => 1, 'estat' => 'igual']);
    if ($ja && basename($ja) !== $nom) @unlink($ja);       // mateix nom amb altres majúscules: es queda el nou
    if (!move_uploaded_file($u['tmp_name'], $dir . '/' . $nom)) json_out(['error' => t('No s\'ha pogut desar el PDF al servidor.')], 500);
    json_out(['ok' => 1, 'estat' => $ja ? 'substituit' : 'nou']);
}

$quants = [];
foreach ($anys as $a) { $d = pdf_dir($a); $quants[$a] = is_dir($d) ? count(glob($d . '/*.{pdf,PDF,Pdf}', GLOB_BRACE) ?: []) : 0; }

head('Pujar PDF de documents');
finestra('Pujar PDF de documents', 'obrir', [['sortir', 'Sortir', 'href:inici.php']]);
?>
<div class="pujar">
  <p><?= h(t('Tria la carpeta PDF de FACWIN (la que diu la fitxa de l\'Empresa, per exemple')) ?> <code>C:\gestio forn\usuaris\pdf<?= any_actual() ?></code>) <?= h(t('i l\'exercici. Es pujaran tots els PDF; els que ja hi són iguals se salten.')) ?></p>
  <div class="fila">
    <label class="c"><span><?= h(t('Exercici')) ?></span><select id="pany"><?php foreach ($anys as $a) echo '<option value="' . $a . '"' . ($a === any_actual() ? ' selected' : '') . '>' . $a . ' (' . $quants[$a] . ' PDF)</option>'; ?></select></label>
    <label class="btn sec"><input type="file" id="pcarpeta" webkitdirectory multiple hidden><?= h(t('Triar carpeta...')) ?></label>
    <label class="btn sec"><input type="file" id="pfitxers" accept=".pdf,application/pdf" multiple hidden><?= h(t('Triar fitxers...')) ?></label>
    <button type="button" id="pparar" hidden><?= h(t('Aturar')) ?></button>
  </div>
  <div id="pestat" class="pestat" hidden><progress id="pbarra" max="1" value="0"></progress><span id="ptext"></span></div>
  <ul id="perrors" class="perrors"></ul>
</div>
<script>
(function () {
  var csrf = <?= json_encode(csrf()) ?>, T = <?= json_encode(['puja' => t('Pujant'), 'de' => t('de'), 'nous' => t('nous'), 'igual' => t('ja hi eren'), 'subs' => t('substituïts'), 'err' => t('amb error'), 'fet' => t('Acabat.'), 'cap' => t('No hi ha cap PDF a la carpeta triada.'), 'aturat' => t('Aturat.')], JSON_UNESCAPED_UNICODE) ?>;
  var parar = false, bP = document.getElementById('pparar');
  function pujar(llista) {
    var fs = Array.from(llista).filter(function (f) { return /\.pdf$/i.test(f.name); });
    var est = document.getElementById('pestat'), barra = document.getElementById('pbarra'), text = document.getElementById('ptext'), errs = document.getElementById('perrors');
    errs.innerHTML = ''; est.hidden = false;
    if (!fs.length) { text.textContent = T.cap; return; }
    var any = document.getElementById('pany').value, i = 0, c = { nou: 0, igual: 0, substituit: 0, err: 0 };
    barra.max = fs.length; barra.value = 0; parar = false; bP.hidden = false;
    function resum(fi) { text.textContent = (fi ? (parar ? T.aturat : T.fet) + ' ' : T.puja + ' ' + i + ' ' + T.de + ' ' + fs.length + ' · ') + c.nou + ' ' + T.nous + ', ' + c.igual + ' ' + T.igual + ', ' + c.substituit + ' ' + T.subs + ', ' + c.err + ' ' + T.err; }
    function seg() {
      if (parar || i >= fs.length) { resum(true); bP.hidden = true; return; }
      var f = fs[i++], fd = new FormData(); fd.append('csrf', csrf); fd.append('any', any); fd.append('pdf', f, f.name);
      resum(false);
      fetch('pdfs.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { if (r.status === 401 || r.redirected) throw new Error('sessió'); return r.json(); })
        .then(function (d) { if (d.ok) c[d.estat] = (c[d.estat] || 0) + 1; else { c.err++; var li = document.createElement('li'); li.textContent = f.name + ': ' + (d.error || ''); errs.appendChild(li); } })
        .catch(function (e) { c.err++; var li = document.createElement('li'); li.textContent = f.name + ': ' + e.message; errs.appendChild(li); })
        .then(function () { barra.value = i; seg(); });
    }
    seg();
  }
  document.getElementById('pcarpeta').addEventListener('change', function () { pujar(this.files); this.value = ''; });
  document.getElementById('pfitxers').addEventListener('change', function () { pujar(this.files); this.value = ''; });
  bP.addEventListener('click', function () { parar = true; });
})();
</script>
<?php finestra_fi(); foot();
