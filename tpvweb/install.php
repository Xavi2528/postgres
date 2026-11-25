<?php
// INSTALADOR del TPV web en un servidor nuevo, SIN DATOS: crea la base (por defecto "tpvweb") con todas las tablas vacías,
// pone lo mínimo para arrancar (empresa, botiga, tarifa 1, IVA, formas de cobro, un encargado y el terminal 1)
// y escribe config.local.php. Cuando termina se bloquea solo (data/instalado.lock).
// Las tablas salen de inc/instalar/estructura.sql y las filas mínimas de inc/instalar/datos_minimos.sql.
declare(strict_types=1);
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');
header('X-Frame-Options: SAMEORIGIN'); header('Cache-Control: no-store');
session_name('tpvweb_inst'); session_start();

$RAIZ = __DIR__;
$LOCK = $RAIZ . '/data/instalado.lock';
$LOCAL = $RAIZ . '/config.local.php';
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** Separa un .sql en sentencias (sin comentarios de línea ni ';' dentro de comillas). */
function sql_sentencias(string $sql): array {
    $out = []; $cur = ''; $q = null; $n = strlen($sql);
    for ($i = 0; $i < $n; $i++) {
        $c = $sql[$i];
        if ($q === null && $c === '-' && ($sql[$i + 1] ?? '') === '-') { $e = strpos($sql, "\n", $i); $i = $e === false ? $n : $e; $cur .= "\n"; continue; }
        if ($q === null && $c === '/' && ($sql[$i + 1] ?? '') === '*') { $e = strpos($sql, '*/', $i + 2); $i = $e === false ? $n : $e + 1; continue; }
        if ($q !== null && $c === '\\') { $cur .= $c . ($sql[$i + 1] ?? ''); $i++; continue; }
        if ($c === "'" || $c === '"' || $c === '`') { if ($q === null) $q = $c; elseif ($q === $c) $q = null; }
        if ($c === ';' && $q === null) { if (trim($cur) !== '') $out[] = trim($cur); $cur = ''; continue; }
        $cur .= $c;
    }
    if (trim($cur) !== '') $out[] = trim($cur);
    return $out;
}

$ya = is_file($LOCK) || is_file($LOCAL);
$err = []; $hecho = null;
$v = array_merge([
    'host' => 'localhost', 'port' => '3306', 'user' => 'root', 'password' => '', 'db' => 'tpvweb',
    'crear_usuario' => '1', 'nuevo_user' => 'tpv', 'nuevo_pass' => '',
    'nombre' => '', 'botiga' => '', 'terminal' => 'TPV1', 'primer_z' => '1',
    'admin' => '', 'maestra' => '', 'clave_tra' => '1234',
], $_SESSION['inst'] ?? []);

// ---- Requisitos ----
$req = [
    ['PHP 8.1 o superior (tienes ' . PHP_VERSION . ')', version_compare(PHP_VERSION, '8.1', '>='), true],
    ['Extensión pdo_mysql (para MariaDB)', extension_loaded('pdo_mysql'), true],
    ['Extensión mbstring', extension_loaded('mbstring'), true],
    ['Carpeta del programa con permiso de escritura (para config.local.php y data/)', is_writable($RAIZ), true],
    ['Extensión ftp (solo para enviar/recibir de la central)', extension_loaded('ftp'), false],
    ['Archivo inc/instalar/estructura.sql', is_file($RAIZ . '/inc/instalar/estructura.sql'), true],
];
$reqOk = !array_filter($req, fn($r) => $r[2] && !$r[1]);

if (!$ya && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) $err[] = 'La página había caducado: vuelve a pulsar INSTALAR.';
    foreach ($v as $k => $_) if (isset($_POST[$k])) $v[$k] = trim((string)$_POST[$k]);
    $v['crear_usuario'] = isset($_POST['crear_usuario']) ? '1' : '0';
    $_SESSION['inst'] = array_diff_key($v, ['password' => 1, 'nuevo_pass' => 1, 'admin' => 1, 'maestra' => 1]);   // las claves no se guardan

    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $v['db'])) $err[] = 'El nombre de la base solo puede llevar letras, números y _ (por ejemplo tpvweb).';
    if (!preg_match('/^\d{1,3}$/', $v['botiga'])) $err[] = 'Pon el número de botiga (el mismo que en el facwin, por ejemplo 60).';
    if ($v['nombre'] === '') $err[] = 'Pon el nombre de la tienda (sale en pantalla y en el ticket).';
    if (mb_strlen($v['admin']) < 8) $err[] = 'La clave para entrar en la web ha de tener 8 caracteres o más.';
    if (mb_strlen($v['maestra']) < 8) $err[] = 'La llave maestra ha de tener 8 caracteres o más (así no coincide con ninguna clave de 4 a 7 cifras).';
    if ($v['admin'] !== '' && $v['admin'] === $v['maestra']) $err[] = 'La llave maestra ha de ser distinta de la clave de entrada.';
    if (!preg_match('/^\d{4,7}$/', $v['clave_tra'])) $err[] = 'El código del encargado/a ha de ser de números, de 4 a 7 cifras.';
    if (!preg_match('/^\d{1,9}$/', $v['primer_z']) || (int)$v['primer_z'] < 1) $err[] = 'El número del primer Z ha de ser 1 o más.';
    if ($v['crear_usuario'] === '1') {
        if (!preg_match('/^[A-Za-z0-9_]{1,32}$/', $v['nuevo_user'])) $err[] = 'El usuario nuevo de la base solo puede llevar letras, números y _.';
        if (mb_strlen($v['nuevo_pass']) < 8) $err[] = 'La clave del usuario nuevo de la base ha de tener 8 caracteres o más.';
    }
    if (!$reqOk) $err[] = 'Falta algún requisito de la lista (en rojo).';

    $pasos = [];
    if (!$err) {
        try {
            $pdo = new PDO('mysql:host=' . $v['host'] . ';port=' . (int)$v['port'] . ';charset=utf8mb4', $v['user'], $_POST['password'] ?? '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
            $pasos[] = 'Conectado a MariaDB ' . $pdo->query('SELECT VERSION()')->fetchColumn() . '.';
        } catch (Throwable $e) { $err[] = 'No se puede conectar con MariaDB con ese servidor, usuario y clave (' . $e->getMessage() . ').'; }
    }
    if (!$err) {
        $db = $v['db'];
        try {
            $existe = (bool)$pdo->query("SELECT 1 FROM information_schema.schemata WHERE schema_name = " . $pdo->quote($db))->fetchColumn();
            $nt = $existe ? (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = " . $pdo->quote($db))->fetchColumn() : 0;
            if ($nt > 0) $err[] = "La base \"$db\" ya existe y tiene $nt tablas. Para no borrar nada, el instalador no la toca: pon otro nombre o bórrala antes en phpMyAdmin.";
        } catch (Throwable $e) { $err[] = 'No se puede consultar el servidor: ' . $e->getMessage(); }
    }
    if (!$err) {
        try {
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
            $pdo->exec("USE `$db`");
            $pasos[] = "Base \"$db\" creada.";
            $n = 0;
            foreach (sql_sentencias((string)file_get_contents($RAIZ . '/inc/instalar/estructura.sql')) as $s) {
                if (preg_match('/^\s*(USE|CREATE\s+DATABASE|DROP\s+DATABASE)\b/i', $s)) continue;      // siempre en la base elegida
                $pdo->exec($s); if (preg_match('/^\s*CREATE\s+TABLE/i', $s)) $n++;
            }
            $pasos[] = "$n tablas creadas (vacías).";
            // filas mínimas: solo en tablas vacías
            $acc = str_repeat('S', 38);
            $rep = ['{NOMBRE}' => $pdo->quote(mb_substr($v['nombre'], 0, 35)), '{BOTIGA}' => $pdo->quote(str_pad($v['botiga'], 2, '0', STR_PAD_LEFT)),
                '{TERMINAL}' => $pdo->quote(mb_substr($v['terminal'], 0, 20)), '{CLAVE_TRA}' => $pdo->quote($v['clave_tra']), '{ACC}' => $pdo->quote($acc),
                '{ANY}' => $pdo->quote(date('Y'))];
            foreach (sql_sentencias((string)file_get_contents($RAIZ . '/inc/instalar/datos_minimos.sql')) as $s) {
                if (!preg_match('/^\s*INSERT\s+INTO\s+`?(\w+)`?/i', $s, $m)) continue;
                try { if ((int)$pdo->query("SELECT COUNT(*) FROM `{$m[1]}`")->fetchColumn() > 0) continue; } catch (Throwable $e) { continue; }
                try { $pdo->exec(strtr($s, $rep)); } catch (Throwable $e) { $pasos[] = 'Aviso: no se pudo poner la configuración inicial de ' . $m[1] . ' (' . $e->getMessage() . ').'; }
            }
            $z = (int)$v['primer_z'];
            $pdo->exec("INSERT INTO t23sal (num_z, num_ape, tic_zant, tot_sal, tic_canc, tic_efe, num_cal) VALUES ($z, 0, 0, 0, 0, 0, 1)");
            $pdo->exec("INSERT INTO t24cie (num_z) VALUES ($z)");
            $pasos[] = "Configuración inicial puesta (botiga {$v['botiga']}, terminal 1, Z abierto nº $z).";

            $dbUser = $v['user']; $dbPass = (string)($_POST['password'] ?? ''); $dbHost = $v['host'];
            if ($v['crear_usuario'] === '1') {
                $hostU = in_array($v['host'], ['localhost', '127.0.0.1', '::1'], true) ? 'localhost' : '%';
                $u = $pdo->quote($v['nuevo_user']) . '@' . $pdo->quote($hostU);
                $pdo->exec("CREATE USER IF NOT EXISTS $u IDENTIFIED BY " . $pdo->quote($v['nuevo_pass']));
                $pdo->exec("ALTER USER $u IDENTIFIED BY " . $pdo->quote($v['nuevo_pass']));
                $pdo->exec("GRANT ALL PRIVILEGES ON `$db`.* TO $u");
                $pdo->exec('FLUSH PRIVILEGES');
                if ($hostU === 'localhost' && $v['host'] === '127.0.0.1') $dbHost = 'localhost';
                $dbUser = $v['nuevo_user']; $dbPass = $v['nuevo_pass'];
                $pasos[] = "Usuario de la base \"{$v['nuevo_user']}\" creado, con permiso solo sobre \"$db\".";
            }

            // config.local.php
            $any = (int)date('Y');
            $conf = [
                'nombre' => mb_substr($v['nombre'], 0, 40), 'driver' => 'mysql', 'host' => $dbHost, 'port' => (int)$v['port'],
                'user' => $dbUser, 'password' => $dbPass, 'db_name' => $db, 'db_comun' => $db, 'years' => [$any], 'year' => $any,
                'admin_password' => password_hash($v['admin'], PASSWORD_DEFAULT), 'clave_maestra' => password_hash($v['maestra'], PASSWORD_DEFAULT),
                'terminal' => mb_substr($v['terminal'], 0, 12), 'mmm_tienda' => str_pad($v['botiga'], 2, '0', STR_PAD_LEFT),
            ];
            $php = "<?php\n// Configuración de esta tienda, escrita por install.php el " . date('d/m/Y H:i') . ". No se sube a GitHub.\nreturn " . var_export($conf, true) . ";\n";
            if (!is_dir($RAIZ . '/data')) @mkdir($RAIZ . '/data', 0775, true);
            foreach (['data/enviar', 'data/rebre'] as $d) if (!is_dir("$RAIZ/$d")) @mkdir("$RAIZ/$d", 0775, true);
            if (@file_put_contents($LOCAL, $php, LOCK_EX) === false) throw new RuntimeException('no se puede escribir config.local.php en la carpeta del programa (permisos).');
            @file_put_contents($LOCK, 'Instalado el ' . date('Y-m-d H:i:s') . " en la base $db\n");
            $pasos[] = 'config.local.php escrito. El instalador queda bloqueado.';
            unset($_SESSION['inst']);
            $hecho = $pasos;
        } catch (Throwable $e) { $err[] = 'Error durante la instalación: ' . $e->getMessage(); }
    }
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Instalar TPV web</title><link rel="stylesheet" href="assets/style.css">
<style>main{max-width:860px}.req li{margin:3px 0}.si{color:var(--ok)}.no{color:var(--bad)}.av{color:#9a6a00}
fieldset{border:1px solid var(--line);border-radius:10px;padding:12px;margin:0 0 14px;background:#fff}legend{font-weight:700;padding:0 6px}
.ayuda{font-size:13px;color:var(--mut);margin:4px 0 10px}button.grande{font-size:20px;padding:12px 30px}</style></head>
<body><main>
<h1>Instalar el TPV web en este servidor</h1>
<?php if ($hecho): ?>
  <div class="card"><h2 class="okmsg">✔ Instalación terminada</h2><ul><?php foreach ($hecho as $p) echo '<li>' . h($p) . '</li>'; ?></ul>
  <p><b>Apunta en un sitio seguro</b> la clave de entrada, la llave maestra y el código del encargado/a: no se pueden ver después.</p>
  <p>Siguientes pasos: entra en el TPV, ve a <b>Funcions &gt; Gestió</b> y completa Configuració ticket, Internet/FTP (envío a la central), artículos y trabajadores
  (o recíbelos de la central con <b>Rebre dades</b>).</p>
  <p><a class="btn grande" href="<?= h($base) ?>/login.php">Entrar en el TPV</a></p></div>
<?php elseif ($ya): ?>
  <div class="card"><p class="err"><b>El TPV ya está instalado en esta carpeta</b> (existe config.local.php o data/instalado.lock).</p>
  <p>El instalador no hace nada para no estropear una instalación que funciona. Si de verdad quieres instalar de nuevo, borra esos dos archivos
  de la carpeta del programa y vuelve a abrir esta página.</p><p><a class="btn" href="<?= h($base) ?>/login.php">Ir al TPV</a></p></div>
<?php else: ?>
  <p>Esta página prepara un TPV nuevo <b>sin datos</b>: crea la base de datos con todas las tablas vacías y la configuración mínima para empezar.
  No toca ninguna base que ya tenga tablas.</p>
  <div class="card"><b>Comprobación del servidor</b><ul class="req"><?php foreach ($req as [$t, $ok, $obl]) echo '<li class="' . ($ok ? 'si' : ($obl ? 'no' : 'av')) . '">' . ($ok ? '✔' : ($obl ? '✘' : '⚠')) . ' ' . h($t) . '</li>'; ?></ul>
  <?php if (!extension_loaded('ftp')) echo '<p class="ayuda">Para la extensión ftp: en XAMPP, abre php.ini (botón Config de Apache) y quita el ; de la línea <code>;extension=ftp</code>; luego reinicia Apache.</p>'; ?></div>
  <?php if ($err) echo '<div class="card err"><b>Revisa esto:</b><ul>' . implode('', array_map(fn($e) => '<li>' . h($e) . '</li>', $err)) . '</ul></div>'; ?>
  <form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <fieldset><legend>1. Base de datos (MariaDB)</legend>
    <p class="ayuda">En XAMPP recién instalado: servidor <b>localhost</b>, puerto <b>3306</b>, usuario <b>root</b> y la clave en blanco.</p>
    <div class="form">
      <label>Servidor<input name="host" value="<?= h($v['host']) ?>" required></label>
      <label>Puerto<input name="port" value="<?= h($v['port']) ?>" inputmode="numeric" required></label>
      <label>Usuario administrador<input name="user" value="<?= h($v['user']) ?>" required autocomplete="off"></label>
      <label>Clave del usuario<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="password"></label>
      <label>Nombre de la base nueva<input name="db" value="<?= h($v['db']) ?>" required></label>
    </div>
    <p><label><input type="checkbox" name="crear_usuario" value="1" <?= $v['crear_usuario'] === '1' ? 'checked' : '' ?>> Crear un usuario propio para el TPV (recomendado: así la web no usa root)</label></p>
    <div class="form">
      <label>Usuario nuevo<input name="nuevo_user" value="<?= h($v['nuevo_user']) ?>" autocomplete="off"></label>
      <label>Clave del usuario nuevo (8 o más)<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="nuevo_pass"></label>
    </div>
  </fieldset>
  <fieldset><legend>2. Tienda</legend>
    <div class="form">
      <label>Nombre de la tienda<input name="nombre" value="<?= h($v['nombre']) ?>" maxlength="35" required placeholder="p. ej. CAN GIRABENT FIGARO"></label>
      <label>Número de botiga (el del facwin)<input name="botiga" value="<?= h($v['botiga']) ?>" inputmode="numeric" maxlength="3" required placeholder="p. ej. 60"></label>
      <label>Nombre de este terminal<input name="terminal" value="<?= h($v['terminal']) ?>" maxlength="12"></label>
      <label>Número del primer Z<input name="primer_z" value="<?= h($v['primer_z']) ?>" inputmode="numeric"></label>
    </div>
    <p class="ayuda">Si quieres seguir la numeración de los Z del servidor antiguo, pon el último Z cerrado + 1.</p>
  </fieldset>
  <fieldset><legend>3. Claves</legend>
    <div class="form">
      <label>Clave para entrar en la web (8 o más)<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="admin" required></label>
      <label>Llave maestra (9 o más, abre todo)<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="maestra" required></label>
      <label>Código del encargado/a (números)<input name="clave_tra" value="<?= h($v['clave_tra']) ?>" inputmode="numeric" maxlength="7" pattern="\d{4,7}" title="Números, de 4 a 7 cifras"></label>
    </div>
    <p class="ayuda">Se crea un trabajador "ENCARREGAT/DA" con todos los permisos y ese código. Los demás trabajadores se dan de alta en Gestió &gt; Treballadors o llegan de la central.</p>
  </fieldset>
  <p style="text-align:center"><button class="grande" <?= $reqOk ? '' : 'disabled' ?>>INSTALAR</button></p>
  </form>
<?php endif; ?>
</main><script src="assets/pwd.js"></script><script src="assets/android.js?v=1.71"></script></body></html>
