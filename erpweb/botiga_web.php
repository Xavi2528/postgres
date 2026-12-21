<?php
// Botigues Caixa › Botiga web (ERP 2.397, 04/12/2026): la BOTIGA WEB D'ENCÀRRECS dels clients (adreça /encarrecs, encarrec_web.php).
//   - Configuració: activa, títol i text, Bizum (mòbil i titular), antelació per defecte, quants dies endavant, tarifa, botigues.
//   - Grups (l'usuari: «la idea son dos grupos y 4 a 6 artículos por grupo»): nom del grup i els seus articles.
//     Els articles de diada / oferta surten només a les seves dates, amb l'«Antelació web (hores)» de Control de quantitat de l'article.
//   - Encàrrecs web: els fets per internet; «💶 Bizum rebut» quan arriben els diners → la primera línia de l'encàrrec diu PAGAT.
// 2.416 (05/12/2026, l'usuari: «además hemos de hacerlo más fácil» → «Montarla en Oficina»): una sola pantalla per passos amb, a dalt,
//   la llista del que falta (✔ / ✖): ① diades i ofertes (s'editen aquí mateix: a la web, dates, recollida, antelació, màxim; abans només a
//   Articles › Compost Caixa › Control de quantitat), ② botigues en quadres (totes marcades = totes), ③ pagament, ④ obrir-la.
//   La resta (textos, altres empreses, grups de cada dia) a «Més opcions».
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/botigaweb.php';
require_login();
const BW_GRUPS = 4, BW_ARTS = 6, BW_EXT = 4;
$msg = ''; $err = '';
try { bw_taules(); } catch (Throwable $e) { $err = motivo_bd($e); }

/** Diades i ofertes que encara no han acabat (amb o sense llista), per editar-les aquí. */
function bwp_diades(): array {
    try {
        return q("SELECT c.art_cod, c.tipus, c.fec1, c.fec2, c.maxim, c.hores, c.web, c.rec1, c.rec2, a.art_des,
                         (SELECT COUNT(*) FROM cen_t11artm m WHERE m.art_cod = c.art_cod) narts
                  FROM art_control c LEFT JOIN articles a ON a.art_cod = c.art_cod
                  WHERE c.tipus IN ('D', 'O') AND (c.fec2 IS NULL OR c.fec2 >= CURDATE()) ORDER BY c.fec1, c.art_cod");
    } catch (Throwable $e) { error_log('erpweb botiga_web diades: ' . $e->getMessage()); return []; }
}
/** 2.503 (l'usuari: «que es pugui modificar el compost des d'aquí»): els articles de la diada (cen_t11artm), com Compost Caixa de la fitxa de l'article.
 *  $rows: [['id' => '', 'art' => '', 'can' => '', 'x' => '1'?], …] */
function bwp_compost_desar(int $cod, array $rows, string $nom): void {
    $vistes = [];
    // 2.780: el stock de cada article («buit» = sense límit propi)
    $ambStk = false; foreach ($rows as $r) if (is_array($r) && array_key_exists('stk', $r)) $ambStk = true;
    if ($ambStk) ex('DELETE FROM diada_stock WHERE art_cod = ?', [$cod]);
    foreach ($rows as $r) if (!empty($r['x']) && (int)($r['id'] ?? 0) > 0) ex('DELETE FROM cen_t11artm WHERE id = ? AND art_cod = ?', [(int)$r['id'], $cod]);
    foreach ($rows as $r) {
        if (!is_array($r) || !empty($r['x'])) continue;
        $id = (int)($r['id'] ?? 0); $art = trim((string)($r['art'] ?? '')); $can = trim(str_replace(',', '.', (string)($r['can'] ?? '')));
        if ($art === '') { if ($id > 0) ex('DELETE FROM cen_t11artm WHERE id = ? AND art_cod = ?', [$id, $cod]); continue; }
        if (!ctype_digit($art)) throw new RuntimeException("$nom: el codi d'article «$art» no és un número.");
        $a = (int)$art; if ($a === $cod) throw new RuntimeException("$nom: la diada no pot ser un dels seus articles.");
        if ($can !== '' && (!is_numeric($can) || (float)$can < 0)) throw new RuntimeException("$nom: la quantitat de l'article $a no és correcta.");
        $x = q1('SELECT art_des FROM articles WHERE art_cod = ?', [$a]);
        if (!$x && $id > 0) $x = q1('SELECT art_des FROM cen_t11artm WHERE id = ? AND art_cod = ? AND art_codm = ?', [$id, $cod, $a]);
        if (!$x) throw new RuntimeException("$nom: l'article $a no existeix.");
        if (isset($vistes[$a])) throw new RuntimeException("$nom: l'article $a surt dues vegades."); $vistes[$a] = 1;
        $vals = [$a, mb_substr((string)$x['art_des'], 0, 25), $can === '' ? 0 : round((float)$can, 3)];
        if ($id > 0) ex('UPDATE cen_t11artm SET art_codm = ?, art_des = ?, art_can = ? WHERE id = ? AND art_cod = ?', array_merge($vals, [$id, $cod]));
        else ex('INSERT INTO cen_t11artm (art_cod, art_codm, art_des, art_can) VALUES (?, ?, ?, ?)', array_merge([$cod], $vals));
        $stk = trim((string)($r['stk'] ?? ''));
        if ($stk !== '') {
            if (!ctype_digit($stk) || (int)$stk > 99999) throw new RuntimeException("$nom: l'stock de l'article $a ha de ser un número sencer.");
            ex('INSERT INTO diada_stock (art_cod, art_codm, stk) VALUES (?, ?, ?)', [$cod, $a, (int)$stk]);
        }
    }
}
/** Valida i desa una diada / oferta (les mateixes normes que Articles › Compost Caixa › Control de quantitat). */
function bwp_diada_desar(int $cod, array $p, string $nom): void {
    $tip = in_array($p['tip'] ?? '', ['D', 'O'], true) ? (string)$p['tip'] : 'D';
    $d = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($p[$k] ?? '')) ? (string)$p[$k] : null;
    $f1 = $d('f1'); $f2 = $d('f2'); $r1 = $d('r1'); $r2 = $d('r2');
    $mx = trim(str_replace(',', '.', (string)($p['max'] ?? '')));
    if ($mx !== '' && !is_numeric($mx)) throw new RuntimeException("$nom: la quantitat màxima no és un número.");
    $mx = $mx === '' ? null : round((float)$mx, 3);
    $ho = trim((string)($p['hores'] ?? ''));
    if ($ho !== '' && (!ctype_digit($ho) || (int)$ho > 720)) throw new RuntimeException("$nom: l'antelació són hores (de 0 a 720).");
    $ho = $ho === '' ? null : (int)$ho;
    if (!$f1) throw new RuntimeException("$nom: posa el dia que comença («Del dia»).");
    if ($f2 && $f1 > $f2) throw new RuntimeException("$nom: «Al dia» és abans de «Del dia».");
    if ($tip === 'D' && ($mx === null || $mx <= 0)) throw new RuntimeException("$nom: a la diada cal posar la quantitat màxima.");
    if ($mx !== null && $mx <= 0) throw new RuntimeException("$nom: la quantitat màxima ha de ser més gran que 0.");
    if (!empty($p['web']) && !q1('SELECT 1 x FROM cen_t11artm WHERE art_cod = ? LIMIT 1', [$cod])) throw new RuntimeException("$nom: l'article no té la llista d'articles que compten (fitxa de l'article › Compost Caixa).");
    if ($r1 && !$r2) $r2 = $r1; if ($r2 && !$r1) $r1 = $r2;
    // 2.419 (l'usuari: «las fechas son las de recogida, sólo valen éstas»): a la web, sense dies de recollida no es pot demanar
    // 2.425: sense Recollida, es recull els dies de la diada (Del dia – Al dia)
    if ($r1) {
        if ($r1 > $r2) throw new RuntimeException("$nom: la recollida «al dia» és abans de «del dia».");
        // 2.426: la recollida pot ser després de l'últim dia d'encàrrecs
        if ($r1 < $f1) throw new RuntimeException("$nom: la recollida no pot ser abans del primer dia d'encàrrecs.");
    }
    ex('INSERT INTO art_control (art_cod, tipus, fec1, fec2, maxim, hores, web, rec1, rec2) VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE tipus = VALUES(tipus), fec1 = VALUES(fec1), fec2 = VALUES(fec2), maxim = VALUES(maxim), hores = VALUES(hores), web = VALUES(web), rec1 = VALUES(rec1), rec2 = VALUES(rec2)',
       [$cod, $tip, $f1, $f2, $mx, $ho, !empty($p['web']) ? 1 : 0, $r1, $r2]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$err) {
    csrf_check();
    try {
        if (isset($_POST['desbloquejar'])) {   // 2.401 (l'usuari: «desbloquea»): els encàrrecs fets fins ara ja no compten per al fre
            $n = ex('UPDATE web_enc SET lim = 0 WHERE lim = 1');
            registre('botiga_web_desbloquejar', "$n encàrrecs");
            $msg = 'Desbloquejat: ja es poden tornar a fer encàrrecs des de qualsevol mòbil.';
        } elseif (isset($_POST['provamail'])) {   // 2.422: correu de prova amb la configuració desada
            $pa = trim((string)($_POST['provamail_a'] ?? ''));
            if (!filter_var($pa, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $pa)) throw new RuntimeException('Correu de prova: escriu l\'email on l\'has de rebre.');
            bw_conf_desar(['prova_a' => $pa]);   // 2.423 (l'usuari: «¿no queda grabado el email de prueba?»)
            $e = bw_mail_prova($pa);
            if ($e !== '') throw new RuntimeException('El correu de prova no s\'ha pogut enviar: ' . $e);
            registre('botiga_web_provamail', $pa);
            $msg = 'Correu de prova enviat a ' . $pa . '. Mira que arribi a la safata d\'entrada (no a correu brossa).';
        } elseif (isset($_POST['cli_desar']) || isset($_POST['cli_esb'])) {
            // 2.496 (l'usuari: «deixa'm donar d'alta clients web»): alta / modificar / esborrar una fitxa de client web (clau = telèfon)
            $tel = preg_replace('/\D/', '', (string)($_POST['cli_tel'] ?? '')); if (strlen($tel) === 11 && str_starts_with($tel, '34')) $tel = substr($tel, 2);
            if (!preg_match('/^[6789]\d{8}$/', $tel)) throw new RuntimeException('Client web: el telèfon ha de tenir 9 xifres.');
            if (isset($_POST['cli_esb'])) {
                ex('DELETE FROM web_cli WHERE tel = ?', [$tel]); registre('client_web', 'esborrat a l\'Oficina · tel. ' . $tel);
                $msg = 'Client web esborrat.';
            } else {
                $nom = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($_POST['cli_nom'] ?? ''))), 0, 25);
                if (mb_strlen($nom) < 2) throw new RuntimeException('Client web: escriu el nom.');
                $em = trim((string)($_POST['cli_email'] ?? ''));
                if ($em !== '' && (mb_strlen($em) > 80 || !filter_var($em, FILTER_VALIDATE_EMAIL))) throw new RuntimeException('Client web: l\'email no és correcte (o deixa\'l buit).');
                $bo = (int)($_POST['cli_bot'] ?? 0) ?: null; $ara = date('Y-m-d H:i:s');
                $ja = q1('SELECT 1 x FROM web_cli WHERE tel = ?', [$tel]);
                // 2.506 (l'usuari: «un camp nou de 45 espais per donar la salutació: si està en blanc la poses tu, si està omplert el que hi posi»)
                $sal = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($_POST['cli_salut'] ?? ''))), 0, 45);
                if ($ja) ex('UPDATE web_cli SET nom = ?, email = ?, botiga = ?, salut = ? WHERE tel = ?', [$nom, $em !== '' ? $em : null, $bo, $sal !== '' ? $sal : null, $tel]);
                else ex('INSERT INTO web_cli (tel, nom, email, primer, ultim, n, total, botiga, salut) VALUES (?, ?, ?, ?, ?, 0, 0, ?, ?)', [$tel, $nom, $em !== '' ? $em : null, $ara, $ara, $bo, $sal !== '' ? $sal : null]);
                registre('client_web', ($ja ? 'modificat' : 'alta') . ' a l\'Oficina · ' . $nom . ' · tel. ' . $tel);
                $msg = $ja ? 'Client web modificat.' : 'Client web donat d\'alta.';
            }
        } elseif (isset($_POST['enc_prep'])) {
            // 2.505: etapa 2 «Preparat i enviat a la botiga»: queda qui ho ha marcat (el treballador de la sessió)
            $id = (int)$_POST['enc_prep']; $qui = (string)($_SESSION['treb_nom'] ?? $_SESSION['usuari'] ?? 'Oficina');
            $w = q1('SELECT w.id, w.tienda, w.`any` a, w.tpv_doc, e.tpv_tic FROM web_enc w JOIN t71enc e ON e.tienda = w.tienda AND e.`any` = w.`any` AND e.tpv_doc = w.tpv_doc WHERE w.id = ?', [$id]);
            if (!$w) throw new RuntimeException('Aquest encàrrec ja no hi és (anul·lat).');
            if (trim((string)$w['tpv_tic']) !== '') throw new RuntimeException('Aquest encàrrec ja està entregat.');
            ex('UPDATE web_enc SET prep = ?, prep_per = ? WHERE id = ? AND prep IS NULL', [date('Y-m-d H:i:s'), mb_substr($qui, 0, 40), $id]);
            registre('encarrec_web_preparat', 'ENC ' . (int)$w['tienda'] . '-' . (int)$w['a'] . '-' . (int)$w['tpv_doc'] . ' · ' . $qui);
            $msg = 'Encàrrec ' . (int)$w['tienda'] . '-' . (int)$w['a'] . '-' . (int)$w['tpv_doc'] . ' preparat i enviat a la botiga (' . $qui . ').';
        } elseif (isset($_POST['neteja_fall'])) {   // 2.820 (l'usuari: «ahora borra también los encargos fallidos»): només buida la llista web_fall
            $clau = trim((string)($_POST['clau_mestra'] ?? ''));
            if (freno_bloqueado('cod') && !es_maestra($clau)) throw new RuntimeException('Massa intents. Espera 15 minuts o escriu la llave maestra.');
            if ($clau === '' || !es_maestra($clau)) { freno_fallo('cod'); usleep(600000); throw new RuntimeException('Llave maestra incorrecta: no s\'ha esborrat res.'); }
            freno_ok('cod');
            $n = ex('DELETE FROM web_fall');
            registre('encarrecs_web_neteja', "$n encàrrecs fallits esborrats");
            $msg = "Fet: $n encàrrecs fallits esborrats.";
        } elseif (isset($_POST['neteja_web'])) {
            // 2.818 (18/12/2026, l'usuari: «todos los encargos web se han de eliminar para limpiar la base, que eran pruebas»): fora tots els encàrrecs web de totes
            // les botigues, amb la llave maestra. No toca els manuals, els de plantilla, els obsequis dels Amics ni els tiquets ja fets.
            $clau = trim((string)($_POST['clau_mestra'] ?? ''));
            if (freno_bloqueado('cod') && !es_maestra($clau)) throw new RuntimeException('Massa intents. Espera 15 minuts o escriu la llave maestra.');
            if ($clau === '' || !es_maestra($clau)) { freno_fallo('cod'); usleep(600000); throw new RuntimeException('Llave maestra incorrecta: no s\'ha esborrat res.'); }
            freno_ok('cod');
            require_once __DIR__ . '/inc/amics.php'; am_taules();   // mkt_obs: els avisos dels obsequis es queden
            $ws = q("SELECT tienda, `any` a, tpv_doc FROM t71enc WHERE tpv_win = 'WEB'"); $avs = [];
            // primer, fora de l'albarà del viatge 2 (els que hi eren)
            foreach ($ws as $w) { $a2 = enc_v2_desa((int)$w['tienda'], (int)$w['a'], (int)$w['tpv_doc'], date('Y-m-d'), [], null)['avis']; if ($a2 !== '') $avs[$a2] = 1; }
            $pdo = db(); $pdo->beginTransaction(); $n = 0;
            try {
                foreach ($ws as $w) {
                    $k = [(int)$w['tienda'], (int)$w['a'], (int)$w['tpv_doc']];
                    if (!ex("DELETE FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ? AND tpv_win = 'WEB'", $k)) continue;
                    ex('DELETE FROM t71encl WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', $k); $n++;
                }
                $h = ex('DELETE FROM web_enc WHERE NOT EXISTS (SELECT 1 FROM mkt_obs o WHERE o.tienda = web_enc.tienda AND o.`any` = web_enc.`any` AND o.tpv_doc = web_enc.tpv_doc AND o.tel = web_enc.tel)');
                $pdo->commit();
            } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
            $tn = '`' . str_replace('`', '', (string)cfg('base')) . '_tpv`.tpw_encnotes';
            foreach ($ws as $w) try { ex("DELETE FROM $tn WHERE tienda = ? AND `any` = ? AND tpv_doc = ?", [(int)$w['tienda'], (int)$w['a'], (int)$w['tpv_doc']]); } catch (Throwable $e) { break; }   // sense notes
            registre('encarrecs_web_neteja', "$n encàrrecs web esborrats · $h de la llista");
            $msg = "Fet: $n encàrrecs web esborrats de les botigues i $h de la llista." . ($avs ? ' ' . implode('. ', array_keys($avs)) . '.' : '');
        } elseif (isset($_POST['enc_anul'])) {
            // 2.505: anul·lar = contrasenya d'un treballador (o la llau mestra) i «Anul·lar? Sí / No» (es pregunta abans, a la pantalla).
            // S'esborra de la botiga (t71enc / t71encl), com fa la Caixa en anul·lar, i a web_enc queda quan i qui.
            $id = (int)$_POST['enc_anul']; $clau = trim((string)($_POST['clau'] ?? ''));
            $fre = $_SESSION['anu_fre'] ?? ['n' => 0, 't' => 0];
            if ($fre['n'] >= 5 && time() - $fre['t'] < 300 && !es_maestra($clau)) throw new RuntimeException('Massa intents. Espera 5 minuts.');
            $qui = null;
            if ($clau !== '' && es_maestra($clau)) $qui = 'llau mestra';
            elseif ($clau !== '') foreach (q("SELECT g_cod, g_des, g_cla FROM trabajo WHERE (g_baja IS NULL OR g_baja > CURDATE()) AND g_cla IS NOT NULL AND g_cla <> ''") as $t)
                if (seg_clau_igual((string)$t['g_cla'], $clau)) { $qui = trim((string)$t['g_des']); break; }
            if ($qui === null) { $_SESSION['anu_fre'] = ['n' => $fre['n'] + 1, 't' => time()]; usleep(600000); throw new RuntimeException('Contrasenya del treballador incorrecta: l\'encàrrec NO s\'ha anul·lat.'); }
            $_SESSION['anu_fre'] = ['n' => 0, 't' => 0];
            $w = q1('SELECT w.id, w.tienda, w.`any` a, w.tpv_doc, w.total, w.pagat, e.tpv_tic, e.tpv_win FROM web_enc w LEFT JOIN t71enc e ON e.tienda = w.tienda AND e.`any` = w.`any` AND e.tpv_doc = w.tpv_doc WHERE w.id = ?', [$id]);
            if (!$w) throw new RuntimeException('Aquest encàrrec no existeix.');
            $seu = in_array(trim((string)($w['tpv_win'] ?? '')), ['WEB', 'OBS'], true);   // 2.817: si el tpvwin ha fet servir el número, l'encàrrec és d'un altre client i no es toca
            if ($seu && trim((string)($w['tpv_tic'] ?? '')) !== '') throw new RuntimeException('Aquest encàrrec ja està entregat: no es pot anul·lar.');
            $pdo = db(); $pdo->beginTransaction();
            try {
                if ($seu) ex('DELETE FROM t71encl WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', [(int)$w['tienda'], (int)$w['a'], (int)$w['tpv_doc']]);
                if ($seu) ex('DELETE FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', [(int)$w['tienda'], (int)$w['a'], (int)$w['tpv_doc']]);
                ex('UPDATE web_enc SET anul = ?, anul_per = ? WHERE id = ?', [date('Y-m-d H:i:s'), mb_substr($qui, 0, 40), $id]);
                $pdo->commit();
            } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
            registre('encarrec_web_anulat', 'ENC ' . (int)$w['tienda'] . '-' . (int)$w['a'] . '-' . (int)$w['tpv_doc'] . ' · ' . bw_e2((float)$w['total']) . ' € · ' . $qui . ($w['pagat'] ? ' · ESTAVA PAGAT' : ''));
            $msg = 'Encàrrec ' . (int)$w['tienda'] . '-' . (int)$w['a'] . '-' . (int)$w['tpv_doc'] . ' anul·lat (' . $qui . ').' . ($w['pagat'] ? ' Estava pagat: s\'han de tornar els diners.' : '');
            $a2 = enc_v2_desa((int)$w['tienda'], (int)$w['a'], (int)$w['tpv_doc'], date('Y-m-d'), [], null)['avis']; if ($a2 !== '') $msg .= ' ' . $a2 . '.';   // 2.577: fora del viatge 2
        } elseif (isset($_POST['pagat'])) {
            bw_marcar_pagat((int)$_POST['pagat'], (string)($_SESSION['treb_nom'] ?? $_SESSION['usuari'] ?? 'Oficina'));
            registre('encarrec_web_pagat', 'web_enc ' . (int)$_POST['pagat']);
            $msg = 'Marcat com a pagat: la botiga ho veurà a l\'encàrrec.';
        } else {
            $hores = trim((string)($_POST['hores'] ?? '')); $dies = trim((string)($_POST['dies'] ?? ''));
            if (!ctype_digit($hores) || (int)$hores > 720) throw new RuntimeException('Antelació: hores de 0 a 720.');
            if (!ctype_digit($dies) || (int)$dies < 1 || (int)$dies > 365) throw new RuntimeException('Dies endavant: de 1 a 365.');
            $btel = preg_replace('/\D/', '', (string)($_POST['bizum_tel'] ?? ''));
            if ($btel !== '' && !preg_match('/^[6789]\d{8}$/', $btel)) throw new RuntimeException('El mòbil del Bizum ha de tenir 9 xifres.');
            $emde = strtolower(trim((string)($_POST['email_de'] ?? '')));
            if ($emde !== '' && (strlen($emde) > 80 || !filter_var($emde, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $emde))) throw new RuntimeException('Més opcions: l\'email que envia no és correcte.');
            // 2.422: compte del correu (SMTP). Contrasenya buida = es queda la que hi havia
            $shost = strtolower(trim((string)($_POST['smtp_host'] ?? ''))); $sport = (int)($_POST['smtp_port'] ?? 587) ?: 587;
            $scta = trim((string)($_POST['smtp_cta'] ?? '')); $spw = (string)($_POST['smtp_pw'] ?? '');
            if ($shost !== '' && !preg_match('/^[a-z0-9.-]+$/', $shost)) throw new RuntimeException('Més opcions: el servidor de correu no és correcte (p. ex. smtp.ionos.es).');
            if ($sport < 1 || $sport > 65535) throw new RuntimeException('Més opcions: el port del correu no és correcte.');
            $cfA = bw_conf();   // 2.548: la contrasenya guardada no s'envia mai a un servidor nou
            if ($spw === '' && $shost !== '' && $scta !== '' && seg_canvi_servidor(['host' => $cfA['smtp_host'], 'puerto' => $cfA['smtp_port'], 'usuario' => $cfA['smtp_cta'], 'clave' => $cfA['smtp_pw']], ['host' => $shost, 'puerto' => $sport, 'usuario' => $scta])) throw new RuntimeException('Més opcions: has canviat el servidor o el compte del correu. Torna a escriure la contrasenya.');
            if ($spw === '') $spw = $cfA['smtp_pw'];
            if ($shost === '' || $scta === '') { $shost = ''; $scta = ''; $spw = ''; }
            $bots = array_map('intval', (array)($_POST['bot'] ?? [])); $totes = bw_botigues(false);
            $bots = array_values(array_filter($bots, fn($b) => isset($totes[$b])));
            if ($totes && !$bots) throw new RuntimeException('Pas 2: marca almenys una botiga on es pugui recollir.');
            if (count($bots) === count($totes)) $bots = [];   // 2.416: totes marcades = totes (també les que es facin noves)
            // 2.409: botigues d'una altra empresa (una altra web): el client hi passa i ho fa tot allà
            $ext = [];
            for ($i = 1; $i <= BW_EXT; $i++) {
                $emp = mb_substr(trim((string)($_POST['xemp'][$i] ?? '')), 0, 40); $nom = mb_substr(trim((string)($_POST['xnom'][$i] ?? '')), 0, 40);
                $web = bw_web_net((string)($_POST['xweb'][$i] ?? '')); $bt = trim((string)($_POST['xbot'][$i] ?? ''));
                if ($emp === '' && $nom === '' && $web === '' && $bt === '') continue;
                if (!bw_web_ok($web)) throw new RuntimeException("Botiga d'una altra empresa $i: posa la web (p. ex. riera.fleca360.com).");
                if (!ctype_digit($bt) || (int)$bt < 1 || (int)$bt > 9999) throw new RuntimeException("Botiga d'una altra empresa $i: posa el número de la botiga a la seva empresa.");
                if ($nom === '') throw new RuntimeException("Botiga d'una altra empresa $i: posa el nom de la botiga.");
                $ext[] = ['emp' => $emp, 'nom' => $nom, 'web' => $web, 'bot' => (int)$bt];
            }
            // 2.881: enllaç amb l'altra web (consultar encàrrecs). Clau buida = es queda la que hi havia; «treure» = sense enllaç
            $enlW = bw_web_net((string)($_POST['enl_web'] ?? '')); $enlK = trim((string)($_POST['enl_clau'] ?? ''));
            if ($enlW !== '' && !bw_web_ok($enlW)) throw new RuntimeException("Enllaç: posa l'adreça de l'altra web (p. ex. riera.fleca360.com).");
            if ($enlK === '') $enlK = (string)bw_conf()['enl_clau'];
            if ($enlW !== '' && !preg_match('/^[A-Za-z0-9]{24,80}$/', $enlK)) throw new RuntimeException("Enllaç: la clau ha de tenir de 24 a 80 lletres o números (prem «Clau nova» i posa la mateixa a l'altra web).");
            if ($enlW === '' || !empty($_POST['enl_treure'])) { $enlW = ''; $enlK = ''; }
            $grups = [];
            for ($g = 1; $g <= BW_GRUPS; $g++) {
                $nom = mb_substr(trim((string)($_POST['gnom'][$g] ?? '')), 0, 40); $arts = [];
                for ($i = 1; $i <= BW_ARTS; $i++) { $a = (int)($_POST['gart'][$g][$i] ?? 0); if ($a <= 0) continue;
                    if (!q1('SELECT 1 x FROM articles WHERE art_cod = ?', [$a])) throw new RuntimeException("Grup $g: l'article $a no existeix.");
                    if (!in_array($a, $arts, true)) $arts[] = $a; }
                if ($nom === '' && $arts) throw new RuntimeException("Posa el nom del grup $g.");
                if ($nom !== '') $grups[$g] = [$nom, $arts];
            }
            // 2.416: diades i ofertes (pas 1); una de nova a partir del codi de l'article guia
            $dpost = (array)($_POST['d'] ?? []); $nouFora = false;
            $nouArt = (int)($_POST['dnou']['art'] ?? 0);
            if ($nouArt > 0) {
                $ra = q1('SELECT art_des FROM articles WHERE art_cod = ?', [$nouArt]);
                if (!$ra) throw new RuntimeException("Diada nova: l'article $nouArt no existeix.");
                $ja = q1("SELECT tipus FROM art_control WHERE art_cod = ? AND tipus IN ('D', 'O') AND (fec2 IS NULL OR fec2 >= CURDATE())", [$nouArt]);
                if ($ja) throw new RuntimeException("Diada nova: l'article $nouArt ja és a la llista.");
                $dpost[$nouArt] = (array)$_POST['dnou'];
                // 2.782: a internet només hi pot haver una diada: si ja n'hi ha una, la nova es desa però fora de la web
                if (($dpost[$nouArt]['tip'] ?? 'D') === 'D') foreach ($dpost as $k => $p) if ($k !== $nouArt && is_array($p) && !empty($p['web']) && ($p['tip'] ?? 'D') === 'D') { unset($dpost[$nouArt]['web']); $nouFora = true; break; }
            }
            $pdo = db(); $pdo->beginTransaction();
            try {
                $cmPost = (array)($_POST['cm'] ?? []);
                foreach ($dpost as $cod => $p) {
                    $cod = (int)$cod; if ($cod <= 0 || !is_array($p)) continue;
                    $ra = q1('SELECT art_des FROM articles WHERE art_cod = ?', [$cod]);
                    // 2.503: primer els articles de la diada (la diada «A la web» n'ha de tenir)
                    $rows = $cmPost[$cod === $nouArt ? 'nou' : (string)$cod] ?? null;
                    if (is_array($rows)) bwp_compost_desar($cod, $rows, $cod . ' ' . trim((string)($ra['art_des'] ?? '')));
                    bwp_diada_desar($cod, $p, $cod . ' ' . trim((string)($ra['art_des'] ?? '')));
                }
                $wd = q("SELECT c.art_cod, a.art_des FROM art_control c LEFT JOIN articles a ON a.art_cod = c.art_cod WHERE c.tipus = 'D' AND c.web = 1 AND c.fec1 IS NOT NULL AND (c.fec2 IS NULL OR c.fec2 >= CURDATE()) ORDER BY c.fec1");
                if (count($wd) > 1) throw new RuntimeException(sprintf(t('A internet només hi pot haver una diada i n\'has marcat %s: %s. Deixa\'n només una.'), count($wd), implode(' · ', array_map(fn($x) => (int)$x['art_cod'] . ' ' . trim((string)$x['art_des']), $wd))));
                ex('UPDATE art_control SET wbot = NULL WHERE web = 1 AND wbot IS NOT NULL');   // 2.782: aquí es desa la llista del pas 2, que surt amb les de la diada
                bw_conf_desar(['actiu' => !empty($_POST['actiu']) ? '1' : '0', 'titol' => mb_substr(trim((string)($_POST['titol'] ?? '')), 0, 60), 'text' => mb_substr(trim((string)($_POST['text'] ?? '')), 0, 600),
                    'bizum_tel' => $btel, 'bizum_nom' => mb_substr(trim((string)($_POST['bizum_nom'] ?? '')), 0, 60), 'hores' => (string)(int)$hores, 'dies' => (string)(int)$dies,
                    'tarifa' => (string)max(1, (int)($_POST['tarifa'] ?? 1)), 'botigues' => implode(',', $bots), 'hores_rec' => mb_substr(trim((string)($_POST['hores_rec'] ?? '')), 0, 200),
                    'externes' => json_encode($ext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'enl_web' => $enlW, 'enl_clau' => $enlK]);   // 2.811: el correu ja no es desa aquí (Empresa › Correu de l'empresa)
                // 2.497: logo (ja reduït al navegador, PNG / JPEG / WebP; no SVG)
                $ld = (string)($_POST['logo_dada'] ?? '');
                if (!empty($_POST['logo_treure'])) ex('DELETE FROM web_logo WHERE id = 1');
                elseif ($ld !== '') {
                    if (strlen($ld) > 3000000 || !preg_match('#^data:image/(png|jpeg|webp);base64,[A-Za-z0-9+/=]+$#', $ld)) throw new RuntimeException('Logo: ha de ser una imatge PNG, JPG o WebP.');
                    ex('INSERT INTO web_logo (id, dada, canvi) VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE dada = VALUES(dada), canvi = VALUES(canvi)', [$ld, date('Y-m-d H:i:s')]);
                }
                ex('DELETE FROM web_art'); ex('DELETE FROM web_grup');
                foreach ($grups as $g => [$nom, $arts]) { ex('INSERT INTO web_grup (id, nom) VALUES (?, ?)', [$g, $nom]); foreach ($arts as $k => $a) ex('INSERT INTO web_art (grup, ordre, art_cod) VALUES (?,?,?)', [$g, $k + 1, $a]); }
                $pdo->commit();
            } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
            registre('botiga_web', 'configuració desada');
            header('Location: botiga_web.php?desat=' . ($nouFora ? 2 : 1)); exit;
        }
    } catch (Throwable $e) { error_log('erpweb botiga_web: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (!empty($_GET['desat'])) $msg = (int)$_GET['desat'] === 2 ? t('Desat. La diada nova queda fora d\'internet, perquè ja n\'hi ha una d\'activa.') : 'Desat.';
$c = bw_conf(); $totes = bw_botigues(false); $tpvwin = bw_botigues_tpvwin(); $tri = array_keys(bw_botigues_web());   // 2.782: les de la diada activa, si en té
if (!$tri) $tri = array_keys($totes);   // cap de desada = totes
$tri = array_values(array_filter($tri, fn($b) => isset($totes[$b])));
$gr = []; foreach (bw_grups() as $g) $gr[$g['id']] = $g;
$noms = []; try { foreach (q('SELECT a.art_cod, a.art_des FROM web_art w JOIN articles a ON a.art_cod = w.art_cod') as $r) $noms[(int)$r['art_cod']] = trim((string)$r['art_des']); } catch (Throwable $e) {}
$encs = [];
try { $encs = q("SELECT w.*, e.tpv_nomc, e.tpv_fec, e.tpv_hor, e.tpv_tic FROM web_enc w LEFT JOIN t71enc e ON e.tienda = w.tienda AND e.`any` = w.`any` AND e.tpv_doc = w.tpv_doc WHERE COALESCE(e.tpv_win, '') <> 'OBS' ORDER BY e.tpv_fec IS NULL, e.tpv_fec, e.tpv_hor, w.id LIMIT 3000"); } catch (Throwable $e) {}   // 2.503 (l'usuari: «es veuen tots per ordre de data»)
// 2.491: encàrrecs que el client no va acabar (15 minuts o Sortir)
// 2.494: fitxes dels clients de la web (un per telèfon)
$clis = []; try { $clis = q('SELECT * FROM web_cli ORDER BY ultim DESC LIMIT 300'); } catch (Throwable $e) {}
$falls = []; try { $falls = q('SELECT * FROM web_fall ORDER BY id DESC LIMIT 100'); } catch (Throwable $e) {}
$host = 'https://' . preg_replace('/[^A-Za-z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) . '/encarrecs' . empw_w();
$diades = bwp_diades();
// 2.503: els articles (compost) de cada diada, per editar-los a la seva fitxa
$comp = []; if ($diades) { try { foreach (q('SELECT m.id, m.art_cod, m.art_codm, m.art_can, COALESCE(a.art_des, m.art_des) des FROM cen_t11artm m LEFT JOIN articles a ON a.art_cod = m.art_codm WHERE m.art_cod IN (' . implode(',', array_map(fn($x) => (int)$x['art_cod'], $diades)) . ') ORDER BY m.id') as $r) $comp[(int)$r['art_cod']][] = $r; } catch (Throwable $e) { error_log('erpweb botiga_web compost: ' . $e->getMessage()); } }
// 2.780: stock de cada article i el que en queda (encàrrecs, tiquets i albarans de totes les botigues)
foreach ($comp as $cod => &$ls) { $stk = bw_stock((int)$cod); $cg = bw_grups_control()[(int)$cod] ?? null; $surt = $stk && $cg ? bw_portat_arts(array_keys($stk), $cg['c1'], $cg['c2']) : [];
    foreach ($ls as &$l) { $a = (int)$l['art_codm']; $l['stk'] = $stk[$a] ?? null; $l['surt'] = $surt[$a] ?? null; } unset($l); } unset($ls);
// 2.424 (l'usuari: «no quedan grabados los días de recogida»): si no s'ha pogut desar, a la pantalla es queda el que s'havia escrit
if ($err && isset($_POST['d']) && is_array($_POST['d'])) foreach ($diades as &$x) {
    $p = $_POST['d'][$x['art_cod']] ?? null; if (!is_array($p)) continue;
    $dt = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($p[$k] ?? '')) ? (string)$p[$k] : null;
    $x['fec1'] = $dt('f1'); $x['fec2'] = $dt('f2'); $x['rec1'] = $dt('r1'); $x['rec2'] = $dt('r2'); $x['web'] = !empty($p['web']) ? 1 : 0;
    $x['tipus'] = ($p['tip'] ?? 'D') === 'O' ? 'O' : 'D';
    $hh = trim((string)($p['hores'] ?? '')); $x['hores'] = ctype_digit($hh) ? (int)$hh : null;
    $mm = trim(str_replace(',', '.', (string)($p['max'] ?? ''))); $x['maxim'] = is_numeric($mm) ? (float)$mm : null;
}
unset($x);

// Llista del que falta: [ok (true / false / null = avís), text]
$falta = [];
$dWeb = array_filter($diades, fn($x) => (int)$x['web'] === 1);
$dWebOk = array_filter($dWeb, fn($x) => (int)$x['narts'] > 0);
$tenimDia = false; foreach ($gr as $g) if ($g['arts']) $tenimDia = true;
if ($dWebOk) $falta[] = [true, 'A la web: ' . implode(' · ', array_map(fn($x) => trim((string)$x['art_des']) ?: 'Article ' . $x['art_cod'], $dWebOk))];
elseif ($c['actiu'] === '1' && $tenimDia) $falta[] = [true, 'A la web: els articles de cada dia'];
else $falta[] = [false, $diades ? 'Pas 1: marca «A la web» a la diada que vulguis vendre per internet' : 'Pas 1: afegeix la diada (el codi de l\'article guia)'];
foreach ($dWeb as $x) if ((int)$x['narts'] === 0) $falta[] = [false, 'La diada ' . $x['art_cod'] . ' no té articles: carpeta 🎉 Diada › Articles de la diada'];
foreach ($dWebOk as $x) if (($x['rec2'] ?: $x['fec2']) && ($x['rec2'] ?: $x['fec2']) < date('Y-m-d')) $falta[] = [false, 'La diada ' . $x['art_cod'] . ': els dies de recollida ja han passat'];
$falta[] = [$tri ? true : false, $tri ? (count($tri) === count($totes) ? 'Es recull a totes les botigues (' . count($tri) . ')' : 'Es recull a ' . count($tri) . ' de ' . count($totes) . ' botigues: ' . implode(', ', array_map(fn($b) => $totes[$b], $tri))) : 'Pas 2: marca les botigues on es recull'];
$tw = array_intersect($tri, array_keys($tpvwin)); if ($tw) $falta[] = [null, 'Amb tpvwin no veuen els encàrrecs: ' . implode(', ', array_map(fn($b) => $totes[$b], $tw))];
$falta[] = $c['bizum_tel'] !== '' ? [true, 'Es paga per Bizum al ' . trim(chunk_split($c['bizum_tel'], 3, ' ')) . ' (o a la botiga)'] : [null, 'Sense Bizum: el client paga a la botiga (pas 3)'];
$obert = bw_obert() && $tri;
$falta[] = [$obert ? true : false, $obert ? 'La botiga web és OBERTA: ' . $host : 'La botiga web és TANCADA'];

head('Botiga web');
finestra('Botiga web', 'tresoreria', [['desar', 'Desar', 'submit:desar'], ['inf', 'INF', 'id:bwinfb'], ['sortir', 'Sortir', 'href:inici.php']],
    ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : ''));
?>
<style>
.bw{padding:10px 14px;max-width:1150px;color:#000}.bw h3{margin:4px 0 8px}
.bw .bwc{border:1px solid #ccc;border-radius:10px;padding:10px 14px;background:#fffdf8;margin-bottom:12px}
.bw .pas{display:inline-block;color:#000;background:#ffd9a8;border:1px solid #e07b00;border-radius:50%;width:1.7em;height:1.7em;line-height:1.7em;text-align:center;font-weight:700;margin-right:6px}
.bw .falta{list-style:none;margin:0;padding:0}.bw .falta li{padding:4px 0;font-size:15px}.bw .falta .k{display:inline-block;width:1.6em}
.bw .falta li.si .k{color:#1d7a2e}.bw .falta li.no{font-weight:700}.bw .falta li.no .k{color:#c00}.bw .falta li.av .k{color:#b35c00}
.bw label.c{display:grid;grid-template-columns:13em 1fr;align-items:center;gap:6px;margin:5px 0}
.bw input,.bw textarea,.bw select{font:inherit;padding:3px 6px;color:#000}.bw textarea{width:100%;min-height:50px}
.bw .mut{color:#555;font-size:13px}
.bw .quadres{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:8px}
.bw .quadre{display:flex;align-items:center;gap:8px;border:2px solid #bbb;border-radius:10px;padding:10px;background:#fff;cursor:pointer;font-weight:600;color:#000}
.bw .quadre input{width:22px;height:22px}.bw .quadre:has(input:checked){background:#d8f3dc;border-color:#2d8a3e}
.bw .quadre small{display:block;font-weight:400;color:#555}
.bw table{border-collapse:collapse;width:100%}.bw th,.bw td{border-bottom:1px solid #e3e3e3;padding:4px 6px;text-align:left}
.bw table.dia td,.bw table.dia th{vertical-align:middle;white-space:nowrap}.bw table.dia input[type=date]{width:9.5em}.bw table.dia input.nn{width:6ch}
.bw table.dia tr.web{background:#eefaf0}.bw table.dia .rc{background:#fff1e2}.bw table.dia .webc{width:22px;height:22px}
.bw td.n{text-align:right}.bw .bt{color:#000;background:#fff;border:1px solid #777;border-radius:6px;padding:3px 9px;cursor:pointer;text-decoration:none;display:inline-block;font:inherit}.bw .bt:hover{background:#ffe8c7}
.bw .bt.gran{font-size:17px;padding:8px 14px;border-radius:10px}
.bw .obrir{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700;border:2px solid #bbb;border-radius:12px;padding:10px 14px;background:#fff;cursor:pointer;color:#000;width:max-content}
.bw .obrir input{width:26px;height:26px}.bw .obrir:has(input:checked){background:#d8f3dc;border-color:#2d8a3e}
.bw .pag{color:#1d7a2e;font-weight:600}.bw .pen{color:#b35c00;font-weight:600}.bw .rec{color:#555}
.bw .grups{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px}
.bw .grup{border:1px solid #d9c9a8;border-radius:8px;padding:8px;background:#fff}.bw .grup .ga{display:grid;grid-template-columns:8ch 1fr;gap:4px;align-items:center;margin:3px 0}
.bw .grup .ga span{font-size:13px;color:#333;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.bw table.ext td{border:0;padding:2px 4px 2px 0}.bw table.ext th{border:0;padding:2px 4px 2px 0;font-size:13px}
.bw .url{font:600 16px Consolas,monospace;background:#fff3e0;border:1px solid #e07b00;border-radius:6px;padding:3px 8px}
.bw details.mes>summary{cursor:pointer;font-weight:700;font-size:16px;padding:4px 0}
.bw .scroll{overflow-x:auto}
.bw .lgw{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.bw .lgv img{height:52px;width:auto;background:#fff;border:1px solid #ccc;border-radius:8px;padding:4px;vertical-align:middle}
.bw .pestanyes{margin:0 0 10px}
/* 2.503 (l'usuari: «servits vermell i verd no servit») */
.bw .llegenda span{display:inline-block;padding:2px 8px;border-radius:6px;margin:0 4px 4px 0;color:#000;font-weight:600}.bw tr.pnd td{background:#d8f3dc}.bw tr.prp td{background:#fff3c4}.bw tr.srv td{background:#dbe7f7}.bw tr.anu td{background:#ffd6d6}
.bw dialog.danul{border:2px solid #b3261e;border-radius:14px;padding:16px 18px;max-width:420px;color:#000}.bw dialog.danul p{font-size:16px}.bw dialog.danul .bb{display:flex;gap:10px;justify-content:flex-end;margin-top:12px}
.bw .dfit{border:2px solid #d9c9a8;border-radius:12px;padding:10px 12px;margin-bottom:12px;background:#fff}.bw .dfit.web{border-color:#2d8a3e;background:#f3fbf4}
.bw .dcap{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;margin-bottom:8px}.bw .dnom{font-size:17px}.bw .webl{display:flex;align-items:center;gap:6px;font-weight:700}
.bw .sense{color:#c00}.bw .dcamps{display:flex;flex-wrap:wrap;gap:6px 14px;align-items:center;margin-bottom:8px}.bw .dcamps label{display:flex;align-items:center;gap:5px}
.bw .dcamps .rc{background:#fff1e2;border-radius:6px;padding:2px 6px}.bw .dcamps input[type=date]{width:9.5em}.bw input.nn{width:6ch}
.bw .dcomp table.comp{width:auto;min-width:420px;margin-top:4px}.bw .dcomp tr.buida td{background:#fafafa}.bw .stkt{margin:8px 0;font-weight:700}.bw .stkb{padding:8px 14px;font-weight:700;color:#000;background:#ffe2c2;border:2px solid #f39a4b;border-radius:8px;cursor:pointer}.bw input.stk{background:#fffbe6;font-weight:700}.bw td.stk0{background:#ffd0ca;color:#b00;font-weight:800}
.bw details.nova>summary{cursor:pointer;font-weight:700;font-size:16px}.bw details.nova[open]>summary{margin-bottom:8px}
.bw .clif{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;background:#f3f9f3;border:1px solid #9cc79f;border-radius:8px;padding:8px 10px;margin-bottom:8px}.bw .clif label{display:flex;gap:4px;align-items:center;font-weight:600}
</style>
<div class="bw">
 <div class="bwc" id="bwinf" hidden>
  <b>Botiga web d'encàrrecs.</b> Els clients entren a <span class="url"><?= h($host) ?></span>, trien la botiga, el dia (i l'hora), els articles, i posen nom i telèfon.
  L'encàrrec entra a la botiga com un encàrrec més (cobrador «WEB»): a la caixa surt a ENCÀRRECS amb l'avís verd, es recull, se'n fa el tiquet i passa pel control de diades.<br>
  <b>Com es munta, de dalt a baix:</b><br>
  ① <b>Diades i ofertes</b>: posa el codi de l'article guia (el que té a Compost Caixa la llista d'articles que compten: roscó de crema, de nata…), les dates i la quantitat màxima, i marca <b>A la web</b>.
  «Recollida» = els únics dies que el client el pot recollir (buit = els dies d'encàrrecs). «Antelació» = hores mínimes abans de recollir-lo (buit = la de Més opcions).
  Els articles de la diada (els que compten) es posen a la mateixa fitxa de la diada, a «🧩 Articles de la diada».<br>  <b>Carpetes:</b> 🎉 Diada · 🌐 Encàrrecs web · 👤 Clients web · ⏰ Encàrrecs fallits · 🛠 Utilitats (com està, botigues, pagament, obrir, més opcions, correu de prova). En Desar et quedes a la mateixa carpeta.<br>
  ② <b>Botigues</b>: marca on es pot recollir. Les que encara venen amb el <b>tpvwin</b> no veuen els encàrrecs.<br>
  ③ <b>Pagament</b>: amb el mòbil del Bizum, el client paga per Bizum; sense, paga a la botiga. Quan veieu el Bizum al banc, premeu <b>💶 Bizum rebut</b> a la llista d'encàrrecs.<br>
  ④ <b>Obrir</b>: amb una diada «A la web» ja és oberta. «Oberta també cada dia» = surten també els articles de cada dia (Més opcions › Grups).<br>
  A dalt, la llista diu què falta: ✔ fet, ✖ falta, ⚠ avís.
 </div>

 <?php if ($err): ?><div class="bwc" role="alert" style="background:#ffe0e0;border:3px solid #c00;font-weight:700;font-size:18px;color:#000">✖ NO S'HA DESAT: <?= h($err) ?><br><span style="font-weight:400;font-size:15px">Corregeix-ho (el que havies escrit és a la pantalla) i torna a Desar.</span></div><?php endif; ?>
 <?php // 2.503 (l'usuari: «al menú Botiga web posa-ho tot amb carpetes: encàrrecs web, clients web, encàrrecs fallits, la resta utilitats;
       // a la principal la fitxa de la diada; que es pugui modificar el compost des d'aquí; en acceptar, es quedi en aquest menú») ?>
 <div class="pestanyes" role="tablist">
  <button type="button" role="tab" data-p="bwp1" aria-selected="true">🎉 Diada</button>
  <button type="button" role="tab" data-p="bwp2">🌐 Encàrrecs web</button>
  <button type="button" role="tab" data-p="bwp3">👤 Clients web</button>
  <button type="button" role="tab" data-p="bwp4">⏰ Encàrrecs fallits</button>
  <button type="button" role="tab" data-p="bwp5">🛠 Utilitats</button>
 </div>
 <form method="post" id="fitxa" data-desar-directe="1">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
 <section id="bwp1" class="pest" role="tabpanel">
  <?php
  // la fitxa de cada diada / oferta, amb la llista d'articles que la formen (compost), que es modifica aquí mateix
  $ompleDia = function (array $x, string $n, string $hp): string {
      $v = fn($k) => h((string)($x[$k] ?? ''));
      $mx = ($x['maxim'] ?? null) === null || ($x['maxim'] ?? '') === '' ? '' : h(rtrim(rtrim(number_format((float)$x['maxim'], 3, '.', ''), '0'), '.'));
      return '<div class="dcamps">'
          . '<label>📝 Encàrrecs del <input type="date" name="' . $n . '[f1]" value="' . $v('fec1') . '"></label>'
          . '<label>al <input type="date" name="' . $n . '[f2]" value="' . $v('fec2') . '" title="Buit = sense final"></label>'
          . '<label class="rc">📅 Recollida del <input type="date" name="' . $n . '[r1]" value="' . $v('rec1') . '" title="Primer dia que es pot recollir (buit = els dies d\'encàrrecs)"></label>'
          . '<label class="rc">al <input type="date" name="' . $n . '[r2]" value="' . $v('rec2') . '" title="Últim dia que es pot recollir"></label>'
          . '<label>Antelació (h) <input class="nn" name="' . $n . '[hores]" inputmode="numeric" value="' . (($x['hores'] ?? null) === null || ($x['hores'] ?? '') === '' ? '' : (int)$x['hores']) . '" placeholder="' . h($hp) . '"></label>'
          . '<label>Màxim <input class="nn" name="' . $n . '[max]" inputmode="decimal" value="' . $mx . '" style="width:8ch"></label></div>';
  };
  $compTaula = function (string $kk, array $ls): string {
      $h = '<div class="dcomp"><b>🧩 Articles de la diada</b> <span class="mut">(posa el codi i l\'stock; marca 🗑 per treure\'n un)</span>'
         . '<p class="stkt">📦 Stock igual per a tots: <input class="nn stkv" inputmode="numeric" value="20" aria-label="Stock igual per a tots"> <button type="button" class="stkb">Posar-lo a tots</button> <span class="mut">i després Desar</span></p>'
         . '<table class="comp"><thead><tr><th>Article</th><th>Descripció</th><th class="n">📦 Stock</th><th class="n">Queden</th><th class="n" title="Quant resta del màxim de la diada cada unitat. Normalment, 1: no és l\'stock">Compta per</th><th>🗑</th></tr></thead><tbody>';
      $i = 0;
      foreach ($ls as $l) {
          $h .= '<tr><td><input type="hidden" name="cm[' . $kk . '][' . $i . '][id]" value="' . (int)$l['id'] . '"><input name="cm[' . $kk . '][' . $i . '][art]" value="' . (int)$l['art_codm'] . '" data-cerca="articles" inputmode="numeric" style="width:9ch"></td>'
              . '<td>' . h(trim((string)$l['des'])) . '</td>'
              . '<td class="n"><input class="nn stk" name="cm[' . $kk . '][' . $i . '][stk]" inputmode="numeric" maxlength="5" value="' . (($l['stk'] ?? null) === null ? '' : (int)$l['stk']) . '" title="Buit = sense límit propi"></td>'
              . '<td class="n' . (($l['stk'] ?? null) !== null && (float)$l['stk'] - (float)$l['surt'] < 1 ? ' stk0' : '') . '">' . (($l['stk'] ?? null) === null ? '—' : max(0, (int)floor((float)$l['stk'] - (float)$l['surt']))) . '</td>'
              . '<td class="n"><input class="nn" name="cm[' . $kk . '][' . $i . '][can]" inputmode="decimal" value="' . ((float)$l['art_can'] ? h(rtrim(rtrim(number_format((float)$l['art_can'], 3, '.', ''), '0'), '.')) : '') . '"></td>'
              . '<td><input type="checkbox" name="cm[' . $kk . '][' . $i . '][x]" value="1" title="Treure aquest article de la diada"></td></tr>';
          $i++;
      }
      for ($j = 0; $j < 3; $j++, $i++)
          $h .= '<tr class="buida"><td><input type="hidden" name="cm[' . $kk . '][' . $i . '][id]" value=""><input name="cm[' . $kk . '][' . $i . '][art]" data-cerca="articles" inputmode="numeric" placeholder="＋ Codi" style="width:9ch"></td>'
              . '<td></td><td class="n"><input class="nn stk" name="cm[' . $kk . '][' . $i . '][stk]" inputmode="numeric" maxlength="5"></td><td></td><td class="n"><input class="nn" name="cm[' . $kk . '][' . $i . '][can]" inputmode="decimal" placeholder="1"></td><td></td></tr>';
      return $h . '</tbody></table></div>';
  };
  ?>
  <div class="bwc"><h3>🎉 Diades i ofertes</h3>
  <?php foreach ($diades as $x): $k = (int)$x['art_cod']; $n = 'd[' . $k . ']'; $web = (int)$x['web'] === 1; ?>
   <div class="dfit<?= $web ? ' web' : '' ?>">
    <div class="dcap"><label class="webl"><input type="checkbox" class="webc" name="<?= $n ?>[web]" value="1"<?= $web ? ' checked' : '' ?> onchange="this.closest('.dfit').classList.toggle('web',this.checked)"> A la web</label>
     <span class="dnom"><b><?= $k ?></b> <?= h(trim((string)$x['art_des'])) ?></span>
     <select name="<?= $n ?>[tip]"><option value="D"<?= $x['tipus'] === 'D' ? ' selected' : '' ?>>Diada</option><option value="O"<?= $x['tipus'] === 'O' ? ' selected' : '' ?>>Oferta</option></select>
     <?= (int)$x['narts'] ? '' : '<b class="sense">✖ sense articles</b>' ?></div>
    <?= $ompleDia($x, $n, (string)$c['hores']) ?>
    <?= $compTaula((string)$k, $comp[$k] ?? []) ?>
   </div>
  <?php endforeach; ?>
   <details class="dfit nova"<?= !$diades ? ' open' : '' ?>><summary>＋ Diada o oferta nova</summary>
    <div class="dcap"><label>Article guia <input name="dnou[art]" data-cerca="articles" inputmode="numeric" placeholder="Codi" style="width:11ch" title="Nova diada: el codi de l'article guia"></label>
     <select name="dnou[tip]"><option value="D">Diada</option><option value="O">Oferta</option></select><input type="hidden" name="dnou[web]" value="1"><span class="mut">surt ja «A la web»</span></div>
    <?= $ompleDia([], 'dnou', (string)$c['hores']) ?>
    <?= $compTaula('nou', []) ?>
   </details>
   <p class="mut"><b>📝 Encàrrecs del – al</b> = els dies que es pot fer l'encàrrec. <b>📅 Recollida del – al</b> = els únics dies que es recull (en verd al mòbil); pot ser després dels d'encàrrecs. El màxim compta les vendes i encàrrecs del primer al darrer d'aquests dies. <b>🧩 Articles de la diada</b> = els que compten (roscó de crema, de nata…): s'escriu el codi i, si un compta per més d'un, la quantitat. Prem <b>Desar</b> i et quedes en aquesta pantalla.</p>
  </div>
 </section>
 <section id="bwp5" class="pest" role="tabpanel" hidden>
 <div class="bwc"><h3>Com està la botiga web</h3>
  <ul class="falta"><?php foreach ($falta as [$ok, $t]) echo '<li class="' . ($ok === true ? 'si' : ($ok === false ? 'no' : 'av')) . '"><span class="k">' . ($ok === true ? '✔' : ($ok === false ? '✖' : '⚠')) . '</span>' . h($t) . '</li>'; ?></ul>
  <p style="margin:8px 0 0"><a class="bt gran" href="<?= h($host) ?>" target="_blank" rel="noopener">👀 Veure-la com el client</a>
   <a class="bt gran" href="qr_cartell.php" target="_blank" rel="noopener">📱 Cartell amb QR</a>
   <a class="bt gran" href="encarrec_web.php?prova=1" target="_blank" rel="noopener">🧪 Provar (DEMO, grava)</a>
   <button type="button" class="bt gran" onclick="navigator.clipboard&&navigator.clipboard.writeText(<?= h(json_encode($host)) ?>);this.textContent='✔ Copiat'">📋 Copiar l'adreça</button></p>
 </div>

  <div class="bwc"><h3><span class="pas">2</span>Botigues on es pot recollir</h3>
   <div class="quadres">
   <?php foreach ($totes as $k => $n) echo '<label class="quadre"><input type="checkbox" name="bot[]" value="' . $k . '"' . (in_array($k, $tri, true) ? ' checked' : '') . '><span>' . h($k . ' · ' . $n) . (isset($tpvwin[$k]) ? '<small>⚠ tpvwin: no ho veu</small>' : '') . '</span></label>'; ?>
   </div>
   <?php if (!$totes) echo '<p class="mut">No hi ha botigues (Botigues Caixa › Botigues).</p>'; else echo '<p><button type="button" class="bt" onclick="document.querySelectorAll(\'.quadre input\').forEach(function(i){i.checked=true})">✔ Marcar-les totes</button></p>'; ?>
  </div>

  <div class="bwc"><h3><span class="pas">3</span>Pagament</h3>
   <label class="c"><span>Mòbil del Bizum</span><span><input name="bizum_tel" inputmode="tel" maxlength="15" value="<?= h($c['bizum_tel']) ?>" style="width:14ch"> <span class="mut">buit = el client paga a la botiga</span></span></label>
   <label class="c"><span>Titular del Bizum</span><input name="bizum_nom" maxlength="60" value="<?= h($c['bizum_nom']) ?>"></label>
  </div>

  <div class="bwc"><h3><span class="pas">4</span>Obrir</h3>
   <p>Amb una diada marcada <b>A la web</b> ja és oberta mentre duri la diada.</p>
   <label class="obrir"><input type="checkbox" name="actiu" value="1"<?= $c['actiu'] === '1' ? ' checked' : '' ?>> Oberta també cada dia <span class="mut" style="font-weight:400">(articles de cada dia)</span></label>
   <p class="mut">Adreça per als clients: <span class="url"><?= h($host) ?></span></p>
  </div>

  <details class="bwc mes"<?= $err && !str_starts_with($err, 'Pas ') && !preg_match('/^\d/', $err) ? ' open' : '' ?>><summary>⚙️ Més opcions</summary>
   <?php $lg = bw_logo(); ?>
   <label class="c"><span>Logo (a dalt de la web)</span><span class="lgw">
     <span class="lgv" id="lgv"><?= $lg ? '<img src="encarrec_web.php?f=logo&amp;v=' . (int)$lg['v'] . '" alt="Logo">' : '<span class="mut">sense logo (surt 🥐)</span>' ?></span>
     <input type="file" id="lgfit" accept="image/png,image/jpeg,image/webp"> <input type="hidden" name="logo_dada" id="lgdada">
     <?php if ($lg): ?><label class="k"><input type="checkbox" name="logo_treure" value="1"> Treure el logo</label><?php endif; ?>
     <span class="mut">PNG o JPG; es redueix sol per al mòbil. Després, Desar.</span></span></label>
   <label class="c"><span>Títol</span><input name="titol" maxlength="60" value="<?= h($c['titol']) ?>"></label>
   <label class="c"><span>Text de benvinguda</span><textarea name="text" maxlength="600"><?= h($c['text']) ?></textarea></label>
   <label class="c"><span>Horari de recollida (text)</span><input name="hores_rec" maxlength="200" value="<?= h($c['hores_rec']) ?>" placeholder="p. ex. De 7 a 14 h i de 17 a 20 h"></label>
   <p class="mut" style="margin:8px 0">✉️ El compte de correu (d'on surten els correus dels encàrrecs i dels Amics) ara és a <b>Empresa › Correu de l'empresa</b>. <a class="bt" href="correu.php">Obrir-lo</a></p>
   <label class="c"><span>Antelació (hores)</span><span><input name="hores" inputmode="numeric" value="<?= h($c['hores']) ?>" style="width:6ch"> <span class="mut">quan la diada no en té</span></span></label>
   <label class="c"><span>Dies endavant (màxim)</span><input name="dies" inputmode="numeric" value="<?= h($c['dies']) ?>" style="width:6ch"></label>
   <label class="c"><span>Tarifa</span><input name="tarifa" inputmode="numeric" value="<?= h($c['tarifa']) ?>" style="width:6ch"></label>

   <h3 style="margin-top:14px">Grups i articles de cada dia <span class="mut">(només si està «Oberta també cada dia»; nom del grup buit = no surt)</span></h3>
   <div class="grups">
   <?php for ($g = 1; $g <= BW_GRUPS; $g++): $gg = $gr[$g] ?? null; ?>
    <div class="grup"><input name="gnom[<?= $g ?>]" maxlength="40" value="<?= h($gg['nom'] ?? '') ?>" placeholder="Grup <?= $g ?>" style="width:100%;font-weight:700">
    <?php for ($i = 1; $i <= BW_ARTS; $i++): $a = $gg['arts'][$i - 1] ?? 0; ?>
     <div class="ga"><input name="gart[<?= $g ?>][<?= $i ?>]" class="n" value="<?= $a ?: '' ?>" data-cerca="articles" inputmode="numeric" placeholder="Article"><span><?= h($a ? ($noms[$a] ?? '?') : '') ?></span></div>
    <?php endfor; ?></div>
   <?php endfor; ?>
   </div>

   <h3 style="margin-top:14px">Botigues d'altres empreses</h3>
   <p class="mut">Surten amb les nostres. En tocar-la, el client passa a la botiga web de l'altra empresa amb la botiga ja triada: articles, preus, Bizum i l'encàrrec són d'aquella empresa (es grava a la seva Oficina). A l'altra empresa, la botiga web ha d'estar oberta i amb aquesta botiga marcada.</p>
   <table class="ext"><thead><tr><th>Empresa</th><th>Botiga (nom)</th><th>Web</th><th>Nº botiga</th></tr></thead><tbody>
   <?php $xs = bw_externes(); for ($i = 1; $i <= BW_EXT; $i++): $x = $xs[$i - 1] ?? ['emp' => '', 'nom' => '', 'web' => '', 'bot' => '']; ?>
    <tr><td><input name="xemp[<?= $i ?>]" maxlength="40" value="<?= h($x['emp']) ?>" placeholder="p. ex. Riera" style="width:100%"></td>
     <td><input name="xnom[<?= $i ?>]" maxlength="40" value="<?= h($x['nom']) ?>" style="width:100%"></td>
     <td><input name="xweb[<?= $i ?>]" maxlength="100" value="<?= h($x['web']) ?>" placeholder="riera.fleca360.com" autocapitalize="off" spellcheck="false" style="width:100%"></td>
     <td><input name="xbot[<?= $i ?>]" inputmode="numeric" value="<?= h((string)$x['bot']) ?>" style="width:7ch"><?= $x['web'] !== '' ? ' <a class="bt" href="' . h(bw_externa_url($x)) . '" target="_blank" rel="noopener" title="Obrir la seva botiga web">↗</a>' : '' ?></td></tr>
   <?php endfor; ?>
   </tbody></table>

   <h3 style="margin-top:14px">🔗 Enllaç amb l'altra web (consultar encàrrecs)</h3>
   <p class="mut">Per veure els encàrrecs de l'altra empresa (Caixa › Encàrrecs › lupa i Oficina › Encàrrecs de l'altra web). Posa aquí l'adreça de l'altra web i, a l'altra, l'adreça d'aquesta. La clau ha de ser <b>la mateixa a les dues</b>: prem «Clau nova», copia-la i enganxa-la a l'altra web. Només es consulta: no es toca res de l'altra.</p>
   <?php $enlK0 = (string)$c['enl_clau']; ?>
   <p><label>Web de l'altra empresa <input name="enl_web" maxlength="100" value="<?= h((string)$c['enl_web']) ?>" placeholder="riera.fleca360.com" autocapitalize="off" spellcheck="false" style="width:28ch"></label>
    <label>Clau <input name="enl_clau" id="enlK" class="pwd" maxlength="80" value="" placeholder="<?= $enlK0 !== '' ? '•••••• (desada)' : 'cap' ?>" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:34ch"></label>
    <button type="button" class="bt" id="enlNova">🔑 Clau nova</button> <button type="button" class="bt" id="enlCopia">📋 Copiar</button>
    <?php if ($c['enl_web'] !== ''): ?><label><input type="checkbox" name="enl_treure" value="1"> Treure l'enllaç</label> <a class="bt" href="enllac_enc.php">📋 Veure els seus encàrrecs</a><?php endif; ?></p>
   <script>
   (function () {
     const k = document.getElementById('enlK'), avisa = t => window.erpPregunta ? window.erpPregunta(t, true) : alert(t);
     document.getElementById('enlNova').onclick = () => { const a = new Uint8Array(24); crypto.getRandomValues(a); const s = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
       k.value = Array.from(a, x => s[x % s.length]).join('') + Array.from(crypto.getRandomValues(new Uint8Array(8)), x => s[x % s.length]).join(''); k.classList.remove('pwd'); k.select(); };
     document.getElementById('enlCopia').onclick = async () => { if (!k.value) { avisa('La clau desada no es mostra: prem «Clau nova», copia-la i desa a les dues webs.'); return; }
       try { await navigator.clipboard.writeText(k.value); avisa('Clau copiada. Enganxa-la a l\'altra web i desa a les dues.'); } catch (e) { k.classList.remove('pwd'); k.select(); } };
   })();
   </script>
  </details>
 <div class="bwc">
  <h3>✉️ Correu de prova</h3>
  <p class="mut">El compte de correu és a Empresa › Correu de l'empresa. Després escriu el teu email i envia la prova: ha d'arribar a la safata d'entrada, no a correu brossa.</p>
  <input form="fprova" name="provamail_a" type="email" maxlength="80" value="<?= h($c['prova_a'] ?: (string)($_POST['provamail_a'] ?? '')) ?>" placeholder="el teu email" autocapitalize="off" spellcheck="false" style="width:28ch"> <button class="bt" form="fprova" name="provamail" value="1">✉️ Enviar la prova</button>
 </div>

 </section>
 </form>
 <form method="post" id="fprova" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"></form>
 <?php // 2.505: anul·lar un encàrrec web: «Anul·lar? Sí / No» + contrasenya del treballador ?>
 <form method="post" id="fanul" data-no-pregunta="1" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="enc_anul" id="anuid"><input type="hidden" name="clau" id="anuclau"></form>
 <dialog class="danul" id="danul" aria-labelledby="anutit">
  <h3 id="anutit" style="margin:0 0 6px;color:#b3261e">✖ Anul·lar l'encàrrec?</h3>
  <p id="anutxt"></p><p id="anupag" style="font-weight:700;color:#b3261e" hidden>⚠ Està pagat: s'han de tornar els diners al client.</p>
  <label style="display:flex;flex-direction:column;gap:4px;font-weight:700">Contrasenya del treballador <input class="pwd" id="anupw" autocomplete="off" spellcheck="false" style="font-size:18px;padding:6px"></label>
  <div class="bb"><button type="button" class="bt gran" id="anuno">No</button><button type="button" class="bt gran" id="anusi" style="background:#ffd6d6;border-color:#b3261e">Sí, anul·lar</button></div>
 </dialog>

 <section id="bwp2" class="pest" role="tabpanel" hidden>
 <div class="bwc"><h3>Encàrrecs web <span class="mut">(tots, per dia de recollida)</span></h3>
  <?php // 2.819 (l'usuari: «no me sale el cuadro rojo»): a dalt de tot i sempre visible ?>
  <?php $nw = 0; try { $nw = (int)(q1("SELECT COUNT(*) n FROM t71enc WHERE tpv_win = 'WEB'")['n'] ?? 0); } catch (Throwable $e) {}
  ?><form id="netejaweb" method="post" data-no-pregunta="1" style="margin:0 0 14px;border:2px solid #b3261e;border-radius:10px;padding:10px 14px;background:#fff4f4"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
   <b>🗑 Esborrar TOTS els encàrrecs web (proves)</b>
   <p>S'esborraran <b><?= $nw ?> encàrrecs web</b> de totes les botigues, també els entregats, i els <b><?= count($encs) ?></b> d'aquesta llista. <b>No es pot desfer.</b><br>
   <span class="mut">No es toquen els manuals, els de plantilla, els dels Amics, els clients de la web ni els tiquets ja fets.</span></p>
   <label>Llave maestra <input type="text" class="pwd" name="clau_mestra" required autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:16ch"></label>
   <button class="bt" name="neteja_web" value="1" style="background:#ffd6d6;border-color:#b3261e">🗑 Esborrar-los tots</button></form>
  <p class="llegenda"><span style="background:#d8f3dc">⏳ Pendent</span> <span style="background:#fff3c4">📦 Preparat i enviat a la botiga</span> <span style="background:#dbe7f7">✔ Entregat</span> <span style="background:#ffd6d6">✖ Anul·lat</span></p>
  <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <p class="mut">🔒 Contra encàrrecs falsos: màxim 6 per hora des del mateix mòbil i 4 al dia amb el mateix telèfon (la DEMO no compta).
   <button class="bt" name="desbloquejar" value="1">🔓 Desbloquejar</button></p>
  <div class="scroll"><table><thead><tr><th>Fet</th><th>Botiga</th><th>Nº</th><th>Recollida</th><th>Client</th><th>Telèfon</th><th class="n">Total</th><th>Etapa</th><th>Pagament</th><th></th></tr></thead><tbody>
  <?php foreach ($encs as $e):
      $rec = trim((string)($e['tpv_tic'] ?? '')) !== ''; $nul = $e['tpv_fec'] === null; ?>
   <tr class="<?= $nul ? 'anu' : ($rec ? 'srv' : (!empty($e['prep']) ? 'prp' : 'pnd')) ?>"><td><?= h(date('d/m H:i', strtotime((string)$e['creat']))) ?></td><td><?= h((int)$e['tienda'] . ' · ' . ($totes[(int)$e['tienda']] ?? '')) ?></td><td><?= (int)$e['any'] . '-' . (int)$e['tpv_doc'] ?></td>
    <td><?= $nul ? '—' : h(date('d/m/Y', strtotime((string)$e['tpv_fec'])) . (trim((string)$e['tpv_hor']) !== '' ? ' ' . $e['tpv_hor'] : '')) ?></td>
    <td><?= h((string)($e['tpv_nomc'] ?? '')) ?></td><td><?= h((string)$e['tel']) ?><?= !empty($e['email']) ? '<br><span class="mut">✉️ ' . h((string)$e['email']) . '</span>' : '' ?></td><td class="n"><?= bw_e2((float)$e['total']) ?></td>
    <?php // 2.505: etapa 1 Pendent · 2 Preparat i enviat (qui) · 3 Entregat (la Caixa n'ha fet el tiquet) · Anul·lat (qui)
          $dq = fn($d) => h(date('d/m H:i', strtotime((string)$d)));
          $etapa = $nul ? '<b>✖ Anul·lat</b>' . (!empty($e['anul']) ? '<br><small>' . $dq($e['anul']) . ' · ' . h((string)$e['anul_per']) . '</small>' : '')
                 : ($rec ? '<b>✔ Entregat</b>' : (!empty($e['prep']) ? '<b>📦 Preparat i enviat</b><br><small>' . $dq($e['prep']) . ' · ' . h((string)$e['prep_per']) . '</small>' : '<b>⏳ Pendent</b>')); ?>
    <td><?= $etapa ?></td>
    <td><?= $nul ? '' : ($e['pagat'] ? '<span class="pag">Pagat ' . h(date('d/m H:i', strtotime((string)$e['pagat']))) . '</span>' : '<span class="pen">Bizum pendent</span>') ?></td>
    <td style="white-space:nowrap"><?= !$nul && !$rec && empty($e['prep']) ? '<button class="bt" name="enc_prep" value="' . (int)$e['id'] . '" onclick="return confirm(\'Encàrrec ' . (int)$e['tienda'] . '-' . (int)$e['any'] . '-' . (int)$e['tpv_doc'] . ': preparat i enviat a la botiga?\')">📦 Preparat</button> ' : '' ?><?= !$nul && !$rec ? '<button type="button" class="bt anub" data-anul="' . (int)$e['id'] . '" data-nom="' . h((int)$e['tienda'] . '-' . (int)$e['any'] . '-' . (int)$e['tpv_doc'] . ' · ' . (string)($e['tpv_nomc'] ?? '') . ' · ' . bw_e2((float)$e['total']) . ' €') . '" data-pagat="' . ($e['pagat'] ? 1 : 0) . '">✖ Anul·lar</button> ' : '' ?><?= !$e['pagat'] && !$nul ? '<button class="bt" name="pagat" value="' . (int)$e['id'] . '" onclick="return confirm(\'Has vist el Bizum de ' . h(bw_e2((float)$e['total'])) . ' € amb el concepte T' . (int)$e['tienda'] . ' E' . (int)$e['any'] . '-' . (int)$e['tpv_doc'] . '?\')">💶 Bizum rebut</button>' : '' ?></td></tr>
  <?php endforeach; if (!$encs) echo '<tr><td colspan="10" class="mut">Encara no n\'hi ha cap.</td></tr>'; ?>
  </tbody></table></div></form>
 </div>

 </section>
 <section id="bwp3" class="pest" role="tabpanel" hidden>
 <div class="bwc"><h3>👤 Clients de la web <span class="mut">(fitxa per telèfon: només dels que en acabar l'encàrrec diuen «Sí, guardeu-les» · el seu mòbil el saluda pel nom)</span></h3>
  <form method="post" class="clif" id="clif" data-no-pregunta="1" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
   <label>📞 Telèfon <input name="cli_tel" id="cli_tel" inputmode="tel" maxlength="15" style="width:12ch" title="Escriu el telèfon i Intro: si ja hi és es carrega per modificar, si no és una alta"></label>
   <label>👤 Nom <input name="cli_nom" id="cli_nom" maxlength="25" style="width:20ch"></label>
   <label>✉️ Email <input name="cli_email" id="cli_email" type="email" maxlength="80" autocapitalize="off" spellcheck="false" style="width:24ch"></label>
   <label>👋 Salutació <input name="cli_salut" id="cli_salut" maxlength="45" style="width:34ch" placeholder="buit = «Hola, Joan! Ja et coneixem»"></label>
   <label>🏪 Botiga <select name="cli_bot" id="cli_bot"><option value=""></option><?php foreach ($totes as $k => $n) echo '<option value="' . $k . '">' . h($k . ' · ' . $n) . '</option>'; ?></select></label>
   <button class="bt" name="cli_desar" value="1" id="cli_ok">＋ Donar d'alta</button>
   <button class="bt" name="cli_esb" value="1" id="cli_esb" hidden onclick="return confirm('Esborrar la fitxa d\'aquest client web?')">🗑 Esborrar</button>
   <button type="button" class="bt" id="cli_nou">Netejar</button> <span class="mut" id="cli_est"></span>
  </form>
  <p><input type="search" id="clicerca" placeholder="🔍 Nom o telèfon" style="width:26ch" oninput="var v=this.value.toLowerCase();document.querySelectorAll('#clitaula tbody tr[data-c]').forEach(function(r){r.hidden=v&&r.dataset.c.indexOf(v)<0})"> <span class="mut"><?= count($clis) ?> clients</span></p>
  <div class="scroll"><table id="clitaula"><thead><tr><th>Nom</th><th>Telèfon</th><th>Email</th><th>Salutació</th><th class="n">Encàrrecs</th><th class="n">Total</th><th>Primer</th><th>Últim</th><th>Botiga</th></tr></thead><tbody>
  <?php foreach ($clis as $x): ?>
   <tr data-c="<?= h(mb_strtolower((string)$x['nom'] . ' ' . $x['tel'])) ?>" data-cli="<?= h(json_encode(['t' => (string)$x['tel'], 'n' => (string)$x['nom'], 'e' => (string)($x['email'] ?? ''), 's' => (string)($x['salut'] ?? ''), 'b' => (int)($x['botiga'] ?? 0)], JSON_UNESCAPED_UNICODE)) ?>" style="cursor:pointer" title="Clica per modificar-lo"><td><b><?= h((string)$x['nom']) ?></b></td><td><?= h(trim(chunk_split((string)$x['tel'], 3, ' '))) ?></td><td><?= h((string)($x['email'] ?? '')) ?></td><td><?= h((string)($x['salut'] ?? '')) ?></td>
    <td class="n"><?= (int)$x['n'] ?></td><td class="n"><?= bw_e2((float)$x['total']) ?></td><td><?= h(date('d/m/Y', strtotime((string)$x['primer']))) ?></td><td><?= h(date('d/m/Y', strtotime((string)$x['ultim']))) ?></td>
    <td><?= $x['botiga'] ? h((int)$x['botiga'] . ' · ' . ($totes[(int)$x['botiga']] ?? '')) : '' ?></td></tr>
  <?php endforeach; if (!$clis) echo '<tr><td colspan="9" class="mut">Encara no n\'hi ha cap: surten quan fan el primer encàrrec.</td></tr>'; ?>
  </tbody></table></div>
 </div>

 </section>
 <section id="bwp4" class="pest" role="tabpanel" hidden>
 <div class="bwc"><h3>⏰ Encàrrecs fallits <span class="mut">(el client no el va acabar: 15 minuts, Sortir o 10 telèfons que no hi són · també a l'Activitat)</span></h3>
  <?php $nf = 0; try { $nf = (int)(q1('SELECT COUNT(*) n FROM web_fall')['n'] ?? 0); } catch (Throwable $e) {} ?>
  <form id="netejafall" method="post" data-no-pregunta="1" style="margin:0 0 14px;border:2px solid #b3261e;border-radius:10px;padding:10px 14px;background:#fff4f4"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
   <b>🗑 Esborrar TOTS els encàrrecs fallits (proves)</b>
   <p>S'esborraran <b><?= $nf ?> encàrrecs fallits</b>. <b>No es pot desfer.</b></p>
   <label>Llave maestra <input type="text" class="pwd" name="clau_mestra" required autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:16ch"></label>
   <button class="bt" name="neteja_fall" value="1" style="background:#ffd6d6;border-color:#b3261e">🗑 Esborrar-los tots</button></form>
  <div class="scroll"><table><thead><tr><th>Quan</th><th>Motiu</th><th>Pas</th><th>Botiga</th><th>Recollida</th><th>Client</th><th>Telèfon</th><th>Articles</th><th class="n">Total</th></tr></thead><tbody>
  <?php foreach ($falls as $x): ?>
   <tr><td><?= h(date('d/m H:i', strtotime((string)$x['creat']))) ?><?= (int)$x['prova'] ? ' <span class="mut">DEMO</span>' : '' ?></td>
    <td><?= $x['motiu'] === 'temps' ? '⏰ 15 minuts' : ($x['motiu'] === 'fora' ? '🚫 Massa intents' : ($x['motiu'] === 'rebutjat' ? '<b style="color:#b00">⛔ No acceptat</b>' : '✖ Ha sortit')) ?></td><td class="n"><?= (int)$x['pas'] ?></td>
    <td><?= $x['tienda'] ? h((int)$x['tienda'] . ' · ' . ($totes[(int)$x['tienda']] ?? '')) : '—' ?></td>
    <td><?= $x['dia'] ? h(date('d/m/Y', strtotime((string)$x['dia'])) . ($x['hora'] ? ' ' . $x['hora'] : '')) : '—' ?></td>
    <td><?= h((string)($x['nom'] ?? '')) ?><?= !empty($x['obs']) ? '<br><span class="mut">✏️ ' . h((string)$x['obs']) . '</span>' : '' ?></td>
    <td><?= h((string)($x['tel'] ?? '')) ?><?= !empty($x['email']) ? '<br><span class="mut">✉️ ' . h((string)$x['email']) . '</span>' : '' ?></td>
    <td style="white-space:pre-line"><?= h((string)($x['lin'] ?? '')) ?></td><td class="n"><?= (float)$x['total'] ? bw_e2((float)$x['total']) : '' ?></td></tr>
  <?php endforeach; if (!$falls) echo '<tr><td colspan="9" class="mut">Cap.</td></tr>'; ?>
  </tbody></table></div>
 </div>
 </section>
</div>
<script>
// 2.780: el mateix stock a tots els articles de la diada (només les files amb article)
document.addEventListener('click', function (ev) {
  var b = ev.target.closest('.stkb'); if (!b) return; var d = b.closest('.dcomp'), v = d.querySelector('.stkv').value.trim(); if (v !== '' && !/^\d{1,5}$/.test(v)) { d.querySelector('.stkv').focus(); return; }
  Array.prototype.forEach.call(d.querySelectorAll('tr'), function (tr) { var a = tr.querySelector('input[name$="[art]"]'), s = tr.querySelector('input.stk'); if (a && s && a.value.trim()) { s.value = v; s.dispatchEvent(new Event('input', {bubbles: true})); s.dispatchEvent(new Event('change', {bubbles: true})); } });
});
// 2.497: el logo es redueix aquí (màxim 640 × 240) abans d'enviar-lo; es manté la transparència (PNG)
document.getElementById('lgfit').addEventListener('change', function () {
  var fi = this.files && this.files[0]; if (!fi) return;
  var img = new Image(), u = URL.createObjectURL(fi);
  img.onload = function () {
    var k = Math.min(1, 640 / img.naturalWidth, 240 / img.naturalHeight), c = document.createElement('canvas');
    c.width = Math.max(1, Math.round(img.naturalWidth * k)); c.height = Math.max(1, Math.round(img.naturalHeight * k));
    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
    var d = c.toDataURL('image/png'); document.getElementById('lgdada').value = d;
    document.getElementById('lgv').innerHTML = '<img src="' + d + '" alt="Logo nou"> <b>Nou: prem Desar</b>';
    var mes = document.querySelector('details.mes'); if (mes) mes.open = true;
  };
  img.onerror = function () { alert('Aquesta imatge no es pot llegir. Prova amb un PNG o JPG.'); };
  img.src = u;
});
// 2.505: anul·lar un encàrrec web
(function () {
  var d = document.getElementById('danul'), pw = document.getElementById('anupw'), id = 0;
  document.querySelectorAll('.anub').forEach(function (b) { b.addEventListener('click', function () {
    id = b.dataset.anul; document.getElementById('anutxt').textContent = 'Encàrrec ' + b.dataset.nom;
    document.getElementById('anupag').hidden = b.dataset.pagat !== '1'; pw.value = ''; d.showModal(); pw.focus();
  }); });
  document.getElementById('anuno').onclick = function () { d.close(); };
  function si() {
    if (!pw.value.trim()) { pw.focus(); return; }
    document.getElementById('anuid').value = id; document.getElementById('anuclau').value = pw.value.trim(); d.close();
    document.getElementById('fanul').submit();
  }
  document.getElementById('anusi').onclick = si;
  pw.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); si(); } });
})();
// 2.496: alta de clients web. Norma: telèfon + Intro → si ja hi és, es carrega per modificar; si no, alta
(function () {
  var $ = function (i) { return document.getElementById(i); }, clis = {};
  document.querySelectorAll('#clitaula tr[data-cli]').forEach(function (r) { var c = JSON.parse(r.dataset.cli); clis[c.t] = c; r.addEventListener('click', function () { posa(c); }); });
  function posa(c) {
    $('cli_tel').value = c ? c.t : $('cli_tel').value; $('cli_nom').value = c ? c.n : ''; $('cli_email').value = c ? c.e : ''; $('cli_salut').value = c ? (c.s || '') : ''; $('cli_bot').value = c && c.b ? String(c.b) : '';
    $('cli_ok').textContent = c ? '✔ Desar' : '＋ Donar d\'alta'; $('cli_esb').hidden = !c; $('cli_est').textContent = c ? 'Modificant ' + c.n : ($('cli_tel').value ? 'Client nou' : '');
    if (c) { $('clif').scrollIntoView({block: 'nearest'}); } $('cli_nom').focus();
  }
  $('cli_tel').addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return; e.preventDefault();
    var t = this.value.replace(/\D/g, '').replace(/^34(\d{9})$/, '$1'); this.value = t; posa(clis[t] || null);
  });
  $('cli_nou').onclick = function () { $('cli_tel').value = ''; posa(null); $('cli_tel').focus(); };
})();
document.getElementById('bwinfb').onclick = function () { var p = document.getElementById('bwinf'); p.hidden = !p.hidden; };</script>
<?php finestra_fi(); foot();
