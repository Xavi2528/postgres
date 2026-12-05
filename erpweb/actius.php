<?php
// Treballadors > Usuaris actius (22/11/2026, demanat per l'usuari): qui està connectat ara a l'Oficina, l'Obrador i les caixes de les botigues.
// Només l'administrador (llau mestra o permís de privacitat a la fitxa del treballador). Dades: taula `actius` (inc/app.php actiu_apuntar; tpvweb actiu_tpv).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
// 25/11/2026 (l'usuari: la icona no sortia): «Treballadors actius» (?v=treb) el veu qui pot entrar a Treballadors; «Usuaris actius» (amb aparell i IP), només l'administrador
$potTreb = es_administrador() || pot_entrar('treballadors.php');
if (!es_administrador() && !(($_GET['v'] ?? '') === 'treb' && $potTreb)) {
    http_response_code(403); head('Usuaris actius'); finestra('Usuaris actius', 'clients', [['sortir', 'Sortir', 'href:inici.php']]);
    echo '<p class="err">' . h(t('Només l\'administrador pot veure els usuaris actius.')) . '</p>'; finestra_fi(); foot(); exit;
}
actius_taula();
// 25/11/2026 (l'usuari): s'hi entra amb la icona de Treballadors o de Terminal; Sortir hi torna. Filtre Botiga / Oficina / Obrador (?app=)
// 25/11/2026 (l'usuari): Sortir torna sempre al menú (inici)
$de = 'inici';
$fApp = in_array($_GET['app'] ?? '', ['TPV', 'OFI', 'OBR'], true) ? (string)$_GET['app'] : '';
$qs = fn(array $p): string => 'actius.php?' . http_build_query(array_filter($p, fn($v) => $v !== '' && $v !== null));
// ---- TANCAR LA SESSIÓ d'un usuari (25/11/2026, l'usuari): s'esborra la seva fila d'actius i aquella caixa, Oficina o Obrador en surt a la
//      següent cosa que faci (inc/app.php actiu_apuntar, tpvweb actiu_tpv). La pròpia sessió no es tanca des d'aquí.
$msgT = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['tancar'])) {
    csrf_check();
    $tornar = (string)($_POST['tornar'] ?? ''); if (!preg_match('/^actius\.php(\?[A-Za-z0-9=&_%-]*)?$/', $tornar)) $tornar = 'actius.php';
    if (!$potTreb) { http_response_code(403); exit; }
    $jo = (string)($_SESSION['act_id'] ?? '');
    $clau = (string)($_POST['clau'] ?? ''); $app = (string)($_POST['app'] ?? ''); $tr = (int)($_POST['treb'] ?? 0); $tie = (int)($_POST['tie'] ?? 0); $us = mb_substr(trim((string)($_POST['usuari'] ?? '')), 0, 40);
    $n = 0;
    try {
        if ($clau !== '' && es_administrador()) $n = ex('DELETE FROM actius WHERE clau = ? AND clau <> ?', [$clau, $jo]);   // una sessió concreta (Usuaris actius)
        elseif (in_array($app, ['TPV', 'OFI', 'OBR'], true) && ($tr > 0 || $us !== '')) {                               // totes les d'aquell usuari en aquell lloc
            $w = 'app = ? AND clau <> ?'; $p = [$app, $jo];
            if ($tr > 0) { $w .= ' AND treb = ?'; $p[] = $tr; } else { $w .= ' AND treb IS NULL AND usuari = ?'; $p[] = $us; }
            if ($app === 'TPV') { $w .= ' AND tienda = ?'; $p[] = $tie; }
            $n = ex("DELETE FROM actius WHERE $w", $p);
        }
        registre('tancar_sessio', $app . ($tie ? ' botiga ' . $tie : '') . ' · ' . ($tr ?: $us) . ' · ' . $n . ' sessions');
    } catch (Throwable $e) { error_log('erpweb tancar sessio: ' . $e->getMessage()); $n = -1; }
    // 2.434 (l'usuari: «ara diu que no hi són però no els treu del llistat»): a Treballadors actius, les de botiga surten pel FITXATGE
    // (t13tra.g_act = 1), no per una sessió: «Tancar sessió» també els fitxa la SORTIDA, com la caixa (t60pres + g_act = 0).
    // Entrada d'avui → sortida ara; entrada d'un altre dia (es van oblidar de fitxar) → surt sense apuntar hores (com Utilitats de la caixa).
    $fx = 0;
    if ($n >= 0 && $app === 'TPV' && $tr > 0 && $tie > 0) {
        try {
            $t = q1('SELECT g_des, g_fec, g_hore FROM t13tra WHERE tienda = ? AND g_cod = ? AND g_act = 1', [$tie, $tr]);
            if ($t) {
                $avui = !empty($t['g_fec']) && substr((string)$t['g_fec'], 0, 10) === date('Y-m-d') && !empty($t['g_hore']);
                db()->beginTransaction();
                if ($avui) ex('INSERT INTO t60pres (tienda, `any`, g_cod, g_fec, g_hore, g_hors, g_des) VALUES (?,?,?,?,?,?,?)',
                              [$tie, (int)date('Y'), $tr, date('Y-m-d'), (string)$t['g_hore'], date('H:i:s'), mb_substr((string)$t['g_des'], 0, 25)]);
                ex('UPDATE t13tra SET g_act = 0 WHERE tienda = ? AND g_cod = ?', [$tie, $tr]);
                db()->commit();
                $fx = $avui ? 1 : 2;
                registre('presencia_sortida', "botiga $tie · $tr " . trim((string)$t['g_des']) . ($avui ? ' · des de Usuaris actius' : ' · sense hores (entrada del ' . (string)$t['g_fec'] . ')'));
            }
        } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb tancar fitxatge: ' . $e->getMessage()); $n = -1; }
    }
    header('Location: ' . $tornar . (str_contains($tornar, '?') ? '&' : '?') . 'tancades=' . $n . ($fx ? '&fitx=' . $fx : '')); exit;
}
// 2.433 (l'usuari: «a Usuaris actius, Tancar la sessió no funciona»): el resultat surt en una finestra (abans, un text petit al costat del títol)
if (isset($_GET['tancades'])) $msgT = (int)$_GET['tancades'] > 0 ? sprintf(t('Sessió tancada (%d). Aquell aparell surt a la pantalla d\'entrada en menys d\'un minut (la caixa diu que se li ha tancat la sessió).'), (int)$_GET['tancades'])
    : ((int)$_GET['tancades'] < 0 ? t('No s\'ha pogut tancar la sessió: hi ha hagut un error. Torna-ho a provar.') : (isset($_GET['fitx']) ? '' : t('No s\'ha tancat res: aquella sessió ja no hi era (potser ja havia sortit).')));
// 2.434: també se li ha fitxat la sortida
if (($_GET['fitx'] ?? '') === '1') $msgT = trim($msgT . ' ' . t('Se li ha fitxat la SORTIDA ara (Presència).'));
elseif (($_GET['fitx'] ?? '') === '2') $msgT = trim($msgT . ' ' . t('Havia fitxat l\'entrada un altre dia i no la sortida: ja no surt com a actiu, sense apuntar hores (es poden posar a Modificar Presència).'));
/** Botó «Tancar sessió» d'una fila. $camps: clau, o app + treb/usuari (+ tie). */
$botoTancar = function (array $camps, string $qui) use ($qs): string {
    $o = '<form method="post" class="ftanca" data-n="' . h($qui) . '" style="margin:0"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="tancar" value="1">'
       . '<input type="hidden" name="tornar" value="' . h('actius.php' . (($q = (string)($_SERVER['QUERY_STRING'] ?? '')) !== '' ? '?' . preg_replace('/&?(tancades=-?\d+|fitx=\d)/', '', $q) : '')) . '">';
    foreach ($camps as $k => $v) $o .= '<input type="hidden" name="' . h($k) . '" value="' . h((string)$v) . '">';
    return $o . '<button class="sec" style="padding:3px 10px">' . h(t('Tancar sessió')) . '</button></form>';
};
$jsTancar = '<script>document.querySelectorAll("form.ftanca").forEach(function (f) { f.addEventListener("submit", function (e) { e.preventDefault();'
    . ' (window.erpPregunta ? window.erpPregunta(' . json_encode(t('Tancar la sessió de')) . ' + " " + f.dataset.n + "?") : Promise.resolve(confirm(' . json_encode(t('Tancar la sessió?')) . '))).then(function (si) { if (si) f.submit(); }); }); });'
    . ($msgT !== '' ? ' window.addEventListener("load", function () { if (window.erpPregunta) window.erpPregunta(' . json_encode($msgT, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ', true); });' : '') . '</script>';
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
        foreach ($pres as $x) { $files[] = ['on' => 'TPV', 'tie' => (int)($x['tienda'] ?? 0), 'treb' => (int)$x['g_cod'], 'nom' => (int)$x['g_cod'] . ' ' . trim((string)$x['g_des']), 'ent' => trim((string)$x['g_fec']) . ' ' . (string)$x['g_hore']];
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
    finestra('Treballadors actius', 'treb_actius', array_values(array_filter([['txt', 'Actualitzar', 'href:' . $qs(['v' => 'treb', 'app' => $fApp])], es_administrador() ? ['clients', 'Usuaris actius', 'href:' . $qs(['app' => $fApp])] : null, ['sortir', 'Sortir', 'href:' . $de . '.php']])), ($msgT !== '' ? '<span class="okmsg">' . h($msgT) . '</span>' : '') . ($err ? '<span class="err">' . h($err) . '</span>' : ''));
    echo '<div class="fila" style="gap:6px;margin:4px 0 8px;align-items:center"><b>' . h(t('Botigues')) . ': ' . $n['TPV'] . ' · ' . h(t('Oficina')) . ': ' . $n['OFI'] . ' · ' . h(t('Obrador')) . ': ' . $n['OBR'] . '</b><span class="sp" style="flex:1"></span>' . $filtre(['v' => 'treb']) . '</div>';
    echo '<div class="rej" style="max-height:none"><table><thead><tr><th>' . h(t('Botiga')) . ' / ' . h(t('Oficina')) . '</th><th>' . h(t('Nom')) . '</th><th>' . h(t('Hora d\'entrada')) . '</th><th></th></tr></thead><tbody>';
    foreach ($files as $x) {
        $on = $x['on'] === 'TPV' ? t('Botiga') . ' ' . $x['tie'] . (isset($botigues[$x['tie']]) ? ' · ' . $botigues[$x['tie']] : '') : ($x['on'] === 'OBR' ? t('Obrador') : t('Oficina'));
        $nom = $x['nom']; if (!empty($x['treb']) && isset($treb[$x['treb']])) $nom = $x['treb'] . ' ' . $treb[$x['treb']];
        $ts = strtotime(trim($x['ent'])); $hora = $ts ? (date('Y-m-d', $ts) === date('Y-m-d') ? date('H:i', $ts) : date('d/m H:i', $ts)) : '';
        $bt = $botoTancar(['app' => $x['on'], 'treb' => (int)($x['treb'] ?? 0), 'usuari' => (int)($x['treb'] ?? 0) ? '' : $x['nom'], 'tie' => (int)$x['tie']], $nom . ' (' . $on . ')');
        echo '<tr><td>' . h($on) . '</td><td>' . treb_foto_img((int)($x['treb'] ?? 0)) . h($nom !== '' ? $nom : '—') . '</td><td>' . h($hora) . '</td><td>' . $bt . '</td></tr>';   // 2.117: amb la foto
    }
    if (!$files) echo '<tr><td colspan="4" class="mut">' . h(t('Ara no hi ha ningú treballant.')) . '</td></tr>';
    echo '</tbody></table></div><p class="mut">' . h(t('Botiga: les dependentes que han fitxat l\'entrada a la caixa (Presència) i encara no la sortida, i qui té la caixa oberta. Oficina i Obrador: qui hi ha entrat i encara hi és (darreres 4 h). Si l\'hora d\'entrada no és d\'avui, surt la data: potser es van oblidar de fitxar la sortida. «Tancar sessió»: aquell aparell surt a la pantalla d\'entrada i, a les botigues, se li fitxa la sortida (si l\'entrada no és d\'avui, sense hores).')) . '</p>' . $jsTancar;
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
finestra('Usuaris actius', 'clients', [['txt', 'Actualitzar', 'href:' . $qs(['min' => $minuts, 'app' => $fApp])], ['txt', 'Treballadors actius', 'href:' . $qs(['v' => 'treb', 'app' => $fApp])], ['sortir', 'Sortir', 'href:' . $de . '.php']], ($msgT !== '' ? '<span class="okmsg">' . h($msgT) . '</span>' : '') . ($err ? '<span class="err">' . h($err) . '</span>' : ''));
?>
<div class="fila" style="gap:6px;margin:4px 0 8px;align-items:center;flex-wrap:wrap">
 <b><?= h(t('Botigues')) ?>: <?= $compte['TPV'] ?> · <?= h(t('Oficina')) ?>: <?= $compte['OFI'] ?> · <?= h(t('Obrador')) ?>: <?= $compte['OBR'] ?></b>
 <span class="sp" style="flex:1"></span><?= $filtre(['min' => $minuts]) ?>
 <span class="mut" style="margin-left:10px"><?= h(t('Actius en els darrers')) ?></span>
 <?php foreach ([15 => '15 min', 60 => '1 h', 240 => '4 h'] as $k => $tx) echo '<a class="btn' . ($k === $minuts ? '' : ' sec') . '" href="' . h($qs(['min' => $k, 'app' => $fApp])) . '">' . $tx . '</a>'; ?>
</div>
<div class="rej" style="max-height:none"><table><thead><tr><th><?= h(t('On')) ?></th><th><?= h(t('Usuari')) ?></th><th><?= h(t('Terminal')) ?></th><th><?= h(t('Aparell')) ?></th><th>IP</th><th><?= h(t('Entrada')) ?></th><th><?= h(t('Darrera activitat')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($files as $x):
    $app = (string)$x['app']; $tie = (int)($x['tienda'] ?? 0); $ter = (int)($x['terminal'] ?? 0);
    $on = $app === 'TPV' ? t('Botiga') . ' ' . $tie . (isset($botigues[$tie]) ? ' · ' . $botigues[$tie] : '') : ($app === 'OBR' ? t('Obrador') : t('Oficina'));
    $nomT = $app === 'TPV' ? ($nomsTpv[$tie . '-' . $ter] ?? '') : ($terms[$ter] ?? '');
    $us = (string)($x['usuari'] ?? ''); if (!empty($x['treb']) && isset($treb[(int)$x['treb']])) $us = (int)$x['treb'] . ' ' . $treb[(int)$x['treb']]; ?>
 <tr<?= isset($_SESSION['act_id']) && $x['clau'] === $_SESSION['act_id'] ? ' class="on"' : '' ?>>
  <td><?= h($on) ?></td>
  <td><?= treb_foto_img((int)($x['treb'] ?? 0)) . h($us !== '' ? $us : '—') ?></td>
  <td><?= $ter ? h($ter . ($nomT !== '' ? ' · ' . $nomT : '')) : '—' ?></td>
  <td><?= h((string)($x['aparell'] ?? '')) ?></td>
  <td><?= h((string)($x['ip'] ?? '')) ?></td>
  <td><?= h(date('d/m H:i', strtotime((string)$x['entrada']))) ?></td>
  <td><?= h($fa((string)$x['ult'])) ?></td>
  <td><?= isset($_SESSION['act_id']) && $x['clau'] === $_SESSION['act_id'] ? '<span class="mut">' . h(t('ets tu')) . '</span>' : $botoTancar(['clau' => (string)$x['clau']], $us . ' (' . $on . ')') ?></td>
 </tr>
<?php endforeach; if (!$files) echo '<tr><td colspan="8" class="mut">' . h(t('Ara no hi ha ningú connectat.')) . '</td></tr>'; ?>
</tbody></table></div>
<p class="mut"><?= h(t('Actiu = ha fet servir l\'Oficina o la caixa en aquest temps (s\'apunta com a molt un cop per minut). Qui tanca el navegador sense Sortir deixa de sortir quan passa el temps triat. La fila marcada ets tu. «Tancar sessió»: aquell aparell surt a la pantalla d\'entrada a la següent cosa que faci.')) ?></p><?= $jsTancar ?>
<?php finestra_fi(); foot();
