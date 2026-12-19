<?php
// Caixa 4.88 (13/12/2026, l'usuari: «en TPV Funciones puedes poner un icono comprobar datos de C:\tpvwin\2026 con tu terminal: tickets, encargos,
// plantillas, movimientos, créditos» · «ponlo en Funciones Gestión» · «sacas en pantalla que lo pueda guardar en un Excel en A4»).
// COMPROVAR DADES DEL TPVWIN. El programa fleca360 d'aquest ordinador (1.30, api.tpvwin_fitxer) dona les taules de C:\tpvwin\<any>; la pàgina
// les envia aquí d'una en una, es llegeixen (Paradox, inc/recibir.php) i es comparen amb el que té l'Oficina d'aquesta botiga:
//   tiquets (T21CAB) i moviments (T42MOV) per Z: quants i quin import · crèdits (T44CRE) per client · encàrrecs (T71ENC) i plantilles (T72PED) fila a fila.
// Verd = igual, vermell = no quadra (i quins falten o sobren). Només ensenya: no canvia res. Botons: Imprimir A4 i Guardar Excel.
// 5.88 (19/12/2026, l'usuari: «un icono que diga comprobar y mire los diferentes años hasta cuatro»): l'any d'avui i els tres d'abans, cada un amb la seva carpeta
// C:\tpvwin\<any>, i a dalt un quadre resum; i també les Z tancades (T24CIE) i les línies dels encàrrecs (T71ENCL).
require __DIR__ . '/inc/app.php';
$ajax = isset($_GET['f']);
require_login($ajax);
if (!puede(27)) { if ($ajax) json_out(['error' => 'Sense permís.'], 403); header('Location: gestion.php?no=27'); exit; }
@set_time_limit(300); @ini_set('memory_limit', '512M');

const CP_ANYS = 4;   // l'any d'avui i els d'abans
// I «y recoger lo que no está para hacer el cambio»: RECOLLIR EL QUE FALTA entra a l'Oficina les files del tpvwin que no hi són (programa 1.46, api.tpvwin_files).
// Es compara i s'entra directament a la base de l'empresa, per botiga i per DATA (hi pot haver dades velles entrades amb un altre `any`). El que ja hi és no es toca mai.
const CP_CLAU = ['T21CAB' => ['TPV_Z', 'TPV_DOC'], 'T21LIN' => ['TPV_Z', 'TPV_DOC'], 'T24CIE' => ['NUM_Z'], 'T42MOV' => ['G_NUMZ'], 'T44CRE' => ['G_CLI', 'G_DOC'], 'T71ENC' => ['TPV_DOC'], 'T71ENCL' => ['TPV_DOC'], 'T72PED' => ['LIN_FEC', 'LIN_VIA', 'LIN_NUM']];
const CP_DATA = ['T21CAB' => 'TPV_FEC', 'T21LIN' => 'TPV_FEC', 'T24CIE' => 'NUM_FEC', 'T42MOV' => 'G_FEC', 'T44CRE' => 'G_FEC', 'T71ENC' => 'TPV_FEC', 'T71ENCL' => 'TPV_FEC', 'T72PED' => 'LIN_FEC'];
const CP_TAULES = ['T21CAB' => 'Tiquets', 'T21LIN' => 'Línies de tiquets', 'T24CIE' => 'Z tancades', 'T42MOV' => 'Moviments', 'T44CRE' => 'Crèdits', 'T71ENC' => 'Encàrrecs', 'T71ENCL' => 'Línies d\'encàrrecs', 'T72PED' => 'Plantilles'];
/** 4.89: les columnes que el programa llegeix de cada taula del tpvwin */
const CP_COLS = ['T21CAB' => ['TPV_Z', 'TPV_DOC', 'TPV_FEC', 'TPV_TOT', 'TPV_TOT1'], 'T21LIN' => ['TPV_Z', 'TPV_DOC', 'TPV_FEC', 'N', 'TPV_IMP'], 'T42MOV' => ['G_NUMZ', 'G_FEC', 'G_IMP', 'G_DOC', 'G_COD', 'G_DES'], 'T44CRE' => ['G_CLI', 'G_DOC', 'G_FEC', 'G_IMP', 'G_NOMC', 'G_PAG'],
                 'T71ENC' => ['TPV_DOC', 'TPV_FEC'], 'T24CIE' => ['NUM_Z', 'NUM_FEC', 'TIC_TOT', 'TOT_CAI', 'NUM_TIC'], 'T71ENCL' => ['TPV_DOC', 'TPV_FEC', 'TPV_ART', 'TPV_CAN', 'TPV_IMP'], 'T72PED' => ['LIN_FEC', 'LIN_VIA', 'LIN_NUM']];

/** Un valor per comparar: dates Y-m-d, números arrodonits, text sense espais i en majúscules. */
function cp_norm($v): string {
    if ($v === null) return '';
    if (is_int($v) || is_float($v)) return rtrim(rtrim(number_format((float)$v, 4, '.', ''), '0'), '.');
    $s = trim((string)$v);
    if (preg_match('/^(\d{4}-\d{2}-\d{2})([ T]\d{2}:\d{2}(:\d{2})?)?$/', $s, $m)) return $m[1];
    if (is_numeric($s)) return rtrim(rtrim(number_format((float)$s, 4, '.', ''), '0'), '.');
    return mb_strtoupper($s);
}
/** Moviment: tipus + tiquet + import. */
function cp_mov(array $r): string { return cp_norm($r['G_COD'] ?? null) . '|' . cp_norm($r['G_DOC'] ?? null) . '|' . round((float)($r['G_IMP'] ?? 0), 2); }
/** La clau de la fila tal com la fa el programa de l'ordinador (clau_txt): files del tpvwin que es demanen senceres. */
function cp_clau(string $t, array $r): string { return implode('|', array_map(fn($c) => cp_norm($r[$c] ?? null), CP_CLAU[$t])); }
/** Les files de l'Oficina d'aquesta botiga i d'aquell any (per la data), amb els noms de columna en majúscules. */
function cp_oficina(string $t, int $y): array {
    if (($B = base_empresa()) !== '') {
        $d = strtolower(CP_DATA[$t]); $tb = "`$B`." . strtolower($t); $p = [(int)($_SESSION['tienda_cod'] ?? 0), "$y-01-01", "$y-12-31"];
        $sql = $t === 'T21LIN' ? "SELECT tpv_z, tpv_doc, MIN(tpv_fec) tpv_fec, COUNT(*) n, SUM(COALESCE(tpv_imp, 0)) tpv_imp FROM $tb WHERE tienda = ? AND tpv_fec BETWEEN ? AND ? GROUP BY tpv_z, tpv_doc"
                               : 'SELECT ' . strtolower(implode(', ', CP_COLS[$t])) . " FROM $tb WHERE tienda = ? AND $d BETWEEN ? AND ?";
        return array_map(fn($r) => array_change_key_case($r, CASE_UPPER), q($sql, $p));
    }
    if ($t === 'T21LIN') throw new RuntimeException('sense base d\'empresa');
    $taula = $t === 'T44CRE' ? tcre() : strtolower($t);
    $tie = (int)($_SESSION['tienda_cod'] ?? 0); $out = [];
    foreach (q('SELECT * FROM ' . $taula) as $r) {
        $r = array_change_key_case($r, CASE_UPPER);
        if (isset($r['TIENDA']) && $tie > 0 && (int)$r['TIENDA'] !== $tie) continue;   // taula comuna de totes les botigues
        $out[] = $r;
    }
    return $out;
}
/** 5.88: entra a l'Oficina les files del tpvwin que no hi són. $files = files senceres [COLUMNA => valor]; es torna a mirar ara què hi ha. Torna quantes n'han entrat. */
function cp_entra(string $t, int $y, array $files): int {
    $B = base_empresa(); $tie = (int)($_SESSION['tienda_cod'] ?? 0); if ($B === '' || $tie < 1) throw new RuntimeException('Aquesta botiga no treballa amb l\'Oficina.');
    $tb = "`$B`." . strtolower($t); $dc = CP_DATA[$t]; $kc = CP_CLAU[$t];
    $files = array_values(array_filter($files, fn($r) => substr((string)($r[$dc] ?? ''), 0, 4) === (string)$y && ($t !== 'T44CRE' || strtoupper(trim((string)($r['G_PAG'] ?? ''))) !== 'C'))); if (!$files) return 0;
    $cols = []; foreach (q("SHOW COLUMNS FROM $tb") as $c) if (!str_contains((string)$c['Extra'], 'auto_increment')) $cols[strtolower((string)$c['Field'])] = strtolower((string)$c['Type']);
    if (!isset($cols['tienda'])) throw new RuntimeException('La taula no és de botigues.');
    db()->beginTransaction();
    try {
        $hi = []; $vals = []; foreach ($files as $r) { $v = array_map(fn($c) => $r[$c] ?? null, $kc); if (!in_array(null, $v, true)) $vals[implode('|', array_map('cp_norm', $v))] = $v; }
        $lk = array_map('strtolower', $kc); $mes = ['T42MOV' => ', g_cod, g_doc, g_imp', 'T24CIE' => ', num_fec'][$t] ?? ''; $obertes = [];
        foreach (array_chunk($vals, 200) as $bl) {
            $un = '(' . implode(',', array_fill(0, count($kc), '?')) . ')';
            // els números es repeteixen cada any: només compta el d'aquest any (per la data; la Z sense data, pel seu `any`)
            $w = $t === 'T24CIE' ? '`any` = ?' : strtolower($dc) . ' BETWEEN ? AND ?'; $pw = $t === 'T24CIE' ? [$y] : ["$y-01-01", "$y-12-31"];
            foreach (q('SELECT ' . implode(', ', $lk) . $mes . " FROM $tb WHERE tienda = ? AND $w AND (" . implode(', ', $lk) . ') IN (' . implode(',', array_fill(0, count($bl), $un)) . ')', array_merge([$tie], $pw, array_merge(...array_map('array_values', $bl)))) as $r) {
                $r = array_change_key_case($r, CASE_UPPER); $k = cp_clau($t, $r);
                if ($t === 'T42MOV') { $m = $k . '|' . cp_mov($r); $hi[$m] = ($hi[$m] ?? 0) + 1; } else { $hi[$k] = 1; if ($t === 'T24CIE' && empty($r['NUM_FEC'])) $obertes[$k] = 1; }
            }
        }
        $n = 0; $nous = [];
        foreach ($files as $r) {
            $k = cp_clau($t, $r);
            if ($t === 'T42MOV') { $m = $k . '|' . cp_mov($r); if (($hi[$m] ?? 0) > 0) { $hi[$m]--; continue; } }
            elseif (isset($obertes[$k])) {   // la Z hi és reservada i sense tancar: s'omple, si no és la que té oberta la Caixa
                if (q1("SELECT 1 x FROM `$B`.t23sal WHERE tienda = ? AND num_z = ?", [$tie, (int)$r['NUM_Z']])) continue;
                $set = []; $p = []; foreach ($r as $c => $v) { $c = strtolower($c); if (isset($cols[$c]) && $c !== 'num_z') { $set[] = "`$c` = ?"; $p[] = $v; } }
                $n += ex("UPDATE $tb SET " . implode(', ', $set) . ' WHERE tienda = ? AND `any` = ? AND num_z = ? AND num_fec IS NULL', array_merge($p, [$tie, $y, $r['NUM_Z']])); continue;
            }
            elseif (isset($hi[$k])) continue;   // T21LIN i T71ENCL: si el document ja té alguna línia, no se n'hi afegeix cap
            $f = ['tienda' => $tie] + (isset($cols['any']) ? ['any' => $y] : []);
            foreach ($r as $c => $v) { $c = strtolower($c); if (isset($cols[$c]) && !isset($f[$c])) $f[$c] = $v; }
            $nous[] = $f;
        }
        if ($nous) { $cs = array_keys($nous[0]); $un = '(' . implode(',', array_fill(0, count($cs), '?')) . ')';
            foreach (array_chunk($nous, 100) as $bl) { $p = []; foreach ($bl as $f) foreach ($cs as $c) $p[] = $f[$c] ?? null;
                $n += ex("INSERT IGNORE INTO $tb (" . implode(',', array_map(fn($c) => "`$c`", $cs)) . ') VALUES ' . implode(',', array_fill(0, count($bl), $un)), $p); } }
        db()->commit(); return $n;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
}
if ($ajax && $_GET['f'] === 'entrar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $t = strtoupper((string)($_GET['t'] ?? '')); $in = json_decode((string)file_get_contents('php://input'), true); $y = (int)($in['any'] ?? 0);
    if (!isset(CP_TAULES[$t]) || !is_array($in['cols'] ?? null) || !is_array($in['files'] ?? null) || $y > (int)date('Y') || $y <= (int)date('Y') - CP_ANYS) json_out(['error' => 'Petició no vàlida.'], 400);
    $cn = array_map(fn($c) => strtoupper((string)$c), $in['cols']); $fs = [];
    foreach ($in['files'] as $f) if (is_array($f) && count($f) === count($cn)) $fs[] = array_combine($cn, array_map(fn($v) => is_scalar($v) ? (is_bool($v) ? (int)$v : $v) : null, $f));
    try { $n = cp_entra($t, $y, $fs); if ($n) registre_tpv('recollir_tpvwin', "$t $y: $n files"); json_out(['ok' => 1, 'n' => $n]); }
    catch (Throwable $e) { error_log('tpvweb comprova entrar ' . $t . ': ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? 'No s\'ha pogut gravar ' . CP_TAULES[$t] . '.' : $e->getMessage()], 500); }
}
/** Agrupa per $kc: quantes files, suma de l'import, números de document i primera data. */
function cp_grups(array $rows, string $kc, callable $imp, ?string $dc, ?string $fc, ?string $nc = null): array {
    $g = [];
    foreach ($rows as $r) {
        $k = cp_norm($r[$kc] ?? null);
        $g[$k] ??= ['n' => 0, 'i' => 0.0, 'i0' => 0.0, 'docs' => [], 'f' => '', 'nom' => ''];
        $g[$k]['n']++; $g[$k]['i'] += (float)$imp($r); $g[$k]['i0'] += (float)($r['TPV_TOT'] ?? $r['G_IMP'] ?? 0);   // 4.93: i0 = només tpv_tot (sense tpv_tot1)
        if ($dc !== null) $g[$k]['docs'][cp_norm($r[$dc] ?? null)] = (string)($r['ETQ'] ?? cp_norm($r[$dc] ?? null));   // 4.94: clau => el que s'ensenya
        if ($fc !== null) { $f = cp_norm($r[$fc] ?? null); if ($f !== '' && ($g[$k]['f'] === '' || $f < $g[$k]['f'])) $g[$k]['f'] = $f; }
        if ($nc !== null && $g[$k]['nom'] === '') $g[$k]['nom'] = trim((string)($r[$nc] ?? ''));
    }
    return $g;
}
function cp_comparar_grups(array $L, array $O, string $etq): array {
    $ks = array_unique(array_merge(array_keys($L), array_keys($O)));
    usort($ks, fn($a, $b) => is_numeric($a) && is_numeric($b) ? (float)$b <=> (float)$a : strcmp((string)$b, (string)$a));
    $out = [];
    foreach ($ks as $k) {
        $l = $L[$k] ?? ['n' => 0, 'i' => 0.0, 'i0' => 0.0, 'docs' => [], 'f' => '', 'nom' => '']; $o = $O[$k] ?? ['n' => 0, 'i' => 0.0, 'i0' => 0.0, 'docs' => [], 'f' => '', 'nom' => ''];
        $falten = array_values(array_diff_key($l['docs'], $o['docs'])); $sobren = array_values(array_diff_key($o['docs'], $l['docs']));
        sort($falten, SORT_NATURAL); sort($sobren, SORT_NATURAL);
        $ok = $l['n'] === $o['n'] && abs($l['i'] - $o['i']) < 0.005 && !$falten && !$sobren;
        // 4.93 (l'usuari: «no puede ser que todas estén mal»): mateixos tiquets i mateix tpv_tot; la diferència és només el tpv_tot1 de l'Oficina
        $nomesB = !$ok && $l['n'] === $o['n'] && !$falten && !$sobren && abs($l['i0'] - $o['i0']) < 0.005;
        $out[] = ['k' => $etq . ' ' . $k . ($l['nom'] !== '' || $o['nom'] !== '' ? ' · ' . ($l['nom'] ?: $o['nom']) : ''), 'f' => $l['f'] ?: $o['f'],
                  'nL' => $l['n'], 'nO' => $o['n'], 'iL' => round($l['i'], 2), 'iO' => round($o['i'], 2),
                  'falten' => array_slice($falten, 0, 40), 'nfalten' => count($falten), 'sobren' => array_slice($sobren, 0, 40), 'nsobren' => count($sobren), 'ok' => $ok, 'b' => $nomesB, 'b1' => round($o['i'] - $o['i0'], 2)];
    }
    return $out;
}

if ($ajax && $_GET['f'] === 'comp' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $t = strtoupper((string)($_GET['t'] ?? ''));
    if (!isset(CP_TAULES[$t])) json_out(['error' => 'Taula no vàlida.'], 400);
    // 4.89 (l'usuari: «comprobar no hace nada»): el programa ja no passa el fitxer sencer; llegeix la taula i envia {cols, files} (només les columnes de CP_COLS)
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in) || !is_array($in['cols'] ?? null) || !is_array($in['files'] ?? null)) json_out(['error' => 'No han llegado los datos de ' . $t . '.DB.'], 400);
    $y = (int)($in['any'] ?? 0); if ($y > (int)date('Y') || $y <= (int)date('Y') - CP_ANYS) $y = (int)date('Y');
    if ($y !== (int)date('Y') && base_empresa() === '') any_posa($y);   // sense base d'empresa: les vistes, amb aquell any (només en aquesta petició)
    $cn = array_map(fn($c) => strtoupper((string)$c), $in['cols']); $L = []; $colsL = $cn;
    foreach ($in['files'] as $f) if (is_array($f)) $L[] = array_combine($cn, array_pad(array_slice($f, 0, count($cn)), count($cn), null));
    unset($in);
    try { $O = cp_oficina($t, $y); } catch (Throwable $e) { error_log('tpvweb comprova ' . $t . ': ' . $e->getMessage()); json_out(['error' => 'No es pot llegir ' . strtolower($t) . ' a l\'Oficina.'], 500); }
    // C:\tpvwin\<any> porta també els anys d'abans (tiquets des del 2020): només l'any de treball, a les dues bandes
    $dc = CP_DATA[$t];   // 4.91 (l'usuari: «tiene de ver año 2026», «año en curso»): totes, l'any d'avui
    if ($dc !== null) { $fy = fn($r) => substr((string)($r[$dc] ?? ''), 0, 4) === (string)$y; $L = array_values(array_filter($L, $fy)); $O = array_values(array_filter($O, $fy)); }
    // 4.94 (l'usuari: «sigues comprobando para que esté bien»): moviments = tipus + tiquet + import (les retirades no tenen tiquet);
    // crèdits = només els PENDENTS: el tpvwin guarda els cobrats amb G_PAG = 'C' i l'Oficina només té els pendents
    $mk = function (array $rows): array { foreach ($rows as &$r) { $im = round((float)($r['G_IMP'] ?? 0), 2); $dd = cp_norm($r['G_DOC'] ?? null);
        $r['CLAU'] = cp_norm($r['G_COD'] ?? null) . '|' . $dd . '|' . $im; $r['ETQ'] = trim((string)($r['G_DES'] ?? '')) . ($dd !== '' ? ' tiq. ' . $dd : '') . ' ' . number_format($im, 2, ',', '.') . ' €'; } unset($r); return $rows; };
    if ($t === 'T42MOV') { $L = $mk($L); $O = $mk($O); }
    $Otot = $O;   // un crèdit que aquí ja és cobrat no es torna a entrar
    if ($t === 'T44CRE') { $pend = fn($r) => strtoupper(trim((string)($r['G_PAG'] ?? ''))) !== 'C'; $L = array_values(array_filter($L, $pend)); $O = array_values(array_filter($O, $pend)); }
    // 5.88: G_IMP = l'import que es compara. Z: el total, i els tiquets i la caixa com a «document»; encàrrec: les línies, per article i quantitat
    $eur = fn($v) => number_format((float)$v, 2, ',', '.') . ' €';
    if ($t === 'T24CIE') { $mz = function (array $rows) use ($eur): array { foreach ($rows as &$r) { $r['G_IMP'] = (float)($r['TIC_TOT'] ?? 0); $r['CLAU'] = (int)($r['NUM_TIC'] ?? 0) . '|' . round((float)($r['TOT_CAI'] ?? 0), 2); $r['ETQ'] = (int)($r['NUM_TIC'] ?? 0) . ' tiquets, caixa ' . $eur($r['TOT_CAI'] ?? 0); } unset($r); return $rows; }; $L = $mz($L); $O = $mz($O); }
    if ($t === 'T71ENCL') { $ml = function (array $rows): array { foreach ($rows as &$r) { $r['G_IMP'] = (float)($r['TPV_IMP'] ?? 0); $c = cp_norm((float)($r['TPV_CAN'] ?? 0)); $r['CLAU'] = cp_norm($r['TPV_ART'] ?? null) . '|' . $c; $r['ETQ'] = 'art. ' . cp_norm($r['TPV_ART'] ?? null) . ' × ' . $c; } unset($r); return $rows; }; $L = $ml($L); $O = $ml($O); }
    if ($t === 'T21LIN') { $mt = function (array $rows): array { foreach ($rows as &$r) { $r['G_IMP'] = (float)($r['TPV_IMP'] ?? 0); $r['CLAU'] = cp_norm($r['TPV_DOC'] ?? null) . '|' . (int)($r['N'] ?? 0); $r['ETQ'] = cp_norm($r['TPV_DOC'] ?? null) . ' (' . (int)($r['N'] ?? 0) . ')'; } unset($r); return $rows; }; $L = $mt($L); $O = $mt($O); }
    // què es pot recollir: les claus de les files del tpvwin que no hi són
    $fk = []; $hiK = []; foreach ($t === 'T44CRE' ? $Otot : $O as $r) { $k = cp_clau($t, $r) . ($t === 'T42MOV' ? '|' . cp_mov($r) : ''); $hiK[$k] = ($hiK[$k] ?? 0) + 1; }
    foreach ($L as $r) { $k = cp_clau($t, $r); if ($t !== 'T42MOV') { if (!isset($hiK[$k])) $fk[$k] = ($fk[$k] ?? 0) + 1; continue; }
        $m = $k . '|' . cp_mov($r); if (($hiK[$m] ?? 0) > 0) $hiK[$m]--; else $fk[$k] = ($fk[$k] ?? 0) + 1; }
    $res = ['fclaus' => array_map('strval', array_keys($fk)), 'nfalta' => array_sum($fk), 'any' => $y, 'colsL' => $colsL, 't' => $t, 'nom' => CP_TAULES[$t], 'nL' => count($L), 'nO' => count($O), 'grups' => [], 'mode' => 'grup'];
    $tot = fn($r) => (float)($r['TPV_TOT'] ?? $r['TPV_TOT1'] ?? 0);   // 4.95: el total del tiquet és només tpv_tot (com tic_tot de l'Oficina)
    switch ($t) {
        case 'T21CAB': $res['grups'] = cp_comparar_grups(cp_grups($L, 'TPV_Z', $tot, 'TPV_DOC', 'TPV_FEC'), cp_grups($O, 'TPV_Z', $tot, 'TPV_DOC', 'TPV_FEC'), 'Z'); $res['qui'] = 'tiquets'; break;
        case 'T42MOV': $imp = fn($r) => (float)($r['G_IMP'] ?? 0);
            $res['grups'] = cp_comparar_grups(cp_grups($L, 'G_NUMZ', $imp, 'CLAU', 'G_FEC'), cp_grups($O, 'G_NUMZ', $imp, 'CLAU', 'G_FEC'), 'Z'); $res['qui'] = 'moviments'; break;
        case 'T21LIN': $imp = fn($r) => (float)$r['G_IMP'];
            $res['grups'] = cp_comparar_grups(cp_grups($L, 'TPV_Z', $imp, 'CLAU', 'TPV_FEC'), cp_grups($O, 'TPV_Z', $imp, 'CLAU', 'TPV_FEC'), 'Z'); $res['qui'] = 'tiquets'; break;
        case 'T24CIE': $imp = fn($r) => (float)$r['G_IMP'];
            $res['grups'] = cp_comparar_grups(cp_grups($L, 'NUM_Z', $imp, 'CLAU', 'NUM_FEC'), cp_grups($O, 'NUM_Z', $imp, 'CLAU', 'NUM_FEC'), 'Z'); $res['qui'] = 'Z'; break;
        case 'T71ENCL': $imp = fn($r) => (float)$r['G_IMP'];
            $gs = cp_comparar_grups(cp_grups($L, 'TPV_DOC', $imp, 'CLAU', 'TPV_FEC'), cp_grups($O, 'TPV_DOC', $imp, 'CLAU', 'TPV_FEC'), 'Encàrrec'); $res['ngrups'] = count($gs);
            $mal = array_values(array_filter($gs, fn($g) => !$g['ok'])); $res['nmal'] = count($mal); $res['grups'] = array_slice($mal, 0, 500); $res['qui'] = 'línies'; break;   // només els que no quadren: n'hi ha milers
        case 'T44CRE': $imp = fn($r) => (float)($r['G_IMP'] ?? 0);
            $res['grups'] = cp_comparar_grups(cp_grups($L, 'G_CLI', $imp, 'G_DOC', 'G_FEC', 'G_NOMC'), cp_grups($O, 'G_CLI', $imp, 'G_DOC', 'G_FEC', 'G_NOMC'), 'Client'); $res['qui'] = 'crèdits'; break;
        default:   // encàrrecs i plantilles: fila a fila, per les dues primeres columnes
            $res['mode'] = 'files'; $cols = $t === 'T71ENC' ? ['TPV_DOC'] : ['LIN_FEC', 'LIN_VIA', 'LIN_NUM'];   // encàrrec = nº; plantilla = data + viatge + línia
            $clau = fn($r) => implode(' / ', array_map(fn($c) => cp_norm($r[$c] ?? null), $cols));
            $kL = []; foreach ($L as $r) $kL[$clau($r)] = 1; $kO = []; foreach ($O as $r) $kO[$clau($r)] = 1;
            $f = array_keys(array_diff_key($kL, $kO)); $s = array_keys(array_diff_key($kO, $kL));
            $res['cols'] = $cols; $res['falten'] = array_slice($f, 0, 200); $res['nfalten'] = count($f); $res['sobren'] = array_slice($s, 0, 200); $res['nsobren'] = count($s);
    }
    if ($t === 'T44CRE') $res['nom'] = 'Crèdits pendents de cobrar';
    $res['nom'] .= ' ' . $y; $res['taula'] = CP_TAULES[$t];
    $res['ok'] = $res['mode'] === 'grup' ? !array_filter($res['grups'], fn($g) => !$g['ok'] && empty($g['b'])) : ($res['nfalten'] === 0 && $res['nsobren'] === 0 && $res['nL'] === $res['nO']);
    registre_tpv('comprovar_dades', $t . ' ' . $y . ': tpvwin ' . $res['nL'] . ' · oficina ' . $res['nO'] . ($res['ok'] ? ' · quadra' : ' · NO quadra'));
    json_out(['ok' => 1, 'r' => $res]);
}

// Guardar Excel: el resultat que hi ha a la pantalla (la pàgina l'envia) → .xlsx, A4 apaïsat, ajustat a l'amplada
if ($ajax && $_GET['f'] === 'xls' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!class_exists('ZipArchive')) { http_response_code(500); exit('El servidor no pot crear fitxers Excel.'); }
    $rs = json_decode((string)($_POST['r'] ?? ''), true); if (!is_array($rs)) { http_response_code(400); exit('Res a guardar.'); }
    $x = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $col = fn(int $i) => chr(65 + $i);
    $files = []; $n = 0;
    $fila = function (array $cel, int $st = 0) use (&$files, &$n, $x, $col) {
        $n++; $c = '';
        foreach ($cel as $i => $v) $c .= is_int($v) || is_float($v) ? '<c r="' . $col($i) . $n . '"' . ($st ? ' s="' . $st . '"' : '') . '><v>' . $v . '</v></c>'
                                                                     : '<c r="' . $col($i) . $n . '" t="inlineStr"' . ($st ? ' s="' . $st . '"' : '') . '><is><t xml:space="preserve">' . $x($v) . '</t></is></c>';
        $files[] = '<row r="' . $n . '">' . $c . '</row>';
    };
    $fila(['Comprovar dades TPVWIN · ' . (string)cfg('nombre') . ' · botiga ' . (int)($_SESSION['tienda_cod'] ?? 0) . ' · ' . date('d/m/Y H:i')], 1);
    foreach ($rs as $r) {
        if (!is_array($r) || !isset($r['nom'])) continue;
        $fila([]); $fila([$r['nom'] . ': TPVWIN ' . (int)$r['nL'] . ' · Oficina ' . (int)$r['nO'] . ' · ' . (!empty($r['ok']) ? 'QUADRA' : 'NO QUADRA')], 1);
        if (($r['mode'] ?? '') === 'grup') {
            $fila(['', 'Data', 'TPVWIN', 'Oficina', 'Import TPVWIN', 'Import Oficina', 'Estat'], 1);
            foreach ((array)$r['grups'] as $g) $fila([(string)$g['k'], $g['f'] ? date('d/m/Y', strtotime((string)$g['f'])) : '', (int)$g['nL'], (int)$g['nO'], (float)$g['iL'], (float)$g['iO'],
                $g['ok'] ? 'OK' : (trim(($g['nfalten'] ? 'falten a l\'Oficina: ' . implode(', ', (array)$g['falten']) . ($g['nfalten'] > count((array)$g['falten']) ? '…' : '') . '  ' : '') . ($g['nsobren'] ? 'només a l\'Oficina: ' . implode(', ', (array)$g['sobren']) : '')) ?: 'diferent')], $g['ok'] ? 0 : 2);
        } else {
            $fila(['Falten a l\'Oficina (' . (int)$r['nfalten'] . ')', 'Només a l\'Oficina (' . (int)$r['nsobren'] . ')'], 1);
            for ($i = 0; $i < max(count((array)$r['falten']), count((array)$r['sobren'])); $i++) $fila([(string)($r['falten'][$i] ?? ''), (string)($r['sobren'][$i] ?? '')], 2);
        }
    }
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
           . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><cols><col min="1" max="1" width="34" customWidth="1"/><col min="2" max="6" width="14" customWidth="1"/><col min="7" max="7" width="60" customWidth="1"/></cols>'
           . '<sheetData>' . implode('', $files) . '</sheetData><pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
           . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font><font><sz val="10"/><color rgb="FFC00000"/><name val="Arial"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $tmp = tempnam(sys_get_temp_dir(), 'cpx'); @unlink($tmp); $z = new ZipArchive();
    if ($z->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { http_response_code(500); exit('No s\'ha pogut crear l\'Excel.'); }
    $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Comprovar" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $z->addFromString('xl/worksheets/sheet1.xml', $sheet); $z->addFromString('xl/styles.xml', $styles); $z->close();
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="comprovar_tpvwin_botiga' . (int)($_SESSION['tienda_cod'] ?? 0) . '_' . date('Y-m-d_H-i') . '.xlsx"');
    header('Content-Length: ' . filesize($tmp)); readfile($tmp); @unlink($tmp); exit;
}
if ($ajax) json_out(['error' => 'Petició no vàlida.'], 400);

head('Comprovar dades TPVWIN', 'gestion.php');
?>
<style>
.cd{max-width:1100px;margin:0 auto;font-size:17px;color:#000}.cd h1{margin:8px 0 4px;font-size:24px}
.cd .bt{display:flex;gap:10px;flex-wrap:wrap;margin:10px 0;align-items:center}
.cd .bt button,.cd .bt a{font:700 18px system-ui,sans-serif;padding:10px 18px;border:2px solid #8a5a1f;border-radius:10px;background:#f1e6d2;color:#000;text-decoration:none;cursor:pointer}
.cd .bt button.gran{background:#c8efc9;border-color:#2e9d3a}
.cd #msg{font-weight:700;min-height:1.4em}
.cd section{border:1px solid #bbb;border-radius:10px;background:#fff;margin:12px 0;overflow:hidden}
.cd section h2{margin:0;padding:8px 12px;font-size:19px;display:flex;gap:10px;align-items:center}
.cd section.v h2{background:#d7f2d9}.cd section.r h2{background:#ffd9d4}
.cd table{width:100%;border-collapse:collapse;font-size:15px}.cd th{background:#eee;text-align:left;padding:5px 8px}.cd td{padding:4px 8px;border-top:1px solid #eee;vertical-align:top}
.cd .n{text-align:right;font-variant-numeric:tabular-nums}.cd tr.r td{background:#fff0ee}.cd tr.r td.e{color:#b3261e;font-weight:700}.cd tr.v td.e{color:#1b5e20}
.cd .nomesd tr.v{display:none}
.cd #resum table{width:auto;font-size:18px;margin:8px 0;border:1px solid #bbb;background:#fff}.cd #resum td,.cd #resum th{padding:8px 14px;border:1px solid #ddd;text-align:center}.cd #resum td.v{background:#d7f2d9}.cd #resum td.r{background:#ffd9d4;font-weight:700;cursor:pointer}.cd #resum td.g{background:#f0eee8;color:#555}
.cd #rec{border:2px solid #b45309;border-radius:10px;background:#fffaf0;padding:10px 14px;margin:8px 0}.cd #rec button{font:700 18px system-ui,sans-serif;padding:10px 18px;border:2px solid #8a5a1f;border-radius:10px;background:#f1e6d2;color:#000;cursor:pointer;margin:6px 10px 0 0}.cd #rec button.gran{background:#c8efc9;border-color:#2e9d3a}.cd #rec ul{margin:6px 0}
.cd .anys label{font-weight:700;font-size:20px;margin-right:14px}.cd .anys input{width:22px;height:22px;vertical-align:-4px}
@media print{@page{size:A4 landscape;margin:10mm}body *{visibility:hidden}.cd,.cd *{visibility:visible}.cd{position:absolute;left:0;top:0;max-width:none;width:100%;font-size:11px}.cd .bt,.cd #msg{display:none}.cd table{font-size:10px}.cd section{break-inside:auto}}
</style>
<div class="cd" data-csrf="<?= h(csrf()) ?>">
 <h1>🔎 Comprovar dades del TPVWIN</h1>
 <p>Compara el <b>C:\tpvwin</b> d'aquest ordinador amb el que té l'Oficina de la botiga <b><?= h((string)($_SESSION['tienda_cod'] ?? '')) ?></b>, any per any: tiquets, Z tancades, moviments, crèdits, encàrrecs i plantilles. Comprovar només mira: no canvia res.</p>
 <div class="anys"><?php for ($y = (int)date('Y'), $i = 0; $i < CP_ANYS; $i++) echo '<label><input type="checkbox" class="cpany" value="' . ($y - $i) . '" checked> ' . ($y - $i) . '</label>'; ?></div>
 <div class="bt">
  <button type="button" class="gran" id="bFer">🔎 COMPROVAR</button>
  <label><input type="checkbox" id="nomesD" checked> Només el que no quadra</label>
  <button type="button" id="bImp" disabled>🖨 Imprimir A4</button>
  <button type="button" id="bXls" disabled>📊 Guardar Excel</button>
  <a href="gestion.php">🚪 Sortir</a>
 </div>
 <div id="msg"></div>
 <div id="resum"></div>
 <div id="rec" hidden></div>
 <div id="res" class="nomesd"></div>
 <form id="fXls" method="post" action="comprova.php?f=xls" style="display:none"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="r" id="xlsR"></form>
</div>
<script>
(function () {
  var TAULES = <?= json_encode(array_keys(CP_TAULES)) ?>, COLS = <?= json_encode(CP_COLS) ?>, NOMS = <?= json_encode(CP_TAULES, JSON_UNESCAPED_UNICODE) ?>, SUM = {}, FALTA = {}, FONT = {},
      DATA = <?= json_encode(CP_DATA) ?>, CLAU = <?= json_encode(CP_CLAU) ?>, AVUI = <?= (int)date('Y') ?>, BOT = <?= json_encode((int)($_SESSION['tienda_cod'] ?? 0) . ' · ' . (string)cfg('nombre'), JSON_UNESCAPED_UNICODE) ?>;
  var CSRF = document.querySelector('.cd').dataset.csrf, RES = [];
  var $ = function (i) { return document.getElementById(i); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  var eu = function (v) { return (+v || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  var top_ = function () { try { return window.top.pywebview && window.top.pywebview.api ? window.top.pywebview.api : null; } catch (e) { return null; } };   // 4.90: la Caixa va dins del marc de tpv.html: el programa és a dalt
  var api = function () { var a = top_(); return a && a.tpvwin_fitxer ? a : null; };
  $('nomesD').onchange = function () { $('res').classList.toggle('nomesd', this.checked); };
  function data(f) { return f ? f.slice(8, 10) + '/' + f.slice(5, 7) + '/' + f.slice(0, 4) : ''; }
  function pinta(r) {
    var s = document.createElement('section'); s.className = r.ok ? 'v' : 'r'; s.id = 'cp' + r.any + r.t;
    var h = '<h2>' + (r.ok ? '✔' : '✖') + ' ' + esc(r.nom) + ' · TPVWIN ' + r.nL + ' · Oficina ' + r.nO + (r.ok ? ' · quadra' : ' · NO quadra') + '</h2>';
    if (r.mode === 'grup') {
      h += '<table><thead><tr><th></th><th>Data</th><th class="n">TPVWIN</th><th class="n">Oficina</th><th class="n">Import TPVWIN</th><th class="n">Import Oficina</th><th>Estat</th></tr></thead><tbody>';
      r.grups.forEach(function (g) {
        var e = g.ok ? '✔' : g.b ? '✔ Igual (la Oficina suma además TPV_TOT1: ' + eu(g.b1) + ' €)' : ((g.nfalten ? 'Falten a l\'Oficina: ' + g.falten.join(', ') + (g.nfalten > g.falten.length ? '… (' + g.nfalten + ')' : '') + ' ' : '') + (g.nsobren ? 'Només a l\'Oficina: ' + g.sobren.join(', ') + (g.nsobren > g.sobren.length ? '… (' + g.nsobren + ')' : '') : '') || 'Import diferent');
        h += '<tr class="' + (g.ok || g.b ? 'v' : 'r') + '"><td>' + esc(g.k) + '</td><td>' + data(g.f) + '</td><td class="n">' + g.nL + '</td><td class="n">' + g.nO + '</td><td class="n">' + eu(g.iL) + '</td><td class="n">' + eu(g.iO) + '</td><td class="e">' + esc(e) + '</td></tr>';
      });
      h += '</tbody></table>';
      if (r.ok) h += '<p style="margin:6px 12px">Totes les ' + (r.ngrups == null ? r.grups.length : r.ngrups) + ' quadren.</p>';
      else if (r.nmal > r.grups.length) h += '<p style="margin:6px 12px">Se n\'ensenyen ' + r.grups.length + ' de ' + r.nmal + '.</p>';
    } else {
      h += '<p style="margin:6px 12px">Per ' + esc((r.cols || []).join(' + ')) + '.' + (r.ok ? ' Totes les files hi són.' : '') + '</p>';
      if (!r.ok) h += '<table><thead><tr><th>Falten a l\'Oficina (' + r.nfalten + ')</th><th>Només a l\'Oficina (' + r.nsobren + ')</th></tr></thead><tbody><tr class="r"><td class="e">' + r.falten.map(esc).join('<br>') + (r.nfalten > r.falten.length ? '<br>…' : '') + '</td><td class="e">' + r.sobren.map(esc).join('<br>') + (r.nsobren > r.sobren.length ? '<br>…' : '') + '</td></tr></tbody></table>';
    }
    if (r.colsL) h += '<p style="margin:6px 12px;font-size:14px">El archivo del TPVWIN trae: ' + esc(r.colsL.join(', ')) + '</p>';
    s.innerHTML = h; $('res').appendChild(s);
  }
  function b64aBytes(b) { var s = atob(b), u = new Uint8Array(s.length); for (var i = 0; i < s.length; i++) u[i] = s.charCodeAt(i); return u; }
  // 5.88: quadre resum, una fila per any (verd quadra, vermell no quadra i en tocar-lo hi va, gris no hi ha dades en aquest ordinador)
  function resum() {
    var ys = Object.keys(SUM).sort().reverse();
    $('resum').innerHTML = !ys.length ? '' : '<table><thead><tr><th>Any</th>' + TAULES.map(function (t) { return '<th>' + esc(NOMS[t]) + '</th>'; }).join('') + '</tr></thead><tbody>' + ys.map(function (y) {
      return '<tr><td><b>' + y + '</b></td>' + TAULES.map(function (t) { var x = SUM[y][t]; return x == null ? '<td></td>' : x === 'no' ? '<td class="g">no hi ha</td>' : x === 'prog' ? '<td class="g">programa 1.46</td>' : x === 'err' ? '<td class="r">⚠</td>' : '<td class="' + (x.ok ? 'v">✔' : 'r" data-v="cp' + y + t + '">✖') + ' <small>' + x.nL + ' / ' + x.nO + '</small></td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table>';
  }
  $('resum').onclick = function (e) { var c = e.target.closest('td[data-v]'), d = c && $(c.dataset.v); if (d) d.scrollIntoView({behavior: 'smooth'}); };
  // 5.88: la taula d'aquell any: C:\\tpvwin\\<any>; si no hi és, dins de la carpeta d'ara (el tpvwin hi guarda també els anys d'abans). Només les files d'aquell any.
  async function llegeix(t, any) {
    var no = {no: 1};
    for (var c of (any === AVUI ? [AVUI] : [any, AVUI])) {
      var f = t === 'T21LIN' ? await api().tpvwin_linies(c) : await api().tpvwin_fitxer(t, c, COLS[t]);
      if (!f) return {error: 'no s\'ha pogut llegir'};
      if (f.error) { if (/^No hay /.test(f.error)) continue; return f; }
      if (t !== 'T44CRE' && f.ruta && f.ruta.indexOf('\\' + c + '\\') < 0) continue;   // la de l'arrel no diu de quin any és
      var i = f.cols.indexOf(DATA[t]); if (i < 0) return {error: 'la taula no porta ' + DATA[t]};
      f.files = f.files.filter(function (r) { return String(r[i] || '').slice(0, 4) === String(any); }); f.carpeta = c;
      if (f.files.length) return f; no = {no: 1, buit: f};
    }
    return no;
  }
  // 5.88: RECOLLIR EL QUE FALTA. Primer ho diu i demana Acceptar. Si les Z que hi ha als dos llocs no s'assemblen gens, és el tpvwin d'una altra botiga: no deixa
  function pintaRec() {
    var d = $('rec'), l = [], iguals = 0, comuns = 0; d.hidden = true; d.innerHTML = '';
    Object.keys(FALTA).sort().reverse().forEach(function (y) { TAULES.forEach(function (t) { var x = FALTA[y][t]; if (x && x.n) l.push({y: +y, t: t, n: x.n, k: x.k}); }); });
    RES.forEach(function (r) { if (r.t === 'T21CAB') r.grups.forEach(function (g) { if (g.nL && g.nO) { comuns++; if (g.ok) iguals++; } }); });
    if (!l.length) return null; d.hidden = false;
    if (comuns >= 3 && !iguals) { d.innerHTML = '<b>⚠ Cap de les ' + comuns + ' Z és igual: sembla el TPVWIN d\'una altra botiga. No es recull res.</b>'; return null; }
    if (!api() || !api().tpvwin_files) { d.innerHTML = '<b>⬇ Hi ha dades per recollir. Cal el programa fleca360 1.46 en aquest ordinador.</b>'; return null; }
    d.innerHTML = '<b>Falten a l\'Oficina:</b><ul>' + l.map(function (x) { return '<li>' + x.y + ' · ' + esc(NOMS[x.t]) + ': <b>' + x.n + '</b></li>'; }).join('') + '</ul><div id="recb"><button type="button" class="gran" id="bRec">⬇ RECOLLIR EL QUE FALTA</button></div>';
    $('bRec').onclick = function () {
      $('recb').innerHTML = '<p><b>S\'entrarà a la botiga ' + esc(BOT) + '.</b> El que ja hi ha no es toca. És el TPVWIN d\'aquesta botiga?</p><button type="button" class="gran" id="bSi">✔ ACCEPTAR</button><button type="button" id="bNo">✖ CANCEL·LAR</button>';
      $('bNo').onclick = pintaRec; $('bSi').onclick = function () { recull(l); };
    };
    return l;
  }
  async function recull(l) {
    $('recb').innerHTML = ''; $('bFer').disabled = true; var tot = 0, err = '';
    for (var x of l) {
      var pas = x.t === 'T42MOV' ? 10 : x.t === 'T21LIN' ? 800 : 1000;
      for (var i = 0; i < x.k.length && !err; i += pas) {
        $('msg').textContent = '⬇ ' + x.y + ' · ' + NOMS[x.t] + ' ' + Math.min(100, Math.round((i + pas) * 100 / x.k.length)) + '%';
        var f = await api().tpvwin_files(x.t, FONT[x.y][x.t], CLAU[x.t], x.k.slice(i, i + pas));
        if (!f || f.error) { err = (f && f.error) || 'no s\'ha pogut llegir'; break; }
        var j = await fetch('comprova.php?f=entrar&t=' + x.t, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({any: x.y, cols: f.cols, files: f.files})})
          .then(function (r) { return r.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; });
        if (j.error) { err = j.error; break; } tot += j.n;
      }
      if (err) break;
    }
    await fer(); $('msg').textContent = (err ? '⚠ ' + err + ' · ' : '') + '⬇ Recollides ' + tot + ' files. ' + $('msg').textContent;
  }
  async function fer() {
    var anys = [].map.call(document.querySelectorAll('.cpany:checked'), function (c) { return +c.value; }); if (!anys.length) { $('msg').textContent = 'Marca algun any.'; return; }
    for (var w = 0; !api() && w < 20; w++) await new Promise(function (r) { setTimeout(r, 300); });
    if (!api()) { $('msg').textContent = avisProg(); return; }
    $('bFer').disabled = true; $('bImp').disabled = $('bXls').disabled = true; $('res').innerHTML = ''; RES = []; SUM = {}; FALTA = {}; FONT = {}; $('rec').hidden = true; var errs = 0;
    for (var ANY of anys) { SUM[ANY] = {}; FALTA[ANY] = {}; FONT[ANY] = {};
    for (var i = 0; i < TAULES.length; i++) {
      var t = TAULES[i]; resum(); $('msg').textContent = '⏳ ' + ANY + ' · ' + NOMS[t] + ' (' + t + '.DB)…';
      if (t === 'T21LIN' && !api().tpvwin_linies) { SUM[ANY][t] = 'prog'; continue; }
      var f; try { f = await llegeix(t, ANY); } catch (e) { f = {error: String(e && e.message || e)}; }
      if (f && f.no) { if (ANY === AVUI && f.buit) { f = f.buit; } else { SUM[ANY][t] = 'no'; continue; } }   // aquell any no és en aquest ordinador
      if (!f || f.error) { errs++; SUM[ANY][t] = 'err'; var s = document.createElement('section'); s.className = 'r'; s.innerHTML = '<h2>✖ ' + esc(NOMS[t]) + ': ' + esc((f && f.error) || 'no s\'ha pogut llegir') + '</h2>'; $('res').appendChild(s); continue; }
      var j = await fetch('comprova.php?f=comp&t=' + t, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({any: ANY, cols: f.cols, files: f.files})})
        .then(function (x) { return x.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; });
      if (j.error) { errs++; SUM[ANY][t] = 'err'; var s2 = document.createElement('section'); s2.className = 'r'; s2.innerHTML = '<h2>✖ ' + esc(NOMS[t]) + ': ' + esc(j.error) + '</h2>'; $('res').appendChild(s2); continue; }
      FALTA[ANY][t] = {n: j.r.nfalta, k: j.r.fclaus}; FONT[ANY][t] = f.carpeta; delete j.r.fclaus;
      RES.push(j.r); SUM[ANY][t] = j.r; pinta(j.r);
    } }
    resum(); pintaRec();
    var mal = RES.filter(function (r) { return !r.ok; }).length;
    $('msg').textContent = (RES.length ? (mal ? '✖ ' + mal + ' de ' + RES.length + ' no quadren.' : errs ? '' : '✔ Tot quadra.') : errs ? '' : 'No hi ha dades d\'aquests anys en aquest ordinador.') + (errs ? ' ⚠ ' + errs + ' no s\'han pogut llegir.' : '');
    $('bFer').disabled = false; $('bImp').disabled = $('bXls').disabled = !RES.length;
  }
  $('bFer').onclick = fer;
  $('bImp').onclick = function () { window.print(); };
  $('bXls').onclick = function () { $('xlsR').value = JSON.stringify(RES); $('fXls').submit(); };
  function avisProg() { return top_() ? '⚠ El programa fleca360 de este ordenador es antiguo: hay que instalar el nuevo (1.32) con instalarcaixa.' : '⚠ Solo funciona dentro del programa fleca360 del ordenador que tiene el TPVWIN (C:\\tpvwin).'; }
  setTimeout(function () { if (!api()) $('msg').textContent = avisProg(); }, 6000);
})();
</script>
<?php foot();
