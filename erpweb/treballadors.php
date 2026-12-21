<?php
// Treballadors (com FACWIN, Trabajador): fitxa amb pestanyes Dades, TPV, Oficina (correu i mapa de permisos) i TPV E-Mail.
// Mapa de permisos (el "semàfor"): una xifra per opció del menú, en l'ordre dels menús (menú i les seves opcions):
//   0 = hi pot entrar (verd), 1 = no hi pot entrar (vermell). Es guarda a trabajo.g_ac com FACWIN.
// Les contrasenyes de correu no es mostren mai: només es canvien si s'escriu una de nova.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
treb_taula();   // columnes g_clw i g_emps (2.109)
require_once __DIR__ . '/inc/incid.php'; incid_taules();   // 2.601: g_incid
try { if (!q1("SHOW COLUMNS FROM trabajo LIKE 'g_vser'")) ex('ALTER TABLE trabajo ADD COLUMN g_vser TINYINT NOT NULL DEFAULT 0'); } catch (Throwable $e) { error_log('erpweb g_vser: ' . $e->getMessage()); }
// 2.208 (l'usuari): targeta RFID del treballador (el lector la «escriu» com un teclat): fitxa sense posar la clau
// 2.230 (l'usuari): pestanya Accés Obrador
try { if (!q1("SHOW COLUMNS FROM trabajo LIKE 'g_acob'")) ex('ALTER TABLE trabajo ADD COLUMN g_acob VARCHAR(40) NULL'); } catch (Throwable $e) { error_log('erpweb g_acob: ' . $e->getMessage()); }
/** 2.747 (l'usuari: «Susan i Yolanda tenen en verd el que seria una dependenta; quan li diem que és caixera, els semàfors com aquestes dues»):
 *  el model de caixer/a = els semàfors (g_acc, g_acn, g_acob, g_incid) que tenen més caixers/es d'alta (Caixer/a marcat o Tipus Caixer/a),
 *  sense comptar el treballador $cod. Torna ['r' => columnes, 'noms' => qui els té] o null. */
// 2.751 (l'usuari: «una caixera és Caixa així, Oficina i Obrador en vermell» · «això de fitxa marcada no, ho has d'esborrar»):
// el semàfor de Caixa d'una caixera, el de la Yolanda a fleca360.com: TANCAR CAIXA (6), TIQUETS ANTERIORS (22) i DEVOLUCIONS (39) en verd.
// 2.848 (20/12/2026, l'usuari: «la ficha de la 142, para que queden todas así» · «son 4 iconos» · «anular encargos»): també ANUL·LAR ENCÀRRECS (30).
// 2.849 (l'usuari: «las lineas de credito solo lo puede hacer la encargada»): ANUL·LAR ENCÀRRECS té permís propi, el 40; el 30 (línies de crèdit i passar-se d'una oferta) és de l'encarregada.
const CAIXERA_ACC = 'NNNNNSNNNNNNNNNNNNNNNSNNNNNNNNNNNNNNNNSS';
// 2.221 (l'usuari): l'extern és d'un proveïdor (codi de proveed)
try { if (!q1("SHOW COLUMNS FROM trabajo LIKE 'g_prov'")) ex('ALTER TABLE trabajo ADD COLUMN g_prov INT NULL'); } catch (Throwable $e) { error_log('erpweb g_prov: ' . $e->getMessage()); }
try { if (!q1("SHOW COLUMNS FROM trabajo LIKE 'g_rfid'")) ex('ALTER TABLE trabajo ADD COLUMN g_rfid VARCHAR(40) NULL'); } catch (Throwable $e) { error_log('erpweb g_rfid: ' . $e->getMessage()); }

const CAMPS_TRAB = [
    'g_des' => ['t', 25], 'g_bmp' => ['t', 50], 'g_tpv' => ['b'], 'g_ob' => ['b'], 'g_ofi' => ['b'], 'g_alta' => ['d'], 'g_baja' => ['d'],
    // Dades
    'g_des1' => ['t', 40], 'g_dom' => ['t', 35], 'g_pob' => ['t', 25], 'g_cpo' => ['t', 5], 'g_cat' => ['t', 35], 'g_dni' => ['t', 12],
    'g_rfid' => ['t', 40],   // 2.208
    'g_prov' => ['k'],       // 2.221: proveïdor de l'extern
    'g_acob' => ['t', 40],   // 2.230: Accés Obrador ('1' = no, per botó)
    'g_correu' => ['t', 80],   // 2.550: e-mail personal, per activar la contrasenya
    'g_te1' => ['t', 12], 'g_te2' => ['t', 12], 'g_avis' => ['b'], 'g_iban' => ['t', 24], 'g_cenc' => ['k'], 'g_cen' => ['k'], 'g_com1' => ['t', 75], 'g_com2' => ['t', 75],
    // TPV
    'g_caj' => ['b'], 'g_tra' => ['l', [1, 2, 3, 4, 5]], 'g_preu' => ['m'],
    'g_hor1' => ['m'], 'g_hor2' => ['m'], 'g_hor3' => ['m'], 'g_hor4' => ['m'], 'g_hor5' => ['m'], 'g_hor6' => ['m'], 'g_hor7' => ['m'],
    'g_jore1' => ['t', 8], 'g_jors1' => ['t', 8], 'g_jore2' => ['t', 8], 'g_jors2' => ['t', 8], 'g_jore3' => ['t', 8], 'g_jors3' => ['t', 8], 'g_jore4' => ['t', 8], 'g_jors4' => ['t', 8],
    'g_jore5' => ['t', 8], 'g_jors5' => ['t', 8], 'g_jore6' => ['t', 8], 'g_jors6' => ['t', 8], 'g_jore7' => ['t', 8], 'g_jors7' => ['t', 8],
    // Oficina
    'g_ser' => ['t', 1], 'g_mail' => ['t', 50], 'g_smtp' => ['t', 50], 'g_port' => ['n'], 'g_cta' => ['t', 50], 'g_au' => ['b'], 'g_con' => ['b'], 'g_md' => ['b'], 'g_cco' => ['t', 50], 'g_vser' => ['b'],
    // TPV E-Mail
    'g_mail1' => ['t', 50], 'g_smtp1' => ['t', 50], 'g_pop' => ['t', 50], 'g_cta1' => ['t', 50], 'g_au1' => ['b'], 'g_ten' => ['n'], 'g_cc1' => ['t', 50], 'g_tmail' => ['t', 80],
];

$cod = (int)($_GET['c'] ?? 0); $nou = isset($_GET['nou']); $msg = ''; $err = '';

// ---- 2.117 (l'usuari: «poner una foto en los trabajadores»): foto de cada treballador, en una carpeta privada (fora de la web, com els PDF) ----
// (treb_dir_fotos() i treb_foto() són a inc/app.php: també les fa servir Treballadors / Usuaris actius)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['foto_pujar']) || isset($_POST['foto_treure']))) {
    csrf_check();
    try {
        if (!$cod || !q1('SELECT 1 x FROM trabajo WHERE g_cod = ?', [$cod])) throw new RuntimeException(t('Aquest treballador no existeix.'));
        if (isset($_POST['foto_treure'])) { @unlink(treb_foto($cod)); registre('treb_foto', "treure $cod"); json_out(['ok' => 1]); }
        $fl = $_FILES['foto'] ?? null;
        if (!$fl || ($fl['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$fl['tmp_name'])) throw new RuntimeException(t('No ha arribat la foto.'));
        if ((int)$fl['size'] > 8 * 1024 * 1024) throw new RuntimeException(t('La foto és massa gran.'));
        $info = @getimagesize((string)$fl['tmp_name']);
        if (($info['mime'] ?? '') !== 'image/jpeg') throw new RuntimeException(t('El fitxer no és una foto.'));   // el navegador ja l'envia en JPEG i reduïda
        $dir = treb_dir_fotos(); if (!is_dir($dir) && !@mkdir($dir, 0750, true)) throw new RuntimeException(t('No s\'ha pogut crear la carpeta de les fotos.'));
        if (!move_uploaded_file((string)$fl['tmp_name'], treb_foto($cod))) throw new RuntimeException(t('No s\'ha pogut desar la foto.'));
        registre('treb_foto', "posar $cod");
        json_out(['ok' => 1, 'url' => 'foto_treb.php?c=' . $cod . '&t=' . time()]);
    } catch (Throwable $e) { error_log('erpweb treb foto: ' . $e->getMessage()); json_out(['error' => $e->getMessage()], 400); }
}

// ---- 2.233 (l'usuari): HISTORIAL de la persona (pestanya Historial): documents (contracte, baixes laborals...) amb títol, data i 1 o més papers (PDF o foto).
//      Es desen de seguida (sense Desar), a la carpeta privada: <carpeta dels treballadors>/docs/<codi>/<id>_<n>.<ext>
function treb_docs_dir(int $c): string { return treb_dir_fotos() . '/docs/' . $c; }
function treb_doc_fitxers(int $c, int $id): array { $l = glob(treb_docs_dir($c) . '/' . $id . '_*.*') ?: []; natsort($l); return array_values($l); }
try { ex('CREATE TABLE IF NOT EXISTS treb_docs (id INT NOT NULL AUTO_INCREMENT, g_cod INT NOT NULL, titol VARCHAR(80) NOT NULL, data DATE NULL, creat DATETIME NULL, usuari VARCHAR(40) NULL, PRIMARY KEY (id), KEY (g_cod)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'); } catch (Throwable $e) { error_log('erpweb treb_docs: ' . $e->getMessage()); }
// veure un paper
if (isset($_GET['doc'])) {
    $r = q1('SELECT * FROM treb_docs WHERE id = ?', [(int)$_GET['doc']]); $l = $r ? treb_doc_fitxers((int)$r['g_cod'], (int)$r['id']) : [];
    $fit = $l[max(0, (int)($_GET['n'] ?? 1) - 1)] ?? null; if (!$fit || !is_file($fit)) { http_response_code(404); exit; }
    $ext = strtolower(pathinfo($fit, PATHINFO_EXTENSION)); $ct = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'][$ext] ?? 'application/octet-stream';
    header('Content-Type: ' . $ct); header('Content-Length: ' . filesize($fit)); header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', (string)$r['titol']) . '_' . basename($fit) . '"'); header('Cache-Control: private, max-age=600');
    readfile($fit); exit;
}
// 2.550: número per activar la contrasenya, fet per l'encarregat (val 24 hores i una sola vegada)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['act_codi'])) {
    csrf_check(); require_once __DIR__ . '/inc/activacio.php';
    try {
        $w = q1('SELECT * FROM trabajo WHERE g_cod = ?', [$cod]); if (!$w) throw new RuntimeException(t('Aquest treballador no existeix.'));
        if (!treb_actiu($w)) throw new RuntimeException(t('Aquest treballador està de baixa.'));
        if (!empty($w['g_vser']) && !veu_serie()) throw new RuntimeException(t('No pots canviar la clau d\'aquest treballador.'));
        if (act_dni((string)$w['g_dni']) === '' || (act_tel((string)$w['g_te1']) === '' && act_tel((string)$w['g_te2']) === '')) throw new RuntimeException(t('Falta el DNI o el telèfon a la fitxa. Posa\'ls, desa i torna-ho a provar.'));
        $n = act_codi_fes($cod, 'O'); registre('activacio', "número fet a l'Oficina per al treballador $cod");
        json_out(['codi' => $n, 'nom' => trim((string)$w['g_des']), 'txt' => t('Dona-li aquest número. Amb el mòbil ha d\'entrar a:'), 'adr' => act_adreca(), 'val' => t('Hi posa el DNI, el telèfon i aquest número, i tria la contrasenya. Val 24 hores i una sola vegada.')]);
    } catch (Throwable $e) { error_log('erpweb activacio: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400); }
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['doc_accio'])) {
    csrf_check();
    try {
        if (!$cod || !q1('SELECT 1 x FROM trabajo WHERE g_cod = ?', [$cod])) throw new RuntimeException(t('Aquest treballador no existeix.'));
        $acc = (string)$_POST['doc_accio']; $id = (int)($_POST['doc_id'] ?? 0);
        if ($acc === 'esborrar') {
            if (!$id || !q1('SELECT 1 x FROM treb_docs WHERE id = ? AND g_cod = ?', [$id, $cod])) throw new RuntimeException(t('Aquest document no existeix.'));
            foreach (treb_doc_fitxers($cod, $id) as $x) @unlink($x);
            ex('DELETE FROM treb_docs WHERE id = ?', [$id]); registre('treb_doc', "esborrar $cod/$id"); json_out(['ok' => 1]);
        }
        // pujar un paper: el primer crea el document (títol i data); els següents s'hi afegeixen
        $fl = $_FILES['paper'] ?? null;
        if (!$fl || ($fl['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$fl['tmp_name']))
            throw new RuntimeException(in_array((int)($fl['error'] ?? 0), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? t('El document és massa gran per al servidor.') : t('No ha arribat el document.'));
        if ((int)$fl['size'] > 5 * 1024 * 1024) throw new RuntimeException(t('El document és massa gran: com a molt 5 MB.'));   // 2.234 (l'usuari): màx. 5 MB
        $cap = (string)file_get_contents((string)$fl['tmp_name'], false, null, 0, 8);
        $ext = str_starts_with($cap, '%PDF') ? 'pdf' : (str_starts_with($cap, "\xFF\xD8\xFF") ? 'jpg' : (str_starts_with($cap, "\x89PNG") ? 'png' : ''));
        if ($ext === '') throw new RuntimeException(t('Només PDF o fotos (JPG, PNG).'));
        if (!$id) {
            $tit = trim((string)($_POST['titol'] ?? '')); if ($tit === '') throw new RuntimeException(t('Posa el títol del document.'));
            $dat = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['data'] ?? '')) ? $_POST['data'] : date('Y-m-d');
            ex('INSERT INTO treb_docs (g_cod, titol, data, creat, usuari) VALUES (?,?,?,NOW(),?)', [$cod, mb_substr($tit, 0, 80), $dat, mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40)]);
            $id = (int)db()->lastInsertId();
        } elseif (!q1('SELECT 1 x FROM treb_docs WHERE id = ? AND g_cod = ?', [$id, $cod])) throw new RuntimeException(t('Aquest document no existeix.'));
        $dir = treb_docs_dir($cod); if (!is_dir($dir) && !@mkdir($dir, 0750, true)) throw new RuntimeException(t('No s\'ha pogut crear la carpeta dels documents.'));
        $n = 1; foreach (treb_doc_fitxers($cod, $id) as $x) $n = max($n, (int)preg_replace('/^\d+_(\d+)\..*$/', '$1', basename($x)) + 1);
        if (!move_uploaded_file((string)$fl['tmp_name'], $dir . '/' . $id . '_' . $n . '.' . $ext)) throw new RuntimeException(t('No s\'ha pogut desar el document.'));
        registre('treb_doc', "pujar $cod/$id/$n");
        json_out(['ok' => 1, 'id' => $id, 'n' => $n]);
    } catch (Throwable $e) { error_log('erpweb treb doc: ' . $e->getMessage()); json_out(['error' => $e->getMessage()], 400); }
}

// 2.663 (11/12/2026, l'usuari: «tendría de haber un botón de probar la cuenta cuando la ponemos en el trabajador»): pestanya Oficina ›
// «Provar el compte». Envia un correu de prova AL MATEIX COMPTE amb el que hi ha escrit a la pantalla (encara que no s'hagi desat).
// Password en blanc = el desat, però només amb el mateix servidor i compte (2.548: la contrasenya desada no va a un servidor nou).
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['accio'] ?? '') === 'provar_correu') {
    csrf_check();
    try {
        $v = $cod > 0 ? (q1('SELECT g_smtp, g_port, g_cta, g_pw FROM trabajo WHERE g_cod = ?', [$cod]) ?: []) : [];
        $host = trim((string)($_POST['g_smtp'] ?? '')); $port = (int)($_POST['g_port'] ?? 0); $cta = trim((string)($_POST['g_cta'] ?? '')); $pw = (string)($_POST['g_pw'] ?? '');
        if ($host === '' || $cta === '') throw new RuntimeException(t('Posa el servidor SMTP i el compte.'));
        if ($pw === '') {
            if (seg_canvi_servidor(['host' => $v['g_smtp'] ?? '', 'puerto' => $v['g_port'] ?? '', 'usuario' => $v['g_cta'] ?? '', 'clave' => $v['g_pw'] ?? ''], ['host' => $host, 'puerto' => $port, 'usuario' => $cta]))
                throw new RuntimeException(t('Has canviat el servidor o el compte del correu: torna a escriure el Password.'));
            $pw = (string)($v['g_pw'] ?? '');
        }
        $mail = trim((string)($_POST['g_mail'] ?? ''));
        $de = filter_var($mail, FILTER_VALIDATE_EMAIL) ? $mail : $cta;
        if (!filter_var($de, FILTER_VALIDATE_EMAIL)) throw new RuntimeException(t('Posa l\'E-Mail (o un compte que sigui una adreça de correu).'));
        require_once __DIR__ . '/inc/smtp.php';
        $emp = ficha_empresa() ?? []; $nomDe = mb_encode_mimeheader((string)($emp['em_nom'] ?? 'fleca360'), 'UTF-8');
        $tit = t('Prova del correu de fleca360');
        $cap = 'Date: ' . date('r') . "\r\nFrom: $nomDe <$de>\r\nTo: <$de>\r\nSubject: " . mb_encode_mimeheader($tit, 'UTF-8') . "\r\nMessage-ID: <" . bin2hex(random_bytes(12)) . '@' . (explode('@', $de)[1] ?? 'fleca360.com') . ">\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
        $e = smtp_envia($host, $port, $cta, $pw, $de, [$de], $cap, $tit . "\r\n\r\n" . t('Si llegeixes això, el compte de correu funciona: les factures i els llistats sortiran per aquí.') . "\r\n", (string)($_POST['g_au'] ?? '1') !== '0');
        registre('treb_provar_correu', $cod . ' ' . $host . ($e === '' ? ' OK' : ' ERROR'));
        if ($e !== '') json_out(['error' => t('No funciona.') . ' ' . $e]);
        json_out(['ok' => 1, 'msg' => sprintf(t('Funciona: s\'ha enviat un correu de prova a %s. Mira que hi hagi arribat.'), $de)]);
    } catch (Throwable $e) { json_out(['error' => $e->getMessage()]); }
}

// 2.850 (20/12/2026, l'usuari: «puedes poner a todas las caixeras como las de Manlleu, con esos verdes»): la plantilla Caixer/a (CAIXERA_ACC a la
// Caixa, Oficina i Obrador en vermell, com en desar la fitxa) a totes de cop. Es veu la llista abans, cal la contrasenya de qui ho fa i es pot
// tornar enrere (treb_cx_copia guarda com estaven). Els administradors (g_vser) no hi surten.
if (isset($_GET['caixeres'])) {
    ex('CREATE TABLE IF NOT EXISTS treb_cx_copia (id INT NOT NULL AUTO_INCREMENT, creat DATETIME NOT NULL, usuari VARCHAR(40) NULL, files MEDIUMTEXT NOT NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    require_once __DIR__ . '/inc/trebpres.php'; treb_taula(); $tb = treb_botigues();
    $aEnt = []; try { foreach (q('SELECT DISTINCT g_cod FROM t13ten') as $x) $aEnt[(int)$x['g_cod']] = true; } catch (Throwable $e) {}
    $llegeix = function () use ($aEnt) { $o = []; $ab = [];   // sense permisos a la fitxa, els que té a la botiga (com la pestanya Accés Caixa)
        try { foreach (q("SELECT g_cod, MAX(g_acc) g_acc FROM t13tra WHERE COALESCE(g_acc, '') <> '' GROUP BY g_cod") as $x) $ab[(int)$x['g_cod']] = (string)$x['g_acc']; } catch (Throwable $e) {}
        foreach (q('SELECT * FROM trabajo WHERE g_tra = 1 ORDER BY g_des, g_cod') as $w) { $c = (int)$w['g_cod'];
            if (!treb_actiu($w) || !empty($w['g_vser']) || (empty($w['g_caj']) && !isset($aEnt[$c]))) continue;
            if (trim((string)$w['g_acc']) === '') $w['g_acc'] = $ab[$c] ?? null;
            $o[$c] = $w; }
        return $o; };
    $okC = ''; $errC = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        try {
            if (freno_bloqueado('esb')) throw new RuntimeException(t('Massa intents. Espera 15 minuts.'));
            if (!clau_operador((string)($_POST['clau'] ?? ''))) { freno_fallo('esb'); usleep(600000); throw new RuntimeException(t('Contrasenya incorrecta: no s\'ha fet cap canvi.')); }
            freno_ok('esb');
            if (isset($_POST['cx_enrere'])) {
                $cp = q1('SELECT * FROM treb_cx_copia ORDER BY id DESC LIMIT 1'); if (!$cp) throw new RuntimeException(t('No hi ha res per tornar enrere.'));
                $n = 0; db()->beginTransaction();
                foreach ((array)json_decode((string)$cp['files'], true) as $v) { ex('UPDATE trabajo SET g_acc = ?, g_acn = ?, g_acob = ? WHERE g_cod = ?', [$v['g_acc'], $v['g_acn'], $v['g_acob'], (int)$v['g_cod']]); $n++; }
                ex('DELETE FROM treb_cx_copia WHERE id = ?', [(int)$cp['id']]); db()->commit();
                registre('treb_caixeres', "tornar enrere: $n"); $okC = sprintf(t('Fet: %d treballadors tornen a estar com abans.'), $n);
            } else {
                $tots = $llegeix(); $sel = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['cx'] ?? [])), fn($c) => isset($tots[$c]))));
                if (!$sel) throw new RuntimeException(t('No n\'hi ha cap de marcada.'));
                $totes = []; foreach (sem_nodes() as $nd) if ($nd['p']) $totes[$nd['p']] = true;
                $acn = json_encode(array_keys($totes), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); $acob = str_repeat('1', count(BOTONS_OBRADOR));
                $cp = array_map(fn($c) => ['g_cod' => $c, 'g_acc' => $tots[$c]['g_acc'], 'g_acn' => $tots[$c]['g_acn'] ?? null, 'g_acob' => $tots[$c]['g_acob'] ?? null], $sel);
                db()->beginTransaction();
                ex('INSERT INTO treb_cx_copia (creat, usuari, files) VALUES (?, ?, ?)', [date('Y-m-d H:i:s'), mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40), json_encode($cp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                foreach ($sel as $c) ex('UPDATE trabajo SET g_acc = ?, g_acn = ?, g_acob = ? WHERE g_cod = ?', [CAIXERA_ACC, $acn, $acob, $c]);
                db()->commit();
                registre('treb_caixeres', 'plantilla a ' . count($sel) . ': ' . implode(',', $sel)); $okC = sprintf(t('Fet: %d caixeres tenen la plantilla.'), count($sel));
            }
        } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb treb caixeres: ' . $e->getMessage()); $errC = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
    }
    $l = $llegeix(); $cpU = q1('SELECT creat FROM treb_cx_copia ORDER BY id DESC LIMIT 1');
    head('Plantilla de caixera a totes');
    finestra('Plantilla de caixera a totes', 'clients', [['sortir', 'Sortir', 'href:treballadors.php']], ($okC !== '' ? '<span class="okmsg" role="status">' . h($okC) . '</span>' : '') . ($errC !== '' ? '<span class="err" role="alert">' . h($errC) . '</span>' : ''));
    ?>
<form method="post" action="treballadors.php?caixeres=1" id="cxF" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<p style="margin:4px 0;color:#000"><b><?= h(t('A la Caixa, en verd només')) ?>:</b> 🟢 TANCAR CAIXA · 🟢 TIQUETS ANTERIORS · 🟢 DEVOLUCIONS · 🟢 ANUL·LAR ENCÀRRECS. <?= h(t('La resta de la Caixa, l\'Oficina i l\'Obrador, en vermell.')) ?></p>
<p class="mut" style="margin:4px 0"><?= h(t('Treu la marca de les que siguin encarregades: si no, perdrien els seus permisos. Les que tenen Oficina o Obrador surten sense marcar.')) ?></p>
<p style="margin:6px 0;display:flex;gap:8px;flex-wrap:wrap;align-items:center"><button type="button" class="cxb" data-t="1">☑ <?= h(t('Totes')) ?></button><button type="button" class="cxb" data-t="0">☐ <?= h(t('Cap')) ?></button>
 <label style="font-weight:700;color:#000"><?= h(t('La teva contrasenya')) ?> <input name="clau" type="text" class="pwd" inputmode="numeric" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore required style="width:12ch"></label>
 <button name="cx_posa" value="1" class="cxb cxok">✔ <?= h(t('POSAR-LA A LES MARCADES')) ?> (<span id="cxN">0</span>)</button>
 <?php if ($cpU): ?><button name="cx_enrere" value="1" class="cxb">↩ <?= h(t('Tornar enrere l\'última vegada')) ?> (<?= h(date('d/m H:i', strtotime((string)$cpU['creat']))) ?>)</button><?php endif; ?></p>
<div class="rej" style="max-height:62vh"><table id="cxT"><thead><tr><th></th><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Nom')) ?></th><th><?= h(t('Botiga')) ?></th><th><?= h(t('Oficina')) ?> / <?= h(t('Obrador')) ?></th><th><?= h(t('Ara')) ?></th></tr></thead><tbody>
<?php foreach ($l as $c => $w) {
    $ac = str_pad(substr(strtoupper(trim((string)$w['g_acc'])), 0, 40), 40, 'N'); $ja = $ac === CAIXERA_ACC; $nv = substr_count($ac, 'S');
    $oo = implode(' · ', array_filter([!empty($w['g_ofi']) ? t('Oficina') : '', !empty($w['g_ob']) ? t('Obrador') : '']));
    echo '<tr><td><input type="checkbox" name="cx[]" value="' . $c . '"' . ($oo === '' ? ' checked' : '') . ' style="width:22px;height:22px" aria-label="' . h((string)$w['g_des']) . '"></td><td class="n">' . $c . '</td><td><b>' . h(trim((string)$w['g_des'])) . '</b></td><td>'
       . h(implode(' · ', array_map(fn($k) => $k . ' ' . ($tb['noms'][$k] ?? ''), array_keys($tb['de'][$c] ?? [])))) . '</td><td>' . h($oo) . '</td><td>' . ($ja ? '✔ ' . h(t('ja la té')) : '🟢 ' . $nv . ' ' . h(t('en verd'))) . ($nv > 10 ? ' <b style="background:#ffe0a3;color:#000;padding:0 6px;border-radius:6px">' . h(t('encarregada?')) . '</b>' : '') . '</td></tr>';
} if (!$l) echo '<tr><td colspan="6">' . h(t('No hi ha cap treballador de Tipus Caixer/a.')) . '</td></tr>'; ?>
</tbody></table></div></form>
<style>#cxF .cxb{color:#000;background:#fff;border:2px solid #9aa;border-radius:8px;padding:7px 14px;font-weight:700;cursor:pointer}#cxF .cxok{background:#c8e9cb;border-color:#2e7d32}#cxT tbody tr{cursor:pointer}#cxT td{color:#000}</style>
<script>(function () { var T = document.getElementById('cxT'), N = document.getElementById('cxN'), cs = function () { return [].slice.call(T.querySelectorAll('input[name="cx[]"]')); };
  var compta = function () { N.textContent = cs().filter(function (x) { return x.checked; }).length; }; compta(); T.addEventListener('change', compta);
  T.addEventListener('click', function (ev) { if (ev.target.tagName === 'INPUT') return; var r = ev.target.closest('tbody tr'), c = r && r.querySelector('input'); if (c) { c.checked = !c.checked; compta(); } });
  document.querySelectorAll('#cxF [data-t]').forEach(function (b) { b.addEventListener('click', function () { cs().forEach(function (x) { x.checked = b.dataset.t === '1'; }); compta(); }); }); })();</script>
<?php finestra_fi(); foot(); exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        // 2.231 (l'usuari): la X de dalt esborra el treballador, amb contrasenya (d'un administrador o la llau mestra)
        if (($_POST['accio'] ?? '') === 'esborrar' && $cod > 0) {
            $cla = trim((string)($_POST['clau_adm'] ?? ''));
            if ($cla === '') throw new RuntimeException('Per esborrar un treballador cal la contrasenya d\'un administrador.');
            if (freno_bloqueado('cod') && !es_maestra($cla)) throw new RuntimeException('Massa intents. Espera 15 minuts o escriu la llave mestra.');
            $qui = es_maestra($cla) ? 'llau mestra' : '';
            if ($qui === '') foreach (q("SELECT g_cod, g_des, g_cla FROM trabajo WHERE COALESCE(g_vser, 0) = 1 AND (g_baja IS NULL OR g_baja > CURDATE()) AND TRIM(COALESCE(g_cla, '')) <> ''") as $w)
                if (seg_clau_igual((string)$w['g_cla'], $cla)) { $qui = $w['g_cod'] . ' ' . trim((string)$w['g_des']); break; }
            if ($qui === '') { freno_fallo('cod'); usleep(600000); throw new RuntimeException('Contrasenya incorrecta o sense permís d\'administrador.'); }
            freno_ok('cod');
            // el registre de jornada s'ha de guardar 4 anys: si té fitxatges d'aquests anys, no s'esborra (posa-li la data de baixa)
            $des4 = date('Y-m-d', strtotime('-4 years')); $te = false;
            foreach (['t60pres', 'jornadap', 'jornada'] as $tb) { try { if (q1("SELECT 1 x FROM $tb WHERE g_cod = ? AND g_fec >= ? LIMIT 1", [$cod, $des4])) { $te = true; break; } } catch (Throwable $e) {} }
            if ($te) throw new RuntimeException('Aquest treballador té fitxatges dels últims 4 anys i el registre de jornada s\'ha de guardar: no es pot esborrar. Posa-li la Data Baixa.');
            ex('DELETE FROM trabajo WHERE g_cod = ?', [$cod]);
            if (is_file(treb_foto($cod))) @unlink(treb_foto($cod));
            registre('treballador', "esborrar $cod ($qui)");
            header('Location: treballadors.php?esb=' . $cod); exit;
        }
        if (isset($_POST['alta'])) {
            $nc = trim((string)($_POST['nou_cod'] ?? ''));
            $nc = $nc === '' ? (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 m FROM trabajo')['m'] ?? 1) : (int)$nc;
            if ($nc < 1) throw new RuntimeException('Codi no vàlid.');
            if (q1('SELECT 1 x FROM trabajo WHERE g_cod = ?', [$nc])) throw new RuntimeException("Ja hi ha un treballador amb el codi $nc.");
            $nom = trim((string)($_POST['g_des'] ?? '')); if ($nom === '') throw new RuntimeException('Posa el nom.');
            ex("INSERT INTO trabajo (g_cod, g_des, g_alta, g_tra, g_ofi, g_ac, g_ser) VALUES (?,?,?,1,1,?,'A')", [$nc, mb_substr($nom, 0, 25), date('Y-m-d'), str_repeat('0', 200)]);
            header('Location: treballadors.php?c=' . $nc . '&alta=1'); exit;
        }
        if (isset($_POST['desar'])) {
            if (!q1('SELECT 1 x FROM trabajo WHERE g_cod = ?', [$cod])) throw new RuntimeException('Aquest treballador no existeix.');
            db()->beginTransaction();
            $priv = veu_serie();                                                 // permís de privacitat (filtre de sèrie i claus)
            $campsT = CAMPS_TRAB; if (!$priv) unset($campsT['g_vser']);          // sense permís no es pot donar ni treure
            // 2.208: la targeta RFID no pot ser de dos treballadors
            $_POST['g_rfid'] = strtoupper(trim(preg_replace('/\s+/', '', (string)($_POST['g_rfid'] ?? ''))));
            if ($_POST['g_rfid'] !== '' && ($alt = q1('SELECT g_cod, g_des FROM trabajo WHERE UPPER(g_rfid) = ? AND g_cod <> ? LIMIT 1', [$_POST['g_rfid'], $cod])))
                throw new RuntimeException('Aquesta targeta RFID ja és del treballador ' . $alt['g_cod'] . ' ' . trim((string)$alt['g_des']) . '.');
            // 2.548: la targeta fa de clau (sense el permís no es canvia la d'un administrador) i la contrasenya del correu guardada no va a un servidor nou
            $vellT = q1('SELECT * FROM trabajo WHERE g_cod = ?', [$cod]) ?: [];
            if (!$priv && !empty($vellT['g_vser']) && $_POST['g_rfid'] !== strtoupper(trim((string)($vellT['g_rfid'] ?? '')))) throw new RuntimeException('No pots canviar la targeta d\'aquest treballador.');
            if ((string)($_POST['g_pw'] ?? '') === '' && isset($_POST['g_smtp']) && seg_canvi_servidor(['host' => $vellT['g_smtp'] ?? '', 'puerto' => $vellT['g_port'] ?? '', 'usuario' => $vellT['g_cta'] ?? '', 'clave' => $vellT['g_pw'] ?? ''], ['host' => $_POST['g_smtp'], 'puerto' => $_POST['g_port'] ?? '', 'usuario' => $_POST['g_cta'] ?? '']))
                throw new RuntimeException('Has canviat el servidor o el compte del correu: torna a escriure el Password.');
            // 2.550: a aquest e-mail hi arriba el número per fer-se una contrasenya nova
            $_POST['g_correu'] = trim((string)($_POST['g_correu'] ?? ($vellT['g_correu'] ?? '')));
            if ($_POST['g_correu'] !== '' && !filter_var($_POST['g_correu'], FILTER_VALIDATE_EMAIL)) throw new RuntimeException('L\'e-mail personal no és correcte.');
            if (!$priv && !empty($vellT['g_vser']) && $_POST['g_correu'] !== trim((string)($vellT['g_correu'] ?? ''))) throw new RuntimeException('No pots canviar l\'e-mail personal d\'aquest treballador.');
            // 2.221 (l'usuari): «si no tiene proveedor el extern no se puede grabar»
            if ((string)($_POST['g_tra'] ?? '') === '4') {
                $pv = (int)trim((string)($_POST['g_prov'] ?? ''));
                if ($pv <= 0) throw new RuntimeException('És Extern: posa el proveïdor (F2 o la lupa per cercar-lo).');
                if (!q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$pv])) throw new RuntimeException("No hi ha cap proveïdor amb el codi $pv.");
            }
            f_guardar('trabajo', $campsT, 'g_cod = ?', [$cod]);
            // 2.109 (l'usuari): empreses on pot entrar (codis separats per comes; buit = totes). Han d'existir.
            if (array_key_exists('g_emps', $_POST)) {
                $le = emps_llista((string)$_POST['g_emps']);
                foreach ($le as $e) if (!q1('SELECT 1 x FROM empresa WHERE em_cod = ? LIMIT 1', [$e])) throw new RuntimeException("No hi ha cap empresa amb el codi $e.");
                treb_taula(); ex('UPDATE trabajo SET g_emps = ? WHERE g_cod = ?', [$le ? mb_substr(implode(',', $le), 0, 60) : null, $cod]);
                if ((int)($_SESSION['treb'] ?? 0) === $cod) unset($_SESSION['emps']);   // si és ell mateix, val ara
            }
            // Clau d'entrada: només es desa si se n'escriu una; sense el permís no es pot canviar la d'un treballador que el tingui
            $cla = trim((string)($_POST['g_cla'] ?? ''));
            if ($cla !== '' && !seg_clau_igual((string)($vellT['g_cla'] ?? ''), $cla)) {   // només si canvia
                if (!$priv && !empty(q1('SELECT g_vser FROM trabajo WHERE g_cod = ?', [$cod])['g_vser'])) throw new RuntimeException('No pots canviar la clau d\'aquest treballador.');
                if (!preg_match('/^\d{4,7}$/', $cla)) throw new RuntimeException('La clau ha de ser de números, de 4 a 7 xifres.');   // 1.41: 4 a 7 (la llave maestra, 8 o més)   // l'única contrasenya: TPV, Oficina, obrador i presència
                ex('UPDATE trabajo SET g_cla = ? WHERE g_cod = ?', [treb_claus_estat() === 'xifrades' ? seg_clau_fes($cla) : mb_substr($cla, 0, 10), $cod]);
            }
            // Mapa del que pot fer a la botiga (permisos del TPV, g_acc: 38 lletres S/N)
            $gacc = strtoupper((string)($_POST['g_acc'] ?? ''));
            if (preg_match('/^[SN]{40}$/', $gacc)) ex('UPDATE trabajo SET g_acc = ? WHERE g_cod = ?', [$gacc, $cod]);
            // 2.745: botigues on surt a l'entrada de la Caixa (t13ten, com la pestanya Caixer/a de Botigues). Sense Tenda, a cap.
            if (!empty($_POST['tbots_vist'])) {
                $bs = empty($_POST['g_tpv']) ? [] : array_values(array_unique(array_filter(array_map('intval', (array)($_POST['tbots'] ?? [])), fn($x) => $x > 0)));
                $ja = []; foreach (q('SELECT g_tie FROM t13ten WHERE g_cod = ?', [$cod]) as $x) $ja[(int)$x['g_tie']] = true;
                foreach ($ja as $tie => $_) if (!in_array($tie, $bs, true)) ex('DELETE FROM t13ten WHERE g_cod = ? AND g_tie = ?', [$cod, $tie]);
                foreach ($bs as $tie) if (!isset($ja[$tie]) && q1('SELECT em_cod FROM t49ten WHERE em_cod = ?', [$tie])) ex('INSERT INTO t13ten (g_cod, g_tie) VALUES (?, ?)', [$cod, $tie]);
            }
            // (21/11/2026) Ja no hi ha contrasenya de l'Oficina a part: si n'hi havia, es treu
            treb_taula(); ex('UPDATE trabajo SET g_clw = NULL WHERE g_cod = ? AND g_clw IS NOT NULL', [$cod]);
            // permisos: una xifra 0/1 per node
            // 2.675: les opcions del menú en vermell (només pàgines que hi són); g_ac (el semàfor de FACWIN, per posició) ja no es toca
            if (isset($_POST['g_acn'])) {
                $bones = []; foreach (sem_nodes() as $nd) if ($nd['p']) $bones[$nd['p']] = true;
                $l = json_decode((string)$_POST['g_acn'], true); $vm = [];
                if (is_array($l)) foreach ($l as $p) if (is_string($p) && isset($bones[$p])) $vm[$p] = true;
                treb_taula(); ex('UPDATE trabajo SET g_acn = ? WHERE g_cod = ?', [json_encode(array_keys($vm), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $cod]);
            }
            // 2.601: Incidències (última línia del semàfor): columna pròpia, que les posicions de g_ac no es poden moure
            if (in_array($_POST['g_incid'] ?? '', ['0', '1'], true)) ex('UPDATE trabajo SET g_incid = ? WHERE g_cod = ?', [(int)$_POST['g_incid'], $cod]);
            // 2.747: s'ha marcat Caixer/a i s'ha dit que sí → els semàfors (Caixa, Oficina, Obrador, incidències) com el model de caixer/a
            if (!empty($_POST['model_caixer'])) {
                // 2.751: s'ha marcat Caixer/a → la Caixa ja ve posada (CAIXERA_ACC, al formulari); l'Oficina tota en vermell (totes les
                // línies del menú a g_acn) i l'Obrador tot en vermell ('1' a cada botó)
                $totes = []; foreach (sem_nodes() as $nd) if ($nd['p']) $totes[$nd['p']] = true;
                treb_taula(); ex('UPDATE trabajo SET g_acn = ? WHERE g_cod = ?', [json_encode(array_keys($totes), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $cod]);
                ex('UPDATE trabajo SET g_acob = ? WHERE g_cod = ?', [str_repeat('1', count(BOTONS_OBRADOR)), $cod]);
            }
            // contrasenyes: només si se n'escriu una de nova
            foreach (['g_pw', 'g_pw1'] as $c) { $v = (string)($_POST[$c] ?? ''); if ($v !== '' && !$priv && !empty(q1('SELECT g_vser FROM trabajo WHERE g_cod = ?', [$cod])['g_vser'])) throw new RuntimeException('No pots canviar la clau d\'aquest treballador.'); if ($v !== '') ex("UPDATE trabajo SET `$c` = ? WHERE g_cod = ?", [mb_substr($v, 0, 50), $cod]); }
            db()->commit();
            $msg = 'Treballador desat.';
        }
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb treballadors: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['alta'])) $msg = 'Treballador donat d\'alta: completa la fitxa i desa.';
if (isset($_GET['esb'])) $msg = 'Treballador esborrat.';
$f = [];
// Com els albarans i les altres fitxes (21/11/2026): s'entra en blanc amb el cursor al Codi; codi existent = modificar, codi nou = alta
if (!$nou && $cod) {
    $f = q1('SELECT * FROM trabajo WHERE g_cod = ?', [$cod]) ?? [];
    if (!$f) { $nou = true; if (!$msg && !$err) $msg = "Treballador nou $cod: posa el nom i desa."; }
}
$ant = $f ? (q1('SELECT MAX(g_cod) c FROM trabajo WHERE g_cod < ?', [$cod])['c'] ?? null) : null;
$seg = q1('SELECT MIN(g_cod) c FROM trabajo WHERE g_cod > ?', [$f ? $cod : 0])['c'] ?? null;

head('Treballadors');
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
finestra('Treballadors', 'clients', array_values(array_filter([
    // 2.231 (l'usuari): fora el PDF, la lupa, el llistat i el +; la X esborra (amb contrasenya)
    web_real() ? null : ['obrir', 'Usuaris i claus (proves)', veu_serie() ? 'href:treb_claus.php' : null], ['esborrar', 'Esborrar el treballador (amb contrasenya)', (!$nou && $f) ? 'id:besb' : null],
    ['desar', 'Desar (Ctrl+S)', $nou ? 'submit:alta' : 'submit:desar'],
    ['imprimir', 'Imprimir: fitxa o llistat, de treballador a treballador (pantalla o impressora)', 'id:btimp'],   // 2.232 (l'usuari)
    // 22/11/2026: només l'administrador. 25/11/2026 (l'usuari): icona d'usuaris actius a dalt, amb Botiga / Oficina / Obrador
    // 25/11/2026: «Treballadors actius» per a tothom qui és aquí (abans només l'administrador i no sortia); «Usuaris actius» (aparell i IP), només l'administrador
    '|', ['treb_actius', 'Treballadors actius: on són i a quina hora han entrat', 'href:actius.php?v=treb&de=treballadors'],
    // 2.220 (l'usuari): el Llibre registre de jornada i els Conceptes de jornada, aquí (abans al menú Empresa)
    ['llibre_jornada', 'Llibre registre de jornada', 'href:registre_jornada.php'], ['concepte_jornada', 'Conceptes de jornada', 'href:concepte_jornada.php'],
    ['incid_treb', 'Incidències (treballador, client, proveïdor, tenda, oficina)', 'href:avisos_inc.php?treb=1'],   // 2.224 es_administrador() ? ['clients', 'Usuaris actius (Botiga / Oficina / Obrador)', 'href:actius.php?de=treballadors'] : null,
    ['sortir', 'Sortir', 'href:inici.php'],
])), $avis);
finestra_cerca('Cercar treballador', 'api.php?f=treballadors', 'treballadors.php?c=', 'Codi o nom...');
$hhmm = fn($v) => $v ? substr((string)$v, 0, 5) : '';
?>
<?php if ($nou): ?>
<form method="post" id="fitxa" class="fitxa" action="treballadors.php?nou=1"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="ccap"><div class="col">
  <?php // 2.209 (l'usuari): el codi ja surt amb el número següent (consecutiu); es pot canviar per un altre que no existeixi
        $seguent = $cod ?: (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 m FROM trabajo')['m'] ?? 1); ?>
  <label class="c"><span><?= h(t('Codi')) ?></span><input name="nou_cod" inputmode="numeric" class="n" style="width:9ch" value="<?= (int)$seguent ?>" title="<?= h(t('Número consecutiu: el pots canviar per un altre')) ?>"></label>
  <label class="c"><span><?= h(t('Nom')) ?></span><input name="g_des" maxlength="25" required style="width:30ch" autofocus></label>
</div></div></form>
<?php else: ?>
<form method="post" id="fitxa" class="fitxa" action="treballadors.php?c=<?= $cod ?>" data-url-nou="treballadors.php"autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="ccap">
 <div class="col">
  <div class="fila"><label class="c"><span><?= h(t('Codi')) ?></span><input id="codi" value="<?= $f ? (int)$f['g_cod'] : '' ?>" class="n" style="width:8ch" data-anar="treballadors.php?c=" data-nou-url="treballadors.php?nou=1" title="<?= h(t('Escriu un codi i prem Enter')) ?>"<?= $f ? '' : ' autofocus' ?>></label>
   <button type="button" class="binf" onclick="document.getElementById('tInf').hidden=false" title="<?= h(t('Com funciona aquesta pantalla')) ?>">INF</button>
<?php if ($f): ?>
   <span class="blau"><?= h(t('Treballadors')) . ' ' . (int)$f['g_cod'] ?></span></div>
  <?php // 2.217 (l'usuari, dibuix): Codi, Nom, Data alta, Data baixa i a sota ☐ Tenda ☐ Obrador ☐ Oficina ☐ Extern; la foto gran a la dreta ?>
  <div class="tcapf"><div class="tcapd">
  <div class="fila"><?= f_txt('g_des', 'Nom', $f, 25, 34) ?></div>
  <div class="fila"><?= f_dat('g_alta', 'Data Alta', $f) ?></div>
  <div class="fila"><?= f_dat('g_baja', 'Data Baixa', $f) ?></div>
  <div class="fila tcats"><?= f_chk('g_tpv', 'Tenda', $f) ?><?= f_chk('g_ob', 'Obrador', $f) ?><?= f_chk('g_ofi', 'Oficina', $f) ?>
   <label class="k"><input type="checkbox" id="tExtern"<?= (int)($f['g_tra'] ?? 0) === 4 ? ' checked' : '' ?>> <?= h(t('Extern')) ?></label></div>
  </div>
 <?php $teFoto = is_file(treb_foto($cod)); // 2.117: foto del treballador ?>
  <div class="tfoto" data-cod="<?= (int)$cod ?>">
  <div class="tfmarc" id="tfmarc"><?= $teFoto ? '<img id="tfimg" src="foto_treb.php?c=' . (int)$cod . '&amp;t=' . filemtime(treb_foto($cod)) . '" alt="' . h(t('Foto')) . '">' : '<span class="mut">' . h(t('Sense foto')) . '</span>' ?></div>
  <div class="tfbot"><label class="boto sec" title="<?= h(t('Posar o canviar la foto')) ?>">📷 <?= h(t('Foto')) ?><input type="file" id="tffit" accept="image/*" hidden></label>
   <button type="button" class="sec" id="tftreu" title="<?= h(t('Treure la foto')) ?>"<?= $teFoto ? '' : ' hidden' ?>>✖</button></div>
 </div>
  </div><?php // 5.22/2.765 (l'usuari: «la foto ha d'anar al costat del nom, i les carpetes s'obren fins sota el nom»): foto petita al costat del Nom ?>
  <script>// 2.750 (l'usuari: «si la caixera no té ni Oficina ni Obrador, ja no s'haurien de veure ni les carpetes»): sense Oficina / Obrador
  // marcat, la pestanya Accés Oficina / Accés Obrador no surt (si era l'oberta, s'obre la primera que queda)
  document.addEventListener('DOMContentLoaded', function () {
    [['g_ofi', 'to'], ['g_ob', 'tob']].forEach(function (x) { var c = document.getElementById(x[0]), b = document.querySelector('.pestanyes [role="tab"][data-p="' + x[1] + '"]'); if (!c || !b) return;
      var mira = function () { b.hidden = !c.checked; b.style.display = c.checked ? '' : 'none'; if (!c.checked && b.getAttribute('aria-selected') === 'true') { var d = document.querySelector('.pestanyes [role="tab"][data-p="td"]'); if (d) d.click(); } };
      c.addEventListener('change', mira); mira(); }); });</script>
  <?php // 2.745 (l'usuari: «amb els treballadors, quan demanem caixa hauria de demanar quina botiga, que són els que surten a la pantalla inicial»):
  // amb Tenda marcat, a quines botigues surt a l'entrada de la Caixa (la mateixa llista que Botigues Caixa › pestanya Caixer/a, t13ten).
  $tbBots = []; $tbSel = [];
  try { $av = date('Y-m-d'); foreach (q('SELECT em_cod, em_nom, em_baja FROM t49ten ORDER BY em_cod') as $b) if (empty($b['em_baja']) || (string)$b['em_baja'] > $av) $tbBots[(int)$b['em_cod']] = trim((string)$b['em_nom']); } catch (Throwable $e) {}
  try { foreach (q('SELECT g_tie FROM t13ten WHERE g_cod = ?', [(int)$f['g_cod']]) as $x) $tbSel[(int)$x['g_tie']] = true; } catch (Throwable $e) {}
  if ($tbBots): ?>
  <div class="tbots" id="tbots"<?= !empty($f['g_tpv']) ? '' : ' hidden' ?>><input type="hidden" name="tbots_vist" value="1">
   <span class="tbtit"><?= h(t('Botigues on surt a l\'entrada de la Caixa')) ?>: <small class="mut"><?= h(t('(és la mateixa llista que la pestanya Caixer/a de cada botiga)')) ?></small></span>
   <?php // 2.746 (l'usuari: «un treballador pot estar a totes les botigues») ?><button type="button" class="tbx" id="tbtotes" style="font-weight:700">✔ <?= h(t('Totes les botigues')) ?></button>
   <?php foreach ($tbBots as $k => $n) echo '<label class="tbx' . (isset($tbSel[$k]) ? ' on' : '') . '"><input type="checkbox" name="tbots[]" value="' . $k . '"' . (isset($tbSel[$k]) ? ' checked' : '') . '> ' . $k . ' · ' . h($n) . '</label>'; ?>
  </div>
  <style>.tbots{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:4px 0 8px}.tbots .tbtit{font-weight:700;color:#000;width:100%}.tbx{border:2px solid #9aa;border-radius:16px;padding:4px 12px;background:#fff;color:#000;cursor:pointer;user-select:none}.tbx.on{background:#d9f5d9;border-color:#2e7d32;font-weight:700}.tbx input{margin-right:4px}</style>
  <script>(function () { var c = document.querySelector('.tcats input[type=checkbox][name="g_tpv"]'), d = document.getElementById('tbots'); if (!d) return;
    if (c) c.addEventListener('change', function () { d.hidden = !c.checked; });
    d.addEventListener('change', function (ev) { var l = ev.target.closest('.tbx'); if (l) l.classList.toggle('on', ev.target.checked); });
    var tt = document.getElementById('tbtotes'); if (tt) tt.addEventListener('click', function () { var bs = d.querySelectorAll('input[name="tbots[]"]'), tot = [].every.call(bs, function (x) { return x.checked; });
      bs.forEach(function (x) { x.checked = !tot; x.closest('.tbx').classList.toggle('on', !tot); }); d.dispatchEvent(new Event('input', {bubbles: true})); }); })();</script>
  <?php endif; ?>
  <?php // 2.221 (l'usuari): amb Extern marcat, a sota el proveïdor (codi, nom i el buscador al costat); sense Extern no es veu
    $provNom = ''; if (!empty($f['g_prov'])) { try { $provNom = trim((string)(q1('SELECT g_des FROM proveed WHERE g_cod = ?', [(int)$f['g_prov']])['g_des'] ?? '')); } catch (Throwable $e) {} } ?>
  <div class="fila tprov" id="tprov"<?= (int)($f['g_tra'] ?? 0) === 4 ? '' : ' hidden' ?>><label class="c"><span><?= h(t('Proveïdor')) ?></span><input name="g_prov" id="g_prov" class="n" style="width:5.5ch" value="<?= !empty($f['g_prov']) ? (int)$f['g_prov'] : '' ?>" data-cerca="proveidors" data-cerca-titol="<?= h(t('Cercar proveïdor')) ?>" autocomplete="off" title="<?= h(t('Clica-hi buit (o F2) per cercar el proveïdor')) ?>"></label>
   <span class="tprovnom" id="tprovnom"><?= h($provNom) ?></span></div><?php // 2.222 (l'usuari): codi de 4 xifres, el nom tan llarg com el del treballador i sense lupa: clicant el codi buit s'obre la cerca ?>
 </div>
 <div class="navega">
  <?= $ant !== null ? '<a href="treballadors.php?c=' . (int)$ant . '">' . icona_f('ant', 34) . '</a>' : '<span class="off">' . icona_f('ant', 34) . '</span>' ?>
  <?= $seg !== null ? '<a href="treballadors.php?c=' . (int)$seg . '">' . icona_f('seg', 34) . '</a>' : '<span class="off">' . icona_f('seg', 34) . '</span>' ?>
 </div>
<?php else: ?></div></div><?php endif; ?>
</div>
<?php if ($f):
  // 2.230 (l'usuari): Dades · Accés Caixa · Accés Oficina · Accés Obrador (nova) · TPV E-Mail
  echo f_pestanyes(['td' => 'Dades', 'tt' => 'Accés Caixa', 'to' => 'Accés Oficina', 'tob' => 'Accés Obrador', 'te' => 'E-mail', 'th' => 'Historial']);   // 2.233: Historial
  $dies = ['Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte', 'Diumenge'];
?>
<?php // 2.229 (l'usuari): Dades tot a la mateixa pantalla, en horitzontal i en quadres: Persona · Adreça i contacte · Empresa; a sota, els comentaris ?>
<section id="td" class="pest" role="tabpanel"><div class="tdades">
 <fieldset class="caixeta"><legend><b><?= h(t('Persona')) ?></b></legend>
  <?= f_txt('g_des1', 'Nom 1', $f, 40, 30) ?><?= f_txt('g_dni', 'DNI', $f, 12, 12) ?><?= f_txt('g_cat', 'Categoria', $f, 35, 30) ?>
 </fieldset>
 <fieldset class="caixeta"><legend><b><?= h(t('Accés')) ?></b></legend>
  <label class="c"><span><?= h(t('Clau')) ?></span><input type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="g_cla" value="" maxlength="7" inputmode="numeric" pattern="\d{4,7}" placeholder="<?= trim((string)($f['g_cla'] ?? '')) !== '' ? '••••••' : '' ?>" style="width:12ch" title="<?= h(t('Escriu-la només per canviar-la')) ?>"></label><?php   // 2.550: xifrada, ja no la veu ningú (tampoc l'administrador)
  // 1.41 (l'usuari): claus de 4 a 7 xifres (la llave maestra en té 8 o més i no hi pot coincidir); les d'abans més llargues encara entren però s'han de canviar
  if (!seg_clau_xifrada((string)($f['g_cla'] ?? '')) && strlen(trim((string)($f['g_cla'] ?? ''))) > 7) echo '<p class="err" style="margin:2px 0">' . h(t('Aquesta clau té més de 7 xifres: canvia-la per una de 4 a 7.')) . '</p>'; ?>
  <button type="button" id="bActiva" style="margin:4px 0;padding:6px 12px;color:#000;background:#e9f2ff;border:2px solid #1f6fe0;border-radius:8px;font-weight:700">🔢 <?= h(t('Número per activar la contrasenya')) ?></button>
  <?= f_txt('g_rfid', 'Targeta RFID', $f, 40, 20, ' data-rfid="1" autocomplete="off" title="' . h(t('Clica aquí i passa la targeta pel lector. Amb la targeta es fitxa sense posar la clau.')) . '"') ?>
  <script>document.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' && ev.target && ev.target.dataset && ev.target.dataset.rfid) ev.preventDefault(); }, true);</script>
  <?= f_chk('g_avis', 'Veure avisos', $f) ?>
 </fieldset>
 <fieldset class="caixeta"><legend><b><?= h(t('Adreça i contacte')) ?></b></legend>
  <?= f_txt('g_dom', 'Domicili', $f, 35, 30) ?>
  <div class="fila"><?= f_txt('g_pob', 'Població', $f, 25, 18) ?><?= f_txt('g_cpo', 'C.Postal', $f, 5, 6) ?></div>
  <div class="fila"><?= f_txt('g_te1', 'Telèfon', $f, 12, 12) ?><?= f_txt('g_te2', '', $f, 12, 12) ?></div>
  <?= f_txt('g_correu', 'E-mail personal', $f, 80, 30, ' inputmode="email" autocomplete="off" title="' . h(t('Aquí rep el número per fer-se la contrasenya')) . '"') ?>
 </fieldset>
 <fieldset class="caixeta"><legend><b><?= h(t('Empresa')) ?></b></legend>
  <?= f_sel('g_cenc', 'Botiga', $f, f_opciones('t49ten', 'em_cod', 'em_nom')) ?><?= f_sel('g_cen', 'Centre Cost', $f, f_opciones('gcentro')) ?>
  <?= f_txt('g_iban', 'IBAN', $f, 24, 26) ?>
 </fieldset>
 <fieldset class="caixeta tdcom"><legend><b><?= h(t('Comentaris')) ?></b></legend>
  <?= f_txt('g_com1', '', $f, 75, 70) ?><?= f_txt('g_com2', '', $f, 75, 70) ?><?= f_txt('g_bmp', 'Imatge', $f, 50, 40) ?><?php // 2.217: Imatge abans a dalt ?>
 </fieldset>
</div></section>

<section id="tt" class="pest" role="tabpanel" hidden>
  <?php // Mapa del que pot fer a la botiga (21/11/2026): les icones de les pantalles Funcions i Gestió del TPV, verd = pot, vermell = no.
  // Clicar una icona canvia el permís (g_acc, una lletra S/N per permís, 38, com el tpvwin). Les icones amb el mateix permís canvien juntes.
  $acc0 = trim((string)($f['g_acc'] ?? ''));
  if ($acc0 === '') { try { $acc0 = (string)(q1("SELECT g_acc FROM t13tra WHERE g_cod = ? AND COALESCE(g_acc, '') <> '' LIMIT 1", [(int)$f['g_cod']])['g_acc'] ?? ''); } catch (Throwable $e) { $acc0 = ''; } }   // el que ja tenia a la botiga
  $acc = str_pad(substr(strtoupper($acc0), 0, 40), 40, 'N'); if (strlen($acc0) < 39) $acc[38] = $acc[34];   // 5.03 (Caixa): 39 = DEVOLUCIONS, abans anava amb el 35
  if ($acc[29] === 'S') $acc[39] = 'S';   // 2.849: qui té el 30 (encarregada) també pot anul·lar encàrrecs (40), com perm_acc() de la Caixa
  // 2.631 (l'usuari: «tot ho posaria com Oficina amb el semàfor, la caixa també»): llista amb semàfor en lloc de les icones.
  // Mateix ordre que les pantalles de la Caixa (tpvweb/funciones.php i gestion.php); les opcions amb el mateix permís canvien juntes.
  // 2.680 (l'usuari: «la caixa té el mateix problema d'organització de menús»): com les pantalles de la Caixa, cada cosa penjant d'on surt:
  //   Funcions › GESTIO › (pantalla Gestió) › INFORMES VENDES › informes. Cada línia: [text, permís (null = títol), nivell].
  $INF = [['INFORME Z', 19], ['INFORME ARTICLES', 20], ['INFORME MOVIMENTS', 21], ['INFORME CAIXERS', 23], ['INFORME HORARI', 24], ['INFORME CAIXA', 26], ['INFORME STOCK', 28], ['INFORME TRESORERIA', 36]];
  // 2.743 (l'usuari: «el menú de caixa a treballadors, els semàfors no estan bé» · «tenim icones de pantalla, icones de funcions i icones de
  //   gestió»): tres blocs, com la Caixa, cadascun amb les icones en l'ordre de la seva pantalla (tpvweb/caja.php, funciones.php 4.77, gestion.php).
  //   Les de Funcions porten data-f (les compta la pantalla a mida de Funcions: fins a 9, grosses).
  $FUN = [['GESTIO', 37], ['PREVISIO FORN', 33], ['MAGATZEM: ENTRAR ALBARANS (VALORACIO FULLA)', 34], ['MAGATZEM: REGULARITZAR', 35], ['MAGATZEM: ALBARANS DE COMPRA', 35], ['FABRICACIÓ', 35],
        ['COPIA SEGURETAT', 4], ['ALBARA MAGATZEM', 35], ['RESUM FACTURES SIMPLIFICADES', 18], ['MODIFICAR CLIENTS', 12], ['CANVI Torn/Calaix', 17], ['TANCAR CAIXA', 6],
        ['TIQUETS ANTERIORS', 22], ['DEVOLUCIONS', 39], ['TANCAR Torn/Calaix', 17], ['REPARAR', 3], ['MODIFICAR ARTICLES', 31], ['RESUM VENDES', 18],
        ['PRESENCIA', 24], ['PREVISIÓ OFICINA', 33]];
  $G = [['CONFIGURACIO PROGRAMA', 1], ['CONFIGURACIO TICKET', 2], ['GRUPS', 7], ['TARIFES', 7], ['ARTICLES', 8], ["LLISTAT D'ARTICLES / CANVI PREUS", 9], ['CONFIGURACIO PANTALLA', 10],
        ['TREBALLADORS', 11], ['TAULA', 25], ['TEXTES', 15], ['TEXTES ENCARRECS', 15], ['TIPUS MOVIMENTS', 14], ['UTILITATS', 27], ["CANVI D'ANY", 16], ['RESTAURAR COPIA', 13]];
  $G2 = [['CAIXA PARCIAL', 17], ['TERMINALS', 1], ['FITXA BOTIGA', 2], ['COMPROVAR', 27]];
  $nodes = [['Pantalla de venda', null, 0], ['ANUL·LAR ENCÀRRECS', 40, 1], ['ESBORRAR LÍNIES CRÈDIT / PASSAR-SE DE L\'OFERTA (encarregada)', 30, 1], ['Funcions', null, 0]];
  foreach ($FUN as [$tx, $pp]) $nodes[] = [$tx, $pp, 1, 'f'];
  $nodes[] = ['Gestió', null, 0];
  foreach ($G as [$tx, $pp]) { $nodes[] = [$tx, $pp, 1];
      if ($pp === 1 && $tx === 'CONFIGURACIO PROGRAMA') { $nodes[] = ['REBRE DADES (Comunicacions)', 5, 2]; $nodes[] = ['ENVIAR DADES A LA CENTRAL (Comunicacions)', 32, 2]; } }
  $nodes[] = ['INFORMES VENDES', 18, 1]; foreach ($INF as [$tx, $pp]) $nodes[] = [$tx, $pp, 2];
  foreach ($G2 as [$tx, $pp]) $nodes[] = [$tx, $pp, 1];
  $nodes[] = ['Altres', null, 0]; $nodes[] = ['ADREÇA INTERNET', 29, 1]; $nodes[] = ['MANUAL', 38, 1];
  $mapa = ['x' => array_map(fn($n) => [$n[0], $n[1]], array_filter($nodes, fn($n) => $n[1] !== null))];
  $perNom = []; foreach ($mapa as $ics) foreach ($ics as [$tx, $p]) $perNom[$p][] = $tx; ?>
  <input type="hidden" name="g_acc" id="g_acc" value="<?= h($acc) ?>">
  <div class="dues"><div>
   <p class="mut"><?= h(t('Què pot fer a la Caixa: verd = hi pot entrar, vermell = no. Es desa amb Desar.')) ?></p>
   <?= f_chk('g_caj', 'Caixer/a', $f) ?>
   <?php // 2.751 (l'usuari: «quan li diem que és caixera, que es col·loquin els semàfors» · «una caixera és Caixa així, Oficina i Obrador en vermell»):
   // en marcar Caixer/a (la casella o el Tipus), el semàfor de Caixa es posa sol (botó Caixer/a = CAIXERA_ACC) i, en desar, Oficina i Obrador en vermell ?>
   <input type="hidden" name="model_caixer" id="model_caixer" value="">
   <p id="mdcaixer" style="margin:2px 0 6px;color:#000;font-weight:700" hidden></p>
   <script>document.addEventListener('DOMContentLoaded', function () { var h = document.getElementById('model_caixer');
     // 2.752 (l'usuari, amb un dibuix: fora els botons Caixer/a · Tot verd (supervisor) · Tot vermell; el Tipus és el que ho activa):
     // Tipus Caixer/a (o la casella) = semàfor de caixera; Tipus Supervisor = Caixa tota en verd
     var p = document.getElementById('mdcaixer'), diu = function (t) { p.hidden = false; p.textContent = '✔ ' + t; };
     var posa = function () { if (window.semCaixaPosa) semCaixaPosa(<?= json_encode(CAIXERA_ACC) ?>); h.value = '1'; h.dispatchEvent(new Event('input', {bubbles: true}));
       diu(<?= json_encode(t('Semàfors de caixera: Caixa posada; Oficina i Obrador en vermell en prémer Desar.')) ?>); };
     var sup = function () { if (window.semCaixaPosa) semCaixaPosa(<?= json_encode(str_repeat('S', 40)) ?>); h.value = ''; diu(<?= json_encode(t('Encarregat/da: Caixa tota en verd.')) ?>); };
     // 2.753 (l'usuari: «es clica una de les quatre, i el botó ACTIVAR vol dir que la fitxa s'omple com a caixera»): no es posa sol,
     // es posa amb ACTIVAR segons el Tipus triat. Altres i Extern: Caixa tota en vermell.
     var verm = function () { if (window.semCaixaPosa) semCaixaPosa(<?= json_encode(str_repeat('N', 40)) ?>); h.value = ''; diu(<?= json_encode(t('Caixa tota en vermell.')) ?>); };
     // 2.766 (l'usuari: «l'activar ja el pots treure» · «son com plantilles»): en triar el Tipus es posa la seva plantilla de semàfors.
     //   Caixer/a magatzem: la plantilla la dirà l'usuari (de moment no toca res).
     document.querySelectorAll('input[name="g_tra"]').forEach(function (r) { r.addEventListener('change', function () { if (!r.checked) return;
       if (r.value === '1') posa();
       else if (r.value === '2') sup();
       else if (r.value === '4') {   // 2.754 (l'usuari: «l'extern només és presència»): Caixa només PRESENCIA (24); Oficina i Obrador en vermell en desar
         if (window.semCaixaPosa) semCaixaPosa(<?= json_encode(substr_replace(str_repeat('N', 40), 'S', 23, 1)) ?>); h.value = '1'; h.dispatchEvent(new Event('input', {bubbles: true}));
         diu(<?= json_encode(t('Extern: només PRESENCIA; Oficina i Obrador en vermell en prémer Desar.')) ?>); }
       else if (r.value === '5') { h.value = ''; diu(<?= json_encode(t('Caixer/a magatzem: la plantilla encara no està definida; els semàfors no canvien.')) ?>); }
       else verm(); }); });
     // 2.766 (l'usuari: «si està activat ens demanarà tipus»): el Tipus només es veu amb Caixer/a marcat
     var cj = document.getElementById('g_caj'), tp = document.getElementById('ttipus');
     if (cj && tp) { var m = function () { tp.hidden = !cj.checked; }; cj.addEventListener('change', m); m(); } });</script>
   <?php $tipT = ['1' => 'Caixer/a', '5' => 'Caixer/a magatzem', '2' => 'Encarregat/da', '4' => 'Extern']; if ((int)($f['g_tra'] ?? 0) === 3) $tipT['3'] = 'Altres';   // 2.766: Altres només si ja el tenia ?>
   <div id="ttipus" class="ttipus"><?= f_radios('g_tra', 'Tipus', $f, $tipT) ?></div><?php // 2.755 (l'usuari): «en lloc de supervisor és encarregada» ?>
   <?= f_num('g_preu', 'Preu hora extra', $f, 7) ?>
  </div><div>
   <div class="semafor-eines" id="semcEines"><button type="button" class="sec ssi">✔ <?= h(t('Sí')) ?></button><button type="button" class="sec sno">⛔ <?= h(t('No')) ?></button><button type="button" class="sec semtot" data-tot="<?= str_repeat('S', 40) ?>">🟢 <?= h(t('Tot verd')) ?></button><button type="button" class="sec semtot" data-tot="<?= str_repeat('N', 40) ?>">🔴 <?= h(t('Tot vermell')) ?></button><span class="mut"><?= h(t('Tria una opció i prem Sí o No (o doble clic)')) ?></span></div>
   <ul class="semafor semllarg" id="semcaixa" role="tree">
   <?php $num = []; foreach ($nodes as $nd) { [$tx, $p, $nv] = $nd; $num[$nv] = ($num[$nv] ?? 0) + 1; foreach ($num as $k => $x) if ($k > $nv) unset($num[$k]);
       $amb = $p ? array_values(array_diff($perNom[$p] ?? [], [$tx])) : [];
       echo '<li role="treeitem" tabindex="-1" class="n' . $nv . ($p ? ($acc[$p - 1] === 'S' ? '' : ' no') : ' tit') . '" data-niv="' . $nv . '"' . ($p ? ' data-p="' . $p . '"' : '') . (($nd[3] ?? '') === 'f' ? ' data-f="1"' : '') . ($amb ? ' title="' . h(t('Va junt amb') . ': ' . implode(', ', $amb)) . '"' : '')
          . '><span class="llum"></span><b class="snum">' . $num[$nv] . '</b> ' . h($p ? $tx : t($tx)) . '</li>'; } ?>
   </ul>
  </div></div>
  <table class="jornada"><thead><tr><th></th><?php foreach ($dies as $d) echo '<th>' . h(t($d)) . '</th>'; ?></tr></thead><tbody>
    <tr><th><?= h(t('Total Hores jornada laboral')) ?></th><?php for ($i = 1; $i <= 7; $i++) echo '<td><input name="g_hor' . $i . '" class="n" value="' . h((string)($f["g_hor$i"] ?? '')) . '" style="width:7ch"></td>'; ?></tr>
    <tr><th><?= h(t('Jornada')) ?> · <?= h(t('Entrada')) ?></th><?php for ($i = 1; $i <= 7; $i++) echo '<td><input type="time" name="g_jore' . $i . '" value="' . h($hhmm($f["g_jore$i"] ?? '')) . '"></td>'; ?></tr>
    <tr><th><?= h(t('Sortida')) ?></th><?php for ($i = 1; $i <= 7; $i++) echo '<td><input type="time" name="g_jors' . $i . '" value="' . h($hhmm($f["g_jors$i"] ?? '')) . '"></td>'; ?></tr>
  </tbody></table>
</section>

<section id="to" class="pest" role="tabpanel" hidden><div class="dues"><div>
  <p class="mut"><?= h(t('Per entrar a l\'Oficina, l\'obrador, la caixa i la presència es fa servir la Clau de la pestanya Dades (4 a 7 xifres).')) ?></p>
  <?= f_sel('g_ser', 'Sèrie', $f, f_opciones('gserie', 'g_cod', 'g_cod')) ?>
  <?php // 2.109 (l'usuari): empreses on pot entrar; buit = totes
  $nomsE = []; try { foreach (q('SELECT e.em_cod, e.em_nom FROM empresa e JOIN (SELECT em_cod, MAX(em_any) a FROM empresa GROUP BY em_cod) u ON u.em_cod = e.em_cod AND u.a = e.em_any ORDER BY CAST(e.em_cod AS UNSIGNED)') as $r) $nomsE[] = $r['em_cod'] . ' = ' . trim((string)$r['em_nom']); } catch (Throwable $e) {} ?>
  <label class="c"><span><?= h(t('Empreses')) ?></span><input name="g_emps" value="<?= h((string)($f['g_emps'] ?? '')) ?>" maxlength="60" style="width:14ch" placeholder="<?= h(t('totes')) ?>" title="<?= h(implode("\n", $nomsE)) ?>"></label>
  <p class="mut" style="margin:0 0 6px"><?= h(t('Codis de les empreses on pot entrar, separats per comes (p. ex. 1 o 1,3). Buit = totes.')) ?><?= $nomsE ? '<br>' . h(implode(' · ', $nomsE)) : '' ?></p>
  <?php if (veu_serie()) echo f_chk('g_vser', 'Veu el filtre de sèrie als llistats (privat)', $f); ?>
  <?php // 2.230 (l'usuari): el correu de l'Oficina passa a la pestanya E-mail ?>
</div><div>
  <div class="semafor-eines"><button type="button" class="sec" id="psi">✔ <?= h(t('Sí')) ?></button><button type="button" class="sec" id="pno">⛔ <?= h(t('No')) ?></button><?php // 2.653 (l'usuari: «pon el botón de todo en rojo o todo en verde») ?><button type="button" class="sec semtot" id="ptot">🟢 <?= h(t('Tot verd')) ?></button><button type="button" class="sec semtot" id="pres">🔴 <?= h(t('Tot vermell')) ?></button><span class="mut"><?= h(t('Tria una opció i prem Sí o No (o doble clic)')) ?></span></div>
  <input type="hidden" name="g_incid" id="g_incid" value="">
  <?php // 2.675 (l'usuari: «no concuerdan con el menú»): les línies surten del menú (sem_nodes); es desen a g_acn (les vermelles) ?>
  <?php $vm = sem_vermelles((string)($f['g_ac'] ?? ''), isset($f['g_acn']) ? (string)$f['g_acn'] : null); ?>
  <input type="hidden" name="g_acn" id="g_acn" value="<?= h(json_encode(array_keys($vm), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
  <ul class="semafor" id="semafor" role="tree">
  <?php
    // 2.653 (l'usuari: «por cuántos iconos están en verde»): data-k = la rajola de la pantalla a mida (com pagines_verdes + franges_rajola), per comptar-les
    $fops = []; try { require_once __DIR__ . '/inc/franges.php'; $fops = franges_ops(); } catch (Throwable $e) { error_log('erpweb treb franges: ' . $e->getMessage()); }
    foreach (sem_nodes() as $nd) { $no = $nd['p'] && isset($vm[$nd['p']]);
      $kk = $nd['p'] && empty($nd['amagat']) ? ($fops ? franges_rajola($nd['p'], $fops) : $nd['p']) : '';
      echo '<li role="treeitem" tabindex="-1" class="n' . $nd['niv'] . ($nd['p'] ? '' : ' tit') . ($no ? ' no' : '') . '" data-niv="' . $nd['niv'] . '"' . ($nd['p'] ? ' data-p="' . h($nd['p']) . '"' : '') . ($kk !== '' ? ' data-k="' . h($kk) . '"' : '')
         . (!empty($nd['amagat']) ? ' title="' . h(t('No surt al menú: és una icona dins d\'una altra pantalla')) . '"' : '') . '><span class="llum"></span>' . (isset($nd['num']) ? '<b class="snum">' . h($nd['num']) . '</b> ' : '') . h(t($nd['t'])) . (!empty($nd['amagat']) ? ' <small class="mut">(' . h(t('icona')) . ')</small>' : '') . '</li>'; }
    // 2.601 (l'usuari: «al semàfor hi ha d'haver les incidències: en verd li surten amb un avís parpellejant a l'Oficina, a l'Obrador o a la botiga»)
    $vInc = !empty($f['g_cod']) && incid_verd((int)$f['g_cod']);
    echo '<li role="treeitem" tabindex="-1" class="n0' . ($vInc ? '' : ' no') . '" data-incid="1" title="' . h(t('En verd, les incidències li surten amb un avís parpellejant a l\'Oficina, a l\'Obrador i a la Caixa. Les que van al seu nom li surten sempre.')) . '"><span class="llum"></span>⚠ ' . h(t('Incidències (avís parpellejant)')) . '</li>'; ?>
  </ul>
</div></div></section>

<?php // 2.230 (l'usuari): Accés Obrador: els botons de la pantalla de l'Obrador, verd = hi pot entrar, vermell = no (g_acob: un '1' = no, per posició de BOTONS_OBRADOR)
  $acob = (string)($f['g_acob'] ?? ''); ?>
<section id="tob" class="pest" role="tabpanel" hidden>
  <?php // 2.631 (l'usuari: «falta lo mismo que oficina»): llista amb semàfor com l'Oficina, en lloc de les icones ?>
  <input type="hidden" name="g_acob" id="g_acob" value="<?= h($acob) ?>">
  <div class="dues"><div>
   <p class="mut"><?= h(t('Què pot fer a l\'Obrador: verd = hi pot entrar, vermell = no. Es desa amb Desar.')) ?></p>
   <div class="mapbot semprest"><button type="button" class="sec" id="obtot"><?= h(t('Tot verd')) ?></button><button type="button" class="sec" id="obres"><?= h(t('Tot vermell')) ?></button></div>
   <p class="mut"><?= h(t('Per entrar a l\'Obrador s\'ha de tenir marcat «Obrador» a dalt. Els botons en vermell li surten apagats («Sense permís»).')) ?></p>
  </div><div>
   <div class="semafor-eines" id="semoEines"><button type="button" class="sec ssi">✔ <?= h(t('Sí')) ?></button><button type="button" class="sec sno">⛔ <?= h(t('No')) ?></button><button type="button" class="sec semtot" onclick="document.getElementById('obtot').click()">🟢 <?= h(t('Tot verd')) ?></button><button type="button" class="sec semtot" onclick="document.getElementById('obres').click()">🔴 <?= h(t('Tot vermell')) ?></button><span class="mut"><?= h(t('Tria una opció i prem Sí o No (o doble clic)')) ?></span></div>
   <ul class="semafor semllarg" id="semobrador" role="tree">
    <li role="treeitem" tabindex="-1" class="n0 tit" data-niv="0"><span class="llum"></span><?= h(t('Obrador')) ?></li>
   <?php $obn = 0; foreach (BOTONS_OBRADOR as $i => [$tx, $pg, $ic]) { if ($tx === '' || $tx === '__SORTIR__') continue; $obn++;   // 2.680: amb el número de la pantalla (fila a fila)
       echo '<li role="treeitem" tabindex="-1" class="n1' . (($acob[$i] ?? '0') === '1' ? ' no' : '') . '" data-niv="1" data-i="' . $i . '"' . ($pg ? ' data-k="' . $i . '"' : ' title="' . h(t('Encara no està fet')) . '"') . '><span class="llum"></span><b class="snum">' . $obn . '</b> ' . h(t($tx)) . ($pg ? '' : ' <small class="mut">(' . h(t('encara no està fet')) . ')</small>') . '</li>'; } ?>
   </ul>
  </div></div>
  <script>
  // 2.631: semàfor en llista per a la Caixa i l'Obrador (com el de l'Oficina): triar una línia i Sí/No, doble clic o espai; un títol canvia totes les seves línies
  function semLlista(ul, eines, posa, llegeix) {
    var sel = null;
    // 2.680: nivells (data-niv); una línia porta les de sota (GESTIO › INFORMES VENDES › informes)
    function fills(li) { var r = [], n = +li.dataset.niv, x = li.nextElementSibling; while (x && +x.dataset.niv > n) { r.push(x); x = x.nextElementSibling; } return r; }
    function linies(li) { return [li].concat(fills(li)).filter(function (x) { return !x.classList.contains('tit'); }); }
    function pinta() { ul.querySelectorAll('li:not(.tit)').forEach(function (li) { li.classList.toggle('no', llegeix(li)); });
      [].slice.call(ul.querySelectorAll('li.tit')).reverse().forEach(function (h) { var l = fills(h); h.classList.toggle('no', l.length > 0 && l.every(function (x) { return x.classList.contains('no'); })); }); }
    function fes(no) { if (!sel) return; posa(linies(sel), no); pinta(); }
    ul.addEventListener('click', function (ev) { var li = ev.target.closest('li'); if (!li) return; if (sel) sel.classList.remove('sel'); sel = li; li.classList.add('sel'); li.focus(); });
    ul.addEventListener('dblclick', function (ev) { var li = ev.target.closest('li'); if (li) { sel = li; fes(!li.classList.contains('no')); } });
    ul.addEventListener('keydown', function (ev) { if (!sel) return;
      if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') { ev.preventDefault(); var n = ev.key === 'ArrowDown' ? sel.nextElementSibling : sel.previousElementSibling; if (n) n.click(); }
      if (ev.key === ' ') { ev.preventDefault(); fes(!sel.classList.contains('no')); } });
    eines.querySelector('.ssi').addEventListener('click', function () { fes(false); });
    eines.querySelector('.sno').addEventListener('click', function () { fes(true); });
    pinta(); return pinta;
  }
  function semAvisa(i) { i.dispatchEvent(new Event('input', { bubbles: true })); i.dispatchEvent(new Event('change', { bubbles: true })); }
  (function () { var i = document.getElementById('g_acc'), ul = document.getElementById('semcaixa'); if (!i || !ul) return;
    var pinta = semLlista(ul, document.getElementById('semcEines'),
      function (ls, no) { var v = i.value.split(''); ls.forEach(function (li) { v[+li.dataset.p - 1] = no ? 'N' : 'S'; }); i.value = v.join(''); semAvisa(i); },
      function (li) { return i.value.charAt(+li.dataset.p - 1) !== 'S'; });
    window.semCaixaPosa = function (v) { i.value = v; semAvisa(i); pinta(); };   // 2.752: el Tipus (Caixer/a, Supervisor) posa el semàfor de Caixa
    document.querySelectorAll('#semcEines [data-tot]').forEach(function (b) { b.addEventListener('click', function () { i.value = b.dataset.tot; semAvisa(i); pinta(); }); });   // 2.653: tot verd / tot vermell
  })();
  (function () { var i = document.getElementById('g_acob'), ul = document.getElementById('semobrador'); if (!i || !ul) return; var N = <?= count(BOTONS_OBRADOR) ?>;
    var v = function () { var s = i.value.split(''); while (s.length < N) s.push('0'); return s; };
    var desa = function (s) { i.value = s.join('').replace(/0+$/, ''); semAvisa(i); };
    var pinta = semLlista(ul, document.getElementById('semoEines'),
      function (ls, no) { var s = v(); ls.forEach(function (li) { s[+li.dataset.i] = no ? '1' : '0'; }); desa(s); },
      function (li) { return v()[+li.dataset.i] === '1'; });
    document.getElementById('obtot').addEventListener('click', function () { desa([]); pinta(); });
    document.getElementById('obres').addEventListener('click', function () { var s = v(); ul.querySelectorAll('li[data-i]').forEach(function (li) { s[+li.dataset.i] = '1'; }); desa(s); pinta(); });
  })();
  </script>
</section>

<?php // 2.233 (l'usuari): HISTORIAL: contracte, baixes laborals... Títol, data i un o més papers; en pujar-ne un, pregunta «Falta algun paper?»
  $docs = []; try { $docs = q('SELECT * FROM treb_docs WHERE g_cod = ? ORDER BY data DESC, id DESC', [(int)$f['g_cod']]); } catch (Throwable $e) {} ?>
<section id="th" class="pest" role="tabpanel" hidden>
 <fieldset class="caixeta thnou"><legend><b><?= h(t('Document nou')) ?></b></legend>
  <div class="fila" style="gap:12px;align-items:center"><label class="c"><span><?= h(t('Títol')) ?></span><input id="thTit" maxlength="80" style="width:34ch" placeholder="<?= h(t('p. ex. Contracte, Baixa laboral...')) ?>" form="thcap"></label>
   <label class="c"><span><?= h(t('Data')) ?></span><input type="date" id="thDat" value="<?= date('Y-m-d') ?>" form="thcap"></label>
   <label class="boto thpuja" style="cursor:pointer">📎 <?= h(t('Pujar el document')) ?><input type="file" id="thFit" accept="application/pdf,image/jpeg,image/png" hidden form="thcap"></label>
   <span class="mut" id="thEst"></span></div>
  <p class="mut" style="margin:4px 0 0"><?= h(t('PDF o fotos, de 5 MB com a molt. Després de cada paper pregunta si en falta algun; es desa de seguida, sense Desar.')) ?></p>
 </fieldset>
 <div class="rej" style="max-height:none;margin-top:8px"><table><thead><tr><th><?= h(t('Data')) ?></th><th><?= h(t('Títol')) ?></th><th><?= h(t('Papers')) ?></th><th></th></tr></thead><tbody id="thLl">
 <?php foreach ($docs as $x) { $fs = treb_doc_fitxers((int)$f['g_cod'], (int)$x['id']); $ps = '';
     foreach ($fs as $k => $fp) $ps .= '<a class="thpap" href="treballadors.php?doc=' . (int)$x['id'] . '&amp;n=' . ($k + 1) . '" target="_blank" rel="noopener">' . (str_ends_with($fp, '.pdf') ? '📄' : '🖼️') . ' ' . ($k + 1) . '</a> ';
     echo '<tr><td>' . h($x['data'] ? date('d/m/Y', strtotime((string)$x['data'])) : '') . '</td><td><b>' . h((string)$x['titol']) . '</b>' . (!empty($x['usuari']) ? ' <small class="mut">· ' . h((string)$x['usuari']) . '</small>' : '') . '</td><td>' . ($ps ?: '<span class="mut">—</span>')
        . '</td><td><button type="button" class="sec thmes" data-id="' . (int)$x['id'] . '" title="' . h(t('Afegir un paper')) . '">📎+</button> <button type="button" class="sec thesb" data-id="' . (int)$x['id'] . '" data-t="' . h((string)$x['titol']) . '" title="' . h(t('Esborrar el document')) . '">✖</button></td></tr>'; }
   if (!$docs) echo '<tr><td colspan="4" class="mut">' . h(t('Encara no hi ha cap document.')) . '</td></tr>'; ?>
 </tbody></table></div>
</section>
<?php // 2.664: el <form id="thcap"> era aquí, DINS de la fitxa: el navegador tancava la fitxa en aquest </form> i la pestanya E-mail
      // (i tot el que venia després) ja no s'enviava en desar (l'usuari: «no me está grabando el email»). Ara és a fora, després de la fitxa. ?>
<script>
(function () {
  var fit = document.getElementById('thFit'); if (!fit) return;
  var tit = document.getElementById('thTit'), dat = document.getElementById('thDat'), est = document.getElementById('thEst');
  var csrf = document.querySelector('#fitxa input[name="csrf"]').value, cod = <?= (int)$f['g_cod'] ?>, docId = 0;
  var preg = function (m, avis) { return window.erpPregunta ? window.erpPregunta(m, avis) : Promise.resolve(avis ? alert(m) : confirm(m)); };
  var acaba = function () { location.href = 'treballadors.php?c=' + cod + '&pest=th'; };
  var demana = function () {   // «Falta algun paper?»: Sí = un altre; No = queda desat amb el títol i la data
    preg(<?= json_encode(t('Desat. Falta algun paper d\'aquest document?')) ?>).then(function (si) { if (si) fit.click(); else acaba(); }); };
  fit.addEventListener('click', function (ev) { if (!docId && tit.value.trim() === '') { ev.preventDefault(); preg(<?= json_encode(t('Posa primer el títol del document.')) ?>, true).then(function () { tit.focus(); }); } });
  fit.addEventListener('cancel', function () { if (docId) acaba(); });   // ha dit que faltava un paper però no n'ha triat cap: queda com està
  fit.addEventListener('change', function () { var fl = fit.files[0]; if (!fl) { if (docId) acaba(); return; }
    if (fl.size > 5 * 1024 * 1024) { fit.value = ''; preg(<?= json_encode(t('El document és massa gran: com a molt 5 MB.')) ?> + ' (' + (fl.size / 1048576).toFixed(1) + ' MB)', true).then(function () { if (docId) demana(); }); return; }   // 2.234: màx. 5 MB
    var fd = new FormData(); fd.append('csrf', csrf); fd.append('doc_accio', 'pujar'); fd.append('doc_id', docId || ''); fd.append('titol', tit.value.trim()); fd.append('data', dat.value); fd.append('paper', fl);
    est.textContent = <?= json_encode(t('Pujant...')) ?>; fit.value = '';
    fetch('treballadors.php?c=' + cod, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
      .then(function (j) { if (j.error) throw new Error(j.error); docId = j.id; est.textContent = <?= json_encode(t('Papers pujats:')) ?> + ' ' + j.n; demana(); })
      .catch(function (e) { est.textContent = ''; preg(e.message || 'Error', true).then(function () { if (docId) demana(); }); }); });
  document.getElementById('thLl').addEventListener('click', function (ev) {
    var m = ev.target.closest('.thmes'); if (m) { docId = +m.dataset.id; fit.click(); return; }
    var b = ev.target.closest('.thesb'); if (!b) return;
    preg(<?= json_encode(t('Esborrar el document')) ?> + ' «' + b.dataset.t + '» ' + <?= json_encode(t('i tots els seus papers?')) ?>).then(function (si) { if (!si) return;
      var fd = new FormData(); fd.append('csrf', csrf); fd.append('doc_accio', 'esborrar'); fd.append('doc_id', b.dataset.id);
      fetch('treballadors.php?c=' + cod, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
        .then(function (j) { if (j.error) throw new Error(j.error); acaba(); }).catch(function (e) { preg(e.message, true); }); }); });
  // en tornar després de pujar, obre la pestanya Historial
  if (/[?&]pest=th\b/.test(location.search)) { var p = document.querySelector('.pestanyes [data-p="th"]'); if (p) p.click(); }
})();
</script>
<style>.thpuja{padding:6px 14px;background:linear-gradient(#e9f7ea,#c8e9cb);color:#000;border:2px solid #2e7d32;border-radius:8px;font:700 14px system-ui}.thpap{margin-right:6px;text-decoration:none;color:#000;font-weight:700}</style>

<?php // 2.550 (l'usuari: «que él mismo active su contraseña» · «con código»): qui no té e-mail, l'encarregat li fa el número aquí ?>
<script>
(function () { var b = document.getElementById('bActiva'); if (!b) return;
  b.addEventListener('click', function () { b.disabled = true;
    var fd = new FormData(); fd.append('csrf', document.querySelector('#fitxa input[name=csrf]').value); fd.append('act_codi', '1');
    fetch('treballadors.php?c=<?= (int)$cod ?>', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
      .catch(function () { return { error: <?= json_encode(t('No hi ha connexió. Torna-ho a provar.')) ?> }; })
      .then(function (j) { b.disabled = false; var d = document.createElement('dialog'); d.className = 'dpregunta'; d.style.maxWidth = '460px';
        function p(t, s) { var e = document.createElement('p'); e.textContent = t; if (s) e.style.cssText = s; d.appendChild(e); }
        if (j.error) p(j.error, 'font-weight:700');
        else { p(j.nom, 'font-weight:700;font-size:18px'); p(j.codi, 'font:800 44px monospace;letter-spacing:8px;text-align:center;margin:8px 0'); p(j.txt); p(j.adr, 'font-weight:700;font-size:18px;text-align:center'); p(j.val); }
        var t = document.createElement('button'); t.type = 'button'; t.textContent = <?= json_encode(t('Tancar')) ?>; t.style.color = '#000'; t.addEventListener('click', function () { d.close(); }); d.appendChild(t);
        d.addEventListener('close', function () { d.remove(); }); document.body.appendChild(d); d.showModal(); }); });
})();
</script>
<?php // 2.230 (l'usuari): pestanya «E-mail»: el correu de l'Oficina (llistats) i el del TPV, un quadre al costat de l'altre ?>
<section id="te" class="pest" role="tabpanel" hidden><div class="tdades">
 <fieldset class="caixeta"><legend><b><?= h(t('Correu de l\'Oficina')) ?></b></legend>
  <?= f_txt('g_mail', 'E-Mail', $f, 50, 34) ?><div class="fila"><?= f_txt('g_smtp', 'SMTP', $f, 50, 24) ?><?= f_num('g_port', 'Port', $f, 6) ?></div>
  <?= f_txt('g_cta', 'Compta', $f, 50, 34) ?>
  <label class="c"><span><?= h(t('Password')) ?></span><input type="text" class="<?= veu_serie() ? '' : 'pwd' ?>" name="g_pw" value="<?= veu_serie() ? h((string)($f['g_pw'] ?? '')) : '' ?>" placeholder="<?= !veu_serie() && !empty($f['g_pw']) ? '••••••••' : '' ?>" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:18ch" title="<?= h(t('Escriu-la només per canviar-la')) ?>"></label>
  <?= f_txt('g_cco', 'C.C', $f, 50, 34) ?>
  <?= f_chk('g_au', 'Servidor amb Autentificació', $f) ?><?= f_chk('g_con', 'El destinatari confirma la recepció', $f) ?><?= f_chk('g_md', 'Permís per enviar per un altre Mail', $f) ?>
  <p class="mut" style="max-width:44ch"><?= h(t('Aquest correu és el que fa servir el botó E-mail dels llistats quan entra aquest treballador.')) ?></p>
  <?php // 2.663: provar el compte amb el que hi ha escrit (envia un correu de prova al mateix compte) ?>
  <p><button type="button" id="bprovcorreu" class="bcopia" style="color:#000">✉ <?= h(t('Provar el compte')) ?></button></p>
  <p id="provcorreu" role="status" style="max-width:44ch;margin:0;padding:6px 10px;border-radius:6px;color:#000" hidden></p>
  <script>
  (function () {
    var b = document.getElementById('bprovcorreu'), o = document.getElementById('provcorreu'); if (!b) return;
    var v = function (n) { var e = document.querySelector('[name="' + n + '"]'); return e ? (e.type === 'checkbox' ? (e.checked ? '1' : '0') : e.value) : ''; };
    b.addEventListener('click', function () {
      var fd = new FormData(); fd.append('csrf', <?= json_encode(csrf()) ?>); fd.append('accio', 'provar_correu');
      ['g_mail', 'g_smtp', 'g_port', 'g_cta', 'g_pw', 'g_au'].forEach(function (n) { fd.append(n, v(n)); });
      b.disabled = true; o.hidden = false; o.style.background = '#eee'; o.textContent = '⏳ ' + <?= json_encode(t('Provant...'), JSON_HEX_TAG | JSON_HEX_APOS) ?>;
      fetch('treballadors.php?c=<?= (int)$cod ?>', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
        .then(function (j) { o.style.background = j.ok ? '#d7f5d9' : '#ffe1dc'; o.textContent = (j.ok ? '✔ ' + j.msg : '✗ ' + (j.error || '?')); })
        .catch(function () { o.style.background = '#ffe1dc'; o.textContent = '✗ ' + <?= json_encode(t('No s\'ha pogut provar.'), JSON_HEX_TAG | JSON_HEX_APOS) ?>; })
        .then(function () { b.disabled = false; });
    });
  })();
  </script>
 </fieldset>
 <fieldset class="caixeta"><legend><b><?= h(t('Correu de la Caixa')) ?></b></legend>
  <?= f_txt('g_mail1', 'E-Mail', $f, 50, 34) ?><?= f_txt('g_smtp1', 'SMTP', $f, 50, 30) ?><?= f_txt('g_pop', 'POP', $f, 50, 30) ?><?= f_txt('g_cta1', 'Compta', $f, 50, 40) ?>
  <label class="c"><span><?= h(t('Password')) ?></span><input type="text" class="<?= veu_serie() ? '' : 'pwd' ?>" name="g_pw1" value="<?= veu_serie() ? h((string)($f['g_pw1'] ?? '')) : '' ?>" placeholder="<?= !veu_serie() && !empty($f['g_pw1']) ? '••••••••' : '' ?>" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:18ch"></label>
  <?= f_chk('g_au1', 'Servidor amb Autentificació', $f) ?><?= f_num('g_ten', 'Tienda', $f, 5) ?>
  <?= f_txt('g_cc1', 'C.C', $f, 50, 34) ?><?= f_txt('g_tmail', 'E-mail Encàrrecs', $f, 80, 34) ?>
 </fieldset>
</div></section>
<?php else:
  // 2.209 (l'usuari): en entrar (codi en blanc), a la meitat dreta la llista dels treballadors per triar-ne un, i el botó Nou
  $llT = []; try { $llT = q('SELECT g_cod, g_des, g_tpv, g_ob, g_ofi, g_tra, g_baja FROM trabajo ORDER BY g_des, g_cod'); } catch (Throwable $e) {}
  require_once __DIR__ . '/inc/trebpres.php'; $onEs = treb_on_es();   // 2.216: «Actius» = els que treballen ara
  // 2.847: a sota, una casella per botiga (amb quants n'hi ha, sense els de baixa); Obrador només surt si hi ha algú d'obrador
  $tbL = treb_botigues(); $tbN = array_fill_keys(array_keys($tbL['noms']), 0); $hiOb = false;
  foreach ($llT as $r) { if (!empty($r['g_baja']) && (string)$r['g_baja'] <= date('Y-m-d')) continue; if (!empty($r['g_ob'])) $hiOb = true; foreach ($tbL['de'][(int)$r['g_cod']] ?? [] as $k => $_) $tbN[$k]++; }
  // 2.210 (l'usuari: «com a l'obrador»): icones grans com la Presència de l'Obrador, i a sota del buscador: Tots / Botiga / Oficina / Obrador / Externs
?>
<div class="tllista">
 <div class="tlcap"><input type="search" id="tlfil" inputmode="search" enterkeyhint="search" placeholder="<?= h(t('Buscar per nom o codi...')) ?>" autocomplete="off" aria-label="<?= h(t('Buscar treballador')) ?>">
  <?php // 2.632 (l'usuari): fora el botó «+ Nou treballador»; un de nou es fa amb el codi en blanc + Intro ?></div>
 <div class="tlfiltres" id="tlfiltres" role="group" aria-label="<?= h(t('Quins treballadors')) ?>">
  <?php // 2.215 (l'usuari): 1 Actius, 2 Botiga, 3 Oficina, 4 Obrador, 5 Externs, 6 Baixes, 7 Tots, 8 Impressió
    foreach (['act' => ['✅', 'Actius'], 'tpv' => ['🏪', 'Botiga'], 'ofi' => ['🏢', 'Oficina'], 'ob' => ['🏭', 'Obrador'], 'ext' => ['🧑‍🔧', 'Externs'], 'baixa' => ['⛔', 'Baixes'], 'tots' => ['👥', 'Tots']] as $k => [$ic, $nm]) if ($k !== 'ob' || $hiOb)
      echo '<button type="button" data-f="' . $k . '"' . ($k === 'act' ? ' class="on" aria-pressed="true"' : ' aria-pressed="false"') . '><span class="ic">' . $ic . '</span>' . h(t($nm)) . '</button>'; ?>
  <span class="tlimpw"><button type="button" id="tlimp"><span class="ic">🖨️</span><?= h(t('Impressió')) ?></button>
   <span class="tlimpm" id="tlimpm" hidden><button type="button" data-m="pan">🖥️ <?= h(t('Pantalla')) ?></button><button type="button" data-m="imp">🖨️ <?= h(t('Impressora')) ?></button></span></span>
  <a href="treballadors.php?caixeres=1" class="tlcx" title="<?= h(t('Posar els mateixos permisos a totes les caixeres de cop')) ?>">🟢 <?= h(t('Plantilla de caixera a totes')) ?></a><style>.tlcx{display:flex;align-items:center;padding:5px 12px;background:#e9f7ea;color:#000;border:2px solid #2e7d32;border-radius:12px;font:700 15px system-ui;text-decoration:none}</style>
</div>
 <?php if ($tbL['noms']): ?><div class="tlfiltres tlbots" id="tlbots" role="group" aria-label="<?= h(t('De quina botiga')) ?>">
  <?php foreach ($tbL['noms'] as $k => $n) echo '<button type="button" data-f="b' . $k . '" aria-pressed="false">🏪 ' . $k . ' · ' . h($n) . ' (' . $tbN[$k] . ')</button>'; ?>
 </div><?php endif; ?>
 <div class="tltrebs" id="tlcos">
 <?php foreach ($llT as $r) { $bx = !empty($r['g_baja']) && (string)$r['g_baja'] <= date('Y-m-d');
     $cls = (!empty($r['g_tpv']) ? ' f-tpv' : '') . (!empty($r['g_ofi']) ? ' f-ofi' : '') . (!empty($r['g_ob']) ? ' f-ob' : '') . ((int)($r['g_tra'] ?? 0) === 4 ? ' f-ext' : '') . (!empty($onEs[(int)$r['g_cod']]) ? ' f-act' : '');
     // 2.211 (l'usuari): rectangles només amb el nom (sense codi ni foto), que en càpiguen 40-60
     echo '<a class="tltreb' . $cls . ($bx ? ' tlbaixa' : '') . '" data-c="' . (int)$r['g_cod'] . '" data-b=" ' . implode(' ', array_keys($tbL['de'][(int)$r['g_cod']] ?? [])) . ' " href="treballadors.php?c=' . (int)$r['g_cod'] . '"' . ($bx ? ' title="' . h(t('Baixa')) . '"' : '') . '>'
        . h(trim((string)$r['g_des']) ?: '#' . (int)$r['g_cod']) . '</a>'; }
   // 2.211 (l'usuari: «mira si caben aunque estén vacíos»): rectangles buits fins a 60 per veure com queda
   for ($i = count($llT); $i < 72; $i++) echo '<span class="tlbuit"></span>'; ?>
 </div>
</div>
<script>
(function () {
  var f = document.getElementById('tlfil'), cos = document.getElementById('tlcos'), fil = 'act';
  // 2.216 (l'usuari): Actius = els que treballen ara; Tots = tots els de l'empresa sense els de baixa; Baixes = només els de baixa
  function passa(a) { var bx = a.classList.contains('tlbaixa');
    if (fil === 'baixa') return bx; if (bx) return false;
    if (/^b\d+$/.test(fil)) return a.dataset.b.indexOf(' ' + fil.slice(1) + ' ') >= 0;   // 2.847: una botiga
    return fil === 'tots' || a.classList.contains('f-' + fil); }
  function aplica() { var q = f.value.trim().toLowerCase();
    cos.querySelectorAll('.tltreb').forEach(function (a) { a.hidden = !passa(a) || (q !== '' && a.textContent.toLowerCase().indexOf(q) < 0 && a.dataset.c.indexOf(q) !== 0); }); }
  aplica();
  // 2.216 (l'usuari): Impressió → Pantalla o Impressora: llistat amb la presència (on són i horari) dels que es veuen ara
  var bi = document.getElementById('tlimp'), mi = document.getElementById('tlimpm');
  bi.addEventListener('click', function (ev) { ev.stopPropagation(); mi.hidden = !mi.hidden; });
  document.addEventListener('click', function () { mi.hidden = true; });
  mi.addEventListener('click', function (ev) { var b = ev.target.closest('button[data-m]'); if (!b) return;
    location = 'treb_llistat.php?f=' + encodeURIComponent(fil) + '&q=' + encodeURIComponent(f.value.trim()) + (b.dataset.m === 'imp' ? '&imprimir=1' : ''); });
  f.addEventListener('input', aplica);
  document.querySelectorAll('#tlfiltres, #tlbots').forEach(function (g) { g.addEventListener('click', function (ev) { var b = ev.target.closest('button[data-f]'); if (!b) return; fil = b.dataset.f;
    document.querySelectorAll('#tlfiltres button[data-f], #tlbots button[data-f]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-pressed', on ? 'true' : 'false'); }); aplica(); }); });
  f.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { var a = cos.querySelector('.tltreb:not([hidden])'); if (a) { ev.preventDefault(); location = a.href; } } });
})();
</script><?php endif; ?>
</form>
<form id="thcap" hidden onsubmit="return false"></form>
<?php // 2.232 (l'usuari): impressora: de treballador a treballador, Fitxa o Llistat, per Pantalla o per Impressora
  $maxT = 0; try { $maxT = (int)(q1('SELECT MAX(g_cod) m FROM trabajo')['m'] ?? 0); } catch (Throwable $e) {} ?>
<dialog id="dtimp" class="dpregunta dtimp"><form method="dialog">
 <p><b><?= h(t('Imprimir treballadors')) ?></b></p>
 <div class="fila" style="gap:12px"><label class="c"><span><?= h(t('Del treballador')) ?></span><input id="tiDes" class="n" style="width:7ch" inputmode="numeric" value="<?= !empty($f['g_cod']) ? (int)$f['g_cod'] : 1 ?>"></label>
  <label class="c"><span><?= h(t('al treballador')) ?></span><input id="tiFin" class="n" style="width:7ch" inputmode="numeric" value="<?= !empty($f['g_cod']) ? (int)$f['g_cod'] : $maxT ?>"></label></div>
 <div class="fila" style="gap:14px;margin:8px 0"><label class="k"><input type="radio" name="tiTip" value="fitxa"<?= !empty($f['g_cod']) ? ' checked' : '' ?>> <?= h(t('Fitxa')) ?></label><label class="k"><input type="radio" name="tiTip" value="llistat"<?= empty($f['g_cod']) ? ' checked' : '' ?>> <?= h(t('Llistat')) ?></label>
  <label class="k"><input type="checkbox" id="tiAlta" checked> <?= h(t('Sense els de baixa')) ?></label></div>
 <div class="botons"><button type="button" data-m="pan">🖥️ <?= h(t('Pantalla')) ?></button><button type="button" data-m="imp">🖨️ <?= h(t('Impressora')) ?></button><button value="no" class="sec"><?= h(t('Cancel·lar')) ?></button></div>
</form></dialog>
<script>
(function () { var b = document.getElementById('btimp'), d = document.getElementById('dtimp'); if (!b || !d) return;
  b.addEventListener('click', function (ev) { ev.preventDefault(); d.showModal(); });
  d.addEventListener('click', function (ev) { var x = ev.target.closest('button[data-m]'); if (!x) return;
    var tip = (d.querySelector('input[name=tiTip]:checked') || {}).value || 'llistat';
    var url = 'treb_imp.php?des=' + encodeURIComponent(document.getElementById('tiDes').value.trim()) + '&fin=' + encodeURIComponent(document.getElementById('tiFin').value.trim()) + '&tip=' + tip + (document.getElementById('tiAlta').checked ? '&alta=1' : '');
    d.close();
    if (x.dataset.m === 'imp') { url += '&imprimir=1'; if (window.F360imp && F360imp.marc && F360imp.marc(url)) return; }
    var a = document.createElement('a'); a.href = '#'; a.dataset.pdf = url; a.dataset.titol = document.title; document.body.appendChild(a); a.click(); a.remove(); });
})();
</script>
<?php // 2.223 (l'usuari): botó INF amb el manual de la pantalla ?>
<div class="pmod" id="tInf" hidden onclick="if (event.target === this) this.hidden = true"><div class="pinf">
 <div class="fbcap"><b><?= h(t('Treballadors · com funciona')) ?></b><a href="#" class="fbx" onclick="document.getElementById('tInf').hidden=true;return false">✕</a></div>
 <?php foreach ([
   ['1. Entrar', "En entrar, el Codi és buit i a la dreta surt la llista dels treballadors en caselles (6 columnes x 12 files). Clica un nom per obrir la seva fitxa, o escriu el codi i prem Enter. Amb el buscador es troben pel nom o pel codi."],
   ['2. Botons de la llista', "Actius: els que treballen ara (amb presència a una botiga, a l'Obrador o a l'Oficina). Botiga, Oficina, Obrador, Externs: els d'aquell tipus. A sota, un botó per cada botiga: els treballadors d'aquella botiga. Baixes: només els de baixa. Tots: tots els de l'empresa, sense els de baixa. Impressió: Pantalla o Impressora, el llistat dels que es veuen amb on són ara, l'hora d'entrada i l'horari d'avui."],
   ['3. Nou treballador', "Amb el codi en blanc, prem Intro: proposa el número següent; el pots canviar per un altre que no existeixi. Posa el nom i desa."],
   ['4. Capçalera de la fitxa', "Codi, Nom, Data alta, Data baixa i les caselles Tenda, Obrador, Oficina i Extern (on treballa). A la dreta, la foto: «Foto» per posar-la o canviar-la (es desa de seguida) i ✖ per treure-la. Les fletxes passen a l'anterior i al següent."],
   ['5. Extern', "Marcant Extern surt el Proveïdor: escriu el codi (surt el nom) o clica la casella buida (o F2) per cercar-lo. Sense proveïdor l'extern no es pot desar. Si treus Extern, pregunta si és una Baixa (posa la data d'avui) o un Canvi de categoria (tria el Tipus a la pestanya TPV)."],
   ['6. Pestanyes', "Dades: nom complet, clau (de 4 a 7 xifres; per canviar-la s'escriu la nova), targeta RFID, adreça, DNI, telèfons, IBAN, botiga, centre de cost i comentaris. Accés Caixa, Accés Oficina i Accés Obrador: el mateix semàfor, una llista de les opcions (verd = hi pot entrar, vermell = no); es tria una línia i Sí o No, o doble clic; un títol canvia totes les seves línies. A la Caixa també Tipus, preu de l'hora extra i l'horari de cada dia. E-mail: el correu."],
   ['Contrasenya', "Les contrasenyes es guarden xifrades: ningú no les pot veure. Si algú no la sap, se'n fa una de nova amb el mòbil a l'adreça de la web acabada en /contrasenya: hi posa el DNI i el telèfon de la fitxa i rep un número a l'E-mail personal. Si no té e-mail, prem «Número per activar la contrasenya» i dona-li el número."],
   ['7. Icones de dalt', "X: esborrar el treballador (pregunta i demana la contrasenya d'un administrador o la llau mestra; si té fitxatges dels últims 4 anys no es pot esborrar, posa-li la Data Baixa). ✓: desar (Ctrl+S). Persona amb rellotge: Treballadors actius (on són i a quina hora han entrat). Llibre amb rellotge: Llibre registre de jornada (un full per treballador i mes, amb les entrades, sortides, hores i les signatures; s'ha de guardar 4 anys). Franges de colors: Conceptes de jornada (general, diumenge, vacances...). Triangle groc: Incidències (concepte Urgent / Important / Avís / Informe; de qui és: treballador, client, proveïdor, tenda o oficina, amb el seu buscador; data inicial, data final o «Sense final» si és un problema del moment, la descripció i una foto). Porta: sortir (pregunta si vols desar)."],
 ] as [$tt, $tx]) echo '<p><b>' . h(t($tt)) . '</b><br>' . h(t($tx)) . '</p>'; ?>
</div></div>
<style>
.pmod{position:fixed;inset:0;background:rgba(0,0,0,.25);display:flex;align-items:center;justify-content:center;z-index:50}.pmod[hidden]{display:none}
.pinf{background:#fffde8;border-radius:6px;padding:12px 18px;max-width:760px;width:calc(100% - 40px);max-height:calc(100vh - 60px);overflow:auto;font-size:14px;line-height:1.45;box-shadow:0 8px 30px rgba(0,0,0,.35)}
.pinf p{margin:0 0 10px}.pinf p b{color:#000}
.binf{font:700 12px/1 system-ui,sans-serif;padding:5px 8px;border:1px solid #1d56a5;border-radius:3px;background:#fff;color:#000;cursor:pointer;margin-left:8px}.binf:hover{background:#dbe8f8}
.fbcap{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}.fbx{text-decoration:none;font-size:18px;color:#333}
/* 2.209: llista de treballadors a la meitat dreta (pantalla en blanc) */
.tllista{position:absolute;top:8px;right:8px;left:190px;height:calc(100vh - 150px);min-height:300px;display:flex;flex-direction:column;gap:8px;background:#fff;border:1px solid var(--line);border-radius:8px;padding:10px}
.fcos{position:relative}
.tllista .tlcap{display:flex;gap:10px;align-items:center}
.tllista .tlcap input{flex:1;font-size:15px;padding:6px 10px}
.tllista .tlnou{background:#c8e9cb;color:#000;border:1px solid #2e7d32;border-radius:8px;padding:6px 14px;font-weight:700;text-decoration:none;white-space:nowrap}
.tllista .tlfiltres{display:flex;gap:8px;flex-wrap:wrap}
.tllista .tlfiltres button{display:flex;align-items:center;gap:6px;padding:5px 12px;background:linear-gradient(#fff,#ece6d7);color:#000;border:2px solid #cfc8b3;border-radius:12px;font:700 15px system-ui;cursor:pointer}
.tllista .tlfiltres button .ic{font-size:22px}
.tllista .tlbots button{font-size:14px;padding:4px 10px}
.tllista .tlimpw{position:relative}
.tllista .tlimpm{position:absolute;top:100%;right:0;z-index:5;display:flex;flex-direction:column;gap:6px;margin-top:4px;padding:8px;background:#fff;border:2px solid #cfc8b3;border-radius:10px;box-shadow:0 3px 10px #0003}
.tllista .tlimpm[hidden]{display:none}
.tllista .tlimpm button{white-space:nowrap}
.tllista .tlfiltres button.on{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}
/* 2.212 (l'usuari, captura de Configuració Pantalles): caselles com els botons de pantalla, 6 columnes x 12 files */
.tllista .tltrebs{flex:1;min-height:0;overflow-y:auto;display:grid;grid-template-columns:repeat(6,minmax(0,1fr));grid-template-rows:repeat(12,minmax(40px,1fr));   /* 2.869 (captura de l'usuari: noms de dues línies trepitjats): quadre de 40 px com a mínim, i si no hi cap es baixa */grid-auto-rows:0;gap:0;border:1px solid #bdb6a3}
.tllista .tltreb,.tllista .tlbuit{display:flex;align-items:center;justify-content:center;padding:0 4px;text-align:center;background:#ece9e1;border:1px solid #c9c3b2;color:#000;text-decoration:none;font:700 15px system-ui;text-transform:uppercase;line-height:1.1;overflow:hidden;word-break:break-word}
.tllista .tlbuit{background:#ece9e1}
.tllista .tltreb:hover,.tllista .tltreb:focus{border-color:#2e7d32;background:linear-gradient(#f4fbf4,#dcefdc);outline:none}
.tllista .tltreb.tlbaixa{opacity:.55}
.tllista .tltreb[hidden]{display:none}
.tfoto{display:flex;flex-direction:column;align-items:center;gap:6px}
/* 2.218 (l'usuari): les dates quadrades sota el Nom i del mateix ample plenes o buides */
.ccap > .col > .fila > label.c,.ccap .tcapd > .fila > label.c{display:grid;grid-template-columns:6.5em auto;align-items:center}
.ccap input[type="date"]{width:11em;min-width:11em;max-width:11em;box-sizing:border-box;font-variant-numeric:tabular-nums}
/* 2.229: pestanya Dades en quadres horitzontals */
.tdades{display:flex;flex-wrap:wrap;gap:10px 14px;align-items:stretch}
.tdades > fieldset{margin:0;display:flex;flex-direction:column;gap:3px}
.tdades > fieldset label.c{display:grid;grid-template-columns:6.5em auto;align-items:center}
.tdades .tdcom{flex-basis:100%}.tdades .tdcom label.c{display:flex;gap:8px;align-items:center}.tdades .tdcom label.c > span:empty{display:none}
.ccap .tprov{align-items:center;gap:8px;margin-top:4px}.ccap .tprov[hidden]{display:none}
.ccap .tprovnom{font-weight:700;width:34ch;box-sizing:border-box;padding:3px 6px;border:1px solid #c9c3b2;border-radius:3px;background:#f6f3ec;min-height:1.9em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ccap .tcats{margin-top:6px;gap:4px 18px}.ccap .tcats label.k{font-weight:700}
.dextern p{margin:0 0 12px;font-size:16px}.dextern .botons{display:flex;gap:10px;flex-wrap:wrap}
.tcapf{display:flex;gap:16px;align-items:flex-start}.tcapf .tcapd{min-width:0}
.tfmarc{width:96px;height:122px;border:1px solid #c9b79c;border-radius:6px;background:#faf7f2;display:grid;place-items:center;overflow:hidden;text-align:center;font-size:13px}
.tfmarc img{width:100%;height:100%;object-fit:cover}
.tfbot{display:flex;gap:6px}.tfbot .boto{cursor:pointer;padding:3px 10px}
</style>
<?php if (!$nou && $f): ?>
<form method="post" id="fesbT" action="treballadors.php?c=<?= (int)$cod ?>" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="esborrar"><input type="hidden" name="clau_adm" id="fesbTc"></form>
<script>
// 2.231 (l'usuari): la X esborra el treballador: pregunta i demana la contrasenya d'un administrador (o la llau mestra)
(function () {
  var b = document.getElementById('besb'); if (!b) return;
  var nom = <?= json_encode((int)$cod . ' - ' . trim((string)($f['g_des'] ?? '')), JSON_UNESCAPED_UNICODE) ?>;
  b.addEventListener('click', function () {
    (window.erpPregunta ? window.erpPregunta(<?= json_encode(t('Esborrar el treballador')) ?> + ' ' + nom + '?') : Promise.resolve(confirm(nom))).then(function (si) { if (!si) return;
      var d = document.createElement('dialog'); d.className = 'dclau';
      d.innerHTML = '<form method="dialog"><p><b></b></p><p class="mut"></p><input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="font-size:16px;width:100%"><p style="text-align:right;margin:10px 0 0"><button value="no"></button> <button value="si"></button></p></form>';
      d.querySelector('b').textContent = <?= json_encode(t('Contrasenya de l\'administrador')) ?>;
      d.querySelector('p.mut').textContent = <?= json_encode(t('Per esborrar un treballador, contrasenya d\'un administrador o la llau mestra.')) ?>;
      d.querySelector('button[value=no]').textContent = <?= json_encode(t('Cancel·lar')) ?>; d.querySelector('button[value=si]').textContent = <?= json_encode(t('Esborrar')) ?>;
      document.body.appendChild(d); var inp = d.querySelector('input');
      d.addEventListener('close', function () { var v = d.returnValue === 'si' ? inp.value : ''; d.remove(); if (!v) return;
        document.getElementById('fesbTc').value = v; try { window.__deixaSortir && window.__deixaSortir(); } catch (e) {} document.getElementById('fesbT').submit(); });
      d.showModal(); inp.focus(); }); });
})();
</script>
<?php endif; ?>
<script>
// 2.217 (l'usuari): casella Extern a dalt = Tipus «Extern» (pestanya TPV). En treure-la: «lo normal es baixa, o cambio de categoria».
(function () {
  var x = document.getElementById('tExtern'); if (!x) return;
  var radios = function () { return document.querySelectorAll('input[type="radio"][name="g_tra"]'); };
  var posa = function (v) { radios().forEach(function (r) { var on = r.value === String(v); if (r.checked !== on) { r.checked = on; if (on) r.dispatchEvent(new Event('change', { bubbles: true })); } }); };
  var canvi = function (el) { el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); };
  // 2.221: el proveïdor només es veu amb Extern marcat
  var pv = document.getElementById('tprov'), pc = document.getElementById('g_prov'), pn = document.getElementById('tprovnom');
  var mostra = function () { if (pv) pv.hidden = !x.checked; };
  if (pc) {
    pc.addEventListener('click', function () { if (pc.value.trim() === '' && window.erpCercaCamp) window.erpCercaCamp(pc); });
    pc.addEventListener('change', function () { var v = pc.value.trim(); if (v === '') { pn.textContent = ''; return; }
      fetch('api.php?f=proveidors&q=' + encodeURIComponent(v), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); })
        .then(function (d) { var p = (d.files || []).filter(function (z) { return String(z.c) === v; })[0]; pn.textContent = p ? (p.r || p.n || '') : <?= json_encode(t('No existeix aquest proveïdor')) ?>; }).catch(function () {}); });
  }
  radios().forEach(function (r) { r.addEventListener('change', function () { if (r.checked) { x.checked = r.value === '4'; mostra(); } }); });
  // sense proveïdor, l'extern no es desa (també ho mira el servidor)
  var fm = document.getElementById('fitxa');
  if (fm && pc) fm.addEventListener('submit', function (ev) { if (x.checked && pc.value.trim() === '') { ev.preventDefault(); ev.stopImmediatePropagation(); pv.hidden = false;
    (window.erpPregunta ? window.erpPregunta(<?= json_encode(t('És Extern: posa el proveïdor (F2 o la lupa per cercar-lo).')) ?>, true) : Promise.resolve(alert('Proveïdor'))).then(function () { pc.focus(); }); } }, true);
  x.addEventListener('change', function () {
    mostra();
    if (x.checked) { posa(4); if (pc) pc.focus(); return; }
    var d = document.createElement('dialog'); d.className = 'dpregunta dextern';
    d.innerHTML = '<p></p><div class="botons"><button type="button" data-r="baixa">⛔ </button><button type="button" data-r="cat">🔁 </button><button type="button" class="sec" data-r="no"></button></div>';
    d.querySelector('p').textContent = <?= json_encode(t('Deixa de ser Extern: és una baixa o un canvi de categoria?')) ?>;
    d.querySelector('[data-r="baixa"]').append(<?= json_encode(t('Baixa')) ?>);
    d.querySelector('[data-r="cat"]').append(<?= json_encode(t('Canvi de categoria')) ?>);
    d.querySelector('[data-r="no"]').textContent = <?= json_encode(t('Cancel·lar')) ?>;
    var fi = function (r) { d.close(); d.remove();
      if (r === 'no') { x.checked = true; mostra(); return; }
      if (r === 'baixa') { var b = document.querySelector('#fitxa [name="g_baja"]'); if (b) { if (!b.value) { var a = new Date(); b.value = a.getFullYear() + '-' + String(a.getMonth() + 1).padStart(2, '0') + '-' + String(a.getDate()).padStart(2, '0'); } canvi(b); b.focus(); } }
      else { posa(1); var p = document.querySelector('.pestanyes [data-p="tt"]'); if (p) p.click(); var r1 = document.querySelector('input[name="g_tra"]:checked'); if (r1) r1.focus(); } };
    d.addEventListener('click', function (ev) { var b = ev.target.closest('button[data-r]'); if (b) fi(b.dataset.r); });
    d.addEventListener('cancel', function (ev) { ev.preventDefault(); fi('no'); });
    document.body.appendChild(d); d.showModal();
  });
})();
</script>
<script>
// 2.117: foto del treballador. Es redueix al navegador (màx. 600 px, JPEG) i es desa de seguida, sense haver de Desar la fitxa.
(function () {
  var box = document.querySelector('.tfoto'); if (!box) return;
  var cod = box.dataset.cod, fit = document.getElementById('tffit'), treu = document.getElementById('tftreu'), marc = document.getElementById('tfmarc');
  var csrf = document.querySelector('#fitxa input[name="csrf"]').value;
  var envia = function (fd) { fd.append('csrf', csrf); return fetch('treballadors.php?c=' + cod, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { if (j.error) throw new Error(j.error); return j; }); };
  var avis = function (m) { (window.erpPregunta ? window.erpPregunta(m, true) : Promise.resolve(alert(m))); };
  fit.addEventListener('change', function () {
    var fl = fit.files[0]; if (!fl) return;
    var img = new Image(), u = URL.createObjectURL(fl);
    img.onload = function () {
      var k = Math.min(1, 600 / Math.max(img.width, img.height)), c = document.createElement('canvas');
      c.width = Math.round(img.width * k); c.height = Math.round(img.height * k); c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
      c.toBlob(function (b) {
        var fd = new FormData(); fd.append('foto_pujar', '1'); fd.append('foto', b, 'foto.jpg');
        envia(fd).then(function (j) { marc.innerHTML = '<img id="tfimg" alt="">'; marc.querySelector('img').src = j.url; treu.hidden = false; }).catch(function (e) { avis(e.message); });
        fit.value = '';
      }, 'image/jpeg', 0.85);
    };
    img.onerror = function () { avis(<?= json_encode(t('El fitxer no és una foto.')) ?>); fit.value = ''; };
    img.src = u;
  });
  treu.addEventListener('click', function () {
    var p = window.erpPregunta ? window.erpPregunta(<?= json_encode(t('Treure la foto d\'aquest treballador?')) ?>) : Promise.resolve(confirm(<?= json_encode(t('Treure la foto d\'aquest treballador?')) ?>));
    p.then(function (si) { if (!si) return; var fd = new FormData(); fd.append('foto_treure', '1');
      envia(fd).then(function () { marc.innerHTML = '<span class="mut">' + <?= json_encode(t('Sense foto')) ?> + '</span>'; treu.hidden = true; }).catch(function (e) { avis(e.message); }); });
  });
})();
</script>
<script>
(function () {
  var ul = document.getElementById('semafor'), ac = document.getElementById('g_acn'); if (!ul) return;
  var sel = null;
  var inc = ul.querySelector('li[data-incid]');
  // 2.675: les línies són les del menú (data-niv 0 menú, 1 opció o submenú, 2 opció d'un submenú); un títol mana sobre les que té a sota
  function fills(h) { var o = [], n = +h.dataset.niv, x = h.nextElementSibling; while (x && x.dataset.niv !== undefined && +x.dataset.niv > n) { o.push(x); x = x.nextElementSibling; } return o; }
  // 2.657 (l'usuari: «no reconoce los verdes»): un títol es posa vermell només si totes les seves línies ho són
  function titols() { [].slice.call(ul.querySelectorAll('li.tit')).reverse().forEach(function (h) { var f = fills(h).filter(function (x) { return x.dataset.p; }); if (f.length) h.classList.toggle('no', f.every(function (x) { return x.classList.contains('no'); })); }); }
  function desa() { titols(); document.getElementById('g_incid').value = inc.classList.contains('no') ? '0' : '1'; var v = {}; ul.querySelectorAll('li[data-p].no').forEach(function (li) { v[li.dataset.p] = 1; }); ac.value = JSON.stringify(Object.keys(v)); }
  function posa(no) { if (!sel) return; var li = [sel];
    if (sel.classList.contains('tit')) li = li.concat(fills(sel));   // un menú o submenú: també les seves opcions
    li.forEach(function (l) { l.classList.toggle('no', no); if (l.dataset.p) ul.querySelectorAll('li[data-p]').forEach(function (x) { if (x.dataset.p === l.dataset.p) x.classList.toggle('no', no); }); });   // la mateixa pantalla en dos llocs del menú, igual
    desa(); }
  ul.addEventListener('click', function (ev) { var li = ev.target.closest('li'); if (!li) return; if (sel) sel.classList.remove('sel'); sel = li; li.classList.add('sel'); li.focus(); });
  ul.addEventListener('dblclick', function (ev) { var li = ev.target.closest('li'); if (li) { sel = li; posa(!li.classList.contains('no')); } });
  ul.addEventListener('keydown', function (ev) {
    if (!sel) return;
    if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') { ev.preventDefault(); var n = ev.key === 'ArrowDown' ? sel.nextElementSibling : sel.previousElementSibling; if (n) n.click(); }
    if (ev.key === ' ') { ev.preventDefault(); posa(!sel.classList.contains('no')); }
  });
  document.getElementById('psi').addEventListener('click', function () { posa(false); });
  document.getElementById('pno').addEventListener('click', function () { posa(true); });
  // 2.653: totes les línies del semàfor de cop (no l'avís d'incidències, que no és un accés)
  function tot(no) { ul.querySelectorAll('li[data-niv]').forEach(function (l) { l.classList.toggle('no', no); }); desa(); }
  document.getElementById('ptot').addEventListener('click', function () { tot(false); });
  document.getElementById('pres').addEventListener('click', function () { tot(true); });
  desa();
})();
// 2.653 (l'usuari: «por cuántos iconos están en verde en la pantalla del semàfor, en Caixa, Oficina, Obrador»): el compte a cada pestanya, al moment.
// Oficina i Obrador compten com la pantalla a mida (pagines_verdes + franges_rajola / obPocs): d'1 a <?= MENU_POCS ?>, botons grossos.
(function () {
  var T = <?= json_encode(['verd' => t('en verd'), 'gros' => t('veurà la pantalla amb només aquests botons, grossos'), 'menu' => t('veurà el menú de sempre'), 'cap' => t('no podrà entrar a res'), 'fun' => t('icones de Funcions')], JSON_UNESCAPED_UNICODE) ?>, MAX = <?= MENU_POCS ?>;
  function oficina(ul) { var k = {}; ul.querySelectorAll('li[data-k]').forEach(function (li) { if (!li.classList.contains('no')) k[li.dataset.k] = 1; }); return Object.keys(k).length; }   // 2.657: mana cada línia, no el títol
  function simple(ul, sel) { return [].filter.call(ul.querySelectorAll(sel), function (li) { return !li.classList.contains('no'); }).length; }
  // 2.743: Caixa = les icones de Funcions (Caixa 5.03: fins a 9, grosses)
  var P = [['tt', 'semcaixa', function (ul) { return simple(ul, 'li[data-f]'); }, true, 'menu', 9], ['to', 'semafor', oficina, true, 'menu'], ['tob', 'semobrador', function (ul) { return simple(ul, 'li[data-k]'); }, true, 'cap']];
  P.forEach(function (x) {
    var ul = document.getElementById(x[1]), b = document.querySelector('.pestanyes [role="tab"][data-p="' + x[0] + '"]'); if (!ul || !b) return;
    var base = b.textContent, pp = document.createElement('p'); pp.className = 'semcompte'; ul.parentNode.insertBefore(pp, ul.parentNode.firstChild);
    function fes() { var n = x[2](ul); b.textContent = base + ' (' + n + ')';
      pp.textContent = '🟢 ' + n + ' ' + T.verd + (x[3] ? ' → ' + (n === 0 ? T[x[4]] : n <= (x[5] || MAX) ? T.gros : T.menu) + (x[5] ? ' (' + T.fun + ')' : '') : ''); }
    new MutationObserver(fes).observe(ul, { subtree: true, attributes: true, attributeFilter: ['class'] }); fes();
  });
})();
// 2.766 (l'usuari, amb una captura: «quan obrim carpeta, la pantalla de semàfors s'obre fins a dalt; si caben dues columnes, millor al costat» ·
//   «la pantalla era perquè veiessis com la vull de gran, que es vegi tot»): Accés Caixa / Oficina / Obrador → el semàfor ocupa tota la dreta, des de dalt de la fitxa
(function () {
  var f = document.getElementById('fitxa'); if (!f) return;
  ['semcaixa', 'semafor', 'semobrador'].forEach(function (id) { var u = document.getElementById(id), d = u && u.closest('.dues > div'); if (d) d.classList.add('semdret'); });
  function mira() {
    var s = document.querySelector('.pestanyes [role="tab"][aria-selected="true"]'), k = s && s.dataset.p;
    var on = ['tt', 'to', 'tob'].indexOf(k) >= 0 && innerWidth >= 1000;
    f.classList.toggle('semobert', on);
    if (on) f.style.setProperty('--semH', Math.max(420, innerHeight - f.getBoundingClientRect().top - 24) + 'px');
  }
  document.addEventListener('click', function (e) { if (e.target.closest('.pestanyes [role="tab"]')) setTimeout(mira, 0); });
  document.addEventListener('keyup', function () { setTimeout(mira, 0); });
  addEventListener('resize', mira); setTimeout(mira, 0); setTimeout(mira, 400);
})();
</script>
<style>
@media (min-width:1000px){
#fitxa.semobert{position:relative;min-height:var(--semH,80vh)}
#fitxa.semobert > .ccap,#fitxa.semobert > .pestanyes,#fitxa.semobert > section{max-width:470px;box-sizing:border-box}
#fitxa.semobert section{overflow-x:auto}
#fitxa.semobert section .dues{display:block}
#fitxa.semobert .semdret{position:absolute;top:0;right:0;bottom:0;left:490px;z-index:2;display:flex;flex-direction:column;gap:10px;background:#fff;padding:4px 6px 6px;overflow:auto}
#fitxa.semobert .semdret .semcompte{font-size:28px;padding:8px 16px;border-width:3px;border-radius:12px}
#fitxa.semobert .semdret .semafor-eines{flex-wrap:wrap;gap:12px}
#fitxa.semobert .semdret .semafor-eines button{font-size:24px;font-weight:700;padding:10px 20px;color:#000;border-radius:10px}
#fitxa.semobert .semdret .semafor-eines .mut{font-size:18px}
#fitxa.semobert .semdret ul.semafor{flex:none;max-height:none;overflow:visible;column-width:440px;column-gap:30px;column-fill:balance;padding:8px}
#fitxa.semobert .semdret ul.semafor li{break-inside:avoid;font-size:22px;padding:4px 6px;color:#000}
#fitxa.semobert .semdret ul.semafor li.no{color:#8a1c1c}
#fitxa.semobert .semdret ul.semafor .llum{width:20px;height:20px;min-width:20px}
#fitxa.semobert .semdret ul.semafor .snum{font-size:15px;min-width:24px;line-height:22px;border-radius:12px}
}
#ttipus[hidden]{display:none}
</style>
<style>.semafor-eines .semtot{color:#000;font-weight:700}.semcompte{margin:0 0 6px;font-weight:700;font-size:17px;color:#000;background:#e9f7ea;border:2px solid #2e7d32;border-radius:8px;padding:4px 10px}</style>
<?php endif; ?>
<?php finestra_fi(); foot();
