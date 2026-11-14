<?php
// Configuració ticket: textos de cabecera y pie del ticket (T51EMP, base común).
require __DIR__ . '/inc/app.php'; require_login();
if (!puede(2)) { header('Location: funciones.php?no=2'); exit; }
$T = tcom('t51emp');
$CAMPOS = ['em_nom' => ['Nombre de la empresa', 35], 'em_dni' => ['NIF', 12], 'em_cab1' => ['Cabecera 1 (título del ticket)', 40], 'em_cab2' => ['Cabecera 2', 40], 'em_cab3' => ['Cabecera 3', 40], 'em_cab4' => ['Cabecera 4', 40],
           'em_lin1' => ['Pie 1', 40], 'em_lin2' => ['Pie 2', 40], 'em_lin3' => ['Pie 3', 40]];
$row = null; $aviso = '';
try { $row = q1("SELECT * FROM $T ORDER BY em_cod LIMIT 1"); } catch (Throwable $e) { $aviso = 'No se encuentra la tabla de empresa (t51emp) en la base común.'; }
if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $set = []; $val = [];
    foreach ($CAMPOS as $f => [$l, $n]) { $set[] = "$f = ?"; $val[] = trim(mb_substr((string)($_POST[$f] ?? ''), 0, $n)) ?: null; }
    ex("UPDATE $T SET " . implode(', ', $set) . ' WHERE em_cod = ?', array_merge($val, [$row['em_cod']]));
    header('Location: ticketcfg.php?ok=1'); exit;
}
head('Configuració ticket', 'funciones.php');
echo '<h1>Configuració ticket</h1>';
if (isset($_GET['ok'])) echo '<p style="background:#e5f4e5;padding:8px;border-radius:8px">Guardado.</p>';
if ($aviso) echo '<p style="color:#b00020;font-weight:bold">' . h($aviso) . '</p>';
if ($row): ?>
<form method="post" class="card"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><div style="display:grid;grid-template-columns:240px 1fr;gap:8px;max-width:720px;align-items:center">
<?php foreach ($CAMPOS as $f => [$l, $n]) echo '<label>' . h($l) . '</label><input name="' . $f . '" value="' . h((string)$row[$f]) . '" maxlength="' . $n . '" style="width:100%">'; ?>
</div><p><button>Aceptar</button> <a class="btn sec" href="funciones.php">Cancelar</a> <a class="btn sec" href="ticket.php?z=<?= (int)(q1('SELECT MAX(tpv_z) z FROM t21cab')['z'] ?? 0) ?>&doc=1" target="_blank">Ver un ticket</a></p></form>
<?php endif; foot();
