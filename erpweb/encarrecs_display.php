<?php
// Botigues TPV > Display Encàrrecs (23/11/2026, demanat per l'usuari): NOMÉS PER VEURE els encàrrecs del dia de TOTES les botigues alhora,
// per tenir-ho en una pantalla gran a l'Oficina i a l'Obrador (botó «Encarrecs Botigues»; funciona igual). No canvia res: per anul·lar, encarrecs.php.
//   - Tres colors i tres caselles per veure'ls o no (24/11/2026): DE PLANTILLA (tpv_dia = 'SI', els que genera la plantilla; lila),
//     MANUALS (fets a la caixa; blau) i SERVITS (verd, mana sobre els altres dos).
//   - Fons clar, també en Mode TV (l'usuari no el vol fosc).
//   - Vista «Per botiga»: una columna per botiga amb cada encàrrec (hora, client, articles, notes de línia i textos). Els servits, en gris.
//   - Vista «Per article»: quantitat de cada article per botiga i total (el que ha de fer l'obrador).
//   - Es refresca sol cada minut (així la sessió no caduca); els encàrrecs que arriben de nou surten marcats «NOU».
//   - Mode TV (?tv=1): la pantalla sola, sense menús, a pantalla completa i amb lletra més gran (A− / A+).
// Dades: t71enc / t71encl (tpvweb, columna tienda) i les notes de línia de tpw_encnotes (base <base>_tpv), com encarrecs.php.
// Sense telèfons ni imports: és una pantalla que pot veure tothom de l'obrador.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/encarrecs.php';
$api = isset($_GET['f']);
require_login($api);

if ($api) {
    try {
        if ($_GET['f'] !== 'dia') json_out(['error' => 'f?']);
        $f = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['data'] ?? '')) ? (string)$_GET['data'] : date('Y-m-d');
        $bots = botigues_enc();
        $es = [];   // clau tienda-any-doc => encàrrec
        foreach (q("SELECT tienda, `any` y, tpv_doc doc, tpv_hor h, tpv_nomc n, tpv_per per, (CASE WHEN tpv_dia = 'SI' THEN 1 ELSE 0 END) pl,
                           (CASE WHEN COALESCE(tpv_tic,'') <> '' THEN 1 ELSE 0 END) ser,
                           tpv_des1, tpv_des2, tpv_des3, tpv_des4, tpv_des5, tpv_des6, tpv_des7, tpv_des8, tpv_des9, tpv_des10, tpv_des11, tpv_des12
                    FROM t71enc WHERE tpv_fec = ? AND tienda > 0 ORDER BY tienda, tpv_hor IS NULL, tpv_hor, tpv_nomc, tpv_doc", [$f]) as $r) {
            $t = (int)$r['tienda']; if (!isset($bots[$t])) continue;
            $txt = []; for ($i = 1; $i <= 12; $i++) if (trim((string)$r['tpv_des' . $i]) !== '') $txt[] = trim((string)$r['tpv_des' . $i]);
            $es["$t-{$r['y']}-{$r['doc']}"] = ['t' => $t, 'y' => (int)$r['y'], 'doc' => (int)$r['doc'], 'h' => trim((string)$r['h']), 'n' => trim((string)$r['n']),
                'per' => (int)$r['per'], 'pl' => (int)$r['pl'], 'ser' => (int)$r['ser'], 'txt' => $txt, 'ls' => []];
        }
        if ($es) {
            foreach (q('SELECT l.tienda, l.`any` y, l.tpv_doc doc, l.tpv_art art, l.tpv_des d, COALESCE(l.tpv_can,0) c
                        FROM t71encl l JOIN t71enc e ON e.tienda = l.tienda AND e.`any` = l.`any` AND e.tpv_doc = l.tpv_doc
                        WHERE e.tpv_fec = ? ORDER BY l.tienda, l.`any`, l.tpv_doc, l.tpv_num', [$f]) as $l) {
                $k = "{$l['tienda']}-{$l['y']}-{$l['doc']}";
                if (isset($es[$k])) $es[$k]['ls'][] = ['art' => (int)$l['art'], 'd' => trim((string)$l['d']), 'c' => (float)$l['c'], 'nota' => ''];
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
       'nocon' => t('Sense connexió amb el servidor.'), 'dies' => [t('diumenge'), t('dilluns'), t('dimarts'), t('dimecres'), t('dijous'), t('divendres'), t('dissabte')]];
$cos = function () use ($TX, $tv) { ?>
<div class="edisp<?= $tv ? ' tv' : '' ?>" id="edisp" data-tx="<?= h(json_encode($TX, JSON_UNESCAPED_UNICODE)) ?>">
 <div class="ebar">
  <div class="edata"><button type="button" id="eant" title="<?= h(t('Dia anterior')) ?>">◀</button><input type="date" id="edia" value="<?= date('Y-m-d') ?>" aria-label="<?= h(t('Data')) ?>"><button type="button" id="eseg" title="<?= h(t('Dia següent')) ?>">▶</button><button type="button" id="eav"><?= h(t('Avui')) ?></button></div>
  <b class="etit" id="etit"></b>
  <div class="evis" role="group" aria-label="<?= h(t('Vista')) ?>"><button type="button" data-v="b" class="on"><?= h(t('Per botiga')) ?></button><button type="button" data-v="a"><?= h(t('Per article')) ?></button></div>
  <div class="efil" role="group" aria-label="<?= h(t('Mostrar')) ?>"><span><?= h(t('Mostrar')) ?>:</span>
   <label class="echk"><input type="checkbox" id="epl" checked> <i class="pl"></i><?= h(t('De plantilla')) ?></label>
   <label class="echk"><input type="checkbox" id="ema" checked> <i></i><?= h(t('Manuals')) ?></label>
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
