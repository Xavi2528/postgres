<?php
// 2.565: SII (Empresa › Impostos › Preparar l'enviament). Llista de factures emeses, tiquets i factures rebudes entre dues dates: què es pot enviar i què falta.
// Baixar = l'XML per revisar-lo. Enviar = només amb el SII marcat (llave maestra), el certificat al servidor i, de moment, a l'entorn de PROVES d'Hisenda.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/factura.php';
require __DIR__ . '/inc/sii.php';
require_login(); @set_time_limit(180);
$D = fn($s, $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$s) && strtotime((string)$s) ? (string)$s : $d;
$ahir = date('Y-m-d', strtotime('-1 day')); $des = $D($_GET['des'] ?? '', date('Y-m-d', strtotime('-4 days'))); $fins = min($D($_GET['fins'] ?? '', $ahir), $ahir);   // avui encara s'hi venen tiquets
$ll = ($_GET['ll'] ?? 'E') === 'R' ? 'R' : 'E'; $AQ = "sii.php?ll=$ll&des=$des&fins=$fins"; $err = ''; $msg = ''; $files = []; $emp = (string)empresa_actual(); $nif = ''; $e = []; $potEnviar = false;
try {
    if (!pot_entrar('llibreiva.php')) throw new RuntimeException('No tens permís per entrar aquí.');
    if (!veu_serie()) throw new RuntimeException('El SII porta totes les sèries: l\'ha de fer un usuari amb permís per veure-les totes.');
    if ($des > $fins) throw new RuntimeException('La primera data és posterior a l\'última.');
    if ((strtotime($fins) - strtotime($des)) > 93 * 86400) throw new RuntimeException('Com a màxim, tres mesos de cop.');
    fiscal_taula(); sii_taula(); $e = q1('SELECT * FROM empresa WHERE em_cod = ? ORDER BY CAST(em_any AS UNSIGNED) DESC LIMIT 1', [$emp]) ?? [];
    $nif = sii_nif((string)($e['em_dni'] ?? ''), 'El NIF de l\'empresa falta o no és correcte.'); $nom = sii_nom(fiscal_nom($e), 'Falta el titular de l\'empresa.');
    $cert = fiscal_certificat($emp); $potEnviar = !empty($e['em_sii']) && $cert !== null;
    $files = sii_llista($ll, $nif, $des, $fins); $bons = array_values(array_filter($files, fn($x) => $x['reg'] !== null));
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check(); if (!$potEnviar) throw new RuntimeException('Per enviar cal marcar el SII (Empresa › Impostos) i tenir el certificat al servidor.');
        if ((int)(q1("SELECT GET_LOCK('f360_sii', 0) x")['x'] ?? 0) !== 1) throw new RuntimeException('Ja s\'està enviant des d\'un altre lloc.');
        try { $n = sii_envia($ll, $nom, $nif, sii_llista($ll, $nif, $des, $fins), fn($u, $x) => sii_post($u, $x, $cert)); } finally { q1("SELECT RELEASE_LOCK('f360_sii') x"); }
        registre('sii_enviar', sii_entorn() . ' ' . $ll . " $des $fins: {$n['C']} + {$n['A']} acceptats, {$n['I']} rebutjats"); header("Location: $AQ&c={$n['C']}&a={$n['A']}&i={$n['I']}"); exit;
    }
    if (!empty($_GET['raw']) && $bons) {
        registre('sii_baixar', "$ll $des $fins"); header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="SII_' . ($ll === 'E' ? 'emitidas' : 'recibidas') . "_{$des}_$fins.xml\""); header('Cache-Control: no-store');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . sii_xml($ll, $nom, $nif, array_column($bons, 'reg')); exit;
    }
} catch (Throwable $x) { if (!$x instanceof RuntimeException || $x instanceof PDOException) error_log('erpweb sii: ' . $x->getMessage()); $err = $x instanceof PDOException ? motivo_bd($x) : ($x instanceof RuntimeException ? $x->getMessage() : 'No s\'ha pogut preparar el SII.'); }
if (isset($_GET['c'])) $msg = sprintf(t('Acceptats: %d · Acceptats amb errors: %d · Rebutjats: %d'), (int)$_GET['c'], (int)($_GET['a'] ?? 0), (int)($_GET['i'] ?? 0));
$mals = count(array_filter($files, fn($x) => $x['reg'] === null)); $pend = count(array_filter($files, fn($x) => $x['reg'] && in_array($x['estat'], ['', 'I', 'M'], true))); $eur = fn($v) => number_format((float)$v, 2, ',', '.');
$EST = ['' => 'Per enviar', 'C' => 'Acceptat', 'A' => 'Acceptat amb errors', 'I' => 'Rebutjat', 'M' => 'Canviat després d\'enviar-lo'];
head('SII');
finestra('SII', 'llistat', [['inf', 'INF', 'id:infb'], ['sortir', 'Sortir', 'href:empresa.php?fitxa=1']], ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : ''));
?>
<style>.sii{color:#000}.sii .bar{display:flex;flex-wrap:wrap;gap:8px;align-items:end;margin:8px 0}.sii .bar a,.sii .bar button{color:#000;background:#eef3fb;border:1px solid #9fb3d6;border-radius:8px;padding:8px 14px;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}.sii .bar a.on{background:#bcd6ff}.sii .bar button:disabled{opacity:.5;cursor:default}
.sii .prova{background:#fff3b0;padding:6px 10px;border-radius:6px;font-weight:700}.sii .t{overflow:auto}.sii table{border-collapse:collapse;width:100%;background:#fff}.sii th,.sii td{padding:5px 8px;border-bottom:1px solid #dde4ee;text-align:left;color:#000}.sii th{background:#dde9fa}.sii .n{text-align:right;white-space:nowrap}.sii tr.mal td{background:#ffe3e0}.sii tr.be td{background:#e6f6e7}
#infp{background:#fffbe6;border:1px solid #e0c96a;border-radius:6px;padding:8px 12px}</style>
<div class="sii">
<div id="infp" hidden><ul>
 <li><?= h(t('Emeses: les factures, les rectificatives i els tiquets de caixa (un resum per botiga, Z i dia). Rebudes: les factures de compra, per la data de registre.')) ?></li>
 <li><?= h(t('En vermell, el que no es pot enviar i per què. Arregla-ho a la seva fitxa i torna a entrar aquí.')) ?></li>
 <li><?= h(t('L\'IVA dels tiquets és el que té ara la fitxa de cada article.')) ?></li>
 <li><?= h(t('Baixar l\'XML no envia res: és per revisar-lo amb el gestor.')) ?></li>
 <li><?= h(t('Encara no es preparen: compres a l\'estranger, operacions sense IVA i documents esborrats després d\'enviar-los.')) ?></li></ul></div>
<?php if (!SII_REAL): ?><p class="prova"><?= h(t('EN PROVES: el que s\'envia va a l\'entorn de proves d\'Hisenda i no té cap valor.')) ?></p><?php endif; ?>
<form class="bar" method="get" data-no-pregunta><input type="hidden" name="ll" value="<?= $ll ?>">
 <a class="<?= $ll === 'E' ? 'on' : '' ?>" href="sii.php?ll=E&amp;des=<?= $des ?>&amp;fins=<?= $fins ?>"><?= h(t('Emeses')) ?></a><a class="<?= $ll === 'R' ? 'on' : '' ?>" href="sii.php?ll=R&amp;des=<?= $des ?>&amp;fins=<?= $fins ?>"><?= h(t('Rebudes')) ?></a>
 <label><?= h(t('Des de')) ?> <input type="date" name="des" value="<?= h($des) ?>"></label><label><?= h(t('Fins a')) ?> <input type="date" name="fins" value="<?= h($fins) ?>"></label><button type="submit"><?= h(t('Veure')) ?></button></form>
<?php if ($files): ?>
<div class="bar"><b><?= h(sprintf(t('%d documents · %d per enviar · %d per arreglar'), count($files), $pend, $mals)) ?></b>
 <?php if ($mals < count($files)): ?><a href="<?= h($AQ) ?>&amp;raw=1" download>⬇ <?= h(t('Baixar l\'XML')) ?></a><?php endif; ?>
 <form method="post" action="<?= h($AQ) ?>" data-no-pregunta style="display:inline" onsubmit="this.querySelector('button').disabled=true"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><button type="submit"<?= $potEnviar && $pend ? '' : ' disabled' ?>><?= h(t(SII_REAL ? 'Enviar a Hisenda' : 'Enviar a proves')) ?></button></form>
 <?php if (!$potEnviar): ?><span><?= h(t('Per enviar cal marcar el SII (Empresa › Impostos) i tenir el certificat al servidor.')) ?></span><?php endif; ?></div>
<div class="t"><table><thead><tr><th><?= h(t('Data')) ?></th><th><?= h(t('Document')) ?></th><th><?= h(t('Nom')) ?></th><th class="n"><?= h(t('Total')) ?></th><th><?= h(t('Estat')) ?></th></tr></thead><tbody>
<?php usort($files, fn($a, $b) => ($a['reg'] !== null) <=> ($b['reg'] !== null) ?: strcmp($a['data'], $b['data']));
foreach ($files as $x) echo '<tr class="' . ($x['reg'] === null || $x['estat'] === 'I' ? 'mal' : ($x['estat'] === 'C' ? 'be' : '')) . '"><td>' . h(date('d/m/Y', (int)strtotime($x['data']))) . '</td><td>' . h($x['doc']) . '</td><td>' . h($x['nom']) . '</td><td class="n">' . $eur($x['total']) . '</td><td>'
    . h($x['reg'] === null ? t($x['err']) : t($EST[$x['estat']]) . ($x['error'] !== '' ? ': ' . $x['error'] : '')) . '</td></tr>'; ?>
</tbody></table></div>
<?php elseif ($err === ''): ?><p><?= h(t('No hi ha cap document entre aquestes dates.')) ?></p><?php endif; ?>
</div>
<script>document.getElementById('infb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('infp'); p.hidden = !p.hidden; };</script>
<?php finestra_fi(); foot();
