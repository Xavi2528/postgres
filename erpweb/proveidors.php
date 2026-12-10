<?php
// Proveïdors (com FACWIN, GProveed.dfm): capçalera i pestanyes Dades Factura, Agenda Telefònica, Format Documents,
// Factura (factures rebudes del proveïdor i les seves línies) i Gràfic. Taula proveed.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/rejilles.php';   // Agenda Telefònica editable
require __DIR__ . '/inc/obrador.php';    // proveïdors d'obrador: sèrie F, sense factures, magatzem (g_alm)
require_login();
prov_alm_columna();
obr_dep_taula();   // 2.365: departaments de l'obrador

const CAMPS_PROV = [
    // capçalera
    'g_des' => ['t', 40], 'g_nom' => ['t', 40], 'g_dom' => ['t', 40], 'g_pob' => ['t', 40], 'g_pro' => ['t', 30], 'g_cpo' => ['t', 5],
    'g_te1' => ['t', 12], 'g_te2' => ['t', 12], 'g_te3' => ['t', 12], 'g_mail' => ['t', 90], 'g_al' => ['d'], 'g_baj' => ['d'],
    'cli_con' => ['t', 9], 'g_dni' => ['t', 12], 'g_per' => ['t', 30],
    // dades factura
    'g_ob' => ['b'], 'g_alm' => ['k'], 'g_req' => ['b'], 'cli_serie' => ['k'], 'cli_dto' => ['m'], 'g_ctd' => ['t', 9], 'cli_reb' => ['b'],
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
            $existeix = (bool)q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$cod]);
            if (!$existeix && (empty($_POST['alta_nova']) || $cod < 1)) throw new RuntimeException('Aquest proveïdor no existeix.');
            $raz = trim((string)($_POST['g_des'] ?? ''));
            if (!$existeix && $raz === '') throw new RuntimeException('Posa la Raó Social.');
            db()->beginTransaction();
            // Proveïdor nou (s'ha escrit un codi que no existia): es dona d'alta en desar, com FACWIN
            if (!$existeix) ex("INSERT INTO proveed (g_cod, g_des, g_nom, g_al, cli_serie) VALUES (?,?,?,?,'A')", [$cod, mb_substr($raz, 0, 40), mb_substr($raz, 0, 40), date('Y-m-d')]);
            f_guardar('proveed', CAMPS_PROV, 'g_cod = ?', [$cod]);            if (!empty($_POST['rej_prov'])) agenda_desar(2, $cod, (string)(q1('SELECT g_des FROM proveed WHERE g_cod = ?', [$cod])['g_des'] ?? ''), null);
            if (!empty($_POST['rej_dep'])) obr_deps_desar($cod, (array)($_POST['dep'] ?? []));   // 2.365: departaments de l'obrador
            db()->commit();
            if (!empty($_POST['seguent'])) { header('Location: proveidors.php?desat=' . $cod); exit; }   // Esc → desar: torna a la pantalla en blanc
            $msg = $existeix ? 'Proveïdor desat.' : 'Proveïdor donat d\'alta.';
        }
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb proveidors: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['alta'])) $msg = 'Proveïdor donat d\'alta: completa la fitxa i desa.';

if (isset($_GET['desat'])) $msg = 'Proveïdor ' . (int)$_GET['desat'] . ' desat.';

// Com FACWIN: s'entra amb la pantalla en blanc; s'escriu un codi: si existeix es modifica, si no, és un proveïdor nou (s'afegeix en desar)
$f = []; $altaNova = false;
try {
    if (!$nou && $cod > 0) {
        $f = q1('SELECT * FROM proveed WHERE g_cod = ?', [$cod]) ?? [];
        if (!$f) {
            $altaNova = true;
            foreach (q('SHOW COLUMNS FROM proveed') as $c) $f[$c['Field']] = null;
            $f = array_merge($f, ['g_cod' => $cod, 'g_al' => date('Y-m-d'), 'cli_serie' => 'A']);
            if (!$msg && !$err) $msg = "Proveïdor nou $cod: omple la fitxa i desa.";
        }
    } elseif (!$nou) $cod = 0;
} catch (Throwable $e) { error_log('erpweb proveidors: ' . $e->getMessage()); $err = motivo_bd($e); }
// Sense codi: la fitxa sencera amb tots els camps en blanc (només s'hi pot escriure el codi; erp.js bloqueja la resta amb data-buida)
$buida = false;
if (!$nou && !$f) $buida = true;   // 2.251 (l'usuari, norma general): sense codi, el quadre de noms (inc/llista_quadre.php) en comptes de la fitxa en blanc
$ant = $f && !$buida ? (q1('SELECT MAX(g_cod) c FROM proveed WHERE g_cod < ?', [$cod])['c'] ?? null) : null;
$seg = $f ? (q1('SELECT MIN(g_cod) c FROM proveed WHERE g_cod > ?', [$cod])['c'] ?? null) : null;

head('Proveïdors');
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
finestra('Proveïdors', 'proveidors', [
    ['pdf', 'Document PDF del proveïdor', $f && !$altaNova && !$buida ? 'pdf:pdf.php?t=prov&c=' . $cod : null], ['refrescar', 'Desfer els canvis', $nou ? 'href:proveidors.php' : 'href:proveidors.php?c=' . $cod], ['llistat', 'Llistat Proveïdors', 'href:llistprov.php' . ($f && !$altaNova && !$buida ? '?c=' . $cod : '')],   // 2.380: des d'una fitxa, ja amb aquest proveïdor
    ['esborrar', 'Esborrar'],   // 2.379 (l'usuari): fora el «+» (Alta Proveïdor) de les icones: l'alta es fa amb «Nou proveïdor» de la llista
    ['desar', 'Desar (Ctrl+S)', $nou ? 'submit:alta' : ($buida ? null : 'submit:desar')], ['cercar', 'Cercar (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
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
<form method="post" id="fitxa" class="fitxa" action="proveidors.php?c=<?= $cod ?>" <?= $buida ? '' : ($f ? 'data-blanc="proveidors.php" data-oblig="g_des"' : '') ?> data-nou="<?= $altaNova ? 1 : 0 ?>"
      data-msg-esc="<?= h(t('Vols desar els canvis del proveïdor? (Sí = desar, No = sortir sense desar)')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="seguent" value="">
<?php if ($altaNova): ?><input type="hidden" name="alta_nova" value="1"><?php endif; ?>
<div class="ccap">
 <div class="col">
  <div class="fila"><label class="c"><span><?= h(t('Codi')) ?></span><input id="codi" value="<?= $f && !$buida ? h($f['g_cod']) : '' ?>" inputmode="numeric" class="n" style="width:8ch" data-anar="proveidors.php?c=" data-nou-url="proveidors.php?nou=1" title="<?= h(t('Escriu un codi i prem Enter')) ?>"<?= $f && !$buida ? '' : ' autofocus' ?>></label>
<?php if ($f): ?>
   <?= f_dat('g_al', 'Data Alta', $f) ?><?= f_dat('g_baj', 'Data Baixa', $f) ?></div>
  <div class="fila"><?= f_txt('g_des', 'Raó Social', $f, 40, 36, $altaNova ? ' autofocus required' : '') ?><?= f_txt('cli_con', 'Subcompta', $f, 9, 10, ' data-subcta') ?></div>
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
    // 2.365: si és obrador (casella Obrador + sèrie F), pestanya Departaments
    $esObr = !$buida && !empty($f['g_ob']) && strtoupper(trim((string)($f['cli_serie'] ?? ''))) === SERIE_OBRADOR;
    echo f_pestanyes(['df' => 'Dades Factura'] + ($esObr ? ['dp' => 'Departaments'] : []) + ['ar' => 'Articles', 'ag' => 'Agenda Telefònica', 'fo' => 'Format Documents', 'fa' => 'Factura', 'gr' => 'Gràfic']);
?>
<?php if ($esObr): $deps = $altaNova ? [] : obr_deps($cod); $deps[] = ['id' => 0, 'cod' => '', 'des' => '', 'gart' => []]; ?>
<section id="dp" class="pest" role="tabpanel" hidden>
  <input type="hidden" name="rej_dep" value="1">
  <p class="ajuda"><?= h(t("Departaments de l'obrador (Pastisseria, Forn, Brioixeria...). L'última fila és per donar-ne d'alta un de nou.")) ?></p>
  <div class="rej"><table class="tdep"><thead><tr><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Nom')) ?></th><th><?= h(t('Treure')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($deps as $i => $d): $nou1 = $d['id'] === 0; ?>
   <tr<?= $nou1 ? ' class="dnou"' : '' ?>><td class="n"><input type="hidden" name="dep[<?= $i ?>][id]" value="<?= (int)$d['id'] ?>"><input name="dep[<?= $i ?>][cod]" value="<?= h((string)$d['cod']) ?>" inputmode="numeric" class="n" style="width:6ch"<?= $nou1 ? ' placeholder="' . h(t('nou')) . '"' : '' ?>></td>
    <td><input name="dep[<?= $i ?>][des]" value="<?= h($d['des']) ?>" maxlength="40" style="width:24ch"<?= $nou1 ? ' placeholder="' . h(t('Nou departament')) . '"' : '' ?>></td>
    <td class="ic"><?= $nou1 ? '' : '<input type="checkbox" name="dep[' . $i . '][x]" value="1" title="' . h(t('Treure')) . '">' ?></td>
    <?php // 2.367 (l'usuari: «a departaments no hi ha un OK departament»): OK = desa la fitxa i torna a aquesta pestanya ?>
    <td class="ic"><button type="submit" class="dok" name="desar" value="1" title="<?= h(t('Desar el departament')) ?>">OK</button></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <style>.tdep{width:auto}.tdep tr.dnou{background:#f4fbf4}.tdep .dok{background:#c8e9cb;color:#000;border:1px solid #2e7d32;border-radius:6px;padding:2px 12px;font-weight:700;cursor:pointer}</style>
</section>
<?php endif; ?>
<section id="df" class="pest" role="tabpanel"><div class="dues"><div>
  <div class="fila"><?= f_chk('g_ob', 'Obrador', $f) ?><?= f_sel('g_alm', 'Magatzem', $f, f_opciones('almacen', 'g_cod', 'g_des'), true) ?><?= f_chk('g_req', 'R.Equivalència', $f) ?></div>
  <p class="ajuda"><?= h(t("Magatzem: on entra el que es compra a aquest proveïdor (i, si és d'obrador, el de la fabricació). És OBRADOR només amb la casella Obrador i la Sèrie F: llavors no pot tenir factures.")) ?></p>
  <div class="fila"><?= f_sel('cli_serie', 'Sèrie', $f, f_opciones('gserie', 'g_cod', 'g_des'), true) ?><?= f_num('cli_dto', 'Dte', $f, 6) ?><?= f_txt('g_ctd', 'Subcompta Dte', $f, 9, 10) ?></div>
  <?= f_sel('cli_for', 'Tipus Pagament', $f, f_opciones('fpago')) ?>
  <div class="fila"><?= f_chk('g_ver', 'Veure Previsió', $f) ?><?= f_chk('g_mat', 'Factura per Totals', $f) ?></div>
  <?= f_sel('cli_cen', 'Centre Cost', $f, f_opciones('gcentro')) ?>
</div><div>
  <?= f_chk('cli_reb', 'Crear Previsió', $f) ?>
  <div class="fila"><?= f_txt('cli_pag1', 'Dies Pagament', $f, 2, 4) ?><?= f_txt('cli_pag2', '', $f, 2, 4) ?></div>
  <?= f_txt('g_par', 'Contrapartida', $f, 9, 10) ?>
</div></div></section>

<section id="ar" class="pest" role="tabpanel" hidden>
  <?php
  // 2.378 (04/12/2026, l'usuari: «quan som a proveïdors, un llistat del que ens porta: preu, article i última compra»)
  // Les files d'articles d'aquest proveïdor (artprov; també on surt com a «Fabricant»), la més recent primer. Clic → fitxa de l'article.
  $arP = [];
  if (!$buida && !$altaNova) try {
      $arP = q("SELECT p.art_cod, p.art_num, a.art_des da, COALESCE(p.art_des, '') dp, COALESCE(p.art_cfab, '') cf, p.art_cenv env, p.art_en pre, p.art_dto dto, p.art_pp pp,
                       p.art_fec fec, p.art_can can, p.art_cos cos, COALESCE(p.art_mu, 0) mu, p.art_pvf pac, (p.art_baj IS NOT NULL AND p.art_baj <= CURDATE()) baixa
                FROM artprov p JOIN articles a ON a.art_cod = p.art_cod
                WHERE (p.art_prov = ? OR p.art_pob = ?)
                ORDER BY p.art_fec IS NULL, p.art_fec DESC, a.art_des LIMIT 2000", [$cod, $cod]);
  } catch (Throwable $e) { echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; }
  $n2 = fn($v, $d = 2) => $v === null || $v === '' || (float)$v == 0.0 ? '' : number_format((float)$v, $d, ',', '.');
  $n5 = fn($v) => $v === null || (float)$v == 0.0 ? '' : rtrim(rtrim(number_format((float)$v, 5, ',', '.'), '0'), ',');
  $nAct = count(array_filter($arP, fn($r) => empty($r['baixa'])));
  // 2.380 (l'usuari: «només una icona de llistats, com a Articles»): el llistat (Impressora, Pantalla, E-mail, Excel, CSV) és a la icona Llistat Proveïdors › Articles
  echo '<div class="fila arbots"><input type="search" id="arbus" placeholder="' . h(t('Buscar article, nom o codi del proveïdor...')) . '" style="width:34ch" autocomplete="off">'
     . '<label class="k"><input type="checkbox" id="aranul"> ' . h(t('Anul·lats')) . '</label> <span class="mut">' . $nAct . ' ' . h(t('articles')) . '</span></div>';
  echo '<div class="rej"><table id="tarp"><thead><tr><th>' . h(t('Article')) . '</th><th>' . h(t('Descripció')) . '</th><th>' . h(t('Nom del proveïdor')) . '</th><th>' . h(t('Codi prov.')) . '</th><th class="n">' . h(t('Env.')) . '</th>'
     . '<th class="n">' . h(t('Preu')) . '</th><th class="n">' . h(t('Dte')) . '</th><th class="n">' . h(t('P. Verd')) . '</th><th>' . h(t('Última compra')) . '</th><th class="n">' . h(t('Quantitat')) . '</th><th class="n">' . h(t('Cost unitat')) . '</th></tr></thead><tbody>';
  if (!$arP) echo '<tr><td colspan="11" class="mut">' . h(t('Aquest proveïdor encara no té articles.')) . '</td></tr>';
  foreach ($arP as $r) {
      $url = 'articles.php?c=' . (int)$r['art_cod'];
      $bx = !empty($r['baixa']);
      echo '<tr class="clic' . ($bx ? ' arbaixa' : '') . '"' . ($bx ? ' hidden' : '') . ' data-url="' . h($url) . '" title="' . h(t('Obrir la fitxa de l\'article')) . '"><td><a href="' . h($url) . '">' . (int)$r['art_cod'] . '/' . (int)$r['art_num'] . '</a></td><td>' . h($r['da']) . ($bx ? ' <small>(' . h(t('baixa')) . ')</small>' : '') . '</td><td>' . h($r['dp']) . '</td><td>' . h($r['cf']) . '</td>'
         . '<td class="n">' . h($n2($r['env'], 0)) . '</td><td class="n">' . h($n2($r['pre'], 3)) . (!empty($r['mu']) ? ' <small title="' . h(t('Preu per caixa (Càlcul per Caixes)')) . '">/cx</small>' : '') . '</td><td class="n">' . h($n2($r['dto'])) . '</td>'
         . '<td class="n">' . h($n5($r['pp'])) . '</td><td>' . h($r['fec'] ? date('d/m/Y', strtotime((string)$r['fec'])) : '') . '</td><td class="n">' . h($n2($r['can'], 3)) . '</td><td class="n">' . h($n2($r['cos'], 4)) . '</td></tr>';
  }
  echo '</tbody></table></div>';
  ?>
  <style>.arbots{align-items:center;gap:6px;flex-wrap:wrap}.arbots .sp{flex:1}#tarp tr.arbaixa td{color:#777;text-decoration:line-through}</style>
  <script>(function () { var b = document.getElementById('arbus'), an = document.getElementById('aranul'), tb = document.querySelector('#tarp tbody'); if (!b || !tb) return;
    b.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });   // no desa la fitxa
    function filtra() { var q = b.value.trim().toUpperCase(), tots = an && an.checked;
      Array.prototype.forEach.call(tb.rows, function (tr) { tr.hidden = (tr.classList.contains('arbaixa') && !tots) || (q !== '' && tr.textContent.toUpperCase().indexOf(q) < 0); }); }
    b.addEventListener('input', filtra); if (an) an.addEventListener('change', filtra);
  })();</script>
</section>

<section id="ag" class="pest" role="tabpanel" hidden>
  <input type="hidden" name="rej_prov" value="1">
  <?php $filAG = []; if (!$buida && !$altaNova) { try { $filAG = q('SELECT id, g_nom, g_te1, g_mail, g_tex FROM avisot WHERE g_tip = 2 AND g_cli = ? ORDER BY g_nom', [$cod]); } catch (Throwable $e) { echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; } }
        echo agenda_rejilla($filAG); ?>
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
  <?php require_once __DIR__ . '/inc/grafic_anys.php'; echo grafic_anys('facmc', $cod, 'Compres (factures) per mes'); ?>
</section>
<?php elseif ($buida):
  // 2.251 (l'usuari, norma general): sense codi, el quadre dels proveïdors per ordre alfabètic amb el buscador (com Treballadors)
  require_once __DIR__ . '/inc/llista_quadre.php';
  $llP = []; try { $avui = date('Y-m-d');
      // 2.364 (l'usuari: «a la pantalla d'obradors, els que són de la sèrie F es posen els primers amb color verd»): obrador de veritat = casella Obrador + sèrie F
      foreach (q("SELECT g_cod, g_des, g_nom, g_dni, g_te1, g_baj, g_ob, (COALESCE(g_ob, 0) = 1 AND UPPER(TRIM(COALESCE(cli_serie, ''))) = 'F') obf FROM proveed
                  ORDER BY obf DESC, TRIM(COALESCE(NULLIF(g_des, ''), g_nom)), g_cod") as $r) {
          $fl = !empty($r['g_baj']) && (string)$r['g_baj'] <= $avui ? ['baixa'] : ['act']; if (!empty($r['g_ob'])) $fl[] = 'ob';
          $llP[] = ['c' => (int)$r['g_cod'], 'n' => trim((string)($r['g_des'] ?: $r['g_nom'])), 'x' => trim($r['g_nom'] . ' ' . $r['g_dni'] . ' ' . $r['g_te1']), 'f' => $fl, 'cls' => !empty($r['obf']) ? 'llqverd' : '']; } }
  catch (Throwable $e) { echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; }
  llista_quadre(['items' => $llP, 'href' => 'proveidors.php?c=', 'nou' => null, /* 2.633 (l'usuari): fora el botó «+ Nou»; un proveïdor nou es fa amb el codi en blanc + Intro */'buscar' => 'Buscar per nom, codi, CIF o telèfon...',
                 'filtres' => ['act' => ['✅', 'Actius'], 'ob' => ['🏭', 'Obradors'], 'baixa' => ['⛔', 'Baixes'], 'tots' => ['👥', 'Tots']]]);
endif; ?>
</form>
<?php endif; ?>
<?php finestra_fi(); foot();
