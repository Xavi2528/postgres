<?php
// Pantalla d'inici (dins del marc): dades de l'empresa i exercici.
require __DIR__ . '/inc/app.php';
require_login();
// Sessió de BOTIGA (des del TPV): «Sortir» de Fabricació / Compres torna a la caixa (Funcions)
if (!empty($_SESSION['botiga'])) { header('Cache-Control: no-store'); echo '<!doctype html><meta charset="utf-8"><title>fleca360</title><script>try { top.__deixaSortir(); } catch (e) {} top.location.replace("pont.php?sortir=1");</script><a href="pont.php?sortir=1" target="_top">TPV</a>'; exit; }
head('Inici');
$f = null; $err = '';
try { $f = ficha_empresa(); } catch (Throwable $e) { error_log('erpweb: ' . $e->getMessage()); $err = motivo_bd($e); }
?>
<?php // Com a FACWIN, la zona de treball buida; només s'hi posa un avís si la base no respon ?>
<?php if ($err): ?><div class="benvinguda"><p class="err"><?= h($err) ?></p></div>
<?php elseif (!$f): ?><div class="benvinguda"><p class="err">La base «<?= h(cfg('base')) ?>» no té la fitxa de l'empresa <?= h(empresa_actual()) ?> per a l'any <?= any_actual() ?> (taula <code>empresa</code>). Importa els fitxers de les taules globals.</p></div>
<?php else:
    // 2.86 (l'usuari, com FACWIN en entrar): avís de tarifes de venda fora del marge comercial (una vegada per sessió)
    if (empty($_SESSION['avis_incid'])) { $_SESSION['avis_incid'] = 1; require_once __DIR__ . '/inc/compres.php';
        if (($ni = compra_incid_compte()) > 0): ?><div class="benvinguda avisincid"><p class="err"><?= h(t('Tens TARIFES DE VENDA fora de marge comercial, ves a Magatzem,Incidències !!')) ?></p>
        <p><a class="bcopia" href="incidencies.php"><?= icona_f('compra', 16) ?> <?= h(t('Incidències Articles Compra')) ?> (<?= $ni ?>)</a></p></div><?php endif;
        // 2.92 (l'usuari): avís de l'assegurança de les furgonetes (vençuda o d'aquí a 30 dies)
        foreach (furgo_avisos() as $fa): ?><div class="benvinguda avisincid"><p class="err"><?= h(sprintf(t('L\'assegurança de la furgoneta %s (%s) venç el %s.'), (string)$fa['g_des'], (string)$fa['g_mat'], date('d/m/Y', strtotime((string)$fa['g_seg'])))) ?>
        <a class="bcopia" href="vehicles.php?t=veh"><?= h(t('Furgonetes')) ?></a></p></div><?php endforeach; } ?>
<?php endif; ?>
<?php foot();
