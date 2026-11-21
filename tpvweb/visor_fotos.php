<?php
// Gestió › FOTOS VISOR (2.51, 21/11/2026): les fotos de publicitat que surten a la DRETA del visor de pantalla / tauleta
// (a l'esquerra, el tiquet com a la caixa). Són de cada botiga (data/visor/fotos/<clau>). Es reduen al navegador (màx. 1920 px, JPEG)
// abans de pujar-les, així no topen amb el límit de pujada del servidor i el visor les carrega de pressa.
require __DIR__ . '/inc/app.php'; require_login();
$bot = botiga_clau(); $dir = visor_fotos_dir($bot);
$nomOk = fn(string $n) => (bool)preg_match('/^[a-z0-9_-]{1,60}\.(jpe?g|png|webp)$/', $n);

if (isset($_GET['ver'])) {                                   // miniatura / foto, per a aquesta pàgina
    $n = (string)$_GET['ver'];
    if (!$nomOk($n) || !is_file("$dir/$n")) { http_response_code(404); exit; }
    header('Content-Type: ' . (str_ends_with($n, '.png') ? 'image/png' : (str_ends_with($n, '.webp') ? 'image/webp' : 'image/jpeg')));
    header('Cache-Control: private, max-age=3600'); readfile("$dir/$n"); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['treure'])) {                           // treure una foto
        $n = (string)$_POST['treure'];
        if ($nomOk($n) && is_file("$dir/$n")) { @unlink("$dir/$n"); registre_tpv('visor_foto_treure', $n); }
        header('Location: visor_fotos.php'); exit;
    }
    // pujar (una per petició, des del JavaScript): ja ve reduïda a JPEG
    $f = $_FILES['foto'] ?? null;
    if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) json_out(['error' => 'No ha llegado la foto.'], 400);
    if (count(visor_fotos($bot)) >= 40) json_out(['error' => 'Ya hay 40 fotos: quita alguna antes.'], 400);
    if ((int)$f['size'] > 6 * 1024 * 1024) json_out(['error' => 'La foto es demasiado grande.'], 400);
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$ext) json_out(['error' => 'No es una foto (JPG, PNG o WEBP).'], 400);
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', pathinfo((string)($_POST['nom'] ?? 'foto'), PATHINFO_FILENAME)) ?: 'foto')), '-') ?: 'foto';
    $base = substr($base, 0, 40); $n = "$base.$ext"; $i = 2;
    while (is_file("$dir/$n")) $n = $base . '-' . $i++ . ".$ext";
    if (!move_uploaded_file($f['tmp_name'], "$dir/$n")) json_out(['error' => 'No se ha podido guardar la foto.'], 500);
    registre_tpv('visor_foto_pujar', $n);
    json_out(['ok' => true, 'n' => $n]);
}
$fotos = visor_fotos($bot);
head('Fotos del visor', 'funciones.php', true, true);
?>
<style>
.vf{max-width:1100px;margin:8px auto;padding:0 10px}.vf h1{font-size:22px;margin:4px 0}
.vf .gr{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;margin:12px 0}
.vf .ft{background:#fff;border:1px solid #ccc;border-radius:6px;padding:6px;display:flex;flex-direction:column;gap:6px}
.vf .ft img{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:4px;background:#eee}
.vf .ft small{word-break:break-all;color:#666}
.vf .pujar{display:inline-flex;align-items:center;gap:8px;font-size:20px;padding:12px 20px;background:#8a5a1f;color:#fff;border-radius:6px;cursor:pointer}
.vf .pujar input{display:none}
</style>
<div class="vf">
<h1>🖼 Fotos del visor de cliente</h1>
<p class="mut">Salen a la <b>derecha</b> del visor (pantalla o tableta), una detrás de otra; a la izquierda, el ticket. Mientras se marca un artículo que tiene foto en su botón, sale la foto de ese artículo. Son de esta tienda.</p>
<p><label class="pujar">➕ Añadir fotos<input type="file" id="fi" accept="image/*" multiple></label> <span id="est"></span></p>
<div class="gr"><?php foreach ($fotos as $n): ?>
  <form method="post" class="ft" onsubmit="return confirm('¿Quitar esta foto del visor?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <img src="visor_fotos.php?ver=<?= h(rawurlencode($n)) ?>" alt="" loading="lazy"><small><?= h($n) ?></small>
    <button class="sec" name="treure" value="<?= h($n) ?>">🗑 Quitar</button></form>
<?php endforeach; ?></div>
<?php if (!$fotos) echo '<p class="mut">Aún no hay ninguna foto: mientras tanto, el visor enseña el nombre de la tienda.</p>'; ?>
<p><a href="gestio.php?tab=comun">⟵ Volver a Gestió</a></p>
</div>
<script>
const CSRF = <?= json_encode(csrf()) ?>;
// Es redueix cada foto aquí (màx. 1920 px, JPEG 85 %) i es puja d'una en una
function redueix(file) {
  return new Promise((ok, ko) => {
    const im = new Image(), u = URL.createObjectURL(file);
    im.onload = () => {
      const s = Math.min(1, 1920 / Math.max(im.naturalWidth, im.naturalHeight)), c = document.createElement('canvas');
      c.width = Math.round(im.naturalWidth * s); c.height = Math.round(im.naturalHeight * s);
      c.getContext('2d').drawImage(im, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
      c.toBlob(b => b ? ok(b) : ko(new Error('no se puede convertir')), 'image/jpeg', 0.85);
    };
    im.onerror = () => { URL.revokeObjectURL(u); ko(new Error('no es una foto')); };
    im.src = u;
  });
}
document.getElementById('fi').onchange = async e => {
  const fs = [...e.target.files], est = document.getElementById('est'); let n = 0, errs = [];
  for (const f of fs) {
    est.textContent = 'Subiendo ' + (n + 1) + ' de ' + fs.length + '…';
    try {
      const b = await redueix(f), fd = new FormData(); fd.append('csrf', CSRF); fd.append('nom', f.name); fd.append('foto', b, 'foto.jpg');
      const j = await (await fetch('visor_fotos.php', {method: 'POST', body: fd})).json(); if (!j.ok) errs.push(f.name + ': ' + (j.error || 'error'));
    } catch (x) { errs.push(f.name + ': ' + x.message); }
    n++;
  }
  if (errs.length) alert(errs.join('\n'));
  location.reload();
};
</script>
<?php foot();
