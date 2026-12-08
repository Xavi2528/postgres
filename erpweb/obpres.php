<?php
// PRESÈNCIA de l'OBRADOR (2.12, l'usuari: «falta la presència a l'obrador, igual que la tenda»).
//   Com al TPV i com FACWIN (Presencia/PresEnt): cada treballador de l'obrador és una ICONA; es toca, es posa la seva Clau
//   (la de la fitxa del treballador, la mateixa per a tot arreu; la llau mestra també obre) i fitxa ENTRADA o SORTIDA:
//     - ENTRADA: trabajo.g_act = 1, g_fec = avui, g_hore = ara (queda «actiu»);
//     - SORTIDA: la jornada passa a jornadap (any, g_cod, g_fec, g_hore, g_hors) i g_act = 0.
//   A Fabricació (PECES) només es poden triar els treballadors ACTIUS (els que han fitxat l'entrada).
//   A sota: qui hi ha ara i les hores del mes (com la Presencia de la Caja).
require __DIR__ . '/inc/app.php';
require_login();
$N = fn($v) => trim((string)$v);

function pres_taula(): void {
    if (!empty($_SESSION['pres_ok'])) return;
    ex('CREATE TABLE IF NOT EXISTS jornadap (`any` SMALLINT NOT NULL, g_cod INT NOT NULL, g_fec DATE NOT NULL, g_hore TIME NOT NULL, g_hors TIME NULL,
        g_des VARCHAR(40) NULL, g_dni VARCHAR(10) NULL, g_hor VARCHAR(5) NULL, PRIMARY KEY (`any`, g_cod, g_fec, g_hore)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $_SESSION['pres_ok'] = 1;
}
/** Treballadors de l'obrador (sense baixa): els marcats Obrador; si no n'hi ha cap, els d'Oficina. */
function pres_treballadors(): array {
    $w = '(g_baja IS NULL OR g_baja > CURDATE())';
    $r = q("SELECT g_cod, g_des, g_act, g_fec, g_hore FROM trabajo WHERE $w AND COALESCE(g_ob, 0) = 1 ORDER BY g_des");
    if (!$r) $r = q("SELECT g_cod, g_des, g_act, g_fec, g_hore FROM trabajo WHERE $w AND COALESCE(g_ofi, 0) = 1 ORDER BY g_des");
    return $r;
}
/** 2.205: els que són DINS (han fitxat l'entrada): els de l'obrador i, si no hi és, el que ha entrat al programa (se li fitxa en entrar). */
function pres_actius(): array {
    $l = array_values(array_filter(pres_treballadors(), fn($x) => !empty($x['g_act'])));
    $jo = (int)($_SESSION['ob_jo'] ?? ($_SESSION['treb'] ?? 0));
    if ($jo > 0 && !array_filter($l, fn($x) => (int)$x['g_cod'] === $jo)) { $r = q1('SELECT g_cod, g_des, g_act, g_fec, g_hore FROM trabajo WHERE g_cod = ? AND g_act = 1', [$jo]); if ($r) $l[] = $r; }
    return $l;
}function pres_hores(?string $a, ?string $b): ?float {
    if (!$a || !$b) return null;
    $d = strtotime("1970-01-01 $b") - strtotime("1970-01-01 $a"); if ($d < 0) $d += 86400;   // torn que passa de mitjanit
    return $d / 3600;
}
function pres_hhmm(float $h): string { $m = (int)round($h * 60); return intdiv($m, 60) . ':' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT); }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['a'] ?? '') !== 'tria') {   // 'tria' (qui treballa ara) es fa més avall
    csrf_check();
    try {
        pres_taula();
        $c = (int)($_POST['c'] ?? 0); $clau = $N($_POST['clau'] ?? '');
        // 2.208 (l'usuari): TARGETA RFID: el lector l'«escriu» com un teclat; la targeta identifica el treballador i no cal la clau
        $rfid = strtoupper((string)preg_replace('/\s+/', '', (string)($_POST['rfid'] ?? '')));
        if ($rfid !== '') {
            try { if (!q1("SHOW COLUMNS FROM trabajo LIKE 'g_rfid'")) ex('ALTER TABLE trabajo ADD COLUMN g_rfid VARCHAR(40) NULL'); } catch (Throwable $e) {}
            $rr = q1('SELECT g_cod FROM trabajo WHERE UPPER(g_rfid) = ? AND (g_baja IS NULL OR g_baja > CURDATE()) LIMIT 1', [$rfid]);
            if (!$rr) { usleep(400000); throw new RuntimeException(t('Targeta no coneguda. Posa-la a la fitxa del treballador (Targeta RFID).')); }
            $c = (int)$rr['g_cod'];
        }
        $t = null; foreach (pres_treballadors() as $x) if ((int)$x['g_cod'] === $c) $t = $x; if (!$t) foreach (pres_actius() as $x) if ((int)$x['g_cod'] === $c) $t = $x;   // 2.205: també el que ha entrat al programa
        if (!$t && $rfid !== '') $t = q1('SELECT g_cod, g_des, g_act, g_fec, g_hore FROM trabajo WHERE g_cod = ?', [$c]);   // amb targeta, qualsevol treballador d'alta
        if (!$t) throw new RuntimeException(t('Treballador no vàlid.'));
        // amb la targeta a dalt (marc), només ENTRAR o fer-lo treballar: la sortida es fitxa a Presència o amb 🚪
        if ($rfid !== '' && ($_POST['nomes'] ?? '') === 'entrar' && !empty($t['g_act'])) {
            $_SESSION['ob_jo'] ??= (int)($_SESSION['treb'] ?? 0); $_SESSION['treb'] = $c; $_SESSION['usuari'] = trim((string)$t['g_des']);
            json_out(['ok' => 1, 'cur' => $c, 'msg' => '👤 ' . trim((string)$t['g_des'])]);
        }
        // fre contra provar claus: 5 errors → 5 minuts (la llau mestra sempre obre)
        $fre = $_SESSION['pres_fre'] ?? ['n' => 0, 't' => 0];
        if ($rfid === '' && $fre['n'] >= 5 && time() - $fre['t'] < 300 && !es_maestra($clau)) throw new RuntimeException(t('Massa intents. Espera 5 minuts.'));
        $cla = trim((string)(q1('SELECT g_cla FROM trabajo WHERE g_cod = ?', [$c])['g_cla'] ?? ''));
        if ($rfid === '' && !es_maestra($clau)) {
            if ($cla === '') throw new RuntimeException($t['g_des'] . ': ' . t('no té Clau. Posa-la a Treballadors › Dades › Clau.'));
            if (!seg_clau_treb($c, $cla, $clau)) { $_SESSION['pres_fre'] = ['n' => $fre['n'] + 1, 't' => time()]; usleep(600000); throw new RuntimeException(t('Clau incorrecta.')); }
        }
        $_SESSION['pres_fre'] = ['n' => 0, 't' => 0];
        $nom = trim((string)$t['g_des']);
        if (empty($t['g_act'])) {                                         // ENTRADA
            ex('UPDATE trabajo SET g_act = 1, g_fec = ?, g_hore = ? WHERE g_cod = ?', [date('Y-m-d'), date('H:i:s'), $c]);
            registre('presencia_entrada', "$c $nom" . ($rfid !== '' ? ' (RFID)' : ''));
            if ($rfid !== '' && ($_POST['nomes'] ?? '') === 'entrar') { $_SESSION['ob_jo'] ??= (int)($_SESSION['treb'] ?? 0); $_SESSION['treb'] = $c; $_SESSION['usuari'] = $nom; }   // a dalt: entra i treballa ell
            json_out(['ok' => 1, 'cur' => $c, 'msg' => '✔ ' . $nom . ': ' . t('ENTRADA') . ' ' . date('H:i')]);
        }
        db()->beginTransaction();                                         // SORTIDA: la jornada passa a jornadap
        if (!empty($t['g_fec']) && !empty($t['g_hore']))
            ex('INSERT INTO jornadap (`any`, g_cod, g_fec, g_hore, g_hors, g_des) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE g_hors = VALUES(g_hors)',
               [(int)substr((string)$t['g_fec'], 0, 4), $c, $t['g_fec'], $t['g_hore'], date('H:i:s'), mb_substr($nom, 0, 40)]);
        ex('UPDATE trabajo SET g_act = 0 WHERE g_cod = ?', [$c]);
        db()->commit();
        registre('presencia_sortida', "$c $nom");
        $h = pres_hores((string)$t['g_hore'], date('H:i:s'));
        $queden = count(pres_actius());   // 2.204: el marc de l'Obrador surt del programa quan ja no en queda cap
        // 2.249 (30/11/2026, l'usuari: «si sales de obrador, sales del programa si eres la última persona activa»): si encara n'hi ha de dins,
        // l'Obrador continua obert i treballa un dels que queden (amb més d'un, surt «Qui treballa ara?»)
        if ($queden > 0 && (int)($_SESSION['ob_jo'] ?? $_SESSION['treb'] ?? 0) === $c) $_SESSION['ob_jo'] = -1;   // 2.548: ha plegat qui havia entrat: sense els seus permisos d'administrador
        if ($queden > 0 && (int)($_SESSION['treb'] ?? 0) === $c) { $r = pres_actius()[0]; $_SESSION['treb'] = (int)$r['g_cod']; $_SESSION['usuari'] = trim((string)$r['g_des']); }
        json_out(['ok' => 1, 'sortida' => 1, 'queden' => $queden, 'msg' => '👋 ' . $nom . ': ' . t('SORTIDA') . ' ' . date('H:i') . ($h !== null && $t['g_fec'] === date('Y-m-d') ? ' (' . pres_hhmm($h) . ' h)' : '')]);
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('erpweb obpres: ' . $e->getMessage());
        json_out(['error' => $e instanceof RuntimeException ? $e->getMessage() : motivo_bd($e)]);
    }
}

// 2.204: els que són dins (per als usuaris actius de la capçalera de l'Obrador, menu.php marc_obrador)
if (isset($_GET['dins'])) {
    try { pres_taula(); $l = []; foreach (pres_actius() as $x) $l[] = ['c' => (int)$x['g_cod'], 'n' => trim((string)$x['g_des']) ?: '#' . (int)$x['g_cod'], 'h' => substr((string)$x['g_hore'], 0, 5)];
        json_out(['l' => $l, 'cur' => (int)($_SESSION['treb'] ?? 0)]); }
    catch (Throwable $e) { json_out(['error' => motivo_bd($e)]); }
}
// 2.205 (l'usuari: «igual que al TPV»): QUI TREBALLA ARA: es toca el nom d'un treballador actiu (sense clau) i el que es fa queda al seu nom
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['a'] ?? '') === 'tria') {
    csrf_check();
    $c = (int)($_POST['c'] ?? 0); $t = null;
    try { foreach (pres_actius() as $x) if ((int)$x['g_cod'] === $c) $t = $x; } catch (Throwable $e) {}
    if (!$t) json_out(['error' => t('Aquest treballador no ha fitxat l\'entrada.')]);
    $_SESSION['ob_jo'] ??= (int)($_SESSION['treb'] ?? 0);   // qui va entrar al programa
    $_SESSION['treb'] = $c; $_SESSION['usuari'] = trim((string)$t['g_des']);
    $acob = ''; try { $acob = (string)(q1('SELECT g_acob FROM trabajo WHERE g_cod = ?', [$c])['g_acob'] ?? ''); } catch (Throwable $e) {}   // 2.230: Accés Obrador d'aquest treballador
    json_out(['ok' => 1, 'cur' => $c, 'n' => trim((string)$t['g_des']), 'acob' => $acob]);
}
// ---- EN SORTIR DE L'OBRADOR (25/11/2026, l'usuari: «al salir del obrador, preguntar quién sale») ----
// Surten els que són dins (han fitxat l'entrada): es toca qui surt, posa la seva Clau, se li fitxa la SORTIDA i se surt de l'Obrador.
// «Sortir sense fitxar» surt igualment; «Cancel·lar» torna als botons. Si no hi ha ningú dins, se surt directament.
if (isset($_GET['sortir'])) {
    $dins = []; try { pres_taula(); $dins = array_values(array_filter(pres_treballadors(), fn($x) => !empty($x['g_act']))); } catch (Throwable $e) {}
    if (!$dins) { header('Location: salir.php'); exit; }
    $jo = (int)($_SESSION['treb'] ?? 0);
    head('Sortir');
    ?>
<style>
.obsor{display:flex;flex-direction:column;align-items:center;gap:14px;padding:20px}
.obsor h2{margin:0;font:700 26px system-ui;color:#5d3a17}
.obsor .ptrebs{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px;width:min(900px,96vw)}
.obsor .ptreb{display:flex;flex-direction:column;align-items:center;gap:4px;padding:16px 8px;min-height:120px;font:700 19px system-ui;background:linear-gradient(#e9f7ea,#c8e9cb);border:2px solid #2e7d32;border-radius:12px;cursor:pointer;color:#222}
.obsor .ptreb .ic{font-size:36px}.obsor .ptreb small{font:600 13px system-ui;color:#2e7d32}.obsor .ptreb.jo{outline:4px solid #e8650c}
.obsor .peu{display:flex;gap:12px;flex-wrap:wrap;justify-content:center}.obsor .peu a,.obsor .peu button{font:700 18px system-ui;padding:12px 22px;border-radius:10px;text-decoration:none}
.obsor .avis{font:700 17px system-ui;min-height:22px}.obsor .avis.ok{color:#2e7d32}.obsor .avis.err{color:#b3261e}
#pClauD{border:0;border-radius:14px;padding:0;width:min(360px,94vw)}#pClauD::backdrop{background:rgba(0,0,0,.45)}
#pClauD .cap{background:#8a5a2b;color:#fff;padding:10px 14px;font:700 18px system-ui}
#pClauD .vis{font:700 30px ui-monospace,monospace;text-align:center;letter-spacing:.3em;padding:10px;min-height:44px;background:#fffbea;border-bottom:1px solid #e5dcc0;color:#111}
#pClauD .tec{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;padding:10px}
#pClauD .tec button{font:700 24px system-ui;padding:14px 0;border:1px solid #cfc8b3;border-radius:10px;background:linear-gradient(#fff,#ece6d7);cursor:pointer;color:#111}
#pClauD .tec .ok{background:linear-gradient(#e9f7ea,#bfe5c3);border-color:#2e7d32;color:#1b5e20}#pClauD .tec .x{color:#b3261e}
</style>
<div class="obsor" id="obpres" data-csrf="<?= h(csrf()) ?>">
 <h2>👋 <?= h(t('Qui surt?')) ?> <span style="font-weight:400">· <?= h(domini_web()) ?></span></h2>
 <p class="mut" style="margin:0"><?= h(t('Toca el teu nom i posa la teva Clau: se\'t fitxa la sortida i se surt de l\'Obrador.')) ?></p>
 <p class="avis" id="pAvis" role="status"></p>
 <div class="ptrebs" id="pTrebs">
 <?php foreach ($dins as $x) echo '<button type="button" class="ptreb' . ((int)$x['g_cod'] === $jo ? ' jo' : '') . '" data-c="' . (int)$x['g_cod'] . '" data-n="' . h(trim((string)$x['g_des'])) . '"><span class="ic">🟢</span>' . h(trim((string)$x['g_des']) ?: '#' . (int)$x['g_cod'])
     . '<small>' . h(t('Dins des de les')) . ' ' . h(substr((string)$x['g_hore'], 0, 5)) . ((string)$x['g_fec'] !== date('Y-m-d') ? ' (' . h(date('d/m', strtotime((string)$x['g_fec']))) . ')' : '') . '</small></button>'; ?>
 </div>
 <div class="peu"><a class="bsurt" href="salir.php" target="_top"><?= icona_f('sortir', 26) ?><span><?= h(t('Sortir sense fitxar')) ?></span></a> <a class="btn sec" href="index.php" target="_top"><?= h(t('Cancel·lar')) ?></a></div>
</div>
<dialog id="pClauD" aria-label="<?= h(t('Clau')) ?>">
 <div class="cap" id="pClauT"></div>
 <div class="vis" id="pClauV"></div>
 <div class="tec" id="pClauK"><?php foreach ([7, 8, 9, 4, 5, 6, 1, 2, 3] as $k) echo '<button type="button" data-k="' . $k . '">' . $k . '</button>'; ?>
  <button type="button" class="x" data-k="X">✕</button><button type="button" data-k="0">0</button><button type="button" class="ok" data-k="OK">✔</button></div>
</dialog>
<script>
(function () {
  var A = document.getElementById('obpres'), D = document.getElementById('pClauD'), V = document.getElementById('pClauV'), av = document.getElementById('pAvis'), es = document.documentElement.lang === 'es', cur = null, clau = '';
  function avis(t, err) { av.textContent = t || ''; av.className = 'avis' + (t ? (err ? ' err' : ' ok') : ''); }
  function pinta() { V.textContent = clau.replace(/./g, '●'); }
  document.getElementById('pTrebs').addEventListener('click', function (ev) { var b = ev.target.closest('.ptreb'); if (!b) return;
    cur = b; clau = ''; pinta(); document.getElementById('pClauT').textContent = b.dataset.n + ' · ' + (es ? 'SALIDA' : 'SORTIDA'); D.showModal(); });
  function envia() { if (!cur) return; var fd = new FormData(); fd.append('csrf', A.dataset.csrf); fd.append('c', cur.dataset.c); fd.append('clau', clau); D.close();
    fetch('obpres.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (d.error) { avis(d.error, true); return; }
      // 2.249: fitxada la sortida → si encara hi ha algú dins, es torna a l'Obrador; si era l'últim, se surt del programa (a la portada)
      avis(d.msg); setTimeout(function () { try { window.top.__deixaSortir(); } catch (x) {} window.top.location.href = (d.queden > 0 ? 'index.php' : 'salir.php'); }, 1500); })
      .catch(function () { avis(es ? 'No se ha podido fichar.' : "No s'ha pogut fitxar.", true); }); }
  document.getElementById('pClauK').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (k === 'X') { if (clau) { clau = ''; pinta(); } else D.close(); return; }
    if (k === 'OK') { envia(); return; }
    if (clau.length < 40) { clau += k; pinta(); } });
  document.addEventListener('keydown', function (ev) { if (!D.open) return; if (/^\d$/.test(ev.key)) { clau += ev.key; pinta(); } else if (ev.key === 'Enter') { ev.preventDefault(); envia(); } else if (ev.key === 'Backspace') { clau = clau.slice(0, -1); pinta(); } });
})();
</script>
<?php foot(); exit;
}
$err = ''; $trebs = []; $rows = [];
$mes = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['mes'] ?? '')) ? $_GET['mes'] : date('Y-m');
try {
    pres_taula(); $trebs = pres_treballadors();
    $rows = q('SELECT g_cod, g_des, g_fec, g_hore, g_hors FROM jornadap WHERE g_fec BETWEEN ? AND ? ORDER BY g_des, g_fec, g_hore', [$mes . '-01', date('Y-m-t', strtotime($mes . '-01'))]);
} catch (Throwable $e) { $err = motivo_bd($e); }
$tot = []; foreach ($rows as $r) { $h = pres_hores($r['g_hore'], $r['g_hors']); if ($h !== null) $tot[trim((string)$r['g_des'])] = ($tot[trim((string)$r['g_des'])] ?? 0) + $h; }
head('Presència');
?>
<style>
.obpres{display:flex;flex-direction:column;gap:12px;padding:10px;max-width:1200px}
.obpres h2{margin:4px 0;font:700 18px system-ui;color:#5d3a17}
.obpres .ptrebs{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px}
.obpres .ptreb{display:flex;flex-direction:column;align-items:center;gap:4px;padding:14px 8px;min-height:110px;font:700 18px system-ui;background:linear-gradient(#fff,#ece6d7);border:2px solid #cfc8b3;border-radius:12px;cursor:pointer;color:#333}
.obpres .ptreb .ic{font-size:34px}.obpres .ptreb small{font:600 13px system-ui;color:#777}
.obpres .ptreb.dins{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}.obpres .ptreb.dins small{color:#2e7d32}
.obpres table{border-collapse:collapse;background:#fff;min-width:420px}.obpres th{background:#8a5a2b;color:#fff;text-align:left;padding:5px 8px;font-size:13px}
.obpres td{padding:5px 8px;border-bottom:1px solid #eee;font-size:14px}.obpres td.n,.obpres th.n{text-align:right}
.obpres .pmes{display:flex;gap:8px;align-items:center}.obpres .avis{font:700 16px system-ui;min-height:22px}.obpres .avis.ok{color:#2e7d32}.obpres .avis.err{color:#b3261e}
.obpres .cols{display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start}
#pClauD{border:0;border-radius:14px;padding:0;width:min(360px,94vw)}#pClauD::backdrop{background:rgba(0,0,0,.45)}
#pClauD .cap{background:#8a5a2b;color:#fff;padding:10px 14px;font:700 18px system-ui}
/* 25/11/2026 (l'usuari): els números sortien en blanc (agafaven el color dels botons generals): en negre */
#pClauD .vis{font:700 30px ui-monospace,monospace;text-align:center;letter-spacing:.3em;padding:10px;min-height:44px;background:#fffbea;border-bottom:1px solid #e5dcc0;color:#111}
#pClauD .tec{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;padding:10px}
#pClauD .tec button{font:700 24px system-ui;padding:14px 0;border:1px solid #cfc8b3;border-radius:10px;background:linear-gradient(#fff,#ece6d7);cursor:pointer;color:#111}
#pClauD .tec .ok{background:linear-gradient(#e9f7ea,#bfe5c3);border-color:#2e7d32;color:#1b5e20}#pClauD .tec .x{color:#b3261e}
</style>
<div class="obpres" id="obpres" data-csrf="<?= h(csrf()) ?>">
 <h2>🕒 <?= h(t('Presència')) ?> · <?= h(t("Toca el teu nom i posa la teva Clau per fitxar l'entrada o la sortida.")) ?></h2>
 <?php if ($err) echo '<p class="avis err">' . h($err) . '</p>'; ?>
 <p class="avis" id="pAvis" role="status"></p>
 <div class="ptrebs" id="pTrebs">
 <?php foreach ($trebs as $x) { $dins = !empty($x['g_act']);
     echo '<button type="button" class="ptreb' . ($dins ? ' dins' : '') . '" data-c="' . (int)$x['g_cod'] . '" data-n="' . h(trim((string)$x['g_des'])) . '" data-dins="' . ($dins ? 1 : 0) . '"><span class="ic">' . ($dins ? '🟢' : '👤') . '</span>' . h(trim((string)$x['g_des']) ?: '#' . (int)$x['g_cod'])
        . '<small>' . ($dins ? h(t('Dins des de les')) . ' ' . h(substr((string)$x['g_hore'], 0, 5)) . ((string)$x['g_fec'] !== date('Y-m-d') ? ' (' . h(date('d/m', strtotime((string)$x['g_fec']))) . ')' : '') : h(t('Fora'))) . '</small></button>'; }
   if (!$trebs) echo '<p class="mut">' . h(t("No hi ha treballadors d'obrador: marca'ls a Treballadors (Obrador).")) . '</p>'; ?>
 </div>
 <?php // 2.206 (l'usuari): a la Presència de l'Obrador, sense el mes ni les taules d'hores de sota (només les icones per fitxar) ?>
</div>
<dialog id="pClauD" aria-label="<?= h(t('Clau')) ?>">
 <div class="cap" id="pClauT"></div>
 <div class="vis" id="pClauV"></div>
 <div class="tec" id="pClauK"><?php foreach ([7, 8, 9, 4, 5, 6, 1, 2, 3] as $k) echo '<button type="button" data-k="' . $k . '">' . $k . '</button>'; ?>
  <button type="button" class="x" data-k="X">✕</button><button type="button" data-k="0">0</button><button type="button" class="ok" data-k="OK">✔</button></div>
</dialog>
<script>
(function () {
  var A = document.getElementById('obpres'), D = document.getElementById('pClauD'), V = document.getElementById('pClauV'), av = document.getElementById('pAvis'), es = document.documentElement.lang === 'es', cur = null, clau = '';
  function avis(t, err) { av.textContent = t || ''; av.className = 'avis' + (t ? (err ? ' err' : ' ok') : ''); }
  function pinta() { V.textContent = clau.replace(/./g, '●'); }
  document.getElementById('pTrebs').addEventListener('click', function (ev) { var b = ev.target.closest('.ptreb'); if (!b) return;
    cur = b; clau = ''; pinta();
    document.getElementById('pClauT').textContent = b.dataset.n + ' · ' + (b.dataset.dins === '1' ? (es ? 'SALIDA' : 'SORTIDA') : (es ? 'ENTRADA' : 'ENTRADA'));
    D.showModal(); });
  function envia() { if (!cur) return; var fd = new FormData(); fd.append('csrf', A.dataset.csrf); fd.append('c', cur.dataset.c); fd.append('clau', clau); D.close();
    fetch('obpres.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (d.error) { avis(d.error, true); return; }
      avis(d.msg); setTimeout(function () { location.reload(); }, 1500); }).catch(function () { avis(es ? 'No se ha podido fichar.' : "No s'ha pogut fitxar.", true); }); }
  // 2.208: TARGETA RFID: el lector escriu el número de pressa i un Intro → es fitxa l'entrada o la sortida d'aquell treballador, sense clau
  (function () { var buf = '', t0 = 0;
    document.addEventListener('keydown', function (ev) { var ara = Date.now();
      if (ev.key === 'Enter') { if (buf.length >= 4 && ara - t0 < 150) { ev.preventDefault(); ev.stopImmediatePropagation(); var codi = buf; buf = ''; if (D.open) D.close(); clau = ''; pinta();
          var fd = new FormData(); fd.append('csrf', A.dataset.csrf); fd.append('rfid', codi);
          fetch('obpres.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
            if (d.error) { avis(d.error, true); return; } avis(d.msg); setTimeout(function () { location.reload(); }, 1500); }).catch(function () { avis(es ? 'No se ha podido fichar.' : "No s'ha pogut fitxar.", true); });
          return; }
        buf = ''; return; }
      if (ev.key.length !== 1) return;
      if (ara - t0 > 80) buf = ''; buf += ev.key; t0 = ara; }, true); })();
  document.getElementById('pClauK').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (k === 'X') { if (clau) { clau = ''; pinta(); } else D.close(); return; }
    if (k === 'OK') { envia(); return; }
    if (clau.length < 40) { clau += k; pinta(); } });
  document.addEventListener('keydown', function (ev) { if (!D.open) return; if (/^\d$/.test(ev.key)) { clau += ev.key; pinta(); } else if (ev.key === 'Enter') { ev.preventDefault(); envia(); } else if (ev.key === 'Backspace') { clau = clau.slice(0, -1); pinta(); } });
})();
</script>
<?php foot();
