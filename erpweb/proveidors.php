<?php
// Proveïdors (com FACWIN, GProveed.dfm): capçalera i pestanyes Dades Factura, Agenda Telefònica, Format Documents,
// Factura (factures rebudes del proveïdor i les seves línies) i Gràfic. Taula proveed.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();

const CAMPS_PROV = [
    // capçalera
    'g_des' => ['t', 40], 'g_nom' => ['t', 40], 'g_dom' => ['t', 40], 'g_pob' => ['t', 40], 'g_pro' => ['t', 30], 'g_cpo' => ['t', 5],
    'g_te1' => ['t', 12], 'g_te2' => ['t', 12], 'g_te3' => ['t', 12], 'g_mail' => ['t', 90], 'g_al' => ['d'], 'g_baj' => ['d'],
    'cli_con' => ['t', 9], 'g_dni' => ['t', 12], 'g_per' => ['t', 30],
    // dades factura
    'g_ob' => ['b'], 'g_req' => ['b'], 'cli_serie' => ['k'], 'cli_dto' => ['m'], 'g_ctd' => ['t', 9], 'cli_reb' => ['b'],
    'cli_for' => ['k'], 'cli_pag1' => ['t', 2], 'cli_pag2' => ['t', 2], 'g_ver' => ['b'], 'g_mat' => ['b'], 'g_par' => ['t', 9], 'cli_cen' => ['k'],
    // format documents
    'g_impc' => ['k'], 'g_impa' => ['k'], 'g_impf' => ['k'],
];

$cod = (int)($_GET['c'] ?? 0); $nou = isset($_GET['nou']); $msg = ''; $err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if (isset($_POST['alta'])) {
            $nc = trim((string)($_POST['nou_cod'] ?? ''));
            $nc = $nc === '' ? (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 m FROM proveed')['m'] ?? 1) : (int)$nc;
            if ($nc < 1) throw new RuntimeException('Codi no vàlid.');
            if (q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$nc])) throw new RuntimeException("Ja hi ha un proveïdor amb el codi $nc.");
            $raz = trim((string)($_POST['g_des'] ?? '')); if ($raz === '') throw new RuntimeException('Posa la Raó Social.');
            ex("INSERT INTO proveed (g_cod, g_des, g_nom, g_al, cli_serie) VALUES (?,?,?,?,'A')", [$nc, mb_substr($raz, 0, 40), mb_substr($raz, 0, 40), date('Y-m-d')]);
            header('Location: proveidors.php?c=' . $nc . '&alta=1'); exit;
        }
        if (isset($_POST['desar'])) {
            if (!q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$cod])) throw new RuntimeException('Aquest proveïdor no existeix.');
            f_guardar('proveed', CAMPS_PROV, 'g_cod = ?', [$cod]);
            $msg = 'Proveïdor desat.';
        }
    } catch (Throwable $e) { error_log('erpweb proveidors: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['alta'])) $msg = 'Proveïdor donat d\'alta: completa la fitxa i desa.';

$f = [];
try {
    if (!$nou) {
        if (!$cod) $cod = (int)(q1('SELECT MIN(g_cod) m FROM proveed')['m'] ?? 0);
        $f = q1('SELECT * FROM proveed WHERE g_cod = ?', [$cod]) ?? [];
        if (!$f && $cod) $err = $err ?: "No hi ha cap proveïdor amb el codi $cod.";
    }
} catch (Throwable $e) { error_log('erpweb proveidors: ' . $e->getMessage()); $err = motivo_bd($e); }
$ant = $f ? (q1('SELECT MAX(g_cod) c FROM proveed WHERE g_cod < ?', [$cod])['c'] ?? null) : null;
$seg = $f ? (q1('SELECT MIN(g_cod) c FROM proveed WHERE g_cod > ?', [$cod])['c'] ?? null) : null;

head('Proveïdors');
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
finestra('Proveïdors', 'proveidors', [
    ['pdf', 'Document PDF del proveïdor', $f ? 'pdf:pdf.php?t=prov&c=' . $cod : null], ['refrescar', 'Desfer els canvis', $nou ? 'href:proveidors.php' : 'href:proveidors.php?c=' . $cod], ['llistat', 'Llistat Proveïdors'],
    ['nou', 'Alta Proveïdor', 'href:proveidors.php?nou=1'], ['esborrar', 'Esborrar'],
    ['desar', 'Desar (Ctrl+S)', $nou ? 'submit:alta' : 'submit:desar'], ['cercar', 'Cercar (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
finestra_cerca('Cercar proveïdor', 'api.php?f=proveidors', 'proveidors.php?c=', 'Codi, nom, NIF, telèfon...');
?>
<?php if ($nou): ?>
<form method="post" id="fitxa" class="fitxa" action="proveidors.php?nou=1">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<p class="mut"><?= h(t('Alta Proveïdor')) ?>: <?= h(t('deixa el codi buit per posar el següent lliure')) ?> (<?= (int)(q1('SELECT COALESCE(MAX(g_cod),0)+1 m FROM proveed')['m'] ?? 1) ?>).</p>
<div class="ccap"><div class="col">
  <label class="c"><span><?= h(t('Codi')) ?></span><input name="nou_cod" inputmode="numeric" class="n" style="width:9ch" autofocus></label>
  <label class="c"><span><?= h(t('Raó Social')) ?></span><input name="g_des" maxlength="40" required style="width:40ch"></label>
</div></div>
</form>
<?php else: ?>
<form method="post" id="fitxa" class="fitxa" action="proveidors.php?c=<?= $cod ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="ccap">
 <div class="col">
  <div class="fila"><label class="c"><span><?= h(t('Codi')) ?></span><input id="codi" value="<?= $f ? h($f['g_cod']) : '' ?>" inputmode="numeric" class="n" style="width:8ch" data-anar="proveidors.php?c=" title="<?= h(t('Escriu un codi i prem Enter')) ?>"<?= $f ? '' : ' autofocus' ?>></label>
<?php if ($f): ?>
   <?= f_dat('g_al', 'Data Alta', $f) ?><?= f_dat('g_baj', 'Data Baixa', $f) ?></div>
  <div class="fila"><?= f_txt('g_des', 'Raó Social', $f, 40, 36) ?><?= f_txt('cli_con', 'Subcompta', $f, 9, 10) ?></div>
  <div class="fila"><?= f_txt('g_nom', 'Nom', $f, 40, 36) ?><?= f_txt('g_dni', 'CIF', $f, 12, 12) ?></div>
  <div class="fila"><?= f_txt('g_dom', 'Domicili', $f, 40, 36) ?><?= f_txt('g_per', 'Contacte', $f, 30, 30) ?></div>
  <div class="fila"><?= f_txt('g_pob', 'Població', $f, 40, 36) ?><?= f_txt('g_cpo', 'C.Postal', $f, 5, 6) ?></div>
  <div class="fila"><?= f_txt('g_pro', 'Província', $f, 30, 24) ?></div>
  <div class="fila"><?= f_txt('g_te1', 'Telèfon', $f, 12, 13) ?><?= f_txt('g_te2', '', $f, 12, 13) ?><?= f_txt('g_te3', 'Fax', $f, 12, 13) ?></div>
  <div class="fila"><?= f_txt('g_mail', 'E-mail', $f, 90, 40) ?></div>
 </div>
 <div class="navega">
  <?= $ant !== null ? '<a href="proveidors.php?c=' . (int)$ant . '" title="' . h(t('Anterior')) . '">' . icona_f('ant', 34) . '</a>' : '<span class="off">' . icona_f('ant', 34) . '</span>' ?>
  <?= $seg !== null ? '<a href="proveidors.php?c=' . (int)$seg . '" title="' . h(t('Següent')) . '">' . icona_f('seg', 34) . '</a>' : '<span class="off">' . icona_f('seg', 34) . '</span>' ?>
 </div>
<?php else: ?>
  </div></div>
<?php endif; ?>
</div>
<?php if ($f):
    $impresos = f_opciones('gimpres');
    echo f_pestanyes(['df' => 'Dades Factura', 'ag' => 'Agenda Telefònica', 'fo' => 'Format Documents', 'fa' => 'Factura', 'gr' => 'Gràfic']);
?>
<section id="df" class="pest" role="tabpanel"><div class="dues"><div>
  <div class="fila"><?= f_chk('g_ob', 'Obrador', $f) ?><?= f_chk('g_req', 'R.Equivalència', $f) ?></div>
  <div class="fila"><?= f_sel('cli_serie', 'Sèrie', $f, f_opciones('gserie', 'g_cod', 'g_des'), true) ?><?= f_num('cli_dto', 'Dte', $f, 6) ?><?= f_txt('g_ctd', 'Subcompta Dte', $f, 9, 10) ?></div>
  <?= f_sel('cli_for', 'Tipus Pagament', $f, f_opciones('fpago')) ?>
  <div class="fila"><?= f_chk('g_ver', 'Veure Previsió', $f) ?><?= f_chk('g_mat', 'Factura per Totals', $f) ?></div>
  <?= f_sel('cli_cen', 'Centre Cost', $f, f_opciones('gcentro')) ?>
</div><div>
  <?= f_chk('cli_reb', 'Crear Previsió', $f) ?>
  <div class="fila"><?= f_txt('cli_pag1', 'Dies Pagament', $f, 2, 4) ?><?= f_txt('cli_pag2', '', $f, 2, 4) ?></div>
  <?= f_txt('g_par', 'Contrapartida', $f, 9, 10) ?>
</div></div></section>

<section id="ag" class="pest" role="tabpanel" hidden>
  <?= f_rejilla_q('SELECT g_nom, g_te1, g_mail, g_tex FROM avisot WHERE g_tip = 2 AND g_cli = ? ORDER BY g_nom', [$cod],
                ['g_nom' => ['Nom'], 'g_te1' => ['Telèfon'], 'g_mail' => ['E-mail'], 'g_tex' => ['Comentari']]) ?>
</section>

<section id="fo" class="pest" role="tabpanel" hidden>
  <?= f_sel('g_impc', 'Comandes', $f, $impresos) ?><?= f_sel('g_impa', 'Alb. Compra', $f, $impresos) ?><?= f_sel('g_impf', 'Factura', $f, $impresos) ?>
</section>

<section id="fa" class="pest" role="tabpanel" hidden>
  <?php
  // Factures rebudes del proveïdor (exercici actual). En clicar-ne una, se'n veuen les línies i "Tornar a les factures" torna a la llista.
  $fac = (string)($_GET['fac'] ?? '');
  $fs = []; try { $fs = q('SELECT alb_clave, alb_num, alb_serie, alb_veh, alb_fec, alb_pts, alb_ref FROM facmc WHERE `any` = ? AND alb_cli = ? ORDER BY alb_fec DESC, alb_serie, alb_num DESC', [any_actual(), $cod]); }
  catch (Throwable $e) { echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; }
  $sel = null; foreach ($fs as $x) if ((string)$x['alb_clave'] === $fac) $sel = $x;
  $data = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
  if ($sel) {
      echo '<div class="tornar"><a href="proveidors.php?c=' . $cod . '" data-pest="fa">◀ ' . h(t('Tornar a les factures')) . '</a><b>' . h(t('Factura')) . ' ' . h($sel['alb_serie'] . '-' . $sel['alb_num'])
         . ($sel['alb_veh'] ? ' (' . h($sel['alb_veh']) . ')' : '') . '</b><span>' . h($data($sel['alb_fec'])) . '</span><b>' . h(number_format((float)$sel['alb_pts'], 2, ',', '.')) . ' €</b>'
         . '<a href="#" data-pdf="pdf.php?t=fcomp&amp;k=' . h(rawurlencode((string)$sel['alb_clave'])) . '" data-titol="' . h(t('Factura') . ' ' . $sel['alb_serie'] . '-' . $sel['alb_num']) . '">' . icona_f('pdf', 18) . ' ' . h(t('Veure PDF')) . '</a></div>';
      echo f_rejilla_q('SELECT lin_art, lin_des, lin_uni, lin_env, lin_can, lin_pre, lin_dto, lin_imp FROM facml WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [any_actual(), $fac],
          ['lin_art' => ['Art.', 'n'], 'lin_des' => ['Descripció'], 'lin_uni' => ['Caixa', 'm'], 'lin_env' => ['Env.', 'm'], 'lin_can' => ['Quantitat', 'm'], 'lin_pre' => ['Preu', 'm'], 'lin_dto' => ['Dte', 'm'], 'lin_imp' => ['Total', 'm']]);
  } else {
      echo '<div class="rej"><table><thead><tr><th class="n">' . h(t('Num.')) . '</th><th>' . h(t('Sèrie')) . '</th><th>' . h(t('Fra.')) . '</th><th>' . h(t('Data')) . '</th><th class="n">' . h(t('Total')) . '</th><th>' . h(t('Referència')) . '</th><th>PDF</th></tr></thead><tbody>';
      if (!$fs) echo '<tr><td colspan="7" class="mut">' . h(t('No hi ha factures aquest exercici.')) . '</td></tr>';
      foreach ($fs as $x) {
          $url = 'proveidors.php?c=' . $cod . '&fac=' . rawurlencode((string)$x['alb_clave']);
          echo '<tr class="clic" data-url="' . h($url) . '" title="' . h(t('Veure les línies')) . '"><td class="n"><a href="' . h($url) . '">' . h($x['alb_num']) . '</a></td><td>' . h($x['alb_serie']) . '</td><td>' . h($x['alb_veh']) . '</td><td>'
             . h($data($x['alb_fec'])) . '</td><td class="n">' . h(number_format((float)$x['alb_pts'], 2, ',', '.')) . '</td><td>' . h($x['alb_ref']) . '</td><td class="ic"><a href="#" data-pdf="pdf.php?t=fcomp&amp;k=' . h(rawurlencode((string)$x['alb_clave'])) . '" data-titol="' . h(t('Factura') . ' ' . $x['alb_serie'] . '-' . $x['alb_num']) . '" title="' . h(t('Veure PDF')) . '">' . icona_f('pdf', 18) . '</a></td></tr>';
      }
      echo '</tbody></table></div>';
  }
  ?>
</section>

<section id="gr" class="pest" role="tabpanel" hidden>
  <?php
  $mes = array_fill(1, 12, 0.0);
  try { foreach (q('SELECT MONTH(alb_fec) m, SUM(alb_pts) t FROM facmc WHERE `any` = ? AND alb_cli = ? GROUP BY MONTH(alb_fec)', [any_actual(), $cod]) as $x) $mes[(int)$x['m']] = (float)$x['t']; } catch (Throwable $e) {}
  $max = max($mes) ?: 1; $noms = ['Gen', 'Feb', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Des'];
  echo '<p class="mut">' . h(t('Compres (factures) per mes')) . ', ' . h(t('exercici')) . ' ' . any_actual() . ' · total ' . number_format(array_sum($mes), 2, ',', '.') . ' €</p><div class="grafic">';
  foreach ($mes as $i => $v) echo '<div class="bar" title="' . h($noms[$i - 1] . ': ' . number_format($v, 2, ',', '.') . ' €') . '"><span style="height:' . round($v / $max * 100) . '%"></span><small>' . $noms[$i - 1] . '</small></div>';
  echo '</div>';
  ?>
</section>
<?php endif; ?>
</form>
<?php endif; ?>
<?php finestra_fi(); foot();
