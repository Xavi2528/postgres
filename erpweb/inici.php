<?php
// Pantalla d'inici (dins del marc): dades de l'empresa i exercici.
require __DIR__ . '/inc/app.php';
require_login();
// Sessió de BOTIGA (des del TPV): «Sortir» de Fabricació / Compres torna a la caixa (Funcions)
if (!empty($_SESSION['botiga'])) { header('Cache-Control: no-store'); echo '<!doctype html><meta charset="utf-8"><title>fleca360</title><script>try { top.__deixaSortir(); } catch (e) {} top.location.replace("pont.php?sortir=1");</script><a href="pont.php?sortir=1" target="_top">TPV</a>'; exit; }
// 2.351: l'avís de la nit dels missatges no llegits (incidències dels dies ja acabats)
try { require_once __DIR__ . '/inc/missatges.php'; msg_revisar_dies(); } catch (Throwable $e) { error_log('erpweb inici missatges: ' . $e->getMessage()); }
head('Inici');
$f = null; $err = ''; $msgSeg = '';
try { $f = ficha_empresa(); } catch (Throwable $e) { error_log('erpweb: ' . $e->getMessage()); $err = motivo_bd($e); }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['acc'] ?? '') === 'vig_vist' && !empty($_SESSION['mestra'])) { csrf_check(); require_once __DIR__ . '/inc/vigila.php'; vig_marca_vist((int)($_POST['vmax'] ?? 0)); }   // 2.926
// 2.99 (l'usuari): assegurança de la furgoneta: el dia que venç es pregunta si ja s'ha fet; Sí → passa a l'any següent
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['acc'] ?? '') === 'seg_fet') {
    csrf_check(); require_once __DIR__ . '/inc/compres.php';
    $mt = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string)($_POST['mat'] ?? '')));
    try { ex('UPDATE vehiculo SET g_seg = DATE_ADD(g_seg, INTERVAL 1 YEAR) WHERE g_mat = ? AND g_seg IS NOT NULL', [$mt]);
          $nv = q1('SELECT g_des, g_seg FROM vehiculo WHERE g_mat = ?', [$mt]);
          registre('furgo_assegurança', "$mt renovada fins " . ($nv['g_seg'] ?? ''));
          if ($nv) $msgSeg = sprintf(t('Assegurança de %s anotada: el proper venciment és el %s.'), (string)$nv['g_des'], date('d/m/Y', strtotime((string)$nv['g_seg']))); }
    catch (Throwable $e) { error_log('erpweb seg: ' . $e->getMessage()); }
}
?>
<?php // Com a FACWIN, la zona de treball buida; només s'hi posa un avís si la base no respon ?>
<?php if ($err): ?><div class="benvinguda"><p class="err"><?= h($err) ?></p></div>
<?php elseif (!$f): ?><div class="benvinguda"><p class="err">La base «<?= h(cfg('base')) ?>» no té la fitxa de l'empresa <?= h(empresa_actual()) ?> per a l'any <?= any_actual() ?> (taula <code>empresa</code>). Importa els fitxers de les taules globals.</p></div>
<?php else:
    // 2.86 (l'usuari, com FACWIN en entrar): avís de tarifes de venda fora del marge comercial (una vegada per sessió)
    if (empty($_SESSION['avis_incid'])) { $_SESSION['avis_incid'] = 1; require_once __DIR__ . '/inc/compres.php';
        if (($ni = compra_incid_compte()) > 0): ?><div class="benvinguda avisincid"><p class="err"><?= h(t('Tens TARIFES DE VENDA fora de marge comercial, ves a Magatzem,Incidències !!')) ?></p>
        <p><a class="bcopia" href="incidencies.php"><?= icona_f('compra', 16) ?> <?= h(t('Incidències Articles Compra')) ?> (<?= $ni ?>)</a></p></div><?php endif; }
    // 2.566 (l'usuari: «aviso de vigilancia»): VeriFactu, a partir de l'agost de 2028 i fins que funcioni (una vegada per sessió i empresa)
    if (empty($_SESSION['avis_vf'][empresa_actual()]) && pot_entrar('empresa.php')) { $_SESSION['avis_vf'][empresa_actual()] = 1; require_once __DIR__ . '/inc/fiscal.php';
        if (in_array($vig = fiscal_vigila($f), ['ara', 'tard'], true)): ?><div class="benvinguda avisincid"><p class="err">⏰ <?= h(fiscal_vigila_text($vig)) ?></p>
        <p><a class="bcopia" href="empresa.php?fitxa=1"><?= h(t('Empresa')) ?></a></p></div><?php endif; }
    // 2.99 (l'usuari): «només ha d'avisar el dia que compleix i preguntar si ja s'ha fet, sí o no, i passa al següent any»
    // (una vegada per sessió; amb «No» es tornarà a preguntar la propera vegada que s'entri)
    if ($msgSeg !== '') echo '<div class="benvinguda"><p class="okmsg">' . h($msgSeg) . '</p></div>';
    // 2.926 (l'usuari: «un aviso que me has de dar a mí cuando yo entre; solo en mi persona»): ratxes de desar albarans massa ràpides, només amb la llave maestra
    if (!empty($_SESSION['mestra'])) { try { require_once __DIR__ . '/inc/vigila.php'; [$vR, $vMax] = vig_ratxes();
        if ($vR): ?><div class="benvinguda avisincid avisvig"><p class="err">⚡ <?= h(t('Avís: s\'han desat albarans massa de pressa (més de 5 en 1 minut). Una persona no ho fa tan ràpid: pot ser un programa.')) ?></p>
        <table class="llista" style="margin:6px 0"><tr><th><?= h(t('Usuari')) ?></th><th><?= h(t('Dia')) ?></th><th><?= h(t('De')) ?></th><th><?= h(t('A')) ?></th><th class="n"><?= h(t('Desats')) ?></th><th><?= h(t('Terminal')) ?></th><th><?= h(t('Pantalla')) ?></th></tr>
        <?php foreach (array_slice($vR, 0, 30) as [$u, $i0, $i1, $nn, $te, $pg]) echo '<tr><td><b>' . h($u) . '</b></td><td>' . h(date('d/m/Y', strtotime($i0))) . '</td><td>' . h(substr($i0, 11, 8)) . '</td><td>' . h(substr($i1, 11, 8)) . '</td><td class="n"><b>' . (int)$nn . '</b></td><td>' . h((string)($te ?? '')) . '</td><td>' . h(implode(', ', array_map(fn($k, $v) => $k . ' ×' . $v, array_keys($pg), $pg))) . '</td></tr>'; ?></table>
        <form method="post" class="fila"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="vig_vist"><input type="hidden" name="vmax" value="<?= (int)$vMax ?>">
          <button class="bcopia"><?= icona_f('ok', 16) ?> <?= h(t('Vist (no tornar a avisar d\'aquestes)')) ?></button>
          <a class="bcopia" href="registre.php"><?= h(t('Registre d\'activitat')) ?></a></form></div><?php endif;
    } catch (Throwable $e) { error_log('erpweb inici vigila: ' . $e->getMessage()); } }
    if (empty($_SESSION['avis_seg']) || $msgSeg !== '') { $_SESSION['avis_seg'] = 1; require_once __DIR__ . '/inc/compres.php';
        foreach (furgo_avisos() as $fa): ?><div class="benvinguda avisincid avisseg"><p class="err"><?= h(sprintf(t('Avui venç l\'assegurança de la furgoneta %s (%s). Ja s\'ha fet?'), (string)$fa['g_des'], (string)$fa['g_mat'])) ?>
          <?= $fa['g_seg'] < date('Y-m-d') ? '<small>(' . h(t('venia el')) . ' ' . h(date('d/m/Y', strtotime((string)$fa['g_seg']))) . ')</small>' : '' ?></p>
        <form method="post" class="fila"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="seg_fet"><input type="hidden" name="mat" value="<?= h((string)$fa['g_mat']) ?>">
          <button class="bcopia"><?= icona_f('ok', 16) ?> <?= h(t('Sí, ja està fet (passa a l\'any que ve)')) ?></button>
          <button type="button" class="bcopia" onclick="this.closest('.avisseg').remove()"><?= icona_f('esborrar', 16) ?> <?= h(t('No, encara no')) ?></button></form></div><?php endforeach; } ?>
<?php endif; ?>
<?php if (menu_franges()) { try { require_once __DIR__ . '/inc/franges.php'; franges_menu(); } catch (Throwable $e) { error_log('erpweb franges: ' . $e->getMessage()); } }   // 2.594: el menú central per franges, sota els avisos ?>
<?php // 2.519: els PDF de la carpeta d'abans es van copiant sols a la base (uns segons cada vegada) fins que no en queda cap
if (!$err && $f && empty($_SESSION['pdf_copiat'][empresa_actual()]) && pot_entrar('pdfs.php')) {
    try { require_once __DIR__ . '/inc/pdf.php';
        if (!pdf_copia_sola(pdf_pendents())) $_SESSION['pdf_copiat'][empresa_actual()] = 1;
        else echo '<script>(function seg() { var fd = new FormData(); fd.append("csrf", ' . json_encode(csrf()) . '); fd.append("accio", "copiar"); fd.append("sol", "1");
fetch("pdfs.php", { method: "POST", body: fd, credentials: "same-origin" }).then(function (r) { return r.json(); }).then(function (d) { if (d.ok && d.fets && d.queden) setTimeout(seg, 500); }).catch(function () {}); })();</script>';
    } catch (Throwable $e) { error_log('erpweb inici pdf: ' . $e->getMessage()); }
} ?>
<?php foot();
