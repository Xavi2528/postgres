<?php
// Formats d'impressió de FACWIN (.QR2): es pugen de C:\facwin i C:\facwin\etiquetas a una carpeta privada del servidor.
// La llista diu quins impresos (taula d'impresos de FACWIN) ja tenen el seu format i permet provar-los amb l'últim albarà.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/qr2.php';
require_login();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {           // pujada d'un fitxer (fetch del navegador)
    csrf_check();
    $u = $_FILES['f'] ?? null;
    if (!$u || ($u['error'] ?? 1) !== UPLOAD_ERR_OK) json_out(['error' => t('No s\'ha pogut pujar el fitxer.')]);
    $nom = basename(str_replace('\\', '/', (string)$u['name']));
    if (!preg_match('/^[\p{L}\p{N} ._()%,+\-]{1,120}\.qr2$/iu', $nom)) json_out(['error' => t('Nom de fitxer no vàlid.')]);
    if ($u['size'] > 8 * 1024 * 1024) json_out(['error' => t('El fitxer és massa gran.')]);
    $ini = ltrim((string)file_get_contents($u['tmp_name'], false, null, 0, 64), "\xEF\xBB\xBF \r\n\t");
    if (stripos($ini, 'object') !== 0) json_out(['error' => t('No és un format de FACWIN (.QR2).')]);
    $dir = qr2_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) json_out(['error' => t('No es pot crear la carpeta dels formats al servidor.')], 500);
    $ja = qr2_fitxer($nom);
    if ($ja && hash_file('sha256', $ja) === hash_file('sha256', $u['tmp_name'])) json_out(['ok' => 1, 'estat' => 'igual']);
    if ($ja && basename($ja) !== $nom) @unlink($ja);
    if (!move_uploaded_file($u['tmp_name'], $dir . '/' . $nom)) json_out(['error' => t('No s\'ha pogut desar el fitxer al servidor.')], 500);
    json_out(['ok' => 1, 'estat' => $ja ? 'substituit' : 'nou']);
}

$ultim = q1('SELECT alb_clave k FROM albcab WHERE `any` = ? ORDER BY alb_fec DESC, alb_num DESC LIMIT 1', [any_actual()]);
$impresos = q('SELECT g_cod, g_des, g_dbf, g_alb, g_fac, g_eti FROM gimpres ORDER BY g_cod');
$n = is_dir(qr2_dir()) ? count(array_filter((array)scandir(qr2_dir()), fn($f) => preg_match('/\.qr2$/i', (string)$f))) : 0;
head("Formats d'impressió");
finestra("Formats d'impressió", 'imprimir', [['sortir', 'Sortir', 'href:inici.php']]);
?>
<div class="pujar">
  <p><?= h(t('Tria les carpetes de FACWIN on hi ha els formats .QR2:')) ?> <code>C:\facwin</code> <?= h(t('i')) ?> <code>C:\facwin\etiquetas</code>. <?= h(t('Al servidor ja n\'hi ha')) ?> <b><?= $n ?></b>.</p>
  <div class="fila">
    <label class="btn sec"><input type="file" id="pcarpeta" webkitdirectory multiple hidden><?= h(t('Triar carpeta...')) ?></label>
    <label class="btn sec"><input type="file" id="pfitxers" accept=".qr2,.QR2" multiple hidden><?= h(t('Triar fitxers...')) ?></label>
  </div>
  <div id="pestat" class="pestat" hidden><progress id="pbarra" max="1" value="0"></progress><span id="ptext"></span></div>
  <ul id="perrors" class="perrors"></ul>
  <h3><?= h(t('Impresos de FACWIN')) ?></h3>
  <div class="rej"><table><thead><tr><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th><th><?= h(t('Format')) ?></th><th><?= h(t('Al servidor')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($impresos as $g): $hi = qr2_fitxer((string)$g['g_dbf']); ?>
    <tr><td class="n"><?= (int)$g['g_cod'] ?></td><td><?= h($g['g_des']) ?></td><td><?= h(basename(str_replace('\\', '/', (string)$g['g_dbf']))) ?></td>
      <td><?= $hi ? '✔' : '<span class="err">' . h(t('falta')) . '</span>' ?></td>
      <td><?php if ($hi && $ultim && $g['g_alb']): ?><a href="#" data-pdf="albara_imp.php?k=<?= h(rawurlencode($ultim['k'])) ?>&amp;f=<?= h(rawurlencode(basename(str_replace('\\', '/', (string)$g['g_dbf'])))) ?>" data-titol="<?= h($g['g_des']) ?>"><?= h(t('Provar')) ?></a><?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<script>
(function () {
  var csrf = <?= json_encode(csrf()) ?>;
  function pujar(llista) {
    var fs = Array.from(llista).filter(function (f) { return /\.qr2$/i.test(f.name); }), i = 0, c = { nou: 0, igual: 0, substituit: 0, err: 0 };
    var est = document.getElementById('pestat'), barra = document.getElementById('pbarra'), text = document.getElementById('ptext'), errs = document.getElementById('perrors');
    est.hidden = false; errs.innerHTML = ''; barra.max = Math.max(1, fs.length); barra.value = 0;
    function seg() {
      text.textContent = i + ' / ' + fs.length + ' · ' + c.nou + ' + ' + c.substituit + ' · = ' + c.igual + ' · ✗ ' + c.err;
      if (i >= fs.length) { if (fs.length) setTimeout(function () { location.reload(); }, 800); return; }
      var f = fs[i++], fd = new FormData(); fd.append('csrf', csrf); fd.append('f', f, f.name);
      fetch('formats.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
        .then(function (d) { if (d.ok) c[d.estat]++; else { c.err++; var li = document.createElement('li'); li.textContent = f.name + ': ' + d.error; errs.appendChild(li); } })
        .catch(function (e) { c.err++; }).then(function () { barra.value = i; seg(); });
    }
    seg();
  }
  document.getElementById('pcarpeta').addEventListener('change', function () { pujar(this.files); this.value = ''; });
  document.getElementById('pfitxers').addEventListener('change', function () { pujar(this.files); this.value = ''; });
})();
</script>
<?php finestra_fi(); foot();
