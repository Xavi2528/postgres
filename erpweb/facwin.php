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
require __DIR__ . '/inc/facwin_taules.php';   // 2.307: FW_SALTA, FW_DOCS, FW_DATES, FW_TRAS, fw_desti, fw_clau, fw_falten
require_once __DIR__ . '/inc/credits.php';   // 2.789.7: crèdits cobrats que sortien pendents
require_once __DIR__ . '/inc/facwin_preus.php';   // 2.775: carpeta «Només preus»
require_once __DIR__ . '/inc/facwin_sobra.php';   // 2.629: albarans i línies que ja no són a FACWIN

$api = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
// 2.692: la pantalla tria la base on entra el paquet: MariaDB ('mysql') o PostgreSQL ('pgsql'). Sense triar, la de config.local.php.
if ($api && in_array((string)($_POST['motor'] ?? ''), ['mysql', 'pgsql'], true)) $GLOBALS['F360_MOTOR'] = (string)$_POST['motor'];
require_login($api);
$dirBase = __DIR__ . '/data/facwin';
$dir = $dirBase . '/' . substr(hash('sha256', session_id() . '|' . empresa_actual()), 0, 24);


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

// ---- 2.589 (08/12/2026, l'usuari: l'amortització de setembre sortia dues vegades a Pèrdues i Guanys): un apunt CANVIAT a FACWIN després del traspàs
//      (mateix número, un altre import) es prenia per un apunt diferent i entrava amb un número nou, sense treure el vell.
//      Ara cada apunt amb el mateix número i dades diferents s'ensenya (el d'aquí i el de FACWIN) i es tria: canviar-lo, és un altre (número nou) o deixar-lo.
function fw_renum_taula(): void { ex('CREATE TABLE IF NOT EXISTS fw_renum (`any` SMALLINT NOT NULL, orig VARCHAR(12) NOT NULL, nova VARCHAR(12) NOT NULL, creat DATETIME NULL, PRIMARY KEY (`any`, orig))'); }
/** Número de FACWIN => número a fleca360, dels apunts que van entrar amb un número nou. */
function fw_renum_mapa(int $any, array $claus): array {
    $map = []; foreach (array_chunk($claus, 500) as $cb) foreach (q('SELECT orig, nova FROM fw_renum WHERE `any` = ? AND orig IN (' . implode(',', array_fill(0, count($cb), '?')) . ')', array_merge([$any], $cb)) as $r) $map[(string)$r['orig']] = (string)$r['nova'];
    return $map;
}
/** Els apunts demanats, sencers, tal com són al paquet: clau => línies. */
function fw_apunts_paquet(string $rf, array $claus, int $any, array $cols): array {
    $vol = array_fill_keys($claus, true); $o = []; $off = 0;
    do {
        [$fs, $tot] = fw_px_files($rf, $off, 4000); $off += count($fs);
        foreach ($fs as $f) { $k = (string)($f['lin_clave'] ?? ''); if ($k === '' || !isset($vol[$k])) continue; $f['any'] = $any; $o[$k][(int)($f['lin_num'] ?? 0)] = array_intersect_key($f, $cols); }
    } while ($fs && $off < $tot);
    foreach ($o as $k => $x) { ksort($x); $o[$k] = array_values($x); }
    return $o;
}
/** Els apunts demanats, sencers, tal com són a la base: clau => línies. */
function fw_apunts_base(int $any, array $claus): array {
    $o = []; foreach (array_chunk($claus, 500) as $cb) foreach (q('SELECT * FROM diario WHERE `any` = ? AND lin_clave IN (' . implode(',', array_fill(0, count($cb), '?')) . ') ORDER BY lin_clave, lin_num', array_merge([$any], $cb)) as $r) $o[(string)$r['lin_clave']][] = $r;
    return $o;
}
/** Proposta: 'can' (segur que és el mateix apunt, canviat) · 'alt' (no s'assemblen) · '' (dubtós: ho ha de triar l'usuari). */
function fw_apunt_proposta(array $aqui, array $fw): string {
    $txt = fn($l, $i) => mb_strtoupper(trim((string)($l[$i]['lin_des'] ?? ''))); $cta = fn($l) => array_unique(array_map(fn($x) => trim((string)($x['lin_cta'] ?? '')), $l));
    $deure = fn($l) => round(array_sum(array_map(fn($x) => (float)($x['lin_deb'] ?? 0), $l)), 2);
    $data = substr((string)($aqui[0]['lin_fec'] ?? ''), 0, 10) === substr((string)($fw[0]['lin_fec'] ?? ''), 0, 10);
    if (!$data && abs($deure($aqui) - $deure($fw)) >= 0.005) return 'alt';
    $a = $cta($aqui); $b = $cta($fw); $comuns = count(array_intersect($a, $b));
    if (!$comuns) return 'alt';
    return $txt($aqui, 0) === $txt($fw, 0) && $txt($aqui, 1) === $txt($fw, 1) && $comuns === min(count($a), count($b)) ? 'can' : '';
}
/** Un apunt d'un període o d'un exercici tancat no es canvia. */
function fw_apunt_tancat(int $any, array $linies): bool {
    static $fi = null; $fi ??= (string)(ficha_empresa()['g_fec'] ?? '');
    if (in_array($any, array_map('intval', anys_tancats()), true)) return true;
    if ($fi !== '') foreach ($linies as $l) if (!empty($l['lin_fec']) && substr((string)$l['lin_fec'], 0, 10) <= substr($fi, 0, 10)) return true;
    return false;
}
/** 2.590 (08/12/2026, l'usuari: llista dels apunts que ja han entrat dues vegades abans de la 2.589). Només consulta.
 *  segurs / dubtosos: un apunt de FACWIN que va entrar amb número nou i s'assembla al que ja hi havia amb el seu número.
 *  iguals: apunts amb la mateixa data, subcomptes i imports (pot ser correcte: dos ingressos iguals el mateix dia). */
function fw_repetits(int $any): array {
    fw_renum_taula();
    $veu = fn(array $ls) => veu_serie() || !array_filter($ls, fn($l) => (string)($l['lin_ser'] ?? '') === SERIE_PRIVADA);
    $curt = fn(string $k, array $ls) => ['k' => $k, 'l' => array_map(fn($l) => ['fec' => substr((string)($l['lin_fec'] ?? ''), 0, 10), 'cta' => (string)($l['lin_cta'] ?? ''), 'des' => (string)($l['lin_des'] ?? ''), 'deb' => round((float)($l['lin_deb'] ?? 0), 2), 'hab' => round((float)($l['lin_hab'] ?? 0), 2)], $ls)];
    $o = ['segurs' => [], 'dubtosos' => [], 'iguals' => []]; $vist = [];
    $ren = q('SELECT orig, nova FROM fw_renum WHERE `any` = ? ORDER BY creat, orig', [$any]);
    $b = fw_apunts_base($any, array_values(array_unique(array_merge(array_column($ren, 'orig'), array_column($ren, 'nova')))));
    foreach ($ren as $r) {
        $v = $b[(string)$r['orig']] ?? []; $n = $b[(string)$r['nova']] ?? []; if (!$v || !$n || !$veu($v) || !$veu($n)) continue;
        $p = fw_apunt_proposta($v, $n); if ($p === 'alt') continue;
        $o[$p === 'can' ? 'segurs' : 'dubtosos'][] = [$curt((string)$r['orig'], $v), $curt((string)$r['nova'], $n)]; $vist[$r['orig'] . '|' . $r['nova']] = true;
    }
    ex('SET SESSION group_concat_max_len = 1000000');   // un apunt llarg no es pot tallar: sortirien iguals dos que no ho són
    $gs = q("SELECT GROUP_CONCAT(k ORDER BY doc SEPARATOR ',') ks FROM (SELECT lin_clave k, MIN(lin_doc) doc, MIN(lin_ser) ser,
                MD5(GROUP_CONCAT(CONCAT_WS('|', COALESCE(CONCAT(lin_fec), ''), COALESCE(lin_cta, ''), ROUND(COALESCE(lin_deb, 0), 2), ROUND(COALESCE(lin_hab, 0), 2)) ORDER BY lin_cta, lin_deb, lin_hab SEPARATOR ';')) sig
                FROM diario WHERE `any` = ? AND COALESCE(lin_tip, 0) NOT IN (9, 10, 11) GROUP BY lin_clave HAVING SUM(ABS(COALESCE(lin_deb, 0)) + ABS(COALESCE(lin_hab, 0))) > 0) x
             GROUP BY ser, sig HAVING COUNT(*) > 1 ORDER BY MIN(doc)", [$any]);
    $ks = array_map(fn($g) => explode(',', (string)$g['ks']), $gs); $b = $ks ? fw_apunts_base($any, array_merge(...$ks)) : [];
    foreach ($ks as $g) {
        if (count($g) === 2 && (isset($vist[$g[0] . '|' . $g[1]]) || isset($vist[$g[1] . '|' . $g[0]]))) continue;
        $x = []; foreach ($g as $k) if (!empty($b[$k]) && $veu($b[$k])) $x[] = $curt($k, $b[$k]);
        if (count($x) > 1) $o['iguals'][] = $x;
    }
    return $o;
}
function fw_apunt_posa(array $linies, string $clau): int {
    $n = 0;
    foreach ($linies as $l) {
        $l['lin_clave'] = $clau; $l['lin_doc'] = (int)preg_replace('/\D/', '', $clau); $cs = array_keys($l);
        $n += ex('INSERT INTO diario (' . implode(',', array_map(fn($c) => "`$c`", $cs)) . ') VALUES (' . implode(',', array_fill(0, count($cs), '?')) . ')', array_values($l));
    }
    return $n;
}

// ---- 2.155 (28/11/2026, l'usuari: «tendríamos de poner una carpeta que sea conectar con facwin, un icono para poner la conexión TPV del FACWIN,
//      que es la ficha de FTP»; «solo la ficha FTP»; «los mismos datos que el TPV»): la mateixa fitxa que la caixa
//      (Funcions › Gestió › Comunicacions › Configuració FTP, tpvweb/internet.php), guardada al mateix fitxer tpvweb/data/ftp.php.
const FW_FTP_DEF = ['tienda' => '', 'host' => '', 'puerto' => 21, 'usuario' => '', 'clave' => '', 'carpeta' => '/CENTRAL', 'pasivo' => true, 'ftps' => false, 'auto' => true, 'proxy' => false, 'proxy_host' => '', 'carpeta_rebre' => '/TPVWIN', 'fw_botigues' => []];   // 2.713: fw_botigues = el SÍ/NO de cada botiga (Caixa › Connexió amb FACWIN), es conserva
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
        $c = fw_ftp_cfg(); $abans = $c;
        $c = array_replace($c, [
            'host' => (string)preg_replace('#^s?ftp://#i', '', rtrim(trim((string)($_POST['host'] ?? '')), '/')),
            'usuario' => trim((string)($_POST['usuario'] ?? '')),
            'clave' => (string)($_POST['clave'] ?? '') !== '' ? (string)$_POST['clave'] : $c['clave'],   // en blanc = la que hi havia
            'puerto' => max(1, min(65535, (int)($_POST['puerto'] ?? 21) ?: 21)),
            'pasivo' => !empty($_POST['pasivo']), 'ftps' => !empty($_POST['ftps']),
            'proxy' => !empty($_POST['proxy']), 'proxy_host' => trim((string)($_POST['proxy_host'] ?? '')),
            'carpeta' => trim((string)($_POST['carpeta'] ?? '')) ?: '/CENTRAL', 'carpeta_rebre' => trim((string)($_POST['carpeta_rebre'] ?? '')) ?: '/TPVWIN',
        ]);
        if ((string)($_POST['clave'] ?? '') === '' && seg_canvi_servidor($abans, $c)) throw new RuntimeException(t('Has canviat el servidor o l\'usuari: torna a escriure la clau.'));   // 2.548
        fw_ftp_desar($c);
        registre('facwin_ftp', 'Connexió FACWIN: ' . $c['usuario'] . '@' . $c['host'] . ':' . $c['puerto']);
        // 2.259: es torna a llegir del fitxer per dir si la clau ha quedat desada de veritat
        $clauDesada = fw_ftp_cfg()['clave'] !== '';
        if ($_POST['a'] === 'ftp_provar') json_out(['ok' => 1, 'clau' => $clauDesada, 'msg' => fw_ftp_provar($c)]);
        json_out(['ok' => 1, 'clau' => $clauDesada, 'msg' => t('Desat.') . ($clauDesada ? ' ' . t('Clau desada.') : ' ' . t('Sense clau.'))]);
    } catch (Throwable $e) { json_out(['error' => $e->getMessage()], 400); }
}

// ---- 2.777: PLANTILLES D'ENCÀRRECS d'una botiga com al seu tpvwin (inc/plantilles_enc.php). «esborrar_…»: csrf_check demana la contrasenya ----
if ($api && in_array($_POST['a'] ?? '', ['plan_mirar', 'esborrar_plan'], true)) {
    csrf_check(); @set_time_limit(120); require_once __DIR__ . '/inc/plantilles_enc.php';
    try {
        $tie = (int)($_POST['botiga'] ?? 0); if ($tie < 1 || !q1('SELECT 1 x FROM t49ten WHERE em_cod = ?', [$tie])) throw new RuntimeException(t('Tria la botiga.'));
        $f = $_FILES['dades'] ?? null; if (!$f || !is_uploaded_file((string)$f['tmp_name'])) throw new RuntimeException(t('Tria el fitxer T70ENCL.DB.'));
        $nou = ple_fitxer((string)$f['tmp_name']); $n = null;
        if ($_POST['a'] === 'esborrar_plan') {
            $tria = json_decode((string)($_POST['tria'] ?? ''), true); if (!is_array($tria) || !$tria) throw new RuntimeException(t('No has marcat res.'));
            $n = ple_aplica($tie, $nou, $tria);
        }
        $c = ple_compara($tie, $nou); $l = []; foreach ($c['files'] as $k => $x) $l[] = array_merge([$k], $x);
        json_out(['ok' => 1, 'n' => $n, 'files' => $l, 'iguals' => $c['iguals'], 'aqui' => $c['aqui'], 'alla' => $c['alla']]);
    } catch (Throwable $e) { error_log('erpweb facwin plantilles: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400); }
}

if ($api && ($_POST['a'] ?? '') === 'repetits') {   // 2.590: carpeta «Apunts repetits» (només consulta)
    csrf_check(); @set_time_limit(120);
    try { json_out(['ok' => 1, 'any' => any_actual()] + fw_repetits(any_actual())); }
    catch (Throwable $e) { error_log('erpweb facwin repetits: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400); }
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
                // 2.707 (13/12/2026, l'usuari: «en recoger ha de enseñar lo que llega y hemos de seleccionar lo que queremos»): mirar=1 només
                //   llista el que hi ha a l'FTP i encara no s'ha recollit (no baixa res); noms = només es baixen els marcats
                $mirar = !empty($_POST['mirar']); $nomsF = json_decode((string)($_POST['noms'] ?? ''), true); $nomsF = is_array($nomsF) ? array_flip(array_map('strval', $nomsF)) : null;
                $vist = [];
                foreach (@ftp_nlist($con, '.') ?: [] as $x) {
                    $n = basename(str_replace('\\', '/', (string)$x));
                    if (!preg_match('/^[A-Za-z0-9_-]{1,80}\.MMM$/i', $n)) continue;
                    $desti = $dirRebre . '/' . $n; $tmp = $desti . '.part';
                    if (is_file($desti) || is_file($dirRebre . '/installats/' . $n) || is_file($dirRebre . '/anul/' . $n)) continue;   // 2.289: ja recollit
                    if ($mirar) { $b = preg_match('/^[RB](\d{2})(\d{2})(\d{2})(\d{2})(\d{2})(\d{4})\.MMM$/i', $n, $m); $mf = @ftp_size($con, $n); $md = $b ? 0 : @ftp_mdtm($con, $n);
                        $vist[] = ['nom' => $n, 'mida' => max(0, (int)$mf), 'botiga' => $b ? (int)$m[1] : null, 'data' => $b ? $m[2] . '/' . $m[3] . '/' . $m[6] . ' ' . $m[4] . ':' . $m[5] : ($md > 0 ? date('d/m/Y H:i', $md) : '')]; continue; }
                    if ($nomsF !== null && !isset($nomsF[$n])) continue;
                    $mida = @ftp_size($con, $n);
                    if (!@ftp_get($con, $tmp, $n, FTP_BINARY) || ($mida > 0 && filesize($tmp) !== $mida)) { @unlink($tmp); $errs[] = $n; continue; }
                    rename($tmp, $desti);
                    // 2.289 (01/12/2026, l'usuari: «al enviar y recibir no borra ficheros del FTP» · «no se han de borrar del FTP» · «del FTP solo es
                    // lectura»): de l'FTP només es llegeix, no s'esborra mai (abans, com FACWIN, sí); el ja recollit no es torna a baixar
                    $fets[] = $n;
                }
            } finally { @ftp_close($con); }
            if ($mirar) { usort($vist, fn($x, $y) => strcmp($x['nom'], $y['nom'])); json_out(['ok' => 1, 'ftp' => $vist, 'llista' => fw_rebre_llista($dirRebre)]); }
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

// ---- 2.775: NOMÉS PREUS (inc/facwin_preus.php): paquets que FACWIN ha deixat a l'FTP per a les botigues: llista, o baixar-ne un (nom) ----
if ($api && ($_POST['a'] ?? '') === 'preus_ftp') {
    csrf_check(); @set_time_limit(300);
    try {
        if (!pot_entrar('articles.php')) throw new RuntimeException(t('No tens permís per entrar aquí.'));
        $nom = (string)($_POST['nom'] ?? ''); if ($nom === '') json_out(['ok' => 1, 'ftp' => fwp_ftp(fw_ftp_cfg())]);
        if (!preg_match('/^[A-Za-z0-9_-]{1,80}\.MMM$/i', $nom)) throw new RuntimeException(t('Nom de paquet no vàlid.'));
        if (!is_dir($dir)) mkdir($dir, 0770, true);
        fwp_ftp(fw_ftp_cfg(), $nom, $dir . '/' . $nom); json_out(['ok' => 1]);
    } catch (Throwable $e) { error_log('erpweb facwin preus ftp: ' . $e->getMessage()); json_out(['error' => $e->getMessage()], 400); }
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

// ---- 2.789: quins anys hi ha de cada botiga (per comprovar les còpies entrades): tiquets, import i Z per botiga i any ----
if ($api && ($_POST['a'] ?? '') === 'anys_hi') {
    csrf_check(); @set_time_limit(300);
    try {
        $o = []; $nb = []; try { foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $nb[(int)$r['em_cod']] = trim((string)$r['em_nom']); } catch (Throwable $e) {}
        foreach (q('SELECT tienda, `any` y, COUNT(*) n, SUM(' . tic_tot() . ') t, MIN(tpv_fec) f1, MAX(tpv_fec) f2, SUM(CASE WHEN YEAR(tpv_fec) <> `any` THEN 1 ELSE 0 END) fora FROM t21cab WHERE tienda > 0 GROUP BY tienda, `any` ORDER BY tienda, `any`') as $r)
            $o[$r['tienda'] . '|' . $r['y']] = ['b' => (int)$r['tienda'], 'nom' => $nb[(int)$r['tienda']] ?? '', 'y' => (int)$r['y'], 'n' => (int)$r['n'], 't' => round((float)$r['t'], 2), 'f1' => substr((string)$r['f1'], 0, 10), 'f2' => substr((string)$r['f2'], 0, 10), 'fora' => (int)$r['fora'], 'z' => 0];
        foreach (q('SELECT tienda, `any` y, COUNT(*) n FROM t24cie WHERE tienda > 0 AND num_fec IS NOT NULL GROUP BY tienda, `any`') as $r) if (isset($o[$r['tienda'] . '|' . $r['y']])) $o[$r['tienda'] . '|' . $r['y']]['z'] = (int)$r['n'];
        json_out(['ok' => 1, 'l' => array_values($o)]);
    } catch (Throwable $e) { error_log('erpweb facwin anys: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400); }
}

if ($api) {
    csrf_check();
    @set_time_limit(300); @ini_set('memory_limit', '512M');
    $a = (string)($_POST['a'] ?? '');
    // 2.581: si el PHP s'atura de cop (memòria, temps), la pantalla diu el motiu i la taula, no «HTTP 500»
    register_shutdown_function(function () {
        $e = error_get_last(); if (!$e || !in_array($e['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR], true)) return;
        $m = str_contains($e['message'], 'Allowed memory') ? t('El servidor s\'ha quedat sense memòria') : (str_contains($e['message'], 'Maximum execution') ? t('El servidor ha trigat massa') : t('Error del servidor'));
        while (ob_get_level()) ob_end_clean();
        if (!headers_sent()) { http_response_code(500); header('Content-Type: application/json; charset=utf-8'); }
        echo json_encode(['error' => $m . ' · ' . basename((string)($_POST['f'] ?? $_POST['nom'] ?? '')) . ' (' . basename($e['file']) . ':' . $e['line'] . ')'], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    });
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
        if ($a === 'preus_mirar' || $a === 'preus_aplicar') {   // 2.775: només els preus del paquet (mirar no canvia res)
            if (!pot_entrar('articles.php')) throw new RuntimeException(t('No tens permís per entrar aquí.'));
            if ($a === 'preus_aplicar') {
                $tria = json_decode((string)($_POST['tria'] ?? ''), true); if (!is_array($tria) || !$tria) throw new RuntimeException(t('No has marcat res.'));
                [$n, $np] = fwp_aplica($carp, $tria, $nomP, (int)($_POST['per'] ?? 0)); json_out(['ok' => 1, 'n' => $n, 'np' => $np]);
            }
            if (preg_match('/^FAC(\d+)/i', $nomP, $m) && (int)$m[1] !== (int)empresa_actual() && empty($_POST['forcar']))
                json_out(['ok' => 1, 'pregunta' => sprintf(t('Aquest paquet és de l\'empresa %s i aquesta Oficina és de l\'empresa %s.'), (int)$m[1], empresa_actual()) . "\n" . t('Continuar?')]);
            fw_mmm_extreure($ruta, $carp); $c = fwp_compara($carp, (int)($_POST['per'] ?? 0));
            $l = []; foreach ($c['canvis'] as $k => $x) $l[] = array_merge([$k], $x);
            json_out(['ok' => 1, 'canvis' => $l, 'no' => array_values($c['no']), 'tarno' => array_keys($c['tarno'])] + $c);
        }
        if ($a === 'obrir') {
            if ($esCaixa) $m = [1 => (int)empresa_actual()];   // 2.156: paquet de caixa (de la botiga del nom)
            elseif (!preg_match('/^FAC(\d+)(-TPV\d+)?-/i', $nomP, $m)) throw new RuntimeException(t('No és un paquet d\'empresa de FACWIN (FAC<empresa>-....MMM).'));
            // 2.112 (l'usuari: «si es una empresa diferente solo que lo diga, pregunta continuar sí o no»): ja no s'atura; avisa i, amb Sí, segueix
            if ((string)(int)$m[1] !== (string)(int)empresa_actual() && empty($_POST['forcar']))
                json_out(['ok' => 1, 'pregunta' => sprintf(t('Aquest paquet és de l\'empresa %s i aquesta Oficina és de l\'empresa %s.'), (int)$m[1], empresa_actual()) . "\n" . t('Continuar?')]);
            if ((string)(int)$m[1] !== (string)(int)empresa_actual()) registre('facwin_altra_empresa', $nomP . ' (empresa ' . (int)$m[1] . ') a l\'empresa ' . empresa_actual());
            // 2.710 (13/12/2026, l'usuari: «al entrar ha de comprobar que lo que entra es correcto, si no existe la tienda o tiene datos
            //   erróneos no ha de entrar»): paquet de botiga o de caixa → la botiga ha de ser a la fitxa Botigues i no de baixa
            if ($botiga !== null) {
                $tb = null; try { $tb = q1('SELECT em_cod, em_nom, em_baja FROM t49ten WHERE em_cod = ?', [$botiga]); } catch (Throwable $e) {}
                if (!$tb) throw new RuntimeException(sprintf(t('El paquet és de la botiga %s, que no existeix a Botigues. No s\'entra.'), $botiga));
                if (!empty($tb['em_baja'])) throw new RuntimeException(sprintf(t('El paquet és de la botiga %s (%s), que està de baixa. No s\'entra.'), $botiga, trim((string)$tb['em_nom'])));
            }
            $fs = fw_mmm_extreure($ruta, $carp);
            if (!$fs) throw new RuntimeException(t('El paquet és buit o està malmès. No s\'entra.'));
            // i les taules s'han de poder llegir: si alguna està malmesa (tallada, capçalera dolenta), no entra res del paquet
            $males = [];
            foreach ($fs as $desat => $orig) {
                $rf = $carp . '/' . $desat; if (!preg_match('/\.db$/i', $desat)) continue;
                try {
                    if (fw_px_cap($rf) === '') throw new RuntimeException('capçalera');
                    [$fl, $tot] = fw_px_files($rf, 0, 50);
                    if ($tot > 0 && !$fl) throw new RuntimeException('sense files');
                } catch (Throwable $e) { $males[] = $orig; }
            }
            if ($males) throw new RuntimeException(t('El paquet té taules malmeses i no s\'entra:') . ' ' . implode(', ', array_slice($males, 0, 10)) . '. ' . t('Torna a demanar el paquet.'));
            $any = fw_any_paquet($nomP, any_actual());
            $l = [];
            foreach ($fs as $desat => $orig) {
                $d = fw_desti($desat, $botiga); $n = 0;
                if ($botiga === null && strtolower((string)preg_replace('/_\d+$/', '', pathinfo($desat, PATHINFO_FILENAME))) === 't41tip') $d = ['t41tip', [], [], null, false];   // 2.704: a cada botiga
                if (fw_no_vell($d, $any)) $d = [null, t('any passat: es queda el d\'ara')];   // 2.789
                $h = (string)@file_get_contents($carp . '/' . $desat, false, null, 0, 0x80); if (strlen($h) >= 10) $n = (int)unpack('V', $h, 6)[1];
                $l[] = ['f' => $desat, 'nom' => $orig, 'desti' => $d[0], 'motiu' => $d[0] ? '' : $d[1], 'files' => $n, 'doc' => $d[0] ? (bool)$d[4] : false];
            }
            usort($l, fn($x, $y) => [!$x['desti'], $x['nom']] <=> [!$y['desti'], $y['nom']]);
            json_out(['ok' => 1, 'empresa' => (int)$m[1], 'botiga' => $botiga, 'any' => $any, 'taules' => $l]);
        }
        if ($a === 'apunts' || $a === 'apunts_fer') {   // 2.589: apunts amb el mateix número i dades diferents: ensenyar-los / fer el que s'ha triat
            $f = basename((string)($_POST['f'] ?? '')); $rf = $carp . '/' . $f;
            if (!preg_match('/\.db$/i', $f) || !is_file($rf)) throw new RuntimeException(t('Torna a obrir el paquet.'));
            $d = fw_desti($f, $botiga); if ($d[0] !== 'diario') throw new RuntimeException(t('Acció desconeguda.'));
            $any = fw_any_paquet($nomP, (int)($_POST['any'] ?? 0));
            $tria = json_decode((string)($_POST['tria'] ?? ''), true); if (!is_array($tria)) throw new RuntimeException(t('Acció desconeguda.'));
            if ($a === 'apunts_fer') $tria = array_filter($tria, fn($v) => $v === 'can' || $v === 'alt');
            $claus = array_map('strval', array_keys($tria)); fw_renum_taula();
            $map = fw_renum_mapa($any, $claus); $paq = $claus ? fw_apunts_paquet($rf, $claus, $any, $d[1]) : [];
            $privat = fn(array $ls) => !veu_serie() && array_filter($ls, fn($l) => (string)($l['lin_ser'] ?? '') === SERIE_PRIVADA);
            if ($a === 'apunts') {
                $base = fw_apunts_base($any, array_map(fn($k) => $map[$k] ?? $k, $claus)); $o = [];
                $curt = fn($ls) => array_map(fn($l) => ['fec' => substr((string)($l['lin_fec'] ?? ''), 0, 10), 'cta' => (string)($l['lin_cta'] ?? ''), 'des' => (string)($l['lin_des'] ?? ''), 'deb' => round((float)($l['lin_deb'] ?? 0), 2), 'hab' => round((float)($l['lin_hab'] ?? 0), 2)], $ls);
                foreach ($claus as $k) {
                    $aq = $base[$map[$k] ?? $k] ?? []; $fw = $paq[$k] ?? []; if (!$aq || !$fw || $privat($aq) || $privat($fw)) continue;
                    $ren = isset($map[$k]); $tan = fw_apunt_tancat($any, array_merge($aq, $fw)); $pr = $ren ? '' : fw_apunt_proposta($aq, $fw);
                    $o[] = ['k' => $k, 'aqui' => $map[$k] ?? $k, 'ren' => $ren, 'tancat' => $tan, 'prop' => $tan && $pr === 'can' ? 'no' : $pr, 'la' => $curt($aq), 'lf' => $curt($fw)];
                }
                json_out(['ok' => 1, 'apunts' => $o]);
            }
            $can = $alt = $lin = 0; $av = []; $log = []; $seg = [];
            db()->beginTransaction();
            try {
                foreach ($claus as $k) {
                    $fw = $paq[$k] ?? []; if (!$fw || $privat($fw)) continue;
                    $aqui = $map[$k] ?? $k;
                    $vell = q('SELECT * FROM diario WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num FOR UPDATE', [$any, $aqui]);
                    if ($privat($vell)) continue;
                    if ($tria[$k] === 'can') {
                        if (fw_apunt_tancat($any, array_merge($vell, $fw))) { $av[] = $aqui . ': ' . t('període tancat.'); continue; }
                        ex('DELETE FROM diario WHERE `any` = ? AND lin_clave = ?', [$any, $aqui]);
                        $lin += fw_apunt_posa($fw, $aqui); $can++;
                        $sum = fn($ls) => number_format(array_sum(array_map(fn($l) => (float)($l['lin_deb'] ?? 0), $ls)), 2, '.', '');
                        $log[] = ['facwin_apunt_canviat', "$any $aqui: " . ($vell[0]['lin_fec'] ?? '') . ' ' . $sum($vell) . ' -> ' . ($fw[0]['lin_fec'] ?? '') . ' ' . $sum($fw) . ' · ' . ($fw[0]['lin_cta'] ?? '') . ' ' . ($fw[0]['lin_des'] ?? '')];
                    } elseif (!isset($map[$k])) {   // un altre apunt: el número següent de la seva sèrie
                        $ser = (string)($fw[0]['lin_ser'] ?? '') !== '' ? (string)$fw[0]['lin_ser'] : (preg_match('/^[A-Za-z]/', $k) ? $k[0] : 'A');
                        $seg[$ser] ??= (int)(q1('SELECT COALESCE(MAX(lin_doc), 0) m FROM diario WHERE `any` = ? AND lin_ser = ? FOR UPDATE', [$any, $ser])['m'] ?? 0);
                        $nova = $ser . (++$seg[$ser]);
                        ex('INSERT INTO fw_renum (`any`, orig, nova, creat) VALUES (?,?,?,NOW())', [$any, $k, $nova]);
                        $lin += fw_apunt_posa($fw, $nova); $alt++;
                    }
                }
                db()->commit();
            } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
            foreach ($log as [$x, $y]) registre($x, $y);
            if ($alt) registre('facwin_renum', $nomP . ': ' . $alt . ' apunts amb número nou');
            json_out(['ok' => 1, 'canviats' => $can, 'nous' => $alt, 'linies' => $lin, 'avisos' => $av]);
        }
        // 2.644 (11/12/2026, l'usuari: «opción de borrar lo que hay y montar datos todo nuevo sin comparar, y después es solo rellenar lo que no está»):
        // s'esborra el que porta el paquet (taula per taula) i després «entrar» amb tot=1 ho entra tot sense comparar. Només amb la llave maestra.
        //   documents amb `any`: només els d'aquest any (i des de la data, si n'hi ha) · documents sense `any` (FW_DOCS): entre la data més petita i la
        //   més gran del paquet · fitxers (clients, articles...): sencers · paquet de botiga: només els d'aquella botiga.
        //   No es toquen: els treballadors (contrasenyes i permisos d'aquí), les taules buides al paquet i les desmarcades.
        if ($a === 'esborrar_de_nou') {
            $km = [$_POST['mestra_esb'] ?? '', rawurldecode((string)($_SERVER['HTTP_X_MESTRA'] ?? '')), $_POST['esb_mestra'] ?? '', $_POST['clau_esb'] ?? ''];
            if (!array_filter($km, fn($k) => is_string($k) && $k !== '' && es_maestra($k))) throw new RuntimeException(t('Per esborrar i entrar-ho tot de nou cal la llave maestra.'));
            require_once __DIR__ . '/inc/vf_docs.php'; if (VF_DISPONIBLE) throw new RuntimeException(t('Amb VeriFactu no es pot esborrar i tornar a entrar: hi pot haver factures registrades.'));
            $any = fw_any_paquet($nomP, (int)($_POST['any'] ?? 0));
            $des = (string)($_POST['des'] ?? ''); if ($des !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $des)) $des = '';
            $fit = json_decode((string)($_POST['fitxers'] ?? ''), true); if (!is_array($fit) || !$fit) throw new RuntimeException(t('No has marcat res.'));
            $fets = []; $vist = [];
            db()->beginTransaction();
            try {
                foreach ($fit as $f) {
                    $f = basename((string)$f); $rf = $carp . '/' . $f; if (!preg_match('/\.db$/i', $f) || !is_file($rf)) continue;
                    $d = fw_desti($f, $botiga); if (!$d[0] || fw_no_vell($d, $any)) continue;
                    [$q, $cols, $pk, $auto, $doc, $dc] = $d; $pN = $botiga === null && is_int($d[6] ?? null) ? $d[6] : null; $vk = $q . ($pN !== null ? '#' . $pN : '');
                    if (isset(FW_NO_MATXACAR[$q]) || isset($vist[$vk])) continue;
                    $h = (string)@file_get_contents($rf, false, null, 0, 0x80); if (strlen($h) < 10 || (int)unpack('V', $h, 6)[1] === 0) continue;   // buida al paquet
                    $w = []; $pp = [];
                    if ($botiga !== null && isset($cols['tienda'])) { $w[] = '`tienda` = ?'; $pp[] = $botiga; }
                    if ($pN !== null) { $w[] = '`num` = ?'; $pp[] = $pN; }   // 2.702: pantalla T15CP<n>: només la n
                    if (isset($cols['any'])) { $w[] = '`any` = ?'; $pp[] = $any; if ($des !== '' && $dc) { $w[] = "`$dc` >= ?"; $pp[] = $des; } }
                    elseif ($doc) {
                        if (!$dc) continue;   // document sense data: no se sap què esborrar
                        $min = $max = null; $off = 0; $tros = fw_px_tros($rf);
                        do { [$fs, $tot] = fw_px_files($rf, $off, $tros); foreach ($fs as $fl) { $v = $fl[$dc] ?? null; if ($v === null || $v === '') continue; $v = substr((string)$v, 0, 10); if ($min === null || $v < $min) $min = $v; if ($max === null || $v > $max) $max = $v; } $off += count($fs); } while ($fs && $off < $tot);
                        if ($min === null) continue;
                        if ($des !== '' && $des > $min) $min = $des;
                        $w[] = "`$dc` >= ?"; $w[] = "`$dc` < ?"; array_push($pp, $min, date('Y-m-d', strtotime($max . ' +1 day')));
                    }
                    $n = ex("DELETE FROM `$q`" . ($w ? ' WHERE ' . implode(' AND ', $w) : ''), $pp);
                    if ($q === 'diario') { fw_renum_taula(); ex('DELETE FROM fw_renum WHERE `any` = ?', [$any]); }
                    $vist[$vk] = true; $fets[] = ['t' => $vk, 'n' => $n];
                }
                db()->commit();
            } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
            registre('facwin_de_nou', $nomP . ' · ' . implode(', ', array_map(fn($x) => $x['t'] . ' ' . $x['n'], $fets)));
            json_out(['ok' => 1, 'taules' => $fets]);
        }
        if ($a === 'sobra' || $a === 'esborrar_sobra') {   // 2.629: albarans de venda que hi ha aquí i no són al paquet (esborrar_…: la contrasenya la demana csrf_check)
            if ($botiga !== null) throw new RuntimeException(t('El paquet no porta els albarans de venda.'));
            $fs = [];
            foreach (['fc' => 'albcab', 'fl' => 'alblin'] as $c => $q) {
                $f = basename((string)($_POST[$c] ?? '')); $rf = $carp . '/' . $f;
                if (!preg_match('/\.db$/i', $f) || !is_file($rf)) throw new RuntimeException(t('Torna a obrir el paquet.'));
                if (fw_desti($f, null)[0] !== $q) throw new RuntimeException(t('El paquet no porta els albarans de venda.'));
                $fs[] = $rf;
            }
            $any = fw_any_paquet($nomP, (int)($_POST['any'] ?? 0));
            if ($a === 'sobra') {
                $des = (string)($_POST['des'] ?? ''); if ($des !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $des)) $des = '';
                [$o] = fw_sobra($fs[0], $fs[1], $any, $des);
                json_out(['ok' => 1, 'total' => count($o), 'sobra' => array_slice($o, 0, FW_SOBRA_MAX)]);
            }
            $tria = json_decode((string)($_POST['tria'] ?? ''), true); if (!is_array($tria) || !$tria) throw new RuntimeException(t('No has marcat res.'));
            json_out(['ok' => 1] + fw_sobra_esborra($fs[0], $fs[1], $any, $tria));
        }
        if ($a === 'mirar' || $a === 'entrar') {
            $f = basename((string)($_POST['f'] ?? '')); $rf = $carp . '/' . $f;
            if (!preg_match('/\.db$/i', $f) || !is_file($rf)) throw new RuntimeException(t('Torna a obrir el paquet.'));
            // 2.704 (12/12/2026, l'usuari: «aquí había un montón de cosas, crèdit y tarjeta»): T41TIP (formes de cobrament / tipus de moviment)
            //   a FACWIN és una sola taula que s'envia a totes les botigues; aquí cada botiga en té la seva còpia (t41tip.tienda). El paquet de
            //   l'empresa la saltava (taula de botiga) i la Caixa nova només tenia els 4 mínims. Ara entra a cada botiga de la fitxa Botigues:
            //   els codis que falten; si la botiga només té els 4 mínims posats sols (CREDIT, TARGETA, ENTRADA, SORTIDA), es canvien pels de FACWIN.
            if ($botiga === null && strtolower((string)preg_replace('/_\d+$/', '', pathinfo($f, PATHINFO_FILENAME))) === 't41tip') {
                [$fls] = fw_px_files($rf, 0, 5000);
                $tc = []; foreach (q('SHOW COLUMNS FROM t41tip') as $c) $tc[$c['Field']] = 1;
                $fls = array_values(array_filter(array_map(fn($x) => array_intersect_key($x, $tc), $fls), fn($x) => (int)($x['g_cod'] ?? 0) > 0));
                $tiendes = array_map(fn($r) => (int)$r['em_cod'], q('SELECT em_cod FROM t49ten WHERE em_cod > 0'));
                $minims = ['1|CREDIT', '2|TARGETA', '3|ENTRADA', '4|SORTIDA']; $falten = 0; $entrades = 0;
                if ($a === 'entrar' && $fls) db()->beginTransaction();
                try {
                    foreach ($tiendes as $tn) {
                        $hi = []; foreach (q('SELECT g_cod, g_des FROM t41tip WHERE tienda = ?', [$tn]) as $r) $hi[(int)$r['g_cod']] = (int)$r['g_cod'] . '|' . strtoupper(trim((string)$r['g_des']));
                        $nomesMinims = $hi && !array_diff($hi, $minims);
                        if ($nomesMinims && $fls) { if ($a === 'entrar') ex('DELETE FROM t41tip WHERE tienda = ?', [$tn]); $hi = []; }
                        foreach ($fls as $x) {
                            if (isset($hi[(int)$x['g_cod']])) continue;
                            $falten++; if ($a !== 'entrar') continue;
                            $x['tienda'] = $tn; $cs = array_keys($x);
                            $entrades += ex('INSERT INTO t41tip (' . implode(',', array_map(fn($c) => "`$c`", $cs)) . ') VALUES (' . implode(',', array_fill(0, count($cs), '?')) . ')', array_values($x));
                        }
                    }
                    if (db()->inTransaction()) db()->commit();
                } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
                json_out(['ok' => 1, 'fi' => 1, 'off' => count($fls), 'total' => count($fls), 'llegides' => count($fls), 'filtrades' => count($fls), 'falten' => $falten, 'rep' => 0, 'entrades' => $entrades, 'actualitzades' => 0, 'difk' => []]);
            }
            $d = fw_desti($f, $botiga); if (!$d[0]) json_out(['ok' => 1, 'fi' => 1, 'llegides' => 0, 'filtrades' => 0, 'falten' => 0, 'entrades' => 0]);
            if (fw_no_vell($d, fw_any_paquet($nomP, (int)($_POST['any'] ?? 0)))) json_out(['ok' => 1, 'fi' => 1, 'llegides' => 0, 'filtrades' => 0, 'falten' => 0, 'entrades' => 0]);   // 2.789
            [$q, $cols, $pk, $auto, $doc, $dc] = $d;
            $des = (string)($_POST['des'] ?? ''); if ($des !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $des)) $des = '';
            $any = fw_any_paquet($nomP, (int)($_POST['any'] ?? 0));
            $off = max(0, (int)($_POST['off'] ?? 0)); $tros = fw_px_tros($rf);   // 2.581: menys files de cop si la taula és ampla
            [$files, $total] = fw_px_files($rf, $off, $tros);
            $bons = [];
            foreach ($files as $fl) {
                if (isset($cols['any'])) $fl['any'] = $any;                          // taules de cada any: l'any del paquet
                if ($botiga !== null) $fl['tienda'] = $botiga;                       // paquet de botiga: la botiga del nom (FAC1-TPV5 → 5)
                elseif (is_int($d[6] ?? null)) $fl['num'] = $d[6];                     // 2.702: pantalla T15CP<n> / T15GP<n> → num = n
                if ($doc && $dc && $des !== '' && ($fl[$dc] ?? null) !== null && (string)$fl[$dc] < $des) continue;
                $bons[] = array_intersect_key($fl, $cols);
            }
            require_once __DIR__ . '/inc/vf_docs.php'; $bons = vf_treu_registrades(db(), (string)$q, $bons);   // 2.546: VeriFactu (apagat)
            $entrades = 0; $difK = [];
            // 2.644: després d'«esborrar_de_nou», tot el del paquet entra sense comparar (els treballadors i els documents sense data, com sempre)
            $deNou = $a === 'entrar' && !empty($_POST['tot']) && !isset(FW_NO_MATXACAR[$q]) && !($doc && !isset($cols['any']) && !$dc);
            if ($deNou) {   // 2.646: com fw_falten, sense les files amb la clau buida; i les columnes obligatòries buides, amb 0 o '' (com INSERT IGNORE de MySQL; a PostgreSQL error 1048)
                $falten = $pk ? array_values(array_filter($bons, fn($f) => fw_clau($f, $pk) !== null)) : $bons;
                $oblig = []; foreach (q("SHOW COLUMNS FROM `$q`") as $c) if ($c['Null'] === 'NO' && $c['Field'] !== $auto && ($c['Default'] === null || $c['Default'] === '')) $oblig[$c['Field']] = strtolower((string)$c['Type']);
                if ($oblig) foreach ($falten as &$fl) foreach ($oblig as $c => $tp) if (array_key_exists($c, $fl) && ($fl[$c] === null || ($fl[$c] === '' && !preg_match('/char|text/', $tp))))
                    $fl[$c] = preg_match('/char|text/', $tp) ? '' : (preg_match('/^date/', $tp) ? '1900-01-01' . (str_starts_with($tp, 'datetime') ? ' 00:00:00' : '') : (str_starts_with($tp, 'time') ? '00:00:00' : 0));
                unset($fl);
            }
            elseif ($q === 't44cre' && $botiga !== null) { [$falten, $can] = cre_separa($botiga, $bons); if ($a === 'entrar') cre_canvia($botiga, $can); }   // 2.789.7
            elseif ($q !== 'diario') $falten = fw_falten($d, $bons);
            else {
                // 2.114: els apunts de FACWIN que ja s'han entrat amb número nou (taula fw_renum) van al seu número nou.
                // 2.589: els que tenen el mateix número i dades diferents no entren aquí: tornen a la pantalla (difk) i es trien un per un (accions apunts i apunts_fer)
                fw_renum_taula();
                $map = fw_renum_mapa($any, array_values(array_unique(array_map(fn($f) => (string)($f['lin_clave'] ?? ''), $bons))));
                $inv = array_flip($map); $ren = []; $resta = [];
                foreach ($bons as $f) { $k = (string)($f['lin_clave'] ?? ''); if (isset($map[$k])) { $f['lin_clave'] = $map[$k]; $f['lin_doc'] = (int)preg_replace('/\D/', '', $map[$k]); $ren[] = $f; } else $resta[] = $f; }
                $dif = fw_diari_diferents($resta); $difR = fw_diari_diferents($ren);
                $difK = array_merge(array_map('strval', array_keys($dif)), array_map(fn($k) => (string)$inv[$k], array_keys($difR)));
                // un apunt pot quedar partit entre dos trossos: la pantalla torna a enviar tots els que ha trobat en mirar
                foreach ((array)json_decode((string)($_POST['salta'] ?? ''), true) as $k) { $k = (string)$k; if (isset($map[$k])) $difR[$map[$k]] = true; else $dif[$k] = true; }
                $falten = array_merge(array_values(array_filter(fw_falten($d, $resta), fn($f) => !isset($dif[(string)($f['lin_clave'] ?? '')]))),
                                      array_values(array_filter(fw_falten($d, $ren), fn($f) => !isset($difR[(string)($f['lin_clave'] ?? '')]))));
            }
            // 2.265 (30/11/2026, l'usuari: «si la informació està repetida preguntes si s'ha de matxacar o només dades noves»): les files que ja hi
            // són (mateixa clau) = repetides. Amb «Matxacar» (sobre=1) s'actualitzen amb les del paquet; si no, no es toquen. El diari, mai (números d'apunt).
            // 2.839 (19/12/2026, l'usuari: «al entrar decidir qué falta»): «repetides» = només les que han CANVIAT de veritat (abans, totes les que ja hi eren);
            // nous=0: només es posen les canviades, sense entrar les que falten. det = els documents (albarans, factures) que falten o han canviat, per veure quins són
            $canvi = []; $aquiN = 0; $actualitzades = 0; $det = [];
            if ($q !== 'diario' && $q !== 't44cre' && $pk && !$deNou && count($bons) > count($falten) && ($a === 'mirar' || !empty($_POST['sobre']))) [$canvi, $aquiN] = fw_canviades($d, $bons);
            $rep = count($canvi);
            if ($a === 'mirar' && isset($cols['alb_clave'], $cols['alb_fec'], $cols['alb_pts']) && isset($cols['any'])) {
                $fd = fn(array $f, string $k, $abans) => [$k, (string)$f['alb_clave'], substr((string)($f['alb_fec'] ?? ''), 0, 10), (int)($f['alb_cli'] ?? 0), round((float)($f['alb_pts'] ?? 0), 2), $abans];
                $vf = fn(array $f) => veu_serie() || (string)($f['alb_serie'] ?? '') !== SERIE_PRIVADA;
                foreach ($falten as $f) if (count($det) < 300 && $vf($f)) $det[] = $fd($f, 'n', null);
                foreach ($bons as $f) { $k = fw_clau($f, $pk); if ($k !== null && isset($canvi[$k]) && count($det) < 600 && $vf($f)) $det[] = $fd($f, 'c', round((float)($canvi[$k]['alb_pts'] ?? 0), 2)); }
                $ids = array_values(array_unique(array_filter(array_column($det, 3)))); $noms = [];
                [$tn, $cn, $rn] = str_contains($q, 'albm') || str_contains($q, 'facm') ? ['proveed', 'g_cod', 'g_des'] : ['clients', 'cli_cod', 'cli_raz'];
                try { foreach (array_chunk($ids, 400) as $b) foreach (q("SELECT $cn c, $rn n FROM $tn WHERE $cn IN ("  . implode(',', array_fill(0, count($b), '?')) . ')', $b) as $r) $noms[(int)$r['c']] = trim((string)$r['n']); } catch (Throwable $e) { error_log('erpweb facwin det: ' . $e->getMessage()); }
                foreach ($det as &$x) $x[6] = $noms[$x[3]] ?? ''; unset($x);
            }
            if ($a === 'entrar' && (string)($_POST['nous'] ?? '1') === '0') $falten = [];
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
                        foreach ($bons as $fl) {
                            $k = fw_clau($fl, $pk); if ($k === null || !isset($canvi[$k])) continue;   // només les que han canviat (2.839)
                            $set = array_values(array_diff(array_keys($fl), $pk, FW_NO_MATXACAR[$q] ?? [])); if (!$set) continue;
                            $pp = []; foreach ($set as $c) $pp[] = $fl[$c] ?? null; foreach ($pk as $c) $pp[] = $fl[$c];
                            $actualitzades += ex("UPDATE `$q` SET " . implode(', ', array_map(fn($c) => "`$c` = ?", $set)) . ' WHERE ' . implode(' AND ', array_map(fn($c) => "`$c` = ?", $pk)), $pp);
                        }
                    }
                    db()->commit();
                } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
            }
            $seg = $off + count($files);
            json_out(['ok' => 1, 'fi' => (count($files) < $tros || $seg >= $total) ? 1 : 0, 'off' => $seg, 'total' => $total,
                      'llegides' => count($files), 'filtrades' => count($bons), 'falten' => count($falten), 'rep' => $rep, 'entrades' => $entrades, 'actualitzades' => $actualitzades, 'difk' => $difK, 'aqui' => $aquiN, 'det' => $det]);
        }
        if ($a === 'fet') { registre('facwin_actualitzar', $nomP . ' · ' . mb_substr((string)($_POST['resum'] ?? ''), 0, 200)); json_out(['ok' => 1]); }
        throw new RuntimeException(t('Acció desconeguda.'));
    } catch (Throwable $e) {
        error_log('erpweb facwin: ' . $e->getMessage());
        json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400);
    }
}

head('Actualitzar dades de FACWIN');
finestra('Actualitzar dades de FACWIN', 'refrescar', [['desar', 'Acceptar: entrar el que falta', 'id:fwentrar'], '|', ['ftp', 'Connexió Caixa de FACWIN (FTP)', 'id:fwftpb'], ['exit', 'Sortir', 'href:inici.php']]);
$fc = fw_ftp_cfg();
?>
<?php // 2.155: carpetes «Paquets» i «Connexió FACWIN» (la fitxa FTP) ?>
<?php // 2.264 (30/11/2026, l'usuari: «les carpetes: una és l'FTP i després les altres són Enviar i Recollir»): FTP · Enviar · Recollir ?>
<div class="fwcarp" role="tablist"><button type="button" data-c="er" class="fwer1">⇅ <?= h(t('Enviar i rebre FACWIN')) ?></button><button type="button" data-c="ftp"><?= icona_f('ftp', 16) ?> <?= h(t('Connexió FTP')) ?></button><button type="button" data-c="env">⬆ <?= h(t('Enviar')) ?></button><button type="button" data-c="paq">⬇ <?= h(t('Recollir')) ?></button><button type="button" data-c="cop">📂 <?= h(t('Entrar còpies')) ?></button><button type="button" data-c="pre">€ <?= h(t('Només preus')) ?></button><button type="button" data-c="pla">📅 <?= h(t('Plantilles')) ?></button><button type="button" data-c="rep">🔍 <?= h(t('Apunts repetits')) ?></button></div><?php // 2.718 (13/12/2026, l'usuari: «dentro de Actualizar datos FACWIN, junto a Conexión FTP, Enviar, Recoger, Entrar copias y Apuntes repetidos, otra carpeta en grande, Enviar y recibir FACWIN, que al entrar solo tenga los dos botones») ?>
<div id="fwer" class="fwer" hidden><button type="button" data-ir="env"><?= icona_f('ftp', 120) ?><span><?= h(t('Enviar')) ?></span></button><button type="button" data-ir="paq"><?= icona_f('refrescar', 120) ?><span><?= h(t('Rebre')) ?></span></button><?php // 2.775 ?><button type="button" data-ir="pre"><span style="font:900 90px/120px Arial;color:#000">€</span><span><?= h(t('Només preus')) ?></span></button><?php // 2.773 (l'usuari: «en Oficina, en Enviar y recibir, la opción de Z») ?><button type="button" onclick="location.href='fitxer_facwin.php?de=er'"><span style="font:900 90px/120px Arial;color:#000">Z</span><span><?= h(t('Enviar la Z')) ?></span></button></div>
<?php // 2.291 (01/12/2026, l'usuari: «la entrada de estos archivos está en la pantalla principal, ponla en una carpeta Entrar còpies»): els paquets de còpia de FACWIN (FAC…MMM) tenen la seva carpeta ?>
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
  <?php // 2.708 (13/12/2026, l'usuari: «opciones puede estar debajo de las tiendas y lo que envías a la derecha empezando por arriba») ?>
  <div class="fwenvesq">
  <fieldset class="caixeta"><legend><b><?= h(t('Botigues')) ?></b></legend>
   <label class="k"><input type="checkbox" id="fwetot"> <b><?= h(t('Totes')) ?></b></label>
   <div class="fwellista"><?php foreach ($eTen as $b) if (empty($b['em_baja'])) echo '<label class="k"><input type="checkbox" name="tie[]" value="' . (int)$b['em_cod'] . '"> ' . (int)$b['em_cod'] . ' - ' . h((string)$b['em_nom']) . '</label>'; ?></div>
  </fieldset>
  <fieldset class="caixeta"><legend><b><?= h(t('Opcions')) ?></b></legend>
   <label class="c"><span><?= h(t('Tarifa del període')) ?></span><select name="per"><?php for ($i = 1; $i <= 8; $i++) { if ($i > 1 && empty($eConf['art_fec' . $i])) continue; echo '<option value="' . $i . '"' . ($i === $ePer ? ' selected' : '') . '>' . $i . ($eConf['art_fec' . $i] ?? '' ? ' · ' . $dm($eConf['art_fec' . $i]) . ' al ' . $dm($eConf['art_fec' . $i . 'f'] ?? '') : '') . ($i === $ePer ? ' (' . h(t('ara')) . ')' : '') . '</option>'; } ?></select></label>
   <p class="mut"><?= h(t('Albarans FACWIN (del client de la botiga):')) ?></p>
   <div class="fwfila"><label class="c"><span><?= h(t('Data inicial')) ?></span><input type="date" name="des" value="<?= $dema ?>"></label><label class="c"><span><?= h(t('Data final')) ?></span><input type="date" name="fin" value="<?= $dema ?>"></label></div>
   <p class="mut"><?= h(t('Missatges per enviar:')) ?></p>
   <div class="fwellista"><?php foreach ($eMsg as $m) echo '<label class="k"><input type="checkbox" name="msg[]" value="' . h((string)$m['g_doc']) . '"> ' . h($m['g_doc'] . ' - ' . $m['g_nom']) . '</label>'; if (!$eMsg) echo '<span class="mut">' . h(t('Cap missatge pendent.')) . '</span>'; ?></div>
  </fieldset>
  </div>
  <fieldset class="caixeta fwenvque"><legend><b><?= h(t('Què s\'envia')) ?></b></legend>
   <label class="k"><input type="checkbox" id="fwetots"> <b><?= h(t('Tot')) ?></b></label>
   <div class="fwellista"><?php foreach (FW_ENV as $n => $nom) echo '<label class="k"><input type="checkbox" name="on[]" value="' . $n . '"> ' . h(t($nom)) . '</label>'; ?></div>
  </fieldset>
  <?php // 2.774 (l'usuari, amb la captura d'Enviar: la Z ha de ser aquí): la Z de la botiga marcada a l'FTP de FACWIN (\CENTRAL), com la Caixa en tancar (fitxer_facwin.php) ?>
  <fieldset class="caixeta fwenvz"><legend><b>Z → FACWIN</b></legend>
   <p class="mut" id="fwzbot"><?= h(t('Marca una botiga')) ?></p>
   <select id="fwzsel" style="font-size:18px;min-width:16ch;color:#000" disabled></select>
   <p><button type="button" class="boto" id="fwzenv" disabled>⬆ <?= h(t('Enviar la Z a FACWIN')) ?></button></p>
   <p class="mut"><?= h(t('El mateix paquet que envia la Caixa en tancar la Z (tiquets, moviments, crèdits). FACWIN el recull com sempre.')) ?></p>
  </fieldset>
  <div id="fwenvres" class="fwenvdre"></div>
 </div>
 <?php // 2.264 (l'usuari: «Enviar és marcar les botigues i quins arxius envies: primer marques i després Enviar a xarxa i Acceptar») ?>
 <p class="mut" style="margin:6px 0 0">1. <?= h(t('Marca les botigues')) ?> · 2. <?= h(t('Marca què s\'envia')) ?> · 3. <b><?= h(t('Enviar a xarxa')) ?></b> · 4. <b><?= h(t('Acceptar')) ?></b></p>
 <dialog id="fwenvD" class="dpregunta"><p><b><?= h(t('Enviar a xarxa')) ?></b></p><div id="fwenvDtx" style="max-height:50vh;overflow:auto;text-align:left"></div>
  <div class="botons"><button type="button" id="fwenvDok">✔ <?= h(t('Acceptar')) ?></button><button type="button" class="sec" id="fwenvDno"><?= h(t('Cancel·lar')) ?></button></div></dialog>
 <p class="fwfila"><button type="button" class="boto" id="fwenvia">⬆ <?= h(t('Enviar a xarxa')) ?></button><button type="button" class="boto sec" id="fwebaixa">⬇ <?= h(t('Descarregar el paquet (una botiga)')) ?></button><span id="fwenvest" class="fwestat"></span></p>
</form>
<script>(function () {   // 2.774: Z → FACWIN
  var f = document.getElementById('fwenv'), s = document.getElementById('fwzsel'), b = document.getElementById('fwzenv'), tx = document.getElementById('fwzbot'), tie = 0;
  function carrega() {
    var m = f.querySelectorAll('input[name="tie[]"]:checked'); s.innerHTML = ''; s.disabled = b.disabled = true;
    if (m.length !== 1) { tie = 0; tx.textContent = m.length ? <?= json_encode(t('Marca només una botiga'), JSON_UNESCAPED_UNICODE) ?> : <?= json_encode(t('Marca una botiga'), JSON_UNESCAPED_UNICODE) ?>; return; }
    tie = +m[0].value; tx.textContent = m[0].parentNode.textContent.trim();
    fetch('fitxer_facwin.php?zs=' + tie, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      (j.zs || []).forEach(function (z) { var o = document.createElement('option'); o.value = z.k; o.textContent = z.t; s.appendChild(o); });
      if (!s.options.length) { var o = document.createElement('option'); o.textContent = <?= json_encode(t('Cap Z tancada'), JSON_UNESCAPED_UNICODE) ?>; s.appendChild(o); } else s.disabled = b.disabled = false;
    }).catch(function () { tx.textContent = '?'; });
  }
  f.addEventListener('change', function (e) { if (e.target.name === 'tie[]' || e.target.id === 'fwetot') setTimeout(carrega, 0); });
  b.addEventListener('click', function () {
    if (!tie || !s.value) return;
    var p = document.createElement('form'); p.method = 'post'; p.action = 'fitxer_facwin.php';
    [['csrf', <?= json_encode(csrf()) ?>], ['tie', tie], ['zk', s.value], ['acc', 'env'], ['de', 'env'], ['mov', '1'], ['cre', '1']].forEach(function (x) { var i = document.createElement('input'); i.type = 'hidden'; i.name = x[0]; i.value = x[1]; p.appendChild(i); });
    document.body.appendChild(p); b.disabled = true; b.textContent = '…'; p.submit();
  });
})();</script>
<style>.fwenvg{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-start}.fwenvg fieldset{min-width:240px}.fwellista{display:flex;flex-direction:column;gap:3px;max-height:330px;overflow:auto;margin-top:4px}
 /* 2.706 (13/12/2026, l'usuari: «podrías hacer los botones más grandes»): Enviar amb lletra, caselles i botons grans */
 .fwenv .fwellista{gap:6px;max-height:none}.fwenv label.k{font-size:18px;display:flex;align-items:center;gap:8px;padding:3px 0;cursor:pointer}
 .fwenv label.k input[type=checkbox]{width:24px;height:24px;flex:0 0 auto}.fwenv legend{font-size:18px}.fwenvg fieldset{min-width:300px}
 .fwenv #fwenvia,.fwenv #fwebaixa{font-size:20px;padding:14px 24px;min-height:58px;border-radius:10px}.fwenv #fwenvia{font-weight:700}
 #fwenvD .botons button{font-size:20px;padding:12px 26px;min-height:54px}
 .fwenvg{flex-wrap:nowrap}.fwenvesq{display:flex;flex-direction:column;gap:12px;flex:0 1 auto}.fwenvque{flex:0 1 auto;align-self:stretch}
 /* 2.709 (l'usuari: «a la derecha de la pantalla los paquetes que salen»): el resultat de l'enviament, columna de la dreta des de dalt */
 .fwenvdre{flex:1 1 auto;min-width:260px;align-self:stretch}.fwenvdre:empty{display:none}.fwenvdre table{width:100%}#fwenvres.fwenvdre td,#fwenvres.fwenvdre th{font-size:16px}
 @media (max-width:700px){.fwenvg{flex-wrap:wrap}}
 .fwtgran td,.fwtgran th{font-size:17px;padding:6px 10px}.fwtgran input[type=checkbox]{width:24px;height:24px}.fwbgran{font-size:19px;padding:12px 22px;min-height:54px;border-radius:10px}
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
<?php // 2.590: APUNTS REPETITS: llista de consulta; cada número obre l'apunt (esborrar, allà, com sempre) ?>
<div id="fwrep" class="fitxa" hidden><div id="fwrepl"></div></div>
<style>#fwrep{color:#000}#fwrep h3{margin:14px 0 2px}#fwrep .fwrg{border:1px solid #c9a46b;border-radius:8px;padding:6px 10px;margin:6px 0;background:#fff}#fwrep table{border-collapse:collapse;width:100%;font-size:13px}#fwrep td{padding:2px 6px;border-bottom:1px solid #e6e1d8}
 #fwrep td.n{text-align:right;white-space:nowrap;width:11ch}#fwrep td.k{width:13ch;font-weight:700;vertical-align:top}#fwrep td.f,#fwrep td.c{width:11ch;white-space:nowrap}#fwrep tr.p td{border-top:2px solid #c9a46b}#fwrep tr.sobra td{background:#ffe3df}</style>
<script>
(function () {
  var T = <?= json_encode(['mira' => t('Mirant'), 'cap' => t('Cap'), 'any' => t('Exercici'), 's' => t('Repetits gairebé segur'), 'st' => t('Canviats a FACWIN després del traspàs: hi ha el vell i el nou. Sobra el vell (en vermell); el nou s\'ha de quedar.'),
    'd' => t('Dubtosos'), 'dt' => t('Tenien el mateix número a FACWIN i s\'assemblen, però poden ser dos apunts diferents. Mira\'ls.'), 'i' => t('Iguals del tot'), 'it' => t('Mateixa data, subcomptes i imports. Pot ser correcte (dos ingressos iguals el mateix dia).'),
    'nota' => t('Aquesta llista només és per mirar: no esborra res. Toca el número per obrir l\'apunt.'), 'sobra' => t('sobra')], JSON_UNESCAPED_UNICODE) ?>, cs = <?= json_encode(csrf()) ?>, L = document.getElementById('fwrepl');
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var eur = function (x) { return x ? x.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2, useGrouping: 'always' }) : ''; };
  function grup(g, vell) { return '<div class="fwrg"><table>' + g.map(function (a, n) { var so = vell && n === 0; return a.l.map(function (x, i) {
      return '<tr class="' + (i === 0 && n ? 'p ' : '') + (so ? 'sobra' : '') + '"><td class="k">' + (i ? '' : '<a href="apunts.php?s=' + encodeURIComponent(a.k.charAt(0)) + '&amp;n=' + a.k.replace(/\D/g, '') + '">' + esc(a.k) + '</a>' + (so ? ' ' + esc(T.sobra) : '')) + '</td><td class="f">' + esc(x.fec.split('-').reverse().join('/')) + '</td><td class="c">' + esc(x.cta) + '</td><td>' + esc(x.des) + '</td><td class="n">' + eur(x.deb) + '</td><td class="n">' + eur(x.hab) + '</td></tr>'; }).join(''); }).join('') + '</table></div>'; }
  function part(tit, txt, l, vell) { return '<h3>' + esc(tit) + ': ' + (l.length || esc(T.cap)) + '</h3>' + (l.length ? '<p class="mut">' + esc(txt) + '</p>' + l.map(function (g) { return grup(g, vell); }).join('') : ''); }
  window.fwRepetits = function () {
    L.textContent = T.mira + '…'; var fd = new FormData(); fd.append('csrf', cs); fd.append('a', 'repetits'); var fm = document.getElementById('fwmotor'); if (fm) fd.append('motor', fm.value);
    fetch('facwin.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().catch(function () { return { error: 'HTTP ' + r.status }; }); }).catch(function () { return { error: 'Sense connexió' }; }).then(function (j) {
      if (j.error) { L.textContent = '✗ ' + j.error; return; }
      L.innerHTML = '<p><b>' + esc(T.any) + ' ' + j.any + '</b> · ' + esc(T.nota) + '</p>' + part(T.s, T.st, j.segurs, true) + part(T.d, T.dt, j.dubtosos) + part(T.i, T.it, j.iguals);
    });
  };
})();
</script>
<?php // 2.775 (15/12/2026, l'usuari: «una entrada de artículos en facwin que solo me modifique los precios»): NOMÉS PREUS. Es tria un paquet, surt la llista
      // dels preus que canvien (article, tarifa, preu d'ara, preu de FACWIN) i només entren els marcats. Res més de l'article no es toca. ?>
<div id="fwpre" class="fitxa fwpre" hidden>
 <p><b><?= h(t('Només canvia els preus de venda dels articles que ja hi són. No toca res més ni dona d\'alta articles.')) ?></b><br><?= h(t('Si un article canvia de «Pes», surt a part i sense marcar: marca\'l si el vols canviar.')) ?></p>
 <p class="fwfila"><button type="button" class="boto fwbgran" id="fwpftp">🌐 <?= h(t('De l\'FTP (el que envia FACWIN)')) ?></button>
  <button type="button" class="boto fwbgran" id="fwpfit">📂 <?= h(t('Triar un fitxer .MMM')) ?></button><input type="file" id="fwpf" accept=".mmm,.MMM" hidden>
  <span id="fwpest" class="fwestat" aria-live="polite"></span></p>
 <p class="mut"><?= h(t('Val el paquet que FACWIN envia a les botigues (amb «Tarifa» marcada) i també la còpia de l\'empresa (FAC…).')) ?></p>
 <div id="fwpl"></div>
</div>
<style>.fwpre{color:#000}.fwpre button.boto{color:#000;background:linear-gradient(#fff,#ece6d7);border:1px solid #9c9583}.fwpre h3{margin:10px 0 4px}.fwpre td.n,.fwpre th.n{text-align:right;white-space:nowrap}.fwpre .fwplt{max-height:56vh;overflow:auto;margin:6px 0}.fwpre .fwplt thead th{position:sticky;top:0;background:#efe6d6;z-index:1}
 .fwpre tr.z td{background:#ffe3df}.fwpre tr.z td.nou{color:#b3261e}.fwpre td.nou{font-weight:700}.fwpre button.boto.fwpok{background:#c8f0cc;border:2px solid #2e7d32;font-weight:700}.fwpre .fwpok:disabled{opacity:.5}.fwpre select{font-size:17px;color:#000}.fwpre .fwpz{color:#b3261e;font-weight:700}</style>
<script>
(function () {
  var T = <?= json_encode(['puja' => t('Pujant'), 'mira' => t('Mirant'), 'con' => t('Connectant amb l\'FTP…'), 'err' => t('Error'), 'capf' => t('A l\'FTP no hi ha cap paquet per a les botigues.'), 'tria' => t('Toca el paquet que vols mirar:'),
      'paq' => t('Paquet'), 'bot' => t('Botiga'), 'data' => t('Data'), 'veure' => t('Veure els preus'), 'cod' => t('Codi'), 'art' => t('Article'), 'tar' => t('Tarifa'), 'per' => t('Període'), 'ara' => t('Preu actual'), 'nou' => t('Preu nou'),
      'canv' => t('Preus que canvien'), 'ig' => t('preus ja són iguals'), 'res' => t('Tots els preus ja són iguals: no hi ha res per canviar.'), 'zero' => t('En vermell, els que a FACWIN són a 0 o en blanc: no estan marcats. Si els marques, el preu quedarà a 0.'),
      'no' => t('No trobats: són a FACWIN i no a fleca360 (no es creen)'), 'tarno' => t('Tarifes de FACWIN que aquí no existeixen (no s\'entren):'), 'totes' => t('Totes les tarifes'), 'apl' => t('Canviar els preus marcats'),
      'segur' => t('Es canviaran %s preus. Continuar?'), 'fet' => t('Preus canviats'), 'caixa' => t('Les caixes els agafen soles en un parell de minuts, quan no tenen cap tiquet a mig fer.'), 'perT' => t('Període de tarifa on van aquests preus (el paquet no ho diu):'), 'perN' => t('No és el període d\'avui: les caixes no els faran servir fins a la seva data.'), 'pers' => (function () use ($eConf, $ePer, $dm) { $o = []; for ($i = 1; $i <= 7; $i++) if ($i === 1 || !empty($eConf['art_fec' . $i])) $o[] = [$i, $i . (!empty($eConf['art_fec' . $i]) ? ' · ' . $dm($eConf['art_fec' . $i]) . ' - ' . $dm($eConf['art_fec' . $i . 'f'] ?? '') : '') . ($i === min($ePer, 7) ? ' (' . t('ara') . ')' : '')]; return $o; })(), 'bx' => t('baixa'), 'sense' => t('sense preu'),
      'pes' => t('Articles que canvien de «Pes»'), 'pesT' => t('Marca els que vulguis canviar. Amb «Pes», la caixa demana el pes; sense, es ven per unitats.'), 'pesA' => t('Pes ara'), 'pesN' => t('Pes a FACWIN'), 'si' => t('Sí'), 'nop' => t('No'), 'aplM' => t('Canviar els marcats'),
      'segurP' => t('Es canviaran %s preus i el pes de %p articles. Continuar?'), 'fetP' => t('Pesos canviats')], JSON_UNESCAPED_UNICODE) ?>;
  var $ = function (i) { return document.getElementById(i); }, L = $('fwpl'), est = $('fwpest'), inp = $('fwpf'), cs = <?= json_encode(csrf()) ?>, D = null, nom = '', per = 0;   // per: període dels preus de T11TAR (0 = el d'avui)
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var avisa = function (m, c) { est.textContent = m; est.className = 'fwestat' + (c ? ' ' + c : ''); };
  var post = function (o) { var fd = new FormData(); fd.append('csrf', cs); Object.keys(o).forEach(function (k) { fd.append(k, o[k]); });
    return fetch('facwin.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().catch(function () { return { error: 'HTTP ' + r.status }; }); }).then(function (j) { if (j.error) throw new Error(j.error); return j; }); };
  var ocupat = false;
  async function fes(f) { if (ocupat) return; ocupat = true; $('fwpre').querySelectorAll('button').forEach(function (b) { b.disabled = true; });
    try { await f(); } catch (e) { avisa('✗ ' + T.err + ': ' + e.message, 'err'); }
    ocupat = false; $('fwpre').querySelectorAll('button').forEach(function (b) { b.disabled = false; }); compta(); }
  var eur = function (x) { return x == null ? '—' : x.toLocaleString('es-ES', { minimumFractionDigits: D.pvd, maximumFractionDigits: D.pvd }); };
  async function mira() {
    avisa(T.mira + ' ' + nom + '…', 'treballa'); L.innerHTML = '';
    var j = await post({ a: 'preus_mirar', nom: nom, per: per });
    if (j.pregunta) { var si = window.erpPregunta ? await window.erpPregunta(j.pregunta) : confirm(j.pregunta); if (!si) { avisa(''); return; } j = await post({ a: 'preus_mirar', nom: nom, per: per, forcar: 1 }); }
    D = j; avisa(''); pinta('');
  }
  // cada canvi: [clau, article, nom, tarifa, període, preu actual, preu nou, de baixa]
  function pinta(nota) {
    var h = '<h3>' + esc(nom) + '</h3>' + (nota ? '<div class="fwfet">✔ ' + esc(nota) + '</div>' : ''), c = D.canvis, vp = c.some(function (x) { return x[4] !== D.per; }), tr = {};
    c.forEach(function (x) { tr[x[3]] = 1; }); tr = Object.keys(tr);
    if (D.font === 'T11TAR') h += '<p class="fwfila"><label><b>' + esc(T.perT) + '</b> <select id="fwpp">' + T.pers.map(function (x) { return '<option value="' + x[0] + '"' + (x[0] === D.pert ? ' selected' : '') + '>' + esc(x[1]) + '</option>'; }).join('') + '</select></label></p>' + (D.pert !== D.per ? '<p class="fwpz">⚠ ' + esc(T.perN) + '</p>' : '');
    if (!c.length) h += '<p><b>' + esc(T.res) + '</b></p>';
    if (c.length || D.pesos.length) h += '<p class="fwfila"><button type="button" class="boto fwbgran fwpok" id="fwpa"></button></p>';
    if (c.length) h += '<p><b>' + esc(T.canv) + ': ' + c.length + '</b> · ' + D.iguals + ' ' + esc(T.ig) + '</p>' + (c.some(function (x) { return !x[6]; }) ? '<p class="fwpz">⚠ ' + esc(T.zero) + '</p>' : '')
      + (tr.length > 1 ? '<p class="fwfila"><select id="fwpt"><option value="">' + esc(T.totes) + '</option>' + tr.map(function (t) { return '<option value="' + t + '">' + t + ' - ' + esc(D.tars[t]) + '</option>'; }).join('') + '</select></p>' : '')
      + '<div class="rej fwplt"><table class="fwtgran"><thead><tr><th><input type="checkbox" id="fwpt0" checked></th><th>' + esc(T.cod) + '</th><th>' + esc(T.art) + '</th><th>' + esc(T.tar) + '</th>' + (vp ? '<th>' + esc(T.per) + '</th>' : '') + '<th class="n">' + esc(T.ara) + '</th><th class="n">' + esc(T.nou) + '</th></tr></thead><tbody>'
      + c.map(function (x) { return '<tr data-t="' + x[3] + '"' + (x[6] ? '' : ' class="z"') + '><td><input type="checkbox" class="fwpx" value="' + x[0] + '"' + (x[6] ? ' checked' : '') + '></td><td class="n">' + x[1] + '</td><td>' + esc(x[2]) + (x[7] ? ' <small>(' + esc(T.bx) + ')</small>' : '') + '</td><td>' + x[3] + ' - ' + esc(D.tars[x[3]]) + '</td>'
          + (vp ? '<td>' + x[4] + '</td>' : '') + '<td class="n">' + (x[5] == null ? '<small>' + esc(T.sense) + '</small>' : eur(x[5])) + '</td><td class="n nou">' + eur(x[6]) + '</td></tr>'; }).join('') + '</tbody></table></div>';
    // 2.844: la marca «Pes», a part i sense marcar. [article, nom, pes actual, pes a FACWIN, de baixa]
    if (D.pesos.length) h += '<h3>⚖ ' + esc(T.pes) + ': ' + D.pesos.length + '</h3><p>' + esc(T.pesT) + '</p><div class="rej fwplt"><table class="fwtgran"><thead><tr><th><input type="checkbox" id="fwpw0"></th><th>' + esc(T.cod) + '</th><th>' + esc(T.art) + '</th><th>' + esc(T.pesA) + '</th><th>' + esc(T.pesN) + '</th></tr></thead><tbody>'
      + D.pesos.map(function (x) { return '<tr><td><input type="checkbox" class="fwpx fwpw" value="P|' + x[0] + '"></td><td class="n">' + x[0] + '</td><td>' + esc(x[1]) + (x[4] ? ' <small>(' + esc(T.bx) + ')</small>' : '') + '</td><td>' + esc(x[2] ? T.si : T.nop) + '</td><td class="nou">' + esc(x[3] ? T.si : T.nop) + '</td></tr>'; }).join('') + '</tbody></table></div>';
    if (D.tarno.length) h += '<p>⚠ ' + esc(T.tarno) + ' <b>' + D.tarno.join(', ') + '</b></p>';
    if (D.no.length) h += '<details' + (D.no.length < 30 ? ' open' : '') + '><summary><b>⚠ ' + esc(T.no) + ': ' + D.no.length + '</b></summary><div class="rej fwplt"><table class="fwtgran"><tbody>' + D.no.map(function (x) { return '<tr><td class="n">' + x[0] + '</td><td>' + esc(x[1]) + '</td></tr>'; }).join('') + '</tbody></table></div></details>';
    L.innerHTML = h; compta();
  }
  var files = function () { return [].filter.call(L.querySelectorAll('.fwpx'), function (c) { return !c.closest('tr').hidden; }); };   // només les de la tarifa que es veu
  var marcats = function () { return files().filter(function (c) { return c.checked; }).map(function (c) { return c.value; }); };
  function compta() { var b = $('fwpa'); if (!b) return; var n = marcats().length; b.textContent = '✔ ' + (D.pesos.length ? T.aplM : T.apl) + ' (' + n + ')'; b.disabled = ocupat || !n; }
  L.addEventListener('change', function (e) {
    if (e.target.id === 'fwpp') { per = +e.target.value; fes(mira); return; }
    if (e.target.id === 'fwpt') L.querySelectorAll('tr[data-t]').forEach(function (r) { r.hidden = e.target.value !== '' && r.dataset.t !== e.target.value; });
    if (e.target.id === 'fwpw0') L.querySelectorAll('.fwpw').forEach(function (c) { c.checked = e.target.checked; });
    if (e.target.id === 'fwpt0') files().forEach(function (c) { if (!c.classList.contains('fwpw')) c.checked = e.target.checked && !c.closest('tr').classList.contains('z'); });   // els de 0, només un per un
    compta();
  });
  L.addEventListener('click', function (e) {
    var p = e.target.closest('button[data-n]');
    if (p) { fes(async function () { nom = p.dataset.n; per = 0; avisa(T.con, 'treballa'); await post({ a: 'preus_ftp', nom: nom }); await mira(); }); return; }
    if (!e.target.closest('#fwpa')) return;
    var tria = marcats(); if (!tria.length) return;
    var np = tria.filter(function (k) { return k.slice(0, 2) === 'P|'; }).length, q = np ? T.segurP.replace('%s', tria.length - np).replace('%p', np) : T.segur.replace('%s', tria.length);
    (window.erpPregunta ? window.erpPregunta(q) : Promise.resolve(confirm(q))).then(function (si) { if (si) fes(async function () {
      avisa('…', 'treballa'); var j = await post({ a: 'preus_aplicar', nom: nom, per: per, tria: JSON.stringify(tria) });
      D = await post({ a: 'preus_mirar', nom: nom, per: per, forcar: 1 }); avisa(''); pinta(T.fet + ': ' + j.n + (j.np ? ' · ' + T.fetP + ': ' + j.np : '') + '. ' + (D.font === 'T11TAR' && D.pert !== D.per ? T.perN : T.caixa));
    }); });
  });
  $('fwpftp').addEventListener('click', function () { fes(async function () {
    avisa(T.con, 'treballa'); L.innerHTML = ''; var j = await post({ a: 'preus_ftp' }); avisa('');
    L.innerHTML = !j.ftp.length ? '<p>' + esc(T.capf) + '</p>' : '<p><b>' + esc(T.tria) + '</b></p><div class="rej fwplt"><table class="fwtgran"><thead><tr><th>' + esc(T.paq) + '</th><th>' + esc(T.bot) + '</th><th>' + esc(T.data) + '</th><th></th></tr></thead><tbody>'
      + j.ftp.map(function (x) { return '<tr><td>' + esc(x.nom) + '</td><td>' + (x.botiga == null ? '' : x.botiga) + '</td><td>' + esc(x.data) + '</td><td><button type="button" class="boto" data-n="' + esc(x.nom) + '">€ ' + esc(T.veure) + '</button></td></tr>'; }).join('') + '</tbody></table></div>';
  }); });
  $('fwpfit').addEventListener('click', function () { inp.value = ''; inp.click(); });
  inp.addEventListener('change', function () { var fl = inp.files[0]; if (!fl) return; fes(async function () {
    nom = fl.name.replace(/\.mmm$/i, '').replace(/[^A-Za-z0-9_-]/g, '_').slice(0, 80) + '.MMM'; per = 0; L.innerHTML = '';
    var tros = 1024 * 1024, n = Math.max(1, Math.ceil(fl.size / tros));
    for (var k = 0; k < n; k++) { avisa(T.puja + ' ' + fl.name + ' ' + Math.round((k + 1) * 100 / n) + '%', 'treballa'); await post({ a: 'pujar', nom: nom, part: k, total: n, dades: fl.slice(k * tros, (k + 1) * tros) }); }
    await mira();
  }); });
})();
</script>
<?php // 2.777 (15/12/2026): PLANTILLES D'ENCÀRRECS d'una botiga com al seu tpvwin: el que aquí sobra fa encàrrecs de més ?>
<div id="fwpla" class="fitxa fwpre" hidden>
 <p><b><?= h(t('Deixa les plantilles d\'encàrrecs d\'una botiga igual que al seu programa vell (tpvwin).')) ?></b></p>
 <p class="fwfila"><label><b><?= h(t('Botiga')) ?></b> <select id="fwplb"><option value=""></option><?php foreach (q('SELECT em_cod, em_nom FROM t49ten WHERE em_cod > 0 AND NOT (COALESCE(em_baja, 0) <> 0) ORDER BY em_cod') as $r) echo '<option value="' . (int)$r['em_cod'] . '">' . (int)$r['em_cod'] . ' - ' . h((string)$r['em_nom']) . '</option>'; ?></select></label>
  <button type="button" class="boto fwbgran" id="fwplfb">📂 <?= h(t('Triar el fitxer T70ENCL.DB')) ?></button><input type="file" id="fwplf" accept=".db,.DB" hidden>
  <span id="fwplest" class="fwestat" aria-live="polite"></span></p>
 <p class="mut"><?= h(t('El fitxer és a la carpeta C:\\tpvwin de l\'ordinador de la caixa d\'aquella botiga.')) ?></p>
 <div id="fwpll"></div>
</div>
<script>
(function () {
  var T = <?= json_encode(['mira' => t('Mirant'), 'err' => t('Error'), 'bot' => t('Tria la botiga.'), 'S' => t('Sobren: aquí hi són i al programa vell ja no'), 'C' => t('Canvien: queden com al programa vell'), 'F' => t('Falten: s\'afegiran'),
      'cli' => t('Client'), 'dies' => t('Dies'), 'ara' => t('Ara'), 'nou' => t('Quedarà'), 'res' => t('Les plantilles ja són iguals que les del programa vell: no hi ha res per canviar.'), 'toc' => t('canviada a la Caixa: mira-la abans de marcar-la'),
      'tre' => t('treballador'), 'apl' => t('Deixar com al programa vell'), 'segur' => t('Es canviaran les plantilles de %s clients. Continuar?'), 'fet' => t('Plantilles arreglades'), 'hi' => t('Clients amb plantilla'), 'aq' => t('aquí'), 'al' => t('al programa vell'),
      'cap' => t('Cap plantilla coincideix: segur que és el fitxer d\'aquesta botiga?')], JSON_UNESCAPED_UNICODE) ?>;
  var $ = function (i) { return document.getElementById(i); }, L = $('fwpll'), est = $('fwplest'), inp = $('fwplf'), cs = <?= json_encode(csrf()) ?>, fit = null, D = null, ocupat = false;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var avisa = function (m, c) { est.textContent = m; est.className = 'fwestat' + (c ? ' ' + c : ''); };
  function post(a, tria) { var fd = new FormData(); fd.append('csrf', cs); fd.append('a', a); fd.append('botiga', $('fwplb').value); if (tria) fd.append('tria', JSON.stringify(tria)); fd.append('dades', fit, 'T70ENCL.DB');
    return fetch('facwin.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().catch(function () { return { error: 'HTTP ' + r.status }; }); }).then(function (j) { if (j.error) throw new Error(j.error); return j; }); }
  var marcats = function () { return [].filter.call(L.querySelectorAll('.fwplx'), function (c) { return c.checked; }).map(function (c) { return c.value; }); };
  function compta() { var b = $('fwpla1'); if (!b) return; var n = marcats().length; b.textContent = '✔ ' + T.apl + ' (' + n + ')'; b.disabled = ocupat || !n; }
  // cada fila: [clau, tipus, client, treballador, nom, dies, ara, nou, tocada a la Caixa]
  function pinta(nota) {
    var h = (nota ? '<div class="fwfet">✔ ' + esc(nota) + '</div>' : '') + '<p><b>' + esc(T.hi) + ':</b> ' + D.aqui + ' ' + esc(T.aq) + ' · ' + D.alla + ' ' + esc(T.al) + '</p>';
    if (!D.files.length) h += '<p><b>' + esc(T.res) + '</b></p>';
    else {
      if (!D.iguals) h += '<p class="fwpz">⚠ ' + esc(T.cap) + '</p>';
      h += '<p><button type="button" class="boto fwbgran fwpok" id="fwpla1"></button></p>';
      ['S', 'C', 'F'].forEach(function (t) { var l = D.files.filter(function (x) { return x[1] === t; }); if (!l.length) return;
        h += '<h3>' + esc(T[t]) + ' (' + l.length + ')</h3><div class="rej fwplt"><table class="fwtgran"><thead><tr><th></th><th>' + esc(T.cli) + '</th><th>' + esc(T.dies) + '</th><th>' + esc(T.ara) + '</th><th>' + esc(T.nou) + '</th></tr></thead><tbody>'
          + l.map(function (x) { return '<tr' + (t === 'S' ? ' class="z"' : '') + '><td><input type="checkbox" class="fwplx" value="' + esc(x[0]) + '"' + (x[8] || !D.iguals ? '' : ' checked') + '></td><td>' + x[2] + ' ' + esc(x[3] ? T.tre : x[4]) + (x[8] ? '<br><small class="fwpz">⚠ ' + esc(T.toc) + '</small>' : '') + '</td><td>' + esc(x[5].join(' ')) + '</td><td>' + esc(x[6] || '—') + '</td><td>' + esc(x[7] || '—') + '</td></tr>'; }).join('') + '</tbody></table></div>'; });
    }
    L.innerHTML = h; compta();
  }
  async function fes(f) { if (ocupat) return; ocupat = true; compta(); try { await f(); } catch (e) { avisa('✗ ' + T.err + ': ' + e.message, 'err'); } ocupat = false; compta(); }
  function mira() { if (!fit) return; L.innerHTML = ''; D = null; if (!$('fwplb').value) { avisa(T.bot, 'err'); return; } fes(async function () { avisa(T.mira + '…', 'treballa'); D = await post('plan_mirar'); avisa(''); pinta(''); }); }
  $('fwplfb').addEventListener('click', function () { if (!$('fwplb').value) { avisa(T.bot, 'err'); $('fwplb').focus(); return; } inp.value = ''; inp.click(); });
  inp.addEventListener('change', function () { fit = inp.files[0] || null; mira(); });
  $('fwplb').addEventListener('change', function () { avisa(''); mira(); });
  L.addEventListener('change', compta);
  L.addEventListener('click', function (e) {
    if (!e.target.closest('#fwpla1')) return; var tria = marcats(); if (!tria.length) return; var q = T.segur.replace('%s', tria.length);
    (window.erpPregunta ? window.erpPregunta(q) : Promise.resolve(confirm(q))).then(function (si) { if (si) fes(async function () { avisa('…', 'treballa'); D = await post('esborrar_plan', tria); avisa(''); pinta(T.fet + ': ' + D.n); }); });
  });
})();
</script>
<form id="fwftp" class="fitxa fwftp" hidden onsubmit="return false" autocomplete="off">
 <p class="nota"><?= h(t('La connexió Caixa de FACWIN: el FTP on FACWIN i les caixes deixen i recullen els paquets. És la mateixa fitxa que la caixa (Funcions › Gestió › Comunicacions › Configuració FTP): el que canviïs aquí també val per a la caixa.')) ?></p>
 <div class="fwgrid">
  <span>FTP</span><input name="host" value="<?= h($fc['host']) ?>" style="width:360px">
  <span><?= h(t('Usuari')) ?></span><input name="usuario" value="<?= h($fc['usuario']) ?>" style="width:260px">
  <?php // 2.259 (30/11/2026, l'usuari: «en la actualización FACWIN la contraseña de FTP no se guarda»): sí que es desava, però la casella es buida
        // (no s'ensenya) i no ho deia: ara al costat surt «🔒 Clau desada» (o «Sense clau») i canvia en desar ?>
  <span><?= h(t('Clau')) ?></span><div><input type="text" class="pwd" name="clave" data-veure="ftp" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore value="" placeholder="<?= $fc['clave'] !== '' ? h('•••••• ' . t('(en blanc = no canviar-la)')) : '' ?>" style="width:260px<?= $fc['clave'] !== '' ? ';background:#e3f4e4;border:2px solid #2e7d32' : '' ?>">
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
 .fwcarp button.fwer1{color:#c00;font-weight:800;font-size:17px;padding:7px 18px}.fwer{display:flex;gap:40px;justify-content:center;flex-wrap:wrap;padding:40px 10px}.fwer[hidden]{display:none}.fwer button{display:flex;flex-direction:column;align-items:center;gap:14px;width:260px;padding:30px 10px;border:2px solid #b9b9b9;border-radius:18px;background:linear-gradient(#fff,#eee);box-shadow:0 3px 8px #0003;color:#000;font:800 30px system-ui,sans-serif;cursor:pointer}.fwer button:hover{background:#fff7d6}
  .fwcarp button.on{background:#fff;font-weight:700;margin-bottom:-2px;border-bottom:2px solid #fff}.fwgrid{display:grid;grid-template-columns:110px 1fr;gap:8px 10px;align-items:center;max-width:760px;margin:10px 0}</style>
<script>
(function () {
  var cs = <?= json_encode(csrf()) ?>, fp = document.getElementById('fwftp'), est = document.getElementById('fwftpest');
  function carpeta(c) { document.querySelectorAll('.fwcarp button').forEach(function (b) { b.classList.toggle('on', b.dataset.c === c); });
    fp.hidden = c !== 'ftp'; document.getElementById('fwenv').hidden = c !== 'env'; document.getElementById('fitxa').hidden = c !== 'paq' && c !== 'cop';
    document.getElementById('fwrep').hidden = c !== 'rep'; document.getElementById('fwpre').hidden = c !== 'pre'; document.getElementById('fwpla').hidden = c !== 'pla'; document.getElementById('fwer').hidden = c !== 'er'; try { history.replaceState(null, '', c === 'rep' ? '#rep' : location.pathname + location.search); } catch (e) {} if (c === 'rep') window.fwRepetits();   // 2.590 (#rep: en tornar de l'apunt, la llista)
    // 2.291: Recollir = de l'FTP; Entrar còpies = els fitxers de còpia de FACWIN (abans, «De la xarxa» dins de Recollir)
    var cop = c === 'cop'; document.querySelector('.fwori').hidden = cop; document.getElementById('fwrebuts').hidden = cop; document.getElementById('fwxar').hidden = !cop; }
  document.querySelector('.fwcarp').addEventListener('click', function (e) { var b = e.target.closest('button[data-c]'); if (b) carpeta(b.dataset.c); });
  document.getElementById('fwftpb').addEventListener('click', function () { carpeta('ftp'); });
  document.getElementById('fwer').addEventListener('click', function (e) { var b = e.target.closest('button[data-ir]'); if (b) carpeta(b.dataset.ir); });   // 2.718
  if (location.hash === '#rep') document.addEventListener('DOMContentLoaded', function () { carpeta('rep'); });
  // 2.711: des del menú «Enviar i rebre FACWIN» (facwin.php?c=env / ?c=paq) s'obre directament aquella carpeta
  var cIni = (location.search.match(/[?&]c=(ftp|env|paq|cop|rep|er|pre|pla)\b/) || [])[1]; if (cIni) document.addEventListener('DOMContentLoaded', function () { carpeta(cIni); });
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
<div id="fwaftp"></div>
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
  <label class="c"><span><?= h(t('Base de dades')) ?></span><select id="fwmotor"><option value="mysql"<?= motor_bd() === 'mysql' ? ' selected' : '' ?>>MariaDB</option><option value="pgsql"<?= motor_bd() === 'pgsql' ? ' selected' : '' ?>>PostgreSQL</option></select></label><?php // 2.692 ?>
  <label class="c"><span><?= h(t('Any del paquet')) ?></span><input type="number" id="fwany" min="1990" max="2100" style="width:9ch" value="<?= any_actual() ?>"></label>
  <button type="button" id="fwmirar" class="boto"><?= h(t('Mirar què falta')) ?></button>
  <button type="button" id="fwtraspas" class="boto fwtraspas" disabled title="<?= h(t('Primer cal mirar què falta')) ?>">⇄ <?= h(t('Traspassar')) ?></button><?php // 2.75 (l'usuari: «no tendría de poner letrero de traspasar») ?>
  <button type="button" id="fwanysb" class="boto">📊 <?= h(t('Quins anys hi ha')) ?></button>
  <span id="fwestat" class="fwestat" aria-live="polite"></span>
</div>
<p class="nota"><?= h(t('Només entra el que falta: el que ja hi és (mateixa clau) no es toca. Albarans, factures, diari i la resta de documents: només des de la data (buida = tots). Clients, articles i la resta de fitxers: tots els que falten.')) ?></p>
<div id="fwanys"></div><div id="fwfets"></div><style>dialog.dpregunta.fwapd{max-width:min(1080px,96vw);width:96vw;text-align:left;color:#000}dialog.fwapd .botons button{color:#000;background:#fff;border:1px solid #9c9583}dialog.fwapd .botons button[data-v=ok]{background:#c8f0cc;border:2px solid #2e7d32}.fwapl{max-height:58vh;overflow:auto;margin-bottom:8px}.fwap{border:1px solid #c9a46b;border-radius:8px;padding:8px 10px;margin:0 4px 10px 0}.fwap.falta{border:2px solid #b3261e}.fwap h4{margin:0 0 6px}
 .fwapdos{display:flex;flex-wrap:wrap;gap:6px 18px}.fwapc{flex:1 1 400px;min-width:0;overflow-x:auto}.fwapc table{border-collapse:collapse;width:100%;font-size:13px}.fwapc td{padding:2px 6px;border-bottom:1px solid #e6e1d8}.fwapc td.n{text-align:right;white-space:nowrap}.fwapc td.dif{background:#ffe9a8;font-weight:700}
 .fwapo{display:flex;flex-wrap:wrap;gap:4px 18px;margin-top:6px}.fwapo label{cursor:pointer}dialog.dpregunta p.fwapf{margin:0 0 8px;color:#b3261e;font-weight:700}
 .fwfet{display:inline-block;margin:4px 8px 4px 0;padding:8px 16px;border-radius:8px;background:#c8f0cc;border:2px solid #2e7d32;color:#000;font-weight:700;font-size:16px}</style>
<div id="fwsobra"></div><?php // 2.629: el que hi ha aquí i ja no és a FACWIN ?>
<style>#fwsobra{color:#000}#fwsobra .fwsq{border:2px solid #b45309;border-radius:10px;background:#fffaf0;padding:8px 12px;margin:10px 0}#fwsobra h3{margin:0 0 4px}#fwsobra .fwsl{max-height:46vh;overflow:auto;margin:6px 0}
 #fwsobra table{border-collapse:collapse;width:100%;font-size:14px;background:#fff}#fwsobra td,#fwsobra th{border-bottom:1px solid #e6e1d8;padding:4px 8px;text-align:left;vertical-align:top;color:#000}#fwsobra tr.bloc td{background:#f3f0ea}#fwsobra td:first-child input{width:20px;height:20px}
 #fwsobra button{color:#000}#fwsobra .fwsesb{background:#ffd6d1;border:2px solid #b3261e;border-radius:8px;padding:6px 16px;font-weight:700;cursor:pointer}#fwsobra .fwsesb:disabled{opacity:.5;cursor:default}</style>
<style>.fwbls{display:flex;flex-wrap:wrap;gap:10px;margin:6px 0 10px}.fwbl{flex:1 1 300px;max-width:420px;border:2px solid #c9c2b2;border-radius:10px;background:#f6f4ef;color:#000;padding:8px 12px}.fwbl.on{border-color:#2e7d32;background:#eef8ee}
 .fwbl h4{margin:0 0 6px;font-size:18px}.fwbl label{display:block;font-size:16px;margin:4px 0;cursor:pointer}.fwbl input{width:20px;height:20px;vertical-align:-4px}.fwbl small{display:block;margin:3px 0;font-size:13px}.fwbl button{margin-top:6px;color:#000}.fwblv h4{margin:6px 0;font-size:17px}</style>
<div id="fwllista" class="fwllista"></div>
</form>
<script>
(function () {
  var f = document.getElementById('fitxa'), csrf = f.dataset.csrf, fit = document.getElementById('fwfit'), est = document.getElementById('fwestat'), ll = document.getElementById('fwllista');
  var paquets = [], nId = 0;   // [{nom, taules:[...]}]
  // 2.71 (l'usuari ha de poder deixar fora taules que ha tocat a fleca360: plantilles, predefinits...): casella per taula
  ll.addEventListener('change', function (ev) { var c = ev.target.closest('.fwtria'); if (!c) return; paquets.forEach(function (p) { p.taules.forEach(function (t) { if (t.id === +c.dataset.id) { t.no = !c.checked; if (c.checked && p.bl && !t.sn && !t.sob) t.sn = true; } }); }); pinta(); });
  // 2.839 (l'usuari: «serían datos albaranes, facturas de venta y compra y contabilidad», «al entrar decidir qué falta»): el paquet de l'empresa surt per blocs;
  // de cada un es tria si entra el que falta i si es posa el que ha canviat. Els altres fitxers, desmarcats (no es miren fins que es marquen)
  var B = <?= json_encode([['ven', t('Albarans de venda'), ['albcab', 'alblin', 'albpag']], ['fac', t('Factures de venda'), ['faccabc', 'faclin', 'facrec', 'facrem']], ['com', t('Compres: albarans i factures'), ['albmc', 'albml', 'albmi', 'albmlp', 'albmped', 'facmc', 'facml']],
            ['cpt', t('Comptabilitat'), ['diario', 'subcta', 'saldos']], ['fit', t('Clients, proveïdors i articles'), ['clients', 'proveed', 'articles']], ['res', t('Tota la resta'), []]], JSON_UNESCAPED_UNICODE) ?>;
  var BT = <?= json_encode(['n' => t('Entrar el que falta'), 'c' => t('Posar el que ha canviat a FACWIN'), 'aqui' => t('tocats aquí (devolucions de la botiga o ja facturats): es deixen com estan'), 'quins' => t('Veure quins'), 'nou' => t('falta'), 'can' => t('canviat'), 'ara' => t('ara aquí'), 'mirar' => t('encara no s\'ha mirat'), 'taules' => t('Veure taula per taula'), 'tria' => t('Marca el que vols entrar i prem Traspassar'), 'mes' => t('i més'), 'bi' => t('Tot igual')], JSON_UNESCAPED_UNICODE) ?>;
  var blDe = function (t) { for (var i = 0; i < 5; i++) if (B[i][2].indexOf(t.desti) >= 0) return B[i][0]; return 'res'; };
  var posaBl = function (p) { p.taules.forEach(function (t) { var b = p.bl[blDe(t)]; t.sn = b.n; t.sob = b.c; t.no = !b.n && !b.c; }); };
  function preparaBlocs() { paquets.forEach(function (p) { if (p.botiga != null || p.bl) return; p.bl = {}; B.forEach(function (b) { p.bl[b[0]] = { n: b[0] !== 'res', c: false }; });
    if (!p.taules.some(function (t) { return t.desti && blDe(t) !== 'res' && blDe(t) !== 'fit'; })) p.bl.res.n = true; posaBl(p); }); }
  function blocsHtml(p, ip) {
    return '<p><b>' + esc(BT.tria) + '</b></p><div class="fwbls">' + B.map(function (b) {
      var ts = p.taules.filter(function (t) { return t.desti && blDe(t) === b[0]; }); if (!ts.length) return '';
      var e = p.bl[b[0]], mirat = ts.every(function (t) { return t.falten != null; }), su = function (c) { return ts.reduce(function (s, t) { return s + (t[c] || 0); }, 0); }, fa = su('falten'), re = su('rep'), da = su('difap'), aq = su('aqui'), en = su('entrades'), det = [];
      ts.forEach(function (t) { (t.det || []).forEach(function (x) { det.push(x); }); });
      var op = function (k, n, txt) { return '<label><input type="checkbox" class="fwblc" data-p="' + ip + '" data-b="' + b[0] + '" data-k="' + k + '"' + (e[k] ? ' checked' : '') + '> ' + esc(txt) + (mirat ? ': <b>' + n + '</b>' : '') + '</label>'; };
      return '<div class="fwbl' + (e.n || e.c ? ' on' : '') + '"><h4>' + esc(b[1]) + '</h4>' + op('n', fa, BT.n) + op('c', re, BT.c) + (!mirat ? '<small>' + esc(BT.mirar) + '</small>' : !fa && !re && !da ? '<span class="fwok">✔ ' + esc(BT.bi) + '</span>' : '')
        + (da ? '<small style="color:#b45309"><b>⚠ ' + da + ' ' + esc(T.difap) + '</b></small>' : '') + (aq ? '<small>🔒 ' + aq + ' ' + esc(BT.aqui) + '</small>' : '') + (en ? '<span class="fwok">⇄ ' + esc(T.fet) + ': ' + en + '</span>' : '')
        + (det.length ? '<button type="button" class="boto fwblq" data-p="' + ip + '" data-b="' + b[0] + '">🔍 ' + esc(BT.quins) + ' (' + det.length + (det.length >= 1200 ? '+' : '') + ')</button>' : '') + '</div>'; }).join('') + '</div><div class="fwblv" id="fwblv' + ip + '">' + (p.veu ? quinsHtml(p) : '') + '</div>';
  }
  function quinsHtml(p) { var b = B.filter(function (x) { return x[0] === p.veu; })[0], eu = function (x) { return Number(x).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }, l = [];
    p.taules.forEach(function (t) { if (t.desti && blDe(t) === p.veu) (t.det || []).forEach(function (x) { l.push([t.nom.replace(/\.db$/i, ''), x]); }); });
    return '<h4>' + esc(b[1]) + '</h4><div class="rej" style="max-height:46vh;overflow:auto"><table><tbody>' + l.map(function (y) { var x = y[1]; return '<tr><td><b>' + esc(x[0] === 'n' ? BT.nou : BT.can) + '</b></td><td>' + esc(y[0]) + '</td><td><b>' + esc(x[1]) + '</b></td><td>' + esc(x[2].split('-').reverse().join('/')) + '</td><td>' + x[3] + ' ' + esc(x[6] || '') + '</td><td class="n">' + eu(x[4]) + '</td><td>' + (x[5] != null && x[5] !== x[4] ? '<b style="color:#b45309">' + esc(BT.ara) + ' ' + eu(x[5]) + '</b>' : '') + '</td></tr>'; }).join('') + '</tbody></table></div>'; }
  ll.addEventListener('click', function (ev) { var c = ev.target.closest('.fwblq'); if (!c) return; var p = paquets[+c.dataset.p]; p.veu = p.veu === c.dataset.b ? '' : c.dataset.b; pinta(); });
  ll.addEventListener('change', async function (ev) { var c = ev.target.closest('.fwblc'); if (!c) return; var p = paquets[+c.dataset.p]; p.bl[c.dataset.b][c.dataset.k] = c.checked; posaBl(p); pinta();
    if (c.checked && pasAra >= 3 && p.taules.some(function (t) { return t.desti && !t.no && t.falten == null; })) { ocupat(true); try { await recorre('mirar', false, false, true); avisa(''); pas(3); } catch (e) { avisa(T.error + ': ' + e.message, true); } ocupat(false); }
    else if (pasAra > 3) { pas(3); } });
  var T = <?= json_encode(['puja' => t('Pujant'), 'obre' => t('Obrint'), 'mira' => t('Mirant'), 'entra' => t('Entrant'), 'fet' => t('Fet'), 'cap' => t('Tria primer els paquets.'), 'aldia' => t('Al dia'), 'res' => t('No falta res.'), 'segur' => t('S\'entraran %s files que falten. Continuar?'), 'segurC' => t('S\'entraran %s files noves i es canviaran %c que ja hi són. Continuar?'), 'error' => t('Error'),
            'difap' => t('apunts amb el mateix número i dades diferents'), 'apTit' => t('Apunts amb el mateix número i dades diferents'),
            'apExp' => t('Aquests apunts de FACWIN tenen un número que ja hi és, però les dades no són iguals. Mira\'ls i tria què se\'n fa.'), 'apAqui' => t('A fleca360 ara'), 'apFw' => t('A FACWIN'),
            'apCan' => t('Canviar-lo pel de FACWIN'), 'apAlt' => t('És un altre apunt: entrar-lo amb número nou'), 'apNo' => t('Deixar-lo com està'), 'apTan' => t('període tancat.'), 'apNum' => t('Apunt'),
            'apFalta' => t('Falta triar:'), 'apResta' => t('Deixar com estan els que no he triat'), 'acc' => t('Acceptar'), 'canc' => t('Cancel·lar'),
            'apFets' => t('Apunts canviats'), 'apNous' => t('Apunts amb número nou'), 'rep' => t('repetides')], JSON_UNESCAPED_UNICODE) ?>;
  var post = function (dades) { var fd = new FormData(); fd.append('csrf', csrf); fd.append('motor', document.getElementById('fwmotor').value); Object.keys(dades).forEach(function (k) { fd.append(k, dades[k]); });
    return fetch('facwin.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().catch(function () { return { error: 'HTTP ' + r.status }; }); }).then(function (j) { if (j.error) throw new Error(j.error); return j; }); };
  var avisa = function (m, err) { est.textContent = m; est.className = 'fwestat' + (err ? ' err' : ''); };
  // 2.72: passos 1 2 3 (verd quan està fet) i botons inactius mentre treballa
  var pasAra = 1;
  var pas = function (n) { pasAra = n; for (var i = 1; i <= 3; i++) { var li = document.getElementById('fwp' + i); li.classList.toggle('fet', i < n || n > 3); li.classList.toggle('actiu', i === n); } var bt = document.getElementById('fwtraspas'); if (bt) bt.disabled = n !== 3; };
  var ocupat = function (b) {
    f.classList.toggle('fwocupat', b); est.classList.toggle('treballa', b);
    ['fwfit', 'fwdes', 'fwany', 'fwmirar', 'fwentrar', 'fwtraspas'].forEach(function (id) { var e = document.getElementById(id); if (e) e.disabled = b; });
    ll.querySelectorAll('.fwtria,.fwblc').forEach(function (c) { c.disabled = b; });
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
    paquets.forEach(function (p, ip) {
      var bones = p.taules.filter(function (t) { return t.desti; }), salta = p.taules.filter(function (t) { return !t.desti; });
      var falta = bones.filter(function (t) { return t.falten; }).sort(function (a, b) { return b.falten - a.falten; });
      var resta = bones.filter(function (t) { return !t.falten; });
      var tot = falta.reduce(function (s, t) { return s + t.falten; }, 0), ent = bones.reduce(function (s, t) { return s + (t.entrades || 0); }, 0);
      h += '<h3>' + esc(p.nom) + (p.botiga != null ? ' · ' + <?= json_encode(t('Botiga')) ?> + ' ' + p.botiga : '') + (p.any ? ' · ' + <?= json_encode(t('Any')) ?> + ' ' + p.any : '') + '<small class="fwresum"> · ' + bones.length + ' ' + <?= json_encode(t('taules')) ?>
         + (falta.length ? ' · ' + <?= json_encode(t('falten')) ?> + ' ' + tot + ' ' + <?= json_encode(t('files en')) ?> + ' ' + falta.length : '') + (ent ? ' · ' + <?= json_encode(t('entrades')) ?> + ' ' + ent : '') + '</small></h3>';
      if (p.bl) h += blocsHtml(p, ip) + '<details class="fwsaltades"><summary>' + esc(BT.taules) + '</summary>';
      h += '<div class="rej"><table>' + cap + '<tbody>' + falta.map(fila).join('') + resta.map(fila).join('') + '</tbody></table></div>';
      if (p.bl) h += '</details>';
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
    paquets = []; ll.innerHTML = ''; document.getElementById('fwsobra').innerHTML = ''; pas(1); if (!llf.length) return; ocupat(true);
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
        j.taules.forEach(function (t) { t.id = ++nId; }); paquets.push({ nom: fl.name, any: j.any, botiga: j.botiga, taules: j.taules }); pinta();
      }
      if (paquets.length) { avisa(''); pas(2); }
    } catch (e) { avisa(T.error + ': ' + e.message, true); ocupat(false); return; }
    ocupat(false);
    if (paquets.length) desPas1();   // 2.265: es mira què falta i s'atura · 2.644: abans, es tria Traspassar o Esborrar-ho tot
  }
  // 2.265: D'ON ES RECULL + Acceptar: Internet (FTP) → es recullen de l'FTP i surt la llista marcada; xarxa → es trien els fitxers
  document.getElementById('fworiok').addEventListener('click', function () {
    var o = (document.querySelector('input[name="fwori"]:checked') || {}).value || 'ftp';
    document.getElementById('fwxar').hidden = o !== 'xar'; document.getElementById('fwrebuts').hidden = o !== 'ftp';
    document.getElementById('fwaftp').hidden = o !== 'ftp';
    if (o === 'xar') fit.click(); else mirarFtp();
  });
  // 2.707 (l'usuari: «en recoger ha de enseñar lo que llega y hemos de seleccionar lo que queremos»): primer es veu el que hi ha a l'FTP
  //   (sense baixar res), tot desmarcat; es marquen els paquets i ⬇ Recollir els marcats; després surten a la llista de recollits
  var af = document.getElementById('fwaftp');
  async function mirarFtp() {
    ocupat(true); avisa(<?= json_encode(t('Connectant amb l\'FTP…')) ?>);
    try {
      var j = await post({ a: 'rec_ftp', mirar: 1 }); ocupat(false); avisa('');
      pintaRebuts(j.llista);
      if (!j.ftp.length) { af.innerHTML = '<p class="mut">' + <?= json_encode(t('A l\'FTP no hi ha cap paquet nou.')) ?> + '</p>'; return; }
      af.innerHTML = '<p><b>🌐 ' + <?= json_encode(t('Paquets que hi ha a l\'FTP (marca els que vols recollir)')) ?> + '</b></p><div class="rej"><table class="fwtgran"><thead><tr><th><input type="checkbox" id="fwafall"></th><th>' + <?= json_encode(t('Paquet')) ?> + '</th><th>' + <?= json_encode(t('Botiga')) ?> + '</th><th>' + <?= json_encode(t('Data')) ?> + '</th><th class="n">KB</th></tr></thead><tbody>'
        + j.ftp.map(function (x) { return '<tr><td><input type="checkbox" class="fwaf" value="' + esc(x.nom) + '"></td><td>' + esc(x.nom) + '</td><td>' + (x.botiga == null ? '' : x.botiga) + '</td><td>' + esc(x.data) + '</td><td class="n">' + Math.ceil(x.mida / 1024) + '</td></tr>'; }).join('')
        + '</tbody></table></div><div class="fwfila"><button type="button" class="boto fwbgran" id="fwafok">⬇ ' + <?= json_encode(t('Recollir els marcats')) ?> + '</button></div>';
    } catch (e) { avisa(T.error + ': ' + e.message, true); ocupat(false); }
  }
  af.addEventListener('change', function (e) { if (e.target.id === 'fwafall') af.querySelectorAll('.fwaf').forEach(function (c) { c.checked = e.target.checked; }); });
  af.addEventListener('click', async function (e) {
    if (!e.target.closest('#fwafok')) return;
    var n = [].map.call(af.querySelectorAll('.fwaf:checked'), function (c) { return c.value; });
    if (!n.length) { avisa(T.cap, true); return; }
    ocupat(true); avisa(<?= json_encode(t('Recollint…')) ?>);
    try {
      var j = await post({ a: 'rec_ftp', noms: JSON.stringify(n) }); ocupat(false);
      avisa(<?= json_encode(t('Recollits')) ?> + ': ' + j.fets.length + (j.errs.length ? ' · ✗ ' + j.errs.join(', ') : ''), !!j.errs.length);
      af.innerHTML = ''; pintaRebuts(j.llista);
    } catch (er) { avisa(T.error + ': ' + er.message, true); ocupat(false); }
  });
  // ---- 2.156: paquets recollits de l'FTP (carpeta RECIBIR de l'empresa): llista, instal·lar els marcats, anul·lar ----
  var rb = document.getElementById('fwrebuts');
  function pintaRebuts(l) {
    if (!l || !l.length) { rb.innerHTML = '<p class="mut">' + <?= json_encode(t('No ha arribat cap paquet. Tria d\'on es recull i prem Acceptar.')) ?> + '</p>'; return; }
    rb.innerHTML = '<p><b>📥 ' + <?= json_encode(t('Recollits (marca els que vols entrar)')) ?> + '</b></p><div class="rej"><table class="fwtgran"><thead><tr><th><input type="checkbox" id="fwrball"></th><th>' + <?= json_encode(t('Paquet')) ?> + '</th><th>' + <?= json_encode(t('Botiga')) ?> + '</th><th>' + <?= json_encode(t('Data')) ?> + '</th><th class="n">KB</th></tr></thead><tbody>'
      + l.map(function (x) { return '<tr><td><input type="checkbox" class="fwrb" value="' + esc(x.nom) + '"></td><td>' + esc(x.nom) + '</td><td>' + (x.botiga == null ? '' : x.botiga) + '</td><td>' + esc(x.data) + '</td><td class="n">' + Math.ceil(x.mida / 1024) + '</td></tr>'; }).join('')
      + '</tbody></table></div><div class="fwfila"><button type="button" class="boto fwbgran" id="fwrbins">⇄ ' + <?= json_encode(t('Entrar els marcats')) ?> + '</button><button type="button" class="boto sec fwbgran" id="fwrbanul">✖ ' + <?= json_encode(t('Anul·lar els marcats')) ?> + '</button></div>';
  }
  var marcats = function () { return [].map.call(rb.querySelectorAll('.fwrb:checked'), function (c) { return c.value; }); };
  async function instalaRebuts(noms) {
    if (!noms.length) { avisa(T.cap, true); return; }
    paquets = []; ll.innerHTML = ''; document.getElementById('fwsobra').innerHTML = ''; pas(1); ocupat(true);
    try {
      for (var nom of noms) {
        avisa(T.obre + ' ' + nom + '…');
        await post({ a: 'rec_agafar', nom: nom });
        var j = await post({ a: 'obrir', nom: nom });
        if (j.pregunta) {   // 2.839: un paquet de l'empresa recollit de l'FTP i d'una altra empresa: també ho pregunta
          ocupat(false); var si = window.erpPregunta ? await window.erpPregunta(j.pregunta) : false; ocupat(true); if (!si) continue;
          j = await post({ a: 'obrir', nom: nom, forcar: 1 });
        }
        document.getElementById('fwany').value = j.any;
        j.taules.forEach(function (t) { t.id = ++nId; }); paquets.push({ nom: nom, any: j.any, botiga: j.botiga, taules: j.taules, rebut: true }); pinta();
      }
      document.getElementById('fwdes').value = '';   // paquet de caixa: tot el que porta
      avisa(''); pas(2);
    } catch (e) { avisa(T.error + ': ' + e.message, true); ocupat(false); return; }
    ocupat(false);
    // (l'usuari: «al recibir sale el selector de lo que llega y eliges lo que quieres entrar»): es mira què falta i s'atura;
    // a la llista es desmarquen les taules que no s'han d'entrar i es prem ⇄ Traspassar · 2.644: abans, es tria Traspassar o Esborrar-ho tot
    desPas1();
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
  // 2.789: quins anys hi ha de cada botiga
  document.getElementById('fwanysb').addEventListener('click', async function () {
    var c = document.getElementById('fwanys'); if (c.innerHTML) { c.innerHTML = ''; return; }
    ocupat(true); avisa(T.mira + '…');
    try {
      var j = await post({ a: 'anys_hi' }), eu = function (x, d) { return Number(x).toLocaleString('es-ES', { minimumFractionDigits: d, maximumFractionDigits: d }); }, dt = function (s) { return String(s || '').split('-').reverse().join('/'); }, ant = null;
      c.innerHTML = '<div class="rej"><table class="fwtgran"><thead><tr><th>' + <?= json_encode(t('Botiga')) ?> + '</th><th>' + <?= json_encode(t('Any')) ?> + '</th><th class="n">' + <?= json_encode(t('Tiquets')) ?> + '</th><th class="n">' + <?= json_encode(t('Import')) ?> + '</th><th class="n">Z</th><th>' + <?= json_encode(t('Des de')) ?> + '</th><th>' + <?= json_encode(t('Fins a')) ?> + '</th><th></th></tr></thead><tbody>'
        + j.l.map(function (x) { var b = x.b !== ant ? '<b>' + x.b + ' ' + esc(x.nom) + '</b>' : ''; ant = x.b;
            return '<tr><td>' + b + '</td><td><b>' + x.y + '</b></td><td class="n">' + eu(x.n, 0) + '</td><td class="n">' + eu(x.t, 2) + '</td><td class="n">' + eu(x.z, 0) + '</td><td>' + dt(x.f1) + '</td><td>' + dt(x.f2) + '</td><td>' + (x.fora ? '<b style="color:#b3261e">⚠ ' + eu(x.fora, 0) + ' ' + esc(<?= json_encode(t('tiquets amb data d\'un altre any')) ?>) + '</b>' : '✔') + '</td></tr>'; }).join('') + '</tbody></table></div>';
      avisa('');
    } catch (e) { avisa(T.error + ': ' + e.message, true); }
    ocupat(false);
  });
  // 2 i 3. Mirar (no canvia res) o entrar el que falta, taula per taula i a trossos
  // 2.589: t.difk = apunts de FACWIN amb un número que ja hi és i dades diferents (t.difap = quants): es trien a triaApunts()
  async function recorre(accio, sobre, tot, pend) {   // pend (2.839): mirar només les taules marcades que encara no s'han mirat   // tot (2.644): després d'esborrar, entren totes les taules sense comparar
    if (!paquets.length) { avisa(T.cap, true); return 0; }
    var des = document.getElementById('fwdes').value, any = document.getElementById('fwany').value, suma = 0;
    var fets = document.getElementById('fwfets'); if (accio === 'entrar') fets.innerHTML = '';
    for (var p of paquets) { var sumaP = 0; for (var t of p.taules) {
      if (!t.desti) continue;
      var sob = p.bl ? t.sob : sobre, nous = !p.bl || t.sn;   // 2.839
      if (accio === 'mirar' && ((p.bl && t.no) || (pend && t.falten != null))) continue;
      if (accio === 'entrar' && (t.no || (!tot && !(nous && t.falten) && !(sob && t.rep)))) continue;   // 2.71: les taules desmarcades no entren · 2.265: matxacar
      var salta = JSON.stringify(t.difk || []); if (accio !== 'entrar') { t.difk = []; t.difap = 0; t.aqui = 0; t.det = []; } t.filtrades = 0; t.falten = 0; t.rep = 0; if (accio === 'entrar') t.entrades = 0; t.estat = '…'; pinta();
      var off = 0, fi = false;
      while (!fi) {
        avisa((accio === 'entrar' ? T.entra : T.mira) + ' ' + t.nom + (off ? ' (' + off + ')' : '') + '…');
        var j = await post({ a: accio, nom: p.nom, f: t.f, des: des, any: any, off: off, sobre: sob ? 1 : 0, nous: nous ? 1 : 0, tot: tot ? 1 : 0, salta: accio === 'entrar' ? salta : '[]' });
        t.filtrades += j.filtrades; t.falten += j.falten; t.rep += j.rep || 0; if (accio !== 'entrar') { (j.difk || []).forEach(function (k) { if (t.difk.indexOf(k) < 0) t.difk.push(k); }); t.difap = t.difk.length; t.aqui += j.aqui || 0; if (t.det.length < 1200) t.det = t.det.concat(j.det || []); } if (accio === 'entrar') t.entrades += j.entrades + (j.actualitzades || 0); off = j.off || 0; fi = !!j.fi;
      }
      t.estat = accio === 'entrar' ? 'fet' : (t.falten || t.difap || t.rep ? '' : 'aldia'); suma += accio === 'entrar' ? t.entrades : t.falten + (t.difap || 0) + (t.rep || 0); if (accio === 'entrar') sumaP += t.entrades; pinta();
    }
      // 2.294 (01/12/2026, l'usuari: «ha de avisar cada tienda que hace, poner un letrero: ya está en verde tienda 2»)
      if (accio === 'entrar') { var dv = document.createElement('div'); dv.className = 'fwfet';
        dv.textContent = '✔ ' + <?= json_encode(t('Ja està'), JSON_UNESCAPED_UNICODE) ?> + ': ' + (p.botiga != null ? <?= json_encode(t('Botiga'), JSON_UNESCAPED_UNICODE) ?> + ' ' + p.botiga + (p.any ? ' · ' + p.any : '') : p.nom) + ' · ' + sumaP + ' ' + <?= json_encode(t('files entrades'), JSON_UNESCAPED_UNICODE) ?>;
        fets.appendChild(dv); }
    }
    return suma;
  }
  // 2.629 (l'usuari va comparar la producció: la web tenia albarans i línies ja esborrats a FACWIN): el que hi ha aquí i no és al paquet.
  // Res surt marcat: es tria i s'esborra amb la contrasenya (la demana erp.js perquè l'acció comença per «esborrar»)
  var S = <?= json_encode(['tit' => t('Albarans que ja no són a FACWIN'), 'exp' => t('Són aquí i no són al paquet. Marca els que vols esborrar. Alerta: també hi pot sortir un albarà fet o canviat directament a fleca360.'),
            'nou' => t('Fes-ho només amb el paquet més nou de FACWIN.'), 'alb' => t('Albarà sencer'), 'lin' => t('Línies de més'), 'tots' => t('Tots'), 'albara' => t('Albarà'), 'data' => t('Data'), 'client' => t('Client'), 'sobra' => t('Què sobra'),
            'esb' => t('Esborrar els marcats'), 'fet' => t('Esborrat'), 'albs' => t('albarans'), 'lins' => t('línies'), 'mes' => t('Se n\'ensenyen %d de %d: esborra aquests i torna a mirar.'), 'cap' => t('No has marcat res.'), 'dev' => t('dev.'), 'sense' => t('sense línies')], JSON_UNESCAPED_UNICODE) ?>;
  var sb = document.getElementById('fwsobra'), sobraLl = [];
  var sobraN = function (x) { return x.toLocaleString('es-ES', { maximumFractionDigits: 3 }); };
  function sobraPaquet(p) { var b = function (d) { return p.taules.filter(function (t) { return t.desti === d; })[0]; }; var c = b('albcab'), l = b('alblin'); return p.botiga == null && c && l ? { p: p, fc: c.f, fl: l.f } : null; }
  async function miraSobra(nota) {
    sb.innerHTML = ''; sobraLl = []; var h = '';
    for (var p of paquets) {
      var q = sobraPaquet(p); if (!q) continue;
      avisa(T.mira + ' ' + S.tit + '…');
      q.any = document.getElementById('fwany').value;
      var j = await post({ a: 'sobra', nom: p.nom, fc: q.fc, fl: q.fl, any: q.any, des: document.getElementById('fwdes').value });
      if (!j.sobra.length) continue;
      q.l = j.sobra; var i = sobraLl.push(q) - 1;
      h += '<div class="fwsq" data-i="' + i + '"><h3>⚠ ' + esc(S.tit) + ': ' + j.total + '</h3><p>' + esc(S.exp) + ' <b>' + esc(S.nou) + '</b></p>' + (j.total > j.sobra.length ? '<p><b>' + esc(S.mes.replace('%d', j.sobra.length).replace('%d', j.total)) + '</b></p>' : '')
        + '<div class="fwsl"><table><thead><tr><th><input type="checkbox" class="fwstots" title="' + esc(S.tots) + '"></th><th>' + esc(S.albara) + '</th><th>' + esc(S.data) + '</th><th>' + esc(S.client) + '</th><th>' + esc(S.sobra) + '</th></tr></thead><tbody>'
        + j.sobra.map(function (a, n) { return '<tr class="' + (a.bloc ? 'bloc' : '') + '"><td>' + (a.bloc ? '🔒' : '<input type="checkbox" class="fwsx" value="' + n + '">') + '</td><td><b>' + esc(a.ser + '-' + a.num) + '</b></td><td>' + esc(a.fec.split('-').reverse().join('/')) + '</td><td>' + a.cli + ' ' + esc(a.nom) + '</td><td><b>' + esc(a.tipus === 'alb' ? S.alb : S.lin) + '</b>'
            + (a.bloc ? ' · <b style="color:#b3261e">' + esc(a.bloc) + '</b>' : '') + '<br>' + (a.ls.map(function (l) { return sobraN(l.can) + ' × ' + (l.art || '') + ' ' + esc(l.des) + (l.dev ? ' (' + esc(S.dev) + ' ' + sobraN(l.dev) + ')' : ''); }).join('<br>') || esc(S.sense)) + '</td></tr>'; }).join('')
        + '</tbody></table></div><button type="button" class="fwsesb">🗑 ' + esc(S.esb) + '</button></div>';
    }
    sb.innerHTML = (nota ? '<div class="fwfet">' + esc(nota) + '</div>' : '') + h;
  }
  sb.addEventListener('change', function (e) { if (e.target.classList.contains('fwstots')) e.target.closest('.fwsq').querySelectorAll('.fwsx').forEach(function (c) { c.checked = e.target.checked; }); });
  sb.addEventListener('click', async function (e) {
    var b = e.target.closest('.fwsesb'); if (!b) return;
    var d = b.closest('.fwsq'), q = sobraLl[+d.dataset.i], tria = {}, n = 0;
    d.querySelectorAll('.fwsx:checked').forEach(function (c) { var a = q.l[+c.value]; tria[a.k] = a.ls.map(function (l) { return l.n; }); n++; });
    if (!n) { avisa(S.cap, true); return; }
    b.disabled = true;
    try {
      var j = await post({ a: 'esborrar_sobra', nom: q.p.nom, fc: q.fc, fl: q.fl, any: q.any, tria: JSON.stringify(tria) });
      var tx = S.fet + ': ' + j.albarans + ' ' + S.albs + ' · ' + j.linies + ' ' + S.lins;
      ocupat(true); await miraSobra('✔ ' + tx); avisa(tx + (j.avisos.length ? ' · ⚠ ' + j.avisos.join(' · ') : ''), !!j.avisos.length);
    } catch (er) { avisa(T.error + ': ' + er.message, true); }
    b.disabled = false; ocupat(false);
  });
  document.getElementById('fwmirar').addEventListener('click', async function () {
    if (!paquets.length) { avisa(T.cap, true); return; } ocupat(true);
    try { var s = await recorre('mirar'); await miraSobra(); var fa = 0, re = 0, da = 0; paquets.forEach(function (p) { p.taules.forEach(function (t) { fa += t.falten || 0; re += t.rep || 0; da += t.difap || 0; }); });
      avisa(s ? fa + ' ' + <?= json_encode(t('files falten')) ?> + (re ? ' · ' + re + ' ' + T.rep : '') + (da ? ' · ' + da + ' ' + T.difap : '') : T.res); pas(s ? 3 : 4); } catch (e) { avisa(T.error + ': ' + e.message, true); }
    ocupat(false);
  });
  document.getElementById('fwtraspas').addEventListener('click', function () { document.getElementById('fwentrar').click(); });
  // 2.644 (l'usuari: «opción de borrar lo que hay y montar datos todo nuevo sin comparar, y después es solo rellenar lo que no está»)
  // després del pas 1 (paquet copiat, en verd) es pregunta: ⇄ Traspassar (només el que falta: Comprovar i Entrar com sempre) o
  // 🗑 Esborrar-ho tot i entrar l'arxiu complet (sense comparar, amb la llave maestra)
  function triaEntrada() {
    return new Promise(function (resol) {
      var d = document.createElement('dialog'); d.className = 'dpregunta';
      d.innerHTML = '<p style="white-space:pre-line"></p><div class="botons"><button type="button" class="si" data-v="1"></button><button type="button" data-v="2" style="background:#ffe0e0;border:2px solid #b3261e;color:#000"></button><button type="button" class="no sec" data-v="0"></button></div>';
      d.querySelector('p').textContent = <?= json_encode(t('Paquet copiat. Què en fem?') . "\n\n⇄ " . t('Traspassar: només entra el que falta (es comprova primer).') . "\n🗑 " . t('Esborrar-ho tot i entrar l\'arxiu complet, sense comparar (llave maestra):') . "\n   · " . t('Albarans, factures, diari i la resta de documents: els d\'aquest any (des de la data, si n\'hi ha).') . "\n   · " . t('Clients, articles, proveïdors i la resta de fitxers: sencers. El que s\'hagi fet només aquí es perdrà.') . "\n   · " . t('Els treballadors no s\'esborren (contrasenyes i permisos).'), JSON_UNESCAPED_UNICODE) ?>;
      d.querySelector('[data-v="1"]').textContent = '⇄ ' + <?= json_encode(t('Traspassar'), JSON_UNESCAPED_UNICODE) ?>;
      d.querySelector('[data-v="2"]').textContent = '🗑 ' + <?= json_encode(t('Esborrar-ho tot i entrar l\'arxiu complet'), JSON_UNESCAPED_UNICODE) ?>;
      d.querySelector('[data-v="0"]').textContent = <?= json_encode(t('Cancel·lar'), JSON_UNESCAPED_UNICODE) ?>;
      var fet = false; function fi(v) { if (fet) return; fet = true; d.close(); d.remove(); resol(v); }
      d.querySelectorAll('button').forEach(function (b) { b.addEventListener('click', function () { fi(+b.dataset.v); }); });
      d.addEventListener('cancel', function (e) { e.preventDefault(); fi(0); });
      document.body.appendChild(d); d.showModal(); d.querySelector('.si').focus();
    });
  }
  async function desPas1() {
    var v = await triaEntrada();
    if (v === 1) { preparaBlocs(); pinta(); document.getElementById('fwmirar').click(); }
    else if (v === 2) await deNou();
  }
  async function deNou() {
    if (!paquets.length) { avisa(T.cap, true); return; }
    var anyP = document.getElementById('fwany').value, desP = document.getElementById('fwdes').value, n = 0;
    ocupat(true);
    try {
      for (var p of paquets) {
        var fit = p.taules.filter(function (t) { return t.desti && !t.no; }).map(function (t) { return t.f; }); if (!fit.length) continue;
        avisa(<?= json_encode(t('Esborrant'), JSON_UNESCAPED_UNICODE) ?> + ' ' + p.nom + '…');
        var j = await post({ a: 'esborrar_de_nou', nom: p.nom, any: anyP, des: desP, fitxers: JSON.stringify(fit) });
        (j.taules || []).forEach(function (x) { n += x.n; });
      }
      pas(3); var s = await recorre('entrar', false, true); pas(4);
      avisa('✔ ' + n + ' ' + <?= json_encode(t('files esborrades'), JSON_UNESCAPED_UNICODE) ?> + ' · ' + s + ' ' + <?= json_encode(t('files entrades'), JSON_UNESCAPED_UNICODE) ?>);
    } catch (e) { avisa(e.message, true); }
    ocupat(false);
  }
  // 2.265: quadre «informació repetida»: true = matxacar, false = només noves, null = cancel·lar
  function triaRepetides(n) {
    return new Promise(function (ok) {
      var d = document.createElement('dialog'); d.className = 'dpregunta';
      d.innerHTML = '<p><b>⚠ ' + esc(<?= json_encode(t('Informació repetida'), JSON_UNESCAPED_UNICODE) ?>) + '</b></p><p>' + n + ' ' + esc(<?= json_encode(t('files del paquet ja hi són (mateixa clau). Què en fem?'), JSON_UNESCAPED_UNICODE) ?>) + '</p>'
        + '<div class="botons" style="flex-wrap:wrap"><button type="button" data-v="0">✚ ' + esc(<?= json_encode(t('Només dades noves'), JSON_UNESCAPED_UNICODE) ?>) + '</button>'
        + '<button type="button" data-v="1" style="background:#ffd6d1;color:#000;border:2px solid #b3261e">⟳ ' + esc(<?= json_encode(t('Matxacar (posar les del paquet)'), JSON_UNESCAPED_UNICODE) ?>) + '</button>'
        + '<button type="button" class="sec" data-v="x">' + esc(<?= json_encode(t('Cancel·lar'), JSON_UNESCAPED_UNICODE) ?>) + '</button></div>'
        + '<p class="mut" style="font-size:13px">' + esc(<?= json_encode(t('El diari (apunts) no es matxaca: entren els nous, i els canviats es trien un per un.'), JSON_UNESCAPED_UNICODE) ?>) + '<br>' + esc(<?= json_encode(t('Dels treballadors no es canvien ni la contrasenya ni els permisos.'), JSON_UNESCAPED_UNICODE) ?>) + '</p>';
      var fi = function (v) { d.close(); d.remove(); ok(v); };
      d.addEventListener('click', function (e) { var b = e.target.closest('button[data-v]'); if (b) fi(b.dataset.v === 'x' ? null : b.dataset.v === '1'); });
      d.addEventListener('cancel', function (e) { e.preventDefault(); fi(null); });
      document.body.appendChild(d); d.showModal();
    });
  }
  // 2.589: cada apunt amb el mateix número i dades diferents: el d'aquí i el de FACWIN de costat, i què se'n fa. Torna {apunt: 'can' | 'alt' | 'no'} o null (cancel·lar)
  function triaApunts(aps) {
    var eur = function (x) { return x ? x.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2, useGrouping: 'always' }) : ''; };
    var dia = function (x) { return x ? x.split('-').reverse().join('/') : ''; };
    var ordre = { '': 0, can: 1, alt: 2, no: 3 }; aps = aps.slice().sort(function (a, b) { return ordre[a.prop] - ordre[b.prop]; });   // primer els dubtosos
    var taula = function (tit, l, altra) { return '<div class="fwapc"><b>' + esc(tit) + '</b><table>' + l.map(function (x, i) { var y = altra[i] || {}, m = function (c) { return x[c] !== y[c] ? ' class="dif' + (c === 'deb' || c === 'hab' ? ' n' : '') + '"' : (c === 'deb' || c === 'hab' ? ' class="n"' : ''); };
      return '<tr><td' + m('fec') + '>' + esc(dia(x.fec)) + '</td><td' + m('cta') + '>' + esc(x.cta) + '</td><td' + m('des') + '>' + esc(x.des) + '</td><td' + m('deb') + '>' + eur(x.deb) + '</td><td' + m('hab') + '>' + eur(x.hab) + '</td></tr>'; }).join('') + '</table></div>'; };
    return new Promise(function (ok) {
      var d = document.createElement('dialog'); d.className = 'dpregunta fwapd';
      d.innerHTML = '<p><b>⚠ ' + esc(T.apTit) + ' (' + aps.length + ')</b><br>' + esc(T.apExp) + '</p><div class="fwapl">' + aps.map(function (a, i) {
        var op = function (v, txt, no) { return '<label' + (no ? ' class="mut"' : '') + '><input type="radio" name="fwap' + i + '" value="' + v + '"' + (a.prop === v ? ' checked' : '') + (no ? ' disabled' : '') + '> ' + esc(txt) + '</label>'; };
        return '<div class="fwap" data-i="' + i + '"><h4>' + esc(T.apNum) + ' ' + esc(a.aqui) + (a.ren ? ' <small>(FACWIN ' + esc(a.k) + ')</small>' : '') + '</h4><div class="fwapdos">' + taula(T.apAqui, a.la, a.lf) + taula(T.apFw, a.lf, a.la) + '</div><div class="fwapo">'
          + op('can', '⟳ ' + T.apCan + (a.tancat ? ' (' + T.apTan + ')' : ''), a.tancat) + (a.ren ? '' : op('alt', '✚ ' + T.apAlt)) + op('no', T.apNo) + '</div></div>'; }).join('')
        + '</div><p class="fwapf" aria-live="polite"></p><div class="botons" style="flex-wrap:wrap"><button type="button" data-v="ok">✔ ' + esc(T.acc) + '</button><button type="button" class="sec" data-v="resta">' + esc(T.apResta) + '</button><button type="button" class="sec" data-v="x">' + esc(T.canc) + '</button></div>';
      var tria = function (i) { var r = d.querySelector('input[name="fwap' + i + '"]:checked'); return r ? r.value : ''; };
      var fi = function (v) { d.close(); d.remove(); ok(v); };
      var falten = function () { var n = [].filter.call(d.querySelectorAll('.fwap'), function (x) { var f = !tria(+x.dataset.i); x.classList.toggle('falta', f); return f; }); d.querySelector('.fwapf').textContent = n.length ? T.apFalta + ' ' + n.length : ''; return n; };
      d.addEventListener('change', falten);
      d.addEventListener('click', function (e) { var b = e.target.closest('button[data-v]'); if (!b) return;
        if (b.dataset.v === 'x') return fi(null);
        if (b.dataset.v === 'resta') { aps.forEach(function (a, i) { if (!tria(i)) d.querySelector('input[name="fwap' + i + '"][value="no"]').checked = true; }); falten(); return; }
        var n = falten(); if (n.length) { n[0].scrollIntoView({ block: 'center' }); return; }
        var o = {}; aps.forEach(function (a, i) { o[a.k] = tria(i); }); fi(o); });
      d.addEventListener('cancel', function (e) { e.preventDefault(); fi(null); });
      document.body.appendChild(d); d.showModal(); falten();
    });
  }
  document.getElementById('fwentrar').addEventListener('click', async function () {
    if (!paquets.length) { avisa(T.cap, true); return; } ocupat(true);
    try {
      var s = 0, mirat = paquets.length && paquets.every(function (p) { return p.taules.every(function (t) { return !t.desti || t.falten != null || (p.bl && t.no); }); });
      if (!mirat) { await recorre('mirar', false, false, true); pas(3); }
      var difAp = 0, rep = 0, canB = 0; paquets.forEach(function (p) { p.taules.forEach(function (t) { if (!t.no && t.desti) { if (!p.bl || t.sn) s += t.falten || 0; difAp += t.difap || 0; if (!p.bl) rep += t.rep || 0; else if (t.sob) { s += t.rep || 0; canB += t.rep || 0; } } }); });
      if (!s && !difAp && !rep) { avisa(T.res); pas(4); ocupat(false); return; }
      var pregunta = window.erpPregunta || function (x) { return Promise.resolve(confirm(x)); };
      ocupat(false);
      // 2.589: apunts amb el mateix número i dades diferents: es trien abans d'entrar res
      var feines = [], nAp = 0, anyP = document.getElementById('fwany').value;
      if (difAp) for (var pa of paquets) for (var ta of pa.taules) {
        if (ta.no || !ta.desti || !ta.difap) continue;
        ocupat(true); avisa(T.mira + ' ' + ta.nom + '…'); var dem = {}; ta.difk.forEach(function (k) { dem[k] = ''; });
        var ja = await post({ a: 'apunts', nom: pa.nom, f: ta.f, any: anyP, tria: JSON.stringify(dem) }); ocupat(false); avisa('');
        if (!ja.apunts.length) continue;
        var tr = await triaApunts(ja.apunts); if (tr === null) return;
        var nt = Object.keys(tr).filter(function (k) { return tr[k] !== 'no'; }).length; if (nt) { feines.push({ p: pa, t: ta, tria: tr }); nAp += nt; }
      }
      // 2.265 (l'usuari): informació repetida → «Matxacar» (s'actualitzen amb el que porta el paquet) o «Només dades noves»
      var sobre = false;
      if (rep) {
        var r = await triaRepetides(rep); if (r === null) return;
        sobre = r; if (sobre) s += rep;
      }
      if (!s && !nAp) { avisa(T.res); pas(4); return; }
      if (!sobre && s) { var si = await pregunta(canB ? T.segurC.replace('%s', s - canB).replace('%c', canB) : T.segur.replace('%s', s)); if (!si) return; }
      ocupat(true);
      var e = s ? await recorre('entrar', sobre) : 0, apTx = '';
      // 2.589: els apunts triats, al final (així el número nou va darrere de tots els que acaben d'entrar)
      var nC = 0, nN = 0, avA = [];
      for (var fe of feines) {
        avisa(T.entra + ' ' + fe.t.nom + '…');
        var jf = await post({ a: 'apunts_fer', nom: fe.p.nom, f: fe.t.f, any: anyP, tria: JSON.stringify(fe.tria) });
        nC += jf.canviats; nN += jf.nous; avA = avA.concat(jf.avisos); e += jf.linies; fe.t.entrades = (fe.t.entrades || 0) + jf.linies;
        fe.t.difk = fe.t.difk.filter(function (k) { return fe.tria[k] !== 'can' && fe.tria[k] !== 'alt'; }); fe.t.difap = fe.t.difk.length; fe.t.estat = 'fet';
      }
      if (feines.length) { pinta(); apTx = (nC ? ' · ' + T.apFets + ': ' + nC : '') + (nN ? ' · ' + T.apNous + ': ' + nN : '') + (avA.length ? ' · ⚠ ' + avA.join(' · ') : ''); }
      for (var p of paquets) await post({ a: 'fet', nom: p.nom, resum: e + ' files · des de ' + (document.getElementById('fwdes').value || 'tot') });
      var rl = null; for (var p2 of paquets) if (p2.rebut) rl = (await post({ a: 'rec_fet', nom: p2.nom })).llista;   // 2.156: instal·lat → fora de la llista
      if (rl) pintaRebuts(rl);
      await miraSobra();   // 2.629
      avisa(<?= json_encode(t('Entrades')) ?> + ': ' + e + apTx, !!avA.length); pas(4);
    } catch (e) { avisa(T.error + ': ' + e.message, true); }
    ocupat(false);
  });
})();
</script>
<?php finestra_fi(); foot();
