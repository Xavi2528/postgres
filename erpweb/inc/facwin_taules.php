<?php
// Taules de FACWIN a la base (2.307, 02/12/2026): a quina taula va cada fitxer .DB i quines files hi falten.
// Comú a Utilitats › Actualitzar dades de FACWIN (facwin.php) i al programa de les botigues amb tpvwin (tpvwin_agent.php).
// (sense strict_types, com facwin.php d'on surt)

const FW_SALTA = ['empresa', 'terminal', 'aviso', 'avisog', 'avisot'];         // taules que aquí no s'actualitzen
// 2.593 (08/12/2026, l'usuari: «con mi código me dice clave incorrecta»): amb «Matxacar», la fitxa de FACWIN també trepitjava la contrasenya i els permisos
// dels treballadors. Aquestes columnes, als que ja hi són, són sempre les d'aquí (els nous entren sencers)
const FW_NO_MATXACAR = ['trabajo' => ['g_cla', 'g_clw', 'g_ac', 'g_acc', 'g_ofi', 'g_ob', 'g_vser', 'g_incid'], 't13tra' => ['g_cla', 'g_acc']];
const FW_DOCS = ['facrec', 'facrem', 'lotes', 'horcab', 'horlin', 'jornada', 't42mov', 't23sal', 't44cre', 't61apc3', 't70encl'];  // documents sense columna `any` que també van per data
const FW_DATES = ['alb_fec', 'lin_fec', 'cob_fec', 'tpv_fec', 'num_fec', 'g_fec'];
// 2.156: paquets de les caixes (R....MMM, tpvweb/inc/envio.php i tpvwin): taula del paquet → taula de la base (com FACWIN Recibe1)
const FW_TRAS = ['t21tras' => 't21cab', 't21trasl' => 't21lin', 't24tras' => 't24cie', 't42tras' => 't42mov', 't44tras' => 't44cre',
                 't71tras' => 't71enc', 't71trasl' => 't71encl', 't73tras' => 't73alb', 't73trasl' => 't73albl', 't72tras' => 't72ped'];

/** Taula de la base on va un fitxer .DB del paquet: [taula, columnes [nom => tipus], clau, autoincrement, és document, columna de data] o [null, motiu]. */
function fw_desti(string $fitxer, ?int $botiga = null): array {   // $botiga: paquet d'una botiga (FAC-TPV<m>)
    static $cache = []; $motiuB = null;
    $t = strtolower((string)preg_replace('/_\d+$/', '', pathinfo($fitxer, PATHINFO_FILENAME)));
    if ($botiga !== null) $t = FW_TRAS[$t] ?? $t;   // 2.156: paquet de caixa, les taules de traspàs van a les de veritat (T21TRAS → t21cab...)
    $ck = $t . '|' . ($botiga ?? '-'); if (isset($cache[$ck])) return $cache[$ck];
    // 2.702 (12/12/2026, l'usuari: Caixa nova sense botons «ahora al montarla de cero no lo tiene»): les pantalles de venda de FACWIN són un fitxer per
    // pantalla (T15CP<n>.DB botons, T15GP<n>.DB grups, com Enviar.pas); aquí és una taula amb la columna num = n. El 7è valor diu el num del fitxer.
    if ($botiga === null && preg_match('/^(t15cp|t15gp)(\d{1,3})$/', $t, $mp)) {
        $d = fw_desti($mp[1] . '_pant.db', null);   // la taula de veritat, sense el «taula numerada»
        return $cache[$ck] = $d[0] ? array_replace($d, [6 => (int)$mp[2]]) : $d;
    }
    $pantN = preg_match('/^(t15cp|t15gp)_pant$/', $t, $mp2) ? $mp2[1] : null; if ($pantN) $t = $pantN;
    if (!preg_match('/^[a-z0-9_]{2,30}$/', $t)) return $cache[$ck] = [null, t('nom no vàlid')];
    if (in_array($t, FW_SALTA, true)) return $cache[$ck] = [null, t('no s\'actualitza des d\'aquí')];
    foreach ([$t, 'cen_' . $t] as $q) {
        try { $cs = q("SHOW COLUMNS FROM `$q`"); } catch (Throwable $e) { continue; }
        $cols = []; $pk = []; $auto = null;
        foreach ($cs as $c) { $cols[$c['Field']] = strtolower((string)$c['Type']); if (str_contains((string)$c['Extra'], 'auto_increment')) $auto = $c['Field']; }
        if ($botiga === null && isset($cols['tienda'])) { $motiuB = t('taula de botiga (va amb els paquets FAC-TPV)'); continue; }   // 2.70: a l'empresa, la còpia de la central (cen_t32cai...)
        if ($botiga !== null && !isset($cols['tienda'])) continue;   // al paquet de botiga, només les taules de botiga
        if (isset($cols['num']) && !$pantN) return $cache[$ck] = [null, t('taula numerada')];
        foreach (q("SHOW KEYS FROM `$q` WHERE Key_name = 'PRIMARY'") as $k) $pk[(int)$k['Seq_in_index']] = $k['Column_name'];
        ksort($pk); $pk = array_values(array_filter($pk, fn($c) => $c !== $auto));
        $doc = isset($cols['any']) || in_array($q, FW_DOCS, true);
        $dc = null; if ($doc) foreach (FW_DATES as $d) if (isset($cols[$d])) { $dc = $d; break; }
        return $cache[$ck] = [$q, $cols, $pk, $auto, $doc, $dc];
    }
    return $cache[$ck] = [null, $botiga !== null ? t('no és una taula de botiga a la base') : ($motiuB ?? t('no hi és a la base'))];
}

// 2.789 (15/12/2026, l'usuari: les còpies de les 5 botigues de cada any, «que al momento de entrar se vayan colocando para poder hacer estadísticas de
// todos los años»): l'any és sempre el del nom del paquet (FAC1-TPV5-251123431520**25**.MMM). Abans, amb uns quants paquets de cop, la pantalla enviava
// l'any de l'últim per a tots. El triat a mà només val si el nom no en porta.
function fw_any_paquet(string $nom, int $triat = 0): int {
    if (preg_match('/((?:19|20)\d{2})\.MMM$/i', $nom, $m) && (int)$m[1] >= 1990) return (int)$m[1];
    if ($triat < 1990 || $triat > 2100) throw new RuntimeException(t('Posa l\'any del paquet.'));
    return $triat;
}
/** Paquet d'un any passat: només hi entra el que va per anys (tiquets, Z, moviments, encàrrecs, albarans, factures, diari). No hi entren els fitxers
 *  (articles, clients, preus...), ni els crèdits pendents (T44CRE), ni la Z oberta (T23SAL): serien dades velles barrejades amb les d'ara.
 *  De gener a març l'any anterior encara no es té per passat. */
const FW_VELL_NO = ['t23sal', 'tpvtemp', 't22pcab', 't22plin'];
function fw_any_vell(int $any): bool { return $any < (int)date('Y') - ((int)date('n') <= 3 ? 1 : 0); }
function fw_no_vell(array $d, int $any): bool { return !empty($d[0]) && fw_any_vell($any) && (!isset($d[1]['any']) || in_array($d[0], FW_VELL_NO, true)); }

/** Clau d'una fila (per comparar): els valors de la clau en text. */
function fw_clau(array $f, array $pk): ?string {
    $v = []; foreach ($pk as $c) { if (!isset($f[$c]) || $f[$c] === '') return null; $v[] = fw_val($f[$c]); }
    return implode("\x1f", $v);
}

/** 2.641 (PostgreSQL): un valor en text per comparar el del paquet amb el de la base: 1.0 / «1.00» → «1», «1.50» → «1.5»,
 *  els espais del final fora (CHAR(n) de PostgreSQL els torna) i el booleà com a 0/1. */
function fw_val($x): string {
    if (is_bool($x)) return $x ? '1' : '0';
    if (is_float($x)) return floor($x) == $x && abs($x) < 1e15 ? (string)(int)$x : rtrim(rtrim(sprintf('%.6F', $x), '0'), '.');
    $s = rtrim((string)$x, ' ');
    if (preg_match('/^-?\d+\.\d+$/', $s)) $s = rtrim(rtrim($s, '0'), '.');
    return $s;
}

/** 2.839 (19/12/2026, l'usuari: «al entrar decidir qué falta»): un valor del paquet i el de la base són el mateix? (buit = 0 = NULL; els decimals, amb els que guarda la base;
 *  data sense hora; hora amb segons o sense). */
function fw_igual($p, $b): bool {
    $p = fw_val($p ?? ''); $c = is_bool($b) ? ($b ? '1' : '0') : rtrim((string)($b ?? ''), ' ');
    $p = rtrim($p); if ($p === $c || fw_val($c) === $p) return true;
    if (($p === '' || $p === '0') && ($c === '' || (is_numeric($c) && (float)$c == 0.0))) return true;
    if (is_numeric($p) && is_numeric($c)) { $dec = ($i = strpos($c, '.')) === false ? 0 : strlen($c) - $i - 1; return abs((float)$p - (float)$c) <= 0.501 * 10 ** -$dec + 1e-9 && ($dec > 0 || abs((float)$p - (float)$c) < 1e-6); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $p) && preg_match('/^\d{4}-\d{2}-\d{2}/', $c) && (strlen($p) === 10 || strlen($c) === 10)) return substr($p, 0, 10) === substr($c, 0, 10);
    return (bool)(preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $p) && preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $c) && (strlen($p) < 6 || strlen($c) < 6) && substr($p, 0, 5) === substr($c, 0, 5));
}
/** 2.839: de les files del paquet que ja hi són, les que han CANVIAT de veritat: [clau => fila de la base]. Les que porten feina feta aquí no es toquen i es compten a part:
 *  l'albarà amb les devolucions que hi ha posat la botiga (t73alb.tpv_nom, tpvweb dev_oficina) i el document facturat aquí i no a FACWIN. Torna [canviades, quantes d'aquí]. */
function fw_canviades(array $d, array $files): array {
    [$q, $cols, $pk] = $d; $can = []; $aqui = 0; if (!$pk || !$files) return [$can, 0];
    $cs = array_values(array_diff(array_intersect(array_keys($files[0]), array_keys($cols)), $pk, FW_NO_MATXACAR[$q] ?? [])); if (!$cs) return [$can, 0];
    $kAlb = ['albcab' => 'alb_clave', 'alblin' => 'lin_clave'][$q] ?? null;
    $sel = implode(',', array_map(fn($c) => "`$c`", $pk)); $tot = implode(',', array_map(fn($c) => "`$c`", array_merge($pk, $cs)));
    foreach (array_chunk($files, 300) as $bloc) {
        $ks = []; $pp = []; $per = [];
        foreach ($bloc as $f) { $k = fw_clau($f, $pk); if ($k === null) continue; $per[$k] = $f; $ks[] = '(' . implode(',', array_fill(0, count($pk), '?')) . ')'; foreach ($pk as $c) $pp[] = $f[$c]; }
        if (!$ks) continue; $dif = [];
        foreach (q("SELECT $tot FROM `$q` WHERE ($sel) IN (" . implode(',', $ks) . ')', $pp) as $r) {
            $k = fw_clau($r, $pk); if (!isset($per[$k])) continue;
            foreach ($cs as $c) if (!fw_igual($per[$k][$c] ?? null, $r[$c] ?? null)) { $dif[$k] = $r; break; }
        }
        if ($dif && in_array($q, ['albcab', 'albmc'], true)) foreach ($dif as $k => $r) if (trim((string)($r['alb_fact'] ?? '')) !== '' && trim((string)($per[$k]['alb_fact'] ?? '')) === '') { unset($dif[$k]); $aqui++; }
        if ($dif && $kAlb) {
            $cl = []; foreach ($dif as $k => $r) $cl[(string)$per[$k][$kAlb]] = true; $cl = array_map('strval', array_keys($cl)); $dev = [];
            try { foreach (q('SELECT DISTINCT tpv_nom n FROM t73alb WHERE `any` = ? AND tpv_nom IN (' . implode(',', array_fill(0, count($cl), '?')) . ')', array_merge([$files[0]['any'] ?? 0], $cl)) as $r) $dev[trim((string)$r['n'])] = true; } catch (Throwable $e) {}
            if ($dev) foreach ($dif as $k => $r) if (isset($dev[(string)$per[$k][$kAlb]])) { unset($dif[$k]); $aqui++; }
        }
        $can += $dif;
    }
    return [$can, $aqui];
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
    // 2.643: una taula només amb números (FORDOC: id + decimals) entrava sencera cada vegada: aleshores es comparen també els decimals (fw_val: 1 = 1.00)
    if (!$cs) foreach ($files[0] as $c => $v) if ($c !== $auto && isset($cols[$c])) $cs[] = $c;
    if (!$cs) return $files;
    $sig = fn(array $f) => implode("\x1f", array_map(fn($c) => ($f[$c] ?? null) === null ? "\0" : fw_val($f[$c]), $cs));
    $w = []; $pp = [];
    foreach (['tienda', 'any'] as $c) if (isset($cols[$c]) && isset($files[0][$c])) { $w[] = "`$c` = ?"; $pp[] = $files[0][$c]; }
    $dc = null; foreach (FW_DATES as $d) if (isset($cols[$d]) && in_array($d, $cs, true)) { $dc = $d; break; }
    if ($dc) { $min = null; foreach ($files as $f) if (($f[$dc] ?? null) !== null && ($min === null || $f[$dc] < $min)) $min = $f[$dc]; if ($min !== null) { $w[] = "(`$dc` >= ? OR `$dc` IS NULL)"; $pp[] = $min; } }
    // 2.581: de la base només es recorden les files que són en aquest tros (abans totes) i es llegeixen d'una en una (sense portar-les totes de cop)
    $meves = []; foreach ($files as $f) $meves[$sig($f)] = true;
    $hi = []; $pd = db(); $buf = 1000;   // 1000 = PDO::MYSQL_ATTR_USE_BUFFERED_QUERY
    $pd->setAttribute($buf, false);
    try {
        $st = $pd->prepare('SELECT ' . implode(',', array_map(fn($c) => "`$c`", $cs)) . " FROM `$q`" . ($w ? ' WHERE ' . implode(' AND ', $w) : '')); $st->execute($pp);
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) { $k = $sig($r); if (isset($meves[$k])) $hi[$k] = true; }
        $st->closeCursor();
    } finally { $pd->setAttribute($buf, true); }
    $out = [];
    foreach ($files as $f) if (!isset($hi[$sig($f)])) $out[] = $f;   // dues files iguals del paquet (dos cobraments idèntics) entren totes dues
    return $out;
}
