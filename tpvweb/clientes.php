<?php
require __DIR__ . '/inc/app.php'; require_login();
$tarN = []; foreach (q('SELECT g_cod, g_des FROM t11artn ORDER BY g_cod') as $r) $tarN[(int)$r['g_cod']] = $r['g_des'];
$msg = '';
// 5.99 (20/12/2026, l'usuari: «en la ficha de clientes, al lado del nombre ha de poner el número que hay, y al lado el número que tiene plantilla»
// → «días que tiene plantilla»; 5.100: «solo lo veremos si entramos en su ficha, ha de haber una P»: a la llista, P; a la fitxa, els dies): client => dies de la plantilla d'encàrrecs (1..7 = dl..dg, 8 i 9 = festius)
const DIES_PL = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo', 8 => 'festivo 1', 9 => 'festivo 2'];
function cli_dies_plantilla(?int $cli = null): array {
    $o = [];
    try { foreach (q("SELECT DISTINCT tpv_cli, tpv_dia FROM t70encl WHERE COALESCE(tpv_tra, '') = ''" . ($cli === null ? '' : ' AND tpv_cli = ?') . ' ORDER BY tpv_cli, tpv_dia', $cli === null ? [] : [$cli]) as $r) $o[(int)$r['tpv_cli']][] = (int)$r['tpv_dia']; }
    catch (Throwable $e) { error_log('tpvweb clientes plantilla: ' . $e->getMessage()); }   // base sense T70ENCL
    return $o;
}
function cli_dies_noms(array $d): string { return implode(', ', array_map(fn($x) => DIES_PL[$x] ?? (string)$x, $d)); }
$campos = ['cli_nom' => 30, 'cli_nom1' => 30, 'cli_dom' => 30, 'cli_cpo' => 5, 'cli_pob' => 30, 'cli_pro' => 20, 'cli_dni' => 12, 'cli_te1' => 12, 'cli_te2' => 12, 'cli_mail' => 50];
$etq = ['cli_nom' => 'Nombre', 'cli_nom1' => 'Nombre comercial', 'cli_dom' => 'Domicilio', 'cli_cpo' => 'C. postal', 'cli_pob' => 'Población', 'cli_pro' => 'Provincia', 'cli_dni' => 'NIF', 'cli_te1' => 'Teléfono 1', 'cli_te2' => 'Teléfono 2', 'cli_mail' => 'Correo'];

/** 5.118 (21/12/2026, l'usuari: «sí, hazlo» → borrar un client de la botiga amb la paperera i contrasenya, norma 2.534):
 *  què té aquest client a la botiga (tiquets d'aquest any i de l'anterior, crèdits, encàrrecs, plantilla). Buit = es pot esborrar. */
function cli_usos(int $id): array {
    $u = [];
    $n = 0; foreach (any_ara() ? [any_ara(), any_ara() - 1] : [0] as $y) { try { any_posa($y); $n += (int)(q1('SELECT COUNT(*) n FROM t21cab WHERE tpv_cli = ?', [$id])['n'] ?? 0); } catch (Throwable $e) {} }
    any_torna(); if ($n) $u[] = $n . ' tiquet' . ($n === 1 ? '' : 's');
    foreach ([['SELECT COUNT(*) n FROM ' . tcre() . ' WHERE g_cli = ?', 'crédito'], ['SELECT COUNT(*) n FROM t71enc WHERE tpv_cli = ?', 'encargo'], ['SELECT COUNT(*) n FROM t70encl WHERE tpv_cli = ?', 'línea de plantilla']] as [$sql, $t])
        { try { $k = (int)(q1($sql, [$id])['n'] ?? 0); if ($k) $u[] = $k . ' ' . $t . ($k === 1 ? '' : 's'); } catch (Throwable $e) {} }
    return $u;
}
// Paperera: SEMPRE la contrasenya de qui treballa a la caixa (o la llave mestra). Sense res a nom seu = s'esborra; amb alguna cosa = només baixa
// (cli_fecb), perquè els tiquets i crèdits han de quedar (decisió meva: a la caixa ni la llave mestra esborra tiquets, que són de la Z i de VeriFactu).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['esborrar'])) {
    csrf_check();
    $id = (int)($_POST['cli_cod'] ?? 0); $cla = trim((string)($_POST['clave'] ?? ''));
    $c = $id ? q1('SELECT cli_cod, cli_nom FROM t12cli WHERE cli_cod = ?', [$id]) : null;
    $err = '';
    if (!$c) $err = 'Cliente no encontrado.';
    elseif (freno_bloqueado('cod') && !desbloquear_maestra($cla)) $err = 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.';
    elseif (!es_maestra($cla)) {
        $tc = (int)($_SESSION['treb_cod'] ?? 0);
        $t = $tc ? q1('SELECT g_cod, g_des, g_cla FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [$tc]) : null;
        $code = trim((string)($t['g_cla'] ?? ''));
        if ($t && directa_oficina() && ($B = base_empresa()) !== '') { try { $w = q1("SELECT g_cla FROM `$B`.trabajo WHERE g_cod = ?", [$tc]); if ($w) $code = trim((string)$w['g_cla']); } catch (Throwable $x) {} }
        if (!$t) $err = 'Entra en la caja con tu código para poder borrar (o escribe la llave maestra).';
        elseif ($code === '') $err = $t['g_des'] . ' no tiene contraseña: ponla en la Oficina (Treballadors › Dades › Clau).';
        elseif (!preg_match('/^\d{4,9}$/', $cla) || !seg_clau_treb($tc, $code, $cla)) { freno_fallo('cod'); usleep(700000); $err = 'Contraseña incorrecta.'; }
    }
    if ($err === '') {
        try {
            $us = cli_usos($id);
            if ($us) { ex('UPDATE t12cli SET cli_fecb = ? WHERE cli_cod = ?', [date('Y-m-d'), $id]); $ok = 'baixa'; }
            else { ex('DELETE FROM t12cli WHERE cli_cod = ?', [$id]); $ok = 'esb'; }
            registre_tpv('client_' . $ok, $id . ' ' . trim((string)$c['cli_nom']));
            header('Location: clientes.php?' . ($ok === 'esb' ? 'esb=' . rawurlencode(trim((string)$c['cli_nom'])) : 'id=' . $id . '&baixa=1')); exit;
        } catch (Throwable $e) { $err = 'No se pudo borrar: ' . err_msg($e); }
    }
    header('Location: clientes.php?id=' . $id . '&err=' . rawurlencode($err)); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = intn($_POST['cli_cod'] ?? '');
    $vals = []; foreach ($campos as $c => $len) { $s = mb_substr(trim((string)($_POST[$c] ?? '')), 0, $len); $vals[$c] = $s === '' ? null : $s; }
    $vals['cli_tarf'] = intn($_POST['cli_tarf'] ?? ''); $vals['cli_dto'] = num($_POST['cli_dto'] ?? '');
    if (!$vals['cli_nom']) $msg = 'El nombre es obligatorio.';
    else try {
        if (!$id) {
            $id = (int)(q1('SELECT MAX(cli_cod) m FROM t12cli')['m'] ?? 0) + 1;
            $cols = array_merge(['cli_cod', 'cli_alta'], array_keys($vals));
            ex('INSERT INTO t12cli (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_merge([$id, date('Y-m-d')], array_values($vals)));
        } else {
            ex('UPDATE t12cli SET ' . implode(',', array_map(fn($c) => "$c=?", array_keys($vals))) . ' WHERE cli_cod=?', array_merge(array_values($vals), [$id]));
        }
        header('Location: clientes.php?id=' . $id . '&ok=1'); exit;
    } catch (Throwable $e) { $msg = 'Error al guardar: ' . err_msg($e); }
}

head('Clientes', 'clientes.php');
if (isset($_GET['id']) || isset($_GET['nuevo'])) {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $c = $id ? q1('SELECT * FROM t12cli WHERE cli_cod = ?', [$id]) : [];
    if ($id && !$c) { echo '<p class="err">Cliente no encontrado.</p>'; foot(); exit; }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') $c = array_merge($c, $_POST);
    $dp = $id ? (cli_dies_plantilla($id)[$id] ?? []) : [];
    echo '<h1>' . ($id ? h(trim((string)($c['cli_nom'] ?? ''))) . ' · nº ' . $id . ($dp ? ' · <span style="background:#d9b8f0;color:#000;border-radius:6px;padding:0 .3em">P</span> <small style="font-size:.6em">plantilla ' . count($dp) . (count($dp) === 1 ? ' día: ' : ' días: ') . h(cli_dies_noms($dp)) . '</small>' : '') : 'Nuevo cliente') . '</h1><p><a href="clientes.php">← Volver al listado</a></p>';
    if (isset($_GET['ok'])) echo '<p class="okmsg">Guardado.</p>';
    if (isset($_GET['baixa'])) echo '<p class="okmsg">Tiene tiquets, créditos o encargos a su nombre: no se borra, queda DE BAJA (ya no sale al buscar).</p>';
    if (!empty($_GET['err'])) echo '<p class="err">' . h((string)$_GET['err']) . '</p>';
    if ($id && !empty($c['cli_fecb'])) echo '<p class="err">De baja desde el ' . h(fecha_es($c['cli_fecb'])) . '.</p>';
    if ($msg) echo '<p class="err">' . h($msg) . '</p>';
    echo '<form method="post" class="card"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="cli_cod" value="' . h($id ?: '') . '"><div class="form">';
    foreach ($campos as $k => $len) echo '<label>' . $etq[$k] . '<input name="' . $k . '" maxlength="' . $len . '" value="' . h($c[$k] ?? '') . '"></label>';
    echo '<label>Tarifa<select name="cli_tarf"><option value="">— (tarifa 1)</option>';
    foreach ($tarN as $k => $n) echo '<option value="' . $k . '"' . ((string)($c['cli_tarf'] ?? '') === (string)$k ? ' selected' : '') . '>' . $k . ' ' . h($n) . '</option>';
    echo '</select></label><label>Descuento %<input name="cli_dto" value="' . h($c['cli_dto'] ?? '') . '"></label></div><p><button>Guardar</button></p></form>';
    // 5.118: paperera amb contrasenya (la de qui treballa a la caixa o la llave mestra); el camp no és type=password (norma del navegador)
    if ($id && empty($c['cli_fecb'])) {
        $us = cli_usos($id);
        echo '<form method="post" class="card" style="border:2px solid #c62828"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="cli_cod" value="' . $id . '"><input type="hidden" name="esborrar" value="1">'
           . '<p><b>🗑 ' . ($us ? 'Dar de baja' : 'Borrar este cliente') . '</b> · ' . h($us ? 'tiene ' . implode(', ', $us) . ': no se borra, queda de baja' : 'no tiene nada a su nombre: se borra la ficha') . '</p>'
           . '<label>Tu contraseña <input name="clave" class="pwd" inputmode="numeric" autocomplete="off" autocorrect="off" spellcheck="false" required style="-webkit-text-security:disc;font-size:20px;width:10em"></label> '
           . '<button style="background:#ffd6d6;color:#000;border:2px solid #c62828">🗑 ' . ($us ? 'DAR DE BAJA' : 'BORRAR') . '</button></form>';
    }
    if ($id) {
        echo '<h2>Últimas compras</h2><div class="scroll"><table><tr><th>Fecha</th><th>Z</th><th>Nº</th><th class="n">Total</th></tr>';
        $cmp = []; foreach (any_ara() ? [any_ara(), any_ara() - 1] : [0] as $y) { any_posa($y); foreach (q('SELECT tpv_fec, tpv_z, tpv_doc, tpv_tot FROM t21cab WHERE tpv_cli = ? ORDER BY tpv_fec DESC, tpv_doc DESC LIMIT 20', [$id]) as $r) $cmp[] = $r + ['y' => $y]; }
        any_torna();   // 5.58: també les de l'any passat
        foreach (array_slice($cmp, 0, 20) as $r)
            echo '<tr><td>' . fecha_es($r['tpv_fec']) . '</td><td>' . (int)$r['tpv_z'] . '</td><td><a href="ventas.php?z=' . (int)$r['tpv_z'] . '&doc=' . (int)$r['tpv_doc'] . ($r['y'] ? '&any=' . $r['y'] : '') . '">' . (int)$r['tpv_doc'] . '</a></td><td class="n">' . money($r['tpv_tot']) . '</td></tr>';
        echo '</table></div>';
    }
    foot(); exit;
}
// 3.70 (30/11/2026, l'usuari: «en clientes en TPV el buscador igual que en la oficina»): NORMA GENERAL, el quadre de noms per ordre alfabètic
// amb el buscador a dalt (nom, nom comercial, NIF, telèfon, població o codi), com Oficina › Clients
require_once __DIR__ . '/inc/llista_quadre.php';
$items = []; $dpl = cli_dies_plantilla();
foreach (q("SELECT cli_cod, cli_nom, cli_nom1, cli_dni, cli_pob, cli_te1, cli_te2, cli_fecb FROM t12cli ORDER BY TRIM(cli_nom), cli_cod") as $r)
    $items[] = ['c' => (int)$r['cli_cod'], 'n' => (string)$r['cli_nom'], 'num' => (int)$r['cli_cod'], 'pl' => isset($dpl[(int)$r['cli_cod']]), 'sub' => trim((string)$r['cli_pob']),
                'x' => trim($r['cli_nom1'] . ' ' . $r['cli_dni'] . ' ' . $r['cli_te1'] . ' ' . $r['cli_te2'] . ' ' . $r['cli_pob']), 'f' => [empty($r['cli_fecb']) ? 'act' : 'baixa']];
echo '<h1>Clientes</h1>';
if (!empty($_GET['esb'])) echo '<p class="okmsg">Cliente «' . h((string)$_GET['esb']) . '» borrado.</p>';
llista_quadre(['items' => $items, 'href' => 'clientes.php?id=', 'nou' => ['?nuevo=1', 'Nuevo cliente'], 'buscar' => 'Buscar por nombre, NIF, teléfono, población o código...',
               'filtres' => ['tots' => ['👥', 'Todos'], 'baixa' => ['⛔', 'De baja']]]);   // 5.118: els de baixa, apart
foot();
