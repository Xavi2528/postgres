<?php
// Clients (com FACWIN): cercador, fitxa amb dades i pestanyes Vendes, Albarà, Banc, Descompte, Agenda Telefònica,
// Tarifa Especial, Comentari, Gràfic, Factures, Format Document i Etiqueta Repartiment.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/rejilles.php';   // rejilles editables: Descompte, Agenda Telefònica, Etiqueta Repartiment
require __DIR__ . '/inc/client_tot.php';   // i clients_sensenom.php
require __DIR__ . '/inc/clients_caixa.php';   // 2.537: colors del quadre; 2.539: client de caixa = botiga
require_login();
require __DIR__ . '/inc/efactura_env.php'; cli_efac_col();   // 2.666: casella «Factura electrònica (XML)» (columna cli_efac)
if (isset($_GET['sensenom'])) { clients_sense_nom(); exit; }   // 2.532: esborrar els clients sense nom
if (isset($_GET['botiga'])) { client_botiga((int)$_GET['botiga']); exit; }   // 2.539: botiga sense client

const CAMPS_CLI = [
    // capçalera
    'cli_raz' => ['t', 40], 'cli_nom' => ['t', 40], 'cli_per' => ['t', 25], 'cli_dom' => ['t', 40], 'cli_pob' => ['t', 40], 'cli_cpo' => ['t', 5],
    'cli_pro' => ['t', 30], 'cli_te1' => ['t', 12], 'cli_te2' => ['t', 12], 'cli_te3' => ['t', 12], 'cli_mail' => ['t', 50], 'cli_web' => ['t', 25],
    'cli_al' => ['d'], 'cli_baj' => ['d'], 'cli_dni' => ['t', 12], 'cli_con' => ['t', 9], 'cli_noi' => ['t', 20], 'cli_cen' => ['k'],
    // dades repartiment
    'cli_dom1' => ['t', 60], 'cli_pos1' => ['t', 10], 'cli_pob1' => ['t', 60], 'cli_pro1' => ['t', 40], 'cli_com1' => ['t', 60],
    // vendes
    'cli_tar' => ['k'], 'cli_esp' => ['k'], 'cli_serie' => ['k'], 'cli_dto' => ['m'], 'cli_dtot' => ['b'], 'cli_dtog' => ['b'], 'g_ctd' => ['t', 9],
    'cli_req' => ['b'], 'cli_inc' => ['b'], 'cli_ob' => ['b'], 'cli_efac' => ['b'], 'cli_gru' => ['k'], 'cli_gcli' => ['k'], 'cli_ven' => ['k'], 'cli_max' => ['m'],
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
        // 2.534 (l'usuari): paperera: SEMPRE demana la contrasenya. Sense moviments s'esborra; amb alguna cosa al seu compte, la del treballador
        // només dona de baixa i la llave maestra ho esborra tot (inc/client_tot.php). esb_mira = què passarà (JSON, no toca res)
        if (in_array($_POST['accio'] ?? '', ['esb_mira', 'esborrar'], true)) {
            $mira = $_POST['accio'] === 'esb_mira';
            try {
                $r = q1('SELECT cli_baj FROM clients WHERE cli_cod = ?', [$cod]); if ($cod < 1 || !$r) throw new RuntimeException('Aquest client no existeix.');
                $cl = trim((string)($_POST['mestra_esb'] ?? ''));
                if (freno_bloqueado('esb') && !es_maestra($cl)) throw new RuntimeException('Massa intents. Espera 15 minuts.');
                if (!clau_operador($cl)) { freno_fallo('esb'); usleep(600000); throw new RuntimeException('Contrasenya incorrecta: no s\'ha esborrat res.'); }
                freno_ok('esb'); $mestra = es_maestra($cl);
                if ($mira) {
                    $u = csn_usos([$cod])[$cod] ?? []; $o = $u && $mestra ? cli_penja($cod) : null;
                    json_out(['ok' => true, 'mestra' => $mestra, 'te' => $u ? ($o ? (cli_penja_text($o, $u) ?: csn_noms($u)) : csn_noms($u)) : '', 'bloq' => $o ? implode(' · ', $o['bloq']) : '', 'baixa' => !empty($r['cli_baj']) && (string)$r['cli_baj'] <= date('Y-m-d')]);
                }
                if (!empty($_POST['tot'])) { if (!$mestra) throw new RuntimeException('Cal la llave maestra.'); cli_esborrar_tot($cod); $esb = [$cod]; }
                else [$esb] = cli_treure([$cod], true);
            } catch (Throwable $e) {
                if (!$mira) throw $e;
                error_log('erpweb clients esb_mira: ' . $e->getMessage()); json_out(['ok' => false, 'error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]);
            }
            header('Location: clients.php?' . ($esb ? 'esborrat=' . $cod : 'c=' . $cod . '&baixat=1')); exit;
        }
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
            $existeix = (bool)q1('SELECT 1 x FROM clients WHERE cli_cod = ?', [$cod]);
            if (!$existeix && (empty($_POST['alta_nova']) || $cod < 1)) throw new RuntimeException('Aquest client no existeix.');
            $raz = trim((string)($_POST['cli_raz'] ?? ''));
            if ($raz === '' && (!$existeix || trim((string)($_POST['cli_nom'] ?? '')) === '')) throw new RuntimeException('Posa la Raó Social.');
            db()->beginTransaction();
            // Client nou (s'ha escrit un codi que no existia): es dona d'alta en desar, com FACWIN
            if (!$existeix) ex('INSERT INTO clients (cli_cod, cli_raz, cli_nom, cli_al, cli_tar, cli_serie, cli_cen, cli_fes, cli_alb, cli_ialb, cli_ncop, cli_nce, cli_ncop1, cli_ncopr, cli_esp) VALUES (?,?,?,?,1,\'A\',1,\'0\',1,1,\'1\',\'1\',\'1\',\'1\',-1)',
                [$cod, mb_substr($raz, 0, 40), mb_substr($raz, 0, 40), date('Y-m-d')]);
            f_guardar('clients', CAMPS_CLI, 'cli_cod = ?', [$cod]);
            cli_desar_rejilles($cod);   // Descompte, Agenda Telefònica, Etiqueta Repartiment
            db()->commit();
            if (!empty($_POST['seguent'])) { header('Location: clients.php?desat=' . $cod); exit; }   // Esc → desar: torna a la pantalla en blanc
            $msg = $existeix ? 'Client desat.' : 'Client donat d\'alta.';
        }
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb clients: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['alta'])) $msg = 'Client donat d\'alta: completa la fitxa i desa.';

if (isset($_GET['esborrat'])) $msg = 'Client esborrat.';
if (isset($_GET['baixat']) && !$msg && !$err) $msg = 'Client donat de baixa.';
if (isset($_GET['desat'])) $msg = 'Client ' . (int)$_GET['desat'] . ' desat.';

// Com FACWIN: s'entra amb la pantalla en blanc; s'escriu un codi: si existeix es modifica, si no, és un client nou (s'afegeix en desar)
$f = []; $altaNova = false;
if (!$nou && $cod > 0) {
    $f = q1('SELECT * FROM clients WHERE cli_cod = ?', [$cod]) ?? [];
    if (!$f) {
        $altaNova = true;
        foreach (q('SHOW COLUMNS FROM clients') as $c) $f[$c['Field']] = null;
        $f = array_merge($f, ['cli_cod' => $cod, 'cli_al' => date('Y-m-d'), 'cli_tar' => 1, 'cli_serie' => 'A', 'cli_cen' => 1, 'cli_fes' => '0', 'cli_alb' => 1, 'cli_ialb' => 1,
                              'cli_ncop' => '1', 'cli_nce' => '1', 'cli_ncop1' => '1', 'cli_ncopr' => '1', 'cli_esp' => -1]);
        if (!$msg && !$err) $msg = "Client nou $cod: omple la fitxa i desa.";
    }
} elseif (!$nou) $cod = 0;
// Sense codi: la fitxa sencera amb tots els camps en blanc (només s'hi pot escriure el codi; erp.js bloqueja la resta amb data-buida)
$buida = false;
if (!$nou && !$f) $buida = true;   // 2.251 (l'usuari, norma general): sense codi, el quadre de noms (inc/llista_quadre.php) en comptes de la fitxa en blanc
$ant = $f && !$buida ? q1('SELECT MAX(cli_cod) c FROM clients WHERE cli_cod < ?', [$cod])['c'] ?? null : null;
$seg = $f ? q1('SELECT MIN(cli_cod) c FROM clients WHERE cli_cod > ?', [$cod])['c'] ?? null : null;

head('Clients');
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
finestra('Clients', 'clients', [
    ['obrir', 'Obrir'], ['refrescar', 'Desfer els canvis', $nou ? 'href:clients.php' : 'href:clients.php?c=' . $cod], ['llistat', 'Llistat Clients', 'href:llistcli.php'],
    ['albara', 'Albarans', 'href:albarans.php'], ['nou', 'Alta Client', 'href:clients.php?nou=1'],
    $buida ? ['esborrar', 'Esborrar clients sense nom', 'href:clients.php?sensenom=1'] : ['esborrar', 'Esborrar', $nou || $altaNova ? null : 'id:besbcli'], ['desar', 'Desar (Ctrl+S)', $nou ? 'submit:alta' : ($buida ? null : 'submit:desar')], ['cercar', 'Cercar (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
finestra_cerca('Cercar client', 'api.php?f=clients', 'clients.php?c=', 'Codi, nom, NIF, telèfon...');
?>
<?php if ($nou): ?>
<form method="post" id="fitxa" class="fitxa" action="clients.php?nou=1">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<p class="mut"><?= h(t('Alta Client')) ?>: <?= h(t('deixa el codi buit per posar el següent lliure')) ?> (<?= (int)(q1('SELECT COALESCE(MAX(cli_cod),0)+1 m FROM clients')['m'] ?? 1) ?>).</p>
<div class="ccap"><div class="col">
  <label class="c"><span><?= h(t('Codi')) ?></span><input name="nou_cod" inputmode="numeric" class="n" style="width:9ch" autofocus></label>
  <label class="c"><span><?= h(t('Raó Social')) ?></span><input name="cli_raz" maxlength="40" required style="width:40ch"></label>
</div></div>
</form>
<?php else: ?>
<form method="post" id="fitxa" class="fitxa" action="clients.php?c=<?= $cod ?>" <?= $buida ? '' : ($f ? 'data-blanc="clients.php" data-oblig="cli_raz"' : '') ?> data-nou="<?= $altaNova ? 1 : 0 ?>"
      data-msg-esc="<?= h(t('Vols desar els canvis del client? (Sí = desar, No = sortir sense desar)')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="seguent" value="">
<?php if ($altaNova): ?><input type="hidden" name="alta_nova" value="1"><?php endif; ?>
<div class="ccap">
 <div class="col">
  <div class="fila"><label class="c"><span><?= h(t('Codi')) ?></span><input id="codi" value="<?= $f && !$buida ? h($f['cli_cod']) : '' ?>" inputmode="numeric" class="n" style="width:8ch" data-anar="clients.php?c=" data-nou-url="clients.php?nou=1" title="<?= h(t('Escriu un codi i prem Enter')) ?>"<?= $f && !$buida ? '' : ' autofocus' ?>></label>
<?php if ($f): ?>
   <?= f_dat('cli_al', 'Data Alta', $f) ?><?= f_dat('cli_baj', 'Data Baixa', $f) ?></div>
  <div class="fila"><?= f_txt('cli_raz', 'Raó Social', $f, 40, 36, $altaNova ? ' autofocus required' : '') ?></div>
  <div class="fila"><?= f_txt('cli_nom', 'Nom', $f, 40, 36) ?><?= f_txt('cli_dni', 'NIF', $f, 12, 12) ?><?= f_txt('cli_con', 'Subcompta', $f, 9, 10, ' data-subcta') ?></div>
  <div class="fila"><?= f_txt('cli_per', 'Contacte', $f, 25, 36) ?><?= f_sel('cli_cen', 'Centre Cost', $f, f_opciones('gcentro')) ?></div>
  <div class="fila"><?= f_txt('cli_dom', 'Domicili', $f, 40, 36) ?><?= f_txt('cli_noi', 'ROI (Nº Op. Intracomunitari)', $f, 20, 16) ?></div>
  <div class="fila"><?= f_txt('cli_pob', 'Població', $f, 40, 36) ?><?= f_txt('cli_cpo', 'C.Postal', $f, 5, 6) ?><?= f_txt('cli_pro', 'Província', $f, 30, 18) ?></div>
  <div class="fila"><?= f_txt('cli_te1', 'Telèfon', $f, 12, 13) ?><?= f_txt('cli_te2', '', $f, 12, 13) ?><?= f_txt('cli_te3', 'Fax', $f, 12, 13) ?></div>
  <div class="fila"><?= f_txt('cli_mail', 'E-mail', $f, 50, 36) ?><?= f_txt('cli_web', 'Web', $f, 25, 24) ?></div>
 </div>
 <fieldset class="col repart"><legend><?= h(t('Dades Repartiment')) ?></legend>
  <?= f_txt('cli_dom1', 'Domicili', $f, 60, 30) ?><?= f_txt('cli_pos1', 'C.Postal', $f, 10, 8) ?><?= f_txt('cli_pob1', 'Població', $f, 60, 30) ?>
  <?= f_txt('cli_pro1', 'Província', $f, 40, 24) ?><?= f_txt('cli_com1', 'Contacte', $f, 60, 30) ?>
 </fieldset>
 <div class="navega">
  <?= $ant !== null ? '<a href="clients.php?c=' . (int)$ant . '" title="' . h(t('Anterior')) . '">' . icona_f('ant', 34) . '</a>' : '<span class="off">' . icona_f('ant', 34) . '</span>' ?>
  <?= $seg !== null ? '<a href="clients.php?c=' . (int)$seg . '" title="' . h(t('Següent')) . '">' . icona_f('seg', 34) . '</a>' : '<span class="off">' . icona_f('seg', 34) . '</span>' ?>
 </div>
<?php else: ?>
  </div></div>
<?php endif; ?>
</div>
<?php if ($f): ?>

<?php
$tarifes = f_opciones('artnomt'); $impresos = f_opciones('gimpres');
echo f_pestanyes(['v' => 'Vendes', 'gr' => 'Estadística', 'a' => 'Albarà', 'b' => 'Banc', 'de' => 'Descompte', 'ag' => 'Agenda Telefònica', 'te' => 'Tarifa Especial',
                  'co' => 'Comentari', 'fa' => 'Factures', 'fo' => 'Format Document', 'et' => 'Etiqueta Repartiment']);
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
  <?= f_chk('cli_efac', 'Factura electrònica (XML)', $f) ?><?php // 2.666: per e-mail només se li envia la factura signada (.xsig) ?>
  <?= f_sel('cli_gru', 'Grup Facturació', $f, f_opciones('gfact')) ?><?= f_sel('cli_gcli', 'Grup Client', $f, f_opciones('gclien')) ?><?= f_sel('cli_ven', 'Grup Venda', $f, f_opciones('gcliven')) ?>
</div></div></section>

<section id="a" class="pest" role="tabpanel" hidden><div class="dues"><div>
  <?= f_chk('cli_alb', 'Generar Albarans', $f) ?><?= f_chk('cli_ialb', 'Imprimir Albarà', $f) ?>
  <div class="fila"><?= f_chk('cli_albc', 'Cobrament albarà', $f) ?><?= f_chk('cli_porm', 'Crear A Compte', $f) ?></div>
  <?= f_radios('cli_fes', 'Dia Festiu', $f, ['0' => 'Cap', '1' => 'Dilluns', '2' => 'Dimarts', '3' => 'Dimecres', '4' => 'Dijous', '5' => 'Divendres', '6' => 'Dissabte', '7' => 'Diumenge']) ?>
</div><div>
  <?= f_sel('cli_rep', 'Representant', $f, f_opciones('repres')) ?><?= f_sel('cli_rut', 'Ruta', $f, f_opciones('gruta')) ?>
  <?= f_sel('cli_veh', 'Vehicle', $f, f_opciones('vehiculo', 'g_mat', 'g_des')) ?><?= f_sel('cli_repr', 'Repartidor', $f, f_opciones('reparte')) ?>
  <div class="fila"><span class="mut"><?= h(t('Període de Vacances')) ?></span><?= f_txt('cli_vai', 'del (dd/mm)', $f, 5, 6) ?><?= f_num('cli_any', '', $f, 6) ?><?= f_txt('cli_vaf', 'al', $f, 5, 6) ?><?= f_num('cli_any1', '', $f, 6) ?></div>
</div></div></section>

<section id="b" class="pest" role="tabpanel" hidden>
  <div class="fila"><?= f_sel('cli_for', 'Tipus Pagament', $f, f_opciones('fpago')) ?><?= f_chk('cli_reb', 'Crear Previsió', $f) ?></div>
  <?= f_sel('cli_ban', 'Banc', $f, f_opciones('banco')) ?>
  <div class="fila"><?= f_txt('cli_iban', 'IBAN', $f, 4, 6) ?><?= f_txt('cli_ofi', 'Nº Oficina', $f, 5, 7) ?><?= f_txt('cli_dc', 'D.C.', $f, 2, 4) ?><?= f_txt('cli_cta', 'C/C', $f, 12, 14) ?></div>
  <div class="fila"><?= f_txt('cli_pag1', 'Dies Pagament', $f, 2, 4) ?><?= f_txt('cli_pag2', '', $f, 2, 4) ?></div>
</section>

<?php
$filDG = $filAG = $filET = [];
if (!$buida && !$altaNova) {
    try {
        $filDG = q('SELECT c.id, c.g_gru, c.g_dto FROM cligru c LEFT JOIN gart g ON g.g_cod = c.g_gru WHERE c.g_cli = ? ORDER BY g.g_des, c.id', [$cod]);
        $filAG = q('SELECT id, g_nom, g_te1, g_mail, g_tex FROM avisot WHERE g_tip = 1 AND g_cli = ? AND (g_emp IS NULL OR g_emp = ?) ORDER BY g_nom', [$cod, (int)empresa_actual()]);
        $filET = q('SELECT e.art, a.art_des, e.pvp, e.barras FROM clieti e LEFT JOIN articles a ON a.art_cod = e.art WHERE e.cli = ? ORDER BY e.art', [$cod]);
    } catch (Throwable $e) { error_log('erpweb clients rejilles: ' . $e->getMessage()); echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; }
}
$blanques = [[], [], []];
?>
<input type="hidden" name="rej_cli" value="1">
<section id="de" class="pest" role="tabpanel" hidden>
  <?= rej_cap('dg', ['Grup Article' => '', 'Dte' => 'n'], 'estret') ?>
<?php $i = 0; $grups = f_opciones('gart'); foreach (array_merge($filDG, $blanques) as $r): $n = "dg[$i]"; $e = !empty($r); ?>
   <tr><td><?= rej_k($n, $r['id'] ?? '') . rej_sel($n . '[gru]', $grups, $r['g_gru'] ?? '', true) ?></td><td><?= rej_n($n . '[dto]', $r['g_dto'] ?? null, 2, 8) ?></td><td><?= rej_x($n, $e) ?></td></tr>
<?php $i++; endforeach; ?>
  <?= rej_fi() ?>
</section>

<section id="ag" class="pest" role="tabpanel" hidden>
  <?= agenda_rejilla($filAG) ?>
</section>

<section id="te" class="pest" role="tabpanel" hidden>
  <?php $esp = (int)($f['cli_esp'] ?? -1); ?>
  <p class="mut"><?= $esp > 0 ? 'Preus de la tarifa ' . $esp . ' (' . h($tarifes[(string)$esp] ?? '') . ')' : 'Aquest client no té tarifa especial (pestanya Vendes).' ?></p>
  <?= $esp > 0 ? f_rejilla_q('SELECT p.art_cod, a.art_des, p.pv1, p.pv1s, p.dto1 FROM artpreu p LEFT JOIN articles a ON a.art_cod = p.art_cod WHERE p.art_tar = ? ORDER BY p.art_cod', [$esp],
        ['art_cod' => ['Art.', 'n'], 'art_des' => ['Descripció'], 'pv1' => ['P.V.P', 'm'], 'pv1s' => ['Sense IVA', 'm'], 'dto1' => ['Dte', 'm']]) : '' ?>
</section>

<section id="co" class="pest" role="tabpanel" hidden>
  <textarea name="cli_tex" rows="10" style="width:100%" aria-label="Comentari"><?= h($f['cli_tex'] ?? '') ?></textarea>
</section>

<section id="gr" class="pest" role="tabpanel" hidden>
  <?php require_once __DIR__ . '/inc/grafic_anys.php'; echo grafic_anys('albcab', $cod, 'Consum per mes'); ?>
</section>

<section id="fa" class="pest" role="tabpanel" hidden>
  <?= f_rejilla_q('SELECT alb_num, alb_serie, alb_fec, alb_pts, alb_ref FROM faccabc WHERE `any` = ? AND alb_cli = ? ORDER BY alb_fec DESC, alb_num DESC', [any_actual(), $cod],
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
  <?= rej_cap('et', ['Art.' => '', 'Descripció' => '', 'P.V.P' => 'n', 'C.Barras' => '']) ?>
<?php $i = 0; foreach (array_merge($filET, $blanques) as $r): $n = "et[$i]"; $e = !empty($r); ?>
   <tr><td><?= rej_k($n, $r['art'] ?? '') . rej_in($n . '[art]', $r['art'] ?? '', 8, ' inputmode="numeric" class="n" data-cerca="articles" data-cerca-titol="' . h(t('Cercar article')) . ' (F2)" title="F2: ' . h(t('Cercar article')) . '"') ?></td>
    <td class="nomref"><?= h((string)($r['art_des'] ?? '')) ?></td><td><?= rej_n($n . '[pvp]', $r['pvp'] ?? null, 2, 9) ?></td><td><?= rej_in($n . '[bar]', $r['barras'] ?? '', 15, ' maxlength="13" inputmode="numeric"') ?></td><td><?= rej_x($n, $e) ?></td></tr>
<?php $i++; endforeach; ?>
  <?= rej_fi() ?>
</section>
<?php elseif ($buida):
  // 2.251 (l'usuari, norma general): sense codi, el quadre dels clients amb el buscador (com Treballadors)
  // 2.544 (l'usuari): per CODI (es veu al quadret) i els de baixa no surten a «Tots», només a «Baixes»
  require_once __DIR__ . '/inc/llista_quadre.php';
  // 2.537 (l'usuari): verd = amb albarà o factura aquest any · taronja = client de caixa (2.539: la botiga, t49ten.em_cli) · vermell = de baixa
  $llC = []; try { $avui = date('Y-m-d'); $vnd = cli_amb_vendes((int)date('Y')); $botC = ccx_botigues(); $esBot = array_flip(array_filter(array_map(fn($b) => (int)$b['em_cli'], $botC))); $hiC = [];
      foreach (q("SELECT cli_cod, cli_raz, cli_nom, cli_dni, cli_te1, cli_baj FROM clients ORDER BY cli_cod") as $r)
      { $bx = !empty($r['cli_baj']) && (string)$r['cli_baj'] <= $avui; $vn = isset($vnd[(int)$r['cli_cod']]); $cx = isset($esBot[(int)$r['cli_cod']]); $hiC[(int)$r['cli_cod']] = 1;
          $llC[] = ['c' => (int)$r['cli_cod'], 'k' => (int)$r['cli_cod'], 'n' => trim((string)($r['cli_raz'] ?: $r['cli_nom'])), 'x' => trim($r['cli_nom'] . ' ' . $r['cli_dni'] . ' ' . $r['cli_te1']),
                    'f' => $bx ? ['baixa'] : array_merge(['act'], $vn ? ['vendes'] : [], $cx ? ['caixa'] : []), 'cls' => $bx ? 'llqverm' : ($cx ? 'llqtar' : ($vn ? 'llqverd' : ''))]; }
      $llC = array_merge($llC, ccx_items($botC, $hiC)); }   // les botigues sense client no tenen codi: al final
  catch (Throwable $e) { echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; }
  llista_quadre(['items' => $llC, 'href' => 'clients.php?c=', 'nou' => null, /* 2.632 (l'usuari): fora el botó «+ Nou»; un client nou es fa amb el codi en blanc + Intro */'buscar' => 'Buscar per nom, codi, NIF o telèfon...',
                 'filtres' => ['tots' => ['👥', 'Tots'], 'vendes' => ['🟢', t('Amb albarà o factura') . ' ' . date('Y')], 'caixa' => ['🟠', 'Clients de caixa'], 'baixa' => ['🔴', 'Baixes']]]);
endif; ?>
</form>
<?php endif; ?>
<?php if (!$nou && !$altaNova && !$buida): ?>
<form method="post" id="fesbcli" action="clients.php?c=<?= $cod ?>" data-tx="<?= h(json_encode(['esb' => t('Aquest client no té cap moviment: s\'esborrarà. No es pot desfer. És correcte?'), 'bai' => t('Aquest client té: %s. No es pot esborrar; es donarà de baixa amb data d\'avui. És correcte?'), 'ja' => t('Aquest client té: %s. No es pot esborrar i ja està de baixa.'),
  'tot' => t('CLAU MESTRA: s\'esborrarà el client i TOT el que en penja, de tots els anys: %s. És correcte?'), 'tot2' => t('Segur? No es podrà recuperar.'), 'bloq' => t('No es pot esborrar tot: %s. No s\'ha esborrat res.'), 'err' => t('No s\'ha pogut mirar el compte del client. Torna-ho a provar.')], JSON_UNESCAPED_UNICODE)) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="esborrar"><input type="hidden" name="mestra_esb" value=""><input type="hidden" name="tot" value=""></form>
<script>
(function () {
  var b = document.getElementById('besbcli'), f = document.getElementById('fesbcli'), T = JSON.parse(f.dataset.tx), ocupat = false; if (!b) return;
  var P = function (x, avis) { return window.erpPregunta(x, avis).then(function (si) { return avis ? false : si; }); };
  function decideix(d) {   // què es fa segons la contrasenya i el que té
    if (!d.ok) return P(d.error || T.err, true);
    if (!d.te) return P(T.esb);
    if (!d.mestra) return d.baixa ? P(T.ja.replace('%s', d.te), true) : P(T.bai.replace('%s', d.te));
    if (d.bloq) return P(T.bloq.replace('%s', d.bloq), true);
    return P(T.tot.replace('%s', d.te)).then(function (si) { return si && P(T.tot2); }).then(function (si) { if (si) f.tot.value = '1'; return si; });
  }
  b.addEventListener('click', function () {
    if (ocupat) return; ocupat = true; f.tot.value = '';
    window.erpMestra().then(function (k) {
      if (k === null) return false;
      f.mestra_esb.value = k; var fd = new FormData(f); fd.set('accio', 'esb_mira');
      return fetch(f.getAttribute('action'), { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).catch(function () { return { ok: false }; }).then(decideix);
    }).then(function (si) { if (si) f.submit(); else { ocupat = false; f.mestra_esb.value = ''; } });
  });
})();
</script>
<?php endif; ?>
<?php finestra_fi(); foot();
