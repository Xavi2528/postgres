<?php
// 2.770 (14/12/2026, l'usuari: «en artículos una opción de cambiar condiciones secuencial, poder elegir qué campo quiere cambiar y bajar
// por la lista e ir cambiando, por ejemplo grupos, precios; en este caso es para poner muchos artículos en pantalla de cafetería»).
// CANVIAR CONDICIONS EN SÈRIE (Articles › icona de la barra): es tria UN camp, surt la llista d'articles amb aquest camp a la dreta i es
// va baixant (Enter o fletxa avall) canviant-lo; cada canvi es desa sol en aquell moment (no cal Desar) i queda al registre.
// «Posar a tots els de la llista» posa el mateix valor a tots els que es veuen (amb confirmació).
// El preu (P.V.P.) és el de la tarifa triada al període de tarifa d'avui, com la pestanya Tarifa Venda (preu sense IVA i benefici recalculats).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/rejilles.php';         // art_periode(), art_pvd(), art_iva_pct(), art_calc_benefici()
require __DIR__ . '/inc/articles_camps.php';   // CAMPS_ART, art_etif_columna() (crea art_prep / art_pfab si encara no hi són)
require_login();
if (!pot_entrar('articles.php')) { header('Location: inici.php'); exit; }
art_memo_columna();

// Camps que es poden canviar: [etiqueta, tipus (com CAMPS_ART), opcions]. Primer els de la pantalla de cafeteria de la Caixa.
$ivas = []; try { foreach (q('SELECT g_cod, tpci FROM tiva ORDER BY g_cod') as $x) $ivas[(string)$x['g_cod']] = rtrim(rtrim(number_format((float)$x['tpci'], 2, '.', ''), '0'), '.') . ' %'; } catch (Throwable $e) {}
$CAMPS = [
    'art_prep' => ['Demanar a (cafeteria, cuina...)', 'k', f_opciones('gprep')],
    'art_pfab' => ['Es prepara a la botiga', 'b'],
    'art_tpv'  => ['Grup Caixa', 'k', f_opciones('cen_t32cai')],
    'art_tie'  => ['Article de Caixa', 'b'],
    'art_st'   => ['Control Stock', 'b'],   // 2.826 (l'usuari: «al artículo que controlaremos, stock sí»)
    'preu'     => ['Preu P.V.P. (tarifa)', 'preu'],
    'art_gru'  => ['Grup Article', 'k', f_opciones('gart')],
    'art_prod' => ['Grup Producció', 'k', f_opciones('gprod')],
    'art_iva'  => ['IVA', 'k', $ivas],
    'art_des'  => ['Descripció', 't'],
    'art_baj'  => ['Data Baixa', 'd'],
    'art_pts'  => ['PVP Lliure', 'b'],
    'art_pes'  => ['Pes (balança)', 'b'],
    'art_cdia' => ['Stock Diari', 'b'],
    'art_alm'  => ['Magatzem', 'k', f_opciones('almacen')],
    'art_med'  => ['Mesura', 'k', f_opciones('gmed')],
    'art_mod'  => ['Tipus Article', 'k', f_opciones('gtipo')],
    'art_cfab' => ['Centre Fabricació', 'k', f_opciones('gfab')],
];
$TARS = f_opciones('artnomt');
$per = art_periode(); $pvd = art_pvd();
$PV = "pv$per"; $PVS = "pv{$per}s";

/** Desa el valor $v del camp $camp a l'article $cod. Torna [valor desat (per pintar), text del registre] o null si no ha canviat. */
function aseq_desar(int $cod, string $camp, $v, int $tar, array $CAMPS, string $PV, string $PVS, int $per, int $pvd): ?array {
    $a = q1('SELECT * FROM articles WHERE art_cod = ?', [$cod]);
    if (!$a) throw new RuntimeException(t('Aquest article no existeix.'));
    if ($camp === 'preu') {
        if (!$tar) throw new RuntimeException(t('Tria la tarifa.'));
        $s = str_replace(',', '.', trim((string)$v));
        if ($s === '') throw new RuntimeException(t('Posa el preu.'));
        if (!is_numeric($s) || (float)$s < 0) throw new RuntimeException(t('El preu ha de ser un número.'));
        $pv = round((float)$s, $pvd); $iva = art_iva_pct($a['art_iva'] ?? null); $req = !empty($a['art_req']);
        $pvs = round($pv / (100 + $iva) * 100, $pvd);   // com ARTPREUBeforePost: sense IVA a partir del P.V.P.
        $vell = q1("SELECT `$PV` p FROM artpreu WHERE art_cod = ? AND art_tar = ?", [$cod, $tar]);
        if ($vell) {
            if ($vell['p'] !== null && $vell['p'] !== '' && abs((float)$vell['p'] - $pv) < 0.000001) return null;
            ex("UPDATE artpreu SET `$PV` = ?, `$PVS` = ?, art_ant = ?, art_fec = ? WHERE art_cod = ? AND art_tar = ?", [$pv, $pvs, $vell['p'], date('Y-m-d'), $cod, $tar]);
        } else ex("INSERT INTO artpreu (art_cod, art_tar, `$PV`, `$PVS`, art_fec) VALUES (?, ?, ?, ?, ?)", [$cod, $tar, $pv, $pvs, date('Y-m-d')]);
        $p = q1('SELECT * FROM artpreu WHERE art_cod = ? AND art_tar = ?', [$cod, $tar]);
        if ($p) { $b = art_calc_benefici($p, (float)($a['art_cos'] ?? 0), $iva, $req, $per, $pvd);
            ex('UPDATE artpreu SET ben = ?, pvis = ?, pvi = ?, dif = ?, bent = ? WHERE art_cod = ? AND art_tar = ?', [$b['ben'], $b['pvis'], $b['pvi'], $b['dif'], $b['bent'], $cod, $tar]); }
        $txt = number_format($pv, $pvd, ',', '');
        return [$txt, "$cod tarifa $tar: " . ($vell && $vell['p'] !== null ? number_format((float)$vell['p'], $pvd, ',', '') : '—') . " → $txt"];
    }
    $def = CAMPS_ART[$camp];
    if ($def[0] === 't' && trim((string)$v) === '' && $camp === 'art_des') throw new RuntimeException(t('Posa la descripció.'));
    $nou = f_valor($camp, $def, $v);
    if ($def[0] === 'k' && $nou !== null && !array_key_exists((string)$nou, $CAMPS[$camp][2])) throw new RuntimeException(t('Aquest valor no és a la llista.'));
    $ant = $a[$camp] ?? null;
    $antS = $ant === null ? '' : trim((string)$ant); $nouS = $nou === null ? '' : trim((string)$nou);
    if ($def[0] === 'd') $antS = substr($antS, 0, 10);
    $igual = $def[0] === 'b' ? (int)!empty($ant) === (int)$nou : $antS === $nouS;
    if ($igual) return null;
    ex("UPDATE articles SET `$camp` = ? WHERE art_cod = ?", [$nou, $cod]);
    if ($camp === 'art_iva') {   // com la fitxa: amb l'IVA nou es tornen a calcular el benefici i el preu ideal de totes les tarifes
        $iva = art_iva_pct($nou); $req = !empty($a['art_req']);
        foreach (q('SELECT * FROM artpreu WHERE art_cod = ?', [$cod]) as $p) {
            $b = art_calc_benefici($p, (float)($a['art_cos'] ?? 0), $iva, $req, $per, $pvd);
            ex('UPDATE artpreu SET ben = ?, pvis = ?, pvi = ?, dif = ?, bent = ? WHERE art_cod = ? AND art_tar = ?', [$b['ben'], $b['pvis'], $b['pvi'], $b['dif'], $b['bent'], $cod, (int)$p['art_tar']]);
        }
    }
    return [$nou === null ? '' : (string)$nou, "$cod $camp: " . trim((string)$ant) . ' → ' . trim((string)$nou)];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $camp = (string)($_POST['camp'] ?? ''); $tar = (int)($_POST['tar'] ?? 0);
        if (!isset($CAMPS[$camp])) throw new RuntimeException(t('Tria el camp que vols canviar.'));
        if ($camp === 'preu' && !isset($TARS[(string)$tar])) throw new RuntimeException(t('Tria la tarifa.'));
        $accio = (string)($_POST['accio'] ?? '');
        if ($accio === 'desa') {
            $cod = (int)($_POST['c'] ?? 0);
            db()->beginTransaction();
            $r = aseq_desar($cod, $camp, $_POST['v'] ?? '', $tar, $CAMPS, $PV, $PVS, $per, $pvd);
            db()->commit();
            if ($r) registre('article_serie', $r[1]);
            json_out(['ok' => 1, 'v' => $r ? $r[0] : null, 'canvi' => $r ? 1 : 0]);
        }
        if ($accio === 'tots') {   // el mateix valor a tots els articles que es veuen a la llista
            $cods = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_POST['cods'] ?? ''))))));
            if (!$cods) throw new RuntimeException(t('Cap article.'));
            $n = 0; db()->beginTransaction();
            foreach ($cods as $c) if (aseq_desar($c, $camp, $_POST['v'] ?? '', $tar, $CAMPS, $PV, $PVS, $per, $pvd)) $n++;
            db()->commit();
            if ($n) registre('article_serie', "$camp" . ($camp === 'preu' ? " tarifa $tar" : '') . ' = ' . mb_substr((string)($_POST['v'] ?? ''), 0, 40) . ": $n articles");
            json_out(['ok' => 1, 'n' => $n]);
        }
        throw new RuntimeException('?');
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('erpweb art_seq: ' . $e->getMessage());
        json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400);
    }
}

// ---- Filtres (GET) ----
$camp = (string)($_GET['camp'] ?? ''); if (!isset($CAMPS[$camp])) $camp = '';
$tar = (int)($_GET['tar'] ?? 0); if (!isset($TARS[(string)$tar])) $tar = (int)(array_key_first($TARS) ?? 0);
$gru = (string)($_GET['gru'] ?? ''); $gtpv = (string)($_GET['gtpv'] ?? ''); $cq = trim((string)($_GET['q'] ?? ''));
$baixa = !empty($_GET['baixa']); $ord = ($_GET['ord'] ?? '') === 'des' ? 'des' : 'cod';
$ll = []; $mes = false; $MAX = 1500;
if ($camp !== '') {
    $w = []; $p = [];
    if (!$baixa) { $w[] = '(a.art_baj IS NULL OR a.art_baj > ?)'; $p[] = date('Y-m-d'); }
    if ($gru !== '') { $w[] = 'a.art_gru = ?'; $p[] = (int)$gru; }
    if ($gtpv !== '') { $w[] = 'a.art_tpv = ?'; $p[] = (int)$gtpv; }
    if ($cq !== '') { if (ctype_digit($cq)) { $w[] = 'a.art_cod = ?'; $p[] = (int)$cq; } else { $w[] = 'a.art_des LIKE ?'; $p[] = '%' . $cq . '%'; } }
    $sel = 'a.art_cod, a.art_des, a.art_gru, a.art_tpv, a.art_baj' . ($camp !== 'preu' && !in_array($camp, ['art_des', 'art_gru', 'art_tpv', 'art_baj'], true) ? ", a.`$camp`" : '');
    $from = 'articles a';
    if ($camp === 'preu') { $sel .= ", p.`$PV` preu"; $from .= ' LEFT JOIN artpreu p ON p.art_cod = a.art_cod AND p.art_tar = ' . (int)$tar; }
    $wsql = $w ? ' WHERE ' . implode(' AND ', $w) : '';
    try {
        $ll = q("SELECT $sel FROM $from$wsql ORDER BY " . ($ord === 'des' ? 'a.art_des, a.art_cod' : 'a.art_cod') . ' LIMIT ' . ($MAX + 1), $p);
    } catch (Throwable $e) { error_log('erpweb art_seq llista: ' . $e->getMessage()); }
    $mes = count($ll) > $MAX; $ll = array_slice($ll, 0, $MAX);
}
$GA = f_opciones('gart'); $GC = f_opciones('cen_t32cai');

head('Canviar condicions en sèrie');
finestra('Canviar condicions en sèrie', 'canvi_seq', [['inf', 'INF', 'id:binf'], ['sortir', 'Sortir', 'href:articles.php']]);
$tipus = $camp !== '' ? $CAMPS[$camp][1] : '';
?>
<form method="get" id="filtres" class="aseqf" action="art_seq.php" autocomplete="off">
 <label class="aseqc"><span><?= h(t('Camp que vols canviar')) ?></span>
  <select name="camp" id="camp"<?= $camp === '' ? ' autofocus' : '' ?>><option value="">— <?= h(t('tria')) ?> —</option>
  <?php foreach ($CAMPS as $k => $x) echo '<option value="' . h($k) . '"' . ($k === $camp ? ' selected' : '') . '>' . h(t($x[0])) . '</option>'; ?></select></label>
 <label id="ltar"<?= $camp === 'preu' ? '' : ' hidden' ?>><span><?= h(t('Tarifa')) ?></span>
  <select name="tar"><?php foreach ($TARS as $k => $x) echo '<option value="' . h($k) . '"' . ((int)$k === $tar ? ' selected' : '') . '>' . h($k . ' - ' . $x) . '</option>'; ?></select></label>
 <label><span><?= h(t('Grup Article')) ?></span><select name="gru"><option value=""><?= h(t('Tots')) ?></option><?php foreach ($GA as $k => $x) echo '<option value="' . h($k) . '"' . ((string)$k === $gru ? ' selected' : '') . '>' . h($k . ' - ' . $x) . '</option>'; ?></select></label>
 <label><span><?= h(t('Grup Caixa')) ?></span><select name="gtpv"><option value=""><?= h(t('Tots')) ?></option><?php foreach ($GC as $k => $x) echo '<option value="' . h($k) . '"' . ((string)$k === $gtpv ? ' selected' : '') . '>' . h($k . ' - ' . $x) . '</option>'; ?></select></label>
 <label><span><?= h(t('Buscar')) ?> (F2)</span><input type="search" name="q" id="q" value="<?= h($cq) ?>" placeholder="<?= h(t('Codi o descripció')) ?>" style="width:18ch"></label>
 <label><span><?= h(t('Ordre')) ?></span><select name="ord"><option value="cod"><?= h(t('Codi')) ?></option><option value="des"<?= $ord === 'des' ? ' selected' : '' ?>><?= h(t('Descripció')) ?></option></select></label>
 <label class="k"><input type="checkbox" name="baixa" value="1"<?= $baixa ? ' checked' : '' ?>> <?= h(t('També els de baixa')) ?></label>
</form>
<?php if ($camp === ''): ?>
<p class="aseqbuit"><?= h(t('Tria el camp que vols canviar: surt la llista d\'articles i el vas canviant un rere l\'altre, baixant amb Enter. Cada canvi es desa sol.')) ?></p>
<?php else:
    $ctl = function (array $r, string $cls = 'aseqv') use ($camp, $CAMPS, $tipus, $pvd): string {   // el control del valor de la fila
        $v = $camp === 'preu' ? ($r['preu'] ?? null) : ($r[$camp] ?? null);
        if ($tipus === 'b') return '<input type="checkbox" class="' . $cls . '"' . (!empty($v) ? ' checked' : '') . '>';
        if ($tipus === 'k') { $vs = trim((string)$v); $o = '<option value=""></option>';
            if ($vs === '0' && !array_key_exists('0', $CAMPS[$camp][2])) $vs = '';   // 0 = sense (com en blanc)
            if ($vs !== '' && !array_key_exists($vs, $CAMPS[$camp][2])) $o .= '<option value="' . h($vs) . '" selected>' . h($vs) . ' (' . h(t('no existeix')) . ')</option>';
            foreach ($CAMPS[$camp][2] as $k => $x) $o .= '<option value="' . h($k) . '"' . ((string)$k === $vs ? ' selected' : '') . '>' . h($k . ' - ' . $x) . '</option>';
            return '<select class="' . $cls . '">' . $o . '</select>'; }
        if ($tipus === 'd') return '<input type="date" class="' . $cls . '" value="' . h($v ? substr((string)$v, 0, 10) : '') . '">';
        if ($tipus === 'preu') return '<input class="' . $cls . ' n" inputmode="decimal" style="width:10ch" value="' . h($v !== null && $v !== '' ? number_format((float)$v, $pvd, ',', '') : '') . '">';
        return '<input class="' . $cls . '" maxlength="27" style="width:30ch" value="' . h(trim((string)$v)) . '">';
    }; ?>
<div class="aseqtots">
 <b><?= h(t('Posar a tots els de la llista')) ?> (<?= count($ll) ?>):</b> <?= $ctl([], 'aseqt') ?>
 <button type="button" class="btn sec" id="btots"><?= h(t('Posar a tots')) ?></button>
 <span class="mut"><?= h(t('Enter o fletxa avall = article següent · fletxa amunt = anterior · cada canvi es desa sol')) ?></span>
</div>
<?php if ($mes) echo '<p class="err">' . h(t('Només surten els primers') . ' ' . $MAX . ': ' . t('tria un grup o busca l\'article.')) . '</p>'; ?>
<div class="rej aseq" style="max-height:none"><table style="width:auto"><thead><tr><th><?= h(t('Codi')) ?></th><th><?= h(t('Article')) ?></th><th><?= h(t('Grup Article')) ?></th><th><?= h(t('Grup Caixa')) ?></th><th class="aseqcap"><?= h(t($CAMPS[$camp][0])) . ($camp === 'preu' ? ' · ' . h(t('tarifa')) . ' ' . $tar : '') ?></th><th></th></tr></thead><tbody>
<?php foreach ($ll as $r) {
    $bx = !empty($r['art_baj']) && substr((string)$r['art_baj'], 0, 10) <= date('Y-m-d');
    echo '<tr data-c="' . (int)$r['art_cod'] . '"' . ($bx ? ' class="aseqbx"' : '') . '><td class="n"><a href="articles.php?c=' . (int)$r['art_cod'] . '" tabindex="-1">' . (int)$r['art_cod'] . '</a></td><td>' . h(trim((string)$r['art_des'])) . ($bx ? ' <small>(' . h(t('baixa')) . ')</small>' : '') . '</td>'
       . '<td>' . h($GA[(string)$r['art_gru']] ?? (string)$r['art_gru']) . '</td><td>' . h($GC[(string)$r['art_tpv']] ?? (string)$r['art_tpv']) . '</td><td>' . $ctl($r) . '</td><td class="aseqe"></td></tr>';
}
if (!$ll) echo '<tr><td colspan="6" class="mut">' . h(t('Cap article.')) . '</td></tr>'; ?>
</tbody></table></div>
<?php endif; ?>
<dialog id="dinf" class="dinf"><div class="ftitol"><b>INF · <?= h(t('Canviar condicions en sèrie')) ?></b><span class="sp"></span><form method="dialog"><button class="ftancar" aria-label="<?= h(t('Tancar')) ?>">✕</button></form></div>
<div style="padding:10px 16px;max-width:620px"><ol>
 <li><?= h(t('Tria el camp que vols canviar (per exemple «Demanar a» per posar articles a la pantalla de cafeteria, o el Grup Caixa, o el preu d\'una tarifa).')) ?></li>
 <li><?= h(t('Si cal, tria el Grup Article, el Grup Caixa o busca per descripció: la llista es fa més curta.')) ?></li>
 <li><?= h(t('Canvia el valor de la primera fila i prem Enter: passa a l\'article següent. Es desa sol (✓ verd). Fletxa amunt torna a l\'anterior.')) ?></li>
 <li><?= h(t('«Posar a tots» posa el mateix valor a tots els articles de la llista (pregunta abans).')) ?></li>
 <li><?= h(t('Pantalla de cafeteria: l\'article hi surt si té «Demanar a» (Cafeteria, Cuina...) o «Es prepara a la botiga» (aquest, a més, en cobrar-lo resta la seva fórmula del magatzem de la botiga).')) ?></li>
</ol></div></dialog>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, F = $('filtres');
  var CSRF = <?= json_encode(csrf()) ?>, CAMP = <?= json_encode($camp) ?>, TAR = <?= (int)$tar ?>, TIPUS = <?= json_encode($tipus) ?>;
  var TX = {err: <?= json_encode(t('No s\'ha desat'), JSON_UNESCAPED_UNICODE) ?>, tots: <?= json_encode(t('Posar aquest valor a tots els articles de la llista?'), JSON_UNESCAPED_UNICODE) ?>, fet: <?= json_encode(t('articles canviats'), JSON_UNESCAPED_UNICODE) ?>};
  // filtres: en canviar-ne un es torna a carregar la llista
  F.querySelectorAll('select, input[type=checkbox]').forEach(function (s) { s.addEventListener('change', function () { if (s.name === 'camp') $('ltar').hidden = s.value !== 'preu'; F.submit(); }); });
  $('q').addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); ev.stopPropagation(); F.submit(); } });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'F2') { ev.preventDefault(); $('q').focus(); $('q').select(); } });
  $('binf') && $('binf').addEventListener('click', function () { $('dinf').showModal(); });
  if (!CAMP) return;
  function valor(el) { return el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value; }
  function post(dades) {
    var b = new URLSearchParams(dades); b.append('csrf', CSRF); b.append('camp', CAMP); b.append('tar', TAR);
    return fetch('art_seq.php', {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: b.toString()})
      .then(function (r) { return r.json().catch(function () { return {error: 'HTTP ' + r.status}; }); });
  }
  // (les dates: erp.js hi posa al davant un camp de text dd/mm/aa amb la mateixa classe; el control de veritat és l'input date amagat)
  var ctls = Array.prototype.slice.call(document.querySelectorAll('tr[data-c] .aseqv:not(.dtx)'));
  var files = ctls.map(function (el) { return el.closest('tr'); });
  ctls.forEach(function (el) { el.dataset.o = valor(el); el.addEventListener('change', function () { desa(el); }); });
  var tb = document.querySelector('.aseq tbody');
  if (tb) {
    tb.addEventListener('focusin', function (ev) { var tr = ev.target.closest('tr'); if (tr) tr.classList.add('aseqf1'); });
    tb.addEventListener('focusout', function (ev) { var tr = ev.target.closest('tr'); if (tr) tr.classList.remove('aseqf1'); });
    // Enter o fletxa avall = article següent, fletxa amunt = anterior (també des del camp de data)
    tb.addEventListener('keydown', function (ev) {
      var d = (ev.key === 'Enter' || ev.key === 'ArrowDown') ? 1 : ev.key === 'ArrowUp' ? -1 : 0;
      if (!d || ev.altKey || ev.ctrlKey || ev.defaultPrevented) return;
      var i = files.indexOf(ev.target.closest('tr')); if (i < 0) return;
      ev.preventDefault(); ev.stopPropagation();
      var el = ctls[i];
      if (el.tagName === 'INPUT' && el.type !== 'checkbox' && el.type !== 'date') desa(el);   // text / preu: Enter desa abans de baixar
      var s = ctls[i + d]; if (s) { s.focus(); if (s.select && s.tagName === 'INPUT' && s.type !== 'checkbox' && s.type !== 'date') s.select(); files[i + d].scrollIntoView({block: 'nearest'}); }
    });
  }
  function estat(el, txt, ok) { var e = el.closest('tr').querySelector('.aseqe'); e.textContent = txt; e.className = 'aseqe ' + (ok ? 'aseqok' : 'aseqko'); e.title = ok ? '' : txt; }
  function desa(el) {
    var v = valor(el); if (v === el.dataset.o || v === el._env) return; el._env = v;   // _env: ja s'està desant (Enter + change)
    var tr = el.closest('tr'); estat(el, '…', true);
    post({accio: 'desa', c: tr.dataset.c, v: v}).then(function (j) {
      el._env = null;
      if (j && j.ok) { el.dataset.o = v; if (j.v !== null && j.v !== undefined && el.type !== 'checkbox' && el.tagName === 'INPUT') { el.value = j.v; el.dataset.o = j.v; } estat(el, '✓', true); }
      else { estat(el, '✗ ' + ((j && j.error) || TX.err), false); }
    }).catch(function () { el._env = null; estat(el, '✗ ' + TX.err, false); });
  }
  var bt = $('btots');
  if (bt) bt.addEventListener('click', function () {
    var t = document.querySelector('.aseqt:not(.dtx)'); if (!t || !ctls.length) return;
    var v = valor(t), txt = t.tagName === 'SELECT' ? (t.options[t.selectedIndex] || {}).text : (t.type === 'checkbox' ? (t.checked ? '✓' : '—') : v);
    var preg = TX.tots + '\n\n' + (txt || '—') + '  (' + ctls.length + ')';
    (window.erpPregunta ? window.erpPregunta(preg) : Promise.resolve(confirm(preg))).then(function (si) { if (si) posaTots(t, v); });
  });
  function avis(x) { if (window.erpPregunta) window.erpPregunta(x, true); else alert(x); }
  function posaTots(t, v) {
    bt.disabled = true;
    post({accio: 'tots', v: v, cods: ctls.map(function (el) { return el.closest('tr').dataset.c; }).join(',')}).then(function (j) {
      bt.disabled = false;
      if (!j || !j.ok) { avis((j && j.error) || TX.err); return; }
      ctls.forEach(function (el) { if (el.type === 'checkbox') el.checked = t.checked; else el.value = t.value; el.dataset.o = valor(el); estat(el, '✓', true); });
      avis(j.n + ' ' + TX.fet);
    }).catch(function () { bt.disabled = false; avis(TX.err); });
  }
  if (ctls[0] && !document.activeElement.closest('#filtres')) ctls[0].focus();
})();
</script>
<?php finestra_fi(); foot();
