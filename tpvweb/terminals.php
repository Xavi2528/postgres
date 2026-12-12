<?php
// Gestió > TERMINALS: cada dispositiu és un terminal (com cada ordinador del tpvwin), amb el seu calaix (Z) i si és el terminal mare (servidor).
require __DIR__ . '/inc/app.php'; require_login();
if (!puede(1)) { header('Location: funciones.php?no=1'); exit; }
$err = ''; $ok = '';
// 3.92 (l'usuari: «en el TPV en Funcions también tendría que verse la ficha para seleccionar los datos» → «Solo impresoras»):
// carpeta IMPRESSORES: la impressora de cada document de la Botiga per a AQUEST terminal. Les mateixes dades que l'Oficina
// (Terminal › Impressores i Utilitats › Impressores, erpweb/inc/impressores.php): `<base empresa>`.imp_assign, ter = em_ter del terminal.
const TI_DOCS = ['tpv_gen' => 'General de la Botiga', 'tpv_tiquet' => 'Tiquet de venda', 'tpv_albtic' => 'Albarà del tiquet', 'tpv_z' => 'Tancament de caixa (Z)',
                 'tpv_parcial' => 'Caixa parcial', 'tpv_previsio' => 'Previsió Oficina', 'tpv_regul' => 'Regularització / Devolucions', 'tpv_altres' => 'Altres documents de la caixa'];   // = IMP_DOCS 'TPV' de l'Oficina
$tiB = term_oficina() !== '' ? base_empresa() : '';
$tiTer = $tiB !== '' ? (int)(term_actual()['em_ter'] ?? 0) : 0;
if ($tiTer && ($_POST['a'] ?? '') === 'imp_desar') {
    csrf_check();
    try {
        $doc = (string)($_POST['doc'] ?? ''); if (!isset(TI_DOCS[$doc])) throw new RuntimeException('Document?');
        $v = (string)($_POST['v'] ?? ''); $p = strpos($v, '|'); $ag = $p ? (int)substr($v, 0, $p) : ($v === '-1' ? -1 : 0); $imp = $p ? mb_substr(substr($v, $p + 1), 0, 120) : '';
        if ($ag <= 0) {
            ex("DELETE FROM `$tiB`.imp_assign WHERE ter = ? AND doc = ?", [$tiTer, $doc]);
            if ($ag < 0) ex("INSERT INTO `$tiB`.imp_assign (ter, doc, agent, imp, mode) VALUES (?, ?, 0, '', 'N')", [$tiTer, $doc]);   // finestra del navegador
        } else {
            if (!q1("SELECT 1 x FROM `$tiB`.imp_agent WHERE id = ? AND token_h IS NOT NULL", [$ag])) throw new RuntimeException('Aquest ordinador ja no hi és.');
            $mode = ($_POST['mode'] ?? 'G') === 'T' ? 'T' : 'G'; $cop = max(1, min(20, (int)($_POST['copies'] ?? 1))); $cal = !empty($_POST['calaix']) && $mode === 'T' ? 1 : 0;
            ex("REPLACE INTO `$tiB`.imp_assign (ter, doc, agent, imp, mode, copies, calaix) VALUES (?, ?, ?, ?, ?, ?, ?)", [$tiTer, $doc, $ag, $imp, $mode, $cop, $cal]);
        }
        registre_tpv('impressora', TI_DOCS[$doc] . ' · terminal ' . $tiTer . ' → ' . ($ag > 0 ? $imp : ($ag < 0 ? 'finestra del navegador' : 'com la general')));
        json_out(['ok' => 1]);
    } catch (Throwable $e) { error_log('tpvweb terminals impressores: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? 'Error de la base de dades.' : $e->getMessage()], 400); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (isset($_POST['assignar'])) {                       // aquest dispositiu passa a ser el terminal triat
            $n = (int)$_POST['assignar'];
            if (!in_array($n, array_map(fn($t) => (int)$t['ter_cod'], term_lista()), true)) throw new RuntimeException('Aquest terminal no existeix.');
            term_assignar($n);   // galeta + aquest aparell a la fitxa (un altre aparell que el tingués l'haurà de tornar a triar)
            header('Location: terminals.php?ok=1'); exit;
        }
        // Botiga directa: els terminals es configuren a l'Oficina (Empresa > Terminal); aquí només es consulten
        if (term_oficina() !== '') throw new RuntimeException('Els terminals es configuren a l\'Oficina: Empresa > Terminal.');
        if (isset($_POST['esborrar'])) {
            $n = (int)$_POST['esborrar'];
            if (count(term_lista()) <= 1) throw new RuntimeException('Hi ha d\'haver almenys un terminal.');
            ex('DELETE FROM tpw_term WHERE ter_cod = ?', [$n]);
            if (($tx = termx_t()) !== '') { try { ex("DELETE FROM $tx WHERE tienda = ? AND ter_cod = ?", [termx_tienda(), $n]); } catch (Throwable $e) {} }
            header('Location: terminals.php?ok=2'); exit;
        }
        $n = (int)($_POST['ter_cod'] ?? 0);
        if ($n < 1 || $n > 99) throw new RuntimeException('El número de terminal ha de ser de 1 a 99.');
        $cal = max(1, min(99, (int)($_POST['ter_cal'] ?? 1)));
        $ser = !empty($_POST['ter_ser']) ? 1 : 0; $rcie = !empty($_POST['ter_rcie']) && !$ser ? 1 : 0;
        $nom = mb_substr(trim((string)($_POST['ter_nom'] ?? '')), 0, 20);
        $orig = (int)($_POST['orig'] ?? 0);
        $pdo = db(); $pdo->beginTransaction();
        if ($ser) ex('UPDATE tpw_term SET ter_ser = 0');               // només un terminal mare
        if ($orig && $orig !== $n && q1('SELECT 1 x FROM tpw_term WHERE ter_cod = ?', [$n])) throw new RuntimeException('Ja hi ha un terminal ' . $n . '.');
        if ($orig && q1('SELECT 1 x FROM tpw_term WHERE ter_cod = ?', [$orig]))
            ex('UPDATE tpw_term SET ter_cod = ?, ter_nom = ?, ter_ser = ?, ter_cal = ?, ter_rcie = ? WHERE ter_cod = ?', [$n, $nom, $ser, $cal, $rcie, $orig]);
        elseif (q1('SELECT 1 x FROM tpw_term WHERE ter_cod = ?', [$n])) throw new RuntimeException('Ja hi ha un terminal ' . $n . '.');
        else ex('INSERT INTO tpw_term (ter_cod, ter_nom, ter_ser, ter_cal, ter_rcie) VALUES (?,?,?,?,?)', [$n, $nom, $ser, $cal, $rcie]);
        if (!q1('SELECT 1 x FROM tpw_term WHERE ter_ser = 1')) ex('UPDATE tpw_term SET ter_ser = 1 WHERE ter_cod = (SELECT m FROM (SELECT MIN(ter_cod) m FROM tpw_term) x)');
        $pdo->commit();
        // dades de l'aparell: si el terminal ha canviat de número, les seves passen al número nou; i el nom de l'ordinador
        if ($orig && $orig !== $n && ($tx = termx_t()) !== '') { try { ex("DELETE FROM $tx WHERE tienda = ? AND ter_cod = ?", [termx_tienda(), $n]); ex("UPDATE $tx SET ter_cod = ? WHERE tienda = ? AND ter_cod = ?", [$n, termx_tienda(), $orig]); } catch (Throwable $e) {} }
        if (array_key_exists('ter_pc', $_POST)) termx_desar($n, ['ter_pc' => mb_substr(trim((string)$_POST['ter_pc']), 0, 40) ?: null]);
        if ($orig && $orig !== $n && (int)($_COOKIE[term_cookie()] ?? 0) === $orig)
            setcookie(term_cookie(), (string)$n, ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
        header('Location: terminals.php?ok=3'); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); $err = err_msg($e); }
}
$lista = term_lista(); $act = term_actual(); $mare = term_mare(); $tx = termx_tots(); $jo = disp_token();
$ro = term_oficina() !== ''; $dis = $ro ? ' disabled' : '';   // botiga directa: només consulta (es configura a l'Oficina)
$zs = []; foreach (q(sal_te_calaix() ? 'SELECT num_z, COALESCE(num_cal, 1) c FROM t23sal' : 'SELECT num_z, 1 c FROM t23sal') as $r) $zs[(int)$r['c']] = (int)$r['num_z'];
// carpeta Impressores: ordinadors amb el programa «fleca360 Impressió» i el que hi ha assignat (aquest terminal i «tots els aparells»)
$tiAg = []; $tiAs = [];
if ($tiTer) {
    try {
        foreach (q("SELECT * FROM `$tiB`.imp_agent WHERE token_h IS NOT NULL ORDER BY nom, id") as $a) { $a['llista'] = json_decode((string)$a['imps'], true) ?: []; $tiAg[(int)$a['id']] = $a; }
        foreach (q("SELECT * FROM `$tiB`.imp_assign WHERE ter IN (0, ?) AND doc LIKE 'tpv%'", [$tiTer]) as $r) $tiAs[(int)$r['ter']][$r['doc']] = $r;
        // 4.61 (norma 2.465: un terminal només veu les impressores del seu ordinador): el del nom d'ordinador del terminal (em_agpc / em_pc),
        // més els que ja té assignats (que no es perdin)
        $tiNoms = []; try { $tt = q1("SELECT * FROM `$tiB`.terminal WHERE em_ter = ?", [$tiTer]) ?? []; foreach (['em_agpc', 'em_pc'] as $c) { $x = strtoupper(trim((string)($tt[$c] ?? ''))); if ($x !== '') $tiNoms[$x] = 1; } } catch (Throwable $e) {}
        $tiMant = []; foreach ($tiAs[$tiTer] ?? [] as $r) if ((int)$r['agent'] > 0) $tiMant[(int)$r['agent']] = 1;
        $tiTots = count($tiAg);
        $tiAg = array_filter($tiAg, fn($a, $id) => isset($tiMant[(int)$id]) || isset($tiNoms[strtoupper(trim((string)($a['pc'] ?? '')))]) || isset($tiNoms[strtoupper(trim((string)($a['nom'] ?? '')))]), ARRAY_FILTER_USE_BOTH);
    } catch (Throwable $e) { error_log('tpvweb terminals impressores: ' . $e->getMessage()); $tiAg = null; }   // l'Oficina encara no té impressores
}
$tiCon = fn($a) => !empty($a['vist']) && strtotime((string)$a['vist']) > time() - 60;
/** Opcions del desplegable (com imp_opcions de l'Oficina). */
$tiOpc = function (string $doc) use (&$tiAg, $tiAs, $tiTer, $tiCon): string {
    $sel = $tiAs[$tiTer][$doc] ?? null;
    $her = null; foreach (($doc === 'tpv_gen' ? [[0, 'tpv_gen', 'com Tots els aparells']] : [[$tiTer, 'tpv_gen', 'com la General del terminal'], [0, $doc, 'com Tots els aparells'], [0, 'tpv_gen', 'com la General']]) as [$t, $d, $tx])
        if (isset($tiAs[$t][$d])) { $her = $tiAs[$t][$d] + ['de' => $tx]; break; }
    $o = '<option value="">— ' . h($her['de'] ?? 'com Tots els aparells') . ': ' . h($her && (int)$her['agent'] ? $her['imp'] : 'finestra del navegador') . ' —</option>'
       . '<option value="-1"' . ($sel && !(int)$sel['agent'] ? ' selected' : '') . '>Finestra del navegador (triar a mà)</option>';
    foreach ($tiAg as $id => $a) {
        $o .= '<optgroup label="' . h($a['nom'] . ($tiCon($a) ? '' : ' · no connectat')) . '">'; $vist = false;
        foreach ($a['llista'] as $imp) { $s = $sel && (int)$sel['agent'] === $id && $sel['imp'] === (string)$imp; $vist = $vist || $s; $o .= '<option value="' . $id . '|' . h((string)$imp) . '"' . ($s ? ' selected' : '') . '>' . h((string)$imp) . '</option>'; }
        if ($sel && (int)$sel['agent'] === $id && !$vist && $sel['imp'] !== '') $o .= '<option value="' . $id . '|' . h($sel['imp']) . '" selected>' . h($sel['imp']) . ' (ja no hi és)</option>';
        $o .= '</optgroup>';
    }
    return $o;
};
head('Terminals', 'gestion.php');
$okTxt = ['1' => 'Aquest dispositiu ja és el terminal triat.', '2' => 'Terminal esborrat.', '3' => 'Terminal guardat.'][$_GET['ok'] ?? ''] ?? '';
?>
<style>
.tm{max-width:980px;margin:0 auto}.tm h1{margin:6px 0 2px}.tm .act{font-size:20px;background:#e8f0ff;border:2px solid #3557d6;border-radius:8px;padding:10px 14px;margin:10px 0}
.tm table td,.tm table th{font-size:16px;padding:6px 8px;vertical-align:middle}.tm input[type=text],.tm input[type=number]{font-size:16px;padding:5px}
.tm .yo{background:#fff7dd}.tm .ok{background:#e5f4e5;color:#060;padding:8px 12px;border-radius:8px;font-weight:bold}.tm form.inl{display:inline}
.tm .ajuda{color:#555;font-size:14px;line-height:1.45}
</style>
<div class="tm">
<h1>TERMINALS</h1>
<?php if ($okTxt) echo '<p class="ok">' . h($okTxt) . '</p>'; if ($err) echo '<p class="err"><b>' . h($err) . '</b></p>'; ?>
<?php if ($tiTer): ?>
<div class="tcarp"><button type="button" class="on" data-t="tTerm">🖥 Terminals</button><button type="button" data-t="tImp">🖨 Impressores d'aquest terminal</button></div>
<?php endif; ?>
<div id="tTerm">
<div class="act">Aquest dispositiu: <b><?= h(term_txt()) ?></b><?= term_es_mare() ? ' · <b>TERMINAL MARE</b>' : '' ?><?= !term_pot_tancar() ? ' · sense tancament de caixa' : '' ?></div>
<table><tr><th>Terminal</th><th>Nom</th><th>Nom ordinador</th><th>Aparell</th><th>Calaix</th><th>Terminal mare<br>(servidor)</th><th>Sense Tancament<br>de Caixa (1 Z)</th><th>Z obert</th><th></th></tr>
<?php foreach ($lista as $t): $c = (int)$t['ter_cod']; $f = 'f' . $c; ?>
<tr class="<?= $c === (int)$act['ter_cod'] ? 'yo' : '' ?>">
  <td><form method="post" id="<?= $f ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="orig" value="<?= $c ?>"></form>
      <input form="<?= $f ?>" type="number" name="ter_cod" value="<?= $c ?>" min="1" max="99" style="width:64px"<?= $dis ?>></td>
  <td><input form="<?= $f ?>" type="text" name="ter_nom" value="<?= h($t['ter_nom']) ?>" maxlength="20" style="width:150px"<?= $dis ?>></td>
  <?php $d = $tx[$c] ?? []; $esJo = !empty($d['ter_disp']) && hash_equals((string)$d['ter_disp'], $jo); ?>
  <td><input form="<?= $f ?>" type="text" name="ter_pc" value="<?= h($d['ter_pc'] ?? '') ?>" maxlength="40" style="width:150px" placeholder="nom a Windows/Android"<?= $dis ?>></td>
  <td style="font-size:13px"><?= h($d['ter_tipo'] ?? '—') ?><?= $esJo ? ' <b>(aquest)</b>' : '' ?><?= !empty($d['ter_ult']) ? '<br><span style="color:#666">' . h(date('d/m/Y H:i', strtotime((string)$d['ter_ult']))) . (!empty($d['ter_ip']) ? ' · IP ' . h($d['ter_ip']) : '') . '</span>' : '' ?></td>
  <td><input form="<?= $f ?>" type="number" name="ter_cal" value="<?= max(1, (int)$t['ter_cal']) ?>" min="1" max="99" style="width:64px"<?= $dis ?>></td>
  <td style="text-align:center"><input form="<?= $f ?>" type="checkbox" name="ter_ser" value="1"<?= (int)$t['ter_ser'] === 1 ? ' checked' : '' ?><?= $dis ?>></td>
  <td style="text-align:center"><input form="<?= $f ?>" type="checkbox" name="ter_rcie" value="1"<?= (int)$t['ter_rcie'] === 1 ? ' checked' : '' ?><?= $dis ?>></td>
  <td>Z <?= $zs[term_calaix($t)] ?? '—' ?> <small>(calaix <?= term_calaix($t) ?>)</small></td>
  <td style="white-space:nowrap"><?php if (!$ro): ?><button form="<?= $f ?>">Guardar</button><?php endif; ?>
    <?php if ($c !== (int)$act['ter_cod']): ?><form method="post" class="inl"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><button name="assignar" value="<?= $c ?>" class="sec">Aquest dispositiu</button></form><?php endif; ?>
    <?php if (!$ro && count($lista) > 1): ?><form method="post" class="inl" onsubmit="return confirm('Esborrar el terminal <?= $c ?>?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><button name="esborrar" value="<?= $c ?>" class="bad">🗑</button></form><?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if ($ro): ?><tr><td colspan="9" class="ajuda">Els terminals d'aquesta botiga es configuren a l'<b>Oficina &gt; Empresa &gt; Terminal</b> (fitxa única de l'empresa). Aquí es poden consultar i dir quin és aquest aparell.</td></tr><?php else: ?>
<tr><td><form method="post" id="fn"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="orig" value="0"></form>
  <input form="fn" type="number" name="ter_cod" value="<?= (int)max(array_map(fn($t) => (int)$t['ter_cod'], $lista ?: [['ter_cod' => 0]])) + 1 ?>" min="1" max="99" style="width:64px"></td>
  <td><input form="fn" type="text" name="ter_nom" maxlength="20" placeholder="Nom" style="width:150px"></td>
  <td><input form="fn" type="text" name="ter_pc" maxlength="40" placeholder="nom a Windows/Android" style="width:150px"></td><td></td>
  <td><input form="fn" type="number" name="ter_cal" value="<?= (int)$mare['ter_cal'] ?>" min="1" max="99" style="width:64px"></td>
  <td style="text-align:center"><input form="fn" type="checkbox" name="ter_ser" value="1"></td>
  <td style="text-align:center"><input form="fn" type="checkbox" name="ter_rcie" value="1" checked></td><td></td>
  <td><button form="fn">+ Afegir terminal</button></td></tr><?php endif; ?>
</table>
<div class="ajuda">
<p><b>Botiga</b>: el número de botiga és el de Gestió &gt; Configuració Ticket (amb el que s'envia a la central). <b>Terminal</b>: cada dispositiu (ordinador, tauleta) que obre la Caixa. Es grava al tancament del Z.
<b>Calaix</b>: els terminals amb el mateix calaix comparteixen el Z; un terminal amb calaix propi té el seu Z i es tanca a part. El número de Z és únic per a tots.</p>
<p><b>Terminal mare</b>: és el servidor; envia i rep les dades de la central. <b>Sense Tancament de Caixa (1 Z)</b>, com al tpvwin: el terminal fa servir el Z del terminal mare i no pot tancar caixa ni canviar torn/calaix.</p>
<p>Per dir quin terminal és un dispositiu, obre aquesta pantalla des d'aquell dispositiu i toca <b>Aquest dispositiu</b>. Un aparell que encara no és cap terminal,
en entrar a la caixa ha de triar-ne un o donar-ne d'alta un de nou. Un terminal = un aparell: si un altre aparell l'agafa, el primer l'ha de tornar a triar.
A cada línia de tiquet queda el número de terminal; aquí es veu de quin aparell és (tipus, nom de l'ordinador, IP i darrera entrada).
El <b>nom de l'ordinador</b> s'escriu a mà: el navegador no el deixa llegir.</p>
</div></div>
<?php if ($tiTer): ?>
<div id="tImp" hidden>
 <div class="act">🖨 Impressores del terminal <b><?= h(term_txt()) ?></b> <small>(terminal <?= $tiTer ?> de l'Oficina)</small></div>
 <?php if ($tiAg === null): ?><p class="err">No s'han pogut llegir les impressores de l'Oficina.</p>
 <?php else: if (!$tiAg) echo '<p class="err">' . (!empty($tiTots)
     ? 'Aquest ordinador encara no té el programa «fleca360 Impressió» (o el seu nom d\'ordinador no és el de la fitxa del terminal a l\'Oficina › Empresa › Terminal): de moment tot surt per la finestra del navegador.'
     : 'Encara no hi ha cap ordinador amb el programa «fleca360 Impressió» (Oficina › Utilitats › Impressores): de moment tot surt per la finestra del navegador.') . '</p>'; ?>
 <table class="timp"><tr><th>Document</th><th>Impressora</th><th>Format</th><th>Còpies</th><th></th></tr>
 <?php foreach (TI_DOCS as $k => $nom): $s = $tiAs[$tiTer][$k] ?? null; $m = $s && (int)$s['agent'] ? $s : null; ?>
  <tr data-doc="<?= h($k) ?>"<?= $k === 'tpv_gen' ? ' class="gen"' : '' ?>><td><b><?= h($nom) ?></b><?= $k === 'tpv_gen' ? '<br><small>els documents que no en tenen fan servir aquesta</small>' : '' ?></td>
   <td><select class="simp"><?= $tiOpc($k) ?></select></td>
   <td><select class="smode"><option value="G"<?= ($m['mode'] ?? 'G') === 'G' ? ' selected' : '' ?>>Normal</option><option value="T"<?= ($m['mode'] ?? '') === 'T' ? ' selected' : '' ?>>Tiquet de text</option></select>
     <label class="lcal"<?= ($m['mode'] ?? '') === 'T' ? '' : ' hidden' ?>><input type="checkbox" class="ccal"<?= !empty($m['calaix']) ? ' checked' : '' ?>> calaix</label></td>
   <td><input type="number" class="cop" min="1" max="20" value="<?= (int)($m['copies'] ?? 1) ?>" style="width:60px"></td>
   <td class="iok"></td></tr>
 <?php endforeach; ?>
 </table>
 <p class="ajuda">Només val per a aquest terminal. Es desa en canviar-ho (✔). Les impressores dels ordinadors i les de «tots els aparells» es posen a l'Oficina › Utilitats › Impressores.</p>
 <?php endif; ?>
</div>
<style>.tcarp{display:flex;gap:3px;border-bottom:3px solid #8a5a1f;margin:8px 0 10px}.tcarp button{border:2px solid #8a5a1f;border-bottom:0;background:#f1e6d2;color:#000;font-size:18px;font-weight:700;padding:10px 18px;border-radius:8px 8px 0 0;cursor:pointer}
 .tcarp button.on{background:#fff;margin-bottom:-3px;border-bottom:3px solid #fff}
 .timp{width:100%}.timp select{font-size:16px;padding:6px;max-width:100%}.timp tr.gen td{background:#fff8ea}.timp .iok{color:#2e7d32;font-weight:700;white-space:nowrap}.timp .iok.ko{color:#b3261e}</style>
<script>
(function () {
  var tc = document.querySelector('.tcarp');
  var posa = function (id) { tc.querySelectorAll('button').forEach(function (b) { b.classList.toggle('on', b.dataset.t === id); });
    ['tTerm', 'tImp'].forEach(function (k) { document.getElementById(k).hidden = k !== id; }); try { history.replaceState(null, '', id === 'tImp' ? '#imp' : location.pathname); } catch (e) {} };
  tc.addEventListener('click', function (e) { var b = e.target.closest('button[data-t]'); if (b) posa(b.dataset.t); });
  if (location.hash === '#imp') posa('tImp');
  var csrf = <?= json_encode(csrf()) ?>, tb = document.querySelector('.timp'); if (!tb) return;
  tb.addEventListener('change', function (e) {
    var tr = e.target.closest('tr[data-doc]'); if (!tr) return;
    var mode = tr.querySelector('.smode').value, ok = tr.querySelector('.iok'); tr.querySelector('.lcal').hidden = mode !== 'T';
    var fd = new FormData(), d = { csrf: csrf, a: 'imp_desar', doc: tr.dataset.doc, v: tr.querySelector('.simp').value, mode: mode, copies: tr.querySelector('.cop').value, calaix: tr.querySelector('.ccal').checked ? 1 : '' };
    for (var k in d) fd.append(k, d[k]);
    ok.textContent = '…';
    fetch('terminals.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).catch(function () { return { error: 'Sense connexió' }; })
      .then(function (r) { ok.textContent = r.error ? '✗ ' + r.error : '✔'; ok.className = r.error ? 'iok ko' : 'iok'; if (!r.error) setTimeout(function () { ok.textContent = ''; }, 2500); });
  });
})();
</script>
<?php endif; ?>
</div>
<?php foot();
