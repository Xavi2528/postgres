<?php
// 2.219 (l'usuari): Llibre registre de jornada (impressió / pantalla). Un full per treballador: dades de l'empresa i del treballador,
// cada dia amb les entrades i sortides, les hores, el lloc o el concepte, el total, i les signatures.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$g = $_GET;
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-01');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : date('Y-m-t');
if ($fin < $des) [$des, $fin] = [$fin, $des];
if ((strtotime($fin) - strtotime($des)) > 400 * 86400) $fin = date('Y-m-d', strtotime($des . ' +1 year -1 day'));   // com a molt un any
$treb = (int)($g['treb'] ?? 0); $actius = !empty($g['actius']); $buits = !empty($g['buits']); $totsDies = !empty($g['dies']); $salt = !empty($g['salt']);
$err = ''; $fulls = [];
$hm = fn($v) => ($v = trim((string)$v)) === '' ? '' : substr($v, 0, 5);
$min = function ($e, $s) { $e = trim((string)$e); $s = trim((string)$s); if ($e === '' || $s === '') return null;
    $a = strtotime('2000-01-01 ' . $e); $b = strtotime('2000-01-01 ' . $s); if ($a === false || $b === false) return null;
    if ($b < $a) $b += 86400; return (int)round(($b - $a) / 60); };   // sortida l'endemà (torn de nit)
$hhmm = fn($m) => $m === null ? '' : intdiv($m, 60) . ':' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT);
try {
    $emp = ficha_empresa() ?? [];
    $botigues = []; try { $botigues = f_opciones('t49ten', 'em_cod', 'em_nom'); } catch (Throwable $e) {}
    $concs = []; try { foreach (q('SELECT g_cod, g_des FROM gjornada') as $x) $concs[(int)$x['g_cod']] = trim((string)$x['g_des']); } catch (Throwable $e) {}
    $w = 'g_fec BETWEEN ? AND ?'; $p = [$des, $fin]; if ($treb) { $w .= ' AND g_cod = ?'; $p[] = $treb; }
    $dies = [];   // [g_cod][data][] = [entrada, sortida, lloc]
    try { foreach (q("SELECT tienda, g_cod, g_fec, g_hore, g_hors FROM t60pres WHERE $w ORDER BY g_fec, g_hore", $p) as $x) { $t = (int)$x['tienda'];
        $dies[(int)$x['g_cod']][(string)$x['g_fec']][] = [$x['g_hore'], $x['g_hors'], t('Botiga') . ' ' . $t . (isset($botigues[$t]) ? ' · ' . $botigues[$t] : '')]; } } catch (Throwable $e) {}
    try { foreach (q("SELECT g_cod, g_fec, g_hore, g_hors FROM jornadap WHERE $w ORDER BY g_fec, g_hore", $p) as $x)
        $dies[(int)$x['g_cod']][(string)$x['g_fec']][] = [$x['g_hore'], $x['g_hors'], t('Obrador') . ' / ' . t('Oficina')]; } catch (Throwable $e) {}
    // la jornada entrada a mà (amb concepte): només els dies que no tenen cap fitxatge
    try { foreach (q("SELECT g_cod, g_fec, g_hore, g_hors, g_hore1, g_hors1, g_tie, g_tip, g_com1 FROM jornada WHERE $w ORDER BY g_fec", $p) as $x) {
        $c = (int)$x['g_cod']; $d = (string)$x['g_fec']; if (!empty($dies[$c][$d])) continue;
        $lloc = trim(($concs[(int)$x['g_tip']] ?? '') . (trim((string)$x['g_com1']) !== '' ? ' · ' . trim((string)$x['g_com1']) : ''));
        if (!empty($x['g_hore']) || !empty($x['g_hors'])) $dies[$c][$d][] = [$x['g_hore'], $x['g_hors'], $lloc];
        if (!empty($x['g_hore1']) || !empty($x['g_hors1'])) $dies[$c][$d][] = [$x['g_hore1'], $x['g_hors1'], $lloc];
        if (empty($dies[$c][$d])) $dies[$c][$d][] = ['', '', $lloc]; } } catch (Throwable $e) {}
    // qui encara és dins (entrada sense sortida, avui): també surt
    $ws = $treb ? ' AND g_cod = ' . $treb : '';
    foreach (q("SELECT * FROM trabajo WHERE 1=1$ws ORDER BY g_des, g_cod") as $r) {
        $c = (int)$r['g_cod']; $bx = !empty($r['g_baja']) && (string)$r['g_baja'] < $des;
        if ($actius && $bx && empty($dies[$c])) continue;
        if (empty($dies[$c]) && !$buits) continue;
        $fulls[] = ['t' => $r, 'd' => $dies[$c] ?? []];
    }
} catch (Throwable $e) { error_log('erpweb registre_jornada_imp: ' . $e->getMessage()); $err = motivo_bd($e); }
$nomsDia = ['', 'Dl', 'Dt', 'Dc', 'Dj', 'Dv', 'Ds', 'Dg'];
$periode = date('d/m/Y', strtotime($des)) . ' – ' . date('d/m/Y', strtotime($fin));
$mesos = ['', 'Gener', 'Febrer', 'Març', 'Abril', 'Maig', 'Juny', 'Juliol', 'Agost', 'Setembre', 'Octubre', 'Novembre', 'Desembre'];
if (substr($des, 0, 7) === substr($fin, 0, 7) && substr($des, 8) === '01' && $fin === date('Y-m-t', strtotime($des))) $periode = t($mesos[(int)substr($des, 5, 2)]) . ' ' . substr($des, 0, 4);
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<title><?= h(t('Llibre registre de jornada') . ' · ' . $periode) ?></title><?= imp_script() ?>
<style>
  body{font:12px Arial,sans-serif;color:#000;background:#e8e4da;margin:0}
  .eines{padding:8px 12px;background:#efe9dc;border-bottom:1px solid #c9c3b2}
  .eines button{font:700 14px system-ui;color:#000;background:linear-gradient(#fff,#ece6d7);border:2px solid #cfc8b3;border-radius:8px;padding:6px 14px;cursor:pointer}
  .full{background:#fff;margin:12px auto;padding:12mm;width:186mm;box-shadow:0 1px 4px #0003;box-sizing:content-box}
  h1{font-size:16px;margin:0 0 6px;text-align:center;text-transform:uppercase;letter-spacing:.5px}
  .cap{display:flex;gap:0;border:1px solid #000;margin-bottom:8px}.cap div{flex:1;padding:5px 8px}.cap div+div{border-left:1px solid #000}
  .cap small{display:block;color:#333;font-size:10px;text-transform:uppercase}
  table{width:100%;border-collapse:collapse}
  th{border:1px solid #000;padding:3px 4px;font-size:11px;background:#eee}
  td{border:1px solid #888;padding:2px 4px;height:15px}
  .n{text-align:right;white-space:nowrap}.c{text-align:center;white-space:nowrap}
  tr.fest td{background:#f4f4f4}
  tfoot td{font-weight:700;border:1px solid #000}
  .signa{display:flex;gap:30px;margin-top:18px}.signa div{flex:1;border-top:1px solid #000;padding-top:4px;height:55px}
  .peu{font-size:9.5px;color:#333;margin-top:6px}
  @media print{body{background:#fff}.eines{display:none}.full{box-shadow:none;margin:0;padding:0;width:auto}.full.salt{break-after:page}.full:last-of-type{break-after:auto}}
</style></head><body<?= !empty($g['imprimir']) && !$err ? ' onload="setTimeout(function(){window.print()},300)"' : '' ?>>
<div class="eines"><button type="button" onclick="window.print()">🖨️ <?= h(t('Imprimir')) ?></button></div>
<?php if ($err): ?><div class="full"><p><?= h($err) ?></p></div>
<?php elseif (!$fulls): ?><div class="full"><p><?= h(t('No hi ha cap jornada en aquest període.')) ?></p></div>
<?php else: foreach ($fulls as $F): $T = $F['t']; $tot = 0; ?>
<div class="full<?= $salt ? ' salt' : '' ?>">
 <h1><?= h(t('Registre diari de jornada')) ?></h1>
 <div class="cap">
  <div><small><?= h(t('Empresa')) ?></small><b><?= h(trim((string)($emp['em_nom'] ?? ''))) ?></b><br><?= h(t('NIF')) ?>: <?= h(trim((string)($emp['em_dni'] ?? ''))) ?><br><?= h(trim((string)($emp['em_dir'] ?? '')) . ' ' . trim((string)($emp['em_pos'] ?? '')) . ' ' . trim((string)($emp['em_pob'] ?? ''))) ?></div>
  <div><small><?= h(t('Treballador/a')) ?></small><b><?= (int)$T['g_cod'] ?> · <?= h(trim((string)($T['g_des1'] ?? '')) ?: trim((string)$T['g_des'])) ?></b><br><?= h(t('DNI')) ?>: <?= h(trim((string)($T['g_dni'] ?? ''))) ?><?= trim((string)($T['g_cat'] ?? '')) !== '' ? '<br>' . h(t('Categoria')) . ': ' . h(trim((string)$T['g_cat'])) : '' ?></div>
  <div><small><?= h(t('Període')) ?></small><b><?= h($periode) ?></b></div>
 </div>
 <table><thead><tr><th><?= h(t('Dia')) ?></th><th><?= h(t('Entrada')) ?></th><th><?= h(t('Sortida')) ?></th><th><?= h(t('Entrada')) ?></th><th><?= h(t('Sortida')) ?></th><th class="n"><?= h(t('Hores')) ?></th><th><?= h(t('Lloc / Concepte')) ?></th></tr></thead><tbody>
 <?php
  $dl = $totsDies ? [] : array_keys($F['d']);
  if ($totsDies) for ($d = strtotime($des); $d <= strtotime($fin); $d += 86400) $dl[] = date('Y-m-d', $d);
  sort($dl);
  foreach ($dl as $d) {
      $trams = $F['d'][$d] ?? []; $grups = array_chunk($trams, 2) ?: [[]];
      foreach ($grups as $i => $gr) {
          $m = 0; $hi = false; foreach ($gr as $tr) { $x = $min($tr[0], $tr[1]); if ($x !== null) { $m += $x; $hi = true; } }
          $tot += $m; $nd = (int)date('N', strtotime($d));
          $cel = function ($k) use ($gr, $hm) { $tr = $gr[intdiv($k, 2)] ?? null; return $tr ? $hm($tr[$k % 2]) : ''; };
          $obert = array_filter($gr, fn($tr) => trim((string)$tr[0]) !== '' && trim((string)$tr[1]) === '');
          echo '<tr' . ($nd >= 6 ? ' class="fest"' : '') . '><td class="c">' . ($i ? '' : h(t($nomsDia[$nd])) . ' ' . date('d/m', strtotime($d))) . '</td><td class="c">' . h($cel(0)) . '</td><td class="c">' . h($cel(1)) . '</td><td class="c">' . h($cel(2)) . '</td><td class="c">' . h($cel(3)) . '</td>'
             . '<td class="n">' . ($hi ? $hhmm($m) : '') . '</td><td>' . h(implode(' / ', array_unique(array_filter(array_column($gr, 2))))) . ($obert ? ' <i>(' . h(t('sense sortida')) . ')</i>' : '') . '</td></tr>';
      }
  } ?>
 </tbody><tfoot><tr><td colspan="5" class="n"><?= h(t('Total hores del període')) ?></td><td class="n"><?= $hhmm($tot) ?></td><td></td></tr></tfoot></table>
 <div class="signa"><div><?= h(t('Signatura de l\'empresa')) ?></div><div><?= h(t('Signatura del treballador/a')) ?></div></div>
 <p class="peu"><?= h(t('Registre diari de jornada (art. 34.9 de l\'Estatut dels Treballadors). L\'empresa el conserva durant quatre anys a disposició dels treballadors, dels seus representants i de la Inspecció de Treball.')) ?> <?= h(t('Imprès el')) . ' ' . date('d/m/Y H:i') ?></p>
</div>
<?php endforeach; endif; ?>
</body></html>
