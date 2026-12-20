<?php
// NOMÉS PREUS (2.775, 15/12/2026, l'usuari: «necesito una entrada de artículos en facwin que solo me modifique los precios, facwin me enviará
// artículos pero en fleca360 solo modifica los precios»). Carpeta «Només preus» d'Actualitzar dades de FACWIN (facwin.php).
// D'un paquet .MMM només es llegeixen els preus de venda i es comparen amb ARTPREU; no es toca res més (ni nom, grups, IVA, dte., cost, estoc...) i
// no es dona d'alta ni s'esborra cap article: els que no són aquí surten a la llista de «no trobats».
//   · Paquet de l'empresa (FAC<n>-....MMM): taula ARTPREU, cada període al seu període (PV1..PV7).
//   · Paquet que FACWIN envia a les botigues (R<botiga>....MMM, carpeta \TPVWIN de l'FTP): taula T11TAR, un sol preu per tarifa = el del període
//     triat a FACWIN en enviar (comboDia d'Enviar.pas). El paquet NO diu quin és: es tria a la pantalla; per defecte, el d'avui, el que fan servir les caixes
//     (articles_oficina, tpvweb/inc/app.php).
//   · 2.844 (20/12/2026, l'usuari: «cambiaba algún artículo precio y peso no… Sí, añade el peso»): també surten els articles amb la marca «Pes» (art_pes)
//     diferent, a part i SENSE marcar. Només entren els que es marquen; les seves claus són «P|article».
//   · Un preu buit o a 0 de FACWIN: surt a la llista en vermell i SENSE marcar (als períodes que no són el d'avui no surt: a FACWIN vol dir «no es fa servir»).
declare(strict_types=1);
require_once __DIR__ . '/rejilles.php';   // art_periode(), art_pvd(), art_iva_pct(), art_calc_benefici()

/** La taula $nom (sense extensió) entre els fitxers extrets del paquet; null si no hi és o és buida. */
function fwp_taula(string $carp, string $nom): ?string {
    foreach (glob($carp . '/*') ?: [] as $f) {
        if (strcasecmp(basename($f), $nom . '.db') !== 0) continue;
        $h = (string)file_get_contents($f, false, null, 0, 0x80);
        return strlen($h) >= 10 && unpack('V', $h, 6)[1] > 0 ? $f : null;
    }
    return null;
}

/** Els preus que porta el paquet: ['font' => taula, 'preus' => ["art|tarifa|període" => preu], 'noms' => [art => nom a FACWIN], 'pes' => [art => 0/1]]. */
function fwp_paquet(string $carp, int $per, int $perT): array {
    $rf = fwp_taula($carp, 'ARTPREU'); $font = 'ARTPREU';
    if ($rf === null) { $rf = fwp_taula($carp, 'T11TAR'); $font = 'T11TAR'; }
    if ($rf === null) throw new RuntimeException(t('Aquest paquet no porta preus (ni ARTPREU ni T11TAR). A FACWIN, en enviar, marca «Tarifa».'));
    [$fs] = fw_px_files($rf);
    $preus = [];
    foreach ($fs as $f) {
        $a = (int)($f['art_cod'] ?? 0); $tar = (int)($f['art_tar'] ?? 0); if ($a < 1 || $tar < 1) continue;
        if ($font === 'T11TAR') { $preus["$a|$tar|$perT"] = (float)($f['pv1'] ?? 0); continue; }
        for ($i = 1; $i <= 7; $i++) {
            if (!array_key_exists('pv' . $i, $f)) continue;
            $v = (float)($f['pv' . $i] ?? 0); if ($i !== $per && $v <= 0) continue;
            $preus["$a|$tar|$i"] = $v;
        }
    }
    if (!$preus) throw new RuntimeException(t('El paquet no porta cap preu.'));
    $noms = []; $pes = [];
    $ra = fwp_taula($carp, 'ARTICLES') ?? fwp_taula($carp, 'T11ART');
    if ($ra !== null) {   // a trossos: ARTICLES té molts camps
        $off = 0; $tros = fw_px_tros($ra);
        do { [$fs, $tot] = fw_px_files($ra, $off, $tros); $off += count($fs);
            foreach ($fs as $f) { $a = (int)($f['art_cod'] ?? 0); if ($a < 1) continue;
                $noms[$a] = trim((string)($f['art_des'] ?? '')); if (array_key_exists('art_pes', $f)) $pes[$a] = empty($f['art_pes']) ? 0 : 1; }
        } while ($fs && $off < $tot);
    }
    return ['font' => $font, 'preus' => $preus, 'noms' => $noms, 'pes' => $pes];
}

/** Compara el paquet amb ARTPREU. No canvia res.
 *  'canvis' => [clau => [art, nom, tarifa, període, preu actual o null, preu nou, de baixa]], 'no' => articles que aquí no hi són,
 *  'tarno' => tarifes que aquí no hi són, 'iguals' => preus que ja són iguals,
 *  'pesos' => [[art, nom, pes actual 0/1, pes a FACWIN 0/1, de baixa]]. */
function fwp_compara(string $carp, int $perT = 0): array {   // $perT: període on van els preus de T11TAR (0 = el d'avui)
    $per = art_periode(); $pvd = art_pvd(); if ($perT < 1 || $perT > 7) $perT = $per; $P = fwp_paquet($carp, $per, $perT);
    $arts = []; foreach (q('SELECT art_cod, art_des, art_baj, art_pes FROM articles') as $r) $arts[(int)$r['art_cod']] = $r;
    $tars = []; foreach (q('SELECT g_cod, g_des FROM artnomt') as $r) $tars[(int)$r['g_cod']] = trim((string)$r['g_des']);
    $ara = []; foreach (q('SELECT art_cod, art_tar, pv1, pv2, pv3, pv4, pv5, pv6, pv7 FROM artpreu') as $r) $ara[$r['art_cod'] . '|' . $r['art_tar']] = $r;
    $o = ['font' => $P['font'], 'per' => $per, 'pert' => $perT, 'pvd' => $pvd, 'tars' => $tars, 'canvis' => [], 'no' => [], 'tarno' => [], 'iguals' => 0, 'pesos' => []];
    $avui = date('Y-m-d');
    foreach ($P['preus'] as $k => $v) {
        [$a, $tar, $i] = array_map('intval', explode('|', $k)); $nou = round($v, $pvd);
        if (!isset($arts[$a])) { if (!isset($o['no'][$a])) $o['no'][$a] = [$a, $P['noms'][$a] ?? '']; continue; }
        if (!isset($tars[$tar])) { $o['tarno'][$tar] = ($o['tarno'][$tar] ?? 0) + 1; continue; }
        $f = $ara["$a|$tar"] ?? null; $p = $f['pv' . $i] ?? null; $vell = $p === null || $p === '' ? null : round((float)$p, $pvd);
        if (abs((float)$vell - $nou) < 0.000001) { $o['iguals']++; continue; }   // (sense preu aquí i 0 a FACWIN també és igual)
        $bx = substr((string)($arts[$a]['art_baj'] ?? ''), 0, 10);
        $o['canvis'][$k] = [$a, trim((string)$arts[$a]['art_des']), $tar, $i, $vell, $nou, $bx !== '' && $bx <= $avui ? 1 : 0];
    }
    foreach ($P['pes'] as $a => $nou) {
        if (!isset($arts[$a]) || (int)!empty($arts[$a]['art_pes']) === $nou) continue;
        $bx = substr((string)($arts[$a]['art_baj'] ?? ''), 0, 10);
        $o['pesos'][] = [$a, trim((string)$arts[$a]['art_des']), 1 - $nou, $nou, $bx !== '' && $bx <= $avui ? 1 : 0];
    }
    usort($o['pesos'], fn($x, $y) => $x[0] <=> $y[0]);
    uasort($o['canvis'], fn($x, $y) => [$x[0], $x[2], $x[3]] <=> [$y[0], $y[2], $y[3]]);
    ksort($o['no']); ksort($o['tarno']);
    return $o;
}

/** Posa els preus triats ($tria = claus «art|tarifa|període» de la llista, i «P|art» per a la marca Pes). Retorna [preus canviats, pesos canviats]. Es torna a comparar amb el paquet: només entra el que encara és diferent.
 *  Com la fitxa (Tarifa Venda) i art_seq.php: P.V.P., sense IVA i, al període d'avui, preu anterior, data del canvi i benefici. */
function fwp_aplica(string $carp, array $tria, string $paquet, int $perT = 0): array {
    $c = fwp_compara($carp, $perT); $per = $c['per']; $pvd = $c['pvd']; $avui = date('Y-m-d'); $n = 0; $log = []; $iva = []; $np = 0; $pesos = array_column($c['pesos'], 3, 0);
    $arts = []; foreach (q('SELECT art_cod, art_iva, art_cos, art_req FROM articles') as $r) $arts[(int)$r['art_cod']] = $r;
    $fmt = fn($x) => $x === null ? '-' : number_format((float)$x, $pvd, ',', '');
    db()->beginTransaction();
    try {
        foreach (array_unique(array_map('strval', $tria)) as $k) {
            if (str_starts_with($k, 'P|')) {
                $a = (int)substr($k, 2); if (!isset($pesos[$a])) continue;
                ex('UPDATE articles SET art_pes = ? WHERE art_cod = ?', [$pesos[$a], $a]); $np++;
                $log[] = "$a pes: " . (1 - $pesos[$a]) . '>' . $pesos[$a]; continue;
            }
            if (!isset($c['canvis'][$k])) continue;
            [$a, , $tar, $i, $vell, $nou] = $c['canvis'][$k]; $art = $arts[$a];
            $ci = (string)($art['art_iva'] ?? ''); $iva[$ci] ??= art_iva_pct($ci); $pc = $iva[$ci];
            $f = q1('SELECT * FROM artpreu WHERE art_cod = ? AND art_tar = ?', [$a, $tar]);
            $set = ['pv' . $i => $nou, "pv{$i}s" => round($nou / (100 + $pc) * 100, $pvd)];
            if ($i === $per) {
                try { $b = art_calc_benefici(array_replace($f ?? [], $set), (float)($art['art_cos'] ?? 0), $pc, !empty($art['art_req']), $per, $pvd); } catch (DivisionByZeroError $e) { $b = []; }   // % benefici = 100: el benefici es deixa com estava
                $set += ['art_ant' => $vell, 'art_fec' => $avui] + $b;
            }
            if ($f) ex('UPDATE artpreu SET ' . implode(', ', array_map(fn($x) => "`$x` = ?", array_keys($set))) . ' WHERE art_cod = ? AND art_tar = ?', array_merge(array_values($set), [$a, $tar]));
            else { $set = ['art_cod' => $a, 'art_tar' => $tar] + $set;   // l'article hi és, però no tenia preu en aquesta tarifa
                ex('INSERT INTO artpreu (' . implode(', ', array_map(fn($x) => "`$x`", array_keys($set))) . ') VALUES (' . implode(', ', array_fill(0, count($set), '?')) . ')', array_values($set)); }
            $log[] = "$a/$tar" . ($i === $per ? '' : " p$i") . ': ' . $fmt($vell) . '>' . $fmt($nou); $n++;
        }
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    if ($n || $np) {   // al registre queda cada canvi (article/tarifa: preu d'abans > preu nou), per poder-lo desfer a mà
        registre('facwin_preus', "$paquet: $n preus canviats" . ($np ? " i $np pesos" : '')); $l = '';
        foreach ($log as $x) { if (strlen($l) + strlen($x) > 240) { registre('facwin_preus', $l); $l = ''; } $l .= ($l === '' ? '' : ' · ') . $x; }
        registre('facwin_preus', $l);
    }
    return [$n, $np];
}

/** Els paquets que FACWIN ha deixat a l'FTP per a les botigues (carpeta Rebre, \TPVWIN). Només es llegeix, no s'esborra res.
 *  Sense $nom: la llista [nom, botiga, data], els més nous primer. Amb $nom: el baixa a $desti. */
function fwp_ftp(array $c, ?string $nom = null, string $desti = ''): array {
    require_once __DIR__ . '/facwin_enviar.php';   // fw_ftp_entrar()
    if ($c['host'] === '') throw new RuntimeException(t('Falta la connexió FACWIN (carpeta Connexió FTP).'));
    if (!function_exists('ftp_connect')) throw new RuntimeException(t('El PHP del servidor no té l\'extensió FTP.'));
    $con = $c['ftps'] ? @ftp_ssl_connect($c['host'], (int)$c['puerto'], 20) : @ftp_connect($c['host'], (int)$c['puerto'], 20);
    if (!$con) throw new RuntimeException(t('No es pot connectar amb') . ' ' . $c['host'] . ':' . $c['puerto'] . '.');
    try {
        if (!@ftp_login($con, $c['usuario'], $c['clave'])) throw new RuntimeException(t('El servidor FTP no accepta l\'usuari o la clau.'));
        if (defined('FTP_USEPASVADDRESS')) @ftp_set_option($con, FTP_USEPASVADDRESS, false);
        @ftp_pasv($con, (bool)$c['pasivo']);
        $dir = (string)($c['carpeta_rebre'] ?: '/TPVWIN');
        if (!fw_ftp_entrar($con, $dir)) throw new RuntimeException(t('No es troba la carpeta') . ' ' . $dir . '. ' . t('Hi ha a') . fw_ftp_que_hi_ha($con));
        if ($nom !== null) {
            $mida = @ftp_size($con, $nom);
            if (!@ftp_get($con, $desti . '.part', $nom, FTP_BINARY) || ($mida > 0 && filesize($desti . '.part') !== $mida)) { @unlink($desti . '.part'); throw new RuntimeException(t('No s\'ha pogut baixar el paquet.')); }
            rename($desti . '.part', $desti); return [];
        }
        $l = [];
        foreach (@ftp_nlist($con, '.') ?: [] as $x) {
            $n = basename(str_replace('\\', '/', (string)$x)); if (!preg_match('/^[A-Za-z0-9_-]{1,80}\.MMM$/i', $n)) continue;
            $b = preg_match('/^[RT](\d{2})(\d{2})(\d{2})(\d{2})(\d{2})(\d{4})\.MMM$/i', $n, $m);
            $l[] = ['nom' => $n, 'botiga' => $b ? (int)$m[1] : null, 'data' => $b ? "$m[2]/$m[3]/$m[6] $m[4]:$m[5]" : '', 'o' => $b ? $m[6] . $m[3] . $m[2] . $m[4] . $m[5] : ''];
        }
        usort($l, fn($x, $y) => strcmp($y['o'], $x['o']) ?: strcmp($x['nom'], $y['nom']));
        return array_slice($l, 0, 60);
    } finally { @ftp_close($con); }
}
