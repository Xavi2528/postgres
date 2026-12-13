<?php
// 2.348 (03/12/2026, l'usuari: «la funció de missatges als treballadors: crear missatge, ha de tenir data, i un PDF o una foto jpg/png»).
// L'usuari ha triat: el missatge surt a la CAIXA, del dia «Del» al dia «Al». Aquí es veu qui l'ha llegit, quan i què ha respost.
// 2.349 (l'usuari): «filtres per botiga, treballadors» + «i també per dates»: el missatge va a una o diverses botigues i a un o diversos
// treballadors (cap marcat = tots), i els llistats es filtren per botiga, treballador i dates. «Vull tenir un llegit, una resposta o una enquesta»:
// cada missatge demana Llegit (només marcar-lo), Resposta (ha d'escriure un text) o Enquesta (tria entre opcions; l'usuari: «es tria a cada
// enquesta» si és una opció o diverses, i «sí, mentre duri el missatge» es pot canviar el vot). Aquí surt el recompte i qui ha votat què.
// Menú Botigues Caixa › Missatge Caixer/a (nou), Llistat Missatge Caixa (llista) i Llistat Respostes missatges (?m=resp).
// Taules a la base de l'EMPRESA (la caixa directa les llegeix: tpvweb/inc/missatges.php): missatges, missatges_adj (el PDF / la foto,
// dins la base: no és a cap carpeta pública), missatges_llegit (qui, botiga, quan, resposta i vots).
// Les botigues que encara venen amb el tpvwin no el veuen (el tpvwin només té els missatges de 6 línies de FACWIN, T90TRAS).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/missatges.php';
require_login();
msg_taules();
msg_revisar_dies();   // 2.351: l'avís de la nit dels dies ja acabats (incidències)

const MSG_MAX_MB = 10;   // mida màxima de l'adjunt

// l'adjunt (PDF / JPG / PNG), servit per PHP només a qui ha entrat a l'Oficina
if (isset($_GET['adj'])) { if (isset($_GET['p'])) msg_servir_pagina((int)$_GET['adj'], (int)$_GET['p']); msg_servir_adjunt((int)$_GET['adj']); }

// 2.352 — pàgines del PDF fetes imatge (JPEG) pel navegador de l'Oficina: la caixa ensenya imatges, mai descarrega el PDF
if (isset($_GET['pag']) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $pid = (int)$_GET['pag']; $n = (int)($_POST['n'] ?? 0); $tot = (int)($_POST['tot'] ?? 0);
    $m = $pid ? q1('SELECT adj_tip FROM missatges WHERE id = ?', [$pid]) : null;
    if (!$m || $m['adj_tip'] !== 'pdf' || $n < 1 || $n > 40 || $tot < $n || $tot > 40) json_out(['ok' => false, 'e' => 'dades'], 400);
    $d = (string)($_POST['dades'] ?? '');
    if (strncmp($d, 'data:image/jpeg;base64,', 23) === 0) $d = substr($d, 23);
    $bin = base64_decode($d, true);
    if ($bin === false || strncmp($bin, "\xFF\xD8\xFF", 3) !== 0 || strlen($bin) > 3 * 1048576) json_out(['ok' => false, 'e' => 'imatge'], 400);
    if ($n === 1) ex('DELETE FROM missatges_pag WHERE id = ?', [$pid]);
    ex('REPLACE INTO missatges_pag (id, n, dades) VALUES (?, ?, FROM_BASE64(?))', [$pid, $n, base64_encode($bin)]);
    json_out(['ok' => true]);
}

$msg = ''; $err = ''; $id = (int)($_GET['id'] ?? 0); $nou = isset($_GET['nou']); $mode = (string)($_GET['m'] ?? '');
$avui = date('Y-m-d');
$BOTS = []; try { foreach (q('SELECT em_cod, em_nom, em_baja FROM t49ten ORDER BY em_cod') as $b) if (empty($b['em_baja']) || $b['em_baja'] > $avui) $BOTS[(int)$b['em_cod']] = trim((string)$b['em_nom']); } catch (Throwable $e) { error_log('erpweb missatges botigues: ' . $e->getMessage()); }
// treballadors actius i les botigues on fan de caixer/a (fitxa Botiga › Caixer/a, t13ten)
$TREBS = []; try { foreach (q('SELECT g_cod, g_des, g_baja FROM trabajo ORDER BY g_des') as $w) if (empty($w['g_baja']) || $w['g_baja'] > $avui) $TREBS[(int)$w['g_cod']] = ['n' => trim((string)$w['g_des']), 't' => []]; } catch (Throwable $e) { error_log('erpweb missatges treballadors: ' . $e->getMessage()); }
try { foreach (q('SELECT g_cod, g_tie FROM t13ten') as $x) if (isset($TREBS[(int)$x['g_cod']])) $TREBS[(int)$x['g_cod']]['t'][(int)$x['g_tie']] = (int)$x['g_tie']; } catch (Throwable $e) {}
$nomBot = fn(int $c) => $c === 0 ? t('Totes les botigues') : ($c . ' · ' . ($BOTS[$c] ?? t('Botiga')));
$nomTreb = fn(int $c) => $c . ' · ' . ($TREBS[$c]['n'] ?? t('Treballador'));
/** «Per a qui»: botigues i treballadors del missatge, curt. */
$perQui = function (array $r) use ($nomBot, $nomTreb): string {
    $ts = msg_llista($r['ties'] ?? '') ?: ((int)($r['tie'] ?? 0) ? [(int)$r['tie']] : []);
    $ws = msg_llista($r['trebs'] ?? '');
    $a = $ts ? implode(', ', array_map($nomBot, $ts)) : t('Totes les botigues');
    if ($ws) $a .= ' · ' . (count($ws) > 3 ? count($ws) . ' ' . t('treballadors') : implode(', ', array_map($nomTreb, $ws)));
    return $a;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $id = (int)($_POST['id'] ?? 0);
        if (isset($_POST['esborrar']) && $id) {
            if (!clau_operador((string)($_POST['clau'] ?? ''))) { usleep(600000); throw new RuntimeException('Contrasenya incorrecta: no s\'ha esborrat res.'); }   // 2.513: la de l'operador
            ex('DELETE FROM missatges_adj WHERE id = ?', [$id]); ex('DELETE FROM missatges_pag WHERE id = ?', [$id]); ex('DELETE FROM missatges_llegit WHERE msg = ?', [$id]); ex('DELETE FROM missatges WHERE id = ?', [$id]);
            registre('missatge', "esborrar $id"); header('Location: missatges.php?esb=1'); exit;
        }
        $di = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['data_ini'] ?? '')) ? $_POST['data_ini'] : null;
        $df = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['data_fi'] ?? '')) ? $_POST['data_fi'] : null;
        if (!$di) throw new RuntimeException('Posa la data «Del dia».');
        if (!$df) throw new RuntimeException('Posa la data «Al dia».');
        if ($df < $di) throw new RuntimeException('La data «Al dia» no pot ser abans de «Del dia».');
        // a qui va: cap botiga marcada = totes; cap treballador marcat = tots
        $ties = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ties'] ?? [])), fn($c) => isset($BOTS[$c]))));
        $trebs = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['trebs'] ?? [])), fn($c) => isset($TREBS[$c]))));
        sort($ties); sort($trebs);
        $tipus = (string)($_POST['tipus'] ?? 'L'); if (!isset(MSG_TIPUS[$tipus])) $tipus = 'L';
        $ops = msg_opcions((string)($_POST['opcions'] ?? '')); $multi = !empty($_POST['multi']) ? 1 : 0;
        if ($tipus === 'E') {
            if (count($ops) < 2) throw new RuntimeException('L\'enquesta ha de tenir almenys 2 opcions (una per línia).');
            if (count($ops) > 12) throw new RuntimeException('L\'enquesta pot tenir 12 opcions com a molt.');
            foreach ($ops as $o) if (mb_strlen($o) > 80) throw new RuntimeException('Cada opció de l\'enquesta, 80 lletres com a molt.');
        } else { $ops = []; $multi = 0; }
        $titol = trim((string)($_POST['titol'] ?? '')); $text = trim((string)($_POST['text'] ?? ''));
        if ($titol === '') throw new RuntimeException('Posa el títol del missatge.');
        // l'adjunt: es mira què és DE VERITAT (els primers bytes), no el nom
        $adj = null; $u = $_FILES['adj'] ?? null;
        if ($u && ($u['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($u['error'] === UPLOAD_ERR_INI_SIZE || $u['error'] === UPLOAD_ERR_FORM_SIZE || $u['size'] > MSG_MAX_MB * 1024 * 1024) throw new RuntimeException('El fitxer és massa gran (màxim ' . MSG_MAX_MB . ' MB).');
            if ($u['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($u['tmp_name'])) throw new RuntimeException('No s\'ha pogut pujar el fitxer.');
            $tip = msg_tipus_real($u['tmp_name']);
            if ($tip === null) throw new RuntimeException('El fitxer ha de ser un PDF o una foto JPG, PNG o WEBP.');
            $nomA = basename(str_replace('\\', '/', (string)$u['name']));
            $nomA = mb_substr(preg_replace('/[^\p{L}\p{N} ._()\-]/u', '_', $nomA) ?: ('adjunt.' . $tip), 0, 120);
            $bin = (string)file_get_contents($u['tmp_name']);
            $pk = 0; try { $pk = (int)(q1('SELECT @@max_allowed_packet p')['p'] ?? 0); } catch (Throwable $e) {}
            if ($pk > 0 && strlen($bin) * 4 / 3 + 65536 > $pk) throw new RuntimeException('El fitxer és massa gran per a la base de dades (màxim ' . floor(($pk - 65536) * 3 / 4 / 1048576) . ' MB).');
            $adj = [$nomA, $tip, strlen($bin), $bin];
        }
        if ($text === '' && !$adj && $tipus !== 'E' && !($id && !empty($_POST['tenia_adj']) && empty($_POST['treu_adj']))) throw new RuntimeException('Escriu el text del missatge o posa-hi un PDF o una foto.');
        $usr = mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40);
        $vals = [$di, $df, implode(',', $ties) ?: null, implode(',', $trebs) ?: null, $tipus, $ops ? implode("\n", $ops) : null, $multi, mb_substr($titol, 0, 80), $text];
        if ($id) ex('UPDATE missatges SET data_ini = ?, data_fi = ?, tie = 0, ties = ?, trebs = ?, tipus = ?, opcions = ?, multi = ?, titol = ?, text = ? WHERE id = ?', array_merge($vals, [$id]));
        else { ex('INSERT INTO missatges (data_ini, data_fi, tie, ties, trebs, tipus, opcions, multi, titol, text, creat, usuari) VALUES (?,?,0,?,?,?,?,?,?,?,NOW(),?)', array_merge($vals, [$usr])); $id = (int)db()->lastInsertId(); }
        if ($adj) {
            ex('REPLACE INTO missatges_adj (id, dades) VALUES (?, FROM_BASE64(?))', [$id, base64_encode($adj[3])]);
            ex('DELETE FROM missatges_pag WHERE id = ?', [$id]);   // el PDF nou es torna a fer imatges en obrir la fitxa
            ex('UPDATE missatges SET adj_nom = ?, adj_tip = ?, adj_mida = ? WHERE id = ?', [$adj[0], $adj[1], $adj[2], $id]);
        } elseif (!empty($_POST['treu_adj'])) {
            ex('DELETE FROM missatges_adj WHERE id = ?', [$id]); ex('DELETE FROM missatges_pag WHERE id = ?', [$id]); ex('UPDATE missatges SET adj_nom = NULL, adj_tip = NULL, adj_mida = NULL WHERE id = ?', [$id]);
        }
        registre('missatge', "desar $id"); header('Location: missatges.php?id=' . $id . '&ok=1'); exit;
    } catch (Throwable $e) { error_log('erpweb missatges: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage()); $nou = !$id; }
}
if (isset($_GET['ok'])) $msg = 'Desat.'; if (isset($_GET['esb'])) $msg = 'Missatge esborrat.';
$f = []; if ($id) { $f = q1('SELECT * FROM missatges WHERE id = ?', [$id]) ?? []; if (!$f) { $id = 0; $err = $err ?: t('Aquest missatge no existeix.'); } }
$fitxa = $id || $nou;
$resp = !$fitxa && $mode === 'resp';
$titP = $resp ? 'Llistat Respostes missatges' : ($fitxa ? 'Missatge Caixer/a' : 'Llistat Missatge Caixa');
head($titP);
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : '');
finestra($titP, 'email', array_values(array_filter([
    ['nou', 'Missatge nou', 'href:missatges.php?nou=1'],
    $fitxa ? ['desar', 'Desar (Ctrl+S)', 'submit:desar'] : null,
    $id ? ['esborrar', 'Esborrar', 'id:besb'] : null,
    ['llistat', 'Llistat de missatges', 'href:missatges.php'],
    ['txt', 'Respostes', 'href:missatges.php?m=resp'],
    ['inf', 'INF', 'id:minfb'],
    ['sortir', 'Sortir', 'href:inici.php'],
])), $avis);
$dmy = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
/** Text de les opcions votades («0,2» → «Sí, Dimarts»). */
$votsTxt = function (?string $v, ?string $opcions): string { $o = msg_opcions($opcions); $r = [];
    foreach (array_filter(explode(',', (string)$v), 'strlen') as $i) $r[] = $o[(int)$i] ?? ('#' . ((int)$i + 1));
    return implode(', ', $r); };

if (!$fitxa):
    // 2.349: filtres per botiga, treballador i dates (Del / Al), per als dos llistats
    $fB = (int)($_GET['b'] ?? 0); if (!isset($BOTS[$fB])) $fB = 0;
    $fT = (int)($_GET['w'] ?? 0); if (!isset($TREBS[$fT])) $fT = 0;
    $fD = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d1'] ?? '')) ? (string)$_GET['d1'] : '';
    $fA = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d2'] ?? '')) ? (string)$_GET['d2'] : '';
    // 2.353 (l'usuari: «falta el llistat dels missatges fets»): el Llistat Missatge Caixa surt amb TOTS els fets; «Vigents i futurs» (vig=1) filtra
    $tots = $resp ? !empty($_GET['tots']) : empty($_GET['vig']); ?>
<form method="get" class="fila mfil" action="missatges.php">
 <?php if ($resp) echo '<input type="hidden" name="m" value="resp">'; if ($resp && $tots) echo '<input type="hidden" name="tots" value="1">'; if (!$resp && !$tots) echo '<input type="hidden" name="vig" value="1">'; ?>
 <label class="c"><span><?= h(t('Botiga')) ?></span><select name="b" onchange="this.form.submit()"><option value="0"><?= h(t('Totes')) ?></option><?php foreach ($BOTS as $k => $n) echo '<option value="' . $k . '"' . ($k === $fB ? ' selected' : '') . '>' . $k . ' · ' . h($n) . '</option>'; ?></select></label>
 <label class="c"><span><?= h(t('Treballador')) ?></span><select name="w" onchange="this.form.submit()"><option value="0"><?= h(t('Tots')) ?></option><?php foreach ($TREBS as $k => $w) echo '<option value="' . $k . '"' . ($k === $fT ? ' selected' : '') . '>' . h($w['n']) . ' (' . $k . ')</option>'; ?></select></label>
 <label class="c"><span><?= h(t('Del dia')) ?></span><input type="date" name="d1" value="<?= h($fD) ?>" onchange="this.form.submit()"></label>
 <label class="c"><span><?= h(t('Al dia')) ?></span><input type="date" name="d2" value="<?= h($fA) ?>" onchange="this.form.submit()"></label>
 <?php if ($fB || $fT || $fD || $fA) echo '<a class="btn sec" href="missatges.php' . ($resp ? '?m=resp' : '') . '">✖ ' . h(t('Treure filtres')) . '</a>'; ?>
</form>
<?php
    $qs = fn(array $x) => h(http_build_query(array_filter(array_merge(['m' => $resp ? 'resp' : '', 'b' => $fB ?: '', 'w' => $fT ?: '', 'd1' => $fD, 'd2' => $fA], $x), fn($v) => $v !== '' && $v !== null)));
    // condició «el missatge va a aquesta botiga / aquest treballador» (cap marcat = tots)
    $wB = ' AND ((COALESCE(m.ties, \'\') = \'\' AND (m.tie = 0 OR m.tie = ?)) OR FIND_IN_SET(?, m.ties))';
    $wT = ' AND (COALESCE(m.trebs, \'\') = \'\' OR FIND_IN_SET(?, m.trebs))';
endif;

if ($resp):
    // Llistat Respostes missatges: qui ha llegit cada missatge, quan, què ha respost i què ha votat
    $w = $tots ? '' : " AND (TRIM(COALESCE(l.resposta, '')) <> '' OR COALESCE(l.vots, '') <> '')"; $p = [];
    if ($fB) { $w .= ' AND l.tie = ?'; $p[] = $fB; }
    if ($fT) { $w .= ' AND l.treb = ?'; $p[] = $fT; }
    if ($fD) { $w .= ' AND l.llegit >= ?'; $p[] = $fD . ' 00:00:00'; }
    if ($fA) { $w .= ' AND l.llegit <= ?'; $p[] = $fA . ' 23:59:59'; }
    $ll = []; try { $ll = q('SELECT l.*, m.titol, m.tipus, m.opcions FROM missatges_llegit l JOIN missatges m ON m.id = l.msg WHERE 1 = 1' . $w . ' ORDER BY l.llegit DESC LIMIT 1000', $p); } catch (Throwable $e) { echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; } ?>
<div class="fila" style="gap:10px;margin:4px 0 8px;align-items:center">
 <a class="btn<?= $tots ? ' sec' : '' ?>" href="missatges.php?<?= $qs(['tots' => '']) ?>"><?= h(t('Respostes i vots')) ?></a><a class="btn<?= $tots ? '' : ' sec' ?>" href="missatges.php?<?= $qs(['tots' => 1]) ?>"><?= h(t('Tots els llegits')) ?></a></div>
<div class="rej" style="max-height:none"><table><thead><tr><th><?= h(t('Llegit')) ?></th><th><?= h(t('Missatge')) ?></th><th><?= h(t('Botiga')) ?></th><th><?= h(t('Treballador')) ?></th><th><?= h(t('Resposta')) ?></th></tr></thead><tbody>
<?php foreach ($ll as $r) { $vt = $r['tipus'] === 'E' ? $votsTxt($r['vots'], $r['opcions']) : '';
    echo '<tr data-url="missatges.php?id=' . (int)$r['msg'] . '" style="cursor:pointer"><td>' . h($r['llegit'] ? date('d/m/Y H:i', strtotime((string)$r['llegit'])) : '') . '</td><td>' . (int)$r['msg'] . ' · ' . h((string)$r['titol']) . '</td><td>' . h($nomBot((int)$r['tie'])) . '</td><td>' . ((int)$r['treb'] ? (int)$r['treb'] . ' · ' : '') . h((string)$r['treb_nom']) . '</td><td style="white-space:pre-line">' . ($vt !== '' ? '📊 <b>' . h($vt) . '</b>' . ((string)$r['resposta'] !== '' ? "\n" : '') : '') . h((string)$r['resposta']) . '</td></tr>'; }
  if (!$ll) echo '<tr><td colspan="5" class="mut">' . h(t($tots ? 'Encara no l\'ha llegit ningú.' : 'No hi ha cap resposta.')) . '</td></tr>'; ?>
</tbody></table></div>
<?php elseif (!$fitxa):
    // Llistat Missatge Caixa: els vigents i els que vindran primer; els acabats, més clars
    $w = ''; $p = [];
    if (!$tots && !$fD && !$fA) $w .= ' AND m.data_fi >= CURDATE()';
    if ($fB) { $w .= $wB; $p[] = $fB; $p[] = $fB; }
    if ($fT) { $w .= $wT; $p[] = $fT; }
    if ($fD) { $w .= ' AND m.data_fi >= ?'; $p[] = $fD; }      // dates: els que es veuen algun dia entre Del i Al
    if ($fA) { $w .= ' AND m.data_ini <= ?'; $p[] = $fA; }
    $ll = []; try { $ll = q('SELECT m.*, (SELECT COUNT(*) FROM missatges_llegit l WHERE l.msg = m.id) n_ll, (SELECT COUNT(*) FROM missatges_llegit l WHERE l.msg = m.id AND (TRIM(COALESCE(l.resposta, \'\')) <> \'\' OR COALESCE(l.vots, \'\') <> \'\')) n_resp FROM missatges m WHERE 1 = 1'
                              . $w . ' ORDER BY m.data_fi < CURDATE(), m.data_ini DESC, m.id DESC LIMIT 500', $p); } catch (Throwable $e) { echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; } ?>
<div class="fila" style="gap:10px;margin:4px 0 8px;align-items:center">
 <?php if (!$fD && !$fA): ?><a class="btn<?= $tots ? '' : ' sec' ?>" href="missatges.php?<?= $qs([]) ?>"><?= h(t('Tots els missatges fets')) ?></a><a class="btn<?= $tots ? ' sec' : '' ?>" href="missatges.php?<?= $qs(['vig' => 1]) ?>"><?= h(t('Vigents i futurs')) ?></a><?php endif; ?>
 <a class="btn" href="missatges.php?nou=1">➕ <?= h(t('Missatge nou')) ?></a>
 <span class="mut"><?= h(t('Toca un missatge per veure\'l i modificar-lo.')) ?> (<?= count($ll) ?>)</span></div>
<div class="rej" style="max-height:none"><table><thead><tr><th></th><th class="n"><?= h(t('Núm.')) ?></th><th><?= h(t('Del dia')) ?></th><th><?= h(t('Al dia')) ?></th><th><?= h(t('Per a qui')) ?></th><th><?= h(t('Demana')) ?></th><th><?= h(t('Títol')) ?></th><th><?= h(t('Adjunt')) ?></th><th class="n"><?= h(t('Llegits')) ?></th><th class="n"><?= h(t('Respostes')) ?></th></tr></thead><tbody>
<?php foreach ($ll as $r) { $acab = (string)$r['data_fi'] < $avui; $fut = (string)$r['data_ini'] > $avui; $tp = MSG_TIPUS[(string)($r['tipus'] ?? '')] ?? MSG_TIPUS['L'];
    echo '<tr data-url="missatges.php?id=' . (int)$r['id'] . '" style="cursor:pointer' . ($acab ? ';opacity:.55' : '') . '"><td><a class="btn sec" style="padding:2px 10px" href="missatges.php?id=' . (int)$r['id'] . '">✏ ' . h(t('Modificar')) . '</a></td><td class="n">' . (int)$r['id'] . '</td><td>' . h($dmy($r['data_ini'])) . '</td><td>' . h($dmy($r['data_fi'])) . ($acab ? ' <small>(' . h(t('acabat')) . ')</small>' : ($fut ? ' <small>(' . h(t('encara no surt')) . ')</small>' : '')) . '</td>'
       . '<td>' . h($perQui($r)) . '</td><td>' . $tp[0] . ' ' . h(t($tp[1])) . '</td><td><b>' . h((string)$r['titol']) . '</b> <span class="mut">' . h(mb_strimwidth((string)$r['text'], 0, 60, '…')) . '</span></td>'
       . '<td>' . ($r['adj_tip'] === 'pdf' ? '📄 PDF' : ($r['adj_tip'] ? '📷 ' . strtoupper((string)$r['adj_tip']) : '')) . '</td><td class="n">' . (int)$r['n_ll'] . '</td><td class="n">' . ((int)$r['n_resp'] ? '<b>' . (int)$r['n_resp'] . '</b>' : '0') . '</td></tr>'; }
  if (!$ll) echo '<tr><td colspan="10" class="mut">' . h(t($tots || $fD || $fA ? 'No hi ha cap missatge.' : 'No hi ha cap missatge vigent.')) . '</td></tr>'; ?>
</tbody></table></div>
<?php else:
    $v = fn($k, $def = '') => (string)($_POST[$k] ?? $f[$k] ?? $def);
    $teAdj = $id && !empty($f['adj_tip']);
    $fesPags = false;   // PDF desat sense les imatges de les pàgines: el navegador les fa i les envia
    if ($teAdj && $f['adj_tip'] === 'pdf') { try { $fesPags = !(int)(q1('SELECT COUNT(*) c FROM missatges_pag WHERE id = ?', [$id])['c'] ?? 0); } catch (Throwable $e) {} }
    $selT = isset($_POST['tipus']) || !$id ? array_map('intval', (array)($_POST['ties'] ?? [])) : (msg_llista($f['ties'] ?? '') ?: ((int)($f['tie'] ?? 0) ? [(int)$f['tie']] : []));
    $selW = isset($_POST['tipus']) || !$id ? array_map('intval', (array)($_POST['trebs'] ?? [])) : msg_llista($f['trebs'] ?? '');
    $tipV = $v('tipus', 'L'); if (!isset(MSG_TIPUS[$tipV])) $tipV = 'L';
    $multiV = isset($_POST['tipus']) ? !empty($_POST['multi']) : !empty($f['multi']);
    $llegits = []; if ($id) try { $llegits = q('SELECT * FROM missatges_llegit WHERE msg = ? ORDER BY llegit DESC', [$id]); } catch (Throwable $e) {} ?>
<form method="post" id="fitxa" class="fitxa" action="missatges.php<?= $id ? '?id=' . $id : '?nou=1' ?>" enctype="multipart/form-data" autocomplete="off" data-blanc="missatges.php">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="tenia_adj" value="<?= $teAdj ? 1 : '' ?>"><input type="hidden" name="treu_adj" id="mtreu" value="">
<div class="mfitxa">
 <div class="mcol">
  <?php if ($id): ?><p class="blau" style="margin:0 0 6px"><?= h(t('Missatge')) ?> <?= $id ?><?= !empty($f['usuari']) ? ' · ' . h(t('fet per')) . ' ' . h((string)$f['usuari']) : '' ?><?= !empty($f['creat']) ? ' · ' . h(date('d/m/Y H:i', strtotime((string)$f['creat']))) : '' ?></p><?php endif; ?>
  <div class="mlin"><span><?= h(t('Del dia')) ?></span><div class="mdates"><input type="date" name="data_ini" required value="<?= h($v('data_ini', $avui)) ?>">
   <span><?= h(t('Al dia')) ?></span><input type="date" name="data_fi" required value="<?= h($v('data_fi', date('Y-m-d', strtotime('+7 days')))) ?>"></div></div>
  <?php // 2.349: a qui va (cap marcat = totes les botigues / tots els treballadors) ?>
  <div class="mlin mtop"><span><?= h(t('Botigues')) ?></span><div class="mxips" id="mbots">
   <label class="mxip mtots<?= $selT ? '' : ' on' ?>"><input type="checkbox" id="mbtots"<?= $selT ? '' : ' checked' ?>><?= h(t('Totes')) ?></label>
   <?php foreach ($BOTS as $k => $n) echo '<label class="mxip' . (in_array($k, $selT, true) ? ' on' : '') . '"><input type="checkbox" name="ties[]" value="' . $k . '"' . (in_array($k, $selT, true) ? ' checked' : '') . '>' . $k . ' · ' . h($n) . '</label>'; ?></div></div>
  <div class="mlin mtop"><span><?= h(t('Treballadors')) ?></span><div>
   <div class="fila" style="gap:8px;align-items:center;margin-bottom:4px"><label class="mxip mtots<?= $selW ? '' : ' on' ?>"><input type="checkbox" id="mwtots"<?= $selW ? '' : ' checked' ?>><?= h(t('Tots')) ?></label>
    <input type="search" id="mwcerca" placeholder="🔍 <?= h(t('Cercar treballador')) ?>" style="flex:1">
    <label class="mut" style="font-size:13px"><input type="checkbox" id="mwbot"> <?= h(t('Només els de les botigues marcades')) ?></label></div>
   <div class="mtrebs" id="mtrebs">
   <?php foreach ($TREBS as $k => $w) echo '<label class="mtreb' . (in_array($k, $selW, true) ? ' on' : '') . '" data-t="' . h(implode(',', $w['t'])) . '" data-n="' . h(mb_strtolower($w['n'])) . '"><input type="checkbox" name="trebs[]" value="' . $k . '"' . (in_array($k, $selW, true) ? ' checked' : '') . '>' . h($w['n']) . ' <small>(' . $k . ($w['t'] ? ' · 🏪 ' . implode(', ', $w['t']) : '') . ')</small></label>';
     if (!$TREBS) echo '<span class="mut">' . h(t('No hi ha treballadors.')) . '</span>'; ?></div></div></div>
  <label class="mlin"><span><?= h(t('Títol')) ?></span><input name="titol" maxlength="80" required value="<?= h($v('titol')) ?>" placeholder="<?= h(t('Per exemple: Horaris de Nadal')) ?>"></label>
  <label class="mlin mtxt"><span><?= h(t('Text')) ?></span><textarea name="text" rows="7" placeholder="<?= h(t('El que han de llegir a la caixa')) ?>"><?= h($v('text')) ?></textarea></label>
  <?php // 2.349: què es demana al treballador ?>
  <div class="mlin"><span><?= h(t('Demana')) ?></span><div class="mxips" id="mtipus">
   <?php foreach (MSG_TIPUS as $k => [$ic, $nm]) echo '<label class="mxip' . ($k === $tipV ? ' on' : '') . '"><input type="radio" name="tipus" value="' . $k . '"' . ($k === $tipV ? ' checked' : '') . '>' . $ic . ' ' . h(t($nm)) . '</label>'; ?></div></div>
  <div class="mlin mtxt" id="menq"<?= $tipV === 'E' ? '' : ' hidden' ?>><span><?= h(t('Opcions')) ?></span><div>
   <textarea name="opcions" rows="5" placeholder="<?= h(t('Una opció per línia (de 2 a 12)')) ?>"><?= h($v('opcions')) ?></textarea>
   <label style="display:block;margin-top:4px"><input type="checkbox" name="multi" value="1"<?= $multiV ? ' checked' : '' ?>> <?= h(t('Es poden triar diverses opcions')) ?></label>
   <small class="mut"><?= h(t('El treballador pot canviar el vot mentre dura el missatge. Si ja hi ha vots, no canviïs l\'ordre de les opcions.')) ?></small></div></div>
  <div class="mlin"><span><?= h(t('Adjunt')) ?></span><div class="madj">
   <label class="boto mmes">📎 <?= h(t('Posar PDF o foto')) ?><input type="file" name="adj" id="madj" hidden><?php // 2.741 (l'usuari: «cuando vas a buscar el fichero no busca PDF»): sense «accept», la finestra de Windows ensenya tots els fitxers; el tipus es comprova després ?></label>
   <span id="mnom"><?php if ($teAdj) echo '<a href="missatges.php?adj=' . $id . '" target="_blank" rel="noopener">' . ($f['adj_tip'] === 'pdf' ? '📄 ' : '📷 ') . h((string)$f['adj_nom']) . '</a> <small class="mut">(' . h(number_format((int)$f['adj_mida'] / 1024, 0, ',', '.')) . ' KB)</small>'; ?></span>
   <button type="button" class="mtreub" id="mtreub" title="<?= h(t('Treure l\'adjunt')) ?>"<?= $teAdj ? '' : ' hidden' ?>>✖</button>
   <small class="mut" style="width:100%"><?= h(t('PDF, JPG, PNG o WEBP, fins a')) ?> <?= MSG_MAX_MB ?> MB. <?= h(t('Es desa amb Desar.')) ?></small>
   <small id="mpags" class="mut" style="width:100%" hidden></small></div></div>
 </div>
 <div class="mcol mdreta">
  <?php if ($id):   // 2.353 (l'usuari: «en missatges llegits el llistat ha de començar a dalt»): qui l'ha llegit, el primer de la columna ?>
  <fieldset class="caixeta" style="margin-top:0"><legend><b><?= h(t('Qui l\'ha llegit')) ?> (<?= count($llegits) ?>)</b></legend>
   <div class="rej" style="max-height:340px"><table><thead><tr><th><?= h(t('Llegit')) ?></th><th><?= h(t('Botiga')) ?></th><th><?= h(t('Treballador')) ?></th><th><?= h(t(($f['tipus'] ?? '') === 'E' ? 'Vot' : 'Resposta')) ?></th></tr></thead><tbody>
   <?php foreach ($llegits as $r) { $vt = ($f['tipus'] ?? '') === 'E' ? $votsTxt($r['vots'] ?? '', $f['opcions'] ?? '') : '';
       echo '<tr><td>' . h(date('d/m/Y H:i', strtotime((string)$r['llegit']))) . '</td><td>' . h($nomBot((int)$r['tie'])) . '</td><td>' . ((int)$r['treb'] ? (int)$r['treb'] . ' · ' : '') . h((string)$r['treb_nom']) . '</td><td style="white-space:pre-line">' . ($vt !== '' ? '<b>' . h($vt) . '</b>' : '') . h((string)$r['resposta']) . '</td></tr>'; }
     if (!$llegits) echo '<tr><td colspan="4" class="mut">' . h(t('Encara no l\'ha llegit ningú.')) . '</td></tr>'; ?>
   </tbody></table></div></fieldset>
  <?php endif; ?>
  <?php if ($id && ($f['tipus'] ?? '') === 'E'):   // recompte de l'enquesta
      $ops = msg_opcions($f['opcions'] ?? ''); $cnt = array_fill(0, count($ops), 0); $nv = 0;
      foreach ($llegits as $r) { $vv = array_filter(explode(',', (string)($r['vots'] ?? '')), 'strlen'); if ($vv) $nv++; foreach ($vv as $i) if (isset($cnt[(int)$i])) $cnt[(int)$i]++; }
      $mx = max(1, ...($cnt ?: [0])); ?>
  <fieldset class="caixeta"><legend><b>📊 <?= h(t('Recompte de l\'enquesta')) ?> (<?= $nv ?> <?= h(t('vots')) ?>)</b></legend>
   <?php foreach ($ops as $i => $o) echo '<div class="mvot"><span>' . h($o) . '</span><div class="mbar"><i style="width:' . round($cnt[$i] * 100 / $mx) . '%"></i></div><b>' . $cnt[$i] . '</b></div>'; ?>
  </fieldset>
  <?php endif; ?>
  <?php if ($teAdj && $f['adj_tip'] !== 'pdf'): ?><img class="mfoto" src="missatges.php?adj=<?= $id ?>&amp;t=<?= (int)$f['adj_mida'] ?>" alt="<?= h(t('Foto')) ?>"><?php endif; ?>
  <?php if ($teAdj && $f['adj_tip'] === 'pdf'): ?><iframe class="mpdf" src="missatges.php?adj=<?= $id ?>" title="PDF"></iframe><?php endif; ?>
  <img class="mfoto" id="mprev" alt="" hidden>
 </div>
</div>
</form>
<?php if ($id): ?><form method="post" id="fesb" action="missatges.php?id=<?= $id ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="esborrar" value="1"><input type="hidden" name="clau" id="mesbclau" value=""></form>
<dialog id="mesbdlg" style="border:2px solid #c98a8a;border-radius:10px;padding:16px 20px;max-width:460px"><form method="dialog" style="display:flex;flex-direction:column;gap:10px">
  <h3 style="margin:0"><?= h(t('Esborrar el missatge')) ?> <?= $id ?></h3>
  <p style="margin:0"><?= h(t('També s\'esborra qui l\'ha llegit i les respostes. No es pot desfer.')) ?></p>
  <label class="c"><span><?= h(t('La teva contrasenya')) ?></span><input type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore id="mesbk"></label>
  <div class="fila" style="gap:10px"><button type="button" class="boto" id="mesbsi" style="background:#f3d6d6;color:#000"><?= h(t('Esborrar')) ?></button><button type="button" class="boto" id="mesbno" style="color:#000"><?= h(t('Cancel·lar')) ?></button></div>
</form></dialog><?php endif; ?>
<script>
(function () {
  var fit = document.getElementById('madj'), nom = document.getElementById('mnom'), treu = document.getElementById('mtreu'), tb = document.getElementById('mtreub'), prev = document.getElementById('mprev'), max = <?= MSG_MAX_MB ?> * 1048576;
  var avisa = function () { document.getElementById('fitxa').dispatchEvent(new Event('input', { bubbles: true })); };
  // botigues i treballadors: «Totes» / «Tots» = cap de marcat
  var marca = function (lab) { var i = lab.querySelector('input'); lab.classList.toggle('on', i.checked); };
  var grup = function (box, tots, sel) {
    box.addEventListener('change', function (ev) { var i = ev.target; if (!i.matches('input[type=checkbox]')) return;
      if (i === tots) { if (tots.checked) box.querySelectorAll(sel).forEach(function (x) { x.checked = false; marca(x.closest('label')); }); else tots.checked = !box.querySelector(sel + ':checked'); }
      else tots.checked = !box.querySelector(sel + ':checked');
      marca(tots.closest('label')); marca(i.closest('label')); if (window.filtraTrebs) filtraTrebs(); });
  };
  var wbox = document.getElementById('mtrebs'), wt = document.getElementById('mwtots');
  grup(document.getElementById('mbots'), document.getElementById('mbtots'), 'input[name="ties[]"]');
  grup(wbox, wt, 'input[name="trebs[]"]');
  wt.addEventListener('change', function () { if (wt.checked) wbox.querySelectorAll('input:checked').forEach(function (x) { x.checked = false; marca(x.closest('label')); }); else wt.checked = !wbox.querySelector('input:checked'); marca(wt.closest('label')); });
  var cerca = document.getElementById('mwcerca'), nomesB = document.getElementById('mwbot');
  window.filtraTrebs = function () { var q = cerca.value.trim().toLowerCase(), bs = Array.prototype.map.call(document.querySelectorAll('#mbots input[name="ties[]"]:checked'), function (x) { return x.value; });
    wbox.querySelectorAll('.mtreb').forEach(function (l) { var ok = (!q || l.dataset.n.indexOf(q) >= 0) && (!nomesB.checked || !bs.length || l.dataset.t.split(',').some(function (t) { return bs.indexOf(t) >= 0; }));
      l.hidden = !ok && !l.querySelector('input').checked; }); };
  cerca.addEventListener('input', filtraTrebs); nomesB.addEventListener('change', filtraTrebs);
  // tipus: l'enquesta ensenya les opcions
  var tip = document.getElementById('mtipus');
  tip.addEventListener('change', function () { tip.querySelectorAll('label').forEach(marca); document.getElementById('menq').hidden = !tip.querySelector('input[value=E]').checked; });
  fit.addEventListener('change', function () { var f = fit.files[0]; prev.hidden = true; if (!f) return;
    if (!/\.(pdf|jpe?g|png|webp)$/i.test(f.name)) { fit.value = ''; if (window.erpPregunta) window.erpPregunta(<?= json_encode(t('El fitxer ha de ser un PDF o una foto JPG, PNG o WEBP.')) ?>, true); return; }
    if (f.size > max) { fit.value = ''; if (window.erpPregunta) window.erpPregunta(<?= json_encode(t('El fitxer és massa gran (màxim ' . MSG_MAX_MB . ' MB).')) ?>, true); return; }
    nom.textContent = (/\.pdf$/i.test(f.name) ? '📄 ' : '📷 ') + f.name + ' (' + Math.round(f.size / 1024) + ' KB)'; treu.value = ''; tb.hidden = false;
    document.querySelectorAll('.mdreta .mfoto:not(#mprev), .mdreta .mpdf').forEach(function (x) { x.hidden = true; });
    if (/^image\//.test(f.type)) { prev.src = URL.createObjectURL(f); prev.hidden = false; }
    avisa(); });
  tb.addEventListener('click', function () { fit.value = ''; nom.textContent = ''; treu.value = '1'; tb.hidden = true; prev.hidden = true;
    document.querySelectorAll('.mdreta .mfoto, .mdreta .mpdf').forEach(function (x) { x.hidden = true; }); avisa(); });
  var be = document.getElementById('besb');
  // 2.354 (l'usuari: «per esborrar alguna cosa cal la clau mestra»): esborrar demana la llave maestra
  var dlg = document.getElementById('mesbdlg'), kk = document.getElementById('mesbk');
  if (be && dlg) {
    be.addEventListener('click', function () { kk.value = ''; dlg.showModal(); kk.focus(); });
    document.getElementById('mesbno').addEventListener('click', function () { dlg.close(); });
    document.getElementById('mesbsi').addEventListener('click', function () { if (!kk.value.trim()) { kk.focus(); return; } document.getElementById('mesbclau').value = kk.value; document.getElementById('fesb').submit(); });
    kk.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); document.getElementById('mesbsi').click(); } });
  }
})();
</script>
<?php if ($fesPags): ?>
<script type="module">
// 2.352 — el PDF es converteix aquí en imatges (una per pàgina) perquè la caixa l'ensenyi sense descarregar res
(async function () {
  const st = document.getElementById('mpags'), id = <?= (int)$id ?>, tk = <?= json_encode(csrf()) ?>;
  const diu = (t) => { st.hidden = false; st.textContent = t; };
  try {
    diu(<?= json_encode(t('Preparant el PDF per a la caixa…')) ?>);
    const pdfjs = await import(new URL('assets/pdfjs/pdf.min.js?v=6.5.438', location.href).href);
    pdfjs.GlobalWorkerOptions.workerSrc = new URL('assets/pdfjs/pdf.worker.min.js?v=6.5.438', location.href).href;
    const rr = await fetch('missatges.php?adj=' + id, {credentials: 'same-origin'}); if (!rr.ok) throw new Error('pdf');
    const doc = await pdfjs.getDocument({data: new Uint8Array(await rr.arrayBuffer()), isEvalSupported: false}).promise;
    const tot = Math.min(doc.numPages, 40);
    for (let n = 1; n <= tot; n++) {
      diu(<?= json_encode(t('Preparant el PDF per a la caixa: pàgina')) ?> + ' ' + n + ' / ' + tot);
      const pg = await doc.getPage(n), v0 = pg.getViewport({scale: 1}), vp = pg.getViewport({scale: Math.min(3, 1400 / v0.width)});
      const c = document.createElement('canvas'); c.width = Math.round(vp.width); c.height = Math.round(vp.height);
      const cx = c.getContext('2d'); cx.fillStyle = '#fff'; cx.fillRect(0, 0, c.width, c.height);
      await pg.render({canvasContext: cx, viewport: vp}).promise;
      const fd = new FormData(); fd.append('n', n); fd.append('tot', tot); fd.append('dades', c.toDataURL('image/jpeg', 0.8));
      const r = await fetch('missatges.php?pag=' + id, {method: 'POST', body: fd, headers: {'X-CSRF': tk}, credentials: 'same-origin'});
      const j = await r.json().catch(() => ({})); if (!j.ok) throw new Error('desar');
    }
    diu('✔ ' + <?= json_encode(t('PDF preparat per a la caixa')) ?> + ' (' + tot + ' ' + <?= json_encode(t('pàgines')) ?> + ').');
  } catch (e) { diu('⚠ ' + <?= json_encode(t('No s\'ha pogut preparar el PDF per a la caixa. Torna a obrir el missatge.')) ?>); }
})();
</script>
<?php endif; ?>
<?php endif; ?>
<div class="pmod" id="minf" hidden onclick="if (event.target === this) this.hidden = true"><div class="pinf">
 <div class="fbcap"><b><?= h(t('Missatges als treballadors · com funciona')) ?></b><a href="#" onclick="document.getElementById('minf').hidden=true;return false">✕</a></div>
 <p><b><?= h(t('Què és:')) ?></b> <?= h(t('un missatge de l\'Oficina per als treballadors de les botigues. Surt a la CAIXA quan hi ha algú atenent, cada dia del «Del dia» al «Al dia».')) ?></p>
 <p><b><?= h(t('A qui va:')) ?></b> <?= h(t('marca una o diverses botigues i un o diversos treballadors. «Totes» / «Tots» (res marcat) = tothom. Si marques treballadors, només els surt a ells, a la botiga on siguin.')) ?></p>
 <p><b><?= h(t('Què demana:')) ?></b> <?= h(t('✔ Llegit: el treballador prem LLEGIT. ✍ Resposta: ha d\'escriure un text. 📊 Enquesta: tria entre les opcions (una per línia); es marca si se\'n poden triar diverses. Mentre dura el missatge pot canviar el vot amb el botó 📩 de la caixa.')) ?></p>
 <p><b><?= h(t('Sense llegir:')) ?></b> <?= h(t('a la caixa, la dependenta que encara no l\'ha llegit fa pampallugues en vermell (el seu nom, el botó 📩 i a «¿Quién atiende?»).')) ?></p>
 <p><b><?= h(t('Avís de la nit:')) ?></b> <?= h(t('acabat el dia, surt una incidència a Incidències (i a la pantalla del dia a dia) per botiga amb les dependentes que han treballat aquell dia (presència) i no l\'han llegit. Si el missatge dura diversos dies, cada nit també diu les que l\'han llegit. La que no ha treballat no hi surt.')) ?></p>
 <p><b><?= h(t('Missatge nou:')) ?></b> <?= h(t('posa les dates, a qui va, el títol, el text, què demana i, si cal, un PDF o una foto JPG o PNG (fins a 10 MB). Prem la ✓ per desar-lo.')) ?></p>
 <p><b><?= h(t('Llistats:')) ?></b> <?= h(t('a dalt es filtra per botiga, treballador i dates. La fitxa de cada missatge diu qui l\'ha llegit, quan, què ha respost i, si és una enquesta, el recompte. La icona Respostes treu totes les respostes i vots junts.')) ?></p>
 <p><b><?= h(t('Compte:')) ?></b> <?= h(t('només ho veuen les botigues que venen amb la caixa de fleca360. Les que encara venen amb el tpvwin no el veuen.')) ?></p>
</div></div>
<script>document.getElementById('minfb').onclick = function () { document.getElementById('minf').hidden = false; };</script>
<style>
.mfil{gap:12px;align-items:flex-end;margin:2px 0 6px;flex-wrap:wrap}.mfil select{max-width:22em}
.mfitxa{display:flex;gap:36px;align-items:flex-start;flex-wrap:wrap}
.mfitxa .mcol{display:flex;flex-direction:column;gap:8px}
.mfitxa .mcol:first-child{width:680px;max-width:100%}
.mfitxa .mdreta{flex:1;min-width:320px}
.mfitxa .mlin{display:grid;grid-template-columns:7em 1fr;align-items:center;gap:8px}
.mfitxa .mlin[hidden]{display:none}
.mfitxa .mlin > span{font-weight:600}
.mfitxa .mtop{align-items:start}.mfitxa .mtop > span{padding-top:6px}
.mfitxa .mlin input:not([type=date]):not([type=file]):not([type=checkbox]):not([type=radio]), .mfitxa .mlin select, .mfitxa .mlin textarea{width:100%;box-sizing:border-box;font:14px system-ui;padding:4px}
.mfitxa .mtxt{align-items:start}.mfitxa .mtxt > span{padding-top:4px}
.mdates{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.mdates input{width:11em}
.mxips{display:flex;gap:6px;flex-wrap:wrap}
.mxip{display:inline-flex;align-items:center;gap:4px;padding:5px 12px;background:linear-gradient(#fff,#ece6d7);color:#000;border:2px solid #cfc8b3;border-radius:16px;font:600 14px system-ui;cursor:pointer;user-select:none}
.mxip input{display:none}.mxip.on{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}
.mtrebs{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:4px;max-height:200px;overflow:auto;border:1px solid #c9c3b2;border-radius:6px;padding:6px;background:#fff}
.mtreb{display:flex;align-items:center;gap:4px;padding:3px 6px;border-radius:4px;cursor:pointer;color:#000;font-size:14px}.mtreb.on{background:#c8e9cb}.mtreb[hidden]{display:none}.mtreb small{color:#555}
.mvot{display:grid;grid-template-columns:minmax(8em,14em) 1fr 3em;gap:8px;align-items:center;margin:3px 0}.mvot b{text-align:right}
.mbar{height:14px;background:#eee;border-radius:7px;overflow:hidden}.mbar i{display:block;height:100%;background:#7cb342}
.madj{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.mmes{padding:6px 14px;background:linear-gradient(#e9f7ea,#c8e9cb);color:#000;border:2px solid #2e7d32;border-radius:8px;font:700 15px system-ui;cursor:pointer}
.mtreub{padding:1px 8px;background:#fff;color:#000;border:1px solid #888;border-radius:4px;cursor:pointer}
.mfoto{max-width:100%;max-height:420px;border:1px solid #c9b79c;border-radius:6px;background:#faf7f2;object-fit:contain}
.mpdf{width:100%;height:460px;border:1px solid #c9b79c;border-radius:6px}
.pmod{position:fixed;inset:0;background:rgba(0,0,0,.25);display:flex;align-items:center;justify-content:center;z-index:50}.pmod[hidden]{display:none}
.pinf{background:#fffde8;border-radius:6px;padding:12px 18px;max-width:760px;width:calc(100% - 40px);max-height:calc(100vh - 60px);overflow:auto;font-size:14px;line-height:1.45;box-shadow:0 8px 30px rgba(0,0,0,.35)}
.pinf p{margin:0 0 10px}.pinf p b{color:#000}
.pinf .fbcap{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e0c9a8;padding-bottom:6px;margin-bottom:6px}
.pinf .fbcap a{color:#000;text-decoration:none;font-weight:700}
</style>
<?php finestra_fi(); foot();
