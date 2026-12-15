<?php
// CANVI Torn/Calaix i TANCAR Torn/Calaix, com el tpvwin (TpvFun.BtnParkClick + TpvCie parcial, i TpvRecuZ):
//  - CANVI: tanca el Z del calaix com a parcial (sense comptar: TIC_SAL, TIC_CAN, TOT_SAL i TIC_CUA a 0, TOT_CAI = el que hi hauria d'haver)
//    i obre el Z següent amb el SALDO INICIAL del calaix nou. El calaix vell es compta després.
//  - TANCAR: llista els Z parcials (del caixer/a, o tots si és supervisor), es tria un i s'escriuen els DINERS QUE RETIREM:
//    TIC_SAL = retirat, TOT_SAL = TOT_CAI - retirat, TIC_CUA = TOT_SAL (0 = quadra).
require __DIR__ . '/inc/app.php'; require_login();
if (!puede(17)) { header('Location: funciones.php?no=17'); exit; }
$m = ($_GET['m'] ?? '') === 'tancar' ? 'tancar' : 'canvi';
$tit = $m === 'canvi' ? 'CANVI Torn/Calaix' : 'TANCAR Torn/Calaix';
$caj = (int)($_SESSION['func_caj'] ?? 0);
$err = '';

if (!term_pot_tancar()) {
    head($tit, 'funciones.php'); echo '<p class="err" style="font-size:22px"><b>' . h(term_txt()) . '</b><br>Aquest terminal fa servir el Z del terminal mare: el torn/calaix es canvia des del terminal mare.</p>'; foot(); exit;
}

// Resultat
if (isset($_GET['fet'])) {
    any_consulta();
    head($tit, 'funciones.php');
    echo '<div class="card tr-res">';
    if ($m === 'canvi') {
        echo '<div class="ic">🗄️</div><h1>TORN CANVIAT</h1><p class="big">Z ' . (int)$_GET['fet'] . ' tancat com a parcial.<br>Nou Z ' . (int)($_GET['nou'] ?? 0) . ' amb saldo inicial ' . money((float)($_GET['s'] ?? 0)) . '.</p>'
           . '<p class="mut">El calaix del torn anterior es compta a TANCAR Torn/Calaix.</p>';
    } else {
        $c = q1('SELECT num_z, tic_cua FROM t24cie WHERE num_z = ?', [(int)$_GET['fet']]);
        $cu = round((float)($c['tic_cua'] ?? 0), 2);
        echo '<p class="mut">Z ' . (int)$_GET['fet'] . ' tancat.</p>';
        if ($cu == 0.0) echo '<div class="ic">🎉</div><h1 style="color:var(--ok)">¡Quadre a zero!</h1>';
        else echo '<div class="ic">⚠️</div><h1 style="color:var(--bad)">Descuadre</h1><p class="big">' . ($cu < 0 ? 'Sobren ' . money(-$cu) : 'Falten ' . money($cu)) . '</p>';
    }
    echo '<p><a class="btn" href="funciones.php">🚪 SORTIR</a></p></div>';
    echo '<style>.tr-res{max-width:600px;margin:30px auto;text-align:center}.tr-res .ic{font-size:72px}.tr-res h1{font-size:36px;margin:6px 0}.tr-res .big{font-size:22px}.tr-res .btn{font-size:22px;padding:14px 28px}</style>';
    foot(); exit;
}

// Z parcials pendents de comptar (TpvRecuZ: TIC_SAL=0 AND TIC_CAN=0 AND TIC_CUA=0; si no és supervisor, només els seus)
function parcials(int $caj): array {
    $sup = $caj && (int)(q1('SELECT g_tra FROM t13tra WHERE g_cod = ?', [$caj])['g_tra'] ?? 0) === 2;
    $w = 'c.num_fec IS NOT NULL AND COALESCE(c.tic_sal, 0) = 0 AND COALESCE(c.tic_can, 0) = 0 AND COALESCE(c.tic_cua, 0) = 0';
    $p = [];
    if ($caj && !$sup) { $w .= ' AND c.num_cai = ?'; $p[] = $caj; }
    // 5.58: també els de final de desembre que encara no s'han comptat (cada un amb el seu any, 'y')
    $l = []; foreach (any_ara() ? [any_ara() - 1, any_ara()] : [0] as $y) {
        $w2 = $w; $p2 = $p; if ($y && $y !== any_ara()) { $w2 .= ' AND c.num_fec >= ?'; $p2[] = date('Y-m-d', strtotime('-40 days')); }
        any_posa($y); foreach (q("SELECT c.num_z, c.num_fec, c.num_hor, c.num_cai, c.tot_cai, c.num_pend, t.g_des FROM t24cie c LEFT JOIN t13tra t ON t.g_cod = c.num_cai WHERE $w2 ORDER BY c.num_z", $p2) as $r) $l[] = $r + ['y' => $y];
    }
    any_torna(); return $l;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $imp = round((float)str_replace(',', '.', (string)($_POST['imp'] ?? '')), 2);
    if ($imp < 0 || $imp > 100000) $err = 'Quantitat incorrecta.';
    elseif ($m === 'canvi') {
        $sal = z_abierto(); $z = (int)($sal['num_z'] ?? 0);
        if (!$z || (int)($_POST['z'] ?? 0) !== $z) $err = 'El Z obert ha canviat. Torna-ho a provar.';
        elseif (!q1('SELECT 1 x FROM t21cab WHERE tpv_z = ? LIMIT 1', [$z])) $err = 'NO HI HA CAP TIQUET, NO ES POT TANCAR CAIXA !!';
        else {
            $r = resumen_z($z); $zant = round((float)($sal['tic_zant'] ?? 0), 2);
            $cols = ['num_z' => $z, 'num_fec' => date('Y-m-d'), 'num_hor' => date('G:i'), 'num_cai' => $caj, 'num_ape' => (int)($sal['num_ape'] ?? 0),
                     'tot_cai' => round($zant + $r['efe'] + $r['ent'] - $r['sal'], 2), 'num_tic' => $r['n'], 'num_pend' => (int)term_actual()['ter_cod'],
                     'tic_tot' => $r['tot'], 'tic_zant' => $zant, 'tic_cre' => $r['cre'], 'tic_sal' => 0, 'tot_sal' => 0, 'tic_can' => 0, 'tic_cua' => 0,
                     'tic_canc' => (int)($sal['tic_canc'] ?? 0), 'tic_efe' => $r['efe']];
            $pdo = db();
            try { $pdo->beginTransaction(); $nou = z_tancar($z, $cols, $imp); $pdo->commit();
                  header('Location: torn.php?m=canvi&fet=' . $z . '&nou=' . $nou . '&s=' . $imp . '&any=' . any_posat()); exit; }
            catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $err = 'No s\'ha pogut canviar el torn: ' . err_msg($e); }
        }
    } else {
        [$yZ, $z] = array_map('intval', explode('-', (string)($_POST['z'] ?? ''), 2) + [0, 0]);
        $ok = false; foreach (parcials($caj) as $p) if ((int)$p['num_z'] === $z && (int)$p['y'] === $yZ) $ok = $p;
        if (!$ok) $err = 'Aquest Z ja no està pendent.';
        else {
            $tot = round((float)$ok['tot_cai'] - $imp, 2); any_posa($yZ);
            ex('UPDATE t24cie SET tic_sal = ?, tot_sal = ?, tic_cua = ? WHERE num_z = ?', [$imp, $tot, $tot, $z]);
            header('Location: torn.php?m=tancar&fet=' . $z . '&any=' . any_posat()); exit;
        }
    }
}

head($tit, 'funciones.php', true);
$sal = $m === 'canvi' ? z_abierto() : null;
$lst = $m === 'tancar' ? parcials($caj) : [];
?>
<style>
.tr{max-width:900px;margin:0 auto;display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:18px;user-select:none;-webkit-user-select:none}
.tr h1{grid-column:1/-1;margin:4px 0;color:#1a1aff}.tr .info{font-size:20px;white-space:normal;overflow:visible;padding:0;min-height:0;color:#222}.tr .lbl{font:700 22px Arial,sans-serif;color:#1a1aff;margin:16px 0 6px}
.tr .vis{height:56px;background:#fff;border:2px solid #888;font:700 34px Arial,sans-serif;text-align:right;padding:6px 12px;color:#00c}
.tr .k{display:grid;grid-template-columns:repeat(3,1fr);gap:4px}.tr .k button{height:66px;font:900 34px Arial,sans-serif;color:#1a3fbf;background:linear-gradient(#fdfdfd,#c9d3df);border:2px outset #ccc;border-radius:4px}
.tr .tbt{display:flex;gap:12px;margin-top:12px}.tr .tbt button,.tr .tbt a{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;height:72px;background:linear-gradient(#fafafa,#e8e8e8);border:2px outset #ddd;font:700 16px Arial,sans-serif;color:#1a1aff;text-decoration:none}
.tr .tbt span{font-size:28px;line-height:1}.tr .zl button{display:block;width:100%;text-align:left;font-size:18px;padding:10px 12px;margin:0 0 6px;background:#f4f4f4;color:#222;border:2px solid #ccc;border-radius:6px}
.tr .zl button.on{background:#0000f5;color:#ffe600;border-color:#0000f5}
@media(max-width:760px){.tr{grid-template-columns:1fr}}
</style>
<form method="post" id="f" class="tr" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="imp" id="imp">
<h1><?= h($tit) ?></h1>
<div>
<?php if ($err) echo '<p class="err" style="font-size:20px"><b>' . h($err) . '</b></p>'; ?>
<?php if ($m === 'canvi'): ?>
  <input type="hidden" name="z" value="<?= (int)($sal['num_z'] ?? 0) ?>">
  <p class="info">Z obert: <b><?= (int)($sal['num_z'] ?? 0) ?></b> · <?= h(term_txt()) ?></p>
  <p class="info">Es tanca aquest Z com a parcial (el calaix es compta després a <b>TANCAR Torn/Calaix</b>) i s'obre el següent.</p>
  <div class="lbl">SALDO INICIAL del calaix nou</div>
<?php else: ?>
  <input type="hidden" name="z" id="z" value="">
  <p class="info"><?= h(term_txt()) ?></p>
  <?php if (!$lst): ?><p class="info"><b>No hi ha cap torn/calaix pendent de tancar.</b></p><?php else: ?>
  <div class="lbl">Tria el torn/calaix</div><div class="zl">
  <?php foreach ($lst as $p) echo '<button type="button" data-z="' . (int)$p['y'] . '-' . (int)$p['num_z'] . '">Z ' . (int)$p['num_z'] . ' · ' . h(fecha_es($p['num_fec'])) . ' ' . h($p['num_hor']) . ' · ' . h(trim((string)$p['g_des']) ?: 'Caixer ' . (int)$p['num_cai']) . ($p['num_pend'] ? ' · Terminal ' . (int)$p['num_pend'] : '') . '</button>'; ?>
  </div><div class="lbl" id="lr">DINERS QUE RETIREM</div>
  <?php endif; ?>
<?php endif; ?>
  <div class="vis" id="vis"></div>
</div>
<div><div class="k">
<?php foreach (['7', '8', '9', '4', '5', '6', '1', '2', '3', '0', ','] as $n) echo '<button type="button" data-t="' . $n . '">' . $n . '</button>'; ?>
<button type="button" data-t="del">🗑️</button></div>
<div class="tbt"><button type="button" id="ok"><span style="color:#2aa52a">✔</span>ACEPTAR</button><a href="funciones.php"><span style="color:#e01b1b">✖</span>CANCEL.LAR</a></div></div>
</form>
<script>
const vis = document.getElementById('vis'); let t = '';
document.querySelectorAll('.k button').forEach(b => b.onclick = () => {
  const k = b.dataset.t;
  if (k === 'del') t = ''; else if (k === ',') { if (!t.includes(',')) t = (t || '0') + ','; } else if (t.length < 8 && !/,\d\d$/.test(t)) t = (t === '0' ? '' : t) + k;
  vis.textContent = t;
});
document.querySelectorAll('.zl button').forEach(b => b.onclick = () => {
  document.querySelectorAll('.zl button').forEach(x => x.classList.toggle('on', x === b));
  document.getElementById('z').value = b.dataset.z; document.getElementById('lr').textContent = 'DINERS QUE RETIREM DEL Z ' + b.dataset.z.split('-')[1];
});
document.getElementById('ok').onclick = e => {
  const z = document.getElementById('z');
  if (z && !z.value) { vis.textContent = 'Tria un Z'; setTimeout(() => vis.textContent = t, 1200); return; }
  if (t === '') { vis.textContent = 'Escriu la quantitat'; setTimeout(() => vis.textContent = t, 1200); return; }
  document.getElementById('imp').value = t.replace(',', '.'); e.currentTarget.disabled = true; document.getElementById('f').submit();
};
</script>
<?php foot();
