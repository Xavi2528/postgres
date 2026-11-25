<?php
// Núcleo del ERP (Oficina): configuración, seguridad, sesión, base de datos y la ventana principal (menús, iconos, estado).
declare(strict_types=1);
mb_internal_encoding('UTF-8');
const ERP_VERSION = '2.52 · 25/11/2026';   // 2.52: Plantilles: llista de plantilles fetes en entrar i Llistat Plantilles (llistplan.php). 2.51: Plantilles: Intro a l'últim dia (o fletxa avall) obre una línia nova. 2.50: Plantilles: després d'esborrar, es queda al client amb una línia nova per fer la plantilla nova. 2.49: Plantilles: marcar «Plantilla» + X esborra la plantilla sencera amb la contrasenya. 2.48: Plantilles: la ✓ deixa la pantalla en blanc per a una altra plantilla. 2.47: en clicar un camp de número, queda seleccionat sencer (com amb Intro). 2.46: Plantilles: desmarcar «Plantilla» esborra la plantilla sencera (amb pregunta). 2.45: Gràfic s'adapta a la pantalla, sense barres: botons Gràfic / Taula. 2.44: Gràfic: caselles Tots + una per any (com les Sèries). 2.43: en entrar, botó gran «Pantalla completa» al mig (abans es posava al primer toc d'una icona). 2.42: Gràfic de Clients i Proveïdors: també es pot triar un any (els 12 mesos). 2.41: l'avís de sessió oberta surt al mig de la pantalla. 2.40: pestanya Gràfic de Clients i Proveïdors per anys: Últims 4 anys / Tots, amb taula. 2.39: Clients/Articles: una línia antiga d'Etiqueta Repartiment o Compost TPV amb un article que no existeix ja no impedeix desar. 2.38: avís de no sortir amb la X a la pantalla de sessió oberta. 2.37: la mateixa norma a l'Obrador (compra, albarà venda, fabricació): ACCEPTAR = Desar/No desar i document nou; SORTIR = Desar/Sortir sense desar i menú. 2.36: norma general de la ✓ verda (Desar): pregunta Desar / No desar i deixa la pantalla en blanc per a una entrada nova. 2.35: formats d'impressió (.QR2) a la base de dades (formats_qr2), amb els de FACWIN inclosos i la mida del paper a Formats d'impressió. 2.34: norma general: en sortir d'una fitxa pregunta sempre Desar / Sortir sense desar; subcomptes amb «+». 2.33: Comptabilitat: Llistat General Factures, Informes Anuals (Tresoreria, Explotació), Apunts Predefinits, Utilitats d'Apunts. 2.32: APPCC (Obrador, Oficina: configuració, catàleg i llistat); en sortir de l'Oficina es pregunta qui surt. 2.31: Llistat Fabricació; Iniciar Stock / Inventari (estoc = inventari + entrades − sortides).2.30: Empresa > Tipus d'IVA (pantalla nova, com FACWIN).2.29: Empresa > Sèries (pantalla nova, com FACWIN).2.28: llistats - tothom tria les sèries (vendes i compres); la B només la veu qui té el permís.2.27: sèries als llistats de compra, com a vendes: només amb el permís privat.2.26: llistats de COMPRA (comandes, albarans, factures rebudes) sempre amb les sèries (també la F); Llistat Factures Rebudes.2.25: una o vàries sèries a TOTS els llistats (comandes, albarans, factures, costos, producció, repartiment, resum, setmana...).2.24: llistats d'albarans (compra, venda, factures, comandes) - una o vàries sèries.2.23: Buscar Lot - també els lots de FABRICACIÓ de l'obrador (amb el treballador).2.22: PRODUCCIÓ demana el treballador, crea l'albarà de matèries de cada fabricació del dia i en fa la llista (imprimible).2.21: albarans de compra/magatzem - la lupa i la llista de l'obrador només ensenyen la sèrie de la pantalla (F = només F).2.20: Fabricació - cada obrador només veu (i toca) les seves fabricacions i la seva producció; PESADA per línia (qui i minut, en una o dues vegades), no es fabrica fins que tot és verd. 2.19: Fabricació - el detall sortia DOBLE (dues respostes sumades): només compta la darrera.2.18: Fabricació PECES - bloqueig de mig segon després de cada toc (pantalles tàctils que envien 2 clics).2.17: Fabricació - sense TORNAR (només ACCEPTAR); verd fins que s'ACABA, vermell acabada.2.16: Fabricació PECES - un toc = una línia (doble toc protegit); l'envàs de l'article ja no es pregunta.2.15: Fabricació - ACCEPTAR desa les peces (taronja); el botó ACABAR bloca del tot (vermella, només consulta).2.14: Fabricació - verd pendent, taronja en curs, vermell acabada (només els seus articles); sense la taula de matèries.2.13: Fabricació - ACABAR a la barra de baix; icones verdes (pendents) i vermelles (acabades, només amb TOTS).2.12: PRESÈNCIA de l'obrador (fitxar entrada/sortida amb la Clau); a Fabricació només els treballadors actius.2.11: Fabricació - cada línia demana el treballador (estadístiques) i porta el LOT F480.1.231126.21.41 (codi de barres).2.10: Fabricació - mai se sumen línies (cada una = codi de barres de traçabilitat); TANCAR l'albarà (blocat, només consulta).2.09: icones d'envàs amb el nom i la descripció de les línies (4 × 20 + 1 × 19 = 99 peces).2.08: Fabricació - el detall només mostra els productes fabricats (ni zeros ni la llista de la fórmula).2.07: Fabricació PECES - producte sense envasos: surten tots els de fabricació com a icones i el triat queda posat a l'article.2.06: Fabricació PECES - el producte sempre demana l'envàs; 🗑 a cada línia.2.05: envasos sense exemples grisos (semblaven xifres) i avís si falta la quantitat.2.04: envasos amb 2 blocs (files 1 × quantitat 1 + files 2 × quantitat 2).1.85: Display Encàrrecs · 1.86: fons clar, icones, colors · 1.87: PREPARAT (albarà a la botiga lligat a l'encàrrec), botigues pròpies no es facturen · 1.88: Fabricació de l'obrador (obfab.php) · 1.89: proveïdors d'obrador (sèrie F, sense factures, triats amb icones) i magatzem de cada proveïdor · 1.90: l'obrador (casella Obrador + sèrie F) es tria en entrar, abans del treballador, amb el seu magatzem · 1.91: Fabricació NOU = grup → fórmula → quantitat; preparar com un tiquet (verd = pesada) i canvi de matèria · 1.92: Fitxa Magatzems i Magatzem (matèries en ús, com FACWIN Alm2) · 1.93: Compres des de la caixa (pont.php) · 1.94: la Fabricació no és a la caixa · 1.95: Fabricació, llista amb icones (com els encàrrecs) i productes al costat · 1.96: Utilitats > Configuració Pantalles · 1.97: ENVASOS (fitxa, pestanya de l'article, ACABAR per envasos, estoc en envasos) · 1.98: Fabricació també des de la caixa de la botiga · 1.99: Envasos per files o per quantitat; en desar, fitxa en blanc · 2.00: Fabricació, PECES en una pantalla com el tiquet (imprimir codi) · 2.01: línies buides; producte → envàs → quants (o número abans = peces) · 2.02: cada toc del producte = un envàs (ja sap les peces); número + producte = peces · 2.03: envasos de fabricació / magatzem

// ---- Configuración: la del ERP, y lo que falte, de la instalación del TPV ----
$ERP = require __DIR__ . '/../config.php';
if (is_file(__DIR__ . '/../config.local.php')) $ERP = array_replace($ERP, (array)require __DIR__ . '/../config.local.php');
$TPVCFG = is_file(__DIR__ . '/../../tpvweb/config.local.php') ? (array)require __DIR__ . '/../../tpvweb/config.local.php' : [];
foreach (['host' => 'localhost', 'port' => 3306, 'user' => 'root', 'password' => ''] as $k => $def) $ERP[$k] ??= $TPVCFG[$k] ?? $def;
$ERP['clave'] ??= $TPVCFG['admin_password'] ?? '';
$ERP['clave_maestra'] ??= $TPVCFG['clave_maestra'] ?? '';                 // llave maestra: la misma del TPV (abre todo)
$ERP['real'] ??= $TPVCFG['real'] ?? false;                                 // web REAL (cangirabent.es): 'real' => true a config.local.php
/** Web real (21/11/2026, demanat per l'usuari: «aquí només la real, res de proves»): no hi ha PROVES/REAL a les botigues
 *  (totes venen amb la web) ni pantalles de proves. Es posa amb 'real' => true a tpvweb/config.local.php (o erpweb/config.local.php). */
function web_real(): bool { return !empty(cfg('real')); }
date_default_timezone_set((string)($ERP['timezone'] ?? 'Europe/Madrid'));
function cfg(string $k) { global $ERP; return $ERP[$k] ?? null; }

// ---- Seguridad ----
ini_set('display_errors', '0'); ini_set('log_errors', '1');
$HTTPS = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
if (PHP_SAPI !== 'cli') {
    header('X-Frame-Options: SAMEORIGIN'); header("Content-Security-Policy: frame-ancestors 'self'");
    header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('Cache-Control: no-store');
    if ($HTTPS) header('Strict-Transport-Security: max-age=15552000');
}
session_name('erpweb');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $HTTPS, 'path' => rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\') . '/']);
session_start();

set_exception_handler(function (Throwable $e) {
    error_log('erpweb: ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) http_response_code(500);
    echo 'Error intern. El detall queda al registre del servidor.';
});
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Freno a los intentos de adivinar la clave: 6 fallos desde la misma IP bloquean 15 minutos
// ($k = 'mestra': fre propi de la casella «Desbloquejar amb la llave mestra», a part del de l'entrada)
function _freno(string $k = 'login'): string { return sys_get_temp_dir() . '/erpweb_' . md5($k . '|' . ($_SERVER['REMOTE_ADDR'] ?? '')) . '.json'; }
function freno_bloqueado(string $k = 'login'): bool { $d = json_decode((string)@file_get_contents(_freno($k)), true) ?: []; return ($d['n'] ?? 0) >= 6 && time() - ($d['t'] ?? 0) < 900; }
function freno_fallo(string $k = 'login'): void { $d = json_decode((string)@file_get_contents(_freno($k)), true) ?: []; if (time() - ($d['t'] ?? 0) >= 900) $d = ['n' => 0]; $d['n'] = ($d['n'] ?? 0) + 1; $d['t'] = time(); @file_put_contents(_freno($k), json_encode($d), LOCK_EX); }
function freno_ok(string $k = 'login'): void { @unlink(_freno($k)); }

function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_check(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrf(), (string)$t)) { http_response_code(400); exit('Token no vàlid: torna a carregar la pàgina.'); }
}
function json_out($data, int $code = 200): void { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

// ---- Entrada ----
function clave_ok(string $in): bool {
    $c = (string)cfg('clave'); if ($c === '' || $in === '') return false;
    return str_starts_with($c, '$2y$') || str_starts_with($c, '$argon') ? password_verify($in, $c) : hash_equals($c, $in);
}
/** Llave maestra (la del TPV, clave_maestra): entra con cualquier usuario y sin límites. */
function es_maestra(string $in): bool {
    // 25/11/2026: també la de la caixa (tpvweb/config.local.php), si l'Oficina en té una altra: totes dues valen a tot arreu
    global $TPVCFG;
    $in = trim($in); if ($in === '') return false;
    foreach (array_unique(array_filter([(string)cfg('clave_maestra'), (string)($TPVCFG['clave_maestra'] ?? '')], 'strlen')) as $m)
        if (str_starts_with($m, '$2y$') || str_starts_with($m, '$argon') ? password_verify($in, $m) : hash_equals($m, $in)) return true;
    return false;
}
/**
 * Entrada d'un treballador (com FACWIN): codi o nom + la seva Clau (trabajo.g_cla), amb accés a Oficina i sense baixa.
 * Torna la fila del treballador o null.
 */
function treballador_ok(string $usuari, string $clau): ?array {
    $usuari = trim($usuari); if ($usuari === '' || $clau === '') return null;
    treb_taula();
    try {
        $t = ctype_digit($usuari) ? q1('SELECT * FROM trabajo WHERE g_cod = ?', [(int)$usuari]) : q1('SELECT * FROM trabajo WHERE UPPER(TRIM(g_des)) = UPPER(?) ORDER BY g_cod LIMIT 1', [$usuari]);
    } catch (Throwable $e) { error_log('erpweb login: ' . $e->getMessage()); return null; }
    if (!$t) return null;
    // UNA sola contrasenya per a tot arreu (21/11/2026, demanat per l'usuari): la Clau de la fitxa del treballador (Dades), de 4 a 7 xifres (1.41; les d'abans de 8-9 encara entren)
    $okCla = trim((string)$t['g_cla']) !== '' && hash_equals(trim((string)$t['g_cla']), trim($clau));
    if (!$okCla) return null;
    if (empty($t['g_ofi']) && empty($t['g_ob'])) return null;                        // sense accés ni a l'Oficina ni a l'obrador
    if (!treb_actiu($t)) return null;                                                // de baixa
    return $t;
}
function treb_actiu(array $t): bool { return empty($t['g_baja']) || $t['g_baja'] > date('Y-m-d'); }
/** Columna de la contrasenya de l'Oficina (xifrada) a TRABAJO. */
function treb_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'trabajo' AND column_name = 'g_clw'")) ex('ALTER TABLE trabajo ADD COLUMN IF NOT EXISTS g_clw VARCHAR(255) NULL'); }
    catch (Throwable $e) { error_log('erpweb treb_taula: ' . $e->getMessage()); }
}
/** On pot entrar aquest treballador amb aquest terminal: 'oficina', 'obrador' o '' (no hi pot entrar). Sense terminal (abans): Oficina. */
function treb_mode(array $t, ?array $term): string {
    if (!$term) return !empty($t['g_ofi']) ? 'oficina' : '';
    if ((int)($term['em_ofi'] ?? 0) === 1 && !empty($t['g_ofi'])) return 'oficina';
    if (term_es_obrador($term) && (!empty($t['g_ob']) || !empty($t['g_ofi']))) return 'obrador';
    if ((int)($term['em_ofi'] ?? 0) !== 1 && !term_es_obrador($term) && (int)($term['em_tpv'] ?? 0) !== 1 && !empty($t['g_ofi'])) return 'oficina';   // terminal d'abans sense ús marcat
    return '';
}
/** Columna Funcionament de la fitxa Botigues (21/11/2026): t49ten.em_real 0 = PROVES (ven amb FACWIN), 1 = REAL (ven amb la web). */
function botiga_real_col(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 't49ten' AND column_name = 'em_real'")) ex('ALTER TABLE t49ten ADD COLUMN IF NOT EXISTS em_real TINYINT(1) NULL DEFAULT 0'); }
    catch (Throwable $e) { error_log('erpweb em_real: ' . $e->getMessage()); }
}
/** El terminal pot entrar a l'Obrador: casella Obrador de la fitxa (em_obr, 21/11/2026: qualsevol terminal pot ser obrador),
 *  o els d'abans que tenien posada la botiga de l'obrador (em_pan). */
function term_es_obrador(?array $term): bool { return $term && ((int)($term['em_obr'] ?? 0) === 1 || (int)($term['em_pan'] ?? 0) > 0); }
/** La clau general (la del TPV) ja no val quan hi ha treballadors que poden entrar a l'Oficina amb la seva clau. */
function clau_general_activa(): bool {
    treb_taula();
    try { return !q1("SELECT 1 x FROM trabajo WHERE COALESCE(g_ofi, 0) = 1 AND (g_baja IS NULL OR g_baja > CURDATE()) AND TRIM(COALESCE(g_cla, '')) <> '' LIMIT 1"); }
    catch (Throwable $e) { return true; }
}
/** Pàgines que el treballador no pot obrir segons el seu semàfor (g_ac): les que només surten en opcions en vermell. */
function pagines_negades(string $ac): array {
    $si = []; $no = []; $pareNo = false;
    foreach (menu_nodes() as $i => $n) {
        $vermell = ($ac[$i] ?? '0') === '1';
        if ($n['nivell'] === 0) { $pareNo = $vermell; continue; }
        if (!$n['p']) continue;
        $pg = (string)strtok($n['p'], '?');
        if ($vermell || $pareNo) $no[$pg] = true; else $si[$pg] = true;
    }
    return array_values(array_diff(array_keys($no), array_keys($si), ['salir.php', 'inici.php']));
}
/** Pantalla que es pot obrir dins del marc: "pagina.php" o "pagina.php?..." d'aquesta carpeta (no l'entrada, la sortida ni l'API). */
function pantalla_valida(string $p): bool {
    if (!preg_match('~^([a-z][a-z0-9_]*\.php)(\?[^#\s"\'<>\\\\]*)?$~', $p, $m)) return false;
    return !in_array($m[1], ['index.php', 'login.php', 'salir.php', 'api.php'], true) && is_file(dirname(__DIR__) . '/' . $m[1]);
}
/** Pot veure el filtre de sèrie dels llistats? Només qui té el permís a la fitxa del treballador (pestanya Oficina) o la clau mestra. */
function veu_serie(): bool {
    static $v = null; if ($v !== null) return $v;
    if (!empty($_SESSION['mestra'])) return $v = true;                // amb la llau mestra es veu sempre (i es pot donar el permís a un treballador)
    if (empty($_SESSION['treb'])) return $v = !empty($_SESSION['ok']);
    try { $r = q1('SELECT g_vser FROM trabajo WHERE g_cod = ?', [(int)$_SESSION['treb']]); return $v = !empty($r['g_vser']); } catch (Throwable $e) { return $v = false; }
}
/** Llistats: qui no té el permís (no veu el filtre) només veu la sèrie A, encara que l'adreça porti una altra sèrie o «totes»
 *  (21/11/2026, l'usuari: «si no se ve nada es la A»). Qui té el permís surt per defecte amb la A marcada. */
/** (l'usuari, 2.28) La sèrie PRIVADA: només la veu qui té el permís «Veu el filtre de sèrie» (o la llau mestra). Les altres (A, F...) les veu tothom. */
const SERIE_PRIVADA = 'B';
function serie_privada(): void {
    if (veu_serie()) return;
    unset($_GET['totes']); $_GET['ser'] = 'A';                       // apunts (comptes): només la A
    if (isset($_GET['serie']) && strtoupper(trim((string)$_GET['serie'])) === SERIE_PRIVADA) unset($_GET['serie']);   // la B, mai
    if (isset($_GET['series'])) $_GET['series'] = array_values(array_filter((array)$_GET['series'], fn($s) => strtoupper(trim((string)$s)) !== SERIE_PRIVADA));
}
/** (l'usuari, 2.25) Filtre de SÈRIES dels llistats (comandes, albarans, factures...): «Totes» + una casella per sèrie (una o vàries). $fs = amb fieldset. */
function series_caixes(bool $fs = true, string $taula = ''): string {   // $taula: també les sèries que hi ha de veritat als documents (p. ex. la F dels obradors)
    $o = ($fs ? '<fieldset class="caixeta fila"><legend>' . h(t('Sèrie')) . '</legend>' : '<span class="sersel">')
       . '<label class="k"><input type="checkbox" name="totes" value="1" class="serTotes"> ' . h(t('Totes')) . '</label>';
    $ss = []; foreach (f_opciones('gserie', 'g_cod', 'g_des') as $k => $v) $ss[(string)$k] = (string)$v;
    if ($taula !== '' && preg_match('/^\w+$/', $taula)) { try { foreach (q("SELECT DISTINCT alb_serie s FROM `$taula` WHERE `any` = ? AND COALESCE(alb_serie, '') <> ''", [any_actual()]) as $r) $ss[(string)$r['s']] ??= ''; } catch (Throwable $e) {} }
    ksort($ss, SORT_STRING);
    if (!veu_serie()) unset($ss[SERIE_PRIVADA]);                      // (2.28) la B només amb el permís
    foreach ($ss as $k => $v) $o .= '<label class="k" title="' . h($v) . '"><input type="checkbox" name="series[]" value="' . h($k) . '" class="serX"> ' . h($k) . '</label>';
    return $o . ($fs ? '</fieldset>' : '</span>')
       . '<script>(function (s) { var p = s.parentNode, t = p.querySelector(".serTotes"), xs = p.querySelectorAll(".serX"); if (!t) return;'
       . ' t.addEventListener("change", function () { if (t.checked) xs.forEach(function (x) { x.checked = false; }); });'
       . ' xs.forEach(function (x) { x.addEventListener("change", function () { if (x.checked) t.checked = false; }); }); })(document.currentScript);</script>';
}
/** Condició de SÈRIES per als llistats: series[] (una o vàries) o serie (una, la d'abans); cap o «Totes» = totes. Sense permís de sèrie: la que imposa serie_privada(). */
function series_filtre(array $g, string $col, array &$w, array &$p): void {
    // (2.28) tothom tria sèries; la B (privada) només amb el permís: sense permís, mai surt (ni triant «totes»)
    $net = fn($x) => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$x)); $pot = veu_serie();
    $sers = array_values(array_unique(array_filter(array_map($net, (array)($g['series'] ?? [])), 'strlen')));
    if (!$sers && ($s = $net($g['serie'] ?? '')) !== '') $sers = [$s];
    if (!$pot) $sers = array_values(array_filter($sers, fn($s) => $s !== SERIE_PRIVADA));
    if (!$pot && !$sers) { $w[] = "COALESCE($col, '') <> ?"; $p[] = SERIE_PRIVADA; return; }   // totes menys la B
    if ((!empty($g['totes']) && $pot) || !$sers) return;
    $w[] = $col . ' IN (' . implode(',', array_fill(0, count($sers), '?')) . ')'; $p = array_merge($p, $sers);
}
function require_login(bool $api = false): void {
    if (!empty($_SESSION['ok']) && time() - (int)($_SESSION['vist'] ?? 0) < 4 * 3600) {   // caduca a les 4 h sense ús
        $_SESSION['vist'] = time();
        // L'aparell ha de seguir autoritzat (cada 2 minuts): si a Empresa > Terminal se li treu l'aparell o l'Oficina, se'n surt
        if (!empty($_SESSION['term']) && (int)($_SESSION['term_vist'] ?? 0) < time() - 120 && terminal_te_us()) {
            $_SESSION['term_vist'] = time();
            $ap = terminal_aparell_oficina();
            if (!$ap || (int)$ap['em_ter'] !== (int)$_SESSION['term']) { registre('fora', 'aparell ja no autoritzat'); $_SESSION = []; if ($api) json_out(['error' => 'Aquest ordinador ja no està autoritzat.'], 401); header('Location: login.php'); exit; }
            // i el treballador ha de seguir actiu i amb accés (si se li dona de baixa o se li treu l'Oficina, se'n surt)
            if (!empty($_SESSION['treb'])) {
                $tw = null; try { $tw = q1('SELECT * FROM trabajo WHERE g_cod = ?', [(int)$_SESSION['treb']]); } catch (Throwable $e) {}
                if ($tw && (!treb_actiu($tw) || (empty($tw['g_ofi']) && empty($tw['g_ob'])))) { registre('fora', 'treballador sense accés'); $_SESSION = []; if ($api) json_out(['error' => 'Aquest treballador ja no té accés.'], 401); header('Location: login.php'); exit; }
            }
        }
        registre_post();   // registre d'activitat: cada desar
        if (!actiu_apuntar($api)) {   // usuaris actius (com a molt un cop per minut)
            // 25/11/2026: el mateix treballador ha entrat en un altre lloc i ha tancat aquesta sessió
            registre('fora', 'sessió tancada: el mateix usuari ha entrat en un altre lloc'); $_SESSION = [];
            if ($api) json_out(['error' => 'S\'ha tancat aquesta sessió: aquest usuari ha entrat en un altre aparell.'], 401);
            header('Location: login.php'); exit;
        }
        // Canvi d'exercici (desplegable de la barra): només un any que tingui fitxa a la taula empresa
        if (!$api && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['cambiar_any'])) {
            csrf_check(); $a = (int)$_POST['cambiar_any'];
            if (in_array($a, anys_empresa(empresa_actual()), true)) $_SESSION['any'] = $a;
            $p = (string)($_POST['p'] ?? '');
            header('Location: index.php' . (pantalla_valida($p) ? '?p=' . rawurlencode($p) : '')); exit;
        }
        // Sessió de BOTIGA (des del TPV, pont.php): només les pantalles de Fabricació i Compres (inc/botiga_pont.php BOTIGA_PERMESES)
        if (!empty($_SESSION['botiga']) && !in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['obfab.php', 'obcompra.php', 'index.php', 'inici.php', 'pont.php', 'salir.php'], true)) {
            if ($api) json_out(['error' => 'Des de la caixa només es pot fer Fabricació i Compres.'], 403);
            header('Location: pont.php?sortir=1'); exit;
        }
        // Semàfor de permisos del treballador: les pantalles dels menús en vermell no es poden obrir
        if (!$api && in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), (array)($_SESSION['nega'] ?? []), true)) {
            http_response_code(403);
            echo '<!doctype html><html lang="ca"><meta charset="utf-8"><title>' . h(t('Sense permís')) . '</title><link rel="stylesheet" href="assets/erp.css"><body class="dins" style="display:grid;place-items:center">'
               . '<div class="benvinguda"><h2>' . h(t('Sense permís')) . '</h2><p>' . h(t('No tens permís per entrar en aquesta opció. Ho pot canviar el responsable a Empresa > Treballadors (pestanya Oficina).')) . '</p>'
               . '<p><a href="inici.php">' . h(t('Tornar')) . '</a></p></div></body></html>';
            exit;
        }
        return;
    }
    $_SESSION = [];
    if ($api) json_out(['error' => 'La sessió ha caducat: torna a entrar.'], 401);
    header('Location: login.php'); exit;
}

// ---- Base de datos de la empresa ----
function nombre_base_ok(string $n): bool { return (bool)preg_match('/^[A-Za-z0-9_]{1,64}$/', $n); }
function db(): PDO {
    static $pdo = null; if ($pdo) return $pdo;
    $b = (string)cfg('base'); if (!nombre_base_ok($b)) throw new RuntimeException('Base de dades no vàlida a la configuració.');
    $pdo = new PDO('mysql:host=' . cfg('host') . ';port=' . (int)cfg('port') . ';dbname=' . $b . ';charset=utf8mb4', (string)cfg('user'), (string)cfg('password'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    return $pdo;
}
/** Explica en pocas palabras por qué falla la base de datos (sin enseñar detalles internos). */
function motivo_bd(Throwable $e): string {
    $c = $e instanceof PDOException ? (int)($e->errorInfo[1] ?? 0) : 0; $b = (string)cfg('base');
    if (!$c && $e instanceof PDOException && preg_match('/\[(\d{4})\]/', $e->getMessage(), $m)) $c = (int)$m[1];
    return match ($c) {
        1044, 1045, 1142 => "L'usuari de la base de dades no té permís sobre «{$b}». A Plesk, posa-li accés a aquesta base (o a totes les de la subscripció).",
        1049 => "La base de dades «{$b}» no existeix al servidor.",
        1146 => "A la base «{$b}» hi falta alguna taula (per exemple, empresa): importa els fitxers que falten.",
        2002, 2006 => 'No es pot connectar amb el servidor de bases de dades.',
        default => "No es pot llegir la base de dades «{$b}» (error $c; detall al registre del servidor).",
    };
}
function q(string $sql, array $p = []): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function q1(string $sql, array $p = []): ?array { $r = q($sql, $p); return $r[0] ?? null; }
function ex(string $sql, array $p = []): int { $s = db()->prepare($sql); $s->execute($p); return $s->rowCount(); }

// ---- Empresa y ejercicio de la sesión (como la barra de título de FACWIN: "1 - GIRABENT VILARDELL F.J. - 2026") ----
// ---- Terminals (com FACWIN, Terminal.db): cada ordinador treballa com un terminal (sèries, botiga, pantalles, magatzem, impressores...) ----
function terminal_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS terminal (em_ter INT NOT NULL, em_des VARCHAR(20) NULL, em_any VARCHAR(5) NULL, em_emp VARCHAR(4) NULL, em_ac TINYINT(1) NULL, em_pan INT NULL, em_bal INT NULL, em_port INT NULL,
        em_prov INT NULL, em_ser VARCHAR(1) NULL, em_ser1 VARCHAR(1) NULL, em_usu VARCHAR(40) NULL, em_pre TINYINT(1) NULL, em_imp TINYINT(1) NULL, em_pda TINYINT(1) NULL, em_pant INT NULL, em_pantf INT NULL,
        em_fab INT NULL, em_alm INT NULL, em_lib INT NULL, PRIMARY KEY (em_ter)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    // Fitxa ÚNICA de terminals de l'empresa (20/11/2026): també els de les botigues (el tpvweb els llegeix d'aquí).
    //   em_ofi = Oficina · em_tpv = caixa d'una botiga (em_tie botiga, em_tnum número dins la botiga = tpv_term dels tiquets,
    //   em_cal calaix, em_tser terminal mare, em_rcie sense tancament de caixa / 1 Z) · em_pda = PDA · obrador = em_pan (botiga de l'obrador).
    //   Aparell: em_pc nom de l'ordinador (a mà), em_tipo / em_ip / em_ult (els apunta el tpvweb), em_disp (galeta de l'aparell).
    if (terminal_te_us()) return;
    try {
        ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_ofi TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS em_tpv TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS em_tie INT NULL,
            ADD COLUMN IF NOT EXISTS em_tnum INT NULL, ADD COLUMN IF NOT EXISTS em_cal INT NULL, ADD COLUMN IF NOT EXISTS em_tser TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS em_rcie TINYINT(1) NULL,
            ADD COLUMN IF NOT EXISTS em_pc VARCHAR(40) NULL, ADD COLUMN IF NOT EXISTS em_tipo VARCHAR(60) NULL, ADD COLUMN IF NOT EXISTS em_ip VARCHAR(45) NULL,
            ADD COLUMN IF NOT EXISTS em_ult DATETIME NULL, ADD COLUMN IF NOT EXISTS em_disp VARCHAR(32) NULL');
    } catch (Throwable $e) { error_log('erpweb terminal ALTER: ' . $e->getMessage()); return; }
    terminal_te_us(true);
}
// ---- Aparells i sol·licituds d'alta (20/11/2026, idea de l'usuari): cada aparell (navegador) es reconeix per la galeta tpv_disp
//      (la mateixa que fa servir la caixa: tot fleca360.com). Un aparell que no és cap terminal demana l'alta; a l'Oficina surt l'avís
//      i qui té permís a Empresa > Terminal l'autoritza (i diu on pot entrar: Oficina, caixa de botiga, PDA...) o la rebutja.
//      La llau mestra autoritza a l'instant (p. ex. el primer ordinador de l'Oficina).
function terminal_sol_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { ex("CREATE TABLE IF NOT EXISTS terminal_sol (id INT NOT NULL AUTO_INCREMENT, data DATETIME NULL, tipus VARCHAR(10) NULL, tienda INT NULL, ter_vol INT NULL,
              nom VARCHAR(20) NULL, pc VARCHAR(40) NULL, tipo VARCHAR(60) NULL, ip VARCHAR(45) NULL, disp VARCHAR(32) NULL, usuari VARCHAR(40) NULL,
              estat CHAR(1) NULL, resolt DATETIME NULL, per VARCHAR(40) NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"); }
    catch (Throwable $e) { error_log('erpweb terminal_sol: ' . $e->getMessage()); }
}
/** Identificador d'aquest aparell (galeta tpv_disp, 10 anys; si no en té, se li'n dona un). */
function disp_token(): string {
    static $k = null; if ($k !== null) return $k;
    $k = (string)($_COOKIE['tpv_disp'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $k)) {
        $k = bin2hex(random_bytes(16));
        if (!headers_sent()) setcookie('tpv_disp', $k, ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => true]);
        $_COOKIE['tpv_disp'] = $k;
    }
    return $k;
}
/** Tipus d'aparell segons el navegador: "Ordinador · Windows · Edge". */
function aparell_tipus(): string {
    $u = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (preg_match('/iPad|Tablet|Tab\b|SM-T|Nexus 7|Nexus 10|KF[A-Z]{2}/i', $u) || (stripos($u, 'Android') !== false && stripos($u, 'Mobile') === false)) $tip = 'Tauleta';
    elseif (preg_match('/Mobile|iPhone|iPod|Android/i', $u)) $tip = 'Mòbil'; else $tip = 'Ordinador';
    $so = preg_match('/Windows/i', $u) ? 'Windows' : (preg_match('/Android/i', $u) ? 'Android' : (preg_match('/iPhone|iPad|iPod/i', $u) ? 'iOS' : (preg_match('/Mac OS/i', $u) ? 'Mac' : (preg_match('/Linux/i', $u) ? 'Linux' : ''))));
    $nav = preg_match('/Edg\//', $u) ? 'Edge' : (preg_match('/Firefox\//', $u) ? 'Firefox' : (preg_match('/Chrome\//', $u) ? 'Chrome' : (preg_match('/Safari\//', $u) ? 'Safari' : '')));
    return implode(' · ', array_filter([$tip, $so, $nav]));
}
/** El terminal d'aquest aparell que pot entrar a l'Oficina (Oficina o obrador), o null. */
function terminal_aparell_oficina(): ?array {
    terminal_taula(); if (!terminal_te_us()) return null;
    try { return q1('SELECT * FROM terminal WHERE em_disp = ? AND (COALESCE(em_ofi, 0) = 1 OR COALESCE(em_obr, 0) = 1 OR COALESCE(em_pan, 0) > 0) ORDER BY em_ter LIMIT 1', [disp_token()]); } catch (Throwable $e) { return null; }
}
/** Apunta a la fitxa del terminal l'aparell, el tipus, la IP i l'hora. */
function terminal_apuntar(int $ter): void {
    try { ex('UPDATE terminal SET em_disp = ?, em_tipo = ?, em_ip = ?, em_ult = ? WHERE em_ter = ?', [disp_token(), mb_substr(aparell_tipus(), 0, 60), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), date('Y-m-d H:i:s'), $ter]);
          ex('UPDATE terminal SET em_disp = NULL WHERE em_disp = ? AND em_ter <> ?', [disp_token(), $ter]); } catch (Throwable $e) { error_log('erpweb terminal_apuntar: ' . $e->getMessage()); }
}
/** Sol·licituds d'alta pendents. */
function terminals_pendents(): int {
    terminal_sol_taula();
    try {
        // Es resolen soles (21/11/2026): les d'un aparell que ja té aquest permís (p. ex. després va entrar amb la llau mestra) i les de fa més de 7 dies
        if (terminal_te_us()) ex("UPDATE terminal_sol s JOIN terminal t ON t.em_disp = s.disp SET s.estat = 'A', s.resolt = NOW(), s.per = 'automàtic'
            WHERE s.estat = 'P' AND ((s.tipus = 'OFI' AND t.em_ofi = 1) OR (s.tipus = 'OBR' AND (COALESCE(t.em_obr, 0) = 1 OR COALESCE(t.em_pan, 0) > 0))
                                    OR (s.tipus = 'TPV' AND t.em_tpv = 1 AND (t.em_tie = s.tienda OR t.em_tie = 0)))");
        ex("UPDATE terminal_sol SET estat = 'C', resolt = NOW(), per = 'caducada' WHERE estat = 'P' AND data < DATE_SUB(NOW(), INTERVAL 7 DAY)");
        return (int)(q1("SELECT COUNT(*) n FROM terminal_sol WHERE estat = 'P'")['n'] ?? 0);
    } catch (Throwable $e) { error_log('erpweb terminals_pendents: ' . $e->getMessage()); return 0; }
}
/** Fa el terminal $c caixa de la botiga $tie (0 = totes les botigues) amb el número $tn (0 = el següent lliure). Per autoritzar aparells. */
function term_posar_caixa(int $c, int $tie, int $tn): void {
    if ($tie < 0 || ($tie > 0 && !q1('SELECT 1 x FROM t49ten WHERE em_cod = ?', [$tie]))) throw new RuntimeException('Caixa de botiga: tria la botiga (o «Totes les botigues»).');
    if ($tn < 0 || $tn > 99) throw new RuntimeException('El número a la botiga ha de ser de 1 a 99.');
    $choca = fn(int $n) => $tie === 0 ? q1('SELECT 1 x FROM terminal WHERE em_tpv = 1 AND em_tnum = ? AND em_ter <> ?', [$n, $c])
                                      : q1('SELECT 1 x FROM terminal WHERE em_tpv = 1 AND em_tie IN (?, 0) AND em_tnum = ? AND em_ter <> ?', [$tie, $n, $c]);
    if ($tn > 0 && $choca($tn)) throw new RuntimeException("El número $tn ja és d'una altra caixa" . ($tie ? " de la botiga $tie" : '') . ': tria un altre número.');
    if ($tn === 0) { for ($n = $tie === 0 ? 90 : 1; $n <= 99; $n++) if (!$choca($n)) { $tn = $n; break; } if ($tn === 0) throw new RuntimeException('No queda cap número lliure.'); }
    if ($tie === 0) { $cal = 1; $tser = 0; $rcie = 1; }   // totes les botigues: mai és mare, fa servir la Z de cada botiga
    else { $m = q1('SELECT em_cal FROM terminal WHERE em_tpv = 1 AND em_tie = ? AND em_tser = 1 AND em_ter <> ?', [$tie, $c]);
           if ($m) { $cal = max(1, (int)$m['em_cal']); $tser = 0; $rcie = 1; } else { $cal = 1; $tser = 1; $rcie = 0; } }   // la primera caixa de la botiga és la mare
    ex('UPDATE terminal SET em_tpv = 1, em_tie = ?, em_tnum = ?, em_cal = ?, em_tser = ?, em_rcie = ? WHERE em_ter = ?', [$tie, $tn, $cal, $tser, $rcie, $c]);
}
/** Autoritza una sol·licitud tal com ve (22/11/2026, avís de la primera fila: «Sí»): l'aparell passa a ser un terminal (el que ja era, o un de nou)
 *  amb l'ús que demanava: Oficina, Obrador o caixa de la seva botiga (número, calaix i mare automàtics). Torna el número de terminal. */
function terminal_autoritzar_sol(array $s): int {
    $tip = (string)$s['tipus']; $tie = (int)($s['tienda'] ?? 0); $per = mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40);
    db()->beginTransaction();
    try {
        $ja = q1('SELECT em_ter FROM terminal WHERE em_disp = ? ORDER BY em_ter LIMIT 1', [$s['disp']]);
        if ($ja) $c = (int)$ja['em_ter'];
        else {
            $c = (int)(q1('SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM terminal')['n'] ?? 1);
            $nom = mb_substr(trim((string)($s['nom'] ?: $s['pc'])) ?: 'Terminal ' . $c, 0, 20);
            ex('INSERT INTO terminal (em_ter, em_des, em_emp, em_any, em_pc) VALUES (?, ?, ?, ?, ?)', [$c, $nom, empresa_actual(), (string)any_actual(), $s['pc'] ?: null]);
        }
        if ($s['pc']) ex('UPDATE terminal SET em_pc = COALESCE(em_pc, ?) WHERE em_ter = ?', [$s['pc'], $c]);
        if ($tip === 'OBR') ex('UPDATE terminal SET em_obr = 1 WHERE em_ter = ?', [$c]);
        elseif ($tip === 'TPV') { $r = q1('SELECT em_tpv, em_tie FROM terminal WHERE em_ter = ?', [$c]);
            if (!((int)($r['em_tpv'] ?? 0) === 1 && ((int)$r['em_tie'] === $tie || (int)$r['em_tie'] === 0))) term_posar_caixa($c, $tie, 0); }
        else ex('UPDATE terminal SET em_ofi = 1 WHERE em_ter = ?', [$c]);
        ex('UPDATE terminal SET em_disp = NULL WHERE em_disp = ? AND em_ter <> ?', [$s['disp'], $c]);   // un aparell = un terminal
        ex('UPDATE terminal SET em_disp = ?, em_tipo = ?, em_ip = ?, em_ult = ? WHERE em_ter = ?', [$s['disp'], $s['tipo'], $s['ip'], $s['data'], $c]);
        ex("UPDATE terminal_sol SET estat = 'A', resolt = ?, per = ? WHERE id = ?", [date('Y-m-d H:i:s'), $per, (int)$s['id']]);
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    return $c;
}
/** Demana l'alta d'aquest aparell (una sola sol·licitud pendent per aparell). */
function terminal_demanar(string $tipus, ?int $tienda, ?int $terVol, string $nom, string $pc, string $usuari = ''): void {
    terminal_sol_taula();
    ex("DELETE FROM terminal_sol WHERE disp = ? AND estat = 'P' AND tipus = ?", [disp_token(), $tipus]);   // 22/11/2026: només la del mateix tipus (la de caixa es quedava esborrada)
    ex("INSERT INTO terminal_sol (data, tipus, tienda, ter_vol, nom, pc, tipo, ip, disp, usuari, estat) VALUES (?,?,?,?,?,?,?,?,?,?,'P')",
       [date('Y-m-d H:i:s'), $tipus, $tienda, $terVol, mb_substr($nom, 0, 20), mb_substr($pc, 0, 40) ?: null, mb_substr(aparell_tipus(), 0, 60), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), disp_token(), mb_substr($usuari, 0, 40) ?: null]);
}
// ---- Registre d'activitat (20/11/2026): qui, des de quin terminal i aparell, quan i què. Taula `registre` de la base de l'empresa,
//      la comparteixen l'Oficina (app OFI) i les caixes de les botigues directes (app TPV). Es guarden 3 anys.
function registre_taula(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try { ex("CREATE TABLE IF NOT EXISTS registre (id BIGINT NOT NULL AUTO_INCREMENT, data DATETIME NOT NULL, app VARCHAR(4) NULL, tienda INT NULL, terminal INT NULL,
              aparell VARCHAR(12) NULL, ip VARCHAR(45) NULL, treb INT NULL, usuari VARCHAR(40) NULL, accio VARCHAR(40) NULL, detall VARCHAR(255) NULL,
              PRIMARY KEY (id), KEY k_data (data), KEY k_term (tienda, terminal, data)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"); return $ok = true; }
    catch (Throwable $e) { error_log('erpweb registre: ' . $e->getMessage()); return $ok = false; }
}
/** Apunta una acció de l'Oficina al registre (mai fa fallar la pantalla). */
function registre(string $accio, string $detall = '', ?string $usuari = null): void {
    if (!registre_taula()) return;
    try {
        ex('INSERT INTO registre (data, app, terminal, aparell, ip, treb, usuari, accio, detall) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
           [date('Y-m-d H:i:s'), !empty($_SESSION['obrador']) ? 'OBR' : 'OFI', !empty($_SESSION['term']) ? (int)$_SESSION['term'] : null, substr(disp_token(), 0, 12),
            mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), !empty($_SESSION['treb']) ? (int)$_SESSION['treb'] : null,
            mb_substr($usuari ?? (string)($_SESSION['usuari'] ?? ''), 0, 40) ?: null, mb_substr($accio, 0, 40), mb_substr($detall, 0, 255) ?: null]);
        if (random_int(1, 500) === 1) ex('DELETE FROM registre WHERE data < DATE_SUB(NOW(), INTERVAL 3 YEAR) LIMIT 5000');   // de tant en tant, el que té més de 3 anys
    } catch (Throwable $e) { error_log('erpweb registre: ' . $e->getMessage()); }
}
// ---- USUARIS ACTIUS (22/11/2026): qui està connectat ara a l'Oficina, l'Obrador i les caixes (taula `actius`, una fila per sessió) ----
// L'Oficina apunta la seva sessió a cada pàgina (com a molt un cop per minut); la caixa (tpvweb) fa el mateix a la base de l'empresa.
// En sortir se'n treu la fila; si es tanca el navegador sense sortir, deixa de sortir com a actiu quan fa estona que no es mou.
function actius_taula(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try { ex("CREATE TABLE IF NOT EXISTS actius (clau CHAR(16) NOT NULL, app VARCHAR(4) NOT NULL, tienda INT NULL, terminal INT NULL, treb INT NULL, usuari VARCHAR(40) NULL,
              aparell VARCHAR(60) NULL, ip VARCHAR(45) NULL, entrada DATETIME NOT NULL, ult DATETIME NOT NULL, PRIMARY KEY (clau), KEY k_ult (ult)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"); return $ok = true; }
    catch (Throwable $e) { error_log('erpweb actius: ' . $e->getMessage()); return $ok = false; }
}
/** Torna false si aquesta sessió l'ha tancada una altra entrada del mateix treballador (25/11/2026, l'usuari: un usuari només pot ser
 *  dins una vegada, a l'Oficina, l'Obrador o la caixa; en entrar en un altre lloc es pot tancar aquesta). Es mira a cada petició. */
function actiu_apuntar(bool $api = false): bool {
    if (empty($_SESSION['ok']) || !actius_taula()) return true;
    if (!empty($_SESSION['act_dins']) && !empty($_SESSION['act_id'])) {
        try { if (!q1('SELECT 1 x FROM actius WHERE clau = ?', [$_SESSION['act_id']])) return false; } catch (Throwable $e) {}
    }
    if ($api || (int)($_SESSION['act_vist'] ?? 0) > time() - 60) return true;
    $_SESSION['act_vist'] = time(); $_SESSION['act_id'] ??= bin2hex(random_bytes(8));
    try {
        ex('INSERT INTO actius (clau, app, terminal, treb, usuari, aparell, ip, entrada, ult) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE app = VALUES(app), terminal = VALUES(terminal), treb = VALUES(treb), usuari = VALUES(usuari), aparell = VALUES(aparell), ip = VALUES(ip), ult = NOW()',
           [$_SESSION['act_id'], !empty($_SESSION['obrador']) ? 'OBR' : 'OFI', !empty($_SESSION['term']) ? (int)$_SESSION['term'] : null, !empty($_SESSION['treb']) ? (int)$_SESSION['treb'] : null,
            mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40) ?: null, mb_substr(aparell_tipus(), 0, 60), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]);
        if (random_int(1, 200) === 1) ex('DELETE FROM actius WHERE ult < DATE_SUB(NOW(), INTERVAL 1 DAY)');
        $_SESSION['act_dins'] = 1;
    } catch (Throwable $e) { error_log('erpweb actius: ' . $e->getMessage()); }
    return true;
}
/** Sessions obertes del treballador $treb al programa $app ('OFI' Oficina o 'OBR' Obrador), fins a 4 h sense moure's (com caduca la sessió).
 *  La vigilància és per programa (l'usuari, 25/11/2026): pot ser a l'Oficina i a la caixa alhora, però no a dues Oficines. */
function actius_de_treb(int $treb, string $app): array {
    if ($treb < 1 || !actius_taula()) return [];
    try { return q("SELECT app, tienda, terminal, aparell, entrada, ult FROM actius WHERE treb = ? AND app = ?
                    AND ult >= DATE_SUB(NOW(), INTERVAL 4 HOUR) ORDER BY ult DESC", [$treb, $app]); }
    catch (Throwable $e) { error_log('erpweb actius_de_treb: ' . $e->getMessage()); return []; }
}
function actiu_treure(): void {
    if (empty($_SESSION['act_id']) || !actius_taula()) return;
    try { ex('DELETE FROM actius WHERE clau = ?', [$_SESSION['act_id']]); } catch (Throwable $e) {}
}
/** Administrador (llau mestra o permís de privacitat a la fitxa del treballador): veu els usuaris actius. */
function es_administrador(): bool { return veu_serie(); }
/** Cada desar de l'Oficina (POST): la pantalla, la fitxa (?c=) i què s'ha premut. */
function registre_post(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return;
    $pg = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $q = (string)($_SERVER['QUERY_STRING'] ?? ''); $q = $q !== '' ? '?' . mb_substr($q, 0, 60) : '';
    $botons = []; foreach ($_POST as $k => $v) { if ($k === 'csrf' || is_array($v)) continue; if (in_array($k, ['accio', 'desar', 'alta', 'esborrar', 'nou', 'generar', 'imprimir', 'enviar', 'treure_aparell'], true)) $botons[] = $k . ($k === 'accio' ? '=' . mb_substr((string)$v, 0, 20) : ''); }
    $camps = count(array_filter(array_keys($_POST), fn($k) => $k !== 'csrf'));
    registre('desar', $pg . $q . ($botons ? ' [' . implode(',', $botons) . ']' : '') . ' · ' . $camps . ' camps');
}
/** La taula terminal ja té les columnes de la fitxa única (la primera vegada que les té, s'hi porten els terminals de les botigues). */
function terminal_te_us(bool $acabades = false): bool {
    static $ok = null; if ($ok === true) return true;
    try { $ok = (bool)q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'terminal' AND column_name = 'em_disp'"); } catch (Throwable $e) { $ok = false; }
    if ($ok) {
        // casella Obrador (21/11/2026): si encara no hi és, es crea i hi passen els terminals que ja tenien la botiga de l'obrador
        try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'terminal' AND column_name = 'em_obr'")) {
                  ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_obr TINYINT(1) NULL'); ex('UPDATE terminal SET em_obr = 1 WHERE COALESCE(em_pan, 0) > 0'); } }
        catch (Throwable $e) { error_log('erpweb terminal em_obr: ' . $e->getMessage()); }
        terminals_de_botigues();
    }
    return $ok;
}
/** Porta a la fitxa els terminals que les botigues tenien al tpvweb (tpw_term de la base de l'empresa, amb el seu aparell de tpw_termx).
 *  Només les botigues que encara no en tenen cap a la fitxa. */
function terminals_de_botigues(): void {
    try {
        if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'tpw_term' AND column_name = 'tienda'")) return;
        $hiHaX = (bool)q1("SELECT 1 x FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'tpw_termx'");
        // Només UNA vegada per botiga (21/11/2026): si després s'esborren els seus terminals a la fitxa, no es tornen a copiar
        ex('CREATE TABLE IF NOT EXISTS terminal_migrat (tienda INT NOT NULL, data DATETIME NULL, PRIMARY KEY (tienda)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
        ex('INSERT IGNORE INTO terminal_migrat (tienda, data) SELECT DISTINCT em_tie, NOW() FROM terminal WHERE em_tpv = 1 AND em_tie IS NOT NULL');
        $fetes = array_map('intval', array_column(q('SELECT tienda FROM terminal_migrat'), 'tienda'));
        $novesFetes = [];
        foreach (q('SELECT * FROM tpw_term WHERE tienda > 0 ORDER BY tienda, ter_cod') as $t) {
            $tie = (int)$t['tienda']; if (in_array($tie, $fetes, true)) continue; $novesFetes[$tie] = 1;
            $x = $hiHaX ? (q1('SELECT * FROM tpw_termx WHERE tienda = ? AND ter_cod = ?', [$tie, (int)$t['ter_cod']]) ?? []) : [];
            $n = (int)(q1('SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM terminal')['n'] ?? 1);
            $nb = trim((string)(q1('SELECT em_nom FROM t49ten WHERE em_cod = ?', [$tie])['em_nom'] ?? ''));
            $nom = trim((string)$t['ter_nom']) !== '' ? (string)$t['ter_nom'] : mb_substr(($nb !== '' ? $nb : 'Botiga ' . $tie) . ' ' . (int)$t['ter_cod'], 0, 20);
            ex('INSERT INTO terminal (em_ter, em_des, em_tpv, em_tie, em_tnum, em_cal, em_tser, em_rcie, em_pc, em_tipo, em_ip, em_ult, em_disp) VALUES (?,?,1,?,?,?,?,?,?,?,?,?,?)',
               [$n, mb_substr($nom, 0, 20), $tie, (int)$t['ter_cod'], max(1, (int)$t['ter_cal']), (int)$t['ter_ser'] === 1 ? 1 : 0, (int)$t['ter_rcie'] === 1 ? 1 : 0,
                $x['ter_pc'] ?? null, $x['ter_tipo'] ?? null, $x['ter_ip'] ?? null, $x['ter_ult'] ?? null, $x['ter_disp'] ?? null]);
        }
        foreach (array_keys($novesFetes) as $tie) ex('INSERT IGNORE INTO terminal_migrat (tienda, data) VALUES (?, NOW())', [$tie]);
    } catch (Throwable $e) { error_log('erpweb terminals_de_botigues: ' . $e->getMessage()); }
}
/** Terminals donats d'alta [codi => nom]. $entrada = només els que poden entrar a l'Oficina (Oficina, obrador o fitxes d'abans sense ús marcat). */
function terminals(bool $entrada = false): array {
    try {
        terminal_taula(); $o = [];
        $w = $entrada && terminal_te_us() ? ' WHERE COALESCE(em_ofi, 0) = 1 OR COALESCE(em_obr, 0) = 1 OR COALESCE(em_pan, 0) > 0 OR (COALESCE(em_tpv, 0) = 0 AND COALESCE(em_pda, 0) = 0)' : '';
        foreach (q('SELECT em_ter, em_des FROM terminal' . $w . ' ORDER BY em_ter') as $r) $o[(int)$r['em_ter']] = (string)$r['em_des'];
        return $o;
    } catch (Throwable $e) { error_log('erpweb terminals: ' . $e->getMessage()); return []; }
}
function terminal_per_codi(int $n): ?array { if ($n < 1) return null; try { return q1('SELECT * FROM terminal WHERE em_ter = ?', [$n]); } catch (Throwable $e) { return null; } }
/** El terminal amb què s'ha entrat (fitxa), o null. */
function terminal_actual(): ?array { $n = (int)($_SESSION['term'] ?? 0); if (!$n) return null; try { return q1('SELECT * FROM terminal WHERE em_ter = ?', [$n]); } catch (Throwable $e) { return null; } }
function empresa_actual(): string { return (string)($_SESSION['emp'] ?? cfg('empresa') ?? '1'); }
/** Anys de l'empresa: les fitxes (taula empresa) que tenen «directori», és a dir, dades d'aquell any a la base (com FACWIN, que només
 *  ensenya els anys amb carpeta). 22/11/2026, l'usuari: a l'Exercici només els anys amb dades; les fitxes de 2015-2021 no en tenen. */
function anys_empresa(string $emp): array {
    $l = array_map('intval', array_column(q('SELECT DISTINCT em_any FROM empresa WHERE em_cod = ? ORDER BY em_any DESC', [$emp]), 'em_any'));
    static $ambDades = null;
    if ($ambDades === null) {
        $ambDades = [];
        foreach (['subcta', 'diario', 'albcab', 'faccabc'] as $tb) { try { foreach (q("SELECT DISTINCT `any` a FROM `$tb`") as $r) $ambDades[(int)$r['a']] = true; } catch (Throwable $e) {} }
    }
    if (!$ambDades) return $l;                                        // base sense dades encara (empresa nova): totes les fitxes
    $f = array_values(array_filter($l, fn($a) => isset($ambDades[$a])));
    return $f ?: $l;
}
/** Documents (albarans, factures, compres, apunts) amb una data d'un altre any que l'exercici de treball (22/11/2026, l'usuari):
 *  no es graven sense haver-ho confirmat dues vegades i posat la contrasenya del treballador (o la llau mestra). Ho demana erp.js
 *  (ok_any + clau_any); aquí es torna a comprovar per si el navegador no ho ha fet. */
/** Anys amb el tancament de l'exercici fet (apunts de tancament, tipus 11, al diari). */
function anys_tancats(): array {
    static $l = null; if ($l !== null) return $l;
    try { $l = array_map('intval', array_column(q('SELECT DISTINCT `any` a FROM diario WHERE lin_tip = 11 ORDER BY 1'), 'a')); } catch (Throwable $e) { $l = []; }
    return $l;
}
/** $nomesTancats: factures rebudes i comptabilitat (l'usuari, 22/11/2026): l'avís només val si l'any de la data ja està tancat. */
function control_any_doc(string $fec, bool $nomesTancats = false): void {
    if (!preg_match('/^(\d{4})-\d{2}-\d{2}$/', $fec, $m) || (int)$m[1] === any_actual()) return;
    if ($nomesTancats && !in_array((int)$m[1], anys_tancats(), true)) return;
    if (empty($_POST['ok_any'])) throw new RuntimeException(sprintf(t('La data és de l\'any %d i estàs treballant a l\'exercici %d: no s\'ha gravat. Torna-ho a provar i confirma-ho.'), (int)$m[1], any_actual()));
    $cl = trim((string)($_POST['clau_any'] ?? ''));
    $ok = $cl !== '' && (es_maestra($cl) || (!empty($_SESSION['treb']) && treballador_ok((string)$_SESSION['treb'], $cl)));
    if (!$ok) throw new RuntimeException(t('Contrasenya incorrecta: el document d\'un altre any no s\'ha gravat.'));
    registre('any_fora', sprintf('data %s a l\'exercici %d', $fec, any_actual()));
}
function any_actual(): int {
    $a = (int)($_SESSION['any'] ?? 0); if ($a) return $a;
    try { $l = anys_empresa(empresa_actual()); } catch (Throwable $e) { $l = []; }
    return $_SESSION['any'] = ($l[0] ?? (int)date('Y'));
}
function ficha_empresa(?string $emp = null, ?int $any = null): ?array {
    return q1('SELECT * FROM empresa WHERE em_cod = ? AND em_any = ? ORDER BY id LIMIT 1', [$emp ?? empresa_actual(), (string)($any ?? any_actual())]);
}

// ---- Idioma (com FACWIN: el de la fitxa de l'empresa, em_idi 1 = castellà, 2 = català) ----
// La Oficina s'escriu en català; t() ho passa al castellà amb la taula Ms(n) de FACWIN (idioma_es.php) i idioma_es_extra.php.
function idioma(): string {
    static $i = null; if ($i !== null) return $i;
    // com FACWIN: català només amb em_idi = 2
    try { $f = ficha_empresa(); $i = ($f && (int)$f['em_idi'] !== 2) ? 'es' : 'ca'; } catch (Throwable $e) { $i = 'ca'; }
    return $i;
}
function t(string $ca): string {
    if ($ca === '' || idioma() === 'ca') return $ca;
    static $d = null, $dl = null;
    if ($d === null) {
        $d = (array)require __DIR__ . '/idioma_es_extra.php';
        $d += (array)require __DIR__ . '/idioma_es.php';
        $dl = []; foreach ($d as $k => $v) $dl[mb_strtolower((string)$k)] ??= $v;
    }
    $k = trim($ca);
    return $d[$k] ?? $dl[mb_strtolower($k)] ?? $ca;
}

require_once __DIR__ . '/menu.php';
