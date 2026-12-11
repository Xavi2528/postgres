<?php
// Comptabilitat > UTILITATS D'APUNTS. Fet el 25/11/2026 a petició de l'usuari, com FACWIN Comptabilitat > Utilidades (General.pas):
//   · Recalcular (util1Click → UCrear.RecalSaldo): torna a fer la taula SALDOS (acumulats per sèrie + subcompta i mes) a partir del diari.
//     Esborra les files sense subcompta o sense sèrie, posa els 12 mesos a 0 i hi suma cada línia del diari. Els pressupostos (lin_preN) es conserven.
//   · Canviar subcompta (util3Click amb Tag 0 → CanviaSub.pas, tipus 0): al diari, LIN_CTA i LIN_PAR (contrapartida) de la subcompta vella
//     passen a la nova (que ha d'existir) i després es recalculen els saldos. A la mateixa finestra, canviar el Centre de Cost (LIN_CEN) d'un
//     centre a un altre o, si no es posa l'origen, posar-lo a totes les línies que no en tenen. No toca les fitxes de clients / proveïdors.
//   · Ordenar (util2Click): ordena els apunts per sèrie, data i número i els RENUMERA (1, 2, 3...) de nou: LIN_DOC = número i
//     LIN_CLAVE = sèrie + número. Deixa a la fitxa de l'empresa l'últim número (G_APUA / G_APUB).
// Prudència (rescriuen la comptabilitat): només l'exercici de treball (any_actual()), mai la sèrie privada B sense el permís (veu_serie()),
// no es fa res amb l'exercici tancat (com el VerCierre de FACWIN), vista prèvia de què canviarà, tot dins d'una transacció i al registre.
// Canviar subcompta i Ordenar demanen, a més, marcar la casella de confirmació i la contrasenya del treballador (o la llave mestra).
// Diferències amb FACWIN (a propòsit): el mes dels saldos surt de la data de l'apunt (la web grava LIN_GRU = 1 als apunts nous);
// a Ordenar, cada sèrie comença a l'1 (FACWIN començava la B al 2 si hi havia apunts A) i un apunt amb línies de dates diferents no es parteix.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$any = any_actual();
$MODES = ['recalc' => 'Recalcular Saldos', 'sub' => 'Canviar Subcompta / Centre de Cost', 'ordenar' => 'Ordenar Apunts'];
$m = isset($MODES[$_GET['m'] ?? '']) ? $_GET['m'] : 'recalc';
$tancat = in_array($any, anys_tancats(), true);
$err = ''; $msg = (string)($_SESSION['ua_msg'] ?? ''); unset($_SESSION['ua_msg']);

/** Filtre de la sèrie privada: sense el permís, mai la B. */
function ua_ws(string $col): string { return veu_serie() ? '' : " AND COALESCE($col, '') <> '" . SERIE_PRIVADA . "'"; }

/** Saldos que surten del diari: [sèrie + subcompta => ['s', 'c', 'd' => [1..12], 'h' => [1..12]]]. */
function ua_calcul(int $any): array {
    $r = [];
    foreach (q("SELECT UPPER(lin_ser) s, lin_cta c, COALESCE(MONTH(lin_fec), lin_gru, 1) mes, SUM(COALESCE(lin_deb, 0)) d, SUM(COALESCE(lin_hab, 0)) h
                FROM diario WHERE `any` = ? AND COALESCE(lin_ser, '') <> '' AND COALESCE(lin_cta, '') <> ''" . ua_ws('lin_ser') . '
                GROUP BY UPPER(lin_ser), lin_cta, mes', [$any]) as $x) {
        $mes = (int)$x['mes']; if ($mes < 1 || $mes > 12) $mes = 1;
        $k = (string)$x['s'] . (string)$x['c'];
        if (!isset($r[$k])) $r[$k] = ['s' => (string)$x['s'], 'c' => (string)$x['c'], 'd' => array_fill(1, 12, 0.0), 'h' => array_fill(1, 12, 0.0)];
        $r[$k]['d'][$mes] += (float)$x['d']; $r[$k]['h'][$mes] += (float)$x['h'];
    }
    return $r;
}
/** Expressió SQL de la suma dels 12 mesos (deb / hab) de SALDOS. */
function ua_suma(string $q): string { $p = []; for ($i = 1; $i <= 12; $i++) $p[] = "COALESCE(lin_{$q}{$i}, 0)"; return '(' . implode(' + ', $p) . ')'; }

/** Recalcular Saldos (UCrear.RecalSaldo). S'ha de cridar dins d'una transacció. */
function ua_recalcular(int $any): array {
    $esb = ex("DELETE FROM saldos WHERE `any` = ? AND (COALESCE(g_cod, '') = '' OR COALESCE(g_serie, '') = '')", [$any]);
    $zero = []; for ($i = 1; $i <= 12; $i++) { $zero[] = "lin_deb$i = 0"; $zero[] = "lin_hab$i = 0"; }
    ex('UPDATE saldos SET ' . implode(', ', $zero) . " WHERE `any` = ?" . ua_ws('g_serie'), [$any]);
    $cols = []; for ($i = 1; $i <= 12; $i++) $cols[] = "lin_deb$i"; for ($i = 1; $i <= 12; $i++) $cols[] = "lin_hab$i";
    $sql = 'INSERT INTO saldos (`any`, g_clave, g_cod, g_serie, ' . implode(', ', $cols) . ') VALUES (?, ?, ?, ?' . str_repeat(', ?', count($cols)) . ')'
         . ' ON DUPLICATE KEY UPDATE g_cod = VALUES(g_cod), g_serie = VALUES(g_serie), ' . implode(', ', array_map(fn($c) => "$c = VALUES($c)", $cols));
    $n = 0; $llargues = [];
    foreach (ua_calcul($any) as $k => $x) {
        if (mb_strlen($k) > 10) { $llargues[] = $k; continue; }                     // G_CLAVE és de 10 (sèrie + subcompta de 9)
        $v = []; for ($i = 1; $i <= 12; $i++) $v[] = round($x['d'][$i], 2); for ($i = 1; $i <= 12; $i++) $v[] = round($x['h'][$i], 2);
        ex($sql, array_merge([$any, $k, $x['c'], $x['s']], $v)); $n++;
    }
    $sd = ua_suma('deb'); $sh = ua_suma('hab');
    ex("UPDATE saldos SET lin_deb = $sd, lin_hab = $sh, lin_sal = $sd - $sh WHERE `any` = ?" . ua_ws('g_serie'), [$any]);
    return ['n' => $n, 'esb' => $esb, 'llargues' => $llargues];
}
/** Vista prèvia de Recalcular: què canviaria a SALDOS. */
function ua_prev_recalc(int $any): array {
    $calc = ua_calcul($any); $act = []; $buides = 0;
    foreach (q('SELECT * FROM saldos WHERE `any` = ?' . ua_ws('g_serie'), [$any]) as $x) {
        if (trim((string)$x['g_cod']) === '' || trim((string)$x['g_serie']) === '') { $buides++; continue; }
        $act[strtoupper((string)$x['g_serie']) . (string)$x['g_cod']] = $x;
    }
    $dif = [];
    foreach (array_unique(array_merge(array_keys($calc), array_keys($act))) as $k) {
        $c = $calc[$k] ?? null; $a = $act[$k] ?? null; $diferent = false; $td = 0.0; $th = 0.0;
        for ($i = 1; $i <= 12; $i++) {
            $cd = $c ? round($c['d'][$i], 2) : 0.0; $ch = $c ? round($c['h'][$i], 2) : 0.0; $td += $cd; $th += $ch;
            if (abs($cd - (float)($a["lin_deb$i"] ?? 0)) >= 0.005 || abs($ch - (float)($a["lin_hab$i"] ?? 0)) >= 0.005) $diferent = true;
        }
        if ($a && (abs($td - (float)$a['lin_deb']) >= 0.005 || abs($th - (float)$a['lin_hab']) >= 0.005 || abs(($td - $th) - (float)$a['lin_sal']) >= 0.005)) $diferent = true;
        if ($c && !$a && abs($td) < 0.005 && abs($th) < 0.005) $diferent = true;          // fila nova (encara que sigui a 0)
        if ($diferent) $dif[$k] = ['s' => $c['s'] ?? strtoupper((string)$a['g_serie']), 'c' => $c['c'] ?? (string)$a['g_cod'], 'ara' => $a ? (float)$a['lin_sal'] : null, 'nou' => $td - $th, 'nova' => !$a];
    }
    ksort($dif, SORT_STRING);
    $lin = (int)(q1('SELECT COUNT(*) n FROM diario WHERE `any` = ?' . ua_ws('lin_ser'), [$any])['n'] ?? 0);
    // (PostgreSQL: el HAVING no veu els àlies; es filtra per fora)
    $desq = q("SELECT * FROM (SELECT lin_clave k, MIN(lin_doc) doc, MIN(lin_fec) f, SUM(COALESCE(lin_deb, 0)) - SUM(COALESCE(lin_hab, 0)) dif FROM diario WHERE `any` = ?" . ua_ws('lin_ser')
              . ' GROUP BY lin_clave) z WHERE ABS(dif) >= 0.005 ORDER BY f, doc LIMIT 30', [$any]);
    return ['lin' => $lin, 'comptes' => count($calc), 'files' => count($act), 'buides' => $buides, 'dif' => $dif, 'desq' => $desq,
            'llargues' => array_values(array_filter(array_keys($calc), fn($k) => mb_strlen($k) > 10))];
}

/** Canviar subcompta / centre de cost (CanviaSub.pas, tipus 0): validació i quantes línies es tocarien. */
function ua_prev_sub(int $any, string $o, string $d, string $c1, string $c2): array {
    $r = ['err' => [], 'avis' => [], 'cta' => 0, 'par' => 0, 'apunts' => 0, 'cen' => 0, 'fer_sub' => false, 'fer_cen' => false, 'fitxes' => [], 'nom_o' => '', 'nom_d' => '', 'nom_c2' => ''];
    $ws = ua_ws('lin_ser');
    if ($o !== '' || $d !== '') {
        if ($o === '' || $d === '') $r['err'][] = t('Posa la subcompta que es canvia i la nova.');
        elseif ($o === $d) $r['err'][] = t('La subcompta nova és la mateixa que la vella.');
        elseif (mb_strlen($o) > 10 || mb_strlen($d) > 10) $r['err'][] = t('La subcompta té com a màxim 10 xifres.');
        else {
            $sd = q1('SELECT g_des FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $d]);
            if (!$sd) $r['err'][] = sprintf(t('La subcompta %s no existeix a l\'exercici %d: dona-la d\'alta primer.'), $d, $any);
            else $r['nom_d'] = (string)$sd['g_des'];
            $so = q1('SELECT g_des FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $o]);
            if ($so) $r['nom_o'] = (string)$so['g_des']; else $r['avis'][] = sprintf(t('La subcompta %s no és al pla de comptes de l\'exercici.'), $o);
            $r['cta'] = (int)(q1("SELECT COUNT(*) n FROM diario WHERE `any` = ? AND lin_cta = ?$ws", [$any, $o])['n'] ?? 0);
            $r['par'] = (int)(q1("SELECT COUNT(*) n FROM diario WHERE `any` = ? AND lin_par = ?$ws", [$any, $o])['n'] ?? 0);
            $r['apunts'] = (int)(q1("SELECT COUNT(DISTINCT lin_clave) n FROM diario WHERE `any` = ? AND (lin_cta = ? OR lin_par = ?)$ws", [$any, $o, $o])['n'] ?? 0);
            if (!$r['cta'] && !$r['par']) $r['avis'][] = sprintf(t('No hi ha cap línia amb la subcompta %s en aquest exercici.'), $o);
            // Ms(423) de FACWIN: per canviar la subcompta d'un proveïdor / client, també s'ha de modificar la seva fitxa
            try { foreach (q("SELECT cli_cod c, COALESCE(NULLIF(TRIM(cli_nom), ''), cli_raz) n FROM clients WHERE cli_con = ? ORDER BY cli_cod LIMIT 10", [$o]) as $x) $r['fitxes'][] = t('Client') . ' ' . $x['c'] . ' ' . $x['n']; } catch (Throwable $e) {}
            try { foreach (q("SELECT g_cod c, COALESCE(NULLIF(TRIM(g_nom), ''), g_des) n FROM proveed WHERE cli_con = ? ORDER BY g_cod LIMIT 10", [$o]) as $x) $r['fitxes'][] = t('Proveïdor') . ' ' . $x['c'] . ' ' . $x['n']; } catch (Throwable $e) {}
            $r['fer_sub'] = !$r['err'];
        }
    }
    if ($c1 !== '' || $c2 !== '') {
        if ($c2 === '') $r['err'][] = t('Posa el centre de cost nou.');
        elseif (!ctype_digit($c2) || !($cc = q1('SELECT g_des FROM gcentro WHERE g_cod = ?', [(int)$c2]))) $r['err'][] = sprintf(t('El centre de cost %s no existeix.'), $c2);
        elseif ($c1 !== '' && !ctype_digit($c1)) $r['err'][] = t('El centre de cost és un número.');
        elseif ($c1 !== '' && (int)$c1 === (int)$c2) $r['err'][] = t('El centre de cost nou és el mateix que el vell.');
        else {
            $r['nom_c2'] = (string)$cc['g_des'];
            $r['cen'] = $c1 === '' ? (int)(q1("SELECT COUNT(*) n FROM diario WHERE `any` = ? AND COALESCE(lin_cen, 0) = 0$ws", [$any])['n'] ?? 0)
                                   : (int)(q1("SELECT COUNT(*) n FROM diario WHERE `any` = ? AND lin_cen = ?$ws", [$any, (int)$c1])['n'] ?? 0);
            if (!$r['cen']) $r['avis'][] = t('No hi ha cap línia amb aquest centre de cost.');
            $r['fer_cen'] = true;
        }
    }
    if (!$r['err'] && !$r['fer_sub'] && !$r['fer_cen']) $r['err'][] = t('Posa la subcompta o el centre de cost que vols canviar.');
    if ($r['err']) { $r['fer_sub'] = false; $r['fer_cen'] = false; }
    $r['sig'] = sha1(json_encode([$any, $o, $d, $c1, $c2, $r['cta'], $r['par'], $r['cen'], veu_serie()]));
    return $r;
}

/** Ordenar (util2Click): nou número de cada apunt, per sèrie, data i número d'ara. */
function ua_pla_ordenar(int $any): array {
    $per = []; $map = []; $num = [];
    foreach (q("SELECT UPPER(lin_ser) s, lin_clave k, MIN(lin_fec) f, MIN(lin_doc) dmin, MAX(lin_doc) dmax, COUNT(*) n FROM diario
                WHERE `any` = ? AND COALESCE(lin_ser, '') <> ''" . ua_ws('lin_ser') . ' GROUP BY UPPER(lin_ser), lin_clave ORDER BY s, f, dmin, k', [$any]) as $x) {
        $s = (string)$x['s']; $num[$s] = ($num[$s] ?? 0) + 1; $nn = $num[$s]; $nk = $s . $nn;
        if (!isset($per[$s])) $per[$s] = ['n' => 0, 'lin' => 0, 'canvis' => 0, 'max' => 0];
        $per[$s]['n']++; $per[$s]['lin'] += (int)$x['n']; $per[$s]['max'] = max($per[$s]['max'], (int)$x['dmax']);
        if ((string)$x['k'] !== $nk || (int)$x['dmin'] !== $nn || (int)$x['dmax'] !== $nn) {
            $per[$s]['canvis']++;
            $map[] = ['s' => $s, 'k' => (string)$x['k'], 'nk' => $nk, 'num' => $nn, 'f' => $x['f'], 'ant' => (int)$x['dmin']];
        }
    }
    ksort($per, SORT_STRING);
    // apunts amb línies de sèries diferents, o claus provisionals d'un ordenar anterior: no es pot renumerar sense mirar-ho abans
    $mixtes = (int)(q1("SELECT COUNT(*) n FROM (SELECT lin_clave FROM diario WHERE `any` = ? GROUP BY lin_clave HAVING COUNT(DISTINCT UPPER(COALESCE(lin_ser, ''))) > 1) t", [$any])['n'] ?? 0);
    $prov = (int)(q1("SELECT COUNT(*) n FROM diario WHERE `any` = ? AND lin_clave LIKE '#%'", [$any])['n'] ?? 0);
    $sense = (int)(q1("SELECT COUNT(DISTINCT lin_clave) n FROM diario WHERE `any` = ? AND COALESCE(lin_ser, '') = ''", [$any])['n'] ?? 0);
    // claus que no es renumeren (sense sèrie, o la B sense el permís) i que coincidirien amb un número nou: no es pot fer
    $nous = []; foreach ($num as $s => $mx) for ($i = 1; $i <= $mx; $i++) $nous[strtoupper($s . $i)] = true;
    $mogudes = []; foreach (q("SELECT DISTINCT UPPER(lin_clave) k FROM diario WHERE `any` = ? AND COALESCE(lin_ser, '') <> ''" . ua_ws('lin_ser'), [$any]) as $x) $mogudes[(string)$x['k']] = true;
    $xoc = 0; foreach (q('SELECT DISTINCT UPPER(lin_clave) k FROM diario WHERE `any` = ?', [$any]) as $x) if (!isset($mogudes[(string)$x['k']]) && isset($nous[(string)$x['k']])) $xoc++;
    return ['per' => $per, 'map' => $map, 'mixtes' => $mixtes, 'prov' => $prov + $xoc, 'sense' => $sense, 'sig' => sha1(json_encode([$any, $map, veu_serie()]))];
}

/** Casella de confirmació + contrasenya del treballador o la llave mestra (Canviar subcompta i Ordenar). */
function ua_autoritzat(): void {
    if (empty($_POST['entenc'])) throw new RuntimeException(t('Marca la casella de confirmació: no s\'ha fet cap canvi.'));
    $cl = trim((string)($_POST['clau'] ?? '')); $mestra = es_maestra($cl);
    if (!$mestra && freno_bloqueado('utilapunts')) throw new RuntimeException(t('Massa intents. Espera 15 minuts o escriu la llave mestra.'));
    $ok = $cl !== '' && ($mestra || (!empty($_SESSION['treb']) && treballador_ok((string)$_SESSION['treb'], $cl)));
    if (!$ok) { freno_fallo('utilapunts'); usleep(600000); throw new RuntimeException(t('Contrasenya incorrecta: no s\'ha fet cap canvi.')); }
    freno_ok('utilapunts');
}
$NETA = fn($v) => preg_replace('/\s+/', '', (string)$v);

// ================= Accions (POST) =================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $acc = (string)($_POST['accio'] ?? ''); if (isset($MODES[$acc])) $m = $acc;
    $pdo = db();
    try {
        if ($tancat) throw new RuntimeException(sprintf(t('L\'exercici %d està tancat: no es pot fer.'), $any));
        if ($acc === 'recalc') {
            $pdo->beginTransaction();
            $r = ua_recalcular($any);
            $pdo->commit();
            registre('utilapunts_recalcular', sprintf('exercici %d: %d subcomptes, %d files buides esborrades', $any, $r['n'], $r['esb']) . ($r['llargues'] ? '; no cabien: ' . implode(' ', $r['llargues']) : ''));
            $_SESSION['ua_msg'] = t('Procés Finalitzat') . ': ' . sprintf(t('saldos recalculats de %d subcomptes.'), $r['n']) . ($r['llargues'] ? ' ' . t('No s\'han pogut desar') . ': ' . implode(', ', $r['llargues']) . '.' : '');
            header('Location: utilapunts.php?m=recalc'); exit;
        }
        if ($acc === 'sub') {
            $o = $NETA($_POST['o'] ?? ''); $d = $NETA($_POST['d'] ?? ''); $c1 = trim((string)($_POST['c1'] ?? '')); $c2 = trim((string)($_POST['c2'] ?? ''));
            $_GET = array_merge($_GET, ['o' => $o, 'd' => $d, 'c1' => $c1, 'c2' => $c2, 'veure' => 1]);   // si falla, torna a sortir la vista prèvia
            ua_autoritzat();
            $pdo->beginTransaction();
            q1('SELECT COUNT(*) n FROM diario WHERE `any` = ? FOR UPDATE', [$any]);                       // ningú no toca el diari mentrestant
            $pr = ua_prev_sub($any, $o, $d, $c1, $c2);
            if ($pr['err']) throw new RuntimeException(implode(' ', $pr['err']));
            if (!hash_equals($pr['sig'], (string)($_POST['sig'] ?? ''))) throw new RuntimeException(t('Els apunts han canviat des de la vista prèvia: torna-la a mirar abans de confirmar.'));
            $ws = ua_ws('lin_ser'); $det = []; $nCta = $nPar = $nCen = 0; $rs = null;
            if ($pr['fer_cen']) {
                $nCen = $c1 === '' ? ex("UPDATE diario SET lin_cen = ? WHERE `any` = ? AND COALESCE(lin_cen, 0) = 0$ws", [(int)$c2, $any])
                                   : ex("UPDATE diario SET lin_cen = ? WHERE `any` = ? AND lin_cen = ?$ws", [(int)$c2, $any, (int)$c1]);
                $det[] = sprintf('centre %s -> %s: %d lín.', $c1 === '' ? '(cap)' : $c1, $c2, $nCen);
            }
            if ($pr['fer_sub']) {
                $nCta = ex("UPDATE diario SET lin_cta = ? WHERE `any` = ? AND lin_cta = ?$ws", [$d, $any, $o]);
                $nPar = ex("UPDATE diario SET lin_par = ? WHERE `any` = ? AND lin_par = ?$ws", [$d, $any, $o]);
                $rs = ua_recalcular($any);                                                                  // com FACWIN: RecalSaldo
                $det[] = sprintf('subcompta %s -> %s: %d lín. subcompta, %d lín. contrapartida', $o, $d, $nCta, $nPar);
            }
            $pdo->commit();
            registre('utilapunts_canvi_subcompta', sprintf('exercici %d: ', $any) . implode('; ', $det) . (veu_serie() ? '' : ' (sense la sèrie B)'));
            $_SESSION['ua_msg'] = t('Procés Finalitzat') . ': '
                . ($pr['fer_sub'] ? sprintf(t('subcompta %s canviada per la %s a %d línies i a %d contrapartides; saldos recalculats.'), $o, $d, $nCta, $nPar) . ' ' : '')
                . ($pr['fer_cen'] ? sprintf(t('centre de cost canviat a %d línies.'), $nCen) : '');
            header('Location: utilapunts.php?m=sub'); exit;
        }
        if ($acc === 'ordenar') {
            ua_autoritzat();
            $pdo->beginTransaction();
            q1('SELECT COUNT(*) n FROM diario WHERE `any` = ? FOR UPDATE', [$any]);
            $pla = ua_pla_ordenar($any);
            if ($pla['mixtes'] || $pla['prov']) throw new RuntimeException(t('Hi ha apunts amb línies de sèries diferents o claus estranyes: no es pot ordenar.'));
            if (!hash_equals($pla['sig'], (string)($_POST['sig'] ?? ''))) throw new RuntimeException(t('Els apunts han canviat des de la vista prèvia: torna-la a mirar abans de confirmar.'));
            if (!$pla['map']) throw new RuntimeException(t('Els apunts ja estan ordenats: no hi ha res a canviar.'));
            // dues passades (clau provisional "#..."), perquè cap clau nova no xoqui amb una de vella encara per moure
            foreach ($pla['map'] as $x) ex('UPDATE diario SET lin_clave = ?, lin_doc = ? WHERE `any` = ? AND lin_clave = ? AND lin_ser = ?', ['#' . $x['nk'], $x['num'], $any, $x['k'], $x['s']]);
            ex("UPDATE diario SET lin_clave = SUBSTRING(lin_clave, 2) WHERE `any` = ? AND lin_clave LIKE '#%'", [$any]);
            // com FACWIN: l'últim número de cada sèrie a la fitxa de l'empresa (G_APUA, i G_APUB si hi ha apunts B)
            $emp = ficha_empresa(); $set = []; $p = [];
            if (isset($pla['per']['A'])) { $set[] = 'g_apua = ?'; $p[] = $pla['per']['A']['n']; }
            if (veu_serie() && isset($pla['per'][SERIE_PRIVADA])) { $set[] = 'g_apub = ?'; $p[] = $pla['per'][SERIE_PRIVADA]['n']; }
            if ($emp && $set) ex('UPDATE empresa SET ' . implode(', ', $set) . ' WHERE id = ?', array_merge($p, [$emp['id']]));
            $pdo->commit();
            $det = []; foreach ($pla['per'] as $s => $x) $det[] = sprintf('%s: %d apunts, %d renumerats', $s, $x['n'], $x['canvis']);
            registre('utilapunts_ordenar', sprintf('exercici %d: ', $any) . implode('; ', $det));
            $_SESSION['ua_msg'] = t('Procés Finalitzat') . ': ' . sprintf(t('%d apunts renumerats.'), count($pla['map']));
            header('Location: utilapunts.php?m=ordenar'); exit;
        }
        throw new RuntimeException(t('Acció desconeguda.'));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('erpweb utilapunts: ' . $e->getMessage());
        $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage();
    }
}

// ================= Pantalla =================
$E = fn($x) => number_format((float)$x, 2, ',', '.');
$D = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
$noms = [];
try { foreach (q('SELECT g_cod, g_des FROM subcta WHERE `any` = ?', [$any]) as $x) $noms[(string)$x['g_cod']] = (string)$x['g_des']; } catch (Throwable $e) {}
head("Utilitats d'Apunts");
$avis = ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : '');
finestra("Utilitats d'Apunts", 'eines', [['apunt', "Entrada d'Apunts", 'href:apunts.php'], '|', ['sortir', 'Sortir', 'href:inici.php']], $avis);
?>
<style>
.ua{display:flex;flex-direction:column;gap:10px;max-width:1100px}
.ua .expl{background:#f7f9fc;border:1px solid #d5deea;border-radius:6px;padding:8px 12px;font-size:14px;line-height:1.45}
.ua .expl p{margin:4px 0}.ua .alerta{background:#fde8e6;border:1px solid #e9a39c;color:#8c1d15;border-radius:6px;padding:8px 12px;font-weight:700}
.ua .groc{background:#fff6e0;border:1px solid #e6c46a;color:#6b4d00;border-radius:6px;padding:8px 12px}
.ua table{border-collapse:collapse;background:#fff;width:100%}.ua th{background:#1d3f73;color:#fff;text-align:left;padding:4px 6px;font-size:13px}
.ua td{padding:4px 6px;border-bottom:1px solid #e3e8f0;font-size:14px}.ua td.n,.ua th.n{text-align:right}
.ua .xifres{display:flex;gap:10px;flex-wrap:wrap}.ua .xifres div{background:#fff;border:1px solid #d5deea;border-radius:6px;padding:6px 12px;min-width:130px}
.ua .xifres b{display:block;font-size:20px;color:#1d3f73}.ua .xifres span{font-size:12px;color:#666}
.ua form.conf{background:#fff;border:2px solid #1d3f73;border-radius:6px;padding:10px;display:flex;flex-direction:column;gap:8px}
.ua .fila{display:flex;gap:12px;flex-wrap:wrap;align-items:end}.ua label.c{display:flex;flex-direction:column;font-size:12px;color:#555;gap:2px}
.ua input,.ua select{font-size:15px;padding:4px 6px}.ua button{font-size:15px;padding:6px 14px}.ua .mut{color:#777;font-size:13px}
.ua .vermell{color:#b3261e}.ua .scroll{max-height:420px;overflow:auto}
</style>
<div class="ua">
<nav class="gfmodes"><?php foreach ($MODES as $mk => $mt) echo '<a href="utilapunts.php?m=' . $mk . '"' . ($mk === $m ? ' class="on"' : '') . '>' . h(t($mt)) . '</a>'; ?></nav>
<div class="mut"><?= h(t('Exercici')) ?> <b><?= $any ?></b> · <?= h(veu_serie() ? t('Totes les sèries (A i B)') : t('Sense la sèrie privada B')) ?> · <?= h(t('Els altres exercicis no es toquen.')) ?></div>
<?php if ($tancat): ?><div class="alerta"><?= h(sprintf(t('L\'exercici %d està tancat (té apunts de tancament): aquestes utilitats no s\'hi poden fer.'), $any)) ?></div><?php endif; ?>
<?php
// ---------------------------------------------------------------- RECALCULAR ----------------------------------------------------------------
if ($m === 'recalc'):
    $pr = null; try { $pr = ua_prev_recalc($any); } catch (Throwable $e) { error_log('erpweb utilapunts: ' . $e->getMessage()); echo '<div class="alerta">' . h(motivo_bd($e)) . '</div>'; }
?>
<div class="expl">
  <p><b><?= h(t('Recalcular Saldos')) ?></b> (FACWIN: <?= h(t('Comptabilitat > Utilitats > Recalcular')) ?>)</p>
  <p><?= h(t('Torna a fer la taula de saldos (acumulats de cada subcompta per sèrie i per mes) sumant totes les línies del diari de l\'exercici. Esborra les files de saldos sense subcompta o sense sèrie; els pressupostos mensuals es conserven.')) ?></p>
  <p class="mut"><?= h(t('Els apunts no es toquen. Els llistats de la web (Major, Sumes i Saldos, Balanços) ja es calculen directament del diari: aquesta utilitat deixa bé la taula de saldos per si algú la fa servir.')) ?></p>
</div>
<?php if ($pr): ?>
<div class="xifres">
  <div><b><?= number_format($pr['lin'], 0, ',', '.') ?></b><span><?= h(t('línies al diari')) ?></span></div>
  <div><b><?= number_format($pr['comptes'], 0, ',', '.') ?></b><span><?= h(t('subcomptes amb moviments')) ?></span></div>
  <div><b><?= number_format($pr['files'], 0, ',', '.') ?></b><span><?= h(t('files a saldos ara')) ?></span></div>
  <div><b class="<?= $pr['dif'] ? 'vermell' : '' ?>"><?= number_format(count($pr['dif']), 0, ',', '.') ?></b><span><?= h(t('subcomptes que canviaran')) ?></span></div>
  <div><b><?= (int)$pr['buides'] ?></b><span><?= h(t('files buides a esborrar')) ?></span></div>
</div>
<?php if ($pr['llargues']): ?><div class="groc"><?= h(t('Aquestes subcomptes són massa llargues per a la taula de saldos i no s\'hi desaran')) ?>: <?= h(implode(', ', $pr['llargues'])) ?></div><?php endif; ?>
<?php if ($pr['desq']): ?>
<div class="groc"><b><?= h(t('Apunts que no quadren')) ?></b> (<?= h(t('deure i haver diferents; el recàlcul no els arregla')) ?>):
  <?php foreach ($pr['desq'] as $x) { $s = substr((string)$x['k'], 0, 1); echo ' <a href="apunts.php?s=' . h(rawurlencode($s)) . '&amp;n=' . (int)$x['doc'] . '">' . h((string)$x['k']) . '</a> (' . h($E($x['dif'])) . ')'; } ?></div>
<?php endif; ?>
<?php if ($pr['dif']): ?>
<div class="scroll"><table><thead><tr><th><?= h(t('Sèrie')) ?></th><th><?= h(t('Subcompta')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Saldo desat')) ?></th><th class="n"><?= h(t('Saldo recalculat')) ?></th></tr></thead><tbody>
<?php $i = 0; foreach ($pr['dif'] as $x) { if (++$i > 200) { echo '<tr><td colspan="5" class="mut">' . h(sprintf(t('... i %d més.'), count($pr['dif']) - 200)) . '</td></tr>'; break; }
    echo '<tr><td>' . h($x['s']) . '</td><td>' . h($x['c']) . '</td><td>' . h($noms[$x['c']] ?? '') . '</td><td class="n">' . ($x['nova'] ? '<span class="mut">' . h(t('(no hi és)')) . '</span>' : h($E($x['ara']))) . '</td><td class="n"><b>' . h($E($x['nou'])) . '</b></td></tr>'; } ?>
</tbody></table></div>
<?php else: ?><p class="mut">✔ <?= h(t('La taula de saldos ja coincideix amb el diari.')) ?></p><?php endif; ?>
<form method="post" action="utilapunts.php?m=recalc" class="conf" data-confirm="<?= h(t('Recalcular Saldos') . ' ' . $any . '?') ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="recalc">
  <div class="fila"><button type="submit"<?= $tancat ? ' disabled' : '' ?>>↻ <?= h(t('Recalcular Saldos')) ?></button><span class="mut"><?= h(t('Es fa tot d\'una vegada: si falla alguna cosa, no es desa res.')) ?></span></div>
</form>
<?php endif; ?>
<?php
// ---------------------------------------------------------------- CANVIAR SUBCOMPTA ----------------------------------------------------------------
elseif ($m === 'sub'):
    $o = $NETA($_GET['o'] ?? ''); $d = $NETA($_GET['d'] ?? ''); $c1 = trim((string)($_GET['c1'] ?? '')); $c2 = trim((string)($_GET['c2'] ?? ''));
    $centres = []; try { $centres = q('SELECT g_cod, g_des FROM gcentro ORDER BY g_cod'); } catch (Throwable $e) {}
    $pr = null;
    if (!empty($_GET['veure'])) { try { $pr = ua_prev_sub($any, $o, $d, $c1, $c2); } catch (Throwable $e) { error_log('erpweb utilapunts: ' . $e->getMessage()); echo '<div class="alerta">' . h(motivo_bd($e)) . '</div>'; } }
    $selC = function (string $nom, string $v, string $buit) use ($centres): string {
        $o = '<select name="' . h($nom) . '"><option value="">' . h($buit) . '</option>';
        foreach ($centres as $c) $o .= '<option value="' . (int)$c['g_cod'] . '"' . ($v !== '' && (int)$v === (int)$c['g_cod'] ? ' selected' : '') . '>' . (int)$c['g_cod'] . ' ' . h((string)$c['g_des']) . '</option>';
        return $o . '</select>';
    };
?>
<div class="expl">
  <p><b><?= h(t('Canviar Subcompta/Centre de Cost als Apunts')) ?></b> (FACWIN: <?= h(t('Comptabilitat > Utilitats > Canviar subcompta')) ?>)</p>
  <p><?= h(t('Totes les línies del diari d\'aquest exercici que porten la subcompta vella, com a subcompta o com a contrapartida, passen a portar la nova. La subcompta nova ha d\'existir. Després es recalculen els saldos. La subcompta vella no s\'esborra.')) ?></p>
  <p><?= h(t('Centre de cost: les línies del centre vell passen al nou. Si no es posa el centre vell, el nou es posa a totes les línies que no en tenen.')) ?></p>
  <p class="vermell"><?= h(t('Per canviar la subcompta de Prov./Client, també s´ha de modificar la seva fitxa')) ?>.</p>
</div>
<form method="get" action="utilapunts.php" autocomplete="off">
  <input type="hidden" name="m" value="sub"><input type="hidden" name="veure" value="1">
  <fieldset class="caixeta fila"><legend><?= h(t('Subcompta')) ?></legend>
    <label class="c"><span><?= h(t('Canviar la subcompta')) ?></span><input name="o" value="<?= h($o) ?>" maxlength="10" style="width:12ch" data-cerca="subctes" data-cerca-titol="<?= h(t('Cercar subcompta')) ?> (F2)" autofocus></label>
    <label class="c"><span><?= h(t('per la subcompta')) ?></span><input name="d" value="<?= h($d) ?>" maxlength="10" style="width:12ch" data-cerca="subctes" data-cerca-titol="<?= h(t('Cercar subcompta')) ?> (F2)"></label>
  </fieldset>
  <fieldset class="caixeta fila"><legend><?= h(t('Centre Cost')) ?></legend>
    <label class="c"><span><?= h(t('Canviar el centre')) ?></span><?= $selC('c1', $c1, t('(línies sense centre)')) ?></label>
    <label class="c"><span><?= h(t('pel centre')) ?></span><?= $selC('c2', $c2, t('(no canviar)')) ?></label>
  </fieldset>
  <div class="fila"><button type="submit">🔍 <?= h(t('Veure què canviarà')) ?></button><span class="mut"><?= h(t('Encara no es canvia res.')) ?></span></div>
</form>
<?php if ($pr): ?>
  <?php if ($pr['err']): ?><div class="alerta"><?= h(implode(' ', $pr['err'])) ?></div>
  <?php else: ?>
  <?php foreach ($pr['avis'] as $a) echo '<div class="groc">' . h($a) . '</div>'; ?>
  <?php if ($pr['fitxes']): ?><div class="groc"><b><?= h(sprintf(t('Fitxes que porten la subcompta %s (no es canvien soles):'), $o)) ?></b> <?= h(implode(' · ', $pr['fitxes'])) ?></div><?php endif; ?>
  <div class="xifres">
    <?php if ($pr['fer_sub']): ?>
    <div><b><?= h($o) ?> → <?= h($d) ?></b><span><?= h($pr['nom_o']) ?> → <?= h($pr['nom_d']) ?></span></div>
    <div><b><?= (int)$pr['cta'] ?></b><span><?= h(t('línies amb la subcompta')) ?></span></div>
    <div><b><?= (int)$pr['par'] ?></b><span><?= h(t('línies amb la contrapartida')) ?></span></div>
    <div><b><?= (int)$pr['apunts'] ?></b><span><?= h(t('apunts afectats')) ?></span></div>
    <?php endif; ?>
    <?php if ($pr['fer_cen']): ?>
    <div><b><?= h($c1 === '' ? t('(cap)') : $c1) ?> → <?= h($c2) ?></b><span><?= h(t('Centre Cost')) ?> · <?= h($pr['nom_c2']) ?></span></div>
    <div><b><?= (int)$pr['cen'] ?></b><span><?= h(t('línies amb el centre de cost')) ?></span></div>
    <?php endif; ?>
  </div>
  <?php if ($pr['cta'] + $pr['par'] + $pr['cen'] > 0): ?>
  <form method="post" action="utilapunts.php?m=sub" class="conf" autocomplete="off" data-confirm="<?= h(t('Canviar Subcompta/Centre de Cost als Apunts') . '. ' . t('Està segur?')) ?>">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="sub"><input type="hidden" name="sig" value="<?= h($pr['sig']) ?>">
    <input type="hidden" name="o" value="<?= h($o) ?>"><input type="hidden" name="d" value="<?= h($d) ?>"><input type="hidden" name="c1" value="<?= h($c1) ?>"><input type="hidden" name="c2" value="<?= h($c2) ?>">
    <div class="alerta"><?= h(t('IMPORTANT, abans de continuar fes COPIA de SEGURETAT')) ?>. <?= h(t('Aquest canvi no es pot desfer des d\'aquí.')) ?></div>
    <label><input type="checkbox" name="entenc" value="1" required> <?= h(t('Entenc què es canviarà i ho vull fer.')) ?></label>
    <div class="fila">
      <label class="c"><span><?= h(t('Contrasenya (la teva clau o la llave mestra)')) ?></span><input type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="clau" required style="width:18ch"></label>
      <button type="submit"<?= $tancat ? ' disabled' : '' ?>>✔ <?= h(t('Canviar')) ?></button>
    </div>
  </form>
  <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>
<?php
// ---------------------------------------------------------------- ORDENAR ----------------------------------------------------------------
else:
    $pla = null; try { $pla = ua_pla_ordenar($any); } catch (Throwable $e) { error_log('erpweb utilapunts: ' . $e->getMessage()); echo '<div class="alerta">' . h(motivo_bd($e)) . '</div>'; }
?>
<div class="expl">
  <p><b><?= h(t('Ordenar Apunts')) ?></b> (FACWIN: <?= h(t('Comptabilitat > Utilitats > Ordenar')) ?>) — <?= h(t('ORDENA ELS APUNTS PER DATA I ELS RENUMERA')) ?></p>
  <p><?= h(t('Els apunts de cada sèrie es posen per ordre de data (i, el mateix dia, pel número que tenen ara) i es tornen a numerar començant per l\'1. Les línies de cada apunt no es toquen, només el número. A la fitxa de l\'empresa es deixa l\'últim número.')) ?></p>
  <p class="mut"><?= h(t('Els enllaços amb factures, cobraments i pagaments van pel registre del document, no pel número d\'apunt, i no es perden. Però els números d\'apunt apuntats en papers o llistats ja impresos deixaran de coincidir.')) ?></p>
</div>
<?php if ($pla): ?>
<div class="alerta"><?= h(t('IMPORTANT, abans de continuar fes COPIA de SEGURETAT')) ?></div>
<?php if ($pla['mixtes'] || $pla['prov']): ?><div class="alerta"><?= h(sprintf(t('Hi ha %d apunts amb línies de sèries diferents i %d claus que no es poden moure (provisionals amb # o que xocarien amb un número nou): s\'han de mirar abans d\'ordenar.'), $pla['mixtes'], $pla['prov'])) ?></div><?php endif; ?>
<?php if ($pla['sense']): ?><div class="groc"><?= h(sprintf(t('%d apunts no tenen sèrie: no es renumeren.'), $pla['sense'])) ?></div><?php endif; ?>
<table><thead><tr><th><?= h(t('Sèrie')) ?></th><th class="n"><?= h(t('Apunts')) ?></th><th class="n"><?= h(t('Línies')) ?></th><th class="n"><?= h(t('Canvien de número')) ?></th><th class="n"><?= h(t('Número més alt ara')) ?></th><th class="n"><?= h(t('Número més alt després')) ?></th></tr></thead><tbody>
<?php foreach ($pla['per'] as $s => $x) echo '<tr><td><b>' . h($s) . '</b></td><td class="n">' . $x['n'] . '</td><td class="n">' . $x['lin'] . '</td><td class="n"><b' . ($x['canvis'] ? ' class="vermell"' : '') . '>' . $x['canvis'] . '</b></td><td class="n">' . $x['max'] . '</td><td class="n">' . $x['n'] . '</td></tr>';
      if (!$pla['per']) echo '<tr><td colspan="6" class="mut">' . h(t('No hi ha apunts en aquest exercici.')) . '</td></tr>'; ?>
</tbody></table>
<?php if ($pla['map']): ?>
<div class="scroll"><table><thead><tr><th><?= h(t('Sèrie')) ?></th><th><?= h(t('Data')) ?></th><th class="n"><?= h(t('Apunt ara')) ?></th><th class="n"><?= h(t('Apunt nou')) ?></th></tr></thead><tbody>
<?php foreach (array_slice($pla['map'], 0, 300) as $x) echo '<tr><td>' . h($x['s']) . '</td><td>' . h($D($x['f'])) . '</td><td class="n">' . h($x['k'] === $x['s'] . $x['ant'] ? (string)$x['ant'] : $x['k']) . '</td><td class="n"><b>' . (int)$x['num'] . '</b></td></tr>';
      if (count($pla['map']) > 300) echo '<tr><td colspan="4" class="mut">' . h(sprintf(t('... i %d més.'), count($pla['map']) - 300)) . '</td></tr>'; ?>
</tbody></table></div>
<?php if (!$pla['mixtes'] && !$pla['prov']): ?>
<form method="post" action="utilapunts.php?m=ordenar" class="conf" autocomplete="off" data-confirm="<?= h(t('Ordenar Apunts') . ' ' . $any . '. ' . t('Està segur?')) ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="ordenar"><input type="hidden" name="sig" value="<?= h($pla['sig']) ?>">
  <label><input type="checkbox" name="entenc" value="1" required> <?= h(sprintf(t('Entenc que es renumeraran %d apunts i ho vull fer.'), count($pla['map']))) ?></label>
  <div class="fila">
    <label class="c"><span><?= h(t('Contrasenya (la teva clau o la llave mestra)')) ?></span><input type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="clau" required style="width:18ch"></label>
    <button type="submit"<?= $tancat ? ' disabled' : '' ?>>⇅ <?= h(t('Ordenar Apunts')) ?></button>
  </div>
</form>
<?php endif; ?>
<?php else: ?><p class="mut">✔ <?= h(t('Els apunts ja estan ordenats i numerats correlativament: no hi ha res a canviar.')) ?></p><?php endif; ?>
<?php endif; ?>
<?php endif; ?>
</div>
<script>
document.querySelectorAll('.ua form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (ev) { if (!confirm(f.dataset.confirm)) { ev.preventDefault(); return; } f.querySelectorAll('button[type=submit]').forEach(function (b) { setTimeout(function () { b.disabled = true; }, 0); }); });
});
</script>
<?php finestra_fi(); foot();
