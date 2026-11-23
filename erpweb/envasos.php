<?php
// General > Grups Generals > ENVASOS (24/11/2026, l'usuari): fitxa de tipus d'envàs per controlar el magatzem i les vendes.
//   Ex.: Safata 3×20 (60 peces), Safata 8×24 (192), Sac 10 kg, Caixa 100 peces, Caixa de 4 safates 8×24 (= 768 peces: un envàs DINS d'un altre).
//   - CLASSIFICACIÓ (l'usuari): de FABRICACIÓ (les safates que van al congelador en fabricar) o de MAGATZEM (per vendre: soltes o en caixes), o tots dos.
//     A Fabricació (PECES) només surten els de fabricació i els de tots dos.
//   - Tipus: safata, caixa, sac o altres; es compta en PECES (files × peces per fila) o en KG.
//   - «Conté»: l'envàs pot contenir N envasos d'un altre tipus (la caixa conté safates); la quantitat total es calcula sola.
//   - Alguns envasos SEMPRE hi són (no porten estoc); d'altres ES COMPREN i tenen ESTOC: s'enllacen amb un ARTICLE (es compra a Compres
//     com qualsevol matèria i, en envasar, es descomptarà). Propers passos: pestanya Envasos de l'article i ACABAR de Fabricació per envasos.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/envas.php';
require_login();
const ENV_TIPUS = ['S' => 'Safata', 'C' => 'Caixa', 'B' => 'Sac', 'A' => 'Altres'];
const ENV_UNI = ['P' => 'Peces', 'K' => 'Kg'];
$N = fn($v) => (float)str_replace(',', '.', trim((string)$v));
$cod = (int)($_GET['c'] ?? 0); $err = '';
// en desar, la fitxa queda en blanc per crear-ne un altre (l'usuari, 24/11/2026)
$msg = isset($_GET['ok']) ? ((int)$_GET['ok'] > 1 || isset($_GET['k']) ? t('Envàs desat') . ' (' . (int)($_GET['k'] ?? 0) . '). ' . t('Ja pots crear-ne un altre.') : t('Desat.')) : '';
try { env_taules(); } catch (Throwable $e) { $err = motivo_bd($e); }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$err) {
    csrf_check();
    try {
        $c = (int)($_POST['codi'] ?? 0);
        if (isset($_POST['esborrar'])) {
            if (q1('SELECT 1 x FROM envas WHERE conte_env = ? LIMIT 1', [$c])) throw new RuntimeException(t("No es pot esborrar: un altre envàs el conté. Treu-l'hi primer."));
            if ($n = (int)(q1('SELECT COUNT(*) n FROM art_envas WHERE envas = ?', [$c])['n'] ?? 0)) throw new RuntimeException(t("No es pot esborrar: el fan servir articles") . " ($n). " . t('Dona-li de baixa.'));
            ex('DELETE FROM envas WHERE codi = ?', [$c]); registre('envas_esborrar', (string)$c);
            header('Location: envasos.php?ok=1'); exit;
        }
        $nou = !q1('SELECT 1 x FROM envas WHERE codi = ?', [$c]);
        if ($c < 1) $c = (int)(q1('SELECT COALESCE(MAX(codi), 0) + 1 m FROM envas')['m'] ?? 1);
        $nom = trim((string)($_POST['nom'] ?? '')); if ($nom === '') throw new RuntimeException(t("Posa el nom de l'envàs."));
        $tip = isset(ENV_TIPUS[$_POST['tipus'] ?? '']) ? $_POST['tipus'] : 'S'; $uni = isset(ENV_UNI[$_POST['unitat'] ?? '']) ? $_POST['unitat'] : 'P';
        $conte = (int)($_POST['conte_env'] ?? 0) ?: null; $conN = $conte ? ($N($_POST['conte_n'] ?? 0) ?: 1) : null;
        if ($conte && $conte === $c) throw new RuntimeException(t('Un envàs no es pot contenir a si mateix.'));
        if ($conte) { $x = $conte; for ($i = 0; $i < 6 && $x; $i++) { $r = q1('SELECT conte_env FROM envas WHERE codi = ?', [$x]); $x = (int)($r['conte_env'] ?? 0); if ($x === $c) throw new RuntimeException(t('Aquest «Conté» fa un cercle (un envàs dins d\'ell mateix).')); } }
        $compra = !empty($_POST['compra']) ? 1 : 0; $art = $compra ? ((int)($_POST['art'] ?? 0) ?: null) : null;
        if ($compra && (!$art || !q1('SELECT 1 x FROM articles WHERE art_cod = ?', [$art]))) throw new RuntimeException(t("Un envàs de compra necessita l'article amb què es compra i porta l'estoc."));
        // (l'usuari) DOS blocs: files 1 × quantitat 1 + files 2 × quantitat 2 = les peces de la safata (el 2n, si cal)
        if (!$conte && $uni !== 'K') {   // no desar un envàs que no sap quantes peces té (p. ex. files posades i la quantitat buida)
            if ((int)($_POST['files'] ?? 0) && !$N($_POST['per_fila'] ?? 0)) throw new RuntimeException(t('Falta la Quantitat 1 (peces de cada fila).'));
            if ((int)($_POST['files2'] ?? 0) && !$N($_POST['per_fila2'] ?? 0)) throw new RuntimeException(t('Falta la Quantitat 2 (peces de cada fila).'));
            if (!$N($_POST['per_fila'] ?? 0) && !$N($_POST['per_fila2'] ?? 0)) throw new RuntimeException(t("Posa quantes peces hi caben (Files × Quantitat)."));
        }
        $row = ['codi' => $c, 'nom' => mb_substr($nom, 0, 40), 'tipus' => $tip, 'unitat' => $uni,
                'files' => (int)($_POST['files'] ?? 0) ?: null, 'per_fila' => $N($_POST['per_fila'] ?? 0) ?: null,
                'files2' => (int)($_POST['files2'] ?? 0) ?: null, 'per_fila2' => $N($_POST['per_fila2'] ?? 0) ?: null,
                'kg' => $N($_POST['kg'] ?? 0) ?: null, 'conte_env' => $conte, 'conte_n' => $conN, 'compra' => $compra, 'art' => $art,
                'baixa' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['baixa'] ?? '')) ? $_POST['baixa'] : null,
                'us' => isset(ENV_US[$_POST['us'] ?? '']) ? $_POST['us'] : 'A'];   // classificació: fabricació / magatzem / tots dos
        $row['quantitat'] = env_quantitat($row);
        if ($nou) ex('INSERT INTO envas (' . implode(',', array_keys($row)) . ') VALUES (' . implode(',', array_fill(0, count($row), '?')) . ')', array_values($row));
        else { $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($row))); ex("UPDATE envas SET $set WHERE codi = ?", array_merge(array_values($row), [$c])); }
        // els envasos que contenen aquest: la seva quantitat total canvia
        foreach (q('SELECT * FROM envas WHERE conte_env = ?', [$c]) as $p) { ex('UPDATE envas SET quantitat = ? WHERE codi = ?', [env_quantitat($p), (int)$p['codi']]); env_sync_articles((int)$p['codi']); }
        env_sync_articles($c);   // l'«Envàs General» dels articles que el tenen per defecte (Caixa × Env. als albarans)
        registre('envas_desar', "$c $nom");
        header('Location: envasos.php?ok=1&k=' . $c); exit;   // fitxa en blanc, a punt per a un altre envàs
    } catch (Throwable $e) { error_log('erpweb envasos: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); $cod = (int)($_POST['codi'] ?? 0); }
}
$ls = []; try { $ls = q('SELECT e.*, c.nom conte_nom, a.art_des FROM envas e LEFT JOIN envas c ON c.codi = e.conte_env LEFT JOIN articles a ON a.art_cod = e.art ORDER BY e.baixa IS NOT NULL, e.tipus, e.nom'); } catch (Throwable $e) {}
$f = null; foreach ($ls as $x) if ((int)$x['codi'] === $cod) $f = $x;
if (!$f) $f = ['codi' => isset($_GET['nou']) ? '' : '', 'nom' => '', 'tipus' => 'S', 'unitat' => 'P', 'files' => '', 'per_fila' => '', 'files2' => '', 'per_fila2' => '', 'kg' => '', 'conte_env' => '', 'conte_n' => '', 'compra' => 0, 'art' => '', 'baixa' => '', 'quantitat' => 0, 'art_des' => '', 'us' => 'F'];
if ($err && $_SERVER['REQUEST_METHOD'] === 'POST') foreach (['codi', 'nom', 'tipus', 'unitat', 'files', 'per_fila', 'files2', 'per_fila2', 'kg', 'conte_env', 'conte_n', 'art', 'baixa', 'us'] as $k) $f[$k] = $_POST[$k] ?? ($f[$k] ?? '');
$q3 = fn($v) => (float)$v ? rtrim(rtrim(number_format((float)$v, 3, ',', ''), '0'), ',') : '';
$desc = function (array $e) use ($q3): string {       // «3 × 20 = 60 peces», «4 × Safata 8×24 = 768 peces», «10 kg»
    $u = ($e['unitat'] ?? 'P') === 'K' ? 'kg' : t('peces');
    if (!empty($e['conte_env'])) return $q3($e['conte_n']) . ' × ' . ($e['conte_nom'] ?? '?') . ' = ' . $q3($e['quantitat']) . ' ' . $u;
    if (($e['unitat'] ?? 'P') === 'K') return $q3($e['kg']) . ' kg';
    if ((float)($e['quantitat'] ?? 0) <= 0) return '⚠ ' . t('Falta la quantitat');   // envasos d'abans desats sense peces
    $b = []; if ((float)$e['per_fila'] > 0) $b[] = ((int)$e['files'] ?: 1) . ' × ' . $q3($e['per_fila']);
    elseif ((int)$e['files'] > 0) $b[] = (int)$e['files'] . ' × ?';   // files sense quantitat (desat abans de la 2.05): que es vegi que falta
    if ((float)($e['per_fila2'] ?? 0) > 0) $b[] = ((int)($e['files2'] ?? 0) ?: 1) . ' × ' . $q3($e['per_fila2']);
    return ($b && ($b[0] !== '1 × ' . $q3($e['quantitat']) || count($b) > 1) ? implode(' + ', $b) . ' = ' : '') . $q3($e['quantitat']) . ' ' . $u;   // «3 × 20 + 1 × 10 = 70 peces»
};
head('Envasos');
finestra('Envasos', 'eines', [['nou', 'Nou', 'href:envasos.php?nou=1'], '|', ['sortir', 'Sortir', 'href:fitxes_tpv.php']]);
?>
<style>
.envs{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(320px,1fr);gap:12px;align-items:start}
.envs table{width:100%;border-collapse:collapse;background:#fff}.envs th{background:#1d3f73;color:#fff;text-align:left;padding:5px 6px;font-size:13px}
.envs td{padding:6px;border-bottom:1px solid #e3e8f0;font-size:14px}.envs tr.on td{background:#dde9fa}.envs tr.baixa td{color:#999;text-decoration:line-through}
.envs tr[data-c]{cursor:pointer}.envs tr[data-c]:hover td{background:#f2f6fc}
.envs .tag{display:inline-block;font-size:11px;font-weight:700;padding:1px 6px;border-radius:8px;background:#e8f0fb;color:#1d3f73}.envs .tag.cp{background:#ffe8d2;color:#b45309}
.envs .tag.usF{background:#e8f5e9;color:#2e7d32}.envs .tag.usM{background:#ede7f6;color:#5e35b1}.envs .tag.usA{background:#f1f1f1;color:#555}
.envs form{background:#fff;border:1px solid #c5d0e0;border-radius:6px;padding:10px;display:flex;flex-direction:column;gap:8px}
.envs form .fila{display:flex;gap:10px;flex-wrap:wrap;align-items:end}.envs form label{display:flex;flex-direction:column;font-size:12px;color:#555;gap:2px}
.envs form input,.envs form select{font-size:15px;padding:4px 6px}.envs .tot{font:700 18px system-ui;color:#2e7d32}
.envs form .ex{font:700 18px system-ui;color:#1d3f73;padding-bottom:6px}
.envs fieldset{border:1px solid #dde4ee;border-radius:6px;padding:6px 8px}.envs legend{font-size:12px;color:#1d3f73;font-weight:700}
.envs .err{color:#b3261e;font-weight:700}.envs .ok{color:#2e7d32;font-weight:700}
@media (max-width:900px){.envs{grid-template-columns:1fr}}
</style>
<?php if ($msg) echo '<p class="ok" role="status">✔ ' . h($msg) . '</p>'; if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
<div class="envs">
 <div><table><thead><tr><th><?= h(t('Codi')) ?></th><th><?= h(t('Envàs')) ?></th><th><?= h(t('Tipus')) ?></th><th><?= h(t('Quantitat')) ?></th><th><?= h(t('Estoc')) ?></th></tr></thead><tbody>
 <?php foreach ($ls as $x) echo '<tr data-c="' . (int)$x['codi'] . '" class="' . ((int)$x['codi'] === $cod ? 'on ' : '') . ($x['baixa'] ? 'baixa' : '') . '"><td>' . (int)$x['codi'] . '</td><td><b>' . h((string)$x['nom']) . '</b></td><td>' . h(t(ENV_TIPUS[$x['tipus']] ?? '')) . '<br><small class="tag us' . h((string)($x['us'] ?? 'A')) . '">' . h(t(ENV_US[$x['us'] ?? 'A'] ?? '')) . '</small></td><td>' . h($desc($x)) . '</td><td>'
      . ((int)$x['compra'] ? '<span class="tag cp">' . h(t('De compra')) . ' · ' . (int)$x['art'] . ' ' . h((string)$x['art_des']) . '</span>' : '<span class="tag">' . h(t('Sempre hi és')) . '</span>') . '</td></tr>';
 if (!$ls) echo '<tr><td colspan="5" class="mut">' . h(t('Encara no hi ha cap envàs: crea el primer a la dreta.')) . '</td></tr>'; ?>
 </tbody></table></div>
 <form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <b><?= $f['codi'] ? h(t('Envàs') . ' ' . $f['codi']) : h(t('Envàs nou')) ?></b>
  <div class="fila"><label><?= h(t('Codi')) ?><input type="number" name="codi" min="1" value="<?= h((string)$f['codi']) ?>" style="width:6em" placeholder="<?= h(t('auto')) ?>"<?= $f['codi'] ? ' readonly' : '' ?>></label>
   <label style="flex:1"><?= h(t('Nom')) ?><input type="text" name="nom" maxlength="40" value="<?= h((string)$f['nom']) ?>" required placeholder="<?= h(t('Safata 3×20, Caixa 100 peces, Sac 10 kg...')) ?>"></label></div>
  <div class="fila"><label><?= h(t('Classificació')) ?><select name="us"><?php foreach (ENV_US as $k => $v) echo '<option value="' . $k . '"' . (($f['us'] ?? 'A') === $k ? ' selected' : '') . '>' . h(t($v)) . '</option>'; ?></select></label>
   <small class="mut" style="align-self:center"><?= h(t("A Fabricació només surten els de fabricació (i els de tots dos).")) ?></small></div>
  <div class="fila"><label><?= h(t('Tipus')) ?><select name="tipus"><?php foreach (ENV_TIPUS as $k => $v) echo '<option value="' . $k . '"' . ($f['tipus'] === $k ? ' selected' : '') . '>' . h(t($v)) . '</option>'; ?></select></label>
   <label><?= h(t('Es compta en')) ?><select name="unitat" id="eUni"><?php foreach (ENV_UNI as $k => $v) echo '<option value="' . $k . '"' . ($f['unitat'] === $k ? ' selected' : '') . '>' . h(t($v)) . '</option>'; ?></select></label></div>
  <fieldset id="eSol"><legend><?= h(t('Què hi cap')) ?></legend>
   <?php // (l'usuari) DOS blocs: files 1 × quantitat 1 + files 2 × quantitat 2 = les peces de la safata (el 2n, si cal) ?>
   <div class="fila ep"><label><?= h(t('Files 1')) ?><input type="number" name="files" min="1" value="<?= h((string)$f['files']) ?>" style="width:5em" class="eCalc"></label>
    <span class="ex">×</span><label><?= h(t('Quantitat 1')) ?><input type="text" inputmode="decimal" name="per_fila" value="<?= h($q3($f['per_fila'])) ?>" style="width:6em" class="eCalc"></label></div>
   <div class="fila ep"><span class="ex">+</span><label><?= h(t('Files 2')) ?><input type="number" name="files2" min="1" value="<?= h((string)($f['files2'] ?? '')) ?>" style="width:5em" class="eCalc"></label>
    <span class="ex">×</span><label><?= h(t('Quantitat 2')) ?><input type="text" inputmode="decimal" name="per_fila2" value="<?= h($q3($f['per_fila2'] ?? '')) ?>" style="width:6em" class="eCalc"></label>
    <span class="ex">=</span><b class="tot" id="eTot"></b></div>
   <div class="fila"><label class="ek"><?= h(t('Kg')) ?><input type="text" inputmode="decimal" name="kg" value="<?= h($q3($f['kg'])) ?>" style="width:6em"></label></div></fieldset>
  <fieldset><legend><?= h(t('Conté altres envasos (p. ex. una caixa de safates)')) ?></legend><div class="fila">
   <label><?= h(t('Quants')) ?><input type="text" inputmode="decimal" name="conte_n" value="<?= h($q3($f['conte_n'])) ?>" style="width:5em"></label>
   <label style="flex:1"><?= h(t("De quin envàs")) ?><select name="conte_env" id="eConte"><option value="">—</option><?php foreach ($ls as $x) if ((int)$x['codi'] !== (int)$f['codi']) echo '<option value="' . (int)$x['codi'] . '"' . ((int)$f['conte_env'] === (int)$x['codi'] ? ' selected' : '') . '>' . h($x['nom'] . ' (' . $desc($x) . ')') . '</option>'; ?></select></label></div></fieldset>
  <fieldset><legend><?= h(t('Estoc')) ?></legend><div class="fila">
   <label style="flex-direction:row;align-items:center;gap:6px"><input type="checkbox" name="compra" value="1" id="eCompra"<?= (int)$f['compra'] ? ' checked' : '' ?>> <?= h(t('Es compra i porta estoc')) ?></label>
   <label id="eArt"><?= h(t("Article de l'envàs (codi)")) ?><input type="number" name="art" min="1" value="<?= h((string)$f['art']) ?>" style="width:7em"></label>
   <?= $f['art_des'] ? '<small class="mut">' . h((string)$f['art_des']) . '</small>' : '' ?></div>
   <small class="mut"><?= h(t("Si no es marca, l'envàs sempre hi és (no porta estoc).")) ?></small></fieldset>
  <div class="fila"><label><?= h(t('Baixa')) ?><input type="date" name="baixa" value="<?= h((string)$f['baixa']) ?>"></label>
   <?= $f['codi'] && $f['conte_env'] ? '<span class="tot">= ' . h($desc($f + ['conte_nom' => ''])) . '</span>' : '' ?></div>
  <div class="fila"><button type="submit">✔ <?= h(t('Desar')) ?></button>
   <?php if ($f['codi']): ?><button type="submit" name="esborrar" value="1" formnovalidate onclick="return confirm('<?= h(t("Esborrar l'envàs?")) ?>')">🗑 <?= h(t('Esborrar')) ?></button><?php endif; ?></div>
 </form>
</div>
<script>
(function () {
  var u = document.getElementById('eUni'), c = document.getElementById('eConte'), cp = document.getElementById('eCompra');
  function mostra() { var k = u.value === 'K', ct = !!c.value;
    document.getElementById('eSol').hidden = ct;   // si en conté d'altres, la quantitat surt d'aquells
    document.querySelectorAll('.envs .ep').forEach(function (e) { e.hidden = k; }); document.querySelectorAll('.envs .ek').forEach(function (e) { e.hidden = !k; });
    document.getElementById('eArt').hidden = !cp.checked; calc(); }
  // total de peces a la vista: files 1 × quantitat 1 + files 2 × quantitat 2
  function calc() { var v = function (n) { var x = parseFloat(String((document.querySelector('.envs [name=' + n + ']') || {}).value || '').replace(',', '.')); return isNaN(x) ? 0 : x; };
    var es = document.documentElement.lang === 'es', o = document.getElementById('eTot');
    var t = (v('files') || 1) * v('per_fila') + (v('per_fila2') ? (v('files2') || 1) * v('per_fila2') : 0);
    var falta = (v('files') && !v('per_fila')) ? 1 : (v('files2') && !v('per_fila2')) ? 2 : 0;   // files posades i quantitat buida: avís, no un total enganyós
    o.style.color = falta ? '#b3261e' : '';
    o.textContent = falta ? (es ? 'Falta la Cantidad ' : 'Falta la Quantitat ') + falta : t ? (Math.round(t * 1000) / 1000).toString().replace('.', ',') + ' ' + (es ? 'piezas' : 'peces') : ''; }
  [u, c, cp].forEach(function (e) { e.addEventListener('change', mostra); });
  document.querySelectorAll('.envs .eCalc').forEach(function (e) { e.addEventListener('input', calc); }); mostra();
  var nom = document.querySelector('.envs input[name=nom]'); if (nom && !nom.value) nom.focus();   // fitxa en blanc: a punt per escriure el nom del següent
  document.querySelectorAll('.envs tr[data-c]').forEach(function (tr) { tr.addEventListener('click', function () { location = 'envasos.php?c=' + tr.dataset.c; }); });
})();
</script>
<?php finestra_fi(); foot();
