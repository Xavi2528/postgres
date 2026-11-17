<?php
// Generar Albarans (com FACWIN): crea els albarans d'un dia
//   · Per Plantilla: de les plantilles (Plantilles i Viatges) del dia triat (Dilluns... Festa), de cada client i viatge.
//   · Per Data: copiant els albarans d'un dia (filtres de sèrie, número i client).
// Els preus són els de la tarifa ACTUAL de cada client (com diu FACWIN: "si són diferents, revisa'ls"). Les quantitats a 0 no es copien.
// No es crea un albarà si el client ja en té un aquell dia i viatge, ni a clients de baixa o amb festa aquell dia.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/albara.php';
require_login();
$any = any_actual();
$avui = date('Y-m-d'); $dema = date('Y-m-d', strtotime('+1 day'));
$p = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];
$tipus = ($p['tipus'] ?? 'data') === 'plantilla' ? 'plantilla' : 'data';
$fecOri = (string)($p['fec_ori'] ?? $avui); $fecNova = (string)($p['fec_nova'] ?? $dema);
$serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($p['serie'] ?? ''))); $totes = !isset($p['serie']) || !empty($p['totes']);
$albI = (int)($p['alb_i'] ?? 0); $albF = (int)($p['alb_f'] ?? 0); $cliI = (int)($p['cli_i'] ?? 0); $cliF = (int)($p['cli_f'] ?? 0);
$dow = (int)date('N', strtotime($fecNova ?: $dema));                     // 1 = dilluns ... 7 = diumenge
$plant = (int)($p['plantilla'] ?? $dow);
$fets = []; $saltats = []; $err = '';

if ($p) {
    csrf_check();
    try {
        foreach (['fec_nova' => $fecNova] + ($tipus === 'data' ? ['fec_ori' => $fecOri] : []) as $c => $v) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) throw new RuntimeException('Posa les dates.');
        if ((int)substr($fecNova, 0, 4) !== $any) throw new RuntimeException("La data dels albarans nous ha de ser de l'exercici $any.");
        $diaNou = (string)date('N', strtotime($fecNova));
        // Orígens: [client, viatge, sèrie, línies]
        $orig = [];
        if ($tipus === 'plantilla') {
            $w = 'MONTH(c.alb_fec) = ?'; $pp = [$plant];
            if ($cliI) { $w .= ' AND c.alb_cli >= ?'; $pp[] = $cliI; } if ($cliF) { $w .= ' AND c.alb_cli <= ?'; $pp[] = $cliF; }
            foreach (q("SELECT c.* FROM albplanc c WHERE $w ORDER BY c.alb_cli, c.alb_via, c.alb_num", $pp) as $c) {
                $ls = q('SELECT lin_art art, lin_des des, lin_can can, lin_artp artp, lin_alm alm, lin_cfab cfab, lin_mod `mod` FROM albplanl WHERE lin_clave = ? AND lin_can <> 0 ORDER BY lin_num', [$c['alb_clave']]);
                $orig[] = ['cli' => (int)$c['alb_cli'], 'via' => $c['alb_via'], 'serie' => 'A', 'ls' => $ls, 'nom' => t('plantilla') . ' ' . $c['alb_clave']];
            }
        } else {
            $w = '`any` = ? AND alb_fec = ?'; $pp = [(int)substr($fecOri, 0, 4), $fecOri];
            if (!$totes && $serie !== '') { $w .= ' AND alb_serie = ?'; $pp[] = $serie; }
            if ($albI) { $w .= ' AND alb_num >= ?'; $pp[] = $albI; } if ($albF) { $w .= ' AND alb_num <= ?'; $pp[] = $albF; }
            if ($cliI) { $w .= ' AND alb_cli >= ?'; $pp[] = $cliI; } if ($cliF) { $w .= ' AND alb_cli <= ?'; $pp[] = $cliF; }
            foreach (q("SELECT * FROM albcab WHERE $w ORDER BY alb_serie, alb_num", $pp) as $c) {
                $ls = q('SELECT lin_art art, lin_des des, lin_can - COALESCE(lin_dev, 0) can, lin_artp artp, lin_alm alm, lin_cfab cfab, lin_mod `mod` FROM alblin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$c['any'], $c['alb_clave']]);
                $ls = array_values(array_filter($ls, fn($l) => (float)$l['can'] != 0));
                $orig[] = ['cli' => (int)$c['alb_cli'], 'via' => $c['alb_via'], 'serie' => $c['alb_serie'], 'ls' => $ls, 'nom' => $c['alb_serie'] . '-' . $c['alb_num']];
            }
        }
        if (!$orig) throw new RuntimeException('No hi ha res a copiar amb aquests filtres.');
        $pdo = db(); $pdo->beginTransaction();
        foreach ($orig as $o) {
            $cl = q1('SELECT cli_cod, cli_raz, cli_baj, cli_fes, cli_for, cli_dto FROM clients WHERE cli_cod = ?', [$o['cli']]);
            if (!$cl) { $saltats[] = [$o['nom'], $o['cli'], t('el client no existeix')]; continue; }
            if (!empty($cl['cli_baj']) && $cl['cli_baj'] <= $fecNova) { $saltats[] = [$o['nom'], $cl['cli_raz'], t('client de baixa')]; continue; }
            if ((string)$cl['cli_fes'] === $diaNou) { $saltats[] = [$o['nom'], $cl['cli_raz'], t('festa del client')]; continue; }
            if (!$o['ls']) { $saltats[] = [$o['nom'], $cl['cli_raz'], t('sense quantitats')]; continue; }
            if (q1('SELECT 1 x FROM albcab WHERE `any` = ? AND alb_cli = ? AND alb_fec = ? AND COALESCE(alb_via, \'\') = COALESCE(?, \'\')', [$any, $o['cli'], $fecNova, $o['via']])) {
                $saltats[] = [$o['nom'], $cl['cli_raz'], t('ja té albarà aquest dia i viatge')]; continue;
            }
            $ls = [];
            foreach ($o['ls'] as $l) {
                $a = (int)$l['art'] ? alb_preu_article((int)$l['art'], $o['cli']) : null;
                if ((int)$l['art'] && !$a) { $saltats[] = [$o['nom'], $cl['cli_raz'], t('article') . ' ' . $l['art'] . ' ' . t('no existeix (línia no copiada)')]; continue; }
                $ls[] = ['art' => (int)$l['art'], 'des' => $l['des'] ?: ($a['des'] ?? ''), 'can' => (float)$l['can'], 'pre' => $a['pre'] ?? 0, 'iva' => $a['iva'] ?? 0, 'dto' => $a['dto'] ?? 0,
                         'artp' => $l['artp'], 'alm' => $l['alm'] ?: ($a['alm'] ?? 1), 'cfab' => $l['cfab'], 'mod' => $l['mod'], 'gru' => $a['gru'] ?? null];
            }
            $k = alb_crear($any, $o['serie'] ?: 'A', $o['cli'], $fecNova, $o['via'] !== null && $o['via'] !== '' ? (string)$o['via'] : null, $ls, $cl['cli_for'] !== null ? (int)$cl['cli_for'] : null);
            $fets[] = [$k, $o['nom'], $cl['cli_raz']];
        }
        $pdo->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb generar: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); $fets = []; }
}

$plantilles = []; foreach (q('SELECT g_cod, g_des FROM planalb ORDER BY g_cod') as $x) $plantilles[(int)$x['g_cod']] = (string)$x['g_des'];
$series = f_opciones('gserie', 'g_cod', 'g_des');
$emp = ficha_empresa();
head('Generar Albarans');
$avis = $err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : ($fets ? '<span class="okmsg" role="status">' . h(t('Albarans generats')) . ': ' . count($fets) . '</span>' : '');
finestra('Generar Albarans', 'albara', [['desar', 'Generar (Ctrl+S)', 'submit:desar'], ['cercar', 'Plantilles i Viatges', 'href:plantilles.php'], ['sortir', 'Sortir', 'href:inici.php']], $avis);
?>
<form method="post" id="fitxa" class="fitxa generar" action="generar.php" data-msg="<?= h(t('Es generaran els albarans amb data %s. És correcte?')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="gen2">
  <fieldset class="caixeta"><legend><?= h(t('Tipus Còpia')) ?></legend>
    <label class="k"><input type="radio" name="tipus" value="data"<?= $tipus === 'data' ? ' checked' : '' ?>> <?= h(t('Per Data')) ?></label>
    <label class="k"><input type="radio" name="tipus" value="plantilla"<?= $tipus === 'plantilla' ? ' checked' : '' ?>> <?= h(t('Per Plantilla')) ?></label>
  </fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Client')) ?></legend>
    <label class="c"><span><?= h(t('Inicial')) ?></span><input name="cli_i" value="<?= $cliI ?: '' ?>" class="n" style="width:8ch" data-cerca="clients"></label>
    <label class="c"><span><?= h(t('Final')) ?></span><input name="cli_f" value="<?= $cliF ?: '' ?>" class="n" style="width:8ch" data-cerca="clients"></label>
  </fieldset>
  <fieldset class="caixeta perdata"><legend><?= h(t('Per Data')) ?></legend>
    <label class="c"><span><?= h(t('Copiar del')) ?></span><input type="date" name="fec_ori" value="<?= h($fecOri) ?>"></label>
    <div class="fila"><label class="k"><input type="checkbox" name="totes" value="1"<?= $totes ? ' checked' : '' ?>> <?= h(t('Sèrie')) ?>: <?= h(t('Totes')) ?></label>
      <select name="serie"><?php foreach ($series as $sk => $sd) echo '<option value="' . h($sk) . '"' . ((string)$sk === $serie ? ' selected' : '') . '>' . h($sk . ' - ' . $sd) . '</option>'; ?></select></div>
    <div class="fila"><span><?= h(t('Per Albarà')) ?></span>
      <label class="c"><span><?= h(t('Inicial')) ?></span><input name="alb_i" value="<?= $albI ?: '' ?>" class="n" style="width:8ch"></label>
      <label class="c"><span><?= h(t('Final')) ?></span><input name="alb_f" value="<?= $albF ?: '' ?>" class="n" style="width:8ch"></label></div>
  </fieldset>
  <fieldset class="caixeta perplant"><legend><?= h(t('Plantilla')) ?></legend>
    <select name="plantilla" class="groc"><?php foreach ($plantilles as $pk => $pd) echo '<option value="' . $pk . '"' . ($pk === $plant ? ' selected' : '') . '>' . h($pd) . '</option>'; ?></select>
  </fieldset>
</div>
<div class="fila gen3">
  <label class="c"><span><b><?= h(t('Data Albarans Nous')) ?></b></span><input type="date" name="fec_nova" id="fec_nova" value="<?= h($fecNova) ?>" required></label>
  <label class="c"><span><b><?= h(t('Generar Albarans a')) ?></b></span><select disabled><option><?= h(empresa_actual() . ' - ' . ($emp['em_nom'] ?? '')) ?></option></select></label>
  <label class="c"><span><?= h(t('Any')) ?></span><select disabled><option><?= $any ?></option></select></label>
</div>
<p class="nota"><?= h(t('Es copiaran els albarans amb els preus de la tarifa actual de cada client (empresa')) ?> <?= h(empresa_actual() . ' - ' . $any) ?>). <?= h(t('Si són diferents dels de l\'original, revisa\'ls.')) ?></p>
<?php if ($fets || $saltats): ?>
<div class="dues">
  <div><h3><?= h(t('Albarans generats')) ?> (<?= count($fets) ?>)</h3>
    <div class="rej"><table><thead><tr><th><?= h(t('Albarà')) ?></th><th><?= h(t('Copiat de')) ?></th><th><?= h(t('Client')) ?></th></tr></thead><tbody>
    <?php foreach ($fets as [$k, $de, $raz]) echo '<tr class="clic" data-url="albara.php?k=' . h(rawurlencode($k)) . '"><td><a href="albara.php?k=' . h(rawurlencode($k)) . '">' . h($k) . '</a></td><td>' . h($de) . '</td><td>' . h($raz) . '</td></tr>'; ?>
    </tbody></table></div></div>
  <div><h3><?= h(t('No generats')) ?> (<?= count($saltats) ?>)</h3>
    <div class="rej"><table><thead><tr><th><?= h(t('Origen')) ?></th><th><?= h(t('Client')) ?></th><th><?= h(t('Motiu')) ?></th></tr></thead><tbody>
    <?php foreach ($saltats as [$de, $raz, $mot]) echo '<tr><td>' . h($de) . '</td><td>' . h($raz) . '</td><td>' . h($mot) . '</td></tr>'; ?>
    </tbody></table></div></div>
</div>
<?php endif; ?>
</form>
<script>
(function () {
  var f = document.querySelector('form.generar'); if (!f) return;
  function mostra() { var pl = f.tipus.value === 'plantilla'; f.querySelector('.perdata').classList.toggle('apagat', pl); f.querySelector('.perplant').classList.toggle('apagat', !pl); }
  f.addEventListener('change', function (ev) {
    if (ev.target.name === 'tipus') mostra();
    if (ev.target.name === 'fec_nova' && ev.target.value) { var d = new Date(ev.target.value + 'T12:00:00').getDay(); f.plantilla.value = String(d === 0 ? 7 : d); }   // la plantilla del dia de la setmana
  });
  mostra();
  var enviant = false;
  f.addEventListener('submit', function (ev) {
    if (enviant) return; ev.preventDefault();
    var d = f.fec_nova.value.split('-').reverse().join('/');
    (window.erpPregunta ? window.erpPregunta(f.dataset.msg.replace('%s', d)) : Promise.resolve(confirm(f.dataset.msg.replace('%s', d)))).then(function (si) { if (si) { enviant = true; f.submit(); } });
  });
})();
</script>
<?php finestra_fi(); foot();
