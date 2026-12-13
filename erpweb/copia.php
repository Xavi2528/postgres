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

if ($ok && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['fer'])) {
    csrf_check();
    $base = (string)cfg('base'); $ini = microtime(true);
    $tmp = tempnam(sys_get_temp_dir(), 'f360c'); $gz = gzopen($tmp, 'wb6');
    if (!$gz) { http_response_code(500); echo h(t('No s\'ha pogut crear el fitxer de la còpia.')); exit; }
    $lin = fn(array $a) => gzwrite($gz, json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
    $lin(['f360copia' => 1, 'versio' => ERP_VERSION, 'motor' => motor_bd(), 'base' => $base, 'empresa' => empresa_actual(), 'data' => date('Y-m-d H:i:s')]);
    $nT = 0; $nF = 0; $errs = [];
    $taules = q("SELECT table_name t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name");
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
            for ($off = 0; ; $off += 2000) {
                $files = q("SELECT * FROM `$t`$ord LIMIT 2000 OFFSET $off");
                foreach ($files as $f) { $lin(['r' => array_map('cop_val', array_values($f))]); $nF++; }
                if (count($files) < 2000) break;
                unset($files);
            }
            $nT++;
        } catch (Throwable $e) { $errs[] = $t; error_log('erpweb copia ' . $t . ': ' . $e->getMessage()); $lin(['err' => $t]); }
    }
    $lin(['fi' => 1, 'taules' => $nT, 'files' => $nF, 'errors' => $errs]);
    gzclose($gz);
    $mida = filesize($tmp);
    registre('copia_seguretat', 'còpia de la base ' . $base . ': ' . $nT . ' taules, ' . $nF . ' files, ' . round($mida / 1048576, 1) . ' MB, ' . round(microtime(true) - $ini) . ' s' . ($errs ? ' · sense: ' . implode(',', $errs) : ''));
    $nom = 'copia_fleca360_' . preg_replace('/\W/', '', $base) . '_' . date('Y-m-d_H-i') . '.f360.gz';
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/gzip'); header('Content-Disposition: attachment; filename="' . $nom . '"'); header('Content-Length: ' . $mida);
    readfile($tmp); @unlink($tmp); exit;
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
    echo '<p><button type="submit" name="fer" value="1" id="copFer" style="color:#000;font-size:20px;font-weight:800;padding:12px 24px;background:#c8efc9;border:2px solid #2e9d3a;border-radius:10px">💾 ' . h(t('Fer còpia ara')) . '</button></p>'
       . '<p id="copEsp" class="mut" hidden style="font-size:18px">⏳ ' . h(t('Fent la còpia... pot trigar uns minuts. Quan acabi, el fitxer es baixa sol (carpeta Descàrregues).')) . '</p>'
       . '<script>document.getElementById("fitxa").addEventListener("submit", function () { document.getElementById("copEsp").hidden = false; setTimeout(function () { document.getElementById("copFer").disabled = true; }, 50); setTimeout(function () { document.getElementById("copFer").disabled = false; }, 60000); });</script>';
}
echo '<p class="mut">⚠ ' . h(t('El fitxer té totes les dades de l\'empresa: guarda\'l en un lloc segur (un disc o un llapis USB) i no l\'enviïs a ningú.')) . '</p></form>';
finestra_fi(); foot();
