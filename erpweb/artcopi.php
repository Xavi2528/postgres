<?php
// COPIAR ARTICLE (2.126, l'usuari: «falta l'opció de copiar articles, mira com ho fa el FACWIN»). Com ArtCopi.pas de FACWIN:
//   «Copiar de» (article que ja existeix) → «Codi» (nou = ALTA; si ja existeix = MODIFICAR, demana confirmació) + «Descripció».
//   - ARTICLES: tots els camps menys el cost i la compra (art_pcom, art_cos, art_pcom1, art_cos1, art_req), el codi de barres
//     (art_bar) i l'envàs (art_enva); art_codp i art_enva = el codi nou, art_des = la descripció nova.
//   - ARTPREU (tarifes): totes les de l'origen (si es modifica, abans s'esborren les seves). Si l'article de destí té cost i la tarifa
//     té % de benefici, es recalcula el preu ideal del període de tarifa d'avui (com FACWIN).
//   - ARTPROV: el PRIMER proveïdor (sense preu, data, quantitat, cost, dte ni punt verd; alta = avui). Si el destí ja en té, només
//     s'hi copien subcompta, devolució, uni. compra / venda i «MU» del mateix proveïdor.
//   - ARTCLI (CC botiga): totes les files.
// FACWIN no copia codis de barres, compost, alergènics ni envasos: aquí tampoc.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/rejilles.php';   // art_periode()
require_login();

$err = ''; $de = (int)($_GET['de'] ?? $_POST['de'] ?? 0); $nou = trim((string)($_POST['nou'] ?? '')); $des = trim((string)($_POST['des'] ?? ''));
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $src = q1('SELECT * FROM articles WHERE art_cod = ?', [$de]);
        if (!$src) throw new RuntimeException(t('«Copiar de»: aquest article no existeix.'));
        if (!ctype_digit($nou) || (int)$nou < 1) throw new RuntimeException(t('Posa el codi de l\'article nou.'));
        $nc = (int)$nou;
        if ($nc === $de) throw new RuntimeException(t('El codi nou és el mateix que el de l\'article que es copia.'));
        if ($des === '') throw new RuntimeException(t('Posa la descripció.'));
        $dst = q1('SELECT * FROM articles WHERE art_cod = ?', [$nc]);
        if ($dst && empty($_POST['modi'])) throw new RuntimeException(t('L\'article') . " $nc " . t('ja existeix: confirma que el vols modificar.'));
        $pdo = db(); $pdo->beginTransaction();
        try {
            // ARTICLES
            $no = ['art_cod', 'art_pcom', 'art_cos', 'art_bar', 'art_enva', 'art_pcom1', 'art_cos1', 'art_req'];
            $vals = [];
            foreach ($src as $c => $v) if (!in_array(strtolower($c), $no, true) && preg_match('/^\w+$/', $c)) $vals[$c] = $v;
            $vals['art_enva'] = $nc; $vals['art_codp'] = $nc; $vals['art_des'] = mb_substr($des, 0, 27);
            if ($dst) ex('UPDATE articles SET ' . implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($vals))) . ' WHERE art_cod = ?', array_merge(array_values($vals), [$nc]));
            else { $vals = ['art_cod' => $nc] + $vals; ex('INSERT INTO articles (`' . implode('`, `', array_keys($vals)) . '`) VALUES (' . implode(',', array_fill(0, count($vals), '?')) . ')', array_values($vals)); }
            // ARTPREU (tarifes) + preu ideal
            if ($dst) ex('DELETE FROM artpreu WHERE art_cod = ?', [$nc]);
            $art = q1('SELECT art_cos, art_iva, art_req FROM articles WHERE art_cod = ?', [$nc]) ?? [];
            $cos = (float)($art['art_cos'] ?? 0); $req = !empty($art['art_req']);
            $iva = null; if (trim((string)($art['art_iva'] ?? '')) !== '') { $x = q1('SELECT tpci FROM tiva WHERE g_cod = ?', [$art['art_iva']]); if ($x) $iva = (float)$x['tpci']; }
            $per = art_periode();
            foreach (q('SELECT * FROM artpreu WHERE art_cod = ?', [$de]) as $p) {
                $p['art_cod'] = $nc;
                $ben = (float)($p['ben'] ?? 0);
                if ($ben != 0 && $ben < 100 && $cos != 0) {            // preu ideal, com FACWIN
                    $ideal = round($cos / (100 - $ben) * 100, 5);
                    $p["pv{$per}s"] = $ideal;
                    if ($req || $iva !== null) { $pvi = round($req ? $ideal : $ideal * (1 + $iva / 100), 2); $p['pvi'] = $pvi; $p["pv$per"] = $pvi; }
                }
                $p = array_filter($p, fn($c) => preg_match('/^\w+$/', (string)$c), ARRAY_FILTER_USE_KEY);
                ex('INSERT INTO artpreu (`' . implode('`, `', array_keys($p)) . '`) VALUES (' . implode(',', array_fill(0, count($p), '?')) . ')', array_values($p));
            }
            // ARTPROV: el primer proveïdor
            $pv = q1('SELECT * FROM artprov WHERE art_cod = ? ORDER BY art_num LIMIT 1', [$de]);
            if ($pv) {
                $ja = q1('SELECT art_num, art_prov FROM artprov WHERE art_cod = ? ORDER BY art_num LIMIT 1', [$nc]);
                if (!$ja) {
                    foreach (['art_fec', 'art_can', 'art_cos', 'art_dto', 'art_pp', 'art_en'] as $c) if (array_key_exists($c, $pv)) $pv[$c] = null;
                    $pv['art_cod'] = $nc; $pv['art_al'] = date('Y-m-d'); $pv['art_cfab'] = ''; $pv['art_des'] = mb_substr($des, 0, 40);
                    $pv = array_filter($pv, fn($c) => preg_match('/^\w+$/', (string)$c), ARRAY_FILTER_USE_KEY);
                    ex('INSERT INTO artprov (`' . implode('`, `', array_keys($pv)) . '`) VALUES (' . implode(',', array_fill(0, count($pv), '?')) . ')', array_values($pv));
                } elseif ((string)$ja['art_prov'] !== '' && ($o = q1('SELECT art_cta, art_va, art_uc, art_uv, art_mu FROM artprov WHERE art_cod = ? AND art_prov = ? ORDER BY art_num LIMIT 1', [$de, $ja['art_prov']]))) {
                    ex('UPDATE artprov SET art_cta = ?, art_va = ?, art_uc = ?, art_uv = ?, art_mu = ? WHERE art_cod = ? AND art_num = ?', [$o['art_cta'], $o['art_va'], $o['art_uc'], $o['art_uv'], $o['art_mu'], $nc, $ja['art_num']]);
                }
            }
            // ARTCLI (CC botiga)
            ex('INSERT IGNORE INTO artcli (art_cod, art_cli, art_cen, art_cta, art_va, art_c) SELECT ?, art_cli, art_cen, art_cta, art_va, art_c FROM artcli WHERE art_cod = ?', [$nc, $de]);
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
        registre('copiar_article', "$de → $nc" . ($dst ? ' (modificat)' : ''));
        header('Location: articles.php?c=' . $nc . '&copiat=' . $de); exit;
    } catch (Throwable $e) { error_log('erpweb artcopi: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$deDes = $de ? (string)(q1('SELECT art_des FROM articles WHERE art_cod = ?', [$de])['art_des'] ?? '') : '';

head('Copiar Article');
finestra('Copiar Article', 'copiar', [['desar', 'Copiar', 'submit:copiar'], ['sortir', 'Sortir', 'href:' . ($de ? 'articles.php?c=' . $de : 'articles.php')]], $err ? '<span class="err" role="alert">' . h($err) . '</span>' : '');
?>
<form method="post" id="fitxa" class="fitxa" action="artcopi.php" autocomplete="off" data-msg-modi="<?= h(t('ja existeix. Modificar?')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="modi" id="modi" value="">
<fieldset class="caixeta" style="max-width:640px"><legend><?= h(t('Copiar de')) ?></legend>
 <div class="fila"><label class="c"><span><?= h(t('Article')) ?></span><input name="de" id="de" value="<?= $de ?: '' ?>" class="n" inputmode="numeric" style="width:9ch" data-cerca="articles" title="F2: <?= h(t('Cercar article')) ?>"<?= $de ? '' : ' autofocus' ?>></label>
  <span class="nomref" id="dedes"><?= h($deDes) ?></span></div>
</fieldset>
<fieldset class="caixeta" style="max-width:640px"><legend><?= h(t('Article nou')) ?> <b id="estat" style="color:#1d56a5"></b></legend>
 <div class="fila"><label class="c"><span><?= h(t('Codi')) ?></span><input name="nou" id="nou" value="<?= h($nou) ?>" class="n" inputmode="numeric" style="width:9ch"<?= $de ? ' autofocus' : '' ?>></label>
  <label class="c"><span><?= h(t('Descripció')) ?></span><input name="des" id="des" value="<?= h($des) ?>" maxlength="27" style="width:30ch"></label></div>
</fieldset>
<p class="mut" style="max-width:640px"><?= h(t('Com FACWIN: es copien la fitxa (sense cost, codi de barres ni envàs), les tarifes, el primer proveïdor i el CC botiga. Si el codi ja existeix, es modifica aquell article.')) ?></p>
</form>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, F = $('fitxa'), nouEx = false;
  var TX = {alta: <?= json_encode(t('ALTA'), JSON_UNESCAPED_UNICODE) ?>, modi: <?= json_encode(t('MODIFICAR'), JSON_UNESCAPED_UNICODE) ?>, no: <?= json_encode(t('no existeix'), JSON_UNESCAPED_UNICODE) ?>};
  function art(c) {   // descripció d'un codi exacte (null = no existeix)
    c = String(c || '').trim(); if (!/^\d+$/.test(c)) return Promise.resolve(null);
    return fetch('api.php?f=articles&q=' + encodeURIComponent(c), {credentials: 'same-origin'}).then(function (r) { return r.json(); })
      .then(function (j) { var f = (j.files || []).filter(function (x) { return String(x.c) === c; })[0]; return f ? f.r : null; }).catch(function () { return null; });
  }
  function mirDe() { art($('de').value).then(function (d) { $('dedes').textContent = d === null ? ($('de').value ? TX.no : '') : d; }); }
  function mirNou() {
    if (!$('nou').value) { $('estat').textContent = ''; nouEx = false; return; }
    art($('nou').value).then(function (d) {
      nouEx = d !== null; $('estat').textContent = nouEx ? TX.modi : TX.alta;
      if (nouEx) $('des').value = d; else if (!$('des').value) $('des').value = $('dedes').textContent !== TX.no ? $('dedes').textContent : '';
    });
  }
  $('de').addEventListener('change', mirDe); $('de').addEventListener('blur', mirDe);
  $('nou').addEventListener('change', mirNou); $('nou').addEventListener('blur', mirNou);
  F.addEventListener('submit', function (e) {
    if (nouEx && !confirm($('nou').value + ' ' + $('des').value + ' — ' + F.dataset.msgModi)) { e.preventDefault(); return; }
    $('modi').value = nouEx ? '1' : '';
  });
  if ($('nou').value) mirNou();
})();
</script>
<?php finestra_fi(); foot();
