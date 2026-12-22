<?php
// Empresa > SÈRIES (2.29, l'usuari: «pots fer la pantalla de sèries»), com la de FACWIN (Gserie):
//   codi (una lletra), descripció, amb IVA, nom a comptabilitat (G_NOMF: un altre nom a les vendes dels apunts)
//   i els últims números de cada document (albarà, factura, albarà de compra, factura de compra, comanda).
//   Al costat, els documents que hi ha aquest exercici amb cada sèrie. La sèrie B és la PRIVADA (només la veu qui té el permís).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
// 2.508 (l'usuari: «les sèries i els tipus d'IVA passa-ho amb una carpeta a Empresa»): ?dins=1 = dins la carpeta de la fitxa d'Empresa (sense finestra)
$DINS = isset($_GET['dins']); $AQ = 'series.php?' . ($DINS ? 'dins=1&' : '');
$any = any_actual(); $err = ''; $msg = isset($_GET['ok']) ? t('Desat.') : '';
$cod = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['c'] ?? '')));
$NUMS = ['g_alb' => 'Albarà', 'g_fac' => 'Factura', 'g_albc' => 'Albarà de compra', 'g_fc' => 'Factura de compra', 'g_ped' => 'Comanda'];
$TAULES = ['albcab' => 'Albarans', 'faccabc' => 'Factures', 'albmc' => 'Alb. compra', 'facmc' => 'Fact. compra', 'albmped' => 'Comandes'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['g_cod'] ?? '')));
        if (strlen($c) !== 1) throw new RuntimeException(t('El codi de la sèrie és una lletra o un número.'));
        if ($c === SERIE_PRIVADA && !veu_serie()) throw new RuntimeException(t('Aquesta sèrie és privada.'));
        if (isset($_POST['esborrar'])) {
            foreach (array_keys($TAULES) as $tb) { try { if (q1("SELECT 1 x FROM `$tb` WHERE alb_serie = ? LIMIT 1", [$c])) throw new RuntimeException(t('No es pot esborrar: hi ha documents amb aquesta sèrie.')); } catch (PDOException $e) {} }
            ex('DELETE FROM gserie WHERE g_cod = ?', [$c]); registre('serie_esborrar', $c);
            header('Location: ' . $AQ . 'ok=1'); exit;
        }
        $row = ['g_des' => mb_substr(trim((string)($_POST['g_des'] ?? '')), 0, 15) ?: null, 'g_iva' => !empty($_POST['g_iva']) ? 1 : 0,
                'g_nomf' => mb_substr(trim((string)($_POST['g_nomf'] ?? '')), 0, 10) ?: null];
        foreach (array_keys($NUMS) as $k) $row[$k] = max(0, (int)($_POST[$k] ?? 0));
        if (q1('SELECT 1 x FROM gserie WHERE g_cod = ?', [$c])) { ex('UPDATE gserie SET ' . implode(', ', array_map(fn($k) => "$k = ?", array_keys($row))) . ' WHERE g_cod = ?', array_merge(array_values($row), [$c])); }
        else ex('INSERT INTO gserie (g_cod, ' . implode(', ', array_keys($row)) . ') VALUES (?' . str_repeat(', ?', count($row)) . ')', array_merge([$c], array_values($row)));
        registre('serie_desar', $c . ' ' . ($row['g_des'] ?? ''));
        header('Location: ' . $AQ . 'ok=1&c=' . rawurlencode($c)); exit;
    } catch (Throwable $e) { error_log('erpweb series: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); $cod = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['g_cod'] ?? ''))); }
}
serie_regul_alta();   // 2.928
$ls = []; try { $ls = q('SELECT * FROM gserie ORDER BY g_cod'); } catch (Throwable $e) { $err = $err ?: motivo_bd($e); }
if (!veu_serie()) $ls = array_values(array_filter($ls, fn($s) => strtoupper((string)$s['g_cod']) !== SERIE_PRIVADA));   // la B, només amb el permís
// documents d'aquest exercici per sèrie (també les que no són a la taula, p. ex. la F dels obradors)
$docs = [];
foreach ($TAULES as $tb => $nom) { try { foreach (q("SELECT alb_serie s, COUNT(*) n, MAX(alb_num) m FROM `$tb` WHERE `any` = ? GROUP BY alb_serie", [$any]) as $r) { $s = strtoupper(trim((string)$r['s'])); if ($s === '') continue; $docs[$s][$tb] = ['n' => (int)$r['n'], 'm' => (int)$r['m']]; } } catch (Throwable $e) {} }
foreach (array_keys($docs) as $s) if (!array_filter($ls, fn($x) => strtoupper((string)$x['g_cod']) === $s) && ($s !== SERIE_PRIVADA || veu_serie())) $ls[] = ['g_cod' => $s, 'g_des' => null, 'nova' => 1];
usort($ls, fn($a, $b) => strcmp((string)$a['g_cod'], (string)$b['g_cod']));
$f = null; foreach ($ls as $x) if (strtoupper((string)$x['g_cod']) === $cod) $f = $x;
if (!$f || !empty($f['nova'])) $f = array_merge(['g_cod' => $f['g_cod'] ?? '', 'g_des' => '', 'g_iva' => 1, 'g_nomf' => ''], array_fill_keys(array_keys($NUMS), 0), $f && !empty($f['nova']) ? ['nova' => 1] : []);
$nova = $f['g_cod'] === '' || !empty($f['nova']);
head('Sèries');
if ($DINS) echo '<p style="margin:0 0 8px"><a class="bt" href="' . h($AQ) . '">＋ ' . h(t('Nou')) . '</a></p>'; else finestra('Sèries', 'eines', [['nou', 'Nou', 'href:series.php'], '|', ['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.sers{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(320px,1fr);gap:12px;align-items:start}
.sers table{width:100%;border-collapse:collapse;background:#fff}.sers th{background:#1d3f73;color:#fff;text-align:left;padding:5px 6px;font-size:13px}
.sers td{padding:6px;border-bottom:1px solid #e3e8f0;font-size:14px}.sers td.n,.sers th.n{text-align:right}.sers tr.on td{background:#dde9fa}
.sers tr[data-c]{cursor:pointer}.sers tr[data-c]:hover td{background:#f2f6fc}.sers .cod{font:800 18px system-ui;color:#1d3f73}
.sers .tag{display:inline-block;font-size:11px;font-weight:700;padding:1px 6px;border-radius:8px;background:#fde8e6;color:#b3261e}.sers .tag.nova{background:#fff3e0;color:#b45309}
.sers form{background:#fff;border:1px solid #c5d0e0;border-radius:6px;padding:10px;display:flex;flex-direction:column;gap:8px}
.sers form .fila{display:flex;gap:10px;flex-wrap:wrap;align-items:end}.sers form label{display:flex;flex-direction:column;font-size:12px;color:#555;gap:2px}
.sers form input{font-size:15px;padding:4px 6px}.sers fieldset{border:1px solid #dde4ee;border-radius:6px;padding:6px 8px}.sers legend{font-size:12px;color:#1d3f73;font-weight:700}
.sers .err{color:#b3261e;font-weight:700}.sers .ok{color:#2e7d32;font-weight:700}.sers small.mut{color:#777}
@media (max-width:900px){.sers{grid-template-columns:1fr}}
</style>
<?php if ($msg) echo '<p class="ok" role="status">✔ ' . h($msg) . '</p>'; if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
<div class="sers">
 <div><table><thead><tr><th><?= h(t('Sèrie')) ?></th><th><?= h(t('Descripció')) ?></th><th><?= h(t('IVA')) ?></th><?php foreach ($TAULES as $nom) echo '<th class="n">' . h(t($nom)) . '</th>'; ?></tr></thead><tbody>
 <?php foreach ($ls as $x) { $c = strtoupper((string)$x['g_cod']);
     echo '<tr data-c="' . h($c) . '"' . ($c === $cod ? ' class="on"' : '') . '><td class="cod">' . h($c) . '</td><td>' . h((string)($x['g_des'] ?? ''))
        . (!empty($x['nova']) ? ' <span class="tag nova">' . h(t('no és a la taula')) . '</span>' : '') . ($c === SERIE_PRIVADA ? ' <span class="tag">' . h(t('privada')) . '</span>' : '') . '</td>'
        . '<td>' . (empty($x['nova']) ? (!empty($x['g_iva']) ? '✔' : '—') : '') . '</td>';
     foreach (array_keys($TAULES) as $tb) echo '<td class="n">' . (isset($docs[$c][$tb]) ? (int)$docs[$c][$tb]['n'] : '') . '</td>';
     echo '</tr>'; }
   if (!$ls) echo '<tr><td colspan="8" class="mut">' . h(t('Encara no hi ha cap sèrie: crea la primera a la dreta.')) . '</td></tr>'; ?>
 </tbody></table>
 <small class="mut"><?= h(t('Documents d\'aquest exercici amb cada sèrie.')) ?> <?= h(t('La numeració dels documents nous continua des del número més alt que ja hi ha.')) ?></small></div>
 <form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <b><?= $nova ? h(t('Sèrie nova')) . ($f['g_cod'] !== '' ? ' ' . h($f['g_cod']) : '') : h(t('Sèrie') . ' ' . $f['g_cod']) ?></b>
  <div class="fila"><label><?= h(t('Codi')) ?><input name="g_cod" maxlength="1" value="<?= h((string)$f['g_cod']) ?>" style="width:3em;text-transform:uppercase;font-weight:800" required<?= $nova && $f['g_cod'] === '' ? ' autofocus' : ' readonly' ?>></label>
   <label style="flex:1"><?= h(t('Descripció')) ?><input name="g_des" maxlength="15" value="<?= h((string)($f['g_des'] ?? '')) ?>"<?= $nova && $f['g_cod'] !== '' ? ' autofocus' : '' ?>></label></div>
  <div class="fila"><label style="flex-direction:row;align-items:center;gap:6px"><input type="checkbox" name="g_iva" value="1"<?= !empty($f['g_iva']) ? ' checked' : '' ?>> <?= h(t('Amb IVA')) ?></label>
   <label><?= h(t('Nom a comptabilitat')) ?><input name="g_nomf" maxlength="10" value="<?= h((string)($f['g_nomf'] ?? '')) ?>" style="width:12ch"></label></div>
  <fieldset><legend><?= h(t('Últim número')) ?></legend><div class="fila">
  <?php $mx = ['g_alb' => 'albcab', 'g_fac' => 'faccabc', 'g_albc' => 'albmc', 'g_fc' => 'facmc', 'g_ped' => 'albmped'];
  foreach ($NUMS as $k => $nom) { $m = $docs[strtoupper((string)$f['g_cod'])][$mx[$k]]['m'] ?? 0;
      echo '<label>' . h(t($nom)) . '<input type="number" min="0" name="' . $k . '" value="' . (int)($f[$k] ?? 0) . '" style="width:8ch">' . ($m ? '<small class="mut">' . h(t('Ara')) . ': ' . $m . '</small>' : '') . '</label>'; } ?>
  </div></fieldset>
  <div class="fila"><button type="submit">✔ <?= h(t('Desar')) ?></button>
   <?php if (!$nova): ?><button type="submit" name="esborrar" value="1" formnovalidate onclick="return confirm('<?= h(t('Esborrar la sèrie?')) ?>')">🗑 <?= h(t('Esborrar')) ?></button><?php endif; ?></div>
 </form>
</div>
<script>document.querySelectorAll('.sers tr[data-c]').forEach(function (tr) { tr.addEventListener('click', function () { location = <?= json_encode($AQ) ?> + 'c=' + encodeURIComponent(tr.dataset.c); }); });</script>
<?php if (!$DINS) finestra_fi(); foot();
