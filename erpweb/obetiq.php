<?php
// Obrador › ETIQUETA (ERP 2.551, 07/12/2026, l'usuari): es toca l'article (els de pes), es pren el pes de la balança o s'escriuen els GRAMS,
// i IMPRIMIR treu l'etiqueta amb el QR (inc/etiq_pes.php) per la impressora «Etiquetes de lot» de l'Obrador (Utilitats › Impressores).
// A sota, les etiquetes d'avui: tocar-ne una = tornar-la a imprimir (el mateix número).
require __DIR__ . '/inc/app.php';
require_login();
require_once __DIR__ . '/inc/etiq_pes.php';
require_once __DIR__ . '/../tpvweb/inc/balanzas.php';   // l'arxiu de balances és el mateix de la Caixa

if (isset($_GET['imp'])) {                              // la pàgina de l'etiqueta: ?imp=202612-17
    try {
        etp_taula();
        $f = preg_match('/^(\d{6})-(\d{1,5})$/', (string)$_GET['imp'], $m) ? etp_fila((int)$m[1], (int)$m[2]) : null;
        if (!$f) throw new RuntimeException(t('Aquesta etiqueta no existeix.'));
        echo etp_pagina($f, !empty($_GET['imprimir']), ($_GET['t'] ?? '') === '128');
    } catch (Throwable $e) {
        error_log('erpweb obetiq imp: ' . $e->getMessage());
        echo '<!doctype html><meta charset="utf-8"><p style="font:16px Arial;padding:20px;color:#b3261e">' . h($e instanceof PDOException ? motivo_bd($e) : $e->getMessage()) . '</p>';
    }
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        etp_taula();
        $f = (string)($_GET['f'] ?? '');
        if ($f === 'nova') {
            $g = (string)($_POST['g'] ?? ''); if (!preg_match('/^\d{1,5}$/', $g)) throw new RuntimeException(t('El pes ha de ser entre 1 g i 99,999 kg.'));
            $x = etp_nova((int)($_POST['art'] ?? 0), (int)$g);
            json_out(['ok' => 1, 'k' => $x['mes'] . '-' . $x['num'], 'msg' => $x['des'] . ' · ' . etp_kg((int)$x['grams']) . ' · ' . t('Lot') . ' ' . etp_lot($x)]);
        }
        if ($f === 'prova') {                          // Oficina › Articles › Crear QR
            $x = etp_prova((int)($_POST['art'] ?? 0)); $txt = etp_text_qr($x, [], '');
            json_out(['ok' => 1, 'k' => $x['mes'] . '-' . $x['num'], 'txt' => $txt, 'svg' => qr_svg($txt, 150), 'bar' => etp_128_svg(substr($txt, 0, 18), 'width:308px;height:80px;margin:0 auto')]);
        }
        if ($f === 'avui') {
            $l = q('SELECT * FROM etiq_pes WHERE mes = ? AND creat >= ? AND grams > 0 ORDER BY num DESC LIMIT 100', [(int)date('Ym'), date('Y-m-d 00:00:00')]);
            json_out(['ok' => 1, 'l' => array_map(fn($x) => ['k' => $x['mes'] . '-' . $x['num'], 'h' => substr((string)$x['creat'], 11, 5), 'd' => (string)$x['des'], 'g' => etp_kg((int)$x['grams']), 'n' => (int)$x['num']], $l)]);
        }
        json_out(['error' => 'f?'], 400);
    } catch (Throwable $e) { error_log('erpweb obetiq: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()]); }
}
$arts = []; $err = '';
try {
    etp_taula(); $us = [];
    foreach (q('SELECT art, COUNT(*) n FROM etiq_pes WHERE creat >= ? AND grams > 0 GROUP BY art', [date('Y-m-d', strtotime('-60 days'))]) as $r) $us[(int)$r['art']] = (int)$r['n'];
    foreach (etp_articles() as $a) $arts[] = ['c' => (int)$a['c'], 'd' => trim((string)$a['d']), 'p' => (float)($a['pre'] ?? 0), 'u' => $us[(int)$a['c']] ?? 0];
    usort($arts, fn($x, $y) => ($y['u'] <=> $x['u']) ?: strcoll($x['d'], $y['d']));   // primer els que més s'etiqueten (60 dies), després A-Z
} catch (Throwable $e) { error_log('erpweb obetiq: ' . $e->getMessage()); $err = motivo_bd($e); }
$bals = balanzas(); $bal = $bals[(int)(terminal_actual()['em_bal'] ?? 0)] ?? $bals[0];
$T = ['tria' => t('Tria l\'article.'), 'pes' => t('Posa el pes.'), 'cap' => t('Cap article.'), 'capE' => t('Encara no n\'hi ha cap avui.'), 'err' => t('Sense connexió amb el servidor.'),
      'zero' => t('La balança marca 0: posa-hi la peça o escriu els grams.'), 'llegint' => t('Llegint la balança...'), 'rep' => t('Tornar a imprimir aquesta etiqueta?')];
head('Etiqueta');
?>
<style>
#oe{display:grid;grid-template-columns:minmax(320px,38%) 1fr;gap:8px;height:calc(100vh - 16px);min-height:590px;font-family:system-ui,Tahoma,Arial;color:#000}
#oe button{color:#000;font-family:inherit;cursor:pointer}#oe .L,#oe .R{display:flex;flex-direction:column;gap:6px;min-height:0}
#oe .sel{background:#fffbea;border:2px solid #e2b04a;border-radius:10px;padding:8px 12px}#oe .sel b{display:block;font-size:21px;min-height:27px}
#oe .sel .g{font:700 44px/1.1 ui-monospace,monospace;text-align:right}#oe .sel small{display:flex;justify-content:space-between;font-size:16px;min-height:22px}
#oe .tec{display:grid;grid-template-columns:repeat(3,1fr);grid-auto-rows:clamp(44px,8.5vh,78px);gap:5px;flex:none}
#oe .tec button{font-size:28px;line-height:1;padding:0;font-weight:700;border:1px solid #cfc8b3;border-radius:10px;background:linear-gradient(#fff,#ece6d7)}
#oe .gran{flex:none;min-height:56px;font-size:21px;font-weight:700;border-radius:10px;border:2px solid #7f9fcf;background:linear-gradient(#f3f8ff,#d3e2f6)}
#oe .dos{display:grid;grid-template-columns:1fr 1fr;gap:6px;flex:none}#oe .dos .gran{font-size:18px;padding:4px}#oe .gran.ok{border-color:#2e7d32;background:linear-gradient(#e9f7ea,#bfe5c3)}#oe .gran:disabled{opacity:.45}
#oe .avui{flex:1;min-height:80px;overflow:auto;border:1px solid #cfc8b3;background:#fff}#oe .avui button{display:flex;gap:8px;width:100%;padding:8px;border:0;border-bottom:1px solid #e4dec9;background:none;font-size:15px;text-align:left}
#oe .avui button span:nth-child(2){flex:1}#oe .dalt{display:flex;gap:6px}#oe .dalt input{flex:1;font-size:19px;padding:9px;min-width:0}#oe .dalt a{display:flex;align-items:center;padding:0 16px;border:1px solid #b9b09a;border-radius:8px;background:#f6d5d2;color:#000;text-decoration:none;font-weight:700}
#oe .arts{flex:1;overflow:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));grid-auto-rows:78px;gap:6px;align-content:start}
#oe .arts button{border:1px solid #cfc8b3;border-radius:10px;background:linear-gradient(#fff,#ece6d7);font-size:15px;font-weight:600;padding:4px 6px;overflow:hidden}#oe .arts button small{display:block;font-weight:400}
#oe .arts button.on{background:#c8e9cb;border:2px solid #2e7d32}#oe .av{margin:0;min-height:22px;font-weight:700}#oe .av.err{color:#b3261e}
</style>
<div id="oe">
 <section class="L">
  <div class="sel"><b id="eNom"><?= h($T['tria']) ?></b><div class="g"><span id="eG">0</span> g</div><small><span id="eKg"></span><span id="eImp"></span></small></div>
  <button type="button" class="gran" id="eBal" hidden>⚖️ <?= h(t('LLEGIR LA BALANÇA')) ?></button>
  <div class="tec" id="eTec"><?php foreach (['7', '8', '9', '4', '5', '6', '1', '2', '3', '⌫', '0', 'C'] as $k) echo '<button type="button" data-k="' . $k . '">' . $k . '</button>'; ?></div>
  <div class="dos"><button type="button" class="gran ok" data-t="qr" disabled>🖨️ <?= h(t('ETIQUETA QR')) ?></button><button type="button" class="gran ok" data-t="128" disabled>🖨️ <?= h(t('ETIQUETA 128')) ?></button></div>
  <p class="av<?= $err ? ' err' : '' ?>" id="eAv" role="status"><?= h($err) ?></p>
  <b><?= h(t('Etiquetes d\'avui (toca\'n una per repetir-la)')) ?></b><div class="avui" id="eAvui"></div>
 </section>
 <section class="R">
  <div class="dalt"><input type="search" id="eQ" placeholder="<?= h(t('Buscar article (nom o codi)...')) ?>" autocomplete="off"><a href="inici.php">🚪&nbsp;<?= h(t('Sortir')) ?></a></div>
  <div class="arts" id="eArts"></div>
 </section>
</div>
<script src="../tpvweb/assets/balanza.js?v=<?= rawurlencode(ERP_VERSION) ?>"></script>
<script>
(function () {
  'use strict';
  var $ = function (i) { return document.getElementById(i); }, J = JSON.parse(<?= json_encode(json_encode(['arts' => $arts, 'bal' => $bal, 'csrf' => csrf(), 't' => $T], JSON_UNESCAPED_UNICODE), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>);
  var T = J.t, sel = null, g = '', ocupat = false, SER = 'serial' in navigator, BT = [].slice.call(document.querySelectorAll('#oe .dos [data-t]')), tip = 'qr';
  try { if (localStorage.getItem('etp_tipus') === '128') tip = '128'; } catch (x) {}   // l'últim triat: per a l'Intro i per repetir
  function avis(t, e) { $('eAv').textContent = t || ''; $('eAv').className = 'av' + (e ? ' err' : ''); }
  function net(s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function dec(n, d) { return n.toFixed(d).replace('.', ','); }
  function pinta() {
    var n = +g || 0; $('eNom').textContent = sel ? sel.c + ' · ' + sel.d : T.tria; $('eG').textContent = n;
    $('eKg').textContent = n ? dec(n / 1000, 3) + ' kg' : ''; $('eImp').textContent = sel && sel.p && n ? dec(Math.round(sel.p * n / 10 + 1e-7) / 100, 2) + ' €' : '';
    BT.forEach(function (b) { b.disabled = ocupat || !sel || !n; }); $('eBal').disabled = ocupat || !sel;
  }
  function llista() {
    var q = net($('eQ').value.trim()), w = $('eArts'); w.textContent = '';
    J.arts.filter(function (a) { return !q || net(a.d).indexOf(q) >= 0 || String(a.c).indexOf(q) === 0; }).forEach(function (a) {
      var b = document.createElement('button'); b.type = 'button'; b.dataset.c = a.c; if (sel && sel.c === a.c) b.className = 'on';
      b.textContent = a.d; var s = document.createElement('small'); s.textContent = a.c + (a.p ? ' · ' + dec(a.p, 2) + ' €/kg' : ''); b.appendChild(s); w.appendChild(b); });
    if (!w.firstChild) w.textContent = T.cap;
  }
  function post(f, d) {
    var fd = new FormData(); fd.append('csrf', J.csrf); Object.keys(d || {}).forEach(function (k) { fd.append(k, d[k]); });
    return fetch('obetiq.php?f=' + f, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { try { top.__deixaSortir(); } catch (x) {} top.location = 'login.php'; } return r.json(); }).catch(function () { return { error: T.err }; });
  }
  function avui() {
    post('avui').then(function (d) { var w = $('eAvui'); if (d.error) { avis(d.error, true); return; } w.textContent = d.l.length ? '' : T.capE;
      d.l.forEach(function (x) { var b = document.createElement('button'); b.type = 'button'; b.dataset.k = x.k; [x.h, x.d, x.g, 'nº ' + x.n].forEach(function (t) { var s = document.createElement('span'); s.textContent = t; b.appendChild(s); }); w.appendChild(b); }); });
  }
  function imprimeix(k) { var u = 'obetiq.php?imp=' + encodeURIComponent(k) + (tip === '128' ? '&t=128' : '') + '&imprimir=1'; if (window.F360imp && F360imp.marc && F360imp.marc(u, 'obr_etiqueta')) return; window.open(u, '_blank'); }
  // la balança: com la Caixa (assets/balanza.js). demanar = true (botó): si encara no s'ha triat el port, el navegador el demana
  function balanca(demanar) {
    if (!SER || ocupat || !sel) return; ocupat = true; pinta(); avis('⚖️ ' + T.llegint);
    BAL.pes(J.bal, demanar).then(function (r) { if (r.kg > 0) { g = String(Math.round(r.kg * 1000)); avis('⚖️ ' + dec(r.kg, 3) + ' kg'); } else { g = ''; avis(T.zero, true); } },
      function (e) { g = ''; avis(e.name === 'NotFoundError' ? '' : '⚖️ ' + e.message, true); }).then(function () { ocupat = false; pinta(); });
  }
  $('eArts').addEventListener('click', function (ev) { var b = ev.target.closest('[data-c]'); if (!b || ocupat) return;
    sel = J.arts.filter(function (a) { return a.c === +b.dataset.c; })[0]; g = ''; avis(''); $('eQ').value = ''; $('eQ').blur(); llista(); pinta();
    if (SER) BAL.guardat('bal').then(function (p) { if (p) balanca(false); }).catch(function () {}); });   // amb la balança ja triada, el pes entra sol
  function tecla(k) { if (ocupat) return; if (k === 'C') g = ''; else if (k === '⌫') g = g.slice(0, -1); else if ((g + k).length <= 5) g = String(+(g + k) || ''); pinta(); }
  $('eTec').addEventListener('click', function (ev) { var b = ev.target.closest('[data-k]'); if (b) tecla(b.dataset.k); });
  document.addEventListener('keydown', function (e) { if (/^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) || e.ctrlKey || e.altKey || document.querySelector('dialog[open]')) return;
    if (/^\d$/.test(e.key)) tecla(e.key); else if (e.key === 'Backspace') tecla('⌫'); else if (e.key === 'Enter') { e.preventDefault(); fes(tip); } });
  $('eBal').addEventListener('click', function () { balanca(true); });
  BT.forEach(function (b) { b.addEventListener('click', function () { fes(b.dataset.t); }); });
  function fes(x) { if (ocupat || !sel || !+g) return; tip = x; try { localStorage.setItem('etp_tipus', x); } catch (e) {} ocupat = true; pinta();
    post('nova', { art: sel.c, g: +g }).then(function (d) { ocupat = false; if (d.error) { avis(d.error, true); pinta(); return; } g = ''; pinta(); avis('✔ ' + d.msg); imprimeix(d.k); avui(); }); }
  $('eAvui').addEventListener('click', function (ev) { var b = ev.target.closest('[data-k]'); if (!b) return;
    (window.erpPregunta ? window.erpPregunta(T.rep + '\n' + b.textContent) : Promise.resolve(confirm(T.rep))).then(function (si) { if (si) imprimeix(b.dataset.k); }); });
  $('eQ').addEventListener('input', llista); $('eBal').hidden = !SER;
  llista(); pinta(); avui();
})();
</script>
<?php foot();
