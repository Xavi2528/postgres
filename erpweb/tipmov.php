<?php
// Tipus Moviments (1.46, com FACWIN TipoMov, General > Grups Generals TPV): fitxa GENERAL dels tipus de moviment de caixa de les botigues.
// A FACWIN és una sola taula (T41TIP) que s'envia a totes les botigues; aquí cada botiga en té la seva còpia a la base de l'empresa (t41tip.tienda):
// en desar, cada tipus es posa igual a TOTES les botigues. S'hi obre des de Botigues > Utilitats.
//   g_tip 0 Entrada · 1 Sortida · 2 «Tiquet a 0» / informatiu (no mou efectiu). Caselles: on surt a la caixa.
//   g_cta (l'usuari, 22/11/2026): SUBCOMPTA dels moviments que no són efectiu (targeta, banc...); l'efectiu va a la Subcompta Caixa de cada botiga.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 't41tip' AND column_name = 'g_cta'")) ex('ALTER TABLE t41tip ADD COLUMN IF NOT EXISTS g_cta VARCHAR(12) NULL'); }
catch (Throwable $e) { error_log('erpweb t41tip g_cta: ' . $e->getMessage()); }
const TM_CHK = ['g_cob' => 'Cobrament', 'g_sal' => 'Botó Moviments', 'g_cobt' => 'Cobrament tiquet', 'g_cli' => 'Demana client', 'g_val' => 'Tiquet a 0', 'g_enc' => 'Encàrrec'];
$msg = ''; $err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $tiendas = array_map(fn($r) => (int)$r['tienda'], q('SELECT DISTINCT tienda FROM t41tip WHERE tienda IS NOT NULL'));
        if (!$tiendas) $tiendas = array_map(fn($r) => (int)$r['em_cod'], q('SELECT em_cod FROM t49ten'));
        db()->beginTransaction();
        $n = 0;
        // 1.48 (l'usuari): el codi es pot canviar i un moviment EN ÚS no s'esborra si no es passa tot a un altre
        $usos = [['t42mov', 'g_cod', 'moviments de caixa'], ['t21cab', 'tpv_cob', 'tiquets (forma de cobrament)']];
        $usosDe = function (int $c) use ($usos): array { $o = []; foreach ($usos as [$tb, $col, $que]) { try { $k = (int)(q1("SELECT COUNT(*) n FROM `$tb` WHERE `$col` = ?", [$c])['n'] ?? 0); if ($k) $o[] = $k . ' ' . t($que); } catch (Throwable $e) {} } return $o; };
        $passar = function (int $de, int $a) use ($usos): void { foreach ($usos as [$tb, $col]) { try { ex("UPDATE `$tb` SET `$col` = ? WHERE `$col` = ?", [$a, $de]); } catch (PDOException $e) { if (!in_array((int)($e->errorInfo[1] ?? 0), [1146, 1054], true)) throw $e; } } };
        foreach ((array)($_POST['m'] ?? []) as $cod => $r) {
            $cod = (int)$cod; $nou = $cod <= 0;
            if (!$nou && !empty($r['x'])) {                                      // ✖ Treure
                $us = $usosDe($cod);
                if ($us) {
                    $a = (int)($r['a'] ?? 0);
                    if ($a <= 0) throw new RuntimeException(t('Moviment') . " $cod: " . t('està en ús') . ' (' . implode(', ', $us) . '). ' . t('Tria a quin passar-ho tot («Passar a») o no el treguis.'));
                    if ($a === $cod || !q1('SELECT 1 x FROM t41tip WHERE g_cod = ? LIMIT 1', [$a])) throw new RuntimeException(t('El codi on passar-ho no és vàlid') . ": $a.");
                    $passar($cod, $a); registre('tipmov_passar', "$cod → $a (" . implode(', ', $us) . ')');
                }
                ex('DELETE FROM t41tip WHERE g_cod = ?', [$cod]); $n++; continue;
            }
            if (!$nou && (int)($r['cod'] ?? $cod) > 0 && (int)$r['cod'] !== $cod) {   // CANVI DE CODI: a totes les botigues i tot el que el feia servir
                $nc = (int)$r['cod'];
                if (q1('SELECT 1 x FROM t41tip WHERE g_cod = ? LIMIT 1', [$nc])) throw new RuntimeException(t('Ja existeix') . ": $nc.");
                ex('UPDATE t41tip SET g_cod = ? WHERE g_cod = ?', [$nc, $cod]); $passar($cod, $nc); registre('tipmov_codi', "$cod → $nc"); $cod = $nc;
            }
            if ($nou) { $cod = (int)($r['cod'] ?? 0); if ($cod <= 0 && trim((string)($r['des'] ?? '')) === '') continue; }   // fila nova buida
            $des = mb_substr(trim((string)($r['des'] ?? '')), 0, 20); if ($des === '') throw new RuntimeException("Posa la descripció del moviment $cod.");
            $tip = in_array((int)($r['tip'] ?? 0), [0, 1, 2], true) ? (int)$r['tip'] : 0;
            $cta = mb_substr(trim((string)($r['cta'] ?? '')), 0, 12); if ($cta !== '' && !preg_match('/^\d+$/', $cta)) throw new RuntimeException("Subcompta no vàlida: $cta.");
            $v = ['g_des' => $des, 'g_tip' => $tip, 'g_cta' => $cta === '' ? null : $cta]; foreach (TM_CHK as $c => $l) $v[$c] = empty($r[$c]) ? 0 : 1;
            if ($nou) {
                if ($cod <= 0) $cod = (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 n FROM t41tip')['n'] ?? 1);
                if (q1('SELECT 1 x FROM t41tip WHERE g_cod = ? LIMIT 1', [$cod])) throw new RuntimeException("Ja hi ha el moviment $cod.");
                foreach ($tiendas as $t) ex('INSERT INTO t41tip (tienda, g_cod, `' . implode('`,`', array_keys($v)) . '`) VALUES (?, ?' . str_repeat(', ?', count($v)) . ')', array_merge([$t, $cod], array_values($v)));
            } else {
                $set = []; foreach ($v as $c => $x) $set[] = "`$c` = ?";
                ex('UPDATE t41tip SET ' . implode(', ', $set) . ' WHERE g_cod = ?', array_merge(array_values($v), [$cod]));   // a TOTES les botigues
                foreach ($tiendas as $t) if (!q1('SELECT 1 x FROM t41tip WHERE tienda = ? AND g_cod = ?', [$t, $cod]))         // la botiga que no el tenia, també
                    ex('INSERT INTO t41tip (tienda, g_cod, `' . implode('`,`', array_keys($v)) . '`) VALUES (?, ?' . str_repeat(', ?', count($v)) . ')', array_merge([$t, $cod], array_values($v)));
            }
            $n++;
        }
        db()->commit();
        $msg = t('Tipus de moviment desats') . " ($n).";
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb tipmov: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
// la llista general: un tipus per codi (el que tenen les botigues; si alguna el té diferent, el de la primera)
$ls = [];
try { foreach (q('SELECT * FROM t41tip ORDER BY g_cod, tienda') as $r) $ls[(int)$r['g_cod']] ??= $r; }
catch (Throwable $e) { error_log('erpweb tipmov llista: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }
head('Tipus Moviments');
$avis = ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : '');
finestra('Tipus Moviments', 'eines', [['desar', 'Desar (Ctrl+S)', 'submit:desar'], ['txt', 'Utilitats Botigues', 'href:fitxes_tpv.php?g=tpv'], ['sortir', 'Sortir', 'href:fitxes_tpv.php?g=tpv']], $avis);
$tips = [0 => t('Entrada'), 1 => t('Sortida'), 2 => t('Informatiu (tiquet a 0)')];
$opPassar = ''; foreach ($ls as $c => $r) $opPassar .= '<option value="' . (int)$c . '">' . (int)$c . ' - ' . h(trim((string)$r['g_des'])) . '</option>';
$fila = function (string $k, array $r, bool $nou) use ($tips, $opPassar): string {
    $o = '<tr><td style="white-space:nowrap">' . ($nou ? '<span class="mut">' . h(t('nou')) . '</span>'
        : '<label class="k" title="' . h(t('Treure')) . '"><input type="checkbox" class="ftx" name="m[' . $k . '][x]" value="1" data-cod="' . (int)$r['g_cod'] . '"> ✖</label> <select name="m[' . $k . '][a]" class="ftpas" hidden><option value="">' . h(t('Passar a...')) . '</option>' . $opPassar . '</select>') . '</td>'
       . '<td><input name="m[' . $k . '][cod]" value="' . ($nou ? '' : (int)$r['g_cod']) . '" class="n" inputmode="numeric" style="width:6ch"' . ($nou ? ' placeholder="' . h(t('auto')) . '"' : '') . '></td>'
       . '<td><input name="m[' . $k . '][des]" value="' . h(trim((string)($r['g_des'] ?? ''))) . '" maxlength="20" style="width:20ch"></td>'
       . '<td><select name="m[' . $k . '][tip]">' . implode('', array_map(fn($v, $l) => '<option value="' . $v . '"' . ((int)($r['g_tip'] ?? 0) === $v ? ' selected' : '') . '>' . h($l) . '</option>', array_keys($tips), $tips)) . '</select></td>';
    foreach (TM_CHK as $c => $l) $o .= '<td style="text-align:center"><input type="checkbox" name="m[' . $k . '][' . $c . ']" value="1"' . (!empty($r[$c]) ? ' checked' : '') . ' title="' . h(t($l)) . '"></td>';
    return $o . '<td><input name="m[' . $k . '][cta]" value="' . h((string)($r['g_cta'] ?? '')) . '" maxlength="12" inputmode="numeric" style="width:12ch" data-cerca="subctes" title="F2: ' . h(t('Cercar subcompta')) . '"></td></tr>';
};
?>
<form method="post" id="fitxa" class="fitxa"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<p class="mut" style="margin:0 0 8px;max-width:90ch"><?= h(t('Comuns a totes les botigues: en desar, cada tipus queda igual a totes. Subcompta: la dels moviments que no són efectiu (targeta, banc, transferència...); l\'efectiu va a la «Subcompta Caixa» de cada botiga (Botigues).')) ?></p>
<div class="rej" style="max-height:none"><table><thead><tr><th></th><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th><th><?= h(t('Tipus')) ?></th>
<?php foreach (TM_CHK as $c => $l) echo '<th style="text-align:center;font-size:12px">' . h(t($l)) . '</th>'; ?><th><?= h(t('Subcompta')) ?></th></tr></thead><tbody>
<?php foreach ($ls as $c => $r) echo $fila((string)$c, $r, false); echo $fila('n1', [], true); ?>
</tbody></table></div>
<p class="mut"><?= h(t('Per donar d\'alta un tipus nou, omple la darrera fila (codi buit = el següent) i desa.')) ?> <?= h(t('El codi es pot canviar (el que el feia servir passa al nou); ✖ = treure-la (si està en ús, tria a quin passar-ho tot).')) ?></p>
</form>
<script>
document.querySelectorAll('.ftx').forEach(function (x) { x.addEventListener('change', function () {
  var s = x.closest('td').querySelector('.ftpas'); if (!s) return; s.hidden = !x.checked;
  s.querySelectorAll('option').forEach(function (o) { o.hidden = o.value === x.dataset.cod; }); }); });
</script>
<?php finestra_fi(); foot();
