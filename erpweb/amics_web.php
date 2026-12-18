<?php
// AMICS DE CAN GIRABENT (ERP 2.791, 18/12/2026): web pública /amics, com la dels encàrrecs (/encarrecs). L'usuari: «muy, muy parecido a la web de
// los encargos» · «la primera pantalla: es un obsequio que da Can Girabent a los amics» · nom, teléfono, población, mail (+ edat i sexe opcionals) ·
// la botiga · el dia · «un ticket que no es un encargo, sino un obsequio» → encàrrec de la botiga amb la marca OBS, a 0 € (inc/amics.php).
// ?f=foto&n=1 → foto de la campanya · POST ?f=fer (JSON) → grava. ?prova=1 amb la sessió de l'Oficina = DEMO (encara que no sigui activa: c=campanya).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/amics.php';

$f = (string)($_GET['f'] ?? '');
$prova = !empty($_GET['prova']) && !empty($_SESSION['ok']);
function am_json(array $d, int $st = 200): void { http_response_code($st); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
try { am_taules(); } catch (Throwable $e) { error_log('amics_web taules: ' . $e->getMessage()); if ($f !== '') am_json(['error' => 'Ara mateix no funciona. Prova-ho més tard.'], 500); }
$c = am_camp_oberta();
if ($prova && isset($_GET['c'])) $c = am_camp((int)$_GET['c']) ?: $c;
$empresa = am_empresa() ?: 'fleca360';
$k = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? ''));
$clauOk = $prova || ($c && am_clau_ok($c, $k));   // 2.792: sense la clau del QR no s'hi entra

if ($f === 'logo') {   // 2.797 (l'usuari: «falta el logo de Can Girabent»): el mateix logo de Botiga web › Logo
    $l = bw_logo(); if (!$l) { http_response_code(404); exit; }
    header('Content-Type: ' . $l['mime']); header('Cache-Control: public, max-age=604800'); header('X-Content-Type-Options: nosniff'); echo $l['bytes']; exit;
}
if ($f === 'foto') {
    $x = $c && $clauOk ? am_foto((int)$c['id'], (int)($_GET['n'] ?? 0)) : null; if (!$x) { http_response_code(404); exit; }
    header('Content-Type: ' . $x['mime']); header('Cache-Control: public, max-age=86400'); header('X-Content-Type-Options: nosniff'); echo $x['bytes']; exit;
}
if ($f === 'fer') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') am_json(['error' => 'Petició no vàlida.'], 405);
    $or = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($or !== '' && strtolower((string)parse_url($or, PHP_URL_HOST)) !== strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')))) am_json(['error' => 'Petició no vàlida.'], 403);
    if (stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'json') === false) am_json(['error' => 'Petició no vàlida.'], 400);
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in)) am_json(['error' => 'Petició no vàlida.'], 400);
    if (trim((string)($in['web'] ?? '')) !== '') am_json(['error' => 'Petició no vàlida.'], 400);   // camp parany (robots)
    if (!$clauOk) am_json(['error' => 'Entra-hi amb el codi QR.'], 403);
    try { am_json(am_gravar($in, $prova, $c) + ['prova' => $prova]); }
    catch (RuntimeException $e) { am_json(['error' => $e->getMessage()], 400); }
    catch (Throwable $e) { error_log('amics_web fer: ' . $e->getMessage()); am_json(['error' => 'No s\'ha pogut gravar. Torna-ho a provar.'], 500); }
}

$api = (string)($_SERVER['SCRIPT_NAME'] ?? '/erpweb/amics_web.php');
$dir = rtrim(dirname($api), '/\\');
$v = rawurlencode(ERP_VERSION);
$obert = $c && $clauOk && ($prova || (int)$c['actiu'] === 1) && am_dies($c) && (int)$c['art'] > 0;
$regal = $c ? am_art_nom((int)$c['art']) : '';
$fotos = $c ? am_fotos((int)$c['id']) : [];
$bots = []; $dies = [];
if ($obert) { foreach (am_botigues($c) as $bk => $bn) $bots[] = ['c' => $bk, 'n' => $bn]; /* 2.802: abans $k trepitjava la clau del QR */ foreach (am_dies($c, true) as $d) $dies[] = ['d' => $d, 't' => am_dm($d)]; }
$q = $prova && $c ? '&prova=1&c=' . (int)$c['id'] : ($k !== '' ? '&k=' . $k : '');
header('Cache-Control: no-store');
?><!DOCTYPE html>
<html lang="ca" translate="no"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="google" content="notranslate">
<meta name="theme-color" content="#f39a4b"><meta name="format-detection" content="telephone=no">
<title><?= h('Amics de ' . $empresa) ?></title>
<link rel="stylesheet" href="<?= h($dir) ?>/assets/encarrec_web.css?v=<?= $v ?>">
<style>
.fotos{display:grid;grid-template-columns:1fr;gap:8px;margin:8px 0}.fotos img{width:100%;border-radius:14px;display:block;object-fit:cover;max-height:60vh}
.fotos.n2,.fotos.n3,.fotos.n4{grid-template-columns:1fr 1fr}.fotos.n3 img:first-child{grid-column:1/-1}
.regal{font-size:22px;font-weight:800;text-align:center;margin:10px 0 4px;color:#6b3410}
.obs{font-size:26px;font-weight:800;text-align:center;margin:6px 0;color:#000}
.camps label.cmp{display:flex;flex-direction:column;gap:4px;font-weight:700}.camps input{font:inherit;font-size:18px;padding:10px;border:2px solid #eadbc5;border-radius:12px;color:#000;background:#fff}
.opc{display:flex;flex-wrap:wrap;gap:8px;margin:4px 0 10px}.opc button{font:inherit;font-size:16px;font-weight:700;padding:10px 12px;border-radius:12px;border:2px solid #eadbc5;background:#fff;color:#000;cursor:pointer}.opc button.on{border-color:#f39a4b;background:#fff1e2}
.acc{display:flex;gap:10px;align-items:flex-start;font-size:15px;margin-top:10px}.acc input{width:26px;height:26px;flex:0 0 auto}
.parany{position:absolute;left:-9999px;width:1px;height:1px;opacity:0}
main{padding-bottom:110px}
.cap1{display:flex;gap:12px;align-items:center;margin:6px 0 10px}.cap1 img{width:42%;max-width:220px;aspect-ratio:1;object-fit:cover;border-radius:14px;flex:0 0 auto}.cap1 .aq{font-size:18px;font-weight:700;margin:0 0 6px;color:#000}.cap1 .regal{text-align:left;margin:0}
.fotos.n1 img{max-height:45vh}
</style>
</head><body>
<?php $logo = bw_logo(); ?><header class="<?= $logo ? 'amblogo' : '' ?>"><?php if ($logo): ?><span class="logo"><img src="<?= h($api) ?>?f=logo&amp;v=<?= (int)$logo['v'] ?>" alt="<?= h($empresa) ?>"></span><?php else: ?><span class="ic">🎁</span><?php endif; ?><div><h1><?= h('Amics de ' . $empresa) ?></h1><p><?= h($c && trim((string)$c['nom']) !== '' ? $c['nom'] : 'Un obsequi per als nostres amics') ?></p></div></header>
<main id="app">
<?php if (!$obert): ?>
  <div class="pas tancat"><div class="ic">🎁</div><p><?= $c && !$clauOk ? 'Per apuntar-t\'hi, entra-hi amb el <b>codi QR</b> de la nostra publicitat.' : 'Ara mateix no hi ha cap obsequi per recollir.<br>Torna-hi aviat!' ?></p></div>
<?php else: ?>
  <?php if ($prova): ?><div class="avis">🧪 DEMO de l'Oficina<?= (int)$c['actiu'] !== 1 ? ' · la campanya encara no està activa' : '' ?> · es grava de veritat</div><?php endif; ?>
  <div class="punts" id="punts"><?php for ($i = 1; $i <= 4; $i++) echo '<span data-n="' . $i . '"></span>'; ?></div>
  <section class="pas" data-p="1">
    <?php // 2.798 (l'usuari: «la primera fotografia més petita, i al costat "obsequi de Can Girabent pels seus amics"») ?>
    <p class="obs">🎁 <?= h(trim((string)$c['titol']) !== '' ? $c['titol'] : 'Un obsequi de ' . $empresa . ' per als seus amics') ?></p>
    <div class="cap1"><?php if ($fotos): ?><img src="<?= h($api) ?>?f=foto&amp;n=<?= $fotos[0] . h($q) ?>&amp;v=<?= (int)($c['id'] ?? 0) . '-' . am_foto_v((int)($c['id'] ?? 0), $fotos[0]) ?>" alt="<?= h($regal) ?>"><?php endif; ?>
     <div><p class="aq">Aquest és l'obsequi:</p><p class="regal"><?= h($regal) ?></p></div></div>
    <?php // 2.804 (l'usuari: «solo iba una foto en la primera pantalla»): les altres fotos ja no hi surten ?>
    <?php if (trim((string)$c['txt']) !== ''): ?><p class="benv"><?= nl2br(h($c['txt'])) ?></p><?php endif; ?>
    <p class="benv">Fes-te <b>amic de <?= h($empresa) ?></b> i passa a recollir el teu obsequi a la botiga que vulguis, el dia que triïs. És gratuït.</p>
  </section>
  <section class="pas" data-p="2" hidden><h2><span class="num">👤</span>Les teves dades</h2>
    <div class="camps"><label class="cmp ple"><span>👤 Nom</span><input id="nom" maxlength="40" autocomplete="name" autocapitalize="words"></label>
    <label class="cmp ple"><span>📱 Telèfon mòbil</span><input id="tel" type="tel" inputmode="tel" maxlength="15" autocomplete="tel"></label>
    <label class="cmp ple"><span>🏘️ Població</span><input id="pob" maxlength="40" autocomplete="address-level2" autocapitalize="words"></label>
    <label class="cmp ple"><span>✉️ Email</span><input id="email" type="email" inputmode="email" maxlength="80" autocomplete="email" autocapitalize="off" spellcheck="false"></label></div>
    <p style="font-weight:700;margin:12px 0 4px">🎂 Edat <small class="mut">(no cal)</small></p><div class="opc" id="edat"><?php foreach (AM_EDATS as $k => $t) echo '<button type="button" data-v="' . $k . '">' . h($t) . '</button>'; ?></div>
    <p style="font-weight:700;margin:4px 0 4px">🙂 Ets… <small class="mut">(no cal)</small></p><div class="opc" id="sexe"><?php foreach (AM_SEXES as $k => $t) echo '<button type="button" data-v="' . $k . '">' . h($t) . '</button>'; ?></div>
    <input class="parany" id="web" tabindex="-1" autocomplete="off" aria-hidden="true">
    <label class="acc"><input type="checkbox" id="accepto"><span><b>Accepto la política de privacitat:</b> <?= h($empresa) ?> guarda les meves dades per a aquest obsequi. Pots demanar que les esborrem quan vulguis a qualsevol de les nostres botigues.</span></label>
  <label class="acc"><input type="checkbox" id="promo"><span>Vols que <?= h($empresa) ?> t'enviï les seves promocions? <small>(no cal)</small></span></label>
    <div class="nota"><p>📞 Amb el telèfon et reconeixem: <b>un obsequi per persona</b>.</p><p>✉️ Si poses l'email, t'hi enviarem el dia i la botiga.</p></div></section>
  <section class="pas" data-p="3" hidden><h2><span class="num">📍</span>On el recolliràs?</h2><div class="rajoles" id="bots"></div></section>
  <section class="pas" data-p="4" hidden><h2><span class="num">📅</span>Quin dia el recolliràs?</h2><div class="rajoles dies" id="dies"></div></section>
  <p class="err" id="err"></p>
<?php endif; ?>
</main>
<?php if ($obert): ?>
<div class="peu" id="peu"><button type="button" class="enr" id="enr" aria-label="Enrere">◀</button><div class="cis"><span class="ic">🎁</span><span class="t" id="tot"><?= h(mb_substr($regal, 0, 22)) ?></span></div>
  <button type="button" class="gran" id="seg">Vull el meu obsequi ▶</button></div>
<script>
(function () {
  'use strict';
  var C = <?= json_encode(['api' => $api, 'q' => $q, 'b' => $bots, 'd' => $dies], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>;
  var $ = function (i) { return document.getElementById(i); };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  var est = {p: 1, bot: C.b.length === 1 ? C.b[0].c : 0, dia: C.d.length === 1 ? C.d[0].d : '', edat: '', sexe: ''};
  function opc(id, k) { $(id).addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; est[k] = est[k] === b.dataset.v ? '' : b.dataset.v;
    Array.prototype.forEach.call($(id).children, function (x) { x.classList.toggle('on', x.dataset.v === est[k]); }); }); }
  opc('edat', 'edat'); opc('sexe', 'sexe');
  $('bots').innerHTML = C.b.map(function (b) { return '<button type="button" class="raj" data-b="' + b.c + '"><span class="ic">🏪</span><span class="nm">' + esc(b.n) + '</span></button>'; }).join('');
  $('dies').innerHTML = C.d.map(function (d) { var t = d.t.split(' '); return '<button type="button" class="raj" data-d="' + d.d + '"><span class="ds">' + esc(t[0]) + '</span><span class="nm">' + esc(t[1].slice(0, 5)) + '</span></button>'; }).join('');
  function marca() { Array.prototype.forEach.call($('bots').children, function (x) { x.classList.toggle('on', +x.dataset.b === +est.bot); });
    Array.prototype.forEach.call($('dies').children, function (x) { x.classList.toggle('on', x.dataset.d === est.dia); }); }
  $('bots').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; est.bot = +b.dataset.b; marca(); pinta(); });
  $('dies').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; est.dia = b.dataset.d; marca(); pinta(); });
  function err(t) { $('err').textContent = t || ''; }
  function dades() { return {tel: $('tel').value, nom: $('nom').value, pob: $('pob').value, email: $('email').value.trim(), edat: est.edat, sexe: est.sexe, accepto: $('accepto').checked ? 1 : 0, promo: $('promo').checked ? 1 : 0, botiga: est.bot, dia: est.dia, web: $('web').value}; }
  function mira(p) {
    if (p === 2) { var d = dades(), t = d.tel.replace(/\D/g, '').replace(/^34(?=\d{9}$)/, '');
      if (d.nom.trim().length < 2) return 'Escriu el teu nom.'; if (!/^[67]\d{8}$/.test(t)) return 'Escriu el teu telèfon mòbil (9 xifres, comença per 6 o 7).';
      if (d.pob.trim().length < 2) return 'Escriu la teva població.'; if (d.email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(d.email)) return 'L\'email no és correcte (o deixa\'l buit).';
      if (!d.accepto) return 'Has d\'acceptar la política de privacitat.'; }
    if (p === 3 && !est.bot) return 'Tria la botiga.';
    if (p === 4 && !est.dia) return 'Tria el dia.';
    return '';
  }
  function pinta() {
    Array.prototype.forEach.call(document.querySelectorAll('section.pas'), function (s) { s.hidden = +s.dataset.p !== est.p; });
    Array.prototype.forEach.call(document.querySelectorAll('#punts span'), function (s) { s.className = +s.dataset.n < est.p ? 'ja' : (+s.dataset.n === est.p ? 'on' : ''); });
    $('enr').style.visibility = est.p > 1 ? '' : 'hidden';
    $('seg').textContent = est.p === 1 ? 'Vull el meu obsequi ▶' : est.p === 4 ? '✔ Confirmar' : 'Següent ▶';
  }
  $('enr').onclick = function () { if (est.p > 1) { est.p--; err(''); pinta(); window.scrollTo(0, 0); } };
  $('seg').onclick = function () {
    var e = mira(est.p); if (e) { err(e); return; } err('');
    if (est.p < 4) { est.p++; if (est.p === 3 && C.b.length === 1) est.p++; pinta(); window.scrollTo(0, 0); return; }
    var b = $('seg'); b.disabled = true;
    fetch(C.api + '?f=fer' + C.q, {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(dades()), credentials: 'same-origin'})
      .then(function (r) { return r.json(); })
      .then(function (j) {
        b.disabled = false;
        if (j.error) { err(j.error); return; }
        $('peu').hidden = true;
        $('app').innerHTML = '<div class="fet"><div class="ic">' + (j.ja ? '🙂' : '🎉') + '</div>'
          + (j.ja ? '<h2>Ja estàs apuntat!</h2>' : '<h2>Ja ets amic de <?= h($empresa) ?>!</h2>')
          + '<p style="font-size:20px">Et esperem el <b>' + esc(j.dia) + '</b><br>a <b>' + esc(j.botiga) + '</b></p>'
          + (j.regal ? '<p style="font-size:18px">🎁 ' + esc(j.regal) + '</p>' : '')
          + (j.barres ? '<p>Digues el teu nom o ensenya aquest codi a la botiga:</p>' + j.barres : '<p>Digues el teu nom a la botiga.</p>')
          + (j.email ? '<p class="mut">✉️ T\'ho hem enviat a ' + esc(j.email) + '</p>' : '')
          + (j.prova ? '<p class="avis">🧪 AIXÒ ÉS UNA DEMO (s\'ha gravat de veritat)</p>' : '') + '</div>';
        window.scrollTo(0, 0);
      })
      .catch(function () { b.disabled = false; err('No s\'ha pogut enviar. Mira la connexió i torna-ho a provar.'); });
  };
  marca(); pinta();
})();
</script>
<?php endif; ?>
</body></html>
