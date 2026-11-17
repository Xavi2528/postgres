<?php
// Clients (com FACWIN): cercador, fitxa amb dades i pestanyes Vendes, Albarà, Banc, Descompte, Agenda Telefònica,
// Tarifa Especial, Comentari, Gràfic, Factures, Format Document i Etiqueta Repartiment.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();

const CAMPS_CLI = [
    // capçalera
    'cli_raz' => ['t', 40], 'cli_nom' => ['t', 40], 'cli_per' => ['t', 25], 'cli_dom' => ['t', 40], 'cli_pob' => ['t', 40], 'cli_cpo' => ['t', 5],
    'cli_pro' => ['t', 30], 'cli_te1' => ['t', 12], 'cli_te2' => ['t', 12], 'cli_te3' => ['t', 12], 'cli_mail' => ['t', 50], 'cli_web' => ['t', 25],
    'cli_al' => ['d'], 'cli_baj' => ['d'], 'cli_dni' => ['t', 12], 'cli_con' => ['t', 9], 'cli_noi' => ['t', 20], 'cli_cen' => ['k'],
    // dades repartiment
    'cli_dom1' => ['t', 60], 'cli_pos1' => ['t', 10], 'cli_pob1' => ['t', 60], 'cli_pro1' => ['t', 40], 'cli_com1' => ['t', 60],
    // vendes
    'cli_tar' => ['k'], 'cli_esp' => ['k'], 'cli_serie' => ['k'], 'cli_dto' => ['m'], 'cli_dtot' => ['b'], 'cli_dtog' => ['b'], 'g_ctd' => ['t', 9],
    'cli_req' => ['b'], 'cli_inc' => ['b'], 'cli_ob' => ['b'], 'cli_gru' => ['k'], 'cli_gcli' => ['k'], 'cli_ven' => ['k'], 'cli_max' => ['m'],
    // albarà
    'cli_alb' => ['b'], 'cli_ialb' => ['b'], 'cli_albc' => ['b'], 'cli_porm' => ['b'], 'cli_rep' => ['k'], 'cli_rut' => ['k'], 'cli_veh' => ['k'], 'cli_repr' => ['k'],
    'cli_fes' => ['l', [0, 1, 2, 3, 4, 5, 6, 7]], 'cli_vai' => ['t', 5], 'cli_any' => ['n'], 'cli_vaf' => ['t', 5], 'cli_any1' => ['n'],
    // banc
    'cli_for' => ['k'], 'cli_ban' => ['k'], 'cli_iban' => ['t', 4], 'cli_ofi' => ['t', 5], 'cli_dc' => ['t', 2], 'cli_cta' => ['t', 12],
    'cli_pag1' => ['t', 2], 'cli_pag2' => ['t', 2], 'cli_reb' => ['b'],
    // comentari
    'cli_tex' => ['x'],
    // format document
    'cli_impe' => ['k'], 'cli_nce' => ['l', [1, 2, 3, 4, 5]], 'cli_impr' => ['k'], 'cli_ncopr' => ['l', [1, 2, 3, 4, 5]], 'cli_impf' => ['k'],
    'cli_ncop1' => ['l', [1, 2, 3, 4, 5]], 'cli_impa' => ['k'], 'cli_ncop' => ['l', [1, 2, 3, 4, 5]], 'cli_imp' => ['l', [0, 1, 2]],
];

$cod = (int)($_GET['c'] ?? 0); $nou = isset($_GET['nou']); $msg = ''; $err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if (isset($_POST['alta'])) {                       // Alta Client: codi (o el següent lliure) + Raó Social
            $nc = trim((string)($_POST['nou_cod'] ?? ''));
            $nc = $nc === '' ? (int)(q1('SELECT COALESCE(MAX(cli_cod), 0) + 1 m FROM clients')['m'] ?? 1) : (int)$nc;
            if ($nc < 1) throw new RuntimeException('Codi no vàlid.');
            if (q1('SELECT 1 x FROM clients WHERE cli_cod = ?', [$nc])) throw new RuntimeException("Ja hi ha un client amb el codi $nc.");
            $raz = trim((string)($_POST['cli_raz'] ?? '')); if ($raz === '') throw new RuntimeException('Posa la Raó Social.');
            ex('INSERT INTO clients (cli_cod, cli_raz, cli_nom, cli_al, cli_tar, cli_serie, cli_cen, cli_fes, cli_alb, cli_ialb, cli_ncop, cli_nce, cli_ncop1, cli_ncopr, cli_esp) VALUES (?,?,?,?,1,\'A\',1,\'0\',1,1,\'1\',\'1\',\'1\',\'1\',-1)',
               [$nc, mb_substr($raz, 0, 40), mb_substr($raz, 0, 40), date('Y-m-d')]);
            header('Location: clients.php?c=' . $nc . '&alta=1'); exit;
        }
        if (isset($_POST['desar'])) {
            if (!q1('SELECT 1 x FROM clients WHERE cli_cod = ?', [$cod])) throw new RuntimeException('Aquest client no existeix.');
            f_guardar('clients', CAMPS_CLI, 'cli_cod = ?', [$cod]);
            $msg = 'Client desat.';
        }
    } catch (Throwable $e) { error_log('erpweb clients: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['alta'])) $msg = 'Client donat d\'alta: completa la fitxa i desa.';

$f = [];
if (!$nou) {
    if (!$cod) $cod = (int)(q1('SELECT MIN(cli_cod) m FROM clients')['m'] ?? 0);
    $f = q1('SELECT * FROM clients WHERE cli_cod = ?', [$cod]) ?? [];
    if (!$f && $cod) $err = $err ?: "No hi ha cap client amb el codi $cod.";
}
$ant = $f ? q1('SELECT MAX(cli_cod) c FROM clients WHERE cli_cod < ?', [$cod])['c'] ?? null : null;
$seg = $f ? q1('SELECT MIN(cli_cod) c FROM clients WHERE cli_cod > ?', [$cod])['c'] ?? null : null;

head('Clients');
?>
<div class="mestre">
<aside class="cerca">
  <input type="search" id="cerca" placeholder="Cerca: codi, nom, NIF, telèfon..." autocomplete="off" data-api="api.php?f=clients" data-url="clients.php?c=" aria-label="Cercar client">
  <ul id="resultats" class="resultats" role="listbox"></ul>
</aside>

<?php if ($nou): ?>
<form method="post" class="fitxa" action="clients.php?nou=1">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="cap"><h1>Alta Client</h1><?php if ($err) echo '<span class="err" role="alert">' . h($err) . '</span>'; ?><span class="sp"></span><a class="btn sec" href="clients.php">Cancel·lar</a></div>
<p class="mut">Deixa el codi buit per posar el següent lliure (<?= (int)(q1('SELECT COALESCE(MAX(cli_cod),0)+1 m FROM clients')['m'] ?? 1) ?>).</p>
<div class="dades">
  <label class="c"><span>Codi</span><input name="nou_cod" inputmode="numeric" class="n" style="width:9ch" autofocus></label>
  <label class="c"><span>Raó Social</span><input name="cli_raz" maxlength="40" required></label>
</div>
<p><button name="alta" value="1">Donar d'alta</button></p>
</form>
<?php else: ?>
<form method="post" class="fitxa" action="clients.php?c=<?= $cod ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="cap"><h1>Clients</h1>
<?php if ($msg) echo '<span class="okmsg" role="status">' . h($msg) . '</span>'; if ($err) echo '<span class="err" role="alert">' . h($err) . '</span>'; ?>
<span class="sp"></span>
<?= $ant !== null ? '<a class="btn sec" href="clients.php?c=' . (int)$ant . '" title="Anterior">◀</a>' : '' ?><?= $seg !== null ? '<a class="btn sec" href="clients.php?c=' . (int)$seg . '" title="Següent">▶</a>' : '' ?>
<a class="btn sec" href="clients.php?nou=1">Alta Client</a>
<?php if ($f): ?><button name="desar" value="1" title="Desar (Ctrl+S)">Desar</button><?php endif; ?></div>
<?php if ($f): ?>
<div class="dades d3">
  <label class="c"><span>Codi</span><input value="<?= h($f['cli_cod']) ?>" readonly tabindex="-1" style="width:8ch"></label>
  <?= f_dat('cli_al', 'Data Alta', $f) ?><?= f_dat('cli_baj', 'Data Baixa', $f) ?>
  <?= f_txt('cli_raz', 'Raó Social', $f, 40) ?><?= f_txt('cli_dni', 'NIF', $f, 12, 14) ?><?= f_txt('cli_con', 'Subcompta', $f, 9, 12) ?>
  <?= f_txt('cli_nom', 'Nom', $f, 40) ?><?= f_txt('cli_noi', 'ROI (Nº Op. Intracomunitari)', $f, 20) ?><span></span>
  <?= f_txt('cli_per', 'Contacte', $f, 25) ?><?= f_sel('cli_cen', 'Centre Cost', $f, f_opciones('gcentro')) ?><span></span>
  <?= f_txt('cli_dom', 'Domicili', $f, 40) ?><span></span><span></span>
  <?= f_txt('cli_pob', 'Població', $f, 40) ?><?= f_txt('cli_cpo', 'C.Postal', $f, 5, 7) ?><?= f_txt('cli_pro', 'Província', $f, 30) ?>
  <div class="fila"><?= f_txt('cli_te1', 'Telèfon', $f, 12, 14) ?><?= f_txt('cli_te2', '', $f, 12, 14) ?><?= f_txt('cli_te3', '', $f, 12, 14) ?></div>
  <?= f_txt('cli_mail', 'E-mail', $f, 50) ?><?= f_txt('cli_web', 'Web', $f, 25) ?><span></span>
</div>
<h3 class="sub">Dades Repartiment</h3>
<div class="dades d3">
  <?= f_txt('cli_dom1', 'Domicili', $f, 60) ?><?= f_txt('cli_pos1', 'C.Postal', $f, 10, 8) ?><?= f_txt('cli_pob1', 'Població', $f, 60) ?>
  <?= f_txt('cli_pro1', 'Província', $f, 40) ?><?= f_txt('cli_com1', 'Contacte', $f, 60) ?><span></span>
</div>

<?php
$tarifes = f_opciones('artnomt'); $impresos = f_opciones('gimpres');
echo f_pestanyes(['v' => 'Vendes', 'a' => 'Albarà', 'b' => 'Banc', 'de' => 'Descompte', 'ag' => 'Agenda Telefònica', 'te' => 'Tarifa Especial',
                  'co' => 'Comentari', 'gr' => 'Gràfic', 'fa' => 'Factures', 'fo' => 'Format Document', 'et' => 'Etiqueta Repartiment']);
?>
<section id="v" class="pest" role="tabpanel"><div class="dues"><div>
  <?= f_sel('cli_tar', 'Tarifa', $f, $tarifes, true) ?>
  <?= f_sel('cli_esp', 'Tarifa Especial', $f, ['-1' => '(cap)'] + $tarifes, true) ?>
  <?= f_sel('cli_serie', 'Sèrie', $f, f_opciones('gserie', 'g_cod', 'g_des'), true) ?>
  <?= f_num('cli_dto', 'Descompte %', $f) ?><?= f_num('cli_max', 'Risc màxim', $f, 12) ?>
  <?= f_txt('g_ctd', 'Subcompta Descompte', $f, 9, 12) ?>
</div><div>
  <?= f_chk('cli_req', 'Recàrrec d\'Equivalència', $f) ?><?= f_chk('cli_dtot', 'Descompte sobre Tarifa', $f) ?><?= f_chk('cli_dtog', 'Descompte per Grup', $f) ?>
  <?= f_chk('cli_inc', 'Incloure (inc)', $f) ?><?= f_chk('cli_ob', 'Obrador', $f) ?>
  <?= f_sel('cli_gru', 'Grup Facturació', $f, f_opciones('gfact')) ?><?= f_sel('cli_gcli', 'Grup Client', $f, f_opciones('gclien')) ?><?= f_sel('cli_ven', 'Grup Venda', $f, f_opciones('gcliven')) ?>
</div></div></section>

<section id="a" class="pest" role="tabpanel" hidden><div class="dues"><div>
  <?= f_chk('cli_alb', 'Generar Albarans', $f) ?><?= f_chk('cli_ialb', 'Imprimir Albarà', $f) ?>
  <div class="fila"><?= f_chk('cli_albc', 'Cobrament albarà', $f) ?><?= f_chk('cli_porm', 'Crear A Compte', $f) ?></div>
  <?= f_radios('cli_fes', 'Dia Festiu', $f, ['0' => 'Cap', '1' => 'Dilluns', '2' => 'Dimarts', '3' => 'Dimecres', '4' => 'Dijous', '5' => 'Divendres', '6' => 'Dissabte', '7' => 'Diumenge']) ?>
</div><div>
  <?= f_sel('cli_rep', 'Representant', $f, f_opciones('repres')) ?><?= f_sel('cli_rut', 'Ruta', $f, f_opciones('gruta')) ?>
  <?= f_sel('cli_veh', 'Vehicle', $f, f_opciones('vehiculo', 'g_mat', 'g_des')) ?><?= f_sel('cli_repr', 'Repartidor', $f, f_opciones('reparte')) ?>
  <div class="fila"><span class="mut">Període de Vacances</span><?= f_txt('cli_vai', 'del (dd/mm)', $f, 5, 6) ?><?= f_num('cli_any', '', $f, 6) ?><?= f_txt('cli_vaf', 'al', $f, 5, 6) ?><?= f_num('cli_any1', '', $f, 6) ?></div>
</div></div></section>

<section id="b" class="pest" role="tabpanel" hidden>
  <div class="fila"><?= f_sel('cli_for', 'Tipus Pagament', $f, f_opciones('fpago')) ?><?= f_chk('cli_reb', 'Crear Previsió', $f) ?></div>
  <?= f_sel('cli_ban', 'Banc', $f, f_opciones('banco')) ?>
  <div class="fila"><?= f_txt('cli_iban', 'IBAN', $f, 4, 6) ?><?= f_txt('cli_ofi', 'Nº Oficina', $f, 5, 7) ?><?= f_txt('cli_dc', 'D.C.', $f, 2, 4) ?><?= f_txt('cli_cta', 'C/C', $f, 12, 14) ?></div>
  <div class="fila"><?= f_txt('cli_pag1', 'Dies Pagament', $f, 2, 4) ?><?= f_txt('cli_pag2', '', $f, 2, 4) ?></div>
</section>

<section id="de" class="pest" role="tabpanel" hidden>
  <?= f_rejilla(q('SELECT g.g_des, c.g_dto FROM cligru c LEFT JOIN gart g ON g.g_cod = c.g_gru WHERE c.g_cli = ? ORDER BY g.g_des', [$cod]), ['g_des' => ['Grup Article'], 'g_dto' => ['Dte', 'm']]) ?>
</section>

<section id="ag" class="pest" role="tabpanel" hidden>
  <?= f_rejilla(q('SELECT g_nom, g_te1, g_mail, g_tex FROM avisot WHERE g_tip = 1 AND g_cli = ? AND (g_emp IS NULL OR g_emp = ?) ORDER BY g_nom', [$cod, (int)empresa_actual()]),
                ['g_nom' => ['Contacte'], 'g_te1' => ['Telèfon'], 'g_mail' => ['E_Mail'], 'g_tex' => ['Comentari']]) ?>
</section>

<section id="te" class="pest" role="tabpanel" hidden>
  <?php $esp = (int)($f['cli_esp'] ?? -1); ?>
  <p class="mut"><?= $esp > 0 ? 'Preus de la tarifa ' . $esp . ' (' . h($tarifes[(string)$esp] ?? '') . ')' : 'Aquest client no té tarifa especial (pestanya Vendes).' ?></p>
  <?= $esp > 0 ? f_rejilla(q('SELECT p.art_cod, a.art_des, p.pv1, p.pv1s, p.dto1 FROM artpreu p LEFT JOIN articles a ON a.art_cod = p.art_cod WHERE p.art_tar = ? ORDER BY p.art_cod', [$esp]),
        ['art_cod' => ['Art.', 'n'], 'art_des' => ['Descripció'], 'pv1' => ['P.V.P', 'm'], 'pv1s' => ['Sense IVA', 'm'], 'dto1' => ['Dte', 'm']]) : '' ?>
</section>

<section id="co" class="pest" role="tabpanel" hidden>
  <textarea name="cli_tex" rows="10" style="width:100%" aria-label="Comentari"><?= h($f['cli_tex'] ?? '') ?></textarea>
</section>

<section id="gr" class="pest" role="tabpanel" hidden>
  <?php
  $mes = array_fill(1, 12, 0.0);
  foreach (q('SELECT MONTH(alb_fec) m, SUM(alb_pts) t FROM albcab WHERE `any` = ? AND alb_cli = ? GROUP BY MONTH(alb_fec)', [any_actual(), $cod]) as $x) $mes[(int)$x['m']] = (float)$x['t'];
  $max = max($mes) ?: 1; $noms = ['Gen', 'Feb', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Des'];
  echo '<p class="mut">Vendes (albarans) per mes, exercici ' . any_actual() . ' · total ' . number_format(array_sum($mes), 2, ',', '.') . ' €</p><div class="grafic">';
  foreach ($mes as $i => $v) echo '<div class="bar" title="' . h($noms[$i - 1] . ': ' . number_format($v, 2, ',', '.') . ' €') . '"><span style="height:' . round($v / $max * 100) . '%"></span><small>' . $noms[$i - 1] . '</small></div>';
  echo '</div>';
  ?>
</section>

<section id="fa" class="pest" role="tabpanel" hidden>
  <?= f_rejilla(q('SELECT alb_num, alb_serie, alb_fec, alb_pts, alb_ref FROM faccabc WHERE `any` = ? AND alb_cli = ? ORDER BY alb_fec DESC, alb_num DESC', [any_actual(), $cod]),
        ['alb_num' => ['Num.', 'n'], 'alb_serie' => ['Sèrie'], 'alb_fec' => ['Data', 'd'], 'alb_pts' => ['Total', 'm'], 'alb_ref' => ['Referència']], 'No hi ha factures aquest exercici.') ?>
</section>

<section id="fo" class="pest" role="tabpanel" hidden><div class="dues"><div>
  <div class="fila"><?= f_sel('cli_impe', 'Ordre d\'Entrega', $f, $impresos) ?><?= f_sel('cli_nce', 'Còpies', $f, [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5]) ?></div>
  <div class="fila"><?= f_sel('cli_impr', 'Resum Albarans', $f, $impresos) ?><?= f_sel('cli_ncopr', 'Còpies', $f, [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5]) ?></div>
  <div class="fila"><?= f_sel('cli_impf', 'Factura', $f, $impresos) ?><?= f_sel('cli_ncop1', 'Còpies', $f, [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5]) ?></div>
</div><div>
  <div class="fila"><?= f_sel('cli_impa', 'Albarà', $f, $impresos) ?><?= f_sel('cli_ncop', 'Còpies', $f, [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5]) ?></div>
  <?= f_radios('cli_imp', 'Model Factura imp. Matricial', $f, ['0' => 'Normal', '1' => 'Detallada', '2' => 'Relació']) ?>
</div></div></section>

<section id="et" class="pest" role="tabpanel" hidden>
  <?= f_rejilla(q('SELECT e.art, a.art_des, e.pvp, e.barras FROM clieti e LEFT JOIN articles a ON a.art_cod = e.art WHERE e.cli = ? ORDER BY e.art', [$cod]),
        ['art' => ['Art.', 'n'], 'art_des' => ['Descripció'], 'pvp' => ['P.V.P', 'm'], 'barras' => ['C.Barras']]) ?>
</section>
<?php endif; ?>
</form>
<?php endif; ?>
</div>
<?php foot();
