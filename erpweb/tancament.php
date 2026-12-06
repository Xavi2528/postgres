<?php
// Comptabilitat › Tancament de l'Exercici (2.513, com FACWIN CanviaSub.pas, tipus 1 i 2). Per a cada sèrie:
//   1) Regularització (tipus 10): les subcomptes 6 i 7 queden a zero i la diferència va a la 129 (Pèrdues i Guanys).
//   2) Tancament (tipus 11): totes les altres subcomptes queden a zero.
//   3) Obertura (tipus 9) a l'exercici següent, el primer dia, amb els mateixos saldos.
//   Recuperar: esborra aquests apunts i l'exercici torna a quedar obert.
// Diferències amb FACWIN (a propòsit): els saldos surten del diari (no de la taula SALDOS), no es tanca si el diari no quadra o si l'exercici següent
// ja té apunt d'obertura, i els documents sense comptabilitzar s'ensenyen i s'han d'acceptar (FACWIN no deixava seguir).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/comptabilitat.php';
require_login();
$any = any_actual(); $seg = $any + 1;
$tancat = in_array($any, anys_tancats(), true);
$err = ''; $msg = (string)($_SESSION['tc_msg'] ?? ''); unset($_SESSION['tc_msg']);

/** Què es farà: saldos de cada sèrie, resultat i motius que no deixen tancar. $bloc: llegeix bloquejant el diari. */
function tc_pla(int $any, bool $bloc = false): array {
    $r = ['err' => [], 'ser' => [], 'cta129' => '', 'emp' => ficha_empresa(null, $any), 'emp2' => ficha_empresa(null, $any + 1)];
    if (!$r['emp']) $r['err'][] = t('Falta la fitxa de l\'empresa d\'aquest exercici.');
    if (!$r['emp2']) $r['err'][] = sprintf(t('L\'exercici %d no existeix: s\'ha de crear abans a la fitxa de l\'Empresa.'), $any + 1);
    if ($bloc) q1('SELECT COUNT(*) n FROM diario WHERE `any` IN (?, ?) FOR UPDATE', [$any, $any + 1]);
    $c = q1("SELECT g_cod FROM subcta WHERE `any` = ? AND g_cod LIKE '129%' ORDER BY (g_cod = '129000000') DESC, LENGTH(g_cod) DESC, g_cod LIMIT 1", [$any]);
    $r['cta129'] = $c && strlen((string)$c['g_cod']) > 4 ? (string)$c['g_cod'] : str_pad('129', subcta_llargada($any), '0');
    $rares = (int)(q1("SELECT COUNT(*) n FROM diario WHERE `any` = ? AND (COALESCE(lin_cta, '') = '' OR UPPER(COALESCE(lin_ser, '')) NOT IN ('A', 'B'))", [$any])['n'] ?? 0);
    if ($rares) $r['err'][] = sprintf(t('Hi ha %d línies d\'apunts sense subcompta o sense sèrie: s\'han d\'arreglar abans.'), $rares);
    foreach (q('SELECT UPPER(lin_ser) s, lin_cta c, SUM(COALESCE(lin_deb, 0)) - SUM(COALESCE(lin_hab, 0)) sal FROM diario WHERE `any` = ? GROUP BY UPPER(lin_ser), lin_cta ORDER BY s, c', [$any]) as $x) {
        $s = (string)$x['s']; if ($s !== 'A' && $s !== 'B') continue;
        $r['ser'][$s] ??= ['reg' => [], 'bal' => [], 'res' => 0.0, 'desq' => 0.0]; $v = round((float)$x['sal'], 2); if ($v == 0.0) continue;
        $r['ser'][$s]['desq'] += $v;
        $k = (string)$x['c']; if ($k[0] === '6' || $k[0] === '7') { $r['ser'][$s]['reg'][$k] = $v; $r['ser'][$s]['res'] += $v; } else $r['ser'][$s]['bal'][$k] = $v;
    }
    if (isset($r['ser'][SERIE_PRIVADA]) && !veu_serie()) { $r['err'][] = t('El tancament l\'ha de fer un usuari amb permís per veure totes les sèries.'); unset($r['ser'][SERIE_PRIVADA]); }
    if (!$r['ser']) $r['err'][] = t('No hi ha apunts en aquest exercici.');
    foreach ($r['ser'] as $s => &$x) {
        $x['res'] = round($x['res'], 2);                                              // saldo deutor de 6 i 7 = pèrdua
        if (abs(round($x['desq'], 2)) >= 0.005) $r['err'][] = sprintf(t('El diari de la sèrie %s no quadra (%s €): mira «Utilitats d\'Apunts › Recalcular», que diu quins apunts són.'), $s, number_format($x['desq'], 2, ',', '.'));
        if ($x['res'] != 0.0) { $v = round(($x['bal'][$r['cta129']] ?? 0.0) + $x['res'], 2); if ($v == 0.0) unset($x['bal'][$r['cta129']]); else $x['bal'][$r['cta129']] = $v; ksort($x['bal'], SORT_STRING); }
        $o = q1('SELECT lin_clave FROM diario WHERE `any` = ? AND lin_tip = 9 AND lin_ser = ? LIMIT 1', [$any + 1, $s]);
        if ($o) $r['err'][] = sprintf(t('L\'exercici %d ja té apunt d\'obertura (%s): esborra\'l abans de tancar.'), $any + 1, $o['lin_clave']);
    }
    unset($x);
    $r['sig'] = sha1(json_encode([$any, $r['cta129'], array_map(fn($x) => [array_map(fn($v) => number_format($v, 2, '.', ''), $x['reg']), array_map(fn($v) => number_format($v, 2, '.', ''), $x['bal'])], $r['ser'])]));
    return $r;
}
/** Desa un apunt ([subcompta => deure − haver]) amb el número següent de la sèrie. Torna el número (0 si no hi ha línies). */
function tc_apunt(int $any, string $ser, string $fec, int $tip, string $des, array $ls): int {
    $ls = array_filter($ls, fn($v) => round($v, 2) != 0.0); if (!$ls) return 0;
    $n = (int)(q1('SELECT COALESCE(MAX(lin_doc), 0) + 1 m FROM diario WHERE `any` = ? AND lin_ser = ? FOR UPDATE', [$any, $ser])['m'] ?? 1); $i = 0;
    foreach ($ls as $c => $v) ex('INSERT INTO diario (`any`, lin_clave, lin_num, lin_doc, lin_ser, lin_fec, lin_cta, lin_des, lin_deb, lin_hab, lin_tip, lin_gru) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
        [$any, $ser . $n, ++$i, $n, $ser, $fec, (string)$c, $des, $v > 0 ? round($v, 2) : 0, $v < 0 ? round(-$v, 2) : 0, $tip, (int)substr($fec, 5, 2)]);
    return $n;
}
/** Apunts del tancament fets: regularització i tancament de l'any, obertura del següent. */
function tc_fets(int $any): array {
    return q('SELECT `any` a, lin_ser s, lin_clave k, MIN(lin_doc) doc, MIN(lin_tip) tip, MIN(lin_fec) f, MIN(lin_des) des, COUNT(*) n, SUM(COALESCE(lin_deb, 0)) d FROM diario
              WHERE (`any` = ? AND lin_tip IN (10, 11)) OR (`any` = ? AND lin_tip = 9) GROUP BY `any`, lin_ser, lin_clave ORDER BY a, tip, s, doc', [$any, $any + 1]);
}
function tc_sig(array $f): string { return sha1(json_encode(array_map(fn($x) => [$x['a'], $x['k'], $x['n'], $x['d']], $f))); }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check(); $acc = (string)($_POST['accio'] ?? '');
    try {
        if (empty($_POST['entenc'])) throw new RuntimeException(t('Marca la casella de confirmació: no s\'ha fet cap canvi.'));
        if (freno_bloqueado('tancament')) throw new RuntimeException(t('Massa intents. Espera 15 minuts.'));
        if (!clau_operador((string)($_POST['clau'] ?? ''))) { freno_fallo('tancament'); usleep(600000); throw new RuntimeException(t('Contrasenya incorrecta: no s\'ha fet cap canvi.')); }
        freno_ok('tancament');
        db()->beginTransaction();
        if ($acc === 'tancar') {
            if ($tancat) throw new RuntimeException(sprintf(t('L\'exercici %d està tancat: no es pot fer.'), $any));
            $p = tc_pla($any, true); if ($p['err']) throw new RuntimeException(implode(' ', $p['err']));
            if (!hash_equals($p['sig'], (string)($_POST['sig'] ?? ''))) throw new RuntimeException(t('Els apunts han canviat des de la vista prèvia: torna-la a mirar abans de confirmar.'));
            if (array_sum(cont_pendents($any)) && empty($_POST['pend'])) throw new RuntimeException(t('Hi ha documents sense comptabilitzar: passa\'ls o marca que vols tancar igualment.'));
            $fec = (string)($_POST['fec'] ?? ''); $ini = substr((string)($p['emp']['g_fei'] ?? ''), 0, 10) ?: "$any-01-01"; $fi = substr((string)($p['emp']['g_fef'] ?? ''), 0, 10) ?: "$any-12-31";
            $ult = substr((string)(q1('SELECT MAX(lin_fec) f FROM diario WHERE `any` = ?', [$any])['f'] ?? ''), 0, 10);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec) || $fec < $ini || $fec > $fi) throw new RuntimeException(sprintf(t('La data ha de ser de l\'exercici (%s a %s).'), date('d/m/Y', strtotime($ini)), date('d/m/Y', strtotime($fi))));
            if ($ult > $fec) throw new RuntimeException(sprintf(t('Hi ha apunts posteriors a la data del tancament (l\'últim és del %s).'), date('d/m/Y', strtotime($ult))));
            $obr = substr((string)($p['emp2']['g_fei'] ?? ''), 0, 10) ?: "$seg-01-01"; $det = []; $noms = [];
            foreach ($p['ser'] as $s => $x) {
                foreach (array_keys($x['bal']) as $c) {                                  // subcomptes que falten: la 129 aquí i les del balanç a l'any següent
                    $c = (string)$c;
                    if (!q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $c])) ex('INSERT INTO subcta (`any`, g_cod, g_des) VALUES (?, ?, ?)', [$any, $c, $c === $p['cta129'] ? 'PERDIDAS Y GANANCIAS' : 'SIN TITULO']);
                    if (!q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$seg, $c])) ex('INSERT INTO subcta (`any`, g_cod, g_des, g_nom, g_dni, g_dom, g_pob, g_pro, g_cpo, g_var) SELECT ?, g_cod, g_des, g_nom, g_dni, g_dom, g_pob, g_pro, g_cpo, g_var FROM subcta WHERE `any` = ? AND g_cod = ?', [$seg, $any, $c]);
                }
                if ($x['res'] != 0.0 && !q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $p['cta129']])) ex('INSERT INTO subcta (`any`, g_cod, g_des) VALUES (?, ?, ?)', [$any, $p['cta129'], 'PERDIDAS Y GANANCIAS']);
                $neg = fn(array $l) => array_map(fn($v) => -$v, $l);
                $n1 = tc_apunt($any, $s, $fec, 10, 'Apunt Regularització', $neg($x['reg']) + [$p['cta129'] => $x['res']]);
                $n2 = tc_apunt($any, $s, $fec, 11, 'Apunt de Tancament', $neg($x['bal']));
                $n3 = tc_apunt($seg, $s, $obr, 9, 'Apunt d\'Obertura', $x['bal']);
                $col = $s === 'B' ? 'g_apub' : 'g_apua';
                if (max($n1, $n2)) ex("UPDATE empresa SET $col = ? WHERE id = ?", [max($n1, $n2), $p['emp']['id']]); if ($n3) ex("UPDATE empresa SET $col = GREATEST(COALESCE($col, 0), ?) WHERE id = ?", [$n3, $p['emp2']['id']]);
                $det[] = "$s: regularització $n1, tancament $n2, obertura $n3 ($seg)";
            }
            if (!q1('SELECT 1 x FROM diario WHERE `any` = ? AND lin_tip = 11 LIMIT 1', [$any])) throw new RuntimeException(t('No hi ha cap saldo per tancar.'));
            ex('UPDATE empresa SET g_asib = ? WHERE id = ?', [(int)date('Y'), $p['emp']['id']]);               // com FACWIN: exercici tancat
            db()->commit(); registre('exercici_tancat', "exercici $any · $fec · " . implode(' · ', $det));
            $_SESSION['tc_msg'] = sprintf(t('Exercici %d tancat.'), $any) . ' ' . implode(' · ', $det) . '.';
        } elseif ($acc === 'recuperar') {
            if (!$tancat) throw new RuntimeException(sprintf(t('L\'exercici %d no està tancat.'), $any));
            if (in_array($seg, anys_tancats(), true)) throw new RuntimeException(sprintf(t('L\'exercici %d també està tancat: primer s\'ha de recuperar aquell.'), $seg));
            q1('SELECT COUNT(*) n FROM diario WHERE `any` IN (?, ?) FOR UPDATE', [$any, $seg]);
            $f = tc_fets($any); if (!hash_equals(tc_sig($f), (string)($_POST['sig'] ?? ''))) throw new RuntimeException(t('Els apunts han canviat des de la vista prèvia: torna-la a mirar abans de confirmar.'));
            if (!veu_serie()) foreach ($f as $x) if (strtoupper((string)$x['s']) === SERIE_PRIVADA) throw new RuntimeException(t('El tancament l\'ha de fer un usuari amb permís per veure totes les sèries.'));
            foreach ($f as $x) ex('DELETE FROM diario WHERE `any` = ? AND lin_clave = ?', [(int)$x['a'], (string)$x['k']]);
            if ($emp = ficha_empresa(null, $any)) ex('UPDATE empresa SET g_asib = NULL WHERE id = ?', [$emp['id']]);
            db()->commit(); registre('exercici_recuperat', "exercici $any · esborrats " . implode(' ', array_map(fn($x) => $x['a'] . '/' . $x['k'], $f)));
            $_SESSION['tc_msg'] = sprintf(t('L\'exercici %d torna a estar obert.'), $any);
        } else throw new RuntimeException(t('Acció desconeguda.'));
        header('Location: tancament.php'); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb tancament: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$E = fn($x) => number_format((float)$x, 2, ',', '.'); $D = fn($d) => date('d/m/Y', strtotime((string)$d));
$p = null; $f = []; $pend = []; $noms = [];
try {
    if ($tancat) { $f = tc_fets($any); } else { $p = tc_pla($any); $pend = cont_pendents($any); }
    foreach (q('SELECT g_cod, g_des FROM subcta WHERE `any` = ?', [$any]) as $x) $noms[(string)$x['g_cod']] = (string)$x['g_des'];
} catch (Throwable $e) { error_log('erpweb tancament: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }
head('Tancament de l\'Exercici');
finestra('Tancament de l\'Exercici', 'major', [['apunt', "Entrada d'Apunts", 'href:apunts.php'], '|', ['exit', 'Sortir', 'href:inici.php']],
    ($msg !== '' ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err !== '' ? '<span class="err" role="alert">' . h($err) . '</span>' : ''));
$conf = function (string $acc, string $sig, string $entenc, string $boto, string $extra = '') use ($any): void { ?>
  <form method="post" action="tancament.php" class="conf" autocomplete="off" id="ftc" data-p="<?= h($boto . ' ' . $any . '. ' . t('Està segur?')) ?>">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="<?= h($acc) ?>"><input type="hidden" name="sig" value="<?= h($sig) ?>">
    <div class="groc"><?= h(t('IMPORTANT, abans de continuar fes COPIA de SEGURETAT')) ?></div>
    <?= $extra ?>
    <label><input type="checkbox" name="entenc" value="1" required> <?= h($entenc) ?></label>
    <div class="fila" style="align-items:end"><label class="c"><span><?= h(t('La teva contrasenya')) ?></span><input type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="clau" required style="width:18ch"></label>
    <button type="submit">✔ <?= h($boto) ?></button></div>
  </form>
  <script>document.getElementById('ftc').addEventListener('submit', function (ev) { var f = this; ev.preventDefault(); window.erpPregunta(f.dataset.p).then(function (si) { if (!si) return; f.querySelector('button').disabled = true; HTMLFormElement.prototype.submit.call(f); }); });</script>
<?php };
?>
<style>
.tc{display:flex;flex-direction:column;gap:10px;max-width:1000px;color:#000}.tc .expl{background:#f7f9fc;border:1px solid #d5deea;border-radius:6px;padding:8px 12px}.tc .expl p{margin:4px 0}.tc .alerta{background:#fde8e6;border:1px solid #e9a39c;border-radius:6px;padding:8px 12px;font-weight:700}.tc .groc{background:#fff6e0;border:1px solid #e6c46a;border-radius:6px;padding:8px 12px}
.tc table{border-collapse:collapse;width:100%;background:#fff}.tc th{background:#e8eef7;color:#000;text-align:left;padding:4px 7px}.tc td{padding:4px 7px;border-bottom:1px solid #e3e8f0}.tc .n{text-align:right}.tc .conf{border:2px solid #1d3f73;border-radius:6px;padding:10px;background:#fff;display:flex;flex-direction:column;gap:8px}.tc button{color:#000;font-size:15px;padding:7px 14px}.tc details>div{max-height:330px;overflow:auto;border:1px solid #d5deea}.tc summary{cursor:pointer;padding:4px 0}
</style>
<div class="tc">
<?php if ($tancat): ?>
  <div class="groc"><b><?= h(sprintf(t('Exercici %d tancat.'), $any)) ?></b> <?= h(t('Si s\'ha de corregir alguna cosa, es pot recuperar: s\'esborren aquests apunts i, quan estigui bé, es torna a tancar.')) ?></div>
  <table><thead><tr><th><?= h(t('Exercici')) ?></th><th><?= h(t('Apunt')) ?></th><th><?= h(t('Data')) ?></th><th><?= h(t('Concepte')) ?></th><th class="n"><?= h(t('Línies')) ?></th><th class="n"><?= h(t('Import')) ?></th></tr></thead><tbody>
  <?php foreach ($f as $x) if (veu_serie() || strtoupper((string)$x['s']) !== SERIE_PRIVADA) echo '<tr><td>' . (int)$x['a'] . '</td><td>' . h((string)$x['k']) . '</td><td>' . $D($x['f']) . '</td><td>' . h((string)$x['des']) . '</td><td class="n">' . (int)$x['n'] . '</td><td class="n">' . $E($x['d']) . '</td></tr>'; ?>
  </tbody></table>
  <?php $conf('recuperar', tc_sig($f), t('Entenc que s\'esborraran aquests apunts i que l\'exercici tornarà a estar obert.'), t('Recuperar l\'exercici')); ?>
<?php elseif ($p): ?>
  <div class="expl"><p><b><?= h(sprintf(t('Tancar l\'exercici %d'), $any)) ?></b></p>
    <p>1. <?= h(sprintf(t('Regularització: despeses i ingressos (6 i 7) a zero; el resultat va a la %s.'), $p['cta129'])) ?><br>2. <?= h(t('Tancament: totes les altres subcomptes a zero.')) ?><br>3. <?= h(sprintf(t('Obertura: els mateixos saldos a l\'exercici %d.'), $seg)) ?></p></div>
  <?php foreach ($p['err'] as $x) echo '<div class="alerta">' . h($x) . '</div>'; ?>
  <?php $fi = substr((string)($p['emp']['g_fef'] ?? ''), 0, 10) ?: "$any-12-31"; if (date('Y-m-d') < $fi) echo '<div class="groc">' . h(sprintf(t('Encara no s\'ha acabat l\'exercici (acaba el %s).'), $D($fi))) . '</div>'; ?>
  <?php if (array_sum($pend)): ?><div class="groc"><b><?= h(t('Documents sense comptabilitzar')) ?>:</b> <?php $o = []; foreach (['reb' => 'Factures Rebudes', 'pag' => 'Pagaments', 'cob' => 'Cobraments', 'em' => 'Factures Emeses'] as $k => $tx) if ($pend[$k]) $o[] = '<a href="doccompta.php?t=' . $k . '">' . h(t($tx)) . ': ' . $pend[$k] . '</a>'; echo implode(' · ', $o); ?></div><?php endif; ?>
  <?php foreach ($p['ser'] as $s => $x): ?>
  <div class="expl"><p><b><?= h(t('Sèrie') . ' ' . $s) ?></b> · <?= h(t($x['res'] > 0 ? 'Pèrdua' : 'Benefici')) ?>: <b><?= $E(abs($x['res'])) ?> €</b> · <?= count($x['reg']) ?> <?= h(t('subcomptes de despeses i ingressos')) ?> · <?= count($x['bal']) ?> <?= h(t('subcomptes de balanç')) ?></p>
    <?php foreach ([['reg', 'Saldos que es regularitzen'], ['bal', 'Saldos que passen a l\'exercici següent']] as [$k, $tx]): ?>
    <details><summary><?= h(t($tx)) ?></summary><div><table><thead><tr><th><?= h(t('Subcompta')) ?></th><th><?= h(t('Nom')) ?></th><th class="n"><?= h(t('Deure')) ?></th><th class="n"><?= h(t('Haver')) ?></th></tr></thead><tbody><?php foreach ($x[$k] as $c => $v) echo '<tr><td>' . h((string)$c) . '</td><td>' . h($noms[$c] ?? '') . '</td><td class="n">' . ($v > 0 ? $E($v) : '') . '</td><td class="n">' . ($v < 0 ? $E(-$v) : '') . '</td></tr>'; ?></tbody></table></div></details>
    <?php endforeach; ?></div>
  <?php endforeach; ?>
  <?php if (!$p['err']) $conf('tancar', $p['sig'], sprintf(t('Entenc que es faran els apunts de tancament de %d i el d\'obertura de %d.'), $any, $seg), t('Tancar l\'exercici'),
      '<label class="c" style="width:max-content"><span>' . h(t('Data del tancament')) . '</span><input type="date" name="fec" value="' . h($fi) . '" required></label>'
      . (array_sum($pend) ? '<label><input type="checkbox" name="pend" value="1" required> ' . h(t('Tancar igualment, encara que hi hagi documents sense comptabilitzar.')) . '</label>' : '')); ?>
<?php endif; ?>
</div>
<?php finestra_fi(); foot();
