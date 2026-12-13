<?php
// 2.232 (l'usuari): impressora de Treballadors: «de treballador a treballador», Fitxa (un full per treballador) o Llistat (una línia cadascun),
// per pantalla o per impressora. No surten les claus ni les contrasenyes.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$g = $_GET;
$des = max(0, (int)($g['des'] ?? 0)); $fin = (int)($g['fin'] ?? 0); if ($fin <= 0) $fin = PHP_INT_MAX; if ($fin < $des) [$des, $fin] = [$fin, $des];
$tip = ($g['tip'] ?? '') === 'fitxa' ? 'fitxa' : 'llistat'; $nomesAlta = !empty($g['alta']);
$err = ''; $rs = [];
try {
    $rs = q('SELECT * FROM trabajo WHERE g_cod BETWEEN ? AND ?' . ($nomesAlta ? ' AND (g_baja IS NULL OR g_baja > CURDATE())' : '') . ' ORDER BY g_cod', [$des, min($fin, 2147483647)]);
} catch (Throwable $e) { error_log('erpweb treb_imp: ' . $e->getMessage()); $err = motivo_bd($e); }
$botigues = []; try { $botigues = f_opciones('t49ten', 'em_cod', 'em_nom'); } catch (Throwable $e) {}
$centres = []; try { $centres = f_opciones('gcentro'); } catch (Throwable $e) {}
$emp = ficha_empresa() ?? [];
$tipus = ['1' => 'Caixer/a', '2' => 'Encarregat/da', '3' => 'Altres', '4' => 'Extern'];
$dies = ['Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte', 'Diumenge'];
$d = fn($v) => !empty($v) ? date('d/m/Y', strtotime((string)$v)) : '';
$s = fn($v) => trim((string)($v ?? ''));
$llocs = fn($r) => implode(', ', array_filter([!empty($r['g_tpv']) ? t('Tenda') : '', !empty($r['g_ob']) ? t('Obrador') : '', !empty($r['g_ofi']) ? t('Oficina') : '', (int)($r['g_tra'] ?? 0) === 4 ? t('Extern') : '']));
$titol = t('Treballadors') . ' · ' . t($tip === 'fitxa' ? 'Fitxes' : 'Llistat');
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<title><?= h($titol) ?></title><?= imp_script() ?>
<style>
  body{font:12px Arial,sans-serif;color:#000;background:#e8e4da;margin:0}
  .eines{padding:8px 12px;background:#efe9dc;border-bottom:1px solid #c9c3b2}
  .eines button{font:700 14px system-ui;color:#000;background:linear-gradient(#fff,#ece6d7);border:2px solid #cfc8b3;border-radius:8px;padding:6px 14px;cursor:pointer}
  .full{background:#fff;margin:12px auto;padding:12mm;width:186mm;box-shadow:0 1px 4px #0003;box-sizing:content-box}
  .full.ample{width:273mm}
  h1{font-size:16px;margin:0 0 4px}.sub{margin:0 0 10px;color:#333}
  table{width:100%;border-collapse:collapse}
  th{border-bottom:1px solid #000;border-top:1px solid #000;text-align:left;padding:3px 4px;font-size:11px}
  td{padding:3px 4px;border-bottom:1px dotted #bbb;vertical-align:top}
  .n{text-align:right;white-space:nowrap}
  .cap{display:flex;gap:14px;align-items:flex-start;border-bottom:2px solid #000;padding-bottom:6px;margin-bottom:8px}
  .cap img{width:90px;height:115px;object-fit:cover;border:1px solid #999}
  .cap h2{margin:0;font-size:18px}
  .quadres{display:grid;grid-template-columns:1fr 1fr;gap:8px 16px}
  fieldset{border:1px solid #999;margin:0;padding:4px 8px}legend{font-weight:700;font-size:11px}
  dl{display:grid;grid-template-columns:9em 1fr;gap:2px 8px;margin:0}dt{color:#333}dd{margin:0;font-weight:600}
  .jor td,.jor th{text-align:center;border:1px solid #999}
  @media print{body{background:#fff}.eines{display:none}.full{box-shadow:none;margin:0;padding:0;width:auto}.full.salt{break-after:page}.full:last-of-type{break-after:auto}}
</style></head><body<?= !empty($g['imprimir']) && !$err ? ' onload="setTimeout(function(){window.print()},300)"' : '' ?>>
<div class="eines"><button type="button" onclick="window.print()">🖨️ <?= h(t('Imprimir')) ?></button></div>
<?php if ($err): ?><div class="full"><p><?= h($err) ?></p></div>
<?php elseif (!$rs): ?><div class="full"><p><?= h(t('No hi ha cap treballador entre aquests codis.')) ?></p></div>
<?php elseif ($tip === 'llistat'): ?>
<div class="full ample">
 <h1><?= h($titol) ?></h1><p class="sub"><?= h(trim((string)($emp['em_nom'] ?? ''))) ?> · <?= count($rs) ?> <?= h(t('treballadors')) ?> · <?= date('d/m/Y H:i') ?></p>
 <table><thead><tr><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Nom')) ?></th><th><?= h(t('DNI')) ?></th><th><?= h(t('Categoria')) ?></th><th><?= h(t('On treballa')) ?></th><th><?= h(t('Telèfon')) ?></th><th><?= h(t('Població')) ?></th><th><?= h(t('Alta')) ?></th><th><?= h(t('Baixa')) ?></th></tr></thead><tbody>
 <?php foreach ($rs as $r) echo '<tr><td class="n">' . (int)$r['g_cod'] . '</td><td>' . h($s($r['g_des1'] ?? '') ?: $s($r['g_des'])) . '</td><td>' . h($s($r['g_dni'] ?? '')) . '</td><td>' . h($s($r['g_cat'] ?? '')) . '</td><td>' . h($llocs($r)) . '</td><td>' . h($s($r['g_te1'] ?? '')) . '</td><td>' . h($s($r['g_pob'] ?? '')) . '</td><td>' . h($d($r['g_alta'] ?? '')) . '</td><td>' . h($d($r['g_baja'] ?? '')) . '</td></tr>'; ?>
 </tbody></table>
</div>
<?php else: foreach ($rs as $r): $c = (int)$r['g_cod']; ?>
<div class="full salt">
 <div class="cap"><?= is_file(treb_foto($c)) ? '<img src="foto_treb.php?c=' . $c . '" alt="">' : '' ?>
  <div><h2><?= $c ?> · <?= h($s($r['g_des'])) ?></h2><div><?= h($s($r['g_des1'] ?? '')) ?></div><div><?= h($llocs($r)) ?></div>
  <div><?= h(t('Alta')) ?>: <b><?= h($d($r['g_alta'] ?? '')) ?></b><?= !empty($r['g_baja']) ? ' · ' . h(t('Baixa')) . ': <b>' . h($d($r['g_baja'])) . '</b>' : '' ?></div></div></div>
 <div class="quadres">
  <fieldset><legend><?= h(t('Persona')) ?></legend><dl><dt><?= h(t('DNI')) ?></dt><dd><?= h($s($r['g_dni'] ?? '')) ?></dd><dt><?= h(t('Categoria')) ?></dt><dd><?= h($s($r['g_cat'] ?? '')) ?></dd>
   <dt><?= h(t('Tipus')) ?></dt><dd><?= h(t($tipus[(string)($r['g_tra'] ?? '')] ?? '')) ?></dd><dt><?= h(t('Targeta RFID')) ?></dt><dd><?= $s($r['g_rfid'] ?? '') !== '' ? h(t('Sí')) : '' ?></dd></dl></fieldset>
  <fieldset><legend><?= h(t('Adreça i contacte')) ?></legend><dl><dt><?= h(t('Domicili')) ?></dt><dd><?= h($s($r['g_dom'] ?? '')) ?></dd><dt><?= h(t('Població')) ?></dt><dd><?= h(trim($s($r['g_cpo'] ?? '') . ' ' . $s($r['g_pob'] ?? ''))) ?></dd>
   <dt><?= h(t('Telèfon')) ?></dt><dd><?= h(implode(' · ', array_filter([$s($r['g_te1'] ?? ''), $s($r['g_te2'] ?? '')]))) ?></dd><dt><?= h(t('E-Mail')) ?></dt><dd><?= h($s($r['g_mail'] ?? '') ?: $s($r['g_mail1'] ?? '')) ?></dd></dl></fieldset>
  <fieldset><legend><?= h(t('Empresa')) ?></legend><dl><dt><?= h(t('Botiga')) ?></dt><dd><?= h($botigues[$r['g_cenc'] ?? ''] ?? $s($r['g_cenc'] ?? '')) ?></dd><dt><?= h(t('Centre Cost')) ?></dt><dd><?= h($centres[$r['g_cen'] ?? ''] ?? $s($r['g_cen'] ?? '')) ?></dd>
   <dt><?= h(t('IBAN')) ?></dt><dd><?= h($s($r['g_iban'] ?? '')) ?></dd><dt><?= h(t('Preu hora extra')) ?></dt><dd><?= h($s($r['g_preu'] ?? '')) ?></dd></dl></fieldset>
  <fieldset><legend><?= h(t('Comentaris')) ?></legend><div><?= h($s($r['g_com1'] ?? '')) ?></div><div><?= h($s($r['g_com2'] ?? '')) ?></div></fieldset>
 </div>
 <fieldset style="margin-top:8px"><legend><?= h(t('Jornada')) ?></legend><table class="jor"><thead><tr><th></th><?php foreach ($dies as $dd) echo '<th>' . h(t($dd)) . '</th>'; ?></tr></thead><tbody>
  <tr><th><?= h(t('Hores')) ?></th><?php for ($i = 1; $i <= 7; $i++) echo '<td>' . h($s($r["g_hor$i"] ?? '')) . '</td>'; ?></tr>
  <tr><th><?= h(t('Entrada')) ?></th><?php for ($i = 1; $i <= 7; $i++) echo '<td>' . h(substr($s($r["g_jore$i"] ?? ''), 0, 5)) . '</td>'; ?></tr>
  <tr><th><?= h(t('Sortida')) ?></th><?php for ($i = 1; $i <= 7; $i++) echo '<td>' . h(substr($s($r["g_jors$i"] ?? ''), 0, 5)) . '</td>'; ?></tr></tbody></table></fieldset>
 <p class="sub" style="margin-top:8px;font-size:10px"><?= h(trim((string)($emp['em_nom'] ?? ''))) ?> · <?= h(t('Imprès el')) ?> <?= date('d/m/Y H:i') ?></p>
</div>
<?php endforeach; endif; ?>
</body></html>
