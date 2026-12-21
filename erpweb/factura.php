<?php
// Factures Emeses (com FACWIN): la factura amb les línies dels seus albarans (només consulta: es toquen a l'albarà) i les
// línies fetes a mà (faclin), que es poden afegir i modificar com a l'albarà. Totals per IVA = albarans + línies a mà.
// Factura nova (?nou=1): número, data, client i línies. Si ja és a comptabilitat: "No Modificable".
// Mateix ritme que els albarans: número + Enter, Enter de camp en camp, F2/F3 lupes, Sortir/Esc pregunten Desar o Sortir.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/factura.php';
require_login();
albpag_taula();   // 1.42: columna lin_ac de Cobrament albarà (fora de cap transacció)
// 2.547: RECTIFICATIVA (?rect=2026.A5; 2.564: també amb VeriFactu apagat). Es fa sempre a l'exercici d'avui, encara que la factura sigui d'un altre any.
$rect = null; $rectErr = ''; $rectAny = false;
if (($rk = (string)($_POST['rect'] ?? $_GET['rect'] ?? '')) !== '') {
    try {
        fac_rect_taula();   // fora de la transacció
        $rect = fac_rect_origen($rk);
        if (any_actual() !== (int)date('Y')) {
            any_prepara((int)date('Y')); if (!ficha_empresa(null, (int)date('Y'))) throw new RuntimeException('Encara no hi ha l\'exercici ' . date('Y') . ': crea\'l abans de fer la rectificativa.');
            $_SESSION['any'] = (int)date('Y'); $rectAny = true;
        }
    } catch (Throwable $e) { $rect = null; $rectErr = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$any = any_actual();
$k = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? ''));
if ($k === '' && isset($_GET['n'])) { $sn = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['s'] ?? 'A'))) ?: 'A'; $r = q1('SELECT alb_clave k FROM faccabc WHERE `any` = ? AND alb_serie = ? AND alb_num = ?', [$any, $sn, (int)$_GET['n']]); $k = $r ? (string)$r['k'] : ''; if (!$r) $err0 = t('Aquesta factura no existeix.'); }
$msg = $rectAny ? t('Ara treballes a l\'exercici') . ' ' . $any : ''; $err = $rectErr !== '' ? $rectErr : ($err0 ?? '');
$N = fn($v) => (float)str_replace(',', '.', trim((string)$v));
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['util'] ?? '') === 'esborrar') {
    csrf_check();
    try { db()->beginTransaction(); fac_esborrar($any, $k); db()->commit(); header('Location: factura.php?nou=1&esborrada=' . rawurlencode($k)); exit; }
    catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['util'] ?? '') === 'esb_apunt') {
    // Esborrar l'apunt de comptabilitat de la factura (21/11/2026): la factura torna a «Pendent de comptabilitzar» i es pot modificar
    // i tornar a passar a comptabilitat. Només si l'apunt és NOMÉS d'aquesta factura (si porta altres documents, s'ha de fer a Apunts).
    csrf_check();
    try {
        db()->beginTransaction();
        // l'apunt triat (una factura en pot tenir més d'un), i ha de ser d'aquesta factura
        $apc = preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['ap'] ?? ''));
        $ap = q1("SELECT lin_clave FROM diario WHERE `any` = ? AND (lin_tras = ? OR lin_tras LIKE ?)" . ($apc !== '' ? ' AND lin_clave = ?' : '') . ' LIMIT 1', array_merge([$any, '3/' . $k, '3/' . $k . '-%'], $apc !== '' ? [$apc] : []));
        if (!$ap) throw new RuntimeException('Aquesta factura no té aquest apunt.');
        // altres documents a l'apunt, venciments cobrats o remesats, o el cobrament dins l'apunt: no es toca (per si de cas)
        if (($motiu = fac_apunt_bloqueig($any, $k, (string)$ap['lin_clave'])) !== null) throw new RuntimeException($motiu);
        $n = ex('DELETE FROM diario WHERE `any` = ? AND lin_clave = ?', [$any, $ap['lin_clave']]);
        $queden = q1("SELECT 1 x FROM diario WHERE `any` = ? AND (lin_tras = ? OR lin_tras LIKE ?) LIMIT 1", [$any, '3/' . $k, '3/' . $k . '-%']);
        if (!$queden) ex('UPDATE faccabc SET alb_cont = NULL WHERE `any` = ? AND alb_clave = ?', [$any, $k]);   // ja no en té cap: pendent (verd)
        db()->commit();
        registre('apunt_esborrat', 'Factura ' . $k . ': apunt ' . $ap['lin_clave'] . ' (' . $n . ' línies)' . ($queden ? ' · encara en té d\'altres' : ' · pendent de comptabilitzar'));
        header('Location: factura.php?k=' . rawurlencode($k) . '&apunt_esb=' . rawurlencode((string)$ap['lin_clave'])); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if ($rectErr !== '') throw new RuntimeException($rectErr);
        if ($rect && empty($_POST['fi'])) throw new RuntimeException('Té massa línies per fer-la d\'un sol cop: deixa només les que s\'han de corregir, o fes més d\'una rectificativa.');   // max_input_vars: no han arribat totes
        $fec = (string)($_POST['alb_fec'] ?? ''); $any = any_doc($fec, $any, $k === '', $k === '' ? '' : (string)(q1('SELECT alb_fec FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k])['alb_fec'] ?? ''));   // 2.790: l'any és el de la data
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data.');   // d'un altre any: es pot, confirmant-ho (control_any_doc)
        $ls = [];
        foreach ((array)($_POST['l'] ?? []) as $l) {
            $art = (int)($l['art'] ?? 0); if (!$art && trim((string)($l['des'] ?? '')) === '') continue;
            $a = $art ? q1('SELECT art_cod, art_gru, art_alm FROM articles WHERE art_cod = ?', [$art]) : null;
            if ($art && !$a) throw new RuntimeException("L'article $art no existeix.");
            $ls[] = ['art' => $art ?: null, 'des' => trim((string)($l['des'] ?? '')), 'uni' => $N($l['uni'] ?? 0), 'en1' => $N($l['en1'] ?? 0), 'can' => $N($l['can'] ?? 0), 'dev' => $N($l['dev'] ?? 0), 'pre' => $N($l['pre'] ?? 0), 'iva' => $N($l['iva'] ?? 0), 'dto' => $N($l['dto'] ?? 0),
                     'gru' => $a['art_gru'] ?? null, 'alm' => $a['art_alm'] ?? null];
        }
        $vfF = $k === '' ? fac_vf() : null;   // 2.546: VeriFactu (apagat): una factura nova es registra en desar-la
        $pdo = db(); $pdo->beginTransaction();
        if ($k === '') {
            if ($rect) {   // 2.547: el client és el de la factura que es corregeix; la sèrie, la R amb el número següent
                $rect = fac_rect_origen($rect['any'] . '.' . $rect['alb_clave'], true);
                if ($fec < substr((string)$rect['alb_fec'], 0, 10)) throw new RuntimeException('La data no pot ser anterior a la de la factura que es rectifica.');
                $_POST['alb_cli'] = (int)$rect['alb_cli']; $_POST['alb_serie'] = FAC_SERIE_RECT; $_POST['num_nou'] = 0;
            }
            $cli = (int)($_POST['alb_cli'] ?? 0);
            $c = q1('SELECT cli_cod, cli_for FROM clients WHERE cli_cod = ?', [$cli]); if (!$c) throw new RuntimeException('Aquest client no existeix.');
            if (!$ls) throw new RuntimeException('No hi ha cap línia.');
            $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['alb_serie'] ?? 'A'))) ?: 'A';
            $num = (int)($_POST['num_nou'] ?? 0);
            if ($num > 0) { if (q1('SELECT 1 x FROM faccabc WHERE `any` = ? AND alb_serie = ? AND alb_num = ? FOR UPDATE', [$any, $serie, $num])) throw new RuntimeException("Ja existeix la factura $serie-$num."); }
            else $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM faccabc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1);
            $k = $serie . $num;
            ex("INSERT INTO faccabc (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_fecf, alb_tip, alb_pts, alb_fact, alb_st, alb_pago) VALUES (?,?,?,?,?,?,?,'T',0,'1','S',?)",
               [$any, $k, $num, $serie, $cli, $fec, $fec, (int)$c['cli_for'] ?: null]);
            if ($rect) ex('UPDATE faccabc SET alb_tip = ?, alb_pago = ? WHERE `any` = ? AND alb_clave = ?', [$rect['alb_tip'] ?: 'T', (int)$rect['alb_pago'] ?: null, $any, $k]);
        } elseif ($rect) throw new RuntimeException('Una rectificativa ha de ser una factura nova.');
        $cab = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ? FOR UPDATE', [$any, $k]);
        if (!$cab) throw new RuntimeException('Aquesta factura no existeix.');
        fac_no_registrada($any, $k);
        if (!$rect && ($mr = fac_rect_motiu($any, $k)) !== null) throw new RuntimeException($mr);   // 2.564
        if (fac_bloquejada($any, $k, $cab)) throw new RuntimeException('Aquesta factura ja està comptabilitzada: no es pot modificar.');
        if (fac_enviada($any, $k)) throw new RuntimeException('Aquesta factura ja s\'ha enviat signada al client: no es pot modificar. Fes una rectificativa.');   // 2.661
        $teAlb = (bool)q1('SELECT 1 x FROM albcab WHERE `any` = ? AND alb_fact = ? LIMIT 1', [$any, $k]);
        $set = ['alb_fec' => $fec, 'alb_dto' => $N($_POST['alb_dto'] ?? 0), 'alb_ref' => mb_substr(trim((string)($_POST['alb_ref'] ?? '')), 0, 40) ?: null];
        if (!$teAlb && (int)($_POST['alb_cli'] ?? 0)) {                       // sense albarans, el client es pot canviar
            $cli = (int)$_POST['alb_cli']; if (!q1('SELECT 1 x FROM clients WHERE cli_cod = ?', [$cli])) throw new RuntimeException('Aquest client no existeix.'); $set['alb_cli'] = $cli; }
        $ss = []; $vv = []; foreach ($set as $c2 => $v) { $ss[] = "`$c2` = ?"; $vv[] = $v; }
        ex('UPDATE faccabc SET ' . implode(', ', $ss) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vv, [$any, $k]));
        fac_desa_linies($any, array_merge($cab, $set), $ls);
        fac_recalcular($any, $k);
        if ($rect) fac_rect_desa($any, $k, $rect, (string)($_POST['rect_cau'] ?? ''), (string)($_POST['rect_mot'] ?? ''), $ls, (float)$set['alb_dto']);
        fac_vf_registra($vfF, $any, $k);
        $pdo->commit();
        $nom = $cab['alb_serie'] . '-' . $cab['alb_num'];
        if (!empty($_POST['sortir'])) { header('Location: inici.php'); exit; }
        $avc = function_exists('cont_avis') ? cont_avis() : '';   // 2.88: s'ha desat però no s'ha pogut comptabilitzar
        header('Location: factura.php?' . (!empty($_POST['seguent']) ? 'nou=1&desat=' : 'k=' . rawurlencode($k) . '&desat=') . rawurlencode($nom) . '&dk=' . rawurlencode($k) . ($avc !== '' ? '&avisc=' . rawurlencode($avc) : '')); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb factura: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['esborrada'])) $msg = t('Factura esborrada') . ': ' . preg_replace('/[^A-Za-z0-9]/', '', (string)$_GET['esborrada']) . ' (' . t('els seus albarans tornen a estar pendents') . ')';
if (isset($_GET['desat'])) $msg = t('Document desat') . ': ' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$_GET['desat']);
if (isset($_GET['avisc'])) $err = mb_substr((string)$_GET['avisc'], 0, 250);
if (isset($_GET['apunt_esb'])) $msg = t('Apunt esborrat') . ': ' . preg_replace('/[^A-Za-z0-9]/', '', (string)$_GET['apunt_esb']) . '. ' . t('La factura es pot tornar a passar a comptabilitat.');
// Com els albarans (21/11/2026): s'entra amb una factura NOVA en blanc i el cursor al número. Enter = factura nova;
// un número (o F2 cercar) obre aquella factura per modificar-la (si està comptabilitzada, només consulta).
$cab = $k !== '' ? q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]) : null;
$nou = !$cab;
$esRect = !$nou ? fac_rect($any, $k) : null; $rects = !$nou ? fac_rects_de($any, $k) : [];   // 2.547: és una rectificativa / les que té
$numNou = $nou ? max(0, (int)($_GET['num'] ?? 0)) : 0;
// Línies de la factura (21/11/2026, com FACWIN): FACLIN, que ja porta les dels albarans. Una factura feta abans per la web sense
// línies pròpies mostra les dels seus albarans a la mateixa rejilla; en desar-la passen a ser les seves (FACLIN).
// A dalt les que vénen dels albarans (lin_dalb, només consulta: es canvien a l'albarà entrant-hi des d'aquí), a sota les fetes a mà.
fac_taula();
$linAlb = []; $linMa = [];
if ($cab) {
    // Tornant d'un albarà modificat des de la factura: es refan les seves línies i es recalcula (si no és comptabilitzada)
    if (isset($_GET['recalc']) && !$esRect && !$rects && !fac_bloquejada($any, $k, $cab)) {
        try { db()->beginTransaction(); fac_refer_albarans($any, $k); fac_recalcular($any, $k); db()->commit();
              $cab = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]) ?? $cab; $msg = t('Factura recalculada amb els albarans') . ': ' . number_format((float)$cab['alb_pts'], 2, ',', '.'); }
        catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb factura recalc: ' . $e->getMessage()); $err = $e->getMessage(); }
    }
    $teAlb = fac_te_albarans($any, $k);
    foreach (q('SELECT * FROM faclin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $k]) as $l) { if (fac_es_dalb($l, $teAlb)) $linAlb[] = $l; else $linMa[] = $l; }
    $senseFl = $teAlb && !$linAlb && !$linMa;   // 2.459: sense FACLIN el total és el dels albarans (factura.js no el recalcula)
    if ($teAlb && !$linAlb) $linAlb = fac_linies_albarans($any, $k);   // factura d'abans de la web: les dels albarans
}
$serieNova = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['s'] ?? 'A'))) ?: 'A';   // 2.523: la sèrie triada en donar d'alta un número
$cab = $cab ?? ['alb_serie' => $serieNova, 'alb_num' => $numNou ?: '', 'alb_fec' => date('Y-m-d'), 'alb_cli' => $nou && (int)($_GET['cli'] ?? 0) > 0 ? (int)$_GET['cli'] : '', 'alb_dto' => 0, 'alb_ref' => ''];
if ($nou && $rect) {   // 2.547: la rectificativa surt amb totes les línies en negatiu; es treu o es canvia el que no s'ha de tornar
    $rNum = $rect['alb_serie'] . '-' . $rect['alb_num']; $numNou = 0; $serieNova = FAC_SERIE_RECT;
    $cab = ['alb_serie' => FAC_SERIE_RECT, 'alb_num' => '', 'alb_fec' => date('Y-m-d'), 'alb_cli' => $rect['alb_cli'], 'alb_dto' => $rect['alb_dto'], 'alb_ref' => 'Rectifica ' . $rNum, 'alb_tip' => $rect['alb_tip']];
    $linMa = !empty($ls) ? array_map(fn($l) => ['lin_art' => $l['art'], 'lin_des' => $l['des'], 'lin_can' => $l['can'], 'lin_dev' => $l['dev'], 'lin_pre' => $l['pre'], 'lin_dto' => $l['dto'], 'lin_iva' => $l['iva']], $ls) : fac_rect_linies($rect);   // si hi ha hagut un error, el que s'havia escrit
} elseif ($nou) $rect = null;
$cli = $cab['alb_cli'] !== '' ? q1('SELECT * FROM clients WHERE cli_cod = ?', [(int)$cab['alb_cli']]) : null;
// Tots els apunts de comptabilitat que porten aquesta factura (n'hi pot haver més d'un, p. ex. el de la factura i el del cobrament)
// (FACWIN TrasCon.pas: LIN_TRAS = «3/» + clau [+ «-any»] per a les factures de VENDA; «0/» rebudes, «1/» pagaments, «2/» cobraments)
$apunts = !$nou ? q("SELECT lin_clave, MIN(lin_fec) fec FROM diario WHERE `any` = ? AND (lin_tras = ? OR lin_tras LIKE ?) GROUP BY lin_clave ORDER BY lin_clave", [$any, '3/' . $k, '3/' . $k . '-%']) : [];
$apunt = $apunts[0] ?? null;
// Correcció (21/11/2026): abans la web sumava albarans + FACLIN i alguna factura va quedar desada amb el total DOBLE.
// Si el total desat és exactament el doble de les seves línies, es torna a calcular (amb les línies de FACLIN, com FACWIN).
if (!$nou && !$esRect && !$rects && !fac_registrada($any, $k)) {
    $sFl = (float)(q1('SELECT COALESCE(SUM(lin_imp), 0) s FROM faclin WHERE `any` = ? AND lin_clave = ?', [$any, $k])['s'] ?? 0);
    $sAl = (float)(q1('SELECT COALESCE(SUM(l.lin_imp), 0) s FROM alblin l JOIN albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave WHERE c.`any` = ? AND c.alb_fact = ?', [$any, $k])['s'] ?? 0);
    $bru = 0.0; for ($j = 1; $j <= 3; $j++) $bru += (float)($cab["alb_bru$j"] ?? 0);
    if ($sFl > 0 && $sAl > 0 && abs($sFl - $sAl) < 0.02 && abs($bru - ($sFl + $sAl)) < 0.05) {
        try { db()->beginTransaction(); fac_recalcular($any, $k); db()->commit(); registre('factura_corregida', $k . ': total doble ' . $cab['alb_pts'] . ' recalculat');
              $cab = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]) ?? $cab; $msg = t('Total corregit (sortia doble)') . ': ' . number_format((float)$cab['alb_pts'], 2, ',', '.'); }
        catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb factura correccio: ' . $e->getMessage()); }
    }
}
// Comptabilitzada (marcada, o ja té l'apunt de comptabilitat): només consulta, i als albarans no s'hi pot anar
$blocC = !$nou && fac_bloquejada($any, $k, $cab);   // 2.88: l'assentament automàtic no bloqueja (es refà en desar)
$env = $nou ? null : fac_enviada($any, $k);   // 2.661: enviada signada per correu = no modificable
$bloc = $blocC || $esRect || $rects || $env;   // 2.564: la rectificativa i la factura que ja en té, només consulta
$reg = !$nou && fac_registrada($any, $k);
$albs = !$nou ? q('SELECT alb_clave, alb_serie, alb_num, alb_fec, alb_pts FROM albcab WHERE `any` = ? AND alb_fact = ? ORDER BY alb_fec, alb_num', [$any, $k]) : [];
$ant = !$nou ? q1('SELECT alb_clave k FROM faccabc WHERE `any` = ? AND alb_serie = ? AND alb_num < ? ORDER BY alb_num DESC LIMIT 1', [$any, $cab['alb_serie'], $cab['alb_num']]) : null;
$seg = !$nou ? q1('SELECT alb_clave k FROM faccabc WHERE `any` = ? AND alb_serie = ? AND alb_num > ? ORDER BY alb_num LIMIT 1', [$any, $cab['alb_serie'], $cab['alb_num']]) : null;
head('Factures Emeses');
$dk = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['dk'] ?? ''));   // document acabat de desar: enllaç per tornar-hi
$avis = ($msg ? '<span class="okmsg">' . ($dk !== '' && $dk !== $k ? '<a href="factura.php?k=' . h(rawurlencode($dk)) . '" title="' . h(t('Tornar a obrir aquesta factura')) . '">' . h($msg) . '</a>' : h($msg)) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : '');
finestra('Factures Emeses', 'factura', [
    ['menys', 'Esborrar línia (F8)', $bloc ? null : 'id:bf8'], ['mes', 'Inserir línia (Ins)', $bloc ? null : 'id:bins'], ['txt', 'Envàs SÍ', 'id:bcxenv'], '|',
    ['albara', 'Generar Factures', 'href:generar_fac.php?m=pend'], ['llistat', 'Llistat Factures', 'href:llistalb.php?doc=fac&torna=' . rawurlencode('factura.php' . ($nou ? '' : '?k=' . $k))], '|',
    ['imprimir', 'Imprimir', 'id:bimprang'], ['facxml', 'Factura electrònica (XML)', $nou ? null : 'pdf:efactura.php?k=' . rawurlencode($k), 'Primer obre una factura desada (fletxes, F2 o Llistat)'],   // 2.563; 2.658 avís
    ['esborrar', 'Esborrar la factura', !$nou && !$blocC && !$rects && !$env ? 'id:besb' : null],
    ...(!$nou && !$esRect && (float)$cab['alb_pts'] > 0 && strtoupper(trim((string)$cab['alb_serie'])) !== SERIE_PRIVADA ? [['txt', 'Rectificar', 'href:factura.php?nou=1&rect=' . $any . '.' . rawurlencode($k)]] : []),
    ['desar', 'Desar (Ctrl+S)', $bloc ? null : 'submit:desar'], ['cercar', 'Cercar factura (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
echo imp_rang_dades('fac', $nou ? null : ($cab ?? null));   // 2.151: filtres de document a document i de data a data
finestra_cerca('Cercar factura', 'api.php?f=factures', 'factura.php?k=', 'Número, codi o nom del client, data (dd/mm)...', 'fac');
$m = fn($x) => number_format((float)$x, 2, '.', ',');
$q3 = fn($x) => number_format((float)$x, 3, '.', ',');
$fv = fn($x, $d = 2) => $x === null || $x === '' ? '' : number_format((float)$x, $d, '.', '');
?>
<?php if (!$nou && $apunts): ?><form method="post" id="fapunt" action="factura.php?k=<?= h(rawurlencode($k)) ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="util" value="esb_apunt"><input type="hidden" name="ap" id="fapunt_ap" value=""></form>
<dialog id="dapunt" class="dapunt"><b id="dapTit"></b><p id="dapMotiu" class="mut"></p>
  <div class="fila"><a id="dapVeure" class="bcopia" href="#"><?= icona_f('cercar', 16) ?> <?= h(t('Veure l\'apunt')) ?></a>
  <button type="button" id="dapEsb" class="bcopia perill"><?= icona_f('esborrar', 16) ?> <?= h(t('Esborrar l\'apunt')) ?></button>
  <button type="button" id="dapNo" class="bcopia"><?= h(t('Cancel·lar')) ?></button></div></dialog>
<script>
// Clic al número d'apunt (21/11/2026): preguntar si es vol VEURE o ESBORRAR
document.addEventListener('DOMContentLoaded', function () {
  var d = document.getElementById('dapunt'); if (!d) return;
  document.querySelectorAll('.apnum').forEach(function (b) {
    b.addEventListener('click', function () {
      document.getElementById('dapTit').textContent = b.dataset.tit;
      document.getElementById('dapVeure').href = b.dataset.veure;
      var esb = document.getElementById('dapEsb'), mot = document.getElementById('dapMotiu');
      esb.hidden = !!b.dataset.motiu; mot.textContent = b.dataset.motiu ? '🔒 ' + b.dataset.motiu : '';
      esb.onclick = function () { d.close(); window.erpPregunta(b.dataset.msg).then(function (si) { if (si) { document.getElementById('fapunt_ap').value = b.dataset.ap; document.getElementById('fapunt').submit(); } }); };
      d.showModal();
    });
  });
  document.getElementById('dapNo').addEventListener('click', function () { d.close(); });
  d.addEventListener('click', function (ev) { if (ev.target === d) d.close(); });
});
</script><?php endif; ?>
<?php if (!$nou && !$blocC && !$rects && !$env): ?><form method="post" id="fesb" action="factura.php?k=<?= h(rawurlencode($k)) ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="util" value="esborrar"></form><?php endif; ?>
<form method="post" id="fitxa" class="fitxa factura albara facvenda"<?= !empty($senseFl) ? ' data-sensefl="1"' : '' ?> data-tip="<?= h((string)(($cab['alb_tip'] ?? '') ?: 'T')) ?>" action="factura.php<?= $nou ? '' : '?k=' . h(rawurlencode($k)) ?>" data-num="<?= h((string)$cab['alb_num']) ?>" data-k="<?= h($nou ? '' : $k) ?>"
  data-msg-esb="<?= h(t('Esborrar la factura') . ' ' . $cab['alb_serie'] . '-' . $cab['alb_num'] . '? ' . t('Els seus albarans tornaran a estar pendents.')) ?>"
  data-msg-alta="<?= h(t('La factura %s no existeix. La vols donar d\'alta?')) ?>" data-msg-treu="<?= h(t('Esborrar la línia «%s». És correcte?')) ?>"
  data-msg-nocodi="<?= h(t('No hi ha codi d\'article.')) ?>" data-msg-cli="<?= h(t('Primer posa el client.')) ?>"
  data-msg-artc="<?= h(t('Articles del client')) ?>" data-msg-arts="<?= h(t('Tots els articles')) ?>" data-msg-cop-titol="<?= h(t('Copiar factura')) ?>" data-msg-cop-cap="<?= h(t('Aquest client no té factures anteriors.')) ?>"
  data-msg-si="<?= h(t('Envàs SÍ')) ?>" data-msg-no="<?= h(t('Envàs NO')) ?>" data-cxdef="<?= !empty(ficha_empresa()['em_env']) ? 1 : 0 ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="num_nou" value="<?= $numNou ?: '' ?>"><input type="hidden" name="seguent" value=""><input type="hidden" name="sortir" value="">
<?php if ($nou && $rect): ?><input type="hidden" name="rect" value="<?= h($rect['any'] . '.' . $rect['alb_clave']) ?>">
<div class="fila"><b><?= h(t('Factura rectificativa') . ' · ' . t('corregeix la factura') . ' ' . $rNum . ' · ' . date('d/m/Y', strtotime((string)$rect['alb_fec'])) . ' · ' . number_format((float)$rect['alb_pts'], 2, ',', '.') . ' €') ?></b></div>
<div class="fila"><label class="c"><span><?= h(t('Per què')) ?></span><select name="rect_cau"><?php foreach (FAC_RECT_CAUSES as $rt => $rx) echo '<option value="' . $rt . '"' . (($_POST['rect_cau'] ?? 'D') === $rt ? ' selected' : '') . '>' . h(t($rx[0])) . '</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Motiu')) ?></span><input name="rect_mot" maxlength="200" style="width:45ch" required autofocus value="<?= h((string)($_POST['rect_mot'] ?? '')) ?>"></label></div>
<p class="nota"><?= h(t('Surten totes les línies en negatiu. Deixa només el que s\'ha de corregir: esborra la resta (F8) o canvia\'n la quantitat.')) ?></p>
<?php elseif ($esRect): ?><div class="fila"><b><?= h(t('Factura rectificativa') . ' · ' . t('corregeix la factura') . ' ' . $esRect['o_num'] . ' · ' . date('d/m/Y', strtotime((string)$esRect['o_fec'])) . ' · ' . $esRect['motiu']) ?></b></div><p class="nota"><?= h(t('Una rectificativa desada no es canvia: esborra-la i torna-la a fer.')) ?></p>
<?php elseif ($rects): ?><div class="fila"><b><?= h(t('Rectificada per') . ': ' . implode(', ', array_map(fn($r) => $r['alb_serie'] . '-' . $r['alb_num'] . ' (' . date('d/m/Y', strtotime((string)$r['alb_fec'])) . ', ' . number_format((float)$r['alb_pts'], 2, ',', '.') . ' €)', $rects))) ?></b></div><p class="nota"><?= h(t('Aquesta factura té una rectificativa: no es pot canviar ni esborrar.')) ?></p><?php endif; ?>
<div class="albcap">
 <div class="col">
  <div class="fila">
    <?= $nou && !$rect ? f_sel('alb_serie', 'Sèrie', ['alb_serie' => $serieNova], f_opciones('gserie', 'g_cod', 'g_cod')) : '<label class="c"><span>' . h(t('Sèrie')) . '</span><input id="serie" value="' . h($cab['alb_serie']) . '" readonly tabindex="-1" style="width:4ch"></label>' ?>
    <label class="c"><span><?= h(t('Factura')) ?></span><input id="codi" value="<?= h((string)$cab['alb_num']) ?>" class="n" style="width:8ch" placeholder="<?= h(t('(nou)')) ?>"<?= $nou && $rect ? ' readonly tabindex="-1"' : ($numNou ? '' : ' autofocus') ?> title="<?= h(t('Escriu un número i prem Enter')) ?>"></label>
    <label class="c"><span><?= h(t('Data')) ?></span><input type="date" name="alb_fec" id="alb_fec" value="<?= h((string)$cab['alb_fec']) ?>" required<?= $bloc ? ' readonly' : '' ?><?= $numNou ? ' autofocus' : '' ?>></label>
    <?= $ant ? '<a class="fl" href="factura.php?k=' . rawurlencode($ant['k']) . '">' . icona_f('ant', 22) . '</a>' : '<span class="fl off">' . icona_f('ant', 22) . '</span>' ?>
    <?= $seg ? '<a class="fl" href="factura.php?k=' . rawurlencode($seg['k']) . '">' . icona_f('seg', 22) . '</a>' : '<span class="fl off">' . icona_f('seg', 22) . '</span>' ?>
  </div>
  <div class="fila">
    <label class="c"><span><?= h(t('Client')) ?></span><input name="alb_cli" id="alb_cli" value="<?= h((string)$cab['alb_cli']) ?>" class="n" style="width:8ch" required<?= ($albs || $bloc || ($nou && $rect)) ? ' readonly tabindex="-1"' : ' data-cerca="clients" data-cerca-titol="' . h(t('Cercar client')) . ' (F2)"' ?>></label>
    <?php if (!$bloc && $nou && !$rect): // Copiar factura: només en una factura nova (número en blanc), demanat per l'usuari ?>
    <button type="button" id="bcopc" class="bcopia" title="<?= h(t('Copiar les línies d\'una factura anterior d\'aquest client')) ?>"><?= icona_f('albara', 16) ?> <?= h(t('Copiar factura')) ?></button><?php endif; // F3 articles del client i F2 tots els articles: només amb el teclat (sense botons, demanat per l'usuari) ?>    <label class="c"><span><?= h(t('Dte')) ?></span><input name="alb_dto" value="<?= h($fv($cab['alb_dto'])) ?>" class="n" style="width:6ch"<?= $bloc ? ' readonly' : '' ?>></label>
    <label class="c"><span><?= h(t('Referència')) ?></span><input name="alb_ref" value="<?= h((string)($cab['alb_ref'] ?? '')) ?>" maxlength="40" style="width:32ch"<?= $bloc ? ' readonly' : '' ?>></label>
    <?php if (!$nou): // Comptabilitat (21/11/2026): vermell = comptabilitzada (amb l'apunt i el botó per esborrar-lo), verd = pendent ?>
    <span class="comptab <?= $blocC ? 'si' : ($apunts ? 'auto' : 'no') ?>"><?= $blocC ? h(t($reg ? 'Registrada a VeriFactu' : 'Comptabilitzada')) . ($apunts ? ' · ' . h(t(count($apunts) > 1 ? 'Apunts' : 'Apunt')) : '')
        : ($apunts ? h(t('Comptabilitzada automàticament')) . ' · ' . h(t('Apunt')) : h(t('Pendent de comptabilitzar'))) ?>
      <?php foreach ($apunts as $a): $ac = (string)$a['lin_clave']; $mot = fac_apunt_bloqueig($any, $k, $ac); ?>
      <button type="button" class="apnum" data-ap="<?= h($ac) ?>" data-veure="apunts.php?s=<?= preg_match('/^B/i', $ac) ? 'B' : 'A' ?>&amp;n=<?= h(rawurlencode(preg_replace('/\D/', '', $ac))) ?>"
        data-tit="<?= h(t('Apunt') . ' ' . $ac . ($a['fec'] ? ' · ' . date('d/m/Y', strtotime((string)$a['fec'])) : '')) ?>" data-motiu="<?= h($mot !== null ? t($mot) : '') ?>"
        data-msg="<?= h(t('Esborrar l\'apunt') . ' ' . $ac . ' ' . t('de comptabilitat? La factura tornarà a quedar pendent de comptabilitzar.')) ?>" title="<?= h(t('Veure o esborrar l\'apunt')) ?>"><?= h($ac) ?></button>
      <?php endforeach; ?></span>
    <?php endif; ?>
    <?php if ($env): // 2.661: enviada signada per correu → no modificable ?>
    <span class="comptab si" title="<?= h(t('Per corregir-la, fes una rectificativa.')) ?>">🔒 <?= h(sprintf(t('Enviada signada el %s a %s: no modificable'), date('d/m/Y H:i', (int)strtotime((string)$env['data'])), (string)$env['email'])) ?></span>
    <?php endif; ?>
  </div>
 </div>
 <div class="facdreta">
 <div class="clidades" id="clidades"><?php $c = $cli ?? [];
   echo '<span class="cd">' . h($c['cli_raz'] ?? '') . '</span><span class="cd">' . h($c['cli_nom'] ?? '') . '</span><span class="cd">' . h(trim(($c['cli_dom'] ?? '') . ' ' . ($c['cli_pob'] ?? ''))) . '</span>'
      . '<span class="cd2"><span class="cd">' . h($c['cli_dni'] ?? '') . '</span><span class="cd">' . h($c['cli_te1'] ?? '') . '</span></span>'; ?></div>
 </div>
</div>
<?php // UNA sola rejilla (21/11/2026): primer les línies dels albarans (només consulta: es canvien a l'albarà, entrant-hi des
      // d'aquí), després les fetes a mà, d'un altre color i editables. Les dels albarans no s'envien en desar (inputs sense nom). ?>
<div class="rej linies" oncontextmenu="return false"><table id="linies"><thead><tr><th><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n cx"><?= h(t('Caixa')) ?></th><th class="n cx"><?= h(t('Env.')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><th class="n"><?= h(t('Devol.')) ?></th><th class="n"><?= h(t('Preu')) ?></th><th class="n"><?= h(t('Dte')) ?></th><th class="n"><?= h(t('Import')) ?></th><th class="n"><?= h(t('Iva')) ?></th></tr></thead><tbody>
<?php
$ambAlb = (bool)$linAlb;   // el color de les línies fetes a mà només quan la factura ve d'albarans (una factura feta a mà es veu com un albarà)
$dPre = ($nou && $rect) || $esRect ? 4 : 2;   // 2.547: la rectificativa, amb el preu exacte de l'original
$fila = function (int $i, array $l, bool $dalb = false) use ($bloc, $fv, $ambAlb, $dPre): string {
    $ro = ($bloc || $dalb) ? ' readonly tabindex="-1"' : ''; $p = 'l[' . $i . ']';
    $in = fn($c, $cls, $v, $w, $extra = '') => '<td><input' . ($dalb ? '' : ' name="' . $p . '[' . $c . ']"') . ' class="' . $cls . '" value="' . h($v) . '" style="width:' . $w . 'ch"' . $ro . ($dalb ? '' : $extra) . '></td>';
    $cx = fn($c, $cls, $v, $w) => str_replace('<td>', '<td class="cx">', $in($c, $cls, $v, $w));
    return '<tr class="' . ($dalb ? 'dalb' : ($ambAlb ? 'ama' : '')) . '"' . ($dalb ? ' title="' . h(t('Línia dels albarans: es modifica a l\'albarà (enllaç a sota)')) . '"' : '') . '>' . $in('art', 'n art', (string)($l['lin_art'] ?? ''), 8, ' data-cerca="articles" data-cerca-extra="&amp;venda=1"') . $in('des', 'des', (string)($l['lin_des'] ?? ''), 32, ' maxlength="35"')
         . $cx('uni', 'n uni', $fv($l['lin_uni'] ?? '', 0), 5) . $cx('en1', 'n en1', $fv($l['lin_en1'] ?? '', 2), 6)
         . $in('can', 'n can', $fv($l['lin_can'] ?? '', 3), 8) . $in('dev', 'n dev vermell', (float)($l['lin_dev'] ?? 0) ? $fv($l['lin_dev'], 3) : '', 7) . $in('pre', 'n pre', $fv($l['lin_pre'] ?? '', $dPre), 8) . $in('dto', 'n dto', $fv($l['lin_dto'] ?? '', 2), 5)
         . '<td class="n imp">' . h($fv($l['lin_imp'] ?? '', 2)) . '</td>' . $in('iva', 'n iva', $fv($l['lin_iva'] ?? '', 0), 4, ' tabindex="-1"') . '</tr>';
};
foreach ($linAlb as $l) echo $fila(0, $l, true);
foreach ($linMa as $i => $l) echo $fila($i, $l);
if (!$bloc) echo $fila(count($linMa), []);
?>
</tbody></table></div>
<template id="nova-linia"><?= $bloc ? '' : $fila(9999, []) ?></template>
<?php   // 2.458: els totals surten també a la factura nova (factura.js els recalcula a cada canvi)
  $col = ['brut' => [], 'base' => [], 'iva' => [], 'req' => []];
  for ($j = 1; $j <= 3; $j++) if ((float)($cab["alb_bru$j"] ?? 0) != 0 || (float)($cab["alb_bim$j"] ?? 0) != 0) { $col['brut'][] = $m($cab["alb_bru$j"]); $col['base'][] = $m($cab["alb_bim$j"]); $col['iva'][] = '<small>' . (float)$cab["alb_tiva$j"] . '</small> ' . $m($cab["alb_iva$j"]); $col['req'][] = '<small>' . (float)$cab["alb_treq$j"] . '</small> ' . $m($cab["alb_req$j"]); }
  $caixa = fn($t, $v) => '<div class="tcaixa"><b>' . h(t($t)) . '</b><div>' . ($v ? implode('<br>', $v) : '0.00') . '</div></div>';
  echo '<div class="totals albtot" id="totals">' . $caixa('Total Brut', $col['brut']) . $caixa('Base Imp.', $col['base']) . '<div class="tcaixa"><b>' . h(t('Descompte')) . '</b><div>' . h(t('Dte')) . ' ' . h((string)(float)($cab['alb_dto'] ?? 0)) . '<br>' . $m($cab['alb_des'] ?? 0) . '</div></div>'
     . $caixa('I.V.A.', $col['iva']) . $caixa('R. Equiv.', $col['req']) . '<div class="tcaixa gran"><b>' . h(t('Total')) . '</b><div>' . $m($cab['alb_pts'] ?? 0) . '</div></div></div>';
  if (!$nou && $albs) echo '<p class="mut">' . h(t('Albarans')) . ': ' . implode(', ', array_map(fn($a) => $bloc ? h($a['alb_serie'] . '-' . $a['alb_num'])   // comptabilitzada: sense enllaç
      : '<a href="albara.php?k=' . h(rawurlencode($a['alb_clave'])) . '&amp;fac=' . h(rawurlencode($k)) . '" title="' . h(t('Modificar l\'albarà: en desar-lo es torna a la factura i es recalcula')) . '">' . h($a['alb_serie'] . '-' . $a['alb_num']) . '</a>', $albs)) . '</p>';
?>
<?= $nou && $rect ? '<input type="hidden" name="fi" value="1">' : '' ?>
</form>
<script src="assets/factura.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php finestra_fi(); foot();
