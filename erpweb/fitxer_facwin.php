<?php
// 2.740 (13/12/2026, l'usuari: «para enviar datos de fleca360 a FACWIN puedes hacer el archivo de tickets entre fechas» → «En la Oficina»):
// Utilitats › FITXER DE TIQUETS PER A FACWIN. Tries la botiga i les dates i es baixa el mateix paquet .MMM que fa el tpvwin a «Enviar dades»
// (i la Caixa web a Connexió amb FACWIN › Enviar ara, tpvweb/inc/envio.php): les Z tancades entre les dates (T24TRAS), els seus tiquets (T21TRAS)
// i línies (T21TRASL), els moviments d'aquestes Z (T42TRAS), els crèdits pendents (T44TRAS) i TPVTEMP. Les plantilles són les de tpvweb/inc/mmm.
// No canvia res a la base. El fitxer porta dades de l'empresa: no s'envia a ningú més que a FACWIN.
require __DIR__ . '/inc/app.php';
require_login();
require_once dirname(__DIR__) . '/tpvweb/inc/paradox.php';
require_once dirname(__DIR__) . '/tpvweb/inc/mmm.php';
@set_time_limit(300); @ini_set('memory_limit', '512M');

$botigues = [];
try { foreach (q('SELECT em_cod, em_nom FROM t49ten WHERE COALESCE(em_baja, 0) = 0 ORDER BY em_cod') as $r) if ((int)$r['em_cod'] > 0) $botigues[(int)$r['em_cod']] = trim((string)$r['em_nom']) ?: t('Botiga') . ' ' . (int)$r['em_cod']; } catch (Throwable $e) { error_log('erpweb fitxer_facwin botigues: ' . $e->getMessage()); }
$dt = fn($v, $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) ? (string)$v : $def;
$tie = (int)($_POST['tie'] ?? $_GET['tie'] ?? 0);
$des = $dt($_POST['des'] ?? $_GET['des'] ?? '', date('Y-m-d', strtotime('-1 day')));
$fin = $dt($_POST['fin'] ?? $_GET['fin'] ?? '', date('Y-m-d'));
$ambMov = ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !empty($_POST['mov']);
$ambCre = ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !empty($_POST['cre']);
$err = ''; $ok = '';
// 2.773 (14/12/2026, l'usuari: «me lo has de poner en Oficina, en Enviar y recibir, la opción de Z»; avui la Caixa no l'havia enviat):
// es tria la Z de la botiga (el paquet porta el dia d'aquella Z, com en tancar la Caixa) i «⬆ Enviar a FACWIN» el puja a l'FTP,
// carpeta Enviar (\CENTRAL), on FACWIN recull el que envien les caixes. «Baixar» continua igual.
$de = in_array((string)($_POST['de'] ?? $_GET['de'] ?? ''), ['er', 'env'], true) ? (string)($_POST['de'] ?? $_GET['de']) : '';   // 2.774: env = des de la carpeta Enviar
if (isset($_GET['zs'])) {   // 2.774: les Z tancades d'una botiga, per a la carpeta Enviar (facwin.php)
    $o = []; try { foreach (q('SELECT `any`, num_z, num_fec, num_hor FROM t24cie WHERE tienda = ? AND num_fec IS NOT NULL ORDER BY num_fec DESC, num_z DESC LIMIT 60', [(int)$_GET['zs']]) as $r)
        $o[] = ['k' => (int)$r['any'] . '|' . (int)$r['num_z'], 't' => 'Z ' . (int)$r['num_z'] . ' · ' . date('d/m/Y', strtotime((string)$r['num_fec'])) . ' ' . substr(trim((string)$r['num_hor']), 0, 5)]; } catch (Throwable $e) { error_log('erpweb fitxer_facwin zs: ' . $e->getMessage()); }
    json_out(['zs' => $o]);
}
$zSel = (int)($_POST['z'] ?? 0); $zAny = 0;
$zsB = []; if (isset($botigues[$tie])) { try { $zsB = q('SELECT `any`, num_z, num_fec, num_hor FROM t24cie WHERE tienda = ? AND num_fec IS NOT NULL ORDER BY num_fec DESC, num_z DESC LIMIT 60', [$tie]); } catch (Throwable $e) { error_log('erpweb fitxer_facwin zs: ' . $e->getMessage()); } }
if (preg_match('/^(\d{4})\|(\d+)$/', (string)($_POST['zk'] ?? ''), $mz)) { $zAny = (int)$mz[1]; $zSel = (int)$mz[2];
    foreach ($zsB as $r) if ((int)$r['any'] === $zAny && (int)$r['num_z'] === $zSel) { $des = $fin = substr((string)$r['num_fec'], 0, 10); } }
$enviar = ($_POST['acc'] ?? '') === 'env';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['acc'] ?? '') !== 'tie') {
    csrf_check();
    try {
        if (!isset($botigues[$tie])) throw new RuntimeException(t('Tria la botiga.'));
        if ($des > $fin) throw new RuntimeException(t('La data inicial és posterior a la final.'));
        $pl = fn(string $f) => (string)file_get_contents(dirname(__DIR__) . '/tpvweb/inc/mmm/' . $f);
        // Z tancades de la botiga entre les dates (com el tpvwin: només les tancades)
        $cie = q('SELECT * FROM t24cie WHERE tienda = ? AND num_fec IS NOT NULL AND num_fec >= ? AND num_fec <= ? ORDER BY `any`, num_z', [$tie, $des, $fin]);
        if (!$cie) throw new RuntimeException(t('La botiga no té cap Z tancada entre aquestes dates.'));
        $perAny = []; foreach ($cie as $c) $perAny[(int)$c['any']][] = (int)$c['num_z'];
        $cab = []; $lin = []; $mov = [];
        foreach ($perAny as $any => $zs) {
            $in = implode(',', array_fill(0, count($zs), '?')); $p = array_merge([$tie, $any], $zs);
            $cab = array_merge($cab, q("SELECT * FROM t21cab WHERE tienda = ? AND `any` = ? AND tpv_z IN ($in) ORDER BY tpv_z, tpv_doc", $p));
            $lin = array_merge($lin, q("SELECT * FROM t21lin WHERE tienda = ? AND `any` = ? AND tpv_z IN ($in) ORDER BY tpv_z, tpv_doc, tpv_num", $p));
            if ($ambMov) $mov = array_merge($mov, q("SELECT * FROM t42mov WHERE tienda = ? AND `any` = ? AND g_numz IN ($in) ORDER BY g_numz, g_fec, g_hor", $p));
        }
        $tablas = ['T21TRAS.db' => ['T21TRAS.db', $cab], 'T21TRASL.db' => ['T21TRASL.db', $lin], 'T24TRAS.db' => ['T24TRAS.db', $cie]];
        if ($mov) $tablas['T42TRAS.DB'] = ['T42TRAS.db', $mov];
        $cre = [];
        if ($ambCre) { try { $cre = q("SELECT * FROM t44cre WHERE tienda = ? AND (g_pag IS NULL OR g_pag = '') ORDER BY g_numz, g_doc", [$tie]); } catch (Throwable $e) { error_log('erpweb fitxer_facwin t44cre: ' . $e->getMessage()); } }
        if ($cre) $tablas['T44TRAS.db'] = ['T44TRAS.db', $cre];
        $tablas['TPVTEMP.db'] = ['TPVTEMP.db', [['tpv_fec' => $des, 'tpv_des1' => date('d/m/Y', strtotime($fin)), 'tpv_des' => mb_substr((string)($_SESSION['usuari_nom'] ?? $_SESSION['usuari'] ?? 'OFICINA'), 0, 30)]]];
        $fich = [];
        foreach ($tablas as $nom => [$p0, $files]) { [$db] = px_tabla($pl($p0), $files); $fich[$nom] = $db; }
        $ts = time();
        $nomF = 'R' . str_pad((string)$tie, 2, '0', STR_PAD_LEFT) . date('dmHiY', $ts) . '.MMM';   // com el tpvwin: R + botiga + díames + horaminut + any
        $bytes = mmm_paquete($fich, $ts);
        $zsTxt = 'Z ' . implode(', ', array_map(fn($c) => (int)$c['num_z'], $cie));
        registre($enviar ? 'fitxer_facwin_ftp' : 'fitxer_facwin', 'botiga ' . $tie . ' ' . $des . '→' . $fin . ': ' . count($cie) . ' Z, ' . count($cab) . ' tiquets, ' . count($lin) . ' línies, ' . count($mov) . ' moviments, ' . count($cre) . ' crèdits · ' . $nomF);
        if ($enviar) {   // 2.773: a l'FTP de FACWIN, carpeta Enviar (\CENTRAL), com ho fa la Caixa en tancar la Z
            require_once __DIR__ . '/inc/facwin_enviar.php';
            $rf = dirname(__DIR__) . '/tpvweb/data/ftp.php'; $fc = is_file($rf) ? (array)(include $rf) : [];
            $fc = array_replace(['host' => '', 'puerto' => 21, 'usuario' => '', 'clave' => '', 'carpeta' => '/CENTRAL', 'pasivo' => true, 'ftps' => false], $fc);
            if (trim((string)$fc['host']) === '') throw new RuntimeException(t('Falta la connexió FTP de FACWIN (Actualitzar dades de FACWIN › Connexió FTP).'));
            fw_env_ftp($fc, $nomF, $bytes, (string)($fc['carpeta'] ?: '/CENTRAL'));
            $ok = '📤 ' . t('Enviat a FACWIN') . ': ' . $nomF . ' (' . $zsTxt . ' · ' . count($cab) . ' ' . t('tiquets') . '). ' . t('A FACWIN, recull-lo com sempre.');
            throw new LogicException('fet');
        }
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $nomF . '"'); header('Content-Length: ' . strlen($bytes));
        echo $bytes; exit;
    } catch (LogicException $e) { if ($e->getMessage() !== 'fet') { $err = t('No s\'ha pogut fer el fitxer.'); error_log('erpweb fitxer_facwin: ' . $e->getMessage()); } }
    catch (Throwable $e) { $err = $e instanceof RuntimeException ? $e->getMessage() : t('No s\'ha pogut fer el fitxer.'); if (!($e instanceof RuntimeException)) error_log('erpweb fitxer_facwin: ' . $e->getMessage()); }
}

head(t('Fitxer de tiquets per a FACWIN'));
finestra(t('Fitxer de tiquets per a FACWIN'), 'ftp', [['sortir', 'Sortir', 'href:' . ($de !== '' ? 'facwin.php?c=' . $de : 'inici.php')]], $err ? '<span class="err" role="alert">' . h($err) . '</span>' : ($ok ? '<span role="status" style="background:#e3f4e4;border:2px solid #2e7d32;color:#000;padding:4px 10px;border-radius:6px;font-weight:700">' . h($ok) . '</span>' : ''));
echo '<form method="post" id="fitxa" class="fitxa" data-no-pregunta><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="de" value="' . h($de) . '"><input type="hidden" name="acc" id="ffacc" value="">';
echo '<p style="font-size:18px">' . h(t('Fa el mateix fitxer .MMM que el TPVWIN a «Enviar dades»: les Z tancades de la botiga entre les dates, amb els seus tiquets i moviments, i els crèdits pendents. Després l\'entres a FACWIN (Rebre dades).')) . '</p>';
echo '<label class="c"><span>' . h(t('Botiga')) . '</span><select name="tie" autofocus style="font-size:18px" onchange="document.getElementById(\'ffacc\').value=\'tie\';this.form.submit()">';
echo '<option value="">—</option>'; foreach ($botigues as $c => $n) echo '<option value="' . $c . '"' . ($c === $tie ? ' selected' : '') . '>' . $c . ' · ' . h($n) . '</option>';
echo '</select></label>';
// 2.773: la Z (el dia d'aquella Z, com el paquet que fa la Caixa en tancar); «per dates» = Des de / Fins a
echo '<label class="c"><span>Z</span><select name="zk" id="ffz" style="font-size:18px"><option value="">' . h(t('— per dates —')) . '</option>';
foreach ($zsB as $r) { $k = (int)$r['any'] . '|' . (int)$r['num_z']; echo '<option value="' . $k . '"' . ($zSel === (int)$r['num_z'] && $zAny === (int)$r['any'] ? ' selected' : '') . '>Z ' . (int)$r['num_z'] . ' · ' . h(date('d/m/Y', strtotime((string)$r['num_fec']))) . ' ' . h(substr(trim((string)$r['num_hor']), 0, 5)) . '</option>'; }
echo '</select></label>';
echo '<label class="c"><span>' . h(t('Des de')) . '</span><input type="date" name="des" value="' . h($des) . '" style="font-size:18px"></label>';
echo '<label class="c"><span>' . h(t('Fins a')) . '</span><input type="date" name="fin" value="' . h($fin) . '" style="font-size:18px"></label>';
echo '<label class="c"><span>' . h(t('Moviments de les Z')) . '</span><input type="checkbox" name="mov" value="1"' . ($ambMov ? ' checked' : '') . ' style="width:22px;height:22px"></label>';
echo '<label class="c"><span>' . h(t('Crèdits pendents')) . '</span><input type="checkbox" name="cre" value="1"' . ($ambCre ? ' checked' : '') . ' style="width:22px;height:22px"></label>';
echo '<p style="display:flex;gap:14px;flex-wrap:wrap"><button type="submit" onclick="document.getElementById(\'ffacc\').value=\'env\'" style="color:#000;font-size:20px;font-weight:800;padding:12px 24px;background:#c8efc9;border:2px solid #2e9d3a;border-radius:10px">⬆ ' . h(t('Enviar a FACWIN (FTP)')) . '</button>'
   . '<button type="submit" onclick="document.getElementById(\'ffacc\').value=\'\'" style="color:#000;font-size:20px;font-weight:800;padding:12px 24px;background:#fff;border:2px solid #888;border-radius:10px">💾 ' . h(t('Baixar el fitxer')) . '</button></p>';
echo '<p class="mut">' . h(t('El fitxer es baixa a la carpeta Descàrregues. Porta dades de l\'empresa: només per a FACWIN.')) . '</p></form>';
finestra_fi(); foot();
