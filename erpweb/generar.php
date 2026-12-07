<?php
// Generar Albarans (com FACWIN): crea els albarans d'un dia
//   · Per Plantilla: de les plantilles (Plantilles i Viatges) del dia triat (Dilluns... Festa), de cada client i viatge.
//   · Per Data: copiant els albarans d'un dia (filtres de sèrie, número i client).
// Els preus són els de la tarifa ACTUAL de cada client (com diu FACWIN: "si són diferents, revisa'ls"). Les quantitats a 0 no es copien.
// No es crea un albarà si el client ja en té un aquell dia i viatge, ni a clients de baixa o amb festa aquell dia.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/albara.php';
require_login();
$any = any_actual();
$avui = date('Y-m-d'); $dema = date('Y-m-d', strtotime('+1 day'));
$p = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];
// 2.64 (l'usuari: «cuando entramos ha de estar vacío, aún no sabe lo que hacer»): cap tipus triat fins que es toca Còpia o Plantilla
$tipus = in_array($p['tipus'] ?? '', ['data', 'plantilla'], true) ? (string)$p['tipus'] : '';
$fecOri = (string)($p['fec_ori'] ?? $avui); $fecNova = (string)($p['fec_nova'] ?? $dema);
$serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($p['serie'] ?? ''))); $totes = !isset($p['serie']) || !empty($p['totes']);
$albI = (int)($p['alb_i'] ?? 0); $albF = (int)($p['alb_f'] ?? 0); $cliI = (int)($p['cli_i'] ?? 0); $cliF = (int)($p['cli_f'] ?? 0);
$dow = (int)date('N', strtotime($fecNova ?: $dema));                     // 1 = dilluns ... 7 = diumenge
$plant = (int)($p['plantilla'] ?? $dow);
$fets = []; $saltats = []; $err = '';

// Orígens: [client, viatge, sèrie, línies, nom] de la plantilla o del dia triat
$origens = function (array $g) use (&$tipus, &$plant, &$fecOri, &$totes, &$serie, &$albI, &$albF, &$cliI, &$cliF): array {   // per referència: la vista prèvia els canvia
    $orig = [];
    if ($tipus === 'plantilla') {
        $w = 'MONTH(c.alb_fec) = ?'; $pp = [$plant];
        if ($cliI) { $w .= ' AND c.alb_cli >= ?'; $pp[] = $cliI; } if ($cliF) { $w .= ' AND c.alb_cli <= ?'; $pp[] = $cliF; }
        foreach (q("SELECT c.* FROM albplanc c WHERE $w ORDER BY c.alb_cli, c.alb_via, c.alb_num", $pp) as $c) {
            $ls = q('SELECT lin_art art, lin_des des, lin_can can, lin_artp artp, lin_alm alm, lin_cfab cfab, lin_mod `mod` FROM albplanl WHERE lin_clave = ? AND lin_can <> 0 ORDER BY lin_num', [$c['alb_clave']]);
            $orig[] = ['cli' => (int)$c['alb_cli'], 'via' => $c['alb_via'], 'serie' => 'A', 'ls' => $ls, 'nom' => t('plantilla') . ' ' . $c['alb_clave']];
        }
    } else {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecOri)) return [];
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
    return $orig;
};
// Per què NO es farà (o '' si es farà) i la fitxa del client
$motiu = function (array $o) use ($any, &$fecNova): array {
    $diaNou = (string)date('N', strtotime($fecNova));
    $cl = q1('SELECT cli_cod, cli_raz, cli_baj, cli_fes, cli_for, cli_dto FROM clients WHERE cli_cod = ?', [$o['cli']]);
    if (!$cl) return [t('el client no existeix'), null];
    if (!empty($cl['cli_baj']) && $cl['cli_baj'] <= $fecNova) return [t('client de baixa'), $cl];
    if ((string)$cl['cli_fes'] === $diaNou) return [t('festa del client'), $cl];
    if (!$o['ls']) return [t('sense quantitats'), $cl];
    if (q1('SELECT 1 x FROM albcab WHERE `any` = ? AND alb_cli = ? AND alb_fec = ? AND COALESCE(alb_via, \'\') = COALESCE(?, \'\')', [$any, $o['cli'], $fecNova, $o['via']])) return [t('ja té albarà aquest dia i viatge'), $cl];
    return ['', $cl];
};

// 2.63 (25/11/2026, l'usuari: «si es plantilla que ens enseñi lo que sa fer»): abans de generar, la llista del que es farà (sense crear res)
if (isset($_GET['veure'])) {
    $tipus = in_array($_GET['tipus'] ?? '', ['data', 'plantilla'], true) ? (string)$_GET['tipus'] : '';
    if ($tipus === '') exit;
    $plant = (int)($_GET['plantilla'] ?? 0); $fecOri = (string)($_GET['fec_ori'] ?? ''); $fecNova = (string)($_GET['fec_nova'] ?? '');
    $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['serie'] ?? ''))); $totes = !empty($_GET['totes']);
    $albI = (int)($_GET['alb_i'] ?? 0); $albF = (int)($_GET['alb_f'] ?? 0); $cliI = (int)($_GET['cli_i'] ?? 0); $cliF = (int)($_GET['cli_f'] ?? 0);
    header('Content-Type: text/html; charset=utf-8');
    try {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecNova)) { echo '<p class="mut">' . h(t('Posa les dates.')) . '</p>'; exit; }
        $os = $origens([]); $fa = 0; $files = '';
        foreach ($os as $o) {
            [$mot, $cl] = $motiu($o); if ($mot === '') $fa++;
            $arts = implode(' · ', array_map(fn($l) => trim(($l['art'] ? $l['art'] . ' ' : '') . mb_substr(trim((string)$l['des']), 0, 22)) . ' × ' . rtrim(rtrim(number_format((float)$l['can'], 3, ',', ''), '0'), ','), $o['ls']));
            $files .= '<tr class="' . ($mot === '' ? 'gfa' : 'gno') . '"><td>' . h($o['nom']) . '</td><td>' . h($o['cli'] . ' ' . ($cl['cli_raz'] ?? '')) . '</td><td class="n">' . h((string)($o['via'] ?? '')) . '</td><td class="garts">' . h($arts) . '</td><td>' . ($mot === '' ? '✔ ' . h(t('Es farà')) : '✖ ' . h($mot)) . '</td></tr>';
        }
        if (!$os) { echo '<p class="mut">' . h(t('No hi ha res a copiar amb aquests filtres.')) . '</p>'; exit; }
        echo '<h3>' . h(t('Es generaran')) . ': ' . $fa . ' ' . h(t($fa === 1 ? 'albarà' : 'albarans')) . ($fa < count($os) ? ' · ' . h(t('No generats')) . ': ' . (count($os) - $fa) : '') . '</h3>'
           . '<div class="rej"><table><thead><tr><th>' . h(t('Origen')) . '</th><th>' . h(t('Client')) . '</th><th class="n">' . h(t('Viatge')) . '</th><th>' . h(t('Articles')) . '</th><th>' . h(t('Estat')) . '</th></tr></thead><tbody>' . $files . '</tbody></table></div>';
    } catch (Throwable $e) { error_log('erpweb generar veure: ' . $e->getMessage()); echo '<p class="err">' . h($e instanceof PDOException ? motivo_bd($e) : $e->getMessage()) . '</p>'; }
    exit;
}

if ($p) {
    csrf_check();
    try {
        if ($tipus === '') throw new RuntimeException('Tria Còpia o Plantilla.');
        foreach (['fec_nova' => $fecNova] + ($tipus === 'data' ? ['fec_ori' => $fecOri] : []) as $c => $v) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) throw new RuntimeException('Posa les dates.');
        if ((int)substr($fecNova, 0, 4) !== $any) throw new RuntimeException("La data dels albarans nous ha de ser de l'exercici $any.");
        $orig = $origens([]);
        if (!$orig) throw new RuntimeException('No hi ha res a copiar amb aquests filtres.');
        $pdo = db(); $pdo->beginTransaction();
        foreach ($orig as $o) {
            [$mot, $cl] = $motiu($o);
            if ($mot !== '') { $saltats[] = [$o['nom'], $cl['cli_raz'] ?? $o['cli'], $mot]; continue; }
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
        // 2.65 (l'usuari: «si le damos al aceptar lo graba y vuelve al inicio»): sense preguntar; es torna a la pantalla buida amb el resultat
        if (!$fets) throw new RuntimeException(t('No s\'ha generat cap albarà') . ': ' . implode(' · ', array_unique(array_map(fn($s) => $s[2], $saltats))));
        $_SESSION['gen_msg'] = t('Albarans generats') . ': ' . count($fets) . ($saltats ? ' · ' . t('No generats') . ': ' . count($saltats) : '');
        registre('generar_albarans', $tipus . ' · ' . $fecNova . ' · ' . count($fets));
        header('Location: generar.php', true, 303); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb generar: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); $fets = []; }
}

$plantilles = []; foreach (q('SELECT g_cod, g_des FROM planalb ORDER BY g_cod') as $x) $plantilles[(int)$x['g_cod']] = (string)$x['g_des'];
$series = f_opciones('gserie', 'g_cod', 'g_des');
$emp = ficha_empresa();
head('Generar Albarans');
$gm = (string)($_SESSION['gen_msg'] ?? ''); unset($_SESSION['gen_msg']);
$avis = $err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : ($gm !== '' ? '<span class="okmsg" role="status">' . h($gm) . '</span>' : '');
// 2.63 (l'usuari): Acceptar (✓ verda) i Sortir com la resta de pantalles (norma general)
finestra('Generar Albarans', 'albara', [['desar', 'Acceptar (Ctrl+S)', 'submit:desar'], ['viatge', 'Plantilles i Viatges', 'href:plantilles.php'], ['exit', 'Sortir', 'href:inici.php']], $avis);   // 2.66: EXIT verd (surt sense preguntar)
?>
<form method="post" id="fitxa" class="fitxa generar<?= $tipus === '' ? ' sensetipus' : '' ?>" action="generar.php" data-no-pregunta><?php // 2.65 (l'usuari): Sortir només surt, sense preguntar ?>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<?php // 2.63 (l'usuari: «ens demana copia o plantilla, seria millor amb dues icones; al marcar, verda») ?>
<div class="gentipus" role="radiogroup" aria-label="<?= h(t('Tipus Còpia')) ?>">
  <label class="gtip"><input type="radio" name="tipus" value="data"<?= $tipus === 'data' ? ' checked' : '' ?>><?= icona_f('albara', 44) ?><span><?= h(t('Còpia')) ?><small><?= h(t('Per Data')) ?></small></span></label>
  <label class="gtip"><input type="radio" name="tipus" value="plantilla"<?= $tipus === 'plantilla' ? ' checked' : '' ?>><?= icona_f('llistat', 44) ?><span><?= h(t('Plantilla')) ?><small><?= h(t('Plantilles i Viatges')) ?></small></span></label>
</div>
<p class="gentria"><?= h(t('Tria Còpia o Plantilla.')) ?></p>
<div class="gen2">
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
<?php if (!$fets && !$saltats): ?><div id="genveure" class="genveure" aria-live="polite"></div><?php endif; ?>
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
  function mostra() { var pl = f.tipus.value === 'plantilla'; f.classList.toggle('sensetipus', !f.tipus.value);   // 2.64: res a la vista fins que es tria f.querySelector('.perdata').classList.toggle('apagat', pl); f.querySelector('.perplant').classList.toggle('apagat', !pl); }
  // 2.63: el que es farà, abans d'acceptar (es torna a mirar en canviar qualsevol filtre)
  var vv = document.getElementById('genveure'), tv = 0;
  function veure() {
    if (!vv) return; clearTimeout(tv); if (!f.tipus.value) { vv.innerHTML = ''; return; }
    tv = setTimeout(function () {
      var q = new URLSearchParams(new FormData(f)); q.delete('csrf'); q.set('veure', '1');
      vv.innerHTML = '<p class="mut">…</p>';
      fetch('generar.php?' + q.toString(), { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { vv.innerHTML = t; }).catch(function () { vv.innerHTML = ''; });
    }, 300);
  }
  f.addEventListener('change', function (ev) {
    if (ev.target.name === 'tipus') mostra();
    if (ev.target.name === 'fec_nova' && ev.target.value) { var d = new Date(ev.target.value + 'T12:00:00').getDay(); f.plantilla.value = String(d === 0 ? 7 : d); }   // la plantilla del dia de la setmana
    veure();
  });
  mostra(); veure();
  var enviant = false;
  f.addEventListener('submit', function (ev) {
    // 2.65 (l'usuari): Acceptar grava sense preguntar (la llista ja ensenya el que es farà); només s'evita enviar-ho dues vegades
    if (enviant) { ev.preventDefault(); return; }
    if (!f.tipus.value) { ev.preventDefault(); if (window.erpPregunta) window.erpPregunta(<?= json_encode(t('Tria Còpia o Plantilla.')) ?>, true); return; }
    enviant = true;
  });
})();
</script>
<?php finestra_fi(); foot();
