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
$err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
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
        registre('fitxer_facwin', 'botiga ' . $tie . ' ' . $des . '→' . $fin . ': ' . count($cie) . ' Z, ' . count($cab) . ' tiquets, ' . count($lin) . ' línies, ' . count($mov) . ' moviments, ' . count($cre) . ' crèdits · ' . $nomF);
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $nomF . '"'); header('Content-Length: ' . strlen($bytes));
        echo $bytes; exit;
    } catch (Throwable $e) { $err = $e instanceof RuntimeException ? $e->getMessage() : t('No s\'ha pogut fer el fitxer.'); if (!($e instanceof RuntimeException)) error_log('erpweb fitxer_facwin: ' . $e->getMessage()); }
}

head(t('Fitxer de tiquets per a FACWIN'));
finestra(t('Fitxer de tiquets per a FACWIN'), 'ftp', [['sortir', 'Sortir', 'href:inici.php']], $err ? '<span class="err" role="alert">' . h($err) . '</span>' : '');
echo '<form method="post" id="fitxa" class="fitxa" data-no-pregunta><input type="hidden" name="csrf" value="' . h(csrf()) . '">';
echo '<p style="font-size:18px">' . h(t('Fa el mateix fitxer .MMM que el TPVWIN a «Enviar dades»: les Z tancades de la botiga entre les dates, amb els seus tiquets i moviments, i els crèdits pendents. Després l\'entres a FACWIN (Rebre dades).')) . '</p>';
echo '<label class="c"><span>' . h(t('Botiga')) . '</span><select name="tie" autofocus style="font-size:18px">';
echo '<option value="">—</option>'; foreach ($botigues as $c => $n) echo '<option value="' . $c . '"' . ($c === $tie ? ' selected' : '') . '>' . $c . ' · ' . h($n) . '</option>';
echo '</select></label>';
echo '<label class="c"><span>' . h(t('Des de')) . '</span><input type="date" name="des" value="' . h($des) . '" style="font-size:18px"></label>';
echo '<label class="c"><span>' . h(t('Fins a')) . '</span><input type="date" name="fin" value="' . h($fin) . '" style="font-size:18px"></label>';
echo '<label class="c"><span>' . h(t('Moviments de les Z')) . '</span><input type="checkbox" name="mov" value="1"' . ($ambMov ? ' checked' : '') . ' style="width:22px;height:22px"></label>';
echo '<label class="c"><span>' . h(t('Crèdits pendents')) . '</span><input type="checkbox" name="cre" value="1"' . ($ambCre ? ' checked' : '') . ' style="width:22px;height:22px"></label>';
echo '<p><button type="submit" style="color:#000;font-size:20px;font-weight:800;padding:12px 24px;background:#c8efc9;border:2px solid #2e9d3a;border-radius:10px">💾 ' . h(t('Baixar el fitxer')) . '</button></p>';
echo '<p class="mut">' . h(t('El fitxer es baixa a la carpeta Descàrregues. Porta dades de l\'empresa: només per a FACWIN.')) . '</p></form>';
finestra_fi(); foot();
