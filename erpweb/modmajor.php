<?php
// Comptabilitat › Modificar el Major (2.513, com FACWIN Mayor.pas): els moviments d'una subcompta amb el saldo acumulat. Intro, doble clic o tocar
// el número obre l'apunt; en desar-lo o sortir-ne es torna aquí. Subcompta anterior / següent amb moviments i impressió del major d'aquesta subcompta.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$any = any_actual(); $f = ficha_empresa(); $g = $_GET;
$ini = substr((string)($f['g_fei'] ?? ''), 0, 10) ?: "$any-01-01"; $fi = substr((string)($f['g_fef'] ?? ''), 0, 10) ?: "$any-12-31";
$D = fn($k, $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g[$k] ?? '')) ? (string)$g[$k] : $def;
$des = $D('des', $ini); $fin = $D('fin', $fi);
$cta = preg_replace('/\W/', '', (string)($g['cta'] ?? ''));
$ser = veu_serie() && in_array($g['ser'] ?? 'A', ['A', 'B', 'T'], true) ? (string)($g['ser'] ?? 'A') : 'A';   // T = totes
$ws = $ser === 'T' ? '' : " AND lin_ser = '$ser'";
$nom = ''; $err = ''; $ls = []; $ant = 0.0; $nav = ['a' => null, 's' => null];
try {
    if ($cta !== '') {
        $s = q1('SELECT g_des FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $cta]);
        if (!$s) $err = t('Aquesta subcompta no existeix.'); else $nom = (string)$s['g_des'];
        $a = q1("SELECT COALESCE(SUM(lin_deb), 0) - COALESCE(SUM(lin_hab), 0) s FROM diario WHERE `any` = ? AND lin_cta = ? AND lin_fec < ?$ws", [$any, $cta, $des]); $ant = round((float)($a['s'] ?? 0), 2);
        $ls = q("SELECT d.lin_ser, d.lin_doc, d.lin_num, d.lin_fec, d.lin_des, d.lin_deb, d.lin_hab, d.lin_par, d.lin_cen, s.g_des pnom FROM diario d LEFT JOIN subcta s ON s.`any` = d.`any` AND s.g_cod = d.lin_par
                 WHERE d.`any` = ? AND d.lin_cta = ? AND d.lin_fec BETWEEN ? AND ?" . str_replace('lin_ser', 'd.lin_ser', $ws) . ' ORDER BY d.lin_fec, d.lin_doc, d.lin_num', [$any, $cta, $des, $fin]);
    }
    $nav = q1("SELECT MAX(CASE WHEN lin_cta < ? THEN lin_cta END) a, MIN(CASE WHEN lin_cta > ? THEN lin_cta END) s FROM diario WHERE `any` = ? AND lin_fec BETWEEN ? AND ?$ws", [$cta, $cta, $any, $des, $fin]) ?? $nav;
} catch (Throwable $e) { error_log('erpweb modmajor: ' . $e->getMessage()); $err = motivo_bd($e); }
$url = fn(string $c) => 'modmajor.php?' . http_build_query(['cta' => $c, 'des' => $des, 'fin' => $fin, 'ser' => $ser]);
$E = fn($x) => number_format((float)$x, 2, ',', '.'); $E0 = fn($x) => abs((float)$x) < 0.005 ? '' : number_format((float)$x, 2, ',', '.');
head('Modificar el Major');
finestra('Modificar el Major', 'major', [
    ['ant', 'Subcompta anterior amb moviments', ($nav['a'] ?? null) !== null ? 'href:' . $url((string)$nav['a']) : null], ['seg', 'Subcompta següent amb moviments', ($nav['s'] ?? null) !== null ? 'href:' . $url((string)$nav['s']) : null], '|',
    ['imprimir', 'Imprimir', $cta !== '' && $nom !== '' ? 'pdf:comptes_imp.php?' . http_build_query(['m' => 'major', 'cta_i' => $cta, 'cta_f' => $cta, 'des' => $des, 'fin' => $fin, 'ser' => $ser === 'T' ? '' : $ser, 'regul' => 1]) : null],
    ['exit', 'Sortir', 'href:inici.php']], $err !== '' ? '<span class="err" role="alert">' . h($err) . '</span>' : '');
?>
<style>
.mmaj{border-collapse:collapse;width:100%;background:#fff;color:#000}.mmaj th{position:sticky;top:0;background:#e8eef7;color:#000;text-align:left;padding:5px 7px;cursor:pointer;white-space:nowrap}.mmaj td{padding:4px 7px;border-bottom:1px solid #e3e8f0;white-space:nowrap}
.mmaj .n{text-align:right;font-variant-numeric:tabular-nums}.mmaj tbody tr{cursor:pointer}.mmaj tbody tr:hover{background:#f5f8fd}.mmaj tbody tr.sel{background:#ffefc2}.mmaj tfoot td{font-weight:700;background:#f7f9fc}.mmaj a{color:#1d56a5;font-weight:700}
.mmrej{max-height:calc(100vh - 260px);overflow:auto;border:1px solid #d5deea;outline:0}
</style>
<form method="get" action="modmajor.php" id="fmm" class="fila" style="align-items:end;margin-bottom:8px">
  <label class="c"><span><?= h(t('Subcompta')) ?></span><input name="cta" id="mcta" value="<?= h($cta) ?>" maxlength="10" style="width:12ch" autocomplete="off" data-cerca="subctes" data-cerca-titol="<?= h(t('Cercar subcompta')) ?> (F2)"<?= $ls ? '' : ' autofocus' ?>></label>
  <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= h($des) ?>"></label>
  <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label>
  <?php if (veu_serie()): ?><label class="c"><span><?= h(t('Sèrie')) ?></span><select name="ser"><?php foreach (['A' => 'A', 'B' => 'B', 'T' => 'Totes'] as $k => $tx) echo '<option value="' . $k . '"' . ($k === $ser ? ' selected' : '') . '>' . h(t($tx)) . '</option>'; ?></select></label><?php endif; ?>
  <button type="submit">🔍 <?= h(t('Veure')) ?></button>
  <b style="font-size:17px"><?= h($nom) ?></b>
</form>
<script>document.getElementById('mcta').addEventListener('change', function () { var i = this; setTimeout(function () { if (i.value.trim()) i.form.submit(); }, 60); });</script>
<?php if ($cta !== '' && $nom !== ''): $s = $ant; $td = 0.0; $th = 0.0; $torna = rawurlencode($url($cta)); ?>
<div class="mmrej" tabindex="0" id="mmrej"><table class="mmaj" id="mmaj"><thead><tr><?php foreach ([['Data', ''], ['Apunt', 'n'], ['Concepte', ''], ['Deure', 'n'], ['Haver', 'n'], ['Saldo', 'n'], ['Contrapartida', ''], ['Centre Co.', 'n']] as $i => [$tx, $cl]) echo '<th data-c="' . $i . '"' . ($cl ? ' class="n"' : '') . ' title="' . h(t('Clic: ordenar per aquesta columna')) . '">' . h(t($tx)) . '</th>'; ?></tr></thead>
<tbody>
<?php foreach ($ls as $l) { $d = (float)$l['lin_deb']; $hb = (float)$l['lin_hab']; $s += $d - $hb; $td += $d; $th += $hb;
    $k = $l['lin_ser'] . $l['lin_doc'];
    echo '<tr data-k="' . h($k) . '" data-u="' . h('apunts.php?s=' . rawurlencode((string)$l['lin_ser']) . '&n=' . (int)$l['lin_doc'] . '&torna=' . $torna) . '"><td data-v="' . h(substr((string)$l['lin_fec'], 0, 10)) . '">' . date('d/m/Y', strtotime((string)$l['lin_fec'])) . '</td><td class="n" data-v="' . (int)$l['lin_doc'] . '"><a href="' . h('apunts.php?s=' . rawurlencode((string)$l['lin_ser']) . '&n=' . (int)$l['lin_doc'] . '&torna=' . $torna) . '">' . h($ser === 'T' ? $k : (string)$l['lin_doc']) . '</a></td><td>' . h((string)$l['lin_des']) . '</td>'
       . '<td class="n" data-v="' . $d . '">' . $E0($d) . '</td><td class="n" data-v="' . $hb . '">' . $E0($hb) . '</td><td class="n" data-v="' . round($s, 2) . '">' . $E($s) . '</td><td>' . h(trim((string)$l['lin_par'] . ' ' . (string)$l['pnom'])) . '</td><td class="n" data-v="' . (int)$l['lin_cen'] . '">' . h((string)$l['lin_cen']) . '</td></tr>'; }
  if (!$ls) echo '<tr><td colspan="8">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr>'; ?>
</tbody><tfoot><tr><td colspan="3"><?= h(t('Saldo anterior')) ?>: <?= $E($ant) ?> · <?= count($ls) ?> <?= h(t('línies')) ?></td><td class="n"><?= $E($td) ?></td><td class="n"><?= $E($th) ?></td><td class="n"><?= $E($s) ?></td><td colspan="2"></td></tr></tfoot></table></div>
<p class="mut"><?= h(t('Fletxes i Intro, doble clic o el número: obre l\'apunt per modificar-lo; en acabar es torna aquí.')) ?></p>
<script>
(function () {
  var rej = document.getElementById('mmrej'), tb = document.querySelector('#mmaj tbody'), files = [].slice.call(tb.querySelectorAll('tr[data-u]')); if (!files.length) return;
  var K = 'erp_mmaj_' + <?= json_encode($cta) ?>, sel = null;
  function marca(tr, veu) { if (sel) sel.classList.remove('sel'); sel = tr; tr.classList.add('sel'); if (veu) tr.scrollIntoView({ block: 'nearest' }); try { sessionStorage.setItem(K, tr.dataset.k); } catch (e) {} }
  var v = null; try { v = sessionStorage.getItem(K); } catch (e) {}
  marca(files.filter(function (x) { return x.dataset.k === v; })[0] || files[files.length - 1], true); rej.focus();
  tb.addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-u]'); if (tr) marca(tr); });
  tb.addEventListener('dblclick', function (ev) { var tr = ev.target.closest('tr[data-u]'); if (tr) location = tr.dataset.u; });
  rej.addEventListener('keydown', function (ev) {
    if (ev.target.tagName === 'A') return;
    if (ev.key === 'Enter') { ev.preventDefault(); location = sel.dataset.u; return; }
    var n = { ArrowDown: 1, ArrowUp: -1, PageDown: 15, PageUp: -15, Home: -1e6, End: 1e6 }[ev.key]; if (!n) return;
    ev.preventDefault(); marca(files[Math.max(0, Math.min(files.length - 1, files.indexOf(sel) + n))], true);
  });
  var ord = -1, sg = 1;
  document.querySelector('#mmaj thead').addEventListener('click', function (ev) {
    var th = ev.target.closest('th'); if (!th) return; var c = +th.dataset.c; sg = ord === c ? -sg : 1; ord = c;
    var val = function (tr) { var td = tr.cells[c]; return td.dataset.v !== undefined ? td.dataset.v : td.textContent; };
    files.map(function (f, i) { return [f, i]; }).sort(function (a, b) { var x = val(a[0]), y = val(b[0]); var r = c && a[0].cells[c].dataset.v !== undefined ? x - y : String(x).localeCompare(String(y)); return (r || a[1] - b[1]) * sg; })
      .forEach(function (p, i) { files[i] = p[0]; tb.appendChild(p[0]); });
  });
})();
</script>
<?php endif; ?>
<?php finestra_fi(); foot();
