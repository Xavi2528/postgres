<?php
// Comptabilitat › Documents a Comptabilitat (2.513, com FACWIN TrasCon.pas): els documents que encara no tenen apunt.
//   Factures rebudes i emeses: a la web es comptabilitzen soles en desar-les; aquí surten les que no s'han pogut passar (falta una subcompta...) i es tornen a provar.
//   Pagaments i cobraments: venciments ja liquidats a Cobrament-Pagament. Banc contra proveïdor / client; els d'una remesa, en un sol apunt.
//   Si el banc ja té un apunt fet a mà (o amb l'Extracte bancari) del mateix import, s'avisa i surt sense marcar: «Ja hi són» només els marca com a passats.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/comptabilitat.php';
require_login();
$any = any_actual(); $e = ficha_empresa() ?? [];
$TT = ['reb' => 'Factures Rebudes', 'pag' => 'Pagaments', 'cob' => 'Cobraments', 'em' => 'Factures Emeses'];
$tp = isset($TT[$_GET['t'] ?? '']) ? (string)$_GET['t'] : 'reb'; $venc = $tp === 'pag' || $tp === 'cob'; $compra = $tp === 'reb' || $tp === 'pag';
$D = fn($k, $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET[$k] ?? '')) ? (string)$_GET[$k] : $def;
$des = $D('des', substr((string)($e['g_fei'] ?? ''), 0, 10) ?: "$any-01-01"); $fin = $D('fin', substr((string)($e['g_fef'] ?? ''), 0, 10) ?: "$any-12-31");
$self = 'doccompta.php?' . http_build_query(['t' => $tp, 'des' => $des, 'fin' => $fin]);
$err = ''; $msg = (string)($_SESSION['dc_msg'] ?? ''); $mals = (array)($_SESSION['dc_mals'] ?? []); unset($_SESSION['dc_msg'], $_SESSION['dc_mals']);
$tf = $compra ? 'facmc' : 'faccabc'; $wb = veu_serie() ? '' : " AND COALESCE(f.alb_serie, '') <> '" . SERIE_PRIVADA . "'";

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if (in_array($any, anys_tancats(), true)) throw new RuntimeException(sprintf(t('L\'exercici %d està tancat: no es pot fer.'), $any));
        $sel = array_values(array_unique(array_filter(explode("\n", str_replace("\r", '', (string)($_POST['sel'] ?? ''))), 'strlen')));
        if (!$sel) throw new RuntimeException(t('Marca algun document.'));
        $marcar = $venc && ($_POST['accio'] ?? '') === 'marcar'; $fets = 0; $mals = [];
        set_time_limit(300);
        foreach ($sel as $k) {
            $nomK = $k;
            try {
                if ($venc) {
                    db()->beginTransaction();
                    $g = cont_venc_grups($any, $compra, $des, $fin, $k)[$k] ?? null;
                    if (!$g) { db()->rollBack(); continue; }                                      // ja s'ha passat mentrestant
                    $nomK = $g['rem'] > 0 ? t('Remesa') . ' ' . $g['rem'] : trim($g['vs'][0]['alb_clave'] . ' ' . $g['vs'][0]['nom']);
                    if ($marcar) { cont_venc_marcar($compra, $g); $m = ''; } else $m = cont_venciments($any, $compra, $g);
                    if ($m === '') db()->commit(); else db()->rollBack();
                } else {
                    if (!q1("SELECT 1 x FROM `$tf` f WHERE f.`any` = ? AND f.alb_clave = ? AND COALESCE(f.alb_cont, '') = ''$wb", [$any, $k])) continue;
                    $m = $compra ? cont_factura_rebuda($any, $k) : cont_factura_emesa($any, $k);
                }
                if ($m === '') $fets++; else $mals[$nomK] = $m;
            } catch (Throwable $x) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb doccompta ' . $k . ': ' . $x->getMessage()); $mals[$nomK] = $x instanceof PDOException ? motivo_bd($x) : $x->getMessage(); }
        }
        registre($marcar ? 'doccompta_marcar' : 'doccompta_passar', sprintf('exercici %d · %s · %d fets · %d no', $any, $tp, $fets, count($mals)));
        $_SESSION['dc_msg'] = ($marcar ? t('Marcats com a passats a comptabilitat') : t('Passats a comptabilitat')) . ': ' . $fets . '.'; $_SESSION['dc_mals'] = array_slice($mals, 0, 300, true);
        header('Location: ' . $self); exit;
    } catch (Throwable $x) { error_log('erpweb doccompta: ' . $x->getMessage()); $err = $x instanceof PDOException ? motivo_bd($x) : $x->getMessage(); }
}
$files = []; $tot = 0.0; $pend = [];
try {
    $pend = cont_pendents($any);
    if ($venc) {
        $gs = cont_venc_grups($any, $compra, $des, $fin);
        // apunts del banc sense document, per avisar dels que sembla que ja hi són (mateix banc, mateix import, 7 dies amunt o avall)
        $bk = []; $cts = array_values(array_unique(array_column($gs, 'cta')));
        if ($cts) foreach (q('SELECT lin_cta, lin_fec, lin_clave, COALESCE(lin_deb, 0) d, COALESCE(lin_hab, 0) h FROM diario WHERE `any` = ? AND COALESCE(lin_tras, \'\') = \'\' AND lin_cta IN (' . implode(',', array_fill(0, count($cts), '?')) . ')' . (veu_serie() ? '' : " AND COALESCE(lin_ser, '') <> '" . SERIE_PRIVADA . "'"), array_merge([$any], $cts)) as $x)
            $bk[$x['lin_cta'] . '|' . number_format($compra ? $x['h'] - $x['d'] : $x['d'] - $x['h'], 2, '.', '')][] = [strtotime((string)$x['lin_fec']), (string)$x['lin_clave']];
        foreach ($gs as $k => $g) {
            $ja = ''; foreach ($bk[$g['cta'] . '|' . number_format($g['tot'], 2, '.', '')] ?? [] as [$ts, $cl]) if (abs($ts - strtotime($g['fec'])) <= 7 * 86400) { $ja = $cl; break; }
            $v = $g['vs'][0];
            $files[] = ['k' => $k, 'doc' => $g['rem'] > 0 ? t('Remesa') . ' ' . $g['rem'] . ' (' . count($g['vs']) . ')' : (string)$v['alb_clave'], 'fec' => $g['fec'], 'cod' => $g['rem'] > 0 ? '' : (string)$v['alb_cli'], 'nom' => $g['rem'] > 0 ? implode(', ', array_slice(array_unique(array_column($g['vs'], 'nom')), 0, 3)) . '…' : (string)$v['nom'], 'cta' => $g['cta'], 'imp' => $g['tot'], 'ja' => $ja, 'u' => ''];
        }
    } else foreach (q("SELECT f.alb_clave, f.alb_fec, f.alb_cli, f.alb_pts, " . ($compra ? 'p.g_des' : 'p.cli_raz') . " nom, p.cli_con con FROM `$tf` f LEFT JOIN " . ($compra ? 'proveed p ON p.g_cod' : 'clients p ON p.cli_cod') . " = f.alb_cli WHERE f.`any` = ? AND COALESCE(f.alb_cont, '') = '' AND f.alb_fec BETWEEN ? AND ?$wb ORDER BY f.alb_fec, f.alb_serie, f.alb_num", [$any, $des, $fin]) as $f)
        $files[] = ['k' => (string)$f['alb_clave'], 'doc' => (string)$f['alb_clave'], 'fec' => substr((string)$f['alb_fec'], 0, 10), 'cod' => (string)$f['alb_cli'], 'nom' => (string)$f['nom'], 'cta' => trim((string)$f['con']), 'imp' => (float)$f['alb_pts'], 'ja' => '',
                    'u' => $compra ? 'compra.php?t=fac&k=' . rawurlencode((string)$f['alb_clave']) : 'factura.php?k=' . rawurlencode((string)$f['alb_clave'])];
    foreach ($files as $x) $tot += $x['imp'];
} catch (Throwable $x) { error_log('erpweb doccompta: ' . $x->getMessage()); $err = $err ?: motivo_bd($x); }
$E = fn($x) => number_format((float)$x, 2, ',', '.');
head('Documents a Comptabilitat');
finestra('Documents a Comptabilitat', 'apunt', [['apunt', "Entrada d'Apunts", 'href:apunts.php'], '|', ['exit', 'Sortir', 'href:inici.php']],
    ($msg !== '' ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err !== '' ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : ''));
?>
<style>
.dc table{border-collapse:collapse;width:100%;background:#fff;color:#000}.dc th{position:sticky;top:0;background:#e8eef7;color:#000;text-align:left;padding:5px 7px}.dc td{padding:4px 7px;border-bottom:1px solid #e3e8f0}.dc .n{text-align:right;white-space:nowrap}
.dc tr.ja td{background:#fff6e0}.dc .rejd{max-height:calc(100vh - 330px);min-height:140px;overflow:auto;border:1px solid #d5deea}.dc .mal{background:#fde8e6;border:1px solid #e9a39c;border-radius:6px;padding:8px 12px;margin:0 0 8px;color:#000;max-height:170px;overflow:auto}.dc .peu{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-top:8px}.dc .peu button{color:#000;font-size:15px;padding:7px 14px}.dc input[type=checkbox]{width:18px;height:18px}
</style>
<div class="dc">
<nav class="gfmodes"><?php foreach ($TT as $k => $tx) echo '<a href="' . h('doccompta.php?' . http_build_query(['t' => $k, 'des' => $des, 'fin' => $fin])) . '"' . ($k === $tp ? ' class="on"' : '') . '>' . h(t($tx)) . ' (' . (int)($pend[$k] ?? 0) . ')</a>'; ?></nav>
<form method="get" action="doccompta.php" class="fila" style="align-items:end;margin:6px 0"><input type="hidden" name="t" value="<?= $tp ?>">
  <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="des" value="<?= h($des) ?>"></label><label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label><button type="submit">🔍 <?= h(t('Veure')) ?></button></form>
<?php if ($mals) { echo '<div class="mal"><b>' . h(t('No s\'han pogut passar')) . ':</b>'; foreach ($mals as $k => $m) echo '<div><b>' . h((string)$k) . '</b> · ' . h((string)$m) . '</div>'; echo '</div>'; } ?>
<p class="mut" style="margin:4px 0"><?= h($venc ? t('Cobraments i pagaments ja fets que no tenen apunt. En groc, els que sembla que ja són al banc (apunt fet a mà o amb l\'extracte): no surten marcats perquè no es comptabilitzin dues vegades.')
      : t('Les factures es comptabilitzen soles en desar-les. Aquí surten les que no tenen apunt; si no es poden passar, diu què els falta.')) ?></p>
<div class="rejd"><table><thead><tr><th><input type="checkbox" id="dctot" title="<?= h(t('Marcar-los tots')) ?>"></th><th><?= h(t('Document')) ?></th><th><?= h(t('Data')) ?></th><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Nom')) ?></th><th><?= h(t($venc ? 'Banc' : 'Subcompta')) ?></th><th class="n"><?= h(t('Import')) ?></th><?= $venc ? '<th>' . h(t('Apunt semblant')) . '</th>' : '' ?></tr></thead><tbody>
<?php foreach ($files as $x) echo '<tr' . ($x['ja'] !== '' ? ' class="ja"' : '') . '><td><input type="checkbox" class="dcx" value="' . h($x['k']) . '" data-i="' . round($x['imp'], 2) . '"' . ($x['ja'] === '' ? ' checked' : '') . '></td><td>' . ($x['u'] !== '' ? '<a href="' . h($x['u']) . '">' . h($x['doc']) . '</a>' : h($x['doc'])) . '</td><td>' . date('d/m/Y', strtotime($x['fec'])) . '</td><td class="n">' . h($x['cod']) . '</td><td>' . h($x['nom']) . '</td><td>' . h($x['cta']) . '</td><td class="n">' . $E($x['imp']) . '</td>'
        . ($venc ? '<td>' . ($x['ja'] !== '' ? '<a href="apunts.php?s=' . h(rawurlencode($x['ja'][0])) . '&amp;n=' . (int)substr($x['ja'], 1) . '">' . h($x['ja']) . '</a>' : '') . '</td>' : '') . '</tr>';
      if (!$files) echo '<tr><td colspan="8">✔ ' . h(t('No hi ha cap document pendent de comptabilitzar entre aquestes dates.')) . '</td></tr>'; ?>
</tbody></table></div>
<?php if ($files): ?>
<form method="post" action="<?= h($self) ?>" id="fdc" class="peu" data-p1="<?= h(t('Es faran els apunts de %n documents (%i €). És correcte?')) ?>" data-p2="<?= h(t('%n documents (%i €) quedaran com a passats SENSE fer cap apunt, perquè ja hi són. És correcte?')) ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="sel"><input type="hidden" name="accio">
  <b id="dcs"></b>
  <button type="button" data-a="passar">✔ <?= h(t('Passar a comptabilitat')) ?></button>
  <?php if ($venc): ?><button type="button" data-a="marcar">☑ <?= h(t('Ja hi són: només marcar-los')) ?></button><?php endif; ?>
</form>
<script>
(function () {
  var f = document.getElementById('fdc'), xs = [].slice.call(document.querySelectorAll('.dcx')), tot = document.getElementById('dctot');
  function tria() { return xs.filter(function (x) { return x.checked; }); }
  function eur(l) { return l.reduce(function (s, x) { return s + parseFloat(x.dataset.i); }, 0).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function pinta() { var l = tria(); document.getElementById('dcs').textContent = l.length + ' / ' + xs.length + ' · ' + eur(l) + ' €'; tot.checked = l.length === xs.length; }
  tot.addEventListener('change', function () { xs.forEach(function (x) { x.checked = tot.checked; }); pinta(); });
  xs.forEach(function (x) { x.addEventListener('change', pinta); }); pinta();
  f.addEventListener('click', function (ev) {
    var b = ev.target.closest('button[data-a]'), l = tria(); if (!b || !l.length) return;
    window.erpPregunta((b.dataset.a === 'marcar' ? f.dataset.p2 : f.dataset.p1).replace('%n', l.length).replace('%i', eur(l))).then(function (si) {
      if (!si) return; f.sel.value = l.map(function (x) { return x.value; }).join('\n'); f.accio.value = b.dataset.a; f.querySelectorAll('button').forEach(function (x) { x.disabled = true; }); f.submit();
    });
  });
})();
</script>
<?php endif; ?>
</div>
<?php finestra_fi(); foot();
