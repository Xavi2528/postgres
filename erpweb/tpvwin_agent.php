<?php
// El programa «fleca360 TPVWIN» de la caixa de cada botiga parla amb aquesta pàgina (2.307, 02/12/2026; veure inc/tpvwin.php):
//   ?a=alta   {codi, pc, versio}                → amb el codi de 6 xifres de Utilitats › Revisió › Connexió tpvwin, torna la clau, la botiga i «des de»
//   ?a=estat  {pc, versio, carpeta, error}      → apunta que és viu (cada 20 s) i li torna la botiga, «des de» i les taules
//   ?a=pujar  {taula, any, files: [{camp: valor}]} → afegeix a la base les files que hi falten (per la clau de la taula); torna quantes han entrat
// La clau va a la capçalera X-Tpvw-Token; a la base només se'n guarda el hash. Res no es canvia ni s'esborra: només s'afegeix.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/facwin_taules.php';
require __DIR__ . '/inc/tpvwin.php';
require __DIR__ . '/inc/credits.php';
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['error' => 'POST'], 405);
$d = json_decode((string)file_get_contents('php://input'), true) ?: [];
$a = (string)($_GET['a'] ?? '');
$ip = mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
try {
    tpvw_taules();
    if ($a === 'alta') {
        $codi = preg_replace('/\D/', '', (string)($d['codi'] ?? ''));
        if (strlen($codi) !== 6 || freno_bloqueado('tpvwalta')) json_out(['error' => 'Codi no vàlid.']);
        $ag = q1('SELECT * FROM tpvwin_agent WHERE codi = ? AND codi_fins > NOW() LIMIT 1', [$codi]);
        if (!$ag) { freno_fallo('tpvwalta'); json_out(['error' => "Aquest codi no existeix o ja ha caducat: a l'Oficina, Utilitats › Revisió › Connexió tpvwin › Nova connexió."]); }
        freno_ok('tpvwalta');
        $tok = bin2hex(random_bytes(32)); $pc = mb_substr(trim((string)($d['pc'] ?? '')), 0, 60);
        ex('UPDATE tpvwin_agent SET token_h = ?, codi_fins = NULL, pc = ?, ip = ?, versio = ?, vist = NOW(), error = NULL WHERE id = ?',
           [hash('sha256', $tok), $pc, $ip, mb_substr((string)($d['versio'] ?? ''), 0, 10), (int)$ag['id']]);
        registre('tpvwin_alta', 'Botiga ' . (int)$ag['botiga'] . ' · ' . $pc, 'fleca360 TPVWIN');
        json_out(['ok' => 1, 'token' => $tok, 'botiga' => (int)$ag['botiga'], 'nom' => (string)$ag['nom'], 'des' => (string)$ag['des']]);
    }
    $tok = (string)($_SERVER['HTTP_X_TPVW_TOKEN'] ?? '');
    $ag = preg_match('/^[a-f0-9]{64}$/', $tok) ? q1('SELECT * FROM tpvwin_agent WHERE token_h = ?', [hash('sha256', $tok)]) : null;
    if (!$ag) json_out(['error' => "Aquest ordinador ja no està donat d'alta a l'Oficina (Utilitats › Revisió › Connexió tpvwin).", 'baixa' => 1], 401);
    $id = (int)$ag['id']; $bot = (int)$ag['botiga']; $des = (string)($ag['des'] ?? '');
    if ($a === 'estat') {
        $err = mb_substr(trim((string)($d['error'] ?? '')), 0, 250);
        ex('UPDATE tpvwin_agent SET vist = NOW(), ip = ?, versio = ?, pc = ?, error = ? WHERE id = ?',
           [$ip, mb_substr((string)($d['versio'] ?? ''), 0, 10), mb_substr(trim((string)($d['pc'] ?? $ag['pc'])), 0, 60), $err !== '' ? $err : null, $id]);
        json_out(['ok' => 1, 'botiga' => $bot, 'nom' => (string)$ag['nom'], 'des' => $des, 'taules' => TPVW_TAULES, 'segons' => TPVW_SEGONS, 'nit_de' => TPVW_NIT_DE, 'nit_fins' => TPVW_NIT_FINS]);
    }
    if ($a === 'pujar') {
        $taula = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($d['taula'] ?? '')));
        if (!isset(TPVW_TAULES[$taula])) json_out(['error' => 'Taula no permesa: ' . $taula], 400);
        $any = (int)($d['any'] ?? 0); if ($any < 2000 || $any > 2100) json_out(['error' => 'Any no vàlid.'], 400);
        $files = is_array($d['files'] ?? null) ? array_slice($d['files'], 0, 3000) : [];
        $dst = tpvw_desti($taula, $bot);
        // 2.308: una taula que aquí no és de botiga (p. ex. els textos o els missatges, si són els de l'Oficina) no s'hi grava: es diu i prou
        if (!$dst[0]) json_out(['ok' => 1, 'rebudes' => count($files), 'entrades' => 0, 'actualitzades' => 0, 'salta' => $taula . ': ' . $dst[1]]);
        [$q, $cols, $pk, $auto, $doc, $dc, $colBot] = $dst;
        $dcol = TPVW_TAULES[$taula];
        $bons = [];
        foreach ($files as $fl) {
            if (!is_array($fl)) continue;
            $f = [];
            foreach ($fl as $k => $v) { $k = strtolower((string)$k); if (isset($cols[$k]) && (is_scalar($v) || $v === null)) $f[$k] = is_bool($v) ? (int)$v : $v; }
            if (isset($cols['any'])) $f['any'] = $any;
            $f[$colBot] = $bot;
            if ($auto) unset($f[$auto]);
            if ($des !== '' && $dcol !== '' && isset($cols[$dcol]) && ($f[$dcol] ?? null) !== null && (string)$f[$dcol] < $des) continue;   // d'abans de «des de»: no
            $bons[] = $f;
        }
        require_once __DIR__ . '/inc/vf_docs.php'; $bons = vf_treu_registrades(db(), (string)$q, $bons);   // 2.546: VeriFactu (apagat)
        $entrades = 0; $actualitzades = 0;
        // 2.817: abans d'entrar els encàrrecs del tpvwin, els de la web i els obsequis dels Amics que tinguin el mateix número canvien de número (si no, es trepitjaven)
        if (($q === 't71enc' || $q === 't71encl') && $bons) { require_once __DIR__ . '/inc/botigaweb.php'; bw_aparta_web($bot, $any, array_column($bons, 'tpv_doc')); }
        // 2.789.7: un crèdit que es cobra al tpvwin ja no entra com una fila nova (la pendent s'hi quedava): actualitza la que hi ha
        if ($q === 't44cre') { [$falten, $can] = cre_separa($bot, $bons); $actualitzades = cre_canvia($bot, $can); }
        else $falten = $bons ? fw_falten($dst, $bons) : [];
        // 2.346 (03/12/2026, l'usuari: «cuando van entrando los datos podría grabar los segundos en el ticket cogiendo el tiempo del server»):
        // el tpvwin només guarda HH:MM. El programa envia cada 5 s, així que el tiquet NOU d'avui que arriba ara pren l'hora del servidor
        // amb els segons (si l'HH:MM del tiquet és a menys de 3 minuts de l'hora del servidor; si no, p. ex. tiquets endarrerits, es deixa com ve).
        $ambSeg = $taula === 'T21CAB' && isset($cols['tpv_hor']);
        if ($ambSeg) {
            $avui = date('Y-m-d'); $araMin = (int)date('G') * 60 + (int)date('i');
            foreach ($falten as $i => $fl) {
                if ((string)($fl['tpv_fec'] ?? '') !== $avui || !preg_match('/^(\d{1,2}):(\d{2})$/', trim((string)($fl['tpv_hor'] ?? '')), $m)) continue;
                if (abs((int)$m[1] * 60 + (int)$m[2] - $araMin) <= 3) $falten[$i]['tpv_hor'] = date('H:i:s');
            }
        }
        // El programa només envia les files NOVES o que han CANVIAT al tpvwin (p. ex. l'encàrrec que es recull i passa a servit):
        // les que ja hi són (mateixa clau) s'actualitzen amb el que diu el tpvwin. Sense clau (T42MOV) només s'afegeix.
        if ($pk && count($bons) > count($falten)) {
            $nou = []; foreach ($falten as $fl) { $k = fw_clau($fl, $pk); if ($k !== null) $nou[$k] = true; }
            db()->beginTransaction();
            try {
                foreach ($bons as $fl) {
                    $k = fw_clau($fl, $pk); if ($k === null || isset($nou[$k])) continue;
                    // 2.346: si el tiquet ja hi és, l'HH:MM del tpvwin no esborra els segons que s'hi van posar en entrar
                    if ($ambSeg && preg_match('/^\d{1,2}:\d{2}$/', trim((string)($fl['tpv_hor'] ?? '')))) unset($fl['tpv_hor']);
                    $set = array_values(array_diff(array_keys($fl), $pk)); if (!$set) continue;
                    $pp = []; foreach ($set as $c) $pp[] = $fl[$c] ?? null; foreach ($pk as $c) $pp[] = $fl[$c];
                    $actualitzades += ex("UPDATE `$q` SET " . implode(', ', array_map(fn($c) => "`$c` = ?", $set)) . ' WHERE ' . implode(' AND ', array_map(fn($c) => "`$c` = ?", $pk)), $pp);
                }
                db()->commit();
            } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
        }
        if ($falten) {
            // totes les files amb les mateixes columnes (les que falten d'una fila, a NULL)
            $cs = []; foreach ($falten as $f) foreach ($f as $c => $v) $cs[$c] = true; $cs = array_keys($cs);
            $llista = implode(',', array_map(fn($c) => "`$c`", $cs)); $un = '(' . implode(',', array_fill(0, count($cs), '?')) . ')';
            db()->beginTransaction();
            try {
                foreach (array_chunk($falten, 200) as $bloc) {
                    $pp = []; foreach ($bloc as $r) foreach ($cs as $c) $pp[] = $r[$c] ?? null;
                    $entrades += ex("INSERT IGNORE INTO `$q` ($llista) VALUES " . implode(',', array_fill(0, count($bloc), $un)), $pp);
                }
                db()->commit();
            } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
        }
        $txt = date('d/m H:i') . " $taula $any: " . $entrades . ' noves, ' . $actualitzades . ' canviades';
        if ($entrades + $actualitzades > 0) ex('UPDATE tpvwin_agent SET vist = NOW(), ult_entrada = NOW(), entrades = entrades + ?, darrer = ? WHERE id = ?', [$entrades + $actualitzades, mb_substr($txt, 0, 250), $id]);
        else ex('UPDATE tpvwin_agent SET vist = NOW() WHERE id = ?', [$id]);
        json_out(['ok' => 1, 'rebudes' => count($files), 'entrades' => $entrades, 'actualitzades' => $actualitzades]);
    }
    json_out(['error' => 'a?'], 400);
} catch (Throwable $e) {
    error_log('erpweb tpvwin_agent: ' . $e->getMessage());
    json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : 'Error del servidor.'], 500);
}
