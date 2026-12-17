<?php
// TIQUETS ANTERIORS (com TpvVert del tpvwin): els tiquets des de l'última Z tancada (= la Z oberta), l'últim triat.
// A l'esquerra la llista, a la dreta les línies del tiquet triat. Botons: ▲ ▼, IMPRIMIR i CLIENT (canviar el client del tiquet i del seu crèdit).
require __DIR__ . '/inc/app.php';
$ajax = isset($_GET['f']);
require_login($ajax);
if (!puede(22)) { if ($ajax) json_out(['error' => 'Sense permís.'], 403); header('Location: funciones.php?no=22'); exit; }
$zr = z_abierto(); $z = $zr ? (int)$zr['num_z'] : 0;
// 4.86 (l'usuari, captura de Centelles: la Caixa ensenyava la Z 545 i el Dia a dia de l'Oficina la Z 580 del tpvwin): com el Dia a dia
// (erpweb/botigues.php), si hi ha tiquets d'una Z MÉS NOVA que la Z oberta d'aquesta Caixa (botiga que encara treballa amb el tpvwin, o Z oberta
// vella de proves), es veu aquella. Els seus tiquets només es miren i s'imprimeixen: CLIENT i A CRÈDIT, només a la Z oberta d'aquesta Caixa.
// 4.87 (l'usuari: «necesito que estén todas las Z»): ◀ ▶ per anar a qualsevol Z de la botiga (?z=); per defecte la Z oberta si ja té tiquets,
// si no l'última amb tiquets
// 5.58: ?any= mira els tiquets d'un altre any; si aquest any encara no n'hi ha cap (1 de gener), surten els de l'any passat
$yT = any_consulta(); $zOb = $yT === any_ara() ? $z : 0; if (!$zOb) $z = 0; $zs = [];
if ($yT && !isset($_GET['any']) && !q1('SELECT 1 x FROM t21cab LIMIT 1')) { any_posa($yT - 1); if (q1('SELECT 1 x FROM t21cab LIMIT 1')) { $yT--; $z = $zOb = 0; } else any_torna(); }
$yQ = $yT ? '&any=' . $yT : '';
try { $zs = array_map(fn($r) => (int)$r['z'], q('SELECT DISTINCT tpv_z z FROM t21cab ORDER BY tpv_z DESC')); } catch (Throwable $e) { error_log('tpvweb anteriores z: ' . $e->getMessage()); }
if ($zOb && !in_array($zOb, $zs, true)) { array_unshift($zs, $zOb); rsort($zs); }
$zDem = (int)($_GET['z'] ?? 0);
if ($zDem && in_array($zDem, $zs, true)) $z = $zDem;
elseif ($zOb && !q1('SELECT 1 x FROM t21cab WHERE tpv_z = ? LIMIT 1', [$zOb]) && $zs) { foreach ($zs as $x) if ($x !== $zOb) { $z = $x; break; } }
if (!$z && $zs) $z = $zs[0];
$propia = $zOb && $z === $zOb;
if (!$propia) $zr = q1('SELECT * FROM t24cie WHERE num_z = ?', [$z]) ?: ['num_z' => $z];
$zi = array_search($z, $zs, true); $zAnt = $zi !== false && isset($zs[$zi + 1]) ? $zs[$zi + 1] : 0; $zSeg = $zi !== false && $zi > 0 ? $zs[$zi - 1] : 0;

if ($ajax) {
    $doc = (int)($_GET['doc'] ?? 0);
    if ($_GET['f'] !== 'lin' && !$propia) json_out(['error' => 'Aquest tiquet és del tpvwin (Z ' . $z . '): aquí només es pot mirar i imprimir.'], 400);
    $c = q1('SELECT tpv_doc, tpv_cli, tpv_fec, tpv_hor, tpv_cai, tpv_nom, tpv_tot, tpv_tot1, tpv_efe, tpv_can, tpv_cob FROM t21cab WHERE tpv_z = ? AND tpv_doc = ?', [$z, $doc]);
    if (!$c) json_out(['error' => 'Aquest tiquet no és de la Z oberta.'], 404);
    if ($_GET['f'] === 'lin') {
        $ls = q('SELECT tpv_art a, tpv_des d, tpv_can c, tpv_pre p, tpv_imp i FROM t21lin WHERE tpv_z = ? AND tpv_doc = ? ORDER BY tpv_num', [$z, $doc]); $pr = ['nom' => '', 'taula' => '', 'arts' => []];
        // 4.39 (l'usuari: «la línea de cafetería o cocina en color diferente»): què s'ha preparat, on, com i per a qui
        try { if (($B = feina_base()) !== '') $pr = tb_com_detall($B, (int)($_SESSION['tienda_cod'] ?? 0), $z, $doc, (string)$c['tpv_fec'], array_map('intval', array_column($ls, 'a'))); } catch (Throwable $e) { error_log('tpvweb anteriores prep: ' . $e->getMessage()); }
        json_out(['ok' => 1, 'ls' => $ls, 'nom' => $pr['nom'], 'taula' => $pr['taula'], 'arts' => (object)$pr['arts']]);
    }
    if ($_GET['f'] === 'cli' && $_SERVER['REQUEST_METHOD'] === 'POST') {         // CLIENT: canvia el client al tiquet, a les línies i al crèdit si en té
        csrf_check();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        if ((int)$c['tpv_cli'] === 1) json_out(['error' => 'Als VARIS no es pot canviar el client.'], 400);
        $nou = (int)($in['cli'] ?? 0); $cli = null;
        if ($nou) { $cli = q1('SELECT cli_cod, cli_nom FROM t12cli WHERE cli_cod = ?', [$nou]); if (!$cli) json_out(['error' => 'Client no trobat.'], 400); }
        $pdo = db(); $pdo->beginTransaction();
        try {
            ex('UPDATE t21cab SET tpv_cli = ? WHERE tpv_z = ? AND tpv_doc = ?', [$cli ? (int)$cli['cli_cod'] : null, $z, $doc]);
            ex('UPDATE t21lin SET tpv_cli = ? WHERE tpv_z = ? AND tpv_doc = ?', [$cli ? (int)$cli['cli_cod'] : null, $z, $doc]);
            $deu = q1('SELECT 1 x FROM ' . tcre() . ' WHERE g_numz = ? AND g_doc = ? AND g_fec = ?', [$z, $doc, $c['tpv_fec']]);
            if ($deu && !$cli) throw new RuntimeException('Aquest tiquet és fiat: ha de tenir un client.');
            if ($deu) ex('UPDATE ' . tcre() . ' SET g_cli = ?, g_nomc = ? WHERE g_numz = ? AND g_doc = ? AND g_fec = ?', [(int)$cli['cli_cod'], mb_substr((string)$cli['cli_nom'], 0, 30), $z, $doc, $c['tpv_fec']]);
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); json_out(['error' => $e instanceof RuntimeException ? $e->getMessage() : 'No s\'ha pogut desar.'], 400); }
        json_out(['ok' => 1, 'cli' => $cli ? (int)$cli['cli_cod'] : null, 'n' => $cli['cli_nom'] ?? '']);
    }
    if ($_GET['f'] === 'cre' && $_SERVER['REQUEST_METHOD'] === 'POST') {         // A CRÈDIT (TpvVert.BtnRecu): un tiquet cobrat en efectiu passa a fiat
        csrf_check();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $tot = round((float)($c['tpv_tot'] ?? $c['tpv_tot1'] ?? 0), 2);   // 4.95: només tpv_tot, com al tpvwin (l'usuari: «Oficina tendría de tener 167.98»)
        if ($c['tpv_cob'] !== null && (int)$c['tpv_cob'] !== 0) json_out(['error' => 'Només es pot passar a crèdit un tiquet cobrat en efectiu.'], 400);
        if ((float)$c['tpv_can'] < 0 || (float)$c['tpv_efe'] < $tot) json_out(['error' => 'Aquest tiquet no es va cobrar sencer en efectiu (encàrrec amb entrega a compte o devolució).'], 400);
        if ($tot <= 0) json_out(['error' => 'Un tiquet sense import no es pot fiar.'], 400);
        $cli = q1('SELECT cli_cod, cli_nom FROM t12cli WHERE cli_cod = ?', [(int)($in['cli'] ?? 0)]);
        if (!$cli) json_out(['error' => 'Tria el client que ho deu.'], 400);
        $efe = round(max(0.0, (float)($in['efe'] ?? 0)), 2);
        if ($efe >= $tot) json_out(['error' => 'Si paga tot el tiquet no és crèdit.'], 400);
        $resta = round($tot - $efe, 2);
        $tip = q1('SELECT g_des FROM t41tip WHERE g_cod = 1');
        $pdo = db(); $pdo->beginTransaction();
        try {
            if (q1('SELECT 1 x FROM ' . tcre() . ' WHERE g_numz = ? AND g_doc = ? AND g_fec = ?', [$z, $doc, $c['tpv_fec']])) throw new RuntimeException('Aquest tiquet ja és a crèdit.');
            ex('UPDATE t21cab SET tpv_efe = ?, tpv_can = ?, tpv_cob = 1, tpv_cli = ? WHERE tpv_z = ? AND tpv_doc = ?', [$efe, round($efe - $tot, 2), (int)$cli['cli_cod'], $z, $doc]);
            ex('UPDATE t21lin SET tpv_cli = ? WHERE tpv_z = ? AND tpv_doc = ?', [(int)$cli['cli_cod'], $z, $doc]);
            // la mateixa fila de crèdit que fa el cobrament amb CRÈDIT a la caixa (api.php cobrar)
            ex('INSERT INTO ' . tcre() . ' (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_tot, g_sal, g_any) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
               [$z, $doc, $c['tpv_fec'], $c['tpv_hor'], 1, mb_substr((string)($tip['g_des'] ?? 'CREDIT'), 0, 20), mb_substr('TIQ. ' . $doc . ' · ' . trim((string)$cli['cli_nom']), 0, 30), $resta, (int)$cli['cli_cod'],   // 2.95: número i nom, com a Moviments
                mb_substr((string)$cli['cli_nom'], 0, 30),
                (int)$c['tpv_cai'], mb_substr((string)$c['tpv_nom'], 0, 20), 2, $tot, $resta, es_multi() ? substr((string)$c['tpv_fec'], 0, 4) : (string)year()]);
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); error_log('tpvweb anteriores cre: ' . $e->getMessage()); json_out(['error' => $e instanceof RuntimeException ? $e->getMessage() : 'No s\'ha pogut desar.'], 400); }
        json_out(['ok' => 1, 'cli' => (int)$cli['cli_cod'], 'n' => (string)$cli['cli_nom'], 'cob' => (string)($tip['g_des'] ?? 'CREDIT'), 'resta' => $resta]);
    }
    // 5.41 (14/12/2026, l'usuari: «también se tendría de poder modificar el pago de un ticket anterior por equivocación, solo la encargada
    // y con contraseña»): CANVIAR PAGAMENT d'un tiquet de la Z oberta cobrat sencer amb UNA forma (efectiu, targeta o una altra del cobrament).
    // Cal la contrasenya d'una encarregada (permís «FUNCIONES - CERRAR CAJA», nº 6) o la llave maestra. Efectiu → forma: tpv_efe 0 i moviment
    // g_pag 'T' del total; forma → efectiu: s'esborra el moviment; forma → forma: el moviment canvia de forma. Crèdit, «tiquet a 0», mixtos,
    // encàrrecs amb entrega a compte i devolucions, no. Queda al registre d'activitat (qui, de què a què).
    if ($_GET['f'] === 'pag' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $cla = trim((string)($in['clave'] ?? ''));
        if ($cla === '') json_out(['error' => "Cal la contrasenya de l'encarregada."], 403);
        if (freno_bloqueado('cod') && !desbloquear_maestra($cla)) json_out(['error' => 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.'], 429);
        $qui = null; $quiN = 'llave maestra';
        if (!es_maestra($cla)) {
            caixers_oficina();   // botiga directa: contrasenyes i permisos de l'Oficina
            foreach (q('SELECT g_cod, g_des, g_cla, g_acc FROM t13tra WHERE g_baja IS NULL AND g_cla IS NOT NULL AND g_cla <> ?', ['']) as $t)
                if (seg_clau_igual((string)$t['g_cla'], $cla) && substr(perm_acc($t['g_acc']), 5, 1) === 'S') { $qui = (int)$t['g_cod']; $quiN = trim((string)$t['g_des']); break; }
            if ($qui === null) { freno_fallo('cod'); usleep(700000); json_out(['error' => "Contrasenya incorrecta o sense permís (només l'encarregada: permís «Tancar caixa»)."], 403); }
        }
        $tot = round((float)($c['tpv_tot'] ?? 0), 2);
        $vell = (int)($c['tpv_cob'] ?? 0); $efe = round((float)$c['tpv_efe'], 2);
        if ($tot <= 0) json_out(['error' => 'Només els tiquets amb import positiu (les devolucions, no).'], 400);
        $formes = []; foreach (q('SELECT g_cod, g_des, g_tip, g_cli, g_val FROM t41tip WHERE g_cobt = 1') as $f) $formes[(int)$f['g_cod']] = $f;
        if ($vell === 0) { if ($efe < $tot - 0.004) json_out(['error' => 'Aquest tiquet no es va cobrar sencer en efectiu (encàrrec amb entrega a compte).'], 400); }
        else {
            if ($vell === 1 || !isset($formes[$vell]) || (int)$formes[$vell]['g_val'] === 1) json_out(['error' => 'Aquest tiquet és a crèdit o a 0: no es pot canviar aquí.'], 400);
            if ($efe > 0.004) json_out(['error' => 'Aquest tiquet es va pagar una part en efectiu i una part amb ' . trim((string)$formes[$vell]['g_des']) . ': no es pot canviar.'], 400);
        }
        $nou = (int)($in['cob'] ?? 0);
        if ($nou === $vell) json_out(['error' => 'Ja està cobrat així.'], 400);
        if ($nou !== 0 && ($nou === 1 || !isset($formes[$nou]) || (int)$formes[$nou]['g_val'] === 1 || ((int)$formes[$nou]['g_cli'] === 1 && !$c['tpv_cli'])))
            json_out(['error' => 'Aquesta forma de cobrament no es pot triar aquí (crèdit: botó A CRÈDIT).'], 400);
        $nomV = $vell ? trim((string)$formes[$vell]['g_des']) : 'Efectiu'; $nomN = $nou ? trim((string)$formes[$nou]['g_des']) : 'Efectiu';
        $pdo = db(); $pdo->beginTransaction();
        try {
            if ($vell) ex("DELETE FROM t42mov WHERE g_numz = ? AND g_doc = ? AND g_cod = ? AND g_pag = 'T'", [$z, $doc, $vell]);
            if ($nou) {
                $cl = $c['tpv_cli'] ? q1('SELECT cli_nom FROM t12cli WHERE cli_cod = ?', [(int)$c['tpv_cli']]) : null; $nomCli = trim((string)($cl['cli_nom'] ?? ''));
                ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_pag) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$z, $doc, $c['tpv_fec'], substr((string)$c['tpv_hor'], 0, 5), $nou, mb_substr($nomN, 0, 20), mb_substr('TIQ. ' . $doc . ($nomCli !== '' ? ' · ' . $nomCli : ''), 0, 30), $tot,
                    $c['tpv_cli'] ? (int)$c['tpv_cli'] : null, $nomCli !== '' ? mb_substr($nomCli, 0, 30) : null, (int)$c['tpv_cai'], mb_substr((string)$c['tpv_nom'], 0, 20), (int)$formes[$nou]['g_tip'], 'T']);
            }
            ex('UPDATE t21cab SET tpv_efe = ?, tpv_can = 0, tpv_cob = ? WHERE tpv_z = ? AND tpv_doc = ?', [$nou ? 0 : $tot, $nou ?: null, $z, $doc]);
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); error_log('tpvweb anteriores pag: ' . $e->getMessage()); json_out(['error' => "No s'ha pogut desar."], 400); }
        registre_tpv('canvi_pagament', mb_substr('Z ' . $z . ' tiquet ' . $doc . ' (' . number_format($tot, 2, ',', '.') . ' €): ' . $nomV . ' → ' . $nomN . ' · ' . $quiN, 0, 255), $qui);
        json_out(['ok' => 1, 'cob' => $nou ? $nomN : '', 'de' => $nomV]);
    }
    json_out(['error' => 'Petició no vàlida.'], 400);
}
$formesPag = [];   // 5.41: les formes que es poden triar a CANVIAR PAGAMENT
try { foreach (q('SELECT g_cod, g_des, g_cli FROM t41tip WHERE g_cobt = 1 AND g_cod <> 1 AND COALESCE(g_val, 0) <> 1 ORDER BY g_cod') as $f) $formesPag[] = ['c' => (int)$f['g_cod'], 'n' => trim((string)$f['g_des']), 'cli' => (int)$f['g_cli']]; } catch (Throwable $e) { error_log('tpvweb anteriores formes: ' . $e->getMessage()); }

// 4.86 (l'usuari, captura de la botiga 5: «no me sale la información correcta, tendría de salir igual que en el día a día, solo que el cerrar
// caja no ha de ver el total»): el total del tiquet com al Dia a dia de l'Oficina (tpv_tot + tpv_tot1: els tiquets del tpvwin/FACWIN en porten
// a les dues), la data de començament de la Z (si la Z no en té, la del primer tiquet) i SENSE la suma de la caixa a dalt
$tics = $z ? q('SELECT h.tpv_doc d, h.tpv_fec f, h.tpv_hor h, h.tpv_nom nom, h.tpv_cli cli, c.cli_nom clin, t.g_des cob, COALESCE(h.tpv_tot, h.tpv_tot1, 0) tot FROM t21cab h
                LEFT JOIN t12cli c ON c.cli_cod = h.tpv_cli LEFT JOIN t41tip t ON t.g_cod = h.tpv_cob WHERE h.tpv_z = ? ORDER BY h.tpv_doc', [$z]) : [];
$desde = '';
if ($zr && trim((string)($zr['num_fec'] ?? '')) !== '') $desde = fecha_es($zr['num_fec']) . ' ' . substr((string)($zr['num_hor'] ?? ''), 0, 5);
elseif ($tics) { $p = $tics[0]; foreach ($tics as $x) if ((string)$x['f'] . (string)$x['h'] < (string)$p['f'] . (string)$p['h']) $p = $x; $desde = ($p['f'] ? fecha_es($p['f']) : '') . ' ' . substr((string)$p['h'], 0, 5); }
$dies = count(array_unique(array_filter(array_map(fn($x) => (string)$x['f'], $tics))));   // més d'un dia a la Z oberta: es veu la data a cada tiquet
$tornar = (string)($_SESSION['menu'] ?? 'funciones.php');
head('Tiquets anteriors', 'funciones.php', true, true);
?>
<style>
.ant{display:grid;grid-template-columns:minmax(300px,1fr) minmax(300px,1.2fr) 150px;gap:10px;height:calc(100vh - 90px);min-height:420px}
.ant h1{grid-column:1/-1;margin:0;font-size:22px;display:flex;flex-wrap:wrap;align-items:center;gap:6px 10px}
.ant .znav{display:inline-flex;gap:6px;align-items:center;margin-left:auto}.ant .znav .btn,.ant .znav select{font-size:17px;padding:6px 12px;color:#000;font-weight:700}
.ant .ll{overflow:auto;border:1px solid #bbb;background:#ffffe8}
.ant table{width:100%;border-collapse:collapse}
.ant th{position:sticky;top:0;background:#a0522d;color:#fff;padding:6px;text-align:left}
.ant td{padding:8px 6px;border-bottom:1px solid #e3dcc0;font-size:16px}
.ant .n{text-align:right;font-variant-numeric:tabular-nums}
.ant #tics tr{cursor:pointer}.ant #tics tr.on td{background:#d96c00;color:#fff}
.ant #lins tr.pr td{background:var(--c);color:#000}
.ant .cap{padding:6px 8px;background:#fff;border-bottom:1px solid #ddd;font-size:15px}
.ant .det{display:flex;flex-direction:column;border:1px solid #bbb;background:#fff;min-height:0}
.ant .det .ll{flex:1;border:0}
.ant .det tfoot td{font-weight:700;font-size:19px;border-top:2px solid #a0522d}
.ant .bts{display:flex;flex-direction:column;gap:8px}
.ant .bts button,.ant .bts a{font-size:18px;padding:14px 6px;text-align:center;font-weight:700}
.ant .bts .sp{flex:1}
.ant-cli{display:none;position:fixed;inset:0;background:#0007;align-items:center;justify-content:center;z-index:5}
.ant-cli .box{background:#fff;padding:16px 20px;border-radius:8px;width:min(520px,94vw);max-height:86vh;overflow:auto}
.ant-cli input{width:100%;font-size:20px}
.ant-cli button.mrow{display:block;width:100%;text-align:left;margin:4px 0;font-size:17px}
@media (max-width:800px){.ant{grid-template-columns:1fr;height:auto}.ant .ll{max-height:45vh}}
</style>
<div class="ant" data-csrf="<?= h(csrf()) ?>">
 <h1>TIQUETS ANTERIORS · Z <?= $z ?: '—' ?><?= $propia ? '' : ' <span style="font-size:15px;color:#7a4b00">(només mirar)</span>' ?> <?php // 4.87: ◀ ▶ totes les Z ?>
  <span class="znav"><?php if ($yT) { ?><select onchange="location.href='anteriores.php?any='+this.value" title="Any"><?php for ($y = (int)date('Y'); $y >= 2024; $y--) echo '<option value="' . $y . '"' . ($y === $yT ? ' selected' : '') . '>' . $y . '</option>'; ?></select><?php } ?><?= $zAnt ? '<a class="btn" href="anteriores.php?z=' . $zAnt . $yQ . '" title="Z anterior">◀ Z ' . $zAnt . '</a>' : '' ?><?php if (count($zs) > 1): ?><select onchange="location.href='anteriores.php?z='+this.value+'<?= h($yQ) ?>'" title="Totes les Z"><?php foreach ($zs as $x) echo '<option value="' . $x . '"' . ($x === $z ? ' selected' : '') . '>Z ' . $x . ($x === $zOb ? ' (oberta)' : '') . '</option>'; ?></select><?php endif; ?><?= $zSeg ? '<a class="btn" href="anteriores.php?z=' . $zSeg . $yQ . '" title="Z següent">Z ' . $zSeg . ' ▶</a>' : '' ?></span> <small style="font-weight:400;font-size:15px;color:#555"><?= $zr ? ($desde !== '' ? 'des del ' . h(trim($desde)) . ' · ' : '') . count($tics) . ' tiquets' : 'No hi ha cap Z oberta.' ?></small></h1>
 <div class="ll" id="llista" tabindex="0"><table><thead><tr><th class="n">Núm.</th><th><?= $dies > 1 ? 'Dia / hora' : 'Hora' ?></th><th>Dependenta</th><th>Cobrament</th><th class="n">Total</th></tr></thead><tbody id="tics">
 <?php foreach ($tics as $i => $t) echo '<tr data-i="' . $i . '"><td class="n">' . (int)$t['d'] . '</td><td>' . ($dies > 1 && $t['f'] ? h(date('d/m', strtotime((string)$t['f']))) . ' ' : '') . h(substr((string)$t['h'], 0, 5)) . '</td><td>' . h($t['nom']) . '</td><td>' . h($t['cob'] ?: 'Efectiu') . '</td><td class="n">' . number_format((float)$t['tot'], 2, ',', '.') . '</td></tr>';
 if (!$tics) echo '<tr><td colspan="5">No hi ha tiquets des de l\'última Z tancada.</td></tr>'; ?>
 </tbody></table></div>
 <div class="det"><div class="cap" id="cap"></div><div class="ll"><table><thead><tr><th>Article</th><th class="n">Quant.</th><th class="n">Preu</th><th class="n">Import</th></tr></thead><tbody id="lins"></tbody><tfoot><tr><td colspan="3">TOTAL</td><td class="n" id="tot"></td></tr></tfoot></table></div></div>
 <div class="bts">
  <button type="button" id="bAmunt">▲</button><button type="button" id="bAvall">▼</button>
  <button type="button" id="bImp">🖨 IMPRIMIR</button><button type="button" id="bCli"<?= $propia ? '' : ' hidden' ?>>👥 CLIENT</button><button type="button" id="bCre"<?= $propia ? '' : ' hidden' ?>>💳 A CRÈDIT</button><button type="button" id="bPag"<?= $propia ? '' : ' hidden' ?>>💶 CANVIAR PAGAMENT</button>
  <span class="sp"></span><a class="btn bad" href="<?= h($tornar) ?>">🚪 SORTIR</a>
 </div>
</div>
<div class="ant-cli" id="mCli"><div class="box"><h2 style="margin:0 0 8px" id="cliTit"></h2>
 <div id="creDades" style="display:none;margin-bottom:8px;font-size:17px">Total del tiquet: <b id="creTot"></b><br>
  <label>Paga ara en efectiu: <input id="creEfe" inputmode="decimal" style="width:120px;font-size:20px;text-align:right" value="0"> €</label><br>
  <span id="creCli"></span></div>
 <input id="cliQ" placeholder="Nom, codi o telèfon" autocomplete="off" data-tecflot><div id="cliRes"></div><?php // 3.74: teclat flotant en tocar-la (tàctils) ?>
 <p><button type="button" id="creOk" style="display:none">✔ PASSAR A CRÈDIT</button> <button type="button" class="sec" id="cliNo">Sense client</button> <button type="button" class="sec" id="cliX">Cancel·lar</button></p></div></div>
<?php // 5.41: CANVIAR PAGAMENT (només l'encarregada, amb contrasenya) ?>
<div class="ant-cli" id="mPag"><div class="box" style="color:#000"><h2 style="margin:0 0 6px" id="pagTit"></h2>
 <p style="margin:4px 0 8px;font-size:17px" id="pagAra"></p><p style="margin:0 0 4px">Com s'ha pagat de veritat?</p><div id="pagFormes"></div>
 <p id="pagAvis" style="display:none;background:#fff3cd;border:1px solid #e0b000;padding:8px;font-size:16px"></p>
 <label style="display:block;margin-top:8px;font-size:17px">Contrasenya de l'encarregada<input id="pagCla" class="pwd" inputmode="numeric" autocomplete="off" style="font-size:22px"></label>
 <p id="pagErr" class="err" style="color:#b00020;font-weight:700"></p>
 <p><button type="button" id="pagOk">✔ CANVIAR</button> <button type="button" class="sec" id="pagX">Cancel·lar</button></p></div></div>
<style>#pagFormes button{display:block;width:100%;text-align:left;margin:4px 0;font-size:19px;padding:10px 12px;color:#000;background:#f3efe4;border:2px solid #bbb;border-radius:8px}#pagFormes button.on{background:#c8e9cb;border-color:#2e7d32;font-weight:700}#pagFormes button:disabled{opacity:.4}</style>
<script>
(function () {
  var T = <?= json_encode($tics, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>, sel = -1, req = 0, CSRF = document.querySelector('.ant').dataset.csrf;
  var $ = function (i) { return document.getElementById(i); };
  var eu = function (v) { return (+v || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  function cap(t) { return '<b>T ' + t.d + (t.avis ? ' ' + esc(t.avis) : '') + '</b> · ' + esc(t.h) + ' · ' + esc(t.nom) + ' · ' + esc(t.cob || 'Efectiu') + '<br>Client: <b>' + (t.cli ? esc(t.clin || '') + ' #' + t.cli : '—') + '</b>'; }
  function tria(i) {
    if (i < 0 || i >= T.length) return;
    sel = i; var t = T[i];
    document.querySelectorAll('#tics tr.on').forEach(function (r) { r.classList.remove('on'); });
    var tr = document.querySelector('#tics tr[data-i="' + i + '"]'); if (tr) { tr.classList.add('on'); tr.scrollIntoView({block: 'nearest'}); }
    $('cap').innerHTML = cap(t); $('tot').textContent = eu(t.tot) + ' €'; $('lins').innerHTML = '';
    var n = ++req;
    fetch('anteriores.php?f=lin<?= $yQ ?>&z=<?= $z ?>&doc=' + t.d).then(function (r) { return r.json(); }).then(function (j) {
      if (n !== req) return;
      if (!j.error && (j.nom || j.taula)) { t.avis = j.nom; $('cap').innerHTML = cap(t) + (j.taula ? '<br>🍽 Mesa <b>' + esc(j.taula) + '</b>' : ''); }   // 4.40: el nom, al costat del número
      $('lins').innerHTML = j.error ? '<tr><td colspan="4">' + esc(j.error) + '</td></tr>' : j.ls.map(function (l) {
        var x = j.arts[l.a];
        return '<tr' + (x ? ' class="pr" style="--c:' + x.col + '"' : '') + '><td>' + esc(l.d) + (x ? '<br><small><b>' + esc(x.p) + '</b>' + (x.f === 1 ? ' ✔ hecho' : x.f === 0 ? ' ⏳ por hacer' : '') + (x.n.length ? ' · ✎ ' + esc(x.n.join(' / ')) : '') + '</small>' : '') + '</td><td class="n">' + (+l.c).toLocaleString('es-ES', {maximumFractionDigits: 3}) + '</td><td class="n">' + eu(l.p) + '</td><td class="n">' + eu(l.i) + '</td></tr>';
      }).join('');
    }).catch(function () { if (n === req) $('lins').innerHTML = '<tr><td colspan="4">Sense connexió amb el servidor.</td></tr>'; });
  }
  $('tics').onclick = function (e) { var r = e.target.closest('[data-i]'); if (r) tria(+r.dataset.i); };
  $('bAmunt').onclick = function () { tria(sel - 1); }; $('bAvall').onclick = function () { tria(sel + 1); };
  $('llista').onkeydown = function (e) {
    var k = {ArrowDown: 1, ArrowUp: -1, PageDown: 10, PageUp: -10}[e.key]; if (!k || !T.length) return;
    e.preventDefault(); tria(Math.max(0, Math.min(T.length - 1, sel + k)));
  };
  $('bImp').onclick = function () { if (sel >= 0) window.open('ticket.php?z=<?= $z ?><?= $yQ ?>&doc=' + T[sel].d + '&print=1', '_blank'); };
  // CLIENT: canviar el client del tiquet triat
  var tm, modeCre = false, creCli = null;
  function obre(cre) {
    modeCre = cre; var t = T[sel];
    $('cliTit').textContent = (cre ? 'A CRÈDIT · tiquet ' : 'Client del tiquet ') + t.d;
    $('creDades').style.display = $('creOk').style.display = cre ? '' : 'none'; $('cliNo').style.display = cre ? 'none' : '';
    creCli = cre && t.cli && +t.cli !== 1 ? {c: +t.cli, n: t.clin || ''} : null; pintaCre();
    $('creTot').textContent = eu(t.tot) + ' €'; $('creEfe').value = '0';
    $('cliQ').value = ''; $('cliRes').innerHTML = ''; $('mCli').style.display = 'flex'; setTimeout(function () { $('cliQ').focus(); }, 50);
  }
  function pintaCre() { $('creCli').innerHTML = 'Client que ho deu: <b>' + (creCli ? esc(creCli.n) + ' #' + creCli.c : '— (busca\'l a sota)') + '</b>'; }
  $('bCli').onclick = function () {
    if (sel < 0) return; if (+T[sel].cli === 1) { alert('Als VARIS no es pot canviar el client.'); return; }
    obre(false);
  };
  $('bCre').onclick = function () {
    if (sel < 0) return; var t = T[sel];
    if (t.cob) { alert('Només es pot passar a crèdit un tiquet cobrat en efectiu.'); return; }
    obre(true);
  };
  $('creOk').onclick = function () {
    var t = T[sel], efe = parseFloat(String($('creEfe').value).replace(',', '.')) || 0;
    if (!creCli) { alert('Tria el client que ho deu.'); $('cliQ').focus(); return; }
    f360Pregunta('Passar a crèdit el tiquet ' + t.d + ': ' + creCli.n + ' deu ' + eu(t.tot - efe) + ' €. És correcte?').then(function (si) { if (!si) return;
    fetch('anteriores.php?f=cre&z=<?= $z ?>&doc=' + t.d, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({cli: creCli.c, efe: efe})})
      .then(function (r) { return r.json(); }).then(function (j) {
        if (j.error) { alert(j.error); return; }
        t.cli = j.cli; t.clin = j.n; t.cob = j.cob; $('mCli').style.display = 'none'; $('cap').innerHTML = cap(t);
        var tr = document.querySelector('#tics tr[data-i="' + sel + '"] td:nth-child(4)'); if (tr) tr.textContent = j.cob;
      }).catch(function () { alert('Sense connexió amb el servidor.'); });
    });
  };
  $('cliX').onclick = function () { $('mCli').style.display = 'none'; };
  $('cliQ').oninput = function () { clearTimeout(tm); tm = setTimeout(function () {
    fetch('api.php?a=clientes&q=' + encodeURIComponent($('cliQ').value)).then(function (r) { return r.json(); }).then(function (r) {
      $('cliRes').innerHTML = (r || []).map(function (c) { return '<button type="button" class="mrow sec" data-c="' + c.c + '" data-n="' + esc(c.n) + '">' + esc(c.n) + ' <small>#' + c.c + '</small></button>'; }).join('') || '<p>Cap client.</p>';
    });
  }, 250); };
  function posa(cli) {
    var t = T[sel];
    fetch('anteriores.php?f=cli&z=<?= $z ?>&doc=' + t.d, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({cli: cli})})
      .then(function (r) { return r.json(); }).then(function (j) {
        if (j.error) { alert(j.error); return; }
        t.cli = j.cli; t.clin = j.n; $('mCli').style.display = 'none'; $('cap').innerHTML = cap(t);
      }).catch(function () { alert('Sense connexió amb el servidor.'); });
  }
  $('cliRes').onclick = function (e) {
    var b = e.target.closest('[data-c]'); if (!b) return;
    if (modeCre) { creCli = {c: +b.dataset.c, n: b.dataset.n}; pintaCre(); $('cliRes').innerHTML = ''; $('cliQ').value = ''; return; }
    posa(+b.dataset.c);
  };
  $('cliNo').onclick = function () { posa(0); };
  // 5.41: CANVIAR PAGAMENT · efectiu ↔ targeta ↔ altres formes, amb la contrasenya de l'encarregada (o la llave maestra)
  var F = <?= json_encode($formesPag, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>, pagSel = null;
  var esTarg = function (n) { return /targ|tarj|card|visa|dat[àa]f|tpv/i.test(n || ''); };
  $('bPag').onclick = function () {
    if (sel < 0) return; var t = T[sel];
    if (!(+t.tot > 0)) { alert('Només els tiquets amb import positiu (les devolucions, no).'); return; }
    var ara = String(t.cob || 'Efectiu').trim();
    $('pagTit').textContent = 'CANVIAR PAGAMENT · tiquet ' + t.d + ' · ' + eu(t.tot) + ' €';
    $('pagAra').innerHTML = 'Ara està cobrat amb: <b>' + esc(ara) + '</b>';
    var l = [{c: 0, n: 'Efectiu'}].concat(F);
    $('pagFormes').innerHTML = l.map(function (f) {
      var no = f.n === ara || (f.cli && !(t.cli && +t.cli !== 1));
      return '<button type="button" data-c="' + f.c + '"' + (no ? ' disabled' : '') + '>' + (f.c ? '💳 ' : '💶 ') + esc(f.n) + (f.n === ara ? ' (ara)' : f.cli && no ? ' (cal client)' : '') + '</button>';
    }).join('');
    pagSel = null; $('pagAvis').style.display = 'none'; $('pagErr').textContent = ''; $('pagCla').value = '';
    $('mPag').style.display = 'flex';
  };
  $('pagFormes').onclick = function (e) {
    var b = e.target.closest('[data-c]'); if (!b || b.disabled) return; pagSel = +b.dataset.c;
    $('pagFormes').querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
    var t = T[sel], ara = String(t.cob || 'Efectiu').trim(), nou = b.textContent.replace(/^\S+\s/, ''), av = '';
    if (esTarg(ara)) av = '⚠ Si es va cobrar amb el DATÀFON, la targeta continua cobrada: això només canvia com està apuntat el tiquet.';
    if (pagSel === 0) av += (av ? '<br>' : '') + '💶 El tiquet passa a efectiu: a la caixa hi haurà d\'haver ' + eu(t.tot) + ' € més.';
    else if (ara === 'Efectiu') av += (av ? '<br>' : '') + '💶 A la caixa hi haurà ' + eu(t.tot) + ' € menys d\'efectiu.';
    $('pagAvis').innerHTML = av; $('pagAvis').style.display = av ? '' : 'none';
    $('pagErr').textContent = ''; setTimeout(function () { $('pagCla').focus(); }, 30);
  };
  $('pagX').onclick = function () { $('mPag').style.display = 'none'; };
  $('pagCla').onkeydown = function (e) { if (e.key === 'Enter') $('pagOk').click(); };
  $('pagOk').onclick = function () {
    var t = T[sel]; if (pagSel === null) { $('pagErr').textContent = 'Toca com s\'ha pagat.'; return; }
    var cla = $('pagCla').value.trim(); if (!cla) { $('pagErr').textContent = 'Escriu la contrasenya de l\'encarregada.'; $('pagCla').focus(); return; }
    $('pagOk').disabled = true;
    fetch('anteriores.php?f=pag&z=<?= $z ?>&doc=' + t.d, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({cob: pagSel, clave: cla})})
      .then(function (r) { return r.json(); }).then(function (j) {
        $('pagOk').disabled = false;
        if (j.error) { $('pagErr').textContent = j.error; $('pagCla').value = ''; $('pagCla').focus(); return; }
        t.cob = j.cob; $('mPag').style.display = 'none'; $('cap').innerHTML = cap(t);
        var td = document.querySelector('#tics tr[data-i="' + sel + '"] td:nth-child(4)'); if (td) td.textContent = j.cob || 'Efectiu';
        alert('Tiquet ' + t.d + ': ' + j.de + ' → ' + (j.cob || 'Efectiu') + '. Fet.');
      }).catch(function () { $('pagOk').disabled = false; $('pagErr').textContent = 'Sense connexió amb el servidor.'; });
  };
  if (T.length) tria(T.length - 1);               // com el tpvwin: es comença per l'últim tiquet
  $('llista').focus();
})();
</script>
<?php foot();
