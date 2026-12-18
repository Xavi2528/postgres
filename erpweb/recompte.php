<?php
// 2.825 (18/12/2026, l'usuari): Magatzem › REGULARITZAR STOCK BOTIGUES, la part de l'Oficina: les FITXES de productes de cada botiga (Fitxa 1 Begudes,
// Fitxa 2 Pastisseria...) i els RECOMPTES fets amb el mòbil (recompte_fer.php). Lògica: inc/recompte.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/recompte.php';
require __DIR__ . '/inc/qr.php';
require_login();
$err = ''; $msg = isset($_GET['ok']) ? 'Desat.' : (isset($_GET['esb']) ? 'Fitxa esborrada.' : (isset($_GET['cop']) ? 'Fitxa copiada.' : ''));
$esPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; $BOT = []; $f = []; $arts = [];
try { rec_taules(); $BOT = rec_botigues(); } catch (Throwable $e) { $err = motivo_bd($e); }
$v = ($_GET['v'] ?? '') === 'rec' ? 'rec' : 'fit'; $id = (int)($_GET['id'] ?? 0); $nou = isset($_GET['nou']); $rid = (int)($_GET['r'] ?? 0);
$tie = (int)($_GET['tie'] ?? 0); if (!isset($BOT[$tie])) $tie = (int)(array_key_first($BOT) ?? 0);
if (isset($_GET['f']) && $_GET['f'] === 'arts') {   // articles per afegir a la fitxa
    try { json_out(['ls' => rec_cerca((int)($_GET['gru'] ?? 0), (string)($_GET['q'] ?? ''))]); }
    catch (Throwable $e) { json_out(['error' => motivo_bd($e)]); }
}
if ($esPost && !$err) {
    csrf_check();
    try {
        $id = (int)($_POST['id'] ?? 0); $acc = (string)($_POST['accio'] ?? '');
        $f0 = $id ? q1('SELECT * FROM rec_fitxa WHERE id = ? AND baixa IS NULL', [$id]) : null; if ($id && !$f0) throw new RuntimeException('Aquesta fitxa no existeix.');
        if (isset($_POST['esborrar']) && $f0) {
            if (q1("SELECT 1 x FROM recompte WHERE fit = ? AND estat = 'O'", [$id])) throw new RuntimeException('Hi ha un recompte a mitges d\'aquesta fitxa: acabeu-lo abans.');
            ex('UPDATE rec_fitxa SET baixa = ? WHERE id = ?', [date('Y-m-d'), $id]); registre('recompte_fitxa', "esborrar $id " . $f0['nom']); header('Location: recompte.php?esb=1&tie=' . (int)$f0['tie']); exit;
        }
        if ($acc === 'stock' && $f0) {   // posa Control Stock als articles de la fitxa que es venen a la botiga
            $n = ex('UPDATE articles SET art_st = 1 WHERE COALESCE(art_st, 0) = 0 AND art_tie = 1 AND art_cod IN (SELECT art FROM rec_fart WHERE fit = ?)', [$id]); registre('article', "control stock: $n articles de la fitxa " . $f0['nom']);
            header('Location: recompte.php?ok=1&id=' . $id); exit;
        }
        $num = max(1, min(999, (int)($_POST['num'] ?? 1)));
        if ($acc === 'copiar' && $f0) {
            $t2 = (int)($_POST['tie2'] ?? 0); if (!isset($BOT[$t2])) throw new RuntimeException('Tria la botiga.');
            db()->beginTransaction(); $n2 = rec_num_nou($t2);
            ex('INSERT INTO rec_fitxa (tie, num, nom, pct) VALUES (?,?,?,?)', [$t2, $n2, $f0['nom'], $f0['pct']]); $nid = (int)db()->lastInsertId();
            ex('INSERT INTO rec_fart (fit, art, ord) SELECT ' . $nid . ', art, ord FROM rec_fart WHERE fit = ?', [$id]); db()->commit();
            registre('recompte_fitxa', "copiar $id a la botiga $t2"); header('Location: recompte.php?cop=1&id=' . $nid); exit;
        }
        $nom = mb_substr(trim((string)($_POST['nom'] ?? '')), 0, 40); $t1 = (int)($_POST['tie'] ?? 0); $pct = (float)str_replace(',', '.', (string)($_POST['pct'] ?? '5'));
        $as = rec_codis((string)($_POST['arts'] ?? '')); $f = ['num' => $num, 'nom' => $nom, 'tie' => $t1, 'pct' => $pct];
        if (!isset($BOT[$t1])) throw new RuntimeException('Tria la botiga.');
        $id = rec_desa($id, $t1, $num, $nom, $pct, $as);
        registre('recompte_fitxa', "desar $id botiga $t1 $nom: " . count($as) . ' articles'); header('Location: recompte.php?ok=1&id=' . $id); exit;
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack(); error_log('erpweb recompte: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage()); $v = 'fit'; $nou = !$id;
        if (!empty($as)) { $nm = []; try { foreach (q('SELECT art_cod, art_des, art_st, art_tie FROM articles WHERE art_cod IN (' . implode(',', $as) . ')') as $r) $nm[(int)$r['art_cod']] = $r; } catch (Throwable $x) {} foreach ($as as $a) if (isset($nm[$a])) $arts[] = $nm[$a]; }
    }
}
if (!$err || $esPost) try {
    if ($id && !$f) { $f = q1('SELECT * FROM rec_fitxa WHERE id = ? AND baixa IS NULL', [$id]) ?? []; if (!$f) { $id = 0; $err = $err ?: t('Aquesta fitxa no existeix.'); } }
    if ($id && !$arts) $arts = rec_articles($id);
    if ($f) $tie = isset($BOT[(int)$f['tie']]) ? (int)$f['tie'] : $tie;
    if ($nou && !$f) $f = ['num' => rec_num_nou($tie), 'nom' => '', 'tie' => $tie, 'pct' => REC_PCT];
} catch (Throwable $e) { $err = motivo_bd($e); }
$fitxa = ($id || $nou) && $f; $detall = $v === 'rec' && $rid;
$nq = fn($x): string => $x === null ? '' : rtrim(rtrim(number_format((float)$x, 3, ',', ''), '0'), ','); $e2 = fn($x): string => number_format((float)$x, 2, ',', '.'); $hm = fn($x): string => $x ? date('d/m/Y H:i', strtotime((string)$x)) : '';
head('Regularitzar stock botigues');
finestra('Regularitzar stock botigues', 'albara', array_values(array_filter([
    ['nou', 'Nova fitxa', 'href:recompte.php?nou=1&tie=' . $tie],
    $fitxa ? ['desar', 'Desar (Ctrl+S)', 'submit:desar'] : null,
    $fitxa && $id ? ['esborrar', 'Esborrar', 'id:besb'] : null,
    ['inf', 'INF', 'id:rcinfb'],
    ['sortir', 'Sortir', 'href:' . ($fitxa ? 'recompte.php?tie=' . $tie : ($detall ? 'recompte.php?v=rec&tie=' . $tie : 'inici.php'))],
])), ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : '')); ?>
<div id="rcinf" class="rcinf" hidden><?php foreach ([
    'Fes les fitxes de cada botiga: Fitxa 1 Begudes, Fitxa 2 Pastisseria... Posa els articles en l\'ordre en què es troben a la botiga.',
    'La caixera obre amb el mòbil el codi QR de la botiga (o l\'adreça), entra amb el seu codi i la seva clau, tria la fitxa i va baixant, posant el que veu. També es pot fer a la Caixa: Funcions › Regularitzar magatzem.',
    'La icona de cada article és verda quan s\'ha de comptar i vermella quan ja està comptat. Per corregir un error: MODIFICAR i la contrasenya.',
    'Si hi ha més diferència que el % de la fitxa, el mòbil diu «Torna a comptar». Si encara n\'hi ha, en acabar cal la contrasenya d\'un treballador amb l\'Oficina o amb «Regularitzar magatzem» en verd a la Caixa (o la llave maestra).',
    'Un article que no ha tingut mai stock, o que el té en negatiu, no es pot comparar: el primer recompte val.',
    'Es pot comptar amb la botiga oberta: el que es ven mentre es compta queda ben descomptat. Els articles que es deixen en blanc no canvien.',
    'Els articles amb «Codi Equiv. Stock» es compten junts, amb el nom de l\'article que porta l\'stock.',
    'En acabar, els articles comptats queden amb el Control Stock activat.',
    'Canvia l\'stock de la Caixa de la botiga, no l\'inventari per magatzems de l\'Oficina.',
    'En acabar es fa un albarà de l\'Oficina al client de la botiga, sèrie G, amb les diferències: en positiu si n\'hi havia més i en negatiu si en faltaven. No porta preus i no surt als llistats de producció ni de repartiment.',
] as $x) echo '<p>' . h(t($x)) . '</p>'; ?></div>
<script>document.getElementById('rcinfb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('rcinf'); p.hidden = !p.hidden; };</script>
<?php if (!$fitxa): ?>
<form method="get" class="fila rcfil"><?php foreach (['fit' => 'Fitxes', 'rec' => 'Recomptes fets'] as $k => $x) echo '<a class="btn' . ($k === $v ? '' : ' sec') . '" href="recompte.php?v=' . $k . '&amp;tie=' . $tie . '">' . h(t($x)) . '</a>'; ?><input type="hidden" name="v" value="<?= $v ?>">
 <label class="c"><span><?= h(t('Botiga')) ?></span><select name="tie" onchange="this.form.submit()"><?php foreach ($BOT as $k => $x) echo '<option value="' . $k . '"' . ($k === $tie ? ' selected' : '') . '>' . h($k . ' ' . $x) . '</option>'; ?></select></label><?php if (pot_entrar('articles.php')) echo '<a class="btn sec" href="art_seq.php?camp=art_st">' . h(t('Quins articles controlen stock')) . '</a>'; ?></form>
<?php endif;
try {
if (!$BOT): echo '<p class="mut">' . h(t('No hi ha cap botiga.')) . '</p>';
elseif ($fitxa): ?>
<form method="post" id="fitxa" class="fitxa" action="recompte.php?<?= $id ? 'id=' . $id : 'nou=1&amp;tie=' . $tie ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="arts" id="arts" value="" data-url="recompte.php" data-d='<?= h(json_encode(array_map(fn($a) => ['a' => (int)$a['art_cod'], 'd' => trim((string)$a['art_des'])], $arts), JSON_UNESCAPED_UNICODE)) ?>' data-t="<?= h(t('Pujar') . '|' . t('Baixar') . '|' . t('Treure')) ?>">
<div class="fila rcfil"><label class="c"><span><?= h(t('Fitxa')) ?></span><input name="num" inputmode="numeric" style="width:5ch" value="<?= (int)$f['num'] ?>"></label>
 <label class="c"><span><?= h(t('Nom')) ?></span><input name="nom" maxlength="40" required style="width:26ch" value="<?= h((string)$f['nom']) ?>" placeholder="<?= h(t('Begudes, Pastisseria...')) ?>"<?= $nou ? ' autofocus' : '' ?>></label>
 <label class="c"><span><?= h(t('Botiga')) ?></span><select name="tie"><?php foreach ($BOT as $k => $x) echo '<option value="' . $k . '"' . ($k === (int)$f['tie'] ? ' selected' : '') . '>' . h($k . ' ' . $x) . '</option>'; ?></select></label>
 <label class="c"><span><?= h(t('Torna a comptar si la diferència passa del')) ?></span><input name="pct" inputmode="decimal" style="width:6ch;text-align:right" value="<?= h($nq($f['pct'])) ?>"> %</label></div>
<?php $eq = rec_equiv(array_column($arts, 'art_cod')); $sense = count(array_filter($arts, fn($a) => (int)($a['art_tie'] ?? 0) === 1 && empty($a['art_st']) && empty($eq[(int)$a['art_cod']][2]))); ?>
<div class="rc2">
 <div><h3><?= h(t('Articles de la fitxa')) ?> (<span id="nart"></span>)</h3><div class="rej rcal"><table><tbody id="dins"></tbody></table></div></div>
 <div><h3><?= h(t('Afegir articles')) ?></h3><div class="fila rcfil"><select id="cgru" aria-label="<?= h(t('Grup Article')) ?>"><option value="0"><?= h(t('Grup Article')) ?>…</option><option value="-1">✔ <?= h(t('Tots els que tenen Control Stock')) ?></option><?php foreach (f_opciones('gart') as $k => $x) echo '<option value="' . h((string)$k) . '">' . h($k . ' ' . $x) . '</option>'; ?></select>
  <input type="search" id="cq" placeholder="<?= h(t('Nom o codi')) ?>" aria-label="<?= h(t('Nom o codi')) ?>" style="width:18ch"><button type="button" id="ctots" disabled>＋ <?= h(t('Afegir-los tots')) ?></button></div><div class="rej rcal"><table><tbody id="fora"></tbody></table></div></div>
</div></form>
<?php if ($id): ?>
<?php if ($sense): ?><form method="post" class="rcav"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accio" value="stock">⚠ <?= h(sprintf(t('%d articles de la fitxa no tenen Control Stock: en vendre\'ls, l\'stock no baixa.'), $sense)) ?> <button><?= h(t('Activar-lo')) ?></button></form><?php endif; ?>
<?php if (count($BOT) > 1): ?><form method="post" class="fila rcfil"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="accio" value="copiar"><label class="c"><span><?= h(t('Copiar aquesta fitxa a la botiga')) ?></span><select name="tie2"><?php foreach ($BOT as $k => $x) if ($k !== (int)$f['tie']) echo '<option value="' . $k . '">' . h($k . ' ' . $x) . '</option>'; ?></select></label><button><?= h(t('Copiar')) ?></button></form><?php endif; ?>
<form method="post" id="fesb"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="esborrar" value="1"></form><?php endif; ?>
<script src="assets/recompte.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); };
  var be = $('besb'); if (be) be.addEventListener('click', function () { window.erpPregunta(<?= json_encode(t('Esborrar aquesta fitxa? Els recomptes fets es conserven.')) ?>).then(function (s) { if (s) $('fesb').submit(); }); });
})();
</script>
<?php elseif ($detall):
    $r = q1('SELECT * FROM recompte WHERE id = ?', [$rid]); if (!$r) echo '<p class="mut">' . h(t('Aquest recompte no existeix.')) . '</p>'; else {
    echo '<p><b>' . h($r['tie'] . ' ' . ($BOT[(int)$r['tie']] ?? '') . ' · ' . $r['nom']) . '</b> · ' . h($hm($r['fi'] ?: $r['ini']) . ' · ' . t('Comptat per') . ' ' . $r['treb_nom'] . ($r['val_nom'] ? ' · ' . t('Validat per') . ' ' . $r['val_nom'] : '') . ($r['estat'] === 'O' ? ' · ' . t('A mitges') : ''));
    if ($r['estat'] === 'T' && trim((string)($r['alb'] ?? '')) !== '') { $ka = (string)$r['alb']; $na = substr($ka, 0, 1) . '-' . substr($ka, 1); echo ' · ' . h(t('Albarà')) . ' ' . (pot_entrar('albara.php') ? '<a href="albara.php?k=' . h(rawurlencode($ka)) . '"><b>' . h($na) . '</b></a>' : '<b>' . h($na) . '</b>'); }
    echo '</p>';
    echo '<div class="rej" style="max-height:none"><table><thead><tr>'; foreach (['Codi', 'Article', 'Stock', '1r recompte', 'Comptat', 'Diferència', '%', 'Import'] as $i => $x) echo '<th' . ($i === 0 || $i > 1 ? ' class="n"' : '') . '>' . h(t($x)) . '</th>'; echo '</tr></thead><tbody>'; $tot = 0.0;
    foreach (q('SELECT l.*, COALESCE(NULLIF(a.art_cos, 0), a.art_pcom, 0) cos FROM recompte_lin l LEFT JOIN articles a ON a.art_cod = l.art WHERE l.rec = ? ORDER BY l.ord', [$rid]) as $l) {
        $e = rec_estat($l, (float)$r['pct']); $prim = $l['calc'] === null || (float)$l['calc'] < 0; $d = $e === '' || $e === 'R' || $prim ? null : (float)$l['can'] - (float)$l['calc']; $imp = (float)$d * (float)$l['cos']; $tot += $imp;
        echo '<tr class="' . (['K' => 'rcv', 'V' => 'rcr', 'R' => 'rct'][$e] ?? '') . '"><td class="n">' . (int)$l['art'] . '</td><td>' . h((string)$l['des']) . '</td><td class="n">' . h($l['calc'] === null ? ($e === '' ? '' : t('sense stock anterior')) : $nq($l['calc'])) . '</td><td class="n">' . h($nq($l['can1'])) . '</td><td class="n"><b>' . h($e === '' ? t('sense comptar') : ($e === 'R' ? t('per tornar a comptar') : $nq($l['can']))) . '</b></td><td class="n">' . h($d === null ? '' : ($d > 0 ? '+' : '') . $nq($d)) . '</td><td class="n">' . h($d === null || !(float)$l['calc'] ? '' : $nq(round($d / abs((float)$l['calc']) * 100, 1))) . '</td><td class="n">' . ($d === null ? '' : $e2($imp)) . '</td></tr>'; }
    echo '<tr><td></td><td colspan="6"><b>' . h(t('Total de les diferències a preu de cost')) . '</b></td><td class="n"><b>' . $e2($tot) . '</b></td></tr></tbody></table></div>'; }
elseif ($v === 'rec'):
    $rs = q("SELECT r.*, (SELECT COUNT(*) FROM recompte_lin l WHERE l.rec = r.id AND l.can IS NOT NULL) n, (SELECT COUNT(*) FROM recompte_lin l WHERE l.rec = r.id AND l.cops > 1) g,
                    (SELECT SUM((l.can - l.calc) * COALESCE(NULLIF(a.art_cos, 0), a.art_pcom, 0)) FROM recompte_lin l LEFT JOIN articles a ON a.art_cod = l.art WHERE l.rec = r.id AND l.can IS NOT NULL AND l.calc >= 0) imp
             FROM recompte r WHERE r.tie = ? ORDER BY r.estat, r.id DESC LIMIT 300", [$tie]);
    echo '<div class="rej" style="max-height:none"><table><thead><tr>'; foreach (['Dia', 'Fitxa', 'Comptat per', 'Validat per', 'Articles', 'Comptats més d\'un cop', 'Diferència €'] as $i => $x) echo '<th' . ($i > 3 ? ' class="n"' : '') . '>' . h(t($x)) . '</th>'; echo '</tr></thead><tbody>';
    foreach ($rs as $r) echo '<tr data-url="recompte.php?v=rec&amp;tie=' . $tie . '&amp;r=' . (int)$r['id'] . '" class="' . ($r['estat'] === 'O' ? 'rct' : ((int)$r['g'] ? 'rcr' : 'rcv')) . '"><td>' . h($r['estat'] === 'O' ? t('A mitges') . ' · ' . $hm($r['ini']) : $hm($r['fi'])) . '</td><td>' . h((string)$r['nom']) . '</td><td>' . h((string)$r['treb_nom']) . '</td><td>' . h((string)$r['val_nom']) . '</td><td class="n">' . (int)$r['n'] . '</td><td class="n">' . ((int)$r['g'] ?: '') . '</td><td class="n">' . $e2($r['imp']) . '</td></tr>';
    if (!$rs) echo '<tr><td colspan="7" class="mut">' . h(t('Encara no hi ha cap recompte.')) . '</td></tr>'; echo '</tbody></table></div>';
else:
    if (!rec_control($tie)) echo '<p class="rcav">⚠ ' . h(t('Aquesta botiga no té el Control Stock activat (fitxa Empresa): l\'stock no baixa en vendre, i el recompte sempre sortirà amb diferències.')) . '</p>';
    if (!rec_client($tie)) echo '<p class="rcav">⚠ ' . h(t('Aquesta botiga no té client a l\'Oficina (fitxa de la botiga, Equiv. Client): en acabar el recompte no es podrà fer l\'albarà.')) . '</p>';
    $fs = rec_fitxes($tie); $url = act_rec($tie); ?>
<div class="rc2 rc2b"><div class="rcq"><?php foreach ($fs as $x) echo '<a class="rcr1' . ($x['ob'] ? ' mig' : '') . '" href="recompte.php?id=' . (int)$x['id'] . '"><i>' . (int)$x['num'] . '</i><b>' . h((string)$x['nom']) . '</b><small>' . (int)$x['n'] . ' ' . h(t('articles')) . '<br>' . h($x['ob'] ? t('A mitges') . ': ' . (int)$x['ob']['fets'] . ' / ' . (int)$x['ob']['n'] : ($x['darrer'] ? t('Últim recompte') . ' ' . date('d/m/Y', strtotime((string)$x['darrer'])) : t('Encara no s\'ha comptat'))) . '</small></a>'; ?>
 <a class="rcr1 nou" href="recompte.php?nou=1&amp;tie=<?= $tie ?>"><i>＋</i><b><?= h(t('Nova fitxa')) ?></b></a></div>
 <div class="rcqr"><b>📱 <?= h(t('Comptar amb el mòbil')) ?></b><?= qr_svg($url, 190) ?><a href="<?= h($url) ?>" target="_blank" rel="noopener"><?= h((string)preg_replace('#^https?://#', '', $url)) ?></a></div></div>
<?php endif;
} catch (Throwable $e) { error_log('erpweb recompte: ' . $e->getMessage()); echo '<p class="err" role="alert">' . h(motivo_bd($e)) . '</p>'; }
/** Adreça curta per al mòbil (.htaccess: /stock → erpweb/recompte_fer.php), amb la botiga posada. */
function act_rec(int $tie): string { $h = (string)preg_replace('/[^a-z0-9.:-]/', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? ''))); return 'https://' . $h . '/stock?t=' . $tie . empw_w('&'); } ?>
<style>
.rcinf{border:2px solid #9cc2e5;background:#f3f9ff;border-radius:8px;padding:6px 14px;margin:4px 0 8px;max-width:900px}.rcinf p{margin:6px 0}
.rcfil{gap:8px 12px;margin:4px 0 8px;align-items:center;flex-wrap:wrap}.rcfil a.btn,.rcfil button,.rcav button{color:#000;background:#fff;border:1px solid #8a5a1f}.rcfil a.btn:not(.sec){background:#c8e9cb;border-color:#2e7d32;font-weight:700}tr[data-url]{cursor:pointer}
tr.rcr td{background:#ffe0e2}tr.rct td{background:#fff0d9}tr.rcv td{background:#def3df}.rcav{border:2px solid #e07b00;background:#fff0d9;border-radius:8px;padding:8px 12px;margin:8px 0;max-width:900px}
.rc2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:16px;align-items:start}.rc2b{grid-template-columns:minmax(0,1fr) 230px}.rc2 h3{margin:4px 0}.rcal{max-height:56vh;overflow:auto}.rcal table{width:100%}.rcal tr.ja td{background:#eaf6ea}#fora tr:not(.ja){cursor:pointer}
.rcb{white-space:nowrap;text-align:right;width:1%}.rcb button{color:#000;background:#fff;border:1px solid #8a5a1f;border-radius:5px;min-width:30px;padding:3px 7px;margin-left:3px;cursor:pointer}
.rcq{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px}.rcr1{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:130px;border:2px solid #8a5a1f;border-radius:12px;background:#fff6e6;color:#000;text-decoration:none;text-align:center;padding:10px}.rcr1 i{font-style:normal;font-size:34px;font-weight:700;line-height:1.1}.rcr1 b{font-size:18px}.rcr1.mig{background:#ffd8a8;border-color:#e07b00}.rcr1.nou{border-style:dashed;background:#fff}
.rcqr{border:2px solid #8a5a1f;border-radius:12px;background:#fff;padding:10px;display:flex;flex-direction:column;align-items:center;gap:6px;text-align:center}.rcqr a{color:#000;overflow-wrap:anywhere;font-size:14px}
@media (max-width:800px){.rc2,.rc2b{grid-template-columns:1fr}}
</style>
<?php finestra_fi(); foot();
