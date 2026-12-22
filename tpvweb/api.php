<?php
require __DIR__ . '/inc/app.php'; require_login(true); require_once __DIR__ . '/inc/magatzem.php'; require_once __DIR__ . '/inc/ofertes.php'; require_once dirname(__DIR__) . '/erpweb/inc/enc_hores.php';   /* 4.25 */   // 3.13: ofertes (preu i quantitat màxima)
$a = $_GET['a'] ?? '';
require_once __DIR__ . '/inc/tanca_nit.php'; $nitFora = tpv_tanca_nit();   // 5.124–5.125: passada l'hora límit de la nit, fora qui no s'ha despedit (amb incidència)
// 5.125: el letrero ESTOY / NO ESTOY de mitjanit (caja.php, mNit). preg = s'ha d'ensenyar; fora = qui s'acaba de tancar (la caixa surt)
if ($a === 'nit_estat') {
    try {
        $ls = nit_dins(); $f = $ls ? nit_fins() : 0;
        json_out(['preg' => $ls && time() >= $f - NIT_LETRERO ? 1 : 0, 'fins' => $f ? date('H:i', $f) : '', 'seg' => $f ? max(0, $f - time()) : 0,
                  'noms' => array_map(fn($t) => trim((string)$t['g_des']), $ls), 'fora' => $nitFora, 'queden' => nit_queden()]);
    } catch (Throwable $e) { error_log('tpvweb nit_estat: ' . $e->getMessage()); json_out(['preg' => 0, 'fora' => $nitFora]); }
}
if (($a === 'nit_estoy' || $a === 'nit_noestoy') && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if ($a === 'nit_noestoy') json_out(['ok' => 1, 'fora' => array_merge($nitFora, tpv_tanca_nit(true)), 'queden' => nit_queden()]);
        $ls = nit_dins(); if (!$ls) json_out(['ok' => 1, 'fins' => '']);
        $f = nit_seguir(implode(', ', array_map(fn($t) => trim((string)$t['g_des']), $ls)));
        json_out(['ok' => 1, 'fins' => date('H:i', $f), 'torna' => date('H:i', $f - NIT_LETRERO)]);
    } catch (Throwable $e) { error_log('tpvweb ' . $a . ': ' . $e->getMessage()); json_out(['error' => 'No se ha podido guardar: ' . err_msg($e)], 500); }
}

/** Gestió → CAIXER/A → «PROVES: sense codi de treballador»: es fitxa sense demanar el codi. */
function sin_codigos(): bool { if (web_real()) return false; require_once __DIR__ . '/inc/ajustes.php'; return !empty(ajustes()['sin_codigos']); }   // web real: sempre amb codi
function lista_cajeros(): array {
    // botiga directa: primer els caixers/es de la fitxa Botiga de l'Oficina (t13ten) i després totes les dependentes
    $of = caixers_oficina();
    $r = q('SELECT g_cod c, g_des n, g_act a, g_fec f, g_hore h, (CASE WHEN g_cla IS NULL OR LENGTH(TRIM(g_cla)) = 0 THEN 0 ELSE 1 END) k FROM t13tra WHERE (g_caj = 1' . ($of ? ' OR g_cod IN (' . implode(',', array_map('intval', $of)) . ')' : '') . ') AND g_baja IS NULL ORDER BY '   // les de la fitxa de la botiga, encara que no tinguin «caixer» marcat
         . ($of ? '(g_cod IN (' . implode(',', array_map('intval', $of)) . ')) DESC, ' : '') . 'g_des');
    $sense = sin_codigos();
    // b = 1: és de la botiga (fitxa Botigues de l'Oficina, Caixer/a) → surt a la llista; les altres només amb «Todas» (21/11/2026)
    $deBot = $of ? array_flip(array_map('intval', $of)) : null;
    foreach ($r as &$x) { $x['b'] = $deBot === null || isset($deBot[(int)$x['c']]) ? 1 : 0; $x['c'] = (int)$x['c']; $x['k'] = $sense ? 0 : (int)$x['k']; $x['a'] = !empty($x['a']) ? 1 : 0; $x['h'] = $x['a'] ? substr((string)$x['h'], 0, 5) : ''; $x['f'] = $x['a'] ? (string)$x['f'] : ''; }
    return $r;
}


/** Tarifes del botó TARIFA de la caixa. Botiga directa amb tarifes a la fitxa Botiga de l'Oficina (t49tar): només aquestes, en el seu ordre,
 *  amb Demanar Client (cli), Demanar Trab. (tra) i No ensenyar al visor (vis). Si no, totes les de T11ARTN. */
function tarifes_caixa(): array {
    $noms = []; foreach (q('SELECT g_cod c, g_des d FROM t11artn ORDER BY g_cod') as $t) $noms[(int)$t['c']] = (string)$t['d'];
    $of = tarifes_oficina();
    if (!$of) {   // 5.50: sense tarifes a la fitxa Botiga, els «Demanar» de la T11ARTN de la mateixa botiga
        $dem = []; try { foreach (q('SELECT g_cod c, g_cli cli, g_tra tra, g_vis vis FROM t11artn') as $t) $dem[(int)$t['c']] = $t; } catch (Throwable $e) { error_log('tpvweb tarifes_caixa: ' . $e->getMessage()); }
        $o = []; foreach ($noms as $c => $d) $o[] = ['c' => $c, 'd' => $d, 'cli' => !empty($dem[$c]['cli']) ? 1 : 0, 'tra' => !empty($dem[$c]['tra']) ? 1 : 0, 'vis' => !empty($dem[$c]['vis']) ? 1 : 0]; return $o;
    }
    $o = [];
    foreach ($of as $t) { $c = (int)$t['c']; if (!isset($noms[$c])) continue;
        $o[] = ['c' => $c, 'd' => $noms[$c], 'cli' => !empty($t['cli']) ? 1 : 0, 'tra' => !empty($t['tra']) ? 1 : 0, 'vis' => !empty($t['vis']) ? 1 : 0]; }
    return $o ?: array_map(fn($c, $d) => ['c' => $c, 'd' => $d], array_keys($noms), $noms);
}

// 4.49 CASHDRO DES D'UNA TAULETA (inc/cashdro_remot.php): la tauleta cobra l'efectiu amb el CashDro de la caixa que en té un
if (str_starts_with($a, 'cdr_')) {
    require_once __DIR__ . '/inc/cashdro_remot.php';
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($post) csrf_check();
    $in = $post ? (json_decode((string)file_get_contents('php://input'), true) ?: []) : $_GET;
    session_write_close();
    try {
        if ($a === 'cdr_hi_ha') { $m = cdr_mare(); json_out(['actiu' => $m && (int)$m['ter'] !== cdr_ter() ? 1 : 0, 'nom' => (string)($m['nom'] ?? ''), 'ter' => (int)($m['ter'] ?? 0)]); }
        if ($a === 'cdr_llista') { $m = cdr_mare(); json_out(['ok' => 1, 'ter' => cdr_ter(), 'mare' => $m ? ['ter' => (int)$m['ter'], 'nom' => (string)($m['nom'] ?? ''), 'fa' => time() - (int)$m['ts']] : null, 'llista' => cdr_llista()]); }
        if ($a === 'cdr_estat') json_out(cdr_estat((string)($in['id'] ?? '')));
        if ($post && $a === 'cdr_mare') json_out(['ok' => 1, 'feina' => cdr_mare_feina(array_values(array_filter(array_map('strval', (array)($in['fets'] ?? [])), 'cdr_id_ok')))]);
        if ($post && $a === 'cdr_posa') json_out(cdr_mare_posa($in));
        if ($post && $a === 'cdr_demana') json_out(cdr_demana((int)($in['imp'] ?? 0), (string)($in['qui'] ?? '')));
        if ($post && $a === 'cdr_cancela') json_out(cdr_cancela((string)($in['id'] ?? '')));
        if ($post && $a === 'cdr_fet') json_out(cdr_fet((string)($in['id'] ?? '')));
        json_out(['error' => 'Petició no vàlida.'], 400);
    } catch (Throwable $e) { error_log('tpvweb cashdro remot: ' . $e->getMessage()); json_out(['error' => $e->getMessage()]); }
}
// 5.101 DATÀFON I BALANÇA D'UNA ALTRA CAIXA (inc/aparells_remot.php)
if (str_starts_with($a, 'apr_')) {
    require_once __DIR__ . '/inc/aparells_remot.php';
    if (!apr_permes()) json_out(['error' => 'No disponible.'], 404);
    $post = $_SERVER['REQUEST_METHOD'] === 'POST'; if ($post) csrf_check();
    $in = $post ? (json_decode((string)file_get_contents('php://input'), true) ?: []) : $_GET;
    session_write_close();
    try {
        if ($a === 'apr_hi_ha') json_out(apr_hi_ha());
        if ($a === 'apr_estat') json_out(apr_estat((string)($in['id'] ?? '')));
        if ($post && $a === 'apr_mare') json_out(apr_mare($in));
        if ($post && $a === 'apr_posa') json_out(apr_posa($in));
        if ($post && $a === 'apr_demana') json_out(apr_demana($in));
        if ($post && $a === 'apr_cancela') json_out(apr_cancela((string)($in['id'] ?? '')));
        json_out(['error' => 'Petició no vàlida.'], 400);
    } catch (Throwable $e) { error_log('tpvweb aparells remot: ' . $e->getMessage()); json_out(['error' => 'Error del servidor.'], 500); }
}
// VISOR DE CLIENT (visor_dir / visor_clau: inc/app.php)
if ($a === 'visor_estat' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); session_write_close();
    $raw = (string)file_get_contents('php://input');
    if (strlen($raw) > 30000 || !is_array(json_decode($raw, true))) json_out(['error' => 'Estat no vàlid.'], 400);
    $f = visor_dir() . '/' . visor_clau();
    @file_put_contents($f . '.json', $raw, LOCK_EX);
    if (!is_file($f . '.media.json') || filemtime($f . '.media.json') < time() - 60) visor_media_escriu();   // imatges i vídeos de l'Oficina (com a molt cada minut)
    // «mirant» = hi ha una tauleta que ha preguntat fa poc (visor.php toca <clau>.vist): si no, la caixa no envia cada canvi
    clearstatcache();
    if (!is_file($f . '.json') || filemtime($f . '.json') < time() - 5) json_out(['error' => 'No se puede guardar en ' . basename(visor_dir()) . ' (permisos de la carpeta tpvweb/data/visor)', 'ter' => (int)(term_actual()['ter_cod'] ?? 0)], 500);   // 3.86
    json_out(['ok' => true, 'ter' => (int)(term_actual()['ter_cod'] ?? 0), 'mirant' => is_file($f . '.vist') && filemtime($f . '.vist') > time() - 30]);
}

// 3.93 (03/12/2026, l'usuari): MISSATGES de l'Oficina al treballador que atén (inc/missatges.php)
if ($a === 'missatges' || $a === 'missatge_llegit' || $a === 'missatge_adj' || $a === 'missatge_tancat') {
    require_once __DIR__ . '/inc/missatges.php';
    if ($a === 'missatge_adj') { session_write_close(); tmsg_adjunt((int)($_GET['id'] ?? 0), (int)($_GET['p'] ?? 0)); }
    if ($a === 'missatge_tancat') {   // 5.37: TANCAR (T) o OK del PDF (P), guardat a la base per treballador
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Método no válido.'], 405);
        csrf_check();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $treb = (int)($in['t'] ?? 0);
        if (!$treb || !array_filter(lista_cajeros(), fn($x) => (int)$x['c'] === $treb)) json_out(['error' => 'Dependienta no válida.'], 400);
        try { tmsg_marca(array_slice(array_map('intval', (array)($in['ids'] ?? [])), 0, 50), $treb, (string)($in['tip'] ?? 'T')); }
        catch (Throwable $e) { error_log('tpvweb missatge_tancat: ' . $e->getMessage()); json_out(['error' => 'No se ha podido guardar.'], 500); }
        json_out(['ok' => true]);
    }
    $treb = (int)($_GET['t'] ?? 0);
    $m = null; $vots = null;
    if ($a === 'missatge_llegit') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Método no válido.'], 405);
        csrf_check();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $id = (int)($in['id'] ?? 0); $treb = (int)($in['t'] ?? 0);
        $m = tmsg_meu($id, $treb, true);
        if (!$m) json_out(['error' => 'Aquest missatge ja no és per a tu (o ja s\'ha acabat).'], 400);
    }
    // el treballador ha de ser un caixer/a d'aquesta botiga (o 0: sense ningú triat)
    $nom = '';
    if ($treb) { $c = array_values(array_filter(lista_cajeros(), fn($x) => (int)$x['c'] === $treb)); if (!$c) json_out(['error' => 'Dependienta no válida.'], 400); $nom = (string)$c[0]['n']; }
    if ($a === 'missatges') {
        session_write_close();
        // 3.95 (l'usuari: «quan el missatge no s'ha llegit, en vermell pampallugues a la dependenta que no l'ha llegit»): pendents de cada caixer/a
        // 3.97: els ids (la caixa no compta els que la dependenta ha TANCAT)
        $pend = []; foreach (lista_cajeros() as $c) if ((int)$c['b'] || (int)$c['a']) { $ids = array_column(tmsg_llista((int)$c['c']), 'id'); if ($ids) $pend[(int)$c['c']] = $ids; }
        json_out(['ok' => true, 'm' => tmsg_llista($treb, !empty($_GET['tots'])), 'pend' => (object)$pend]);
    }
    // 3.94: Resposta = text obligatori · Enquesta = una opció (o diverses si multi), números de les opcions
    $resposta = trim((string)($in['resposta'] ?? ''));
    if ($m['tipus'] === 'R' && $resposta === '') json_out(['error' => 'Escriu la resposta.'], 400);
    if ($m['tipus'] === 'E') {
        $nOps = count(array_filter(array_map('trim', preg_split('/\R/', (string)$m['opcions']) ?: []), fn($x) => $x !== ''));
        $vs = array_values(array_unique(array_filter(array_map('intval', (array)($in['vots'] ?? [])), fn($i) => $i >= 0 && $i < $nOps))); sort($vs);
        if (!$vs) json_out(['error' => 'Tria una opció.'], 400);
        if (empty($m['multi']) && count($vs) > 1) json_out(['error' => 'Només es pot triar una opció.'], 400);
        $vots = implode(',', $vs);
    }
    try { tmsg_llegit($id, $treb, $nom, $resposta, $vots); }
    catch (Throwable $e) { error_log('tpvweb missatge_llegit: ' . $e->getMessage()); json_out(['error' => 'No se ha podido guardar.'], 500); }
    json_out(['ok' => true]);
}

// 4.30 (08/12/2026, l'usuari): INCIDÈNCIES de qui atén (avís parpellejant, contestar, enviar-ne una a un altre treballador): erpweb/inc/incid.php
if ($a === 'incid') {
    if (!directa_oficina() || ($Bi = base_empresa()) === '') json_out(['ok' => 1, 'n' => 0, 'l' => [], 'ningu' => 1]);   // botiga que no treballa a la base de l'empresa
    $f = (string)($_GET['f'] ?? ''); $treb = (int)($_GET['t'] ?? 0);
    if (!in_array($f, ['n', 'llista', 'treb'], true)) { if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Método no válido.'], 405); csrf_check(); }
    $cj = lista_cajeros(); $jo = array_values(array_filter($cj, fn($x) => (int)$x['c'] === $treb)); if ($treb <= 0 || !$jo) json_out(['error' => 'Dependienta no válida.'], 400);
    require_once dirname(__DIR__) . '/erpweb/inc/incid.php';
    $c = ['treb' => $treb, 'nom' => trim((string)$jo[0]['n']), 'tip' => 'tie', 'cod' => (int)($_SESSION['tienda_cod'] ?? 0), 'lloc' => trim((string)($_SESSION['tienda_nom'] ?? '')) ?: 'Botiga ' . (int)($_SESSION['tienda_cod'] ?? 0),
          'ter' => (int)(term_actual()['ter_cod'] ?? 0), 'B' => "`$Bi`."];
    session_write_close();
    try {
        $r = incid_peticio($c, $f, $_POST);
        // «¿Quién atiende?»: les que han fitxat i en tenen sense llegir també parpellegen
        if ($f === 'n') { $p = []; foreach ($cj as $x) if ((int)$x['a'] && (int)$x['c'] !== $treb && ($k = incid_pendents(['treb' => (int)$x['c']] + $c))) $p[(int)$x['c']] = $k; if ($r['n']) $p[$treb] = $r['n']; $r['pend'] = (object)$p; }
        json_out($r);
    } catch (Throwable $e) { error_log('tpvweb incid: ' . $e->getMessage()); json_out(['error' => 'No s\'ha pogut desar.'], 500); }
}

// 4.83 (13/12/2026, l'usuari: «cuando entremos en una tienda que ya tiene un terminal, para controlar la nueva entrada» → «la 1 y la 3»):
// un ordinador nou demana ser Caixa d'AQUESTA botiga (erpweb/instal_term.php, sol·licitud 'INS'): la dependenta l'accepta aquí amb la seva
// contrasenya. Només s'apunta qui ho ha dit (ok_botiga); el terminal el crea l'ordinador nou en veure-ho, i l'Oficina en rep l'avís.
if ($a === 'termnou') {
    if (!directa_oficina() || ($Bn = base_empresa()) === '') json_out(['ok' => 1, 'l' => []]);
    $tieN = (int)($_SESSION['tienda_cod'] ?? 0); if ($tieN < 1) json_out(['ok' => 1, 'l' => []]);
    if (empty($_SESSION['termnou_col'])) { try { db()->exec("ALTER TABLE `$Bn`.terminal_sol ADD COLUMN IF NOT EXISTS ok_botiga VARCHAR(60) NULL"); } catch (Throwable $e) {} $_SESSION['termnou_col'] = 1; }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        session_write_close();
        // 4.85 (l'usuari: «se ha quedado el ordenador nuevo parpadeando, solo ha de salir a partir del segundo»): fora les peticions d'un
        // ordinador que JA és terminal (pel seu aparell o pel nom del PC: p. ex. la petició vella del mateix ordinador que ja s'ha instal·lat)
        // i les de més de 2 dies
        // 4.89 (l'usuari: «me está saliendo ordenador nuevo»): tampoc les del mateix ordinador d'aquesta Caixa (pel nom del PC del seu terminal)
        $jo = ''; try { $te = term_oficina() !== '' ? (int)(term_actual()['em_ter'] ?? 0) : 0; if ($te) $jo = strtoupper(trim((string)(q1("SELECT em_pc FROM `$Bn`.terminal WHERE em_ter = ?", [$te])['em_pc'] ?? ''))); } catch (Throwable $e) {}
        try { $l = q("SELECT s.id, s.data, s.pc, s.nom FROM `$Bn`.terminal_sol s WHERE s.estat = 'P' AND s.tipus = 'INS' AND s.tienda = ? AND (s.ok_botiga IS NULL OR s.ok_botiga = '')
                       AND (? = '' OR UPPER(TRIM(COALESCE(s.pc, ''))) <> ?)
                       AND s.data > ? AND NOT EXISTS (SELECT 1 FROM `$Bn`.terminal t WHERE COALESCE(t.em_fix, 0) = 1
                           AND ((s.disp IS NOT NULL AND s.disp <> '' AND t.em_disp = s.disp) OR (TRIM(COALESCE(s.pc, '')) <> '' AND UPPER(TRIM(t.em_pc)) = UPPER(TRIM(s.pc))))) ORDER BY s.id",
                     [$tieN, $jo, $jo, date('Y-m-d H:i:s', time() - 2 * 86400)]); }
        catch (Throwable $e) { $l = []; }
        json_out(['ok' => 1, 'l' => array_map(fn($r) => ['id' => (int)$r['id'], 'pc' => trim((string)($r['pc'] ?: $r['nom'])) ?: '?', 'h' => date('d/m H:i', strtotime((string)$r['data']))], $l)]);
    }
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $s = q1("SELECT * FROM `$Bn`.terminal_sol WHERE id = ? AND estat = 'P' AND tipus = 'INS' AND tienda = ?", [(int)($in['id'] ?? 0), $tieN]);
    if (!$s) json_out(['error' => 'Esta petición ya no está (quizá ya se ha resuelto).'], 409);
    // qui ho diu: la dependenta, amb la seva contrasenya (com en fitxar); la llave maestra també
    $t = q1('SELECT g_cod, g_des, g_cla FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [(int)($in['cajero'] ?? 0)]); if ($t && !in_array((int)$t['g_cod'], array_column(lista_cajeros(), 'c'), true)) $t = null;
    $clau = trim((string)($in['clave'] ?? ''));
    if (!$t && !es_maestra($clau)) json_out(['error' => 'Elige quién eres.'], 400);
    if (freno_bloqueado('cod') && !desbloquear_maestra($clau)) json_out(['error' => 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.'], 429);
    $qui = $t ? trim((string)$t['g_des']) . ' (' . (int)$t['g_cod'] . ')' : 'llave maestra';
    if (!es_maestra($clau)) {
        $code = trim((string)($t['g_cla'] ?? '')); try { $w = q1("SELECT g_cla FROM `$Bn`.trabajo WHERE g_cod = ?", [(int)$t['g_cod']]); if ($w) $code = trim((string)$w['g_cla']); } catch (Throwable $e) {}
        if ($code === '' || !preg_match('/^\d{4,9}$/', $clau) || !seg_clau_treb((int)$t['g_cod'], $code, $clau)) { freno_fallo('cod'); usleep(700000); json_out(['error' => 'Contraseña incorrecta.'], 403); }
    }
    freno_ok('cod');
    $si = ($in['r'] ?? '') === 'si'; $pcN = trim((string)($s['pc'] ?: $s['nom']));
    if ($si) {   // 4.84 (l'usuari: «máximo 3 terminales» · «la primera no puede ser una tablet»): es diu aquí mateix, abans d'acceptar
        $nC = (int)(q1("SELECT COUNT(*) n FROM `$Bn`.terminal WHERE em_tpv = 1 AND em_tie = ?", [$tieN])['n'] ?? 0);
        $mx = 3; try { $v = q1("SELECT v FROM `$Bn`.terminal_cfg WHERE k = ?", ['maxter_' . $tieN]); if ($v && (int)$v['v'] > 0) $mx = (int)$v['v']; } catch (Throwable $e) {}
        if ($nC >= $mx) json_out(['error' => 'Esta tienda ya tiene ' . $nC . ' Cajas (máximo ' . $mx . '). Para otra más, habla con la Oficina.'], 409);
        if ($nC === 0 && trim((string)$s['tipo']) !== '' && !str_starts_with((string)$s['tipo'], 'Ordinador')) json_out(['error' => 'La primera Caja de la tienda tiene que ser un ordenador, no una tableta ni un móvil.'], 409);
        ex("UPDATE `$Bn`.terminal_sol SET ok_botiga = ? WHERE id = ? AND estat = 'P'", [mb_substr($qui, 0, 60), (int)$s['id']]);
    }
    else {
        ex("UPDATE `$Bn`.terminal_sol SET estat = 'R', resolt = ?, per = ? WHERE id = ?", [date('Y-m-d H:i:s'), mb_substr('botiga: ' . $qui, 0, 40), (int)$s['id']]);
        try { ex("INSERT INTO `$Bn`.terminal_avis (data, txt) VALUES (?, ?)", [date('Y-m-d H:i:s'), mb_substr('✖ La botiga ' . $tieN . ' ha rebutjat l\'ordinador nou «' . $pcN . '» · ' . $qui . ' · ' . date('d/m H:i'), 0, 255)]); } catch (Throwable $e) {}
    }
    registre_tpv($si ? 'terminal_nou_si' : 'terminal_nou_no', 'ordinador ' . $pcN . ' · ' . $qui, $t ? (int)$t['g_cod'] : null);
    json_out(['ok' => 1]);
}

// Todo lo que necesita la pantalla de caja, en una sola llamada.
if ($a === 'caja') {
    articles_oficina();   // botiga directa: articles i preus de l'Oficina (com a molt un cop per minut)
    $conf = []; $PT = pant_taules();   // botiga directa: la Pantalla Venta de la fitxa Botiga de l'Oficina
    foreach (q('SELECT tpv_tip, tpv_cai, tpv_nump, tpv_pos, tpv_art, tpv_pan, tpv_des, tpv_des1, tpv_des2, tpv_bmp, tpv_col, tpv_bold, tpv_flat, tpv_tar FROM ' . $PT['conf'] . ' WHERE 1 = 1' . $PT['w'] . ' ORDER BY tpv_tip, tpv_cai, tpv_nump, tpv_pos') as $r)
        $conf[] = [$r['tpv_tip'], (string)$r['tpv_cai'], (int)$r['tpv_nump'], (int)$r['tpv_pos'], $r['tpv_art'] === null ? null : (int)$r['tpv_art'],
                   (string)($r['tpv_pan'] ?? ''), (string)($r['tpv_des'] ?? ''), (string)($r['tpv_des1'] ?? ''), (string)($r['tpv_des2'] ?? ''),
                   (string)($r['tpv_bmp'] ?? ''), (string)($r['tpv_col'] ?? ''), (int)$r['tpv_bold'], $r['tpv_flat'] === null ? null : (int)$r['tpv_flat'], $r['tpv_tar'] === null ? 0 : (int)$r['tpv_tar']];
    $arts = [];
    foreach (q('SELECT art_cod, art_des, art_pes, art_pts FROM t11art') as $r) $arts[(int)$r['art_cod']] = [(string)$r['art_des'], (int)$r['art_pes'], (int)$r['art_pts']];
    // 3.51 (l'usuari: «cuando leemos un código de barras en el TPV es como clicar el artículo»): codi de barres → article
    $bars = [];
    try { foreach (q("SELECT art_cod, TRIM(art_bar) b FROM t11art WHERE TRIM(COALESCE(art_bar, '')) <> ''") as $r) $bars[(string)$r['b']] = (int)$r['art_cod']; } catch (Throwable $e) { error_log('tpvweb bars: ' . $e->getMessage()); }
    // 3.53 (l'usuari: «cuando es un código de barras has de ir a buscar en la ficha de código de barras»): Oficina › Articles › pestanya
    // «Codi Barres Caixa» (cen_t11artb: art_cod = article, art_des = el codi de barres); mana sobre el camp Codi Barres de la fitxa
    try {
        $B = base_empresa();
        if ($B !== '' && nombre_base_ok($B)) foreach (q("SELECT art_cod, TRIM(art_des) b FROM `$B`.cen_t11artb WHERE TRIM(COALESCE(art_des, '')) <> ''") as $r) $bars[(string)$r['b']] = (int)$r['art_cod'];
    } catch (Throwable $e) { error_log('tpvweb bars cen_t11artb: ' . $e->getMessage()); }
    $precios = [];
    foreach (q('SELECT art_cod, art_tar, pv1 FROM t11tar') as $r) $precios[(int)$r['art_cod']][(int)$r['art_tar']] = (float)$r['pv1'];
    // Qui entra al TPV queda fitxat a la presència (entrada) i és qui atén (21/11/2026); les altres dependentes fitxen pel botó Presència.
    $entra = null;
    if (!empty($_SESSION['fitxar_entrada'])) {
        $codE = (int)$_SESSION['fitxar_entrada']; unset($_SESSION['fitxar_entrada']);
        try {
            lista_cajeros();   // botiga directa: la dependenta ja és a la taula de la botiga
            $t = q1('SELECT g_cod, g_act FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [$codE]);
            if ($t) {
                if (empty($t['g_act'])) ex('UPDATE t13tra SET g_act = 1, g_fec = ?, g_hore = ? WHERE g_cod = ?', [date('Y-m-d'), date('H:i:s'), $codE]);
                $entra = $codE;
            }
        } catch (Throwable $e) { error_log('tpvweb fitxar_entrada: ' . $e->getMessage()); }
    }
    // 3.44 (l'usuari: «si marcamos efectivo cero o menos que la cantidad, nos ha de pedir el movimiento de caja»; sortia «no hi ha modes»):
    // una botiga sense cap TIPUS MOVIMENT (botiga nova des de l'Oficina) rep els mínims com install.php: CREDIT, TARGETA (forma de cobrament), ENTRADA, SORTIDA
    try {
        if (!q1('SELECT 1 x FROM t41tip LIMIT 1'))
            ex("INSERT INTO t41tip (g_cod, g_des, g_tip, g_cob, g_sal, g_cobt, g_cli, g_val, g_enc) VALUES (1,'CREDIT',0,0,0,1,1,0,0),(2,'TARGETA',0,0,0,1,0,0,0),(3,'ENTRADA',0,1,1,0,0,0,1),(4,'SORTIDA',1,0,1,0,0,0,0)");
        // 3.46 (l'usuari: «ponemos 0 y no pide movimiento»): té tipus però cap «Forma de cobro en caja» → el CRÈDIT (demana client) i la TARGETA ho són;
        // si no n'hi ha, es creen amb el codi següent
        elseif (!q1('SELECT 1 x FROM t41tip WHERE g_cobt = 1')) {
            ex("UPDATE t41tip SET g_cobt = 1, g_cli = 1 WHERE UPPER(g_des) REGEXP '^CR[EÈÉ]DIT'");
            ex("UPDATE t41tip SET g_cobt = 1 WHERE UPPER(g_des) REGEXP '^TAR(G|J)ETA'");
            $nou = fn() => (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 m FROM t41tip')['m'] ?? 1);
            if (!q1("SELECT 1 x FROM t41tip WHERE g_cobt = 1 AND g_cli = 1")) ex("INSERT INTO t41tip (g_cod, g_des, g_tip, g_cob, g_sal, g_cobt, g_cli, g_val, g_enc) VALUES (?, 'CREDIT', 0, 0, 0, 1, 1, 0, 0)", [$nou()]);
            if (!q1("SELECT 1 x FROM t41tip WHERE g_cobt = 1 AND COALESCE(g_cli, 0) = 0")) ex("INSERT INTO t41tip (g_cod, g_des, g_tip, g_cob, g_sal, g_cobt, g_cli, g_val, g_enc) VALUES (?, 'TARGETA', 0, 0, 0, 1, 0, 0, 0)", [$nou()]);
        }
    } catch (Throwable $e) { error_log('tpvweb t41tip minims: ' . $e->getMessage()); }
    $out = ([
        'entra'   => $entra,
        'jo'      => !empty($_SESSION['tra_cod']) ? (int)$_SESSION['tra_cod'] : null,   // qui ha entrat al TPV: en sortir se li tanca la fitxa sola
        'imgs'    => is_dir(__DIR__ . '/assets/bmp') && count(glob(__DIR__ . '/assets/bmp/*.png')) > 0,
        'anyo'    => year(),
        'nombre'  => es_multi() ? ($_SESSION['tienda_nom'] ?? cfg('nombre')) : cfg('nombre'),
        'grupos'  => q('SELECT g_cod c, g_des d, g_bmp b FROM ' . $PT['grups'] . ' WHERE 1 = 1' . $PT['w'] . ' ORDER BY g_pos, g_cod'),
        'conf'    => $conf,
        'tarifas' => tarifes_caixa(),
        'arts'    => (object)$arts,
        'bars'    => (object)$bars,
        'precios' => (object)$precios,
        'ofer'    => ofer_preus_caixa(),   // 3.13: preus d'oferta per dates (els encàrrecs, pel dia d'entrega)
        'packs'   => (object)ofer_packs($arts),   // 3.16: packs (Compost): el pack al seu preu + els seus articles a 0 €
        'ench'    => (object)(($eb = enc_hores_base()) !== '' ? enc_hores_arts($eb) : []),   // 4.25: articles amb control d'encàrrecs per hores
        'oferc'   => ofer_controls_caixa(),       // 3.24: articles de diades / ofertes amb màxim: es mira en tocar-los
        // 3.05 (l'usuari): amb Control stock, els productes de FABRICACIÓ (fórmula a l'Oficina): si no n'hi ha, la caixa pregunta si es fabriquen
        'fab'     => (function () { try { require_once __DIR__ . '/inc/fab_auto.php'; return fabauto_arts(); } catch (Throwable $e) { return []; } })(),
        'presencia' => cfg('presencia') !== false,
        'cajeros' => lista_cajeros(),
        'cobros'  => q('SELECT g_cod c, g_des n, g_cli cli, g_val val FROM t41tip WHERE g_cobt = 1 ORDER BY g_cod'),   // en l'ordre del codi, com el tpvwin
        // per als tiquets SENSE CONNEXIÓ (2.44): nº de terminal (referència T2-OFF-…) i capçalera/peu del tiquet per imprimir-lo a la mateixa caixa
        'term'    => (int)(term_actual()['ter_cod'] ?? 0),
        // quina botiga/base és: els tiquets guardats sense connexió només s'envien a la mateixa (si al mateix aparell s'entra a una altra botiga, no)
        'botiga'  => botiga_clau(),
        // VISOR DE CLIENT (2.47): el de Gestió (casella, tipus i els dos missatges, com el tpvwin) i la clau de la pantalla de tauleta
        'visor'   => (function () { require_once __DIR__ . '/inc/ajustes.php'; $j = ajustes();
                         return ['on' => !empty($j['visor']), 'tipo' => (string)($j['visor_tipo'] ?? 'POS'), 'm1' => (string)($j['visor_1'] ?? ''), 'm2' => (string)($j['visor_2'] ?? ''), 'clau' => visor_clau(), 'media' => visor_media_escriu(),
                                 // 3.91 (l'usuari: «según lo tenga la empresa en el idioma»): idioma de la fitxa de l'empresa de l'Oficina (em_idi 2 = català); si no, el de Gestió
                                 // 5.34: el mateix idioma que tota la Caixa (inc/idioma.php: la fitxa Empresa de la botiga; si no, el de Gestió)
                                 'idi' => idioma_caixa()]; })(),
        // BALANÇA (3.99): la de Gestió › COMUNICACIONS (T52ACC: EM_BAL, EM_MDES, EM_PORTB); la caixa la llegeix pel port sèrie (assets/balanza.js)
        'balanza' => (function () { require_once __DIR__ . '/inc/ajustes.php'; require_once __DIR__ . '/inc/balanzas.php'; $j = ajustes();
                         $m = (int)($j['balanza_mod'] ?? 0); $l = balanzas();
                         return ['on' => !empty($j['balanza']), 'mod' => $m, 'port' => (string)($j['balanza_port'] ?? '1'), 'cfg' => $l[$m] ?? $l[0]]; })(),
        'tic'     => (function () { $e = tiquet_fila(); $t = fn($k) => trim((string)($e[$k] ?? ''));
                         return ['cab' => array_values(array_filter([$t('em_cab2'), $t('em_cab3'), $t('em_cab4')])), 'tit' => $t('em_cab1') ?: (string)cfg('nombre'), 'nif' => $t('em_dni'),
                                 'pie' => array_values(array_filter([$t('em_lin1'), $t('em_lin2'), $t('em_lin3')]))]; })(),
        'csrf'    => csrf(),
    ]);
    // 3.45 (l'usuari: «que cada minuto las tiendas miren si ha cambiado alguna condición, precios, artículos, pantalla, sin salir de la máquina»):
    // firma de les dades; la caixa pregunta amb ?f=<firma> i, si no ha canviat res, només rep {igual:1} (gairebé res per la xarxa)
    $out['f'] = md5(json_encode(array_diff_key($out, ['entra' => 1, 'jo' => 1, 'csrf' => 1, 'visor' => 1])));
    if (($_GET['f'] ?? '') === $out['f']) json_out(['igual' => 1, 'f' => $out['f']]);
    json_out($out);
}
if ($a === 'funciones' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    // Funciones está abierto a cualquier dependienta (sin código); lo que ve depende de sus permisos (T13TRA.G_ACC).
    caixers_oficina();   // botiga directa: els permisos acabats de canviar a l'Oficina (mapa de Treballadors › TPV)
    $t = q1('SELECT g_cod FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [(int)($in['cajero'] ?? 0)]);
    if (!$t) json_out(['error' => 'Elige primero la dependienta.'], 400);
    $_SESSION['func'] = time();
    $acc = q1('SELECT g_acc FROM t13tra WHERE g_cod = ?', [(int)$t['g_cod']]);
    $_SESSION['perm'] = perm_acc($acc['g_acc'] ?? '');   // 5.03: 40 lletres (39 = DEVOLUCIONS)
    $_SESSION['func_caj'] = (int)$t['g_cod'];
    json_out(['ok' => true]);
}
if ($a === 'progreso') {                // barra de Enviar/Rebre dades
    session_write_close();
    $p = json_decode((string)@file_get_contents(__DIR__ . '/data/progreso.json'), true) ?: [];
    json_out(($p['ts'] ?? 0) > time() - 60 ? $p : ['t' => '', 'h' => 0, 'n' => 0]);
}
if ($a === 'presencia') json_out(lista_cajeros());
// 3.69 (30/11/2026, l'usuari: «si el terminal es administrador, cuando sales de TPV u obrador se queda en el menú general; solo si el terminal es
// tienda u obrador sale el último»): on va la caixa en sortir. Terminal Administrador (Oficina › Terminal, em_adm) → portada, amb el pas de
// l'entrada de terminal (30 minuts, com erpweb/inc/entrada.php ent_marcar); si no → la pantalla gran de sortida (adeu.php).
if ($a === 'sortida_desti') {
    $adm = 0;
    try {
        $tk = (string)($_COOKIE['tpv_disp'] ?? ''); $B = base_empresa();
        if (preg_match('/^[a-f0-9]{32}$/', $tk) && $B !== '') {
            // 4.16 (l'usuari: «només ha de tornar al menú la versió Oficina»): de la Caixa només el terminal Administrador torna al menú
            $t = q1("SELECT em_ter FROM `$B`.terminal WHERE em_disp = ? AND COALESCE(em_adm, 0) = 1 LIMIT 1", [$tk]);
            if ($t) { $adm = 1; empw_posar($B); setcookie('f360_ent', seg_pas_fes('adm', (int)$t['em_ter'], $tk), ['expires' => strtotime('tomorrow'), 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS'])]); }
        }
    } catch (Throwable $e) { error_log('tpvweb sortida_desti: ' . $e->getMessage()); }
    json_out(['adm' => $adm]);
}
// 3.80 (01/12/2026, l'usuari: «he salido de un terminal y había trabajadores activos; falta poner cerrar terminal, siempre que no sea terminal madre»):
// altres sessions obertes a AQUEST terminal (taula actius) i si és el terminal mare; «tancar_terminal» les treu totes (no al terminal mare)
$termAltres = function (): array {
    $T = actius_t(); $n = term_assignat(); if ($T === '' || !$n) return [];
    $o = [];   // 5.79: sense el límit de 16 hores (una sessió oblidada d'ahir també s'ha de poder treure)
    foreach (q("SELECT clau, treb, usuari, entrada FROM $T WHERE app = 'TPV' AND tienda = ? AND terminal = ? AND clau <> ?",
               [(int)($_SESSION['tienda_cod'] ?? 0), $n, (string)($_SESSION['act_id'] ?? '')]) as $r) {
        $nom = trim((string)($r['usuari'] ?? '')); if ($nom === '' && $r['treb']) $nom = trim((string)(q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [(int)$r['treb']])['g_des'] ?? ''));
        $o[] = ['clau' => (string)$r['clau'], 'n' => $nom !== '' ? $nom : '?', 'h' => date('H:i', strtotime((string)$r['entrada']))];
    }
    return $o;
};
if ($a === 'term_actius') {
    try { json_out(['mare' => (int)(term_actual()['ter_ser'] ?? 0) === 1 ? 1 : 0, 'ter' => term_assignat(), 'l' => array_map(fn($x) => ['n' => $x['n'], 'h' => $x['h']], $termAltres())]); }
    catch (Throwable $e) { error_log('tpvweb term_actius: ' . $e->getMessage()); json_out(['mare' => 0, 'l' => []]); }
}
if ($a === 'tancar_terminal' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    // 5.79 (19/12/2026, l'usuari: «me ha quedado una dependienta con sesión y no sale; cuando se cierra el terminal tendría de cerrar todos los
    // usuarios»): també al terminal mare, i a més de les sessions se'ls fitxa la SORTIDA a totes. No es toquen les que són dins un ALTRE terminal
    // de la botiga; si n'hi ha cap d'obert, les fitxades sense sessió pròpia poden ser allà: la caixa ho pregunta després («¿Han salido todas?»).
    // jo = qui plega (fitxa ella mateixa amb la contrasenya); 0 = surt també (des de «¿Quién atiende?»).
    $in = json_decode((string)file_get_contents('php://input'), true) ?: []; $jo = (int)($in['jo'] ?? 0);
    try {
        $l = $termAltres(); $T = actius_t(); $tie = (int)($_SESSION['tienda_cod'] ?? 0); $n = term_assignat();
        $aqui = []; $fora = []; $altreObert = false;
        if ($T !== '') foreach (q("SELECT treb, terminal, clau FROM $T WHERE app = 'TPV' AND tienda = ? AND (terminal = ? OR ult >= DATE_SUB(NOW(), INTERVAL 16 HOUR))", [$tie, $n]) as $r) {
            if (($n && (int)$r['terminal'] === $n) || (string)$r['clau'] === (string)($_SESSION['act_id'] ?? '')) { if (!empty($r['treb'])) $aqui[(int)$r['treb']] = 1; }
            else { $altreObert = true; if (!empty($r['treb'])) $fora[(int)$r['treb']] = 1; }
        }
        if (!empty($_SESSION['treb_cod'])) $aqui[(int)$_SESSION['treb_cod']] = 1;
        foreach ($l as $x) ex("DELETE FROM $T WHERE clau = ?", [$x['clau']]);
        $fit = [];
        foreach (q('SELECT g_cod, g_des, g_tra, g_fec, g_hore FROM t13tra WHERE g_act = 1') as $t) {
            $c = (int)$t['g_cod']; $avui = substr((string)$t['g_fec'], 0, 10) === date('Y-m-d');
            if (($jo && $c === $jo) || isset($fora[$c]) || ($altreObert && !isset($aqui[$c]))) continue;
            if ((int)$t['g_tra'] === 4 && !$avui) continue;             // extern d'un altre dia: «falta despedir-se» (5.27), ho tanca ell mateix
            // entrada d'un altre dia: surt sense apuntar hores, com a l'Oficina (Usuaris actius)
            if ($avui) ex('INSERT INTO t60pres (g_cod, g_des, g_fec, g_hore, g_hors) VALUES (?,?,?,?,?)', [$c, $t['g_des'], $t['g_fec'], $t['g_hore'], date('H:i:s')]);
            ex('UPDATE t13tra SET g_act = 0 WHERE g_cod = ?', [$c]);
            $fit[] = trim((string)$t['g_des']);
            registre_tpv('presencia_sense_acomiadar', $c . ' ' . trim((string)$t['g_des']) . ': no ha fitxat la sortida; tancada a les ' . date('H:i') . ' en tancar el terminal' . ($avui ? '' : ' (entrada del ' . substr((string)$t['g_fec'], 0, 10) . ', sense hores)'));
        }
    } catch (Throwable $e) { error_log('tpvweb tancar_terminal: ' . $e->getMessage()); json_out(['error' => 'No se ha podido cerrar el terminal: ' . err_msg($e)], 500); }
    $noms = array_values(array_unique(array_merge(array_column($l, 'n'), $fit)));
    if ($noms) registre_tpv('tancar_terminal', 'terminal ' . $n . ': fora ' . implode(', ', $noms));
    json_out(['ok' => true, 'tancats' => $noms]);
}
if ($a === 'ficha_cerrar' && $_SERVER['REQUEST_METHOD'] === 'POST') {       // al salir del programa: la dependienta ya no está → se cierra su ficha sin pedir código
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $t = q1('SELECT g_cod, g_des, g_act, g_fec, g_hore FROM t13tra WHERE g_cod = ? AND g_act = 1', [(int)($in['cajero'] ?? 0)]); if ($t && !in_array((int)$t['g_cod'], array_column(lista_cajeros(), 'c'), true)) $t = null;
    if ($t) {
        if (!empty($t['g_fec'])) ex('INSERT INTO t60pres (g_cod, g_des, g_fec, g_hore, g_hors) VALUES (?,?,?,?,?)', [$t['g_cod'], $t['g_des'], $t['g_fec'], $t['g_hore'], date('H:i:s')]);
        ex('UPDATE t13tra SET g_act = 0 WHERE g_cod = ?', [$t['g_cod']]);
    }
    json_out(['ok' => true, 'quedan' => count(array_filter(lista_cajeros(), fn($c) => $c['a']))]);
}
// Qui plega surt del TPV i encara hi ha gent fitxada (21/11/2026): «Han sortit totes?» → Sí: es tanquen totes les fitxes ara,
// i les que no són qui plega queden al registre d'activitat com «no s'ha acomiadat» (per control).
if ($a === 'tancar_totes' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $qui = (int)($in['cajero'] ?? 0); $quiN = (string)(q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [$qui])['g_des'] ?? '');
    $tancades = []; $excepte = (int)($in['excepte'] ?? 0);   // «Treure-les totes menys jo»: qui està treballant es queda
    foreach (q('SELECT g_cod, g_des, g_fec, g_hore FROM t13tra WHERE g_act = 1') as $t) {
        if ($excepte && (int)$t['g_cod'] === $excepte) continue;
        if (!empty($t['g_fec'])) ex('INSERT INTO t60pres (g_cod, g_des, g_fec, g_hore, g_hors) VALUES (?,?,?,?,?)', [$t['g_cod'], $t['g_des'], $t['g_fec'], $t['g_hore'], date('H:i:s')]);
        ex('UPDATE t13tra SET g_act = 0 WHERE g_cod = ?', [$t['g_cod']]);
        if ((int)$t['g_cod'] !== $qui) {
            $tancades[] = $t['g_des'];
            try { registre_tpv('presencia_sense_acomiadar', $t['g_cod'] . ' ' . $t['g_des'] . ': no ha fitxat la sortida; tancada a les ' . date('H:i') . ' per ' . ($quiN !== '' ? $quiN : 'qui ha plegat')); } catch (Throwable $e) {}
        }
    }
    json_out(['ok' => true, 'tancades' => $tancades]);
}
if ($a === 'fichar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $t = q1('SELECT g_cod, g_des, g_act, g_fec, g_hore, g_cla FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [(int)($in['cajero'] ?? 0)]); if ($t && !in_array((int)$t['g_cod'], array_column(lista_cajeros(), 'c'), true)) $t = null;   // caixer/a o de la fitxa de la botiga
    if (!$t) json_out(['error' => 'Dependienta no válida.'], 400);
    // La contrasenya de la dependenta (la Clau de la seva fitxa, 4 a 9 xifres) es demana SEMPRE a l'entrada i a la sortida (21/11/2026, també en PROVES).
    // Botiga directa: la Clau és la de Treballadors de l'Oficina (trabajo), l'única contrasenya per a tot arreu. La llave maestra obre sempre.
    $code = trim((string)($t['g_cla'] ?? '')); $clau = trim((string)($in['clave'] ?? ''));
    if (directa_oficina() && ($B = base_empresa()) !== '') { try { $w = q1("SELECT g_cla FROM `$B`.trabajo WHERE g_cod = ?", [(int)$t['g_cod']]); if ($w) $code = trim((string)$w['g_cla']); } catch (Throwable $e) {} }
    if (freno_bloqueado('cod')) {                              // bloqueado: la llave maestra lo desbloquea
        if (!desbloquear_maestra($clau)) json_out(['error' => 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.'], 429);
    }
    if (!es_maestra($clau)) {
        if ($code === '') json_out(['error' => $t['g_des'] . ' no tiene contraseña: ponla en la Oficina (Treballadors › Dades › Clau, de 4 a 7 cifras).'], 403);
        if (!preg_match('/^\d{4,9}$/', $clau)) json_out(['error' => 'La contraseña es de 4 a 9 cifras.'], 400);
        if (!seg_clau_treb((int)$t['g_cod'], $code, $clau)) { freno_fallo('cod'); usleep(700000); json_out(['error' => 'Contraseña incorrecta.'], 403); }
    }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        if (empty($t['g_act'])) {                                   // ENTRADA
            ex('UPDATE t13tra SET g_act = 1, g_fec = ?, g_hore = ? WHERE g_cod = ?', [date('Y-m-d'), date('H:i:s'), $t['g_cod']]);
            $res = ['ok' => true, 'accion' => 'entrada', 'nombre' => $t['g_des'], 'hora' => date('H:i')];
        } else {                                                    // SALIDA: pasa a presencia
            if (!empty($t['g_fec'])) ex('INSERT INTO t60pres (g_cod, g_des, g_fec, g_hore, g_hors) VALUES (?,?,?,?,?)', [$t['g_cod'], $t['g_des'], $t['g_fec'], $t['g_hore'], date('H:i:s')]);
            ex('UPDATE t13tra SET g_act = 0 WHERE g_cod = ?', [$t['g_cod']]);
            $res = ['ok' => true, 'accion' => 'salida', 'nombre' => $t['g_des'], 'hora' => date('H:i'), 'desde' => substr((string)$t['g_hore'], 0, 5)];
        }
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); json_out(['error' => 'No se pudo fichar: ' . err_msg($e)], 500); }
    json_out($res);
}
// ---------- 5.24 (l'usuari: «a la pantalla de dependentes, al costat del Sortir, una icona perquè els treballadors externs es presenciïn;
// sortiran les icones de l'empresa i ha de posar el seu codi»): EXTERNS = Treballadors de l'Oficina amb Extern marcat (g_tra 4) i el seu
// proveïdor (g_prov). Fitxen entrada / sortida a la presència de la botiga (t13tra + t60pres, com les dependentes); no atenen la caixa.
if ($a === 'ext_empreses') {
    if (!directa_oficina() || ($B = base_empresa()) === '') json_out(['error' => 'Esta tienda no trabaja con la Oficina: no hay trabajadores externos.'], 400);
    try {
        $l = q("SELECT w.g_prov p, MAX(p.g_des) n, COUNT(*) k FROM `$B`.trabajo w LEFT JOIN `$B`.proveed p ON p.g_cod = w.g_prov
                WHERE w.g_tra = 4 AND w.g_baja IS NULL AND COALESCE(w.g_prov, 0) > 0 GROUP BY w.g_prov ORDER BY 2");
        $dins = []; $falta = []; foreach (q('SELECT g_cod, g_fec, g_hore FROM t13tra WHERE g_act = 1 AND g_tra = 4') as $r) { if (substr((string)$r['g_fec'], 0, 10) === date('Y-m-d')) $dins[(int)$r['g_cod']] = substr((string)$r['g_hore'], 0, 5); else $falta[(int)$r['g_cod']] = 1; }   // 5.27: d'un altre dia = falta despedir-se
        $act = []; if ($dins) foreach (q("SELECT g_prov p, g_cod c FROM `$B`.trabajo WHERE g_tra = 4 AND g_cod IN (" . implode(',', array_keys($dins)) . ')') as $r) $act[(int)$r['p']] = ($act[(int)$r['p']] ?? 0) + 1;
        // 5.25 (l'usuari: «sale los nombres en icono»): els treballadors de cada empresa, per tocar el nom i posar el codi
        // 5.26 (l'usuari: «en los externos pone de entrada y salida»): l'hora d'entrada (dins) o l'última entrada i sortida d'avui (fora)
        $avui = []; try { foreach (q('SELECT g_cod, g_hore, g_hors FROM t60pres WHERE g_fec = ? ORDER BY g_hors', [date('Y-m-d')]) as $r) $avui[(int)$r['g_cod']] = ['e' => substr((string)$r['g_hore'], 0, 5), 's' => substr((string)$r['g_hors'], 0, 5)]; } catch (Throwable $e) {}
        $ws = []; foreach (q("SELECT g_prov p, g_cod c, g_des n FROM `$B`.trabajo WHERE g_tra = 4 AND g_baja IS NULL AND COALESCE(g_prov, 0) > 0 ORDER BY g_des") as $r)
            $ws[(int)$r['p']][] = ['c' => (int)$r['c'], 'n' => trim((string)$r['n']), 'a' => isset($dins[(int)$r['c']]) ? 1 : 0, 'e' => $dins[(int)$r['c']] ?? ($avui[(int)$r['c']]['e'] ?? ''), 's' => isset($dins[(int)$r['c']]) ? '' : ($avui[(int)$r['c']]['s'] ?? ''), 'f' => isset($falta[(int)$r['c']]) ? 1 : 0];
        json_out(array_map(fn($r) => ['p' => (int)$r['p'], 'n' => trim((string)($r['n'] ?? '')) ?: 'Proveïdor ' . (int)$r['p'], 'k' => (int)$r['k'], 'd' => $act[(int)$r['p']] ?? 0, 'w' => $ws[(int)$r['p']] ?? []], $l));
    } catch (Throwable $e) { error_log('tpvweb ext_empreses: ' . $e->getMessage()); json_out(['error' => 'No se pudo leer la Oficina: ' . err_msg($e)], 500); }
}
if ($a === 'ext_fichar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
    if (!directa_oficina() || ($B = base_empresa()) === '') json_out(['error' => 'Esta tienda no trabaja con la Oficina.'], 400);
    $prov = (int)($in['prov'] ?? 0); $cod = (int)($in['cod'] ?? 0);
    if ($cod <= 0) json_out(['error' => 'Escribe tu código.'], 400);
    if (freno_bloqueado('cod')) json_out(['error' => 'Demasiados intentos. Espera 15 minutos.'], 429);
    $w = q1("SELECT * FROM `$B`.trabajo WHERE g_cod = ? AND g_tra = 4 AND g_prov = ? AND g_baja IS NULL", [$cod, $prov]);
    if (!$w) { freno_fallo('cod'); usleep(500000); json_out(['error' => 'Este código no es de un trabajador de esta empresa.'], 403); }
    // 5.27 (l'usuari: «pide código, i pide contraseña, estarán la fecha, la hora y minutos rellenos i pedirá correcto sí/no»):
    //   s'ha tocat el nom (cod); el codi escrit ha de ser el seu número de treballador i després la seva contrasenya (o la llave maestra)
    $cl = trim((string)($in['clau'] ?? ''));
    if (trim((string)($in['codi'] ?? '')) !== (string)$cod) { freno_fallo('cod'); usleep(500000); json_out(['error' => 'Código incorrecto.', 'pas' => 'cod'], 403); }
    if (!es_maestra($cl)) {
        $gc = trim((string)($w['g_cla'] ?? ''));
        if ($gc === '') json_out(['error' => trim((string)$w['g_des']) . ' no tiene contraseña: ponla en la Oficina (Treballadors › Dades › Clau).', 'pas' => 'clau'], 403);
        if (!preg_match('/^\d{4,9}$/', $cl) || !seg_clau_treb($cod, $gc, $cl)) { freno_fallo('cod'); usleep(500000); json_out(['error' => 'Contraseña incorrecta.', 'pas' => 'clau'], 403); }
    }
    if (!empty($in['prova'])) {   // només comprovar: què farà (entrada o sortida), amb la data i l'hora d'ara, per preguntar «Correcte?»
        $ta = q1('SELECT g_act, g_fec FROM t13tra WHERE g_cod = ?', [$cod]); $vell = !empty($ta['g_act']) && substr((string)$ta['g_fec'], 0, 10) !== date('Y-m-d');
        json_out(['ok' => true, 'falta' => $vell ? 1 : 0, 'accion' => !empty($ta['g_act']) && !$vell ? 'salida' : 'entrada', 'nombre' => trim((string)$w['g_des']), 'fecha' => date('d/m/Y'), 'hora' => date('H:i')]);
    }
    $tda = (int)($_SESSION['tienda_cod'] ?? 0); $nom = mb_substr(trim((string)$w['g_des']), 0, 25);
    $pdo = db();
    try {
        if (!q1('SELECT g_cod FROM t13tra WHERE g_cod = ?', [$cod]))   // la primera vegada, a la presència d'aquesta botiga (no atén: g_caj 0)
            ex("INSERT IGNORE INTO `$B`.t13tra (tienda, g_cod, g_des, g_tra, g_tpv, g_tie, g_caj, g_alta) VALUES (?,?,?,4,1,0,0,?)", [$tda, $cod, $nom, date('Y-m-d')]);
        $t = q1('SELECT g_cod, g_des, g_act, g_fec, g_hore FROM t13tra WHERE g_cod = ?', [$cod]);
        if (!$t) json_out(['error' => 'No se pudo anotar a ' . $nom . ' en esta tienda.'], 500);
        $pdo->beginTransaction();
        // 5.27 (l'usuari: «si se deja la hora final a 0, faltará despedirse»): fitxat d'un altre dia sense sortida → aquell dia queda amb sortida 00:00 i avui és una ENTRADA
        if (!empty($t['g_act']) && !empty($t['g_fec']) && substr((string)$t['g_fec'], 0, 10) !== date('Y-m-d')) {
            ex('INSERT INTO t60pres (g_cod, g_des, g_fec, g_hore, g_hors) VALUES (?,?,?,?,?)', [$cod, $nom, $t['g_fec'], $t['g_hore'], '00:00:00']);
            try { registre_tpv('presencia_sense_acomiadar', $cod . ' ' . $nom . ' (extern): no va fitxar la sortida del ' . substr((string)$t['g_fec'], 0, 10) . '; hora final 0, falta despedir-se'); } catch (Throwable $e) {}
            $t['g_act'] = 0;
        }
        if (empty($t['g_act'])) {
            ex('UPDATE t13tra SET g_act = 1, g_fec = ?, g_hore = ?, g_des = ? WHERE g_cod = ?', [date('Y-m-d'), date('H:i:s'), $nom, $cod]);
            $res = ['ok' => true, 'accion' => 'entrada', 'nombre' => $nom, 'hora' => date('H:i')];
        } else {
            if (!empty($t['g_fec'])) ex('INSERT INTO t60pres (g_cod, g_des, g_fec, g_hore, g_hors) VALUES (?,?,?,?,?)', [$cod, $nom, $t['g_fec'], $t['g_hore'], date('H:i:s')]);
            ex('UPDATE t13tra SET g_act = 0 WHERE g_cod = ?', [$cod]);
            $res = ['ok' => true, 'accion' => 'salida', 'nombre' => $nom, 'hora' => date('H:i'), 'desde' => substr((string)$t['g_hore'], 0, 5)];
        }
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('tpvweb ext_fichar: ' . $e->getMessage()); json_out(['error' => 'No se pudo fichar: ' . err_msg($e)], 500); }
    json_out($res);
}
if ($a === 'movs') {
    $zr = z_abierto(); $z = (int)($zr['num_z'] ?? 0);
    $r = resumen_z($z); $caja = round((float)($zr['tic_zant'] ?? 0) + $r['efe'] + $r['ent'] - $r['sal'], 2);
    json_out([
        'tipos' => q('SELECT g_cod c, g_des d, g_tip t, COALESCE(g_cli, 0) cli FROM t41tip WHERE g_sal = 1 AND g_tip IN (0,1,2) ORDER BY g_cod'),   // como el tpvwin: todos los que salen en el botón (2 = neutro, no mueve efectivo) · cli (2.93): «Demana client» → entrada: client, sortida: proveïdor
        'movs'  => q('SELECT g_hor h, g_des d, g_nom n, g_imp i, g_tip t, g_nomj j FROM t42mov WHERE g_numz = ? AND g_tip IN (0,1,2) AND g_cod IN (SELECT g_cod FROM t41tip WHERE g_sal = 1) ORDER BY g_hor DESC LIMIT 40', [$z]),
        'caja'  => $caja, 'z' => $z,
    ]);
}
// ---------- 2.93 (l'usuari): MOVIMENTS amb CLIENT (cobraments) o PROVEÏDOR (pagaments) ----------
// Els tipus amb «Demana client» (Tipus Moviments): ENTRADA → client de facturació, amb la seva fitxa d'albarans (no facturats) i factures
// (venciments) pendents: es marquen i es cobren com el cobrament d'albarans (albpag / venciment liquidat a la Subcompta Caixa de la botiga).
// Sense documents pendents, o SORTIDA → proveïdor: només el nom al moviment.
/** Documents pendents de cobrar d'un client: albarans no facturats (amb el que ja se n'ha cobrat) i venciments de factures pendents. */
/** 5.129: la botiga de cobrament d'un client de facturació = el número del començament de la Població de repartiment («2 FIGARO» → 2); sense número → null. */
function cob_botiga_pob(?string $pob): ?int { return preg_match('/^\s*(\d+)(\s|$)/u', (string)$pob, $m) ? (int)$m[1] : null; }
/** 5.156 (22/12/2026, l'usuari: «pagaments pide el proveedor; si hay albarán se paga, si no hay no se paga»): albarans de compra del proveïdor sense
 *  factura (albmc, fora la sèrie F de l'obrador) amb el que encara no s'ha pagat des de les caixes (tpw_albpagprov, a la base de l'Oficina). */
function mov_pagprov_taula(PDO $pd): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { $pd->query('SELECT 1 FROM tpw_albpagprov LIMIT 1'); return; } catch (Throwable $e) {}
    $pd->exec('CREATE TABLE tpw_albpagprov (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, `any` INT NOT NULL, alb_clave VARCHAR(20) NOT NULL, prov INT NOT NULL, imp DECIMAL(12,2) NOT NULL, fec DATETIME NOT NULL, tienda SMALLINT NULL, num_z INT NULL, caj INT NULL, KEY k1 (`any`, alb_clave))');
}
function mov_pend_prov(PDO $pd, int $prov): array {
    mov_pagprov_taula($pd); $o = []; $any = (int)date('Y');
    $st = $pd->prepare("SELECT a.`any`, a.alb_clave, a.alb_serie, a.alb_num, a.alb_fec, a.alb_pts, COALESCE((SELECT SUM(p.imp) FROM tpw_albpagprov p WHERE p.`any` = a.`any` AND p.alb_clave = a.alb_clave), 0) pag
                        FROM albmc a WHERE a.alb_cli = ? AND a.`any` >= ? AND COALESCE(a.alb_fact, '') = '' AND COALESCE(a.alb_serie, '') <> 'F' AND a.alb_pts > 0 ORDER BY a.alb_fec, a.alb_num");
    $st->execute([$prov, $any - 1]);
    foreach ($st->fetchAll() as $r) { $pen = round((float)$r['alb_pts'] - (float)$r['pag'], 2); if ($pen > 0.004)
        $o[] = ['id' => 'P|' . (int)$r['any'] . '|' . $r['alb_clave'], 'tip' => 'P', 'ref' => 'ALB ' . $r['alb_serie'] . '-' . $r['alb_num'], 'fec' => (string)$r['alb_fec'], 'pen' => $pen]; }
    return $o;
}
/** 5.158 (22/12/2026, l'usuari: «en facturas, si en Referència ponemos el número de la tienda (2, 5 Centelles), en los cobros de clientes de esa caja tendría de salir esa factura»):
 *  de les factures pendents (F|clavef|any|num), només les que tenen aquesta botiga al començament de la Referència (faccabc.alb_ref: «5», «5 CENTELLES»). */
function fac_docs_botiga(PDO $pd, array $docs, int $tie): array {
    $o = []; $st = $pd->prepare('SELECT alb_ref FROM faccabc WHERE alb_clave = ? AND `any` = ?');
    foreach ($docs as $d) { $p = explode('|', (string)$d['id']); if (count($p) < 4) continue;
        try { $st->execute([$p[1], (int)$p[2]]); $ref = (string)($st->fetch()['alb_ref'] ?? ''); } catch (Throwable $e) { $ref = ''; }
        if (cob_botiga_pob($ref) === $tie) $o[] = $d; }
    return $o;
}
/** 5.158: els clients de facturació amb alguna factura pendent d'aquesta botiga (per la llista de Cobros › FACTURES). [cli => 1] */
function fac_clients_botiga(string $B, int $tie): array {
    $o = [];
    try { foreach (q("SELECT DISTINCT f.alb_cli c, f.alb_ref r FROM ``.faccabc f JOIN ``.facrec v ON v.alb_clavef = f.alb_clave AND v.alb_any = f.`any`
                      WHERE COALESCE(v.alb_cta, '') = '' AND COALESCE(v.alb_rem, 0) = 0 AND v.alb_pts > 0 AND f.alb_ref IS NOT NULL") as $r) if (cob_botiga_pob((string)$r['r']) === $tie) $o[(int)$r['c']] = 1; }
    catch (Throwable $e) { error_log('tpvweb fac_clients_botiga: ' . $e->getMessage()); }
    return $o;
}
function mov_pendents(PDO $pd, int $cli): array {
    $o = []; $any = (int)date('Y');
    $st = $pd->prepare("SELECT a.`any`, a.alb_clave, a.alb_serie, a.alb_num, a.alb_fec, a.alb_pts, COALESCE((SELECT SUM(p.lin_can) FROM albpag p WHERE p.`any` = a.`any` AND p.lin_clave = a.alb_clave), 0) cob
                        FROM albcab a WHERE a.alb_cli = ? AND a.`any` >= ? AND COALESCE(a.alb_fact, '') = '' AND a.alb_pts > 0 ORDER BY a.alb_fec, a.alb_num");
    $st->execute([$cli, $any - 1]);
    foreach ($st->fetchAll() as $r) { $pen = round((float)$r['alb_pts'] - (float)$r['cob'], 2); if ($pen > 0.004)
        $o[] = ['id' => 'A|' . (int)$r['any'] . '|' . $r['alb_clave'], 'tip' => 'A', 'ref' => 'ALB ' . $r['alb_serie'] . '-' . $r['alb_num'], 'fec' => (string)$r['alb_fec'], 'pen' => $pen]; }
    try {
        $st = $pd->prepare("SELECT alb_clavef, alb_any, alb_num, alb_clave, alb_fec, alb_pts FROM facrec WHERE alb_cli = ? AND alb_clavef <> 'ACOMPTE' AND COALESCE(alb_cta, '') = '' AND COALESCE(alb_rem, 0) = 0 AND alb_pts > 0 ORDER BY alb_fec, alb_any, alb_num");
        $st->execute([$cli]);
        foreach ($st->fetchAll() as $r) $o[] = ['id' => 'F|' . $r['alb_clavef'] . '|' . (int)$r['alb_any'] . '|' . (int)$r['alb_num'], 'tip' => 'F', 'ref' => 'FRA ' . trim((string)$r['alb_clave']), 'fec' => (string)$r['alb_fec'], 'pen' => round((float)$r['alb_pts'], 2)];
    } catch (Throwable $e) { error_log('tpvweb mov_pendents facrec: ' . $e->getMessage()); }
    usort($o, fn($x, $y) => strcmp($x['fec'], $y['fec']));
    return $o;
}
// 5.159 (l'usuari: «si no hay ningún albarán ni ninguna factura por cobrar pendiente, no ha de salir en los letreros»): Cobros › hi ha albarans (A) / factures (F) per cobrar en aquesta botiga?
if ($a === 'cob_hi') {
    $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) json_out(['A' => 0, 'F' => 0]);
    $tie = (int)($_SESSION['tienda_cod'] ?? 0); $nA = 0;
    try { $cs = [];
        foreach (q("SELECT cli_cod c, cli_pob1 p FROM `  $('creTip').querySelectorAll('[data-k]').forEach(x => { x.classList.remove('on'); if (x.dataset.k !== 'T') x.hidden = true; });
  open('mCre');
  // 5.159 (l'usuari: «si no hay ningún albarán ni ninguna factura por cobrar pendiente, no ha de salir en los letreros»)
  api('cob_hi', '').then(r => { if (!r || r.error) return; $('creTip').querySelectorAll('[data-k]').forEach(x => { if (x.dataset.k !== 'T') x.hidden = !r[x.dataset.k]; }); }).catch(() => {});
}`.clients WHERE cli_baj IS NULL AND cli_cod > 0 AND COALESCE(cli_pob1, '') <> ''") as $r) if (cob_botiga_pob((string)$r['p']) === $tie) $cs[(int)$r['c']] = 1;
        if ($cs) foreach (q("SELECT a.alb_cli c FROM `  $('creTip').querySelectorAll('[data-k]').forEach(x => { x.classList.remove('on'); if (x.dataset.k !== 'T') x.hidden = true; });
  open('mCre');
  // 5.159 (l'usuari: «si no hay ningún albarán ni ninguna factura por cobrar pendiente, no ha de salir en los letreros»)
  api('cob_hi', '').then(r => { if (!r || r.error) return; $('creTip').querySelectorAll('[data-k]').forEach(x => { if (x.dataset.k !== 'T') x.hidden = !r[x.dataset.k]; }); }).catch(() => {});
}`.albcab a WHERE a.`any` >= ? AND COALESCE(a.alb_fact, '') = '' AND a.alb_pts > 0
                  AND a.alb_pts - COALESCE((SELECT SUM(p.lin_can) FROM `  $('creTip').querySelectorAll('[data-k]').forEach(x => { x.classList.remove('on'); if (x.dataset.k !== 'T') x.hidden = true; });
  open('mCre');
  // 5.159 (l'usuari: «si no hay ningún albarán ni ninguna factura por cobrar pendiente, no ha de salir en los letreros»)
  api('cob_hi', '').then(r => { if (!r || r.error) return; $('creTip').querySelectorAll('[data-k]').forEach(x => { if (x.dataset.k !== 'T') x.hidden = !r[x.dataset.k]; }); }).catch(() => {});
}`.albpag p WHERE p.`any` = a.`any` AND p.lin_clave = a.alb_clave), 0) > 0.004", [(int)date('Y') - 1]) as $r) if (isset($cs[(int)$r['c']])) { $nA = 1; break; }
    } catch (Throwable $e) { error_log('tpvweb cob_hi A: ' . $e->getMessage()); $nA = 1; }
    json_out(['A' => $nA, 'F' => fac_clients_botiga($B, $tie) ? 1 : 0]);
}
if ($a === 'mov_pend') {
    $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) json_out(['docs' => []]);
    if (!empty($_GET['prov'])) { try { json_out(['docs' => mov_pend_prov(pdo_mysql($B), (int)$_GET['prov'])]); } catch (Throwable $e) { error_log('tpvweb mov_pend prov: ' . $e->getMessage()); json_out(['docs' => []]); } }   // 5.156
    try { json_out(['docs' => mov_pendents(pdo_mysql($B), (int)($_GET['cli'] ?? 0))]); }
    catch (Throwable $e) { error_log('tpvweb mov_pend: ' . $e->getMessage()); json_out(['docs' => []]); }
}
if ($a === 'mover' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]);
    if (!$caj) json_out(['error' => 'Elige un cajero.'], 400);
    $tp = q1('SELECT g_cod, g_des, g_tip FROM t41tip WHERE g_cod = ? AND g_sal = 1 AND g_tip IN (0,1,2)', [(int)($in['tipo'] ?? 0)]);
    if (!$tp) json_out(['error' => 'Tipo de movimiento no válido.'], 400);
    $imp = round((float)($in['importe'] ?? 0), 2);
    if ($imp <= 0 || $imp > 100000) json_out(['error' => 'Importe no válido.'], 400);
    $txt = trim((string)($in['texto'] ?? ''));
    $encN = enc_doc($in['enc'] ?? ''); $encY = any_posat(); any_torna();   // DEVOLUCIÓ DE DINERS A COMPTE: sortida amb el nº d'encàrrec
    if ($encN && (int)$tp['g_tip'] !== 1) json_out(['error' => "El nº d'encàrrec només va amb un moviment de SORTIDA (tornar diners a compte)."], 400);
    // 2.93: client (cobrament, amb els seus documents) o proveïdor (pagament)
    $cliF = (int)($in['cli'] ?? 0); $prov = (int)($in['prov'] ?? 0); $docsSel = array_values(array_filter((array)($in['docs'] ?? []), 'is_string'));
    $nomcX = null; $pdB = null; $aplic = []; $refs = [];
    if ($cliF || $prov) {
        $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) json_out(['error' => 'Esta tienda no trabaja con la Oficina.'], 400);
        try {
            $pdB = pdo_mysql($B);
            $st = $cliF ? $pdB->prepare("SELECT COALESCE(NULLIF(TRIM(cli_raz), ''), cli_nom) n FROM clients WHERE cli_cod = ?")
                        : $pdB->prepare("SELECT COALESCE(NULLIF(TRIM(g_des), ''), g_nom) n FROM proveed WHERE g_cod = ?");
            $st->execute([$cliF ?: $prov]); $nomcX = trim((string)($st->fetch()['n'] ?? ''));
        } catch (Throwable $e) { error_log('tpvweb mover client: ' . $e->getMessage()); $nomcX = ''; }
        if ($nomcX === '') json_out(['error' => $cliF ? 'Cliente no encontrado.' : 'Proveedor no encontrado.'], 400);
        $nomcX = mb_substr($nomcX, 0, 30);
    }
    // 5.156: un pagament a proveïdor només amb albarans pendents marcats (sense albarà no es paga)
    $aplicP = [];
    if ($prov && (int)$tp['g_tip'] === 1) {
        if (!$docsSel) json_out(['error' => 'Marca l\'albarà que es paga. Sense albarà pendent no es pot pagar.'], 400);
        $pend = mov_pend_prov($pdB, $prov); $sel = array_values(array_filter($pend, fn($d) => in_array($d['id'], $docsSel, true)));
        if (!$sel) json_out(['error' => 'Els albarans marcats ja no estan pendents.'], 400);
        $totP = round(array_sum(array_column($sel, 'pen')), 2);
        if ($imp > $totP + 0.004) json_out(['error' => 'L\'import és més gran que el pendent dels albarans marcats (' . number_format($totP, 2, ',', '.') . ' €).'], 400);
        $resta = $imp; foreach ($sel as $d) { if ($resta <= 0.004) break; $p = round(min($d['pen'], $resta), 2); $resta = round($resta - $p, 2); $aplicP[] = [$d, $p]; $refs[] = $d['ref']; }
        $docsSel = [];
    }
    if ($docsSel) {
        if (!$cliF || (int)$tp['g_tip'] !== 0) json_out(['error' => 'Los albaranes y facturas solo se cobran con un movimiento de ENTRADA y un cliente.'], 400);
        $pend = mov_pendents($pdB, $cliF); $sel = array_values(array_filter($pend, fn($d) => in_array($d['id'], $docsSel, true)));
        if (!$sel) json_out(['error' => 'Los documentos marcados ya no están pendientes.'], 400);
        $totP = round(array_sum(array_column($sel, 'pen')), 2);
        if ($imp > $totP + 0.004) json_out(['error' => 'El importe es mayor que lo pendiente de los documentos marcados (' . number_format($totP, 2, ',', '.') . ' €).'], 400);
        $resta = $imp; foreach ($sel as $d) { if ($resta <= 0.004) break; $p = round(min($d['pen'], $resta), 2); $resta = round($resta - $p, 2); $aplic[] = [$d, $p]; $refs[] = $d['ref']; }   // els més antics primer
    }
    if ($txt === '' && $nomcX) $txt = ($cliF ? 'COB. ' : 'PAG. ') . ($refs ? implode(' ', array_map(fn($x) => preg_replace(['/^ALB /', '/^FRA /'], ['', 'F'], $x), $refs)) . ' · ' : '') . $nomcX;   // 2.94: números i nom
    if ($txt === '' && !$encN) json_out(['error' => 'Escribe una descripción.'], 400);
    $zr = z_abierto(); $z = (int)($zr['num_z'] ?? 0);
    if (!$z) json_out(['error' => 'No hay un Z abierto.'], 500);
    $r = resumen_z($z); $caja = round((float)($zr['tic_zant'] ?? 0) + $r['efe'] + $r['ent'] - $r['sal'], 2);
    if ((int)$tp['g_tip'] === 1 && $caja - $imp < 0) json_out(['error' => 'No hay suficiente efectivo en caja (' . number_format($caja, 2, ',', '.') . ' €).'], 400);
    $pdo = db(); $pdo->beginTransaction();
    try {
        $docM = null; $anyM = null; $cliM = null; $nomcM = null;
        if ($encN) {
            any_posa($encY); $encK = enc_codi($encN);          // 5.58: l'encàrrec pot ser de l'any passat
            $en = q1('SELECT tpv_doc, tpv_efe, tpv_tic, tpv_cli, tpv_nomc FROM t71enc WHERE tpv_doc = ? FOR UPDATE', [$encN]);
            if (!$en) throw new RuntimeException("No existeix l'encàrrec nº $encK.");
            if (trim((string)$en['tpv_tic']) !== '') throw new RuntimeException("L'encàrrec nº $encK ja està servit.");
            $efe = round((float)$en['tpv_efe'], 2);
            if ($efe <= 0) throw new RuntimeException("L'encàrrec nº $encK no té diners a compte.");
            if ($imp > $efe + 0.004) throw new RuntimeException("A l'encàrrec nº $encK només hi ha " . number_format($efe, 2, ',', '.') . ' € a compte.');
            $resta = round($efe - $imp, 2);
            ex('UPDATE t71enc SET tpv_efe = ? WHERE tpv_doc = ?', [$resta > 0 ? $resta : null, $encN]);
            $docM = $encN; $anyM = 'D'; $cliM = (int)$en['tpv_cli']; $nomcM = mb_substr((string)$en['tpv_nomc'], 0, 30);
            $txt = 'DEV. ENC. ' . $encK . ' ' . ($txt !== '' ? $txt : (string)$en['tpv_nomc']); any_torna();
        }
        if ($nomcX) $nomcM = $nomcX;                                  // 2.93: el client o el proveïdor, al moviment
        if ($aplicP) {                                                // 5.156: el que s'ha pagat de cada albarà de compra
            if (!$pdB->inTransaction()) $pdB->beginTransaction();
            $ip = $pdB->prepare('INSERT INTO tpw_albpagprov (`any`, alb_clave, prov, imp, fec, tienda, num_z, caj) VALUES (?,?,?,?,?,?,?,?)');
            foreach ($aplicP as [$d, $p]) { [, $ya, $kc] = explode('|', $d['id'], 3); $ip->execute([(int)$ya, $kc, $prov, $p, date('Y-m-d H:i:s'), (int)($_SESSION['tienda_cod'] ?? 0), $z, (int)$caj['g_cod']]); }
        }
        if ($aplic) {                                                 // 2.93: cobrament dels documents marcats (a l'Oficina)
            require_once __DIR__ . '/inc/albara_tpv.php';
            $cta = trim((string)(albt_q1($pdB, 'SELECT em_cta FROM t49ten WHERE em_cod = ?', [(int)($_SESSION['tienda_cod'] ?? 0)])['em_cta'] ?? ''));
            albt_cob_taula($pdB);                                     // 2.98: abans de la transacció (CREATE fa commit)
            $pdB->beginTransaction();
            albt_aplica_docs($pdB, $aplic, $cta, $cliF, (int)($_SESSION['tienda_cod'] ?? 0));   // 2.99: el mateix que fa Crèdit (inc/albara_tpv.php)
        }
        ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_any) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
           [$z, $docM, date('Y-m-d'), date('G:i'), (int)$tp['g_cod'], mb_substr((string)$tp['g_des'], 0, 20), mb_substr($txt, 0, 30), $imp, $cliM, $nomcM, (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 20), (int)$tp['g_tip'], $anyM]);
        $pdo->commit();
        if ($pdB && $pdB->inTransaction()) $pdB->commit();
        if ($aplic) registre_tpv('mov_cobra', mb_substr($txt, 0, 120) . ' · ' . number_format($imp, 2, ',', '.'), (int)$caj['g_cod']);
    } catch (RuntimeException $e) { $pdo->rollBack(); if ($pdB && $pdB->inTransaction()) $pdB->rollBack(); json_out(['error' => $e->getMessage()], 400);
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); if ($pdB && $pdB->inTransaction()) $pdB->rollBack(); error_log('tpvweb mover: ' . $e->getMessage()); json_out(['error' => 'No se pudo grabar el movimiento: ' . err_msg($e)], 500); }
    json_out(['ok' => true, 'caja' => round($caja + ((int)$tp['g_tip'] === 1 ? -$imp : ((int)$tp['g_tip'] === 0 ? $imp : 0)), 2)]);
}
// ---------- PARKING: tickets aparcados (T22PCAB / T22PLIN) ----------
// 4.33 (08/12/2026, l'usuari: «un cafè amb llet, llet calenta i sacarina, taula 5, que és el tiquet que s'ha aparcat»): en aparcar, el que s'ha de preparar
// surt a la tauleta, PDA o mòbil de Treballs a fer (erpweb/inc/treballs.php). Sense cap aparell que ho rebi, aparcar és com sempre.
if ($a === 'feina') {
    try { if (($B = feina_base()) !== '' && tb_com_actiu($B, (int)($_SESSION['tienda_cod'] ?? 0))) { tb_taules($B);
        // 4.34: els llocs de preparació d'aquesta botiga (cafeteria, cuina...), les condicions i a quin lloc es demana cada article
        $ll = tb_com_llocs($B, (int)($_SESSION['tienda_cod'] ?? 0)); $cond = []; $ids = array_slice(array_filter(array_map('intval', explode(',', (string)($_GET['arts'] ?? '')))), 0, 300);
        foreach (q("SELECT g_des, g_prep FROM {$B}gcond ORDER BY COALESCE(NULLIF(g_ord, 0), 9999), g_cod") as $x) $cond[] = ['p' => (int)$x['g_prep'], 't' => trim(str_replace(',', ' ', (string)$x['g_des']))];   // la coma separa les condicions
        // 4.37: tot=1 → tots els articles que es preparen (la Caixa s'ho guarda); -1 = el lloc s'ha de triar
        $arts = !empty($_GET['tot']) ? tb_com_mapa($B, $ll) : array_filter(tb_com_mapa($B, $ll, $ids), fn($p) => $p > 0);
        json_out(['act' => $ll ? 1 : 0, 'llocs' => array_map(fn($c, $n) => ['c' => $c, 'n' => $n], array_keys($ll), array_values($ll)), 'cond' => $cond, 'arts' => (object)$arts,
                  'notes' => array_column($cond, 't'), 'no' => [], 'v' => strtok(VERSION, ' ')]); }   // notes i no: per a una Caixa que encara té oberta la pantalla de la 4.33
    } catch (Throwable $e) { error_log('tpvweb feina: ' . $e->getMessage()); }
    json_out(['act' => 0, 'v' => strtok(VERSION, ' ')]);   // 4.41: v = la versió del programa
}
// 4.37: el tiquet EN CURS cap a la tauleta de cafeteria o cuina, a mesura que es marquen els articles (inc/treballs.php, tb_com_viva)
if ($a === 'feina_viva' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
    try { if (($B = feina_base()) === '') json_out(['error' => 'Sin Oficina.']); json_out(['ok' => true] + feina_viva($B, $in)); }
    catch (Throwable $e) { error_log('tpvweb feina_viva: ' . $e->getMessage()); json_out(['error' => 'No se ha podido enviar a preparar.']); }
}
function feina_viva(string $B, array $v, int $z = 0, int $doc = 0, int $viu = 0): array {
    $s = fn($k) => is_string($v[$k] ?? null) ? $v[$k] : '';
    $r = tb_com_viva($B, (int)($_SESSION['tienda_cod'] ?? 0), $s('lot'), array_slice(is_array($v['ls'] ?? null) ? $v['ls'] : [], 0, 200), $s('taula'), $s('de'), $z, $doc, $viu, $s('nom'));
    // 4.39: cobrament parcial: el que ja era a la tauleta agafa el número del tiquet que es cobra
    if ($doc > 0 && !$viu) foreach (array_slice(is_array($v['ant'] ?? null) ? $v['ant'] : [], 0, 20) as $l) if (is_string($l) && preg_match('/^[0-9a-f]{12}$/', $l)) ex("UPDATE {$B}treball_com SET z = ?, doc = ?, viu = 0 WHERE lot = ? AND tie = ? AND doc = 0", [$z, $doc, $l, (int)($_SESSION['tienda_cod'] ?? 0)]);
    return $r;
}
/** El que hi ha en un tiquet aparcat: [article => quantitat]. */
function parking_quant(int $z, int $doc): array { $o = []; foreach (q('SELECT tpv_art a, SUM(tpv_can) n FROM t22plin WHERE tpv_z = ? AND tpv_doc = ? GROUP BY tpv_art', [$z, $doc]) as $r) $o[(int)$r['a']] = (float)$r['n']; return $o; }
if ($a === 'parking') {
    $taules = [];
    try { if (($B = feina_base()) !== '') { $np = [];
        foreach (q("SELECT * FROM {$B}treball_com WHERE tie = ? AND viu = 1 ORDER BY id", [(int)($_SESSION['tienda_cod'] ?? 0)]) as $x) {
            $k = $x['z'] . '|' . $x['doc']; $taules[$k] ??= ['taula' => '', 'prep' => []]; if ((string)$x['taula'] !== '') $taules[$k]['taula'] = (string)$x['taula']; if ($x['estat'] === 'A') continue;
            $np = $np ?: tb_prep($B); $po = (int)($x['pos'] ?? 0); $taules[$k]['prep'][$po] ??= ['n' => $np[$po] ?? '', 'f' => 0]; if ($x['estat'] !== 'F') $taules[$k]['prep'][$po]['f']++; } } } catch (Throwable $e) {}   // encara no hi ha la taula
    json_out(array_map(fn($x) => $x + ['taula' => (string)($taules[$x['z'] . '|' . $x['doc']]['taula'] ?? ''), 'prep' => array_values($taules[$x['z'] . '|' . $x['doc']]['prep'] ?? [])], q('SELECT c.tpv_z z, c.tpv_doc doc, c.tpv_hor h, c.tpv_fec f, c.tpv_nom n, c.tpv_cli cli, c.tpv_tot t, c.tpv_ser tar, (SELECT COUNT(*) FROM t22plin l WHERE l.tpv_z = c.tpv_z AND l.tpv_doc = c.tpv_doc) nl FROM t22pcab c ORDER BY c.tpv_z DESC, c.tpv_doc DESC LIMIT 60')));
}
if ($a === 'parking_ver') {
    $z = (int)($_GET['z'] ?? 0); $d = (int)($_GET['doc'] ?? 0);
    $c = q1('SELECT tpv_cli, tpv_ser, tpv_tot FROM t22pcab WHERE tpv_z = ? AND tpv_doc = ?', [$z, $d]);
    if (!$c) json_out(['error' => 'Ticket no encontrado (quizá ya se cobró).'], 404);
    $cn = $c['tpv_cli'] ? q1('SELECT cli_cod c, cli_nom n, cli_tarf t FROM t12cli WHERE cli_cod = ?', [(int)$c['tpv_cli']]) : null;
    $fe = ['taula' => '', 'nom' => '', 'env' => []]; try { if (($B = feina_base()) !== '') $fe = tb_com_tiquet($B, (int)($_SESSION['tienda_cod'] ?? 0), $z, $d); } catch (Throwable $e) {}
    $pe = park_enc_llegeix($z, $d);   // 5.149: l'encàrrec d'on ve
    json_out(['enc' => $pe, 'taula' => $fe['taula'], 'nom' => $fe['nom'], 'env' => (object)$fe['env'], 'cli' => $cn, 'tar' => max(1, (int)$c['tpv_ser']), 'lineas' => q('SELECT tpv_art art, tpv_des d, tpv_can can, tpv_pre pre, tpv_ser tar FROM t22plin WHERE tpv_z = ? AND tpv_doc = ? ORDER BY tpv_num', [$z, $d])]);
}
if ($a === 'aparcar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    if (empty($in['lineas']) || !is_array($in['lineas'])) json_out(['error' => 'El ticket está vacío.'], 400);
    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]); if (!$caj) json_out(['error' => 'Elige un cajero.'], 400);
    $cliId = !empty($in['cliente']) ? (int)$in['cliente'] : null;
    if ($cliId && !q1('SELECT 1 x FROM t12cli WHERE cli_cod = ?', [$cliId])) json_out(['error' => 'Cliente no encontrado.'], 400);
    $zr = z_abierto(); $z = (int)($zr['num_z'] ?? 0); if (!$z) json_out(['error' => 'No hay un Z abierto.'], 500);
    $ls = []; $tot = 0.0;
    foreach ($in['lineas'] as $i => $l) {
        $art = q1('SELECT art_cod, art_des, art_cai, art_ven FROM t11art WHERE art_cod = ?', [(int)($l['art'] ?? 0)]);
        $can = round((float)($l['can'] ?? 0), 3); $pre = round((float)($l['pre'] ?? 0), 4);
        if (!$art || $can == 0.0 || abs($can) > 9999 || $pre < 0) json_out(['error' => 'Línea ' . ($i + 1) . ' no válida.'], 400);
        $imp = round($can * $pre, 2); $tot += $imp; $ls[] = [$art, $can, $pre, $imp, max(1, (int)($l['tar'] ?? 1))];
    }
    $tot = round($tot, 2); $tarT = (string)max(1, (int)($in['tarifa'] ?? 1));
    $jaP = !empty($in['parcial']) && !empty($in['reemplaza']['doc']) ? parking_quant((int)($in['reemplaza']['z'] ?? 0), (int)$in['reemplaza']['doc']) : [];   // 4.36
    $hms = date('H:i:s'); $tur = torn_hora($hms);
    $pdo = db();
    for ($try = 0; $try < 5; $try++) {
        $pdo->beginTransaction();
        try {
            $doc = (int)(q1('SELECT MAX(tpv_doc) m FROM t22pcab WHERE tpv_z = ?', [$z])['m'] ?? 0) + 1;
            ex('INSERT INTO t22pcab (tpv_z, tpv_doc, tpv_fec, tpv_ser, tpv_cai, tpv_nom, tpv_cli, tpv_hor, tpv_tot, tpv_efe, tpv_can, tpv_cob, tpv_ten, tpv_win, tpv_tur) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
               [$z, $doc, date('Y-m-d'), $tarT, (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 20), $cliId, date('G:i'), $tot, 0, 0, null, 'A', term_nom(), $tur]);
            foreach ($ls as $k => [$art, $can, $pre, $imp, $tar])
                ex('INSERT INTO t22plin (tpv_z, tpv_doc, tpv_num, tpv_ser, tpv_fec, tpv_art, tpv_des, tpv_can, tpv_pre, tpv_imp, tpv_cai, tpv_cli, tpv_hor, tpv_gru, tpv_gcai, tpv_ten, tpv_term, tpv_tur) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$z, $doc, $k + 1, (string)$tar, date('Y-m-d'), (int)$art['art_cod'], mb_substr((string)$art['art_des'], 0, 30), $can, $pre, $imp, (int)$caj['g_cod'], $cliId, date('G:i'), $art['art_ven'], $art['art_cai'], 'A', (int)(term_actual()['ter_cod'] ?? 0) ?: null, $tur]);
            // si venía de un ticket ya aparcado, se sustituye por esta versión
            if (!empty($in['reemplaza']['doc'])) { $rz = (int)($in['reemplaza']['z'] ?? 0); $rd = (int)$in['reemplaza']['doc']; ex('DELETE FROM t22plin WHERE tpv_z = ? AND tpv_doc = ?', [$rz, $rd]); ex('DELETE FROM t22pcab WHERE tpv_z = ? AND tpv_doc = ?', [$rz, $rd]); }
            $pdo->commit();
            // 5.149 (22/12/2026, l'usuari: «el encargo se pasó a ticket, se puso en parking, se cobró… y en encargos ha quedado pendiente de recoger»):
            //   el tiquet aparcat recorda de quin encàrrec ve; en recuperar-lo torna a ser la recollida de l'encàrrec i en cobrar-lo es marca recollit
            park_enc_desa($z, $doc, is_array($in['enc'] ?? null) ? $in['enc'] : null, !empty($in['parcial']), !empty($in['reemplaza']['doc']) ? [(int)($in['reemplaza']['z'] ?? 0), (int)$in['reemplaza']['doc']] : null);
            $env = 0; $feErr = 0;   // el tiquet ja està aparcat: si l'enviament falla, només s'avisa
            try { $tie = (int)($_SESSION['tienda_cod'] ?? 0); $fei = array_filter((array)($in['feina'] ?? []), 'is_array');
                if (($B = feina_base()) !== '' && tb_com_actiu($B, $tie)) {
                    // 4.36: cobrament parcial: el que queda aparcat i encara no s'havia demanat es prepara ara, com el que es cobra
                    $viv = is_array($in['viva'] ?? null) ? $in['viva'] : null;   // 4.37: el que ja ha anat sortint a la tauleta mentre es feia el tiquet
                    if (!empty($in['parcial']) && !$viv) $fei = tb_com_auto($B, $tie, array_map(fn($k, $x) => ['art' => (int)$x[0]['art_cod'], 'can' => $x[1], 'nota' => is_string($in['prep'][$k]['n'] ?? null) ? $in['prep'][$k]['n'] : ''], array_keys($ls), $ls), $jaP);
                    $qa = []; $na = []; foreach ($ls as $x) { $ka = (int)$x[0]['art_cod']; $qa[$ka] = round(($qa[$ka] ?? 0) + $x[1], 3); $na[$ka] = trim((string)$x[0]['art_des']); }
                    $env = tb_com_aparca($B, $tie, $z, $doc, !empty($in['reemplaza']['doc']) ? [(int)($in['reemplaza']['z'] ?? 0), (int)$in['reemplaza']['doc']] : null, $qa, $na,
                        $fei, (string)($in['taula'] ?? ''), trim((string)$caj['g_des']), !empty($in['parcial']));
                    if ($viv && (empty($in['parcial']) ? feina_viva($B, $viv, $z, $doc, 1) : feina_viva($B, $viv))['no']) $feErr = 1;
                }
                if ($env < count($fei)) $feErr = 1;   // 4.34: alguna línia no té cap aparell que la rebi
            } catch (Throwable $e) { $feErr = 1; error_log('tpvweb feina: ' . $e->getMessage()); }
            json_out(['ok' => true, 'doc' => $doc, 'total' => $tot, 'env' => $env, 'feErr' => $feErr]);
        } catch (PDOException $e) {
            $pdo->rollBack();
            if (!in_array((string)($e->errorInfo[0] ?? $e->getCode()), ['23000', '40001'], true) || $try === 4) json_out(['error' => 'No se pudo aparcar: ' . err_msg($e)], 500);
            usleep(random_int(20000, 120000));
        }
    }
}
// 5.57.1 (16/12/2026, l'usuari: «iluminamos tres parkings y los pasamos a ticket: juntar varios parkings en un solo ticket»): els aparcats marcats passen tots
// a un número NOU, en una sola transacció (una altra caixa que en tingués un d'obert no pot cobrar el junt com si fos el seu: li diu que ja no hi és).
// La Caixa obre després aquest, com qualsevol altre. Si algun ja s'ha cobrat, no es toca res.
if ($a === 'parking_junta' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $ts = []; foreach (array_slice(is_array($in['t'] ?? null) ? $in['t'] : [], 0, 60) as $x) if (is_array($x) && (int)($x['doc'] ?? 0) > 0) $ts[(int)($x['z'] ?? 0) . '|' . (int)$x['doc']] = [(int)($x['z'] ?? 0), (int)$x['doc']];
    if (count($ts) < 2) json_out(['error' => 'Marca al menos dos tickets.'], 400);
    ksort($ts, SORT_NATURAL); $ts = array_values($ts); $z = $ts[0][0]; $d = 0; $pdo = db(); $pdo->beginTransaction();
    try {
        $cli = [];
        foreach ($ts as [$tz, $td]) {
            $c = q1('SELECT tpv_cli FROM t22pcab WHERE tpv_z = ? AND tpv_doc = ? FOR UPDATE', [$tz, $td]);
            if (!$c) throw new RuntimeException('El ticket aparcado nº ' . $td . ' ya se cobró o se eliminó. No se ha juntado ninguno.');
            if ((int)$c['tpv_cli'] > 0) $cli[(int)$c['tpv_cli']] = 1;
        }
        if (count($cli) > 1) throw new RuntimeException('Son de clientes diferentes: no se pueden juntar.');
        $cli = $cli ? (int)array_key_first($cli) : null; $n = 0; $d = (int)(q1('SELECT MAX(tpv_doc) m FROM t22pcab WHERE tpv_z = ?', [$z])['m'] ?? 0) + 1;
        foreach ($ts as $i => [$tz, $td]) {
            foreach (q('SELECT tpv_num FROM t22plin WHERE tpv_z = ? AND tpv_doc = ? ORDER BY tpv_num', [$tz, $td]) as $l) ex('UPDATE t22plin SET tpv_z = ?, tpv_doc = ?, tpv_num = ? WHERE tpv_z = ? AND tpv_doc = ? AND tpv_num = ?', [$z, $d, ++$n, $tz, $td, (int)$l['tpv_num']]);
            if ($i) ex('DELETE FROM t22pcab WHERE tpv_z = ? AND tpv_doc = ?', [$tz, $td]); else ex('UPDATE t22pcab SET tpv_doc = ? WHERE tpv_z = ? AND tpv_doc = ?', [$d, $tz, $td]);
        }
        ex('UPDATE t22plin SET tpv_cli = ? WHERE tpv_z = ? AND tpv_doc = ?', [$cli, $z, $d]);
        ex('UPDATE t22pcab SET tpv_cli = ?, tpv_tot = ? WHERE tpv_z = ? AND tpv_doc = ?', [$cli, round((float)(q1('SELECT SUM(tpv_imp) t FROM t22plin WHERE tpv_z = ? AND tpv_doc = ?', [$z, $d])['t'] ?? 0), 2), $z, $d]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof RuntimeException && !$e instanceof PDOException) json_out(['error' => $e->getMessage()], 409);
        error_log('tpvweb parking_junta: ' . $e->getMessage()); json_out(['error' => 'No se han podido juntar: ' . err_msg($e)], 500);
    }
    $feErr = 0;   // el que s'està preparant (cafeteria, cuina) segueix el tiquet junt
    try { if (($B = feina_base()) !== '') { $tie = (int)($_SESSION['tienda_cod'] ?? 0); tb_taules($B); ex("UPDATE {$B}treball_com SET viu = 0, z = 0, doc = 0 WHERE tie = ? AND z = ? AND doc = ? AND viu = 1", [$tie, $z, $d]); foreach ($ts as [$tz, $td]) ex("UPDATE {$B}treball_com SET z = ?, doc = ? WHERE tie = ? AND z = ? AND doc = ? AND viu = 1", [$z, $d, $tie, $tz, $td]); } }
    catch (Throwable $e) { $feErr = 1; error_log('tpvweb parking_junta feina: ' . $e->getMessage()); }
    json_out(['ok' => true, 'z' => $z, 'doc' => $d, 'n' => count($ts), 'feErr' => $feErr]);
}
if ($a === 'parking_borrar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
    // 5.69 (18/12/2026, l'usuari: «al eliminar un ticket que estaba aparcado, has de pedir la contraseña de la dependienta»): la contrasenya
    // de la dependenta que hi ha a la caixa (la Clau de la seva fitxa) o la llave maestra, com els altres esborrats (norma 2.513)
    $clau = trim((string)($in['clave'] ?? ''));
    if (freno_bloqueado('cod') && !desbloquear_maestra($clau)) json_out(['error' => 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.'], 429);
    if (!es_maestra($clau)) {
        $t = q1('SELECT g_cod, g_des, g_cla FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [(int)($in['cajero'] ?? 0)]);
        if (!$t) json_out(['error' => 'Elige primero la dependienta.'], 400);
        $code = trim((string)($t['g_cla'] ?? ''));
        if (directa_oficina() && ($B = base_empresa()) !== '') { try { $w = q1("SELECT g_cla FROM `$B`.trabajo WHERE g_cod = ?", [(int)$t['g_cod']]); if ($w) $code = trim((string)$w['g_cla']); } catch (Throwable $e) {} }
        if ($code === '') json_out(['error' => $t['g_des'] . ' no tiene contraseña: ponla en la Oficina (Treballadors › Dades › Clau).'], 403);
        if (!preg_match('/^\d{4,9}$/', $clau) || !seg_clau_treb((int)$t['g_cod'], $code, $clau)) { freno_fallo('cod'); usleep(700000); json_out(['error' => 'Contraseña incorrecta.'], 403); }
    }
    ex('DELETE FROM t22plin WHERE tpv_z = ? AND tpv_doc = ?', [(int)($in['z'] ?? 0), (int)($in['doc'] ?? 0)]);
    ex('DELETE FROM t22pcab WHERE tpv_z = ? AND tpv_doc = ?', [(int)($in['z'] ?? 0), (int)($in['doc'] ?? 0)]);
    if (($B = feina_base()) !== '') tb_com_tanca($B, (int)($_SESSION['tienda_cod'] ?? 0), (int)($in['z'] ?? 0), (int)($in['doc'] ?? 0), true);
    json_out(['ok' => true]);
}

/** 4.56 (l'usuari: «si es un cobro de crédito o tiquets ya hechos, se cuadra con un movimiento de caja en negativo, como una salida, CashDro en
 *  comentario»): els cèntims que el CashDro ha arrodonit en cobrar un deute surten de la caixa amb un moviment de SORTIDA (el tipus de sortida
 *  que es digui CASHDRO o REDONDEO, si n'hi ha; si no, el primer). Torna false si la botiga no té cap tipus de sortida. */
function cd_arrod_mov(int $z, float $arr, string $ref, array $caj, ?int $cli, string $nomC): bool {
    $tp = q1("SELECT g_cod, g_des FROM t41tip WHERE g_sal = 1 AND g_tip = 1 ORDER BY UPPER(g_des) LIKE '%CASHDRO%' DESC, (UPPER(g_des) LIKE '%REDON%' OR UPPER(g_des) LIKE '%ARRODON%') DESC, g_cod LIMIT 1");
    if (!$tp) return false;
    ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
       [$z, null, date('Y-m-d'), date('G:i'), (int)$tp['g_cod'], mb_substr((string)$tp['g_des'], 0, 20), mb_substr('CASHDRO REDONDEO ' . $ref, 0, 30), round($arr, 2),
        $cli, $nomC !== '' ? mb_substr($nomC, 0, 30) : null, (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 20), 1]);
    return true;
}
// ---------- CRÈDIT: cobrar lo fiado a clientes (T44CRE) ----------
if ($a === 'cred_clientes') {
    json_out(['clientes' => q('SELECT g_cli c, g_nomc n, SUM(g_sal) s, COUNT(*) k FROM ' . tcre() . " WHERE g_pag IS NULL OR g_pag <> 'C' GROUP BY g_cli, g_nomc ORDER BY g_nomc"),
              // 5.95 (20/12/2026, l'usuari: «en cobro tickets falta el datáfono»): també les formes de cobrament dels tiquets (k = 1: Targeta...), menys el crèdit i el «tiquet a 0»
              'tipos' => array_values(array_filter(q('SELECT g_cod c, g_des d, g_tip t, g_cobt k FROM t41tip WHERE g_cob = 1 OR (g_cobt = 1 AND g_cod <> 1 AND COALESCE(g_val, 0) <> 1) ORDER BY g_des'), fn($x) => !(int)$x['k'] || !preg_match('/^\s*cr[eéè]dit/iu', (string)$x['d'])))]);
}
if ($a === 'cred_lista') {
    $c = (int)($_GET['c'] ?? 0); $n = (string)($_GET['n'] ?? '');
    json_out(q('SELECT g_numz z, g_doc d, g_any y, g_fec f, g_nom t, g_tot tot, g_sal s FROM ' . tcre() . " WHERE (g_pag IS NULL OR g_pag <> 'C') AND g_cli = ? AND COALESCE(g_nomc, '') = ? ORDER BY g_fec, g_doc", [$c, $n]));
}
if ($a === 'cred_cobrar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]); if (!$caj) json_out(['error' => 'Elige un cajero.'], 400);
    $tp = q1('SELECT g_cod, g_des, g_tip, g_cobt FROM t41tip WHERE g_cod = ? AND (g_cob = 1 OR (g_cobt = 1 AND g_cod <> 1 AND COALESCE(g_val, 0) <> 1))', [(int)($in['tipo'] ?? 0)]); if (!$tp) json_out(['error' => 'Forma de cobro no válida.'], 400);
    $items = is_array($in['items'] ?? null) ? $in['items'] : []; if (!$items) json_out(['error' => 'Marca qué tickets se cobran.'], 400);
    $pagar = round((float)($in['importe'] ?? 0), 2); if ($pagar <= 0) json_out(['error' => 'Importe no válido.'], 400);
    // 4.54: en efectiu amb el CashDro, el client ha pagat l'import arrodonit a 5 cèntims a la baixa: el deute queda pagat sencer i el
    // moviment de caixa (el més gran) porta el que ha entrat de debò
    $arr = (int)$tp['g_tip'] === 0 ? round((float)($in['arrod5'] ?? 0), 2) : 0.0; if ($arr < 0 || $arr > 0.04) $arr = 0.0;
    $zr = z_abierto(); $z = (int)($zr['num_z'] ?? 0); if (!$z) json_out(['error' => 'No hay un Z abierto.'], 500);
    $pdo = db(); $rest = $pagar; $cobrado = 0.0; $cliId = null; $cnt = 0; $movs = [];
    try {
        $pdo->beginTransaction();
        foreach ($items as $it) {
            if ($rest <= 0.004) break;
            $fIt = preg_match('/^\d{4}-\d{2}-\d{2}$/', substr((string)($it['f'] ?? ''), 0, 10)) ? substr((string)$it['f'], 0, 10) : '';   // 5.58: també la data (Z i tiquets es repeteixen cada any)
            $cr = q1('SELECT * FROM ' . tcre() . " WHERE g_numz = ? AND g_doc = ? AND g_any = ? AND (g_pag IS NULL OR g_pag <> 'C')" . ($fIt !== '' ? ' AND g_fec = ?' : ''), array_merge([(int)($it['z'] ?? 0), (int)($it['d'] ?? 0), (string)($it['y'] ?? '')], $fIt !== '' ? [$fIt] : []));
            if (!$cr) throw new RuntimeException('Un crédito marcado ya estaba cobrado. Recarga la lista.');
            if ($cliId !== null && (int)$cr['g_cli'] !== $cliId) throw new RuntimeException('No se pueden cobrar créditos de clientes distintos a la vez.');
            $cliId = (int)$cr['g_cli'];
            $sal = round((float)$cr['g_sal'], 2); $wF = $cr['g_fec'] !== null ? ' AND g_fec = ?' : ''; $pF = $wF !== '' ? [$cr['g_fec']] : [];
            if ($sal <= $rest + 0.004) { $parte = $sal; ex('UPDATE ' . tcre() . " SET g_pag = 'C' WHERE g_numz = ? AND g_doc = ? AND g_any = ?" . $wF, array_merge([$cr['g_numz'], $cr['g_doc'], $cr['g_any']], $pF)); }
            else { $parte = $rest; ex('UPDATE ' . tcre() . ' SET g_sal = ? WHERE g_numz = ? AND g_doc = ? AND g_any = ?' . $wF, array_merge([round($sal - $rest, 2), $cr['g_numz'], $cr['g_doc'], $cr['g_any']], $pF)); }
            $rest = round($rest - $parte, 2); $cobrado = round($cobrado + $parte, 2); $cnt++;
            $tipMov = (int)$tp['g_tip'] === 1 || ((int)$tp['g_cobt'] === 1 && empty($in['efec'])) ? 2 : (int)$tp['g_tip'];       // si "resta", pasa a neutro (como el original) · 5.95: la targeta també (no és efectiu del calaix)
            $movs[] = [$z, (int)$cr['g_doc'], date('Y-m-d'), date('G:i'), (int)$tp['g_cod'], mb_substr((string)$tp['g_des'], 0, 20), mb_substr(fecha_es($cr['g_fec']) . ' Z ' . (int)$cr['g_numz'] . ' TIQ. ' . (int)$cr['g_doc'], 0, 30), $parte, $cliId, $cr['g_nomc'], (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 20), $tipMov, 'C', $cr['g_tra']];
        }
        if ($cnt === 0) throw new RuntimeException('Nada que cobrar.');
        if ($arr > 0 && !cd_arrod_mov($z, $arr, 'TIQ. ' . implode(',', array_map(fn($m) => $m[1], $movs)), $caj, $cliId, (string)$movs[0][9])) {   // sense cap tipus de sortida: es treu del moviment més gran
            $kM = 0; foreach ($movs as $k => $m) if ($m[7] > $movs[$kM][7]) $kM = $k; if ($movs[$kM][7] > $arr) $movs[$kM][7] = round($movs[$kM][7] - $arr, 2); else $arr = 0.0;
        }
        foreach ($movs as $m) ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_pag, g_tra) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $m);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); json_out(['error' => err_msg($e)], 400); }
    if ($cliId) cli_varis_revisa($cliId);                 // un VARIS que ja no deu res deixa de sortir a clients
    json_out(['ok' => true, 'cobrado' => $cobrado, 'cambio' => round($pagar - $cobrado, 2), 'z' => $z, 'arrod' => $arr]);
}
// ---------- 2.99 (l'usuari): COBROS (abans Crèdit) com Cobraments i Pagaments: TIQUETS (el fiat de la botiga, cred_*), ALBARANS i
// FACTURES del client de facturació de l'Oficina (els pendents de mov_pendents). Es cobren amb les formes dels albarans (albara_formes):
// EFECTIU → moviment FACTURACIÓ i subcompta de caixa de la botiga; les altres → el seu moviment i la seva subcompta de la fitxa de la botiga.
// 3.01 (l'usuari): en obrir la cerca de client de Cobros › TIQUETS surten ja els clients de la botiga que DEUEN (amb el saldo), per tocar-los.
if ($a === 'cred_mati' || $a === 'cred_mati_fet') {   // 5.57.7: pregunta del matí a l'encarregada (inc/credits_mati.php)
    require_once __DIR__ . '/inc/credits_mati.php';
    if ($a === 'cred_mati_fet') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Método no válido.'], 405);
        csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
        registre_tpv('credits_mati', !empty($in['imp']) ? 'impresos' : 'ha dit que no', (int)($in['t'] ?? 0) ?: null);
        json_out(['ok' => true]);
    }
    if (!cm_encarregada((int)($_GET['t'] ?? 0))) json_out(['enc' => 0]);
    if (cm_fet()) json_out(['enc' => 1, 'fet' => 1]);
    $l = cm_llista(); json_out(['enc' => 1, 'fet' => 0, 'n' => count($l), 's' => round(array_sum(array_column($l, 's')), 2)]);
}
if ($a === 'cob_deutors') {
    // 5.20 (l'usuari: «si ponemos un número, ¿lo buscará por teléfono?»): també els telèfons, per trobar-los a l'instant a Cobros
    // 5.23 (l'usuari: «en la búsqueda de clientes en tickets para cobrar no salen los nombres varios»): un client (p. ex. VARIOS) amb
    //   crèdits a noms diferents (g_nomc) = una fitxa per nom (nc = el nom, per cobrar només els seus); també els crèdits sense client (g_cli 0)
    $rs = q('SELECT COALESCE(r.g_cli, 0) c, COALESCE(r.g_nomc, \'\') nc, MAX(k.cli_nom) kn, SUM(r.g_sal) s, COUNT(*) k, MAX(CONCAT(COALESCE(k.cli_te1, \'\'), \'|\', COALESCE(k.cli_te2, \'\'), \'|\', COALESCE(k.cli_te3, \'\'))) tel FROM ' . tcre() . " r LEFT JOIN t12cli k ON k.cli_cod = r.g_cli
           WHERE (r.g_pag IS NULL OR r.g_pag <> 'C') AND COALESCE(r.g_sal, 0) > 0 GROUP BY COALESCE(r.g_cli, 0), COALESCE(r.g_nomc, '') LIMIT 2000");
    $per = []; foreach ($rs as $r) $per[(int)$r['c']][] = $r;
    $out = [];
    foreach ($per as $c => $l) {
        $kn = trim((string)($l[0]['kn'] ?? '')); $tel = preg_replace('/\D+/', ' ', trim((string)$l[0]['tel']));
        $noms = []; foreach ($l as $r) { $n = trim((string)$r['nc']); if ($n !== '' && mb_strtoupper($n) !== mb_strtoupper($kn)) $noms[$n] = 1; }
        if ($c > 0 && !$noms) {                                  // un sol nom: una fitxa, com sempre
            $s = 0; $k = 0; foreach ($l as $r) { $s += (float)$r['s']; $k += (int)$r['k']; }
            $out[] = ['c' => $c, 'n' => $kn !== '' ? $kn : trim((string)$l[0]['nc']), 's' => round($s, 2), 'k' => $k, 'tel' => $tel];
            continue;
        }
        foreach ($l as $r) { $n = trim((string)$r['nc']);
            $out[] = ['c' => $c, 'nc' => (string)$r['nc'], 'n' => $n !== '' ? $n : ($kn !== '' ? $kn : 'Sense nom'), 'cn' => $kn, 's' => round((float)$r['s'], 2), 'k' => (int)$r['k'], 'tel' => $tel]; }
    }
    usort($out, fn($x, $y) => strcmp(mb_strtoupper($x['n']), mb_strtoupper($y['n'])));
    json_out(array_slice($out, 0, 500));
}
if ($a === 'cob_tiq') {                                        // TIQUETS fiats pendents d'un client de la botiga (?c=), tots els seus noms; amb ?n= només els d'aquest nom (5.23)
    $w = "(g_pag IS NULL OR g_pag <> 'C') AND COALESCE(g_cli, 0) = ?"; $p = [(int)($_GET['c'] ?? 0)];
    if (isset($_GET['n'])) { $w .= " AND COALESCE(g_nomc, '') = ?"; $p[] = (string)$_GET['n']; }
    json_out(q('SELECT g_numz z, g_doc d, g_any y, g_fec f, g_nom t, g_tot tot, g_sal s FROM ' . tcre() . " WHERE $w ORDER BY g_fec, g_doc", $p));
}if ($a === 'cob_docs') {                                       // pendents d'un client de facturació: ?cli=&t=A|F
    $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) json_out(['error' => 'Esta tienda no trabaja con la Oficina: no hay albaranes ni facturas.'], 400);
    $t = ($_GET['t'] ?? 'A') === 'F' ? 'F' : 'A';
    if ($t === 'A') {   // 5.129: els albarans d'un client només es cobren a la botiga de la seva Població de repartiment
        $tieA = (int)($_SESSION['tienda_cod'] ?? 0);
        try { $cb = cob_botiga_pob((string)(q1("SELECT cli_pob1 FROM `$B`.clients WHERE cli_cod = ?", [(int)($_GET['cli'] ?? 0)])['cli_pob1'] ?? '')); } catch (Throwable $e) { $cb = null; }
        if ($cb !== $tieA) json_out(['error' => $cb === null ? 'Este cliente no tiene tienda en Dades Repartiment › Població: sus albaranes no se cobran en ninguna tienda.' : 'Los albaranes de este cliente se cobran en la tienda ' . $cb . '.'], 400);
    }
    try { $pdB = pdo_mysql($B); $ds = array_values(array_filter(mov_pendents($pdB, (int)($_GET['cli'] ?? 0)), fn($d) => $d['tip'] === $t));
          if ($t === 'F') $ds = fac_docs_botiga($pdB, $ds, (int)($_SESSION['tienda_cod'] ?? 0));   // 5.158: només les factures amb aquesta botiga a Referència
          json_out(['docs' => $ds]); }
    catch (Throwable $e) { error_log('tpvweb cob_docs: ' . $e->getMessage()); json_out(['error' => 'No se pudo leer la Oficina: ' . err_msg($e)], 500); }
}
if ($a === 'cob_docs_cobrar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
    require_once __DIR__ . '/inc/albara_tpv.php';
    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]); if (!$caj) json_out(['error' => 'Elige un cajero.'], 400);
    $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) json_out(['error' => 'Esta tienda no trabaja con la Oficina.'], 400);
    $tie = (int)($_SESSION['tienda_cod'] ?? 0); $cliF = (int)($in['cli'] ?? 0);
    $imp = round((float)($in['importe'] ?? 0), 2); if ($imp <= 0 || $imp > 100000) json_out(['error' => 'Importe no válido.'], 400);
    $docsSel = array_values(array_filter((array)($in['docs'] ?? []), 'is_string')); if (!$docsSel) json_out(['error' => 'Marca qué documentos se cobran.'], 400);
    $forma = (int)($in['forma'] ?? 0);                         // 0 = efectiu (com albara_cobra)
    if ($forma) {
        $tp = q1('SELECT g_cod, g_des, g_tip FROM t41tip WHERE g_cod = ? AND g_cobt = 1 AND g_cod <> 1', [$forma]); if (!$tp) json_out(['error' => 'Forma de cobro no válida.'], 400);
        try { $cta = trim((string)(q1("SELECT g_cta FROM `$B`.t41tip WHERE tienda = ? AND g_cod = ?", [$tie, $forma])['g_cta'] ?? '')); } catch (Throwable $e) { $cta = ''; }
        if ($cta === '') json_out(['error' => '«' . trim((string)$tp['g_des']) . '» no tiene cuenta contable: ponla en la Oficina (Botigues Caixa › Utilitats Botigues › Tipus Moviments).'], 400);
    } else {
        $tp = q1("SELECT g_cod, g_des, g_tip FROM t41tip WHERE g_tip = 0 AND UPPER(g_des) LIKE '%FACTUR%' ORDER BY g_sal DESC, g_cod LIMIT 1");
        if (!$tp) json_out(['error' => 'No hay ningún tipo de movimiento de ENTRADA llamado «FACTURACIÓN»: créalo en la Oficina (tipos de cobro / movimientos).'], 400);
        $cta = '';
    }
    $zr = z_abierto(); $z = (int)($zr['num_z'] ?? 0); if (!$z) json_out(['error' => 'No hay un Z abierto.'], 500);
    $pdB = null; $pdo = db();
    try {
        $pdB = pdo_mysql($B);
        if (!$forma) $cta = trim((string)(albt_q1($pdB, 'SELECT em_cta FROM t49ten WHERE em_cod = ?', [$tie])['em_cta'] ?? ''));
        $nomC = (string)(albt_q1($pdB, "SELECT COALESCE(NULLIF(TRIM(cli_raz), ''), cli_nom) n FROM clients WHERE cli_cod = ?", [$cliF])['n'] ?? '');
        if ($nomC === '') throw new RuntimeException('Cliente no encontrado.');
        $sel = array_values(array_filter(mov_pendents($pdB, $cliF), fn($d) => in_array($d['id'], $docsSel, true)));
        $sel = array_merge(array_values(array_filter($sel, fn($d) => $d['tip'] !== 'F')), fac_docs_botiga($pdB, array_values(array_filter($sel, fn($d) => $d['tip'] === 'F')), $tie));   // 5.158
        if (!$sel) throw new RuntimeException('Los documentos marcados ya no están pendientes.');
        $totP = round(array_sum(array_column($sel, 'pen')), 2);
        if ($imp > $totP + 0.004) throw new RuntimeException('El importe es mayor que lo pendiente de los documentos marcados (' . number_format($totP, 2, ',', '.') . ' €).');
        $aplic = []; $resta = $imp; foreach ($sel as $d) { if ($resta <= 0.004) break; $p = round(min($d['pen'], $resta), 2); $resta = round($resta - $p, 2); $aplic[] = [$d, $p]; }   // els més antics primer
        albt_cob_taula($pdB);                                  // abans de la transacció (CREATE fa commit)
        $pdo->beginTransaction(); $pdB->beginTransaction();
        albt_aplica_docs($pdB, $aplic, $cta, $cliF, $tie);
        // 4.54: en efectiu amb el CashDro (arrodonit a 5 cèntims a la baixa), el moviment més gran porta el que ha entrat de debò
        $arr = !$forma ? round((float)($in['arrod5'] ?? 0), 2) : 0.0; if ($arr < 0 || $arr > 0.04) $arr = 0.0;
        $kM = null; if ($arr > 0) foreach ($aplic as $k => [, $p]) if ($p > $arr && ($kM === null || $p > $aplic[$kM][1])) $kM = $k;
        if ($arr > 0 && cd_arrod_mov($z, $arr, 'COB. ' . implode(',', array_map(fn($x) => preg_replace(['/^ALB /', '/^FRA /'], ['', 'F'], (string)$x[0]['ref']), $aplic)), $caj, null, $nomC)) $kM = null;   // 4.56: amb una sortida
        foreach ($aplic as $k => [$d, $p]) {                   // un moviment de caixa per document: es veu què s'ha cobrat
            $ref = 'COB. ' . preg_replace(['/^ALB /', '/^FRA /'], ['ALB ', 'F'], (string)$d['ref']);
            ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_any) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
               [$z, null, date('Y-m-d'), date('G:i'), (int)$tp['g_cod'], mb_substr((string)$tp['g_des'], 0, 20), mb_substr($ref, 0, 30), $k === $kM ? round($p - $arr, 2) : $p, null, mb_substr($nomC, 0, 30), (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 20), $forma ? 2 : (int)$tp['g_tip'], null]);   // 5.95: targeta... = informatiu, no suma efectiu
        }
        $pdo->commit(); $pdB->commit();
    } catch (RuntimeException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); if ($pdB && $pdB->inTransaction()) $pdB->rollBack(); json_out(['error' => $e->getMessage()], 400); }
      catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); if ($pdB && $pdB->inTransaction()) $pdB->rollBack(); error_log('tpvweb cob_docs_cobrar: ' . $e->getMessage()); json_out(['error' => 'No se pudo cobrar: ' . err_msg($e)], 500); }
    registre_tpv('cobros', implode(' ', array_map(fn($x) => $x[0]['ref'], $aplic)) . ' · ' . $nomC . ' · ' . number_format($imp, 2, ',', '.'), (int)$caj['g_cod']);
    json_out(['ok' => true, 'cobrado' => $imp, 'n' => count($aplic)]);
}
// CLIENT VARIS per fiar (19/11/2026): algú sense fitxa a qui es fia. Es crea a t12cli amb cli_rdif = 'VARIS' (camp que el tpvwin no fa servir),
// nom i telèfon. Quan ja no li queda cap crèdit per cobrar se li posa cli_fecb (baixa) i deixa de sortir a la cerca; si torna a deure, es reactiva.
const CLI_VARIS = 'VARIS';
function cli_varis_revisa(int $cli): void {
    try {
        $c = q1('SELECT cli_rdif, cli_fecb FROM t12cli WHERE cli_cod = ?', [$cli]); if (!$c || (string)$c['cli_rdif'] !== 'VARIS') return;
        $deu = (float)(q1('SELECT COALESCE(SUM(g_sal),0) s FROM ' . tcre() . " WHERE g_cli = ? AND (g_pag IS NULL OR g_pag <> 'C')", [$cli])['s'] ?? 0);
        if ($deu > 0.004 && $c['cli_fecb'] !== null) ex('UPDATE t12cli SET cli_fecb = NULL WHERE cli_cod = ?', [$cli]);
        elseif ($deu <= 0.004 && $c['cli_fecb'] === null) ex('UPDATE t12cli SET cli_fecb = ? WHERE cli_cod = ?', [date('Y-m-d'), $cli]);
    } catch (Throwable $e) { error_log('tpvweb cli_varis: ' . $e->getMessage()); }
}
if ($a === 'cli_varis' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $nom = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($in['nom'] ?? ''))), 0, 30); $tel = preg_replace('/\D/', '', (string)($in['tel'] ?? ''));
    if (mb_strlen($nom) < 2) json_out(['error' => 'Escribe el nombre.'], 400);
    if (strlen($tel) !== 9) json_out(['error' => 'El teléfono ha de tener 9 cifras.'], 400);
    $tw = "REPLACE(REPLACE(REPLACE(COALESCE(cli_te1, ''), ' ', ''), '.', ''), '-', '') = ?";
    // ja hi és amb aquest telèfon (un client normal actiu o un VARIS, encara que estigués de baixa): es fa servir aquesta fitxa
    $ex = q1("SELECT cli_cod, cli_nom, cli_tarf, cli_te1, cli_rdif, cli_fecb FROM t12cli WHERE $tw AND (cli_fecb IS NULL OR cli_rdif = ?) ORDER BY cli_fecb IS NOT NULL, cli_cod LIMIT 1", [$tel, CLI_VARIS]);
    if ($ex) {
        if ((string)$ex['cli_rdif'] === CLI_VARIS) { ex('UPDATE t12cli SET cli_nom = ?, cli_fecb = NULL WHERE cli_cod = ?', [$nom, (int)$ex['cli_cod']]); $ex['cli_nom'] = $nom; }
        json_out(['ok' => true, 'existia' => true, 'cli' => ['c' => (int)$ex['cli_cod'], 'n' => $ex['cli_nom'], 't' => (int)($ex['cli_tarf'] ?: 1), 'tel' => $ex['cli_te1']]]);
    }
    for ($try = 0; $try < 5; $try++) {
        try {
            $cod = (int)(q1('SELECT MAX(cli_cod) m FROM t12cli')['m'] ?? 0) + 1;
            ex('INSERT INTO t12cli (cli_cod, cli_nom, cli_te1, cli_alta, cli_tarf, cli_rdif) VALUES (?,?,?,?,?,?)', [$cod, $nom, $tel, date('Y-m-d'), 1, CLI_VARIS]);
            json_out(['ok' => true, 'existia' => false, 'cli' => ['c' => $cod, 'n' => $nom, 't' => 1, 'tel' => $tel]]);
        } catch (PDOException $e) {
            if ((string)($e->errorInfo[0] ?? $e->getCode()) !== '23000' || $try === 4) json_out(['error' => 'No se pudo crear el cliente: ' . err_msg($e)], 500);
        }
    }
}
// 5.86 (19/12/2026): FITXA de regularitzar stock feta amb la pantalla de venda (caja.php fitRef). Quina és i el permís (35) ho deixa dit regul.php?fitxa=N a la
// sessió. Les taules són de l'Oficina (erpweb/inc/recompte.php): rec_fitxa i rec_fart. Tot per la connexió de l'empresa (pdo_mysql).
if ($a === 'fitxa_get' || ($a === 'fitxa_desa' && $_SERVER['REQUEST_METHOD'] === 'POST')) {
    $F = $_SESSION['fit_ed'] ?? null; $tie = (int)($_SESSION['tienda_cod'] ?? 0);
    if (!$F || (int)$F['tie'] !== $tie || $tie < 1 || time() - (int)$F['ts'] > 4 * 3600 || !directa_oficina()) json_out(['error' => 'Torna a obrir la fitxa: Funcions › Regularitzar magatzem › FER LLISTA.'], 400);
    $pd = pdo_mysql(base_empresa()); $fila = function (string $s, array $p = []) use ($pd): array { $x = $pd->prepare($s); $x->execute($p); return $x->fetchAll(PDO::FETCH_ASSOC); };
    try {
        $id = (int)$F['id']; $f = $id ? ($fila('SELECT id, num, nom FROM rec_fitxa WHERE id = ? AND tie = ? AND baixa IS NULL', [$id, $tie])[0] ?? null) : null;
        if ($id && !$f) json_out(['error' => 'Aquesta fitxa no existeix.'], 404);
        $num = $f ? (int)$f['num'] : (int)($fila('SELECT COALESCE(MAX(num), 0) + 1 n FROM rec_fitxa WHERE tie = ? AND baixa IS NULL', [$tie])[0]['n'] ?? 1);
        if ($a === 'fitxa_get') json_out(['id' => $id, 'num' => $num, 'nom' => trim((string)($f['nom'] ?? '')), 'l' => !$id ? [] : array_map(fn($r) => ['art' => (int)$r['art_cod'], 'd' => trim((string)$r['art_des'])],
            $fila('SELECT m.art_cod, m.art_des FROM rec_fart a JOIN articles m ON m.art_cod = a.art WHERE a.fit = ? ORDER BY a.ord, a.art', [$id]))]);
        csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $nom = mb_substr(trim((string)($in['nom'] ?? '')), 0, 40); if ($nom === '') json_out(['error' => 'Posa el nom de la fitxa.'], 400);
        $as = array_slice(array_values(array_unique(array_filter(array_map('intval', (array)($in['arts'] ?? [])), fn($x) => $x > 0))), 0, 1000); if (!$as) json_out(['error' => 'Afegeix algun article a la fitxa.'], 400);
        $pd->beginTransaction();
        if ($id) $pd->prepare('UPDATE rec_fitxa SET nom = ? WHERE id = ?')->execute([$nom, $id]);
        else {
            $pd->prepare('INSERT INTO rec_fitxa (tie, num, nom, pct) VALUES (?,?,?,5)')->execute([$tie, $num, $nom]);
            $id = (int)$fila('SELECT MAX(id) m FROM rec_fitxa WHERE tie = ? AND num = ? AND nom = ?', [$tie, $num, $nom])[0]['m'];
        }
        $pd->prepare('DELETE FROM rec_fart WHERE fit = ?')->execute([$id]);
        $x = $pd->prepare('INSERT INTO rec_fart (fit, art, ord) VALUES (?,?,?)'); foreach ($as as $k => $art) $x->execute([$id, $art, $k + 1]);
        $pd->commit(); unset($_SESSION['fit_ed']); json_out(['ok' => true, 'id' => $id, 'n' => count($as)]);
    } catch (Throwable $e) {
        if ($pd->inTransaction()) $pd->rollBack(); error_log('tpvweb fitxa: ' . $e->getMessage()); json_out(['error' => 'No s\'ha pogut desar o llegir la fitxa: ' . err_msg($e)], 500);
    }
}
// 5.57.2 (16/12/2026, l'usuari: «generar un cliente de la tienda para hacer sus plantillas de trabajo» · «la encargada tendría que tener el permiso»):
// client nou de la botiga des de PLANTILLA ENCARRECS. Permís «MODIFICAR CLIENTES» (nº 12) de qui atén; si no el té, la contrasenya d'algú que el tingui.
if ($a === 'plan_cli_nou' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
    caixers_oficina();   // botiga directa: contrasenyes i permisos de l'Oficina
    $caj = q1('SELECT g_acc FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [(int)($in['cajero'] ?? 0)]); if (!$caj) json_out(['error' => 'Tria qui atén (caixer/a).'], 400);
    if (substr(perm_acc($caj['g_acc'] ?? ''), 11, 1) !== 'S') {
        $cla = trim((string)($in['clave'] ?? '')); if ($cla === '') json_out(['clau' => 1]);
        if (freno_bloqueado('cod') && !desbloquear_maestra($cla)) json_out(['error' => 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.'], 429);
        if (!es_maestra($cla)) {
            $si = false;
            foreach (q('SELECT g_cla, g_acc FROM t13tra WHERE g_baja IS NULL AND g_cla IS NOT NULL AND g_cla <> ?', ['']) as $t)
                if (seg_clau_igual((string)$t['g_cla'], $cla) && substr(perm_acc($t['g_acc']), 11, 1) === 'S') { $si = true; break; }
            if (!$si) { freno_fallo('cod'); usleep(700000); json_out(['error' => 'Contraseña incorrecta o sin el permiso «Modificar clientes».'], 403); }
        }
    }
    if (!empty($in['mira'])) json_out(['ok' => true]);   // només el permís, abans de demanar les dades
    $nom = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($in['nom'] ?? ''))), 0, 30); $tel = preg_replace('/\D/', '', (string)($in['tel'] ?? ''));
    if (mb_strlen($nom) < 2) json_out(['error' => 'Escribe el nombre.'], 400);
    if (strlen($tel) !== 9) json_out(['error' => 'El teléfono ha de tener 9 cifras.'], 400);
    $tar = max(1, (int)($in['tarifa'] ?? 1)); if ($tar > 1 && !q1('SELECT 1 x FROM t11artn WHERE g_cod = ?', [$tar])) json_out(['error' => 'Tarifa no válida.'], 400);
    $num = fn($c) => "REPLACE(REPLACE(REPLACE(COALESCE($c, ''), ' ', ''), '.', ''), '-', '') = ?";
    $ex = q1('SELECT cli_cod, cli_nom, cli_rdif FROM t12cli WHERE (' . $num('cli_te1') . ' OR ' . $num('cli_te2') . ') AND (cli_fecb IS NULL OR cli_rdif = ?) ORDER BY cli_fecb IS NOT NULL, cli_cod LIMIT 1', [$tel, $tel, CLI_VARIS]);
    if ($ex) {   // ja hi és: s'obre la seva fitxa. Un VARIS (només per fiar) passa a client normal: si no, en pagar es donaria de baixa i la plantilla no es generaria
        if ((string)$ex['cli_rdif'] === CLI_VARIS) ex('UPDATE t12cli SET cli_rdif = NULL, cli_fecb = NULL WHERE cli_cod = ?', [(int)$ex['cli_cod']]);
        json_out(['ok' => true, 'existia' => true, 'cli' => ['c' => (int)$ex['cli_cod'], 'n' => trim((string)$ex['cli_nom'])]]);
    }
    for ($try = 0; $try < 5; $try++) {
        try {
            $cod = (int)(q1('SELECT MAX(cli_cod) m FROM t12cli')['m'] ?? 0) + 1;
            ex('INSERT INTO t12cli (cli_cod, cli_nom, cli_te1, cli_alta, cli_tarf) VALUES (?,?,?,?,?)', [$cod, $nom, $tel, date('Y-m-d'), $tar]);
            json_out(['ok' => true, 'existia' => false, 'cli' => ['c' => $cod, 'n' => $nom]]);
        } catch (PDOException $e) {
            if ((string)($e->errorInfo[0] ?? $e->getCode()) !== '23000' || $try === 4) json_out(['error' => 'No se pudo crear el cliente: ' . err_msg($e)], 500);
        }
    }
}
// 5.50: tots els treballadors d'alta (no només els caixers), per a les tarifes amb «Demanar Trab.»
if ($a === 'treb_tots') json_out(array_map(fn($x) => ['c' => (int)$x['c'], 'n' => (string)$x['n']], q('SELECT g_cod c, g_des n FROM t13tra WHERE g_baja IS NULL ORDER BY g_des')));
if ($a === 'clientes') {
    $s = trim((string)($_GET['q'] ?? ''));
    // 3.46 (l'usuari: «pantalla de búsqueda con tres iconos: por lista, por iconos o por teclado»): tots els clients de la botiga
    // 5.90 (19/12/2026, l'usuari: «los clientes de facturación han de pasar a ser clientes de la ficha de albaranes»): Cobros › ALBARANS, tots els de facturació
    if (!empty($_GET['tots']) && ($_GET['o'] ?? '') === 'F') {
        $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) json_out(['error' => 'Esta tienda no trabaja con la Oficina.'], 400);
        try { $rows = q("SELECT cli_cod c, COALESCE(NULLIF(TRIM(cli_raz), ''), cli_nom) n, cli_te1 tel, cli_pob pob, cli_pob1 pob1 FROM `$B`.clients WHERE cli_baj IS NULL AND cli_cod > 0 ORDER BY n LIMIT 1500"); }
        catch (Throwable $e) { error_log('tpvweb clientes F tots: ' . $e->getMessage()); json_out(['error' => 'No se pudo leer la Oficina.'], 500); }
        // 5.129 (22/12/2026, l'usuari: «Dades Repartiment › Població marca la tienda que puede ver los albaranes para cobrar»; «si no lleva nada, no sale en ninguna parte»):
        //   Cobros › ALBARANS (&cob=A): només els clients amb el número d'aquesta botiga al començament de la Població de repartiment («2 FIGARO»)
        if (($_GET['cob'] ?? '') === 'A') { $tieA = (int)($_SESSION['tienda_cod'] ?? 0); $rows = array_values(array_filter($rows, fn($r) => cob_botiga_pob($r['pob1'] ?? '') === $tieA)); }
        if (($_GET['cob'] ?? '') === 'F') { $cF = fac_clients_botiga($B, (int)($_SESSION['tienda_cod'] ?? 0)); $rows = array_values(array_filter($rows, fn($r) => isset($cF[(int)$r['c']]))); }   // 5.158
        json_out(array_map(fn($r) => ['c' => 0, 'n' => trim((string)$r['n']), 't' => 1, 'tel' => $r['tel'], 'pob' => $r['pob'], 'pl' => 0, 'ext' => ['o' => 'F', 'c' => (int)$r['c'], 'tie' => 0]], $rows));
    }
    if (!empty($_GET['tots'])) {
        // 5.100 (l'usuari: «en encargos la búsqueda de clientes ha de ser igual que en clientes»): amb el nom comercial, el NIF, el 2n telèfon i si té plantilla
        $pls = []; try { foreach (q("SELECT DISTINCT tpv_cli c FROM t70encl WHERE COALESCE(tpv_tra, '') = ''") as $r) $pls[(int)$r['c']] = 1; } catch (Throwable $e) {}   // base sense T70ENCL
        try { $rows = q("SELECT cli_cod c, cli_nom n, cli_nom1 n1, cli_dni dni, cli_tarf t, cli_te1 tel, cli_te2 tel2, cli_pob pob FROM t12cli WHERE NOT (COALESCE(cli_rdif, '') = '" . CLI_VARIS . "' AND cli_fecb IS NOT NULL) ORDER BY cli_nom LIMIT 3000"); }
        catch (Throwable $e) { error_log('tpvweb clientes tots: ' . $e->getMessage()); json_out([]); }
        json_out(array_map(fn($r) => ['c' => (int)$r['c'], 'n' => trim((string)$r['n']), 't' => (int)$r['t'], 'tel' => $r['tel'], 'tel2' => $r['tel2'], 'n1' => $r['n1'], 'dni' => $r['dni'], 'pob' => $r['pob'], 'pl' => $pls[(int)$r['c']] ?? 0], $rows));
    }
    if (mb_strlen($s) < 2 && !ctype_digit($s)) json_out([]);
    // 2.79 (l'usuari): la lupa també busca a ALTRES BOTIGUES (o=A) i a FACTURACIÓ (o=F, clients de l'Oficina). Aquests van al tiquet
    // però NO es copien al fitxer de la botiga: tornen c = 0 (cap client de la botiga) i ext = {o, c, tie} (es desa a tpw_tic_cliext).
    $o = (string)($_GET['o'] ?? 'B');
    if (in_array($o, ['A', 'F', 'P'], true)) {   // 2.93: P = proveïdors (pagaments de Moviments)
        $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) json_out([]);
        $l = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $s) . '%'; $dig = preg_replace('/\D/', '', $s); $lt = strlen($dig) >= 3 ? '%' . $dig . '%' : '-';
        $tieAra = (int)($_SESSION['tienda_cod'] ?? 0);
        try {
            if ($o === 'A') {
                $rows = q("SELECT tienda tie, cli_cod c, cli_nom n, cli_te1 tel, cli_pob pob FROM `$B`.t12cli WHERE tienda <> ? AND cli_fecb IS NULL
                    AND (cli_nom LIKE ? OR cli_nom1 LIKE ? OR CAST(cli_cod AS CHAR) = ? OR REPLACE(REPLACE(COALESCE(cli_te1, ''), ' ', ''), '.', '') LIKE ? OR REPLACE(REPLACE(COALESCE(cli_te2, ''), ' ', ''), '.', '') LIKE ?)
                    ORDER BY cli_nom LIMIT 40", [$tieAra, $l, $l, $s, $lt, $lt]);
            } elseif ($o === 'P') {
                $rows = q("SELECT 0 tie, g_cod c, COALESCE(NULLIF(TRIM(g_des), ''), g_nom) n, g_te1 tel, g_pob pob FROM `$B`.proveed WHERE g_baj IS NULL
                    AND (g_des LIKE ? OR g_nom LIKE ? OR CAST(g_cod AS CHAR) = ? OR g_dni LIKE ? OR REPLACE(REPLACE(COALESCE(g_te1, ''), ' ', ''), '.', '') LIKE ?)
                    ORDER BY n LIMIT 40", [$l, $l, $s, $l, $lt]);
            } else {
                $rows = q("SELECT 0 tie, cli_cod c, COALESCE(NULLIF(TRIM(cli_raz), ''), cli_nom) n, cli_te1 tel, cli_pob pob, cli_pob1 pob1 FROM `$B`.clients WHERE cli_baj IS NULL
                    AND (cli_raz LIKE ? OR cli_nom LIKE ? OR CAST(cli_cod AS CHAR) = ? OR cli_dni LIKE ? OR REPLACE(REPLACE(COALESCE(cli_te1, ''), ' ', ''), '.', '') LIKE ?)
                    ORDER BY n LIMIT 40", [$l, $l, $s, $l, $lt]);
                // 5.138 (l'usuari: «para que en la tienda salgan los clientes de albarans: Població de entrega con el número de tienda»): &cob=A, només els d'aquesta botiga
                if (($_GET['cob'] ?? '') === 'A') $rows = array_values(array_filter($rows, fn($r) => cob_botiga_pob($r['pob1'] ?? '') === $tieAra));
                if (($_GET['cob'] ?? '') === 'F') { $cF = fac_clients_botiga($B, $tieAra); $rows = array_values(array_filter($rows, fn($r) => isset($cF[(int)$r['c']]))); }   // 5.158
            }
        } catch (Throwable $e) { error_log('tpvweb clientes ' . $o . ': ' . $e->getMessage()); json_out([]); }
        json_out(array_map(fn($r) => ['c' => 0, 'n' => (string)$r['n'], 't' => 1, 'tel' => $r['tel'], 'pob' => $r['pob'], 'pl' => 0,
            'ext' => ['o' => $o, 'c' => (int)$r['c'], 'tie' => (int)$r['tie']]], $rows));
    }
    $l = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $s) . '%';
    // 3.47 (l'usuari: «por teclado buscar por teléfono, nombre o DNI»): també pel NIF/DNI (sense espais, punts ni guions)
    $dn = strtoupper(preg_replace('/[\s.\-]/', '', $s));
    $w = "cli_nom LIKE ? OR cli_nom1 LIKE ? OR (? <> '' AND UPPER(REPLACE(REPLACE(REPLACE(COALESCE(cli_dni, ''), ' ', ''), '.', ''), '-', '')) LIKE ?)";
    $p = [$l, $l, strlen($dn) >= 3 ? 'x' : '', '%' . str_replace(['%', '_'], ['\\%', '\\_'], $dn) . '%'];
    if (ctype_digit($s)) { $w .= ' OR cli_cod = ?'; $p[] = (int)$s; }
    $dig = preg_replace('/\D/', '', $s);                                       // telèfon: només les xifres (encara que estigui desat amb espais o punts)
    if (strlen($dig) >= 3 && strlen($dig) >= strlen(preg_replace('/[\s.\-\/+]/', '', $s))) {
        $lt = '%' . $dig . '%'; $nt = fn($c) => "REPLACE(REPLACE(REPLACE(COALESCE($c, ''), ' ', ''), '.', ''), '-', '') LIKE ?";
        $w .= ' OR ' . $nt('cli_te1') . ' OR ' . $nt('cli_te2') . ' OR ' . $nt('cli_te3'); array_push($p, $lt, $lt, $lt);
    }
    $w = "($w) AND NOT (COALESCE(cli_rdif, '') = '" . CLI_VARIS . "' AND cli_fecb IS NOT NULL)";   // els VARIS sense crèdit pendent ja no surten
    $lim = min(40, max(12, (int)($_GET['n'] ?? 12)));
    $ord = ctype_digit($s) ? 'cli_cod = ' . (int)$s . ' DESC, ' : '';          // el client amb aquest codi exacte, el primer
    try { $rows = q("SELECT cli_cod c, cli_nom n, cli_tarf t, cli_te1 tel, cli_te2 tel2, cli_pob pob, (SELECT COUNT(*) FROM t70encl p WHERE p.tpv_cli = t12cli.cli_cod AND COALESCE(p.tpv_tra, '') = '') pl FROM t12cli WHERE $w ORDER BY {$ord}cli_nom LIMIT $lim", $p); }
    catch (Throwable $e) { $rows = q("SELECT cli_cod c, cli_nom n, cli_tarf t, cli_te1 tel, cli_te2 tel2, cli_pob pob, 0 pl FROM t12cli WHERE $w ORDER BY {$ord}cli_nom LIMIT $lim", $p); }   // base sense T70ENCL
    foreach ($rows as &$r) { $r['c'] = (int)$r['c']; $r['t'] = $r['t'] ? (int)$r['t'] : 1; $r['pl'] = (int)$r['pl']; }
    json_out($rows);
}
/** Codi únic de cada tiquet (UUID que posa la caixa, 21/11/2026): si la resposta del servidor es perd i la caixa torna a enviar
 *  el mateix tiquet, no es grava dos cops; es torna el que ja hi ha. Base per cobrar sense connexió (els tiquets s'enviaran després).
 *  Ojo: CREATE TABLE fa commit implícit → cridar-la ABANS d'obrir la transacció (com enc_nota_tabla). */
// ---------- 2.80: CLIENT DE FACTURACIÓ → ALBARÀ DE VENDA a l'Oficina (no compta a les vendes de la caixa) ----------
// albara_cli: crea l'albarà amb les condicions del client (inc/albara_tpv.php). albara_cobra: si el client paga ara, MOVIMENT DE FACTURACIÓ
// (entrada d'efectiu a la caixa, tipus de moviment «FACTURACIÓ») + COBRAMENT D'ALBARÀ a l'Oficina (albpag, com FACWIN Vendes > Cobrament albarà;
// surt a Llistat Cobrament). 2.81: abans era una entrega a compte (facrec); ara el cobrament va lligat a l'albarà.
// 2.84: formes de cobrar un albarà a la botiga: EFECTIU (subcompta de caixa de la botiga) + els moviments que tenen subcompta a la fitxa
// de la botiga a l'Oficina (Botigues > Moviments, t41tip.g_cta), p. ex. targeta o banc
if ($a === 'albara_formes') {
    $B = base_empresa(); $l = [['c' => 0, 'd' => 'EFECTIVO']];
    if ($B !== '' && nombre_base_ok($B)) {
        // 2.86 (l'usuari: «els albarans agafen el mateix que els tiquets, però en llistat»): les formes de cobrament dels tiquets (Cobrament tiquet),
        // en l'ordre del codi, sense CRÈDIT (1: l'albarà ja queda pendent si no paga) ni les de «tiquet a 0». Les apagades (🚫) ja no tenen Cobrament tiquet.
        try { foreach (q('SELECT g_cod c, g_des d FROM t41tip WHERE g_cobt = 1 AND g_cod <> 1 AND COALESCE(g_val, 0) = 0 ORDER BY g_cod') as $r) $l[] = ['c' => (int)$r['c'], 'd' => trim((string)$r['d'])]; }
        catch (Throwable $e) { error_log('tpvweb albara_formes: ' . $e->getMessage()); }
    }
    json_out($l);
}
if (($a === 'albara_cli' || $a === 'albara_cobra') && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
    require_once __DIR__ . '/inc/albara_tpv.php';
    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]); if (!$caj) json_out(['error' => 'Elige un cajero.'], 400);
    $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) json_out(['error' => 'Esta tienda no trabaja con la Oficina: no se pueden hacer albaranes.'], 400);
    $tie = (int)($_SESSION['tienda_cod'] ?? 0);
    if ($a === 'albara_cli') {
        $x = $in['cliext'] ?? null; if (!is_array($x) || ($x['o'] ?? '') !== 'F' || (int)($x['c'] ?? 0) < 1) json_out(['error' => 'Falta el cliente de facturación.'], 400);
        // 5.127 (l'usuari: «¿quién ha hecho el albarán?»): Referència = codi botiga, nom i dependenta separats per espais, p. ex. «2 FIGARO ANNA VILA» (FACWIN hi posava la botiga, el client, la Z i el tiquet)
        $refA = $tie . ' ' . trim((string)($_SESSION['tienda_nom'] ?? cfg('nombre'))) . ' ' . trim((string)$caj['g_des']);   // l'usuari: «uno espacio Aiguafreda espacio dependienta»
        try { $r = albt_crear($B, (int)$x['c'], is_array($in['lineas'] ?? null) ? $in['lineas'] : [], $refA); }
        catch (RuntimeException $e) { json_out(['error' => $e->getMessage()], 400); }
        catch (Throwable $e) { error_log('tpvweb albara_cli: ' . $e->getMessage()); json_out(['error' => 'No se pudo hacer el albarán: ' . err_msg($e)], 500); }
        registre_tpv('albara', $r['serie'] . '-' . $r['num'] . ' · client fact. ' . (int)$x['c'] . ' · ' . number_format($r['total'], 2, ',', '.'), (int)$caj['g_cod']);
        json_out(['ok' => true] + $r);
    }
    // albara_cobra
    $any = (int)($in['any'] ?? 0); $k = (string)($in['k'] ?? ''); $cli = (int)($in['cli'] ?? 0); $imp = round((float)($in['importe'] ?? 0), 2);
    if ($imp <= 0 || $imp > 100000) json_out(['error' => 'Importe no válido.'], 400);
    $forma = (int)($in['forma'] ?? 0);   // 2.84: 0 = efectiu; si no, el tipus de moviment (amb la seva subcompta de la fitxa de la botiga)
    $ctaForma = '';
    if ($forma) {
        $tp = q1('SELECT g_cod, g_des, g_tip FROM t41tip WHERE g_cod = ? AND g_cobt = 1 AND g_cod <> 1', [$forma]);   // 2.86: les mateixes que als tiquets
        if (!$tp) json_out(['error' => 'Forma de cobro no válida.'], 400);
        try { $ctaForma = trim((string)(q1("SELECT g_cta FROM `$B`.t41tip WHERE tienda = ? AND g_cod = ?", [$tie, $forma])['g_cta'] ?? '')); } catch (Throwable $e) { $ctaForma = ''; }
        if ($ctaForma === '') json_out(['error' => '«' . trim((string)$tp['g_des']) . '» no tiene cuenta contable: ponla en la Oficina (Botigues Caixa › Utilitats Botigues › Tipus Moviments).'], 400);
    } else {
        $tp = q1("SELECT g_cod, g_des, g_tip FROM t41tip WHERE g_tip = 0 AND UPPER(g_des) LIKE '%FACTUR%' ORDER BY g_sal DESC, g_cod LIMIT 1");
        if (!$tp) json_out(['error' => 'No hay ningún tipo de movimiento de ENTRADA llamado «FACTURACIÓN»: créalo en la Oficina (tipos de cobro / movimientos).'], 400);
    }
    $zr = z_abierto(); $z = (int)($zr['num_z'] ?? 0); if (!$z) json_out(['error' => 'No hay un Z abierto.'], 500);
    try {
        $pd = pdo_mysql($B);
        $alb = albt_q1($pd, 'SELECT alb_clave, alb_serie, alb_num, alb_cli, alb_fact FROM albcab WHERE `any` = ? AND alb_clave = ? AND alb_cli = ?', [$any, $k, $cli]);
        if (!$alb) json_out(['error' => 'No se encuentra el albarán ' . $k . '.'], 400);
        if (trim((string)$alb['alb_fact']) !== '') json_out(['error' => 'El albarán ' . $k . ' ya está facturado (factura ' . $alb['alb_fact'] . '): se cobra desde la factura en la Oficina.'], 400);   // 2.83
        $nomC = (string)(albt_q1($pd, "SELECT COALESCE(NULLIF(TRIM(cli_raz), ''), cli_nom) n FROM clients WHERE cli_cod = ?", [$cli])['n'] ?? '');
        $ref = 'COB. ALB ' . $alb['alb_serie'] . '-' . $alb['alb_num'];
        // 1) COBRAMENT D'ALBARÀ com FACWIN (taula albpag, UNA fila per albarà: total, cobrat, saldo acumulat del client), igual que la
        //    pantalla Cobrament albarà de l'Oficina (cobpag.php?tip=alb). 2.82: el cobrament se suma a la fila de l'albarà i la subcompta és
        //    la «Subcompta Caixa» de la botiga: quan es faci la factura, passarà a entrega a compte d'aquesta caixa (erpweb albpag_a_compte).
        // 2.84 (l'usuari): l'EFECTIU va a la subcompta de caixa de la botiga; els altres moviments, a la subcompta de la seva fitxa
        $cta = $forma ? $ctaForma : trim((string)(albt_q1($pd, 'SELECT em_cta FROM t49ten WHERE em_cod = ?', [$tie])['em_cta'] ?? ''));
        albt_cob_taula($pd);                                          // 2.98: abans de la transacció (CREATE fa commit)
        $pd->beginTransaction();
        $tot = round((float)(albt_q1($pd, 'SELECT alb_pts FROM albcab WHERE `any` = ? AND alb_clave = ?', [$any, $k])['alb_pts'] ?? 0), 2);
        $fila = albt_q1($pd, 'SELECT id, lin_can FROM albpag WHERE `any` = ? AND lin_clave = ? ORDER BY id LIMIT 1 FOR UPDATE', [$any, $k]);
        $ja = round((float)($fila['lin_can'] ?? 0), 2);
        if ($ja + $imp > $tot + 0.004) { $pd->rollBack(); json_out(['error' => 'Del albarán ' . $k . ' solo quedan ' . number_format(max(0, $tot - $ja), 2, ',', '.') . ' € por cobrar.'], 400); }
        $nou = round($ja + $imp, 2);
        if ($fila) albt_ex($pd, 'UPDATE albpag SET lin_can = ?, lin_can1 = ?, lin_tot = ?, lin_fec = ?, lin_con = ? WHERE id = ?', [$nou, $nou, $tot, date('Y-m-d'), mb_substr($cta, 0, 30) ?: null, (int)$fila['id']]);
        else albt_ex($pd, 'INSERT INTO albpag (`any`, lin_fec, lin_cli, lin_serie, lin_clave, lin_doc, lin_num, lin_con, lin_can, lin_can1, lin_tot, lin_sal, lin_rep) VALUES (?,?,?,?,?,?,1,?,?,?,?,0,NULL)',
            [$any, date('Y-m-d'), $cli, (string)$alb['alb_serie'], $k, (int)$alb['alb_num'], mb_substr($cta, 0, 30) ?: null, $nou, $nou, $tot]);
        albt_cob_nou($pd, $any, $k, date('Y-m-d'), $imp, $cta, $tie);   // 2.98: cada cobrament, la seva fila (dia, import, subcompta)
        albt_saldo($pd, $any, $cli);
        // 2) moviment de FACTURACIÓ a la caixa (entrada d'efectiu): si falla, es desfà el cobrament de l'albarà
        // 5.113: com Cobros (cob_docs_cobrar): en efectiu amb el CashDro, arrodonit a 5 cèntims a la baixa (arrod5); targeta... = informatiu (g_tip 2)
        $arr = !$forma ? round((float)($in['arrod5'] ?? 0), 2) : 0.0; if ($arr < 0 || $arr > 0.04 || $arr >= $imp) $arr = 0.0;
        try {
            $impM = $imp;
            if ($arr > 0 && !cd_arrod_mov($z, $arr, $ref, $caj, null, $nomC)) $impM = round($imp - $arr, 2);   // sense cap tipus de sortida: es treu del moviment
            ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_any) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
               [$z, (int)$alb['alb_num'], date('Y-m-d'), date('G:i'), (int)$tp['g_cod'], mb_substr((string)$tp['g_des'], 0, 20), mb_substr($ref, 0, 30), $impM, null, mb_substr($nomC, 0, 30),
                (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 20), $forma ? 2 : (int)$tp['g_tip'], null]);   // 2.84: el tipus del moviment · 5.113: targeta... = informatiu, no suma efectiu
        } catch (Throwable $e) { $pd->rollBack(); throw $e; }
        $pd->commit();
    } catch (Throwable $e) { if (isset($pd) && $pd->inTransaction()) $pd->rollBack(); error_log('tpvweb albara_cobra: ' . $e->getMessage()); json_out(['error' => 'No se pudo cobrar: ' . err_msg($e)], 500); }
    registre_tpv('albara_cobra', $ref . ' · ' . number_format($imp, 2, ',', '.'), (int)$caj['g_cod']);
    json_out(['ok' => true, 'ref' => $ref]);
}
/** 2.79: client d'una ALTRA BOTIGA o de FACTURACIÓ en un tiquet (no és al fitxer de la botiga: el tiquet porta tpv_cli buit).
 *  Ojo: CREATE TABLE fa commit implícit → cridar-la ABANS d'obrir la transacció. */
/** 5.150: la contrasenya de la dependenta que hi ha a la caixa (Clau de la seva fitxa) o la llave maestra, com a parking_borrar. Si no, json_out amb l'error. */
function clau_dependenta_ok(array $in): void {
    $clau = trim((string)($in['clave'] ?? ''));
    if ($clau === '') json_out(['error' => 'Escribe la contraseña.'], 400);
    if (freno_bloqueado('cod') && !desbloquear_maestra($clau)) json_out(['error' => 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.'], 429);
    if (es_maestra($clau)) return;
    $t = q1('SELECT g_cod, g_des, g_cla FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [(int)($in['cajero'] ?? 0)]);
    if (!$t) json_out(['error' => 'Elige primero la dependienta.'], 400);
    $code = trim((string)($t['g_cla'] ?? ''));
    if (directa_oficina() && ($B = base_empresa()) !== '') { try { $w = q1("SELECT g_cla FROM `$B`.trabajo WHERE g_cod = ?", [(int)$t['g_cod']]); if ($w) $code = trim((string)$w['g_cla']); } catch (Throwable $e) {} }
    if ($code === '') json_out(['error' => $t['g_des'] . ' no tiene contraseña: ponla en la Oficina (Treballadors › Dades › Clau).'], 403);
    if (!preg_match('/^\d{4,9}$/', $clau) || !seg_clau_treb((int)$t['g_cod'], $code, $clau)) { freno_fallo('cod'); usleep(700000); json_out(['error' => 'Contraseña incorrecta.'], 403); }
}
/** 5.149: tiquet aparcat que ve d'un encàrrec (tpw_park_enc). Mai atura res. */
function park_enc_taula(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try { db()->query('SELECT 1 FROM tpw_park_enc LIMIT 1'); return $ok = true; }
    catch (Throwable $e) {
        try { db()->exec("CREATE TABLE tpw_park_enc (tienda SMALLINT NOT NULL DEFAULT 0, tpv_z INT NOT NULL, tpv_doc INT NOT NULL, enc VARCHAR(20) NOT NULL, efe DECIMAL(12,2) NULL, nom VARCHAR(60) NULL, tel VARCHAR(30) NULL, creat DATETIME NOT NULL, PRIMARY KEY (tienda, tpv_z, tpv_doc))" . (cfg('driver') === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '')); return $ok = true; }
        catch (Throwable $e2) { error_log('tpvweb tpw_park_enc: ' . $e2->getMessage()); return $ok = false; }
    }
}
function park_enc_desa(int $z, int $doc, ?array $enc, bool $parcial, ?array $abans): void {   // parcial: la part cobrada ja ha recollit l'encàrrec
    try {
        if (!park_enc_taula()) return; $tie = !empty($_SESSION['en_empresa']) ? (int)($_SESSION['tienda_cod'] ?? 0) : 0;
        if ($abans) {   // si es torna a aparcar, l'encàrrec passa al nou número
            $v = q1('SELECT enc, efe, nom, tel FROM tpw_park_enc WHERE tienda = ? AND tpv_z = ? AND tpv_doc = ?', [$tie, $abans[0], $abans[1]]);
            ex('DELETE FROM tpw_park_enc WHERE tienda = ? AND tpv_z = ? AND tpv_doc = ?', [$tie, $abans[0], $abans[1]]);
            if (!$enc && $v && !$parcial) $enc = ['doc' => $v['enc'], 'efe' => $v['efe'], 'nom' => $v['nom'], 'tel' => $v['tel']];
        }
        if (!$enc || trim((string)($enc['doc'] ?? '')) === '') return;
        ex('INSERT INTO tpw_park_enc (tienda, tpv_z, tpv_doc, enc, efe, nom, tel, creat) VALUES (?,?,?,?,?,?,?,?)',
           [$tie, $z, $doc, mb_substr(trim((string)$enc['doc']), 0, 20), round((float)($enc['efe'] ?? 0), 2), mb_substr((string)($enc['nom'] ?? ''), 0, 60), mb_substr((string)($enc['tel'] ?? ''), 0, 30), date('Y-m-d H:i:s')]);
    } catch (Throwable $e) { error_log('tpvweb park_enc_desa: ' . $e->getMessage()); }
}
function park_enc_llegeix(int $z, int $doc): ?array {
    try {
        if (!park_enc_taula()) return null; $tie = !empty($_SESSION['en_empresa']) ? (int)($_SESSION['tienda_cod'] ?? 0) : 0;
        $v = q1('SELECT enc, efe, nom, tel FROM tpw_park_enc WHERE tienda = ? AND tpv_z = ? AND tpv_doc = ?', [$tie, $z, $doc]);
        return $v ? ['doc' => (string)$v['enc'], 'efe' => (float)$v['efe'], 'nom' => (string)$v['nom'], 'tel' => (string)$v['tel']] : null;
    } catch (Throwable $e) { return null; }
}
/** 5.148: d'on ve cada tiquet (encàrrec, plantilla, web, Amics o parking) a tpw_tic_orig. Mai atura la venda. */
function tic_orig_desa(int $z, int $doc, string $o, string $ref): void {
    try {
        try { db()->query('SELECT 1 FROM tpw_tic_orig LIMIT 1'); }
        catch (Throwable $e) { db()->exec("CREATE TABLE tpw_tic_orig (tienda SMALLINT NOT NULL DEFAULT 0, tpv_z INT NOT NULL, tpv_doc INT NOT NULL, orig CHAR(1) NOT NULL, ref VARCHAR(40) NULL, creat DATETIME NOT NULL, PRIMARY KEY (tienda, tpv_z, tpv_doc))" . (cfg('driver') === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '')); }
        ex('INSERT INTO tpw_tic_orig (tienda, tpv_z, tpv_doc, orig, ref, creat) VALUES (?,?,?,?,?,?)',
           [!empty($_SESSION['en_empresa']) ? (int)($_SESSION['tienda_cod'] ?? 0) : 0, z_clau($z), $doc, $o, mb_substr($ref, 0, 40), date('Y-m-d H:i:s')]);
    } catch (Throwable $e) { error_log('tpvweb tpw_tic_orig: ' . $e->getMessage()); }
}
function tic_cliext_tabla(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try { db()->query('SELECT 1 FROM tpw_tic_cliext LIMIT 1'); return $ok = true; }
    catch (Throwable $e) {
        try { db()->exec("CREATE TABLE tpw_tic_cliext (tienda SMALLINT NOT NULL DEFAULT 0, tpv_z INT NOT NULL, tpv_doc INT NOT NULL, origen CHAR(1) NOT NULL, cli_cod INT NOT NULL,
            cli_tie INT NULL, cli_nom VARCHAR(60) NULL, creat DATETIME NOT NULL, PRIMARY KEY (tienda, tpv_z, tpv_doc))" . (cfg('driver') === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '')); return $ok = true; }
        catch (Throwable $e2) { error_log('tpvweb tpw_tic_cliext: ' . $e2->getMessage()); return $ok = false; }
    }
}
// 5.60 (17/12/2026, l'usuari: «en el ticket no guardas el papel del banco» → «eso es lo correcto»): les dades del cobrament o la devolució
// amb el DATÀFON (Redsys) es guarden amb el tiquet: pedido, RTS, targeta tapada, autorització, hora i la resposta del banc (per tornar a fer el rebut).
function tic_df_tabla(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    try { db()->query('SELECT 1 FROM tpw_tic_targeta LIMIT 1'); return $ok = true; }
    catch (Throwable $e) {
        try { db()->exec("CREATE TABLE tpw_tic_targeta (tienda SMALLINT NOT NULL DEFAULT 0, tpv_z INT NOT NULL, tpv_doc INT NOT NULL, tipus CHAR(1) NOT NULL,
            imp DECIMAL(10,2) NOT NULL DEFAULT 0, pedido VARCHAR(20) NULL, rts VARCHAR(40) NULL, targeta VARCHAR(30) NULL, marca VARCHAR(10) NULL,
            autor VARCHAR(20) NULL, fec_op VARCHAR(25) NULL, factura VARCHAR(24) NULL, manual SMALLINT NOT NULL DEFAULT 0, terminal VARCHAR(10) NULL,
            resposta TEXT NULL, creat DATETIME NOT NULL, PRIMARY KEY (tienda, tpv_z, tpv_doc))" . (cfg('driver') === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '')); return $ok = true; }
        catch (Throwable $e2) { error_log('tpvweb tpw_tic_targeta: ' . $e2->getMessage()); return $ok = false; }
    }
}
/** Desa el cobrament del datàfon d'un tiquet ja gravat. Mai fa fallar la venda (el tiquet ja és a la base de dades). */
function tic_df_desa($df, int $z, int $doc, string $tipus, float $imp): void {
    if (!is_array($df) || !tic_df_tabla()) return;
    $s = fn($k, $n, $re = '/[^A-Za-z0-9*:. -]/') => ($v = mb_substr(preg_replace($re, '', (string)($df[$k] ?? '')), 0, $n)) === '' ? null : $v;
    try {
        ex('INSERT INTO tpw_tic_targeta (tienda, tpv_z, tpv_doc, tipus, imp, pedido, rts, targeta, marca, autor, fec_op, factura, manual, terminal, resposta, creat) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
           [!empty($_SESSION['en_empresa']) ? (int)($_SESSION['tienda_cod'] ?? 0) : 0, z_clau($z), $doc, $tipus, round($imp, 2), $s('ped', 20), $s('rts', 40), $s('tar', 30), $s('marca', 10),
            $s('aut', 20), $s('data', 25), $s('fac', 24, '/[^A-Za-z0-9-]/'), !empty($df['manual']) ? 1 : 0, $s('ter', 10),
            is_string($df['xml'] ?? null) ? mb_substr($df['xml'], 0, 6000) : null, date('Y-m-d H:i:s')]);
    } catch (Throwable $e) { error_log('tpvweb tpw_tic_targeta: ' . $e->getMessage()); }
}
/** Valida el client extern que envia la caixa ({o: A|F, c, tie}) i en torna el nom (null si no és vàlid). */
function cliext_valida($x): ?array {
    if (is_array($x) && ($x['o'] ?? '') === 'T') {   // 5.50: un TREBALLADOR (tarifa amb «Demanar Trab.»)
        $r = q1('SELECT g_des n FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [(int)($x['c'] ?? 0)]);
        return $r ? ['o' => 'T', 'c' => (int)$x['c'], 'tie' => null, 'n' => mb_substr((string)$r['n'], 0, 60)] : null;
    }
    if (!is_array($x) || !in_array($x['o'] ?? '', ['A', 'F'], true) || (int)($x['c'] ?? 0) < 1) return null;
    $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) return null;
    try {
        $r = $x['o'] === 'A'
            ? q1("SELECT cli_nom n FROM `$B`.t12cli WHERE tienda = ? AND cli_cod = ?", [(int)($x['tie'] ?? 0), (int)$x['c']])
            : q1("SELECT COALESCE(NULLIF(TRIM(cli_raz), ''), cli_nom) n FROM `$B`.clients WHERE cli_cod = ?", [(int)$x['c']]);
    } catch (Throwable $e) { return null; }
    return $r ? ['o' => $x['o'], 'c' => (int)$x['c'], 'tie' => $x['o'] === 'A' ? (int)$x['tie'] : null, 'n' => mb_substr((string)$r['n'], 0, 60)] : null;
}
function tic_uuid_tabla(): bool {   // false = no s'ha pogut crear: es cobra igual, sense el control de repetits
    static $ok = null; if ($ok !== null) return $ok;
    // ref / fec_off (2.44): tiquet fet SENSE CONNEXIÓ → referència provisional que porta el paper (T2-OFF-0015) i data/hora de quan es va fer
    try { db()->query('SELECT 1 FROM tpw_tic_uuid LIMIT 1'); }
    catch (Throwable $e) {
        $e = cfg('driver') === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
        try { db()->exec("CREATE TABLE tpw_tic_uuid (uuid CHAR(36) NOT NULL PRIMARY KEY, tienda SMALLINT NOT NULL DEFAULT 0, tpv_z INT NOT NULL, tpv_doc INT NOT NULL,
            total DECIMAL(12,2) NOT NULL DEFAULT 0, pagar DECIMAL(12,2) NOT NULL DEFAULT 0, cambio DECIMAL(12,2) NOT NULL DEFAULT 0, tornat DECIMAL(12,2) NOT NULL DEFAULT 0, creat DATETIME NOT NULL,
            ref VARCHAR(20) NULL, fec_off DATETIME NULL)$e"); return $ok = true; }
        catch (Throwable $x) { error_log('tpvweb tpw_tic_uuid: ' . $x->getMessage()); return $ok = false; }
    }
    try { db()->query('SELECT ref FROM tpw_tic_uuid LIMIT 1'); }   // creada per la 2.43, sense les columnes noves
    catch (Throwable $e) {
        try { db()->exec('ALTER TABLE tpw_tic_uuid ADD ref VARCHAR(20) NULL, ADD fec_off DATETIME NULL'); }
        catch (Throwable $x) { error_log('tpvweb tpw_tic_uuid alter: ' . $x->getMessage()); return $ok = false; }
    }
    return $ok = true;
}
/** Si aquest tiquet (UUID) ja es va gravar, contesta com si s'acabés de cobrar (amb 'repetit') i acaba. */
function tic_uuid_ja(string $u): void {
    if ($u === '') return;
    try { $r = q1('SELECT tpv_z, tpv_doc, total, pagar, cambio, tornat FROM tpw_tic_uuid WHERE uuid = ?', [$u]); } catch (Throwable $e) { return; }
    if ($r) json_out(['ok' => true, 'repetit' => true, 'z' => (int)$r['tpv_z'], 'doc' => (int)$r['tpv_doc'], 'total' => (float)$r['total'], 'pagar' => (float)$r['pagar'], 'cambio' => (float)$r['cambio'], 'tornat' => (float)$r['tornat']]);
}
// DESCARTAR un tiquet fet SENSE CONNEXIÓ que no es pot enviar mai (2.46, 21/11/2026; p. ex. un article esborrat): treure'l de la llista
// de l'aparell perquè no bloquegi el tancament de caixa. Cal la contrasenya d'una dependenta amb el permís «FUNCIONES - CERRAR CAJA»
// o la llave maestra. Queda apuntat al registre d'activitat (què era, quant i per què) per poder-lo refer o revisar a l'Oficina.
if ($a === 'off_descartar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $clau = trim((string)($in['clave'] ?? ''));
    $ref = (string)($in['ref'] ?? ''); $uuid = strtolower((string)($in['uuid'] ?? ''));
    if (!preg_match('/^T\d{1,5}-OFF-\d{1,7}$/', $ref) || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $uuid)) json_out(['error' => 'Ticket no válido.'], 400);
    if (freno_bloqueado('cod') && !desbloquear_maestra($clau)) json_out(['error' => 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.'], 429);
    $qui = null;
    if (!es_maestra($clau)) {
        caixers_oficina();   // botiga directa: els permisos de l'Oficina
        $t = q1('SELECT g_cod, g_des, g_cla, g_acc FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [(int)($in['cajero'] ?? 0)]);
        if (!$t) json_out(['error' => 'Elige primero la dependienta.'], 400);
        $code = trim((string)($t['g_cla'] ?? ''));
        if (directa_oficina() && ($B = base_empresa()) !== '') { try { $w = q1("SELECT g_cla FROM `$B`.trabajo WHERE g_cod = ?", [(int)$t['g_cod']]); if ($w) $code = trim((string)$w['g_cla']); } catch (Throwable $e) {} }
        if ($code === '' || !preg_match('/^\d{4,9}$/', $clau) || !seg_clau_treb((int)$t['g_cod'], $code, $clau)) { freno_fallo('cod'); usleep(700000); json_out(['error' => 'Contraseña incorrecta.'], 403); }
        if ((((string)($t['g_acc'] ?? ''))[5] ?? 'N') !== 'S') json_out(['error' => $t['g_des'] . ' no tiene permiso para cerrar caja: lo tiene que descartar quien lo tenga (o con la llave maestra).'], 403);
        $qui = (int)$t['g_cod'];
    }
    // si al final sí que va arribar (UUID gravat), no es descarta res: la caixa només el treu de la llista
    if (tic_uuid_tabla()) { $ja = q1('SELECT tpv_z, tpv_doc FROM tpw_tic_uuid WHERE uuid = ?', [$uuid]); if ($ja) json_out(['ok' => true, 'ja' => true, 'z' => (int)$ja['tpv_z'], 'doc' => (int)$ja['tpv_doc']]); }
    registre_tpv('off_descartat', mb_substr($ref . ' ' . (string)($in['fec'] ?? '') . ' ' . (string)($in['hor'] ?? '') . ' total=' . number_format((float)($in['total'] ?? 0), 2, '.', '')
        . ($qui === null ? ' (llave maestra)' : '') . ' · ' . (string)($in['lin'] ?? '') . ' · error: ' . (string)($in['err'] ?? ''), 0, 255), $qui);
    json_out(['ok' => true]);
}
// 5.60: l'últim tiquet d'aquest terminal (botó Imprimir després de tornar a carregar la pantalla)
if ($a === 'ultim_tiquet') {
    $r = q1('SELECT tpv_z, tpv_doc FROM t21cab WHERE tpv_win = ? ORDER BY tpv_z DESC, tpv_doc DESC LIMIT 1', [term_nom()]);
    json_out($r ? ['ok' => true, 'z' => (int)$r['tpv_z'], 'doc' => (int)$r['tpv_doc']] : ['ok' => true]);
}
// 5.60: els cobraments i devolucions amb el datàfon dels últims 40 dies (pedido → tiquet), per a la llista de TORNAR A LA TARGETA
if ($a === 'df_tiquets') {
    if (!tic_df_tabla()) json_out(['ok' => true, 'l' => []]);
    $l = q('SELECT pedido, tpv_z, tpv_doc, tipus, imp, rts, targeta, fec_op, terminal, creat FROM tpw_tic_targeta WHERE tienda = ? AND creat >= ? AND pedido IS NOT NULL ORDER BY creat DESC',
           [!empty($_SESSION['en_empresa']) ? (int)($_SESSION['tienda_cod'] ?? 0) : 0, date('Y-m-d H:i:s', time() - 40 * 86400)]);
    json_out(['ok' => true, 'l' => array_map(fn($r) => ['p' => (string)$r['pedido'], 'z' => (int)$r['tpv_z'] % 100000, 'doc' => (int)$r['tpv_doc'], 't' => (string)$r['tipus'], 'imp' => (float)$r['imp'],
        'rts' => (string)$r['rts'], 'tar' => (string)$r['targeta'], 'ter' => (string)$r['terminal'], 'data' => substr((string)($r['fec_op'] ?: $r['creat']), 0, 16)], $l)]);   // 5.84: la llista surt d'aquí, sense preguntar al banc
}
if ($a === 'cobrar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true);
    $uuid = is_array($in) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', (string)($in['uuid'] ?? '')) ? strtolower((string)$in['uuid']) : '';
    if ($uuid !== '' && !tic_uuid_tabla()) $uuid = '';
    tic_uuid_ja($uuid);   // ja gravat (la caixa no va rebre la resposta): no es torna a validar ni a gravar
    if (!is_array($in) || empty($in['lineas']) || !is_array($in['lineas'])) json_out(['error' => 'El ticket está vacío.'], 400);

    // Tiquet fet SENSE CONNEXIÓ (2.44, 21/11/2026) que la caixa envia ara: data i hora de quan es va fer, preus que es van cobrar,
    // i el número real és el següent de la Z oberta. Només efectiu o targeta (ni encàrrecs, ni crèdit, ni aparcats, ni devolucions).
    $off = null;
    if (!empty($in['offline']) && is_array($in['offline'])) {
        if ($uuid === '') json_out(['error' => 'Ticket sin conexión sin código: no se puede grabar.'], 400);
        $o = $in['offline']; $fo = (string)($o['fec'] ?? ''); $ho = (string)($o['hor'] ?? ''); $ro = (string)($o['ref'] ?? '');
        $ts = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fo) && preg_match('/^\d{1,2}:\d{2}:\d{2}$/', $ho) ? strtotime($fo . ' ' . $ho) : false;
        if (!$ts || $ts > time() + 3600 || $ts < time() - 31 * 86400) json_out(['error' => 'Ticket sin conexión con fecha no válida (' . $fo . ' ' . $ho . ').'], 400);
        if (!preg_match('/^T\d{1,5}-OFF-\d{1,7}$/', $ro)) json_out(['error' => 'Ticket sin conexión con referencia no válida.'], 400);
        if (!empty($in['enc']) || !empty($in['parking']) || !empty($in['devol'])) json_out(['error' => 'Sin conexión solo se graban tickets normales.'], 400);
        $off = ['ts' => $ts, 'ref' => $ro];
    }

    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]);
    if (!$caj) json_out(['error' => 'Elige un cajero.'], 400);
    if (!$off && cfg('presencia') !== false && !q1('SELECT 1 x FROM t13tra WHERE g_cod = ? AND g_act = 1', [(int)$caj['g_cod']])) json_out(['error' => $caj['g_des'] . ' no ha fichado la entrada (botón Presència).'], 403);
    $cli = null;
    if (!empty($in['cliente'])) {
        $cli = q1('SELECT cli_cod, cli_tarf, cli_nom FROM t12cli WHERE cli_cod = ?', [(int)$in['cliente']]);
        if (!$cli) json_out(['error' => 'Cliente no encontrado.'], 400);
    }
    // 2.79: client d'una altra botiga o de facturació (va al tiquet, no al fitxer de la botiga)
    $cliExt = !$cli && !empty($in['cliext']) && !$off ? cliext_valida($in['cliext']) : null;
    if (!empty($in['cliext']) && !$cli && !$off && !$cliExt) json_out(['error' => 'Cliente no encontrado.'], 400);
    if ($cliExt && !tic_cliext_tabla()) $cliExt = null;
    $tarifaDef = max(1, (int)($in['tarifa'] ?? 1));
    $cob = null;
    if (!empty($in['cobro'])) {
        $cob = q1('SELECT g_cod, g_des, g_cli, g_tip, g_val FROM t41tip WHERE g_cod = ? AND g_cobt = 1', [(int)$in['cobro']]);
        if (!$cob) json_out(['error' => 'Forma de cobro no válida.'], 400);
        if (((int)$cob['g_cod'] === 1 || (int)$cob['g_cli'] === 1) && !$cli) json_out(['error' => 'Esta forma de cobro necesita un cliente.'], 400);
    }
    $lineas = []; $tot = 0.0;
    foreach ($in['lineas'] as $i => $l) {
        $n = $i + 1;
        $can = round((float)($l['can'] ?? 0), 3);
        if ($can == 0.0 || abs($can) > 9999) json_out(['error' => 'Cantidad no válida en la línea ' . $n], 400);   // negativa = devolución
        $art = q1('SELECT * FROM t11art WHERE art_cod = ?', [(int)($l['art'] ?? 0)]); if ($art) $art = array_change_key_case($art, CASE_LOWER);
        if (!$art) json_out(['error' => 'Artículo inexistente en la línea ' . $n], 400);
        $tar = max(1, (int)($l['tar'] ?? 0) ?: $tarifaDef);
        $manual = !empty($l['man']) || (int)$art['art_pts'] === 1;     // precio escrito a mano o artículo de precio libre
        if ($off) $pre = round(max(0.0, (float)($l['pre'] ?? 0)), 4);   // sense connexió: el preu que es va cobrar (i que porta el paper)
        elseif ($manual) $pre = round(max(0.0, (float)($l['pre'] ?? 0)), 2);
        else {
            $pv = q1('SELECT pv1 FROM t11tar WHERE art_cod = ? AND art_tar = ?', [$art['art_cod'], $tar]) ?: q1('SELECT pv1 FROM t11tar WHERE art_cod = ? AND art_tar = 1', [$art['art_cod']]);
            $pre = round((float)($pv['pv1'] ?? 0), 4);
            if ($pre <= 0) $pre = round(max(0.0, (float)($l['pre'] ?? 0)), 2);   // sin precio en tarifa: usa el tecleado
            $po = ofer_preu((int)$art['art_cod'], date('Y-m-d'), $tar); if ($po !== null) $pre = round($po, 4);   // 3.13/3.18: preu de l'oferta d'avui (el de l'article mare)
        }
        $imp = round($can * $pre, 2);
        $tot += $imp;
        $lineas[] = [$art, $can, $pre, $imp, $tar];
    }
    $tot = round($tot, 2);
    $enc = null; $efeEnc = 0.0;            // recogida de un encargo: lo entregado a cuenta se descuenta
    if (!empty($in['enc'])) {
        $encN = enc_doc($in['enc']); $encY = any_posat();   // 5.58: pot ser un encàrrec fet l'any passat
        $enc = q1('SELECT tpv_doc, tpv_efe, tpv_tic, tpv_dia, tpv_win FROM t71enc WHERE tpv_doc = ?', [$encN]);
        if (!$enc || trim((string)$enc['tpv_tic']) !== '') json_out(['error' => 'Este encargo ya se recogió o se anuló.'], 409);
        $efeEnc = round((float)$enc['tpv_efe'], 2);
    }
    // 3.13-3.14: OFERTES. La venda d'avui no pot passar de la quantitat. A la recollida d'un encàrrec, l'encàrrec deixa de comptar i compta
    // el tiquet (així també els que s'hi afegeixin); sense connexió ja està venut: es compta però no es para.
    $ticEnc = false;
    if (!$off) {
        if ($enc) $ticEnc = ofer_ticenc_tabla();
        ofer_comprova(array_map(fn($x) => [(int)$x[0]['art_cod'], $x[1]], $lineas), date('Y-m-d'), (string)($in['clave_ofer'] ?? ''), $enc ? (int)$enc['tpv_doc'] : null);
    }
    any_torna();                           // el tiquet és de l'any del calaix
    // DEVOLUCIÓ (tiquet en negatiu, decidit 19/11/2026): el tiquet NO toca l'efectiu (tpv_efe 0, tpv_cob = el tipus de sortida)
    // i els diners que es tornen surten amb un MOVIMENT de sortida (t42mov g_tip 1, g_doc = nº tiquet). Només si a la caixa hi ha prou efectiu.
    // 5.35 (14/12/2026, l'usuari: «ya puedes hacer las devoluciones desde la caixa»): DEVOLUCIÓ A LA TARGETA. El datàfon ja ha tornat els diners
    // (devol.targeta = el pedido de Redsys); el tiquet negatiu va a la forma Targeta (tpv_cob) amb un moviment negatiu g_pag 'T': no toca l'efectiu.
    $dev = null; $devT = null;
    if ($tot < 0) {
        if (!empty($in['enc'])) json_out(['error' => 'Un encargo no puede quedar en negativo.'], 400);
        $dv = is_array($in['devol'] ?? null) ? $in['devol'] : [];
        if (!empty($dv['targeta'])) {
            if (!$cob || (int)$cob['g_cod'] === 1 || (int)$cob['g_val'] === 1) json_out(['error' => 'Devolución a la tarjeta: forma de cobro no válida.'], 400);
            $devT = ['ref' => mb_substr(preg_replace('/[^A-Za-z0-9]/', '', (string)$dv['targeta']), 0, 12), 'txt' => mb_substr(trim((string)($dv['texto'] ?? '')), 0, 20)];
        }
        if (!$devT && !empty($in['cobro'])) json_out(['error' => 'Un ticket en negativo se devuelve con un movimiento de salida.'], 400);
    }
    if ($tot < 0 && !$devT) {
        $dev = q1('SELECT g_cod, g_des FROM t41tip WHERE g_cod = ? AND g_sal = 1 AND g_tip = 1', [(int)($dv['tipo'] ?? 0)]);
        if (!$dev) json_out(['error' => 'Ticket en negativo: elige el movimiento de SALIDA con que se devuelve el dinero.'], 400);
        $dev['txt'] = mb_substr(trim((string)($dv['texto'] ?? '')), 0, 20);
        $zr0 = z_abierto(); $r0 = resumen_z((int)($zr0['num_z'] ?? 0));
        $caja0 = round((float)($zr0['tic_zant'] ?? 0) + $r0['efe'] + $r0['ent'] - $r0['sal'], 2);
        if ($caja0 + $tot < -0.004) json_out(['error' => 'NO HAY SUFICIENTE EFECTIVO EN CAJA para devolver ' . number_format(-$tot, 2, ',', '.') . ' € (en caja: ' . number_format($caja0, 2, ',', '.') . ' €).'], 400);
    }
    $deb = round(max(0.0, $tot - $efeEnc), 2);          // lo que queda por pagar
    // 4.54: cobrat sencer amb el CashDro → el que es paga baixa als 5 cèntims. La diferència (0,01-0,04) es treu d'una línia (la pesada més gran,
    // si n'hi ha; si no, la més gran), perquè el tiquet, la Z i l'efectiu de la caixa quadrin. Amb targeta o altres formes: el tiquet sencer.
    if (!empty($in['arrod5']) && !$cob && !$off && $tot > 0 && $deb > 0) {
        $arr = round($deb - floor(round($deb * 100) / 5) * 5 / 100, 2);
        if ($arr > 0) {
            $kA = null; $mA = -1.0; $pA = false;
            foreach ($lineas as $k => [$art0, $can0, , $imp0]) {
                if ($imp0 < $arr) continue;
                $pes0 = (int)$art0['art_pes'] === 1 || abs(fmod($can0, 1.0)) > 0.0005;
                if (($pes0 && !$pA) || ($pes0 === $pA && $imp0 > $mA)) { $kA = $k; $mA = $imp0; $pA = $pes0; }
            }
            if ($kA !== null) { $lineas[$kA][3] = round($lineas[$kA][3] - $arr, 2); $tot = round($tot - $arr, 2); $deb = round($deb - $arr, 2); }
        }
    }
    // Como TpvGen del tpvwin: con una forma de cobro, lo que se da en efectivo va a caja y EL RESTO a esa forma
    // (CRÈDIT = deuda del cliente en T44CRE; las otras = movimiento en T42 con el ticket y el cliente: así se ve dónde está el dinero).
    // g_val = "tiquet a 0" (invitación...): no admite efectivo y el ticket no suma importe.
    $esFiado = $cob && (int)$cob['g_cod'] === 1;
    $sinImp = $cob && (int)$cob['g_val'] === 1;
    $park = !empty($in['parking']) && is_array($in['parking']) ? ['z' => (int)($in['parking']['z'] ?? 0), 'doc' => (int)($in['parking']['doc'] ?? 0)] : null;
    if ($park && !q1('SELECT 1 x FROM t22pcab WHERE tpv_z = ? AND tpv_doc = ?', [$park['z'], $park['doc']])) json_out(['error' => 'Este ticket aparcado ya se cobró o se eliminó.'], 409);
    $resto = 0.0;
    if ($cob) {
        $efe = max(0.0, round((float)($in['efectivo'] ?? 0), 2));
        if ($sinImp && $efe != 0.0) json_out(['error' => $cob['g_des'] . ': el ticket va a 0, no se pone efectivo.'], 400);
        if (!$sinImp && $efe > 0 && $efe >= $deb) json_out(['error' => 'El efectivo ya cubre el total: cóbralo en efectivo.'], 400);
        $resto = $sinImp ? 0.0 : round($deb - $efe, 2);
        if ($esFiado && $resto <= 0) json_out(['error' => 'No se puede fiar un ticket sin importe positivo.'], 400);
        $camb = round($efe - $deb, 2);
    } elseif ($dev) {
        $efe = 0.0; $camb = 0.0;
    } else {
        $efe = round((float)($in['efectivo'] ?? 0), 2); if ($efe < $deb) json_out(['error' => 'El efectivo entregado no cubre el total.'], 400);
        $camb = round($efe - $deb, 2);
        if ($enc) $efe = $deb;                           // el cambio no se queda en caja y lo ya entregado a cuenta ya está en Moviments
    }

    if ($off && ($tot <= 0 || $esFiado || ($cob && (int)$cob['g_cli'] === 1))) json_out(['error' => 'Sin conexión solo se graban tickets en efectivo o tarjeta.'], 400);
    $zr = z_abierto();
    if (!$zr) json_out(['error' => 'No hay un Z abierto (tabla t23sal vacía).'], 500);
    $z = (int)$zr['num_z'];
    $tsT = $off ? $off['ts'] : time();   // sense connexió: l'hora de quan es va fer el tiquet
    $ahora = date('G:i', $tsT); $hms = date('H:i:s', $tsT); $tur = torn_hora($hms);
    $horTic = hora_seg() ? $hms : $ahora;               // el tiquet (t21cab/t21lin) porta els SEGONS; moviments i crèdits continuen amb H:MM
    $fec = date('Y-m-d', $tsT); $nom = mb_substr((string)$caj['g_des'], 0, 20);

    require_once __DIR__ . '/inc/vf_caixa.php';   // 4.19: VeriFactu (apagat)
    try { $vfT = vfc_ences(); } catch (Throwable $e) { error_log('tpvweb verifactu: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? err_msg($e) : $e->getMessage()], 500); }
    require_once __DIR__ . '/inc/prep_fab.php'; $prepF = prepfab_arts();   // 4.35
    $jaC = $park ? parking_quant($park['z'], $park['doc']) : [];   // 4.36: el que ja era al tiquet aparcat ja es va decidir si s'enviava
    $pdo = db();
    for ($try = 0; $try < 5; $try++) {
        if ($uuid !== '' && $try > 0) tic_uuid_ja($uuid);   // dues peticions del mateix tiquet alhora: l'altra ja l'ha gravat
        $pdo->beginTransaction();
        try {
            // 5.58.3 (16/12/2026, fleca360.com: 1062 en cobrar): també les línies; una còpia feta amb les botigues venent portava línies de tiquets sense capçalera
            $doc = max((int)(q1('SELECT MAX(tpv_doc) m FROM t21cab WHERE tpv_z = ?', [$z])['m'] ?? 0), (int)(q1('SELECT MAX(tpv_doc) m FROM t21lin WHERE tpv_z = ?', [$z])['m'] ?? 0)) + 1;
            if ($uuid !== '') ex('INSERT INTO tpw_tic_uuid (uuid, tienda, tpv_z, tpv_doc, total, pagar, cambio, tornat, creat, ref, fec_off) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [$uuid, !empty($_SESSION['en_empresa']) ? (int)($_SESSION['tienda_cod'] ?? 0) : 0, $z, $doc, $tot, $deb, $camb, $dev || $devT ? round(-$tot, 2) : 0, date('Y-m-d H:i:s'),
                 $off ? $off['ref'] : null, $off ? date('Y-m-d H:i:s', $off['ts']) : null]);
            ex('INSERT INTO t21cab (tpv_z, tpv_doc, tpv_fec, tpv_ser, tpv_cai, tpv_nom, tpv_cli, tpv_hor, tpv_tot, tpv_efe, tpv_can, tpv_tmon, tpv_cob, tpv_ten, tpv_win, tpv_tur) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
               [$z, $doc, $fec, '1', (int)$caj['g_cod'], $nom, $cli ? (int)$cli['cli_cod'] : null, $horTic, $sinImp ? 0 : $tot, $sinImp ? 0 : $efe, $sinImp ? 0 : $camb, 0, $cob ? (int)$cob['g_cod'] : ($dev ? (int)$dev['g_cod'] : null), 'A', term_nom(), $tur]);
            if ($cliExt) ex('INSERT INTO tpw_tic_cliext (tienda, tpv_z, tpv_doc, origen, cli_cod, cli_tie, cli_nom, creat) VALUES (?,?,?,?,?,?,?,?)',
                [!empty($_SESSION['en_empresa']) ? (int)($_SESSION['tienda_cod'] ?? 0) : 0, z_clau($z), $doc, $cliExt['o'], $cliExt['c'], $cliExt['tie'], $cliExt['n'], date('Y-m-d H:i:s')]);
            if ($dev) {              // la devolució: moviment de SORTIDA d'efectiu lligat al tiquet
                ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$z, $doc, $fec, $ahora, (int)$dev['g_cod'], mb_substr((string)$dev['g_des'], 0, 20), mb_substr('DEV. TIQ. ' . $doc . ($dev['txt'] !== '' ? ' ' . $dev['txt'] : ''), 0, 30), round(-$tot, 2),
                    $cli ? (int)$cli['cli_cod'] : null, $cli ? mb_substr((string)$cli['cli_nom'], 0, 30) : null, (int)$caj['g_cod'], $nom, 1]);
            }
            $nTerm = (int)(term_actual()['ter_cod'] ?? 0) ?: null;   // número de terminal a cada línia (tpv_term, com el tpvwin)
            foreach ($lineas as $k => [$art, $can, $pre, $imp, $tar])
                ex('INSERT INTO t21lin (tpv_z, tpv_doc, tpv_num, tpv_ser, tpv_fec, tpv_art, tpv_des, tpv_can, tpv_pre, tpv_imp, tpv_cai, tpv_cli, tpv_hor, tpv_gru, tpv_gcai, tpv_ten, tpv_term, tpv_tur) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$z, $doc, $k + 1, (string)$tar, $fec, (int)$art['art_cod'], mb_substr((string)$art['art_des'], 0, 30), $can, $pre, $imp, (int)$caj['g_cod'], $cli ? (int)$cli['cli_cod'] : null, $horTic, $art['art_ven'], $art['art_cai'], 'A', $nTerm, $tur]);
            stock_venta(array_filter($lineas, fn($l) => !isset($prepF[(int)$l[0]['art_cod']])));   // 4.35: el que es prepara a la botiga gasta matèries (inc/prep_fab.php), no estoc seu · con Control stock, lo vendido se descuenta del magatzem (T80ALM)
            // 2.95 (l'usuari): la descripció del cobrament del tiquet, com a Moviments: número del tiquet i nom del client
            $nomCliT = trim((string)($cli['cli_nom'] ?? ($cliExt['n'] ?? '')));
            $descT = mb_substr('TIQ. ' . $doc . ($nomCliT !== '' ? ' · ' . $nomCliT : ''), 0, 30);
            if ($esFiado) {          // el fiado crea la deuda pendiente en T44CRE
                ex('INSERT INTO ' . tcre() . ' (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_tot, g_sal, g_any) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$z, $doc, $fec, $ahora, 1, mb_substr((string)$cob['g_des'], 0, 20), $descT, $resto, (int)$cli['cli_cod'], mb_substr((string)$cli['cli_nom'], 0, 30), (int)$caj['g_cod'], $nom, 2, $tot, $resto, es_multi() ? substr((string)$fec, 0, 4) : (string)year()]);   // 5.58: l'any del tiquet (les Z tornen a començar cada any)
            } elseif ($devT) {       // 5.35: devolució a la targeta (import negatiu, g_pag 'T': no és efectiu del calaix)
                ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_pag) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$z, $doc, $fec, $ahora, (int)$cob['g_cod'], mb_substr((string)$cob['g_des'], 0, 20), mb_substr('DEV. TIQ. ' . $doc . ' P' . $devT['ref'] . ($devT['txt'] !== '' ? ' ' . $devT['txt'] : ''), 0, 30), $tot,
                    $cli ? (int)$cli['cli_cod'] : null, $nomCliT !== '' ? mb_substr($nomCliT, 0, 30) : null, (int)$caj['g_cod'], $nom, (int)$cob['g_tip'], 'T']);
            } elseif ($cob && $resto > 0) {   // tarjeta u otra forma: movimiento del resto (g_pag 'T' = cobro de ticket, no es efectivo de caja)
                ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_pag) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$z, $doc, $fec, $ahora, (int)$cob['g_cod'], mb_substr((string)$cob['g_des'], 0, 20), $descT, $resto, $cli ? (int)$cli['cli_cod'] : null, $nomCliT !== '' ? mb_substr($nomCliT, 0, 30) : null, (int)$caj['g_cod'], $nom, (int)$cob['g_tip'], 'T']);
            }
            if ($enc) { any_posa($encY); ex("UPDATE t71enc SET tpv_tic = 'SI' WHERE tpv_doc = ?", [(int)$enc['tpv_doc']]); any_torna(); }
            if ($ticEnc) ex('INSERT IGNORE INTO `' . ofer_base() . '`.ofertes_ticenc (tienda, `any`, tpv_z, tpv_doc, enc) VALUES (COALESCE(@tienda, 0), ?, ?, ?, ?)', [$encY, $encY === any_ara() ? $z : -$z, $doc, (int)$enc['tpv_doc']]);   // l'any és el de l'encàrrec; Z negativa = tiquet d'un altre any   // 3.13: no es compta dos cops a les ofertes
            if ($park) { ex('DELETE FROM t22plin WHERE tpv_z = ? AND tpv_doc = ?', [$park['z'], $park['doc']]); ex('DELETE FROM t22pcab WHERE tpv_z = ? AND tpv_doc = ?', [$park['z'], $park['doc']]); }
            vfc_registra($vfT, $z, $doc, $fec, $lineas, $sinImp ? 0.0 : $tot);
            $pdo->commit();
            // 5.148 (22/12/2026, l'usuari: «si ha venido de un encargo, de una plantilla o de un parking, esto lo puedes controlar»): d'on ve el tiquet.
            //   M = encàrrec fet a mà · P = de plantilla · W = web · A = Amics · K = tiquet aparcat (parking). Fora de la transacció: mai atura la venda.
            if ($enc || $park) tic_orig_desa($z, $doc, $enc ? (trim((string)$enc['tpv_win']) === 'WEB' ? 'W' : (trim((string)$enc['tpv_win']) === 'OBS' ? 'A' : (trim((string)$enc['tpv_dia']) === 'SI' ? 'P' : 'M'))) : 'K',
                $enc ? 'ENC ' . (int)$enc['tpv_doc'] : 'PARK Z' . $park['z'] . '-' . $park['doc']);
            if (!empty($in['df']) && ($devT || ($cob && $resto > 0))) tic_df_desa($in['df'], $z, $doc, $devT ? 'D' : 'P', $devT ? $tot : $resto);   // 5.60: fora de la transacció (mai atura la venda)
            // 4.36: el que es cobra i s'ha de preparar (cafeteria, cuina...) surt a l'aparell. Ni encàrrecs, ni devolucions, ni tiquets fets sense connexió. Mai no para la venda
            $feErr = 0;
            $vivC = !$off && is_array($in['viva'] ?? null) ? $in['viva'] : null;   // 5.123: també un encàrrec passat a tiquet (la Caixa només hi posa el que s'ha afegit)   // 4.37: ja ha anat sortint a la tauleta mentre es feia el tiquet; ara se li posa el número
            if ($vivC) { try { if (($B = feina_base()) !== '' && feina_viva($B, $vivC, $z, $doc)['no']) $feErr = 1; } catch (Throwable $e) { $feErr = 1; error_log('tpvweb feina cobrar: ' . $e->getMessage()); } }
            if (!$vivC && !$enc && !$dev && !$devT && !$off) { try { if (($B = feina_base()) !== '') {
                $tieF = (int)($_SESSION['tienda_cod'] ?? 0); $lsF = []; $noF = [];
                foreach ($lineas as $k => $x) { $ka = (int)$x[0]['art_cod']; $pk = is_array($in['prep'][$k] ?? null) ? $in['prep'][$k] : []; $lsF[] = ['art' => $ka, 'can' => $x[1], 'nota' => is_string($pk['n'] ?? null) ? $pk['n'] : '']; $noF[$ka] = trim((string)$x[0]['art_des']); $jaC[$ka] = ($jaC[$ka] ?? 0) + max(0.0, (float)($pk['ja'] ?? 0)); }
                if ($envF = tb_com_auto($B, $tieF, $lsF, $jaC)) tb_com_cobrat($B, $tieF, $z, $doc, $envF, $noF, $park ? tb_com_tiquet($B, $tieF, $park['z'], $park['doc'])['taula'] : '', $nom);
            } } catch (Throwable $e) { $feErr = 1; error_log('tpvweb feina cobrar: ' . $e->getMessage()); } }
            if ($park && ($B = feina_base()) !== '') tb_com_tanca($B, (int)($_SESSION['tienda_cod'] ?? 0), $park['z'], $park['doc'], false, $z, $doc);   // 4.33: el que falta per preparar es queda a la llista
            prepfab_venda(array_map(fn($l) => (int)$l[0]['art_cod'], $lineas), $z, $fec);   // 4.35: la fabricació del dia de la botiga (cafès, entrepans...)
            json_out(['ok' => true, 'z' => $z, 'doc' => $doc, 'total' => $tot, 'pagar' => $deb, 'cambio' => $camb, 'tornat' => $dev || $devT ? round(-$tot, 2) : 0, 'targeta' => $devT ? 1 : 0, 'feErr' => $feErr]);
        } catch (PDOException $e) {
            $pdo->rollBack();
            if (!in_array((string)($e->errorInfo[0] ?? $e->getCode()), ['23000', '40001'], true) || $try === 4) json_out(['error' => 'No se pudo grabar: ' . err_msg($e)], 500);
            usleep(random_int(20000, 120000));   // otra caja cogió el mismo número (o bloqueo): reintenta
        } catch (Throwable $e) {   // 4.19: VeriFactu no ha pogut registrar el tiquet: no es grava res
            if (!$vfT) throw $e;
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('tpvweb verifactu: ' . $e->getMessage()); json_out(['error' => $e->getMessage()], 400);
        }
    }
}

// 3.24 (l'usuari: «la pregunta de seguretat i que no es pot vendre és en el moment que cliquem l'article per fer un encàrrec; ja no ha d'arribar
// al tiquet»): en TOCAR un article de diada / oferta, la caixa pregunta si hi cap (amb el que ja porta el tiquet). Amb el codi d'un administrador, sí.
// 4.25: en TOCAR un article fent un encàrrec, si ja és fora d'hora es mira si és a l'ordre de producció d'aquell dia
if ($a === 'enc_hores' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: []; $f = (string)($in['fecha'] ?? '');
    // 4.26: ja no es para: si passa dels límits, s'avisa que en desar s'haurà de confirmar amb l'obrador
    $x = preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) && ($eb = enc_hores_base()) !== '' ? (enc_hores_mira([(int)($in['art'] ?? 0) => (float)($in['can'] ?? 1)], $f, $eb, (int)($_SESSION['tienda_cod'] ?? 0))[(int)($in['art'] ?? 0)] ?? null) : null;
    json_out(['ok' => 1, 'tard' => $x && $x['mot'] === 'C' ? $x['text'] : '']);
}
if ($a === 'ofer_mira' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $f = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['fecha'] ?? '')) ? (string)$in['fecha'] : date('Y-m-d');
    $lin = [];
    foreach ((array)($in['lineas'] ?? []) as $l) if (is_array($l)) $lin[] = [(int)($l['art'] ?? 0), (float)($l['can'] ?? 0)];
    $noEnc = !empty($in['enc']) ? enc_doc($in['enc']) : null;   // encàrrec que es modifica o es recull: no es compta (ja hi és a les línies)
    $falta = ofer_mira($lin, $f, $noEnc);
    if (!$falta) json_out(['ok' => 1]);
    $cla = trim((string)($in['clave'] ?? ''));
    if ($cla !== '') {
        if (freno_bloqueado('cod') && !desbloquear_maestra($cla)) json_out(['error' => 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.'], 429);
        if (ofer_admin($cla)) { freno_ok('cod'); json_out(['ok' => 1, 'clau' => 1]); }
        freno_fallo('cod'); usleep(700000);
        json_out(['error' => 'Codi incorrecte o sense permís per passar-se de la quantitat.', 'oferta' => 1, 'falta' => $falta]);
    }
    json_out(['error' => implode("\n", $falta), 'oferta' => 1, 'falta' => $falta]);
}
if ($a === 'art_buscar') {
    $qs = trim((string)($_GET['q'] ?? '')); if ($qs === '') json_out([]);
    if (ctype_digit($qs)) json_out(q('SELECT art_cod c, art_des d FROM t11art WHERE art_cod = ? OR art_des LIKE ? ORDER BY art_des LIMIT 20', [(int)$qs, '%' . $qs . '%']));
    json_out(q('SELECT art_cod c, art_des d FROM t11art WHERE art_des LIKE ? ORDER BY art_des LIMIT 20', ['%' . $qs . '%']));
}
/** Comentari de l'article com a camp memo (articles.art_memo de la base de l'empresa, el que s'escriu a la fitxa de l'Oficina; 19/11/2026).
 *  Només amb multiempresa: la base de l'empresa és empresas.base_datos de la central (la del TPV és la de vistes). Sense res → ''. */
/** Hora del tiquet amb SEGONS (19/11/2026): tpv_hor de t21cab/t21lin passa de VARCHAR(5) a VARCHAR(8) la primera vegada (a la base de
 *  l'empresa amb multiempresa; ampliar un VARCHAR curt és instantani a MariaDB). Torna true si ja hi caben els segons. */
function hora_seg(): bool {
    if (!empty($_SESSION['hor8'])) return true;
    if (cfg('driver') !== 'mysql') return false;
    try {
        $base = es_multi() ? base_empresa() : (string)(q1('SELECT DATABASE() b')['b'] ?? '');
        if (!nombre_base_ok($base)) return false;
        foreach (['t21cab', 't21lin'] as $t) {
            $c = q1('SELECT CHARACTER_MAXIMUM_LENGTH l FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?', [$base, $t, 'tpv_hor']);
            if (!$c) return false;
            if ((int)$c['l'] < 8) db()->exec("ALTER TABLE `$base`.`$t` MODIFY tpv_hor VARCHAR(8) NULL");
        }
        $_SESSION['hor8'] = 1; return true;
    } catch (Throwable $e) { error_log('tpvweb hora_seg: ' . $e->getMessage()); return false; }
}
function art_memo_oficina(int $art): string {
    if (!es_multi()) return '';
    try {
        $base = base_empresa();
        if (!nombre_base_ok($base)) return '';
        return trim((string)(q1("SELECT art_memo FROM `$base`.articles WHERE art_cod = ?", [$art])['art_memo'] ?? ''));
    } catch (Throwable $e) { return ''; }   // encara sense la columna (no s'ha obert cap fitxa d'article a l'Oficina) o sense permís
}
// ---------- 3.05: FABRICACIÓ AUTOMÀTICA (Control stock): quant en falta d'un producte de fabricació, i fer-lo (SÍ de la caixa) ----------
if ($a === 'fab_falta') {
    require_once __DIR__ . '/inc/fab_auto.php';
    json_out(['falta' => fabauto_falta((int)($_GET['art'] ?? 0), (float)str_replace(',', '.', (string)($_GET['can'] ?? '0')))]);
}
if ($a === 'fab_auto' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); session_write_close();
    require_once __DIR__ . '/inc/fab_auto.php';
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    try { json_out(['ok' => 1, 'msg' => fabauto_fer((int)($in['art'] ?? 0), round((float)($in['can'] ?? 0), 3))]); }
    catch (Throwable $e) { error_log('tpvweb fab_auto: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? 'No es pot fabricar ara (base de dades).' : $e->getMessage()]); }
}
// ---------- ARTÍCULO: comentario y alérgenos (botones Comentari / Al·lèrgens) ----------
if ($a === 'art_info') {
    $c = (int)($_GET['c'] ?? 0);
    $art = q1('SELECT art_cod, art_des, art_tex FROM t11art WHERE art_cod = ?', [$c]);
    if (!$art) json_out(['error' => 'Artículo no encontrado.'], 404);
    $al = [];
    try {
        $codes = array_map(fn($r) => (int)$r['c'], q('SELECT art_ale c FROM t11alerg WHERE art_cod = ?', [$c]));
        if ($codes) foreach (q('SELECT em_cod c, tit1 t1, tit2 t2, des1 d1, des2 d2 FROM ' . tcom('t52alerg') . ' ORDER BY em_cod') as $r)
            if (in_array((int)$r['c'], $codes, true)) $al[] = ['c' => (int)$r['c'], 't1' => trim((string)$r['t1']), 't2' => trim((string)$r['t2']), 'd1' => trim((string)$r['d1']), 'd2' => trim((string)$r['d2'])];
    } catch (Throwable $e) {}
    $tex = trim((string)$art['art_tex']);
    $memo = art_memo_oficina($c);                                               // primer el comentari MEMO de la fitxa de la Oficina
    if ($memo !== '') $tex = $memo;
    elseif (preg_match('/\.(rtf|txt)$/i', $tex)) {                                 // como el tpvwin: art_tex es el nombre del archivo del comentario (llega en Rebre dades)
        try { $tex = trim((string)(q1('SELECT tex FROM ' . tcom('tpv_textos') . ' WHERE nom = ?', [strtoupper(basename(str_replace('\\', '/', $tex)))])['tex'] ?? '')); } catch (Throwable $e) { $tex = ''; }
    }
    json_out(['d' => $art['art_des'], 'tex' => $tex, 'ale' => $al]);
}
// ---------- ENCARGOS (T71ENC / T71ENCL) ----------
// LUPA de la pantalla ENCÀRRECS: busca encàrrecs pendents de qualsevol dia (des de fa 7 dies) pel nom, el telèfon, el codi de client o el nº
if ($a === 'enc_cerca') {
    $s = trim((string)($_GET['q'] ?? '')); if (mb_strlen($s) < 2 && !ctype_digit($s)) json_out([]);
    $l = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $s) . '%';
    $cod = preg_match('/^(20\d\d)\s*-\s*(\d{1,7})$/', $s, $m) ? $m : null;   // 5.58: «2027-15»
    $w = 'e.tpv_nomc LIKE ?'; $p = [$l];
    $dig = preg_replace('/\D/', '', $s);
    if (strlen($dig) >= 3 && !$cod) { $w .= " OR REPLACE(COALESCE(e.tpv_tel, ''), ' ', '') LIKE ?"; $p[] = '%' . $dig . '%'; }
    if ($cod) { $w .= ' OR (e.tpv_doc = ? AND COALESCE(@any, 0) = ?)'; array_push($p, (int)$cod[2], (int)$cod[1]); }
    if (ctype_digit($s)) { $w .= ' OR e.tpv_doc = ? OR e.tpv_cli = ?'; array_push($p, (int)$s, (int)$s); }
    $p[] = date('Y-m-d', strtotime('-7 days'));
    json_out(array_slice(enc_ordena(enc_anys(fn() => q("SELECT e.tpv_doc doc, e.tpv_fec f, e.tpv_hor h, e.tpv_nomc n, e.tpv_tel tel, e.tpv_tot t, e.tpv_efe efe, (CASE WHEN e.tpv_win = 'WEB' THEN 1 ELSE 0 END) wb, (CASE WHEN e.tpv_win = 'OBS' THEN 1 ELSE 0 END) ob FROM t71enc e
                WHERE ($w) AND (e.tpv_tic IS NULL OR e.tpv_tic = '') AND e.tpv_fec >= ? ORDER BY e.tpv_fec, e.tpv_hor, e.tpv_doc LIMIT 40", $p)), ['f', 'h']), 0, 40));
}
// ENCÀRRECS WEB D'ALTRES BOTIGUES (TPV 4.03, 05/12/2026). L'usuari: «si hi ha alguna modificació, passa per qualsevol botiga
// nostra per pagar o modificar amb el número d'encàrrec». Les taules de la base de l'Oficina porten tienda + any: des de la mateixa
// connexió (mateix servidor) s'arriba a les de les altres botigues amb `base`.taula. Cobrar aquí = diners a compte de l'encàrrec
// (la botiga que el lliura ja ho descompta); Portar aquí = passa a ser un encàrrec d'aquesta botiga (per modificar-lo o recollir-lo aquí).
function encw_base(): string {
    if (empty($_SESSION['en_empresa'])) throw new RuntimeException("Aquesta botiga no treballa amb l'Oficina.");
    $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) throw new RuntimeException("Aquesta botiga no treballa amb l'Oficina.");
    return $B;
}
function encw_botiga(string $B, int $t): string {
    try { $n = trim((string)(q1("SELECT em_nom FROM `$B`.t49ten WHERE em_cod = ? LIMIT 1", [$t])['em_nom'] ?? '')); } catch (Throwable $e) { $n = ''; }
    return $n !== '' ? $n : 'Botiga ' . $t;
}
// AVÍS D'ENCÀRREC WEB NOU (Caixa 4.07, 05/12/2026). L'usuari: «quan fan un encàrrec per web de la diada, ha de fer un avís a l'Oficina i un
// avís a la botiga que el vegi la dependenta, la seva icona en verd parpellejant fins que el miren» · «l'avís és per a la botiga que té
// l'encàrrec». web_enc.vist_bot = quan la botiga l'ha mirat (NULL = encara no); els d'abans d'aquesta versió queden com a vistos (2000-01-01).
function encw_cols(string $B): void {
    if (!empty($_SESSION['encw_cols'])) return;
    try {
        ex("ALTER TABLE `$B`.web_enc ADD COLUMN IF NOT EXISTS vist_bot DATETIME NULL DEFAULT '2000-01-01 00:00:00'");
        ex("ALTER TABLE `$B`.web_enc ADD COLUMN IF NOT EXISTS vist_bot_per VARCHAR(40) NULL");
        ex("ALTER TABLE `$B`.web_enc ADD COLUMN IF NOT EXISTS vist_of DATETIME NULL DEFAULT '2000-01-01 00:00:00'");
        $_SESSION['encw_cols'] = 1;
    } catch (Throwable $e) { error_log('tpvweb encw_cols: ' . $e->getMessage()); }
}
if ($a === 'encw_nous') {
    try { $B = encw_base(); } catch (Throwable $e) { json_out([]); }
    encw_cols($B);
    $t = (int)($_SESSION['tienda_cod'] ?? 0);
    try {
        json_out(array_map(fn($r) => ['doc' => enc_codi((int)$r['doc'], (int)$r['any'])] + $r, q("SELECT w.`any`, w.tpv_doc doc, e.tpv_fec f, e.tpv_hor h, e.tpv_nomc n, e.tpv_tot t, (CASE WHEN e.tpv_win = 'OBS' THEN 1 ELSE 0 END) ob
                    FROM `$B`.web_enc w JOIN `$B`.t71enc e ON e.tienda = w.tienda AND e.`any` = w.`any` AND e.tpv_doc = w.tpv_doc
                    WHERE w.tienda = ? AND w.vist_bot IS NULL ORDER BY w.id LIMIT 20", [$t])));
    } catch (Throwable $e) { error_log('tpvweb encw_nous: ' . $e->getMessage()); json_out([]); }
}
if ($a === 'encw_vist' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    try { $B = encw_base(); } catch (Throwable $e) { json_out(['error' => $e->getMessage()], 400); }
    $t = (int)($_SESSION['tienda_cod'] ?? 0); $n = 0;
    foreach ((array)($in['docs'] ?? []) as $d) {
        $n += ex("UPDATE `$B`.web_enc SET vist_bot = ?, vist_bot_per = ? WHERE tienda = ? AND `any` = ? AND tpv_doc = ? AND vist_bot IS NULL",
                 [date('Y-m-d H:i:s'), mb_substr((string)($in['cajero'] ?? ''), 0, 40), $t, (int)($d['any'] ?? 0), enc_num_de($d['doc'] ?? 0)]);
    }
    json_out(['ok' => 1, 'n' => $n]);
}
if ($a === 'encw_cerca') {
    $s = trim((string)($_GET['q'] ?? '')); if (mb_strlen($s) < 2 && !ctype_digit($s)) json_out([]);
    try { $B = encw_base(); } catch (Throwable $e) { json_out([]); }
    $t = (int)($_SESSION['tienda_cod'] ?? 0);
    // 5.58: amb l'any, «2027-57», «ENC 1-2027-57» i «T1 E2027-57» (concepte del Bizum)
    if (preg_match('/^(?:ENC\s*)?(20\d\d)\s*-\s*(\d{1,7})$/i', $s, $m)) { $w = 'w.`any` = ? AND w.tpv_doc = ?'; $p = [(int)$m[1], (int)$m[2]]; }
    elseif (preg_match('/^(?:ENC\s*|T\s*)?(\d{1,4})\s*[-\/ ]?\s*E?\s*(20\d\d)-(\d{1,7})$/i', $s, $m)) { $w = 'w.tienda = ? AND w.`any` = ? AND w.tpv_doc = ?'; $p = [(int)$m[1], (int)$m[2], (int)$m[3]]; }
    elseif (preg_match('/^(?:ENC\s*)?(\d{1,4})\s*[-\/ ]\s*(\d{1,7})$/i', $s, $m) || preg_match('/^T\s*(\d{1,4})\s*[-\/]?\s*E\s*(\d{1,7})$/i', $s, $m)) { $w = 'w.tienda = ? AND w.tpv_doc = ?'; $p = [(int)$m[1], (int)$m[2]]; }   // concepte del Bizum «ENC 1-57»
    else {
        $w = 'e.tpv_nomc LIKE ?'; $p = ['%' . str_replace(['%', '_'], ['\\%', '\\_'], $s) . '%'];
        $dig = preg_replace('/\D/', '', $s);
        if (strlen($dig) >= 3) { $w .= " OR REPLACE(COALESCE(e.tpv_tel, ''), ' ', '') LIKE ?"; $p[] = '%' . $dig . '%'; }
        if (ctype_digit($s)) { $w .= ' OR w.tpv_doc = ?'; $p[] = (int)$s; }
    }
    try {
        $r = q("SELECT w.tienda, w.`any`, w.tpv_doc doc, e.tpv_fec f, e.tpv_hor h, e.tpv_nomc n, e.tpv_tel tel, e.tpv_tot t, e.tpv_efe efe, e.tpv_des1 obs
                FROM `$B`.web_enc w JOIN `$B`.t71enc e ON e.tienda = w.tienda AND e.`any` = w.`any` AND e.tpv_doc = w.tpv_doc
                WHERE w.tienda <> ? AND (e.tpv_tic IS NULL OR e.tpv_tic = '') AND e.tpv_fec >= ? AND ($w) ORDER BY e.tpv_fec, e.tpv_hor, w.tpv_doc LIMIT 20",
               array_merge([$t, date('Y-m-d', strtotime('-7 days'))], $p));
    } catch (Throwable $e) { error_log('tpvweb encw_cerca: ' . $e->getMessage()); json_out([]); }
    foreach ($r as &$x) { $x['bn'] = encw_botiga($B, (int)$x['tienda']); $x['doc'] = enc_codi((int)$x['doc'], (int)$x['any']); } unset($x);
    json_out($r);
}
// 5.119 (21/12/2026, l'usuari: «hemos de consultar los encargos entre cangirabent i riera.fleca360.com» · «cangirabent solo consulta los
// encargos»): la lupa també busca a l'altra web per l'enllaç de Botiga web (erpweb/inc/enllac.php). NOMÉS CONSULTA.
function encx_conf(): array {
    try { $B = encw_base(); $r = []; foreach (q("SELECT clau, valor FROM `$B`.web_conf WHERE clau IN ('enl_web', 'enl_clau')") as $x) $r[(string)$x['clau']] = (string)$x['valor']; return $r; }
    catch (Throwable $e) { return []; }
}
if ($a === 'encx_cerca' || $a === 'encx_lin') {
    require_once dirname(__DIR__) . '/erpweb/inc/enllac.php';
    $cf = encx_conf(); if (($cf['enl_web'] ?? '') === '') json_out($a === 'encx_cerca' ? ['l' => []] : ['error' => "No hi ha enllaç amb l'altra web."]);
    $p = $a === 'encx_cerca' ? ['acc' => 'cerca', 'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 40)]
                             : ['acc' => 'lin', 'tienda' => (int)($_GET['tienda'] ?? 0), 'any' => (int)($_GET['any'] ?? 0), 'doc' => (int)($_GET['doc'] ?? 0)];
    $j = enl_crida($cf['enl_web'], $cf['enl_clau'] ?? '', $p); $j['web'] = $cf['enl_web'];
    json_out($j);
}
if (($a === 'encw_cobrar' || $a === 'encw_portar') && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    try { $B = encw_base(); } catch (Throwable $e) { json_out(['error' => $e->getMessage()], 400); }
    $t = (int)($_SESSION['tienda_cod'] ?? 0); $tO = (int)($in['tienda'] ?? 0); $yO = (int)($in['any'] ?? 0); $dO = enc_num_de($in['doc'] ?? 0);
    if ($tO < 1 || $tO === $t || !$yO || !$dO) json_out(['error' => 'Encàrrec no vàlid.'], 400);
    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]); if (!$caj) json_out(['error' => 'Tria el caixer.'], 400);
    $aqui = encw_botiga($B, $t); $alla = encw_botiga($B, $tO);
    if ($a === 'encw_cobrar') {
        $zr = z_abierto(); $z = (int)($zr['num_z'] ?? 0); if (!$z) json_out(['error' => 'No hi ha cap Z obert.'], 500);
        $fc = (int)($in['cobro'] ?? 0); $tip = null; $cob = null;
        if ($fc === 0) { $tip = q1('SELECT g_cod, g_des FROM t41tip WHERE g_enc = 1 AND g_tip = 0 ORDER BY g_cod LIMIT 1');
            if (!$tip) json_out(['error' => 'Falta un tipus de moviment d\'entrada marcat per a encàrrecs (Funcions → Tipus moviments).'], 500); }
        else { $cob = q1('SELECT g_cod, g_des, g_cli, g_tip, g_val FROM t41tip WHERE g_cod = ? AND g_cobt = 1', [$fc]);
            if (!$cob || (int)$cob['g_val'] === 1 || (int)$cob['g_cod'] === 1 || (int)$cob['g_cli'] === 1) json_out(['error' => 'Forma de pagament no vàlida per a aquest cobrament.'], 400); }
        $pdo = db(); $pdo->beginTransaction();
        try {
            $e = q1("SELECT tpv_tot, tpv_efe, tpv_tic, tpv_nomc FROM `$B`.t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ? FOR UPDATE", [$tO, $yO, $dO]);
            if (!$e || trim((string)$e['tpv_tic']) !== '') throw new RuntimeException("Aquest encàrrec ja s'ha recollit o no existeix.");
            if (!q1("SELECT 1 x FROM `$B`.web_enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", [$tO, $yO, $dO])) throw new RuntimeException('Només es poden cobrar aquí els encàrrecs fets per internet.');   // 4.20
            $falta = round((float)$e['tpv_tot'] - (float)$e['tpv_efe'], 2);
            if ($falta <= 0.004) throw new RuntimeException('Aquest encàrrec ja està pagat.');
            ex("UPDATE `$B`.t71enc SET tpv_efe = tpv_tot, tpv_des1 = ? WHERE tienda = ? AND `any` = ? AND tpv_doc = ?",
               [mb_substr('WEB · PAGAT A ' . mb_strtoupper($aqui), 0, 36), $tO, $yO, $dO]);
            ex("UPDATE `$B`.web_enc SET pagat = ?, pagat_per = ? WHERE tienda = ? AND `any` = ? AND tpv_doc = ? AND pagat IS NULL", [date('Y-m-d H:i:s'), mb_substr('Botiga ' . $aqui, 0, 40), $tO, $yO, $dO]);
            $nomc = mb_substr((string)$e['tpv_nomc'], 0, 30); $txt = mb_substr('ENC WEB ' . $tO . '-' . enc_codi($dO, $yO) . ' ' . $nomc, 0, 30);
            if ($tip) ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                         [$z, null, date('Y-m-d'), date('G:i'), (int)$tip['g_cod'], mb_substr((string)$tip['g_des'], 0, 20), $txt, $falta, 1, $nomc, (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 20), 0]);
            else ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_pag) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$z, null, date('Y-m-d'), date('G:i'), (int)$cob['g_cod'], mb_substr((string)$cob['g_des'], 0, 20), $txt, $falta, 1, $nomc, (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 20), (int)$cob['g_tip'], 'T']);
            $pdo->commit();
        } catch (RuntimeException $x) { $pdo->rollBack(); json_out(['error' => $x->getMessage()], 409); }
        catch (Throwable $x) { $pdo->rollBack(); error_log('tpvweb encw_cobrar: ' . $x->getMessage()); json_out(['error' => "No s'ha pogut cobrar: " . err_msg($x)], 500); }
        json_out(['ok' => true, 'imp' => $falta, 'alla' => $alla]);
    }
    // PORTAR AQUÍ: la capçalera i les línies passen a aquesta botiga i any amb el número següent d'aquí
    $pdo = db(); $pdo->beginTransaction();
    try {
        any_posa(enc_any_nou()); $v = q1('SELECT @tienda t, @any y'); $yA = (int)($v['y'] ?? 0); if ((int)($v['t'] ?? 0) !== $t || $yA < 2000) throw new RuntimeException('La sessió no té botiga: torna a entrar.');
        $e = q1("SELECT * FROM `$B`.t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ? FOR UPDATE", [$tO, $yO, $dO]);
        if (!$e || trim((string)$e['tpv_tic']) !== '') throw new RuntimeException("Aquest encàrrec ja s'ha recollit o no existeix.");
        if (!q1("SELECT 1 x FROM `$B`.web_enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", [$tO, $yO, $dO])) throw new RuntimeException('Només es poden portar els encàrrecs fets per internet.');
        $nou = (int)(q1("SELECT MAX(tpv_doc) m FROM `$B`.t71enc WHERE tienda = ? AND `any` = ? FOR UPDATE", [$t, $yA])['m'] ?? 0) + 1;
        $ls = q("SELECT * FROM `$B`.t71encl WHERE tienda = ? AND `any` = ? AND tpv_doc = ? ORDER BY tpv_num", [$tO, $yO, $dO]);
        $ins = function (string $taula, array $r) use ($B): void {
            $c = array_keys($r); foreach ($c as $k) if (!preg_match('/^[A-Za-z0-9_]+$/', $k)) throw new RuntimeException('Columna no vàlida.');
            ex("INSERT INTO `$B`.$taula (`" . implode('`, `', $c) . '`) VALUES (' . implode(',', array_fill(0, count($c), '?')) . ')', array_values($r));
        };
        $e['tienda'] = $t; $e['any'] = $yA; $e['tpv_doc'] = $nou; $ins('t71enc', $e);
        foreach ($ls as $l) { $l['tienda'] = $t; $l['any'] = $yA; $l['tpv_doc'] = $nou; $ins('t71encl', $l); }
        ex("DELETE FROM `$B`.t71encl WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", [$tO, $yO, $dO]);
        ex("DELETE FROM `$B`.t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", [$tO, $yO, $dO]);
        ex("DELETE FROM `$B`.web_enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", [$t, $yA, $nou]);   // si en quedava un de vell amb aquest número
        ex("UPDATE `$B`.web_enc SET tienda = ?, `any` = ?, tpv_doc = ? WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", [$t, $yA, $nou, $tO, $yO, $dO]);
        $pdo->commit();
    } catch (RuntimeException $x) { $pdo->rollBack(); json_out(['error' => $x->getMessage()], 409); }
    catch (Throwable $x) { $pdo->rollBack(); error_log('tpvweb encw_portar: ' . $x->getMessage()); json_out(['error' => "No s'ha pogut portar: " . err_msg($x)], 500); }
    // 5.92: si és un obsequi dels Amics, la fitxa de l'amic segueix l'encàrrec (botiga i número nous)
    if (trim((string)$e['tpv_win']) === 'OBS') try { ex("UPDATE `$B`.mkt_obs SET tienda = ?, `any` = ?, tpv_doc = ? WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", [$t, $yA, $nou, $tO, $yO, $dO]); }
        catch (Throwable $x) { error_log('tpvweb amics portar: ' . $x->getMessage()); }
    $av = enc_v2_porta([$tO, $yO, $dO], [$t, $yA, $nou], substr((string)$e['tpv_fec'], 0, 10), '`' . $B . '`.');   // 4.26: l'albarà del viatge 2
    try { registre_tpv('encw_portar', "de botiga $tO nº $yO-$dO a botiga $t nº $yA-$nou", (int)$caj['g_cod']); } catch (Throwable $x) {}
    json_out(['ok' => true, 'doc' => enc_codi($nou, $yA), 'fec' => (string)$e['tpv_fec'], 'alla' => $alla, 'avis' => $av]);
}
if ($a === 'enc_lista') {
    $todos = !empty($_GET['todos']);
    $w = $todos ? '' : ' AND e.tpv_fec >= ?';
    $p = $todos ? [] : [date('Y-m-d', strtotime('-3 days'))];
    json_out(array_slice(enc_ordena(enc_anys(fn() => q("SELECT e.tpv_doc doc, e.tpv_fec f, e.tpv_hor h, e.tpv_nomc n, e.tpv_tel tel, e.tpv_tot t, e.tpv_efe efe, e.tpv_des1 obs, e.tpv_nom caj, (SELECT COUNT(*) FROM t71encl l WHERE l.tpv_doc = e.tpv_doc) nl FROM t71enc e WHERE (e.tpv_tic IS NULL OR e.tpv_tic = '')" . $w . " ORDER BY e.tpv_fec, e.tpv_hor, e.tpv_doc LIMIT 150", $p)), ['f', 'h']), 0, 150));
}
// Observaciones del encargo: el tpvwin las guarda en líneas de 36 (TPV_DES1..DES5)
// 4.17 (l'usuari: «a la impressió del client, entre el total i el rètol, les observacions»): les 12 línies separades per salt de línia
const ENC_OBSL = "CONCAT_WS(CHAR(10), COALESCE(e.tpv_des1,''), COALESCE(e.tpv_des2,''), COALESCE(e.tpv_des3,''), COALESCE(e.tpv_des4,''), COALESCE(e.tpv_des5,''), COALESCE(e.tpv_des6,''), COALESCE(e.tpv_des7,''), COALESCE(e.tpv_des8,''), COALESCE(e.tpv_des9,''), COALESCE(e.tpv_des10,''), COALESCE(e.tpv_des11,''), COALESCE(e.tpv_des12,''))";
const ENC_OBS = "TRIM(CONCAT_WS(' / ', NULLIF(e.tpv_des1,''), NULLIF(e.tpv_des2,''), NULLIF(e.tpv_des3,''), NULLIF(e.tpv_des4,''), NULLIF(e.tpv_des5,''), NULLIF(e.tpv_des6,''), NULLIF(e.tpv_des7,''), NULLIF(e.tpv_des8,''), NULLIF(e.tpv_des9,''), NULLIF(e.tpv_des10,''), NULLIF(e.tpv_des11,''), NULLIF(e.tpv_des12,'')))";
const ENC_DES = 'tpv_des1, tpv_des2, tpv_des3, tpv_des4, tpv_des5, tpv_des6, tpv_des7, tpv_des8, tpv_des9, tpv_des10, tpv_des11, tpv_des12';
/** Las 12 líneas de texto del encargo (36 letras cada una), como la ficha del tpvwin. */
function enc_obs_cols($obs): array {
    $p = [];
    if (is_array($obs)) { for ($i = 0; $i < 12; $i++) { $v = trim((string)($obs[$i] ?? '')); $p[] = $v !== '' ? mb_substr($v, 0, 36) : null; } return $p; }
    $obs = trim(preg_replace('/\s+/u', ' ', (string)$obs));
    for ($i = 0; $i < 12; $i++) { $p[] = $obs !== '' ? mb_substr($obs, 0, 36) : null; $obs = trim(mb_substr($obs, 36)); }
    return $p;
}
if ($a === 'enc_textos') json_out(q('SELECT g_cod c, g_des d FROM t43texn WHERE g_des IS NOT NULL AND g_des <> \'\' ORDER BY g_des'));
// 5.130 (22/12/2026, l'usuari: «en la ficha de encargos ha de salir este albarán, en un color de los que no tenemos; cuando vengan a recogerlo
// controlamos la entrega del albarán, le damos a aceptar y lo podemos cobrar o no cobrar»): els ALBARANS DE L'OFICINA del dia dels clients
// d'aquesta botiga (Dades Repartiment › Població «2 FIGARO», cob_botiga_pob) surten a la llista d'Encàrrecs. Lliurar-lo no és cap venda:
// només es marca ENTREGAT (taula tpw_albent de la botiga); cobrar-lo és el cobrament d'albarà de sempre (Cobros › Albarans, albpag).
function alb_ent_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { db()->query('SELECT 1 FROM tpw_albent LIMIT 1'); return; } catch (Throwable $e) {}
    $e = cfg('driver') === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    try { db()->exec("CREATE TABLE tpw_albent (tienda SMALLINT NOT NULL DEFAULT 0, `any` SMALLINT NOT NULL, alb_clave VARCHAR(12) NOT NULL, fet DATETIME NULL, caj VARCHAR(40) NULL, PRIMARY KEY (tienda, `any`, alb_clave))$e"); }
    catch (Throwable $x) { error_log('tpvweb tpw_albent: ' . $x->getMessage()); }
}
/** Albarans de l'Oficina del dia $f per a aquesta botiga, amb el format de les files d'encàrrecs (alb = 1, k = «any|clau»). */
function enc_albs(string $f, bool $pend): array {
    $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) return [];
    $tie = (int)($_SESSION['tienda_cod'] ?? 0); if ($tie < 1) return [];
    try {
        $rs = q("SELECT a.`any` y, a.alb_clave k, a.alb_serie s, a.alb_num num, a.alb_cli cli, a.alb_pts t, a.alb_fec f, COALESCE(NULLIF(TRIM(c.cli_raz), ''), c.cli_nom) n, c.cli_te1 tel, c.cli_pob1 pob1,
                 COALESCE((SELECT SUM(p.lin_can) FROM `$B`.albpag p WHERE p.`any` = a.`any` AND p.lin_clave = a.alb_clave), 0) cob
                 FROM `$B`.albcab a JOIN `$B`.clients c ON c.cli_cod = a.alb_cli WHERE a.alb_fec = ? ORDER BY n, a.alb_num", [$f]);
    } catch (Throwable $e) { error_log('tpvweb enc_albs: ' . $e->getMessage()); return []; }
    $rs = array_values(array_filter($rs, fn($r) => cob_botiga_pob((string)$r['pob1']) === $tie)); if (!$rs) return [];
    alb_ent_taula(); $ent = [];
    try { foreach (q('SELECT `any` y, alb_clave k FROM tpw_albent WHERE tienda = ?', [$tie]) as $r) $ent[(int)$r['y'] . '|' . $r['k']] = 1; } catch (Throwable $e) {}
    $o = [];
    foreach ($rs as $r) {
        $k = (int)$r['y'] . '|' . $r['k']; $tic = isset($ent[$k]) ? 'SI' : ''; if ($pend && $tic) continue;
        $o[] = ['doc' => 'ALB ' . $r['s'] . '-' . (int)$r['num'], 'k' => $k, 'alb' => 1, 'caj' => 'OFICINA', 'cli' => (int)$r['cli'], 'n' => trim((string)$r['n']), 't' => round((float)$r['t'], 2),
                'efe' => round((float)$r['cob'], 2), 'h' => '', 'tel' => (string)($r['tel'] ?? ''), 'per' => 0, 'tic' => $tic, 'f' => (string)$r['f'], 'pl' => 0, 'wb' => 0, 'ob' => 0, 'prep' => 0, 'obs' => '', 'ol' => ''];
    }
    return $o;
}
function alb_k(string $k): ?array { return preg_match('/^(\d{4})\|([A-Za-z0-9]{1,12})$/', $k, $m) ? [(int)$m[1], $m[2]] : null; }
if ($a === 'alb_lin') {
    $B = base_empresa(); $kk = alb_k((string)($_GET['k'] ?? '')); if ($B === '' || !nombre_base_ok($B) || !$kk) json_out([]);
    try { json_out(q("SELECT lin_art art, lin_des d, lin_can can, lin_pre pre, lin_imp imp FROM `$B`.alblin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", $kk)); }
    catch (Throwable $e) { error_log('tpvweb alb_lin: ' . $e->getMessage()); json_out([]); }
}
if ($a === 'alb_entregat' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $kk = alb_k((string)($in['k'] ?? '')); if (!$kk) json_out(['error' => 'Albarà no vàlid.'], 400);
    $tie = (int)($_SESSION['tienda_cod'] ?? 0); alb_ent_taula();
    ex('DELETE FROM tpw_albent WHERE tienda = ? AND `any` = ? AND alb_clave = ?', [$tie, $kk[0], $kk[1]]);
    if (empty($in['treu'])) ex('INSERT INTO tpw_albent (tienda, `any`, alb_clave, fet, caj) VALUES (?,?,?,?,?)', [$tie, $kk[0], $kk[1], date('Y-m-d H:i:s'), mb_substr((string)($in['caj'] ?? ''), 0, 40)]);
    json_out(['ok' => true]);
}
// Pantalla ENCARRECS del dia (como TpvEnc.pas): todos los del día o solo pendientes; ?doc= busca por número
if ($a === 'enc_dia') {
    $doc = enc_doc($_GET['doc'] ?? ''); $cod = $doc ? enc_codi($doc) : null;   // 5.58: «2027-15», o només el número
    if ($doc) { $r = q1('SELECT tpv_fec FROM t71enc WHERE tpv_doc = ?', [$doc]); if (!$r) json_out(['error' => "No existeix l'encàrrec nº $cod."]); $f = (string)$r['tpv_fec']; }
    else $f = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['f'] ?? '')) ? (string)$_GET['f'] : date('Y-m-d');
    $w = empty($_GET['pend']) ? '' : " AND (e.tpv_tic IS NULL OR e.tpv_tic = '')";
    // 5.00: prep = 1 si l'encàrrec està PREPARAT (fila de nota amb tpv_num -1 a tpw_encnotes; cap línia té número negatiu)
    enc_nota_tabla(); $prep = '0';
    try { db()->query('SELECT 1 FROM tpw_encnotes LIMIT 1'); $prep = "(SELECT COUNT(*) FROM tpw_encnotes p WHERE p.tienda = COALESCE(@tienda, 0) AND p.`any` = COALESCE(@any, 0) AND p.tpv_doc = e.tpv_doc AND p.tpv_num = -1)"; } catch (Throwable $x) {}
    // pl = 1: encàrrec generat de la plantilla (tpv_dia 'SI', com el tpvwin) → surt d'un altre color
    $albs = $doc ? [] : enc_albs($f, !empty($_GET['pend']));   // 5.130: + els albarans de l'Oficina d'aquesta botiga
    json_out(['f' => $f, 'doc' => $cod, 'l' => array_merge($albs, enc_ordena(enc_anys(fn() => q("SELECT e.tpv_doc doc, e.tpv_nom caj, e.tpv_cli cli, e.tpv_nomc n, e.tpv_tot t, e.tpv_efe efe, e.tpv_hor h, e.tpv_tel tel, e.tpv_per per, e.tpv_tic tic, e.tpv_fec f, (CASE WHEN e.tpv_dia = 'SI' THEN 1 ELSE 0 END) pl, (CASE WHEN e.tpv_win = 'WEB' THEN 1 ELSE 0 END) wb, (CASE WHEN e.tpv_win = 'OBS' THEN 1 ELSE 0 END) ob, $prep prep, " . ENC_OBS . " obs, " . ENC_OBSL . " ol FROM t71enc e WHERE e.tpv_fec = ?$w ORDER BY e.tpv_nomc, e.tpv_doc", [$f])), ['n']))]);
}
if ($a === 'enc_lin') { $d = enc_doc($_GET['doc'] ?? ''); json_out(enc_lin_notas($d, q('SELECT tpv_art art, tpv_des d, tpv_can can, tpv_pre pre, tpv_imp imp FROM t71encl WHERE tpv_doc = ? ORDER BY tpv_num', [$d]))); }
if ($a === 'enc_servit' && $_SERVER['REQUEST_METHOD'] === 'POST') {          // MARCAR SERVIT: como el tpvwin, TPV_TIC = 'SI' en cabecera y líneas
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    clau_dependenta_ok($in);   // 5.150 (l'usuari: «el marcar servit también ha de pedir contraseña»)
    $d = enc_doc($in['doc'] ?? '');
    $e = q1('SELECT tpv_tic FROM t71enc WHERE tpv_doc = ?', [$d]);
    if (!$e || trim((string)$e['tpv_tic']) !== '') json_out(['error' => 'Encàrrec no disponible (ja servit o anul·lat).'], 404);
    ex("UPDATE t71enc SET tpv_tic = 'SI' WHERE tpv_doc = ?", [$d]); ex("UPDATE t71encl SET tpv_tic = 'SI' WHERE tpv_doc = ?", [$d]);
    json_out(['ok' => true]);
}
// 5.150 (22/12/2026, l'usuari: «ha de haber un botón RECUPERAR ENCARGO, porque lo han marcado con equivocación; con la contraseña de la dependienta»):
//   un encàrrec servit torna a estar pendent (TPV_TIC buit a capçalera i línies)
if ($a === 'enc_recupera' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    clau_dependenta_ok($in);
    $d = enc_doc($in['doc'] ?? '');
    $e = q1('SELECT tpv_tic FROM t71enc WHERE tpv_doc = ?', [$d]);
    if (!$e) json_out(['error' => 'Encàrrec no trobat.'], 404);
    if (trim((string)$e['tpv_tic']) !== 'SI') json_out(['error' => 'Aquest encàrrec no està servit.'], 409);
    ex("UPDATE t71enc SET tpv_tic = '' WHERE tpv_doc = ?", [$d]); ex("UPDATE t71encl SET tpv_tic = '' WHERE tpv_doc = ?", [$d]);
    json_out(['ok' => true]);
}
// 5.00 (l'usuari: «si cliquem dues vegades un encàrrec, un botó de PREPARAT es posa les lletres blaves, i si el servim es posa verd»):
// marca / treu PREPARAT. Va a tpw_encnotes amb tpv_num -1 (t71enc és del format del tpvwin i no té on posar-ho).
if ($a === 'enc_preparat' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $d = enc_doc($in['doc'] ?? '');
    if (!$d || !q1('SELECT tpv_doc FROM t71enc WHERE tpv_doc = ?', [$d])) json_out(['error' => "No existeix l'encàrrec nº $d."], 404);
    enc_nota_tabla();
    // 5.11 (l'usuari: «en l'avís, al posar està preparat surt un error»): ENC_NOTA_W es defineix més avall (encara no existia aquí) → la condició escrita
    ex('DELETE FROM tpw_encnotes WHERE tienda = COALESCE(@tienda, 0) AND `any` = COALESCE(@any, 0) AND tpv_doc = ? AND tpv_num = -1', [$d]);
    if (!empty($in['on'])) ex("INSERT INTO tpw_encnotes (tienda, `any`, tpv_doc, tpv_num, nota) VALUES (COALESCE(@tienda, 0), COALESCE(@any, 0), ?, -1, 'PREPARAT')", [$d]);
    json_out(['ok' => true]);
}
// Nota per línia de l'encàrrec («sense sucre», «escriure FELICITATS»...). T71ENCL (format del tpvwin) no té on posar-la:
// va a la taula pròpia tpw_encnotes (tienda + any + doc + línia), que es crea sola com tpw_planlog.
// Ojo: CREATE TABLE fa commit implícit → cridar enc_nota_tabla() ABANS d'obrir la transacció.
function enc_nota_tabla(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { db()->query('SELECT 1 FROM tpw_encnotes LIMIT 1'); return; } catch (Throwable $e) {}
    $e = cfg('driver') === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    // els encàrrecs es numeren per any (t71enc és taula de cada any) → la clau porta botiga + any + nº + línia. L'Oficina (encarrecs.php) la llegeix.
    try { db()->exec("CREATE TABLE tpw_encnotes (tienda SMALLINT NOT NULL DEFAULT 0, `any` SMALLINT NOT NULL DEFAULT 0, tpv_doc INT NOT NULL, tpv_num INT NOT NULL, nota VARCHAR(60) NOT NULL, PRIMARY KEY (tienda, `any`, tpv_doc, tpv_num))$e"); }
    catch (Throwable $x) { error_log('tpvweb tpw_encnotes: ' . $x->getMessage()); }
}
const ENC_NOTA_W = 'tienda = COALESCE(@tienda, 0) AND `any` = COALESCE(@any, 0) AND tpv_doc = ?';
/** Notes d'un encàrrec: [nº línia => nota] */
function enc_notas(int $doc): array {
    enc_nota_tabla(); $r = [];
    try { foreach (q('SELECT tpv_num, nota FROM tpw_encnotes WHERE ' . ENC_NOTA_W, [$doc]) as $n) $r[(int)$n['tpv_num']] = (string)$n['nota']; }
    catch (Throwable $e) {}
    return $r;
}
/** Afegeix la nota a cada línia (les línies van per ordre de tpv_num, començant per 1). */
function enc_lin_notas(int $doc, array $ls): array {
    $n = enc_notas($doc); foreach ($ls as $i => &$l) $l['nota'] = $n[$i + 1] ?? ''; unset($l);
    return $ls;
}
function enc_notas_borrar(int $doc): void { ex('DELETE FROM tpw_encnotes WHERE ' . ENC_NOTA_W, [$doc]); }
/** Dins de la transacció: torna a escriure les notes de l'encàrrec. $notas = [nº línia => text] */
function enc_notas_guardar(int $doc, array $notas): void {
    ex('DELETE FROM tpw_encnotes WHERE ' . ENC_NOTA_W . ' AND tpv_num >= 0', [$doc]);   // 5.00: la marca PREPARAT (tpv_num -1) es queda
    foreach ($notas as $num => $t) if ($t !== '') ex('INSERT INTO tpw_encnotes (tienda, `any`, tpv_doc, tpv_num, nota) VALUES (COALESCE(@tienda, 0), COALESCE(@any, 0),?,?,?)', [$doc, $num, $t]);
}
/** 4.25: base de l'empresa amb punt per al control per hores ('' = botiga que no treballa a la base de l'Oficina: sense control). */
function enc_hores_base(): string { $b = directa_oficina() ? base_empresa() : ''; return $b === '' ? '' : '`' . $b . '`.'; }
if ($a === 'enc_ver') {
    $d = enc_doc($_GET['doc'] ?? '');
    $e = q1("SELECT e.tpv_doc, e.tpv_cli, e.tpv_nomc, e.tpv_efe, e.tpv_tel, e.tpv_fec, e.tpv_hor, e.tpv_tic, e.tpv_per, e.tpv_ob, " . ENC_DES . ", " . ENC_OBS . " obs FROM t71enc e WHERE e.tpv_doc = ?", [$d]);
    if (!$e || trim((string)$e['tpv_tic']) !== '') json_out(['error' => 'Encargo no disponible (quizá ya se recogió).'], 404);
    $cn = (int)$e['tpv_cli'] > 1 ? q1('SELECT cli_cod c, cli_nom n, cli_tarf t FROM t12cli WHERE cli_cod = ?', [(int)$e['tpv_cli']]) : null;
    json_out(['cli' => $cn, 'nomc' => $e['tpv_nomc'], 'efe' => round((float)$e['tpv_efe'], 2), 'tel' => $e['tpv_tel'], 'obs' => $e['obs'], 'fec' => $e['tpv_fec'], 'hor' => $e['tpv_hor'], 'per' => $e['tpv_per'], 'ob' => (int)$e['tpv_ob'],
              'lin' => array_map(fn($i) => (string)($e['tpv_des' . $i] ?? ''), range(1, 12)),
              'lineas' => enc_lin_notas($d, q('SELECT tpv_art art, tpv_des d, tpv_can can, tpv_pre pre, tpv_tar tar FROM t71encl WHERE tpv_doc = ? ORDER BY tpv_num', [$d]))]);
}
/** 5.115: forma de pagament del a compte (cobro + efectivo de la pantalla de cobrament) → [cob, efeA, restoA, tip]. Surt amb l'error si no val. */
function enc_ac_valida(array $in, float $acu, ?array $cl): array {
    $cob = null; $efeA = $acu; $restoA = 0.0;
    if ($acu > 0 && !empty($in['cobro'])) {
        $cob = q1('SELECT g_cod, g_des, g_cli, g_tip, g_val FROM t41tip WHERE g_cod = ? AND g_cobt = 1', [(int)$in['cobro']]);
        if (!$cob || (int)$cob['g_val'] === 1) json_out(['error' => 'Forma de pago no válida para un a cuenta.'], 400);
        if (((int)$cob['g_cod'] === 1 || (int)$cob['g_cli'] === 1) && !$cl) json_out(['error' => $cob['g_des'] . ': el encargo necesita la ficha del cliente (botón FITXA).'], 400);
        $efeA = round(min($acu, max(0.0, (float)($in['efectivo'] ?? 0))), 2);
        if ($efeA >= $acu) json_out(['error' => 'El efectivo ya cubre el a cuenta: cóbralo en efectivo.'], 400);
        $restoA = round($acu - $efeA, 2);
    }
    $tip = $efeA > 0 ? q1('SELECT g_cod, g_des FROM t41tip WHERE g_enc = 1 AND g_tip = 0 ORDER BY g_cod LIMIT 1') : null;
    if ($efeA > 0 && !$tip) json_out(['error' => 'Falta un tipo de movimiento de entrada marcado para encargos (Funciones → Tipus moviments).'], 500);
    return [$cob, $efeA, $restoA, $tip];
}
/** 5.115: grava el a compte a la caixa (a l'any del calaix): efectiu → moviment d'encàrrecs; CRÈDIT → deute; targeta... → moviment g_pag 'T'. */
function enc_ac_grava(int $z, int $doc, string $cod, string $nomc, ?array $cl, array $caj, float $acu, ?array $cob, float $efeA, float $restoA, ?array $tip): void {
    $hoy = date('Y-m-d'); $hm = date('G:i');
    if ($efeA > 0)
        ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_any) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
           [$z, $doc, $hoy, $hm, (int)$tip['g_cod'], mb_substr((string)$tip['g_des'], 0, 20), mb_substr('ENC. ' . $cod . ' ' . $nomc, 0, 30), $efeA, $cl ? (int)$cl['cli_cod'] : 1, $nomc, (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 20), 0, 'E']);
    if ($cob && (int)$cob['g_cod'] === 1)          // a compte fiat: deute del client (es cobra amb Crèdit)
        ex('INSERT INTO ' . tcre() . ' (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_tot, g_sal, g_any) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
           [$z, $doc, $hoy, $hm, 1, mb_substr((string)$cob['g_des'], 0, 20), mb_substr('ENC. ' . $cod . ' ' . $nomc, 0, 30), $restoA, (int)$cl['cli_cod'], mb_substr((string)$cl['cli_nom'], 0, 30), (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 20), 2, $acu, $restoA, 'E']);
    elseif ($cob)                                   // targeta, Cashdro...: moviment g_pag 'T' (no és efectiu del calaix)
        ex('INSERT INTO t42mov (g_numz, g_doc, g_fec, g_hor, g_cod, g_des, g_nom, g_imp, g_cli, g_nomc, g_caj, g_nomj, g_tip, g_pag, g_any) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
           [$z, $doc, $hoy, $hm, (int)$cob['g_cod'], mb_substr((string)$cob['g_des'], 0, 20), mb_substr('ENC. ' . $cod . ' ' . $nomc, 0, 30), $restoA, $cl ? (int)$cl['cli_cod'] : 1, $nomc, (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 20), (int)$cob['g_tip'], 'T', 'E']);
}
if ($a === 'enc_guardar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    if (empty($in['lineas']) || !is_array($in['lineas'])) json_out(['error' => 'El ticket está vacío: añade primero los artículos del encargo.'], 400);
    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]); if (!$caj) json_out(['error' => 'Elige un cajero.'], 400);
    $fecha = (string)($in['fecha'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) json_out(['error' => 'Indica la fecha de entrega.'], 400);
    $hora = preg_match('/^\d{1,2}:\d{2}$/', (string)($in['hora'] ?? '')) ? $in['hora'] : '';
    $cliId = !empty($in['cliente']) ? (int)$in['cliente'] : 0;
    $cl = $cliId ? q1('SELECT cli_cod, cli_nom FROM t12cli WHERE cli_cod = ?', [$cliId]) : null;
    if ($cliId && !$cl) json_out(['error' => 'Cliente no encontrado.'], 400);
    $nomc = mb_substr(trim((string)($in['nombre'] ?? '')) ?: (string)($cl['cli_nom'] ?? ''), 0, 25);   // T71ENC: tpv_nomc 25, tpv_tel 12
    if ($nomc === '') json_out(['error' => 'Escribe el nombre del cliente.'], 400);
    $tel = preg_replace('/\D/', '', (string)($in['tel'] ?? ''));                 // obligatori, 9 xifres (decidit 19/11/2026)
    if (strlen($tel) !== 9) json_out(['error' => 'Falta el teléfono del cliente (9 cifras).'], 400);
    $obsC = enc_obs_cols($in['obs'] ?? '');
    $per = is_numeric($in['per'] ?? null) ? max(0, min(9999, (float)$in['per'])) : null;
    $ob = !empty($in['ob']) ? 1 : 0; $dia = !empty($in['imp']) ? 'S' : 'N';     // TPV_OB = imprimir obrador, TPV_DIA 'S' = imprimir al grabar (tpvwin)
    $mod = null;
    if (!empty($in['doc'])) {                                                 // MODIFICAR: el encargo ya existe y sigue pendiente
        $mod = q1('SELECT tpv_doc, tpv_efe, tpv_tic, tpv_fec, tpv_win FROM t71enc WHERE tpv_doc = ?', [enc_doc($in['doc'])]);   // deixa la connexió a l'any de l'encàrrec
        if (!$mod || trim((string)$mod['tpv_tic']) !== '') json_out(['error' => 'Aquest encàrrec ja està servit o anul·lat.'], 409);
        // 5.115 (21/12/2026, l'usuari: «en modificar se ha de poder modificar cómo lo han pagado»): amb repaga, el a compte es torna a cobrar
        // (import i forma); si no, lo entregado a cuenta no cambia
        if (empty($in['repaga'])) $in['acuenta'] = 0;
    }
    if (!$mod) any_posa(enc_any_nou());                                       // 5.58: un encàrrec nou és de l'any d'avui
    $acu = round(max(0.0, (float)($in['acuenta'] ?? 0)), 2);
    $ls = []; $tot = 0.0; $notas = [];
    foreach ($in['lineas'] as $i => $l) {
        $nt = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($l['nota'] ?? ''))), 0, 60); if ($nt !== '') $notas[count($ls) + 1] = $nt;
        $art = q1('SELECT art_cod, art_des, art_ven FROM t11art WHERE art_cod = ?', [(int)($l['art'] ?? 0)]);
        $can = round((float)($l['can'] ?? 0), 3); $pre = round((float)($l['pre'] ?? 0), 4);
        if (!$art || $can <= 0 || $can > 9999 || $pre < 0) json_out(['error' => 'Línea ' . ($i + 1) . ' no válida.'], 400);
        $po = ofer_preu((int)$art['art_cod'], $fecha, max(1, (int)($l['tar'] ?? 1))); if ($po !== null) $pre = round($po, 4);   // 3.13/3.18: preu de l'oferta del dia d'entrega (el de l'article mare)
        $imp = round($can * $pre, 2); $tot += $imp; $ls[] = [$art, $can, $pre, $imp, (string)max(1, (int)($l['tar'] ?? 1))];
    }
    // 4.25: CONTROL PER HORES (erpweb/inc/enc_hores.php). En modificar sense canviar el dia, només els articles nous o amb més quantitat
    // 4.26 (l'usuari: «cuando se superan los límites se necesita una llamada telefónica o whatsapp para confirmar»): 409 amb 'confirma';
    // la caixa ho torna a enviar amb conf = {com: tel | wa, qui}. Un cop desat: albarà del viatge 2 ($encFi) i, si s'ha confirmat, incidència.
    $encFi = fn(int $doc): array => [];
    if (($eb = enc_hores_base()) !== '') {
        $mes = []; foreach ($ls as $x) $mes[(int)$x[0]['art_cod']] = ($mes[(int)$x[0]['art_cod']] ?? 0) + $x[1];
        $menys = $mod ? null : [];                                            // null = treure del viatge 2 tot el que hi tenia (canvia el dia)
        if ($mod && substr((string)$mod['tpv_fec'], 0, 10) === $fecha) {
            $menys = [];
            foreach (q('SELECT tpv_art, SUM(tpv_can) n FROM t71encl WHERE tpv_doc = ? GROUP BY tpv_art', [(int)$mod['tpv_doc']]) as $x) {
                $d = round(($mes[(int)$x['tpv_art']] ?? 0) - (float)$x['n'], 3); unset($mes[(int)$x['tpv_art']]);
                if ($d > 0) $mes[(int)$x['tpv_art']] = $d; elseif ($d < 0) $menys[(int)$x['tpv_art']] = -$d;
            }
        }
        $tie = (int)($_SESSION['tienda_cod'] ?? 0); $anyE = (int)(q1('SELECT @any y')['y'] ?? 0);
        $tard = enc_hores_mira($mes, $fecha, $eb, $tie); $perConf = array_filter($tard, fn($x) => $x['mot'] === 'C'); $conf = null;
        if ($perConf) {
            $c = is_array($in['conf'] ?? null) ? $in['conf'] : []; $qui = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($c['qui'] ?? ''))), 0, 40);
            if (!in_array($c['com'] ?? '', ['tel', 'wa'], true) || mb_strlen($qui) < 2) {
                $ob = enc_obrador_tel($fecha, $eb); $nomB = enc_botiga($tie, $eb)['nom'] ?: 'Botiga ' . $tie;
                json_out(['error' => 'Fora d\'hora: s\'ha de confirmar amb l\'obrador per telèfon o WhatsApp.', 'confirma' => 1, 'falta' => array_values(array_column($perConf, 'text')), 'obr' => $ob,
                          // al missatge, cap dada del client: només la botiga, el dia i els articles
                          'wa' => $nomB . ': encàrrec fora d\'hora per al ' . date('d/m/Y', strtotime($fecha)) . ($hora !== '' ? ' (' . $hora . ')' : '') . "\n" . implode("\n", array_map(fn($x) => '- ' . enc_num($x['can']) . ' ' . $x['nom'], $perConf)) . "\nEl podeu fer?"], 409);
            }
            $conf = ($c['com'] === 'wa' ? 'WhatsApp' : 'telèfon') . ' amb ' . $qui;
        }
        $encFi = function (int $doc) use ($tie, $anyE, $fecha, $tard, $menys, $eb, $conf, $perConf, $caj): array {
            $r = enc_v2_desa($tie, $anyE, $doc, $fecha, $tard, $menys, $eb);
            if ($conf !== null) enc_incidencia($tie, enc_botiga($tie, $eb)['nom'] ?: 'Botiga ' . $tie, $fecha, 'Encàrrec nº ' . enc_codi($doc, $anyE) . " fora d'hora per al " . date('d/m/Y', strtotime($fecha)) . ", confirmat per $conf.\n"
                . implode("\n", array_column($perConf, 'text')) . ($r['alb'] !== '' ? "\nAlbarà " . $r['alb'] . ' (viatge 2).' : '') . ($r['avis'] !== '' ? "\n" . $r['avis'] . '.' : '') . "\nCaixer/a: " . $caj['g_des'], (string)$caj['g_des'], $eb);
            return $r;
        };
    }
    // 3.13: DIADES / OFERTES: encàrrecs (pel dia d'entrega) + vendes no poden passar de la quantitat màxima
    ofer_comprova(array_map(fn($x) => [(int)$x[0]['art_cod'], $x[1]], $ls), $fecha, (string)($in['clave_ofer'] ?? ''), $mod ? (int)$mod['tpv_doc'] : null);
    $tot = round($tot, 2);
    if ($acu > $tot) json_out(['error' => 'Lo entregado a cuenta no puede superar el total (' . number_format($tot, 2, ',', '.') . ' €).'], 400);
    if ($mod) {
        $repaga = !empty($in['repaga']);
        if (!$repaga && (float)$mod['tpv_efe'] > $tot + 0.001) json_out(['error' => 'El total no pot ser menor que el que ja es va donar a compte (' . number_format((float)$mod['tpv_efe'], 2, ',', '.') . ' €).'], 400);
        enc_nota_tabla();
        $doc = (int)$mod['tpv_doc'];
        // 5.115: tornar a cobrar el a compte. Només si el que es va cobrar és a la Z oberta (si no, la caixa d'aquell dia ja està tancada)
        $acR = null;
        if ($repaga) {
            $anyE = any_posat(); $codE = enc_codi($doc); $acuOld = round((float)$mod['tpv_efe'], 2);
            any_torna(); $zr = z_abierto(); $zR = (int)($zr['num_z'] ?? 0); if (!$zR) json_out(['error' => 'No hay un Z abierto.'], 500);
            $wR = "g_numz = ? AND g_doc = ? AND g_any = 'E' AND g_nom LIKE ?"; $pR = [$zR, $doc, 'ENC. ' . $codE . ' %'];
            $sM = round((float)(q1("SELECT SUM(g_imp) s FROM t42mov WHERE $wR", $pR)['s'] ?? 0), 2);
            $cr = q1('SELECT SUM(g_imp) i, SUM(g_sal) s FROM ' . tcre() . " WHERE $wR", $pR) ?: [];
            if (abs((float)($cr['i'] ?? 0) - (float)($cr['s'] ?? 0)) > 0.004) { any_posa($anyE); json_out(['error' => 'Una parte del a cuenta fiado ya se ha cobrado: no se puede cambiar cómo se pagó.'], 400); }
            if (abs(round($sM + (float)($cr['i'] ?? 0), 2) - $acuOld) > 0.004) { any_posa($anyE); json_out(['error' => 'El a cuenta (' . number_format($acuOld, 2, ',', '.') . ' €) se cobró en otro Z, que ya está cerrado: no se puede cambiar cómo se pagó. Haz un MOVIMIENTO.'], 400); }
            $acR = [$zR, $wR, $pR, $codE] ; $acR = array_merge($acR, enc_ac_valida($in, $acu, $cl));
            any_posa($anyE);
        }
        $pdo = db(); $pdo->beginTransaction();
        try {
            ex('UPDATE t71enc SET tpv_cli = ?, tpv_fec = ?, tpv_nomc = ?, tpv_tot = ?, tpv_hor = ?, tpv_tel = ?, tpv_per = ?, tpv_ob = ?, tpv_dia = ?, tpv_fecm = ?, tpv_horm = ?, ' . implode(' = ?, ', explode(', ', ENC_DES)) . ' = ? WHERE tpv_doc = ?',
               array_merge([$cl ? (int)$cl['cli_cod'] : 1, $fecha, $nomc, $tot, $hora !== '' ? $hora : null, $tel !== '' ? $tel : null, $per, $ob, $dia, date('Y-m-d'), date('H:i')], $obsC, [$doc]));
            if ($acR) {
                [$zR, $wR, $pR, $codE, $cob, $efeA, $restoA, $tip] = $acR; $anyE = any_posat();
                ex('UPDATE t71enc SET tpv_efe = ? WHERE tpv_doc = ?', [$acu > 0 ? $acu : null, $doc]);
                any_torna();
                ex("DELETE FROM t42mov WHERE $wR", $pR); ex('DELETE FROM ' . tcre() . " WHERE $wR", $pR);
                enc_ac_grava($zR, $doc, $codE, $nomc, $cl, $caj, $acu, $cob, $efeA, $restoA, $tip);
                any_posa($anyE);
            }
            ex('DELETE FROM t71encl WHERE tpv_doc = ?', [$doc]);
            foreach ($ls as $k => [$art, $can, $pre, $imp, $tar])
                ex('INSERT INTO t71encl (tpv_doc, tpv_num, tpv_fec, tpv_art, tpv_des, tpv_can, tpv_pre, tpv_imp, tpv_tar, tpv_cli, tpv_hor, tpv_gru) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$doc, $k + 1, $fecha, (int)$art['art_cod'], mb_substr((string)$art['art_des'], 0, 30), $can, $pre, $imp, $tar, $cl ? (int)$cl['cli_cod'] : 1, $hora !== '' ? $hora : null, $art['art_ven']]);
            enc_notas_guardar($doc, $notas);
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); json_out(['error' => 'No se pudo modificar el encargo: ' . err_msg($e)], 500); }
        // 5.92 (20/12/2026, l'usuari: «que cambie también en Marketing Amics»): el dia nou d'un obsequi dels Amics, també a la fitxa de l'amic (erpweb/marketing.php)
        if (trim((string)$mod['tpv_win']) === 'OBS' && ($B = base_empresa()) !== '') try {
            ex("UPDATE `$B`.mkt_obs SET dia = ? WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", [$fecha, (int)($_SESSION['tienda_cod'] ?? 0), (int)(q1('SELECT @any y')['y'] ?? 0), $doc]);
        } catch (Throwable $e) { error_log('tpvweb amics dia: ' . $e->getMessage()); }
        json_out(['ok' => true, 'doc' => enc_codi($doc), 'total' => $tot, 'acuenta' => $acR ? $acu : 0] + $encFi($doc));
    }
    any_torna();                                                              // la Z i els moviments, de l'any del calaix
    $zr = z_abierto(); $z = (int)($zr['num_z'] ?? 0); if (!$z) json_out(['error' => 'No hay un Z abierto.'], 500);
    // Forma de pago del a compte (pantalla FALTA PER COBRAR): lo dado en efectivo va a caja con el tipo de encargos;
    // el resto, a la forma elegida (CRÈDIT = deuda del cliente en T44CRE; las otras = movimiento g_pag 'T', que no es efectivo).
    [$cob, $efeA, $restoA, $tip] = enc_ac_valida($in, $acu, $cl);
    $hoy = date('Y-m-d'); $hm = date('G:i'); $hms = date('H:i:s');
    enc_nota_tabla();
    $pdo = db();
    for ($try = 0; $try < 5; $try++) {
        $pdo->beginTransaction();
        try {
            any_posa(enc_any_nou());
            $doc = (int)(q1('SELECT MAX(tpv_doc) m FROM t71enc')['m'] ?? 0) + 1; $cod = enc_codi($doc);
            // 4.05 (l'usuari: «als encàrrecs s'ha de posar quan s'han fet i per quan són»): tpv_fecc / tpv_horc = quan es fa (columnes de FACWIN)
            ex("INSERT INTO t71enc (tpv_doc, tpv_cli, tpv_fec, tpv_cai, tpv_nom, tpv_nomc, tpv_tot, tpv_efe, tpv_dia, " . ENC_DES . ", tpv_win, tpv_hor, tpv_tel, tpv_per, tpv_ob, tpv_fecc, tpv_horc) VALUES (" . implode(',', array_fill(0, 28, '?')) . ")",
               array_merge([$doc, $cl ? (int)$cl['cli_cod'] : 1, $fecha, (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 15), $nomc, $tot, $acu > 0 ? $acu : null, $dia], $obsC, [term_nom(), $hora !== '' ? $hora : null, $tel !== '' ? $tel : null, $per, $ob, $hoy, date('H:i')]));
            foreach ($ls as $k => [$art, $can, $pre, $imp, $tar])
                ex('INSERT INTO t71encl (tpv_doc, tpv_num, tpv_fec, tpv_art, tpv_des, tpv_can, tpv_pre, tpv_imp, tpv_tar, tpv_cli, tpv_hor, tpv_gru) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$doc, $k + 1, $fecha, (int)$art['art_cod'], mb_substr((string)$art['art_des'], 0, 30), $can, $pre, $imp, $tar, $cl ? (int)$cl['cli_cod'] : 1, $hora !== '' ? $hora : null, $art['art_ven']]);
            enc_notas_guardar($doc, $notas); any_torna();
            enc_ac_grava($z, $doc, $cod, $nomc, $cl, $caj, $acu, $cob, $efeA, $restoA, $tip);
            $pdo->commit();
            json_out(['ok' => true, 'doc' => $cod, 'total' => $tot, 'acuenta' => $acu] + $encFi($doc));
        } catch (PDOException $e) {
            $pdo->rollBack();
            if (!in_array((string)($e->errorInfo[0] ?? $e->getCode()), ['23000', '40001'], true) || $try === 4) json_out(['error' => 'No se pudo grabar el encargo: ' . err_msg($e)], 500);
            usleep(random_int(20000, 120000));
        }
    }
}
if ($a === 'enc_borrar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $d = enc_doc($in['doc'] ?? '');
    $e = q1("SELECT tpv_doc, tpv_efe, tpv_tic FROM t71enc WHERE tpv_doc = ?", [$d]);
    if (!$e || trim((string)$e['tpv_tic']) !== '') json_out(['error' => 'Encargo no disponible.'], 404);
    // Con dinero a cuenta NO se anula: se MODIFICA (añadir o quitar artículos) mientras el total no baje de lo dado a cuenta,
    // o primero se devuelve el dinero con MOVIMENT (salida) poniendo el nº de encargo.
    if ((float)$e['tpv_efe'] > 0) json_out(['error' => "Aquest encàrrec té " . number_format((float)$e['tpv_efe'], 2, ',', '.') . " € a compte: no es pot anul·lar. Es pot MODIFICAR (posar o treure articles) mentre el total no baixi del que s'ha donat a compte, o tornar els diners amb MOVIMENT (sortida) posant el nº d'encàrrec."], 409);
    // 5.97 (20/12/2026, l'usuari: «cuando sea anular debe pedir contraseña de dependienta» · «su contraseña»): la de la dependenta que hi ha a la
    // caixa, i ella ha de tenir el permís nº 40 en verd (5.98; el 30, encarregada, el porta inclòs) (abans valia la de qualsevol que el tingués); la llave mestra també.
    $cla = trim((string)($in['clave'] ?? ''));
    if (freno_bloqueado('cod') && !desbloquear_maestra($cla)) json_out(['error' => 'Demasiados intentos. Espera 15 minutos o escribe la llave maestra.'], 429);
    if (!es_maestra($cla)) {
        $t = q1('SELECT g_cod, g_des, g_cla, g_acc FROM t13tra WHERE g_cod = ? AND g_baja IS NULL', [(int)($in['cajero'] ?? 0)]);
        if (!$t) json_out(['error' => 'Elige primero la dependienta.'], 400);
        $code = trim((string)($t['g_cla'] ?? '')); $acc = (string)($t['g_acc'] ?? '');
        if (directa_oficina() && ($B = base_empresa()) !== '') { try { $w = q1("SELECT g_cla, g_acc FROM `$B`.trabajo WHERE g_cod = ?", [(int)$t['g_cod']]); if ($w) { $code = trim((string)$w['g_cla']); if (trim((string)$w['g_acc']) !== '') $acc = (string)$w['g_acc']; } } catch (Throwable $x) {} }
        if ($code === '') json_out(['error' => $t['g_des'] . ' no tiene contraseña: ponla en la Oficina (Treballadors › Dades › Clau).'], 403);
        if (!preg_match('/^\d{4,9}$/', $cla) || !seg_clau_treb((int)$t['g_cod'], $code, $cla)) { freno_fallo('cod'); usleep(700000); json_out(['error' => 'Contraseña incorrecta.'], 403); }
        if (substr(perm_acc($acc), 39, 1) !== 'S') json_out(['error' => $t['g_des'] . ' no tiene permiso para anular encargos.'], 403);
    }
    enc_nota_tabla();
    $pdo = db(); $pdo->beginTransaction();
    try {
        enc_notas_borrar($d);
        ex('DELETE FROM t71encl WHERE tpv_doc = ?', [$d]); ex('DELETE FROM t71enc WHERE tpv_doc = ?', [$d]);
        $pdo->commit();
    } catch (Throwable $e2) { $pdo->rollBack(); json_out(['error' => 'No se pudo anular: ' . err_msg($e2)], 500); }
    $av = ($eb = enc_hores_base()) !== '' ? enc_v2_desa((int)($_SESSION['tienda_cod'] ?? 0), (int)(q1('SELECT @any y')['y'] ?? 0), $d, date('Y-m-d'), [], null, $eb)['avis'] : '';   // 4.26: fora de l'albarà del viatge 2
    json_out(['ok' => true, 'avis' => $av]);
}
// ---------- PLANTILLA ENCARRECS (T70ENCL), com el tpvwin (TpvEncP / TpvEncM / TpvEnc.GeneraEnc) ----------
// Una fila per client + dia + línia. tpv_dia: 1 = Dilluns ... 7 = Diumenge, 8 / 9 = Festiu 1 / 2.
// tpv_tra buit = client de la botiga (t12cli); amb valor = el codi és d'un treballador (t13tra).
// tpv_tar buit = preu lliure (tpv_pre); si no, al generar es pren el preu d'aquesta tarifa.
// Extra: entre tpv_fec1 i tpv_fec2 es fa servir tpv_can1 en lloc de tpv_can (tpv_ex '0' = extra posat).
// tpv_cai / tpv_nom: el treballador que ha fet (o canviat) la plantilla. L'encàrrec generat porta qui el genera; el tiquet, qui el cobra.
// Historial de canvis de la plantilla (qui, quan, quin dia, com estava abans i com queda). Es crea sol la primera vegada.
// Amb multiempresa la taula és a la base de vistes, compartida per les botigues: cada fila porta la botiga (@tienda).
/** 5.09: els textos de la plantilla (12 línies, separades per salt de línia) a t70encl.tpv_txt, a cada línia del dia. */
function plan_txt_col(): void { static $f = false; if ($f) return; $f = true; try { ex('ALTER TABLE t70encl ADD COLUMN IF NOT EXISTS tpv_txt VARCHAR(500) NULL'); } catch (Throwable $e) { error_log('tpvweb t70encl tpv_txt: ' . $e->getMessage()); } }
function plan_log_tabla(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { db()->query('SELECT 1 FROM tpw_planlog LIMIT 1'); return; } catch (Throwable $e) {}
    $e = cfg('driver') === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    try {
        db()->exec("CREATE TABLE tpw_planlog (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tienda SMALLINT NOT NULL DEFAULT 0, fecha DATETIME NOT NULL,
            tpv_cli INT NOT NULL, tpv_tra VARCHAR(1) NOT NULL DEFAULT '', tpv_dia INT NULL, accio VARCHAR(20) NOT NULL, caj INT NULL, caj_nom VARCHAR(25) NULL,
            terminal VARCHAR(12) NULL, abans MEDIUMTEXT NULL, despres MEDIUMTEXT NULL, KEY k_cli (tienda, tpv_cli, tpv_tra, tpv_dia, fecha))$e");
    } catch (Throwable $x) { error_log('tpvweb tpw_planlog: ' . $x->getMessage()); }
}
/** Text curt d'un dia de plantilla per al historial: «2 BARRA 200 gr (extra 3 del 20/11 al 22/11) · 1 PAGES» + hora/festiu. */
function plan_resum(int $cli, string $tra, int $dia): string {
    $ls = q("SELECT tpv_des, tpv_can, tpv_can1, tpv_fec1, tpv_fec2, tpv_hor, tpv_fes, tpv_tar, tpv_pre FROM t70encl WHERE tpv_cli = ? AND COALESCE(tpv_tra, '') = ? AND tpv_dia = ? ORDER BY tpv_num", [$cli, $tra, $dia]);
    if (!$ls) return '';
    $df = fn($d) => $d ? date('d/m', strtotime((string)$d)) : '';
    $t = array_map(fn($l) => rtrim(rtrim(number_format((float)$l['tpv_can'], 3, ',', ''), '0'), ',') . ' ' . trim((string)$l['tpv_des'])
        . (trim((string)$l['tpv_tar']) === '' ? ' (' . number_format((float)$l['tpv_pre'], 2, ',', '') . ' €)' : '')
        . ($l['tpv_fec1'] ? ' (extra ' . rtrim(rtrim(number_format((float)$l['tpv_can1'], 3, ',', ''), '0'), ',') . ' del ' . $df($l['tpv_fec1']) . ' al ' . $df($l['tpv_fec2']) . ')' : ''), $ls);
    return implode(' · ', $t) . (trim((string)$ls[0]['tpv_hor']) !== '' ? ' · hora ' . $ls[0]['tpv_hor'] : '') . ((int)$ls[0]['tpv_fes'] ? ' · festiu' : '');
}
function plan_log(int $cli, string $tra, ?int $dia, string $accio, ?array $caj, ?string $abans, ?string $despres): void {
    if ($abans === $despres) return;                                          // no ha canviat res
    plan_log_tabla();
    try {
        ex('INSERT INTO tpw_planlog (tienda, fecha, tpv_cli, tpv_tra, tpv_dia, accio, caj, caj_nom, terminal, abans, despres) VALUES (COALESCE(@tienda, 0),?,?,?,?,?,?,?,?,?,?)',
           [date('Y-m-d H:i:s'), $cli, $tra, $dia, $accio, $caj ? (int)$caj['g_cod'] : null, $caj ? mb_substr((string)$caj['g_des'], 0, 25) : null, term_nom(), $abans, $despres]);
    } catch (Throwable $e) { error_log('tpvweb plan_log: ' . $e->getMessage()); }
}
if ($a === 'plan_hist') {                                                     // historial d'un client (els 200 darrers canvis)
    plan_log_tabla();
    $c = (int)($_GET['cli'] ?? 0); $tra = (string)($_GET['tra'] ?? '') === '' ? '' : 'T';
    try { json_out(q("SELECT fecha f, tpv_dia dia, accio a, caj_nom caj, terminal ter, abans ab, despres de FROM tpw_planlog WHERE tienda = COALESCE(@tienda, 0) AND tpv_cli = ? AND tpv_tra = ? ORDER BY id DESC LIMIT 200", [$c, $tra])); }
    catch (Throwable $e) { json_out([]); }
}
if ($a === 'plan_clis') {                                                     // clients que tenen plantilla
    json_out(q("SELECT p.tpv_cli c, COALESCE(p.tpv_tra, '') tra, MAX(COALESCE(c.cli_nom, t.g_des)) n, GROUP_CONCAT(DISTINCT p.tpv_dia ORDER BY p.tpv_dia) d, MAX(c.cli_va1) va1, MAX(c.cli_va2) va2
        FROM t70encl p LEFT JOIN t12cli c ON COALESCE(p.tpv_tra, '') = '' AND c.cli_cod = p.tpv_cli LEFT JOIN t13tra t ON COALESCE(p.tpv_tra, '') <> '' AND t.g_cod = p.tpv_cli
        GROUP BY p.tpv_cli, COALESCE(p.tpv_tra, '') ORDER BY n"));
}
if ($a === 'plan_cli') {
    $c = (int)($_GET['cli'] ?? 0); $tra = (string)($_GET['tra'] ?? '') === '' ? '' : 'T';
    $cl = $tra === '' ? q1('SELECT cli_cod c, cli_nom n, cli_tarf t, cli_te1 tel, cli_va1 va1, cli_va2 va2, cli_fecb baja FROM t12cli WHERE cli_cod = ?', [$c])
                      : q1('SELECT g_cod c, g_des n, 1 t, g_te1 tel, cli_va1 va1, cli_va2 va2, g_baja baja FROM t13tra WHERE g_cod = ?', [$c]);
    if (!$cl) json_out(['error' => 'Client no trobat.'], 404);
    $cl['c'] = (int)$cl['c']; $cl['t'] = $cl['t'] ? (int)$cl['t'] : 1; $cl['tra'] = $tra;
    $dias = []; $ult = [];
    plan_log_tabla();
    try {                                                                     // darrer canvi de cada dia: qui i quan
        foreach (q("SELECT l.tpv_dia d, l.fecha f, l.caj_nom caj FROM tpw_planlog l JOIN (SELECT tpv_dia, MAX(id) m FROM tpw_planlog WHERE tienda = COALESCE(@tienda, 0) AND tpv_cli = ? AND tpv_tra = ? AND tpv_dia IS NOT NULL GROUP BY tpv_dia) x ON x.m = l.id", [$c, $tra]) as $r)
            $ult[(int)$r['d']] = ['f' => $r['f'], 'caj' => $r['caj']];
    } catch (Throwable $e) {}
    $cl['ult'] = (object)$ult;
    plan_txt_col();
    foreach (q("SELECT * FROM t70encl WHERE tpv_cli = ? AND COALESCE(tpv_tra, '') = ? ORDER BY tpv_dia, tpv_num", [$c, $tra]) as $r) {
        $d = (int)$r['tpv_dia'];
        $dias[$d] ??= ['hor' => (string)($r['tpv_hor'] ?? ''), 'fes' => (int)$r['tpv_fes'], 'caj' => (string)($r['tpv_nom'] ?? ''), 'txt' => explode("\n", (string)($r['tpv_txt'] ?? '')), 'lin' => []];
        $dias[$d]['lin'][] = ['art' => (int)$r['tpv_art'], 'd' => (string)$r['tpv_des'], 'can' => (float)$r['tpv_can'], 'pre' => (float)$r['tpv_pre'], 'imp' => (float)$r['tpv_imp'],
            'tar' => trim((string)$r['tpv_tar']), 'ex' => (string)$r['tpv_ex'] === '0' ? 1 : 0, 'can1' => $r['tpv_can1'] === null ? null : (float)$r['tpv_can1'], 'f1' => $r['tpv_fec1'], 'f2' => $r['tpv_fec2']];
    }
    json_out(['cli' => $cl, 'dias' => (object)$dias]);
}
if ($a === 'plan_guardar' && $_SERVER['REQUEST_METHOD'] === 'POST') {        // desa un dia (i el copia als dies marcats), com TpvEncM.Graba
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $c = (int)($in['cli'] ?? 0); $tra = (string)($in['tra'] ?? '') === '' ? '' : 'T';
    if (!($tra === '' ? q1('SELECT 1 x FROM t12cli WHERE cli_cod = ?', [$c]) : q1('SELECT 1 x FROM t13tra WHERE g_cod = ?', [$c]))) json_out(['error' => 'Client no trobat.'], 400);
    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]); if (!$caj) json_out(['error' => 'Tria qui atén (caixer/a).'], 400);
    $dias = array_values(array_unique(array_filter(array_map('intval', array_merge([$in['dia'] ?? 0], (array)($in['copiar'] ?? []))), fn($d) => $d >= 1 && $d <= 9)));
    if (!$dias) json_out(['error' => 'Dia no vàlid.'], 400);
    $hor = preg_match('/^(\d{1,2}):(\d{2})$/', (string)($in['hor'] ?? ''), $m) ? sprintf('%02d:%02d', min(23, (int)$m[1]), min(59, (int)$m[2])) : null;
    $fes = !empty($in['fes']) ? 1 : 0;
    $fd = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v) ? (string)$v : null;
    $ls = [];
    foreach ((array)($in['lineas'] ?? []) as $i => $l) {
        $art = q1('SELECT art_cod, art_des FROM t11art WHERE art_cod = ?', [(int)($l['art'] ?? 0)]);
        $can = round((float)($l['can'] ?? 0), 3); $pre = round((float)($l['pre'] ?? 0), 4);
        if (!$art || $can <= 0 || $can > 9999 || $pre < 0) json_out(['error' => 'Línia ' . ($i + 1) . ' no vàlida.'], 400);
        $tar = !empty($l['man']) ? '' : (string)max(1, (int)($l['tar'] ?? 1));
        $f1 = $fd($l['f1'] ?? null); $f2 = $fd($l['f2'] ?? null); $c1 = is_numeric($l['can1'] ?? null) ? round(max(0, (float)$l['can1']), 3) : null;
        if ($f1 && !$f2) $f2 = $f1;
        if ($f1 && $f2 < $f1) json_out(['error' => 'Línia ' . ($i + 1) . ': la data final de l\'extra és anterior a la inicial.'], 400);
        $ex = $f1 && $c1 !== null;
        $ls[] = [(int)$art['art_cod'], mb_substr((string)$art['art_des'], 0, 30), $can, $pre, round($can * $pre, 2), $tar, $ex ? '0' : null, $ex ? $c1 : null, $ex ? $f1 : null, $ex ? $f2 : null];
    }
    if (!$ls) clau_dependenta_ok($in);   // 5.153: esborrar la plantilla d'un dia demana la contrasenya de la dependenta
    plan_txt_col(); $txt = implode("\n", array_map(fn($v) => (string)$v, enc_obs_cols((array)($in['txt'] ?? []))));   // 5.09
    if (trim($txt) === '') $txt = null;
    $abans = []; foreach ($dias as $d) $abans[$d] = plan_resum($c, $tra, $d);
    $pdo = db(); $pdo->beginTransaction();
    try {
        foreach ($dias as $d) {
            ex("DELETE FROM t70encl WHERE tpv_cli = ? AND COALESCE(tpv_tra, '') = ? AND tpv_dia = ?", [$c, $tra, $d]);
            foreach ($ls as $k => [$art, $des, $can, $pre, $imp, $tar, $ex, $c1, $f1, $f2])
                ex('INSERT INTO t70encl (tpv_cli, tpv_tra, tpv_dia, tpv_num, tpv_art, tpv_des, tpv_can, tpv_pre, tpv_imp, tpv_tar, tpv_hor, tpv_ex, tpv_can1, tpv_fec1, tpv_fec2, tpv_cai, tpv_nom, tpv_fes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$c, $tra, $d, $k + 1, $art, $des, $can, $pre, $imp, $tar, $hor, $ex, $c1, $f1, $f2, (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 15), $fes]);
        }
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); json_out(['error' => 'No s\'ha pogut desar la plantilla: ' . err_msg($e)], 500); }
    try { foreach ($dias as $d) ex("UPDATE t70encl SET tpv_txt = ? WHERE tpv_cli = ? AND COALESCE(tpv_tra, '') = ? AND tpv_dia = ?", [$txt, $c, $tra, $d]); }   // 5.09: els textos
    catch (Throwable $e) { error_log('tpvweb plan txt: ' . $e->getMessage()); }
    foreach ($dias as $i => $d) {
        $des = plan_resum($c, $tra, $d);
        plan_log($c, $tra, $d, $abans[$d] === '' ? 'nou' : ($des === '' ? 'esborrat' : ($i ? 'copiat' : 'modificat')), $caj, $abans[$d] ?: null, $des ?: null);
    }
    // 5.153 (22/12/2026, l'usuari: «al quitar la plantilla de un día se borran solos sus encargos pendientes, con contraseña»): els encàrrecs de plantilla
    //   pendents d'aquell dia de la setmana, d'avui en endavant (sense a compte, ni web ni Amics)
    $encs = !$ls ? plan_enc_treu($c, $tra, array_values(array_filter($dias, fn($d) => $d <= 7))) : 0;
    json_out(['ok' => true, 'dias' => $dias, 'encs' => $encs]);
}
/** 5.152 / 5.153: esborra els encàrrecs de plantilla pendents del client d'avui en endavant ($dies = dies de la setmana 1–7; null = tots). Torna quants. */
function plan_enc_treu(int $c, string $tra, ?array $dies): int {
    if ($dies !== null && !$dies) return 0;
    $hoy = date('Y-m-d'); if (enc_any_nou()) any_posa(enc_any_nou());
    $docs = [];
    foreach (q("SELECT tpv_doc, tpv_fec FROM t71enc WHERE tpv_cli = ? AND COALESCE(tpv_tra, '') = ? AND tpv_dia = 'SI' AND COALESCE(tpv_win, '') NOT IN ('WEB', 'OBS')
                AND COALESCE(tpv_tic, '') = '' AND COALESCE(tpv_efe, 0) <= 0 AND tpv_fec >= ?", [$c, $tra, $hoy]) as $r)
        if ($dies === null || in_array((int)date('N', strtotime(substr((string)$r['tpv_fec'], 0, 10))), $dies, true)) $docs[] = (int)$r['tpv_doc'];
    if (!$docs) return 0;
    enc_nota_tabla(); $pdo = db(); $pdo->beginTransaction();
    try { foreach ($docs as $d) { enc_notas_borrar($d); ex('DELETE FROM t71encl WHERE tpv_doc = ?', [$d]); ex('DELETE FROM t71enc WHERE tpv_doc = ?', [$d]); } $pdo->commit(); }
    catch (Throwable $e) { $pdo->rollBack(); error_log('tpvweb plan_enc_treu: ' . $e->getMessage()); return 0; }
    if (($eb = enc_hores_base()) !== '') { $y = (int)(q1('SELECT @any y')['y'] ?? 0);
        foreach ($docs as $d) { try { enc_v2_desa((int)($_SESSION['tienda_cod'] ?? 0), $y, $d, $hoy, [], null, $eb); } catch (Throwable $e) { error_log('tpvweb plan_enc_treu v2: ' . $e->getMessage()); } } }
    return count($docs);
}
// 5.152 (22/12/2026, l'usuari, Figaró: «clientes que tenían que haber desaparecido: estaban dados de baja, la plantilla o el cliente; mira el viejo
//   contra el nuevo y esos clientes se han de sacar»): TREURE PLANTILLA = s'esborra la plantilla del client (tots els dies) i els seus encàrrecs de
//   plantilla que encara no s'han servit, d'avui en endavant, sense a compte. Amb la contrasenya de la dependenta (o la llave maestra).
if ($a === 'plan_treure' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    clau_dependenta_ok($in);
    $c = (int)($in['cli'] ?? 0); $tra = (string)($in['tra'] ?? '') === '' ? '' : 'T';
    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]);
    if ($c <= 0) json_out(['error' => 'Client no vàlid.'], 400);
    $abans = []; for ($d = 1; $d <= 9; $d++) $abans[$d] = plan_resum($c, $tra, $d);
    $docs = []; $hoy = date('Y-m-d');
    if (enc_any_nou()) any_posa(enc_any_nou());
    foreach (q("SELECT tpv_doc FROM t71enc WHERE tpv_cli = ? AND COALESCE(tpv_tra, '') = ? AND tpv_dia = 'SI' AND COALESCE(tpv_win, '') NOT IN ('WEB', 'OBS')
                AND COALESCE(tpv_tic, '') = '' AND COALESCE(tpv_efe, 0) <= 0 AND tpv_fec >= ?", [$c, $tra, $hoy]) as $r) $docs[] = (int)$r['tpv_doc'];
    enc_nota_tabla();
    $pdo = db(); $pdo->beginTransaction();
    try {
        ex("DELETE FROM t70encl WHERE tpv_cli = ? AND COALESCE(tpv_tra, '') = ?", [$c, $tra]);
        foreach ($docs as $d) { enc_notas_borrar($d); ex('DELETE FROM t71encl WHERE tpv_doc = ?', [$d]); ex('DELETE FROM t71enc WHERE tpv_doc = ?', [$d]); }
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); json_out(['error' => 'No s\'ha pogut treure la plantilla: ' . err_msg($e)], 500); }
    if ($docs && ($eb = enc_hores_base()) !== '') { $y = (int)(q1('SELECT @any y')['y'] ?? 0);
        foreach ($docs as $d) { try { enc_v2_desa((int)($_SESSION['tienda_cod'] ?? 0), $y, $d, $hoy, [], null, $eb); } catch (Throwable $e) { error_log('tpvweb plan_treure v2: ' . $e->getMessage()); } } }
    for ($d = 1; $d <= 9; $d++) if ($abans[$d] !== '') plan_log($c, $tra, $d, 'esborrat', $caj ?: null, $abans[$d], null);
    json_out(['ok' => true, 'encs' => count($docs)]);
}
if ($a === 'plan_vac' && $_SERVER['REQUEST_METHOD'] === 'POST') {            // vacances del client (no es generen encàrrecs entre les dues dates)
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $c = (int)($in['cli'] ?? 0); $tra = (string)($in['tra'] ?? '') === '' ? '' : 'T';
    $v1 = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['va1'] ?? '')) ? $in['va1'] : null;
    $v2 = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['va2'] ?? '')) ? $in['va2'] : $v1;
    if ($v1 && $v2 < $v1) json_out(['error' => 'La data final de les vacances és anterior a la inicial.'], 400);
    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]); if (!$caj) json_out(['error' => 'Tria qui atén (caixer/a).'], 400);
    $ant = $tra === '' ? q1('SELECT cli_va1 a, cli_va2 b FROM t12cli WHERE cli_cod = ?', [$c]) : q1('SELECT cli_va1 a, cli_va2 b FROM t13tra WHERE g_cod = ?', [$c]);
    $vt = fn($a, $b) => $a ? 'del ' . date('d/m/Y', strtotime((string)$a)) . ' al ' . date('d/m/Y', strtotime((string)($b ?: $a))) : null;
    plan_log($c, $tra, null, 'vacances', $caj, $vt($ant['a'] ?? null, $ant['b'] ?? null), $vt($v1, $v2));
    ex($tra === '' ? 'UPDATE t12cli SET cli_va1 = ?, cli_va2 = ? WHERE cli_cod = ?' : 'UPDATE t13tra SET cli_va1 = ?, cli_va2 = ? WHERE g_cod = ?', [$v1, $v1 ? $v2 : null, $c]);
    json_out(['ok' => true]);
}
/** La data que es genera per a cada casella: el pròxim dia de la setmana (avui inclòs) o la data del festiu. */
function plan_data(int $dia, ?string $fes): ?string {
    if ($fes) return $fes;                                                    // dia triat (o festiu)
    $hoy = (int)date('N');
    return date('Y-m-d', strtotime('+' . (($dia - $hoy + 7) % 7) . ' days'));
}
/** Aquest client o treballador ja té encàrrec aquell dia (fet aquest any o l'anterior). */
function enc_hi_ha(string $f, int $cli, string $tra): bool { return (bool)enc_anys(fn() => q("SELECT 1 x FROM t71enc WHERE tpv_fec = ? AND tpv_cli = ? AND COALESCE(tpv_tra, '') = ? LIMIT 1", [$f, $cli, $tra])); }
/** Genera els encàrrecs d'un dia de plantilla per a $fecha (com TpvEnc.GeneraEnc). $nomesFes: només les línies marcades «Festiu». */
function plan_genera(int $dia, string $fecha, bool $nomesFes, bool $repetir, array $caj, array &$res): void {
    $rows = q('SELECT * FROM t70encl WHERE tpv_dia = ?' . ($nomesFes ? ' AND tpv_fes = 1' : '') . " ORDER BY tpv_cli, COALESCE(tpv_tra, ''), tpv_num", [$dia]);
    $grups = [];
    foreach ($rows as $r) $grups[(int)$r['tpv_cli'] . '|' . trim((string)$r['tpv_tra'])][] = $r;
    foreach ($grups as $k => $ls) {
        [$cli, $tra] = explode('|', $k, 2); $cli = (int)$cli;
        $f = $tra === '' ? q1('SELECT cli_nom n, cli_te1 tel, cli_fecb baja, cli_va1 va1, cli_va2 va2 FROM t12cli WHERE cli_cod = ?', [$cli])
                         : q1('SELECT g_des n, g_te1 tel, g_baja baja, cli_va1 va1, cli_va2 va2 FROM t13tra WHERE g_cod = ?', [$cli]);
        $nom = (string)($f['n'] ?? ('Client ' . $cli));
        if ($f && $f['baja'] && $f['baja'] <= $fecha) { $res['baixa'][] = $nom; continue; }
        if ($f && $f['va1'] && $fecha >= $f['va1'] && $fecha <= ($f['va2'] ?: $f['va1'])) { $res['vacances'][] = $nom; continue; }
        if (!$repetir && enc_hi_ha($fecha, $cli, $tra)) { $res['ja'][] = $nom; continue; }
        $lin = []; $tot = 0.0;
        foreach ($ls as $r) {
            $art = (int)$r['tpv_art']; if ($art <= 0) continue;
            $can = (float)$r['tpv_can'];
            if ($r['tpv_fec1'] && $fecha >= $r['tpv_fec1'] && $fecha <= ($r['tpv_fec2'] ?: $r['tpv_fec1'])) $can = (float)$r['tpv_can1'];   // EXTRA
            if ($can == 0) continue;
            $tar = trim((string)$r['tpv_tar']);
            $a = q1('SELECT art_des, art_ven FROM t11art WHERE art_cod = ?', [$art]);
            $pre = (float)$r['tpv_pre'];
            if ($tar !== '') { $p = q1('SELECT pv1 FROM t11tar WHERE art_cod = ? AND art_tar = ?', [$art, (int)$tar]); if ($p && $p['pv1'] !== null) $pre = (float)$p['pv1']; }
            $imp = round($can * $pre, 2); $tot += $imp;
            $lin[] = [$art, mb_substr((string)($a['art_des'] ?? $r['tpv_des']), 0, 30), $can, $pre, $imp, $tar, $a['art_ven'] ?? null];
        }
        if ($lin) {
            $r0 = $ls[0]; $hor = trim((string)$r0['tpv_hor']) !== '' ? (string)$r0['tpv_hor'] : null;
            any_posa(enc_any_nou());                                          // 5.58: l'any del dia que es genera
            $doc = (int)(q1('SELECT MAX(tpv_doc) m FROM t71enc')['m'] ?? 0) + 1;
            // tpv_cai / tpv_nom de l'encàrrec = qui el genera (no qui va fer la plantilla ni qui el cobrarà)
            // 5.09: els textos de la plantilla, a les 12 línies de text de l'encàrrec
            $obsC = enc_obs_cols(explode("\n", (string)($r0['tpv_txt'] ?? '')));
            ex("INSERT INTO t71enc (tpv_doc, tpv_cli, tpv_tra, tpv_fec, tpv_cai, tpv_nom, tpv_nomc, tpv_tel, tpv_tot, tpv_dia, tpv_win, tpv_hor, tpv_fecc, tpv_horc, " . ENC_DES . ") VALUES (?,?,?,?,?,?,?,?,?,'SI',?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
               array_merge([$doc, $cli, $tra, $fecha, (int)$caj['g_cod'], mb_substr((string)$caj['g_des'], 0, 15), mb_substr($nom, 0, 25), mb_substr((string)($f['tel'] ?? ''), 0, 12) ?: null, round($tot, 2), term_nom(), $hor, date('Y-m-d'), date('H:i')], $obsC));
            foreach ($lin as $i => [$art, $des, $can, $pre, $imp, $tar, $gru])
                ex('INSERT INTO t71encl (tpv_doc, tpv_num, tpv_fec, tpv_art, tpv_des, tpv_can, tpv_pre, tpv_imp, tpv_tar, tpv_cli, tpv_tra, tpv_hor, tpv_gru) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                   [$doc, $i + 1, $fecha, $art, $des, $can, $pre, $imp, $tar, $cli, $tra, $hor, $gru]);
            $res['fets']++; $res['docs'][] = $doc;
        }
        // Quan l'extra ja ha passat, es treu (com el tpvwin)
        ex("UPDATE t70encl SET tpv_fec1 = NULL, tpv_fec2 = NULL, tpv_ex = NULL, tpv_can1 = NULL WHERE tpv_cli = ? AND COALESCE(tpv_tra, '') = ? AND tpv_dia = ? AND tpv_fec2 IS NOT NULL AND tpv_fec2 < ?", [$cli, $tra, $dia, min($fecha, date('Y-m-d'))]);   // 5.52: quan ha passat de debò (amb el calendari es pot generar abans un dia més llunyà)
    }
}
if ($a === 'plan_previ') {                                                    // abans de generar: quants clients té la plantilla d'aquell dia i quants ja tenen encàrrec
    $f = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['f'] ?? '')) ? (string)$_GET['f'] : date('Y-m-d');
    $pla = (int)($_GET['pla'] ?? 0); $sem = (int)date('N', strtotime($f)); $dia = $pla === 8 || $pla === 9 ? $pla : $sem;
    $w = $dia > 7 ? '(tpv_dia = ? OR (tpv_dia = ? AND tpv_fes = 1))' : 'tpv_dia = ?'; $p = $dia > 7 ? [$dia, $sem] : [$dia];
    $cl = q("SELECT DISTINCT tpv_cli c, COALESCE(tpv_tra, '') tra FROM t70encl WHERE $w", $p);
    $ja = 0; foreach ($cl as $c) if (enc_hi_ha($f, (int)$c['c'], (string)$c['tra'])) $ja++;
    json_out(['f' => $f, 'dia' => $dia, 'sem' => $sem, 'clients' => count($cl), 'ja' => $ja]);
}
// 5.52 (15/12/2026, l'usuari: «marcar en un calendario los días»; «una P conforme ya se han hecho las plantillas y una M si ya hay encargos manuales»):
// per a cada dia del calendari, quants encàrrecs hi ha de plantilla (tpv_dia = 'SI') i quants fets a mà. 5.57.4 (16/12/2026, l'usuari: «una W en medio de la M y la P, para tener controlados los encargos de web»): els d'internet (tpv_win = 'WEB') a part. 5.74 (18/12/2026, l'usuari: «con las 4 letras»): i els obsequis dels Amics (tpv_win = 'OBS'), amb una A
if ($a === 'plan_cal') {
    $f1 = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['f'] ?? '')) ? (string)$_GET['f'] : date('Y-m-d');
    $n = max(1, min(120, (int)($_GET['n'] ?? 28))); $f2 = date('Y-m-d', strtotime($f1 . ' +' . ($n - 1) . ' days'));
    $d = [];
    foreach (enc_anys(fn() => q("SELECT tpv_fec f, SUM(CASE WHEN tpv_dia = 'SI' AND COALESCE(tpv_win, '') NOT IN ('WEB', 'OBS') THEN 1 ELSE 0 END) p, SUM(CASE WHEN tpv_dia = 'SI' OR tpv_win IN ('WEB', 'OBS') THEN 0 ELSE 1 END) m, SUM(CASE WHEN tpv_win = 'OBS' THEN 1 ELSE 0 END) o, SUM(CASE WHEN tpv_win = 'WEB' THEN 1 ELSE 0 END) w FROM t71enc WHERE tpv_fec BETWEEN ? AND ? GROUP BY tpv_fec", [$f1, $f2])) as $r) {
        $k = substr((string)$r['f'], 0, 10); $d[$k] = [($d[$k][0] ?? 0) + (int)$r['p'], ($d[$k][1] ?? 0) + (int)$r['m'], ($d[$k][2] ?? 0) + (int)$r['w'], ($d[$k][3] ?? 0) + (int)$r['o']];
    }
    json_out(['avui' => date('Y-m-d'), 'd' => (object)$d]);
}
if ($a === 'plan_generar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    // Es demana el dia: la plantilla és la del seu dia de la setmana; o FESTIU 1/2 (pla = 8/9) per a un dia de festa
    $fes = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['fecha'] ?? '')) ? (string)$in['fecha'] : null;
    $pla = (int)($in['pla'] ?? 0);
    if ($fes) { if ($fes < date('Y-m-d')) json_out(['error' => 'Aquest dia ja ha passat.'], 400); $dias = [$pla === 8 || $pla === 9 ? $pla : (int)date('N', strtotime($fes))]; }
    else $dias = array_values(array_unique(array_filter(array_map('intval', (array)($in['dias'] ?? [])), fn($d) => $d >= 1 && $d <= 7)));   // (forma antiga: pròxims dies de la setmana)
    // 5.52: uns quants dies de cop, cadascun amb la seva plantilla: llista = [{f, pla}]. Per ordre de data i sense repetits
    $feina = array_map(fn($d) => [$d, $fes], $dias);
    if (is_array($in['llista'] ?? null)) {
        $feina = [];
        foreach ($in['llista'] as $x) {
            $f = (string)($x['f'] ?? ''); $pla = (int)($x['pla'] ?? 0);
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $f, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) json_out(['error' => 'Tria el dia.'], 400);
            if ($f < date('Y-m-d')) json_out(['error' => 'Aquest dia ja ha passat.'], 400);
            $feina[$f] = [$pla === 8 || $pla === 9 ? $pla : (int)date('N', strtotime($f)), $f];
        }
        ksort($feina); if (count($feina) > 31) json_out(['error' => 'Massa dies de cop.'], 400);
    }
    if (!$feina) json_out(['error' => 'Tria el dia.'], 400);
    $repetir = !empty($in['repetir']);
    $caj = q1('SELECT g_cod, g_des FROM t13tra WHERE g_cod = ?', [(int)($in['cajero'] ?? 0)]); if (!$caj) json_out(['error' => 'Tria qui atén (caixer/a).'], 400);
    $pdo = db(); $pdo->beginTransaction();
    $out = [];
    try {
        foreach ($feina as [$d, $f]) {
            $fecha = plan_data($d, $f);
            $res = ['dia' => $d, 'f' => $fecha, 'fets' => 0, 'docs' => [], 'ja' => [], 'vacances' => [], 'baixa' => []];
            plan_genera($d, $fecha, false, $repetir, $caj, $res);
            if ($d > 7) { $sem = (int)date('N', strtotime($fecha)); plan_genera($sem, $fecha, true, $repetir, $caj, $res); }   // festiu: també els clients d'aquell dia marcats «Festiu»
            $out[] = $res;
        }
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); json_out(['error' => 'No s\'han pogut generar els encàrrecs: ' . err_msg($e)], 500); }
    json_out(['ok' => true, 'r' => $out]);
}
// ---------- 2.98: COMANDA OFICINA (previsio.php?m=com): comandes de venda a l'Oficina (comcab / comlin), al client equivalent de la botiga ----------
// 4.18 (l'usuari: «la proposta de previsió ha de ser el mateix a la botiga que a l'Oficina»): el càlcul i el desat són els de l'Oficina (erpweb/inc/previsio_com.php)
if (in_array($a, ['com', 'com_guardar'], true)) {
    if (empty($_SESSION['func']) || !puede(33)) json_out(['error' => 'Sin permiso.'], 403);
    $B = base_empresa(); if ($B === '' || !nombre_base_ok($B)) json_out(['error' => 'Esta tienda no trabaja con la Oficina: no se pueden hacer comandas.'], 400);
    $tie = (int)($_SESSION['tienda_cod'] ?? 0); if ($tie < 1) json_out(['error' => 'No se sabe qué tienda es esta.'], 400);
    $in = $_SERVER['REQUEST_METHOD'] === 'POST' ? (csrf_check() ?? (json_decode(file_get_contents('php://input'), true) ?: [])) : [];
    $fec = (string)($in['fec'] ?? $_GET['fec'] ?? ''); $via = substr(preg_replace('/\D/', '', (string)($in['via'] ?? $_GET['via'] ?? '1')), 0, 1) ?: '1';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) json_out(['error' => 'Fecha no válida.'], 400);
    $tip = (string)($in['tip'] ?? $_GET['tip'] ?? '') === 'R' ? 'R' : 'P';   // P producció (per dia) · R revenda (per setmana)
    require_once dirname(__DIR__) . '/erpweb/inc/previsio_com.php';
    try {
        $pd = pdo_mysql($B); prv_taules($pd); comt_taula($pd);
        if ($a === 'com') {
            $fc = dirname(__DIR__) . '/erpweb/config.local.php'; $emp = is_file($fc) ? (string)(((array)(include $fc))['empresa'] ?? '1') : '1';   // l'empresa de l'Oficina (mesos de la proposta)
            if (!q1("SELECT 1 x FROM `$B`.empresa WHERE em_cod = ? LIMIT 1", [$emp])) $emp = (string)(empresa_oficina()['em_cod'] ?? $emp);   // 4.27: si a l'Oficina li han canviat el numero
            json_out(prv_carregar($pd, $emp, $tie, $fec, $via, $tip) + ['eq' => (object)prv_equiv($pd)]);
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'POST'], 405);
        $caj = (int)($_SESSION['func_caj'] ?? 0); $ls = (array)($in['l'] ?? []);
        if (!$ls) { prv_esborrar($pd, $tie, $fec, $via, $tip, 'T'); $r = ['num' => null, 'total' => 0]; }   // tiquet buit: fora la comanda
        else $r = prv_desar($pd, $tie, $fec, $via, $tip, $ls, trim((string)(q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [$caj])['g_des'] ?? '')) ?: 'Botiga ' . $tie, 'T', !empty($in['nou']));
        registre_tpv('comanda_oficina', $fec . ' V' . $via . ' · ' . ($r['num'] ?? 'esborrada') . ' · ' . number_format((float)$r['total'], 2, ',', '.'), $caj);
        json_out(['ok' => true, 'num' => $r['num'], 'total' => $r['total']]);
    } catch (RuntimeException $e) { json_out(['error' => $e->getMessage()], 400); }
      catch (Throwable $e) { error_log('tpvweb comanda oficina: ' . $e->getMessage()); json_out(['error' => 'No se pudo: ' . err_msg($e)], 500); }
}
// ---------- PREVISIO FORN / VALORACIO FULLA / REGULARITZAR MAGATZEM ----------
if (in_array($a, ['pantalla', 'prev', 'prev_guardar', 'prev_copiar', 'val_guardar', 'regul', 'regul_guardar', 'dev', 'dev_guardar'], true)) {
    require_once __DIR__ . '/inc/magatzem.php';
    try { magatzem_tablas(); } catch (Throwable $e) { json_out(['error' => $e->getMessage()], 500); }
    if (empty($_SESSION['func']) || !(puede(33) || puede(34) || puede(35) || puede(39))) json_out(['error' => 'Sin permiso.'], 403);
    if (in_array($a, ['prev_guardar', 'prev_copiar', 'val_guardar', 'regul_guardar', 'dev_guardar'], true) && $_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'POST'], 405);   // 4.20: desar, mai amb un enllaç
    $in = $_SERVER['REQUEST_METHOD'] === 'POST' ? (csrf_check() ?? (json_decode(file_get_contents('php://input'), true) ?: [])) : [];
    $fec = (string)($in['fec'] ?? $_GET['fec'] ?? ''); $via = substr(preg_replace('/\D/', '', (string)($in['via'] ?? $_GET['via'] ?? '1')), 0, 1) ?: '1';
    if ($a !== 'pantalla' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) json_out(['error' => 'Fecha no válida.'], 400);
    if ($a !== 'pantalla') any_de_data($fec);   // 5.58: comandes al forn i albarans de magatzem, a l'any del seu dia
    try {
        if ($a === 'pantalla') {
            $conf = []; $PT = pant_taules();
            foreach (q('SELECT tpv_tip, tpv_cai, tpv_nump, tpv_pos, tpv_art, tpv_pan, tpv_des, tpv_des1, tpv_des2, tpv_bmp, tpv_col, tpv_bold, tpv_flat FROM ' . $PT['conf'] . ' WHERE 1 = 1' . $PT['w'] . ' ORDER BY tpv_tip, tpv_cai, tpv_nump, tpv_pos') as $r)
                $conf[] = [$r['tpv_tip'], (string)$r['tpv_cai'], (int)$r['tpv_nump'], (int)$r['tpv_pos'], $r['tpv_art'] === null ? null : (int)$r['tpv_art'], (string)($r['tpv_pan'] ?? ''),
                           (string)($r['tpv_des'] ?? ''), (string)($r['tpv_des1'] ?? ''), (string)($r['tpv_des2'] ?? ''), (string)($r['tpv_bmp'] ?? ''), (string)($r['tpv_col'] ?? ''), (int)$r['tpv_bold'], $r['tpv_flat'] === null ? null : (int)$r['tpv_flat']];
            $arts = []; foreach (q('SELECT art_cod, art_des FROM t11art') as $r) $arts[(int)$r['art_cod']] = (string)$r['art_des'];
            json_out(['imgs' => is_dir(__DIR__ . '/assets/bmp') && count(glob(__DIR__ . '/assets/bmp/*.png')) > 0, 'grupos' => q('SELECT g_cod c, g_des d, g_bmp b FROM ' . $PT['grups'] . ' WHERE 1 = 1' . $PT['w'] . ' ORDER BY g_pos, g_cod'), 'conf' => $conf, 'arts' => (object)$arts, 'eq' => (object)art_equiv_mapa(), 'csrf' => csrf()]);
        }
        if ($a === 'prev') json_out(prev_cargar($fec, $via));
        if ($a === 'prev_guardar') { if (!puede(33)) json_out(['error' => 'Sin permiso.'], 403); prev_guardar($fec, $via, (array)($in['lineas'] ?? [])); json_out(['ok' => true]); }
        if ($a === 'prev_copiar') { if (!puede(33)) json_out(['error' => 'Sin permiso.'], 403); $de = (string)($in['de'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $de)) json_out(['error' => 'Fecha no válida.'], 400); json_out(['ok' => true, 'n' => prev_copiar($fec, $de)]); }
        if ($a === 'val_guardar') { if (!puede(34)) json_out(['error' => 'Sin permiso.'], 403); json_out(['ok' => true, 'n' => val_guardar($fec, $via, (array)($in['lineas'] ?? []))]); }
        if ($a === 'dev') json_out(['lineas' => dev_cargar($fec)]);
        if ($a === 'dev_guardar') { if (!puede(39)) json_out(['error' => 'Sin permiso.'], 403); json_out(['ok' => true, 'n' => dev_guardar($fec, (array)($in['lineas'] ?? []))]); }
        if ($a === 'regul') json_out(['lineas' => regul_cargar($fec)]);
        if ($a === 'regul_guardar') { if (!puede(35)) json_out(['error' => 'Sin permiso.'], 403); json_out(['ok' => true, 'n' => regul_guardar($fec, (array)($in['lineas'] ?? []))]); }
    } catch (PDOException $e) { error_log('tpvweb magatzem: ' . $e->getMessage()); json_out(['error' => 'Error de la base de datos (¿existen T72PED, T73ALB, T80ALM?).'], 500); }
      catch (Throwable $e) { json_out(['error' => $e->getMessage()], 400); }
}
json_out(['error' => 'Acción desconocida.'], 400);
