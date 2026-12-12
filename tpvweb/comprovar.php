<?php
// Caixa 4.65 (12/12/2026, l'usuari: «el programa se pierde con los terminales y sus impresoras, cómo lo podríamos hacer para asegurar que no se pierda»):
// COMPROVAR AQUEST TERMINAL. Un semàfor (verd / vermell) de tot el que fa falta perquè aquest aparell treballi: quin terminal és, el programa
// fleca360 (i la seva versió), l'ordinador, la impressora de tiquets, el calaix i el programa d'impressió. Botons: Imprimir prova i Obrir calaix.
// S'hi va des de Funcions › Gestió › COMPROVAR TERMINAL i des de l'avís vermell de la Caixa.
require __DIR__ . '/inc/app.php'; require_login();

// ?prova=1: un tiquet de prova (el programa d'impressió el rep com el tiquet de venda)
if (isset($_GET['prova'])) {
    $t = "PROVA D'IMPRESSIÓ\n" . cfg('nombre') . "\n" . term_txt() . "\n" . date('d/m/Y H:i:s') . "\n\nSi es llegeix bé, la impressora\nde tiquets d'aquest terminal va bé.";
    echo '<!doctype html><html><head><meta charset="utf-8"><title>Prova</title>' . IMP_SCRIPT . '<script>window.__f360doc = "tpv_tiquet";</script></head><body style="font:16px monospace;width:72mm">'
       . '<pre id="f360text" style="white-space:pre-wrap">' . h($t) . '</pre><script>addEventListener("load", function () { setTimeout(function () { window.print(); }, 300); });</script></body></html>';
    exit;
}

$terOfi = term_oficina() !== '' ? (int)(term_actual()['em_ter'] ?? 0) : 0;
$tRow = [];
if ($terOfi) { try { $tRow = q1('SELECT * FROM `' . base_empresa() . '`.terminal WHERE em_ter = ?', [$terOfi]) ?: []; } catch (Throwable $e) {} }
head('Comprovar terminal', 'funciones.php');
?>
<style>
.cp{max-width:900px;margin:0 auto;font-size:19px}.cp h1{margin:8px 0 4px;font-size:26px}
.cp ul{list-style:none;margin:10px 0;padding:0;border:1px solid #bbb;border-radius:10px;background:#fff}
.cp li{display:flex;align-items:flex-start;gap:12px;padding:10px 14px;border-bottom:1px solid #e3e3e3}.cp li:last-child{border-bottom:0}
.cp .ll{flex:none;width:22px;height:22px;border-radius:50%;margin-top:3px;background:#bbb;box-shadow:0 0 0 2px #777 inset}
.cp li.v .ll{background:#2e9e4f;box-shadow:0 0 0 2px #1b5e20 inset}.cp li.r .ll{background:#d32f2f;box-shadow:0 0 0 2px #8a1c1c inset}.cp li.t .ll{background:#f0a020;box-shadow:0 0 0 2px #8a5a1f inset}
.cp b{display:block}.cp .d{font-size:16px;color:#333}.cp .com{font-size:15px;color:#000;background:#fff5d6;border-radius:6px;padding:3px 8px;margin-top:4px;display:inline-block}
.cp .bt{display:flex;gap:12px;flex-wrap:wrap;margin:12px 0}.cp .bt button,.cp .bt a{font:700 19px system-ui,sans-serif;padding:12px 20px;border:2px solid #8a5a1f;border-radius:10px;background:#f1e6d2;color:#000;text-decoration:none;cursor:pointer}
.cp #msg{font-weight:700;min-height:1.4em}
</style>
<div class="cp">
 <h1>🩺 Comprovar aquest terminal</h1>
 <ul id="sem">
  <li id="sTer" class="<?= $terOfi ? 'v' : (term_oficina() === '' ? 't' : 'r') ?>"><span class="ll"></span><div><b>Terminal</b><span class="d"><?= h(term_txt()) ?><?= $terOfi ? ' · terminal ' . $terOfi . ' de l\'Oficina' . (trim((string)($tRow['em_des'] ?? '')) !== '' ? ' (' . h(trim((string)$tRow['em_des'])) . ')' : '') : '' ?></span>
   <?php if (!$terOfi && term_oficina() !== ''): ?><span class="com">Aquest aparell no és cap terminal de l'Oficina: torna'l a instal·lar (Oficina › Empresa › Clau per activar un terminal).</span><?php endif; ?></div></li>
  <li id="sProg"><span class="ll"></span><div><b>Programa fleca360</b><span class="d">Mirant...</span></div></li>
  <li id="sPc"><span class="ll"></span><div><b>Ordinador</b><span class="d">Mirant...</span></div></li>
  <li id="sImp"><span class="ll"></span><div><b>Impressora de tiquets</b><span class="d">Mirant...</span></div></li>
  <li id="sCal"><span class="ll"></span><div><b>Calaix</b><span class="d">Mirant...</span></div></li>
  <li id="sCua"><span class="ll"></span><div><b>Programa d'impressió (feina d'altres aparells)</b><span class="d">Mirant...</span></div></li>
 </ul>
 <div class="bt"><button type="button" id="bProva">🖨️ Imprimir prova</button><button type="button" id="bCal">🗄️ Obrir calaix</button>
  <?php if (puede(1)): ?><a href="gestio.php?tab=comun">⚙️ Triar la impressora</a><?php endif; ?><button type="button" onclick="location.reload()">🔄 Tornar a mirar</button></div>
 <div id="msg"></div>
</div>
<script>
(async function () {
  const $ = id => document.getElementById(id);
  const posa = (id, c, d, com) => { const li = $(id); li.className = c; li.querySelector('.d').textContent = d; let x = li.querySelector('.com'); if (com) { if (!x) { x = document.createElement('span'); x.className = 'com'; li.lastElementChild.appendChild(x); } x.textContent = com; } else if (x) x.remove(); };
  let api = null; try { api = window.top.pywebview && window.top.pywebview.api && window.top.pywebview.api.lloc ? window.top.pywebview.api : null; } catch (e) {}
  // espera el programa (el pywebview posa l'api un moment després)
  for (let i = 0; !api && i < 10; i++) { await new Promise(r => setTimeout(r, 300)); try { api = window.top.pywebview && window.top.pywebview.api && window.top.pywebview.api.lloc ? window.top.pywebview.api : null; } catch (e) {} }
  let l = null; if (api) { try { l = await api.lloc(); } catch (e) {} }
  const v = l ? parseFloat(l.versio) || 0 : 0;
  if (!api) posa('sProg', 't', 'Navegador (sense el programa fleca360)', 'Amb el programa fleca360 el terminal no es perd mai i imprimeix directament. Instal·la\'l des de la pàgina d\'instal·lar.');
  else if (v < 1.24) posa('sProg', 't', 'fleca360 ' + l.versio, 'Hi ha una versió nova (1.24, guarda el terminal): torna\'l a instal·lar des de la pàgina d\'instal·lar.');
  else posa('sProg', 'v', 'fleca360 ' + l.versio);
  const agpc = <?= json_encode(trim((string)(($tRow['em_agpc'] ?? '') ?: ($tRow['em_pc'] ?? '')))) ?>;
  if (l && l.pc) posa('sPc', !agpc || agpc.toLowerCase() === String(l.pc).toLowerCase() ? 'v' : 'r', l.pc + ' · ' + ((l.impressores || []).length) + ' impressores' + (l.impressores && l.impressores.length ? ': ' + l.impressores.join(', ') : ''),
                      agpc && agpc.toLowerCase() !== String(l.pc).toLowerCase() ? 'El terminal estava lligat a l\'ordinador ' + agpc + '. Torna a carregar la Caixa i es posarà bé sol.' : '');
  else posa('sPc', 't', agpc ? agpc + ' (segons l\'Oficina)' : 'No se sap (el navegador no ho diu)');
  let m = {}; try { m = await (await fetch('../erpweb/imp_envia.php?<?= IMP_W !== '' ? 'w=' . IMP_W . '&' : '' ?>a=mira&doc=tpv_tiquet', {credentials: 'same-origin', cache: 'no-store'})).json(); } catch (e) { m = {cap: 1, motiu: 'xarxa'}; }
  if (m.cap) posa('sImp', 'r', m.motiu === 'aparell' ? 'L\'Oficina no reconeix aquest aparell com a terminal' : 'No en té cap: els tiquets surten per la finestra del navegador', <?= json_encode(puede(1) ? 'Tria-la a Funcions › Gestió › COMUNICACIONS (botó «Triar la impressora»).' : 'Demana-ho a qui té permís de Gestió.') ?>);
  else if (!+m.connectat) posa('sImp', 'r', m.imp + ' · ordinador ' + m.pc + ' NO connectat', 'Mira que aquell ordinador estigui engegat, amb el programa fleca360 (o fleca360 Impressió) obert.');
  else if (m.hi_es !== undefined && !+m.hi_es) posa('sImp', 'r', m.imp + ' · ja no és a l\'ordinador ' + m.pc, 'El Windows li ha canviat el nom o s\'ha tret: torna-la a triar.');
  else posa('sImp', 'v', m.imp + ' · ordinador ' + m.pc + ' · ' + (m.mode === 'T' ? 'tiquet de text' : 'normal'));
  if (m.cap) posa('sCal', '', 'Sense impressora de tiquets');
  else posa('sCal', +m.calaix ? 'v' : 't', +m.calaix ? 'S\'obre amb la impressora de tiquets' : 'No està marcat «Obrir calaix»', +m.calaix ? '' : 'Si hi ha calaix, marca «Obrir calaix» a Funcions › Gestió › COMUNICACIONS.');
  if (m.cap) posa('sCua', '', '—');
  else if (String(m.versio || '').indexOf('exe') === 0) {
    let e = null; if (api && api.agent_estat && l && String(l.pc).toLowerCase() === String(m.pc).toLowerCase()) { try { e = await api.agent_estat(); } catch (x) {} }
    posa('sCua', e && !e.actiu ? 'r' : (parseFloat(String(m.versio).slice(4)) >= 1.23 ? 'v' : 't'), 'Programa fleca360 ' + String(m.versio).slice(4) + ' a ' + m.pc + (e && e.darrer ? ' · darrer: ' + e.darrer : ''),
         e && e.error ? e.error : (parseFloat(String(m.versio).slice(4)) >= 1.23 ? '' : 'Amb la versió 1.23 també imprimeix el que envien les tauletes i els altres aparells.'));
  } else posa('sCua', +m.connectat ? 't' : 'r', 'fleca360 Impressió ' + (m.versio || '') + ' a ' + m.pc, 'Millor un sol programa: amb el fleca360 1.23 a aquest ordinador, el «fleca360 Impressió» ja no cal.');
  $('bProva').onclick = () => { $('msg').textContent = '🖨️ Enviant la prova...'; window.open('comprovar.php?prova=1&print=1', '_blank'); setTimeout(() => { $('msg').textContent = 'Mira si ha sortit el tiquet de prova.'; }, 3000); };
  $('bCal').onclick = async () => { if (!window.F360imp || !F360imp.calaix) { $('msg').textContent = 'Torna a carregar la pàgina.'; return; }
    $('msg').textContent = '...'; const r = await F360imp.calaix(''); $('msg').textContent = r.cap ? 'No té calaix marcat.' : r.error ? '✗ ' + r.error : '🗄️ Ordre enviada al calaix.'; };
})();
</script>
<?php foot();
