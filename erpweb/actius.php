<?php
// Treballadors > Usuaris actius (22/11/2026, demanat per l'usuari): qui està connectat ara a l'Oficina, l'Obrador i les caixes de les botigues.
// Només l'administrador (llau mestra o permís de privacitat a la fitxa del treballador). Dades: taula `actius` (inc/app.php actiu_apuntar; tpvweb actiu_tpv).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
if (!es_administrador()) {
    http_response_code(403); head('Usuaris actius'); finestra('Usuaris actius', 'clients', [['sortir', 'Sortir', 'href:treballadors.php']]);
    echo '<p class="err">' . h(t('Només l\'administrador pot veure els usuaris actius.')) . '</p>'; finestra_fi(); foot(); exit;
}
actius_taula();
$minuts = in_array((int)($_GET['min'] ?? 15), [15, 60, 240], true) ? (int)($_GET['min'] ?? 15) : 15;   // actiu = s'ha mogut en aquests minuts
$files = []; $err = '';
try { $files = q('SELECT * FROM actius WHERE ult >= DATE_SUB(NOW(), INTERVAL ? MINUTE) ORDER BY app, tienda, terminal, ult DESC', [$minuts]); }
catch (Throwable $e) { error_log('erpweb actius.php: ' . $e->getMessage()); $err = motivo_bd($e); }
$botigues = f_opciones('t49ten', 'em_cod', 'em_nom');
$terms = terminals();
$treb = []; try { foreach (q('SELECT g_cod, g_des FROM trabajo') as $x) $treb[(int)$x['g_cod']] = (string)$x['g_des']; } catch (Throwable $e) {}
$nomsTpv = []; try { foreach (q('SELECT em_tie, em_tnum, em_des FROM terminal WHERE em_tpv = 1') as $x) $nomsTpv[(int)$x['em_tie'] . '-' . (int)$x['em_tnum']] = (string)$x['em_des']; } catch (Throwable $e) {}
$fa = function (string $d): string { $s = max(0, time() - strtotime($d)); return $s < 90 ? t('ara') : sprintf(t('fa %d min'), (int)round($s / 60)); };
$compte = ['OFI' => 0, 'OBR' => 0, 'TPV' => 0]; foreach ($files as $x) $compte[$x['app']] = ($compte[$x['app']] ?? 0) + 1;

head('Usuaris actius');
finestra('Usuaris actius', 'clients', [['txt', 'Actualitzar', 'href:actius.php?min=' . $minuts], ['sortir', 'Sortir', 'href:treballadors.php']], $err ? '<span class="err">' . h($err) . '</span>' : '');
?>
<div class="fila" style="gap:6px;margin:4px 0 8px;align-items:center">
 <b><?= h(t('Oficina')) ?>: <?= $compte['OFI'] ?> · <?= h(t('Obrador')) ?>: <?= $compte['OBR'] ?> · <?= h(t('Botigues')) ?>: <?= $compte['TPV'] ?></b>
 <span class="sp" style="flex:1"></span><span class="mut"><?= h(t('Actius en els darrers')) ?></span>
 <?php foreach ([15 => '15 min', 60 => '1 h', 240 => '4 h'] as $k => $tx) echo '<a class="btn' . ($k === $minuts ? '' : ' sec') . '" href="actius.php?min=' . $k . '">' . $tx . '</a>'; ?>
</div>
<div class="rej" style="max-height:none"><table><thead><tr><th><?= h(t('On')) ?></th><th><?= h(t('Usuari')) ?></th><th><?= h(t('Terminal')) ?></th><th><?= h(t('Aparell')) ?></th><th>IP</th><th><?= h(t('Entrada')) ?></th><th><?= h(t('Darrera activitat')) ?></th></tr></thead><tbody>
<?php foreach ($files as $x):
    $app = (string)$x['app']; $tie = (int)($x['tienda'] ?? 0); $ter = (int)($x['terminal'] ?? 0);
    $on = $app === 'TPV' ? t('Botiga') . ' ' . $tie . (isset($botigues[$tie]) ? ' · ' . $botigues[$tie] : '') : ($app === 'OBR' ? t('Obrador') : t('Oficina'));
    $nomT = $app === 'TPV' ? ($nomsTpv[$tie . '-' . $ter] ?? '') : ($terms[$ter] ?? '');
    $us = (string)($x['usuari'] ?? ''); if (!empty($x['treb']) && isset($treb[(int)$x['treb']])) $us = (int)$x['treb'] . ' ' . $treb[(int)$x['treb']]; ?>
 <tr<?= isset($_SESSION['act_id']) && $x['clau'] === $_SESSION['act_id'] ? ' class="on"' : '' ?>>
  <td><?= h($on) ?></td>
  <td><?= h($us !== '' ? $us : '—') ?></td>
  <td><?= $ter ? h($ter . ($nomT !== '' ? ' · ' . $nomT : '')) : '—' ?></td>
  <td><?= h((string)($x['aparell'] ?? '')) ?></td>
  <td><?= h((string)($x['ip'] ?? '')) ?></td>
  <td><?= h(date('d/m H:i', strtotime((string)$x['entrada']))) ?></td>
  <td><?= h($fa((string)$x['ult'])) ?></td>
 </tr>
<?php endforeach; if (!$files) echo '<tr><td colspan="7" class="mut">' . h(t('Ara no hi ha ningú connectat.')) . '</td></tr>'; ?>
</tbody></table></div>
<p class="mut"><?= h(t('Actiu = ha fet servir l\'Oficina o la caixa en aquest temps (s\'apunta com a molt un cop per minut). Qui tanca el navegador sense Sortir deixa de sortir quan passa el temps triat. La fila marcada ets tu.')) ?></p>
<?php finestra_fi(); foot();
