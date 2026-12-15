<?php
// Compra del mode obrador (com FACWIN): ?t=alb Albarans de Compra · ?t=com Comanda Compra. Pantalla tàctil com la caixa del tpvweb.
//   1a pantalla: últimes compres (capçalera i línies) → NOU o COPIAR.
//   Entrada: la "Pantalla Compra" del terminal (t15gp / t15cp): cada grup és un proveïdor i els botons, les seves matèries.
//   El teclat posa les caixes (si la matèria té envàs: Quantitat = caixes x envàs) o la quantitat. Preu i dte del proveïdor (artprov).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/obrador.php';   // proveïdors d'obrador (sèrie F) i magatzem de cada proveïdor
require __DIR__ . '/inc/botiga_pont.php';   // des de la caixa (TPV): magatzem i stock de la botiga
require_once __DIR__ . '/inc/lots.php';     // 2.628: lot i caducitat de cada matèria que entra
require_login();
prov_alm_columna();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && any_actual() > (int)date('Y')) $_SESSION['any'] = (int)date('Y');   // 2.790: el 31 de desembre, després d'un document de l'1 de gener, es torna a avui
$any = any_actual();
$t = ($_GET['t'] ?? '') === 'com' ? 'com' : 'alb';
[$tc, $tl, $titol] = $t === 'com' ? ['albmped', 'albmlp', 'Comanda Compra'] : ['albmc', 'albml', 'Albarans de Compra'];
$N = fn($v) => (float)str_replace(',', '.', (string)$v);
/** Preu de compra d'una matèria per a un proveïdor: artprov (art_pp, dte, envàs); si no n'hi ha, el preu de compra de l'article. */
function ob_materia(int $prov, int $art): ?array {
    $a = q1('SELECT a.art_cod, a.art_des, a.art_pcom, a.art_gru, a.art_alm, t.tpci FROM articles a LEFT JOIN tiva t ON t.g_cod = a.art_iva WHERE a.art_cod = ?', [$art]);
    if (!$a) return null;
    $p = q1('SELECT art_des, art_pp, art_dto, art_cenv, art_pob FROM artprov WHERE art_prov = ? AND art_cod = ? ORDER BY art_ob DESC, art_num LIMIT 1', [$prov, $art]);
    return ['art' => (int)$a['art_cod'], 'des' => (string)($p['art_des'] ?? '') ?: (string)$a['art_des'], 'pre' => (float)($p['art_pp'] ?? $a['art_pcom'] ?? 0), 'dto' => (float)($p['art_dto'] ?? 0),
            'env' => (float)($p['art_cenv'] ?? 0), 'fab' => $p['art_pob'] ?? null, 'iva' => (float)($a['tpci'] ?? 0), 'gru' => $a['art_gru'], 'alm' => (int)($a['art_alm'] ?? 0) ?: 1];
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if (($_GET['f'] ?? '') === 'linies') {       // línies d'un document anterior (per veure-les o copiar-les)
            $k = (string)($_POST['k'] ?? '');
            $c = q1("SELECT alb_cli FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [$any, $k]); if (!$c) throw new RuntimeException('Aquest document no existeix.');
            $ls = q("SELECT lin_art a, lin_des d, lin_uni uni, lin_env env, lin_can can FROM `$tl` WHERE `any` = ? AND lin_clave = ? AND lin_art IS NOT NULL ORDER BY lin_num", [$any, $k]);
            json_out(['ok' => 1, 'prov' => (int)$c['alb_cli'], 'ls' => $ls]);
        }
        $d = json_decode((string)($_POST['dades'] ?? ''), true); if (!is_array($d)) throw new RuntimeException('Dades incorrectes.');
        $prov = (int)($d['prov'] ?? 0); if (!q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$prov])) throw new RuntimeException('Aquest proveïdor no existeix.');
        $fec = (string)($d['fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException(t('Posa la data.'));
        $any = any_treball($fec);   // 2.790: l'any és el de la data
        $fecf = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($d['fecf'] ?? '')) ? $d['fecf'] : $fec;
        $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($d['serie'] ?? 'A'))) ?: 'A';
        // 25/11/2026 (l'usuari): les comandes i albarans de l'obrador o de la botiga en principi sempre són de la sèrie A (ja no es força la F)
        $almP = botiga_alm() ?: prov_alm($prov);                   // des de la caixa: el de la botiga; si no, el del proveïdor (si en té)
        $ls = []; $n = 0; $fab = null;
        foreach ((array)($d['ls'] ?? []) as $l) {
            $m = ob_materia($prov, (int)($l['a'] ?? 0)); if (!$m) continue;
            if ($almP) $m['alm'] = $almP;
            $can = $N($l['can'] ?? 0); $uni = $N($l['uni'] ?? 0); $fab ??= $m['fab'];
            $ls[] = $m + ['lot' => (string)($l['lot'] ?? ''), 'cad' => (string)($l['cad'] ?? ''), 'num' => ++$n, 'can' => $can, 'uni' => $uni ?: null, 'imp' => round($can * $m['pre'] * (1 - $m['dto'] / 100), 2)];
        }
        if (!$ls) throw new RuntimeException('No hi ha cap línia.');
        if ($t === 'alb') lot_taules();   // abans de la transacció
        db()->beginTransaction();
        $num = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM `$tc` WHERE `any` = ? AND alb_serie = ? FOR UPDATE", [$any, $serie])['n'] ?? 1); $k = $serie . $num;
        $per = []; foreach ($ls as $l) { $iv = (string)$l['iva']; $per[$iv] ??= 0.0; $per[$iv] += $l['imp']; } ksort($per, SORT_NUMERIC);
        if (count($per) > 3) throw new RuntimeException('Un document no pot tenir més de 3 tipus d\'IVA.');
        $tot = ['alb_pts' => 0.0]; $i = 0;
        foreach ($per as $iv => $b) { $i++; $q = round($b * (float)$iv / 100, 2); $tot["alb_bru$i"] = round($b, 2); $tot["alb_bim$i"] = round($b, 2); $tot["alb_iva$i"] = $q; $tot["alb_tiva$i"] = (float)$iv; $tot['alb_pts'] += round($b, 2) + $q; }
        $tot['alb_pts'] = round($tot['alb_pts'], 2);
        $cab = ['any' => $any, 'alb_clave' => $k, 'alb_num' => $num, 'alb_serie' => $serie, 'alb_cli' => $prov, 'alb_fec' => $fec, 'alb_fecf' => $fecf, 'alb_tip' => 'F', 'alb_cen' => (int)$fab ?: null,
                'alb_veh' => mb_substr(trim((string)($d['ref'] ?? '')), 0, 12) ?: null, 'alb_dto' => 0, 'alb_des' => 0] + $tot;
        ex("INSERT INTO `$tc` (`" . implode('`,`', array_keys($cab)) . '`) VALUES (' . implode(',', array_fill(0, count($cab), '?')) . ')', array_values($cab));
        foreach ($ls as $l) ex("INSERT INTO `$tl` (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_uni, lin_env, lin_can, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                               [$any, $k, $l['num'], $serie, $num, $l['art'], mb_substr($l['des'], 0, 35), $l['uni'], $l['env'] ?: null, $l['can'], $l['pre'], $l['iva'], $l['dto'], $l['imp'], $fec, $prov, $l['gru'], $l['alm']]);
        $ambLot = 0; if ($t === 'alb') { lot_desa_compra($any, $k, $ls); foreach ($ls as $l) if (lot_net($l['lot']) !== '' || lot_data($l['cad'])) $ambLot++; }
        if (botiga_sessio()) {                                     // des de la caixa: de quina botiga és la compra i, si és un albarà, al seu stock
            try { ex("UPDATE `$tl` SET lin_ten = ? WHERE `any` = ? AND lin_clave = ?", [botiga_sessio(), $any, $k]); } catch (Throwable $e) { error_log('erpweb obcompra lin_ten: ' . $e->getMessage()); }
            if ($t === 'alb') { $q = []; foreach ($ls as $l) $q[(int)$l['art']] = ($q[(int)$l['art']] ?? 0) + (float)$l['can']; botiga_stock($q); }
        }
        db()->commit();
        json_out(['ok' => 1, 'k' => $k, 'etq' => $ambLot ? 1 : 0, 'msg' => t($t === 'com' ? 'Comanda desada' : 'Albarà desat') . ': ' . $serie . '-' . $num]);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb obcompra: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
// ---- Pantalla del terminal: grups = proveïdors, botons = matèries ----
$tr = terminal_actual();
$grups = []; $botons = []; $pant = 0;
try {
    $pant = (($pT = (int)($tr['em_pant'] ?? 0)) && q1('SELECT 1 x FROM t15pant WHERE g_cod = ?', [$pT]) ? $pT : 0) ?:   /* 2.296: només si és una pantalla que existeix */ (int)(q1("SELECT g_cod FROM t15pant WHERE UPPER(g_des) LIKE 'COMPRA%' ORDER BY g_cod LIMIT 1")['g_cod'] ?? 0);
    if ($pant) {
        foreach (q('SELECT g_cod, g_des, g_pos FROM t15gp WHERE num = ? ORDER BY g_pos', [$pant]) as $g) {
            $bs = q('SELECT tpv_tip t, tpv_cai c, tpv_nump p, tpv_pos o, tpv_art a, tpv_pan s, tpv_des d, tpv_des1 d1, tpv_des2 d2 FROM t15cp WHERE num = ? AND tpv_tip = ? AND tpv_cai = ? ORDER BY tpv_nump, tpv_pos', [$pant, 'C', (int)$g['g_cod']]);
            // el proveïdor del grup: el que es diu com el grup; si no, el de la majoria de les seves matèries (artprov)
            $nom = trim((string)$g['g_des']);
            $p = $nom !== '' ? q1('SELECT g_cod, g_des FROM proveed WHERE UPPER(g_des) LIKE UPPER(?) ORDER BY g_ob DESC, g_cod LIMIT 1', [$nom . '%']) : null;
            $arts = array_values(array_filter(array_map(fn($b) => (int)$b['a'], $bs)));
            if (!$p && $arts) $p = q1('SELECT v.g_cod, v.g_des FROM artprov a JOIN proveed v ON v.g_cod = a.art_prov WHERE a.art_cod IN (' . implode(',', $arts) . ') GROUP BY v.g_cod, v.g_des ORDER BY COUNT(*) DESC LIMIT 1');
            $env = [];
            if ($p && $arts) foreach (q('SELECT art_cod, MAX(COALESCE(art_cenv, 0)) e FROM artprov WHERE art_prov = ? AND art_cod IN (' . implode(',', $arts) . ') GROUP BY art_cod', [(int)$p['g_cod']]) as $x) $env[(int)$x['art_cod']] = (float)$x['e'];
            foreach ($bs as &$b) $b['env'] = $env[(int)$b['a']] ?? 0; unset($b);
            $grups[] = ['g' => (int)$g['g_cod'], 'd' => $nom, 'prov' => $p ? (int)$p['g_cod'] : 0, 'provd' => $p ? (string)$p['g_des'] : ''];
            $botons[(int)$g['g_cod']] = $bs;
        }
    }
} catch (Throwable $e) { error_log('erpweb obcompra: ' . $e->getMessage()); }
$docs = []; try { $docs = q("SELECT c.alb_clave k, c.alb_serie s, c.alb_num n, c.alb_fec f, c.alb_cli p, v.g_des r, c.alb_pts t FROM `$tc` c LEFT JOIN proveed v ON v.g_cod = c.alb_cli WHERE c.`any` = ? ORDER BY c.alb_fec DESC, c.alb_num DESC LIMIT 300", [$any]); } catch (Throwable $e) { error_log('erpweb obcompra: ' . $e->getMessage()); }
$series = array_map('strval', array_keys(f_opciones('gserie', 'g_cod', 'g_cod'))) ?: ['A'];
$avui = date('Y-m-d');
head($titol);
?>
<div class="obpos obcompra <?= $t ?> inici" id="obcomp" data-t="<?= $t ?>" data-msg-desar="<?= h(t('Desar el document? És correcte?')) ?>" data-msg-treu="<?= h(t('Esborrar la línia «%s». És correcte?')) ?>"
  data-msg-surt="<?= h(t('Hi ha línies sense desar. Sortir igualment?')) ?>" data-msg-ref="<?= h(t('Referència (document del proveïdor):')) ?>" data-msg-prov="<?= h(t('Aquestes línies són d\'un altre proveïdor. Es comença un document nou: és correcte?')) ?>">
 <div class="obinici" id="obinici">
  <div class="obllista"><table><thead><tr><th><?= h(t('Núm.')) ?></th><th><?= h(t('Data')) ?></th><th><?= h(t('Proveïdor')) ?></th><th class="n"><?= h(t('Import')) ?></th></tr></thead><tbody id="obdocs">
  <?php foreach ($docs as $x) echo '<tr data-k="' . h((string)$x['k']) . '" data-s="' . h((string)$x['s']) . '"><td>' . h($x['s'] . '-' . $x['n']) . '</td><td>' . h(date('d/m/Y', strtotime((string)$x['f']))) . '</td><td>' . h((string)$x['r']) . '</td><td class="n">' . number_format((float)$x['t'], 2, ',', '.') . '</td></tr>';
  if (!$docs) echo '<tr><td colspan="4" class="mut">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr>'; ?>
  </tbody></table></div>
  <div class="obllista"><table><thead><tr><th><?= h(t('Art.')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Caixa')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th></tr></thead><tbody id="obdoclins"></tbody></table></div>
  <div class="obaccions3"><button type="button" id="obinisortir" class="vermell">🚪 <?= h(t('Sortir')) ?></button><button type="button" id="obcopia"><?= h(t('COPIAR')) ?></button><button type="button" id="obnou" class="verd"><?= h(t('NOU')) ?></button></div>
 </div>
 <section class="L">
  <div class="info" id="obinfo"><?= h(t($titol)) ?> · <span id="obprovnom"><?= h(t('Tria un proveïdor (grup)')) ?></span></div>
  <div class="tkt"><table><thead><tr><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Caixa')) ?></th><th class="n"><?= h(t('Env.')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th></tr></thead><tbody id="oblins"></tbody></table></div>
  <div class="band"><small id="obref"></small><span id="obqua"></span></div>
  <div class="rowtot">
   <label class="fx"><?= h(t('Data')) ?><input type="date" id="obfec" value="<?= $avui ?>"></label>
   <label class="fx"><?= h(t('Data Alb.')) ?><input type="date" id="obfecf" value="<?= $avui ?>"></label>
   <button class="fx total" type="button" id="obdesar">✔ <?= h(t('ACCEPTAR')) ?></button>
  </div>
  <div class="keys">
   <button class="k fx" type="button" data-k="amunt"><span class="ic">▲</span></button><button class="k" data-k="7">7</button><button class="k" data-k="8">8</button><button class="k" data-k="9">9</button><button class="k fx" type="button" data-k="ref"><span class="ic">📝</span><?= h(t('REFERÈNCIA')) ?></button>
   <button class="k fx" type="button" data-k="avall"><span class="ic">▼</span></button><button class="k" data-k="4">4</button><button class="k" data-k="5">5</button><button class="k" data-k="6">6</button><button class="k fx" type="button" data-k="ok"><span class="ic">✏️</span><?= h(t('Canviar')) ?></button>
   <label class="k fx"><?= h(t('Sèrie')) ?><select id="obserie"><?php $serDef = 'A';   // 25/11/2026 (l'usuari): en principi sempre la A (abans, entrant per un obrador, la F)
   if (!in_array($serDef, $series, true)) $series[] = $serDef;
   foreach ($series as $s) echo '<option' . ($serDef === $s ? ' selected' : '') . '>' . h($s) . '</option>'; ?></select></label><button class="k" data-k="1">1</button><button class="k" data-k="2">2</button><button class="k" data-k="3">3</button><button class="k fx" type="button" data-k="treu"><span class="ic">🗑️</span></button>
   <button class="k" data-k="C" style="color:#1d56a5">X</button><button class="k" data-k="0">0</button><button class="k" data-k=".">.</button><button class="k" data-k="-">−</button><button class="k fx" type="button" id="obsortir"><span class="ic">🚪</span><?= h(t('Sortir')) ?></button>
  </div>
 </section>
 <section class="R">
  <div class="hdr"><span><?= h(t('Terminal') . ' ' . (int)($_SESSION['term'] ?? 0) . ' ' . ($tr['em_des'] ?? '')) ?></span><b><?= h(t($titol)) ?></b><span><?= date('d/m/Y') ?></span></div>
  <div class="groups" id="obgrups"><?php foreach ($grups as $g) echo '<button type="button" class="bt" data-g="' . $g['g'] . '"><span class="t"><span>' . h($g['d']) . '</span></span></button>'; ?></div>
  <div class="grid5" id="obgraella"></div>
  <div class="bottom"><?php if ($t === 'alb'): ?><button class="fx" type="button" id="oblot" style="grid-column:span 2;color:#000"><span class="ic">🏷️</span><?= h(t('LOT I CADUCITAT')) ?></button><?php endif; ?><button class="fx" type="button" id="obmes"><span class="ic">▶</span><?= h(t('Més')) ?></button></div>
 </section>
 <p class="obavis" id="obavis" role="status"></p>
</div>
<form id="fob" method="post" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"></form>
<style>.obcompra small.olot{display:block;font:600 13px system-ui;color:#1b5e20}.obcompra small.olot.fa{color:#b3261e}.obcompra tr.sel small.olot{color:#fff}</style>
<script>window.OB_MP = <?= json_encode($t === 'alb' ? lot_materies() : []) ?>; window.OB_ANY = <?= $any ?>;</script>
<script src="assets/lot.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<script>window.OB_GRUPS = <?= json_encode($grups, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>; window.OB_BOTONS = <?= json_encode($botons, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="assets/obcompra.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<script>
// (l'usuari, 2.21) la llista només ensenya els documents de la SÈRIE triada (si és F, només els de F)
(function () { var s = document.getElementById('obserie'), tb = document.getElementById('obdocs'); if (!s || !tb) return;
  function filtra() { var n = 0; tb.querySelectorAll('tr[data-k]').forEach(function (tr) { var v = tr.dataset.s === s.value && n < 60; tr.hidden = !v; if (v) n++; });
    var b = tb.querySelector('tr.buitS'); if (!n && !b) { b = document.createElement('tr'); b.className = 'buitS'; b.innerHTML = '<td colspan="4" class="mut"></td>'; b.firstChild.textContent = (document.documentElement.lang === 'es' ? 'Ningún documento de la serie ' : 'Cap document de la sèrie ') + s.value; tb.appendChild(b); }
    else if (b) { if (n) b.remove(); else b.firstChild.textContent = (document.documentElement.lang === 'es' ? 'Ningún documento de la serie ' : 'Cap document de la sèrie ') + s.value; } }
  s.addEventListener('change', filtra); filtra(); })();
</script>
<?php foot();
