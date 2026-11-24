<?php
// Empresa > Registre d'activitat (20/11/2026, pantalla nova): qui, des de quin terminal i aparell, quan i què, a l'Oficina i a les caixes.
// Taula `registre` (inc/app.php registre(); a la caixa tpvweb registre_tpv()). Es guarda 3 anys.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
registre_taula();
$g = $_GET;
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? (string)$g['des'] : date('Y-m-d');
$fins = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fins'] ?? '')) ? (string)$g['fins'] : $des;
$app = in_array($g['app'] ?? '', ['OFI', 'OBR', 'TPV'], true) ? (string)$g['app'] : '';
$tie = (string)($g['tie'] ?? '') !== '' ? (int)$g['tie'] : null;
$ter = (string)($g['ter'] ?? '') !== '' ? (int)$g['ter'] : null;
$us = trim((string)($g['us'] ?? '')); $ac = trim((string)($g['ac'] ?? ''));
$nomesEntrades = !empty($g['ent']);
$pag = max(1, (int)($g['pag'] ?? 1)); $per = 300;

$w = ['data >= ?', 'data < DATE_ADD(?, INTERVAL 1 DAY)']; $p = [$des . ' 00:00:00', $fins];
if ($app !== '') { $w[] = 'app = ?'; $p[] = $app; }
if ($tie !== null) { $w[] = 'tienda = ?'; $p[] = $tie; }
if ($ter !== null) { $w[] = 'terminal = ?'; $p[] = $ter; }
if ($us !== '') { $w[] = '(usuari LIKE ? OR treb = ?)'; $p[] = '%' . $us . '%'; $p[] = ctype_digit($us) ? (int)$us : -1; }
if ($ac !== '') { $w[] = '(accio LIKE ? OR detall LIKE ?)'; $p[] = '%' . $ac . '%'; $p[] = '%' . $ac . '%'; }
// 25/11/2026 (l'usuari): també quan en entrar es treu el que era dins (tancar_sessio) i les sessions tancades des de Treballadors actius
if ($nomesEntrades) $w[] = "accio IN ('entrar', 'entrar_error', 'entrar_no', 'sortir', 'fora', 'sol·licitud', 'tancar_sessio')";
$where = implode(' AND ', $w);
$files = []; $total = 0; $err = '';
try {
    $total = (int)(q1("SELECT COUNT(*) n FROM registre WHERE $where", $p)['n'] ?? 0);
    $files = q("SELECT * FROM registre WHERE $where ORDER BY data DESC, id DESC LIMIT $per OFFSET " . (($pag - 1) * $per), $p);
} catch (Throwable $e) { error_log('erpweb registre.php: ' . $e->getMessage()); $err = motivo_bd($e); }
$botigues = f_opciones('t49ten', 'em_cod', 'em_nom');
$terms = terminals();
$treb = []; try { foreach (q('SELECT g_cod, g_des FROM trabajo') as $x) $treb[(int)$x['g_cod']] = (string)$x['g_des']; } catch (Throwable $e) {}
$nomsTpv = []; try { foreach (q('SELECT em_tie, em_tnum, em_des FROM terminal WHERE em_tpv = 1') as $x) $nomsTpv[(int)$x['em_tie'] . '-' . (int)$x['em_tnum']] = (string)$x['em_des']; } catch (Throwable $e) {}
$mida = ''; try { $m = q1("SELECT ROUND((data_length + index_length) / 1048576, 1) mb, table_rows n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'registre'"); if ($m) $mida = number_format((float)$m['mb'], 1, ',', '.') . ' MB · ~' . number_format((int)$m['n'], 0, ',', '.') . ' ' . t('línies'); } catch (Throwable $e) {}

head('Registre d\'activitat');
finestra('Registre d\'activitat', 'llistat', [['sortir', 'Sortir', 'href:inici.php']], $err ? '<span class="err">' . h($err) . '</span>' : '');
$url = function (array $canvi) use ($g): string { return 'registre.php?' . http_build_query(array_merge($g, $canvi)); };
?>
<form method="get" class="regfil">
  <label class="c"><span><?= h(t('Des de')) ?></span><input type="date" name="des" value="<?= h($des) ?>"></label>
  <label class="c"><span><?= h(t('Fins')) ?></span><input type="date" name="fins" value="<?= h($fins) ?>"></label>
  <label class="c"><span><?= h(t('On')) ?></span><select name="app"><option value=""><?= h(t('Tot')) ?></option><?php foreach (['OFI' => 'Oficina', 'OBR' => 'Obrador', 'TPV' => 'Caixa de botiga'] as $k => $v) echo '<option value="' . $k . '"' . ($app === $k ? ' selected' : '') . '>' . h(t($v)) . '</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Botiga')) ?></span><select name="tie"><option value=""></option><?php foreach ($botigues as $k => $v) echo '<option value="' . h((string)$k) . '"' . ($tie === (int)$k ? ' selected' : '') . '>' . h($k . ' - ' . $v) . '</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Terminal')) ?></span><input name="ter" value="<?= $ter !== null ? (int)$ter : '' ?>" inputmode="numeric" class="n" style="width:6ch"></label>
  <label class="c"><span><?= h(t('Treballador')) ?></span><input name="us" value="<?= h($us) ?>" style="width:16ch"></label>
  <label class="c"><span><?= h(t('Acció o text')) ?></span><input name="ac" value="<?= h($ac) ?>" style="width:16ch"></label>
  <label class="k"><input type="checkbox" name="ent" value="1"<?= $nomesEntrades ? ' checked' : '' ?>> <?= h(t('Només entrades i sortides')) ?></label>
  <button><?= h(t('Cercar')) ?></button>
</form>
<p class="mut"><?= number_format($total, 0, ',', '.') ?> <?= h(t('línies')) ?><?= $total > $per ? ' · ' . h(t('pàgina')) . ' ' . $pag . ' / ' . (int)ceil($total / $per) : '' ?><?= $mida !== '' ? ' · ' . h(t('Registre sencer')) . ': ' . h($mida) : '' ?> · <?= h(t('Es guarda 3 anys.')) ?></p>
<div class="rej" style="max-height:62vh"><table><thead><tr><th><?= h(t('Data')) ?></th><th><?= h(t('On')) ?></th><th><?= h(t('Terminal')) ?></th><th><?= h(t('Treballador')) ?></th><th><?= h(t('Acció')) ?></th><th><?= h(t('Detall')) ?></th><th>IP</th></tr></thead><tbody>
<?php if (!$files): ?><tr><td colspan="7" class="mut"><?= h(t('No hi ha res en aquestes dates.')) ?></td></tr><?php endif; ?>
<?php foreach ($files as $r):
    $tTxt = '';
    if ($r['app'] === 'TPV') $tTxt = t('Botiga') . ' ' . (int)$r['tienda'] . ($r['terminal'] !== null ? ' · T' . (int)$r['terminal'] . (isset($nomsTpv[(int)$r['tienda'] . '-' . (int)$r['terminal']]) ? ' ' . $nomsTpv[(int)$r['tienda'] . '-' . (int)$r['terminal']] : '') : ' · ' . t('sense terminal'));
    elseif ($r['terminal'] !== null) $tTxt = (int)$r['terminal'] . (isset($terms[(int)$r['terminal']]) ? ' ' . $terms[(int)$r['terminal']] : '');
    else $tTxt = t('sense terminal');
    $qui = trim((string)$r['usuari']); if ($r['treb'] !== null && isset($treb[(int)$r['treb']]) && $r['app'] === 'TPV') $qui .= ($qui !== '' ? ' · ' : '') . t('caixer/a') . ' ' . $treb[(int)$r['treb']];
    $alerta = in_array($r['accio'], ['entrar_error', 'entrar_no', 'fora', 'tancar_sessio'], true);
?>
<tr<?= $alerta ? ' style="color:#b3261e"' : '' ?>><td style="white-space:nowrap"><?= h(date('d/m/Y H:i:s', strtotime((string)$r['data']))) ?></td><td><?= h(['OFI' => 'Oficina', 'OBR' => 'Obrador', 'TPV' => 'Caixa'][$r['app']] ?? (string)$r['app']) ?></td>
 <td><?= h($tTxt) ?></td><td><?= h($qui) ?></td><td><b><?= h((string)$r['accio']) ?></b></td><td><?= h((string)$r['detall']) ?></td><td class="mut"><?= h((string)$r['ip']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if ($total > $per): ?><p class="fila"><?php if ($pag > 1) echo '<a href="' . h($url(['pag' => $pag - 1])) . '">← ' . h(t('Anterior')) . '</a>'; ?> <?php if ($pag * $per < $total) echo '<a href="' . h($url(['pag' => $pag + 1])) . '">' . h(t('Següent')) . ' →</a>'; ?></p><?php endif; ?>
<?php finestra_fi(); foot();
