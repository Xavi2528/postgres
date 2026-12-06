<?php
// 2.325 (02/12/2026, l'usuari): PREVISIÓ DE PA que proposa el programa, per botiga i dia:
//   «mirarà cada dia de la setmana, per exemple el dilluns, quina és la mitjana venuda els sis últims mesos els dilluns (és el mínim que
//    s'ha de demanar), quant ha venut l'últim dilluns, quina és la mitjana de devolucions dels últims 4 dilluns, i què proposa el programa»;
//   «la mitjana és la mínima, que proposi un 5 % més arrodonint»; l'última columna surt amb la proposta: OK, o es modifica la quantitat,
//   i es crea la previsió amb un DOCUMENT DE PREVISIÓ (en vermell). Després es copiarà a comanda → albarà → factura i quedaran enllaçats.
//   VENDA = tiquets (t21lin, només línies amb import) · DEVOLUCIONS = albarans de devolució de la botiga (t73albl, tpv_cli = -1), com vendev_imp.php.
//   Els dies que compten són els que la botiga té tiquets (t21cab): un dilluns tancat no fa baixar la mitjana.
//   Document: prvcab / prvlin (taules noves, una previsió per botiga + dia + viatge).
// 2.528 (l'usuari: «previsió = comanda; ha de ser el mateix a la botiga que a l'Oficina»): un sol botó fa la previsió i la COMANDA de la botiga, que es pot
//   modificar des d'aquí o des de la caixa (Funcions › PREVISIÓ / COMANDA) fins que passa a albarà. El càlcul i el desat: inc/previsio_com.php (compartit).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/comanda.php';   // 2.509: fer comanda o albarà (inclou inc/albara.php)
require_once __DIR__ . '/inc/previsio_com.php';   // 2.528: càlcul i desat, els mateixos que la caixa
require __DIR__ . '/inc/envas.php';   // 2.358: articles de pes → peces (fitxa › Pes) i llaunes (envàs per defecte)
$api = isset($_GET['f']);
require_login($api);

/** Botigues [codi => nom]. */
function prv_botigues(): array {
    $o = [];
    try { foreach (q('SELECT em_cod, em_nom FROM t49ten WHERE em_cod > 0 ORDER BY em_cod') as $r) $o[(int)$r['em_cod']] = trim((string)$r['em_nom']) ?: t('Botiga') . ' ' . (int)$r['em_cod']; }
    catch (Throwable $e) { error_log('erpweb previsio: ' . $e->getMessage()); }
    return $o;
}

/** Botiga, dia, viatge i tipus (P producció · R revenda) d'una petició; surt amb error si falta la botiga o el dia. */
function prv_clau(array $in): array {
    $tda = (int)($in['tienda'] ?? 0); $dia = (string)($in['data'] ?? ''); $via = max(1, (int)($in['via'] ?? 1)); $tip = ($in['tip'] ?? '') === 'R' ? 'R' : 'P';
    if ($tda <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dia)) json_out(['error' => t('Tria la botiga i el dia.')]);
    return [$tda, $dia, $via, $tip];
}

if ($api) {
    try {
        prv_taules(db()); comt_taula(db());                             // fora de cap transacció
        $f = (string)$_GET['f'];
        if ($f === 'calc') {
            [$tda, $dia, $via, $tip] = prv_clau($_GET);
            json_out(['ok' => 1] + prv_carregar(db(), (string)(cfg('empresa') ?? '1'), $tda, $dia, (string)$via, $tip, trim((string)($_GET['gru'] ?? '')), 'art_peces'));
        }
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        // 2.528: fer (o modificar) la previsió / comanda; amb doc = A, a més, la comanda passa a ALBARÀ
        if ($f === 'desar' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            csrf_check();
            [$tda, $dia, $via, $tip] = prv_clau($in);
            $r = prv_desar(db(), $tda, $dia, (string)$via, $tip, (array)($in['l'] ?? []), (string)($_SESSION['usuari'] ?? ''), 'O', !empty($in['nou']));
            $nd = t('comanda') . ' ' . $r['num'];
            registre('Previsió', "botiga $tda, $dia, viatge $via, " . ($tip === 'R' ? 'revenda' : 'producció') . ' → comanda ' . $r['num']);
            if (($in['doc'] ?? '') === 'A') {
                db()->beginTransaction();
                $ka = comanda_a_albara((int)substr($dia, 0, 4), (string)$r['k'], $dia);
                db()->commit();
                $nd .= ' → ' . t('albarà') . ' ' . $ka;
                registre('Previsió', 'comanda ' . $r['num'] . " → albarà $ka");
            }
            json_out(['ok' => 1, 'doc' => $nd]);
        }
        if ($f === 'prep' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {          // marcar / desmarcar una línia com a preparada
            csrf_check();
            [$tda, $dia, $via, $tip] = prv_clau($in); $doc = prv_estat(db(), $tda, $dia, (string)$via, $tip)['doc'];
            if (!$doc) json_out(['ok' => 1, 'local' => 1]);
            ex('UPDATE prvlin SET prep = ? WHERE cab = ? AND art = ?', [empty($in['ok']) ? 0 : 1, (int)$doc['id'], (int)($in['a'] ?? 0)]);
            json_out(['ok' => 1]);
        }
        if ($f === 'esborrar' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {      // 2.528: també la comanda; demana la contrasenya (norma 2.513, csrf_check)
            csrf_check();
            [$tda, $dia, $via, $tip] = prv_clau($in);
            prv_esborrar(db(), $tda, $dia, (string)$via, $tip, 'O');
            registre('Previsió esborrada', "botiga $tda, $dia, viatge $via");
            json_out(['ok' => 1]);
        }
        json_out(['error' => 'f?']);
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('erpweb previsio: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()]);
    }
}

$bots = prv_botigues();
$grups = f_opciones('gart');
$DIES = array_map('t', ['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte']);
$TX = ['dies' => $DIES, 'cap' => t('No hi ha vendes aquest dia de la setmana els últims 6 mesos.'), 'nou' => t('Proposta nova: revisa les quantitats i fes la previsió / comanda.'), 'altre' => t('Aquest dia ja té comanda al viatge'),
       'doc' => t('PREVISIÓ / COMANDA'), 'per' => t('per'), 'com' => t('passada a'), 'alb' => t('albarà'),
       'segur' => t('Esborrar aquesta previsió i la seva comanda?'), 'setm' => t('setmanes'), 'cap_r' => t('No hi ha vendes d\'articles de revenda els últims 6 mesos.'),
       'hP' => [t('Mitjana 6 mesos'), t('Devol. 4 dies')], 'hR' => [t('Mitjana setmanal 6 mesos'), t('Devol. 4 setmanes (per setmana)')], 'ultset' => t('Última setmana'), 'qvia' => t('Quin viatge?'), 'prep' => t('Preparat: la línia es posa en verd'), 'basat' => t('dies'), 'ultim' => t('últim'), 'llau' => t('llaunes'),
       'mitj' => t('Mitjana'), 'mitjs' => t('Mitjana setmanal'), 'mesos' => t('mesos'), 'qA' => t("Fer l'ALBARÀ de la botiga amb aquestes quantitats?"),
       'fet' => t('Fet:')];
head('Previsió');
finestra('Previsió', 'tresoreria', [['refrescar', 'Refrescar', 'id:pref'], '|', ['inf', 'INF', 'id:pinfb'], ['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.prv{display:flex;flex-direction:column;gap:8px;flex:1;min-height:0}
.prv .bar{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.prv .bar label{display:flex;align-items:center;gap:4px;font-weight:600}
.prv .bar select,.prv .bar input{font-size:15px;padding:3px 6px}
.prv .bar button{font-size:15px;padding:4px 12px;cursor:pointer;color:#000}
.prv .wd{font-size:17px;font-weight:700;color:#1d3f73;min-width:7em}
.prv .tips button{font-size:16px;font-weight:700;padding:5px 14px;border:1px solid #9fb3d6;background:#fff;border-radius:4px;cursor:pointer;color:#000}
.prv .tips button.on{background:#cfe0f7;border-color:#1d56a5}
#dvia .vs{display:flex;flex-wrap:wrap;gap:8px;padding:10px}#dvia .vs button{font-size:20px;font-weight:700;min-width:3em;padding:10px;cursor:pointer;color:#000;background:#eef3fb;border:1px solid #1d56a5;border-radius:6px}#dvia .vs button.on{background:#c8e6c9;border-color:#2e7d32}
.prv .est{padding:6px 10px;border-radius:4px;font-weight:600;background:#eef3fb;border:1px solid #9fb3d6}
.prv .est.doc{background:#fde8e8;border-color:#c62828;color:#b71c1c}
.prv .taula{flex:1;min-height:0;overflow:auto;border:1px solid #9fb3d6;background:#fff;align-self:flex-start;max-width:100%}
/* 2.327 (l'usuari: «més ajustada i més gran els noms, els números al costat del nom; codi 6 dígits, nom 40, els números 4 dígits») */
.prv table{width:auto;border-collapse:collapse;table-layout:fixed;font-size:17px}
.prv col.c{width:7ch}.prv col.d{width:41ch}.prv col.x{width:8ch}.prv col.p{width:8ch}
.prv th{position:sticky;top:0;background:#e3ebf7;text-align:left;padding:4px 5px;font-size:13px;line-height:1.15;border-bottom:1px solid #9fb3d6;white-space:normal;vertical-align:bottom}
.prv td{padding:2px 5px;border-bottom:1px dotted #ddd;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.prv .n{text-align:right;font-variant-numeric:tabular-nums}
.prv td.mi{font-weight:700}.prv td.enc{color:#6a1b9a;font-weight:700}
.prv col.b{width:6ch}
.prv th.m2,.prv th.m3{width:8ch}.prv table:not(.amb2) .m2,.prv table:not(.amb3) .m3{display:none}.prv td.m2,.prv td.m3{color:#555}   /* 2.509: columnes 2 i 3 de mesos */
.prv .acc .fer{background:#fff3c4;border:1px solid #b8860b;font-weight:700;font-size:16px;padding:6px 14px;cursor:pointer;color:#000}
.prv button.pb{font-size:17px;width:2.2em;padding:1px 0;border:1px solid #9fb3d6;background:#fff;border-radius:4px;cursor:pointer;color:#000}
.prv tr.fet td{background:#c8e6c9}.prv tr.fet button.pb{background:#66bb6a;border-color:#2e7d32}
.prv input.q{width:5.5ch;box-sizing:content-box;text-align:right;font-size:17px;font-weight:700;padding:1px 3px}
.prv input.q.mod{background:#fff6c2}
.prv small.pz{display:block;font-size:12px;color:#000;white-space:nowrap;text-align:right}
.prv.doc input.q{color:#b71c1c;border-color:#c62828}
.prv tfoot td{font-weight:700;border-top:2px solid #1d56a5}
.prv .acc{display:flex;gap:8px;align-items:center}
.prv .acc .ok{background:#c8e6c9;border:1px solid #2e7d32;font-weight:700;font-size:16px;padding:6px 18px;cursor:pointer;color:#000}
.prv .acc .del{background:#fff;border:1px solid #c62828;padding:6px 12px;cursor:pointer;color:#000}
#pinf{display:none;background:#fffbe6;border:1px solid #e0c96a;padding:8px 12px;border-radius:4px}
#pinf.on{display:block}
</style>
<div class="prv" id="prv" data-tx="<?= h(json_encode($TX, JSON_UNESCAPED_UNICODE)) ?>" data-csrf="<?= h(csrf()) ?>">
 <div id="pinf">
  <p><b><?= h(t('Previsió')) ?></b>: <?= h(t('tria la botiga i el dia. Per a cada article, el programa mira el mateix dia de la setmana (per exemple, els dilluns):')) ?></p>
  <ul>
   <li><b><?= h(t('Mitjana 6 mesos')) ?></b>: <?= h(t('el que s\'ha venut de mitjana aquell dia de la setmana els últims 6 mesos. És el mínim que s\'ha de demanar.')) ?></li>
   <li><b><?= h(t('Últim')) ?></b>: <?= h(t('el que es va vendre l\'últim dia igual.')) ?></li>
   <li><b><?= h(t('Devol. 4 dies')) ?></b>: <?= h(t('la mitjana de devolucions dels 4 últims dies iguals.')) ?></li>
   <li><b><?= h(t('Encàrrecs manuals')) ?></b>: <?= h(t('el que hi ha encarregat a mà (no de plantilla) per a aquell dia. Se suma a la proposta.')) ?></li>
   <li><b><?= h(t('Proposta')) ?></b>: <?= h(t('la mitjana + 5 %, arrodonida amunt. Es pot canviar (surt en groc).')) ?></li>
  </ul>
  <p><?= h(t('Només surten els articles marcats amb «Article de Producció» a la fitxa de l\'article.')) ?></p>
  <p><b>🛒 <?= h(t('Revenda (per setmana)')) ?></b>: <?= h(t('els articles sense «Article de Producció». Mira tota la setmana: mitjana setmanal dels 6 mesos, l\'última setmana, devolucions de les 4 últimes setmanes i els encàrrecs manuals dels 7 dies que comencen el dia triat.')) ?></p>
  <p><?= h(t('En fer la previsió / comanda es demana el viatge.')) ?></p>
  <p><?= h(t('Cada article venut se suma al seu «Equiv. Producció» (fitxa de l\'article). La mitjana és el total venut partit pels dies; només els articles de pes (casella «Pes» de la fitxa) porten decimals.')) ?></p>
  <p><?= h(t('«Fer previsió / comanda» fa la comanda de la botiga (client: Botigues › Equiv. Client). És la mateixa que veu la botiga a la caixa (Funcions › PREVISIÓ / COMANDA): es pot modificar des dels dos llocs fins que passa a albarà. «Fer albarà» fa la comanda i la passa a albarà.')) ?></p>
  <p><?= h(t('Els mesos de les columnes de mitjana es posen a Empresa › Caixa › Proposta de previsió (fins a 3 columnes).')) ?></p>
 </div>
 <div class="bar tips" id="ptip"><button type="button" data-tip="P" class="on">🍞 <?= h(t('Producció (per dia)')) ?></button><button type="button" data-tip="R">🛒 <?= h(t('Revenda (per setmana)')) ?></button></div>
 <div class="bar">
  <label><?= h(t('Botiga')) ?> <select id="pbot"><?php foreach ($bots as $k => $n) echo '<option value="' . $k . '">' . h($k . ' · ' . $n) . '</option>'; ?></select></label>
  <button type="button" id="pant">◀</button><input type="date" id="pdia" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"><button type="button" id="pseg">▶</button>
  <span class="wd" id="pwd"></span>
  <label><?= h(t('Viatge')) ?> <input type="number" id="pvia" value="1" min="1" max="9" style="width:4em"></label>
  <label><?= h(t('Grup Article')) ?> <select id="pgru"><option value=""><?= h(t('Tots')) ?></option><?php foreach ($grups as $k => $v) echo '<option value="' . h((string)$k) . '">' . h($k . ' - ' . $v) . '</option>'; ?></select></label>
 </div>
 <div class="est" id="pest"></div>
 <div class="taula"><table id="ptau"><colgroup><col class="c"><col class="d"><col class="x"><col class="x"><col class="x"><col class="x"><col class="p"><col class="b"></colgroup><thead><tr><th class="n"><?= h(t('Art.')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n" id="thm"><?= h(t('Mitjana 6 mesos')) ?></th><th class="n m2" id="thm2"></th><th class="n m3" id="thm3"></th>
   <th class="n" id="thult"><?= h(t('Últim')) ?></th><th class="n" id="thv"><?= h(t('Devol. 4 dies')) ?></th><th class="n"><?= h(t('Encàrrecs manuals')) ?></th><th class="n"><?= h(t('Proposta')) ?></th><th><?= h(t('Preparat')) ?></th></tr></thead>
   <tbody id="pcos"></tbody><tfoot><tr><td></td><td><?= h(t('Total')) ?></td><td class="n" id="tm"></td><td class="n m2" id="tm2"></td><td class="n m3" id="tm3"></td><td class="n" id="tu"></td><td class="n" id="tv"></td><td class="n" id="te"></td><td class="n" id="tc"></td><td class="n" id="tp"></td></tr></tfoot></table></div>
 <div class="acc"><button type="button" class="ok" id="pok">✔ <?= h(t('Fer previsió / comanda')) ?></button><button type="button" class="fer" id="palb">📄 <?= h(t('Fer albarà')) ?></button><button type="button" class="del" id="pdel" hidden>🗑 <?= h(t('Esborrar la previsió')) ?></button>
  <span class="err" id="perr" role="status"></span></div>
 <dialog id="dvia"><div class="dcap"><h3><?= h(t('Quin viatge?')) ?></h3></div><div class="vs" id="lvia"></div><div class="vs"><button type="button" id="cvia" style="font-size:15px;background:#fff">✖ <?= h(t('Cancel·lar')) ?></button></div></dialog>
</div>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, P = $('prv'), TX = JSON.parse(P.dataset.tx), dades = null, req = 0, tip = 'P';
  // 2.331: botiga, dia, viatge i tipus (P producció per dia · R revenda per setmana)
  var clau = function () { return {tienda: +$('pbot').value, data: $('pdia').value, via: +$('pvia').value || 1, tip: tip}; };
  var nq = function (v) { v = +v || 0; return v ? v.toLocaleString('es-ES', {maximumFractionDigits: 2}) : ''; };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  var dia = function (x) { return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
  var fd = function (s) { return s ? s.substr(8, 2) + '/' + s.substr(5, 2) : ''; };
  try { var s = JSON.parse(localStorage.getItem('erp_prv') || '{}'); if (s.b && $('pbot').querySelector('option[value="' + s.b + '"]')) $('pbot').value = s.b; if (s.g !== undefined) $('pgru').value = s.g; if (s.t === 'R') tip = 'R'; } catch (e) {}
  function wd() { var x = new Date($('pdia').value + 'T12:00:00'); $('pwd').textContent = isNaN(x) ? '' : TX.dies[x.getDay()]; }
  function carrega() {
    wd(); $('perr').textContent = '';
    try { localStorage.setItem('erp_prv', JSON.stringify({b: $('pbot').value, g: $('pgru').value, t: tip}));
    document.querySelectorAll('#ptip button').forEach(function (b) { b.classList.toggle('on', b.dataset.tip === tip); });
    var hh = tip === 'R' ? TX.hR : TX.hP; $('thm').textContent = hh[0]; $('thv').textContent = hh[1]; } catch (e) {}
    var n = ++req;
    fetch('previsio.php?f=calc&tienda=' + $('pbot').value + '&data=' + $('pdia').value + '&via=' + ($('pvia').value || 1) + '&tip=' + tip + '&gru=' + encodeURIComponent($('pgru').value), {credentials: 'same-origin'})
      .then(function (r) { return r.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; }).then(function (j) {
        if (n !== req) return;
        if (j.error) { $('perr').textContent = j.error; $('pcos').innerHTML = ''; return; }
        dades = j; pinta();
      });
  }
  function pinta() {
    var d = dades, doc = d.doc, w = TX.dies[new Date($('pdia').value + 'T12:00:00').getDay()];
    P.classList.toggle('doc', !!doc); $('pdel').hidden = !doc || !!d.bloq; $('pok').hidden = $('palb').hidden = !!d.bloq;
    // 2.509: columnes de mesos (Empresa › Caixa › Proposta de previsió)
    var ms = d.mes || [6], mt = function (m) { return (tip === 'R' ? TX.mitjs : TX.mitj) + ' ' + m + ' ' + TX.mesos; };
    $('ptau').classList.toggle('amb2', ms.length > 1); $('ptau').classList.toggle('amb3', ms.length > 2);
    $('thm').textContent = mt(ms[0]); $('thm2').textContent = ms[1] ? mt(ms[1]) : ''; $('thm3').textContent = ms[2] ? mt(ms[2]) : '';
    $('pest').className = 'est' + (doc ? ' doc' : '');
    $('pest').textContent = (doc ? '🟥 ' + TX.doc + (d.com ? ' ' + d.com.num : '') + (doc.creat ? ' · ' + doc.creat : '') + (doc.usuari ? ' ' + TX.per + ' ' + doc.usuari : '') + (d.bloq ? ' · ' + TX.com + ' ' + TX.alb + ' ' + d.bloq : '')
      : (d.vias && d.vias.length ? TX.altre + ' ' + d.vias.join(', ') + '.' : TX.nou))
      + (tip === 'R' ? '  ·  ' + d.dies + ' ' + TX.setm : '  ·  ' + w + ': ' + d.dies + ' ' + TX.basat + (d.ult ? ' (' + TX.ultim + ' ' + fd(d.ult) + ')' : ''));
    $('thult').textContent = tip === 'R' ? TX.ultset + (d.ult ? ' ' + fd(d.ult) : '') : 'Últim ' + w.toLowerCase() + (d.ult ? ' ' + fd(d.ult) : '');
    if (!d.l.length) { $('pcos').innerHTML = '<tr><td colspan="10" class="mut">' + esc(tip === 'R' ? TX.cap_r : TX.cap) + '</td></tr>'; tot(); return; }
    $('pcos').innerHTML = d.l.map(function (l, i) {
      var c = l.c !== undefined ? l.c : l.p;
      return '<tr' + (l.ok ? ' class="fet"' : '') + '><td class="n">' + l.a + '</td><td>' + esc(l.d) + '</td><td class="n mi">' + nq(l.m) + '</td><td class="n m2">' + nq(l.m2) + '</td><td class="n m3">' + nq(l.m3) + '</td><td class="n">' + nq(l.u) + '</td><td class="n">' + nq(l.v) + '</td><td class="n enc">' + nq(l.e) + '</td>'
        + '<td class="n"><input class="q' + (+c !== +l.p ? ' mod' : '') + '" data-i="' + i + '" inputmode="decimal" value="' + (+c ? String(+c).replace('.', ',') : '') + '" title="Proposta: ' + nq(l.p) + '"' + (d.bloq ? ' disabled' : '') + '>'
        + (+l.pw > 0 ? '<small class="pz" data-i="' + i + '">' + esc(peces(l, c)) + '</small>' : '') + '</td>'
        + '<td><button type="button" class="pb" data-i="' + i + '" title="' + esc(TX.prep) + '">' + (l.ok ? '✔' : '☐') + '</button></td></tr>';
    }).join('');
    tot();
  }
  function val(x) { var v = parseFloat(String(x).replace(',', '.')); return isNaN(v) ? 0 : v; }
  // 2.358 (l'usuari: «si demanem 1 kg, l'article pesa 25 grams: seran 40 unitats, i 40 unitats són 1,25 llaunes»): kg → peces → llaunes
  function peces(l, kg) { kg = val(kg); if (!(+l.pw > 0) || !(kg > 0)) return ''; var u = Math.ceil(Math.round(kg / +l.pw * 1000) / 1000);
    return '= ' + nq(u) + ' u.' + (+l.ec > 0 ? ' · ' + nq(Math.round(u / +l.ec * 100) / 100) + ' ' + (l.en || TX.llau) : ''); }
  function tot() {
    var m = 0, m2 = 0, m3 = 0, u = 0, v = 0, e = 0, c = 0; (dades ? dades.l : []).forEach(function (l) { m += +l.m; m2 += +l.m2 || 0; m3 += +l.m3 || 0; u += +l.u; v += +l.v; e += +l.e || 0; });
    $('te').textContent = nq(e);
    document.querySelectorAll('#pcos input.q').forEach(function (q) { c += val(q.value); });
    var ls = dades ? dades.l : [], fets = ls.filter(function (l) { return l.ok; }).length; $('tp').textContent = ls.length ? fets + '/' + ls.length : '';
    $('tm').textContent = nq(m); $('tm2').textContent = nq(m2); $('tm3').textContent = nq(m3); $('tu').textContent = nq(u); $('tv').textContent = nq(v); $('tc').textContent = nq(c);
  }
  $('pcos').addEventListener('input', function (e) {
    var q = e.target.closest('input.q'); if (!q) return;
    var l = dades.l[+q.dataset.i]; q.classList.toggle('mod', val(q.value) !== +l.p); tot();
    var pz = q.parentNode.querySelector('small.pz'); if (pz) pz.textContent = peces(l, q.value);
  });
  $('pcos').addEventListener('click', function (e) {                    // 2.328: preparat → la línia en verd
    var b = e.target.closest('button.pb'); if (!b) return;
    var l = dades.l[+b.dataset.i]; l.ok = l.ok ? 0 : 1;
    b.closest('tr').classList.toggle('fet', !!l.ok); b.textContent = l.ok ? '✔' : '☐'; tot();
    envia('prep', Object.assign(clau(), {a: l.a, ok: l.ok})).then(function (j) { if (j.error) $('perr').textContent = j.error; });
  });
  $('pcos').addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
    var qs = [].slice.call(document.querySelectorAll('#pcos input.q')), i = qs.indexOf(e.target); if (i < 0) return;
    e.preventDefault(); var nx = qs[i + (e.key === 'ArrowUp' ? -1 : 1)]; if (nx) { nx.focus(); nx.select(); }
  });
  function envia(f, cos) {
    return fetch('previsio.php?f=' + f, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', 'X-CSRF': P.dataset.csrf}, body: JSON.stringify(cos)})
      .then(function (r) { return r.json(); }).catch(function (e) { return {error: /contra/.test(e && e.message || '') ? e.message : 'Sense connexió amb el servidor.'}; });   // sense contrasenya no s'esborra
  }
  // 2.528 (l'usuari: «previsió = comanda»): un sol pas. tp 'C' = previsió / comanda · 'A' = i la passa a albarà. El viatge només es demana si és nova.
  function fer(tp) {
    if (!dades) return;
    var ls = []; document.querySelectorAll('#pcos input.q').forEach(function (q) { var l = dades.l[+q.dataset.i]; ls.push({a: l.a, d: l.d, m: l.m, u: l.u, v: l.v, e: l.e, p: l.p, c: val(q.value), ok: l.ok ? 1 : 0}); });
    if (tp === 'A' && !confirm(TX.qA)) return;
    if (dades.com) { desa(ls, tp, 0); return; }
    // 2.331 (l'usuari: «quan generem la proposta també hauríem de demanar el viatge»)
    var lv = ''; for (var v = 1; v <= 6; v++) lv += '<button type="button" data-v="' + v + '"' + (v === (+$('pvia').value || 1) ? ' class="on"' : '') + '>' + v + '</button>';
    $('lvia').innerHTML = lv; $('dvia').showModal();
    $('lvia').onclick = function (e) {
      var b = e.target.closest('[data-v]'); if (!b) return; $('dvia').close(); $('pvia').value = b.dataset.v; desa(ls, tp, 1);
    };
  }
  $('cvia').onclick = function () { $('dvia').close(); };
  function desa(ls, tp, nou) {
    $('pok').disabled = $('palb').disabled = true; $('perr').textContent = '';
    envia('desar', Object.assign(clau(), {l: ls, doc: tp, nou: nou})).then(function (j) {
      $('pok').disabled = $('palb').disabled = false;
      if (j.error) { $('perr').textContent = j.error; return; }
      carrega(); setTimeout(function () { $('perr').textContent = '✔ ' + TX.fet + ' ' + j.doc; }, 300);
    });
  }
  $('pok').onclick = function () { fer('C'); }; $('palb').onclick = function () { fer('A'); };
  $('pdel').onclick = function () {
    if (!confirm(TX.segur)) return;
    envia('esborrar', clau()).then(function (j) { if (j.error) { $('perr').textContent = j.error; return; } carrega(); });
  };
  var mou = function (n) { var x = new Date($('pdia').value + 'T12:00:00'); if (isNaN(x)) x = new Date(); x.setDate(x.getDate() + n); $('pdia').value = dia(x); carrega(); };
  $('pant').onclick = function () { mou(-1); }; $('pseg').onclick = function () { mou(1); };
  ['pbot', 'pdia', 'pvia', 'pgru'].forEach(function (i) { $(i).onchange = carrega; });
  if ($('pref')) $('pref').onclick = carrega;
  $('ptip').onclick = function (e) { var b = e.target.closest('[data-tip]'); if (!b) return; tip = b.dataset.tip; carrega(); };
  if ($('pinfb')) $('pinfb').onclick = function (e) { e.preventDefault(); $('pinf').classList.toggle('on'); };
  carrega();
})();
</script>
<?php finestra_fi(); foot();
