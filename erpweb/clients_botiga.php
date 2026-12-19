<?php
// General › Fitxes › CLIENTS DE LES BOTIGUES (2.830, 19/12/2026): els clients de la Caixa de cada botiga, els que hi falten del programa vell (tpvwin)
// i el botó per afegir-los. Lògica i motius: inc/clients_botiga.php.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/facwin_mmm.php';
require __DIR__ . '/inc/clients_botiga.php';
$api = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
require_login($api);
if (!pot_entrar('clients.php')) { if ($api) json_out(['error' => t('Sense permís')], 403); header('Location: inici.php'); exit; }

if ($api) {
    csrf_check(); @set_time_limit(120);
    try {
        $a = (string)($_POST['a'] ?? ''); $BOT = cb_botigues();
        if ($a === 'totes') {
            $l = []; foreach ($BOT as $k => $x) $l[] = [$k, $x, cb_compara($k, cb_vells($k, 'cli_cod, cli_nom'))['n']];
            json_out(['ok' => 1, 'bot' => $l]);
        }
        $tie = (int)($_POST['tie'] ?? 0); if (!isset($BOT[$tie])) throw new RuntimeException(t('Tria la botiga.'));
        $f = $_FILES['dades'] ?? null; $hi = $f && is_uploaded_file((string)$f['tmp_name']);
        if ($f && !$hi) throw new RuntimeException(t('Tria el fitxer dels clients.'));
        $vells = $hi ? cb_fitxer((string)$f['tmp_name'], $tie) : cb_vells($tie);
        $fets = $a === 'afegir' ? cb_afegeix($tie, $vells) : null;
        json_out(['ok' => 1, 'fets' => $fets, 'fit' => $hi] + cb_compara($tie, $vells));
    } catch (Throwable $e) { error_log('erpweb clients_botiga: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 400); }
}

$BOT = []; $err = ''; try { $BOT = cb_botigues(); } catch (Throwable $e) { $err = motivo_bd($e); }
$TX = ['tot' => t('Totes les botigues'), 'bot' => t('Botiga'), 'cai' => t('A la Caixa'), 'vel' => t('Al programa vell'), 'fal' => t('Falten'), 'dif' => t('Codi d\'un altre client'), 'cod' => t('Codi'), 'nom' => t('Nom'), 'tel' => t('Telèfon'), 'pob' => t('Població'),
       'afg' => t('Afegir els %s clients que falten'), 'seg' => t('S\'afegiran %s clients a la Caixa de la botiga %b. Continuar?'), 'fet' => t('Clients afegits'), 'cap' => t('Cap client.'), 'res' => t('No hi falta cap client.'), 'sen' => t('Aquí no hi ha cap client del programa vell d\'aquesta botiga: tria el fitxer CLITPV.DB de C:\\facwin\\1, o el T12CLI.DB de l\'ordinador de la caixa.'),
       'abd' => t('A la Caixa, aquest codi és d\'un altre client: no es toca. Si el necessites, fes-lo nou a la Caixa.'), 'mir' => t('Mirant'), 'mes' => t('Només surten els 500 primers: busca pel nom, el telèfon o el codi.'), 'err' => t('Error'), 'fit' => t('Comparat amb el fitxer'), 'xar' => t('Sense connexió amb el servidor.')];
head('Clients de les botigues');
finestra('Clients de les botigues', 'clients', [['refrescar', 'Refrescar', 'id:cbref'], ['inf', 'INF', 'id:cbinfb'], ['sortir', 'Sortir', 'href:inici.php']], $err ? '<span class="err" role="alert">' . h($err) . '</span>' : ''); ?>
<style>
.cbinf{background:#fff8e1;border:1px solid #e0c36a;border-radius:8px;padding:8px 14px;margin:6px 0;color:#000}
.cbbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:6px 0}.cbbar select,.cbbar input[type=search]{font-size:18px;padding:6px 8px}.cbbar input[type=search]{width:min(340px,100%)}
.cbbar .boto{font-size:16px;padding:8px 14px;color:#000}.cbafg{background:#cdebcf!important;border:2px solid #2e7d32!important;font-weight:700}
.cbtau{overflow:auto;flex:1;min-height:200px}.cbtau table{border-collapse:collapse;width:100%;font-size:17px;color:#000}.cbtau th{position:sticky;top:0;background:#e8eefb;text-align:left;padding:6px 8px}
.cbtau td{padding:6px 8px;border-bottom:1px solid #ddd}.cbtau .n{text-align:right}.cbtau tr.f td{background:#fde3e1}.cbtau tr.d td{background:#fff3cd}.cbtau tr.b{cursor:pointer}.cbtau tr.b:hover td{background:#dfeafb}
.cbtau tr.b button{font:inherit;font-weight:700;background:none;border:0;color:#000;cursor:pointer;text-align:left;padding:0}
</style>
<div id="cbinf" class="cbinf" hidden><?php foreach ([
    'Cada botiga té els seus clients a la Caixa. Aquí es comparen amb els que tenia al programa vell (tpvwin).',
    'En vermell, els que falten a la Caixa. El botó verd els afegeix tots de cop. No es canvia ni s\'esborra cap client dels que ja hi són.',
    'En groc, quan el mateix codi és d\'un altre client a la Caixa: només és un avís, no es toca.',
    'Si al programa vell n\'hi ha de més nous, tria el fitxer CLITPV.DB (a C:\\facwin\\1, porta totes les botigues i només s\'agafa la triada) o el T12CLI.DB (a la carpeta de l\'any de C:\\tpvwin, a l\'ordinador de la caixa d\'aquella botiga).',
] as $x) echo '<p>' . h(t($x)) . '</p>'; ?></div>
<div class="cbbar"><label><b><?= h(t('Botiga')) ?></b> <select id="cbt"><option value="0"><?= h(t('Totes les botigues')) ?></option><?php foreach ($BOT as $k => $x) echo '<option value="' . $k . '">' . h($k . ' · ' . $x) . '</option>'; ?></select></label>
 <span id="cbeines" class="cbbar" hidden><input type="search" id="cbq" autocomplete="off" placeholder="<?= h(t('Nom, telèfon o codi')) ?>" aria-label="<?= h(t('Nom, telèfon o codi')) ?>">
 <button type="button" class="boto" id="cbfb">📂 <?= h(t('Triar el fitxer de clients')) ?></button><input type="file" id="cbf" accept=".db,.DB" hidden><button type="button" class="boto cbafg" id="cbafg" hidden></button></span>
 <b id="cbest" role="status" aria-live="polite"></b></div>
<div class="cbtau" id="cbl"></div>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, T = <?= json_encode($TX, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>, cs = <?= json_encode(csrf()) ?>, D = null, fit = null, req = 0, ocupat = false;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var net = function (s) { return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase(); };
  function post(a) {
    var fd = new FormData(); fd.append('csrf', cs); fd.append('a', a); fd.append('tie', $('cbt').value); if (fit) fd.append('dades', fit, 'T12CLI.DB');
    return fetch('clients_botiga.php', { method: 'POST', body: fd, credentials: 'same-origin' }).catch(function () { throw new Error(T.xar); }).then(function (r) { return r.json().catch(function () { throw new Error('HTTP ' + r.status); }); }).then(function (j) { if (j.error) throw new Error(j.error); return j; });
  }
  function totes(j) {
    $('cbl').innerHTML = '<table><thead><tr><th>' + esc(T.bot) + '</th><th class="n">' + esc(T.cai) + '</th><th class="n">' + esc(T.vel) + '</th><th class="n">' + esc(T.fal) + '</th><th class="n">' + esc(T.dif) + '</th></tr></thead><tbody>'
      + j.bot.map(function (b) { var n = b[2]; return '<tr class="b' + (n.F ? ' f' : '') + '" data-b="' + b[0] + '"><td><button type="button">' + b[0] + ' · ' + esc(b[1]) + '</button></td><td class="n">' + n.caixa + '</td><td class="n">' + n.vell + '</td><td class="n"><b>' + (n.F || '') + '</b></td><td class="n">' + (n.D || '') + '</td></tr>'; }).join('') + '</tbody></table>';
  }
  function pinta() {
    if (!D) return; var s = net($('cbq').value.trim()), dig = s.replace(/\D/g, ''), n = D.n;
    var l = !s ? D.l : D.l.filter(function (x) { return net(x[1]).indexOf(s) >= 0 || net(x[5]).indexOf(s) >= 0 || String(x[0]) === s || (dig.length >= 3 && String(x[2]).replace(/\D/g, '').indexOf(dig) >= 0); });
    $('cbafg').hidden = !n.F; $('cbafg').textContent = '✔ ' + T.afg.replace('%s', n.F);
    $('cbl').innerHTML = '<p><b>' + esc(T.cai) + ': ' + n.caixa + ' · ' + esc(T.vel) + ': ' + n.vell + ' · ' + esc(T.fal) + ': ' + n.F + (n.D ? ' · ' + esc(T.dif) + ': ' + n.D : '') + '</b>' + (D.fit ? ' (' + esc(T.fit) + ')' : '') + '</p>'
      + (!n.vell ? '<p>⚠ ' + esc(T.sen) + '</p>' : (!n.F ? '<p>✔ ' + esc(T.res) + '</p>' : '')) + (l.length > 500 ? '<p>' + esc(T.mes) + '</p>' : '')
      + (!l.length ? '<p>' + esc(T.cap) + '</p>' : '<table><thead><tr><th class="n">' + esc(T.cod) + '</th><th>' + esc(T.nom) + '</th><th>' + esc(T.tel) + '</th><th>' + esc(T.pob) + '</th><th></th></tr></thead><tbody>'
      + l.slice(0, 500).map(function (x) { return '<tr class="' + (x[4] === 'F' ? 'f' : (x[4] === 'D' ? 'd' : '')) + '"><td class="n">' + x[0] + '</td><td>' + esc(x[1]) + '</td><td>' + esc(x[2]) + '</td><td>' + esc(x[3]) + '</td><td>' + (x[4] === 'F' ? '✗ ' + esc(T.fal) : (x[4] === 'D' ? '⚠ ' + esc(T.vel) + ': <b>' + esc(x[5]) + '</b><br><small>' + esc(T.abd) + '</small>' : '')) + '</td></tr>'; }).join('') + '</tbody></table>');
  }
  async function mira(a) {
    var n = ++req, t = +$('cbt').value; ocupat = true; $('cbest').textContent = T.mir + '…'; $('cbeines').hidden = !t; $('cbafg').hidden = true; if (a !== 'afegir') $('cbl').innerHTML = '';
    try { var j = await post(t ? (a || 'mirar') : 'totes'); if (n !== req) return; $('cbest').textContent = j.fets != null ? '✔ ' + T.fet + ': ' + j.fets : ''; if (t) { D = j; pinta(); } else { D = null; totes(j); } }
    catch (e) { if (n === req) { $('cbest').textContent = '✗ ' + T.err + ': ' + e.message; if (a === 'afegir') pinta(); } }
    if (n === req) ocupat = false;
  }
  $('cbt').onchange = function () { fit = null; $('cbq').value = ''; mira(); };
  $('cbq').oninput = pinta;
  $('cbl').onclick = function (e) { var b = e.target.closest('[data-b]'); if (b) { $('cbt').value = b.dataset.b; $('cbt').onchange(); } };
  $('cbfb').onclick = function () { $('cbf').value = ''; $('cbf').click(); };
  $('cbf').onchange = function () { fit = $('cbf').files[0] || null; if (fit) mira(); };
  $('cbafg').onclick = function () { if (ocupat || !D) return; var q = T.seg.replace('%s', D.n.F).replace('%b', $('cbt').selectedOptions[0].textContent);
    (window.erpPregunta ? window.erpPregunta(q) : Promise.resolve(confirm(q))).then(function (si) { if (si) mira('afegir'); }); };
  $('cbref').onclick = function (e) { e.preventDefault(); mira(); };
  $('cbinfb').onclick = function (e) { e.preventDefault(); $('cbinf').hidden = !$('cbinf').hidden; };
  mira();
})();
</script>
<?php finestra_fi(); foot();
