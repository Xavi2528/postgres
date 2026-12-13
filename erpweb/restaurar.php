<?php
// 2.733 (13/12/2026, l'usuari: «en Utilidades Oficina hacer copia de la empresa y restaurar copia, si pasa algo con el restaurar estará todo»):
// Utilitats › Restaurar còpia. Puja un fitxer fet amb copia.php (.f360.gz), diu de quan és i què porta, i amb la llave maestra i una confirmació
// torna a posar TOTES les taules tal com eren aquell dia: cada taula de la còpia es buida i s'omple amb les files de la còpia (les columnes que
// coincideixen); la taula que ja no existeix es crea. Tot en UNA transacció: si alguna cosa falla, no canvia res. Taules que no són a la còpia: no es toquen.
// MariaDB i PostgreSQL (a PostgreSQL, després es posen bé els comptadors automàtics).
require __DIR__ . '/inc/app.php';
require_login();
@set_time_limit(1800); @ini_set('memory_limit', '512M');

$ok = (int)($_SESSION['copia_ok'] ?? 0) > time() - 1800;   // la mateixa llave maestra que Fer còpia (30 minuts)
$err = ''; $fet = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['clau_mestra'])) {
    csrf_check();
    if (freno_bloqueado('mestra')) $err = t('Massa intents. Torna-ho a provar d\'aquí a 15 minuts.');
    elseif (es_maestra((string)$_POST['clau_mestra'])) { freno_ok('mestra'); $_SESSION['copia_ok'] = time(); $ok = true; }
    else { freno_fallo('mestra'); $err = t('La llave maestra no és correcta.'); registre('restaurar_copia', 'llave incorrecta'); }
}

/** Llegeix la còpia de cap a peus: capçalera, taules amb el nombre de files i si és sencera (línia final). */
function res_resum(string $fit): array {
    $g = @gzopen($fit, 'rb'); if (!$g) throw new RuntimeException(t('No es pot obrir el fitxer.'));
    $cap = json_decode((string)gzgets($g), true);
    if (!is_array($cap) || (int)($cap['f360copia'] ?? 0) !== 1) { gzclose($g); throw new RuntimeException(t('Aquest fitxer no és una còpia de fleca360 (Utilitats › Fer còpia de l\'empresa).')); }
    $taules = []; $cur = null; $fi = false; $errs = [];
    while (($l = gzgets($g)) !== false) {
        if (str_starts_with($l, '{"r":')) { if ($cur !== null) $taules[$cur]++; continue; }
        $j = json_decode($l, true); if (!is_array($j)) continue;
        if (isset($j['t'])) { $cur = (string)$j['t']; $taules[$cur] = 0; }
        elseif (isset($j['fi'])) $fi = true;
        elseif (isset($j['err'])) $errs[] = (string)$j['err'];
    }
    gzclose($g);
    return ['cap' => $cap, 'taules' => $taules, 'sencera' => $fi, 'errs' => $errs];
}
/** Tipus per crear una taula que ja no hi és (portable: pg.php ho tradueix a PostgreSQL). */
function res_tipus(array $c): string {
    $ty = strtolower((string)$c['ty']); $ln = (int)($c['ln'] ?? 0);
    return match (true) {
        in_array($ty, ['int', 'integer', 'mediumint'], true) => 'INT', $ty === 'bigint' => 'BIGINT', in_array($ty, ['smallint', 'tinyint'], true) => 'SMALLINT',
        in_array($ty, ['varchar', 'character varying'], true) => 'VARCHAR(' . max(1, $ln ?: 255) . ')', in_array($ty, ['char', 'character'], true) => 'CHAR(' . max(1, $ln ?: 1) . ')',
        in_array($ty, ['decimal', 'numeric'], true) => 'DECIMAL(' . max(1, (int)($c['np'] ?? 15)) . ',' . (int)($c['ns'] ?? 0) . ')',
        in_array($ty, ['double', 'float', 'real', 'double precision'], true) => 'DOUBLE', $ty === 'date' => 'DATE', $ty === 'time' || str_starts_with($ty, 'time without') => 'TIME',
        in_array($ty, ['datetime', 'timestamp'], true) || str_starts_with($ty, 'timestamp') => 'DATETIME',
        str_contains($ty, 'blob') || $ty === 'bytea' || str_contains($ty, 'binary') => 'LONGBLOB',
        default => 'TEXT',
    };
}

// pujar el fitxer → es guarda al temporal del servidor fins que es confirma
if ($ok && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_FILES['copia'])) {
    csrf_check();
    try {
        $u = $_FILES['copia'];
        if ((int)$u['error'] === UPLOAD_ERR_INI_SIZE || (int)$u['error'] === UPLOAD_ERR_FORM_SIZE) throw new RuntimeException(t('El fitxer és massa gros per al servidor (límit') . ' ' . ini_get('upload_max_filesize') . ').');
        if ((int)$u['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($u['tmp_name'])) throw new RuntimeException(t('No ha arribat cap fitxer.'));
        if (!empty($_SESSION['res_fit'])) @unlink((string)$_SESSION['res_fit']);
        $dest = sys_get_temp_dir() . '/f360res_' . bin2hex(random_bytes(8)) . '.gz';
        if (!move_uploaded_file($u['tmp_name'], $dest)) throw new RuntimeException(t('No s\'ha pogut guardar el fitxer al servidor.'));
        $_SESSION['res_fit'] = $dest; $_SESSION['res_nom'] = mb_substr(basename((string)$u['name']), 0, 120);
        res_resum($dest);   // comprova que és una còpia
        header('Location: restaurar.php'); exit;
    } catch (Throwable $e) { $err = $e->getMessage(); if (!empty($_SESSION['res_fit'])) { @unlink((string)$_SESSION['res_fit']); unset($_SESSION['res_fit']); } }
}
if (isset($_GET['treure'])) { if (!empty($_SESSION['res_fit'])) @unlink((string)$_SESSION['res_fit']); unset($_SESSION['res_fit'], $_SESSION['res_nom']); header('Location: restaurar.php'); exit; }

$fit = (string)($_SESSION['res_fit'] ?? ''); if ($fit !== '' && !is_file($fit)) { unset($_SESSION['res_fit']); $fit = ''; }
$res = null; if ($ok && $fit !== '') { try { $res = res_resum($fit); } catch (Throwable $e) { $err = $e->getMessage(); } }

// RESTAURAR
if ($ok && $res && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['restaurar'])) {
    csrf_check();
    try {
        if (!$res['sencera']) throw new RuntimeException(t('La còpia no és sencera (el fitxer està tallat): no es pot restaurar.'));
        if (trim((string)($_POST['conf'] ?? '')) !== 'RESTAURAR') throw new RuntimeException(t('Per restaurar, escriu RESTAURAR a la casella.'));
        ignore_user_abort(true); $ini = microtime(true); $pg = motor_bd() === 'pgsql';
        $hi = []; foreach (q("SELECT table_name t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'") as $r) $hi[strtolower((string)$r['t'])] = (string)$r['t'];
        // 1) taules que ja no existeixen: es creen abans (un CREATE tancaria la transacció a MariaDB)
        $g = gzopen($fit, 'rb'); gzgets($g); $creades = [];
        while (($l = gzgets($g)) !== false) {
            if (!str_starts_with($l, '{"t":')) continue;
            $j = json_decode($l, true); $t = (string)($j['t'] ?? ''); if (!preg_match('/^\w+$/', $t) || isset($hi[strtolower($t)])) continue;
            $defs = []; foreach ((array)$j['cols'] as $c) if (preg_match('/^\w+$/', (string)$c['n'])) $defs[] = '`' . $c['n'] . '` ' . res_tipus($c) . (!empty($c['nul']) ? ' NULL' : ' NULL');
            $pk = array_values(array_filter((array)($j['pk'] ?? []), fn($c) => preg_match('/^\w+$/', (string)$c)));
            if ($pk) $defs[] = 'PRIMARY KEY (' . implode(', ', array_map(fn($c) => '`' . $c . '`', $pk)) . ')';
            ex("CREATE TABLE IF NOT EXISTS `$t` (" . implode(', ', $defs) . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
            $hi[strtolower($t)] = $t; $creades[] = $t;
        }
        gzclose($g);
        // 2) buidar i omplir, tot en una transacció
        $pdo = db(); $pdo->beginTransaction();
        $nT = 0; $nF = 0; $t = null; $map = []; $cols = []; $lot = []; $maxLot = 200; $mida = 0;
        $buida = function () use (&$lot, &$t, &$cols, &$nF) {
            if (!$lot || $t === null || !$cols) { $lot = []; return; }
            $ph = '(' . implode(', ', array_fill(0, count($cols), '?')) . ')'; $vals = [];
            foreach ($lot as $f) foreach ($f as $v) $vals[] = $v;
            ex('INSERT INTO `' . $t . '` (' . implode(', ', array_map(fn($c) => '`' . $c . '`', $cols)) . ') VALUES ' . implode(', ', array_fill(0, count($lot), $ph)), $vals);
            $nF += count($lot); $lot = [];
        };
        $g = gzopen($fit, 'rb'); gzgets($g);
        while (($l = gzgets($g)) !== false) {
            if (str_starts_with($l, '{"r":')) {
                if ($t === null) continue;
                $r = json_decode($l, true)['r'] ?? []; $f = [];
                foreach ($map as $i) { $v = $r[$i] ?? null; if (is_array($v) && isset($v['b64'])) $v = base64_decode((string)$v['b64']); elseif (is_bool($v)) $v = (int)$v; $f[] = $v; }
                $lot[] = $f; $mida += strlen($l); if (count($lot) >= $maxLot || $mida > 4000000) { $buida(); $mida = 0; }   // massa ? o massa bytes (documents PDF): tanda més petita
                continue;
            }
            $j = json_decode($l, true); if (!is_array($j)) continue;
            if (isset($j['t'])) {
                $buida(); $t = null; $map = []; $cols = [];
                $tn = (string)$j['t']; if (!preg_match('/^\w+$/', $tn) || !isset($hi[strtolower($tn)])) continue;
                $t = $hi[strtolower($tn)];
                $ara = []; foreach (q('SELECT column_name c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ?', [$t]) as $c) $ara[strtolower((string)$c['c'])] = (string)$c['c'];
                foreach ((array)$j['cols'] as $i => $c) { $k = strtolower((string)$c['n']); if (isset($ara[$k])) { $map[] = $i; $cols[] = $ara[$k]; } }
                ex("DELETE FROM `$t`"); $nT++; $maxLot = max(1, min(200, intdiv(30000, max(1, count($cols))))); $mida = 0;
            }
        }
        $buida(); gzclose($g);
        $pdo->commit();
        // 3) PostgreSQL: els comptadors automàtics continuen després del número més alt
        if ($pg) {
            try { foreach (q("SELECT table_name t, column_name c FROM information_schema.columns WHERE table_schema = DATABASE() AND (COALESCE(column_default, '') LIKE 'nextval(%' OR is_identity = 'YES')") as $s) {
                $tt = (string)$s['t']; $cc = (string)$s['c']; if (!preg_match('/^\w+$/', $tt . $cc)) continue;
                try { q("SELECT setval(pg_get_serial_sequence(?, ?), GREATEST(COALESCE((SELECT MAX(`$cc`) FROM `$tt`), 0), 1))", [$tt, $cc]); } catch (Throwable $e) {}
            } } catch (Throwable $e) { error_log('erpweb restaurar seq: ' . $e->getMessage()); }
        }
        $cap = $res['cap'];
        registre('restaurar_copia', 'còpia del ' . ($cap['data'] ?? '?') . ' (' . ($_SESSION['res_nom'] ?? '') . '): ' . $nT . ' taules, ' . $nF . ' files' . ($creades ? ', creades: ' . implode(',', $creades) : '') . ', ' . round(microtime(true) - $ini) . ' s');
        @unlink($fit); unset($_SESSION['res_fit']);
        $fet = ['t' => $nT, 'f' => $nF, 'data' => (string)($cap['data'] ?? ''), 'creades' => $creades]; $res = null;
    } catch (Throwable $e) {
        try { if (db()->inTransaction()) db()->rollBack(); } catch (Throwable $e2) {}
        error_log('erpweb restaurar: ' . $e->getMessage());
        $err = t('No s\'ha restaurat: no ha canviat res.') . ' (' . mb_substr($e->getMessage(), 0, 200) . ')';
    }
}

head('Restaurar còpia');
finestra('Restaurar una còpia de l\'empresa', 'refrescar', [['sortir', 'Sortir', 'href:inici.php']], $err ? '<span class="err" role="alert">' . h($err) . '</span>' : '');
echo '<form method="post" id="fitxa" class="fitxa" enctype="multipart/form-data" data-no-pregunta style="font-size:18px"><input type="hidden" name="csrf" value="' . h(csrf()) . '">';
if ($fet) {
    echo '<p style="font-size:22px;color:#1b5e20;font-weight:800">✔ ' . h(t('Còpia restaurada')) . '</p><p>' . h(t('L\'empresa torna a estar com el')) . ' <b>' . h($fet['data']) . '</b>: ' . (int)$fet['t'] . ' ' . h(t('taules')) . ', ' . number_format($fet['f'], 0, ',', '.') . ' ' . h(t('files')) . '.</p>'
       . '<p><a class="bt" href="inici.php" style="color:#000">' . h(t('Tornar al menú')) . '</a></p>';
} elseif (!$ok) {
    echo '<p>' . h(t('Torna a posar l\'empresa tal com era el dia d\'una còpia feta amb Utilitats › Fer còpia de l\'empresa.')) . '</p>'
       . '<label class="c"><span>' . h(t('Llave maestra')) . '</span><input type="text" class="pwd" name="clau_mestra" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore autofocus style="width:20ch"></label>'
       . '<p><button type="submit" style="color:#000;font-size:18px">' . h(t('Entrar')) . '</button></p>';
} elseif (!$res) {
    echo '<p>' . h(t('1. Tria el fitxer de la còpia (copia_fleca360_....f360.gz):')) . '</p><p><input type="file" name="copia" accept=".gz" required style="font-size:18px"></p>'
       . '<p><button type="submit" style="color:#000;font-size:18px">' . h(t('Pujar i mirar què porta')) . '</button></p>'
       . '<p class="mut">' . h(t('Encara no es canvia res: primer es veu de quan és la còpia i què porta.')) . ' ' . h(t('Límit del servidor')) . ': ' . h((string)ini_get('upload_max_filesize')) . '</p>';
} else {
    $cap = $res['cap']; $nF = array_sum($res['taules']); $altra = (string)($cap['base'] ?? '') !== (string)cfg('base');
    echo '<p>' . h(t('Fitxer')) . ': <b>' . h((string)($_SESSION['res_nom'] ?? '')) . '</b> · <a href="restaurar.php?treure=1">' . h(t('triar-ne un altre')) . '</a></p>'
       . '<p>' . h(t('Còpia feta el')) . ' <b style="font-size:22px">' . h((string)($cap['data'] ?? '?')) . '</b> · ' . count($res['taules']) . ' ' . h(t('taules')) . ', ' . number_format($nF, 0, ',', '.') . ' ' . h(t('files')) . ' · ' . h(t('versió')) . ' ' . h((string)($cap['versio'] ?? '')) . '</p>';
    if (!$res['sencera']) echo '<p class="err">✖ ' . h(t('La còpia no és sencera (el fitxer està tallat): no es pot restaurar.')) . '</p>';
    if ($altra) echo '<p class="err">⚠ ' . h(t('Aquesta còpia és d\'una altra base')) . ' (' . h((string)($cap['base'] ?? '')) . '), ' . h(t('no d\'aquesta')) . ' (' . h((string)cfg('base')) . ').</p>';
    if ($res['errs']) echo '<p class="err">⚠ ' . h(t('Taules que no van entrar a la còpia')) . ': ' . h(implode(', ', $res['errs'])) . '</p>';
    if ($res['sencera']) {
        echo '<div style="border:3px solid #c62828;border-radius:10px;padding:12px 16px;background:#fff3f1;max-width:760px">'
           . '<p style="margin-top:0"><b>⚠ ' . h(t('Tot el que s\'ha fet després d\'aquesta data es perdrà')) . '</b> ' . h(t('(vendes, albarans, apunts...). Abans, fes una còpia de com està ara:')) . ' <a href="copia.php" target="_blank" style="color:#000;font-weight:700">💾 ' . h(t('Fer còpia ara')) . '</a></p>'
           . '<label class="c"><span>' . h(t('Escriu RESTAURAR per confirmar')) . '</span><input name="conf" autocomplete="off" autocapitalize="characters" style="width:14ch;font-size:20px"></label>'
           . '<p><button type="submit" name="restaurar" value="1" id="resFer" style="color:#000;font-size:20px;font-weight:800;padding:12px 24px;background:#ffd2cc;border:2px solid #c62828;border-radius:10px">↺ ' . h(t('Restaurar aquesta còpia')) . '</button></p>'
           . '<p id="resEsp" class="mut" hidden>⏳ ' . h(t('Restaurant... no tanquis aquesta pantalla, pot trigar uns minuts.')) . '</p></div>'
           . '<script>document.getElementById("fitxa").addEventListener("submit", function (e) { if (e.submitter && e.submitter.id === "resFer") { document.getElementById("resEsp").hidden = false; setTimeout(function () { document.getElementById("resFer").disabled = true; }, 50); } });</script>';
    }
}
echo '</form>';
finestra_fi(); foot();
