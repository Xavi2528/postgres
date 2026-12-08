<?php
// 2.224 (l'usuari): Incidències (icona a la barra de Treballadors, després de Conceptes de jornada).
// En obrir-ne una es tria DE QUI és: Treballador, Client, Proveïdor, Tenda o Oficina (cada un obre el seu buscador),
// i es posa la data d'inici, la data final, la descripció del problema i una foto. Oberta = sense data final o amb la data final encara per arribar.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
const INC_TIPUS = ['treb' => ['👤', 'Treballador', 'treballadors'], 'cli' => ['🧑‍🤝‍🧑', 'Client', 'clients'], 'prov' => ['🚚', 'Proveïdor', 'proveidors'], 'tie' => ['🏪', 'Tenda', 'botigues'], 'obr' => ['🏭', 'Obrador', ''], 'ofi' => ['🏢', 'Oficina', '']];
// 2.318 (l'usuari: «falta icono obrador»): Obrador = els proveïdors marcats com a obrador (es tria al desplegable)
require_once __DIR__ . '/inc/obrador.php';
$OBRS = []; try { foreach (prov_obradors() as $o) $OBRS[$o['c']] = $o['d']; } catch (Throwable $e) {}
// (l'usuari) el concepte de la incidència: urgent, important, avís o informe (color de fons a la llista)
const INC_CONC = ['urg' => ['🔴', 'Urgent', '#ffd6d6'], 'imp' => ['🟠', 'Important', '#ffe4c4'], 'avis' => ['🟡', 'Avís', '#fff6c2'], 'inf' => ['🔵', 'Informe', '#dcebfb']];
function inc_dir(): string {
    $base = (string)(cfg('pdf_dir') ?: dirname(__DIR__, 2) . '/fleca360-pdf');
    return rtrim($base, '/\\') . '/' . (preg_replace('/[^A-Za-z0-9_-]/', '', empresa_actual()) ?: '1') . '/incidencies_treb';
}
// 2.227 (l'usuari): fins a 4 fotos per incidència: <id>.jpg (la 1a, com abans), <id>_2.jpg, <id>_3.jpg, <id>_4.jpg
function inc_foto(int $id, int $n = 1): string { return inc_dir() . '/' . $id . ($n > 1 ? '_' . $n : '') . '.jpg'; }
function inc_te_fotos(int $id): int { $k = 0; for ($n = 1; $n <= 4; $n++) if (is_file(inc_foto($id, $n))) $k++; return $k; }
try { ex('CREATE TABLE IF NOT EXISTS incid_treb (id INT NOT NULL AUTO_INCREMENT, tip VARCHAR(4) NOT NULL, cod INT NULL, nom VARCHAR(80) NULL,
        data_ini DATE NULL, data_fi DATE NULL, descr TEXT NULL, creat DATETIME NULL, usuari VARCHAR(40) NULL, PRIMARY KEY (id), KEY (data_fi)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); }
catch (Throwable $e) { error_log('erpweb incidencies taula: ' . $e->getMessage()); }
try { if (!q1("SHOW COLUMNS FROM incid_treb LIKE 'cjor'")) ex('ALTER TABLE incid_treb ADD COLUMN cjor INT NULL'); } catch (Throwable $e) { error_log('erpweb incid_treb cjor: ' . $e->getMessage()); }
try { if (!q1("SHOW COLUMNS FROM incid_treb LIKE 'estat'")) ex('ALTER TABLE incid_treb ADD COLUMN estat CHAR(1) NULL, ADD COLUMN tancat DATETIME NULL'); } catch (Throwable $e) { error_log('erpweb incid_treb estat: ' . $e->getMessage()); }   // 2.321: R resolta / A anul·lada (des de la pantalla)
try { if (!q1("SHOW COLUMNS FROM incid_treb LIKE 'conc'")) ex('ALTER TABLE incid_treb ADD COLUMN conc VARCHAR(4) NULL AFTER id'); } catch (Throwable $e) { error_log('erpweb incid_treb conc: ' . $e->getMessage()); }
require_once __DIR__ . '/inc/incid.php'; incid_taules(); $JO = incid_jo();   // 2.601: per a qui, respostes i traçabilitat
// 2.351: les incidències dels missatges no llegits (avís de la nit dels dies ja acabats)
try { require_once __DIR__ . '/inc/missatges.php'; msg_revisar_dies(); } catch (Throwable $e) { error_log('erpweb missatges avís: ' . $e->getMessage()); }

// la foto (carpeta privada)
if (isset($_GET['foto'])) { $fit = inc_foto((int)$_GET['foto'], max(1, min(4, (int)($_GET['n'] ?? 1)))); if (!is_file($fit)) { http_response_code(404); exit; }
    header('Content-Type: image/jpeg'); header('Content-Length: ' . filesize($fit)); header('Cache-Control: private, max-age=3600'); readfile($fit); exit; }

$msg = ''; $err = ''; $id = (int)($_GET['id'] ?? 0); $nou = isset($_GET['nou']);
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $id = (int)($_POST['id'] ?? 0);
        if (isset($_POST['esborrar']) && $id) {
            ex('DELETE FROM incid_treb WHERE id = ?', [$id]); foreach (['incid_llegit', 'incid_resp', 'incid_hist'] as $tb) ex("DELETE FROM $tb WHERE inc = ?", [$id]); for ($n = 1; $n <= 4; $n++) if (is_file(inc_foto($id, $n))) @unlink(inc_foto($id, $n));
            registre('incidencia', "esborrar $id"); header('Location: avisos_inc.php?esb=1'); exit;
        }
        $conc = (string)($_POST['conc'] ?? ''); if (!isset(INC_CONC[$conc])) throw new RuntimeException('Tria el concepte: Urgent, Important, Avís o Informe.');
        $tip = (string)($_POST['tip'] ?? ''); if (!isset(INC_TIPUS[$tip])) throw new RuntimeException('Tria de qui és la incidència: Treballador, Client, Proveïdor, Tenda, Obrador o Oficina.');
        $cod = (int)($_POST['cod'] ?? 0); $nom = trim((string)($_POST['nom'] ?? ''));
        if ($tip === 'obr') {
            $cod = (int)($_POST['codobr'] ?? 0);
            if ($OBRS && !isset($OBRS[$cod])) throw new RuntimeException('Tria l\'obrador.');
            $nom = $OBRS[$cod] ?? t('Obrador'); if (!$OBRS) $cod = 0;
        }
        if ($tip !== 'ofi' && $tip !== 'obr' && $cod <= 0) throw new RuntimeException('Tria el ' . mb_strtolower(INC_TIPUS[$tip][1]) . ' (clica el botó per cercar-lo).');
        if ($tip === 'ofi') { $cod = null; $nom = t('Oficina'); }
        if ($tip === 'obr' && !$cod) $cod = null;
        $di = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['data_ini'] ?? '')) ? $_POST['data_ini'] : null;
        $df = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['data_fi'] ?? '')) ? $_POST['data_fi'] : null;
        if (!$di) throw new RuntimeException('Posa la data d\'inici.');
        if ($df && $df < $di) throw new RuntimeException('La data final no pot ser abans de la d\'inici.');
        $descr = trim((string)($_POST['descr'] ?? '')); if ($descr === '') throw new RuntimeException('Escriu la descripció del problema.');
        $cjor = (int)($_POST['cjor'] ?? 0) ?: null;
        $per = incid_per((array)($_POST['per'] ?? [])) ?: null;
        $env = array_map('intval', (array)($_POST['env'] ?? [])); $envt = trim((string)($_POST['envtxt'] ?? ''));   // 2.607: enviar-la a un altre treballador
        if (($env || $envt !== '') && $id && $JO && !array_intersect($env, array_keys(incid_grup($JO)))) throw new RuntimeException('Tria a quin treballador l\'envies.');
        if ($id) ex('UPDATE incid_treb SET conc = ?, tip = ?, cod = ?, nom = ?, data_ini = ?, data_fi = ?, cjor = ?, descr = ?, per = ? WHERE id = ?', [$conc, $tip, $cod, mb_substr($nom, 0, 80), $di, $df, $cjor, $descr, $per, $id]);
        else { ex('INSERT INTO incid_treb (conc, tip, cod, nom, data_ini, data_fi, cjor, descr, creat, usuari, per, de) VALUES (?,?,?,?,?,?,?,?,NOW(),?,?,?)', [$conc, $tip, $cod, mb_substr($nom, 0, 80), $di, $df, $cjor, $descr, mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40), $per, $JO ? $JO['treb'] : null]);
               $id = (int)db()->lastInsertId(); if ($JO) incid_creada($JO, $id); }
        $rsp = trim((string)($_POST['resposta'] ?? '')); if ($rsp !== '' && $JO) { incid_marca($JO, $id, (int)($_POST['ur'] ?? 0)); incid_contesta($JO, $id, $rsp); }
        if ($env && $JO && !empty($_POST['id'])) incid_envia($JO, $id, $env, $envt, (int)($_POST['ur'] ?? 0));
        // les fotos (fins a 4): vénen reduïdes del navegador en JPEG (base64); treu[n] = treure-la
        for ($n = 1; $n <= 4; $n++) {
            $b64 = (string)($_POST['foto'][$n] ?? '');
            if ($b64 !== '' && preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/=]+)$#', $b64, $m)) {
                $bin = base64_decode($m[1], true); if ($bin === false || strlen($bin) > 6 * 1024 * 1024 || substr($bin, 0, 3) !== "\xFF\xD8\xFF") throw new RuntimeException('La foto no és vàlida.');
                $dir = inc_dir(); if (!is_dir($dir) && !@mkdir($dir, 0750, true)) throw new RuntimeException('No s\'ha pogut crear la carpeta de les fotos.');
                if (file_put_contents(inc_foto($id, $n), $bin) === false) throw new RuntimeException('No s\'ha pogut desar la foto.');
            } elseif (!empty($_POST['treu'][$n]) && is_file(inc_foto($id, $n))) @unlink(inc_foto($id, $n));
        }
        registre('incidencia', "desar $id"); header('Location: avisos_inc.php?id=' . $id . '&ok=1'); exit;
    } catch (Throwable $e) { error_log('erpweb incidencies: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage()); $nou = !$id; }
}
if (isset($_GET['ok'])) $msg = 'Desat.'; if (isset($_GET['esb'])) $msg = 'Incidència esborrada.';
$f = []; if ($id) { $f = q1('SELECT * FROM incid_treb WHERE id = ?', [$id]) ?? []; if (!$f) { $id = 0; $err = $err ?: t('Aquesta incidència no existeix.'); } }
$fitxa = $id || $nou;
$FIL = ['rs' => [], 'qui' => []]; $HIST = []; $UR = 0;
if ($id) try {   // 2.601: en obrir-la queda llegida per a qui la mira
    $UR = (int)(q1('SELECT MAX(id) m FROM incid_resp WHERE inc = ?', [$id])['m'] ?? 0); if ($JO) incid_marca($JO, $id, $UR);
    $FIL = incid_fil([$id]); $HIST = incid_hist($id);
} catch (Throwable $e) { error_log('erpweb incidencies fil: ' . $e->getMessage()); }
if (isset($_GET['menu'])) $_SESSION['inc_menu'] = 1; elseif (isset($_GET['treb'])) unset($_SESSION['inc_menu']);   // 2.600: Sortir torna d'on s'ha obert (el menú o Treballadors)
head('Incidències');
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : '');
finestra('Incidències', 'clients', array_values(array_filter([
    ['nou', 'Nova incidència', 'href:avisos_inc.php?nou=1'],
    $fitxa ? ['desar', 'Desar (Ctrl+S)', 'submit:desar'] : null,
    $id ? ['esborrar', 'Esborrar', 'id:besb'] : null,
    $fitxa ? ['llistat', 'Llista d\'incidències', 'href:avisos_inc.php'] : null,
    ['sortir', 'Sortir', 'href:' . (!empty($_SESSION['inc_menu']) ? 'inici.php' : 'treballadors.php')],
])), $avis);
$avui = date('Y-m-d');
if (!$fitxa):
    $totes = !empty($_GET['totes']);
    $ll = []; try { $ll = q('SELECT * FROM incid_treb' . ($totes ? '' : " WHERE (data_fi IS NULL OR data_fi >= CURDATE()) AND COALESCE(estat, '') = ''") . " ORDER BY (data_fi IS NOT NULL AND data_fi < CURDATE()) OR COALESCE(estat, '') <> '', FIELD(COALESCE(conc, ''), 'urg', 'imp', 'avis', 'inf', ''), data_ini DESC, id DESC LIMIT 500"); } catch (Throwable $e) { echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; } ?>
<div class="fila" style="gap:10px;margin:4px 0 8px;align-items:center">
 <a class="btn<?= $totes ? ' sec' : '' ?>" href="avisos_inc.php"><?= h(t('Obertes')) ?></a><a class="btn<?= $totes ? '' : ' sec' ?>" href="avisos_inc.php?totes=1"><?= h(t('Totes')) ?></a>
 <a class="btn" href="avisos_inc.php?nou=1">➕ <?= h(t('Nova incidència')) ?></a></div>
<div class="rej" style="max-height:none"><table><thead><tr><th class="n"><?= h(t('Núm.')) ?></th><th><?= h(t('Concepte')) ?></th><th><?= h(t('Data inicial')) ?></th><th><?= h(t('Data final')) ?></th><th><?= h(t('De qui')) ?></th><th><?= h(t('Problema')) ?></th><th><?= h(t('Foto')) ?></th></tr></thead><tbody>
<?php foreach ($ll as $r) { $tp = INC_TIPUS[$r['tip']] ?? ['', $r['tip']]; $est = (string)($r['estat'] ?? ''); $tanc = (!empty($r['data_fi']) && $r['data_fi'] < $avui) || $est !== '';
    echo '<tr data-url="avisos_inc.php?id=' . (int)$r['id'] . '" style="cursor:pointer' . ($tanc ? ';opacity:.6' : '') . '"><td class="n">' . (int)$r['id'] . '</td>'
       . (isset(INC_CONC[(string)($r['conc'] ?? '')]) ? '<td style="background:' . INC_CONC[$r['conc']][2] . ';font-weight:700">' . INC_CONC[$r['conc']][0] . ' ' . h(t(INC_CONC[$r['conc']][1])) . '</td>' : '<td></td>') . '<td>' . h($r['data_ini'] ? date('d/m/Y', strtotime($r['data_ini'])) : '') . '</td><td>' . h($r['data_fi'] ? date('d/m/Y', strtotime($r['data_fi'])) : t('Sense final')) . ($est === 'R' ? ' <b>✔ ' . h(t('Resolta')) . '</b>' : ($est === 'A' ? ' <b>✖ ' . h(t('Anul·lada')) . '</b>' : '')) . '</td>'
       . '<td>' . $tp[0] . ' ' . h(t($tp[1])) . (!in_array($r['tip'], ['ofi'], true) ? ': ' . ($r['cod'] ? (int)$r['cod'] . ' · ' : '') . h((string)$r['nom']) : '') . '</td><td>' . h(mb_strimwidth((string)$r['descr'], 0, 90, '…')) . '</td><td>' . (($nf = inc_te_fotos((int)$r['id'])) ? '📷' . ($nf > 1 ? ' ' . $nf : '') : '') . '</td></tr>'; }
  if (!$ll) echo '<tr><td colspan="7" class="mut">' . h(t($totes ? 'No hi ha cap incidència.' : 'No hi ha cap incidència oberta.')) . '</td></tr>'; ?>
</tbody></table></div>
<?php else:
    $tip = (string)($_POST['tip'] ?? $f['tip'] ?? ''); ?>
<form method="post" id="fitxa" class="fitxa" action="avisos_inc.php<?= $id ? '?id=' . $id : '?nou=1' ?>" autocomplete="off">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>">
<input type="hidden" name="tip" id="itip" value="<?= h($tip) ?>"><input type="hidden" name="nom" id="inom" value="<?= h((string)($_POST['nom'] ?? $f['nom'] ?? '')) ?>">
<div class="ifitxa">
 <div class="icol">
  <?php if ($id): ?><p class="blau" style="margin:0 0 6px"><?= h(t('Incidència')) ?> <?= $id ?><?= !empty($f['usuari']) ? ' · ' . h(t('oberta per')) . ' ' . h((string)$f['usuari']) : '' ?><?= !empty($f['creat']) ? ' · ' . h(date('d/m/Y H:i', strtotime((string)$f['creat']))) : '' ?></p><?php endif; ?>
  <?php $conc = (string)($_POST['conc'] ?? $f['conc'] ?? ''); ?>
  <fieldset class="caixeta"><legend><b><?= h(t('Concepte')) ?></b></legend><input type="hidden" name="conc" id="iconc" value="<?= h($conc) ?>">
   <div class="iqui iconc" id="iconcs"><?php foreach (INC_CONC as $k => [$ic, $nm, $col]) echo '<button type="button" data-c="' . $k . '" style="--cc:' . $col . '"' . ($k === $conc ? ' class="on"' : '') . '><span class="ic">' . $ic . '</span>' . h(t($nm)) . '</button>'; ?></div></fieldset>
  <fieldset class="caixeta"><legend><b><?= h(t('De qui és?')) ?></b></legend>
   <div class="iqui" id="iqui"><?php foreach (INC_TIPUS as $k => [$ic, $nm, $api]) echo '<button type="button" data-t="' . $k . '" data-api="' . $api . '"' . ($k === $tip ? ' class="on"' : '') . '><span class="ic">' . $ic . '</span>' . h(t($nm)) . '</button>'; ?></div>
   <?php $cobr = (int)($_POST['codobr'] ?? ($tip === 'obr' ? ($f['cod'] ?? 0) : 0)); ?>
   <div class="fila iqsel" id="iqobr"<?= $tip === 'obr' && $OBRS ? '' : ' hidden' ?>><label class="c"><span><?= h(t('Obrador')) ?></span><select name="codobr" id="icobr">
    <?php if (count($OBRS) !== 1) echo '<option value="">—</option>'; foreach ($OBRS as $k => $n) echo '<option value="' . $k . '"' . ($k === $cobr ? ' selected' : '') . '>' . $k . ' · ' . h($n) . '</option>'; ?></select></label></div>
   <div class="fila iqsel" id="iqsel"<?= $tip === '' || $tip === 'ofi' || $tip === 'obr' ? ' hidden' : '' ?>><label class="c"><span id="iqetq"><?= h(t(INC_TIPUS[$tip][1] ?? 'Codi')) ?></span><input name="cod" id="icod" class="n" style="width:7ch" value="<?= !empty($_POST['cod'] ?? $f['cod'] ?? '') ? (int)($_POST['cod'] ?? $f['cod']) : '' ?>"<?= isset(INC_TIPUS[$tip]) && INC_TIPUS[$tip][2] ? ' data-cerca="' . INC_TIPUS[$tip][2] . '"' : '' ?> title="<?= h(t('Clica-hi buit (o F2) per cercar')) ?>"></label>
    <span class="inomv" id="inomv"><?= h((string)($_POST['nom'] ?? $f['nom'] ?? '')) ?></span></div>
  </fieldset>
  <?php // 2.227 (l'usuari): data, concepte i comentari quadrats a les mateixes línies (els rètols en una columna i les caselles fins al final)
    $dfv = (string)($_POST['data_fi'] ?? $f['data_fi'] ?? '');   // data final en blanc = «Sense final»: un problema del moment
    $cjs = []; try { foreach (q('SELECT g_cod, g_des FROM gjornada ORDER BY g_cod') as $x) $cjs[(int)$x['g_cod']] = trim((string)$x['g_des']); } catch (Throwable $e) {}
    $cjv = (int)($_POST['cjor'] ?? $f['cjor'] ?? 0); ?>
  <div class="ilin"><span><?= h(t('Data inicial')) ?></span><div class="idates"><input type="date" name="data_ini" value="<?= h((string)($_POST['data_ini'] ?? $f['data_ini'] ?? $avui)) ?>">
   <span><?= h(t('Data final')) ?></span><input type="date" name="data_fi" id="idfi" value="<?= h($dfv) ?>">
   <button type="button" class="isf<?= $dfv === '' ? ' on' : '' ?>" id="isf" title="<?= h(t('Sense data final: un problema del moment')) ?>">⏱️ <?= h(t('Sense final')) ?></button></div></div>
  <label class="ilin"><span><?= h(t('Concepte')) ?></span><select name="cjor"><option value="">—</option>
   <?php foreach ($cjs as $k => $v) echo '<option value="' . $k . '"' . ($k === $cjv ? ' selected' : '') . '>' . $k . ' · ' . h($v) . '</option>'; ?></select></label>
  <label class="ilin ides"><span><?= h(t('Comentari')) ?></span><textarea name="descr" rows="10" required placeholder="<?= h(t('Descripció del problema')) ?>"><?= h((string)($_POST['descr'] ?? $f['descr'] ?? '')) ?></textarea></label>
  <?php // 2.601 (l'usuari): per a un treballador concret, respostes i traçabilitat (qui l'ha llegida i on)
    $TRB = []; try { $TRB = incid_trebs(); } catch (Throwable $e) {}
    $perA = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? array_map('intval', (array)($_POST['per'] ?? [])) : array_map('intval', array_filter(explode(',', (string)($f['per'] ?? '')), 'strlen')); ?>
  <details class="caixeta iper"<?= $perA ? ' open' : '' ?>><summary><b><?= h(t('Per a qui és?')) ?></b> <span class="mut"><?= h(t('Cap marcat = tots els que tenen Incidències en verd al semàfor')) ?></span></summary>
   <div class="iperl"><?php foreach ($TRB as $k => $n) echo '<label><input type="checkbox" name="per[]" value="' . $k . '"' . (in_array($k, $perA, true) ? ' checked' : '') . '> ' . h($n) . '</label>'; ?></div></details>
  <?php if ($id): ?><input type="hidden" name="ur" value="<?= $UR ?>">
  <?php foreach ($FIL['rs'][$id] ?? [] as $r) echo '<div class="irs"><small><b>' . h($r['n']) . '</b> · ' . h($r['lloc']) . ' · ' . h($r['d']) . ($r['a'] ? ' · ➜ ' . h(t('Enviada a')) . ' <b>' . h(implode(', ', $r['a'])) . '</b>' : '') . '</small>' . h($r['txt']) . '</div>'; ?>
  <?php if ($JO && (string)($f['estat'] ?? '') === ''): ?><label class="ilin ides"><span><?= h(t('Contestar')) ?></span><textarea name="resposta" rows="3" maxlength="4000" placeholder="<?= h(t('Escriu la resposta i prem Desar')) ?>"><?= h((string)($_POST['resposta'] ?? '')) ?></textarea></label>
  <?php $GRP = []; try { $GRP = incid_grup($JO); } catch (Throwable $e) {} $envA = array_map('intval', (array)($_POST['env'] ?? [])); $envT = (string)($_POST['envtxt'] ?? ''); ?>
  <details class="caixeta iper"<?= $envA || $envT !== '' ? ' open' : '' ?>><summary><b>➜ <?= h(t('Enviar a un altre treballador')) ?></b> <span class="mut"><?= h(t('Marca\'n un o uns quants i prem Desar')) ?></span></summary>
   <div class="iperl"><?php foreach ($GRP as $k => $n) echo '<label><input type="checkbox" name="env[]" value="' . $k . '"' . (in_array($k, $envA, true) ? ' checked' : '') . '> ' . h($n) . '</label>'; if (!$GRP) echo '<span class="mut">' . h(t('Cap altre treballador té Incidències en verd al semàfor.')) . '</span>'; ?></div>
   <?php if ($GRP): ?><label class="ilin ides"><span><?= h(t('Comentari')) ?></span><textarea name="envtxt" rows="3" maxlength="4000"><?= h($envT) ?></textarea></label><?php endif; ?></details><?php endif; ?>
  <fieldset class="caixeta"><legend><b><?= h(t('Traçabilitat')) ?></b></legend><table class="ihist"><thead><tr><th><?= h(t('Data')) ?></th><th><?= h(t('Què')) ?></th><th><?= h(t('Qui')) ?></th><th><?= h(t('On')) ?></th></tr></thead><tbody>
  <?php $AC = ['C' => '➕ ' . t('Creada'), 'L' => '👁 ' . t('Llegida'), 'R' => '↩ ' . t('Contestada'), 'E' => '➜ ' . t('Enviada'), 'T' => '✔ ' . t('Resolta'), 'A' => '✖ ' . t('Anul·lada')];
    foreach ($HIST as $r) echo '<tr><td>' . h(date('d/m/Y H:i', strtotime((string)$r['data']))) . '</td><td>' . h($AC[$r['acc']] ?? $r['acc']) . '</td><td>' . h((string)$r['nom']) . '</td><td>' . h((string)$r['lloc']) . '</td></tr>';
    if (!$HIST) echo '<tr><td colspan="4" class="mut">' . h(t('Encara no l\'ha llegida ningú.')) . '</td></tr>'; ?></tbody></table></fieldset>
  <?php endif; ?>
 </div>
 <?php // 2.227 (l'usuari): a la dreta «+ Foto» i hi caben 4 ?>
 <div class="icol ifotoc">
  <div class="fila" style="gap:8px;align-items:center"><label class="boto ifmes" id="ifmes" style="cursor:pointer">➕ <?= h(t('Foto')) ?><input type="file" id="iffit" accept="image/*" hidden></label><small class="mut"><?= h(t('Fins a 4 fotos. Es desen amb Desar.')) ?></small></div>
  <div class="ifotos" id="ifotos">
  <?php for ($n = 1; $n <= 4; $n++) { $te = $id && is_file(inc_foto($id, $n));
      echo '<div class="ifmarc" data-n="' . $n . '"><input type="hidden" name="foto[' . $n . ']" value=""><input type="hidden" name="treu[' . $n . ']" value="">'
         . ($te ? '<img src="avisos_inc.php?foto=' . $id . '&amp;n=' . $n . '&amp;t=' . filemtime(inc_foto($id, $n)) . '" alt="' . h(t('Foto')) . '">' : '')
         . '<button type="button" class="iftreu" title="' . h(t('Treure la foto')) . '"' . ($te ? '' : ' hidden') . '>✖</button></div>'; } ?>
  </div>
 </div>
</div>
</form>
<?php if ($id): ?><form method="post" id="fesb" action="avisos_inc.php?id=<?= $id ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="esborrar" value="1"></form><?php endif; ?>
<script>
(function () {
  var tip = document.getElementById('itip'), cod = document.getElementById('icod'), nom = document.getElementById('inom'), nomv = document.getElementById('inomv'),
      sel = document.getElementById('iqsel'), etq = document.getElementById('iqetq'), qui = document.getElementById('iqui');
  var posaNom = function (n) { nom.value = n; nomv.textContent = n; };
  // concepte: Urgent / Important / Avís / Informe
  var cs = document.getElementById('iconcs'), ci = document.getElementById('iconc');
  cs.addEventListener('click', function (ev) { var b = ev.target.closest('button[data-c]'); if (!b) return; ci.value = b.dataset.c;
    cs.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); }); ci.dispatchEvent(new Event('input', { bubbles: true })); });
  // data final en blanc = «Sense final» (un problema del moment)
  var dfi = document.getElementById('idfi'), sf = document.getElementById('isf');
  var marcaSf = function () { sf.classList.toggle('on', dfi.value === ''); };
  dfi.addEventListener('input', marcaSf); dfi.addEventListener('change', marcaSf);
  sf.addEventListener('click', function () { dfi.value = ''; marcaSf(); dfi.dispatchEvent(new Event('input', { bubbles: true })); });
  qui.addEventListener('click', function (ev) { var b = ev.target.closest('button[data-t]'); if (!b) return;
    qui.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
    if (tip.value !== b.dataset.t) { cod.value = ''; posaNom(''); }
    tip.value = b.dataset.t;
    var qo = document.getElementById('iqobr'), so = document.getElementById('icobr');
    if (b.dataset.t === 'obr') { sel.hidden = true; cod.value = ''; qo.hidden = !so.options.length || (so.options.length === 1 && !so.options[0].value);
      var nomO = function () { var o = so.options[so.selectedIndex]; posaNom(o && o.value ? o.text.replace(/^\d+ · /, '') : <?= json_encode(t('Obrador')) ?>); };
      so.onchange = function () { nomO(); so.form.dispatchEvent(new Event('input', { bubbles: true })); }; nomO(); return; }
    qo.hidden = true;
    if (!b.dataset.api) { sel.hidden = true; cod.value = ''; posaNom(<?= json_encode(t('Oficina')) ?>); return; }
    sel.hidden = false; etq.textContent = b.textContent.replace(/^\S+\s*/, '').trim() || b.textContent; cod.dataset.cerca = b.dataset.api;
    if (window.erpCercaCamp) window.erpCercaCamp(cod); });   // (l'usuari) en clicar, s'obre el buscador del que sigui
  cod.addEventListener('click', function () { if (cod.value.trim() === '' && cod.dataset.cerca && window.erpCercaCamp) window.erpCercaCamp(cod); });
  cod.addEventListener('change', function () { var v = cod.value.trim(); if (v === '' || !cod.dataset.cerca) { posaNom(''); return; }
    fetch('api.php?f=' + encodeURIComponent(cod.dataset.cerca) + '&q=' + encodeURIComponent(v), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); })
      .then(function (d) { var p = (d.files || []).filter(function (z) { return String(z.c) === v; })[0]; posaNom(p ? String(p.r || p.n || '') : ''); if (!p) nomv.textContent = <?= json_encode(t('No existeix aquest codi')) ?>; }).catch(function () {}); });
  // 2.227: «+ Foto» posa la foto a la primera casella buida (fins a 4); es redueix al navegador (màx. 1000 px, JPEG) i s'envia amb Desar
  var fit = document.getElementById('iffit'), caps = document.querySelectorAll('#ifotos .ifmarc'), mes = document.getElementById('ifmes');
  var avisa = function () { document.getElementById('fitxa').dispatchEvent(new Event('input', { bubbles: true })); };
  var plenes = function () { var k = 0; caps.forEach(function (m) { if (m.querySelector('img')) k++; }); mes.classList.toggle('off', k >= 4); return k; };
  fit.addEventListener('click', function (ev) { if (plenes() >= 4) { ev.preventDefault(); if (window.erpPregunta) window.erpPregunta(<?= json_encode(t('Ja hi ha 4 fotos: treu-ne una per posar-n\'hi una altra.')) ?>, true); } });
  fit.addEventListener('change', function () { var fl = fit.files[0]; if (!fl) return; var m = Array.prototype.filter.call(caps, function (x) { return !x.querySelector('img'); })[0]; if (!m) { fit.value = ''; return; }
    var img = new Image(), u = URL.createObjectURL(fl);
    img.onload = function () { var k = Math.min(1, 1000 / Math.max(img.width, img.height)), c = document.createElement('canvas');
      c.width = Math.round(img.width * k); c.height = Math.round(img.height * k); c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
      var d = c.toDataURL('image/jpeg', 0.82); m.querySelector('input[name^="foto"]').value = d; m.querySelector('input[name^="treu"]').value = '';
      var im = document.createElement('img'); im.alt = ''; im.src = d; m.insertBefore(im, m.querySelector('.iftreu')); m.querySelector('.iftreu').hidden = false; fit.value = ''; plenes(); avisa(); };
    img.onerror = function () { fit.value = ''; }; img.src = u; });
  caps.forEach(function (m) { m.querySelector('.iftreu').addEventListener('click', function () { var im = m.querySelector('img'); if (im) im.remove();
    m.querySelector('input[name^="foto"]').value = ''; m.querySelector('input[name^="treu"]').value = '1'; this.hidden = true; plenes(); avisa(); }); });
  plenes();
  var be = document.getElementById('besb');
  if (be) be.addEventListener('click', function () { (window.erpPregunta ? window.erpPregunta(<?= json_encode(t('Esborrar aquesta incidència?')) ?>) : Promise.resolve(confirm('?'))).then(function (s) { if (s) document.getElementById('fesb').submit(); }); });
})();
</script>
<?php endif; ?>
<style>
/* 2.226 (l'usuari, captura dibuixada): a l'esquerra concepte, de qui, dates, concepte de jornada i la descripció del problema; la foto a la dreta, a dalt */
.ifitxa{display:flex;gap:40px;align-items:flex-start;flex-wrap:wrap}
.ifitxa .icol:first-child{width:660px;max-width:100%}
/* 2.227: rètols en una columna (8em) i les caselles fins al final de la línia */
.ifitxa .ilin{display:grid;grid-template-columns:8em 1fr;align-items:center;gap:8px}
.ifitxa .ilin > span{font-weight:600}
.ifitxa .ilin select{width:100%;font:14px system-ui;padding:4px}
.ifitxa .idates{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.ifitxa .idates input[type=date]{width:11em}
.ifitxa .ides{align-items:start}.ifitxa .ides > span{padding-top:4px}
.ifotos{display:grid;grid-template-columns:repeat(2,240px);gap:10px}
.ifmarc{position:relative}.ifmarc .iftreu{position:absolute;top:4px;right:4px;padding:1px 7px;background:#fff;color:#000;border:1px solid #888;border-radius:4px;cursor:pointer}
.ifmes{padding:6px 14px;background:linear-gradient(#e9f7ea,#c8e9cb);color:#000;border:2px solid #2e7d32;border-radius:8px;font:700 15px system-ui}.ifmes.off{opacity:.5}
.ifitxa .icol{display:flex;flex-direction:column;gap:8px}
/* 2.601 */
.iper summary{cursor:pointer}.iperl{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:4px 10px;max-height:220px;overflow:auto;margin-top:6px}.iperl label{display:flex;gap:6px;align-items:center}
.irs{border-left:4px solid #9cc2e5;padding:4px 10px;white-space:pre-line;overflow-wrap:anywhere}.irs small{display:block;color:#333}
.ihist{width:100%;border-collapse:collapse}.ihist th,.ihist td{text-align:left;padding:3px 8px;border-bottom:1px solid #ddd}
.iqui{display:flex;gap:8px;flex-wrap:wrap}
.iqui button{display:flex;align-items:center;gap:6px;padding:7px 14px;background:linear-gradient(#fff,#ece6d7);color:#000;border:2px solid #cfc8b3;border-radius:10px;font:700 15px system-ui;cursor:pointer}
.iqui button .ic{font-size:22px}.iqui button.on{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}
.iconc button{background:var(--cc)}.iconc button.on{background:var(--cc);border-color:#000;box-shadow:0 0 0 2px #000 inset}
.isf{align-self:flex-end;padding:5px 12px;background:linear-gradient(#fff,#ece6d7);color:#000;border:2px solid #cfc8b3;border-radius:8px;font:700 14px system-ui;cursor:pointer}
.isf.on{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}
.iqsel{margin-top:8px;align-items:center;gap:8px}.iqsel[hidden]{display:none}
.inomv{font-weight:700;width:34ch;box-sizing:border-box;padding:3px 6px;border:1px solid #c9c3b2;border-radius:3px;background:#f6f3ec;min-height:1.9em}
.ides textarea{width:100%;box-sizing:border-box;font:14px system-ui}
.ifmarc{width:240px;height:190px;border:1px solid #c9b79c;border-radius:6px;background:#faf7f2;display:grid;place-items:center;overflow:hidden}
.ifmarc img{width:100%;height:100%;object-fit:contain}
</style>
<?php finestra_fi(); foot();
