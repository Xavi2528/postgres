<?php
require __DIR__ . '/inc/app.php'; require_login();

// Denominaciones, en el orden y con los nombres de columna del programa original (em_xx = retirado, em_xxc = se queda en caja)
$DEN = ['01' => 0.01, '02' => 0.02, '05' => 0.05, '10' => 0.10, '20' => 0.20, '50' => 0.50,
        'e1' => 1, 'e2' => 2, 'e5' => 5, 'e10' => 10, 'e20' => 20, 'e50' => 50, 'e100' => 100, 'e200' => 200];
$NOM = ['01' => '1 cént.', '02' => '2 cént.', '05' => '5 cént.', '10' => '10 cént.', '20' => '20 cént.', '50' => '50 cént.',
        'e1' => '1 €', 'e2' => '2 €', 'e5' => '5 €', 'e10' => '10 €', 'e20' => '20 €', 'e50' => '50 €', 'e100' => '100 €', 'e200' => '200 €'];

$sal = q1('SELECT * FROM t23sal LIMIT 1');
if (!$sal) { head('Cerrar caja', 'cierres.php'); echo '<p class="err">No hay un Z abierto (tabla t23sal vacía).</p>'; foot(); exit; }
$z = (int)$sal['num_z'];
$zant = round((float)($sal['tic_zant'] ?? 0), 2);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $err = null;
    if ((int)($_POST['z'] ?? 0) !== $z) $err = 'El Z abierto ha cambiado (otra caja ya lo cerró). Recarga la pantalla.';
    $cnt = []; $vSal = 0.0; $vCan = 0.0;
    foreach ($DEN as $k => $v) {
        foreach (['' => 'sal', 'c' => 'can'] as $suf => $grp) {
            $n = max(0, min(100000, (int)($_POST['d' . $k . $suf] ?? 0)));
            $cnt['em_' . $k . $suf] = $n;
            if ($grp === 'sal') $vSal += $n * $v; else $vCan += $n * $v;
        }
    }
    $tSal = round($vSal, 2); $tCan = round($vCan, 2);
    // Si no se cuentan billetes/monedas se admiten los importes escritos a mano
    if ($tSal == 0.0 && isset($_POST['tsal'])) $tSal = round(max(0, (float)num($_POST['tsal'])), 2);
    if ($tCan == 0.0 && isset($_POST['tcan'])) $tCan = round(max(0, (float)num($_POST['tcan'])), 2);

    if (!$err) {
        $r = resumen_z($z);
        $totCai = round($zant + $r['efe'] + $r['ent'] - $r['sal'], 2);                    // lo que debería haber en el cajón
        // Saldo esperado = fondo + efectivo + entradas - salidas.
        // - Sin cantidad de salida: no se cuadra y el saldo pasa tal cual al próximo cierre.
        // - Salida sin contar lo que queda: no se cuadra; queda como saldo (saldo - salida).
        // - Salida y lo que queda: se comprueba (saldo - salida - queda) y el saldo nuevo es lo que se dice que queda.
        if ($tSal == 0.0)      { $totSal = 0.0; $cua = 0.0; $next = $totCai; }
        elseif ($tCan == 0.0)  { $totSal = 0.0; $cua = 0.0; $next = round($totCai - $tSal, 2); }
        else                   { $totSal = round($totCai - $tSal, 2); $cua = round($totSal - $tCan, 2); $next = $tCan; }
        $hora = date('G:i'); $fecha = date('Y-m-d');
        $caj = q1('SELECT tpv_cai FROM t21cab WHERE tpv_z = ? ORDER BY tpv_doc DESC LIMIT 1', [$z]);
        $cols = ['num_z' => $z, 'num_fec' => $fecha, 'num_hor' => $hora, 'num_cai' => (int)($caj['tpv_cai'] ?? 0),
                 'num_ape' => (int)($sal['num_ape'] ?? 0), 'tot_cai' => $totCai, 'num_tic' => $r['n'], 'num_pend' => cfg('terminal'),
                 'tic_tot' => $r['tot'], 'tic_zant' => $zant, 'tic_cre' => $r['cre'], 'tic_sal' => $tSal, 'tot_sal' => $totSal,
                 'tic_can' => $tCan, 'tic_cua' => $cua, 'tic_canc' => (int)($sal['tic_canc'] ?? 0), 'tic_efe' => $r['efe']] + $cnt;
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $abierto = q1('SELECT num_z FROM t23sal LIMIT 1');
            if (!$abierto || (int)$abierto['num_z'] !== $z) throw new RuntimeException('El Z ya fue cerrado.');
            if (q1('SELECT 1 x FROM t24cie WHERE num_z = ?', [$z])) {
                $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($cols)));
                ex("UPDATE t24cie SET $set WHERE num_z = ?", array_merge(array_values($cols), [$z]));
            } else {
                ex('INSERT INTO t24cie (' . implode(',', array_keys($cols)) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($cols));
            }
            if (!q1('SELECT 1 x FROM t24cie WHERE num_z = ?', [$z + 1])) ex('INSERT INTO t24cie (num_z) VALUES (?)', [$z + 1]);
            ex('UPDATE t23sal SET num_z = ?, num_fec = NULL, num_hor = NULL, num_ape = 0, tot_cai = NULL, num_tic = NULL, num_pend = NULL, tic_tot = NULL, tic_zant = ?, tic_cre = NULL, tic_sal = NULL, tot_sal = ?, tic_can = NULL, tic_cua = NULL, tic_canc = 0, tic_efe = 0 WHERE num_z = ?',
               [$z + 1, $next, $next, $z]);
            $pdo->commit();
            header('Location: cierres.php?z=' . $z . '&cerrado=1'); exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = 'No se pudo cerrar: ' . $e->getMessage();
        }
    }
}

$r = resumen_z($z);
$esperado = round($zant + $r['efe'] + $r['ent'] - $r['sal'], 2);
head('Cerrar caja', 'cierres.php');
echo '<h1>Cerrar caja · Z ' . $z . '</h1><p><a href="cierres.php">← Cierres</a></p>';
if (!empty($err)) echo '<p class="err" style="color:#b00020;font-weight:bold">' . h($err) . '</p>';
echo '<div class="kpis">'
   . '<div class="kpi"><span>Tickets</span><b>' . $r['n'] . '</b></div>'
   . '<div class="kpi"><span>Total ventas</span><b>' . money($r['tot']) . '</b></div>'
   . '<div class="kpi"><span>Fondo inicial (Z anterior)</span><b>' . money($zant) . '</b></div>'
   . '<div class="kpi"><span>Cobrado en efectivo</span><b>' . money($r['efe']) . '</b></div>'
   . '<div class="kpi"><span>Entradas de caja</span><b>' . money($r['ent']) . '</b></div>'
   . '<div class="kpi"><span>Salidas de caja</span><b>' . money($r['sal']) . '</b></div>'
   . '<div class="kpi"><span>Fiado a clientes</span><b>' . money($r['cre']) . '</b></div>'
   . '<div class="kpi"><span>Debería haber en el cajón</span><b>' . money($esperado) . '</b></div></div>';

echo '<h2>Por forma de cobro</h2><div class="scroll"><table><tr><th>Cobro</th><th class="n">Tickets</th><th class="n">Importe</th></tr>';
foreach (q('SELECT t.g_des cobro, COUNT(*) n, SUM(h.tpv_tot) s FROM t21cab h LEFT JOIN t41tip t ON t.g_cod = h.tpv_cob WHERE h.tpv_z = ? GROUP BY t.g_des ORDER BY s DESC', [$z]) as $x)
    echo '<tr><td>' . h($x['cobro'] ?: 'Efectivo') . '</td><td class="n">' . (int)$x['n'] . '</td><td class="n">' . money($x['s']) . '</td></tr>';
echo '</table></div>';

echo '<form method="post" class="card" id="f" onsubmit="return confirm(\'¿Cerrar el Z ' . $z . '? Ya no se podrá volver a abrir.\')"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="z" value="' . $z . '">';
echo '<h2>Recuento del cajón</h2><p>Escribe cuántos billetes y monedas <b>retiras</b> y cuántos <b>dejas en caja</b> para el Z siguiente. '
   . 'Si prefieres, escribe solo los importes totales abajo (sin contar).</p>';
echo '<div class="scroll"><table><tr><th>Valor</th><th class="n">Retiro (unidades)</th><th class="n">Queda en caja (unidades)</th></tr>';
foreach ($DEN as $k => $v)
    echo '<tr><td>' . $NOM[$k] . '</td><td class="n"><input type="number" min="0" step="1" name="d' . $k . '" data-v="' . $v . '" data-g="sal" style="width:90px"></td>'
       . '<td class="n"><input type="number" min="0" step="1" name="d' . $k . 'c" data-v="' . $v . '" data-g="can" style="width:90px"></td></tr>';
echo '<tr><th>Importe</th><th class="n"><input name="tsal" id="tsal" inputmode="decimal" style="width:100px;text-align:right" placeholder="0,00"></th>'
   . '<th class="n"><input name="tcan" id="tcan" inputmode="decimal" style="width:100px;text-align:right" placeholder="0,00"></th></tr></table></div>';
echo '<div class="kpis" style="margin-top:12px"><div class="kpi"><span>Saldo de caja (esperado)</span><b id="esp">' . money($esperado) . '</b></div>'
   . '<div class="kpi"><span>Salida + queda en caja</span><b id="sum">—</b></div>'
   . '<div class="kpi" style="grid-column:span 2"><span>Comprobación contra el saldo</span><b id="cua" style="font-size:16px">—</b></div>'
   . '<div class="kpi"><span>Saldo que queda para el Z siguiente</span><b id="nxt">—</b></div></div>';
echo '<button class="bad">Cerrar Z ' . $z . '</button></form>';
?>
<script>
const ESP = <?= json_encode($esperado) ?>;
const f = document.getElementById('f');
const eur = x => x.toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
function suma(g) { let s = 0; f.querySelectorAll('input[data-g=' + g + ']').forEach(i => s += (parseInt(i.value) || 0) * parseFloat(i.dataset.v)); return Math.round(s * 100) / 100; }
function val(id) { return parseFloat(document.getElementById(id).value.replace(',', '.')) || 0; }
function calc(ev) {
  if (ev && ev.target.dataset && ev.target.dataset.g) { const t = document.getElementById(ev.target.dataset.g === 'sal' ? 'tsal' : 'tcan'); t.value = suma(ev.target.dataset.g).toFixed(2).replace('.', ','); }
  const s = val('tsal'), c = val('tcan');
  let msg, nxt, cls = '';
  if (s === 0) { msg = 'Sin cantidad de salida: no se cuadra. El saldo pasa tal cual al próximo cierre.'; nxt = ESP; }
  else if (c === 0) { msg = 'Falta indicar lo que queda en caja: no se cuadra. Queda como saldo lo que sobra tras la salida.'; nxt = Math.round((ESP - s) * 100) / 100; }
  else {
    const d = Math.round((s + c - ESP) * 100) / 100;            // salida + queda  −  saldo
    nxt = c;
    msg = d === 0 ? '✔ Cuadra exacto.' : d > 0 ? 'Descuadre POSITIVO: sobran ' + eur(d) + ' (hay más dinero que el saldo).' : 'Descuadre NEGATIVO: faltan ' + eur(-d) + ' (hay menos dinero que el saldo).';
    cls = d === 0 ? '#1b7f2a' : '#b00020';
  }
  document.getElementById('sum').textContent = eur(s + c);
  const m = document.getElementById('cua'); m.textContent = msg; m.style.color = cls;
  document.getElementById('nxt').textContent = eur(nxt);
}
f.addEventListener('input', calc); calc();
</script>
<?php foot();
