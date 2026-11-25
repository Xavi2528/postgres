<?php
// 2.92 (25/11/2026, l'usuari): General › Arxius Generals › FURGONETES (?t=veh, taula vehiculo) i XÒFERS (?t=rep, taula reparte).
// Una llista: cada fila es pot canviar; la darrera en blanc és l'alta; ✖ treu la fila si no es fa servir.
// Furgoneta: la clau és la MATRÍCULA (g_mat: la guarden els clients, els albarans i les línies). Si es canvia, passa a tot arreu.
// Xòfer (repartidor): el codi (g_cod: el guarden els clients i els albarans de la ruta del dia).
require __DIR__ . '/inc/app.php';
require_login();
$t = ($_GET['t'] ?? '') === 'rep' ? 'rep' : 'veh';
$C = $t === 'veh'
    // (l'usuari) furgoneta: nom, matrícula, data de l'assegurança (avís) i control de les factures de manteniment (Factures Rebudes › Furgoneta)
    ? ['titol' => 'Furgonetes', 'taula' => 'vehiculo', 'clau' => 'g_mat', 'camps' => ['g_des' => ['Nom', 25], 'g_mat' => ['Matrícula', 12], 'g_mar' => ['Marca', 15], 'g_km' => ['Km', 9], 'g_seg' => ['Venciment assegurança', 10], 'g_tiq' => ['Foto tiquet', 1]],   // 2.101: amb targeta, sense foto del tiquet
       'usos' => [['clients', 'cli_veh', 'clients'], ['albcab', 'alb_veh', 'albarans'], ['alblin', 'lin_veh', 'línies d\'albarans'], ['ruta_dia', 'veh', 'rutes del dia'], ['facmc', 'alb_fur', 'factures de manteniment']]]
    // (l'usuari) els xòfers són TREBALLADORS: es posa el codi del treballador i el nom surt de la seva fitxa (trabajo)
    : ['titol' => 'Xòfers', 'taula' => 'reparte', 'clau' => 'g_cod', 'camps' => ['g_cod' => ['Treballador', 6], 'g_des' => ['Nom', 30], 'g_per' => ['Telèfon', 30]],
       'usos' => [['clients', 'cli_repr', 'clients'], ['albcab', 'alb_repr', 'albarans'], ['ruta_dia', 'repr', 'rutes del dia']]];
$tb = $C['taula']; $kc = $C['clau']; $msg = ''; $err = '';
if ($t === 'veh') { require_once __DIR__ . '/inc/compres.php'; furgo_columnes(); }
$usos = function ($v) use ($C): array { $o = []; foreach ($C['usos'] as [$tt, $col, $que]) { try { $n = (int)(q1("SELECT COUNT(*) n FROM `$tt` WHERE `$col` = ?", [$v])['n'] ?? 0); if ($n) $o[] = "$n " . t($que); } catch (Throwable $e) {} } return $o; };
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        db()->beginTransaction(); $n = 0;
        foreach ((array)($_POST['f'] ?? []) as $r) {
            if (!is_array($r)) continue;
            $id = (int)($r['id'] ?? 0);
            $v = []; foreach ($C['camps'] as $c => [$et, $mi]) { $x = trim((string)($r[$c] ?? ''));
                if ($c === 'g_seg') { if ($x !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $x)) throw new RuntimeException('Data no vàlida: ' . $x); $v[$c] = $x ?: null; continue; }
                if ($c === 'g_tiq') { $v[$c] = $x === '1' ? 1 : 0; continue; }
                $v[$c] = in_array($c, ['g_cod', 'g_km'], true) ? ($x === '' ? null : (int)$x) : (mb_substr($x, 0, $mi) ?: null); }
            if ($t === 'veh' && $v['g_mat'] !== null) $v['g_mat'] = strtoupper(str_replace(' ', '', $v['g_mat']));
            $vell = $id ? q1("SELECT * FROM `$tb` WHERE id = ?", [$id]) : null;
            if (!empty($r['x'])) {                                                      // ✖ treure
                if (!$vell) continue;
                if ($u = $usos($vell[$kc])) throw new RuntimeException(t($C['titol']) . ' ' . $vell[$kc] . ': ' . t('està en ús') . ' (' . implode(', ', $u) . ').');
                ex("DELETE FROM `$tb` WHERE id = ?", [$id]); $n++; continue;
            }
            if (!$vell && $v[$kc] === null && $v['g_des'] === null) continue;         // fila en blanc
            if ($t === 'rep') {                                                         // xòfer = treballador: el nom, el de la seva fitxa
                if ($v['g_cod'] === null) throw new RuntimeException('Posa el codi del treballador.');
                $tr = q1('SELECT g_des FROM trabajo WHERE g_cod = ?', [$v['g_cod']]);
                if (!$tr) throw new RuntimeException(sprintf(t('El treballador %s no existeix.'), $v['g_cod']));
                $v['g_des'] = mb_substr(trim((string)$tr['g_des']), 0, 30) ?: $v['g_des'];
            }
            if ($v[$kc] === null || $v[$kc] === '' || $v[$kc] === 0) throw new RuntimeException('Falta ' . t($C['camps'][$kc][0]) . '.');
            if ($v['g_des'] === null) throw new RuntimeException('Posa el nom (' . $v[$kc] . ').');
            if (q1("SELECT 1 x FROM `$tb` WHERE `$kc` = ? AND id <> ? LIMIT 1", [$v[$kc], $id])) throw new RuntimeException(t('Ja existeix') . ': ' . $v[$kc] . '.');
            if ($vell) {
                if ((string)$vell[$kc] !== (string)$v[$kc] && $vell[$kc] !== null)          // canvi de matrícula / codi: passa a tot arreu
                    foreach ($C['usos'] as [$tt, $col]) { try { ex("UPDATE `$tt` SET `$col` = ? WHERE `$col` = ?", [$v[$kc], $vell[$kc]]); } catch (PDOException $e) { if (!in_array((int)($e->errorInfo[1] ?? 0), [1146, 1054], true)) throw $e; } }
                $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($v)));
                ex("UPDATE `$tb` SET $set WHERE id = ?", array_merge(array_values($v), [$id]));
            } else ex("INSERT INTO `$tb` (`" . implode('`,`', array_keys($v)) . '`) VALUES (' . implode(',', array_fill(0, count($v), '?')) . ')', array_values($v));
            $n++;
        }
        db()->commit(); $msg = t('Desat') . " ($n).";
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb vehicles: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$ls = []; try { $ls = q("SELECT * FROM `$tb` ORDER BY `$kc`, id"); } catch (Throwable $e) { $err = $err ?: motivo_bd($e); }
head($C['titol']);
finestra($C['titol'], 'eines', [['desar', 'Gravar (Ctrl+S)', 'submit:desar'], ['sortir', 'Sortir', 'href:fitxes_tpv.php']],
         ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : ''));
?>
<form method="post" id="fitxa" class="fitxa" action="vehicles.php?t=<?= $t ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="rej"><table><thead><tr><?php foreach ($C['camps'] as [$et]) echo '<th>' . h(t($et)) . '</th>'; ?><th><?= h(t('Treure')) ?></th><?= $t === 'veh' ? '<th></th>' : '' ?></tr></thead><tbody>
<?php foreach (array_merge($ls, [[]]) as $i => $r): ?>
  <tr><?php foreach ($C['camps'] as $c => [$et, $mi]) if ($c === 'g_tiq') echo '<td style="text-align:center"><input type="hidden" name="f[' . $i . '][g_tiq]" value="0"><input type="checkbox" name="f[' . $i . '][g_tiq]" value="1" title="' . h(t('El mòbil demana la foto del tiquet (treu-la si va amb targeta)')) . '"' . (!$r || !empty($r['g_tiq']) ? ' checked' : '') . '></td>'; else echo '<td>' . ($c === array_key_first($C['camps']) ? '<input type="hidden" name="f[' . $i . '][id]" value="' . h((string)($r['id'] ?? '')) . '">' : '')
      . '<input name="f[' . $i . '][' . $c . ']" value="' . h((string)($r[$c] ?? '')) . '" style="width:' . ($c === 'g_seg' ? 17 : min(30, $mi + 2)) . 'ch"'   /* 2.96: la data de l'assegurança es veia tallada */ . (in_array($c, ['g_cod', 'g_km'], true) ? ' class="n"' : '')
      . ($t === 'rep' && $c === 'g_cod' ? ' data-cerca="treballadors" data-cerca-titol="' . h(t('Cercar treballador')) . ' (F2)" title="F2: ' . h(t('Cercar treballador')) . '"' : '')
      . ($t === 'rep' && $c === 'g_des' ? ' readonly tabindex="-1" class="rdtreb"' : '')
      . ($c === 'g_seg' ? ' type="date"' . (!empty($r['g_seg']) && $r['g_seg'] <= date('Y-m-d') ? ' class="segavis" title="' . h(t('L\'assegurança ha vençut (cal dir a l\'avís si ja s\'ha fet)')) . '"' : '') : '') . '></td>'; ?>
    <td><?= $r ? '<label class="k"><input type="checkbox" name="f[' . $i . '][x]" value="1"> ' . icona_f('esborrar', 16) . '</label>' : '' ?></td>
    <?php if ($t === 'veh'): ?><td><?= $r && !empty($r['g_mat']) ? '<a class="bcopia" href="furgoneta.php?m=' . h(rawurlencode((string)$r['g_mat'])) . '">' . icona_f('llistat', 16) . ' ' . h(t('Gasoil i factures')) . '</a>' : '' ?></td><?php endif; ?></tr>
<?php endforeach; ?>
</tbody></table></div>
<p class="mut"><?= h(t($t === 'veh' ? 'La darrera fila és per donar d\'alta una furgoneta. Si canvies la matrícula, passa als clients i als albarans.' : 'Els xòfers són treballadors: posa el codi del treballador (F2 per cercar-lo) i el nom surt de la seva fitxa. La darrera fila és per donar-ne d\'alta un.')) ?></p>
</form>
<?php if ($t === 'rep'): ?><script>
// el nom del treballador en posar-ne el codi
document.addEventListener('change', function (ev) {
  var i = ev.target; if (!/\[g_cod\]$/.test(i.name || '')) return;
  var nom = i.closest('tr').querySelector('input[name$="[g_des]"]'), c = i.value.trim(); if (!nom) return;
  if (!c) { nom.value = ''; return; }
  fetch('api.php?f=treballadors&q=' + encodeURIComponent(c), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (x) {
    var f = (x.files || []).filter(function (r) { return String(r.c) === c; })[0]; nom.value = f ? f.r : '';
  });
});
</script><?php endif; ?>
<?php finestra_fi(); foot();
