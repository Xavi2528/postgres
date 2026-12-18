<?php
// Articles (com FACWIN): cercador, capçalera i pestanyes General, Tarifa Venda, Proveïdor, CC Botiga, Cost Article,
// Dades Caixa, Codi Barres Caixa, Compost Caixa, Traçabilitat, Alergènics i Inf. Nutricional.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/envas.php';   // 1.97: pestanya Envasos (envasos de l'article i el per defecte)
require_login();
try { env_taules(); } catch (Throwable $e) { error_log('erpweb articles envas: ' . $e->getMessage()); }   // abans de cap transacció (CREATE fa commit)
require __DIR__ . '/inc/artcontrol.php';   // 2.119: Compost Caixa amb marca Compost / Diada / Oferta, dates i quantitat màxima
try { actl_taules(); } catch (Throwable $e) { error_log('erpweb articles control: ' . $e->getMessage()); }

require __DIR__ . '/inc/articles_camps.php';   // CAMPS_ART (també els fa servir l'Excel per modificar)
require __DIR__ . '/inc/rejilles.php';         // rejilles editables: tarifes, cost, proveïdors, CC botiga, codis de barres, compost
art_memo_columna();                            // comentari com a camp memo (la primera vegada crea la columna i hi passa els .RTF)

$cod = (int)($_GET['c'] ?? 0); $nou = isset($_GET['nou']); $msg = ''; $err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        // 2.158 (28/11/2026, l'usuari: «en artículos has de poner la basura para borrar, y si está activo pedir contraseña administrador»):
        // esborrar l'article i la seva configuració (tarifes, proveïdors, CC botiga, codis de barres, compost, alergènics, envasos, control).
        // Els albarans, factures i tiquets on ha sortit no es toquen. Actiu = sense Data Baixa (o encara no ha arribat): cal la contrasenya
        // d'un administrador (treballador amb el permís de privacitat) o la llau mestra.
        if (($_POST['accio'] ?? '') === 'esborrar') {
            $a = q1('SELECT art_cod, art_des, art_baj FROM articles WHERE art_cod = ?', [$cod]);
            if (!$a) throw new RuntimeException('Aquest article no existeix.');
            $actiu = empty($a['art_baj']) || (string)$a['art_baj'] > date('Y-m-d');
            $qui = 'baixa';
            if ($actiu) {
                $cla = trim((string)($_POST['clau_adm'] ?? ''));
                if ($cla === '') throw new RuntimeException('L\'article està actiu: cal la contrasenya d\'un administrador.');
                if (freno_bloqueado('cod') && !es_maestra($cla)) throw new RuntimeException('Massa intents. Espera 15 minuts o escriu la llave mestra.');
                $qui = es_maestra($cla) ? 'llau mestra' : '';
                if ($qui === '') foreach (q("SELECT g_cod, g_des, g_cla FROM trabajo WHERE COALESCE(g_vser, 0) = 1 AND (g_baja IS NULL OR g_baja > CURDATE()) AND TRIM(COALESCE(g_cla, '')) <> ''") as $w)
                    if (seg_clau_igual((string)$w['g_cla'], $cla)) { $qui = $w['g_cod'] . ' ' . trim((string)$w['g_des']); break; }
                if ($qui === '') { freno_fallo('cod'); usleep(600000); throw new RuntimeException('Contrasenya incorrecta o sense permís d\'administrador.'); }
                freno_ok('cod');
            }
            db()->beginTransaction();
            foreach (['artpreu' => 'art_cod', 'artprov' => 'art_cod', 'artcli' => 'art_cod', 'artcoste' => 'art_cod', 'artesp' => 'art_cod', 'artgana' => 'art_cod',
                      'cen_t11alerg' => 'art_cod', 'cen_t11artb' => 'art_cod', 'cen_t11artm' => 'art_cod', 'art_envas' => 'art', 'art_control' => 'art_cod'] as $tb => $col) {
                try { ex("DELETE FROM `$tb` WHERE `$col` = ?", [$cod]); } catch (Throwable $x) {}   // taula o columna que no hi és: res
            }
            ex('DELETE FROM articles WHERE art_cod = ?', [$cod]);
            db()->commit();
            registre('article_esborrar', $cod . ' ' . trim((string)$a['art_des']) . ($actiu ? ' (actiu) · ' . $qui : ' (de baixa)'));
            header('Location: articles.php?esborrat=' . $cod); exit;
        }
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
            $abans = $existeix ? (q1('SELECT art_cos, art_iva, art_req FROM articles WHERE art_cod = ?', [$cod]) ?? []) : [];
            // Article nou (s'ha escrit un codi que no existia): es dona d'alta en desar, com FACWIN
            if (!$existeix) ex("INSERT INTO articles (art_cod, art_des, art_tip, art_tipc, art_tie, art_car, art_enc, art_env, art_alm) VALUES (?,?,1,1,1,'N','N','N',1)", [$cod, mb_substr(trim((string)$_POST['art_des']), 0, 27)]);
            f_guardar('articles', CAMPS_ART, 'art_cod = ?', [$cod]);
            // Alergènics: les caselles marcades
            if (isset($_POST['alergens_form'])) {
                ex('DELETE FROM cen_t11alerg WHERE art_cod = ?', [$cod]);
                foreach (array_unique(array_map('intval', (array)($_POST['alergen'] ?? []))) as $a) if ($a > 0 && $a < 100) ex('INSERT INTO cen_t11alerg (art_cod, art_ale) VALUES (?, ?)', [$cod, $a]);
            }
            art_desar_rejilles($cod, $abans);   // les rejilles de les pestanyes (com les DBGrid de FACWIN)
            actl_desar($cod);                   // 2.119: marca Compost / Diada / Oferta (després de la rejilla: mira que hi hagi articles)
            // Envasos (1.97): els de l'article i el per defecte; el per defecte posa l'«Envàs General» (Caixa × Env. als albarans)
            if (isset($_POST['aenv_form'])) {
                ex('DELETE FROM art_envas WHERE art = ?', [$cod]);
                $def = (int)($_POST['aenv_def'] ?? 0); $envs = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['aenv'] ?? [])))));
                if ($envs && !in_array($def, $envs, true)) $def = $envs[0];
                foreach ($envs as $e) if (q1('SELECT 1 x FROM envas WHERE codi = ?', [$e])) ex('INSERT INTO art_envas (art, envas, defecte) VALUES (?, ?, ?)', [$cod, $e, $e === $def ? 1 : 0]);
                if ($def) env_sync_articles($def);
            }
            db()->commit();
            // 2.182 (l'usuari: «estamos modificando un artículo de la pantalla, se ha de ir otra vez a la pantalla»): obert des de Configuració Pantalla → hi torna
            $torna = (string)($_POST['torna'] ?? '');
            if ($torna !== '' && preg_match('/^(?:pantalles|formula)\.php\?[\w=&%.-]*$/', $torna)) { header('Location: ' . $torna); exit; }
            if (!empty($_POST['seguent'])) { header('Location: articles.php?desat=' . $cod); exit; }   // Esc → desar: torna a la pantalla en blanc
            $msg = $existeix ? 'Article desat.' : 'Article donat d\'alta.';
        }
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb articles: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['alta'])) $msg = 'Article donat d\'alta: completa la fitxa i desa.';

if (isset($_GET['desat'])) $msg = 'Article ' . (int)$_GET['desat'] . ' desat.';
if (isset($_GET['copiat'])) $msg = t('Article copiat de') . ' ' . (int)$_GET['copiat'] . '.';   // 2.126: Copiar Article
if (isset($_GET['esborrat'])) $msg = t('Article esborrat') . ': ' . (int)$_GET['esborrat'];   // 2.158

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
// Sense codi: la fitxa sencera amb tots els camps en blanc (només s'hi pot escriure el codi; erp.js bloqueja la resta amb data-buida)
$buida = false;
if (!$nou && !$f) { $buida = true; try { foreach (q('SHOW COLUMNS FROM articles') as $c) $f[$c['Field']] = null; } catch (Throwable $e) { $buida = false; } }
$ant = $f && !$buida ? (q1('SELECT MAX(art_cod) c FROM articles WHERE art_cod < ?', [$cod])['c'] ?? null) : null;
$seg = $f ? (q1('SELECT MIN(art_cod) c FROM articles WHERE art_cod > ?', [$cod])['c'] ?? null) : null;

head('Articles');
$avis = ($msg ? '<span class="okmsg" role="status">' . h(t($msg)) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
// Barra d'icones com la de FACWIN (les que encara no estan fetes surten en gris)
finestra('Articles', 'article', [
    ['obrir', 'Obrir'], ['refrescar', 'Desfer els canvis', $nou ? 'href:articles.php' : 'href:articles.php?c=' . $cod], ['llistat', 'Llistat Articles', 'href:llistart.php'], ['excel', 'Modificació Excel', 'href:art_importar.php'],
    ['proveidors', 'Proveïdors'], ['compra', 'Compra'], ['nou', 'Alta Article', 'href:articles.php?nou=1'],
    ['copiar', 'Copiar Article', 'href:artcopi.php' . ($cod > 0 && !$buida ? '?de=' . $cod : '')],   // 2.126: com FACWIN (ArtCopi)
    ['canvi_seq', 'Canviar condicions en sèrie', 'href:art_seq.php'],   // 2.770 (l'usuari: «cambiar condiciones secuencial… para poner muchos artículos en pantalla de cafetería»)
    ['qr', 'Crear etiqueta (QR o codi 128)', ($f && !$nou && !$buida && !$altaNova) ? 'id:bqr' : null],   // 2.551: QR de prova per al lector de la Caixa
    ['esborrar', 'Esborrar', ($nou || $buida || $altaNova) ? null : 'id:besb'], ['desar', 'Desar (Ctrl+S)', $nou ? 'submit:alta' : ($buida ? null : 'submit:desar')], ['cercar', 'Cercar (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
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
<form method="post" id="fitxa" class="fitxa" action="articles.php?c=<?= $cod ?>" <?= $buida ? 'data-buida="1"' : ($f ? 'data-blanc="articles.php" data-oblig="art_des"' : '') ?> data-nou="<?= $altaNova ? 1 : 0 ?>" data-desar-directe="1"<?php /* 2.181 (l'usuari): la ✓ verda grava sense preguntar */ ?>
      data-msg-esc="<?= h(t('Vols desar els canvis de l\'article? (Sí = desar, No = sortir sense desar)')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="seguent" id="seguent" value=""><?php $tornaP = (string)($_GET['torna'] ?? $_POST['torna'] ?? ''); if ($tornaP !== '' && preg_match('/^(?:pantalles|formula)\.php\?[\w=&%.-]*$/', $tornaP)): ?><input type="hidden" name="torna" value="<?= h($tornaP) ?>">
<script>document.addEventListener('DOMContentLoaded', function () { document.querySelectorAll('.finestra .feines a.fsortir, .finestra .ftancar').forEach(function (a) { a.setAttribute('href', <?= json_encode($tornaP) ?>); }); });</script><?php endif; ?>
<?php if ($altaNova): ?><input type="hidden" name="alta_nova" value="1"><?php endif; ?>
<?php
    $ivas = []; try { foreach (q('SELECT g_cod, tpci, g_des FROM tiva ORDER BY g_cod') as $x) $ivas[(string)$x['g_cod']] = rtrim(rtrim(number_format((float)$x['tpci'], 2, '.', ''), '0'), '.') . ' %'; } catch (Throwable $e) {}
    $impresos = f_opciones('gimpres');
?>
<div class="acap">
 <div class="col">
  <label class="c"><span><?= h(t('Codi')) ?></span><input id="codi" value="<?= $f && !$buida ? h($f['art_cod']) : '' ?>" inputmode="numeric" class="n" style="width:8ch" data-anar="articles.php?<?= preg_match('/^formula\.php\?[\w=&%.-]*$/', $tornaP) ? 'torna=' . h(rawurlencode($tornaP)) . '&amp;' : '' ?>c=" data-nou-url="articles.php?nou=1" title="<?= h(t('Escriu un codi i prem Enter')) ?>"<?= $f && !$buida ? '' : ' autofocus' ?>></label>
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
  <fieldset class="artde"><legend><?= h(t('Article de')) ?></legend><?= f_chk('art_tip', 'Venda', $f) ?><?= f_chk('art_tipc', 'Compra', $f) ?><?= f_chk('art_tie', 'Caixa', $f) ?></fieldset>
  <?= f_sel('art_iva', 'IVA', $f, $ivas) ?>
  <?= f_dat('art_baj', 'Data Baixa', $f) ?>
<?php // 2.443 (l'usuari: «el menú de abajo sube dos líneas, enderézalo todo»): les fletxes i l'aspecte, dins la 3a columna (hi ha lloc): cap línia de més ?>
  <div class="navega">
   <?= $ant !== null ? '<a href="articles.php?c=' . (int)$ant . '" title="' . h(t('Anterior')) . '">' . icona_f('ant', 30) . '</a>' : '<span class="off">' . icona_f('ant', 30) . '</span>' ?>
   <?= $seg !== null ? '<a href="articles.php?c=' . (int)$seg . '" title="' . h(t('Següent')) . '">' . icona_f('seg', 30) . '</a>' : '<span class="off">' . icona_f('seg', 30) . '</span>' ?>
  </div>
 </div>
<?php // 2.438 (l'usuari: «en la ficha del artículo nos falta la imagen»): es veu la imatge del camp Imatge (Dades Caixa), es tria de la galeria o es puja del PC ?>
 <div class="artimg">
  <div class="aiv" id="aiV" title="<?= h(t('Triar imatge')) ?>"></div>
  <div class="aib"><button type="button" id="aiTria">🖼 <?= h(t('Triar imatge')) ?></button>
   <label class="aibt">📷 <?= h(t('Del PC')) ?><input type="file" id="aiPc" accept="image/*,.bmp" hidden></label>
   <button type="button" id="aiTreu" title="<?= h(t('Treure la imatge')) ?>">✕ <?= h(t('Treure')) ?></button></div>
 </div>
<?php else: ?>
 </div>
<?php endif; ?>
</div>
<?php if ($f): ?>
<?php
// Rejilles editables: les files que ja hi ha + línies en blanc (erp.js n'afegeix més en escriure a l'última)
$per = art_periode(); $pvd = art_pvd(); $PV = "pv$per"; $PVS = "pv{$per}s"; $DTO = "dto$per";
$filPreu = $filProv = $filCC = $filCB = $filCM = [];
if (!$buida && !$altaNova) {
    try {
        $filPreu = q('SELECT p.*, n.g_des FROM artpreu p LEFT JOIN artnomt n ON n.g_cod = p.art_tar WHERE p.art_cod = ? ORDER BY p.art_tar', [$cod]);
        $filProv = q('SELECT p.*, v.g_des FROM artprov p LEFT JOIN proveed v ON v.g_cod = p.art_prov WHERE p.art_cod = ? ORDER BY p.art_num', [$cod]);
        $filCC = q('SELECT art_cli, art_cen FROM artcli WHERE art_cod = ? ORDER BY art_cli', [$cod]);
        $filCB = q('SELECT id, art_des FROM cen_t11artb WHERE art_cod = ? ORDER BY art_des', [$cod]);
        $filCM = q('SELECT id, art_codm, art_des, art_can, art_pre FROM cen_t11artm WHERE art_cod = ? ORDER BY art_codm', [$cod]);
    } catch (Throwable $e) { error_log('erpweb articles rejilles: ' . $e->getMessage()); echo '<p class="err">' . h(motivo_bd($e)) . '</p>'; }
}
$ivasPct = []; try { foreach (q('SELECT g_cod, tpci FROM tiva') as $x) $ivasPct[(string)$x['g_cod']] = (float)$x['tpci']; } catch (Throwable $e) {}
$blanques = [[], [], []];
$data = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
$imp = fn($v, $d = 2) => ($v === null || $v === '') ? '' : number_format((float)$v, $d, ',', '.');
?>
<input type="hidden" name="rej_art" value="1">

<?= f_pestanyes(['g' => 'General', 'tv' => 'Tarifa Venda', 'pr' => 'Proveïdor', 'cc' => 'CC Botiga', 'co' => 'Cost Article', 'tp' => 'Dades Caixa',
                 'cb' => 'Codi Barres Caixa', 'cm' => 'Compost Caixa', 'tr' => 'Traçabilitat', 'al' => 'Alergènics', 'nu' => 'Inf.Nutricional', 'en' => 'Envasos']) ?>

<section id="g" class="pest" role="tabpanel"><div class="gen"><div class="col">
  <fieldset class="fila caixeta"><?= f_chksn('art_car', 'Càrrec', $f) ?><?= f_chksn('art_enc', 'Encàrrec', $f) ?><?= f_chksn('art_env', 'Envasat', $f) ?></fieldset>
  <?= f_chk('art_sum', 'Copiar al Generar Albarans', $f) ?>
  <?= f_sel('art_cfab', 'Centre Fabricació', $f, f_opciones('gfab')) ?><?= f_sel('art_mod', 'Tipus Article', $f, f_opciones('gtipo')) ?>
  <?= f_num('art_rt', 'G.Obrador', $f, 6) ?><?= f_num('art_minp', 'Quantitat Mínima Producció', $f, 6) ?><?= f_num('art_cenv', 'Envàs General', $f, 6) ?>
  <div class="fila"><?= f_chk('art_st', 'Control Stock', $f) ?><?= f_num('art_min', 'Stock Mínim', $f, 6) ?></div>
  <?= f_sel('art_eti', 'Etiqueta Venda', $f, $impresos) ?>
  <?= f_sel('art_etif', 'Etiqueta Fabricació', $f, $impresos) ?><?php // 2.188: l'etiqueta que s'imprimeix en fabricar a l'Obrador ?>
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
  <p class="mut"><?= h(t('Període de tarifa vigent')) ?>: <?= $per ?>. <?= h(t('Escriu el P.V.P o el preu sense IVA: l\'altre es calcula amb l\'IVA de l\'article.')) ?></p>
  <?= str_replace('<table class="rej-ed"', '<table class="rej-ed" id="rejtar" data-ivas="' . h(json_encode($ivasPct)) . '" data-pvd="' . $pvd . '"', rej_cap('tar', ['TARIFA' => '', 'P.V.P' => 'n', 'Sense IVA' => 'n', 'Dte' => 'n', 'Data canvi' => '', 'P.V.P abans' => 'n'], 'estret')) ?>
<?php $i = 0; foreach (array_merge($filPreu, $blanques) as $r): $n = "tar[$i]"; $e = !empty($r); ?>
   <tr><td><?= rej_k($n, $r['art_tar'] ?? '') . rej_sel($n . '[tar]', f_opciones('artnomt'), $r['art_tar'] ?? '', true) ?></td>
    <td><?= rej_n($n . '[pv]', $r[$PV] ?? null, $pvd, 10) ?></td><td><?= rej_n($n . '[pvs]', $r[$PVS] ?? null, $pvd, 10) ?></td><td><?= rej_n($n . '[dto]', $r[$DTO] ?? null, 2, 7) ?></td>
    <td class="ro"><?= h($data($r['art_fec'] ?? null)) ?></td><td class="n ro"><?= h($imp($r['art_ant'] ?? null, $pvd)) ?></td><td><?= rej_x($n, $e) ?></td></tr>
<?php $i++; endforeach; ?>
  <?= rej_fi() ?>
</section>

<section id="pr" class="pest" role="tabpanel" hidden>
  <?= rej_cap('prv', ['Prov.' => '', 'Raó Social' => '', 'Nom Article' => '', 'Env.' => 'n', 'Preu' => 'n', 'Dte' => 'n', 'P. Verd' => 'n', 'Última Compra' => '', 'Quantitat' => 'n', 'Cost' => 'n', 'Fila' => '']) ?>
<?php
// 2.84 (l'usuari, com FACWIN): cada fila del proveïdor té dues carpetes. Les caselles són dins del formulari (en un <dialog>) i es desen amb l'article.
//   Dades: data alta/baixa, fabricant, Codi Article Fabricant (el codi del proveïdor), unitat compra/venda, càlcul per caixes, mesura, article d'obrador, preu net pactat del/al
//   Comptabilitat: subcompta compra, devolució compra, % IRPF i subcompta IRPF, centre de cost
$mesures = f_opciones('gmed'); $centresP = f_opciones('gcentro');
$carpetes = function (string $n, array $r) use ($mesures, $centresP): string {
    $dt = fn($c, $etq) => '<label class="c"><span>' . h(t($etq)) . '</span><input type="date" name="' . h($n . "[$c]") . '" value="' . h((string)($r["art_$c"] ?? '')) . '"></label>';
    $tx = fn($c, $etq, $w, $max, $x = '') => '<label class="c"><span>' . h(t($etq)) . '</span><input name="' . h($n . "[$c]") . '" value="' . h((string)($r["art_$c"] ?? '')) . '" maxlength="' . $max . '" style="width:' . $w . 'ch"' . $x . '></label>';
    $nm = fn($c, $etq, $dec, $w) => '<label class="c"><span>' . h(t($etq)) . '</span>' . rej_n($n . "[$c]", $r["art_$c"] ?? null, $dec, $w) . '</label>';
    $ck = fn($c, $etq) => '<label class="k"><input type="hidden" name="' . h($n . "[$c]") . '" value="0"><input type="checkbox" name="' . h($n . "[$c]") . '" value="1"' . (!empty($r["art_$c"]) ? ' checked' : '') . '> ' . h(t($etq)) . '</label>';
    $sl = fn($c, $etq, $op) => '<label class="c"><span>' . h(t($etq)) . '</span>' . rej_sel($n . "[$c]", $op, $r["art_$c"] ?? '') . '</label>';
    $tanca = '<div class="botons"><button type="button" class="bcopia" data-tanca>' . icona_f('ok', 18) . ' ' . h(t('D\'acord')) . '</button></div>';
    $titol = h(trim((string)($r['art_des'] ?? '') . ((int)($r['art_num'] ?? 0) ? ' · ' . t('fila') . ' ' . (int)$r['art_num'] : '')));
    return '<button type="button" class="bcopia bcarp" data-carpeta="cdades" title="' . h(t('Dades de la fila del proveïdor')) . '">' . icona_f('obrir', 16) . ' ' . h(t('Dades')) . '</button>'
         . '<button type="button" class="bcopia bcarp" data-carpeta="ccompt" title="' . h(t('Comptabilitat de la fila del proveïdor')) . '">' . icona_f('llistat', 16) . ' ' . h(t('Compt.')) . '</button>'
         . '<dialog class="dcarpeta cdades"><h3>' . $titol . '</h3><input type="hidden" name="' . h($n) . '[carp]" value="1">'
         . '<div class="fila">' . $dt('al', 'Data Alta') . $dt('baj', 'Data Baixa') . '</div>'
         . '<div class="fila">' . $tx('pob', 'Fabricant', 8, 9, ' inputmode="numeric" class="n" data-cerca="proveidors" data-cerca-titol="' . h(t('Cercar proveïdor')) . ' (F2)"') . $tx('cfab', 'Codi Article Fabricant', 20, 20) . $ck('ob', "Article d'obrador") . '</div>'
         . '<div class="fila">' . $nm('uc', 'Unitat Compra', 3, 9) . $nm('uv', 'Unitat Venda', 3, 9) . $ck('mu', 'Càlcul per Caixes') . $sl('med', 'Mesura', $mesures) . '</div>'
         . '<div class="fila">' . $nm('pvf', 'Preu Net Pactat', 4, 10) . $dt('fec1', 'Del') . $dt('fec2', 'Al') . '</div>' . $tanca . '</dialog>'
         . '<dialog class="dcarpeta ccompt"><h3>' . $titol . '</h3>'
         . '<div class="fila">' . $tx('cta', 'Subcompta Compra', 11, 9, ' class="n"') . $tx('va', 'Devol. Compra', 11, 9, ' class="n"') . '</div>'
         . '<div class="fila">' . $nm('ir', '% IRPF', 2, 7) . $tx('irc', 'Subcompta IRPF', 11, 9, ' class="n"') . '</div>'
         . '<div class="fila">' . $sl('cen', 'Centre Cost', $centresP) . '</div>' . $tanca . '</dialog>';
};
$i = 0; foreach (array_merge($filProv, $blanques) as $r): $n = "prv[$i]"; $e = !empty($r); ?>
   <tr><td><?= rej_k($n, isset($r['art_num']) ? $r['art_num'] . '|' . ($r['art_prov'] ?? '') : '') . rej_in($n . '[prov]', $r['art_prov'] ?? '', 7, ' inputmode="numeric" class="n" data-cerca="proveidors" data-cerca-titol="' . h(t('Cercar proveïdor')) . ' (F2)" title="F2: ' . h(t('Cercar proveïdor')) . '"') ?></td>
    <td class="nomref"><?= h((string)($r['g_des'] ?? '')) ?></td>
    <td><?= rej_in($n . '[des]', $r['art_des'] ?? '', 26, ' maxlength="40"') ?></td><td><?= rej_n($n . '[env]', $r['art_cenv'] ?? null, 2, 7) ?></td>
    <td><?= rej_n($n . '[en]', $r['art_en'] ?? null, 2, 10) ?></td><td><?= rej_n($n . '[dto]', $r['art_dto'] ?? null, 2, 7) ?></td>
    <td class="n ro"><?= h($imp($r['art_pp'] ?? null)) ?></td><td class="ro"><?= h($data($r['art_fec'] ?? null)) ?></td><td class="n ro"><?= h($imp($r['art_can'] ?? null)) ?></td><td class="n ro"><?= h($imp($r['art_cos'] ?? null, 4)) ?></td>
    <td class="carps"><?= $carpetes($n, $r) ?></td>
    <td><?= rej_x($n, $e) ?></td></tr>
<?php $i++; endforeach; ?>
  <?= rej_fi() ?>
  <script>
  // 2.84: obrir / tancar les carpetes de cada fila del proveïdor (els canvis es desen amb la ✓ de l'article)
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-carpeta]'); if (b) { ev.preventDefault(); var d = b.parentNode.querySelector('dialog.' + b.dataset.carpeta); if (d) { d.showModal(); var f = d.querySelector('input:not([type=hidden]),select'); if (f) f.focus(); } return; }
    var t = ev.target.closest('[data-tanca]'); if (t) { ev.preventDefault(); t.closest('dialog').close(); }
  });
  </script>
  <p class="mut"><?= h(t('Si el nom de l\'article es deixa buit, s\'hi posa la descripció de l\'article. F2 al codi: cercar proveïdor.')) ?></p>
</section>

<section id="cc" class="pest" role="tabpanel" hidden>
  <?= rej_cap('cc', ['Botiga' => '', 'Centre Cost' => ''], 'estret') ?>
<?php $i = 0; $botigues = f_opciones('t49ten', 'em_cod', 'em_nom'); $centres = f_opciones('gcentro');
      foreach (array_merge($filCC, $blanques) as $r): $n = "cc[$i]"; $e = !empty($r); ?>
   <tr><td><?= rej_k($n, $r['art_cli'] ?? '') . rej_sel($n . '[bot]', $botigues, $r['art_cli'] ?? '', true) ?></td><td><?= rej_sel($n . '[cen]', $centres, $r['art_cen'] ?? '') ?></td><td><?= rej_x($n, $e) ?></td></tr>
<?php $i++; endforeach; ?>
  <?= rej_fi() ?>
</section>

<section id="co" class="pest" role="tabpanel" hidden>
  <div class="fila"><?= f_num('art_pcom', 'Cost Compra', $f, 11) ?><?= f_num('art_pcom1', 'Anterior', $f, 11) ?><?= f_chk('art_req', 'R.Equiv.', $f) ?></div>
  <div class="fila"><?= f_num('art_cos', 'Cost Venda', $f, 11) ?><?= f_num('art_cos1', 'Anterior', $f, 11) ?></div>
  <div class="rej rejed"><table><thead><tr><th><?= h(t('TARIFA')) ?></th><th class="n">P.V.P</th><th class="n"><?= h(t('Sense IVA')) ?></th><th class="n"><?= h(t('% Ben.')) ?></th><th class="n"><?= h(t('Preu Ideal')) ?></th><th class="n"><?= h(t('Ideal +IVA')) ?></th><th class="n"><?= h(t('Dif Tar-Ideal')) ?></th><th class="n"><?= h(t('BEN. NET')) ?></th></tr></thead><tbody>
<?php if (!$filPreu): ?><tr><td colspan="8" class="mut"><?= h(t('No hi ha cap línia.')) ?></td></tr><?php endif; ?>
<?php $i = 0; foreach ($filPreu as $r): $n = "cos[$i]"; $bo = ($r['ben'] ?? null) === null ? '' : number_format((float)$r['ben'], 2, '.', ''); ?>
   <tr<?= (float)($r['dif'] ?? 0) < 0 ? ' class="neg"' : '' ?>><td><?= h((string)($r['g_des'] ?? $r['art_tar'])) ?><?= rej_k($n, $r['art_tar']) ?><input type="hidden" name="<?= $n ?>[o]" value="<?= h($bo) ?>"></td>
    <td class="n"><?= h($imp($r[$PV] ?? null, $pvd)) ?></td><td class="n"><?= h($imp($r[$PVS] ?? null, $pvd)) ?></td>
    <td><input name="<?= $n ?>[ben]" value="<?= h($bo) ?>" inputmode="decimal" class="n" style="width:7ch"></td>
    <td class="n"><?= h($imp($r['pvis'] ?? null, $pvd)) ?></td><td class="n"><?= h($imp($r['pvi'] ?? null, $pvd)) ?></td><td class="n"><?= h($imp($r['dif'] ?? null, $pvd)) ?></td><td class="n"><?= h($imp($r['bent'] ?? null, $pvd)) ?></td></tr>
<?php $i++; endforeach; ?>
  </tbody></table></div>
  <p class="mut"><?= h(t('Escriu el % de benefici: en desar es calculen el preu ideal, la diferència i el benefici net (amb % 0 es treu del preu de tarifa). Les tarifes noves es posen a la pestanya Tarifa Venda.')) ?></p>
</section>

<section id="tp" class="pest" role="tabpanel" hidden><div class="dues"><div>
  <div class="fila"><?= f_chk('art_pts', 'PVP Lliure', $f) ?><?= f_chk('art_pes', 'Pes', $f) ?><?= f_chk('art_cdia', 'Stock Diari', $f) ?></div>
  <?= f_sel('art_tpv', 'Grup Caixa', $f, f_opciones('cen_t32cai')) ?>
  <?php // 2.609 (l'usuari: «en el artículo hemos de poner una marca que es pedir en cocina o en cafetería»): inc/treballs.php ?>
  <?= f_sel('art_prep', 'Demanar a', $f, f_opciones('gprep')) ?>
  <?php // 2.613 (l'usuari: «si hacemos un café, ¿de dónde descontamos la materia prima?… del almacén de la tienda»): tpvweb/inc/prep_fab.php
    $senseM = []; try { $senseM = array_map(fn($x) => trim((string)$x['em_nom']), q('SELECT em_nom FROM t49ten WHERE COALESCE(em_alm, 0) = 0 ORDER BY em_cod')); } catch (Throwable $e) {} ?>
  <fieldset class="caixeta"><?= f_chk('art_pfab', 'Es prepara a la botiga', $f) ?>
  <p class="mut" style="margin:4px 0 0"><?= h(t('En cobrar-lo, les matèries de la seva fórmula es resten del magatzem de la botiga (una fabricació per dia).')) ?></p>
  <?php if (!empty($f['art_pfab']) && trim((string)($f['art_ctai'] ?? '')) === '') echo '<p style="margin:4px 0 0"><b>⚠ ' . h(t('Falta la Fórmula Base (pestanya General): sense fórmula no es resta res.')) . '</b></p>'; ?>
  <?php if (!empty($f['art_pfab']) && $senseM) echo '<p style="margin:4px 0 0"><b>⚠ ' . h(t('Botigues sense magatzem a la fitxa, on no es resta res:')) . ' ' . h(implode(', ', $senseM)) . '</b></p>'; ?></fieldset>
  <?php // 2.576 (l'usuari: «es diu per hores»): control d'encàrrecs, inc/enc_hores.php ?>
  <fieldset class="caixeta"><?= f_chk('art_ed', 'Control d\'encàrrecs per hores', $f) ?>
  <?= f_num('art_ho', 'Hores abans del dia d\'entrega', $f, 6) ?><p class="mut" id="hoex" style="margin:4px 0 0"></p>
  <?= f_num('art_ptot', '% del total que es fabrica', $f, 6) ?><?= f_num('art_pten', '% del que rep la botiga', $f, 6) ?>
  <p style="margin:4px 0 0"><button type="button" class="btn sec" id="hoinfb">INF</button></p>
  <div id="hoinf" class="mut" hidden><?php foreach (['Fora d\'hora, l\'encàrrec es guarda sense avís si no arriba a cap dels dos % o si a la comanda F d\'aquell dia hi ha peces sense repartir.', 'Si passa d\'un dels dos, la Caixa demana confirmar-lo amb l\'obrador per telèfon o WhatsApp i es crea una incidència.', 'El que entra fora d\'hora va a l\'albarà del viatge 2 de la botiga, marcat com a encàrrec.', 'En blanc: 5 % del total i 2 % de la botiga. Amb 0, s\'ha de confirmar sempre.', 'Els articles d\'una Diada (Compost Caixa) van per la quantitat de la Diada, no per aquests %.'] as $x) echo '<p style="margin:4px 0">' . h(t($x)) . '</p>'; ?></div></fieldset>
  <fieldset class="radios"><legend><?= h(t('Fabricació')) ?></legend>
    <?php foreach (['art_e1' => 'Dilluns', 'art_e2' => 'Dimarts', 'art_e3' => 'Dimecres', 'art_e4' => 'Dijous', 'art_e5' => 'Divendres', 'art_e6' => 'Dissabte', 'art_e7' => 'Diumenge'] as $c => $t) echo f_chk($c, $t, $f); ?>
  </fieldset>
  <script>(function () { var c = document.getElementById('art_ed'), n = document.getElementById('art_ho'), o = document.getElementById('hoex'); if (!c || !n || !o) return;
    var D = <?= json_encode(array_map('t', ['diumenge', 'dilluns', 'dimarts', 'dimecres', 'dijous', 'divendres', 'dissabte']), JSON_UNESCAPED_UNICODE) ?>, T = <?= json_encode([t('Per a dimecres es pot encarregar fins'), t('a les'), t('Després, segons els % de sota.'), t('Posa-hi les hores: sense hores no hi ha control.')], JSON_UNESCAPED_UNICODE) ?>;
    function pinta() { var h = parseFloat(n.value.replace(',', '.')); if (!c.checked) { o.textContent = ''; return; } if (!(h > 0)) { o.textContent = T[3]; return; }
      var d = new Date(2026, 6, 8, 0, 0); d.setMinutes(-Math.round(h * 60)); o.textContent = T[0] + ' ' + D[d.getDay()] + ' ' + T[1] + ' ' + d.getHours() + ':' + ('0' + d.getMinutes()).slice(-2) + '. ' + T[2]; }   // 8/7/2026 = dimecres
    c.addEventListener('change', pinta); n.addEventListener('input', pinta); pinta();
    document.getElementById('art_ptot').placeholder = '5'; document.getElementById('art_pten').placeholder = '2';
    document.getElementById('hoinfb').onclick = function () { var p = document.getElementById('hoinf'); p.hidden = !p.hidden; }; })();</script>
</div><div>
  <?= f_txt('art_bmp', 'Imatge', $f, 50) ?>
  <?php $memo = (string)($f['art_memo'] ?? ''); $deRtf = $memo === '' && !$buida ? art_memo_antic((string)($f['art_tex'] ?? '')) : ''; ?>
  <label class="c" style="grid-template-columns:1fr"><span><?= h(t('Comentari')) ?><?= $deRtf !== '' ? ' <small class="mut">(' . h(t("tret de l'arxiu") . ' ' . $f['art_tex']) . ': ' . h(t('desa per guardar-lo')) . ')</small>' : '' ?></span><textarea name="art_memo" rows="8"><?= h($memo !== '' ? $memo : $deRtf) ?></textarea></label>
  <?= f_chk('art_texe', 'Mostrar Dades Comentari', $f) ?>
  <input type="hidden" name="art_tex" value="<?= h($f['art_tex'] ?? '') ?>">
  <?= f_num('art_enva', 'Codi Equiv. Stock', $f) ?><?= f_num('art_codf', 'Codi Fabricació', $f) ?><?= f_num('art_imp', 'Impresora', $f) ?>
</div></div></section>

<section id="cb" class="pest" role="tabpanel" hidden>
<?php // 2.371 (l'usuari): «en los campos código de barras no está insertar, ni borrar, ni aceptar» → botons com al Compost Caixa ?>
  <div class="cmbox"><div>
  <?= rej_cap('cb', ['Codi Barres' => ''], 'estret') ?>
<?php $i = 0; foreach (array_merge($filCB, $blanques) as $r): $n = "cb[$i]"; $e = !empty($r); ?>
   <tr><td><?= rej_k($n, $r['id'] ?? '') . rej_in($n . '[bar]', $r['art_des'] ?? '', 26, ' maxlength="25"') ?></td><td><?= rej_x($n, $e) ?></td></tr>
<?php $i++; endforeach; ?>
  <?= rej_fi() ?></div>
  <div class="cmbot">
   <button type="button" id="cbIns" title="<?= h(t('Inserir codi de barres')) ?>"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M12 4v16M4 12h16" stroke="#2e7d32" stroke-width="3.4" stroke-linecap="round"/></svg><span><?= h(t('Inserir')) ?></span></button>
   <button type="button" id="cbEsb" title="<?= h(t('Esborrar la línia triada')) ?>"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M4 12h16" stroke="#c62828" stroke-width="3.4" stroke-linecap="round"/></svg><span><?= h(t('Esborrar')) ?></span></button>
   <button type="button" id="cbAcc" title="<?= h(t('Desar els codis de barres')) ?>"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M4 13l5 5L20 6" fill="none" stroke="#2e7d32" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= h(t('Acceptar')) ?></span></button>
  </div></div>
  <style>#cb .cmbox>div:first-child{flex:0 1 360px;min-width:300px}#cb tr.cmsel td{background:#dbe7fb}#cb tr.esb input{text-decoration:line-through;color:#c62828}</style>
  <script>
  (function () {   // Inserir: primera línia buida (si no n'hi ha, una de nova); Esborrar: la línia triada (es treu en desar); Acceptar: desa la fitxa
    var t = document.querySelector('#cb table.rej-ed'); if (!t) return; var tb = t.tBodies[0], sel = null;
    var tria = function (tr) { if (sel) sel.classList.remove('cmsel'); sel = tr; if (tr) tr.classList.add('cmsel'); };
    tb.addEventListener('focusin', function (e) { var tr = e.target.closest('tr'); if (tr) tria(tr); });
    document.getElementById('cbIns').onclick = function () {
      var buida = [].filter.call(tb.rows, function (r) { var a = r.querySelector('input[name$="[bar]"]'); return a && !a.value.trim() && !r.classList.contains('esb'); })[0];
      if (!buida) {   // línia nova: còpia de l'última amb l'índex següent, buida i sense paperera
        var n = tb.rows.length, ult = tb.rows[n - 1]; buida = ult.cloneNode(true); buida.classList.remove('cmsel', 'esb');
        buida.querySelectorAll('input').forEach(function (i) { i.name = i.name.replace(/^cb\[\d+\]/, 'cb[' + n + ']'); if (i.type !== 'checkbox') i.value = ''; });
        var x = buida.querySelector('label.k'); if (x) x.remove(); tb.appendChild(buida);
      }
      var a = buida.querySelector('input[name$="[bar]"]'); tria(buida); a.focus();
    };
    document.getElementById('cbEsb').onclick = function () {
      if (!sel || sel.parentNode !== tb) { alert(<?= json_encode(t('Toca primer la línia que vols esborrar.'), JSON_UNESCAPED_UNICODE) ?>); return; }
      var x = sel.querySelector('input[name$="[x]"]');
      if (x) { x.checked = true; sel.classList.add('esb'); x.dispatchEvent(new Event('change', {bubbles: true})); }   // línia desada: s'esborra en desar
      else { var a = sel.querySelector('input[name$="[bar]"]'); if (a) { a.value = ''; a.dispatchEvent(new Event('input', {bubbles: true})); } }
    };
    document.getElementById('cbAcc').onclick = function () {   // com la ✓ verda de la fitxa
      var b = document.querySelector('button[form="fitxa"][name="desar"],button[form="fitxa"][name="alta"]'); if (b) { b.dataset.directe = '1'; b.click(); }   // 2.436: també en un article NOU (botó «alta»; abans s'enviava sense desar i es perdia)
    };
  })();
  </script>
</section>

<section id="cm" class="pest" role="tabpanel" hidden>
<?php // 2.128 (l'usuari): «en donar d'alta un compost hi ha d'haver un inserir article i esborrar de les línies del compost; només va codi i
      // quantitat, no preu: el preu és el de l'article mare» → fora la columna «Preu oferta»; botons Inserir / Esborrar com FACWIN ?>
  <div class="cmbox"><div class="cmesq">
  <?= rej_cap('cm', ['Art.' => '', 'Nom' => '', 'Quantitat' => 'n'], 'estret') ?>
<?php // 2.132 (l'usuari): «necessitem almenys 5 o 6 línies i després desplaçament» → com a mínim 6 files (les que falten, en blanc) i barra
      // 2.134 (l'usuari: «hi caben més línies fins arribar a baix»): la llista baixa fins al final de la pantalla
      $i = 0; foreach (array_merge($filCM, array_fill(0, max(2, 14 - count($filCM)), [])) as $r): $n = "cm[$i]"; $e = !empty($r); ?>
   <tr><td><?= rej_k($n, $r['id'] ?? '') . rej_in($n . '[art]', $r['art_codm'] ?? '', 8, ' inputmode="numeric" class="n" data-cerca="articles" data-cerca-extra="&amp;venda=1" data-cerca-titol="' . h(t('Cercar article de venda')) . ' (F2)" title="F2: ' . h(t('Cercar article de venda')) . '"') ?></td>
    <td class="nomref"><?= h((string)($r['art_des'] ?? '')) ?></td><td><?= rej_n($n . '[can]', $r['art_can'] ?? null, 2, 8) ?></td><td><?= rej_x($n, $e) ?></td></tr>
<?php $i++; endforeach; ?>
  <?= rej_fi() ?></div>
<?php // 2.131 (l'usuari): «el control de quantitat pot estar al costat dret d'inserir i esborrar, i falta la lupa» ?>
  <div class="cmbot"><?php // 2.133 (l'usuari): icones + lupa − en verd, blau i vermell; «Compost Nº Articles lliures» a sota d'Esborrar ?>
<?php // 2.436 (l'usuari): fora el botó Inserir (es clica el camp buit i s'escriu el codi) ?>
   <button type="button" id="cmCer" title="<?= h(t('Cercar l\'article de la línia triada (F2)')) ?>"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><circle cx="10" cy="10" r="6.2" fill="none" stroke="#1d56a5" stroke-width="2.6"/><path d="M14.6 14.6L21 21" stroke="#1d56a5" stroke-width="3.2" stroke-linecap="round"/></svg><span><?= h(t('Cercar')) ?></span></button>
   <button type="button" id="cmEsb" title="<?= h(t('Esborrar la línia triada')) ?>"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M4 12h16" stroke="#c62828" stroke-width="3.4" stroke-linecap="round"/></svg><span><?= h(t('Esborrar línia')) ?></span></button>
   <?php // 2.435 (l'usuari: «seguim tot amb Intro fins a Acceptar») ?>
   <button type="button" id="cmAcc" title="<?= h(t('Desar el compost')) ?>"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M4 13l5 5L20 6" fill="none" stroke="#2e7d32" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?= h(t('Acceptar')) ?></span></button>
   <div class="cmll"><?= f_num('art_bl', 'Compost Nº Articles lliures', $f, 5) ?><small class="ajuda"><?= h(t('Quantitat 0 = per triar a la caixa; lliures = quants se n\'escullen')) ?></small></div>
<?php // 2.559 (l'usuari, amb un dibuix de la pantalla): LOGO de la diada per a la web, sota «articles lliures»
      $aw = !$buida && !$altaNova ? (actl_web()[$cod] ?? null) : null; $awL = (int)($aw['v'] ?? 0); ?>
   <div class="wlogo" data-diada hidden><b><?= h(t('Logo a la web')) ?></b>
    <div class="wlv" id="wlv"><?= $awL ? '<img src="encarrec_web.php?f=logo&amp;art=' . (int)$cod . '&amp;v=' . $awL . '" alt="Logo">' : h(t('Sense logo: surt el general')) ?></div>
    <div class="wlb"><label class="aibt2">📷 <?= h(t('Del PC')) ?><input type="file" id="wlfit" accept="image/png,image/jpeg,image/webp"></label>
     <a href="#" role="button" class="aibt2" id="wltreu">✕ <?= h(t('Treure')) ?></a></div>
    <input type="hidden" name="actl_wlogo" id="wldada"><input type="hidden" name="actl_wtreu" id="wltr" value=""></div></div>
  <style>.cmbox{display:flex;gap:12px;align-items:flex-start;flex-wrap:wrap}.cmbox>.cmesq{flex:0 1 560px;min-width:420px}.cmbox .rej.rejed{max-width:none;width:100%;height:max(190px,calc(100vh - 310px));overflow-y:auto}.cmbox .rej.rejed thead th{position:sticky;top:0;z-index:1}.cmbox .rej.rejed table{width:100%}
   .cmbox th:nth-child(1),.cmbox td:nth-child(1){width:11ch}.cmbox th:nth-child(3),.cmbox td:nth-child(3){width:11ch}.cmbox th:last-child,.cmbox td:last-child{width:4ch}
   .cmbot{display:flex;flex-direction:column;gap:8px}.cmbot button{display:flex;align-items:center;gap:8px;padding:4px 12px;cursor:pointer;background:#fff;border:1px solid #9fb3d6;border-radius:4px;font-weight:600;white-space:nowrap}
   .cmbot button span{display:inline!important;position:static!important;width:auto!important;height:auto!important;clip:auto!important;color:#1d3f73;font-size:14px}
   #cm tr.cmsel td{background:#dbe7fb}
   .cmll{margin-top:6px;max-width:220px}.cmll label.c{display:flex;flex-direction:column;align-items:flex-start;gap:2px}.cmll label.c span{white-space:normal;font-weight:600}.cmll small{display:block;margin:2px 0 0!important;padding:0!important;text-align:left}</style>
  <script>
  (function () {   // Inserir: cerca d'article a la primera línia buida (després es posa la quantitat); Esborrar: la línia triada (es treu en desar)
    var t = document.querySelector('#cm table.rej-ed'); if (!t) return; var tb = t.tBodies[0], sel = null;
    tb.addEventListener('focusin', function (e) { var tr = e.target.closest('tr'); if (!tr) return; if (sel) sel.classList.remove('cmsel'); sel = tr; tr.classList.add('cmsel'); });
    // 2.435 (l'usuari: «la icona d'inserir no funciona; al camp buit, un clic que deixi entrar codis, F2 per cercar, i seguim tot amb Intro
    // fins a Acceptar»): Inserir porta al camp Art. de la primera línia buida (si no n'hi ha, una de nova) per ESCRIURE el codi; F2 = cercar.
    // Intro: Art. → Quantitat → Art. de la línia següent; Intro a un Art. buit → Acceptar (desa).
    var artDe = function (tr) { return tr && tr.querySelector('input[name$="[art]"]'); };
    var buidaO = function () {
      var b = [].filter.call(tb.rows, function (r) { var a = artDe(r); return a && !a.value.trim() && !r.classList.contains('esb'); })[0];
      if (b) return b;
      var n = tb.rows.length, ult = tb.rows[n - 1]; if (!ult) return null; b = ult.cloneNode(true); b.classList.remove('cmsel', 'esb');
      var mx = 0; tb.querySelectorAll('[name]').forEach(function (e) { var m = /^cm\[(\d+)\]/.exec(e.name); if (m) mx = Math.max(mx, +m[1] + 1); });
      b.querySelectorAll('input').forEach(function (i) { i.name = i.name.replace(/^cm\[\d+\]/, 'cm[' + mx + ']'); if (i.type !== 'checkbox') i.value = ''; });
      var x = b.querySelector('label.k'); if (x) x.remove(); var nr = b.querySelector('td.nomref'); if (nr) nr.textContent = '';
      tb.appendChild(b); return b;
    };
    document.getElementById('cmAcc').onclick = function () {   // com la ✓ verda de la fitxa
      var rep = [].map.call(tb.rows, artDe).filter(function (a) { return a && !a.closest('tr').classList.contains('esb') && repetit(a); })[0];
      if (rep) { avisRep(rep, repetit(rep)); return; }   // 2.437: amb un article repetit no desa
      var b = document.querySelector('button[form="fitxa"][name="desar"],button[form="fitxa"][name="alta"]'); if (b) { b.dataset.directe = '1'; b.click(); }   // 2.436: també en un article NOU (botó «alta»; abans s'enviava sense desar i es perdia)
    };
    // 2.437 (l'usuari: «a més ha de controlar que no hi hagi un article repetit»): en escriure'l ja avisa, l'esborra i torna al camp
    // (el servidor també ho para en desar, però llavors es perdia el que s'havia escrit)
    var repetit = function (a) {
      var v = a.value.trim(); if (!v) return 0;
      var n = 0; [].forEach.call(tb.rows, function (r, i) { var b = artDe(r); if (b && b !== a && !r.classList.contains('esb') && b.value.trim() === v && !n) n = i + 1; });
      return n;
    };
    var avisRep = function (a, n) {
      var tx = <?= json_encode(t('Aquest article ja hi és a la línia'), JSON_UNESCAPED_UNICODE) ?> + ' ' + n + ': ' + a.value.trim() + '.';
      a.value = ''; var nr = a.closest('tr').querySelector('td.nomref'); if (nr) nr.textContent = '';
      (window.erpPregunta ? window.erpPregunta(tx, true) : Promise.resolve(alert(tx))).then(function () { a.focus(); });
    };
    tb.addEventListener('change', function (ev) { var a = ev.target; if (!/\[art\]$/.test(a.name || '')) return; var n = repetit(a); if (n) avisRep(a, n); }, true);
    tb.addEventListener('keydown', function (ev) {
      if (ev.key !== 'Enter' || ev.ctrlKey || ev.altKey) return;
      if (/\[art\]$/.test(ev.target.name || '')) { var nr = repetit(ev.target); if (nr) { ev.preventDefault(); ev.stopPropagation(); avisRep(ev.target, nr); return; } }
      var e = ev.target, tr = e.closest && e.closest('tr'); if (!tr || tr.parentNode !== tb || e.tagName !== 'INPUT') return;
      ev.preventDefault(); ev.stopPropagation();
      if (/\[art\]$/.test(e.name)) {
        if (!e.value.trim()) { document.getElementById('cmAcc').focus(); return; }   // codi buit: s'ha acabat → Acceptar
        var q = tr.querySelector('input[name$="[can]"]'); if (q) { q.focus(); q.select(); }
      } else if (/\[can\]$/.test(e.name)) {
        var s = tr.nextElementSibling; while (s && s.classList.contains('esb')) s = s.nextElementSibling;
        var a = artDe(s) || artDe(buidaO()); if (a) { a.focus(); a.select(); a.scrollIntoView({block: 'nearest'}); }
      }
    });
    document.getElementById('cmCer').onclick = function () {   // la lupa: canvia l'article de la línia triada (o en posa un a la primera buida)
      var tr = sel && sel.parentNode === tb && !sel.classList.contains('esb') ? sel : null;
      if (!tr) tr = buidaO();   // 2.435: sense línia triada, la cerca va a la primera línia buida
      var a = tr && tr.querySelector('input[name$="[art]"]'), q = tr && tr.querySelector('input[name$="[can]"]'); if (!a) return;
      var fi = function () { a.removeEventListener('change', fi); if (q) { q.focus(); q.select(); } };
      a.addEventListener('change', fi); a.focus(); if (window.erpCercaCamp) window.erpCercaCamp(a);
    };
    document.getElementById('cmEsb').onclick = function () {
      if (!sel || sel.parentNode !== tb) { alert(<?= json_encode(t('Toca primer la línia que vols esborrar.'), JSON_UNESCAPED_UNICODE) ?>); return; }
      var x = sel.querySelector('input[name$="[x]"]');
      if (x) { x.checked = true; sel.classList.add('esb'); x.dispatchEvent(new Event('change', {bubbles: true})); }   // línia desada: s'esborra en desar
      else { sel.querySelectorAll('input:not([type=hidden])').forEach(function (i) { i.value = ''; }); var nr = sel.querySelector('td.nomref'); if (nr) nr.textContent = ''; }
    };
  })();
  </script>
<?php   // 2.119: marca Compost / Diada / Oferta entre dates, amb la quantitat màxima (vendes + encàrrecs de totes les botigues)
  $ac = null; try { $ac = !$buida && !$altaNova ? actl_llegir($cod) : null; } catch (Throwable $e) {}
  $acT = (string)($ac['tipus'] ?? 'C'); ?>
  <fieldset class="actl"><legend><?= h(t('Control de quantitat')) ?> <button type="button" class="binf" title="<?= h(t('Informació: Compost, Diada i Oferta')) ?>" onclick="var p=document.getElementById('actlInf');p.hidden=!p.hidden;this.classList.toggle('on',!p.hidden)">INF</button></legend><input type="hidden" name="actl_form" value="1">
   <label class="c"><span><?= h(t('Marca')) ?></span><select name="actl_tip" id="actl_tip"><?php foreach (ACTL_TIPUS as $k => $v) echo '<option value="' . $k . '"' . ($k === $acT ? ' selected' : '') . '>' . h(t($v)) . '</option>'; ?></select></label>
   <label class="c"><span><?= h(t('Encàrrecs del dia')) ?></span><input type="date" name="actl_f1" value="<?= h((string)($ac['fec1'] ?? '')) ?>"></label>
   <label class="c"><span><?= h(t('Encàrrecs al dia')) ?></span><input type="date" name="actl_f2" value="<?= h((string)($ac['fec2'] ?? '')) ?>" title="<?= h(t('Buit = sense final: dura fins que s\'arriba a la quantitat màxima o es treu la marca')) ?>"></label>
   <label class="c"><span><?= h(t('Quantitat màxima')) ?></span><input name="actl_max" value="<?= h($ac && $ac['maxim'] !== null ? rtrim(rtrim(number_format((float)$ac['maxim'], 3, '.', ''), '0'), '.') : '') ?>" inputmode="decimal" class="n" style="width:9ch"></label>
   <label class="c"><span><?= h(t('Recollida del dia')) ?></span><input type="date" name="actl_r1" value="<?= h((string)($ac['rec1'] ?? '')) ?>" title="<?= h(t('Els únics dies que es recull (pot ser després dels dies d\'encàrrecs). Buit = els dies d\'encàrrecs.')) ?>"></label>
   <label class="c"><span><?= h(t('Recollida al dia')) ?></span><input type="date" name="actl_r2" value="<?= h((string)($ac['rec2'] ?? '')) ?>"></label>
   <label class="c actlweb"><span><?= h(t('Botiga web activa')) ?></span><span><?php $wAl = !$buida ? actl_altra_web((int)$cod) : null; ?><input type="checkbox" name="actl_web" value="1"<?= !empty($ac['web']) ? ' checked' : '' ?><?= $wAl ? ' data-altra="1"' : '' ?>> <?= h(t('es pot encarregar per internet (/encarrecs)')) ?></span></label>
   <?php if ($wAl): ?><p id="wbav" hidden style="background:#ffe0e0;border:2px solid #c00;border-radius:6px;padding:6px 10px;color:#000;font-weight:700">⛔ <?= h(actl_altra_txt($wAl)) ?></p><?php endif; ?>
   <?php // 2.782 (l'usuari): «un botón que saliesen las tiendas y activamos una o las activamos todas»
   $wTot = $buida ? [] : actl_botigues(); if ($wTot): $wSi = $err && isset($_POST['actl_botf']) ? array_map('intval', (array)($_POST['actl_bot'] ?? [])) : actl_bot_fitxa((int)$cod); ?>
   <div class="wbot" data-diada hidden><input type="hidden" name="actl_botf" value="1">
    <button type="button" id="wbbt" data-totes="<?= h(t('Totes')) ?>" data-cap="<?= h(t('Cap')) ?>">🏪 <?= h(t('Botigues a la web')) ?>: <b></b> ▾</button>
    <div id="wbpan" hidden><div class="wbx"><button type="button" data-tot="1">✔ <?= h(t('Totes')) ?></button> <button type="button" data-tot="0">✖ <?= h(t('Cap')) ?></button></div>
     <?php foreach ($wTot as $k => $n) echo '<label><input type="checkbox" name="actl_bot[]" value="' . $k . '" data-n="' . h($n) . '"' . (in_array($k, $wSi, true) ? ' checked' : '') . '> ' . h($k . ' · ' . $n) . '</label>'; ?></div></div>
   <script>
   (function () { var b = document.getElementById('wbbt'), p = document.getElementById('wbpan'), w = document.querySelector('[name=actl_web]'), tip = document.getElementById('actl_tip'), av = document.getElementById('wbav'); if (!b || !p) return;
     var cs = function () { return Array.prototype.slice.call(p.querySelectorAll('[name="actl_bot[]"]')); };
     function diu() { var l = cs().filter(function (c) { return c.checked; }), n = cs().length; b.querySelector('b').textContent = l.length === n ? b.dataset.totes : (l.length === 0 ? b.dataset.cap : (l.length <= 2 ? l.map(function (c) { return c.dataset.n; }).join(', ') : l.length + ' / ' + n)); b.classList.toggle('cap', !l.length); }
     b.addEventListener('click', function () { p.hidden = !p.hidden; });
     p.addEventListener('click', function (e) { var t = e.target.closest('[data-tot]'); if (!t) return; cs().forEach(function (c) { c.checked = t.dataset.tot === '1'; }); var f = cs()[0]; if (f) f.dispatchEvent(new Event('change', {bubbles: true})); });
     p.addEventListener('change', diu); diu();
     var mira = function (e) { if (!w || !w.dataset.altra) return; var no = w.checked && tip.value === 'D'; if (no) { w.checked = false; } if (e) av.hidden = !no; };
     if (w) w.addEventListener('change', mira); tip.addEventListener('change', mira); })();
   </script>
   <style>.wbot button{color:#000;background:#fff1e2;border:2px solid #f39a4b;border-radius:8px;padding:7px 14px;font-weight:600;cursor:pointer}.wbot button.cap{background:#ffd0ca;border-color:#c00}#wbpan{margin-top:6px;border:1px solid #9fb3d6;border-radius:8px;background:#fff;padding:8px 10px}#wbpan[hidden],.wbot[hidden]{display:none}#wbpan label{display:flex;gap:8px;align-items:center;padding:5px 2px;font-size:15px;cursor:pointer}#wbpan input{width:20px;height:20px}.wbx{display:flex;gap:8px;margin-bottom:4px}</style>
   <?php endif; ?>
   <label class="c"><span><?= h(t('Antelació web (hores)')) ?></span><input name="actl_hores" value="<?= h($ac && ($ac['hores'] ?? null) !== null ? (string)(int)$ac['hores'] : '') ?>" inputmode="numeric" class="n" style="width:6ch" title="<?= h(t('Botiga web d\'encàrrecs: quantes hores abans s\'ha d\'encarregar. Buit = la de Botiga web.')) ?>"></label>
<?php if ($ac && $acT !== 'C' && $ac['fec1']):   // 2.121: sense «Al dia» = sense final
    // 2.426: el màxim compta de la primera a la darrera data (encàrrecs o recollida)
    $po = actl_portat($cod, min((string)$ac['fec1'], (string)($ac['rec1'] ?: $ac['fec1'])), $ac['fec2'] ? max((string)$ac['fec2'], (string)($ac['rec2'] ?: $ac['fec2'])) : '9999-12-31'); $fn = fn($x) => rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ','); ?>
   <p class="actlp"><b><?= h(t('Portats')) ?>: <?= $fn($po['tot']) ?><?= $ac['maxim'] !== null ? ' ' . h(t('de')) . ' ' . $fn($ac['maxim']) . ' · ' . h(t('queden')) . ' ' . $fn(max(0, (float)$ac['maxim'] - $po['tot'])) : '' ?></b>
    <span class="mut">(<?= h(t('encàrrecs')) ?> <?= $fn($po['enc']) ?> · <?= h(t('vendes')) ?> <?= $fn($po['ven']) ?><?= $po['alb'] > 0 ? ' · ' . h(t('albarans')) . ' ' . $fn($po['alb']) : '' ?> ·<?= h(t('totes les botigues')) ?>)</span></p>
<?php endif; ?>
   <?php if ($ac && $acT !== 'C'):   // 2.399 (l'usuari: «el QR lo podrías hacer en la ficha de la diada, para imprimir por pantalla o descargar en el PC») ?>
   <p class="actlqr"><a href="qr_cartell.php?art=<?= (int)$cod ?>" target="_blank" rel="noopener">📱 <?= h(t('QR de la botiga web (imprimir o descarregar)')) ?></a>
    <a href="encarrec_web.php?prova=1" target="_blank" rel="noopener">🧪 <?= h(t('Provar com el client (DEMO)')) ?></a></p>
   <?php endif; ?>
   <?php // 2.559 (l'usuari): «títol oferta, amb deu espais més que el nom de l'article, per la web» = MISSATGE A LA WEB ?>
   <label class="c wmis" data-diada hidden><span><?= h(t('Missatge a la web')) ?></span><input name="actl_wtit" maxlength="<?= ACTL_WTIT ?>" value="<?= h($err && isset($_POST['actl_wtit']) ? (string)$_POST['actl_wtit'] : (string)($aw['tit'] ?? '')) ?>" placeholder="<?= h(trim((string)($f['art_des'] ?? ''))) ?>" title="<?= h(t('El que surt a dalt de la botiga web. Buit = el nom de l\'article.')) ?>" style="width:40ch;max-width:100%"></label>
   <?php // 2.131 (l'usuari): «l'explicació de l'oferta, compost i diada hauria de tenir una icona amb INF (informació)» ?>
   <p class="mut actlinf" id="actlInf" hidden><?= h(t('Diada / Oferta: entre les dates, les vendes i els encàrrecs (per la data d\'entrega) dels articles de la llista no poden passar de la quantitat màxima; la caixa demana el codi d\'un administrador per passar-se\'n. Quantitat de cada línia = quant compta cada unitat (buit = 1).')) ?> <?= h(t('Oferta: durant les dates, els articles de la llista es cobren al preu d\'aquest article (el mare); Diada: al seu preu.')) ?> <?= h(t('«Al dia» buit = sense final: dura fins que s\'arriba a la quantitat màxima. Per treure l\'oferta, posa la marca Compost.')) ?>
    <?= h(t('Compost (com el tpvwin): a la caixa l\'article surt al seu preu; els de la llista amb Quantitat entren sols a 0 €, i dels de Quantitat 0 se n\'escullen tants com «Compost Nº Articles lliures». L\'estoc es descompta dels de la llista i el seu cost passa a l\'article compost.')) ?></p>
  </fieldset></div>
  <script>
  (function () {   // 2.559: logo i missatge només amb la marca Diada / Oferta; el logo es redueix aquí (màx. 640 × 240, PNG)
    var $ = function (i) { return document.getElementById(i); }, tip = $('actl_tip'), v = $('wlv'), SENSE = <?= json_encode(t('Sense logo: surt el general'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    var veu = function () { document.querySelectorAll('#cm [data-diada]').forEach(function (e) { e.hidden = tip.value === 'C'; }); };
    tip.addEventListener('change', veu); veu();
    var posa = function (d, tr) { $('wldada').value = d; $('wltr').value = tr; $('wldada').dispatchEvent(new Event('change', {bubbles: true})); };
    $('wlfit').addEventListener('change', function () {
      var fi = this.files[0]; this.value = ''; if (!fi) return;
      var u = URL.createObjectURL(fi), im = new Image();
      im.onerror = function () { URL.revokeObjectURL(u); alert(<?= json_encode(t('No és una imatge.'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>); };
      im.onload = function () {
        var k = Math.min(1, 640 / im.naturalWidth, 240 / im.naturalHeight), c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(im.naturalWidth * k)); c.height = Math.max(1, Math.round(im.naturalHeight * k)); c.getContext('2d').drawImage(im, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
        var d = c.toDataURL('image/png'), n = new Image(); n.alt = 'Logo'; n.src = d; v.textContent = ''; v.appendChild(n); posa(d, '');
      };
      im.src = u;
    });
    $('wltreu').addEventListener('click', function (e) { e.preventDefault(); v.textContent = SENSE; posa('', '1'); });
  })();
  </script>
  <style>.wlogo{width:220px;margin-top:8px;color:#000}.wlogo[hidden],.wmis[hidden]{display:none!important}.wlv{height:110px;margin:4px 0;border:1px solid #9fb3d6;border-radius:6px;background:#fff;display:flex;align-items:center;justify-content:center;text-align:center;font-size:12px;color:#555;overflow:hidden}.wlv img{max-width:208px;max-height:100px;object-fit:contain}
   .wlb{display:flex;gap:6px}.aibt2{position:relative;padding:4px 10px;border:1px solid #9fb3d6;border-radius:5px;background:#fff;color:#000;font-size:13px;text-decoration:none;cursor:pointer}.aibt2:hover,.aibt2:focus-within{background:#e6effb}.aibt2 input{position:absolute;width:1px;height:1px;opacity:0;padding:0}</style>
  <style>.actl{flex:1 1 360px;max-width:560px;margin:0;display:flex;flex-direction:column;gap:4px;border:1px solid #9fb3d6;border-radius:4px;padding:6px 10px}.actl legend{font-weight:700;color:#1d3f73}
   .actl label.c{grid-template-columns:9em auto}.actl p{margin:4px 0 0}.actl p.mut{font-size:12px}
   .binf{margin-left:8px;font:700 11px/1 system-ui,sans-serif;padding:3px 6px;border:1px solid #1d56a5;border-radius:3px;background:#fff;color:#1d56a5;cursor:pointer;vertical-align:middle}.binf.on,.binf:hover{background:#1d56a5;color:#fff}
   .actl p.actlinf{background:#fffbe6;border:1px solid #e6d58a;border-radius:4px;padding:6px 8px;color:#333;line-height:1.4}.actl .actlp b{color:#1d56a5}
   .actl p.actlqr{display:flex;flex-wrap:wrap;gap:8px}.actl p.actlqr a{color:#000;text-decoration:none;border:1px solid #9fb3d6;border-radius:6px;padding:4px 10px;background:#fff;font-weight:600}.actl p.actlqr a:hover{background:#e6effb}</style>
</section>

<section id="tr" class="pest" role="tabpanel" hidden><div class="dues"><div>
  <?= f_txt('art_reg', 'Registre Sanitari', $f, 50) ?>
  <?php foreach (['art_des1', 'art_des2', 'art_des3', 'art_des4'] as $i => $c) echo f_txt($c, $i ? '' : 'Ingredients Tipus env.', $f, 50); ?>
  <?= f_num('art_cad', 'Consumir preferentment abans de (dies)', $f) ?>
  <div class="fila"><?= f_num('art_uc', 'Uni.Caixa', $f) ?><?= f_num('art_pc', 'Pes Caixa', $f) ?></div>
  <div class="fila"><?= f_num('art_up', 'Uni./Palet', $f) ?><?= f_txt('art_tp', 'T.Art', $f, 60) ?></div>
  <?= f_sel('art_eti1', 'Etiqueta', $f, $impresos) ?>
</div><div>
  <label class="c" style="grid-template-columns:1fr"><span><?= h(t('+ Ingredients')) ?></span><textarea name="art_ing" rows="12"><?= h($f['art_ing'] ?? '') ?></textarea></label>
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
  <h3><?= h(t('INF. NUTRICIONAL')) ?></h3>
  <?php foreach (['art_n1' => 'Valor energètic kJ/kcal', 'art_n2' => 'Greixos (g)', 'art_n3' => 'dels quals saturats (g)', 'art_n4' => 'Hidrats de carboni (g)',
                  'art_n5' => 'dels quals sucres (g)', 'art_n6' => 'Proteïnes (g)', 'art_n7' => 'Sal (g)'] as $c => $t) echo f_txt($c, $t, $f, 40, 20); ?>
</section>

<section id="en" class="pest" role="tabpanel" hidden>
  <?php // 1.97 (l'usuari): envasos de l'article (safates, caixes, sacs...) i el PER DEFECTE (és el que posa l'«Envàs General» i el que surt primer en ACABAR)
  $totsEnv = []; $meus = [];
  try { $totsEnv = q('SELECT codi, nom, quantitat, unitat, compra, us FROM envas WHERE baixa IS NULL OR baixa > CURDATE() ORDER BY us, tipus, nom'); foreach (q('SELECT envas, defecte FROM art_envas WHERE art = ?', [$cod]) as $r) $meus[(int)$r['envas']] = (int)$r['defecte']; } catch (Throwable $e) {}
  $qq = fn($v) => rtrim(rtrim(number_format((float)$v, 3, ',', ''), '0'), ','); ?>
  <input type="hidden" name="aenv_form" value="1">
  <?php if (!$totsEnv): ?><p class="mut"><?= h(t('Encara no hi ha cap envàs.')) ?> <a href="envasos.php"><?= h(t('Crea\'n a la fitxa d\'Envasos')) ?></a>.</p>
  <?php else: ?>
  <p class="mut"><?= h(t("Marca amb quins envasos es prepara aquest article i quin és el per defecte (posa l'«Envàs General»: Caixa × Env. als albarans).")) ?> <a href="envasos.php"><?= h(t('Fitxa d\'Envasos')) ?></a></p>
  <table class="rejilla"><thead><tr><th><?= h(t('Fa servir')) ?></th><th><?= h(t('Per defecte')) ?></th><th><?= h(t('Envàs')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><th><?= h(t('Classificació')) ?></th></tr></thead><tbody>
  <?php foreach ($totsEnv as $e) { $c = (int)$e['codi']; echo '<tr><td><input type="checkbox" name="aenv[]" value="' . $c . '"' . (isset($meus[$c]) ? ' checked' : '') . '></td>'
      . '<td><input type="radio" name="aenv_def" value="' . $c . '"' . (!empty($meus[$c]) ? ' checked' : '') . '></td><td>' . h((string)$e['nom']) . '</td>'
      . '<td class="n">' . h($qq($e['quantitat'])) . ' ' . h($e['unitat'] === 'K' ? 'kg' : t('peces')) . '</td><td>' . h(t(ENV_US[$e['us'] ?? 'A'] ?? '')) . ((int)$e['compra'] ? ' · ' . h(t('De compra')) : '') . '</td></tr>'; } ?>
  </tbody></table>
  <?php endif; ?>
</section>
<?php endif; ?>
</form>
<script>
document.addEventListener('DOMContentLoaded', function () {
  // Tarifa Venda: P.V.P ↔ Sense IVA amb l'IVA de l'article (com ARTPREUBeforePost de FACWIN)
  var t = document.getElementById('rejtar'); if (!t) return;
  var ivas = JSON.parse(t.dataset.ivas || '{}'), dec = parseInt(t.dataset.pvd || '2', 10);
  var num = function (v) { v = String(v || '').replace(',', '.').trim(); return v === '' || isNaN(v) ? null : parseFloat(v); };
  t.addEventListener('change', function (ev) {
    var e = ev.target, m = /\[(pv|pvs)\]$/.exec(e.name || ''); if (!m) return;
    var sel = document.getElementById('art_iva'), iva = sel && ivas[sel.value] !== undefined ? ivas[sel.value] : null; if (iva === null) return;
    var tr = e.closest('tr'), v = num(e.value), altre = tr.querySelector('[name$="[' + (m[1] === 'pv' ? 'pvs' : 'pv') + ']"]'); if (!altre) return;
    if (v === null) return;
    altre.value = (m[1] === 'pv' ? v / (100 + iva) * 100 : v + v * iva / 100).toFixed(dec);
  });
});
</script>
<?php endif; ?>
<?php if (!$nou && !$buida && !$altaNova && $cod > 0):   // 2.158: paperera (Esborrar): pregunta i, si l'article està actiu, contrasenya d'administrador
    $actiuE = empty($f['art_baj']) || (string)$f['art_baj'] > date('Y-m-d'); ?>
<form method="post" id="fesb" action="articles.php?c=<?= $cod ?>" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" value="esborrar"><input type="hidden" name="clau_adm" id="fesbc"></form>
<script>
(function () {
  var b = document.getElementById('besb'); if (!b) return;
  var es = document.documentElement.lang === 'es', ACTIU = <?= $actiuE ? 'true' : 'false' ?>;
  var nom = <?= json_encode($cod . ' - ' . trim((string)($f['art_des'] ?? '')), JSON_UNESCAPED_UNICODE) ?>;
  function clau(fet) {
    var d = document.createElement('dialog'); d.className = 'dclau';
    d.innerHTML = '<form method="dialog"><p><b>' + (es ? 'Contraseña del administrador' : 'Contrasenya de l\'administrador') + '</b></p><p>'
      + (es ? 'El artículo está activo (sin fecha de baja). Para borrarlo, contraseña de un administrador o la llave maestra.' : 'L\'article està actiu (sense data de baixa). Per esborrar-lo, contrasenya d\'un administrador o la llau mestra.')
      + '</p><input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="font-size:16px;width:100%"><p style="text-align:right;margin:10px 0 0"><button value="no">' + (es ? 'Cancelar' : 'Cancel·lar') + '</button> <button value="si">' + (es ? 'Borrar' : 'Esborrar') + '</button></p></form>';
    document.body.appendChild(d); var inp = d.querySelector('input');
    d.addEventListener('close', function () { var v = d.returnValue === 'si' ? inp.value : ''; d.remove(); fet(v); });
    d.showModal(); inp.focus();
  }
  b.addEventListener('click', function () {
    var preg = (es ? '¿Borrar el artículo ' : 'Esborrar l\'article ') + nom + '?\n' + (es ? 'Se borran también sus tarifas, proveedores, códigos de barras y compuesto. Los albaranes, facturas y tiquets no se tocan.' : 'També s\'esborren les seves tarifes, proveïdors, codis de barres i compost. Els albarans, factures i tiquets no es toquen.');
    (window.erpPregunta ? window.erpPregunta(preg) : Promise.resolve(confirm(preg))).then(function (si) {
      if (!si) return;
      var envia = function (c) { document.getElementById('fesbc').value = c || ''; document.getElementById('fesb').submit(); };
      if (!ACTIU) { envia(''); return; }
      clau(function (c) { if (c) envia(c); });
    });
  });
})();
</script>
<?php endif; ?>
<?php if ($f): ?>
<style>
.artimg{display:flex;align-items:flex-start;gap:6px}
.artimg .aiv{width:84px;height:64px;border:1px solid #aaa;border-radius:6px;background:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#888;font-size:11px;text-align:center;overflow:hidden}
.artimg .aiv img{max-width:80px;max-height:60px;object-fit:contain}
.artimg .aib{display:flex;flex-direction:column;gap:3px}.artimg .aib button,.artimg .aibt{padding:2px 7px;border:1px solid #9fb3d6;border-radius:5px;background:#fff!important;cursor:pointer;font-size:12px;color:#000!important;white-space:nowrap;text-align:left}
.acap .col .navega{padding-top:4px;gap:8px}
/* 2.443: l'apartat General no ha de fer barra de costat: els rètols de Fórmula, amples com cal (no 13em) */
.gen fieldset.formula label.c{grid-template-columns:auto auto}
#aiPop{position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:60;display:flex;align-items:center;justify-content:center}#aiPop[hidden]{display:none}
#aiPop .caixa{background:#fff;border-radius:8px;width:calc(100% - 40px);max-width:1000px;height:80vh;display:flex;flex-direction:column}
#aiPop .cap{display:flex;justify-content:space-between;align-items:center;padding:8px 12px;border-bottom:1px solid #ddd}#aiPop iframe{flex:1;border:0}
</style>
<div id="aiPop" hidden><div class="caixa"><div class="cap"><b><?= h(t('Imatges dels botons')) ?></b><button type="button" id="aiTanca">✕</button></div><iframe id="aiFr" title=""></iframe></div></div>
<script>
(function () {
  var I = document.querySelector('[name="art_bmp"]'), V = document.getElementById('aiV'); if (!I || !V) return;
  var CSRF = <?= json_encode(csrf()) ?>, P = document.getElementById('aiPop'), SENSE = <?= json_encode(t('Sense imatge'), JSON_UNESCAPED_UNICODE) ?>;
  var nomDe = function (s) { return String(s || '').trim().split(/[\\/]/).pop().replace(/\.(bmp|png|jpe?g|gif|webp|ico)$/i, '').normalize('NFC').toLowerCase(); };
  function mostra(t) {
    var n = nomDe(I.value); V.textContent = SENSE; if (!n) return;
    var im = new Image(); im.alt = ''; im.onload = function () { V.innerHTML = ''; V.appendChild(im); };
    im.src = '../tpvweb/assets/bmp/' + encodeURIComponent(n) + '.png' + (t ? '?t=' + Date.now() : '');
  }
  function posa(n) { I.value = n; I.dispatchEvent(new Event('input', {bubbles: true})); I.dispatchEvent(new Event('change', {bubbles: true})); mostra(true); }
  I.addEventListener('input', function () { mostra(); });
  var obre = function () { var f = document.getElementById('aiFr'); if (!f.src) f.src = 'imatges.php?triar=1'; P.hidden = false; };
  V.onclick = obre; document.getElementById('aiTria').onclick = obre;
  document.getElementById('aiTanca').onclick = function () { P.hidden = true; };
  P.addEventListener('click', function (e) { if (e.target === P) P.hidden = true; });
  window.f360TriaImatge = function (n) { posa(n); P.hidden = true; };
  document.getElementById('aiTreu').onclick = function () { posa(''); };
  // del PC: el navegador la redueix (màx. 600 px) i la passa a PNG; es desa a la galeria amb el nom «art <codi>»
  document.getElementById('aiPc').addEventListener('change', function () {
    var fl = this.files[0]; this.value = ''; if (!fl) return;
    var cod = (document.getElementById('codi') || {}).value || '', nom = cod.trim() ? 'art ' + cod.trim() : nomDe(fl.name).replace(/[^\p{L}\p{N} _.\-]+/gu, '').slice(0, 46);
    var u = URL.createObjectURL(fl), im = new Image(); V.textContent = '…';
    im.onerror = function () { URL.revokeObjectURL(u); mostra(); alert(<?= json_encode(t('No és una imatge.'), JSON_UNESCAPED_UNICODE) ?>); };
    im.onload = function () {
      var k = Math.min(1, 600 / Math.max(im.naturalWidth, im.naturalHeight)), c = document.createElement('canvas');
      c.width = Math.round(im.naturalWidth * k); c.height = Math.round(im.naturalHeight * k); c.getContext('2d').drawImage(im, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
      c.toBlob(function (b) {
        var fd = new FormData(); fd.append('csrf', CSRF); fd.append('a', 'pujar'); fd.append('nom', nom); fd.append('sobre', '1'); fd.append('img', b, nom + '.png');
        fetch('imatges.php', {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); })
          .then(function (j) { if (j.error) { mostra(); alert(j.error); } else posa(j.nom); })["catch"](function () { mostra(); alert(<?= json_encode(t('No s\'ha pogut desar la imatge.'), JSON_UNESCAPED_UNICODE) ?>); });
      }, 'image/png');
    };
    im.src = u;
  });
  mostra();
})();
</script>
<?php endif; ?>
<?php if ($f && !$nou && !$buida && !$altaNova): // 2.551 (l'usuari: «en el artículo crear QR con código del artículo, la fecha de hoy y un número seguido, los precios»): inc/etiq_pes.php ?>
<dialog id="dqr" style="border:2px solid #555;border-radius:10px;padding:16px;color:#000;text-align:center;max-width:420px"><div style="margin-bottom:10px"><button type="button" data-qt="qr" style="color:#000;border:1px solid #888;padding:8px 18px">QR</button> <button type="button" data-qt="128" style="color:#000;border:1px solid #888;padding:8px 18px"><?= h(t('Codi 128')) ?></button></div><div id="dqrS"></div><pre id="dqrT" style="text-align:left;font:14px ui-monospace,monospace;white-space:pre-wrap;margin:8px 0"></pre>
<button type="button" id="dqrI" style="color:#000;background:#f3f0e6;border:1px solid #888;padding:8px 18px">🖨️ <?= h(t('Imprimir')) ?></button> <button type="button" id="dqrX" style="color:#000;background:#f3f0e6;border:1px solid #888;padding:8px 18px"><?= h(t('Tancar')) ?></button></dialog>
<script>(function () { var b = document.getElementById('bqr'), d = document.getElementById('dqr'), k = '', J = null, tip = 'qr'; if (!b) return;
  function mostra(x) { tip = x; document.getElementById('dqrS').innerHTML = x === '128' ? J.bar : J.svg; document.getElementById('dqrT').textContent = x === '128' ? J.txt.slice(0, 18) : J.txt;
    d.querySelectorAll('[data-qt]').forEach(function (q) { q.style.background = q.dataset.qt === x ? '#c8e9cb' : '#fff'; q.style.fontWeight = q.dataset.qt === x ? '700' : '400'; }); }
  d.querySelectorAll('[data-qt]').forEach(function (q) { q.addEventListener('click', function () { mostra(q.dataset.qt); }); });
  b.addEventListener('click', function () { var fd = new FormData(); fd.append('csrf', <?= json_encode(csrf()) ?>); fd.append('art', <?= (int)$cod ?>); b.disabled = true;
    fetch('obetiq.php?f=prova', {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); }).catch(function () { return {error: <?= json_encode(t('Sense connexió amb el servidor.'), JSON_UNESCAPED_UNICODE) ?>}; }).then(function (j) { b.disabled = false;
      if (j.error) { window.erpPregunta ? window.erpPregunta(j.error, true) : alert(j.error); return; }
      k = j.k; J = j; mostra(tip); d.showModal(); }); });
  document.getElementById('dqrX').addEventListener('click', function () { d.close(); });
  document.getElementById('dqrI').addEventListener('click', function () { window.open('obetiq.php?imp=' + encodeURIComponent(k) + (tip === '128' ? '&t=128' : '') + '&imprimir=1', '_blank'); });
})();</script>
<?php endif; ?>
<?php finestra_fi(); foot();
