<?php
// 2.733 (13/12/2026, l'usuari: «¿podríamos hacer una copia de la empresa en algún sitio? sin pasar por Plesk» → «con hacer la copia ahora,
// después ya la automatizaremos»): Empresa › Còpia de Seguretat › «Fer còpia ara». Amb la llave maestra, baixa TOTA la base de l'empresa
// (totes les taules, estructura i dades) en un fitxer comprimit. Va igual amb MariaDB i PostgreSQL: l'estructura es treu d'information_schema
// (no de SHOW CREATE TABLE) i les dades a trossos (LIMIT/OFFSET), escrites directament a un fitxer temporal comprimit (poca memòria).
// Format (JSON, una línia per element): {"f360copia":1,...} · {"t":taula,"cols":[...],"pk":[...]} · {"r":[valors]} ... · {"fi":1}
// Valors binaris: {"b64": ...}. Les còpies tenen dades de l'empresa: MAI a GitHub.
require __DIR__ . '/inc/app.php';
require_login();
@set_time_limit(900); @ini_set('memory_limit', '512M');

$ok = (int)($_SESSION['copia_ok'] ?? 0) > time() - 1800;   // la llave maestra val 30 minuts
$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['clau_mestra'])) {
    csrf_check();
    if (freno_bloqueado('mestra')) $err = t('Massa intents. Torna-ho a provar d\'aquí a 15 minuts.');
    elseif (es_maestra((string)$_POST['clau_mestra'])) { freno_ok('mestra'); $_SESSION['copia_ok'] = time(); $ok = true; }
    else { freno_fallo('mestra'); $err = t('La llave maestra no és correcta.'); registre('copia_seguretat', 'llave incorrecta'); }
}

function cop_val($v) { if ($v === null || is_int($v) || is_float($v) || is_bool($v)) return $v; $v = (string)$v; return mb_check_encoding($v, 'UTF-8') ? $v : ['b64' => base64_encode($v)]; }

// 16/12/2026 (l'usuari: la pantalla acabava amb «Gateway Timeout» i sense fitxer; «podría haber un indicador para ver un tanto por ciento, porque ahora parece que esté parada»): la còpia es fa al servidor
// (encara que es talli la connexió) i apunta per on va en un fitxer; la pantalla ho pregunta cada segon (?estat=) i, quan acaba, la baixa (?baixa=).
// $jo = número a l'atzar de cada còpia, fet pel navegador.
function cop_fit(string $jo, string $ext): string { return sys_get_temp_dir() . '/f360cp_' . $jo . '.' . $ext; }
function cop_jo($v): string { return is_string($v) && preg_match('/^[a-f0-9]{32}$/D', $v) ? $v : ''; }
if (isset($_GET['estat'])) {
    $jo = cop_jo($_GET['estat']); $e = $jo !== '' && is_file(cop_fit($jo, 'json')) ? json_decode((string)@file_get_contents(cop_fit($jo, 'json')), true) : null;
    if (is_array($e)) $e['fa'] = time() - (int)($e['ara'] ?? 0);
    json_out($e ?: ['cap' => 1]);
}
if (isset($_GET['baixa'])) {
    $jo = cop_jo($_GET['baixa']); $e = $jo !== '' && is_file(cop_fit($jo, 'json')) ? json_decode((string)@file_get_contents(cop_fit($jo, 'json')), true) : null;
    $fit = $jo !== '' ? cop_fit($jo, 'gz') : '';
    if (empty($e['fi']) || !is_file($fit)) { http_response_code(404); exit(h(t('Aquesta còpia ja no és al servidor: torna-la a fer.'))); }
    session_write_close(); ignore_user_abort(true); while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/gzip'); header('Content-Disposition: attachment; filename="' . $e['nom'] . '"'); header('Content-Length: ' . filesize($fit)); header('Cache-Control: no-store');
    readfile($fit);
    if (connection_status() === CONNECTION_NORMAL) { @unlink($fit); @unlink(cop_fit($jo, 'json')); }   // baixada sencera: fora del servidor
    exit;
}

if ($ok && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['fer'])) {
    csrf_check();
    $jo = cop_jo($_POST['jo'] ?? ''); if ($jo === '' || is_file(cop_fit($jo, 'json'))) json_out(['error' => t('Torna a obrir aquesta pantalla.')], 400);
    session_write_close(); ignore_user_abort(true);   // sense tancar la sessió, les altres pantalles d'aquest usuari s'esperarien fins al final
    foreach (array_merge(glob(sys_get_temp_dir() . '/f360cp_*') ?: [], glob(sys_get_temp_dir() . '/f360c??????') ?: []) as $v) if ((int)@filemtime($v) < time() - 6 * 3600) @unlink($v);   // còpies velles que ningú no va baixar
    $base = (string)cfg('base'); $ini = microtime(true);
    $est = ['f' => 0, 'tot' => 0, 't' => '', 'fi' => 0, 'err' => '']; $ult = 0.0;
    $diu = function (array $c, bool $ja = false) use (&$est, &$ult, $jo): void {
        $est = $c + $est; if (!$ja && microtime(true) - $ult < 0.5) return;
        $ult = microtime(true); $f = cop_fit($jo, 'json');
        if (@file_put_contents($f . '.nou', json_encode(['ara' => time()] + $est, JSON_UNESCAPED_UNICODE)) !== false) @rename($f . '.nou', $f);
    };
    register_shutdown_function(function () use (&$est, $diu, $jo): void { if (empty($est['fi']) && $est['err'] === '') { $diu(['err' => t('La còpia s\'ha aturat al servidor.')], true); @unlink(cop_fit($jo, 'gz')); } });
    $diu([], true);
    $tmp = cop_fit($jo, 'gz'); $gz = gzopen($tmp, 'wb6');
    if (!$gz) { $diu(['err' => t('No s\'ha pogut crear el fitxer de la còpia.')], true); json_out(['error' => 1], 500); }
    @chmod($tmp, 0600);
    $lin = fn(array $a) => gzwrite($gz, json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
    $lin(['f360copia' => 1, 'versio' => ERP_VERSION, 'motor' => motor_bd(), 'base' => $base, 'empresa' => empresa_actual(), 'data' => date('Y-m-d H:i:s')]);
    // 2.790.1 (16/12/2026): tota la còpia del MATEIX INSTANT. Abans cada taula es llegia quan tocava: amb les botigues venent hi havia línies de tiquets (t21lin)
    // sense la capçalera (t21cab) i, restaurada, la Caixa no podia cobrar (1062). Cada lectura va dins d'un SAVEPOINT que es desfà: així no queda cap taula
    // bloquejada per a les caixes mentre dura. Si no es pot obrir, la còpia es fa com abans.
    $pdo = db(); $pgC = motor_bd() === 'pgsql'; $dir = fn(string $x) => $pgC ? $pdo->directe($x) : $pdo->exec($x); $foto = false;
    try {
        if ($pgC) { $pdo->beginTransaction(); $dir('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY'); }
        else { $dir('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ'); $dir('START TRANSACTION WITH CONSISTENT SNAPSHOT'); }
        $foto = true;
    } catch (Throwable $e) { error_log('erpweb copia instant: ' . $e->getMessage()); try { if ($pdo->inTransaction()) $pdo->rollBack(); } catch (Throwable $x) {} }
    $lleg = function (string $x, array $p = []) use (&$foto, $dir): array {
        if (!$foto) return q($x, $p);
        $dir('SAVEPOINT cop');
        try { return q($x, $p); } finally { $dir('ROLLBACK TO SAVEPOINT cop'); $dir('RELEASE SAVEPOINT cop'); }
    };
    $nT = 0; $nF = 0; $errs = [];
    $taules = q("SELECT table_name t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name");
    $tot = 0; foreach ($taules as $r) { if (!preg_match('/^\w+$/', (string)$r['t'])) continue; try { $tot += (int)($lleg('SELECT COUNT(*) n FROM `' . $r['t'] . '`')[0]['n'] ?? 0); } catch (Throwable $e) {} $diu([]); }
    $diu(['tot' => max(1, $tot)], true);
    foreach ($taules as $r) {
        $t = (string)$r['t']; if (!preg_match('/^\w+$/', $t)) continue;
        try {
            $cols = q("SELECT column_name c, data_type ty, is_nullable nul, character_maximum_length ln, numeric_precision np, numeric_scale ns FROM information_schema.columns
                       WHERE table_schema = DATABASE() AND table_name = ? ORDER BY ordinal_position", [$t]);
            $pk = [];
            try { foreach (q("SELECT k.column_name c FROM information_schema.table_constraints tc JOIN information_schema.key_column_usage k
                              ON k.constraint_name = tc.constraint_name AND k.table_schema = tc.table_schema AND k.table_name = tc.table_name
                              WHERE tc.table_schema = DATABASE() AND tc.table_name = ? AND tc.constraint_type = 'PRIMARY KEY' ORDER BY k.ordinal_position", [$t]) as $k) $pk[] = (string)$k['c']; } catch (Throwable $e) {}
            $lin(['t' => $t, 'cols' => array_map(fn($c) => ['n' => (string)$c['c'], 'ty' => (string)$c['ty'], 'nul' => strtoupper((string)$c['nul']) === 'YES', 'ln' => $c['ln'] === null ? null : (int)$c['ln'], 'np' => $c['np'] === null ? null : (int)$c['np'], 'ns' => $c['ns'] === null ? null : (int)$c['ns']], $cols), 'pk' => $pk]);
            $ord = $pk ? ' ORDER BY ' . implode(', ', array_map(fn($c) => '`' . $c . '`', $pk)) : '';
            $pas = array_filter($cols, fn($c) => str_contains(strtolower((string)$c['ty']), 'blob') || strtolower((string)$c['ty']) === 'bytea') ? 20 : 10000;   // documents i fotos: de 20 en 20 (memòria); la resta, trossos grans (menys salts)
            // 16/12/2026: amb clau, cada tros comença DESPRÉS de l'última fila del tros d'abans (no per OFFSET): si mentre es fa la còpia entren o s'esborren tiquets,
            // amb OFFSET la llista es movia i una fila sortia dues vegades (la còpia no es podia restaurar) o se'n saltava una. Sense clau, per l'ordre del disc.
            $claus = $pk && !array_diff($pk, array_map(fn($c) => (string)$c['c'], $cols)) ? $pk : []; $des = null;
            if (!$claus && motor_bd() === 'pgsql') $ord = ' ORDER BY ctid';
            $mes = ' WHERE (' . implode(', ', array_map(fn($c) => '`' . $c . '`', $claus)) . ') > (' . implode(', ', array_fill(0, max(1, count($claus)), '?')) . ')';
            for ($off = 0; ; $off += $pas) {
                $files = $claus ? $lleg("SELECT * FROM `$t`" . ($des ? $mes : '') . "$ord LIMIT $pas", $des ?? []) : $lleg("SELECT * FROM `$t`$ord LIMIT $pas OFFSET $off");
                if ($claus && $files) { $f = end($files); $des = array_map(fn($c) => $f[$c], $claus); }
                foreach ($files as $f) { $lin(['r' => array_map('cop_val', array_values($f))]); $nF++; }
                $diu(['f' => $nF, 't' => $t]);
                if (count($files) < $pas) break;
                unset($files);
            }
            $nT++;
        } catch (Throwable $e) { $errs[] = $t; error_log('erpweb copia ' . $t . ': ' . $e->getMessage()); $lin(['err' => $t]); }
    }
    if ($foto) { try { $dir('ROLLBACK'); } catch (Throwable $e) {} $foto = false; }   // només s'ha llegit; després, el registre ja es desa normal
    $lin(['fi' => 1, 'taules' => $nT, 'files' => $nF, 'errors' => $errs]);
    if (!gzclose($gz)) { $diu(['err' => t('No s\'ha pogut escriure el fitxer de la còpia (disc ple?).')], true); @unlink($tmp); json_out(['error' => 1], 500); }
    clearstatcache(); $mida = filesize($tmp);
    registre('copia_seguretat', 'còpia de la base ' . $base . ': ' . $nT . ' taules, ' . $nF . ' files, ' . round($mida / 1048576, 1) . ' MB, ' . round(microtime(true) - $ini) . ' s' . ($errs ? ' · sense: ' . implode(',', $errs) : ''));
    // 2.853 (20/12/2026, l'usuari: «los nombres de archivos también tendrían de ser con el nombre de la empresa, me ha hecho copia fleca360 GIR001»): empresa + web
    $net = fn(string $x) => trim((string)preg_replace('/[^A-Za-z0-9.]+/', '-', strtr($x, ['à' => 'a', 'á' => 'a', 'è' => 'e', 'é' => 'e', 'í' => 'i', 'ï' => 'i', 'ò' => 'o', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n', 'À' => 'A', 'Á' => 'A', 'È' => 'E', 'É' => 'E', 'Í' => 'I', 'Ï' => 'I', 'Ò' => 'O', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ç' => 'C', 'Ñ' => 'N'])), '-.');
    $nomE = ''; try { $nomE = substr($net((string)(ficha_empresa()['em_nom'] ?? '')), 0, 40); } catch (Throwable $e) { error_log('erpweb copia nom: ' . $e->getMessage()); }
    $nom = 'copia_' . (web_proves() ? 'PRUEBAS_' : '') . ($nomE !== '' ? $nomE : $net($base)) . '_' . $net(domini_web()) . '_' . date('Y-m-d_H-i') . '.f360.gz';
    $diu(['fi' => 1, 'f' => $nF, 'nom' => $nom, 'mb' => round($mida / 1048576, 1), 'sense' => $errs], true);
    json_out(['ok' => 1]);
}

head('Còpia de seguretat');
finestra('Còpia de seguretat de l\'empresa', 'pdf', [['sortir', 'Sortir', 'href:inici.php']], $err ? '<span class="err" role="alert">' . h($err) . '</span>' : '');
$nT = 0; $mb = 0;
try { $nT = (int)(q1("SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'")['n'] ?? 0); } catch (Throwable $e) {}
if (motor_bd() === 'mysql') { try { $mb = (float)(q1('SELECT SUM(data_length) b FROM information_schema.tables WHERE table_schema = DATABASE()')['b'] ?? 0) / 1048576; } catch (Throwable $e) {} }
echo '<form method="post" id="fitxa" class="fitxa" data-no-pregunta><input type="hidden" name="csrf" value="' . h(csrf()) . '">';
echo '<p style="font-size:18px">' . h(t('Fa una còpia de TOTA l\'empresa (articles, clients, proveïdors, vendes, Caixes, comptabilitat, treballadors...) en un sol fitxer i el baixa a aquest ordinador.')) . '</p>';
echo '<p class="mut">' . h(t('Taules')) . ': ' . $nT . ($mb ? ' · ' . h(t('mida aproximada')) . ': ' . number_format($mb, 0, ',', '.') . ' MB (' . h(t('el fitxer surt més petit, comprimit')) . ')' : '') . '</p>';
if (!$ok) {
    echo '<label class="c"><span>' . h(t('Llave maestra')) . '</span><input type="text" class="pwd" name="clau_mestra" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore autofocus style="width:20ch"></label>'
       . '<p><button type="submit" style="color:#000;font-size:18px">' . h(t('Entrar')) . '</button></p>';
} else {
    echo '<p><button type="button" id="copFer" style="color:#000;font-size:20px;font-weight:800;padding:12px 24px;background:#c8efc9;border:2px solid #2e9d3a;border-radius:10px">💾 ' . h(t('Fer còpia ara')) . '</button></p>';
}
// la barra surt també si es torna a obrir la pantalla amb la còpia a mig fer
$tx = []; foreach (['compta' => 'Comptant el que s\'ha de copiar...', 'fent' => 'Fent la còpia...', 'files' => 'files', 'taula' => 'taula', 'pots' => 'Pots continuar treballant en una altra pantalla: la còpia es fa al servidor.',
    'fet' => 'Còpia feta. El fitxer es baixa a la carpeta Descàrregues.', 'lent' => 'Fa una estona que no avança. Espera una mica més abans de tornar-la a fer.', 'err' => 'La còpia no s\'ha fet.', 'sense' => 'Taules que no han entrat a la còpia', 'talla' => 'Sense connexió amb el servidor: ho torno a provar...'] as $k => $v) $tx[$k] = t($v);
echo '<div id="copBar" hidden style="max-width:760px;margin:14px 0"><div style="height:38px;border:2px solid #2e9d3a;border-radius:10px;background:#fff;overflow:hidden;position:relative"><div id="copPle" style="height:100%;width:0;background:#a5dca9;transition:width .6s"></div>'
   . '<b id="copPct" role="status" style="position:absolute;inset:0;display:grid;place-items:center;font-size:22px;color:#000"></b></div><p id="copTxt" style="font-size:18px;margin:8px 0 0"></p></div>';
?><script>(function () {
  var T = <?= json_encode($tx, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>, K = 'f360cp', $ = function (i) { return document.getElementById(i); }, b = $('copFer'), jo = '', cap = 0, rel = 0;
  var nf = function (n) { return Number(n).toLocaleString('es-ES'); };
  var desa = function (v) { try { v ? sessionStorage.setItem(K, v) : sessionStorage.removeItem(K); } catch (e) {} };
  function pinta(p, txt) { $('copBar').hidden = false; $('copPle').style.width = (p || 0) + '%'; $('copPct').textContent = p === null ? '…' : p + ' %'; $('copTxt').textContent = txt; }
  function acaba(txt, p) { clearInterval(rel); rel = 0; desa(''); if (b) b.disabled = false; pinta(p, txt); }
  function mira() {
    fetch('copia.php?estat=' + jo, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (e) {
      if (!rel) return;
      if (e.cap) { if (++cap > 20) acaba('✖ ' + T.err, 0); return; }
      cap = 0;
      if (e.err) { acaba('✖ ' + T.err + ' ' + e.err, 0); return; }
      if (e.fi) { var d = jo; acaba('✔ ' + T.fet + ' (' + String(e.mb).replace('.', ',') + ' MB)' + (e.sense && e.sense.length ? ' ⚠ ' + T.sense + ': ' + e.sense.join(', ') : ''), 100); location.href = 'copia.php?baixa=' + d; return; }
      if (!e.tot) { pinta(null, '⏳ ' + T.compta); return; }
      pinta(Math.min(99, Math.floor(e.f * 100 / e.tot)), '⏳ ' + T.fent + ' ' + nf(e.f) + ' / ' + nf(e.tot) + ' ' + T.files + (e.t ? ' · ' + T.taula + ' ' + e.t : '') + '. ' + (e.fa > 120 ? '⚠ ' + T.lent : T.pots));
    }).catch(function () { if (rel) $('copTxt').textContent = T.talla; });
  }
  function segueix() { cap = 0; if (b) b.disabled = true; pinta(null, '⏳ ' + T.compta); clearInterval(rel); rel = setInterval(mira, 1000); }
  if (b) b.addEventListener('click', function () {
    jo = Array.from(crypto.getRandomValues(new Uint8Array(16)), function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''); desa(jo); segueix();
    var d = new FormData(); d.append('csrf', document.querySelector('#fitxa [name=csrf]').value); d.append('fer', '1'); d.append('jo', jo);
    fetch('copia.php', { method: 'POST', body: d, credentials: 'same-origin' }).catch(function () {});   // la resposta no importa: si el servidor web talla l'espera, la còpia continua
  });
  var v = ''; try { v = sessionStorage.getItem(K) || ''; } catch (e) {} if (/^[a-f0-9]{32}$/.test(v)) { jo = v; segueix(); }
})();</script><?php
echo '<p class="mut">⚠ ' . h(t('El fitxer té totes les dades de l\'empresa: guarda\'l en un lloc segur (un disc o un llapis USB) i no l\'enviïs a ningú.')) . '</p></form>';
finestra_fi(); foot();
