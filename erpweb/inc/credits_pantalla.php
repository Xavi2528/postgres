<?php
// 2.789.7: part de sota de Botigues › Crèdits (informes_vendes.php?inf=cre): arreglar els que ja consten cobrats i comparar amb el T44CRE.DB de la caixa.
$nRep = 0; try { $nRep = count(cre_repetits()); } catch (Throwable $e) { error_log('erpweb credits: ' . $e->getMessage()); }
?>
<style>.crex{color:#000;margin-top:12px;font-size:17px}.crex button{color:#000;font:700 17px system-ui,sans-serif;padding:10px 18px;border:1px solid #9c9583;border-radius:8px;background:linear-gradient(#fff,#ece6d7);cursor:pointer}.crex button.ok{background:#c8f0cc;border:2px solid #2e7d32}.crex button:disabled{opacity:.5}.crex select{font-size:17px;color:#000}
.crex .av{background:#ffe3df;border:2px solid #b3261e;border-radius:8px;padding:10px 14px;margin:0 0 12px}.crex .be{background:#e3f4e4;border:2px solid #2e7d32;border-radius:8px;padding:10px 14px}.crex h3{margin:14px 0 4px}.crex .rej{max-height:50vh;overflow:auto}.crex td.n,.crex th.n{text-align:right;white-space:nowrap}.crex td{padding:4px 8px}.crex input[type=checkbox]{width:22px;height:22px}</style>
<div class="fitxa crex" id="crex">
 <?php if ($nRep): ?><div class="av"><b>⚠ <?= h(str_replace('%s', (string)$nRep, t('Hi ha %s crèdits que ja consten pagats i encara surten pendents a la Caixa.'))) ?></b> <button type="button" id="crerep" class="ok">✔ <?= h(t('Arreglar-los')) ?></button></div><?php endif; ?>
 <p><b><?= h(t('Comparar amb el programa vell (tpvwin)')) ?></b><br><?= h(t('Tria la botiga i el fitxer T44CRE.DB, de la carpeta C:\\tpvwin de l\'ordinador de la caixa. Primer surt la llista; no canvia res fins que ho acceptes.')) ?></p>
 <p><label><b><?= h(t('Botiga')) ?></b> <select id="crebot"><option value=""></option><?php foreach ($bots as $k => $v) echo '<option value="' . (int)$k . '">' . (int)$k . ' - ' . h($v) . '</option>'; ?></select></label>
  <button type="button" id="crefb">📂 <?= h(t('Triar el fitxer T44CRE.DB')) ?></button><input type="file" id="cref" accept=".db,.DB" hidden> <span id="creest" aria-live="polite"></span></p>
 <div id="crel"></div>
 <p style="border-top:1px solid #9c9583;padding-top:12px"><b><?= h(t('Treure tots els crèdits d\'una botiga')) ?></b><br><?= h(t('Per a una botiga que no en té i hi són per error. Primer diu quants n\'hi ha.')) ?></p>
 <p><label><b><?= h(t('Botiga')) ?></b> <select id="crebt"><option value=""></option><?php foreach ($bots as $k => $v) echo '<option value="' . (int)$k . '">' . (int)$k . ' - ' . h($v) . '</option>'; ?></select></label> <button type="button" id="crebu"><?= h(t('Treure els crèdits')) ?></button> <span id="crebe" aria-live="polite"></span></p>
</div>
<script>
(function () {
  var T = <?= json_encode(['mira' => t('Mirant'), 'bcap' => t('Aquesta botiga no té cap crèdit pendent.'), 'bseg' => t('Es trauran TOTS els crèdits pendents de la botiga %b: %n crèdits, %s €, del %d al %a. Continuar?'), 'bfet' => t('Crèdits trets'), 'err' => t('Error'), 'bot' => t('Tria la botiga.'), 'P' => t('Ja estan pagats al programa vell i aquí surten pendents'), 'S' => t('N\'han pagat una part: aquí surt més del que deuen'), 'F' => t('Es deuen al programa vell i aquí no hi són'), 'N' => t('Surten pendents aquí i el programa vell no els té: marca els que ja estan pagats'),
      'data' => t('Data'), 'tiq' => t('Tiquet'), 'cli' => t('Client'), 'tot' => t('Import'), 'ara' => t('Ara'), 'nou' => t('Quedarà'), 'res' => t('Els crèdits ja són iguals que els del programa vell: no hi ha res per canviar.'), 'apl' => t('Deixar com al programa vell'),
      'segur' => t('Es canviaran %s crèdits. Continuar?'), 'fet' => t('Crèdits arreglats'), 'cap' => t('Cap crèdit coincideix: segur que és el fitxer d\'aquesta botiga?'), 'pen' => t('Crèdits pendents'), 'aq' => t('aquí'), 'al' => t('al programa vell'), 'segrep' => t('Es trauran de pendents els crèdits que ja consten pagats. Continuar?')], JSON_UNESCAPED_UNICODE) ?>;
  var $ = function (i) { return document.getElementById(i); }, L = $('crel'), est = $('creest'), inp = $('cref'), cs = <?= json_encode(csrf()) ?>, any = '<?= date('Y') ?>', fit = null, D = null, ocupat = false;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var eu = function (n) { return Number(n).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  function post(a, tria, bot) { var fd = new FormData(); fd.append('csrf', cs); fd.append('a', a); fd.append('botiga', bot || $('crebot').value); if (tria) fd.append('tria', JSON.stringify(tria)); if (fit && !bot && a !== 'esborrar_rep') fd.append('dades', fit, 'T44CRE.DB');
    return fetch('informes_vendes.php?inf=cre', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().catch(function () { return { error: 'HTTP ' + r.status }; }); }).then(function (j) { if (j.error) throw new Error(j.error); return j; }); }
  var demana = function (q) { return window.erpPregunta ? window.erpPregunta(q) : Promise.resolve(confirm(q)); };
  var marcats = function () { return [].filter.call(L.querySelectorAll('.crx'), function (c) { return c.checked; }).map(function (c) { return c.value; }); };
  function compta() { var b = $('creok'); if (!b) return; var n = marcats().length; b.textContent = '✔ ' + T.apl + ' (' + n + ')'; b.disabled = ocupat || !n; }
  // cada fila: [clau, tipus, data, z, tiquet, codi client, nom, total, saldo aquí, saldo allà]
  function pinta(nota) {
    var h = (nota ? '<p class="be"><b>✔ ' + esc(nota) + '</b></p>' : '') + '<p><b>' + esc(T.pen) + ':</b> ' + D.aqui + ' ' + esc(T.aq) + ' · ' + D.alla + ' ' + esc(T.al) + '</p>';
    var mal = !D.comuns && D.aqui > 0; if (mal) h += '<p class="av"><b>⚠ ' + esc(T.cap) + '</b></p>';
    if (!D.files.length) h += '<p><b>' + esc(T.res) + '</b></p>';
    else { h += '<p><button type="button" class="ok" id="creok"></button></p>';
      ['P', 'S', 'F', 'N'].forEach(function (t) { var l = D.files.filter(function (x) { return x[1] === t; }); if (!l.length) return; var s = l.reduce(function (a, x) { return a + (t === 'F' ? x[9] : x[8] - x[9]); }, 0);
        h += '<h3>' + esc(T[t]) + ' (' + l.length + ' · ' + eu(s) + ' €)</h3><div class="rej"><table><thead><tr><th><input type="checkbox" class="crt" data-t="' + t + '"></th><th>' + esc(T.data) + '</th><th class="n">' + esc(T.tiq) + '</th><th>' + esc(T.cli) + '</th><th class="n">' + esc(T.tot) + '</th><th class="n">' + esc(T.ara) + '</th><th class="n">' + esc(T.nou) + '</th></tr></thead><tbody>'
          + l.map(function (x) { return '<tr><td><input type="checkbox" class="crx" data-t="' + t + '" value="' + esc(x[0]) + '"' + (mal || t === 'N' || (t === 'F' && x[2].slice(0, 4) !== any) ? '' : ' checked') + '></td><td>' + esc(x[2].split('-').reverse().join('/')) + '</td><td class="n">' + x[4] + '</td><td>' + esc(x[6] || '#' + x[5]) + '</td><td class="n">' + eu(x[7]) + '</td><td class="n">' + (t === 'F' ? '—' : eu(x[8])) + '</td><td class="n"><b>' + eu(x[9]) + '</b></td></tr>'; }).join('') + '</tbody></table></div>'; }); }
    L.innerHTML = h; compta();
  }
  async function fes(f) { if (ocupat) return; ocupat = true; compta(); try { await f(); } catch (e) { est.textContent = '✗ ' + T.err + ': ' + e.message; } ocupat = false; compta(); }
  function mira() { if (!fit) return; L.innerHTML = ''; if (!$('crebot').value) { est.textContent = T.bot; return; } fes(async function () { est.textContent = T.mira + '…'; D = await post('cre_mirar'); est.textContent = ''; pinta(''); }); }
  $('crefb').addEventListener('click', function () { if (!$('crebot').value) { est.textContent = T.bot; $('crebot').focus(); return; } inp.value = ''; inp.click(); });
  inp.addEventListener('change', function () { fit = inp.files[0] || null; mira(); });
  $('crebot').addEventListener('change', function () { est.textContent = ''; mira(); });
  L.addEventListener('change', function (e) { if (e.target.classList.contains('crt')) L.querySelectorAll('.crx[data-t="' + e.target.dataset.t + '"]').forEach(function (c) { c.checked = e.target.checked; }); compta(); });
  L.addEventListener('click', function (e) { if (!e.target.closest('#creok')) return; var tria = marcats(); if (!tria.length) return;
    demana(T.segur.replace('%s', tria.length)).then(function (si) { if (si) fes(async function () { est.textContent = '…'; D = await post('esborrar_cre', tria); est.textContent = ''; pinta(T.fet + ': ' + D.n); }); }); });
  $('crebu').addEventListener('click', function () { var s = $('crebt'), b = s.value, e = $('crebe'); if (!b) { e.textContent = T.bot; s.focus(); return; }
    fes(async function () { e.textContent = T.mira + '…';
      try { var c = await post('cre_compta', null, b); e.textContent = ''; if (!c.n) { e.textContent = T.bcap; return; }
        var dt = function (x) { return x.split('-').reverse().join('/'); };
        if (!await demana(T.bseg.replace('%b', s.options[s.selectedIndex].text).replace('%n', c.n).replace('%s', eu(c.s)).replace('%d', dt(c.de)).replace('%a', dt(c.a)))) return;
        var j = await post('esborrar_tot', null, b); e.textContent = '✔ ' + T.bfet + ': ' + j.n;
      } catch (x) { e.textContent = '✗ ' + T.err + ': ' + x.message; } }); });
  var r = $('crerep'); if (r) r.addEventListener('click', function () { demana(T.segrep).then(function (si) { if (si) fes(async function () { var j = await post('esborrar_rep'); var d = r.parentNode; d.className = 'be'; d.textContent = '✔ ' + T.fet + ': ' + j.n; }); }); });
})();
</script>
