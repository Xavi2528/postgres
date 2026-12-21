<?php
require __DIR__ . '/inc/app.php'; require_login();
$TIPUS = [1 => 'CAIXER/A', 2 => 'Supervisor', 3 => 'Altres', 4 => 'Extern'];
$PRE_CAIXERA = 'NNNNNSNNNNNNNNNNNNNNNSNNNNNNNNNNNNNNNNSS'; /* 5.98: la mateixa plantilla que l'Oficina (CAIXERA_ACC): 6, 22, 39 i 40 */ $PRE_SUPER = str_repeat('S', 40);   // 5.03: 40 lletres, 39 = DEVOLUCIONS
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['g_cod'] ?? 0);
    // 4.20 (07/12/2026, revisió de seguretat): a Funcions s'hi entra sense contrasenya; per canviar, donar d'alta o de baixa un treballador cal la de
    // qui ho fa (o la llave maestra). Si no, des de qualsevol caixa es podia canviar la clau o els permisos d'un altre.
    $jo = (int)($_SESSION['func_caj'] ?? 0); $kj = trim((string)($_POST['clau_jo'] ?? ''));
    $cJo = (string)(q1('SELECT g_cla FROM t13tra WHERE g_cod = ?', [$jo])['g_cla'] ?? '');
    if (freno_bloqueado('cod')) $okJo = desbloquear_maestra($kj); else $okJo = es_maestra($kj) || ($jo > 0 && seg_clau_treb($jo, $cJo, $kj));
    if (!$okJo) { freno_fallo('cod'); usleep(600000); $err = 'Contraseña incorrecta: no se ha cambiado nada. Pon la tuya (la de quien ha entrado en Funcions) o la llave maestra.'; }
    $vellaCla = trim((string)(q1('SELECT g_cla FROM t13tra WHERE g_cod = ?', [$id])['g_cla'] ?? ''));
    if ($err === '' && isset($_POST['borrar']) && $id) {                       // se da de baja (no se pierde el histórico)
        ex('UPDATE t13tra SET g_baja = ?, g_act = 0 WHERE g_cod = ?', [date('Y-m-d'), $id]);
        if (directa_oficina() && ($B = base_empresa()) !== '') { try { ex("UPDATE `$B`.trabajo SET g_baja = ? WHERE g_cod = ?", [date('Y-m-d'), $id]); } catch (Throwable $e) { error_log('tpvweb trabajadores baixa oficina: ' . $e->getMessage()); } }
        header('Location: trabajadores.php'); exit;
    }
    $nom = trim((string)($_POST['g_des'] ?? ''));
    $tipo = max(1, min(4, (int)($_POST['g_tra'] ?? 1)));
    $acc = ''; for ($i = 1; $i <= 40; $i++) $acc .= isset($_POST['p'][$i]) ? 'S' : 'N';
    $cla = trim((string)($_POST['g_cla'] ?? ''));
    if ($err !== '') { /* contrasenya de qui ho fa incorrecta: no es desa res */ }
    elseif ($nom === '') $err = 'El nombre es obligatorio.';
    elseif (!$id) $err = 'Código no válido.';
    elseif ($cla !== '' && !preg_match('/^\d{4,7}$/', $cla)) $err = 'La clave ha de ser de números, de 4 a 7 cifras.';   // 2.77: 4 a 7 (la llave maestra, 8 o más)
    else {
        $v = [mb_substr($nom, 0, 20), $cla !== '' ? (directa_oficina() && base_empresa() !== '' ? seg_clau_desar(db(), base_empresa(), $cla) : mb_substr($cla, 0, 10)) : $vellaCla, $tipo,   // en blanc = la que tenia
              $tipo <= 2 ? 1 : 0, $acc,
              trim((string)$_POST['g_dom']) ?: null, trim((string)$_POST['g_pob']) ?: null, trim((string)$_POST['g_te1']) ?: null, trim((string)$_POST['g_te2']) ?: null,
              trim((string)$_POST['g_dni']) ?: null, trim((string)$_POST['g_cat']) ?: null, trim((string)$_POST['g_bmp']) ?: null];
        if (q1('SELECT 1 x FROM t13tra WHERE g_cod = ?', [$id]))
            ex('UPDATE t13tra SET g_des=?, g_cla=?, g_tra=?, g_caj=?, g_acc=?, g_dom=?, g_pob=?, g_te1=?, g_te2=?, g_dni=?, g_cat=?, g_bmp=? WHERE g_cod=?', array_merge($v, [$id]));
        else
            ex('INSERT INTO t13tra (g_des, g_cla, g_tra, g_caj, g_acc, g_dom, g_pob, g_te1, g_te2, g_dni, g_cat, g_bmp, g_cod, g_tpv, g_tie, g_alta) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1,0,?)', array_merge($v, [$id, date('Y-m-d')]));
        // 3.68 (30/11/2026, l'usuari: «en tienda, si eres administrador, en los trabajadores al modificar no se queda grabado»): a la botiga directa
        // la fitxa de l'Oficina (TRABAJO) mana i en cada entrada es copia sobre t13tra (caixers_oficina): el canvi es desa també a TRABAJO
        if (directa_oficina() && ($B = base_empresa()) !== '') {
            try {
                if (q1("SELECT 1 x FROM `$B`.trabajo WHERE g_cod = ?", [$id]))
                    ex("UPDATE `$B`.trabajo SET g_des=?, g_cla=?, g_tra=?, g_caj=?, g_acc=?, g_dom=?, g_pob=?, g_te1=?, g_te2=?, g_dni=?, g_cat=?, g_bmp=? WHERE g_cod=?", array_merge($v, [$id]));
                else
                    ex("INSERT INTO `$B`.trabajo (g_des, g_cla, g_tra, g_caj, g_acc, g_dom, g_pob, g_te1, g_te2, g_dni, g_cat, g_bmp, g_cod, g_tpv, g_ofi, g_ac, g_ser, g_alta) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1,0,?,'A',?)",
                       array_merge($v, [$id, str_repeat('0', 200), date('Y-m-d')]));
            } catch (Throwable $e) { error_log('tpvweb trabajadores oficina: ' . $e->getMessage()); $err = 'Guardado en la tienda, pero no en la ficha de la Oficina: ' . $e->getMessage(); }
        }
        if ($err === '') { header('Location: trabajadores.php?c=' . $id . '&ok=1'); exit; }   // 3.70: torna a la fitxa (es veu el que s'ha desat); amb error, surt el missatge
    }
}
head('Treballadors', 'trabajadores.php');
echo '<h1>Treballadors</h1>';
if (isset($_GET['ok'])) echo '<p style="background:#e5f4e5;padding:8px;border-radius:8px">Guardado.</p>';
if ($err) echo '<p style="color:#b00020;font-weight:bold">' . h($err) . '</p>';

if (isset($_GET['c']) || isset($_GET['nuevo']) || $err) {
    // 3.70: el codi nou, el següent lliure també a la fitxa de l'Oficina (TRABAJO), perquè no trepitgi un treballador d'una altra botiga o de l'Oficina
    $maxNou = (int)(q1('SELECT MAX(g_cod) m FROM t13tra')['m'] ?? 0);
    if (isset($_GET['nuevo']) && directa_oficina() && ($B = base_empresa()) !== '') { try { $maxNou = max($maxNou, (int)(q1("SELECT MAX(g_cod) m FROM `$B`.trabajo")['m'] ?? 0), (int)(q1("SELECT MAX(g_cod) m FROM `$B`.t13tra")['m'] ?? 0)); } catch (Throwable $e) {} }
    $id = $err ? (int)$_POST['g_cod'] : (isset($_GET['nuevo']) ? $maxNou + 1 : (int)$_GET['c']);
    $r = q1('SELECT * FROM t13tra WHERE g_cod = ?', [$id]) ?: ['g_cod' => $id, 'g_des' => '', 'g_cla' => '', 'g_tra' => 1, 'g_acc' => $PRE_CAIXERA];
    if ($err) $r = array_merge($r, ['g_des' => $_POST['g_des'], 'g_cla' => $_POST['g_cla'], 'g_tra' => (int)$_POST['g_tra']]);
    $acc = perm_acc($r['g_acc'] ?? '');
    $esNuevo = !q1('SELECT 1 x FROM t13tra WHERE g_cod = ?', [$id]);
    echo '<p><a href="trabajadores.php">← Todos</a></p><form method="post" class="card"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="g_cod" value="' . $id . '"><div class="form" style="display:grid;grid-template-columns:140px 1fr;gap:8px;max-width:640px">';
    $f = fn($lbl, $name, $val, $extra = '') => '<label>' . $lbl . '</label><input name="' . $name . '" value="' . h($val) . '" ' . $extra . '>';
    echo '<label>Codi</label><b>' . $id . ($esNuevo ? ' (nuevo)' : '') . '</b>';
    echo $f('Nom', 'g_des', $r['g_des'], 'maxlength="20" required') . $f('Clau', 'g_cla', '', 'class="pwd" autocomplete="off" data-lpignore="true" data-1p-ignore placeholder="' . (trim((string)($r['g_cla'] ?? '')) !== '' ? '•••••• (en blanco = no cambia)' : '') . '" maxlength="7" inputmode="numeric" pattern="\d{4,7}" title="Números, de 4 a 7 cifras"') . $f('Img./RFID', 'g_bmp', $r['g_bmp'] ?? '');
    echo '<label>Tipus</label><div>';
    foreach ($TIPUS as $k => $n) echo '<label style="margin-right:12px"><input type="radio" name="g_tra" value="' . $k . '"' . ((int)$r['g_tra'] === $k ? ' checked' : '') . ' onclick="preset(' . $k . ')"> ' . h($n) . '</label>';
    echo '</div>';
    echo $f('Domicili', 'g_dom', $r['g_dom'] ?? '') . $f('Població', 'g_pob', $r['g_pob'] ?? '') . $f('Categoria', 'g_cat', $r['g_cat'] ?? '') . $f('DNI', 'g_dni', $r['g_dni'] ?? '') . $f('Telèfon', 'g_te1', $r['g_te1'] ?? '') . $f('Telèfon 2', 'g_te2', $r['g_te2'] ?? '');
    echo '</div><h2>Permisos (CLAUS)</h2><p><button type="button" class="sec" onclick="preset(1)">Caixer/a</button> <button type="button" class="sec" onclick="preset(2)">Supervisor (todo)</button> <button type="button" class="sec" onclick="todos(false)">Quitar todo</button></p>';
    echo '<div style="columns:2 320px;font-size:14px">';
    foreach (PERMISOS as $i => $n) echo '<label style="display:block;padding:2px 0"><input type="checkbox" name="p[' . ($i + 1) . ']" value="1"' . ($acc[$i] === 'S' ? ' checked' : '') . '> ' . h($n) . '</label>';
    echo '</div><p><label><b>Tu contraseña</b> (o la llave maestra) para guardar: <input name="clau_jo" class="pwd" type="text" required autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:14ch"></label></p><p><button>Aceptar</button> ' . ($esNuevo ? '' : '<button class="bad" name="borrar" value="1" onclick="return confirm(\'¿Dar de baja a este trabajador?\')">Borrar (baja)</button>') . ' <a class="btn sec" href="trabajadores.php">Cancelar</a></p></form>';
    echo '<script>const PRE = {1: ' . json_encode($PRE_CAIXERA) . ', 2: ' . json_encode($PRE_SUPER) . '};
function aplica(s){document.querySelectorAll("input[name^=\"p[\"]").forEach((c,i)=>c.checked=s[i]==="S");}
function preset(k){ if (PRE[k]) aplica(PRE[k]); } function todos(v){document.querySelectorAll("input[name^=\"p[\"]").forEach(c=>c.checked=v);}</script>';
    foot(); exit;
}
// 3.70 (30/11/2026, l'usuari: «en Funcions Treballadors no sale como en la presencia»): NORMA GENERAL, el quadre de noms per ordre alfabètic
// amb el buscador; en verd les que són en actiu
require_once __DIR__ . '/inc/llista_quadre.php';
$items = [];
foreach (q('SELECT g_cod, g_des, g_tra, g_caj, g_act, g_hore, g_baja, g_dni, g_te1 FROM t13tra ORDER BY TRIM(g_des), g_cod') as $t) {
    $bx = !empty($t['g_baja']) && (string)$t['g_baja'] <= date('Y-m-d');
    $fl = $bx ? ['baixa'] : []; if (!$bx && !empty($t['g_act'])) $fl[] = 'act'; if (!empty($t['g_caj'])) $fl[] = 'caj';
    $items[] = ['c' => (int)$t['g_cod'], 'n' => (string)$t['g_des'], 'on' => !$bx && !empty($t['g_act']), 'f' => $fl, 'x' => trim($t['g_dni'] . ' ' . $t['g_te1']),
                'sub' => $bx ? 'baja' : (!empty($t['g_act']) ? '🟢 desde ' . substr((string)$t['g_hore'], 0, 5) : ($TIPUS[(int)$t['g_tra']] ?? ''))];
}
llista_quadre(['items' => $items, 'href' => 'trabajadores.php?c=', 'nou' => ['trabajadores.php?nuevo=1', 'Nuevo trabajador'], 'buscar' => 'Buscar por nombre o código...',
               'filtres' => ['tots' => ['👥', 'Todos'], 'act' => ['🟢', 'En activo'], 'caj' => ['💰', 'Cajeros/as'], 'baixa' => ['⛔', 'Bajas']]]);
foot();
