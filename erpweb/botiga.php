<?php
// Botigues (com FACWIN, Tienda.pas / Tienda.dfm + captures de la FACWIN actual, 19/11/2026): fitxa de cada botiga a t49ten.
// La botiga es regeix per aquestes dades (client i sèrie de les devolucions del TPV, pantalla, magatzem, tarifes, subcomptes, tiquet, caixers).
// Pestanyes: Tarifa (t49tar), Subcompta (t49sub), Configuració Tiquet (t49emp, clau = codi de botiga en text), Caixer/a (t13ten), Despesses (em_des/em_imp).
// Com les altres fitxes: s'entra en blanc; s'escriu un codi: si existeix es modifica, si no és una botiga nova (s'afegeix en desar); Esc pregunta desar.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/albara.php';
require_login();

const CAMPS_BOT = [
    'em_nom' => ['t', 30], 'em_dir' => ['t', 30], 'em_pob' => ['t', 30], 'em_pro' => ['t', 25], 'em_pos' => ['t', 5],
    'em_te1' => ['t', 12], 'em_te2' => ['t', 12], 'em_cli' => ['n'], 'em_ser' => ['k'], 'em_pant' => ['k'], 'em_alm' => ['k'],
    'em_feca' => ['d'], 'em_baja' => ['b'], 'em_mes' => ['b'],   // em_env (Unitat d'enviament per xarxa) anul·lat 21/11/2026: a la web no cal
    'em_real' => ['l', [0, 1]],   // Funcionament (21/11/2026): 0 = PROVES (la botiga ven amb FACWIN, la web és per provar), 1 = REAL (ven amb la web)
    // Dades Comptabilitat
    'em_emp' => ['t', 6], 'em_cta' => ['t', 9], 'em_cai' => ['t', 30], 'em_serc' => ['k'], 'em_ten1' => ['n'],
    // Despesses (import diari)
    'em_des1' => ['t', 35], 'em_des2' => ['t', 35], 'em_des3' => ['t', 35], 'em_des4' => ['t', 35], 'em_des5' => ['t', 35], 'em_des6' => ['t', 35],
    'em_imp1' => ['m'], 'em_imp2' => ['m'], 'em_imp3' => ['m'], 'em_imp4' => ['m'], 'em_imp5' => ['m'], 'em_imp6' => ['m'],
];
// Configuració Tiquet (t49emp): els noms dels camps del formulari porten el prefix tq_ per no barrejar-se amb t49ten
const CAMPS_TIQ = [
    'em_nom' => ['t', 35], 'em_dni' => ['t', 12], 'em_imp' => ['b'], 'em_cab1' => ['t', 40], 'em_cab2' => ['t', 40], 'em_cab3' => ['t', 40], 'em_cab4' => ['t', 40],
    'em_exc' => ['b'], 'em_lin1' => ['t', 40], 'em_lin2' => ['t', 40], 'em_lin3' => ['t', 40], 'em_exl' => ['b'], 'em_term' => ['n'], 'em_cta' => ['t', 9],
    'em_logo' => ['t', 60],   // 2.757 (l'usuari): fora el camp C.Blats (BLATS no existeix)
];

// Columna nova: Funcionament de la botiga (Proves / Real). Per defecte Proves.
botiga_real_col();
// 5.08 / 2.758 (14/12/2026, l'usuari: «al lado de las líneas del ticket, qué letra tiene y qué letra queremos poner i grabar» → «el número que quiero i negrita sí o no»):
// mida 1–4 i negreta de cada línia de Capçalera i Peu, a t49emp.em_lletra «cab1=2,0;cab2=2,0;...;lin1=1,0» (la Caixa la fa servir a ticket.php)
try { ex('ALTER TABLE t49emp ADD COLUMN IF NOT EXISTS em_lletra VARCHAR(80) NULL'); } catch (Throwable $e) { error_log('erpweb em_lletra: ' . $e->getMessage()); }
/** La connexió FTP de Utilitats (la mateixa que la Caixa: tpvweb/data/ftp.php), per al SÍ/NO d'enviar dades a FACWIN de cada botiga. */
function bot_fw_ruta(): string { return dirname(__DIR__) . '/tpvweb/data/ftp.php'; }
function bot_fw_cfg(): array { return is_file(bot_fw_ruta()) ? (array)(include bot_fw_ruta()) : []; }
function bot_fw_desar(array $c): void {
    $d = dirname(bot_fw_ruta()); if (!is_dir($d)) @mkdir($d, 0770, true);
    if (@file_put_contents(bot_fw_ruta(), "<?php\n// Datos del FTP de la central (se cambian en Funcions > Gestió > Comunicacions > Configuració FTP o en la Oficina > Actualitzar dades de FACWIN).\nreturn " . var_export($c, true) . ";\n", LOCK_EX) === false) throw new RuntimeException('no es pot desar ' . bot_fw_ruta());
    if (function_exists('opcache_invalidate')) @opcache_invalidate(bot_fw_ruta(), true);
}
// 2.763 / Caixa 5.13 (14/12/2026, l'usuari: «en configurar ticket pondremos las opciones de cerrar caja»): t49emp.em_tz «imp=1;mon=1;cop=1;ceg=1»
// imp = imprimir la Z en tancar · mon = monedes i bitllets a la Z · cop = còpies (1–9) · ceg = quadrament a cegues (no es veu el que hi hauria d'haver)
try { ex('ALTER TABLE t49emp ADD COLUMN IF NOT EXISTS em_tz VARCHAR(40) NULL'); } catch (Throwable $e) { error_log('erpweb em_tz: ' . $e->getMessage()); }
function tiq_tz(?string $v): array {
    $r = ['imp' => 1, 'mon' => 1, 'cop' => 1, 'ceg' => 1, 'mov' => 0];   // 2.764: mov = tots els moviments a la Z
    foreach (explode(';', (string)$v) as $p) if (preg_match('/^(imp|mon|cop|ceg|mov)=(\d)$/', trim($p), $x)) $r[$x[1]] = (int)$x[2];
    $r['cop'] = max(1, min(9, $r['cop'])); return $r;
}
const TIQ_LL = ['cab1' => 2, 'cab2' => 2, 'cab3' => 2, 'cab4' => 2, 'lin1' => 1, 'lin2' => 1, 'lin3' => 1];   // mida per defecte (com sortia fins ara)
function tiq_ll(?string $v): array {
    $r = []; foreach (TIQ_LL as $k => $m) $r[$k] = [$m, 0];
    foreach (explode(';', (string)$v) as $p) if (preg_match('/^(cab[1-4]|lin[1-3])=([1-4]),([01])$/', trim($p), $x)) $r[$x[1]] = [(int)$x[2], (int)$x[3]];
    return $r;
}
/** La línia de text + al costat la mida (1–4) i Negreta. */
function tiq_fila(string $k, string $etq, array $tqf, array $ll): string {
    [$mi, $ne] = $ll[$k];
    return '<div class="fila" style="align-items:flex-end;gap:6px">' . f_txt('tq_em_' . $k, $etq, $tqf, 40, 42)
         . '<label class="c" title="' . h(t('1 normal · 2 alta · 3 grande · 4 muy grande')) . '"><span>' . h(t('Mida')) . '</span><input name="tqm_' . $k . '" value="' . $mi . '" inputmode="numeric" maxlength="1" class="n" style="width:3ch"></label>'
         . '<label class="k"><input type="checkbox" name="tqn_' . $k . '" value="1"' . ($ne ? ' checked' : '') . '> <b>' . h(t('Negreta')) . '</b></label></div>';
}

// 2.382 (04/12/2026, l'usuari: «en tiendas despeses tenim uns gastos a piñón fijo, vamos a abrir el archivo, insertar, aceptar y borrar, tendrá
// importe diario, al lado de cada gasto la cuenta contable, y un gasto de % será la primera sin modificar: dto descuentos o precio coste, uno o lo otro»):
// arxiu botdes. Línia 0 = la fixa del %, sobre els DESCOMPTES (D) o sobre el PREU COST (C); línies 1.. = despeses amb import diari i subcompta.
// Les 6 primeres també es copien a em_des1-6 / em_imp1-6 (la fitxa de botiga del TPV encara les fa servir).
const BOTDES_PCT = 'Dte. descomptes / Preu cost';
function botdes_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex("CREATE TABLE IF NOT EXISTS botdes (g_tie INT NOT NULL, g_lin INT NOT NULL, g_des VARCHAR(35) NULL, g_imp DECIMAL(12,2) NULL, g_pct DECIMAL(6,2) NULL,
        g_bas CHAR(1) NULL, g_cta VARCHAR(9) NULL, PRIMARY KEY (g_tie, g_lin)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
/** Les files del formulari de despeses (des[0] = la del %), ja comprovades. */
function botdes_post(): array {
    $o = []; $n = 0;
    foreach ((array)($_POST['des'] ?? []) as $k => $r) {
        if (!is_array($r)) continue;
        $cta = trim((string)($r['cta'] ?? ''));
        if ($cta !== '' && !preg_match('/^\d{1,9}$/', $cta)) throw new RuntimeException(t('Subcompta no vàlida') . ": $cta.");
        if ((string)$k === '0') {
            $p = str_replace(',', '.', trim((string)($r['pct'] ?? '')));
            if ($p !== '' && (!is_numeric($p) || (float)$p < 0 || (float)$p > 100)) throw new RuntimeException(t('El % ha de ser de 0 a 100.'));
            $o[0] = ['des' => BOTDES_PCT, 'imp' => null, 'pct' => $p === '' ? null : round((float)$p, 2), 'bas' => ($r['bas'] ?? 'D') === 'C' ? 'C' : 'D', 'cta' => $cta ?: null];
            continue;
        }
        if (!empty($r['x'])) continue;
        $d = trim(mb_substr((string)($r['des'] ?? ''), 0, 35)); $i = str_replace(',', '.', trim((string)($r['imp'] ?? '')));
        if ($d === '' && ($i === '' || (float)$i == 0.0) && $cta === '') continue;
        if ($i !== '' && !is_numeric($i)) throw new RuntimeException(t('Import no vàlid') . ': ' . ($d ?: $i) . '.');
        $o[++$n] = ['des' => $d ?: null, 'imp' => $i === '' ? null : round((float)$i, 2), 'pct' => null, 'bas' => null, 'cta' => $cta ?: null];
    }
    if (!isset($o[0])) $o[0] = ['des' => BOTDES_PCT, 'imp' => null, 'pct' => null, 'bas' => 'D', 'cta' => null];
    ksort($o); return $o;
}
/** Les despeses d'una botiga (si encara no té arxiu: les 6 antigues de la fitxa). */
function botdes_files(int $cod, array $f): array {
    $o = [];
    foreach (q('SELECT g_lin, g_des, g_imp, g_pct, g_bas, g_cta FROM botdes WHERE g_tie = ? ORDER BY g_lin', [$cod]) as $r)
        $o[(int)$r['g_lin']] = ['des' => $r['g_des'], 'imp' => $r['g_imp'], 'pct' => $r['g_pct'], 'bas' => $r['g_bas'], 'cta' => $r['g_cta']];
    if (!$o) { $n = 0; for ($i = 1; $i <= 6; $i++) if (trim((string)($f["em_des$i"] ?? '')) !== '' || (float)($f["em_imp$i"] ?? 0) != 0.0)
        $o[++$n] = ['des' => trim((string)($f["em_des$i"] ?? '')), 'imp' => $f["em_imp$i"], 'pct' => null, 'bas' => null, 'cta' => null]; }
    if (!isset($o[0])) $o[0] = ['des' => BOTDES_PCT, 'imp' => null, 'pct' => null, 'bas' => 'D', 'cta' => null];
    ksort($o); return $o;
}
try { botdes_taula(); } catch (Throwable $e) { error_log('erpweb botdes: ' . $e->getMessage()); }

/** Les files d'una rejilla editable (tar[], sub[], tre[]): les que tenen codi i no estan marcades per esborrar. */
function bot_files(string $nom): array {
    $o = [];
    foreach ((array)($_POST[$nom] ?? []) as $r) { if (!is_array($r) || !empty($r['x'])) continue; $c = trim((string)($r['cod'] ?? '')); if ($c === '') continue; $r['cod'] = $c; $o[] = $r; }
    return $o;
}
/** Desa les tres rejilles i la configuració del tiquet de la botiga (tot dins la mateixa transacció que la fitxa). */
function bot_desar_pestanyes(int $cod): void {
    // Tarifa: copiar d'una altra botiga, o les files de la rejilla
    $cT = (int)($_POST['copiar_tar'] ?? 0);
    ex('DELETE FROM t49tar WHERE g_tie = ?', [$cod]);
    if ($cT > 0 && $cT !== $cod) ex('INSERT INTO t49tar (g_cod, g_cli, g_tra, g_tie, g_vis) SELECT g_cod, g_cli, g_tra, ?, g_vis FROM t49tar WHERE g_tie = ?', [$cod, $cT]);
    else { $vist = []; foreach (bot_files('tar') as $r) { $t = (int)$r['cod']; if (isset($vist[$t])) continue; $vist[$t] = 1;
        ex('INSERT INTO t49tar (g_cod, g_cli, g_tra, g_tie, g_vis) VALUES (?, ?, ?, ?, ?)', [$t, empty($r['cli']) ? 0 : 1, empty($r['tra']) ? 0 : 1, $cod, empty($r['vis']) ? 0 : 1]); } }
    // Subcompta (grup de caixa → subcompta de vendes 700)
    $cS = (int)($_POST['copiar_sub'] ?? 0);
    ex('DELETE FROM t49sub WHERE g_tie = ?', [$cod]);
    if ($cS > 0 && $cS !== $cod) ex('INSERT INTO t49sub (g_cod, g_tie, g_cv) SELECT g_cod, ?, g_cv FROM t49sub WHERE g_tie = ?', [$cod, $cS]);
    else { $vist = []; foreach (bot_files('sub') as $r) { $g = (int)$r['cod']; if (isset($vist[$g])) continue; $vist[$g] = 1;
        $cv = mb_substr(trim((string)($r['cv'] ?? '')), 0, 9);
        if ($cv !== '' && !preg_match('/^\d+$/', $cv)) throw new RuntimeException("Subcompta no vàlida: $cv.");
        ex('INSERT INTO t49sub (g_cod, g_tie, g_cv) VALUES (?, ?, ?)', [$g, $cod, $cv === '' ? null : $cv]); } }
    // Caixer/a: treballadors de la botiga
    ex('DELETE FROM t13ten WHERE g_tie = ?', [$cod]);
    $vist = []; foreach (bot_files('tre') as $r) { $w = (int)$r['cod']; if (isset($vist[$w])) continue; $vist[$w] = 1; ex('INSERT INTO t13ten (g_cod, g_tie) VALUES (?, ?)', [$w, $cod]); }
    // 2.382 Despeses (arxiu botdes)
    if (isset($_POST['des'])) {
        ex('DELETE FROM botdes WHERE g_tie = ?', [$cod]);
        foreach (botdes_post() as $l => $r) ex('INSERT INTO botdes (g_tie, g_lin, g_des, g_imp, g_pct, g_bas, g_cta) VALUES (?, ?, ?, ?, ?, ?, ?)', [$cod, $l, $r['des'], $r['imp'], $r['pct'], $r['bas'], $r['cta']]);
    }
    // Configuració Tiquet (t49emp, clau = codi de botiga en text)
    $k = (string)$cod;
    if (!q1('SELECT 1 x FROM t49emp WHERE em_cod = ?', [$k])) ex('INSERT INTO t49emp (em_cod) VALUES (?)', [$k]);
    $set = []; $vals = [];
    foreach (CAMPS_TIQ as $c => $def) { $set[] = "`$c` = ?"; $vals[] = f_valor($c, $def, $_POST['tq_' . $c] ?? null); }
    ex('UPDATE t49emp SET ' . implode(', ', $set) . ' WHERE em_cod = ?', array_merge($vals, [$k]));
    $ll = []; foreach (TIQ_LL as $c => $m) { $v = (int)($_POST['tqm_' . $c] ?? $m); $ll[] = $c . '=' . max(1, min(4, $v ?: $m)) . ',' . (empty($_POST['tqn_' . $c]) ? 0 : 1); }   // 2.758
    try { ex('UPDATE t49emp SET em_lletra = ? WHERE em_cod = ?', [implode(';', $ll), $k]); } catch (Throwable $e) { error_log('erpweb em_lletra desar: ' . $e->getMessage()); }
    $tz = 'imp=' . (empty($_POST['tz_imp']) ? 0 : 1) . ';mon=' . (empty($_POST['tz_mon']) ? 0 : 1) . ';cop=' . max(1, min(9, (int)($_POST['tz_cop'] ?? 1))) . ';ceg=' . (empty($_POST['tz_ceg']) ? 0 : 1) . ';mov=' . (empty($_POST['tz_mov']) ? 0 : 1);   // 2.763
    try { ex('UPDATE t49emp SET em_tz = ? WHERE em_cod = ?', [$tz, $k]); } catch (Throwable $e) { error_log('erpweb em_tz desar: ' . $e->getMessage()); }
}

/** 2.299 (l'usuari: «cuando borrem una botiga ha de pedir contraseña maestra i borrar todo lo que cuelga: tickets, zetas, albaranes…»):
 *  totes les taules de la base amb columna `tienda` (tiquets, Z, cobraments, moviments, crèdit, albarans i encàrrecs del TPV, terminals, estoc…)
 *  + les pestanyes de la fitxa (g_tie). No es toquen: el registre, la jornada dels treballadors ni els albarans/factures de l'Oficina. */
function bot_taules_tie(): array {
    $o = [['t49tar', 'g_tie'], ['t49sub', 'g_tie'], ['t13ten', 'g_tie'], ['botdes', 'g_tie']];
    foreach (q("SELECT c.table_name t FROM information_schema.columns c JOIN information_schema.tables b ON b.table_schema = c.table_schema AND b.table_name = c.table_name
                WHERE c.table_schema = DATABASE() AND c.column_name = 'tienda' AND b.table_type = 'BASE TABLE' ORDER BY c.table_name") as $r)
        if (!in_array(strtolower((string)$r['t']), ['registre'], true)) $o[] = [(string)$r['t'], 'tienda'];
    return $o;
}
/** 2.300 (l'usuari: «Sí, bórralos»): el client equivalent de la botiga (em_cli), si cap altra botiga no el fa servir: se n'esborren
 *  els albarans de l'Oficina (albcab / alblin / cobrament) de tots els anys que NO estan facturats. Els facturats es queden (si no, la factura es trenca). */
function bot_cli_equiv(int $cod): int {
    $c = (int)(q1('SELECT em_cli FROM t49ten WHERE em_cod = ?', [$cod])['em_cli'] ?? 0);
    if ($c < 1 || q1('SELECT 1 x FROM t49ten WHERE em_cli = ? AND em_cod <> ? LIMIT 1', [$c, $cod])) return 0;
    return $c;
}
function bot_albs_ofi(int $cli): array {
    return $cli ? q("SELECT `any`, alb_clave FROM albcab WHERE alb_cli = ? AND TRIM(COALESCE(alb_fact, '')) = ''", [$cli]) : [];
}
/** Quantes files hi ha de la botiga a cada taula. */
function bot_compte_tie(int $cod): array {
    $o = [];
    foreach (bot_taules_tie() as [$tb, $c]) { try { $n = (int)(q1("SELECT COUNT(*) n FROM `$tb` WHERE `$c` = ?", [$cod])['n'] ?? 0); } catch (Throwable $e) { $n = 0; } if ($n) $o[$tb] = $n; }
    try {
        $cli = bot_cli_equiv($cod);
        if ($cli) {
            if ($n = count(bot_albs_ofi($cli))) $o[t('albarans Oficina client') . ' ' . $cli] = $n;
            if ($n = (int)(q1("SELECT COUNT(*) n FROM albcab WHERE alb_cli = ? AND TRIM(COALESCE(alb_fact, '')) <> ''", [$cli])['n'] ?? 0)) $o[t('facturats, es queden')] = $n;
        }
    } catch (Throwable $e) { error_log('erpweb botiga albarans: ' . $e->getMessage()); }
    return $o;
}

$cod = (int)($_GET['c'] ?? 0); $msg = ''; $err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $pdo = db();
    if (($_POST['accio'] ?? '') === 'veure_esb') {   // què s'esborrarà (per al diàleg)
        try { json_out(['ok' => 1, 'files' => bot_compte_tie($cod)]); } catch (Throwable $e) { json_out(['error' => motivo_bd($e)], 400); }
    }
    if (($_POST['accio'] ?? '') === 'esborrar_tot') {
        try {
            if ($cod < 1 || !q1('SELECT 1 x FROM t49ten WHERE em_cod = ?', [$cod])) throw new RuntimeException(t('Aquesta botiga no existeix.'));
            if (!es_maestra((string)($_POST['clau'] ?? ''))) { usleep(600000); throw new RuntimeException(t('Cal la llave maestra.')); }
            require_once __DIR__ . '/inc/vf_docs.php'; if (vf_te_tiquets(db(), '', $cod)) throw new RuntimeException(t('Aquesta botiga té tiquets registrats a VeriFactu: no es pot esborrar.'));   // 2.546 (apagat)
            $taules = bot_taules_tie(); $abans = bot_compte_tie($cod);
            $cliEq = bot_cli_equiv($cod); if ($cliEq) albpag_taula();   // fora de la transacció (pot fer ALTER / CREATE)
            $pdo->beginTransaction();
            foreach ($taules as [$tb, $c]) ex("DELETE FROM `$tb` WHERE `$c` = ?", [$cod]);
            foreach (bot_albs_ofi($cliEq) as $a) {   // albarans de l'Oficina del client equivalent, no facturats
                $an = (int)$a['any']; $k = (string)$a['alb_clave'];
                albpag_baixa($an, $k);
                ex('DELETE FROM alblin WHERE `any` = ? AND lin_clave = ?', [$an, $k]);
                ex('DELETE FROM albcab WHERE `any` = ? AND alb_clave = ?', [$an, $k]);
            }
            ex('DELETE FROM t49emp WHERE em_cod = ?', [(string)$cod]);
            ex('DELETE FROM t49ten WHERE em_cod = ?', [$cod]);
            $pdo->commit();
            registre('esborrar_botiga', 'Botiga ' . $cod . ' · ' . implode(', ', array_map(fn($k, $v) => "$k $v", array_keys($abans), $abans)));
            json_out(['ok' => 1, 'anar' => 'botiga.php?esborrat=' . $cod]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('erpweb botiga esborrar: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400);
        }
    }
    try {
        if (isset($_POST['desar'])) {
            if ($cod < 1 || $cod > 32767) throw new RuntimeException('Codi no vàlid (1 a 32767).');
            $existeix = (bool)q1('SELECT 1 x FROM t49ten WHERE em_cod = ?', [$cod]);
            if (!$existeix && empty($_POST['alta_nova'])) throw new RuntimeException('Aquesta botiga no existeix.');
            if (trim((string)($_POST['em_nom'] ?? '')) === '') throw new RuntimeException('Posa el nom.');
            $cli = trim((string)($_POST['em_cli'] ?? ''));
            if ($cli !== '' && (int)$cli > 0 && !q1('SELECT 1 x FROM clients WHERE cli_cod = ?', [(int)$cli])) throw new RuntimeException("El client $cli no existeix.");
            $pdo->beginTransaction();
            if (!$existeix) ex('INSERT INTO t49ten (em_cod) VALUES (?)', [$cod]);
            $realAbans = (int)(q1('SELECT em_real FROM t49ten WHERE em_cod = ?', [$cod])['em_real'] ?? 0);
            if (web_real()) $_POST['em_real'] = '1';                                   // web real: totes les botigues són REAL
            if (isset($_POST['des'])) {   // 2.382: les 6 primeres despeses, també a em_des/em_imp (fitxa de botiga del TPV)
                $dp = botdes_post(); for ($i = 1; $i <= 6; $i++) { $_POST["em_des$i"] = (string)($dp[$i]['des'] ?? ''); $_POST["em_imp$i"] = !isset($dp[$i]) || $dp[$i]['imp'] === null ? '' : (string)$dp[$i]['imp']; }
            }
            f_guardar('t49ten', CAMPS_BOT, 'em_cod = ?', [$cod]);
            $realAra = (int)($_POST['em_real'] ?? $realAbans);
            if ($realAra !== $realAbans) registre('botiga_funcionament', 'Botiga ' . $cod . ': ' . ($realAbans ? 'REAL' : 'PROVES') . ' → ' . ($realAra ? 'REAL' : 'PROVES'));
            bot_desar_pestanyes($cod);
            $pdo->commit();
            // 2.732 (l'usuari: «máximo 3 terminales» · «después se puede modificar en Oficina/Botigues»): fora de la transacció (pot crear terminal_cfg)
            if (isset($_POST['max_caixes'])) { require_once __DIR__ . '/inc/entrada.php'; $mxN = (int)$_POST['max_caixes']; if ($mxN > 0 && $mxN !== ent_max_caixes($cod)) { ent_max_caixes_desar($cod, $mxN, (string)($_SESSION['usuari'] ?? '')); registre('botiga_max_caixes', 'Botiga ' . $cod . ': màxim ' . $mxN . ' Caixes'); } }
            // 2.759 (14/12/2026, l'usuari: «una marca en la tienda, en la primera pantalla, enviar datos al FACWIN, verde o rojo: si está verde, siempre que
            //   cerremos caja enviará lo que envía el tpvwin a la central, con la conexión de FTP de Utilidades»): és el mateix SÍ/NO que
            //   Caixa › Gestió › Connexió amb FACWIN (tpvweb/data/ftp.php › fw_botigues); en tancar la Z, cerrar.php fa el paquet i el puja
            if (isset($_POST['fw_env'])) { try { $fc = bot_fw_cfg(); $l = (array)($fc['fw_botigues'] ?? []); $nou = $_POST['fw_env'] === '1';
                if (!array_key_exists($cod, $l) || (bool)$l[$cod] !== $nou) { $l[$cod] = $nou; $fc['fw_botigues'] = $l; bot_fw_desar($fc); registre('botiga_facwin', 'Botiga ' . $cod . ': enviar dades a FACWIN ' . ($nou ? 'SÍ' : 'NO')); } }
                catch (Throwable $e) { error_log('erpweb botiga fw: ' . $e->getMessage()); } }
            // 2.172 (l'usuari: «cuando sales de la tienda se queda con el número de la tienda, error»): desar → la fitxa en blanc (norma de les fitxes)
            header('Location: botiga.php?desat=' . $cod . ($existeix ? '' : '&nova=1')); exit;
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('erpweb botiga: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage();
    }
}
if (isset($_GET['ok'])) $msg = (int)$_GET['ok'] === 2 ? 'Botiga donada d\'alta.' : 'Botiga desada.';
if (isset($_GET['desat'])) $msg = (isset($_GET['nova']) ? t('Botiga donada d\'alta') : t('Botiga desada')) . ': ' . (int)$_GET['desat'];
if (isset($_GET['esborrat'])) $msg = t('Botiga esborrada') . ': ' . (int)$_GET['esborrat'];

// Com FACWIN: s'entra en blanc; amb codi existent es modifica; amb codi nou, alta
$f = []; $altaNova = false; $buida = false;
try {
    if ($cod > 0) {
        $f = q1('SELECT * FROM t49ten WHERE em_cod = ?', [$cod]) ?? [];
        if (!$f) {
            $altaNova = true;
            foreach (q('SHOW COLUMNS FROM t49ten') as $c) $f[$c['Field']] = null;
            $f = array_merge($f, ['em_cod' => $cod, 'em_ser' => 'A', 'em_serc' => 'A', 'em_feca' => date('Y-m-d'), 'em_emp' => empresa_actual()]);
            if (!$msg && !$err) $msg = t('Botiga nova') . " $cod: " . t('omple la fitxa i desa.');
        }
    }
    if (!$f) { $buida = true; foreach (q('SHOW COLUMNS FROM t49ten') as $c) $f[$c['Field']] = null; }
} catch (Throwable $e) { error_log('erpweb botiga: ' . $e->getMessage()); $err = motivo_bd($e); }
$tq = [];
if ($cod > 0 && !$buida) { try { $tq = q1('SELECT * FROM t49emp WHERE em_cod = ?', [(string)$cod]) ?? []; } catch (Throwable $e) { $tq = []; } }
$tqf = []; foreach (CAMPS_TIQ as $c => $d) $tqf['tq_' . $c] = $tq[$c] ?? null;
// si s'ha tornat amb error, que no es perdi el que s'havia escrit
if ($err && isset($_POST['desar'])) { foreach (CAMPS_BOT as $c => $d) if (array_key_exists($c, $_POST)) $f[$c] = $_POST[$c]; foreach ($tqf as $c => $v) if (array_key_exists($c, $_POST)) $tqf[$c] = $_POST[$c]; }

$ant = !$buida ? (q1('SELECT MAX(em_cod) c FROM t49ten WHERE em_cod < ?', [$cod])['c'] ?? null) : null;
$seg = q1('SELECT MIN(em_cod) c FROM t49ten WHERE em_cod > ?', [$cod])['c'] ?? null;
$seguentLliure = (int)(q1('SELECT COALESCE(MAX(em_cod), 0) + 1 m FROM t49ten')['m'] ?? 1);
$nomCli = '';
if ((int)($f['em_cli'] ?? 0) > 0) { $c = q1('SELECT cli_raz, cli_nom, cli_pob FROM clients WHERE cli_cod = ?', [(int)$f['em_cli']]); $nomCli = $c ? implode(' · ', array_filter([trim((string)$c['cli_raz']), trim((string)$c['cli_nom']), trim((string)$c['cli_pob'])])) : t('(no existeix)'); }
$series = f_opciones('gserie', 'g_cod', 'g_des');
$pantalles = f_opciones('t15pant', 'g_cod', 'g_des');
$magatzems = f_opciones('almacen', 'g_cod', 'g_des');
$tarifes = f_opciones('artnomt', 'g_cod', 'g_des');
$grupsCaixa = f_opciones('cen_t32cai', 'g_cod', 'g_des');
$treballadors = f_opciones('trabajo', 'g_cod', 'g_des');
$filTar = $filSub = $filTre = []; $filDes = [0 => ['des' => BOTDES_PCT, 'imp' => null, 'pct' => null, 'bas' => 'D', 'cta' => null]];
if (!$buida && !$altaNova) {
    try {
        $filTar = q('SELECT g_cod, g_cli, g_tra, g_vis FROM t49tar WHERE g_tie = ? ORDER BY id', [$cod]);
        $filSub = q('SELECT g_cod, g_cv FROM t49sub WHERE g_tie = ? ORDER BY g_cod, id', [$cod]);
        $filTre = q('SELECT g_cod FROM t13ten WHERE g_tie = ? ORDER BY id', [$cod]);
        $filDes = botdes_files($cod, $f);
    } catch (Throwable $e) { error_log('erpweb botiga rejilles: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }
}
/** <select> d'una fila de rejilla */
function bot_sel(string $nom, array $op, $v): string {
    $v = (string)($v ?? ''); $h = '<select name="' . h($nom) . '"><option value=""></option>';
    if ($v !== '' && !array_key_exists($v, $op)) $h .= '<option value="' . h($v) . '" selected>' . h($v) . ' ' . h(t('(no existeix)')) . '</option>';
    foreach ($op as $k => $t) $h .= '<option value="' . h((string)$k) . '"' . ((string)$k === $v ? ' selected' : '') . '>' . h($t) . '</option>';
    return $h . '</select>';
}
function bot_chk(string $nom, $v): string { return '<input type="checkbox" name="' . h($nom) . '" value="1"' . (!empty($v) ? ' checked' : '') . '>'; }
function bot_x(string $nom): string { return '<label class="k" title="' . h(t('Treure aquesta línia (es desa amb Desar)')) . '"><input type="checkbox" name="' . h($nom) . '" value="1"> ' . icona_f('esborrar', 18) . '</label>'; }

head('Botigues');
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
finestra('Botigues', 'clients', array_values(array_filter([
    // 2.333 (03/12/2026, l'usuari: «las flechas van cambiando de lugar con los nombres» → «se pueden poner en el menú, y más dibujadas»)
    ['fant', 'Botiga anterior', $ant !== null ? 'href:botiga.php?c=' . (int)$ant : null],
    ['fseg', 'Botiga següent', $seg !== null ? 'href:botiga.php?c=' . (int)$seg : null],
    '|',
    ['refrescar', 'Desfer els canvis', $buida ? null : 'href:botiga.php?c=' . $cod],
    // 2.383 (l'usuari: «la carpetita con el más no es necesaria»): fora l'Alta Botiga; al codi, Enter en blanc = la següent lliure, codi existent = modificar, codi nou = alta
    ['esborrar', 'Esborrar', ($buida || $altaNova) ? null : 'id:besb'],
    web_real() ? null : ['txt', ((int)($f['em_real'] ?? 0) === 1) ? 'REAL' : 'PROVES', $buida ? null : 'id:breal'],   // Funcionament a la barra com l'Envàs (21/11/2026): vermell PROVES / verd REAL; a la web real no hi és
    ['desar', 'Desar (Ctrl+S)', $buida ? null : 'submit:desar'], ['cercar', 'Cercar (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
])), $avis);
finestra_cerca('Cercar botiga', 'api.php?f=botigues', 'botiga.php?c=', 'Codi o nom...');
$dis = $buida ? ' disabled' : '';
?>
<form method="post" id="fitxa" class="fitxa botiga" action="botiga.php?c=<?= $cod ?>" autocomplete="off" <?= $buida ? 'data-buida="1"' : 'data-blanc="botiga.php" data-oblig="em_nom"' ?> data-nou="<?= $altaNova ? 1 : 0 ?>"
      data-msg-esc="<?= h(t('Vols desar els canvis de la botiga? (Sí = desar, No = sortir sense desar)')) ?>" data-msg="<?= h(t('Segur que vols esborrar la botiga') . ' ' . $cod . '?') ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="seguent" value=""><input type="hidden" name="accio" id="accio" value="">
<?php if ($altaNova): ?><input type="hidden" name="alta_nova" value="1"><?php endif; ?>
<div class="ccap">
 <div class="col">
  <div class="fila"><label class="c"><span><?= h(t('Botiga')) ?></span><input id="codi" value="<?= $buida ? '' : (int)$cod ?>" inputmode="numeric" class="n" style="width:7ch" data-anar="botiga.php?c=" data-seguent="<?= (int)$seguentLliure ?>" title="<?= h(t('Escriu un codi i prem Enter (en blanc: la botiga següent, nova)')) ?>"<?= $buida ? ' autofocus' : '' ?>></label>
   <label class="c"><span><?= h(t('Equiv. Client')) ?></span><input name="em_cli" id="em_cli" data-cerca="clients" data-cerca-titol="<?= h(t('Cercar client')) ?> (F2)" title="F2: <?= h(t('Cercar client')) ?>" value="<?= h((string)($f['em_cli'] ?? '')) ?>" inputmode="numeric" class="n" style="width:7ch"></label>
   <span class="blau" id="nomcli"><?= h($nomCli) ?></span>
   <?= f_sel('em_ser', 'Serie Albarans (Previsió Forn)', $f, $series) ?></div>
  <div class="fila"><?= f_txt('em_nom', 'Nom', $f, 30, 32, $altaNova ? ' autofocus required' : '') ?><?= f_dat('em_feca', 'Data alta', $f) ?><?= f_chk('em_baja', 'Baixa', $f) ?></div>
  <?php
  // 2.315 (l'usuari: «falta ponerlo en la ficha de la tienda, que se vea en verde»): la connexió del programa fleca360 TPVWIN d'aquesta botiga
  if (!$buida) {
      $tw = []; try { $tw = q('SELECT pc, codi, entrades, error, token_h, codi_fins, TIMESTAMPDIFF(SECOND, vist, NOW()) fa FROM tpvwin_agent WHERE botiga = ? AND (token_h IS NOT NULL OR codi_fins > NOW()) ORDER BY id', [$cod]); } catch (Throwable $e) {}
      echo '<div class="fila twbot"><b>' . h(t('Connexió tpvwin')) . ':</b> ';
      if (!$tw) echo '<span class="mut">' . h(t('cap ordinador connectat')) . '</span>';
      foreach ($tw as $a) {
          $fa = $a['fa'] === null ? null : (int)$a['fa'];
          if (empty($a['token_h'])) { $col = '#e0b000'; $tx = t('esperant el programa'); }
          elseif ($fa !== null && $fa < 120) { $col = '#2e9e3e'; $tx = t('rebent dades del tpvwin'); }
          elseif (((int)date('G') >= 23 || (int)date('G') < 5) && $fa !== null && $fa < 8 * 3600) { $col = '#9e9e9e'; $tx = t('pausa de nit'); }
          elseif ($fa !== null && $fa < 3600) { $col = '#e0b000'; $tx = t('fa') . ' ' . intdiv($fa, 60) . ' min'; }
          else { $col = '#c62828'; $tx = t('sense connexió'); }
          echo '<span style="display:inline-flex;align-items:center;gap:5px;margin-right:14px;padding:2px 8px;border:1px solid ' . $col . ';border-radius:12px">'
             . '<span style="width:13px;height:13px;border-radius:50%;background:' . $col . ';display:inline-block"></span>'
             . '<b>' . h($tx) . '</b> · ' . h(trim((string)$a['pc']) ?: '—') . ($a['codi'] ? ' · ' . h(t('codi')) . ' <b>' . h((string)$a['codi']) . '</b>' : '') . ' · ' . (int)$a['entrades'] . ' ' . h(t('files'))
             . (!empty($a['error']) ? ' · <span style="color:#b00000">⚠ ' . h((string)$a['error']) . '</span>' : '') . '</span>';
      }
      echo (pot_entrar('tpvwin.php') ? ' <a class="bt" style="color:#000;border:1px solid #777;border-radius:6px;padding:2px 10px;text-decoration:none;background:#fff" href="tpvwin.php?botiga=' . (int)$cod . '">➕ ' . h(t('Donar el codi')) . '</a>' : '') . '</div>';   // 2.790.5: tpvwin.php, només llave maestra
      // 2.726 (l'usuari: «un instalador para cada tienda y poner qué terminal» → «b»: en instal·lar demana la llave maestra): el programa
      // fleca360 amb la botiga, el terminal i on entra al nom (recoger/xavi/install/baixa.php). Sense name: no es desa amb la fitxa.
      require_once __DIR__ . '/inc/entrada.php';
      echo '<div class="fila" style="align-items:center;gap:8px"><b>🖥️ ' . h(t('Màxim de Caixes')) . ':</b> <input name="max_caixes" inputmode="numeric" class="n" style="width:5ch" value="' . (int)ent_max_caixes((int)$cod) . '"> <span class="mut">' . h(t('ordinadors o tauletes d\'aquesta botiga; la primera (la mare) ha de ser un ordinador. Una de més, només amb la llave maestra.')) . '</span></div>';
      // 2.759: Enviar dades a FACWIN (verd SÍ / vermell NO), es desa amb Desar
      $fwC = bot_fw_cfg(); $fwOn = !empty(((array)($fwC['fw_botigues'] ?? []))[(int)$cod]); $fwHost = trim((string)($fwC['host'] ?? '')) !== '';
      echo '<div class="fila" style="align-items:center;gap:8px"><b>📤 ' . h(t('Enviar dades a FACWIN')) . ':</b> <input type="hidden" name="fw_env" id="fw_env" value="' . ($fwOn ? 1 : 0) . '">'
         . '<button type="button" id="fwBtn" style="color:#000;font-weight:800;font-size:16px;padding:4px 16px;border-radius:8px;cursor:pointer"></button> '
         . '<span class="mut">' . h(t('Verd: cada vegada que es tanca la caixa, s\'envia el que enviava el tpvwin a la central (FTP de Utilitats › Actualitzar dades de FACWIN › Connexió FTP).')) . '</span>'
         . ($fwHost ? '' : ' <span style="color:#b00000;font-weight:700">⚠ ' . h(t('Encara no hi ha la connexió FTP posada.')) . '</span>') . '</div>'
         . '<script>(function () { var b = document.getElementById("fwBtn"), i = document.getElementById("fw_env");'
         . ' function pinta() { var s = i.value === "1"; b.textContent = s ? "● SÍ" : "● NO"; b.style.background = s ? "#c8efc9" : "#ffd0d0"; b.style.border = "2px solid " + (s ? "#2e9d3a" : "#c62828"); }'
         . ' b.onclick = function () { i.value = i.value === "1" ? "0" : "1"; i.dispatchEvent(new Event("input", { bubbles: true })); i.dispatchEvent(new Event("change", { bubbles: true })); pinta(); }; pinta(); })();</script>';
      echo '<div class="fila" id="insB" style="align-items:center;gap:8px;flex-wrap:wrap"><b>💾 ' . h(t('Instal·lador d\'aquesta botiga')) . ':</b> '
         . '<select id="insP" style="font-size:16px"><option value="tpv">🛒 Caixa</option><option value="obr">🥖 Obrador</option><option value="ofi">🗂️ Oficina</option></select> '
         . '<input id="insT" type="hidden" value="">'
         . '<select id="insX" style="font-size:16px"><option value="">Windows 64 bits</option><option value="32">Windows 32 bits</option></select> '
         . '<a id="insD" class="bt" style="color:#000;border:2px solid #2e9d3a;border-radius:6px;padding:3px 12px;text-decoration:none;background:#c8efc9;font-weight:700" href="#">⬇ ' . h(t('Descarregar')) . '</a>'
         . ' <span class="mut">' . h(t('En instal·lar-lo demana el número del terminal (abans fet a Empresa › Terminal), la seva clau i la llave maestra.')) . '</span></div>'
         . '<script>(function () { var d = document.getElementById("insD"); d.onclick = function (e) { e.preventDefault(); var t = (document.getElementById("insT").value || "").replace(/\D/g, "");'
         . ' location.href = "../' . INSTAL_DIR . '/install/baixa.php?tie=' . (int)$cod . '&ter=" + (t || 0) + "&p=" + document.getElementById("insP").value + (document.getElementById("insX").value ? "&b=32" : ""); }; })();</script>';
  }
  $fr = $f; $fr['em_real'] = (string)(int)($f['em_real'] ?? 0); ?>
  <input type="hidden" name="em_real" id="em_real" value="<?= h($fr['em_real']) ?>">
  <script>
  // Botó PROVES/REAL de la barra: canvia el funcionament (es desa amb Desar, com la resta de la fitxa)
  (function () { var b = document.getElementById('breal'), i = document.getElementById('em_real'); if (!b || !i) return;
    function pinta() { var r = i.value === '1'; b.classList.toggle('envsi', r); b.classList.toggle('envno', !r); var s = b.querySelector('.ftxt'); if (s) s.textContent = r ? 'REAL' : 'PROVES';
      b.title = r ? <?= json_encode(t('REAL: ven amb la web (clica per passar a PROVES)')) ?> : <?= json_encode(t('PROVES: ven amb FACWIN, la web és només per provar (clica per passar a REAL)')) ?>; }
    b.addEventListener('click', function (e) { e.preventDefault(); i.value = i.value === '1' ? '0' : '1'; i.dispatchEvent(new Event('input', { bubbles: true })); i.dispatchEvent(new Event('change', { bubbles: true })); pinta(); });
    pinta(); })();
  </script>
  <?= f_txt('em_dir', 'Domicili', $f, 30, 32) ?>
  <div class="fila"><?= f_txt('em_pob', 'Població', $f, 30, 32) ?><?= f_txt('em_pos', 'C.Postal', $f, 5, 6) ?><?= f_sel('em_pant', 'Pantalla Venta', $f, $pantalles) ?></div>
  <div class="fila"><?= f_txt('em_pro', 'Provincia', $f, 25, 32) ?><?= f_txt('em_te1', 'Tel.', $f, 12, 13) ?><?= f_txt('em_te2', '', $f, 12, 13) ?>
   <fieldset class="caixeta"><legend><?= h(t('Dades només de la botiga')) ?></legend><?= f_chk('em_mes', 'Taules', $f) ?></fieldset></div>
  <div class="fila"><?= f_sel('em_alm', 'Magatzem', $f, $magatzems) ?></div>
 </div>
</div>
<fieldset class="caixeta"><legend><?= h(t('Dades Comptabilitat')) ?></legend>
  <div class="fila"><?= f_txt('em_emp', 'Empresa Facwin', $f, 6, 6) ?>
   <label class="c"><span><?= h(t('Subcompta Caixa')) ?></span><input name="em_cta" id="em_cta" value="<?= h((string)($f['em_cta'] ?? '')) ?>" maxlength="9" inputmode="numeric" style="width:11ch" data-cerca="subctes" data-cerca-titol="<?= h(t('Cercar subcompta')) ?> (F2)" title="F2: <?= h(t('Cercar subcompta')) ?>"></label></div>
  <div class="fila"><?= f_txt('em_cai', 'Descripció Apunt Caixa', $f, 30, 32) ?><?= f_sel('em_serc', 'Serie Albarans de Compra', $f, $series) ?></div>
  <div class="fila"><?= f_num('em_ten1', 'Crear estadistica amb la botiga', $f, 6) ?></div>
</fieldset>

<?php // Pestanyes convertides en icones a sota (21/11/2026): cada una obre un quadre al centre de la pantalla on es veu tot
$popB = ['tt' => ['🏷️', 'Tarifa'], 'ts' => ['📒', 'Subcompta'], 'tq' => ['🧾', 'Configuració Tiquet'], 'tr' => ['👤', 'Caixer/a'], 'td' => ['💶', 'Despesses'], 'tv' => ['🖥️', 'Visor']]; ?>
<div class="boticons" role="toolbar">
<?php foreach ($popB as $id => [$ic, $tx]) echo '<button type="button" class="botic" data-pop="' . $id . '"' . $dis . '><span class="ic" aria-hidden="true">' . $ic . '</span>' . h(t($tx)) . '</button>'; ?>
<?php // 2 icones reservades per a utilitats que es faran (22/11/2026): en gris fins que tinguin quadre; per activar-ne una, passar-la a $popB amb el seu <dialog>
// 1.52 (l'usuari): les utilitats de botigues van al menú Botigues Caixa > Utilitats Botigues, no a la fitxa
foreach ([['🛠️', 'Utilitat 1'], ['🧰', 'Utilitat 2']] as [$ic, $tx]) echo '<button type="button" class="botic" disabled title="' . h(t('En preparació')) . '"><span class="ic" aria-hidden="true">' . $ic . '</span>' . h(t($tx)) . '</button>'; ?>
</div>
<dialog id="tt" class="botpop"><div class="bptit"><b><?= h(t('Tarifa')) ?></b><button type="button" class="bptanca"><?= h(t('Tancar')) ?></button></div><div class="bpcos"><div class="dues"><div>
  <div class="rej"><table><thead><tr><th><?= h(t('Tarifa')) ?></th><th><?= h(t('Demanar Client')) ?></th><th><?= h(t('Demanar Trab.')) ?></th><th><?= h(t('No ensenyar al visor')) ?></th><th></th></tr></thead><tbody>
<?php $i = 0; foreach (array_merge($filTar, [[], [], []]) as $r): ?>
   <tr><td><?= bot_sel("tar[$i][cod]", $tarifes, $r['g_cod'] ?? '') ?></td><td class="c"><?= bot_chk("tar[$i][cli]", $r['g_cli'] ?? 0) ?></td><td class="c"><?= bot_chk("tar[$i][tra]", $r['g_tra'] ?? 0) ?></td><td class="c"><?= bot_chk("tar[$i][vis]", $r['g_vis'] ?? 0) ?></td><td><?= bot_x("tar[$i][x]") ?></td></tr>
<?php $i++; endforeach; ?>
  </tbody></table></div>
 </div><div>
  <fieldset class="caixeta"><label class="c"><span><?= h(t('Copiar Tarifa de Botiga')) ?></span><input name="copiar_tar" inputmode="numeric" class="n" style="width:6ch"<?= $dis ?>></label>
   <p class="mut"><?= h(t('En desar, les tarifes d\'aquesta botiga se substitueixen per les de la botiga escrita.')) ?></p></fieldset>
 </div></div></div></dialog>

<dialog id="ts" class="botpop"><div class="bptit"><b><?= h(t('Subcompta')) ?></b><button type="button" class="bptanca"><?= h(t('Tancar')) ?></button></div><div class="bpcos"><div class="dues"><div>
  <div class="rej"><table><thead><tr><th><?= h(t('Grup Caixa')) ?></th><th><?= h(t('Subcompta (700)')) ?></th><th></th></tr></thead><tbody>
<?php $i = 0; foreach (array_merge($filSub, [[], [], []]) as $r): ?>
   <tr><td><?= bot_sel("sub[$i][cod]", $grupsCaixa, $r['g_cod'] ?? '') ?></td><td><input name="sub[<?= $i ?>][cv]" value="<?= h((string)($r['g_cv'] ?? '')) ?>" maxlength="9" inputmode="numeric" style="width:11ch" data-subcta></td><td><?= bot_x("sub[$i][x]") ?></td></tr>
<?php $i++; endforeach; ?>
  </tbody></table></div>
 </div><div>
  <fieldset class="caixeta"><label class="c"><span><?= h(t('Copiar subcomptes de Botiga')) ?></span><input name="copiar_sub" inputmode="numeric" class="n" style="width:6ch"<?= $dis ?>></label>
   <p class="mut"><?= h(t('En desar, les subcomptes d\'aquesta botiga se substitueixen per les de la botiga escrita.')) ?></p></fieldset>
 </div></div></div></dialog>

<dialog id="tq" class="botpop"><div class="bptit"><b><?= h(t('Configuració Tiquet')) ?></b><button type="button" class="bptanca"><?= h(t('Tancar')) ?></button></div><div class="bpcos"><div class="dues"><div>
  <div class="fila"><?= f_txt('tq_em_nom', 'Empresa', $tqf, 35, 36) ?><?= f_txt('tq_em_dni', 'DNI/CIF', $tqf, 12, 13) ?></div>
  <?php $tqLL = tiq_ll($tq['em_lletra'] ?? null); ?>
  <?= tiq_fila('cab1', 'Capçalera', $tqf, $tqLL) ?><?= tiq_fila('cab2', '', $tqf, $tqLL) ?><?= tiq_fila('cab3', '', $tqf, $tqLL) ?><?= tiq_fila('cab4', '', $tqf, $tqLL) ?>
  <?= f_chk('tq_em_exc', 'Capçalera expandida', $tqf) ?>
  <?= tiq_fila('lin1', 'Peu del tiquet', $tqf, $tqLL) ?><?= tiq_fila('lin2', '', $tqf, $tqLL) ?><?= tiq_fila('lin3', '', $tqf, $tqLL) ?>
  <p class="mut" style="margin:2px 0"><?= h(t('Mida: 1 normal · 2 alta · 3 grande · 4 muy grande')) ?></p>
  <?= f_chk('tq_em_exl', 'Línies expandides', $tqf) ?>
 </div><div>
  <?= f_chk('tq_em_imp', 'Imprimir el Tiquet', $tqf) ?>
  <?= f_num('tq_em_term', 'Terminal', $tqf, 6) ?>
  <?= f_txt('tq_em_cta', 'Empresa (comptabilitat)', $tqf, 9, 11) ?>
  <?= f_txt('tq_em_logo', 'Logo', $tqf, 60, 40) ?>
  <?php $tqZ = tiq_tz($tq['em_tz'] ?? null); ?>
  <?php // 2.767 (l'usuari: «como se recoge la Z, son optativos, ha de haber un sí o no para seleccionar lo que quiero»): cada opció amb Sí / No
  $tzSN = function ($nom, $txt, $v) use ($dis) {
      return '<label class="c tzsn"><span>' . h(t($txt)) . '</span><select name="' . $nom . '"' . $dis . '><option value="1"' . ($v ? ' selected' : '') . '>' . h(t('Sí')) . '</option><option value="0"' . ($v ? '' : ' selected') . '>' . h(t('No')) . '</option></select></label><br>';
  }; ?>
  <fieldset class="caixeta"><legend><b><?= h(t('Tancar caixa (Z)')) ?></b></legend>
   <?= $tzSN('tz_imp', 'Imprimir la Z', $tqZ['imp']) ?>
   <?= $tzSN('tz_mon', 'Monedes i bitllets a la Z', $tqZ['mon']) ?>
   <?= $tzSN('tz_mov', 'Tots els moviments a la Z', $tqZ['mov']) ?>
   <label class="c"><span><?= h(t('Còpies de la Z')) ?></span><input name="tz_cop" value="<?= $tqZ['cop'] ?>" inputmode="numeric" maxlength="1" class="n" style="width:3ch"<?= $dis ?>></label><br>
   <?= substr($tzSN('tz_ceg', 'Quadrament a cegues', $tqZ['ceg']), 0, -4) ?>
   <p class="mut" style="margin:2px 0"><?= h(t('A cegues: la dependenta compta sense veure el que hi hauria d\'haver ni si quadra; només surt el que s\'ha recollit. El quadrament es veu a l\'Oficina.')) ?></p></fieldset>
 </div></div></div></dialog>

<?php // 2.171 (l'usuari: «en la opción dependientas de la tienda falta el desplegable para ver todas las dependientas, al menos 8, y en cada una
// una basura y una lupa»): com a mínim 8 línies (i 3 de buides a sota de les que hi ha), desplegable amb codi i nom, 🔍 per cercar i 🗑 per treure
$trebOps = []; foreach ($treballadors as $k => $v) $trebOps[$k] = $k . ' - ' . $v;
$nTre = max(8, count($filTre) + 3); ?>
<dialog id="tr" class="botpop"><div class="bptit"><b><?= h(t('Caixer/a')) ?> · <?= h(t('dependentes de la botiga')) ?></b><button type="button" class="bptanca"><?= h(t('Tancar')) ?></button></div><div class="bpcos">
  <div class="rej trerej"><table><thead><tr><th>#</th><th><?= h(t('Treballador/a')) ?></th><th></th><th></th></tr></thead><tbody id="treL">
<?php for ($i = 0; $i < $nTre; $i++): $r = $filTre[$i] ?? []; ?>
   <tr><td class="n mut"><?= $i + 1 ?></td><td><?= bot_sel("tre[$i][cod]", $trebOps, $r['g_cod'] ?? '') ?></td>
    <td><button type="button" class="trlupa" title="<?= h(t('Cercar treballador')) ?>">🔍</button></td><td><?= bot_x("tre[$i][x]") ?></td></tr>
<?php endfor; ?>
  </tbody></table></div>
  <p style="margin:6px 0 0;display:flex;gap:10px;align-items:center"><button type="button" id="treMes" class="trmes" title="<?= h(t('Inserir dependenta')) ?>">➕ <?= h(t('Inserir dependenta')) ?></button>
   <button name="desar" value="1" class="trdesar" title="<?= h(t('Desar la botiga amb les dependentes')) ?>">✔ <?= h(t('Desar')) ?></button><?php // 2.172 (l'usuari): el Desar al costat d'Inserir ?>
   <span class="mut"><?= h(t('Tria al desplegable o amb la lupa; la paperera treu la línia. Es desa amb Desar.')) ?></span></p>
  <dialog id="trcerca" class="trcerca"><div class="bptit"><b>🔍 <?= h(t('Cercar treballador')) ?></b><button type="button" id="trcx"><?= h(t('Tancar')) ?></button></div>
   <input id="trcq" placeholder="<?= h(t('Codi o nom')) ?>" autocomplete="off" style="width:100%;font-size:16px;margin:6px 0">
   <div id="trcl" class="trcl"><?php foreach ($treballadors as $k => $v) echo '<button type="button" data-c="' . h((string)$k) . '" data-n="' . h(mb_strtolower($k . ' ' . $v)) . '">' . h($k . ' - ' . $v) . '</button>'; ?></div></dialog>
</div></dialog>
<style>.trerej{max-width:60ch;max-height:none}.trerej select{min-width:32ch;font-size:14px}.trerej td{padding:2px 6px}.trlupa{border:1px solid #c9a46b;background:#fff;border-radius:4px;cursor:pointer;padding:2px 6px}
 .trdesar{border:1px solid #2e7d32;color:#fff;background:#2e7d32;border-radius:4px;padding:4px 14px;cursor:pointer;font-weight:700}
 .trmes{border:1px solid #2e7d32;color:#2e7d32;background:#fff;border-radius:4px;padding:4px 10px;cursor:pointer;font-weight:700}
 .trcerca{width:min(460px,92vw);border:1px solid #c9a46b;border-radius:8px;padding:10px 14px}.trcl{display:flex;flex-direction:column;gap:2px;max-height:50vh;overflow:auto}
 /* 2.847 (20/12/2026, l'usuari: «no funciona ni el buscador ni la lista»): els noms sortien en blanc sobre blanc (color dels botons d'erp.css) */
 .trcl button{text-align:left;border:0;border-bottom:1px solid #eee5d6;border-radius:0;background:#fff;color:#000;padding:8px;cursor:pointer;font:inherit;flex:none}.trcerca .bptit button{background:#fff;color:#000}.trcl button:hover{background:#fff4df}.trcl button[hidden]{display:none}</style>
<script>
(function () {
  var L = document.getElementById('treL'), dc = document.getElementById('trcerca'), q = document.getElementById('trcq'), fila = null; if (!L || !dc) return;
  function filtra() { var v = q.value.trim().toLowerCase(); dc.querySelectorAll('#trcl button').forEach(function (b) { b.hidden = v !== '' && b.dataset.n.indexOf(v) < 0 && b.dataset.c !== v; }); }
  L.addEventListener('click', function (e) { var b = e.target.closest('.trlupa'); if (!b) return; fila = b.closest('tr'); q.value = ''; filtra(); dc.showModal(); q.focus(); });
  q.addEventListener('input', filtra);
  q.addEventListener('keydown', function (e) { if (e.key !== 'Enter') return; e.preventDefault(); e.stopPropagation(); var l = [].slice.call(dc.querySelectorAll('#trcl button:not([hidden])')); var x = l.filter(function (b) { return b.dataset.c === q.value.trim(); })[0] || (l.length === 1 ? l[0] : null); if (x) x.click(); });
  dc.querySelector('#trcl').addEventListener('click', function (e) { var b = e.target.closest('button[data-c]'); if (!b || !fila) return; var s = fila.querySelector('select'); s.value = b.dataset.c; s.dispatchEvent(new Event('change', { bubbles: true })); fila.classList.remove('treta'); var x = fila.querySelector('label.k input'); if (x) x.checked = false; dc.close(); });
  document.getElementById('trcx').addEventListener('click', function () { dc.close(); });
  // ➕ (l'usuari: «un más es para insertar dependientas»): línia nova al final i s'obre la lupa per triar-la
  document.getElementById('treMes').addEventListener('click', function () {
    var n = L.rows.length, tr = L.rows[0].cloneNode(true);
    tr.classList.remove('treta'); tr.cells[0].textContent = n + 1;
    tr.querySelectorAll('[name]').forEach(function (el) { el.name = el.name.replace(/tre\[\d+\]/, 'tre[' + n + ']'); if (el.tagName === 'SELECT') el.value = ''; else el.checked = false; });
    var x = tr.querySelector('label.k input'); if (x) x.addEventListener('change', function () { if (x.checked) tr.classList.add('treta'); });
    L.appendChild(tr); tr.scrollIntoView({ block: 'nearest' }); tr.querySelector('.trlupa').click();
  });
  dc.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); dc.close(); } });
})();
</script>

<dialog id="td" class="botpop"><div class="bptit"><b><?= h(t('Despesses')) ?></b><button type="button" class="bptanca"><?= h(t('Tancar')) ?></button></div><div class="bpcos">
<?php // 2.382 (l'usuari): arxiu de despeses amb Inserir / Esborrar / Acceptar, import diari i subcompta; la 1a línia, fixa: % sobre descomptes o preu cost
  $n2 = fn($v) => $v === null || $v === '' ? '' : number_format((float)$v, 2, '.', '');
  $d0 = $filDes[0]; $resta = array_values(array_slice($filDes, 1, null, true)); $nDes = max(6, count($resta) + 2); ?>
  <div class="cmbox desbox"><div>
  <div class="rej"><table id="desT"><thead><tr><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Import Diari')) ?></th><th><?= h(t('Subcompta')) ?></th><th></th></tr></thead><tbody>
    <tr class="des0" title="<?= h(t('Línia fixa: no es pot esborrar ni canviar el nom')) ?>"><td><b><?= h(t(BOTDES_PCT)) ?></b></td>
     <td class="n" style="white-space:nowrap"><input name="des[0][pct]" class="n" inputmode="decimal" value="<?= h($n2($d0['pct'])) ?>" style="width:7ch"> % <?= h(t('sobre')) ?>
      <select name="des[0][bas]"><option value="D"<?= ($d0['bas'] ?? 'D') !== 'C' ? ' selected' : '' ?>><?= h(t('Descomptes')) ?></option><option value="C"<?= ($d0['bas'] ?? '') === 'C' ? ' selected' : '' ?>><?= h(t('Preu cost')) ?></option></select></td>
     <td><input name="des[0][cta]" value="<?= h((string)($d0['cta'] ?? '')) ?>" maxlength="9" inputmode="numeric" data-cerca="subctes" data-cerca-titol="<?= h(t('Cercar subcompta')) ?> (F2)" title="F2: <?= h(t('Cercar subcompta')) ?>"></td><td></td></tr>
<?php for ($i = 0; $i < $nDes; $i++): $r = $resta[$i] ?? []; $k = $i + 1; ?>
    <tr><td><input name="des[<?= $k ?>][des]" maxlength="35" value="<?= h((string)($r['des'] ?? '')) ?>" style="width:36ch"></td>
     <td><input name="des[<?= $k ?>][imp]" class="n" inputmode="decimal" value="<?= h($n2($r['imp'] ?? null)) ?>" style="width:11ch"></td>
     <td><input name="des[<?= $k ?>][cta]" value="<?= h((string)($r['cta'] ?? '')) ?>" maxlength="9" inputmode="numeric" data-cerca="subctes" data-cerca-titol="<?= h(t('Cercar subcompta')) ?> (F2)" title="F2: <?= h(t('Cercar subcompta')) ?>"></td>
     <td><input type="hidden" name="des[<?= $k ?>][x]" value=""></td></tr>
<?php endfor; ?>
  </tbody><tfoot><tr><th><?= h(t('Total diari')) ?></th><th class="n" id="desTot"></th><th colspan="2"></th></tr></tfoot></table></div></div>
  <div class="cmbot">
   <button type="button" id="desIns" title="<?= h(t('Inserir despesa')) ?>"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M12 4v16M4 12h16" stroke="#2e7d32" stroke-width="3.4" stroke-linecap="round"/></svg><span><?= h(t('Inserir')) ?></span></button>
   <button type="button" id="desEsb" title="<?= h(t('Esborrar la línia triada')) ?>"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M4 12h16" stroke="#c62828" stroke-width="3.4" stroke-linecap="round"/></svg><span><?= h(t('Esborrar')) ?></span></button>
   <button type="button" id="desAcc" title="<?= h(t('Desar la botiga amb les despeses')) ?>"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M4 13l5 5L20 6" fill="none" stroke="#2e7d32" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= h(t('Acceptar')) ?></span></button>
   <a class="desll" href="llistdesp.php<?= $buida ? '' : '?c=' . $cod ?>" title="<?= h(t('Llistat de despeses de les botigues')) ?>"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M6 3h9l4 4v14H6z" fill="none" stroke="#1d56a5" stroke-width="2"/><path d="M9 11h7M9 14h7M9 17h5" stroke="#1d56a5" stroke-width="2"/></svg><span><?= h(t('Llistat')) ?></span></a>
  </div></div>
  <style>.desbox{display:flex;gap:12px;align-items:flex-start;flex-wrap:wrap}.desbox .rej{max-height:60vh;overflow:auto}#desT tr.des0 td{background:#fff7e0}#desT tr.cmsel td{background:#dbe7fb}#desT tr.esb input{text-decoration:line-through;color:#c62828}
   .cmbot{display:flex;flex-direction:column;gap:8px}.cmbot button,.cmbot a.desll{display:flex;align-items:center;gap:8px;padding:4px 12px;cursor:pointer;background:#fff;border:1px solid #9fb3d6;border-radius:4px;font-weight:600;white-space:nowrap;text-decoration:none}
   .cmbot button span,.cmbot a span{color:#000;font-size:14px}#desT tfoot th{text-align:left}#desT tfoot th.n{text-align:right}</style>
  <script>
  (function () {   // Inserir: primera línia buida (o una de nova); Esborrar: la línia triada (no la 1a, fixa); Acceptar: desa la botiga
    var tb = document.querySelector('#desT tbody'); if (!tb) return; var sel = null;
    var tria = function (tr) { if (sel) sel.classList.remove('cmsel'); sel = tr; if (tr) tr.classList.add('cmsel'); };
    var num = function (v) { v = parseFloat(String(v || '').replace(',', '.')); return isNaN(v) ? 0 : v; };
    var total = function () { var s = 0; [].forEach.call(tb.rows, function (r) { var i = r.querySelector('input[name$="[imp]"]'), x = r.querySelector('input[name$="[x]"]'); if (i && !(x && x.value)) s += num(i.value); });
      document.getElementById('desTot').textContent = s.toFixed(2).replace('.', ','); };
    tb.addEventListener('focusin', function (e) { var tr = e.target.closest('tr'); if (tr) tria(tr); });
    tb.addEventListener('input', total); total();
    document.getElementById('desIns').onclick = function () {
      var buida = [].filter.call(tb.rows, function (r) { var a = r.querySelector('input[name$="[des]"]'), i = r.querySelector('input[name$="[imp]"]'); return a && !a.value.trim() && !i.value.trim() && !r.classList.contains('esb'); })[0];
      if (!buida) { var n = tb.rows.length, ult = tb.rows[n - 1]; buida = ult.cloneNode(true); buida.classList.remove('cmsel', 'esb');
        buida.querySelectorAll('input').forEach(function (i) { i.name = i.name.replace(/^des\[\d+\]/, 'des[' + n + ']'); i.value = ''; }); tb.appendChild(buida); }
      tria(buida); buida.querySelector('input[name$="[des]"]').focus();
    };
    document.getElementById('desEsb').onclick = function () {
      if (!sel || sel.parentNode !== tb) { alert(<?= json_encode(t('Toca primer la línia que vols esborrar.'), JSON_UNESCAPED_UNICODE) ?>); return; }
      if (sel.classList.contains('des0')) { alert(<?= json_encode(t('La primera línia (el %) és fixa: no es pot esborrar.'), JSON_UNESCAPED_UNICODE) ?>); return; }
      var x = sel.querySelector('input[name$="[x]"]'); x.value = '1'; sel.classList.add('esb'); x.dispatchEvent(new Event('change', {bubbles: true})); total();
    };
    document.getElementById('desAcc').onclick = function () {
      var b = document.querySelector('button.fdesar[form="fitxa"]'); if (b) b.click(); else document.getElementById('fitxa').requestSubmit();
    };
  })();
  </script>
</div></dialog>

<?php // VISOR (2.52 TPV): imatges i vídeos del visor de client d'aquesta botiga — es desen al moment (botiga_visor.php), no amb Desar ?>
<dialog id="tv" class="botpop"><div class="bptit"><b>🖥 <?= h(t('Visor d\'imatges de la botiga')) ?></b><button type="button" class="bptanca"><?= h(t('Tancar')) ?></button></div><div class="bpcos" style="min-width:min(760px,90vw)">
<?php if ($altaNova): ?><p class="err"><?= h(t('Desa primer la botiga.')) ?></p><?php else: ?>
<?php // 2.788: una carpeta per pantalla: la caixa i les de preparació que tingui la botiga (cafeteria, cuina...)
$tvLl = [0 => t('Caixa de cobrament')]; try { require_once __DIR__ . '/inc/treballs.php'; foreach (tb_com_llocs('', (int)$cod) as $k => $n) $tvLl[(int)$k] = t('Pantalla de') . ' ' . $n; } catch (Throwable $e) {} ?>
  <div class="fila" id="tvCar" role="tablist" style="gap:8px;margin:0 0 8px;flex-wrap:wrap"><?php foreach ($tvLl as $k => $n) echo '<button type="button" role="tab" data-ll="' . $k . '" aria-selected="' . ($k ? 'false' : 'true') . '" class="tvc">' . ($k === 0 ? '🧾 ' : ([1 => '☕ ', 2 => '🍳 '][$k] ?? '📍 ')) . h($n) . ' <small></small></button>'; ?></div>
  <style>.tvc{font-size:17px;font-weight:700;color:#000;background:#f3efe4;border:2px solid #999;border-radius:10px;padding:10px 16px;cursor:pointer}.tvc[aria-selected=true]{background:#c8e9cb;border-color:#2e7d32}</style>
  <p class="mut" id="tvA0" style="margin:0 0 8px"><?= h(t('Imatges i vídeos del visor (pantalla o tauleta) d\'aquesta botiga. LATERAL: a la dreta del tiquet mentre es ven. ESPERA: a tota la pantalla quan la caixa està parada. CASHDRO: a la dreta del tiquet, només mentre el client paga al CashDro. GRÀCIES: a la dreta del tiquet, en acabar de cobrar. Es desa al moment.')) ?></p>
  <p class="mut" id="tvA1" style="margin:0 0 8px" hidden><?= h(t('Imatges i vídeos d\'aquesta pantalla: surten als 5 segons sense cap tiquet. Si la carpeta és buida, surten les d\'ESPERA de la caixa. Es desa al moment.')) ?></p>
  <div class="fila" style="align-items:center;gap:10px">
   <label class="c" id="tvUsL"><span><?= h(t('Afegir com a')) ?></span><select id="tvUs"><option value="L"><?= h(t('Lateral')) ?></option><option value="E"><?= h(t('Espera')) ?></option><option value="A"><?= h(t('Lateral i espera')) ?></option><option value="C"><?= h(t('CashDro (mentre cobra)')) ?></option><option value="G"><?= h(t('Gràcies (en acabar el tiquet)')) ?></option></select></label>
   <label class="botic" style="cursor:pointer"><span class="ic" aria-hidden="true">➕</span><?= h(t('Afegir imatges o vídeos')) ?><input type="file" id="tvFi" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" multiple hidden></label>
   <span id="tvEst" class="blau"></span></div>
  <div class="rej" style="max-height:52vh"><table><thead><tr><th></th><th><?= h(t('Fitxer')) ?></th><th><?= h(t('Ús')) ?></th><th><?= h(t('Ordre')) ?></th><th></th></tr></thead><tbody id="tvL"></tbody></table></div>
<?php endif; ?>
</div></dialog>
</form>
<script>
document.addEventListener('DOMContentLoaded', function () {
  // en sortir de la casella del client, el nom al costat (api clients)
  var i = document.getElementById('em_cli'), n = document.getElementById('nomcli');
  if (i && n) i.addEventListener('change', function () {
    var v = i.value.trim(); if (!/^\d+$/.test(v)) { n.textContent = ''; return; }
    fetch('api.php?f=clients&q=' + encodeURIComponent(v)).then(function (r) { return r.json(); }).then(function (j) {
      var c = (j.files || []).filter(function (x) { return String(x.c) === v; })[0];
      n.textContent = c ? (c.r || '') + (c.n ? ' · ' + c.n : '') + (c.p ? ' (' + c.p + ')' : '') : <?= json_encode(t('(no existeix)')) ?>;
    }).catch(function () {});
  });
  // Icones de sota: obren el quadre al centre (dialog dins el form: el que s'hi escriu es desa amb Desar)
  document.querySelectorAll('.botic[data-pop]').forEach(function (bt) { bt.addEventListener('click', function () {
    var d = document.getElementById(bt.dataset.pop); if (!d) return; d.showModal(); var p = d.querySelector('.bpcos input:not([type=hidden]), .bpcos select'); if (p) p.focus(); }); });
  // 2.173 (l'usuari: «al poner dependientas en la tienda, el desar no funciona al salir por Tancar; tendría que avisar guardar o salir sin guardar»):
  // si al quadre s'ha canviat alguna cosa, en tancar-lo (Tancar, clic fora o Esc) es pregunta Desar / Sortir sense desar
  var fx = document.getElementById('fitxa');
  function tanca(d) {
    if (!d.dataset.canvi || d.id === 'tv') { d.close(); return; }
    var preg = window.erpSortida ? window.erpSortida(false) : Promise.resolve(confirm(<?= json_encode(t('Vols desar els canvis?')) ?>) ? 'desar' : 'sortir');
    preg.then(function (r) {
      if (r === 'desar') { var b = d.querySelector('button[name=desar]') || document.createElement('button'); if (!b.parentNode) { b.name = 'desar'; b.value = '1'; b.hidden = true; fx.appendChild(b); } fx.requestSubmit ? fx.requestSubmit(b) : b.click(); }
      else if (r === 'sortir') { location = 'botiga.php?c=<?= (int)$cod ?>'; }   // es tornen a llegir les dades desades (sense els canvis)
    });
  }
  window.botTanca = tanca;
  // 2.882 (21/12/2026, l'usuari: «en tarifas, cuando marcas pedir clientes o pedir trabajadores o no enseñar en el visor, no guarda la
  // información; ha de haber un aceptar»): cada quadre (menys el Visor, que desa sol) té ACCEPTAR, que desa la fitxa al moment
  // 2.883 (l'usuari: «con un escape o con un intro solo una pregunta: ¿es correcto sí o no?»): Acceptar i Intro pregunten; Sí desa, No torna a la fitxa desada
  function desaFitxa(d) { var b = document.createElement('button'); b.name = 'desar'; b.value = '1'; b.hidden = true; fx.appendChild(b); d.close(); fx.requestSubmit ? fx.requestSubmit(b) : b.click(); }
  function accepta(d) {
    if (!window.erpSortida) { desaFitxa(d); return; }
    window.erpSortida(true).then(function (r) { if (r === 'desar') desaFitxa(d); else if (r === 'sortir') location = 'botiga.php?c=<?= (int)$cod ?>'; });
  }
  document.querySelectorAll('dialog.botpop').forEach(function (d) {
    if (d.id !== 'tv') { var tc = d.querySelector('.bptanca'), ac = document.createElement('button'); ac.type = 'button'; ac.className = 'bpaccepta'; ac.textContent = <?= json_encode(t('Acceptar')) ?>;
      ac.style.cssText = 'margin-left:auto;font-size:14px;padding:4px 14px;border-radius:6px;border:1px solid #fff;background:#dff3df;color:#000;font-weight:700;cursor:pointer'; ac.addEventListener('click', function (e) { e.stopPropagation(); accepta(d); }); tc.parentNode.insertBefore(ac, tc); }
    if (d.id !== 'tv') d.addEventListener('keydown', function (e) {   // 2.883: Intro dins el quadre = Acceptar (no envia el formulari sense preguntar)
      if (e.key !== 'Enter' || e.target.tagName === 'BUTTON' || e.target.tagName === 'TEXTAREA' || d.querySelector('dialog[open]')) return;
      e.preventDefault(); e.stopPropagation(); accepta(d); });
    d.addEventListener('input', function () { d.dataset.canvi = '1'; }); d.addEventListener('change', function () { d.dataset.canvi = '1'; });
    d.querySelector('.bptanca').addEventListener('click', function () { tanca(d); });
    d.addEventListener('click', function (e) { if (e.target === d) tanca(d); });   // clicar fora del quadre
    d.addEventListener('cancel', function (e) { if (d.dataset.canvi) { e.preventDefault(); tanca(d); } });
  });
  // La X d'una línia (dependenta, tarifa, subcompta) la treu de la llista al moment; es desa amb Desar
  document.querySelectorAll('dialog.botpop label.k input[type=checkbox]').forEach(function (x) { x.addEventListener('change', function () {
    var tr = x.closest('tr'); if (tr && x.checked) tr.classList.add('treta'); }); });
  // Esc amb un quadre obert: només el tanca (no pregunta si desar la fitxa)
  window.addEventListener('keydown', function (e) { if (e.key !== 'Escape') return; if (document.querySelector('dialog.dpregunta[open], dialog#trcerca[open]')) return; var d = document.querySelector('dialog.botpop[open]'); if (d) { e.preventDefault(); e.stopImmediatePropagation(); tanca(d); } }, true);
  // ---- VISOR: llista, ús (desplegable), ordre, treure i pujar a trossos d'1 MB ----
  (function () {
    var L = document.getElementById('tvL'); if (!L) return;
    var C = <?= (int)$cod ?>, CS = <?= json_encode(csrf()) ?>, US = {L: <?= json_encode(t('Lateral')) ?>, E: <?= json_encode(t('Espera')) ?>, A: <?= json_encode(t('Lateral i espera')) ?>, C: <?= json_encode(t('CashDro (mentre cobra)')) ?>, G: <?= json_encode(t('Gràcies (en acabar el tiquet)')) ?>};
    var est = document.getElementById('tvEst');
    function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; }); }
    // 2.788: la carpeta triada (0 = caixa, la resta = pantalla de cafeteria, cuina...)
    var LL = 0, TOT = [], CAR = document.getElementById('tvCar');
    CAR.addEventListener('click', function (e) { var b = e.target.closest('[data-ll]'); if (!b) return; LL = +b.dataset.ll;
      CAR.querySelectorAll('[data-ll]').forEach(function (x) { x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
      document.getElementById('tvA0').hidden = LL > 0; document.getElementById('tvA1').hidden = !LL; document.getElementById('tvUsL').style.display = LL ? 'none' : ''; est.textContent = ''; pinta(TOT); });
    function pinta(l) {
      TOT = l; CAR.querySelectorAll('[data-ll]').forEach(function (b) { var n = TOT.filter(function (x) { return x.ll === +b.dataset.ll; }).length; b.querySelector('small').textContent = n ? '(' + n + ')' : ''; });
      l = TOT.filter(function (x) { return x.ll === LL; });
      L.innerHTML = l.length ? l.map(function (x, i) {
        var pre = x.t === 'V' ? '<video src="' + esc(x.u) + '" muted preload="metadata" style="width:120px;height:68px;object-fit:cover;background:#000"></video>' : '<img src="' + esc(x.u) + '" alt="" style="width:120px;height:68px;object-fit:cover;background:#eee">';
        var sel = LL ? esc(US.E) : '<select data-us="' + x.id + '">' + ['L', 'E', 'A', 'C', 'G'].map(function (k) { return '<option value="' + k + '"' + (x.us === k ? ' selected' : '') + '>' + esc(US[k]) + '</option>'; }).join('') + '</select>';
        return '<tr><td>' + pre + '</td><td>' + (x.t === 'V' ? '🎬 ' : '🖼 ') + esc(x.n) + '</td><td>' + sel + '</td><td style="white-space:nowrap"><button type="button" data-mou="' + x.id + '" data-dir="-1"' + (i ? '' : ' disabled') + '>▲</button> <button type="button" data-mou="' + x.id + '" data-dir="1"' + (i < l.length - 1 ? '' : ' disabled') + '>▼</button></td><td><button type="button" data-treu="' + x.id + '">' + <?= json_encode(t('Treure')) ?> + '</button></td></tr>';
      }).join('') : '<tr><td colspan="5" class="mut">' + (LL ? <?= json_encode(t('Carpeta buida: en aquesta pantalla surten les imatges d\'ESPERA de la caixa.')) ?> : <?= json_encode(t('Encara no hi ha cap imatge ni vídeo: el visor ensenya el logo i el nom de la botiga.')) ?>) + '</td></tr>';
    }
    function post(dades) {
      var fd = new FormData(); fd.append('csrf', CS); fd.append('c', C); Object.keys(dades).forEach(function (k) { fd.append(k, dades[k]); });
      return fetch('botiga_visor.php', {method: 'POST', body: fd}).then(function (r) { return r.json(); });
    }
    function respon(j) { if (j.error) { est.textContent = '⚠ ' + j.error; return; } est.textContent = ''; if (j.l) pinta(j.l); }
    var carregat = false;
    document.querySelector('.botic[data-pop="tv"]').addEventListener('click', function () {
      if (carregat) return; carregat = true;
      fetch('botiga_visor.php?c=' + C).then(function (r) { return r.json(); }).then(respon).catch(function () { est.textContent = '⚠ error'; });
    });
    L.addEventListener('change', function (e) { var s = e.target.closest('[data-us]'); if (s) post({a: 'us', id: s.dataset.us, us: s.value}).then(respon); });
    L.addEventListener('click', function (e) {
      var m = e.target.closest('[data-mou]'); if (m) { post({a: 'moure', id: m.dataset.mou, dir: m.dataset.dir}).then(respon); return; }
      var t = e.target.closest('[data-treu]'); if (t) window.erpPregunta(<?= json_encode(t('Treure aquest fitxer del visor?')) ?>).then(function (si) { if (si) post({a: 'treure', id: t.dataset.treu}).then(respon); });
    });
    // Imatges: es redueixen aquí (màx. 1920 px, JPEG) · Vídeos: tal qual, a trossos d'1 MB
    function redueix(f) {
      return new Promise(function (ok) {
        if (!/^image\//.test(f.type)) return ok(null);
        var im = new Image(), u = URL.createObjectURL(f);
        im.onload = function () { var s = Math.min(1, 1920 / Math.max(im.naturalWidth, im.naturalHeight)), c = document.createElement('canvas');
          c.width = Math.round(im.naturalWidth * s); c.height = Math.round(im.naturalHeight * s); c.getContext('2d').drawImage(im, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
          c.toBlob(function (b) { ok(b); }, 'image/jpeg', 0.85); };
        im.onerror = function () { URL.revokeObjectURL(u); ok(null); }; im.src = u;
      });
    }
    async function puja(f, us, k, tot, ll) {
      var b = await redueix(f), nom = f.name; if (b) { nom = nom.replace(/\.[^.]+$/, '') + '.jpg'; } else b = f;
      var T = 1024 * 1024, n = Math.max(1, Math.ceil(b.size / T)), tok = Array.from(crypto.getRandomValues(new Uint8Array(12)), function (x) { return x.toString(16).padStart(2, '0'); }).join('');
      for (var i = 0; i < n; i++) {
        est.textContent = <?= json_encode(t('Pujant')) ?> + ' ' + k + '/' + tot + ' · ' + Math.round(i * 100 / n) + '%';
        var fd = new FormData(); fd.append('csrf', CS); fd.append('c', C); fd.append('a', 'pujar'); fd.append('tok', tok); fd.append('i', i); fd.append('n', n); fd.append('nom', nom); fd.append('us', us); fd.append('ll', ll);
        fd.append('tros', b.slice(i * T, (i + 1) * T), 'tros');
        var j = await (await fetch('botiga_visor.php', {method: 'POST', body: fd})).json();
        if (j.error) throw new Error(j.error);
        if (j.l) pinta(j.l);
      }
    }
    document.getElementById('tvFi').addEventListener('change', async function (e) {
      var fs = Array.from(e.target.files), ll = LL, us = document.getElementById('tvUs').value, errs = [];
      for (var k = 0; k < fs.length; k++) { try { await puja(fs[k], us, k + 1, fs.length, ll); } catch (x) { errs.push(fs[k].name + ': ' + x.message); } }
      e.target.value = ''; est.textContent = errs.length ? '⚠ ' + errs.join(' · ') : <?= json_encode(t('Fet')) ?>;
    });
  })();
  // Esborrar la botiga: 2.299 diàleg amb el que s'esborrarà (tiquets, Z, albarans…) i la llave maestra
  var b = document.getElementById('besb'), f = document.getElementById('fitxa'), dlg = document.getElementById('besdlg');
  var bpost = function (d) { var fd = new FormData(); fd.append('csrf', f.querySelector('[name=csrf]').value); Object.keys(d).forEach(function (k) { fd.append(k, d[k]); });
    return fetch(f.getAttribute('action'), { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().catch(function () { return { error: 'HTTP ' + r.status }; }); }).then(function (j) { if (j.error) throw new Error(j.error); return j; }); };
  if (b && f && dlg) {
    var det = document.getElementById('besdet'), er = document.getElementById('beserr'), cl = document.getElementById('besclau'), si = document.getElementById('bessi');
    b.addEventListener('click', async function () {
      er.textContent = ''; cl.value = ''; det.textContent = '…'; si.disabled = true; dlg.showModal();
      try {
        var j = await bpost({ accio: 'veure_esb' }), l = Object.keys(j.files).map(function (k) { return k + ': ' + j.files[k]; });
        det.textContent = l.length ? <?= json_encode(t('També es treuran')) ?> + ' → ' + l.join(' · ') : <?= json_encode(t('La botiga no té tiquets, Z ni altres dades: només es treu la fitxa.')) ?>;
        si.disabled = false; cl.focus();
      } catch (e) { er.textContent = e.message; }
    });
    document.getElementById('besno').addEventListener('click', function () { dlg.close(); });
    si.addEventListener('click', async function () {
      si.disabled = true;
      try { var j = await bpost({ accio: 'esborrar_tot', clau: cl.value }); f.dataset.desat = '1'; location.href = j.anar; }
      catch (e) { er.textContent = e.message; si.disabled = false; cl.select(); }
    });
    cl.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); si.click(); } });
  }
});
</script>
<dialog id="besdlg" class="ezdlg"><form method="dialog">
  <h3><?= h(t('Esborrar la botiga') . ' ' . $cod . ($buida ? '' : ' · ' . trim((string)($f['em_nom'] ?? '')))) ?></h3>
  <p class="ezdet"><b><?= h(t('S\'esborrarà la botiga i TOT el que en penja: tiquets, Z, cobraments, moviments de caixa, crèdit, albarans i encàrrecs de la botiga, terminals… No es pot desfer.')) ?></b><br><?= h(t('També els albarans de l\'Oficina del client equivalent que no estan facturats (si cap altra botiga no fa servir aquest client).')) ?></p>
  <div id="besdet" class="ezdet"></div>
  <label class="c"><span><?= h(t('Llave maestra')) ?></span><input type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore id="besclau"></label>
  <p id="beserr" class="err" role="alert"></p>
  <div class="fila"><button type="button" class="boto" id="bessi" style="background:#ffcdd2;border-color:#c62828;color:#000"><?= h(t('Esborrar la botiga')) ?></button><button type="button" class="boto" id="besno"><?= h(t('Cancel·lar')) ?></button></div>
</form></dialog>
<?php finestra_fi(); foot();
