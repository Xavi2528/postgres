<?php
// Generar Factures (com FACWIN): dels albarans pendents (sense factura) entre dates i sèrie:
//   m=grup  Per Grup Facturació (clients del grup de facturació)   m=pend Albarans Pendents (d'un client, amb la llista)
//   m=gcli  Per Grup Factura Client (clients del grup de client)
// Una factura per client (o una per cada albarà si es marca). Dte Factura i F.Pag.: si no es posen, els del client / albarà.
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
/** Albarans pendents segons els filtres. */
$pendents = function () use ($any, $serie, $des, $fin, $cli, $grup, $m): array {
    $w = ['a.`any` = ?', 'a.alb_serie = ?', 'a.alb_fec BETWEEN ? AND ?', "(a.alb_fact IS NULL OR a.alb_fact = '')"]; $pp = [$any, $serie, $des, $fin];
    // 24/11/2026 (l'usuari): els albarans a les BOTIGUES PRÒPIES (client = t49ten.em_cli) no es facturen ni fan comptabilitat (es controlen pels tiquets);
    // només es facturen els albarans de clients sense botiga
    $w[] = 'a.alb_cli NOT IN (SELECT em_cli FROM t49ten WHERE em_cli IS NOT NULL AND em_cli > 0)';
    if ($cli) { $w[] = 'a.alb_cli = ?'; $pp[] = $cli; }
    if ($m === 'grup' && $grup !== '') { $w[] = 'c.cli_gru = ?'; $pp[] = (int)$grup; }
    if ($m === 'gcli' && $grup !== '') { $w[] = 'c.cli_ven = ?'; $pp[] = (int)$grup; }
    if ($m !== 'pend' && $grup === '' && !$cli) return [];
    if ($m === 'pend' && !$cli) return [];
    return q('SELECT a.*, c.cli_raz, c.cli_for, c.cli_dto FROM albcab a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE ' . implode(' AND ', $w) . ' ORDER BY a.alb_cli, a.alb_fec, a.alb_num', $pp);
};
$fetes = []; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if ((int)substr($fecF, 0, 4) !== $any) throw new RuntimeException("La data de la factura ha de ser de l'exercici $any.");
        $albs = $pendents();
        if (!empty($p['ambllista']) && empty($p['triats'])) throw new RuntimeException('Marca algun albarà.');   // 2.523: abans, desmarcant-los tots, es facturaven tots
        if (!empty($p['triats'])) { $tri = array_flip((array)$p['triats']); $albs = array_values(array_filter($albs, fn($a) => isset($tri[$a['alb_clave']]))); }
        if (!$albs) throw new RuntimeException('No hi ha albarans pendents amb aquests filtres.');
        $grups = [];
        foreach ($albs as $a) $grups[$perAlb ? $a['alb_clave'] : (string)$a['alb_cli']][] = $a;
        db()->beginTransaction();
        foreach ($grups as $as) {
            $k = fac_crear($any, $serie, (int)$as[0]['alb_cli'], $fecF, $as, $pago ?: ((int)$as[0]['alb_pago'] ?: ((int)$as[0]['cli_for'] ?: null)), $dto !== '' ? (float)str_replace(',', '.', $dto) : null);
            $fetes[] = [$k, $as[0]['alb_cli'], $as[0]['cli_raz'], count($as), array_sum(array_column($as, 'alb_pts'))];
        }
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb generar_fac: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$llista = ($m === 'pend' && $cli && !$fetes) ? $pendents() : [];
head('Generar Factures');
$avis = $err ? '<span class="err">' . h(t($err)) . '</span>' : ($fetes ? '<span class="okmsg">' . h(t('Factures generades')) . ': ' . count($fetes) . '</span>' : '');
finestra(t('Generar Factures') . ' · ' . t($titol), 'factura', [['desar', 'Generar Factures (Ctrl+S)', 'submit:desar'], ['cercar', 'Factures Emeses', 'href:factura.php'], ['sortir', 'Sortir', 'href:inici.php']], $avis);
$ops = $m === 'grup' ? f_opciones('gfact') : ($m === 'gcli' ? f_opciones('gcliven') : []);
?>
<form method="post" id="fitxa" class="fitxa generar" action="generar_fac.php?m=<?= $m ?>" data-msg="<?= h(t('Es generaran les factures amb data %s. És correcte?')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<nav class="gfmodes"><?php foreach (['grup' => 'Per Grup Facturació', 'pend' => 'Albarans Pendents', 'gcli' => 'Per Grup Factura Client'] as $mk => $mt) echo '<a href="generar_fac.php?m=' . $mk . '"' . ($mk === $m ? ' class="on"' : '') . '>' . h(t($mt)) . '</a>'; ?></nav>
<div class="fila gfcap">
  <?php if ($m !== 'pend'): ?><label class="c"><span><?= h(t('Grup')) ?></span><select name="grup" class="groc"><option value=""></option><?php foreach ($ops as $k => $v) echo '<option value="' . h((string)$k) . '"' . ((string)$k === $grup ? ' selected' : '') . '>' . h($v) . '</option>'; ?></select></label><?php endif; ?>
  <label class="c"><span><?= h(t('Client')) ?></span><input name="cli" value="<?= $cli ?: '' ?>" class="n" style="width:8ch" data-cerca="clients" id="gcli"<?= $m === 'pend' ? ' autofocus' : '' ?>></label>
  <label class="c"><span><?= h(t('Dte Factura')) ?></span><input name="dto" value="<?= h($dto) ?>" class="n" style="width:6ch"></label>
  <label class="c"><span><?= h(t('F.Pag.')) ?></span><select name="pago"><option value=""></option><?php foreach (f_opciones('fpago') as $k => $v) echo '<option value="' . h((string)$k) . '"' . ((int)$k === $pago ? ' selected' : '') . '>' . h($v) . '</option>'; ?></select></label>
</div>
<div class="fila gfcap">
  <label class="c"><span><?= h(t('Sèrie')) ?></span><select name="serie"><?php foreach (f_opciones('gserie', 'g_cod', 'g_cod') as $k => $v) echo '<option' . ((string)$k === $serie ? ' selected' : '') . '>' . h((string)$k) . '</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Data Des de')) ?></span><input type="date" name="des" value="<?= h($des) ?>"></label><label class="c"><span><?= h(t('Al')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label>
  <label class="c"><span><?= h(t('Data Factura')) ?></span><input type="date" name="fecf" id="fec_nova" value="<?= h($fecF) ?>"></label>
  <label class="k"><input type="checkbox" name="peralb" value="1"<?= $perAlb ? ' checked' : '' ?>> <?= h(t('Factura per cada albarà')) ?></label>
</div>
<?php if ($m === 'pend'): ?>
<?php if ($llista): ?><input type="hidden" name="ambllista" value="1"><?php endif; ?>
<div class="rej gflist"><table><thead><tr><th></th><th><?= h(t('Albarà')) ?></th><th><?= h(t('Data')) ?></th><th><?= h(t('Codi')) ?></th><th><?= h(t('Raó Social')) ?></th><th class="n"><?= h(t('Dte')) ?></th><th class="n"><?= h(t('Import')) ?></th></tr></thead><tbody>
<?php foreach ($llista as $a) echo '<tr><td><input type="checkbox" name="triats[]" value="' . h($a['alb_clave']) . '" checked></td><td>' . h($a['alb_serie'] . '-' . $a['alb_num']) . '</td><td>' . h(date('d/m/Y', strtotime((string)$a['alb_fec']))) . '</td><td>' . h((string)$a['alb_cli']) . '</td><td>' . h((string)$a['cli_raz']) . '</td><td class="n">' . h((string)(float)$a['alb_dto']) . '</td><td class="n">' . number_format((float)$a['alb_pts'], 2, '.', ',') . '</td></tr>';
if (!$llista) echo '<tr><td colspan="7" class="mut">' . h($cli ? t('Aquest client no té albarans pendents entre aquestes dates.') : t('Escriu el client (F2 per cercar-lo) i prem Enter per veure els albarans pendents.')) . '</td></tr>'; ?>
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
  var f = document.querySelector('form.generar'), c = document.getElementById('gcli');
  // Albarans Pendents: client + Enter → mostra els albarans pendents (sense generar)
  if (c && <?= $m === 'pend' ? 'true' : 'false' ?>) c.addEventListener('keydown', function (ev) { if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation(); location = 'generar_fac.php?m=pend&' + new URLSearchParams(new FormData(f)).toString().replace(/(^|&)csrf=[^&]*/, ''); });
  var enviant = false;
  f.addEventListener('submit', function (ev) { if (enviant) return; ev.preventDefault(); var d = f.fecf.value.split('-').reverse().join('/');
    window.erpPregunta(f.dataset.msg.replace('%s', d)).then(function (si) { if (si) { enviant = true; f.submit(); } }); });
})();
</script>
<?php finestra_fi(); foot();
