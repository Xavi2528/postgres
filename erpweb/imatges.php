<?php
// 2.183 (28/11/2026, l'usuari: «tenemos imágenes para colocar en los botones» + «tendría que ser un botón: colocar imágenes de este directorio»):
// Utilitats › Imatges dels botons. Les imatges de la caixa i de Configuració Pantalla són a tpvweb/assets/bmp/<nom en minúscules>.png
// (com img() de la caixa). Aquí: pujar una CARPETA sencera o unes quantes imatges (el navegador les passa a PNG: BMP, JPG, GIF, WEBP...),
// galeria amb cercador, canviar el nom i esborrar. Amb ?triar=1 (dins de la fitxa del botó) un clic tria la imatge i la torna a la pantalla.
// Nota: cada web (fleca360.com, cangirabent.es, seva) té la seva carpeta; les 469 de C:\tpvwin\BMP ja venen amb el programa (GitHub).
require __DIR__ . '/inc/app.php';
require_login();
$DIR = dirname(__DIR__) . '/tpvweb/assets/bmp';
$triar = !empty($_GET['triar']);
/** El nom com el busca la caixa: sense carpeta ni extensió, NFC, minúscules; només lletres, xifres, espai, - _ . (com a molt 46). */
function img_nom(string $s): string {
    $s = basename(str_replace('\\', '/', $s)); $s = preg_replace('/\.(bmp|png|jpe?g|gif|webp|ico)$/i', '', $s);
    if (class_exists('Normalizer')) $s = (string)Normalizer::normalize($s, Normalizer::FORM_C);
    $s = mb_strtolower(trim($s)); $s = preg_replace('/[^\p{L}\p{N} _.\-]+/u', '', $s);
    return mb_substr(trim($s, ' .'), 0, 46);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if (!is_dir($DIR) && !@mkdir($DIR, 0755, true)) throw new RuntimeException(t('No s\'ha pogut crear la carpeta de les imatges.'));
        $a = (string)($_POST['a'] ?? '');
        if ($a === 'pujar') {
            $nom = img_nom((string)($_POST['nom'] ?? '')); if ($nom === '') throw new RuntimeException(t('Nom no vàlid.'));
            $fl = $_FILES['img'] ?? null;
            if (!$fl || ($fl['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$fl['tmp_name'])) throw new RuntimeException(t('No ha arribat la imatge.'));
            if ((int)$fl['size'] > 4 * 1024 * 1024) throw new RuntimeException(t('La imatge és massa gran.'));
            if ((@getimagesize((string)$fl['tmp_name'])['mime'] ?? '') !== 'image/png') throw new RuntimeException(t('No és una imatge.'));
            $desti = "$DIR/$nom.png";
            if (is_file($desti) && empty($_POST['sobre'])) json_out(['ok' => 1, 'nom' => $nom, 'saltada' => 1]);
            if (!move_uploaded_file((string)$fl['tmp_name'], $desti)) throw new RuntimeException(t('No s\'ha pogut desar la imatge.'));
            @chmod($desti, 0644);
            json_out(['ok' => 1, 'nom' => $nom]);
        }
        if ($a === 'esb') {
            $nom = img_nom((string)($_POST['nom'] ?? '')); if ($nom === '' || !is_file("$DIR/$nom.png")) throw new RuntimeException(t('Aquesta imatge no hi és.'));
            @unlink("$DIR/$nom.png"); registre('imatge_esborrar', $nom); json_out(['ok' => 1]);
        }
        if ($a === 'nom') {
            $de = img_nom((string)($_POST['de'] ?? '')); $a2 = img_nom((string)($_POST['nom'] ?? ''));
            if ($de === '' || !is_file("$DIR/$de.png")) throw new RuntimeException(t('Aquesta imatge no hi és.'));
            if ($a2 === '') throw new RuntimeException(t('Nom no vàlid.'));
            if ($a2 !== $de && is_file("$DIR/$a2.png")) throw new RuntimeException(t('Ja hi ha una imatge amb aquest nom.'));
            if (!@rename("$DIR/$de.png", "$DIR/$a2.png")) throw new RuntimeException(t('No s\'ha pogut canviar el nom.'));
            registre('imatge_nom', "$de → $a2"); json_out(['ok' => 1, 'nom' => $a2]);
        }
        throw new RuntimeException(t('Acció no vàlida.'));
    } catch (Throwable $e) { error_log('erpweb imatges: ' . $e->getMessage()); json_out(['error' => $e->getMessage()], 400); }
}
$imgs = [];
foreach (glob("$DIR/*.png") ?: [] as $f) $imgs[] = [basename($f, '.png'), filemtime($f)];
usort($imgs, fn($x, $y) => strnatcasecmp($x[0], $y[0]));
$titol = 'Imatges dels botons';
head($titol);
finestra($titol, 'eines', $triar ? [] : [['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.imgs .barra2{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:8px}
.imgs .barra2 button,.imgs .barra2 label.bt{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border:1px solid #9fb3d6;border-radius:6px;background:#fff;cursor:pointer;font-weight:600;font-size:14px}
.imgs .barra2 .gran{background:#e3f4e1;border-color:#2e9d3a;color:#1b5e20;font-size:15px}
.imgs .barra2 input[type=search]{padding:7px 10px;font-size:14px;min-width:240px}
.imgs .prog{font-weight:600;color:#1d56a5}.imgs .prog .err{color:#b3261e}
.imgs .galeria{display:grid;grid-template-columns:repeat(auto-fill,minmax(118px,1fr));gap:8px;max-height:calc(100vh - 230px);overflow:auto;padding:2px}
.imgs .gi{position:relative;border:1px solid #ccc;border-radius:6px;background:#fff;padding:6px 4px 4px;display:flex;flex-direction:column;align-items:center;gap:4px;cursor:pointer}
.imgs .gi:hover{border-color:#1d56a5;background:#f3f7ff}.imgs .gi.nova{outline:3px solid #2e9d3a}
.imgs .gi img{width:84px;height:64px;object-fit:contain}
.imgs .gi span{font-size:11px;word-break:break-all;text-align:center;line-height:1.15}
.imgs .gi .acc{position:absolute;top:2px;right:2px;display:none;gap:2px}.imgs .gi:hover .acc{display:flex}
.imgs .gi .acc button{border:1px solid #bbb;background:#fff;border-radius:4px;cursor:pointer;font-size:13px;padding:1px 4px}
.imgs .gi[hidden]{display:none}
</style>
<div class="imgs">
 <div class="barra2">
  <?php if (!$triar): ?>
  <label class="bt gran" title="<?= h(t('Tria una carpeta: es pugen totes les imatges que hi ha')) ?>">📁 <?= h(t('Posar les imatges d\'una carpeta')) ?><input type="file" id="fCarp" webkitdirectory multiple hidden></label>
  <label class="bt" title="<?= h(t('Tria una o unes quantes imatges')) ?>">🖼 <?= h(t('Posar imatges')) ?><input type="file" id="fImg" accept="image/*,.bmp" multiple hidden></label>
  <label><input type="checkbox" id="sobre"> <?= h(t('Substituir les que ja hi són amb el mateix nom')) ?></label>
  <?php endif; ?>
  <input type="search" id="cerca" placeholder="<?= h(t('Cercar per nom')) ?>" autocomplete="off">
  <span class="mut" id="tot"><?= count($imgs) ?> <?= h(t('imatges')) ?></span>
  <span class="prog" id="prog"></span>
 </div>
 <?php if ($triar): ?><p class="mut" style="margin:0 0 6px"><?= h(t('Clic a una imatge per posar-la al botó.')) ?></p><?php endif; ?>
 <div class="galeria" id="gal"><?php foreach ($imgs as [$n, $t]) echo '<div class="gi" data-n="' . h($n) . '"><img loading="lazy" src="../tpvweb/assets/bmp/' . h(rawurlencode($n)) . '.png?t=' . $t . '" alt=""><span>' . h($n) . '</span>'
   . ($triar ? '' : '<div class="acc"><button type="button" data-ac="nom" title="' . h(t('Canviar el nom')) . '">✎</button><button type="button" data-ac="esb" title="' . h(t('Esborrar')) . '">🗑</button></div>') . '</div>'; ?></div>
</div>
<script>
(function () {
  var CSRF = <?= json_encode(csrf()) ?>, G = document.getElementById('gal'), P = document.getElementById('prog'), TRIAR = <?= $triar ? 'true' : 'false' ?>;
  var T = <?= json_encode(['pujant' => t('Pujant'), 'fet' => t('Fet'), 'pujades' => t('pujades'), 'saltades' => t('ja hi eren (no s\'han tocat)'), 'errors' => t('amb error'), 'esb' => t('Esborrar la imatge'), 'nom' => t('Nom nou de la imatge:'), 'cap' => t('A la carpeta no hi ha cap imatge.')], JSON_UNESCAPED_UNICODE) ?>;
  var nomDe = function (f) { return f.name.replace(/\.[^.]+$/, '').normalize('NFC').toLowerCase().replace(/[^\p{L}\p{N} _.\-]+/gu, '').replace(/^[ .]+|[ .]+$/g, '').slice(0, 46); };
  document.getElementById('cerca').addEventListener('input', function () {
    var s = this.value.trim().toLowerCase();
    G.querySelectorAll('.gi').forEach(function (g) { g.hidden = s !== '' && g.dataset.n.indexOf(s) < 0; });
  });
  function post(dades) {
    var fd = new FormData(); fd.append('csrf', CSRF); for (var k in dades) fd.append(k, dades[k]);
    return fetch('imatges.php', {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); });
  }
  // el navegador obre la imatge (BMP, JPG...) i la passa a PNG
  function aPng(f) {
    return new Promise(function (ok, ko) {
      var u = URL.createObjectURL(f), im = new Image();
      im.onload = function () { var c = document.createElement('canvas'); c.width = im.naturalWidth; c.height = im.naturalHeight; c.getContext('2d').drawImage(im, 0, 0); URL.revokeObjectURL(u); c.toBlob(function (b) { b ? ok(b) : ko(); }, 'image/png'); };
      im.onerror = function () { URL.revokeObjectURL(u); ko(); }; im.src = u;
    });
  }
  function afegeix(nom) {
    var g = G.querySelector('.gi[data-n="' + CSS.escape(nom) + '"]'), src = '../tpvweb/assets/bmp/' + encodeURIComponent(nom) + '.png?t=' + Date.now();
    if (g) { g.querySelector('img').src = src; g.classList.add('nova'); return; }
    g = document.createElement('div'); g.className = 'gi nova'; g.dataset.n = nom;
    g.innerHTML = '<img src="' + src + '" alt=""><span></span><div class="acc"><button type="button" data-ac="nom">✎</button><button type="button" data-ac="esb">🗑</button></div>';
    g.querySelector('span').textContent = nom; G.insertBefore(g, G.firstChild);
  }
  async function puja(llista) {
    var fs = Array.prototype.filter.call(llista, function (f) { return /^image\//.test(f.type) || /\.(bmp|png|jpe?g|gif|webp)$/i.test(f.name); });
    if (!fs.length) { P.textContent = T.cap; return; }
    var sobre = document.getElementById('sobre').checked ? 1 : 0, ok = 0, salt = 0, errs = [];
    for (var i = 0; i < fs.length; i++) {
      P.textContent = T.pujant + ' ' + (i + 1) + ' / ' + fs.length + ' · ' + fs[i].name;
      var nom = nomDe(fs[i]); if (!nom) { errs.push(fs[i].name); continue; }
      try {
        var b = await aPng(fs[i]), fd = new FormData();
        fd.append('csrf', CSRF); fd.append('a', 'pujar'); fd.append('nom', nom); fd.append('sobre', sobre); fd.append('img', b, nom + '.png');
        var j = await (await fetch('imatges.php', {method: 'POST', body: fd, credentials: 'same-origin'})).json();
        if (j.error) errs.push(fs[i].name + ': ' + j.error); else if (j.saltada) salt++; else { ok++; afegeix(j.nom); }
      } catch (e) { errs.push(fs[i].name); }
    }
    P.innerHTML = ''; P.textContent = T.fet + ': ' + ok + ' ' + T.pujades + (salt ? ' · ' + salt + ' ' + T.saltades : '');
    if (errs.length) { var e = document.createElement('span'); e.className = 'err'; e.textContent = ' · ' + errs.length + ' ' + T.errors + ': ' + errs.slice(0, 5).join(', ') + (errs.length > 5 ? '…' : ''); P.appendChild(e); }
    document.getElementById('tot').textContent = G.querySelectorAll('.gi').length + ' <?= h(t('imatges')) ?>';
  }
  ['fCarp', 'fImg'].forEach(function (id) { var i = document.getElementById(id); if (i) i.addEventListener('change', function () { puja(this.files); this.value = ''; }); });
  G.addEventListener('click', function (e) {
    var g = e.target.closest('.gi'); if (!g) return; var ac = e.target.closest('[data-ac]');
    if (TRIAR) { if (parent && parent.f360TriaImatge) parent.f360TriaImatge(g.dataset.n); return; }
    if (!ac) return;
    if (ac.dataset.ac === 'esb') {
      if (!confirm(T.esb + ' «' + g.dataset.n + '»?')) return;
      post({a: 'esb', nom: g.dataset.n}).then(function (j) { if (j.error) alert(j.error); else g.remove(); });
    } else {
      var n = prompt(T.nom, g.dataset.n); if (n === null || !n.trim() || n.trim() === g.dataset.n) return;
      post({a: 'nom', de: g.dataset.n, nom: n}).then(function (j) { if (j.error) { alert(j.error); return; } g.dataset.n = j.nom; g.querySelector('span').textContent = j.nom; g.querySelector('img').src = '../tpvweb/assets/bmp/' + encodeURIComponent(j.nom) + '.png?t=' + Date.now(); });
    }
  });
})();
</script>
<?php finestra_fi(); foot();
