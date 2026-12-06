<?php
// Empresa > TIPUS D'IVA (2.30, l'usuari: «també fer la pantalla d'IVAs»), com la de FACWIN (TipoIva / taula TIVA):
//   codi, descripció, % IVA (tpci), % recàrrec d'equivalència (tpcr) i les subcomptes: de VENDES (G_CV IVA, G_CR R.Equiv.)
//   i de COMPRES (G_CV1 IVA, G_CR1 R.Equiv.). Al costat, quants articles fan servir cada tipus (no es pot esborrar si n'hi ha).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
// 2.508 (l'usuari: «les sèries i els tipus d'IVA passa-ho amb una carpeta a Empresa»): ?dins=1 = dins la carpeta de la fitxa d'Empresa (sense finestra)
$DINS = isset($_GET['dins']); $AQ = 'tives.php?' . ($DINS ? 'dins=1&' : '');
$err = ''; $msg = isset($_GET['ok']) ? t('Desat.') : '';
$cod = isset($_GET['c']) && $_GET['c'] !== '' ? (int)$_GET['c'] : null;
$N = fn($v) => (float)str_replace(',', '.', trim((string)$v));
$CTES = ['g_cv' => ['Vendes', 'Subcompte IVA'], 'g_cr' => ['Vendes', 'Subcompte R.Equiv.'], 'g_cv1' => ['Compres', 'Subcompte IVA'], 'g_cr1' => ['Compres', 'Subcompte R.Equiv.']];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $c = (int)($_POST['g_cod'] ?? -1); $nou = !q1('SELECT 1 x FROM tiva WHERE g_cod = ?', [$c]);
        if ($nou && trim((string)($_POST['g_cod'] ?? '')) === '') $c = (int)(q1('SELECT COALESCE(MAX(g_cod), -1) + 1 m FROM tiva')['m'] ?? 0);
        if ($c < 0 || $c > 32000) throw new RuntimeException(t('Codi no vàlid.'));
        if (isset($_POST['esborrar'])) {
            $n = 0; try { $n = (int)(q1('SELECT COUNT(*) n FROM articles WHERE art_iva = ?', [$c])['n'] ?? 0); } catch (Throwable $e) {}
            if ($n) throw new RuntimeException(t("No es pot esborrar: el fan servir articles") . " ($n).");
            ex('DELETE FROM tiva WHERE g_cod = ?', [$c]); registre('iva_esborrar', (string)$c);
            header('Location: ' . $AQ . 'ok=1'); exit;
        }
        $des = mb_substr(trim((string)($_POST['g_des'] ?? '')), 0, 25); if ($des === '') throw new RuntimeException(t('Posa la descripció.'));
        $pi = round($N($_POST['tpci'] ?? 0), 2); $pr = round($N($_POST['tpcr'] ?? 0), 2);
        if ($pi < 0 || $pi > 100 || $pr < 0 || $pr > 100) throw new RuntimeException(t('El percentatge ha de ser entre 0 i 100.'));
        $row = ['g_des' => $des, 'tpci' => $pi, 'tpcr' => $pr];
        foreach (array_keys($CTES) as $k) $row[$k] = mb_substr(preg_replace('/\D/', '', (string)($_POST[$k] ?? '')), 0, 9) ?: null;   // subcomptes: només xifres
        if (!$nou) ex('UPDATE tiva SET ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($row))) . ' WHERE g_cod = ?', array_merge(array_values($row), [$c]));
        else ex('INSERT INTO tiva (g_cod, ' . implode(', ', array_keys($row)) . ') VALUES (?' . str_repeat(', ?', count($row)) . ')', array_merge([$c], array_values($row)));
        registre('iva_desar', "$c $des $pi% / $pr%");
        header('Location: ' . $AQ . 'ok=1&c=' . $c); exit;
    } catch (Throwable $e) { error_log('erpweb tives: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); $cod = isset($_POST['g_cod']) && $_POST['g_cod'] !== '' ? (int)$_POST['g_cod'] : null; }
}
$ls = []; try { $ls = q('SELECT * FROM tiva ORDER BY g_cod'); } catch (Throwable $e) { $err = $err ?: motivo_bd($e); }
$nart = []; try { foreach (q('SELECT art_iva i, COUNT(*) n FROM articles GROUP BY art_iva') as $r) $nart[(int)$r['i']] = (int)$r['n']; } catch (Throwable $e) {}
$f = null; if ($cod !== null) foreach ($ls as $x) if ((int)$x['g_cod'] === $cod) $f = $x;
$nova = !$f;
if (!$f) $f = ['g_cod' => '', 'g_des' => '', 'tpci' => '', 'tpcr' => '', 'g_cv' => '', 'g_cr' => '', 'g_cv1' => '', 'g_cr1' => ''];
if ($err && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') foreach (array_keys($f) as $k) if (isset($_POST[$k])) $f[$k] = $_POST[$k];
$pc = fn($v) => $v === '' || $v === null ? '' : rtrim(rtrim(number_format((float)$v, 2, ',', ''), '0'), ',');
head("Tipus d'IVA");
if ($DINS) echo '<p style="margin:0 0 8px"><a class="bt" href="' . h($AQ) . '">＋ ' . h(t('Nou')) . '</a></p>'; else finestra("Tipus d'IVA", 'eines', [['nou', 'Nou', 'href:tives.php'], '|', ['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.tivs{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(320px,1fr);gap:12px;align-items:start}
.tivs table{width:100%;border-collapse:collapse;background:#fff}.tivs th{background:#1d3f73;color:#fff;text-align:left;padding:5px 6px;font-size:13px}
.tivs td{padding:6px;border-bottom:1px solid #e3e8f0;font-size:14px}.tivs td.n,.tivs th.n{text-align:right}.tivs tr.on td{background:#dde9fa}
.tivs tr[data-c]{cursor:pointer}.tivs tr[data-c]:hover td{background:#f2f6fc}.tivs .pc{font:800 16px system-ui;color:#1d3f73}
.tivs form{background:#fff;border:1px solid #c5d0e0;border-radius:6px;padding:10px;display:flex;flex-direction:column;gap:8px}
.tivs form .fila{display:flex;gap:10px;flex-wrap:wrap;align-items:end}.tivs form label{display:flex;flex-direction:column;font-size:12px;color:#555;gap:2px}
.tivs form input{font-size:15px;padding:4px 6px}.tivs fieldset{border:1px solid #dde4ee;border-radius:6px;padding:6px 8px}.tivs legend{font-size:12px;color:#1d3f73;font-weight:700}
.tivs .err{color:#b3261e;font-weight:700}.tivs .ok{color:#2e7d32;font-weight:700}.tivs small.mut{color:#777}
@media (max-width:900px){.tivs{grid-template-columns:1fr}}
</style>
<?php if ($msg) echo '<p class="ok" role="status">✔ ' . h($msg) . '</p>'; if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
<div class="tivs">
 <div><table><thead><tr><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('% IVA')) ?></th><th class="n"><?= h(t('% R.Equiv.')) ?></th>
   <th><?= h(t('Vendes')) ?></th><th><?= h(t('Compres')) ?></th><th class="n"><?= h(t('Articles')) ?></th></tr></thead><tbody>
 <?php foreach ($ls as $x) { $c = (int)$x['g_cod'];
     echo '<tr data-c="' . $c . '"' . ($c === $cod ? ' class="on"' : '') . '><td class="n">' . $c . '</td><td>' . h((string)$x['g_des']) . '</td><td class="n pc">' . h($pc($x['tpci'])) . '%</td><td class="n">' . h($pc($x['tpcr'])) . '%</td>'
        . '<td><small>' . h(trim((string)$x['g_cv']) . ((string)$x['g_cr'] !== '' ? ' / ' . $x['g_cr'] : '')) . '</small></td><td><small>' . h(trim((string)$x['g_cv1']) . ((string)$x['g_cr1'] !== '' ? ' / ' . $x['g_cr1'] : '')) . '</small></td>'
        . '<td class="n">' . ($nart[$c] ?? '') . '</td></tr>'; }
   if (!$ls) echo '<tr><td colspan="7" class="mut">' . h(t('Encara no hi ha cap tipus d\'IVA: crea el primer a la dreta.')) . '</td></tr>'; ?>
 </tbody></table>
 <small class="mut"><?= h(t('Subcomptes: IVA / R.Equiv. de vendes i de compres. Articles: quants articles fan servir cada tipus.')) ?></small></div>
 <form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <b><?= $nova ? h(t("Tipus d'IVA nou")) : h(t("Tipus d'IVA") . ' ' . $f['g_cod']) ?></b>
  <div class="fila"><label><?= h(t('Codi')) ?><input type="number" name="g_cod" min="0" value="<?= h((string)$f['g_cod']) ?>" style="width:6em" placeholder="<?= h(t('auto')) ?>"<?= $nova ? '' : ' readonly' ?>></label>
   <label style="flex:1"><?= h(t('Descripció')) ?><input name="g_des" maxlength="25" value="<?= h((string)$f['g_des']) ?>" required<?= $nova ? ' autofocus' : '' ?>></label></div>
  <div class="fila"><label><?= h(t('% IVA')) ?><input type="text" inputmode="decimal" name="tpci" value="<?= h($pc($f['tpci'])) ?>" style="width:7ch"></label>
   <label><?= h(t('% R.Equiv.')) ?><input type="text" inputmode="decimal" name="tpcr" value="<?= h($pc($f['tpcr'])) ?>" style="width:7ch"></label></div>
  <?php foreach (['Vendes' => ['g_cv', 'g_cr'], 'Compres' => ['g_cv1', 'g_cr1']] as $grup => $ks): ?>
  <fieldset><legend><?= h(t($grup)) ?></legend><div class="fila">
   <?php foreach ($ks as $k) echo '<label>' . h(t($CTES[$k][1])) . '<input name="' . $k . '" inputmode="numeric" maxlength="9" value="' . h((string)($f[$k] ?? '')) . '" style="width:11ch" data-cerca="subctes" data-cerca-titol="' . h(t('Cercar subcompta')) . ' (F2)"></label>'; ?>
  </div></fieldset>
  <?php endforeach; ?>
  <div class="fila"><button type="submit">✔ <?= h(t('Desar')) ?></button>
   <?php if (!$nova): ?><button type="submit" name="esborrar" value="1" formnovalidate onclick="return confirm('<?= h(t("Esborrar el tipus d'IVA?")) ?>')">🗑 <?= h(t('Esborrar')) ?></button><?php endif; ?></div>
 </form>
</div>
<script>document.querySelectorAll('.tivs tr[data-c]').forEach(function (tr) { tr.addEventListener('click', function () { location = <?= json_encode($AQ) ?> + 'c=' + encodeURIComponent(tr.dataset.c); }); });</script>
<?php if (!$DINS) finestra_fi(); foot();
