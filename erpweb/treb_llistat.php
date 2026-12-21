<?php
// 2.216 (l'usuari): llistat dels treballadors (Treballadors › Impressió: Pantalla o Impressora) amb la seva presència:
// nom, on són ara (Botiga / Obrador / Oficina, hora d'entrada) i l'horari d'avui (fitxa › TPV › Jornada). Mateixos filtres que la llista.
require __DIR__ . '/inc/app.php';
require_login();
$fil = in_array($_GET['f'] ?? '', ['act', 'tpv', 'ofi', 'ob', 'ext', 'baixa', 'tots'], true) || preg_match('/^b\d{1,5}$/', (string)($_GET['f'] ?? '')) ? (string)$_GET['f'] : 'act';
$bot = $fil[0] === 'b' && $fil !== 'baixa' ? (int)substr($fil, 1) : 0;   // 2.847: els d'una botiga
$cerca = mb_strtolower(trim((string)($_GET['q'] ?? '')));
$noms = ['act' => 'Actius', 'tpv' => 'Botiga', 'ofi' => 'Oficina', 'ob' => 'Obrador', 'ext' => 'Externs', 'baixa' => 'Baixes', 'tots' => 'Tots'];
$avui = date('Y-m-d'); $dia = (int)date('N');   // 1 = dilluns … 7 = diumenge (com la fitxa)
$err = ''; $files = [];
$hm = fn($v) => ($v = trim((string)$v)) === '' ? '' : substr($v, 0, 5);
require_once __DIR__ . '/inc/trebpres.php';
$tbL = $bot ? treb_botigues() : ['noms' => [], 'de' => []]; if ($bot) $noms[$fil] = t('Botiga') . ' ' . $bot . ' ' . ($tbL['noms'][$bot] ?? '');
try {
    $trebs = q('SELECT * FROM trabajo ORDER BY g_des, g_cod');
    $on = treb_on_es();   // on és cadascú ara
    foreach ($trebs as $r) {
        $c = (int)$r['g_cod']; $nom = trim((string)$r['g_des']) ?: '#' . $c;
        $bx = !empty($r['g_baja']) && (string)$r['g_baja'] <= $avui;
        // (l'usuari) Actius = els que treballen ara; Tots = tots els de l'empresa sense els de baixa; Baixes = només els de baixa
        $ok = $fil === 'baixa' ? $bx : !$bx && ($fil === 'tots' || ($bot && isset($tbL['de'][$c][$bot])) || ($fil === 'act' && !empty($on[$c]))
            || ($fil === 'tpv' && !empty($r['g_tpv'])) || ($fil === 'ofi' && !empty($r['g_ofi'])) || ($fil === 'ob' && !empty($r['g_ob'])) || ($fil === 'ext' && (int)($r['g_tra'] ?? 0) === 4));
        if (!$ok) continue;
        if ($cerca !== '' && mb_strpos(mb_strtolower($nom), $cerca) === false && strpos((string)$c, $cerca) !== 0) continue;
        $e = $hm($r["g_jore$dia"] ?? ''); $s = $hm($r["g_jors$dia"] ?? '');
        $files[] = ['c' => $c, 'nom' => $nom, 'bx' => $bx ? date('d/m/Y', strtotime((string)$r['g_baja'])) : '', 'on' => $on[$c] ?? [],
                    'hor' => $e !== '' || $s !== '' ? $e . ' – ' . $s : '', 'h' => (string)($r["g_hor$dia"] ?? '')];
    }
} catch (Throwable $e) { error_log('erpweb treb_llistat: ' . $e->getMessage()); $err = motivo_bd($e); }
$dins = count(array_filter($files, fn($x) => $x['on']));
$titol = t('Treballadors') . ' · ' . t($noms[$fil]) . ($cerca !== '' ? ' · «' . $cerca . '»' : '');
$diesN = ['', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte', 'Diumenge'];
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<title><?= h($titol) ?></title><?= imp_script() ?>
<style>
  body{font:13px Arial,sans-serif;color:#000;background:#e8e4da;margin:0}
  .eines{display:flex;gap:10px;padding:8px 12px;background:#efe9dc;border-bottom:1px solid #c9c3b2}
  .eines a,.eines button{font:700 14px system-ui;color:#000;background:linear-gradient(#fff,#ece6d7);border:2px solid #cfc8b3;border-radius:8px;padding:6px 14px;text-decoration:none;cursor:pointer}
  .full{background:#fff;margin:12px auto;padding:12mm;max-width:270mm;box-shadow:0 1px 4px #0003}
  h1{font-size:18px;margin:0 0 2px}.sub{margin:0 0 10px;color:#333}
  table{width:100%;border-collapse:collapse}
  th{border-top:1px solid #000;border-bottom:1px solid #000;text-align:left;padding:4px;font-size:12px}
  td{padding:4px;border-bottom:1px dotted #bbb;vertical-align:top}
  .n{text-align:right;white-space:nowrap}.dins{font-weight:700}.fora{color:#555}
  @media print{body{background:#fff}.eines{display:none}.full{box-shadow:none;margin:0;padding:0;max-width:none}}
</style></head><body<?= !empty($_GET['imprimir']) && !$err ? ' onload="setTimeout(function(){window.print()},300)"' : '' ?>>
<div class="eines"><a href="treballadors.php">↩ <?= h(t('Tornar')) ?></a><button type="button" onclick="window.print()">🖨️ <?= h(t('Imprimir')) ?></button></div>
<div class="full">
<h1><?= h($titol) ?></h1>
<p class="sub"><?= h(t($diesN[$dia])) . ' ' . date('d/m/Y H:i') ?> · <?= count($files) ?> <?= h(t('treballadors')) ?> · <?= $dins ?> <?= h(t('treballant ara')) ?></p>
<?php if ($err): ?><p><?= h($err) ?></p><?php else: ?>
<table><thead><tr><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Nom')) ?></th><th><?= h(t('On és ara')) ?></th><th><?= h(t('Entrada')) ?></th><th><?= h(t('Horari d\'avui')) ?></th><th class="n"><?= h(t('Hores')) ?></th></tr></thead><tbody>
<?php foreach ($files as $x) {
    $onT = $x['bx'] !== '' ? t('Baixa') . ' ' . $x['bx'] : ($x['on'] ? implode(' / ', array_map(fn($o) => $o[0], $x['on'])) : t('Fora'));
    echo '<tr><td class="n">' . $x['c'] . '</td><td>' . h($x['nom']) . '</td><td class="' . ($x['on'] ? 'dins' : 'fora') . '">' . h($onT) . '</td><td>' . h(implode(' / ', array_filter(array_map(fn($o) => $o[1], $x['on'])))) . '</td><td>' . h($x['hor']) . '</td><td class="n">' . h($x['h']) . '</td></tr>'; }
  if (!$files) echo '<tr><td colspan="6">' . h(t('No hi ha cap treballador.')) . '</td></tr>'; ?>
</tbody></table>
<?php endif; ?>
</div>
</body></html>
