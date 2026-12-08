<?php
// 2.627 (08/12/2026, l'usuari: «ves por acabar el holding»): punts 4, 5 i 6 de la societat holding.
//   4) holding_ops.php: participacions, dividends, préstecs i factures de gestió, cada operació amb el seu apunt (diario.lin_tras = 'H/<id>').
//   5) holding_grup.php: balanç i resultats de cada empresa controlada i la suma sense les operacions entre elles. Només es LLEGEIX la seva base.
//   6) holding_fiscal.php: resums per al gestor (200, 202, 232, 123). No s'envia res a Hisenda.
// Comptabilitat oficial: tot va amb la sèrie A.
declare(strict_types=1);

/** Operacions: text, amb qui (emp, soci, tots), camps que demana a més de l'import (int = interessos, ret = retenció, cost, curt = curt termini, orig = reserves, ex = exempció). */
const HO_OPS = [
    'DR' => ['Dividend cobrat', 'emp', ['ret', 'ex']], 'DP' => ['Dividend pagat als socis', 'soci', ['ret', 'orig']],
    'PD' => ['Préstec donat', 'tots', ['curt']], 'PC' => ['Cobrament d\'un préstec donat', 'tots', ['int', 'ret', 'curt']],
    'PR' => ['Préstec rebut', 'tots', ['curt']], 'PT' => ['Pagament d\'un préstec rebut', 'tots', ['int', 'ret', 'curt']],
    'CP' => ['Compra de participacions', 'emp', []], 'VP' => ['Venda de participacions', 'emp', ['cost', 'ex']],
];
/** Comptes de cada empresa o soci: [prefix empresa, prefix soci, nom]. La subcompta és el prefix + el número de la fitxa. */
const HO_PREF = [
    'part' => ['2403', null, 'PARTICIPACIONES'], 'donL' => ['2423', '2425', 'PRESTAMO L/P A'], 'donC' => ['5323', '5325', 'PRESTAMO C/P A'], 'rebL' => ['1633', '1635', 'DEUDA L/P CON'], 'rebC' => ['5133', '5135', 'DEUDA C/P CON'],
    'div' => ['7600', null, 'DIVIDENDOS'], 'intI' => ['76200', '76202', 'INTERESES COBRADOS'], 'intD' => ['6620', '6622', 'INTERESES PAGADOS'], 'cli' => ['4330', null, 'CLIENTE'],
];
/** Comptes per començar (prefix => nom); s'omplen amb zeros fins a la llargada de les subcomptes. */
const HO_PLA = ['100' => 'CAPITAL SOCIAL', '110' => 'PRIMA DE EMISION', '112' => 'RESERVA LEGAL', '113' => 'RESERVAS VOLUNTARIAS', '118' => 'APORTACIONES DE SOCIOS', '120' => 'REMANENTE', '121' => 'RESULTADOS NEGATIVOS EJERC. ANTERIORES', '129' => 'RESULTADO DEL EJERCICIO',
    '410' => 'ACREEDORES POR SERVICIOS', '4700' => 'H.P. DEUDORA POR IVA', '4709' => 'H.P. DEUDORA POR DEVOLUCION IMPUESTOS', '472' => 'H.P. IVA SOPORTADO', '473' => 'H.P. RETENCIONES Y PAGOS A CUENTA', '4750' => 'H.P. ACREEDORA POR IVA', '4751' => 'H.P. ACREEDORA RETENCIONES PRACTICADAS',
    '4752' => 'H.P. ACREEDORA IMPUESTO SOCIEDADES', '477' => 'H.P. IVA REPERCUTIDO', '572' => 'BANCO', '623' => 'SERVICIOS PROFESIONALES (GESTORIA)', '626' => 'SERVICIOS BANCARIOS', '629' => 'OTROS SERVICIOS', '6300' => 'IMPUESTO SOBRE SOCIEDADES', '631' => 'OTROS TRIBUTOS',
    '673' => 'PERDIDAS VENTA DE PARTICIPACIONES', '705' => 'SERVICIOS DE GESTION A EMPRESAS DEL GRUPO', '773' => 'BENEFICIOS VENTA DE PARTICIPACIONES'];

/** Entrada comuna de les pantalles de la holding: permís (el de la pantalla germana) i que l'empresa sigui una holding. */
function ho_entra(string $permis): void {
    if (!pot_entrar($permis)) { http_response_code(403); exit(h(t('No tens permís per entrar aquí.'))); }
    if (!es_holding()) { header('Location: inici.php'); exit; }
}
function ho_taules(): void {
    $fi = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
    ex('CREATE TABLE IF NOT EXISTS hold_emp (id INT NOT NULL AUTO_INCREMENT, nom VARCHAR(80) NOT NULL, nif VARCHAR(20) NULL, pct DECIMAL(7,4) NULL, data DATE NULL, cost DECIMAL(14,2) NULL, baixa DATE NULL, PRIMARY KEY (id))' . $fi);
    ex('CREATE TABLE IF NOT EXISTS hold_soci (id INT NOT NULL AUTO_INCREMENT, nom VARCHAR(80) NOT NULL, nif VARCHAR(20) NULL, pct DECIMAL(7,4) NULL, data DATE NULL, PRIMARY KEY (id))' . $fi);
    ex('ALTER TABLE hold_emp ADD COLUMN IF NOT EXISTS base VARCHAR(64) NULL');   // la base d'on es llegeix el seu balanç (es posa amb la llave maestra)
    ex('CREATE TABLE IF NOT EXISTS hold_op (id INT NOT NULL AUTO_INCREMENT, `any` SMALLINT NOT NULL, tip CHAR(2) NOT NULL, fec DATE NOT NULL, emp_id INT NULL, soci_id INT NULL, imp DECIMAL(14,2) NOT NULL, inte DECIMAL(14,2) NOT NULL DEFAULT 0, ret DECIMAL(14,2) NOT NULL DEFAULT 0,
        cost DECIMAL(14,2) NOT NULL DEFAULT 0, curt TINYINT NOT NULL DEFAULT 0, exempt TINYINT NOT NULL DEFAULT 0, cta VARCHAR(10) NOT NULL, orig VARCHAR(10) NULL, des VARCHAR(30) NULL, PRIMARY KEY (id), KEY k_any (`any`, fec))' . $fi);
}
/** «1.234,56», «1234.56» o «100.000» → número en text; null si és buit, false si no és un número. Als percentatges, un punt sol és sempre decimal. */
function ho_num(string $s, bool $pct) {
    $s = (string)preg_replace('/[\s€%]/u', '', $s); if ($s === '') return null;
    if (str_contains($s, ',')) { if (!preg_match('/^(\d+|\d{1,3}(\.\d{3})+),\d*$/', $s)) return false; $s = str_replace(['.', ','], ['', '.'], $s); }
    elseif (!$pct && preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) $s = str_replace('.', '', $s);
    return preg_match('/^\d{1,12}(\.\d*)?$/', $s) ? rtrim($s, '.') : false;
}
function ho_data(string $s) {
    $s = trim($s); if ($s === '') return null;
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $s : false;
}
/** El NIF sense punts, guions ni el «ES» del davant, per comparar. */
function ho_nif(?string $n): string { return (string)preg_replace('/^ES(?=[A-Z0-9]{9}$)/', '', (string)preg_replace('/[^A-Z0-9]/', '', strtoupper((string)$n))); }
/** Orientatiu (art. 21 LIS): 5 % o més i un any de tinença a la data de l'operació. */
function ho_5i1(array $e, string $fec): bool { return (float)($e['pct'] ?? 0) >= 5 && !empty($e['data']) && date('Y-m-d', strtotime(substr((string)$e['data'], 0, 10) . ' +1 year')) <= $fec; }

// ---- Subcomptes ----
function ho_cta0(int $any, string $pre): string { return str_pad($pre, subcta_llargada($any), '0'); }
function ho_posa_cta(int $any, string $cta, string $nom, ?string $nif = null): string {
    if (!q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $cta])) ex('INSERT INTO subcta (`any`, g_cod, g_des, g_dni) VALUES (?, ?, ?, ?)', [$any, $cta, mb_substr($nom, 0, 40), $nif !== null && $nif !== '' ? mb_substr($nif, 0, 12) : null]);
    return $cta;
}
/** La subcompta $k (HO_PREF) d'una empresa o soci, sense crear-la. */
function ho_cta_de(int $any, string $k, bool $soci, int $id): string {
    $pre = (string)HO_PREF[$k][$soci ? 1 : 0]; $n = subcta_llargada($any) - strlen($pre);
    if ($n < 1 || strlen((string)$id) > $n) throw new RuntimeException(t('Les subcomptes d\'aquest exercici són massa curtes.'));
    return $pre . str_pad((string)$id, $n, '0', STR_PAD_LEFT);
}
function ho_cta_crea(int $any, string $k, bool $soci, array $q): string { return ho_posa_cta($any, ho_cta_de($any, $k, $soci, (int)$q['id']), HO_PREF[$k][2] . ' ' . $q['nom'], (string)($q['nif'] ?? '')); }
/** Crea els comptes que falten per començar. Torna quants n'ha fet. S'ha de cridar dins d'una transacció. */
function ho_pla(int $any): int {
    $n0 = (int)q1('SELECT COUNT(*) n FROM subcta WHERE `any` = ?', [$any])['n'];
    foreach (HO_PLA as $p => $nom) ho_posa_cta($any, ho_cta0($any, (string)$p), $nom);
    foreach (q('SELECT g_des, g_cv, g_cv1 FROM tiva') as $t) foreach (['g_cv' => 'IVA REPERCUTIDO ', 'g_cv1' => 'IVA SOPORTADO '] as $c => $tx) if (($x = trim((string)$t[$c])) !== '' && ctype_digit($x)) ho_posa_cta($any, $x, $tx . $t['g_des']);
    foreach (q('SELECT * FROM hold_emp WHERE baixa IS NULL') as $e) foreach (['part', 'div', 'cli'] as $k) ho_cta_crea($any, $k, false, $e);
    // Subcompta Text Lliure: la que ve copiada d'una altra empresa no existeix aquí → serveis de gestió
    $f = ficha_empresa(null, $any);
    if ($f && !q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, trim((string)($f['em_cta'] ?? ''))])) ex('UPDATE empresa SET em_cta = ? WHERE id = ?', [ho_cta0($any, '705'), $f['id']]);
    return (int)q1('SELECT COUNT(*) n FROM subcta WHERE `any` = ?', [$any])['n'] - $n0;
}
/** Les línies de l'apunt d'una operació ($o = fila de hold_op, $qui = empresa o soci). Crea les subcomptes que faltin. */
function ho_linies(array $o, array $qui): array {
    $any = (int)$o['any']; $soci = !empty($o['soci_id']); $tip = $o['tip']; $c = fn(string $k) => ho_cta_crea($any, $k, $soci, $qui); $r = [];
    $des = trim((string)($o['des'] ?? '')) ?: mb_substr(['DR' => 'Dividendo ', 'DP' => 'Dividendo a ', 'PD' => 'Prestamo a ', 'PC' => 'Cobro prestamo ', 'PR' => 'Prestamo de ', 'PT' => 'Pago prestamo ', 'CP' => 'Compra particip. ', 'VP' => 'Venta particip. '][$tip] . $qui['nom'], 0, 30);
    $posa = function (string $cta, string $costat, float $imp) use (&$r, $des) { if (round($imp, 2) != 0.0) $r[] = ['cta' => $cta, 'costat' => $costat, 'imp' => round($imp, 2), 'des' => $des, 'cen' => null, 'extra' => []]; };
    $fix = fn(string $p) => ho_posa_cta($any, ho_cta0($any, $p), HO_PLA[$p]);
    $imp = (float)$o['imp']; $int = (float)$o['inte']; $ret = (float)$o['ret']; $cost = (float)$o['cost']; $cur = !empty($o['curt']) ? 'C' : 'L'; $bc = (string)$o['cta'];
    switch ($tip) {
        case 'DR': $posa($bc, 'D', $imp - $ret); if ($ret) $posa($fix('473'), 'D', $ret); $posa($c('div'), 'H', $imp); break;
        case 'DP': $posa((string)$o['orig'], 'D', $imp); if ($ret) $posa($fix('4751'), 'H', $ret); $posa($bc, 'H', $imp - $ret); break;
        case 'PD': $posa($c('don' . $cur), 'D', $imp); $posa($bc, 'H', $imp); break;
        case 'PC': $posa($bc, 'D', $imp + $int - $ret); if ($ret) $posa($fix('473'), 'D', $ret); if ($imp) $posa($c('don' . $cur), 'H', $imp); if ($int) $posa($c('intI'), 'H', $int); break;
        case 'PR': $posa($bc, 'D', $imp); $posa($c('reb' . $cur), 'H', $imp); break;
        case 'PT': if ($imp) $posa($c('reb' . $cur), 'D', $imp); if ($int) $posa($c('intD'), 'D', $int); if ($ret) $posa($fix('4751'), 'H', $ret); $posa($bc, 'H', $imp + $int - $ret); break;
        case 'CP': $posa($c('part'), 'D', $imp); $posa($bc, 'H', $imp); break;
        case 'VP': $posa($bc, 'D', $imp); $posa($c('part'), 'H', $cost); if ($imp > $cost) $posa($fix('773'), 'H', $imp - $cost); elseif ($imp < $cost) $posa($fix('673'), 'D', $cost - $imp); break;
    }
    return $r;
}

// ---- 5) Les empreses del grup ----
/** La base d'una empresa controlada es pot llegir? ['' o el motiu, nom i NIF que hi ha a la seva fitxa]. Només llegeix. */
function ho_base_prova(string $b): array {
    if (!nombre_base_ok($b)) return [t('El nom de la base no és correcte.'), '', ''];
    if (strcasecmp($b, (string)cfg('base')) === 0) return [t('Aquesta és la base de la mateixa holding.'), '', ''];
    try {
        $f = q1("SELECT * FROM `$b`.empresa ORDER BY CAST(em_any AS UNSIGNED) DESC, CAST(em_cod AS UNSIGNED) LIMIT 1"); q1("SELECT lin_cta FROM `$b`.diario LIMIT 1"); q1("SELECT g_dni FROM `$b`.subcta LIMIT 1");
        return $f ? ['', trim((string)$f['em_nom']), (string)$f['em_dni']] : [t('Aquesta base no té cap empresa.'), '', ''];
    } catch (Throwable $e) { error_log('erpweb holding base: ' . $e->getMessage()); return [t('No es pot llegir aquesta base: no existeix o, a Plesk, l\'usuari de la base de la holding no hi té accés.'), '', '']; }
}
/** Saldos (deure − haver) d'una empresa del grup i la part que és amb les altres.
 *  $b = base; $nifs = NIF de les altres empreses triades; $fixes = subcomptes que se sap que són del grup (la holding).
 *  Torna ['s' => [subcompta => saldo], 'g' => [subcompta => saldo que s'elimina], 'avis' => [textos]]. */
function ho_saldos(string $b, int $any, string $fin, array $nifs, array $fixes = []): array {
    $w = "`any` = ? AND lin_ser = 'A' AND COALESCE(lin_tip, 0) NOT IN (10, 11) AND lin_fec <= ?"; $s = []; $avis = [];
    foreach (q("SELECT lin_cta c, SUM(COALESCE(lin_deb, 0)) - SUM(COALESCE(lin_hab, 0)) s FROM `$b`.diario WHERE $w GROUP BY lin_cta", [$any, $fin]) as $x) { $v = round((float)$x['s'], 2); if ($v != 0.0) $s[(string)$x['c']] = $v; }
    $grup = array_fill_keys(array_map('strval', $fixes), true);
    foreach (q("SELECT g_cod c, g_dni n FROM `$b`.subcta WHERE `any` = ? AND COALESCE(g_dni, '') <> ''", [$any]) as $x) if (isset($nifs[ho_nif($x['n'])])) $grup[(string)$x['c']] = true;
    foreach (["SELECT cli_con c, cli_dni n FROM `$b`.clients WHERE COALESCE(cli_con, '') <> ''", "SELECT cli_con c, g_dni n FROM `$b`.proveed WHERE COALESCE(cli_con, '') <> ''"] as $sql) {
        $si = []; $no = [];
        foreach (q($sql) as $x) if (isset($nifs[ho_nif($x['n'])])) $si[trim((string)$x['c'])] = true; else $no[trim((string)$x['c'])] = true;
        foreach ($si as $c => $_) if (isset($no[$c])) $avis[] = sprintf(t('la subcompta %s és d\'una empresa del grup i també d\'altres: no s\'ha pogut separar.'), $c); else $grup[(string)$c] = true;
    }
    $g = []; $q4 = [];
    foreach ($grup as $c => $_) { $c = (string)$c; if (preg_match('/^(47|57)/', $c)) continue; if (isset($s[$c])) $g[$c] = $s[$c]; if ($c !== '' && $c[0] === '4') $q4[] = $c; }
    // Factures entre empreses: les despeses i els ingressos dels apunts que porten la subcompta del client o proveïdor del grup (les comissions del banc, no)
    if ($q4) foreach (q("SELECT lin_cta c, SUM(COALESCE(lin_deb, 0)) - SUM(COALESCE(lin_hab, 0)) s FROM `$b`.diario WHERE $w AND SUBSTR(lin_cta, 1, 1) IN ('6', '7') AND SUBSTR(lin_cta, 1, 3) <> '626'
        AND lin_clave IN (SELECT lin_clave FROM `$b`.diario WHERE `any` = ? AND lin_ser = 'A' AND lin_cta IN (" . implode(',', array_fill(0, count($q4), '?')) . ')) GROUP BY lin_cta', array_merge([$any, $fin, $any], $q4)) as $x)
        if (!isset($grup[(string)$x['c']]) && round((float)$x['s'], 2) != 0.0) $g[(string)$x['c']] = round((float)$x['s'], 2);
    if (!$s) $avis[] = sprintf(t('no té apunts de l\'exercici %d.'), $any);
    elseif (abs($d = round(array_sum($s), 2)) >= 0.01) $avis[] = sprintf(t('el seu diari no quadra (%s €).'), number_format($d, 2, ',', '.'));
    return ['s' => $s, 'g' => $g, 'avis' => $avis];
}
/** Subcomptes de la holding que són del grup pel seu número (encara que a la fitxa s'hagi canviat el NIF). */
function ho_fixes(int $any, array $ids): array { $o = []; foreach ($ids as $id) foreach (array_keys(HO_PREF) as $k) $o[] = ho_cta_de($any, $k, false, (int)$id); return $o; }

/** Línies del resum: clau => text; el signe és el que es veu (ingressos, actiu i patrimoni en positiu). */
const HO_RES = ['ven' => 'Vendes i serveis', 'alt' => 'Altres ingressos', 'com' => 'Compres i consum', 'per' => 'Personal', 'des' => 'Altres despeses', 'amo' => 'Amortitzacions i provisions', '=exp' => 'Resultat d\'explotació',
    'fin' => 'Ingressos financers i dividends', 'gfi' => 'Despeses financeres', 'ext' => 'Vendes d\'immobilitzat i extraordinaris', '=abi' => 'Resultat abans d\'impostos', 'imp' => 'Impost de Societats', '=res' => 'RESULTAT'];
const HO_ACT = ['imm' => 'Immobilitzat', 'par' => 'Participacions en empreses', 'ifi' => 'Altres inversions i préstecs donats', 'exi' => 'Existències', 'deu' => 'Clients i altres deutors', 'tre' => 'Caixa i bancs'];
const HO_PAS = ['cap' => 'Capital i reserves', 'rex' => 'Resultat de l\'exercici', 'llt' => 'Deutes a llarg termini', 'crt' => 'Deutes a curt termini'];
/** A quina línia va una subcompta; $s = el seu saldo (les de deutors i creditors van a un costat o l'altre segons el signe). */
function ho_linia(string $c, float $s): string {
    $g = substr($c, 0, 2); $t = substr($c, 0, 3);
    if ($c[0] === '7') return match (true) { $g === '70' => 'ven', $g === '76' => 'fin', $g === '77' => 'ext', $g === '79' => 'amo', $g === '71' => 'com', default => 'alt' };
    if ($c[0] === '6') return match (true) { in_array($t, ['630', '633', '638'], true) => 'imp', $g === '60' || $g === '61' => 'com', $g === '64' => 'per', $g === '66' => 'gfi', $g === '67' => 'ext', $g === '68' || $g === '69' => 'amo', default => 'des' };
    if ($c[0] === '2') return match (true) { in_array($t, ['240', '241', '293'], true) => 'par', in_array($g, ['24', '25', '26', '27'], true) || in_array($t, ['294', '295', '296', '297', '298', '299'], true) => 'ifi', default => 'imm' };
    if ($c[0] === '3') return 'exi';
    if ($c[0] === '1') return in_array($g, ['10', '11', '12', '13', '19'], true) ? 'cap' : 'llt';
    if ($t === '557') return 'cap';
    if ($g === '57') return 'tre';
    if ($g === '53' || $g === '54') return 'ifi';
    return $s >= 0 ? 'deu' : 'crt';
}
/** Tot el grup. $emps = [['nom', 'base', 'pct', 'nif', 'fixes'], …]. Torna les columnes ja sumades per línia i per compte de 3 xifres. */
function ho_grup(array $emps, int $any, string $fin): array {
    $r = ['col' => [], 'cta' => [], 'elim' => [], 'elimc' => [], 'avis' => [], 'adj' => 0.0, 'dif' => 0.0]; $tot = 0.0; $adj = 0.0;
    $zero = array_fill_keys(array_merge(array_keys(HO_RES), array_keys(HO_ACT), array_keys(HO_PAS)), 0.0); $r['elim'] = $zero;
    foreach ($emps as $i => $e) {
        $nifs = []; foreach ($emps as $j => $o) if ($j !== $i && ho_nif($o['nif']) !== '' && ho_nif($o['nif']) !== ho_nif($e['nif'])) $nifs[ho_nif($o['nif'])] = true;
        $x = ho_saldos($e['base'], $any, $fin, $nifs, $e['fixes'] ?? []); $r['col'][$i] = $zero;
        foreach ($x['avis'] as $a) $r['avis'][] = $e['nom'] . ': ' . $a;
        foreach ($x['s'] as $c => $s) { $c = (string)$c; if ($c === '') continue; $r['col'][$i][ho_linia($c, $s)] += $s; $k = substr($c, 0, 3); $r['cta'][$k][$i] = ($r['cta'][$k][$i] ?? 0.0) + $s; }
        foreach ($x['g'] as $c => $s) { $c = (string)$c; $r['elim'][ho_linia($c, $x['s'][$c] ?? $s)] -= $s; $k = substr($c, 0, 3); $r['cta'][$k] ??= []; $r['elimc'][$k] = ($r['elimc'][$k] ?? 0.0) - $s; $tot += $s; if (in_array($k, ['240', '760'], true)) $adj += $s; }
    }
    // El que s'elimina ha de quedar quadrat: participacions i dividends contra el capital i les reserves; la resta són diferències entre els llibres de les empreses
    $r['adj'] = round($adj, 2); $r['dif'] = round($tot - $adj, 2); $r['elim']['cap'] += $r['adj'];
    $calc = function (array $v) use ($zero): array {   // signe de la pantalla i subtotals
        foreach (['ven', 'alt', 'com', 'per', 'des', 'amo', 'fin', 'gfi', 'ext', 'imp', 'cap', 'llt', 'crt'] as $k) $v[$k] = -$v[$k];
        $v['=exp'] = $v['ven'] + $v['alt'] + $v['com'] + $v['per'] + $v['des'] + $v['amo']; $v['=abi'] = $v['=exp'] + $v['fin'] + $v['gfi'] + $v['ext']; $v['=res'] = $v['rex'] = $v['=abi'] + $v['imp'];
        return array_map(fn($x) => round($x, 2) + 0.0, $v);
    };
    $r['suma'] = $zero; foreach ($r['col'] as $i => $c) { $r['col'][$i] = $calc($c); foreach ($r['col'][$i] as $k => $x) $r['suma'][$k] += $x; }
    $r['elim'] = $calc($r['elim']); $r['tot'] = []; foreach ($zero as $k => $_) $r['tot'][$k] = round($r['suma'][$k] + $r['elim'][$k], 2);
    ksort($r['cta'], SORT_STRING);
    return $r;
}

// ---- 6) Impostos ----
/** Saldo (deure − haver) de la holding per prefixos, entre dates, sense regularització ni tancament. */
function ho_saldo(int $any, array $pre, string $fin, string $des = ''): float {
    $w = implode(' OR ', array_fill(0, count($pre), 'lin_cta LIKE ?'));
    return round((float)(q1("SELECT SUM(COALESCE(lin_deb, 0)) - SUM(COALESCE(lin_hab, 0)) s FROM diario WHERE `any` = ? AND lin_ser = 'A' AND COALESCE(lin_tip, 0) NOT IN (10, 11) AND lin_fec <= ? AND lin_fec >= ? AND ($w)", array_merge([$any, $fin, $des ?: '1900-01-01'], array_map(fn($p) => $p . '%', $pre)))['s'] ?? 0), 2);
}
/** Base orientativa fins a una data: resultat abans d'impostos, 95 % exempt de dividends i de beneficis de vendes, i base. */
function ho_base_is(int $any, string $fin): array {
    $res = -round(ho_saldo($any, ['6', '7'], $fin) - ho_saldo($any, ['630', '633', '638'], $fin), 2); $div = $ven = 0.0;
    foreach (q("SELECT tip, imp, cost FROM hold_op WHERE `any` = ? AND fec <= ? AND exempt = 1 AND tip IN ('DR', 'VP')", [$any, $fin]) as $o) if ($o['tip'] === 'DR') $div += (float)$o['imp']; else $ven += max(0.0, (float)$o['imp'] - (float)$o['cost']);
    $ex = round($div * 0.95, 2) + round($ven * 0.95, 2);
    return ['res' => $res, 'div' => round($div, 2), 'ven' => round($ven, 2), 'ex' => round($ex, 2), 'base' => round($res - $ex, 2)];
}
