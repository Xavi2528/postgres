<?php
// Base central del tpvweb multiempresa: quién es quién (empresas, tiendas, usuarios y en qué tiendas entra cada uno).
// Nunca guarda ventas: cada tienda tiene su propia base con la estructura del tpvwin.
declare(strict_types=1);

/** Tablas de la base central. */
const CENTRAL_TABLAS = [
    "CREATE TABLE IF NOT EXISTS empresas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(40) NOT NULL UNIQUE,            -- nombre en la dirección: tpvweb.com/<slug>
        nombre VARCHAR(100) NOT NULL,
        cif VARCHAR(20) NULL, email VARCHAR(120) NULL, telefono VARCHAR(30) NULL, direccion VARCHAR(200) NULL,
        estado TINYINT NOT NULL DEFAULT 1,           -- 0 pendiente de confirmar, 1 activa, 2 bloqueada
        creada DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS tiendas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT NOT NULL,
        codigo INT NOT NULL,                         -- código de tienda (como el 60 de T51EMP)
        nombre VARCHAR(100) NOT NULL,
        db_nombre VARCHAR(64) NOT NULL UNIQUE,       -- su base, con la estructura del tpvwin
        activa TINYINT NOT NULL DEFAULT 1,
        creada DATETIME NOT NULL,
        UNIQUE KEY emp_cod (empresa_id, codigo),
        CONSTRAINT fk_tie_emp FOREIGN KEY (empresa_id) REFERENCES empresas(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT NOT NULL,
        codigo VARCHAR(20) NOT NULL,                 -- lo que escribe al entrar
        nombre VARCHAR(60) NOT NULL,
        email VARCHAR(120) NULL,
        clave VARCHAR(255) NOT NULL DEFAULT '',      -- password_hash; vacía = aún no puede entrar
        responsable TINYINT NOT NULL DEFAULT 0,      -- responsable de la empresa (da de alta tiendas y trabajadores)
        activo TINYINT NOT NULL DEFAULT 1,
        creado DATETIME NOT NULL,
        ultimo_acceso DATETIME NULL,
        UNIQUE KEY emp_cod (empresa_id, codigo),
        CONSTRAINT fk_usu_emp FOREIGN KEY (empresa_id) REFERENCES empresas(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS usuario_tienda (
        usuario_id INT NOT NULL,
        tienda_id INT NOT NULL,
        tra_cod INT NULL,                            -- su código de trabajador (T13TRA.G_COD) en esa tienda
        PRIMARY KEY (usuario_id, tienda_id),
        CONSTRAINT fk_ut_usu FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        CONSTRAINT fk_ut_tie FOREIGN KEY (tienda_id) REFERENCES tiendas(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS confirmaciones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT NULL, usuario_id INT NULL,
        tipo VARCHAR(20) NOT NULL,                   -- invitacion, confirmar, clave
        token_hash CHAR(64) NOT NULL UNIQUE,         -- sha256 del enlace (el enlace en claro solo va en el email)
        email VARCHAR(120) NULL,
        caduca DATETIME NOT NULL, usado DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS registro (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        fecha DATETIME NOT NULL,
        empresa_id INT NULL, usuario_id INT NULL, tienda_id INT NULL,
        ip VARCHAR(45) NULL,
        accion VARCHAR(40) NOT NULL,
        detalle VARCHAR(255) NULL,
        KEY fecha (fecha), KEY emp (empresa_id, fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

/** Nombres que no puede tener una empresa (chocan con páginas o carpetas del programa). */
const SLUG_RESERVADOS = ['admin', 'api', 'www', 'assets', 'inc', 'data', 'tpv', 'tpvweb', 'login', 'entrar', 'multi', 'install', 'central', 'mail', 'ftp'];

function slug_ok(string $s): bool { return (bool)preg_match('/^[a-z0-9]([a-z0-9-]{0,38}[a-z0-9])?$/', $s) && strlen($s) >= 2 && !in_array($s, SLUG_RESERVADOS, true); }
/** "Can Girabent" -> "cangirabent" (sugerencia para el nombre de la dirección). */
function slug_de(string $t): string {
    $t = strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t));
    return trim((string)preg_replace('/[^a-z0-9]+/', '', $t), '-');
}

function central_nombre(): string { $n = (string)(cfg('db_central') ?: 'tpvweb_central'); return nombre_base_ok($n) ? $n : 'tpvweb_central'; }

/** ¿Existe ya la base central? */
function central_existe(): bool {
    try { $s = pdo_mysql('')->prepare('SELECT 1 FROM information_schema.schemata WHERE schema_name = ?'); $s->execute([central_nombre()]); return (bool)$s->fetch(); }
    catch (Throwable $e) { return false; }
}
/** Crea la base central y sus tablas (si ya existen no toca nada). */
function central_crear(): void {
    $n = central_nombre();
    pdo_mysql('')->exec("CREATE DATABASE IF NOT EXISTS `$n` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $c = pdo_mysql($n);
    foreach (CENTRAL_TABLAS as $sql) $c->exec($sql);
}

function dbc(): PDO { static $c = null; return $c ??= pdo_mysql(central_nombre()); }
function qc(string $sql, array $p = []): array { $s = dbc()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function qc1(string $sql, array $p = []): ?array { $r = qc($sql, $p); return $r[0] ?? null; }
function exc(string $sql, array $p = []): int { $s = dbc()->prepare($sql); $s->execute($p); return $s->rowCount(); }

/** Apunta algo en el registro de la base central (entradas, fallos, cambios). Nunca para el programa si falla. */
function central_log(string $accion, string $detalle = '', ?int $emp = null, ?int $usu = null, ?int $tie = null): void {
    try {
        exc('INSERT INTO registro (fecha, empresa_id, usuario_id, tienda_id, ip, accion, detalle) VALUES (NOW(),?,?,?,?,?,?)',
            [$emp, $usu, $tie, substr((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45), substr($accion, 0, 40), mb_substr($detalle, 0, 255)]);
    } catch (Throwable $e) { error_log('tpvweb central_log: ' . $e->getMessage()); }
}

/** Empresa activa por su nombre de dirección. */
function central_empresa(string $slug): ?array {
    if (!slug_ok($slug)) return null;
    return qc1('SELECT * FROM empresas WHERE slug = ? AND estado = 1', [$slug]);
}
/** Tienda activa (de empresa activa) por el nombre de su base: la dirección localhost/tpvweb/rie001. */
function central_tienda_por_base(string $db): ?array {
    return qc1('SELECT t.* FROM tiendas t JOIN empresas e ON e.id = t.empresa_id WHERE t.db_nombre = ? AND t.activa = 1 AND e.estado = 1', [$db]);
}
function central_tiendas(int $emp): array { return qc('SELECT * FROM tiendas WHERE empresa_id = ? AND activa = 1 ORDER BY codigo', [$emp]); }

/** Comprueba usuario, tienda y contraseña. Devuelve la fila de acceso (usuario + tienda) o null. */
function central_entrar(int $emp, string $codigo, int $tienda, string $clave): ?array {
    $u = qc1('SELECT * FROM usuarios WHERE empresa_id = ? AND codigo = ? AND activo = 1', [$emp, $codigo]);
    $hash = (string)($u['clave'] ?? '');
    // Sin usuario se verifica igualmente contra un hash cualquiera: así tarda lo mismo y no se sabe qué códigos existen
    $ok = password_verify($clave, $hash !== '' ? $hash : '$2y$10$gcGr5yGtjXTLnRHpVuZ0wuaDMuqieXn1hUnNcUogfYGzqc6zLyWdq');
    if (!$u || $hash === '' || !$ok || $clave === '') return null;
    $t = qc1('SELECT t.*, ut.tra_cod FROM usuario_tienda ut JOIN tiendas t ON t.id = ut.tienda_id
              WHERE ut.usuario_id = ? AND t.id = ? AND t.empresa_id = ? AND t.activa = 1', [(int)$u['id'], $tienda, $emp]);
    if (!$t || !nombre_base_ok((string)$t['db_nombre'])) return null;
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) exc('UPDATE usuarios SET clave = ? WHERE id = ?', [password_hash($clave, PASSWORD_DEFAULT), (int)$u['id']]);
    return ['usuario' => $u, 'tienda' => $t];
}

/** Cada 5 minutos se mira otra vez que la empresa, la tienda y el usuario sigan activos (así un bloqueo se nota enseguida). */
function central_sesion_valida(): bool {
    if (empty($_SESSION['tienda_db']) || empty($_SESSION['usuario_id']) || empty($_SESSION['emp_id'])) return false;
    if (time() - (int)($_SESSION['central_chk'] ?? 0) < 300) return true;
    try {
        $r = qc1('SELECT 1 x FROM usuarios u JOIN empresas e ON e.id = u.empresa_id JOIN usuario_tienda ut ON ut.usuario_id = u.id
                  JOIN tiendas t ON t.id = ut.tienda_id
                  WHERE u.id = ? AND e.id = ? AND t.id = ? AND u.activo = 1 AND e.estado = 1 AND t.activa = 1 AND t.db_nombre = ?',
                 [(int)$_SESSION['usuario_id'], (int)$_SESSION['emp_id'], (int)($_SESSION['tienda_id'] ?? 0), (string)$_SESSION['tienda_db']]);
    } catch (Throwable $e) { error_log('tpvweb central: ' . $e->getMessage()); return true; }   // si la central no responde, no se echa a nadie a media venta
    if (!$r) return false;
    $_SESSION['central_chk'] = time();
    return true;
}

/** Bases de la tienda que hay en el servidor y que parecen del tpvwin (tienen T13TRA y T21CAB). */
function central_bases_tpv(): array {
    $r = pdo_mysql('')->query("SELECT table_schema b FROM information_schema.tables WHERE table_name IN ('t13tra','t21cab')
                               GROUP BY table_schema HAVING COUNT(DISTINCT table_name) = 2 ORDER BY table_schema")->fetchAll();
    return array_values(array_filter(array_column($r, 'b'), 'nombre_base_ok'));
}

/** Pasa los trabajadores (T13TRA, sin baja) de una tienda a usuarios de la empresa, con su misma clave.
 *  Si el usuario ya existe, solo le da acceso a la tienda. Devuelve [creados, enlazados, sin clave]. */
function central_importar_trabajadores(int $tiendaId): array {
    $t = qc1('SELECT * FROM tiendas WHERE id = ?', [$tiendaId]);
    if (!$t || !nombre_base_ok((string)$t['db_nombre'])) throw new RuntimeException('Tienda no encontrada.');
    $b = $t['db_nombre']; $emp = (int)$t['empresa_id'];
    $tra = pdo_mysql('')->query("SELECT g_cod, g_des, g_cla FROM `$b`.t13tra WHERE g_baja IS NULL ORDER BY g_cod")->fetchAll();
    $creados = 0; $enlazados = 0; $sinClave = 0;
    foreach ($tra as $w) {
        $cod = (string)(int)$w['g_cod']; $cla = trim((string)$w['g_cla']);
        $u = qc1('SELECT id, clave FROM usuarios WHERE empresa_id = ? AND codigo = ?', [$emp, $cod]);
        if (!$u) {
            exc('INSERT INTO usuarios (empresa_id, codigo, nombre, clave, creado) VALUES (?,?,?,?,NOW())',
                [$emp, $cod, mb_substr(trim((string)$w['g_des']) ?: 'Trabajador ' . $cod, 0, 60), $cla !== '' ? password_hash($cla, PASSWORD_DEFAULT) : '']);
            $u = ['id' => (int)dbc()->lastInsertId(), 'clave' => $cla !== '' ? 'x' : '']; $creados++;
        }
        if ((string)$u['clave'] === '') $sinClave++;
        $enlazados += exc('INSERT IGNORE INTO usuario_tienda (usuario_id, tienda_id, tra_cod) VALUES (?,?,?)', [(int)$u['id'], $tiendaId, (int)$w['g_cod']]);
    }
    return [$creados, $enlazados, $sinClave];
}

/** Nombre de la base de una tienda nueva: las tres primeras letras de la empresa y un número consecutivo
 *  (can001, can002...). El número es el siguiente libre para esas letras en el servidor. Lo pone siempre el programa. */
function central_nombre_base_tienda(string $slug): string {
    $p = substr(str_pad((string)preg_replace('/[^a-z]/', '', strtolower($slug)), 3, 'x'), 0, 3);
    $s = pdo_mysql('')->prepare('SELECT schema_name FROM information_schema.schemata WHERE schema_name LIKE ?'); $s->execute([$p . '%']);
    $max = 0;
    foreach ($s->fetchAll() as $r) if (preg_match('/^' . $p . '(\d+)$/', (string)$r['schema_name'], $m)) $max = max($max, (int)$m[1]);
    foreach (qc('SELECT db_nombre FROM tiendas WHERE db_nombre LIKE ?', [$p . '%']) as $r) if (preg_match('/^' . $p . '(\d+)$/', (string)$r['db_nombre'], $m)) $max = max($max, (int)$m[1]);
    return $p . str_pad((string)($max + 1), 3, '0', STR_PAD_LEFT);
}

/** Separa un .sql en sentencias (sin comentarios de línea ni ';' dentro de comillas). Igual que en install.php. */
function central_sql_sentencias(string $sql): array {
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

/** Crea la base de una tienda nueva con la estructura del tpvwin (la misma que el instalador): tablas vacías,
 *  configuración mínima (T51EMP con el código de tienda, terminal 1, tarifa 1, IVA, tipos de movimiento),
 *  el trabajador 1 ENCARREGAT/DA con todos los permisos y la clave dada, y el primer Z abierto.
 *  No toca una base que ya exista con tablas. */
function central_crear_base_tienda(string $db, string $nombre, int $codigo, string $claveEnc): void {
    if (!nombre_base_ok($db)) throw new RuntimeException('El nombre de la base solo puede tener letras, números y _ (hasta 64).');
    if ($db === central_nombre()) throw new RuntimeException('Ese nombre es el de la base central.');
    $pdo = pdo_mysql('');
    $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?'); $s->execute([$db]);
    if ((int)$s->fetchColumn() > 0) throw new RuntimeException("La base «{$db}» ya existe y tiene tablas: para no borrar nada, no se toca. Pon otro nombre o elígela en «Base que ya existe».");
    $dir = __DIR__ . '/instalar';
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $pdo->exec("USE `$db`");
    foreach (central_sql_sentencias((string)file_get_contents($dir . '/estructura.sql')) as $q) {
        if (preg_match('/^\s*(USE|CREATE\s+DATABASE|DROP\s+DATABASE)\b/i', $q)) continue;
        $pdo->exec($q);
    }
    $rep = ['{NOMBRE}' => $pdo->quote(mb_substr($nombre, 0, 35)), '{BOTIGA}' => $pdo->quote(str_pad((string)$codigo, 2, '0', STR_PAD_LEFT)),
        '{TERMINAL}' => $pdo->quote('TPV1'), '{CLAVE_TRA}' => $pdo->quote(mb_substr($claveEnc, 0, 10)), '{ACC}' => $pdo->quote(str_repeat('S', 38)),
        '{ANY}' => $pdo->quote(date('Y'))];
    foreach (central_sql_sentencias((string)file_get_contents($dir . '/datos_minimos.sql')) as $q) {
        if (!preg_match('/^\s*INSERT\s+INTO\s+`?(\w+)`?/i', $q, $m)) continue;
        if ((int)$pdo->query("SELECT COUNT(*) FROM `{$m[1]}`")->fetchColumn() > 0) continue;
        $pdo->exec(strtr($q, $rep));
    }
    $pdo->exec('INSERT INTO t23sal (num_z, num_ape, tic_zant, tot_sal, tic_canc, tic_efe, num_cal) VALUES (1, 0, 0, 0, 0, 0, 1)');
    $pdo->exec('INSERT INTO t24cie (num_z) VALUES (1)');
}
