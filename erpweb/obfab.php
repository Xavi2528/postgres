<?php
// Fabricació del mode obrador (24/11/2026, demanat per l'usuari; com FACWIN PedVer tipo=2 / Pedido2): pantalla tàctil com la caixa del tpvweb.
//   1a pantalla: últimes fabricacions (productes i consum de matèries) → NOU / MODIFICAR / ESBORRAR.
//   Entrada: grups i botons de la pantalla de venda (com Albarà Venda); el teclat posa la quantitat fabricada.
//   «CARREGAR PRODUCCIÓ»: el que demanen els albarans del dia (com «Passar full de producció» de FACWIN).
// En DESAR (com FACWIN, però sense el doble compte que FACWIN feia en modificar):
//   - document de FABRICACIÓ a les compres (albmc/albml), sèrie «Serie Fabricació» del terminal (em_ser, F si no n'hi ha),
//     proveïdor = el fabricant del terminal (em_prov): els productes, en positiu (entren a l'estoc), al cost de l'article;
//   - document de CONSUM enllaçat (alb_veh de tots dos): les matèries de la fórmula de cada producte, en NEGATIU (surten de l'estoc).
//     Fórmula: articles.art_ctai = forcab.for_cod; consum = quantitat × art_pf (pes per unitat) × forlin.lin_can2 / 100; les línies 'G' (despeses) no consumeixen.
//   - taula fabricacio: quin document de consum va amb cada fabricació. Modificar reescriu els dos documents (no torna a sumar).
//   L'estoc de l'Oficina ja es calcula amb entrades (albml) − sortides (alblin): la fabricació hi entra sola. No fan factura ni comptabilitat.
//   Lots i traçabilitat: Fase 2.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$any = any_actual();
$N = fn($v) => (float)str_replace(',', '.', (string)$v);

function fab_taula(): void {
    if (!empty($_SESSION['fab_taula_ok'])) return;
    ex('CREATE TABLE IF NOT EXISTS fabricacio (`any` SMALLINT NOT NULL, fab_clave VARCHAR(12) NOT NULL, cons_clave VARCHAR(12) NULL, creat DATETIME NULL, treb INT NULL,
        avis TEXT NULL, PRIMARY KEY (`any`, fab_clave)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $_SESSION['fab_taula_ok'] = 1;
}
/** Sèrie i fabricant del terminal. */
function fab_terminal(): array {
    $tr = terminal_actual();
    $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($tr['em_ser'] ?? ''))) ?: 'F';
    return [$serie, (int)($tr['em_prov'] ?? 0)];
}
/** Producte: descripció, cost, magatzem, i si té fórmula i pes per unitat. */
function fab_article(int $a): ?array {
    $r = q1('SELECT art_cod, art_des, COALESCE(art_cos, 0) cos, art_gru, art_alm, TRIM(COALESCE(art_ctai, \'\')) ctai, COALESCE(art_pf, 0) pf FROM articles WHERE art_cod = ?', [$a]);
    if (!$r) return null;
    $for = $r['ctai'] !== '' && (float)$r['pf'] > 0 && q1('SELECT 1 x FROM forcab WHERE for_cod = ?', [round((float)str_replace(',', '.', $r['ctai']), 2)]);
    return ['a' => (int)$r['art_cod'], 'd' => (string)$r['art_des'], 'pre' => (float)$r['cos'], 'gru' => $r['art_gru'], 'alm' => (int)($r['art_alm'] ?? 0) ?: 1, 'for' => $for ? 1 : 0, 'ctai' => $r['ctai'], 'pf' => (float)$r['pf']];
}
/** Consum de matèries de les línies fabricades: [matèries sumades per article, avisos]. */
function fab_consum(array $ls): array {
    $mat = []; $avis = [];
    foreach ($ls as $l) {
        if (!$l['for']) { $avis[] = $l['d'] . ': ' . ($l['ctai'] === '' ? t('sense fórmula') : ($l['pf'] <= 0 ? t('sense pes per unitat') : t('la fórmula no existeix'))); continue; }
        $pes = $l['can'] * $l['pf'];                                  // kg (o unitats de la fórmula) totals d'aquest producte
        foreach (q("SELECT lin_art, lin_des, COALESCE(lin_can2, 0) pct FROM forlin WHERE lin_for = ? AND COALESCE(lin_car, '') <> 'G' AND lin_art IS NOT NULL ORDER BY lin_num", [round((float)str_replace(',', '.', $l['ctai']), 2)]) as $f) {
            $q = $pes * (float)$f['pct'] / 100; if (abs($q) < 0.0000001) continue;
            $art = (int)$f['lin_art'];
            $m = q1('SELECT art_cod, art_des, COALESCE(art_pcom, 0) pcom, art_gru, art_alm FROM articles WHERE art_cod = ?', [$art]);
            if (!$m) { $avis[] = $l['d'] . ': ' . t('la matèria no és als articles') . ' (' . trim((string)$f['lin_des']) . ')'; continue; }
            $mat[$art] ??= ['a' => $art, 'd' => (string)$m['art_des'], 'can' => 0.0, 'pre' => (float)$m['pcom'], 'gru' => $m['art_gru'], 'alm' => (int)($m['art_alm'] ?? 0) ?: 1];
            $mat[$art]['can'] += $q;
        }
    }
    foreach ($mat as &$m) $m['can'] = round($m['can'], 4); unset($m);
    return [array_values($mat), array_values(array_unique($avis))];
}
/** (Re)escriu un document de compra (capçalera + línies) amb IVA 0: és un document intern. Dins d'una transacció. */
function fab_doc(int $any, string $k, string $serie, int $num, int $prov, string $fec, array $ls, string $veh, float $signe): void {
    ex('DELETE FROM albml WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
    ex('DELETE FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $k]);
    $tot = 0.0; $n = 0; $files = [];
    foreach ($ls as $l) { $can = round($signe * $l['can'], 4); $imp = round($can * $l['pre'], 2); $tot += $imp; $files[] = [$l, $can, $imp]; }
    $tot = round($tot, 2);
    ex("INSERT INTO albmc (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_fecf, alb_tip, alb_veh, alb_dto, alb_des, alb_bru1, alb_bim1, alb_iva1, alb_tiva1, alb_pts)
        VALUES (?,?,?,?,?,?,?, 'F', ?, 0, 0, ?, ?, 0, 0, ?)", [$any, $k, $num, $serie, $prov, $fec, $fec, $veh, $tot, $tot, $tot]);
    foreach ($files as [$l, $can, $imp])
        ex('INSERT INTO albml (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm) VALUES (?,?,?,?,?,?,?,?,?,0,0,?,?,?,?,?)',
           [$any, $k, ++$n, $serie, $num, $l['a'], mb_substr((string)$l['d'], 0, 35), $can, $l['pre'], $imp, $fec, $prov, $l['gru'], $l['alm']]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        fab_taula();
        $f = (string)($_GET['f'] ?? '');
        if ($f === 'llista') {
            json_out(['ok' => 1, 'docs' => array_reverse(q('SELECT c.alb_clave k, c.alb_serie s, c.alb_num n, c.alb_fec f, c.alb_pts t, x.cons_clave kc, x.avis av,
                (SELECT COUNT(*) FROM albml l WHERE l.`any` = c.`any` AND l.lin_clave = c.alb_clave) nl
                FROM fabricacio x JOIN albmc c ON c.`any` = x.`any` AND c.alb_clave = x.fab_clave WHERE x.`any` = ? ORDER BY c.alb_fec DESC, c.alb_num DESC LIMIT 60', [$any]))]);
        }
        if ($f === 'linies') {
            $x = q1('SELECT fab_clave, cons_clave FROM fabricacio WHERE `any` = ? AND fab_clave = ?', [$any, (string)($_POST['k'] ?? '')]);
            if (!$x) throw new RuntimeException('Aquesta fabricació no existeix.');
            $c = q1('SELECT alb_fec FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $x['fab_clave']]);
            $ls = q('SELECT lin_art a, lin_des d, lin_can can FROM albml WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $x['fab_clave']]);
            $mt = $x['cons_clave'] ? q('SELECT lin_art a, lin_des d, -lin_can can FROM albml WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $x['cons_clave']]) : [];
            foreach ($ls as &$l) { $a = fab_article((int)$l['a']); $l['for'] = $a['for'] ?? 0; } unset($l);
            json_out(['ok' => 1, 'fec' => $c['alb_fec'] ?? null, 'ls' => $ls, 'mat' => $mt]);
        }
        if ($f === 'art') {
            $a = fab_article((int)($_POST['a'] ?? 0)); if (!$a) throw new RuntimeException('Aquest article no existeix.');
            json_out(['ok' => 1, 'a' => $a['a'], 'd' => $a['d'], 'for' => $a['for']]);
        }
        if ($f === 'dia') {          // «Passar full de producció»: el que demanen els albarans del dia (per article de producció, com FACWIN)
            $fec = (string)($_POST['fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Data no vàlida.');
            $r = q("SELECT a.art_cod a, a.art_des d, SUM(COALESCE(l.lin_can, 0) - COALESCE(l.lin_dev, 0)) can
                    FROM alblin l JOIN albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave
                    JOIN articles a ON a.art_cod = COALESCE(NULLIF(l.lin_artp, 0), l.lin_art)
                    WHERE c.`any` = ? AND c.alb_fec = ? AND COALESCE(l.lin_car, '') <> 'S' AND (a.art_cdia = 1 OR TRIM(COALESCE(a.art_ctai, '')) <> '')
                    GROUP BY a.art_cod, a.art_des HAVING can > 0 ORDER BY a.art_des", [(int)substr($fec, 0, 4), $fec]);
            foreach ($r as &$l) { $a = fab_article((int)$l['a']); $l['for'] = $a['for'] ?? 0; $l['can'] = round((float)$l['can'], 3); } unset($l);
            json_out(['ok' => 1, 'ls' => $r]);
        }
        if ($f === 'esborrar') {
            $k = (string)($_POST['k'] ?? '');
            db()->beginTransaction();
            $x = q1('SELECT cons_clave FROM fabricacio WHERE `any` = ? AND fab_clave = ? FOR UPDATE', [$any, $k]); if (!$x) throw new RuntimeException('Aquesta fabricació no existeix.');
            foreach (array_filter([$k, $x['cons_clave']]) as $kk) { ex('DELETE FROM albml WHERE `any` = ? AND lin_clave = ?', [$any, $kk]); ex('DELETE FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $kk]); }
            ex('DELETE FROM fabricacio WHERE `any` = ? AND fab_clave = ?', [$any, $k]);
            db()->commit(); registre('fab_esborrar', "Fabricació $k");
            json_out(['ok' => 1, 'msg' => t('Fabricació esborrada')]);
        }
        // DESAR (nova o modificada)
        $d = json_decode((string)($_POST['dades'] ?? ''), true); if (!is_array($d)) throw new RuntimeException('Dades incorrectes.');
        $fec = (string)($d['fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec) || (int)substr($fec, 0, 4) !== $any) throw new RuntimeException("La data ha de ser de l'exercici $any.");
        [$serie, $prov] = fab_terminal();
        if ($prov < 1 || !q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$prov])) throw new RuntimeException("Aquest terminal no té fabricant: posa'l a Empresa > Terminal (Prov.), com a FACWIN.");
        $ls = []; $per = [];
        foreach ((array)($d['ls'] ?? []) as $l) {
            $a = fab_article((int)($l['a'] ?? 0)); $can = round($N($l['can'] ?? 0), 4); if (!$a || $can <= 0) continue;
            if (isset($per[$a['a']])) { $ls[$per[$a['a']]]['can'] += $can; continue; }   // el mateix producte dues vegades: una sola línia
            $per[$a['a']] = count($ls); $ls[] = $a + ['can' => $can];
        }
        if (!$ls) throw new RuntimeException('No hi ha cap línia.');
        [$mat, $avis] = fab_consum($ls);
        db()->beginTransaction();
        $k = (string)($d['k'] ?? '');
        if ($k !== '') {                                             // modificar: es reescriuen els dos documents (sense tornar a sumar)
            $x = q1('SELECT cons_clave FROM fabricacio WHERE `any` = ? AND fab_clave = ? FOR UPDATE', [$any, $k]); if (!$x) throw new RuntimeException('Aquesta fabricació no existeix.');
            $c = q1('SELECT alb_serie, alb_num FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $k]); if (!$c) throw new RuntimeException('Aquesta fabricació no existeix.');
            $serie = (string)$c['alb_serie']; $num = (int)$c['alb_num']; $kc = (string)$x['cons_clave'];
            $cc = $kc !== '' ? q1('SELECT alb_num FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $kc]) : null;
            $numc = $cc ? (int)$cc['alb_num'] : 0;
        } else {
            $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1);
            $k = $serie . $num; $kc = ''; $numc = 0;
        }
        if ($mat && !$numc) {                                       // document de consum: el número següent de la mateixa sèrie
            $numc = $kc === '' && ($d['k'] ?? '') === '' ? $num + 1        // nova: just després de la fabricació (encara no desada)
                  : (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1);
            $kc = $serie . $numc;
        }
        fab_doc($any, $k, $serie, $num, $prov, $fec, $ls, $kc, 1);
        if ($mat) fab_doc($any, $kc, $serie, $numc, $prov, $fec, $mat, $k, -1);
        elseif ($kc !== '') { ex('DELETE FROM albml WHERE `any` = ? AND lin_clave = ?', [$any, $kc]); ex('DELETE FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $kc]); $kc = ''; }
        ex('REPLACE INTO fabricacio (`any`, fab_clave, cons_clave, creat, treb, avis) VALUES (?, ?, ?, NOW(), ?, ?)', [$any, $k, $kc ?: null, !empty($_SESSION['treb']) ? (int)$_SESSION['treb'] : null, $avis ? implode("\n", $avis) : null]);
        db()->commit();
        registre('fab_desar', "Fabricació $k" . ($kc ? " (consum $kc)" : '') . ': ' . count($ls) . ' productes, ' . count($mat) . ' matèries');
        json_out(['ok' => 1, 'k' => $k, 'kc' => $kc, 'mat' => count($mat), 'avis' => $avis,
                  'msg' => t('Fabricació desada') . ': ' . $serie . '-' . $num . ($kc ? ' · ' . t('consum') . ' ' . $serie . '-' . $numc . ' (' . count($mat) . ' ' . t('matèries') . ')' : '')]);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb obfab: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
// ---- Botons: la pantalla de venda de l'obrador (com Albarà Venda) ----
$tr = terminal_actual(); $pant = 0;
$color = function (?string $c): string {
    $c = trim((string)$c); if ($c === '') return '';
    $noms = ['clred' => '#e00000', 'clblue' => '#0030c0', 'clmaroon' => '#800000', 'clgreen' => '#007a00', 'clnavy' => '#000080', 'clpurple' => '#800080', 'clolive' => '#707000', 'clteal' => '#007070', 'clblack' => '#000', 'clfuchsia' => '#c000c0', 'clgray' => '#606060', 'clwhite' => '#fff', 'cllime' => '#00a000', 'claqua' => '#008b8b', 'clyellow' => '#a08000'];
    if (isset($noms[strtolower($c)])) return $noms[strtolower($c)];
    if (preg_match('/^\$?([0-9A-Fa-f]{2})?([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})$/', $c, $m)) return '#' . $m[4] . $m[3] . $m[2];
    return '';
};
$img = fn(?string $b): string => ($b = trim((string)$b)) === '' ? '' : mb_strtolower(preg_replace('/\.bmp$/i', '', basename(str_replace('\\', '/', $b))));
$grups = []; $botons = [];
try {
    if ($tr && (int)$tr['em_pan']) $pant = (int)(q1('SELECT em_pant FROM t49ten WHERE em_cod = ?', [(int)$tr['em_pan']])['em_pant'] ?? 0);
    if (!$pant) $pant = (int)(q1("SELECT g_cod FROM t15pant WHERE UPPER(g_des) LIKE 'VENTAS%' OR g_tip = 1 ORDER BY (UPPER(g_des) LIKE 'VENTAS%') DESC, g_cod LIMIT 1")['g_cod'] ?? 1);
    foreach (q('SELECT g_cod, g_des, g_bmp FROM t15gp WHERE num = ? ORDER BY g_pos', [$pant]) as $g) $grups[] = ['g' => (int)$g['g_cod'], 'd' => (string)$g['g_des'], 'i' => $img($g['g_bmp'])];
    foreach (q('SELECT tpv_tip t, tpv_cai c, tpv_nump p, tpv_pos o, tpv_art a, tpv_pan s, tpv_des d, tpv_des1 d1, tpv_des2 d2, tpv_bmp b, tpv_col col, tpv_bold bo FROM t15cp WHERE num = ? ORDER BY tpv_cai, tpv_nump, tpv_pos', [$pant]) as $b)
        $botons[] = ['t' => $b['t'], 'c' => (int)$b['c'], 'p' => (int)$b['p'], 'o' => (int)$b['o'], 'a' => (int)$b['a'], 's' => (string)$b['s'], 'd' => (string)$b['d'], 'd1' => (string)$b['d1'], 'd2' => (string)$b['d2'], 'i' => $img($b['b']), 'col' => $color($b['col']), 'bo' => (int)$b['bo']];
} catch (Throwable $e) { error_log('erpweb obfab: ' . $e->getMessage()); }
[$serieT, $provT] = fab_terminal();
$avui = date('Y') == $any ? date('Y-m-d') : "$any-12-31";
head('Fabricació');
?>
<div class="obpos obfabr inici" id="obf" data-msg-desar="<?= h(t('Desar la fabricació? És correcte?')) ?>" data-msg-treu="<?= h(t('Esborrar la línia «%s». És correcte?')) ?>"
  data-msg-esb="<?= h(t('Esborrar la fabricació %s i el seu consum? És correcte?')) ?>" data-msg-perd="<?= h(t('Sortir sense desar? Es perdran els canvis.')) ?>"
  data-msg-dia="<?= h(t('Afegir el que demanen els albarans del dia %s?')) ?>" data-msg-dia0="<?= h(t('Aquest dia no hi ha res per fabricar als albarans.')) ?>"
  data-msg-sensefor="<?= h(t('sense fórmula: no consumirà matèries')) ?>" data-msg-avis="<?= h(t('Atenció:')) ?>" data-nou="<?= h(t('Nova')) ?>">
 <!-- 1) Últimes fabricacions -->
 <div class="obinici">
  <div class="obllista grans"><table><thead><tr><th><?= h(t('DATA')) ?></th><th><?= h(t('FABRICACIÓ')) ?></th><th><?= h(t('CONSUM')) ?></th><th class="n"><?= h(t('PRODUCTES')) ?></th><th class="n"><?= h(t('COST')) ?></th></tr></thead><tbody id="fDocs"></tbody></table></div>
  <div class="obfdet">
   <div class="obllista"><table><thead><tr><th><?= h(t('Producte')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th></tr></thead><tbody id="fDocLins"></tbody></table></div>
   <div class="obllista"><table><thead><tr><th><?= h(t('Matèria consumida')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th></tr></thead><tbody id="fDocMat"></tbody></table></div>
  </div>
  <div class="obbar">
   <button type="button" class="fx" id="fEsb"><span class="ic">🗑️</span><?= h(t('ESBORRAR')) ?></button>
   <button type="button" class="fx" id="fAmunt"><span class="ic">⬆️</span></button><button type="button" class="fx" id="fAvall"><span class="ic">⬇️</span></button>
   <button type="button" class="fx" id="fModi"><span class="ic">📖</span><?= h(t('MODIFICAR')) ?></button>
   <button type="button" class="fx verd" id="fNou"><span class="ic">➕</span><?= h(t('NOU')) ?></button>
   <button type="button" class="fx" id="fSortir"><span class="ic">🚪</span><?= h(t('Sortir')) ?></button>
  </div>
 </div>
 <!-- 2) Entrada -->
 <section class="L">
  <div class="obcapv"><label><?= h(t('Data')) ?> <input type="date" id="fFec" value="<?= $avui ?>"></label><span class="info"><?= h(t('Sèrie')) ?> <b><?= h($serieT) ?></b><?= $provT ? '' : ' · <b style="color:#b3261e">' . h(t('Terminal sense fabricant (Prov.)')) . '</b>' ?></span></div>
  <div class="tkt"><table><thead><tr><th><?= h(t('PRODUCTE')) ?></th><th class="n"><?= h(t('QUANT.')) ?></th></tr></thead><tbody id="fLins"></tbody></table></div>
  <div class="band"><small id="fTot"></small><span id="fBuf">0</span></div>
  <div class="keys k4">
   <button class="k fx" type="button" data-k="amunt"><span class="ic">⬆️</span></button><button class="k" data-k="7">7</button><button class="k" data-k="8">8</button><button class="k" data-k="9">9</button><button class="k fx" type="button" data-k="treu"><span class="ic">🗑️</span></button>
   <button class="k" data-k=".">.</button><button class="k" data-k="4">4</button><button class="k" data-k="5">5</button><button class="k" data-k="6">6</button><button class="k" data-k="0">0</button>
   <button class="k fx" type="button" data-k="avall"><span class="ic">⬇️</span></button><button class="k" data-k="1">1</button><button class="k" data-k="2">2</button><button class="k" data-k="3">3</button><button class="k" data-k="X">X</button>
  </div>
 </section>
 <section class="R">
  <div class="hdr"><b><?= h(t('Fabricació')) ?></b><span id="fDocNom"></span></div>
  <div class="groups" id="fGrups"><?php foreach ($grups as $g) echo '<button type="button" class="bt" data-g="' . $g['g'] . '">' . ($g['i'] ? '<img src="../tpvweb/assets/bmp/' . h(rawurlencode($g['i'])) . '.png" alt="" onerror="this.remove()">' : '') . '<span class="t"><span>' . h($g['d']) . '</span></span></button>'; ?></div>
  <div class="grid5" id="fGraella"></div>
  <div class="bottom b5">
   <button class="fx" type="button" id="fDia"><span class="ic">📋</span><?= h(t('CARREGAR PRODUCCIÓ')) ?></button>
   <button class="fx off" type="button" disabled><?= h(t('LOT')) ?></button>
   <button class="fx" type="button" id="fMes"><span class="ic">▶</span><?= h(t('Més')) ?></button>
   <button class="fx total" type="button" id="fDesar">✔ <?= h(t('DESAR')) ?></button>
   <button class="fx" type="button" id="fSortirE"><span class="ic">🚪</span><?= h(t('SORTIR')) ?></button>
  </div>
 </section>
 <p class="obavis" id="obavis" role="status"></p>
</div>
<style>
.obfabr .obinici{flex:1;min-height:0;display:flex;flex-direction:column;gap:4px}
.obfabr .obfdet{display:grid;grid-template-columns:1fr 1fr;gap:6px;flex:1;min-height:120px}
.obfabr .tkt tr.sensefor td:first-child::after{content:" ⚠";color:#b3261e}
.obfabr .obcapv{display:flex;gap:12px;align-items:center;flex-wrap:wrap;font-size:14px;padding:0 4px}
.obfabr .obcapv input{font-size:15px}
.obfabr tr.noconsum td{color:#b3261e}
</style>
<form id="fob" method="post" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"></form>
<script>window.OB_BOTONS = <?= json_encode($botons, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="assets/obfab.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php foot();
