<?php
// Utilitats › Actualitzar dades de FACWIN (2.68, 25/11/2026, l'usuari: «una pantalla en Oficina en Utilidades, actualizar datos de facwin:
// ver los archivos y colocar lo que falta, desde una fecha concreta, y lo que esté repetido que no entre»).
//   1. Es pugen els paquets .MMM de FACWIN («Enviar datos»: FAC<empresa>-....<any>.MMM; són a Google Drive › Fleca360drive).
//   2. Mirar: per cada taula del paquet, quantes files hi ha, quantes són des de la data i quantes falten a la base.
//   3. Acceptar: entren només les que falten (per la clau de cada taula). Res del que ja hi és es toca ni es canvia.
// Paquets de l'empresa (FAC<n>) i de cada botiga (FAC<n>-TPV<m>: tiquets, Z, encàrrecs... de la botiga m, a les taules amb columna `tienda`).
// Si el paquet és d'una altra empresa, ho diu i pregunta si es continua (2.112).
// Les taules de documents (les que van per any: albarans, factures, diari...) es filtren per la data; els fitxers (clients, articles...) no.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/facwin_mmm.php';
const FW_SALTA = ['empresa', 'terminal', 'aviso', 'avisog', 'avisot'];         // taules que aquí no s'actualitzen
const FW_DOCS = ['facrec', 'facrem', 'lotes', 'horcab', 'horlin', 'jornada', 't42mov', 't23sal', 't44cre', 't61apc3', 't70encl'];  // documents sense columna `any` que també van per data
const FW_DATES = ['alb_fec', 'lin_fec', 'cob_fec', 'tpv_fec', 'num_fec', 'g_fec'];
// 2.156: paquets de les caixes (R....MMM, tpvweb/inc/envio.php i tpvwin): taula del paquet → taula de la base (com FACWIN Recibe1)
const FW_TRAS = ['t21tras' => 't21cab', 't21trasl' => 't21lin', 't24tras' => 't24cie', 't42tras' => 't42mov', 't44tras' => 't44cre',
                 't71tras' => 't71enc', 't71trasl' => 't71encl', 't73tras' => 't73alb', 't73trasl' => 't73albl', 't72tras' => 't72ped'];

$api = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
require_login($api);
$dirBase = __DIR__ . '/data/facwin';
$dir = $dirBase . '/' . substr(hash('sha256', session_id() . '|' . empresa_actual()), 0, 24);

/** Taula de la base on va un fitxer .DB del paquet: [taula, columnes [nom => tipus], clau, autoincrement, és document, columna de data] o [null, motiu]. */
function fw_desti(string $fitxer, ?int $botiga = null): array {   // $botiga: paquet d'una botiga (FAC-TPV<m>)
    static $cache = []; $motiuB = null;
    $t = strtolower((string)preg_replace('/_\d+$/', '', pathinfo($fitxer, PATHINFO_FILENAME)));
    if ($botiga !== null) $t = FW_TRAS[$t] ?? $t;   // 2.156: paquet de caixa, les taules de traspàs van a les de veritat (T21TRAS → t21cab...)
    $ck = $t . '|' . ($botiga ?? '-'); if (isset($cache[$ck])) return $cache[$ck];
    if (!preg_match('/^[a-z0-9_]{2,30}$/', $t)) return $cache[$ck] = [null, t('nom no vàlid')];
    if (in_array($t, FW_SALTA, true)) return $cache[$ck] = [null, t('no s\'actualitza des d\'aquí')];
    foreach ([$t, 'cen_' . $t] as $q) {
        try { $cs = q("SHOW COLUMNS FROM `$q`"); } catch (Throwable $e) { continue; }
        $cols = []; $pk = []; $auto = null;
        foreach ($cs as $c) { $cols[$c['Field']] = strtolower((string)$c['Type']); if (str_contains((string)$c['Extra'], 'auto_increment')) $auto = $c['Field']; }
        if ($botiga === null && isset($cols['tienda'])) { $motiuB = t('taula de botiga (va amb els paquets FAC-TPV)'); continue; }   // 2.70: a l'empresa, la còpia de la central (cen_t32cai...)
        if ($botiga !== null && !isset($cols['tienda'])) continue;   // al paquet de botiga, només les taules de botiga
        if (isset($cols['num'])) return $cache[$ck] = [null, t('taula numerada')];
        foreach (q("SHOW KEYS FROM `$q` WHERE Key_name = 'PRIMARY'") as $k) $pk[(int)$k['Seq_in_index']] = $k['Column_name'];
        ksort($pk); $pk = array_values(array_filter($pk, fn($c) => $c !== $auto));
        $doc = isset($cols['any']) || in_array($q, FW_DOCS, true);
        $dc = null; if ($doc) foreach (FW_DATES as $d) if (isset($cols[$d])) { $dc = $d; break; }
        return $cache[$ck] = [$q, $cols, $pk, $auto, $doc, $dc];
    }
    return $cache[$ck] = [null, $botiga !== null ? t('no és una taula de botiga a la base') : ($motiuB ?? t('no hi és a la base'))];
}

/** Clau d'una fila (per comparar): els valors de la clau en text. */
function fw_clau(array $f, array $pk): ?string {
    $v = []; foreach ($pk as $c) { if (!isset($f[$c]) || $f[$c] === '') return null; $x = $f[$c]; $v[] = is_float($x) && floor($x) == $x ? (string)(int)$x : (string)$x; }
    return implode("\x1f", $v);
}

/** Les files d'aquest tros que falten a la base (ja filtrades per data i amb l'any posat). */
function fw_falten(array $d, array $files): array {
    [$q, $cols, $pk, $auto] = $d;
    if (!$files) return [];
    if ($pk) {   // per la clau, a blocs de 300
        $hi = [];
        foreach (array_chunk($files, 300) as $bloc) {
            $ks = []; $pp = [];
            foreach ($bloc as $f) { if (fw_clau($f, $pk) === null) continue; $ks[] = '(' . implode(',', array_fill(0, count($pk), '?')) . ')'; foreach ($pk as $c) $pp[] = $f[$c]; }
            if (!$ks) continue;
            $sel = implode(',', array_map(fn($c) => "`$c`", $pk));
            foreach (q("SELECT $sel FROM `$q` WHERE ($sel) IN (" . implode(',', $ks) . ')', $pp) as $r) $hi[fw_clau($r, $pk)] = true;
        }
        $out = []; $vist = [];
        foreach ($files as $f) { $k = fw_clau($f, $pk); if ($k === null || isset($hi[$k]) || isset($vist[$k])) continue; $vist[$k] = true; $out[] = $f; }
        return $out;
    }
    // sense clau pròpia (només un comptador): una fila és «la mateixa» si tots els camps de text, data i enters coincideixen.
    // 2.74 (T42MOV anava molt lent fila per fila): es llegeix d'un cop el que ja hi ha (de la mateixa botiga/any i des de la data més antiga del tros)
    // i es compara a la memòria
    $cs = []; foreach ($files[0] as $c => $v) if ($c !== $auto && isset($cols[$c]) && !str_starts_with((string)$cols[$c], 'double') && !str_starts_with((string)$cols[$c], 'decimal') && !str_starts_with((string)$cols[$c], 'float')) $cs[] = $c;
    if (!$cs) return $files;
    $sig = fn(array $f) => implode("\x1f", array_map(fn($c) => ($f[$c] ?? null) === null ? "\0" : (is_float($f[$c]) && floor($f[$c]) == $f[$c] ? (string)(int)$f[$c] : (string)$f[$c]), $cs));
    $w = []; $pp = [];
    foreach (['tienda', 'any'] as $c) if (isset($cols[$c]) && isset($files[0][$c])) { $w[] = "`$c` = ?"; $pp[] = $files[0][$c]; }
    $dc = null; foreach (FW_DATES as $d) if (isset($cols[$d]) && in_array($d, $cs, true)) { $dc = $d; break; }
    if ($dc) { $min = null; foreach ($files as $f) if (($f[$dc] ?? null) !== null && ($min === null || $f[$dc] < $min)) $min = $f[$dc]; if ($min !== null) { $w[] = "(`$dc` >= ? OR `$dc` IS NULL)"; $pp[] = $min; } }
    $hi = [];
    $st = db()->prepare('SELECT ' . implode(',', array_map(fn($c) => "`$c`", $cs)) . " FROM `$q`" . ($w ? ' WHERE ' . implode(' AND ', $w) : '')); $st->execute($pp);
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) $hi[$sig($r)] = true;
    $out = [];
    foreach ($files as $f) if (!isset($hi[$sig($f)])) $out[] = $f;   // dues files iguals del paquet (dos cobraments idèntics) entren totes dues
    return $out;
}

/** 2.114 (l'usuari: «al hacer el traspaso parece que no entran todos los asientos»): els apunts que fa fleca360 (Entrada d'Apunts i els
 *  automàtics de les factures, 2.88) prenen el número següent (MAX + 1), i FACWIN segueix la seva numeració: un apunt de FACWIN amb el
 *  mateix número (lin_clave = sèrie + número) que un de fleca360 es prenia per «ja hi és» i no entrava.
 *  Ara: un apunt és «el mateix» només si les línies amb la mateixa clau tenen la mateixa data, subcompta, deure i haver.
 *  Si no, és un apunt DIFERENT amb el número repetit: torna les claus (lin_clave) d'aquests apunts. */
function fw_diari_diferents(array $bons): array {
    $dif = [];
    foreach (array_chunk($bons, 300) as $bloc) {
        $ks = []; $pp = [];
        foreach ($bloc as $f) { if (($f['lin_clave'] ?? '') === '' || !isset($f['lin_num'])) continue; $ks[] = '(?,?,?)'; array_push($pp, $f['any'], $f['lin_clave'], $f['lin_num']); }
        if (!$ks) continue;
        $hi = [];
        foreach (q('SELECT `any`, lin_clave, lin_num, lin_fec, lin_cta, lin_deb, lin_hab FROM diario WHERE (`any`, lin_clave, lin_num) IN (' . implode(',', $ks) . ')', $pp) as $r) $hi[$r['any'] . '|' . $r['lin_clave'] . '|' . (int)$r['lin_num']] = $r;
        foreach ($bloc as $f) {
            $r = $hi[($f['any'] ?? '') . '|' . ($f['lin_clave'] ?? '') . '|' . (int)($f['lin_num'] ?? 0)] ?? null; if (!$r) continue;
            $igual = substr((string)$r['lin_fec'], 0, 10) === substr((string)($f['lin_fec'] ?? ''), 0, 10) && trim((string)$r['lin_cta']) === trim((string)($f['lin_cta'] ?? ''))
                  && abs((float)$r['lin_deb'] - (float)($f['lin_deb'] ?? 0)) < 0.005 && abs((float)$r['lin_hab'] - (float)($f['lin_hab'] ?? 0)) < 0.005;
            if (!$igual) $dif[(string)$f['lin_clave']] = true;
        }
    }
    return $dif;
}

// ---- 2.155 (28/11/2026, l'usuari: «tendríamos de poner una carpeta que sea conectar con facwin, un icono para poner la conexión TPV del FACWIN,
//      que es la ficha de FTP»; «solo la ficha FTP»; «los mismos datos que el TPV»): la mateixa fitxa que la caixa
//      (Funcions › Gestió › Comunicacions › Configuració FTP, tpvweb/internet.php), guardada al mateix fitxer tpvweb/data/ftp.php.
const FW_FTP_DEF = ['tienda' => '', 'host' => '', 'puerto' => 21, 'usuario' => '', 'clave' => '', 'carpeta' => '/CENTRAL', 'pasivo' => true, 'ftps' => false, 'auto' => true, 'proxy' => false, 'proxy_host' => '', 'carpeta_rebre' => '/TPVWIN'];
function fw_ftp_ruta(): string { return dirname(__DIR__) . '/tpvweb/data/ftp.php'; }
function fw_ftp_cfg(): array { $c = is_file(fw_ftp_ruta()) ? (array)(include fw_ftp_ruta()) : []; return array_replace(FW_FTP_DEF, array_intersect_key($c, FW_FTP_DEF)); }
function fw_ftp_desar(array $c): void {
    $c = array_replace(FW_FTP_DEF, array_intersect_key($c, FW_FTP_DEF)); $d = dirname(fw_ftp_ruta()); if (!is_dir($d)) @mkdir($d, 0770, true);
    $php = "<?php\n// Datos del FTP de la central (se cambian en Funcions > Gestió > Comunicacions > Configuració FTP o en la Oficina > Actualitzar dades de FACWIN).\nreturn " . var_export($c, true) . ";\n";
    if (@file_put_contents(fw_ftp_ruta(), $php, LOCK_EX) === false) throw new RuntimeException(t('No es pot desar la connexió.'));
    if (function_exists('opcache_invalidate')) @opcache_invalidate(fw_ftp_ruta(), true);
}
/** Prova la connexió i les dues carpetes. Torna el text per a la pantalla o llança l'error. */
function fw_ftp_provar(array $c): string {
    if ($c['host'] === '') throw new RuntimeException(t('Falta el servidor FTP.'));
    if (!function_exists('ftp_connect')) throw new RuntimeException(t('El PHP del servidor no té l\'extensió FTP.'));
    $out = [];
    foreach (['Enviar' => $c['carpeta'], 'Rebre' => $c['carpeta_rebre'] ?: '/TPVWIN'] as $q => $dir) {
        $con = $c['ftps'] ? @ftp_ssl_connect($c['host'], (int)$c['puerto'], 15) : @ftp_connect($c['host'], (int)$c['puerto'], 15);
        if (!$con) throw new RuntimeException(t('No es pot connectar amb') . ' ' . $c['host'] . ':' . $c['puerto'] . '.');
        if (!@ftp_login($con, $c['usuario'], $c['clave'])) { @ftp_close($con); throw new RuntimeException(t('El servidor FTP no accepta l\'usuari o la clau.')); }
        if (defined('FTP_USEPASVADDRESS')) @ftp_set_option($con, FTP_USEPASVADDRESS, false);
        @ftp_pasv($con, (bool)$c['pasivo']);
        require_once __DIR__ . '/inc/facwin_enviar.php';
        if (!fw_ftp_entrar($con, (string)$dir)) { $hi = fw_ftp_que_hi_ha($con); @ftp_close($con); throw new RuntimeException(t('No es troba la carpeta') . ' ' . $dir . '. ' . t('Hi ha a') . $hi); }
        $n = count(array_filter(@ftp_nlist($con, '.') ?: [], fn($x) => !in_array(basename((string)$x), ['.', '..'], true)));
        $out[] = $q . ': ' . (@ftp_pwd($con) ?: '/') . ' (' . $n . ' ' . t('fitxers') . ')';
        @ftp_close($con);
    }
    return t('Connexió correcta.') . ' ' . implode(' · ', $out) . '.';
}

if ($api && in_array((string)($_POST['a'] ?? ''), ['ftp_desar', 'ftp_provar'], true)) {
    csrf_check();
    try {
        $c = fw_ftp_cfg();
        $c = array_replace($c, [
            'host' => (string)preg_replace('#^s?ftp://#i', '', rtrim(trim((string)($_POST['host'] ?? '')), '/')),
            'usuario' => trim((string)($_POST['usuario'] ?? '')),
            'clave' => (string)($_POST['clave'] ?? '') !== '' ? (string)$_POST['clave'] : $c['clave'],   // en blanc = la que hi havia
            'puerto' => max(1, min(65535, (int)($_POST['puerto'] ?? 21) ?: 21)),
            'pasivo' => !empty($_POST['pasivo']), 'ftps' => !empty($_POST['ftps']),
            'proxy' => !empty($_POST['proxy']), 'proxy_host' => trim((string)($_POST['proxy_host'] ?? '')),
            'carpeta' => trim((string)($_POST['carpeta'] ?? '')) ?: '/CENTRAL', 'carpeta_rebre' => trim((string)($_POST['carpeta_rebre'] ?? '')) ?: '/TPVWIN',
        ]);
        fw_ftp_desar($c);
        registre('facwin_ftp', 'Connexió FACWIN: ' . $c['usuario'] . '@' . $c['host'] . ':' . $c['puerto']);
        // 2.259: es torna a llegir del fitxer per dir si la clau ha quedat desada de veritat
        $clauDesada = fw_ftp_cfg()['clave'] !== '';
        if ($_POST['a'] === 'ftp_provar') json_out(['ok' => 1, 'clau' => $clauDesada, 'msg' => fw_ftp_provar($c)]);
        json_out(['ok' => 1, 'clau' => $clauDesada, 'msg' => t('Desat.') . ($clauDesada ? ' ' . t('Clau desada.') : ' ' . t('Sense clau.'))]);
    } catch (Throwable $e) { json_out(['error' => $e->getMessage()], 400); }
}

// ---- 2.156 (l'usuari: «enviar o recibir archivos como tiene el facwin, con recoger i recoger e instalar»; «borrarlos como FACWIN»).
//      Com FACWIN Recibe.pas: RECOLLIR = connectar a l'FTP, carpeta \CENTRAL (on les caixes deixen els seus paquets), baixar tots els .MMM
//      a la carpeta RECIBIR de l'empresa (aquí data/facwin/rebre/<empresa>) i esborrar-los de l'FTP. RECOLLIR/INSTAL·LAR = el mateix i
//      després s'instal·len (Mirar + Traspassar d'aquesta pantalla). Paquet de caixa: R<botiga 2><dia><mes><hora><minut><any>.MMM.
$dirRebre = $dirBase . '/rebre/' . preg_replace('/\D/', '', (string)empresa_actual());
function fw_rebre_llista(string $d): array {
    $l = [];
    foreach (glob($d . '/*.[Mm][Mm][Mm]') ?: [] as $f) {
        $n = basename($f); $b = preg_match('/^[RB](\d{2})(\d{2})(\d{2})(\d{2})(\d{2})(\d{4})\.MMM$/i', $n, $m);
        $l[] = ['nom' => $n, 'mida' => filesize($f), 'botiga' => $b ? (int)$m[1] : null, 'data' => $b ? $m[2] . '/' . $m[3] . '/' . $m[6] . ' ' . $m[4] . ':' . $m[5] : date('d/m/Y H:i', filemtime($f))];
    }
    usort($l, fn($x, $y) => strcmp($x['nom'], $y['nom']));
    return $l;
}
if ($api && in_array((string)($_POST['a'] ?? ''), ['rec_llista', 'rec_ftp', 'rec_agafar', 'rec_anul', 'rec_fet'], true)) {
    csrf_check();
    @set_time_limit(600);
    $a = (string)$_POST['a'];
    try {
        if (!is_dir($dirRebre)) mkdir($dirRebre, 0770, true);
        $nom = basename((string)($_POST['nom'] ?? ''));
        if ($a !== 'rec_llista' && $a !== 'rec_ftp' && !preg_match('/^[A-Za-z0-9_-]{1,80}\.MMM$/i', $nom)) throw new RuntimeException(t('Nom de paquet no vàlid.'));
        if ($a === 'rec_ftp') {
            $c = fw_ftp_cfg(); $dirF = $c['carpeta'] ?: '/CENTRAL';
            if ($c['host'] === '') throw new RuntimeException(t('Falta la connexió FACWIN (carpeta Connexió FTP).'));
            if (!function_exists('ftp_connect')) throw new RuntimeException(t('El PHP del servidor no té l\'extensió FTP.'));
            $con = $c['ftps'] ? @ftp_ssl_connect($c['host'], (int)$c['puerto'], 20) : @ftp_connect($c['host'], (int)$c['puerto'], 20);
            if (!$con) throw new RuntimeException(t('No es pot connectar amb') . ' ' . $c['host'] . ':' . $c['puerto'] . '.');
            $fets = []; $errs = [];
            try {
                if (!@ftp_login($con, $c['usuario'], $c['clave'])) throw new RuntimeException(t('El servidor FTP no accepta l\'usuari o la clau.'));
                if (defined('FTP_USEPASVADDRESS')) @ftp_set_option($con, FTP_USEPASVADDRESS, false);
                @ftp_pasv($con, (bool)$c['pasivo']);
                require_once __DIR__ . '/inc/facwin_enviar.php';
                if (!fw_ftp_entrar($con, $dirF)) throw new RuntimeException(t('No es troba la carpeta') . ' ' . $dirF . '. ' . t('Hi ha a') . fw_ftp_que_hi_ha($con));
                foreach (@ftp_nlist($con, '.') ?: [] as $x) {
                    $n = basename(str_replace('\\', '/', (string)$x));
                    if (!preg_match('/^[A-Za-z0-9_-]{1,80}\.MMM$/i', $n)) continue;
                    $desti = $dirRebre . '/' . $n; $tmp = $desti . '.part';
                    if (is_file($desti) || is_file($dirRebre . '/installats/' . $n) || is_file($dirRebre . '/anul/' . $n)) continue;   // 2.289: ja recollit
                    $mida = @ftp_size($con, $n);
                    if (!@ftp_get($con, $tmp, $n, FTP_BINARY) || ($mida > 0 && filesize($tmp) !== $mida)) { @unlink($tmp); $errs[] = $n; continue; }
                    rename($tmp, $desti);
                    // 2.289 (01/12/2026, l'usuari: «al enviar y recibir no borra ficheros del FTP» · «no se han de borrar del FTP» · «del FTP solo es
                    // lectura»): de l'FTP només es llegeix, no s'esborra mai (abans, com FACWIN, sí); el ja recollit no es torna a baixar
                    $fets[] = $n;
                }
            } finally { @ftp_close($con); }
            registre('facwin_recollir', count($fets) . ' paquets de ' . $dirF . ($errs ? ' · errors: ' . implode(', ', $errs) : ''));
            json_out(['ok' => 1, 'fets' => $fets, 'errs' => $errs, 'llista' => fw_rebre_llista($dirRebre)]);
        }
        if ($a === 'rec_llista') json_out(['ok' => 1, 'llista' => fw_rebre_llista($dirRebre)]);
        $font = $dirRebre . '/' . $nom; if (!is_file($font)) throw new RuntimeException(t('Aquest paquet ja no hi és.'));
        if ($a === 'rec_agafar') {   // el passa a la carpeta de treball d'aquesta pantalla (com si s'hagués pujat)
            if (!is_dir($dir)) mkdir($dir, 0770, true);
            if (!copy($font, $dir . '/' . $nom)) throw new RuntimeException(t('No s\'ha pogut copiar el paquet.'));
            json_out(['ok' => 1]);
        }
        if ($a === 'rec_anul') { if (!is_dir($dirRebre . '/anul')) mkdir($dirRebre . '/anul', 0770, true); rename($font, $dirRebre . '/anul/' . $nom); registre('facwin_anular', $nom); json_out(['ok' => 1, 'llista' => fw_rebre_llista($dirRebre)]); }   // 2.289: l'anul·lat es guarda (si no, es tornaria a baixar de l'FTP)
        if ($a === 'rec_fet') {   // instal·lat: es guarda a «instal·lats» (no torna a sortir a la llista)
            if (!is_dir($dirRebre . '/installats')) mkdir($dirRebre . '/installats', 0770, true);
            rename($font, $dirRebre . '/installats/' . $nom);
            json_out(['ok' => 1, 'llista' => fw_rebre_llista($dirRebre)]);
        }
    } catch (Throwable $e) { error_log('erpweb facwin rebre: ' . $e->getMessage()); json_out(['error' => $e->getMessage()], 400); }
}

// ---- 2.157: ENVIAR DADES A LES BOTIGUES (com FACWIN Enviar.pas; inc/facwin_enviar.php) ----
if ($api && in_array((string)($_POST['a'] ?? ''), ['env_fer', 'env_baixar'], true)) {
    csrf_check();
    @set_time_limit(600);
    require_once __DIR__ . '/inc/facwin_enviar.php';
    $a = (string)$_POST['a'];
    $tiesE = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['tie'] ?? [])), fn($x) => $x > 0)));
    $onE = []; foreach ((array)($_POST['on'] ?? []) as $n) if (isset(FW_ENV[(int)$n])) $onE[(int)$n] = true;
    $perE = max(1, min(8, (int)($_POST['per'] ?? 1)));
    $desE = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['des'] ?? '')) ? (string)$_POST['des'] : date('Y-m-d', strtotime('+1 day'));
    $finE = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['fin'] ?? '')) ? (string)$_POST['fin'] : $desE;
    $msgE = array_values(array_filter(array_map('strval', (array)($_POST['msg'] ?? [])), fn($x) => $x !== ''));
    try {
        if (!$tiesE) throw new RuntimeException(t('Tria les botigues.'));
        if (!$onE) throw new RuntimeException(t('Tria què vols enviar.'));
        if ($a === 'env_baixar') {   // com «a disquet» de FACWIN: el paquet d'una botiga es descarrega
            [$nomP, $dades] = fw_env_paquet($tiesE[0], $onE, $perE, $desE, $finE, $msgE);
            registre('facwin_enviar_baixar', $nomP . ' · ' . implode(',', array_keys($onE)));
            header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $nomP . '"'); header('Content-Length: ' . strlen($dades));
            echo $dades; exit;
        }
        $c = fw_ftp_cfg(); $res = []; $msgFets = [];
        foreach ($tiesE as $tie) {
            try {
                [$nomP, $dades, $resum, $avisos, $msgEnv] = fw_env_paquet($tie, $onE, $perE, $desE, $finE, $msgE);
                fw_env_ftp($c, $nomP, $dades);
                $msgFets = array_merge($msgFets, $msgEnv);
                $res[] = ['tie' => $tie, 'ok' => 1, 'nom' => $nomP, 'kb' => (int)ceil(strlen($dades) / 1024), 'resum' => implode(' · ', $resum), 'avisos' => $avisos];
                registre('facwin_enviar', "Botiga $tie: $nomP · " . implode(' · ', $resum));
            } catch (Throwable $e) { $res[] = ['tie' => $tie, 'ok' => 0, 'error' => $e->getMessage()]; }
        }
        // com FACWIN: el missatge enviat queda marcat com a enviat
        foreach (array_unique($msgFets) as $d) try { ex('UPDATE t90men SET g_env = 1 WHERE g_doc = ?', [$d]); } catch (Throwable $e) {}
        json_out(['ok' => 1, 'res' => $res]);
    } catch (Throwable $e) {
        error_log('erpweb facwin enviar: ' . $e->getMessage());
        if ($a === 'env_baixar') { header('Content-Type: text/plain; charset=utf-8'); http_response_code(400); echo $e->getMessage(); exit; }
        json_out(['error' => $e->getMessage()], 400);
    }
}

if ($api) {
    csrf_check();
    @set_time_limit(300);
    $a = (string)($_POST['a'] ?? '');
    $nomP = basename((string)($_POST['nom'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9_-]{1,80}\.MMM$/i', $nomP)) json_out(['error' => t('Nom de paquet no vàlid.')], 400);
    $ruta = $dir . '/' . $nomP; $carp = $dir . '/' . pathinfo($nomP, PATHINFO_FILENAME);
    $botiga = preg_match('/^FAC\d+-TPV(\d+)-/i', $nomP, $mb) ? (int)$mb[1] : null;   // FAC1-TPV5-....MMM = botiga 5
    $esCaixa = (bool)preg_match('/^[RB](\d{2})\d{8}\d{4}\.MMM$/i', $nomP, $mr);       // 2.156: paquet d'una caixa (R05....MMM = botiga 5)
    if ($esCaixa) $botiga = (int)$mr[1];
    try {
        if ($a === 'pujar') {   // a trossos d'1 MB (els paquets fan fins a 15 MB)
            if (!is_dir($dir)) mkdir($dir, 0770, true);
            if ((int)($_POST['part'] ?? 0) === 0) {   // paquet nou: es netegen els d'abans d'un dia
                foreach (glob($dirBase . '/*', GLOB_ONLYDIR) ?: [] as $vell) if (filemtime($vell) < time() - 86400) { foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($vell, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $x) $x->isDir() ? @rmdir((string)$x) : @unlink((string)$x); @rmdir($vell); }
                @unlink($ruta);
            }
            $tmp = $_FILES['dades']['tmp_name'] ?? ''; if (!is_uploaded_file($tmp)) throw new RuntimeException(t('No ha arribat el tros del paquet.'));
            file_put_contents($ruta, (string)file_get_contents($tmp), FILE_APPEND);
            json_out(['ok' => 1, 'mida' => filesize($ruta)]);
        }
        if (!is_file($ruta)) throw new RuntimeException(t('Torna a triar el paquet.'));
        if ($a === 'obrir') {
            if ($esCaixa) $m = [1 => (int)empresa_actual()];   // 2.156: paquet de caixa (de la botiga del nom)
            elseif (!preg_match('/^FAC(\d+)(-TPV\d+)?-/i', $nomP, $m)) throw new RuntimeException(t('No és un paquet d\'empresa de FACWIN (FAC<empresa>-....MMM).'));
            // 2.112 (l'usuari: «si es una empresa diferente solo que lo diga, pregunta continuar sí o no»): ja no s'atura; avisa i, amb Sí, segueix
            if ((string)(int)$m[1] !== (string)(int)empresa_actual() && empty($_POST['forcar']))
                json_out(['ok' => 1, 'pregunta' => sprintf(t('Aquest paquet és de l\'empresa %s i aquesta Oficina és de l\'empresa %s.'), (int)$m[1], empresa_actual()) . "\n" . t('Continuar?')]);
            if ((string)(int)$m[1] !== (string)(int)empresa_actual()) registre('facwin_altra_empresa', $nomP . ' (empresa ' . (int)$m[1] . ') a l\'empresa ' . empresa_actual());
            $fs = fw_mmm_extreure($ruta, $carp);
            $any = preg_match('/(\d{4})\.MMM$/i', $nomP, $mm) ? (int)$mm[1] : any_actual();
            $l = [];
            foreach ($fs as $desat => $orig) {
                $d = fw_desti($desat, $botiga); $n = 0;
                $h = (string)@file_get_contents($carp . '/' . $desat, false, null, 0, 0x80); if (strlen($h) >= 10) $n = (int)unpack('V', $h, 6)[1];
                $l[] = ['f' => $desat, 'nom' => $orig, 'desti' => $d[0], 'motiu' => $d[0] ? '' : $d[1], 'files' => $n, 'doc' => $d[0] ? (bool)$d[4] : false];
            }
            usort($l, fn($x, $y) => [!$x['desti'], $x['nom']] <=> [!$y['desti'], $y['nom']]);
            json_out(['ok' => 1, 'empresa' => (int)$m[1], 'botiga' => $botiga, 'any' => $any, 'taules' => $l]);
        }
        if ($a === 'mirar' || $a === 'entrar') {
            $f = basename((string)($_POST['f'] ?? '')); $rf = $carp . '/' . $f;
            if (!preg_match('/\.db$/i', $f) || !is_file($rf)) throw new RuntimeException(t('Torna a obrir el paquet.'));
            $d = fw_desti($f, $botiga); if (!$d[0]) json_out(['ok' => 1, 'fi' => 1, 'llegides' => 0, 'filtrades' => 0, 'falten' => 0, 'entrades' => 0]);
            [$q, $cols, $pk, $auto, $doc, $dc] = $d;
            $des = (string)($_POST['des'] ?? ''); if ($des !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $des)) $des = '';
            $any = (int)($_POST['any'] ?? 0); if ($any < 1990 || $any > 2100) throw new RuntimeException(t('Posa l\'any del paquet.'));
            $off = max(0, (int)($_POST['off'] ?? 0)); $tros = 4000;
            [$files, $total] = fw_px_files($rf, $off, $tros);
            $bons = [];
            foreach ($files as $fl) {
                if (isset($cols['any'])) $fl['any'] = $any;                          // taules de cada any: l'any del paquet
                if ($botiga !== null) $fl['tienda'] = $botiga;                       // paquet de botiga: la botiga del nom (FAC1-TPV5 → 5)
                if ($doc && $dc && $des !== '' && ($fl[$dc] ?? null) !== null && (string)$fl[$dc] < $des) continue;
                $bons[] = array_intersect_key($fl, $cols);
            }
            $entrades = 0; $nDif = 0; $nDifAp = 0;
            if ($q !== 'diario') $falten = fw_falten($d, $bons);
            else {
                // 2.114: apunts de FACWIN amb un número que fleca360 ja ha fet servir per a un altre apunt.
                // Els que ja s'han entrat amb número nou (taula fw_renum: número de FACWIN → número a fleca360) van al seu número nou.
                ex('CREATE TABLE IF NOT EXISTS fw_renum (`any` SMALLINT NOT NULL, orig VARCHAR(12) NOT NULL, nova VARCHAR(12) NOT NULL, creat DATETIME NULL, PRIMARY KEY (`any`, orig))');
                $claus = array_values(array_unique(array_map(fn($f) => (string)($f['lin_clave'] ?? ''), $bons)));
                $map = []; foreach (array_chunk($claus, 500) as $cb) foreach (q('SELECT orig, nova FROM fw_renum WHERE `any` = ? AND orig IN (' . implode(',', array_fill(0, count($cb), '?')) . ')', array_merge([$any], $cb)) as $r) $map[(string)$r['orig']] = (string)$r['nova'];
                $ren = []; $resta = [];
                foreach ($bons as $f) { $k = (string)($f['lin_clave'] ?? ''); if (isset($map[$k])) { $f['lin_clave'] = $map[$k]; $f['lin_doc'] = (int)preg_replace('/\D/', '', $map[$k]); $ren[] = $f; } else $resta[] = $f; }
                $dif = fw_diari_diferents($resta);
                $falten = array_merge(array_values(array_filter(fw_falten($d, $resta), fn($f) => !isset($dif[(string)($f['lin_clave'] ?? '')]))), fw_falten($d, $ren));
                if ($dif) {
                    $difFiles = array_values(array_filter($resta, fn($f) => isset($dif[(string)($f['lin_clave'] ?? '')])));
                    $nDif = count($difFiles); $nDifAp = count($dif);
                    if ($a === 'entrar' && !empty($_POST['renum'])) {
                        // entren amb un número nou (el següent de la seva sèrie); totes les línies del mateix apunt, el mateix número
                        $seg = [];
                        foreach ($difFiles as $f) {
                            $k = (string)$f['lin_clave'];
                            if (!isset($map[$k])) {
                                $ser = (string)($f['lin_ser'] ?? '') !== '' ? (string)$f['lin_ser'] : (preg_match('/^[A-Za-z]/', $k) ? $k[0] : 'A');
                                $seg[$ser] ??= (int)(q1('SELECT COALESCE(MAX(lin_doc), 0) m FROM diario WHERE `any` = ? AND lin_ser = ?', [$any, $ser])['m'] ?? 0);
                                $map[$k] = $ser . (++$seg[$ser]);
                                ex('INSERT IGNORE INTO fw_renum (`any`, orig, nova, creat) VALUES (?,?,?,NOW())', [$any, $k, $map[$k]]);
                            }
                            $f['lin_clave'] = $map[$k]; $f['lin_doc'] = (int)preg_replace('/\D/', '', $map[$k]);
                            $falten[] = $f;
                        }
                        registre('facwin_renum', $nomP . ': ' . count($dif) . ' apunts amb número nou');
                    }
                }
            }
            // 2.265 (30/11/2026, l'usuari: «si la informació està repetida preguntes si s'ha de matxacar o només dades noves»): les files que ja hi
            // són (mateixa clau) = repetides. Amb «Matxacar» (sobre=1) s'actualitzen amb les del paquet; si no, no es toquen. El diari, mai (números d'apunt).
            $rep = ($q !== 'diario' && $pk) ? max(0, count($bons) - count($falten)) : 0; $actualitzades = 0;
            $sobre = $a === 'entrar' && !empty($_POST['sobre']) && $rep > 0;
            if (($a === 'entrar' && $falten) || $sobre) {
                db()->beginTransaction();
                try {
                    if ($falten) {
                        $cs = array_keys($falten[0]); $llista = implode(',', array_map(fn($c) => "`$c`", $cs)); $un = '(' . implode(',', array_fill(0, count($cs), '?')) . ')';
                        foreach (array_chunk($falten, 200) as $bloc) {
                            $pp = []; foreach ($bloc as $r) foreach ($cs as $c) $pp[] = $r[$c] ?? null;
                            $entrades += ex("INSERT IGNORE INTO `$q` ($llista) VALUES " . implode(',', array_fill(0, count($bloc), $un)), $pp);
                        }
                    }
                    if ($sobre) {
                        $nou = []; foreach ($falten as $fl) { $k = fw_clau($fl, $pk); if ($k !== null) $nou[$k] = true; }
                        foreach ($bons as $fl) {
                            $k = fw_clau($fl, $pk); if ($k === null || isset($nou[$k])) continue;   // les noves ja han entrat
                            $set = array_values(array_diff(array_keys($fl), $pk)); if (!$set) continue;
                            $pp = []; foreach ($set as $c) $pp[] = $fl[$c] ?? null; foreach ($pk as $c) $pp[] = $fl[$c];
                            $actualitzades += ex("UPDATE `$q` SET " . implode(', ', array_map(fn($c) => "`$c` = ?", $set)) . ' WHERE ' . implode(' AND ', array_map(fn($c) => "`$c` = ?", $pk)), $pp);
                        }
                    }
                    db()->commit();
                } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
            }
            $seg = $off + count($files);
            json_out(['ok' => 1, 'fi' => (count($files) < $tros || $seg >= $total) ? 1 : 0, 'off' => $seg, 'total' => $total,
                      'llegides' => count($files), 'filtrades' => count($bons), 'falten' => count($falten), 'rep' => $rep, 'entrades' => $entrades, 'actualitzades' => $actualitzades, 'dif' => $nDif, 'difap' => $nDifAp]);
        }
        if ($a === 'fet') { registre('facwin_actualitzar', $nomP . ' · ' . mb_substr((string)($_POST['resum'] ?? ''), 0, 200)); json_out(['ok' => 1]); }
        throw new RuntimeException(t('Acció desconeguda.'));
    } catch (Throwable $e) {
        error_log('erpweb facwin: ' . $e->getMessage());
        json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400);
    }
}

head('Actualitzar dades de FACWIN');
finestra('Actualitzar dades de FACWIN', 'refrescar', [['desar', 'Acceptar: entrar el que falta', 'id:fwentrar'], '|', ['ftp', 'Connexió TPV de FACWIN (FTP)', 'id:fwftpb'], ['exit', 'Sortir', 'href:inici.php']]);
$fc = fw_ftp_cfg();
?>
<?php // 2.155: carpetes «Paquets» i «Connexió FACWIN» (la fitxa FTP) ?>
<?php // 2.264 (30/11/2026, l'usuari: «les carpetes: una és l'FTP i després les altres són Enviar i Recollir»): FTP · Enviar · Recollir ?>
<div class="fwcarp" role="tablist"><button type="button" data-c="ftp"><?= icona_f('ftp', 16) ?> <?= h(t('Connexió FTP')) ?></button><button type="button" data-c="env">⬆ <?= h(t('Enviar')) ?></button><button type="button" data-c="paq">⬇ <?= h(t('Recollir')) ?></button><button type="button" data-c="cop">📂 <?= h(t('Entrar còpies')) ?></button></div><?php // 2.291 (01/12/2026, l'usuari: «la entrada de estos archivos está en la pantalla principal, ponla en una carpeta Entrar còpies»): els paquets de còpia de FACWIN (FAC…MMM) tenen la seva carpeta ?>
<?php // 2.157: ENVIAR DADES A LES BOTIGUES (com FACWIN): botigues, què s'envia (selector), període de tarifa, dates dels albarans, missatges
require_once __DIR__ . '/inc/facwin_enviar.php';
$eTen = []; try { $eTen = q('SELECT em_cod, em_nom, em_baja FROM t49ten ORDER BY em_cod'); } catch (Throwable $e) {}
$eConf = []; try { $eConf = q1('SELECT * FROM artconf LIMIT 1') ?? []; } catch (Throwable $e) {}
$ePer = 1; $avuiE = date('Y-m-d');   // el període d'avui, com art_periode() (inc/rejilles.php)
for ($i = 1; $i <= 8; $i++) if (!empty($eConf['art_fec' . $i]) && $eConf['art_fec' . $i] <= $avuiE && (empty($eConf['art_fec' . $i . 'f']) || $eConf['art_fec' . $i . 'f'] >= $avuiE)) $ePer = $i;
$eMsg = []; try { $eMsg = q('SELECT g_doc, g_nom FROM t90men WHERE COALESCE(g_env, 0) = 0 ORDER BY g_doc'); } catch (Throwable $e) {}
$dm = fn($d) => $d ? date('d/m', strtotime((string)$d)) : '';
$dema = date('Y-m-d', strtotime('+1 day'));
?>
<form id="fwenv" class="fitxa fwenv" hidden onsubmit="return false">
 <div class="fwenvg">
  <fieldset class="caixeta"><legend><b><?= h(t('Botigues')) ?></b></legend>
   <label class="k"><input type="checkbox" id="fwetot"> <b><?= h(t('Totes')) ?></b></label>
   <div class="fwellista"><?php foreach ($eTen as $b) if (empty($b['em_baja'])) echo '<label class="k"><input type="checkbox" name="tie[]" value="' . (int)$b['em_cod'] . '"> ' . (int)$b['em_cod'] . ' - ' . h((string)$b['em_nom']) . '</label>'; ?></div>
  </fieldset>
  <fieldset class="caixeta"><legend><b><?= h(t('Què s\'envia')) ?></b></legend>
   <label class="k"><input type="checkbox" id="fwetots"> <b><?= h(t('Tot')) ?></b></label>
   <div class="fwellista"><?php foreach (FW_ENV as $n => $nom) echo '<label class="k"><input type="checkbox" name="on[]" value="' . $n . '"> ' . h(t($nom)) . '</label>'; ?></div>
  </fieldset>
  <fieldset class="caixeta"><legend><b><?= h(t('Opcions')) ?></b></legend>
   <label class="c"><span><?= h(t('Tarifa del període')) ?></span><select name="per"><?php for ($i = 1; $i <= 8; $i++) { if ($i > 1 && empty($eConf['art_fec' . $i])) continue; echo '<option value="' . $i . '"' . ($i === $ePer ? ' selected' : '') . '>' . $i . ($eConf['art_fec' . $i] ?? '' ? ' · ' . $dm($eConf['art_fec' . $i]) . ' al ' . $dm($eConf['art_fec' . $i . 'f'] ?? '') : '') . ($i === $ePer ? ' (' . h(t('ara')) . ')' : '') . '</option>'; } ?></select></label>
   <p class="mut"><?= h(t('Albarans FACWIN (del client de la botiga):')) ?></p>
   <div class="fwfila"><label class="c"><span><?= h(t('Data inicial')) ?></span><input type="date" name="des" value="<?= $dema ?>"></label><label class="c"><span><?= h(t('Data final')) ?></span><input type="date" name="fin" value="<?= $dema ?>"></label></div>
   <p class="mut"><?= h(t('Missatges per enviar:')) ?></p>
   <div class="fwellista"><?php foreach ($eMsg as $m) echo '<label class="k"><input type="checkbox" name="msg[]" value="' . h((string)$m['g_doc']) . '"> ' . h($m['g_doc'] . ' - ' . $m['g_nom']) . '</label>'; if (!$eMsg) echo '<span class="mut">' . h(t('Cap missatge pendent.')) . '</span>'; ?></div>
  </fieldset>
 </div>
 <?php // 2.264 (l'usuari: «Enviar és marcar les botigues i quins arxius envies: primer marques i després Enviar a xarxa i Acceptar») ?>
 <p class="mut" style="margin:6px 0 0">1. <?= h(t('Marca les botigues')) ?> · 2. <?= h(t('Marca què s\'envia')) ?> · 3. <b><?= h(t('Enviar a xarxa')) ?></b> · 4. <b><?= h(t('Acceptar')) ?></b></p>
 <dialog id="fwenvD" class="dpregunta"><p><b><?= h(t('Enviar a xarxa')) ?></b></p><div id="fwenvDtx" style="max-height:50vh;overflow:auto;text-align:left"></div>
  <div class="botons"><button type="button" id="fwenvDok">✔ <?= h(t('Acceptar')) ?></button><button type="button" class="sec" id="fwenvDno"><?= h(t('Cancel·lar')) ?></button></div></dialog>
 <p class="fwfila"><button type="button" class="boto" id="fwenvia">⬆ <?= h(t('Enviar a xarxa')) ?></button><button type="button" class="boto sec" id="fwebaixa">⬇ <?= h(t('Descarregar el paquet (una botiga)')) ?></button><span id="fwenvest" class="fwestat"></span></p>
 <div id="fwenvres"></div>
</form>
<style>.fwenvg{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-start}.fwenvg fieldset{min-width:240px}.fwellista{display:flex;flex-direction:column;gap:3px;max-height:330px;overflow:auto;margin-top:4px}
 #fwenvres table{border-collapse:collapse;background:#fff}#fwenvres td,#fwenvres th{border-bottom:1px solid #e6e1d8;padding:3px 8px;font-size:13px;text-align:left}</style>
<script>
(function () {
  var fe = document.getElementById('fwenv'), est = document.getElementById('fwenvest'), res = document.getElementById('fwenvres'), cs = <?= json_encode(csrf()) ?>;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  document.getElementById('fwetot').addEventListener('change', function () { var v = this.checked; fe.querySelectorAll('input[name="tie[]"]').forEach(function (c) { c.checked = v; }); });
  document.getElementById('fwetots').addEventListener('change', function () { var v = this.checked; fe.querySelectorAll('input[name="on[]"]').forEach(function (c) { c.checked = v; }); });
  function falta() {
    if (!fe.querySelector('input[name="tie[]"]:checked')) return <?= json_encode(t('Tria les botigues.')) ?>;
    if (!fe.querySelector('input[name="on[]"]:checked')) return <?= json_encode(t('Tria què vols enviar.')) ?>;
    return '';
  }
  document.getElementById('fwenvia').addEventListener('click', async function () {
    var f = falta(); if (f) { est.textContent = f; est.className = 'fwestat err'; return; }
    // 2.264: quadre amb el que s'ha marcat (botigues i arxius) i ✔ Acceptar / Cancel·lar
    var noms = function (sel) { return Array.prototype.map.call(fe.querySelectorAll(sel + ':checked'), function (c) { return c.parentNode.textContent.trim(); }); };
    var D = document.getElementById('fwenvD');
    document.getElementById('fwenvDtx').innerHTML = '<p><b>' + <?= json_encode(t('Botigues')) ?> + ':</b><br>' + noms('input[name="tie[]"]').map(esc).join('<br>') + '</p>'
      + '<p><b>' + <?= json_encode(t('Arxius')) ?> + ':</b><br>' + noms('input[name="on[]"]').map(esc).join('<br>') + '</p>';
    var si = await new Promise(function (ok) { var fi = function (v) { D.close(); ok(v); };
      document.getElementById('fwenvDok').onclick = function () { fi(true); }; document.getElementById('fwenvDno').onclick = function () { fi(false); };
      D.oncancel = function (ev) { ev.preventDefault(); fi(false); }; D.showModal(); });
    if (!si) return;
    var b = this; b.disabled = true; est.textContent = <?= json_encode(t('Preparant i enviant…')) ?>; est.className = 'fwestat treballa'; res.innerHTML = '';
    var fd = new FormData(fe); fd.append('csrf', cs); fd.append('a', 'env_fer');
    fetch('facwin.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).catch(function () { return { error: 'Sense connexió' }; }).then(function (j) {
      b.disabled = false;
      if (j.error) { est.textContent = '✗ ' + j.error; est.className = 'fwestat err'; return; }
      var ok = j.res.filter(function (x) { return x.ok; }).length; est.textContent = '✔ ' + <?= json_encode(t('Enviats')) ?> + ': ' + ok + ' / ' + j.res.length; est.className = 'fwestat' + (ok < j.res.length ? ' err' : '');
      res.innerHTML = '<table><thead><tr><th>' + <?= json_encode(t('Botiga')) ?> + '</th><th>' + <?= json_encode(t('Paquet')) ?> + '</th><th>' + <?= json_encode(t('Què porta')) ?> + '</th></tr></thead><tbody>'
        + j.res.map(function (x) { return '<tr><td>' + x.tie + '</td><td>' + (x.ok ? '✔ ' + esc(x.nom) + ' (' + x.kb + ' KB)' : '<b style="color:#b3261e">✗ ' + esc(x.error) + '</b>') + '</td><td>' + esc(x.resum || '') + (x.avisos && x.avisos.length ? '<br><small style="color:#b45309">⚠ ' + esc(x.avisos.join(' · ')) + '</small>' : '') + '</td></tr>'; }).join('') + '</tbody></table>';
    });
  });
  document.getElementById('fwebaixa').addEventListener('click', function () {   // com «a disquet»: es descarrega el paquet de la primera botiga marcada
    var f = falta(); if (f) { est.textContent = f; est.className = 'fwestat err'; return; }
    var fd = new FormData(fe); fd.append('csrf', cs); fd.append('a', 'env_baixar'); est.textContent = '…'; est.className = 'fwestat treballa';
    fetch('facwin.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(async function (r) {
      if (!r.ok) throw new Error(await r.text());
      var nom = ((r.headers.get('Content-Disposition') || '').match(/filename="([^"]+)"/) || [])[1] || 'paquet.MMM', bl = await r.blob();
      var a = document.createElement('a'); a.href = URL.createObjectURL(bl); a.download = nom; document.body.appendChild(a); a.click(); a.remove();
      est.textContent = '✔ ' + nom; est.className = 'fwestat';
    }).catch(function (e) { est.textContent = '✗ ' + e.message; est.className = 'fwestat err'; });
  });
})();
</script>
<form id="fwftp" class="fitxa fwftp" hidden onsubmit="return false" autocomplete="off">
 <p class="nota"><?= h(t('La connexió TPV de FACWIN: el FTP on FACWIN i les caixes deixen i recullen els paquets. És la mateixa fitxa que la caixa (Funcions › Gestió › Comunicacions › Configuració FTP): el que canviïs aquí també val per a la caixa.')) ?></p>
 <div class="fwgrid">
  <span>FTP</span><input name="host" value="<?= h($fc['host']) ?>" style="width:360px">
  <span><?= h(t('Usuari')) ?></span><input name="usuario" value="<?= h($fc['usuario']) ?>" style="width:260px">
  <?php // 2.259 (30/11/2026, l'usuari: «en la actualización FACWIN la contraseña de FTP no se guarda»): sí que es desava, però la casella es buida
        // (no s'ensenya) i no ho deia: ara al costat surt «🔒 Clau desada» (o «Sense clau») i canvia en desar ?>
  <span><?= h(t('Clau')) ?></span><div><input type="text" class="pwd" name="clave" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore value="" placeholder="<?= $fc['clave'] !== '' ? h('•••••• ' . t('(en blanc = no canviar-la)')) : '' ?>" style="width:260px<?= $fc['clave'] !== '' ? ';background:#e3f4e4;border:2px solid #2e7d32' : '' ?>">
   <?php // 2.260 (l'usuari: «la clave, si está, tendría que estar en verde»): la casella en verd quan hi ha clau desada ?>
   <b id="fwclauest" style="margin-left:8px;color:<?= $fc['clave'] !== '' ? '#1a7f37' : '#b3261e' ?>"><?= $fc['clave'] !== '' ? '🔒 ' . h(t('Clau desada')) : '⚠ ' . h(t('Sense clau')) ?></b></div>
  <span><?= h(t('Port')) ?></span><div><input name="puerto" value="<?= (int)$fc['puerto'] ?>" inputmode="numeric" style="width:7ch"> <label class="k"><input type="checkbox" name="pasivo" value="1"<?= $fc['pasivo'] ? ' checked' : '' ?>> <?= h(t('Mode passiu')) ?></label> <label class="k"><input type="checkbox" name="ftps" value="1"<?= $fc['ftps'] ? ' checked' : '' ?>> FTPS</label></div>
  <span>Proxy</span><div><label class="k"><input type="checkbox" name="proxy" value="1"<?= $fc['proxy'] ? ' checked' : '' ?>> Proxy Server</label> <input name="proxy_host" value="<?= h($fc['proxy_host']) ?>" style="width:240px"></div>
  <span><?= h(t('Carpetes')) ?></span><div><?= h(t('Enviar')) ?> <input name="carpeta" value="<?= h($fc['carpeta']) ?>" style="width:12ch"> <?= h(t('Rebre')) ?> <input name="carpeta_rebre" value="<?= h($fc['carpeta_rebre']) ?>" style="width:12ch"></div>
 </div>
 <p class="fwfila"><button type="button" class="boto" data-f="ftp_desar">✔ <?= h(t('Desar')) ?></button><button type="button" class="boto" data-f="ftp_provar"><?= h(t('Provar connexió')) ?></button><span id="fwftpest" class="fwestat"></span></p>
 <?php if (!function_exists('ftp_connect')) echo '<p class="fwestat err">' . h(t('El PHP del servidor no té l\'extensió FTP.')) . '</p>'; ?>
</form>
<style>/* 2.261: lletra negra a les pestanyes (sortia en blanc i «Paquets» no es veia) */
 .fwcarp{display:flex;gap:2px;margin:4px 8px 0;border-bottom:2px solid #c9a46b}.fwcarp button{color:#000;font-weight:600;border:1px solid #c9a46b;border-bottom:0;background:#efe6d6;padding:5px 14px;border-radius:5px 5px 0 0;cursor:pointer;display:inline-flex;align-items:center;gap:5px;font:inherit}
 .fwcarp button.on{background:#fff;font-weight:700;margin-bottom:-2px;border-bottom:2px solid #fff}.fwgrid{display:grid;grid-template-columns:110px 1fr;gap:8px 10px;align-items:center;max-width:760px;margin:10px 0}</style>
<script>
(function () {
  var cs = <?= json_encode(csrf()) ?>, fp = document.getElementById('fwftp'), est = document.getElementById('fwftpest');
  function carpeta(c) { document.querySelectorAll('.fwcarp button').forEach(function (b) { b.classList.toggle('on', b.dataset.c === c); });
    fp.hidden = c !== 'ftp'; document.getElementById('fwenv').hidden = c !== 'env'; document.getElementById('fitxa').hidden = c !== 'paq' && c !== 'cop';
    // 2.291: Recollir = de l'FTP; Entrar còpies = els fitxers de còpia de FACWIN (abans, «De la xarxa» dins de Recollir)
    var cop = c === 'cop'; document.querySelector('.fwori').hidden = cop; document.getElementById('fwrebuts').hidden = cop; document.getElementById('fwxar').hidden = !cop; }
  document.querySelector('.fwcarp').addEventListener('click', function (e) { var b = e.target.closest('button[data-c]'); if (b) carpeta(b.dataset.c); });
  document.getElementById('fwftpb').addEventListener('click', function () { carpeta('ftp'); });
  fp.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-f]'); if (!b) return;
    var fd = new FormData(fp); fd.append('csrf', cs); fd.append('a', b.dataset.f); est.textContent = '…'; est.className = 'fwestat treballa';
    fetch('facwin.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).catch(function () { return { error: 'Sense connexió' }; })
      .then(function (j) { est.textContent = j.error ? '✗ ' + j.error : '✔ ' + j.msg; est.className = 'fwestat' + (j.error ? ' err' : '');
        if (!j.error && j.clau) { fp.clave.value = ''; fp.clave.placeholder = '•••••• ' + <?= json_encode(t('(en blanc = no canviar-la)'), JSON_UNESCAPED_UNICODE) ?>;
          fp.clave.style.background = '#e3f4e4'; fp.clave.style.border = '2px solid #2e7d32';
          var ce = document.getElementById('fwclauest'); ce.textContent = '🔒 ' + <?= json_encode(t('Clau desada'), JSON_UNESCAPED_UNICODE) ?>; ce.style.color = '#1a7f37'; } });
  });
})();
</script>
<form id="fitxa" class="fitxa fwact" hidden onsubmit="return false" data-no-pregunta data-csrf="<?= h(csrf()) ?>">
<?php // 2.73 (l'usuari: «de rojo a verde los tres iconos: 1 copiar, 2 comprobar, 3 entrar») · 2.72 (l'usuari: «hacer 1 2 3, cuando esté un icono de traspaso en verde»; botons inactius mentre treballa) ?>
<ol class="fwpassos" aria-label="<?= h(t('Passos')) ?>">
  <li id="fwp1" class="actiu"><span class="fwn">1</span><span class="fwic">⇄</span><?= h(t('Copiar')) ?></li>
  <li id="fwp2"><span class="fwn">2</span><span class="fwic">⇄</span><?= h(t('Comprovar')) ?></li>
  <li id="fwp3"><span class="fwn">3</span><span class="fwic">⇄</span><?= h(t('Entrar')) ?></li>
</ol>
<?php // 2.156: RECOLLIR de l'FTP (com FACWIN «Recollir dades FTP») ?>
<?php // 2.262 (30/11/2026, l'usuari, marcat en negre a la captura: «la casilla negra no se ha de ver»): s'amaga (el codi hi queda) ?>
<fieldset class="caixeta fwrebre" hidden style="display:none"><legend><b><?= icona_f('ftp', 16) ?> <?= h(t('Rebre de les botigues (FTP)')) ?></b></legend>
  <div class="fwfila"><button type="button" class="boto" id="fwrec">⬇ <?= h(t('Recollir')) ?></button><button type="button" class="boto" id="fwrecins">⬇⇄ <?= h(t('Recollir i instal·lar')) ?></button>
   <span class="mut"><?= h(t('Es baixen els paquets que les caixes han deixat a l\'FTP')) ?> (<?= h(fw_ftp_cfg()['carpeta'] ?: '/CENTRAL') ?>) <?= h(t('(de l\'FTP només es llegeix, no s\'esborra res)')) ?></span></div>
</fieldset>
<?php // 2.265 (30/11/2026, l'usuari: «a Recollir: marques com reculls, d'Internet o de la xarxa, i després Acceptar; marques els arxius que t'arriben
      // i per entrar desmarques el que no t'interessa i només entren els marcats; si la informació està repetida preguntes si s'ha de matxacar o només dades noves») ?>
<div class="fwori">
  <b><?= h(t('D\'on es recull?')) ?></b>
  <label class="k"><input type="radio" name="fwori" value="ftp" checked> 🌐 <?= h(t('D\'Internet (FTP)')) ?></label>
  <button type="button" class="fwtriab" id="fworiok">✔ <?= h(t('Acceptar')) ?></button>
</div>
<div id="fwrebuts"></div>
<?php // 2.263 (30/11/2026, l'usuari, marcat en vermell: «tradueix en català i deixa espai per als noms»): el botó del navegador sortia en castellà
      // («Elegir archivos / No se ha seleccionado ningún archivo») i el títol tallat: ara botó propi en català i els noms dels fitxers triats a sota ?>
<div class="fwtriaf" id="fwxar" hidden>
  <b style="white-space:nowrap"><?= h(t('Paquets de FACWIN')) ?></b>
  <input type="file" id="fwfit" accept=".mmm,.MMM" multiple hidden>
  <button type="button" class="fwtriab" onclick="document.getElementById('fwfit').click()">📂 <?= h(t('Triar fitxers')) ?></button>
  <span class="mut"><?= h(t('Són a Google Drive › Fleca360drive: FAC')) . h(empresa_actual()) ?>-….MMM</span>
  <div id="fwfitnoms" class="fwfitnoms"><?= h(t('Cap fitxer triat')) ?></div>
</div>
<style>.fwtriaf{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;margin:8px 0}.fwtriaf[hidden]{display:none}.fwtriab{background:linear-gradient(#fff,#ece6d7);color:#000;border:1px solid #9c9583;border-radius:8px;padding:5px 14px;font-weight:700;cursor:pointer}
 .fwfitnoms{flex-basis:100%;min-height:24px;padding:4px 8px;border:1px dashed #c9a46b;border-radius:6px;color:#000;font-size:14px}.fwfitnoms label{display:block;font-family:ui-monospace,monospace;word-break:break-all;margin:2px 0}
 .fwori{display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;margin:10px 0;padding:8px 12px;border:2px solid #c9a46b;border-radius:10px;background:#fffaf0;color:#000}
 .fwori label{font-size:16px}#fwrebuts{margin:6px 0}.fwori[hidden],#fwrebuts[hidden]{display:none}</style>
<div class="fwfila">
  <label class="c"><span><?= h(t('Des de la data')) ?></span><input type="date" id="fwdes"></label>
  <label class="c"><span><?= h(t('Any del paquet')) ?></span><input type="number" id="fwany" min="1990" max="2100" style="width:9ch" value="<?= any_actual() ?>"></label>
  <button type="button" id="fwmirar" class="boto"><?= h(t('Mirar què falta')) ?></button>
  <button type="button" id="fwtraspas" class="boto fwtraspas" disabled title="<?= h(t('Primer cal mirar què falta')) ?>">⇄ <?= h(t('Traspassar')) ?></button><?php // 2.75 (l'usuari: «no tendría de poner letrero de traspasar») ?>
  <span id="fwestat" class="fwestat" aria-live="polite"></span>
</div>
<p class="nota"><?= h(t('Només entra el que falta: el que ja hi és (mateixa clau) no es toca. Albarans, factures, diari i la resta de documents: només des de la data (buida = tots). Clients, articles i la resta de fitxers: tots els que falten.')) ?></p>
<div id="fwfets"></div><style>.fwfet{display:inline-block;margin:4px 8px 4px 0;padding:8px 16px;border-radius:8px;background:#c8f0cc;border:2px solid #2e7d32;color:#000;font-weight:700;font-size:16px}</style>
<div id="fwllista" class="fwllista"></div>
</form>
<script>
(function () {
  var f = document.getElementById('fitxa'), csrf = f.dataset.csrf, fit = document.getElementById('fwfit'), est = document.getElementById('fwestat'), ll = document.getElementById('fwllista');
  var paquets = [], nId = 0;   // [{nom, taules:[...]}]
  // 2.71 (l'usuari ha de poder deixar fora taules que ha tocat a fleca360: plantilles, predefinits...): casella per taula
  ll.addEventListener('change', function (ev) { var c = ev.target.closest('.fwtria'); if (!c) return; paquets.forEach(function (p) { p.taules.forEach(function (t) { if (t.id === +c.dataset.id) t.no = !c.checked; }); }); pinta(); });
  var T = <?= json_encode(['puja' => t('Pujant'), 'obre' => t('Obrint'), 'mira' => t('Mirant'), 'entra' => t('Entrant'), 'fet' => t('Fet'), 'cap' => t('Tria primer els paquets.'), 'aldia' => t('Al dia'), 'res' => t('No falta res.'), 'segur' => t('S\'entraran %s files que falten. Continuar?'), 'error' => t('Error'),
            'renum' => t('Hi ha %s apunts de FACWIN amb un número que a fleca360 ja és d\'un altre apunt (fet aquí). Entrar-los amb un número nou?'), 'difap' => t('apunts amb el número ocupat'), 'rep' => t('repetides')], JSON_UNESCAPED_UNICODE) ?>;
  var post = function (dades) { var fd = new FormData(); fd.append('csrf', csrf); Object.keys(dades).forEach(function (k) { fd.append(k, dades[k]); });
    return fetch('facwin.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().catch(function () { return { error: 'HTTP ' + r.status }; }); }).then(function (j) { if (j.error) throw new Error(j.error); return j; }); };
  var avisa = function (m, err) { est.textContent = m; est.className = 'fwestat' + (err ? ' err' : ''); };
  // 2.72: passos 1 2 3 (verd quan està fet) i botons inactius mentre treballa
  var pasAra = 1;
  var pas = function (n) { pasAra = n; for (var i = 1; i <= 3; i++) { var li = document.getElementById('fwp' + i); li.classList.toggle('fet', i < n || n > 3); li.classList.toggle('actiu', i === n); } var bt = document.getElementById('fwtraspas'); if (bt) bt.disabled = n !== 3; };
  var ocupat = function (b) {
    f.classList.toggle('fwocupat', b); est.classList.toggle('treballa', b);
    ['fwfit', 'fwdes', 'fwany', 'fwmirar', 'fwentrar', 'fwtraspas'].forEach(function (id) { var e = document.getElementById(id); if (e) e.disabled = b; });
    ll.querySelectorAll('.fwtria').forEach(function (c) { c.disabled = b; });
    document.getElementById('fwtraspas').disabled = b || pasAra !== 3;   // només quan ja s'ha comprovat i falta alguna cosa
    document.querySelectorAll('.feines a.fb').forEach(function (a) { a.classList.toggle('fwbloc', b); });
  };
  document.querySelectorAll('.feines a.fb').forEach(function (a) { a.addEventListener('click', function (ev) { if (a.classList.contains('fwbloc')) ev.preventDefault(); }); });
  ['fwdes', 'fwany'].forEach(function (id) { document.getElementById(id).addEventListener('change', function () { if (paquets.length) pas(2); }); });
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  function pinta() {
    var h = '';
    // 2.70 (l'usuari: «no sé si están todas las filas»): a dalt les taules on falta alguna cosa (les que més), després les que ja estan bé
    // i, plegades al final, les que no es passen
    var cap = '<thead><tr><th title="' + <?= json_encode(t('Entrar')) ?> + '">✓</th><th>Fitxer</th><th>Taula</th><th class="n">Al paquet</th><th class="n">Des de la data</th><th class="n">Falten</th><th class="n">Entrades</th><th>Estat</th></tr></thead>';
    var fila = function (t) { return '<tr class="' + (t.desti ? (t.falten ? 'fwfalta' : '') : 'fwsalta') + (t.no ? ' fwno' : '') + '"><td>' + (t.desti && (t.falten || t.difap || t.rep) ? '<input type="checkbox" class="fwtria" data-id="' + t.id + '"' + (t.no ? '' : ' checked') + ' title="' + <?= json_encode(t('Entrar aquesta taula')) ?> + '">' : '') + '</td><td>' + esc(t.nom) + '</td><td>' + esc(t.desti || '') + (t.doc ? ' <small>(doc.)</small>' : '') + '</td><td class="n">' + t.files + '</td><td class="n">' + (t.filtrades == null ? '' : t.filtrades) + '</td><td class="n"><b>' + (t.falten == null ? '' : t.falten) + '</b></td><td class="n">' + (t.entrades == null ? '' : t.entrades) + '</td><td>' + (!t.desti ? esc(t.motiu) : t.estat === 'fet' ? '<span class="fwok">⇄ ' + esc(T.fet) + '</span>' : t.estat === 'aldia' ? '<span class="fwok">✔ ' + esc(T.aldia) + '</span>' : esc(t.estat || '')) + (t.difap ? ' <b style="color:#b45309">⚠ ' + t.difap + ' ' + esc(T.difap) + '</b>' : '') + (t.rep ? ' <span style="color:#b45309">⟳ ' + t.rep + ' ' + esc(T.rep) + '</span>' : '') + '</td></tr>'; };
    paquets.forEach(function (p) {
      var bones = p.taules.filter(function (t) { return t.desti; }), salta = p.taules.filter(function (t) { return !t.desti; });
      var falta = bones.filter(function (t) { return t.falten; }).sort(function (a, b) { return b.falten - a.falten; });
      var resta = bones.filter(function (t) { return !t.falten; });
      var tot = falta.reduce(function (s, t) { return s + t.falten; }, 0), ent = bones.reduce(function (s, t) { return s + (t.entrades || 0); }, 0);
      h += '<h3>' + esc(p.nom) + (p.botiga != null ? ' · ' + <?= json_encode(t('Botiga')) ?> + ' ' + p.botiga : '') + '<small class="fwresum"> · ' + bones.length + ' ' + <?= json_encode(t('taules')) ?>
         + (falta.length ? ' · ' + <?= json_encode(t('falten')) ?> + ' ' + tot + ' ' + <?= json_encode(t('files en')) ?> + ' ' + falta.length : '') + (ent ? ' · ' + <?= json_encode(t('entrades')) ?> + ' ' + ent : '') + '</small></h3>';
      h += '<div class="rej"><table>' + cap + '<tbody>' + falta.map(fila).join('') + resta.map(fila).join('') + '</tbody></table></div>';
      if (salta.length) h += '<details class="fwsaltades"><summary>' + <?= json_encode(t('No es passen')) ?> + ' (' + salta.length + ')</summary><div class="rej"><table>' + cap + '<tbody>' + salta.map(fila).join('') + '</tbody></table></div></details>';
    });
    ll.innerHTML = h;
  }
  // 2.265: DE LA XARXA: els fitxers triats surten amb casella (marcats); «⇄ Entrar els marcats» puja i obre només els marcats i mira què falta
  var fn = document.getElementById('fwfitnoms');
  fit.addEventListener('change', function () {
    var fs = Array.prototype.slice.call(fit.files || []);
    if (!fs.length) { fn.textContent = <?= json_encode(t('Cap fitxer triat'), JSON_UNESCAPED_UNICODE) ?>; return; }
    fn.innerHTML = '<label><input type="checkbox" id="fwxall" checked> <b>' + <?= json_encode(t('Tots'), JSON_UNESCAPED_UNICODE) ?> + ' (' + fs.length + ')</b></label>'
      + fs.map(function (x, i) { return '<label><input type="checkbox" class="fwxf" value="' + i + '" checked> ' + esc(x.name) + ' <small>(' + Math.ceil(x.size / 1024) + ' KB)</small></label>'; }).join('')
      + '<p class="fwfila"><button type="button" class="boto" id="fwxent">⇄ ' + <?= json_encode(t('Entrar els marcats'), JSON_UNESCAPED_UNICODE) ?> + '</button></p>';
  });
  fn.addEventListener('change', function (e) { if (e.target.id === 'fwxall') fn.querySelectorAll('.fwxf').forEach(function (c) { c.checked = e.target.checked; }); });
  fn.addEventListener('click', function (e) { if (!e.target.closest('#fwxent')) return;
    var tria = [].map.call(fn.querySelectorAll('.fwxf:checked'), function (c) { return fit.files[+c.value]; });
    if (!tria.length) { avisa(T.cap, true); return; }
    pujaFitxers(tria);
  });
  // 1. Pujar i obrir cada paquet triat
  async function pujaFitxers(llf) {
    paquets = []; ll.innerHTML = ''; pas(1); if (!llf.length) return; ocupat(true);
    try {
      for (var i = 0; i < llf.length; i++) {
        var fl = llf[i], tros = 1024 * 1024, n = Math.max(1, Math.ceil(fl.size / tros));
        for (var k = 0; k < n; k++) { avisa(T.puja + ' ' + fl.name + ' ' + Math.round((k + 1) * 100 / n) + '%'); await post({ a: 'pujar', nom: fl.name, part: k, total: n, dades: fl.slice(k * tros, (k + 1) * tros) }); }
        avisa(T.obre + ' ' + fl.name + '…');
        var j = await post({ a: 'obrir', nom: fl.name });
        if (j.pregunta) {   // 2.112: paquet d'una altra empresa: ho diu i pregunta (No = aquest paquet es deixa)
          ocupat(false); var si = window.erpPregunta ? await window.erpPregunta(j.pregunta) : confirm(j.pregunta); ocupat(true);
          if (!si) { avisa(fl.name + ': ' + <?= json_encode(t('no s\'entra (és d\'una altra empresa).')) ?>); continue; }
          j = await post({ a: 'obrir', nom: fl.name, forcar: 1 });
        }
        document.getElementById('fwany').value = j.any;
        j.taules.forEach(function (t) { t.id = ++nId; }); paquets.push({ nom: fl.name, botiga: j.botiga, taules: j.taules }); pinta();
      }
      if (paquets.length) { avisa(''); pas(2); }
    } catch (e) { avisa(T.error + ': ' + e.message, true); ocupat(false); return; }
    ocupat(false);
    if (paquets.length) document.getElementById('fwmirar').click();   // 2.265: es mira què falta i s'atura (es desmarca el que no interessa)
  }
  // 2.265: D'ON ES RECULL + Acceptar: Internet (FTP) → es recullen de l'FTP i surt la llista marcada; xarxa → es trien els fitxers
  document.getElementById('fworiok').addEventListener('click', function () {
    var o = (document.querySelector('input[name="fwori"]:checked') || {}).value || 'ftp';
    document.getElementById('fwxar').hidden = o !== 'xar'; document.getElementById('fwrebuts').hidden = o !== 'ftp';
    if (o === 'xar') fit.click(); else recollir(false);
  });
  // ---- 2.156: paquets recollits de l'FTP (carpeta RECIBIR de l'empresa): llista, instal·lar els marcats, anul·lar ----
  var rb = document.getElementById('fwrebuts');
  function pintaRebuts(l) {
    if (!l || !l.length) { rb.innerHTML = '<p class="mut">' + <?= json_encode(t('No ha arribat cap paquet. Tria d\'on es recull i prem Acceptar.')) ?> + '</p>'; return; }
    rb.innerHTML = '<div class="rej"><table><thead><tr><th><input type="checkbox" id="fwrball" checked></th><th>' + <?= json_encode(t('Paquet')) ?> + '</th><th>' + <?= json_encode(t('Botiga')) ?> + '</th><th>' + <?= json_encode(t('Data')) ?> + '</th><th class="n">KB</th></tr></thead><tbody>'
      + l.map(function (x) { return '<tr><td><input type="checkbox" class="fwrb" value="' + esc(x.nom) + '" checked></td><td>' + esc(x.nom) + '</td><td>' + (x.botiga == null ? '' : x.botiga) + '</td><td>' + esc(x.data) + '</td><td class="n">' + Math.ceil(x.mida / 1024) + '</td></tr>'; }).join('')
      + '</tbody></table></div><div class="fwfila"><button type="button" class="boto" id="fwrbins">⇄ ' + <?= json_encode(t('Entrar els marcats')) ?> + '</button><button type="button" class="boto sec" id="fwrbanul">✖ ' + <?= json_encode(t('Anul·lar els marcats')) ?> + '</button></div>';
  }
  var marcats = function () { return [].map.call(rb.querySelectorAll('.fwrb:checked'), function (c) { return c.value; }); };
  async function instalaRebuts(noms) {
    if (!noms.length) { avisa(T.cap, true); return; }
    paquets = []; ll.innerHTML = ''; pas(1); ocupat(true);
    try {
      for (var nom of noms) {
        avisa(T.obre + ' ' + nom + '…');
        await post({ a: 'rec_agafar', nom: nom });
        var j = await post({ a: 'obrir', nom: nom });
        document.getElementById('fwany').value = j.any;
        j.taules.forEach(function (t) { t.id = ++nId; }); paquets.push({ nom: nom, botiga: j.botiga, taules: j.taules, rebut: true }); pinta();
      }
      document.getElementById('fwdes').value = '';   // paquet de caixa: tot el que porta
      avisa(''); pas(2);
    } catch (e) { avisa(T.error + ': ' + e.message, true); ocupat(false); return; }
    ocupat(false);
    // (l'usuari: «al recibir sale el selector de lo que llega y eliges lo que quieres entrar»): es mira què falta i s'atura;
    // a la llista es desmarquen les taules que no s'han d'entrar i es prem ⇄ Traspassar
    document.getElementById('fwmirar').click();
  }
  rb.addEventListener('change', function (e) { if (e.target.id === 'fwrball') rb.querySelectorAll('.fwrb').forEach(function (c) { c.checked = e.target.checked; }); });
  rb.addEventListener('click', async function (e) {
    if (e.target.closest('#fwrbins')) instalaRebuts(marcats());
    if (e.target.closest('#fwrbanul')) {
      var n = marcats(); if (!n.length) return;
      var si = window.erpPregunta ? await window.erpPregunta(<?= json_encode(t('Anul·lar (esborrar) els paquets marcats? No s\'instal·laran.')) ?>) : confirm('?'); if (!si) return;
      try { var j; for (var x of n) j = await post({ a: 'rec_anul', nom: x }); pintaRebuts(j.llista); } catch (er) { avisa(T.error + ': ' + er.message, true); }
    }
  });
  async function recollir(instal) {
    ocupat(true); avisa(<?= json_encode(t('Connectant amb l\'FTP…')) ?>);
    try {
      var j = await post({ a: 'rec_ftp' }); pintaRebuts(j.llista);
      avisa((j.fets.length ? <?= json_encode(t('Recollits')) ?> + ': ' + j.fets.length : <?= json_encode(t('No hi ha cap paquet nou a l\'FTP.')) ?>) + (j.errs.length ? ' · ✗ ' + j.errs.join(', ') : ''), !!j.errs.length);
      ocupat(false);
      if (instal && j.fets.length) await instalaRebuts(j.fets);
    } catch (e) { avisa(T.error + ': ' + e.message, true); ocupat(false); }
  }
  document.getElementById('fwrec').addEventListener('click', function () { recollir(false); });
  document.getElementById('fwrecins').addEventListener('click', function () { recollir(true); });
  post({ a: 'rec_llista' }).then(function (j) { pintaRebuts(j.llista); }).catch(function () {});
  // 2 i 3. Mirar (no canvia res) o entrar el que falta, taula per taula i a trossos
  // 2.114: t.dif / t.difap = línies / apunts de FACWIN amb un número que a fleca360 ja és d'un altre apunt (renum = entrar-los amb número nou)
  async function recorre(accio, renum, sobre) {
    if (!paquets.length) { avisa(T.cap, true); return 0; }
    var des = document.getElementById('fwdes').value, any = document.getElementById('fwany').value, suma = 0;
    var fets = document.getElementById('fwfets'); if (accio === 'entrar') fets.innerHTML = '';
    for (var p of paquets) { var sumaP = 0; for (var t of p.taules) {
      if (!t.desti) continue;
      if (accio === 'entrar' && ((!t.falten && !(renum && t.dif) && !(sobre && t.rep)) || t.no)) continue;   // 2.71: les taules desmarcades no entren · 2.265: matxacar
      t.filtrades = 0; t.falten = 0; t.dif = 0; t.difap = 0; t.rep = 0; if (accio === 'entrar') t.entrades = 0; t.estat = '…'; pinta();
      var off = 0, fi = false;
      while (!fi) {
        avisa((accio === 'entrar' ? T.entra : T.mira) + ' ' + t.nom + (off ? ' (' + off + ')' : '') + '…');
        var j = await post({ a: accio, nom: p.nom, f: t.f, des: des, any: any, off: off, renum: renum ? 1 : 0, sobre: sobre ? 1 : 0 });
        t.filtrades += j.filtrades; t.falten += j.falten; t.rep += j.rep || 0; t.dif += j.dif || 0; t.difap += j.difap || 0; if (accio === 'entrar') t.entrades += j.entrades + (j.actualitzades || 0); off = j.off || 0; fi = !!j.fi;
      }
      t.estat = accio === 'entrar' ? 'fet' : (t.falten || t.dif || t.rep ? '' : 'aldia'); suma += accio === 'entrar' ? t.entrades : t.falten + (t.dif || 0) + (t.rep || 0); if (accio === 'entrar') sumaP += t.entrades; pinta();
    }
      // 2.294 (01/12/2026, l'usuari: «ha de avisar cada tienda que hace, poner un letrero: ya está en verde tienda 2»)
      if (accio === 'entrar') { var dv = document.createElement('div'); dv.className = 'fwfet';
        dv.textContent = '✔ ' + <?= json_encode(t('Ja està'), JSON_UNESCAPED_UNICODE) ?> + ': ' + (p.botiga != null ? <?= json_encode(t('Botiga'), JSON_UNESCAPED_UNICODE) ?> + ' ' + p.botiga : p.nom) + ' · ' + sumaP + ' ' + <?= json_encode(t('files entrades'), JSON_UNESCAPED_UNICODE) ?>;
        fets.appendChild(dv); }
    }
    return suma;
  }
  document.getElementById('fwmirar').addEventListener('click', async function () {
    if (!paquets.length) { avisa(T.cap, true); return; } ocupat(true);
    try { var s = await recorre('mirar'), fa = 0, re = 0; paquets.forEach(function (p) { p.taules.forEach(function (t) { fa += t.falten || 0; re += t.rep || 0; }); });
      avisa(s ? fa + ' ' + <?= json_encode(t('files falten')) ?> + (re ? ' · ' + re + ' ' + T.rep : '') : T.res); pas(s ? 3 : 4); } catch (e) { avisa(T.error + ': ' + e.message, true); }
    ocupat(false);
  });
  document.getElementById('fwtraspas').addEventListener('click', function () { document.getElementById('fwentrar').click(); });
  // 2.265: quadre «informació repetida»: true = matxacar, false = només noves, null = cancel·lar
  function triaRepetides(n) {
    return new Promise(function (ok) {
      var d = document.createElement('dialog'); d.className = 'dpregunta';
      d.innerHTML = '<p><b>⚠ ' + esc(<?= json_encode(t('Informació repetida'), JSON_UNESCAPED_UNICODE) ?>) + '</b></p><p>' + n + ' ' + esc(<?= json_encode(t('files del paquet ja hi són (mateixa clau). Què en fem?'), JSON_UNESCAPED_UNICODE) ?>) + '</p>'
        + '<div class="botons" style="flex-wrap:wrap"><button type="button" data-v="0">✚ ' + esc(<?= json_encode(t('Només dades noves'), JSON_UNESCAPED_UNICODE) ?>) + '</button>'
        + '<button type="button" data-v="1" style="background:#ffd6d1;color:#000;border:2px solid #b3261e">⟳ ' + esc(<?= json_encode(t('Matxacar (posar les del paquet)'), JSON_UNESCAPED_UNICODE) ?>) + '</button>'
        + '<button type="button" class="sec" data-v="x">' + esc(<?= json_encode(t('Cancel·lar'), JSON_UNESCAPED_UNICODE) ?>) + '</button></div>'
        + '<p class="mut" style="font-size:13px">' + esc(<?= json_encode(t('El diari (apunts) no es matxaca mai: només entren els apunts nous.'), JSON_UNESCAPED_UNICODE) ?>) + '</p>';
      var fi = function (v) { d.close(); d.remove(); ok(v); };
      d.addEventListener('click', function (e) { var b = e.target.closest('button[data-v]'); if (b) fi(b.dataset.v === 'x' ? null : b.dataset.v === '1'); });
      d.addEventListener('cancel', function (e) { e.preventDefault(); fi(null); });
      document.body.appendChild(d); d.showModal();
    });
  }
  document.getElementById('fwentrar').addEventListener('click', async function () {
    if (!paquets.length) { avisa(T.cap, true); return; } ocupat(true);
    try {
      var s = 0, mirat = paquets.length && paquets.every(function (p) { return p.taules.every(function (t) { return !t.desti || t.falten != null; }); });
      if (!mirat) { await recorre('mirar'); pas(3); }
      var difAp = 0, difL = 0, rep = 0; paquets.forEach(function (p) { p.taules.forEach(function (t) { if (!t.no && t.desti) { s += t.falten || 0; difAp += t.difap || 0; difL += t.dif || 0; rep += t.rep || 0; } }); });
      if (!s && !difAp && !rep) { avisa(T.res); pas(4); ocupat(false); return; }
      var pregunta = window.erpPregunta || function (x) { return Promise.resolve(confirm(x)); };
      ocupat(false);
      var renum = false;
      if (difAp) renum = await pregunta(T.renum.replace('%s', difAp));   // 2.114
      if (renum) s += difL;
      // 2.265 (l'usuari): informació repetida → «Matxacar» (s'actualitzen amb el que porta el paquet) o «Només dades noves»
      var sobre = false;
      if (rep) {
        var r = await triaRepetides(rep); if (r === null) return;
        sobre = r; if (sobre) s += rep;
      }
      if (!s) { avisa(T.res); pas(4); return; }
      if (!sobre) { var si = await pregunta(T.segur.replace('%s', s)); if (!si) return; }
      ocupat(true);
      var e = await recorre('entrar', renum, sobre);
      for (var p of paquets) await post({ a: 'fet', nom: p.nom, resum: e + ' files · des de ' + (document.getElementById('fwdes').value || 'tot') });
      var rl = null; for (var p2 of paquets) if (p2.rebut) rl = (await post({ a: 'rec_fet', nom: p2.nom })).llista;   // 2.156: instal·lat → fora de la llista
      if (rl) pintaRebuts(rl);
      avisa(<?= json_encode(t('Entrades')) ?> + ': ' + e); pas(4);
    } catch (e) { avisa(T.error + ': ' + e.message, true); }
    ocupat(false);
  });
})();
</script>
<?php finestra_fi(); foot();
