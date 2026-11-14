<?php
require __DIR__ . '/inc/app.php'; require_login();
$zr = q1('SELECT num_z FROM t23sal LIMIT 1'); $zAct = (int)($zr['num_z'] ?? 0);
$x = $_GET['x'] ?? ''; $msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acc = $_POST['acc'] ?? '';
    if ($acc === 'parking') {
        ex('DELETE FROM t22plin WHERE tpv_z = ? AND tpv_doc = ?', [(int)$_POST['z'], (int)$_POST['doc']]); ex('DELETE FROM t22pcab WHERE tpv_z = ? AND tpv_doc = ?', [(int)$_POST['z'], (int)$_POST['doc']]);
        $msg = 'Ticket aparcado anulado.';
    } elseif ($acc === 'pres') {
        ex('UPDATE t13tra SET g_act = 0 WHERE g_cod = ?', [(int)$_POST['cod']]);
        $msg = 'Listo: salió sin registrar horas en el control de presencia.';
    } elseif ($acc === 'enc') {
        $d = (int)$_POST['doc']; $e = q1("SELECT tpv_efe, tpv_tic FROM t71enc WHERE tpv_doc = ?", [$d]);
        $mov = q1("SELECT 1 x FROM t42mov WHERE g_numz = ? AND g_doc = ? AND g_any = 'E'", [$zAct, $d]);
        if (!$e || trim((string)$e['tpv_tic']) !== '') $msg = 'Ese encargo ya no está pendiente.';
        elseif ((float)$e['tpv_efe'] > 0 && !$mov) $msg = 'Ese encargo tiene dinero a cuenta de un Z anterior: devuélvelo primero con Moviment (salida) y vuelve a anularlo.';
        else {
            $pdo = db(); $pdo->beginTransaction();
            try {
                if ($mov) ex("DELETE FROM t42mov WHERE g_numz = ? AND g_doc = ? AND g_any = 'E'", [$zAct, $d]);
                ex('DELETE FROM t71encl WHERE tpv_doc = ?', [$d]); ex('DELETE FROM t71enc WHERE tpv_doc = ?', [$d]);
                $pdo->commit(); $msg = 'Encargo ' . $d . ' anulado' . ($mov ? ' (se ha quitado también lo entregado a cuenta de este Z).' : '.');
            } catch (Throwable $e2) { $pdo->rollBack(); $msg = 'Error: ' . $e2->getMessage(); }
        }
    } elseif ($acc === 'mov') {
        ex('DELETE FROM t42mov WHERE g_numz = ? AND g_hor = ? AND g_cod = ? AND g_imp = ? AND g_doc IS NULL AND g_pag IS NULL AND g_tip IN (0,1)', [$zAct, $_POST['hor'], (int)$_POST['cod'], (float)$_POST['imp']]);
        $msg = 'Movimiento anulado: el saldo de caja se ha recalculado.';
    } elseif ($acc === 'cred') {
        $m = q1("SELECT * FROM t42mov WHERE g_numz = ? AND g_pag = 'C' AND g_doc = ? AND g_nom = ? AND g_imp = ? AND g_hor = ?", [$zAct, (int)$_POST['doc'], $_POST['nom'], (float)$_POST['imp'], $_POST['hor']]);
        if (!$m || !preg_match('#\d{2}/\d{2}/(\d{4}) Z (\d+) TIQ\. (\d+)#', (string)$m['g_nom'], $p)) $msg = 'No se encontró el cobro.';
        else {
            $n = q1("SELECT COUNT(*) n FROM t42mov WHERE g_numz = ? AND g_pag = 'C' AND g_nom = ?", [$zAct, $m['g_nom']]);
            $cr = q1('SELECT g_pag, g_sal FROM ' . tcre() . ' WHERE g_numz = ? AND g_doc = ? AND g_any = ?', [(int)$p[2], (int)$p[3], $p[1]]);
            if ((int)$n['n'] > 1) $msg = 'Ese ticket tiene varios cobros en este Z; anula primero los otros desde Moviments.';
            elseif (!$cr) $msg = 'No se encontró el crédito original.';
            else {
                $pdo = db(); $pdo->beginTransaction();
                try {
                    if ($cr['g_pag'] === 'C') ex('UPDATE ' . tcre() . ' SET g_pag = NULL WHERE g_numz = ? AND g_doc = ? AND g_any = ?', [(int)$p[2], (int)$p[3], $p[1]]);
                    else ex('UPDATE ' . tcre() . ' SET g_sal = ? WHERE g_numz = ? AND g_doc = ? AND g_any = ?', [round((float)$cr['g_sal'] + (float)$m['g_imp'], 2), (int)$p[2], (int)$p[3], $p[1]]);
                    ex("DELETE FROM t42mov WHERE g_numz = ? AND g_pag = 'C' AND g_nom = ? AND g_imp = ? AND g_hor = ?", [$zAct, $m['g_nom'], (float)$m['g_imp'], $m['g_hor']]);
                    $pdo->commit(); $msg = 'Cobro anulado: el crédito vuelve a estar pendiente.';
                } catch (Throwable $e) { $pdo->rollBack(); $msg = 'Error: ' . $e->getMessage(); }
            }
        }
    }
}
head('Utilitats', 'utilidades.php', true);
$tiles = [
    ['ANUL.LAR CREDIT COBRAT', '💰', '?x=cred'], ['SALIR SIN CONTROL PRESENCIA', '🚶', '?x=pres'], ['ANUL.LAR ENCARRECS', '📝', '?x=enc'], ['ANUL.LAR MISSATGE', '🟧', null],
    ['ANUL.LAR TASQUES', '📅', null], ['ANUL.LAR PENDENT PER COBRAR/PARKING', '🎫', '?x=parking'], ['ALTA CLIENTS CODI', '🧑‍🤝‍🧑', 'clientes.php'], ['INICIA MAGATZEM', '📄', null],
    ['Nº Z/DEVOLUCION', '🅩', null], ['IMPRESORA ARTICLE', '🖨️', null], ['BORRAR ARXIUS', '🗑️', null], ['ANUL.LAR MOVIMENTS', '👛', '?x=mov'],
];
echo '<style>.ft{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;max-width:980px;margin:0 auto}.ft a,.ft div.t{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;min-height:100px;padding:8px;background:linear-gradient(#fff,#ece6d8);border:1px solid #b9b19c;border-radius:4px;color:#1d2fd0;font-weight:700;font-size:12px;text-align:center;text-decoration:none}.ft .ic{font-size:32px}.ft .off{opacity:.38;pointer-events:none;filter:grayscale(.6)}.ft .sal{grid-column:4}@media(max-width:700px){.ft{grid-template-columns:repeat(2,1fr)}.ft .sal{grid-column:2}}</style>';
echo '<h1 style="text-align:center;color:#1d2fd0">UTILITATS</h1>';
if ($msg) echo '<p style="background:#fff3cd;padding:8px;border-radius:8px;max-width:980px;margin:0 auto 10px">' . h($msg) . '</p>';
$f = function (string $acc, array $campos, string $txt) { echo '<form method="post" style="display:inline"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="acc" value="' . $acc . '">'; foreach ($campos as $k => $v) echo '<input type="hidden" name="' . $k . '" value="' . h($v) . '">'; echo '<button class="bad" onclick="return confirm(\'¿Anular?\')">' . $txt . '</button></form>'; };

if ($x === 'parking') {
    echo '<div class="card" style="max-width:980px;margin:0 auto"><h2>Anular ticket pendiente / parking</h2><table><tr><th>Nº</th><th>Fecha</th><th>Hora</th><th>Dependienta</th><th class="n">Total</th><th></th></tr>';
    foreach (q('SELECT tpv_z, tpv_doc, tpv_fec, tpv_hor, tpv_nom, tpv_tot FROM t22pcab ORDER BY tpv_z DESC, tpv_doc DESC') as $t) { echo '<tr><td>' . (int)$t['tpv_doc'] . '</td><td>' . h(fecha_es($t['tpv_fec'])) . '</td><td>' . h($t['tpv_hor']) . '</td><td>' . h($t['tpv_nom']) . '</td><td class="n">' . money($t['tpv_tot']) . '</td><td>'; $f('parking', ['z' => $t['tpv_z'], 'doc' => $t['tpv_doc']], 'Anular'); echo '</td></tr>'; }
    echo '</table><p><a href="utilidades.php">← Utilitats</a></p></div>';
} elseif ($x === 'pres') {
    echo '<div class="card" style="max-width:980px;margin:0 auto"><h2>Salir sin control de presencia</h2><p>Para quien se dejó el fichaje abierto: pasa a «fuera» sin guardar sus horas.</p><table><tr><th>Dependienta</th><th>Entró</th><th></th></tr>';
    foreach (q('SELECT g_cod, g_des, g_fec, g_hore FROM t13tra WHERE g_act = 1 AND g_baja IS NULL ORDER BY g_des') as $t) { echo '<tr><td>' . h($t['g_des']) . '</td><td>' . h(fecha_es($t['g_fec'])) . ' ' . h(substr((string)$t['g_hore'], 0, 5)) . '</td><td>'; $f('pres', ['cod' => $t['g_cod']], 'Salir'); echo '</td></tr>'; }
    echo '</table><p><a href="utilidades.php">← Utilitats</a></p></div>';
} elseif ($x === 'enc') {
    echo '<div class="card" style="max-width:980px;margin:0 auto"><h2>Anular encargos pendientes</h2><div class="scroll"><table><tr><th>Nº</th><th>Entrega</th><th>Cliente</th><th>Tel.</th><th class="n">Total</th><th class="n">A cuenta</th><th></th></tr>';
    foreach (q("SELECT tpv_doc, tpv_fec, tpv_nomc, tpv_tel, tpv_tot, tpv_efe FROM t71enc WHERE tpv_tic IS NULL OR tpv_tic = '' ORDER BY tpv_fec DESC, tpv_doc DESC LIMIT 200") as $t) { echo '<tr><td>' . (int)$t['tpv_doc'] . '</td><td>' . h(fecha_es($t['tpv_fec'])) . '</td><td>' . h($t['tpv_nomc']) . '</td><td>' . h($t['tpv_tel']) . '</td><td class="n">' . money($t['tpv_tot']) . '</td><td class="n">' . ((float)$t['tpv_efe'] > 0 ? money($t['tpv_efe']) : '') . '</td><td>'; $f('enc', ['doc' => $t['tpv_doc']], 'Anular'); echo '</td></tr>'; }
    echo '</table></div><p><a href="utilidades.php">← Utilitats</a></p></div>';
} elseif ($x === 'mov') {
    echo '<div class="card" style="max-width:980px;margin:0 auto"><h2>Anular movimientos del Z ' . $zAct . '</h2><table><tr><th>Hora</th><th>Tipo</th><th>Descripción</th><th>Dependienta</th><th class="n">Importe</th><th></th></tr>';
    foreach (q('SELECT g_hor, g_cod, g_des, g_nom, g_nomj, g_imp, g_tip FROM t42mov WHERE g_numz = ? AND g_doc IS NULL AND g_pag IS NULL AND g_tip IN (0,1) ORDER BY g_hor', [$zAct]) as $m) {
        echo '<tr><td>' . h($m['g_hor']) . '</td><td>' . ((int)$m['g_tip'] === 1 ? '➖' : '➕') . ' ' . h($m['g_des']) . '</td><td>' . h($m['g_nom']) . '</td><td>' . h($m['g_nomj']) . '</td><td class="n">' . money($m['g_imp']) . '</td><td>'; $f('mov', ['hor' => $m['g_hor'], 'cod' => $m['g_cod'], 'imp' => $m['g_imp']], 'Anular'); echo '</td></tr>'; }
    echo '</table><p><a href="utilidades.php">← Utilitats</a></p></div>';
} elseif ($x === 'cred') {
    echo '<div class="card" style="max-width:980px;margin:0 auto"><h2>Anular cobros de crédito del Z ' . $zAct . '</h2><table><tr><th>Hora</th><th>Cliente</th><th>Ticket</th><th>Forma</th><th class="n">Cobrado</th><th></th></tr>';
    foreach (q("SELECT g_hor, g_doc, g_nom, g_nomc, g_des, g_imp FROM t42mov WHERE g_numz = ? AND g_pag = 'C' ORDER BY g_hor", [$zAct]) as $m) {
        echo '<tr><td>' . h($m['g_hor']) . '</td><td>' . h($m['g_nomc']) . '</td><td>' . h($m['g_nom']) . '</td><td>' . h($m['g_des']) . '</td><td class="n">' . money($m['g_imp']) . '</td><td>'; $f('cred', ['doc' => $m['g_doc'], 'nom' => $m['g_nom'], 'imp' => $m['g_imp'], 'hor' => $m['g_hor']], 'Anular'); echo '</td></tr>'; }
    echo '</table><p><a href="utilidades.php">← Utilitats</a></p></div>';
} else {
    echo '<div class="ft">';
    foreach ($tiles as [$t, $ic, $u]) echo $u ? '<a href="' . h($u) . '"><span class="ic">' . $ic . '</span>' . h($t) . '</a>' : '<div class="t off" title="Aún no disponible en la web"><span class="ic">' . $ic . '</span>' . h($t) . '</div>';
    echo '<a class="sal" href="funciones.php"><span class="ic">🚪</span>SORTIR</a></div>';
}
foot();
