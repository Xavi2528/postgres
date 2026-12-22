<?php
// Botigues Caixa > Encàrrecs Botigues: es tria la botiga i el dia d'entrega; surten els encàrrecs (t71enc/t71encl del tpvweb a la base de l'empresa,
// sempre filtrant per tienda) amb les seves línies i notes (tpw_encnotes, a la base de vistes <base>_tpv).
// ANUL·LAR amb les MATEIXES condicions que la caixa del tpvweb (decidit 19/11/2026):
//   - només un encàrrec pendent (no servit);
//   - amb diners a compte NO es pot anul·lar: primer es tornen a la botiga amb MOVIMENT (sortida) posant el nº d'encàrrec;
//   - només un administrador: treballador de la botiga amb el permís nº 40 del TPV (ANUL·LAR ENCÀRRECS, 2.849) o el 30 (encarregada) o la llave mestra.
// Pantalla nova (a FACWIN no existia).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/encarrecs.php';   // botigues_enc(), taula_notes() (també els fa servir encarrecs_display.php)
require_once __DIR__ . '/inc/enc_hores.php';   // 2.577: enc_v2_desa()
$api = isset($_GET['f']);
require_login($api);

if ($api) {
    try {
        $tda = (int)($_GET['tienda'] ?? 0);
        // 2.428 (l'usuari: «el llistat d'encàrrecs per web: per data o tots per pantalla»): botiga 0 = totes, data «tots» = tots els dies
        if ($_GET['f'] === 'dia') {
            $bs = $tda === 0 ? array_keys(botigues_enc()) : [$tda];
            if (!$bs || ($tda !== 0 && !isset(botigues_enc()[$tda]))) json_out(['error' => t('Aquesta botiga no té dades.')]);
            $f = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['data'] ?? '')) ? (string)$_GET['data'] : date('Y-m-d');
            // 2.817 (l'usuari: «per fer llistat d'encàrrecs és de data a data, el lletrero tots no serveix»): de $f a $f2
            $f2 = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['fin'] ?? '')) ? max($f, (string)$_GET['fin']) : $f; $tots = $f2 !== $f;
            $w = 'e.tienda IN (' . implode(',', array_fill(0, count($bs), '?')) . ')' . ' AND e.tpv_fec BETWEEN ? AND ?';
            // 2.816 (l'usuari: «els encàrrecs dels Amics, quan busques tots, no em surten»): amb més d'un dia el filtre es fa a la consulta, abans del tall de 3000
            if ($tots) $w .= ['pen' => " AND COALESCE(e.tpv_tic,'') = ''", 'ser' => " AND COALESCE(e.tpv_tic,'') <> ''", 'web' => " AND e.tpv_win = 'WEB'", 'ami' => " AND e.tpv_win = 'OBS'",
                              'pla' => " AND e.tpv_dia = 'SI' AND COALESCE(e.tpv_win,'') NOT IN ('WEB','OBS')",
                              'man' => " AND COALESCE(e.tpv_dia,'') <> 'SI' AND COALESCE(e.tpv_win,'') NOT IN ('WEB','OBS')"][(string)($_GET['fl'] ?? '')] ?? '';
            $l = q("SELECT e.tienda tda, e.tpv_fec f, e.`any` y, e.tpv_doc doc, e.tpv_hor h, e.tpv_nomc n, e.tpv_tel tel, e.tpv_cli cli, COALESCE(e.tpv_tot,0) t, COALESCE(e.tpv_efe,0) efe, e.tpv_nom caj,
                           (CASE WHEN e.tpv_dia = 'SI' THEN 1 ELSE 0 END) pl, (CASE WHEN e.tpv_win = 'WEB' THEN 1 ELSE 0 END) wb, (CASE WHEN e.tpv_win = 'OBS' THEN 1 ELSE 0 END) ob,(CASE WHEN COALESCE(e.tpv_tic,'') <> '' THEN 1 ELSE 0 END) ser
                    FROM t71enc e WHERE $w ORDER BY " . 'e.tpv_fec, ' . 'e.tpv_hor IS NULL, e.tpv_hor, e.tienda, e.tpv_nomc, e.tpv_doc' . ($tots ? ' LIMIT 3000' : ''), array_merge($bs, [$f, $f2]));
            json_out(['ok' => 1, 'data' => $f, 'fin' => $f2, 'tall' => $tots && count($l) >= 3000 ? 1 : 0, 'l' => $l]);
        }
        if (!isset(botigues_enc()[$tda])) json_out(['error' => t('Aquesta botiga no té dades.')]);
        if ($_GET['f'] === 'lin') {
            $y = (int)($_GET['any'] ?? 0); $d = (int)($_GET['doc'] ?? 0);
            $e = q1('SELECT tpv_des1, tpv_des2, tpv_des3, tpv_des4, tpv_des5, tpv_des6, tpv_des7, tpv_des8, tpv_des9, tpv_des10, tpv_des11, tpv_des12, tpv_per FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', [$tda, $y, $d]);
            $ls = q('SELECT tpv_num num, tpv_des d, tpv_can c, tpv_pre p, tpv_imp i FROM t71encl WHERE tienda = ? AND `any` = ? AND tpv_doc = ? ORDER BY tpv_num', [$tda, $y, $d]);
            $nt = [];
            try { foreach (q('SELECT tpv_num, nota FROM ' . taula_notes() . ' WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', [$tda, $y, $d]) as $r) $nt[(int)$r['tpv_num']] = (string)$r['nota']; } catch (Throwable $x) {}
            foreach ($ls as $i => &$l) $l['nota'] = $nt[$i + 1] ?? ''; unset($l);   // el tpvweb numera les línies 1, 2, 3... en desar
            $txt = []; if ($e) for ($i = 1; $i <= 12; $i++) if (trim((string)$e['tpv_des' . $i]) !== '') $txt[] = (string)$e['tpv_des' . $i];
            json_out(['ok' => 1, 'ls' => $ls, 'txt' => $txt, 'per' => $e['tpv_per'] ?? null]);
        }
        if ($_GET['f'] === 'anular' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $y = (int)($_POST['any'] ?? 0); $d = (int)($_POST['doc'] ?? 0); $cla = trim((string)($_POST['clave'] ?? ''));
            $e = q1('SELECT tpv_efe, tpv_tic FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', [$tda, $y, $d]);
            if (!$e) json_out(['error' => t("No existeix aquest encàrrec.")]);
            if (trim((string)$e['tpv_tic']) !== '') json_out(['error' => t("Aquest encàrrec ja està servit.")]);
            if ((float)$e['tpv_efe'] > 0) json_out(['error' => t("Aquest encàrrec té diners a compte: no es pot anul·lar. Cal tornar-los a la botiga amb MOVIMENT (sortida) posant el nº d'encàrrec.")]);
            if ($cla === '') json_out(['error' => t("Només un administrador pot anul·lar encàrrecs: cal el seu codi.")]);
            if (freno_bloqueado('cod') && !es_maestra($cla)) json_out(['error' => t('Massa intents. Espera 15 minuts o escriu la llave mestra.')]);
            $adm = es_maestra($cla);
            if (!$adm) foreach (q("SELECT g_cla, g_acc FROM t13tra WHERE tienda = ? AND g_baja IS NULL AND COALESCE(g_cla,'') <> ''", [$tda]) as $t)
                if (seg_clau_igual((string)$t['g_cla'], $cla) && (substr((string)$t['g_acc'], 39, 1) === 'S' || substr((string)$t['g_acc'], 29, 1) === 'S')) { $adm = true; break; }
            if (!$adm) { freno_fallo('cod'); usleep(700000); json_out(['error' => t("Codi incorrecte o sense permís per anul·lar encàrrecs.")]); }
            freno_ok('cod');
            $pdo = db(); $pdo->beginTransaction();
            try {
                try { ex('DELETE FROM ' . taula_notes() . ' WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', [$tda, $y, $d]); } catch (Throwable $x) {}   // sense taula de notes: res
                ex('DELETE FROM t71encl WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', [$tda, $y, $d]);
                ex('DELETE FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', [$tda, $y, $d]);
                $pdo->commit();
            } catch (Throwable $x) { $pdo->rollBack(); throw $x; }
            json_out(['ok' => 1, 'avis' => enc_v2_desa($tda, $y, $d, date('Y-m-d'), [], null)['avis']]);   // 2.577: fora del viatge 2
        }
        json_out(['error' => 'f?']);
    } catch (Throwable $e) { error_log('erpweb encarrecs: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()]); }
}

$bots = botigues_enc();
$TX = ['cap' => t('Cap encàrrec aquest dia.'), 'tria' => t('Tria un encàrrec de la llista.'), 'Servit' => t('Servit'), 'Pendent' => t('Pendent'), 'Plantilla' => t('de plantilla'),
       'Article' => t('Article'), 'Quant' => t('Quantitat'), 'Preu' => t('Preu'), 'Import' => t('Import'), 'Total' => t('Total'), 'Acompte' => t('A compte'), 'Saldo' => t('Falta per pagar'),
       'Tel' => t('Telèfon'), 'Pers' => t('Persones'), 'Caixer' => t('Caixer/a'), 'Textos' => t('Textos'), 'Anular' => t('Anul·lar encàrrec'),
       'segur' => t("Anul·lar l'encàrrec nº"), 'codi' => t("Només un ADMINISTRADOR pot anul·lar encàrrecs.\nCodi de l'administrador:"), 'anulat' => t('Encàrrec anul·lat.'),
       'noacu' => t("Té diners a compte: no es pot anul·lar. Cal tornar-los a la botiga amb MOVIMENT (sortida) posant el nº d'encàrrec."), 'noser' => t('Ja està servit: no es pot anul·lar.')];
head('Encàrrecs Botigues');
finestra('Encàrrecs Botigues', 'tresoreria', [['refrescar', 'Refrescar', 'id:bref'], '|', ['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.encb{display:flex;flex-direction:column;gap:8px;flex:1;min-height:0}
.encb .dbar{display:flex;flex-wrap:wrap;align-items:center;gap:6px}
.encb .dbots button{padding:6px 14px;font-size:15px;font-weight:600;border:1px solid #9fb3d6;background:#fff;color:#1d3f73;border-radius:4px;cursor:pointer}
.encb .dbots button.on{background:#1d56a5;color:#fff;border-color:#1d56a5}
.encb .ddata{display:flex;align-items:center;gap:4px;margin-left:auto}
.encb .ddata input{font-size:15px;padding:3px 6px}.encb .ddata button{font-size:15px;padding:3px 10px;cursor:pointer}
.encb .ddata label{display:flex;align-items:center;gap:4px;font-weight:600}
.encb .lle{display:inline-block;min-width:18px;text-align:center;color:#000;border-radius:5px;font-size:12px;font-weight:800;margin-right:5px;background:#ffd27a}.encb .lle.W{background:#a8d4ff}.encb .lle.P{background:#d9b8f0}.encb .lle.A{background:#ffb3c7}
.encb .dcols{flex:1;min-height:0;display:grid;grid-template-columns:minmax(420px,1fr) minmax(340px,1fr);gap:8px}
.encb .dcol{min-height:0;display:flex;flex-direction:column;gap:6px}
.encb .dcol h3{margin:0;font-size:14px;color:#1d3f73;display:flex;gap:8px}.encb .dcol h3 b{margin-left:auto}
.encb .rej{flex:1;max-height:none;min-height:200px}.encb .rej:focus{outline:2px solid #1d56a5}
.encb .rej tr.tenc{cursor:pointer}   /* no «clic»: erp.js porta les files .clic a data-url */
.encb .rej tr.ser td{color:#2e7d32}.encb .rej tr.pl td.cvl{border-left:4px solid #9c27b0}.encb .rej tr.wb td.cvl{border-left:4px solid #0057b8}.encb .rej tr.ob td.cvl{border-left:4px solid #c96a00}.mwb{display:inline-block;background:#d6e9ff;color:#000;border:1px solid #0057b8;border-radius:6px;padding:0 4px;font-size:11px;font-weight:800;margin-right:4px}
.encb .det{border:1px solid #9fb3d6;background:#fff;border-radius:4px;padding:8px;flex:1;min-height:200px;overflow:auto}
.encb .det .cap{display:grid;grid-template-columns:auto 1fr;gap:2px 10px;margin-bottom:8px}.encb .det .cap span{color:#666}
.encb .det table{width:100%;border-collapse:collapse}.encb .det th{text-align:left;border-bottom:1px solid #9fb3d6;padding:3px}
.encb .det td{padding:3px;border-bottom:1px dotted #ddd}.encb .det .n{text-align:right;font-variant-numeric:tabular-nums}
.encb .det .nota{color:#7a00c0;font-weight:700;font-size:12px}
.encb .det tfoot td{font-weight:700;border-bottom:0}.encb .det tfoot tr:first-child td{border-top:2px solid #1d56a5}
.encb .det .txt{margin-top:8px;padding:6px;background:#fffbe6;border:1px solid #e6d58a;border-radius:4px;font-size:13px}
.encb .det .acc{margin-top:10px;display:flex;gap:8px;align-items:center}
.encb .det .acc button{padding:6px 14px;font-weight:700;cursor:pointer;background:#b3261e;color:#fff;border:0;border-radius:4px}
.encb .det .acc button:disabled{background:#bbb;cursor:not-allowed}
.encb .dfilt{flex:1 0 100%;display:flex;justify-content:flex-end;gap:4px}
.encb .dfilt button{font-size:14px;padding:4px 12px;font-weight:600;border:1px solid #9fb3d6;background:#fff;color:#000;border-radius:4px;cursor:pointer}
.encb .dfilt button.on{background:#dbe7fb;border-color:#1d56a5}
.encb.vdia .rej tr td.cbot.cvl,.encb.vdia .rej tr td.n.cvl,.encb.vbot .rej tr td.n.cvl{border-left:0}   /* la ratlla de color, només a la primera columna que es veu */
.encb:not(.vdia) .cdia,.encb:not(.vbot) .cbot{display:none}.encb .rej td.cdia,.encb .rej td.n{white-space:nowrap}
@media (max-width:900px){.encb .dcols{grid-template-columns:1fr}}</style>
<div class="encb" id="encb" data-tx="<?= h(json_encode($TX, JSON_UNESCAPED_UNICODE)) ?>" data-csrf="<?= h(csrf()) ?>">
 <div class="dbar">
  <div class="dbots" id="dbots"><?php foreach ($bots as $k => $n) echo '<button type="button" data-t="' . $k . '">' . h($k . ' · ' . $n) . '</button> ';
   if (count($bots) > 1) echo '<button type="button" data-t="0">🏪 ' . h(t('Totes')) . '</button>';
   if (!$bots) echo '<span class="err">' . h(t('Cap botiga té dades de Caixa en aquesta base.')) . '</span>'; ?></div>
  <div class="ddata"><button type="button" id="dant" title="<?= h(t('Dia anterior')) ?>">◀</button><label><?= h(t('De')) ?><input type="date" id="ddia" value="<?= date('Y-m-d') ?>"></label><label><?= h(t('a')) ?><input type="date" id="dfi" value="<?= date('Y-m-d') ?>"></label><button type="button" id="dseg" title="<?= h(t('Dia següent')) ?>">▶</button><button type="button" id="dav"><?= h(t('Avui')) ?></button></div>
  <?php // 2.323 (l'usuari): a sota la data, Tots / Pendents / Servits / Manuals ?>
  <div class="dfilt" id="dfilt"><button type="button" data-fl="tots" class="on">📋 <?= h(t('Tots')) ?></button><button type="button" data-fl="pen">⏳ <?= h(t('Pendents')) ?></button><button type="button" data-fl="ser">✔ <?= h(t('Servits')) ?></button><button type="button" data-fl="man"><span class="lle M">M</span><?= h(t('Manuals')) ?></button><button type="button" data-fl="web"><span class="lle W">W</span>WEB</button><button type="button" data-fl="pla"><span class="lle P">P</span><?= h(t('Plantilla')) ?></button><button type="button" data-fl="ami" title="Obsequis dels Amics (Marketing)"><span class="lle A">A</span>Amics</button>
   <?php // 2.405 (l'usuari: «ha d'haver-hi un llistat amb les condicions entre dates, per botigues i si són normal, plantilla o web, no recollits») ?>
   <button type="button" id="bllc" style="margin-left:14px">🖨 <?= h(t('Llistat amb condicions')) ?></button><button type="button" onclick="location='diada_llistat.php'">🥐 <?= h(t('Articles de la diada')) ?></button><button type="button" onclick="try{sessionStorage.setItem('pest:'+location.pathname.replace('encarrecs.php','botiga_web.php'),'bwp2')}catch(e){}location='botiga_web.php'">🗑 <?= h(t('Esborrar els web')) ?></button><?php $enlW = ''; try { $enlW = (string)(q1("SELECT valor FROM web_conf WHERE clau = 'enl_web'")['valor'] ?? ''); } catch (Throwable $enlX) {} if ($enlW !== ''): ?><button type="button" onclick="location='enllac_enc.php'">🔗 <?= h($enlW) ?></button><?php endif; ?></div>
 </div>
 <div class="dcols">
  <div class="dcol"><h3><?= h(t('Encàrrecs')) ?> <b id="dnenc"></b></h3>
   <div class="rej" id="dllista" tabindex="0"><table><thead><tr><th class="cdia"><?= h(t('Dia')) ?></th><th class="cbot"><?= h(t('Botiga')) ?></th><th class="n"><?= h(t('Núm.')) ?></th><th><?= h(t('Hora')) ?></th><th><?= h(t('Client')) ?></th><th><?= h(t('Telèfon')) ?></th><th class="n"><?= h(t('Total')) ?></th><th class="n"><?= h(t('A compte')) ?></th><th><?= h(t('Estat')) ?></th></tr></thead><tbody id="dencs"></tbody></table></div></div>
  <div class="dcol"><h3><?= h(t('Encàrrec')) ?> <b id="dnum"></b></h3><div class="det" id="ddet"></div></div>
 </div>
 <p class="err" id="derr" role="status"></p>
</div>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, TX = JSON.parse($('encb').dataset.tx), CSRF = $('encb').dataset.csrf;
  var tda = null, encs = [], sel = -1, req = 0, reqL = 0, obrir = 0, totsDies = false;   // totsDies: més d'un dia (de … a …)
  var lletra = function (e) { return +e.wb ? 'W' : +e.ob ? 'A' : +e.pl ? 'P' : 'M'; };   // 2.817 (l'usuari: «ha de tenir una lletra davant»)
  var NB = {}; document.querySelectorAll('#dbots button[data-t]').forEach(function (b) { NB[b.dataset.t] = b.textContent; });
  var dm = function (f) { f = String(f || ''); return f.length >= 10 ? f.slice(8, 10) + '/' + f.slice(5, 7) + '/' + f.slice(2, 4) : f; };
  function marcaTots() { if (!$('dfi').value || $('dfi').value < $('ddia').value) $('dfi').value = $('ddia').value; totsDies = $('dfi').value !== $('ddia').value; $('encb').classList.toggle('vdia', totsDies); }
  var avui = function (x) { x = x || new Date(); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
  var eu = function (v) { return (+v || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  function get(qs) { return fetch('encarrecs.php?' + qs, {credentials: 'same-origin'}).then(function (r) { return r.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; }); }
  function carrega() {
    if (tda === null) return;
    var n = ++req; $('derr').textContent = '';
    try { localStorage.setItem('erp_encb_t', tda); } catch (e) {}
    $('encb').classList.toggle('vbot', tda === 0);
    get('f=dia&tienda=' + tda + '&data=' + encodeURIComponent($('ddia').value) + '&fin=' + encodeURIComponent($('dfi').value) + '&fl=' + encodeURIComponent(fl)).then(function (j) {
      if (n !== req) return;
      if (j.error) { $('derr').textContent = j.error; return; }
      if (+j.tall) $('derr').textContent = 'Només es veuen els 3.000 primers encàrrecs: tria menys dies, una botiga o un filtre.';
      tots = j.l; encs = filtra();
      // 2.427: obert des de l'avís d'encàrrec web (?t=&d=&doc=): es tria aquest encàrrec (si el filtre l'amaga, es posa «Tots»)
      if (obrir) { var k = encs.findIndex(function (e) { return +e.doc === obrir; });
        if (k < 0 && fl !== 'tots') { fl = 'tots'; marcaFl(); if (totsDies) { carrega(); return; } encs = filtra(); k = encs.findIndex(function (e) { return +e.doc === obrir; }); }
        if (k >= 0) sel = k; obrir = 0; }
      pinta();
      if (encs.length) tria(Math.max(0, Math.min(sel, encs.length - 1))); else { sel = -1; $('ddet').innerHTML = '<p class="mut">' + esc(TX.cap) + '</p>'; $('dnum').textContent = ''; }
    });
  }
  // filtre: tots / pendents (no servits) / servits / manuals (fets a la caixa, no de plantilla)
  var tots = [], fl = 'tots';
  try { fl = localStorage.getItem('erp_encb_fl') || 'tots'; } catch (e) {}
  function filtra() { return tots.filter(function (e) { return fl === 'pen' ? !+e.ser : fl === 'ser' ? !!+e.ser : fl === 'man' ? !+e.pl && !+e.wb && !+e.ob : fl === 'web' ? !!+e.wb : fl === 'pla' ? !!+e.pl && !+e.wb && !+e.ob : fl === 'ami' ? !!+e.ob : true; }); }
  // 2.405: llistat amb condicions (dates, botigues, tipus, no recollits) → encarrecs_llistat.php, a partir del dia que es veu
  $('bllc').onclick = function () { var d = $('ddia').value, f = $('dfi').value, tp = {man: 'n', pla: 'p', web: 'w', ami: 'a'}[fl] || '';
    location = 'encarrecs_llistat.php?d=' + encodeURIComponent(d) + '&fin=' + encodeURIComponent(f) + (tp ? '&tip=' + tp : '') + (tda ? '&bot=' + tda : ''); };
  function marcaFl() { document.querySelectorAll('#dfilt button').forEach(function (b) { b.classList.toggle('on', b.dataset.fl === fl); }); }
  marcaFl();
  $('dfilt').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-fl]'); if (!b) return; fl = b.dataset.fl; marcaFl();
    try { localStorage.setItem('erp_encb_fl', fl); } catch (e) {}
    if (totsDies) { sel = 0; carrega(); return; }
    encs = filtra(); sel = -1; pinta();
    if (encs.length) tria(0); else { $('ddet').innerHTML = '<p class="mut">' + esc(TX.cap) + '</p>'; $('dnum').textContent = ''; } });
  function pinta() {
    var tot = 0;
    $('dencs').innerHTML = encs.map(function (e, i) {
      tot += +e.t;
      return '<tr class="tenc' + (+e.ser ? ' ser' : '') + (+e.pl ? ' pl' : '') + (+e.wb ? ' wb' : '') + (+e.ob ? ' ob' : '') + '" data-i="' + i + '"' + (+e.pl ? ' title="' + esc(TX.Plantilla) + '"' : '') + '><td class="cdia cvl">' + esc(dm(e.f)) + '</td><td class="cbot cvl">' + esc(e.tda) + '</td><td class="n cvl">' + '<span class="lle ' + lletra(e) + '">' + lletra(e) + '</span>' + e.y + '-' + e.doc + '</td><td>' + esc(e.h || '') + '</td><td>' + esc(e.n || '') + '</td><td>' + esc(e.tel || '') + '</td><td class="n">' + eu(e.t) + '</td><td class="n">' + (+e.efe > 0 ? eu(e.efe) : '') + '</td><td>' + esc(+e.ser ? TX.Servit : TX.Pendent) + '</td></tr>';
    }).join('') || '<tr><td colspan="9" class="mut">' + esc(TX.cap) + '</td></tr>';
    $('dnenc').textContent = encs.length ? encs.length + ' · ' + eu(tot) + ' €' : '';
  }
  function tria(i) {
    if (i < 0 || i >= encs.length) return;
    sel = i; var e = encs[i];
    document.querySelectorAll('#dencs tr.on').forEach(function (r) { r.classList.remove('on'); });
    var tr = document.querySelector('#dencs tr[data-i="' + i + '"]'); if (tr) { tr.classList.add('on'); tr.scrollIntoView({block: 'nearest'}); }
    $('dnum').textContent = 'Nº ' + lletra(e) + ' ' + e.y + '-' + e.doc + ' · ' + dm(e.f) + (e.h ? ' ' + e.h : '') + (tda === 0 ? ' · ' + (NB[e.tda] || e.tda) : '');
    var n = ++reqL;
    get('f=lin&tienda=' + e.tda + '&any=' + e.y + '&doc=' + e.doc).then(function (j) {
      if (n !== reqL) return;
      if (j.error) { $('ddet').innerHTML = '<p class="err">' + esc(j.error) + '</p>'; return; }
      var h = '<div class="cap"><span>' + esc(TX.Tel) + '</span><b>' + esc(e.tel || '—') + '</b><span>' + esc(TX.Caixer) + '</span><b>' + esc(e.caj || '') + '</b>'
        + (+j.per ? '<span>' + esc(TX.Pers) + '</span><b>' + (+j.per) + '</b>' : '') + '</div>';
      h += '<table><thead><tr><th>' + esc(TX.Article) + '</th><th class="n">' + esc(TX.Quant) + '</th><th class="n">' + esc(TX.Preu) + '</th><th class="n">' + esc(TX.Import) + '</th></tr></thead><tbody>';
      j.ls.forEach(function (l) { h += '<tr><td>' + esc(l.d) + (l.nota ? '<br><span class="nota">✎ ' + esc(l.nota) + '</span>' : '') + '</td><td class="n">' + (+l.c).toLocaleString('es-ES', {maximumFractionDigits: 3}) + '</td><td class="n">' + eu(l.p) + '</td><td class="n">' + eu(l.i) + '</td></tr>'; });
      h += '</tbody><tfoot><tr><td colspan="3">' + esc(TX.Total) + '</td><td class="n">' + eu(e.t) + ' €</td></tr>';
      if (+e.efe > 0) h += '<tr><td colspan="3">' + esc(TX.Acompte) + '</td><td class="n">' + eu(e.efe) + ' €</td></tr><tr><td colspan="3">' + esc(TX.Saldo) + '</td><td class="n">' + eu(e.t - e.efe) + ' €</td></tr>';
      h += '</tfoot></table>';
      if (j.txt.length) h += '<div class="txt"><b>' + esc(TX.Textos) + '</b><br>' + j.txt.map(esc).join('<br>') + '</div>';
      var motiu = +e.ser ? TX.noser : (+e.efe > 0 ? TX.noacu : '');
      h += '<div class="acc"><button type="button" id="banul"' + (motiu ? ' disabled' : '') + '>🗑 ' + esc(TX.Anular) + '</button>' + (motiu ? '<small class="mut">' + esc(motiu) + '</small>' : '') + '</div>';
      $('ddet').innerHTML = h;
      if (!motiu) $('banul').onclick = function () { anula(e); };
    });
  }
  function anula(e) {
    if (!confirm(TX.segur + ' ' + e.y + '-' + e.doc + ' (' + (e.n || '') + ')?')) return;
    var cla = (prompt(TX.codi) || '').trim(); if (!cla) return;
    var b = new URLSearchParams({csrf: CSRF, any: e.y, doc: e.doc, clave: cla});
    fetch('encarrecs.php?f=anular&tienda=' + e.tda, {method: 'POST', credentials: 'same-origin', body: b}).then(function (r) { return r.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; })
      .then(function (j) { if (j.error) { $('derr').textContent = j.error; return; } $('derr').textContent = TX.anulat + (j.avis ? ' ' + j.avis + '.' : ''); carrega(); });
  }
  $('dbots').onclick = function (e) {
    var b = e.target.closest('[data-t]'); if (!b) return;
    document.querySelectorAll('#dbots button').forEach(function (x) { x.classList.toggle('on', x === b); });
    tda = +b.dataset.t; sel = 0; carrega(); $('dllista').focus();
  };
  $('dencs').onclick = function (e) { var r = e.target.closest('[data-i]'); if (r) { tria(+r.dataset.i); $('dllista').focus(); } };
  $('dllista').onkeydown = function (e) {
    var k = {ArrowDown: 1, ArrowUp: -1, PageDown: 10, PageUp: -10}[e.key];
    if (!k || !encs.length) return; e.preventDefault();
    tria(Math.max(0, Math.min(encs.length - 1, (sel < 0 ? 0 : sel) + k)));
  };
  // ◀ ▶ i Avui: un sol dia; «De … a …»: tots els dies d'entremig
  var mouDia = function (d) { var x = new Date($('ddia').value + 'T12:00:00'); if (isNaN(x)) x = new Date(); x.setDate(x.getDate() + d); $('ddia').value = $('dfi').value = avui(x); marcaTots(); sel = 0; carrega(); };
  $('dant').onclick = function () { mouDia(-1); }; $('dseg').onclick = function () { mouDia(1); };
  $('dav').onclick = function () { $('ddia').value = $('dfi').value = avui(); marcaTots(); sel = 0; carrega(); };
  $('ddia').onchange = function () { if (!$('ddia').value) return; if (!totsDies) $('dfi').value = $('ddia').value; marcaTots(); sel = 0; carrega(); };
  $('dfi').onchange = function () { if (!$('ddia').value) return; marcaTots(); sel = 0; carrega(); };
  marcaTots();
  if ($('bref')) $('bref').onclick = carrega;
  var ult = null; try { ult = localStorage.getItem('erp_encb_t'); } catch (e) {}
  var P = new URLSearchParams(location.search); obrir = +P.get('doc') || 0;
  if (+P.get('t')) ult = +P.get('t');
  if (/^\d{4}-\d{2}-\d{2}$/.test(P.get('d') || '')) { $('ddia').value = $('dfi').value = P.get('d'); marcaTots(); }
  var b0 = document.querySelector('#dbots button[data-t="' + ult + '"]') || document.querySelector('#dbots button[data-t]');
  if (b0) b0.click();
})();
</script>
<?php finestra_fi(); foot();
