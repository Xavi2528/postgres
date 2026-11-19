<?php
// Editor sencillo de las tablas de configuración (grupos, IVA, tarifas, tipos de movimiento, textos, mesas).
require __DIR__ . '/inc/app.php'; require_login();

// columnas: [campo, etiqueta, tipo(t texto|i entero|f decimal|b sí/no|s lista|q lista de BD), extra]
$DEF = [
    'gpantalla' => ['Grups de la pantalla de caja', 't33pan', 10, [['g_cod', 'Código', 'k'], ['g_des', 'Nombre', 't', 30], ['g_bmp', 'Imagen (nombre del .bmp)', 't', 60], ['g_pos', 'Orden', 'i']],
                    ["SELECT COUNT(*) n FROM t15conf WHERE tpv_tip = 'C' AND tpv_cai = ?", 'botones (vacía el grupo antes en Configuració pantalla)']],
    'gventa'    => ['Grups de venda', 't31ven', 7, [['g_cod', 'Código', 'k'], ['g_des', 'Nombre', 't', 30]],
                    ['SELECT COUNT(*) n FROM t11art WHERE art_ven = ?', 'artículos']],
    'gcaja'     => ['Grups de caixa (con IVA)', 't32cai', 7, [['g_cod', 'Código', 'k'], ['g_des', 'Nombre', 't', 30], ['g_iva', 'IVA', 'q', "SELECT g_cod v, tpci l FROM t14iva ORDER BY g_cod"]],
                    ['SELECT COUNT(*) n FROM t11art WHERE art_cai = ?', 'artículos']],
    'iva'       => ['IVA', 't14iva', 7, [['g_cod', 'Código', 'k'], ['tpci', 'Porcentaje (%)', 'f']],
                    ['SELECT COUNT(*) n FROM t32cai WHERE g_iva = ?', 'grupos de caja']],
    'tarifas'   => ['Tarifes', 't11artn', 7, [['g_cod', 'Código', 'k'], ['g_des', 'Nombre', 't', 30], ['g_cli', 'Tarifa para clientes', 'b'], ['g_tra', 'Tarifa para trabajadores', 'b']],
                    ['SELECT (SELECT COUNT(*) FROM t11tar WHERE art_tar = ?) + (SELECT COUNT(*) FROM t12cli WHERE cli_tarf = ?) n', 'precios o clientes', 2], 1],
    'tipos'     => ['Tipus de moviments', 't41tip', 14, [['g_cod', 'Código', 'k'], ['g_des', 'Nombre', 't', 20],
                    ['g_tip', 'Efecto en caja', 's', [0 => 'Suma (entrada de efectivo)', 1 => 'Resta (salida de efectivo)', 2 => 'Neutro (no mueve efectivo)']],
                    ['g_sal', 'Sale en el botón Moviment', 'b'], ['g_cob', 'Sirve para cobrar crédito (Crèdit)', 'b'], ['g_cobt', 'Forma de cobro en caja', 'b'],
                    ['g_cli', 'Pide cliente', 'b'], ['g_val', 'Ticket a 0 (invitación: no suma ni admite efectivo)', 'b'], ['g_enc', 'Entregas a cuenta de encargos', 'b']],
                    ['SELECT COUNT(*) n FROM t42mov WHERE g_cod = ?', 'movimientos'], 1],
    'textos'    => ['Textes', 't43tex', 15, [['g_cod', 'Código', 'k'], ['g_pant', 'Pantalla', 'i'], ['g_pos', 'Posición', 'i'], ['g_des', 'Texto', 't', 30]], null],
    'textosenc' => ['Textes encàrrecs', 't43texn', 15, [['g_cod', 'Código', 'k'], ['g_des', 'Texto', 't', 40]], null],
    'mesas'     => ['Taules', 't34mes', 25, [['g_cod', 'Código', 'k'], ['g_des', 'Nombre', 't', 25]], null],
];
$k = (string)($_GET['t'] ?? $_POST['t'] ?? '');
if (!isset($DEF[$k])) { header('Location: funciones.php'); exit; }
[$titulo, $tabla, $perm, $cols, $uso] = $DEF[$k] + [4 => null]; $protegido1 = $DEF[$k][5] ?? 0;
// Grups de la pantalla, botiga directa: els de la Pantalla Venta de la fitxa Botiga de l'Oficina (t15gp, num = em_pant)
$W = ''; $numIns = null;
if ($k === 'gpantalla' && ($PT = pant_taules())['num'] !== null) {
    $tabla = $PT['grups']; $W = $PT['w']; $numIns = (int)$PT['num'];
    $uso = ["SELECT COUNT(*) n FROM {$PT['conf']} WHERE tpv_tip = 'C' AND tpv_cai = ?{$PT['w']}", $uso[1]];
}
if (!puede($perm)) { header('Location: funciones.php?no=' . $perm); exit; }

$opciones = [];                        // listas de BD
foreach ($cols as $c) if ($c[2] === 'q') { $o = array_column(q($c[3]), 'l', 'v'); foreach ($o as $a => $b) $o[$a] = $b . ' %'; $opciones[$c[0]] = $o; }

function valor(array $c, $raw) {
    switch ($c[2]) {
        case 't': return mb_substr(trim((string)$raw), 0, $c[3] ?? 30);
        case 'i': case 'q': case 's': return $raw === '' || $raw === null ? null : (int)$raw;
        case 'f': return round((float)str_replace(',', '.', (string)$raw), 2);
        case 'b': return $raw ? 1 : 0;
    }
    return $raw;
}
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['g_cod'] ?? 0);
    if (isset($_POST['borrar'])) {
        if ($protegido1 && $id === 1) $err = 'El código 1 lo usa el programa y no se puede borrar.';
        elseif ($uso) {
            $n = (int)(q1($uso[0], array_fill(0, $uso[2] ?? 1, $id))['n'] ?? 0);
            if ($n > 0) $err = 'No se puede borrar: se usa en ' . $n . ' ' . $uso[1] . '.';
        }
        if (!$err) { ex("DELETE FROM $tabla WHERE g_cod = ?$W", [$id]); header('Location: tabla.php?t=' . $k . '&ok=1'); exit; }
    } else {
        $vals = []; foreach ($cols as $c) if ($c[2] !== 'k') $vals[$c[0]] = valor($c, $_POST[$c[0]] ?? null);
        $nom = array_key_exists('g_des', $vals) ? $vals['g_des'] : 'x';
        if ($id <= 0) $err = 'Código no válido.';
        elseif ($nom === '') $err = 'El nombre es obligatorio.';
        elseif ($k === 'iva' && ($vals['tpci'] < 0 || $vals['tpci'] > 100)) $err = 'Porcentaje no válido.';
        else {
            if (q1("SELECT 1 x FROM $tabla WHERE g_cod = ?$W", [$id])) {
                $set = implode(', ', array_map(fn($f) => "$f = ?", array_keys($vals)));
                ex("UPDATE $tabla SET $set WHERE g_cod = ?$W", array_merge(array_values($vals), [$id]));
            } else {
                if ($numIns !== null) $vals['num'] = $numIns;
                $f = array_merge(['g_cod'], array_keys($vals));
                ex("INSERT INTO $tabla (" . implode(', ', $f) . ') VALUES (' . implode(',', array_fill(0, count($f), '?')) . ')', array_merge([$id], array_values($vals)));
            }
            header('Location: tabla.php?t=' . $k . '&ok=1'); exit;
        }
    }
}
head($titulo, 'funciones.php');
echo '<h1>' . h($titulo) . '</h1>';
if (isset($_GET['ok'])) echo '<p style="background:#e5f4e5;padding:8px;border-radius:8px">Guardado.</p>';
if ($err) echo '<p style="color:#b00020;font-weight:bold">' . h($err) . '</p>';

if (isset($_GET['c']) || isset($_GET['nuevo']) || ($err && $_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['borrar']))) {
    $id = $_SERVER['REQUEST_METHOD'] === 'POST' ? (int)$_POST['g_cod'] : (isset($_GET['nuevo']) ? (int)(q1("SELECT MAX(g_cod) m FROM $tabla WHERE 1 = 1$W")['m'] ?? 0) + 1 : (int)$_GET['c']);
    $r = q1("SELECT * FROM $tabla WHERE g_cod = ?$W", [$id]);
    $esNuevo = !$r; if ($esNuevo) $r = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') $r = array_merge($r, $_POST);
    echo '<p><a href="tabla.php?t=' . $k . '">← Todos</a></p><form method="post" class="card"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="t" value="' . $k . '"><input type="hidden" name="g_cod" value="' . $id . '"><div style="display:grid;grid-template-columns:230px 1fr;gap:8px;max-width:680px;align-items:center">';
    foreach ($cols as $c) {
        [$f, $lab, $ty] = $c; $v = $r[$f] ?? '';
        echo '<label>' . h($lab) . '</label><div>';
        if ($ty === 'k') echo '<b>' . $id . '</b>';
        elseif ($ty === 'b') echo '<input type="checkbox" name="' . $f . '" value="1"' . ($v ? ' checked' : '') . '>';
        elseif ($ty === 's') { echo '<select name="' . $f . '">'; foreach ($c[3] as $ov => $ol) echo '<option value="' . $ov . '"' . ((string)$v === (string)$ov ? ' selected' : '') . '>' . h($ol) . '</option>'; echo '</select>'; }
        elseif ($ty === 'q') { echo '<select name="' . $f . '">'; foreach ($opciones[$f] as $ov => $ol) echo '<option value="' . $ov . '"' . ((string)$v === (string)$ov ? ' selected' : '') . '>' . h($ol) . '</option>'; echo '</select>'; }
        else echo '<input name="' . $f . '" value="' . h((string)$v) . '"' . ($ty === 't' ? ' maxlength="' . ($c[3] ?? 30) . '" style="width:100%"' : ' inputmode="decimal" style="width:120px"') . '>';
        echo '</div>';
    }
    echo '</div><p><button>Aceptar</button> <a class="btn sec" href="tabla.php?t=' . $k . '">Cancelar</a>';
    if (!$esNuevo && !($protegido1 && $id === 1)) echo ' <button class="bad" name="borrar" value="1" onclick="return confirm(\'¿Borrar este registro?\')" formnovalidate>Borrar</button>';
    echo '</p></form>';
} else {
    $rows = q("SELECT * FROM $tabla WHERE 1 = 1$W ORDER BY " . ($k === 'textos' ? 'g_pant, g_pos, g_cod' : 'g_cod'));
    echo '<p><a class="btn" href="tabla.php?t=' . $k . '&nuevo=1">+ Nuevo</a> <a class="btn sec" href="funciones.php">◂ Funciones</a></p><div class="scroll"><table><tr>';
    foreach ($cols as $c) echo '<th>' . h($c[1]) . '</th>';
    echo '</tr>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($cols as $i => $c) {
            $v = $r[$c[0]] ?? '';
            if ($c[2] === 'b') $v = $v ? '✔' : '';
            elseif ($c[2] === 's') $v = $c[3][(int)$v] ?? $v;
            elseif ($c[2] === 'q') $v = $opciones[$c[0]][$v] ?? $v;
            echo '<td>' . ($i === 1 ? '<a href="tabla.php?t=' . $k . '&c=' . (int)$r['g_cod'] . '">' . h((string)$v) . '</a>' : h((string)$v)) . '</td>';
        }
        echo '</tr>';
    }
    echo "</table></div>";
}
foot();
