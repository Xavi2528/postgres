<?php
// ENVIAR DADES A LES BOTIGUES (2.157, 28/11/2026, l'usuari: «Todos los 13», «se pone un selector de lo que quieres enviar»).
// Com FACWIN Enviar.pas (TFrmEnvia.Envia): per a cada botiga triada es fa un paquet .MMM amb les taules Paradox de la caixa
// (les plantilles són a tpvweb/inc/mmm, les mateixes que fa servir la caixa) i es puja a l'FTP, carpeta \TPVWIN.
// Nom com FACWIN: R + botiga (2 xifres) + dia + mes + hora + minut + any de l'empresa + .MMM. La caixa (tpvwin o tpvweb Rebre dades) el recull.
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/tpvweb/inc/paradox.php';
require_once dirname(__DIR__, 2) . '/tpvweb/inc/mmm.php';

/** Les 13 caselles de FACWIN (DBDAT1..13), en el seu ordre. */
const FW_ENV = [
    1 => 'Articles', 2 => 'Configuració Pantalla', 3 => 'Treballadors', 4 => 'Clients Caixa', 5 => 'Textes / Torn',
    6 => 'Taules', 7 => 'Tipus Moviments', 8 => 'Configuració Tiquet', 9 => 'Tarifa', 10 => 'APPCC',
    11 => 'Missatge', 12 => 'Albarans FACWIN', 13 => 'Imatges (BMP)',
];

function fw_env_pl(string $n): string {
    $f = dirname(__DIR__, 2) . '/tpvweb/inc/mmm/' . $n;
    if (!is_file($f)) throw new RuntimeException('Falta la plantilla ' . $n);
    return (string)file_get_contents($f);
}
/** Files d'una taula si existeix a la base (si no, null). */
function fw_env_q(string $sql, array $p = []): ?array { try { return q($sql, $p); } catch (Throwable $e) { return null; } }
function fw_env_hi_ha(string $t): bool { try { q("SELECT 1 FROM `$t` LIMIT 1"); return true; } catch (Throwable $e) { return false; } }

/**
 * Fa el paquet d'una botiga. $on = caselles marcades [n => true]; $per = període de la tarifa (1-8); $des/$fin = dates dels albarans;
 * $msg = documents de missatge triats. Torna [nom, contingut, resum [text...], avisos [text...], missatges enviats].
 */
function fw_env_paquet(int $tie, array $on, int $per, string $des, string $fin, array $msg): array {
    $taules = []; $fitxers = []; $resum = []; $avisos = [];
    $ten = q1('SELECT * FROM t49ten WHERE em_cod = ?', [$tie]) ?? [];
    $emp = fw_env_q('SELECT * FROM t49emp WHERE em_cod = ?', [$tie]); $emp = $emp[0] ?? [];
    $afegeix = function (string $nom, string $pl, array $files, ?string $px = null) use (&$taules, &$resum) {
        $taules[$nom] = [$pl, $files, $px]; $resum[] = $nom . ' (' . count($files) . ')';
    };

    if (!empty($on[1])) {   // Articles: els de la caixa (ART_TIE); botiga de BLATS (EM_BL) només els que tenen codi BLATS
        $sql = 'SELECT * FROM articles WHERE art_tie <> 0 ORDER BY art_cod';   // 2.757: sense el filtre BLATS (el camp ja no hi és)
        $art = [];
        foreach (q($sql) as $a) $art[] = [
            'art_cod' => $a['art_cod'], 'art_codp' => $a['art_enva'], 'art_des' => $a['art_des'], 'art_gru' => $a['art_codf'], 'art_ven' => $a['art_gru'],
            'art_cai' => $a['art_tpv'], 'art_iva' => $a['art_iva'], 'art_st' => $a['art_st'], 'art_min' => $a['art_min'], 'art_col' => $a['art_col'],
            'art_pts' => $a['art_pts'], 'art_pes' => $a['art_pes'], 'art_bar' => $a['art_bar'], 'art_dia' => $a['art_cdia'], 'art_tex' => $a['art_tex'],
            'art_bmp' => $a['art_bmp'], 'art_imag' => $a['art_baj'], 'art_bl' => $a['art_bl']];
        $afegeix('T11ART.db', 'T11ART.db', $art, 'T11ART.PX');
        $afegeix('T11ARTM.db', 'T11ARTM.db', fw_env_q('SELECT * FROM cen_t11artm') ?? []);
        $afegeix('T11ARTB.db', 'T11ARTB.db', fw_env_q('SELECT * FROM cen_t11artb') ?? []);
        $afegeix('T31VEN.DB', 'T31VEN.db', fw_env_q('SELECT g_cod, g_des FROM gart ORDER BY g_cod') ?? []);
        $afegeix('T32CAI.DB', 'T32CAI.db', fw_env_q('SELECT * FROM cen_t32cai') ?? []);
    }
    if (!empty($on[2])) {   // Configuració Pantalla: la pantalla de la botiga (EM_PANT) → T15CONF i T33PAN
        $pan = (int)($ten['em_pant'] ?? 0);
        if ($pan > 0) {
            $afegeix('T15CONF.db', 'T15CONF.db', q('SELECT * FROM t15cp WHERE num = ?', [$pan]));
            $afegeix('T33PAN.DB', 'T33PAN.db', q('SELECT * FROM t15gp WHERE num = ?', [$pan]));
        } else $avisos[] = 'Configuració Pantalla: la botiga no té pantalla assignada.';
    }
    if (!empty($on[9])) {   // Tarifa: les tarifes de la botiga (t49tar) → T11ARTN, i els seus preus del període → T11TAR (PV1 = tarifa TPV)
        $nomt = []; $tar = []; $pv = 'pv' . $per; $dto = 'dto' . $per;
        $cols = array_column(q('SHOW COLUMNS FROM artpreu'), 'Field'); if (!in_array($pv, $cols, true)) { $pv = 'pv1'; $dto = 'dto1'; $avisos[] = "Tarifa: el període $per no existeix, s'envia el 1."; }
        foreach (q('SELECT n.g_cod, n.g_des, t.g_cli, t.g_tra FROM artnomt n JOIN t49tar t ON t.g_cod = n.g_cod AND t.g_tie = ? ORDER BY n.g_cod', [$tie]) as $n) {
            $nomt[] = $n;
            foreach (q("SELECT art_cod, art_tar, `$pv` pv1, `$dto` dto1 FROM artpreu WHERE art_tar = ?", [$n['g_cod']]) as $p) $tar[] = $p;
        }
        if ($nomt) { $afegeix('T11ARTN.db', 'T11ARTN.db', $nomt); $afegeix('T11TAR.db', 'T11TAR.db', $tar, 'T11TAR.PX'); }
        else $avisos[] = 'Tarifa: la botiga no té cap tarifa (Botigues › tarifes).';
    }
    if (!empty($on[8])) {   // Configuració Tiquet: la fila de la botiga (t49emp) amb EM_TERM = botiga
        if ($emp) { $emp['em_term'] = $tie; $afegeix('T51EMP.DB', 'T51EMP.db', [$emp]); }
        else $avisos[] = 'Configuració Tiquet: la botiga no en té.';
    }
    if (!empty($on[3])) {   // Treballadors: els de TPV; G_TIE = treballa en aquesta botiga (t13ten)
        $seus = array_flip(array_map('strval', array_column(fw_env_q('SELECT g_cod FROM t13ten WHERE g_tie = ?', [$tie]) ?? [], 'g_cod')));
        $tr = [];
        foreach (q('SELECT * FROM trabajo WHERE g_tpv <> 0 ORDER BY g_cod') as $t) { $t['g_tie'] = isset($seus[(string)$t['g_cod']]) ? 1 : 0; $tr[] = $t; }
        // 2.550: el tpvwin no entén les contrasenyes xifrades; si s'enviessin, els treballadors d'aquella botiga no podrien entrar
        if (array_filter($tr, fn($t) => seg_clau_xifrada((string)($t['g_cla'] ?? '')))) $avisos[] = 'Treballadors: no s\'envien, perquè les contrasenyes són xifrades i el tpvwin no les entén. A la botiga es queden els que hi ha.';
        else $afegeix('T13TRA.db', 'T13TRA.db', $tr, 'T13TRA.PX');
    }
    if (!empty($on[4])) $afegeix('T12TRAS.db', 'T12TRAS.db', q('SELECT * FROM clitpv WHERE cli_tie = ? ORDER BY cli_cod', [$tie]));   // Clients Caixa de la botiga
    if (!empty($on[5])) {   // Textes / Torn
        $tx = 0;
        foreach (['t43tex' => ['T43TEX.db', 'T43TEX.PX'], 't43texn' => ['T43TEXN.db', null]] as $t => [$pl, $px]) if (fw_env_hi_ha($t)) { $afegeix($pl, $pl, q("SELECT * FROM `$t`"), $px); $tx++; }
        if (!$tx) $avisos[] = 'Textes: a la base no hi ha la taula de textes (T43TEX), només s\'envien els torns.';
        $afegeix('T49TURNO.db', 'T49TURNO.db', fw_env_q('SELECT * FROM cen_t49turno') ?? []);
    }
    if (!empty($on[6])) {   // Taules (mesas)
        if (fw_env_hi_ha('t34mes')) $afegeix('T34MES.DB', 'T34MES.db', q(fw_env_q('SHOW COLUMNS FROM t34mes LIKE \'tienda\'') ? 'SELECT * FROM t34mes WHERE tienda = ' . $tie : 'SELECT * FROM t34mes'), 'T34MES.PX');
        else $avisos[] = 'Taules: a la base no hi ha la taula de taules (T34MES).';
    }
    if (!empty($on[7])) $afegeix('T41TIP.db', 'T41TIP.db', fw_env_q('SELECT * FROM t41tip') ?? []);   // Tipus Moviments
    if (!empty($on[10])) {   // APPCC: les tasques d'aquesta botiga (t61apc) amb el text de la seva fitxa (t61apc1)
        $ap = q('SELECT a.*, COALESCE(b.g_tex, \'\') g_tex FROM t61apc a JOIN t61apc1 b ON b.g_cod = a.g_cod WHERE a.g_tie = ?', [$tie]);
        $afegeix('T61APC2.DB', 'T61APC2.db', $ap);
    }
    if (!empty($on[12])) {   // Albarans FACWIN: les línies dels albarans del client de la botiga (EM_CLI, sèrie EM_SER) entre dates → T72TRAS
        $cli = trim((string)($ten['em_cli'] ?? '')); $ser = trim((string)($ten['em_ser'] ?? ''));
        if ($cli === '') $avisos[] = 'Albarans FACWIN: la botiga no té client.';
        else {
            $cab = q('SELECT alb_fec, alb_via, COUNT(*) n FROM albcab WHERE alb_fec >= ? AND alb_fec <= ? AND alb_serie = ? AND alb_cli = ? GROUP BY alb_fec, alb_via HAVING COUNT(*) > 1', [$des, $fin, $ser, $cli]);
            if ($cab) throw new RuntimeException('Albarans FACWIN: hi ha més d\'un albarà del mateix dia i viatge (a la caixa sortiria clau repetida). Botiga ' . $tie . '.');
            $ls = []; $ant = null; $num = 0;
            foreach (q('SELECT lin_clave, lin_fec, lin_num, lin_art, lin_des, lin_via, lin_can FROM alblin WHERE lin_fec >= ? AND lin_fec <= ? AND lin_serie = ? AND lin_cli = ? AND lin_can > 0 ORDER BY lin_clave, lin_num', [$des, $fin, $ser, $cli]) as $l) {
                if ($l['lin_clave'] !== $ant) { $ant = $l['lin_clave']; $num = 0; }
                $ls[] = ['lin_fec' => $l['lin_fec'], 'lin_via' => $l['lin_via'], 'lin_num' => ++$num, 'lin_art' => $l['lin_art'], 'lin_des' => $l['lin_des'],
                         'lin_can' => $l['lin_can'], 'lin_ser' => $l['lin_can'], 'lin_win' => $l['lin_clave']];   // LIN_SER = LIN_CAN com FACWIN
            }
            if ($ls) $afegeix('T72TRAS.DB', 'T72TRAS.db', $ls); else $avisos[] = 'Albarans FACWIN: no hi ha albarans entre aquestes dates.';
        }
    }
    $msgEnv = [];
    if (!empty($on[11])) {   // Missatge: els triats (encara no enviats)
        $ms = [];
        foreach ($msg as $d) if ($r = fw_env_q('SELECT * FROM t90men WHERE g_doc = ?', [$d])) { $ms[] = $r[0]; $msgEnv[] = $d; }
        if ($ms) $afegeix('T90TRAS.DB', 'T90TRAS.db', $ms); else $avisos[] = 'Missatge: no se n\'ha triat cap.';
    }
    if (!empty($on[13])) {   // Imatges (BMP) dels botons
        $n = 0; foreach (glob(dirname(__DIR__, 2) . '/tpvweb/assets/bmp/*.{bmp,BMP,jpg,JPG,png,PNG}', GLOB_BRACE) ?: [] as $f) { $fitxers[basename($f)] = (string)file_get_contents($f); $n++; }
        $resum[] = 'BMP (' . $n . ')';
    }
    if (!$taules && !$fitxers) throw new RuntimeException('Botiga ' . $tie . ': no hi ha res per enviar.' . ($avisos ? ' ' . implode(' ', $avisos) : ''));

    $fich = [];
    foreach ($taules as $nom => [$pl, $files, $px]) {
        [$db, $pxd] = px_tabla(fw_env_pl($pl), $files, $px !== null ? fw_env_pl($px) : null);
        $fich[$nom] = $db; if ($pxd !== null) $fich[preg_replace('/\.db$/i', '.PX', $nom)] = $pxd;
    }
    $fich += $fitxers;
    $nomP = 'R' . str_pad((string)$tie, 2, '0', STR_PAD_LEFT) . date('dmHi') . any_actual() . '.MMM';
    return [$nomP, mmm_paquete($fich), $resum, $avisos, $msgEnv];
}

/** 2.288 (01/12/2026, l'usuari: «no troba la carpeta TPVWIN ni CENTRAL»): entra a la carpeta com FACWIN (Recibe.pas: ChangeDir('\CENTRAL')):
 *  tal com està escrita, amb «\» com FACWIN, amb «/», relativa a on deixa l'FTP en entrar, sense distingir majúscules i un nivell més avall
 *  (p. ex. /httpdocs/CENTRAL). Torna true si hi ha entrat. */
function fw_ftp_entrar($con, string $dir): bool {
    $rel = trim(str_replace('\\', '/', $dir), '/ ');
    if ($rel === '') return true;
    $ini = @ftp_pwd($con) ?: '/';
    foreach (array_unique([$dir, '\\' . str_replace('/', '\\', $rel), $rel, '/' . $rel]) as $d) { if ($d !== '' && @ftp_chdir($con, $d)) return true; @ftp_chdir($con, $ini); }
    $noms = function () use ($con): array { $l = @ftp_nlist($con, '.'); if ($l === false) $l = @ftp_nlist($con, ''); return array_values(array_filter(array_map(fn($x) => basename(str_replace('\\', '/', (string)$x)), $l ?: []), fn($x) => $x !== '.' && $x !== '..')); };
    $ci = function () use ($con, $rel, $noms): bool {
        $ini = @ftp_pwd($con) ?: '/';
        foreach (explode('/', $rel) as $p) { $ok = false; foreach ($noms() as $f) if (strcasecmp($f, $p) === 0 && @ftp_chdir($con, $f)) { $ok = true; break; } if (!$ok) { @ftp_chdir($con, $ini); return false; } }
        return true;
    };
    if ($ci()) return true;
    foreach ($noms() as $sub) { if (!@ftp_chdir($con, $sub)) continue; if ($ci()) return true; @ftp_chdir($con, $ini); }
    return false;
}
/** El que hi ha a la carpeta on deixa l'FTP en entrar (per dir-ho quan no es troba la carpeta). */
function fw_ftp_que_hi_ha($con): string {
    $l = @ftp_nlist($con, '.'); if ($l === false) $l = @ftp_nlist($con, '');
    $l = array_values(array_filter(array_map(fn($x) => basename(str_replace('\\', '/', (string)$x)), $l ?: []), fn($x) => $x !== '.' && $x !== '..'));
    return ' ' . (@ftp_pwd($con) ?: '/') . ': ' . ($l ? implode(', ', array_slice($l, 0, 20)) : '(buida o no es veu: prova de canviar el mode passiu)');
}
/** Puja el paquet a l'FTP (carpeta Rebre de la connexió, \TPVWIN). Si no acaba, l'esborra de l'FTP (com FACWIN). */
function fw_env_ftp(array $c, string $nom, string $dades, ?string $dirFix = null): void {   // 2.773: $dirFix = una altra carpeta (la Z va a la d'Enviar, \CENTRAL, com la Caixa)
    if ($c['host'] === '') throw new RuntimeException('Falta la connexió FACWIN (carpeta Connexió FTP).');
    if (!function_exists('ftp_connect')) throw new RuntimeException('El PHP del servidor no té l\'extensió FTP.');
    $con = $c['ftps'] ? @ftp_ssl_connect($c['host'], (int)$c['puerto'], 20) : @ftp_connect($c['host'], (int)$c['puerto'], 20);
    if (!$con) throw new RuntimeException('No es pot connectar amb ' . $c['host'] . ':' . $c['puerto'] . '.');
    try {
        if (!@ftp_login($con, $c['usuario'], $c['clave'])) throw new RuntimeException('El servidor FTP no accepta l\'usuari o la clau.');
        if (defined('FTP_USEPASVADDRESS')) @ftp_set_option($con, FTP_USEPASVADDRESS, false);
        @ftp_pasv($con, (bool)$c['pasivo']);
        $dir = $dirFix ?? (string)($c['carpeta_rebre'] ?: '/TPVWIN');
        if (!fw_ftp_entrar($con, $dir)) throw new RuntimeException('No es troba la carpeta ' . $dir . ' a l\'FTP. Hi ha a' . fw_ftp_que_hi_ha($con));
        $tmp = tmpfile(); fwrite($tmp, $dades); rewind($tmp);
        if (!@ftp_fput($con, $nom, $tmp, FTP_BINARY)) { @ftp_delete($con, $nom); throw new RuntimeException('No s\'ha pogut pujar ' . $nom . '.'); }
        fclose($tmp);
    } finally { @ftp_close($con); }
}
