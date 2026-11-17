<?php
// Compra del mode obrador (com FACWIN, PedVer + Pedido2): ?t=alb Albarans de Compra · ?t=com Comanda Compra.
// Es tria el proveïdor (els marcats d'obrador, g_ob) i el fabricant; surten les seves matèries (artprov amb art_ob) com a botons
// (28 per pàgina). El teclat posa les caixes (si l'article té envàs, Quantitat = caixes x envàs) o la quantitat.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$any = any_actual();
$t = ($_GET['t'] ?? '') === 'com' ? 'com' : 'alb';
[$tc, $tl, $titol] = $t === 'com' ? ['albmped', 'albmlp', 'Comanda Compra'] : ['albmc', 'albml', 'Albarans de Compra'];
$N = fn($v) => (float)str_replace(',', '.', (string)$v);
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $f = $_GET['f'] ?? '';
        if ($f === 'materies') {      // fabricants i matèries d'un proveïdor
            $p = (int)($_POST['prov'] ?? 0);
            $fabs = q('SELECT DISTINCT a.art_pob c, COALESCE(v.g_des, a.art_pob) r FROM artprov a LEFT JOIN proveed v ON v.g_cod = a.art_pob WHERE a.art_prov = ? AND a.art_ob = 1 ORDER BY 2', [$p]);
            $fab = isset($_POST['fab']) ? (string)$_POST['fab'] : (count($fabs) === 1 ? (string)$fabs[0]['c'] : null);
            $mat = $fab === null ? [] : q('SELECT art_cod a, art_num n, art_des d, art_cenv env FROM artprov WHERE art_prov = ? AND art_ob = 1 AND COALESCE(art_pob, \'\') = ? ORDER BY art_des', [$p, $fab]);
            json_out(['ok' => 1, 'fabs' => $fabs, 'fab' => $fab, 'mat' => $mat]);
        }
        if ($f === 'linies') {       // línies d'un document anterior (per veure-les o copiar-les)
            $k = (string)($_POST['k'] ?? '');
            $c = q1("SELECT alb_cli, alb_cen FROM `` WHERE `any` = ? AND alb_clave = ?", [$any, $k]); if (!$c) throw new RuntimeException('Aquest document no existeix.');
            $ls = q("SELECT l.lin_art a, l.lin_des d, l.lin_uni uni, l.lin_env env, l.lin_can can, (SELECT MIN(p.art_num) FROM artprov p WHERE p.art_prov = ? AND p.art_cod = l.lin_art) n
                     FROM `` l WHERE l.`any` = ? AND l.lin_clave = ? ORDER BY l.lin_num", [(int)$c['alb_cli'], $any, $k]);
            json_out(['ok' => 1, 'prov' => (int)$c['alb_cli'], 'fab' => (string)($c['alb_cen'] ?? ''), 'ls' => $ls]);
        }
        // Desar el document
        $d = json_decode((string)($_POST['dades'] ?? ''), true); if (!is_array($d)) throw new RuntimeException('Dades incorrectes.');
        $prov = (int)($d['prov'] ?? 0); $v = q1('SELECT g_cod, cli_serie FROM proveed WHERE g_cod = ?', [$prov]); if (!$v) throw new RuntimeException('Aquest proveïdor no existeix.');
        $fec = (string)($d['fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec) || (int)substr($fec, 0, 4) !== $any) throw new RuntimeException("La data ha de ser de l'exercici $any.");
        $fecf = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($d['fecf'] ?? '')) ? $d['fecf'] : $fec;
        $serie = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($d['serie'] ?? 'A'))) ?: 'A';
        $ls = []; $n = 0;
        foreach ((array)($d['ls'] ?? []) as $l) {
            $ap = q1('SELECT p.*, a.art_gru, a.art_alm, t.tpci, t.tpcr FROM artprov p JOIN articles a ON a.art_cod = p.art_cod LEFT JOIN tiva t ON t.g_cod = a.art_iva WHERE p.art_prov = ? AND p.art_cod = ? AND p.art_num = ?', [$prov, (int)$l['a'], (int)$l['n']]);
            if (!$ap) continue;
            $can = $N($l['can'] ?? 0); $uni = $N($l['uni'] ?? 0); $pre = (float)($ap['art_pp'] ?? 0); $dto = (float)($ap['art_dto'] ?? 0);
            $ls[] = ['num' => ++$n, 'art' => (int)$ap['art_cod'], 'des' => mb_substr((string)$ap['art_des'], 0, 35), 'uni' => $uni ?: null, 'env' => (float)($ap['art_cenv'] ?? 0) ?: null, 'can' => $can, 'pre' => $pre, 'dto' => $dto,
                     'imp' => round($can * $pre * (1 - $dto / 100), 2), 'iva' => (float)($ap['tpci'] ?? 0), 'req' => (float)($ap['tpcr'] ?? 0), 'alm' => (int)($ap['art_alm'] ?? 0) ?: 1, 'gru' => $ap['art_gru']];
        }
        if (!$ls) throw new RuntimeException('No hi ha cap línia.');
        db()->beginTransaction();
        $num = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM `$tc` WHERE `any` = ? AND alb_serie = ? FOR UPDATE", [$any, $serie])['n'] ?? 1); $k = $serie . $num;
        // totals per tipus d'IVA (com compra.php)
        $per = []; foreach ($ls as $l) { $iv = (string)$l['iva']; $per[$iv] ??= 0.0; $per[$iv] += $l['imp']; } ksort($per, SORT_NUMERIC);
        if (count($per) > 3) throw new RuntimeException('Un document no pot tenir més de 3 tipus d\'IVA.');
        $tot = ['alb_pts' => 0.0]; $i = 0;
        foreach ($per as $iv => $b) { $i++; $q = round($b * (float)$iv / 100, 2); $tot["alb_bru$i"] = round($b, 2); $tot["alb_bim$i"] = round($b, 2); $tot["alb_iva$i"] = $q; $tot["alb_tiva$i"] = (float)$iv; $tot['alb_pts'] += round($b, 2) + $q; }
        $tot['alb_pts'] = round($tot['alb_pts'], 2);
        $cab = ['any' => $any, 'alb_clave' => $k, 'alb_num' => $num, 'alb_serie' => $serie, 'alb_cli' => $prov, 'alb_fec' => $fec, 'alb_fecf' => $fecf, 'alb_tip' => 'F', 'alb_cen' => (int)($d['fab'] ?? 0) ?: null,
                'alb_veh' => mb_substr(trim((string)($d['ref'] ?? '')), 0, 12) ?: null, 'alb_dto' => 0, 'alb_des' => 0] + $tot;
        ex("INSERT INTO `$tc` (`" . implode('`,`', array_keys($cab)) . '`) VALUES (' . implode(',', array_fill(0, count($cab), '?')) . ')', array_values($cab));
        foreach ($ls as $l) ex("INSERT INTO `$tl` (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_uni, lin_env, lin_can, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                               [$any, $k, $l['num'], $serie, $num, $l['art'], $l['des'], $l['uni'], $l['env'], $l['can'], $l['pre'], $l['iva'], $l['dto'], $l['imp'], $fec, $prov, $l['gru'], $l['alm']]);
        db()->commit();
        json_out(['ok' => 1, 'msg' => t($t === 'com' ? 'Comanda desada' : 'Albarà desat') . ': ' . $serie . '-' . $num]);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb obcompra: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
$tr = terminal_actual();
$provs = []; try { $provs = q('SELECT g_cod, g_des FROM proveed WHERE g_ob = 1 AND g_baj IS NULL ORDER BY g_des'); } catch (Throwable $e) { error_log('erpweb obcompra: ' . $e->getMessage()); }
$docs = []; try { $docs = q("SELECT c.alb_clave k, c.alb_serie s, c.alb_num n, c.alb_fec f, c.alb_cli p, v.g_des r, c.alb_pts t FROM `` c JOIN proveed v ON v.g_cod = c.alb_cli AND v.g_ob = 1 WHERE c.`any` = ? ORDER BY c.alb_fec DESC, c.alb_num DESC LIMIT 60", [$any]); } catch (Throwable $e) { error_log('erpweb obcompra: ' . $e->getMessage()); }
$series = array_map('strval', array_keys(f_opciones('gserie', 'g_cod', 'g_cod'))) ?: ['A'];
$avui = date('Y') == $any ? date('Y-m-d') : "$any-12-31";
head($titol);
?>
<div class="obalb obcompra <?= $t ?>" id="obcomp" data-t="<?= $t ?>" data-serie="<?= h((string)($tr['em_ser1'] ?? 'A')) ?>" data-msg-desar="<?= h(t('Desar el document? És correcte?')) ?>" data-msg-treu="<?= h(t('Esborrar la línia «%s». És correcte?')) ?>" data-msg-surt="<?= h(t('Hi ha línies sense desar. Sortir igualment?')) ?>" data-msg-ref="<?= h(t('Referència (document del proveïdor):')) ?>">
 <div class="obinici" id="obinici">
  <div class="obllista"><table><thead><tr><th><?= h(t('Núm.')) ?></th><th><?= h(t('Data')) ?></th><th><?= h(t('Proveïdor')) ?></th><th class="n"><?= h(t('Import')) ?></th></tr></thead><tbody id="obdocs">
  <?php foreach ($docs as $x) echo '<tr data-k="' . h((string)$x['k']) . '"><td>' . h($x['s'] . '-' . $x['n']) . '</td><td>' . h(date('d/m/Y', strtotime((string)$x['f']))) . '</td><td>' . h((string)$x['r']) . '</td><td class="n">' . number_format((float)$x['t'], 2, ',', '.') . '</td></tr>';
  if (!$docs) echo '<tr><td colspan="4" class="mut">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr>'; ?>
  </tbody></table></div>
  <div class="obllista"><table><thead><tr><th><?= h(t('Art.')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Caixa')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th></tr></thead><tbody id="obdoclins"></tbody></table></div>
  <div class="obaccions3"><button type="button" id="obinisortir" class="vermell">✖ <?= h(t('Sortir')) ?></button><button type="button" id="obcopia"><?= h(t('COPIAR')) ?></button><button type="button" id="obnou" class="verd"><?= h(t('NOU')) ?></button></div>
 </div>
 <div class="obcap">
  <button type="button" class="obcli" id="obprov"><span id="obprovnom"><?= h(t('Tria el proveïdor')) ?></span></button>
  <span id="obfabnom" class="obfab"></span>
  <label><?= h(t('Data')) ?> <input type="date" id="obfec" value="<?= $avui ?>"></label>
  <label><?= h(t('Data Alb.')) ?> <input type="date" id="obfecf" value="<?= $avui ?>"></label>
  <label><?= h(t('Sèrie')) ?> <select id="obserie"><?php foreach ($series as $s) echo '<option' . (($tr['em_ser1'] ?? 'A') === $s ? ' selected' : '') . '>' . h($s) . '</option>'; ?></select></label>
  <span class="sp"></span><b class="obtitol"><?= h(t($titol)) ?></b>
 </div>
 <div class="obcos2">
  <div class="oblin">
   <div class="oblinies"><table><thead><tr><th><?= h(t('Art. Compra')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Caixa')) ?></th><th class="n"><?= h(t('Env.')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th></tr></thead><tbody id="oblins"></tbody></table></div>
   <div class="obqua"><span id="obref"></span><b id="obqua"></b></div>
   <div class="obteclat2">
    <button type="button" data-k="amunt" class="fl">▲</button><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="-">—</button><button type="button" data-k="ref" class="pet"><?= h(t('REFERÈNCIA')) ?></button>
    <button type="button" data-k=".">.</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="0">0</button><button type="button" data-k="treu" class="vermell" title="<?= h(t('Esborrar línia')) ?>">🗑</button>
    <button type="button" data-k="avall" class="fl">▼</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="C">C</button><button type="button" data-k="ok" class="pet"><?= h(t('Canviar')) ?></button>
   </div>
  </div>
  <div class="obmat">
   <div class="obgr2" id="obgraella"></div>
   <div class="obaccions3"><button type="button" id="obsortir" class="vermell">✖ <?= h(t('Sortir')) ?></button><button type="button" id="obant">◀</button><button type="button" id="obmes">▶</button><button type="button" id="obdesar" class="verd">✔ <?= h(t('ACCEPTAR')) ?></button></div>
  </div>
 </div>
 <p class="obavis" id="obavis" role="status"></p>
</div>
<dialog id="dcli" class="dcli"><div class="ftitol"><b id="dclitit"><?= h(t('Tria el proveïdor')) ?></b></div><div class="dcos"><input type="search" id="clicerca" placeholder="<?= h(t('Nom del proveïdor...')) ?>" autocomplete="off"><div id="clillista" class="clillista"></div></div></dialog>
<form id="fob" method="post" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"></form>
<script>window.OB_PROVS = <?= json_encode(array_map(fn($p) => ['c' => (int)$p['g_cod'], 'r' => (string)$p['g_des']], $provs), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="assets/obcompra.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php foot();
