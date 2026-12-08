<?php
// Magatzem > Magatzem (com FACWIN Alm2: «matèries en ús»), 24/11/2026 (l'usuari): pantalla tàctil de l'obrador.
// 2.628 (l'usuari): SACS ACTIUS de cada obrador. Es llegeix l'etiqueta del sac (la nostra, A123.2.26, o el codi de fàbrica) i queda ACTIU; l'anterior de la
//   mateixa matèria es dona per ACABAT sense preguntar (el que hi quedava és merma) i tot es pot DESFER. Les fórmules resten del sac actiu i en guarden el lot.
//   Només es pregunta si el lot està CADUCAT o si ja s'han obert tots els sacs d'aquella entrada. Tota la lògica: inc/lots.php i assets/lot.js.
//   Obrador: el de l'entrada (sessió); des de l'Oficina, es tria aquí.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/obrador.php';
require_once __DIR__ . '/inc/lots.php';
require_login();
$any = any_actual();
$obs = []; try { $obs = prov_obradors(); } catch (Throwable $e) { error_log('erpweb materia: ' . $e->getMessage()); }
$ses = (int)($_SESSION['obr'] ?? 0); $obrRow = $ses ? prov_obrador($ses) : null;
if (!$obrRow && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') $obrRow = prov_obrador((int)($_POST['ob'] ?? 0));

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        lot_taules();
        $f = (string)($_GET['f'] ?? '');
        if ($f === 'albarans') {        // línies d'albarans de compra recents (no les de fabricació, sèrie F), per activar-ne un sac o imprimir-ne les etiquetes
            $q = trim((string)($_POST['q'] ?? '')); $w = ["COALESCE(c.alb_serie, '') <> 'F'", 'COALESCE(l.lin_can, 0) > 0', 'l.lin_art IS NOT NULL', 'c.alb_fec >= ?']; $p = [date('Y-m-d', strtotime($q !== '' ? '-400 days' : '-45 days'))];
            if ($q !== '') { $w[] = '(l.lin_des LIKE ? OR v.g_des LIKE ? OR l.lin_art = ? OR l.lin_clave = ? OR t.lin_lot LIKE ?)'; array_push($p, "%$q%", "%$q%", (int)$q, strtoupper($q), "%$q%"); }
            $ls = []; foreach (q(LOT_SQL_LINIA . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY c.alb_fec DESC, l.lin_clave, l.lin_num LIMIT 120', $p) as $l) $ls[$l['y'] . $l['k'] . '.' . $l['n']] ??= lot_arregla($l);
            json_out(['ok' => 1, 'ls' => array_values($ls)]);
        }
        json_out(lot_accio($f, $any, $obrRow ? $obrRow['cod'] : 0, $obrRow ? $obrRow['alm'] : 0, $_POST) ?? ['error' => 'f?']);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb materia: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
head('Magatzem');
?>
<div class="obpos obmat inici" id="omat">
 <div class="obinici">
  <div class="mcap">
   <b><?= h(t('Sacs actius')) ?></b><?php if ($obrRow): ?><span class="mobr">🏭 <?= h($obrRow['des'] . ($obrRow['alm'] ? ' · ' . t('Magatzem') . ' ' . $obrRow['alm'] . ($obrRow['almd'] !== '' ? ' ' . $obrRow['almd'] : '') : '')) ?></span>
   <?php else: ?><label class="mobr">🏭 <select id="mObr" aria-label="<?= h(t('Obrador')) ?>"><?php if (count($obs) !== 1) echo '<option value="0">' . h(t("Tria l'obrador")) . '</option>'; foreach ($obs as $o) echo '<option value="' . $o['c'] . '">' . h($o['d'] . ($o['alm'] ? ' · ' . t('Magatzem') . ' ' . $o['alm'] : '')) . '</option>'; ?></select></label><?php endif; ?>
   <button type="button" class="binf" id="mInfB">INF</button>
   <label class="meti"><?= h(t('Etiqueta')) ?> <input type="text" id="mEti" placeholder="A123.2.26" autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus></label>
   <button type="button" class="fx" id="mEtiOk" style="color:#000"><span class="ic">✔</span><?= h(t('ACTIVAR')) ?></button>
  </div>
  <div class="minf" id="mInf" hidden>
   <p><?= h(t('Quan obris un sac, llegeix la seva etiqueta: queda actiu per a aquest obrador i l\'anterior de la mateixa matèria es dona per acabat.')) ?></p>
   <p><?= h(t('El que encara constava al sac anterior surt de l\'estoc com a merma. Obrir un sac no canvia l\'estoc: el baixen les fórmules.')) ?></p>
   <p><?= h(t('Si t\'has equivocat, prem DESFER: el sac anterior torna a estar actiu. Quan ja s\'ha fabricat amb el sac nou, no es pot desfer.')) ?></p>
   <p><?= h(t('Si un sac no té etiqueta, toca la seva línia a la llista d\'albarans i prem ACTIVAR LÍNIA, o ETIQUETES per imprimir-les.')) ?></p>
  </div>
  <div class="mcols">
   <div class="obllista grans"><table><thead><tr><th><?= h(t('Matèria')) ?></th><th><?= h(t('Lot')) ?></th><th><?= h(t('Caducitat')) ?></th><th class="n"><?= h(t('Queden')) ?></th><th><?= h(t('Obert')) ?></th></tr></thead><tbody id="mUs"></tbody></table></div>
   <div class="mdreta">
    <div class="mcerca"><b><?= h(t('Albarans de compra')) ?></b><input type="search" id="mQ" placeholder="<?= h(t('Buscar matèria, proveïdor o albarà...')) ?>" autocomplete="off"></div>
    <div class="obllista"><table><thead><tr><th><?= h(t('Data')) ?></th><th><?= h(t('Matèria')) ?></th><th><?= h(t('Lot')) ?></th><th><?= h(t('Caducitat')) ?></th><th class="n"><?= h(t('Sacs')) ?></th></tr></thead><tbody id="mAlb"></tbody></table></div>
    <div class="obbar"><button type="button" class="fx" id="mAct" style="color:#000"><span class="ic">✔</span><?= h(t('ACTIVAR LÍNIA')) ?></button><button type="button" class="fx" id="mEtq" style="color:#000"><span class="ic">🏷️</span><?= h(t('ETIQUETES')) ?></button></div>
   </div>
  </div>
  <div class="obbar">
   <button type="button" class="fx" id="mAvall"><span class="ic">⬇️</span></button><button type="button" class="fx" id="mAmunt"><span class="ic">⬆️</span></button>
   <button type="button" class="fx" id="mTancar" style="color:#000"><span class="ic">📭</span><?= h(t('ACABAT')) ?></button>
   <button type="button" class="fx" id="mDesfer" style="color:#000"><span class="ic">↩️</span><?= h(t('DESFER')) ?></button>
   <button type="button" class="fx" id="mRefresca"><span class="ic">🔄</span><?= h(t('REFRESCAR')) ?></button>
   <button type="button" class="fx bsurt" id="mSortir"><span class="ic">🚪</span><?= h(t('SORTIR')) ?></button>
  </div>
 </div>
 <p class="obavis" id="obavis" role="status"></p>
</div>
<style>
.obmat .obinici{flex:1;min-height:0;display:flex;flex-direction:column;gap:6px}
.obmat .mcap{display:flex;align-items:center;gap:12px;flex-wrap:wrap;font:600 17px system-ui;padding:2px 4px}
.obmat .mcap>b{font-size:20px;color:#a0522d}.obmat .mobr{color:#555;font-size:15px}
.obmat .meti{margin-left:auto;display:flex;align-items:center;gap:6px}.obmat .meti input{font:700 22px system-ui;width:11em;padding:6px 8px;text-transform:uppercase}
.obmat .mcap .fx{min-width:110px;min-height:54px}
.obmat .mcols{flex:1;min-height:0;display:grid;grid-template-columns:1.2fr 1fr;gap:8px}
.obmat .mdreta{display:flex;flex-direction:column;gap:4px;min-height:0}.obmat .mdreta .obllista{flex:1}
.obmat .mcerca{display:flex;align-items:center;gap:8px}.obmat .mcerca input{flex:1;font-size:17px;padding:6px 8px}
.obmat tr.jaobert td{color:#2e7d32}
.obmat tr.cad td{color:#b3261e;font-weight:700}.obmat tr.on.cad td{color:#fff}   /* caducat: sempre en vermell (encara que ja estigui obert) */
@media (max-width:900px){.obmat .mcols{grid-template-columns:1fr}}
.obmat .minf{background:#fff6c2;border:2px solid #e0b000;border-radius:8px;padding:8px 12px;font:16px system-ui;color:#000}.obmat .minf[hidden]{display:none}.obmat .minf p{margin:4px 0}.obmat .mobr select{font:600 17px system-ui;padding:6px}.obmat .binf{color:#000;background:#fff6e6;border:2px solid #8a5a1f;border-radius:8px;font-weight:700;min-height:44px;padding:0 14px}
</style>
<form id="fob" method="post" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"></form>
<script src="assets/lot.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<script>
(function () {
  'use strict';
  var $ = function (i) { return document.getElementById(i); }, es = document.documentElement.lang === 'es', L = window.F360lot, us = [], usSel = -1, albs = [], albSel = -1;
  function avis(t, err) { var a = $('obavis'); a.textContent = t || ''; a.className = 'obavis' + (err ? ' err' : ''); }
  function post(f, dades) { var fd = new FormData($('fob')); Object.keys(dades || {}).forEach(function (k) { fd.append(k, dades[k]); });
    return fetch('materia.php?f=' + f, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { try { top.__deixaSortir(); } catch (x) {} top.location = 'login.php'; return '{}'; } return r.text(); })
      .then(function (t) { try { return JSON.parse(t); } catch (e) { return { error: t || 'Error' }; } }, function () { return { error: es ? 'Sin conexión con el servidor.' : 'Sense connexió amb el servidor.' }; }); }
  function td(tr, v, cls) { var c = document.createElement('td'); c.textContent = v == null ? '' : v; if (cls) c.className = cls; tr.appendChild(c); return c; }
  // des de l'Oficina, l'obrador es tria aquí i es recorda en aquest aparell (el mateix que a Fabricació)
  var so = $('mObr'); if (so) { try { var r0 = localStorage.getItem('erp_fab_ob'); if (r0 && so.querySelector('option[value="' + (+r0 || 0) + '"]')) so.value = +r0; } catch (e) {}
    so.addEventListener('change', function () { try { localStorage.setItem('erp_fab_ob', so.value); } catch (e) {} usSel = -1; carregaUs(); $('mEti').focus(); }); }
  function obr() { return so ? +so.value || 0 : 0; }
  var SAC = L.sac({ post: post, avis: avis, obr: obr, fet: function () { usSel = -1; carregaUs(); carregaAlb(); } });
  function carregaUs() { return post('sacs', { ob: obr() }).then(function (d) { if (d.error) { avis(d.error, true); return; } us = d.ls || []; if (usSel >= us.length) usSel = us.length - 1; pintaUs(); }); }
  function pintaUs() { var tb = $('mUs'); tb.innerHTML = '';
    us.forEach(function (m, i) { var cad = L.caducat(m.cad), tr = document.createElement('tr'); tr.dataset.i = i; tr.className = (i === usSel ? 'on ' : '') + (cad ? 'cad' : ''); tr.title = m.k + '.' + m.n + ' · ' + (m.pd || '');
      td(tr, m.d); td(tr, m.lot || (es ? 'SIN LOTE' : 'SENSE LOT')); td(tr, m.cad ? L.dma(m.cad) + (cad ? ' ⚠' : '') : ''); td(tr, L.q3(m.resta) + ' / ' + L.q3(m.cont), 'n'); td(tr, L.dma(m.obert).slice(0, 5) + ' ' + String(m.obert || '').slice(11, 16)); tb.appendChild(tr); });
    if (!us.length) { var tr = document.createElement('tr'); td(tr, es ? 'Ningún saco activo.' : 'Cap sac actiu.').colSpan = 5; tb.appendChild(tr); } }
  function carregaAlb() { return post('albarans', { q: $('mQ').value.trim() }).then(function (d) { if (d.error) { avis(d.error, true); return; } albs = d.ls || []; if (albSel >= albs.length) albSel = -1; pintaAlb(); }); }
  function pintaAlb() { var tb = $('mAlb'); tb.innerHTML = '';
    albs.forEach(function (l, i) { var tr = document.createElement('tr'); tr.dataset.i = i; tr.className = (i === albSel ? 'on ' : '') + (L.caducat(l.cad) ? 'cad ' : '') + (+l.oberts ? 'jaobert' : ''); tr.title = l.codi + ' · ' + (l.pd || '');
      td(tr, L.dma(l.f).slice(0, 5)); td(tr, l.d); td(tr, l.lot || '—'); td(tr, L.dma(l.cad)); td(tr, l.oberts + '/' + l.sacs, 'n'); tb.appendChild(tr); });
    if (!albs.length) { var tr = document.createElement('tr'); td(tr, es ? 'Ningún albarán de compra.' : 'Cap albarà de compra.').colSpan = 5; tb.appendChild(tr); } }
  function senseObr() { if (!so || obr()) return false; avis(es ? 'Elige primero el obrador.' : "Tria primer l'obrador.", true); so.focus(); return true; }
  function etiqueta() { var c = $('mEti').value.trim(); if (!c || senseObr()) return; $('mEti').value = ''; SAC.llegeix(c).then(function () { $('mEti').focus(); }); }
  $('mEtiOk').addEventListener('click', etiqueta);
  $('mEti').addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); etiqueta(); } });   // lector de codis: escriu i fa Enter
  SAC.escolta(function () { return !so || obr() > 0; });                                                                       // i també sense cap camp triat
  $('mAlb').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-i]'); if (!tr) return; albSel = +tr.dataset.i; pintaAlb(); });
  function linia() { var l = albs[albSel]; if (!l) avis(es ? 'Toca primero una línea de la lista de albaranes.' : "Toca primer una línia de la llista d'albarans.", true); return l; }
  $('mAct').addEventListener('click', function () { var l = linia(); if (l && !senseObr()) SAC.activa(l); });
  $('mEtq').addEventListener('click', function () { var l = linia(); if (!l) return; var a = document.createElement('a'); a.href = '#'; a.dataset.pdf = 'lot_etiq.php?y=' + l.y + '&k=' + encodeURIComponent(l.k); a.dataset.titol = es ? 'Etiquetas de los sacos' : 'Etiquetes dels sacs'; document.body.appendChild(a); a.click(); a.remove(); });
  var tq; $('mQ').addEventListener('input', function () { clearTimeout(tq); tq = setTimeout(function () { albSel = -1; carregaAlb(); }, 300); });
  $('mUs').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-i]'); if (!tr) return; usSel = +tr.dataset.i; pintaUs(); });
  $('mAmunt').addEventListener('click', function () { if (usSel > 0) { usSel--; pintaUs(); } });
  $('mAvall').addEventListener('click', function () { if (usSel < us.length - 1) { usSel++; pintaUs(); } });
  $('mTancar').addEventListener('click', function () { var m = us[usSel]; if (!m) { avis(es ? 'Toca primero el saco que se ha acabado.' : "Toca primer el sac que s'ha acabat.", true); return; } if (!senseObr()) SAC.acaba(m); });   // sense preguntar: es pot desfer
  $('mDesfer').addEventListener('click', function () { if (!senseObr()) SAC.desfes(us[usSel]); });
  $('mRefresca').addEventListener('click', function () { carregaUs(); carregaAlb(); });
  $('mInfB').addEventListener('click', function () { $('mInf').hidden = !$('mInf').hidden; });
  $('mSortir').addEventListener('click', function () { location = 'inici.php'; });
  carregaUs(); carregaAlb();
})();
</script>
<?php foot();
