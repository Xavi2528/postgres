<?php
// 2.733 (13/12/2026, l'usuari: «en Utilidades Oficina hacer copia de la empresa y restaurar copia, si pasa algo con el restaurar estará todo»):
// Utilitats › Restaurar còpia. Puja un fitxer fet amb copia.php (.f360.gz), diu de quan és i què porta, i amb la llave maestra i una confirmació
// torna a posar TOTES les taules tal com eren aquell dia: cada taula de la còpia es buida i s'omple amb les files de la còpia (les columnes que
// coincideixen); la taula que ja no existeix es crea. Tot en UNA transacció: si alguna cosa falla, no canvia res. Taules que no són a la còpia: no es toquen.
// MariaDB i PostgreSQL (a PostgreSQL, després es posen bé els comptadors automàtics).
// 2.789.1 (16/12/2026, l'usuari: «puja y mira qué porta… no haces nada»: la còpia feia 143 MB i el servidor n'accepta 26 per enviament): el fitxer es
// puja a trossos amb percentatge; mirar-lo i restaurar-lo es fan al servidor encara que es talli la connexió (com copia.php) i la pantalla pregunta per on va.
const RES_MAX = 4294967296;   // 4 GB
// Fitxers de cada restauració ($jo = número a l'atzar fet pel navegador): .gz la còpia · .res què porta · .est per on va
function res_fit(string $jo, string $ext): string { return sys_get_temp_dir() . '/f360rs_' . $jo . '.' . $ext; }
function res_jo($v): string { return is_string($v) && preg_match('/^[a-f0-9]{32}$/D', $v) ? $v : ''; }
function res_llegeix(string $jo, string $ext): ?array {
    if ($jo === '' || !is_file(res_fit($jo, $ext))) return null;
    $e = json_decode((string)@file_get_contents(res_fit($jo, $ext)), true); return is_array($e) ? $e : null;
}
// Per on va: ABANS de carregar el programa (inc/app.php mira la base, i mentre es restaura hi ha taules ocupades: el percentatge es quedava quiet al 15 %). Només diu comptes, i cal saber el número.
if (isset($_GET['estat'])) {
    $e = res_llegeix(res_jo($_GET['estat']), 'est'); if ($e) $e['fa'] = time() - (int)($e['ara'] ?? 0);
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
    echo json_encode($e ?: ['cap' => 1], JSON_UNESCAPED_UNICODE); exit;
}
require __DIR__ . '/inc/app.php';
require_login();
@set_time_limit(0); @ini_set('memory_limit', '512M');

$ok = (int)($_SESSION['copia_ok'] ?? 0) > time() - 1800;   // la mateixa llave maestra que Fer còpia (30 minuts)
$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['clau_mestra'])) {
    csrf_check();
    if (freno_bloqueado('mestra')) $err = t('Massa intents. Torna-ho a provar d\'aquí a 15 minuts.');
    elseif (es_maestra((string)$_POST['clau_mestra'])) { freno_ok('mestra'); $_SESSION['copia_ok'] = time(); $ok = true; }
    else { freno_fallo('mestra'); $err = t('La llave maestra no és correcta.'); registre('restaurar_copia', 'llave incorrecta'); }
}

/** Llegeix la còpia de cap a peus: capçalera, taules amb el nombre de files i si és sencera (línia final). */
function res_resum(string $fit, callable $diu): array {
    $g = @gzopen($fit, 'rb'); if (!$g) throw new RuntimeException(t('No es pot obrir el fitxer.'));
    $cap = json_decode((string)gzgets($g), true);
    if (!is_array($cap) || (int)($cap['f360copia'] ?? 0) !== 1) { gzclose($g); throw new RuntimeException(t('Aquest fitxer no és una còpia de fleca360 (Utilitats › Fer còpia de l\'empresa).')); }
    $taules = []; $cur = null; $fi = false; $errs = []; $n = 0; $noms = []; $iN = -1;
    while (($l = gzgets($g)) !== false) {
        if (++$n % 20000 === 0) $diu(['f' => $n]);
        if (str_starts_with($l, '{"r":')) { if ($cur !== null) $taules[$cur]++; if ($iN >= 0 && ($x = trim((string)(json_decode($l, true)['r'][$iN] ?? ''))) !== '') $noms[$x] = 1; continue; }
        $j = json_decode($l, true); if (!is_array($j)) continue;
        if (isset($j['t'])) { $cur = (string)$j['t']; $taules[$cur] = 0; $k = strtolower($cur) === 'empresa' ? array_search('em_nom', array_map(fn($c) => strtolower((string)$c['n']), (array)$j['cols']), true) : false; $iN = $k === false ? -1 : $k; }   // noms de les empreses que porta
        elseif (isset($j['fi'])) $fi = true;
        elseif (isset($j['err'])) $errs[] = (string)$j['err'];
    }
    gzclose($g);
    return ['cap' => $cap, 'taules' => $taules, 'sencera' => $fi, 'errs' => $errs, 'noms' => array_map('strval', array_keys($noms))];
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

$jo = res_jo($_SESSION['res_jo'] ?? ''); $fit = $jo !== '' ? res_fit($jo, 'gz') : '';
$treu = function (string $j): void { if ($j !== '') foreach (['gz', 'est', 'res'] as $x) @unlink(res_fit($j, $x)); };
/** Hi ha feina en marxa d'aquest número? (apunta per on va cada mig segon; 10 minuts sense res = aturada) */
$marxa = function (string $j): bool { $e = res_llegeix($j, 'est'); return $e && empty($e['fi']) && ($e['err'] ?? '') === '' && time() - (int)($e['ara'] ?? 0) < 600; };
$a = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? (string)($_POST['a'] ?? '') : '';
if ($a !== '') { csrf_check(); if (!$ok) json_out(['error' => t('Torna a obrir aquesta pantalla.')], 403); }

// 1) PUJAR, tros a tros (off = fins on ja hi és): un tros repetit perquè s'havia tallat la connexió no es posa dues vegades
if ($a === 'tros') {
    $j = res_jo($_POST['jo'] ?? ''); $off = (int)($_POST['off'] ?? -1); $x = $_FILES['tros'] ?? null;
    if ($j === '' || $off < 0 || !is_array($x) || (int)$x['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($x['tmp_name'])) json_out(['error' => t('No ha arribat cap fitxer.')], 400);
    if ($off === 0 && $j !== $jo) {
        if ((string)@file_get_contents($x['tmp_name'], false, null, 0, 2) !== "\x1f\x8b") json_out(['error' => t('Aquest fitxer no és una còpia de fleca360 (Utilitats › Fer còpia de l\'empresa).')], 400);
        if ($marxa($jo)) json_out(['error' => t('Ja s\'està fent.')], 409);
        foreach (array_merge(glob(sys_get_temp_dir() . '/f360rs_*') ?: [], glob(sys_get_temp_dir() . '/f360res_*') ?: []) as $v) if ((int)@filemtime($v) < time() - 12 * 3600) @unlink($v);   // de restauracions que ningú no va acabar
        $treu($jo); $jo = $j; $fit = res_fit($j, 'gz'); $_SESSION['res_jo'] = $j; $_SESSION['res_nom'] = mb_substr(basename((string)($_POST['nom'] ?? '')), 0, 120);
    }
    if ($j !== $jo || $marxa($jo)) json_out(['error' => t('Torna a obrir aquesta pantalla.')], 409);
    clearstatcache(); $hi = is_file($fit) ? (int)filesize($fit) : 0; $mida = (int)$x['size'];
    if ($mida > 0 && $hi === $off + $mida) json_out(['ok' => 1]);   // ja hi era
    if ($hi !== $off || $hi + $mida > RES_MAX) json_out(['error' => t('La pujada s\'ha tallat: torna a triar el fitxer.')], 409);
    if ($hi === 0) { @touch($fit); @chmod($fit, 0600); }
    $de = @fopen($x['tmp_name'], 'rb'); $cap = @fopen($fit, 'ab');
    $n = $de && $cap ? (int)stream_copy_to_stream($de, $cap) : -1; $be = $cap && fclose($cap) && $n === $mida;
    if (!$be) { if ($r = @fopen($fit, 'r+b')) { ftruncate($r, $hi); fclose($r); } json_out(['error' => t('No s\'ha pogut guardar el fitxer al servidor.')], 500); }
    json_out(['ok' => 1]);
}
if (isset($_GET['treure'])) { if (!$marxa($jo)) { $treu($jo); unset($_SESSION['res_jo'], $_SESSION['res_nom']); } header('Location: restaurar.php'); exit; }

$res = $ok && $fit !== '' && is_file($fit) ? res_llegeix($jo, 'res') : null;

// 2) MIRAR què porta i 3) RESTAURAR: no depenen de la connexió
if ($a === 'mira' || $a === 'fer') {
    if ($jo === '' || !is_file($fit) || ($a === 'fer' && !$res)) json_out(['error' => t('Torna a obrir aquesta pantalla.')], 409);
    if ($a === 'fer' && trim((string)($_POST['conf'] ?? '')) !== 'RESTAURAR') json_out(['error' => t('Per restaurar, escriu RESTAURAR a la casella.')], 400);
    if ($a === 'fer' && empty($res['sencera'])) json_out(['error' => t('La còpia no és sencera (el fitxer està tallat): no es pot restaurar.')], 400);
    $pany = @fopen($fit, 'rb'); if (!$pany || !flock($pany, LOCK_EX | LOCK_NB)) json_out(['error' => t('Ja s\'està fent.')], 409);   // dos clics: només un
    // 2.854: només les taules marcades al quadre de la dreta; les altres no es toquen
    $noTri = [];
    if ($a === 'fer') {
        $tri = array_flip(array_filter(explode(',', strtolower((string)($_POST['tau'] ?? ''))), fn($x) => $x !== ''));
        foreach (array_keys($res['taules']) as $x) if (!isset($tri[strtolower((string)$x)])) $noTri[strtolower((string)$x)] = 1;
        if (count($noTri) >= count($res['taules'])) json_out(['error' => t('No hi ha res marcat.')], 400);
        foreach (['actius', 'terminal'] as $x) unset($noTri[$x]);   // aquestes no surten al quadre: es decideixen més avall
    }
    $nomF = (string)($_SESSION['res_nom'] ?? ''); session_write_close(); ignore_user_abort(true);
    $est = ['que' => $a, 'f' => 0, 'tot' => $a === 'fer' ? max(1, (int)array_sum($res['taules'])) : 0, 't' => '', 'fi' => 0, 'err' => '']; $ult = 0.0;
    $diu = function (array $c, bool $ja = false) use (&$est, &$ult, $jo): void {
        $est = $c + $est; if (!$ja && microtime(true) - $ult < 0.5) return;
        $ult = microtime(true); $f = res_fit($jo, 'est');
        if (@file_put_contents($f . '.nou', json_encode(['ara' => time()] + $est, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) !== false) @rename($f . '.nou', $f);
    };
    register_shutdown_function(function () use (&$est, $diu): void { if (empty($est['fi']) && $est['err'] === '') $diu(['err' => t('S\'ha aturat al servidor.')], true); });
    $diu([], true);
    if ($a === 'mira') {
        try {
            $x = res_resum($fit, $diu);
            if (@file_put_contents(res_fit($jo, 'res'), json_encode($x, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) === false) throw new RuntimeException(t('No s\'ha pogut guardar el fitxer al servidor.'));
            $diu(['fi' => 1], true);
        } catch (Throwable $e) { @unlink($fit); $diu(['err' => $e->getMessage()], true); }
        json_out(['ok' => 1]);
    }
    try {
        $ini = microtime(true); $pg = motor_bd() === 'pgsql';
        // Mai els usuaris connectats ara; i si la còpia és d'una altra web, tampoc els terminals d'aquesta (aquest ordinador es quedaria fora)
        $salta = ['actius' => 1] + ((string)($res['cap']['base'] ?? '') !== (string)cfg('base') ? ['terminal' => 1] : []) + $noTri;
        $hi = []; foreach (q("SELECT table_name t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'") as $r) $hi[strtolower((string)$r['t'])] = (string)$r['t'];
        // a) taules que ja no existeixen: es creen abans (un CREATE tancaria la transacció a MariaDB)
        $g = gzopen($fit, 'rb'); if (!$g) throw new RuntimeException(t('No es pot obrir el fitxer.')); gzgets($g); $creades = [];
        while (($l = gzgets($g)) !== false) {
            $diu([]); if (!str_starts_with($l, '{"t":')) continue;
            $j = json_decode($l, true); $t = (string)($j['t'] ?? ''); if (!preg_match('/^\w+$/', $t) || isset($hi[strtolower($t)]) || isset($noTri[strtolower($t)])) continue;
            $defs = []; foreach ((array)$j['cols'] as $c) if (preg_match('/^\w+$/', (string)$c['n'])) $defs[] = '`' . $c['n'] . '` ' . res_tipus($c) . ' NULL';
            $pk = array_values(array_filter((array)($j['pk'] ?? []), fn($c) => preg_match('/^\w+$/', (string)$c)));
            if ($pk) $defs[] = 'PRIMARY KEY (' . implode(', ', array_map(fn($c) => '`' . $c . '`', $pk)) . ')';
            ex("CREATE TABLE IF NOT EXISTS `$t` (" . implode(', ', $defs) . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
            $hi[strtolower($t)] = $t; $creades[] = $t;
        }
        gzclose($g);
        // b) buidar i omplir, tot en una transacció. La instrucció d'una tanda sencera es prepara un sol cop per taula (milions de files)
        $pdo = db(); $pdo->beginTransaction();
        $nT = 0; $nF = 0; $vist = 0; $t = null; $map = []; $cols = []; $lot = []; $maxLot = 200; $mida = 0; $prep = null; $bin = []; $rep = [];
        $buida = function () use (&$lot, &$t, &$cols, &$nF, &$maxLot, &$prep, &$bin, &$rep, $pdo) {
            if (!$lot || $t === null || !$cols) { $lot = []; return; }
            $n = count($lot); $st = $n === $maxLot ? $prep : null;
            $fes = function (int $n) use (&$t, &$cols, &$bin, $pdo) {
                $ph = '(' . implode(', ', array_map(fn($b) => $b ? 'FROM_BASE64(?)' : '?', $bin)) . ')';   // documents i fotos: en base64 (com pdf.php); PostgreSQL no els accepta com a text
                return $pdo->prepare('INSERT INTO `' . $t . '` (' . implode(', ', array_map(fn($c) => '`' . $c . '`', $cols)) . ') VALUES ' . implode(', ', array_fill(0, $n, $ph)));
            };
            if (!$st) { $st = $fes($n); if ($n === $maxLot) $prep = $st; }
            $vals = []; foreach ($lot as $f) foreach ($f as $v) $vals[] = $v;
            try { $st->execute($vals); $nF += $n; }
            catch (PDOException $e) {   // fila repetida (còpies fetes amb les botigues venent, abans de 2.789.2): la tanda es posa fila a fila i la repetida se salta
                if ((int)($e->errorInfo[1] ?? 0) !== 1062) throw $e;
                $un = $fes(1);
                foreach ($lot as $f) {
                    try { $un->execute($f); $nF++; }
                    catch (PDOException $e2) { if ((int)($e2->errorInfo[1] ?? 0) !== 1062) throw $e2; $rep[$t] = ($rep[$t] ?? 0) + 1; if (array_sum($rep) > 5000) throw $e2; }
                }
            }
            $lot = [];
        };
        $g = gzopen($fit, 'rb'); gzgets($g);
        while (($l = gzgets($g)) !== false) {
            if (str_starts_with($l, '{"r":')) {
                if (++$vist % 200 === 0) $diu(['f' => $vist, 't' => (string)$t]);
                if ($t === null) continue;
                $r = json_decode($l, true)['r'] ?? null; if (!is_array($r)) throw new RuntimeException(t('El fitxer té una línia malmesa.')); $f = [];
                foreach ($map as $k => $i) {
                    $v = $r[$i] ?? null; $b = is_array($v) && isset($v['b64']);
                    if ($bin[$k]) $v = $v === null ? null : ($b ? (string)$v['b64'] : base64_encode((string)$v)); elseif ($b) $v = base64_decode((string)$v['b64']); elseif (is_bool($v)) $v = (int)$v;
                    $f[] = $v;
                }
                $lot[] = $f; $mida += strlen($l); if (count($lot) >= $maxLot || $mida > 4000000) { $buida(); $mida = 0; }   // massa ? o massa bytes (documents PDF): tanda més petita
                continue;
            }
            $j = json_decode($l, true); if (!is_array($j) || !isset($j['t'])) continue;
            $buida(); $t = null; $map = []; $cols = []; $bin = []; $prep = null; $mida = 0;
            $tn = strtolower((string)$j['t']); if (!preg_match('/^\w+$/', $tn) || !isset($hi[$tn]) || isset($salta[$tn])) continue;
            $t = $hi[$tn]; $diu(['t' => $t]);
            $ara = []; foreach (q('SELECT column_name c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ?', [$t]) as $c) $ara[strtolower((string)$c['c'])] = (string)$c['c'];
            foreach ((array)$j['cols'] as $i => $c) { $k = strtolower((string)$c['n']); if (isset($ara[$k])) { $map[] = $i; $cols[] = $ara[$k]; $ty = strtolower((string)($c['ty'] ?? '')); $bin[] = $ty === 'bytea' || str_contains($ty, 'blob') || str_contains($ty, 'binary'); } }
            ex("DELETE FROM `$t`"); $nT++; $maxLot = max(1, min(1000, intdiv(30000, max(1, count($cols)))));
        }
        $buida(); gzclose($g); $diu(['f' => $vist, 't' => ''], true);
        $pdo->commit();
        // empresa copiada d'una altra web: la llista de servidors que hi posen contrasenyes (seg_servidor) és de l'altra; si no es treu, aquí no es xifrarien durant 30 dies
        if (isset($salta['terminal']) && !isset($noTri['seg_servidor'])) { try { ex('DELETE FROM seg_servidor WHERE kid <> ?', [seg_kid()]); } catch (Throwable $e) { error_log('erpweb restaurar seg: ' . $e->getMessage()); } }
        // c) PostgreSQL: els comptadors automàtics continuen després del número més alt
        if ($pg) {
            try { foreach (q("SELECT table_name t, column_name c FROM information_schema.columns WHERE table_schema = DATABASE() AND (COALESCE(column_default, '') LIKE 'nextval(%' OR is_identity = 'YES')") as $x) {
                $tt = (string)$x['t']; $cc = (string)$x['c']; if (!preg_match('/^\w+$/', $tt . $cc)) continue;
                try { q("SELECT setval(pg_get_serial_sequence(?, ?), GREATEST(COALESCE((SELECT MAX(`$cc`) FROM `$tt`), 0), 1))", [$tt, $cc]); } catch (Throwable $e) {}
            } } catch (Throwable $e) { error_log('erpweb restaurar seq: ' . $e->getMessage()); }
        }
        $data = (string)($res['cap']['data'] ?? '?');
        $txRep = implode(', ', array_map(fn($k, $v) => $k . ': ' . $v, array_keys($rep), $rep));
        $diu(['fi' => 1, 'f' => $nF, 'nt' => $nT, 'data' => $data, 'rep' => $txRep, 'part' => $noTri ? 1 : 0], true);
        registre('restaurar_copia', 'còpia del ' . $data . ' (' . $nomF . '): ' . $nT . ' taules, ' . $nF . ' files' . ($noTri ? ', només el triat (' . count($noTri) . ' taules no)' : '') . ($rep ? ', repetides ' . $txRep : '') . ($creades ? ', creades: ' . implode(',', $creades) : '') . ', ' . round(microtime(true) - $ini) . ' s');
        @unlink($fit); @unlink(res_fit($jo, 'res'));
    } catch (Throwable $e) {
        try { if (db()->inTransaction()) db()->rollBack(); } catch (Throwable $e2) {}
        error_log('erpweb restaurar: ' . $e->getMessage());
        $diu(['err' => t('No s\'ha restaurat: no ha canviat res.') . ' (' . (!empty($t) ? t('taula') . ' ' . $t . ': ' : '') . mb_substr($e->getMessage(), 0, 300) . ')'], true);
    }
    json_out(['ok' => 1]);
}

// 2.789.3 (16/12/2026, l'usuari: «esto es un traslado de empresa, no un restaurar… una cosa es restaurar y la otra es copiar. Se ha de tener claro»):
// la còpia és d'aquesta mateixa base → RESTAURAR; és d'una altra → COPIAR UNA EMPRESA EN UNA ALTRA, i es diu de quina a quina.
$altra = $res && (string)($res['cap']['base'] ?? '') !== (string)cfg('base');
$deQui = $altra ? (implode(' · ', (array)($res['noms'] ?? [])) ?: (string)($res['cap']['base'] ?? '')) : ''; $aQui = (string)($_SERVER['HTTP_HOST'] ?? '');   // 2.789.4 (l'usuari: «tendría que poner copiando de quién estás copiando, más resaltado»)
head($altra ? 'Copiar una empresa en una altra' : 'Restaurar còpia');
finestra($altra ? 'Copiar una empresa en una altra' : 'Restaurar una còpia de l\'empresa', 'refrescar', [['sortir', 'Sortir', 'href:inici.php']], $err ? '<span class="err" role="alert">' . h($err) . '</span>' : '');
echo '<form method="post" id="fitxa" class="fitxa" data-no-pregunta style="font-size:18px"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><div id="resCos">';
if (!$ok) {
    echo '<p>' . h(t('Torna a posar l\'empresa tal com era el dia d\'una còpia feta amb Utilitats › Fer còpia de l\'empresa.')) . '</p><p>' . h(t('També serveix per copiar una empresa en una altra: amb una còpia feta en una altra web.')) . '</p>'
       . '<label class="c"><span>' . h(t('Llave maestra')) . '</span><input type="text" class="pwd" name="clau_mestra" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore autofocus style="width:20ch"></label>'
       . '<p><button type="submit" style="color:#000;font-size:18px">' . h(t('Entrar')) . '</button></p>';
} elseif (!$res) {
    echo '<p>' . h(t('1. Tria el fitxer de la còpia (copia_....f360.gz):')) . '</p><p><input type="file" id="resFit" accept=".gz" style="font-size:18px"></p>'
       . '<p><button type="button" id="resPuja" style="color:#000;font-size:20px;font-weight:800;padding:12px 24px;background:#c8efc9;border:2px solid #2e9d3a;border-radius:10px">⬆ ' . h(t('Pujar i mirar què porta')) . '</button></p>'
       . '<p class="mut">' . h(t('Encara no es canvia res: primer es veu de quan és la còpia i què porta.')) . '</p>';
} else {
    $cap = $res['cap']; $nF = array_sum($res['taules']);
    echo '<p>' . h(t('Fitxer')) . ': <b>' . h((string)($_SESSION['res_nom'] ?? '')) . '</b> · <a href="restaurar.php?treure=1">' . h(t('triar-ne un altre')) . '</a></p>'
       . '<p>' . h(t('Còpia feta el')) . ' <b style="font-size:22px">' . h((string)($cap['data'] ?? '?')) . '</b> · ' . count($res['taules']) . ' ' . h(t('taules')) . ', ' . number_format($nF, 0, ',', '.') . ' ' . h(t('files')) . ' · ' . h(t('versió')) . ' ' . h((string)($cap['versio'] ?? '')) . '</p>';
    if (empty($res['sencera'])) echo '<p class="err">✖ ' . h(t('La còpia no és sencera (el fitxer està tallat): no es pot restaurar.')) . '</p>';
    if ($res['errs']) echo '<p class="err">⚠ ' . h(t('Taules que no van entrar a la còpia')) . ': ' . h(implode(', ', $res['errs'])) . '</p>';
    if (!empty($res['sencera'])) {
        $host = h((string)($_SERVER['HTTP_HOST'] ?? '')); $ara = ''; try { $ara = trim((string)(q1('SELECT MAX(em_nom) n FROM empresa WHERE em_cod = ?', [empresa_actual()])['n'] ?? '')); } catch (Throwable $e) {}
        require_once __DIR__ . '/inc/restaurar_grups.php';
        echo '<div style="display:flex;gap:18px;flex-wrap:wrap;align-items:flex-start"><div style="flex:1 1 480px;border:3px solid #c62828;border-radius:10px;padding:12px 16px;background:#fff3f1;max-width:760px">';
        if ($altra) echo '<div style="background:#fff;border:2px solid #000;border-radius:10px;padding:10px 14px;color:#000"><div style="font-size:18px">' . h(t('COPIANT DE')) . '</div><div style="font-size:28px;font-weight:900;line-height:1.2">' . h($deQui) . '</div><div class="mut">' . h(t('base')) . ' ' . h((string)($cap['base'] ?? '')) . '</div>'
               . '<div style="font-size:30px;line-height:1.1">⬇</div><div style="font-size:18px">' . h(t('A LA WEB')) . '</div><div style="font-size:28px;font-weight:900;line-height:1.2">' . $host . '</div><div class="mut">' . h(t('base')) . ' ' . h((string)cfg('base')) . ($ara !== '' ? ' · ' . h(t('ara hi ha')) . ' ' . h($ara) : '') . '</div></div>'
               . '<p><b>⚠ ' . h(t('S\'esborra d\'aquesta web tot el que està marcat i queda el de la còpia.')) . '</b> ' . h(t('La web d\'on surt la còpia no es toca. Els terminals es queden els d\'aquesta web.')) . '</p>'
               . '<p class="mut">' . h(t('Si vols guardar abans el que hi ha ara en aquesta web:')) . ' <a href="copia.php" target="_blank" style="color:#000">' . h(t('guardar-ho en un fitxer')) . '</a></p>';
        else echo '<p style="margin-top:0">' . h(t('Web')) . ': <b style="font-size:22px">' . $host . '</b></p>'
               . '<p><b>⚠ ' . h(t('Del que està marcat, tot el que s\'ha fet després d\'aquesta data es perdrà')) . '</b> ' . h(t('(vendes, albarans, apunts...). Abans, fes una còpia de com està ara:')) . ' <a href="copia.php" target="_blank" style="color:#000;font-weight:700">💾 ' . h(t('Fer còpia ara')) . '</a></p>';
        echo '<label class="c"><span>' . h(t($altra ? 'Escriu COPIAR per confirmar' : 'Escriu RESTAURAR per confirmar')) . '</span><input id="resConf" autocomplete="off" autocapitalize="characters" style="width:14ch;font-size:20px"></label>'
           . '<p><button type="button" id="resFer" style="color:#000;font-size:20px;font-weight:800;padding:12px 24px;background:#ffd2cc;border:2px solid #c62828;border-radius:10px">' . ($altra ? '⧉ ' . h(t('Copiar aquesta empresa a')) . ' ' . $host : '↺ ' . h(t('Restaurar aquesta còpia'))) . '</button></p></div>'
           . res_quadre(res_grups($res['taules'], ['actius' => 1] + ($altra ? ['terminal' => 1] : []))) . '</div>';
    }
}
echo '</div>';
// la barra surt també si es torna a obrir la pantalla amb la feina a mig fer
$tx = []; foreach (['tria' => 'Tria primer el fitxer de la còpia.', 'puja' => 'Pujant el fitxer... no tanquis aquesta pantalla.', 'mira' => 'Mirant què porta la còpia...', 'files' => 'files', 'taula' => 'taula', 'fent' => 'Restaurant...',
    'pots' => 'Es fa al servidor: si es talla la connexió, continua.', 'lent' => 'Fa una estona que no avança. Espera una mica més.', 'acabant' => 'Acabant de guardar-ho tot...', 'fet' => 'Còpia restaurada. L\'empresa torna a estar com el', 'taules' => 'taules',
    'menu' => 'Tornar al menú', 'rep' => 'Files repetides a la còpia que s\'han posat una sola vegada', 'talla' => 'Sense connexió amb el servidor: ho torno a provar...', 'no' => 'No s\'ha pogut pujar el fitxer.', 'conf' => 'Per restaurar, escriu RESTAURAR a la casella.', 'cap' => 'Torna a obrir aquesta pantalla.'] as $k => $v) $tx[$k] = t($v);
if ($altra) $tx = ['fent' => t('Copiant de') . ' ' . $deQui . ' → ' . $aQui . ':', 'fet' => t('Empresa copiada, amb les dades del'), 'conf' => t('Per copiar-la, escriu COPIAR a la casella.')] + $tx;
$tx['part'] = t('Fet només el que has triat, amb les dades del'); $tx['res'] = t('No hi ha res marcat.');
$tx['par'] = $altra ? 'COPIAR' : 'RESTAURAR';
echo '<div id="resBar" hidden style="max-width:760px;margin:14px 0"><div style="height:38px;border:2px solid #2e9d3a;border-radius:10px;background:#fff;overflow:hidden;position:relative"><div id="resPle" style="height:100%;width:0;background:#a5dca9;transition:width .6s"></div>'
   . '<b id="resPct" role="status" style="position:absolute;inset:0;display:grid;place-items:center;font-size:22px;color:#000"></b></div></div><p id="resTxt" role="alert" style="font-size:18px;margin:8px 0 0"></p>';
?><script>(function () {
  var T = <?= json_encode($tx, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>, K = 'f360rs', TROS = 8388608, $ = function (i) { return document.getElementById(i); }, jo = '', que = '', cap = 0, rel = 0, pujant = false;
  var nf = function (n) { return Number(n).toLocaleString('es-ES'); };
  var desa = function (v) { try { v ? sessionStorage.setItem(K, v) : sessionStorage.removeItem(K); } catch (e) {} };
  function pinta(p, txt) { $('resBar').hidden = false; $('resPle').style.width = (p || 0) + '%'; $('resPct').textContent = p === null ? '…' : p + ' %'; $('resTxt').textContent = txt; }
  function bots(v) { document.querySelectorAll('#resTria input, #resTria button').forEach(function (i) { i.disabled = v; }); ['resPuja', 'resFer', 'resFit', 'resConf'].forEach(function (i) { if ($(i)) $(i).disabled = v; }); }
  function falla(txt) { clearInterval(rel); rel = 0; pujant = false; desa(''); bots(false); $('resBar').hidden = true; $('resTxt').textContent = '✖ ' + txt; }
  function envia(d) { var f = new FormData(), k; f.append('csrf', document.querySelector('#fitxa [name=csrf]').value); for (k in d) f.append(k, d[k]); return fetch('restaurar.php', { method: 'POST', body: f, credentials: 'same-origin' }); }
  function mira() {
    fetch('restaurar.php?estat=' + jo, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (e) {
      if (!rel || (que && e.que && e.que !== que)) return;   // encara hi ha apuntat el pas d'abans
      if (e.cap) { if (++cap > 20) falla(T.cap); return; }
      cap = 0;
      if (e.err) { falla(e.err); return; }
      if (e.que === 'mira') { if (e.fi) { clearInterval(rel); rel = 0; desa(''); location.href = 'restaurar.php'; return; } pinta(null, '⏳ ' + T.mira + ' ' + nf(e.f) + ' ' + T.files + (e.fa > 120 ? ' ⚠ ' + T.lent : '')); return; }
      if (e.fi) {
        clearInterval(rel); rel = 0; desa(''); $('resCos').hidden = true; pinta(100, '✔ ' + (e.part ? T.part : T.fet) + ' ' + e.data + ': ' + nf(e.nt) + ' ' + T.taules + ', ' + nf(e.f) + ' ' + T.files + '. ' + (e.rep ? T.rep + ' (' + e.rep + '). ' : ''));
        var l = document.createElement('a'); l.href = 'inici.php'; l.className = 'bt'; l.style.color = '#000'; l.textContent = T.menu; $('resTxt').appendChild(l); return;
      }
      pinta(Math.min(99, Math.floor(e.f * 100 / e.tot)), '⏳ ' + (e.f >= e.tot ? T.acabant : T.fent + ' ' + nf(e.f) + ' / ' + nf(e.tot) + ' ' + T.files + (e.t ? ' · ' + T.taula + ' ' + e.t : '') + '.') + ' ' + (e.fa > 300 ? '⚠ ' + T.lent : T.pots));
    }).catch(function () { if (rel) $('resTxt').textContent = T.talla; });
  }
  function segueix(txt) { cap = 0; bots(true); pinta(null, '⏳ ' + txt); clearInterval(rel); rel = setInterval(mira, 1000); }
  function feina(d, txt) {   // la resposta només importa si diu que no ha començat; si el servidor web talla l'espera, la feina continua
    desa(jo); que = d.a; segueix(txt); d.jo = jo;
    envia(d).then(function (r) { return r.status >= 400 && r.status < 500 ? r.json() : null; }).then(function (j) { if (j && j.error && rel) falla(j.error); }).catch(function () {});
  }
  if ($('resPuja')) $('resPuja').addEventListener('click', function () {
    var f = $('resFit').files[0]; if (!f || pujant) { if (!f) $('resTxt').textContent = T.tria; return; }
    pujant = true; bots(true); $('resTxt').textContent = ''; jo = Array.from(crypto.getRandomValues(new Uint8Array(16)), function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
    var off = 0, cops = 0;
    (function tros() {
      pinta(Math.floor(off * 100 / f.size), '⏳ ' + T.puja + ' ' + nf(Math.round(off / 1048576)) + ' / ' + nf(Math.round(f.size / 1048576)) + ' MB');
      var b = f.slice(off, off + TROS);
      envia({ a: 'tros', jo: jo, off: off, nom: f.name, tros: b }).then(function (r) { return r.json(); }).then(function (j) {
        if (!j || !j.ok) { falla((j && j.error) || T.no); return; }
        off += b.size; cops = 0; if (off < f.size) { tros(); return; }
        pujant = false; feina({ a: 'mira' }, T.mira);
      }).catch(function () { if (++cops > 5) { falla(T.no); return; } $('resTxt').textContent = T.talla; setTimeout(tros, 2000 * cops); });
    })();
  });
  window.addEventListener('beforeunload', function (e) { if (pujant) { e.preventDefault(); e.returnValue = ''; } });
  if ($('resFer')) $('resFer').addEventListener('click', function () {
    if (rel) return; if ($('resConf').value.trim().toUpperCase() !== T.par) { $('resTxt').textContent = T.conf; $('resConf').focus(); return; }
    var tau = Array.from(document.querySelectorAll('#resTria [data-t]:checked'), function (c) { return c.dataset.t; }); if (!tau.length) { $('resTxt').textContent = T.res; return; }
    jo = <?= json_encode($jo) ?>; feina({ a: 'fer', conf: 'RESTAURAR', tau: tau.join(',') }, T.fent);
  });
  // 2.854: Intro a la casella fa el mateix que el botó (l'usuari: «he puesto copiar y no hace nada»)
  if ($('resConf')) $('resConf').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); if (!e.repeat) $('resFer').click(); } });
  if ($('resTria')) {
    var grup = function (g) { var c = Array.from(g.querySelectorAll('[data-t]')), n = c.filter(function (x) { return x.checked; }).length, m = g.querySelector('[data-tots]'); m.checked = n === c.length; m.indeterminate = n > 0 && n < c.length; };
    $('resTria').addEventListener('change', function (e) {
      var g = e.target.closest('[data-grup]'); if (!g) return;
      if (e.target.hasAttribute('data-tots')) g.querySelectorAll('[data-t]').forEach(function (x) { x.checked = e.target.checked; });
      grup(g);
    });
    var tots = function (v) { document.querySelectorAll('#resTria [data-t]').forEach(function (x) { x.checked = v; }); document.querySelectorAll('#resTria [data-grup]').forEach(grup); };
    $('resTot').addEventListener('click', function () { tots(true); }); $('resCap').addEventListener('click', function () { tots(false); });
  }
  document.getElementById('fitxa').addEventListener('submit', function (e) { if (!document.querySelector('[name=clau_mestra]')) e.preventDefault(); });
  var v = ''; try { v = sessionStorage.getItem(K) || ''; } catch (e) {} if (/^[a-f0-9]{32}$/.test(v)) { jo = v; segueix(T.pots); }
})();</script><?php
echo '</form>';
finestra_fi(); foot();
