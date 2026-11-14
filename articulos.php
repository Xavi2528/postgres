<?php
require __DIR__ . '/inc/app.php'; require_login();
$fams = q('SELECT g_cod, g_des FROM t32cai ORDER BY g_cod');
$vens = q('SELECT g_cod, g_des FROM t31ven ORDER BY g_cod');
$ivas = q('SELECT g_cod, tpci FROM t14iva ORDER BY g_cod');
$tarN = []; foreach (q('SELECT g_cod, g_des FROM t11artn ORDER BY g_cod') as $r) $tarN[(int)$r['g_cod']] = $r['g_des'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = intn($_POST['art_cod'] ?? '');
    $des = mb_substr(trim((string)($_POST['art_des'] ?? '')), 0, 30);
    if ($des === '') $msg = 'La descripción es obligatoria.';
    else {
        $v = [$des, intn($_POST['art_cai'] ?? ''), intn($_POST['art_ven'] ?? ''), intn($_POST['art_iva'] ?? ''),
              num($_POST['art_cos'] ?? ''), mb_substr(trim((string)($_POST['art_bar'] ?? '')), 0, 16)];
        $pdo = db(); $pdo->beginTransaction();
        try {
            if (!$id) {
                $id = (int)(q1('SELECT MAX(art_cod) m FROM t11art')['m'] ?? 0) + 1;
                ex('INSERT INTO t11art (art_cod, art_codp, art_des, art_cai, art_ven, art_iva, art_cos, art_bar) VALUES (?,?,?,?,?,?,?,?)', array_merge([$id, $id], $v));
            } else {
                ex('UPDATE t11art SET art_des=?, art_cai=?, art_ven=?, art_iva=?, art_cos=?, art_bar=? WHERE art_cod=?', array_merge($v, [$id]));
            }
            foreach (($_POST['tar'] ?? []) as $tid => $t) {
                $tid = (int)$tid;
                if (!empty($t['del'])) { ex('DELETE FROM t11tar WHERE art_cod=? AND art_tar=?', [$id, $tid]); continue; }
                $pv = num($t['pv'] ?? ''); $dto = num($t['dto'] ?? '');
                if ($pv === null) continue;
                if (q1('SELECT 1 x FROM t11tar WHERE art_cod=? AND art_tar=?', [$id, $tid]))
                    ex('UPDATE t11tar SET pv1=?, dto1=? WHERE art_cod=? AND art_tar=?', [$pv, $dto ?? 0, $id, $tid]);
                else ex('INSERT INTO t11tar (art_cod, art_tar, pv1, dto1) VALUES (?,?,?,?)', [$id, $tid, $pv, $dto ?? 0]);
            }
            $pdo->commit();
            header('Location: articulos.php?id=' . $id . '&ok=1'); exit;
        } catch (Throwable $e) { $pdo->rollBack(); $msg = 'Error al guardar: ' . $e->getMessage(); }
    }
}

head('Artículos', 'articulos.php');
if (isset($_GET['id']) || isset($_GET['nuevo'])) {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $a = $id ? q1('SELECT * FROM t11art WHERE art_cod = ?', [$id]) : ['art_cod' => '', 'art_des' => '', 'art_cai' => '', 'art_ven' => '', 'art_iva' => '', 'art_cos' => '', 'art_bar' => ''];
    if (!$a) { echo '<p class="err">Artículo no encontrado.</p>'; foot(); exit; }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') $a = array_merge($a, $_POST);
    $tars = $id ? q('SELECT art_tar, pv1, dto1 FROM t11tar WHERE art_cod = ? ORDER BY art_tar', [$id]) : [];
    echo '<h1>' . ($id ? 'Artículo ' . $id : 'Nuevo artículo') . '</h1><p><a href="articulos.php">← Volver al listado</a></p>';
    if (isset($_GET['ok'])) echo '<p class="okmsg">Guardado.</p>';
    if ($msg) echo '<p class="err">' . h($msg) . '</p>';
    echo '<form method="post" class="card"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="art_cod" value="' . h($id ?: '') . '"><div class="form">';
    echo '<label>Descripción<input name="art_des" maxlength="30" value="' . h($a['art_des']) . '" required></label>';
    $sel = function ($name, $label, $opts, $val, $ko, $kt) {
        echo '<label>' . $label . '<select name="' . $name . '"><option value="">—</option>';
        foreach ($opts as $o) echo '<option value="' . h($o[$ko]) . '"' . ((string)$o[$ko] === (string)$val ? ' selected' : '') . '>' . h($o[$kt]) . '</option>';
        echo '</select></label>';
    };
    $sel('art_cai', 'Familia (caja)', $fams, $a['art_cai'], 'g_cod', 'g_des');
    $sel('art_ven', 'Grupo de ventas', $vens, $a['art_ven'], 'g_cod', 'g_des');
    foreach ($ivas as &$i) $i['t'] = rtrim(rtrim(number_format((float)$i['tpci'], 2, ',', ''), '0'), ',') . ' %'; unset($i);
    $sel('art_iva', 'IVA', $ivas, $a['art_iva'], 'g_cod', 't');
    echo '<label>Coste<input name="art_cos" value="' . h($a['art_cos']) . '"></label><label>Código de barras<input name="art_bar" maxlength="16" value="' . h($a['art_bar']) . '"></label></div>';
    echo '<h2>Precios por tarifa (IVA incluido)</h2><div class="scroll"><table><tr><th>Tarifa</th><th>Precio</th><th>Dto. %</th><th>Quitar</th></tr>';
    $usadas = [];
    foreach ($tars as $t) {
        $usadas[] = (int)$t['art_tar']; $k = (int)$t['art_tar'];
        echo '<tr><td>' . $k . ' ' . h($tarN[$k] ?? '') . '</td><td><input size="8" name="tar[' . $k . '][pv]" value="' . h($t['pv1']) . '"></td><td><input size="5" name="tar[' . $k . '][dto]" value="' . h($t['dto1']) . '"></td><td><input type="checkbox" name="tar[' . $k . '][del]" value="1"></td></tr>';
    }
    foreach ($tarN as $k => $n) if (!in_array($k, $usadas, true))
        echo '<tr><td>' . $k . ' ' . h($n) . ' <span class="mut">(añadir)</span></td><td><input size="8" name="tar[' . $k . '][pv]" value=""></td><td><input size="5" name="tar[' . $k . '][dto]" value=""></td><td></td></tr>';
    echo '</table></div><p><button>Guardar</button></p></form>';
    foot(); exit;
}

$qs = trim((string)($_GET['q'] ?? '')); $fam = intn($_GET['fam'] ?? ''); $pg = max(1, (int)($_GET['p'] ?? 1)); $per = 50;
$w = []; $p = [];
if ($qs !== '') {
    if (ctype_digit($qs)) { $w[] = '(a.art_cod = ? OR a.art_bar = ?)'; $p[] = (int)$qs; $p[] = $qs; }
    else { $w[] = 'a.art_des LIKE ?'; $p[] = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $qs) . '%'; }
}
if ($fam !== null) { $w[] = 'a.art_cai = ?'; $p[] = $fam; }
$where = $w ? ' WHERE ' . implode(' AND ', $w) : '';
$total = (int)q1('SELECT COUNT(*) n FROM t11art a' . $where, $p)['n'];
$rows = q('SELECT a.art_cod, a.art_des, a.art_cai, f.g_des fam, i.tpci, t.pv1 FROM t11art a LEFT JOIN t32cai f ON f.g_cod = a.art_cai LEFT JOIN t14iva i ON i.g_cod = a.art_iva LEFT JOIN t11tar t ON t.art_cod = a.art_cod AND t.art_tar = 1' . $where . ' ORDER BY a.art_des LIMIT ' . $per . ' OFFSET ' . (($pg - 1) * $per), $p);
echo '<h1>Artículos <span class="mut">(' . $total . ')</span></h1><form class="bar" method="get"><input name="q" placeholder="Código, barras o descripción" value="' . h($qs) . '"><select name="fam"><option value="">Todas las familias</option>';
foreach ($fams as $f) echo '<option value="' . (int)$f['g_cod'] . '"' . ($fam === (int)$f['g_cod'] ? ' selected' : '') . '>' . h($f['g_des']) . '</option>';
echo '</select><button>Buscar</button><a class="btn sec" href="?nuevo=1">+ Nuevo</a></form><div class="scroll"><table><tr><th>Cód.</th><th>Descripción</th><th>Familia</th><th class="n">IVA</th><th class="n">Precio tarifa 1</th></tr>';
foreach ($rows as $r)
    echo '<tr><td><a href="?id=' . (int)$r['art_cod'] . '">' . (int)$r['art_cod'] . '</a></td><td>' . h($r['art_des']) . '</td><td>' . h($r['fam']) . '</td><td class="n">' . ($r['tpci'] !== null ? rtrim(rtrim(number_format((float)$r['tpci'], 2, ',', ''), '0'), ',') . ' %' : '') . '</td><td class="n">' . ($r['pv1'] !== null ? money($r['pv1']) : '') . '</td></tr>';
echo '</table></div><div class="pager">';
$base = '?q=' . urlencode($qs) . '&fam=' . urlencode((string)($fam ?? '')) . '&p=';
if ($pg > 1) echo '<a class="btn sec" href="' . $base . ($pg - 1) . '">← Anterior</a>';
if ($pg * $per < $total) echo '<a class="btn sec" href="' . $base . ($pg + 1) . '">Siguiente →</a>';
echo '<span class="mut">Página ' . $pg . ' de ' . max(1, (int)ceil($total / $per)) . '</span></div>';
foot();
