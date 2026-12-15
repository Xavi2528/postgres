<?php
// 2.608 (08/12/2026, l'usuari): TREBALLS A FER, la pantalla de l'aparell (tauleta a la paret, PDA o mòbil). Lògica a inc/treballs.php.
// Què rep i de quin lloc es decideix en obrir el terminal (Empresa › Terminal › «PDA, mòbil o tauleta»):
//   · Comandes de la Caixa: els tiquets aparcats que s'envien a preparar (taula 5, cafè amb llet, sacarina), per ordre d'arribada. Es toquen i prou, sense clau.
//   · Treballs que apunta l'Oficina i tasques d'APPCC: es firmen amb la clau del treballador.
// Mode PARET: es veu tot el del lloc sense entrar-hi ningú; cada treball el firma qui el fa. Mode PERSONA: el treballador hi entra amb el seu codi i la seva
// clau i veu el seu i el del lloc; ja no se li torna a demanar. També s'obre des de l'Obrador (botó Treballs a fer) i des de l'Oficina, com a la paret.
// Navegadors antics (PDA): JavaScript sense fletxes ni <dialog>.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/entrada.php';
require __DIR__ . '/inc/appcc.php';
require __DIR__ . '/inc/treballs.php';
const TF_INACTIU = 4 * 3600;

$jsonP = isset($_GET['f']) || ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['a'] ?? '') !== 'entrar';
$pas = seg_pas(); $ter = null; $dins = false;
if ($pas && $pas['tip'] === 'fei') {   // l'aparell és un terminal de treballs
    ent_fei_cols(); $ter = q1('SELECT * FROM terminal WHERE em_ter = ? AND em_disp = ?', [$pas['ter'], disp_token()]);
    if ($ter && ent_tipus($ter) !== 'fei') $ter = null;
}
// 2.769: el monitor de cuina obert d'un dia per l'altre (el pas acaba a mitjanit) continua sol, sense tornar a l'entrada
if (!$ter && empty($_SESSION['ok']) && ($tMon = ent_monitor_aparell())) { ent_marcar($tMon); $ter = $tMon; }
if (!$ter) {
    if (empty($_SESSION['ok'])) { if ($jsonP) json_out(['error' => t('Torna a entrar: el terminal s\'ha tancat.'), 'fora' => 1], 401); header('Location: entrada.php'); exit; }
    require_login($jsonP); $dins = true;
}
$LLOCS = appcc_botigues();
$LLOC = $dins ? (isset($_GET['tie']) ? (int)$_GET['tie'] : appcc_tie_terminal()) : (int)($ter['em_flloc'] ?? 0);   // 0 = tots
$QUE = $dins ? 'CTA' : ((string)($ter['em_fque'] ?? '') ?: 'CTA');
$POS = $dins ? [] : tb_pos($ter['em_fpos'] ?? '');   // 2.609: de quins llocs de preparació rep comandes (buit = tots)
$PERS = !$dins && ($ter['em_fmode'] ?? '') === 'M';
$MON = !$dins && ent_es_monitor($ter); $TIT = $MON ? '🍳 ' . t('Monitor') : '📋 ' . t('Treballs a fer');   // 2.612: monitor de cuina o cafeteria
$ON = $LLOC ? ($LLOCS[$LLOC] ?? (string)$LLOC) : t('Tots els llocs');
$ONT = trim((string)preg_replace('/^🏭 /u', '', $ON)) . ' · Terminal ' . ($dins ? (int)($_SESSION['term'] ?? 0) : (int)$ter['em_ter']);
if ($POS && strpos($QUE, 'C') !== false) { try { tb_taules(); if ($np = array_intersect_key(tb_prep(), array_flip($POS))) $ON = implode(', ', $np) . ' · ' . $ON; } catch (Throwable $e) {} }

// ---- Mode persona: qui és ----
$err = ''; $JO = null;
if ($PERS) {
    if (isset($_GET['sortir'])) { unset($_SESSION['tf']); header('Location: treballs_fer.php'); exit; }
    if (!empty($_SESSION['tf'])) {
        if (time() - (int)$_SESSION['tf']['t'] > TF_INACTIU || (int)$_SESSION['tf']['ter'] !== (int)$ter['em_ter']) unset($_SESSION['tf']);
        else { if (!isset($_GET['f'])) $_SESSION['tf']['t'] = time(); $JO = $_SESSION['tf']; }   // la llista que es refresca sola no compta com a fer alguna cosa
    }
}
/** El treballador $c amb la seva clau (o la llave maestra). Qualsevol que no estigui de baixa: aquí no s'obre cap altre programa. */
function tf_treb(int $c, string $clau): array {
    $r = $c ? q1('SELECT g_cod, g_des, g_cla, g_baja FROM trabajo WHERE g_cod = ?', [$c]) : null;
    if (!$r || !treb_actiu($r)) throw new RuntimeException(t('Tria qui ets.'));
    if (freno_bloqueado('tf') && !es_maestra($clau)) throw new RuntimeException(t('Massa intents. Espera 15 minuts.'));
    if (!seg_clau_treb($c, (string)$r['g_cla'], $clau) && !es_maestra($clau)) { freno_fallo('tf'); usleep(600000); throw new RuntimeException(t('Clau incorrecta.')); }
    freno_ok('tf'); return $r;
}
if ($PERS && !$JO && ($_POST['a'] ?? '') === 'entrar') {
    csrf_check();
    try {
        $r = tf_treb((int)($_POST['treb'] ?? 0), trim((string)($_POST['clau'] ?? '')));
        session_regenerate_id(true); $_SESSION['tf'] = ['treb' => (int)$r['g_cod'], 'nom' => trim((string)$r['g_des']), 't' => time(), 'ter' => (int)$ter['em_ter']];
        registre('treballs_entrar', 'terminal ' . (int)$ter['em_ter'], trim((string)$r['g_des'])); header('Location: treballs_fer.php'); exit;
    } catch (Throwable $e) { $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if ($PERS && !$JO && $jsonP) json_out(['error' => t('Torna a entrar.'), 'fora' => 1], 401);

/** Filtre dels treballs de l'Oficina que es veuen en aquest aparell. */
$filtre = function () use ($LLOC, $PERS, $JO): array {
    if ($PERS) return $LLOC ? ['t.treb = ? OR (t.treb IS NULL AND t.lloc = ?)', [$JO['treb'], $LLOC]] : ['t.treb = ? OR t.treb IS NULL', [$JO['treb']]];
    return $LLOC ? ['t.lloc = ?', [$LLOC]] : ['', []];
};
/** Els llocs amb APPCC d'aquest aparell. */
$llocsApc = function () use ($LLOC): array {
    appcc_taules(); if ($LLOC) return [$LLOC];
    return array_map('intval', array_column(q('SELECT DISTINCT g_tie FROM t61apc WHERE g_tie IS NOT NULL'), 'g_tie'));
};

// ---- Tiquets anteriors (JSON) ----
if (($_GET['f'] ?? '') === 'ant') {
    session_write_close();
    try { json_out(['ok' => 1, 'com' => strpos($QUE, 'C') !== false && $LLOC >= 0 ? array_map(fn($c) => $c + ['lloc' => $LLOC ? '' : (string)($LLOCS[$c['tie']] ?? '')], tb_com_anteriors($LLOC, $POS)) : []]); }
    catch (Throwable $e) { error_log('erpweb treballs_fer: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
// 2.786 (15/12/2026, l'usuari: «cuando lleve cinco segundos sin que haya un ticket, me has de poner la pantalla de espera, la propaganda»):
// les imatges i vídeos d'ESPERA de la botiga (Botigues › Visor, les mateixes del visor de client). Monitor de tots els llocs: la primera botiga que en té.
if (($_GET['f'] ?? '') === 'esp') {
    session_write_close(); $l = [];
    if ($MON) try {
        // 2.788: les de la carpeta d'aquesta pantalla (cafeteria, cuina...); si és buida, les d'ESPERA de la caixa
        $per = []; foreach (q('SELECT m.*, c.dir FROM visor_media m JOIN visor_cfg c ON c.g_tie = m.g_tie' . ($LLOC ? ' WHERE m.g_tie = ?' : '') . ' ORDER BY m.g_tie, m.ordre, m.id', $LLOC ? [$LLOC] : []) as $x) {
            $vl = (int)($x['lloc'] ?? 0); $k = $vl ? (!$POS || in_array($vl, $POS, true) ? 'p' : '') : (in_array($x['us'], ['E', 'A'], true) ? 'e' : '');
            if ($k !== '' && preg_match('/^[a-f0-9]{20}$/', (string)$x['dir'])) $per[(int)$x['g_tie']][$k][] = ['u' => '../tpvweb/media/visor/' . $x['dir'] . '/' . rawurlencode((string)$x['nom']), 't' => $x['tipus'] === 'V' ? 'V' : 'I'];
        }
        foreach ($per as $x) { $l = $x['p'] ?? $x['e']; break; }
    } catch (Throwable $e) { $l = []; }   // encara no hi ha les taules: cap botiga n'ha posat
    json_out(['ok' => 1, 'l' => $l]);
}
/** 2.788 (l'usuari: «cuando solo haya una dependienta, la pantalla de cafetería solo estará en espera»): avui n'hi ha UNA de sola fitxada a la caixa de la botiga
 *  (Presència; els externs no compten). Cap fitxada = no se sap: com sempre. Només les pantalles de cafeteria (1), no una que sigui només de cuina. */
$sola = function () use ($MON, $LLOC, $POS): bool {
    if (!$MON || !$LLOC || ($POS && !in_array(1, $POS, true))) return false;
    try { $n = 0; foreach (q('SELECT g_cod, g_fec FROM t13tra WHERE tienda = ? AND g_act = 1 AND g_baja IS NULL AND COALESCE(g_tra, 0) <> 4', [$LLOC]) as $x) if (substr((string)$x['g_fec'], 0, 10) === date('Y-m-d')) $n++; return $n === 1; }
    catch (Throwable $e) { error_log('erpweb treballs_fer sola: ' . $e->getMessage()); return false; }
};
// ---- La llista (JSON, cada pocs segons) ----
if (($_GET['f'] ?? '') === 'll') {
    // 2.622: la tauleta oberta tot el dia es quedava amb la pantalla d'abans. La d'abans de la 2.622 no envia v: «fora» la fa tornar a carregar
    if (!$dins && !isset($_GET['v'])) json_out(['fora' => 1]);
    $csrf = csrf(); session_write_close();
    try {
        $o = ['ok' => 1, 'v' => strtok(ERP_VERSION, ' '), 'h' => date('H:i'), 'csrf' => $csrf, 'com' => [], 'tre' => [], 'apc' => []];
        $nl = fn($l) => $LLOC || !$l ? '' : ($LLOCS[(int)$l] ?? (string)$l);
        if ($sola()) {   // una de sola: els tiquets no surten; els de fa més de 10 minuts queden fets (són a Tiquets anteriors), perquè no surtin tots de cop quan fitxi la segona
            $o['sol'] = 1;
            if (!empty($_GET['g'])) ex("UPDATE treball_com SET estat = 'F', fi = ?, qui = ? WHERE tie = ? AND estat IN ('P', 'E') AND creat < ?" . ($POS ? ' AND (pos IS NULL OR pos IN (' . implode(',', $POS) . '))' : ''), [date('Y-m-d H:i:s'), 'Una sola persona', $LLOC, date('Y-m-d H:i:s', time() - 600)]);
        } elseif (strpos($QUE, 'C') !== false && $LLOC >= 0) $o['com'] = array_map(fn($c) => $c + ['lloc' => $nl($c['tie'])], tb_com_llista($LLOC, $POS));
        if (strpos($QUE, 'T') !== false) { [$w, $p] = $filtre();
            foreach (tb_ara($w, $p) as $t) $o['tre'][] = ['id' => (int)$t['id'], 'dia' => $t['dia'], 'n' => $t['nom'], 'ins' => (string)$t['descr'], 'urg' => (int)$t['urg'], 'h' => (string)$t['hora'], 'e' => $t['e'], 'tard' => $t['tard'] ? 1 : 0,
                'dt' => $t['dia'] !== date('Y-m-d') ? date('d/m', strtotime($t['dia'])) : '', 'per' => trim((string)$t['treb_nom']), 'lloc' => $nl($t['lloc']),
                'qui' => (string)($t['e'] === 'E' ? $t['fet']['ini_nom'] : ($t['fet']['fi_nom'] ?? '')), 'qh' => substr((string)($t['e'] === 'E' ? $t['fet']['ini'] : ($t['fet']['fi'] ?? '')), 11, 5), 'com' => (string)($t['fet']['com'] ?? '')]; }
        if (strpos($QUE, 'A') !== false) {
            $ins = []; $tem = [];
            foreach ($llocsApc() as $tie) {
                // com a molt un cop per minut i un sol aparell alhora: dues pantalles no han de crear la mateixa tasca dues vegades
                if (!empty($_GET['g']) && (int)(q1("SELECT GET_LOCK(CONCAT(DATABASE(), '.appcc'), 0) g")['g'] ?? 0) === 1) { try { appcc_generar($tie); } finally { q1("SELECT RELEASE_LOCK(CONCAT(DATABASE(), '.appcc')) g"); } }
                if (!$ins) foreach (q('SELECT g_cod, g_ins FROM t61apc1') as $x) $ins[(int)$x['g_cod']] = trim((string)$x['g_ins']);
                $tem = []; foreach (q("SELECT g_cod FROM t61apc WHERE g_tie = ? AND g_tem = 'S'", [$tie]) as $x) $tem[(int)$x['g_cod']] = 1;
                foreach (appcc_per_fer($tie, 'tot') as $x) if ((int)$x['g_est'] !== 4) $o['apc'][] = ['doc' => (int)$x['g_doc'], 'tie' => $tie, 'n' => (string)$x['g_des'], 'ins' => $ins[(int)$x['g_cod']] ?? '', 'tem' => $tem[(int)$x['g_cod']] ?? 0, 'urg' => (int)$x['g_est'] === 1 ? 1 : 0, 'e' => '', 'lloc' => $nl($tie)];
                foreach (q("SELECT * FROM t61apc3 WHERE tienda = ? AND g_fec = ? AND g_sn IN ('S', 'N')", [$tie, date('Y-m-d')]) as $x) $o['apc'][] = ['doc' => (int)$x['g_doc'], 'tie' => $tie, 'n' => (string)$x['g_des'], 'ins' => '', 'tem' => 0, 'urg' => 0, 'e' => $x['g_sn'] === 'S' ? 'F' : 'N', 'qui' => (string)$x['g_nomj'], 'qh' => substr((string)$x['g_hor'], 0, 5), 'lloc' => $nl($tie)];
            }
        }
        json_out($o);
    } catch (Throwable $e) { error_log('erpweb treballs_fer: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
// ---- Accions (JSON) ----
if ($jsonP) {
    csrf_check();
    try {
        $a = (string)($_POST['a'] ?? '');
        // 2.769: SORTIR del monitor de cuina = llau mestra; l'aparell deixa d'entrar sol (la propera vegada, terminal i contrasenya)
        if ($a === 'sortir_mon' && $MON) {
            $cl = trim((string)($_POST['clau'] ?? ''));
            if (freno_bloqueado('tf')) throw new RuntimeException(t('Massa intents. Espera 15 minuts.'));
            if ($cl === '' || !es_maestra($cl)) { freno_fallo('tf'); usleep(600000); throw new RuntimeException(t('Llau mestra incorrecta.')); }
            freno_ok('tf');
            foreach (['f360_term', 'f360_ent'] as $ck) setcookie($ck, '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS'])]);
            registre('sortir_monitor', 'terminal ' . (int)$ter['em_ter'] . ' · llau mestra');
            json_out(['ok' => 1, 'desti' => '../adeu.php']);
        }
        if ($a === 'com') {   // comanda de la Caixa: línies cap a un altre estat (P per fer, E en marxa, F fet)
            if (strpos($QUE, 'C') === false || $LLOC < 0) throw new RuntimeException('Aquest aparell no rep les comandes de la Caixa.');
            $ids = array_slice(array_filter(array_map('intval', explode(',', (string)($_POST['ids'] ?? '')))), 0, 100); $e = (string)($_POST['e'] ?? '');
            if (!$ids || !in_array($e, ['P', 'E', 'F'], true)) throw new RuntimeException('Dades incorrectes.');
            $ara = date('Y-m-d H:i:s'); $qui = mb_substr($JO['nom'] ?? ($dins ? (string)($_SESSION['usuari'] ?? '') : 'Terminal ' . (int)$ter['em_ter']), 0, 40);
            ex('UPDATE treball_com SET estat = ?, ini = ' . ($e === 'P' ? 'NULL' : 'COALESCE(ini, ?)') . ', fi = ?, qui = ? WHERE id IN (' . implode(',', $ids) . ") AND estat <> 'A'" . ($LLOC ? ' AND tie = ' . $LLOC : '') . ($POS ? ' AND (pos IS NULL OR pos IN (' . implode(',', $POS) . '))' : ''),
               array_merge([$e], $e === 'P' ? [] : [$ara], [$e === 'F' ? $ara : null, $qui]));
            json_out(['ok' => 1]);
        }
        $tr = $JO ? ['g_cod' => $JO['treb'], 'g_des' => $JO['nom']] : tf_treb((int)($_POST['treb'] ?? 0), trim((string)($_POST['clau'] ?? '')));
        $e = (string)($_POST['e'] ?? ''); $com = trim((string)($_POST['com'] ?? '')); if (!in_array($e, ['E', 'F', 'N'], true)) throw new RuntimeException('Dades incorrectes.');
        if ($a === 'tre' && strpos($QUE, 'T') !== false) {
            $id = (int)($_POST['id'] ?? 0); [$w, $p] = $filtre();
            $r = q1('SELECT t.nom FROM treball t WHERE t.id = ?' . ($w !== '' ? " AND ($w)" : ''), array_merge([$id], $p)); if (!$r) throw new RuntimeException('Aquest treball ja no està per fer.');
            tb_fer($id, (string)($_POST['dia'] ?? ''), $e, (int)$tr['g_cod'], trim((string)$tr['g_des']), $com, $ONT);
            registre('treball', ['E' => 'començat', 'F' => 'fet', 'N' => 'no s\'ha pogut fer'][$e] . ': ' . $r['nom'], trim((string)$tr['g_des']));
            json_out(['ok' => 1]);
        }
        if ($a === 'apc' && strpos($QUE, 'A') !== false && in_array($tie = (int)($_POST['tie'] ?? 0), $llocsApc(), true) && $e !== 'E') { appcc_fer($tie, (int)($_POST['doc'] ?? 0), $e === 'N' ? 'N' : 'S', (string)($_POST['tem'] ?? ''), $com, $tr); json_out(['ok' => 1]); }
        throw new RuntimeException('Aquest treball ja no està per fer.');
    } catch (Throwable $e) { if (!$e instanceof RuntimeException || $e instanceof PDOException) error_log('erpweb treballs_fer: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
$trebs = []; if (!$JO) { try { $trebs = q('SELECT g_cod, g_des FROM trabajo WHERE g_baja IS NULL OR g_baja > CURDATE() ORDER BY g_des'); } catch (Throwable $e) { $err = motivo_bd($e); } }
$entra = $PERS && !$JO; $jo = $dins ? (int)($_SESSION['treb'] ?? 0) : 0;
$TX = []; foreach (['taula' => 'Taula nº', 'curs' => 'T en curs', 'capant' => 'Avui encara no hi ha cap tiquet acabat.', 'torna' => 'Tornar a fer', 'min' => 'min', 'totfet' => 'Tot fet', 'anul' => 'ANUL·LAT', 'tard' => 'TARD', 'urg' => 'URGENT', 'marxa' => 'En marxa', 'fets' => 'Fets', 'no' => 'No s\'ha pogut fer', 'per' => 'Per a',
    'cap' => 'No hi ha res per fer.', 'sol' => 'Només hi ha una persona treballant: els tiquets no surten aquí.', 'comandes' => 'Comandes', 'treballs' => 'Treballs', 'xarxa' => 'SENSE CONNEXIÓ: la llista no està al dia', 'com' => 'Escriu al comentari per què no s\'ha pogut fer.', 'err' => 'Sense connexió: no s\'ha desat. Torna-ho a provar.'] as $k => $v) $TX[$k] = t($v);
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h($MON ? t('Monitor') : t('Treballs a fer')) ?> · fleca360</title><link rel="icon" href="../tpvweb/assets/fleca360.ico?v=2">
<style>
*{box-sizing:border-box}body{margin:0;font:18px/1.3 system-ui,Arial,sans-serif;background:#f3efe8;color:#000}button,input,select{font:inherit;color:#000}[hidden]{display:none!important}
.cap{position:sticky;top:0;z-index:5;background:#e8d6b8;border-bottom:2px solid #8a5a1f;padding:8px 12px;display:flex;align-items:center;flex-wrap:wrap}
.cap b{font-size:21px;margin-right:12px}.cap .on{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.cap .hora{font-weight:800;font-size:22px;margin:0 12px}
.cap a,.cap button{color:#000;font-weight:700;background:#fff6e6;border:2px solid #8a5a1f;border-radius:8px;padding:6px 12px;text-decoration:none;margin-left:6px;cursor:pointer}
#xarxa{background:#ffcdd2;border-bottom:2px solid #c62828;padding:8px 12px;font-weight:800;text-align:center}
main{padding:6px}h2{margin:10px 6px 2px;font-size:19px}.files{display:flex;flex-wrap:wrap;align-items:flex-start}
.t{background:#fff;border:3px solid #a08560;border-radius:12px;margin:6px;width:calc(33.33% - 12px);min-width:260px;overflow:hidden}
button.t{display:block;text-align:left;padding:12px;cursor:pointer;min-height:88px}
.t .tc{display:flex;align-items:center;padding:8px 10px;background:#f4e8d2;font-weight:800}.t .tc .tau{font-size:26px;flex:1;min-width:0;overflow-wrap:anywhere}.t .tc .mi{font-size:20px}
.t .l{display:flex;width:100%;text-align:left;padding:10px;border:0;border-top:1px solid #ddd;background:#fff;cursor:pointer;align-items:flex-start}
.l .q{font-weight:800;font-size:24px;min-width:38px}.l .d{flex:1;font-size:21px;font-weight:700}.l .nt{display:block;background:#fff2a8;border-radius:5px;padding:2px 7px;margin-top:3px;font-size:20px}
.l .ps{display:block}.l .m{font-size:24px;min-width:30px;text-align:right}.l.eP{background:#ffd3d6}.l.eE{background:#ffe1b8}.vrd .tc{background:#b9e0bb}.l.eF{background:#d5efd6}.l.eF .d>span:first-child{text-decoration:line-through}.l.eA{background:#ffd9dc;cursor:default}.l.eA .d>span{text-decoration:line-through}
.t .tf{display:block;width:100%;padding:12px;border:0;border-top:2px solid #2e7d32;background:#c8e6c9;font-weight:800;font-size:20px;cursor:pointer}
.t small{font-size:15px;font-weight:600;color:#222}.t .nom{font-size:21px;font-weight:800;display:block;margin:2px 0}.et{display:inline-block;border-radius:5px;padding:1px 7px;font-weight:800;font-size:15px;margin-right:5px;border:1px solid #000}
.tar{border-color:#e07b00;background-color:#fff3e0}.ver{border-color:#c62828;background-color:#ffe3e5}.tar .tc{background:#ffd8a8}.ver .tc{background:#ffb9bf}.vrd{border-color:#2e7d32;background-color:#dff3e0}
.buit{padding:40px 12px;text-align:center;font-size:24px}.mes{display:block;margin:12px 6px;padding:10px 16px;border:2px solid #2e7d32;border-radius:8px;background:#e8f6e8;font-weight:700;cursor:pointer}
.fons{position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,.45);z-index:20;overflow:auto;padding:10px}.fin{background:#fff;border-radius:12px;max-width:560px;margin:0 auto;overflow:hidden}
.fin .ft{background:#e8d6b8;padding:10px 14px;font-weight:800;font-size:21px}.fin .fc{padding:10px 14px}.ins{white-space:pre-wrap;background:#fffbea;border:1px solid #e5dcc0;border-radius:8px;padding:8px;max-height:28vh;overflow:auto}
label{display:block;margin:8px 0 3px;font-weight:700}input,select{width:100%;padding:9px;border:1px solid #a08560;border-radius:6px;background:#fff}input.pwd{-webkit-text-security:disc;text-security:disc;letter-spacing:.2em}
.tec{display:flex;flex-wrap:wrap;margin:6px -3px 0}.tec button{width:calc(33.33% - 6px);margin:3px;padding:9px 0;border:1px solid #a08560;border-radius:8px;background:#fff6e6;font-weight:800;font-size:21px;cursor:pointer}
.bs{display:flex;flex-wrap:wrap;margin:8px -4px 0}.bs button{flex:1 1 40%;margin:4px;padding:13px 8px;border:2px solid #8a5a1f;border-radius:10px;background:#fff6e6;font-weight:800;cursor:pointer}.bs .si{background:#c8e6c9;border-color:#2e7d32}.bs .en{background:#ffe1b8;border-color:#e07b00}.bs .ko{background:#ffd9dc;border-color:#c62828}
.atanca,.atorna{border:2px solid #8a5a1f;border-radius:8px;background:#fff6e6;font-weight:700;padding:8px 14px;cursor:pointer}.antf{display:flex;align-items:center;padding:8px 14px;border-top:1px solid #ddd}.antf .ah{width:64px;font-weight:800}.antf .at{width:170px;font-weight:700;overflow-wrap:anywhere;padding-right:8px}.antf .al{flex:1;min-width:0;padding-right:8px}.antf s{color:#444}.all{display:flex;border-radius:5px;padding:3px 8px;margin:2px 0}.all>b{margin-right:6px}.alp{margin-left:auto;padding-left:8px;font-weight:700}
#espera{position:fixed;left:0;top:0;right:0;bottom:0;z-index:15;background:#000;cursor:pointer}#espera img,#espera video{position:absolute;left:0;top:0;width:100%;height:100%;object-fit:contain}#espera .eh{position:absolute;left:0;right:0;top:34%;text-align:center;color:#fff;font-size:22vmin;font-weight:800}
.err{background:#ffcdd2;border:1px solid #c62828;padding:8px;border-radius:6px;margin:8px 0;font-weight:700}
@media (max-width:1000px){.t{width:calc(50% - 12px)}}
@media (max-width:620px){.t{width:100%;min-width:0;margin:4px 0}.cap{padding:5px 8px}.cap b{font-size:17px;margin-right:6px}.cap .hora{font-size:17px;margin:0 4px}.cap .on{font-size:14px}.cap a,.cap button{padding:4px 8px;font-size:15px}h2{margin:6px 2px 0;font-size:16px}button.t{min-height:0;padding:9px}.fons{padding:4px}}
@media (max-width:400px){.cap .tit{display:none}}
@media (max-width:400px),(max-height:480px){body{font-size:16px}.l .d{font-size:18px}.l .nt{font-size:17px}.t .nom{font-size:18px}.tec button{padding:6px 0;font-size:18px}.fin .fc{padding:6px 8px}label{margin:4px 0 2px}input,select{padding:6px}.bs button{padding:9px 5px}}
</style></head><body>
<div class="cap"><b><?= h(strtok($TIT, ' ')) ?> <span class="tit"><?= h($MON ? t('Monitor') : t('Treballs a fer')) ?></span></b><span class="on"><?= h($ON) ?><?= $JO ? ' · 👤 ' . h($JO['nom']) : '' ?></span><button type="button" id="pc" hidden>⛶ <?= h(t('Pantalla completa')) ?></button><?php if (!$entra): ?><span class="hora" id="hora"><?= date('H:i') ?></span><?php if (strpos($QUE, 'C') !== false): ?><button type="button" id="ant">🧾 <?= h(t('Tiquets anteriors')) ?></button><?php endif; ?><button type="button" id="so" title="<?= h(t('So quan arriba una comanda')) ?>">🔔</button><?php endif; ?>
<?php if ($dins): ?><a href="<?= !empty($_SESSION['obrador']) ? 'inici.php' : 'treballs.php' ?>" id="enrere">⬅ <?= h(t('Tornar')) ?></a><?php elseif ($JO): ?><a href="treballs_fer.php?sortir=1">🚪 <?= h(t('Sortir')) ?></a><?php elseif ($MON): ?><button type="button" id="sMon" class="bsurt">🚪 <?= h(t('Sortir')) ?></button><?php else: ?><a href="../adeu.php" onclick="return confirm(this.getAttribute('data-p'))" data-p="<?= h(t('Vols sortir? Per tornar a entrar caldrà el número i la contrasenya del terminal.')) ?>">🚪 <?= h(t('Sortir')) ?></a><?php endif; ?></div>
<?php
$selTreb = function (string $id) use ($trebs, $jo): void { echo '<select name="treb" id="' . $id . '" required><option value="">—</option>'; foreach ($trebs as $x) echo '<option value="' . (int)$x['g_cod'] . '"' . ((int)$x['g_cod'] === $jo ? ' selected' : '') . '>' . h(trim((string)$x['g_des'])) . '</option>'; echo '</select>'; };
$teclat = '<div class="tec" id="tec">'; foreach (['7', '8', '9', '4', '5', '6', '1', '2', '3', '⌫', '0', 'C'] as $k) $teclat .= '<button type="button" data-k="' . $k . '">' . $k . '</button>'; $teclat .= '</div>';
$pwd = '<input name="clau" id="clau" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore>';
if ($entra): ?>
<main><div class="fin" style="margin-top:10px"><div class="fc"><?php if ($err) echo '<div class="err" role="alert">' . h($err) . '</div>'; ?>
 <form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="entrar">
  <label for="treb"><?= h(t('Qui ets?')) ?></label><?php $selTreb('treb'); ?>
  <label for="clau"><?= h(t('La teva clau')) ?></label><?= $pwd . $teclat ?>
  <div class="bs"><button class="si"><?= h(t('Entrar')) ?></button></div></form></div></div></main>
<?php else: ?>
<div id="xarxa" hidden></div><main id="ll"></main><?php if ($MON): ?><div id="espera" hidden></div><?php endif; ?>
<div class="fons" id="fAnt" hidden><div class="fin" style="max-width:900px"><div class="ft" style="display:flex;align-items:center"><span style="flex:1">🧾 <?= h(t('Tiquets anteriors')) ?> · <?= h(t('Avui')) ?></span><button type="button" id="aNo" class="atanca"><?= h(t('Tancar')) ?></button></div><div id="aLl"></div></div></div>
<div class="fons" id="fons" hidden><div class="fin"><div class="ft" id="fT"></div><div class="fc">
 <div class="ins" id="fI"></div><p id="fE" style="margin:6px 0"></p>
 <div id="fTem"><label for="tem"><?= h(t('Temperatura (º)')) ?></label><input id="tem" inputmode="decimal" autocomplete="off"></div>
 <label for="com"><?= h(t('Comentari')) ?></label><input id="com" maxlength="200" autocomplete="off">
 <?php if (!$JO): ?><label for="treb"><?= h(t('Qui ho fa')) ?></label><?php $selTreb('treb'); ?><label for="clau"><?= h(t('La seva clau')) ?></label><?= $pwd . $teclat ?><?php endif; ?>
 <div class="err" id="fErr" role="alert" hidden></div>
 <div class="bs"><button type="button" class="en" data-e="E">▶ <?= h(t('Començar')) ?></button><button type="button" class="si" data-e="F">✔ <?= h(t('Fet')) ?></button><button type="button" class="ko" data-e="N">✖ <?= h(t('No s\'ha pogut fer')) ?></button><button type="button" id="fNo"><?= h(t('Tancar')) ?></button></div>
</div></div></div>
<?php if ($MON): // 2.769: Sortir del monitor amb la llau mestra ?>
<div class="fons" id="fSor" hidden><div class="fin"><div class="ft">🚪 <?= h(t('Sortir del monitor')) ?></div><div class="fc">
 <p style="margin:4px 0"><?= h(t('Aquest aparell entra sol al monitor. Per sortir-ne cal la llau mestra; després, per tornar-hi, caldrà el número i la contrasenya del terminal.')) ?></p>
 <label for="sClau"><?= h(t('Llau mestra')) ?></label><input id="sClau" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore>
 <div class="err" id="sErr" role="alert" hidden></div>
 <div class="bs"><button type="button" class="ko" id="sSi">🚪 <?= h(t('Sortir')) ?></button><button type="button" id="sNo"><?= h(t('Tancar')) ?></button></div>
</div></div></div>
<?php endif; ?>
<?php endif; ?>
<script>
(function () {
  if (!Element.prototype.closest) Element.prototype.closest = function (s) { var e = this, m = e.matches || e.webkitMatchesSelector || e.msMatchesSelector; while (e && e.nodeType === 1) { if (m.call(e, s)) return e; e = e.parentElement; } return null; };
  var $ = function (i) { return document.getElementById(i); }, clau = $('clau');
  if (clau && !(window.CSS && CSS.supports && (CSS.supports('-webkit-text-security', 'disc') || CSS.supports('text-security', 'disc')))) clau.type = 'password';   // navegador antic que no sap amagar-ho
  // 2.615 (l'usuari): pantalla completa, amb el botó (el navegador no deixa fer-ho sol); un altre toc i se'n surt
  var de = document.documentElement, pcE = function () { return document.fullscreenElement || document.webkitFullscreenElement; }, pcO = de.requestFullscreen || de.webkitRequestFullscreen;
  if (pcO) { $('pc').hidden = false; $('pc').onclick = function () { var r = pcE() ? (document.exitFullscreen || document.webkitExitFullscreen).call(document) : pcO.call(de); if (r && r.catch) r.catch(function () {}); };
    var pcT = $('pc').textContent, pcP = function () { $('pc').textContent = pcE() ? <?= json_encode('🗗 ' . t('Treure pantalla completa'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?> : pcT; }; document.addEventListener('fullscreenchange', pcP); document.addEventListener('webkitfullscreenchange', pcP); }
  if ($('tec')) $('tec').onclick = function (ev) { var b = ev.target.closest('button'); if (!b) return; var k = b.getAttribute('data-k'); clau.value = k === 'C' ? '' : (k === '⌫' ? clau.value.slice(0, -1) : clau.value + k); };
  if (!$('ll')) return;
  var TX = <?= json_encode($TX, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>, CSRF = <?= json_encode(csrf()) ?>, URL0 = 'treballs_fer.php<?= $dins ? '?tie=' . $LLOC . '&' : '?' ?>', D = null, cur = null, txt = '', veureFets = false, ocupat = false, vistos = null, quan = 0, eMira = function () {};
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; }); };
  var VER = <?= json_encode(strtok(ERP_VERSION, ' ')) ?>, ini = Date.now();
  var fora = function (j) { if (j && j.fora) { location.href = 'treballs_fer.php'; return true; } return false; };
  // ---- so: el navegador només el deixa sonar després de tocar la pantalla una vegada ----
  var ac = null, so = true; try { so = localStorage.getItem('tf_so') !== '0'; } catch (e) {}
  function obreSo() { try { var A = window.AudioContext || window.webkitAudioContext; if (A && !ac) ac = new A(); if (ac && ac.state === 'suspended') ac.resume(); } catch (e) {} }
  function sona() { if (!so || !ac) return; try { [0, .25].forEach(function (d) { var o = ac.createOscillator(), g = ac.createGain(); o.frequency.value = 880; g.gain.value = .25; o.connect(g); g.connect(ac.destination); o.start(ac.currentTime + d); o.stop(ac.currentTime + d + .16); }); } catch (e) {} }
  function pintaSo() { $('so').textContent = so ? '🔔' : '🔕'; }
  $('so').onclick = function () { so = !so; try { localStorage.setItem('tf_so', so ? '1' : '0'); } catch (e) {} obreSo(); pintaSo(); sona(); }; pintaSo();
  document.addEventListener('click', obreSo, true);
  // ---- pintar ----
  // 2.620 (l'usuari: «estás enviando la dependienta»): la dependenta no hi surt, només qui ho demana
  // 2.619 (l'usuari: «el nombre al lado del ticket 19; con T es suficiente»): T 19 MARIA. Sense nom, la taula; encara sense cobrar, només T
  function titol(c, tau) { var n = c.nom ? esc(c.nom) : tau && c.taula ? esc(TX.taula) + ' ' + esc(c.taula) : ''; return c.tic ? 'T ' + c.tic + (n ? ' ' + n : '') : n ? 'T ' + n : esc(TX.curs); }
  function comanda(c) {
    var col = c.obert ? 'ver' : 'vrd', ids = c.ls.filter(function (l) { return l.e === 'P' || l.e === 'E'; }).map(function (l) { return l.id; });
    return '<div class="t ' + col + '"><div class="tc"><span class="tau">' + titol(c, true) + '</span><span class="mi">' + (c.obert ? c.min + ' ' + esc(TX.min) : '✔') + '</span></div><div style="padding:2px 10px"><small>' + esc(c.h) + (c.nom && c.taula ? ' · ' + esc(TX.taula) + ' ' + esc(c.taula) : '') + '' + (c.lloc ? ' · ' + esc(c.lloc) : '') + '</small></div>'
      + c.ls.map(function (l) { return '<button type="button" class="l e' + l.e + '" data-com="' + l.id + '" data-e="' + l.e + '"' + (l.e === 'A' ? ' disabled' : '') + '><span class="q">' + String(l.can).replace('.', ',') + '</span><span class="d"><span>' + esc(l.d) + '</span>' + (l.nota ? '<span class="nt">✎ ' + esc(l.nota) + '</span>' : '') + (l.p ? '<small class="ps">' + esc(l.p) + '</small>' : '') + '</span><span class="m">' + ({P: '', E: '▶', F: '✔', A: '<small>' + esc(TX.anul) + '</small>'}[l.e]) + '</span></button>'; }).join('')
      + (ids.length ? '<button type="button" class="tf" data-tot="' + ids.join(',') + '">✔ ' + esc(TX.totfet) + '</button>' : '') + '</div>';
  }
  function treball(x, k, i) {
    var f = x.e === 'F' || x.e === 'N', col = x.e === 'F' ? 'vrd' : (x.tard || x.urg || x.e === 'N' ? 'ver' : 'tar');
    return '<button type="button" class="t ' + col + '" data-k="' + k + '" data-i="' + i + '"' + (f ? ' disabled' : '') + '>' + (x.tard ? '<span class="et">⏰ ' + esc(TX.tard) + '</span>' : '') + (x.urg && !f ? '<span class="et">' + esc(TX.urg) + '</span>' : '') + '<small>' + (k === 'apc' ? '🧽 APPCC ' : '') + esc([x.dt, x.h].filter(Boolean).join(' ')) + '</small><span class="nom">' + esc(x.n) + '</span><small>'
      + [x.e === 'E' ? '▶ ' + TX.marxa + ': ' + x.qui + ' ' + x.qh : '', x.e === 'F' ? '✔ ' + x.qui + ' ' + x.qh : '', x.e === 'N' ? '✖ ' + TX.no + ' · ' + x.qui + ' ' + x.qh : '', x.per && !f ? TX.per + ' ' + x.per : '', x.lloc, x.e ? x.com : ''].filter(Boolean).map(esc).join(' · ') + '</small></button>';
  }
  function pinta() {
    var ob = [], tr = [], tf = [], no = 0;
    D.com.forEach(function (c) { if (c.obert) no++; ob.push(comanda(c)); });
    ['tre', 'apc'].forEach(function (k) { D[k].forEach(function (x, i) { (x.e === 'F' || x.e === 'N' ? tf : tr).push([k === 'apc' ? (x.urg ? 1 : 3) : (x.tard || x.urg ? 0 : 2), treball(x, k, i)]); }); });
    tr = tr.map(function (x, i) { return [x[0], i, x[1]]; }).sort(function (a, b) { return a[0] - b[0] || a[1] - b[1]; }).map(function (x) { return x[2]; }); tf = tf.map(function (x) { return x[1]; });
    // 2.621 (l'usuari): a cafeteria, sense el rètol «Comandes»; només surt si a l'aparell també hi ha treballs, per separar-los
    var h = (ob.length ? (tr.length ? '<h2>' + esc(TX.comandes) + ' (' + no + ')</h2>' : '') + '<div class="files">' + ob.join('') + '</div>' : '') + (tr.length ? '<h2>' + esc(TX.treballs) + ' (' + tr.length + ')</h2><div class="files">' + tr.join('') + '</div>' : '');
    if (!h) h = '<div class="buit">' + (D.sol ? '👤 ' + esc(TX.sol) : '✔ ' + esc(TX.cap)) + '</div>';
    if (tf.length) h += '<button type="button" class="mes" id="mes">' + (veureFets ? '▲ ' : '▼ ') + esc(TX.fets) + ' (' + tf.length + ')</button>' + (veureFets ? '<div class="files">' + tf.join('') + '</div>' : '');
    if (h !== txt) { txt = h; $('ll').innerHTML = h; }
  }
  function mira() {
    if (ocupat) return; var n = ++quan;
    fetch(URL0 + 'f=ll&v=' + VER + (n % 12 === 1 || !D ? '&g=1' : ''), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
      if (fora(j) || n !== quan) return;
      if (j.v && j.v !== VER && $('fAnt').hidden && $('fons').hidden && (!$('fSor') || $('fSor').hidden) && Date.now() - ini > 60000) { location.reload(); return; }   // programa nou, sense cap finestra oberta
      if (j.error) { $('xarxa').textContent = j.error; $('xarxa').hidden = false; return; }
      $('xarxa').hidden = true; D = j; CSRF = j.csrf; $('hora').textContent = j.h;
      var ara = {}, nou = false; j.com.forEach(function (c) { c.ls.forEach(function (l) { var k = 'c' + l.id; ara[k] = 1; if (vistos && !vistos[k] && l.e === 'P') nou = true; }); }); j.tre.forEach(function (x) { var k = 't' + x.id + x.dia; ara[k] = 1; if (vistos && !vistos[k] && !x.e) nou = true; });
      vistos = ara; pinta(); eMira(); if (nou) sona();
    }).catch(function () { $('xarxa').textContent = '⚠ ' + TX.xarxa; $('xarxa').hidden = false; });
  }
  function envia(d, fi) {
    if (ocupat) return; ocupat = true; quan++; var fd = new FormData(); fd.append('csrf', CSRF); for (var k in d) fd.append(k, d[k]);
    fetch(URL0, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) { ocupat = false; if (fora(j)) return; fi(j.error || ''); mira(); }).catch(function () { ocupat = false; fi(TX.err); });
  }
  function avisa(e) { if (e) { $('xarxa').textContent = e; $('xarxa').hidden = false; } }
  // ---- tiquets anteriors ----
  function antObre() {
    $('aLl').innerHTML = ''; $('fAnt').hidden = false;
    fetch(URL0 + 'f=ant', {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
      if (fora(j)) return; if (j.error) { $('aLl').innerHTML = '<div class="err">' + esc(j.error) + '</div>'; return; }
      $('aLl').innerHTML = j.com.map(function (c) { var ids = c.ls.filter(function (l) { return l.e === 'F'; }).map(function (l) { return l.id; });
        return '<div class="antf"><span class="ah">' + esc(c.fi || c.h) + '</span><span class="at">' + titol(c) + (c.taula ? '<br>' + esc(TX.taula) + ' ' + esc(c.taula) : '') + (c.lloc ? '<br><small>' + esc(c.lloc) + '</small>' : '') + '</span><span class="al">'
          + c.ls.map(function (l) { var x = '<b>' + String(l.can).replace('.', ',') + '</b> ' + esc(l.d) + (l.nota ? ' ✎ ' + esc(l.nota) : ''); return '<span class="all"' + (l.col ? ' style="background:' + l.col + '"' : '') + '>' + (l.e === 'A' ? '<s>' + x + '</s> <small>' + esc(TX.anul) + '</small>' : x) + (l.p ? '<small class="alp">' + esc(l.p) + '</small>' : '') + '</span>'; }).join('') + '</span>'
          + (ids.length ? '<button type="button" class="atorna" data-torna="' + ids.join(',') + '">↩ ' + esc(TX.torna) + '</button>' : '') + '</div>'; }).join('') || '<div class="buit">' + esc(TX.capant) + '</div>';
    }).catch(function () { $('aLl').innerHTML = '<div class="err">' + esc(TX.xarxa) + '</div>'; });
  }
  if ($('ant')) $('ant').onclick = antObre;
  $('aNo').onclick = function () { $('fAnt').hidden = true; };
  $('aLl').onclick = function (ev) { var b = ev.target.closest('[data-torna]'); if (b) envia({a: 'com', ids: b.getAttribute('data-torna'), e: 'P'}, function (e) { $('fAnt').hidden = true; avisa(e); }); };   // acabat per error: torna a la pantalla en vermell
  // ---- tocar ----
  $('ll').onclick = function (ev) {
    var b = ev.target.closest('button'); if (!b || b.disabled) return;
    if (b.id === 'mes') { veureFets = !veureFets; pinta(); return; }
    // una línia de comanda: vermella (per fer) → verda (feta) → si ha estat per error, un altre cop per fer (2.614, l'usuari: «se clicará para decir que ya está, de rojo pasa a verde»)
    if (b.getAttribute('data-com')) { envia({a: 'com', ids: b.getAttribute('data-com'), e: b.getAttribute('data-e') === 'F' ? 'P' : 'F'}, avisa); return; }
    if (b.getAttribute('data-tot')) { envia({a: 'com', ids: b.getAttribute('data-tot'), e: 'F'}, avisa); return; }
    var k = b.getAttribute('data-k'); if (!k) return; cur = {k: k, x: D[k][+b.getAttribute('data-i')]};
    $('fT').textContent = cur.x.n; $('fI').textContent = cur.x.ins; $('fI').hidden = !cur.x.ins; $('fE').textContent = cur.x.e === 'E' ? '▶ ' + TX.marxa + ': ' + cur.x.qui + ' ' + cur.x.qh : ''; $('fTem').hidden = !cur.x.tem; $('tem').value = ''; $('com').value = ''; if (clau) clau.value = '';
    $('fErr').hidden = true; document.querySelector('.bs .en').hidden = k === 'apc' || cur.x.e === 'E'; $('fons').hidden = false;
  };
  function tanca() { $('fons').hidden = true; cur = null; if (clau) clau.value = ''; }
  $('fNo').onclick = tanca;
  document.querySelector('.bs').onclick = function (ev) {
    var b = ev.target.closest('button[data-e]'); if (!b || !cur) return; var e = b.getAttribute('data-e');
    if (e === 'N' && !$('com').value.trim()) { $('fErr').textContent = TX.com; $('fErr').hidden = false; $('com').focus(); return; }
    var d = {a: cur.k, e: e, com: $('com').value}; if (cur.k === 'tre') { d.id = cur.x.id; d.dia = cur.x.dia; } else { d.tie = cur.x.tie; d.doc = cur.x.doc; d.tem = $('tem').value; }
    if (clau) { d.treb = $('treb').value; d.clau = clau.value; }
    envia(d, function (er) { if (er) { $('fErr').textContent = er; $('fErr').hidden = false; if (clau) clau.value = ''; } else tanca(); });
  };
  // 2.769: Sortir del monitor de cuina amb la llau mestra
  if ($('sMon')) {
    var sTanca = function () { $('fSor').hidden = true; $('sClau').value = ''; $('sErr').hidden = true; };
    $('sMon').onclick = function () { sTanca(); $('fSor').hidden = false; $('sClau').focus(); };
    $('sNo').onclick = sTanca;
    $('sClau').onkeydown = function (ev) { if (ev.key === 'Enter') $('sSi').click(); };
    $('sSi').onclick = function () {
      var fd = new FormData(); fd.append('csrf', CSRF); fd.append('a', 'sortir_mon'); fd.append('clau', $('sClau').value);
      fetch(URL0, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
        if (j && j.ok) { location.href = j.desti; return; }
        $('sErr').textContent = (j && j.error) || TX.err; $('sErr').hidden = false; $('sClau').value = '';
      }).catch(function () { $('sErr').textContent = TX.err; $('sErr').hidden = false; });
    };
  }
  document.addEventListener('keydown', function (ev) { if (ev.key !== 'Escape') return; if ($('fSor') && !$('fSor').hidden) { $('fSor').hidden = true; return; } if (!$('fAnt').hidden) $('fAnt').hidden = true; else if (!$('fons').hidden) tanca(); else if ($('enrere')) $('enrere').click(); });   // Esc = una pantalla enrere
  // ---- 2.786: PANTALLA D'ESPERA del monitor: 5 segons sense cap tiquet → propaganda de la botiga; arriba un tiquet o es toca → se'n va ----
  if ($('espera')) {
    var eB = $('espera'), eL = [], eI = -1, eT = null, eDes = Date.now(), ESP = 5000, TOC = 20000;   // en tocar, 20 s per poder fer servir els botons de dalt
    var eCarrega = function () { fetch(URL0 + 'f=esp', {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) { if (j && j.l && JSON.stringify(j.l) !== JSON.stringify(eL)) { eL = j.l; eI = -1; if (!eB.hidden) eSeg(); } }).catch(function () {}); };
    var ePosa = function (x) { while (eB.firstChild) eB.removeChild(eB.firstChild); eB.appendChild(x); };
    var eSeg = function () {
      clearTimeout(eT); if (eB.hidden) return;
      if (!eL.length) { var r = document.createElement('div'); r.className = 'eh'; r.textContent = $('hora').textContent; ePosa(r); eT = setTimeout(eSeg, 10000); return; }   // sense propaganda: l'hora
      var it = eL[eI = (eI + 1) % eL.length], sol = eL.length === 1, x;
      if (it.t === 'V') {
        x = document.createElement('video'); x.muted = true; x.setAttribute('playsinline', ''); x.loop = sol; x.autoplay = true;
        x.onended = eSeg; x.onerror = function () { clearTimeout(eT); eT = setTimeout(eSeg, 2000); }; x.src = it.u; ePosa(x);
        var pr = x.play(); if (pr && pr.catch) pr.catch(function () {}); if (!sol) eT = setTimeout(eSeg, 600000);
      } else {
        x = new Image(); x.alt = ''; x.onload = function () { if (!eB.hidden && eL[eI] === it) ePosa(x); }; x.onerror = function () { clearTimeout(eT); eT = setTimeout(eSeg, 2000); };
        if (!sol) eT = setTimeout(eSeg, 8000); x.src = it.u;
      }
    };
    var eTreu = function () { if (eB.hidden) return; eB.hidden = true; clearTimeout(eT); while (eB.firstChild) eB.removeChild(eB.firstChild); };
    eMira = function () {   // també amb cada llista nova: un tiquet la treu a l'instant
      if (!D || D.com.length || !$('xarxa').hidden || !$('fAnt').hidden || !$('fons').hidden || ($('fSor') && !$('fSor').hidden)) { eDes = Math.max(eDes, Date.now()); eTreu(); return; }
      if (eB.hidden && Date.now() - eDes >= ESP) { eB.hidden = false; eSeg(); }
    };
    document.addEventListener('click', function () { eDes = Date.now() + TOC - ESP; eTreu(); }, true);
    eCarrega(); setInterval(eCarrega, 60000); setInterval(eMira, 1000);
  }
  mira(); setInterval(mira, 3000);
  // la tauleta de la paret no s'ha d'apagar (si el navegador ho sap fer)
  function desperta() { try { if (navigator.wakeLock && document.visibilityState === 'visible') navigator.wakeLock.request('screen').catch(function () {}); } catch (e) {} }
  desperta(); document.addEventListener('visibilitychange', function () { desperta(); if (document.visibilityState === 'visible') mira(); });
})();
</script></body></html>
