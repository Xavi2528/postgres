<?php
// 2.563 (07/12/2026, l'usuari: «Sí, la salida»): factura electrònica d'una factura de venda (dins del visor). ?k=A5 la ensenya tal com la rebrà el client;
// &raw=1 baixa l'XML (Facturae 3.2.2, sense signar). Si falta alguna dada, diu totes les que falten i on es posen. Només llegeix: no desa ni envia res.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/factura.php';
require __DIR__ . '/inc/efactura.php';
require __DIR__ . '/inc/efactura_crear.php';
require_login();
$any = any_actual(); $k = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? '')); $err = ''; $falta = []; $x = null; $vista = ''; $cab = null;
try {
    $cab = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
    if (!$cab) throw new RuntimeException('Aquesta factura no existeix.');
    $rc = fac_rect($any, $k);   // 2.564: rectificativa
    $cli = q1('SELECT * FROM clients WHERE cli_cod = ?', [(int)$cab['alb_cli']]) ?? [];
    $emp = ficha_empresa() ?? []; if (empty($emp['em_raz']) && empty($emp['em_iban'])) try { $emp = array_merge($emp, q1('SELECT em_raz, em_iban FROM empresa WHERE em_cod = ? ORDER BY CAST(em_any AS UNSIGNED) DESC LIMIT 1', [empresa_actual()]) ?? []); } catch (PDOException $e) {}   // 2.565: encara sense les columnes
    $pago = (int)($cab['alb_pago'] ?? 0) ? (q1('SELECT * FROM fpago WHERE g_cod = ?', [(int)$cab['alb_pago']]) ?? []) : [];
    $x = efac_crear($cab, fac_linies($any, $k), $cli, $emp, q('SELECT alb_fec, alb_pts FROM facrec WHERE alb_clavef = ? AND alb_any = ? ORDER BY alb_fec, alb_num', [$k, $any]), $pago,
                    (int)(q1('SELECT COUNT(*) n FROM albcab WHERE `any` = ? AND alb_fact = ?', [$any, $k])['n'] ?? 0), idioma(),
                    $rc ? ['num' => $rc['o_num'], 'data' => $rc['o_fec'], 'codi' => FAC_RECT_CAUSES[$rc['causa']][2], 'motiu' => $rc['motiu']] : null);
    $ll = efac_llegir($x['xml']); if ($rc) $ll['avisos'] = [];   // l'avís de rectificativa és per a les que es reben
    $vista = efac_html($ll, 't');   // es torna a llegir el que s'ha escrit: el que es veu és el que hi ha a l'XML
} catch (EfacFalta $e) { $falta = $e->motius; }
catch (Throwable $e) { if (!$e instanceof RuntimeException || $e instanceof PDOException) error_log('erpweb efactura: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : ($e instanceof RuntimeException ? t($e->getMessage()) : t('No s\'ha pogut fer la factura electrònica.')); }

// 2.659 (11/12/2026, l'usuari: «ya la he firmado i va bien, esa factura cómo la guarda el programa?» → «Sí, hazlo»): la factura SIGNADA amb
// Autofirma (.xsig) es puja aquí i es desa a la base (doc_pdf, com els PDF de compra) sense tocar-ne ni un byte, amb el nom FV_<sèrie><número>.XSIG.
// Només s'accepta si porta signatura i és aquesta factura (mateix número i total). Pujar-ne una altra la substitueix (no s'esborra res).
require_once __DIR__ . '/inc/pdf.php';
$nomSig = $cab ? 'FV_' . preg_replace('/[^A-Za-z0-9]/', '', (string)$cab['alb_serie']) . (int)$cab['alb_num'] . '.XSIG' : '';
$fitxerSig = $cab ? 'Factura_' . preg_replace('/[^A-Za-z0-9]/', '', (string)$cab['alb_serie']) . '-' . (int)$cab['alb_num'] . '_' . $any . '.xsig' : '';
$sigMsg = ''; $sigOk = false; $sig = null; $sigAvis = '';
$llegirSig = function (array $f): string { ob_start(); pdf_enviar(['id' => (int)$f['id'], 'mida' => (int)$f['mida']]); return (string)ob_get_clean(); };
$env = $vista !== '' ? fac_enviada($any, $k) : null;   // 2.661: ja enviada per correu = no es pot canviar la signada
$acc = (string)($_POST['acc'] ?? '');
if ($vista !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') csrf_check();
if ($vista !== '' && $_SERVER['REQUEST_METHOD'] === 'POST' && $acc === 'pujar') {
    $u = $_FILES['sig'] ?? null;
    if ($env) $sigMsg = t('Aquesta factura ja s\'ha enviat signada al client: no es pot canviar. Fes una rectificativa.');
    elseif (!$u || ($u['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$u['tmp_name'])) $sigMsg = t('No s\'ha pogut pujar el fitxer.');
    elseif ((int)$u['size'] > EFAC_MAX) $sigMsg = t('El fitxer és massa gran (màxim 10 MB).');
    else {
        try { $ls = efac_llegir((string)file_get_contents((string)$u['tmp_name'])); } catch (RuntimeException $e) { $ls = null; $sigMsg = t($e->getMessage()); }
        if ($ls && !$ls['signada']) $sigMsg = t('Aquest fitxer no porta signatura. Puja el que ha fet Autofirma (acaba en .xsig).');
        elseif ($ls && (trim((string)$ls['numero_factura']) !== trim((string)$ll['numero_factura']) || abs((float)$ls['total'] - (float)$ll['total']) >= 0.005))
            $sigMsg = sprintf(t('Aquest fitxer és la factura %s de %s €, no aquesta.'), (string)$ls['numero_factura'], number_format((float)$ls['total'], 2, ',', '.'));
        elseif ($ls) {
            try { pdf_guardar($any, $nomSig, (string)$u['tmp_name']); registre('factura_signada', $k . ' (' . $any . ')'); $sigMsg = t('Factura signada desada.'); $sigOk = true; }
            catch (Throwable $e) { error_log('erpweb xsig desar: ' . $e->getMessage()); $sigMsg = t('No s\'ha pogut desar la factura signada al servidor.'); }
        }
    }
}
if ($vista !== '') {
    try { $sig = pdf_fila($any, $nomSig); if ($sig && ((int)$sig['tret'] || (int)$sig['mida'] <= 0)) $sig = null; } catch (Throwable $e) { error_log('erpweb xsig: ' . $e->getMessage()); $sig = null; }
    if ($sig && !empty($_GET['sig'])) {
        registre('factura_signada_baixar', $k . ' (' . $any . ')');
        header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $fitxerSig . '"'); header('Content-Length: ' . (int)$sig['mida']); header('X-Content-Type-Options: nosniff'); header('Cache-Control: no-store');
        pdf_enviar(['id' => (int)$sig['id'], 'mida' => (int)$sig['mida']]); exit;
    }
    // si la factura s'ha canviat després de signar-la, la signada ja no hi coincideix: s'avisa
    if ($sig) try { $ls = efac_llegir($llegirSig($sig)); if (abs((float)$ls['total'] - (float)$ll['total']) >= 0.005) $sigAvis = t('La factura s\'ha canviat després de signar-la: la signada desada ja no hi coincideix. Torna a baixar l\'XML, signa\'l i puja\'l.'); } catch (Throwable $e) {}
}
// 2.661 (l'usuari: pas 3 «la envías por email», pas 4 «queda bloqueada»): s'envia la signada desada, tal com és, adjunta al correu del client.
// Si s'envia bé, queda anotat (fac_env) i la factura ja no es pot modificar ni esborrar (factura.php). Es pot tornar a enviar (a una altra adreça).
$envMsg = ''; $envOk = false;
// 2.662 (l'usuari: «no da errores pero parece que no funciona»): sense compte de correu (Treballadors › Oficina o Botiga web) el correu sortia
// pel del servidor web, que no dona error però no arriba. Ara la factura signada només s'envia amb compte de correu, i diu des de quin.
require_once __DIR__ . '/inc/llistat.php';
$compte = $vista !== '' ? correu_compte() : null;
if ($vista !== '' && $_SERVER['REQUEST_METHOD'] === 'POST' && $acc === 'desbloquejar') {
    // 2.662: treure el bloqueig d'enviada (p. ex. un enviament que no ha arribat), només amb la llave maestra
    if (!es_maestra((string)($_POST['mestra'] ?? ''))) $envMsg = t('La clau mestra no és correcta.');
    else { fac_env_taula(); ex('DELETE FROM fac_env WHERE `any` = ? AND alb_clave = ?', [$any, $k]); registre('factura_signada_desbloq', $k . ' (' . $any . ')'); $env = null; $envOk = true; $envMsg = t('Bloqueig tret: la factura es torna a poder modificar.'); }
}
if ($vista !== '' && $_SERVER['REQUEST_METHOD'] === 'POST' && $acc === 'email') {
    $a = trim((string)($_POST['email'] ?? ''));
    if (!$sig) $envMsg = t('Primer puja la factura signada.');
    elseif ($sigAvis !== '') $envMsg = $sigAvis;
    elseif (!$compte) $envMsg = t('Falta el compte de correu: posa\'l a Treballadors › Oficina (servidor, port, compte i contrasenya).');
    else {
        $num = trim((string)$cab['alb_serie']) . '-' . (int)$cab['alb_num'];
        $em = ficha_empresa() ?? [];
        [$envOk, $envMsg] = correu_envia($a, t('Factura') . ' ' . $num . (!empty($em['em_nom']) ? ' · ' . $em['em_nom'] : ''),
            sprintf(t('Adjunta la factura %s del %s, de %s €, en format electrònic (Facturae) signada.'), $num, date('d/m/Y', (int)strtotime((string)$cab['alb_fec'])), number_format((float)$ll['total'], 2, ',', '.')),
            [[$fitxerSig, 'application/xml', $llegirSig($sig)]]);
        if ($envOk) {
            try { fac_env_taula(); ex('INSERT INTO fac_env (`any`, alb_clave, data, email, usuari) VALUES (?, ?, NOW(), ?, ?)', [$any, $k, mb_substr($a, 0, 200), mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 60) ?: null]); }
            catch (Throwable $e) { error_log('erpweb fac_env: ' . $e->getMessage()); }
            registre('factura_signada_email', $k . ' (' . $any . ') → ' . $a);
            $env = fac_enviada($any, $k);
        }
    }
}
$mailCli = trim((string)($cli['cli_mail'] ?? ''));

if ($x && $vista !== '' && !empty($_GET['raw'])) {
    $nom = 'Factura_' . preg_replace('/[^A-Za-z0-9]/', '', (string)$cab['alb_serie']) . '-' . (int)$cab['alb_num'] . '_' . $any . '.xml';
    registre('factura_electronica', $k . ' (' . $any . ')');
    header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $nom . '"'); header('Content-Length: ' . strlen($x['xml'])); header('X-Content-Type-Options: nosniff'); header('Cache-Control: no-store');
    echo $x['xml']; exit;
}
$on = ['empresa' => ['empresa.php', 'Obrir la fitxa de l\'empresa'], 'client' => ['clients.php?c=' . (int)($cab['alb_cli'] ?? 0), 'Obrir la fitxa del client'], 'factura' => ['factura.php?k=' . rawurlencode($k), 'Obrir la factura']];
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h(t('Factura electrònica (XML)')) ?></title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>">
<style>
html,body{height:100%;margin:0}body.docv{display:flex;flex-direction:column;background:#e9e5dc;color:#000}
.docb{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:6px 10px;background:#fff;border-bottom:1px solid #ddd}.docb b{margin-right:auto}
.docb a,.docb button,.efac a.bt{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border:1px solid #9fb3d6;border-radius:6px;background:#fff;color:#000;font:inherit;font-weight:600;cursor:pointer;text-decoration:none}.docb a.ok{background:#d7f5d9;border-color:#2e7d32}
.efw{flex:1;overflow:auto;padding:12px}.efac{max-width:900px;margin:0 auto 12px;background:#fff;padding:20px;border-radius:8px;color:#000}.efc{display:flex;flex-wrap:wrap;gap:24px;margin-bottom:16px}.efc>div{flex:1;min-width:180px}.efc small{display:block;color:#555}
.eft{overflow-x:auto}.efac table{border-collapse:collapse;width:100%}.efac th,.efac td{padding:5px 8px;border-bottom:1px solid #ddd;text-align:left}.efac .n{text-align:right;white-space:nowrap}.efac table.eftot{width:auto;margin:14px 0 14px auto}.efac tr.g td{font-weight:700;font-size:1.1em}
.efsig{padding:12px 20px}.efsig p{margin:8px 0}.efsig .sok{background:#d7f5d9;padding:6px 10px;border-radius:6px}.efsig .sko{background:#ffe1dc;padding:6px 10px;border-radius:6px}.efsig button.bt{display:inline-flex;padding:6px 12px;border:1px solid #2e7d32;border-radius:6px;background:#d7f5d9;color:#000;font:inherit;font-weight:600;cursor:pointer}
.efav{max-width:900px;margin:0 auto 10px;background:#fff3b0;padding:8px 12px;border-radius:6px;box-sizing:border-box}.efac li{margin:6px 0}
</style></head><body class="docv">
<div class="docb"><b><?= h(t('Factura electrònica (XML)') . ($cab ? ' · ' . $cab['alb_serie'] . '-' . $cab['alb_num'] : '')) ?></b>
<?php if ($vista !== ''): ?><a class="ok" href="efactura.php?k=<?= h(rawurlencode($k)) ?>&amp;raw=1" download>⬇ <?= h(t('Baixar l\'XML')) ?></a><button type="button" onclick="var p=document.getElementById('inf');p.hidden=!p.hidden">INF</button><?php endif; ?></div>
<div class="efw">
<?php if ($err !== ''): ?><p class="efav"><?= h($err) ?></p>
<?php elseif ($falta): ?><div class="efac"><h2 style="margin-top:0"><?= h(t('Abans s\'ha d\'arreglar això:')) ?></h2>
<?php foreach ($on as $qui => [$u, $txt]): $ms = array_filter($falta, fn($f) => $f[0] === $qui); if (!$ms) continue; ?><ul><?php foreach ($ms as $f) echo '<li>' . h(t($f[1])) . '</li>'; ?></ul><p><a class="bt" href="<?= h($u) ?>" target="_top"><?= h(t($txt)) ?></a></p><?php endforeach; ?></div>
<?php else: ?>
<div class="efac efsig"><b><?= h(t('Factura signada')) ?></b>
<?php if ($sigMsg !== ''): ?><p class="<?= $sigOk ? 'sok' : 'sko' ?>"><?= h(($sigOk ? '✔ ' : '✗ ') . $sigMsg) ?></p><?php endif; ?>
<?php if ($sigAvis !== ''): ?><p class="sko">⚠ <?= h($sigAvis) ?></p><?php endif; ?>
<?php if ($sig): ?><p><?= h(sprintf(t('Desada el %s.'), date('d/m/Y H:i', (int)strtotime((string)$sig['data'])))) ?> <a class="bt" href="efactura.php?k=<?= h(rawurlencode($k)) ?>&amp;sig=1" download>⬇ <?= h(t('Baixar la signada (.xsig)')) ?></a></p>
<?php else: ?><p><?= h(t('Encara no hi ha la factura signada. Quan l\'hagis signat amb Autofirma, puja-la aquí i quedarà desada amb la factura.')) ?></p><?php endif; ?>
<?php if (!$env): ?><form method="post" enctype="multipart/form-data" action="efactura.php?k=<?= h(rawurlencode($k)) ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="pujar">
<input type="file" name="sig" accept=".xsig,.xml" required> <button type="submit" class="bt"><?= h(t($sig ? 'Canviar la signada' : 'Desar la signada')) ?></button></form><?php endif; ?>
<?php if ($envMsg !== ''): ?><p class="<?= $envOk ? 'sok' : 'sko' ?>"><?= h(($envOk ? '✔ ' : '✗ ') . $envMsg) ?></p><?php endif; ?>
<?php if ($env): ?><p class="sok">🔒 <?= h(sprintf(t('Enviada signada el %s a %s. La factura ja no es pot modificar: per corregir-la, fes una rectificativa.'), date('d/m/Y H:i', (int)strtotime((string)$env['data'])), (string)$env['email'])) ?></p>
<details><summary><?= h(t('Treure el bloqueig (clau mestra)')) ?></summary><form method="post" action="efactura.php?k=<?= h(rawurlencode($k)) ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="desbloquejar">
<input type="text" name="mestra" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore placeholder="<?= h(t('Clau mestra')) ?>" style="-webkit-text-security:disc;padding:5px;font:inherit" required> <button type="submit" class="bt"><?= h(t('Treure el bloqueig')) ?></button></form></details><?php endif; ?>
<?php if ($sig && $sigAvis === ''): ?>
<?php if (!$compte): ?><p class="sko">⚠ <?= h(t('Falta el compte de correu: posa\'l a Treballadors › Oficina (servidor, port, compte i contrasenya).')) ?></p>
<?php else: // 2.665 (l'usuari): a dalt, qui l'envia (el treballador que ha entrat) i des de quin correu ?>
<p style="margin:10px 0 4px"><b><?= h(t('L\'envia')) ?>:</b> <?= h($compte['nom'] !== '' ? $compte['nom'] : t('Botiga web')) ?> · <?= h($compte['de']) ?></p>
<form method="post" action="efactura.php?k=<?= h(rawurlencode($k)) ?>" autocomplete="off" onsubmit="return confirm(<?= h(json_encode(t('Enviar la factura signada? Després ja no es podrà modificar.'))) ?>)"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="email">
<?= h(t('E-mail del client')) ?> <input type="email" name="email" value="<?= h($mailCli) ?>" autocomplete="off" required placeholder="<?= h(t('Escriu el correu')) ?>" style="width:min(320px,70vw);padding:5px;font:inherit"> <button type="submit" class="bt">✉ <?= h(t($env ? 'Tornar a enviar' : 'Enviar per e-mail')) ?></button>
<br><small><?= h($mailCli !== '' ? t('És el correu de la fitxa del client.') : t('El client no té correu a la fitxa: escriu-lo aquí.')) ?></small></form><?php endif; ?>
<?php endif; ?></div>
<div class="efac" id="inf" hidden><ol style="margin:0">
  <li><?= h(t('Comprova la factura i toca «Baixar l\'XML».')) ?></li>
  <li><?= h(t('Signa el fitxer amb el teu certificat: obre\'l amb Autofirma, el programa gratuït de l\'Administració. El certificat no surt del teu ordinador.')) ?></li>
  <li><?= h(t('Envia al client el fitxer signat (.xsig), no el que has baixat.')) ?></li>
  <li><?= h(t('Puja el fitxer signat a «Factura signada»: queda desat amb la factura i el pots tornar a baixar quan vulguis.')) ?></li>
  <li><?= h(t('Si després canvies la factura, torna a baixar i a signar l\'XML.')) ?></li></ol></div>
<?php foreach ($x['avisos'] as $a) echo '<p class="efav">⚠ ' . h(t($a)) . '</p>'; echo $vista; ?>
<?php endif; ?></div></body></html>
