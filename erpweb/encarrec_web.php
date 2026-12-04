<?php
// BOTIGA WEB D'ENCÀRRECS per als clients (ERP 2.397, 04/12/2026): adreça fixa /encarrecs (regla al .htaccess de l'arrel), sense clau.
// Tria botiga, dia (i hora) de recollida, articles dels grups de la web (Oficina › Botigues TPV › Botiga web), nom i telèfon.
// L'encàrrec entra a la botiga com els de la caixa (inc/botigaweb.php) i la pàgina diu el Bizum que s'ha de fer.
// ?f=dades&d=AAAA-MM-DD → JSON amb botigues, grups i articles d'aquell dia · POST ?f=fer (JSON) → grava.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/botigaweb.php';

$f = (string)($_GET['f'] ?? '');
function bw_json(array $d, int $st = 200): void { http_response_code($st); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
try { bw_taules(); } catch (Throwable $e) { error_log('encarrec_web taules: ' . $e->getMessage()); if ($f !== '') bw_json(['error' => 'Ara mateix no funciona. Prova-ho més tard.'], 500); }
$c = bw_conf();
$empresa = ''; try { $empresa = trim((string)(q1('SELECT em_nom FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')])['em_nom'] ?? '')); } catch (Throwable $e) {}

if ($f === 'dades') {
    if ($c['actiu'] !== '1') bw_json(['tancat' => 1]);
    $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d'] ?? '')) ? (string)$_GET['d'] : '';
    $arts = []; try { $arts = bw_articles($d !== '' ? $d : bw_primer_dia((int)$c['hores'])); } catch (Throwable $e) { error_log('encarrec_web dades: ' . $e->getMessage()); }
    $gs = [];
    foreach (bw_grups(true) as $g) {
        $l = []; foreach ($g['arts'] as $a) if (isset($arts[$a])) { $x = $arts[$a];
            $l[] = ['a' => $a, 'n' => $x['nom'], 'p' => $x['preu'] === null ? null : round($x['preu'], 2), 'i' => $x['img'], 'ok' => $d !== '' ? $x['ok'] : null, 'm' => $x['motiu'], 'q' => $x['queden'], 'des' => $x['des']]; }
        if ($l) $gs[] = ['n' => $g['nom'], 'a' => $l];
    }
    $bots = []; foreach (bw_botigues() as $k => $v) $bots[] = ['c' => $k, 'n' => $v];
    $min = bw_primer_dia((int)$c['hores']); foreach ($arts as $x) if ($x['des'] < $min) $min = $x['des'];
    bw_json(['b' => $bots, 'g' => $gs, 'min' => max($min, date('Y-m-d')), 'max' => date('Y-m-d', strtotime('+' . max(1, (int)$c['dies']) . ' days'))]);
}
if ($f === 'fer') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') bw_json(['error' => 'Petició no vàlida.'], 405);
    // sense galeta de sessió (la pàgina és a /encarrecs): només del mateix lloc i en JSON
    $or = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($or !== '' && strtolower((string)parse_url($or, PHP_URL_HOST)) !== strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')))) bw_json(['error' => 'Petició no vàlida.'], 403);
    if (stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'json') === false) bw_json(['error' => 'Petició no vàlida.'], 400);
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in)) bw_json(['error' => 'Petició no vàlida.'], 400);
    if (trim((string)($in['web'] ?? '')) !== '') bw_json(['error' => 'Petició no vàlida.'], 400);   // camp parany (robots)
    try { bw_json(['ok' => 1] + bw_gravar($in)); }
    catch (RuntimeException $e) { bw_json(['error' => $e->getMessage()], 400); }
    catch (Throwable $e) { error_log('encarrec_web fer: ' . $e->getMessage()); bw_json(['error' => 'No s\'ha pogut gravar l\'encàrrec. Torna-ho a provar.'], 500); }
}

$api = (string)($_SERVER['SCRIPT_NAME'] ?? '/erpweb/encarrec_web.php');
$bmp = rtrim(dirname(dirname($api)), '/\\') . '/tpvweb/assets/bmp/';
$titol = trim($c['titol']) ?: 'Encàrrecs';
header('Cache-Control: no-store');
?><!DOCTYPE html>
<html lang="ca"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="google" content="notranslate">
<title><?= h($titol . ($empresa !== '' ? ' · ' . $empresa : '')) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;font:16px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#faf6ef;color:#222}
header{background:#e8823a;color:#000;padding:14px 16px}header h1{margin:0;font-size:22px}header p{margin:2px 0 0;font-size:14px}
main{max-width:860px;margin:0 auto;padding:12px 14px 120px}
h2{font-size:18px;margin:22px 0 8px;color:#7a3e10}
.pas{background:#fff;border:1px solid #e6d8c4;border-radius:10px;padding:12px 14px;margin:12px 0}
.bots{display:flex;flex-wrap:wrap;gap:8px}.bots button{flex:1 1 160px;padding:12px;border:2px solid #e6d8c4;border-radius:10px;background:#fff;color:#000;font:600 16px system-ui,sans-serif;cursor:pointer}
.bots button.on{border-color:#e8823a;background:#fff1e4}
label{display:block;margin:6px 0}label span{display:block;font-size:13px;color:#555}
input,textarea{font:inherit;padding:10px;border:1px solid #cbb9a0;border-radius:8px;width:100%;background:#fff;color:#000}textarea{min-height:70px}
.fila{display:flex;gap:10px;flex-wrap:wrap}.fila>label{flex:1 1 150px}
.arts{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px}
.art{background:#fff;border:1px solid #e6d8c4;border-radius:10px;padding:10px;display:flex;flex-direction:column;gap:6px}
.art img{width:100%;height:110px;object-fit:contain}.art .n{font-weight:600}.art .p{color:#7a3e10;font-weight:700}
.art.no{opacity:.55}.art .m{font-size:13px;color:#a33}.art .q{font-size:12px;color:#555}
.qty{display:flex;align-items:center;gap:8px;margin-top:auto}.qty button{width:40px;height:40px;border-radius:50%;border:1px solid #cbb9a0;background:#fff1e4;color:#000;font:700 20px system-ui;cursor:pointer}
.qty b{min-width:2ch;text-align:center;font-size:18px}.qty button:disabled{opacity:.35;cursor:default}
.peu{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #e6d8c4;padding:10px 14px;display:flex;align-items:center;gap:12px;justify-content:center}
.peu .t{font-size:18px;font-weight:700}.gran{padding:13px 22px;border:0;border-radius:10px;background:#e8823a;color:#000;font:700 17px system-ui,sans-serif;cursor:pointer}.gran:disabled{opacity:.5}
.err{color:#b00;font-weight:600;white-space:pre-line}.mut{color:#666;font-size:14px}
.fet{background:#fff;border:2px solid #3a9a4a;border-radius:12px;padding:16px}.fet h2{color:#2c7a3a;margin-top:0}
.biz{background:#eaf6ff;border:1px solid #8cc3ea;border-radius:10px;padding:12px;margin:12px 0;font-size:17px}.biz b{font-size:20px}
.parany{position:absolute;left:-5000px}table{border-collapse:collapse;width:100%}td{padding:4px 0;border-bottom:1px solid #eee}td.r{text-align:right}
</style></head><body>
<header><h1><?= h($titol) ?></h1><?php if ($empresa !== ''): ?><p><?= h($empresa) ?></p><?php endif; ?></header>
<main id="app">
<?php if ($c['actiu'] !== '1'): ?>
  <div class="pas"><p>Ara mateix no es poden fer encàrrecs per internet. Pots fer-lo a la botiga o per telèfon.</p></div>
<?php else: ?>
  <?php if (trim($c['text']) !== ''): ?><p><?= nl2br(h($c['text'])) ?></p><?php endif; ?>
  <section class="pas"><h2 style="margin-top:0">1. On el recolliràs?</h2><div class="bots" id="bots"></div></section>
  <section class="pas"><h2 style="margin-top:0">2. Quin dia?</h2>
    <div class="fila"><label><span>Dia de recollida</span><input type="date" id="dia"></label>
    <label><span>Hora (opcional)</span><input type="time" id="hora" step="900"></label></div>
    <?php if (trim($c['hores_rec']) !== ''): ?><p class="mut"><?= h($c['hores_rec']) ?></p><?php endif; ?>
  </section>
  <section id="grups"></section>
  <section class="pas"><h2 style="margin-top:0">3. Les teves dades</h2>
    <div class="fila"><label><span>Nom</span><input id="nom" maxlength="25" autocomplete="name"></label>
    <label><span>Telèfon</span><input id="tel" inputmode="tel" maxlength="15" autocomplete="tel"></label></div>
    <label><span>Observacions (opcional)</span><textarea id="obs" maxlength="360"></textarea></label>
    <input class="parany" id="web" tabindex="-1" autocomplete="off" aria-hidden="true">
    <p class="mut">Pagament per Bizum: en acabar et direm a quin número i amb quin concepte. Les dades només serveixen per a l'encàrrec.</p>
    <p class="err" id="err"></p>
  </section>
<?php endif; ?>
</main>
<?php if ($c['actiu'] === '1'): ?>
<div class="peu" id="peu"><span class="t" id="tot">0,00 €</span><button class="gran" id="fer" disabled>Fer l'encàrrec</button></div>
<script>
(function () {
  var API = <?= json_encode($api) ?>, BMP = <?= json_encode($bmp) ?>;
  var $ = function (i) { return document.getElementById(i); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  var e2 = function (x) { return (Math.round(x * 100) / 100).toFixed(2).replace('.', ',') + ' €'; };
  var dm = function (d) { var p = d.split('-'); return p[2] + '/' + p[1]; };
  var est = {bot: 0, q: {}, arts: {}}, D = null;
  function carrega() {
    fetch(API + '?f=dades&d=' + encodeURIComponent($('dia').value), {cache: 'no-store'}).then(function (r) { return r.json(); }).then(function (d) {
      if (d.tancat) { $('app').innerHTML = '<div class="pas"><p>Ara mateix no es poden fer encàrrecs per internet.</p></div>'; $('peu').remove(); return; }
      D = d; $('dia').min = d.min; $('dia').max = d.max;
      if (!$('bots').childElementCount) {
        if (d.b.length === 1) est.bot = d.b[0].c;
        $('bots').innerHTML = d.b.map(function (b) { return '<button type="button" data-b="' + b.c + '"' + (b.c === est.bot ? ' class="on"' : '') + '>' + esc(b.n) + '</button>'; }).join('') || '<p class="mut">Cap botiga accepta encàrrecs ara.</p>';
      }
      pinta();
    }).catch(function () { $('err').textContent = 'Sense connexió. Torna-ho a provar.'; });
  }
  function pinta() {
    var dia = $('dia').value, h = '';
    est.arts = {};
    D.g.forEach(function (g) {
      h += '<h2>' + esc(g.n) + '</h2><div class="arts">';
      g.a.forEach(function (a) {
        est.arts[a.a] = a;
        var ok = dia && a.ok, q = est.q[a.a] || 0;
        if (!ok && q) { delete est.q[a.a]; q = 0; }
        h += '<div class="art' + (dia && !a.ok ? ' no' : '') + '">' + (a.i ? '<img src="' + BMP + encodeURIComponent(a.i) + '.png" alt="" loading="lazy">' : '')
          + '<span class="n">' + esc(a.n) + '</span><span class="p">' + (a.p != null ? e2(a.p) : '') + '</span>'
          + (dia && !a.ok ? '<span class="m">' + esc(a.m) + '</span>' : (!dia && a.des > D.min ? '<span class="q">A partir del ' + dm(a.des) + '</span>' : ''))
          + (ok && a.q != null ? '<span class="q">En queden ' + a.q + '</span>' : '')
          + '<div class="qty"><button type="button" data-m="' + a.a + '"' + (!ok || !q ? ' disabled' : '') + ' aria-label="Treure">−</button><b>' + q + '</b>'
          + '<button type="button" data-p="' + a.a + '"' + (!ok || (a.q != null && q >= a.q) ? ' disabled' : '') + ' aria-label="Afegir">+</button></div></div>';
      });
      h += '</div>';
    });
    $('grups').innerHTML = (dia ? '' : '<p class="mut">Tria primer el dia per poder posar els articles.</p>') + h;
    total();
  }
  function total() {
    var t = 0, n = 0; Object.keys(est.q).forEach(function (k) { var a = est.arts[k]; if (a) { t += est.q[k] * a.p; n += est.q[k]; } });
    $('tot').textContent = e2(t); $('fer').disabled = !n || !est.bot || !$('dia').value;
  }
  $('bots').addEventListener('click', function (ev) { var b = ev.target.closest('[data-b]'); if (!b) return; est.bot = +b.dataset.b;
    Array.prototype.forEach.call(this.children, function (x) { x.classList.toggle('on', x === b); }); total(); });
  $('grups').addEventListener('click', function (ev) {
    var p = ev.target.closest('[data-p]'), m = ev.target.closest('[data-m]'); if (!p && !m) return;
    var k = (p || m).dataset[p ? 'p' : 'm']; est.q[k] = Math.max(0, (est.q[k] || 0) + (p ? 1 : -1)); if (!est.q[k]) delete est.q[k]; pinta();
  });
  $('dia').addEventListener('change', carrega);
  $('fer').onclick = function () {
    var b = this; $('err').textContent = ''; b.disabled = true;
    fetch(API + '?f=fer', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({botiga: est.bot, dia: $('dia').value, hora: $('hora').value,
      nom: $('nom').value, tel: $('tel').value, obs: $('obs').value, web: $('web').value, lin: Object.keys(est.q).map(function (k) { return [+k, est.q[k]]; })})})
      .then(function (r) { return r.json(); }).then(function (d) {
        if (d.error) { $('err').textContent = d.error; b.disabled = false; carrega(); return; }
        $('peu').remove(); window.scrollTo(0, 0);
        $('app').innerHTML = '<div class="fet"><h2>Encàrrec fet! Nº ' + d.doc + '</h2><p><b>' + esc(d.botiga) + '</b> · ' + esc(d.dia) + (d.hora ? ' a les ' + esc(d.hora) : '') + '</p>'
          + '<table>' + d.lin.map(function (l) { return '<tr><td>' + l[0] + ' × ' + esc(l[1]) + '</td><td class="r">' + esc(l[2]) + ' €</td></tr>'; }).join('') + '<tr><td><b>Total</b></td><td class="r"><b>' + esc(d.total) + ' €</b></td></tr></table>'
          + (d.bizum_tel ? '<div class="biz">Per confirmar-lo, envia <b>' + esc(d.total) + ' €</b> per Bizum al <b>' + esc(d.bizum_tel) + '</b>' + (d.bizum_nom ? ' (' + esc(d.bizum_nom) + ')' : '') + ' amb el concepte <b>' + esc(d.concepte) + '</b>.</div>' : '')
          + '<p>Recull-lo a la botiga dient el teu nom o el número d\'encàrrec. Guarda aquesta pantalla (pots fer-ne una captura).</p></div>';
      }).catch(function () { $('err').textContent = 'Sense connexió. Torna-ho a provar.'; b.disabled = false; });
  };
  carrega();
})();
</script>
<?php endif; ?>
</body></html>
