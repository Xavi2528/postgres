<?php
// Botigues Caixa › Esborrar Z (2.76, 25/11/2026, l'usuari: «opció esborrar Z», «o podries posar un botó a llistat de Z»).
// Llista les Z de les botigues (tancades i amb tiquets) i en treu una del tot: el tancament (t24cie), els tiquets i línies (t21cab/t21lin),
// els cobraments (t22...), els moviments de caixa (t42mov), els de crèdit (t44cre) i el que estigui pendent d'enviar (…tras).
// Només amb la llave maestra. 2.78 (l'usuari: «al borrar Z tendría que arrastrar toda la Z aunque no esté cerrada»): també les Z obertes;
// es treu la Z oberta de la caixa (t23sal) i la caixa n'obrirà una de nova amb el número següent.
require __DIR__ . '/inc/app.php';
const EZ_TAULES = [   // taula => columna del número de Z
    't24cie' => 'num_z', 't23sal' => 'num_z', 't21cab' => 'tpv_z', 't21lin' => 'tpv_z', 't22cob' => 'tpv_z', 't22pcab' => 'tpv_z', 't22plin' => 'tpv_z',
    't42mov' => 'g_numz', 't44cre' => 'g_numz', 'tpvtemp' => 'tpv_z',
    't21tras' => 'tpv_z', 't21trasl' => 'tpv_z', 't24tras' => 'num_z', 't42tras' => 'g_numz', 't44tras' => 'g_numz',
];
$api = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
require_login($api);

/** Taules que hi ha a la base, amb les seves columnes tienda / any. */
function ez_taules(): array {
    static $t = null; if ($t !== null) return $t;
    $t = [];
    foreach (EZ_TAULES as $tb => $cz) {
        try { $cs = array_column(q("SHOW COLUMNS FROM `$tb`"), 'Field'); } catch (Throwable $e) { continue; }
        if (!in_array($cz, $cs, true) || !in_array('tienda', $cs, true)) continue;
        $t[$tb] = ['z' => $cz, 'any' => $tb !== 't23sal' && in_array('any', $cs, true), 'fec' => $tb === 't44cre' && !in_array('any', $cs, true) && in_array('g_fec', $cs, true)];   // 2.790: els crèdits no tenen columna any: per la data   // la Z oberta pot tenir l'any a 0
    }
    return $t;
}
/** Files de cada taula d'aquesta Z. */
function ez_compte(int $tie, int $any, int $z): array {
    $o = [];
    foreach (ez_taules() as $tb => $c) {
        $w = "tienda = ? AND `{$c['z']}` = ?" . ($c['any'] ? ' AND `any` = ?' : ''); $p = [$tie, $z]; if ($c['any']) $p[] = $any; if ($c['fec']) { $w .= ' AND g_fec BETWEEN ? AND ?'; array_push($p, "$any-01-01", "$any-12-31"); }
        $n = (int)(q1("SELECT COUNT(*) n FROM `$tb` WHERE $w", $p)['n'] ?? 0); if ($n) $o[$tb] = $n;
    }
    return $o;
}
function ez_oberta(int $tie, int $z): bool {
    try { return (bool)q1('SELECT 1 x FROM t23sal WHERE tienda = ? AND num_z = ? LIMIT 1', [$tie, $z]); } catch (Throwable $e) { return false; }
}

if ($api) {
    csrf_check();
    $tie = (int)($_POST['tie'] ?? 0); $any = (int)($_POST['any'] ?? 0); $z = (int)($_POST['z'] ?? 0);
    try {
        if (!$tie || !$any || !$z) throw new RuntimeException(t('Falta la botiga, l\'any o la Z.'));
        if (($_POST['a'] ?? '') === 'veure') json_out(['ok' => 1, 'files' => ez_compte($tie, $any, $z), 'oberta' => ez_oberta($tie, $z)]);
        if (($_POST['a'] ?? '') === 'esborrar') {
            if (!es_maestra((string)($_POST['clau'] ?? ''))) { usleep(600000); throw new RuntimeException(t('Cal la llave maestra.')); }
            require_once __DIR__ . '/inc/vf_docs.php'; if (vf_te_tiquets(db(), '', $tie, $any, $z)) throw new RuntimeException(t('Aquesta Z té tiquets registrats a VeriFactu: no es pot esborrar.'));   // 2.546 (apagat)
            $abans = ez_compte($tie, $any, $z); if (!$abans) throw new RuntimeException(t('Aquesta Z ja no hi és.'));
            db()->beginTransaction();
            try {
                foreach (ez_taules() as $tb => $c) {
                    $w = "tienda = ? AND `{$c['z']}` = ?" . ($c['any'] ? ' AND `any` = ?' : ''); $p = [$tie, $z]; if ($c['any']) $p[] = $any; if ($c['fec']) { $w .= ' AND g_fec BETWEEN ? AND ?'; array_push($p, "$any-01-01", "$any-12-31"); }
                    ex("DELETE FROM `$tb` WHERE $w", $p);
                }
                db()->commit();
            } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
            registre('esborrar_z', 'botiga ' . $tie . ' · any ' . $any . ' · Z ' . $z . ' · ' . implode(', ', array_map(fn($k, $v) => "$k $v", array_keys($abans), $abans)));
            json_out(['ok' => 1]);
        }
        throw new RuntimeException(t('Acció desconeguda.'));
    } catch (Throwable $e) { error_log('erpweb esborrarz: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400); }
}

// ---- Llista de Z (dels tiquets i dels tancaments) ----
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['des'] ?? '')) ? $_GET['des'] : date('Y-m-d', strtotime('-30 days'));
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['fin'] ?? '')) ? $_GET['fin'] : date('Y-m-d');
$tieF = (int)($_GET['tie'] ?? 0);
$bots = []; $zs = []; $err = '';
try {
    foreach (q('SELECT DISTINCT tienda FROM t21cab WHERE tienda > 0 ORDER BY 1') as $r) $bots[(int)$r['tienda']] = t('Botiga') . ' ' . (int)$r['tienda'];
    foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) if (trim((string)$r['em_nom']) !== '') $bots[(int)$r['em_cod']] = trim((string)$r['em_nom']);
    ksort($bots);
    $w = 'tpv_fec BETWEEN ? AND ?'; $p = [$des, $fin]; if ($tieF) { $w .= ' AND tienda = ?'; $p[] = $tieF; }
    foreach (q("SELECT tienda, `any`, tpv_z z, MIN(tpv_fec) fec, COUNT(*) tic, SUM(" . tic_tot() . ") tot FROM t21cab WHERE $w GROUP BY tienda, `any`, tpv_z", $p) as $r)
        $zs[$r['tienda'] . '|' . $r['any'] . '|' . (int)$r['z']] = ['tie' => (int)$r['tienda'], 'any' => (int)$r['any'], 'z' => (int)$r['z'], 'fec' => $r['fec'], 'hor' => '', 'tic' => (int)$r['tic'], 'tot' => (float)$r['tot'], 'cie' => false];
    $w = 'num_fec BETWEEN ? AND ?'; $p = [$des, $fin]; if ($tieF) { $w .= ' AND tienda = ?'; $p[] = $tieF; }
    foreach (q("SELECT tienda, `any`, num_z z, num_fec fec, num_hor hor, tic_tot tot FROM t24cie WHERE $w", $p) as $r) {
        $k = $r['tienda'] . '|' . $r['any'] . '|' . (int)$r['z'];
        $zs[$k] = ($zs[$k] ?? ['tie' => (int)$r['tienda'], 'any' => (int)$r['any'], 'z' => (int)$r['z'], 'tic' => 0, 'tot' => (float)$r['tot']]) + [];
        $zs[$k]['fec'] = $r['fec']; $zs[$k]['hor'] = (string)$r['hor']; $zs[$k]['cie'] = true;
    }
    // 2.78: també les Z obertes a la caixa (t23sal), encara que no tinguin tiquets
    // 2.865 (20/12/2026, l'usuari: «estan todas cerradas», amb moltes «Oberta» de 0 tiquets): una Z oberta no té data (abans hi sortia la d'avui);
    // es diu de quin calaix és i quins terminals el fan servir. La caixa fa servir la de número més baix de cada calaix (z_abierto_any): «la que espera».
    // Les altres del mateix calaix, o d'un calaix que cap terminal fa servir, «sobren».
    $termCal = [];   // botiga|calaix => noms dels terminals de caixa
    try { foreach (q('SELECT em_tie, em_tnum, em_des, COALESCE(em_cal, 1) c FROM terminal WHERE em_tpv = 1 AND COALESCE(em_rcie, 0) <> 1 ORDER BY em_tnum') as $r)
        $termCal[(int)$r['em_tie'] . '|' . (int)$r['c']][] = trim((string)$r['em_des']) !== '' ? trim((string)$r['em_des']) : t('Terminal') . ' ' . (int)$r['em_tnum']; } catch (Throwable $e) {}
    $obertes = [];
    try { $obertes = q('SELECT tienda, num_z z, COALESCE(num_cal, 1) cal FROM t23sal' . ($tieF ? ' WHERE tienda = ' . $tieF : '')); }
    catch (Throwable $e) { try { $obertes = q('SELECT tienda, num_z z, 1 cal FROM t23sal' . ($tieF ? ' WHERE tienda = ' . $tieF : '')); } catch (Throwable $e2) {} }
    $espera = []; foreach ($obertes as $r) { $kc = (int)$r['tienda'] . '|' . (int)$r['cal']; $espera[$kc] = min($espera[$kc] ?? PHP_INT_MAX, (int)$r['z']); }
    foreach ($obertes as $r) { $k0 = null; foreach ($zs as $k => $x) if ($x['tie'] === (int)$r['tienda'] && $x['z'] === (int)$r['z']) $k0 = $k;
        if ($k0 === null) { $k0 = $r['tienda'] . '|' . any_actual() . '|' . (int)$r['z']; $zs[$k0] = ['tie' => (int)$r['tienda'], 'any' => any_actual(), 'z' => (int)$r['z'], 'fec' => '', 'hor' => '', 'tic' => 0, 'tot' => 0.0, 'cie' => false]; }
        $kc = (int)$r['tienda'] . '|' . (int)$r['cal']; $ts = $termCal[$kc] ?? ($termCal['0|' . (int)$r['cal']] ?? []);
        $zs[$k0]['obe'] = ['cal' => (int)$r['cal'], 'term' => $ts, 'espera' => $espera[$kc] === (int)$r['z'] && ($ts || !$termCal), 'sense' => (bool)$termCal]; }
    uasort($zs, fn($a, $b) => [(string)$b['fec'], $a['tie'], $b['z']] <=> [(string)$a['fec'], $b['tie'], $a['z']]);
} catch (Throwable $e) { error_log('erpweb esborrarz: ' . $e->getMessage()); $err = motivo_bd($e); }

head('Esborrar Z');
finestra('Esborrar Z', 'esborrar', [['llistat', 'Informe Z', 'href:llistz.php'], ['exit', 'Sortir', 'href:inici.php']], $err ? '<span class="err">' . h($err) . '</span>' : '');
?>
<form method="get" id="fitxa" class="fitxa ezform" data-no-pregunta>
<div class="fila">
  <label class="c"><span><?= h(t('Des de')) ?></span><input type="date" name="des" value="<?= h($des) ?>"></label>
  <label class="c"><span><?= h(t('Fins a')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label>
  <label class="c"><span><?= h(t('Botiga')) ?></span><select name="tie"><option value="0"><?= h(t('Totes')) ?></option><?php foreach ($bots as $k => $v) echo '<option value="' . $k . '"' . ($k === $tieF ? ' selected' : '') . '>' . h($k . ' - ' . $v) . '</option>'; ?></select></label>
  <button class="boto"><?= h(t('Mirar')) ?></button>
</div>
<p class="nota"><?= h(t('Esborrar una Z en treu el tancament, tots els seus tiquets, cobraments, moviments de caixa i de crèdit. No es pot desfer. Cal la llave maestra.')) ?></p>
<div class="rej ezllista"><table><thead><tr><th><?= h(t('Botiga')) ?></th><th class="n"><?= h(t('Any')) ?></th><th class="n">Z</th><th><?= h(t('Data')) ?></th><th><?= h(t('Hora')) ?></th><th class="n"><?= h(t('Tiquets')) ?></th><th class="n"><?= h(t('Total')) ?></th><th><?= h(t('Tancada')) ?></th><th></th></tr></thead><tbody>
<?php
/** 2.865: el text de la columna Tancada d'una Z oberta. */
function ez_oberta_txt(array $o): string {
    $c = t('calaix') . ' ' . $o['cal'] . ($o['term'] ? ' (' . implode(', ', $o['term']) . ')' : '');
    if ($o['espera']) return '<b class="ezesp">' . h(t('Oberta: la que espera')) . '</b> <small>' . h($c) . '</small>';
    return '<b class="ezobe">' . h(t('Oberta: sobra')) . '</b> <small>' . h($c . ($o['term'] ? ' · ' . t('aquest calaix ja en té una altra') : ($o['sense'] ? ' · ' . t('cap caixa de fleca360 fa servir aquest calaix') : ''))) . '</small>';
}
foreach ($zs as $x) echo '<tr><td>' . h($x['tie'] . ' ' . ($bots[$x['tie']] ?? '')) . '</td><td class="n">' . $x['any'] . '</td><td class="n"><b>' . $x['z'] . '</b></td><td>' . ($x['fec'] ? h(date('d/m/Y', strtotime((string)$x['fec']))) : '<span class="mut">—</span>') . '</td><td>' . h($x['hor']) . '</td><td class="n">' . $x['tic'] . '</td><td class="n">' . number_format($x['tot'], 2, ',', '.') . '</td><td>' . ($x['cie'] ? '✔' : '') . (!empty($x['obe']) ? ' ' . ez_oberta_txt($x['obe']) : '') . '</td>'
    . '<td><button type="button" class="boto ezbot" data-tie="' . $x['tie'] . '" data-any="' . $x['any'] . '" data-z="' . $x['z'] . '" data-txt="' . h(t('Botiga') . ' ' . $x['tie'] . ' · Z ' . $x['z'] . ' · ' . ($x['fec'] ? date('d/m/Y', strtotime((string)$x['fec'])) : '')) . '">' . h(t('Esborrar')) . '</button></td></tr>';
if (!$zs) echo '<tr><td colspan="9" class="mut">' . h(t('No hi ha cap Z entre aquestes dates.')) . '</td></tr>'; ?>
</tbody></table></div>
</form>
<dialog id="ezdlg" class="ezdlg"><form method="dialog" id="ezf">
  <h3 id="eztit"></h3>
  <div id="ezdet" class="ezdet"></div>
  <label class="c"><span><?= h(t('Llave maestra')) ?></span><input type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore id="ezclau"></label>
  <p id="ezerr" class="err" role="alert"></p>
  <div class="fila"><button type="button" class="boto ezsi" id="ezsi"><?= h(t('Esborrar la Z')) ?></button><button type="button" class="boto" id="ezno"><?= h(t('Cancel·lar')) ?></button></div>
</form></dialog>
<script>
(function () {
  var csrf = <?= json_encode(csrf()) ?>, dlg = document.getElementById('ezdlg'), act = null;
  var post = function (d) { var fd = new FormData(); fd.append('csrf', csrf); Object.keys(d).forEach(function (k) { fd.append(k, d[k]); });
    return fetch('esborrarz.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().catch(function () { return { error: 'HTTP ' + r.status }; }); }).then(function (j) { if (j.error) throw new Error(j.error); return j; }); };
  document.querySelectorAll('.ezbot').forEach(function (b) {
    b.addEventListener('click', async function () {
      act = b.dataset; document.getElementById('eztit').textContent = <?= json_encode(t('Esborrar')) ?> + ' ' + b.dataset.txt;
      document.getElementById('ezerr').textContent = ''; document.getElementById('ezclau').value = ''; document.getElementById('ezdet').textContent = '…';
      document.getElementById('ezsi').disabled = true; dlg.showModal();
      try {
        var j = await post({ a: 'veure', tie: act.tie, any: act.any, z: act.z });
        var l = Object.keys(j.files).map(function (k) { return k + ': ' + j.files[k]; });
        document.getElementById('ezdet').textContent = (l.length ? <?= json_encode(t('Es treuran')) ?> + ' → ' + l.join(' · ') : <?= json_encode(t('No hi ha res a esborrar.')) ?>);
        if (j.oberta) document.getElementById('ezerr').textContent = <?= json_encode(t('Aquesta Z és oberta a la caixa: també es treurà, i la caixa n\'obrirà una de nova.')) ?>;
        document.getElementById('ezsi').disabled = !l.length; document.getElementById('ezclau').focus();
      } catch (e) { document.getElementById('ezerr').textContent = e.message; }
    });
  });
  document.getElementById('ezno').addEventListener('click', function () { dlg.close(); });
  document.getElementById('ezsi').addEventListener('click', async function () {
    var bt = this; bt.disabled = true;
    try { await post({ a: 'esborrar', tie: act.tie, any: act.any, z: act.z, clau: document.getElementById('ezclau').value }); dlg.close(); location.reload(); }
    catch (e) { document.getElementById('ezerr').textContent = e.message; bt.disabled = false; }
  });
  document.getElementById('ezclau').addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); document.getElementById('ezsi').click(); } });
})();
</script>
<?php finestra_fi(); foot();
