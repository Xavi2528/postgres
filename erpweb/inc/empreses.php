<?php
// DIVERSES EMPRESES A LA MATEIXA WEB (ERP 2.623 / Caixa 4.42, 08/12/2026). L'usuari: «dentro de fleca360.com puede tener varias empresas propias y todo es
// diferente, son individuales» · «un dominio que solo permitamos que haya una sola empresa» · «se podría controlar en config.local.php: 1, 3 o 10».
//  - Quantes n'hi pot haver: 'max_empresas' => 3 a erpweb/config.local.php (o tpvweb/config.local.php). Sense dir res, 1: tot és com sempre.
//  - Cada empresa té la SEVA base (taula `empresas` de la central, la mateixa de la Caixa): treballadors, terminals, clients, comptabilitat, impostos.
//    La primera («0») és la de 'base' de config.local.php.
//  - MARE i UNITÀRIES (2.624, l'usuari: «los terminales pueden ser empresa madre, que lo ve todo, o empresa unitaria; la unitaria la da de alta la madre y
//    sus terminales solo pueden entrar en su empresa, no ven nada»): la mare és la primera. Només els seus terminals d'Oficina o Administrador veuen les altres
//    i hi poden passar (empw_mare). Qualsevol altre terminal queda fixat a la seva empresa (empw_fixat) i no en veu ni el nom de les altres.
//  - Quina toca: la galeta f360_web (la posa l'entrada); els programes i les pàgines sense galeta, per la seva clau o per ?w= a l'adreça.
//  - Una sessió només val a la seva empresa (EmpwSessio) i el pas d'entrada també (seg_emp, tpvweb/inc/seguretat.php).
// No depèn de res més que de seguretat.php: el carreguen erpweb/inc/app.php, tpvweb i index.php.
declare(strict_types=1);
require_once __DIR__ . '/../../tpvweb/inc/seguretat.php';

/** Configuració de la web, sempre la de la primera empresa. */
function empw_cfg(): array {
    static $c = null; if ($c !== null) return $c;
    $a = dirname(__DIR__, 2); $ll = function (string $f) use ($a): array { $x = is_file($a . $f) ? include $a . $f : []; return is_array($x) ? $x : []; };
    ob_start(); $e = array_replace($ll('/erpweb/config.php'), $ll('/erpweb/config.local.php')); $t = $ll('/tpvweb/config.local.php'); ob_end_clean();
    foreach (['host' => 'localhost', 'port' => 3306, 'user' => 'root', 'password' => '', 'max_empresas' => 1] as $k => $d) $e[$k] ??= $t[$k] ?? $d;
    foreach (['motor', 'pg_base', 'pg_port', 'pg_user', 'pg_password'] as $k) if (!isset($e[$k]) && isset($t[$k])) $e[$k] = $t[$k];   // fleca360-postgres
    $e['central'] = (string)($t['db_central'] ?? '') ?: 'tpvweb_central';
    return $c = $e;
}
/** Quantes empreses hi pot haver en aquesta web (1 = com sempre). */
function empw_max(): int { return max(1, min(99, (int)empw_cfg()['max_empresas'])); }
function empw_base_ok(string $b): bool { return preg_match('/^[A-Za-z0-9_]{1,64}$/D', $b) === 1; }
function empw_pdo(): PDO {
    static $p = null; if ($p) return $p; $c = empw_cfg();
    if (strtolower((string)($c['motor'] ?? '')) === 'pgsql') { require_once __DIR__ . '/../../tpvweb/inc/pg.php'; return $p = f360_pg_pdo($c, ''); }   // fleca360-postgres
    return $p = new PDO('mysql:host=' . $c['host'] . ';port=' . (int)$c['port'] . ';charset=utf8mb4', (string)$c['user'], (string)$c['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
}
function empw_q(string $sql, array $p = []): array { $s = empw_pdo()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
/** Com empw_q, però si a aquella base encara no hi ha la taula, la columna o el permís torna []. Qualsevol altra fallada (sense connexió…) sí que peta. */
function empw_qt(string $sql, array $p = []): array {
    try { return empw_q($sql, $p); }
    catch (PDOException $e) { if (in_array((int)($e->errorInfo[1] ?? 0), [1044, 1049, 1054, 1142, 1146], true)) return []; throw $e; }
}
/** Les empreses d'aquesta web, la primera davant: [['v' => '0' o l'adreça, 'nom', 'base'], …]. Una sola permesa → []. Com a molt, les que diu 'max_empresas'. */
function empw_llista(): array {
    static $l = null; if ($l !== null) return $l;
    if (empw_max() < 2) return $l = [];
    $c = empw_cfg(); $def = (string)$c['base']; $cen = empw_base_ok($c['central']) ? $c['central'] : 'tpvweb_central';
    $nom = fn(string $b): ?string => ($r = empw_qt("SELECT em_nom FROM `$b`.empresa ORDER BY (TRIM(em_cod) = '1') DESC, em_cod, em_any DESC LIMIT 1")) ? trim((string)$r[0]['em_nom']) : null;
    $files = empw_qt("SELECT slug, nombre, base_datos FROM `$cen`.empresas WHERE estado = 1 AND COALESCE(base_datos, '') <> '' ORDER BY id");
    $o = [['v' => '0', 'nom' => (empw_base_ok($def) ? (string)$nom($def) : '') ?: $def, 'base' => $def]]; $vist = [strtolower($def) => 1];
    foreach ($files as $f) {
        $b = (string)$f['base_datos']; $s = (string)$f['slug'];
        if (count($o) >= empw_max() || isset($vist[strtolower($b)]) || !empw_base_ok($b) || !preg_match('/^[a-z0-9-]{2,40}$/D', $s)) continue;
        $n = $nom($b); if ($n === null) continue;   // sense fitxa d'empresa: només és de la Caixa
        $vist[strtolower($b)] = 1; $o[] = ['v' => $s, 'nom' => $n ?: (string)$f['nombre'], 'base' => $b];
    }
    return $l = $o;
}
function empw_de(string $v): ?array { foreach (empw_llista() as $e) if ($e['v'] === $v) return $e; return null; }
function empw_de_base(string $b): ?array { foreach (empw_llista() as $e) if ($b !== '' && strcasecmp($e['base'], $b) === 0) return $e; return null; }

/** L'empresa d'aquesta petició ('0' o l'adreça; '' = la web només en té una). Es posa una vegada (empw_triar o, a la Caixa, empw_posar). */
function empw_ara(?string $posa = null): string { static $v = ''; if ($posa !== null) { $v = $posa; seg_emp($posa === '0' ? '' : $posa); } return $v; }
/** «w=adreça» per als enllaços que s'obren sense galeta (clients, mòbils, pantalles); la primera empresa no en porta. */
function empw_w(string $davant = '?'): string { return in_array(empw_ara(), ['', '0'], true) ? '' : $davant . 'w=' . empw_ara(); }
/** Galeta de l'empresa triada en aquest aparell ('' = treure-la). */
function empw_galeta(string $v): void {
    if ((string)($_COOKIE['f360_web'] ?? '') === $v) return;
    $sec = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if (!headers_sent()) setcookie('f360_web', $v, ['expires' => $v === '' ? time() - 3600 : time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => $sec]);
    if ($v === '') unset($_COOKIE['f360_web']); else $_COOKIE['f360_web'] = $v;
}
/** La Caixa ja sap la base de la seva empresa: la deixa triada en aquest aparell. $galeta = false: només per a aquesta petició. */
function empw_posar(string $base, bool $galeta = true): void {
    if (empw_max() < 2) { empw_ara(''); return; }
    try { $e = empw_de_base($base); } catch (Throwable $x) { error_log('fleca360 empreses: ' . $x->getMessage()); return; }
    if (!$e) return;
    empw_ara($e['v']); if ($galeta) empw_galeta($e['v']);
}

/** 2.624: aquest aparell és de l'EMPRESA MARE? = terminal d'Oficina o Administrador a la base de la primera empresa (pel seu número secret d'aparell o pel pase
 *  del programa), o ara mateix hi té oberta l'Oficina. Es mira sempre a la base: si la mare li treu l'aparell, deixa de ser-ho. */
function empw_mare(): bool {
    static $m = null; if ($m !== null) return $m;
    if (empw_max() < 2) return $m = false;
    if (empw_ara() === '0' && session_name() === 'erpweb' && !empty($_SESSION['ok']) && empty($_SESSION['botiga']) && empty($_SESSION['obrador'])) return $m = true;
    $b = (string)empw_cfg()['base']; if (!empw_base_ok($b)) return $m = false;
    $d = is_string($_COOKIE['tpv_disp'] ?? null) ? $_COOKIE['tpv_disp'] : ''; $p = is_string($_COOKIE['f360_pase'] ?? null) ? $_COOKIE['f360_pase'] : '';
    try {
        foreach ([['em_disp', preg_match('/^[a-f0-9]{32}$/D', $d) ? $d : ''], ['em_pase_h', preg_match('/^[a-f0-9]{64}$/D', $p) ? hash('sha256', $p) : '']] as [$col, $v])
            if ($v !== '' && empw_qt("SELECT 1 x FROM `$b`.terminal WHERE $col = ? AND (em_ofi = 1 OR em_adm = 1) LIMIT 1", [$v])) return $m = true;
    } catch (Throwable $e) { error_log('fleca360 empreses mare: ' . $e->getMessage()); }
    return $m = false;
}
/** Aquest aparell ja és un terminal d'una empresa (hi ha entrat): només en canvia si és de la mare o amb la llave maestra. */
function empw_fixat(): bool { return (string)($_COOKIE['f360_term'] ?? '') !== '' || (string)($_COOKIE['f360_ent'] ?? '') !== ''; }
/** Donar d'alta i administrar empreses: només la mare (des d'un aparell d'una empresa unitària, no; ni amb la llave maestra). */
function empw_pot_alta(): bool { return empw_max() < 2 || in_array((string)($_COOKIE['f360_web'] ?? ''), ['', '0'], true) || empw_mare(); }
function empw_alta_atura(): void {
    if (empw_pot_alta()) return;
    http_response_code(403); header('Content-Type: text/html; charset=utf-8');
    exit('<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>fleca360</title><p style="font:20px system-ui;padding:40px;text-align:center;color:#000">Las empresas se dan de alta solo desde la empresa madre.</p></html>');
}
/** L'empresa que té donat aquest codi d'instal·lar (Empresa › Terminal, 6 xifres, 30 minuts); null = cap o més d'una. */
function empw_de_codi(string $codi): ?string {
    if (!preg_match('/^\d{6}$/D', $codi)) return null; $o = [];
    foreach (empw_llista() as $e) { $v = (string)(empw_qt("SELECT v FROM `{$e['base']}`.terminal_cfg WHERE k = 'codi_inst'")[0]['v'] ?? '');
        if (preg_match('/^(\d{6})\|(\d+)$/D', $v, $m) && (int)$m[2] >= time() && hash_equals($m[1], $codi)) $o[] = $e['v']; }
    return count($o) === 1 ? $o[0] : null;
}

/** Programes sense galeta: de quina empresa és la clau que porten (null = de cap). */
function empw_agent(string $pag): ?string {
    $in = json_decode((string)file_get_contents('php://input'), true); $in = is_array($in) ? $in : []; $txt = fn(string $k): string => is_scalar($in[$k] ?? null) ? (string)$in[$k] : '';
    if ($pag === 'impagent.php' || $pag === 'tpvwin_agent.php') {
        $t = $pag === 'impagent.php' ? 'imp_agent' : 'tpvwin_agent'; $tok = (string)($_SERVER[$pag === 'impagent.php' ? 'HTTP_X_IMP_TOKEN' : 'HTTP_X_TPVW_TOKEN'] ?? '');
        $alta = ($_GET['a'] ?? '') === 'alta'; $codi = (string)preg_replace('/\D/', '', $txt('codi'));
        if ($alta ? strlen($codi) !== 6 : !preg_match('/^[a-f0-9]{64}$/D', $tok)) return null;
        foreach (empw_llista() as $e) if (empw_qt("SELECT 1 x FROM `{$e['base']}`.$t WHERE " . ($alta ? 'codi = ? AND codi_fins IS NOT NULL' : 'token_h = ?') . ' LIMIT 1', [$alta ? $codi : hash('sha256', $tok)])) return $e['v'];
        return null;
    }
    // term_pase.php: el programa fleca360 d'un ordinador. El número de terminal es repeteix d'una empresa a l'altra: decideix la signatura
    $ter = (int)$txt('ter'); $ts = (int)$txt('ts'); $n = $txt('n'); $th = strtolower($txt('th')); $sig = strtolower($txt('sig')); $h = is_array($in['h'] ?? null) ? $in['h'] : [];
    $hx = fn(string $k): string => strtolower(is_scalar($h[$k] ?? null) ? (string)$h[$k] : '');
    $msg = $txt('a') === 'renova' ? "renova|$ter|$ts|$n|$th" : "pase|$ter|$ts|$n|$th|" . $hx('mg') . '|' . $hx('vol') . '|' . $hx('mac');
    $pc = mb_strtoupper(trim((string)preg_replace('/[^\w .-]/u', '', $txt('pc')))); $hi = []; $perPc = [];
    foreach (empw_llista() as $e) {
        $t = empw_qt("SELECT em_pc, em_pclau FROM `{$e['base']}`.terminal WHERE em_ter = ? AND COALESCE(em_fix, 0) = 1 LIMIT 1", [$ter])[0] ?? null; if (!$t) continue;
        $k = (string)$t['em_pclau'];
        if ($sig !== '' && preg_match('/^[a-f0-9]{64}$/D', $k) && hash_equals(hash_hmac('sha256', $msg, (string)hex2bin($k)), $sig)) return $e['v'];
        $hi[] = $e['v']; if ($pc !== '' && mb_strtoupper(trim((string)$t['em_pc'])) === $pc) $perPc[] = $e['v'];
    }
    return count($perPc) === 1 ? $perPc[0] : (count($hi) === 1 ? $hi[0] : null);
}

/** Pàgines que s'obren amb ?w= sense deixar l'empresa triada a l'aparell, i pàgines que la deixen triada (passant per canvi_empresa.php). */
const EMPW_SENSE_GALETA = ['encarrec_web.php', 'pantalla.php', 'imp_envia.php'];
const EMPW_CANVIEN = ['entrada.php', 'login.php', 'instal_term.php', 'activar.php', 'pda.php', 'xofer.php', 'recompte_fer.php'];
/** Decideix l'empresa d'una petició de l'Oficina, abans d'obrir la sessió. Torna la fila de l'empresa o null (la web només en té una).
 *  Si la central no respon s'atura: mai no es cau a una altra empresa. */
function empw_triar(): ?array {
    if (empw_max() < 2) { empw_galeta(''); empw_ara(''); return null; }
    $pag = basename((string)($_SERVER['SCRIPT_NAME'] ?? '')); $get = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET';
    $w = is_string($_GET['w'] ?? null) ? $_GET['w'] : ''; $gal = is_string($_COOKIE['f360_web'] ?? null) ? $_COOKIE['f360_web'] : '';
    try {
        $perGaleta = false; $v = '0';
        if (in_array($pag, EMPW_SENSE_GALETA, true) && ($w !== '' || $pag !== 'imp_envia.php') && !($pag === 'encarrec_web.php' && !empty($_GET['prova']))) {
            if ($w !== '' && !empw_de($w)) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('Aquesta empresa no existeix.'); }
            $v = $w !== '' ? $w : '0';
        } elseif ($pag === 'webs.php' && isset($_GET['cron'])) $v = $w !== '' ? $w : '0';
        elseif (in_array($pag, ['impagent.php', 'tpvwin_agent.php'], true)) $v = empw_agent($pag) ?? '0';
        elseif ($pag === 'term_pase.php' && !$get && !isset($_COOKIE['tpv_disp'])) $v = empw_agent($pag) ?? '0';
        elseif ($pag === 'term_pase.php' && $get && preg_match('/^[a-f0-9]{64}$/D', is_string($_GET['t'] ?? null) ? $_GET['t'] : '')) {   // el programa obre la web: a l'empresa del seu terminal
            $v = null; foreach (empw_llista() as $e) if (empw_qt("SELECT 1 x FROM `{$e['base']}`.terminal WHERE em_pase_h = ? LIMIT 1", [hash('sha256', $_GET['t'])])) { $v = $e['v']; break; }
            if ($v !== null) empw_galeta($v); else $perGaleta = true;
        } elseif ($pag === 'pont.php' && is_string($_GET['d'] ?? null)) {   // des de la Caixa: la base va a les dades signades (pont.php en comprova la signatura i llavors deixa la galeta)
            $x = json_decode((string)base64_decode(strtr($_GET['d'], '-_', '+/')), true); $e = empw_de_base(is_array($x) && is_string($x['b'] ?? null) ? $x['b'] : ''); $v = $e['v'] ?? '0';
        } else {
            $perGaleta = true;
            if ($get && $w !== '' && $w !== ($gal === '' ? '0' : $gal) && in_array($pag, EMPW_CANVIEN, true) && empw_de($w)) {
                $qs = $_GET; unset($qs['w']); header('Location: canvi_empresa.php?' . http_build_query(['w' => $w, 'r' => $pag . ($qs ? '?' . http_build_query($qs) : '')])); exit;
            }
        }
        if ($perGaleta) $v = $gal === '' ? '0' : $gal;
        $e = (string)$v === '0' ? ['v' => '0', 'nom' => '', 'base' => (string)empw_cfg()['base']] : empw_de((string)$v);   // la primera no necessita la central
        if (!$e) { $e = empw_de('0'); if ($perGaleta) empw_galeta('0'); }   // empresa treta o aturada: torna a la primera, que demana la seva entrada
    } catch (Throwable $x) {
        error_log('fleca360 empreses: ' . $x->getMessage()); http_response_code(503); header('Retry-After: 30'); header('Content-Type: text/html; charset=utf-8');
        exit('<!doctype html><meta charset="utf-8"><title>fleca360</title><p style="font:20px system-ui;padding:40px;text-align:center">Ara mateix no es pot obrir l\'empresa. Torna-ho a provar d\'aquí a un moment.</p>');
    }
    empw_ara($e['v']); return $e;
}
/** Configuració de l'Oficina per a l'empresa $e: la seva base i les seves carpetes. El certificat d'Hisenda MAI no s'hereta de la primera.
 *  Coses pròpies d'una empresa: 'empresas_conf' => ['nombre002' => ['aeat_certs' => […], 'mail_from' => '…']] a erpweb/config.local.php. */
function empw_conf(array $erp, array $e): array {
    if ($e['v'] === '0') return $erp;
    $b = $e['base']; $fora = dirname(__DIR__, 3); $propi = (array)(((array)($erp['empresas_conf'] ?? []))[$b] ?? []); unset($propi['base'], $propi['host'], $propi['user'], $propi['password'], $propi['port']);
    return array_replace($erp, ['empresa' => '1', 'aeat_certs' => [], 'mail_from' => null, 'pdf_dir' => rtrim((string)(($erp['pdf_dir'] ?? '') ?: $fora . '/fleca360-pdf'), '/\\') . '/empresa_' . $b,
        'formats_dir' => rtrim((string)(($erp['formats_dir'] ?? '') ?: $fora . '/fleca360-formats'), '/\\') . '/empresa_' . $b], $propi, ['base' => $b]);
}

/** Es pot donar d'alta una altra empresa? $n = les que ja hi ha (també les aturades: ocupen lloc). */
function empw_hi_ha(): int {
    $c = empw_cfg(); $cen = empw_base_ok($c['central']) ? $c['central'] : 'tpvweb_central'; $def = (string)$c['base'];
    $b = []; foreach (empw_qt("SELECT base_datos FROM `$cen`.empresas WHERE COALESCE(base_datos, '') <> ''") as $f) $b[strtolower((string)$f['base_datos'])] = 1;
    if (empw_base_ok($def) && empw_qt("SELECT 1 x FROM `$def`.empresa LIMIT 1")) $b[strtolower($def)] = 1;
    return count($b);
}
function empw_hi_cap(): bool { return empw_hi_ha() < empw_max(); }
function empw_ple_txt(): string { $m = empw_max(); return $m === 1 ? "En esta web solo puede haber una empresa. Para permitir más: 'max_empresas' => 3 en erpweb/config.local.php." : "Esta web ya tiene el máximo de empresas ($m). Se cambia en erpweb/config.local.php, 'max_empresas'."; }

/** Les sessions de l'Oficina quan hi ha diverses empreses: cada una porta escrita la seva. Si algú posa el número d'una sessió a la galeta d'una altra
 *  empresa, allà no hi ha res (si no, qui entra a una entraria a totes). Les de la primera empresa queden com sempre. */
final class EmpwSessio extends SessionHandler implements SessionUpdateTimestampHandlerInterface {
    private string $marca;
    public function __construct(string $v) { $this->marca = $v === '0' ? '' : "\x01" . $v . "\n"; }
    private function treu(string $d): string {
        if ($this->marca === '') return str_starts_with($d, "\x01") ? '' : $d;
        return str_starts_with($d, $this->marca) ? substr($d, strlen($this->marca)) : '';
    }
    public function read(string $id): string|false { $d = parent::read($id); return $d === false ? false : $this->treu($d); }
    public function write(string $id, string $data): bool { return parent::write($id, $this->marca . $data); }
    public function validateId(string $id): bool { $d = parent::read($id); return is_string($d) && $this->treu($d) !== ''; }   // strict_mode: un número que no és d'aquí se'n fa un de nou
    public function updateTimestamp(string $id, string $data): bool { return $this->write($id, $data); }
}
