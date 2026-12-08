<?php
// 2.611 (08/12/2026, l'usuari: «comprobar mínimos y proponer mientras se consuma»): COMPROVAR MÍNIMS, des de Comandes de compra (compra.php?t=com).
// La llista del que s'ha de demanar, per proveïdor, amb la quantitat proposada; es repassa i «Crear comandes» en fa una per proveïdor. Res no s'envia sol.
// Un article per sota del mínim que ja no es consumeix surt sense marcar. Els càlculs: inc/minims.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/compres.php';
require __DIR__ . '/inc/minims.php';
require_login();
if (!pot_entrar('compra.php')) { header('Location: inici.php'); exit; }
$err = '';
prov_alm_columna(); try { inv_taules(); } catch (Throwable $e) { error_log('erpweb compra_minims: ' . $e->getMessage()); }   // fora de cap transacció
$any = any_actual(); $g = $_GET; $nova = (int)date('Y') === $any ? date('Y-m-d') : "$any-12-31";
$ent = fn($v): int => is_scalar($v) ? max(0, (int)$v) : 0;
$prov = $ent($g['prov'] ?? 0); $alm = $ent($g['alm'] ?? 0);
$dies = min(90, $ent($g['dies'] ?? $_COOKIE['erp_min_dies'] ?? 7));                 // es recorda en aquest navegador
if (isset($g['dies'])) setcookie('erp_min_dies', (string)$dies, ['expires' => time() + 400 * 86400, 'samesite' => 'Lax', 'httponly' => true]);
$num = fn($v, int $d = 2): string => ($t = number_format((float)$v, $d, ',', '.')) && strpos($t, ',') !== false ? rtrim(rtrim($t, '0'), ',') : $t;
$filtres = ['prov' => $prov ?: '', 'alm' => $alm ?: '', 'dies' => $dies]; $posat = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $tok = preg_replace('/[^a-f0-9]/', '', (string)($_POST['tok'] ?? '')); $tornar = 'compra_minims.php?' . http_build_query($filtres + ['fet' => $tok]);
    if ($tok !== '' && isset($_SESSION['commin'][$tok])) { header('Location: ' . $tornar, true, 303); exit; }   // premut dues vegades: no se'n fan més
    $nova = (string)($_POST['data_nova'] ?? '');
    try {
        if ($tok === '') throw new RuntimeException('Torna a carregar la pàgina.');
        $tria = [];
        foreach ((array)($_POST['l'] ?? []) as $a => $l) {
            if (!is_array($l)) continue; $posat[(int)$a] = $l; if (empty($l['si'])) continue;
            $c = str_replace(',', '.', trim((string)($l['can'] ?? ''))); if ($c === '') $c = '0';
            if (!is_numeric($c) || (float)$c < 0) throw new RuntimeException(sprintf(t('Quantitat incorrecta a l\'article %d.'), (int)$a));
            if ((float)$c > 0) $tria[] = ['art' => (int)$a, 'num' => (int)($l['num'] ?? 0), 'can' => round((float)$c, 4), 'pen' => (float)($l['pen'] ?? 0)];
        }
        if (!$tria) throw new RuntimeException('Marca algun article.');
        if (count(array_filter($posat, fn($l) => !empty($l['si']))) < $ent($_POST['n'] ?? 0)) throw new RuntimeException('Hi ha massa articles marcats: fes-ho per proveïdor.');   // PHP retalla els formularis molt llargs (max_input_vars)
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $nova, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) throw new RuntimeException('Posa la data de les comandes noves.');
        if ((int)$m[1] !== $any) throw new RuntimeException(sprintf(t('La data de les comandes noves ha de ser de l\'exercici %d.'), $any));
        $pdo = db(); $pdo->beginTransaction(); [$fets, $no] = min_crear($tria, $any, $nova, $alm);
        if (!$fets) throw new RuntimeException(t('No s\'ha fet cap comanda') . ': ' . implode(' · ', array_map(fn($n) => $n[0] . ': ' . $n[1], $no)));
        $pdo->commit();
        $_SESSION['commin'] = array_slice((array)($_SESSION['commin'] ?? []), -9, null, true) + [$tok => ['any' => $any, 'fec' => $nova, 'fets' => $fets, 'no' => $no]];
        registre('comandes_minims', $nova . ' · ' . mb_substr(implode(', ', array_map(fn($f) => $f['nom'] . ' ' . $f['prov'], $fets)), 0, 150));
        header('Location: ' . $tornar, true, 303); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb compra_minims: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage()); }
}
$fet = is_string($g['fet'] ?? null) ? ($_SESSION['commin'][$g['fet']] ?? null) : null;
$R = ['ls' => [], 'nmin' => 0, 'sense' => []]; @set_time_limit(120);
try { $R = min_proposta($dies, $prov, $alm); } catch (Throwable $e) { error_log('erpweb compra_minims: ' . $e->getMessage()); $err = $err ?: ($e instanceof PDOException ? motivo_bd($e) : $e->getMessage()); }
$alms = f_opciones('almacen'); $grups = [];
foreach ($R['ls'] as $l) { $k = (int)($l['files'][0]['art_prov'] ?? 0); $grups[$k] ??= ['nom' => $k ? trim($k . ' ' . $l['files'][0]['provd']) : t('Sense proveïdor'), 'ls' => []]; $grups[$k]['ls'][] = $l; }
uasort($grups, fn($a, $b) => [!$a['ls'][0]['files'], $a['nom']] <=> [!$b['ls'][0]['files'], $b['nom']]);
$provd = $prov ? trim((string)(q1('SELECT g_des FROM proveed WHERE g_cod = ?', [$prov])['g_des'] ?? '')) : '';

head('Comprovar mínims');
finestra('Comprovar mínims', 'com_pend', [['desar', 'Acceptar (Ctrl+S)', 'submit:desar'], '|', ['compra', 'Comandes', 'href:compra.php?t=com'], ['inf', 'INF', 'id:cminfb'], ['exit', 'Sortir', 'href:inici.php']],
    ($fet ? '<span class="okmsg" role="status">' . h(t('Comandes creades') . ': ' . count($fet['fets'])) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : ''));
?>
<style>
.cminf,.cmfet,.cmavis{background:#fffbe6;border:1px solid #e0c96a;padding:6px 12px;border-radius:4px;margin:0 0 8px;color:#000}.cmfet{background:#eefbe9;border-color:#8cc67a}.cmavis{background:#fff1e6;border-color:#e0a070}.cmavis a{color:#000;font-weight:700}
.cmfet a{font-weight:700;font-size:15px;color:#000;margin-right:6px}.cmfet li{margin:2px 0}.cmav{color:#a33c00;font-weight:600}
.cmnova{align-items:center;gap:14px;margin:0 0 8px;padding:6px 10px;background:#e8f0fb;border:1px solid #9fb3d6;border-radius:4px}
#cmcrea,#cmmostra{color:#000;background:#bfe6b0;border:1px solid #6aa653;border-radius:5px;padding:6px 14px;font-weight:700;cursor:pointer}#cmmostra{background:#fff;border-color:#9fb3d6;padding:3px 14px}#cmcrea:disabled{background:#e6e6e6;border-color:#bbb;cursor:default}
#cmrej{flex:1;max-height:none;min-height:140px}#cmrej td{font-size:14px;padding:4px 6px}#cmrej input[type=checkbox]{width:19px;height:19px;vertical-align:middle}#cmrej tr.cmg td{background:#dbe6f6;font-weight:700}#cmrej tr.cmon td{background:#dff3d6}
#cmrej .cmcan{width:9ch;text-align:right;font-weight:700;font-size:15px}#cmrej td a{color:#000}
</style>
<div id="cminf" class="cminf" hidden><p><b>ℹ️ <?= h(t('Comprovar mínims')) ?></b></p><ul>
  <li><?= h(t('Surten els articles que tenen «Stock Mínim» a la seva fitxa (Articles › General) quan el que hi ha, més el que ja està demanat i no s\'ha rebut, és menys que el mínim.')) ?></li>
  <li><?= h(t('Proposta = el que falta fins al mínim + el que es gastarà els dies que posis a «Dies de consum». Amb 0 dies, només fins al mínim. Si el proveïdor porta l\'article en caixes, s\'arrodoneix a caixes senceres.')) ?></li>
  <li><?= h(sprintf(t('Consum = el que ha sortit de mitjana al dia els últims %d dies: albarans de venda i matèries gastades a l\'Obrador. El que ja no es consumeix surt sense marcar.'), MIN_FINESTRA)) ?></li>
  <li><?= h(sprintf(t('Demanat = comandes sense rebre dels últims %d dies. Les més velles no compten.'), MIN_FINESTRA)) ?></li>
  <li><?= h(t('L\'estoc és el de l\'últim inventari + entrades − sortides. Si un magatzem no té cap inventari, el seu estoc no baixa amb el consum: fes-lo a Iniciar Stock / Inventari.')) ?></li>
  <li><?= h(t('Canvia les quantitats que vulguis (Intro baixa a la següent) i toca «Crear comandes»: se\'n fa una per proveïdor, amb els preus actuals. No s\'envia res al proveïdor.')) ?></li>
</ul></div>
<form method="get" id="cmfil" class="fila filtre" action="compra_minims.php">
  <label class="c"><span><?= h(t('Proveïdor')) ?></span><input name="prov" value="<?= $prov ?: '' ?>" class="n" style="width:8ch" data-cerca="proveidors" data-cerca-titol="<?= h(t('Cercar proveïdor')) ?> (F2)"></label>
  <b><?= h($prov ? ($provd !== '' ? $provd : t('Aquest proveïdor no existeix.')) : '') ?></b>
  <label class="c"><span><?= h(t('Magatzem')) ?></span><select name="alm"><option value=""><?= h(t('Tots')) ?></option><?php foreach ($alms as $ak => $ad) echo '<option value="' . h((string)$ak) . '"' . ((int)$ak === $alm ? ' selected' : '') . '>' . h($ak . ' - ' . $ad) . '</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Dies de consum')) ?></span><input name="dies" value="<?= $dies ?>" class="n" inputmode="numeric" style="width:5ch"></label>
  <button type="submit" id="cmmostra"><?= h(t('Mostrar')) ?></button>
</form>
<?php if ($fet): ?><div class="cmfet"><b><?= h(t('Comandes creades')) ?> · <?= h(date('d/m/y', strtotime($fet['fec']))) ?></b><ul>
  <?php foreach ($fet['fets'] as $f) echo '<li>' . ($fet['any'] === $any ? '<a href="compra.php?t=com&amp;k=' . h(rawurlencode($f['k'])) . '" title="' . h(t('Obrir')) . '">' . h($f['nom']) . '</a>' : h($f['nom'])) . h($f['prov'] . ' · ' . $f['nlin'] . ' ' . t('Lín.') . ' · ' . number_format((float)$f['tot'], 2, ',', '.') . ' €') . '</li>'; ?></ul>
  <?php if ($fet['no']): ?><p class="cmav"><?= h(t('No demanats')) ?>: <?= h(implode(' · ', array_map(fn($n) => $n[0] . ': ' . $n[1], $fet['no']))) ?></p><?php endif; ?></div><?php endif; ?>
<?php if ($R['sense'] && $R['nmin']): ?><div class="cmavis">⚠ <?= h(t('Magatzems sense inventari (l\'estoc no baixa amb el consum)')) ?>: <?= h(implode(', ', array_map(fn($m) => trim($m . ' ' . ($alms[$m] ?? '')), $R['sense']))) ?>. <?php if (pot_entrar('inventari.php')): ?><a href="inventari.php?alm=<?= (int)$R['sense'][0] ?>"><?= h(t('Fer l\'inventari')) ?></a><?php endif; ?></div><?php endif; ?>
<form method="post" id="fitxa" class="fitxa" action="compra_minims.php?<?= h(http_build_query($filtres)) ?>" data-no-pregunta data-msg-cap="<?= h(t('Marca algun article.')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="tok" value="<?= bin2hex(random_bytes(12)) ?>"><input type="hidden" name="n" value="">
<div class="fila cmnova"><label class="c"><span><b><?= h(t('Data de les comandes noves')) ?></b></span><input type="date" name="data_nova" value="<?= h($nova) ?>"></label>
  <button type="submit" name="desar" value="1" id="cmcrea"><?= h(t('Crear comandes')) ?> (<span id="cmn">0</span>)</button> <span class="mut"><?= h(t('Una per proveïdor. No s\'envia res: després la pots repassar.')) ?></span></div>
<div class="rej" id="cmrej"><table><thead><tr><th></th><th class="n"><?= h(t('Article')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Stock')) ?></th><th class="n"><?= h(t('Mínim')) ?></th><th class="n"><?= h(t('Demanat')) ?></th><th class="n"><?= h(t('Consum / dia')) ?></th><th><?= h(t('Queda per a')) ?></th><th class="n"><?= h(t('Quantitat a demanar')) ?></th><th><?= h(t('Caixes')) ?></th><th><?= h(t('Proveïdor')) ?></th></tr></thead><tbody>
<?php foreach ($grups as $gk => $gr) {
    echo '<tr class="cmg"><td>' . ($gk ? '<input type="checkbox" class="cmtot" data-g="' . $gk . '" aria-label="' . h($gr['nom']) . '">' : '') . '</td><td colspan="10">' . h($gr['nom']) . ' (' . count($gr['ls']) . ')' . ($gk ? '' : ' · ' . h(t('posa\'n un a la fitxa de l\'article, pestanya Proveïdors'))) . '</td></tr>';
    foreach ($gr['ls'] as $l) {
        $a = $l['art']; $o = $posat[$a] ?? null; $si = $o ? !empty($o['si']) : !$err && $l['con'] > 0; $can = $o ? (string)($o['can'] ?? '') : str_replace('.', ',', (string)(float)$l['can']); $nf = $o ? (int)($o['num'] ?? 0) : 0; $n = 'l[' . $a . ']';
        echo '<tr class="cml" data-g="' . $gk . '" data-cal="' . h((string)round($l['cal'], 4)) . '"><td>' . ($gk ? '<input type="checkbox" class="cmsi" name="' . $n . '[si]" value="1"' . ($si ? ' checked' : '') . ' aria-label="' . h($l['des']) . '"><input type="hidden" name="' . $n . '[pen]" value="' . h((string)$l['pen']) . '">' : '') . '</td>'
           . '<td class="n"><a href="articles.php?c=' . $a . '">' . $a . '</a></td><td>' . h($l['des']) . '</td><td class="n' . ($l['st'] < 0 ? ' cmav' : '') . '"' . ($l['st'] < 0 ? ' title="' . h(t('Estoc negatiu: es compta com a 0. Repassa l\'inventari.')) . '"' : '') . '>' . $num($l['st']) . '</td><td class="n">' . $num($l['min']) . '</td><td class="n">' . ($l['pen'] ? $num($l['pen']) : '') . '</td><td class="n">' . ($l['con'] > 0 ? $num($l['con']) : '') . '</td>'
           . '<td>' . ($l['dura'] === null ? '<span class="mut">' . h(t('No es consumeix')) . '</span>' : '<span' . ($l['dura'] < 3 ? ' class="cmav"' : '') . '>' . $l['dura'] . ' ' . h(t($l['dura'] === 1 ? 'dia' : 'dies')) . '</span>') . '</td>';
        if (!$gk) { echo '<td class="n">' . $num($l['can']) . '</td><td></td><td></td></tr>'; continue; }
        echo '<td class="n"><input class="cmcan" name="' . $n . '[can]" value="' . h($can) . '" inputmode="decimal" autocomplete="off"></td><td class="cmcx"></td><td><select name="' . $n . '[num]" class="cmnum">';
        foreach ($l['files'] as $f) echo '<option value="' . (int)$f['art_num'] . '" data-env="' . h((string)(float)$f['art_cenv']) . '"' . ((int)$f['art_num'] === $nf ? ' selected' : '') . '>' . h(trim($f['art_prov'] . ' ' . $f['provd']) . ' · ' . $num((float)$f['art_en'] > 0 ? $f['art_en'] : $f['art_pcom'], 4) . ' €') . '</option>';
        echo '</select></td></tr>';
    }
}
if (!$R['ls']) echo '<tr><td colspan="11" class="mut">' . h(t(!$R['nmin'] ? 'Cap article té Stock Mínim: posa\'l a la fitxa de cada article (Articles › General).' : 'Cap article per sota del mínim: no cal demanar res.')) . '</td></tr>'; ?>
</tbody></table></div>
</form>
<script>
(function () {
  var ff = document.getElementById('cmfil'), f = document.getElementById('fitxa'), crea = document.getElementById('cmcrea'), enviant = false;
  function tots(s) { return Array.prototype.slice.call(f.querySelectorAll(s)); }
  function num(v) { var n = parseFloat(String(v || '').replace(',', '.')); return isNaN(n) ? 0 : n; }
  function txt(n) { return String(Math.round(n * 1000) / 1000).replace('.', ','); }
  function env(tr) { var o = tr.querySelector('.cmnum'); return o ? num(o.options[o.selectedIndex].dataset.env) : 0; }
  function caixes(tr) { var e = env(tr), c = num(tr.querySelector('.cmcan').value), x = tr.querySelector('.cmcx'); x.textContent = e > 0 && c ? txt(c / e) + ' × ' + txt(e) : ''; }
  function compte() {
    var n = 0; tots('.cmsi').forEach(function (c) { if (c.checked) n++; c.closest('tr').classList.toggle('cmon', c.checked); });
    tots('.cmtot').forEach(function (t) { t.checked = tots('tr.cml[data-g="' + t.dataset.g + '"] .cmsi').every(function (c) { return c.checked; }); });
    document.getElementById('cmn').textContent = n; crea.disabled = !n;
  }
  document.getElementById('cminfb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('cminf'); p.hidden = !p.hidden; };
  ff.addEventListener('change', function (ev) { if (ev.target.name === 'alm' || ev.target.name === 'prov') ff.submit(); });
  f.addEventListener('change', function (ev) {
    var x = ev.target, tr = x.closest('tr.cml');
    if (x.classList.contains('cmtot')) tots('tr.cml[data-g="' + x.dataset.g + '"] .cmsi').forEach(function (c) { c.checked = x.checked; });
    // un altre proveïdor pot portar una altra caixa: la proposta es torna a arrodonir
    if (tr && x.classList.contains('cmnum')) { var e = env(tr) || 1; tr.querySelector('.cmcan').value = txt(Math.ceil(Math.round(num(tr.dataset.cal) / e * 1e6) / 1e6) * e); caixes(tr); }
    compte();
  });
  f.addEventListener('input', function (ev) { if (!ev.target.classList.contains('cmcan')) return; var tr = ev.target.closest('tr'); caixes(tr); tr.querySelector('.cmsi').checked = num(ev.target.value) > 0; compte(); });
  // Intro (o fletxes) a la quantitat: la següent de la columna
  f.addEventListener('keydown', function (ev) {
    if (!ev.target.classList.contains('cmcan') || ['Enter', 'ArrowDown', 'ArrowUp'].indexOf(ev.key) < 0) return;
    ev.preventDefault(); ev.stopPropagation(); var cs = tots('.cmcan'), n = cs[cs.indexOf(ev.target) + (ev.key === 'ArrowUp' ? -1 : 1)]; if (n) { n.focus(); n.select(); }
  });
  f.addEventListener('submit', function (ev) {
    var n = tots('.cmsi:checked').length;
    if (!enviant && n) {   // el servidor també ho controla (tok); només s'envien les marcades
      enviant = true; f.elements.n.value = n; tots('tr.cml').forEach(function (tr) { var c = tr.querySelector('.cmsi'); if (c && !c.checked) tr.querySelectorAll('input,select').forEach(function (i) { i.disabled = true; }); }); return;
    }
    ev.preventDefault(); if (!enviant) window.erpPregunta(f.dataset.msgCap, true);
  });
  window.addEventListener('pageshow', function () { enviant = false; tots('tr.cml input,tr.cml select').forEach(function (i) { i.disabled = false; }); tots('tr.cml').forEach(function (tr) { if (tr.querySelector('.cmcan')) caixes(tr); }); compte(); });
})();
</script>
<?php finestra_fi(); foot();
