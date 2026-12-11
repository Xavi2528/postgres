<?php
// 2.647 (11/12/2026, l'usuari): CARPETA DE DOCUMENTS DE COMPRA. Hi deixem els PDF dels albarans i les factures que arriben per e-mail, els
// escanejats i les fotos; des d'aquí (o des d'Albarans / Factures de compra) s'entren un a un. Vegeu inc/bustia.php.
//   ?f=<id>  el fitxer (PDF o foto), per veure'l o per llegir-lo des de compra.php
//   POST acc=pujar (docs[])  ·  acc=esborrar (id) amb la contrasenya de l'operador (norma 2.513, erp.js + inc/app.php)
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/bustia.php';
require_login();
$err = ''; $msg = '';
try { bustia_taules(); } catch (Throwable $e) { $err = motivo_bd($e); }

if (isset($_GET['f'])) {
    $d = null; try { $d = bustia_fitxer((int)$_GET['f']); } catch (Throwable $e) { error_log('erpweb bustia f: ' . $e->getMessage()); }
    if (!$d) { http_response_code(404); echo h(t('Document no trobat.')); exit; }
    $r = q1('SELECT nom FROM compra_bustia WHERE id = ?', [(int)$_GET['f']]);
    header('Content-Type: ' . $d['mime']); header('Content-Disposition: inline; filename="' . rawurlencode((string)($r['nom'] ?? $d['nom'])) . '"');
    header('Content-Length: ' . (string)$d['mida']); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=300');
    pdf_enviar($d); exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $acc = (string)($_POST['acc'] ?? '');
    try {
        if ($acc === 'pujar') {
            $F = $_FILES['docs'] ?? null; $ok = 0; $mal = [];
            if ($F && is_array($F['name'])) foreach ($F['name'] as $i => $nom) {
                if (($F['error'][$i] ?? 1) !== UPLOAD_ERR_OK) { if (($F['error'][$i] ?? 4) !== UPLOAD_ERR_NO_FILE) $mal[] = $nom . ': ' . t('No s\'ha pogut pujar el fitxer.'); continue; }
                $e = bustia_afegir((string)$F['tmp_name'][$i], (string)$nom, (int)$F['size'][$i]);
                if ($e === '') $ok++; else $mal[] = (string)$nom . ': ' . $e;
            }
            if ($ok) registre('bustia_compra', "pujar $ok");
            header('Location: bustia_compra.php?ok=' . $ok . ($mal ? '&mal=' . rawurlencode(mb_substr(implode(' · ', $mal), 0, 600)) : '')); exit;
        }
        if ($acc === 'esborrar') {   // la contrasenya ja s'ha comprovat (esborrar_amb_mestra)
            $id = (int)($_POST['id'] ?? 0); $r = q1('SELECT nom FROM compra_bustia WHERE id = ? AND estat = 0', [$id]);
            if ($r) { bustia_esborrar_fitxer($id); ex('UPDATE compra_bustia SET estat = 2, entrat = NOW() WHERE id = ?', [$id]); registre('bustia_compra', 'treure ' . $id . ' ' . $r['nom']); }
            header('Location: bustia_compra.php?tret=1'); exit;
        }
    } catch (Throwable $e) { error_log('erpweb bustia: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['ok'])) $msg = (int)$_GET['ok'] === 1 ? t('1 document afegit a la carpeta.') : sprintf(t('%d documents afegits a la carpeta.'), (int)$_GET['ok']);
if (isset($_GET['tret'])) $msg = t('Document tret de la carpeta.');
if (isset($_GET['mal'])) $err = mb_substr((string)$_GET['mal'], 0, 600);
$docs = []; $fets = [];
try { $docs = bustia_per_entrar(); $fets = q('SELECT * FROM compra_bustia WHERE estat = 1 ORDER BY entrat DESC LIMIT 15'); } catch (Throwable $e) { $err = $err ?: motivo_bd($e); }
require_once __DIR__ . '/inc/ia.php';
$ia = ia_disponible();
$kb = fn($b) => $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, (int)round($b / 1024)) . ' KB';

head('Carpeta de documents de compra');
finestra('Carpeta de documents de compra', 'obrir', [['nou', 'Afegir documents (PDF o foto)', 'id:bpujar'], ['albara', 'Albarans de Compra', 'href:compra.php?t=alb'], ['factura', 'Factures Rebudes', 'href:compra.php?t=fac'],
    ['incid_treb', 'Articles pendents', 'href:compra_pendents.php'], ['sortir', 'Sortir', 'href:inici.php']],
    ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : ''));
?>
<style>
.bus{max-width:1100px}
.bus .zona{border:3px dashed #9bb7d4;border-radius:10px;padding:18px;text-align:center;background:#f4f8fc;margin:0 0 14px;color:#000}
.bus .zona.sobre{background:#dcebfa;border-color:#2e6da4}
.bus .zona b{font-size:18px}
.bus .zona .bots{display:flex;gap:12px;justify-content:center;margin-top:10px;flex-wrap:wrap}
.bus .zona button,.bus .zona label.bt{font:600 15px system-ui;padding:9px 16px;border:1px solid #7a9cc0;border-radius:6px;background:#fff;color:#000;cursor:pointer}
.bus table{width:100%;border-collapse:collapse}
.bus th,.bus td{padding:6px 8px;border-bottom:1px solid #ddd;text-align:left;vertical-align:middle;color:#000}
.bus td.acc{white-space:nowrap}
.bus td.acc a,.bus td.acc button{display:inline-block;font:600 13px system-ui;padding:6px 10px;margin:2px;border:1px solid #888;border-radius:5px;background:#f4f4f4;color:#000;text-decoration:none;cursor:pointer}
.bus td.acc a.alb{background:#e3f1e3;border-color:#5a9a5a}
.bus td.acc a.fac{background:#e6eefa;border-color:#5a7ab0}
.bus td.acc a.ia{background:#efe6fa;border-color:#7d5ab0}
.bus h3{margin:18px 0 6px}
.bus .mut{color:#555}
</style>
<div class="bus">
<form method="post" enctype="multipart/form-data" id="fpujar" class="zona" action="bustia_compra.php">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="pujar">
  <b><?= h(t('Deixa aquí els PDF o les fotos dels albarans i les factures de compra')) ?></b>
  <div class="mut"><?= h(t('Arrossega\'ls amb el ratolí, o tria\'ls (se\'n poden triar molts de cop).')) ?></div>
  <div class="bots">
    <label class="bt"><?= icona_f('pdf', 18) ?> <?= h(t('Triar PDF o fotos de l\'ordinador')) ?><input type="file" name="docs[]" id="docs" multiple accept="application/pdf,.pdf,image/jpeg,image/png,image/webp" hidden></label>
    <label class="bt">📷 <?= h(t('Fer una foto')) ?><input type="file" name="docs[]" id="docsfoto" accept="image/*" capture="environment" hidden></label>
  </div>
</form>

<h3><?= h(t('Per entrar')) ?> (<?= count($docs) ?>)</h3>
<?php if (!$docs): ?><p class="mut"><?= h(t('No hi ha cap document per entrar.')) ?></p>
<?php else: ?>
<table><thead><tr><th><?= h(t('Document')) ?></th><th><?= h(t('Afegit')) ?></th><th><?= h(t('Mida')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($docs as $d): $id = (int)$d['id']; $fx = null; try { $fx = bustia_fitxer($id); } catch (Throwable $e) {} $foto = $fx && $fx['mime'] !== 'application/pdf'; ?>
  <tr><td><?= $foto ? '📷' : icona_f('pdf', 16) ?> <b><?= h((string)$d['nom']) ?></b></td>
    <td><?= h(date('d/m/Y H:i', strtotime((string)$d['creat']))) ?><?= !empty($d['usuari']) ? ' · ' . h((string)$d['usuari']) : '' ?></td><td><?= h($kb((int)$d['mida'])) ?></td>
    <td class="acc">
      <button type="button" data-pdf="bustia_compra.php?f=<?= $id ?>" data-titol="<?= h((string)$d['nom']) ?>">👁 <?= h(t('Veure')) ?></button>
      <?php if (!$foto): ?><a class="alb" href="compra.php?t=alb&amp;bustia=<?= $id ?>"><?= h(t('Albarà: llegir gratis')) ?></a><?php endif; ?>
      <?php if ($ia): ?><a class="alb ia" href="compra.php?t=alb&amp;bustia=<?= $id ?>&amp;ia=1"><?= h(t('Albarà: llegir amb IA')) ?></a><?php endif; ?>
      <?php if (!$foto): ?><a class="fac" href="compra.php?t=fac&amp;bustia=<?= $id ?>"><?= h(t('Factura: llegir gratis')) ?></a><?php endif; ?>
      <?php if ($ia): ?><a class="fac ia" href="compra.php?t=fac&amp;bustia=<?= $id ?>&amp;ia=1"><?= h(t('Factura: llegir amb IA')) ?></a><?php endif; ?>
      <form method="post" action="bustia_compra.php" style="display:inline"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="esborrar"><input type="hidden" name="id" value="<?= $id ?>"><button title="<?= h(t('Treure de la carpeta')) ?>">✖ <?= h(t('Treure')) ?></button></form>
    </td></tr>
<?php endforeach; ?>
</tbody></table>
<?php if (!$ia): ?><p class="mut"><?= h(t('Les fotos només es poden llegir amb la IA, i aquest servidor encara no en té la clau (anthropic_api_key a config.local.php).')) ?></p><?php endif; ?>
<?php endif; ?>

<?php if ($fets): ?>
<h3><?= h(t('Entrats fa poc')) ?></h3>
<table><thead><tr><th><?= h(t('Document')) ?></th><th><?= h(t('Entrat')) ?></th><th><?= h(t('Com a')) ?></th></tr></thead><tbody>
<?php foreach ($fets as $d): $tp = (string)$d['tipus']; $tc = $tp === 'fac' ? 'facmc' : 'albmc'; $c = null; try { $c = q1("SELECT alb_serie, alb_num FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [(int)$d['any'], (string)$d['clau']]); } catch (Throwable $e) {} ?>
  <tr><td><?= h((string)$d['nom']) ?></td><td><?= h(date('d/m/Y H:i', strtotime((string)$d['entrat']))) ?></td>
    <td><?php if ($c && (int)$d['any'] === any_actual()): ?><a href="compra.php?t=<?= h($tp) ?>&amp;k=<?= h(rawurlencode((string)$d['clau'])) ?>"><?= h(t($tp === 'fac' ? 'Factura' : 'Albarà')) ?> <?= h($c['alb_serie'] . '-' . $c['alb_num']) ?></a>
        <?php else: ?><?= h(t($tp === 'fac' ? 'Factura' : 'Albarà')) ?> <?= h((string)$d['clau']) ?> (<?= (int)$d['any'] ?>)<?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
</div>
<script>
(function () {
  var f = document.getElementById('fpujar'), env = function () { f.submit(); };
  document.getElementById('bpujar').addEventListener('click', function () { document.getElementById('docs').click(); });
  ['docs', 'docsfoto'].forEach(function (id) { document.getElementById(id).addEventListener('change', function () { if (this.files && this.files.length) env(); }); });
  ['dragenter', 'dragover'].forEach(function (e) { f.addEventListener(e, function (ev) { ev.preventDefault(); f.classList.add('sobre'); }); });
  ['dragleave', 'drop'].forEach(function (e) { f.addEventListener(e, function (ev) { ev.preventDefault(); f.classList.remove('sobre'); }); });
  f.addEventListener('drop', function (ev) {
    var fs = ev.dataTransfer && ev.dataTransfer.files; if (!fs || !fs.length) return;
    var dt = new DataTransfer(); Array.prototype.forEach.call(fs, function (x) { dt.items.add(x); });
    document.getElementById('docs').files = dt.files; document.getElementById('docsfoto').value = ''; env();
  });
})();
</script>
<?php finestra_fi(); foot();
