<?php
// El programa «fleca360 Impressió» de cada ordinador parla amb aquesta pàgina (2.149, 27/11/2026; veure inc/impressores.php):
//   ?a=alta  {codi, pc}            → amb el codi de 6 xifres d'Utilitats › Impressores, torna la clau (token) del programa
//   ?a=cua   {imps?, versio, pc}   → apunta que és viu (i les seves impressores) i li dona la feina pendent (com a molt 3 documents)
//   ?a=fet   {id, error}           → com ha anat un document
// La clau va a la capçalera X-Imp-Token; a la base només se'n guarda el hash.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/impressores.php';
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['error' => 'POST'], 405);
$d = json_decode((string)file_get_contents('php://input'), true) ?: [];
$a = (string)($_GET['a'] ?? '');
try {
    imp_taules();
    if ($a === 'alta') {
        $codi = preg_replace('/\D/', '', (string)($d['codi'] ?? ''));
        if (strlen($codi) !== 6 || freno_bloqueado('impalta')) json_out(['error' => t('Codi no vàlid.')]);
        $ag = q1('SELECT * FROM imp_agent WHERE codi = ? AND codi_fins > NOW() LIMIT 1', [$codi]);
        if (!$ag) { freno_fallo('impalta'); json_out(['error' => t('Aquest codi no existeix o ja ha caducat: a l\'Oficina, Utilitats › Impressores › Afegir ordinador.')]); }
        freno_ok('impalta');
        $tok = bin2hex(random_bytes(32)); $pc = mb_substr(trim((string)($d['pc'] ?? '')), 0, 60);
        $nom = trim((string)$ag['nom']) !== '' ? (string)$ag['nom'] : ($pc !== '' ? mb_substr($pc, 0, 40) : 'PC ' . $ag['id']);
        ex('UPDATE imp_agent SET token_h = ?, codi = NULL, codi_fins = NULL, pc = ?, nom = ?, vist = NOW(), ip = ?, versio = ?, demana_imps = 1 WHERE id = ?',
           [hash('sha256', $tok), $pc, $nom, mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), mb_substr((string)($d['versio'] ?? ''), 0, 10), (int)$ag['id']]);
        registre('impressio_alta', "Ordinador $nom ($pc)", 'fleca360 Impressió');
        json_out(['ok' => 1, 'token' => $tok, 'nom' => $nom]);
    }
    $tok = (string)($_SERVER['HTTP_X_IMP_TOKEN'] ?? '');
    $ag = preg_match('/^[a-f0-9]{64}$/', $tok) ? q1('SELECT * FROM imp_agent WHERE token_h = ?', [hash('sha256', $tok)]) : null;
    if (!$ag) json_out(['error' => t('Aquest ordinador ja no està donat d\'alta a l\'Oficina (Utilitats › Impressores).'), 'baixa' => 1], 401);
    $id = (int)$ag['id'];
    if ($a === 'cua') {
        $set = 'vist = NOW(), ip = ?, versio = ?'; $p = [mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), mb_substr((string)($d['versio'] ?? ''), 0, 10)];
        if (isset($d['imps']) && is_array($d['imps'])) {
            $imps = array_values(array_slice(array_filter(array_map(fn($x) => mb_substr(trim((string)$x), 0, 120), $d['imps']), fn($x) => $x !== ''), 0, 60));
            $set .= ', imps = ?, demana_imps = 0'; $p[] = json_encode($imps, JSON_UNESCAPED_UNICODE);
        }
        $p[] = $id; ex("UPDATE imp_agent SET $set WHERE id = ?", $p);
        // la feina que s'havia donat fa més de 2 minuts i no ha tornat (el programa s'ha tancat a mig fer) es torna a donar una vegada
        ex("UPDATE imp_cua SET estat = 'P' WHERE agent = ? AND estat = 'I' AND enviat < NOW() - INTERVAL 2 MINUTE AND creat > NOW() - INTERVAL 10 MINUTE", [$id]);
        ex("UPDATE imp_cua SET estat = 'E', error = ? WHERE agent = ? AND estat IN ('P', 'I') AND creat < NOW() - INTERVAL 10 MINUTE", [t('L\'ordinador no l\'ha imprès en 10 minuts.'), $id]);
        $f = q("SELECT id, imp, mode, copies, calaix, doble, doc, html, text FROM imp_cua WHERE agent = ? AND estat = 'P' ORDER BY id LIMIT 3", [$id]);
        if ($f) ex("UPDATE imp_cua SET estat = 'I', enviat = NOW() WHERE id IN (" . implode(',', array_map(fn($x) => (int)$x['id'], $f)) . ')');
        json_out(['ok' => 1, 'feines' => $f, 'imps' => (int)$ag['demana_imps']]);
    }
    if ($a === 'fet') {
        $err = mb_substr(trim((string)($d['error'] ?? '')), 0, 250);
        // 2.162 (l'usuari: «el detalle de las impresiones, si se guardan un mes, pueden ocupar mucho disco; pueden ser 5000 líneas»):
        // del que s'ha imprès bé només en queda la línia (hora, document, impressora, qui); el contingut (html i text) s'esborra
        ex("UPDATE imp_cua SET estat = ?, fet = NOW(), error = ?, html = IF(? = 'F', NULL, html), text = IF(? = 'F', NULL, text) WHERE id = ? AND agent = ?",
           [$err === '' ? 'F' : 'E', $err === '' ? null : $err, $err === '' ? 'F' : 'E', $err === '' ? 'F' : 'E', (int)($d['id'] ?? 0), $id]);
        if (random_int(1, 50) === 1) {   // de tant en tant: fora el contingut dels que van fallar fa més de 7 dies i les línies de més de 40 dies
            ex("UPDATE imp_cua SET html = NULL, text = NULL WHERE estat = 'E' AND creat < NOW() - INTERVAL 7 DAY AND (html IS NOT NULL OR text IS NOT NULL) LIMIT 500");
            ex('DELETE FROM imp_cua WHERE creat < NOW() - INTERVAL 40 DAY LIMIT 2000');
        }
        json_out(['ok' => 1]);
    }
    json_out(['error' => 'a?'], 400);
} catch (Throwable $e) { error_log('erpweb impagent: ' . $e->getMessage()); json_out(['error' => t('Error del servidor.')], 500); }
