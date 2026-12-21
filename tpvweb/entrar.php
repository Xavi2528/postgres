<?php
// Entrada (multiempresa). La regla del .htaccess lleva /<nombre> a entrar.php?e=<nombre>, donde <nombre> es:
//  - el de la base de una tienda (p. ej. /rie001): la empresa y la tienda ya se saben, solo se pide código y contraseña;
//  - o el de una empresa (p. ej. /cangirabent): se pide código, tienda y contraseña.
// Sin nombre (localhost/tpvweb) no se entra en ninguna caja: se pide la empresa o tienda, o crear una nueva.
require __DIR__ . '/inc/app.php';
if (!es_multi()) { header('Location: login.php'); exit; }
require_once __DIR__ . '/inc/central.php';

$slug = strtolower(trim((string)($_GET['e'] ?? $_POST['e'] ?? '')));
// 2.58: «Cambiar tienda» i «Otra empresa» només per a un ADMINISTRADOR (responsable de l'empresa) o amb la llave maestra (demanat per l'usuari):
// es demana el codi i la contrasenya i, si val, durant 5 minuts aquest aparell pot canviar de botiga o d'empresa
$adminOk = !empty($_SESSION['admin_canvi']) && time() - (int)$_SESSION['admin_canvi'] < 300;
// 4.42 (08/12/2026): web amb diverses empreses: la que s'ha triat a l'entrada passa davant de la darrera que recordava la Caixa
if ($slug === '' && !($adminOk && isset($_GET['otra'])) && empw_max() > 1 && is_string($_COOKIE['f360_web'] ?? null)) {
    try { if ($eW = empw_de($_COOKIE['f360_web'])) $slug = (string)(qc1('SELECT slug FROM empresas WHERE base_datos = ? AND estado = 1 ORDER BY id LIMIT 1', [$eW['base']])['slug'] ?? ''); } catch (Throwable $e) { error_log('tpvweb entrar empresa web: ' . $e->getMessage()); }
}
// L'empresa només es demana la primera vegada (21/11/2026): després, aquest aparell va directe a la darrera (enllaç «Otra empresa» = ?otra=1)
if ($slug === '' && !($adminOk && isset($_GET['otra']))) { $u0 = (string)($_COOKIE['tpv_ult'] ?? ''); if (preg_match('/^[a-z0-9_-]{2,64}$/', $u0)) $slug = $u0; }
// 25/11/2026 (l'usuari: «em demana l'empresa»): si l'aparell encara no en recorda cap, l'empresa del domini (cangirabent.es → cangirabent)
if ($slug === '' && !($adminOk && isset($_GET['otra']))) {
    $d0 = strtolower((string)preg_replace('/^www\./', '', (string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''))));
    $d0 = explode('.', $d0)[0];
    if (preg_match('/^[a-z0-9-]{2,40}$/', $d0) && !in_array($d0, ['localhost', 'fleca360'], true)) {
        try { require_once __DIR__ . '/inc/central.php'; if (central_empresa($d0)) $slug = $d0; } catch (Throwable $e) {}
    }
}
// 3.55 (30/11/2026, l'usuari: «ya no has de preguntar la empresa»): amb l'entrada per número de terminal (galeta f360_ent) l'empresa ja se sap:
// la de la central que fa servir la mateixa base que l'Oficina d'aquest servidor (erpweb/config.local.php 'base')
if ($slug === '' && !($adminOk && isset($_GET['otra']))) {
    try {
        $fc = dirname(__DIR__) . '/erpweb/config.local.php'; $bOfi = is_file($fc) ? (string)(((array)(include $fc))['base'] ?? '') : '';
        require_once __DIR__ . '/inc/central.php';
        $eO = $bOfi !== '' ? qc('SELECT slug FROM empresas WHERE (base_datos = ? OR base_tpv = ?) AND estado = 1 ORDER BY id', [$bOfi, $bOfi]) : [];
        if (!$eO) { $eA = qc('SELECT slug FROM empresas WHERE estado = 1 ORDER BY id'); if (count($eA) === 1) $eO = $eA; }   // una sola empresa al servidor: aquesta
        if (count($eO) === 1) $slug = (string)$eO[0]['slug'];
    } catch (Throwable $e) { error_log('tpvweb entrar empresa oficina: ' . $e->getMessage()); }
}
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';   // carpeta del programa (p. ej. /tpvweb/)
$err = ''; $emp = null; $tiendas = [];
$fija = null;   // tienda fijada por la dirección
try {
    if ($slug !== '' && nombre_base_ok($slug) && ($fija = central_tienda_por_base($slug))) {
        $emp = qc1('SELECT * FROM empresas WHERE id = ?', [(int)$fija['empresa_id']]); $tiendas = [$fija];
    } else { $emp = central_empresa($slug); if ($emp) $tiendas = central_tiendas((int)$emp['id']); }
    if ($emp && empty($fija)) $tiendas = central_tiendas_alta_oficina($emp, $tiendas);   // 3.38: les botigues noves de l'Oficina
    if ($emp) { $emp = central_nom_oficina($emp); $tiendas = central_tiendas_nom_oficina($emp, $tiendas); }   // 3.29: noms de l'empresa i de les botigues = els de les seves fitxes a l'Oficina
} catch (Throwable $e) { $err = 'No se puede abrir la base central: ' . err_msg($e); }
// 4.43 (l'usuari: «los terminales solo pueden entrar en su empresa»): un terminal no obre la Caixa d'una altra empresa de la web, si no és de la mare
if ($emp && empw_max() > 1 && empw_fixat() && !empw_mare()) {
    $vE = null; $prop = null; try { $prop = empw_de((string)($_COOKIE['f360_web'] ?? '') ?: '0'); $vE = empw_de_base((string)($emp['base_datos'] ?? '')); } catch (Throwable $e) { error_log('tpvweb entrar empresa fixa: ' . $e->getMessage()); }
    if (!$prop || strcasecmp($prop['base'], (string)($emp['base_datos'] ?? '')) !== 0) { header('Location: ' . $base . '../erpweb/canvi_empresa.php?w=' . rawurlencode($vE['v'] ?? 'x')); exit; }
}
if ($emp) empw_posar((string)($emp['base_datos'] ?? ''), !isset($_GET['visor']));   // 4.42: el pas d'entrada ha de ser el d'aquesta empresa
if (!$emp && $err === '') $err = $slug === '' ? '' : 'No hay ninguna empresa ni tienda activa con el nombre «' . $slug . '».';
// 3.58 (30/11/2026, l'usuari: «cuando entramos nos ha de pedir terminal y contraseña»): primer la pantalla de l'entrada per número de terminal
// (erpweb/entrada.php; galeta f360_ent fins a mitjanit), quan està activada a l'Oficina (terminal_cfg 'entrada_oblig', com erpweb/inc/entrada.php
// ent_obligatoria: si no s'ha dit mai, sí a fleca360.com i no a la resta, perquè les botigues reals encara no tenen contrasenyes). El visor no.
if ($emp && !isset($_GET['visor']) && ($_POST['modo'] ?? '') !== 'visor' && !(($pEnt = seg_pas()) && in_array($pEnt['tip'], ['tpv', 'adm', 'ofi'], true)   // 4.20: el pas va signat
       && ($pEnt['tip'] !== 'ofi' || strpos((string)($_COOKIE['f360_usos'] ?? ''), 't') !== false))) {   // 3.73 (l'usuari): el pas val fins a mitjanit · 4.05: terminal d'Oficina amb Caixa marcada, des del menú general
    $bG = (string)($emp['base_datos'] ?? '');
    $gate = true;   // 3.61 (30/11/2026, l'usuari: Can Girabent també està en proves): per defecte a tots els dominis
    try { if (nombre_base_ok($bG)) { $vG = pdo_mysql('')->query("SELECT v FROM `$bG`.terminal_cfg WHERE k = 'entrada_oblig'")->fetchColumn(); if ($vG !== false && $vG !== null) $gate = (string)$vG === '1'; } } catch (Throwable $e) {}
    // 3.65 (l'usuari: empresa nova en bucle): sense cap terminal encara, no es demana l'entrada per terminal
    try { if ($gate && nombre_base_ok($bG) && pdo_mysql('')->query("SELECT 1 FROM `$bG`.terminal LIMIT 1")->fetchColumn() === false) $gate = false; } catch (Throwable $e) { $gate = false; }
    // 4.02 (l'usuari: «he instalado de nuevo para ir a TPV y no lo ha tenido en cuenta»): l'entrada sap que es vol anar a la caixa (?vol=tpv)
    if ($gate) { echo '<!doctype html><meta charset="utf-8"><script>(window.top || window).location.href = "../erpweb/entrada.php?vol=tpv";</script><a href="../erpweb/entrada.php?vol=tpv">Entrada</a>'; exit; }
}
$ckTienda = $emp ? 'tpv_tienda_' . (int)$emp['id'] : '';
// «Olvidar este aparato» (24/11/2026, demanat per l'usuari): treu la marca d'aquest aparell (galeta tpv_disp i les del terminal i la botiga)
// i el deslliga del seu terminal a la fitxa de l'Oficina. La propera vegada l'aparell és nou: torna a demanar permís (sol·licitud o llave maestra).
if ($emp && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['oblidar'])) {
    csrf_check();
    $dOld = (string)($_COOKIE[DISP_COOKIE] ?? ''); $bdO = (string)($emp['base_datos'] ?? '');
    if (preg_match('/^[a-f0-9]{32}$/', $dOld) && nombre_base_ok($bdO)) {
        try {
            $pdO = pdo_mysql('');
            $pdO->prepare("UPDATE `$bdO`.terminal SET em_disp = NULL WHERE em_disp = ?")->execute([$dOld]);
            try { $pdO->prepare("DELETE FROM `$bdO`.terminal_sol WHERE disp = ? AND estat = 'P'")->execute([$dOld]); } catch (Throwable $e) {}
            try { $pdO->prepare("UPDATE `$bdO`.tpw_termx SET ter_disp = NULL WHERE ter_disp = ?")->execute([$dOld]); } catch (Throwable $e) {}
        } catch (Throwable $e) { error_log('tpvweb oblidar aparell: ' . $e->getMessage()); }
    }
    $ckO = ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true];
    foreach (array_keys($_COOKIE) as $k) if ($k === DISP_COOKIE || preg_match('/^tpv_(term|tienda)(_\d+)?$/', (string)$k)) setcookie((string)$k, '', $ckO);
    unset($_SESSION['ent_tie'], $_SESSION['admin_canvi']);
    central_log('aparell_oblidar', substr($dOld, 0, 12), (int)$emp['id']);
    header('Location: entrar.php?e=' . rawurlencode($slug)); exit;
}
// Nom de l'usuari quan s'escriu el codi (21/11/2026): només si aquest aparell ja és un terminal autoritzat de l'empresa
if ($emp && isset($_GET['nomusu'])) {
    $n = ''; $cod = trim((string)$_GET['nomusu']);
    try {
        $ok = false; $bd = (string)($emp['base_datos'] ?? '');
        if (nombre_base_ok($bd) && preg_match('/^[a-f0-9]{32}$/', (string)($_COOKIE['tpv_disp'] ?? ''))) {
            $s = pdo_mysql('')->prepare('SELECT 1 FROM `' . $bd . '`.terminal WHERE em_disp = ? LIMIT 1'); $s->execute([(string)$_COOKIE['tpv_disp']]); $ok = (bool)$s->fetch();
        }
        if ($ok && $cod !== '') { $u = qc1('SELECT nombre FROM usuarios WHERE empresa_id = ? AND codigo = ? AND activo = 1', [(int)$emp['id'], $cod]); $n = (string)($u['nombre'] ?? '');
            if ($n === '' && ctype_digit($cod)) { $s = pdo_mysql('')->prepare("SELECT g_des FROM `$bd`.trabajo WHERE g_cod = ? AND (g_baja IS NULL OR g_baja > CURDATE())"); $s->execute([(int)$cod]); $n = trim((string)($s->fetch()['g_des'] ?? '')); } }
    } catch (Throwable $e) {}
    json_out(['n' => $n]);
}

/** Dependentes de l'Oficina a les botigues directes (21/11/2026). UNA sola contrasenya per a tot arreu: la Clau de Treballadors (Dades, 4 a 9 xifres).
 *  Torna null si el codi no és cap treballador de l'empresa (entra com sempre), true si la Clau és bona (l'usuari de la central es fa o s'actualitza
 *  amb aquesta clau) i false si és un treballador però la clau no és la seva. La llave maestra obre sempre (central_entrar). Un usuari desactivat no es reactiva. */
function treb_empresa_sync(?array $emp, array $tiendas, string $codigo, string $clave): ?bool {
    $bd = (string)($emp['base_datos'] ?? '');
    if (!$emp || !ctype_digit($codigo) || !nombre_base_ok($bd)) return null;
    if (!array_filter($tiendas, fn($t) => !empty($t['en_empresa']))) return null;
    try {
        $pd = pdo_mysql('');
        $s = $pd->prepare("SELECT * FROM `$bd`.trabajo WHERE g_cod = ? AND (g_baja IS NULL OR g_baja > CURDATE())"); $s->execute([(int)$codigo]); $w = $s->fetch();
        if (!$w) return null;
        $cod = (string)(int)$codigo; $nom = mb_substr(trim((string)$w['g_des']) ?: 'Trabajador ' . $cod, 0, 60);
        $u = qc1('SELECT id, clave, activo FROM usuarios WHERE empresa_id = ? AND codigo = ?', [(int)$emp['id'], $cod]);
        if (es_maestra($clave)) { if (!$u) exc('INSERT INTO usuarios (empresa_id, codigo, nombre, clave, creado) VALUES (?,?,?,?,NOW())', [(int)$emp['id'], $cod, $nom, '']); return null; }
        $cla = trim((string)($w['g_cla'] ?? ''));
        if ($cla === '' || !preg_match('/^\d{4,9}$/', trim($clave)) || !seg_clau_treb((int)$codigo, $cla, $clave)) return false;
        if (!$u) { exc('INSERT INTO usuarios (empresa_id, codigo, nombre, clave, creado) VALUES (?,?,?,?,NOW())', [(int)$emp['id'], $cod, $nom, password_hash(trim($clave), PASSWORD_DEFAULT)]); return true; }
        if (empty($u['activo'])) return false;
        if (!password_verify(trim($clave), (string)$u['clave'])) exc('UPDATE usuarios SET clave = ?, nombre = ? WHERE id = ?', [password_hash(trim($clave), PASSWORD_DEFAULT), $nom, (int)$u['id']]);
        return true;
    } catch (Throwable $e) { error_log('tpvweb treb_empresa_sync: ' . $e->getMessage()); return null; }
}
// ---- ENTRADA PER PASSOS (2.63, 22/11/2026, demanat per l'usuari) a les botigues que treballen amb l'Oficina ----
// 2.64 (l'usuari: «primer la botiga, després miro si el terminal està actiu»): SEMPRE es comença pel codi de botiga.
// 1) Codi de botiga. 2) Aquest aparell és un terminal actiu d'aquesta botiga (o de totes)? → codi i contrasenya, amb la botiga fixada.
// 3) Si no → nom del terminal → sol·licitud a l'Oficina (Empresa > Terminal) → espera; quan l'autoritzen → codi i contrasenya i entra.
// Sense llau mestra. ?visor=1 salta els passos (pantalla per al client; la caixa igualment exigeix l'aparell autoritzat, aparell.php).
// La botiga triada es guarda a la sessió d'abans d'entrar (ent_tie); en entrar la sessió es fa de nou, i la propera vegada es torna a demanar.
$gate = null; $gErr = ''; $gTie = null; $gSol = null; $entTie = null;
$bdG = (string)($emp['base_datos'] ?? '');
if ($emp && $tiendas && nombre_base_ok($bdG) && array_filter($tiendas, fn($t) => !empty($t['en_empresa'])) && !isset($_GET['visor']) && ($_POST['modo'] ?? '') !== 'visor'
    && !isset($_POST['codigo']) && !isset($_POST['adm']) && !isset($_POST['desbloquear']) && !isset($_POST['echar'])) {
    try {
        $pdG = pdo_mysql(''); $dispG = disp_token();
        $pdG->exec("CREATE TABLE IF NOT EXISTS `$bdG`.terminal_sol (id INT NOT NULL AUTO_INCREMENT, data DATETIME NULL, tipus VARCHAR(10) NULL, tienda INT NULL, ter_vol INT NULL,
            nom VARCHAR(20) NULL, pc VARCHAR(40) NULL, tipo VARCHAR(60) NULL, ip VARCHAR(45) NULL, disp VARCHAR(32) NULL, usuari VARCHAR(40) NULL,
            estat CHAR(1) NULL, resolt DATETIME NULL, per VARCHAR(40) NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        // 3.09 (l'usuari): en demanar l'alta es marca on entrarà l'aparell: Botiga (sempre), Oficina, Obrador → «TPV,OFI,OBR»
        try { $pdG->exec("ALTER TABLE `$bdG`.terminal_sol ADD COLUMN IF NOT EXISTS usos VARCHAR(20) NULL"); } catch (Throwable $e) { error_log('tpvweb terminal_sol usos: ' . $e->getMessage()); }
        $usosG = array_values(array_unique(array_merge(['TPV'], array_intersect(['OFI', 'OBR'], array_map('strval', (array)($_POST['usos'] ?? []))))));
        $tiePerCodi = function (int $c) use ($tiendas) { foreach ($tiendas as $t) if ((int)$t['codigo'] === $c) return $t; return null; };
        // l'aparell és un terminal de caixa actiu d'aquesta botiga (o de «totes les botigues»)? Botiga amb base pròpia: ho mira la caixa (aparell.php)
        $esCaixa = function (array $t) use ($pdG, $bdG, $dispG): bool {
            if (empty($t['en_empresa'])) return true;
            $s = $pdG->prepare("SELECT 1 FROM `$bdG`.terminal WHERE em_disp = ? AND em_tpv = 1 AND (em_tie = ? OR em_tie = 0) LIMIT 1"); $s->execute([$dispG, (int)$t['codigo']]);
            return (bool)$s->fetch();
        };
        if (isset($_GET['tornar'])) unset($_SESSION['ent_tie']);
        if (!empty($_SESSION['ent_tie'])) foreach ($tiendas as $t) if ((int)$t['id'] === (int)$_SESSION['ent_tie'] && $esCaixa($t)) $entTie = $t;
        // 3.23 (l'usuari: «a la botiga, si ja ha entrat no hauria de demanar la botiga, igual que no la demana a l'empresa; ja hi ha el botó per
        // canviar de botiga i d'empresa»): l'aparell ja és la CAIXA d'una botiga concreta → aquesta botiga, sense demanar-la.
        // Es demana igual: terminal de «Totes les botigues» (em_tie 0), aparell nou, «Tornar» o el botó de canviar botiga (?botiga=1).
        // 3.27 (l'usuari: «de la botiga 1 a la 2 em demana donar d'alta el terminal i en acceptar m'envia a l'entrada de la botiga 1»): no si
        // s'ha triat una altra botiga en aquesta entrada (ent_tie) ni si l'aparell té una sol·licitud d'alta pendent (s'espera l'autorització)
        $altraTria = !empty($_SESSION['ent_tie']);
        $solPend = false;
        if (!$entTie && !$altraTria) { $s = $pdG->prepare("SELECT 1 FROM `$bdG`.terminal_sol WHERE disp = ? AND tipus = 'TPV' AND estat = 'P' LIMIT 1"); $s->execute([$dispG]); $solPend = (bool)$s->fetch(); }
        if (!$entTie && !$altraTria && !$solPend && !isset($_GET['tornar']) && !isset($_GET['botiga']) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
            $s = $pdG->prepare("SELECT em_tie FROM `$bdG`.terminal WHERE em_disp = ? AND em_tpv = 1 ORDER BY em_tie = 0, em_ter LIMIT 1"); $s->execute([$dispG]);
            if ($r = $s->fetch()) {
                $t = null;
                if ((int)$r['em_tie'] > 0) $t = $tiePerCodi((int)$r['em_tie']);
                // 3.28: «Totes les botigues» → la darrera botiga on ha entrat aquest aparell (galeta tpv_tienda_<empresa>); la primera vegada, es demana
                else { $u = (int)($_COOKIE[$ckTienda] ?? 0); foreach ($tiendas as $x) if ((int)$x['id'] === $u) $t = $x; }
                if ($t && !empty($t['en_empresa'])) { $entTie = $t; $_SESSION['ent_tie'] = (int)$t['id']; }
            }
        }
        // 25/11/2026: s'acaba d'autoritzar amb la llave maestra i no surt com a caixa: es diu per què (abans tornava a començar sense dir res)
        if (!$entTie && !empty($_SESSION['ent_auth_disp']) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
            $gErr = $_SESSION['ent_auth_disp'] !== $dispG
                ? 'El aparato se ha dado de alta, pero este navegador no guarda su marca (las cookies se borran: ¿ventana privada o modo quiosco de Edge?). Ábrelo con el acceso directo de Chrome.'
                : 'El aparato se ha dado de alta, pero no sale como caja activa de esta tienda: mira en la Oficina › Empresa › Terminal que tenga marcada «Caixa de botiga» y la tienda.';
            unset($_SESSION['ent_auth_disp'], $_SESSION['ent_ok']);
        }
        // 3.82 (01/12/2026, l'usuari, captura de «Pedir el alta»: «esta pantalla ya no ha de existir, bórrala; la pantalla que es para entrar es más
        // moderna»): un aparell que no és caixa d'aquesta botiga va a l'entrada nova (número de terminal + contrasenya); ja no es demana l'alta aquí
        // (el terminal de «Totes les botigues» encara tria la botiga aquí; només hi va l'aparell que no és cap caixa)
        $teCaixa = false; if (!$entTie) { $s = $pdG->prepare("SELECT 1 FROM `$bdG`.terminal WHERE em_disp = ? AND em_tpv = 1 LIMIT 1"); $s->execute([$dispG]); $teCaixa = (bool)$s->fetch(); }
        if (!$entTie && !$teCaixa) {
            unset($_SESSION['ent_tie']);
            echo '<!doctype html><meta charset="utf-8"><script>(window.top || window).location.href = "../erpweb/entrada.php?canvi=1";</script><a href="../erpweb/entrada.php?canvi=1">Entrada</a>'; exit;
        }
        if (!$entTie) {
            $gate = 'botiga';
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pas'])) {
                csrf_check();
                $gTie = $tiePerCodi((int)($_POST['botiga_cod'] ?? 0));
                $pas = (string)$_POST['pas']; $clauG = (string)($_POST['clau'] ?? '');
                // 25/11/2026 (l'usuari: «la clave maestra en el nombre no me deja entrar»): si a «Nombre del terminal» s'escriu la llave maestra
                // (només xifres), compta com si l'encarregat l'hagués posat a la Clau: s'autoritza aquí mateix, amb un nom per defecte
                $pcPost = trim((string)($_POST['ter_pc'] ?? ''));
                if ($gTie && $pas === 'demanar' && preg_match('/^\d{4,}$/', $pcPost) && !freno_bloqueado('maestra') && es_maestra($pcPost, true)) { $pas = 'clau'; $clauG = $pcPost; $_POST['ter_pc'] = ''; }
                if (!$gTie) { $gErr = 'Esta tienda no existe (escribe el código de la tienda).'; }
                elseif ($esCaixa($gTie)) { $_SESSION['ent_tie'] = (int)$gTie['id']; header('Location: entrar.php?e=' . rawurlencode($slug)); exit; }   // terminal actiu → codi i contrasenya
                elseif ($pas === 'clau') {
                    // 2.66 (l'usuari): icona petita «Clau» a dalt a la dreta: l'encarregat autoritza aquí mateix → es dona d'alta el terminal
                    // (caixa d'aquesta botiga), la sol·licitud queda resolta (fora l'avís de l'Oficina) i es passa a codi i contrasenya
                    $pc = mb_substr(trim((string)($_POST['ter_pc'] ?? '')), 0, 40);
                    $s = $pdG->prepare("SELECT * FROM `$bdG`.terminal_sol WHERE disp = ? AND tipus = 'TPV' AND estat = 'P' ORDER BY id DESC LIMIT 1"); $s->execute([$dispG]); $gSol = $s->fetch() ?: null;
                    if ($pc === '' && $gSol) $pc = (string)($gSol['pc'] ?: $gSol['nom']);
                    // 25/11/2026: sense nom, ja no s'atura: «Tauleta B2», «Ordinador B2»... (el nom es pot canviar a l'Oficina, Empresa > Terminal)
                    if ($pc === '') $pc = mb_substr(explode(' · ', aparell_tipus())[0] . ' B' . (int)$gTie['codigo'], 0, 40);
                    $gate = $gSol ? 'espera' : 'nom';
                    if (freno_bloqueado('maestra')) $gErr ='Demasiados intentos con la clave. Espera 15 minutos.';
                    elseif (!es_maestra($clauG, true)) { usleep(600000); $gErr = 'Clave incorrecta.'; }
                    else {
                        $tie = (int)$gTie['codigo'];
                        $pdG->beginTransaction();
                        try {
                            // un aparell = un terminal: si ja ho era (p. ex. de l'Oficina), s'hi afegeix la caixa; si no, terminal nou
                            $s = $pdG->prepare("SELECT em_ter FROM `$bdG`.terminal WHERE em_disp = ? ORDER BY em_ter LIMIT 1"); $s->execute([$dispG]); $c = (int)($s->fetch()['em_ter'] ?? 0);
                            $nou = $c === 0; if ($nou) $c = (int)($pdG->query("SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM `$bdG`.terminal")->fetch()['n'] ?? 1);
                            // número dins la botiga: el primer lliure; calaix i mare com a l'Oficina (la primera caixa de la botiga és la mare)
                            $s = $pdG->prepare("SELECT em_tnum FROM `$bdG`.terminal WHERE em_tpv = 1 AND em_tie IN (?, 0) AND em_ter <> ?"); $s->execute([$tie, $c]);
                            $usats = array_map('intval', array_column($s->fetchAll(), 'em_tnum')); $tn = 1; while (in_array($tn, $usats, true) && $tn < 99) $tn++;
                            $s = $pdG->prepare("SELECT em_cal FROM `$bdG`.terminal WHERE em_tpv = 1 AND em_tie = ? AND em_tser = 1 AND em_ter <> ? LIMIT 1"); $s->execute([$tie, $c]); $mare = $s->fetch();
                            [$cal, $tser, $rcie] = $mare ? [max(1, (int)$mare['em_cal']), 0, 1] : [1, 1, 0];
                            $ap = [mb_substr(aparell_tipus(), 0, 60), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), date('Y-m-d H:i:s'), $dispG];
                            if ($nou) $pdG->prepare("INSERT INTO `$bdG`.terminal (em_ter, em_des, em_tpv, em_tie, em_tnum, em_cal, em_tser, em_rcie, em_pc, em_tipo, em_ip, em_ult, em_disp) VALUES (?,?,1,?,?,?,?,?,?,?,?,?,?)")
                                ->execute(array_merge([$c, mb_substr($pc, 0, 20), $tie, $tn, $cal, $tser, $rcie, $pc], $ap));
                            else $pdG->prepare("UPDATE `$bdG`.terminal SET em_tpv = 1, em_tie = ?, em_tnum = ?, em_cal = ?, em_tser = ?, em_rcie = ?, em_pc = COALESCE(em_pc, ?), em_tipo = ?, em_ip = ?, em_ult = ?, em_disp = ? WHERE em_ter = ?")
                                ->execute(array_merge([$tie, $tn, $cal, $tser, $rcie, $pc], $ap, [$c]));
                            // 3.09: també Oficina / Obrador, si s'han marcat
                            if (in_array('OFI', $usosG, true)) $pdG->prepare("UPDATE `$bdG`.terminal SET em_ofi = 1 WHERE em_ter = ?")->execute([$c]);
                            if (in_array('OBR', $usosG, true)) $pdG->prepare("UPDATE `$bdG`.terminal SET em_obr = 1 WHERE em_ter = ?")->execute([$c]);
                            $pdG->prepare("UPDATE `$bdG`.terminal_sol SET estat = 'A', resolt = NOW(), per = 'clau a la botiga' WHERE disp = ? AND estat = 'P' AND tipus = 'TPV'")->execute([$dispG]);
                            $pdG->commit();
                        } catch (Throwable $e) { if ($pdG->inTransaction()) $pdG->rollBack(); throw $e; }
                        freno_ok('maestra');
                        central_log('aparell_alta_clau', 'botiga ' . $tie . ' · terminal ' . $c . ' · ' . $pc, (int)$emp['id']);
                        $_SESSION['ent_tie'] = (int)$gTie['id'];
                        // 25/11/2026 (l'usuari: «amb la llave maestra no ha entrat i no surt cap avís»): s'avisa del que ha passat a la pantalla següent
                        $_SESSION['ent_ok'] = '✔ Este aparato ya es el terminal ' . $tn . ' de la tienda ' . $tie . ' (' . $pc . '). Escribe tu código y contraseña.';
                        $_SESSION['ent_auth_disp'] = $dispG;
                        header('Location: entrar.php?e=' . rawurlencode($slug)); exit;
                    }
                }
                elseif ($pas === 'botiga') {
                    // 5.57.7 (16/12/2026, l'usuari, terminal 12 de totes les botigues a l'altre navegador): es diu quin terminal és AQUEST navegador
                    $s = $pdG->prepare("SELECT em_ter, em_des, em_tie FROM `$bdG`.terminal WHERE em_disp = ? AND em_tpv = 1 ORDER BY em_ter LIMIT 1"); $s->execute([$dispG]); $jo = $s->fetch();
                    $gErr = 'Este terminal no es caja de la tienda ' . (int)$gTie['codigo'] . '.' . ($jo ? ' Este navegador es el terminal ' . (int)$jo['em_ter'] . ' (' . trim((string)$jo['em_des']) . '), de la tienda ' . (int)$jo['em_tie'] . '. Cada navegador es un terminal distinto.' : ' Escribe la tienda de este terminal.');
                }   // 3.82: ja no es demana l'alta
                elseif ($pas === 'demanar') {
                    $pc = mb_substr(trim((string)($_POST['ter_pc'] ?? '')), 0, 40);
                    if ($pc === '') { $gate = 'nom'; $gErr = 'Escribe el nombre del terminal.'; }
                    else {
                        $pdG->prepare("DELETE FROM `$bdG`.terminal_sol WHERE disp = ? AND estat = 'P' AND tipus = 'TPV'")->execute([$dispG]);
                        $pdG->prepare("INSERT INTO `$bdG`.terminal_sol (data, tipus, tienda, nom, pc, tipo, ip, disp, estat, usos) VALUES (?, 'TPV', ?, ?, ?, ?, ?, ?, 'P', ?)")
                            ->execute([date('Y-m-d H:i:s'), (int)$gTie['codigo'], mb_substr($pc, 0, 20), $pc, mb_substr(aparell_tipus(), 0, 60), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), $dispG, implode(',', $usosG)]);
                        central_log('aparell_demanar', 'botiga ' . (int)$gTie['codigo'] . ' · ' . $pc, (int)$emp['id']);
                        $_SESSION['ent_tie'] = (int)$gTie['id'];   // quan l'autoritzin, aquesta pantalla passa sola a codi i contrasenya
                        header('Location: entrar.php?e=' . rawurlencode($slug)); exit;
                    }
                }
            } elseif (!isset($_GET['tornar'])) {
                // la darrera sol·licitud de caixa d'aquest aparell: esperant, o rebutjada (avui)
                $s = $pdG->prepare("SELECT * FROM `$bdG`.terminal_sol WHERE disp = ? AND tipus = 'TPV' ORDER BY id DESC LIMIT 1"); $s->execute([$dispG]); $gSol = $s->fetch() ?: null;
                if ($gSol && $gSol['estat'] === 'P') { $gate = 'espera'; $gTie = $tiePerCodi((int)$gSol['tienda']); }
                elseif ($gSol && $gSol['estat'] === 'R' && strtotime((string)$gSol['resolt']) > time() - 86400) $gErr = 'La Oficina ha rechazado la solicitud de este aparato. Habla con el encargado.';
            }
        }
    } catch (Throwable $e) {
        error_log('tpvweb entrar passos: ' . $e->getMessage());
        // 25/11/2026 (l'usuari: «amb la llave maestra no ha entrat»): si falla en autoritzar o demanar l'alta, es diu per què (abans es
        // passava callant a l'entrada de sempre i semblava que no feia res); si falla en mirar l'aparell, l'entrada de sempre
        if (in_array($_POST['pas'] ?? '', ['clau', 'demanar'], true)) { $gate = $gate ?: 'nom'; $gErr = 'No se ha podido dar de alta el aparato: ' . err_msg($e); }
        else { $gate = null; $entTie = null; }
    }
}
$okDesb = '';
if ($entTie && !empty($_SESSION['ent_ok'])) { $okDesb = (string)$_SESSION['ent_ok']; unset($_SESSION['ent_ok'], $_SESSION['ent_auth_disp']); }   // 25/11/2026: aparell autoritzat ara mateix
/** Codi de treballador de l'entrada (el de la botiga, o el codi de l'usuari si és un número). */
$trebDe = fn(array $acc): int => $acc['tienda']['tra_cod'] !== null ? (int)$acc['tienda']['tra_cod'] : (ctype_digit((string)$acc['usuario']['codigo']) ? (int)$acc['usuario']['codigo'] : 0);
/** Taula d'usuaris actius on mira la caixa d'aquesta botiga: la de la base de l'empresa (botiga directa) o la de la base de la botiga. */
$actiusDe = function (array $acc) use ($emp): string {
    $b = !empty($acc['tienda']['en_empresa']) ? (string)($emp['base_datos'] ?? '') : (string)($acc['tienda']['db_nombre'] ?? '');
    return nombre_base_ok($b) ? "`$b`.actius" : '';
};
/** 25/11/2026: sessions de CAIXA obertes d'aquest treballador (fins a 16 h sense moure's, com caduca la sessió). La vigilància és per
 *  programa (l'usuari): pot ser a la caixa i a l'Oficina alhora, però no a dues caixes. */
$dinsAltres = function (array $acc) use ($trebDe, $actiusDe): array {
    $tc = $trebDe($acc); $T = $actiusDe($acc); if ($tc < 1 || $T === '') return [];
    try { $s = pdo_mysql('')->prepare("SELECT app, tienda, terminal, aparell, entrada, ult FROM $T WHERE treb = ? AND app = 'TPV'
              AND ult >= DATE_SUB(NOW(), INTERVAL 16 HOUR) ORDER BY ult DESC");
          $s->execute([$tc]); return $s->fetchAll(); }
    catch (Throwable $e) { error_log('tpvweb dinsAltres: ' . $e->getMessage()); return []; }   // sense la taula: s'entra com sempre
};
/** Entra a la caixa (o al visor) amb l'usuari ja comprovat. */
$entra = function (array $acc, bool $modeVisor, string $echat = '') use ($emp, $slug, $ckTienda, $trebDe): void {
    $u = $acc['usuario']; $t = $acc['tienda'];
    // v1.48: la tienda que ya trabaja en la base de la empresa entra por la base de vistas (y db() pone @tienda y @any)
    $enEmp = !empty($t['en_empresa']) && nombre_base_ok((string)($emp['base_tpv'] ?? ''));
    $tc = $trebDe($acc);
    $_SESSION = []; session_regenerate_id(true);
    $_SESSION += ['ok' => 1, 'emp_id' => (int)$emp['id'], 'emp_slug' => $emp['slug'], 'emp_nom' => $emp['nombre'],
        'tienda_id' => (int)$t['id'], 'tienda_db' => $enEmp ? $emp['base_tpv'] : $t['db_nombre'], 'en_empresa' => $enEmp ? 1 : 0,
        'tienda_nom' => $t['nombre'], 'tienda_cod' => (int)$t['codigo'],
        'usuario_id' => (int)$u['id'], 'usuario_nom' => $u['nombre'], 'tra_cod' => $t['tra_cod'] !== null ? (int)$t['tra_cod'] : null,
        'responsable' => (int)$u['responsable'], 'central_chk' => time(), 'mestra' => !empty($acc['mestra']) ? 1 : 0,
        'treb_cod' => $tc > 0 && !$modeVisor ? $tc : null];   // 25/11/2026: qui és dins (taula actius); el visor no compta
    // 2.49: botó «Visor» de l'entrada → triar el terminal i obrir el visor de client (no entra a la caixa ni fitxa)
    if ($tc > 0 && !$modeVisor) $_SESSION['fitxar_entrada'] = $tc;   // a la caixa queda fitxada a la presència (api caja)
    exc('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?', [(int)$u['id']]);
    central_log('entrar', $u['codigo'] . ' ' . $u['nombre'] . (!empty($acc['mestra']) ? ' (llave maestra)' : ''), (int)$emp['id'], (int)$u['id'], (int)$t['id']);
    $ck = ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'];
    // 25/11/2026 (l'usuari: no quedava reflectit): si en entrar s'ha tret l'altra sessió, també al registre d'activitat de l'empresa
    if ($echat !== '') registre_tpv('tancar_sessio', 'en entrar ha tret la seva altra sessió de caixa: ' . $echat);
    registre_tpv('entrar', (string)$u['codigo'] . (!empty($acc['mestra']) ? ' (llau mestra)' : '') . ($echat !== '' ? ' (ha tret l\'altra sessió)' : ''));   // registre d'activitat de l'empresa
    setcookie('tpv_ult', $slug, $ck);                         // la próxima vez sale escrito en la entrada sin nombre
    // y la tienda sale ya elegida. 3.28 (l'usuari: «no cal que agafi el codi de la botiga; quan vulgui canviar ho farà per Canviar tenda; és rar,
    // només quan hi ha problemes»): un terminal de «Totes les botigues» també recorda la darrera botiga (abans la demanava cada vegada)
    setcookie($ckTienda, (string)(int)$t['id'], $ck);
    // 3.59 (30/11/2026, l'usuari: «no me pide terminal, entra directamente a la tienda»): el pas per l'entrada de terminal val per una entrada
    // 3.73 (l'usuari: «mejor que se desactive a las 12 como lo habías hecho»): el pas de l'entrada de terminal ja no es gasta; val fins a mitjanit
    header('Location: ' . ($modeVisor ? 'visor_tria.php?e=' . rawurlencode($slug) : 'caja.php')); exit;
};
$echar = [];   // sessions obertes de l'usuari que vol entrar (es pregunta si es tanquen)
if ($emp && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['echar'])) {   // 25/11/2026: «Cerrar la otra sesión y entrar»
    csrf_check();
    $p = $_SESSION['echar_pend'] ?? null; unset($_SESSION['echar_pend']);
    if (!is_array($p) || (int)($p['until'] ?? 0) < time() || (int)($p['acc']['tienda']['empresa_id'] ?? 0) !== (int)$emp['id']) $err = 'Ha pasado demasiado tiempo. Vuelve a escribir el código y la contraseña.';
    else {
        $acc = $p['acc']; $tc = $trebDe($acc); $T = $actiusDe($acc);
        // quina sessió es treu (per al registre): botiga, terminal, aparell i hora d'entrada
        $desc = implode('; ', array_map(fn($d) => 'botiga ' . (int)$d['tienda'] . ($d['terminal'] ? ' T' . (int)$d['terminal'] : '') . ($d['aparell'] ? ' ' . $d['aparell'] : '')
                 . ' des de ' . date('d/m H:i', strtotime((string)$d['entrada'])), $dinsAltres($acc))) ?: 'cap sessió activa';
        try { if ($tc > 0 && $T !== '') pdo_mysql('')->prepare("DELETE FROM $T WHERE treb = ? AND app = 'TPV'")->execute([$tc]); }   // les altres sessions ho veuen i en surten
        catch (Throwable $e) { error_log('tpvweb echar: ' . $e->getMessage()); }
        central_log('echar_sesion', (string)$acc['usuario']['codigo'] . ' ' . $acc['usuario']['nombre'], (int)$emp['id'], (int)$acc['usuario']['id'], (int)$acc['tienda']['id']);
        $entra($acc, false, $desc);
    }
} elseif ($emp && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['desbloquear'])) {     // entrada bloqueada: se quita con la llave maestra
    csrf_check();
    if (desbloquear_maestra((string)($_POST['maestra'] ?? ''))) { central_log('desbloquear_maestra', '', (int)$emp['id']); $okDesb = 'Entrada desbloqueada. Ya puedes entrar.'; }
    else $err = freno_bloqueado('maestra') ? 'Demasiados intentos con la llave maestra. Espera 15 minutos.' : 'Llave maestra incorrecta.';
} elseif ($emp && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adm'])) {   // 2.58: administrador per canviar de botiga / empresa
    csrf_check();
    $ac = trim((string)($_POST['adm_codigo'] ?? '')); $ak = trim((string)($_POST['adm_clave'] ?? ''));
    $anar = ($_POST['adm'] ?? '') === 'otra' ? 'entrar.php?otra=1' : 'entrar.php?e=' . rawurlencode($slug) . '&botiga=1';
    $ok = false;
    // 3.26 (l'usuari): canviar de botiga / d'empresa = NOMÉS la llave maestra (abans, codi i contrasenya d'un administrador)
    if (freno_bloqueado('maestra')) { usleep(600000); $err = 'Demasiados intentos con la llave maestra. Espera 15 minutos.'; }
    elseif (es_maestra($ak)) $ok = true;
    else { freno_fallo('maestra'); usleep(600000); $err = 'Llave maestra incorrecta.'; }
    if ($ok) {
        freno_ok('maestra'); $_SESSION['admin_canvi'] = time();
        central_log('admin_canvi', 'llave maestra · ' . ($_POST['adm'] ?? ''), (int)$emp['id']);
        header('Location: ' . $anar); exit;
    }
} elseif ($emp && $_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['pas'])) {   // 'pas' = entrada per passos (a dalt)
    csrf_check();
    $codigo = trim((string)($_POST['codigo'] ?? '')); $tid = (int)($_POST['tienda'] ?? 0); $clave = (string)($_POST['clave'] ?? '');
    // 25/11/2026 (norma general de l'usuari: a qualsevol pantalla, amb la llave maestra se segueix endavant): la llave escrita al
    // «Código de trabajador» entra com a llave maestra amb el responsable de l'empresa (o el primer usuari actiu)
    // (només si el codi no és d'un usuari; els intents fallits ja els compta el fre de l'entrada)
    if ($codigo !== '' && !freno_bloqueado('login') && !qc1('SELECT 1 x FROM usuarios WHERE empresa_id = ? AND codigo = ?', [(int)$emp['id'], $codigo]) && es_maestra($codigo)) {
        $r = qc1('SELECT codigo FROM usuarios WHERE empresa_id = ? AND activo = 1 ORDER BY responsable DESC, id LIMIT 1', [(int)$emp['id']]);
        if ($r) { $clave = $codigo; $codigo = (string)$r['codigo']; }
    }
    if (freno_bloqueado('login')) { usleep(600000); http_response_code(429); $err = 'Demasiados intentos. Espera 15 minutos.'; }
    else {
        // un treballador de l'Oficina només entra amb la seva Clau (o la llave maestra); la contrasenya antiga de la caixa ja no val
        $tr = treb_empresa_sync($emp, $tiendas, $codigo, $clave);
        $acc = $tr === false ? null : central_entrar((int)$emp['id'], $codigo, $tid, $clave);
        if ($acc) {
            freno_ok('login');
            $modeVisor = ($_POST['modo'] ?? '') === 'visor';
            // 25/11/2026 (l'usuari): un usuari només pot estar dins UNA vegada a la caixa (per programa). Si ja hi és, es pregunta si es tanca
            // l'altra sessió (p. ex. s'hi va quedar per un fallo) i s'entra ara mateix. El visor i la llave maestra no compten.
            $dins = ($modeVisor || !empty($acc['mestra'])) ? [] : $dinsAltres($acc);
            // 3.57: ja s'ha dit «Sí» a «¿Eliminar la sesión anterior?» (dependenta en vermell) i la contrasenya és bona → es tanca i s'entra
            if ($dins && !empty($_POST['echar_ant'])) {
                $tcA = $trebDe($acc); $TA = $actiusDe($acc);
                $descA = implode('; ', array_map(fn($d) => 'botiga ' . (int)$d['tienda'] . ($d['terminal'] ? ' T' . (int)$d['terminal'] : '') . ($d['aparell'] ? ' ' . $d['aparell'] : '') . ' des de ' . date('d/m H:i', strtotime((string)$d['entrada'])), $dins));
                try { if ($tcA > 0 && $TA !== '') pdo_mysql('')->prepare("DELETE FROM $TA WHERE treb = ? AND app = 'TPV'")->execute([$tcA]); } catch (Throwable $e) { error_log('tpvweb echar_ant: ' . $e->getMessage()); }
                central_log('echar_sesion', (string)$acc['usuario']['codigo'] . ' ' . $acc['usuario']['nombre'], (int)$emp['id'], (int)$acc['usuario']['id'], (int)$acc['tienda']['id']);
                $entra($acc, false, $descA);
            }
            if ($dins) { unset($acc['usuario']['clave']); $_SESSION['echar_pend'] = ['acc' => $acc, 'until' => time() + 300]; $echar = $dins; }
            else $entra($acc, $modeVisor);
        } else {
            freno_fallo('login'); usleep(600000);
            central_log('entrar_fallo', mb_substr($codigo, 0, 20), (int)$emp['id'], null, $tid ?: null);
            $err = 'Código, tienda o contraseña incorrectos.';
        }
    }
}
$tSel = (int)($_POST['tienda'] ?? ($ckTienda !== '' ? ($_COOKIE[$ckTienda] ?? 0) : 0));
$tSel = (int)($_POST['tienda'] ?? ($ckTienda !== '' ? ($_COOKIE[$ckTienda] ?? 0) : 0));
// La botiga del terminal d'aquest aparell (fitxa de terminals de l'Oficina): si és la caixa d'una botiga concreta, surt fixada
$tFixa = null;
if ($emp && count($tiendas) > 1 && nombre_base_ok((string)($emp['base_datos'] ?? ''))) {
    try {
        $s = pdo_mysql('')->prepare('SELECT em_tie FROM `' . $emp['base_datos'] . '`.terminal WHERE em_disp = ? AND em_tpv = 1 ORDER BY em_ter LIMIT 1');
        $s->execute([(string)($_COOKIE['tpv_disp'] ?? '-')]); $r = $s->fetch();
        if ($r && (int)$r['em_tie'] > 0) foreach ($tiendas as $t) if ((int)$t['codigo'] === (int)$r['em_tie']) $tFixa = $t;
        $totes = $r && (int)$r['em_tie'] === 0;
    } catch (Throwable $e) { $totes = false; }
    // si no, la botiga que aquest aparell va triar l'última vegada (també directa); «Canviar botiga» = ?botiga=1. Els de totes les botigues la trien sempre.
    if (!$tFixa && empty($totes) && !($adminOk && isset($_GET['botiga'])) && $tSel) foreach ($tiendas as $t) if ((int)$t['id'] === $tSel) $tFixa = $t;
}
if ($entTie) $tFixa = $entTie;   // 2.64: la botiga triada al primer pas (entrada per passos)
// Dependentes de la botiga com a botons (21/11/2026, com quan es tria qui despatxa): les de la fitxa Botigues de l'Oficina (pestanya Caixer/a, t13ten)
// que poden entrar (usuari actiu de l'empresa amb el mateix codi). «Totes»: desplegable amb les de les altres botigues. Només en aparells autoritzats.
$deps = []; $altresDeps = [];
$tieDeps = $tFixa ?: (count($tiendas) === 1 ? $tiendas[0] : null);
$bdE = (string)($emp['base_datos'] ?? '');
// 3.43 (l'usuari: «en la tienda 7 aún no me salen los iconos de las dependientas»): per què no surten (es veu a sota, petit)
$depsMotiu = !$tieDeps ? 'sense botiga triada' : (!nombre_base_ok($bdE) ? 'l\'empresa no té base' : (!preg_match('/^[a-f0-9]{32}$/', (string)($_COOKIE['tpv_disp'] ?? '')) ? 'aquest aparell no té marca' : ''));
if ($emp && $tieDeps && nombre_base_ok($bdE) && preg_match('/^[a-f0-9]{32}$/', (string)($_COOKIE['tpv_disp'] ?? ''))) {
    try {
        $pd = pdo_mysql('');
        $s = $pd->prepare("SELECT 1 FROM `$bdE`.terminal WHERE em_disp = ? LIMIT 1"); $s->execute([(string)$_COOKIE['tpv_disp']]);
        if (!($jaTermD = (bool)$s->fetch())) $depsMotiu = 'aquest aparell encara no és un terminal de ' . $bdE;
        else {
            $s = $pd->prepare("SELECT COUNT(*) FROM `$bdE`.t13ten WHERE g_tie = ?"); $s->execute([(int)$tieDeps['codigo']]); $nT = (int)$s->fetchColumn();
            $depsMotiu = 'botiga ' . (int)$tieDeps['codigo'] . ' · base ' . $bdE . ' · ' . $nT . ' a la fitxa (Caixer/a)';
        }
        if ($jaTermD) {
            // directament dels Treballadors de l'Oficina (trabajo): les de la fitxa de la botiga i, a «Todas», les altres dependentes (g_caj)
            $s = $pd->prepare("SELECT DISTINCT t.g_cod, t.g_des FROM `$bdE`.t13ten c JOIN `$bdE`.trabajo t ON t.g_cod = c.g_cod WHERE c.g_tie = ? AND (t.g_baja IS NULL OR t.g_baja > CURDATE()) ORDER BY t.g_des");
            $s->execute([(int)$tieDeps['codigo']]);
            foreach ($s->fetchAll() as $r) $deps[(string)(int)$r['g_cod']] = trim((string)$r['g_des']) ?: 'Treballador ' . (int)$r['g_cod'];
            foreach ($pd->query("SELECT g_cod, g_des FROM `$bdE`.trabajo WHERE g_caj = 1 AND (g_baja IS NULL OR g_baja > CURDATE())")->fetchAll() as $r)
                if (!isset($deps[(string)(int)$r['g_cod']])) $altresDeps[(string)(int)$r['g_cod']] = trim((string)$r['g_des']) ?: 'Treballador ' . (int)$r['g_cod'];
            asort($altresDeps, SORT_NATURAL | SORT_FLAG_CASE);
            if ($nT > 0 && !$deps) $depsMotiu .= ', però cap no és a Treballadors o estan de baixa';
        }
    } catch (Throwable $e) { error_log('tpvweb entrar deps: ' . $e->getMessage()); $depsMotiu = 'error: ' . $e->getMessage(); }
}
// 3.57 (30/11/2026, l'usuari: «el usuario activo tenía de estar en rojo para no equivocarnos»): les dependentes que ja són dins la caixa
// (sessió oberta, taula actius, com $dinsAltres) surten en vermell; en tocar-les es pregunta si s'elimina la sessió anterior
$dinsCods = [];
if ($deps || $altresDeps) {
    try {
        $bA = !empty($tieDeps['en_empresa']) ? $bdE : (string)($tieDeps['db_nombre'] ?? '');
        if (nombre_base_ok($bA)) foreach (pdo_mysql('')->query("SELECT DISTINCT treb FROM `$bA`.actius WHERE app = 'TPV' AND treb IS NOT NULL AND ult >= DATE_SUB(NOW(), INTERVAL 16 HOUR)")->fetchAll() as $r) $dinsCods[(string)(int)$r['treb']] = true;
    } catch (Throwable $e) { error_log('tpvweb entrar dinsCods: ' . $e->getMessage()); }
}
// 2.49: el botó «Visor» només està actiu si alguna caixa de la botiga (la fixada, o qualsevol de les que es poden triar) està oberta ara
$visorOk = false;
if ($emp) {
    foreach ($tFixa ? [$tFixa] : $tiendas as $t) {
        $enEmp = !empty($t['en_empresa']) && nombre_base_ok((string)($emp['base_tpv'] ?? ''));
        if (visor_actius(botiga_clau_de((string)($enEmp ? $emp['base_tpv'] : $t['db_nombre']), (int)$t['codigo']))) { $visorOk = true; break; }
    }
}
// 3.86 (l'usuari: «Abrir el último visor» → «terminal apagado»): els visors de les caixes obertes ara de la botiga d'aquest aparell.
// Només es fan servir si aquest aparell ja era visor (té l'últim visor guardat) i aquell està apagat: s'hi pot anar directament.
$visorAct = [];
if ($emp && $visorOk) {
    foreach ($tFixa ? [$tFixa] : (count($tiendas) === 1 ? $tiendas : []) as $t) {
        $enEmp = !empty($t['en_empresa']) && nombre_base_ok((string)($emp['base_tpv'] ?? ''));
        $bc = botiga_clau_de((string)($enEmp ? $emp['base_tpv'] : $t['db_nombre']), (int)$t['codigo']);
        foreach (visor_actius($bc) as $tn) { $nm = mb_substr($t['nombre'] . ' · Terminal ' . $tn, 0, 60); $visorAct[] = ['n' => $nm, 'u' => 'visor.php?k=' . visor_clau($tn, $bc) . '&n=' . rawurlencode($nm)]; }
    }
}
$reintento = $err !== '' && trim((string)($_POST['codigo'] ?? '')) !== '';   // clave equivocada: el cuadro de la clave sale vacío y con el cursor
$ult = (string)($_COOKIE['tpv_ult'] ?? ''); if (!preg_match('/^[a-z0-9_-]{2,64}$/', $ult)) $ult = '';
?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<base href="<?= h($base) ?>">
<title><?= h($emp['nombre'] ?? 'tpvweb') ?></title><link rel="stylesheet" href="assets/style.css?v=<?= h(rawurlencode(VERSION)) ?>">
<link rel="manifest" href="manifest.webmanifest"><meta name="theme-color" content="#8a5a1f"><link rel="icon" href="assets/fleca360.ico?v=2" sizes="any"><link rel="icon" type="image/png" href="assets/icon-192.png?v=2">
<script>if (window.top === window) location.replace(<?= json_encode($base . 'tpv.html?p=' . rawurlencode('entrar.php?e=' . $slug)) ?>);
// Pantalla completa: NO en tocar les caselles ni les tecles (a Android sortia en teclejar la contrasenya, 21/11/2026),
// sinó en prémer «Entrar» o «Aceptar ⏎» (el navegador exigeix un toc). El marc tpv.html la manté a la caixa.
// 25/11/2026 (l'usuari: «al teclat numèric, un botó de sortir, que si no hi ha teclat no es pot sortir»): tanca el TPV (mode quiosc).
// El navegador només deixa tancar la finestra si ho permet; si no, diu com fer-ho.
window.tpvSortir = function () {
  // 25/11/2026: sense confirm()/alert() (en mode quiosc el quadre del navegador pot quedar-se encallat): avís dins la pàgina
  try { window.top.__deixaSortir(); } catch (x) {}
  try { window.top.close(); } catch (x) {}
  setTimeout(function () {
    var d = document.getElementById('avSortir');
    if (!d) { d = document.createElement('div'); d.id = 'avSortir';
      d.style.cssText = 'position:fixed;inset:0;z-index:99;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center';
      d.innerHTML = '<div style="background:#fff;border-radius:12px;padding:20px 24px;max-width:480px;font:18px system-ui;text-align:center">'
        + '<b>El navegador no deja cerrar la ventana desde la página.</b><p>Para cerrar: <b>Alt + F4</b>.<br>Sin teclado: <b>Ctrl + Alt + Supr</b> → Administrador de tareas → Chrome → Finalizar tarea,'
        + ' o en pantalla táctil arrastra desde el borde de arriba hasta abajo del todo.</p><button type="button" style="font-size:18px;padding:8px 20px">Volver</button></div>';
      d.querySelector('button').addEventListener('click', function () { d.remove(); }); document.body.appendChild(d); }
  }, 700);
};
document.addEventListener('click', function (e) {
  var b = e.target.closest && e.target.closest('form.card button:not([type=button]), [data-k="ok"]'); if (!b) return;
  try { var t = window.top.document, w = window.top;
    if (w.innerWidth >= screen.width - 2 && w.innerHeight >= screen.height - 2) return;   // 2.69: ja ocupa tota la pantalla (app instal·lada o mode quiosc): així no surt «Pulse Esc»
    if (!t.fullscreenElement && t.documentElement.requestFullscreen) t.documentElement.requestFullscreen({ navigationUI: 'hide' }).catch(function () {}); } catch (x) {}
}, true);
</script>
<style>
.ent-tq{display:flex;flex-direction:column;width:min(1100px,98vw);height:clamp(200px,38vh,340px);margin-top:10px;user-select:none;-webkit-user-select:none}
.ent-tq .tq-f{display:flex;flex:1}.ent-tq button{font:700 clamp(16px,2.8vh,26px) system-ui,sans-serif;border:1px solid #aaa;background:linear-gradient(#fff,#e8e8e8);margin:0;min-width:0;cursor:pointer;color:#111;border-radius:0;padding:0}
.ent-tq button.vac{visibility:hidden}.ent-tq button.on,.ent-tq button:active{background:#ffe08a}
.ent-pin{width:min(420px,96vw);margin-top:10px}
/* 2.49: amb les dependentes, a una finestra baixa (~660 px) el teclat i el peu (Otra empresa · Visor) quedaven fora: sense el marge de dalt
   i el teclat numèric s'ajusta a l'alçada de la finestra */
body.login .entdreta #entPin button{min-height:0;height:clamp(44px,7vh,80px);padding:0;display:flex;align-items:center;justify-content:center;line-height:1}
.entvis{background:#fff6e3;border:1px solid #e0c48a;border-radius:6px;padding:8px 10px;margin:0 0 10px;font-size:15px}
.entvisult{display:inline-block;margin:6px 0 2px;font-size:18px;font-weight:700}
/* 2.70 (l'usuari): l'entrada centrada a la pantalla (abans enganxada a dalt) */
body.login{justify-content:center;padding:12px 0}
/* 2.72: al pas del nom del terminal (s'escriu amb el teclat d'Android, que tapa la meitat de baix) la pantalla va a dalt */
body.login.dalt{justify-content:flex-start;padding-top:6px}
/* 24/11/2026 (l'usuari): amb el teclat de la tauleta obert, tot a dalt i en horitzontal: codi, contrasenya i Entrar en una sola fila */
/* 25/11/2026 (l'usuari): la clau d'amagat (dalt a l'esquerra) es veu en passar-hi el ratolí; botó Sortir a sota del teclat numèric */
.zclau{position:absolute;top:0;left:0;width:64px;height:64px;padding:0;margin:0;opacity:0;background:transparent;border:0;min-height:0;cursor:pointer;font-size:30px;line-height:64px;transition:opacity .2s;z-index:6;color:#8a5a1f}
.zclau:hover,.zclau:focus-visible{opacity:1}
.pin-k .ksortir{grid-column:1/-1;color:#b3261e}
body.login.teclat{justify-content:flex-start;padding-top:0;min-height:0}
body.login.teclat .card{margin-top:0;padding-top:6px;padding-bottom:6px}
body.login.teclat h1{font-size:18px!important;margin:0 0 2px!important}
body.login.teclat .deps,body.login.teclat .depsfoot,body.login.teclat #entPin,body.login.teclat #visAv,body.login.teclat form.card>p.mut,body.login.teclat .ent-tq,body.login.teclat .tit-tie{display:none!important}
body.login.teclat .entgrid{display:block;margin:0}
body.login.teclat .entdreta{display:flex;border-left:0;padding-left:0}
body.login.teclat .lrow,body.login.teclat .entdreta .lrow{display:flex!important;flex-wrap:nowrap;align-items:flex-end;gap:10px;width:100%}
body.login.teclat .lrow label{flex:1 1 0;min-width:0;margin:0}
body.login.teclat .lrow > button{flex:0 0 auto;margin:0}
body.login.teclat .entdreta input[name=codigo],body.login.teclat .entdreta input[name=clave]{width:100%!important}
/* 5.96 (20/12/2026, l'usuari: «en entrada trabajadores en la tienda, en trabajador buscar, poner teclado abajo y que no se mueva»): com la cerca
   de clients (5.58.6): el teclat sencer fix a baix i, a sobre, la casella i els treballadors en icones (4 per fila) ocupant l'espai que queda */
body.login .totespop.tec .tpbox{position:fixed;top:0;left:0;right:0;bottom:40vh;width:auto;max-width:none;max-height:none;border-radius:0;box-shadow:none;overflow:hidden}
body.login .totespop.tec #tpMig{flex:1;min-height:0} body.login .dep[hidden]{display:none}/* abans la llista no es filtrava: el display:flex de .dep tapava el hidden */
body.login .totespop.tec #tpList{height:100%;max-height:none!important;box-sizing:border-box;padding:4px 0;grid-template-columns:repeat(4,minmax(0,1fr));align-content:start}
body.login .totespop.tec #tpTec{position:fixed;left:0;right:0;bottom:0;height:40vh;background:#e4e4e4;padding:6px!important;box-sizing:border-box;z-index:60}
body.login .totespop.tec #tpTec .ent-tq{display:flex!important;height:100%;margin:0}
body.login .totespop.tec #tpNum,body.login .totespop.tec #tpLupa{display:none!important}
@media (max-width:640px){body.login .totespop.tec #tpList{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
<script src="assets/avis.js?v=<?= h(rawurlencode(VERSION)) ?>" defer></script></head><body class="login<?= in_array($gate, ['nom', 'espera'], true) ? ' dalt' : '' ?>">
<script>
// 2.72: quan surt el teclat del sistema (la pantalla es fa més baixa), la casella on s'escriu puja perquè es vegi
(function () {
  function mostra() { var a = document.activeElement; if (a && /^(INPUT|TEXTAREA)$/.test(a.tagName)) setTimeout(function () { try { a.scrollIntoView({block: 'center'}); } catch (e) {} }, 250); }
  addEventListener('resize', mostra); if (window.visualViewport) visualViewport.addEventListener('resize', mostra);
  try { if (window.top !== window) window.top.addEventListener('resize', mostra); } catch (e) {}
  document.addEventListener('focusin', mostra);
})();
// 24/11/2026: quan surt el teclat de la tauleta (la part visible es fa molt més baixa), classe «teclat»: tot a dalt i en una fila
(function () {
  var w = window; try { if (window.top.document) w = window.top; } catch (e) {}
  var maxH = 0, ample = 0;
  function mira() {
    var v = w.visualViewport, h = v ? v.height : w.innerHeight, a = v ? v.width : w.innerWidth;
    if (Math.abs(a - ample) > 50) { ample = a; maxH = 0; }   // gir de la pantalla: torna a començar
    if (h > maxH) maxH = h;
    // 25/11/2026 (l'usuari: a la tauleta el teclat encara ho tapava tot): a més de l'alçada, a les pantalles tàctils compta com a teclat obert
    // tenir el cursor en una casella que fa sortir el teclat del sistema (a Android, amb ⌨ activat: inputmode diferent de «none»)
    var x0 = document.activeElement, tactil = w.matchMedia && w.matchMedia('(pointer: coarse)').matches;
    var casella = !!(x0 && x0.matches && x0.matches('input:not([type=hidden]):not([type=checkbox]):not([type=radio]),textarea') && x0.getAttribute('inputmode') !== 'none' && !x0.readOnly);
    var on = h < maxH * 0.75 || (tactil && casella), b = document.body; if (!b || b.classList.contains('teclat') === on) return;
    b.classList.toggle('teclat', on);
    if (on) { try { w.scrollTo(0, 0); window.scrollTo(0, 0); } catch (e) {} var x = document.activeElement; if (x && x.focus) setTimeout(function () { x.focus({preventScroll: true}); }, 50); }
  }
  w.addEventListener('resize', mira); if (w.visualViewport) w.visualViewport.addEventListener('resize', mira);
  if (w !== window) window.addEventListener('resize', mira);
  document.addEventListener('DOMContentLoaded', mira); setInterval(mira, 500);
  document.addEventListener('focusin', function () { setTimeout(mira, 0); }); document.addEventListener('focusout', function () { setTimeout(mira, 250); });
})();
</script>
<?php if (!$emp || in_array($gate, ['nom', 'espera'], true)): // 4.44 (l'usuari): Salir a totes les entrades (les altres ja el porten al teclat numèric) ?>
<button type="button" onclick="window.tpvSortir()" style="position:fixed;top:8px;right:8px;z-index:60;font:700 18px system-ui;padding:8px 16px;background:#ffd6d1;color:#000;border:2px solid #b3261e;border-radius:10px">🚪 Salir</button>
<?php else: // 4.47 (09/12/2026, l'usuari: «al salir se queda en usuarios y además no hay botón de salir»): també a la pantalla de les dependentes, a dalt a l'esquerra ?>
<button type="button" id="bSalirDalt" onclick="window.tpvSortir()" style="position:fixed;top:8px;left:8px;z-index:60;font:700 18px system-ui;padding:8px 16px;background:#ffd6d1;color:#000;border:2px solid #b3261e;border-radius:10px">🚪 Salir</button>
<?php endif; ?>
<script>
// 5.57.7 (16/12/2026, l'usuari: «el botón escondido está en el botón de salir»): amb la pantalla estreta, Salir tapava la clau de dalt a l'esquerra; el quadre baixa
(function () {
  function mira() {
    var s = document.getElementById('bSalirDalt'), k = document.querySelector('.zclau'), b = document.body; if (!s || !k || b.classList.contains('teclat')) return;
    b.style.paddingTop = ''; b.style.justifyContent = ''; var a = s.getBoundingClientRect(), c = k.getBoundingClientRect();
    if (a.right > c.left && c.right > a.left && a.bottom > c.top && c.bottom > a.top) { b.style.justifyContent = 'flex-start'; b.style.paddingTop = Math.ceil(a.bottom + 8) + 'px'; }
  }
  document.addEventListener('DOMContentLoaded', mira); window.addEventListener('load', mira); window.addEventListener('resize', mira);
})();
</script>
<?php if (!$emp): ?>
<form method="get" action="entrar.php" class="card" data-enter-envia><h1>tpvweb</h1>
<?php if ($err) echo '<p class="aviso" role="alert">⚠️ ' . h($err) . '</p>'; ?>
<label>Empresa o tienda (p. ej. rie001)<input name="e" value="<?= h($slug !== '' ? $slug : $ult) ?>" autocomplete="organization" autocapitalize="none" required autofocus></label>
<button>Continuar</button>
<p style="text-align:center;margin:14px 0 0"><a href="multi.php">¿Empresa nueva? Crear una</a></p>
<p class="mut" style="text-align:center;font-size:13px;margin:12px 0 0">Versión <?= h(VERSION) ?></p></form>
<div class="tq ent-tq" data-teclado></div><script src="assets/teclado.js?v=<?= h(rawurlencode(VERSION)) ?>"></script>
<?php elseif ($gate): // ---- 2.63: entrada per passos (aparell sense autoritzar): botiga → nom de l'ordinador → espera ---- ?>
<?php if ($gate === 'espera'): // 2.73: es mira cada 4 s, en segon pla (sense parpelleig), si ja l'han autoritzat; només llavors canvia la pantalla (no mentre s'escriu la clau) ?><script>(function mira() { setTimeout(function () {
  var b = document.getElementById('clauBox'), u = <?= json_encode('entrar.php?e=' . $slug) ?>; if (b && !b.hidden) return mira();
  fetch(u, {credentials: 'same-origin', cache: 'no-store'}).then(function (r) { return r.text(); })
    .then(function (t) { if (t.indexOf('Esperando permiso') < 0) location.replace(u); else mira(); }).catch(mira);
}, 4000); })();</script><?php endif; ?>
<form method="post" action="entrar.php?e=<?= h(rawurlencode($slug)) ?>" class="card" style="width:min(560px,96vw);position:relative"><h1 style="margin:0 0 6px;font-size:22px"><?= h($emp['nombre']) ?></h1>
<?php // 2.75 (l'usuari): icona INVISIBLE a dalt a l'esquerra; en tocar-la amb el dit surt a dalt la casella de la clau.
      // 25/11/2026 (l'usuari): en passar-hi el ratolí es veu (🔑), i ara també al pas del codi de botiga ?>
<button type="button" id="bClau" class="zclau" aria-label="Clave">🔑</button>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="e" value="<?= h($slug) ?>">
<?php if ($gErr) echo '<p class="aviso" role="alert">⚠️ ' . h($gErr) . '</p>'; ?>
<?php if ($gate === 'botiga'): ?>
<p style="margin:0 0 8px">Escribe el código de la tienda.</p>
<div class="lrow" style="align-items:center"><label>Código de tienda<input name="botiga_cod" inputmode="numeric" autocomplete="off" required autofocus maxlength="5" style="width:6ch;text-align:center;font-size:22px" value="<?= h((string)($_POST['botiga_cod'] ?? '')) ?>"></label>
<b id="nomTie" class="nomusu" aria-live="polite" style="font-size:20px;min-width:12ch"></b>
<button name="pas" value="botiga">Siguiente ›</button></div>
<?php if (str_starts_with($gErr, 'Este terminal no es caja')): // 5.57.7: la clau d'amagat no es trobava: amb aquest avís, un botó que es veu ?>
<p style="margin:10px 0 0"><button type="button" onclick="document.getElementById('clauBox').hidden=false;document.querySelector('input[name=clau]').focus()" style="color:#000;background:#fff4cc;border:2px solid #e0b400;border-radius:8px;font-size:18px;padding:10px 16px">🔑 Usar este terminal en esta tienda (llave maestra)</button></p>
<?php endif; ?>
<script>
// 2.70: en escribir el código sale el nombre de la tienda al lado
(function () {
  var T = <?= json_encode(array_column(array_map(fn($t) => ['c' => (string)(int)$t['codigo'], 'n' => (string)$t['nombre']], $tiendas), 'n', 'c'), JSON_UNESCAPED_UNICODE) ?>;
  var i = document.querySelector('input[name=botiga_cod]'), n = document.getElementById('nomTie');
  function pon() { var v = String(parseInt(i.value, 10) || ''); n.textContent = v && T[v] ? T[v] : (i.value ? '—' : ''); }
  i.addEventListener('input', pon); setInterval(pon, 300);   // també amb el teclat de la pantalla
})();
</script>
<?php else: // 'nom' i 'espera' a la mateixa pantalla (2.66): s'escriu el nom i al costat surt «Esperando permiso, un momento…»
    $esp = $gate === 'espera'; $tCod = $gTie ? (int)$gTie['codigo'] : (int)($gSol['tienda'] ?? 0);
    $pcV = $esp ? (string)($gSol['pc'] ?: $gSol['nom']) : (string)($_POST['ter_pc'] ?? ''); ?>
<p style="margin:0 0 8px">Tienda <b><?= $tCod . ($gTie ? ' ' . h($gTie['nombre']) : '') ?></b> · <a href="entrar.php?e=<?= h(rawurlencode($slug)) ?>&amp;tornar=1">cambiar</a></p>
<input type="hidden" name="botiga_cod" value="<?= $tCod ?>">
<p style="margin:0 0 8px">Este aparato no es ningún terminal activo de esta tienda.</p>
<div class="lrow" style="align-items:flex-end"><label>Nombre del terminal <span class="mut" style="font-size:13px">(p. ej. CAJA 2, TABLETA MOSTRADOR)</span><input name="ter_pc" maxlength="40" autocomplete="off" data-kb-sistema value="<?= h($pcV) ?>"<?= $esp ? ' readonly' : ' required autofocus' ?>></label>
<?php if ($esp): ?><span style="font-size:18px;font-weight:700;color:#3557d6;padding:8px 4px;white-space:nowrap">⏳ Esperando permiso, un momento…</span>
<?php else: ?><button name="pas" value="demanar">Pedir el alta</button><?php endif; ?></div>
<?php // 3.09 (l'usuari): on entrarà aquest aparell (la Botiga sempre; Oficina i Obrador, si es marquen)
$usV = $esp ? explode(',', (string)($gSol['usos'] ?? 'TPV')) : (array)($_POST['usos'] ?? []); ?>
<p style="margin:10px 0 4px;font-weight:700">Este aparato entrará en:</p>
<div class="lrow" style="gap:22px;align-items:center;font-size:18px">
 <label style="flex-direction:row;align-items:center;gap:8px"><input type="checkbox" checked disabled style="width:24px;height:24px"> Tienda (caja)</label>
 <label style="flex-direction:row;align-items:center;gap:8px"><input type="checkbox" name="usos[]" value="OFI" style="width:24px;height:24px"<?= in_array('OFI', $usV, true) ? ' checked' : '' ?><?= $esp ? ' disabled' : '' ?>> Oficina</label>
 <label style="flex-direction:row;align-items:center;gap:8px"><input type="checkbox" name="usos[]" value="OBR" style="width:24px;height:24px"<?= in_array('OBR', $usV, true) ? ' checked' : '' ?><?= $esp ? ' disabled' : '' ?>> Obrador</label>
</div>
<p class="mut" style="font-size:13px"><?= $esp ? 'Solicitud enviada a la Oficina el ' . h(date('d/m/Y H:i', strtotime((string)$gSol['data']))) . '. Cuando la autoricen, aquí se pedirá tu código y contraseña. · <a href="entrar.php?e=' . h(rawurlencode($slug)) . '&amp;tornar=1">Volver a empezar</a>'
    : 'La solicitud va a la Oficina. Cuando la autoricen, aquí se pedirá tu código y contraseña.' ?></p>
<?php endif; ?>
<div id="clauBox" hidden style="position:absolute;top:44px;left:10px;right:10px;z-index:5;background:#fff;border:2px solid #8a5a1f;border-radius:8px;padding:6px 12px;box-shadow:0 4px 14px rgba(0,0,0,.2)">
<?php // 25/11/2026 (l'usuari: «no surt cap avís»): l'avís quedava tapat pel recuadre; ara surt dins del recuadre
if ($gErr && ($_POST['pas'] ?? '') === 'clau') echo '<p class="aviso" role="alert" style="margin:4px 0 6px;font-size:18px">⚠️ ' . h($gErr) . '</p>'; ?>
<div class="lrow"><label>🔑 Llave maestra (autoriza este aparato)<input type="text" class="pwd" name="clau" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore inputmode="text" data-kb-sistema></label>
<button type="button" class="sec" id="clauVeure" title="Ver lo que se ha escrito" style="padding:6px 10px">👁</button><button name="pas" value="clau" formnovalidate>Aceptar</button></div></div>
<script>/* 25/11/2026: per comprovar què s'ha escrit (Bloq Num, Bloq Maj, teclat): l'ull ensenya la llave mentre està premut */
(function () { var v = document.getElementById('clauVeure'), i = document.querySelector('input[name=clau]'); if (!v || !i) return;
  var mostra = function (s) { i.classList.toggle('pwd', !s); i.style.webkitTextSecurity = s ? 'none' : ''; };
  v.addEventListener('pointerdown', function (e) { e.preventDefault(); mostra(true); }); ['pointerup', 'pointerleave', 'pointercancel'].forEach(function (ev) { v.addEventListener(ev, function () { mostra(false); }); }); })();</script><?php // 25/11/2026: formnovalidate: amb el nom buit el navegador no deixava enviar (ara el nom es posa sol) ?>
<script>document.getElementById('bClau').addEventListener('click', function () { var b = document.getElementById('clauBox'); b.hidden = !b.hidden; if (!b.hidden) b.querySelector('input').focus(); });
document.querySelector('input[name=clau]').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); document.querySelector('button[name=pas][value=clau]').click(); } });   // Enter a la clau = Aceptar
<?= ($_POST['pas'] ?? '') === 'clau' ? "document.getElementById('clauBox').hidden = false;" : '' ?></script>
<p class="mut" style="text-align:center;font-size:13px;margin:12px 0 0"><a href="entrar.php?e=<?= h(rawurlencode($slug)) ?>&amp;visor=1">🖥 Visor</a> · Versión <?= h(VERSION) ?></p></form>
<?php if ($gate === 'botiga'): ?>
<div class="pin-k ent-pin" id="entPin"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="del" class="sec">⌫ Borrar</button><button type="button" data-k="0">0</button><button type="button" data-k="ok" class="okk">Aceptar ⏎</button><button type="button" data-k="salir" class="sec ksortir">🚪 Salir</button></div>
<script>
(function () {   // teclat numèric per al codi de botiga (tauletes)
  const c0 = document.querySelector('input[name=botiga_cod]'), box = document.getElementById('clauBox');
  document.getElementById('entPin').addEventListener('pointerdown', e => {
    const b = e.target.closest('button'); if (!b || !c0) return; e.preventDefault(); const k = b.dataset.k;
    if (k === 'salir') { window.tpvSortir(); return; }
    const clau = box && !box.hidden, c = clau ? box.querySelector('input') : c0;   // 25/11/2026: amb la casella de la clau oberta, hi escriu el teclat
    if (k === 'del') c.value = c.value.slice(0, -1);
    else if (k === 'ok') { if (c.value !== '') { const s = clau ? box.querySelector('button[name=pas]') : c.form.querySelector('button[name=pas]'); c.form.requestSubmit ? c.form.requestSubmit(s) : s.click(); } }
    else c.value += k;
    c.focus({preventScroll: true});
  });
})();
</script>
<?php endif; ?>
<?php else: ?>
<?php if ($echar): // 25/11/2026 (l'usuari): l'usuari ja és dins en un altre lloc → tancar aquella sessió i entrar ara mateix
    $nomApp = ['TPV' => 'Caja', 'OFI' => 'Oficina', 'OBR' => 'Obrador']; $pa = $_SESSION['echar_pend']['acc'] ?? []; ?>
<?php // 25/11/2026 (l'usuari): el aviso sale EN MEDIO de la pantalla, por encima de todo (antes quedaba escondido arriba) ?>
<div style="position:fixed;inset:0;z-index:1000;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.5);padding:12px;overflow:auto">
<form method="post" action="entrar.php?e=<?= h(rawurlencode($slug)) ?>" class="card" style="width:min(820px,96vw);border:3px solid #b3261e;margin:auto;box-shadow:0 10px 40px rgba(0,0,0,.4)">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="e" value="<?= h($slug) ?>"><input type="hidden" name="echar" value="1">
<h2 style="margin:0 0 6px;color:#b3261e">⚠️ <?= h((string)($pa['usuario']['nombre'] ?? 'Este usuario')) ?> ya está dentro de la caja</h2>
<ul style="margin:0 0 8px;padding-left:20px;font-size:16px"><?php foreach ($echar as $d) echo '<li><b>' . h($nomApp[$d['app']] ?? $d['app']) . '</b>'
    . ($d['tienda'] ? ' · tienda ' . (int)$d['tienda'] : '') . ($d['terminal'] ? ' · terminal ' . (int)$d['terminal'] : '') . ($d['aparell'] ? ' · ' . h($d['aparell']) : '')
    . ' · desde ' . h(date('d/m H:i', strtotime((string)$d['entrada']))) . ' <span class="mut">(último movimiento ' . h(date('H:i', strtotime((string)$d['ult']))) . ')</span></li>'; ?></ul>
<?php // 3.56 (30/11/2026, l'usuari: «el usuario activo estaba en rojo, al clicarlo: ¿estás dentro? sí o no; si dice sí entras como ahora y si no buscas otro trabajador») ?>
<p style="margin:0 0 10px;font-size:22px;font-weight:800;color:#000">¿Eres tú, <?= h((string)($pa['usuario']['nombre'] ?? '')) ?>?</p>
<div class="lrow" style="gap:12px"><button type="submit" autofocus style="font-size:20px;font-weight:800;padding:12px 22px;background:#c8efc9;color:#000;border:2px solid #2e9d3a">✔ Sí, soy yo: entrar</button>
 <a href="entrar.php?e=<?= h(rawurlencode($slug)) ?>" style="font-size:20px;font-weight:800;padding:12px 22px;background:#fde7e5;color:#000;border:2px solid #b3261e;border-radius:6px;text-decoration:none">✖ No: buscar otro trabajador</a></div>
<p class="mut" style="margin:8px 0 0">Sí: se cierra la otra sesión y entras. No: vuelves a la entrada para poner el código de otro trabajador.</p>
<?php // 25/11/2026 (l'usuari): si se ha cerrado con la X, el programa no sabe que ha salido y la sesión queda abierta ?>
<p style="margin:12px 0 0;padding:8px 10px;background:#fff4cc;border:1px solid #e0b400;border-radius:4px;font-size:16px">⚠️ <b>No salgáis del programa con la X de la pantalla.</b> Así el programa no sabe que habéis salido y la sesión queda abierta. Salid siempre con el botón <b>SALIR</b>.</p></form></div>
<?php endif; ?>
<form method="post" action="entrar.php?e=<?= h(rawurlencode($slug)) ?>" class="card"<?= $entTie ? ' style="position:relative"' : '' ?>><h1 style="margin:0 0 4px;font-size:22px"><?= h($emp['nombre']) ?><?php if (!empty($tFixa)): ?> · <?= (int)$tFixa['codigo'] . ' ' . h($tFixa['nombre']) ?><?php endif; ?><?php /* TPV 4.01 (l'usuari): el domini a l'entrada */ ?> <small style="font-weight:400;color:#555">· <?= h(preg_replace('/^www\./', '', strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''))))) ?><?php
  // Caixa 4.08 (l'usuari: «a l'entrada, al costat de l'empresa, ha de sortir el terminal»): el terminal de l'Oficina d'aquest aparell
  $tEnt = null; try { $Bx = base_empresa(); if ($Bx !== '' && function_exists('disp_token')) $tEnt = q1("SELECT em_ter, em_des FROM `$Bx`.terminal WHERE em_disp = ? ORDER BY em_ter LIMIT 1", [disp_token()]); } catch (Throwable $e) {}
  if ($tEnt) echo ' · <b style="color:#000">🖥 Terminal ' . (int)$tEnt['em_ter'] . ' ' . h(trim((string)$tEnt['em_des'])) . '</b>'; ?></small></h1>
<?php // 2.75 (l'usuari): zona INVISIBLE a dalt a l'esquerra; en tocar-la surt a dalt la casella de la llave maestra (va a la Contraseña: cal el codi d'un treballador) ?>
<button type="button" id="bMestra" class="zclau" aria-label="Llave maestra">🔑</button>
<div id="mestraBox" hidden style="margin:0 0 8px;border:2px solid #8a5a1f;border-radius:8px;padding:6px 12px;background:#fff">
 <div class="lrow" style="align-items:flex-end"><label style="margin:0">🔑 Llave maestra<input type="text" class="pwd" id="mestraIn" inputmode="text" data-kb-sistema autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore></label>
 <button type="button" id="mestraOk">Aceptar</button></div>
 <small class="mut">Con el código de un trabajador, entra como él; sin código, entra como el responsable.</small></div>
<script>
(function () {
  var b = document.getElementById('bMestra'), x = document.getElementById('mestraBox'), i = document.getElementById('mestraIn');
  b.closest('form').style.position = 'relative';
  b.addEventListener('click', function () { x.hidden = !x.hidden; if (!x.hidden) i.focus(); });
  // 25/11/2026 (l'usuari): Aceptar a la casella de la llave: sense codi de treballador, la llave va al codi (entra el responsable)
  function accepta() { if (i.value === '') { i.focus(); return; } var f = b.closest('form'), c = f.querySelector('input[name=codigo]'), p = f.querySelector('input[name=clave]');
    if (c && c.value.trim() === '') c.value = i.value; if (p) p.value = i.value; var s = f.querySelector('button:not([type])'); f.requestSubmit ? f.requestSubmit(s || undefined) : f.submit(); }
  document.getElementById('mestraOk').addEventListener('click', accepta);
  i.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); accepta(); } });
  // la llave maestra es copia a la Contraseña (és el que valida el servidor)
  function copia() { var c = document.querySelector('input[name=clave]'); if (c && !x.hidden && i.value !== '') c.value = i.value; }
  i.addEventListener('input', copia); setInterval(copia, 250);   // també quan s'escriu amb el teclat numèric de la pantalla
})();
</script>
<?php if ($entTie): // 2.74 (l'usuari): per tornar enrere si ens hem equivocat de botiga ?>
<a href="entrar.php?e=<?= h(rawurlencode($slug)) ?>&amp;tornar=1" style="position:absolute;top:8px;right:8px;font-size:16px;font-weight:700;padding:6px 14px;border:2px solid #8a5a1f;border-radius:6px;color:#8a5a1f;background:#fff;text-decoration:none">← Atrás</a>
<?php endif; ?>
<?php if ($fija) echo '<p style="margin:-6px 0 6px"><b>' . h($fija['nombre']) . '</b> <span class="mut">(' . h($fija['db_nombre']) . ')</span></p>'; ?>
<?php if ($err) echo '<p class="aviso" role="alert">⚠️ ' . h($err) . '</p>'; if ($okDesb) echo '<p class="okmsg" role="status"><b>✔ ' . h($okDesb) . '</b></p>'; ?>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="e" value="<?= h($slug) ?>">
<?php // 2.49: TIENDA (entrar a la caixa, com sempre) o VISOR (aquest aparell fa de pantalla per al client: es tria el terminal i ja està) ?>
<input type="hidden" name="modo" id="modo" value="<?= (($_POST['modo'] ?? '') === 'visor' || isset($_GET['visor'])) && $visorOk ? 'visor' : 'tienda' ?>">
<div id="visAv" class="entvis" hidden><b>🖥 Visor de cliente:</b> esta pantalla mostrará al cliente lo que se vende en un terminal. <a href="#" id="visNo">Volver a la tienda</a>
  <span id="visUlt" hidden><br><a href="#" id="visUltA" class="entvisult"></a></span>
  <br><small>Para elegir el terminal, entra una vez con tu código y contraseña (no se queda abierta la caja).</small></div>
<?php $tTit = $tFixa ?: (count($tiendas) === 1 ? $tiendas[0] : null);   // 2.70: el nom de la botiga a sobre de les dependentes
if ($tTit && ($deps || $altresDeps)) echo '<p class="tit-tie" style="margin:2px 0 6px;font-size:24px;font-weight:700;color:#8a5a1f">🏪 ' . (int)$tTit['codigo'] . ' · ' . h($tTit['nombre']) . '</p>'; ?>
<?php $grid = $deps || $altresDeps; if ($grid): // 21/11/2026: dependentes a l'esquerra; a la dreta usuari (3 xifres) i a sota contrasenya (9); abaix a la dreta «Todas» ?>
<div class="entgrid"><div class="deps" role="group" aria-label="Dependentes">
  <?php foreach ($deps as $c => $n) echo '<button type="button" class="dep' . (isset($dinsCods[$c]) ? ' dins' : '') . '" data-c="' . h($c) . '" data-nom="' . h($n) . '"><span class="ic" aria-hidden="true">👤</span>' . h($n) . (isset($dinsCods[$c]) ? '<small>ya está dentro</small>' : '') . '</button>'; ?>
  <?php if (!$deps) echo '<p class="mut">Esta tienda no tiene dependientas en su ficha (Oficina › Botigues › Caixer/a).</p>'; ?>
</div><div class="entdreta">
<?php endif; ?>
<?php if (count($tiendas) === 1 && !$fija) echo '<p style="margin:4px 0;font-size:18px">Tienda: <b>' . (int)$tiendas[0]['codigo'] . ' ' . h($tiendas[0]['nombre']) . '</b> <span class="mut" style="font-size:13px">(la única activa de la empresa)</span></p>'; elseif (!$tiendas) echo '<p class="err">Esta empresa aún no tiene ninguna tienda activa.</p>'; ?>
<div class="lrow">
<label>Código de trabajador<input name="codigo" id="codigo" value="<?= h($_POST['codigo'] ?? '') ?>" inputmode="numeric" autocomplete="off" required<?= $reintento ? '' : ' autofocus' ?>><b id="nomusu" class="nomusu" aria-live="polite"></b></label>
<script>
// En escriure el codi: surt el nom del treballador (només en aparells autoritzats), 21/11/2026
(function () {
  var c = document.getElementById('codigo'), n = document.getElementById('nomusu'), t = null;
  function mira() { var v = c.value.trim(); if (!v) { n.textContent = ''; return; }
    fetch('entrar.php?e=<?= h(rawurlencode($slug)) ?>&nomusu=' + encodeURIComponent(v), { credentials: 'same-origin' }).then(function (r) { return r.json(); })
      .then(function (d) { if (c.value.trim() === v) n.textContent = d.n || ''; }).catch(function () {}); }
  c.addEventListener('input', function () { clearTimeout(t); t = setTimeout(mira, 250); });
  c.addEventListener('change', mira);
  setInterval(function () { if (c.value.trim() !== (c.dataset.vist || '')) { c.dataset.vist = c.value.trim(); mira(); } }, 400);   // també quan s'escriu amb el teclat de la pantalla
})();
</script>
<?php if (count($tiendas) === 1): ?>
<input type="hidden" name="tienda" value="<?= (int)$tiendas[0]['id'] ?>">
<?php elseif ($tFixa): ?>
<input type="hidden" name="tienda" value="<?= (int)$tFixa['id'] ?>">
<?php elseif ($tiendas): ?>
<label>Tienda<select name="tienda" required><?php foreach ($tiendas as $t) echo '<option value="' . (int)$t['id'] . '"' . ((int)$t['id'] === $tSel ? ' selected' : '') . '>' . h($t['nombre']) . ' (' . (int)$t['codigo'] . ')</option>'; ?></select></label>
<?php endif; ?>
<label>Contraseña<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="clave" value=""<?= $reintento ? ' autofocus' : '' ?>></label>
<button>Entrar</button>
</div>
<?php // 4.21 (l'usuari: que cadascú es faci la seva contrasenya): amb el mòbil, sense tocar la caixa ?>
<p class="mut" style="font-size:14px;margin:4px 0">🔑 ¿No tienes contraseña o no la recuerdas? Con tu móvil: <b style="color:#000"><?= h((string)preg_replace('/[^a-z0-9.:-]/', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? '')))) ?>/contrasenya<?= h(empw_w()) ?></b></p>
<?php if (!$deps && $depsMotiu !== '') echo '<p class="mut" style="font-size:12px;margin:4px 0">Dependientas: ' . h($depsMotiu) . '</p>'; ?>
<?php if ($grid): ?>
<?php $totesDeps = $deps + $altresDeps; asort($totesDeps, SORT_NATURAL | SORT_FLAG_CASE); ?>
<div class="depsfoot"><button type="button" id="btotes" class="sec">🔍 Buscar</button></div>
</div></div>
<?php // 2.78 (l'usuari): en lloc de «Todas», la LUPA com la de clients: codi o nom, teclat numèric (🔍 = teclat sencer per al nom), ENTER → contrasenya ?>
<div class="totespop" id="totespop" hidden><div class="tpbox"><div class="tptit"><b>Buscar trabajador</b><button type="button" id="tptanca" class="sec">✕ Cerrar</button></div>
  <?php // 3.42: era un <form> dins del formulari de l'entrada (el navegador el treia i la lupa no funcionava): ara un <div> i Intro amb el teclat ?>
  <div id="tpF" style="display:flex;gap:8px;padding:10px 14px 0"><input id="tpQ" placeholder="Código o nombre del trabajador" autocomplete="off" inputmode="none" spellcheck="false" style="flex:1;font-size:24px;padding:6px 10px">
    <button type="button" id="tpLupa" title="Buscar por el nombre (teclado entero)" style="font-size:26px;padding:2px 16px">🔍</button></div>
  <div id="tpMig" style="display:flex;gap:12px;padding:8px 14px;align-items:flex-start;min-height:0">
    <div class="tplist" id="tpList" style="flex:1;max-height:46vh;overflow:auto"><?php foreach ($totesDeps as $c => $n) echo '<button type="button" class="dep' . (isset($dinsCods[$c]) ? ' dins' : '') . '" hidden data-c="' . h($c) . '" data-nom="' . h($n) . '" data-n="' . h(mb_strtolower($n)) . '"><span class="ic" aria-hidden="true">👤</span>' . h($n) . ' <small class="mut">#' . h($c) . (isset($deps[$c]) ? '' : ' · otra tienda') . '</small></button>'; ?>
      <p class="mut" id="tpAj">Escribe el código y pulsa ENTER, o toca 🔍 para buscar por el nombre.</p></div>
    <div class="pin-k" id="tpNum" style="width:240px;flex:none"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="bs" class="sec">⌫</button><button type="button" data-k="0">0</button><button type="button" data-k="ok" class="okk">ENTER</button></div></div>
  <div id="tpTec" style="display:none;padding:0 10px 10px"><div class="tq ent-tq" data-teclado style="width:100%"></div></div>
</div></div>
<script src="assets/teclado.js?v=<?= h(rawurlencode(VERSION)) ?>"></script>
<script>
// Tocar una dependenta (aquí o a «Todas»): el seu codi queda posat i es demana la contrasenya
(function () {
  var pop = document.getElementById('totespop');
  // el teclat numèric va a la dreta, a sota de Todas / Entrar (esbós de l'usuari)
  document.addEventListener('DOMContentLoaded', function () { var k = document.getElementById('entPin'), d = document.querySelector('.entdreta'); if (k && d) d.appendChild(k); });
  function tria(c) { var i = document.getElementById('codigo'), p = document.querySelector('input[name=clave]'); if (!i) return; i.value = c; i.dispatchEvent(new Event('input', { bubbles: true }));
    document.querySelectorAll('.dep').forEach(function (b) { b.classList.toggle('on', b.dataset.c === c); }); if (pop) pop.hidden = true; if (p) { p.value = ''; p.focus(); } }
  // 3.57 (l'usuari): dependenta en vermell (ja és dins) → «¿Eliminar la sesión anterior para poder entrar?» Sí → es demana la contrasenya i,
  // en entrar, es tanca l'altra sessió; No → es pot triar una altra dependenta. Avís dins la pàgina (sense confirm(), pel mode quiosc).
  var fE = document.getElementById('codigo') ? document.getElementById('codigo').form : null, eA = null;
  if (fE) { eA = document.createElement('input'); eA.type = 'hidden'; eA.name = 'echar_ant'; eA.value = ''; fE.appendChild(eA); }
  var caixa = document.createElement('div');
  caixa.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:200';
  caixa.innerHTML = '<div style="background:#fff;border:3px solid #b3261e;border-radius:10px;padding:18px 24px;max-width:520px;text-align:center;color:#000">'
    + '<p style="font-size:22px;font-weight:800;margin:0 0 6px" id="dinsNom"></p><p style="font-size:19px;margin:0 0 16px">¿Eliminar la sesión anterior para poder entrar?</p>'
    + '<div style="display:flex;gap:12px;justify-content:center"><button type="button" id="dinsSi" style="font-size:20px;font-weight:800;padding:12px 24px;background:#c8efc9;color:#000;border:2px solid #2e9d3a;border-radius:6px">✔ Sí</button>'
    + '<button type="button" id="dinsNo" style="font-size:20px;font-weight:800;padding:12px 24px;background:#fde7e5;color:#000;border:2px solid #b3261e;border-radius:6px">✖ No</button></div></div>';
  document.body.appendChild(caixa);
  var pendC = null;
  document.getElementById('dinsSi').addEventListener('click', function () { caixa.style.display = 'none'; if (eA) eA.value = '1'; if (pendC) tria(pendC); });
  document.getElementById('dinsNo').addEventListener('click', function () { caixa.style.display = 'none'; pendC = null; });
  document.querySelectorAll('.dep').forEach(function (b) { b.addEventListener('click', function () {
    if (eA) eA.value = '';
    if (b.classList.contains('dins')) { pendC = b.dataset.c; document.getElementById('dinsNom').textContent = '⚠️ ' + (b.dataset.nom || '') + ' ya está dentro de la caja'; caixa.style.display = 'flex'; return; }
    tria(b.dataset.c); }); });
  // 2.78: lupa de treballadors (codi o nom; ENTER tria el del codi exacte o l'únic que surt)
  var q = document.getElementById('tpQ'), aj = document.getElementById('tpAj');
  var sa = function (s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
  function filtra() { var v = sa(q.value.trim()), n = 0;
    document.querySelectorAll('#tpList .dep').forEach(function (b) { var ok = v === '' ? pop.classList.contains('tec') : (b.dataset.c === v || b.dataset.c.indexOf(v) === 0 || sa(b.dataset.n).indexOf(v) >= 0); b.hidden = !ok; if (ok) n++; });
    aj.hidden = n > 0; aj.textContent = v === '' ? 'Escribe el código y pulsa ENTER, o toca 🔍 para buscar por el nombre.' : 'Sin resultados'; }
  function enter() { var v = q.value.trim(), l = [].slice.call(document.querySelectorAll('#tpList .dep:not([hidden])'));
    var b = l.filter(function (x) { return x.dataset.c === v; })[0] || (l.length === 1 ? l[0] : null); if (b) tria(b.dataset.c); }
  function modo(tec) { pop.classList.toggle('tec', tec); document.getElementById('tpTec').style.display = tec ? '' : 'none'; document.getElementById('tpNum').style.display = tec ? 'none' : '';
    document.getElementById('tpLupa').classList.toggle('on', tec); q.placeholder = 'Código o nombre del trabajador'; filtra(); q.focus({preventScroll: true}); q.dispatchEvent(new Event('focusin', { bubbles: true })); }
  q.addEventListener('input', filtra);
  q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); enter(); } });   // Intro: no envia l'entrada
  document.getElementById('tpNum').addEventListener('pointerdown', function (e) { var b = e.target.closest('[data-k]'); if (!b) return; e.preventDefault(); var k = b.dataset.k;
    if (k === 'ok') { enter(); return; } q.value = k === 'bs' ? q.value.slice(0, -1) : q.value + k; filtra(); q.focus({preventScroll: true}); });
  document.getElementById('tpLupa').addEventListener('click', function () { modo(document.getElementById('tpTec').style.display === 'none'); });
  // 3.74 (l'usuari: «si te pones en el código no sale el teclado para buscar»): tocar la casella obre el teclat sencer
  q.addEventListener('pointerdown', function () { if (document.getElementById('tpTec').style.display === 'none') setTimeout(function () { modo(true); }, 0); });
  document.getElementById('btotes').addEventListener('click', function () { pop.hidden = false; q.value = ''; modo(true); });   // 5.96: el teclat sencer (porta els números) de seguida, fix a baix
  document.getElementById('tptanca').addEventListener('click', function () { pop.hidden = true; });
  pop.addEventListener('click', function (e) { if (e.target === pop) pop.hidden = true; });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) pop.hidden = true; });
})();
</script>
<?php endif; ?>
<p class="mut" style="text-align:center;font-size:13px;margin:12px 0 0"><?php if ($entTie): ?><a href="entrar.php?e=<?= h(rawurlencode($slug)) ?>&amp;tornar=1">← Atrás</a> · <a href="entrar.php?e=<?= h(rawurlencode($slug)) ?>&amp;tornar=1">Cambiar tienda</a> ·<?php elseif (!empty($tFixa) && count($tiendas) > 1): ?><a href="#" data-adm="botiga">Cambiar tienda</a> · <?php endif; ?><a href="#" data-adm="otra">Otra empresa</a> · <?= $visorOk ? '<a href="#" id="visLink">🖥 Visor</a>' : '<span title="Solo con alguna caja abierta en esta tienda">🖥 Visor (ninguna caja abierta)</span>' ?> · <a href="#" id="oblidarLink" title="Quita la marca de este aparato: la próxima vez tendrá que pedir permiso para entrar">Olvidar este aparato</a> · Versión <?= h(VERSION) ?></p></form>
<form method="post" action="entrar.php?e=<?= h(rawurlencode($slug)) ?>" id="oblidarF" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="e" value="<?= h($slug) ?>"><input type="hidden" name="oblidar" value="1"></form>
<script>document.getElementById('oblidarLink').addEventListener('click', function (e) { e.preventDefault();
  f360Pregunta('¿Olvidar este aparato?\n\nSe quita la marca de este terminal. Para volver a entrar tendrá que pedir permiso a la Oficina o usar la llave maestra.').then(function (si) { if (si) document.getElementById('oblidarF').submit(); }); });</script>
<?php // 2.58: «Cambiar tienda» / «Otra empresa» → codi i contrasenya d'un ADMINISTRADOR (responsable de l'empresa) o la llave maestra ?>
<form method="post" action="entrar.php?e=<?= h(rawurlencode($slug)) ?>" class="card admbox" id="admBox"<?= isset($_POST['adm']) ? '' : ' hidden' ?> style="width:min(820px,96vw);border:2px solid #b3261e">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="e" value="<?= h($slug) ?>"><input type="hidden" name="adm" id="admT" value="<?= h((string)($_POST['adm'] ?? 'otra')) ?>">
<?php // 3.26 (l'usuari: «canviar d'empresa em demana usuari i contrasenya; hauria de ser només la contrasenya mestra») ?>
<p style="margin:0 0 4px"><b>🔒 Llave maestra</b> · <span id="admTit"><?= ($_POST['adm'] ?? '') === 'botiga' ? 'Cambiar tienda' : 'Otra empresa' ?></span></p>
<div class="lrow"><label>Llave maestra<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="adm_clave"></label>
<button>Aceptar</button> <button type="button" class="sec" id="admNo">Cancelar</button></div></form>
<script>
(function () {
  var b = document.getElementById('admBox'); if (!b) return;
  document.querySelectorAll('[data-adm]').forEach(function (a) { a.addEventListener('click', function (e) {
    e.preventDefault(); document.getElementById('admT').value = a.dataset.adm; document.getElementById('admTit').textContent = a.textContent;
    b.hidden = false; b.scrollIntoView({block: 'nearest'}); var c = b.querySelector('[name=adm_clave]'); c.value = ''; c.focus();
  }); });
  document.getElementById('admNo').addEventListener('click', function () { b.hidden = true; });
})();
</script>
<script>
// 2.49: Tienda / Visor. En mode Visor el botó d'entrar porta a triar el terminal; si aquest aparell ja feia de visor, enllaç directe al darrer.
(function () {
  var m = document.getElementById('modo'); if (!m) return;
  var av = document.getElementById('visAv'), bt = document.querySelector('form.card button:not([type])');
  function pon(v) {
    m.value = v; av.hidden = v !== 'visor'; if (bt) bt.textContent = v === 'visor' ? 'Elegir terminal ›' : 'Entrar';
    var l = document.getElementById('visLink'); if (l) l.style.fontWeight = v === 'visor' ? '700' : '';
  }
  var vl = document.getElementById('visLink'); if (vl) vl.addEventListener('click', function (e) { e.preventDefault(); pon('visor'); });
  document.getElementById('visNo').addEventListener('click', function (e) { e.preventDefault(); pon('tienda'); });
  try {
    var u = JSON.parse(localStorage.getItem('tpv_visor_ult') || 'null');
    if (u && /^visor\.php\?k=[0-9a-f]{24}/.test(u.u)) { var a = document.getElementById('visUltA'); a.href = u.u; a.textContent = '▶ Abrir el último visor: ' + (u.n || 'terminal'); document.getElementById('visUlt').hidden = false;
      // 3.85 (l'usuari: «no se me abre el visor tienda, me dice terminal apagado»): si la caixa d'aquell visor no està oberta, es diu aquí
      // i no s'hi entra: cal triar el terminal que ven ara (entrant amb el codi)
      fetch(u.u.replace(/&.*$/, '') + '&j=1', {cache: 'no-store'}).then(function (r) { return r.json(); }).then(function (s) {
        if (s && (s.tancat || typeof s._edat !== 'number' || s._edat > 180)) {
          a.removeAttribute('href'); a.style.color = '#999'; a.style.textDecoration = 'line-through';
          var act = <?= json_encode($visorAct, JSON_UNESCAPED_UNICODE) ?>, h = '<br><b style="color:#b71c1c">Ese terminal tiene la caja cerrada.</b>';
          if (act.length) act.forEach(function (x) { h += '<br><a class="entvisult" href="' + x.u + '" data-n="' + x.n.replace(/"/g, '') + '">▶ Abrir el visor: ' + x.n.replace(/</g, '') + ' 🟢</a>'; });
          else h += '<br><b style="color:#b71c1c">Entra con tu código para elegir el terminal que está vendiendo.</b>';
          a.insertAdjacentHTML('afterend', h);
          a.parentNode.querySelectorAll('a[data-n]').forEach(function (b) { b.addEventListener('click', function () { try { localStorage.setItem('tpv_visor_ult', JSON.stringify({u: b.getAttribute('href'), n: b.dataset.n})); } catch (e) {} }); });
        }
      }).catch(function () {});
    }
  } catch (e) {}
  pon(m.value);
})();
</script>
<?php if (freno_bloqueado('login')): ?>
<form method="post" action="entrar.php?e=<?= h(rawurlencode($slug)) ?>" class="card" style="margin-top:12px"><h2 style="margin:0 0 6px">🔒 Entrada bloqueada</h2>
<p>Ha habido demasiados intentos fallidos. Se desbloquea sola 15 minutos después del último fallo, o ahora con la llave maestra:</p>
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="e" value="<?= h($slug) ?>"><input type="hidden" name="desbloquear" value="1">
<div class="lrow"><label>Llave maestra<input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="maestra" inputmode="numeric" required autofocus></label>
<button>🔓 Desbloquear</button></div></form>
<?php endif; ?>
<div class="pin-k ent-pin" id="entPin"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="del" class="sec">⌫ Borrar</button><button type="button" data-k="0">0</button><button type="button" data-k="ok" class="okk">Aceptar ⏎</button><button type="button" data-k="salir" class="sec ksortir">🚪 Salir</button></div>
<script>
// Teclado numérico del trabajador: escribe en la última casilla tocada (código, contraseña o llave maestra).
// Aceptar pasa a la casilla siguiente; en la última, entra.
(function () {
  const sel = '#mestraIn,input[name=codigo],input[name=clave],input[name=maestra],input[name=adm_codigo],input[name=adm_clave]';
  let campo = document.querySelector('input[autofocus]') || document.querySelector(sel);   // (no el botó de l'avís de sessió oberta)
  document.addEventListener('focusin', e => { if (e.target.matches(sel)) campo = e.target; });
  document.getElementById('entPin').addEventListener('pointerdown', e => {
    const b = e.target.closest('button'); if (!b || !campo) return; e.preventDefault();
    const k = b.dataset.k;
    if (k === 'salir') { window.tpvSortir(); return; }
    if (k === 'del') campo.value = campo.value.slice(0, -1);
    else if (k === 'ok') {
      const l = [...campo.form.querySelectorAll(sel)], i = l.indexOf(campo);
      if (campo.value === '') { campo.focus(); return; }
      if (i >= 0 && i < l.length - 1) { campo = l[i + 1]; campo.focus(); return; }
      campo.form.requestSubmit ? campo.form.requestSubmit() : campo.form.submit(); return;
    } else campo.value += k;
    campo.focus({preventScroll: true});
  });
})();
</script>
<?php endif; ?>
<script src="assets/pwd.js"></script><script src="assets/android.js?v=1.71"></script><script>(function () { const a = document.querySelector('[name="maestra"]') || document.querySelector("[autofocus]"); if (a) a.focus(); })();</script>
<?php // 4.12 (l'usuari: «Tancar la sessió no funciona»): la caixa que la Oficina ha tret ho diu aquí (caja.php fora401 → sessionStorage) ?>
<script>(function () { let m = null; try { m = sessionStorage.getItem('tpv_fora'); sessionStorage.removeItem('tpv_fora'); } catch (e) {} if (!m) return;
  const d = document.createElement('div'); d.setAttribute('role', 'alert'); d.style.cssText = 'position:fixed;left:50%;top:8px;transform:translateX(-50%);z-index:9999;background:#fff3cd;color:#000;border:2px solid #c98a00;border-radius:10px;padding:12px 18px;font:700 18px system-ui,sans-serif;box-shadow:0 4px 16px #0004;max-width:92vw;text-align:center';
  d.textContent = '🔒 ' + m; d.onclick = () => d.remove(); document.body.appendChild(d); setTimeout(() => d.remove(), 30000); })();</script></body></html>
