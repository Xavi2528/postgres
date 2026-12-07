<?php
// Visor de PDF (dins de la finestra del visor). ?t=fcomp&k=<alb_clave> factura rebuda · ?t=acomp&k=<alb_clave> albarà de compra (2.444)
// · ?t=prov&c=<codi> document del proveïdor.
// Si el document no hi és, ho diu i deixa pujar-lo. 2.444 (l'usuari: «en facturas y albaranes compra no está entrada foto o pdf»):
// pot ser un PDF o una FOTO (JPG, PNG, WEBP; des del mòbil, la càmera), i quan ja n'hi ha un es pot canviar o treure.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/pdf.php';
require __DIR__ . '/inc/efactura.php';   // 2.562: factura electrònica (XML) de les factures rebudes: &x=1
require_login();

$t = (string)($_GET['t'] ?? ''); $noms = []; $titol = ''; $err = ''; $fac = null; $x = false;
try {
    if ($t === 'fcomp') {
        $fac = q1('SELECT alb_clave, alb_num, alb_serie, alb_veh FROM facmc WHERE `any` = ? AND alb_clave = ?', [any_actual(), (string)($_GET['k'] ?? '')]);
        if ($fac) { $noms = array_merge(pdf_noms_factura_compra($fac), pdf_noms_num_prov(any_actual(), $fac)); $titol = t('Factura') . ' ' . $fac['alb_serie'] . '-' . $fac['alb_num'] . (trim((string)$fac['alb_veh']) !== '' ? ' · ' . t('Núm. del proveïdor') . ' ' . trim((string)$fac['alb_veh']) : ''); }
    } elseif ($t === 'acomp') {
        $alb = q1('SELECT alb_clave, alb_num, alb_serie FROM albmc WHERE `any` = ? AND alb_clave = ?', [any_actual(), (string)($_GET['k'] ?? '')]);
        if ($alb) { $noms = pdf_noms_albara_compra($alb); $titol = t('Albarà') . ' ' . $alb['alb_serie'] . '-' . $alb['alb_num']; }
    } elseif ($t === 'prov') {
        $c = (int)($_GET['c'] ?? 0);
        if ($c > 0 && q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$c])) { $noms = ['P' . $c . '.PDF']; $titol = t('Proveïdor') . ' ' . $c; }
    }
} catch (Throwable $e) { error_log('erpweb pdf: ' . $e->getMessage()); $err = motivo_bd($e); }
if (!$noms && !$err) { http_response_code(404); $err = t('Document no trobat.'); }
$q = $_GET; unset($q['raw'], $q['canviar'], $q['x']); $self = 'pdf.php?' . http_build_query($q);
$x = $fac && !empty($_GET['x']);   // es mira l'XML, no el PDF

// Pujar (o canviar) el document · treure'l (amb la clau mestra, com tots els esborrats: erp.js)
if (!$err && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    if (($_POST['a'] ?? '') === 'esborrar') {   // «esborrar»: demana la llave maestra (norma 2.355, erp.js + csrf_check)
        try { $f = pdf_treure(any_actual(), $x ? [pdf_nom_xml($fac)] : $noms); if ($f !== null) registre('document_treure', $f); header('Location: ' . $self); exit; }
        catch (Throwable $e) { error_log('erpweb pdf treure: ' . $e->getMessage()); $err = motivo_bd($e); }
    }
    elseif ($fac && is_uploaded_file((string)($_FILES['pdf']['tmp_name'] ?? '')) && efac_es_xml((string)file_get_contents((string)$_FILES['pdf']['tmp_name'], false, null, 0, 200))) {   // 2.562
        $err = pdf_desar_xml($_FILES['pdf'], any_actual(), $fac);
        if ($err === '') { registre('document_pujar', pdf_nom_xml($fac)); header('Location: ' . $self . '&x=1'); exit; }
    }
    else $err = pdf_desar_pujat($_FILES['pdf'] ?? null, any_actual(), $noms[0]);
    if ($err === '') { registre('document_pujar', $noms[0]); header('Location: ' . $self); exit; }
}

$fitxer = null;   // 2.519: de la base de dades (o de la carpeta d'abans, si encara no s'hi ha copiat)
if (!$err) try { $fitxer = pdf_buscar(any_actual(), $noms); } catch (Throwable $e) { error_log('erpweb pdf: ' . $e->getMessage()); $err = motivo_bd($e); $noms = []; }
// 2.562: la factura electrònica. Es llegeix en una pàgina; l'XML només es baixa (mai s'obre al navegador: podria portar codi)
$xml = null; if (!$err && $fac) try { $xml = pdf_buscar(any_actual(), [pdf_nom_xml($fac)]); } catch (Throwable $e) { error_log('erpweb pdf xml: ' . $e->getMessage()); }
if ($xml && !$fitxer && empty($_GET['canviar'])) $x = true;
if (!$xml) $x = false;
if ($x && !empty($_GET['raw'])) {
    header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . rawurlencode($xml['nom']) . '"'); header('Content-Length: ' . (string)$xml['mida']); header('X-Content-Type-Options: nosniff');
    pdf_enviar($xml); exit;
}
$ext = $fitxer ? strtolower(pathinfo($fitxer['nom'], PATHINFO_EXTENSION)) : '';
if ($fitxer && !empty($_GET['raw'])) {
    header('Content-Type: ' . ($ext === 'pdf' ? 'application/pdf' : (PDF_EXT_IMG[$ext] ?? 'application/octet-stream')));
    header('Content-Disposition: inline; filename="' . rawurlencode($fitxer['nom']) . '"');
    header('Content-Length: ' . (string)$fitxer['mida']);
    header('X-Content-Type-Options: nosniff');
    pdf_enviar($fitxer); exit;
}
// Sense botons (prov, com abans): el PDF directe
if ($fitxer && $t === 'prov' && empty($_GET['canviar'])) { header('Location: ' . $self . '&raw=1'); exit; }
$raw = $self . '&raw=1&v=' . ($fitxer ? $fitxer['v'] : 0);
$puja = !$x && (!$fitxer || !empty($_GET['canviar']));
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1"><title>PDF</title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>">
<style>
html,body{height:100%;margin:0}
body.docv{display:flex;flex-direction:column;background:#e9e5dc;color:#000}
.docb{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:6px 10px;background:#fff;border-bottom:1px solid #ddd}
.docb b{margin-right:auto}
.docb a,.docb button,.docb label.bt{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border:1px solid #9fb3d6;border-radius:6px;background:#fff!important;color:#000!important;font:inherit;font-weight:600;cursor:pointer;text-decoration:none}
.docv iframe{flex:1;border:0;width:100%;background:#fff}
.docv .imgw{flex:1;overflow:auto;display:flex;justify-content:center;align-items:flex-start;padding:10px}.docv .imgw img{max-width:100%;height:auto;box-shadow:0 2px 8px rgba(0,0,0,.2);background:#fff}
.pujar{max-width:560px;margin:30px auto;background:#fff;border-radius:10px;padding:20px;display:flex;flex-direction:column;gap:12px;text-align:center}
.pujar .grans{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.pujar label.bt{display:flex;flex-direction:column;align-items:center;gap:6px;width:180px;padding:18px 10px;border:2px solid #9fb3d6;border-radius:12px;background:#f6f9ff;cursor:pointer;font-weight:700;color:#000}
.pujar label.bt span{font-size:40px}
.pujar .err{color:#b3261e;font-weight:600}
.efw{flex:1;overflow:auto;padding:12px}.efac{max-width:900px;margin:0 auto;background:#fff;padding:20px;border-radius:8px;color:#000}.efc{display:flex;flex-wrap:wrap;gap:24px;margin-bottom:16px}.efc>div{flex:1;min-width:180px}.efc small{display:block;color:#555}
.eft{overflow-x:auto}.efac table{border-collapse:collapse;width:100%}.efac th,.efac td{padding:5px 8px;border-bottom:1px solid #ddd;text-align:left}.efac .n{text-align:right;white-space:nowrap}.efac table.eftot{width:auto;margin:14px 0 14px auto}.efac tr.g td{font-weight:700;font-size:1.1em}.efav{background:#fff3b0;padding:6px 10px;border-radius:6px;margin:0 0 10px}
</style></head>
<body class="docv">
<?php if ($err && !$noms): ?><div class="pujar"><p class="err"><?= h($err) ?></p></div>
<?php elseif ($puja): ?>
<div class="pujar">
  <h2 style="margin:0"><?= h($titol) ?></h2>
  <?php if ($err): ?><p class="err"><?= h($err) ?></p><?php endif; ?>
  <p><?= $fitxer ? h(t('Tria el document nou: substituirà el que hi ha.')) : h(t('Aquest document encara no té PDF ni foto. Posa\'l:')) ?></p>
  <form method="post" enctype="multipart/form-data" id="fpuja">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <div class="grans">
      <label class="bt"><span>📄</span><?= h(t($fac ? 'PDF, foto o factura electrònica (XML)' : 'PDF o foto de l\'ordinador')) ?><input type="file" name="pdf" accept="application/pdf,.pdf,image/jpeg,image/png,image/webp<?= $fac ? ',.xml,.xsig' : '' ?>" hidden onchange="this.form.submit()"></label>
      <label class="bt"><span>📷</span><?= h(t('Fer una foto')) ?><input type="file" name="pdf" accept="image/*" capture="environment" hidden onchange="this.form.submit()"></label>
    </div>
  </form>
  <?php if ($fitxer || $xml): ?><p><a href="<?= h($self) ?>"><?= h(t('Tornar sense canviar')) ?></a></p><?php else: ?><p class="mut"><?= h(t('A FACWIN es diu')) ?> <b><?= h(implode(t(' o '), array_slice($noms, 0, 2))) ?></b> <?= h(t('i és a la carpeta PDF de l\'empresa.')) ?></p><?php endif; ?>
</div>
<script>
// els dos botons fan servir el mateix nom de camp: només s'envia el que té fitxer
document.querySelectorAll('#fpuja input[type=file]').forEach(function (i) { i.addEventListener('change', function () { document.querySelectorAll('#fpuja input[type=file]').forEach(function (o) { if (o !== i) o.disabled = true; }); }); });
</script>
<?php elseif ($x): ?>
<div class="docb"><b><?= h($titol) ?> · XML</b>
  <?php if ($fitxer): ?><a href="<?= h($self) ?>">📄 <?= h(t('Veure el PDF o la foto')) ?></a><?php else: ?><a href="<?= h($self) ?>&amp;canviar=1">📄 <?= h(t('Afegir PDF o foto')) ?></a><?php endif; ?>
  <a href="<?= h($self) ?>&amp;x=1&amp;raw=1" download>⬇ <?= h(t('Baixar l\'XML')) ?></a>
  <form method="post" action="<?= h($self) ?>&amp;x=1" style="margin:0"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="esborrar"><button type="submit">🗑 <?= h(t('Treure')) ?></button></form>
</div>
<div class="efw"><?php
  if ($err) echo '<p class="efav">' . h($err) . '</p>';
  try { ob_start(); pdf_enviar($xml); echo efac_html(efac_llegir((string)ob_get_clean()), 't'); }
  catch (Throwable $e) { error_log('erpweb pdf xml: ' . $e->getMessage()); echo '<p class="efav">' . h(t('No s\'ha pogut llegir la factura electrònica.')) . '</p>'; } ?></div>
<script src="assets/erp.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php else: ?>
<div class="docb"><b><?= h($titol) ?></b>
  <?php if ($xml): ?><a href="<?= h($self) ?>&amp;x=1">🧾 <?= h(t('Factura electrònica (XML)')) ?></a><?php endif; ?>
  <a href="<?= h($self) ?>&amp;canviar=1">🔄 <?= h(t('Canviar')) ?></a>
  <a href="<?= h($raw) ?>" target="_blank" rel="noopener">↗ <?= h(t('Obrir a part')) ?></a>
  <form method="post" style="margin:0"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="esborrar"><button type="submit">🗑 <?= h(t('Treure')) ?></button></form>
</div>
<?php if ($ext === 'pdf'): ?><iframe src="<?= h($raw) ?>" title="<?= h($titol) ?>"></iframe>
<?php else: ?><div class="imgw"><img src="<?= h($raw) ?>" alt="<?= h($titol) ?>"></div><?php endif; ?>
<script src="assets/erp.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php endif; ?>
</body></html>
