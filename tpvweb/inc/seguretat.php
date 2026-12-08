<?php
// SEGURETAT COMUNA de la Caixa, l'Oficina i la portada (ERP 2.548 / TPV 4.20, 07/12/2026, revisió de seguretat demanada per l'usuari).
// No depèn de res més: el carreguen tpvweb/inc/app.php, erpweb/inc/app.php i index.php.
//  - seg_secret(): secret d'aquest servidor, a l'atzar, en un fitxer FORA de la web (mai a GitHub ni a la base de dades).
//  - Pas d'entrada del terminal (galeta f360_ent) SIGNAT: abans qualsevol se'l podia escriure i fer veure que havia passat per l'entrada.
//  - Límit de la LLAVE MAESTRA, el mateix per als dos programes: abans hi havia pantalles on es podia provar sense parar.
//  - Límit per TREBALLADOR: 20 contrasenyes dolentes en 15 minuts, vinguin d'on vinguin.
declare(strict_types=1);

const SEG_FINESTRA = 900;       // 15 minuts
const SEG_MESTRA_MAX = 30;      // claus dolentes DIFERENTS des de la mateixa connexió (les dels treballadors també hi compten: per això no són 6)
const SEG_TREB_MAX = 20;

/** Secret d'aquesta instal·lació. Carpeta germana de la web; si no s'hi pot escriure, tpvweb/data (tancada); si tampoc, surt de la configuració. */
function seg_secret(?string &$on = null): string {   // $on: 'fora' de la web, 'data' o 'config' (estat.php)
    static $s = null, $lloc = ''; if ($s !== null) { $on = $lloc; return $s; }
    $arrel = dirname(__DIR__, 2);
    foreach ([dirname($arrel) . '/fleca360-claus', $arrel . '/tpvweb/data'] as $i => $dir) {
        if (!@is_dir($dir) && !@mkdir($dir, $i ? 0775 : 0700, true) && !@is_dir($dir)) continue;
        $fp = @fopen($dir . '/.f360_' . substr(sha1((string)realpath($arrel)), 0, 12), 'c+'); if (!$fp) continue;
        $v = '';
        if (flock($fp, LOCK_EX)) {
            $v = trim((string)stream_get_contents($fp));
            if (!preg_match('/^[a-f0-9]{64}$/', $v)) {
                $v = bin2hex(random_bytes(32)); rewind($fp);
                if (!ftruncate($fp, 0) || fwrite($fp, $v) !== 64 || !fflush($fp)) $v = '';
                @chmod($dir . '/.f360_' . substr(sha1((string)realpath($arrel)), 0, 12), 0600);
            }
            flock($fp, LOCK_UN);
        }
        fclose($fp);
        if ($v !== '') { $on = $lloc = $i ? 'data' : 'fora'; return $s = $v; }
    }
    error_log('fleca360 seguretat: no es pot desar el secret del servidor; es fa servir el de la configuració');
    $on = $lloc = 'config'; $c = []; ob_start();
    foreach (['/tpvweb/config.local.php', '/erpweb/config.local.php'] as $f) if (is_file($arrel . $f)) { $x = (array)(require $arrel . $f); foreach (['password', 'clave_maestra', 'admin_password', 'clave', 'base'] as $k) $c[] = (string)($x[$k] ?? ''); }
    ob_end_clean();
    if (implode('', $c) === '') return $s = bin2hex(random_bytes(32));   // sense cap clau configurada: res no queda signat d'una petició a l'altra
    return $s = hash('sha256', 'fleca360|' . $arrel . '|' . implode('|', $c));
}
function seg_hmac(string $us, string $txt): string { return hash_hmac('sha256', $us . '|' . $txt, seg_secret()); }

/** Ha canviat el servidor, el port o l'usuari d'una connexió que té una contrasenya guardada? Llavors s'ha de tornar a escriure
 *  (si no, n'hi havia prou de posar un servidor propi i prémer «Provar» per quedar-se la contrasenya). Deixar el servidor buit no compta. */
function seg_canvi_servidor(array $vell, array $nou): bool {
    if ((string)($vell['clave'] ?? '') === '' || trim((string)($nou['host'] ?? '')) === '') return false;
    $n = fn(array $x): array => [strtolower(trim((string)($x['host'] ?? ''))), (int)($x['puerto'] ?? 0), trim((string)($x['usuario'] ?? '')), !empty($x['proxy']) ? strtolower(trim((string)($x['proxy_host'] ?? ''))) : ''];
    return $n($vell) !== $n($nou) || (!empty($vell['ftps']) && empty($nou['ftps']));
}

// ---- Pas d'entrada del terminal: «tipus.terminal.hora.signatura», lligat a l'aparell (tpv_disp). Val fins a mitjanit, com abans. ----
/** ERP 2.623: l'empresa d'aquesta petició quan la web en té diverses (erpweb/inc/empreses.php); '' = la primera o l'única. El terminal 1 d'una empresa no és
 *  el terminal 1 d'una altra: el pas es signa amb l'empresa. Si ningú no l'ha dit encara (portada), la de la galeta. */
function seg_emp(?string $posa = null): string {
    static $e = null; if ($posa !== null) $e = $posa;
    if ($e === null) { $c = is_string($_COOKIE['f360_web'] ?? null) ? $_COOKIE['f360_web'] : ''; $e = preg_match('/^[a-z0-9-]{2,40}$/D', $c) ? $c : ''; }
    return $e;
}
function seg_pas_us(): string { return seg_emp() === '' ? 'pas' : 'pas@' . seg_emp(); }
function seg_pas_fes(string $tip, int $ter, string $disp): string {
    $b = $tip . '.' . $ter . '.' . time();
    return $b . '.' . substr(seg_hmac(seg_pas_us(), $b . '|' . $disp), 0, 40);
}
/** ['tip' => adm|tpv|obr|ofi|fei (2.608: treballs a fer), 'ter' => número] si la galeta és bona, d'avui i d'aquest aparell; si no, null. */
function seg_pas(): ?array {
    if (!preg_match('/^((adm|tpv|obr|ofi|fei)\.(\d{1,4})\.(\d{9,11}))\.([a-f0-9]{40})$/D', (string)($_COOKIE['f360_ent'] ?? ''), $m)) return null;
    $disp = (string)($_COOKIE['tpv_disp'] ?? ''); if ($disp === '') return null;
    if (!hash_equals(substr(seg_hmac(seg_pas_us(), $m[1] . '|' . $disp), 0, 40), $m[5])) return null;
    return date('Y-m-d', (int)$m[4]) === date('Y-m-d') ? ['tip' => $m[2], 'ter' => (int)$m[3]] : null;
}

// ---- Comptadors (fitxers a la carpeta temporal, amb pany: dues peticions alhora no es trepitgen) ----
/** La connexió: la IP (en IPv6, la xarxa /64, que és d'una sola casa). */
function seg_ip(): string {
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? ''); $b = @inet_pton($ip);
    return $b !== false && strlen($b) === 16 ? bin2hex(substr($b, 0, 8)) : $ip;
}
/** Llegeix i canvia un comptador. $f rep les dades i torna les noves (null = no tocar, [] = esborrar). Torna les dades d'abans. */
function seg_compta(string $clau, ?callable $f = null): array {
    $ruta = sys_get_temp_dir() . '/f360seg_' . substr(seg_hmac('compta', $clau), 0, 32) . '.json';
    if (!$f && !is_file($ruta)) return [];
    $fp = @fopen($ruta, 'c+'); if (!$fp) return [];
    flock($fp, LOCK_EX);
    $d = json_decode((string)stream_get_contents($fp), true); $d = is_array($d) ? $d : [];
    if ($f && ($n = $f($d)) !== null) { rewind($fp); ftruncate($fp, 0); fwrite($fp, (string)json_encode($n)); fflush($fp); }
    flock($fp, LOCK_UN); fclose($fp);
    return $d;
}
/** Fallades (hora) que encara compten. */
function seg_vives(array $d): array { $l = time() - SEG_FINESTRA; return array_filter($d, fn($t) => is_int($t) && $t > $l); }

/** Apunta l'intent ABANS de comprovar la clau (cent peticions alhora també compten cent) i diu si encara es pot provar. */
function seg_intent(string $clau, string $id, int $max): bool {
    $pot = true;
    seg_compta($clau, function (array $d) use ($id, $max, &$pot) {
        $d = seg_vives($d);
        if (!isset($d[$id]) && count($d) >= $max) { $pot = false; return null; }
        $d[$id] = time(); return $d;
    });
    return $pot;
}
function seg_intent_treu(string $clau, string $id): void { seg_compta($clau, function (array $d) use ($id) { unset($d[$id]); return $d; }); }

/** LLAVE MAESTRA: $claus = les que valen (xifrades o no). Massa claus diferents des d'una connexió → no s'accepta durant 15 minuts
 *  (les contrasenyes dels treballadors continuen valent). La mateixa clau repetida només compta una vegada. */
function seg_mestra(array $claus, string $in): bool {
    $id = 'k' . substr(seg_hmac('mestra', $in), 0, 12); $on = 'mestra|' . seg_ip();
    if (!seg_intent($on, $id, SEG_MESTRA_MAX)) { error_log('fleca360 seguretat: massa claus provades com a llave maestra'); return false; }
    foreach ($claus as $m) if (str_starts_with($m, '$2y$') || str_starts_with($m, '$argon') ? password_verify($in, $m) : hash_equals($m, $in)) { seg_intent_treu($on, $id); return true; }
    return false;
}

/** LA CONTRASENYA D'UN TREBALLADOR ($cod): $guardada = la de la fitxa, $escrita = la que ha posat. Buida no val mai. */
function seg_clau_treb(int $cod, ?string $guardada, string $escrita): bool {
    $g = trim((string)$guardada); $e = trim($escrita);
    if ($g === '' || $e === '') return false;
    $on = 'treb|' . $cod; $id = 'i' . bin2hex(random_bytes(6));
    if (!seg_intent($on, $id, SEG_TREB_MAX)) { error_log('fleca360 seguretat: treballador ' . $cod . ' aturat per massa contrasenyes dolentes'); return false; }
    if (!seg_clau_igual($g, $e)) return false;
    seg_intent_treu($on, $id); return true;
}
/** Contrasenya sense dir qui és (es busca entre els treballadors): aquí no es compta per treballador; ho frena qui ho crida. */
function seg_clau_igual(?string $guardada, string $escrita): bool {
    $g = trim((string)$guardada); $e = trim($escrita);
    if ($g === '' || $e === '') return false;
    if (!seg_clau_xifrada($g)) return hash_equals($g, $e);   // encara sense xifrar
    $p = explode('$', $g); if (count($p) !== 4) return false;
    if (!hash_equals(seg_kid(), $p[1])) { static $dit = false; if (!$dit) error_log('fleca360 seguretat: hi ha contrasenyes xifrades amb el secret d\'un altre servidor'); $dit = true; return false; }
    return hash_equals($p[3], substr(seg_hmac('clau', $p[2] . '|' . $e), 0, 40));
}

// ---- CONTRASENYES XIFRADES (ERP 2.550 / TPV 4.21, 07/12/2026, l'usuari: «el tema seguridad … es importante») ----
// trabajo.g_cla i t13tra.g_cla: «h1$servidor$sal$resum». No es pot tornar enrere: ningú no la pot llegir, ni el programa. Com que són de 4 a 7 xifres,
// el resum porta el secret del servidor: amb una còpia de la base de dades sola no es poden endevinar provant-les totes.
// Si es perd el secret (o es passa la base a un altre servidor) ningú no hi entra amb la seva: cal la llave maestra, i cadascú se'n fa una de nova (activar.php).
function seg_kid(): string { return substr(seg_hmac('kid', ''), 0, 8); }
function seg_clau_xifrada(?string $g): bool { return str_starts_with(trim((string)$g), 'h1$'); }
function seg_clau_fes(string $clau): string { $s = bin2hex(random_bytes(8)); return 'h1$' . seg_kid() . '$' . $s . '$' . substr(seg_hmac('clau', $s . '|' . trim($clau)), 0, 40); }
/** El que s'ha de desar a g_cla: xifrada si aquesta base ja hi està preparada; si no, com abans. */
function seg_clau_desar(PDO $pd, string $base, string $clau): string { return seg_claus_dia($pd, $base) === 'xifrades' ? seg_clau_fes($clau) : mb_substr(trim($clau), 0, 10); }

/** Posa al dia les contrasenyes de la base d'una empresa (trabajo i, si hi és, t13tra) i diu com estan:
 *  'xifrades' · 'secret' (no hi ha fitxer de secret) · 'compartida' (un altre servidor fa servir la base: no les entendria) · 'esperant' (10 minuts, perquè
 *  l'altre servidor, si n'hi ha, s'hi apunti) · 'ocupada' (dins d'una transacció) · 'error'. Mentre no siguin 'xifrades' tot funciona com abans. */
function seg_claus_dia(PDO $pd, string $base): string {
    static $fet = []; if (isset($fet[$base])) return $fet[$base];
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $base)) return 'error';
    if ($pd->inTransaction()) return 'ocupada';   // ALTER tancaria la transacció
    $q = function (string $sql, array $p = []) use ($pd): array { $s = $pd->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); };
    $x = function (string $sql, array $p = []) use ($pd): int { $s = $pd->prepare($sql); $s->execute($p); return $s->rowCount(); };
    try {
        seg_secret($on); if ($on !== 'fora' && $on !== 'data') return $fet[$base] = 'secret';
        $kid = seg_kid(); $ara = time(); $T = "`$base`.seg_servidor";
        $pd->exec("CREATE TABLE IF NOT EXISTS $T (kid CHAR(8) NOT NULL PRIMARY KEY, des INT NOT NULL, vist INT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $jo = null; $altres = 0;
        foreach ($q("SELECT kid, des, vist FROM $T") as $r) { if ($r['kid'] === $kid) $jo = $r; elseif ((int)$r['vist'] > $ara - 30 * 86400) $altres++; }
        if (!$jo) $x("INSERT IGNORE INTO $T (kid, des, vist) VALUES (?, ?, ?)", [$kid, $ara, $ara]);
        elseif ((int)$jo['vist'] < $ara - 3600) $x("UPDATE $T SET vist = ? WHERE kid = ?", [$ara, $kid]);
        if ($altres) return $fet[$base] = 'compartida';
        if (!$jo || (int)$jo['des'] > $ara - 600) return $fet[$base] = 'esperant';
        $cols = fn(): array => array_column($q("SELECT LOWER(c.table_name) t, c.character_maximum_length n FROM information_schema.columns c JOIN information_schema.tables b
            ON b.table_schema = c.table_schema AND b.table_name = c.table_name AND b.table_type = 'BASE TABLE'
            WHERE c.table_schema = ? AND c.table_name IN ('trabajo', 't13tra') AND c.column_name = 'g_cla'", [$base]), 'n', 't');
        $l = $cols(); if (!isset($l['trabajo'])) return $fet[$base] = 'error';
        $curt = false; foreach ($l as $t => $n) if ((int)$n < 100) { $curt = true; $pd->exec("ALTER TABLE `$base`.`$t` MODIFY g_cla VARCHAR(100) NULL"); }
        if ($curt) { $l = $cols(); foreach ($l as $n) if ((int)$n < 100) return $fet[$base] = 'error'; }   // primer totes amples: si no, es tallarien en copiar-les
        $sense = "TRIM(COALESCE(g_cla, '')) <> '' AND g_cla NOT LIKE 'h1$%'";
        foreach ($q("SELECT g_cod, g_cla FROM `$base`.trabajo WHERE $sense") as $r) {
            $nova = seg_clau_fes((string)$r['g_cla']);
            if ($x("UPDATE `$base`.trabajo SET g_cla = ? WHERE g_cod = ? AND g_cla = ?", [$nova, $r['g_cod'], $r['g_cla']]) && isset($l['t13tra']))
                $x("UPDATE `$base`.t13tra SET g_cla = ? WHERE g_cod = ? AND g_cla = ?", [$nova, $r['g_cod'], $r['g_cla']]);
        }
        if (isset($l['t13tra'])) foreach ($q("SELECT DISTINCT g_cod, g_cla FROM `$base`.t13tra WHERE $sense") as $r)
            $x("UPDATE `$base`.t13tra SET g_cla = ? WHERE g_cod = ? AND g_cla = ?", [seg_clau_fes((string)$r['g_cla']), $r['g_cod'], $r['g_cla']]);
        return $fet[$base] = 'xifrades';
    } catch (Throwable $e) { error_log('fleca360 seguretat claus: ' . $e->getMessage()); return $fet[$base] = 'error'; }
}