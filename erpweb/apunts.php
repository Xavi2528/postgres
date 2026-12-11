<?php
// Entrada d'Apunts (com FACWIN): número d'apunt, tipus, data, predefinit i línies (subcompta, concepte, deure, haver,
// contrapartida, centre, doc, projecte, departament, secció, IVA, recàrrec, registre i base). Taula diario (lin_clave = 'A' + número).
//   Número + Enter: obre l'apunt (si no existeix, pregunta si es dona d'alta) · "*" + Enter: apunt nou amb predefinit.
//   Esc: pregunta si és correcte, desa i passa a un apunt nou. L'apunt ha de quadrar (deure = haver).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/comptabilitat.php';
require_login();
$any = any_actual();
$n = (int)($_GET['n'] ?? 0); $nou = isset($_GET['nou']) || !$n; $pred = isset($_GET['pred']);
// 1.65 (l'usuari): SÈRIE A / B dels apunts (com FACWIN, que la canviava amb F5; a la web F9). lin_clave = sèrie + número, numeració
// i saldos de cada sèrie a part. Només amb el permís de veure sèries; sense, sempre la A.
// 1.66 (l'usuari): en sortir de la pantalla i tornar-hi a entrar, sempre la A: la sèrie només va a l'adreça (?s=B) mentre s'hi treballa.
$ser = (veu_serie() && strtoupper((string)($_GET['s'] ?? 'A')) === 'B') ? 'B' : 'A';
$msg = ''; $err = '';
$NUM = fn($v) => (float)str_replace(',', '.', trim((string)$v));

// ---- 2.512 (l'usuari, foto de FACWIN «Anul·lar Apunt», BorraApunt.pas): la paperera sense cap apunt obert esborra per tipus i per número
//      (els dos números) o, si no n'hi ha, per data; opcionalment només els que tenen alguna línia entre dues subcomptes. S'esborra l'apunt SENCER.
//      util=compta: quants n'hi ha (no toca res) · util=esborrar_rang: els esborra (contrasenya de l'operador a csrf_check).
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && in_array($_POST['util'] ?? '', ['compta', 'esborrar_rang'], true)) {
    csrf_check();
    try {
        $P = fn($c) => trim((string)($_POST[$c] ?? ''));
        $w = '`any` = ? AND lin_ser = ? AND lin_tip = ?'; $p = [$any, $ser, (int)$P('tip')];
        $n1 = $P('n1'); $n2 = $P('n2'); if ($n1 === '') $n1 = $n2; if ($n2 === '') $n2 = $n1;
        if ($n1 !== '') {
            if (!ctype_digit($n1) || !ctype_digit($n2)) throw new RuntimeException(t('El número d\'apunt no és correcte.'));
            $w .= ' AND lin_doc BETWEEN ? AND ?'; array_push($p, (int)$n1, (int)$n2); $txt = "apunts $n1-$n2";
        } else {
            $f1 = $P('f1'); $f2 = $P('f2');
            foreach ([$f1, $f2] as $f) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) throw new RuntimeException(t('Posa els números d\'apunt o les dues dates.'));
            $w .= ' AND lin_fec BETWEEN ? AND ?'; array_push($p, $f1, $f2); $txt = "dates $f1 a $f2";
        }
        $c1 = $P('c1'); $c2 = $P('c2'); if ($c1 === '') $c1 = $c2; if ($c2 === '') $c2 = $c1;
        if ($c1 !== '') { $w .= ' AND lin_cta BETWEEN ? AND ?'; array_push($p, $c1, $c2); $txt .= " · subcomptes $c1-$c2"; }
        $rec = cont_apunts_recollida($any);
        $fer = $_POST['util'] === 'esborrar_rang';
        if ($fer) db()->beginTransaction();
        $tots = array_map('strval', array_column(q("SELECT lin_clave, MIN(lin_doc) d FROM diario WHERE $w GROUP BY lin_clave ORDER BY d" . ($fer ? ' FOR UPDATE' : ''), $p), 'lin_clave'));
        $claus = array_values(array_filter($tots, fn($k) => !isset($rec[$k])));
        if (!$fer) json_out(['ok' => true, 'n' => count($claus), 'rec' => count($tots) - count($claus), 'pri' => $claus[0] ?? '', 'dar' => $claus ? end($claus) : '']);
        if (count($claus) !== (int)$P('esperats')) throw new RuntimeException(t('Els apunts han canviat mentrestant: no s\'ha esborrat res. Torna-ho a provar.'));
        cont_esborrar_apunts($any, $claus);
        db()->commit();
        registre('apunts_esborrats', count($claus) . " · sèrie $ser · exercici $any · tipus " . (int)$P('tip') . " · $txt · " . implode(' ', $claus));
        json_out(['ok' => true, 'n' => count($claus)]);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb apunts rang: ' . $e->getMessage()); json_out(['ok' => false, 'error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()]); }
}
// ---- 2.513 Copiar (com FACWIN, ApunteC.pas): un apunt, o totes les nòmines (tipus 6) d'un dia, a una data nova, amb els números següents de la sèrie.
//      La còpia no porta l'enllaç amb la factura o el venciment (lin_tras): si no, en esborrar-la es desmarcaria el document de l'original.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['util'] ?? '') === 'copiar') {
    csrf_check();
    try {
        $P = fn($c) => trim((string)($_POST[$c] ?? '')); $dst = $P('dst');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dst)) throw new RuntimeException(t('Posa la data de la còpia.'));
        $m = cont_periode_obert($any, $dst); if ($m !== '') throw new RuntimeException($m);
        db()->beginTransaction();
        if ($P('que') === 'nom') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $P('org'))) throw new RuntimeException(t('Posa la data de les nòmines.'));
            $claus = array_column(q('SELECT lin_clave, MIN(lin_doc) d FROM diario WHERE `any` = ? AND lin_ser = ? AND lin_tip = 6 AND lin_fec = ? GROUP BY lin_clave ORDER BY d', [$any, $ser, $P('org')]), 'lin_clave');
            if (!$claus) throw new RuntimeException(t('No hi ha cap apunt de nòmina aquell dia.'));
        } else {
            if (!ctype_digit($P('num'))) throw new RuntimeException(t('Posa el número de l\'apunt que vols copiar.'));
            $claus = [$ser . (int)$P('num')];
            if (!q1('SELECT 1 x FROM diario WHERE `any` = ? AND lin_clave = ? LIMIT 1', [$any, $claus[0]])) throw new RuntimeException(t('Aquest apunt no existeix.'));
        }
        $num = (int)(q1('SELECT COALESCE(MAX(lin_doc), 0) m FROM diario WHERE `any` = ? AND lin_ser = ? FOR UPDATE', [$any, $ser])['m'] ?? 0); $pri = $num + 1;
        foreach ($claus as $k) {
            $num++;
            ex('INSERT INTO diario (`any`, lin_clave, lin_num, lin_doc, lin_ser, lin_fec, lin_cta, lin_des, lin_deb, lin_hab, lin_par, lin_tip, lin_serf, lin_fra, lin_imp, lin_iva, lin_req, lin_totr, lin_totf, lin_pro, lin_dep, lin_sec, lin_gru, lin_for, lin_cen, lin_fecf)
                SELECT `any`, ?, lin_num, ?, lin_ser, ?, lin_cta, lin_des, lin_deb, lin_hab, lin_par, lin_tip, lin_serf, lin_fra, lin_imp, lin_iva, lin_req, lin_totr, lin_totf, lin_pro, lin_dep, lin_sec, ?, lin_for, lin_cen, lin_fecf
                FROM diario WHERE `any` = ? AND lin_clave = ?', [$ser . $num, $num, $dst, (int)substr($dst, 5, 2), $any, $k]);
        }
        db()->commit();
        $_SESSION['apunt_ult'] = [$any, $ser, $num];
        registre('apunts_copiats', count($claus) . " · sèrie $ser · exercici $any · " . implode(' ', $claus) . " → $ser$pri-$ser$num · $dst");
        json_out(['ok' => true, 'n' => count($claus), 'pri' => $pri, 'dar' => $num]);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb apunts copiar: ' . $e->getMessage()); json_out(['ok' => false, 'error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()]); }
}
// ---- Esborrar l'apunt ---- (2.512: com FACWIN, la factura o el venciment de l'apunt torna a quedar pendent de comptabilitzar)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['util'] ?? '') === 'esborrar') {
    csrf_check();
    try {
        $z = cont_apunts_recollida($any)[$ser . $n] ?? null;
        if ($z !== null) throw new RuntimeException(sprintf(t('Aquest apunt és de la recollida de la Z %d: desfés la recollida a Tresoreria.'), $z));
        db()->beginTransaction(); cont_esborrar_apunts($any, [$ser . $n]); db()->commit();
        registre('apunt_esborrat', "apunt $ser$n · exercici $any");
        header("Location: apunts.php?s=$ser&nou=1&esborrat=" . $n); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb apunts: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
// ---- Desar ----
elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $fec = (string)($_POST['fec'] ?? ''); control_any_doc($fec, true); $tip = (int)($_POST['tip'] ?? 1);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data.');   // d'un altre any: es pot, confirmant-ho (control_any_doc)
        $ls = []; $deb = 0.0; $hab = 0.0;
        foreach ((array)($_POST['l'] ?? []) as $l) {
            $cta = trim((string)($l['cta'] ?? '')); $d = $NUM($l['deb'] ?? 0); $h = $NUM($l['hab'] ?? 0);
            if ($cta === '' && !$d && !$h && trim((string)($l['des'] ?? '')) === '') continue;
            if ($cta === '') throw new RuntimeException('Hi ha una línia sense subcompta.');
            if (!q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $cta])) throw new RuntimeException("La subcompta $cta no existeix.");
            $deb += $d; $hab += $h; $ls[] = $l + ['_d' => $d, '_h' => $h, '_cta' => $cta];
        }
        if (!$ls) throw new RuntimeException("L'apunt no té cap línia.");
        if (round($deb - $hab, 2) != 0) throw new RuntimeException('L\'apunt no quadra: descuadre ' . number_format($deb - $hab, 2, ',', '.') . '.');
        $pdo = db(); $pdo->beginTransaction();
        if ($nou) {
            $num = (int)($_POST['num_nou'] ?? 0);
            if ($num > 0) { if (q1("SELECT 1 x FROM diario WHERE `any` = ? AND lin_clave = ? FOR UPDATE", [$any, $ser . $num])) throw new RuntimeException("Ja existeix l'apunt $num de la sèrie $ser."); }
            else $num = (int)(q1("SELECT COALESCE(MAX(lin_doc), 0) + 1 m FROM diario WHERE `any` = ? AND lin_ser = ? FOR UPDATE", [$any, $ser])['m'] ?? 1);
            $n = $num;
        }
        $k = $ser . $n;
        ex('DELETE FROM diario WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
        $i = 0;
        foreach ($ls as $l) {
            $x = json_decode((string)($l['x'] ?? ''), true) ?: [];                 // camps que no es veuen (enllaç amb factures, etc.): es conserven
            $reg = strtoupper(trim((string)($l['reg'] ?? ''))); $serf = $reg !== '' ? (preg_match('/^[A-Z]/', $reg) ? $reg[0] : null) : null; $fra = $reg !== '' ? ((int)preg_replace('/\D/', '', $reg) ?: null) : null;
            $v = fn($c) => ($t = trim((string)($l[$c] ?? ''))) === '' ? null : $t;
            ex('INSERT INTO diario (`any`, lin_clave, lin_num, lin_doc, lin_ser, lin_fec, lin_cta, lin_des, lin_deb, lin_hab, lin_par, lin_tip, lin_serf, lin_fra, lin_imp, lin_iva, lin_req,
                                    lin_totr, lin_totf, lin_pro, lin_dep, lin_sec, lin_gru, lin_for, lin_cen, lin_tras, lin_sal, lin_fecf, lin_full, lin_pc, lin_fc)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
               [$any, $k, ++$i, $n, $ser, $fec, $l['_cta'], mb_substr(trim((string)($l['des'] ?? '')), 0, 30), $l['_d'], $l['_h'], $v('par'), $tip, $serf, $fra,
                $v('imp') !== null ? $NUM($l['imp']) : null, $v('iva') !== null ? $NUM($l['iva']) : null, $v('req') !== null ? $NUM($l['req']) : null,
                $x['totr'] ?? null, $x['totf'] ?? null, $v('pro'), $v('dep'), $v('sec'), $x['gru'] ?? 1, $v('doc'), $v('cen'), $x['tras'] ?? null, $x['sal'] ?? null,
                $x['fecf'] ?? null, $x['full'] ?? null, $x['pc'] ?? null, $x['fc'] ?? null]);
        }
        $pdo->commit();
        $_SESSION['apunt_tip'] = $tip; $_SESSION['apunt_ult'] = [$any, $ser, $n];   // 2.513: la impressora proposa l'últim apunt fet
        // 2.513: des de «Modificar el Major» es torna al major en desar
        $torna = (string)($_GET['torna'] ?? ''); if (preg_match('/^modmajor\.php\?[\w=&%.-]*$/', $torna)) { header('Location: ' . $torna); exit; }
        if (!empty($_POST['sortir'])) { header('Location: inici.php'); exit; }   // 25/11/2026: «Desar» a la pregunta de Sortir
        if (!empty($_POST['seguent'])) { header("Location: apunts.php?s=$ser&nou=1&desat=" . $n); exit; }
        header("Location: apunts.php?s=$ser&n=" . $n . '&desat=' . $n); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb apunts: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['desat'])) $msg = t('Apunt desat') . ': ' . (int)$_GET['desat'] . '.';
if (isset($_GET['esborrats'])) $msg = t('Apunts esborrats') . ': ' . (int)$_GET['esborrats'] . '.';
if (isset($_GET['copiats'])) $msg = t('Apunts copiats') . ': ' . (int)$_GET['copiats'] . ' (' . (int)($_GET['cpri'] ?? 0) . ' - ' . (int)($_GET['cdar'] ?? 0) . ').';
if (isset($_GET['esborrat'])) $msg = t('Apunt esborrat') . ': ' . (int)$_GET['esborrat'] . '.';

$lin = $nou ? [] : q("SELECT * FROM diario WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", [$any, $ser . $n]);
if (!$nou && !$lin) { $err = $err ?: t('Aquest apunt no existeix.'); }
$numNou = $nou ? max(0, (int)($_GET['num'] ?? 0)) : 0;
$fec = $lin[0]['lin_fec'] ?? ($_SESSION['apunt_fec'] ?? (date('Y') == $any ? date('Y-m-d') : "$any-01-01"));
$tip = (int)($lin[0]['lin_tip'] ?? ($_SESSION['apunt_tip'] ?? 1));
$noms = []; if ($lin) foreach (q('SELECT g_cod, g_des FROM subcta WHERE `any` = ? AND g_cod IN (' . implode(',', array_fill(0, count($lin), '?')) . ')', array_merge([$any], array_column($lin, 'lin_cta'))) as $x) $noms[$x['g_cod']] = $x['g_des'];
$registre = ''; foreach ($lin as $l) if (!empty($l['lin_tras'])) { $registre = (string)substr((string)$l['lin_tras'], 2); break; }

// 2.148 (l'usuari: «als apunts pots posar un inici, final, endavant, enrere»): primer, anterior, següent i darrer apunt de la sèrie
$nav = q1("SELECT MIN(lin_doc) pri, MAX(lin_doc) dar, MAX(CASE WHEN lin_doc < ? THEN lin_doc END) ant, MIN(CASE WHEN lin_doc > ? THEN lin_doc END) seg FROM diario WHERE `any` = ? AND lin_ser = ?",
          [$nou ? 2147483647 : $n, $nou ? 2147483647 : $n, $any, $ser]) ?? [];   // PostgreSQL: el màxim d'un INT (PHP_INT_MAX no hi cap)
$navUrl = fn($x) => $x !== null && $x !== '' && (!$nou ? (int)$x !== (int)$n : true) ? 'href:apunts.php?s=' . $ser . '&n=' . (int)$x : null;
// 2.513 (l'usuari: la impressora proposa «el apunte que acabamos de hacer o el que tenemos en pantalla»): l'últim fet en aquesta sessió
$ult = ['', '']; $u = $_SESSION['apunt_ult'] ?? null;
if (is_array($u) && (int)$u[0] === $any && $u[1] === $ser && ($uf = q1('SELECT MIN(lin_fec) f FROM diario WHERE `any` = ? AND lin_clave = ?', [$any, $ser . (int)$u[2]])['f'] ?? null)) $ult = [(string)(int)$u[2], substr((string)$uf, 0, 10)];
// 2.513: conceptes (gconce) i centres de cost (gcentro, amb el seu projecte, departament i secció) per omplir-los pel número, com FACWIN
$conc = []; try { foreach (q('SELECT g_cod, g_des FROM gconce') as $x) $conc[(int)$x['g_cod']] = trim((string)$x['g_des']); } catch (Throwable $e) {}
$cens = []; try { foreach (q('SELECT g_cod, g_pro, g_dep, g_sec FROM gcentro') as $x) $cens[(int)$x['g_cod']] = [$x['g_pro'], $x['g_dep'], $x['g_sec']]; } catch (Throwable $e) {}
$torna = (string)($_GET['torna'] ?? ''); if (!preg_match('/^modmajor\.php\?[\w=&%.-]*$/', $torna)) $torna = '';
$qTorna = $torna !== '' ? '&amp;torna=' . h(rawurlencode($torna)) : '';
head("Entrada d'Apunts");
$avis = ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
finestra("Entrada d'Apunts", 'apunt', array_merge(veu_serie() ? [['txt', 'Sèrie ' . $ser . ' (F9)', 'id:bser'], '|'] : [], [   // 1.65: F9 canvia de sèrie
    ['calendari', 'Ordenar', 'id:bord'], ['euro', 'Banc', 'id:bbanc'], ['copiar', 'Copiar', 'id:bcopi'], ['mes', 'Inserir línia (Ins)', 'id:bins'], ['menys', 'Esborrar línia (F8)', 'id:bf8'], '|',
    ['imprimir', 'Imprimir', 'id:bapimp'], ['esborrar', $nou ? 'Anul·lar apunts' : "Esborrar l'apunt", $nou ? 'id:banul' : 'id:besb'], ['desar', 'Desar (Ctrl+S)', 'submit:desar'], '|',
    ['primer', 'Primer apunt', $navUrl($nav['pri'] ?? null)], ['ant', 'Apunt anterior', $navUrl($nav['ant'] ?? null)], ['seg', 'Apunt següent', $navUrl($nav['seg'] ?? null)], ['darrer', 'Darrer apunt', $navUrl($nav['dar'] ?? null)],
    ['cercar', 'Cercar apunt (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:' . ($torna !== '' ? $torna : 'inici.php')],
]), $avis);
finestra_cerca('Cercar apunt', 'api.php?f=apunts&s=' . $ser, 'apunts.php?s=' . $ser . '&n=', 'Número, subcompta o concepte...');
$fm = fn($x) => $x === null || $x === '' || (float)$x == 0 ? '' : rtrim(rtrim(number_format((float)$x, 2, '.', ''), '0'), '.');
?>
<?php if (!$nou): ?><form method="post" id="fesb" action="apunts.php?s=<?= $ser ?>&amp;n=<?= $n ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="util" value="esborrar"></form><?php endif; ?>
<form method="post" id="fitxa" class="fitxa apunts" data-url-nou="apunts.php?s=<?= $ser ?>&amp;nou=1" data-tancats="<?= h(implode(',', anys_tancats())) ?>" action="apunts.php?s=<?= $ser ?>&amp;<?= $nou ? 'nou=1' : 'n=' . $n ?><?= $qTorna ?>" data-num="<?= $nou ? '' : $n ?>" data-pred="<?= $pred ? 1 : 0 ?>"
  data-torna="<?= h($torna) ?>" data-ultim="<?= h($ult[0]) ?>" data-ultim-fec="<?= h($ult[1]) ?>" data-conc="<?= h(json_encode((object)$conc, JSON_UNESCAPED_UNICODE)) ?>" data-cens="<?= h(json_encode((object)$cens)) ?>"
  data-ser="<?= $ser ?>" data-veuser="<?= veu_serie() ? 1 : 0 ?>" data-msg-ser="<?= h(t("Passar a la sèrie %s? El que no s'hagi desat es perd.")) ?>"
  data-msg-alta="<?= h(t("L'apunt %s no existeix. El vols donar d'alta?")) ?>" data-msg-esc="<?= h(t("És correcte? Es desarà l'apunt i es passarà al següent.")) ?>"
  data-msg-treu="<?= h(t('Esborrar la línia «%s». És correcte?')) ?>" data-msg-esb="<?= h(t("Segur que vols esborrar l'apunt") . ' ' . $n . '?') ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="num_nou" value="<?= $numNou ?: '' ?>"><input type="hidden" name="seguent" id="seguent" value=""><input type="hidden" name="sortir" value="">
<div class="apcap fila">
  <label class="c"><span><?= h(t('Apunt')) ?></span><input id="codi" value="<?= $nou ? ($numNou ?: '') : $n ?>" class="n" style="width:8ch" placeholder="<?= h(t('(nou)')) ?>" title="<?= h(t('Número + Enter: obre l\'apunt · * + Enter: apunt nou amb predefinit')) ?>"<?= $numNou ? '' : ' autofocus' ?>></label>
  <label class="c"><span><?= h(t('Tipus Apunt')) ?></span><select name="tip" id="tip"><?php foreach (q('SELECT g_cod, g_des FROM bdiario ORDER BY g_cod') as $x) echo '<option value="' . (int)$x['g_cod'] . '"' . ((int)$x['g_cod'] === $tip ? ' selected' : '') . '>' . h($x['g_des']) . '</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Data')) ?></span><input type="date" name="fec" id="fec" value="<?= h((string)$fec) ?>" required<?= $numNou ? ' autofocus' : '' ?>></label>
</div>
<div class="appred fila" id="appred"<?= $pred ? '' : ' hidden' ?>>
  <label class="c"><span><?= h(t('Predefinit')) ?></span><input id="pred" class="n" style="width:7ch" data-cerca="predes" data-cerca-titol="<?= h(t('Predefinits')) ?> (F2)" title="F2: <?= h(t('Predefinits')) ?>"></label>
  <span class="cd" id="predes"></span>
</div>
<div class="appred fila" id="apbanc" hidden>
  <label class="c"><span><?= h(t('Banc')) ?></span><input id="banc" maxlength="10" style="width:11ch" autocomplete="off" data-cerca="subctes" data-cerca-titol="<?= h(t('Cercar subcompta')) ?> (F2)"></label>
  <span class="cd" id="bancnom"></span><span class="mut"><?= h(t('Els apunts nous comencen amb aquesta subcompta: Pagament a l\'Haver, Cobrament al Deure.')) ?></span>
</div>
<div class="apinfo"><span><?= (veu_serie() ? '<b class="' . ($ser === 'B' ? 'vermell' : '') . '">' . h(t('Sèrie')) . ' ' . $ser . '</b> · ' : '') . ($nou ? h(t('Alta Apunt')) : h(t('Apunt')) . ' ' . $n) ?></span><b class="vermell"><?= h($registre) ?></b><span><?= h(t('Accés Comptable')) ?></span></div>
<div class="rej linies aplin" oncontextmenu="return false"><table id="linies"><thead><tr><th><?= h(t('Subcompta')) ?></th><th><?= h(t('Concepte Apunt')) ?></th><th class="n"><?= h(t('DEURE')) ?></th><th class="n"><?= h(t('HAVER')) ?></th>
  <th><?= h(t('Contrapartida')) ?></th><th class="n"><?= h(t('Centre Co.')) ?></th><th><?= h(t('Doc.')) ?></th><th class="n"><?= h(t('Project.')) ?></th><th class="n"><?= h(t('Dep.')) ?></th><th class="n"><?= h(t('Secció')) ?></th>
  <th class="n"><?= h(t('Iva')) ?></th><th class="n"><?= h(t('Eq.')) ?></th><th><?= h(t('Registre')) ?></th><th class="n"><?= h(t('B.Imp')) ?></th></tr></thead><tbody>
<?php
$fila = function (int $i, array $l) use ($fm, $noms): string {
    $p = 'l[' . $i . ']'; $g = fn($c) => h((string)($l[$c] ?? ''));
    $x = json_encode(['totr' => $l['lin_totr'] ?? null, 'totf' => $l['lin_totf'] ?? null, 'gru' => $l['lin_gru'] ?? null, 'tras' => $l['lin_tras'] ?? null, 'sal' => $l['lin_sal'] ?? null,
                      'fecf' => $l['lin_fecf'] ?? null, 'full' => $l['lin_full'] ?? null, 'pc' => $l['lin_pc'] ?? null, 'fc' => $l['lin_fc'] ?? null]);
    $reg = trim(($l['lin_serf'] ?? '') . ($l['lin_fra'] ?? ''));
    return '<tr data-nom="' . h($noms[$l['lin_cta'] ?? ''] ?? '') . '"><td><input name="' . $p . '[cta]" class="cta" value="' . $g('lin_cta') . '" maxlength="10" style="width:11ch" data-cerca="subctes" data-cerca-titol="' . h(t('Cercar subcompta')) . ' (F2)"><input type="hidden" name="' . $p . '[x]" value="' . h($l ? (string)$x : '') . '"></td>'
         . '<td><input name="' . $p . '[des]" class="des" value="' . $g('lin_des') . '" maxlength="30" style="width:30ch" data-cerca="conceptes" data-cerca-titol="' . h(t('Conceptes')) . ' (F2)" title="' . h(t('Número = el concepte · número+text = concepte i text · F2')) . '"></td>'
         . '<td><input name="' . $p . '[deb]" class="n deb" value="' . h($fm($l['lin_deb'] ?? null)) . '" style="width:9ch"></td>'
         . '<td><input name="' . $p . '[hab]" class="n hab" value="' . h($fm($l['lin_hab'] ?? null)) . '" style="width:9ch"></td>'
         . '<td><input name="' . $p . '[par]" class="par" value="' . $g('lin_par') . '" maxlength="10" style="width:11ch" data-cerca="subctes" data-cerca-titol="' . h(t('Cercar subcompta')) . ' (F2)"></td>'
         . '<td><input name="' . $p . '[cen]" class="n cen" value="' . $g('lin_cen') . '" style="width:4ch" data-cerca="centres" data-cerca-titol="' . h(t('Centre de cost')) . ' (F2)"></td>'
         . '<td><input name="' . $p . '[doc]" class="doc" value="' . $g('lin_for') . '" maxlength="25" style="width:6ch"></td>'
         . '<td><input name="' . $p . '[pro]" class="n pro" value="' . $g('lin_pro') . '" style="width:4ch" data-cerca="projectes" data-cerca-titol="' . h(t('Projecte')) . ' (F2)"></td>'
         . '<td><input name="' . $p . '[dep]" class="n dep" value="' . $g('lin_dep') . '" style="width:4ch" data-cerca="deparcont" data-cerca-titol="' . h(t('Departament')) . ' (F2)"></td>'
         . '<td><input name="' . $p . '[sec]" class="n sec" value="' . $g('lin_sec') . '" style="width:4ch" data-cerca="seccions" data-cerca-titol="' . h(t('Secció')) . ' (F2)"></td>'
         . '<td><input name="' . $p . '[iva]" class="n iva" value="' . h($fm($l['lin_iva'] ?? null)) . '" style="width:4ch"></td>'
         . '<td><input name="' . $p . '[req]" class="n req" value="' . h($fm($l['lin_req'] ?? null)) . '" style="width:4ch"></td>'
         . '<td><input name="' . $p . '[reg]" class="reg" value="' . h($reg) . '" maxlength="12" style="width:7ch"></td>'
         . '<td><input name="' . $p . '[imp]" class="n imp" value="' . h($fm($l['lin_imp'] ?? null)) . '" style="width:9ch"></td></tr>';
};
foreach ($lin as $i => $l) echo $fila($i, $l);
echo $fila(count($lin), []);
?>
</tbody></table></div>
<template id="nova-linia"><?= $fila(9999, []) ?></template>
<div class="apsal">
  <div><span class="cd" id="apnom"></span>
    <table class="saldos"><tr><th><?= h(t('SALDO DEURE')) ?></th><td id="sdeb">0</td></tr><tr><th><?= h(t('SALDO HAVER')) ?></th><td id="shab">0</td></tr><tr><th><?= h(t('SALDO')) ?></th><td id="ssal">0</td></tr></table></div>
  <div class="descuadre"><b><?= h(t('Descuadre')) ?></b><output id="desq">0,00</output></div>
</div>
</form>
<script src="assets/apunts.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php finestra_fi(); foot();
