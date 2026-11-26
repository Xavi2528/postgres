<?php
// Administración multiempresa (fase 1): crear la base central, dar de alta empresas y tiendas, y sus usuarios.
// Solo para el administrador del servicio: desde el propio servidor, o con la clave 'admin_central' de config.php.
require __DIR__ . '/inc/app.php';
require_once __DIR__ . '/inc/central.php';

function admin_ok(): bool { return es_local() || !empty($_SESSION['superadmin']); }
function volver(string $q = '', string $msg = ''): void { if ($msg !== '') $_SESSION['multi_msg'] = $msg; header('Location: multi.php' . ($q !== '' ? '?' . $q : '')); exit; }

$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
$url = fn(string $slug) => (($_SERVER['HTTP_HOST'] ?? '') !== '' ? ($GLOBALS['https'] ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : '') . $base . $slug;
$err = '';
if (cfg('driver') !== 'mysql') exit('La multiempresa necesita MariaDB/MySQL (driver mysql en config.php).');
if (isset($_GET['salir'])) { unset($_SESSION['superadmin']); header('Location: tpv.html'); exit; }   // SORTIR: cierra la administración y va a la entrada del TPV

// ---- Entrada del administrador desde fuera del servidor ----
if (!admin_ok()) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $pw = (string)cfg('admin_central'); $in = (string)($_POST['clave'] ?? '');
        if (freno_bloqueado('admin')) { usleep(600000); $err = 'Demasiados intentos. Espera 15 minutos.'; }
        elseif (($pw !== '' && strlen($in) > 0 && (str_starts_with($pw, '$2y$') || str_starts_with($pw, '$argon') ? password_verify($in, $pw) : (strlen($pw) >= 10 && hash_equals($pw, $in)))) || es_maestra($in)) {   // o la llave maestra
            freno_ok('admin'); session_regenerate_id(true); $_SESSION['superadmin'] = 1;
            if (central_existe()) central_log('admin_entrar');
            header('Location: multi.php'); exit;
        } else { freno_fallo('admin'); usleep(600000); $err = 'Clave incorrecta.'; }
    }
    $sinClave = (string)cfg('admin_central') === '';
    ?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administración</title>
    <link rel="stylesheet" href="assets/style.css"></head><body class="login"><form method="post" class="card"><h1>Administración</h1>
    <?php if ($sinClave) echo '<p class="err">Esta página solo se abre desde el propio servidor, o poniendo una clave en admin_central de config.php (10 caracteres o más, o su hash).</p>';
    if ($err) echo '<p class="aviso" role="alert">⚠️ ' . h($err) . '</p>'; ?>
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><label>Clave<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="clave" value="" autofocus></label><button>Entrar</button></form><script src="assets/pwd.js"></script><script src="assets/android.js?v=1.71"></script></body></html><?php
    exit;
}

// ---- Acciones ----
$hay = central_existe();
if ($hay) { try { central_columnas(); } catch (Throwable $e) { error_log('tpvweb multi: ' . $e->getMessage()); } }   // v1.48: base de empresa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = (string)($_POST['a'] ?? ''); $eid = (int)($_POST['emp'] ?? 0);
    try {
        if ($a === 'desbloquear') {                                          // treu el fre d'intents (entrada, codis i llave maestra) de totes les adreces
            $n = 0; foreach (glob(sys_get_temp_dir() . '/tpvweb_*.json') ?: [] as $f) if (@unlink($f)) $n++;
            if ($hay) central_log('desbloquear_entradas', (string)$n);
            volver($eid ? 'emp=' . $eid : '', $n ? "Entradas desbloqueadas ($n bloqueos quitados)." : 'No había ninguna entrada bloqueada.');
        }
        if ($a === 'hash_maestra') {                                         // cifra la llave maestra para pegarla en config.local.php (no se guarda nada)
            $cl = trim((string)($_POST['clau'] ?? ''));
            if (strlen($cl) < 8) throw new RuntimeException('La llave maestra ha de tener 8 caracteres o más (las claves de las dependientas tienen de 4 a 7).');
            $hashMaestra = password_hash($cl, PASSWORD_DEFAULT);
        }
        if ($a === 'crear_central') { central_crear(); central_log('central_creada'); volver('', 'Base central creada.'); }
        if (!$hay) volver('', 'Primero crea la base central.');
        if ($a === 'empresa') {
            $slug = strtolower(trim((string)$_POST['slug'])); $nom = trim((string)$_POST['nombre']);
            if (!slug_ok($slug)) throw new RuntimeException('El nombre de la dirección solo puede tener letras minúsculas, números y guiones (2 a 40), y no puede ser una palabra reservada.');
            if ($nom === '') throw new RuntimeException('Falta el nombre de la empresa.');
            if (qc1('SELECT 1 x FROM empresas WHERE slug = ?', [$slug])) throw new RuntimeException('Ya hay una empresa con la dirección «' . $slug . '».');
            exc('INSERT INTO empresas (slug, nombre, cif, email, telefono, direccion, estado, creada) VALUES (?,?,?,?,?,?,1,NOW())',
                [$slug, mb_substr($nom, 0, 100), mb_substr(trim((string)$_POST['cif']), 0, 20) ?: null, mb_substr(trim((string)$_POST['email']), 0, 120) ?: null,
                 mb_substr(trim((string)($_POST['telefono'] ?? '')), 0, 30) ?: null, mb_substr(trim((string)($_POST['direccion'] ?? '')), 0, 200) ?: null]);
            $eid = (int)dbc()->lastInsertId(); central_log('empresa_alta', $slug, $eid);
            volver('emp=' . $eid, 'Empresa creada. Ahora añade su tienda.');
        }
        if ($a === 'ficha') {
            exc('UPDATE empresas SET nombre = ?, cif = ?, email = ?, telefono = ?, direccion = ? WHERE id = ?',
                [mb_substr(trim((string)$_POST['nombre']), 0, 100), mb_substr(trim((string)$_POST['cif']), 0, 20) ?: null, mb_substr(trim((string)$_POST['email']), 0, 120) ?: null,
                 mb_substr(trim((string)$_POST['telefono']), 0, 30) ?: null, mb_substr(trim((string)$_POST['direccion']), 0, 200) ?: null, $eid]);
            central_log('empresa_ficha', '', $eid); volver('emp=' . $eid, 'Ficha guardada.');
        }
        if ($a === 'estado') {
            $st = (int)$_POST['estado']; if (!in_array($st, [0, 1, 2], true)) throw new RuntimeException('Estado no válido.');
            exc('UPDATE empresas SET estado = ? WHERE id = ?', [$st, $eid]); central_log('empresa_estado', (string)$st, $eid);
            volver('emp=' . $eid, $st === 1 ? 'Empresa activada.' : 'Empresa bloqueada: sus usuarios no pueden entrar.');
        }
        if ($a === 'tienda') {
            $nueva = ($_POST['modo'] ?? 'nueva') === 'nueva';
            $cod = (int)$_POST['codigo']; $nom = trim((string)$_POST['nombre']);
            $slugE = (string)(qc1('SELECT slug FROM empresas WHERE id = ?', [$eid])['slug'] ?? '');
            // base nova: el nom que s'escriu (p. ej. el del poble, creada buida a Plesk) o, si no se n'escriu cap, el que posa el programa
            $bNom = strtolower(trim((string)($_POST['db_nova'] ?? '')));
            if ($nueva && $bNom !== '' && !nombre_base_ok($bNom)) throw new RuntimeException('El nombre de la base solo puede tener letras sin acento, números y _.');
            $b = $nueva ? ($bNom !== '' ? $bNom : central_nombre_base_tienda($slugE)) : trim((string)($_POST['db'] ?? ''));
            if ($cod <= 0 || $nom === '') throw new RuntimeException('Falta el código o el nombre de la tienda.');
            if (!qc1('SELECT 1 x FROM empresas WHERE id = ?', [$eid])) throw new RuntimeException('Empresa no encontrada.');
            if (qc1('SELECT 1 x FROM tiendas WHERE empresa_id = ? AND codigo = ?', [$eid, $cod])) throw new RuntimeException('Esta empresa ya tiene una tienda con el código ' . $cod . '.');
            if (qc1('SELECT 1 x FROM tiendas WHERE db_nombre = ?', [$b])) throw new RuntimeException('Esa base ya es de otra tienda.');
            if ($nueva) {
                $cla = trim((string)($_POST['clave_enc'] ?? ''));
                // opcional: amb la botiga a la base de l'empresa, els treballadors surten de l'Oficina (fitxa Botiga > Caixer/a i dependentes)
                if ($cla !== '' && !preg_match('/^\d{4,7}$/', $cla)) throw new RuntimeException('La contraseña del encargado ha de ser de números, de 4 a 7 cifras.');
                central_crear_base_tienda($b, $nom, $cod, $cla);
            } elseif (!in_array($b, central_bases_tpv(), true)) throw new RuntimeException('La base «' . $b . '» no existe en el servidor o no tiene la estructura del tpvwin.');
            exc('INSERT INTO tiendas (empresa_id, codigo, nombre, db_nombre, activa, creada) VALUES (?,?,?,?,1,NOW())', [$eid, $cod, mb_substr($nom, 0, 100), $b]);
            $tid = (int)dbc()->lastInsertId();
            central_log($nueva ? 'tienda_alta_base_nueva' : 'tienda_alta', "$cod $b", $eid, null, $tid);
            if ($nueva && $cla === '') volver('emp=' . $eid, "Tienda creada con su base «{$b}». Ahora pulsa «Pasar a la base de la empresa» y, en Usuarios, marca esta tienda a quien tenga que entrar: los trabajadores salen de la Oficina.");
            if ($nueva) {
                $yaUno = (bool)qc1("SELECT 1 x FROM usuarios WHERE empresa_id = ? AND codigo = '1'", [$eid]);
                central_importar_trabajadores($tid);
                volver('emp=' . $eid, "Tienda creada con su base nueva «{$b}». Se entra por " . $url($b) . ' con el código 1 (ENCARREGAT/DA) y '
                    . ($yaUno ? 'la contraseña que ya tenía en las otras tiendas de la empresa (la que acabas de poner solo vale dentro de la tienda, en Funcions).' : 'la contraseña que has puesto.'));
            }
            volver('emp=' . $eid, 'Tienda añadida. Ahora puedes pasar sus trabajadores.');
        }
        if ($a === 'tienda_activa') {
            exc('UPDATE tiendas SET activa = ? WHERE id = ? AND empresa_id = ?', [(int)$_POST['activa'] ? 1 : 0, (int)$_POST['tienda'], $eid]);
            central_log('tienda_activa', (string)(int)$_POST['activa'], $eid, null, (int)$_POST['tienda']); volver('emp=' . $eid, 'Tienda actualizada.');
        }
        // 3.11 (26/11/2026, l'usuari: «me he equivocado», tienda unida a una base que no tocaba): treure la tienda de la llista.
        // Només treu l'enllaç de la central (i els permisos dels usuaris a aquesta tienda); cap base de dades es toca.
        if ($a === 'tienda_quitar') {
            $tid = (int)($_POST['tienda'] ?? 0);
            $t = qc1('SELECT * FROM tiendas WHERE id = ? AND empresa_id = ?', [$tid, $eid]); if (!$t) throw new RuntimeException('Tienda no encontrada.');
            if (!empty($t['en_empresa'])) throw new RuntimeException('Esta tienda ya trabaja en la base de la empresa: primero «Volver a su base».');
            exc('DELETE FROM usuario_tienda WHERE tienda_id = ?', [$tid]); exc('DELETE FROM tiendas WHERE id = ? AND empresa_id = ?', [$tid, $eid]);
            central_log('tienda_quitar', (string)$t['db_nombre'], $eid);
            volver('emp=' . $eid, 'Tienda quitada de la lista. Su base «' . $t['db_nombre'] . '» no se ha tocado.');
        }
        if ($a === 'base_empresa') {
            $bd = trim((string)($_POST['base_datos'] ?? '')); $bv = trim((string)($_POST['base_tpv'] ?? ''));
            $n = central_preparar_empresa($eid, $bd, $bv); central_log('empresa_base', "$bd / $bv", $eid);
            volver('emp=' . $eid, "Base de la empresa preparada ($n tablas en «{$bd}», vistas en «{$bv}»). Ahora puedes pasar las tiendas.");
        }
        if ($a === 'pasar_tienda' || $a === 'tienda_su_base') {
            $tid = (int)$_POST['tienda'];
            if (!qc1('SELECT 1 x FROM tiendas WHERE id = ? AND empresa_id = ?', [$tid, $eid])) throw new RuntimeException('Tienda no encontrada.');
            if ($a === 'tienda_su_base') { central_tienda_a_su_base($tid); central_log('tienda_su_base', '', $eid, null, $tid); volver('emp=' . $eid, 'La tienda vuelve a trabajar en su base propia. Sus usuarios tienen que volver a entrar.'); }
            [$nt, $nf, $any, $cons] = central_pasar_tienda($tid); central_log('tienda_a_empresa', "$nt tablas, $nf filas, año $any, conservades " . count($cons), $eid, null, $tid);
            volver('emp=' . $eid, "Tienda pasada a la base de la empresa: $nf filas de $nt tablas (año de trabajo $any)." . ($cons ? ' Se han conservado las ventas que ya había en la base de la empresa (' . array_sum($cons) . ' filas de ' . implode(', ', array_keys($cons)) . ').' : '') . ' Sus usuarios tienen que volver a entrar.');
        }
        if ($a === 'importar') {
            $tid = (int)$_POST['tienda'];
            if (!qc1('SELECT 1 x FROM tiendas WHERE id = ? AND empresa_id = ?', [$tid, $eid])) throw new RuntimeException('Tienda no encontrada.');
            [$c, $l, $s] = central_importar_trabajadores($tid); central_log('importar_trabajadores', "$c creados, $l enlazados", $eid, null, $tid);
            volver('emp=' . $eid, "Trabajadores: $c usuarios nuevos, $l accesos a la tienda añadidos." . ($s ? " $s no tienen contraseña: pónsela abajo para que puedan entrar." : ''));
        }
        if ($a === 'usuario') {
            $uid = (int)($_POST['uid'] ?? 0); $cod = trim((string)$_POST['codigo']); $nom = trim((string)$_POST['nombre']); $cla = (string)($_POST['clave'] ?? '');
            if ($cod === '' || !preg_match('/^[A-Za-z0-9._-]{1,20}$/', $cod) || $nom === '') throw new RuntimeException('Falta el código (letras y números, hasta 20) o el nombre.');
            if ($cla !== '' && !preg_match('/^\d{4,7}$/', $cla)) throw new RuntimeException('La contraseña ha de ser de números, de 4 a 7 cifras.');
            $dup = qc1('SELECT id FROM usuarios WHERE empresa_id = ? AND codigo = ? AND id <> ?', [$eid, $cod, $uid]);
            if ($dup) throw new RuntimeException('Ya hay otro usuario con el código ' . $cod . '.');
            $v = [$cod, mb_substr($nom, 0, 60), mb_substr(trim((string)($_POST['email'] ?? '')), 0, 120) ?: null, !empty($_POST['responsable']) ? 1 : 0, !empty($_POST['activo']) ? 1 : 0];
            if ($uid) {
                if (!qc1('SELECT 1 x FROM usuarios WHERE id = ? AND empresa_id = ?', [$uid, $eid])) throw new RuntimeException('Usuario no encontrado.');
                exc('UPDATE usuarios SET codigo = ?, nombre = ?, email = ?, responsable = ?, activo = ? WHERE id = ?', array_merge($v, [$uid]));
            } else {
                exc('INSERT INTO usuarios (codigo, nombre, email, responsable, activo, empresa_id, creado) VALUES (?,?,?,?,?,?,NOW())', array_merge($v, [$eid]));
                $uid = (int)dbc()->lastInsertId();
            }
            if ($cla !== '') exc('UPDATE usuarios SET clave = ? WHERE id = ?', [password_hash($cla, PASSWORD_DEFAULT), $uid]);
            // Tiendas donde puede entrar (solo de esta empresa); se conserva su código de trabajador si ya lo tenía
            $mis = array_map('intval', (array)($_POST['tiendas'] ?? []));
            foreach (qc('SELECT id FROM tiendas WHERE empresa_id = ?', [$eid]) as $t) {
                $tid = (int)$t['id'];
                if (in_array($tid, $mis, true)) exc('INSERT IGNORE INTO usuario_tienda (usuario_id, tienda_id, tra_cod) VALUES (?,?,?)', [$uid, $tid, ctype_digit($cod) ? (int)$cod : null]);
                else exc('DELETE FROM usuario_tienda WHERE usuario_id = ? AND tienda_id = ?', [$uid, $tid]);
            }
            central_log('usuario_guardar', $cod . ($cla !== '' ? ' (nueva contraseña)' : ''), $eid, $uid);
            volver('emp=' . $eid, 'Usuario guardado.');
        }
    } catch (Throwable $e) { $err = err_msg($e); }
}
$msg = (string)($_SESSION['multi_msg'] ?? ''); unset($_SESSION['multi_msg']);
$eid = (int)($_GET['emp'] ?? $_POST['emp'] ?? 0);
$emp = $hay && $eid ? qc1('SELECT * FROM empresas WHERE id = ?', [$eid]) : null;
$ESTADOS = [0 => 'Pendiente de confirmar', 1 => 'Activa', 2 => 'Bloqueada'];
?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administración multiempresa</title>
<link rel="stylesheet" href="assets/style.css?v=<?= h(rawurlencode(VERSION)) ?>"><style>.chk{display:flex;gap:12px;flex-wrap:wrap}.chk label{flex-direction:row;align-items:center;color:var(--ink);font-size:15px}</style></head><body>
<header class="top"><strong>ADMINISTRACIÓN MULTIEMPRESA</strong><span class="sp"></span><span class="yr">v<?= h(VERSION) ?></span>
<?= $emp ? '<a href="multi.php">◂ Empresas</a>' : '' ?><a class="salir" href="multi.php?salir=1">🚪 SORTIR</a></header><main>
<?php if ($msg) echo '<p class="okmsg"><b>' . h($msg) . '</b></p>'; if ($err) echo '<p class="err"><b>' . h($err) . '</b></p>';
$mCfg = (string)cfg('clave_maestra');
$mEst = $mCfg === '' ? '<b style="color:#b00020">no está puesta</b>' : (str_starts_with($mCfg, '$2y$') || str_starts_with($mCfg, '$argon') ? '<b style="color:#080">puesta (cifrada)</b>' : (strlen($mCfg) < 9 ? '<b style="color:#b00020">puesta en claro y corta: bloquea la entrada desde fuera; cífrala</b>' : 'puesta en claro (mejor cifrada)'));
echo '<details class="card"' . (isset($hashMaestra) || $mCfg === '' ? ' open' : '') . '><summary><b>🔑 Llave maestra</b> · ' . $mEst . '</summary>'
   . '<p>Vale en todas partes: entrada de empresa y tienda (con cualquier usuario), código de la dependienta, Funcions, esta administración y la Oficina. Se pone en <code>tpvweb/config.local.php</code> del servidor: <code>\'clave_maestra\' => \'…\'</code>.</p>'
   . (isset($hashMaestra) ? '<p>Copia esta línea en config.local.php (dentro del <code>return [ … ]</code>) y guarda:<br><input readonly style="width:100%;font:14px monospace" onclick="this.select()" value="' . h("'clave_maestra' => '" . $hashMaestra . "',") . '"></p>' : '')
   . '<form method="post" class="form"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="a" value="hash_maestra"><label>Llave maestra<input name="clau" type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore required></label><button>Cifrar</button></form>'
   . '<form method="post" style="margin-top:10px"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="a" value="desbloquear"><button class="sec">🔓 Desbloquear entradas</button> <small>Quita el bloqueo de 15 minutos por intentos fallidos (entrada, códigos y llave maestra) en todas las tiendas.</small></form></details>';
if (!es_multi()) echo '<div class="card"><b>La multiempresa aún no está activada.</b> Puedes preparar aquí la base central, las empresas y los usuarios sin que cambie nada. Cuando esté todo listo, pon <code>\'multi\' => true</code> en config.local.php y se entrará por la dirección de cada empresa.</div>';

if (!$hay): ?>
<div class="card"><h2>Base central</h2><p>La base central <b><?= h(central_nombre()) ?></b> todavía no existe. Guarda la lista de empresas, tiendas y usuarios (nunca ventas).</p>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="crear_central"><button>Crear la base central</button></form></div>
<?php elseif (!$emp): ?>
<h1>Empresas</h1>
<p><a class="btn" href="nueva_empresa.php" style="display:inline-block;padding:10px 18px;background:#8b5a1f;color:#fff;border-radius:6px;text-decoration:none;font-weight:700">➕ Empresa nueva (nombre, bases y estructura de una vez)</a></p>
<?php // 3.29 (l'usuari): els noms de les empreses i de les botigues surten de les seves fitxes a l'Oficina (la central s'hi posa)
foreach (qc('SELECT * FROM empresas WHERE base_datos IS NOT NULL') as $eN) central_tiendas_nom_oficina(central_nom_oficina($eN), qc('SELECT * FROM tiendas WHERE empresa_id = ?', [(int)$eN['id']])); ?>
<div class="scroll"><table><tr><th>Empresa</th><th>Dirección</th><th>Estado</th><th class="n">Tiendas</th><th class="n">Usuarios</th><th>Último acceso</th></tr>
<?php foreach (qc('SELECT e.*, (SELECT COUNT(*) FROM tiendas t WHERE t.empresa_id = e.id) nt, (SELECT COUNT(*) FROM usuarios u WHERE u.empresa_id = e.id) nu,
                    (SELECT MAX(ultimo_acceso) FROM usuarios u WHERE u.empresa_id = e.id) ua FROM empresas e ORDER BY e.nombre') as $e)
    echo '<tr><td><a href="multi.php?emp=' . (int)$e['id'] . '"><b>' . h($e['nombre']) . '</b></a></td><td>' . h($url($e['slug'])) . '</td><td>' . h($ESTADOS[(int)$e['estado']] ?? '') . '</td><td class="n">' . (int)$e['nt'] . '</td><td class="n">' . (int)$e['nu'] . '</td><td>' . h($e['ua'] ? date('d/m/Y H:i', strtotime($e['ua'])) : '') . '</td></tr>'; ?>
</table></div>
<div class="card"><h2>Nueva empresa</h2><form method="post" class="form"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="empresa">
<label>Nombre de la empresa<input name="nombre" required oninput="const s=this.form.slug;if(!s.dataset.t)s.value=this.value.normalize('NFD').replace(/[̀-ͯ]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'')"></label>
<label>Dirección: <?= h($url('')) ?>…<input name="slug" required pattern="[a-z0-9][a-z0-9\-]{0,38}[a-z0-9]" oninput="this.dataset.t=1"></label>
<label>CIF<input name="cif"></label><label>Email<input name="email" type="email"></label><label>Teléfono<input name="telefono"></label><label>Dirección postal<input name="direccion"></label>
<div><button>Crear empresa</button></div></form></div>
<?php else:
    $eid = (int)$emp['id']; $tiendas = qc('SELECT * FROM tiendas WHERE empresa_id = ? ORDER BY codigo', [$eid]);
    $usuarios = qc('SELECT * FROM usuarios WHERE empresa_id = ? ORDER BY activo DESC, nombre', [$eid]);
    $acc = []; foreach (qc('SELECT ut.* FROM usuario_tienda ut JOIN usuarios u ON u.id = ut.usuario_id WHERE u.empresa_id = ?', [$eid]) as $r) $acc[(int)$r['usuario_id']][(int)$r['tienda_id']] = true;
    $hid = '<input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="emp" value="' . $eid . '">';
    $editU = isset($_GET['u']) ? ((int)$_GET['u'] ? qc1('SELECT * FROM usuarios WHERE id = ? AND empresa_id = ?', [(int)$_GET['u'], $eid]) : ['id' => 0, 'codigo' => '', 'nombre' => '', 'email' => '', 'responsable' => 0, 'activo' => 1]) : null; ?>
<h1><?= h($emp['nombre']) ?> <span class="mut" style="font-size:15px"><?= h($ESTADOS[(int)$emp['estado']] ?? '') ?> · entra por <a href="<?= h($url($emp['slug'])) ?>" target="_blank"><?= h($url($emp['slug'])) ?></a></span></h1>
<div class="card"><h2>Ficha</h2><form method="post" class="form"><?= $hid ?><input type="hidden" name="a" value="ficha">
<label>Nombre<input name="nombre" value="<?= h($emp['nombre']) ?>" required></label><label>CIF<input name="cif" value="<?= h($emp['cif']) ?>"></label>
<label>Email<input name="email" type="email" value="<?= h($emp['email']) ?>"></label><label>Teléfono<input name="telefono" value="<?= h($emp['telefono']) ?>"></label>
<label>Dirección postal<input name="direccion" value="<?= h($emp['direccion']) ?>"></label><div><button>Guardar ficha</button></div></form>
<form method="post" style="margin-top:10px"><?= $hid ?><input type="hidden" name="a" value="estado">
<?= (int)$emp['estado'] === 1 ? '<input type="hidden" name="estado" value="2"><button class="bad">Bloquear empresa</button>' : '<input type="hidden" name="estado" value="1"><button>Activar empresa</button>' ?></form></div>

<?php $bd = (string)($emp['base_datos'] ?? ''); $bv = (string)($emp['base_tpv'] ?? ''); $sugBd = $bd !== '' ? $bd : central_nombre_base_tienda($emp['slug']); ?>
<div class="card"><h2>Base de la empresa</h2>
<p>Todas las tiendas de la empresa en una sola base: <b>la base de datos</b> guarda lo de todas las tiendas (es la que lee el ERP) y <b>la base de vistas</b> es la que usa el TPV, donde cada tienda solo ve lo suyo y su año de trabajo.
<?= $bd !== '' ? 'Ahora: <b>' . h($bd) . '</b> y <b>' . h($bv) . '</b>. Vuelve a pulsar el botón después de cada versión nueva del programa: no borra nada, solo añade lo que falte.' : 'Las dos bases tienen que existir (en Plesk se crean en Bases de datos, con el mismo usuario que el resto).' ?></p>
<form method="post" class="form"><?= $hid ?><input type="hidden" name="a" value="base_empresa">
<label>Base de datos de la empresa<input name="base_datos" value="<?= h($sugBd) ?>" required pattern="\w{1,64}" oninput="const v=this.form.base_tpv;if(!v.dataset.t)v.value=this.value+'_tpv'"></label>
<label>Base de vistas (la del TPV)<input name="base_tpv" value="<?= h($bv !== '' ? $bv : $sugBd . '_tpv') ?>" required pattern="\w{1,64}" oninput="this.dataset.t=1"></label>
<div><button><?= $bd !== '' ? 'Poner al día la base de la empresa' : 'Preparar la base de la empresa' ?></button></div></form></div>

<div class="card"><h2>Tiendas</h2>
<?php if ($tiendas): ?><div class="scroll"><table><tr><th class="n">Código</th><th>Nombre</th><th>Dirección de la tienda</th><th>Trabaja en</th><th>Estado</th><th></th></tr>
<?php foreach ($tiendas as $t) echo '<tr><td class="n">' . (int)$t['codigo'] . '</td><td>' . h($t['nombre']) . '</td><td><a href="' . h($url($t['db_nombre'])) . '" target="_blank" title="Dirección de entrada de esta tienda">' . h($url($t['db_nombre'])) . '</a></td>'
    . '<td>' . (!empty($t['en_empresa']) ? 'Base de la empresa' : 'Su base (' . h($t['db_nombre']) . ')') . ' '
    . (!empty($t['en_empresa'])
        ? '<form method="post" style="display:inline" onsubmit="return confirm(\'La tienda volverá a trabajar en su base propia, que está como cuando se pasó. Lo que haya hecho en la base de la empresa no se copia. ¿Seguir?\')">' . $hid . '<input type="hidden" name="a" value="tienda_su_base"><input type="hidden" name="tienda" value="' . (int)$t['id'] . '"><button class="sec">Volver a su base</button></form>'
        : ($bd !== '' ? '<form method="post" style="display:inline" onsubmit="return confirm(\'Se copia la configuración de la tienda a la base de la empresa (su base propia no se toca) y a partir de ahora entrará por la base de la empresa. Las ventas que ya haya en la base de la empresa (p. ej. las de FACWIN) se conservan y la numeración sigue detrás. Hazlo con la tienda cerrada. ¿Seguir?\')">' . $hid . '<input type="hidden" name="a" value="pasar_tienda"><input type="hidden" name="tienda" value="' . (int)$t['id'] . '"><button class="sec">Pasar a la base de la empresa</button></form>' : ''))
    . '</td><td>' . ((int)$t['activa'] ? 'Activa' : 'Desactivada') . '</td><td>'
    . '<form method="post" style="display:inline">' . $hid . '<input type="hidden" name="a" value="importar"><input type="hidden" name="tienda" value="' . (int)$t['id'] . '"><button class="sec" title="Crea un usuario por cada trabajador de la tienda (T13TRA), con su misma clave">Pasar trabajadores</button></form> '
    . '<form method="post" style="display:inline">' . $hid . '<input type="hidden" name="a" value="tienda_activa"><input type="hidden" name="tienda" value="' . (int)$t['id'] . '"><input type="hidden" name="activa" value="' . ((int)$t['activa'] ? 0 : 1) . '"><button class="sec">' . ((int)$t['activa'] ? 'Desactivar' : 'Activar') . '</button></form>'
    . (empty($t['en_empresa']) ? ' <form method="post" style="display:inline" onsubmit="return confirm(\'Se quita la tienda de esta lista. Su base de datos NO se borra ni se toca. ¿Seguir?\')">' . $hid . '<input type="hidden" name="a" value="tienda_quitar"><input type="hidden" name="tienda" value="' . (int)$t['id'] . '"><button class="bad">Quitar</button></form>' : '')
    . '</td></tr>'; ?>
</table></div><?php endif; ?>
<?php $libres = array_values(array_diff(central_bases_tpv(), array_column(qc('SELECT db_nombre FROM tiendas'), 'db_nombre'),
                                        array_column(qc('SELECT base_datos FROM empresas WHERE base_datos IS NOT NULL'), 'base_datos'))); ?>
<h2>Añadir tienda</h2>
<form method="post" class="form" id="ftienda"><?= $hid ?><input type="hidden" name="a" value="tienda">
<label>Código de tienda<input name="codigo" type="number" min="1" required></label><label>Nombre (el pueblo, p. ej.)<input name="nombre" required maxlength="35"></label>
<div class="chk" style="grid-column:1/-1"><label><input type="radio" name="modo" value="nueva" checked onchange="verModo()"> Crear una base nueva (tienda nueva, vacía)</label>
<label><input type="radio" name="modo" value="existente" onchange="verModo()"<?= $libres ? '' : ' disabled' ?>> Usar una base que ya existe<?= $libres ? '' : ' (no hay ninguna libre)' ?></label></div>
<label class="mnueva">Nombre de la base (p. ej. el del pueblo; puede estar ya creada vacía en Plesk)<input name="db_nova" value="<?= h(central_nombre_base_tienda($emp['slug'])) ?>" pattern="[A-Za-z0-9_]{1,64}" title="Letras sin acento, números y _" autocapitalize="off" spellcheck="false"></label>
<p class="mnueva mut" style="grid-column:1/-1;margin:0">Si la base no existe, el programa la intenta crear; si ya existe y está vacía, le pone las tablas. Una base con tablas no se toca.</p>
<label class="mnueva">Contraseña del encargado (código 1) — opcional: los trabajadores salen de la Oficina<input name="clave_enc" type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore minlength="4" maxlength="10"></label>
<label class="mexist" style="display:none">Base que ya existe<select name="db"><?php foreach ($libres as $b) echo '<option>' . h($b) . '</option>'; ?></select></label>
<div><button>Añadir tienda</button></div></form>
<script>
function verModo() { const n = document.getElementById('ftienda').modo.value === 'nueva';
  document.querySelectorAll('#ftienda .mnueva').forEach(e => e.style.display = n ? '' : 'none');
  document.querySelectorAll('#ftienda .mexist').forEach(e => e.style.display = n ? 'none' : '');
  document.getElementById('ftienda').clave_enc.required = false; }
verModo();
</script></div>

<div class="card"><h2>Usuarios</h2>
<div class="scroll"><table><tr><th>Código</th><th>Nombre</th><th>Tiendas</th><th>Contraseña</th><th>Estado</th><th>Último acceso</th></tr>
<?php foreach ($usuarios as $u) {
    $ts = array_filter($tiendas, fn($t) => isset($acc[(int)$u['id']][(int)$t['id']]));
    echo '<tr><td><a href="multi.php?emp=' . $eid . '&u=' . (int)$u['id'] . '#usuario">' . h($u['codigo']) . '</a></td><td>' . h($u['nombre']) . ((int)$u['responsable'] ? ' <span class="mut">(responsable)</span>' : '') . '</td><td>'
        . h(implode(', ', array_map(fn($t) => $t['nombre'], $ts))) . '</td><td>' . ($u['clave'] !== '' ? 'Sí' : '<span class="err">Falta</span>') . '</td><td>' . ((int)$u['activo'] ? 'Activo' : 'Desactivado') . '</td><td>'
        . h($u['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acceso'])) : '') . '</td></tr>';
} ?></table></div>
<p><a class="btn sec" href="multi.php?emp=<?= $eid ?>&u=0#usuario">+ Nuevo usuario</a></p>
<?php if ($editU): ?>
<form method="post" class="form" id="usuario"><?= $hid ?><input type="hidden" name="a" value="usuario"><input type="hidden" name="uid" value="<?= (int)$editU['id'] ?>">
<h2 style="grid-column:1/-1"><?= (int)$editU['id'] ? 'Usuario ' . h($editU['codigo']) : 'Nuevo usuario' ?></h2>
<label>Código (el de trabajador)<input name="codigo" value="<?= h($editU['codigo']) ?>" required maxlength="20"></label><label>Nombre<input name="nombre" value="<?= h($editU['nombre']) ?>" required maxlength="60"></label>
<label>Email<input name="email" type="email" value="<?= h($editU['email']) ?>"></label>
<label><?= (int)$editU['id'] ? 'Nueva contraseña (vacío = no cambia)' : 'Contraseña' ?><input name="clave" type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore <?= (int)$editU['id'] ? '' : 'required' ?> minlength="4"></label>
<div style="grid-column:1/-1"><b>Tiendas donde puede entrar</b><div class="chk"><?php foreach ($tiendas as $t) echo '<label><input type="checkbox" name="tiendas[]" value="' . (int)$t['id'] . '"' . (isset($acc[(int)$editU['id']][(int)$t['id']]) ? ' checked' : '') . '> ' . h($t['nombre']) . '</label>'; ?></div></div>
<div class="chk" style="grid-column:1/-1"><label><input type="checkbox" name="activo" value="1"<?= (int)$editU['activo'] ? ' checked' : '' ?>> Activo</label>
<label><input type="checkbox" name="responsable" value="1"<?= (int)$editU['responsable'] ? ' checked' : '' ?>> Responsable de la empresa</label></div>
<div><button>Guardar usuario</button> <a class="btn sec" href="multi.php?emp=<?= $eid ?>">Cancelar</a></div></form>
<?php endif; ?></div>
<?php endif; ?>
</main><script src="assets/pwd.js"></script><script src="assets/android.js?v=1.71"></script></body></html>
