<?php
// Tipus Moviments (1.46, com FACWIN TipoMov, General > Grups Generals Caixa): fitxa GENERAL dels tipus de moviment de caixa de les botigues.
// A FACWIN és una sola taula (T41TIP) que s'envia a totes les botigues; aquí cada botiga en té la seva còpia a la base de l'empresa (t41tip.tienda):
// en desar, cada tipus es posa igual a TOTES les botigues. S'hi obre des de Botigues > Utilitats.
//   g_tip 0 Entrada · 1 Sortida · 2 «Tiquet a 0» / informatiu (no mou efectiu). Caselles: on surt a la caixa.
//   g_cta (l'usuari, 22/11/2026): SUBCOMPTA dels moviments que no són efectiu (targeta, banc...); l'efectiu va a la Subcompta Caixa de cada botiga.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 't41tip' AND column_name = 'g_cta'")) ex('ALTER TABLE t41tip ADD COLUMN IF NOT EXISTS g_cta VARCHAR(12) NULL'); }
catch (Throwable $e) { error_log('erpweb t41tip g_cta: ' . $e->getMessage()); }
// 1.53 (l'usuari): botó al costat de ✖ perquè el moviment NO SURTI als llocs (caixes). La caixa llegeix t41tip per una vista de columnes fixes,
// així que «no surt» = s'apaguen les caselles que el fan sortir a la caixa (Cobrament, Botó Moviments, Cobrament tiquet, Encàrrec) i les de veritat
// es guarden a g_offf, per tornar-les a posar quan es desmarca. g_off = 1: no surt.
try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 't41tip' AND column_name = 'g_off'")) ex('ALTER TABLE t41tip ADD COLUMN IF NOT EXISTS g_off TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS g_offf VARCHAR(12) NULL'); }
catch (Throwable $e) { error_log('erpweb t41tip g_off: ' . $e->getMessage()); }
// 1.57 (l'usuari): camp BOTIGA (3 xifres): amb un número de botiga, el moviment només surt en aquella botiga (a les altres, com 🚫)
try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 't41tip' AND column_name = 'g_tie'")) ex('ALTER TABLE t41tip ADD COLUMN IF NOT EXISTS g_tie SMALLINT NULL'); }
catch (Throwable $e) { error_log('erpweb t41tip g_tie: ' . $e->getMessage()); }
const TM_SURT = ['g_cob', 'g_sal', 'g_cobt', 'g_enc'];   // les que fan sortir el moviment a la caixa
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
            // 1.53 🚫 «no surt als llocs» · 1.57 BOTIGA: només surt en aquella botiga. A on no surt, s'apaguen les caselles que el fan sortir
            // a la caixa; les de veritat queden a g_offf (per mostrar-les aquí i tornar-les a posar).
            $tie = trim((string)($r['tie'] ?? '')) === '' ? 0 : (int)$r['tie'];
            if ($tie < 0 || $tie > 999) throw new RuntimeException("Botiga no vàlida al moviment $cod (de 1 a 999).");
            if ($tie && !in_array($tie, $tiendas, true)) throw new RuntimeException("La botiga $tie no existeix (moviment $cod).");
            $off = !empty($r['off']);
            $v['g_offf'] = ($off || $tie) ? implode('', array_map(fn($c) => (string)$v[$c], array_keys(TM_CHK))) : null;
            $v['g_off'] = $off ? 1 : 0; $v['g_tie'] = $tie ?: null;
            if ($nou) {
                if ($cod <= 0) $cod = (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 n FROM t41tip')['n'] ?? 1);
                if (q1('SELECT 1 x FROM t41tip WHERE g_cod = ? LIMIT 1', [$cod])) throw new RuntimeException("Ja hi ha el moviment $cod.");
            }
            foreach ($tiendas as $t) {                                            // cada botiga, amb el que li toca
                $vt = $v; if ($off || ($tie && $t !== $tie)) foreach (TM_SURT as $c) $vt[$c] = 0;
                if (!$nou && q1('SELECT 1 x FROM t41tip WHERE tienda = ? AND g_cod = ?', [$t, $cod])) {
                    $set = []; foreach ($vt as $c => $x) $set[] = "`$c` = ?";
                    ex('UPDATE t41tip SET ' . implode(', ', $set) . ' WHERE tienda = ? AND g_cod = ?', array_merge(array_values($vt), [$t, $cod]));
                } else ex('INSERT INTO t41tip (tienda, g_cod, `' . implode('`,`', array_keys($vt)) . '`) VALUES (?, ?' . str_repeat(', ?', count($vt)) . ')', array_merge([$t, $cod], array_values($vt)));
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
// 1.55 (l'usuari): icona a dalt per donar d'ALTA un moviment, clicar una línia per MODIFICAR-la i icona a dalt per GRAVAR
finestra('Tipus Moviments', 'eines', [['nou', 'Alta moviment', 'id:balta'], ['desar', 'Gravar (Ctrl+S)', 'submit:desar'], ['sortir', 'Sortir', 'href:fitxes_tpv.php']], $avis);   // 1.56: fora el rètol «Utilitats Botigues» (Sortir ja hi torna)
$tips = [0 => t('Entrada'), 1 => t('Sortida'), 2 => t('Informatiu (tiquet a 0)')];
$opPassar = ''; foreach ($ls as $c => $r) $opPassar .= '<option value="' . (int)$c . '">' . (int)$c . ' - ' . h(trim((string)$r['g_des'])) . '</option>';
$fila = function (string $k, array $r, bool $nou) use ($tips, $opPassar): string {
    $off = !$nou && !empty($r['g_off']);
    // les caselles de veritat: si «no surt», les guardades a g_offf
    $guard = !$nou && ($off || !empty($r['g_tie'])) && strlen((string)($r['g_offf'] ?? '')) === count(TM_CHK);   // 🚫 o d'una sola botiga: les caselles de veritat
    $chk = []; $i = 0; foreach (TM_CHK as $c => $l) { $chk[$c] = $guard ? ((string)$r['g_offf'])[$i] === '1' : !empty($r[$c]); $i++; }
    $o = '<tr class="' . ($nou ? 'tmnou' : 'tmver') . ($off ? ' tmoff' : '') . '"' . ($nou ? ' hidden' : '') . ($off ? ' title="' . h(t('No surt als llocs (caixes)')) . '"' : '') . '><td style="white-space:nowrap">' . ($nou ? '<span class="mut">' . h(t('nou')) . '</span>'
        : '<label class="k" title="' . h(t('Anul·lar o canviar (passar a un altre)')) . '"><input type="checkbox" class="ftx" name="m[' . $k . '][x]" value="1" data-cod="' . (int)$r['g_cod'] . '"> ✖</label>'
          . ' <label class="k" title="' . h(t('Que no surti als llocs (caixes de les botigues)')) . '"><input type="checkbox" name="m[' . $k . '][off]" value="1"' . ($off ? ' checked' : '') . '> 🚫</label>'
          . ' <select name="m[' . $k . '][a]" class="ftpas" hidden><option value="">' . h(t('Passar a...')) . '</option>' . $opPassar . '</select>') . '</td>'
       . '<td><input name="m[' . $k . '][cod]" value="' . ($nou ? '' : (int)$r['g_cod']) . '" class="n" inputmode="numeric" style="width:6ch"' . ($nou ? ' placeholder="' . h(t('auto')) . '"' : '') . '></td>'
       . '<td><input name="m[' . $k . '][des]" value="' . h(trim((string)($r['g_des'] ?? ''))) . '" maxlength="20" style="width:28ch;font-size:15px"></td>'
       . '<td><select name="m[' . $k . '][tip]" style="min-width:26ch;font-size:15px">' . implode('', array_map(fn($v, $l) => '<option value="' . $v . '"' . ((int)($r['g_tip'] ?? 0) === $v ? ' selected' : '') . '>' . h($l) . '</option>', array_keys($tips), $tips)) . '</select></td>'
       . '<td><input name="m[' . $k . '][tie]" value="' . (!empty($r['g_tie']) ? (int)$r['g_tie'] : '') . '" class="n" inputmode="numeric" maxlength="3" style="width:5ch;font-size:15px" placeholder="' . h(t('totes')) . '" title="' . h(t('Número de botiga: el moviment només surt en aquella botiga (buit = a totes)')) . '"></td>';
    foreach (TM_CHK as $c => $l) $o .= '<td class="tmchk"><input type="checkbox" name="m[' . $k . '][' . $c . ']" value="1"' . ($chk[$c] ? ' checked' : '') . ' title="' . h(t($l)) . '"></td>';
    return $o . '<td><input name="m[' . $k . '][cta]" value="' . h((string)($r['g_cta'] ?? '')) . '" maxlength="12" inputmode="numeric" style="width:18ch;font-size:15px" data-cerca="subctes" title="F2: ' . h(t('Cercar subcompta')) . '"></td></tr>';
};
?>
<form method="post" id="fitxa" class="fitxa"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<p class="mut" style="margin:0 0 8px;max-width:90ch"><?= h(t('Comuns a totes les botigues: en desar, cada tipus queda igual a totes. Subcompta: la dels moviments que no són efectiu (targeta, banc, transferència...); l\'efectiu va a la «Subcompta Caixa» de cada botiga (Botigues).')) ?></p>
<div class="rej" style="max-height:none"><table><thead><tr><th></th><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th><th><?= h(t('Tipus')) ?></th><th title="<?= h(t('Número de botiga: el moviment només surt en aquella botiga (buit = a totes)')) ?>"><?= h(t('Botiga')) ?></th>
<?php foreach (TM_CHK as $c => $l) echo '<th class="tmchk">' . h(t($l)) . '</th>'; ?><th><?= h(t('Compte comptable')) ?></th></tr></thead><tbody>
<?php foreach ($ls as $c => $r) echo $fila((string)$c, $r, false); echo $fila('n1', [], true); ?>
</tbody></table></div>
<p class="mut"><?= h(t('Per donar d\'alta un tipus nou, omple la darrera fila (codi buit = el següent) i desa.')) ?> <?= h(t('El codi es pot canviar (el que el feia servir passa al nou); ✖ = treure-la (si està en ús, tria a quin passar-ho tot).')) ?></p>
</form>
<p class="mut"><?= h(t('✖ = anul·lar o canviar (si està en ús, tria a quin passar-ho). 🚫 = que no surti als llocs (caixes de les botigues); es pot tornar a treure i surt com estava.')) ?></p>
<style>.finestra > .fcos > form#fitxa{flex:none}   /* 2.603: la nota, just a sota de la llista */
tr.tmver input,tr.tmver select,tr.tmver label{pointer-events:none}tr.tmver{cursor:pointer}tr.tmver:hover td{background:#fff3c4}
tr.tmver input:not([type=checkbox]),tr.tmver select{border-color:transparent;background:transparent;color:inherit;-webkit-appearance:none;appearance:none}
tr.tmedit td{background:#ffe08a!important}tr.tmnou td{background:#e8f5e9!important}
.tmchk{width:1%;padding:2px 3px!important;text-align:center;font-size:11px;line-height:1.1;white-space:normal;max-width:9ch}
tr.tmoff td{background:#eee!important;color:#888}tr.tmoff input:not([type=checkbox]),tr.tmoff select{color:#888}</style>
<script>
// 1.55: les línies només per mirar (no s'envien); clicar-ne una l'obre per modificar-la; «Alta moviment» mostra la fila nova; «Gravar» desa les obertes
(function () {
  var tb = document.querySelector('#fitxa tbody'); if (!tb) return;
  function estat(tr, on) { tr.querySelectorAll('input,select').forEach(function (i) { i.disabled = !on; }); }
  tb.querySelectorAll('tr.tmver').forEach(function (tr) { estat(tr, false); });
  var nova = tb.querySelector('tr.tmnou'); if (nova) estat(nova, false);
  tb.addEventListener('click', function (e) {
    var tr = e.target.closest('tr.tmver'); if (!tr) return;
    tr.classList.remove('tmver'); tr.classList.add('tmedit'); estat(tr, true);
    var d = tr.querySelector('input[name$="[des]"]'); if (d) d.focus();
  });
  document.getElementById('balta').addEventListener('click', function () {
    if (!nova) return; nova.hidden = false; estat(nova, true); nova.scrollIntoView({block: 'nearest'}); nova.querySelector('input[name$="[des]"]').focus();
  });
})();
document.querySelectorAll('.ftx').forEach(function (x) { x.addEventListener('change', function () {
  var s = x.closest('td').querySelector('.ftpas'); if (!s) return; s.hidden = !x.checked;
  s.querySelectorAll('option').forEach(function (o) { o.hidden = o.value === x.dataset.cod; }); }); });
</script>
<?php finestra_fi(); foot();
