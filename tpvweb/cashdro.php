<?php
// Caixa 4.49 · Funcions › CASHDRO (09/12/2026, l'usuari: «el control de cashdro tendrá de ir en un icono nuevo en Funciones, CashDro»).
//  - Aquest terminal: té el CashDro (programa fleca360.exe o fleca360 Impressió), el fa servir el d'una altra caixa (tauleta) o cap.
//    PROVAR CONNEXIÓ, CONFIGURAR (dins de fleca360.exe = Ctrl+D) i ACTIVAT / APAGAT en aquest aparell.
//  - Quina caixa té el CashDro i atén les tauletes (inc/cashdro_remot.php). Mentre aquesta pantalla és oberta a la caixa del CashDro,
//    també les atén (CashDro.detecta → CashDro.serveix).
//  - Els darrers cobraments fets des de les tauletes.
//  - 4.50: OPERACIONS (assets/cashdro_menu.js): comptar, pagar, carregar canvi i retirar (programa fleca360 1.21).
require __DIR__ . '/inc/app.php'; require_login();
$cdmCaj = (int)($_SESSION['func_caj'] ?? 0);
$cdmNom = (string)(q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [$cdmCaj])['g_des'] ?? '');
$cdmPot = puede(6) || puede(37);   // TANCAR CAIXA o GESTIÓ (la llave maestra les obre totes)
head('CashDro', 'funciones.php');
?>
<style>
.cd{max-width:980px;margin:0 auto;font-size:18px}.cd h2{margin:18px 0 8px;font-size:21px}
.cd .cx{background:#fff;border:1px solid #ccc;border-radius:10px;padding:12px 16px}
.cd .est{font-size:22px;font-weight:bold;margin:4px 0 10px}.cd .ok{color:#1b7a1b}.cd .no{color:#b00020}.cd .gr{color:#666}
.cd button{font-size:18px;padding:10px 18px;margin:4px 8px 4px 0;border-radius:8px;border:1px solid #999;background:#f3f3f3;color:#000;cursor:pointer}
.cd button.on{background:#2e9b2e;border-color:#1b7a1b;color:#000}.cd button.off{background:#e05050;border-color:#b00020;color:#000}
.cd table{width:100%;border-collapse:collapse;font-size:16px}.cd td,.cd th{padding:6px 8px;border-bottom:1px solid #ddd;text-align:left}
.cd h3{margin:4px 0 10px;font-size:20px}.cd input,.cd select{color:#000;background:#fff;border:1px solid #999;border-radius:6px}.cd button:disabled{opacity:.5}
.cd td.n{text-align:right}.cd .msg{min-height:1.4em;margin-top:6px}.cd .mut{color:#666;font-size:15px}
</style>
<div class="cd">
  <h2>Aquest terminal · <?= h(term_txt()) ?></h2>
  <div class="cx">
    <div id="est" class="est gr">Mirant...</div>
    <div id="det" class="mut"></div>
    <div>
      <button type="button" id="bProva">🔌 PROVAR CONNEXIÓ</button>
      <button type="button" id="bConf" style="display:none">⚙️ CONFIGURAR (IP, usuari, clau)</button>
      <button type="button" id="bOnOff"></button>
    </div>
    <div id="msg" class="msg"></div>
  </div>

  <div id="opsBox" style="display:none"><h2>Operacions</h2>
  <div class="cx"><div id="opsBtns"><button type="button" id="oCom">💶 COMPTAR / QUÈ HI HA</button><button type="button" id="oPag">➖ PAGAR</button><button type="button" id="oCar">➕ CARREGAR CANVI</button><button type="button" id="oRet">🏧 RETIRAR</button></div>
    <div id="opPanel" style="margin-top:10px"></div></div></div>

  <h2>Caixa del CashDro de la botiga</h2>
  <div class="cx"><div id="mare" class="est gr">...</div>
    <div class="mut">Les tauletes cobren l'efectiu amb el CashDro de la caixa (Windows) que el té. Aquesta caixa ha d'estar oberta (pantalla de la Caixa o aquesta pantalla).</div></div>

  <h2>Cobraments des de les tauletes</h2>
  <div class="cx"><table><thead><tr><th>Hora</th><th>Terminal</th><th class="n">Import</th><th class="n">Entrat</th><th class="n">Tornat</th><th>Estat</th></tr></thead><tbody id="llista"><tr><td colspan="6" class="gr">...</td></tr></tbody></table></div>

  <div id="pendBox" style="display:none"><h2>Operacions del CashDro sense tiquet</h2>
  <div class="cx"><div id="pend"></div><div class="mut">Cobraments acabats a la màquina que la Caixa encara no ha donat per gravats. En obrir la Caixa es pregunta si el tiquet hi és.</div></div></div>
</div>
<script>window.CSRF = <?= json_encode(csrf()) ?>;</script>
<script>window.CDM = <?= json_encode(['pot' => $cdmPot, 'caj' => $cdmCaj, 'nom' => $cdmNom], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script src="assets/cashdro.js?v=4.50"></script>
<script src="assets/cashdro_menu.js?v=4.50b"></script>
<script>
(function () {
  const $ = id => document.getElementById(id), CD = window.CashDro; CD.csrf = window.CSRF;
  const es = n => (Math.round(n * 100) / 100).toFixed(2).replace('.', ',');
  const ESTATS = {P: ['Esperant la caixa', 'gr'], A: ['Començant', 'gr'], E: ['Cobrant...', 'gr'], F: ['Acabat', 'ok'], C: ['Cancel·lat', 'gr'], X: ['Error', 'no']};
  const apagat = () => { try { return localStorage.getItem('tpv_cashdro') === '0'; } catch (e) { return false; } };
  function msg(t, err) { $('msg').textContent = t || ''; $('msg').className = 'msg ' + (err ? 'no' : 'ok'); }

  async function mira() {
    $('bOnOff').textContent = apagat() ? '⛔ APAGAT EN AQUEST APARELL (tocar per activar)' : '✅ ACTIVAT EN AQUEST APARELL (tocar per apagar)';
    $('bOnOff').className = apagat() ? 'off' : 'on';
    if (apagat()) { $('est').textContent = 'CashDro apagat en aquest aparell'; $('est').className = 'est no'; $('det').textContent = "En cobrar en efectiu no es farà servir el CashDro."; $('bProva').style.display = 'none'; return; }
    $('bProva').style.display = ''; CDMenu.mostra(false);
    let loc = false; try { loc = await CD.detectaLocal(); } catch (e) {}
    $('bConf').style.display = CD.local() === 'exe' ? '' : 'none';
    if (loc) {
      CD.remot = false; CD.serveix();
      $('est').textContent = '✅ Aquest ordinador té el CashDro'; $('est').className = 'est ok';
      $('det').textContent = 'Adreça ' + (CD.ip || '?') + ' · a través de ' + (CD.local() === 'exe' ? 'el programa fleca360 (Ctrl+D per canviar-la)' : 'fleca360 Impressió') + ' · atén també els cobraments de les tauletes.';
      pendents(); CDMenu.mostra(true);
      return;
    }
    let rem = false; try { rem = await CD.detectaRemot(); } catch (e) {}
    if (rem) { $('est').textContent = '✅ Cobra amb el CashDro de ' + (CD.mare || 'la caixa mare'); $('est').className = 'est ok'; $('det').textContent = "Aquest aparell no té CashDro: en cobrar en efectiu, els diners s'entren al CashDro de la caixa."; $('bProva').style.display = 'none'; return; }
    $('est').textContent = 'Sense CashDro'; $('est').className = 'est no';
    $('det').textContent = CD.local() === 'exe' ? "Aquest ordinador no té cap CashDro configurat: toca CONFIGURAR (o Ctrl+D) i posa-hi l'adreça del CashDro. Si és una tauleta, la caixa del CashDro ha d'estar oberta."
      : (CD.error || "Ni aquest aparell té CashDro ni hi ha cap caixa de la botiga oberta amb el CashDro.");
  }
  async function pendents() {
    try {
      const j = await CD.crida('pendents', '', 10000); const ids = (j && j.ids) || [];
      $('pendBox').style.display = ids.length ? '' : 'none';
      $('pend').textContent = ids.length ? ids.length + ' operació(ns): ' + ids.join(', ') : '';
    } catch (e) {}
  }
  async function llista() {
    let j = null; try { j = await (await fetch('api.php?a=cdr_llista', {cache: 'no-store', credentials: 'same-origin'})).json(); } catch (e) {}
    if (!j || !j.ok) return;
    if (j.mare) { $('mare').textContent = '✅ ' + (j.mare.nom || ('Terminal ' + j.mare.ter)) + (j.mare.ter === j.ter ? ' (aquest terminal)' : '') + ' · atén les tauletes'; $('mare').className = 'est ok'; }
    else { $('mare').textContent = "Cap caixa amb el CashDro oberta ara: les tauletes no poden cobrar en efectiu amb el CashDro."; $('mare').className = 'est no'; }
    const l = j.llista || [];
    $('llista').innerHTML = l.length ? l.map(r => {
      const e = ESTATS[r.estat] || [r.estat, 'gr'], d = new Date((r.creat || 0) * 1000);
      const txt = e[0] + (r.estat === 'F' && !r.importat ? ' · sense tiquet encara' : '') + (r.cancel && r.estat !== 'C' ? ' · cancel·lant' : '') + (r.error ? ' · ' + r.error : '');
      const h = t => String(t).replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'})[c]);
      return '<tr><td>' + d.toLocaleDateString() + ' ' + d.toLocaleTimeString().slice(0, 5) + '</td><td>T' + (+r.ter || '') + '</td><td class="n">' + es((r.imp || 0) / 100) + ' €</td><td class="n">' + es((r.totalin || 0) / 100) + ' €</td><td class="n">' + es((r.totalout || 0) / 100) + ' €</td><td class="' + e[1] + '">' + h(txt) + '</td></tr>';
    }).join('') : '<tr><td colspan="6" class="gr">Encara cap.</td></tr>';
  }
  $('bProva').onclick = async () => {
    msg('Provant...');
    if (CD.remot) return;
    try { const r = await CD.crida('prova', '', 15000); if (r && r.ok) msg('✅ El CashDro contesta (' + (CD.ip || '') + ').'); else msg('❌ ' + ((r && r.error) || 'No contesta'), true); }
    catch (e) { msg('❌ ' + (CD.local() === 'exe' ? 'El programa fleca360 no contesta' : 'No es troba fleca360 Impressió en aquest ordinador') + ' (' + e.message + ')', true); }
  };
  $('bConf').onclick = async () => { if (!await CD.configura()) msg('Això només es pot fer dins del programa fleca360 d\'aquest ordinador (Ctrl+D).', true); else { msg('Posa-hi les dades i toca «Desar»: aquesta pantalla ho veurà sola en uns segons.'); let n = 0; const t = setInterval(async () => { await mira(); if (CD.actiu && !CD.remot || ++n > 60) clearInterval(t); }, 3000); } };
  $('bOnOff').onclick = () => { try { if (apagat()) localStorage.removeItem('tpv_cashdro'); else localStorage.setItem('tpv_cashdro', '0'); } catch (e) {} msg(''); mira(); };
  mira(); llista(); setInterval(llista, 3000);
})();
</script>
<?php foot();
