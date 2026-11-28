<?php
// Impressió de l'albarà (s'obre al visor; botó Imprimir o Ctrl+P; també es pot desar com a PDF des de la impressió del navegador).
require __DIR__ . '/inc/app.php';
require_login();
$any = any_actual();
$k = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? ''));
// Amb els formats de FACWIN (.QR2): el de cada client i les seves còpies. ?ks=A1,A2,... = uns quants albarans en un sol treball;
// ?f=NOM.QR2 = provar un format concret. Si el format no s'ha pujat, es fa servir la impressió senzilla de sota.
$avisMotor = '';
// 2.151: ?t=com = comandes de venda (comcab/comlin, amb el format d'albarà del client)
[$TC, $TL, $NOMDOC] = ($_GET['t'] ?? '') === 'com' ? ['comcab', 'comlin', t('Comanda')] : ['albcab', 'alblin', t('Albarà')];
if (empty($_GET['senzill'])) {
    try {
        require_once __DIR__ . '/inc/imprimir.php';
        $claus = array_values(array_filter(array_map(fn($x) => preg_replace('/[^A-Za-z0-9.]/', '', $x), explode(',', (string)($_GET['ks'] ?? $k)))));   // 2.152: «2025.A123»
        $f = isset($_GET['f']) ? basename(str_replace('\\', '/', (string)$_GET['f'])) : null;
        $r = $claus ? imp_albarans($any, $claus, $f, 'alb', null, $TC, $TL) : null;
        if ($r && $r['pagines']) { echo qr2_pagina($r, $NOMDOC . ' ' . implode(', ', $claus)); exit; }
        if ($r && $r['falten']) $avisMotor = t('Falta pujar el format') . ': ' . implode(', ', $r['falten']) . ' (' . t('Utilitats > Pujar formats d\'impressió') . ')';
    } catch (Throwable $e) { error_log('erpweb motor impressio: ' . $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine()); $avisMotor = t('Error del motor d\'impressió') . ': ' . $e->getMessage(); }
}
$cab = null; $lin = []; $cli = null; $emp = null; $err = '';
try {
    if ($k === '' && !empty($_GET['ks'])) {   // sense format: el primer
        $k0 = explode(',', (string)$_GET['ks'])[0];
        if (preg_match('/^(\d{4})\.([A-Za-z0-9]+)$/', $k0, $mk)) { $any = (int)$mk[1]; $k = $mk[2]; } else $k = (string)preg_replace('/[^A-Za-z0-9]/', '', $k0);
    }
    $cab = q1("SELECT * FROM `$TC` WHERE `any` = ? AND alb_clave = ?", [$any, $k]);
    if ($cab) {
        $lin = q("SELECT * FROM `$TL` WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", [$any, $k]);
        $cli = q1('SELECT * FROM clients WHERE cli_cod = ?', [(int)$cab['alb_cli']]);
        $emp = ficha_empresa();
    } else $err = t('Aquest albarà no existeix.');
} catch (Throwable $e) { error_log('erpweb albara_imp: ' . $e->getMessage()); $err = motivo_bd($e); }
$m = fn($x, $d = 2) => number_format((float)$x, $d, ',', '.');
$q = fn($x) => rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ',');
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<title><?= h(t('Albarà') . ' ' . ($cab ? $cab['alb_serie'] . '-' . $cab['alb_num'] : '')) ?></title><?= imp_script() ?>
<style>
  @page{size:A4;margin:12mm}
  body{font:12px/1.35 Arial,Helvetica,sans-serif;color:#000;margin:0;background:#525659}
  .full{background:#fff;width:186mm;min-height:270mm;margin:10px auto;padding:12mm;box-sizing:border-box;box-shadow:0 2px 10px rgba(0,0,0,.4)}
  .eines{position:sticky;top:0;text-align:center;padding:6px;background:#3c3f43}
  .eines button{font:14px Arial;padding:6px 18px;cursor:pointer}
  .cap{display:flex;justify-content:space-between;gap:20px;margin-bottom:10px}
  .emp b{font-size:16px}
  .cli{border:1px solid #000;padding:6px 10px;min-width:80mm}
  .doc{display:flex;gap:0;margin:8px 0;border:1px solid #000}
  .doc div{flex:1;padding:4px 8px;border-right:1px solid #000}.doc div:last-child{border:0}
  .doc small{display:block;color:#444}
  table{width:100%;border-collapse:collapse}
  th{border-top:1px solid #000;border-bottom:1px solid #000;text-align:left;padding:3px 4px;font-size:11px}
  td{padding:2px 4px;border-bottom:1px dotted #bbb}
  .n{text-align:right;white-space:nowrap}
  .tot{display:flex;justify-content:flex-end;gap:0;margin-top:10px}
  .tot table{width:auto}.tot th,.tot td{border:1px solid #000;padding:3px 8px}
  .gran{font-size:16px;font-weight:700}
  @media print{body{background:#fff}.full{box-shadow:none;margin:0;width:auto;min-height:0;padding:0}.eines{display:none}}
</style></head><body<?= !empty($_GET['imprimir']) && !$err ? ' onload="setTimeout(function(){window.print()},300)"' : '' ?>>
<?php if ($err): ?><div class="full"><p><?= h($err) ?></p></div>
<?php else: ?>
<div class="eines"><button type="button" onclick="window.print()"><?= h(t('Imprimir')) ?></button><?php if ($avisMotor): ?><span style="color:#ffd27a;margin-left:14px;font:13px Arial"><?= h($avisMotor) ?></span><?php endif; ?></div>
<div class="full">
  <div class="cap">
    <div class="emp"><b><?= h($emp['em_nom'] ?? '') ?></b><br><?= h($emp['em_dir'] ?? '') ?><br><?= h($emp['em_pob'] ?? '') ?><br>NIF <?= h($emp['em_dni'] ?? '') ?><?= !empty($emp['em_te1']) ? '<br>Tel. ' . h($emp['em_te1']) : '' ?></div>
    <div class="cli"><b><?= h($cli['cli_raz'] ?? '') ?></b><br><?= h($cli['cli_nom'] ?? '') ?><br><?= h($cli['cli_dom'] ?? '') ?><br><?= h(trim(($cli['cli_cpo'] ?? '') . ' ' . ($cli['cli_pob'] ?? ''))) ?><?= !empty($cli['cli_dni']) ? '<br>NIF ' . h($cli['cli_dni']) : '' ?></div>
  </div>
  <div class="doc">
    <div><small><?= h(t('Albarà')) ?></small><b><?= h($cab['alb_serie'] . '-' . $cab['alb_num']) ?></b></div>
    <div><small><?= h(t('Data')) ?></small><?= h(date('d/m/Y', strtotime((string)$cab['alb_fec']))) ?></div>
    <div><small><?= h(t('Client')) ?></small><?= h($cab['alb_cli']) ?></div>
    <div><small><?= h(t('Viatge')) ?></small><?= h($cab['alb_via'] ?? '') ?></div>
    <?php if (!empty($cab['alb_ref'])): ?><div><small><?= h(t('Referència')) ?></small><?= h($cab['alb_ref']) ?></div><?php endif; ?>
  </div>
  <table><thead><tr><th><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><th class="n"><?= h(t('Devol.')) ?></th>
    <th class="n"><?= h(t('Preu')) ?></th><th class="n"><?= h(t('Dte')) ?></th><th class="n"><?= h(t('Iva')) ?></th><th class="n"><?= h(t('Import')) ?></th></tr></thead><tbody>
  <?php foreach ($lin as $l): ?>
    <tr><td><?= h($l['lin_art']) ?></td><td><?= h($l['lin_des']) ?></td><td class="n"><?= h($q($l['lin_can'])) ?></td><td class="n"><?= (float)$l['lin_dev'] ? h($q($l['lin_dev'])) : '' ?></td>
      <td class="n"><?= h($m($l['lin_pre'])) ?></td><td class="n"><?= (float)$l['lin_dto'] ? h($m($l['lin_dto'])) : '' ?></td><td class="n"><?= h((float)$l['lin_iva']) ?>%</td><td class="n"><?= h($m($l['lin_imp'])) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <div class="tot"><table><tr><th><?= h(t('Base Imp.')) ?></th><th><?= h(t('I.V.A.')) ?></th><th><?= h(t('Quota')) ?></th></tr>
  <?php for ($j = 1; $j <= 3; $j++) if ((float)($cab["alb_bru$j"] ?? 0) != 0): ?>
    <tr><td class="n"><?= h($m($cab["alb_bim$j"])) ?></td><td class="n"><?= h((float)$cab["alb_tiva$j"]) ?>%</td><td class="n"><?= h($m($cab["alb_iva$j"])) ?></td></tr>
  <?php endif; ?>
    <?php if ((float)($cab['alb_des'] ?? 0)): ?><tr><td colspan="2"><?= h(t('Descompte')) ?></td><td class="n">-<?= h($m($cab['alb_des'])) ?></td></tr><?php endif; ?>
    <tr><td colspan="2" class="gran"><?= h(t('Total')) ?></td><td class="n gran"><?= h($m($cab['alb_pts'])) ?> €</td></tr></table></div>
</div>
<?php endif; ?>
</body></html>
