<?php
// Magatzem > INICIAR STOCK / INVENTARI (2.31, l'usuari: «Iniciar stock» = inventari en una data).
//   Es tria el MAGATZEM i el DIA; surten els articles amb l'estoc CALCULAT a primera hora d'aquell dia i es posen les existències REALS.
//   En desar, aquest inventari és el punt de partida: a partir d'aquell dia, estoc = inventari + entrades − sortides (inc/estoc.php).
//   Els articles que es deixen en blanc agafen l'estoc calculat (no canvien). A la dreta, els inventaris fets d'aquell magatzem.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/estoc.php';
require_login();
$err = ''; $msg = isset($_GET['ok']) ? t('Inventari desat.') : (isset($_GET['esb']) ? t('Inventari esborrat.') : '');
$N = fn($v) => (float)str_replace(',', '.', trim((string)$v));
try { inv_taules(); } catch (Throwable $e) { $err = motivo_bd($e); }
$alms = []; try { foreach (q('SELECT g_cod, g_des FROM almacen ORDER BY g_cod') as $r) $alms[(int)$r['g_cod']] = trim((string)$r['g_des']); } catch (Throwable $e) {}
$alm = (int)($_GET['alm'] ?? $_POST['alm'] ?? 0) ?: (int)(array_key_first($alms) ?? 0);
$data = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['data'] ?? $_POST['data'] ?? '')) ? (string)($_GET['data'] ?? $_POST['data']) : date('Y-m-d');
$gru = (int)($_GET['gru'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$err) {
    csrf_check();
    try {
        if (!isset($alms[$alm])) throw new RuntimeException(t('Tria el magatzem.'));
        if (isset($_POST['esborrar'])) {
            $id = (int)$_POST['esborrar']; $iv = q1('SELECT * FROM inventari WHERE id = ?', [$id]); if (!$iv) throw new RuntimeException(t('Aquest inventari no existeix.'));
            db()->beginTransaction(); ex('DELETE FROM inventari_lin WHERE inv = ?', [$id]); ex('DELETE FROM inventari WHERE id = ?', [$id]); db()->commit();
            registre('inventari_esborrar', "magatzem {$iv['alm']} {$iv['data']}");
            header('Location: inventari.php?esb=1&alm=' . (int)$iv['alm']); exit;
        }
        $calc = estoc_magatzem($alm, $data, true);   // estoc calculat a primera hora del dia (per als que es deixen en blanc)
        $ls = [];
        foreach ((array)($_POST['q'] ?? []) as $a => $v) { $a = (int)$a; if ($a <= 0) continue;
            $v = trim((string)$v); $ls[$a] = ['can' => $v === '' ? ($calc[$a] ?? 0.0) : round($N($v), 4), 'calc' => $calc[$a] ?? null]; }
        if (!$ls) throw new RuntimeException(t("No hi ha cap article a l'inventari."));
        db()->beginTransaction();
        $iv = q1('SELECT id FROM inventari WHERE alm = ? AND data = ? FOR UPDATE', [$alm, $data]);
        if ($iv) { $id = (int)$iv['id']; ex('DELETE FROM inventari_lin WHERE inv = ?', [$id]); ex('UPDATE inventari SET creat = NOW(), treb = ?, nota = ? WHERE id = ?', [!empty($_SESSION['treb']) ? (int)$_SESSION['treb'] : null, mb_substr(trim((string)($_POST['nota'] ?? '')), 0, 60) ?: null, $id]); }
        else { ex('INSERT INTO inventari (alm, data, creat, treb, nota) VALUES (?, ?, NOW(), ?, ?)', [$alm, $data, !empty($_SESSION['treb']) ? (int)$_SESSION['treb'] : null, mb_substr(trim((string)($_POST['nota'] ?? '')), 0, 60) ?: null]); $id = (int)db()->lastInsertId(); }
        foreach ($ls as $a => $l) ex('INSERT INTO inventari_lin (inv, art, can, calc) VALUES (?, ?, ?, ?)', [$id, $a, $l['can'], $l['calc']]);
        db()->commit();
        registre('inventari_desar', "magatzem $alm $data: " . count($ls) . ' articles');
        header('Location: inventari.php?ok=1&alm=' . $alm . '&data=' . $data); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb inventari: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
// articles: els que tenen Control Stock, els de l'inventari anterior i els que s'han mogut en aquest magatzem (+ el grup, si se'n tria un)
$calc = []; $info = null; $arts = []; $ja = []; $invs = [];
if (!$err && $alm) {
    try {
        $calc = estoc_magatzem($alm, $data, true, $info);
        $iv = q1('SELECT * FROM inventari WHERE alm = ? AND data = ?', [$alm, $data]);
        if ($iv) foreach (q('SELECT art, can FROM inventari_lin WHERE inv = ?', [(int)$iv['id']]) as $r) $ja[(int)$r['art']] = (float)$r['can'];
        $ids = array_unique(array_merge(array_keys($calc), array_keys($ja)));
        $w = 'a.art_baj IS NULL AND (COALESCE(a.art_st, 0) = 1' . ($ids ? ' OR a.art_cod IN (' . implode(',', array_map('intval', $ids)) . ')' : '') . ')' . ($gru ? ' AND a.art_gru = ' . $gru : '');
        $arts = q("SELECT a.art_cod, a.art_des, a.art_gru FROM articles a WHERE $w ORDER BY a.art_gru, a.art_des LIMIT 1500");
        $invs = q('SELECT i.*, (SELECT COUNT(*) FROM inventari_lin l WHERE l.inv = i.id) n FROM inventari i WHERE i.alm = ? ORDER BY i.data DESC LIMIT 30', [$alm]);
    } catch (Throwable $e) { $err = motivo_bd($e); }
}
$q3 = fn($x) => $x === null ? '' : rtrim(rtrim(number_format((float)$x, 3, ',', ''), '0'), ',');
head('Iniciar Stock');
finestra('Iniciar Stock', 'compra', [['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.invs{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(260px,1fr);gap:12px;align-items:start}
.invs table{width:100%;border-collapse:collapse;background:#fff}.invs th{background:#1d3f73;color:#fff;text-align:left;padding:5px 6px;font-size:13px;position:sticky;top:0}
.invs td{padding:4px 6px;border-bottom:1px solid #e3e8f0;font-size:14px}.invs td.n,.invs th.n{text-align:right}
.invs input.q{width:9ch;text-align:right;font-size:15px;padding:3px 5px}.invs input.q.dif{background:#fff3e0;border-color:#e65100}
.invs .scr{max-height:62vh;overflow:auto;border:1px solid #c5d0e0}.invs .barra{display:flex;gap:10px;flex-wrap:wrap;align-items:end;margin-bottom:8px}
.invs .barra label{display:flex;flex-direction:column;font-size:12px;color:#555;gap:2px}.invs .barra select,.invs .barra input{font-size:15px;padding:4px 6px}
.invs .err{color:#b3261e;font-weight:700}.invs .ok{color:#2e7d32;font-weight:700}.invs small.mut{color:#666}
@media (max-width:900px){.invs{grid-template-columns:1fr}}
</style>
<?php if ($msg) echo '<p class="ok" role="status">✔ ' . h($msg) . '</p>'; if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
<div class="invs">
 <div>
  <form class="barra" method="get">
   <label><?= h(t('Magatzem')) ?><select name="alm" onchange="this.form.submit()"><?php foreach ($alms as $k => $v) echo '<option value="' . $k . '"' . ($k === $alm ? ' selected' : '') . '>' . $k . ' ' . h($v) . '</option>'; ?></select></label>
   <label><?= h(t('Dia (a primera hora)')) ?><input type="date" name="data" value="<?= h($data) ?>" onchange="this.form.submit()"></label>
   <label><?= h(t('Grup')) ?><select name="gru" onchange="this.form.submit()"><option value="0"><?= h(t('Tots')) ?></option><?php foreach (f_opciones('gart') as $k => $v) echo '<option value="' . h((string)$k) . '"' . ((int)$k === $gru ? ' selected' : '') . '>' . h($k . ' ' . $v) . '</option>'; ?></select></label>
  </form>
  <small class="mut"><?= $info ? h(sprintf(t('Estoc calculat: inventari del %s + entrades − sortides.'), date('d/m/Y', strtotime((string)$info['data'])))) : h(t("Aquest magatzem encara no té inventari: l'estoc calculat surt a zero. Aquest serà el primer.")) ?></small>
  <form method="post" id="finv" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="alm" value="<?= $alm ?>"><input type="hidden" name="data" value="<?= h($data) ?>">
   <div class="scr"><table><thead><tr><th class="n"><?= h(t('Article')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Calculat')) ?></th><th class="n"><?= h(t('Real')) ?></th></tr></thead><tbody>
   <?php foreach ($arts as $a) { $c = (int)$a['art_cod']; $cv = $calc[$c] ?? 0.0;
       echo '<tr><td class="n">' . $c . '</td><td>' . h((string)$a['art_des']) . '</td><td class="n">' . h($q3($cv)) . '</td><td class="n"><input class="q" name="q[' . $c . ']" inputmode="decimal" value="' . (isset($ja[$c]) ? h($q3($ja[$c])) : '') . '" data-c="' . h($q3($cv)) . '" placeholder="' . h($q3($cv)) . '"></td></tr>'; }
     if (!$arts) echo '<tr><td colspan="4" class="mut">' . h(t("No hi ha articles amb Control Stock ni moviments en aquest magatzem.")) . '</td></tr>'; ?>
   </tbody></table></div>
   <div class="barra" style="margin-top:8px"><label style="flex:1"><?= h(t('Nota')) ?><input name="nota" maxlength="60"></label>
    <button type="submit">✔ <?= h(t("Desar l'inventari")) ?></button></div>
   <small class="mut"><?= h(t('Els que es deixen en blanc agafen l\'estoc calculat. En taronja, els que canvien.')) ?></small>
  </form>
 </div>
 <div><table><thead><tr><th><?= h(t('Inventaris')) ?></th><th class="n"><?= h(t('Articles')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($invs as $iv) echo '<tr><td><a href="inventari.php?alm=' . $alm . '&amp;data=' . h((string)$iv['data']) . '">' . h(date('d/m/Y', strtotime((string)$iv['data']))) . '</a>' . ($iv['nota'] ? ' <small class="mut">' . h((string)$iv['nota']) . '</small>' : '') . '</td><td class="n">' . (int)$iv['n'] . '</td>'
         . '<td><form method="post" onsubmit="return confirm(\'' . h(t("Esborrar l'inventari?")) . '\')"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="alm" value="' . $alm . '"><button name="esborrar" value="' . (int)$iv['id'] . '">🗑</button></form></td></tr>';
    if (!$invs) echo '<tr><td colspan="3" class="mut">' . h(t('Cap inventari encara.')) . '</td></tr>'; ?>
 </tbody></table></div>
</div>
<script>document.querySelectorAll('#finv input.q').forEach(function (i) { function m() { var v = i.value.trim().replace(',', '.'); i.classList.toggle('dif', v !== '' && parseFloat(v) !== parseFloat(String(i.dataset.c).replace(',', '.') || 0)); } i.addEventListener('input', m); m(); });</script>
<?php finestra_fi(); foot();
