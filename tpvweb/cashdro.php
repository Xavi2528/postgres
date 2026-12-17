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
/* 4.78 (13/12/2026, l'usuari: «el icono de CashDro lo hemos de enseñar diferente, con iconos para verlo mejor, y adaptarlo a la pantalla táctil») */
.cd{max-width:1180px;margin:0 auto;font-size:20px;color:#000}.cd h2{margin:16px 0 8px;font-size:23px;color:#000}
.cd .cx{background:#fff;border:1px solid #ccc;border-radius:16px;padding:14px 18px;box-shadow:0 2px 6px #0001}
.cd .est{font-size:26px;font-weight:800;margin:2px 0 6px}.cd .ok{color:#1b7a1b}.cd .no{color:#b00020}.cd .gr{color:#555}
.cd .tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px;margin-top:12px}
.cd .tiles button,.cd .tiles a{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;min-height:140px;margin:0;padding:12px 8px;border:2px solid #b9b9b9;border-radius:18px;background:linear-gradient(#fff,#ececec);box-shadow:0 3px 7px #0002;color:#000;font:800 19px system-ui,sans-serif;text-align:center;text-decoration:none;cursor:pointer;touch-action:manipulation;-webkit-tap-highlight-color:transparent}
.cd .tiles .ic{font-size:56px;line-height:1}
.cd .tiles button:active,.cd .tiles a:active{background:#ffe08a;box-shadow:inset 0 2px 5px #0003}
.cd .tiles button.on{background:linear-gradient(#e6f6e6,#c8e9cb);border-color:#2e7d32}.cd .tiles button.off{background:linear-gradient(#fdeaea,#f6c9c9);border-color:#c00}
.cd .tiles button:disabled{opacity:.45}
.cd button{font:700 20px system-ui,sans-serif;min-height:58px;padding:10px 22px;margin:6px 10px 6px 0;border-radius:12px;border:2px solid #999;background:#f3f3f3;color:#000;cursor:pointer;touch-action:manipulation}
.cd button.on{background:#c8e9cb;border-color:#2e7d32;color:#000}.cd button.off{background:#f6c9c9;border-color:#c00;color:#000}
.cd table{width:100%;border-collapse:collapse;font-size:18px}.cd td,.cd th{padding:10px 8px;border-bottom:1px solid #ddd;text-align:left}
.cd h3{margin:4px 0 10px;font-size:22px}.cd input,.cd select{color:#000;background:#fff;border:2px solid #999;border-radius:10px;font-size:22px!important;min-height:50px;padding:6px 10px!important}.cd button:disabled{opacity:.5}
.cd td.n{text-align:right}.cd .msg{min-height:1.4em;margin-top:8px;font-size:20px;font-weight:700}.cd .mut{color:#333;font-size:17px}
/* 5.38 (14/12/2026, l'usuari: «cuando abres el icono de CashDro se ha de ver todo» · «que quepa todo sin bajar»): la pantalla fa l'alçada
   de la finestra i no baixa mai; botons a l'esquerra, l'operació a la dreta. Si no hi cap, es fa petita sola (encaixa) */
html,body{overflow:hidden}
.cd{max-width:none;display:flex;flex-direction:column;height:var(--cdh,80vh);overflow:hidden}
.cd h2{margin:2px 0 6px;font-size:20px}
#vMain{flex:1;min-height:0;display:flex;flex-direction:column}#vCon{flex:1;min-height:0;overflow:hidden}
#vMain[hidden],#vCon[hidden]{display:none}
#vMain>.cx{flex:1;min-height:0;display:grid;grid-template-columns:minmax(170px,215px) 1fr;grid-template-rows:auto 1fr;gap:6px 16px;padding:10px 12px}
#vMain #est{grid-column:1/-1;font-size:22px;margin:0}
#vMain .esq{display:flex;flex-direction:column;gap:8px;min-height:0;overflow:hidden}
#vMain .esq .tiles{grid-template-columns:1fr;gap:8px;margin:0}
#vMain .esq .tiles button,#vMain .esq .tiles a{min-height:62px;flex-direction:row;justify-content:flex-start;gap:10px;padding:6px 10px;font-size:17px;text-align:left}
#vMain .esq .tiles .ic{font-size:32px}#vMain .esq .tiles p{font-size:15px}
#vMain .esq .tiles button.sel{background:linear-gradient(#fff3c4,#ffe08a);border-color:#e0a000}
#opPanel{min-height:0;overflow:hidden;border-left:2px dashed #ccc;padding-left:14px}
#opPanel:empty::before{content:'👈 Tria una operació';display:block;font-size:24px;font-weight:700;color:#555;margin-top:20px}
#opPanel h3{margin:0 0 6px}#opPanel p{margin:6px 0}
</style>
<div class="cd">
  <?php // 4.79 (l'usuari: «entrar: icono de cargar, retirar, pagar, contar y conexión; en conexión los datos IP, probar conexión y activar») ?>
  <div id="vMain">
  <h2>💶 CashDro · <?= h(term_txt()) ?></h2>
  <div class="cx">
    <div id="est" class="est gr">Mirant...</div>
    <div class="esq">
    <div id="opsBox" style="display:none"><div id="opsBtns" class="tiles"><button type="button" id="oCar"><span class="ic">➕</span>CARREGAR CANVI</button><button type="button" id="oRet"><span class="ic">🏧</span>RETIRAR</button><button type="button" id="oPag"><span class="ic">➖</span>PAGAR</button><button type="button" id="oCom"><span class="ic">🧮</span>COMPTAR<br>QUÈ HI HA</button></div></div>
    <div class="tiles"><button type="button" id="bCon"><span class="ic">🔌</span>CONNEXIÓ</button><a href="funciones.php" class="bsurt"><span class="ic">🚪</span>SORTIR</a></div>
    </div>
    <div id="opPanel"></div>
  </div>
  </div>

  <div id="vCon" hidden>
  <h2>🔌 Connexió del CashDro · <?= h(term_txt()) ?></h2>
  <div class="cx">
    <div id="estC" class="est gr"></div>
    <div id="det" class="mut"></div>
    <div class="tiles">
      <button type="button" id="bConf" style="display:none"><span class="ic">⚙️</span>DADES IP<br><small>adreça, usuari, clau</small></button>
      <button type="button" id="bProva"><span class="ic">📡</span>PROVAR CONNEXIÓ</button>
      <button type="button" id="bOnOff"></button>
      <button type="button" id="bTorna"><span class="ic">⬅️</span>TORNAR</button>
    </div>
    <div id="msg" class="msg"></div>
  </div>

  <h2>🖥️ Caixa del CashDro de la botiga</h2>
  <div class="cx"><div id="mare" class="est gr">...</div>
    <div class="mut">Les tauletes cobren l'efectiu amb el CashDro de la caixa (Windows) que el té. Aquesta caixa ha d'estar oberta (pantalla de la Caixa o aquesta pantalla).</div></div>

  <h2>📱 Cobraments des de les tauletes</h2>
  <div class="cx"><table><thead><tr><th>Hora</th><th>Terminal</th><th class="n">Import</th><th class="n">Entrat</th><th class="n">Tornat</th><th>Estat</th></tr></thead><tbody id="llista"><tr><td colspan="6" class="gr">...</td></tr></tbody></table></div>

  <div id="pendBox" style="display:none"><h2>⚠️ Operacions del CashDro sense tiquet</h2>
  <div class="cx"><div id="pend"></div><div class="mut">Cobraments acabats a la màquina que la Caixa encara no ha donat per gravats. En obrir la Caixa es pregunta si el tiquet hi és.</div></div></div>
  </div>
</div>
<script>window.CSRF = <?= json_encode(csrf()) ?>;</script>
<script>window.CDM = <?= json_encode(['pot' => $cdmPot, 'caj' => $cdmCaj, 'nom' => $cdmNom], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script src="assets/cashdro.js?v=4.50"></script>
<script src="assets/cashdro_menu.js?v=5.58.5"></script>
<script>
(function () {
  const $ = id => document.getElementById(id), CD = window.CashDro; CD.csrf = window.CSRF;
  const es = n => (Math.round(n * 100) / 100).toFixed(2).replace('.', ',');
  const ESTATS = {P: ['Esperant la caixa', 'gr'], A: ['Començant', 'gr'], E: ['Cobrant...', 'gr'], F: ['Acabat', 'ok'], C: ['Cancel·lat', 'gr'], X: ['Error', 'no']};
  const apagat = () => { try { return localStorage.getItem('tpv_cashdro') === '0'; } catch (e) { return false; } };
  function msg(t, err) { $('msg').textContent = t || ''; $('msg').className = 'msg ' + (err ? 'no' : 'ok'); }

  async function mira() {
    $('bOnOff').innerHTML = apagat() ? '<span class="ic">⛔</span>APAGAT<br><small>tocar per activar</small>' : '<span class="ic">✅</span>ACTIVAT<br><small>tocar per apagar</small>';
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
  // 4.79: dues pantalles (principal / connexió); l'estat surt a totes dues
  new MutationObserver(() => { $('estC').textContent = $('est').textContent; $('estC').className = $('est').className; }).observe($('est'), {childList: true, characterData: true, subtree: true, attributes: true});
  $('bCon').onclick = () => { $('vMain').hidden = true; $('vCon').hidden = false; scrollTo(0, 0); };
  $('bTorna').onclick = () => { $('vCon').hidden = true; $('vMain').hidden = false; scrollTo(0, 0); };
  mira(); llista(); setInterval(llista, 3000);
  // 5.38: tot a la vista sense baixar. La pantalla fa l'alçada de la finestra; si el que hi ha a la dreta (o la pantalla de connexió) no hi cap,
  // es fa més petit (zoom) fins que hi cap
  const encaixa = () => {
    [$('opPanel'), $('vCon')].forEach(el => {
      if (!el || el.offsetParent === null) return;
      el.style.zoom = 1;
      for (let i = 0; i < 3 && el.scrollHeight > el.clientHeight + 2; i++) {
        const z = parseFloat(el.style.zoom) || 1;
        el.style.zoom = Math.max(0.4, z * el.clientHeight / el.scrollHeight * 0.98).toFixed(3);
      }
    });
  };
  const alcada = () => { const cd = document.querySelector('.cd'); cd.style.setProperty('--cdh', Math.max(300, innerHeight - cd.getBoundingClientRect().top - 10) + 'px'); encaixa(); };
  let encT = 0; const encaixaAviat = () => { clearTimeout(encT); encT = setTimeout(encaixa, 60); };
  new MutationObserver(encaixaAviat).observe($('opPanel'), {childList: true, subtree: true, characterData: true});
  new MutationObserver(encaixaAviat).observe($('vCon'), {childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['hidden']});
  addEventListener('resize', alcada); alcada(); setTimeout(alcada, 300);
  // l'operació triada queda marcada a l'esquerra
  document.querySelector('#vMain .esq').addEventListener('click', e => { const b = e.target.closest('#opsBtns button'); if (!b || b.disabled) return; document.querySelectorAll('#opsBtns button').forEach(x => x.classList.toggle('sel', x === b)); });
})();
</script>
<?php foot();
