<?php
// CARTELL AMB EL QR de la botiga web d'encàrrecs (ERP 2.399, 05/12/2026). L'usuari: «me has de crear un QR para entrar por el móvil» ·
// «el QR lo podrías hacer en la ficha de la diada, para imprimir por pantalla o descargar en el PC».
// S'obre des de la fitxa de l'article (Compost Caixa › Control de quantitat, ?art=) i des de Botigues Caixa › Botiga web.
// 2.778 (l'usuari: «el QR me puede salir más grande en pantalla y para imprimir me ha de elegir a qué impresora»): a la pantalla, el QR tan gran
// com hi càpiga; la barra és «eines» + imp_script(): surt el desplegable d'impressores dels llistats (assets/impressio.js). El paper no canvia.
// 🖨 Imprimir (a la impressora triada) · ⬇ Descarregar PNG (imatge per al PC, feta al navegador) · ⬇ SVG.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/qr.php';
require_login();
$amics = ($_GET['web'] ?? '') === 'amics';   // 2.791: el QR de la web dels amics (Marketing · Amics)
$url = 'https://' . preg_replace('/[^A-Za-z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) . ($amics ? '/amics' : '/encarrecs') . empw_w();
if ($amics && ($kq = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? ''))) !== '') $url .= (empw_w() ? '&' : '?') . 'k=' . $kq;   // 2.792: la clau de la campanya
$art = (int)($_GET['art'] ?? 0); $nom = '';
if ($art) { try { $nom = trim((string)(q1('SELECT art_des FROM articles WHERE art_cod = ?', [$art])['art_des'] ?? '')); } catch (Throwable $e) {} }
$empresa = ''; try { $empresa = trim((string)(q1('SELECT em_nom FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [empresa_actual()])['em_nom'] ?? '')); } catch (Throwable $e) {}
$titol = trim((string)($_GET['t'] ?? '')) ?: ($amics ? 'Fes-te amic de ' . ($empresa ?: 'nosaltres') . ' i emporta\'t un obsequi' : ($nom !== '' ? 'Encarrega el teu ' . mb_strtolower($nom) : 'Fes el teu encàrrec'));
$titol = mb_substr($titol, 0, 60);
// 2.803 (l'usuari: «el cartel QR con el nombre de la campaña y las tiendas, para enviar a la empresa que lo ha de llevar»)
$cam = null;
if ($amics) { require_once __DIR__ . '/inc/amics.php'; try { am_taules(); $cam = am_camp((int)($_GET['c'] ?? 0)) ?: am_camp_oberta(); } catch (Throwable $e) {}
    $empresa = am_empresa() ?: $empresa;
    if (!trim((string)($_GET['t'] ?? ''))) $titol = mb_substr('Fes-te amic de ' . ($empresa ?: 'nosaltres') . ' i emporta\'t un obsequi', 0, 60); }
$svg = qr_svg($url, 420);
$fitxer = 'qr-encarrecs-' . preg_replace('/[^a-z0-9]+/', '-', strtolower((string)($_SERVER['HTTP_HOST'] ?? 'web')));
?><!DOCTYPE html>
<html lang="<?= idioma() ?>" translate="no"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="google" content="notranslate">
<title><?= h(t('QR botiga web')) ?></title><?= imp_script() ?>
<style>
body{margin:0;font:16px/1.4 system-ui,"Segoe UI",sans-serif;background:#eee;color:#000}
.barra{display:flex;gap:8px;flex-wrap:wrap;align-items:center;padding:10px 14px;background:#fff;border-bottom:1px solid #ccc}
.barra button,.barra a{font:600 15px system-ui,sans-serif;padding:8px 14px;border:1px solid #888;border-radius:8px;background:#fff;color:#000;cursor:pointer;text-decoration:none}
.barra button:hover,.barra a:hover{background:#ffe8c7}.barra .desat{flex-basis:100%;color:#1d6b2c}.barra .desat:empty{display:none}.barra label{display:flex;align-items:center;gap:6px}.barra input{font:inherit;padding:6px 8px;width:24em;max-width:60vw}
.full{width:190mm;min-height:260mm;margin:14px auto;background:#fff;box-shadow:0 2px 10px rgba(0,0,0,.15);display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:16mm 12mm;box-sizing:border-box}
.full .emp{font-size:20pt;font-weight:700}.full h1{font-size:34pt;margin:6mm 0 4mm;line-height:1.1}
.full .qr svg{width:120mm;height:120mm}.full .pas{font-size:18pt;margin:6mm 0 2mm}.full .url{font:700 16pt Consolas,monospace}
.full .biz{margin-top:6mm;font-size:14pt;color:#333}.full .camp{margin-top:5mm;font-size:15pt;line-height:1.5}
/* a la pantalla: el QR fins a on arriba l'alçada (o l'amplada, al mòbil) */
@media screen{.full{width:auto;max-width:1400px;min-height:0;margin:10px;padding:12px}.full .emp{font-size:18px}.full h1{font-size:30px;margin:2px 0 4px}.full .qr svg{display:block;width:min(92vw,max(340px,calc(100vh - 235px)));height:min(92vw,max(340px,calc(100vh - 235px)))}.full .pas{font-size:20px;margin:4px 0 0}.full .url{font-size:20px}.full .biz{display:none}}
@media print{@page{size:A4;margin:10mm}body{background:#fff}.barra{display:none}.full{box-shadow:none;margin:0;width:auto;min-height:0;height:270mm}}
</style></head><body>
<div class="barra eines">
 <button type="button" onclick="window.print()">🖨 <?= h(t('Imprimir')) ?></button>
 <span id="blgua"></span><?php /* ja té els seus botons per desar la imatge: impressio.js no hi afegeix «Guardar com» */ ?>
 <button type="button" id="bpng">⬇ <?= h(t('Descarregar imatge (PNG)')) ?></button>
 <button type="button" id="bsvg">⬇ SVG</button>
 <label><?= h(t('Títol')) ?> <input id="tit" value="<?= h($titol) ?>" maxlength="60"></label>
 <span><?= h($url) ?></span>
 <span id="desat" class="desat" role="status"></span>
</div>
<div class="full" id="full">
 <?php if ($empresa !== ''): ?><div class="emp"><?= h($empresa) ?></div><?php endif; ?>
 <h1 id="h1"><?= h($titol) ?></h1>
 <div class="qr" id="qr"><?= $svg ?></div>
 <div class="pas">📱 <?= h(t('Escaneja el codi amb el mòbil')) ?></div>
 <div class="url"><?= h(preg_replace('~^https://~', '', $url)) ?></div>
 <?php if ($cam): $dd = am_dies($cam); ?><div class="camp"><div><b>🎁 <?= h((string)$cam['nom']) ?></b> · <?= h(am_art_nom((int)$cam['art'])) ?></div>
  <?php if ($dd): ?><div>📅 Recollida: <?= h(implode(', ', array_map(fn($d) => date('d/m', strtotime($d)), $dd))) ?></div><?php endif; ?>
  <div>🏪 <?= h(implode(' · ', am_botigues($cam))) ?></div></div><?php endif; ?>
 <div class="biz"><?= h($amics ? 'Posa les teves dades, tria la botiga i el dia, i passa a recollir el teu obsequi.' : t('Tria la botiga, el dia i el que vols. Pagament per Bizum.')) ?></div>
</div>
<script>
(function () {
  var FITX = <?= json_encode($fitxer) ?>;
  document.getElementById('tit').oninput = function () { document.getElementById('h1').textContent = this.value; };
  // 2.402 (l'usuari: «¿dónde está la imagen, dónde la guardas?»): diu on va (la carpeta Descàrregues de l'ordinador)
  function baixa(blob, nom) { var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = nom; document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
    document.getElementById('desat').innerHTML = '✔ ' + <?= json_encode(t('Guardada a la carpeta')) ?> + ' <b>' + <?= json_encode(t('Descàrregues')) ?> + '</b> (Downloads): <b>' + nom + '</b>'; }
  var svg = function () { return new XMLSerializer().serializeToString(document.querySelector('#qr svg')); };
  document.getElementById('bsvg').onclick = function () { baixa(new Blob([svg()], {type: 'image/svg+xml'}), FITX + '.svg'); };
  // PNG gran (1200 px), amb el títol a sobre: es pot posar en un Word, a les xarxes o enviar per WhatsApp
  document.getElementById('bpng').onclick = function () {
    var img = new Image();
    img.onload = function () {
      var W = 1200, H = 1450, c = document.createElement('canvas'); c.width = W; c.height = H; var x = c.getContext('2d');
      x.fillStyle = '#fff'; x.fillRect(0, 0, W, H); x.imageSmoothingEnabled = false;
      x.fillStyle = '#000'; x.textAlign = 'center'; x.font = 'bold 64px system-ui, Segoe UI, sans-serif';
      x.fillText(document.getElementById('tit').value, W / 2, 110, W - 80);
      x.drawImage(img, 100, 160, 1000, 1000);
      x.font = '44px system-ui, Segoe UI, sans-serif'; x.fillText(<?= json_encode(preg_replace('~^https://~', '', $url)) ?>, W / 2, 1260, W - 80);
      x.font = '36px system-ui, Segoe UI, sans-serif'; x.fillText(<?= json_encode(t('Escaneja el codi amb el mòbil')) ?>, W / 2, 1340, W - 80);
      c.toBlob(function (b) { baixa(b, FITX + '.png'); }, 'image/png');
    };
    img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg());
  };
})();
</script>
</body></html>
