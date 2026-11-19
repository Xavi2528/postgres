<?php
// Articles (com FACWIN): cercador, capçalera i pestanyes General, Tarifa Venda, Proveïdor, CC Botiga, Cost Article,
// Dades TPV, Codi Barres TPV, Compost TPV, Traçabilitat, Alergènics i Inf. Nutricional.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();

require __DIR__ . '/inc/articles_camps.php';   // CAMPS_ART (també els fa servir l'Excel per modificar)

$cod = (int)($_GET['c'] ?? 0); $nou = isset($_GET['nou']); $msg = ''; $err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        if (isset($_POST['alta'])) {
            $nc = trim((string)($_POST['nou_cod'] ?? ''));
            $nc = $nc === '' ? (int)(q1('SELECT COALESCE(MAX(art_cod), 0) + 1 m FROM articles')['m'] ?? 1) : (int)$nc;
            if ($nc < 1) throw new RuntimeException('Codi no vàlid.');
            if (q1('SELECT 1 x FROM articles WHERE art_cod = ?', [$nc])) throw new RuntimeException("Ja hi ha un article amb el codi $nc.");
            $des = trim((string)($_POST['art_des'] ?? '')); if ($des === '') throw new RuntimeException('Posa la descripció.');
            ex("INSERT INTO articles (art_cod, art_des, art_tip, art_tipc, art_tie, art_car, art_enc, art_env, art_alm) VALUES (?,?,1,1,1,'N','N','N',1)", [$nc, mb_substr($des, 0, 27)]);
            header('Location: articles.php?c=' . $nc . '&alta=1'); exit;
        }
        if (isset($_POST['desar'])) {
            $existeix = (bool)q1('SELECT 1 x FROM articles WHERE art_cod = ?', [$cod]);
            if (!$existeix && (empty($_POST['alta_nova']) || $cod < 1)) throw new RuntimeException('Aquest article no existeix.');
            if (!$existeix && trim((string)($_POST['art_des'] ?? '')) === '') throw new RuntimeException('Posa la descripció.');
            db()->beginTransaction();
            // Article nou (s'ha escrit un codi que no existia): es dona d'alta en desar, com FACWIN
            if (!$existeix) ex("INSERT INTO articles (art_cod, art_des, art_tip, art_tipc, art_tie, art_car, art_enc, art_env, art_alm) VALUES (?,?,1,1,1,'N','N','N',1)", [$cod, mb_substr(trim((string)$_POST['art_des']), 0, 27)]);
            f_guardar('articles', CAMPS_ART, 'art_cod = ?', [$cod]);
            // Alergènics: les caselles marcades
            if (isset($_POST['alergens_form'])) {
                ex('DELETE FROM cen_t11alerg WHERE art_cod = ?', [$cod]);
                foreach (array_unique(array_map('intval', (array)($_POST['alergen'] ?? []))) as $a) if ($a > 0 && $a < 100) ex('INSERT INTO cen_t11alerg (art_cod, art_ale) VALUES (?, ?)', [$cod, $a]);
            }
            db()->commit();
            if (!empty($_POST['seguent'])) { header('Location: articles.php?desat=' . $cod); exit; }   // Esc → desar: torna a la pantalla en blanc
            $msg = $existeix ? 'Article desat.' : 'Article donat d\'alta.';
        }
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb articles: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['alta'])) $msg = 'Article donat d\'alta: completa la fitxa i desa.';

if (isset($_GET['desat'])) $msg = 'Article ' . (int)$_GET['desat'] . ' desat.';

// Com FACWIN: s'entra amb la pantalla en blanc; s'escriu un codi: si existeix es modifica, si no, és un article nou (s'afegeix en desar)
$f = []; $altaNova = false;
if (!$nou && $cod > 0) {
    $f = q1('SELECT * FROM articles WHERE art_cod = ?', [$cod]) ?? [];
    if (!$f) {
        $altaNova = true;
        foreach (q('SHOW COLUMNS FROM articles') as $c) $f[$c['Field']] = null;
        $f = array_merge($f, ['art_cod' => $cod, 'art_tip' => 1, 'art_tipc' => 1, 'art_tie' => 1, 'art_car' => 'N', 'art_enc' => 'N', 'art_env' => 'N', 'art_alm' => 1]);
        if (!$msg && !$err) $msg = "Article nou $cod: omple la fitxa i desa.";
    }
} elseif (!$nou) $cod = 0;
$ant = $f ? (q1('SELECT MAX(art_cod) c FROM articles WHERE art_cod < ?', [$cod])['c'] ?? null) : null;
$seg = $f ? (q1('SELECT MIN(art_cod) c FROM articles WHERE art_cod > ?', [$cod])['c'] ?? null) : null;

head('Articles');
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
// Barra d'icones com la de FACWIN (les que encara no estan fetes surten en gris)
finestra('Articles', 'article', [
    ['pdf', 'Llistat PDF'], ['obrir', 'Obrir'], ['refrescar', 'Desfer els canvis', $nou ? 'href:articles.php' : 'href:articles.php?c=' . $cod], ['llistat', 'Llistat Articles'],
    ['proveidors', 'Proveïdors'], ['compra', 'Compra'], ['nou', 'Alta Article', 'href:articles.php?nou=1'],
    ['esborrar', 'Esborrar'], ['desar', 'Desar (Ctrl+S)', $nou ? 'submit:alta' : 'submit:desar'], ['cercar', 'Cercar (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
finestra_cerca('Cercar article', 'api.php?f=articles', 'articles.php?c=', 'Codi, descripció o codi de barres...');
?>
<?php if ($nou): ?>
<form method="post" id="fitxa" class="fitxa" action="articles.php?nou=1">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<p class="mut"><?= h(t('Alta Article')) ?>: <?= h(t('deixa el codi buit per posar el següent lliure')) ?> (<?= (int)(q1('SELECT COALESCE(MAX(art_cod),0)+1 m FROM articles')['m'] ?? 1) ?>).</p>
<div class="acap"><div>
  <label class="c"><span><?= h(t('Codi')) ?></span><input name="nou_cod" inputmode="numeric" class="n" style="width:9ch" autofocus></label>
  <label class="c"><span><?= h(t('Descripció')) ?></span><input name="art_des" maxlength="27" required style="width:30ch"></label>
</div></div>
</form>
<?php else: ?>
<form method="post" id="fitxa" class="fitxa" action="articles.php?c=<?= $cod ?>" data-art="<?= $f ? 1 : 0 ?>" data-nou="<?= $altaNova ? 1 : 0 ?>"
      data-msg-esc="<?= h(t('Vols desar els canvis de l\'article? (Sí = desar, No = sortir sense desar)')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="seguent" id="seguent" value="">
<?php if ($altaNova): ?><input type="hidden" name="alta_nova" value="1"><?php endif; ?>
<?php
    $ivas = []; try { foreach (q('SELECT g_cod, tpci, g_des FROM tiva ORDER BY g_cod') as $x) $ivas[(string)$x['g_cod']] = rtrim(rtrim(number_format((float)$x['tpci'], 2, '.', ''), '0'), '.') . ' %'; } catch (Throwable $e) {}
    $impresos = f_opciones('gimpres');
?>
<div class="acap">
 <div class="col">
  <label class="c"><span><?= h(t('Codi')) ?></span><input id="codi" value="<?= $f ? h($f['art_cod']) : '' ?>" inputmode="numeric" class="n" style="width:8ch" data-anar="articles.php?c=" title="<?= h(t('Escriu un codi i prem Enter')) ?>"<?= $f ? '' : ' autofocus' ?>></label>
<?php if ($f): ?>
  <?= f_txt('art_des', 'Descripció', $f, 27, 30, $altaNova ? ' autofocus required' : '') ?>
  <?= f_sel('art_gru', 'Grup Article', $f, f_opciones('gart')) ?>
  <?= f_sel('art_prod', 'Producció', $f, f_opciones('gprod')) ?>
  <?= f_txt('art_bar', 'Codi Barres', $f, 20, 28) ?>
 </div>
 <div class="col">
  <?= f_num('art_codp', 'Equiv. Producció', $f, 8) ?>
  <?= f_num('art_pesn', 'Pes', $f, 8) ?><small class="ajuda"><?= h(t('Ej. 0.100 = 100 grm')) ?></small>
  <?= f_txt('art_cta', 'Subcompta Venda', $f, 9, 11) ?>
  <?= f_txt('art_va', 'Devol. Venda', $f, 9, 11) ?>
 </div>
 <div class="col">
  <fieldset class="artde"><legend><?= h(t('Article de')) ?></legend><?= f_chk('art_tip', 'Venda', $f) ?><?= f_chk('art_tipc', 'Compra', $f) ?><?= f_chk('art_tie', 'TPV', $f) ?></fieldset>
  <?= f_sel('art_iva', 'IVA', $f, $ivas) ?>
  <?= f_dat('art_baj', 'Data Baixa', $f) ?>
 </div>
 <div class="navega">
  <?= $ant !== null ? '<a href="articles.php?c=' . (int)$ant . '" title="' . h(t('Anterior')) . '">' . icona_f('ant', 34) . '</a>' : '<span class="off">' . icona_f('ant', 34) . '</span>' ?>
  <?= $seg !== null ? '<a href="articles.php?c=' . (int)$seg . '" title="' . h(t('Següent')) . '">' . icona_f('seg', 34) . '</a>' : '<span class="off">' . icona_f('seg', 34) . '</span>' ?>
 </div>
<?php else: ?>
 </div>
<?php endif; ?>
</div>
<?php if ($f): ?>

<?= f_pestanyes(['g' => 'General', 'tv' => 'Tarifa Venda', 'pr' => 'Proveïdor', 'cc' => 'CC Botiga', 'co' => 'Cost Article', 'tp' => 'Dades TPV',
                 'cb' => 'Codi Barres TPV', 'cm' => 'Compost TPV', 'tr' => 'Traçabilitat', 'al' => 'Alergènics', 'nu' => 'Inf.Nutricional']) ?>

<section id="g" class="pest" role="tabpanel"><div class="gen"><div class="col">
  <fieldset class="fila caixeta"><?= f_chksn('art_car', 'Càrrec', $f) ?><?= f_chksn('art_enc', 'Encàrrec', $f) ?><?= f_chksn('art_env', 'Envasat', $f) ?></fieldset>
  <?= f_chk('art_sum', 'Copiar al Generar Albarans', $f) ?>
  <?= f_sel('art_cfab', 'Centre Fabricació', $f, f_opciones('gfab')) ?><?= f_sel('art_mod', 'Tipus Article', $f, f_opciones('gtipo')) ?>
  <?= f_num('art_rt', 'G.Obrador', $f, 6) ?><?= f_num('art_minp', 'Quantitat Mínima Producció', $f, 6) ?><?= f_num('art_cenv', 'Envàs General', $f, 6) ?>
  <div class="fila"><?= f_chk('art_st', 'Control Stock', $f) ?><?= f_num('art_min', 'Stock Mínim', $f, 6) ?></div>
  <?= f_sel('art_eti', 'Etiqueta Venda', $f, $impresos) ?>
</div><div class="col">
  <fieldset class="caixeta formula">
    <?= f_txt('art_ctai', 'Fórmula Base', $f, 9, 10) ?><?= f_num('art_blc', 'Fórmula Article', $f, 8) ?><?= f_chk('art_fab', 'Article de Fabricació', $f) ?>
    <?= f_num('art_pf', 'Pes art. fórmula', $f, 8) ?><?= f_sel('art_med', 'Mesura', $f, f_opciones('gmed')) ?><?= f_chk('art_std', 'Article de Producció', $f) ?>
  </fieldset>
  <?= f_sel('art_alm', 'Magatzem', $f, f_opciones('almacen')) ?>
  <?php
  $st = []; try { $st = q('SELECT s.art_alm, a.g_des, s.art_lot, s.art_cad, s.art_st FROM artst s LEFT JOIN almacen a ON a.g_cod = s.art_alm WHERE s.art_cod = ? ORDER BY s.art_alm, s.art_lot', [$cod]); } catch (Throwable $e) {}
  echo f_rejilla($st, ['art_alm' => ['Cod.', 'n'], 'g_des' => ['Nom'], 'art_lot' => ['Lot'], 'art_cad' => ['Caducitat', 'd'], 'art_st' => ['Actual', 'm']]);
  echo '<p class="totex"><b>' . h(t('Total existències')) . '</b><output>' . h(number_format(array_sum(array_map(fn($x) => (float)$x['art_st'], $st)), 2, ',', '.')) . '</output></p>';
  ?>
</div></div></section>

<section id="tv" class="pest" role="tabpanel" hidden>
  <?= f_rejilla_q('SELECT n.g_des, p.pv1, p.pv1s, p.dto1, p.art_fec, p.art_ant FROM artpreu p LEFT JOIN artnomt n ON n.g_cod = p.art_tar WHERE p.art_cod = ? ORDER BY p.art_tar', [$cod],
        ['g_des' => ['TARIFA'], 'pv1' => ['P.V.P', 'm'], 'pv1s' => ['Sense IVA', 'm'], 'dto1' => ['Dte', 'm'], 'art_fec' => ['Data M.', 'd'], 'art_ant' => ['P.V.P Ant.', 'm']]) ?>
</section>

<section id="pr" class="pest" role="tabpanel" hidden>
  <?= f_rejilla_q('SELECT p.art_prov, v.g_des, p.art_des, p.art_cenv, p.art_en, p.art_dto, p.art_pvf, p.art_fec, p.art_can, p.art_cos FROM artprov p LEFT JOIN proveed v ON v.g_cod = p.art_prov WHERE p.art_cod = ? ORDER BY p.art_num', [$cod],
        ['art_prov' => ['Prov.', 'n'], 'g_des' => ['Raó Social'], 'art_des' => ['Nom Article'], 'art_cenv' => ['Env.', 'm'], 'art_en' => ['Preu', 'm'], 'art_dto' => ['Dte', 'm'],
         'art_pvf' => ['P. Verd', 'm'], 'art_fec' => ['Última Compra', 'd'], 'art_can' => ['Quantitat', 'm'], 'art_cos' => ['Cost', 'm']]) ?>
</section>

<section id="cc" class="pest" role="tabpanel" hidden>
  <?= f_rejilla_q('SELECT c.art_cli, t.em_nom, g.g_des FROM artcli c LEFT JOIN t49ten t ON t.em_cod = c.art_cli LEFT JOIN gcentro g ON g.g_cod = c.art_cen WHERE c.art_cod = ? ORDER BY c.art_cli', [$cod],
        ['art_cli' => ['Botiga', 'n'], 'em_nom' => ['Raó Social'], 'g_des' => ['Centre Cost']]) ?>
</section>

<section id="co" class="pest" role="tabpanel" hidden>
  <div class="fila"><?= f_num('art_pcom', 'Cost Compra', $f, 11) ?><?= f_num('art_pcom1', 'Anterior', $f, 11) ?><?= f_chk('art_req', 'R.Equiv.', $f) ?></div>
  <div class="fila"><?= f_num('art_cos', 'Cost Venda', $f, 11) ?><?= f_num('art_cos1', 'Anterior', $f, 11) ?></div>
  <?= f_rejilla_q('SELECT n.g_des, p.pv1, p.pv1s, p.ben, p.pvis, p.pvi, p.dif, p.bent FROM artpreu p LEFT JOIN artnomt n ON n.g_cod = p.art_tar WHERE p.art_cod = ? ORDER BY p.art_tar', [$cod],
        ['g_des' => ['TARIFA'], 'pv1' => ['P.V.P', 'm'], 'pv1s' => ['Sense IVA', 'm'], 'ben' => ['% Ben.', 'm'], 'pvis' => ['Preu Ideal', 'm'], 'pvi' => ['Ideal +IVA', 'm'], 'dif' => ['Dif Tar-Ideal', 'm'], 'bent' => ['BEN. NET', 'm']]) ?>
</section>

<section id="tp" class="pest" role="tabpanel" hidden><div class="dues"><div>
  <div class="fila"><?= f_chk('art_pts', 'PVP Lliure', $f) ?><?= f_chk('art_pes', 'Pes', $f) ?><?= f_chk('art_cdia', 'Stock Diari', $f) ?></div>
  <?= f_sel('art_tpv', 'Grup Caixa', $f, f_opciones('cen_t32cai')) ?>
  <?= f_chk('art_ed', 'Encàrrecs control Fabricació Dies', $f) ?>
  <fieldset class="radios"><legend>Fabricació</legend>
    <?php foreach (['art_e1' => 'Dilluns', 'art_e2' => 'Dimarts', 'art_e3' => 'Dimecres', 'art_e4' => 'Dijous', 'art_e5' => 'Divendres', 'art_e6' => 'Dissabte', 'art_e7' => 'Diumenge'] as $c => $t) echo f_chk($c, $t, $f); ?>
  </fieldset>
  <?= f_num('art_ho', 'Hores fabricació', $f) ?>
</div><div>
  <?= f_txt('art_bmp', 'Imatge', $f, 50) ?><?= f_txt('art_tex', 'Comentari', $f, 50) ?><?= f_chk('art_texe', 'Mostrar Dades Comentari', $f) ?>
  <?= f_num('art_enva', 'Codi Equiv. Stock', $f) ?><?= f_num('art_codf', 'Codi Fabricació', $f) ?><?= f_num('art_imp', 'Impresora', $f) ?>
</div></div></section>

<section id="cb" class="pest" role="tabpanel" hidden>
  <?= f_rejilla_q('SELECT art_des FROM cen_t11artb WHERE art_cod = ? ORDER BY art_des', [$cod], ['art_des' => ['Codi Barres']]) ?>
</section>

<section id="cm" class="pest" role="tabpanel" hidden>
  <?= f_rejilla_q('SELECT art_codm, art_des, art_can FROM cen_t11artm WHERE art_cod = ? ORDER BY art_codm', [$cod], ['art_codm' => ['Art.', 'n'], 'art_des' => ['Nom'], 'art_can' => ['Quantitat', 'm']]) ?>
  <?= f_num('art_bl', 'Compost Nº Articles lliures', $f) ?>
</section>

<section id="tr" class="pest" role="tabpanel" hidden><div class="dues"><div>
  <?= f_txt('art_reg', 'Registre Sanitari', $f, 50) ?>
  <?php foreach (['art_des1', 'art_des2', 'art_des3', 'art_des4'] as $i => $c) echo f_txt($c, $i ? '' : 'Ingredients Tipus env.', $f, 50); ?>
  <?= f_num('art_cad', 'Consumir preferentment abans de (dies)', $f) ?>
  <div class="fila"><?= f_num('art_uc', 'Uni.Caixa', $f) ?><?= f_num('art_pc', 'Pes Caixa', $f) ?></div>
  <div class="fila"><?= f_num('art_up', 'Uni./Palet', $f) ?><?= f_txt('art_tp', 'T.Art', $f, 60) ?></div>
  <?= f_sel('art_eti1', 'Etiqueta', $f, $impresos) ?>
</div><div>
  <label class="c" style="grid-template-columns:1fr"><span>+ Ingredients</span><textarea name="art_ing" rows="12"><?= h($f['art_ing'] ?? '') ?></textarea></label>
</div></div></section>

<section id="al" class="pest" role="tabpanel" hidden>
  <input type="hidden" name="alergens_form" value="1">
  <?php
  $te = []; try { foreach (q('SELECT art_ale FROM cen_t11alerg WHERE art_cod = ?', [$cod]) as $x) $te[(int)$x['art_ale']] = 1; } catch (Throwable $e) { echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; }
  $desc = []; try { foreach (q('SELECT em_cod, des1 FROM cen_t52alerg ORDER BY em_cod') as $x) $desc[(int)$x['em_cod']] = (string)$x['des1']; } catch (Throwable $e) {}
  if (!$desc) $desc = array_fill_keys(range(1, 14), '');
  echo '<div class="alergens">';
  foreach ($desc as $n => $d) {
      $tit = trim(strtok(str_replace("\r", '', $d) ?: (string)$n, "\n"));
      echo '<label class="k" title="' . h($d) . '"><input type="checkbox" name="alergen[]" value="' . $n . '"' . (isset($te[$n]) ? ' checked' : '') . '> ' . h($tit !== '' ? $tit : (string)$n) . '</label>';
  }
  echo '</div>';
  ?>
</section>

<section id="nu" class="pest" role="tabpanel" hidden>
  <h3>INF. NUTRICIONAL</h3>
  <?php foreach (['art_n1' => 'Valor energètic kJ/kcal', 'art_n2' => 'Greixos (g)', 'art_n3' => 'dels quals saturats (g)', 'art_n4' => 'Hidrats de carboni (g)',
                  'art_n5' => 'dels quals sucres (g)', 'art_n6' => 'Proteïnes (g)', 'art_n7' => 'Sal (g)'] as $c => $t) echo f_txt($c, $t, $f, 40, 20); ?>
</section>
<?php endif; ?>
</form>
<script>
// Esc (com FACWIN): si hi ha canvis pregunta si es desen (Sí = desar, No = sortir sense desar); després torna a la pantalla en blanc.
(function () {
  var f = document.getElementById('fitxa'); if (!f || f.dataset.art !== '1') return;
  var brut = f.dataset.nou === '1';
  var marca = function (ev) { if (ev.target.id !== 'codi') brut = true; };
  f.addEventListener('input', marca); f.addEventListener('change', marca);
  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape' || ev.defaultPrevented || document.querySelector('dialog[open]')) return;
    ev.preventDefault();
    if (!brut) { location = 'articles.php'; return; }
    window.erpPregunta(f.dataset.msgEsc).then(function (si) {
      if (!si) { brut = false; location = 'articles.php'; return; }
      var d = f.querySelector('[name=art_des]'); if (d && !d.value.trim()) { d.focus(); return; }
      document.getElementById('seguent').value = '1';
      var b = document.createElement('input'); b.type = 'hidden'; b.name = 'desar'; b.value = '1'; f.appendChild(b); f.submit();
    });
  });
})();
</script>
<?php endif; ?>
<?php finestra_fi(); foot();
