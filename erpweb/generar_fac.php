<?php
// Generar Factures (com FACWIN): dels albarans pendents (sense factura) entre dates i sèrie:
//   m=grup  Per Grup Facturació (clients del grup de facturació)   m=pend Albarans Pendents (d'un client, amb la llista)
//   m=gcli  Per Grup Factura Client (clients del grup de client)
// 2.530 (l'usuari: «posem la data i en acceptar ensenya els albarans; llavors podem dir fes la factura, factura per cada albarà o treure albarans»):
//   1) dates + Acceptar (veure=1, per GET) → la llista dels pendents (sense client, els de tots)   2) un dels tres botons. Només es factura el que és a la llista.
//   Treure només els treu de la llista (no s'esborra res: queden pendents).
// Una factura per client (o una per cada albarà). Dte Factura i F.Pag.: si no es posen, els del client / albarà.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/factura.php';
require_login();
albpag_taula();   // 1.42: columna lin_ac de Cobrament albarà (fora de cap transacció)
$any = any_actual();
$m = in_array($_GET['m'] ?? '', ['grup', 'pend', 'gcli'], true) ? $_GET['m'] : 'pend';
$titol = ['grup' => 'Per Grup Facturació', 'pend' => 'Albarans Pendents', 'gcli' => 'Per Grup Factura Client'][$m];
$p = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$avui = date('Y-m-d');
$serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($p['serie'] ?? 'A'))) ?: 'A';
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($p['des'] ?? '')) ? $p['des'] : $avui;
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($p['fin'] ?? '')) ? $p['fin'] : $avui;
$fecF = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($p['fecf'] ?? '')) ? $p['fecf'] : $avui;
$cli = (int)($p['cli'] ?? 0); $grup = (string)($p['grup'] ?? ''); $dto = trim((string)($p['dto'] ?? '')); $pago = (int)($p['pago'] ?? 0);
$perAlb = !empty($p['peralb']);
$triats = array_flip(array_filter(explode(',', is_string($p['triats'] ?? null) ? $p['triats'] : ''), fn($x) => $x !== ''));   // 2.530: en un sol camp (max_input_vars)
$any = (int)substr($des, 0, 4);   // 2.790: l'any és el dels albarans (la data «Des de»)
/** Albarans pendents segons els filtres. */
$pendents = function () use ($any, $serie, $des, $fin, $cli, $grup, $m): array {
    $w = ['a.`any` = ?', 'a.alb_serie = ?', 'a.alb_fec BETWEEN ? AND ?', "(a.alb_fact IS NULL OR a.alb_fact = '')", 'a.alb_cli > 0']; $pp = [$any, $serie, $des, $fin];
    // 24/11/2026 (l'usuari): els albarans a les BOTIGUES PRÒPIES (client = t49ten.em_cli) no es facturen ni fan comptabilitat (es controlen pels tiquets);
    // només es facturen els albarans de clients sense botiga
    $w[] = 'a.alb_cli NOT IN (SELECT em_cli FROM t49ten WHERE em_cli IS NOT NULL AND em_cli > 0)';
    if ($cli) { $w[] = 'a.alb_cli = ?'; $pp[] = $cli; }
    if ($m === 'grup' && $grup !== '') { $w[] = 'c.cli_gru = ?'; $pp[] = (int)$grup; }
    if ($m === 'gcli' && $grup !== '') { $w[] = 'c.cli_ven = ?'; $pp[] = (int)$grup; }
    if ($m !== 'pend' && $grup === '' && !$cli) return [];
    return q('SELECT a.*, c.cli_raz, c.cli_for, c.cli_dto FROM albcab a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE ' . implode(' AND ', $w) . ' ORDER BY a.alb_cli, a.alb_fec, a.alb_num', $pp);
};
$fetes = []; $err = '';
$dosAnys = (int)substr($fin, 0, 4) !== $any ? t('Les dates són de dos anys: fes primer les factures d\'un any i després les de l\'altre.') : '';   // 2.790
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if ($dosAnys !== '') throw new RuntimeException($dosAnys);
        if ((int)substr($fecF, 0, 4) !== $any) throw new RuntimeException(sprintf(t('Els albarans són de l\'any %d: la factura també ha de portar data del %d (per exemple, 31/12/%d).'), $any, $any, $any));
        any_treball($fecF);
        $albs = $pendents();
        if (!$triats) throw new RuntimeException('No queda cap albarà a la llista.');   // mai es factura res que no s'hagi vist a la llista
        $albs = array_values(array_filter($albs, fn($a) => isset($triats[$a['alb_clave']])));
        if (count($albs) !== count($triats)) throw new RuntimeException('Algun albarà de la llista ja no està pendent. Torna a prémer Acceptar.');
        $grups = [];
        foreach ($albs as $a) $grups[$perAlb ? $a['alb_clave'] : (string)$a['alb_cli']][] = $a;
        $vfF = fac_vf();   // 2.546: VeriFactu (apagat)
        db()->beginTransaction();
        foreach ($grups as $as) {
            $k = fac_crear($any, $serie, (int)$as[0]['alb_cli'], $fecF, $as, $pago ?: ((int)$as[0]['alb_pago'] ?: ((int)$as[0]['cli_for'] ?: null)), $dto !== '' ? (float)str_replace(',', '.', $dto) : null);
            fac_vf_registra($vfF, $any, $k);
            $fetes[] = [$k, $as[0]['alb_cli'], $as[0]['cli_raz'], count($as), array_sum(array_column($as, 'alb_pts'))];
        }
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); $fetes = []; error_log('erpweb generar_fac: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if ($dosAnys !== '' && $err === '' && !empty($_GET['veure'])) $err = $dosAnys;
$veure = !$fetes && ($err !== '' || !empty($_GET['veure']));
$faltaGrup = $m !== 'pend' && $grup === '' && !$cli;
$llista = $veure ? $pendents() : [];
if ($err !== '' && $triats) $llista = array_values(array_filter($llista, fn($a) => isset($triats[$a['alb_clave']])));   // si hi ha hagut un error, els trets segueixen trets
head('Generar Factures');
$avis = $err ? '<span class="err">' . h(t($err)) . '</span>' : ($fetes ? '<span class="okmsg">' . h(t('Factures generades')) . ': ' . count($fetes) . '</span>' : '');
finestra(t('Generar Factures') . ' · ' . t($titol), 'factura', [['exit', 'Sortir', 'href:factura.php']], $avis);
$ops = $m === 'grup' ? f_opciones('gfact') : ($m === 'gcli' ? f_opciones('gcliven') : []);
?>
<form method="post" id="fitxa" class="fitxa generar" data-no-pregunta action="generar_fac.php?m=<?= $m ?>" data-tx="<?= h(json_encode(['msg' => t('Es faran %f factures de %a albarans (%i €) amb data %s. És correcte?'), 'cap' => t('Marca els albarans que vols treure.'), 'buit' => t('No queda cap albarà a la llista.'), 'alb' => t('albarans'), 'cli' => t('clients'), 'grup' => t('Tria el grup o el client.')], JSON_UNESCAPED_UNICODE)) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="triats" value=""><input type="hidden" name="peralb" value="">
<nav class="gfmodes"><?php foreach (['grup' => 'Per Grup Facturació', 'pend' => 'Albarans Pendents', 'gcli' => 'Per Grup Factura Client'] as $mk => $mt) echo '<a href="generar_fac.php?m=' . $mk . '"' . ($mk === $m ? ' class="on"' : '') . '>' . h(t($mt)) . '</a>'; ?></nav>
<div class="fila gfcap">
  <label class="c"><span><?= h(t('Data Des de')) ?></span><input type="date" name="des" value="<?= h($des) ?>" autofocus></label><label class="c"><span><?= h(t('Al')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label>
  <label class="c"><span><?= h(t('Sèrie')) ?></span><select name="serie"><?php foreach (f_opciones('gserie', 'g_cod', 'g_cod') as $k => $v) echo '<option' . ((string)$k === $serie ? ' selected' : '') . '>' . h((string)$k) . '</option>'; ?></select></label>
  <?php if ($m !== 'pend'): ?><label class="c"><span><?= h(t('Grup')) ?></span><select name="grup" class="groc"><option value=""></option><?php foreach ($ops as $k => $v) echo '<option value="' . h((string)$k) . '"' . ((string)$k === $grup ? ' selected' : '') . '>' . h($v) . '</option>'; ?></select></label><?php endif; ?>
  <label class="c"><span><?= h(t('Client')) ?></span><input name="cli" value="<?= $cli ?: '' ?>" class="n" style="width:8ch" data-cerca="clients" id="gcli" placeholder="<?= h(t('Tots')) ?>"></label>
  <button type="button" id="gfveure" class="gfb"><?= h(t('Acceptar')) ?></button>
</div>
<div class="fila gfcap">
  <label class="c"><span><?= h(t('Data Factura')) ?></span><input type="date" name="fecf" value="<?= h($fecF) ?>"></label>
  <label class="c"><span><?= h(t('Dte Factura')) ?></span><input name="dto" value="<?= h($dto) ?>" class="n" style="width:6ch"></label>
  <label class="c"><span><?= h(t('F.Pag.')) ?></span><select name="pago"><option value=""></option><?php foreach (f_opciones('fpago') as $k => $v) echo '<option value="' . h((string)$k) . '"' . ((int)$k === $pago ? ' selected' : '') . '>' . h($v) . '</option>'; ?></select></label>
</div>
<?php if (!$fetes): ?>
<p class="mut" id="gfnota"<?= $llista ? ' hidden' : '' ?>><?= h($veure ? t($faltaGrup ? 'Tria el grup o el client.' : 'No hi ha albarans pendents amb aquests filtres.') : t('Posa les dates i prem Acceptar per veure els albarans pendents.')) ?></p>
<?php endif; ?>
<?php if ($llista): ?>
<p class="mut" id="gfvell" hidden><?= h(t('Has canviat els filtres: prem Acceptar per tornar a veure els albarans.')) ?></p>
<div class="gfbots"><button type="button" id="gffac" class="gfb ok"><?= h(t('Fes la factura')) ?></button><button type="button" id="gfalb" class="gfb ok"><?= h(t('Factura per cada albarà')) ?></button><button type="button" id="gftreu" class="gfb tr"><?= h(t('Treure albarans')) ?></button><b id="gftot"></b></div>
<div class="rej gflist"><table><thead><tr><th><?= h(t('Treure')) ?></th><th><?= h(t('Albarà')) ?></th><th><?= h(t('Data')) ?></th><th><?= h(t('Codi')) ?></th><th><?= h(t('Raó Social')) ?></th><th class="n"><?= h(t('Dte')) ?></th><th class="n"><?= h(t('Import')) ?></th></tr></thead><tbody>
<?php foreach ($llista as $a) echo '<tr data-k="' . h($a['alb_clave']) . '" data-c="' . h((string)$a['alb_cli']) . '" data-i="' . round((float)$a['alb_pts'], 2) . '"><td><input type="checkbox" aria-label="' . h(t('Treure') . ' ' . $a['alb_serie'] . '-' . $a['alb_num']) . '"></td><td>' . h($a['alb_serie'] . '-' . $a['alb_num']) . '</td><td>' . h(date('d/m/Y', strtotime((string)$a['alb_fec']))) . '</td><td>' . h((string)$a['alb_cli']) . '</td><td>' . h((string)$a['cli_raz']) . '</td><td class="n">' . h((string)(float)$a['alb_dto']) . '</td><td class="n">' . number_format((float)$a['alb_pts'], 2, '.', ',') . '</td></tr>'; ?>
</tbody></table></div>
<?php endif; ?>
<?php if ($fetes): ?>
<h3><?= h(t('Factures generades')) ?></h3>
<div class="rej"><table><thead><tr><th><?= h(t('Factura')) ?></th><th><?= h(t('Codi')) ?></th><th><?= h(t('Raó Social')) ?></th><th class="n"><?= h(t('Albarans')) ?></th><th class="n"><?= h(t('Import')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($fetes as [$k, $c, $raz, $n, $imp]) echo '<tr class="clic" data-url="factura.php?k=' . h(rawurlencode($k)) . '"><td><a href="factura.php?k=' . h(rawurlencode($k)) . '">' . h($k) . '</a></td><td>' . h((string)$c) . '</td><td>' . h((string)$raz) . '</td><td class="n">' . $n . '</td><td class="n">' . number_format((float)$imp, 2, '.', ',') . '</td><td class="ic"><a href="#" data-pdf="factura_imp.php?k=' . h(rawurlencode($k)) . '" data-titol="' . h(t('Factura') . ' ' . $k) . '">' . icona_f('imprimir', 18) . '</a></td></tr>'; ?>
</tbody></table></div>
<p><a href="#" data-pdf="factura_imp.php?ks=<?= h(rawurlencode(implode(',', array_column($fetes, 0)))) ?>" data-titol="<?= h(t('Factures generades')) ?>"><?= icona_f('imprimir', 18) ?> <?= h(t('Imprimir totes les factures generades')) ?></a></p>
<?php endif; ?>
</form>
<script>
(function () {
  var f = document.querySelector('form.generar'), T = JSON.parse(f.dataset.tx), $ = function (i) { return document.getElementById(i); };
  var FIL = ['des', 'fin', 'serie', 'grup', 'cli'];
  function filtres() { return FIL.map(function (n) { return f[n] ? f[n].value.trim() : ''; }).join('|'); }
  // 1) Acceptar (o Enter al client, l'últim camp): ensenya els albarans pendents; no es genera res
  function veure() {
    if (f.grup && !f.grup.value && !f.cli.value.trim()) { window.erpPregunta(T.grup, true).then(function () { f.grup.focus(); }); return; }
    var q = new URLSearchParams({ m: <?= json_encode($m) ?>, veure: '1' });
    FIL.concat('fecf', 'dto', 'pago').forEach(function (n) { if (f[n] && f[n].value.trim() !== '') q.set(n, f[n].value.trim()); });
    location = 'generar_fac.php?' + q;
  }
  $('gfveure').addEventListener('click', veure);
  f.cli.addEventListener('keydown', function (ev) { if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation(); veure(); });
  f.addEventListener('submit', function (ev) { ev.preventDefault(); });   // només s'envia amb els botons de sota
  // 2) la llista: Fes la factura / Factura per cada albarà / Treure albarans
  var tb = f.querySelector('.gflist tbody'); if (!tb) return;
  var abans = filtres(), enviant = false;
  function queden() { return Array.from(tb.rows).filter(function (r) { return !r.cells[0].firstChild.checked; }); }
  function suma() {
    var l = queden(), c = {}, i = 0; l.forEach(function (r) { c[r.dataset.c] = 1; i += Math.round(+r.dataset.i * 100); });
    Array.from(tb.rows).forEach(function (r) { r.classList.toggle('fora', r.cells[0].firstChild.checked); });
    var x = { l: l, c: Object.keys(c).length, i: (i / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) };
    $('gftot').textContent = l.length + ' ' + T.alb + ' · ' + x.c + ' ' + T.cli + ' · ' + x.i + ' €';
    return x;
  }
  function vell() { var v = filtres() !== abans; $('gfvell').hidden = !v; f.querySelector('.gfbots').hidden = f.querySelector('.gflist').hidden = v; return v; }
  f.addEventListener('change', function () { vell(); suma(); }); f.addEventListener('input', vell);
  tb.addEventListener('click', function (ev) { var r = ev.target.closest('tr'); if (!r || ev.target.type === 'checkbox') return; var k = r.cells[0].firstChild; k.checked = !k.checked; suma(); });
  $('gftreu').addEventListener('click', function () {
    var l = Array.from(tb.rows).filter(function (r) { return r.cells[0].firstChild.checked; });
    if (!l.length) { window.erpPregunta(T.cap, true); return; }
    l.forEach(function (r) { r.remove(); }); suma();
  });
  function fer(perAlb) {
    if (enviant || vell()) return;
    var x = suma(); if (!x.l.length) { window.erpPregunta(T.buit, true); return; }
    var m = T.msg.replace('%f', perAlb ? x.l.length : x.c).replace('%a', x.l.length).replace('%i', x.i).replace('%s', f.fecf.value.split('-').reverse().join('/'));
    window.erpPregunta(m).then(function (si) { if (!si || enviant) return; enviant = true;
      f.triats.value = x.l.map(function (r) { return r.dataset.k; }).join(','); f.peralb.value = perAlb ? '1' : ''; f.submit(); });
  }
  $('gffac').addEventListener('click', function () { fer(false); }); $('gfalb').addEventListener('click', function () { fer(true); });
  suma();
})();
</script>
<?php finestra_fi(); foot();
