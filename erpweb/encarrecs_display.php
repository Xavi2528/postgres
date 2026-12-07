<?php
// Botigues Caixa > Display Encàrrecs (23/11/2026, demanat per l'usuari): els encàrrecs del dia de TOTES les botigues alhora,
// en una pantalla gran a l'Oficina i a l'Obrador (botó «Encarrecs Botigues»; funciona igual). Per anul·lar, encarrecs.php.
//   - Quatre colors i caselles per veure'ls o no (24/11/2026): DE PLANTILLA (tpv_dia = 'SI', els que genera la plantilla; lila),
//     MANUALS (fets a la caixa; blau), PREPARATS (amb albarà a la botiga; taronja) i SERVITS (verd, lliurat al client; mana sobre els altres).
//   - PREPARAT (24/11/2026, l'usuari): l'obrador prepara l'encàrrec i en fa un ALBARÀ al client de la botiga (t49ten.em_cli, sèrie em_ser).
//     Si hi ha articles de PES (articles.art_pes), primer es posen els kg reals: es corregeix la línia de l'albarà I la de l'encàrrec
//     (quantitat, import i total, perquè la caixa cobri el que toca). Les línies de l'albarà porten lin_enc = 'S' (línia d'encàrrec, com FACWIN).
//     L'encàrrec queda LLIGAT a l'albarà (taula enc_alb); un encàrrec preparat no en torna a fer cap. Si l'albarà s'esborra, l'encàrrec torna a pendent.
//   - TRAÇABILITAT (l'usuari): encàrrec → albarà (enc_alb) → factura (albcab.alb_fact, com FACWIN). El detall de l'encàrrec mostra albarà i factura.
//   - Fons clar, també en Mode TV (l'usuari no el vol fosc).
//   - Vista «Per botiga»: una columna per botiga; cada encàrrec és una icona (hora, client, nº d'articles) i en tocar-la, el detall i el botó PREPARAT.
//   - Vista «Per article»: quantitat de cada article per botiga i total (el que ha de fer l'obrador).
//   - Es refresca sol cada minut (així la sessió no caduca); els encàrrecs que arriben de nou surten marcats «NOU».
//   - Mode TV (?tv=1): la pantalla sola, sense menús, a pantalla completa i amb lletra més gran (A− / A+).
// Dades: t71enc / t71encl (tpvweb, columna tienda) i les notes de línia de tpw_encnotes (base <base>_tpv), com encarrecs.php.
// Sense telèfons ni imports: és una pantalla que pot veure tothom de l'obrador.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/encarrecs.php';
require_once __DIR__ . '/inc/albara.php'; require_once __DIR__ . '/inc/enc_hores.php';
$api = isset($_GET['f']);
require_login($api);

/** Enllaç encàrrec → albarà (una fila per encàrrec preparat). Fora de cap transacció (CREATE fa commit). */
function enc_alb_taula(): void {
    if (!empty($_SESSION['enc_alb_ok'])) return;
    ex('CREATE TABLE IF NOT EXISTS enc_alb (tienda SMALLINT NOT NULL, `any` SMALLINT NOT NULL, tpv_doc INT NOT NULL, alb_any SMALLINT NOT NULL, alb_clave VARCHAR(20) NOT NULL,
        creat DATETIME NULL, treb INT NULL, PRIMARY KEY (tienda, `any`, tpv_doc), KEY k_alb (alb_any, alb_clave)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $_SESSION['enc_alb_ok'] = 1;
}
/** PREPARAT: kg reals dels articles de pes (a l'encàrrec i a l'albarà), albarà al client de la botiga i enllaç encàrrec → albarà. Tot o res. */
function enc_preparar(): array {
    $tda = (int)($_POST['tienda'] ?? 0); $y = (int)($_POST['any'] ?? 0); $doc = (int)($_POST['doc'] ?? 0);
    $kg = json_decode((string)($_POST['kg'] ?? '{}'), true); if (!is_array($kg)) $kg = [];
    $id = [$tda, $y, $doc];
    $bot = q1('SELECT em_cli, em_ser FROM t49ten WHERE em_cod = ?', [$tda]);
    $cli = (int)($bot['em_cli'] ?? 0);
    if ($cli < 1) return ['error' => t("Aquesta botiga no té client per fer-li albarans: posa'l a Botigues Caixa > Botigues (Equiv. Client).")];
    $cc = q1('SELECT cli_for FROM clients WHERE cli_cod = ?', [$cli]);
    if (!$cc) return ['error' => t('El client de la botiga no existeix.') . " ($cli)"];
    $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($bot['em_ser'] ?? ''))) ?: 'A';
    $salt = [];
    $pdo = db(); $pdo->beginTransaction();
    try {
        $e = q1('SELECT tpv_fec, tpv_tic FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ? FOR UPDATE', $id);
        if (!$e) throw new RuntimeException(t('No existeix aquest encàrrec.'));
        if (trim((string)$e['tpv_tic']) !== '') throw new RuntimeException(t('Aquest encàrrec ja està servit.'));
        $x = q1('SELECT a.alb_serie, a.alb_num FROM enc_alb x LEFT JOIN albcab a ON a.`any` = x.alb_any AND a.alb_clave = x.alb_clave WHERE x.tienda = ? AND x.`any` = ? AND x.tpv_doc = ? FOR UPDATE', $id);
        if ($x && $x['alb_num'] !== null) throw new RuntimeException(t('Aquest encàrrec ja està preparat: albarà') . " {$x['alb_serie']}-{$x['alb_num']}.");
        if ($x) ex('DELETE FROM enc_alb WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', $id);   // el seu albarà s'havia esborrat: es torna a preparar
        $fec = (string)$e['tpv_fec']; $aany = (int)substr($fec, 0, 4);
        $ls = []; $canvi = false;
        // 2.577: el que va arribar fora d'hora ja és a l'albarà del viatge 2: no s'hi torna a posar (i els kg reals es corregeixen allà)
        $v2 = []; $v2t = []; $kv2 = null; foreach (enc_v2_files($tda, $y, $doc, '', true) as $r) { $v2[(int)$r['art']][] = $r + ['resta' => (float)$r['can']]; $kv2 = [(int)$r['alb_any'], (string)$r['alb_clave']]; }
        foreach (q('SELECT l.tpv_num num, l.tpv_art art, l.tpv_des d, COALESCE(l.tpv_can,0) can, COALESCE(l.tpv_pre,0) pre, COALESCE(a.art_pes,0) pes
                    FROM t71encl l LEFT JOIN articles a ON a.art_cod = l.tpv_art WHERE l.tienda = ? AND l.`any` = ? AND l.tpv_doc = ? ORDER BY l.tpv_num', $id) as $l) {
            $can = (float)$l['can']; $dem = $can;
            if ((int)$l['pes'] && isset($kg[$l['num']])) {          // article de pes: els kg reals
                $k = round((float)str_replace(',', '.', (string)$kg[$l['num']]), 3);
                if ($k <= 0 || $k > 9999) throw new RuntimeException(t('Pes no vàlid') . ': ' . trim((string)$l['d']));
                if (abs($k - $can) > 0.0005) {
                    ex('UPDATE t71encl SET tpv_can = ?, tpv_imp = ? WHERE tienda = ? AND `any` = ? AND tpv_doc = ? AND tpv_num = ?', array_merge([$k, round($k * (float)$l['pre'], 2)], $id, [(int)$l['num']]));
                    $can = $k; $canvi = true;
                }
            }
            $a = (int)$l['art'] > 0 ? alb_preu_article((int)$l['art'], $cli) : null;   // preu de la tarifa del client de la botiga
            if (!$a) { $salt[] = trim((string)$l['d']); continue; }
            while ($dem > 0.0005 && !empty($v2[(int)$l['art']])) {
                $r = array_shift($v2[(int)$l['art']]); $ja = min($dem, $r['resta']); $dem = round($dem - $ja, 3);
                $real = $dem < 0.0005 ? $can : min($can, $ja);   // l'última part es queda la diferència de pes
                if (abs($real - $ja) > 0.0005 && trim((string)$r['alb_fact']) === '') { enc_v2_ajusta($r, $real - $ja); $r['can'] = (float)$r['can'] + $real - $ja; $v2t[$r['alb_any'] . '|' . $r['alb_clave']] = 1; }
                $r['resta'] = round($r['resta'] - $ja, 3); if ($r['resta'] > 0.0005) array_unshift($v2[(int)$l['art']], $r);   // el mateix article en una altra línia
                $can = round($can - $real, 3);
            }
            if ($can < 0.0005) continue;
            $ls[] = ['art' => $a['cod'], 'des' => $a['des'], 'can' => $can, 'dev' => 0, 'pre' => $a['pre'], 'dto' => $a['dto'], 'iva' => $a['iva'], 'gru' => $a['gru'], 'alm' => $a['alm'], 'enc' => 'S'];
        }
        foreach (array_keys($v2t) as $x) { [$xa, $xk] = explode('|', (string)$x, 2); enc_v2_totals((int)$xa, $xk); }
        if (!$ls && !$kv2) throw new RuntimeException(t("Cap línia de l'encàrrec és un article de l'Oficina: no es pot fer l'albarà."));
        if ($canvi) ex('UPDATE t71enc SET tpv_tot = (SELECT ROUND(COALESCE(SUM(l.tpv_imp), 0), 2) FROM t71encl l WHERE l.tienda = ? AND l.`any` = ? AND l.tpv_doc = ?) WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', array_merge($id, $id));
        if ($ls) $k = alb_crear($aany, $serie, $cli, $fec, '1', $ls, (int)($cc['cli_for'] ?? 0) ?: null);
        else [$aany, $k] = $kv2;   // tot l'encàrrec és al viatge 2
        ex('INSERT INTO enc_alb (tienda, `any`, tpv_doc, alb_any, alb_clave, creat, treb) VALUES (?, ?, ?, ?, ?, NOW(), ?)', array_merge($id, [$aany, $k, !empty($_SESSION['treb']) ? (int)$_SESSION['treb'] : null]));
        $pdo->commit();
    } catch (Throwable $x) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $x; }
    $r = q1('SELECT alb_serie, alb_num FROM albcab WHERE `any` = ? AND alb_clave = ?', [$aany, $k]);
    $nalb = $r['alb_serie'] . '-' . $r['alb_num'];
    registre('enc_preparar', "Botiga $tda, encàrrec $doc ($y) → albarà $nalb" . ($canvi ? ' (pes corregit)' : ''));
    $avis = '';
    if ($canvi) { $t = q1('SELECT tpv_tot, tpv_efe FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', $id); if ((float)($t['tpv_efe'] ?? 0) > (float)($t['tpv_tot'] ?? 0) + 0.001) $avis = t("Amb el pes real, el total és menor que el que el client va deixar a compte: la botiga li haurà de tornar la diferència."); }
    return ['ok' => 1, 'alb' => $nalb, 'salt' => $salt, 'avis' => $avis];
}

if ($api) {
    try {
        enc_alb_taula(); enc_tard_taula();
        if ($_GET['f'] === 'preparar' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { csrf_check(); json_out(enc_preparar()); }
        if ($_GET['f'] !== 'dia') json_out(['error' => 'f?']);
        $f = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['data'] ?? '')) ? (string)$_GET['data'] : date('Y-m-d');
        $bots = botigues_enc();
        $es = [];   // clau tienda-any-doc => encàrrec
        // l'albarà ha d'existir encara (si l'han esborrat, l'encàrrec torna a pendent)
        foreach (q("SELECT e.tienda, e.`any` y, e.tpv_doc doc, e.tpv_hor h, e.tpv_nomc n, e.tpv_per per, (CASE WHEN e.tpv_dia = 'SI' THEN 1 ELSE 0 END) pl,
                           (CASE WHEN COALESCE(e.tpv_tic,'') <> '' THEN 1 ELSE 0 END) ser, CONCAT(a.alb_serie, '-', a.alb_num) alb, a.alb_fact fac,
                           e.tpv_des1, e.tpv_des2, e.tpv_des3, e.tpv_des4, e.tpv_des5, e.tpv_des6, e.tpv_des7, e.tpv_des8, e.tpv_des9, e.tpv_des10, e.tpv_des11, e.tpv_des12
                    FROM t71enc e LEFT JOIN enc_alb x ON x.tienda = e.tienda AND x.`any` = e.`any` AND x.tpv_doc = e.tpv_doc
                                  LEFT JOIN albcab a ON a.`any` = x.alb_any AND a.alb_clave = x.alb_clave
                    WHERE e.tpv_fec = ? AND e.tienda > 0 ORDER BY e.tienda, e.tpv_hor IS NULL, e.tpv_hor, e.tpv_nomc, e.tpv_doc", [$f]) as $r) {
            $t = (int)$r['tienda']; if (!isset($bots[$t])) continue;
            $txt = []; for ($i = 1; $i <= 12; $i++) if (trim((string)$r['tpv_des' . $i]) !== '') $txt[] = trim((string)$r['tpv_des' . $i]);
            $es["$t-{$r['y']}-{$r['doc']}"] = ['t' => $t, 'y' => (int)$r['y'], 'doc' => (int)$r['doc'], 'h' => trim((string)$r['h']), 'n' => trim((string)$r['n']),
                'per' => (int)$r['per'], 'pl' => (int)$r['pl'], 'ser' => (int)$r['ser'], 'alb' => (string)($r['alb'] ?? ''), 'fac' => trim((string)($r['fac'] ?? '')), 'txt' => $txt, 'ls' => []];
        }
        if ($es) {
            foreach (q('SELECT l.tienda, l.`any` y, l.tpv_doc doc, l.tpv_num num, l.tpv_art art, l.tpv_des d, COALESCE(l.tpv_can,0) c, COALESCE(a.art_pes,0) pes
                        FROM t71encl l JOIN t71enc e ON e.tienda = l.tienda AND e.`any` = l.`any` AND e.tpv_doc = l.tpv_doc
                        LEFT JOIN articles a ON a.art_cod = l.tpv_art
                        WHERE e.tpv_fec = ? ORDER BY l.tienda, l.`any`, l.tpv_doc, l.tpv_num', [$f]) as $l) {
                $k = "{$l['tienda']}-{$l['y']}-{$l['doc']}";
                if (isset($es[$k])) $es[$k]['ls'][] = ['num' => (int)$l['num'], 'art' => (int)$l['art'], 'd' => trim((string)$l['d']), 'c' => (float)$l['c'], 'pes' => (int)$l['pes'] ? 1 : 0, 'nota' => ''];
            }
            // notes: el tpvweb numera les línies 1, 2, 3... en desar (com encarrecs.php: la nota N és la línia N de la llista)
            try {
                foreach (q('SELECT n.tienda, n.`any` y, n.tpv_doc doc, n.tpv_num num, n.nota FROM ' . taula_notes() . ' n
                            JOIN t71enc e ON e.tienda = n.tienda AND e.`any` = n.`any` AND e.tpv_doc = n.tpv_doc WHERE e.tpv_fec = ?', [$f]) as $n) {
                    $k = "{$n['tienda']}-{$n['y']}-{$n['doc']}"; $i = (int)$n['num'] - 1;
                    if (isset($es[$k]['ls'][$i])) $es[$k]['ls'][$i]['nota'] = trim((string)$n['nota']);
                }
            } catch (Throwable $x) {}   // sense taula de notes: res
        }
        json_out(['ok' => 1, 'data' => $f, 'ara' => date('H:i'), 'b' => array_map(fn($k, $n) => ['t' => $k, 'n' => $n], array_keys($bots), array_values($bots)), 'e' => array_values($es)]);
    } catch (Throwable $e) { error_log('erpweb encarrecs_display: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()]); }
}

$tv = isset($_GET['tv']);
$TX = ['cap' => t('Cap encàrrec aquest dia.'), 'capb' => t('Cap encàrrec.'), 'Servit' => t('Servit'), 'Pendent' => t('Pendent'), 'Plantilla' => t('de plantilla'), 'Nou' => t('NOU'),
       'Pers' => t('pers.'), 'Article' => t('Article'), 'Total' => t('Total'), 'enc' => t('encàrrecs'), 'pend' => t('pendents'), 'act' => t('Actualitzat'), 'art' => t('art.'), 'Textos' => t('Notes i textos'), 'Tancar' => t('Tancar'),
       'Prep' => t('PREPARAT'), 'Preparat' => t('Preparat'), 'Alb' => t('Albarà'), 'Fac' => t('Factura'), 'Kg' => t('Pes real (kg)'), 'kgTit' => t('Articles de pes: posa els kg reals'),
       'Fer' => t("Fer l'albarà a la botiga"), 'Tornar' => t('Tornar'), 'fet' => t('Fet: albarà'), 'salt' => t("No han anat a l'albarà (sense article de l'Oficina):"),
       'segur' => t("Es farà l'albarà a la botiga amb aquest encàrrec."), 'kgMal' => t('Posa un pes vàlid a tots els articles de pes.'),
       'nocon' => t('Sense connexió amb el servidor.'),'dies' => [t('diumenge'), t('dilluns'), t('dimarts'), t('dimecres'), t('dijous'), t('divendres'), t('dissabte')]];
$cos = function () use ($TX, $tv) { ?>
<div class="edisp<?= $tv ? ' tv' : '' ?>" id="edisp" data-tx="<?= h(json_encode($TX, JSON_UNESCAPED_UNICODE)) ?>" data-csrf="<?= h(csrf()) ?>">
 <div class="ebar">
  <div class="edata"><button type="button" id="eant" title="<?= h(t('Dia anterior')) ?>">◀</button><input type="date" id="edia" value="<?= date('Y-m-d') ?>" aria-label="<?= h(t('Data')) ?>"><button type="button" id="eseg" title="<?= h(t('Dia següent')) ?>">▶</button><button type="button" id="eav"><?= h(t('Avui')) ?></button></div>
  <b class="etit" id="etit"></b>
  <div class="evis" role="group" aria-label="<?= h(t('Vista')) ?>"><button type="button" data-v="b" class="on"><?= h(t('Per botiga')) ?></button><button type="button" data-v="a"><?= h(t('Per article')) ?></button></div>
  <div class="efil" role="group" aria-label="<?= h(t('Mostrar')) ?>"><span><?= h(t('Mostrar')) ?>:</span>
   <label class="echk"><input type="checkbox" id="epl" checked> <i class="pl"></i><?= h(t('De plantilla')) ?></label>
   <label class="echk"><input type="checkbox" id="ema" checked> <i></i><?= h(t('Manuals')) ?></label>
   <label class="echk"><input type="checkbox" id="epr" checked> <i class="pr"></i><?= h(t('Preparats')) ?></label>
   <label class="echk"><input type="checkbox" id="eser" checked> <i class="se"></i><?= h(t('Servits')) ?></label></div>
  <div class="emida"><button type="button" id="emen" title="<?= h(t('Lletra més petita')) ?>">A−</button><button type="button" id="emes" title="<?= h(t('Lletra més gran')) ?>">A+</button></div>
  <?php if ($tv) { ?><button type="button" id="efull" class="egran" title="<?= h(t('Pantalla completa')) ?>">⛶</button><a class="egran" href="index.php?p=encarrecs_display.php" target="_top"><?= h(t('Sortir')) ?></a>
  <?php } else { ?><a class="egran" href="encarrecs_display.php?tv=1" target="_top" title="<?= h(t('Només aquesta pantalla, sense menús, a pantalla completa')) ?>">📺 <?= h(t('Mode TV')) ?></a><?php } ?>
  <span class="ehora" id="ehora"></span>
 </div>
 <div class="ebots" id="ebots" aria-label="<?= h(t('Botigues')) ?>"></div>
 <div class="ecos" id="ecos" aria-live="polite"></div>
 <p class="eerr" id="eerr" role="status"></p>
</div>
<?php };

$v = rawurlencode(ERP_VERSION);
if ($tv) {   // sola, a tota la finestra (sense el marc ni els menús)
    html_inici('Display Encàrrecs', 'edisp-tv');
    echo '<link rel="stylesheet" href="assets/encarrecs_display.css?v=' . $v . '">';
    $cos();
    echo '<script src="assets/encarrecs_display.js?v=' . $v . '"></script></body></html>';
    exit;
}
head('Display Encàrrecs');
echo '<link rel="stylesheet" href="assets/encarrecs_display.css?v=' . $v . '">';
finestra('Display Encàrrecs', 'tresoreria', [['refrescar', 'Refrescar', 'id:bref'], '|', ['sortir', 'Sortir', 'href:inici.php']]);
$cos();
echo '<script src="assets/encarrecs_display.js?v=' . $v . '"></script>';
finestra_fi(); foot();
