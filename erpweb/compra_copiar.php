<?php
// 2.610 (08/12/2026, l'usuari: «en comanda de compras has de hacer pantalla copiar comandas»): COPIAR COMANDES de compra (albmped / albmlp).
// Com el botó COPIAR de FACWIN (PedVer.pas): de cada comanda marcada se'n fa una de nova, del mateix proveïdor i la mateixa sèrie, amb el número següent i
// la data triada. No s'hi porta l'albarà amb què es va rebre ni cap altre estat. Els preus són els de la comanda (com FACWIN) o els actuals del proveïdor.
// S'obre amb la icona Copiar de Comandes (compra.php?t=com); amb ?k= ja surt marcada la comanda que es veia. La lògica: inc/compres.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/obrador.php';
require_once __DIR__ . '/inc/compres.php';
require_login();
if (!pot_entrar('compra.php')) { header('Location: inici.php'); exit; }
prov_alm_columna();   // fora de cap transacció
$any = any_actual(); $g = $_GET;
$esData = fn($x): bool => is_string($x) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $x, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
$base = (int)date('Y') === $any ? date('Y-m-d') : "$any-12-31";
$prov = is_scalar($g['prov'] ?? null) ? (int)$g['prov'] : 0;
$des = $esData($g['des'] ?? null) ? $g['des'] : date('Y-m-d', strtotime("$base -60 days"));
$fin = $esData($g['fin'] ?? null) ? $g['fin'] : "$any-12-31";
$est = in_array($g['est'] ?? '', ['pen', 'reb', 'tot'], true) ? $g['est'] : 'tot';
$clau = fn($x): ?array => is_string($x) && preg_match('/^(\d{4})-([A-Za-z0-9]{1,12})$/', $x, $m) ? [(int)$m[1], $m[2]] : null;   // «2026-A12»: exercici i comanda
$num = fn($v, int $d = 3): string => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float)$v, $d, ',', '.'), '0'), ',');
$m2 = fn($v): string => number_format((float)$v, 2, ',', '.');
$dia = fn($d): string => $d ? date('d/m/y', strtotime((string)$d)) : '';

// ---- Les línies d'una comanda (en obrir-la a la llista) ----
if (isset($g['veure'])) {
    header('Content-Type: text/html; charset=utf-8');
    try {
        $c = ($x = $clau($g['veure'])) ? compra_comanda_origen($x[0], $x[1]) : null;
        if (!$c) { echo '<p class="err">' . h(t('Aquest document no existeix.')) . '</p>'; exit; }
        $ls = compra_linies_copia($c);
        if (!$ls) { echo '<p class="mut">' . h(t('Aquesta comanda no té línies.')) . '</p>'; exit; }
        echo '<table class="ccl"><thead><tr><th>' . h(t('Art. Compra')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Caixa')) . '</th><th class="n">' . h(t('Env.')) . '</th><th class="n">' . h(t('Quantitat')) . '</th><th class="n">'
           . h(t('Preu de la comanda')) . '</th><th class="n">' . h(t('Preu actual')) . '</th><th>' . h(t('Estat')) . '</th></tr></thead><tbody>';
        foreach ($ls as $l) {
            $canvi = $l['art'] && $l['estat'] !== 'no' && abs($l['pre_act'] - $l['pre']) > 0.0005;
            echo '<tr' . ($l['estat'] !== '' ? ' class="ccbaixa"' : '') . '><td>' . h($l['art'] ? $l['art'] . ($l['numc'] ? '/' . $l['numc'] : '') : '') . '</td><td>' . h($l['des']) . '</td><td class="n">' . $num($l['uni']) . '</td><td class="n">' . $num($l['env']) . '</td><td class="n"><b>' . $num($l['can']) . '</b></td>'
               . '<td class="n">' . $num($l['pre'], 4) . '</td><td class="n">' . ($l['art'] && $l['estat'] !== 'no' ? ($canvi ? '<b>' . $num($l['pre_act'], 4) . '</b>' : $num($l['pre_act'], 4)) : '') . '</td><td>' . h($l['motiu']) . '</td></tr>';
        }
        echo '</tbody></table>';
    } catch (Throwable $e) { error_log('erpweb compra_copiar veure: ' . $e->getMessage()); echo '<p class="err">' . h($e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())) . '</p>'; }
    exit;
}

// ---- Crear les comandes ----
$err = ''; $marcades = []; $nova = $base; $actuals = false; $ambBaixes = false;
$filtres = ['prov' => $prov ?: '', 'des' => $des, 'fin' => $fin, 'est' => $est];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $tok = preg_replace('/[^a-f0-9]/', '', (string)($_POST['tok'] ?? ''));
    $tornar = 'compra_copiar.php?' . http_build_query($filtres + ['fet' => $tok]);
    // premut dues vegades (o tornant enrere amb el navegador): no es torna a copiar, s'ensenya el que ja s'ha fet
    if ($tok !== '' && isset($_SESSION['copcom'][$tok])) { header('Location: ' . $tornar, true, 303); exit; }
    $nova = (string)($_POST['data_nova'] ?? ''); $actuals = ($_POST['preus'] ?? '') === 'act'; $ambBaixes = !empty($_POST['amb_baixes']);
    foreach ((array)($_POST['sel'] ?? []) as $x) if ($clau($x)) $marcades[$x] = true;
    try {
        if ($tok === '') throw new RuntimeException('Torna a carregar la pàgina.');
        if (!$marcades) throw new RuntimeException('Marca alguna comanda.');
        if (!$esData($nova)) throw new RuntimeException('Posa la data de les comandes noves.');
        if ((int)substr($nova, 0, 4) !== $any) throw new RuntimeException(sprintf(t('La data de les comandes noves ha de ser de l\'exercici %d.'), $any));
        $fets = []; $no = []; $pdo = db(); $pdo->beginTransaction();
        foreach (array_keys($marcades) as $x) {
            [$ao, $ko] = $clau($x); $c = compra_comanda_origen($ao, $ko);
            if (!$c) { $no[] = [$x, '', t('Aquest document no existeix.')]; continue; }
            $nom = $c['alb_serie'] . '-' . $c['alb_num'];
            try { $fets[] = ['de' => $nom, 'dek' => $ao === $any ? $ko : '', 'def' => $c['alb_fec'], 'prov' => trim($c['alb_cli'] . ' ' . $c['provd'])] + compra_copiar_comanda($c, $any, $nova, $actuals, $ambBaixes); }
            catch (PDOException $e) { throw $e; }                        // error de la base: no se'n fa cap
            catch (RuntimeException $e) { $no[] = [$nom, trim($c['alb_cli'] . ' ' . $c['provd']), t($e->getMessage())]; }
        }
        if (!$fets) throw new RuntimeException(t('No s\'ha copiat cap comanda') . ': ' . implode(' · ', array_map(fn($n) => $n[0] . ' ' . $n[2], $no)));
        $pdo->commit();
        $_SESSION['copcom'] = array_slice((array)($_SESSION['copcom'] ?? []), -9, null, true) + [$tok => ['any' => $any, 'fec' => $nova, 'fets' => $fets, 'no' => $no]];
        registre('copiar_comandes', $nova . ' · ' . mb_substr(implode(', ', array_map(fn($f) => $f['de'] . ' → ' . $f['nom'], $fets)), 0, 150));
        header('Location: ' . $tornar, true, 303); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb compra_copiar: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage()); }
}
$fet = is_string($g['fet'] ?? null) ? ($_SESSION['copcom'][$g['fet']] ?? null) : null;

// Oberta des d'una comanda: surt el seu proveïdor i ella marcada (encara que sigui més antiga que els filtres)
$k = preg_replace('/[^A-Za-z0-9]/', '', is_string($g['k'] ?? null) ? $g['k'] : '');
if ($k !== '' && !$marcades && ($c = compra_comanda_origen($any, $k))) {
    $prov = (int)$c['alb_cli']; $marcades["$any-$k"] = true;
    if ((string)$c['alb_fec'] < $des) $des = (string)$c['alb_fec']; if ((string)$c['alb_fec'] > $fin) $fin = (string)$c['alb_fec'];
    $filtres = ['prov' => $prov ?: '', 'des' => $des, 'fin' => $fin, 'est' => $est];
}
$w = ['a.alb_fec BETWEEN ? AND ?']; $p = [$des, $fin];
if ($prov) { $w[] = 'a.alb_cli = ?'; $p[] = $prov; }
if ($est === 'pen') $w[] = "COALESCE(a.alb_fact, '') = ''"; elseif ($est === 'reb') $w[] = "COALESCE(a.alb_fact, '') <> ''";
if (!veu_serie()) { $w[] = "COALESCE(a.alb_serie, '') <> ?"; $p[] = SERIE_PRIVADA; }
$rs = []; $avui = date('Y-m-d'); $MAX = 500;
try {
    // baixes: articles que no existeixen, de baixa, o de baixa amb aquest proveïdor (el mateix criteri que compra_linies_copia)
    $rs = q("SELECT a.`any`, a.alb_clave, a.alb_serie, a.alb_num, a.alb_fec, a.alb_cli, a.alb_ref, a.alb_pts, a.alb_fact, v.g_cod vcod, v.g_des provd, v.g_baj,
                    (SELECT COUNT(*) FROM albmlp l WHERE l.`any` = a.`any` AND l.lin_clave = a.alb_clave) nlin,
                    (SELECT COUNT(*) FROM albmlp l LEFT JOIN articles r ON r.art_cod = l.lin_art LEFT JOIN artprov f ON f.art_cod = l.lin_art AND f.art_num = l.lin_numc
                      WHERE l.`any` = a.`any` AND l.lin_clave = a.alb_clave AND l.lin_art > 0 AND (r.art_cod IS NULL OR r.art_baj <= ? OR f.art_baj <= ?
                        OR (f.art_cod IS NULL AND EXISTS (SELECT 1 FROM artprov x WHERE x.art_cod = l.lin_art AND x.art_prov = a.alb_cli)
                            AND NOT EXISTS (SELECT 1 FROM artprov x WHERE x.art_cod = l.lin_art AND x.art_prov = a.alb_cli AND (x.art_baj IS NULL OR x.art_baj > ?))))) nbaixa
             FROM albmped a LEFT JOIN proveed v ON v.g_cod = a.alb_cli WHERE " . implode(' AND ', $w) . ' ORDER BY a.alb_fec DESC, a.alb_serie, a.alb_num DESC LIMIT ' . $MAX, array_merge([$avui, $avui, $avui], $p));
} catch (Throwable $e) { error_log('erpweb compra_copiar: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }
$provd = $prov ? trim((string)(q1('SELECT g_des FROM proveed WHERE g_cod = ?', [$prov])['g_des'] ?? '')) : '';

head('Copiar comandes');
finestra('Copiar comandes', 'copiar', [['desar', 'Acceptar (Ctrl+S)', 'submit:desar'], '|', ['compra', 'Comandes', 'href:compra.php?t=com'], ['inf', 'INF', 'id:ccinfb'], ['exit', 'Sortir', 'href:inici.php']],
    ($fet ? '<span class="okmsg" role="status">' . h(t('Comandes creades') . ': ' . count($fet['fets'])) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : ''));
?>
<style>
.ccinf,.ccfet{background:#fffbe6;border:1px solid #e0c96a;padding:6px 12px;border-radius:4px;margin:0 0 8px;color:#000}.ccfet{background:#eefbe9;border-color:#8cc67a}
.ccfet table{border-collapse:collapse}.ccfet td,.ccfet th{padding:3px 12px 3px 0;text-align:left;vertical-align:top}.ccfet .n{text-align:right}.ccfet a.ccobre{font-weight:700;font-size:15px;color:#000}
.ccav{color:#a33c00;font-weight:600}.ccnova{align-items:center;gap:14px;margin:0 0 8px;padding:6px 10px;background:#e8f0fb;border:1px solid #9fb3d6;border-radius:4px}
#cccrea,#bmostra{color:#000;background:#bfe6b0;border:1px solid #6aa653;border-radius:5px;padding:6px 14px;font-weight:700;cursor:pointer}#bmostra{background:#fff;border-color:#9fb3d6;padding:3px 14px}#cccrea:disabled{background:#e6e6e6;border-color:#bbb;cursor:default}
#ccrej{flex:1;max-height:none;min-height:140px}#ccrej td{font-size:14px;padding:5px 6px}#ccrej input[type=checkbox]{width:19px;height:19px;vertical-align:middle}#ccrej tr.ccon td{background:#dff3d6}#ccrej tr.ccr{cursor:pointer}
#ccrej .ccveu{background:#fff;color:#000;border:1px solid #9fb3d6;border-radius:4px;padding:1px 9px;cursor:pointer}#ccrej .ccdet>td{background:#fff;padding:6px 10px 10px 46px;cursor:default}
table.ccl{width:auto}table.ccl th{position:static}tr.ccbaixa td{color:#a33c00;background:#fff1e6!important}
</style>
<div id="ccinf" class="ccinf" hidden><p><b>ℹ️ <?= h(t('Copiar comandes')) ?></b></p><ul>
  <li><?= h(t('A dalt, tria el proveïdor (F2 per cercar-lo), les dates i si vols les pendents o les rebudes, i toca Mostrar.')) ?></li>
  <li><?= h(t('Marca una comanda o més d\'una. «Veure» ensenya les línies, amb el preu de la comanda i l\'actual.')) ?></li>
  <li><?= h(t('Posa la data nova i toca «Crear comandes noves»: de cada comanda marcada se\'n fa una de nova, del mateix proveïdor i sèrie, amb el número següent. Queda pendent de rebre encara que la vella ja s\'hagi rebut.')) ?></li>
  <li><?= h(t('Preus: els de la comanda vella o els actuals de la fitxa del proveïdor (si un article no en té, es queda el de la comanda).')) ?></li>
  <li><?= h(t('Els articles de baixa surten avisats en taronja i no es copien, si no marques «Copiar també els articles de baixa». Un proveïdor de baixa no es pot copiar.')) ?></li>
  <li><?= h(t('En acabar surten les comandes creades: toca el número per obrir-la i canviar les quantitats.')) ?></li>
</ul></div>
<form method="get" id="ccfil" class="fila filtre" action="compra_copiar.php">
  <label class="c"><span><?= h(t('Proveïdor')) ?></span><input name="prov" id="ccprov" value="<?= $prov ?: '' ?>" class="n" style="width:8ch" data-cerca="proveidors" data-cerca-titol="<?= h(t('Cercar proveïdor')) ?> (F2)"></label>
  <b><?= h($prov ? ($provd !== '' ? $provd : t('Aquest proveïdor no existeix.')) : '') ?></b>
  <label class="c"><span><?= h(t('Des de')) ?></span><input type="date" name="des" value="<?= h($des) ?>"></label>
  <label class="c"><span><?= h(t('Fins a')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label>
  <label class="c"><span><?= h(t('Estat')) ?></span><select name="est"><?php foreach (['tot' => 'Totes les comandes', 'pen' => 'Només pendents', 'reb' => 'Només rebudes'] as $ek => $ev) echo '<option value="' . $ek . '"' . ($est === $ek ? ' selected' : '') . '>' . h(t($ev)) . '</option>'; ?></select></label>
  <button type="submit" id="bmostra"><?= h(t('Mostrar')) ?></button>
</form>
<?php if ($fet): ?>
<div class="ccfet"><b><?= h(t('Comandes creades')) ?> · <?= h($dia($fet['fec'])) ?></b>
  <table><thead><tr><th><?= h(t('Comanda nova')) ?></th><th><?= h(t('Copiat de')) ?></th><th><?= h(t('Proveïdor')) ?></th><th class="n"><?= h(t('Lín.')) ?></th><th class="n"><?= h(t('Total')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($fet['fets'] as $f) echo '<tr><td>' . ($fet['any'] === $any ? '<a class="ccobre" href="compra.php?t=com&amp;k=' . h(rawurlencode($f['k'])) . '" title="' . h(t('Obrir')) . '">' . h($f['nom']) . '</a>' : h($f['nom'])) . '</td><td>' . h($f['de'] . ' · ' . $dia($f['def'])) . '</td><td>' . h($f['prov']) . '</td><td class="n">' . (int)$f['nlin'] . '</td><td class="n">' . $m2($f['tot']) . '</td><td class="ccav">' . implode('<br>', array_map('h', $f['avisos'])) . '</td></tr>'; ?>
  </tbody></table>
  <?php if ($fet['no']): ?><p class="ccav"><?= h(t('No copiades')) ?>: <?= implode(' · ', array_map(fn($n) => h(trim($n[0] . ' ' . $n[1]) . ': ' . $n[2]), $fet['no'])) ?></p><?php endif; ?>
</div>
<?php endif; ?>
<form method="post" id="fitxa" class="fitxa" action="compra_copiar.php?<?= h(http_build_query($filtres)) ?>" data-no-pregunta data-msg-cap="<?= h(t('Marca alguna comanda.')) ?>" data-msg-data="<?= h(t('Posa la data de les comandes noves.')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="tok" value="<?= bin2hex(random_bytes(12)) ?>">
<div class="fila ccnova">
  <label class="c"><span><b><?= h(t('Data de les comandes noves')) ?></b></span><input type="date" name="data_nova" value="<?= h($nova) ?>"></label>
  <label class="c"><span><?= h(t('Preus')) ?></span><select name="preus"><option value="com"><?= h(t('Els de la comanda')) ?></option><option value="act"<?= $actuals ? ' selected' : '' ?>><?= h(t('Els actuals del proveïdor')) ?></option></select></label>
  <label class="k"><input type="checkbox" name="amb_baixes" value="1"<?= $ambBaixes ? ' checked' : '' ?>> <?= h(t('Copiar també els articles de baixa')) ?></label>
  <button type="submit" name="desar" value="1" id="cccrea"><?= h(t('Crear comandes noves')) ?> (<span id="ccn">0</span>)</button>
</div>
<div class="rej" id="ccrej"><table><thead><tr><th><input type="checkbox" id="cctots" title="<?= h(t('Marcar tots')) ?>" aria-label="<?= h(t('Marcar tots')) ?>"></th><th><?= h(t('Comanda')) ?></th><th><?= h(t('Data')) ?></th><th><?= h(t('Proveïdor')) ?></th><th><?= h(t('Referència')) ?></th><th class="n"><?= h(t('Lín.')) ?></th><th class="n"><?= h(t('Total')) ?></th><th><?= h(t('Estat')) ?></th><th></th><th></th></tr></thead><tbody>
<?php foreach ($rs as $r) {
    $x = $r['any'] . '-' . $r['alb_clave']; $nom = $r['alb_serie'] . '-' . $r['alb_num']; $reb = trim((string)$r['alb_fact']);
    $mot = !$r['vcod'] ? t('El proveïdor no existeix') : (!empty($r['g_baj']) && (string)$r['g_baj'] <= $avui ? t('Proveïdor de baixa') : (!(int)$r['nlin'] ? t('Sense línies') : ''));
    $si = $mot === '' && isset($marcades[$x]);
    echo '<tr class="ccr' . ($si ? ' ccon' : '') . '" data-x="' . h($x) . '"><td>' . ($mot === '' ? '<input type="checkbox" name="sel[]" value="' . h($x) . '"' . ($si ? ' checked' : '') . ' aria-label="' . h($nom) . '">' : '') . '</td><td><b>' . h($nom) . '</b></td><td>' . h($dia($r['alb_fec'])) . '</td><td>' . h(trim($r['alb_cli'] . ' ' . $r['provd'])) . '</td><td>' . h((string)$r['alb_ref']) . '</td><td class="n">' . (int)$r['nlin'] . '</td><td class="n">' . $m2($r['alb_pts']) . '</td>'
       . '<td>' . h($reb !== '' ? t('Rebuda') . ' · ' . t('Albarà') . ' ' . $reb : t('Pendent')) . '</td><td class="ccav">' . h($mot !== '' ? $mot : ((int)$r['nbaixa'] ? '⚠ ' . t('Articles de baixa') . ': ' . (int)$r['nbaixa'] : '')) . '</td><td><button type="button" class="ccveu" aria-expanded="false">' . h(t('Veure')) . '</button></td></tr>';
}
if (!$rs) echo '<tr><td colspan="10" class="mut">' . h(t('No hi ha cap comanda amb aquests filtres.')) . '</td></tr>'; ?>
</tbody></table></div>
<?php if (count($rs) >= $MAX) echo '<p class="mut">' . h(sprintf(t('Només surten les %d més noves: afina els filtres.'), $MAX)) . '</p>'; ?>
</form>
<script>
(function () {
  var ff = document.getElementById('ccfil'), f = document.getElementById('fitxa'), tots = document.getElementById('cctots'), crea = document.getElementById('cccrea'), enviant = false;
  function caixes() { return Array.prototype.slice.call(f.querySelectorAll('input[name="sel[]"]')); }
  function compte() {
    var n = 0, cs = caixes(); cs.forEach(function (c) { if (c.checked) n++; c.closest('tr').classList.toggle('ccon', c.checked); });
    document.getElementById('ccn').textContent = n; crea.disabled = !n; tots.checked = n > 0 && n === cs.length;
  }
  document.getElementById('ccinfb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('ccinf'); p.hidden = !p.hidden; };
  ff.addEventListener('change', function (ev) { if (ev.target.name === 'est' || ev.target.name === 'prov') ff.submit(); });
  tots.addEventListener('change', function () { var v = tots.checked; caixes().forEach(function (c) { c.checked = v; }); compte(); });
  f.addEventListener('change', function (ev) { if (ev.target.name === 'sel[]') compte(); });
  // Veure: les línies a sota de la comanda; tocar la resta de la fila la marca o la desmarca
  f.querySelector('#ccrej tbody').addEventListener('click', function (ev) {
    var tr = ev.target.closest('tr.ccr'); if (!tr || ev.target.tagName === 'INPUT') return;
    var b = ev.target.closest('.ccveu');
    if (!b) { var c = tr.querySelector('input[name="sel[]"]'); if (c) { c.checked = !c.checked; compte(); } return; }
    var d = tr.nextElementSibling;
    if (d && d.classList.contains('ccdet')) { d.remove(); b.setAttribute('aria-expanded', 'false'); return; }
    d = document.createElement('tr'); d.className = 'ccdet'; d.innerHTML = '<td colspan="10">…</td>'; tr.after(d); b.setAttribute('aria-expanded', 'true');
    fetch('compra_copiar.php?veure=' + encodeURIComponent(tr.dataset.x), { credentials: 'same-origin' }).then(function (r) { if (!r.ok || r.redirected) throw 0; return r.text(); })
      .then(function (t) { d.firstChild.innerHTML = t; }).catch(function () { d.remove(); b.setAttribute('aria-expanded', 'false'); });
  });
  f.addEventListener('submit', function (ev) {
    var m = !caixes().some(function (c) { return c.checked; }) ? f.dataset.msgCap : (!f.elements.data_nova.value ? f.dataset.msgData : '');
    if (enviant || m) { ev.preventDefault(); if (m) window.erpPregunta(m, true); return; }
    enviant = true;   // el servidor també ho controla (tok)
  });
  window.addEventListener('pageshow', function () { enviant = false; compte(); });
  compte(); var on = f.querySelector('tr.ccon'); if (on) on.scrollIntoView({ block: 'center' });   // oberta des d'una comanda: que es vegi
})();
</script>
<?php finestra_fi(); foot();
