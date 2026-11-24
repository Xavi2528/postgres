<?php
// Treballadors > Usuaris actius (22/11/2026, demanat per l'usuari): qui està connectat ara a l'Oficina, l'Obrador i les caixes de les botigues.
// Només l'administrador (llau mestra o permís de privacitat a la fitxa del treballador). Dades: taula `actius` (inc/app.php actiu_apuntar; tpvweb actiu_tpv).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
// 25/11/2026 (l'usuari: la icona no sortia): «Treballadors actius» (?v=treb) el veu qui pot entrar a Treballadors; «Usuaris actius» (amb aparell i IP), només l'administrador
$potTreb = es_administrador() || pot_entrar('treballadors.php');
if (!es_administrador() && !(($_GET['v'] ?? '') === 'treb' && $potTreb)) {
    http_response_code(403); head('Usuaris actius'); finestra('Usuaris actius', 'clients', [['sortir', 'Sortir', 'href:treballadors.php']]);
    echo '<p class="err">' . h(t('Només l\'administrador pot veure els usuaris actius.')) . '</p>'; finestra_fi(); foot(); exit;
}
actius_taula();
// 25/11/2026 (l'usuari): s'hi entra amb la icona de Treballadors o de Terminal; Sortir hi torna. Filtre Botiga / Oficina / Obrador (?app=)
$de = in_array($_GET['de'] ?? '', ['treballadors', 'terminal'], true) ? (string)$_GET['de'] : 'treballadors';
$fApp = in_array($_GET['app'] ?? '', ['TPV', 'OFI', 'OBR'], true) ? (string)$_GET['app'] : '';
$qs = fn(array $p): string => 'actius.php?' . http_build_query(array_filter($p + ['de' => $de], fn($v) => $v !== '' && $v !== null));
/** Botons Totes · Botiga · Oficina · Obrador. */
$filtre = function (array $p) use ($fApp, $qs): string {
    $o = '<span class="mut">' . h(t('Mostrar')) . ':</span> ';
    foreach (['' => 'Tots', 'TPV' => 'Botiga', 'OFI' => 'Oficina', 'OBR' => 'Obrador'] as $k => $tx)
        $o .= '<a class="btn' . ($k === $fApp ? '' : ' sec') . '" href="' . h($qs($p + ['app' => $k])) . '">' . h(t($tx)) . '</a> ';
    return $o;
};
// ---- TREBALLADORS ACTIUS (?v=treb, 22/11/2026): qui treballa ara: botiga (presència fitxada a la caixa, t13tra.g_act) i Oficina/Obrador (sessió oberta) ----
if (($_GET['v'] ?? '') === 'treb') {
    $files = []; $err = '';
    try {
        try { $pres = q('SELECT tienda, g_cod, g_des, g_fec, g_hore FROM t13tra WHERE g_act = 1 AND g_baja IS NULL ORDER BY tienda, g_hore'); }
        catch (Throwable $e) { $pres = q('SELECT NULL tienda, g_cod, g_des, g_fec, g_hore FROM t13tra WHERE g_act = 1 AND g_baja IS NULL ORDER BY g_hore'); }   // base sense columna tienda
        $ja = [];
        foreach ($pres as $x) { $files[] = ['on' => 'TPV', 'tie' => (int)($x['tienda'] ?? 0), 'nom' => (int)$x['g_cod'] . ' ' . trim((string)$x['g_des']), 'ent' => trim((string)$x['g_fec']) . ' ' . (string)$x['g_hore']];
            $ja[(int)($x['tienda'] ?? 0) . '-' . (int)$x['g_cod']] = 1; }
        // 25/11/2026 (l'usuari): també qui té la caixa oberta a una botiga (sessió, darreres 16 h) encara que no hagi fitxat
        foreach (q("SELECT tienda, treb, usuari, MIN(entrada) ent FROM actius WHERE app = 'TPV' AND ult >= DATE_SUB(NOW(), INTERVAL 16 HOUR) GROUP BY tienda, treb, usuari ORDER BY ent") as $x) {
            if (!empty($x['treb']) && isset($ja[(int)$x['tienda'] . '-' . (int)$x['treb']])) continue;
            $files[] = ['on' => 'TPV', 'tie' => (int)($x['tienda'] ?? 0), 'treb' => (int)($x['treb'] ?? 0), 'nom' => (string)($x['usuari'] ?? ''), 'ent' => (string)$x['ent']];
        }
        // Oficina i Obrador: una línia per persona (la primera entrada de les sessions que encara es mouen, darreres 4 h)
        foreach (q("SELECT app, treb, usuari, MIN(entrada) ent FROM actius WHERE app IN ('OFI', 'OBR') AND ult >= DATE_SUB(NOW(), INTERVAL 4 HOUR) GROUP BY app, treb, usuari ORDER BY app, ent") as $x)
            $files[] = ['on' => (string)$x['app'], 'tie' => 0, 'treb' => (int)($x['treb'] ?? 0), 'nom' => (string)($x['usuari'] ?? ''), 'ent' => (string)$x['ent']];
    } catch (Throwable $e) { error_log('erpweb actius.php treb: ' . $e->getMessage()); $err = motivo_bd($e); }
    $botigues = f_opciones('t49ten', 'em_cod', 'em_nom');
    $treb = []; try { foreach (q('SELECT g_cod, g_des FROM trabajo') as $x) $treb[(int)$x['g_cod']] = (string)$x['g_des']; } catch (Throwable $e) {}
    $n = ['TPV' => 0, 'OFI' => 0, 'OBR' => 0]; foreach ($files as $x) $n[$x['on']]++;
    if ($fApp !== '') $files = array_values(array_filter($files, fn($x) => $x['on'] === $fApp));
    // per nom: les línies d'una mateixa persona (p. ex. a l'Oficina i a una botiga) surten juntes
    foreach ($files as &$x) if (!empty($x['treb']) && isset($treb[$x['treb']])) $x['nom'] = $x['treb'] . ' ' . $treb[$x['treb']]; unset($x);
    usort($files, fn($a, $b) => strcasecmp(preg_replace('/^\d+\s*/', '', $a['nom']), preg_replace('/^\d+\s*/', '', $b['nom'])) ?: strcmp(trim($a['ent']), trim($b['ent'])));
    head('Treballadors actius');
    finestra('Treballadors actius', 'treb_actius', array_values(array_filter([['txt', 'Actualitzar', 'href:' . $qs(['v' => 'treb', 'app' => $fApp])], es_administrador() ? ['clients', 'Usuaris actius', 'href:' . $qs(['app' => $fApp])] : null, ['sortir', 'Sortir', 'href:' . $de . '.php']])), $err ? '<span class="err">' . h($err) . '</span>' : '');
    echo '<div class="fila" style="gap:6px;margin:4px 0 8px;align-items:center"><b>' . h(t('Botigues')) . ': ' . $n['TPV'] . ' · ' . h(t('Oficina')) . ': ' . $n['OFI'] . ' · ' . h(t('Obrador')) . ': ' . $n['OBR'] . '</b><span class="sp" style="flex:1"></span>' . $filtre(['v' => 'treb']) . '</div>';
    echo '<div class="rej" style="max-height:none"><table><thead><tr><th>' . h(t('Botiga')) . ' / ' . h(t('Oficina')) . '</th><th>' . h(t('Nom')) . '</th><th>' . h(t('Hora d\'entrada')) . '</th></tr></thead><tbody>';
    foreach ($files as $x) {
        $on = $x['on'] === 'TPV' ? t('Botiga') . ' ' . $x['tie'] . (isset($botigues[$x['tie']]) ? ' · ' . $botigues[$x['tie']] : '') : ($x['on'] === 'OBR' ? t('Obrador') : t('Oficina'));
        $nom = $x['nom']; if (!empty($x['treb']) && isset($treb[$x['treb']])) $nom = $x['treb'] . ' ' . $treb[$x['treb']];
        $ts = strtotime(trim($x['ent'])); $hora = $ts ? (date('Y-m-d', $ts) === date('Y-m-d') ? date('H:i', $ts) : date('d/m H:i', $ts)) : '';
        echo '<tr><td>' . h($on) . '</td><td>' . h($nom !== '' ? $nom : '—') . '</td><td>' . h($hora) . '</td></tr>';
    }
    if (!$files) echo '<tr><td colspan="3" class="mut">' . h(t('Ara no hi ha ningú treballant.')) . '</td></tr>';
    echo '</tbody></table></div><p class="mut">' . h(t('Botiga: les dependentes que han fitxat l\'entrada a la caixa (Presència) i encara no la sortida, i qui té la caixa oberta. Oficina i Obrador: qui hi ha entrat i encara hi és (darreres 4 h). Si l\'hora d\'entrada no és d\'avui, surt la data: potser es van oblidar de fitxar la sortida.')) . '</p>';
    finestra_fi(); foot(); exit;
}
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
if ($fApp !== '') $files = array_values(array_filter($files, fn($x) => $x['app'] === $fApp));

head('Usuaris actius');
finestra('Usuaris actius', 'clients', [['txt', 'Actualitzar', 'href:' . $qs(['min' => $minuts, 'app' => $fApp])], ['txt', 'Treballadors actius', 'href:' . $qs(['v' => 'treb', 'app' => $fApp])], ['sortir', 'Sortir', 'href:' . $de . '.php']], $err ? '<span class="err">' . h($err) . '</span>' : '');
?>
<div class="fila" style="gap:6px;margin:4px 0 8px;align-items:center;flex-wrap:wrap">
 <b><?= h(t('Botigues')) ?>: <?= $compte['TPV'] ?> · <?= h(t('Oficina')) ?>: <?= $compte['OFI'] ?> · <?= h(t('Obrador')) ?>: <?= $compte['OBR'] ?></b>
 <span class="sp" style="flex:1"></span><?= $filtre(['min' => $minuts]) ?>
 <span class="mut" style="margin-left:10px"><?= h(t('Actius en els darrers')) ?></span>
 <?php foreach ([15 => '15 min', 60 => '1 h', 240 => '4 h'] as $k => $tx) echo '<a class="btn' . ($k === $minuts ? '' : ' sec') . '" href="' . h($qs(['min' => $k, 'app' => $fApp])) . '">' . $tx . '</a>'; ?>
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
