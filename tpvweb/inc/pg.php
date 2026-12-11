<?php
// fleca360-postgres (10/12/2026): el programa continua escrivint l'SQL com per a MariaDB i aquí es tradueix a PostgreSQL abans d'enviar-lo.
// Així el fleca360 de sempre i aquest poden anar plegats: un canvi fet allà es porta aquí sense tocar cada consulta.
//
// Com es connecta (config.local.php): 'motor' => 'pgsql', 'pg_base' => nom de la base de PostgreSQL. Cada base de MariaDB d'abans
// (gir001, gir001_tpv, can_central) és un ESQUEMA d'aquella base; f360_pg_pdo($esquema) hi posa el search_path.
// Les funcions que PostgreSQL no té (YEAR, DATE_FORMAT, FIND_IN_SET...) són a bd/compat.sql, a l'esquema public.
//
// Què es tradueix (fora dels textos entre cometes):
//   `nom` → "nom" (en minúscules) · "text" → 'text' (a MySQL les cometes dobles són text) · textos amb \ → com els entén PostgreSQL
//   IFNULL → COALESCE · IF(a,b,c) → CASE · NOW() / CURDATE() / CURTIME() · DATABASE() → current_schema()
//   INTERVAL 7 DAY · DATE_ADD / DATE_SUB · LIMIT a, b · <=> · LIKE → ILIKE (MySQL no distingeix majúscules) · REGEXP → ~*
//   CAST(x AS UNSIGNED) → f360_int(x) · CAST(x AS CHAR) · ROUND(x, n) · GROUP_CONCAT → string_agg · FROM DUAL
//   INSERT IGNORE → ON CONFLICT DO NOTHING · ON DUPLICATE KEY UPDATE / REPLACE INTO → ON CONFLICT (clau) DO UPDATE
//   CREATE TABLE / ALTER TABLE (tipus, AUTO_INCREMENT, KEY, ENGINE...) · SHOW COLUMNS / TABLES / KEYS
// Els errors tornen amb el número de MySQL (1146 taula, 1054 columna, 1062 repetit...), que és el que mira el programa.
declare(strict_types=1);

final class F360PdoErr extends PDOException {
    public function __construct(string $m, string $sqlstate, array $info, ?Throwable $prev) { parent::__construct($m, 0, $prev); $this->code = $sqlstate; $this->errorInfo = $info; }
}

/** L'error de PostgreSQL amb el número que tindria a MySQL. */
function f360_pg_err(PDOException $e): PDOException {
    if ($e instanceof F360PdoErr) return $e;
    $st = (string)($e->errorInfo[0] ?? $e->getCode());
    $my = ['42P01' => 1146, '42703' => 1054, '42501' => 1142, '3D000' => 1049, '28P01' => 1045, '28000' => 1045, '23505' => 1062, '42P07' => 1050,
           '42701' => 1060, '42704' => 1091, '08006' => 2002, '08001' => 2002, '23502' => 1048, '22001' => 1406, '23503' => 1452, '42601' => 1064, '42883' => 1305][$st] ?? 0;
    $estat = ['23505' => '23000', '23503' => '23000', '23502' => '23000', '42P01' => '42S02', '42703' => '42S22'][$st] ?? $st;
    return new F360PdoErr($e->getMessage(), $estat, [$estat, $my, $e->getMessage()], $e);
}

/** 11/12/2026: cada consulta que falla s'apunta (amb l'SQL de MySQL i el traduït) a dades_pg/pg_errors.log, fora de la web, si la carpeta hi és.
 *  Es mira a erpweb/pg_provar.php?log=1. Les que el programa ja espera (taula o columna que encara no hi és, repetit) també hi van: es veuen pel número. */
function f360_pg_apunta(Throwable $e, string $orig, string $trad): void {
    static $f = null;
    if ($f === null) { $d = dirname(rtrim(str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? '')), '/')) . '/dades_pg'; $f = ($d !== '/dades_pg' && is_dir($d) && is_writable($d)) ? $d . '/pg_errors.log' : ''; }
    if ($f === '') return;
    if (@filesize($f) > 5 * 1024 * 1024) @rename($f, $f . '.1');
    $l = ['t' => date('Y-m-d H:i:s'), 'p' => (string)($_SERVER['SCRIPT_NAME'] ?? ''), 'e' => mb_substr($e->getMessage(), 0, 600), 'o' => mb_substr($orig, 0, 3000), 'q' => mb_substr($trad, 0, 3000)];
    @file_put_contents($f, json_encode($l, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n", FILE_APPEND | LOCK_EX);
}

final class F360Pdo extends PDO {
    private array $claus = []; private array $columnes = [];
    public function __construct(string $dsn, ?string $u = null, ?string $p = null, ?array $o = null) {
        try { parent::__construct($dsn, $u, $p, $o ?? []); } catch (PDOException $e) { throw f360_pg_err($e); }
        $this->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);   // com MySQL: els ? van com a text i PostgreSQL en treu el tipus
        $this->setAttribute(PDO::ATTR_STATEMENT_CLASS, [F360Stmt::class, [$this]]);
    }
    public function setAttribute(int $a, mixed $v): bool { return $a === PDO::ATTR_EMULATE_PREPARES ? parent::setAttribute($a, true) : parent::setAttribute($a, $v); }
    /** Les sentencies d'abans de l'última (índexs d'un CREATE TABLE...) s'executen aquí; torna l'última. */
    private function tradueix(string $sql): string { $l = f360_pg_sql($sql, $this); foreach (array_slice($l, 0, -1) as $x) $this->directe($x); return (string)end($l); }
    public function directe(string $sql): int { try { return (int)parent::exec($sql); } catch (PDOException $e) { throw f360_pg_err($e); } }
    public function prepare(string $query, array $options = []): PDOStatement|false {
        $t = '';
        try { $t = $this->tradueix($query); $s = parent::prepare($t, $options); if ($s instanceof F360Stmt) $s->f360_sql = [$query, $t]; return $s; }
        catch (PDOException $e) { f360_pg_apunta($e, $query, $t); throw f360_pg_err($e); }
    }
    public function query(string $query, ?int $fetchMode = null, mixed ...$args): PDOStatement|false {
        $s = $this->prepare($query); $s->execute(); if ($fetchMode !== null) $s->setFetchMode($fetchMode, ...$args); return $s;
    }
    public function exec(string $statement): int|false { $s = $this->prepare($statement); $s->execute(); return $s->rowCount(); }
    public function lastInsertId(?string $name = null): string|false { try { return (string)parent::query('SELECT lastval()')->fetchColumn(); } catch (PDOException $e) { return '0'; } }
    /** Les columnes que fan de clau per a ON CONFLICT: la clau primària o, si no n'hi ha, el primer índex únic. */
    public function f360_clau(string $taula): array {
        if (isset($this->claus[$taula])) return $this->claus[$taula];
        [$esq, $t] = f360_pg_nom($taula);
        $r = parent::prepare("SELECT i.indisprimary, array_to_string(array_agg(a.attname ORDER BY k.o), ',') cols FROM pg_index i JOIN pg_class c ON c.oid = i.indrelid JOIN pg_namespace n ON n.oid = c.relnamespace
            CROSS JOIN LATERAL unnest(i.indkey) WITH ORDINALITY k(att, o) JOIN pg_attribute a ON a.attrelid = c.oid AND a.attnum = k.att
            WHERE c.relname = ? AND n.nspname = COALESCE(?, current_schema()) AND i.indisunique GROUP BY i.indexrelid, i.indisprimary ORDER BY i.indisprimary DESC, i.indexrelid LIMIT 1");
        $r->execute([$t, $esq]); $x = $r->fetch(PDO::FETCH_ASSOC);
        return $this->claus[$taula] = $x ? explode(',', (string)$x['cols']) : [];
    }
    /** El tipus que té ara una columna (format_type: integer, character varying(30), numeric(15,2)...); null si no hi és. */
    public function f360_tipus(string $taula, string $col): ?string {
        [$esq, $t] = f360_pg_nom($taula);
        $r = parent::prepare('SELECT format_type(a.atttypid, a.atttypmod) FROM pg_attribute a JOIN pg_class c ON c.oid = a.attrelid JOIN pg_namespace n ON n.oid = c.relnamespace
            WHERE c.relname = ? AND n.nspname = COALESCE(?, current_schema()) AND a.attname = ? AND NOT a.attisdropped');
        $r->execute([$t, $esq, strtolower($col)]); $x = $r->fetchColumn();
        return $x === false ? null : (string)$x;
    }
    /** Les columnes d'una taula (per a REPLACE INTO sense llista i per saber què és columna a ON DUPLICATE KEY). */
    public function f360_columnes(string $taula): array {
        if (isset($this->columnes[$taula])) return $this->columnes[$taula];
        [$esq, $t] = f360_pg_nom($taula);
        $r = parent::prepare('SELECT column_name FROM information_schema.columns WHERE table_name = ? AND table_schema = COALESCE(?, current_schema()) ORDER BY ordinal_position');
        $r->execute([$t, $esq]);
        return $this->columnes[$taula] = array_column($r->fetchAll(PDO::FETCH_ASSOC), 'column_name');
    }
}

final class F360Stmt extends PDOStatement {
    public array $f360_sql = ['', ''];   // [el de MySQL, el traduït], per apuntar-lo si falla
    protected function __construct(private F360Pdo $pdo) {}
    /** A PostgreSQL, una sentència que falla dins d'una transacció l'espatlla tota; a MySQL no. Amb un punt de retorn es fa com MySQL. */
    public function execute(?array $params = null): bool {
        $tr = $this->pdo->inTransaction();
        if ($params) foreach ($params as $k => $v) if (is_bool($v)) $params[$k] = (int)$v;
        try {
            if ($tr) $this->pdo->directe('SAVEPOINT f360');
            $r = parent::execute($params);
            if ($tr) $this->pdo->directe('RELEASE SAVEPOINT f360');
            return $r;
        } catch (PDOException $e) {
            if ($tr) { try { $this->pdo->directe('ROLLBACK TO SAVEPOINT f360'); } catch (Throwable $x) {} }
            f360_pg_apunta($e, $this->f360_sql[0], $this->f360_sql[1]);
            throw f360_pg_err($e);
        }
    }
    // 11/12/2026: les columnes bytea (els BLOB de MySQL: documents PDF, fotos, adjunts) arriben com a «stream»; MySQL les dona com a text.
    // Sense això, (string)$fila['dades'] era «Resource id #9» i els PDF de la base sortien buits.
    private static function f360_bin(mixed $f): mixed {
        if (is_resource($f)) return (string)stream_get_contents($f);
        if (is_array($f)) { foreach ($f as $k => $v) if (is_resource($v)) $f[$k] = (string)stream_get_contents($v); return $f; }
        if (is_object($f)) { foreach (get_object_vars($f) as $k => $v) if (is_resource($v)) $f->$k = (string)stream_get_contents($v); return $f; }
        return $f;
    }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed {
        return self::f360_bin(parent::fetch($mode, $cursorOrientation, $cursorOffset));
    }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array {
        return array_map(fn($f) => self::f360_bin($f), parent::fetchAll($mode, ...$args));
    }
    public function fetchColumn(int $column = 0): mixed { return self::f360_bin(parent::fetchColumn($column)); }
}

/** Connexió a la base de PostgreSQL treballant a l'esquema $esquema (el nom de la base de MariaDB d'abans). */
function f360_pg_pdo(array $c, string $esquema): F360Pdo {
    $base = (string)($c['pg_base'] ?? '') ?: 'fleca360';
    $pdo = new F360Pdo('pgsql:host=' . ($c['host'] ?? 'localhost') . ';port=' . (int)($c['pg_port'] ?? 5432) . ';dbname=' . $base, (string)($c['pg_user'] ?? $c['user'] ?? ''), (string)($c['pg_password'] ?? $c['password'] ?? ''));
    $pdo->directe("SET client_encoding = 'UTF8'; SET TIME ZONE '" . str_replace("'", '', date_default_timezone_get()) . "'");
    if ($esquema !== '') { if (!preg_match('/^[A-Za-z0-9_]{1,63}$/', $esquema)) throw new RuntimeException('Esquema no vàlid'); $pdo->directe('SET search_path TO "' . strtolower($esquema) . '", public'); }
    return $pdo;
}
/** Està configurat per treballar amb PostgreSQL? */
function f360_es_pg(array $c): bool { return strtolower((string)($c['motor'] ?? '')) === 'pgsql'; }

/** "esq"."taula" o taula → [esquema o null, taula] */
function f360_pg_nom(string $n): array {
    $p = array_map(fn($x) => strtolower(trim($x, " \"`")), explode('.', $n));
    return count($p) > 1 ? [$p[0], $p[1]] : [null, $p[0]];
}

// ---------------------------------------------------------------------------------------------------------------------------------------
// Traductor. Primer es treuen els textos ('...' i "...") i es canvien per \x01N\x01, perquè res del que ve després no els toqui.

const F360_TIPUS = [
    '/\bbigint\s*\(\d+\)/i' => 'bigint', '/\bmediumint\s*\(\d+\)/i' => 'integer', '/\bint\s*\(\d+\)/i' => 'integer', '/\bsmallint\s*\(\d+\)/i' => 'smallint',
    '/\btinyint\s*\(\d+\)/i' => 'smallint', '/\btinyint\b/i' => 'smallint', '/\bmediumint\b/i' => 'integer', '/\bint\b(?!\w)/i' => 'integer',
    '/\bdouble(\s+precision)?(\s*\(\d+\s*,\s*\d+\))?/i' => 'double precision', '/\bfloat(\s*\(\d+\s*,\s*\d+\))?/i' => 'real', '/\bdecimal\s*\(/i' => 'numeric(',
    '/\bdatetime(\s*\(\d\))?/i' => 'timestamp', '/\b(tiny|medium|long)text\b/i' => 'text', '/\b(tiny|medium|long)?blob\b/i' => 'bytea', '/\b(var)?binary\s*\(\d+\)/i' => 'bytea',
    '/\byear\s*\(4\)/i' => 'smallint', '/\bbool(ean)?\b/i' => 'smallint', '/\b(enum|set)\s*\([^()]*\)/i' => 'varchar(255)',
];

function f360_pg_sql(string $sql, ?F360Pdo $pdo = null): array {
    $txt = [];
    $codi = f360_pg_treu_textos($sql, $txt);
    $codi = preg_replace_callback('/`([^`]*)`/', fn($m) => '"' . strtolower($m[1]) . '"', $codi);
    $t = ltrim($codi); $cap = strtoupper(substr($t, 0, 40));
    if (str_starts_with($cap, 'SHOW ')) $l = [f360_pg_show($t, $txt)];
    // les bases de MariaDB són esquemes
    elseif (preg_match('/^CREATE\s+(DATABASE|SCHEMA)\s+(IF\s+NOT\s+EXISTS\s+)?("?\w+"?)/i', $t, $m)) $l = ['CREATE SCHEMA IF NOT EXISTS ' . strtolower($m[3])];
    elseif (preg_match('/^DROP\s+(DATABASE|SCHEMA)\s+(IF\s+EXISTS\s+)?("?\w+"?)/i', $t, $m)) $l = ['DROP SCHEMA IF EXISTS ' . strtolower($m[3]) . ' CASCADE'];
    elseif (preg_match('/^USE\s+("?\w+"?)\s*;?\s*$/i', $t, $m)) $l = ['SET search_path TO ' . strtolower($m[1]) . ', public'];
    elseif (preg_match('/^(START\s+TRANSACTION|BEGIN|COMMIT|ROLLBACK)\b/i', $t)) $l = [$t];
    elseif (preg_match('/^CREATE\s+(TEMPORARY\s+)?TABLE\b/i', $t)) $l = f360_pg_create($t);
    elseif (preg_match('/^ALTER\s+TABLE\b/i', $t)) $l = f360_pg_alter($t, $pdo);
    elseif (preg_match('/^CREATE\s+(UNIQUE\s+)?INDEX\s+("?\w+"?)\s+ON\s+([\w."]+)\s*(\(.*\))\s*;?\s*$/is', $t, $m))
        $l = ['CREATE ' . ($m[1] ? 'UNIQUE ' : '') . 'INDEX IF NOT EXISTS ' . f360_pg_index($m[3], $m[2]) . ' ON ' . $m[3] . ' ' . f360_pg_cols_index($m[4])];
    elseif (preg_match('/^DROP\s+INDEX\s+("?\w+"?)\s+ON\s+([\w."]+)/i', $t, $m)) $l = ['DROP INDEX IF EXISTS ' . f360_pg_index($m[2], $m[1], true)];
    // 11/12/2026: SET NAMES, FOREIGN_KEY_CHECKS, SESSION sql_mode... són de MySQL: aquí no fan res
    // (si porten ?, el valor es fa servir igualment perquè quadri el nombre de paràmetres: SET time_zone = ? → SELECT ?; la zona ja la posa f360_pg_pdo)
    elseif (preg_match('/^SET\s+(NAMES|CHARACTER|FOREIGN_KEY_CHECKS|UNIQUE_CHECKS|SQL_MODE|SESSION|GLOBAL|LOCAL|AUTOCOMMIT|TIME_ZONE|@@|INNODB|GROUP_CONCAT|MAX_)/i', $t))
        $l = [str_contains($t, '?') ? 'SELECT ' . implode(', ', array_fill(0, substr_count($t, '?'), '?::text')) : 'SELECT 1'];
    elseif (preg_match('/^SET\s+@(\w+)\s*=\s*(.+?)(\s*,\s*@(\w+)\s*=\s*(.+))?$/is', $t, $m)) {
        $l = ['SELECT set_config(\'fleca.' . strtolower($m[1]) . '\', COALESCE((' . f360_pg_expr($m[2]) . ')::text, \'\'), false)' . (!empty($m[4]) ? ', set_config(\'fleca.' . strtolower($m[4]) . '\', COALESCE((' . f360_pg_expr($m[5]) . ')::text, \'\'), false)' : '')];
    }
    elseif (preg_match('/^(INSERT|REPLACE)\b/i', $t)) $l = [f360_pg_insert($t, $pdo)];
    elseif (preg_match('/^(UPDATE|DELETE)\b/i', $t)) $l = [f360_pg_expr(f360_pg_update($t))];
    else $l = [f360_pg_expr($t)];
    return array_map(fn($x) => f360_pg_posa_textos($x, $txt), $l);
}

/** Canvia cada text per \x01N\x01 i el desa ja escrit com el vol PostgreSQL. */
function f360_pg_treu_textos(string $s, array &$txt): string {
    $o = ''; $n = strlen($s); $i = 0;
    while ($i < $n) {
        $c = $s[$i];
        if ($c === "'" || $c === '"') {
            $j = $i + 1; $v = '';
            while ($j < $n) {
                $d = $s[$j];
                if ($d === '\\' && $j + 1 < $n) { $e = $s[$j + 1]; $v .= match ($e) { 'n' => "\n", 'r' => "\r", 't' => "\t", '0' => '', 'Z' => "\x1a", 'b' => "\x08", '%' => '\\%', '_' => '\\_', default => $e }; $j += 2; continue; }
                if ($d === $c) { if ($j + 1 < $n && $s[$j + 1] === $c) { $v .= $c; $j += 2; continue; } break; }
                $v .= $d; $j++;
            }
            $txt[] = "'" . str_replace("'", "''", $v) . "'"; $o .= "\x01" . (count($txt) - 1) . "\x01"; $i = $j + 1; continue;
        }
        if ($c === '`') { $j = strpos($s, '`', $i + 1); if ($j === false) $j = $n - 1; $o .= substr($s, $i, $j - $i + 1); $i = $j + 1; continue; }
        if ($c === '#' || ($c === '-' && substr($s, $i, 3) === '-- ')) { $j = strpos($s, "\n", $i); $i = $j === false ? $n : $j; continue; }
        if ($c === '/' && ($s[$i + 1] ?? '') === '*') { $j = strpos($s, '*/', $i + 2); $i = $j === false ? $n : $j + 2; $o .= ' '; continue; }
        $o .= $c; $i++;
    }
    return $o;
}
function f360_pg_posa_textos(string $s, array $txt): string { return preg_replace_callback('/\x01(\d+)\x01/', fn($m) => $txt[(int)$m[1]], $s); }

/** Troba les crides NOM( ... ) i les canvia (de l'última a la primera, així les de dins es fan abans). $f rep els arguments. */
function f360_pg_funcio(string $s, string $nom, callable $f): string {
    $guard = 0;
    while ($guard++ < 500 && preg_match_all('/(?<![\w."\x02])(?:' . $nom . ')\s*\(/i', $s, $mm, PREG_OFFSET_CAPTURE)) {
        $m = end($mm[0]); $ini = $m[1]; $obre = $ini + strlen($m[0]) - 1; $niv = 0; $fi = -1; $args = []; $ult = $obre + 1;
        for ($k = $obre, $n = strlen($s); $k < $n; $k++) {
            $c = $s[$k];
            if ($c === '(') $niv++;
            elseif ($c === ')') { $niv--; if ($niv === 0) { $fi = $k; break; } }
            elseif ($c === ',' && $niv === 1) { $args[] = substr($s, $ult, $k - $ult); $ult = $k + 1; }
        }
        if ($fi < 0) break;
        $args[] = substr($s, $ult, $fi - $ult);
        $nou = $f(array_map('trim', $args), substr($s, $obre + 1, $fi - $obre - 1));
        if ($nou === null) break;
        $s = substr($s, 0, $ini) . "\x02" . $nou . "\x03" . substr($s, $fi + 1);   // \x02 \x03: ja fet, que no es torni a trobar
    }
    return $s;
}

/** Expressions i consultes normals. */
function f360_pg_expr(string $s): string {
    // 11/12/2026: variables de MySQL. @tienda / @any → les de la connexió (SET fleca.tienda); @@max_allowed_packet → 16 MB
    $s = preg_replace('/@@(GLOBAL\.|SESSION\.)?max_allowed_packet\b/i', '16777216', $s);
    $s = preg_replace('/@@[\w.]+/', 'NULL', $s);
    $s = preg_replace('/(?<![\w@])@tienda\b/i', 'tienda_actual()', $s);
    $s = preg_replace('/(?<![\w@])@any\b/i', 'any_actual()', $s);
    $s = preg_replace_callback('/(?<![\w@])@(\w+)/', fn($m) => "NULLIF(current_setting('fleca." . strtolower($m[1]) . "', true), '')", $s);
    // mida de les taules (information_schema.tables de MySQL): data_length, index_length, data_free, table_rows
    if (stripos($s, 'information_schema.tables') !== false) $s = preg_replace_callback('/(?<![\w."])(data_length|index_length|data_free|table_rows)\b/i', fn($m) => match (strtolower($m[1])) {
        'data_length' => "COALESCE(pg_total_relation_size(to_regclass(quote_ident(table_schema) || '.' || quote_ident(table_name))), 0)",
        'table_rows' => '(SELECT GREATEST(pc.reltuples, 0)::bigint FROM pg_class pc JOIN pg_namespace pn ON pn.oid = pc.relnamespace WHERE pn.nspname = table_schema AND pc.relname = table_name)',
        default => '0' }, $s);
    $s = preg_replace('/\bIFNULL\s*\(/i', 'COALESCE(', $s);
    // 11/12/2026: CHAR(10) / CHAR(13,10) com a FUNCIÓ (salt de línia) → (chr(13) || chr(10)). Només just després de «(» o «,»:
    // el tipus de columna (x CHAR(1)) va després d'un nom i el CAST (AS CHAR(n)) després d'AS, i no es toquen
    $s = preg_replace_callback('/([(,]\s*)CHAR\s*\(\s*(\d+(?:\s*,\s*\d+)*)\s*\)/i',
        fn($m) => $m[1] . '(' . implode(' || ', array_map(fn($n) => 'chr(' . (int)$n . ')', explode(',', $m[2]))) . ')', $s);
    $s = preg_replace('/\bCURDATE\s*\(\s*\)/i', 'CURRENT_DATE', $s);
    $s = preg_replace('/\b(CURTIME|CURRENT_TIME)\s*\(\s*\)/i', 'LOCALTIME(0)', $s);
    $s = preg_replace('/\b(NOW|SYSDATE|CURRENT_TIMESTAMP|LOCALTIMESTAMP)\s*\(\s*\)/i', 'LOCALTIMESTAMP(0)', $s);
    $s = preg_replace('/\bUTC_TIMESTAMP\s*\(\s*\)/i', "(now() AT TIME ZONE 'UTC')::timestamp(0)", $s);
    $s = preg_replace('/\b(DATABASE|SCHEMA)\s*\(\s*\)/i', 'current_schema()', $s);
    $s = preg_replace('/\bLAST_INSERT_ID\s*\(\s*\)/i', 'lastval()', $s);
    $s = preg_replace('/\bRAND\s*\(\s*\)/i', 'random()', $s);
    $s = preg_replace('/\bUUID\s*\(\s*\)/i', 'gen_random_uuid()::text', $s);
    $s = preg_replace('/\s+FROM\s+DUAL\b/i', '', $s);
    $s = preg_replace('/\bLOCK\s+IN\s+SHARE\s+MODE\b/i', 'FOR SHARE', $s);
    $s = preg_replace('/\bSQL_CALC_FOUND_ROWS\b|\bHIGH_PRIORITY\b|\bSTRAIGHT_JOIN\b|\bSQL_NO_CACHE\b/i', '', $s);
    $s = str_replace('<=>', ' IS NOT DISTINCT FROM ', $s);
    $s = preg_replace('/\bNOT\s+(REGEXP|RLIKE)\b/i', '!~*', $s);
    $s = preg_replace('/\b(REGEXP|RLIKE)\b/i', '~*', $s);
    $s = preg_replace('/(?<![\w"])LIKE\b/i', 'ILIKE', $s);
    $s = preg_replace('/\bBINARY\s+(?=[\w"\x01(])/i', '', $s);
    // INTERVAL 7 DAY → (7) * INTERVAL '1 day'
    $s = preg_replace_callback('/\bINTERVAL\s+(\?|[-+]?\d+(?:\.\d+)?|\x01\d+\x01|[\w."]+|\((?:[^()]|\([^()]*\))*\))\s+(MICROSECOND|SECOND|MINUTE|HOUR|DAY|WEEK|MONTH|QUARTER|YEAR)S?\b/i',
        fn($m) => '((' . $m[1] . ') * INTERVAL \'1 ' . strtolower($m[2]) . '\')', $s);
    // ? + INTERVAL / '2026-01-01' - INTERVAL: PostgreSQL no sap que el text és una data i el pren per un interval
    $s = preg_replace('/(?<![\w."])(\?|\x01\d+\x01)(\s*[-+]\s*\(\((?:[^()]|\([^()]*\))*\) \* INTERVAL )/', '($1)::timestamp$2', $s);
    $dt = fn($x) => preg_match('/^(\?|\x01\d+\x01)$/', trim($x)) ? '(' . trim($x) . ')::timestamp' : $x;
    $s = f360_pg_funcio($s, 'DATE_ADD|ADDDATE', fn($a) => count($a) === 2 ? '(' . $dt($a[0]) . ' + ' . (preg_match('/INTERVAL/i', $a[1]) ? $a[1] : '((' . $a[1] . ') * INTERVAL \'1 day\')') . ')' : null);
    $s = f360_pg_funcio($s, 'DATE_SUB|SUBDATE', fn($a) => count($a) === 2 ? '(' . $dt($a[0]) . ' - ' . (preg_match('/INTERVAL/i', $a[1]) ? $a[1] : '((' . $a[1] . ') * INTERVAL \'1 day\')') . ')' : null);
    $s = f360_pg_funcio($s, 'IF', fn($a) => count($a) === 3 ? '(CASE WHEN ' . $a[0] . ' THEN ' . $a[1] . ' ELSE ' . $a[2] . ' END)' : null);
    $s = f360_pg_funcio($s, 'ISNULL', fn($a) => count($a) === 1 ? '(' . $a[0] . ' IS NULL)' : null);
    $s = f360_pg_funcio($s, 'ROUND', fn($a) => count($a) === 2 ? 'round((' . $a[0] . ')::numeric, ' . $a[1] . ')' : (count($a) === 1 ? 'round((' . $a[0] . ')::numeric)' : null));
    $s = f360_pg_funcio($s, 'TRUNCATE', fn($a) => count($a) === 2 ? 'trunc((' . $a[0] . ')::numeric, ' . $a[1] . ')' : null);
    $s = f360_pg_funcio($s, 'LOCATE', fn($a) => count($a) === 2 ? 'strpos(' . $a[1] . ', ' . $a[0] . ')' : null);
    $s = f360_pg_funcio($s, 'INSTR', fn($a) => count($a) === 2 ? 'strpos(' . $a[0] . ', ' . $a[1] . ')' : null);
    $s = f360_pg_funcio($s, 'MID', fn($a) => 'substring(' . implode(', ', $a) . ')');
    $s = f360_pg_funcio($s, 'SPACE', fn($a) => "repeat(' ', " . $a[0] . ')');
    $s = f360_pg_funcio($s, 'TIMESTAMPDIFF', fn($a) => count($a) === 3 ? f360_pg_tsdiff($a) : null);
    $s = f360_pg_funcio($s, 'CAST', fn($a, $tot) => f360_pg_cast($tot));
    $s = f360_pg_funcio($s, 'CONVERT', fn($a, $tot) => preg_match('/^(.*)\s+USING\s+\w+$/is', $tot, $m) ? $m[1] : (count($a) === 2 ? f360_pg_cast($a[0] . ' AS ' . $a[1]) : null));
    $s = f360_pg_funcio($s, 'GROUP_CONCAT', fn($a, $tot) => f360_pg_group_concat($tot));
    // LIMIT a, b → LIMIT b OFFSET a
    $s = preg_replace('/\bLIMIT\s+(\?|\d+)\s*,\s*(\?|\d+)/i', 'LIMIT $2 OFFSET $1', $s);
    // FIND_IN_SET(...) tot sol és una condició (MySQL pren el número com a cert/fals; PostgreSQL vol un booleà)
    $s = preg_replace('/(?<![\w."])FIND_IN_SET\s*\(([^()]*)\)(?!\s*(?:[=<>!+*\/-]|IS\b|BETWEEN\b|IN\b))/i', '(find_in_set($1) > 0)', $s);
    $s = f360_pg_for_update($s);
    return str_replace(["\x02", "\x03"], ['', ''], $s);
}
/** FOR UPDATE: PostgreSQL no el vol amb COUNT/SUM/GROUP BY (es treu: MySQL tampoc bloquejava res de més) ni a la banda buida d'un LEFT JOIN (només la primera taula). */
function f360_pg_for_update(string $s): string {
    if (!preg_match('/\s+FOR\s+UPDATE\s*;?\s*$/i', $s, $m)) return $s;
    $base = substr($s, 0, -strlen($m[0]));
    if (preg_match('/\b(COUNT|SUM|MAX|MIN|AVG|string_agg)\s*\(|\bGROUP\s+BY\b|\bDISTINCT\b/i', $base)) return $base;
    if (preg_match('/\bLEFT\s+(OUTER\s+)?JOIN\b/i', $base) && preg_match('/\bFROM\s+("?[\w.]+"?)(?:\s+(?:AS\s+)?(?!(?:LEFT|RIGHT|INNER|JOIN|WHERE|ORDER|GROUP|LIMIT|CROSS|NATURAL)\b)("?\w+"?))?/i', $base, $f)) {
        $q = !empty($f[2]) ? $f[2] : preg_replace('/^.*\./', '', $f[1]);
        return $base . ' FOR UPDATE OF ' . $q;
    }
    return $s;
}
function f360_pg_cast(string $tot): ?string {
    if (!preg_match('/^(.*)\s+AS\s+(.+)$/is', $tot, $m)) return null;
    $x = $m[1]; $tp = strtoupper(trim($m[2]));
    if (preg_match('/^(UNSIGNED|SIGNED)(\s+INT(EGER)?)?$/', $tp)) return 'f360_int(' . $x . ')';
    if (preg_match('/^(N?CHAR|VARCHAR)(\s*\(\d+\))?/', $tp)) return '(' . $x . ')::text';
    if ($tp === 'DATETIME') return '(' . $x . ')::timestamp';
    if ($tp === 'BINARY' || str_starts_with($tp, 'BINARY(')) return $x;
    if (str_starts_with($tp, 'DECIMAL')) return 'CAST(' . $x . ' AS ' . str_replace('DECIMAL', 'numeric', $tp) . ')';
    if ($tp === 'DOUBLE') return 'CAST(' . $x . ' AS double precision)';
    return 'CAST(' . $x . ' AS ' . $m[2] . ')';
}
function f360_pg_tsdiff(array $a): string {
    $u = strtoupper($a[0]); $d = '(' . $a[2] . ')::timestamp - (' . $a[1] . ')::timestamp';
    return match ($u) {
        'SECOND' => 'trunc(extract(epoch FROM ' . $d . '))::bigint', 'MINUTE' => 'trunc(extract(epoch FROM ' . $d . ') / 60)::bigint',
        'HOUR' => 'trunc(extract(epoch FROM ' . $d . ') / 3600)::bigint', 'DAY' => 'trunc(extract(epoch FROM ' . $d . ') / 86400)::bigint',
        'MONTH' => '((extract(year FROM age((' . $a[2] . ')::timestamp, (' . $a[1] . ')::timestamp)) * 12 + extract(month FROM age((' . $a[2] . ')::timestamp, (' . $a[1] . ')::timestamp)))::bigint)',
        'YEAR' => 'extract(year FROM age((' . $a[2] . ')::timestamp, (' . $a[1] . ')::timestamp))::bigint',
        default => 'trunc(extract(epoch FROM ' . $d . '))::bigint',
    };
}
function f360_pg_group_concat(string $tot): string {
    $sep = "','"; $ord = '';
    if (preg_match('/\s+SEPARATOR\s+(\x01\d+\x01)\s*$/i', $tot, $m)) { $sep = $m[1]; $tot = substr($tot, 0, -strlen($m[0])); }
    if (preg_match('/\s+ORDER\s+BY\s+(.+)$/is', $tot, $m)) { $ord = ' ORDER BY ' . $m[1]; $tot = substr($tot, 0, -strlen($m[0])); }
    $dist = ''; if (preg_match('/^\s*DISTINCT\s+(.*)$/is', $tot, $m)) { $dist = 'DISTINCT '; $tot = $m[1]; if ($ord !== '') $ord = ''; }   // amb DISTINCT, PostgreSQL vol el mateix ORDER BY: es treu
    return 'string_agg(' . $dist . '(' . trim($tot) . ')::text, ' . $sep . $ord . ')';
}

/** INSERT IGNORE / REPLACE / ON DUPLICATE KEY UPDATE. */
function f360_pg_insert(string $s, ?F360Pdo $pdo): string {
    $ignora = (bool)preg_match('/^INSERT\s+IGNORE\b/i', $s); $repl = (bool)preg_match('/^REPLACE\b/i', $s);
    $s = preg_replace('/^(INSERT\s+IGNORE|REPLACE)(\s+INTO)?\b/i', 'INSERT INTO', $s);
    if (!preg_match('/^INSERT\s+INTO\s+([\w."]+)/i', $s, $m)) return f360_pg_expr($s);
    $taula = $m[1];
    $dup = null;
    if (preg_match('/\s+ON\s+DUPLICATE\s+KEY\s+UPDATE\s+(.+)$/is', $s, $d)) { $dup = $d[1]; $s = substr($s, 0, -strlen($d[0])); }
    $s = f360_pg_expr($s);
    if ($ignora) return $s . ' ON CONFLICT DO NOTHING';
    if (!$repl && $dup === null) return $s;
    if (!$pdo) return $s . ' ON CONFLICT DO NOTHING';
    $clau = $pdo->f360_clau($taula); if (!$clau) return $s;
    $q = fn($c) => '"' . $c . '"';
    if ($repl) {   // REPLACE: totes les columnes de la llista menys la clau
        $cols = preg_match('/^INSERT\s+INTO\s+[\w."]+\s*\(([^)]*)\)/i', $s, $c) ? array_map(fn($x) => strtolower(trim($x, " \"")), explode(',', $c[1])) : $pdo->f360_columnes($taula);
        $set = array_map(fn($c) => $q($c) . ' = EXCLUDED.' . $q($c), array_diff($cols, $clau));
        return $s . ' ON CONFLICT (' . implode(', ', array_map($q, $clau)) . ') ' . ($set ? 'DO UPDATE SET ' . implode(', ', $set) : 'DO NOTHING');
    }
    // ON DUPLICATE KEY UPDATE a = VALUES(a), n = n + 1 → la taula es diu f360_t i les columnes de la dreta hi van davant
    $dup = f360_pg_expr($dup);
    $cols = $pdo->f360_columnes($taula);
    $dup = preg_replace('/\bVALUES\s*\(\s*"?(\w+)"?\s*\)/i', 'EXCLUDED."$1"', $dup);
    $parts = f360_pg_parteix($dup); $set = [];
    foreach ($parts as $p) {
        if (!preg_match('/^\s*"?(\w+)"?\s*=\s*(.+)$/s', $p, $x)) { $set[] = $p; continue; }
        $dreta = preg_replace_callback('/(?<![\w."\x01])"?(\w+)"?(?![\w"(\x01])/', fn($y) => in_array(strtolower($y[1]), $cols, true) ? 'f360_t."' . strtolower($y[1]) . '"' : $y[0], $x[2]);
        $set[] = '"' . strtolower($x[1]) . '" = ' . $dreta;
    }
    $s = preg_replace('/^INSERT\s+INTO\s+([\w."]+)/i', 'INSERT INTO $1 AS f360_t', $s, 1);
    return $s . ' ON CONFLICT (' . implode(', ', array_map($q, $clau)) . ') DO UPDATE SET ' . implode(', ', $set);
}
/** UPDATE / DELETE que PostgreSQL no té (11/12/2026):
 *  UPDATE t a JOIN t2 x ON cond SET a.c = ... WHERE w → UPDATE t a SET c = ... FROM t2 x WHERE cond AND w (només amb un JOIN; els ? de l'ON passen després dels del SET:
 *  per això no es fa si l'ON en porta)
 *  UPDATE t SET ... WHERE w LIMIT n / DELETE FROM t WHERE w LIMIT n → ... WHERE ctid IN (SELECT ctid FROM t WHERE w LIMIT n) */
function f360_pg_update(string $s): string {
    $s = rtrim($s, " \t\r\n;");
    if (preg_match('/^UPDATE\s+([\w."]+)(?:\s+(?:AS\s+)?(?!JOIN\b|INNER\b|LEFT\b|SET\b)("?\w+"?))?\s+(?:INNER\s+)?JOIN\s+([\w."]+)(?:\s+(?:AS\s+)?(?!ON\b)("?\w+"?))?\s+ON\s+(.+?)\s+SET\s+(.+?)(?:\s+WHERE\s+(.+))?$/is', $s, $m)
        && !preg_match('/\bJOIN\b/i', $m[5]) && strpos($m[5], '?') === false) {
        $al = $m[2] !== '' ? $m[2] : preg_replace('/^.*\./', '', $m[1]);
        $sets = array_map(fn($p) => preg_replace('/^\s*' . preg_quote(trim($al, '"'), '/') . '\s*\.\s*/i', '', $p), f360_pg_parteix($m[6]));
        return 'UPDATE ' . $m[1] . ($m[2] !== '' ? ' ' . $m[2] : '') . ' SET ' . implode(', ', $sets) . ' FROM ' . $m[3] . (($m[4] ?? '') !== '' ? ' ' . $m[4] : '')
            . ' WHERE (' . $m[5] . ')' . (!empty($m[7]) ? ' AND (' . $m[7] . ')' : '');
    }
    if (preg_match('/^DELETE\s+FROM\s+([\w."]+)(\s+WHERE\s+.+?)?(\s+ORDER\s+BY\s+.+?)?\s+LIMIT\s+(\d+|\?)$/is', $s, $m))
        return 'DELETE FROM ' . $m[1] . ' WHERE ctid IN (SELECT ctid FROM ' . $m[1] . ($m[2] ?? '') . ($m[3] ?? '') . ' LIMIT ' . $m[4] . ')';
    if (preg_match('/^UPDATE\s+([\w."]+)\s+SET\s+(.+?)(\s+WHERE\s+(?:(?!\bSELECT\b).)+?)?(\s+ORDER\s+BY\s+.+?)?\s+LIMIT\s+(\d+|\?)$/is', $s, $m))
        return 'UPDATE ' . $m[1] . ' SET ' . $m[2] . ' WHERE ctid IN (SELECT ctid FROM ' . $m[1] . ($m[3] ?? '') . ($m[4] ?? '') . ' LIMIT ' . $m[5] . ')';
    return $s;
}
/** Un tipus escrit com el torna format_type() de PostgreSQL, per comparar-los. */
function f360_pg_tipus_norm(string $t): string {
    $t = strtolower(preg_replace('/\s+/', ' ', trim($t))); $t = preg_replace('/\s*\(\s*(\d+)\s*(?:,\s*(\d+)\s*)?\)/', '($1,$2)', $t); $t = str_replace(',)', ')', $t);
    $t = preg_replace(['/^varchar\b/', '/^char\b/', '/^int\b/', '/^decimal\b/', '/^timestamp$/', '/^time$/', '/^bool(ean)?$/'],
                      ['character varying', 'character', 'integer', 'numeric', 'timestamp without time zone', 'time without time zone', 'smallint'], $t);
    return $t;
}
/** Parteix per les comes que no són dins de parèntesis. */
function f360_pg_parteix(string $s): array {
    $o = []; $niv = 0; $ult = 0;
    for ($i = 0, $n = strlen($s); $i < $n; $i++) { $c = $s[$i]; if ($c === '(') $niv++; elseif ($c === ')') $niv--; elseif ($c === ',' && $niv === 0) { $o[] = substr($s, $ult, $i - $ult); $ult = $i + 1; } }
    $o[] = substr($s, $ult); return array_values(array_filter(array_map('trim', $o), 'strlen'));
}

/** Nom d'índex: a PostgreSQL són de l'esquema, no de la taula; es posa la taula davant (com fa bd/mysql_a_pg.py). */
function f360_pg_index(string $taula, string $nom, bool $ambEsq = false): string {
    [$esq, $t] = f360_pg_nom($taula); $n = strtolower(trim($nom, '"'));
    return ($ambEsq && $esq ? '"' . $esq . '".' : '') . '"' . substr($t . '_' . $n, 0, 63) . '"';
}
function f360_pg_cols_index(string $s): string { return preg_replace('/("?\w+"?)\s*\(\d+\)/', '$1', $s); }

/** Una definició de columna de MySQL → PostgreSQL. */
function f360_pg_coldef(string $d): string {
    foreach (F360_TIPUS as $re => $r) $d = preg_replace($re, $r, $d);
    $d = preg_replace(['/\s+UNSIGNED\b/i', '/\s+ZEROFILL\b/i', '/\s+CHARACTER\s+SET\s+\w+/i', '/\s+COLLATE\s+\w+/i', '/\s+COMMENT\s+\x01\d+\x01/i', '/\s+ON\s+UPDATE\s+(CURRENT_TIMESTAMP|NOW)(\s*\(\s*\))?/i',
        '/\s+AFTER\s+"?\w+"?/i', '/\s+FIRST\b/i'], '', $d);
    $d = preg_replace('/\s+AUTO_INCREMENT\b/i', ' GENERATED BY DEFAULT AS IDENTITY', $d);
    $d = preg_replace('/\bDEFAULT\s+(CURRENT_TIMESTAMP|NOW)(\s*\(\s*\))?/i', 'DEFAULT LOCALTIMESTAMP(0)', $d);
    return $d;
}

/** CREATE TABLE: tipus, i les KEY / INDEX de dins passen a CREATE INDEX a part. */
function f360_pg_create(string $s): array {
    if (preg_match('/^CREATE\s+(TEMPORARY\s+)?TABLE\s+(IF\s+NOT\s+EXISTS\s+)?([\w."]+)\s+(LIKE|AS|SELECT)\b(.*)$/is', $s, $m)) {
        if (strtoupper($m[4]) === 'LIKE') return ['CREATE ' . $m[1] . 'TABLE ' . $m[2] . $m[3] . ' (LIKE ' . trim($m[5]) . ' INCLUDING ALL)'];
        return [f360_pg_expr($s)];
    }
    if (!preg_match('/^CREATE\s+(TEMPORARY\s+)?TABLE\s+(IF\s+NOT\s+EXISTS\s+)?([\w."]+)\s*\((.*)\)([^()]*)$/is', $s, $m)) return [f360_pg_expr($s)];
    $taula = $m[3]; $cols = []; $idx = [];
    foreach (f360_pg_parteix($m[4]) as $p) {
        if (preg_match('/^(UNIQUE\s+)?(KEY|INDEX)\s+("?\w+"?)?\s*(\(.*\))$/is', $p, $k) || preg_match('/^(FULLTEXT|SPATIAL)\s+(KEY|INDEX)?\s*("?\w+"?)?\s*(\(.*\))$/is', $p, $k)) {
            $uni = stripos($k[1] ?? '', 'UNIQUE') !== false;
            $nom = $k[3] !== '' ? $k[3] : implode('_', array_map(fn($x) => trim($x, ' "'), explode(',', trim($k[4], '()'))));
            $idx[] = 'CREATE ' . ($uni ? 'UNIQUE ' : '') . 'INDEX IF NOT EXISTS ' . f360_pg_index($taula, $nom) . ' ON ' . $taula . ' ' . f360_pg_cols_index($k[4]); continue;
        }
        if (preg_match('/^UNIQUE\s+(KEY|INDEX)?\s*("?\w+"?)?\s*(\(.*\))$/is', $p, $k)) { $cols[] = 'UNIQUE ' . f360_pg_cols_index($k[3]); continue; }
        if (preg_match('/^CONSTRAINT\s+("?\w+"?)\s+(.*)$/is', $p, $k)) { $cols[] = 'CONSTRAINT ' . $k[1] . ' ' . f360_pg_expr($k[2]); continue; }
        if (preg_match('/^PRIMARY\s+KEY/i', $p)) { $cols[] = f360_pg_cols_index($p); continue; }
        $cols[] = f360_pg_coldef($p);
    }
    return array_merge(['CREATE ' . $m[1] . 'TABLE ' . $m[2] . $taula . ' (' . implode(', ', $cols) . ')'], $idx);
}

/** ALTER TABLE t ADD COLUMN ..., MODIFY ..., ADD INDEX ... → PostgreSQL (els índexs, a part). */
function f360_pg_alter(string $s, ?F360Pdo $pdo = null): array {
    if (!preg_match('/^ALTER\s+TABLE\s+([\w."]+)\s+(.*)$/is', $s, $m)) return [f360_pg_expr($s)];
    $taula = $m[1]; $acc = []; $idx = []; $abans = [];
    foreach (f360_pg_parteix($m[2]) as $p) {
        if (preg_match('/^ADD\s+(UNIQUE\s+)?(KEY|INDEX)\s+(IF\s+NOT\s+EXISTS\s+)?("?\w+"?)\s*(\(.*\))$/is', $p, $k) || preg_match('/^ADD\s+(UNIQUE)\s+()()("?\w+"?)\s*(\(.*\))$/is', $p, $k)) {
            $idx[] = 'CREATE ' . ($k[1] ? 'UNIQUE ' : '') . 'INDEX IF NOT EXISTS ' . f360_pg_index($taula, $k[4]) . ' ON ' . $taula . ' ' . f360_pg_cols_index($k[5]); continue;
        }
        if (preg_match('/^DROP\s+(INDEX|KEY)\s+(IF\s+EXISTS\s+)?("?\w+"?)$/is', $p, $k)) { $idx[] = 'DROP INDEX IF EXISTS ' . f360_pg_index($taula, $k[3], true); continue; }
        if (preg_match('/^DROP\s+PRIMARY\s+KEY$/is', $p)) { [, $t] = f360_pg_nom($taula); $acc[] = 'DROP CONSTRAINT IF EXISTS "' . $t . '_pkey"'; continue; }
        if (preg_match('/^ADD\s+PRIMARY\s+KEY/i', $p)) { $acc[] = f360_pg_cols_index($p); continue; }
        if (preg_match('/^(MODIFY|CHANGE)\s+(COLUMN\s+)?("?\w+"?)\s+(("?\w+"?)\s+)?(.*)$/is', $p, $k)) {
            $vell = $k[3]; $nou = $vell; $def = $k[6];
            if (strtoupper($k[1]) === 'CHANGE') { $nou = $k[5] ?? $vell; if (($k[5] ?? '') === '') { $nou = $vell; } }
            if (strtoupper($k[1]) === 'CHANGE' && strtolower(trim($nou, '"')) !== strtolower(trim($vell, '"'))) $abans[] = 'ALTER TABLE ' . $taula . ' RENAME COLUMN ' . $vell . ' TO ' . $nou;
            if (strtoupper($k[1]) === 'MODIFY' && ($k[5] ?? '') !== '') $def = $k[5] . ' ' . $def;   // MODIFY c TIPUS: el tipus havia quedat com a «nom nou»
            $def = f360_pg_coldef($def);
            if (!preg_match('/^([\w ]+(\(\d+(\s*,\s*\d+)?\))?)(.*)$/s', trim($def), $t)) { $acc[] = 'ALTER COLUMN ' . $nou . ' TYPE ' . $def; continue; }
            $tipus = trim($t[1]); $resta = $t[4];
            $tipus = preg_replace('/\s+(NOT|NULL|DEFAULT|GENERATED|PRIMARY|UNIQUE)\b.*$/i', '', $tipus);
            $resta = substr(trim($def), strlen($tipus));
            // si ja és d'aquest tipus no es toca (11/12/2026: PostgreSQL no deixa canviar-lo si una vista de les botigues fa servir la columna)
            $ara = $pdo ? $pdo->f360_tipus($taula, trim($nou, '"')) : null;
            $enters = ['smallint', 'integer', 'bigint'];   // entre enters tampoc: les vistes de les botigues (gir001_tpv) no ho deixarien fer i el número hi cap igual
            if ($ara === null || ($ara !== f360_pg_tipus_norm($tipus) && !(in_array($ara, $enters, true) && in_array(f360_pg_tipus_norm($tipus), $enters, true)))) $acc[] = 'ALTER COLUMN ' . $nou . ' TYPE ' . $tipus . ' USING ' . $nou . '::' . $tipus;
            $acc[] = preg_match('/\bNOT\s+NULL\b/i', $resta) ? 'ALTER COLUMN ' . $nou . ' SET NOT NULL' : 'ALTER COLUMN ' . $nou . ' DROP NOT NULL';
            if (preg_match('/\bDEFAULT\s+(\x01\d+\x01|[-\w.()]+)/i', $resta, $x)) $acc[] = 'ALTER COLUMN ' . $nou . ' SET DEFAULT ' . $x[1];
            continue;
        }
        if (preg_match('/^ADD\s+(COLUMN\s+)?(IF\s+NOT\s+EXISTS\s+)?(.*)$/is', $p, $k) && !preg_match('/^(CONSTRAINT|FOREIGN|CHECK)\b/i', $k[3])) {
            $acc[] = 'ADD COLUMN IF NOT EXISTS ' . f360_pg_coldef($k[3]); continue;   // a PostgreSQL, sempre «si no hi és»
        }
        if (preg_match('/^DROP\s+(COLUMN\s+)?(IF\s+EXISTS\s+)?("?\w+"?)$/is', $p, $k)) { $acc[] = 'DROP COLUMN IF EXISTS ' . $k[3]; continue; }
        if (preg_match('/^(ENGINE|DEFAULT\s+CHARSET|CHARSET|CONVERT\s+TO|COLLATE|AUTO_INCREMENT)\b/i', $p)) continue;
        $acc[] = f360_pg_expr($p);
    }
    $o = $abans; if ($acc) $o[] = 'ALTER TABLE ' . $taula . ' ' . implode(', ', $acc);
    $o = array_merge($o, $idx);
    return $o ?: ['SELECT 1'];
}

/** SHOW COLUMNS / TABLES / KEYS / CREATE TABLE, amb els mateixos noms de columna que torna MySQL. */
function f360_pg_show(string $s, array $txt): string {
    if (preg_match('/^SHOW\s+(FULL\s+)?(COLUMNS|FIELDS)\s+(FROM|IN)\s+([\w."]+)(\s+(FROM|IN)\s+([\w"]+))?(\s+LIKE\s+(\x01\d+\x01))?/i', $s, $m)) {
        [$esq, $t] = f360_pg_nom($m[4]); if (!empty($m[7])) $esq = strtolower(trim($m[7], '"'));
        // 11/12/2026 (importació de FACWIN): el tipus i l'Extra com els diu MySQL (decimal, datetime, varchar(n), auto_increment)
        $tip = "CASE data_type WHEN 'numeric' THEN 'decimal(' || COALESCE(numeric_precision, 18) || ',' || COALESCE(numeric_scale, 0) || ')' WHEN 'real' THEN 'float' WHEN 'double precision' THEN 'double'"
             . " WHEN 'timestamp without time zone' THEN 'datetime' WHEN 'timestamp with time zone' THEN 'datetime' WHEN 'time without time zone' THEN 'time' WHEN 'integer' THEN 'int'"
             . " WHEN 'character varying' THEN 'varchar(' || COALESCE(character_maximum_length, 255) || ')' WHEN 'character' THEN 'char(' || COALESCE(character_maximum_length, 1) || ')' WHEN 'bytea' THEN 'blob' ELSE data_type END";
        // 11/12/2026: com MySQL, error 1146 si la taula no hi és (abans tornava cap columna i l'importació de FACWIN la prenia per buida).
        // El CAST a regclass va a la fila «z», que es llegeix primer (el LATERAL en depèn), així sempre s'avalua.
        $rel = "quote_ident(" . ($esq ? "'" . $esq . "'" : 'current_schema()') . ") || '.' || quote_ident('" . $t . "')";
        return "SELECT x.\"Field\", x.\"Type\", x.\"Null\", x.\"Key\", x.\"Default\", x.\"Extra\" FROM (SELECT CAST($rel AS regclass) AS rc) z CROSS JOIN LATERAL ("
            . "SELECT column_name AS \"Field\", $tip AS \"Type\", CASE WHEN is_nullable = 'YES' THEN 'YES' ELSE 'NO' END AS \"Null\", '' AS \"Key\", column_default AS \"Default\","
            . " CASE WHEN COALESCE(column_default, '') LIKE 'nextval(%' OR is_identity = 'YES' THEN 'auto_increment' ELSE '' END AS \"Extra\", ordinal_position AS o"
            . " FROM information_schema.columns WHERE z.rc IS NOT NULL AND table_name = '" . $t . "' AND table_schema = " . ($esq ? "'" . $esq . "'" : 'current_schema()')
            . (!empty($m[9]) ? ' AND column_name ILIKE ' . $m[9] : '') . ') x ORDER BY x.o';
    }
    if (preg_match('/^SHOW\s+(FULL\s+)?TABLES(\s+(FROM|IN)\s+([\w"]+))?(\s+LIKE\s+(\x01\d+\x01))?/i', $s, $m)) {
        $esq = !empty($m[4]) ? "'" . strtolower(trim($m[4], '"')) . "'" : 'current_schema()';
        return 'SELECT table_name AS "Tables_in" FROM information_schema.tables WHERE table_schema = ' . $esq . (!empty($m[6]) ? ' AND table_name ILIKE ' . $m[6] : '') . ' ORDER BY table_name';
    }
    if (preg_match('/^SHOW\s+(KEYS|INDEX|INDEXES)\s+(FROM|IN)\s+([\w."]+)(\s+WHERE\s+(.*))?$/is', $s, $m)) {
        [$esq, $t] = f360_pg_nom($m[3]);
        $q = "SELECT * FROM (SELECT c.relname AS \"Table\", CASE WHEN i.indisunique THEN 0 ELSE 1 END AS \"Non_unique\", CASE WHEN i.indisprimary THEN 'PRIMARY' ELSE substr(ic.relname, length(c.relname) + 2) END AS \"Key_name\","
            . " k.o AS \"Seq_in_index\", a.attname AS \"Column_name\" FROM pg_index i JOIN pg_class c ON c.oid = i.indrelid JOIN pg_class ic ON ic.oid = i.indexrelid JOIN pg_namespace n ON n.oid = c.relnamespace"
            . " CROSS JOIN LATERAL unnest(i.indkey) WITH ORDINALITY k(att, o) JOIN pg_attribute a ON a.attrelid = c.oid AND a.attnum = k.att"
            . " WHERE c.relname = '" . $t . "' AND n.nspname = " . ($esq ? "'" . $esq . "'" : 'current_schema()') . ') x';
        // 11/12/2026: les columnes de MySQL (Key_name, Column_name...) amb majúscules: sense cometes PostgreSQL les passa a minúscules (error 1054)
        $w = !empty($m[5]) ? preg_replace('/(?<!["\w])(Table|Non_unique|Key_name|Seq_in_index|Column_name)(?!["\w])/i', '"$1"', f360_pg_expr($m[5])) : '';
        $w = preg_replace_callback('/"(table|non_unique|key_name|seq_in_index|column_name)"/i', fn($x) => '"' . ['table' => 'Table', 'non_unique' => 'Non_unique', 'key_name' => 'Key_name', 'seq_in_index' => 'Seq_in_index', 'column_name' => 'Column_name'][strtolower($x[1])] . '"', $w);
        return $q . ($w !== '' ? ' WHERE ' . $w : '') . ' ORDER BY "Key_name", "Seq_in_index"';
    }
    if (preg_match('/^SHOW\s+CREATE\s+TABLE\s+([\w."]+)/i', $s, $m)) {
        [$esq, $t] = f360_pg_nom($m[1]);
        return "SELECT '" . $t . "' AS \"Table\", 'CREATE TABLE " . $t . " (' || string_agg(column_name || ' ' || data_type, ', ' ORDER BY ordinal_position) || ')' AS \"Create Table\" FROM information_schema.columns WHERE table_name = '" . $t . "' AND table_schema = " . ($esq ? "'" . $esq . "'" : 'current_schema()');
    }
    if (preg_match('/^SHOW\s+DATABASES/i', $s)) return 'SELECT schema_name AS "Database" FROM information_schema.schemata ORDER BY 1';
    return 'SELECT 1 WHERE false';
}
