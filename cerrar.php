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

    if (!$err) {
        // Cierre ciego: la dependienta solo cuenta lo que retira y lo que deja; el cuadre se calcula aquí.
        // Saldo esperado = fondo + efectivo + entradas - salidas; cuadre = saldo - retirado - queda (0 = cuadra, + faltan, - sobran).
        $r = resumen_z($z);
        $totCai = round($zant + $r['efe'] + $r['ent'] - $r['sal'], 2);
        $totSal = round($totCai - $tSal, 2); $cua = round($totSal - $tCan, 2); $next = $tCan;
        $hora = date('G:i'); $fecha = date('Y-m-d');
        $caj = !empty($_SESSION['func_caj']) ? ['tpv_cai' => (int)$_SESSION['func_caj']] : q1('SELECT tpv_cai FROM t21cab WHERE tpv_z = ? ORDER BY tpv_doc DESC LIMIT 1', [$z]);   // quien cierra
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
            require_once __DIR__ . '/inc/ftp.php';
            envio_al_cerrar($z); $envZ = envio_zs_txt();                          // paquete .MMM para la central (si falla, queda en el registro y no impide el cierre)
            $fc = ftp_cfg();
            if ($fc['auto'] && $fc['host'] !== '') {      // y lo sube por FTP con lo que hubiera pendiente; si no puede, se queda para el próximo
                [$nOk, $fErr] = ftp_enviar_pendientes($fc, 8);
                $_SESSION['envio_msg'] = $fErr === null ? '📤 Datos enviados a la central (' . $envZ . ').' : '⚠️ No se han podido enviar los datos a la central: ' . $fErr . ' Se volverán a enviar en el próximo cierre o desde Funciones > Enviament central.';
            }
            header('Location: cerrar.php?hecho=' . $z); exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = 'No se pudo cerrar: ' . err_msg($e);
        }
    }
}


// ---- Resultado del cierre: solo el cuadre (cierre ciego) ----
if (isset($_GET['hecho'])) {
    $hz = (int)$_GET['hecho'];
    $c = q1('SELECT c.num_z, c.num_cai, c.tic_cua, t.g_des FROM t24cie c LEFT JOIN t13tra t ON t.g_cod = c.num_cai WHERE c.num_z = ? AND c.num_fec IS NOT NULL', [$hz]);
    head('Cierre de caja', 'cierres.php');
    echo '<div class="card cz-res">';
    if (!$c) echo '<p class="err">No se encontró el cierre del Z ' . $hz . '.</p>';
    else {
        $cu = round((float)$c['tic_cua'], 2); $nom = trim((string)($c['g_des'] ?? ''));
        echo '<p class="mut">Z ' . $hz . ' cerrado y guardado.</p>';
        if (!empty($_SESSION['envio_msg'])) { echo '<p class="mut">' . h($_SESSION['envio_msg']) . '</p>'; unset($_SESSION['envio_msg']); }
        if ($cu == 0.0) echo '<div class="ic">🎉</div><h1 style="color:var(--ok)">¡Cuadre a cero!</h1><p class="big">¡Felicidades' . ($nom !== '' ? ', ' . h($nom) : '') . '! La caja cuadra perfecta.</p>';
        else echo '<div class="ic">⚠️</div><h1 style="color:var(--bad)">Descuadre</h1><p class="big">' . ($cu < 0 ? 'Sobran ' . money(-$cu) : 'Faltan ' . money($cu)) . '</p>';
    }
    echo '<p><a class="btn" href="funciones.php?fin=1">Volver a la caja</a></p></div>';
    echo '<style>.cz-res{max-width:560px;margin:30px auto;text-align:center}.cz-res .ic{font-size:72px}.cz-res h1{font-size:38px;margin:6px 0}.cz-res .big{font-size:24px}.cz-res .btn{font-size:22px;padding:14px 28px}</style>';
    foot(); exit;
}

// ---- Recuento a ciegas: no se enseña nada de lo que debería haber ----
$orden = array_merge(array_map(fn($k) => 'd' . $k, array_keys($DEN)), array_map(fn($k) => 'd' . $k . 'c', array_keys($DEN)));
head('Cerrar caja', 'cierres.php', true);
echo '<div class="cz"><form method="post" id="f" class="cz-l" autocomplete="off"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="z" value="' . $z . '">';
echo '<h1>Cerrar caja · Z ' . $z . '</h1>';
if (!empty($err)) echo '<p class="err" style="font-weight:bold">' . h($err) . '</p>';
echo '<p class="mut">Cuenta los billetes y monedas: cuántas unidades <b>retiras</b> y cuántas <b>dejas en caja</b>. Escribe con el teclado y pulsa <b>Aceptar</b> para pasar a la línea siguiente.</p>';
echo '<table><tr><th>Valor</th><th class="n">Retiro</th><th class="n">Queda en caja</th></tr>';
foreach ($DEN as $k => $v)
    echo '<tr><td>' . $NOM[$k] . '</td><td class="n"><input name="d' . $k . '" data-v="' . $v . '" data-g="sal" readonly inputmode="none"></td>'
       . '<td class="n"><input name="d' . $k . 'c" data-v="' . $v . '" data-g="can" readonly inputmode="none"></td></tr>';
echo '<tr class="tot"><td>Total</td><td class="n" id="tsal">0,00 €</td><td class="n" id="tcan">0,00 €</td></tr></table></form>';
echo '<div class="cz-r"><div class="cz-v" id="vis">&nbsp;</div><div class="cz-k">';
foreach (['7', '8', '9', '4', '5', '6', '1', '2', '3'] as $n) echo '<button type="button" data-k="' . $n . '">' . $n . '</button>';
echo '<button type="button" data-k="del" class="sec">⌫ Borrar</button><button type="button" data-k="0">0</button><button type="button" data-k="ok" class="okk">Aceptar ⏎</button></div>';
echo '<button type="button" class="bad cz-fin" id="fin">🔒 Cerrar Z ' . $z . '</button></div></div>';
?>
<style>
.cz{display:grid;grid-template-columns:minmax(320px,1fr) 340px;gap:16px;align-items:start;user-select:none;-webkit-user-select:none}
.cz table td,.cz table th{font-size:18px;padding:5px 8px}.cz input{width:110px;font-size:20px;text-align:right;caret-color:transparent;cursor:pointer}
.cz input.on{outline:3px solid var(--ac);background:#fff7dd}
.cz-r{position:sticky;top:8px}.cz-v{font-size:22px;text-align:center;padding:8px;min-height:44px;background:#fff;border:1px solid var(--line);border-radius:8px;margin-bottom:8px}
.cz-k{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.cz-k button{font-size:30px;min-height:72px;border-radius:10px}.cz-k .sec{font-size:20px}.cz-k .okk{font-size:20px;background:var(--ok)}
.cz-fin{width:100%;margin-top:14px;font-size:22px;min-height:64px}
@media(max-width:760px){.cz{grid-template-columns:1fr}.cz-r{position:static}}
</style>
<script>
const ORDEN = <?= json_encode($orden) ?>;
const f = document.getElementById('f'), vis = document.getElementById('vis');
const inp = n => f.querySelector('[name="' + n + '"]');
const eur = x => x.toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
let cur = 0;
function nombre(i) { const t = i.closest('tr').cells[0].textContent; return (i.dataset.g === 'sal' ? 'Retiro · ' : 'Queda · ') + t; }
function foco(k) { cur = Math.max(0, Math.min(ORDEN.length - 1, k)); f.querySelectorAll('input.on').forEach(i => i.classList.remove('on')); const i = inp(ORDEN[cur]); i.classList.add('on'); i.scrollIntoView({block: 'nearest'}); vis.textContent = nombre(i) + ': ' + (i.value || '0'); }
function suma(g) { let s = 0; f.querySelectorAll('input[data-g=' + g + ']').forEach(i => s += (parseInt(i.value) || 0) * parseFloat(i.dataset.v)); return Math.round(s * 100) / 100; }
function totales() { document.getElementById('tsal').textContent = eur(suma('sal')); document.getElementById('tcan').textContent = eur(suma('can')); }
function tecla(k) {
  const i = inp(ORDEN[cur]);
  if (k === 'ok') { if (cur < ORDEN.length - 1) foco(cur + 1); else document.getElementById('fin').focus(); return; }
  if (k === 'del') i.value = i.value.slice(0, -1);
  else if (i.value.length < 5) i.value = (i.value === '0' ? '' : i.value) + k;
  totales(); vis.textContent = nombre(i) + ': ' + (i.value || '0');
}
document.querySelectorAll('.cz-k button').forEach(b => b.addEventListener('click', () => tecla(b.dataset.k)));
f.querySelectorAll('input').forEach(i => i.addEventListener('click', () => foco(ORDEN.indexOf(i.name))));
document.addEventListener('keydown', e => {                 // también con teclado físico
  if (/^[0-9]$/.test(e.key)) tecla(e.key); else if (e.key === 'Backspace') tecla('del'); else if (e.key === 'Enter') tecla('ok'); else return;
  e.preventDefault();
});
document.getElementById('fin').onclick = e => {      // cierra directamente y enseña el cuadre (sin ventana de confirmación: en pantalla completa queda oculta)
  e.target.disabled = true; e.target.textContent = 'Cerrando…'; f.submit();
};
foco(0);
</script>
<?php foot();
