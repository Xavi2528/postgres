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
[$TC, $TL, $NOMDOC] = ($_GET['t'] ?? '') === 'com' ? ['comcab', 'comlin', t('Previsió')] : ['albcab', 'alblin', t('Albarà')];
if (empty($_GET['senzill'])) {
    try {
        require_once __DIR__ . '/inc/imprimir.php';
        $claus = array_values(array_filter(array_map(fn($x) => preg_replace('/[^A-Za-z0-9.]/', '', $x), explode(',', (string)($_GET['ks'] ?? $k)))));   // 2.152: «2025.A123»
        $f = isset($_GET['f']) ? basename(str_replace('\\', '/', (string)$_GET['f'])) : null;
        $r = $claus ? imp_albarans($any, $claus, $f, 'alb', null, $TC, $TL) : null;
        if ($r && $r['pagines']) {
            // 2.876 (l'usuari: «cuando vamos a imprimir un albarán por pantalla, al hacer e-mail ya tendría de escribir el e-mail del cliente»):
            //       surt amb la barra dels llistats (e-mail, Guardar com) i el correu del client ja escrit si tots els albarans són del mateix client
            require_once __DIR__ . '/inc/llistat.php';
            $mails = [];
            foreach ($claus as $kc) {
                [$ac, $kk] = preg_match('/^(\d{4})\.([A-Za-z0-9]+)$/', $kc, $mk) ? [(int)$mk[1], $mk[2]] : [$any, $kc];
                $cc = q1("SELECT c.cli_cod, c.cli_mail FROM `$TC` a JOIN clients c ON c.cli_cod = a.alb_cli WHERE a.`any` = ? AND a.alb_clave = ?", [$ac, $kk]);
                if ($cc) $mails[(int)$cc['cli_cod']] = trim((string)$cc['cli_mail']);
            }
            if (count($mails) === 1 && filter_var(reset($mails), FILTER_VALIDATE_EMAIL)) $GLOBALS['LLISTAT_MAIL'] = reset($mails);
            llistat_sortida($r['pagines'], $NOMDOC . ' ' . implode(', ', $claus), '', (float)$r['ample'], (float)$r['alt']); exit;
        }
        if ($r && $r['falten']) $avisMotor = t('Falta pujar el format') . ': ' . implode(', ', $r['falten']) . ' (' . t('Utilitats > Pujar formats d\'impressió') . ')';
    } catch (Throwable $e) { error_log('erpweb motor impressio: ' . $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine()); $avisMotor = t('Error del motor d\'impressió') . ': ' . $e->getMessage(); }
}
// 2.168 (l'usuari: «he enviado tres albaranes y solo ha hecho el primero»; «el salto de página no»): l'albarà senzill (sense format) fa
// TOTS els albarans demanats (?ks=), cadascun a pàgina nova; si les línies no caben en un full, «Suma i segueix» a baix, i al full següent
// la capçalera de l'albarà i «Suma anterior».
$docs = []; $err = '';
try {
    $claus = $k !== '' ? [$k] : array_values(array_filter(array_map('trim', explode(',', (string)($_GET['ks'] ?? '')))));
    $emp = ficha_empresa();
    foreach ($claus as $k0) {
        $anyD = $any; $kd = $k0;
        if (preg_match('/^(\d{4})\.([A-Za-z0-9]+)$/', $k0, $mk)) { $anyD = (int)$mk[1]; $kd = $mk[2]; } else $kd = (string)preg_replace('/[^A-Za-z0-9]/', '', $k0);
        $cab = q1("SELECT * FROM `$TC` WHERE `any` = ? AND alb_clave = ?", [$anyD, $kd]);
        if (!$cab) continue;
        $docs[] = ['cab' => $cab, 'lin' => q("SELECT * FROM `$TL` WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", [$anyD, $kd]),
                   'cli' => q1('SELECT * FROM clients WHERE cli_cod = ?', [(int)$cab['alb_cli']])];
    }
    if (!$docs) $err = t('Aquest albarà no existeix.');
} catch (Throwable $e) { error_log('erpweb albara_imp: ' . $e->getMessage()); $err = motivo_bd($e); }
$m = fn($x, $d = 2) => number_format((float)$x, $d, ',', '.');
$q = fn($x) => rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ',');
const ALB_PER_FULL = 34;    // línies en un full que continua
const ALB_AL_DARRER = 28;   // línies al darrer full (hi van els totals)
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<title><?= h($NOMDOC . ' ' . implode(', ', array_map(fn($d) => $d['cab']['alb_serie'] . '-' . $d['cab']['alb_num'], $docs))) ?></title><?= imp_script() ?>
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
  tr.seg td{border-top:1px solid #000;border-bottom:0;font-style:italic;font-weight:700;padding-top:4px}
  tr.ant td{font-style:italic;font-weight:700;border-bottom:1px solid #000}
  .pag{text-align:right;font-size:10px;color:#444;margin-top:4px}
  @media print{body{background:#fff}.full{box-shadow:none;margin:0;width:auto;min-height:0;padding:0;break-after:page}.full:last-of-type{break-after:auto}.eines{display:none}}
</style></head><body<?= !empty($_GET['imprimir']) && !$err ? ' onload="setTimeout(function(){window.print()},300)"' : '' ?>>
<?php if ($err): ?><div class="full"><p><?= h($err) ?></p></div>
<?php else: ?>
<div class="eines"><button type="button" onclick="window.print()"><?= h(t('Imprimir')) ?></button><?php if ($avisMotor): ?><span style="color:#ffd27a;margin-left:14px;font:13px Arial"><?= h($avisMotor) ?></span><?php endif; ?></div>
<?php foreach ($docs as $D): $cab = $D['cab']; $cli = $D['cli'];
    // fulls: els que continuen porten ALB_PER_FULL línies; el darrer, com a molt ALB_AL_DARRER (hi van els totals)
    $fulls = []; $resta = $D['lin'];
    while (count($resta) > ALB_AL_DARRER) { $n = min(ALB_PER_FULL, count($resta)); if ($n === count($resta)) $n = count($resta) - 1; $fulls[] = array_splice($resta, 0, $n); }
    $fulls[] = $resta; $nf = count($fulls); $suma = 0.0;
    foreach ($fulls as $ix => $ls): ?>
<div class="full">
  <div class="cap">
    <div class="emp"><b><?= h($emp['em_nom'] ?? '') ?></b><br><?= h($emp['em_dir'] ?? '') ?><br><?= h($emp['em_pob'] ?? '') ?><br>NIF <?= h($emp['em_dni'] ?? '') ?><?= !empty($emp['em_te1']) ? '<br>Tel. ' . h($emp['em_te1']) : '' ?></div>
    <div class="cli"><b><?= h($cli['cli_raz'] ?? '') ?></b><br><?= h($cli['cli_nom'] ?? '') ?><br><?= h($cli['cli_dom'] ?? '') ?><br><?= h(trim(($cli['cli_cpo'] ?? '') . ' ' . ($cli['cli_pob'] ?? ''))) ?><?= !empty($cli['cli_dni']) ? '<br>NIF ' . h($cli['cli_dni']) : '' ?></div>
  </div>
  <div class="doc">
    <div><small><?= h($NOMDOC) ?></small><b><?= h($cab['alb_serie'] . '-' . $cab['alb_num']) ?></b></div>
    <div><small><?= h(t('Data')) ?></small><?= h(date('d/m/Y', strtotime((string)$cab['alb_fec']))) ?></div>
    <div><small><?= h(t('Client')) ?></small><?= h($cab['alb_cli']) ?></div>
    <div><small><?= h(t('Viatge')) ?></small><?= h($cab['alb_via'] ?? '') ?></div>
    <?php if (!empty($cab['alb_ref'])): ?><div><small><?= h(t('Referència')) ?></small><?= h($cab['alb_ref']) ?></div><?php endif; ?>
  </div>
  <table><thead><tr><th><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><th class="n"><?= h(t('Devol.')) ?></th>
    <th class="n"><?= h(t('Preu')) ?></th><th class="n"><?= h(t('Dte')) ?></th><th class="n"><?= h(t('Iva')) ?></th><th class="n"><?= h(t('Import')) ?></th></tr></thead><tbody>
  <?php if ($ix > 0): ?><tr class="ant"><td colspan="7"><?= h(t('Suma anterior')) ?></td><td class="n"><?= h($m($suma)) ?></td></tr><?php endif; ?>
  <?php foreach ($ls as $l): $suma += (float)$l['lin_imp']; ?>
    <tr><td><?= h($l['lin_art']) ?></td><td><?= h($l['lin_des']) ?><?= ($l['lin_enc'] ?? '') === 'S' ? ' <b>(ENC)</b>' : '' ?></td><td class="n"><?= h($q($l['lin_can'])) ?></td><td class="n"><?= (float)$l['lin_dev'] ? h($q($l['lin_dev'])) : '' ?></td>
      <td class="n"><?= h($m($l['lin_pre'])) ?></td><td class="n"><?= (float)$l['lin_dto'] ? h($m($l['lin_dto'])) : '' ?></td><td class="n"><?= h((float)$l['lin_iva']) ?>%</td><td class="n"><?= h($m($l['lin_imp'])) ?></td></tr>
  <?php endforeach; ?>
  <?php if ($ix < $nf - 1): ?><tr class="seg"><td colspan="7"><?= h(t('Suma i segueix')) ?> ...</td><td class="n"><?= h($m($suma)) ?></td></tr><?php endif; ?>
  </tbody></table>
  <?php if ($ix === $nf - 1): ?>
  <div class="tot"><table><tr><th><?= h(t('Base Imp.')) ?></th><th><?= h(t('I.V.A.')) ?></th><th><?= h(t('Quota')) ?></th></tr>
  <?php for ($j = 1; $j <= 3; $j++) if ((float)($cab["alb_bru$j"] ?? 0) != 0): ?>
    <tr><td class="n"><?= h($m($cab["alb_bim$j"])) ?></td><td class="n"><?= h((float)$cab["alb_tiva$j"]) ?>%</td><td class="n"><?= h($m($cab["alb_iva$j"])) ?></td></tr>
  <?php endif; ?>
    <?php if ((float)($cab['alb_des'] ?? 0)): ?><tr><td colspan="2"><?= h(t('Descompte')) ?></td><td class="n">-<?= h($m($cab['alb_des'])) ?></td></tr><?php endif; ?>
    <tr><td colspan="2" class="gran"><?= h(t('Total')) ?></td><td class="n gran"><?= h($m($cab['alb_pts'])) ?> €</td></tr></table></div>
  <?php endif; ?>
  <?php if ($nf > 1): ?><p class="pag"><?= h(t('Full')) ?> <?= $ix + 1 ?> / <?= $nf ?></p><?php endif; ?>
</div>
<?php endforeach; endforeach; ?>
<?php endif; ?>
</body></html>
