<?php
// Gestió > FITXA BOTIGA (només botiga directa amb l'Oficina): la mateixa fitxa que Oficina > Botigues Caixa > Botigues (t49ten de la base
// de l'empresa). La botiga es regeix per aquestes dades: tarifes del botó TARIFA (t49tar), caixers/es (t13ten), tiquet (t49emp, a CONFIGURACIO TICKET).
// Des de la botiga es poden canviar les dades, les despeses, les tarifes i els caixers; el client, la sèrie i la comptabilitat, només a l'Oficina.
require __DIR__ . '/inc/app.php'; require_login();
if (!puede(2)) { header('Location: funciones.php?no=2'); exit; }
$B = directa_oficina() ? base_empresa() : '';
$cod = (int)($_SESSION['tienda_cod'] ?? 0);
if ($B === '' || $cod < 1) { head('Fitxa botiga', 'gestion.php'); echo '<p class="card">Aquesta botiga no treballa directa amb l\'Oficina: la fitxa de la botiga es canvia a l\'Oficina (FACWIN).</p><p><a class="btn sec" href="gestion.php">🚪 SORTIR</a></p>'; foot(); exit; }

const BOT_TXT = ['em_nom' => 30, 'em_dir' => 30, 'em_pob' => 30, 'em_pos' => 5, 'em_pro' => 25, 'em_te1' => 12, 'em_te2' => 12,
                 'em_des1' => 35, 'em_des2' => 35, 'em_des3' => 35, 'em_des4' => 35, 'em_des5' => 35, 'em_des6' => 35];
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo = db();
    try {
        if (!q1("SELECT 1 x FROM `$B`.t49ten WHERE em_cod = ?", [$cod])) throw new RuntimeException('Aquesta botiga no és a l\'Oficina (fitxa Botigues).');
        if (trim((string)($_POST['em_nom'] ?? '')) === '') throw new RuntimeException('Posa el nom.');
        $set = []; $par = [];
        foreach (BOT_TXT as $c => $n) { $v = trim(mb_substr((string)($_POST[$c] ?? ''), 0, $n)); $set[] = "`$c` = ?"; $par[] = $v === '' ? null : $v; }
        for ($i = 1; $i <= 6; $i++) { $v = str_replace(',', '.', trim((string)($_POST["em_imp$i"] ?? ''))); if ($v !== '' && !is_numeric($v)) throw new RuntimeException("Import no vàlid a la despesa $i."); $set[] = "`em_imp$i` = ?"; $par[] = $v === '' ? null : round((float)$v, 2); }
        $p = trim((string)($_POST['em_pant'] ?? '')); $set[] = '`em_pant` = ?'; $par[] = $p === '' ? null : (int)$p;
        $set[] = '`em_mes` = ?'; $par[] = empty($_POST['em_mes']) ? 0 : 1;
        $pdo->beginTransaction();
        ex("UPDATE `$B`.t49ten SET " . implode(', ', $set) . ' WHERE em_cod = ?', array_merge($par, [$cod]));
        // Tarifes (t49tar) i caixers/es (t13ten) de la botiga: es tornen a escriure amb les files que tenen codi
        ex("DELETE FROM `$B`.t49tar WHERE g_tie = ?", [$cod]); $vist = [];
        foreach ((array)($_POST['tar'] ?? []) as $r) { $t = (int)($r['cod'] ?? 0); if ($t < 1 || !empty($r['x']) || isset($vist[$t])) continue; $vist[$t] = 1;
            ex("INSERT INTO `$B`.t49tar (g_cod, g_cli, g_tra, g_tie, g_vis) VALUES (?, ?, ?, ?, ?)", [$t, empty($r['cli']) ? 0 : 1, empty($r['tra']) ? 0 : 1, $cod, empty($r['vis']) ? 0 : 1]); }
        ex("DELETE FROM `$B`.t13ten WHERE g_tie = ?", [$cod]); $vist = [];
        foreach ((array)($_POST['tre'] ?? []) as $r) { $w = (int)($r['cod'] ?? 0); if ($w < 1 || !empty($r['x']) || isset($vist[$w])) continue; $vist[$w] = 1;
            ex("INSERT INTO `$B`.t13ten (g_cod, g_tie) VALUES (?, ?)", [$w, $cod]); }
        $pdo->commit();
        articles_oficina(true);   // les tarifes noves ja a la caixa
        header('Location: gestion.php?ok=botiga'); exit;
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('tpvweb botiga: ' . $e->getMessage()); $err = $e instanceof PDOException ? 'No s\'ha pogut desar (base de dades).' : $e->getMessage(); }
}

$f = q1("SELECT * FROM `$B`.t49ten WHERE em_cod = ?", [$cod]) ?? [];
if ($err) foreach (array_keys(BOT_TXT) as $c) $f[$c] = $_POST[$c] ?? ($f[$c] ?? '');
$op = function (string $sql, array $p = []): array { try { $o = []; foreach (q($sql, $p) as $r) $o[(string)$r['k']] = (string)$r['t']; return $o; } catch (Throwable $e) { error_log('tpvweb botiga: ' . $e->getMessage()); return []; } };
$pantalles = $op("SELECT g_cod k, g_des t FROM `$B`.t15pant ORDER BY g_cod");
$tarifes = $op("SELECT g_cod k, g_des t FROM `$B`.artnomt ORDER BY g_cod");
$treb = $op("SELECT g_cod k, g_des t FROM `$B`.trabajo WHERE g_baja IS NULL ORDER BY g_des");
$filTar = q("SELECT g_cod, g_cli, g_tra, g_vis FROM `$B`.t49tar WHERE g_tie = ? ORDER BY id", [$cod]);
$filTre = q("SELECT g_cod FROM `$B`.t13ten WHERE g_tie = ? ORDER BY id", [$cod]);
$cli = (int)($f['em_cli'] ?? 0) > 0 ? (q1("SELECT cli_raz FROM `$B`.clients WHERE cli_cod = ?", [(int)$f['em_cli']])['cli_raz'] ?? '') : '';
$alm = (int)($f['em_alm'] ?? 0) > 0 ? ($op("SELECT g_cod k, g_des t FROM `$B`.almacen WHERE g_cod = ?", [(int)$f['em_alm']])[(string)(int)$f['em_alm']] ?? '') : '';
$sel = function (string $nom, array $o, $v): string {
    $v = (string)($v ?? ''); $h = '<select name="' . h($nom) . '"><option value=""></option>';
    if ($v !== '' && !isset($o[$v])) $h .= '<option value="' . h($v) . '" selected>' . h($v) . '</option>';
    foreach ($o as $k => $t) $h .= '<option value="' . h($k) . '"' . ((string)$k === $v ? ' selected' : '') . '>' . h($t) . '</option>';
    return $h . '</select>';
};
$v = fn($c) => h((string)($f[$c] ?? ''));

head('Fitxa botiga', 'gestion.php', true, true);
?>
<style>
.fb{max-width:1150px;font:600 15px system-ui,sans-serif}
.fb .g{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:6px 18px}
.fb label{display:flex;flex-direction:column;gap:2px}.fb label.k{flex-direction:row;align-items:center;gap:6px}
.fb input,.fb select{font-size:15px;padding:4px 6px}
.fb fieldset{border:1px solid #bbb;margin:10px 0;padding:6px 12px}.fb legend{font-weight:800}
.fb .ro{color:#333;font-weight:400}.fb .ro b{font-weight:700}
.fb table{border-collapse:collapse}.fb td,.fb th{padding:3px 6px;border-bottom:1px solid #ddd;text-align:left}.fb td.c{text-align:center}
.fb .cols{display:flex;flex-wrap:wrap;gap:20px}
.fb .ko{background:#fde8ea;color:#b00020;padding:6px 10px}
.fb .bt{display:flex;gap:12px;margin:12px 0}.fb .bt button,.fb .bt a{font:700 18px system-ui,sans-serif;padding:12px 22px}
</style>
<form method="post" class="fb" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<?php if ($err) echo '<p class="ko">' . h($err) . '</p>'; ?>
<h2 style="margin:4px 0">Botiga <?= $cod ?></h2>
<div class="g">
  <label>Nom<input name="em_nom" value="<?= $v('em_nom') ?>" maxlength="30" required></label>
  <label>Domicili<input name="em_dir" value="<?= $v('em_dir') ?>" maxlength="30"></label>
  <label>Població<input name="em_pob" value="<?= $v('em_pob') ?>" maxlength="30"></label>
  <label>C.Postal<input name="em_pos" value="<?= $v('em_pos') ?>" maxlength="5" inputmode="numeric" style="width:8ch"></label>
  <label>Provincia<input name="em_pro" value="<?= $v('em_pro') ?>" maxlength="25"></label>
  <label>Tel.<input name="em_te1" value="<?= $v('em_te1') ?>" maxlength="12" inputmode="tel"></label>
  <label>Tel. 2<input name="em_te2" value="<?= $v('em_te2') ?>" maxlength="12" inputmode="tel"></label>
  <label>Pantalla Venta<?= $sel('em_pant', $pantalles, $f['em_pant'] ?? '') ?></label>
  <label class="k"><input type="checkbox" name="em_mes" value="1"<?= !empty($f['em_mes']) ? ' checked' : '' ?>> Taules</label>
</div>
<fieldset class="ro"><legend>Només a l'Oficina</legend>
  Client (devolucions): <b><?= (int)($f['em_cli'] ?? 0) ?: '-' ?></b> <?= h($cli) ?> · Sèrie: <b><?= $v('em_ser') ?: '-' ?></b> · Magatzem: <b><?= h($alm ?: '-') ?></b> ·
  Subcompta Caixa: <b><?= $v('em_cta') ?: '-' ?></b> · Empresa Facwin: <b><?= $v('em_emp') ?: '-' ?></b>
</fieldset>
<div class="cols">
 <fieldset><legend>Tarifa</legend>
  <table><tr><th>Tarifa</th><th>Demanar Client</th><th>Demanar Trab.</th><th>No ensenyar al visor</th><th>Treure</th></tr>
<?php $i = 0; foreach (array_merge($filTar, [[], []]) as $r): ?>
   <tr><td><?= $sel("tar[$i][cod]", $tarifes, $r['g_cod'] ?? '') ?></td>
       <td class="c"><input type="checkbox" name="tar[<?= $i ?>][cli]" value="1"<?= !empty($r['g_cli']) ? ' checked' : '' ?>></td>
       <td class="c"><input type="checkbox" name="tar[<?= $i ?>][tra]" value="1"<?= !empty($r['g_tra']) ? ' checked' : '' ?>></td>
       <td class="c"><input type="checkbox" name="tar[<?= $i ?>][vis]" value="1"<?= !empty($r['g_vis']) ? ' checked' : '' ?>></td>
       <td class="c"><?= $r ? '<input type="checkbox" name="tar[' . $i . '][x]" value="1">' : '' ?></td></tr>
<?php $i++; endforeach; ?>
  </table>
  <p style="font-weight:400;font-size:13px;margin:4px 0">Sense cap tarifa, a la caixa surten totes.</p>
 </fieldset>
 <fieldset><legend>Caixer/a</legend>
  <table><tr><th>Treballadors</th><th>Treure</th></tr>
<?php $i = 0; foreach (array_merge($filTre, [[], []]) as $r): ?>
   <tr><td><?= $sel("tre[$i][cod]", $treb, $r['g_cod'] ?? '') ?></td><td class="c"><?= $r ? '<input type="checkbox" name="tre[' . $i . '][x]" value="1">' : '' ?></td></tr>
<?php $i++; endforeach; ?>
  </table>
  <p style="font-weight:400;font-size:13px;margin:4px 0">A la caixa surten primer aquests i després totes les dependentes de l'empresa.</p>
 </fieldset>
 <fieldset><legend>Despesses</legend>
  <table><tr><th>Descripció</th><th>Import Diari</th></tr>
<?php for ($i = 1; $i <= 6; $i++): ?>
   <tr><td><input name="em_des<?= $i ?>" value="<?= $v("em_des$i") ?>" maxlength="35" style="width:30ch"></td><td><input name="em_imp<?= $i ?>" value="<?= ($f["em_imp$i"] ?? null) === null || $f["em_imp$i"] === '' ? '' : h(number_format((float)$f["em_imp$i"], 2, '.', '')) ?>" inputmode="decimal" style="width:10ch;text-align:right"></td></tr>
<?php endfor; ?>
  </table>
 </fieldset>
</div>
<div class="bt"><button>✔ ACEPTAR</button><a class="btn sec" href="ticketcfg.php">🎫 CONFIGURACIO TICKET</a><a class="btn sec" href="gestion.php">✖ CANCEL·LAR</a></div>
</form>
<?php foot();
