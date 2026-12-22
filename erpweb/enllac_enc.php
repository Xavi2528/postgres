<?php
// ENCÀRRECS DE L'ALTRA WEB (ERP 2.881, 21/12/2026). L'usuari: «cangirabent solo consulta los encargos» (de riera.fleca360.com).
// Llista de dia a dia dels encàrrecs de l'altra empresa per l'enllaç (inc/enllac.php, Botiga web › Utilitats › Més opcions); tocant-ne
// un surten les seves línies. NOMÉS CONSULTA.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/botigaweb.php';
require __DIR__ . '/inc/enllac.php';
$api = isset($_GET['f']);
require_login($api);
if (in_array('encarrecs.php', (array)($_SESSION['nega'] ?? []), true)) { if ($api) json_out(['error' => 'Sense permís.'], 403); http_response_code(403); exit('Sense permís.'); }   // el mateix permís que Encàrrecs Botigues
bw_taules(); $c = bw_conf();
if ($api) {
    if ($c['enl_web'] === '') json_out(['error' => t("No hi ha cap enllaç: posa'l a Botiga web › Utilitats › Més opcions.")]);
    if ($_GET['f'] === 'llista') json_out(enl_crida($c['enl_web'], $c['enl_clau'], ['acc' => 'llista', 'd1' => (string)($_GET['d1'] ?? ''), 'd2' => (string)($_GET['d2'] ?? '')]));
    if ($_GET['f'] === 'lin') json_out(enl_crida($c['enl_web'], $c['enl_clau'], ['acc' => 'lin', 'tienda' => (int)($_GET['tienda'] ?? 0), 'any' => (int)($_GET['any'] ?? 0), 'doc' => (int)($_GET['doc'] ?? 0)]));
    json_out(['error' => 'Acció no vàlida.']);
}
head("Encàrrecs de l'altra web");
finestra("Encàrrecs de l'altra web", 'tresoreria', [['refrescar', 'Refrescar', 'id:xref'], '|', ['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
 .xe{max-width:1000px} .xe table{width:100%;border-collapse:collapse} .xe th,.xe td{padding:5px 7px;border-bottom:1px solid #ddd;text-align:left;vertical-align:top}
 .xe tr.e{cursor:pointer} .xe tr.e:hover{background:#fff6d8} .xe tr.ser{color:#777} .xe .n{text-align:right;white-space:nowrap}
 .xe .mwb{background:#2e7d32;color:#fff;border-radius:4px;padding:0 5px;font-size:12px;margin-right:4px} .xe tr.det td{background:#fafafa}
 .xe .dia td{background:#eef3fb;font-weight:700}
</style>
<div class="xe">
 <?php if ($c['enl_web'] === ''): ?>
  <p>No hi ha cap enllaç amb una altra web. Posa'l a <a href="botiga_web.php">Botiga web</a> › Utilitats › Més opcions › 🔗 Enllaç amb l'altra web.</p>
 <?php else: ?>
  <p>🔗 <b><?= h($c['enl_web']) ?></b> <span class="mut" id="xemp"></span> · Només es consulta.</p>
  <p><label>Del dia <input type="date" id="xd1" value="<?= date('Y-m-d') ?>"></label> <label>al dia <input type="date" id="xd2" value="<?= date('Y-m-d', strtotime('+7 days')) ?>"></label>
   <label><input type="checkbox" id="xpen" checked> Només pendents</label> <button type="button" class="bt" id="xveure">Veure</button></p>
  <div id="xres"><p class="mut">Carregant…</p></div>
 <?php endif; ?>
</div>
<?php if ($c['enl_web'] !== ''): ?>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, L = [];
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); }
  function eur(n) { return (+n || 0).toLocaleString('ca-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
  function dmy(f) { f = String(f || '').slice(0, 10).split('-'); return f.length === 3 ? f[2] + '/' + f[1] + '/' + f[0] : ''; }
  function get(qs) { return fetch('enllac_enc.php?' + qs, {credentials: 'same-origin'}).then(function (r) { return r.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; }); }
  function pinta() {
    var pen = $('xpen').checked, l = L.filter(function (e) { return !pen || !+e.ser; }), h = '', dia = '';
    if (!l.length) { $('xres').innerHTML = '<p class="mut">Cap encàrrec.</p>'; return; }
    h = '<table><thead><tr><th>Hora</th><th>Nº</th><th>Botiga</th><th>Client</th><th>Telèfon</th><th class="n">Total</th><th class="n">A compte</th><th class="n">Falta</th></tr></thead><tbody>';
    l.forEach(function (e) {
      var i = L.indexOf(e), f = String(e.f).slice(0, 10);
      if (f !== dia) { dia = f; h += '<tr class="dia"><td colspan="8">' + dmy(f) + '</td></tr>'; }
      h += '<tr class="e' + (+e.ser ? ' ser' : '') + '" data-i="' + i + '"><td>' + esc(e.h || '') + '</td><td>' + esc(e.y + '-' + e.doc) + '</td><td>' + esc(e.bn) + '</td><td>' + (+e.wb ? '<span class="mwb">WEB</span>' : '') + esc(e.n || '') + (+e.ser ? ' · <i>servit</i>' : '')
        + '</td><td>' + esc(e.tel || '') + '</td><td class="n">' + eur(e.t) + '</td><td class="n">' + eur(e.efe) + '</td><td class="n">' + eur(+e.t - +e.efe) + '</td></tr>';
    });
    $('xres').innerHTML = h + '</tbody></table>';
  }
  function carrega() {
    $('xres').innerHTML = '<p class="mut">Carregant…</p>';
    get('f=llista&d1=' + $('xd1').value + '&d2=' + $('xd2').value).then(function (j) {
      if (!j || j.error) { $('xres').innerHTML = '<p style="color:#b00020;font-weight:700">' + esc((j && j.error) || 'Error') + '</p>'; return; }
      $('xemp').textContent = j.emp ? '(' + j.emp + ')' : ''; L = j.l || []; pinta();
    });
  }
  $('xres').onclick = function (ev) {
    var tr = ev.target.closest('tr.e'); if (!tr) return;
    var nx = tr.nextElementSibling; if (nx && nx.classList.contains('det')) { nx.remove(); return; }
    var e = L[+tr.dataset.i];
    get('f=lin&tienda=' + e.tda + '&any=' + e.y + '&doc=' + e.doc).then(function (j) {
      var td = '';
      if (!j || j.error) td = '<span style="color:#b00020">' + esc((j && j.error) || 'Error') + '</span>';
      else {
        td = '<table><tr><th class="n">Quant.</th><th>Article</th><th class="n">Preu</th><th class="n">Import</th></tr>' + (j.l || []).map(function (x) {
          return '<tr><td class="n">' + esc(+x.c) + '</td><td>' + esc((x.art ? x.art + ' ' : '') + (x.d || '')) + '</td><td class="n">' + eur(x.p) + '</td><td class="n">' + eur(x.i) + '</td></tr>'; }).join('') + '</table>'
          + ((j.obs || []).length ? '<p><b>Observacions:</b><br>' + j.obs.map(esc).join('<br>') + '</p>' : '');
      }
      tr.insertAdjacentHTML('afterend', '<tr class="det"><td></td><td colspan="7">' + td + '</td></tr>');
    });
  };
  $('xveure').onclick = carrega; $('xpen').onchange = pinta; $('xref').onclick = function (ev) { ev.preventDefault(); carrega(); };
  carrega();
})();
</script>
<?php endif; finestra_fi(); foot();
