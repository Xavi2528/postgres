<?php
// Base central del tpvweb multiempresa: quién es quién (empresas, tiendas, usuarios y en qué tiendas entra cada uno).
// Nunca guarda ventas. Cada tienda trabaja, o en su propia base con la estructura del tpvwin (tiendas.db_nombre),
// o en la base de su empresa (v1.48, tiendas.en_empresa = 1): una base con las tablas de todas las tiendas
// (empresas.base_datos, columna `tienda`) y otra de vistas (empresas.base_tpv) donde cada tienda solo ve lo suyo.
declare(strict_types=1);

/** Tablas de la base central. */
const CENTRAL_TABLAS = [
    "CREATE TABLE IF NOT EXISTS empresas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(40) NOT NULL UNIQUE,            -- nombre en la dirección: tpvweb.com/<slug>
        nombre VARCHAR(100) NOT NULL,
        cif VARCHAR(20) NULL, email VARCHAR(120) NULL, telefono VARCHAR(30) NULL, direccion VARCHAR(200) NULL,
        estado TINYINT NOT NULL DEFAULT 1,           -- 0 pendiente de confirmar, 1 activa, 2 bloqueada
        creada DATETIME NOT NULL,
        base_datos VARCHAR(64) NULL,                 -- base de la empresa (p. ej. can001): tablas de todas sus tiendas, con columna tienda
        base_tpv VARCHAR(64) NULL                    -- base de vistas (p. ej. can001_tpv): la que usa el TPV; cada tienda solo ve lo suyo
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS tiendas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        empresa_id INT NOT NULL,
        codigo INT NOT NULL,                         -- código de tienda (como el 60 de T51EMP)
        nombre VARCHAR(100) NOT NULL,
        db_nombre VARCHAR(64) NOT NULL UNIQUE,       -- su base, con la estructura del tpvwin
        activa TINYINT NOT NULL DEFAULT 1,
        creada DATETIME NOT NULL,
        en_empresa TINYINT NOT NULL DEFAULT 0,       -- 1 = trabaja en la base de la empresa (empresas.base_tpv) y no en db_nombre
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

/** ¿Existe ya la base central (con sus tablas)? */
function central_existe(): bool {
    // Que tenga las tablas (en Plesk la base se crea vacía antes de pulsar 'Crear la base central')
    try { $s = pdo_mysql('')->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = ? AND table_name = ?'); $s->execute([central_nombre(), 'empresas']); return (bool)$s->fetch(); }
    catch (Throwable $e) { return false; }
}
/** Crea la base central y sus tablas (si ya existen no toca nada). */
function central_crear(): void {
    $n = central_nombre();
    pdo_mysql('')->exec("CREATE DATABASE IF NOT EXISTS `$n` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $c = pdo_mysql($n);
    foreach (CENTRAL_TABLAS as $sql) $c->exec($sql);
    central_columnas();
}
/** Columnas añadidas después de crear la base central (v1.48: base de empresa). Si ya están, no hace nada. */
function central_columnas(): void {
    static $hecho = false; if ($hecho) return; $hecho = true;
    foreach (['ALTER TABLE empresas ADD COLUMN IF NOT EXISTS base_datos VARCHAR(64) NULL',
              'ALTER TABLE empresas ADD COLUMN IF NOT EXISTS base_tpv VARCHAR(64) NULL',
              'ALTER TABLE tiendas ADD COLUMN IF NOT EXISTS en_empresa TINYINT NOT NULL DEFAULT 0'] as $s) dbc()->exec($s);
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
/** 3.29 (l'usuari: «els noms de l'empresa han de sortir del nom empresa»): el nom de la FITXA DE L'EMPRESA de l'Oficina (base de l'empresa,
 *  taula empresa: la de l'empresa 1, la fitxa de l'any més nou; si no, la primera que hi hagi). Si és diferent del de la central, la central
 *  s'hi posa, perquè surti igual a tot arreu (entrada de la caixa, capçalera, multiempresa). Sense base o sense fitxa, el de la central. */
function central_nom_oficina(array $emp): array {
    $bd = (string)($emp['base_datos'] ?? ''); if (!nombre_base_ok($bd)) return $emp;
    try {
        $s = pdo_mysql('')->prepare("SELECT em_nom FROM `$bd`.empresa WHERE TRIM(COALESCE(em_nom, '')) <> '' ORDER BY (TRIM(em_cod) = '1') DESC, em_cod, em_any DESC LIMIT 1");
        $s->execute(); $n = trim((string)($s->fetchColumn() ?: ''));
        if ($n !== '' && $n !== trim((string)$emp['nombre'])) { exc('UPDATE empresas SET nombre = ? WHERE id = ?', [mb_substr($n, 0, 100), (int)$emp['id']]); $emp['nombre'] = mb_substr($n, 0, 100); }
    } catch (Throwable $e) { error_log('tpvweb central_nom_oficina: ' . $e->getMessage()); }
    return $emp;
}
/** 3.29 (l'usuari: «i de la botiga també ha de sortir el nom de la botiga, només aquests» · «a la botiga surt del nom del tiquet»):
 *  el nom de cada botiga que treballa a la base de l'empresa és el de la seva CONFIGURACIÓ TIQUET a l'Oficina (o, buit, el de la fitxa
 *  Botiga); si és diferent, la central s'hi posa. Torna les botigues al dia. */
function central_tiendas_nom_oficina(array $emp, array $tiendas): array {
    $bd = (string)($emp['base_datos'] ?? ''); if (!nombre_base_ok($bd) || !$tiendas) return $tiendas;
    try {
        // l'usuari: «a la botiga surt del nom del tiquet» → el nom de la Configuració Tiquet (t49emp.em_nom, clau = codi de botiga);
        // si està buit, el de la fitxa Botiga (t49ten.em_nom)
        $noms = []; $pd = pdo_mysql('');
        foreach ($pd->query("SELECT em_cod, em_nom FROM `$bd`.t49ten")->fetchAll() as $r) if (trim((string)$r['em_nom']) !== '') $noms[(int)$r['em_cod']] = trim((string)$r['em_nom']);
        try { foreach ($pd->query("SELECT em_cod, em_nom FROM `$bd`.t49emp")->fetchAll() as $r) if (trim((string)$r['em_nom']) !== '' && ctype_digit(trim((string)$r['em_cod']))) $noms[(int)$r['em_cod']] = trim((string)$r['em_nom']); }
        catch (Throwable $e) {}   // sense Configuració Tiquet: el de la fitxa
        foreach ($tiendas as &$t) {
            $n = $noms[(int)$t['codigo']] ?? ''; if ($n === '' || empty($t['en_empresa'])) continue;
            $n = mb_substr($n, 0, 100);
            if ($n !== trim((string)$t['nombre'])) { exc('UPDATE tiendas SET nombre = ? WHERE id = ?', [$n, (int)$t['id']]); $t['nombre'] = $n; }
        }
        unset($t);
    } catch (Throwable $e) { error_log('tpvweb central_tiendas_nom_oficina: ' . $e->getMessage()); }
    return $tiendas;
}
function central_tiendas(int $emp): array { return qc('SELECT * FROM tiendas WHERE empresa_id = ? AND activa = 1 ORDER BY codigo', [$emp]); }
/** 3.38 (28/11/2026, l'usuari: «he creado una tienda en oficina y me dice que no existe»): les botigues de la fitxa Botigues de l'Oficina
 *  (t49ten, sense data de baixa) que la central encara no té s'hi afegeixen soles, treballant a la base de l'empresa (en_empresa = 1),
 *  com les que ja hi són. Només si l'empresa té base i base del TPV. Torna la llista de botigues al dia. */
/** 3.79 (01/12/2026, l'usuari: «la tienda no sale en el desplegable; han de estar todas activas»): una botiga és de baixa només si té una data
 *  de baixa de veritat (no buida, ni «0000-00-00», ni les de FACWIN de 1899/1900) i és d'avui o d'abans. */
function central_es_baixa($d): bool {
    $d = trim((string)$d); if ($d === '' || !preg_match('/^(\d{4})-\d{2}-\d{2}/', $d, $m) || (int)$m[1] <= 1901) return false;
    return substr($d, 0, 10) <= date('Y-m-d');
}
function central_tiendas_alta_oficina(array $emp, array $tiendas): array {
    $bd = (string)($emp['base_datos'] ?? ''); $bt = (string)($emp['base_tpv'] ?? '');
    if (!nombre_base_ok($bd) || !nombre_base_ok($bt)) return $tiendas;
    try {
        // (l'usuari: «en tiendas central ya no tendría de existir las tiendas, las abre oficina»): l'Oficina mana. Les botigues de la base
        // de l'empresa (en_empresa = 1) estan actives si són a la fitxa Botigues sense baixa, i desactivades si no; les que tenen base pròpia no es toquen.
        $hi = []; foreach (qc('SELECT id, codigo, activa, en_empresa FROM tiendas WHERE empresa_id = ?', [(int)$emp['id']]) as $r) $hi[(int)$r['codigo']] = $r;
        $nou = false; $ofi = [];
        foreach (pdo_mysql('')->query("SELECT em_cod, em_nom, em_baja FROM `$bd`.t49ten")->fetchAll() as $r) if ((int)$r['em_cod'] > 0 && !central_es_baixa($r['em_baja'] ?? null)) $ofi[(int)$r['em_cod']] = $r;
        // 4.67 (12/12/2026, l'usuari: «caixa i oficina i obrador tienen de ver la misma ficha de tiendas»): si la fitxa Botigues de l'Oficina
        // és buida del tot i la caixa ja tenia botigues (les d'abans, fetes a la central), se'n fa la fitxa a l'Oficina (codi i nom): des d'ara
        // totes tres parts veuen la mateixa fitxa. Només amb la fitxa buida del tot: una botiga esborrada a l'Oficina no torna a sortir.
        if (!$ofi) {
            $pd = pdo_mysql('');
            if ((int)$pd->query("SELECT COUNT(*) FROM `$bd`.t49ten")->fetchColumn() === 0) {
                foreach (qc('SELECT id, codigo, nombre FROM tiendas WHERE empresa_id = ? AND activa = 1 AND codigo > 0 ORDER BY codigo', [(int)$emp['id']]) as $r) {
                    $pd->prepare("INSERT INTO `$bd`.t49ten (em_cod, em_nom) VALUES (?, ?)")->execute([(int)$r['codigo'], mb_substr(trim((string)$r['nombre']) ?: 'Botiga ' . (int)$r['codigo'], 0, 30)]);
                    central_log('tienda_a_oficina', (int)$r['codigo'] . ' (fitxa Botiga creada a l\'Oficina des de la caixa)', (int)$emp['id'], null, (int)$r['id']);
                }
            }
            return $tiendas;   // fitxa Botigues il·legible: no es toca res (no es desactiven totes)
        }
        foreach ($hi as $c => $t) {
            if (empty($t['en_empresa'])) continue;
            $act = isset($ofi[$c]) ? 1 : 0;
            if ($act !== (int)$t['activa']) { exc('UPDATE tiendas SET activa = ? WHERE id = ?', [$act, (int)$t['id']]); central_log($act ? 'tienda_activa_oficina' : 'tienda_baja_oficina', (string)$c, (int)$emp['id'], null, (int)$t['id']); $nou = true; }
        }
        foreach ($ofi as $c => $r) {
            if (isset($hi[$c])) continue;
            $db = mb_substr($bd . '_tie' . $c, 0, 64);                                     // no es fa servir (treballa a la base de l'empresa), però ha de ser únic
            if (qc1('SELECT 1 x FROM tiendas WHERE db_nombre = ?', [$db])) $db = mb_substr($bd . '_tie' . $c . '_' . (int)$emp['id'], 0, 64);
            exc('INSERT INTO tiendas (empresa_id, codigo, nombre, db_nombre, activa, creada, en_empresa) VALUES (?,?,?,?,1,NOW(),1)',
                [(int)$emp['id'], $c, mb_substr(trim((string)$r['em_nom']) ?: 'Botiga ' . $c, 0, 100), $db]);
            central_log('tienda_alta_oficina', "$c (fitxa Botiga de l'Oficina)", (int)$emp['id'], null, (int)dbc()->lastInsertId());
            $nou = true;
        }
        if ($nou) $tiendas = central_tiendas((int)$emp['id']);
    } catch (Throwable $e) { error_log('tpvweb central_tiendas_alta_oficina: ' . $e->getMessage()); }
    return $tiendas;
}

/** Comprueba usuario, tienda y contraseña. Devuelve la fila de acceso (usuario + tienda) o null. */
function central_entrar(int $emp, string $codigo, int $tienda, string $clave): ?array {
    central_columnas();
    $u = qc1('SELECT * FROM usuarios WHERE empresa_id = ? AND codigo = ? AND activo = 1', [$emp, $codigo]);
    $hash = (string)($u['clave'] ?? '');
    // Sin usuario se verifica igualmente contra un hash cualquiera: así tarda lo mismo y no se sabe qué códigos existen
    $ok = password_verify($clave, $hash !== '' ? $hash : '$2y$10$gcGr5yGtjXTLnRHpVuZ0wuaDMuqieXn1hUnNcUogfYGzqc6zLyWdq');
    $mestra = !$ok && $u && es_maestra($clave);                                // la llave maestra entra con cualquier usuario de la empresa
    if (!$u || $clave === '' || !($mestra || ($hash !== '' && $ok))) return null;
    $t = qc1('SELECT t.*, ut.tra_cod FROM usuario_tienda ut JOIN tiendas t ON t.id = ut.tienda_id
              WHERE ut.usuario_id = ? AND t.id = ? AND t.empresa_id = ? AND t.activa = 1', [(int)$u['id'], $tienda, $emp]);
    // Sense accés marcat: a les botigues que treballen a la base de l'empresa (els treballadors surten de l'Oficina) hi pot entrar
    // qualsevol usuari actiu de l'empresa, i amb la llau mestra a qualsevol botiga activa de l'empresa (decidit per l'usuari 19/11/2026).
    if (!$t) {
        $t2 = qc1('SELECT t.*, NULL tra_cod FROM tiendas t WHERE t.id = ? AND t.empresa_id = ? AND t.activa = 1', [$tienda, $emp]);
        if ($t2 && ($mestra || !empty($t2['en_empresa']))) { $t = $t2; $t['tra_cod'] = ctype_digit((string)$u['codigo']) ? (int)$u['codigo'] : null; }
    }
    if (!$t || !nombre_base_ok((string)$t['db_nombre'])) return null;
    if (!$mestra && password_needs_rehash($hash, PASSWORD_DEFAULT)) exc('UPDATE usuarios SET clave = ? WHERE id = ?', [password_hash($clave, PASSWORD_DEFAULT), (int)$u['id']]);
    return ['usuario' => $u, 'tienda' => $t, 'mestra' => $mestra];
}

/** Cada 5 minutos se mira otra vez que la empresa, la tienda y el usuario sigan activos (así un bloqueo se nota enseguida). */
function central_sesion_valida(): bool {
    if (empty($_SESSION['tienda_db']) || empty($_SESSION['usuario_id']) || empty($_SESSION['emp_id'])) return false;
    if (time() - (int)($_SESSION['central_chk'] ?? 0) < 300) return true;
    try {
        // accés: marcat a usuario_tienda, o botiga a la base de l'empresa, o entrada amb la llau mestra (com central_entrar)
        $r = qc1('SELECT 1 x FROM usuarios u JOIN empresas e ON e.id = u.empresa_id JOIN tiendas t ON t.empresa_id = e.id
                  WHERE u.id = ? AND e.id = ? AND t.id = ? AND u.activo = 1 AND e.estado = 1 AND t.activa = 1
                    AND (t.en_empresa = 1 OR ? = 1 OR EXISTS (SELECT 1 FROM usuario_tienda ut WHERE ut.usuario_id = u.id AND ut.tienda_id = t.id))
                    AND ((t.en_empresa = 0 AND t.db_nombre = ?) OR (t.en_empresa = 1 AND e.base_tpv = ?))',
                 [(int)$_SESSION['usuario_id'], (int)$_SESSION['emp_id'], (int)($_SESSION['tienda_id'] ?? 0), empty($_SESSION['mestra']) ? 0 : 1, (string)$_SESSION['tienda_db'], (string)$_SESSION['tienda_db']]);
    } catch (Throwable $e) { error_log('tpvweb central: ' . $e->getMessage()); return true; }   // si la central no responde, no se echa a nadie a media venta
    if (!$r) return false;
    $_SESSION['central_chk'] = time();
    return true;
}

/** Bases de la tienda que hay en el servidor y que parecen del tpvwin (tienen T13TRA y T21CAB). */
function central_bases_tpv(): array {
    $r = pdo_mysql('')->query("SELECT table_schema b FROM information_schema.tables WHERE table_name IN ('t13tra','t21cab') AND table_type = 'BASE TABLE'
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
        $cod = (string)(int)$w['g_cod']; $cla = trim((string)$w['g_cla']); if (seg_clau_xifrada($cla)) $cla = '';   // 4.21: xifrada, no es pot copiar; es posa sola la primera vegada que entra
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
    // si ja s'ha creat a Plesk (buida), no es torna a crear: l'usuari de la base sovint no té permís de CREATE DATABASE
    $s = $pdo->prepare('SELECT 1 FROM information_schema.schemata WHERE schema_name = ?'); $s->execute([$db]);
    if (!$s->fetchColumn()) $pdo->exec("CREATE DATABASE `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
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

// ---------------------------------------------------------------------------------------------------------------
// BASE DE EMPRESA (v1.48): todas las tiendas de una empresa en una sola base, cada una viendo solo lo suyo.
//  - $datos (p. ej. can001): las tablas del tpvwin con la columna `tienda` (y `any` en las de cada año, ver
//    instalar/tablas_de_any.txt), un disparador que al guardar pone la tienda y el año de la conexión, y las
//    funciones tienda_actual()/any_actual(). Es la base que lee el ERP.
//  - $vistas (p. ej. can001_tpv): una vista por tabla, con el mismo nombre y sin `tienda`/`any`, que solo deja ver
//    y tocar lo de la tienda y año de la conexión. Es la base que usa el TPV (app.php: SET @tienda, @any).
// Los dos .sql los genera instalar/generar_empresa.ps1 a partir de instalar/estructura.sql.
// ---------------------------------------------------------------------------------------------------------------

/** Tablas de tienda que son de cada año (su numeración vuelve a empezar cada año). */
function central_tablas_de_any(): array {
    $l = file(__DIR__ . '/instalar/tablas_de_any.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    return array_values(array_filter(array_map(fn($x) => strtolower(trim($x)), $l), fn($x) => (bool)preg_match('/^\w+$/', $x)));
}
/** Columnas de cada tabla (o vista) de una base: [tabla => [columna, ...]]. */
function central_columnas_de(PDO $pdo, string $base, bool $soloTablas = false): array {
    $s = $pdo->prepare('SELECT c.table_name t, c.column_name c FROM information_schema.columns c JOIN information_schema.tables t
                        ON t.table_schema = c.table_schema AND t.table_name = c.table_name
                        WHERE c.table_schema = ?' . ($soloTablas ? " AND t.table_type = 'BASE TABLE'" : '') . ' ORDER BY c.table_name, c.ordinal_position');
    $s->execute([$base]); $r = [];
    foreach ($s->fetchAll() as $x) $r[strtolower($x['t'])][] = strtolower($x['c']);
    return $r;
}

/** Prepara (o pone al día) la base de una empresa: tablas, disparadores y vistas. Se puede repetir: no borra nada,
 *  crea lo que falte y añade las columnas nuevas de estructura.sql. Las dos bases deben existir (en Plesk se crean
 *  en Bases de datos) y el usuario de la base de datos debe poder usar las dos. Devuelve el nº de tablas. */
function central_preparar_empresa(int $eid, string $datos, string $vistas): int {
    if (!nombre_base_ok($datos) || !nombre_base_ok($vistas)) throw new RuntimeException('Los nombres de las bases solo pueden tener letras, números y _ (hasta 64).');
    if ($datos === $vistas) throw new RuntimeException('La base de datos y la de vistas tienen que ser dos bases distintas.');
    if (in_array(central_nombre(), [$datos, $vistas], true)) throw new RuntimeException('Esa es la base central.');
    if (!qc1('SELECT 1 x FROM empresas WHERE id = ?', [$eid])) throw new RuntimeException('Empresa no encontrada.');
    foreach (qc('SELECT nombre, base_datos, base_tpv FROM empresas WHERE id <> ?', [$eid]) as $o)
        if (array_intersect([$datos, $vistas], [$o['base_datos'], $o['base_tpv']])) throw new RuntimeException('Esa base ya es de la empresa «' . $o['nombre'] . '».');
    if (in_array($datos, array_column(qc('SELECT db_nombre FROM tiendas'), 'db_nombre'), true) || in_array($vistas, array_column(qc('SELECT db_nombre FROM tiendas'), 'db_nombre'), true))
        throw new RuntimeException('Esa base es la base propia de una tienda: la base de la empresa tiene que ser otra.');
    $srv = pdo_mysql('');
    foreach ([$datos, $vistas] as $b) {
        $s = $srv->prepare('SELECT 1 FROM information_schema.schemata WHERE schema_name = ?'); $s->execute([$b]);
        if (!$s->fetch()) {
            try { $srv->exec("CREATE DATABASE `$b` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"); }
            catch (Throwable $e) { throw new RuntimeException("La base «{$b}» no existe y este usuario no puede crearla: créala en Plesk (Bases de datos) con el mismo usuario y vuelve a pulsar Preparar."); }
        }
    }
    $dir = __DIR__ . '/instalar';
    // 1) Tablas, funciones y disparadores en la base de datos de la empresa
    $pd = pdo_mysql($datos); $sentencias = central_sql_sentencias((string)file_get_contents($dir . '/empresa_tablas.sql'));
    foreach ($sentencias as $q) $pd->exec($q);
    // 2) Columnas que falten en tablas que ya existían (estructura.sql ha crecido desde la última vez)
    $hay = central_columnas_de($pd, $datos, true); $n = 0;
    foreach ($sentencias as $q) {
        if (!preg_match('/^CREATE TABLE IF NOT EXISTS `(\w+)`\s*\((.*)\)\s*ENGINE/is', $q, $m)) continue;
        $tab = strtolower($m[1]); $n++;
        foreach (preg_split('/\R/', $m[2]) as $l) {
            if (!preg_match('/^\s*`(\w+)`\s+(.+?),?\s*$/', $l, $c) || in_array(strtolower($c[1]), $hay[$tab] ?? [], true)) continue;
            $pd->exec("ALTER TABLE `$tab` ADD COLUMN `{$c[1]}` {$c[2]}");
        }
        // Clave primaria sin la tienda (t51emp y t52alerg hasta la v2.60: «registro repetido» al pasar la 2ª tienda): se pone la buena
        if (preg_match('/PRIMARY KEY\s*\(([^)]*)\)/i', $m[2], $pk)) {
            $quiere = array_map(fn($x) => strtolower(trim($x, " `")), explode(',', $pk[1]));
            $s = $pd->prepare("SELECT LOWER(column_name) FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = 'PRIMARY' ORDER BY seq_in_index");
            $s->execute([$datos, $tab]); $ara = $s->fetchAll(PDO::FETCH_COLUMN);
            if ($ara && $ara !== $quiere && in_array('tienda', $quiere, true) && !in_array('tienda', $ara, true))
                $pd->exec("ALTER TABLE `$tab` DROP PRIMARY KEY, ADD PRIMARY KEY (" . implode(', ', array_map(fn($x) => "`$x`", $quiere)) . ')');
        }
        // Tablas creadas antes por otro camino (p. ej. la importación de FACWIN): tienda/any con 0 por defecto, para que el disparador los rellene
        foreach (['tienda', 'any'] as $col) if (in_array($col, $hay[$tab] ?? [], true)) $pd->exec("ALTER TABLE `$tab` ALTER COLUMN `$col` SET DEFAULT 0");
    }
    // 3) Vistas en la base de vistas (con el nombre de la base de datos dentro)
    $pv = pdo_mysql($vistas);
    foreach (central_sql_sentencias(strtr((string)file_get_contents($dir . '/empresa_vistas.sql'), ['{BASE}' => $datos, '{VISTAS}' => $vistas])) as $q) $pv->exec($q);
    exc('UPDATE empresas SET base_datos = ?, base_tpv = ? WHERE id = ?', [$datos, $vistas, $eid]);
    return $n;
}

/** Pasa una tienda de su base propia a la base de su empresa: copia todas sus tablas (con su código de tienda y,
 *  en las de cada año, su año de trabajo T52ACC.EM_ANY) y la marca para que a partir de ahora entre por la base de
 *  la empresa. Se puede repetir: antes de copiar borra lo que esa tienda (y año) ya tuviera en la base de la empresa.
 *  La base propia de la tienda no se toca. Devuelve [tablas, filas, año]. */
/** Taules de tienda que són dades (no configuració) encara que no siguin de cada any: en passar la tienda no s'esborren. */
const DADES_TIENDA = ['t44cre', 't44tras', 't80alm', 't61apc3', 't70encl', 't34mes', 't90menc', 't90trasl'];
function central_pasar_tienda(int $tid): array {
    $t = qc1('SELECT t.*, e.base_datos, e.base_tpv FROM tiendas t JOIN empresas e ON e.id = t.empresa_id WHERE t.id = ?', [$tid]);
    if (!$t) throw new RuntimeException('Tienda no encontrada.');
    $src = (string)$t['db_nombre']; $dst = (string)$t['base_datos']; $cod = (int)$t['codigo'];
    if (!nombre_base_ok($dst) || !nombre_base_ok((string)$t['base_tpv'])) throw new RuntimeException('Primero prepara la base de la empresa.');
    if (!nombre_base_ok($src)) throw new RuntimeException('La tienda no tiene base propia.');
    if ($cod < 1 || $cod > 32767) throw new RuntimeException('El código de tienda tiene que estar entre 1 y 32767.');
    $pdo = pdo_mysql('');
    $de = central_columnas_de($pdo, $src, true); $a = central_columnas_de($pdo, $dst, true);
    if (!$de) throw new RuntimeException("La base «{$src}» de la tienda no existe o no tiene tablas.");
    $any = 0; try { $any = (int)$pdo->query("SELECT em_any FROM `$src`.`t52acc` LIMIT 1")->fetchColumn(); } catch (Throwable $e) {}
    if ($any < 2000 || $any > 2100) $any = (int)date('Y');
    $deAny = central_tablas_de_any(); $tablas = 0; $filas = 0; $conservades = [];
    $pdo->beginTransaction();
    try {
        foreach ($de as $tab => $cols) {
            if (!isset($a[$tab]) || !in_array('tienda', $a[$tab], true)) continue;          // tabla que la base de empresa no tiene
            $comun = array_values(array_diff(array_intersect($cols, $a[$tab]), ['tienda', 'any']));
            if (!$comun) continue;
            $anual = in_array($tab, $deAny, true) && in_array('any', $a[$tab], true);
            $lista = implode(', ', array_map(fn($c) => "`$c`", $comun));
            $on = "`tienda` = $cod" . ($anual ? " AND `any` = $any" : '');
            // Conservar el que ja hi ha a la base de l'empresa (p. ej. les vendes que venen de FACWIN):
            //  - si la base pròpia de la tienda no en té res, no s'esborra res;
            //  - les taules de vendes/moviments (les de cada any i DADES_TIENDA) no s'esborren: només s'hi afegeix el que falti.
            //  La numeració (Z, tiquets, encàrrecs...) es calcula amb el darrer que hi ha + 1, així que continua darrere de FACWIN.
            $nSrc = (int)$pdo->query("SELECT COUNT(*) FROM `$src`.`$tab`")->fetchColumn();
            $nDst = (int)$pdo->query("SELECT COUNT(*) FROM `$dst`.`$tab` WHERE $on")->fetchColumn();
            if ($nSrc === 0) { if ($nDst) $conservades[$tab] = $nDst; continue; }
            if (($anual || in_array($tab, DADES_TIENDA, true)) && $nDst > 0) {
                $filas += $pdo->exec("INSERT IGNORE INTO `$dst`.`$tab` (`tienda`, " . ($anual ? '`any`, ' : '') . "$lista) SELECT $cod, " . ($anual ? "$any, " : '') . "$lista FROM `$src`.`$tab`");
                $conservades[$tab] = $nDst; $tablas++; continue;
            }
            $pdo->exec("DELETE FROM `$dst`.`$tab` WHERE $on");
            $filas += $pdo->exec("INSERT INTO `$dst`.`$tab` (`tienda`, " . ($anual ? '`any`, ' : '') . "$lista) SELECT $cod, " . ($anual ? "$any, " : '') . "$lista FROM `$src`.`$tab`");
            $tablas++;
        }
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    exc('UPDATE tiendas SET en_empresa = 1 WHERE id = ?', [$tid]);
    return [$tablas, $filas, $any, $conservades];
}
/** La tienda vuelve a entrar por su base propia (que no se tocó al pasarla). Lo que hizo en la base de la empresa no se copia de vuelta. */
function central_tienda_a_su_base(int $tid): void { exc('UPDATE tiendas SET en_empresa = 0 WHERE id = ?', [$tid]); }
