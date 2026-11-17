<?php
// Visor de PDF (dins de la finestra del visor). ?t=fcomp&k=<alb_clave> factura rebuda · ?t=prov&c=<codi> document del proveïdor.
// Si el PDF no hi és, ho diu i deixa pujar-lo (només PDF, fins a 25 MB).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/pdf.php';
require_login();

$t = (string)($_GET['t'] ?? ''); $noms = []; $titol = ''; $err = '';
try {
    if ($t === 'fcomp') {
        $fac = q1('SELECT alb_clave, alb_num, alb_serie, alb_veh FROM facmc WHERE `any` = ? AND alb_clave = ?', [any_actual(), (string)($_GET['k'] ?? '')]);
        if ($fac) { $noms = pdf_noms_factura_compra($fac); $titol = t('Factura') . ' ' . $fac['alb_serie'] . '-' . $fac['alb_num']; }
    } elseif ($t === 'prov') {
        $c = (int)($_GET['c'] ?? 0);
        if ($c > 0 && q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$c])) { $noms = ['P' . $c . '.PDF']; $titol = t('Proveïdor') . ' ' . $c; }
    }
} catch (Throwable $e) { error_log('erpweb pdf: ' . $e->getMessage()); $err = motivo_bd($e); }
if (!$noms && !$err) { http_response_code(404); $err = t('Document no trobat.'); }
$dir = pdf_dir();

// Pujar el PDF que falta
if (!$err && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $u = $_FILES['pdf'] ?? null;
    if (!$u || ($u['error'] ?? 1) !== UPLOAD_ERR_OK) $err = t('No s\'ha pogut pujar el fitxer.');
    elseif ($u['size'] > 25 * 1024 * 1024) $err = t('El fitxer és massa gran (màxim 25 MB).');
    elseif (file_get_contents($u['tmp_name'], false, null, 0, 5) !== '%PDF-') $err = t('El fitxer no és un PDF.');
    else {
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) $err = t('No es pot crear la carpeta dels PDF al servidor.');
        elseif (!move_uploaded_file($u['tmp_name'], $dir . '/' . $noms[0])) $err = t('No s\'ha pogut desar el PDF al servidor.');
        else { header('Location: pdf.php?' . http_build_query($_GET)); exit; }
    }
}

$fitxer = $err ? null : pdf_trobar($dir, $noms);
if ($fitxer) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . rawurlencode(basename($fitxer)) . '"');
    header('Content-Length: ' . filesize($fitxer));
    readfile($fitxer); exit;
}
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><title>PDF</title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></head>
<body class="visorbuit"><div class="benvinguda">
<?php if ($err): ?><p class="err"><?= h($err) ?></p>
<?php else: ?>
<h2><?= h($titol) ?></h2>
<p><?= h(t('No hi ha el PDF d\'aquest document.')) ?> <?= h(t('A FACWIN es diu')) ?> <b><?= h(implode(t(' o '), $noms)) ?></b> <?= h(t('i és a la carpeta PDF de l\'empresa.')) ?></p>
<form method="post" enctype="multipart/form-data" class="fila">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <input type="file" name="pdf" accept="application/pdf,.pdf" required>
  <button><?= h(t('Pujar el PDF')) ?></button>
</form>
<?php endif; ?>
</div></body></html>
