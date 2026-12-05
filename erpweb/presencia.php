<?php
// Botigues Caixa › Modificar Presència (2.195, 29/11/2026, l'usuari: «Sí, sigue», opcions del menú Botigues Caixa de FACWIN).
// Els fitxatges que fan les botigues al TPV (t60pres: tienda, any, g_cod treballador/a, g_fec, g_hore entrada, g_hors sortida, g_des nom).
// Es pot canviar l'hora d'entrada o de sortida, esborrar un fitxatge o afegir-ne un de nou. L'informe és a Informe Presència.
require __DIR__ . '/inc/app.php';
$api = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
require_login($api);
$hora = function ($x, bool $buida = false): ?string {
    $x = trim((string)$x);
    if ($x === '' && $buida) return null;
    if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', $x, $m)) throw new RuntimeException(t('Hora incorrecta') . ': ' . $x);
    return str_pad($m[1], 2, '0', STR_PAD_LEFT) . ':' . $m[2] . ':00';
};

if ($api) {
    csrf_check();
    $P = $_POST;
    try {
        $a = (string)($P['a'] ?? '');
        $fec = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($P['fec'] ?? '')) ? (string)$P['fec'] : '';
        $tie = (int)($P['tie'] ?? 0); $cod = (int)($P['cod'] ?? 0);
        if (!$fec || !$tie || !$cod) throw new RuntimeException(t('Falta la botiga, el treballador/a o la data.'));
        if ($a === 'nou') {
            $e = $hora($P['e'] ?? ''); $s = $hora($P['s'] ?? '', true);
            $nom = (string)(q1('SELECT g_des FROM t13tra WHERE tienda = ? AND g_cod = ?', [$tie, $cod])['g_des'] ?? '');
            if (q1('SELECT 1 x FROM t60pres WHERE tienda = ? AND g_cod = ? AND g_fec = ? AND g_hore = ?', [$tie, $cod, $fec, $e])) throw new RuntimeException(t('Ja hi ha un fitxatge amb aquesta hora d\'entrada.'));
            ex('INSERT INTO t60pres (tienda, `any`, g_cod, g_fec, g_hore, g_hors, g_des) VALUES (?,?,?,?,?,?,?)', [$tie, (int)substr($fec, 0, 4), $cod, $fec, $e, $s, mb_substr($nom, 0, 25)]);
            registre('presencia_nou', "botiga $tie · $cod · $fec $e-" . ($s ?? ''));
            json_out(['ok' => 1]);
        }
        $vell = $hora($P['h0'] ?? '');
        $W = 'tienda = ? AND g_cod = ? AND g_fec = ? AND g_hore = ?'; $WP = [$tie, $cod, $fec, $vell];
        if (!q1("SELECT 1 x FROM t60pres WHERE $W", $WP)) throw new RuntimeException(t('Aquest fitxatge ja no hi és. Torna a mirar.'));
        if ($a === 'desar') {
            $e = $hora($P['e'] ?? ''); $s = $hora($P['s'] ?? '', true);
            if ($e !== $vell && q1('SELECT 1 x FROM t60pres WHERE tienda = ? AND g_cod = ? AND g_fec = ? AND g_hore = ?', [$tie, $cod, $fec, $e])) throw new RuntimeException(t('Ja hi ha un fitxatge amb aquesta hora d\'entrada.'));
            ex("UPDATE t60pres SET g_hore = ?, g_hors = ? WHERE $W", array_merge([$e, $s], $WP));
            registre('presencia_mod', "botiga $tie · $cod · $fec $vell → $e-" . ($s ?? ''));
            json_out(['ok' => 1]);
        }
        if ($a === 'esb') {
            ex("DELETE FROM t60pres WHERE $W", $WP);
            registre('presencia_esb', "botiga $tie · $cod · $fec $vell");
            json_out(['ok' => 1]);
        }
        throw new RuntimeException(t('Acció desconeguda.'));
    } catch (Throwable $e) { error_log('erpweb presencia: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400); }
}

$re = '/^\d{4}-\d{2}-\d{2}$/';
$des = preg_match($re, (string)($_GET['des'] ?? '')) ? $_GET['des'] : date('Y-m-d', strtotime('-6 days'));
$fin = preg_match($re, (string)($_GET['fin'] ?? '')) ? $_GET['fin'] : date('Y-m-d');
$tieF = (int)($_GET['tie'] ?? 0); $codF = (int)($_GET['cod'] ?? 0);
$bots = []; $treb = []; $rs = []; $err = '';
try {
    foreach (q('SELECT DISTINCT tienda FROM t60pres WHERE tienda > 0 UNION SELECT DISTINCT tienda FROM t13tra WHERE tienda > 0') as $r) $bots[(int)$r['tienda']] = t('Botiga') . ' ' . (int)$r['tienda'];
    foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) if (isset($bots[(int)$r['em_cod']]) && trim((string)$r['em_nom']) !== '') $bots[(int)$r['em_cod']] = trim((string)$r['em_nom']);
    ksort($bots);
    foreach (q('SELECT tienda, g_cod, g_des FROM t13tra WHERE g_baja IS NULL ORDER BY tienda, g_des') as $r) $treb[(int)$r['tienda']][(int)$r['g_cod']] = trim((string)$r['g_des']);
    $w = 'g_fec BETWEEN ? AND ?'; $p = [$des, $fin];
    if ($tieF) { $w .= ' AND tienda = ?'; $p[] = $tieF; }
    if ($codF) { $w .= ' AND g_cod = ?'; $p[] = $codF; }
    $rs = q("SELECT tienda, g_cod, g_des, g_fec, g_hore, g_hors FROM t60pres WHERE $w ORDER BY g_fec DESC, tienda, g_des, g_hore LIMIT 3000", $p);
} catch (Throwable $e) { error_log('erpweb presencia: ' . $e->getMessage()); $err = motivo_bd($e); }
$hm = fn($x) => $x ? substr((string)$x, 0, 5) : '';
$dur = function ($a, $b) { if (!$a || !$b) return ''; $x = strtotime('1970-01-01 ' . $b) - strtotime('1970-01-01 ' . $a); if ($x < 0) $x += 86400; $m = intdiv($x, 60); return intdiv($m, 60) . ':' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT); };

head('Modificar Presència');
finestra('Modificar Presència', 'llistat', [['llistat', 'Informe Presència', 'href:informes_vendes.php?inf=pres'], ['exit', 'Sortir', 'href:inici.php']], $err ? '<span class="err">' . h($err) . '</span>' : '');
?>
<style>
.prtab input[type=time]{width:7.5em}
.prtab tr.canv td{background:#fff6d6}
.prnou{margin:.6em 0;padding:.5em .7em;border:1px solid #c9b48f;border-radius:6px;background:#fbf7ef;display:flex;flex-wrap:wrap;gap:.6em;align-items:end}
.prtab .sense{color:#b00;font-weight:bold}
</style>
<form method="get" id="fitxa" class="fitxa" data-no-pregunta>
<div class="fila">
  <label class="c"><span><?= h(t('Des de')) ?></span><input type="date" name="des" value="<?= h($des) ?>"></label>
  <label class="c"><span><?= h(t('Fins a')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label>
  <label class="c"><span><?= h(t('Botiga')) ?></span><select name="tie"><option value="0"><?= h(t('Totes')) ?></option><?php foreach ($bots as $k => $v) echo '<option value="' . $k . '"' . ($k === $tieF ? ' selected' : '') . '>' . h($k . ' - ' . $v) . '</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Treballador/a (codi)')) ?></span><input name="cod" class="n" style="width:6ch" value="<?= $codF ?: '' ?>"></label>
  <button class="boto"><?= h(t('Mirar')) ?></button>
</div>
</form>
<div class="prnou" id="prnou">
  <b><?= h(t('Afegir fitxatge')) ?></b>
  <label class="c"><span><?= h(t('Botiga')) ?></span><select id="nTie"><?php foreach ($bots as $k => $v) echo '<option value="' . $k . '"' . ($k === $tieF ? ' selected' : '') . '>' . h($k . ' - ' . $v) . '</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Treballador/a')) ?></span><select id="nCod"></select></label>
  <label class="c"><span><?= h(t('Data')) ?></span><input type="date" id="nFec" value="<?= date('Y-m-d') ?>"></label>
  <label class="c"><span><?= h(t('Entrada')) ?></span><input type="time" id="nE"></label>
  <label class="c"><span><?= h(t('Sortida')) ?></span><input type="time" id="nS"></label>
  <button type="button" class="boto" id="nOk">✔ <?= h(t('Afegir')) ?></button>
</div>
<p id="prerr" class="err" role="alert"></p>
<div class="rej"><table class="prtab"><thead><tr><th><?= h(t('Data')) ?></th><th><?= h(t('Botiga')) ?></th><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Treballador/a')) ?></th><th><?= h(t('Entrada')) ?></th><th><?= h(t('Sortida')) ?></th><th class="n"><?= h(t('Hores')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($rs as $r) {
    echo '<tr data-tie="' . (int)$r['tienda'] . '" data-cod="' . (int)$r['g_cod'] . '" data-fec="' . h((string)$r['g_fec']) . '" data-h0="' . h($hm($r['g_hore'])) . '">'
       . '<td>' . h(date('d/m/Y', strtotime((string)$r['g_fec']))) . '</td><td>' . h((int)$r['tienda'] . ' ' . ($bots[(int)$r['tienda']] ?? '')) . '</td><td class="n">' . (int)$r['g_cod'] . '</td><td>' . h(trim((string)$r['g_des'])) . '</td>'
       . '<td><input type="time" class="pe" value="' . h($hm($r['g_hore'])) . '"></td><td><input type="time" class="ps" value="' . h($hm($r['g_hors'])) . '">' . ($r['g_hors'] ? '' : ' <span class="sense">' . h(t('Sense sortida')) . '</span>') . '</td>'
       . '<td class="n">' . h($dur($r['g_hore'], $r['g_hors'])) . '</td>'
       . '<td><button type="button" class="boto pD">' . h(t('Desar')) . '</button> <button type="button" class="boto pX">' . h(t('Esborrar')) . '</button></td></tr>';
}
if (!$rs) echo '<tr><td colspan="8" class="mut">' . h(t('No hi ha fitxatges entre aquestes dates.')) . '</td></tr>'; ?>
</tbody></table></div>
<script>
(function () {
  var csrf = <?= json_encode(csrf()) ?>, TR = <?= json_encode($treb, JSON_FORCE_OBJECT) ?>, err = document.getElementById('prerr');
  var post = function (d) { var fd = new FormData(); fd.append('csrf', csrf); Object.keys(d).forEach(function (k) { fd.append(k, d[k]); });
    return fetch('presencia.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().catch(function () { return { error: 'HTTP ' + r.status }; }); }).then(function (j) { if (j.error) throw new Error(j.error); return j; }); };
  var nT = document.getElementById('nTie'), nC = document.getElementById('nCod');
  var omple = function () { var o = TR[nT.value] || {}; nC.innerHTML = Object.keys(o).map(function (k) { return '<option value="' + k + '">' + k + ' - ' + String(o[k]).replace(/</g, '&lt;') + '</option>'; }).join(''); };
  nT.addEventListener('change', omple); omple();
  document.getElementById('nOk').addEventListener('click', async function () {
    err.textContent = '';
    try { await post({ a: 'nou', tie: nT.value, cod: nC.value, fec: document.getElementById('nFec').value, e: document.getElementById('nE').value, s: document.getElementById('nS').value }); location.reload(); }
    catch (e) { err.textContent = e.message; }
  });
  document.querySelectorAll('.prtab tbody tr[data-tie]').forEach(function (tr) {
    var d = tr.dataset, pe = tr.querySelector('.pe'), ps = tr.querySelector('.ps');
    [pe, ps].forEach(function (i) { i.addEventListener('input', function () { tr.classList.add('canv'); }); });
    tr.querySelector('.pD').addEventListener('click', async function () {
      err.textContent = '';
      try { await post({ a: 'desar', tie: d.tie, cod: d.cod, fec: d.fec, h0: d.h0, e: pe.value, s: ps.value }); location.reload(); } catch (e) { err.textContent = e.message; }
    });
    tr.querySelector('.pX').addEventListener('click', async function () {
      if (!confirm(<?= json_encode(t('Esborrar aquest fitxatge?')) ?>)) return;
      err.textContent = '';
      try { await post({ a: 'esb', tie: d.tie, cod: d.cod, fec: d.fec, h0: d.h0 }); location.reload(); } catch (e) { err.textContent = e.message; }
    });
  });
})();
</script>
<?php finestra_fi(); foot();
