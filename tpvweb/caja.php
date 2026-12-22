<?php
require __DIR__ . '/inc/app.php'; require_login();
head('Caja', 'caja.php', true);
echo idioma_js();   // 5.34 (l'usuari): amb l'empresa en Castellano, la pantalla de venta en castellà (inc/idioma.php, assets/idioma.js)
?>
<?php // Funcionament de la botiga (fitxa Botigues de l'Oficina): PROVES en vermell o REAL en verd, a la barra de sobre del TOTAL (21/11/2026)
$modeBotiga = (directa_oficina() && !web_real()) ?(botiga_proves() ? 'proves' : 'real') : ''; ?>
<style>/* 2.48: la barra de dalt no salta de línia i amaga el que no hi cap: el text llarg (botiga · base) s'escurça amb «…» i els botons es veuen sempre */
.hdr>span:first-child{flex:1 1 auto;min-width:0;overflow:hidden;text-overflow:ellipsis}.hdr>span:not(:first-child),.hdr>button{flex:none}
#btnVisor{margin-left:4px;font-weight:700}.hdr button[hidden]{display:none!important}#btnCli[hidden],#btnPes[hidden]{display:none!important}
.movtiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px;margin:8px 0}.movtile{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:130px;padding:10px;border-radius:12px;border:2px solid #999;background:#f4f4f4;color:#000;font-size:18px;text-align:center;cursor:pointer}.movtile .ic{font-size:44px;line-height:1}.movtile small{font-size:13px;color:#000}.movtile.s0{background:#e3f4e3;border-color:#2e7d32}.movtile.s1{background:#fde4e4;border-color:#c62828}.movtile.s2{background:#e3ecfb;border-color:#1565c0}.movtile.cob{background:#fff3c4;border-color:#b8860b}/* 5.141: fora del menú */
.band b.modeb{font-size:15px;font-weight:800;letter-spacing:.08em;padding:1px 10px;border-radius:4px;color:#fff}.band b.modeb.proves{background:#c00}.band b.modeb.real{background:#1b7a1b}</style>
<div class="pos" id="pos">
  <section class="L">
    <?php // 4.45 (09/12/2026, l'usuari: «en la caixa no me pone arriba a la izquierda qué tienda es»): la botiga, davant del client i la tarifa
      $tieCx = es_multi() ? trim((string)($_SESSION['tienda_nom'] ?? '')) : trim((string)cfg('nombre')); $tieCod = (int)($_SESSION['tienda_cod'] ?? 0);
      // 4.46 (l'usuari: «en la tienda 5 no me pone el nombre de la tienda, me pone el de la empresa»): el nom de la fitxa Botigues de l'Oficina
      if ($tieCod > 0 && ($bCx = base_empresa()) !== '') { try { $rCx = q1("SELECT em_nom FROM `$bCx`.t49ten WHERE em_cod = ?", [$tieCod]); if ($rCx && trim((string)$rCx['em_nom']) !== '') $tieCx = trim((string)$rCx['em_nom']); } catch (Throwable $e) { error_log('tpvweb caja nom botiga: ' . $e->getMessage()); } }
      $tieCx = trim(($tieCod > 0 ? $tieCod . ' · ' : '') . $tieCx, ' ·');
      // 5.10 (14/12/2026, l'usuari: «en la caixa no pone dónde trabaja y qué terminal es»): sense botiga, la de la configuració; i el terminal
      if ($tieCod <= 0) { try { require_once __DIR__ . '/inc/envio.php'; $tieCx = trim('Botiga ' . (int)envio_tienda() . ' · ' . $tieCx, ' ·'); } catch (Throwable $e) {} }
      $terCx = ''; try { $tA = term_actual(); $te = (int)($tA['em_ter'] ?? 0);
        if ($te > 0 && ($bT = base_empresa()) !== '') { $rT = q1("SELECT em_des FROM `$bT`.terminal WHERE em_ter = ?", [$te]); $terCx = 'Terminal ' . $te . (trim((string)($rT['em_des'] ?? '')) !== '' ? ' · ' . trim((string)$rT['em_des']) : ''); }
        else $terCx = 'Terminal ' . (int)($tA['ter_cod'] ?? 0) . (trim((string)($tA['ter_nom'] ?? '')) !== '' ? ' · ' . trim((string)$tA['ter_nom']) : '');
      } catch (Throwable $e) { error_log('tpvweb caja terminal: ' . $e->getMessage()); } ?>
    <div class="info"><?php if ($tieCx !== ''): ?><b style="color:#000">🏪 <?= h($tieCx) ?></b> · <?php endif; ?><?php if ($terCx !== ''): ?><b style="color:#000">🖥️ <?= h($terCx) ?></b> · <?php endif; ?><span id="info">Sin cliente · Tarifa GENERAL</span></div>
    <div class="tkt"><table><thead><tr><th>DESCRIPCIÓ</th><th class="n">QUANT</th><th class="n">P.V.P</th><th class="n">TOTAL</th></tr></thead><tbody id="lines" data-notr></tbody></table></div>
    <div class="band"><small id="bandLbl"></small><b class="modeb enc" id="encBadge" hidden>ENCÀRRECS</b><b class="modeb alb" id="albBadge" hidden>ALBARANS</b><?php if ($modeBotiga): ?><b class="modeb <?= $modeBotiga ?>" title="<?= $modeBotiga === 'proves' ? 'La botiga ven amb FACWIN: aquests tiquets són de proves' : 'La botiga ven amb la web' ?>"><?= $modeBotiga === 'proves' ? 'PROVES' : 'REAL' ?></b><?php endif; ?><span id="buf"></span></div>
    <div class="rowtot">
      <button class="fx off" type="button" title="Aún no disponible"><span class="ic">🧺</span>Valoració</button>
      <button class="fx" type="button" id="btnCaj"><span class="ic">👤</span><span id="cajNom">—</span></button>
      <button class="fx total" type="button" id="btnTotal">0</button>
    </div>
    <div class="keys" id="keys">
      <button class="k fx" type="button" id="btnPark" title="Aparcar el ticket / ver tickets aparcados"><span class="ic">🅿️</span><small id="parkN"></small></button>
      <button class="k" data-k="7">7</button><button class="k" data-k="8">8</button><button class="k" data-k="9">9</button>
      <button class="k fx" type="button" id="btnImp"><span class="ic">🖨️</span>Imprimir</button>

      <button class="k fx" type="button" id="btnTar"><span class="ic">€</span><span id="tarNom">General</span></button>
      <button class="k" data-k="4">4</button><button class="k" data-k="5">5</button><button class="k" data-k="6">6</button>
      <button class="k fx" type="button" id="btnParcial" title="Cobrar solo una parte del ticket"><span class="ic">✔️</span>Parcial</button>

      <button class="k fx" type="button" id="btnEnc"><span class="ic">💬</span>Encàrrec<small id="encN"></small><small id="encW" style="display:block;font-weight:800"></small></button>
      <button class="k" data-k="1">1</button><button class="k" data-k="2">2</button><button class="k" data-k="3">3</button>
      <button class="k fx" type="button" id="btnCal"><span class="ic">🗄️</span>Calaix</button>

      <button class="k" id="btnX" style="color:#1d56a5">X</button>
      <button class="k" data-k="0">0</button><button class="k" data-k=".">.</button><button class="k" data-k="-">−</button>
      <button class="k fx" type="button" id="btnDel"><span class="ic">🗑️</span></button>
    </div>
  </section>
  <section class="R">
    <?php // 4.33 (l'usuari: «arriba solo ha de quedar Visor, Mensajes e Incidencias, y Sin cliente · Tarifa general»): la resta queda amagada; buscar un article, amb F2 ?>
    <div class="hdr"><span><span hidden><span id="hdrEmp"></span> <b id="hdrAny"></b> <span id="hdrHora"></span></span></span><?php // 5.66 (17/12/2026, l'usuari: «el número de versión se tendría de ver»; visor → Gestió › COMUNICACIONS; missatges/incidències només si n'hi ha; «un poco más a la izquierda») ?><button type="button" id="btnVisor" hidden>🖥 Visor</button><button type="button" id="btnMsg" style="color:#000;font-weight:700;margin-left:4px;background:#fff3c4" title="Missatges de l'Oficina d'avui (també els ja llegits: s'hi pot canviar el vot de l'enquesta)" hidden>📩 Missatges</button><button type="button" id="btnInc" hidden></button><button type="button" id="btnTnou" hidden style="color:#000;font-weight:800;margin-left:4px;background:#ffb4a8;border:2px solid #c62828;animation:tnouP 1s step-end infinite">⚠ Ordenador nuevo</button><span title="Versió de la Caixa" style="color:#000;font-weight:700;margin:0 9vw 0 8px">v<?= h(explode(' ', VERSION)[0]) ?></span>
    <b class="hdrBase" hidden title="Botiga i base de dades amb què treballa aquesta Caixa (per vigilar-ho)"><?php
      // 2.71 (l'usuari): a la dreta de la primera fila, la botiga i la base de dades on treballa (la de l'empresa, si la botiga hi és; si no, la seva)
      if (es_multi()) { $bE = !empty($_SESSION['en_empresa']) ? base_empresa() : ''; echo h('Botiga ' . (int)($_SESSION['tienda_cod'] ?? 0) . ' · base ' . ($bE !== '' ? $bE : ($_SESSION['tienda_db'] ?? '?')) . (cfg('real') ? '' : ' · PROVES')); }
      else echo h('base ' . (cfg('db_name') ?: cfg('db_prefix') . year()));
    ?></b></div>
    <div class="groups" id="groups" data-notr></div>
    <div class="grid5" id="grid" data-notr></div>
    <div class="bottom">
      <button class="fx" type="button" id="btnCli" hidden><span class="ic">👥</span>Clients</button>
      <button class="fx" type="button" id="btnPes" hidden title="Pulsa y toca un artículo: escribes el peso"><span class="ic">⚖️</span>Pes balança</button>
      <button class="fx" type="button" id="btnAle" title="Pulsa y toca un artículo para ver sus alérgenos"><span class="ic">🌾</span>Al·lèrgens</button>
      <button class="fx" type="button" id="btnCom" title="Pulsa y toca un artículo para ver su comentario"><span class="ic">🗨️</span>Comentari</button>
      <button class="fx" type="button" id="btnSor"><span class="ic">🚪</span>Sortir</button>
      <button class="fx" type="button" id="btnPres"><span class="ic">🕘</span>Presència</button>
      <button class="fx" type="button" id="btnFun"><span class="ic">🛠️</span>Funcions</button>
      <button class="fx" type="button" id="btnCre" hidden style="display:none"><span class="ic">💳</span>Cobros</button>
      <?php // 25/11/2026 (l'usuari): Moviment passa a Funcions (botó MOVIMENTS → caja.php?mov=1); aquí queda amagat ?>
      <button class="fx" type="button" id="btnMov"><span class="ic">👛</span>Moviments</button><?php /* 5.147 (22/12/2026, l'usuari: «abajo, lo que es Cobros se ha de volver a convertir en Moviments») */ ?>
    </div>
  </section>
</div>
<script>
// 3.78 (01/12/2026, l'usuari: «la pantalla del tablet es 1300 x 800, adapta el TPV a esta medida cuando se entra»): en entrar (i si canvia la
// mida o es gira) la caixa es fa exactament de l'alçada que queda visible sota la barra de dalt, perquè SORTIR i COBRAR es vegin sempre
(function () {
  var pos = document.getElementById('pos');
  function ajusta() {
    if (innerWidth <= 900) { pos.style.height = ''; return; }
    // innerHeight (no visualViewport): si surt el teclat de la tauleta, la caixa no s'encongeix
    pos.style.height = Math.max(380, Math.floor(innerHeight - (pos.getBoundingClientRect().top + window.scrollY) - 4)) + 'px';
  }
  addEventListener('resize', ajusta); addEventListener('orientationchange', function () { setTimeout(ajusta, 300); }); addEventListener('load', ajusta); ajusta();
})();
</script>

<div class="modal" id="mCaj"><div class="box"><div class="sortir" id="cajCerrar"><button type="button" id="cajExt" class="bext" title="Treballadors externs: fitxar entrada o sortida">🦺 EXTERNS</button><button type="button" data-close>🚪 SORTIR</button></div><h2 id="cajTit">¿Quién atiende?</h2><div id="cajList"></div></div></div>
<?php // 5.24 (l'usuari): EXTERNS, les empreses en icones i el codi del treballador ?>
<div class="modal" id="mExt"><div class="box"><div class="sortir"><button type="button" id="extTorna" hidden>◀ EMPRESES</button><button type="button" id="extCerrar">🚪 SORTIR</button></div><h2 id="extTit">🦺 Treballadors externs</h2><div id="extEmp"></div><div id="extCod" hidden><p id="extQui" style="font-size:22px;font-weight:700;color:#000;margin:4px 0 10px"></p><input id="extIn" inputmode="numeric" autocomplete="off" placeholder="El teu codi" style="font-size:30px;width:100%;box-sizing:border-box;text-align:center;padding:8px"><div id="extKeys" class="extk"></div><p id="extErr" style="color:#b00020;font-weight:700;font-size:18px"></p></div></div></div>
<div class="modal" id="mPres"><div class="box"><div class="sortir"><button type="button" id="presCerrar">🚪 SORTIR</button></div><h2>Presència</h2><p>Toca tu nombre para fichar la <b>entrada</b> o la <b>salida</b>.</p><div id="presList"></div><p id="presMsg" style="font-weight:bold"></p></div></div>
<div class="modal" id="mMov"><div class="box" style="width:min(900px,96vw);max-width:none"><div class="sortir"><button type="button" data-close>🚪 SORTIR</button></div><h2>Moviments de caixa</h2><p>En caja: <b id="movCaja">—</b></p>
  <div id="movTipos"></div>
  <div id="movForm" style="display:none"><p><b id="movTipTxt"></b></p>
    <?php // 2.93 (l'usuari): cobraments → client (amb la seva fitxa d'albarans i factures pendents); pagaments → proveïdor; import amb teclat numèric ?>
    <div id="movCliB" style="display:none;margin:0 0 8px"><button type="button" id="movCliBtn" class="sec" style="font-size:18px;padding:10px 16px">🔍 <span id="movCliLbl">Buscar cliente</span></button> <b id="movCliNom" style="font-size:18px"></b></div>
    <div id="movDocs" style="max-height:30vh;overflow:auto"></div>
    <div style="display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap">
      <div style="flex:1;min-width:240px"><label>Importe (€)<input id="movImp" inputmode="none" autocomplete="off" style="width:100%;font-size:30px;text-align:right"></label>
        <label id="movEncL">Nº encàrrec (només per tornar diners a compte)<input id="movEnc" inputmode="numeric" data-tecflot style="width:100%;font-size:20px"></label>
        <label>Descripción<input id="movTxt" maxlength="30" style="width:100%;font-size:18px"></label></div>
      <div class="movnum" id="movKeys"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k=",">,</button><button type="button" data-k="0">0</button><button type="button" data-k="bs" class="sec">⌫</button></div>
    </div>
    <p id="movErr" class="err"></p><p><button type="button" id="movOk" style="font-size:20px;padding:10px 22px">Aceptar</button> <button class="sec" type="button" id="movAtras">Atrás</button></p></div>
  <h3>Movimientos de este Z</h3><div id="movLista" style="font-size:14px"></div></div></div>
<!-- ENCÀRREC: la resta (després del a compte en efectiu) amb una altra forma de pagament -->
<div class="modal" id="mEncPag" style="z-index:9000"><div class="box"><h2>FALTA PER PAGAR <span id="encPagF"></span> €</h2><p>Amb quina forma ho paga? (l'efectiu ja és el a compte)</p>
  <div id="encPagL" class="encpagl"></div><p id="encPagErr" class="err"></p><p><button class="sec" type="button" id="encPagNo" style="font-size:20px;padding:10px 24px">TORNAR</button></p></div></div>
<style>.encpagl{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:8px}.encpagl button{font:700 20px system-ui,sans-serif;padding:16px 8px;color:#1d2fd0;background:linear-gradient(#fff,#e6e6e6);border:1px solid #999;cursor:pointer}</style>
<!-- TIQUET EN NEGATIU (devolució): el tiquet no toca l'efectiu; els diners que es tornen surten amb un MOVIMENT de sortida -->
<div class="modal" id="mDev"><div class="box"><h2 style="color:#b00020">DEVOLUCIÓ · A TORNAR <span id="devImp"></span> €</h2>
  <p>Tria el moviment de sortida de caixa:</p><div id="devTipos"></div>
  <label>Motiu<input id="devTxt" maxlength="20" style="width:100%;font-size:20px" placeholder="p. ex. pa en mal estat"></label>
  <p id="devErr" class="err"></p>
  <p><button type="button" id="devOk" style="font-size:20px;padding:12px 24px">💶 TORNAR</button> <button type="button" id="devImpB" style="font-size:20px;padding:12px 24px">🖨 TORNAR I IMPRIMIR</button> <button type="button" id="devDf" style="font-size:20px;padding:12px 24px;display:none">💳 TORNAR A LA TARGETA</button> <button class="sec" type="button" data-close style="font-size:20px;padding:12px 24px">CANCEL·LAR</button></p></div></div>
<div class="modal" id="mPark"><div class="box"><div class="sortir"><button type="button" data-close>🚪 SORTIR</button></div><h2>Tickets aparcados</h2><p class="mut" id="parkAjuda" style="margin:0 0 6px">Toca un ticket para cobrarlo. Para juntar varios, marca la casilla de cada uno.</p><div id="parkList"></div><button type="button" id="parkJunta" style="display:none;width:100%;margin-top:10px;padding:16px;font-size:21px;font-weight:800;color:#000;background:#c8e9cb;border:2px solid #2e7d32;border-radius:10px"></button><p id="parkMsg"></p></div></div>
<?php // 4.33: condicions del que es prepara a la tauleta, PDA o mòbil de Treballs a fer · 4.37: s'obre tocant la línia del tiquet ?>
<style>#mFe .box{width:min(1220px,98vw);max-width:none;max-height:97vh;overflow:auto;color:#000}#mFe button{color:#000}.fecos{display:flex;gap:14px;flex-wrap:wrap}.fee{flex:3 1 380px;min-width:0}/* 5.54 (l'usuari: «10 letras… leche en primera línea, caliente en la segunda» · «la mesa no, de momento nada»): mesa i teclat amagats */.fet{flex:1 1 100%;display:flex;align-items:center;gap:8px}.fet label[for=feTaula],.fet #feTaula,.fet #feTec{display:none}.fet #feNomL{flex:1;margin:0!important}#feNotes button.llg{font-size:12px}
#feLs{max-height:32vh;overflow:auto;border:1px solid #bbb;border-radius:8px;background:#fff}.fel{display:flex;align-items:center;gap:8px;padding:5px 8px;border-bottom:1px solid #ddd;font-size:20px;cursor:pointer}.fel.on{background:#fff3c4}.fel.no .fed{color:#666}.fel .fep{font-size:16px;font-weight:700;border:1px solid #2e7d32;background:#dff3e0;border-radius:6px;padding:3px 8px}.fel.no .fep{border-color:#aaa;background:#eee}.fel button{font-size:17px;padding:6px 10px;background:#f3efe4;border:1px solid #aaa;border-radius:6px}.fed{flex:1}.fed small{display:block;font-weight:700;background:#fff2a8;border-radius:4px;padding:1px 6px}
#fePos,#feNotes{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}#feTxt{width:100%;font-size:19px;padding:8px;margin-top:8px}#fePos button,#feNotes button{font-size:17px;font-weight:700;padding:10px 12px;background:#f3efe4;border:2px solid #bbb;border-radius:8px}#fePos button.on,#feNotes button.on{background:#c8e9cb;border-color:#2e7d32}
/* 5.53 (15/12/2026, l'usuari: «que saliesen en cuadraditos, más fácil para picarlo») */#feNotes{display:grid;grid-template-columns:repeat(auto-fill,minmax(88px,1fr));gap:6px}#feNotes button{min-height:66px;text-wrap:balance;padding:2px;font-size:17px;line-height:1.2;text-align:center;border-radius:12px;overflow-wrap:anywhere}
#feTaula{width:100%;font-size:30px;font-weight:800;text-align:center;padding:6px;box-sizing:border-box}#feTec{display:grid;grid-template-columns:repeat(3,1fr);gap:5px;margin-top:6px}#feTec button{font-size:22px;font-weight:800;padding:10px 0;background:#f3efe4;border:1px solid #aaa;border-radius:8px}
.feb{display:flex;flex-wrap:wrap;gap:10px;margin-top:12px}.feb button{flex:1 1 200px;font-size:20px;font-weight:800;padding:14px;background:#f3efe4;border:2px solid #999;border-radius:10px}.feb #feEnv{background:#c8e9cb;border-color:#2e7d32}.feb button:disabled{opacity:.45}</style>
<div class="modal" id="mFe"><div class="box"><h2 id="feTit"></h2><div class="fecos"><div class="fee"><div id="feLs"></div><div id="fePos"></div><div id="feNotes"></div><input id="feTxt" maxlength="80" autocomplete="off" data-tecflot placeholder="✎ Escribe lo que pide el cliente"></div>
  <div class="fet"><label for="feNomL"><b>Nombre</b></label><input id="feNomL" maxlength="30" autocomplete="off" spellcheck="false" data-tecflot style="width:100%;font-size:20px;font-weight:700;padding:6px;box-sizing:border-box;margin-bottom:6px"><label for="feTaula"><b>Mesa</b></label><input id="feTaula" maxlength="12" autocomplete="off"><div id="feTec"><?php foreach ([7, 8, 9, 4, 5, 6, 1, 2, 3, 'C', 0, '⌫'] as $k) echo '<button type="button">' . $k . '</button>'; ?></div></div></div>
  <div class="feb"><button type="button" id="feEnv">✔ Aceptar</button></div></div></div>
<?php // 4.38 (l'usuari: «quan demani alguna cosa per cafeteria, demana un nom per avisar la persona»): un cop per tiquet, en marcar el primer article que s'hi prepara ?>
<div class="modal" id="mFeNom" style="place-items:start center"><div class="box" style="width:min(620px,96vw);max-width:none;margin-top:3vh;color:#000"><h2>¿A nombre de quién?</h2><p style="font-size:18px;margin:0 0 8px">Para avisar a la persona cuando esté preparado.</p>
  <input id="feNomI" maxlength="30" autocomplete="off" spellcheck="false" data-tecflot aria-label="Nombre" style="width:100%;font-size:30px;font-weight:800;text-align:center;padding:8px;box-sizing:border-box"><div class="feb"><button type="button" id="feNomSi" style="color:#000;background:#c8e9cb;border-color:#2e7d32">✔ Aceptar</button><button type="button" id="feNomNo" style="color:#000">Sin nombre</button></div></div></div>
<?php // 5.125 (l'usuari: «a las 12 de la noche, si hay alguien conectado, una pantalla con unos letreros que ocupen media pantalla: estás, a la derecha no estás»):
      // ESTOY = 2 hores sense tornar a preguntar; NO ESTOY o 30 minuts sense tocar = es tanca la sessió (inc/tanca_nit.php) ?>
<div class="modal" id="mNit" style="z-index:99999;place-items:stretch;padding:0"><div style="display:flex;flex-direction:column;width:100vw;height:100vh;background:#fff;color:#000">
  <div style="padding:2vh 3vw;text-align:center"><div style="font-size:clamp(24px,4vw,44px);font-weight:800">🌙 Son más de las 12 de la noche</div>
    <div id="nitQui" style="font-size:clamp(18px,2.4vw,28px);margin-top:6px"></div><div id="nitCompte" style="font-size:clamp(16px,2vw,24px);margin-top:6px;font-weight:700"></div></div>
  <div style="flex:1;display:flex;gap:2vw;padding:0 2vw 2vh">
    <button type="button" id="nitSi" style="flex:1;font-size:clamp(40px,9vw,120px);font-weight:900;color:#000;background:#c8e9cb;border:6px solid #2e7d32;border-radius:24px">✋ ESTOY</button>
    <button type="button" id="nitNo" style="flex:1;font-size:clamp(40px,9vw,120px);font-weight:900;color:#000;background:#ffd6d6;border:6px solid #c62828;border-radius:24px">🚪 NO ESTOY</button>
  </div></div></div>
<?php // 2.99 (l'usuari): COBROS (abans Crèdit), com Cobraments i Pagaments: TIQUETS fiats, ALBARANS i FACTURES; ENTRAR DADES demana el client
      // i surt el que té per cobrar; es marca, l'import i la forma de cobrament. ?>
<div class="modal" id="mCre"><div class="box" style="width:min(900px,96vw);max-width:none"><div class="sortir"><button type="button" data-close>🚪 SORTIR</button></div><h2>Cobros</h2>
  <?php // 3.01 (l'usuari, amb fotos): 1) les tres icones · 2) el client (teclat numèric; si no existeix, el sencer) · 3) com Moviments: el client,
        //    «Pendiente de cobro · marca lo que paga», l'import amb el teclat numèric i les formes de cobrament ?>
  <div class="cretip" id="creTip"><button type="button" data-k="T">🎫<b>TIQUETS</b></button><button type="button" data-k="A">📄<b>ALBARANS</b></button><button type="button" data-k="F">🧾<b>FACTURES</b></button></div><?php // 5.158 (l'usuari): tornen les FACTURES, només les que porten el número d'aquesta botiga a Referència ?><?php // 5.89 (l'usuari: «en cobros has de sacar el icono de facturas»): les factures es cobren a l'Oficina ?>
  <div id="creV2" style="display:none">
    <div style="margin:0 0 8px"><button type="button" id="creCliBtn" class="sec" style="font-size:18px;padding:10px 16px">🔍 Buscar cliente</button> <b id="creNom" style="font-size:18px"></b></div>
    <p style="margin:6px 0 2px"><b>Pendiente de cobro</b> · marca lo que paga:</p>
    <div id="creItems" style="max-height:32vh;overflow:auto"></div>
    <div style="display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap;margin-top:8px">
      <div style="flex:1;min-width:240px"><label>Importe (€)<input id="creImp" inputmode="none" autocomplete="off" style="width:100%;font-size:30px;text-align:right"></label>
        <p style="margin:6px 0">Marcado: <b id="creSel">0,00</b> €</p>
        <p style="margin:6px 0 2px">Forma de cobro:</p><p id="creTipos" style="margin:0"></p></div>
      <div class="movnum" id="creKeys"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k=",">,</button><button type="button" data-k="0">0</button><button type="button" data-k="bs" class="sec">⌫</button></div>
    </div>
    <p><button class="sec" type="button" id="creAtras">Atrás</button></p></div>
  <p id="creErr" class="err"></p></div></div><style>.cretip{display:flex;gap:12px;margin:4px 0 12px}.cretip button{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;font-size:60px;min-height:150px;padding:14px 6px;border:3px solid #bbb;border-radius:14px;background:#f6f6f6;cursor:pointer}
.cretip button{color:#000}.cretip button b{font-size:24px;color:#000;font-weight:800}.cretip button.on{border-color:#1d5fd0;background:#e3ecfb}.cretip button[hidden]{display:none}.cretip button:disabled{opacity:.35;cursor:default}</style>
<div class="modal" id="mFun"><div class="box"><h2 id="funTit">Presència</h2><p>Contraseña de <b id="funQui"></b> (4 a 7 cifras):</p><input id="funIn" type="text" class="pwd" maxlength="9" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore inputmode="none" style="width:100%;font-size:26px;text-align:center"><p id="funErr" class="err"></p><div class="pin-k" id="funKeys"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="del" class="sec">⌫ Borrar</button><button type="button" data-k="0">0</button><button type="button" data-k="ok" class="okk">Aceptar ⏎</button></div><p><button class="sec" type="button" data-close>Cancelar</button></p></div></div>
<div class="modal" id="mTar"><div class="box"><div class="sortir"><button type="button" data-close>🚪 SORTIR</button></div><h2>Tarifa</h2><div id="tarList"></div></div></div>
<!-- CLIENT: teclat numèric per al codi; la lupa obre el teclat sencer per buscar-lo pel nom -->
<div class="modal kbm" id="mCli"><div class="box clibox"><div class="sortir"><button type="button" data-close>🚪 SORTIR</button></div><h2>Cliente</h2>
  <?php // 3.46 (l'usuari): buscar el client de tres maneres: per llista, per icones o per teclat ?>
  <div class="clivis" id="cliVis"><button type="button" data-v="L">📋 Per llista</button><button type="button" data-v="I">🔲 Per icones</button><button type="button" data-v="T" class="on">⌨ Per teclat</button></div>
  <div id="cliTot" class="clitot"><div class="clilet" id="cliLet"></div><div id="cliTotRes"></div></div>
  <form class="clibus" id="cliF" data-enter-envia><input id="cliQ" placeholder="Telèfon o codi del client" autocomplete="off" inputmode="none" spellcheck="false"><button type="button" id="cliLupa" title="Buscar pel nom (teclat sencer)">🔍</button></form>
  <?php // 2.79 (l'usuari): on es busca: aquesta botiga, les altres botigues o facturació (clients de l'Oficina); els de fora van al tiquet però no al fitxer de la botiga ?>
  <div class="cliorig" id="cliOrig" style="display:flex;gap:6px;margin-top:6px"><button type="button" data-o="B" class="on">Esta tienda</button><button type="button" data-o="A">Otras tiendas</button><button type="button" data-o="F">Facturación</button></div>
  <div class="climid"><div id="cliRes" class="clires"><p class="mut">Escriu el telèfon o el codi i prem ENTER, o toca 🔍 per buscar pel nom.</p></div>
    <div class="clinum" id="cliNum"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="bs">⌫</button><button type="button" data-k="0">0</button><button type="button" data-k="ok" class="okk">ENTER</button></div></div>
  <div id="cliTec" class="tecw" style="display:none"><div data-teclado></div></div>
  <p style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><button type="button" id="cliVar" style="display:none;font-size:18px;padding:10px 18px">👤 CLIENT VARIS (nom i telèfon)</button> <button class="sec" type="button" id="cliNo">Sin cliente</button>
    <button type="button" id="cliTecB" style="margin-left:auto;font-size:18px;padding:10px 22px;border:2px solid #222;background:#fff">⌨ Teclat sencer</button></p></div></div><?php // 3.01 (l'usuari): «Teclado Activar» ?>
<!-- BUSCAR ARTICLE (com el de clients): teclat numèric per al codi; la lupa obre el teclat sencer. Cada resultat diu on és el seu botó. -->
<div class="modal kbm" id="mBus"><div class="box clibox"><div class="sortir"><button type="button" data-close>🚪 SORTIR</button></div><h2>Buscar article</h2>
  <form class="clibus" id="busF" data-enter-envia><input id="busQ" placeholder="Codi de l'article" autocomplete="off" inputmode="none" spellcheck="false"><button type="button" id="busLupa" title="Buscar pel nom (teclat sencer)">🔍</button></form>
  <div class="climid"><div id="busRes" class="clires"></div>
    <div class="clinum" id="busNum"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="bs">⌫</button><button type="button" data-k="0">0</button><button type="button" data-k="ok" class="okk">ENTER</button></div></div>
  <div class="tecw" style="display:none"><div data-teclado></div></div></div></div>
<!-- BUSCAR TREBALLADOR (2.78, l'usuari: «com la lupa dels clients», en lloc de «Todas»): codi amb el teclat numèric, o 🔍 per buscar pel nom;
     ENTER tria (o tocar-lo a la llista) i es demana la contrasenya com sempre -->
<div class="modal kbm" id="mTre"><div class="box clibox"><div class="sortir"><button type="button" data-close>🚪 SORTIR</button></div><h2>Buscar trabajador</h2>
  <?php // 3.71 (30/11/2026, l'usuari: «en presencia la primera pantalla bien, pero la búsqueda de trabajadores está la antigua»): NORMA GENERAL,
        // tots els treballadors en el quadre de noms per ordre alfabètic i el buscador amb el teclat de lletres (sense el teclat numèric d'abans) ?>
  <form class="clibus" id="treF" data-enter-envia><input type="search" id="treQ" placeholder="Buscar por nombre o código..." autocomplete="off" inputmode="search" enterkeyhint="search" spellcheck="false" style="flex:1;font-size:18px"><button type="button" id="treLupa" hidden>🔍</button></form>
  <div class="climid"><div id="treRes" class="clires" style="max-height:62vh"></div>
    <div class="clinum" id="treNum" style="display:none"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="bs">⌫</button><button type="button" data-k="0">0</button><button type="button" data-k="ok" class="okk">ENTER</button></div></div>
  <div id="treCli" hidden></div><div id="treTec" class="tecw" style="display:none"><div data-teclado></div></div></div></div>
<!-- Preguntes pròpies en lloc de confirm()/prompt()/alert() del navegador: a Android aquests treuen la pantalla completa i, en tornar-hi, surt el rètol del navegador -->
<div class="modal" id="mDlg" style="z-index:9999"><div class="box"><h2 id="dlgTxt" style="white-space:pre-line;font-size:22px"></h2><input id="dlgIn" autocomplete="off" style="width:100%;font-size:26px"><p><button type="button" id="dlgOk" style="font-size:22px;padding:14px 30px">SÍ</button> <button class="sec" type="button" id="dlgNo" style="font-size:22px;padding:14px 30px">NO</button></p></div></div>
<!-- 3.16: PACK (Compost): tria dels articles del pack (entren a 0 €) -->
<div class="modal" id="mPack" style="z-index:9000"><div class="box"><h2 id="packTit"></h2><div id="packL" class="packl"></div><p><button class="sec" type="button" id="packNo" style="font-size:20px;padding:10px 24px">TANCAR</button></p></div></div>
<style>.packl{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin:10px 0}.packl .bt{min-height:110px}.packl .bt img{max-height:70px}.packl .bt .t{font-size:16px;font-weight:700;color:#111}.packl .bt{color:#111}</style>
<div class="modal" id="mNum"><div class="box"><h2 id="numTit"></h2><input id="numIn" inputmode="decimal" style="width:100%;font-size:26px"><p id="numErr" class="err"></p><p><button type="button" id="numOk">Aceptar</button> <button class="sec" type="button" data-close>Cancelar</button></p></div></div>
<!-- COBRAMENT com el tpvwin: TOTAL TICKET, teclat, EFECTIU / TOTAL ENTREGAT / CANVI A TORNAR, CAIXA · CAIXA/IMPRIMIR · CANCEL.LAR -->
<div class="modal" id="mPay"><div class="box cobbox">
  <div class="cobtit"><span id="payLbl">TOTAL TICKET</span><span id="payTot"></span></div>
  <div class="cobsub" id="paySub"></div>
  <div class="cobmid">
    <div class="cobkeys" id="payKeys"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="0">0</button><button type="button" data-k=".">.</button><button type="button" data-k="bs" title="Esborrar l'última xifra">⌫</button><button type="button" data-k="cl" class="cobdel" title="Esborrar l'efectiu">🗑️</button></div>
    <div class="cobcen">
      <div class="cobefe"><span>EFECTIU</span><input id="efe" inputmode="decimal" autocomplete="off" data-no-tecflot></div>
      <div class="cobrow"><span>TOTAL ENTREGAT</span><b id="payEnt"></b></div>
      <div class="cobrow canvi"><span>CANVI A TORNAR</span><b id="cambio"></b></div>
      <p id="payErr" class="err"></p>
    </div>
    <div class="cobbtn">
      <button type="button" id="payEfe"><span class="ic">👛</span>CAIXA</button><button type="button" id="payDf" style="visibility:hidden"><span class="ic">💳</span>DATÀFON</button>
      <button type="button" id="payImp"><span class="ic">🖨️</span>CAIXA/IMPRIMIR</button><button type="button" id="payNo"><span class="ic" style="color:#e00">✖</span>CANCEL.LAR</button>
    </div>
  </div></div></div>
<!-- 30 s parat al cobrament: avís gran (es treu tocant-lo) -->
<div id="avCob" class="avcob" style="display:none"><div><span class="ic">⏰</span><b>TERMINAR TICKET</b><span>POR FAVOR</span><small>Toca la pantalla para continuar</small></div></div>
<!-- FALTA PER COBRAR: l'efectiu no arriba; la resta va a la forma de pagament triada -->
<div class="modal" id="mForma"><div class="box formbox">
  <div class="formtit"><span>FALTA PER COBRAR</span><span id="formFalta"></span></div>
  <div class="formgrid" id="payOtros"></div>
  <p id="formErr" class="err"></p>
  <div class="formbot"><button type="button" id="formOk"><span class="ic" style="color:#2a2">✔</span>ACEPTAR</button><button type="button" id="formNo"><span class="ic" style="color:#e00">✖</span>CANCEL.LAR</button></div>
  <!-- en tocar un mode: «CORRECTE?» SÍ / NO -->
  <div class="formconf" id="formConf" style="display:none"><div><p id="formConfTxt"></p><p class="formconfq">CORRECTE?</p>
    <div class="formbot"><button type="button" id="formSi"><span class="ic" style="color:#2a2">✔</span>SÍ</button><button type="button" id="formNoC"><span class="ic" style="color:#e00">✖</span>NO</button></div></div></div>
</div></div>
<?php // 3.93 (03/12/2026, l'usuari: «missatges als treballadors»): missatge de l'Oficina al treballador que atén (inc/missatges.php) ?>
<div class="modal" id="mMsg" style="z-index:9500"><div class="box msgbox">
  <div class="msgcap"><b>📩 MISSATGE DE L'OFICINA</b><span id="msgN"></span></div>
  <h2 id="msgTit"></h2><div class="msgdat" id="msgDat"></div>
  <div class="msgcos"><div id="msgTxt" class="msgtxt"></div><div id="msgAdj" class="msgadj"></div></div>
  <div class="msgenq" id="msgEnq"></div>
  <label class="msgresp" id="msgRespL"><span>Escriu la resposta</span><textarea id="msgResp" rows="2" maxlength="2000" autocomplete="off"></textarea></label>
  <p class="msgerr" id="msgErr"></p>
  <div class="msgbot"><button type="button" id="msgOk">✔ LLEGIT</button><button type="button" class="sec" id="msgDesp">⏱ MÉS TARD</button><button type="button" class="sec" id="msgTanc">✖ TANCAR</button></div>
  <div class="msgllista" id="msgLl"></div>
</div></div>
<div class="modal" id="mInfo"><div class="box"><div class="sortir"><button type="button" data-close>🚪 SORTIR</button></div><h2 id="infTit"></h2><div id="infTxt" style="font-size:18px;line-height:1.4"></div></div></div>
<div class="modal" id="mParc"><div class="box" style="width:min(560px,96vw)"><h2>Cobro parcial</h2><p>Marca lo que se cobra ahora. Lo demás queda <b>aparcado</b> para cobrarlo después.</p>
  <div id="parcList" style="max-height:48vh;overflow:auto"></div><p>A cobrar ahora: <b id="parcTot">0,00</b> €</p><p id="parcErr" class="err"></p>
  <p><button type="button" id="parcOk">Cobrar lo marcado</button> <button class="sec" type="button" data-close>Cancelar</button></p></div></div>
<style>
/* Cobrament (com el tpvwin) */
#mPay{z-index:20}#mForma{z-index:21}
.avcob{position:fixed;inset:0;z-index:40;background:rgba(200,0,0,.92);display:grid;place-items:center;cursor:pointer;animation:avcob 1s ease-in-out infinite alternate}
.avcob>div{display:flex;flex-direction:column;align-items:center;gap:10px;color:#fff;text-align:center;font-family:system-ui,sans-serif;padding:20px}
.avcob .ic{font-size:clamp(60px,12vw,140px);line-height:1}.avcob b{font-size:clamp(40px,8vw,110px);font-weight:900}.avcob span:not(.ic){font-size:clamp(30px,5vw,70px);font-weight:800}.avcob small{font-size:20px;opacity:.85}
@keyframes avcob{from{background:rgba(200,0,0,.92)}to{background:rgba(255,120,0,.92)}}
#mCaj .box{width:min(980px,96vw)}
#mBus .cami{color:#1d2fd0;font-weight:700;font-size:15px}   /* on és el botó: PANADERIA / BARRES / BARRA 200 */
.kbm .clibox{width:min(900px,98vw)}
/* 3.93: missatge de l'Oficina (lletres negres, fons clar) */
#mMsg .msgbox{width:min(1100px,98vw);max-width:none;max-height:96vh;display:flex;flex-direction:column;gap:6px;color:#000}
#mMsg .msgcap{display:flex;justify-content:space-between;font:700 18px system-ui,sans-serif;background:#fff3c4;border:2px solid #e0b000;border-radius:8px;padding:6px 12px;color:#000}
#mMsg h2{margin:4px 0 0;color:#000}#mMsg .msgdat{color:#333;font-size:15px}
#mMsg .msgcos{flex:1;min-height:0;overflow:auto;display:flex;flex-direction:column;gap:10px;border:1px solid #ccc;border-radius:8px;padding:10px;background:#fff}
#mMsg .msgtxt{white-space:pre-line;font-size:22px;line-height:1.35;color:#000}
#mMsg .msgadj img{max-width:100%;max-height:60vh;display:block;margin:0 auto;object-fit:contain}
#mMsg .msgadj canvas,#mMsg .msgadj img.msgpag{display:block;width:100%;max-height:none;height:auto;margin:0 auto 8px;border:1px solid #ddd}
#mMsg .msgadj img{-webkit-touch-callout:none;-webkit-user-select:none;user-select:none}
#mMsg .msgadj a{display:inline-block;font:700 20px system-ui,sans-serif;color:#000;background:#eef4ff;border:2px solid #6b8fd6;border-radius:8px;padding:10px 18px;text-decoration:none}
#mMsg .msgresp{display:flex;flex-direction:column;gap:2px;font:600 16px system-ui,sans-serif;color:#000}#mMsg .msgresp textarea{font-size:20px;padding:6px;width:100%;box-sizing:border-box}
#mMsg .msgerr{color:#b00020;font-weight:700;margin:0;min-height:0}
#mMsg .msgbot{display:flex;gap:12px}#mMsg .msgbot button{flex:1;font:800 24px system-ui,sans-serif;padding:16px;border-radius:10px;cursor:pointer;color:#000}
#mMsg .msgenq{display:flex;flex-wrap:wrap;gap:10px}#mMsg .msgenq:empty{display:none}
#mMsg .msgenq p{width:100%;margin:0;font:600 16px system-ui,sans-serif;color:#000}
#mMsg .msgenq button{flex:1 1 220px;font:700 20px system-ui,sans-serif;padding:14px;border-radius:10px;cursor:pointer;color:#000;background:linear-gradient(#fff,#ece6d7);border:3px solid #cfc8b3;text-align:left}
#mMsg .msgenq button.on{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}
#mMsg .msgllista{display:flex;flex-wrap:wrap;gap:8px}#mMsg .msgllista:empty{display:none}
#mMsg .msgllista button{font:600 16px system-ui,sans-serif;padding:8px 12px;border-radius:8px;cursor:pointer;color:#000;background:#fff;border:2px solid #cfc8b3}
#mMsg .msgllista button.on{border-color:#e0b000;background:#fff3c4}
#mMsg #msgOk{background:linear-gradient(#e9f7ea,#c8e9cb);border:3px solid #2e7d32}
#mMsg #msgTanc{background:linear-gradient(#fff,#f3d6d6);border:3px solid #c98a8a}
/* 3.95: dependenta amb missatges sense llegir: vermell que fa pampallugues (lletra negra) */
@keyframes msgparpa{0%,100%{background:#ff4d4d;border-color:#b00000}50%{background:#ffd6d6;border-color:#ff4d4d}}
.msgparpa{animation:msgparpa 1s infinite;color:#000!important;font-weight:800}
/* 4.07: encàrrec web nou d'aquesta botiga sense mirar → botó Encàrrec verd parpellejant (lletra negra) */
@keyframes encparpa{0%,100%{background:#1fbf3a;border-color:#0a7a1e}50%{background:#c8f7d0;border-color:#1fbf3a}}
.encparpa{animation:encparpa 1s infinite;color:#000!important;font-weight:800}
tr.wnou td{background:#c8f7d0!important;font-weight:800}
/* 3.97: tot llegit o tancat → botó 📩 verd (sense pampallugues); el pas del PDF, el PDF ocupa tota la finestra */
#btnMsg.msgverd{background:#c8e9cb!important;border-color:#2e7d32!important;color:#000!important}
#mMsg .msgverpdf{font:700 18px system-ui,sans-serif;color:#000;background:#eef4ff;border:2px solid #6b8fd6;border-radius:8px;padding:8px 16px;cursor:pointer}
#mMsg.msgpaspdf .msgcos{min-height:62vh}#mMsg #msgDesp{background:linear-gradient(#fff,#ece6d7);border:3px solid #cfc8b3}
/* 3.46: per llista / per icones / per teclat */
.kbm .clivis{display:flex;gap:8px;margin:0 0 8px}.kbm .clivis button{flex:1;font:700 20px system-ui,sans-serif;padding:14px 8px;border:2px solid #9db6dc;border-radius:8px;background:#f3f8ff;cursor:pointer}
.kbm .clivis button.on{background:#fff;color:#000;border:3px solid #e09a00}
.kbm .clitot{display:none}.kbm.vis .clitot{display:block}
.kbm.vis .clibus,.kbm.vis .cliorig,.kbm.vis .climid,.kbm.vis #cliTec,.kbm.vis #cliTecB{display:none!important}
.kbm .clilet{display:flex;flex-wrap:wrap;gap:4px;margin-bottom:6px}.kbm .clilet button{min-width:44px;min-height:44px;font:800 18px system-ui,sans-serif;border:1px solid #9db6dc;border-radius:6px;background:#fff;cursor:pointer}
.kbm .clilet button.on{background:#ffe3b0;border-color:#e09a00}
#cliTotRes{max-height:58vh;overflow:auto}
#cliTotRes.ico{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:6px}
#cliTotRes.ico button{min-height:84px;font:700 16px/1.2 system-ui,sans-serif;text-transform:uppercase;border:2px solid #bbb;border-radius:8px;background:linear-gradient(#fff,#eef2f8);cursor:pointer;padding:6px}
#cliTotRes.ico button small{display:block;font-weight:400;color:#666;font-size:12px;text-transform:none}
#cliTotRes .mrow{font-size:19px;padding:12px;width:100%;text-align:left}
/* 3.69 (l'usuari, norma general): Presència amb el quadre de noms per ordre alfabètic (com Clients / Treballadors), lletra negra */
#mPres .box{width:min(1100px,96vw);max-width:none}
.presGrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:0;max-height:58vh;overflow-y:auto;border:1px solid #bdb6a3}
.presT{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:64px;padding:4px;text-align:center;background:#ece9e1;border:1px solid #c9c3b2;color:#000;font:700 16px system-ui;text-transform:uppercase;line-height:1.1;cursor:pointer;border-radius:0}
.presT small{font:600 12px system-ui;text-transform:none;color:#333;margin-top:3px}
.presT.on{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}
.presT[hidden]{display:none}
.kbm .clibus{display:flex;gap:8px}.kbm .clibus input{flex:1;font-size:26px;padding:6px 10px}
.kbm .clibus button{font-size:30px;padding:2px 18px;background:linear-gradient(#fff,#e6e6e6);border:2px outset #ccc;border-radius:6px;cursor:pointer}
.kbm .clibus button.on{background:linear-gradient(#e3f0ff,#b9d4f5);border-color:#0a6fd6}
.cliorig button{flex:1;font-size:17px;padding:8px 10px;background:linear-gradient(#fff,#e6e6e6);border:2px outset #ccc;border-radius:6px;cursor:pointer;color:#333}
.cliorig button.on{background:linear-gradient(#e3f0ff,#b9d4f5);border-color:#0a6fd6;color:#0a3f8a;font-weight:700}
.kbm .climid{display:flex;gap:12px;margin-top:8px;align-items:flex-start}
.kbm .clires{flex:1;max-height:46vh;overflow:auto;min-height:120px}.kbm .clires .mrow{font-size:19px;padding:12px}
.kbm .clinum{display:grid;grid-template-columns:repeat(3,76px);gap:5px;user-select:none;-webkit-user-select:none}
.kbm .clinum button{min-height:66px;font:800 32px system-ui,sans-serif;color:#1d56a5;background:linear-gradient(#f3f8ff,#c9d9f2);border:2px outset #9db6dc;border-radius:3px;cursor:pointer;padding:0}
.kbm .clinum .okk{font-size:16px;color:#000;background:#9fe09f}
/* 2.96: teclat numèric de l'import de Moviments, igual que el de la cerca de clients (blau) i al costat de les caselles */
.movnum{display:grid;grid-template-columns:repeat(3,76px);gap:5px;flex:none;user-select:none;-webkit-user-select:none}
.movnum button{min-height:66px;font:800 32px system-ui,sans-serif;color:#1d56a5;background:linear-gradient(#f3f8ff,#c9d9f2);border:2px outset #9db6dc;border-radius:3px;cursor:pointer;padding:0}
.movnum button.sec{font-size:26px}
.kbm.tec .clinum{display:none}.kbm.tec .clires{max-height:24vh;min-height:60px}
/* lupa: el teclat sencer, tot l'ample de la pantalla i tecles proporcionades */
.kbm.tec .clibox{width:99vw;max-width:none;max-height:98vh;padding:10px}
.kbm .tq{display:flex;flex-direction:column;gap:4px;height:clamp(240px,46vh,460px);margin-top:8px;user-select:none;-webkit-user-select:none}
.kbm .tq-f{display:flex;flex:1;gap:4px}
.kbm .tq button{flex-basis:0;min-width:0;padding:0;font:700 clamp(18px,3.6vh,34px) system-ui,sans-serif;color:#111;background:linear-gradient(#fff,#e8e8e8);border:1px solid #aaa;border-radius:5px;cursor:pointer}
.kbm .tq button.vac{visibility:hidden}.kbm .tq button.on,.kbm .tq button:active{background:#ffe08a}
@media (max-width:640px){#mCli .climid{flex-direction:column-reverse}#mCli .clinum{align-self:center}}
/* 5.18 (l'usuari: «en cobros el teclado estará en la parte baja y no se mueve al buscar por nombre; espacio entre el teclado y la búsqueda para ver rápido los nombres»):
   a Cobros (cobk) el teclat sencer sempre fix a baix i, a sobre, la casella i la llista de noms ocupant tot l'espai que queda */
#mCli.cobk #cliTec{display:block!important;position:fixed;left:0;right:0;bottom:0;height:40vh;background:#e4e4e4;padding:6px;box-sizing:border-box;z-index:60}
#mCli.cobk #cliTec .tq{height:100%;margin:0}
#mCli.cobk .clibox{position:fixed;top:0;left:0;right:0;bottom:40vh;width:auto;max-width:none;max-height:none;margin:0;border-radius:0;padding:8px 12px;box-sizing:border-box;display:flex;flex-direction:column;overflow:hidden}
#mCli.cobk .climid{flex:1;min-height:0;display:flex}#mCli.cobk .clires{flex:1;max-height:none;min-height:0;height:100%;overflow:auto}
#mCli.cobk .clinum,#mCli.cobk #cliTecB,#mCli.cobk #cliLupa,#mCli.cobk #cliVis{display:none!important}
.deuG{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.deuG .deuF{display:flex;flex-direction:column;justify-content:space-between;gap:4px;min-height:96px;margin:0;padding:10px;text-align:left;color:#000;background:#fff8e6;border:2px solid #e09a00;border-radius:10px;cursor:pointer}
.deuG .deuF .dn{font-size:19px;line-height:1.15;color:#000;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}.deuG .deuF small{font-size:14px;color:#000}.deuG .deuF .ds{font-size:22px;color:#000;text-align:right}
@media (max-width:640px){.deuG{grid-template-columns:repeat(2,minmax(0,1fr))}}
#mCli.cobk h2{margin:0 0 6px}#mCli.cobk .clires .mrow{font-size:21px;padding:12px}
/* 5.58.6 (17/12/2026, l'usuari: «cuando busquemos clientes, el teclado ha de quedar abajo de la pantalla inamovible y los clientes irán saliendo en iconos, sin mover el teclado»):
   la cerca de clients amb el teclat sencer, com Cobros: teclat fix a baix; a sobre, la casella i els clients en icones (4 per fila) ocupant l'espai que queda */
#mCli.tec:not(.vis) #cliTec{display:block!important;position:fixed;left:0;right:0;bottom:0;height:40vh;background:#e4e4e4;padding:6px;box-sizing:border-box;z-index:60}
#mCli.tec:not(.vis) #cliTec .tq{height:100%;margin:0}
#mCli.tec:not(.vis) .clibox{position:fixed;top:0;left:0;right:0;bottom:40vh;width:auto;max-width:none;max-height:none;margin:0;border-radius:0;padding:8px 12px;box-sizing:border-box;display:flex;flex-direction:column;overflow:hidden}
#mCli.tec:not(.vis) .climid{flex:1;min-height:0;display:flex}#mCli.tec:not(.vis) .clires{flex:1;max-height:none;min-height:0;height:100%;overflow:auto}
#mCli.tec:not(.vis) h2{margin:0 0 6px}#mCli.tec #cliTecB{display:none}#mCli.tec:not(.vis) .clivis{margin:0 0 6px}#mCli.tec:not(.vis) .clivis button{padding:8px}
#mCli.tec:not(.vis) .clibox>p:last-child{margin:6px 0 0}
.cliG{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.cliG .cliT{display:flex;flex-direction:column;justify-content:space-between;gap:4px;min-height:78px;margin:0;padding:8px 10px;text-align:left;color:#000;background:#eef5ff;border:2px solid #9db6dc;border-radius:10px;cursor:pointer}
.cliG .cliT b{font-size:19px;line-height:1.15;color:#000;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}.cliG .cliT small{font-size:14px;color:#000}
.cliG .cliT:active{background:#ffe08a}
@media (max-width:640px){.cliG{grid-template-columns:repeat(2,minmax(0,1fr))}}
#mCaj .sortir{gap:10px}#mCaj .sortir .bext{background:linear-gradient(#fff8e6,#ffe3b0);border:2px solid #e09a00;color:#000}
#mExt .box{width:min(820px,96vw)}#mExt .sortir{gap:10px}
#extEmp .extG{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}@media (max-width:640px){#extEmp .extG{grid-template-columns:repeat(2,minmax(0,1fr))}}
#extEmp .extE{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;min-height:120px;padding:10px;font:700 18px system-ui,sans-serif;color:#000;background:#fff8e6;border:2px solid #e09a00;border-radius:10px;cursor:pointer;text-align:center}#extEmp .extW.on{background:#d9f5d9;border-color:#2e7d32}#extEmp .extE .ic{font-size:44px;line-height:1}#extEmp .extE small{font-size:14px;color:#000;font-weight:600}
.extk{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:10px}.extk button{font:700 28px system-ui,sans-serif;padding:14px 0;color:#000;background:linear-gradient(#fff,#e6e6e6);border:1px solid #999;border-radius:8px;cursor:pointer}.extk button.ok{background:#c8e9cb;border-color:#2e7d32}
#mCaj .cajicons{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;margin-top:8px}
#mCaj .cajicons button{display:flex;flex-direction:column;align-items:center;gap:6px;min-height:130px;padding:10px 6px;font:700 18px system-ui,sans-serif;color:#1d2fd0;background:linear-gradient(#fff,#e6e6e6);border:2px outset #ccc;border-radius:6px;cursor:pointer}
#mCaj .cajicons button .ic{font-size:54px;line-height:1}
#mCaj .cajicons button.on{background:linear-gradient(#e3f0ff,#b9d4f5);border-color:#0a6fd6}   /* per damunt de la fitxa de l'encàrrec (a compte) */
#mPay .cobbox{width:min(1250px,98vw);background:#fdf0cc;border:3px solid #f5a95b;border-radius:4px;padding:10px;font-family:system-ui,sans-serif}
#mPay .cobtit{display:flex;justify-content:center;gap:28px;background:#fde9b4;border:1px solid #d9c89a;font:800 clamp(24px,3.4vw,38px) system-ui,sans-serif;padding:6px}
#mPay .cobsub{text-align:center;font-weight:700;color:#0a0;min-height:1.2em;margin:4px 0}
#mPay .cobmid{display:grid;grid-template-columns:minmax(220px,300px) 1fr auto;gap:22px;align-items:start;margin-top:8px}
#mPay .cobkeys{display:grid;grid-template-columns:repeat(3,1fr);gap:4px;user-select:none;-webkit-user-select:none}
#mPay .cobkeys button{min-height:72px;font:800 44px system-ui,sans-serif;color:#1d56a5;background:linear-gradient(#f3f8ff,#c9d9f2);border:2px outset #9db6dc;border-radius:3px;cursor:pointer;padding:0}
#mPay .cobkeys .cobdel{grid-column:1/-1;font-size:32px;background:linear-gradient(#fff,#e6e6e6)}
#mPay .cobcen{display:flex;flex-direction:column;gap:22px;padding-top:10px}
#mPay .cobefe{display:flex;align-items:center;justify-content:space-between;gap:12px;font:800 clamp(22px,2.6vw,34px) system-ui,sans-serif;padding-left:60px}
#mPay .cobefe input{width:180px;font:700 30px system-ui,sans-serif;text-align:right;border:2px inset #999;background:#fff;padding:4px 8px}
#mPay .cobrow{display:flex;justify-content:space-between;align-items:center;gap:12px;border:1px solid #bbb;background:#fff8e6;padding:6px 10px;font:800 clamp(22px,2.6vw,34px) system-ui,sans-serif}
#mPay .cobrow.canvi{color:#1d2fd0;background:#fde9b4}#mPay .cobrow.canvi.on{background:#ffe08a;outline:3px solid #f5a95b}
#mPay .cobbtn{display:grid;grid-template-columns:repeat(2,minmax(150px,190px));gap:20px 12px;padding-top:10px}
#mPay .cobbtn button,#mForma .formbot button{display:flex;flex-direction:column;align-items:center;gap:4px;min-height:86px;font:700 16px system-ui,sans-serif;color:#1d2fd0;background:linear-gradient(#fff,#e6e6e6);border:2px outset #ccc;border-radius:3px;cursor:pointer}
#mPay .cobbtn .ic,#mForma .formbot .ic{font-size:32px;line-height:1}
@media (max-width:900px){#mPay .cobmid{grid-template-columns:1fr}#mPay .cobefe{padding-left:0}#mPay .cobbtn{grid-template-columns:repeat(3,1fr)}#mPay .cobbtn>span{display:none}}
/* FALTA PER COBRAR */
#mForma .formbox{position:relative;width:min(1250px,98vw);min-height:min(640px,92vh);background:#f0f0f0;border-radius:2px;padding:0}
#mForma .formtit{display:flex;gap:16vw;padding:14px 34px 40px;border-bottom:2px solid #999;font:800 clamp(22px,2.4vw,30px) system-ui,sans-serif;color:#e00}
/* 2.89 (l'usuari): les formes de cobrament amb la mateixa proporció i colors que les dependentes de l'entrada */
#mForma .formgrid{display:grid;grid-template-columns:repeat(5,minmax(0,218px));gap:8px;margin:24px 54px}
#mForma .formgrid button{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;min-height:84px;font:600 17px system-ui,sans-serif;color:#222;background:linear-gradient(#fffbea,#f3e2a6);border:1px solid #b08a22;border-radius:8px;cursor:pointer;padding:10px 6px;overflow:hidden}
#mForma .formgrid button .ic{font-size:24px;line-height:1}
#mForma .formgrid button.on{background:#b9f0bc;color:#000;border-color:#1b5e20}
#mForma .formbot{display:flex;gap:6px;justify-content:center;margin:30px 0 20px}#mForma .formbot button{width:174px;min-height:80px}
#mForma .formconf{position:absolute;inset:0;background:rgba(0,0,0,.35);display:grid;place-items:center}
#mForma .formconf>div{background:#fff;border:3px solid #f5a95b;padding:18px 26px;text-align:center;font:700 22px system-ui,sans-serif}
#mForma .formconfq{font-size:30px;color:#1d2fd0;margin:8px 0}
@media (max-width:900px){#mForma .formgrid{grid-template-columns:repeat(2,1fr);margin:12px}}

#mEnc .encbox{width:min(1200px,98vw);height:94vh;display:flex;flex-direction:column;background:#fde9b4}
#mEnc .enctit{display:flex;gap:8px;align-items:center;flex-wrap:wrap;color:#1d2fd0;margin:0 0 6px}
#mEnc .enctit input{font-size:16px}
#mEnc .enctitd{display:grid;grid-template-columns:1fr auto 1fr;align-items:center}
#mEnc .enctc{display:flex;gap:10px;align-items:center;justify-self:center}#mEnc .enctc button{font-size:20px;padding:4px 14px}
#mEnc .encdt{font-size:26px;white-space:nowrap}#mEnc .enctr{justify-self:end;display:flex;gap:6px;align-items:center}
@media (max-width:820px){#mEnc .enctitd{grid-template-columns:1fr}#mEnc .enctl,#mEnc .enctr{justify-self:center}#mEnc .enctl{order:3}}
#mEnc .encmid{flex:1;display:flex;gap:8px;min-height:0}
#mEnc .enctab{flex:1;overflow:auto;background:#fff;border:1px solid #999}
#mEnc table.encl{width:100%;border-collapse:collapse;font:600 15px system-ui,sans-serif}
#mEnc table.encl th{position:sticky;top:0;background:#c8c8c8;color:#1d2fd0;text-align:left;padding:3px 5px;cursor:pointer;white-space:nowrap}
#mEnc table.encl th.acom{background:#e00;color:#1d2fd0}
#mEnc table.encl td{padding:3px 5px;border-bottom:1px solid #ddd;white-space:nowrap}
#mEnc .n{text-align:right}
#mEnc #encLista tr{cursor:pointer}#mEnc #encLista tr.serv td{color:#00b000}#mEnc #encLista tr.prep td{color:#e00000;font-weight:700}#mEnc #encLista tr.plan td{color:#7b1fa2}#mEnc #encLista tr.web td{color:#0057b8}#encLista tr.alb td{color:#e65100;font-weight:700}.malb{display:inline-block;background:#ffcc80;color:#000;border:1px solid #e65100;border-radius:6px;padding:0 5px;font-size:12px;font-weight:800;margin-right:4px}.mwb{display:inline-block;background:#d6e9ff;color:#000;border:1px solid #0057b8;border-radius:6px;padding:0 5px;font-size:12px;font-weight:800;margin-right:4px}.mob{display:inline-block;background:#ffe2c2;color:#000;border:1px solid #c96a00;border-radius:6px;padding:0 5px;font-size:12px;font-weight:800;margin-right:4px}
#mEnc .enlleg{display:flex;gap:14px;font:600 13px system-ui,sans-serif;margin:4px 2px 0}#mEnc .enlleg span::before{content:'■ '}
#mEnc #encLista tr.on td{background:#cfe3ff;color:#000}
#mEnc .encesq{flex:1;min-width:0;min-height:0;display:flex;flex-direction:column}
/* botons de la dreta: tota l'alçada de la pantalla, repartits i grans */
#mEnc .encbtn{width:clamp(170px,17vw,230px);display:flex;flex-direction:column;gap:6px;min-height:0;overflow-y:auto}
#mEnc .encbtn button{flex:1 1 0;min-height:52px;font-size:18px!important}
#mEnc .encbtn #encUp,#mEnc .encbtn #encDown{font-size:28px!important}
#mEnc .encbtn #encTiq{font-size:22px!important;border:2px solid #080;flex-grow:1.4}
#mEnc .encbtn button,#mEnc .encbot button{font-size:15px;font-weight:700;color:#1d2fd0;background:linear-gradient(#fff,#e6e6e6);border:1px solid #999;padding:8px 4px}
#mEnc .encdet{display:flex;gap:10px;margin-top:6px;height:24vh}
#mEnc .encdet>div{background:#ffffe8;border:1px solid #999;overflow:auto}
/* botons de baix: una línia més alts */
#mEnc .encbot{display:grid;grid-template-columns:repeat(auto-fit,minmax(105px,1fr));gap:6px;margin-top:6px}
#mEnc .encbot button{min-height:62px;padding:12px 4px}
@media (max-height:760px){#mEnc .encbtn{gap:4px}#mEnc .encbtn button{min-height:40px;font-size:15px!important}#mEnc .encbtn #encTiq{font-size:18px!important}#mEnc .encbot button{min-height:50px;padding:8px 4px;font-size:13px}#mEnc .encdet{height:20vh}}
#mEnc .encbox{overflow:auto}
@media (max-width:820px){#mEnc .encmid{flex-direction:column;min-height:40vh}#mEnc .encbtn{width:auto;flex-direction:row;flex-wrap:wrap}#mEnc .encbtn button{flex:1 1 100px}#mEnc .encdet{height:auto;min-height:18vh}}
</style>
<div class="modal" id="mEnc"><div class="box encbox"><div class="sortir"><button type="button" data-close>🚪 SORTIR</button></div>
  <div id="encV1" style="display:flex;flex-direction:column;flex:1;min-height:0">
    <h2 class="enctit enctitd"><span class="enctl"><input id="encQ" placeholder="🔍 client (nom, telèfon o nº)" readonly inputmode="none" style="width:220px;cursor:pointer;background:#fff"></span>
      <span class="enctc"><button type="button" class="sec" id="encAnt" title="Dia anterior">◀</button><span class="encdt"><b class="encrot">ENCÀRRECS</b> <span id="encDia"></span></span><button type="button" class="sec" id="encSeg" title="Dia següent">▶</button></span>
      <span class="enctr"><input type="date" id="encFecD" title="Canviar dia"> <button type="button" class="sec" id="encHoy">Avui</button></span></h2>
    <!-- a l'esquerra, tot de la mateixa amplada: la llista, la llegenda i les línies + la fitxa (SERVIT); a la dreta, tota l'alçada per als botons grans -->
    <div class="encmid">
     <div class="encesq">
      <div class="enctab"><table class="encl"><thead><tr><th data-o="doc">NUM.</th><th data-o="caj">CAIXER/A</th><th data-o="cli" class="n">CLI.</th><th data-o="n">CLIENT</th><th data-o="t" class="n">TOTAL</th><th data-o="efe" class="acom n">A Compte</th><th data-o="h">HORA</th><th>TEL.</th><th class="n">Pers.</th></tr></thead><tbody id="encLista"></tbody></table></div>
      <div class="enlleg"><span style="color:#111">Fet a mà</span><span style="color:#7b1fa2">📅 De la plantilla</span><span style="color:#e00000;font-weight:700">Preparat</span><span style="color:#00b000">Entregat</span></div>
      <div class="encdet"><div style="flex:1"><table class="encl" id="encLin"></table></div><div style="flex:1;padding:6px" id="encInf"></div></div>
     </div>
      <div class="encbtn"><button type="button" id="encTiq" style="color:#080">🎫 A TIQUET</button><button type="button" id="encUp">⬆</button><button type="button" id="encDown">⬇</button>
        <button type="button" id="encSer">✔ MARCAR SERVIT</button><button type="button" id="encFil" title="Quins encàrrecs es veuen">VEURE: TOTS</button><button type="button" id="encImp">🖨 IMPRIMIR</button></div>
    </div>
    <div class="encbot"><button type="button" class="bad" id="encAnu">🗑 ANUL·LAR ENCARREC</button><button type="button" id="encBus">🔍 BUSCAR nº</button><button type="button" id="encNou">💬 ENTRAR ENCARREC</button><button type="button" id="encMod">📌 MODIFICAR</button>
      <button type="button" id="encGen">⚙ GENERAR ENCARRECS</button><button type="button" id="encPlan">📅 PLANTILLA ENCARRECS</button><button type="button" data-close>🚪 SORTIR</button></div>
  </div>
  <div id="encV4" style="display:none;flex-direction:column;flex:1;min-height:0">
    <h2 class="enctit">PLANTILLA ENCARRECS <b id="plNom" style="color:#000"></b>
      <span style="margin-left:auto;display:flex;gap:6px"><button type="button" class="sec" id="plBus">🔍 CANVIAR CLIENT</button><button type="button" class="sec" id="plTorna">◂ ENCARRECS</button></span></h2>
    <div id="plRes" class="enctxl" style="display:none"></div>
    <div id="plCli" class="plcli" style="display:none"><div class="plclibox">
      <h2 style="margin:0;color:#1d2fd0">CLIENT DE LA PLANTILLA</h2>
      <input id="plCq" placeholder="Nom o telèfon del client" autocomplete="off" autocapitalize="characters" spellcheck="false">
      <div id="plCres" class="plcres"><p class="mut">Escriu el nom o el telèfon (o el codi).</p></div>
      <div data-teclado></div>
      <p style="margin:0;text-align:center"><button type="button" id="plCnou" style="color:#000;background:#c8e9cb;border:2px solid #2e7d32;font-size:18px;font-weight:700;padding:10px 18px">➕ CLIENT NOU</button> <button type="button" class="sec" id="plCx">✖ TANCAR</button></p>
    </div></div>
    <div class="plmid">
      <div class="pllst"><table class="encl"><thead><tr><th>CLIENT</th><th>DIES</th></tr></thead><tbody id="plClis"></tbody></table></div>
      <div class="plsem" id="plSem"><p style="padding:20px;font-size:18px">Tria un client de la llista o busca'l per posar-li la plantilla.</p></div>
    </div>
    <div class="plvac" id="plVac" style="display:none"><label class="chk"><input type="checkbox" id="plVacOn"> VACANCES</label>
      <span id="plVacF">del <input type="date" id="plVa1"> al <input type="date" id="plVa2"></span><button type="button" id="plVacOk">✔ Desar vacances</button><small>Entre aquestes dates no es generen els seus encàrrecs.</small></div>
  </div>
  <div id="encV5" style="display:none;flex-direction:column;flex:1;min-height:0">
    <h2 class="enctit">PLANTILLA <span id="pfTit"></span> <b id="pfTot" style="margin-left:auto;font-size:20px"></b></h2>
    <div class="encf"><div class="encc"><label>HORA LLIURAMENT<input id="pfHor" type="time"></label><label class="chk" title="Si es genera un festiu amb data, aquest client també hi surt"><input type="checkbox" id="pfFes"> FESTIU (també els festius)</label></div>
      <div class="encc pfcopc"><b style="color:#1d2fd0;font-size:17px">REPETIR TAMBÉ ALS ALTRES DIES?</b>
        <div class="pfrap"><button type="button" data-cr="tots">TOTS ELS DIES</button><button type="button" data-cr="lab">DILLUNS A DIVENDRES</button><button type="button" data-cr="cap">CAP</button></div>
        <div id="pfCop" class="pfcop"></div></div></div>
    <p style="margin:6px 0"><button type="button" class="sec" id="pfExtB" style="font-size:13px">EXTRES ▸</button> <small id="pfExtN"></small></p>
    <div id="pfExt" style="display:none">   <!-- les línies només per posar extres (una altra quantitat entre dues dates); amagades de primer -->
    <div class="enctab"><table class="encl"><thead><tr><th>ARTICLE</th><th class="n">QUANT.</th><th class="acom">EXTRA quant.</th><th class="acom">des del</th><th class="acom">fins al</th></tr></thead><tbody id="pfLin"></tbody></table></div>
    <p style="margin:6px 0"><small>EXTRA: entre les dues dates es posa aquesta quantitat en lloc de la normal (quan ha passat, s'esborra sola).</small></p></div>
    <?php // 5.09 (14/12/2026, l'usuari: «els textes a la plantilla d'encàrrecs no surten, no es poden posar?» + «un texto libre si no hay el letrero»): les
          // 12 línies de text, com a l'encàrrec (📝 = Textes Encàrrecs o text lliure; tocar la línia = teclat); en generar, passen a l'encàrrec ?>
    <p style="margin:6px 0"><b style="color:#1d2fd0">TEXTOS</b> <small>(📝 tria un text o escriu-lo; surten a l'encàrrec quan es genera)</small></p>
    <div class="enctx" id="pfTx"></div><div id="pfTxL" class="enctxl" style="display:none"></div>
    <div class="encc" style="flex-direction:row;justify-content:center;margin-top:auto"><button type="button" id="pfOk" style="font-size:18px">✔ DESAR PLANTILLA</button><button type="button" class="bad" id="pfNo">✖ SORTIR SENSE DESAR</button></div>
  </div>
  <div id="encV6" style="display:none;padding:10px 20px;flex:1;min-height:0;overflow:auto">
    <h2 style="color:#1d2fd0">GENERAR ENCARRECS DE LA PLANTILLA</h2>
    <p style="font-size:18px;margin:4px 0"><b>Toca els dies que vols generar</b></p>
    <div class="gnf"><button type="button" data-gp="1">DEMÀ</button><button type="button" data-gp="3">PROPERS 3 DIES</button><button type="button" data-gp="5">PROPERS 5 DIES</button><button type="button" data-gp="0">TREURE-HO TOT</button></div>
    <div class="gncal" id="gnCal"></div>
    <p class="gnlleg"><span><b class="gnM">M</b> Encàrrecs fets a mà</span><span><b class="gnW">W</b> Encàrrecs de la web</span><span><b class="gnP">P</b> Plantilla ja generada</span><span><b class="gnA">A</b> Obsequis dels Amics</span><button type="button" id="gnMes">+ 4 setmanes</button></p>
    <div id="gnSel"></div>
    <label class="chk" style="font-size:17px"><input type="checkbox" id="gnRep"> Crear-lo també als clients que ja tenen encàrrec aquell dia</label>
    <p class="gnpeu"><button type="button" id="gnOk">⚙ GENERAR</button> <button type="button" class="sec" id="gnNo">Tornar</button></p>
    <div id="gnRes" style="font-size:17px"></div>
  </div>
  <div id="encV2" style="display:none;flex-direction:row;flex:1;min-height:0;gap:10px">
   <div class="encv2l">
    <div class="encf"><div class="encc"><div><b id="encTit">TOTAL ENCARREC</b> <b id="encTot" style="float:right;font-size:20px"></b></div>
        <label>DINERS A COMPTE<input id="encAcu" class="encn" inputmode="none" autocomplete="off" style="width:110px"></label><label>HORA LLIURAMENT<input id="encHor" class="encn" inputmode="none" autocomplete="off" placeholder="hh:mm" maxlength="5" style="width:90px"></label></div>
      <div class="encc"><label>NOM<span><input id="encNom" maxlength="25" inputmode="none" autocomplete="off" readonly style="width:230px;cursor:pointer;background:#fff" placeholder="toca per buscar o escriure"> <button type="button" class="sec" id="encCli" title="Buscar el client o posar un nom lliure (VARIS)">👥 CLIENT</button></span></label><small id="encCliN" style="color:#080;font-weight:700"></small><label>TELEFON<input id="encTel" class="encn" maxlength="12" inputmode="none" autocomplete="off" style="width:150px"></label>
        <label>Persones<input id="encPer" class="encn" inputmode="none" autocomplete="off" style="width:60px"></label><label>Data<input id="encFec" type="date"></label>
        <label class="chk"><input type="checkbox" id="encImpC"> IMPRIMIR Client</label><label class="chk"><input type="checkbox" id="encImpO"> IMPRIMIR OBRADOR</label></div>
      <div class="encc" style="justify-content:center"><button type="button" id="encOk" style="font-size:18px">✔ ACEPTAR</button><button type="button" class="sec" id="encAtras">✖ TORNAR</button></div></div>
    <div class="enctx" id="encTx"></div>
    <div id="encTxL" class="enctxl" style="display:none"></div>
   </div>
   <!-- teclat numèric al lateral: escriu a la casella numèrica tocada (a compte, hora, telèfon, persones) -->
   <div class="encnum" id="encNum"><div class="encnumq" id="encNumQ">A COMPTE</div>
     <button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button>
     <button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button>
     <button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button>
     <button type="button" data-k=",">,</button><button type="button" data-k="0">0</button><button type="button" data-k="bs">⌫</button>
     <button type="button" data-k="cl" class="encnc">C</button><button type="button" data-k="ok" class="encnok">SEGÜENT ⏎</button></div>
  </div>
  <!-- NOM / TEXTOS: teclat sencer gran al mig de la pantalla; per al nom, cerca de clients i VARIS (nom lliure) -->
  <div id="encKb" class="enckb" style="display:none"><div class="enckbbox">
    <h2 id="encKbT" style="margin:0;color:#1d2fd0">NOM DEL CLIENT</h2>
    <form id="encKbF" data-enter-envia style="display:flex"><input id="encKbQ" maxlength="36" autocomplete="off" autocapitalize="characters" spellcheck="false" inputmode="none" style="flex:1"></form>
    <div id="encKbR" class="plcres"></div>
    <div data-teclado></div>
    <p style="margin:0;display:flex;gap:10px;justify-content:center"><button type="button" id="encKbV" style="font-size:20px;padding:10px 26px">✔ VARIS (nom lliure)</button><button type="button" class="sec" id="encKbX" style="font-size:20px;padding:10px 26px">✖ TANCAR</button></p>
  </div></div>
  <div id="encV3" style="display:none;padding:30px"><h2 style="color:#1d2fd0">ENTRAR ENCARREC</h2><p style="font-size:20px">Data de l'encàrrec <input type="date" id="encFecN" style="font-size:20px"></p>
    <p><button type="button" id="encV3ok" style="font-size:18px">✔ ACEPTAR</button> <button type="button" class="sec" id="encV3no">Tornar</button></p></div>
  <p id="encErr" class="err"></p></div></div>
<style>
#mEnc .encv2l{flex:1;min-width:0;display:flex;flex-direction:column;overflow:auto}
#mEnc .encnum{width:clamp(200px,24vw,280px);display:grid;grid-template-columns:repeat(3,1fr);grid-auto-rows:minmax(54px,1fr);gap:5px;align-content:start;user-select:none;-webkit-user-select:none}
#mEnc .encnum button{font:800 30px system-ui,sans-serif;color:#1d56a5;background:linear-gradient(#f3f8ff,#c9d9f2);border:2px outset #9db6dc;border-radius:4px;padding:0;cursor:pointer}
#mEnc .encnum .encnok{grid-column:span 2;font-size:17px;color:#000;background:#9fe09f}#mEnc .encnum .encnc{font-size:22px;color:#b00020}
#mEnc .encnumq{grid-column:1/-1;text-align:center;font:700 15px system-ui,sans-serif;color:#1d2fd0;background:#fde3a7;border:1px solid #c9a;padding:4px}
#mEnc input.encn.on,#mEnc .enctx input.on{outline:3px solid #0a6fd6}
#mEnc .enckb{position:absolute;inset:0;background:rgba(0,0,0,.35);z-index:7;display:flex;align-items:center;justify-content:center;padding:8px}
#mEnc .enckbbox{background:#fde9b4;border:2px solid #1d2fd0;border-radius:6px;padding:12px;width:min(1000px,100%);max-height:100%;overflow:auto;display:flex;flex-direction:column;gap:8px;box-shadow:0 8px 30px rgba(0,0,0,.35)}
#mEnc .enckbbox #encKbQ{font-size:28px;padding:6px 10px}
#mEnc .enckbbox .tq{min-height:240px;max-height:42vh}
/* 5.58.6 (l'usuari: «el teclado ha de quedar abajo inamovible y los clientes irán saliendo en iconos»): la caixa del teclat ocupa tota l'alçada,
   la llista agafa l'espai del mig i el teclat queda sempre al mateix lloc, a baix */
#mEnc .enckbbox{height:100%;box-sizing:border-box}#mEnc .enckbbox>[data-teclado]{margin-top:auto;flex:none}
#mEnc #encKbR{flex:1;min-height:0;max-height:none}
#mEnc .plcres .cliG{padding:6px}#mEnc .plcres .cliG .cliT{display:flex;flex-direction:column;align-items:stretch;width:auto;gap:4px;padding:8px 10px;border:2px solid #9db6dc;background:#eef5ff;color:#000}
#mEnc .plcres .cliG .cliT:hover{background:#cfe3ff}
@media (max-width:820px){#mEnc #encV2{flex-direction:column!important}#mEnc .encnum{width:auto;grid-template-columns:repeat(7,1fr);grid-auto-rows:48px}#mEnc .encnumq{display:none}#mEnc .encnum .encnok{grid-column:span 2}}
#mEnc .encbox{position:relative}#mEnc .encf{display:flex;gap:10px;flex-wrap:wrap}#mEnc .encc{display:flex;flex-direction:column;gap:6px;background:#fde3a7;border:1px solid #c9a;padding:6px 10px;flex-wrap:wrap}
#mEnc .encc label{font-weight:700;color:#1d2fd0;display:flex;gap:8px;align-items:center;justify-content:space-between}#mEnc .encc input{font-size:18px}
#mEnc .enctx{display:grid;grid-template-columns:1fr 1fr;gap:4px 16px;margin:8px 0}#mEnc .enctx div{display:flex;gap:4px;align-items:center}
#mEnc .enctx input{flex:1;font-size:17px;min-width:0}#mEnc .enctx b{width:22px;text-align:right}
#mEnc .enctxl{position:absolute;left:10%;right:10%;top:12%;max-height:70%;overflow:auto;background:#fff;border:2px solid #1d2fd0;z-index:5;padding:6px}
#mEnc .enctxl button{display:block;width:100%;text-align:left;font-size:17px;margin:2px 0}
#mEnc .tq{display:flex;flex-direction:column;flex:1;min-height:150px;max-height:300px}#mEnc .tq-f{display:flex;flex:1}
#mEnc .tq button{font:700 clamp(14px,2.4vh,24px) system-ui,sans-serif;border:1px solid #aaa;background:linear-gradient(#fff,#e8e8e8);min-width:0;color:#111}
#mEnc .tq button.vac{visibility:hidden}#mEnc .tq button.on,#mEnc .tq button:active{background:#ffe08a}
#btnTotal small.encl{display:block;background:#bfe8bf;color:#000;font-size:13px;line-height:1.35;padding:1px 4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-align:center;letter-spacing:.02em}
#btnTotal small.encl.plan{background:#ffd59a}
#btnTotal:has(small.encl){font-size:28px;line-height:1.15;padding:3px 4px;display:flex;flex-direction:column;justify-content:center;align-items:stretch;overflow:hidden}
#bandLbl.plband{font-size:17px;font-weight:700;color:#7a3c00;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#bandLbl.plband.encband{color:#000}
#mEnc .encrot{background:#3cb43c;color:#000;font-weight:800;letter-spacing:.08em;padding:1px 10px;border-radius:4px}   /* 5.108: a la llista, com el rètol REAL */
.band b.modeb.enc{background:#3cb43c;color:#000;margin-left:auto;margin-right:8px}.band b.modeb.alb{background:#ff9800;color:#000;margin-left:auto;margin-right:8px}
#mEnc .plmid{flex:1;display:flex;gap:8px;min-height:0}
#mEnc .pllst{width:260px;overflow:auto;background:#fff;border:1px solid #999}
#mEnc #plClis tr{cursor:pointer}#mEnc #plClis tr.on td{background:#cfe3ff;color:#000}
#mEnc .plsem{flex:1;overflow:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:6px;align-content:start}
#mEnc .pldia{background:#fff;border:1px solid #999;display:flex;flex-direction:column;min-height:120px}
#mEnc .pldia>button{font:700 16px system-ui,sans-serif;color:#1d2fd0;background:linear-gradient(#fff,#e6e6e6);border:0;border-bottom:1px solid #999;padding:6px;text-align:left;display:flex;justify-content:space-between}
#mEnc .pldia>button.fes{color:#d00}
#mEnc .pldia table{font-size:13px}#mEnc .pldia td{padding:2px 4px}#mEnc .pldia tr.ext td{color:#d00}
#mEnc .plvac{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:6px;background:#fde3a7;border:1px solid #c9a;padding:6px 10px;font-weight:700;color:#1d2fd0}
#mEnc #pfLin input{font-size:16px;width:100%;min-width:0}#mEnc #pfLin td{white-space:nowrap}
#mEnc .gnf{display:flex;flex-wrap:wrap;gap:8px;align-items:center}#mEnc .gnf button,#mEnc #gnMes{font:700 16px system-ui,sans-serif;padding:10px 14px;color:#000;background:linear-gradient(#fff,#e6e6e6);border:1px solid #999}
#mEnc .gncal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:5px;max-width:860px;margin:10px 0 4px}
#mEnc .gncal span{text-align:center;font-weight:700;font-size:15px;color:#000}
#mEnc .gncal button{position:relative;min-width:0;height:66px;margin:0;padding:22px 0 2px;font:700 22px/1 system-ui,sans-serif;color:#000;background:#fff;border:1px solid #999;border-radius:6px}
#mEnc .gncal button small{display:block;font-size:12px;font-weight:400;margin-top:3px;color:#000}
#mEnc .gncal button.on{background:#b9efbf;border:3px solid #1b7f2a}
#mEnc .gncal button:disabled{background:#e9e4d6;color:#8a8577;border-color:#cfc9b8}#mEnc .gncal button:disabled small{color:#8a8577}
#mEnc .gncal i,#mEnc .gnlleg b{font:700 14px/20px system-ui,sans-serif;min-width:20px;height:20px;text-align:center;color:#000;border-radius:4px;display:inline-block}
#mEnc .gncal i{position:absolute;top:2px;transform:translateX(-50%)}#mEnc .gncal i.gnM{left:12.5%}#mEnc .gncal i.gnW{left:37.5%}#mEnc .gncal i.gnP{left:62.5%}#mEnc .gncal i.gnA{left:87.5%}
#mEnc .gnM{background:#ffd27a}#mEnc .gnP{background:#d9b8f0}#mEnc .gnW{background:#a8d4ff}#mEnc .gnA{background:#ffb3c7}
#mEnc .gnlleg{display:flex;flex-wrap:wrap;gap:16px;align-items:center;margin:4px 0 8px;font-size:15px}#mEnc .gnlleg #gnMes{font-size:14px;padding:6px 10px}
#mEnc .gnpeu{position:sticky;bottom:-10px;margin:0;padding:8px 0;background:#fde9b4;z-index:2}
#mEnc #gnOk,#mEnc .gnveu{font:700 20px system-ui,sans-serif;padding:12px 26px;color:#000;background:#b9efbf;border:2px solid #1b7f2a;border-radius:8px}#mEnc .gnveu{font-size:16px;padding:8px 12px}
@media (max-width:640px){#mEnc .gncal{gap:3px}#mEnc .gncal span{font-size:11px;overflow:hidden;font-family:system-ui,sans-serif}#mEnc .gncal button{padding-top:18px;font-size:18px}#mEnc .gncal i{font-size:9px;line-height:14px;height:14px;min-width:10px;border-radius:2px}}
#mEnc .gnfila{display:flex;flex-wrap:wrap;gap:8px;align-items:center;background:#fff;border:1px solid #999;padding:6px 10px;margin:4px 0;max-width:860px}
#mEnc .gnfila>b{min-width:170px;font-size:18px}#mEnc .gnfila .pfcop button{padding:9px 8px;color:#000}#mEnc .gnfila small{flex:1 1 220px;font-size:15px}
@media (max-width:820px){#mEnc .plmid{flex-direction:column}#mEnc .pllst{width:auto;max-height:24vh}}
#mEnc .plcli{position:absolute;inset:0;background:rgba(0,0,0,.35);z-index:6;align-items:center;justify-content:center;padding:10px}
#mEnc .plclibox{background:#fde9b4;border:2px solid #1d2fd0;border-radius:6px;padding:14px;width:min(820px,100%);max-height:100%;overflow:auto;display:flex;flex-direction:column;gap:8px;box-shadow:0 8px 30px rgba(0,0,0,.35)}
#mEnc #plCq{font-size:26px;padding:8px;width:100%}
#mEnc .plcres{min-height:120px;max-height:34vh;overflow:auto;background:#fff;border:1px solid #999}
#mEnc .plcres button{display:flex;gap:10px;align-items:baseline;width:100%;text-align:left;font-size:18px;padding:9px 10px;border:0;border-bottom:1px solid #ddd;background:#fff;color:#111}
#mEnc .plcres button.on,#mEnc .plcres button:hover{background:#cfe3ff;color:#000}
#mEnc .plcres small{color:inherit;opacity:.75}#mEnc .plcres .tepl{margin-left:auto;font-size:14px;font-weight:700;color:#080;white-space:nowrap}
#mEnc .plcres button.on .tepl,#mEnc .plcres button:hover .tepl{color:#000}
#mEnc .plcres p{padding:10px;margin:0}
/* 5.100: el quadre de clients d'Encàrrecs, igual que el de Clients (inc/llista_quadre.php); a la plantilla, el teclat també fix a baix */
#mEnc .llqg{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));grid-auto-rows:minmax(56px,auto)}
#mEnc .plcres .llqg .llqi{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:0;width:auto;margin:0;padding:4px;text-align:center;background:#ece9e1;border:1px solid #c9c3b2;border-radius:0;color:#000;font:700 16px system-ui,sans-serif;text-transform:uppercase;line-height:1.1;overflow:hidden;word-break:break-word}
#mEnc .plcres .llqg .llqi:active{background:#ffe08a}#mEnc .plcres .llqg .llqi small{font:600 12px system-ui,sans-serif;text-transform:none;color:#333;opacity:1;margin-top:3px}
#mEnc .llqnum,#mEnc .llqpl{color:#000;background:#fff;border:1px solid #bdb6a3;border-radius:6px;padding:0 5px;font-size:14px;white-space:nowrap}#mEnc .llqpl{background:#d9b8f0;border-color:#a678c8}
#mEnc .plclibox{height:100%;box-sizing:border-box;width:min(1000px,100%)}#mEnc .plclibox>[data-teclado]{margin-top:auto;flex:none}#mEnc #plCres{flex:1;min-height:0;max-height:none}
#mEnc .plclibox .tq{min-height:200px;max-height:38vh}
#mEnc .pfcopc{flex:1;min-width:280px}
#mEnc .pfrap,#mEnc .pfcop{display:flex;flex-wrap:wrap;gap:6px}
#mEnc .pfrap button{font:700 14px system-ui,sans-serif;color:#1d2fd0;background:#fff;border:1px solid #1d2fd0;padding:6px 10px}
#mEnc .pfcop button{font:700 15px system-ui,sans-serif;min-width:96px;padding:12px 8px;border:2px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#555}
#mEnc .pfcop button.on{background:#cfe3ff;border-color:#0a6fd6;color:#000}
#mEnc .pfcop button.on::before{content:'✔ '}
</style>
<script src="assets/teclado.js"></script>
<script src="assets/cashdro.js?v=4.51"></script>
<script src="assets/datafon.js?v=5.101"></script>
<?php $aprOn = false; try { require_once __DIR__ . '/inc/aparells_remot.php'; $aprOn = apr_permes(); } catch (Throwable $e) { error_log('tpvweb aparells: ' . $e->getMessage()); } ?><script>window.APR_ON = <?= $aprOn ? 'true' : 'false' ?>;</script><script src="assets/balanza.js?v=3"></script><script src="assets/aparells.js?v=5.101"></script>
<script src="assets/incid.js?v=<?= rawurlencode(VERSION) ?>"></script>
<div class="modal" id="mSor"><div class="box"><h2>Sortir</h2><div id="sorBody"></div><p id="sorFin" style="display:none"></p><p><button class="sec" type="button" data-close>Volver a la caja</button></p></div></div>
<div class="toast" id="toast"></div>

<script>
const $ = id => document.getElementById(id);
const r2 = v => Math.round((+v + Number.EPSILON) * 100) / 100;   // 5.57.6: PostgreSQL torna els decimals com a text (sortia «NaN €» a Cobros)
const es = v => r2(v).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2});
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const COL = {clRed:'#ff0000',clBlack:'#000000',clGreen:'#008000',clBlue:'#0000ff',clPurple:'#800080',clMaroon:'#800000',clTeal:'#008080',clOlive:'#808000',clGray:'#808080',clSilver:'#c0c0c0',clYellow:'#ffff00',clNavy:'#000080',clLime:'#00ff00',clFuchsia:'#ff00ff',clAqua:'#00ffff',clWhite:'#ffffff'};
function delphiColor(c) {            // 'clRed' o '$00BBGGRR'
  if (!c) return '#0000ff';
  if (COL[c]) return COL[c];
  const m = /^\$([0-9a-f]{8})$/i.exec(c);
  if (!m || m[1].toUpperCase() === 'FFFFFFFF') return '#0000ff';
  const h = m[1]; return '#' + h.slice(6, 8) + h.slice(4, 6) + h.slice(2, 4);
}
function badge(v) { return (Number.isInteger(v) ? String(v) : v.toFixed(2)) + ' €'; }
function toast(t, ms = 2600) { const e = $('toast'); e.textContent = t; e.style.display = 'block'; clearTimeout(toast.t); toast.t = setTimeout(() => e.style.display = 'none', ms); }
const open = id => $(id).classList.add('on'), shut = id => $(id).classList.remove('on');
document.querySelectorAll('[data-close]').forEach(b => b.onclick = () => b.closest('.modal').classList.remove('on'));

let D = null, lines = [], sel = -1, buf = '', cli = null, tarifa = 1, scr = {tip: 'C', cai: '1', n: 1}, last = null, CSRF = '';
const confBy = {};

// 4.12 (l'usuari: «a Usuaris actius, Tancar la sessió no funciona»): si l'Oficina ha tancat aquesta sessió (fora), es diu a l'entrada
async function fora401(r) { let j = null; try { j = await r.clone().json(); } catch (e) {} try { if (j && j.fora) sessionStorage.setItem('tpv_fora', j.error || 'Se ha cerrado esta sesión.'); } catch (e) {} location = 'login.php'; }
async function api(a, extra = '') { const r = await fetch('api.php?a=' + a + extra); if (r.status === 401) { await fora401(r); return null; } return r.json(); }
// fetch amb temps màxim: amb wifi però sense internet, fetch es pot quedar esperant minuts
function fetchT(url, opt = {}, ms = 10000) { const c = new AbortController(), t = setTimeout(() => c.abort(), ms); return fetch(url, Object.assign({}, opt, {signal: c.signal})).finally(() => clearTimeout(t)); }

// ---------- SENSE CONNEXIÓ (fase 1, 21/11/2026) ----------
// Cada cop que arriben les dades de la caixa (articles, preus, pantalla, dependentes) se'n guarda una còpia al navegador.
// Si el servidor no contesta, la caixa s'obre amb la còpia i surt l'avís vermell. Cobrar sense connexió encara no (fase 3).
const COPIA_D = 'tpv_caja_D';
let senseXarxa = false, pingT = null;
function avisXarxa(on, quan) {
  senseXarxa = on; let a = $('avXarxa');
  if (!a) { a = document.createElement('div'); a.id = 'avXarxa'; a.style.cssText = 'position:fixed;left:50%;top:4px;transform:translateX(-50%);z-index:999;background:#c00;color:#fff;font:700 16px system-ui,sans-serif;padding:6px 16px;border-radius:6px;box-shadow:0 2px 8px #0006;display:none;text-align:center'; document.body.appendChild(a); }
  a.textContent = '⚠ SIN CONEXIÓN CON EL SERVIDOR' + (quan ? ' · datos del ' + new Date(quan).toLocaleString('es-ES', {day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit'}) : '') + ' · se cobra en efectivo o tarjeta y se envía al volver';
  a.style.display = on ? '' : 'none';
  if (on && !pingT) pingT = setInterval(provaXarxa, 15000);
  if (!on && pingT) { clearInterval(pingT); pingT = null; }
}
async function carregaD() {
  let r;
  try { r = await fetchT('api.php?a=caja', {}, 12000); }
  catch (e) { r = null; }
  if (r && r.status === 401) { await fora401(r); return null; }
  if (r && r.ok) {
    try { const d = await r.json(); try { localStorage.setItem(COPIA_D, JSON.stringify({t: Date.now(), d})); } catch (e) {} return d; } catch (e) {}
  }
  let c = null; try { c = JSON.parse(localStorage.getItem(COPIA_D) || 'null'); } catch (e) {}
  if (!c || !c.d) return null;
  c.d.entra = null;            // de la còpia no: ni «qui acaba d'entrar» ni el fitxatge
  avisXarxa(true, c.t); return c.d;
}
// Mentre no hi ha connexió, cada 15 s es mira si ja torna. Quan torna: dades noves (preus, CSRF...) sense perdre el tiquet que s'està fent.
async function provaXarxa() {
  let r; try { r = await fetchT('api.php?a=caja', {}, 8000); } catch (e) { return; }
  if (r.status === 401) { if (!lines.length) location = 'login.php'; else $('avXarxa').textContent = '⚠ Conexión recuperada: la sesión ha caducado. Termina el ticket y vuelve a entrar.'; return; }
  if (!r.ok) return;
  let d; try { d = await r.json(); } catch (e) { return; }
  try { localStorage.setItem(COPIA_D, JSON.stringify({t: Date.now(), d})); } catch (e) {}
  d.entra = null; Object.assign(D, d); CSRF = D.csrf;
  for (const k in confBy) delete confBy[k];
  D.conf.forEach(x => { const k = x[0] + '|' + x[1] + '|' + x[2]; (confBy[k] = confBy[k] || []).push(x); });
  if (D.grupos.length && !D.grupos.some(g => String(g.c) === scr.cai) && scr.tip === 'C') scr = {tip: 'C', cai: String(D.grupos[0].c), n: 1};
  pintaGrupos(); pintaGrid(); pintaTarifa(); refrescaParking();
  avisXarxa(false); toast('Conexión con el servidor recuperada', 4000);
  enviaCua();   // els tiquets guardats sense connexió
}

// 3.45 (l'usuari: «que cada minuto o un poco más las tiendas miren si ha cambiado alguna condición, precios, artículos, pantalla, sin salir de la máquina»):
// cada 75 s, amb la caixa lliure (sense tiquet a mig fer ni cap finestra oberta), es pregunta amb la firma; si ha canviat, es repinta
async function miraCanvis() {
  if (senseXarxa || !D || lines.length || document.querySelector('.modal.on')) return;
  let r; try { r = await fetchT('api.php?a=caja&f=' + encodeURIComponent(D.f || ''), {}, 15000); } catch (e) { return; }
  if (!r.ok) return;
  let d; try { d = await r.json(); } catch (e) { return; }
  if (!d || d.igual || !d.conf) return;
  if (lines.length || document.querySelector('.modal.on')) return;   // mentrestant han començat un tiquet: a la propera
  try { localStorage.setItem(COPIA_D, JSON.stringify({t: Date.now(), d})); } catch (e) {}
  d.entra = null; Object.assign(D, d); CSRF = D.csrf;
  for (const k in confBy) delete confBy[k];
  D.conf.forEach(x => { const k = x[0] + '|' + x[1] + '|' + x[2]; (confBy[k] = confBy[k] || []).push(x); });
  if (D.grupos.length && !D.grupos.some(g => String(g.c) === scr.cai) && scr.tip === 'C') scr = {tip: 'C', cai: String(D.grupos[0].c), n: 1};
  if (!cli) tarifa = tarIni();   // 5.51: sense tiquet, la inicial (pot haver canviat a l'Oficina)
  pintaGrupos(); pintaGrid(); pintaTarifa();
  toast('Caja actualizada desde la Oficina (precios, artículos, pantalla)', 3000);
}
setInterval(miraCanvis, 75000);

// 3.93 (03/12/2026, l'usuari: «missatges als treballadors, amb data, PDF o foto»): els missatges de l'Oficina (Botigues Caixa › Missatge Caixer/a)
// surten al treballador que atén: en obrir la caixa, en canviar qui atén i cada 2 minuts amb la caixa lliure. LLEGIT (amb resposta, si vol)
// queda a l'Oficina i no li torna a sortir; MÉS TARD l'amaga 15 minuts.
// 3.94 (l'usuari: «un llegit, una resposta o una enquesta»): m.tip L = només LLEGIT · R = ha d'escriure la resposta · E = tria opcions (m.multi: diverses).
// El botó 📩 Missatges de dalt (si n'hi ha avui per a qui atén) els torna a obrir tots, també els llegits: a l'enquesta s'hi pot canviar el vot.
const INC = {pend: {}, w: null};   // 4.30: incidències sense llegir de cada treballador que ha fitxat
const MSG = {l: [], i: 0, treb: null, despres: {}, revisa: false, vots: [], pdfOk: {}, locals: {}};   // 5.37: locals = llegits en aquesta sessió (per si el servidor tarda)
// 3.97 (l'usuari: «quan diu tancar es torna verd el botó dels missatges i el treballador al color normal» · «amb verd no parpalleja res»):
// els missatges TANCATS per cada treballador (en aquest aparell): ja no surten sols ni fan pampallugues; el botó 📩 queda verd
const msgTancats = () => { try { return JSON.parse(localStorage.getItem('tpv_msg_tancat') || '{}'); } catch (e) { return {}; } };
const msgTanca = (t, ids) => { const x = msgTancats(); ids.forEach(id => x[t + '|' + id] = Date.now()); for (const k in x) if (x[k] < Date.now() - 40 * 86400000) delete x[k]; try { localStorage.setItem('tpv_msg_tancat', JSON.stringify(x)); } catch (e) {}
  if (ids.length) apiPost('missatge_tancat', {t, ids, tip: 'T'}); };   // 5.37: també a la base (en tornar a entrar al programa no es perd)
// 5.37: MÉS TARD es guarda a sessionStorage (en recarregar la caixa no torna a sortir abans dels 15 minuts)
try { Object.assign(MSG.despres, JSON.parse(sessionStorage.getItem('tpv_msg_despres') || '{}')); } catch (e) {}
const msgDespresDesa = () => { try { sessionStorage.setItem('tpv_msg_despres', JSON.stringify(MSG.despres)); } catch (e) {} };
// 3.98 (l'usuari: «quan veus el PDF, te'l baixa o només el mira? En tornar no marca que l'has vist»): el PDF vist (OK) queda guardat en aquest
// aparell per treballador; en tornar-lo a obrir ja va directe a la resposta / el vot
const msgPdfVist = (t, id) => { try { return !!JSON.parse(localStorage.getItem('tpv_msg_pdfok') || '{}')[t + '|' + id]; } catch (e) { return false; } };
const msgPdfMarca = (t, id) => { let x = {}; try { x = JSON.parse(localStorage.getItem('tpv_msg_pdfok') || '{}'); } catch (e) {} x[t + '|' + id] = Date.now();
  for (const k in x) if (x[k] < Date.now() - 40 * 86400000) delete x[k]; try { localStorage.setItem('tpv_msg_pdfok', JSON.stringify(x)); } catch (e) {}
  apiPost('missatge_tancat', {t, ids: [id], tip: 'P'}); };   // 5.37: també a la base
const dmyM = s =>s ? String(s).slice(0, 10).split('-').reverse().join('/') : '';
async function carregaMissatges(t) {
  let r; try { r = await fetchT('api.php?a=missatges&tots=1&t=' + encodeURIComponent(t), {}, 10000); } catch (e) { return null; }
  if (!r.ok) return null;
  let d; try { d = await r.json(); } catch (e) { return null; }
  if (!window.cajero || cajero.c !== t) return null;
  $('btnMsg').hidden = !(d.m || []).length;
  MSG.pend = d.pend || {}; pintaPendents();
  return d.m || [];
}
// 3.95 (l'usuari: «quan el missatge no s'ha llegit, en vermell pampallugues a la dependenta que no l'ha llegit»):
// el nom de qui atén, el botó 📩 i, a «¿Quién atiende?», les dependentes amb missatges sense llegir fan pampallugues en vermell
function pintaPendents() {
  const p = MSG.pend || {}, tc = msgTancats();
  // sense llegir i sense TANCAR (p[treballador] = ids dels pendents)
  const n = c => (p[c] || []).filter(id => !tc[c + '|' + id] && !(MSG.locals[c + '|' + id])).length, jo = window.cajero ? n(cajero.c) : 0;
  $('btnCaj').classList.toggle('msgparpa', !!jo); $('btnMsg').classList.toggle('msgparpa', !!jo);
  $('btnMsg').classList.toggle('msgverd', !jo);   // tot llegit o tancat: verd, sense pampallugues
  $('btnMsg').textContent = '📩 Missatges' + (jo ? ' (' + jo + ' sense llegir)' : '');
  $('btnMsg').hidden = !jo;   // 5.66 (l'usuari: «que saliesen en el momento que existiese algún mensaje; si están vacíos, no hace falta que se vean»)
  document.querySelectorAll('#cajList [data-c]').forEach(b => b.classList.toggle('msgparpa', !!n(b.dataset.c) || !!(INC.pend || {})[b.dataset.c]));   // 4.30: o amb incidències sense llegir
}
async function miraMissatges(forca) {
  if (forca && INC.w) INC.w.mira();   // 4.30: ha canviat qui atén
  if (senseXarxa || !D || !window.cajero) { if ($('btnMsg')) $('btnMsg').hidden = true; return; }
  if (!forca && (lines.length || document.querySelector('.modal.on'))) return;
  if ($('mMsg').classList.contains('on')) return;
  const t = cajero.c, tots = await carregaMissatges(t); if (!tots) return;
  const ara = Date.now(), tc = msgTancats(), l = tots.filter(m => !m.ll && !m.tanc && !MSG.locals[t + '|' + m.id] && !tc[t + '|' + m.id] && !(MSG.despres[t + '|' + m.id] > ara));
  if (!l.length) return;
  if (!forca && (lines.length || document.querySelector('.modal.on'))) return;
  if ($('mMsg').classList.contains('on')) return;
  MSG.l = l; MSG.i = 0; MSG.treb = t; MSG.revisa = false; pintaMissatge(); open('mMsg');
}
$('btnMsg').onclick = async () => {
  if (!window.cajero) return;
  const t = cajero.c, tots = await carregaMissatges(t); if (!tots) { toast('Sin conexión con el servidor'); return; }
  if (!tots.length) { toast('Avui no hi ha cap missatge per a tu'); return; }
  MSG.l = tots; MSG.i = 0; MSG.treb = t; MSG.revisa = true; pintaMissatge(); open('mMsg');
};
function pintaMissatge() {
  const m = MSG.l[MSG.i]; if (!m) { shut('mMsg'); return; }
  $('msgN').textContent = MSG.l.length > 1 ? (MSG.i + 1) + ' de ' + MSG.l.length : '';
  $('msgTit').textContent = m.tit;
  const qui = (D.cajeros || []).find(c => c.c === MSG.treb);
  $('msgDat').textContent = 'Del ' + dmyM(m.f1) + ' al ' + dmyM(m.f2) + (qui ? ' · per a ' + qui.n : '') + (m.ll ? ' · ✔ ja llegit' : '');
  // 3.97 (l'usuari: «quan entrem, si hi ha PDF l'obre i el deixa amb un OK al costat; després es posa a la resposta, o fa més tard i surt»):
  // primer pas = el PDF gran amb ✔ OK i MÉS TARD; després d'OK, el text i la resposta / el vot (el PDF es pot tornar a veure)
  const pasPdf = m.adj === 'pdf' && !m.ll && !m.pdfok && !MSG.pdfOk[m.id] && !msgPdfVist(MSG.treb, m.id);
  $('mMsg').classList.toggle('msgpaspdf', pasPdf);
  $('msgTxt').textContent = m.txt || ''; $('msgTxt').style.display = m.txt && !pasPdf ? '' : 'none';
  $('msgResp').value = m.resp || ''; $('msgErr').textContent = '';
  $('msgRespL').style.display = m.tip === 'R' && !pasPdf ? '' : 'none';
  $('msgTanc').style.display = pasPdf ? 'none' : '';
  MSG.vots = (m.vots || []).slice();
  $('msgEnq').innerHTML = m.tip === 'E' && !pasPdf ?'<p>' + (m.multi ? 'Tria una o diverses opcions:' : 'Tria una opció:') + '</p>' + m.ops.map((o, i) => `<button type="button" data-v="${i}" class="${MSG.vots.includes(i) ? 'on' : ''}">${MSG.vots.includes(i) ? '☑' : '☐'} ${esc(o)}</button>`).join('') : '';
  $('msgOk').textContent = m.tip === 'E' ? (m.ll ? '✔ CANVIAR EL VOT' : '✔ VOTAR') : (m.tip === 'R' ? '✔ ENVIAR RESPOSTA' : '✔ LLEGIT');
  $('msgOk').style.display = m.ll && m.tip === 'L' ? 'none' : '';
  if (pasPdf) $('msgOk').textContent = m.tip === 'L' ? '✔ LLEGIT' : '✔ OK';   // 5.37: només «llegit»: l'OK del PDF ja el marca llegit
  $('msgDesp').style.display = m.ll ? 'none' : '';   // 3.96: MÉS TARD només si encara no l'ha llegit
  // revisant: la llista dels missatges d'avui per anar a qualsevol
  $('msgLl').innerHTML = MSG.revisa && MSG.l.length > 1 ? MSG.l.map((x, i) => `<button type="button" data-i="${i}" class="${i === MSG.i ? 'on' : ''}">${x.ll ? '✔' : '📩'} ${esc(x.tit)}</button>`).join('') : '';
  const a = $('msgAdj'), u = 'api.php?a=missatge_adj&id=' + m.id;
  if (m.adj === 'jpg' || m.adj === 'png' || m.adj === 'webp') a.innerHTML = `<img src="${u}" alt="">`;
  else if (m.adj === 'pdf' && (pasPdf || MSG.pdfVeure === m.id) && m.pags > 0)   // 3.98: les pàgines fetes imatge a l'Oficina (no es descarrega res)
    a.innerHTML = '<div id="msgPdf">' + Array.from({length: m.pags}, (_, i) => `<img class="msgpag" src="${u}&p=${i + 1}" alt="" draggable="false">`).join('') + '</div>';
  else if (m.adj === 'pdf' && (pasPdf || MSG.pdfVeure === m.id)) { a.innerHTML = '<div id="msgPdf">Carregant el PDF…</div>'; pintaPdfMsg(u, m.id); }
  else if (m.adj === 'pdf') a.innerHTML = '<button type="button" class="msgverpdf" data-pdf="1">📄 TORNAR A VEURE EL PDF</button>';
  else a.innerHTML = '';
}
$('msgAdj').onclick = e => { if (!e.target.closest('[data-pdf]')) return; const m = MSG.l[MSG.i]; if (m) { MSG.pdfVeure = m.id; pintaMissatge(); } };
// el PDF es dibuixa aquí mateix amb pdf.js (el de l'Oficina): a la tauleta el navegador no ensenya PDF dins la pàgina
async function pintaPdfMsg(u, id) {
  const box = () => { const b = $('msgPdf'); return b && MSG.l[MSG.i] && MSG.l[MSG.i].id === id ? b : null; };
  try {
    const pdfjs = await import(new URL('../erpweb/assets/pdfjs/pdf.min.js?v=6.5.438', location.href).href);
    pdfjs.GlobalWorkerOptions.workerSrc = new URL('../erpweb/assets/pdfjs/pdf.worker.min.js?v=6.5.438', location.href).href;
    const rr = await fetch(u, {credentials: 'same-origin'}); if (!rr.ok) throw new Error('adjunt');
    const doc = await pdfjs.getDocument({data: new Uint8Array(await rr.arrayBuffer()), isEvalSupported: false}).promise;
    let b = box(); if (!b) return; b.innerHTML = '';
    const w = Math.min(b.clientWidth || 900, 1400), dpr = window.devicePixelRatio || 1;
    for (let p = 1; p <= Math.min(doc.numPages, 30); p++) {
      const pg = await doc.getPage(p), v0 = pg.getViewport({scale: 1}), vp = pg.getViewport({scale: w / v0.width * dpr});
      const c = document.createElement('canvas'); c.width = Math.floor(vp.width); c.height = Math.floor(vp.height);
      b = box(); if (!b) return; b.appendChild(c);
      await pg.render({canvas: c, canvasContext: c.getContext('2d'), viewport: vp}).promise;
    }
  } catch (e) { const b = box(); if (b) b.textContent = 'No es pot ensenyar el PDF en aquesta pantalla. Demana a l\'Oficina que obri el missatge un moment perquè el prepari per a la caixa.'; }
}
const msgSeguent = () => { if (MSG.revisa) { shut('mMsg'); return; } MSG.i++; if (MSG.i < MSG.l.length) pintaMissatge(); else shut('mMsg'); };
$('msgEnq').onclick = e => { const b = e.target.closest('[data-v]'); if (!b) return; const m = MSG.l[MSG.i], v = +b.dataset.v;
  if (m.multi) MSG.vots = MSG.vots.includes(v) ? MSG.vots.filter(x => x !== v) : MSG.vots.concat(v); else MSG.vots = [v];
  $('msgEnq').querySelectorAll('[data-v]').forEach(x => { const on = MSG.vots.includes(+x.dataset.v); x.classList.toggle('on', on); x.textContent = (on ? '☑ ' : '☐ ') + m.ops[+x.dataset.v]; });
  $('msgErr').textContent = ''; };
$('msgLl').onclick = e => { const b = e.target.closest('[data-i]'); if (!b) return; MSG.i = +b.dataset.i; pintaMissatge(); };
$('msgOk').onclick = async () => {
  const m = MSG.l[MSG.i]; if (!m) return;
  if ($('mMsg').classList.contains('msgpaspdf')) { MSG.pdfOk[m.id] = true; msgPdfMarca(MSG.treb, m.id); MSG.pdfVeure = null;
    if (m.tip !== 'L') { pintaMissatge(); return; } }   // 3.97: OK del PDF → la resposta · 5.37: si només és «llegit», l'OK ja el desa llegit
  const resp = $('msgResp').value.trim();
  if (m.tip === 'R' && !resp) { $('msgErr').textContent = 'Escriu la resposta.'; $('msgResp').focus(); return; }
  if (m.tip === 'E' && !MSG.vots.length) { $('msgErr').textContent = 'Tria una opció.'; return; }
  $('msgOk').disabled = true;
  const j = await apiPost('missatge_llegit', {id: m.id, t: MSG.treb, resposta: m.tip === 'R' ? resp : '', vots: m.tip === 'E' ? MSG.vots : []});
  $('msgOk').disabled = false;
  if (!j || j.error) { $('msgErr').textContent = (j && j.error) || 'No s\'ha pogut desar.'; return; }
  toast(m.tip === 'E' ? (m.ll ? 'Vot canviat' : 'Vot desat') : (m.tip === 'R' ? 'Resposta enviada' : 'Missatge llegit'));
  m.ll = true; m.vots = MSG.vots.slice(); m.resp = m.tip === 'R' ? resp : m.resp; MSG.locals[MSG.treb + '|' + m.id] = 1;
  if (window.cajero && cajero.c === MSG.treb) carregaMissatges(MSG.treb);   // 3.95: treu el vermell si ja no en queda cap
  if (MSG.revisa) { pintaMissatge(); return; }
  msgSeguent();
};
// 3.96 (l'usuari: «els missatges han de tenir tres icones: votar, més tard o tancar»):
// MÉS TARD = torna a sortir sol d'aquí 15 minuts · TANCAR = tanca la finestra i ja no surt sol (continua en vermell; es torna a obrir amb 📩)
$('msgDesp').onclick = () => { const m = MSG.l[MSG.i]; if (m) MSG.despres[MSG.treb + '|' + m.id] = Date.now() + 15 * 60000; msgDespresDesa(); msgSeguent(); };
// 3.97: TANCAR = els que no ha llegit queden tancats (ja no surten sols ni fan pampallugues; el botó 📩 es torna verd)
$('msgTanc').onclick = () => { msgTanca(MSG.treb, MSG.l.filter(m => !m.ll).map(m => m.id)); MSG.pdfVeure = null; shut('mMsg'); pintaPendents(); };
setInterval(() => miraMissatges(false), 120000);
// 4.30 (08/12/2026, l'usuari: «les incidències, amb un avís parpellejant a l'Oficina, a l'Obrador o a la botiga» · «s'han de contestar»): assets/incid.js
// la marca .modal.on (invisible) fa que el lector de codis no entri articles mentre la finestra és oberta
function incEngega() {
  if (INC.w || !window.F360Incid) return;
  INC.w = F360Incid({btn: $('btnInc'), cada: 60000, nomesAmb: true, qui: () => window.cajero && !senseXarxa ? cajero.c : null, csrf: () => CSRF, url: (f, t) => 'api.php?a=incid&f=' + f + '&t=' + encodeURIComponent(t),
    rebut: j => { if (j.pend) { INC.pend = j.pend; pintaPendents(); } },
    obert: on => { let m = $('incMarca'); if (on && !m) { m = document.createElement('span'); m.id = 'incMarca'; m.className = 'modal on'; m.style.cssText = 'display:none!important'; document.body.appendChild(m); } else if (!on && m) m.remove(); }});
}

// 4.83 (l'usuari: «cuando entremos en una tienda que ya tiene un terminal, para controlar la nueva entrada» → «que lo autorice la Caixa que ya está
// en la tienda» i «aviso a la Oficina siempre»): un ordinador nou demana ser Caixa d'aquesta botiga → avís parpellejant; la dependenta diu Sí o No
// amb la seva contrasenya (queda apuntat qui ho ha fet). L'Oficina en rep l'avís igualment.
const TNOU = {l: []};
(function () { const s = document.createElement('style'); s.textContent = '#btnTnou[hidden]{display:none!important}@keyframes tnouP{50%{background:#fff}}#mTnou .box{max-width:560px;font-size:20px}#mTnou input{font-size:28px;width:10ch;text-align:center}#mTnou .bts{display:flex;gap:14px;justify-content:space-between;margin-top:16px}#mTnou .bts button{flex:1;font:800 20px system-ui;padding:14px;border-radius:10px;color:#000;cursor:pointer}'; document.head.appendChild(s); })();
function tnouMira() {
  if (typeof senseXarxa !== 'undefined' && senseXarxa) return;
  fetch('api.php?a=termnou', {credentials: 'same-origin', cache: 'no-store'}).then(r => r.json()).then(j => {
    TNOU.l = (j && j.l) || []; const b = $('btnTnou'); if (!b) return;
    // 4.85 (l'usuari: «al darle desaparece»): una petició ja tocada no torna a parpellejar (fins que n'arribi una de nova)
    let vist = []; try { vist = JSON.parse(localStorage.getItem('tnouVist') || '[]'); } catch (e) {}
    b.hidden = !TNOU.l.some(x => !vist.includes(x.id)); b.textContent = '⚠ Ordenador nuevo' + (TNOU.l.length > 1 ? ' (' + TNOU.l.length + ')' : '');
  }).catch(() => {});
}
function tnouObre() {
  const s = TNOU.l[0]; if (!s) return;
  try { const v = JSON.parse(localStorage.getItem('tnouVist') || '[]'); TNOU.l.forEach(x => { if (!v.includes(x.id)) v.push(x.id); }); localStorage.setItem('tnouVist', JSON.stringify(v.slice(-50))); } catch (e) {}   // 4.89 (l'usuari: «me está saliendo ordenador nuevo»): tocat = no torna a sortir en aquest aparell, encara que es torni a entrar
  if ($('btnTnou')) $('btnTnou').hidden = true;   // 4.85: en tocar-lo, fora
  let m = $('mTnou'); if (m) m.remove();
  m = document.createElement('div'); m.className = 'modal on'; m.id = 'mTnou'; m.style.zIndex = 9600;
  const qui = window.cajero ? (cajero.n || cajero.d || ('Dependienta ' + cajero.c)) : '';
  m.innerHTML = '<div class="box"><h3 style="margin:0 0 8px;color:#c62828">⚠ Ordenador nuevo</h3><p>Un ordenador nuevo (<b></b>) pide entrar como <b>Caja de esta tienda</b> (' + s.h + ').</p>'
    + '<p>¿Lo aceptas? Escribe <b>tu contraseña</b>' + (qui ? ' (<span class="tq"></span>)' : '') + ':</p><input class="pwd" inputmode="numeric" autocomplete="off" data-lpignore="true" data-1p-ignore>'
    + '<p class="terr" style="color:#b3261e;font-weight:700;min-height:1.2em;margin:8px 0 0"></p>'
    + '<div class="bts"><button type="button" data-r="si" style="background:#9be29b;border:2px solid #2e7d32">✔ Sí, aceptar</button><button type="button" data-r="no" style="background:#ffd2cc;border:2px solid #c62828">✖ No</button><button type="button" data-r="" style="background:#eee;border:2px solid #888">Cancelar</button></div></div>';
  m.querySelector('p b').textContent = s.pc; const tq = m.querySelector('.tq'); if (tq) tq.textContent = qui;
  document.body.appendChild(m);
  const inp = m.querySelector('input'), er = m.querySelector('.terr'); setTimeout(() => inp.focus(), 50);
  m.querySelectorAll('.bts button').forEach(b => b.onclick = async () => {
    const r = b.dataset.r; if (!r) { m.remove(); return; }
    if (!inp.value.trim()) { er.textContent = 'Escribe tu contraseña.'; inp.focus(); return; }
    m.querySelectorAll('.bts button').forEach(x => x.disabled = true);
    const j = await fetch('api.php?a=termnou', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({id: s.id, r, cajero: window.cajero ? cajero.c : 0, clave: inp.value.trim()})}).then(x => x.json()).catch(() => ({error: 'Sin conexión con el servidor.'}));
    if (j.error) { er.textContent = j.error; inp.value = ''; inp.focus(); m.querySelectorAll('.bts button').forEach(x => x.disabled = false); return; }
    m.remove(); TNOU.l.shift(); tnouMira();
  });
  inp.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); m.querySelector('[data-r=si]').click(); } if (e.key === 'Escape') { e.preventDefault(); m.remove(); } });
}
if ($('btnTnou')) { $('btnTnou').onclick = tnouObre; setTimeout(tnouMira, 4000); setInterval(tnouMira, 20000); }
// ---------- carga ----------
async function init() {
  D = await carregaD();
  if (!D) { document.body.insertAdjacentHTML('beforeend', '<div style="position:fixed;inset:0;z-index:1000;background:#f6f4ef;display:flex;flex-direction:column;align-items:center;justify-content:center;font:22px system-ui;text-align:center;padding:20px">Sin conexión con el servidor de la Caja<br>y este aparato aún no tiene una copia de la caja guardada.<br><br><button onclick="location.reload()" style="font-size:22px;padding:12px 24px">Reintentar</button></div>'); return; }
  CSRF = D.csrf;
  pintaCua(); if (!senseXarxa) setTimeout(enviaCua, 1500);   // tiquets guardats sense connexió d'abans
  setTimeout(visorInicia, 300);
  D.conf.forEach(r => { const k = r[0] + '|' + r[1] + '|' + r[2]; (confBy[k] = confBy[k] || []).push(r); });
  $('hdrEmp').textContent = D.nombre; $('hdrAny').textContent = D.anyo;
  if (D.entra) sessionStorage.setItem('tpv_cajero', String(D.entra));   // qui acaba d'entrar ja està fitxada i és qui atén
  const saved = sessionStorage.getItem('tpv_cajero');      // la dependienta se elige al entrar (y al cambiar de turno)
  window.cajero = D.cajeros.find(c => String(c.c) === saved) || null;
  if (!cajero) {                     // si ya hay dependientas fichadas en Presència no se pregunta: atiende la última que ha entrado
    const act = D.cajeros.filter(c => c.a).sort((x, y) => (y.f + ' ' + y.h).localeCompare(x.f + ' ' + x.h));
    if (act.length) { cajero = act[0]; sessionStorage.setItem('tpv_cajero', cajero.c); }
  }
  $('cajNom').textContent = cajero ? cajero.n : '—';
  incEngega();
  if (!cajero) abreCajeros(true);
  else setTimeout(() => miraMissatges(true), 1500);   // 3.93: missatges de l'Oficina
  // 3.54: CASHDRO, si el programa fleca360 Impressió (1.8) d'aquest ordinador en té un de configurat; un cobrament a mitges es recupera
  if (window.Datafon) Datafon.detecta().then(() => { cdqPinta(); dfqTreballa(); if (window.Aparells) Aparells.inicia(D.balanza); });   // 5.29: datàfon de fleca360.exe (Ctrl+B) · 5.40: i la seva llista d'espera
  else if (typeof DFQ !== 'undefined' && DFQ.length) cdqPinta();
  if (window.CashDro) CashDro.detecta().then(a => { if (a) CashDro.recupera(t => dlg(t, {ok: 'EL TIQUET JA HI ÉS', no: 'EL TORNARÉ A FER'})); cdqPinta(); if (a) cdqTreballa(); else if (CDQ.some(y => y.estat !== 'fet' && y.estat !== 'problema')) cdqAvis("Hi ha cobraments a la llista d'espera però ara no hi ha connexió amb el CashDro."); });   // 4.51: la cua d'espera
  refrescaParking();
  if (D.grupos.length) scr = {tip: 'C', cai: String(D.grupos[0].c), n: 1};
  tarifa = tarIni();   // 5.51
  pintaGrupos(); pintaGrid(); pintaTicket(); pintaTarifa();
  setInterval(() => { if (!$('hdrHora')) return; const d = new Date(); $('hdrHora').textContent = d.toLocaleTimeString('es-ES') + '  ' + d.toLocaleDateString('es-ES'); }, 1000);
}
const img = (b) => { if (!b || !D.imgs) return ''; const f = b.split(/[\\/]/).pop().replace(/\.bmp$/i, '').normalize('NFC').toLowerCase(); return `<img src="assets/bmp/${esc(f)}.png" alt="" onerror="this.remove()">`; };

// ---------- pantalla: grupos y rejilla de 24 ----------
function pintaGrupos() {
  $('groups').innerHTML = D.grupos.map(g => `<button type="button" class="bt ${scr.tip === 'C' && scr.cai === String(g.c) ? 'on' : ''}" data-g="${g.c}">${img(g.b)}<div class="t"><span>${esc(g.d)}</span></div></button>`).join('');
}
$('groups').onclick = e => { const b = e.target.closest('[data-g]'); if (!b) return; scr = {tip: 'C', cai: b.dataset.g, n: 1}; pintaGrupos(); pintaGrid(); };

// 3.13: preu d'OFERTA (Oficina › article › Compost Caixa) del dia: el d'avui, o el dia d'entrega si s'està fent / modificant un encàrrec
// 3.18: el preu és el de l'article MARE de l'Oferta, per tarifa (o.p[art] = {tarifa: preu})
function preuOferta(art, tar) {
  const f = encNou && encNou.fec ? encNou.fec : (encRef && encRef.mod && encRef.fec ? encRef.fec : isoD(new Date()));
  for (const o of (D.ofer || [])) { const pm = o.p[art]; if (f >= o.f1 && f <= o.f2 && pm) { const v = pm[tar] ?? pm[1]; if (v !== undefined) return +v; } }
  return null;
}
function precioArt(art, tar) {
  const po = preuOferta(art, tar); if (po !== null) return po;
  const p = D.precios[art]; if (!p) return null;
  // 5.121 (21/12/2026, l'usuari: «sigue saliendo a cero» el CAFE 6000 a Manlleu): el botó porta una tarifa que la botiga no té (5 DEGUSTACIO).
  // 5.122 (l'usuari: «si no tienen la tarifa, buscan la general»): → la 1 GENERAL (ara sempre ve a la Caixa); si tampoc, la del tiquet
  const v = p[tar] ?? p[1] ?? p[tarifa] ?? p[tarIni()]; return v === undefined ? null : v;
}
/** 5.121/5.122: la tarifa d'un botó amb tarifa pròpia: la seva si la botiga hi té preu; si no, la 1 GENERAL; si tampoc, la del tiquet (0). */
const tarBoto = (art, t) => { const p = D.precios[art] || {}; return !t ? 0 : p[t] !== undefined ? t : p[1] !== undefined ? 1 : 0; };
function pintaGrid() {
  const rows = confBy[scr.tip + '|' + scr.cai + '|' + scr.n] || [];
  const slot = {}; rows.forEach(r => slot[r[3]] = r);
  const hayMas = !!confBy[scr.tip + '|' + scr.cai + '|' + (scr.n + 1)];
  let h = '';
  for (let i = 1; i <= 24; i++) {
    const r = slot[i];
    if (!r) { h += '<div></div>'; continue; }
    const [, , , , art, pan, d, d1, d2, bmp, col, bold, flat, tar] = r;
    const A = art ? D.arts[art] : null;
    let pr = ''; if (A && !pan) { const v = precioArt(art, tar || tarifa); if (v) pr = `<div class="price">${badge(v)}${A[1] ? ' Kg' : ''}</div>`; }
    h += `<button type="button" class="bt ${flat === 1 ? 'flat' : ''}${pan ? ' sub' : ''}" data-i="${i}">${img(bmp)}<div class="t" style="color:${delphiColor(col)};font-weight:${bold ? 700 : 400}">${[d, d1, d2].filter(Boolean).map(x => `<span>${esc(x)}</span>`).join('')}</div>${pr}</button>`;
  }
  h += (hayMas || scr.n > 1) ? `<button type="button" class="bt" data-mas="1" style="color:#1d56a5;font-weight:700">${hayMas ? 'MÉS ▸' : '◂ 1'}</button>` : '<div></div>';
  $('grid').innerHTML = h; $('grid').dataset.key = '';
}
$('grid').onclick = e => {
  const m = e.target.closest('[data-mas]');
  if (m) { scr.n = confBy[scr.tip + '|' + scr.cai + '|' + (scr.n + 1)] ? scr.n + 1 : 1; pintaGrid(); return; }
  const b = e.target.closest('[data-i]'); if (!b) return;
  const r = (confBy[scr.tip + '|' + scr.cai + '|' + scr.n] || []).find(x => x[3] === +b.dataset.i); if (!r) return;
  const [, , , , art, pan, , , , , , , , tar] = r;
  if (pan) {                                  // abre una subpantalla de variantes
    if (!confBy['A|' + pan + '|1']) { toast('La pantalla ' + pan + ' no está definida'); return; }
    scr = {tip: 'A', cai: pan, n: 1}; pintaGrupos(); pintaGrid(); return;
  }
  if (art) tocaArt(art, tar);
};

// ---------- ticket ----------
// Selecció: tocar el nom = tota la línia; tocar la QUANTITAT o el PREU = només aquesta casella (selCampo 'can' / 'pre')
let selCampo = null, selCampoI = -1;
function pintaTicket() {
  fePors();   // 4.37: el que s'ha de preparar, al dia amb les línies
  if (selCampo && selCampoI !== sel) selCampo = null;           // s'ha canviat de línia per un altre camí (article nou, esborrar...)
  const sc = (i, c) => i === sel && selCampo === c ? ' selc' : '';
  $('lines').innerHTML = lines.map((l, i) => `<tr data-i="${i}" class="${i === sel && !selCampo ? 'sel' : ''}"><td>${l.pk ? '<span style="color:#888">&nbsp;&nbsp;└ </span>' : ''}${esc(l.d)}${l.nota ? '<br><small style="color:#7a00c0;font-weight:700">✎ ' + esc(l.nota) + '</small>' : ''}${feEtq(l)}</td><td class="n${sc(i, 'can')}" data-c="can">${l.can}</td><td class="n${sc(i, 'pre')}" data-c="pre">${es(l.pre)}</td><td class="n">${es(impL(l))}</td></tr>`).join('')
    + (encRef && encRef.efe > 0 && lines.length ? `<tr style="color:#0a0;font-weight:700" title="Encàrrec nº ${encRef.doc}"><td>DINERS A COMPTE</td><td></td><td></td><td class="n">-${es(encRef.efe)}</td></tr>` : '')   // com la línia 'E' del tpvwin
    + (encRef && encRef.mod && encRef.efe > 0 && lines.length ? `<tr style="font-weight:700;color:${total() < encRef.efe - 0.004 ? '#c00' : '#00c'}"><td>${total() < encRef.efe - 0.004 ? 'SALDO NEGATIU: TORNA A POSAR ARTICLES' : 'SALDO (falta per pagar)'}</td><td></td><td></td><td class="n">${es(total() - encRef.efe)}</td></tr>` : '')
    + '<tr class="vacia"><td colspan="4"></td></tr>';
  if (!lines.length && encRef) { encRef = null; pintaTarifa(); }
  if (encNou) { if (lines.length) encNou.t = true; else if (encNou.t) encNou = null; }   // buidar el tiquet surt del mode encàrrec
  const t = aPagar(); $('btnTotal').textContent = t === 0 && !lines.length ? '0' : es(t);
  if (encModo()) $('btnTotal').innerHTML = '<small class="encl">ENCÀRRECS</small>' + es(total());
  else if (albModo()) $('btnTotal').innerHTML = '<small class="encl">ALBARANS</small>' + es(total());   // 5.135
  if (planRef) $('btnTotal').innerHTML = '<small class="encl plan">' + PDIES[planRef.dia] + '</small>' + es(total());
  if (fitRef) $('btnTotal').innerHTML = '<small class="encl plan">FITXA</small>' + lines.length;
  const cont = document.querySelector('.tkt'); cont.scrollTop = cont.scrollHeight;
  $('buf').textContent = buf; $('bandLbl').textContent = buf ? 'cantidad / importe' : '';
  $('bandLbl').classList.toggle('plband', !buf && !!(planRef || fitRef || encModo()));   // la barra groga diu de qui i de quin dia és la plantilla
  $('bandLbl').classList.toggle('encband', !buf && encModo()); $('encBadge').hidden = !encModo() || albModo(); $('albBadge').hidden = !albModo(); document.querySelectorAll('.band b.modeb.real, .band b.modeb.proves').forEach(x => x.hidden = albModo());   // 5.140: amb ALBARANS, només aquest rètol   // 5.107 (l'usuari: «igual que salía el letrero de REAL»): rètol verd com el de REAL, no tota la línia   // 5.105 (l'usuari: «cuando modificamos un encargo también ha de poner en verde el letrero»): verd, nou i modificar
  // 5.104 (l'usuari: «cuando hacemos encargos en la línea de total ha de poner encàrrecs»)
  if (!buf && encModo()) $('bandLbl').textContent = ((encRef && encRef.mod ? 'Nº ' + encRef.doc : '') + (encNou && encNou.fec ? ' · ' + encNou.fec.split('-').reverse().join('/') : (encRef && encRef.fec ? ' · ' + String(encRef.fec).split('-').reverse().join('/') : ''))).replace(/^ · /, '');
  if (!buf && planRef) $('bandLbl').textContent = '📅 PLANTILLA · ' + planRef.n + ' · ' + PDIES[planRef.dia];  if (!buf && fitRef) $('bandLbl').textContent = '📋 FITXA ' + fitRef.num + (fitRef.nom ? ' · ' + fitRef.nom : '');
  if (!fitRef) { visorTicket(); setTimeout(feNomObre, 0); }   // 4.38
}
// 4.54 (l'usuari: «se pesa todo bien; si se paga con tarjeta u otra forma de pago es ticket entero; cuando lo hace con la CashDro, en ese momento
// redondeas» · «si cobramos alguna deuda o crédito con CashDro redondearemos al múltiplo de 5» · «los demás casos se hace el ticket que salga»):
// les línies són sempre exactes; NOMÉS el que es cobra sencer amb el CashDro baixa als 5 cèntims (baix5). El servidor treu la diferència
// d'una línia del tiquet (api cobrar, arrod5) o del moviment del cobrament (cred_cobrar / cob_docs_cobrar), perquè la caixa quadri.
const baix5 = v => Math.floor(Math.round(v * 100) / 5) * 5 / 100;
const impL = l => r2(l.can * l.pre);
const total = () => r2(lines.reduce((s, l) => s + impL(l), 0));
// En un ENCÀRREC, tocar la línia que ja està marcada = posar-li una NOTA («sense sucre», «escriure FELICITATS»...)
$('lines').onclick = async e => {
  const tr = e.target.closest('tr[data-i]'); if (!tr) return; const i = +tr.dataset.i;
  const td = e.target.closest('td[data-c]'), camp = td ? td.dataset.c : null;
  if (camp) { sel = i; selCampo = camp; selCampoI = i; pintaTicket(); return; }   // quantitat o preu: només la casella
  const jaLinia = i === sel && !selCampo; selCampo = null;
  if (encModo() && jaLinia && lines[i]) {
    const l = lines[i], t = await demana('NOTA per a «' + l.d + '»\n(buit = treure-la)', l.nota || '', 'text', 60);
    if (t !== null) l.nota = t.replace(/\s+/g, ' ').trim().slice(0, 60);
  }
  sel = i; pintaTicket(); feObre(lines[i]);   // 4.37: tocar la línia d'un cafè = les seves condicions
};
function pintaTarifa() {
  const t = D.tarifas.find(x => x.c === tarifa);
  $('tarNom').textContent = t ? t.d : 'Tarifa ' + tarifa;
  $('info').textContent = (cli ? (cli.ext && cli.ext.o === 'T' ? 'Trabajador: ' : 'Cliente: ') + cli.n : 'Sin cliente') + ' · Tarifa ' + (t ? t.d : tarifa) + (encRef ? ' · ENCARGO nº ' + encRef.doc + (encRef.efe > 0 ? ' · a cuenta ' + es(encRef.efe) + ' €' : '') : '')
    + (planRef ? ' · PLANTILLA ' + planRef.n + ' ' + PDIES[planRef.dia] : '') + (fitRef ? ' · FITXA ' + fitRef.num : '');
  pintaGrid();
}

// siNo(text) → true/false · demana(text, valor, tipus) → text o null (cancel·lat) · avis(text). Sempre amb await.
function dlg(txt, o = {}) {
  return new Promise(res => {
    const i = $('dlgIn'), amb = o.input !== undefined;
    $('dlgTxt').textContent = txt; i.style.display = amb ? '' : 'none'; i.type = 'text'; i.classList.toggle('pwd', o.tipus === 'password'); i.autocomplete = 'off';   // 3.13: norma, mai type=password (el navegador no guarda claus)
    i.inputMode = o.tipus === 'password' || o.tipus === 'num' ? 'numeric' : 'text'; i.value = amb ? (o.input || '') : ''; i.maxLength = o.max || 524288;
    $('dlgOk').textContent = o.ok || (amb ? 'ACCEPTAR' : 'SÍ'); $('dlgNo').textContent = o.no === '' ? '' : (o.no || (amb ? "CANCEL·LAR" : 'NO')); $('dlgNo').style.display = o.no === '' ? 'none' : '';
    const fi = v => { shut('mDlg'); $('dlgOk').onclick = $('dlgNo').onclick = i.onkeydown = null; res(v); };
    $('dlgOk').onclick = () => fi(amb ? i.value : true);
    $('dlgNo').onclick = () => fi(amb ? null : false);
    i.onkeydown = e => { if (e.key === 'Enter') $('dlgOk').click(); else if (e.key === 'Escape') $('dlgNo').click(); };
    open('mDlg'); setTimeout(() => (amb ? i : $('dlgOk')).focus(), 50);
  });
}
const siNo = t => dlg(t), demana = (t, v = '', tipus = 'text', max) => dlg(t, {input: v, tipus, max}), avis = t => dlg(t, {ok: "D'ACORD", no: ''});
// 3.25 (l'usuari: «si no posen bé el telèfon, rètol gran al mig»): avís en lletra grossa i vermella
async function avisGran(t) {
  const e = $('dlgTxt'), s = e.style.cssText; e.style.cssText = 'white-space:pre-line;font-size:38px;line-height:1.2;color:#c00;text-align:center;margin:10px 0 20px';
  await avis(t); e.style.cssText = s;
}
function askNum(titulo, cb) {
  $('numTit').textContent = titulo; $('numIn').value = ''; $('numErr').textContent = ''; open('mNum'); setTimeout(() => $('numIn').focus(), 50);
  $('numOk').onclick = () => { const n = parseFloat($('numIn').value.replace(',', '.')); if (isNaN(n) || n === 0) { $('numErr').textContent = 'Número no válido'; return; } shut('mNum'); cb(n); };
  $('numIn').onkeydown = e => { if (e.key === 'Enter') $('numOk').click(); };
}
// 3.05 (l'usuari): amb CONTROL STOCK, si un producte de FABRICACIÓ no té prou estoc, es pregunta si es fabrica automàticament (només SÍ o NO).
// SÍ = una fabricació a l'Oficina (fórmula de l'article) del que falta; l'estoc de la botiga el suma. NO = es ven igual (com fins ara).
let fabPreguntant = false;
async function fabComprova(art) {
  if (fabPreguntant || !D.fab || !D.fab.includes(+art)) return;
  const tot = lines.filter(l => +l.art === +art).reduce((s, l) => s + (+l.can || 0), 0); if (tot <= 0) return;
  const j = await api('fab_falta', '&art=' + art + '&can=' + tot); if (!j || !(+j.falta > 0)) return;
  const A = D.arts[art], n = +j.falta;
  fabPreguntant = true;
  const si = await siNo('No hi ha estoc de ' + (A ? A[0] : art) + '. Vols fabricar-ne ' + String(n).replace('.', ',') + ' automàticament?');
  fabPreguntant = false; if (!si) return;
  const r = await apiPost('fab_auto', {art: +art, can: n});
  toast(r && r.ok ? '🏭 ' + r.msg : ((r && r.error) || 'No s\'ha pogut fabricar.'));
}
// 3.17: COMPOST (Oficina › article › Compost Caixa), com el tpvwin: el compost entra al seu preu; a sota, a 0 €, els de la llista amb
// Quantitat (sols) i, dels de Quantitat 0, se n'escullen tants com «Compost Nº Articles lliures» (icones). Estoc i cost: els de la
// llista (als llistats, l'article compost va a cost 0: el seu cost és la suma dels que el componen). pk = surt amb «└» sota el compost.
const packBmp = art => { const r = (D.conf || []).find(x => +x[4] === +art && x[9]); return r ? r[9] : ''; };
let packSeq = 0;
function packLinia(art, can, tar, pid) {
  const A = D.arts[art]; if (!A) return;
  lines.push({art, d: A[0], can: Math.round(can * 1000) / 1000, pre: 0, tar, man: 1, pk: pid}); sel = lines.length - 1; pintaTicket(); fabComprova(art);
}
function packOmple(pare, can, tar) {
  const P = D.packs && D.packs[pare]; if (!P || can <= 0 || (!(P.f || []).length && !(P.t || []).length)) return;
  const pl = lines[lines.length - 1]; const pid = 'p' + (++packSeq); if (pl) pl.pid = pid;
  (P.f || []).forEach(([a, m]) => packLinia(a, can * m, tar, pid));
  let falten = +P.n || 0; if (!falten || !(P.t || []).length) return;
  const pinta = () => {
    $('packTit').textContent = (D.arts[pare] ? D.arts[pare][0] : 'COMPOST') + ' · TRIA\'N ' + falten;
    $('packL').innerHTML = P.t.map(a => D.arts[a] ? `<button type="button" class="bt" data-pa="${a}">${img(packBmp(a))}<div class="t"><span>${esc(D.arts[a][0])}</span></div></button>` : '').join('');
  };
  $('packL').onclick = e => {
    const b = e.target.closest('[data-pa]'); if (!b) return;
    packLinia(+b.dataset.pa, can, tar, pid);
    if (--falten <= 0) shut('mPack'); else pinta();
  };
  $('packNo').onclick = () => shut('mPack');   // sense triar: el compost queda sense pasta (es pot esborrar)
  pinta(); open('mPack');
}
// 3.24 (l'usuari: «la pregunta de seguretat i que no es pot vendre és en el moment que cliquem l'article per fer un encàrrec; ja no ha
// d'arribar al tiquet»): en tocar un article d'una DIADA / OFERTA amb màxim, es mira al servidor si hi cap (amb el que ja porta el tiquet).
// Si no hi cap: avís i codi d'administrador; sense codi, l'article NO entra. Amb codi, entra i en desar ja no es torna a demanar (ofertaClau).
let ofertaClau = '';
const oferData = () => encNou && encNou.fec ? encNou.fec : (encRef && encRef.mod && encRef.fec ? encRef.fec : isoD(new Date()));
const oferControlat = (art, f) => (D.oferc || []).some(o => f >= o.f1 && f <= o.f2 && o.a.includes(+art));
async function oferOk(art, can) {
  if (!(can > 0)) return true;
  const f = oferData(); if (!oferControlat(art, f)) return true;
  const body = {fecha: f, enc: encRef ? encRef.doc : null, clave: ofertaClau, lineas: lines.map(l => ({art: l.art, can: l.can})).concat([{art: +art, can}])};
  let j = await apiPost('ofer_mira', body);
  while (j && !j.ok && j.oferta) {
    const c = await clauOferta(j);
    if (!c) { toast('No s\'ha posat: ' + ((j.falta && j.falta[0]) || 'no en queden'), 5000); return false; }
    j = await apiPost('ofer_mira', Object.assign(body, {clave: c}));
    if (j && j.ok) { ofertaClau = c; return true; }
  }
  return !(j && j.oferta);   // sense connexió o un altre error: es deixa posar (en desar es torna a mirar)
}
// 4.25 (l'usuari: control d'encàrrecs per hores) · 4.26: fent un ENCÀRREC, si l'article és fora d'hora i passa dels límits, s'avisa que en desar s'haurà de confirmar
async function horesOk(art, can) {
  const h = +((D.ench || {})[art] || 0); if (!(can > 0) || !encNou || !encNou.fec || !(h > 0)) return true;
  const lim = new Date(encNou.fec + 'T00:00'); lim.setMinutes(-Math.round(h * 60)); if (new Date() <= lim) return true;
  const j = await apiPost('enc_hores', {art: +art, fecha: encNou.fec, can: lines.reduce((s, l) => s + (+l.art === +art ? +l.can : 0), +can)});
  if (j && j.tard) toast('Fora d\'hora: en desar s\'haurà de confirmar amb l\'obrador. ' + j.tard, 7000);
  return true;
}
function addArt(art, btnTar, etq) {   // etq: la 1a línia del QR de l'etiqueta de l'Obrador (4.22), per no posar la mateixa dues vegades
  const A = D.arts[art]; if (!A) return; if (fitRef) { if (fitRef.llest) fitArt(art, A[0]); return; }
  btnTar = tarBoto(art, btnTar);   // 5.122: tarifa del botó que la botiga no té → la 1 GENERAL
  const tar = btnTar || tarifa;
  const push = async (can, pre, man) => { if (!(await horesOk(art, can)) || !(await oferOk(art, can))) { buf = ''; pintaTicket(); return; } lines.push({art, d: A[0], can, pre, tar, man: man ? 1 : 0, ...(btnTar ? {tb: 1} : {}), ...(etq ? {etq} : {})}); sel = lines.length - 1; buf = ''; pintaTicket(); if (can > 0) { fabComprova(art); packOmple(art, can, tar); } };
  const precio = precioArt(art, tar) || 0;
  const b = buf === '-' ? '-1' : buf;
  if (A[2]) {                                  // precio libre: el importe se teclea
    if (b !== '') { const n = parseFloat(b); if (isNaN(n)) { toast('Cantidad incorrecta'); buf = ''; pintaTicket(); return; } push(1, Math.abs(n), true); }
    else askNum('Importe de ' + A[0] + ' (€)', n => push(1, n, true));
    return;
  }
  if (b === '' && A[1]) { pideKg('Kg de ' + A[0], n => push(n, precio, false)); return; }   // artículo de peso: de la balança, o es tecleja
  const n = b === '' ? 1 : parseFloat(b);
  if (isNaN(n) || n === 0) { toast('Cantidad incorrecta'); buf = ''; pintaTicket(); return; }
  push(n, precio, false);
}

// ---------- modos: Comentari / Al·lèrgens / Pes balança (se pulsan y afectan al siguiente artículo tocado) ----------
let modo = null;
const MODOS = {com: 'btnCom', ale: 'btnAle', pes: 'btnPes'};
function setModo(m) { modo = (modo === m) ? null : m; for (const [k, id] of Object.entries(MODOS)) $(id).classList.toggle('on', modo === k); if (modo) toast({com: 'Toca un artículo para ver su comentario', ale: 'Toca un artículo para ver sus alérgenos', pes: 'Toca un artículo e indica el peso'}[modo]); }
$('btnCom').onclick = () => setModo('com'); $('btnAle').onclick = () => setModo('ale'); $('btnPes').onclick = () => setModo('pes');
async function tocaArt(art, tar) {
  if (!modo) { addArt(art, tar); return; }
  const m = modo; setModo(m);                       // el modo vale para un solo artículo
  if (m === 'pes') { const A = D.arts[art]; pideKg('Peso de ' + (A ? A[0] : '') + ' (kg)', n => { buf = String(n); addArt(art, tar); }); return; }
  const j = await api('art_info', '&c=' + art); if (!j) return;
  if (j.error) { toast(j.error); return; }
  if (m === 'com') { $('infTit').textContent = '🗨️ ' + j.d; $('infTxt').innerHTML = j.tex ? esc(j.tex).replace(/\n/g, '<br>') : '<i>Este artículo no tiene comentario.</i>'; }
  else { $('infTit').textContent = '🌾 Alérgenos · ' + j.d; $('infTxt').innerHTML = j.ale.length ? j.ale.map(a => `<p><b>${esc(a.t1 || a.t2)}</b>${a.t2 && a.t2 !== a.t1 ? ' / ' + esc(a.t2) : ''}<br><small>${esc(a.d1)}</small></p>`).join('') : '<i>Sin alérgenos declarados para este artículo.</i>'; }
  open('mInfo');
}
// BALANÇA (3.99): si a Gestió hi ha «Té Balança», el pes es llegeix de la balança pel port sèrie; si no contesta o marca 0, es tecleja com abans
let balOcupada = false;
async function pideKg(titol, cb) {
  const B = D.balanza || {};
  // 5.101 (20/12/2026): sense balança en aquest ordinador, però una altra caixa oberta en té → el pes d'allà, i s'ensenya abans de posar-lo
  if (B.on && window.Aparells && Aparells.on && Aparells.bal && !balOcupada && !(await Aparells.balLocal())) {
    balOcupada = true; let p = null; try { p = await Aparells.pesRemot(titol); } finally { balOcupada = false; }
    if (p === 'ma') askNum(titol, cb); else if (p > 0) cb(p);
    return;
  }
  if (B.on && 'serial' in navigator && !balOcupada && !BAL.fora('bal')) {   // 5.79: desconnectada a mà (Gestió › Balances) → es tecleja
    balOcupada = true; toast('⚖️ Leyendo la balanza…', 1500);
    try {
      const {kg} = await (window.Aparells && Aparells.on ? Aparells.pesLocal(B.cfg || {}, true) : BAL.pes(B.cfg || {}, true));
      if (kg > 0) { toast('⚖️ ' + kg.toFixed(3).replace('.', ',') + ' kg', 2000); cb(kg); return; }
      toast('La balanza marca 0: pon el producto encima, o escribe el peso', 4000);
    } catch (e) { if (e.name !== 'NotFoundError') toast('⚖️ ' + e.message, 6000); }
    finally { balOcupada = false; }
  }
  askNum(titol, cb);
}
// 4.64 (l'usuari: «para abrir el cajón no necesita imprimir»): CALAIX obre el calaix de la impressora de tiquets, sense imprimir
async function obreCalaix(avisa) {
  if (!window.F360imp || !F360imp.calaix) { if (avisa) toast('No es pot obrir el calaix: torna a carregar la pàgina.'); return; }
  const r = await F360imp.calaix((typeof cajero !== 'undefined' && cajero && cajero.n) || '');
  if (r.cap) { if (avisa) toast('Aquesta caixa no té calaix: a Funcions › Gestió › COMUNICACIONS, tria la impressora de tiquets i marca «Obrir calaix».', 6000); return; }
  if (r.error) toast('✗ Calaix: ' + r.error, 6000); else if (avisa) toast('🗄️ Calaix obert');
}
$('btnCal').onclick = () => obreCalaix(true);
// 4.65 (l'usuari: «el programa se pierde con los terminales y sus impresoras»): AVÍS VERMELL a dalt si la impressora de tiquets no hi és
// (l'ordinador no està connectat, la impressora ja no hi és, o dins del programa fleca360 la caixa no en té cap). Clic → Comprovar aquest terminal.
async function miraImpTiquet() {
  if (!window.F360imp) return;
  let m = {}; try { m = await (await fetch('../erpweb/imp_envia.php?<?= IMP_W !== '' ? 'w=' . IMP_W . '&' : '' ?>a=mira&doc=tpv_tiquet', {credentials: 'same-origin', cache: 'no-store'})).json(); } catch (e) { return; }
  let dinsExe = false; try { dinsExe = !!(window.top.pywebview && window.top.pywebview.api && window.top.pywebview.api.lloc); } catch (e) {}
  let txt = '';
  if (m.cap && m.motiu === 'aparell') txt = dinsExe ? 'Aquest ordinador no sap quin terminal és' : '';
  else if (m.cap) txt = dinsExe ? 'Aquesta caixa no té impressora de tiquets' : '';
  else if (!+m.connectat) txt = 'L\'ordinador de la impressora de tiquets (' + (m.pc || '') + ') no està connectat';
  else if (m.hi_es !== undefined && !+m.hi_es) txt = 'La impressora de tiquets «' + m.imp + '» ja no és a l\'ordinador ' + (m.pc || '');
  let b = $('avImpT');
  if (!txt) { if (b) b.remove(); return; }
  if (!b) { b = document.createElement('a'); b.id = 'avImpT'; b.href = 'comprovar.php';
    b.style.cssText = 'position:fixed;top:4px;left:50%;transform:translateX(-50%);z-index:60;background:#ffd6d6;color:#000;border:3px solid #c62828;border-radius:8px;padding:6px 16px;font:700 18px system-ui,sans-serif;text-decoration:none;box-shadow:0 2px 10px #0005;animation:avImpP 1.2s ease-in-out infinite alternate';
    const st = document.createElement('style'); st.textContent = '@keyframes avImpP{from{background:#ffd6d6}to{background:#ff9e9e}}'; document.head.appendChild(st);
    document.body.appendChild(b); }
  b.textContent = '⚠ ' + txt + ' · tocar per comprovar';
}
setTimeout(miraImpTiquet, 4000); setInterval(miraImpTiquet, 60000);

// ---------- Parcial: cobrar solo parte del ticket y aparcar el resto ----------
let parcU = [];
$('btnParcial').onclick = () => { if (fitAvisa()) return;
  if (!cajero) { abreCajeros(true); return; }
  if (!lines.length) { toast('No hay líneas en el ticket'); return; }
  if (planRef) { toast('Estàs fent una plantilla: prem el TOTAL per desar-la o sortir'); return; }
  if (total() < 0) { toast('No disponible con devoluciones'); return; }
  parcU = []; lines.forEach((l, i) => {
    const entera = Number.isInteger(l.can) && l.can > 1;
    if (entera) for (let k = 0; k < l.can; k++) parcU.push({l, can: 1, ok: false}); else parcU.push({l, can: l.can, ok: false});
  });
  pintaParc(); $('parcErr').textContent = ''; open('mParc');
};
function pintaParc() {
  $('parcList').innerHTML = '<table style="width:100%">' + parcU.map((u, i) => `<tr><td style="width:40px"><input type="checkbox" class="chk" data-i="${i}" ${u.ok ? 'checked' : ''}></td><td>${esc(u.l.d)}${u.can !== 1 ? ' <small>× ' + u.can + '</small>' : ''}</td><td style="text-align:right">${es(u.can * u.l.pre)}</td></tr>`).join('') + '</table>';
  $('parcTot').textContent = es(parcU.filter(u => u.ok).reduce((s, u) => s + r2(u.can * u.l.pre), 0));
}
$('parcList').onchange = e => { const c = e.target.closest('[data-i]'); if (!c) return; parcU[+c.dataset.i].ok = c.checked; pintaParc(); };
$('parcOk').onclick = async () => {
  const si = parcU.filter(u => u.ok), no = parcU.filter(u => !u.ok);
  if (!si.length) { $('parcErr').textContent = 'Marca al menos una línea.'; return; }
  const junta = us => { const m = new Map(); us.forEach(u => { const k = u.l.art + '|' + u.l.pre + '|' + u.l.tar + '|' + u.l.man; const x = m.get(k); if (x) x.can = r2(x.can + u.can); else m.set(k, {...u.l, can: u.can}); }); return [...m.values()]; };
  const jaQ = {...(parkRef && parkEnv && parkEnv.qt || {})};   // 4.36: el que ja era al tiquet aparcat; primer compta per al que queda aparcat i la resta és del que es cobra
  if (no.length && feTria()) { shut('mParc'); return; }
  const viva = no.length ? await feTanca() : null;   // 4.37: tot ja és a la tauleta: ni el que es cobra ni el que queda aparcat no s'hi torna a enviar
  if (no.length) {
    if (encRef) { $('parcErr').textContent = 'Un encargo se cobra entero.'; return; }
    const j = await apiPost('aparcar', {cajero: cajero.c, cliente: cli ? cli.c : null, tarifa, reemplaza: parkRef, parcial: 1, viva, taula: FL.taula || (parkRef && parkEnv ? parkEnv.taula : ''), prep: junta(no).map(l => ({n: l.nota || ''})), lineas: junta(no).map(l => ({art: l.art, can: l.can, pre: l.pre, tar: l.tar}))});
    if (j.error) { $('parcErr').textContent = j.error; return; }
    parkRef = null; refrescaParking(); toast('Lo restante queda aparcado (nº ' + j.doc + ', ' + es(j.total) + ' €)');
  }
  if (no.length) { lines = junta(si); lines.forEach(l => { delete l.fe; }); if (viva) { const a = viva.ant.concat(viva.lot), n = FL.nom; feDeixa(); FL.ant = a; FL.nom = n; FL.nomD = !!n; } }
  if (viva) lines.forEach(l => { l.ja = l.can; });
  else if (no.length) { no.forEach(u => { jaQ[u.l.art] = (+jaQ[u.l.art] || 0) - u.can; }); lines.forEach(l => { const d = Math.min(l.can, Math.max(0, +jaQ[l.art] || 0)); l.ja = d; jaQ[l.art] = (+jaQ[l.art] || 0) - d; }); }
  sel = lines.length - 1; buf = ''; pintaTicket(); shut('mParc');
  if (no.length) setTimeout(() => $('btnTotal').click(), 100);
};

// ---------- Encàrrecs ----------
let encRef = null;
const aPagar = () => encRef ? r2(Math.max(0, total() - encRef.efe)) : total();   // sense encàrrec pot ser negatiu (devolució)
// Pantalla ENCARRECS del dia, com la del tpvwin (TpvEnc.pas): llista del dia, línies de l'escollit, servits en verd.
const isoD = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
const DIES = ['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'];
let encF = isoD(new Date()), encTots = true, encOrd = 'n', encSel = null, encL = [];
let encPendPrimer = true;   // 5.110 (l'usuari: «si vols veure d'una altra manera cliques el que vols veure»): pendents primer només en obrir la llista
// 3.25 (l'usuari: «la data dels encàrrecs, quan sortim d'un, sempre torna a la data del dia»): es recorda el dia del darrer encàrrec
// en aquest aparell (també si se surt de la caixa); el següent encàrrec surt amb aquell dia, si encara no ha passat
const encUlt = {get: () => { try { const v = localStorage.getItem('tpv_enc_fec') || ''; return /^\d{4}-\d{2}-\d{2}$/.test(v) && v >= isoD(new Date()) ? v : ''; } catch (e) { return ''; } },
                set: v => { try { if (/^\d{4}-\d{2}-\d{2}$/.test(v || '')) localStorage.setItem('tpv_enc_fec', v); } catch (e) {} }};
const encE = () => encL.find(x => String(x.doc) === encSel);
// 5.58: el número d'encàrrec porta l'any davant («2027-15») → és un text. Codi de barres: ENC + any + 5 xifres (ENC202700015, sense guió: hi ha
// lectors que el canvien); els papers d'abans només porten el número i són tots del 2026
const encOrdN = d => { if (String(d).startsWith('ALB')) return 0; const p = String(d).split('-'); return p.length > 1 ? +p[0] * 1e7 + +p[1] : +d || 0; };
const encBarres = d => { const p = String(d).split('-'); return 'ENC' + (p.length > 1 ? p[0] + p[1].padStart(5, '0') : d); };
const encDeBarres = s => /^20\d{7}$/.test(s) ? s.slice(0, 4) + '-' + +s.slice(4) : '2026-' + +s;
const encV = n => { [1, 2, 4, 5].forEach(i => $('encV' + i).style.display = n === i ? 'flex' : 'none'); [3, 6].forEach(i => $('encV' + i).style.display = n === i ? '' : 'none'); $('encTxL').style.display = 'none'; $('encKb').style.display = 'none'; $('plRes').style.display = 'none'; $('plCli').style.display = 'none'; $('encErr').textContent = ''; };
let encNou = null;                       // ENTRAR ENCARREC: data triada; el tiquet que es fa és l'encàrrec i el TOTAL obre la fitxa
const encModo = () => !!(encNou || (encRef && encRef.mod));
// 4.07 (l'usuari: «quan fan un encàrrec per web, avís a la botiga que el vegi la dependenta, la seva icona en verd parpellejant fins
// que el miren» · «l'avís és per a la botiga que té l'encàrrec»): cada 30 s es mira si hi ha encàrrecs web d'aquesta botiga sense mirar
let encWNous = [], encWVistos = new Set();
async function miraEncWeb() {
  if (senseXarxa || !D) return;
  let l; try { l = await api('encw_nous'); } catch (e) { return; }
  if (!Array.isArray(l)) return;
  encWNous = l; const n = l.length;
  $('btnEnc').classList.toggle('encparpa', n > 0);
  // 5.73: els obsequis dels Amics (A 🎁) també avisen, amb el seu nom
  const no = l.filter(x => +x.ob).length, nw = n - no;
  $('encW').textContent = [nw ? '🌐 ' + nw + (nw === 1 ? ' NOU PER INTERNET' : ' NOUS PER INTERNET') : '', no ? '🎁 ' + no + (no === 1 ? ' OBSEQUI AMICS' : ' OBSEQUIS AMICS') : ''].filter(Boolean).join(' · ');
}
setTimeout(miraEncWeb, 2500); setInterval(miraEncWeb, 30000);
// 5.01 (l'usuari: «si no es preparen, cada hora ha de sortir un avís si s'ha reclamat al forn, abans de les 3 hores de l'entrega»):
// els encàrrecs d'avui sense servir ni PREPARAT, des de 3 hores abans de l'hora d'entrega, surten en un avís; cada encàrrec torna a sortir
// al cap d'una hora (es recorda en aquest aparell). No surt a mig tiquet ni amb una altra finestra oberta: s'espera a la propera volta.
const encAvisK = d => 'tpv_encavis_' + isoD(new Date()) + '_' + d;
async function miraEncPrep() {
  if (senseXarxa || !D || (typeof lines !== 'undefined' && lines.length) || document.querySelector('.modal.on')) return;
  let j; try { j = await api('enc_dia', '&f=' + isoD(new Date()) + '&pend=1'); } catch (e) { return; }
  if (!j || !Array.isArray(j.l)) return;
  const ara = Date.now(), avui = isoD(new Date()), l = [];
  for (const e of j.l) {
    if (e.tic === 'SI' || +e.prep) continue;
    const m = /^\s*(\d{1,2})\s*[:.hH]?\s*(\d{2})?/.exec(String(e.h || '')); if (!m) continue;   // sense hora d'entrega: no s'avisa
    const hora = new Date(avui + 'T' + String(+m[1]).padStart(2, '0') + ':' + (m[2] || '00') + ':00').getTime();
    if (isNaN(hora) || ara < hora - 3 * 3600000) continue;
    let ult = 0; try { ult = +localStorage.getItem(encAvisK(e.doc)) || 0; } catch (x) {}
    if (ara - ult >= 3600000) l.push(e);
  }
  if (!l.length || document.querySelector('.modal.on')) return;
  l.forEach(e => { try { localStorage.setItem(encAvisK(e.doc), String(ara)); } catch (x) {} });
  const m = document.createElement('div'); m.className = 'modal on'; m.style.zIndex = '60';
  m.innerHTML = '<div class="box" style="max-width:600px;background:#fff4d6;border:3px solid #e00000"><h2 style="margin-top:0;color:#000">⏰ Encàrrecs sense preparar</h2>'
    + '<p style="font-size:18px;color:#000;margin:0 0 8px"><b>S\'ha reclamat al forn?</b></p>'
    + l.map(e => `<div data-d="${e.doc}" style="display:flex;gap:8px;align-items:center;border-top:1px solid #d8c9a0;padding:8px 0;color:#000"><div style="flex:1;font-size:18px"><b>${esc(e.h || '')}</b> · Nº ${e.doc} · ${esc(e.n || '')}</div><button type="button" data-p="${e.doc}" style="font-size:17px;padding:10px 12px;color:#000;background:#ffe0e0;border:2px solid #e00000;border-radius:8px">📦 JA ESTÀ PREPARAT</button></div>`).join('')
    + '<p><button type="button" data-x style="font-size:19px;padding:12px 20px;color:#000">D\'ACORD <small>(tornarà a avisar d\'aquí 1 hora)</small></button></p></div>';
  document.body.appendChild(m);
  m.onclick = async ev => {
    if (ev.target.closest('[data-x]')) { m.remove(); return; }
    const b = ev.target.closest('[data-p]'); if (!b) return; b.disabled = true;
    const r = await apiPost('enc_preparat', {doc: b.dataset.p, on: true});
    if (r && !r.error) { b.closest('[data-d]').remove(); if (!m.querySelector('[data-d]')) m.remove(); if ($('mEnc') && $('mEnc').classList.contains('on')) pintaEncLista(); }
    else { b.disabled = false; toast((r && r.error) || 'No s\'ha pogut marcar'); }
  };
}
setTimeout(miraEncPrep, 20000); setInterval(miraEncPrep, 300000);
// 5.57.7 (16/12/2026, l'usuari: «a la mañana, cuando entre la encargada, hacer la pregunta de imprimir los créditos de los últimos tres meses»):
// abans de les 14 h, un cop al dia per botiga. No surt a mig tiquet ni amb una altra finestra oberta: s'espera a la propera volta.
const credMati = {vist: {}, w: false};   // «dia|treballadora» ja consultat
async function miraCredMati() {
  const d = new Date(); if (d.getHours() >= 14 || credMati.w || senseXarxa || !D || !window.cajero) return;
  const lliure = () => !lines.length && !document.querySelector('.modal.on');
  const avui = isoD(d), t = cajero.c, k = avui + '|' + t; let f = ''; try { f = localStorage.getItem('tpv_credmati') || ''; } catch (e) {}
  if (f === avui || credMati.vist[k] || !lliure()) return;
  credMati.w = true;
  try {
    const j = await api('cred_mati', '&t=' + encodeURIComponent(t)); if (!j || j.error) return;
    if (!j.enc || j.fet || !j.n) { credMati.vist[k] = 1; return; }
    if (!lliure() || !window.cajero || cajero.c !== t) return;
    const si = await dlg('Bon dia, ' + cajero.n + '.\n\n' + j.n + (+j.n === 1 ? ' persona deu ' : ' persones deuen ') + es(j.s) + ' € de tiquets dels últims 3 mesos.\n\nVols imprimir la llista de crèdits?', {ok: '🖨 SÍ, IMPRIMIR', no: 'NO'});
    if (si) window.open('credits_mati.php?print=1', '_blank');
    try { localStorage.setItem('tpv_credmati', avui); } catch (e) {}
    credMati.vist[k] = 1; await apiPost('cred_mati_fet', {t, imp: si ? 1 : 0});
  } catch (e) {} finally { credMati.w = false; }
}
setTimeout(miraCredMati, 6000); setInterval(miraCredMati, 15000);
async function abreEnc() {
  if (!cajero) { abreCajeros(true); return; }
  encFil = 4; encV(1); encPendPrimer = true; encOrd = 'n';   // 5.130 (l'usuari: «lo que se ve en pantalla son los pendientes de recoger»): en obrir, només els PENDENTS
  encF = isoD(new Date()); encSel = null;   // 5.22 (l'usuari: «cuando entramos en encargos siempre ha de salir la del dia»)
  const nous = encWNous.slice();
  if (nous.length) {
    // es mostren, es marquen com a mirats (amb qui atén) i la llista va al dia del primer, amb ell triat i en verd
    // 4.09 (l'usuari: «quan es mira l'encàrrec de l'avís per web ha de sortir l'encàrrec complet i demanar si s'imprimeix»): un per un,
    // l'encàrrec sencer (client, telèfon, dia i hora, línies, total, observacions) i «🖨 IMPRIMIR?»
    const dm = s => String(s || '').slice(0, 10).split('-').reverse().join('/');
    for (let i = 0; i < nous.length; i++) {
      const w = nous[i]; let e = null, l = [];
      try { const j = await api('enc_dia', '&doc=' + w.doc); e = j && j.l ? j.l.find(x => String(x.doc) === String(w.doc)) : null; } catch (x) {}
      try { l = (await api('enc_lin', '&doc=' + w.doc)) || []; } catch (x) {}
      e = e || w;
      const t = '🌐 ENCÀRREC PER INTERNET' + (nous.length > 1 ? ' (' + (i + 1) + ' de ' + nous.length + ')' : '') + '\nNº ' + w.doc + ' · ' + (e.n || w.n || '') + (e.tel ? ' · 📞 ' + e.tel : '')
        + '\nper al ' + dm(e.f || w.f) + ((e.h || w.h) ? ' a les ' + (e.h || w.h) : '') + '\n\n'
        + l.map(x => (+x.can) + ' × ' + (x.d || '') + '   ' + es(+x.imp) + (x.nota ? '\n   ✎ ' + x.nota : '')).join('\n')
        + '\n\nTOTAL ' + es(+(e.t ?? w.t)) + ' €' + (e.obs ? '\n' + e.obs : '') + '\n\n🖨 IMPRIMIR-LO?';
      const ed = $('dlgTxt'), s = ed.style.cssText;
      ed.style.cssText = 'white-space:pre-line;font-size:22px;line-height:1.3;color:#000;background:#c8f7d0;border:4px solid #1fbf3a;border-radius:10px;padding:14px;text-align:left;margin:10px 0 20px;max-height:60vh;overflow:auto';
      const imp = await dlg(t, {ok: '🖨 SÍ, IMPRIMIR', no: 'NO'}); ed.style.cssText = s;
      if (imp) await encImprimir([w.doc]);
    }
    nous.forEach(e => encWVistos.add(String(e.doc)));
    try { await apiPost('encw_vist', {docs: nous.map(e => ({any: +e.any, doc: e.doc})), cajero: cajero.n || cajero.c}); } catch (e) {}
    encWNous = []; $('btnEnc').classList.remove('encparpa'); $('encW').textContent = '';
    await pintaEncLista(nous[0].doc); open('mEnc'); return;
  }
  await pintaEncLista(); open('mEnc');
}
async function avisVerd(t) {
  const e = $('dlgTxt'), s = e.style.cssText; e.style.cssText = 'white-space:pre-line;font-size:30px;line-height:1.25;color:#000;background:#c8f7d0;border:4px solid #1fbf3a;border-radius:10px;padding:14px;text-align:center;margin:10px 0 20px';
  await avis(t); e.style.cssText = s;
}
async function pintaEncLista(doc) {
  const j = await api('enc_dia', doc ? '&doc=' + doc : '&f=' + encF + (encFil !== 4 ? '' : '&pend=1')); if (!j) return;
  if (j.error) { $('encErr').textContent = j.error; return; }
  encF = j.f; $('encFecD').value = encF; $('encN').textContent = '';
  $('encDia').textContent = encF.split('-').reverse().join('/') + ' ' + DIES[new Date(encF + 'T12:00').getDay()];
  const q = $('encQ').value.trim().toLowerCase(), k = encOrd, num = ['doc', 'cli', 't', 'efe'].includes(k);
  // TPV 4.04 (l'usuari: «els encàrrecs web han d'estar al mateix espai que els de cada botiga, només amb una marca WEB, igual que els de plantilla»)
  $('encFil').textContent = ['VEURE: TOTS', '📅 DE PLANTILLA', '✍ FETS A MÀ', '🌐 PER INTERNET', '⏳ PENDENTS', '📄 ALBARANS'][encFil];
  $('encFil').style.color = encFil === 1 ? '#7b1fa2' : encFil === 3 ? '#0057b8' : encFil === 5 ? '#e65100' : '';
  encL = j.l.filter(e => (!q || String(e.n || '').toLowerCase().includes(q) || String(e.cli) === q)
    && (!encFil || encFil === 4 || (encFil === 5 ? !!e.alb : !e.alb && (encFil === 1 ? !!+e.pl : encFil === 3 ? !!+e.wb : !+e.pl && !+e.wb))));   // 5.130: els albarans (alb) només a TOTS i PENDENTS
  // 5.109 (l'usuari: «en la lista de encàrrecs lo primero que se ve siempre son los pendientes»): els no servits primer, després l'ordre triat
  encL.sort((a, b) => (encPendPrimer && ((a.tic === 'SI') - (b.tic === 'SI'))) || (k === 'doc' ? encOrdN(a.doc) - encOrdN(b.doc) : num ? (+a[k] || 0) - (+b[k] || 0) : String(a[k] || '').localeCompare(String(b[k] || ''))));
  if (doc) encSel = String(j.doc || doc); else if (!encE()) encSel = encL.length ? String(encL[0].doc) : null;
  $('encLista').innerHTML = encL.length ? encL.map(e => `<tr data-r="${e.doc}" class="${String(e.doc) === encSel ? 'on' : ''}${encWVistos.has(String(e.doc)) ? ' wnou' : ''}${e.tic === 'SI' ? ' serv' : e.alb ? ' alb' : +e.prep ? ' prep' : (+e.pl ? ' plan' : (+e.wb ? ' web' : ''))}"><td>${e.alb ? '<span class="malb">ALBARÀ</span>' : ''}${+e.pl ? '📅 ' : ''}${+e.wb ? '<span class="mwb">WEB</span>' : ''}${+e.ob ? '<span class="mob">A 🎁</span>' : ''}${e.doc}</td><td>${esc(e.caj || '')}</td><td class="n">${e.cli ?? ''}</td><td>${esc(e.n || '')}</td><td class="n">${es(+e.t)}</td><td class="n">${+e.efe > 0 ? es(+e.efe) : ''}</td><td>${esc(e.h || '')}</td><td>${esc(e.tel || '')}</td><td class="n">${+e.per ? +e.per : ''}</td></tr>`).join('') : '<tr><td colspan="9">' + (encFil === 4 ? 'No queda res pendent de recollir aquest dia.' : encFil ? 'No hi ha encàrrecs ' + (encFil === 1 ? 'de plantilla' : encFil === 3 ? 'per internet' : 'fets a mà') + ' aquest dia.' : 'No hi ha encàrrecs aquest dia.') + '</td></tr>';
  pintaEncDet();
}
async function pintaEncDet() {
  const e = encE(); document.querySelectorAll('#encLista tr').forEach(t => t.classList.toggle('on', t.dataset.r === encSel));
  $('encSer').textContent = e && !e.alb && e.tic === 'SI' ? '↩ RECUPERAR ENCÀRREC' : '✔ MARCAR SERVIT';   // 5.150
  if (!e) { $('encLin').innerHTML = ''; $('encInf').innerHTML = ''; return; }
  const l = e.alb ? await api('alb_lin', '&k=' + encodeURIComponent(e.k)) : await api('enc_lin', '&doc=' + e.doc); if (!l || String(e.doc) !== encSel) return;
  $('encLin').innerHTML = l.map(x => `<tr><td>${esc(x.d || '')}${x.nota ? '<br><small style="color:#7a00c0;font-weight:700">✎ ' + esc(x.nota) + '</small>' : ''}</td><td class="n">${+x.can}</td><td class="n">${es(+x.pre)}</td><td class="n">${es(+x.imp)}</td></tr>`).join('');
  $('encInf').innerHTML = (e.alb ? '<span class="malb">ALBARÀ DE L\'OFICINA</span>' + (+e.efe > 0 ? ' · cobrat ' + es(+e.efe) + ' €' : '') + '<br>' : '') + (e.tic === 'SI' ? '<b style="color:#00b000">' + (e.alb ? 'ENTREGAT' : 'SERVIT') + '</b><br>' : +e.prep ? '<b style="color:#e00000">PREPARAT</b><br>' : '') + (+e.wb ? '<span class="mwb">WEB</span>' : '') + (+e.ob ? '<span class="mob">A · AMICS 🎁</span>' : '') + `<b>Nº ${e.doc}</b> · ${esc(e.n || '')}` + (e.obs ? '<br>' + esc(e.obs) : '');
}
const encMou = n => { const d = new Date(encF + 'T12:00'); d.setDate(d.getDate() + n); encF = isoD(d); encSel = null; pintaEncLista(); };
$('btnEnc').onclick = () => { if (!fitAvisa()) abreEnc(); };
$('encLista').onclick = e => { const r = e.target.closest('[data-r]'); if (!r) return; encSel = r.dataset.r; pintaEncDet(); };
// 5.00 (l'usuari: «si cliquem dues vegades un encàrrec ens demana, amb lila; un botó de PREPARAT posa les lletres blaves, i si el servim es posa verd»)
$('encLista').ondblclick = async ev => {
  const r = ev.target.closest('[data-r]'); if (r) encSel = r.dataset.r; const e = encE(); if (e) (e.alb ? albMenu(e) : encMenu(e));
};
// 5.57 (l'usuari: «cuando escaneamos un código de encargos, ir directamente a ese encargo»): $lin = les línies → surt l'encàrrec sencer a sobre dels botons
async function encMenu(e, lin) {
  const dm = x => String(x || '').slice(0, 10).split('-').reverse().join('/');
  const det = !lin ? '' : '<p style="font-size:19px;margin:0 0 6px;color:#000">' + (+e.wb ? '<span class="mwb">WEB</span> ' : '') + (+e.ob ? '<span class="mob">A · AMICS 🎁</span> ' : '') + '📅 <b>' + dm(e.f) + (e.h ? ' · ' + esc(e.h) : '') + '</b>' + (e.tel ? ' · 📞 ' + esc(e.tel) : '') + '</p>'
    + '<div style="max-height:34vh;overflow:auto;background:#fff;border:1px solid #7b1fa2;border-radius:8px;padding:4px 8px"><table style="width:100%;font-size:19px;color:#000">' + lin.map(x => `<tr><td class="n" style="width:56px"><b>${+x.can}</b></td><td>${esc(x.d || '')}${x.nota ? '<br><small>✎ ' + esc(x.nota) + '</small>' : ''}</td><td class="n">${es(+x.imp)}</td></tr>`).join('') + '</table></div>'
    + '<p style="font-size:22px;font-weight:800;margin:6px 0;color:#000">TOTAL ' + es(+e.t) + ' €' + (+e.efe > 0 ? ' · A compte ' + es(+e.efe) + ' €' : '') + '</p>' + (e.obs ? '<p style="margin:0 0 6px;color:#000">' + esc(e.obs) + '</p>' : '');
  const op = await new Promise(res => {
    const m = document.createElement('div'); m.className = 'modal on'; m.id = 'encFit'; m.style.zIndex = '60'; m.tanca = () => { m.remove(); res(null); };
    const b = (c, txt, st) => `<button type="button" data-f="${c}" style="font-size:21px;padding:16px;margin:6px 0;width:100%;text-align:left;color:#000;border-radius:10px;${st}">${txt}</button>`;
    m.innerHTML = '<div class="box" style="max-width:' + (lin ? 680 : 520) + 'px;max-height:96vh;overflow:auto;background:#efe3fb;border:3px solid #7b1fa2"><h2 style="margin-top:0;color:#000">Encàrrec nº ' + e.doc + ' · ' + esc(e.n || '') + '</h2>' + det
      + (e.tic === 'SI' ? '<p style="color:#00b000;font-weight:700;font-size:18px">✔ Ja està servit</p>' + b('r', '↩ RECUPERAR ENCÀRREC <small>(torna a pendent)</small>', 'background:#fff;border:2px solid #7b1fa2')
        : b('p', +e.prep ? '↩ TREURE PREPARAT' : '📦 PREPARAT <small>(lletres vermelles)</small>', 'background:#ffe0e0;border:2px solid #e00000')
        + b('s', '✔ SERVIT <small>(lletres verdes)</small>', 'background:#d9f5d9;border:2px solid #00b000'))
      + b('t', '🎫 A TIQUET', 'background:#fff;border:2px solid #7b1fa2')
      + '<p><button type="button" class="sec" data-f="x" style="font-size:18px;padding:10px 18px;color:#000">Cancel·lar</button></p></div>';
    document.body.appendChild(m);
    m.onclick = x => { const k = x.target.closest('[data-f]'); if (!k) return; m.remove(); res(k.dataset.f === 'x' ? null : k.dataset.f); };
  });
  if (op === 't') encATiquet(false);
  else if (op === 's') { const c = await encClau(); if (!c) return; const j = await apiPost('enc_servit', {doc: e.doc, cajero: cajero.c, clave: c}); if (j.error) { await avis(j.error); return; } pintaEncLista(); }
  else if (op === 'r') encRecupera(e);
  else if (op === 'p') { const j = await apiPost('enc_preparat', {doc: e.doc, on: !+e.prep}); if (j.error) { $('encErr').textContent = j.error; return; } pintaEncLista(); }
}
// 5.130 (22/12/2026, l'usuari: «cuando vengan a recogerlo controlamos la entrega del albarán, le damos a aceptar y lo podemos cobrar o no
// cobrar; si lo cobramos queda marcado cobrado»): un ALBARÀ DE L'OFICINA de la llista d'encàrrecs no és cap tiquet ni cap venda de la caixa.
//   ENTREGAT = només es marca lliurat · ENTREGAT I COBRAR = es marca i s'obre Cobros › Albarans d'aquest client (cobrament d'albarà de sempre;
//   a final de mes, a la factura, el que s'ha cobrat es descompta com a entrega a compte).
async function albMenu(e) {
  const l = (await api('alb_lin', '&k=' + encodeURIComponent(e.k))) || [];
  const op = await new Promise(res => {
    const m = document.createElement('div'); m.className = 'modal on'; m.id = 'encFit'; m.style.zIndex = '60'; m.tanca = () => { m.remove(); res(null); };
    const b = (c, txt, st) => `<button type="button" data-f="${c}" style="font-size:21px;padding:16px;margin:6px 0;width:100%;text-align:left;color:#000;border-radius:10px;${st}">${txt}</button>`;
    const pen = r2(Math.max(0, +e.t - +e.efe));
    m.innerHTML = '<div class="box" style="max-width:680px;max-height:96vh;overflow:auto;background:#fff3e0;border:3px solid #e65100"><h2 style="margin-top:0;color:#000"><span class="malb">ALBARÀ</span> ' + esc(e.doc) + ' · ' + esc(e.n || '') + '</h2>'
      + '<div style="max-height:34vh;overflow:auto;background:#fff;border:1px solid #e65100;border-radius:8px;padding:4px 8px"><table style="width:100%;font-size:19px;color:#000">' + l.map(x => `<tr><td class="n" style="width:56px"><b>${+x.can}</b></td><td>${esc(x.d || '')}</td><td class="n">${es(+x.imp)}</td></tr>`).join('') + '</table></div>'
      + '<p style="font-size:22px;font-weight:800;margin:6px 0;color:#000">TOTAL ' + es(+e.t) + ' €' + (+e.efe > 0 ? ' · Cobrat ' + es(+e.efe) + ' € · Falta ' + es(pen) + ' €' : '') + '</p>'
      + (e.tic === 'SI' ? '<p style="color:#00b000;font-weight:700;font-size:18px">✔ Ja està entregat</p>' + b('u', '↩ TREURE ENTREGAT', 'background:#fff;border:2px solid #e65100')
                        : b('e', '✔ ENTREGAT <small>(sense cobrar)</small>', 'background:#d9f5d9;border:2px solid #00b000'))
      + (pen > 0 ? b('c', '💶 ' + (e.tic === 'SI' ? 'COBRAR' : 'ENTREGAT I COBRAR'), 'background:#c8e9cb;border:2px solid #2e7d32') : '<p style="color:#000;font-weight:700">Ja està tot cobrat.</p>')
      + '<p><button type="button" class="sec" data-f="x" style="font-size:18px;padding:10px 18px;color:#000">Cancel·lar</button></p></div>';
    document.body.appendChild(m);
    m.onclick = x => { const k = x.target.closest('[data-f]'); if (!k) return; m.remove(); res(k.dataset.f === 'x' ? null : k.dataset.f); };
  });
  if (!op) return;
  if (op === 'e' || op === 'u' || (op === 'c' && e.tic !== 'SI')) {
    const j = await apiPost('alb_entregat', {k: e.k, caj: cajero ? (cajero.n || cajero.c) : '', treu: op === 'u' ? 1 : 0}); if (j.error) { $('encErr').textContent = j.error; return; }
  }
  if (op !== 'c') { pintaEncLista(); return; }
  // cobrar: Cobros › Albarans amb aquest client ja triat
  shut('mEnc'); creK = 'A'; creNet(); $('creErr').textContent = '';
  $('creTip').querySelectorAll('[data-k]').forEach(x => x.classList.toggle('on', x.dataset.k === 'A'));
  creCli = {n: e.n, ext: {o: 'F', c: +e.cli, tie: 0}}; open('mCre'); creMostra();
}
document.querySelectorAll('#mEnc th[data-o]').forEach(th => th.onclick = () => { encOrd = th.dataset.o; encPendPrimer = false; pintaEncLista(); });
$('encAnt').onclick = () => encMou(-1); $('encSeg').onclick = () => encMou(1);
$('encHoy').onclick = () => { encF = isoD(new Date()); encSel = null; pintaEncLista(); };
$('encFecD').onchange = () => { if ($('encFecD').value) { encF = $('encFecD').value; encSel = null; pintaEncLista(); } };
$('encQ').onclick = () => encKbAbre('cerca');   // la lupa: teclat gran i cerca d'encàrrecs de qualsevol dia
let encFil = 0;                                   // 0 = tots, 1 = només els de plantilla, 2 = només els fets a mà, 3 = els de la botiga web, 4 = pendents (4.98, l'usuari: el botó PENDENTS fora, va dins de VEURE)
$('encFil').onclick = async () => {   // 4.99: en lloc de passar d'un a l'altre, surten totes les opcions per triar
  const op = await triaOp('Quins encàrrecs vols veure?', [{c: 1, d: '📋 TOTS'}, {c: 5, d: '⏳ PENDENTS'}, {c: 2, d: '📅 DE PLANTILLA'}, {c: 3, d: '✍ FETS A MÀ'}, {c: 4, d: '🌐 PER INTERNET'}, {c: 6, d: '📄 ALBARANS'}]);   // 5.136 (l'usuari: «ha de haber ver albarans»)
  if (!op) return; encFil = [0, 0, 1, 2, 3, 4, 5][op]; encPendPrimer = false; encSel = null; pintaEncLista(); };
$('encBus').onclick = async () => { const n = ((await demana('Número d\'encàrrec', '', 'num')) || '').trim(); if (/^(20\d\d\s*-\s*)?\d+$/.test(n)) { $('encQ').value = ''; pintaEncLista(n); } };
const encPas = n => { const i = encL.findIndex(x => String(x.doc) === encSel); const t = encL[Math.min(encL.length - 1, Math.max(0, i + n))]; if (t) { encSel = String(t.doc); pintaEncDet(); const tr = document.querySelector('#encLista tr.on'); if (tr) tr.scrollIntoView({block: 'nearest'}); } };   // 5.103 (l'usuari: «al ir hacia abajo con las flechas los encargos no suben»)
$('encUp').onclick = () => encPas(-1); $('encDown').onclick = () => encPas(1);
// 5.150 (22/12/2026, l'usuari: «marcar servit ha de pedir contraseña; y un botón RECUPERAR ENCARGO si lo han marcado con equivocación»)
async function encClau() {
  if (!cajero) { abreCajeros(true); return null; }
  return ((await demana('Contraseña de ' + cajero.n + ':', '', 'password')) || '').trim() || null;
}
async function encRecupera(e) {
  if (!await siNo('Encàrrec ' + (e.n || e.doc) + ': RECUPERAR?\nTorna a estar pendent de recollir.')) return;
  const c = await encClau(); if (!c) return;
  const j = await apiPost('enc_recupera', {doc: e.doc, cajero: cajero.c, clave: c}); if (j.error) { await avis(j.error); return; }
  toast('Encàrrec recuperat: torna a estar pendent.'); pintaEncLista();
}
$('encSer').onclick = async () => {
  const e = encE(); if (!e) return;
  if (e.alb) { albMenu(e); return; }   // 5.130: un albarà es lliura des del seu menú (cobrar o no)
  if (e.tic === 'SI') { encRecupera(e); return; }   // 5.150: ja servit → RECUPERAR
  if (!await siNo('Encàrrec ' + (e.n || e.doc) + ' servit?')) return;
  const c = await encClau(); if (!c) return;
  const j = await apiPost('enc_servit', {doc: e.doc, cajero: cajero.c, clave: c}); if (j.error) { await avis(j.error); return; } pintaEncLista();
};
$('encAnu').onclick = async () => {
  const e = encE(); if (!e) return; if (e.alb) { $('encErr').textContent = 'És un albarà de l\'Oficina: s\'anul·la a l\'Oficina.'; return; }
  if (e.tic === 'SI') { $('encErr').textContent = 'Aquest encàrrec ja està servit.'; return; }
  if (+e.efe > 0) { $('encErr').textContent = 'Té ' + es(+e.efe) + ' € a compte: no es pot anul·lar. Es pot MODIFICAR (posar o treure articles) mentre el total no baixi del que s\'ha donat a compte, o tornar els diners amb MOVIMENT (sortida) posant el nº d\'encàrrec ' + e.doc + '.'; return; }
  if (!cajero) { abreCajeros(true); return; }   // 5.97: la contrasenya és la de la dependenta que hi ha a la caixa
  const clave = ((await demana('Anul·lar l\'encàrrec nº ' + e.doc + ' de ' + (e.n || '') + '.\nContraseña de ' + cajero.n + ':', '', 'password')) || '').trim(); if (!clave) return;
  const j = await apiPost('enc_borrar', {doc: e.doc, cajero: cajero.c, clave}); if (j.error) { $('encErr').textContent = j.error; return; } if (j.avis) await avis(j.avis + '.'); encSel = null; pintaEncLista();
};
async function encATiquet(mod) {
  const e = encE(); if (!e) return; if (e.alb) { albMenu(e); return; }   // 5.130: un albarà no passa a tiquet
  if (e.tic === 'SI') { $('encErr').textContent = 'Aquest encàrrec ja està servit.'; return; }
  if (lines.length && !await siNo('Se sustituirá el ticket actual por el encargo. ¿Seguir?')) return;
  const j = await api('enc_ver', '&doc=' + e.doc); if (!j) return;
  if (j.error) { $('encErr').textContent = j.error; pintaEncLista(); return; }
  parkRef = null; setCli(j.cli ? {c: +j.cli.c, n: j.cli.n, t: j.cli.t ? +j.cli.t : 1} : null);
  // 5.123 (l'usuari: «passem un encàrrec a tiquet, afegim un cafè i no surt a la pantalleta dels cafès»): les línies de l'encàrrec ja = can (no van a la tauleta); el que s'hi afegeixi, sí
  lines = j.lineas.map(l => ({art: +l.art, d: l.d, can: +l.can, pre: +l.pre, tar: +l.tar || tarifa, man: 1, nota: l.nota || '', ja: mod ? 0 : +l.can})); sel = lines.length - 1; buf = '';
  // 5.151 (22/12/2026, l'usuari: «cuando pasamos un encàrrec a modificar ha de mirar qué tarifa tenía y no modificarla, sea de un trabajador o de un cliente»):
  //   el tiquet agafa la tarifa de l'encàrrec (la de més línies), sense preguntar res; el que s'hi afegeix va al mateix preu i les línies no es tornen a preuar
  { const n = {}; j.lineas.forEach(l => { const t = +l.tar; if (t > 0 && D.tarifas.some(x => x.c === t)) n[t] = (n[t] || 0) + 1; });
    const tE = Object.keys(n).sort((a, b) => n[b] - n[a])[0]; if (tE) tarifa = +tE; }
  encNou = null; encRef = {doc: e.doc, efe: j.efe, nom: j.nomc, tel: j.tel || '', fec: j.fec, hor: j.hor || '', lin: j.lin || [], per: j.per || '', ob: !!+j.ob, mod: !!mod}; pintaTicket(); pintaTarifa(); shut('mEnc');
  toast(mod ? 'Encàrrec nº ' + e.doc + ' carregat: canvia el tiquet (toca 2 cops una línia per posar-hi una NOTA) i prem el TOTAL per guardar-lo.' :'Encargo cargado. ' + (j.efe > 0 ? 'A cuenta ' + es(j.efe) + ' €: se descontará al cobrar.' : 'Cóbralo.'));
}
$('encTiq').onclick = () => encATiquet(false); $('encMod').onclick = () => encATiquet(true);
// ENTRAR ENCARREC (com el tpvwin): demana la data, torna a la caixa amb el rètol ** ENCARREC ** i el TOTAL obre la fitxa
// 5.116 (21/12/2026, l'usuari: «cuando entras en encargos siempre ha de salir el mismo día» → «Encargo nuevo: hoy»): l'encàrrec nou surt sempre amb
// el dia d'avui; ja no es recorda el dia del darrer encàrrec (3.25)
// 5.135 (22/12/2026, l'usuari: «cuando entramos un encàrrec nou preguntará: ¿clients de botiga o clients d'albarà?»): dues icones grans.
// Botiga = l'encàrrec de sempre. Albarà = tria el client de facturació i el tiquet passa a ALBARANS (rètol taronja): el TOTAL fa l'albarà.
$('encNou').onclick = async () => {
  const t = await new Promise(res => {
    const m = document.createElement('div'); m.className = 'modal on'; m.style.zIndex = '60';
    const b = (c, ic, txt, st) => `<button type="button" data-f="${c}" style="flex:1;min-height:180px;font-size:24px;font-weight:800;color:#000;border-radius:14px;${st}"><div style="font-size:64px">${ic}</div>${txt}</button>`;
    m.innerHTML = '<div class="box" style="max-width:720px"><h2 style="margin-top:0;color:#000">💬 Encàrrec nou</h2><div style="display:flex;gap:16px">'
      + b('B', '🧾', 'CLIENT D\'ENCÀRREC', 'background:#d9f5d9;border:3px solid #2e7d32') + b('A', '📄', 'CLIENT D\'ALBARÀ', 'background:#ffcc80;border:3px solid #e65100')
      + '</div><p><button type="button" class="sec" data-f="x" style="font-size:18px;padding:10px 18px;color:#000">Cancel·lar</button></p></div>';
    document.body.appendChild(m);
    m.onclick = e => { const k = e.target.closest('[data-f]'); if (!k) return; m.remove(); res(k.dataset.f === 'x' ? null : k.dataset.f); };
  });
  if (!t) return;
  // 5.140 (l'usuari: «el cliente lo pasamos al principio, tanto los clientes de albarà como los de encàrrec»): primer el client (icones), després la data
  shut('mEnc'); cliCobro = null; cliPerMov = null; encNou = null; encRef = null;
  if (t === 'B') { cliAbre('Client d\'encàrrec'); $('cliVar').style.display = ''; cliDespres = () => { $('encFecN').value = isoD(new Date()); encV(3); open('mEnc'); }; return; }
  cliAbre('Client d\'albarà', 'F', true); cliAlbBot = true; cliDeu = null;   // 5.143: no la llista de deutors de Cobros
  // 5.139 (l'usuari: «client d'albarà: no salen»): com Cobros › ALBARANS, de seguida la llista dels clients d'albarà d'aquesta botiga
  setTimeout(() => cliModo(true), 80);
  const n = cliObert; $('cliRes').innerHTML = '<p class="mut">Buscant els clients d\'albarà d\'aquesta botiga…</p>';
  api('clientes', '&tots=1&o=F&cob=A').then(l => { if (n !== cliObert) return; cliFac = Array.isArray(l) ? l : [];
    if (!$('cliQ').value.trim()) { if (cliFac.length) cliPintaFac(); else $('cliRes').innerHTML = '<p style="color:#c00;font-weight:700">Cap client de facturació té aquesta botiga a Dades Repartiment › Població (p. ex. «1 AIGUAFREDA»).</p>'; } }).catch(() => {});
};
$('encV3no').onclick = () => encV(1);
$('encV3ok').onclick = () => {
  if (!$('encFecN').value) return;
  encUlt.set($('encFecN').value);   // 3.25: el dia triat queda per al següent encàrrec
  encRef = null; encNou = {fec: $('encFecN').value, t: lines.length > 0}; shut('mEnc'); pintaTicket(); pintaTarifa();
  toast('ENCÀRREC del ' + encNou.fec.split('-').reverse().join('/') + ': posa els articles (toca 2 cops una línia per posar-hi una NOTA) i prem el TOTAL');
};
function abreEncForm() {
  const r = encRef && encRef.mod ? encRef : null;
  $('encTit').textContent = r ? 'ENCARREC Nº ' + r.doc : 'TOTAL ENCARREC'; $('encTot').textContent = es(total());
  $('encNom').value = r ? r.nom || '' : (cli ? cli.n : ''); $('encTel').value = r ? r.tel : (cli && cli.tel ? cli.tel : '');
  $('encFec').value = r ? r.fec : encNou.fec; $('encHor').value = r && /^\d{1,2}:\d\d$/.test(r.hor) ? r.hor.padStart(5, '0') : '';
  $('encAcu').value = r && r.efe > 0 ? String(r.efe).replace('.', ',') : ''; $('encAcu').disabled = false;   // 5.115: també en modificar (es torna a cobrar)
$('encPer').value = r ? r.per || '' : '';
  $('encImpC').checked = !r;   // 5.57.5 (16/12/2026, l'usuari: «los encargos manuales… son gente que no viene nunca: el código de barras es necesario»): encàrrec nou → el paper del client surt marcat
   $('encImpO').checked = r ? r.ob : false;
  const lin = r ? r.lin : [];
  $('encTx').innerHTML = Array.from({length: 12}, (_, i) => `<div><b>${i + 1}</b><input maxlength="36" data-l="${i}" value="${esc(lin[i] || '')}" readonly inputmode="none" style="cursor:pointer;background:#fff"><button type="button" class="sec" data-tx="${i}" title="Textos">📝</button></div>`).join('');
  encV(2); encCliPinta(); open('mEnc');
  encNumTria($('encAcu').disabled ? $('encHor') : $('encAcu'));
  if (!$('encNom').value) encKbAbre('nom');                    // sense nom: de seguida el teclat gran per buscar el client o posar VARIS
}
// ---- Fitxa de l'encàrrec: teclat numèric al lateral (a compte, hora, telèfon, persones) ----
let encNumC = null;
const ENC_NUM_T = {encAcu: 'DINERS A COMPTE', encHor: 'HORA (1030 = 10:30)', encTel: 'TELÈFON (9 xifres)', encPer: 'PERSONES'};
function encNumTria(i) { if (!i || i.disabled) return; encNumC = i; document.querySelectorAll('#encV2 input.encn').forEach(x => x.classList.toggle('on', x === i)); $('encNumQ').textContent = ENC_NUM_T[i.id] || ''; }
document.querySelectorAll('#encV2 input.encn').forEach(i => { i.addEventListener('focus', () => encNumTria(i)); i.addEventListener('pointerdown', () => encNumTria(i)); });
// Hora escrita amb números: 9 → 09:00, 930 → 09:30, 1030 → 10:30. null = no vàlida
const horaNorm = v => { const d = String(v || '').replace(/\D/g, '').slice(0, 4); if (!d) return ''; const h = d.length <= 2 ? +d : +d.slice(0, -2), m = d.length <= 2 ? 0 : +d.slice(-2); return h < 24 && m < 60 ? String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') : null; };
const telNorm = v => String(v || '').replace(/\D/g, '');
$('encHor').addEventListener('blur', () => { const n = horaNorm($('encHor').value); if (n) $('encHor').value = n; });
$('encNum').onclick = e => {
  const b = e.target.closest('[data-k]'); if (!b) return; const k = b.dataset.k;
  const ord = ['encAcu', 'encHor', 'encTel', 'encPer'].map($).filter(x => !x.disabled);
  const i = encNumC && !encNumC.disabled ? encNumC : ord[0]; if (!i) return; $('encErr').textContent = '';
  if (k === 'ok') {
    if (i.id === 'encHor') { const n = horaNorm(i.value); if (n === null) { $('encErr').textContent = 'Hora no vàlida (p. ex. 1030 = 10:30).'; return; } i.value = n; }
    if (i.id === 'encTel' && telNorm(i.value).length !== 9) { avisGran('EL TELÈFON HA DE TENIR\n9 XIFRES').then(() => encNumTria($('encTel'))); return; }
    encNumTria(ord[(ord.indexOf(i) + 1) % ord.length]); return;
  }
  if (k === 'cl') i.value = '';
  else if (k === 'bs') i.value = i.id === 'encHor' ? (d => d.length > 2 ? d.slice(0, -2) + ':' + d.slice(-2) : d)(i.value.replace(/\D/g, '').slice(0, -1)) : i.value.slice(0, -1);
  else if (k === ',') { if (i.id === 'encAcu' && !/[.,]/.test(i.value)) i.value = (i.value || '0') + ','; }
  else if (i.id === 'encHor') { const d = (i.value.replace(/\D/g, '') + k).slice(0, 4); i.value = d.length > 2 ? d.slice(0, -2) + ':' + d.slice(-2) : d; }
  else if (i.id === 'encAcu') { if (!/[.,]\d\d$/.test(i.value) && i.value.length < 8) i.value += k; }
  else if (i.id === 'encTel') { if (telNorm(i.value).length < 9) i.value = telNorm(i.value) + k; }
  else if (i.value.length < 4) i.value += k;
  encNumTria(i);
};
// ---- NOM i TEXTOS: teclat sencer gran al mig; per al nom, cerca de clients (nom, telèfon o codi) o VARIS = nom lliure sense fitxa ----
let encKbM = null, encKbTx = null, encKbN = 0, encKbTm = 0;
function encKbAbre(mode, inp) {
  encKbM = mode; encKbTx = inp || null; const nom = mode === 'nom', cer = mode === 'cerca';
  $('encKbT').textContent = nom ? 'NOM: busca la fitxa del client o escriu el nom i prem VARIS' : cer ? 'BUSCAR ENCÀRREC (qualsevol dia): nom, telèfon o nº' : 'TEXT LÍNIA ' + (+inp.dataset.l + 1);
  $('encKbQ').value = nom ? $('encNom').value : cer ? $('encQ').value : inp.value; $('encKbQ').maxLength = nom ? 25 : 36;
  $('encKbV').textContent = nom ? '✔ VARIS (nom lliure)' : cer ? '✔ FILTRAR AQUEST DIA' : '✔ ACCEPTAR';
  $('encKbR').style.display = nom || cer ? '' : 'none'; $('encKbR').innerHTML = '<p class="mut">' + (cer ? 'Escriu el nom, el telèfon o el nº de l\'encàrrec.' : 'Escriu el nom, el telèfon o el codi del client.') + '</p>';
  $('encKb').style.display = '';
  setTimeout(() => { const q = $('encKbQ'); q.focus(); const n = q.value.length; try { q.setSelectionRange(n, n); } catch (e) {} if (cer && q.value) encKbBusca(); }, 30);
  cliQObert = Date.now(); if (nom) cliQCarrega().then(() => { if (encKbM === 'nom' && $('encKb').style.display !== 'none') encKbBusca(); });   // 5.100: tots d'entrada, com Clients
}
async function encKbBusca() {
  const q = $('encKbQ').value.trim(), t = ++encKbN;
  if (encKbM === 'cerca' && q.length < 2 && !/^\d+$/.test(q)) { $('encKbR').innerHTML = '<p class="mut">Escriu el nom, el telèfon o ' + (encKbM === 'cerca' ? 'el nº de l\'encàrrec.' : 'el codi del client.') + '</p>'; return; }
  if (encKbM === 'cerca') {                       // encàrrecs pendents de qualsevol dia
    const r = await api('enc_cerca', '&q=' + encodeURIComponent(q)); if (!r || t !== encKbN || encKbM !== 'cerca') return;
    $('encKbR').innerHTML = r.length ? r.map(e => `<button type="button" data-ed="${e.doc}"><b>${esc(fDMY(e.f))}${e.h ? ' ' + esc(e.h) : ''}</b> ${+e.wb ? '<span class="mwb">WEB</span>' : ''}${+e.ob ? '<span class="mob">A</span>' : ''}${esc(e.n || '')} <small>nº ${e.doc}${e.tel ? ' · ' + esc(e.tel) : ''} · ${es(+e.t)} €${+e.efe > 0 ? ' (a compte ' + es(+e.efe) + ')' : ''}</small></button>`).join('')
      : '<p class="mut">Cap encàrrec pendent amb això.</p>';
    encwPinta(q, t); encxPinta(q, t);
    return;
  }
  const r = cliQBusca(q);
  $('encKbR').innerHTML = r.length ? cliQuadre(r) : '<p class="mut">Cap client: prem VARIS per posar aquest nom sense fitxa.</p>';
}
// 5.100 (20/12/2026, l'usuari: «en encargos la búsqueda de clientes ha de ser igual que en clientes»): el mateix quadre que Funcions › Clients
// (inc/llista_quadre.php): tots per ordre alfabètic d'entrada, el número al costat del nom i una P si té plantilla; es filtra mentre s'escriu
let cliQL = [], cliQObert = 0;   // cliQObert: el mateix toc que obre la cerca no tria cap client (com 5.07)
async function cliQCarrega() { const r = await api('clientes', '&tots=1'); if (Array.isArray(r)) cliQL = r.map(c => ({...c, t: c.t || 1})); return cliQL; }
const cliQN = s => String(s == null ? '' : s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
function cliQBusca(q) {
  q = cliQN(q).trim(); if (!q) return cliQL;
  const dg = /^[\d .\-]+$/.test(q) ? q.replace(/\D/g, '') : '';
  const l = cliQL.filter(c => cliQN(c.n).includes(q) || String(c.c).startsWith(q) || cliQN([c.n1, c.dni, c.tel, c.tel2, c.pob].join(' ')).includes(q)
    || (dg.length >= 3 && [c.tel, c.tel2].some(x => String(x || '').replace(/\D/g, '').includes(dg))));
  const ex = l.findIndex(c => String(c.c) === q); if (ex > 0) l.unshift(l.splice(ex, 1)[0]);   // el codi exacte, el primer
  return l;
}
const cliQuadre = l => '<div class="llqg">' + l.slice(0, 600).map(c => `<button type="button" class="llqi" data-cq="${c.c}"><span><span data-notr>${esc(c.n || '#' + c.c)}</span> <b class="llqnum">${c.c}</b>${c.pl ? ' <b class="llqpl">P</b>' : ''}</span>${c.pob ? `<small>${esc(c.pob)}</small>` : ''}</button>`).join('') + '</div>'
  + (l.length > 600 ? '<p class="mut">+ ' + (l.length - 600) + ' · 🔍</p>' : '');
// TPV 4.03 (l'usuari: «si hi ha alguna modificació, passa per qualsevol botiga nostra per pagar o modificar amb el número d'encàrrec»):
// a la LUPA també surten els encàrrecs WEB d'altres botigues (pel nº, «ENC 1-57», el nom o el telèfon) → COBRAR AQUÍ o PORTAR-LO AQUÍ
let encW = [];
async function encwPinta(q, t) {
  const r = await api('encw_cerca', '&q=' + encodeURIComponent(q)); if (!r || !r.length || t !== encKbN || encKbM !== 'cerca') return;
  encW = r;
  // TPV 4.04: a la mateixa llista que els d'aquesta botiga, amb la marca WEB i la botiga on es recull
  if (!$('encKbR').querySelector('[data-ed]')) { const p = $('encKbR').querySelector('p.mut'); if (p) p.remove(); }   // 5.119: sense esborrar els de l'altra web
  $('encKbR').insertAdjacentHTML('beforeend', r.map((e, i) => `<button type="button" data-ew="${i}"><b>${esc(fDMY(e.f))}${e.h ? ' ' + esc(e.h) : ''}</b> <span class="mwb">WEB</span>${esc(e.n || '')} <small>🏪 ${esc(e.bn)} · nº ${e.doc}${e.tel ? ' · ' + esc(e.tel) : ''} · ${es(+e.t)} €${+e.efe > 0 ? ' (pagat ' + es(+e.efe) + ')' : ''}</small></button>`).join(''));
}
// 5.119 (21/12/2026, l'usuari: «cangirabent solo consulta los encargos» de riera.fleca360.com): a la lupa també els de l'altra web
// (enllaç de Botiga web), amb el nom de l'empresa; tocant-ne un es veu què porta. NOMÉS CONSULTA: no es cobra ni es porta aquí.
let encX = [];
async function encxPinta(q, t) {
  let j; try { j = await api('encx_cerca', '&q=' + encodeURIComponent(q)); } catch (e) { return; }
  if (t !== encKbN || encKbM !== 'cerca' || !j) return;
  if (j.error) { $('encKbR').insertAdjacentHTML('beforeend', '<p class="mut">🔗 ' + esc(j.web || '') + ': ' + esc(j.error) + '</p>'); return; }
  const r = j.l || []; if (!r.length) return;
  encX = r.map(e => ({...e, emp: j.emp || j.web}));
  const p = $('encKbR').querySelector('p.mut'); if (p && !$('encKbR').querySelector('[data-ed],[data-ew]')) p.remove();
  $('encKbR').insertAdjacentHTML('beforeend', encX.map((e, i) => `<button type="button" data-ex="${i}" style="border-left:6px solid #6a1b9a"><b>${esc(fDMY(e.f))}${e.h ? ' ' + esc(e.h) : ''}</b> ${+e.wb ? '<span class="mwb">WEB</span>' : ''}${esc(e.n || '')} <small>🔗 ${esc(e.emp)} · 🏪 ${esc(e.bn)} · nº ${e.y}-${e.doc}${e.tel ? ' · ' + esc(e.tel) : ''} · ${es(+e.t)} €${+e.efe > 0 ? ' (a compte ' + es(+e.efe) + ')' : ''}</small></button>`).join(''));
}
async function encxVeure(e) {
  let j; try { j = await api('encx_lin', '&tienda=' + e.tda + '&any=' + e.y + '&doc=' + e.doc); } catch (x) { j = null; }
  if (!j || j.error) { await avis((j && j.error) || 'No es pot llegir l\'encàrrec de l\'altra web.'); return; }
  const l = (j.l || []).map(x => es(+x.c) + ' × ' + (x.d || x.art) + '  ' + es(+x.i) + ' €').join('\n');
  await avis('🔗 ' + e.emp + ' · NOMÉS CONSULTA\nEncàrrec nº ' + e.y + '-' + e.doc + ' · ' + (e.n || '') + (e.tel ? ' · ' + e.tel : '')
    + '\n🏪 Es recull a ' + e.bn + ' el ' + fDMY(e.f) + (e.h ? ' ' + e.h : '') + '\n\n' + l
    + '\n\nTOTAL ' + es(+e.t) + ' € · a compte ' + es(+e.efe) + ' € · falta ' + es(r2(+e.t - +e.efe)) + ' €'
    + ((j.obs || []).length ? '\n\n' + j.obs.join('\n') : ''));
}
function triaOp(tit, l) {
  return new Promise(res => {
    const m = document.createElement('div'); m.className = 'modal on'; m.style.zIndex = '60';
    m.innerHTML = '<div class="box" style="max-width:560px"><h2 style="margin-top:0;white-space:pre-line">' + esc(tit) + '</h2>'
      + l.map(f => `<button type="button" class="mrow" data-f="${f.c}" style="font-size:19px;padding:14px;margin:6px 0;width:100%;text-align:left">${esc(f.d)}</button>`).join('')
      + '<p><button type="button" class="sec" data-f="x" style="font-size:18px;padding:10px 18px">Cancel·lar</button></p></div>';
    document.body.appendChild(m);
    m.onclick = e => { const b = e.target.closest('[data-f]'); if (!b) return; m.remove(); res(b.dataset.f === 'x' ? null : +b.dataset.f); };
  });
}
async function encwAccio(w) {
  const falta = r2(+w.t - (+w.efe || 0));
  const op = await triaOp('🌐 Encàrrec per internet nº ' + w.doc + ' · ' + (w.n || '') + '\n🏪 Es recull a ' + w.bn + ' el ' + fDMY(w.f) + (w.h ? ' ' + w.h : '') + ' · ' + es(+w.t) + ' €',
    (falta > 0 ? [{c: 1, d: '💶 COBRAR AQUÍ ' + es(falta) + ' € (el recull a ' + w.bn + ')'}] : [])
      .concat([{c: 2, d: '🏪 PORTAR-LO A AQUESTA BOTIGA (per modificar-lo o recollir-lo aquí)'}]));
  if (!op) return;
  if (!cajero) { await avis('Tria primer el caixer.'); return; }
  if (op === 1) {
    const f = await triaOp('Com paga ' + es(falta) + ' €?', [{c: 0, d: '💶 EFECTIU'}].concat(D.cobros.filter(c => +c.val !== 1 && +c.c !== 1 && +c.cli !== 1).map(c => ({c: +c.c, d: '💳 ' + c.n}))));
    if (f === null) return;
    const j = await apiPost('encw_cobrar', {tienda: +w.tienda, any: +w.any, doc: w.doc, cajero: cajero.c, cobro: f});
    if (!j || j.error) { await avis((j && j.error) || 'No s\'ha pogut cobrar.'); return; }
    await avis('✔ Cobrat ' + es(j.imp) + ' €.\nL\'encàrrec nº ' + w.doc + ' queda pagat: a ' + j.alla + ' ja no l\'han de cobrar.'); encKbBusca(); return;
  }
  if (!await siNo('Portar l\'encàrrec nº ' + w.doc + ' de ' + w.bn + ' a aquesta botiga?\nTindrà un número nou d\'aquí, i es recollirà aquí.')) return;
  const j = await apiPost('encw_portar', {tienda: +w.tienda, any: +w.any, doc: w.doc, cajero: cajero.c}); if (j.avis) await avis(j.avis + '.');
  if (!j || j.error) { await avis((j && j.error) || 'No s\'ha pogut portar.'); return; }
  $('encKb').style.display = 'none'; $('encQ').value = ''; pintaEncLista(j.doc);
  await avis('✔ Ara és l\'encàrrec nº ' + j.doc + ' d\'aquesta botiga (abans nº ' + w.doc + ' de ' + j.alla + ').\nJa el pots modificar o recollir aquí.');
}
$('encKbQ').addEventListener('input', () => { if (encKbM === 'nom' || encKbM === 'cerca') { clearTimeout(encKbTm); encKbTm = setTimeout(encKbBusca, 250); } });
$('encKbR').onclick = e => {
  const ew = e.target.closest('[data-ew]'); if (ew) { encwAccio(encW[+ew.dataset.ew]); return; }
  const ex = e.target.closest('[data-ex]'); if (ex) { encxVeure(encX[+ex.dataset.ex]); return; }
  const ed = e.target.closest('[data-ed]');                      // un encàrrec trobat: s'obre el seu dia amb ell marcat
  if (ed) { $('encKb').style.display = 'none'; $('encQ').value = ''; pintaEncLista(ed.dataset.ed); return; }
  const f = e.target.closest('[data-cq]'); if (!f || Date.now() - cliQObert < 600) return; const c = cliQL.find(x => String(x.c) === f.dataset.cq); if (!c) return;
  setCli(c); $('encNom').value = String(c.n || '').slice(0, 25); if (c.tel && !$('encTel').value) $('encTel').value = telNorm(c.tel).slice(0, 9); encCliPinta();
  $('encKb').style.display = 'none'; encNumTria($('encTel').value ? ($('encAcu').disabled ? $('encHor') : $('encAcu')) : $('encTel'));
};
$('encKbV').onclick = () => {
  const v = $('encKbQ').value.replace(/\s+/g, ' ').trim();
  if (encKbM === 'cerca') { $('encQ').value = v; $('encKb').style.display = 'none'; pintaEncLista(); return; }   // filtra la llista del dia que es veu
  if (encKbM === 'nom') { if (!v) { $('encKbR').innerHTML = '<p class="err">Escriu el nom.</p>'; return; } if (cli) setCli(null); $('encNom').value = v.slice(0, 25); encCliPinta(); encNumTria($('encTel')); }
  else if (encKbTx) encKbTx.value = v.slice(0, 36);
  $('encKb').style.display = 'none';
};
$('encKbX').onclick = () => { $('encKb').style.display = 'none'; };
$('encKbF').onsubmit = e => { e.preventDefault(); $('encKbV').click(); };   // ENTER (teclat de pantalla o físic) = VARIS / ACCEPTAR
$('encKbQ').onkeydown = e => { if (e.key === 'Escape') $('encKbX').click(); };
$('encNom').onclick = () => encKbAbre('nom');
// El nom pot ser lliure (client 0 / encàrrecs varis) o la fitxa d'un client
const encCliPinta = () => { $('encCliN').innerHTML = cli ? 'Fitxa client #' + cli.c + ' <button type="button" class="sec" id="encCliX" title="Treure la fitxa (nom lliure)">✖</button>' : 'Nom lliure (sense fitxa)'; };
$('encCliN').onclick = e => { if (e.target.id === 'encCliX') { setCli(null); encCliPinta(); } };
$('encCli').onclick = () => encKbAbre('nom');
let encTxDe = 0;
$('encTx').onclick = async e => {
  const inp = e.target.closest('input[data-l]'); if (inp) { encKbAbre('tx', inp); return; }   // la línia de text: teclat gran
  const b = e.target.closest('[data-tx]'); if (!b) return; encTxDe = +b.dataset.tx;
  const l = await api('enc_textos'); if (!l) return;
  $('encTxL').innerHTML = '<button type="button" data-lliure="1" style="font-weight:800">✏️ TEXT LLIURE (escriure-lo)</button>' + (l.length ? l.map(t => `<button type="button" class="sec" data-t="${esc(t.d)}">${esc(t.d)}</button>`).join('') : '<p>No hi ha textos (Gestió › TEXTES ENCARRECS).</p>') + '<button type="button" data-t="">✖ Tancar</button>';   // 5.09: text lliure
  $('encTxL').style.display = '';
};
$('encTxL').onclick = e => {
  const f = e.target.closest('[data-cf]');
  if (f) { if (f.dataset.cf) { const c = JSON.parse(f.dataset.cf); setCli(c); $('encNom').value = String(c.n || '').slice(0, 25); if (c.tel && !$('encTel').value) $('encTel').value = c.tel; encCliPinta(); } $('encTxL').style.display = 'none'; return; }
  if (e.target.closest('[data-lliure]')) { $('encTxL').style.display = 'none'; encKbAbre('tx', document.querySelector(`#encTx [data-l="${encTxDe}"]`)); return; }   // 5.09
  const b = e.target.closest('[data-t]'); if (!b) return; if (b.dataset.t) document.querySelector(`#encTx [data-l="${encTxDe}"]`).value = b.dataset.t; $('encTxL').style.display = 'none'; };
$('encAtras').onclick = () => shut('mEnc');
// ACCEPTAR: desa l'encàrrec; el a compte (encàrrec nou) es cobra amb la pantalla de cobrament del tiquet (5.114)
$('encOk').onclick = async () => {
  const r = encRef && encRef.mod ? encRef : null, acu = r2(parseFloat(($('encAcu').value || '0').replace(',', '.')) || 0);
  $('encErr').textContent = '';
  if (!$('encNom').value.trim()) { encKbAbre('nom'); return; }
  const hn = horaNorm($('encHor').value); if (hn === null) { $('encErr').textContent = 'Hora no vàlida (p. ex. 1030 = 10:30).'; encNumTria($('encHor')); return; } $('encHor').value = hn;
  if (telNorm($('encTel').value).length !== 9) { await avisGran('FALTA EL TELÈFON\nDEL CLIENT\n(9 xifres)'); encNumTria($('encTel')); return; }
  $('encTel').value = telNorm($('encTel').value);
  if (!r && acu > total()) { $('encErr').textContent = 'El a compte no pot superar el total (' + es(total()) + ' €).'; return; }
  // 5.114 (21/12/2026, l'usuari: «los encargos ha de pasar como están a cuenta si son efectivo o tarjeta igual que un ticket»): abans el a compte
  // era sempre en efectiu (19/11/2026). Ara el a compte obre la pantalla de cobrament del tiquet: EFECTIU ple, CAIXA (canvi), DATÀFON,
  // 0 + CAIXA = targeta i les altres formes (també una part en efectiu i la resta amb targeta). CAIXA/IMPRIMIR = imprimeix el del client.
  encRepaga = false;
  if (!r && acu > 0) {
    abreCobro({t: acu, lbl: 'A COMPTE ENCÀRREC', sub: $('encNom').value.trim() + ' · total ' + es(total()) + ' €', acompte: true,
      paga: (forma, efe, imp) => encGuarda(forma === null ? null : forma, forma === null ? 0 : r2(+efe || 0), imp, acu)});
    return;
  }
  // 5.115 (21/12/2026, l'usuari: «en modificar se ha de poder modificar cómo lo han pagado»): si té a compte (o se n'hi posa), es pot tornar a
  // cobrar: el d'abans es treu de la caixa i es grava el nou (import i forma) amb la pantalla de cobrament. Només dins la mateixa Z.
  const vell = r ? r2(+r.efe || 0) : 0;
  if (r && (vell > 0 || acu > 0)) {
    if (acu > total() + 0.004) { $('encErr').textContent = 'El a compte no pot superar el total (' + es(total()) + ' €).'; return; }
    const canvia = Math.abs(acu - vell) > 0.004 || await siNo('A cuenta ' + es(vell) + ' €.\n\n¿Cambiar cómo lo ha pagado (efectivo, tarjeta...)?');
    if (canvia) {
      encRepaga = true;
      if (acu > 0) {
        abreCobro({t: acu, lbl: 'A COMPTE ENCÀRREC Nº ' + r.doc, sub: (vell > 0 ? 'Abans ' + es(vell) + ' € (es treu) · ' : '') + 'total ' + es(total()) + ' €', acompte: true,
          paga: (forma, efe, imp) => encGuarda(forma === null ? null : forma, forma === null ? 0 : r2(+efe || 0), imp, acu)});
        return;
      }
      if (!await siNo('¿Quitar el a cuenta de ' + es(vell) + ' €? (hay que devolver el dinero al cliente)')) { encRepaga = false; return; }
      const e0 = await encGuarda(null, 0, false, 0); if (e0) $('encErr').textContent = e0; return;
    }
  }
  const err = await encGuarda(null, 0, false); if (err) $('encErr').textContent = err;
};
// La resta del encàrrec amb una altra forma de pagament (no efectiu, que ja és el a compte): el encàrrec queda pagat del tot
let encPagD = null;
function encPagAbre(acu, resta) {
  const fs = D.cobros.filter(c => +c.val !== 1);              // no «tiquet a 0»
  if (!fs.length) { $('encErr').textContent = 'No hi ha cap altra forma de pagament activada.'; return; }
  encPagD = {acu, resta, sel: null};
  $('encPagF').textContent = es(resta); $('encPagErr').textContent = '';
  $('encPagL').innerHTML = fs.map(c => `<button type="button" data-ep="${c.c}">${esc(c.n)}</button>`).join('');
  open('mEncPag');
}
$('encPagL').onclick = async e => {
  const b = e.target.closest('[data-ep]'); if (!b || !encPagD) return;
  const o = D.cobros.find(c => +c.c === +b.dataset.ep); if (!o) return;
  if ((+o.c === 1 || +o.cli === 1) && !cli) { $('encPagErr').textContent = o.n + ": cal la fitxa del client (NOM → triar el client)."; return; }
  if (!await siNo(o.n + ' · ' + es(encPagD.resta) + ' €\nCORRECTE?')) return;
  const err = await encGuarda(+o.c, encPagD.acu, false, r2(encPagD.acu + encPagD.resta));   // a compte = el total: efectiu + la resta amb aquesta forma
  if (err) { $('encPagErr').textContent = err; return; }
  shut('mEncPag'); encPagD = null;
};
$('encPagNo').onclick = () => { shut('mEncPag'); encPagD = null; };
// 3.13: DIADA / OFERTA plena: el servidor diu què en queda; només un administrador (codi) o la llave mestra la deixa passar
async function clauOferta(j) {
  const t = (j.falta && j.falta.length ? j.falta.join('\n') : j.error) + "\n\nNomés un ADMINISTRADOR pot passar-se de la quantitat.\nCodi de l'administrador:";
  return ((await demana(t, '', 'password')) || '').trim();
}
// 4.26 (l'usuari: «cuando se superan los límites se necesita una llamada telefónica o whatsapp para confirmar»): → {com, qui} o null (no confirmat)
document.body.insertAdjacentHTML('beforeend', '<div class="modal" id="mEncConf" style="z-index:9400"><div class="box" style="width:min(720px,96vw);max-width:none;color:#111"><h2>FORA D\'HORA · CONFIRMAR AMB L\'OBRADOR</h2>'
  + '<div id="ecfL" style="font-size:18px;line-height:1.4;max-height:30vh;overflow:auto"></div><p id="ecfT" style="font-size:22px;font-weight:700"></p>'
  + '<p><a id="ecfW" target="_blank" rel="noopener" style="display:inline-block;background:#d8f5d8;color:#111;border:1px solid #888;border-radius:8px;padding:12px 18px;font-size:18px;text-decoration:none">💬 Obrir WhatsApp amb el missatge</a></p>'
  + '<label style="font-size:18px">Qui ho ha confirmat?<input id="ecfQ" maxlength="40" autocomplete="off" style="width:100%;font-size:24px"></label><p id="ecfE" class="err"></p>'
  + '<p style="display:flex;gap:8px;flex-wrap:wrap">' + [['ecfTel', '📞 CONFIRMAT PER TELÈFON', '#d8f5d8'], ['ecfWa', '💬 CONFIRMAT PER WHATSAPP', '#d8f5d8'], ['ecfNo', 'NO CONFIRMAT', '#ffd6d6']].map(b => `<button type="button" id="${b[0]}" style="background:${b[2]};color:#111;border:1px solid #888;font-size:18px;padding:14px 16px">${b[1]}</button>`).join('') + '</p></div></div>');
function encConfirma(j) {
  return new Promise(res => {
    const o = j.obr || {};
    $('ecfL').innerHTML = (j.falta || []).map(x => '<div>• ' + esc(x) + '</div>').join('');
    $('ecfT').textContent = o.tel ? '📞 ' + (o.nom ? o.nom + ': ' : '') + o.tel + (o.mob && o.mob !== o.tel ? ' · ' + o.mob : '') : 'L\'obrador no té telèfon posat a la seva fitxa (Proveïdors).';
    $('ecfW').href = 'https://wa.me/' + (o.mob ? '34' + o.mob : '') + '?text=' + encodeURIComponent(j.wa || '');   // sense mòbil, WhatsApp demana a qui
    $('ecfQ').value = ''; $('ecfE').textContent = '';
    const fi = v => { shut('mEncConf'); res(v); };
    const si = com => () => { const q = $('ecfQ').value.trim(); if (q.length < 2) { $('ecfE').textContent = 'Escriu qui ho ha confirmat.'; $('ecfQ').focus(); return; } fi({com, qui: q}); };
    $('ecfTel').onclick = si('tel'); $('ecfWa').onclick = si('wa'); $('ecfNo').onclick = () => fi(null);
    open('mEncConf'); setTimeout(() => $('ecfQ').focus(), 50);
  });
}
let encRepaga = false;   // 5.115: modificar tornant a cobrar el a compte
async function encGuarda(cobro, efectivo, impCob, acuTot, claveOfer, conf) {
  const r = encRef && encRef.mod ? encRef : null;
  const lin = [...document.querySelectorAll('#encTx [data-l]')].map(i => i.value);
  if (impCob) $('encImpC').checked = true;                    // CAIXA/IMPRIMIR = imprimir el del client
  const j = await apiPost('enc_guardar', {doc: r ? r.doc : null, cajero: cajero.c, cliente: cli ? cli.c : null, nombre: $('encNom').value, tel: $('encTel').value, fecha: $('encFec').value, hora: $('encHor').value, acuenta: acuTot !== undefined ? acuTot : (parseFloat(($('encAcu').value || '0').replace(',', '.')) || 0), cobro, efectivo, per: $('encPer').value, ob: $('encImpO').checked, imp: $('encImpC').checked, obs: lin, clave_ofer: claveOfer || ofertaClau || '', conf: conf || null, repaga: r && encRepaga ? 1 : 0, lineas: lines.map(l => ({art: l.art, can: l.can, pre: l.pre, tar: l.tar, nota: l.nota || ''}))});
  if (j.error && j.confirma) { const c = await encConfirma(j); if (!c) return 'No confirmat per l\'obrador: l\'encàrrec NO s\'ha desat.'; return encGuarda(cobro, efectivo, impCob, acuTot, claveOfer, c); }
  if (j.error && j.oferta) { const c = await clauOferta(j); if (!c) return j.error; return encGuarda(cobro, efectivo, impCob, acuTot, c, conf); }
  if (j.error) return j.error;
  shut('mPay'); shut('mForma');
  const imp = [$('encImpC').checked, $('encImpO').checked];
  encF = $('encFec').value || encF; encUlt.set(encF); encSel = String(j.doc); $('encQ').value = '';
  lines = []; sel = -1; buf = ''; parkRef = null; encRef = null; encNou = null; ofertaClau = ''; setCli(null); pintaTicket(); pintaTarifa();
  encV(1); pintaEncLista();                                    // com el tpvwin: torna a la pantalla d'encàrrecs per fer-ne un altre o llistar
  toast('Encàrrec nº ' + j.doc + (r ? ' modificat' : ' guardat') + (j.acuenta > 0 ? ' · a compte ' + es(j.acuenta) + ' €' : '') + (j.alb ? ' · albarà ' + j.alb + ' (viatge 2)' : ''), j.alb ? 5000 : 2600);
  if (j.avis) await avis(j.avis + '.');
  if (imp[0]) encImprimir([j.doc]); if (imp[1]) encImprimir([j.doc], 'OBRADOR');
  return '';
}
// 4.13 (l'usuari: «en el encargo se ha de poner el código de barras del encargo para encontrarlo rápido»): codi de barres Code 128
// amb «ENC» + número, just a sota del número de l'encàrrec (4.14, l'usuari: «debajo del número de encargo»); llegit amb el lector a la Caixa (pantalla principal o la d'encàrrecs) obre aquest encàrrec
const C128 = '212222 222122 222221 121223 121322 131222 122213 122312 132212 221213 221312 231212 112232 122132 122231 113222 123122 123221 223211 221132 221231 213212 223112 312131 311222 321122 321221 312212 322112 322211 212123 212321 232121 111323 131123 131321 112313 132113 132311 211313 231113 231311 112133 112331 132131 113123 113321 133121 313121 211331 231131 213113 213311 213131 311123 311321 331121 312113 312311 332111 314111 221411 431111 111224 111422 121124 121421 141122 141221 112214 112412 122114 122411 142112 142211 241211 221114 413111 241112 134111 111242 121142 121241 114212 124112 124211 411212 421112 421211 212141 214121 412121 111143 111341 131141 114113 114311 411113 411311 113141 114131 311141 411131 211412 211214 211232'.split(' ');
function barresSvg(txt) {
  const v = [104]; for (const ch of String(txt)) v.push(ch.charCodeAt(0) - 32);
  let s = 104; for (let i = 1; i < v.length; i++) s += v[i] * i; v.push(s % 103);
  const pat = v.map(x => C128[x]).join('') + '2331112';
  let x = 10, r = '';                                            // 10 mòduls de marge blanc a cada costat
  for (let i = 0; i < pat.length; i++) { const w = +pat[i]; if (i % 2 === 0) r += `<rect x="${x}" y="0" width="${w}" height="40"/>`; x += w; }
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${x + 10} 40" preserveAspectRatio="none" style="width:62mm;height:14mm;display:block;margin:2px auto 0" shape-rendering="crispEdges">${r}</svg><div style="text-align:center;font-size:12px;letter-spacing:2px">${txt}</div>`;
}
// 4.17 (l'usuari: «en la impressió del client, entre el total i el rètol, s'han de posar les observacions»): primer les observacions,
// en un paràgraf, i després el rètol (encàrrec web: WEB · BIZUM PENDENT / EMAIL / PAGAR ABANS DEL, cadascun en la seva fila)
function encObsTros(e) {
  const ls = e.ol != null ? String(e.ol).split('\n') : String(e.obs || '').split(' / ');
  let ret = [], obs = [];
  if (+e.wb) {
    const k = ls.findIndex(x => /^PAGAR ABANS/.test(x.trim()));
    if (k >= 0) { ret = ls.slice(0, k + 1); obs = ls.slice(k + 1); } else { ret = ls.slice(0, 1); obs = ls.slice(1); }
    // l'email llarg va en més d'una línia: es torna a ajuntar
    const r2 = []; ret.forEach(x => { x = x.trim(); if (!x) return; if (r2.length && /^EMAIL /.test(r2[r2.length - 1]) && !/^(PAGAR ABANS|WEB ·)/.test(x)) r2[r2.length - 1] += x; else r2.push(x); }); ret = r2;
  } else obs = ls;
  return {o: obs.join(e.ol != null ? '' : ' ').trim(), ret};   // les línies són trossos de 36 lletres d'un sol text
}
function encObsImp(e) {
  const {o, ret} = encObsTros(e);
  return (o ? `<p style="border-top:1px dashed #000;border-bottom:1px dashed #000;padding:4px 0"><b>OBSERVACIONS:</b><br>${esc(o)}</p>` : '')
       + (ret.length ? '<p>' + ret.map(esc).join('<br>') + '</p>' : '');
}
/** El paper d'un encàrrec (el mateix per a la impressora i per a la pantalla). */
async function encPaper(d, tit) { const r = await encDades(d); return r ? encPaperH(r.e, r.l, tit) : ''; }
function encPaperH(e, l, tit) {
  return `<div class="t"><h3>${tit ? tit + ' · ' : ''}ENCÀRREC Nº ${e.doc}</h3>${barresSvg(encBarres(e.doc))}<p><b>${esc(e.n || '')}</b>${e.tel ? '<br>Tel. ' + esc(e.tel) : ''}<br>${esc((e.f || encF).split('-').reverse().join('/'))}${e.h ? ' · ' + esc(e.h) : ''}${+e.per ? ' · ' + +e.per + ' pers.' : ''}</p><table>${l.map(x => `<tr><td>${+x.can}</td><td>${esc(x.d || '')}</td><td style="text-align:right">${es(+x.imp)}</td></tr>` + (x.nota ? `<tr><td></td><td colspan="2"><b>** ${esc(x.nota)}</b></td></tr>` : '')).join('')}</table><p><b>TOTAL ${es(+e.t)} €</b>${+e.efe > 0 ? '<br>A compte ' + es(+e.efe) + ' €' : ''}</p>${encObsImp(e)}<p><small>Caixer/a: ${esc(e.caj || '')}</small></p></div>`;
}
// 5.81 (19/12/2026, l'usuari: «la impresión de encargos sale muy mal, mira la letra y la impresora de tickets»): la impressora de tiquets va en mode
// text i agafava el text de la pantalla (columnes barrejades, tot a doble alt i el codi de barres perdut). Ara el paper es fa per a ella, com el
// tiquet (ticket.php): 48 lletres, ordres ESC/POS dins del text i el codi de barres de debò. No obre el calaix (f360nocal).
const impNet = s => String(s ?? '').replace(/[\x00-\x1f]+/g, ' ').replace(/[–—]/g, '-').replace(/[‘’]/g, "'").replace(/[^\x20-\xff€]/g, '').replace(/\s+/g, ' ').trim();
const impTr = s => window.trCx ? window.trCx(s) : s;              // la Caixa en castellà
function impParteix(s, a) {                                        // en línies de «a» lletres com a molt, per paraules
  const o = []; let l = '';
  for (let p of impNet(s).split(' ')) {
    while (p.length > a) { if (l) { o.push(l); l = ''; } o.push(p.slice(0, a)); p = p.slice(a); }
    if (l && l.length + 1 + p.length > a) { o.push(l); l = p; } else l = l ? l + ' ' + p : p;
  }
  if (l) o.push(l); return o;
}
const IMPA = 48, IMPR = '@@N ' + '-'.repeat(IMPA);
const impMida = (o, s) => '@@N \x1b!' + String.fromCharCode(0x40 | o) + s + '\x1b!\x40';   // 8 = negreta · 0x10 = doble alt · 0x20 = doble ample
const impCen = (o, s) => { const a = o & 0x20 ? IMPA / 2 : IMPA; return impParteix(s, a).map(x => impMida(o, ' '.repeat((a - x.length) >> 1) + x)); };
const impLin = (can, des, dre) => {                                // quantitat · article (en més d'una línia si cal) · import
  const c = impNet(can).padEnd(6), r = dre ? impNet(dre).padStart(10) : '', a = IMPA - c.length - r.length, d = impParteix(des, a - 1);
  return (d.length ? d : ['']).map((x, i) => impMida(8, (i ? ' '.repeat(c.length) : c) + x.padEnd(a) + (i ? '' : r)));
};
function impBarres(cod) {                                          // Code 128 de la impressora, centrat, amb el número a sota
  const d = '{B' + cod; return '@@N \x1ba1\x1dhP\x1dw\x02\x1dH\x02\x1dkI' + String.fromCharCode(d.length) + d + '\n@@N \x1ba0';
}
/** El text d'un encàrrec per a la impressora de tiquets. */
function encText(e, l, tit) {
  const x = [...impCen(0x18, (tit ? tit + ' · ' : '') + impTr('ENCÀRREC Nº') + ' ' + e.doc)];
  const m = /^ENC(\d+)$/.exec(encBarres(e.doc)); if (m) x.push(impBarres('ENC' + m[1].padStart(6, '0')));
  x.push(...impCen(0x38, e.n || ''));
  x.push(...impCen(0x18, (e.f || encF).split('-').reverse().join('/') + (e.h ? ' · ' + e.h : '')));
  if (e.tel || +e.per) x.push(...impCen(0, [e.tel ? 'Tel. ' + e.tel : '', +e.per ? +e.per + ' pers.' : ''].filter(Boolean).join(' · ')));
  x.push(IMPR);
  l.forEach(r => { x.push(...impLin(nq(r.can), r.d, es(+r.imp))); if (r.nota) impParteix('** ' + r.nota, IMPA - 6).forEach(n => x.push(impMida(0, '      ' + n))); });
  x.push(IMPR, 'TOTAL\t' + es(+e.t) + ' €');
  if (+e.efe > 0) x.push('@@N ' + impTr('A compte') + '\t' + es(+e.efe));
  const {o, ret} = encObsTros(e);
  if (o) { x.push(IMPR, impMida(8, impTr('OBSERVACIONS:'))); impParteix(o, IMPA).forEach(s => x.push(impMida(0x10, s))); }
  if (ret.length) { x.push(IMPR); ret.forEach(s => impParteix(s, IMPA).forEach(y => x.push('@@N ' + y))); }
  x.push(IMPR, '@@N ' + impTr('Caixer/a:') + ' ' + impNet(e.caj)); return x.join('\n');
}
/** Obre el paper i l'imprimeix a la impressora de tiquets: h = com es veu (impressora normal o navegador), txt = per a la de tiquets. */
function encEnvia(w, titol, h, txt) {
  w.document.write(`<!doctype html><html><head><meta charset="utf-8"><meta name="f360nocal" content="1"><title>${titol}</title><style>body{font:14px/1.35 "Courier New",monospace;width:72mm;margin:6px auto;color:#000}.t{page-break-after:always}.t:last-of-type{page-break-after:auto}h3{margin:4px 0;font-size:17px;text-align:center}table{width:100%;border-collapse:collapse}td{vertical-align:top;padding:1px 0}td+td{padding-left:6px}</style></head><body>${h}<pre id="f360text" hidden></pre><script>onload=()=>{print();if(!frameElement)setTimeout(close,4000)}<\/script></body></html>`);
  w.document.getElementById('f360text').textContent = txt;         // després d'escriure: el traductor no hi ha de tocar els noms ni les columnes
  w.document.close();
}
async function encDades(d) {
  let e = encL.find(x => String(x.doc) === String(d)); if (!e) { const j = await api('enc_dia', '&doc=' + d); e = j && j.l ? j.l.find(x => String(x.doc) === String(j.doc || d)) : null; }
  const l = await api('enc_lin', '&doc=' + d); return e && Array.isArray(l) ? {e, l} : null;
}
async function encImprimir(docs, tit) {
  docs = docs.filter(Boolean); if (!docs.length) return;
  const w = window.open('', '_blank', 'width=420,height=640'); if (!w) { toast('Permet les finestres emergents per imprimir'); return; }
  const h = [], tx = [], mal = [];
  for (const d of docs) { const r = await encDades(d); if (!r) { mal.push(d); continue; } h.push(encPaperH(r.e, r.l, tit)); tx.push(encText(r.e, r.l, tit)); }
  if (mal.length) toast('No s\'ha pogut llegir l\'encàrrec nº ' + mal.join(', ') + ': torna-ho a provar', 6000);
  if (!h.length) { w.close(); return; }
  encEnvia(w, 'Encàrrecs', h.join(''), tx.join('\n\n\n\n\n\x1dVB\x01\n'));   // un paper tallat per a cada encàrrec
}
// 4.97 (l'usuari: «imprimir tots o selecció és lo mateix, només una icona, i demana que surti de client a client per pantalla o impressora»):
// un sol botó 🖨 IMPRIMIR → PER PANTALLA (un client rere l'altre, amb ◀ ▶, començant pel marcat) o PER IMPRESSORA (tots els de la llista)
async function encPantalla(docs, i) {
  const m = document.createElement('div'); m.className = 'modal on'; m.style.zIndex = '60';
  m.innerHTML = '<div class="box" style="max-width:520px"><h2 style="margin-top:0" id="epTit"></h2><div id="epPap" style="font:15px monospace;background:#fff;color:#000;border:1px solid #bbb;padding:8px;max-height:60vh;overflow:auto"></div>'
    + '<p style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" data-a="ant" style="font-size:20px;padding:10px 18px;color:#000">◀ ANTERIOR</button><button type="button" data-a="seg" style="font-size:20px;padding:10px 18px;color:#000">SEGÜENT ▶</button>'
    + '<button type="button" data-a="imp" style="font-size:18px;padding:10px 18px;color:#000">🖨 IMPRIMIR AQUEST</button><button type="button" class="sec" data-a="x" style="font-size:18px;padding:10px 18px;color:#000">🚪 TANCAR</button></p></div>';
  document.body.appendChild(m);
  const mostra = async () => {
    m.querySelector('#epTit').textContent = 'Encàrrec ' + (i + 1) + ' de ' + docs.length;
    m.querySelector('#epPap').innerHTML = (await encPaper(docs[i])) || 'No s\'ha pogut llegir aquest encàrrec.';
    m.querySelector('[data-a=ant]').disabled = i === 0; m.querySelector('[data-a=seg]').disabled = i >= docs.length - 1;
  };
  const tecla = ev => { if (ev.key === 'Escape') { ev.preventDefault(); ev.stopPropagation(); tanca(); } else if (ev.key === 'ArrowRight' && i < docs.length - 1) { i++; mostra(); } else if (ev.key === 'ArrowLeft' && i > 0) { i--; mostra(); } };
  const tanca = () => { document.removeEventListener('keydown', tecla, true); m.remove(); };
  document.addEventListener('keydown', tecla, true);
  m.onclick = e => { const b = e.target.closest('[data-a]'); if (!b) return; const a = b.dataset.a;
    if (a === 'x') tanca(); else if (a === 'imp') encImprimir([docs[i]]); else if (a === 'ant' && i > 0) { i--; mostra(); } else if (a === 'seg' && i < docs.length - 1) { i++; mostra(); } };
  await mostra();
}
// 5.79: TOTAL D'ARTICLES dels encàrrecs que hi ha a la llista (amb el filtre de VEURE i la cerca): quantitats sumades per article, amb les notes a sota
async function encTotArticles(l) {
  const dia = encF, m = new Map();
  for (const e of l) {
    const ls = await api('enc_lin', '&doc=' + e.doc);
    if (!Array.isArray(ls)) { toast('No s\'ha pogut llegir l\'encàrrec nº ' + e.doc + ': torna-ho a provar', 5000); return; }   // mai un total incomplet
    ls.forEach(x => { const d = String(x.d || '').trim(), k = x.art + '|' + d; if (!m.has(k)) m.set(k, {d, can: 0, notes: []});
      const r = m.get(k); r.can += +x.can || 0; if (x.nota) r.notes.push(nq(x.can) + ' × ' + x.nota + ' (' + (e.n || e.doc) + ')'); });
  }
  const files = [...m.values()].sort((a, b) => a.d.localeCompare(b.d, 'es', {sensitivity: 'base'}));
  if (!files.length) { toast('Aquests encàrrecs no tenen cap article'); return; }
  const filtre = encFil || $('encQ').value.trim() ? '<br>' + esc([encFil ? $('encFil').textContent : '', $('encQ').value.trim()].filter(Boolean).join(' · ')) : '';
  const paper = `<div class="t"><h3>TOTAL D'ARTICLES</h3><p><b>${esc(fDMY(dia))}</b> · ${l.length} encàrrecs pendents de servir${filtre}</p><table style="width:100%;border-collapse:collapse">`
    + files.map(x => `<tr style="border-bottom:1px dotted #999"><td style="text-align:right;padding:2px 8px 2px 0;vertical-align:top"><b>${nq(x.can)}</b></td><td style="width:100%">${esc(x.d)}${x.notes.map(n => '<br><b>** ' + esc(n) + '</b>').join('')}</td></tr>`).join('') + '</table></div>';
  const c = document.createElement('div'); c.className = 'modal on'; c.style.zIndex = '60';
  c.innerHTML = '<div class="box" style="max-width:520px"><h2 style="margin-top:0">TOTAL D\'ARTICLES</h2><div style="font:16px monospace;background:#fff;color:#000;border:1px solid #bbb;padding:8px;max-height:60vh;overflow:auto">' + paper + '</div>'
    + '<p style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" data-a="imp" style="font-size:20px;padding:10px 18px;color:#000">🖨 IMPRIMIR</button><button type="button" class="sec" data-a="x" style="font-size:18px;padding:10px 18px;color:#000">🚪 TANCAR</button></p></div>';
  const tecla = ev => { if (ev.key === 'Escape') { ev.preventDefault(); ev.stopPropagation(); tanca(); } };
  const tanca = () => { document.removeEventListener('keydown', tecla, true); c.remove(); };
  document.addEventListener('keydown', tecla, true); document.body.appendChild(c);
  c.onclick = ev => { const b = ev.target.closest('[data-a]'); if (!b) return; if (b.dataset.a === 'x') { tanca(); return; }
    const w = window.open('', '_blank', 'width=420,height=640'); if (!w) { toast('Permet les finestres emergents per imprimir'); return; }
    const x = [...impCen(0x18, impTr('TOTAL D\'ARTICLES')), ...impCen(0x18, fDMY(dia)), ...impCen(0, l.length + ' ' + impTr('encàrrecs pendents de servir')), ...impCen(0, impNet(filtre.replace(/<[^>]*>/g, ' '))), IMPR];
    files.forEach(f => { x.push(...impLin(nq(f.can), f.d, '')); f.notes.forEach(n => impParteix('** ' + n, IMPA - 6).forEach(s => x.push(impMida(0, '      ' + s)))); });
    x.push(IMPR); encEnvia(w, 'Total d\'articles', paper, x.join('\n')); };
}
$('encImp').onclick = async () => {
  // 5.80 (l'usuari: «tiene de salir lo que queda pendiente de servir»): els ja servits no s'imprimeixen (PREPARAT encara és pendent)
  const pend = encL.filter(e => !e.alb && String(e.tic || '').trim() === ''),   // 5.130: els albarans de l'Oficina no s'imprimeixen aquí
 docs = pend.map(e => String(e.doc)).filter(Boolean);
  if (!docs.length) { toast(encL.length ? 'No queda cap encàrrec pendent de servir' : 'No hi ha encàrrecs a la llista'); return; }
  // 5.79 (19/12/2026, l'usuari: «en encargos hay impresión, se ha de pedir de cliente o total de artículos»)
  const que = await triaOp('🖨 Encàrrecs pendents de servir (' + docs.length + ')', [{c: 1, d: '👤 PER CLIENT (cada encàrrec)'}, {c: 2, d: '🥖 TOTAL D\'ARTICLES (tots sumats)'}]);
  if (!que) return;
  if (que === 2) { encTotArticles(pend); return; }
  const op = await triaOp('👤 PER CLIENT', [{c: 1, d: '🖥 PER PANTALLA (de client a client)'}, {c: 2, d: '🖨 PER IMPRESSORA (tots)'}]);
  if (op === 1) encPantalla(docs, Math.max(0, docs.indexOf(encSel)));
  else if (op === 2) encImprimir(docs);
};

// ---------- PLANTILLA ENCARRECS (com TpvEncP / TpvEncM del tpvwin) ----------
// Cada client té, per a cada dia (Dilluns..Diumenge, Festiu 1 i 2), els articles que s'emporta. Un dia s'edita al tiquet
// (rètol ** PLANTILLA DILLUNS **) i el TOTAL obre la fitxa: hora, festiu, extres per línia i copiar a altres dies.
const PDIES = ['', 'DILLUNS', 'DIMARTS', 'DIMECRES', 'DIJOUS', 'DIVENDRES', 'DISSABTE', 'DIUMENGE', 'FESTIU 1', 'FESTIU 2'];
let plC = null, plD = {}, planRef = null;
// 5.86 (19/12/2026, l'usuari: «para hacer la ficha, cuando hacemos el + iremos a la pantalla general para rellenar lo que queremos y acabar con total
// como los tickets y los encargos»): FITXA de regularitzar stock. regul.php?fitxa=N (0 = nova) comprova el permís i obre caja.php?fitxa=1; es toquen els
// articles i el TOTAL demana el nom i la desa. Només compten els articles i el seu ordre: ni quantitats ni preus, i no es pot cobrar ni aparcar.
let fitRef = new URLSearchParams(location.search).has('fitxa') ? {id: 0, num: '', nom: '', llest: false} : null;
const fitAvisa = () => { if (fitRef) toast('Estàs fent una fitxa: prem el TOTAL per desar-la, o SORTIR'); return !!fitRef; };
function fitArt(art, d) {
  const j = lines.findIndex(l => +l.art === +art); buf = '';
  if (j >= 0) { sel = j; toast(lines[j].d + ': ja és a la fitxa'); } else { lines.push({art: +art, d, can: 1, pre: 0, tar: tarifa, man: 1}); sel = lines.length - 1; }
  pintaTicket();
}
async function fitInicia() {
  if (!D || !D.arts) { setTimeout(fitInicia, 200); return; }
  const j = await api('fitxa_get').catch(() => ({error: 'Sin conexión con el servidor.'})); if (!j) return;
  if (j.error) { await avis(j.error); fitTorna(); return; }
  fitRef = {id: j.id, num: j.num, nom: j.nom, llest: true}; lines = j.l.map(x => ({art: x.art, d: x.d, can: 1, pre: 0, tar: tarifa, man: 1})); sel = lines.length - 1;
  try { history.replaceState(null, '', 'caja.php'); } catch (e) {}
  pintaTicket(); pintaTarifa(); toast('FITXA ' + j.num + (j.nom ? ' · ' + j.nom : '') + ': toca els articles i prem el TOTAL per desar', 5000);
}
const fitTorna = () => { location.href = 'oficina.php?a=llis'; };
let fitOc = false;
async function fitDesa() {
  if (!fitRef.llest || fitOc) return;
  if (!lines.length) { toast('Toca algun article per posar-lo a la fitxa'); return; }
  fitOc = true;
  try {
    let nom = fitRef.nom;
    while (true) { nom = await demana('FITXA ' + fitRef.num + ' · ' + lines.length + ' articles\nNom de la fitxa (Begudes, Pastisseria...)', nom, 'text', 40); if (nom === null) return; nom = nom.trim(); if (nom) break; }
    fitRef.nom = nom;
    const j = await apiPost('fitxa_desa', {nom, arts: lines.map(l => +l.art)}); if (j.error) { await avis(j.error); return; }
    lines = []; fitTorna();
  } finally { fitOc = false; }
}
async function fitSurt() { if (!lines.length || await siNo('Sortir sense desar els canvis de la fitxa?')) { lines = []; fitTorna(); } }
if (fitRef) setTimeout(fitInicia, 100);
const fDM = d => d ? String(d).slice(8, 10) + '/' + String(d).slice(5, 7) : '';
const fDMY = d => d ? String(d).slice(0, 10).split('-').reverse().join('/') : '';
const nq = v => (+v).toLocaleString('es-ES', {maximumFractionDigits: 3});
async function abrePlan(c, tra) {
  encV(4);
  const l = await api('plan_clis'); if (!l) return;
  $('plClis').innerHTML = l.length ? l.map(x => `<tr data-pc="${x.c}" data-pt="${esc(x.tra)}"><td>${esc(x.n || ('#' + x.c))}<br><small>#${x.c}${x.tra ? ' · treballador' : ''}${x.va1 ? ' · vacances ' + fDM(x.va1) + '-' + fDM(x.va2) : ''}</small></td><td><small>${String(x.d || '').split(',').filter(Boolean).map(d => PDIES[+d].slice(0, 2)).join(' ')}</small></td></tr>`).join('') : '<tr><td colspan="2">Cap client té plantilla. Busca\'n un a dalt.</td></tr>';
  if (c) await plCarrega(c, tra || ''); else plPinta();
}
async function plCarrega(c, tra) {
  const j = await api('plan_cli', '&cli=' + c + '&tra=' + encodeURIComponent(tra)); if (!j) return;
  if (j.error) { $('encErr').textContent = j.error; return; }
  plC = j.cli; plD = j.dias || {}; plPinta();
}
function plPinta() {
  document.querySelectorAll('#plClis tr[data-pc]').forEach(t => t.classList.toggle('on', !!plC && +t.dataset.pc === +plC.c && t.dataset.pt === plC.tra));
  if (!plC) { $('plNom').innerHTML = ''; $('plVac').style.display = 'none'; $('plSem').innerHTML = '<p style="padding:20px;font-size:18px">Tria un client: 🔍 CANVIAR CLIENT, o un de la llista.</p>'; return; }
  $('plNom').innerHTML = esc(plC.n) + ` <small>#${plC.c}</small> <button type="button" class="sec" id="plHist">📜 HISTORIAL</button> <button type="button" class="sec" id="plTreu" style="color:#000;border-color:#e00000">🗑 TREURE PLANTILLA</button>`;
  let h = '';
  for (let d = 1; d <= 9; d++) {
    const x = plD[d], u = plC.ult ? plC.ult[d] : null;
    const tot = x ? x.lin.reduce((s, l) => s + r2((l.ex ? +l.can1 : +l.can) * l.pre), 0) : 0;
    h += `<div class="pldia"><button type="button" data-pd="${d}" class="${x && x.fes ? 'fes' : ''}" title="Tocar per canviar la plantilla d'aquest dia"><span>${PDIES[d]}${x && x.fes ? ' · FESTIU' : ''}</span><span>${x && x.hor ? '🕘 ' + esc(x.hor) + ' · ' : ''}${x ? es(tot) : '✎'}</span></button>`
      + (x ? '<table class="encl">' + x.lin.map(l => `<tr class="${l.ex ? 'ext' : ''}"><td>${esc(l.d)}</td><td class="n">${nq(l.ex ? l.can1 : l.can)}</td><td class="n">${es(+l.pre)}</td><td>${l.ex ? fDM(l.f1) + '-' + fDM(l.f2) : ''}</td></tr>`).join('') + '</table>' : '<small style="padding:6px;color:#888">Sense encàrrec</small>')
      + (u ? `<small style="margin-top:auto;padding:2px 6px;color:#555">Modificat per ${esc(u.caj || '?')} el ${fDMY(u.f)} ${String(u.f).slice(11, 16)}</small>` : '') + '</div>';
  }
  $('plSem').innerHTML = h;
  $('plVac').style.display = plC.tra ? 'none' : 'flex';
  $('plVacOn').checked = !!plC.va1; $('plVa1').value = plC.va1 || ''; $('plVa2').value = plC.va2 || ''; $('plVacF').style.visibility = plC.va1 ? '' : 'hidden';
}
// En entrar sempre es demana el client (quadre al mig): per nom, telèfon o codi; en triar-lo s'obre la pantalla dels dies
$('encPlan').onclick = async () => { plC = null; plD = {}; await abrePlan(); plDemana(); };
function plDemana() {
  $('plCq').value = ''; $('plCres').innerHTML = '<p class="mut">Carregant els clients…</p>'; plCl = [];
  $('plCli').style.display = 'flex'; setTimeout(() => $('plCq').focus(), 30);
  cliQObert = Date.now(); cliQCarrega().then(() => { if ($('plCli').style.display !== 'none') plCpinta(); });
}
let plCl = [], plCt = null;
function plCpinta() {
  clearTimeout(plCt); const q = $('plCq').value.trim(), l = cliQBusca(q); plCl = q ? l : [];   // sense res escrit, ENTER no n'ha de triar cap
  $('plCres').innerHTML = l.length ? cliQuadre(l) : '<p>Cap client amb aquest nom o telèfon.</p><p>Per donar-lo d\'alta, prem ➕ CLIENT NOU.</p>';
}
$('plCq').oninput = () => { clearTimeout(plCt); plCt = setTimeout(plCpinta, 150); };
const plTria = c => { $('plCli').style.display = 'none'; plCarrega(c, ''); };
$('plCres').onclick = e => { if (Date.now() - cliQObert < 600) return; const b = e.target.closest('[data-cq]'); if (b) plTria(+b.dataset.cq); };
$('plCq').onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); e.stopPropagation(); plCpinta(); if (plCl.length) plTria(plCl[0].c); } };   // ENTER = el primer de la llista
$('plCx').onclick = () => { $('plCli').style.display = 'none'; };
// 5.57.2 (l'usuari: «generar un cliente de la tienda para hacer sus plantillas»): client nou sense sortir d'aquí; el que s'ha escrit a la cerca ja hi surt posat
let plNouOc = false;
$('plCnou').onclick = async () => {
  if (!cajero) { abreCajeros(true); return; }
  if (plNouOc) return; plNouOc = true;
  try {
    const q = $('plCq').value.trim(), base = {cajero: cajero.c}; let j = await apiPost('plan_cli_nou', {...base, mira: 1});
    if (j.clau) {
      base.clave = ((await demana('Per crear un client cal el permís «Modificar clients».\nContrasenya de l\'encarregada:', '', 'password')) || '').trim(); if (!base.clave) return;
      j = await apiPost('plan_cli_nou', {...base, mira: 1});
    }
    if (j.error) { await avis(j.error); return; }
    let nom = /\D/.test(q.replace(/[ .\-]/g, '')) ? q : '', tel = /^[\d .\-]+$/.test(q) && q.replace(/\D/g, '').length === 9 ? q.replace(/\D/g, '') : '';
    while (true) { nom = await demana('CLIENT NOU · NOM', nom, 'text', 30); if (nom === null) return; nom = nom.trim(); if (nom.length >= 2) break; }
    while (true) { tel = await demana('CLIENT NOU · TELÈFON (9 xifres)', tel, 'num', 15); if (tel === null) return; tel = tel.replace(/\D/g, ''); if (tel.length === 9) break; await avis('El telèfon ha de tenir 9 xifres.'); }
    let tar = 1; if (D.tarifas.length > 1) { tar = await triaOp('CLIENT NOU · TARIFA de ' + nom, D.tarifas.map(t => ({c: t.c, d: t.d}))); if (!tar) return; }
    j = await apiPost('plan_cli_nou', {...base, nom, tel, tarifa: +tar}); if (j.error) { await avis(j.error); return; }
    if (j.existia) await avis('Ja hi ha un client amb aquest telèfon: ' + j.cli.n + '. S\'obre la seva plantilla.'); else toast('Client nou: ' + j.cli.n + ' (nº ' + j.cli.c + '). Toca un dia per fer-li la plantilla.', 5000);
    cliTots = null; $('plCli').style.display = 'none'; await plCarrega(j.cli.c, '');
  } finally { plNouOc = false; }
};
$('plTorna').onclick = () => { encV(1); pintaEncLista(); };
$('plClis').onclick = e => { const t = e.target.closest('[data-pc]'); if (t) plCarrega(+t.dataset.pc, t.dataset.pt); };
$('plBus').onclick = plDemana;
$('plRes').onclick = e => { const b = e.target.closest('[data-pk]'); if (b) $('plRes').style.display = 'none'; };   // tancar l'historial
// 5.152: TREURE PLANTILLA (client donat de baixa): la plantilla de tots els dies i els seus encàrrecs de plantilla pendents, d'avui en endavant
async function plTreu() {
  const p = plC; if (!cajero) { abreCajeros(true); return; }
  if (!await siNo('TREURE LA PLANTILLA de ' + p.n + ' (#' + p.c + ')?\n\nS\'esborra la plantilla de tots els dies i els seus encàrrecs de plantilla pendents d\'avui en endavant.')) return;
  const c = ((await demana('Contraseña de ' + cajero.n + ':', '', 'password')) || '').trim(); if (!c) return;
  const j = await apiPost('plan_treure', {cli: p.c, tra: p.tra, cajero: cajero.c, clave: c}); if (j.error) { await avis(j.error); return; }
  toast('Plantilla de ' + p.n + ' treta' + (j.encs ? ' · ' + j.encs + ' encàrrec' + (j.encs > 1 ? 's' : '') + ' esborrat' + (j.encs > 1 ? 's' : '') : '') + '.', 5000);
  plC = null; abrePlan();
}
// Historial: qui ha canviat la plantilla, quan, i com estava abans
$('plNom').onclick = async e => {
  if (e.target.id === 'plTreu' && plC) { plTreu(); return; }
  if (e.target.id !== 'plHist' || !plC) return;
  const l = await api('plan_hist', '&cli=' + plC.c + '&tra=' + encodeURIComponent(plC.tra)); if (!l) return;
  $('plRes').innerHTML = `<h3 style="margin:4px">HISTORIAL · ${esc(plC.n)}</h3>` + (l.length ? '<table class="encl"><tr><th>DATA</th><th>QUI</th><th>DIA</th><th>QUÈ</th><th>ABANS</th><th>ARA</th></tr>'
    + l.map(x => `<tr><td>${fDMY(x.f)} ${String(x.f).slice(11, 16)}</td><td>${esc(x.caj || '')}<br><small>${esc(x.ter || '')}</small></td><td>${x.dia ? PDIES[+x.dia] : ''}</td><td>${esc(x.a)}</td><td style="white-space:normal">${esc(x.ab || '—')}</td><td style="white-space:normal">${esc(x.de || '—')}</td></tr>`).join('') + '</table>'
    : '<p>Encara no hi ha cap canvi apuntat (s\'apunten des d\'aquesta versió).</p>') + '<button type="button" data-pk="">✖ Tancar</button>';
  $('plRes').style.display = '';
};
// Tocar un dia: es posa al tiquet per canviar-lo amb les tecles d'articles
$('plSem').onclick = async e => {
  const b = e.target.closest('[data-pd]'); if (!b || !plC) return; const d = +b.dataset.pd;
  if (lines.length && !await siNo('Se sustituirá el ticket actual por la plantilla. ¿Seguir?')) return;
  const x = plD[d] || {hor: '', fes: 0, lin: []};
  parkRef = null; encRef = null; encNou = null;
  setCli(plC.tra ? null : {c: plC.c, n: plC.n, t: plC.t, tel: plC.tel});
  lines = x.lin.map(l => { const man = l.tar === ''; const tar = man ? tarifa : +l.tar; const p = man ? +l.pre : (precioArt(l.art, tar) ?? +l.pre);
    return {art: +l.art, d: l.d, can: +l.can, pre: p, tar, man: man ? 1 : 0, x: l.ex ? {c: l.can1, f1: l.f1, f2: l.f2} : null}; });
  sel = lines.length - 1; buf = '';
  planRef = {c: plC.c, tra: plC.tra, n: plC.n, dia: d, hor: x.hor, fes: !!x.fes, txt: x.txt || []};
  shut('mEnc'); pintaTicket(); pintaTarifa();
  toast('PLANTILLA ' + plC.n + ' · ' + PDIES[d] + ': posa o treu articles i prem el TOTAL per desar');
};
$('plVacOn').onchange = () => { $('plVacF').style.visibility = $('plVacOn').checked ? '' : 'hidden'; };
$('plVacOk').onclick = async () => {
  if (!plC) return; const on = $('plVacOn').checked;
  if (on && !$('plVa1').value) { $('encErr').textContent = 'Posa la data d\'inici de les vacances.'; return; }
  const j = await apiPost('plan_vac', {cli: plC.c, tra: plC.tra, va1: on ? $('plVa1').value : null, va2: on ? ($('plVa2').value || $('plVa1').value) : null, cajero: cajero.c});
  if (j.error) { $('encErr').textContent = j.error; return; }
  toast(on ? 'Vacances desades' : 'Vacances tretes'); abrePlan(plC.c, plC.tra);
};
// Fitxa del dia (el TOTAL en mode plantilla)
function pfLlegeix() {                         // guarda als articles del tiquet els extres escrits a la fitxa
  document.querySelectorAll('#pfLin tr[data-i]').forEach(tr => {
    const l = lines[+tr.dataset.i]; if (!l) return; const g = k => tr.querySelector(`[data-x="${k}"]`).value.trim();
    const c = g('c').replace(',', '.'), f1 = g('f1'), f2 = g('f2');
    l.x = c !== '' || f1 || f2 ? {c: c === '' ? null : +c, f1: f1 || null, f2: f2 || f1 || null} : null;
  });
}
function abrePlanForm() {
  if (!cajero) { abreCajeros(true); return; }
  const r = planRef;
  $('pfTit').textContent = r.n + ' · ' + PDIES[r.dia]; $('pfTot').textContent = es(total()) + ' €';
  $('pfHor').value = /^\d{1,2}:\d\d$/.test(r.hor || '') ? r.hor.padStart(5, '0') : ''; $('pfFes').checked = r.fes;
  $('pfCop').innerHTML = PDIES.map((n, i) => i && i !== r.dia ? `<button type="button" data-cp="${i}">${n}</button>` : '').join('');
  $('pfLin').innerHTML = lines.map((l, i) => `<tr data-i="${i}"><td>${esc(l.d)}</td><td class="n">${nq(l.can)}</td>`
      + `<td><input data-x="c" inputmode="decimal" style="width:80px" value="${l.x && l.x.c != null ? l.x.c : ''}"></td><td><input type="date" data-x="f1" value="${l.x && l.x.f1 ? l.x.f1 : ''}"></td><td><input type="date" data-x="f2" value="${l.x && l.x.f2 ? l.x.f2 : ''}"></td></tr>`).join('');
  const nx = lines.filter(l => l.x).length;
  $('pfExt').style.display = 'none'; $('pfExtB').textContent = 'EXTRES ▸'; $('pfExtB').style.display = lines.length ? '' : 'none';
  $('pfExtN').innerHTML = !lines.length ? '<b style="color:#d00">El tiquet és buit: en desar s\'esborrarà la plantilla d\'aquest dia.</b>' : nx ? nx + ' línia' + (nx === 1 ? '' : 'es') + ' amb extra' : '';
  pfTxPinta(r.txt || []); $('pfTxL').style.display = 'none';
  encV(5); open('mEnc');
}
// 5.09: textos de la plantilla (12 línies de 36, com l'encàrrec)
function pfTxPinta(lin) { $('pfTx').innerHTML = Array.from({length: 12}, (_, i) => `<div><b>${i + 1}</b><input maxlength="36" data-l="${i}" value="${esc(lin[i] || '')}" readonly inputmode="none" style="cursor:pointer;background:#fff"><button type="button" class="sec" data-tx="${i}" title="Textos">📝</button></div>`).join(''); }
let pfTxDe = 0;
$('pfTx').onclick = async e => {
  const inp = e.target.closest('input[data-l]'); if (inp) { encKbAbre('tx', inp); return; }
  const b = e.target.closest('[data-tx]'); if (!b) return; pfTxDe = +b.dataset.tx;
  const l = await api('enc_textos'); if (!l) return;
  $('pfTxL').innerHTML = '<button type="button" data-lliure="1" style="font-weight:800">✏️ TEXT LLIURE (escriure-lo)</button>' + l.map(t => `<button type="button" class="sec" data-t="${esc(t.d)}">${esc(t.d)}</button>`).join('') + '<button type="button" data-t="">✖ Tancar</button>';
  $('pfTxL').style.display = '';
};
$('pfTxL').onclick = e => {
  const inp = document.querySelector(`#pfTx [data-l="${pfTxDe}"]`);
  if (e.target.closest('[data-lliure]')) { $('pfTxL').style.display = 'none'; encKbAbre('tx', inp); return; }
  const b = e.target.closest('[data-t]'); if (!b) return; if (b.dataset.t) inp.value = b.dataset.t; $('pfTxL').style.display = 'none';
};
// Repetir als altres dies: cada dia s'encén o s'apaga en tocar-lo; TOTS (dilluns a diumenge), DILLUNS A DIVENDRES, CAP
$('pfCop').onclick = e => { const b = e.target.closest('[data-cp]'); if (b) b.classList.toggle('on'); };
document.querySelector('#mEnc .pfrap').onclick = e => {
  const b = e.target.closest('[data-cr]'); if (!b) return; const m = b.dataset.cr;
  document.querySelectorAll('#pfCop [data-cp]').forEach(x => { const d = +x.dataset.cp; x.classList.toggle('on', m === 'tots' ? d <= 7 : m === 'lab' ? d <= 5 : false); });
};
function planSurt(r) { planRef = null; lines = []; sel = -1; buf = ''; setCli(null); pintaTicket(); pintaTarifa(); abrePlan(r.c, r.tra); }
$('pfExtB').onclick = () => { const v = $('pfExt').style.display === 'none'; $('pfExt').style.display = v ? '' : 'none'; $('pfExtB').textContent = v ? 'EXTRES ▾' : 'EXTRES ▸'; };
$('pfNo').onclick = async () => { if (await siNo('Sortir sense desar els canvis de la plantilla?')) planSurt(planRef); };
$('pfOk').onclick = async () => {
  const r = planRef; if (!r) return; pfLlegeix();
  for (const [i, l] of lines.entries()) if (l.x && (l.x.c === null || isNaN(l.x.c) || !l.x.f1)) { $('encErr').textContent = 'Línia ' + (i + 1) + ' (' + l.d + '): per a l\'extra cal la quantitat i la data des del.'; return; }
  const cop = [...document.querySelectorAll('#pfCop [data-cp].on')].map(c => +c.dataset.cp);
  if (!lines.length && !await siNo('Esborrar la plantilla del ' + PDIES[r.dia] + (cop.length ? ' i dels dies marcats' : '') + '?')) return;
  if (cop.length && !await siNo('Es substituirà la plantilla de: ' + cop.map(d => PDIES[d]).join(', ') + '. És correcte?')) return;
  // 5.153 (l'usuari: «al quitar la plantilla de un día se borran sus encargos pendientes; pedir contraseña de la dependienta»)
  let clave = ''; if (!lines.length) { clave = ((await demana('Contraseña de ' + cajero.n + ':', '', 'password')) || '').trim(); if (!clave) return; }
  const j = await apiPost('plan_guardar', {clave, cli: r.c, tra: r.tra, dia: r.dia, copiar: cop, hor: $('pfHor').value, fes: $('pfFes').checked, cajero: cajero.c, txt: [...document.querySelectorAll('#pfTx input[data-l]')].map(i => i.value.trim()),
    lineas: lines.map(l => ({art: l.art, can: l.can, pre: l.pre, tar: l.tar, man: l.man, can1: l.x ? l.x.c : null, f1: l.x ? l.x.f1 : null, f2: l.x ? l.x.f2 : null}))});
  if (j.error) { $('encErr').textContent = j.error; return; }
  toast('Plantilla desada: ' + j.dias.map(d => PDIES[d]).join(', ') + (j.encs ? ' · ' + j.encs + ' encàrrec' + (j.encs > 1 ? 's' : '') + ' pendent' + (j.encs > 1 ? 's' : '') + ' esborrat' + (j.encs > 1 ? 's' : '') : ''), 5000);
  planSurt(r);
};

// ---------- GENERAR ENCARRECS (com TpvEnc.GeneraEnc): de la plantilla als encàrrecs del dia ----------
// 5.52 (15/12/2026, l'usuari: «si estamos a martes, quiere generar miércoles, jueves y viernes… un calendario y marcar los días»): es toquen els dies
// al calendari i cadascun va amb la plantilla del seu dia de la setmana, o FESTIU 1 / 2 si és festa. A cada dia, a la dreta una P si la plantilla ja
// s'ha generat, a l'esquerra una M si ja hi ha encàrrecs fets a mà i al mig una W si n'hi ha de la web (5.57.4). 5.74: M, W, P i A (obsequis dels Amics).
let gnD = {}, gnT = new Map(), gnSem = 4, gnAvui = '', gnN = 0;   // gnD: encàrrecs de cada dia {data: [plantilla, a mà, web, amics]} · gnT: dies marcats (data → 0 la del dia, 8, 9)
const gnDt = f => new Date(f + 'T12:00'), gnDia = f => gnDt(f).getDay() || 7;   // 1 = dilluns ... 7 = diumenge
const gnMes = (f, n) => { const d = gnDt(f); d.setDate(d.getDate() + n); return isoD(d); };
const gnNom = f => DIES[gnDt(f).getDay()] + ' ' + fDM(f);
async function gnCarrega() {
  const n = ++gnN, f = gnMes(isoD(new Date()), 1 - gnDia(isoD(new Date())));   // des del dilluns d'aquesta setmana
  const j = await api('plan_cal', '&f=' + f + '&n=' + gnSem * 7); if (!j || n !== gnN) return;
  if (j.error) { $('encErr').textContent = j.error; return; }
  gnD = j.d || {}; gnAvui = j.avui; gnPinta();
}
function gnPinta() {
  const f0 = gnMes(gnAvui, 1 - gnDia(gnAvui));
  let h = [1, 2, 3, 4, 5, 6, 0].map(i => `<span>${DIES[i]}</span>`).join('');
  for (let i = 0; i < gnSem * 7; i++) { const f = gnMes(f0, i), [p, m, w, o] = gnD[f] || [0, 0, 0, 0];
    h += `<button type="button" data-f="${f}" class="${gnT.has(f) ? 'on' : ''}" aria-pressed="${gnT.has(f)}"${f < gnAvui ? ' disabled' : ''}>${m ? '<i class="gnM">M</i>' : ''}${w ? '<i class="gnW">W</i>' : ''}${p ? '<i class="gnP">P</i>' : ''}${o ? '<i class="gnA">A</i>' : ''}${+f.slice(8)}<small>${f === gnAvui ? 'AVUI' : fDM(f)}</small></button>`; }
  $('gnCal').innerHTML = h; $('gnMes').style.display = gnSem >= 16 ? 'none' : '';
  const fs = [...gnT.keys()].sort();
  $('gnSel').innerHTML = fs.map(f => { const [p, m, w, o] = gnD[f] || [0, 0, 0, 0], v = gnT.get(f);
    return `<div class="gnfila" data-f="${f}"><b>${gnNom(f)}</b><div class="pfcop">${[[0, 'DEL ' + PDIES[gnDia(f)]], [8, 'FESTIU 1'], [9, 'FESTIU 2']].map(([k, t]) => `<button type="button" data-pl="${k}" class="${v === k ? 'on' : ''}">${t}</button>`).join('')}</div>`
      + `<small>${[m ? '<b class="gnM">&nbsp;M&nbsp;</b> ' + m + ' ' + 'fets a mà' : '', w ? '<b class="gnW">&nbsp;W&nbsp;</b> ' + w + ' ' + 'de la web' : '', p ? '<b class="gnP">&nbsp;P&nbsp;</b> ' + p + ' ' + 'de plantilla' : '', o ? '<b class="gnA">&nbsp;A&nbsp;</b> ' + o + ' ' + 'dels Amics' : ''].filter(Boolean).join(' · ')}</small></div>`; }).join('');
  $('gnOk').textContent = '⚙ GENERAR' + (fs.length ? ' (' + fs.length + ')' : '');
}
$('encGen').onclick = () => { gnT = new Map(); gnSem = 4; gnD = {}; gnAvui = isoD(new Date()); $('gnRep').checked = false; $('gnRes').innerHTML = ''; encV(6); gnPinta(); gnCarrega(); };
$('gnMes').onclick = () => { gnSem += 4; gnPinta(); gnCarrega(); };
$('gnCal').onclick = e => { const b = e.target.closest('[data-f]'); if (!b || b.disabled) return; const f = b.dataset.f; if (gnT.has(f)) gnT.delete(f); else gnT.set(f, 0); $('encErr').textContent = ''; $('gnRes').innerHTML = ''; gnPinta(); };
$('gnSel').onclick = e => { const b = e.target.closest('[data-pl]'); if (b) { gnT.set(b.closest('[data-f]').dataset.f, +b.dataset.pl); gnPinta(); } };
document.querySelectorAll('#encV6 [data-gp]').forEach(b => b.onclick = () => { gnT = new Map(); for (let i = 1; i <= +b.dataset.gp; i++) gnT.set(gnMes(gnAvui, i), 0); $('encErr').textContent = ''; $('gnRes').innerHTML = ''; gnPinta(); });
$('gnNo').onclick = () => { encV(1); pintaEncLista(); };
$('gnOk').onclick = async () => {
  const fs = [...gnT.keys()].sort(), rep = $('gnRep').checked; if (!fs.length) { $('encErr').textContent = 'Toca almenys un dia al calendari.'; return; }
  const jaP = fs.filter(f => (gnD[f] || [0])[0]);                             // dies amb la P
  if (!await siNo('Generar els encàrrecs de plantilla?\n\n' + fs.map(f => gnNom(f) + ': ' + PDIES[gnT.get(f) || gnDia(f)]).join('\n')
    + (jaP.length ? '\n\n⚠ Ja generats: ' + jaP.map(gnNom).join(', ') + '.\n' + (rep ? 'ATENCIÓ: els encàrrecs es faran DUES VEGADES.' : 'Només es faran els que falten.') : ''))) return;
  $('gnOk').disabled = true; let j;
  try { j = await apiPost('plan_generar', {llista: fs.map(f => ({f, pla: gnT.get(f)})), repetir: rep, cajero: cajero.c}); } finally { $('gnOk').disabled = false; }
  if (!j || j.error) { $('encErr').textContent = j ? j.error : ''; return; }
  const ll = (t, l) => l.length ? ' · ' + t + ': ' + l.join(', ') : '';
  const res = r => r.fets + ' encàrrec' + (r.fets === 1 ? '' : 's') + ' de plantilla fet' + (r.fets === 1 ? '' : 's') + ' per al ' + fDMY(r.f) + ll('ja en tenien', r.ja) + ll('de vacances', r.vacances) + ll('de baixa', r.baixa);
  if (j.r.length === 1) {   // un sol dia: torna a la pantalla d'ENCARRECS, al dia generat, amb el resum en un avís
    encF = j.r[0].f; encSel = null; encTots = true; encFil = 1; $('encQ').value = ''; encV(1); await pintaEncLista();
    toast(res(j.r[0]), 7000); return;
  }
  // uns quants dies: es queda aquí, amb el resum de cada dia i les P al calendari. Tocant un dia es veuen els seus encàrrecs
  gnT = new Map(); $('gnRep').checked = false; await gnCarrega();
  $('gnRes').innerHTML = j.r.map(r => `<div class="gnfila"><button type="button" data-gf="${r.f}" class="gnveu">📋 ${gnNom(r.f)}</button><span style="flex:1">✔ ${esc(res(r))}</span></div>`).join('');
  $('gnRes').scrollIntoView({block: 'nearest'});
};
$('gnRes').onclick = e => { const b = e.target.closest('[data-gf]'); if (!b) return; encF = b.dataset.gf; encSel = null; encTots = true; encFil = 1; $('encQ').value = ''; encV(1); pintaEncLista(); };
setTimeout(async () => { try { const l = await (await fetch('api.php?a=enc_lista')).json(); const hoy = new Date().toISOString().slice(0, 10); const n = l.filter(e => e.f <= hoy).length; $('encN').textContent = n ? ' ' + n : ''; } catch (e) {} }, 1200);

// ---------- Sortir: pregunta si las dependientas en activo siguen; a las que ya no están se les cierra la ficha ----------
// 5.83 (19/12/2026, l'usuari: «quiero salir y solo me sale una dependienta cuando yo soy el activo»): plega qui està ACTIU a dalt de la Caixa;
// si no n'hi ha cap, qui va obrir la sessió (D.jo). Abans manava sempre qui havia obert la sessió i es demanava la seva contrasenya
const quiPlega = () => cajero ? cajero.c : (D.jo || 0);
const quiPlegaNom = () => esc((D.cajeros.find(c => c.c === quiPlega()) || {}).n || '');
async function abreSortir() { if (fitRef) { fitSurt(); return; }
  if (planRef) { toast('Estàs fent una plantilla: prem el TOTAL per desar-la o sortir sense desar'); return; }
  if (lines.length) { toast(encRef ? 'Hi ha un encàrrec a mig fer: cobra\'l, desa\'l o buida el tiquet abans de sortir' : 'Hi ha un tiquet a mig fer: cobra\'l, aparca\'l o buida\'l abans de sortir'); return; }
  // Tiquets fets sense connexió encara per enviar (2.45): si hi ha connexió s'envien ara; si no, es pot sortir però s'avisa
  if (senseXarxa) { toast('Sin conexión no se puede cerrar la sesión: vuelve a probar cuando haya conexión', 5000); return; }
  if (cuaLlegeix().some(x => x.botiga === (D.botiga || ''))) {
    await enviaCua();
    const n = cuaLlegeix().filter(x => x.botiga === (D.botiga || '')).length;   // els que no s'han pogut enviar (amb error)
    if (n && !await f360Pregunta('Hay ' + n + (n === 1 ? ' ticket hecho' : ' tickets hechos') + ' SIN CONEXIÓN que no se ' + (n === 1 ? 'ha' : 'han') + ' podido enviar (toca el aviso naranja para ver el motivo).\n\nSe quedan guardados en ESTE aparato y se volverán a enviar cuando se entre en él. La caja no se puede cerrar hasta entonces.\n\n¿Salir igualmente?')) return;
  }
  // 3.80 (01/12/2026, l'usuari: «he salido de un terminal y había trabajadores activos; falta poner cerrar terminal, siempre que no sea terminal madre»)
  if (!sorTermVist) {
    let ta = null; try { ta = await (await fetch('api.php?a=term_actius')).json(); } catch (e) {}
    // (l'usuari: «preguntar salir trabajador o cerrar terminal»): sempre que no sigui el terminal mare
    sorAltres = !!(ta && ta.l && ta.l.length);
    // 5.79 (19/12/2026, l'usuari: «cuando se cierra el terminal tendría de cerrar todos los usuarios»): al terminal mare també, si hi queda algú
    if (ta && (!ta.mare || sorAltres || sorObl)) {
      sorTermVist = true;
      $('sorBody').innerHTML = '<p style="font-size:20px;margin:0 0 8px"><b>¿Qué quieres hacer?</b></p>'
        + (ta.l && ta.l.length ? '<p style="margin:0 0 4px">En este terminal' + (ta.ter ? ' (' + ta.ter + ')' : '') + ' también hay:</p>'
            + ta.l.map(c => `<div class="mrow" style="display:flex;gap:8px"><b style="flex:1">👤 ${esc(c.n)}</b><small>desde las ${esc(c.h)}</small></div>`).join('') : '')
        + '<p style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px">'
        + '<button type="button" id="sorNoT" style="font-size:19px;padding:14px 20px;background:#c8efc9;color:#000;border:2px solid #2e9d3a;border-radius:8px">🚪 Salir solo' + (!sorObl && quiPlegaNom() ? ' ' + quiPlegaNom() : '') + '</button>'
        + '<button type="button" id="sorTanT" style="font-size:19px;padding:14px 20px;background:#fde7e5;color:#000;border:2px solid #b3261e;border-radius:8px">🔒 Cerrar el terminal' + (ta.l && ta.l.length ? ' (sacar a todos)' : '') + '</button></p>'
        + '<p class="mut" style="font-size:13px">Salir solo: sales tú y el terminal sigue abierto para los demás. Cerrar terminal: salen todas las dependientas de este terminal y se les ficha la salida ahora.</p>';
      open('mSor'); return;
    }
  }
  if (sorObl) { finSortir(); return; }   // des de «¿Quién atiende?» sempre es pot sortir, sense contrasenya
  // Qui plega (qui està actiu, quiPlega) surt sense passar per la presència: se li tanca la fitxa sola; només es pregunta per les altres
  const jo = quiPlega();
  const l = await (await fetch('api.php?a=presencia')).json(); D.cajeros = l;
  const act = l.filter(c => c.a && c.c !== jo);
  if (!act.length) { await tancaJo(); finSortir(); return; }
  // Qui plega: si encara hi ha gent fitxada, «¿Han salido todas?» → Sí: les tanca totes (les que no s'han acomiadat queden al registre per control)
  $('sorBody').innerHTML = (quiPlegaNom() ? '<p style="font-size:20px;margin:0 0 8px">Sales tú: <b>👤 ' + quiPlegaNom() + '</b></p>' : '') + '<p style="font-size:19px"><b>¿Han salido todas?</b> Aún hay dependientas con la entrada fichada:</p>'
    + act.map(c => `<div class="mrow" style="display:flex;gap:8px;align-items:center"><b style="flex:1">🟢 ${esc(c.n)}</b><small>desde las ${esc(c.h)}</small><button type="button" class="bad" data-v="${c.c}">Ya no está · cerrar ficha</button></div>`).join('')
    + '<p style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px"><button type="button" id="sorTotes" class="bad" style="font-size:18px;padding:12px 18px">Sí, han salido todas: cerrarlas</button>'
    + '<button type="button" id="sorSigue" class="sec" style="font-size:18px;padding:12px 18px">No, sigue alguien: solo salir</button></p>'
    + '<p class="mut" style="font-size:13px">Las que se cierran así quedan anotadas en el registro de la Oficina como «no se ha despedido».</p>';
  open('mSor');
}
let sorTermVist = false, sorAltres = false, sorQueden = false, sorObl = false;   // 3.80: la pregunta de les sessions del terminal, un cop per sortida · 5.79 sorObl: es ve de «¿Quién atiende?»
$('btnSor').onclick = () => { sorTermVist = false; sorQueden = false; sorObl = false; abreSortir(); };
// Qui plega fitxa la sortida amb la seva contrasenya i després surt (si tanca el quadre sense posar-la, no surt)
let fichaDesp = null;
function tancaJo() {
  const jo = quiPlega(), c = D.cajeros.find(x => x.c === jo && x.a);
  if (!c) return Promise.resolve();
  return new Promise(res => {
    shut('mSor'); ficha = c; fichaDesp = res;
    $('funTit').textContent = 'SALIDA · ' + new Date().toLocaleTimeString('es-ES', {hour: '2-digit', minute: '2-digit'}); $('funQui').textContent = c.n;
    $('funIn').value = ''; $('funErr').textContent = ''; open('mFun'); setTimeout(() => $('funIn').focus(), 50);
  });
}
$('sorBody').onclick = async e => {
  if (e.target.id === 'sorNoT') { sorQueden = sorAltres; shut('mSor'); abreSortir(); return; }   // 3.80 · 3.81: si queden sessions al terminal, el terminal segueix
  if (e.target.id === 'sorTanT') {
    const j = await apiPost('tancar_terminal', {jo: sorObl ? 0 : (quiPlega())});
    if (j.error) { toast(j.error, 5000); return; }
    if (j.tancats && j.tancats.length) toast('🔒 Terminal cerrado: ' + j.tancats.join(', '), 4000);
    shut('mSor'); abreSortir(); return;
  }
  if (e.target.id === 'sorSigue') { await tancaJo(); finSortir(); return; }
  if (e.target.id === 'sorTotes') {
    const jo = quiPlega();
    const j = await apiPost('tancar_totes', {cajero: jo, excepte: jo});   // les altres; qui plega fitxa amb la seva contrasenya
    if (j.error) { toast(j.error); return; }
    if (j.tancades && j.tancades.length) toast('⚠️ No se han despedido: ' + j.tancades.join(', ') + ' (anotado para control)', 5000);
    shut('mSor'); await tancaJo(); finSortir(); return;
  }
  const b = e.target.closest('[data-v]'); if (!b) return;
  const j = await apiPost('ficha_cerrar', {cajero: +b.dataset.v});
  if (j.error) { toast(j.error); return; }
  abreSortir();
};
function finSortir() {            // se cierra la sesión, se quita la pantalla completa y se intenta cerrar la ventana
  const cerrar = () => { try { window.top.close(); } catch (e) {} try { window.close(); } catch (e) {} };
  // 3.69 (l'usuari): terminal Administrador → torna al menú general (portada); botiga → la pantalla gran de sortida
  let desti = '../adeu.php?l=es';
  // 3.81 (01/12/2026, l'usuari: «si salimos del terminal y hay sesiones en ese terminal, sigue la sesión al terminal activo»): «Salir solo» amb altres
  // sessions obertes en aquest terminal → no se surt del programa: torna a l'entrada de la caixa (les dependentes, la que és dins en vermell) i el terminal segueix
  if (sorQueden) desti = new URL('entrar.php', location.href).href;
  visorTanca().then(() => fetch('api.php?a=sortida_desti').then(r => r.json()).then(j => { if (j && j.adm) desti = '../index.php?menu=1'; }).catch(() => {}))
   .then(() => fetch('login.php?salir=1')).finally(async () => {
    if (desti === '../adeu.php?l=es' && !sorQueden) {
      try { const d = window.top.document; if (d.fullscreenElement) await d.exitFullscreen(); } catch (e) {}
      cerrar();
    }
    // 3.67 (30/11/2026, l'usuari: «si sales de la tienda siendo el último, un buen cuadro»): la pantalla gran de sortida (tanca amb la ✖)
    try { window.top.__deixaSortir(); } catch (e) {}
    try { window.top.location.replace(desti); } catch (e) { location.replace(desti); }
  });
}

// ---------- 3.51 LECTOR DE CODIS DE BARRES (l'usuari: «cuando leemos un código de barras en el TPV es como clicar el artículo») ----------
// El lector escriu el codi i ENTER com un teclat. A la pantalla de venda (sense cap finestra oberta ni camp de text actiu) es recull
// i, amb l'ENTER, l'article d'aquest codi de barres (Oficina › Articles, «Codi de barres») entra com si s'hagués tocat el seu botó.
let lecBuf = '', lecT = 0;
// 3.52 (l'usuari: «si apuntamos un código manualmente con menos dígitos que un código de barras, buscaremos en el código de artículo»):
// primer el codi de barres; si no, amb menys de 8 xifres, el CODI de l'article. Torna el codi de l'article o 0.
// 5.117 (21/12/2026, l'usuari: «los códigos 2120 i 2123 enseñan lo mismo»): es mirava primer el codi de barres, i un article amb el codi
// de barres «2120» passava davant de l'article 2120. Ara un codi curt (fins a 7 xifres) és primer el CODI de l'article, com deia la 3.52.
function artDeCodi(c) {
  c = String(c).trim(); const B = D.bars || {};
  if (/^\d{1,7}$/.test(c) && D.arts[+c]) return +c;
  const b = B[c] ?? B[c.replace(/^0+/, '')]; if (b && D.arts[b]) return +b;
  return 0;
}
document.addEventListener('keydown', e => {
  // 4.13: amb la pantalla d'encàrrecs oberta també es llegeix el codi de barres d'un encàrrec (ENC + número); amb altres finestres, no
  const encOb = $('mEnc').classList.contains('on');
  if (e.ctrlKey || e.altKey || e.metaKey || [...document.querySelectorAll('.modal.on')].some(m => m.id !== 'mEnc')) return;
  const t = e.target; if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName)) && !(encOb && t.id === 'encQ')) return;
  const ara = Date.now(); if (ara - lecT > 1500) lecBuf = ''; lecT = ara;
  if (e.key === 'Enter') {
    const c = lecBuf.trim(); lecBuf = ''; if (c.length < 3) return;
    const me = /^ENC(\d+)$/i.exec(c);
    if (me) { e.preventDefault(); encObreDoc(encDeBarres(me[1])); return; }
    if (encOb) return;                                            // a la pantalla d'encàrrecs, la resta de codis no fan res (com abans)
    e.preventDefault();
    const art = artDeCodi(c);
    if (art) { if (!cajero) { abreCajeros(true); return; } tocaArt(art, 0); }
    else toast('Codi ' + c + ': cap article el té (Oficina › Articles)', 4000);
    return;
  }
  if (e.key.length === 1 && /[0-9A-Za-z\-.]/.test(e.key)) lecBuf += e.key;
});
// 4.13: codi de barres de l'encàrrec (ENC + número, el mateix al paper de la Caixa i al correu dels encàrrecs web) → 5.57: directament l'encàrrec sencer
let encPend = 0, encPendT = 0;
async function encObreDoc(n) { if (fitAvisa()) return;
  const f = $('encFit'); if (f) f.tanca();                         // ja n'hi havia un d'obert: es canvia pel nou
  const m = [...document.querySelectorAll('.modal.on')].filter(x => x.id !== 'mEnc');
  if (!cajero) { encPend = n; encPendT = Date.now(); if (!m.length) abreCajeros(true); return; }   // en triar qui atén, s'obre sol
  if (m.length || cobrant || ($('mEnc').classList.contains('on') && $('encV1').style.display === 'none')) { toast('Encàrrec nº ' + n + ': tanca primer el que tens obert i torna a passar el codi', 5000); return; }
  encPend = 0;
  const j = await api('enc_dia', '&doc=' + n); if (!j) return;
  if (j.error) { toast('⚠ ' + j.error, 5000); return; }
  encFil = 0; encV(1); $('encQ').value = ''; await pintaEncLista(n); open('mEnc');
  const tr = document.querySelector('#encLista tr.on'); if (tr) tr.scrollIntoView({block: 'center'});
  const e = encE(), l = e ? await api('enc_lin', '&doc=' + n) : null; if (e && l && !$('encFit') && $('mEnc').classList.contains('on')) encMenu(e, l);
}
setInterval(() => { if (!encPend) return; if (Date.now() - encPendT > 60000) { encPend = 0; return; } if (cajero && !document.querySelector('.modal.on')) encObreDoc(encPend); }, 400);
// El lector escriu molt de pressa (menys de 120 ms entre tecles): es reconeix a qualsevol lloc, també amb una casella activa (el que hi ha escrit es treu)
let encLB = '', encLT = 0, encLto = null;
function encLlegit(t) {
  clearTimeout(encLto); const b = encLB, m = /ENC(\d{1,9})$/i.exec(b); encLB = ''; if (!m || !D) return false; lecBuf = '';
  if (t && /^(INPUT|TEXTAREA)$/.test(t.tagName) && t.value.toUpperCase().endsWith(m[0].toUpperCase())) { t.value = t.value.slice(0, -m[0].length); t.dispatchEvent(new Event('input', {bubbles: true})); }
  encObreDoc(encDeBarres(m[1])); return true;
}
// 5.57.4 (16/12/2026, l'usuari: «el código de barras de los encargos no lo coge»): també els lectors lents (sense fil: fins a 400 ms entre tecles), amb el
// cursor a qualsevol casella (la de la lupa filtrava per «ENC57» i sortia buida), i els que escriuen cada lletra amb Alt + números (només fan keypress)
let encAlt = false;
function encTecla(k, t, ts) {
  if (ts - encLT > 400) encLB = ''; encLT = ts; clearTimeout(encLto);
  if (!/^[0-9A-Za-z]$/.test(k)) { encLB = ''; return; }
  encLB = (encLB + k).slice(-20); if (/ENC\d+$/i.test(encLB)) encLto = setTimeout(() => encLlegit(t), 450);   // lector que no envia l'Intro
}
document.addEventListener('keydown', e => {
  if (e.key === 'Alt' || (e.altKey && !e.ctrlKey)) { encAlt = true; return; }
  if (e.ctrlKey || e.metaKey || e.key === 'Shift' || e.key === 'CapsLock') return;
  encAlt = false;
  if (e.key === 'Enter' || e.key === 'Tab') { if (encLlegit(e.target)) { e.preventDefault(); e.stopImmediatePropagation(); } return; }
  encTecla(e.key, e.target, e.timeStamp);
}, true);
document.addEventListener('keypress', e => { if (encAlt && e.key.length === 1) encTecla(e.key, e.target, e.timeStamp); }, true);

// ---------- 4.22 ETIQUETA DE PES DE L'OBRADOR (QR de diverses línies; erpweb/inc/etiq_pes.php) ----------
// L'usuari: «del TPV solo cogeremos la primera línea y lo demás servirá para poner caducidad, alérgenos, de todo».
// 1a línia = 18 xifres: ARTICLE (4) + ddmm (4) + comptador (5) + GRAMS (5). Entra l'article amb aquell pes, al preu de la Caixa.
// GRAMS 00000 = QR de prova de la fitxa Article: com tocar l'article.
// El lector ho escriu TOT com un teclat: reconeguda la 1a línia, la resta de tecles es llencen fins que calla (300 ms), perquè no
// entrin articles ni s'escrigui en cap camp. Amb e.timeStamp (quan s'ha premut), no Date.now(): la pantalla pot anar endarrerida.
let etqBuf = '', etqT = 0, etqCua = 0;
function etqParteix(c) {
  const m = /^(\d{4})(\d\d)(\d\d)(\d{5})(\d{5})$/.exec(c); if (!m || +m[2] < 1 || +m[2] > 31 || +m[3] < 1 || +m[3] > 12 || !+m[1] || !+m[4]) return null;
  return {art: +m[1], g: +m[5]};
}
// 4.23: també si el lector treu els salts de línia (es talla per xifres) i dues etiquetes seguides sense pausa (la 2a es reconeix dins la cua)
function etqTroba(b, salt) {
  if (b.length < 18) return '';
  if (b.length === 18) return etqParteix(b) ? b : '';
  const a = b.slice(0, 18), z = b.slice(-18);
  if (!salt && etqParteix(a)) return a;                          // sense salt: la 2a línia comença per una xifra
  return etqCua && etqParteix(z) ? z : '';                       // dins la cua: la 1a etiqueta acabava en xifra
}
document.addEventListener('keydown', e => {
  const ara = e.timeStamp;
  if (etqCua && ara - etqCua >= 300) { etqCua = 0; etqBuf = ''; }
  if (etqCua) { etqCua = ara; e.preventDefault(); e.stopImmediatePropagation(); }
  if (/^(Shift|Control|Alt|AltGraph|Meta|CapsLock|NumLock)$/.test(e.key)) return;
  if (ara - etqT > 150) etqBuf = ''; etqT = ara;
  if (/^\d$/.test(e.key) && !e.ctrlKey && !e.altKey && !e.metaKey) { if (etqBuf.length < 60) etqBuf += e.key; return; }
  const b = etqBuf; etqBuf = ''; const c = etqTroba(b, /^(Enter|Tab)$/.test(e.key) || e.ctrlKey); if (!c || !D) return;
  const dins = !!etqCua; e.preventDefault(); e.stopImmediatePropagation(); etqCua = ara; lecBuf = '';
  const t = e.target; if (!dins && t && /^(INPUT|TEXTAREA)$/.test(t.tagName) && t.value.endsWith(b)) { t.value = t.value.slice(0, -b.length); t.dispatchEvent(new Event('input', {bubbles: true})); }
  etqLlegeix(c, etqParteix(c));
}, true);
// els accents que el lector fa amb Alt + números no passen per keydown: a la cua tampoc s'escriuen
['keypress', 'beforeinput'].forEach(n => document.addEventListener(n, e => { if (etqCua && e.timeStamp - etqCua < 300) { e.preventDefault(); e.stopImmediatePropagation(); } }, true));
function etqLlegeix(c, x) {
  if (document.querySelector('.modal.on')) { toast('Etiqueta no llegida: tanca primer la finestra oberta i torna-la a passar', 5000); return; }
  if (!cajero) { abreCajeros(true); return; }
  const A = D.arts[x.art]; if (!A) { toast('Etiqueta: l\'article ' + x.art + ' no és a la Caixa (Oficina › Articles)', 5000); return; }
  if (!x.g) { tocaArt(x.art, 0); return; }
  if (!A[1] || A[2]) { toast('Etiqueta: ' + A[0] + ' ja no es ven a pes (Oficina › Articles › Dades Caixa)', 5000); return; }
  if (lines.some(l => l.etq === c)) { toast('⚠ Aquesta etiqueta ja és al tiquet: ' + A[0], 5000); return; }
  buf = (buf.startsWith('-') ? '-' : '') + String(x.g / 1000); addArt(x.art, 0, c);   // amb «-» escrit abans: devolució
}

// ---------- teclado ----------
$('keys').onclick = e => {
  const k = e.target.closest('[data-k]'); if (!k) return;
  const c = k.dataset.k;
  if (c === '.' && buf.includes('.')) return;
  if (c === '-' && buf.includes('-')) return;
  buf += c; pintaTicket();
};
$('btnX').onclick = () => {                    // X: pone la cantidad escrita en la línea seleccionada (o el precio, si está marcada la casilla del precio)
  const n = parseFloat(buf);
  if (selCampo === 'pre') { if (isNaN(n) || n < 0 || sel < 0 || !lines[sel]) { buf = ''; pintaTicket(); return; } lines[sel].pre = n; lines[sel].man = 1; buf = ''; pintaTicket(); return; }
  if (isNaN(n) || n === 0 || sel < 0 || !lines[sel]) { buf = ''; pintaTicket(); return; }
  lines[sel].can = n; buf = ''; pintaTicket();
};
$('buf').parentElement.onclick = () => {       // tocar la banda con un importe escrito: cambia el precio de la línea
  // 3.52 (l'usuari: «con pulsar en la línea debajo del ticket nos entra el código»): un número sencer que és un article
  // (codi d'article o codi de barres) entra l'article; si no ho és, com abans (preu de la línia)
  if (/^\d+$/.test(buf)) { const a = artDeCodi(buf); if (a) { buf = ''; pintaTicket(); if (!cajero) { abreCajeros(true); return; } tocaArt(a, 0); return; } }
  const n = parseFloat(buf); if (isNaN(n) || n < 0 || sel < 0 || !lines[sel]) return;
  lines[sel].pre = n; lines[sel].man = 1; buf = ''; pintaTicket();
};
$('btnDel').onclick = () => {                  // papelera: borra lo escrito; si no hay nada, la línea seleccionada
  if (buf !== '') { buf = ''; pintaTicket(); return; }
  if (!lines.length) return;
  lines.splice(sel >= 0 ? sel : lines.length - 1, 1); sel = lines.length - 1; pintaTicket();
  if (!lines.length && !planRef && !encNou && tarifa !== tarIni()) { setCli(null); visorTicket(); }   // 5.51: tiquet buidat = torna la tarifa inicial
};

// ---------- cajero, tarifa, cliente, búsqueda ----------
async function abreCajeros(obligatorio) { if (fitRef) return;   // 5.86: fent una fitxa no cal saber qui atén
  try { const r = await fetch('api.php?a=presencia'); if (r.ok) D.cajeros = await r.json(); } catch (e) {}
  $('cajTit').textContent = obligatorio ? '¿Quién atiende?' : 'Cambiar de dependienta';
  // Si nadie sabe el código, siempre se puede salir: obligatorio = SORTIR DEL TPV (cierra la sesión); si no, solo cierra la ventana
  // 5.68 (18/12/2026): el botó de tancar, no el primer (des de la 5.24 el primer és EXTERNS i es tornava un segon «SORTIR»)
  const bs = $('cajCerrar').querySelector('button[data-close]');
  bs.textContent = obligatorio ? '🚪 SORTIR DE LA CAIXA' : '🚪 SORTIR';
  // 5.79: abans sortia sense tancar ningú i les dependentes quedaven dins; ara també pregunta «Salir solo / Cerrar el terminal»
  bs.onclick = obligatorio ? () => {
    if (lines.length || senseXarxa) { siNo('Sortir de la Caixa?').then(si => { if (si) { shut('mCaj'); finSortir(); } }); return; }
    sorTermVist = false; sorQueden = false; sorObl = true; shut('mCaj'); abreSortir(); } : () => shut('mCaj');
  const lista = D.presencia ? D.cajeros.filter(c => c.a) : D.cajeros.filter(c => c.b || c.a);   // sense presència: les de la fitxa de la botiga (+ «Todas»)
  $('cajList').innerHTML = (lista.length ? '' : '<p>Nadie ha fichado todavía. Pulsa <b>Presència</b> para fichar la entrada.</p><p><button type="button" onclick="shut(\'mCaj\');abrePres()">🕘 Presència</button></p>') + (lista.length ? '<div class="cajicons">' + lista.map(c => `<button type="button" class="${cajero && c.c === cajero.c ? 'on' : ''}" data-c="${c.c}"><span class="ic">👤</span>${esc(c.n)}</button>`).join('') + '</div>' : '')   // icones amb el nom, com el tpvwin
    + (D.presencia ? '' : selTotes(lista, 'cajList'));
  pintaPendents();   // 3.95: les que tenen missatges sense llegir, en vermell
  open('mCaj');
}
$('btnCaj').onclick = () => abreCajeros(false);
// 5.24 (l'usuari: «al costat del Sortir, una icona perquè els treballadors externs es presenciïn; sortiran les icones de l'empresa i ha de posar el seu codi»)
let extProv = null, extL = [], extTreb = null;   // 5.25: empresa → noms en icones → codi
async function abreExt() {
  extProv = null; extTreb = null; $('extCod').hidden = true; $('extTorna').hidden = true; $('extEmp').hidden = false; $('extTit').textContent = '🦺 Treballadors externs';
  $('extEmp').innerHTML = '<p class="mut">Carregant…</p>'; open('mExt');
  let l; try { l = await api('ext_empreses', ''); } catch (e) { l = {error: 'Error de xarxa'}; }
  if (!l || l.error) { $('extEmp').innerHTML = '<p style="color:#b00020;font-weight:700">' + esc((l && l.error) || 'Error') + '</p>'; return; }
  extL = l;
  if (!l.length) { $('extEmp').innerHTML = '<p style="font-size:18px">No hi ha cap treballador extern. A l\'Oficina, a la fitxa del treballador, marca <b>Extern</b> i posa el seu proveïdor.</p>'; return; }
  $('extEmp').innerHTML = '<p style="font-size:18px;margin:0 0 8px">Toca la teva empresa:</p><div class="extG">' + l.map(e => `<button type="button" class="extE" data-p="${e.p}" data-n="${esc(e.n)}"><span class="ic">🏢</span>${esc(e.n)}${e.d ? `<small>🟢 ${e.d} dins</small>` : ''}</button>`).join('') + '</div>';
}
function extNoms(p) {   // 5.25 (l'usuari: «sale los nombres en icono»): els treballadors de l'empresa, en verd els que són dins
  const e = extL.find(x => x.p === p); if (!e) return;
  extProv = p; extTreb = null; $('extCod').hidden = true; $('extEmp').hidden = false; $('extTorna').hidden = false; $('extTit').textContent = '🦺 ' + e.n;
  $('extEmp').innerHTML = (e.w || []).length ? '<p style="font-size:18px;margin:0 0 8px">Toca el teu nom:</p><div class="extG">' + e.w.map(w => `<button type="button" class="extE extW${w.a ? ' on' : ''}" data-w="${w.c}"><span class="ic">👤</span>${esc(w.n)}<small>${w.f ? '⚠️ falta despedir-se' : w.a ? '🟢 Entrada ' + esc(w.e) : (w.s ? 'Entrada ' + esc(w.e) + ' · Sortida ' + esc(w.s) : 'fora')}</small></button>`).join('') + '</div>'
    : '<p style="font-size:18px">Aquesta empresa no té cap treballador extern.</p>';
}
$('extEmp').onclick = e => {
  const w = e.target.closest('[data-w]');
  if (w) { const em = extL.find(x => x.p === extProv), tr = em && em.w.find(x => x.c === +w.dataset.w); if (!tr) return; extTreb = tr;
    $('extEmp').hidden = true; $('extCod').hidden = false;
    $('extErr').textContent = ''; extPas('cod'); return; }
  const b = e.target.closest('[data-p]'); if (b) extNoms(+b.dataset.p); };
$('extKeys').innerHTML = ['1', '2', '3', '4', '5', '6', '7', '8', '9', 'del', '0', 'ok'].map(k => `<button type="button" data-k="${k}"${k === 'ok' ? ' class="ok"' : ''}>${k === 'del' ? '⌫' : k === 'ok' ? 'OK' : k}</button>`).join('');
// 5.27 (l'usuari): primer el codi, després la contrasenya; amb la data, l'hora i els minuts posats, «Correcte?» Sí / No
let extCodi = '';
function extPas(p, txt) {
  const i = $('extIn'); i.value = ''; i.classList.toggle('pwd', p === 'clau'); i.placeholder = p === 'clau' ? 'La teva contrasenya' : 'El teu codi';
  extCodi = p === 'clau' ? extCodi : '';
  $('extQui').textContent = extTreb.n + (extTreb.a ? ' · SORTIDA' : ' · ENTRADA') + ' — ' + (txt || (p === 'clau' ? 'escriu la teva contrasenya i prem OK' : 'escriu el teu codi i prem OK'));
  setTimeout(() => i.focus(), 50);
}
async function extFicha() {
  const v = $('extIn').value.trim(); if (!v || !extProv || !extTreb) return;
  $('extErr').textContent = '';
  if (!extCodi) { extCodi = v; extPas('clau'); return; }   // codi escrit → ara la contrasenya
  const dades = {prov: extProv, cod: extTreb.c, codi: extCodi, clau: v};
  const err = j => { $('extErr').textContent = '⚠️ ' + ((j && j.error) || 'Error'); if (j && j.pas === 'cod') extPas('cod'); else { $('extIn').value = ''; $('extIn').focus(); } };
  const p = await apiPost('ext_fichar', Object.assign({prova: 1}, dades)).catch(() => ({error: 'Error de xarxa'}));
  if (!p || p.error) { err(p); return; }
  const ent = p.accion === 'entrada';
  const ed = $('dlgTxt'), s = ed.style.cssText;
  ed.style.cssText = 'white-space:pre-line;font-size:26px;line-height:1.4;color:#000;background:' + (ent ? '#c8f7d0' : '#f6d5d2') + ';border:4px solid ' + (ent ? '#1fbf3a' : '#b3261e') + ';border-radius:10px;padding:14px;text-align:center;margin:10px 0 20px';
  const si = await dlg((ent ? '🟢 ENTRADA' : '🔴 SORTIDA') + '\n' + p.nombre + (p.falta ? '\n⚠️ L\'última vegada no va fitxar la sortida: queda amb hora final 0 (falta despedir-se)' : '') + '\n\nData: ' + p.fecha + '\nHora: ' + p.hora + '\n\nCorrecte?', {ok: '✔ SÍ', no: '✖ NO'});
  ed.style.cssText = s;
  if (!si) { extNoms(extProv); return; }
  const j = await apiPost('ext_fichar', dades).catch(() => ({error: 'Error de xarxa'}));
  if (!j || j.error) { err(j); return; }
  shut('mExt');
  toast((j.accion === 'entrada' ? '🟢 Entrada de ' : '🔴 Sortida de ') + j.nombre + ' a les ' + j.hora + (j.desde ? ' (des de les ' + j.desde + ')' : ''), 5000);
}
$('extKeys').onclick = e => { const b = e.target.closest('[data-k]'); if (!b) return; const k = b.dataset.k, i = $('extIn');
  if (k === 'ok') extFicha(); else if (k === 'del') i.value = i.value.slice(0, -1); else i.value += k; i.focus({preventScroll: true}); };
$('extIn').onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); extFicha(); } else if (e.key === 'Escape') { e.stopPropagation(); shut('mExt'); } };
$('extTorna').onclick = () => { if (extTreb) extNoms(extProv); else abreExt(); }; $('extCerrar').onclick = () => shut('mExt');
$('cajExt').onclick = abreExt;
// 2.78 (l'usuari): en lloc de «Todas», la LUPA (com la de clients): codi o nom, teclat numèric, ENTER → es demana la contrasenya
function selTotes(vistes, llista) {
  return `<div class="depsfoot" style="display:flex;justify-content:flex-end;gap:8px;margin-top:10px"><button type="button" style="font-size:18px;padding:10px 20px" onclick="treAbre('${llista}')">🔍 Buscar trabajador</button></div>`;
}
let treDesti = '', treFont = [];   // treFont (5.50): a quina llista es busca
const TRE_AJ = '<p class="mut">Escribe el código y pulsa ENTER, o toca 🔍 para buscar por el nombre.</p>';
function treLlista() {
  const q = $('treQ').value.trim().toLowerCase();
  const nq = q.normalize('NFD').replace(/[̀-ͯ]/g, '');
  const l = !q ? treFont.slice() : treFont.filter(c => String(c.c) === q || String(c.c).startsWith(q) || String(c.n).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').includes(nq));
  return l.sort((x, y) => String(x.n).localeCompare(String(y.n), 'es', {sensitivity: 'base'}));   // 3.71: per ordre alfabètic
}
function trePinta() {
  const l = treLlista();
  $('treRes').innerHTML = l.length ? '<div class="presGrid" style="max-height:none;border:0">' + l.map(c => `<button type="button" class="presT ${c.a ? 'on' : ''}" data-c="${c.c}">${esc(c.n)}<small>${c.a ? '🟢 desde ' + esc(c.h) : '#' + c.c}</small></button>`).join('') + '</div>'
    : '<p class="mut">Sin resultados</p>';
}
function treAbre(desti, font) { treDesti = desti; treFont = font || D.cajeros; $('treQ').value = ''; trePinta(); open('mTre'); }
function treModo(tec) {
  $('mTre').classList.toggle('tec', tec); $('treTec').style.display = tec ? '' : 'none'; $('treLupa').classList.toggle('on', tec);
  $('treQ').placeholder = tec ? 'Nombre del trabajador' : 'Código o nombre del trabajador'; $('treQ').focus();
}
function treTria(c) {   // fa com tocar-la a la llista d'on venia (aquesta ja sap què fer: demanar la contrasenya, fitxar...)
  shut('mTre');
  const b = document.createElement('button'); b.type = 'button'; b.dataset.c = c; b.hidden = true;
  $(treDesti).appendChild(b); b.click(); b.remove();
}
function treEnter() { const q = $('treQ').value.trim(), l = treLlista(); const c = l.find(x => String(x.c) === q) || (l.length === 1 ? l[0] : null); if (c) treTria(c.c); }
$('treQ').oninput = trePinta;
$('treF').onsubmit = e => { e.preventDefault(); treEnter(); };
$('treNum').onclick = e => { const b = e.target.closest('[data-k]'); if (!b) return; const k = b.dataset.k, i = $('treQ');
  if (k === 'ok') { treEnter(); return; } i.value = k === 'bs' ? i.value.slice(0, -1) : i.value + k; trePinta(); };
$('treRes').onclick = e => { const b = e.target.closest('[data-c]'); if (b) treTria(b.dataset.c); };
$('treLupa').onclick = () => treModo(!$('mTre').classList.contains('tec'));
// Presència: fichar entrada / salida (controla el horario; solo atienden las dependientas en activo)
async function abrePres(msg) {
  const r = await fetch('api.php?a=presencia'); if (r.ok) D.cajeros = await r.json();
  $('presMsg').textContent = msg || '';
  const bas = D.cajeros.filter(c => c.b || c.a);   // les de la fitxa de la botiga (i les que ja són en actiu); les altres amb «Todas»
  const jo = quiPlega(), altresAct = D.cajeros.filter(c => c.a && c.c !== jo), joN = (D.cajeros.find(c => c.c === jo) || {}).n || '';
  // 3.69 (30/11/2026, l'usuari: «en la pantalla presencia en TPV no salen los trabajadores como los clientes»): NORMA GENERAL, el quadre de noms
  // per ordre alfabètic amb el buscador a dalt (teclat de lletres als tàctils); en verd les que són en actiu
  const ord = bas.slice().sort((x, y) => String(x.n).localeCompare(String(y.n), 'es', {sensitivity: 'base'}));
  $('presList').innerHTML = `<input type="search" id="presQ" inputmode="search" enterkeyhint="search" autocomplete="off" spellcheck="false" placeholder="Buscar por nombre o código..." style="width:100%;font-size:18px;padding:8px 12px;margin:0 0 8px">`
    + `<div class="presGrid">` + ord.map(c => `<button type="button" class="presT ${c.a ? 'on' : ''}" data-c="${c.c}">${esc(c.n)}<small>${c.a ? '🟢 desde ' + esc(c.h) : 'fuera'}</small></button>`).join('') + `</div>`
    + selTotes(bas, 'presList')
    + (jo && altresAct.length ? `<p style="margin-top:12px"><button type="button" id="presTreu" class="bad" style="font-size:17px;padding:10px 16px">Cerrar a todas menos ${esc(joN || 'yo')} (${altresAct.length})</button></p>` : '');
  $('presQ').oninput = () => { const q = $('presQ').value.trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    $('presList').querySelectorAll('.presT').forEach(b => { const n = b.firstChild.textContent.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
      b.hidden = q !== '' && !n.includes(q) && !b.dataset.c.startsWith(q); }); };
  $('presQ').onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); const b = $('presList').querySelector('.presT:not([hidden])'); if (b) b.click(); } };
  const bt = $('presTreu');
  if (bt) bt.onclick = async ev => { ev.stopPropagation();
    if (!await siNo('¿Cerrar la ficha de ' + altresAct.map(c => c.n).join(', ') + '? Quedarán anotadas como «no se ha despedido».')) return;
    const j = await apiPost('tancar_totes', {cajero: jo, excepte: jo});
    if (j.error) { toast(j.error); return; }
    if (cajero && cajero.c !== jo) { cajero = null; sessionStorage.removeItem('tpv_cajero'); }
    toast('Cerradas: ' + (j.tancades || []).join(', '), 4000); abrePres(); };
  open('mPres');
}
$('btnPres').onclick = () => abrePres();

// ---------- Parking: aparcar el ticket en curso y recuperarlo más tarde ----------
let parkRef = null;
const apiPost = (a, body) => fetch('api.php?a=' + a, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify(body)}).then(r => r.json()).catch(() => ({error: 'Sin conexión con el servidor.'}));
async function refrescaParking() { try { const l = await (await fetch('api.php?a=parking')).json(); $('parkN').textContent = l.length ? l.length : ''; return l; } catch (e) { return []; } }
$('btnPark').onclick = async () => { if (fitAvisa()) return;
  if (!cajero) { abreCajeros(true); return; }
  if (lines.length && encRef) { toast('Un encargo no se puede aparcar: cóbralo o vacía el ticket'); return; }
  if (planRef) { toast('Estàs fent una plantilla: prem el TOTAL per desar-la o sortir'); return; }
  if (lines.length) {                                   // con líneas: aparca
    if (parkOc) return; parkOc = true;
    try {
      if (!FEI) await feCarrega(); if (feTria()) return;
      await aparca({taula: FL.taula || (parkRef && parkEnv ? parkEnv.taula : ''), viva: await feTanca()});   // 4.37: sense finestra; el que s'ha de preparar ja hi ha anat
    } finally { parkOc = false; }
    return;
  }
  parkSel.clear(); await listaParking();                 // sin líneas: muestra los aparcados
};
async function aparca(mes) {
  // 5.149: si és la recollida d'un encàrrec, l'aparcat ho recorda (en recuperar-lo es torna a cobrar com a encàrrec i queda recollit)
  const encP = encRef && !encRef.mod ? {doc: encRef.doc, efe: encRef.efe || 0, nom: encRef.nom || '', tel: encRef.tel || ''} : null;
  const j = await apiPost('aparcar', Object.assign({enc: encP, cajero: cajero.c, cliente: cli ? cli.c : null, tarifa, reemplaza: parkRef, lineas: lines.map(l => ({art: l.art, can: l.can, pre: l.pre, tar: l.tar}))}, mes));
  if (j.error) { toast(j.error); return false; }
  feDeixa(); lines = []; sel = -1; buf = ''; parkRef = null; if (encP) encRef = null; setCli(null); pintaTicket(); refrescaParking();
  if (j.feErr) avis('El ticket está aparcado (nº ' + j.doc + '), pero NO se ha podido enviar todo a preparar. Avisa de palabra.');
  else toast('Ticket aparcado nº ' + j.doc + (mes.taula ? ' · Mesa ' + mes.taula : '') + ' (' + es(j.total) + ' €)' + (j.env ? ' · enviado a preparar' : ''));
  return true;
}
// 4.33–4.34: ENVIAR A PREPARAR. Cada línia va al lloc que diu la fitxa de l'article (Demanar a); es pot canviar. Els botons són les condicions d'aquell lloc i
// les generals; la casella, el que s'escriu a mà.
// 4.37 (l'usuari: «si pedimos un café automáticamente sale en cafetería; si le damos a la línea del ticket nos pedirá sus condiciones y rellenará el pedido»):
// FEI = llocs, condicions i articles que es preparen. l.fe = les parts d'una línia (2 cafès, un amb sacarina), cadascuna amb el seu número k.
// FL = el que hi ha a la tauleta d'aquest tiquet. Cada mig segon es mira si ha canviat (feMira) i s'envia sencer: el servidor només toca el que és diferent
let parkOc = false, parkEnv = null, FE = null, FEI = null, feK = 0, feVell = '';
const feNet = () => ({ant: [], lot: '', nom: '', nomD: false, taula: '', sig: '', prev: '', env: false, oc: null, esp: 0, tard: new Set()});
let FL = feNet(); try { feVell = sessionStorage.getItem('tpv_felot') || ''; } catch (e) {}
const feNota = l => l.te.concat(l.txt.replace(/\s+/g, ' ').trim() || []).join(', '), feCond = p => FE.cond.filter(c => !c.p || c.p === p).map(c => c.t);
const feMil = n => Math.round(n * 1000) / 1000;
async function feCarrega() {
  if (senseXarxa) return;
  try { const j = await (await fetchT('api.php?a=feina&tot=1', {}, 8000)).json(); if (j && 'act' in j) { FEI = j.act ? j : null; verNova = j.v && j.v !== VER ? j.v : ''; } } catch (e) { return; }
  // la Caixa s'ha tornat a carregar amb un tiquet a mig fer: aquell tiquet ja no hi és i el que no s'ha fet es treu de la tauleta
  if (FEI && feVell && CSRF) { const v = feVell; feVell = ''; if (v !== FL.lot) apiPost('feina_viva', {lot: v, ls: []}); }
}
setTimeout(feCarrega, 1200); setInterval(feCarrega, 60000);
// 5.125: MITJANIT. Cada minut (de 0 a 8 h) es pregunta si hi ha algú dins des d'ahir: el letrero ESTOY / NO ESTOY (mNit) surt 30 minuts abans de l'hora
// límit; si ningú no el toca, el servidor tanca a l'hora límit. Quan ja l'han tancada: si no en queda cap de dins, la caixa surt; si no, torna a carregar
let nitOc = false, nitSeg = 0, nitT = null;
async function nitMira() {
  if (nitOc || senseXarxa || new Date().getHours() >= 8) return;
  nitOc = true; let j = null; try { j = await (await fetchT('api.php?a=nit_estat', {}, 8000)).json(); } catch (e) {} nitOc = false;
  if (!j) return;
  if (j.fora && j.fora.length) { nitFi(j); return; }
  if (!+j.preg) { if ($('mNit').classList.contains('on')) shut('mNit'); return; }
  $('nitQui').textContent = (j.noms || []).length ? 'Todavía dentro: ' + j.noms.join(', ') : '';
  nitSeg = +j.seg || 0; nitCompte(); open('mNit');
}
function nitCompte() {
  const m = Math.ceil(nitSeg / 60);
  $('nitCompte').textContent = '¿Hay alguien en la tienda? Si nadie lo toca, la sesión se cerrará en ' + m + ' minuto' + (m === 1 ? '' : 's') + '.';
}
setInterval(() => { if ($('mNit').classList.contains('on') && nitSeg > 0) { nitSeg = Math.max(0, nitSeg - 1); nitCompte(); if (!nitSeg) nitMira(); } }, 1000);
function nitFi(j) {
  shut('mNit'); toast('🔒 Sesión cerrada: ' + (j.fora || []).join(', '), 5000);
  setTimeout(() => { if (+j.queden) location.replace('caja.php'); else { sorQueden = false; finSortir(); } }, 1500);
}
$('nitSi').onclick = async () => {
  const j = await apiPost('nit_estoy', {}); if (j.error) { toast(j.error, 5000); return; }
  shut('mNit'); toast('Vale. Se volverá a preguntar a las ' + (j.torna || '') + '.', 5000);
};
$('nitNo').onclick = async () => {
  const j = await apiPost('nit_noestoy', {}); if (j.error) { toast(j.error, 5000); return; }
  nitFi(j);
};
setTimeout(nitMira, 3000); setInterval(nitMira, 60000);
// 4.41 (l'usuari: «sigue sin salir el nombre del que pide»): una Caixa oberta tot el dia es quedava amb el programa d'abans. Quan n'hi ha un de nou, es torna a
// carregar sola, només amb la caixa lliure (res a mig fer) i 10 segons sense tocar-la. Un sol intent per versió cada 10 minuts
const VER = <?= json_encode(strtok(VERSION, ' ')) ?>; let verNova = '', tocT = Date.now();
['pointerdown', 'keydown'].forEach(n => document.addEventListener(n, () => { tocT = Date.now(); }, true));
setInterval(() => {
  if (!verNova || !D || senseXarxa || cobrant || lines.length || buf || cli || parkRef || encRef || encModo() || planRef || fitRef || FL.oc || Date.now() - tocT < 10000 || document.querySelector('.modal.on')) return;
  let p = []; try { p = JSON.parse(sessionStorage.getItem('tpv_vernova') || '[]'); } catch (e) {}
  if (p[0] === verNova && Date.now() - p[1] < 600000) return;
  try { sessionStorage.setItem('tpv_vernova', JSON.stringify([verNova, Date.now()])); } catch (e) { return; }
  location.replace('caja.php');
}, 3000);
function fePors() {   // totes les parts que s'han de preparar d'aquest tiquet. El que ja era al tiquet aparcat ja es va enviar
  if (!FEI || encModo() || planRef || fitRef) { lines.forEach(l => { if (l.fe) l.fe = []; }); return []; }   // 5.123: un encàrrec passat a tiquet sí (les seves línies ja porten ja)
  const q = Object.assign({}, parkRef && parkEnv ? parkEnv.qt : {});
  return lines.flatMap(l => {
    const p = +FEI.arts[l.art] || 0; if (!p && !(l.fe && l.fe.length)) return [];
    const can = Math.max(0, l.can), ja = Math.min(can, l.ja || 0), d = Math.min(can - ja, Math.max(0, +q[l.art] || 0)); q[l.art] = (+q[l.art] || 0) - d;
    const fe = l.fe = l.fe || []; let dif = feMil(can - ja - d - fe.reduce((s, x) => s + x.can, 0));
    if (dif > 0) { const u = fe[fe.length - 1]; if (u && !feNota(u)) u.can = feMil(u.can + dif); else fe.push({k: ++feK, art: +l.art, d: l.d, can: dif, pos: p, te: [], txt: l.nota || ''}); }
    while (dif < 0 && fe.length) { const u = fe[fe.length - 1], x = Math.min(u.can, -dif); u.can = feMil(u.can - x); dif = feMil(dif + x); if (u.can <= 0) fe.pop(); }
    return fe;
  });
}
function feEtq(l) {   // sota el nom de l'article: on s'ha demanat i amb quines condicions
  if (!FEI || !l.fe || !l.fe.length) return '';
  return l.fe.map(x => { const p = FEI.llocs.find(y => y.c === x.pos), n = p ? feNota(x) : ''; return '<br><small style="font-weight:700;color:#000;background:' + (x.pos < 0 ? '#ffd3d6' : '#fff2a8') + ';border-radius:4px;padding:0 5px">' + (l.fe.length > 1 ? String(x.can).replace('.', ',') + ' ' : '') + '➜ ' + (p ? esc(p.n) : (x.pos < 0 ? '¿Dónde se prepara?' : 'No enviar')) + (n ? ' ✎ ' + esc(n) : '') + '</small>'; }).join('');
}
const feCos = () => ({lot: FL.lot || (FL.lot = nouUuid().replace(/-/g, '').slice(0, 12)), ant: FL.ant, taula: FL.taula, nom: FL.nom, de: cajero ? cajero.n : '', ls: fePors().filter(x => x.pos > 0).map(x => ({k: x.k, art: x.art, can: x.can, pos: x.pos, nota: feNota(x)}))});
const feSig = c => JSON.stringify([c.ls, c.taula, c.nom]);
async function feMira() {
  if (!D || !FEI || FL.oc) return;
  if ($('mFe').classList.contains('on')) return;   // s'estan triant les condicions: s'envia en tancar
  if (FE) { FE = null; pintaTicket(); }
  if (senseXarxa) return;
  if (!lines.length) { FL.taula = FL.nom = ''; FL.nomD = false; }
  feNomObre();
  const M = FL, c = feCos(), sig = feSig(c);
  if (sig === M.sig || (!c.ls.length && !M.env)) return;
  if (sig !== M.prev) { M.prev = sig; return; }   // encara s'està tocant
  if (Date.now() < M.esp) return;
  M.oc = feEnvia(M, c, sig); await M.oc; M.oc = null;
}
async function feEnvia(M, c, sig) {
  try { sessionStorage.setItem('tpv_felot', c.lot); } catch (e) {}
  let j = null; try { j = await (await fetchT('api.php?a=feina_viva', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify(c)}, 5000)).json(); } catch (e) {}
  if (!j || !j.ok) { if (j && j.error && !M.dit) { M.dit = true; toast('⚠ Tablet: ' + j.error, 6000); } M.esp = Date.now() + 4000; M.env = M.env || c.ls.length > 0; return; }   // es torna a provar; en cobrar s'envia igualment
  M.sig = sig; M.env = c.ls.length > 0;
  const t = (j.tard || []).filter(k => !M.tard.has(k)); t.forEach(k => M.tard.add(k));
  if (t.length) avis('Ya estaba hecho cuando has cambiado las condiciones. Avisa de palabra.');
}
setInterval(feMira, 500);
/** El que s'ha d'enviar amb el cobrament o en aparcar (null = no hi ha cap tauleta). */
async function feTanca() { if (!FEI) return null; if (FL.oc) await FL.oc; return feCos(); }
/** Tiquet acabat: el que hi ha a la tauleta s'hi queda fins que el facin. */
function feDeixa() { FL = feNet(); try { sessionStorage.removeItem('tpv_felot'); } catch (e) {} }
/** 4.38: el nom de la persona. El cafè ja ha sortit a la tauleta; el nom hi arriba en acceptar. Si hi ha un client triat, surt el seu nom posat. */
function feNomObre() {
  if (FL.nomD || !FEI || senseXarxa || document.querySelector('.modal.on') || !fePors().some(x => x.pos > 0)) return;
  FL.nomD = true; const i = $('feNomI'); i.value = FL.nom || (cli ? String(cli.n || '').trim().slice(0, 30) : ''); open('mFeNom');
  i.dispatchEvent(new PointerEvent('pointerdown', {bubbles: true, pointerType: 'touch'})); i.focus(); i.select();   // com si es toqués: surt el teclat de lletres
}
function feNomFi(n) { FL.nom = n.replace(/\s+/g, ' ').trim(); shut('mFeNom'); $('feNomI').blur(); feAra(); }
/** 4.40 (l'usuari: «cuando haya nombre ha de reescribir el pedido a cafetería»): s'envia ara mateix, sense esperar que s'acabi de tocar. */
async function feAra() { if (FL.oc) await FL.oc; if (!FEI) return; FL.prev = feSig(feCos()); feMira(); }
$('feNomSi').onclick = () => feNomFi($('feNomI').value); $('feNomNo').onclick = () => feNomFi('');
$('feNomI').onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); feNomFi($('feNomI').value); } else if (e.key === 'Escape') { e.stopPropagation(); feNomFi(''); } };
/** Falta triar on es prepara alguna cosa: obre la finestra i torna true. */
function feTria() { fePors(); const l = lines.find(x => (x.fe || []).some(y => y.pos < 0)); if (l) feObre(l); return !!l; }
function feObre(l) {
  if (!FEI || !l || !l.fe || encModo() || planRef || fitRef) return;
  if (!l.fe.length) { if (FEI.arts[l.art] && l.can > 0) toast('Ya se ha pedido: las condiciones no se pueden cambiar'); return; }
  FE = {llocs: FEI.llocs, cond: FEI.cond, ls: l.fe, i: 0}; $('feTit').textContent = l.d; $('feNomL').value = FL.nom; $('feTaula').value = FL.taula || (parkRef && parkEnv ? parkEnv.taula : ''); pintaFe(); open('mFe');
}
function pintaFeLs() {
  $('feLs').innerHTML = FE.ls.map((l, i) => { const p = FE.llocs.find(x => x.c === l.pos), n = p ? feNota(l) : ''; return `<div class="fel${i === FE.i ? ' on' : ''}${p ? '' : ' no'}" data-i="${i}"><span class="fed"><b>${String(l.can).replace('.', ',')}</b> ${esc(l.d)}${n ? '<small>✎ ' + esc(n) + '</small>' : ''}</span>${Number.isInteger(l.can) && l.can > 1 && l.can <= 20 ? '<button type="button" data-sep="1" title="Una línea para cada uno, para poner condiciones diferentes">Separar</button>' : ''}<span class="fep">${p ? esc(p.n) : (l.pos < 0 ? '¿Dónde?' : 'No enviar')}</span></div>`; }).join('');
  $('feEnv').disabled = FE.ls.some(l => l.pos < 0);
}
function pintaFe() {
  const l = FE.ls[FE.i]; pintaFeLs();
  $('fePos').innerHTML = [{c: 0, n: 'No enviar'}].concat(FE.llocs).map(x => `<button type="button" data-p="${x.c}" class="${x.c === l.pos ? 'on' : ''}">${x.c ? '➜ ' : ''}${esc(x.n)}</button>`).join('');
  $('feTxt').style.display = $('feNotes').style.display = l.pos > 0 ? '' : 'none'; $('feTxt').value = l.txt;
  $('feNotes').innerHTML = feCond(l.pos).map(n => `<button type="button" data-n="${esc(n)}" class="${(l.te.includes(n) ? 'on' : '') + (n.split(/\s+/).some(w => w.length > 10) ? ' llg' : '')}">${n.split(' ').length === 2 ? esc(n).replace(' ', '<br>') : esc(n)}</button>`).join('');
}
$('feLs').onclick = e => {
  const r = e.target.closest('[data-i]'); if (!r) return; const i = +r.dataset.i, l = FE.ls[i]; FE.i = i;
  if (e.target.closest('[data-sep]')) FE.ls.splice(i, 1, ...Array.from({length: l.can}, (_, n) => Object.assign({}, l, {can: 1, te: l.te.slice(), k: n ? ++feK : l.k})));
  pintaFe();
};
$('fePos').onclick = e => { const b = e.target.closest('button'); if (!b) return; const l = FE.ls[FE.i]; l.pos = +b.dataset.p; const c = feCond(l.pos); l.te = l.te.filter(n => c.includes(n)); pintaFe(); };
$('feTxt').oninput = () => { FE.ls[FE.i].txt = $('feTxt').value; pintaFeLs(); };
$('feNotes').onclick = e => {
  const b = e.target.closest('button'); if (!b) return; const l = FE.ls[FE.i], n = b.dataset.n, k = l.te.indexOf(n);
  if (k >= 0) l.te.splice(k, 1); else { l.te.push(n); if (feNota(l).length > 160) { l.te.pop(); toast('No caben más condiciones en esta línea'); } }
  pintaFe();
};
$('feTec').onclick = e => { const b = e.target.closest('button'); if (!b) return; const i = $('feTaula'), k = b.textContent; i.value = k === 'C' ? '' : (k === '⌫' ? i.value.slice(0, -1) : (i.value + k).slice(0, 12)); FL.taula = i.value.trim(); };
$('feNomL').oninput = () => { FL.nom = $('feNomL').value.replace(/\s+/g, ' ').trim(); FL.nomD = true; };
$('feTaula').oninput = () => { FL.taula = $('feTaula').value.trim(); };
$('feEnv').onclick = () => { shut('mFe'); FE = null; pintaTicket(); feAra(); };
async function listaParking(msg) {
  const l = await refrescaParking(); $('parkMsg').textContent = msg || '';
  $('parkList').innerHTML = l.length ? l.map(t => `<div class="mrow" style="display:flex;gap:8px;align-items:center"><button type="button" data-marca="1" data-z="${t.z}" data-d="${t.doc}" data-t="${t.t}" aria-pressed="false" title="Marcar para juntar" style="flex:none;width:56px;min-height:56px;font-size:30px;line-height:1;color:#000;background:#fff;border:2px solid #2e7d32"></button><button type="button" data-z="${t.z}" data-d="${t.doc}" class="sec" style="flex:1;text-align:left">${t.taula ? '<b>🍽 Mesa ' + esc(t.taula) + '</b> · ' : ''}#${t.doc} · ${esc(t.h)} · ${esc(t.n || '')}<br><small>${t.nl} líneas${t.cli ? ' · cliente ' + t.cli : ''}${(t.prep || []).map(p => ' · ' + (p.f ? '⏳ ' + esc(p.n || 'Preparar') + ': falta ' + p.f : '✔ ' + esc(p.n || 'Preparado'))).join('')}</small> <b style="float:right">${es(t.t)} €</b></button><button type="button" class="bad" data-del="1" data-z="${t.z}" data-d="${t.doc}" title="Eliminar">🗑</button></div>`).join('') : '<p>No hay tickets aparcados.</p>';
  $('parkAjuda').style.display = l.length < 2 ? 'none' : ''; const hi = new Set(l.map(t => t.z + '|' + t.doc)); parkSel.forEach(k => { if (!hi.has(k)) parkSel.delete(k); }); pintaParkSel();
  open('mPark');
}
// 5.57.1 (l'usuari: «iluminamos tres parkings y los pasamos a un solo ticket»): els marcats queden en verd; amb dos o més surt el botó de juntar-los
const parkSel = new Set(); let parkJoc = false;
function pintaParkSel() {
  let s = 0; $('parkList').querySelectorAll('[data-marca]').forEach(b => { const on = parkSel.has(b.dataset.z + '|' + b.dataset.d); if (on) s = r2(s + +b.dataset.t); b.textContent = on ? '✔' : ''; b.setAttribute('aria-pressed', on); b.style.background = on ? '#8fd694' : '#fff'; b.parentNode.style.background = on ? '#c8e9cb' : ''; });
  $('parkJunta').style.display = parkSel.size < 2 ? 'none' : ''; $('parkJunta').textContent = '🧾 JUNTAR ' + parkSel.size + ' EN UN TICKET · ' + es(s) + ' €';
}
$('parkJunta').onclick = async () => {
  if (parkJoc || parkSel.size < 2) return; parkJoc = true; $('parkJunta').disabled = true;
  try {
    const n = parkSel.size, j = await apiPost('parking_junta', {t: [...parkSel].map(k => { const [z, doc] = k.split('|'); return {z: +z, doc: +doc}; })});
    if (j.error) { await listaParking(j.error); return; }
    parkSel.clear();
    if (await parkObre(j.z, j.doc, true)) { refrescaParking(); if (j.feErr) avis('Los tickets están juntos, pero lo que se está preparando puede salir con el número de antes. Avisa de palabra.'); else toast(n + ' tickets juntados en uno. Cóbralo o vuelve a aparcarlo.'); }
  } finally { parkJoc = false; $('parkJunta').disabled = false; }
};
$('parkList').onclick = async e => {
  const b = e.target.closest('[data-z]'); if (!b || parkJoc) return;
  if (b.dataset.marca || (parkSel.size && !b.dataset.del)) { const k = b.dataset.z + '|' + b.dataset.d; if (!parkSel.delete(k)) parkSel.add(k); pintaParkSel(); return; }   // amb algun de marcat, tocar el tiquet també el marca
  if (b.dataset.del) {   // 5.69 (l'usuari: «al eliminar un ticket que estaba aparcado, has de pedir la contraseña de la dependienta»)
    if (!cajero) { abreCajeros(true); return; }
    const clave = ((await demana('Eliminar el ticket aparcado nº ' + b.dataset.d + '.\nContraseña de ' + cajero.n + ':', '', 'password')) || '').trim(); if (!clave) return;
    const j = await apiPost('parking_borrar', {z: +b.dataset.z, doc: +b.dataset.d, cajero: cajero.c, clave});
    if (j.error) { await avis(j.error); return; }
    listaParking('Eliminado.'); return; }
  if (await parkObre(+b.dataset.z, +b.dataset.d)) toast('Ticket recuperado. Cóbralo o vuelve a aparcarlo.');
};
async function parkObre(z, doc, junts) {
  let j; try { j = await (await fetch('api.php?a=parking_ver&z=' + z + '&doc=' + doc)).json(); } catch (e) { j = {error: 'Sin conexión con el servidor.'}; }
  if (j.error) { listaParking(j.error); return false; }
  setCli(j.cli ? {c: +j.cli.c, n: j.cli.n, t: j.cli.t ? +j.cli.t : 1} : null); tarifa = j.tar; pintaTarifa();
  lines = j.lineas.map(l => ({art: +l.art, d: l.d, can: +l.can, pre: +l.pre, tar: +l.tar || tarifa, man: 1}));
  if (junts) { const m = new Map(); lines = lines.filter(l => { if (!Number.isInteger(l.can)) return true; const k = [l.art, l.d, l.pre, l.tar, l.can > 0].join('|'), x = m.get(k); if (x) { x.can += l.can; return false; } m.set(k, l); return true; }); }   // el mateix article i preu, en una sola línia (els de pes, no)
  encRef = j.enc && j.enc.doc ? {doc: j.enc.doc, efe: +j.enc.efe || 0, nom: j.enc.nom || '', tel: j.enc.tel || '', fec: '', hor: '', lin: [], per: '', ob: false, mod: false} : null;   // 5.149
  sel = lines.length - 1; buf = ''; parkRef = {z, doc}; parkEnv = {taula: j.taula || '', env: j.env || {}, qt: {}}; lines.forEach(l => { parkEnv.qt[l.art] = (parkEnv.qt[l.art] || 0) + l.can; }); FL.taula = parkEnv.taula; FL.nom = j.nom || ''; FL.nomD = !!FL.nom;
  pintaTicket(); shut('mPark'); return true;
}

// ---------- 2.99 (l'usuari): COBROS (abans Crèdit), com Cobraments i Pagaments de l'Oficina ----------
// TIQUETS = el que els clients de la botiga tenen fiat (T44CRE, cred_cobrar) · ALBARANS / FACTURES = el que té pendent el client de
// facturació a l'Oficina (cob_docs / cob_docs_cobrar). ENTRAR DADES demana el client i surt el que té per cobrar.
// 3.00 / 3.01 (l'usuari, amb fotos): 1) en obrir, NOMÉS les tres icones · 2) el client (teclat numèric: diu si existeix; si no, teclat sencer;
// la botiga ja se sap) · 3) com Moviments: el client, «Pendiente de cobro · marca lo que paga», l'import amb el teclat i la forma de cobrament.
let creK = '', creCli = null, creTiq = [], creFor = [];
async function abreCredit() {
  if (!cajero) { abreCajeros(true); return; }
  creK = ''; creCli = null; $('creNom').textContent = ''; $('creErr').textContent = ''; $('creV2').style.display = 'none'; $('creTip').style.display = '';
  // 5.07 (l'usuari: «se queda el cliente de la última vez, has de refrescar los datos cuando vuelves a entrar»): cada vegada, de nou
  creNet();
  $('creTip').querySelectorAll('[data-k]').forEach(x => { x.classList.remove('on'); if (x.dataset.k !== 'T') x.hidden = true; });
  open('mCre');
  // 5.159 (l'usuari: «si no hay ningún albarán ni ninguna factura por cobrar pendiente, no ha de salir en los letreros»)
  api('cob_hi', '').then(r => { if (!r || r.error) return; $('creTip').querySelectorAll('[data-k]').forEach(x => { if (x.dataset.k !== 'T') x.hidden = !r[x.dataset.k]; }); }).catch(() => {});
}
$('btnCre').onclick = abreCredit;
function creNet() { creTiq = []; creFor = []; cliDeu = null; $('creItems').innerHTML = ''; $('creTipos').innerHTML = ''; $('creImp').value = ''; $('creSel').textContent = '0,00'; }
function creDemanaCli() {   // el client (tiquets: d'aquesta botiga · albarans i factures: de facturació de l'Oficina)
  creCli = null; $('creNom').textContent = ''; $('creErr').textContent = ''; $('creV2').style.display = 'none'; $('creTip').style.display = ''; creNet();   // 5.07: el client d'abans fora
  cliPerMov = c => { creCli = c; creMostra(); };
  cliDeu = creK === 'T' ? [] : null;   // 3.01 (l'usuari): la llista dels que deuen, només als tiquets (albarans i factures: com abans)
  cliAbre(creK === 'T' ? 'Cobros · tiquets · client' : 'Cobros · ' + (creK === 'A' ? 'albarans' : 'factures') + ' · client de facturació', creK === 'T' ? 'B' : 'F', true);
  setTimeout(() => cliModo(true), 80);   // 5.07 (l'usuari: «le das al buscar y no se abre el teclado»): el teclat sencer (també té els números)
  if (creK !== 'T') {   // 5.90 (l'usuari): ALBARANS obre ja amb tots els clients de facturació de l'Oficina, sense escriure res
    const n = cliObert; $('cliRes').innerHTML = '<p class="mut">Buscant els clients de facturació…</p>';
    api('clientes', '&tots=1&o=F&cob=' + creK).then(l => { if (n !== cliObert || creK === 'T') return;   // 5.129: albarans = només els clients d'aquesta botiga (Població de repartiment)
      cliFac = Array.isArray(l) ? l : []; if (!$('cliQ').value.trim()) cliPintaFac(); }).catch(() => {});
    return;
  }
  $('cliRes').innerHTML = '<p class="mut">Buscant els clients amb saldo…</p>';
  api('cob_deutors', '').then(l => { if (cliDeu === null) return; cliDeu = Array.isArray(l) ? l : []; if (!$('cliQ').value.trim()) cliPintaDeu(); }).catch(() => {});
}
$('creTip').onclick = e => { const b = e.target.closest('[data-k]'); if (!b) return; creK = b.dataset.k;
  $('creTip').querySelectorAll('[data-k]').forEach(x => x.classList.toggle('on', x === b));
  creCli = null; $('creNom').textContent = ''; $('creErr').textContent = ''; $('creV2').style.display = 'none';
  creDemanaCli(); };
$('creCliBtn').onclick = creDemanaCli;   // un altre client del mateix tipus
$('creAtras').onclick = () => { $('creV2').style.display = 'none'; $('creTip').style.display = ''; creCli = null; $('creErr').textContent = ''; };
async function creMostra() {
  const c = creCli; if (!c) return; $('creErr').textContent = '';
  const cod = creK === 'T' ? c.c : (c.ext ? c.ext.c : 0);
  const perNom = creK === 'T' && c.nc !== undefined;   // 5.23: fitxa d'un nom (VARIOS amb noms, o sense client)
  $('creNom').textContent = c.n + (perNom && c.cn && c.cn !== c.n ? ' · ' + c.cn : '') + ' (' + (creK === 'T' ? 'cliente' : 'cliente facturación') + ' #' + cod + ')';
  if (!cod && !perNom) { $('creErr').textContent = 'Client no vàlid.'; return; }
  let files = [];
  if (creK === 'T') {
    const [l, d] = await Promise.all([api('cob_tiq', '&c=' + cod + (perNom ? '&n=' + encodeURIComponent(c.nc) : '')), creFor.T ? Promise.resolve(null) : (await fetch('api.php?a=cred_clientes')).json()]);
    if (d) creFor.T = d.tipos.map(t => ({c: t.c, d: t.d, t: +t.t, k: +t.k || 0}));   // 5.95: k = forma de cobrament del tiquet (Targeta...)
    creTiq = l || [];
    files = creTiq.map(x => ({k: JSON.stringify({z: x.z, d: x.d, y: x.y, f: x.f}), s: x.s, r: 'TIQ. ' + esc(x.d), f: x.f, t: x.t || '', tot: x.tot}));
  } else {
    const [r, fo] = await Promise.all([api('cob_docs', '&cli=' + cod + '&t=' + creK), creFor.D ? Promise.resolve(null) : api('albara_formes', '')]);
    if (fo) creFor.D = fo;
    if (!r || r.error) { $('creErr').textContent = (r && r.error) || 'No se pudo leer la Oficina.'; return; }
    files = (r.docs || []).map(x => ({k: x.id, s: x.pen, r: esc(x.ref), f: x.fec}));
  }
  $('creTip').style.display = 'none'; $('creV2').style.display = '';
  if (!files.length) { $('creItems').innerHTML = '<p class="mut">No té res per cobrar' + (creK === 'T' ? ' (tiquets fiats).' : (creK === 'A' ? ' (albarans).' : ' (factures).')) + '</p>'; $('creTipos').innerHTML = ''; creRecalc(); return; }
  // com Moviments: files grans, sense marcar; en marcar-les, l'import és el que en falta (es pot canviar: es cobren primer els més antics)
  $('creItems').innerHTML = files.map(x => `<label class="mrow" style="display:flex;gap:10px;align-items:center;font-size:17px;padding:8px;margin:3px 0"><input type="checkbox" class="chk" data-k="${esc(x.k)}" data-s="${x.s}" style="width:26px;height:26px"> <b>${x.r}</b> <span class="mut">${esc((x.f || '').split('-').reverse().join('/'))}${x.t ? ' · ' + esc(x.t) : ''}</span><span style="margin-left:auto">${es(x.s)} €${x.tot !== undefined && x.s != x.tot ? ' <small>de ' + es(x.tot) + '</small>' : ''}</span></label>`).join('');
  // 5.28 (l'usuari: «en cobro de tiquets, albaranes y facturas, al cobrar ha de pedir como si fuera el tiquet normal, efectivo, y si es cero movimientos»):
  //   un sol botó COBRAR → la pantalla de cobrament del tiquet (EFECTIU, canvi; 0 + CAIXA = les formes de cobrament).
  // 5.95 (20/12/2026, l'usuari: «en cobro tickets falta el datáfono, tiene de ser igual que el cierre de un ticket»): amb el CashDro, també
  $('creTipos').innerHTML = '<button type="button" id="creCobrar" style="margin:3px;font-size:24px;font-weight:800;padding:14px 34px;color:#000;background:#c8e9cb;border:2px solid #2e7d32;border-radius:10px">💶 COBRAR</button>';
  creRecalc();
}
function creRecalc() {
  let t = 0; document.querySelectorAll('#creItems .chk:checked').forEach(c => t += parseFloat(c.dataset.s));
  t = Math.round(t * 100) / 100; $('creSel').textContent = es(t); $('creImp').value = t ? String(t).replace('.', ',') : '';
}
$('creItems').onchange = creRecalc;
$('creKeys').onclick = e => { const b = e.target.closest('[data-k]'); if (!b) return; const i = $('creImp'), k = b.dataset.k;   // teclat numèric de l'import
  if (k === 'bs') i.value = i.value.slice(0, -1); else if (k === ',') { if (!i.value.includes(',')) i.value = (i.value || '0') + ','; } else if (!/,\d\d$/.test(i.value)) i.value += k; };
async function creCobrar() {   // 5.28: com el tiquet normal
  const marc = [...document.querySelectorAll('#creItems .chk:checked')].map(c => c.dataset.k);
  const imp = r2(parseFloat($('creImp').value.replace(',', '.')));
  if (!marc.length) { $('creErr').textContent = 'Marca lo que paga.'; return; }
  if (!(imp > 0)) { $('creErr').textContent = 'Importe no válido.'; return; }
  $('creErr').textContent = '';
  const T = creK === 'T', fl = T ? (creFor.T || []) : (creFor.D || []);
  const efT = T ? fl.find(x => +x.t === 0 && !x.k) || fl.find(x => +x.t === 0 && !/targ|tarj|card|visa|dat[àa]f|tpv/i.test(x.d)) : {c: 0};   // la forma EFECTIU (5.95: mai la targeta)
  const formes = fl.filter(x => T ? x !== efT && +x.c !== 1 && (x.k || +x.t !== 0) : +x.c !== 0).map(x => ({c: +x.c, n: x.d}));   // les altres (sense crèdit)
  const crida = (tipo, importe, keys, efec, arr) => T ? apiPost('cred_cobrar', {cajero: cajero.c, tipo: tipo, importe: importe, efec: efec ? 1 : 0, arrod5: arr || 0, items: keys.map(k => JSON.parse(k))})
                                           : apiPost('cob_docs_cobrar', {cajero: cajero.c, cli: creCli.ext ? creCli.ext.c : 0, forma: tipo, importe: importe, arrod5: arr || 0, docs: keys});
  let fet = 0;   // 5.95: la part en efectiu ja gravada (si la resta falla i es torna a provar, no es cobra dos cops)
  const pendents = async () => {   // després de la part en efectiu, els marcats que encara deuen
    if (T) { const c = creCli, l = await api('cob_tiq', '&c=' + c.c + (c.nc !== undefined ? '&n=' + encodeURIComponent(c.nc) : '')) || [];
      const ks = new Set(l.map(x => JSON.stringify({z: x.z, d: x.d, y: x.y, f: x.f}))); return marc.filter(k => ks.has(k)); }
    const r = await api('cob_docs', '&cli=' + (creCli.ext ? creCli.ext.c : 0) + '&t=' + creK); const ks = new Set(((r && r.docs) || []).map(x => String(x.id))); return marc.filter(k => ks.has(String(k)));
  };
  abreCobro({lbl: 'COBRO ' + (T ? 'TIQUETS' : creK === 'A' ? 'ALBARANS' : 'FACTURES'), t: imp, sub: creCli.n, formes: formes, cd: 1, paga: async (forma, efe, _imp, extra) => {
    const cash = fet || (forma === null ? imp : Math.min(r2(efe || 0), imp)), rest = r2(imp - cash);
    if (forma === null && rest > 0) return 'Ja s\'han cobrat ' + es(fet) + ' € en efectiu: falten ' + es(rest) + ' €. Posa 0 i tria com es paga la resta.';
    if (cash > 0 && !fet) { if (!efT) return 'Aquesta botiga no té cap forma de cobrament EFECTIU (Gestió › TIPUS MOVIMENTS).';
      const j = await crida(+efT.c, cash, marc, 1, extra && extra.arrod5 ? r2(imp - baix5(imp)) : 0); if (!j || j.error) return (j && j.error) || 'Error'; fet = cash; }   // 4.54: amb el CashDro, a 5 cèntims a la baixa: el deute queda pagat sencer
    if (rest > 0) { const ks = cash > 0 ? await pendents() : marc;
      const j = await crida(forma, rest, ks); if (!j || j.error) return (cash > 0 ? 'Efectiu cobrat (' + es(cash) + ' €); la resta no: ' : '') + ((j && j.error) || 'Error'); }
    shut('mPay'); shut('mForma'); shut('mCre');
    toast('Cobrado ' + es(imp) + ' €' + (forma === null && efe > imp ? ' · canvi ' + es(r2(efe - imp)) + ' €' : ''), 5000);
    return '';
  }});
}
$('creTipos').onclick = e => {
  if (e.target.closest('#creCobrar') && creCli) creCobrar();
};
// Moviments: entradas y salidas de efectivo (cambio, pagos a proveedores, retiradas...)
let movTipo = null;
async function abreMov() {
  if (!cajero) { abreCajeros(true); return; }
  const j = await (await fetch('api.php?a=movs')).json();
  $('movCaja').textContent = j.caja.toLocaleString('es-ES', {minimumFractionDigits: 2}) + ' €';
  $('movTipos').style.display = ''; $('movForm').style.display = 'none';
  const sig = t => t == 1 ? '➖' : (t == 0 ? '➕' : '⚪');
  // 5.154 (22/12/2026, l'usuari: «cuando entramos en movimientos, has de hacer los iconos de cada cosa; y aparte un botón de cobros y pagos»)
  const ico = (d, s) => { const x = String(d || '').toLowerCase();
    return /targ|tarj|visa|dat[aà]f/.test(x) ? '💳' : /cashdro/.test(x) ? '🏧' : /canvi|cambio|fons|fondo/.test(x) ? '🪙' : /bizum/.test(x) ? '📱' : /prove|compra|pagam|pago/.test(x) ? '🚚'
      : /retir|recoll|recog|banc|ingr/.test(x) ? '🏦' : /cr[eè]dit|fiat|fiad/.test(x) ? '🧾' : /encàrr|encarr|encarg|compte|cuenta/.test(x) ? '📦' : /sou|n[oò]mina|treball|trabaj/.test(x) ? '👤' : s == 1 ? '📤' : s == 0 ? '📥' : '📝'; };
  $('movTipos').innerHTML = j.tipos.length ? '<div class="movtiles">' + j.tipos.map(t => `<button type="button" class="movtile s${t.t}" data-t="${t.c}" data-n="${esc(t.d)}" data-s="${t.t}" data-cli="${+t.cli ? 1 : 0}"><span class="ic">${ico(t.d, t.t)}</span><b>${esc(t.d)}</b><small>${t.t == 1 ? '− SORTIDA' : (t.t == 0 ? '+ ENTRADA' : 'NO MOU EFECTIU')}${+t.cli && t.t != 2 ? (t.t == 1 ? ' · proveïdor' : ' · client') : ''}</small></button>`).join('')
    + '<button type="button" class="movtile cob" id="movCob"><span class="ic">💶</span><b>COBROS</b><small>clients · tiquets · albarans</small></button>'
    + '<button type="button" class="movtile cob" id="movPag"><span class="ic">🚚</span><b>PAGAMENTS</b><small>proveïdors</small></button></div>'   // 5.155 (l'usuari: «cobros i pagaments son dos iconos»)
    : '<p class="err">No hi ha cap tipus de moviment per al botó. Posa-ho a Gestió &gt; TIPUS MOVIMENTS (casella «Sale en el botón Moviment»).</p>';
  $('movLista').innerHTML = j.movs.length ? '<table style="width:100%">' + j.movs.map(m => `<tr><td>${esc(m.h)}</td><td>${esc(m.d)}<br><small>${esc(m.n || '')}</small></td><td style="text-align:right;color:${m.t == 1 ? '#b00020' : (m.t == 0 ? '#1b7f2a' : '#666')}">${m.t == 1 ? '−' : (m.t == 0 ? '+' : '')}${Number(m.i).toFixed(2).replace('.', ',')}</td></tr>`).join('') + '</table>' : '<small>Ninguno todavía.</small>';
  open('mMov');
}
$('btnMov').onclick = abreMov;
// 25/11/2026: des de Funcions › MOVIMENTS s'arriba a caja.php?mov=1 → s'obren els Moviments quan la caixa ja està a punt
if (new URLSearchParams(location.search).has('mov')) {
  try { history.replaceState(null, '', location.pathname); } catch (e) {}
  setTimeout(() => { abreMov().catch(() => {}); }, 900);
}
// 2.93: client (cobrament) o proveïdor (pagament) del moviment, i els documents marcats
let movX = {s: null, cli: 0, prov: 0, docs: []};
$('movTipos').onclick = e => { if (e.target.closest('#movCob')) { shut('mMov'); abreCredit(); return; }   // 5.154: Cobros (TIQUETS / ALBARANS / FACTURES)
  if (e.target.closest('#movPag')) {   // 5.155: PAGAMENTS = el moviment de sortida que demana proveïdor
    const p = document.querySelector('#movTipos .movtile[data-s="1"][data-cli="1"]');
    if (p) p.click(); else $('movErr').textContent = 'Cap tipus de moviment de sortida demana proveïdor: marca «Demana client» en un de sortida a Gestió › TIPUS MOVIMENTS.';
    return; }
  const b = e.target.closest('[data-t]'); if (!b) return; movTipo = b.dataset.t; $('movTipTxt').textContent = (b.dataset.s == 1 ? 'SALIDA · ' : (b.dataset.s == 0 ? 'ENTRADA · ' : 'NEUTRE (no mou efectiu) · ')) + b.dataset.n; $('movImp').value = ''; $('movTxt').value = ''; $('movEnc').value = ''; $('movEncL').style.display = b.dataset.s == 1 ? '' : 'none'; $('movErr').textContent = ''; $('movTipos').style.display = 'none'; $('movForm').style.display = '';
  movX = {s: +b.dataset.s, cli: 0, prov: 0, docs: []}; $('movDocs').innerHTML = ''; $('movCliNom').textContent = '';
  const demana = b.dataset.cli == 1 && (b.dataset.s == 0 || b.dataset.s == 1);   // «Demana client»: entrada → client, sortida → proveïdor
  $('movCliB').style.display = demana ? '' : 'none'; $('movCliLbl').textContent = b.dataset.s == 1 ? 'Buscar proveedor' : 'Buscar cliente';
  if (demana) setTimeout(() => $('movCliBtn').click(), 80); else setTimeout(() => $('movImp').focus(), 50); };
$('movCliBtn').onclick = () => {
  const esCli = movX.s !== 1;
  cliPerMov = async c => {
    const cod = c.ext ? c.ext.c : 0; if (!cod) return;
    $('movCliNom').textContent = c.n + ' (' + (esCli ? 'cliente' : 'proveedor') + ' #' + cod + ')'; $('movDocs').innerHTML = '';
    movX.nom = c.n; movDesc();   // 2.94: la descripció es posa sola (COB./PAG. + nom; amb documents, els números)
    if (!esCli) {   // 5.156 (l'usuari: «pagaments pide el proveedor; si hay albarán se paga, si no hay no se paga»)
      movX.prov = cod; movX.cli = 0; movX.docs = []; movDesc();
      const r = await api('mov_pend', '&prov=' + cod); const ds = (r && r.docs) || [];
      $('movDocs').innerHTML = ds.length ? '<p style="margin:6px 0 2px"><b>Albarans pendents de pagar</b> · marca el que pagues:</p>' + ds.map(d => `<label class="mrow" style="display:flex;gap:10px;align-items:center;font-size:17px;padding:8px;margin:3px 0"><input type="checkbox" class="movdoc" value="${esc(d.id)}" data-p="${d.pen}" data-r="${esc(d.ref)}" style="width:26px;height:26px"> <b>${esc(d.ref)}</b> <span class="mut">${esc((d.fec || '').split('-').reverse().join('/'))}</span><span style="margin-left:auto">${es(d.pen)} €</span></label>`).join('')
        : '<p class="err" style="font-size:20px;font-weight:700">Aquest proveïdor no té cap albarà pendent: no es pot pagar.</p>';
      return; }
    movX.cli = cod; movX.prov = 0; movX.docs = [];
    const r = await api('mov_pend', '&cli=' + cod); const ds = (r && r.docs) || [];
    $('movDocs').innerHTML = ds.length ? '<p style="margin:6px 0 2px"><b>Pendiente de cobro</b> · marca lo que paga:</p>' + ds.map(d => `<label class="mrow" style="display:flex;gap:10px;align-items:center;font-size:17px;padding:8px;margin:3px 0"><input type="checkbox" class="movdoc" value="${esc(d.id)}" data-p="${d.pen}" data-r="${esc(d.ref)}" style="width:26px;height:26px"> <b>${esc(d.ref)}</b> <span class="mut">${esc((d.fec || '').split('-').reverse().join('/'))}</span><span style="margin-left:auto">${es(d.pen)} €</span></label>`).join('')
      : '<p class="mut">Sin albaranes ni facturas pendientes: solo se apunta el nombre.</p>';
  };
  cliAbre(esCli ? 'Cliente (cobro)' : 'Proveedor (pago)', esCli ? 'F' : 'P');
};
$('movDocs').onchange = () => {   // marcar documents: l'import és el que en falta (es pot canviar: es cobren primer els més antics)
  const m = [...document.querySelectorAll('.movdoc:checked')]; movX.docs = m.map(x => x.value);
  $('movImp').value = m.length ? String(r2(m.reduce((s, x) => s + (+x.dataset.p || 0), 0))).replace('.', ',') : '';
  movDesc();
};
// 2.94 (l'usuari): descripció = COB. + números dels albarans/factures marcats + nom (cobraments) · PAG. + nom (pagaments); 30 caràcters
function movDesc() {
  if (!movX.nom) return;
  const refs = [...document.querySelectorAll('.movdoc:checked')].map(x => x.dataset.r.replace(/^ALB /, '').replace(/^FRA /, 'F'));   // albarà: «A-12» (sèrie-número) · factura: «F» + clau
  const pre = movX.s === 1 ? 'PAG. ' : 'COB. ', mig = refs.length ? refs.join(' ') + ' · ' : '';
  $('movTxt').value = (pre + mig + movX.nom).slice(0, 30);
}
$('movKeys').onclick = e => { const b = e.target.closest('[data-k]'); if (!b) return; const i = $('movImp'), k = b.dataset.k;   // teclat numèric de l'import
  if (k === 'bs') i.value = i.value.slice(0, -1); else if (k === ',') { if (!i.value.includes(',')) i.value = (i.value || '0') + ','; } else if (!/,\d\d$/.test(i.value)) i.value += k; };
$('movAtras').onclick = () => { $('movTipos').style.display = ''; $('movForm').style.display = 'none'; };
$('movOk').onclick = async () => {
  const j = await (await fetch('api.php?a=mover', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({cajero: cajero.c, tipo: movTipo, importe: parseFloat($('movImp').value.replace(',', '.')), texto: $('movTxt').value, enc: $('movEnc').value.trim() || null, cli: movX.cli || null, prov: movX.prov || null, docs: movX.docs})})).json().catch(() => ({error: 'Error de red'}));
  if (j.error) { $('movErr').textContent = j.error; return; }
  shut('mMov'); toast('Movimiento grabado. En caja: ' + j.caja.toLocaleString('es-ES', {minimumFractionDigits: 2}) + ' €');
};
$('presCerrar').onclick = () => { shut('mPres'); if (!cajero) abreCajeros(true); };
$('presList').onclick = e => {
  const b = e.target.closest('[data-c]'); if (!b) return;
  const c = D.cajeros.find(x => x.c === +b.dataset.c), hora = new Date().toLocaleTimeString('es-ES', {hour: '2-digit', minute: '2-digit'});
  ficha = c; fichaDesp = null; $('funTit').textContent = (c.a ? 'SALIDA' : 'ENTRADA') + ' · ' + hora; $('funQui').textContent = c.n;
  $('funIn').value = ''; $('funErr').textContent = '';
  open('mFun');                                                // contrasenya sempre (4 a 8 xifres), també en PROVES setTimeout(() => $('funIn').focus(), 50);
};
let ficha = null;
async function confirmaFichaje() {
  if (!ficha) return;
  const j = await (await fetch('api.php?a=fichar', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({cajero: ficha.c, clave: $('funIn').value})})).json().catch(() => ({error: 'Error de red'}));
  if (j.error) { open('mFun'); $('funErr').textContent = '⚠️ ' + j.error; $('funIn').value = ''; $('funIn').focus(); return; }   // clave equivocada: aviso y cuadro vacío
  const c = ficha; ficha = null;
  shut('mFun'); shut('mPres');
  try { const r = await fetch('api.php?a=presencia'); if (r.ok) D.cajeros = await r.json(); } catch (e) {}
  if (fichaDesp) { const f = fichaDesp; fichaDesp = null; toast('Salida de ' + j.nombre + ' a las ' + j.hora); f(); return; }   // qui plega: ha fitxat la sortida i continua sortint
  if (j.accion === 'entrada') { cajero = D.cajeros.find(x => x.c === c.c); sessionStorage.setItem('tpv_cajero', cajero.c); $('cajNom').textContent = cajero.n; shut('mCaj'); toast('Entrada de ' + j.nombre + ' a las ' + j.hora); miraMissatges(true); }
  else { if (cajero && cajero.c === c.c) { cajero = null; sessionStorage.removeItem('tpv_cajero'); $('cajNom').textContent = '—'; } toast('Salida de ' + j.nombre + ' a las ' + j.hora); if (!cajero) abreCajeros(true); }
}
$('funKeys').onclick = e => {               // teclado numérico en pantalla para el código
  const b = e.target.closest('[data-k]'); if (!b) return; const k = b.dataset.k, f = $('funIn');
  if (k === 'ok') confirmaFichaje(); else if (k === 'del') f.value = f.value.slice(0, -1); else f.value += k;
  f.focus({preventScroll: true});
};
$('funIn').onkeydown = e => { if (e.key === 'Enter') confirmaFichaje(); };
$('cajList').onclick = e => { const b = e.target.closest('[data-c]'); if (!b) return; cajero = D.cajeros.find(c => c.c === +b.dataset.c); sessionStorage.setItem('tpv_cajero', cajero.c); $('cajNom').textContent = cajero.n; shut('mCaj'); miraMissatges(true); };
// Funciones: pide el código de la dependienta (si no tiene código entra directo)
async function entraFunciones(clave) {
  const r = await fetch('api.php?a=funciones', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({cajero: cajero.c, clave, csrf: CSRF})});
  return r.json().catch(() => ({error: 'Error de red'}));
}
$('btnFun').onclick = async () => {
  if (!cajero) { abreCajeros(true); return; }
  const j = await entraFunciones('');
  if (j.ok) { location.href = 'funciones.php'; return; }
  await avis(j.error || 'No se pudo abrir Funciones.'); return;
  $('funQui').textContent = cajero.n; $('funIn').value = ''; $('funErr').textContent = ''; open('mFun'); setTimeout(() => $('funIn').focus(), 50);
};
$('btnTar').onclick = () => { $('tarList').innerHTML = D.tarifas.map(t => `<button type="button" class="mrow ${t.c === tarifa ? 'on' : ''}" data-t="${t.c}">${esc(t.d)}</button>`).join(''); open('mTar'); };
let tarPend = 0;   // tarifa triada que demana client (fitxa Botiga de l'Oficina, «Demanar Client»): es manté en posar el client
// 5.50 (15/12/2026, l'usuari: «si la tarifa pide, no pide cliente o trabajador cuando se cambia la tarifa»): «Demanar Client» / «Demanar Trab.»,
// en triar la tarifa i, si es tanca sense triar ningú, una altra vegada en prémer TOTAL. El treballador va al tiquet com a client extern d'origen 'T' (tpw_tic_cliext).
const cliEsTreb = () => !!(cli && cli.ext && cli.ext.o === 'T');
function tarFalta(canvi) {   // la tarifa que encara demana algú (null = res a demanar). Sense connexió no es demana (no es pot buscar ni desar)
  const t = D.tarifas.find(x => x.c === tarifa); if (!t || senseXarxa || !(t.cli || t.tra)) return null;
  if (cli && (!canvi || (t.cli && t.tra) || (t.tra ? cliEsTreb() : !cliEsTreb()))) return null;
  return t;
}
async function tarDemana(t) {
  tarPend = t.c; cliCobro = null;
  if (t.tra && (!t.cli || await siNo('¿Es para un trabajador? (No = cliente)'))) {
    let l = null; try { l = await api('treb_tots', ''); } catch (e) {}
    treAbre('treCli', Array.isArray(l) && l.length ? l : D.cajeros);
  } else cliAbre('Client');
}
$('treCli').onclick = e => { const b = e.target.closest('[data-c]'); if (!b) return; const w = treFont.find(x => +x.c === +b.dataset.c); if (w) { setCli({c: 0, n: w.n, ext: {o: 'T', c: +w.c}}); repreua(); visorTicket(); } };
$('tarList').onclick = e => { const b = e.target.closest('[data-t]'); if (!b) return; tarifa = +b.dataset.t; tarPend = 0; shut('mTar');
  const t = D.tarifas.find(x => x.c === tarifa); if (cliEsTreb() && !(t && t.tra)) cli = null;   // la tarifa nova ja no és de treballador
  pintaTarifa(); visorTicket(); const f = tarFalta(true); if (f) tarDemana(f); else if (tarDem(tarifa) || repreuaCal()) repreua(); };   // visorTicket: amb «No ensenyar al visor», el que ja hi havia marcat s'amaga a l'instant
// 5.51 (15/12/2026, l'usuari: «al poner trabajador ha de cambiar al precio de la tarifa, y cuando sale del ticket volver siempre a la tarifa
// inicial que tenga la tienda» · «la primera»): la inicial = la primera de la fitxa Botiga (si aquesta demana client o treballador, la primera que no en demani)
function tarIni() { const t = D.tarifas.find(x => !x.cli && !x.tra) || D.tarifas[0]; return t ? t.c : 1; }
const tarDem = c => { const t = D.tarifas.find(x => x.c === c); return !!(t && (t.cli || t.tra)); };
// Les línies ja marcades passen al preu de la tarifa del tiquet. No es toquen: preu escrit a mà, preu lliure, els de dins d'un compost (0 €),
// els botons amb tarifa pròpia (tb), ni els encàrrecs i plantilles (preu pactat)
function repreua() {
  if (encRef || planRef || fitRef) return; let n = 0;
  for (const l of lines) {
    const A = D.arts[l.art]; if (l.tar === tarifa || l.pk || l.tb || !A || A[2]) continue;
    if (l.man && Math.abs((precioArt(l.art, l.tar) ?? -1) - l.pre) > 0.0001) continue;   // man: a mà, o un tiquet aparcat que es recupera (amb el preu de tarifa)
    const p = precioArt(l.art, tarifa); if (p === null) continue;
    l.pre = p; l.tar = tarifa; n++;
  }
  if (n) { pintaTicket(); toast('Precios cambiados a la tarifa ' + ((D.tarifas.find(x => x.c === tarifa) || {}).d || tarifa), 3000); }
}
const repreuaCal = () => lines.some(l => !l.tb && l.tar !== tarifa && tarDem(l.tar));   // línies amb preu de treballador / client que ja no toca
function albModo() { return !!(typeof cli !== 'undefined' && cli && cli.ext && cli.ext.o === 'F'); }   // 5.135: client de facturació → el tiquet és un ALBARÀ (rètol ALBARANS)
function setCli(c) { cli = c; if (c && tarPend) tarifa = tarPend; else if (c) tarifa = D.tarifas.some(t => t.c === c.t) ? c.t : tarIni(); else tarifa = tarIni(); tarPend = 0; pintaTarifa(); }
// 5.134 (l'usuari: «cambio de estrategia; lo que hemos preparado para clientes ya lo puedes anular»): fora la pregunta de 5.133, com abans
$('btnCli').onclick = () => { cliCobro = null; cliAbre('Client'); };
$('cliNo').onclick = () => { if (cliPerMov) { cliPerMov = null; shut('mCli'); return; }   // 2.93: des de Moviments, només es tanca
  setCli(null); shut('mCli'); if (!cliCobro && repreuaCal()) repreua(); if (cliCobro) { cliCobro = null; open('mForma'); $('formErr').textContent = 'Sense client no es pot fiar: tria un altre cobrament.'; } };
let tm, cliL = [], cliOrig = 'B';   // 2.79: on es busca (B aquesta botiga, A altres botigues, F facturació)
const cliRef = c => c.ext ? (c.ext.o === 'T' ? 'treb. #' : c.ext.o === 'F' ? 'fact. #' : (c.ext.o === 'P' ? 'prov. #' : 'tda. ' + c.ext.tie + ' · #')) + c.ext.c : '#' + c.c;
let cliPerMov = null;   // 2.93: la cerca de clients, oberta des de Moviments (client de facturació o proveïdor): en triar-ne un, es crida això
// 3.01 (l'usuari): des de Cobros, sense res escrit, surten tots els clients que DEUEN (amb el saldo): es toca i passa a cobrar
let cliDeu = null;
let cliFac = null;   // 5.90: els clients de facturació, a Cobros › ALBARANS
function cliPintaFac() {
  cliL = []; $('cliRes').innerHTML = cliFac && cliFac.length
    ? '<div class="cliG">' + cliFac.map(c => `<button type="button" class="cliT" data-c="${esc(JSON.stringify(c))}"><b>${esc(c.n)}</b><small>(${esc(cliRef(c))})${c.tel ? ' · ' + esc(c.tel) : ''}</small></button>`).join('') + '</div>'
    : '<p class="mut">No hay ningún cliente de facturación en la Oficina. Escribe el nombre, el teléfono o el código.</p>';
}
// 5.19 (l'usuari: «podrían salir los créditos en iconos, como las esperas de cafetería, cuatro por línea?»): fitxes, 4 per fila
const deuFitxes = l => '<div class="deuG">' + l.map(c => `<button type="button" class="mrow deuF" data-c="${esc(JSON.stringify(c))}"><b class="dn">${esc(c.n)}</b><small>(${esc(cliRef(c))}) · ${c.k} doc.</small><b class="ds">${es(c.s)} €</b></button>`).join('') + '</div>';
function cliPintaDeu() {
  cliL = cliDeu || [];
  $('cliRes').innerHTML = cliL.length ? '<p class="mut" style="margin:2px 0 6px">Clients amb saldo pendent (toca\'n un) o escriu el telèfon o el codi:</p>'
      + deuFitxes(cliL)   // 5.06 (l'usuari): els noms en negre i negreta, que no es veien
    : '<p class="mut">Ningú no té res pendent. Escriu el telèfon o el codi i prem ENTER.</p>';
}
// 5.85 (19/12/2026, l'usuari: «en caixa han de salir a la primera los suyos»): en obrir la cerca, sense escriure res, surten els clients d'aquesta botiga.
// cliL es queda buida: ENTER sense res escrit no n'ha de triar cap
async function cliSeus() {
  const n = cliObert, r = await api('clientes', '&tots=1'); if (!Array.isArray(r) || !r.length || n !== cliObert || $('cliQ').value.trim() || cliOrig !== 'B' || cliDeu || cliPerMov) return;
  $('cliRes').innerHTML = '<div class="cliG">' + r.slice(0, 400).map(c => `<button type="button" class="cliT" data-c="${esc(JSON.stringify({...c, t: c.t || 1}))}"><b>${esc(c.n)}</b><small>(${esc(cliRef(c))})${c.tel ? ' · ' + esc(c.tel) : ''}</small></button>`).join('') + '</div>'
    + (r.length > 400 ? '<p class="mut">+ ' + (r.length - 400) + ' · 🔍</p>' : '');
}
async function cliBusca() {
  const q = $('cliQ').value.trim(); if (!q) { if (cliDeu) { cliPintaDeu(); return; } if (cliFac) { cliPintaFac(); return; }
  }
  // 5.18 (l'usuari: «ahora se pierde y no encuentra nada»): a Cobros es busca primer entre els que deuen (nom, telèfon, codi, DNI), a l'instant
  if (q && cliDeu && cliDeu.length) {
    const nt = s => String(s == null ? '' : s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const pa = nt(q).split(/\s+/).filter(Boolean);
    const tr = cliDeu.filter(c => { const t = nt([c.n, c.c, c.t, c.tel, String(c.tel || '').replace(/\D/g, ''), c.dni, c.ext ? c.ext.c : '', cliRef(c)].join(' ')); return pa.every(p => t.includes(p)); });
    if (tr.length) { cliL = tr; $('cliRes').innerHTML = deuFitxes(tr); return; }
  }
  if (!q) { cliL = []; $('cliRes').innerHTML = '<p class="mut">Escriu el telèfon o el codi i prem ENTER, o toca 🔍 per buscar pel nom.</p>'; if (cliOrig === 'B' && !cliNumPrimer && !cliPerMov) cliSeus(); return; }
  const o = cliOrig, r = await api('clientes', '&o=' + o + (cliAlbBot && o === 'F' ? '&cob=A' : '') + '&q=' + encodeURIComponent(q));   // 5.138: CLIENT D'ALBARÀ = només els d'aquesta botiga (Població de repartiment) if (!r || $('cliQ').value.trim() !== q || o !== cliOrig) return; cliL = r;
  // 3.01 (l'usuari): amb el teclat numèric (codi o telèfon), es diu de seguida si el client existeix; ENTER hi passa
  let diu = '';
  if (cliNumPrimer && !$('mCli').classList.contains('tec') && /^\d+$/.test(q)) {
    const ex = r.find(x => String(x.ext ? x.ext.c : x.c) === q) || (r.length === 1 ? r[0] : null);
    diu = ex ? `<p style="font-size:20px;color:#1b7f2a;margin:4px 0">✔ <b>${esc(ex.n)}</b> <small>(${esc(cliRef(ex))})</small> · prem ENTER</p>`
             : `<p style="font-size:18px;color:#b00020;margin:4px 0">✖ No existeix cap client amb ${esc(q)} · ENTER: buscar pel nom (teclat sencer)</p>`;
  }
  // 5.58.6 (l'usuari): els clients en icones, 4 per fila
  $('cliRes').innerHTML = diu + (r.length ? '<div class="cliG">' + r.map(c => `<button type="button" class="cliT" data-c="${esc(JSON.stringify(c))}"><b>${esc(c.n)}</b><small>(${esc(cliRef(c))})${c.tel ? ' · ' + esc(c.tel) : ''}</small></button>`).join('') + '</div>' : (diu ? '' : '<p class="mut">Sin resultados</p>'));
}
$('cliOrig').onclick = e => { const b = e.target.closest('[data-o]'); if (!b) return; cliOrig = b.dataset.o;
  $('cliOrig').querySelectorAll('[data-o]').forEach(x => x.classList.toggle('on', x === b)); cliBusca(); $('cliQ').focus(); };
$('cliQ').oninput = () => { clearTimeout(tm); tm = setTimeout(cliBusca, 250); };
// ENTER: el client amb aquest codi exacte (o l'únic que surt)
async function cliEnter() {
  clearTimeout(tm); await cliBusca(); const q = $('cliQ').value.trim();
  const c = cliL.find(x => String(x.ext ? x.ext.c : x.c) === q) || (cliL.length === 1 ? cliL[0] : null);
  if (c) { cliTria(c); return; }
  // 3.01 (l'usuari): si no existeix, s'obre el teclat sencer per buscar-lo pel nom
  if (cliNumPrimer && !$('mCli').classList.contains('tec')) { $('cliQ').value = ''; cliModo(true); $('cliRes').innerHTML = '<p class="mut">Escriu el nom del client.</p>'; }
}
$('cliF').onsubmit = e => { e.preventDefault(); cliEnter(); };   // ENTER (teclat físic o el de pantalla)
$('cliNum').onclick = e => {
  const b = e.target.closest('[data-k]'); if (!b) return; const k = b.dataset.k, i = $('cliQ');
  if (k === 'ok') { cliEnter(); return; }
  i.value = k === 'bs' ? i.value.slice(0, -1) : i.value + k; i.dispatchEvent(new Event('input'));
};
// Lupa: teclat sencer per buscar pel nom (i torna al numèric)
function cliModo(tec) {
  $('mCli').classList.toggle('tec', tec); $('cliTec').style.display = tec ? '' : 'none'; $('cliLupa').classList.toggle('on', tec);
  $('cliQ').placeholder = tec ? 'Nom, telèfon o DNI del client' : 'Telèfon, codi o DNI del client';   // 3.47: també DNI
  $('cliQ').focus();
}
$('cliLupa').onclick = () => cliModo(!$('mCli').classList.contains('tec'));
// 3.74 (30/11/2026, l'usuari: «en TPV, en todas las pantallas de búsqueda, si te pones en el código no sale el teclado para buscar»):
// tocar la casella de buscar obre el teclat sencer (com la lupa); també a articles (busQ)
$('cliQ').addEventListener('pointerdown', () => { if (!$('mCli').classList.contains('tec')) setTimeout(() => cliModo(true), 0); });
$('cliTecB').onclick = () => cliModo(true);   // 3.01: «Teclado Activar»
// 5.18: a Cobros, cada tecla del teclat de baix escriu SEMPRE a la casella del client (abans podia anar a una altra casella i «es perdia»)
$('cliTec').addEventListener('pointerdown', () => { if ($('mCli').classList.contains('cobk') && document.activeElement !== $('cliQ')) $('cliQ').focus({preventScroll: true}); }, true);
let cliObert = 0;
let cliNumPrimer = false;   // 3.01: Cobros: primer el teclat numèric; diu si existeix; si no, teclat sencer
let cliAlbBot = false;   // 5.138: oberta des d'Encàrrec nou › CLIENT D'ALBARÀ
let cliDespres = null;   // 5.140
function cliAbre(tit, forca, num) { cliAlbBot = false; cliDespres = null;   // forca (2.93): 'F' clients de facturació o 'P' proveïdors, sense les pestanyes (des de Moviments) · num (3.01): primer el numèric
  cliNumPrimer = !!num; if (!num) cliDeu = null; cliFac = null; cliObert = Date.now(); $('mCli').classList.toggle('cobk', !!num);   // 5.18: Cobros, teclat fix a baix
  document.querySelector('#mCli h2').textContent = tit; $('cliQ').value = ''; cliL = []; if (!forca) cliPerMov = null;
  cliOrig = forca || 'B'; $('cliOrig').querySelectorAll('[data-o]').forEach(x => x.classList.toggle('on', x.dataset.o === cliOrig));   // cada vegada comença per aquesta botiga
  $('cliOrig').style.display = cliCobro || forca ? 'none' : 'flex';   // per fiar només serveixen els d'aquesta botiga
  $('cliRes').innerHTML = '<p class="mut">Escriu el telèfon o el codi i prem ENTER, o toca 🔍 per buscar pel nom.</p>'; if (!forca && !num) cliSeus();
  $('cliVar').style.display = cliCobro ? '' : 'none';            // només per fiar: client VARIS (nom + telèfon), si no el tenim fitxat
  cliTots = null; cliVista('T'); $('cliVis').style.display = forca ? 'none' : 'flex';   // 3.46: sempre comença per teclat
  open('mCli'); setTimeout(() => cliModo(!!forca && !num), 50);   // 2.97 (l'usuari): des de Moviments s'obre ja amb el TECLAT sencer (per escriure el nom) · 3.01: Cobros, el numèric
}
// FIAR a algú que no és client: es demanen el nom i el telèfon (9 xifres) i es crea un client VARIS.
// Quan ja no li queda cap crèdit per cobrar, deixa de sortir a la cerca de clients (el servidor li posa la data de baixa).
$('cliVar').onclick = async () => {
  let q = $('cliQ').value.trim();
  const nom = await demana('CLIENT VARIS · NOM', /\D/.test(q) ? q : '', 'text', 30); if (nom === null || !nom.trim()) return;
  let tel = await demana('CLIENT VARIS · TELÈFON (9 xifres)', /^\d{9}$/.test(q) ? q : '', 'num', 9); if (tel === null) return;
  tel = tel.replace(/\D/g, ''); if (tel.length !== 9) { await avis('El telèfon ha de tenir 9 xifres.'); return; }
  const j = await apiPost('cli_varis', {nom: nom.trim(), tel}); if (j.error) { await avis(j.error); return; }
  if (j.existia) toast('Ja hi havia ' + j.cli.n + ' amb aquest telèfon: es fa servir aquesta fitxa');
  cliTria(j.cli);
};
$('cliRes').onclick = e => {
  if (Date.now() - cliObert < 600) return;   // 5.07 (l'usuari: «entra el primero o el último que he visto»): el mateix toc que obre la cerca no tria cap client
  const b = e.target.closest('[data-c]'); if (b) cliTria(JSON.parse(b.dataset.c));
};
// 3.46 (l'usuari: «una pantalla de búsqueda, con tres iconos: por lista, por iconos o por teclado»): tots els clients d'aquesta botiga,
// amb les lletres A-Z a dalt per anar de pressa; un toc tria el client (com la cerca)
let cliTots = null, cliVis = 'T', cliLletra = '';
function cliVista(v) {
  cliVis = v; $('mCli').classList.toggle('vis', v !== 'T');
  $('cliVis').querySelectorAll('[data-v]').forEach(x => x.classList.toggle('on', x.dataset.v === v));
  if (v === 'T') { setTimeout(() => $('cliQ').focus(), 30); return; }
  if (cliTots) { cliPintaTots(); return; }
  $('cliTotRes').className = ''; $('cliTotRes').innerHTML = '<p class="mut">Carregant els clients…</p>';
  api('clientes', '&o=B&tots=1').then(r => { cliTots = r || []; if (cliVis !== 'T') cliPintaTots(); });
}
function cliPintaTots() {
  const l0 = c => (c.n || '').normalize('NFD').replace(/[̀-ͯ]/g, '').charAt(0).toUpperCase();
  const lls = [...new Set(cliTots.map(l0).filter(x => /[A-Z0-9]/.test(x)))].sort();
  if (cliLletra && !lls.includes(cliLletra)) cliLletra = '';
  $('cliLet').innerHTML = `<button type="button" data-l=""${cliLletra ? '' : ' class="on"'}>Tots</button>` + lls.map(x => `<button type="button" data-l="${x}"${x === cliLletra ? ' class="on"' : ''}>${x}</button>`).join('');
  const l = cliLletra ? cliTots.filter(c => l0(c) === cliLletra) : cliTots, R = $('cliTotRes');
  if (!l.length) { R.className = ''; R.innerHTML = '<p class="mut">Aquesta botiga no té clients.</p>'; return; }
  R.className = cliVis === 'I' ? 'ico' : '';
  R.innerHTML = cliVis === 'I'
    ? l.map(c => `<button type="button" data-c="${esc(JSON.stringify(c))}">${esc(c.n)}<small>#${c.c}${c.tel ? ' · ' + esc(c.tel) : ''}</small></button>`).join('')
    : l.map(c => `<button type="button" class="mrow" data-c="${esc(JSON.stringify(c))}"><b style="display:inline-block;min-width:4.5em">#${c.c}</b> ${esc(c.n)}<small style="float:right">${esc(c.tel || '')}${c.pob ? ' · ' + esc(c.pob) : ''}</small></button>`).join('');
}
$('cliVis').onclick = e => { const b = e.target.closest('[data-v]'); if (b) cliVista(b.dataset.v); };
$('cliLet').onclick = e => { const b = e.target.closest('[data-l]'); if (!b) return; cliLletra = b.dataset.l; cliPintaTots(); $('cliTotRes').scrollTop = 0; };
$('cliTotRes').onclick = e => { const b = e.target.closest('[data-c]'); if (b) cliTria(JSON.parse(b.dataset.c)); };
function cliTria(c) {
  if (cliPerMov) { const cb = cliPerMov; cliPerMov = null; shut('mCli'); cb(c); return; }   // 2.93: era per a un moviment
  if (c.ext && cliCobro) { avis('Para fiar hace falta un cliente de ESTA tienda (los de otras tiendas o de facturación solo van en el ticket).'); return; }
  const pend = tarPend; setCli(c); shut('mCli'); pintaTicket();
  if (cliDespres) { const cb = cliDespres; cliDespres = null; cb(c); return; }   // 5.140: encàrrec nou, el client es tria al principi if (!cliCobro && (pend || repreuaCal())) repreua(); visorTicket();   // 5.50: la tarifa del client pot ser de les que no s'ensenyen
  if (cliCobro) { const o = cliCobro; cliCobro = null; formSel = o; open('mForma'); pregunta(); }   // venia del cobrament: ara ja es pot fiar
}
// ---------- BUSCAR ARTICLE: com el de clients, i cada resultat diu on és el seu botó (PANADERIA / BARRES / BARRA 200) ----------
const BUS_AJ = '<p class="mut">Escriu el codi i prem ENTER, o toca 🔍 per buscar pel nom.</p>';
const txtBoto = r => [r[6], r[7], r[8]].filter(Boolean).join(' ').trim();
// Camí d'un botó: el grup (pantalla C) i, si és d'una subpantalla (A), el botó que hi porta
function camiBoto(r, vist = new Set()) {
  const [tip, cai, n] = r, pag = +n > 1 ? ' (pàg. ' + n + ')' : '';
  if (tip === 'C') { const g = D.grupos.find(x => String(x.c) === String(cai)); return [(g ? g.d : 'Grup ' + cai) + pag]; }
  const k = tip + '|' + cai; if (vist.has(k)) return ['?']; vist.add(k);
  const pare = D.conf.find(x => x[5] && String(x[5]) === String(cai));   // el botó que obre aquesta subpantalla
  return pare ? [...camiBoto(pare, vist), (txtBoto(pare) || 'Subpantalla ' + cai) + pag] : ['Subpantalla ' + cai + pag];
}
function onEsArt(art) {   // tots els botons de la pantalla que posen aquest article
  return D.conf.filter(r => r[4] && +r[4] === +art).map(r => [...camiBoto(r), txtBoto(r) || D.arts[art][0]].join(' / '));
}
function busBusca() {
  const s = $('busQ').value.trim().toLowerCase(); if (!s) { $('busRes').innerHTML = BUS_AJ; return; }
  if (s.length < 2 && !/^\d+$/.test(s)) { $('busRes').innerHTML = ''; return; }
  const out = D.arts[s] ? [[s, D.arts[s]]] : [];                     // el codi exacte, el primer
  for (const [c, A] of Object.entries(D.arts)) { if (c !== s && (A[0].toLowerCase().includes(s) || (/^\d+$/.test(s) && c.startsWith(s)))) { out.push([c, A]); if (out.length >= 30) break; } }
  $('busRes').innerHTML = out.map(([c, A]) => {
    const p = precioArt(+c, tarifa), on = onEsArt(c);
    return `<button type="button" class="mrow" data-a="${c}">${esc(A[0])} <small>#${c}${p ? ' · ' + es(p) + ' €' : ''}</small>`
      + `<br><small class="cami">${on.length ? on.map(esc).join('<br>') : 'Sense botó a la pantalla'}</small></button>`;
  }).join('') || '<p class="mut">Sense resultats</p>';
}
function busModo(tec) {
  $('mBus').classList.toggle('tec', tec); $('mBus').querySelector('.tecw').style.display = tec ? '' : 'none'; $('busLupa').classList.toggle('on', tec);
  $('busQ').placeholder = tec ? "Nom o codi de l'article" : "Codi de l'article"; $('busQ').focus();
}
const obreBus = () => { $('busQ').value = ''; $('busRes').innerHTML = BUS_AJ; open('mBus'); setTimeout(() => busModo(false), 50); };
// 4.33: sense botó a dalt; F2 busca, com a l'Oficina
document.addEventListener('keydown', e => { if (e.key === 'F2' && !document.querySelector('.modal.on')) { e.preventDefault(); obreBus(); } });
$('busQ').oninput = busBusca;
$('busLupa').onclick = () => busModo(!$('mBus').classList.contains('tec'));
$('busQ').addEventListener('pointerdown', () => { if (!$('mBus').classList.contains('tec')) setTimeout(() => busModo(true), 0); });   // 3.74: tocar la casella = teclat sencer
$('busNum').onclick = e => {
  const b = e.target.closest('[data-k]'); if (!b) return; const k = b.dataset.k, i = $('busQ');
  if (k === 'ok') { $('busF').requestSubmit(); return; }
  i.value = k === 'bs' ? i.value.slice(0, -1) : i.value + k; busBusca();
};
$('busF').onsubmit = e => {   // ENTER: l'article amb aquest codi exacte (o l'únic que surt)
  e.preventDefault(); busBusca(); const l = $('busRes').querySelectorAll('[data-a]'), s = $('busQ').value.trim();
  const b = [...l].find(x => x.dataset.a === s) || (l.length === 1 ? l[0] : null); if (b) b.click();
};
$('busRes').onclick = e => { const b = e.target.closest('[data-a]'); if (!b) return; shut('mBus'); tocaArt(+b.dataset.a, 0); };

// ---------- cobro ----------
$('btnTotal').onclick = () => { if (fitRef) { fitDesa(); return; }   // 5.86: fitxa de regularitzar
  if (planRef) { abrePlanForm(); return; }                    // plantilla: el TOTAL obre la fitxa del dia (també buit, per esborrar-lo)
  if (!lines.length && encModo()) { encNou = null; encRef = null; pintaTicket(); pintaTarifa(); abreEnc(); return; }   // 5.120 (l'usuari: «de encargo se sale haciendo el total de caja, aunque esté en 00» · «el total en modo encargo va a encargos»): encàrrec buit + TOTAL = surt del mode i torna a la pantalla d'Encàrrecs
  // 5.144 (22/12/2026, l'usuari: «en albarans, con el cero al TOTAL tendría de salir; se ha quedado bloqueado y la dependienta no puede salir»):
  //   ALBARANS sense línies o a zero + TOTAL = surt del mode albarà (fora client i línies), sense desar res
  if (albModo() && (!lines.length || Math.abs(total()) < 0.005)) { netejaTicket(); toast('Albarà anul·lat: no s\'ha desat res.'); return; }
  if (encModo() && lines.length && Math.abs(total()) < 0.005) { encNou = null; encRef = null; netejaTicket(); pintaTarifa(); abreEnc(); return; }   // 5.144: encàrrec a zero = surt, com buit
  if (!lines.length) return;
  cliCobro = null;
  if (encRef && encRef.mod && encRef.efe > 0 && total() < encRef.efe - 0.004) { toast('El total (' + es(total()) + ' €) no pot ser menor que el que ja s\'ha donat a compte (' + es(encRef.efe) + ' €).'); return; }
  if (encModo()) { if (!cajero) { abreCajeros(true); return; } abreEncForm(); return; }   // encàrrec: el TOTAL obre la fitxa en lloc del cobrament
  if (feTria()) return;   // 4.37: falta dir on es prepara
  if (!encRef) { const f = tarFalta(false); if (f) { toast('Esta tarifa pide ' + (f.tra ? (f.cli ? 'cliente o trabajador' : 'trabajador') : 'cliente') + ': elígelo y vuelve a pulsar TOTAL', 5000); tarDemana(f); return; } }   // 5.50
  const t = aPagar();
  if (cli && cli.ext && cli.ext.o === 'F') { if (!cajero) { abreCajeros(true); return; } albaraClient(); return; }   // 2.80: client de facturació → ALBARÀ
  if (t < 0) { if (!cajero) { abreCajeros(true); return; } abreDev(); return; }   // tiquet en negatiu: devolució amb moviment de sortida
  abreCobro({t, lbl: 'TOTAL TICKET', sub: encRef && encRef.efe > 0 ? 'Total ' + es(total()) + ' − a compte ' + es(encRef.efe) : '', paga: cobraTicket});
  if (buf !== '' && parseFloat(buf) >= t) { $('efe').value = buf.replace('.', ','); buf = ''; pintaTicket(); pintaCobro(); }
};
// Pantalla de COBRAMENT (com el tpvwin). cob = què es cobra: {t, lbl, sub, acompte, paga(cobro, efectivo, imprimir) → '' o l'error}
// EFECTIU buit = justet. Si l'efectiu arriba → CAIXA cobra en efectiu; si no (p. ex. 0 + CAIXA) → FALTA PER COBRAR amb els modes.
let cob = null, cobImp = false, formSel = null, cobrant = false, cliCobro = null;
const efeVal = () => { const s = $('efe').value.trim(); if (s === '') return null; const v = parseFloat(s.replace(',', '.')); return isNaN(v) ? NaN : r2(v); };
function abreCobro(o) {
  cob = o; cdJa = null; calaixFet = false; $('payLbl').textContent = o.lbl; $('payTot').textContent = es(o.t);
  $('paySub').textContent = (o.sub || '') + (cdUsa() ? (o.sub ? ' · ' : '') + "💶 L'efectiu es cobra amb el CashDro" + (o.t > 0 && baix5(o.t) < o.t - 0.004 ? ': ' + es(baix5(o.t)) + ' € (arrodonit a 5 cèntims)' : '') : '');
  // com el tpvwin: l'EFECTIU surt ple amb el total (CAIXA = acabar); la primera tecla el substitueix (p. ex. 0 + CAIXA = modes de cobrament)
  $('efe').value = String(o.t.toFixed(2)).replace('.', ','); efeNou = true; cobMarcat = false; $('payErr').textContent = ''; pintaCobro(); open('mPay');
  $('payDf').style.visibility = o.t > 0 && dfForma() ? '' : 'hidden';   // 5.30: botó DATÀFON al costat de CAIXA
  visorTotal(o.t, o.t, 0);
  setTimeout(() => { $('efe').focus(); $('efe').select(); }, 30);
}
// Si es queda 30 s parat al cobrament (o a FALTA PER COBRAR) sense acabar: avís gran «TERMINAR TICKET POR FAVOR»
let cobToc = Date.now();
['pointerdown', 'keydown'].forEach(ev => document.addEventListener(ev, () => { cobToc = Date.now(); }, true));
$('avCob').onclick = () => { $('avCob').style.display = 'none'; cobToc = Date.now(); };
setInterval(() => {
  const obert = $('mPay').classList.contains('on') || $('mForma').classList.contains('on');
  if (!obert) { $('avCob').style.display = 'none'; cobToc = Date.now(); return; }
  if (Date.now() - cobToc >= 30000 && $('avCob').style.display === 'none') $('avCob').style.display = '';
}, 1000);
// com el tpvwin: el 1r CAIXA marca el CANVI A TORNAR; el 2n CAIXA acaba el tiquet (si es toca l'efectiu, torna a començar)
let efeNou = false, cobMarcat = false;
// 4.96 (14/12/2026, l'usuari: «el cajón cuando clicamos para el cambio es cuando se ha de abrir; si clicamos 0 no necesitamos abrir el cajón»):
// el calaix s'obre al 1r CAIXA (quan surt el canvi) o quan una part es paga en efectiu; amb 0 (targeta, crèdit...) no s'obre, i el tiquet imprès tampoc l'obre (nocal=1)
let calaixFet = false;
function pintaCobro() {
  const v = efeVal(), ent = v === null || isNaN(v) ? cob.t : v;
  $('payEnt').textContent = es(ent); $('cambio').textContent = cobMarcat ? es(Math.max(0, r2(ent - cob.t))) : '';
  $('cambio').parentElement.classList.toggle('on', cobMarcat);
  // 3.87 (l'usuari): al visor, a sota de les línies, el que entrega el client i el canvi mentre es tecleja
  // 3.89 (l'usuari): ja en clicar TOTAL (l'efectiu surt ple amb el total → entregat = total, canvi 0)
  if (cob && !isNaN(ent)) visorTotal(cob.t, ent, Math.max(0, r2(ent - cob.t)));
}
$('payKeys').onclick = e => {
  const b = e.target.closest('[data-k]'); if (!b) return; const k = b.dataset.k, i = $('efe');
  if (efeNou && k !== 'bs') i.value = ''; efeNou = false;   // la primera tecla substitueix el total
  if (k === 'cl') i.value = ''; else if (k === 'bs') i.value = i.value.slice(0, -1);
  else if (k === '.') { if (!/[.,]/.test(i.value)) i.value = (i.value || '0') + ','; }
  else if (!/[.,]\d\d$/.test(i.value)) i.value += k;
  cobMarcat = false; $('payErr').textContent = ''; pintaCobro();
};
$('efe').oninput = () => { efeNou = false; cobMarcat = false; $('payErr').textContent = ''; pintaCobro(); };
$('efe').onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); $('payEfe').click(); } else if (e.key === 'Escape') $('payNo').click(); };   // ENTER = CAIXA
$('payNo').onclick = () => { if (cdJa) toast('CASHDRO: els ' + es(cdJa.net) + ' € que ja han entrat es faran servir quan tornis a cobrar aquest tiquet.', 6000); shut('mPay'); if (cob && cob.tanca) cob.tanca(); };   // 5.113: l'albarà sense cobrar
$('payEfe').onclick = () => caixa(false);
$('payImp').onclick = () => caixa(true);
async function caixa(imp) {
  if (cobrant) return;
  const v = efeVal(); if (Number.isNaN(v)) { $('payErr').textContent = "L'efectiu no és un import vàlid."; return; }
  cobImp = imp; let e = v === null ? cob.t : v;
  if (cdUsa() && cob.paga === cobraTicket && e >= cob.t - 0.004 && !cdJa && !CashDro.pend && !encRef && cajero) { cdqPosa(imp); return; }   // 4.51: tot en efectiu → a la cua; la caixa segueix
  if (cdUsa() && e > 0 && e < cob.t - 0.004) e = baix5(e);   // 4.55 (l'usuari: «lo que se cobra con la CashDro siempre se ha de redondear»): també la part en efectiu d'un pagament mixt (la resta, exacta amb l'altra forma)
  if (cdUsa() && e > 0) {
    // 3.54 CASHDRO: la màquina cobra l'efectiu (el total, o la part teclejada si és menys) i torna el canvi; no hi ha 1r/2n CAIXA
    $('payErr').textContent = '';
    const sencer = e >= cob.t - 0.004, t5 = sencer && cob.t > 0 ? baix5(cob.t) : cob.t;   // 4.54: tot amb el CashDro → arrodonit a 5 cèntims a la baixa
    cobrant = true; const r = await cdCobra(sencer ? t5 : e, $('payErr')); cobrant = false; if (!r) return;
    if (r.net >= t5 - 0.025) {   // pagat (el CashDro pot arrodonir uns cèntims a favor del client, si no té monedes petites)
      cobrant = true; const err = await cob.paga(null, r2(t5 + r.tornat), imp, t5 < cob.t - 0.004 ? {arrod5: 1} : undefined); cobrant = false;   // CANVI del tiquet = el que ha tornat la màquina
      cdFi(err, $('payErr')); return;
    }
    e = r.net; $('efe').value = String(e.toFixed(2)).replace('.', ','); efeNou = false; cobMarcat = false; pintaCobro();   // ha entrat menys: la resta, amb una altra forma
    if (e > 0) toast('CASHDRO: han entrat ' + es(e) + ' €. Falten ' + es(r2(cob.t - e)) + ' €: tria com es paga la resta.', 5000);
  } else {
    if (e > 0 && !calaixFet) { calaixFet = true; obreCalaix(false); }   // 4.96: hi ha efectiu → s'obre el calaix ara
    if (e >= cob.t && !cobMarcat) { cobMarcat = true; pintaCobro(); $('payErr').textContent = ''; $('efe').focus(); return; }   // 1r CAIXA: surt el canvi
    if (e >= cob.t) { cobrant = true; const err = await cob.paga(null, e, imp); cobrant = false; if (err) $('payErr').textContent = err; return; }   // 2n CAIXA: s'acaba
  }
  const fs = cob.formes || D.cobros.filter(c => !cob.acompte || +c.val !== 1);   // 5.28: Cobros porta les seves formes   // un a compte no pot anar a «tiquet a 0» (invitació...)
  // 3.44: diu on es posen (Gestió › TIPUS MOVIMENTS, casella «Forma de cobro en caja»: Targeta, Crèdit...)
  if (!fs.length) { $('payErr').textContent = "L'efectiu no arriba i aquesta botiga no té cap forma de cobrament: Gestió › TIPUS MOVIMENTS, marca «Forma de cobro en caja» (Targeta, Crèdit...)."; return; }
  formSel = null; $('formFalta').textContent = es(r2(cob.t - e)); $('formErr').textContent = ''; $('formConf').style.display = 'none';
  $('payOtros').innerHTML = fs.map(c => `<button type="button" data-o="${c.c}"><span class="ic" aria-hidden="true">💳</span>${esc(c.n)}${dfUsa(c) ? '<small style="display:block;font-size:13px">amb el datàfon</small>' : ''}</button>`).join('');   // 2.89: icona com les dependentes
  shut('mPay'); open('mForma');
}
// FALTA PER COBRAR: tocar un mode → «CORRECTE?» SÍ / NO
$('payOtros').onclick = e => {
  const b = e.target.closest('[data-o]'); if (!b) return; formSel = +b.dataset.o;
  $('payOtros').querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b)); pregunta();
};
$('formOk').onclick = () => { if (formSel === null) { $('formErr').textContent = 'Toca un mode de cobrament.'; return; } pregunta(); };
$('formNo').onclick = () => { shut('mForma'); open('mPay'); setTimeout(() => $('efe').focus(), 30); };
function pregunta() {
  const o = (cob.formes || D.cobros).find(c => +c.c === formSel); if (!o) return; $('formErr').textContent = '';
  if (!cob.formes && !cli && (+o.c === 1 || +o.cli === 1)) {          // CRÈDIT (o un mode «necessita client») sense client
    if (cob.acompte) { $('formErr').textContent = o.n + ": cal la fitxa del client (botó FITXA de l'encàrrec)."; return; }
    cliCobro = +o.c; shut('mForma');                   // es demana el client aquí mateix, per saber qui ho deu
    cliAbre('Client · ' + o.n + ': qui ho deu?'); return;
  }
  $('formConfTxt').textContent = o.n + ' · ' + $('formFalta').textContent + ' €'; $('formConf').style.display = '';
}
$('formNoC').onclick = () => { $('formConf').style.display = 'none'; };
$('formSi').onclick = async () => {
  if (cobrant || formSel === null) return; $('formConf').style.display = 'none';
  const v = efeVal(); const efe = cdJa ? cdJa.net : (v === null || isNaN(v) ? 0 : v);   // 3.54: amb el CashDro, el que ha entrat a la màquina
  const fo = (cob.formes || D.cobros).find(c => +c.c === formSel);
  let df = null;
  if (dfUsa(fo) && dfqPot() && cob.t - efe > 0.004) { dfqPosa(fo, efe); return; }   // 5.40: a la llista d'espera, sense finestra
  if (dfUsa(fo)) {   // 5.29: TARGETA amb el datàfon: primer el client paga al datàfon; si no l'autoritza, no es grava res
    cobrant = true; df = await dfCobra(r2(cob.t - efe), $('formErr')); cobrant = false;
    if (!df) return;
  }
  cobrant = true; const err = await cob.paga(formSel, efe, df ? false : cobImp); cobrant = false;   // l'efectiu teclejat va a caixa; la resta, a aquest mode · 5.94: amb el datàfon no s'imprimeix mai
  if (err) $('formErr').textContent = err + (df ? ' · La targeta JA ESTÀ COBRADA: torna a tocar SÍ (no es tornarà a passar pel datàfon).' : '');
  else if (df) dfJa = null;
  if (cdJa) cdFi(err, $('formErr'));
};
// ---- 5.29 DATÀFON (l'usuari: «datafons» + manual Redsys Slim Pack): assets/datafon.js + fleca360.exe 1.33 (Ctrl+B) ----
// La forma de cobrament que es diu Targeta (Tarjeta, Visa...) cobra al datàfon el que falta. Si el tiquet no es pot gravar després,
// el cobrament de la targeta queda guardat (dfJa) i no es torna a passar.
let dfJa = null;
// 5.60 (l'usuari: «en el ticket no guardas el papel del banco»): el que ha dit el banc va amb el tiquet (api cobrar → tpw_tic_targeta)
function dfInfo(r, imp) {
  r = r || {};
  return {imp, ped: r.pedido || '', rts: r.rts || '', tar: r.targeta || '', marca: r.marca || '', aut: r.codi || '', data: r.data || '', fac: r.factura || '',
          manual: r.manual ? 1 : 0, ter: (window.Datafon && Datafon.terminal) || '', xml: r.xml || ''};
}
function dfUsa(f) { return !!(window.Datafon && Datafon.actiu && Datafon.esTargeta(f)); }
function dfForma() { return cob ? (cob.formes || D.cobros).find(c => dfUsa(c) && !(cob.acompte && +c.val === 1)) || null : null; }
// 5.30 (l'usuari: «cuando tecleamos total ha de salir el icono caixa o al lado datàfon»): DATÀFON a la pantalla de cobrament, sense passar per 0 + CAIXA.
// Si no s'ha tocat l'efectiu (surt ple amb el total), tot a la targeta; si s'ha teclejat menys del total, aquest efectiu a caixa i la resta a la targeta.
$('payDf').onclick = async () => {
  if (cobrant || !cob) return;
  const fo = dfForma(); if (!fo) return;
  const v = efeVal();
  let efe = cdJa ? cdJa.net : (efeNou || v === null || isNaN(v) || v >= cob.t - 0.004 || cdUsa() ? 0 : v);
  $('payErr').textContent = '';
  if (dfqPot() && cob.t - efe > 0.004) { dfqPosa(fo, efe); return; }   // 5.40: a la llista d'espera, sense finestra
  cobrant = true; const df = await dfCobra(r2(cob.t - efe), $('payErr')); cobrant = false;
  if (!df) return;
  if (efe > 0 && !cdJa && !calaixFet) { calaixFet = true; obreCalaix(false); }
  cobrant = true; const err = await cob.paga(+fo.c, efe, false); cobrant = false;
  if (err) $('payErr').textContent = err + ' · La targeta JA ESTÀ COBRADA: torna a tocar DATÀFON (no es tornarà a passar).';
  else dfJa = null;
  if (cdJa) cdFi(err, $('payErr'));
};
// 5.94 (20/12/2026, l'usuari: «el ticket nunca ha de salir, solo cuando imprimes ticket anterior»): cobrat amb el DATÀFON no s'imprimeix mai, ni
// amb CAIXA/IMPRIMIR. El paper, només després, amb el botó IMPRIMIR o des de Tiquets anteriors (porta les dades de la targeta).
async function dfCobra(imp, errEl) {
  if (!(imp > 0)) return {imp: 0};
  if (dfJa && Math.abs(dfJa.imp - imp) < 0.005) {
    if (dfJa.cob === cob || await siNo('Hi ha un cobrament amb TARGETA de ' + es(dfJa.imp) + ' € sense tiquet.\n\nEl fas servir per a aquest tiquet?')) { dfJa.cob = cob; return dfJa; }
  }
  const r = await Datafon.cobra(imp, 'T' + (D.term || 0) + '-' + Date.now().toString(36).toUpperCase());
  if (r.ok) { dfJa = {cob, imp, r}; if (r.recuperada) toast('💳 El datàfon no havia contestat, però el cobrament SÍ que s\'ha fet.', 5000); return dfJa; }
  if (r.denegada) { await avisGran('TARGETA DENEGADA\n' + (r.motiu || '')); errEl.textContent = '💳 Targeta denegada: ' + (r.motiu || '') + '. Tria una altra forma o torna-ho a provar.'; return null; }
  if (r.dubte && await siNo('💳 ' + (r.error || 'El datàfon no ha contestat.') + '\n\nMira el datàfon i el rebut: diu AUTORITZADA?')) { dfJa = {cob, imp, r: {manual: 1}}; return dfJa; }
  errEl.textContent = '💳 ' + (r.error || 'El datàfon no ha cobrat.');
  return null;
}
// ---- 3.54 CASHDRO (l'usuari: «al pulsar efectivo la venta irá por la máquina»): assets/cashdro.js + programa fleca360 Impressió 1.8 ----
// Només als tiquets (no als a compte dels encàrrecs ni als albarans) i amb connexió amb el servidor.
let cdJa = null;   // cobrament del CashDro ja fet per al tiquet que s'està cobrant (fins que es grava)
function cdUsa() { return !!(window.CashDro && CashDro.actiu && cob && (cob.paga === cobraTicket || cob.cd) && !senseXarxa); }   // 5.95: cob.cd = Cobros
async function cdCobra(imp, errEl) {
  let r = null; const p = CashDro.pend;
  if (p && p === cdJa) r = p;   // ja cobrat per a aquest tiquet (el servidor ha fallat o s'ha tornat enrere): no es tornen a demanar els diners
  else if (p && Math.abs(p.imp - imp) < 0.005 && await siNo('Hi ha un cobrament del CashDro de ' + es(p.imp) + ' € sense tiquet (entrat ' + es(p.entrat) + ' €, tornat ' + es(p.tornat) + ' €).\n\nEl fas servir per a aquest tiquet?')) r = p;
  if (!r) r = await CashDro.cobra(imp, {qui: cajero ? cajero.n : ''});
  if (r.error) { errEl.textContent = 'CASHDRO: ' + r.error; return null; }
  if (r.cancel) { errEl.textContent = "Cobrament cancel·lat al CashDro (no s'ha quedat res)."; return null; }
  CashDro.pend = r; cdJa = r;
  if (r.nodisp > 0) await avisGran('EL CASHDRO NO HA POGUT TORNAR\n' + es(r.nodisp) + ' €\nCal donar-los al client');
  return r;
}
function cdFi(err, errEl) {   // el tiquet s'ha gravat → el CashDro la dona per importada; si no, els diners queden per al pròxim intent
  const p = cdJa; if (!p) return;
  if (err) { errEl.textContent = err + ' · Els diners ja són al CashDro: torna a tocar CAIXA (no es tornaran a demanar).'; return; }
  cdJa = null; CashDro.importa(p.id);
}
// ---- 4.51 CASHDRO EN ESPERA (l'usuari: «al cobrar, la pantalla tiene de quedarse escondida para seguir cobrando, como una lista de espera,
// y si hay un problema avisar por pantalla del error» · «no ha de quedar esperando la respuesta») ----
// CAIXA amb tot en efectiu: el tiquet (cosTicket) va a la cua i la pantalla queda neta per al següent. La cua fa els cobraments al CashDro d'un en un,
// sense finestra (CashDro.cobraFons), i quan el client ha pagat grava el tiquet (api cobrar, amb el seu uuid: mai dos cops). Es desa a l'aparell
// (tpv_cdq): si la caixa es tanca o es recarrega, se segueix. Si el client cancel·la, no paga tot o hi ha un error: avís vermell a dalt i el tiquet
// queda a la cua amb RECUPERAR (torna a la pantalla; el que ja hagi entrat es fa servir) o TREURE.
const CDQ_LS = 'tpv_cdq', cdqW = {};
let CDQ = (() => { try { return (JSON.parse(localStorage.getItem(CDQ_LS) || '[]') || []).filter(y => y.estat !== 'fet'); } catch (e) { return []; } })(), cdqFent = false;
function cdqDesa() { try { localStorage.setItem(CDQ_LS, JSON.stringify(CDQ)); } catch (e) {} cdqPinta(); }
(function () {
  const st = document.createElement('style');
  // 5.61 (17/12/2026, l'usuari: «tendría que ser la mitad y más pequeñito, que no tape el 1, 2 y el 3; en la parte derecha»): a baix, damunt de les icones AL·LÈRGENS · COMENTARI · SORTIR · PRESÈNCIA · FUNCIONS («si tapa eso mientras lo está intentando, no pasa nada»)
  st.textContent = '#cdq{position:fixed;left:51vw;bottom:6px;z-index:900;display:flex;flex-direction:column;gap:4px;width:min(420px,34vw)}'
    + '#cdq .q{background:#fff;color:#000;border:3px solid #2e7d32;border-radius:9px;padding:5px 8px;font:600 13px system-ui,sans-serif;box-shadow:0 4px 14px rgba(0,0,0,.25);display:flex;gap:6px;align-items:center;flex-wrap:wrap}'
    + '#cdq .q.p{border-color:#c00;background:#ffecec}#cdq .q.f{border-color:#999;opacity:.8}#cdq .q b{font-size:16px}#cdq .q .t{flex:1;min-width:120px}'
    + '#cdq .q button{font:700 13px system-ui,sans-serif;padding:7px 10px;border-radius:8px;border:2px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#000;cursor:pointer}'
    + '#cdqAv{position:fixed;left:50%;top:10px;transform:translateX(-50%);z-index:9700;display:flex;flex-direction:column;gap:8px;width:min(760px,94vw)}'
    + '#cdqAv .a{background:#c00;color:#fff;border-radius:12px;padding:14px 18px;font:700 24px system-ui,sans-serif;box-shadow:0 8px 30px rgba(0,0,0,.45);display:flex;gap:12px;align-items:center;animation:cdqPa 1s ease-in-out 4}'
    + '#cdqAv .a span{flex:1;white-space:pre-line}#cdqAv .a button{font:700 20px system-ui,sans-serif;padding:10px 18px;border-radius:10px;border:0;background:#fff;color:#000;cursor:pointer}'
    + '@keyframes cdqPa{50%{background:#ff5a1f}}';
  document.head.appendChild(st);
  const q = document.createElement('div'); q.id = 'cdq'; document.body.appendChild(q);
  const a = document.createElement('div'); a.id = 'cdqAv'; document.body.appendChild(a);
  q.onclick = cdqClic; a.onclick = e => { const b = e.target.closest('button'); if (b) b.parentElement.remove(); };
})();
function cdqAvis(t) { const d = document.createElement('div'); d.className = 'a'; d.innerHTML = '<span></span><button type="button">ENTESOS</button>'; d.firstChild.textContent = '💶 CASHDRO: ' + t; $('cdqAv').appendChild(d); }
function cdqPinta() {
  $('cdq').innerHTML = CDQ.map((x, i) => {
    const p = x.estat === 'problema', f = x.estat === 'fet';
    const txt = f ? '✔ Tiquet nº ' + x.doc + ' gravat' + (x.canvi > 0 ? ' · canvi ' + es(x.canvi) + ' €' : '')
      : p ? '⚠ ' + (x.motiu || 'Problema')
      : x.estat === 'gravant' ? 'Pagat · gravant el tiquet...' + (x.err ? ' ⚠ ' + x.err : '')
      : x.estat === 'cua' ? (i && CDQ.slice(0, i).some(y => y.estat === 'cua' || y.estat === 'cobrant') ? 'En espera (el CashDro està cobrant un altre)' : 'Començant...')
      : (x.msg ? x.msg + ' · ' : '') + 'Entrat ' + es(x.entrat || 0) + ' € · falta ' + es(Math.max(0, r2(x.imp - (x.entrat || 0)))) + ' €';
    const bt = p ? '<button type="button" data-r="' + x.k + '">↩ RECUPERAR</button><button type="button" data-t="' + x.k + '">✖ TREURE</button>'
      : (x.estat === 'cobrant' || x.estat === 'cua') ? '<button type="button" data-c="' + x.k + '">✖ CANCEL·LAR</button>' : '';
    return '<div class="q' + (p ? ' p' : f ? ' f' : '') + '"><b>💶 ' + es(x.imp) + ' €</b><span class="t">' + esc(txt) + (x.qui ? ' <small>(' + esc(x.qui) + ')</small>' : '') + '</span>' + bt + '</div>';
  }).join('') + (typeof DFQ !== 'undefined' ? DFQ.map(dfqFila).join('') : '');   // 5.40: i els del datàfon
}
async function cdqPosa(imp) {
  const w = imp ? window.open('', '_blank') : null;   // s'obre ara, amb el clic (després el navegador la bloquejaria)
  const t5 = cob.t > 0 ? baix5(cob.t) : cob.t;   // 4.54: amb el CashDro, a 5 cèntims a la baixa
  const body = cosTicket(null, 0, t5 < cob.t - 0.004 ? {arrod5: 1} : {}); body.uuid = nouUuid(); body.prep = lines.map(l => ({n: l.nota || '', ja: l.ja || 0}));
  const viva = await feTanca(); if (viva) body.viva = viva;
  const x = {k: body.uuid, imp: t5, body, estat: 'cua', qui: cajero ? cajero.n : '', ts: Date.now(),
             snap: {lines: JSON.parse(JSON.stringify(lines)), cli, tarifa, parkRef, encRef, ofertaClau}};
  if (w) { cdqW[x.k] = w; try { w.document.write('<p style="font:20px system-ui">Esperant el pagament al CashDro...</p>'); } catch (e) {} }
  CDQ.push(x); cdqDesa();
  ticUuid = null; shut('mPay'); visorFi(t5, 0, null); feDeixa(); netejaTicket();
  toast('💶 ' + es(x.imp) + ' € al CashDro: el client paga a la màquina. Ja pots seguir cobrant.', 4000);
  seguentDependenta(); cdqTreballa();
}
async function cdqTreballa() {
  if (cdqFent || !window.CashDro || !CashDro.actiu) return;
  const x = CDQ.find(y => y.estat === 'cobrant') || CDQ.find(y => y.estat === 'cua') || CDQ.find(y => y.estat === 'gravant'); if (!x) return;   // els cobraments primer: un tiquet que no es pot gravar no atura els altres
  cdqFent = true;
  try {
    if (x.estat !== 'gravant') {
      const pas = o => { if (o.entrat !== undefined) { x.entrat = o.entrat; x.tornat = o.tornat; } x.msg = o.msg || ''; cdqPinta();
        visorCd({imp: x.imp, ent: x.entrat || 0, falta: Math.max(0, r2(x.imp - (x.entrat || 0)))}); };   // 4.52: al visor de client
      visorCd({imp: x.imp, ent: x.entrat || 0, falta: Math.max(0, r2(x.imp - (x.entrat || 0)))});
      const r = x.id ? await CashDro.esperaFons(x.id, x.imp, pas, x.remot)
        : await CashDro.cobraFons(x.imp, {qui: x.qui, alias: 'T' + (D.term || 0), pas, id: (id, remot) => { x.id = id; x.remot = remot; x.estat = 'cobrant'; cdqDesa(); }});
      if (r.cancel) return cdqProblema(x, 'El client ha cancel·lat: no ha pagat res. El tiquet NO està cobrat.', null);
      if (r.error) return cdqProblema(x, r.error + ' · El tiquet NO està cobrat.', null);
      if (r.net < x.imp - 0.025) return cdqProblema(x, 'Només han entrat ' + es(r.net) + ' € de ' + es(x.imp) + ' €. Toca RECUPERAR per cobrar la resta.', r);
      x.res = r; x.estat = 'gravant'; x.body.efectivo = r2(x.imp + r.tornat); cdqDesa();
      visorCd({imp: x.imp, ent: r.entrat, canvi: r.tornat, fi: 1});
      if (r.nodisp > 0) cdqAvis('EL CASHDRO NO HA POGUT TORNAR ' + es(r.nodisp) + ' € de canvi (tiquet de ' + es(x.imp) + ' €): cal donar-los al client.');
    }
    await cdqGrava(x);
  } finally { cdqFent = false; if (CDQ.some(y => y.estat === 'cua' || y.estat === 'cobrant')) setTimeout(cdqTreballa, 300); else if (CDQ.some(y => y.estat === 'gravant')) setTimeout(cdqTreballa, 15000); }
}
function cdqProblema(x, motiu, res) {
  if (VIS && VIS.cd && VIS.cd.imp === x.imp && !VIS.cd.fi) visorCd({imp: x.imp, can: 1});   // 4.52
  x.estat = 'problema'; x.motiu = motiu; x.res = res; cdqDesa();
  const w = cdqW[x.k]; if (w) { try { w.close(); } catch (e) {} delete cdqW[x.k]; }
  cdqAvis('Tiquet de ' + es(x.imp) + ' €' + (x.qui ? ' (' + x.qui + ')' : '') + ': ' + motiu);
}
async function cdqGrava(x) {   // el client ha pagat: es grava el tiquet (si el servidor falla, es torna a provar sol cada 15 s: el uuid evita dos tiquets)
  let r = null;
  try { const resp = await fetchT('api.php?a=cobrar', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify(x.body)}, 20000); r = await resp.json().catch(() => ({error: 'Error del servidor (' + resp.status + ')'})); }
  catch (e) { x.err = 'sense connexió, es torna a provar'; cdqDesa(); return; }
  if (!r.ok) {
    const m = r.oferta ? "és una diada / oferta plena i cal el codi d'administrador" : (r.error || 'Error');
    return cdqProblema(x, "Ha pagat " + es(x.res.net) + " € al CashDro però el tiquet NO s'ha gravat: " + m + '. Toca RECUPERAR i torna a tocar CAIXA (els diners no es tornaran a demanar).', x.res);
  }
  CashDro.importa(x.res.id);
  const w = cdqW[x.k]; if (w) { try { w.location = 'ticket.php?z=' + r.z + '&doc=' + r.doc + '&print=1'; } catch (e) {} delete cdqW[x.k]; }
  last = r; x.estat = 'fet'; x.doc = r.doc; x.canvi = +r.cambio || 0; delete x.body; delete x.snap; cdqDesa();
  if (r.feErr) cdqAvis('El tiquet nº ' + r.doc + " està cobrat, però NO s'ha pogut enviar a preparar. Avisa de paraula.");
  setTimeout(() => { CDQ = CDQ.filter(y => y !== x); cdqDesa(); }, 6000);
}
async function cdqClic(e) {
  const b = e.target.closest('button'); if (!b) return;
  if (b.dataset.dq) return dfqClic(b);   // 5.40: una fila del datàfon
  const x = CDQ.find(y => y.k === (b.dataset.r || b.dataset.t || b.dataset.c)); if (!x) return;
  if (b.dataset.c) {
    if (!x.id) {   // encara no ha començat: si és el que s'està engegant, s'espera el número d'operació
      if (cdqFent && (CDQ.find(y => y.estat === 'cobrant') || CDQ.find(y => y.estat === 'cua')) === x) { toast("S'està començant al CashDro: torna a tocar CANCEL·LAR d'aquí a un moment.", 4000); return; }
      cdqProblema(x, 'Cancel·lat a la caixa abans de començar.', null); return;
    }
    b.disabled = true; const r = await CashDro.cancelaFons(x.id, x.remot); if (r && r.error && !/ja no s'est/i.test(r.error)) { b.disabled = false; toast('CASHDRO: ' + r.error, 5000); }
    return;
  }
  if (b.dataset.r) {
    if (lines.length) { toast('Acaba (o aparca) primer el tiquet de la pantalla i torna a tocar RECUPERAR.', 5000); return; }
    const s = x.snap || {}; lines = s.lines || []; sel = -1; buf = ''; setCli(s.cli || null); tarifa = s.tarifa || tarifa; parkRef = s.parkRef || null; encRef = s.encRef || null; ofertaClau = s.ofertaClau || '';
    pintaTicket(); pintaTarifa();
    if (x.res && x.res.net > 0) { CashDro.pend = x.res; toast('Els ' + es(x.res.net) + ' € que ja han entrat al CashDro es faran servir en tocar CAIXA.', 6000); }
    CDQ = CDQ.filter(y => y !== x); cdqDesa(); return;
  }
  if (b.dataset.t) {
    const din = x.res && x.res.net > 0;
    if (!await siNo((din ? 'ATENCIÓ: hi ha ' + es(x.res.net) + ' € d\'aquest tiquet dins del CashDro sense tiquet.\n\n' : '') + 'Treure de la llista el tiquet de ' + es(x.imp) + ' €?')) return;
    if (din) CashDro.importa(x.res.id);
    CDQ = CDQ.filter(y => y !== x); cdqDesa();
  }
}
// ---- 5.40 DATÀFON EN ESPERA (14/12/2026, l'usuari: «cuando mandamos el dato a caja no sacar letrero del pin pad; hacer como en el CashDro:
// tener el ticket en espera hasta recibir el OK; si el pin pad cancela, devolver el ticket a recuperar») ----
// TARGETA / DATÀFON en un tiquet: sense finestra. El tiquet va a la llista de baix a l'esquerra (la mateixa del CashDro) i la pantalla queda neta.
// Quan el datàfon diu AUTORITZADA es grava sol (api cobrar amb el seu uuid: mai dos cops). Denegada, cancel·lada a la tecla vermella o error:
// avís vermell i el tiquet queda a la llista amb RECUPERAR (torna a la pantalla) o TREURE. Sense resposta del datàfon: també ✔ COBRADA
// (si el rebut diu AUTORITZADA). Es desa a l'aparell (tpv_dfq). Encàrrecs, albarans i Cobros fan com abans (amb la finestra).
const DFQ_LS = 'tpv_dfq';
let DFQ = (() => { try { return (JSON.parse(localStorage.getItem(DFQ_LS) || '[]') || []).filter(y => y.estat !== 'fet'); } catch (e) { return []; } })(), dfqFent = false;
DFQ.forEach(x => { if (x.estat === 'cobrant') { x.estat = 'problema'; x.dubte = 1; x.motiu = "La caixa s'ha tornat a obrir mentre el datàfon cobrava. Mira el datàfon: si diu AUTORITZADA toca ✔ COBRADA; si no, RECUPERAR."; } });
function dfqDesa() { try { localStorage.setItem(DFQ_LS, JSON.stringify(DFQ)); } catch (e) {} cdqPinta(); }
function dfqPot() { return !!(cob && cob.paga === cobraTicket && !senseXarxa && window.cajero && cajero && !encRef && !cdJa && !dfJa && D.cajeros); }
function dfqFila(x) {
  const p = x.estat === 'problema', f = x.estat === 'fet';
  const txt = f ? '✔ Tiquet nº ' + x.doc + ' gravat'
    : p ? '⚠ ' + (x.motiu || 'Problema')
    : x.estat === 'gravant' ? 'Cobrat · gravant el tiquet...' + (x.err ? ' ⚠ ' + x.err : '')
    : x.estat === 'cua' ? (DFQ.some(y => y.estat === 'cobrant') ? 'En espera (el datàfon està cobrant un altre)' : 'Enviant al datàfon...')
    : (Datafon.remot && Datafon.remTxt) || 'El client paga amb la targeta · per cancel·lar, tecla vermella del datàfon';
  const bt = p ? (x.dubte ? '<button type="button" data-dq="ok|' + x.k + '">✔ COBRADA</button>' : '') + '<button type="button" data-dq="r|' + x.k + '">↩ RECUPERAR</button><button type="button" data-dq="t|' + x.k + '">✖ TREURE</button>'
    : x.estat === 'cua' ? '<button type="button" data-dq="c|' + x.k + '">✖ CANCEL·LAR</button>' : '';
  return '<div class="q' + (p ? ' p' : f ? ' f' : '') + '" style="' + (p || f ? '' : 'border-color:#1565c0') + '"><b>💳 ' + es(x.imp) + ' €</b><span class="t">' + esc(txt) + (x.efe > 0 ? ' <small>(+ ' + es(x.efe) + ' € en efectiu)</small>' : '') + (x.qui ? ' <small>(' + esc(x.qui) + ')</small>' : '') + '</span>' + bt + '</div>';
}
async function dfqPosa(fo, efe) {
  efe = r2(+efe || 0); const tot = cob.t;
  const body = cosTicket(+fo.c, efe); body.uuid = nouUuid(); body.prep = lines.map(l => ({n: l.nota || '', ja: l.ja || 0}));
  const viva = await feTanca(); if (viva) body.viva = viva;
  const x = {k: body.uuid, imp: r2(tot - efe), efe, body, estat: 'cua', qui: cajero ? cajero.n : '', ts: Date.now(), fn: fo.n,
             snap: {lines: JSON.parse(JSON.stringify(lines)), cli, tarifa, parkRef, encRef, ofertaClau}};
  if (efe > 0 && !calaixFet) obreCalaix(false); calaixFet = false;   // la part en efectiu va al calaix ara
  DFQ.push(x); dfqDesa();
  ticUuid = null; shut('mPay'); shut('mForma'); visorFi(tot, 0, null); feDeixa(); netejaTicket();
  seguentDependenta(); dfqTreballa();
}
async function dfqTreballa() {
  if (dfqFent || !window.Datafon) return;
  const x = DFQ.find(y => y.estat === 'cua') || DFQ.find(y => y.estat === 'gravant'); if (!x) return;
  if (x.estat === 'cua' && !Datafon.actiu) return;   // encara no s'ha trobat el datàfon (en obrir la caixa); es torna a provar en trobar-lo
  dfqFent = true;
  try {
    if (x.estat === 'cua') {
      x.estat = 'cobrant'; dfqDesa();
      const r = await Datafon.cobra(x.imp, 'T' + (D.term || 0) + '-' + Date.now().toString(36).toUpperCase(), true);
      if (r.denegada) return dfqProblema(x, 'TARGETA DENEGADA' + (r.motiu ? ': ' + r.motiu : '') + '. El tiquet NO està cobrat: toca RECUPERAR.');
      if (!r.ok) return dfqProblema(x, (r.error || 'El datàfon no ha cobrat') + (r.dubte ? '. Mira el datàfon: si diu AUTORITZADA toca ✔ COBRADA; si no, RECUPERAR.' : '. El tiquet NO està cobrat: toca RECUPERAR.'), !!r.dubte);
      if (r.recuperada) toast('💳 El datàfon no havia contestat, però el cobrament SÍ que s\'ha fet.', 5000);
      x.res = r; x.estat = 'gravant'; dfqDesa();
    }
    await dfqGrava(x);
  } finally { dfqFent = false; if (DFQ.some(y => y.estat === 'cua') && Datafon.actiu) setTimeout(dfqTreballa, 300); else if (DFQ.some(y => y.estat === 'gravant')) setTimeout(dfqTreballa, 15000); }
}
function dfqProblema(x, motiu, dubte) {
  x.estat = 'problema'; x.motiu = motiu; x.dubte = dubte ? 1 : 0; dfqDesa();
  const d = document.createElement('div'); d.className = 'a'; d.innerHTML = '<span></span><button type="button">ENTESOS</button>';
  d.firstChild.textContent = '💳 DATÀFON: tiquet de ' + es(x.imp) + ' €' + (x.qui ? ' (' + x.qui + ')' : '') + ': ' + motiu; $('cdqAv').appendChild(d);
}
async function dfqGrava(x) {   // la targeta està cobrada: es grava el tiquet (si el servidor falla, es torna a provar sol cada 15 s: el uuid evita dos tiquets)
  let r = null;
  if (x.res && x.body && !x.body.df) x.body.df = dfInfo(x.res, x.imp);   // 5.60
  try { const resp = await fetchT('api.php?a=cobrar', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify(x.body)}, 20000); r = await resp.json().catch(() => ({error: 'Error del servidor (' + resp.status + ')'})); }
  catch (e) { x.err = 'sense connexió, es torna a provar'; dfqDesa(); return; }
  if (!r.ok) {
    const m = r.oferta ? "és una diada / oferta plena i cal el codi d'administrador" : (r.error || 'Error');
    x.cobrat = 1; return dfqProblema(x, 'La targeta JA ESTÀ COBRADA (' + es(x.imp) + " €) però el tiquet NO s'ha gravat: " + m + '. Toca RECUPERAR i torna a cobrar-lo amb la targeta (no es tornarà a passar).');
  }
  last = r; x.estat = 'fet'; x.doc = r.doc; delete x.body; delete x.snap; dfqDesa();
  // 5.64 (17/12/2026, l'usuari: «los letreros, el ticket grabat y todo es muy lento»): sense el toast repetit i l'avís «gravat» només 2,5 s
  if (r.feErr) cdqAvis('El tiquet nº ' + r.doc + " està cobrat, però NO s'ha pogut enviar a preparar. Avisa de paraula.");
  setTimeout(() => { DFQ = DFQ.filter(y => y !== x); dfqDesa(); }, 2500);
}
async function dfqClic(b) {
  const [acc, k] = String(b.dataset.dq).split('|'), x = DFQ.find(y => y.k === k); if (!x) return;
  if (acc === 'c') { if (x.estat === 'cua') dfqProblema(x, 'Cancel·lat a la caixa abans d\'enviar-lo al datàfon. El tiquet NO està cobrat.'); return; }
  if (acc === 'ok') {   // sense resposta del datàfon, però el rebut diu AUTORITZADA
    if (!await siNo('💳 El rebut del datàfon diu AUTORITZADA (' + es(x.imp) + ' €)?\n\nEl tiquet es gravarà com a cobrat amb la targeta.')) return;
    x.res = {manual: 1}; x.estat = 'gravant'; x.motiu = ''; dfqDesa(); dfqTreballa(); return;
  }
  if (acc === 'r') {
    if (lines.length) { toast('Acaba (o aparca) primer el tiquet de la pantalla i torna a tocar RECUPERAR.', 5000); return; }
    const s = x.snap || {}; lines = s.lines || []; sel = -1; buf = ''; setCli(s.cli || null); tarifa = s.tarifa || tarifa; parkRef = s.parkRef || null; encRef = s.encRef || null; ofertaClau = s.ofertaClau || '';
    pintaTicket(); pintaTarifa();
    if (x.cobrat) { dfJa = {cob: null, imp: x.imp, r: x.res || {manual: 1}}; toast('La targeta ja està cobrada (' + es(x.imp) + ' €): en tornar a cobrar amb la targeta no es tornarà a passar.', 6000); }
    if (x.efe > 0) toast('ATENCIÓ: ' + es(x.efe) + ' € d\'aquest tiquet ja eren en efectiu al calaix.', 6000);
    DFQ = DFQ.filter(y => y !== x); dfqDesa(); return;
  }
  if (acc === 't') {
    if (!await siNo((x.cobrat ? 'ATENCIÓ: la targeta JA ESTÀ COBRADA (' + es(x.imp) + ' €) i el tiquet no s\'ha gravat.\n\n' : '') + 'Treure de la llista el tiquet de ' + es(x.imp) + ' €?')) return;
    DFQ = DFQ.filter(y => y !== x); dfqDesa();
  }
}
// DEVOLUCIÓ (tiquet en negatiu): es tria el tipus de moviment de sortida (els del botó Moviment) i el motiu
let devTipo = null;
async function abreDev() {
  const j = await api('movs'); if (!j) return;
  const ts = (j.tipos || []).filter(t => +t.t === 1);
  $('devImp').textContent = es(-total()); $('devTxt').value = ''; $('devErr').textContent = ''; devTipo = ts.length === 1 ? +ts[0].c : null;
  // només es pot tornar si a la caixa hi ha prou efectiu; si no, el tiquet queda bloquejat
  const falta = +j.caja + total() < -0.004;
  $('devOk').disabled = $('devImpB').disabled = falta;
  $('devDf').style.display = devDfForma() ? '' : 'none';   // 5.35: amb datàfon, també a la targeta (no cal efectiu a la caixa)
  if (falta) $('devErr').innerHTML = '<b style="font-size:24px">NO HAY SUFICIENTE EFECTIVO EN CAJA</b><br>En caja ' + es(+j.caja) + ' € · a devolver ' + es(-total()) + ' €' + (devDfForma() ? '<br>Es pot tornar a la targeta: 💳 TORNAR A LA TARGETA' : '');
  $('devTipos').innerHTML = ts.length ? ts.map(t => `<button type="button" class="mrow${devTipo === +t.c ? ' on' : ''}" data-dt="${t.c}">➖ ${esc(t.d)}</button>`).join('')
    : '<p class="err">No hi ha cap tipus de moviment de SORTIDA per al botó Moviment (Gestió &gt; TIPUS MOVIMENTS).</p>';
  open('mDev');
}
$('devTipos').onclick = e => { const b = e.target.closest('[data-dt]'); if (!b) return; devTipo = +b.dataset.dt; $('devTipos').querySelectorAll('[data-dt]').forEach(x => x.classList.toggle('on', x === b)); $('devErr').textContent = ''; };
const devFes = async imp => {
  if (cobrant) return; if (!devTipo) { $('devErr').textContent = 'Tria el moviment de sortida.'; return; }
  cobrant = true; const err = await cobraTicket(null, 0, imp, {devol: {tipo: devTipo, texto: $('devTxt').value}}); cobrant = false;
  if (err) $('devErr').textContent = err; else shut('mDev');
};
$('devOk').onclick = () => devFes(false); $('devImpB').onclick = () => devFes(true);
// ---- 5.35 (14/12/2026, l'usuari: «ya puedes hacer las devoluciones desde la caixa»): DEVOLUCIÓ A LA TARGETA amb el datàfon ----
// Es tria el cobrament original (fleca360.exe 1.38 llegeix els cobraments dels últims 31 dies de Redsys); el datàfon torna l'import a
// aquella targeta (fnDllOperComContable DEVOLUCION) i després es grava el tiquet negatiu a la forma Targeta (sense moviment d'efectiu).
// Si el tiquet no es pot gravar, la devolució feta es guarda (dfDevJa) i no es torna a fer.
let dfDevJa = null;
function devDfForma() { return (window.Datafon && Datafon.actiu) ? (D.cobros || []).find(c => dfUsa(c) && +c.val !== 1 && +c.c !== 1) || null : null; }
// 5.84: els cobraments guardats, amb la forma que donava el banc; només els d'aquest terminal de Redsys i no els del datàfon de mentida
const dfOpsTic = tics => tics.filter(t => t.t === 'P' && t.p && !/^PROVA/.test(t.rts || '') && (!t.ter || !Datafon.terminal || t.ter === Datafon.terminal))
  .map(t => ({pedido: t.p, rts: t.rts || '', import: String(Math.abs(t.imp)), targeta: t.tar || '', data: t.data || ''}));
function triaCobDf(imp, ops, tics) {
  return new Promise(res => {
    const fet = Datafon.tornats(), tq = {}, srv = {};
    (tics || []).forEach(t => { if (t.t === 'P' && !tq[t.p]) tq[t.p] = t; else if (t.t === 'D') srv[t.p] = (srv[t.p] || 0) + Math.abs(t.imp); });   // 5.60: del servidor (totes les caixes)
    Object.keys(srv).forEach(p => { fet[p] = Math.max(fet[p] || 0, srv[p]); });   // la mateixa devolució pot ser a tots dos llocs
    // 5.64 (17/12/2026, l'usuari: «salen todos los que se han tornado, solo tendrían de salir los que faltan devolver»): els ja tornats no surten
    ops = ops.filter(o => !(fet[o.pedido] && (parseFloat(o.import) || 0) - fet[o.pedido] < imp - 0.004));
    const m = document.createElement('div'); m.className = 'modal on'; m.style.zIndex = '60';
    const fila = (o, i) => {
      // 5.63 (17/12/2026, Redsys TPV-PC0009 «no se puede crear una devolución de importe mayor a la operación original»): el que ja s'ha tornat d'aquell cobrament també compta
      const ja = fet[o.pedido], v = parseFloat(o.import) || 0, curt = v - (ja || 0) < imp - 0.004;
      return `<button type="button" class="mrow" data-i="${i}" style="font-size:19px;padding:10px 12px;margin:4px 0;width:100%;text-align:left;color:#000${curt ? ';opacity:.45' : ''}"${curt ? ' disabled' : ''}>💳 <b>${esc(es(v))} €</b> · ${esc(String(o.data || '').replace(/^(\d{4})-(\d\d)-(\d\d)/, '$3/$2/$1'))} · ${esc(String(o.targeta || '').replace(/^\*+/, '****'))}`
        + (tq[o.pedido] ? ` · <b>tiquet nº ${esc(tq[o.pedido].doc)}</b> <small>(Z${esc(tq[o.pedido].z)})</small>` : '')
        + ` <small>(pedido ${esc(o.pedido)})</small>${ja ? ` <b style="color:#b00020">· ja tornat ${esc(es(ja))} €</b>` : ''}${curt ? ' <small>· ' + (ja ? 'ja no queda prou per tornar' : 'menys que la devolució') + '</small>' : ''}</button>`;
    };
    m.innerHTML = '<div class="box" style="max-width:640px;color:#000"><h2 style="margin-top:0">💳 TORNAR ' + esc(es(imp)) + ' € A LA TARGETA</h2><p>Toca el cobrament que es torna (el de la targeta del client):</p>'
      + '<input id="dfCerca" placeholder="Busca: import o últimes xifres de la targeta" style="width:100%;font-size:19px;padding:8px;box-sizing:border-box">'
      + '<div id="dfOps" style="max-height:55vh;overflow:auto;margin-top:6px">' + (ops.length ? ops.map(fila).join('') : '<p>No hi ha cap cobrament amb targeta per tornar aquest import.</p>') + '</div>'
      + '<p><button type="button" class="sec" data-x="1" style="font-size:18px;padding:10px 18px">CANCEL·LAR</button></p></div>';
    document.body.appendChild(m);
    const q = m.querySelector('#dfCerca');
    q.oninput = () => { const t = q.value.trim().replace(',', '.'); m.querySelectorAll('[data-i]').forEach(b => { const o = ops[+b.dataset.i]; b.style.display = !t || String(o.import).includes(t) || String(o.targeta).endsWith(t) || String(o.pedido).includes(t) ? '' : 'none'; }); };
    m.onclick = e => { if (e.target.closest('[data-x]')) { m.remove(); res(null); return; } const b = e.target.closest('[data-i]'); if (!b || b.disabled) return; m.remove(); res(ops[+b.dataset.i]); };
    setTimeout(() => q.focus(), 30);
  });
}
$('devDf').onclick = async () => {
  if (cobrant) return; const fo = devDfForma(); if (!fo) return;
  const imp = r2(-total()); if (!(imp > 0)) return;
  $('devErr').textContent = '';
  let ja = dfDevJa && Math.abs(dfDevJa.imp - imp) < 0.005 ? dfDevJa : null;
  if (ja && !await siNo('Ja s\'han tornat ' + es(ja.imp) + ' € a la targeta (pedido ' + ja.ped + ') sense gravar el tiquet.\n\nÉs aquesta devolució?')) ja = null;
  if (!ja) {
    $('devErr').textContent = '💳 Buscant els cobraments del datàfon…';
    // 5.84 (19/12/2026, l'usuari: «en devoluciones no hace nada y nos echa del programa»): el programa del banc (fnDllOperConsulta) cau i tanca
    // fleca360 quan hi ha molts cobraments. La llista surt dels cobraments que la Caixa ja guarda amb cada tiquet (tpw_tic_targeta)
    cobrant = true; let tics = null; try { const j = await fetchT('api.php?a=df_tiquets', {}, 10000).then(x => x.json()); if (j && j.ok) tics = j.l || []; } catch (e) {} cobrant = false;
    $('devErr').textContent = '';
    if (!tics) { $('devErr').textContent = '💳 No es poden llegir els cobraments amb targeta (sense connexió). Torna-ho a provar.'; return; }
    let l = {ok: 1, ops: dfOpsTic(tics)};
    if (Datafon.prova || !tics.length) { cobrant = true; l = await Datafon.ops(31); cobrant = false; }   // datàfon de mentida, o cap cobrament guardat encara
    if (!l || !l.ok) { $('devErr').textContent = '💳 ' + ((l && l.error) || 'No es poden llegir els cobraments del datàfon.'); return; }
    const o = await triaCobDf(imp, l.ops || [], tics); if (!o) return;
    // 5.62 (17/12/2026, l'usuari: «cuando haces la devolución ya no ha de preguntar sí o no»): tocar el cobrament de la llista ja torna
    cobrant = true; const r = await Datafon.torna(imp, o.pedido, o.rts, 'D' + (D.term || 0) + '-' + Date.now().toString(36).toUpperCase()); cobrant = false;
    if (r.ok) ja = {imp, ped: r.pedido || o.pedido, ped0: o.pedido, r: Object.assign({}, r, {targeta: r.targeta || o.targeta})};   // 5.63: la resposta de la devolució no porta la targeta (venia buida)
    else if (r.denegada) { await avisGran('DEVOLUCIÓ DENEGADA\n' + (r.motiu || '')); $('devErr').textContent = '💳 Devolució denegada: ' + (r.motiu || ''); return; }
    else if (r.dubte && await siNo('💳 ' + (r.error || 'El datàfon no ha contestat.') + '\n\nMira el datàfon i el rebut: la devolució diu AUTORITZADA?')) ja = {imp, ped: o.pedido, r: {manual: 1, pedido: o.pedido, targeta: o.targeta}};
    else { $('devErr').textContent = '💳 ' + (r.error || 'El datàfon no ha fet la devolució.'); return; }
    dfDevJa = ja;
  }
  cobrant = true; const err = await cobraTicket(+fo.c, 0, false, {devol: {targeta: ja.ped, texto: $('devTxt').value}, df: dfInfo(Object.assign({}, ja.r || {}, {pedido: ja.ped0 || ja.ped}), -imp)}); cobrant = false;   // 5.60: el pedido del cobrament ORIGINAL
  if (err) { $('devErr').textContent = err + ' · LA TARGETA JA ESTÀ TORNADA: torna a tocar 💳 TORNAR A LA TARGETA (no es tornarà a fer).'; return; }
  dfDevJa = null; shut('mDev');
};
// Codi únic (UUID) de cada tiquet: si el servidor el grava però la resposta es perd, en tornar a cobrar el MATEIX tiquet
// s'envia el mateix codi i el servidor no el grava dos cops. Si el tiquet canvia (línies, client, forma...), codi nou.
let ticUuid = null;
function nouUuid() {
  if (crypto.randomUUID) return crypto.randomUUID();
  const b = crypto.getRandomValues(new Uint8Array(16)); b[6] = (b[6] & 15) | 64; b[8] = (b[8] & 63) | 128;
  const h = [...b].map(x => x.toString(16).padStart(2, '0')).join('');
  return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
}
function cosTicket(cobro, efectivo, extra) {   // 4.51: el tiquet de la pantalla, per enviar-lo (també des de la cua del CashDro)
  return Object.assign({cajero: cajero.c, cliente: cli && !cli.ext ? cli.c : null, cliext: cli && cli.ext ? cli.ext : null, tarifa, cobro, efectivo, parking: parkRef, enc: encRef ? encRef.doc : null, clave_ofer: ofertaClau || '', lineas: lines.map(l => ({art: l.art, can: l.can, pre: l.pre, tar: l.tar, man: l.man}))}, extra || {});
}
async function cobraTicket(cobro, efectivo, imp, extra, w0) { if (fitRef) return 'Estàs fent una fitxa: no es pot cobrar.';
  const w = w0 || (imp ? window.open('', '_blank') : null);   // s'obre ara, amb el clic (si s'obre després d'esperar el servidor, el navegador la bloqueja)
  const body = cosTicket(cobro, efectivo, extra);
  const sig = JSON.stringify([body.cliente, body.tarifa, body.cobro, body.parking, body.enc, body.lineas, body.devol || null]);   // l'efectiu entregat no compta: és el mateix tiquet
  if (!ticUuid || ticUuid.sig !== sig) ticUuid = {sig, id: nouUuid()};
  body.uuid = ticUuid.id;
  if (!body.df && dfJa && dfJa.r && cobro !== null && dfUsa((D.cobros || []).find(c => +c.c === +cobro))) body.df = dfInfo(dfJa.r, dfJa.imp);   // 5.60: fora de sig
  body.prep = lines.map(l => ({n: l.nota || '', ja: l.ja || 0}));   // 4.36: per a la tauleta de cafeteria o cuina (fora de sig: no canvia el tiquet)
  const viva = await feTanca(); if (viva) body.viva = viva;   // 4.37
  // ja sense connexió: s'espera poc (si el servidor no contesta en 4 s, es guarda a la caixa)
  let resp; try { resp = await fetchT('api.php?a=cobrar', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify(body)}, senseXarxa ? 4000 : 20000); }
  catch (e) {
    avisXarxa(true);
    const no = noOffline(cobro, extra);
    if (no) { if (w) w.close(); return 'Sin conexión con el servidor: ' + no + ' no se pueden hacer sin conexión. El ticket NO se ha guardado.'; }
    return guardaOffline(body, cobro, efectivo, w);
  }
  let r; try { r = await resp.clone().json(); }
  catch (e) { if (w) w.close(); let t = ''; try { t = (await resp.text()).slice(0, 160); } catch (x) {} return 'Error del servidor (' + resp.status + ')' + (t ? ': ' + t : ''); }
  if (!r.ok && r.oferta) {   // 3.13: diada / oferta plena → codi d'administrador i es torna a enviar el mateix tiquet
    const c = await clauOferta(r); if (!c) { if (w) w.close(); return r.error || 'Error'; }
    return cobraTicket(cobro, efectivo, imp, Object.assign({}, extra || {}, {clave_ofer: c}), w);   // la mateixa finestra d'imprimir
  }
  if (!r.ok) { if (w) w.close(); return r.error || 'Error'; }
  ticUuid = null;
  if (senseXarxa) avisXarxa(false);
  shut('mPay'); shut('mForma'); last = r;
  // 4.96: el calaix ja s'ha obert al donar el canvi, o no cal (cobrat sense efectiu); si no (devolució, CashDro...), com abans
  const calaix = !calaixFet && (+efectivo > 0 || !!(extra && extra.devol && !extra.devol.targeta)); calaixFet = false;   // 5.35: la devolució a la targeta no obre el calaix
  if (w) w.location = 'ticket.php?z=' + r.z + '&doc=' + r.doc + '&print=1&nocal=1';
  if (calaix) obreCalaix(false);   // 5.87: imprimir no obre mai el calaix: s'obre a part, només si hi ha efectiu
  if (!r.tornat) visorFi(+r.pagar, cobro === null ? +r.cambio : 0, cobro === null ? r2(+efectivo || 0) : null);
  feDeixa(); netejaTicket();
  toast('Z' + r.z + ' · tiquet nº ' + r.doc + (r.tornat ? (r.targeta ? ' · TORNAT A LA TARGETA ' : ' · DEVOLUCIÓ: TORNAR ') + es(r.tornat) + ' €' : ' · ' + es(r.pagar) + ' €' + (cobro === null && r.cambio > 0 ? ' · CANVI ' + es(r.cambio) + ' €' : '')), 5000);
  if (r.feErr) avis('El ticket está cobrado (nº ' + r.doc + '), pero NO se ha podido enviar a preparar. Avisa de palabra.');
  seguentDependenta();
  if (cuaLlegeix().length) enviaCua();   // si n'hi ha de guardats sense connexió, ara que hi ha connexió
  return '';
}
function netejaTicket() { lines = []; sel = -1; buf = ''; parkRef = null; encRef = null; ofertaClau = ''; setCli(null); pintaTicket(); refrescaParking(); }
// ---------- 2.80: CLIENT DE FACTURACIÓ → ALBARÀ DE VENDA a l'Oficina (no compta a les vendes de la caixa) ----------
// En acabar, l'albarà amb les condicions del client (preus de la seva tarifa). Després: «¿Cobra ahora?» → moviment de FACTURACIÓ a la caixa
// (entrada d'efectiu) + ENTREGA A COMPTE a l'Oficina, que es descomptarà quan se li faci la factura.
let albFent = false;
// Tria d'una forma de cobrament amb botons grans (per al cobrament d'albarans): torna el codi, o null si es cancel·la
function triaForma(tit, l) {
  return new Promise(res => {
    const m = document.createElement('div'); m.className = 'modal on'; m.style.zIndex = '60';
    m.innerHTML = '<div class="box" style="max-width:520px"><h2 style="margin-top:0">' + esc(tit) + '</h2>'
      + '<div style="max-height:60vh;overflow:auto">' + l.map(f => `<button type="button" class="mrow" data-f="${f.c}" style="font-size:19px;padding:12px;margin:4px 0;width:100%;text-align:left">${f.c ? '💳 ' : '💶 '}${esc(f.d)}</button>`).join('') + '</div>'   // 2.86: en llistat (com els tiquets)
      + '<p><button type="button" class="sec" data-f="x" style="font-size:18px;padding:10px 18px">Cancelar</button></p></div>';
    document.body.appendChild(m);
    m.onclick = e => { const b = e.target.closest('[data-f]'); if (!b) return; m.remove(); res(b.dataset.f === 'x' ? null : +b.dataset.f); };
  });
}
async function albaraClient() {
  if (albFent) return;
  // 5.132: con devoluciones (líneas en negativo) sí: se descuentan de los albaranes de hoy del cliente (el servidor no deja nada en negativo)
  if (total() === 0 || (total() < 0 && !lines.some(l => +l.can < 0))) { await avis('Un albarán de venta ha de tener importe.'); return; }
  if (!await siNo('Cliente de facturación: ' + cli.n + '.\n¿Hacer ALBARÁN DE VENTA con sus precios?')) return;
  albFent = true;
  const nom = cli.n, ext = cli.ext;
  const j = await apiPost('albara_cli', {cajero: cajero.c, cliext: ext, lineas: lines.map(l => ({art: l.art, can: l.can, pre: l.pre}))});
  albFent = false;
  if (!j || j.error) { await avis((j && j.error) || 'No se pudo hacer el albarán.'); return; }
  const vA = await feTanca(); if (vA && feSig(vA) !== FL.sig && (vA.ls.length || FL.env)) await feEnvia(FL, vA, feSig(vA));   // 4.37: els clients de facturació també prenen cafè
  feDeixa(); netejaTicket();
  const ref = j.serie + '-' + j.num;
  // 5.132: una devolució no fa albarà en negatiu: es descompta dels albarans d'avui del client (primer viatge, després el 2n i el 3r)
  if (j.dev && !(+j.total > 0)) await avis('Devolución descontada del albarán ' + ref + ' de ' + nom + ' (y de los otros viajes de hoy si hacía falta).');
  else await albaraCobra(j, ref, nom, ext);
  // 2.88 (l'usuari): en acabar, imprimir l'albarà com un tiquet de la botiga, amb el nom del client
  if (await siNo('ALBARÁN ' + ref + ' · ' + nom + '\n\n¿Imprimir el albarán?'))
    window.open('albtic.php?any=' + j.any + '&k=' + encodeURIComponent(j.k) + '&caj=' + encodeURIComponent(cajero.n || '') + '&print=1', '_blank');
}
// 5.113 (21/12/2026, l'usuari: «para caixa pagar albaranes ha de ser igual que un encargo o un ticket»): el cobrament de l'albarà obre la
// mateixa pantalla de cobrament del tiquet (EFECTIU ple amb el total, CAIXA, canvi, DATÀFON, CashDro; 0 + CAIXA = les altres formes).
// CANCEL·LAR = sense cobrar (anirà a la seva factura). Abans: «¿El cliente PAGA AHORA?», llista de formes i import a part (albaraCobraVell).
function albaraCobra(j, ref, nom, ext) {
  return new Promise(async res => {
    let fl = [{c: 0, d: 'EFECTIVO'}]; try { const fr = await api('albara_formes', ''); if (Array.isArray(fr) && fr.length) fl = fr; } catch (e) {}
    const formes = fl.filter(x => +x.c !== 0).map(x => ({c: +x.c, n: x.d}));   // l'efectiu és el de la pantalla; les altres, a 0 + CAIXA
    const imp = r2(+j.total || 0); let fet = 0, acabat = false;
    if (!(imp > 0)) { res(); return; }
    const crida = (forma, importe, arr) => apiPost('albara_cobra', {cajero: cajero.c, any: j.any, k: j.k, cli: ext.c, importe: importe, forma: forma, arrod5: arr || 0});
    abreCobro({lbl: 'ALBARÀ ' + ref, t: imp, sub: nom, formes: formes, cd: 1,
      tanca: () => { if (acabat) return; acabat = true; toast('Albarán ' + ref + ' · ' + nom + ' · ' + (fet ? 'cobrado ' + es(fet) + ' € de ' : '') + es(imp) + ' €' + (fet ? '' : ' (sin cobrar: irá a su factura)'), 6000); res(); },
      paga: async (forma, efe, _imp, extra) => {
        const cash = fet || (forma === null ? imp : Math.min(r2(efe || 0), imp)), rest = r2(imp - cash);
        if (forma === null && rest > 0) return 'Ja s\'han cobrat ' + es(fet) + ' € en efectiu: falten ' + es(rest) + ' €. Posa 0 i tria com es paga la resta.';
        if (cash > 0 && !fet) { const c = await crida(0, cash, extra && extra.arrod5 ? r2(imp - baix5(imp)) : 0); if (!c || c.error) return (c && c.error) || 'Error'; fet = cash; }
        if (rest > 0) { const c = await crida(forma, rest); if (!c || c.error) return (cash > 0 ? 'Efectiu cobrat (' + es(cash) + ' €); la resta no: ' : '') + ((c && c.error) || 'Error'); }
        acabat = true; shut('mPay'); shut('mForma');
        try { visorFi(imp, forma === null ? Math.max(0, r2(efe - imp)) : 0, forma === null ? r2(+efe || 0) : null); } catch (e) {}
        toast('Albarán ' + ref + ' · cobrado ' + es(imp) + ' €' + (forma === null && efe > imp ? ' · canvi ' + es(r2(efe - imp)) + ' €' : ''), 6000);
        res(); return '';
      }});
  });
}
async function albaraCobraVell(j, ref, nom, ext) {
  if (await siNo('ALBARÁN ' + ref + ' · ' + nom + ' · ' + es(j.total) + ' €\n\n¿El cliente PAGA AHORA? (queda como cobro de este albarán)')) {
    // com paga: les mateixes formes que els tiquets (efectiu → caixa de la botiga; la resta → compte de Tipus Moviments)
    let formes = [{c: 0, d: 'EFECTIVO'}]; try { const fr = await api('albara_formes', ''); if (Array.isArray(fr) && fr.length) formes = fr; } catch (e) {}
    const forma = formes.length > 1 ? await triaForma('¿CÓMO PAGA? · albarán ' + ref, formes) : 0;
    if (forma === null) { toast('Albarán ' + ref + ' · ' + nom + ' · ' + es(j.total) + ' € (sin cobrar: irá a su factura)', 6000); return; }
    const v = await demana('IMPORTE QUE PAGA (albarán ' + es(j.total) + ' €)', String(j.total).replace('.', ','), 'num', 10);
    const imp = v === null ? 0 : r2(parseFloat(String(v).replace(',', '.')) || 0);
    if (imp > 0) {
      const c = await apiPost('albara_cobra', {cajero: cajero.c, any: j.any, k: j.k, cli: ext.c, importe: imp, forma});
      if (!c || c.error) { await avis('El albarán ' + ref + ' está hecho, pero NO se ha cobrado: ' + ((c && c.error) || 'error') + '\nSe puede cobrar en la Oficina (Cobro albarán).'); return; }
      toast('Albarán ' + ref + ' · cobrado ' + es(imp) + ' € (movimiento de facturación)', 6000);
      return;
    }
  }
  toast('Albarán ' + ref + ' · ' + nom + ' · ' + es(j.total) + ' € (sin cobrar: irá a su factura)', 6000);
}

// ---------- COBRAR SENSE CONNEXIÓ (fases 3 i 4, 2.44 · 21/11/2026) ----------
// Si el servidor no contesta, el tiquet es guarda en aquest aparell (localStorage), s'imprimeix aquí mateix amb una referència
// provisional (T2-OFF-0015) i, quan torna la connexió, s'envia sol: el servidor li dona el número real a la Z oberta, amb la data,
// l'hora i els preus de quan es va fer. Només efectiu o targeta: encàrrecs, crèdit, aparcats i devolucions necessiten el servidor.
const CUA = 'tpv_cua_off', CUA_N = 'tpv_cua_n';
function cuaLlegeix() { try { const l = JSON.parse(localStorage.getItem(CUA) || '[]'); return Array.isArray(l) ? l : []; } catch (e) { return []; } }
function cuaDesa(l) { localStorage.setItem(CUA, JSON.stringify(l)); }   // si no es pot (navegador privat, ple...) llença l'error
function noOffline(cobro, extra) {   // '' = es pot fer sense connexió; si no, què és el que no es pot
  if (extra && extra.devol) return 'las devoluciones';
  if (encRef) return 'los encargos';
  if (parkRef) return 'los tickets aparcados';
  if (total() <= 0) return 'los tickets sin importe';
  if (cobro !== null && cobro !== undefined) { const o = D.cobros.find(c => +c.c === +cobro); if (!o || +o.c === 1 || +o.cli === 1) return 'el crédito y los cobros con cliente'; }
  return '';
}
const dosD = n => String(n).padStart(2, '0');
const imp2 = v => r2(v).toFixed(2).replace('.', ',');
function guardaOffline(body, cobro, efectivo, w) {
  const ara = new Date(), fec = ara.getFullYear() + '-' + dosD(ara.getMonth() + 1) + '-' + dosD(ara.getDate()), hor = dosD(ara.getHours()) + ':' + dosD(ara.getMinutes()) + ':' + dosD(ara.getSeconds());
  let n = 0; try { n = parseInt(localStorage.getItem(CUA_N) || '0', 10) || 0; } catch (e) {}
  n++; const ref = 'T' + (D.term || 0) + '-OFF-' + String(n).padStart(4, '0');
  const t = total(), o = cobro ? D.cobros.find(c => +c.c === +cobro) : null, efe = r2(+efectivo || 0);
  const e = {uuid: body.uuid, ref, fec, hor, botiga: D.botiga || '', t, efe, camb: o ? 0 : r2(efe - t), cob: o ? o.n : '', caj: cajero ? cajero.n : '', cli: cli ? (cli.n || '') : '',
             lin: lines.map(l => ({d: l.d, can: l.can, pre: l.pre, imp: impL(l)})), body: Object.assign({}, body, {offline: {fec, hor, ref}})};
  try { const l = cuaLlegeix(); l.push(e); cuaDesa(l); localStorage.setItem(CUA_N, String(n)); }
  catch (x) { if (w) w.close(); return 'Sin conexión y este aparato no puede guardar el ticket (' + x.message + '). El ticket NO se ha guardado.'; }
  ticUuid = null; shut('mPay'); shut('mForma'); last = {off: e};
  if (w) imprimeOffline(w, e);
  visorFi(t, o ? 0 : e.camb, o ? null : efe);
  if (body.viva && body.viva.ls.length && feSig(body.viva) !== FL.sig) avis('Sin conexión: lo que hay que preparar no ha llegado a la tablet. Avisa de palabra.');   // 4.37
  feDeixa(); netejaTicket(); pintaCua();
  toast('SIN CONEXIÓN · ticket guardado ' + ref + ' · ' + es(t) + ' €' + (!o && e.camb > 0 ? ' · CAMBIO ' + es(e.camb) + ' €' : '') + ' · se enviará al volver la conexión', 6000);
  seguentDependenta();
  return '';
}
// El mateix paper que ticket.php, fet aquí (sense servidor). Capçalera i peu: la Configuració Tiquet (D.tic, de la còpia).
function imprimeOffline(w, e) {
  const T = D.tic || {}, q = v => String(+(+v).toFixed(3)).replace('.', ',');
  const lin = e.lin.map(l => `<tr><td colspan="2">${esc(l.d)}</td></tr><tr><td>${q(l.can)} x ${imp2(l.pre)}</td><td class="r">${imp2(l.imp !== undefined ? l.imp : l.can * l.pre)}</td></tr>`).join('');
  const peu = (T.pie && T.pie.length ? T.pie : ['IVA incluido · Gracias por su visita']).map(esc).join('<br>');
  w.document.write(`<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Ticket ${esc(e.ref)}</title>
<style>body{font:13px/1.35 "Courier New",monospace;width:72mm;margin:6px auto;color:#000}h1{font-size:16px;text-align:center;margin:0 0 4px}.c{text-align:center}hr{border:0;border-top:1px dashed #000}table{width:100%;border-collapse:collapse}td{padding:1px 0;vertical-align:top}.r{text-align:right;white-space:nowrap}.t{font-size:17px;font-weight:bold}@media print{.np{display:none}}</style></head>
<body><h1>${esc(T.tit || D.nombre || '')}</h1><div class="c">${(T.cab || []).map(esc).join('<br>')}${T.nif ? ((T.cab || []).length ? '<br>' : '') + 'NIF: ' + esc(T.nif) : ''}</div>
<div class="c">${e.fec.split('-').reverse().join('/')} ${esc(e.hor.slice(0, 5))} · Ticket ${esc(e.ref)}<br>Le atendió: ${esc(e.caj)}${e.cli ? '<br>Cliente: ' + esc(e.cli) : ''}</div><hr>
<table>${lin}</table><hr><table><tr class="t"><td>TOTAL</td><td class="r">${imp2(e.t)} €</td></tr>
${e.cob ? `<tr><td>Cobro</td><td class="r">${esc(e.cob)}</td></tr>` : `<tr><td>Entregado</td><td class="r">${imp2(e.efe)}</td></tr><tr><td>Cambio</td><td class="r">${imp2(e.camb)}</td></tr>`}</table><hr>
<div class="c">${peu}</div><p class="np c"><button onclick="window.print()">Imprimir</button></p><script>onload=()=>{print()}<\/script></body></html>`);
  w.document.close();
}
// Envia els guardats, d'un en un i per ordre. Si un dona error (p. ex. un article esborrat), es queda a la llista amb l'error i se segueix.
let enviant = false;
async function enviaCua() {
  if (enviant || !D) return; enviant = true;
  try {
    for (const e of cuaLlegeix().filter(x => x.botiga === (D.botiga || ''))) {
      let resp; try { resp = await fetchT('api.php?a=cobrar', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify(e.body)}, 15000); }
      catch (x) { avisXarxa(true); break; }
      if (resp.status === 401) break;                        // sessió caducada: quan es torni a entrar
      let r = null; try { r = await resp.clone().json(); } catch (x) { try { r = {error: 'Error del servidor (' + resp.status + '): ' + (await resp.text()).slice(0, 120)}; } catch (y) {} }
      const l = cuaLlegeix(), i = l.findIndex(x => x.uuid === e.uuid); if (i < 0) continue;
      if (r && r.ok) { l.splice(i, 1); toast('Enviado ' + e.ref + ' → Z' + r.z + ' · tiquet nº ' + r.doc, 3000); }
      else { l[i].err = (r && r.error) || 'Error del servidor (' + resp.status + ')'; l[i].intents = (l[i].intents || 0) + 1; }
      try { cuaDesa(l); } catch (x) {}
    }
  } finally { enviant = false; pintaCua(); }
}
// Avís taronja: quants n'hi ha per enviar (tocar-lo = la llista, amb els errors)
function pintaCua() {
  const l = cuaLlegeix(), meus = l.filter(x => x.botiga === (D && D.botiga || '')), err = meus.filter(x => x.err).length, altres = l.length - meus.length;
  let a = $('avCua');
  if (!a) { a = document.createElement('div'); a.id = 'avCua'; a.style.cssText = 'position:fixed;left:50%;top:44px;transform:translateX(-50%);z-index:999;background:#e07000;color:#fff;font:700 15px system-ui,sans-serif;padding:5px 14px;border-radius:6px;box-shadow:0 2px 8px #0006;cursor:pointer;display:none'; a.onclick = veureCua; document.body.appendChild(a); }
  a.textContent = '📤 ' + meus.length + (meus.length === 1 ? ' ticket sin conexión' : ' tickets sin conexión') + ' pendiente' + (meus.length === 1 ? '' : 's') + ' de enviar' + (err ? ' · ' + err + ' con error (toca para ver)' : '') + (altres ? ' · ' + altres + ' de otra tienda' : '');
  a.style.display = meus.length || altres ? '' : 'none';
}
// Llista dels guardats (tocar l'avís taronja). Els que donen error es poden DESCARTAR (2.46): contrasenya de qui té el permís
// de tancar caixa (o la llave maestra); queda al registre d'activitat amb el que portava, per refer-lo si cal.
let cuaDesc = null;
function veureCua() {
  const l = cuaLlegeix(); if (!l.length) return;
  let m = $('mCua');
  if (!m) {
    document.body.insertAdjacentHTML('beforeend', '<div class="modal" id="mCua"><div class="box" style="max-width:760px"><h2>Tickets guardados sin conexión</h2><div id="cuaL" style="max-height:50vh;overflow:auto"></div>'
      + '<div id="cuaD" style="display:none;margin-top:10px;padding:10px;border:2px solid #c00;border-radius:6px"><p id="cuaDT" style="margin:0 0 8px"></p>'
      + '<p style="margin:0 0 8px">Contraseña de <b id="cuaDQ"></b> (con permiso de cerrar caja) o la llave maestra:</p>'
      + '<input type="text" class="pwd" id="cuaDC" inputmode="numeric" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="font-size:22px;width:220px"> <button type="button" id="cuaDOk" class="bad" style="font-size:18px;padding:10px 16px">DESCARTAR</button> <button type="button" id="cuaDNo" class="sec" style="font-size:18px;padding:10px 16px">No</button><p class="err" id="cuaDE"></p></div>'
      + '<p style="margin-top:12px"><button type="button" id="cuaEnv" style="font-size:18px;padding:10px 16px">📤 ENVIAR AHORA</button> <button type="button" class="sec" id="cuaTanca" style="font-size:18px;padding:10px 16px">Volver a la caja</button></p></div></div>');
    m = $('mCua');
    $('cuaTanca').onclick = () => shut('mCua');
    $('cuaEnv').onclick = async () => { if (senseXarxa) { toast('Sin conexión: se enviarán cuando vuelva'); return; } await enviaCua(); pintaLlistaCua(); };
    $('cuaL').onclick = e => { const b = e.target.closest('[data-desc]'); if (!b) return; obreDescarta(b.dataset.desc); };
    $('cuaDNo').onclick = () => { cuaDesc = null; $('cuaD').style.display = 'none'; };
    $('cuaDOk').onclick = descarta;
    $('cuaDC').onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); descarta(); } };
  }
  cuaDesc = null; $('cuaD').style.display = 'none'; pintaLlistaCua(); open('mCua');
  if (!senseXarxa) enviaCua().then(pintaLlistaCua);
}
function pintaLlistaCua() {
  const l = cuaLlegeix();
  if (!l.length) { shut('mCua'); return; }
  $('cuaL').innerHTML = '<table style="width:100%;border-collapse:collapse;font-size:16px">' + l.map(e => {
    const altra = e.botiga !== (D.botiga || '');
    return `<tr style="border-bottom:1px solid #ddd"><td style="padding:6px 4px"><b>${esc(e.ref)}</b><br><small>${esc(e.fec.split('-').reverse().join('/') + ' ' + e.hor.slice(0, 5))} · ${esc(e.caj)}</small></td>`
      + `<td style="text-align:right;padding:6px 4px;white-space:nowrap"><b>${es(e.t)} €</b><br><small>${esc(e.cob || 'Efectivo')}</small></td>`
      + `<td style="padding:6px 4px">${altra ? '<small>De otra tienda: se envía al entrar en ella</small>' : e.err ? '<span style="color:#c00">⚠ ' + esc(e.err) + '</span>' : '<small>Pendiente de enviar</small>'}</td>`
      + `<td style="padding:6px 4px">${!altra && e.err ? `<button type="button" class="bad" data-desc="${esc(e.uuid)}">Descartar…</button>` : ''}</td></tr>`;
  }).join('') + '</table>';
}
function obreDescarta(uuid) {
  const e = cuaLlegeix().find(x => x.uuid === uuid); if (!e) return;
  cuaDesc = uuid; $('cuaDE').textContent = ''; $('cuaDC').value = '';
  $('cuaDT').innerHTML = '<b>Descartar ' + esc(e.ref) + ' (' + es(e.t) + ' €)?</b> El ticket NO quedará grabado en la caja: si se cobró, hay que volver a hacerlo. Queda anotado en el registro de la Oficina.';
  $('cuaDQ').textContent = cajero ? cajero.n : '—';
  $('cuaD').style.display = ''; setTimeout(() => $('cuaDC').focus(), 30);
}
async function descarta() {
  const e = cuaLlegeix().find(x => x.uuid === cuaDesc); if (!e) return;
  if (senseXarxa) { $('cuaDE').textContent = 'Sin conexión no se puede descartar.'; return; }
  $('cuaDOk').disabled = true;
  let j; try { j = await (await fetchT('api.php?a=off_descartar', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF},
    body: JSON.stringify({cajero: cajero ? cajero.c : 0, clave: $('cuaDC').value, uuid: e.uuid, ref: e.ref, fec: e.fec, hor: e.hor, total: e.t, err: e.err || '',
      lin: e.lin.map(x => x.can + 'x ' + x.d + ' ' + imp2(x.pre)).join(', ')})}, 12000)).json(); }
  catch (x) { j = {error: 'Sin conexión con el servidor.'}; }
  $('cuaDOk').disabled = false;
  if (!j.ok) { $('cuaDE').textContent = j.error || 'Error'; $('cuaDC').value = ''; return; }
  try { cuaDesa(cuaLlegeix().filter(x => x.uuid !== e.uuid)); } catch (x) {}
  toast(j.ja ? e.ref + ' ya estaba grabado (Z' + j.z + ' · tiquet nº ' + j.doc + '): quitado de la lista' : e.ref + ' descartado (anotado en el registro)', 5000);
  cuaDesc = null; $('cuaD').style.display = 'none'; pintaCua(); pintaLlistaCua();
}
setInterval(() => { if (D && !senseXarxa && !enviant && cuaLlegeix().length) enviaCua(); }, 60000);

// ---------- VISOR DE CLIENT (2.47 · 21/11/2026) ----------
// 1) Visor USB de 2 línies x 20 (com el tpvwin, TpvGen.MuestraVisor): el USB fa un port COM; Chrome/Edge hi escriuen amb Web Serial.
//    Mateixos codis per esborrar segons el tipus de Gestió (POS, EPSON, DSP850) i els mateixos textos: l'article al marcar-lo
//    (descripció / quantitat * preu = import), TOTAL al cobrar i els dos MISSATGES quan la caixa està parada. A més, el CANVI en acabar.
// 2) Pantalla per al client (visor.php): en un 2n monitor del mateix PC (BroadcastChannel, a l'instant) o en una tauleta (pel servidor).
// Si el visor falla o no hi és, la caixa segueix igual (mai dona error en vendre).
// var (no const): pintaTicket() el pot cridar abans d'arribar aquí
var VIS = {port: null, w: null, txt: '', fiFins: 0, fiT: null, bc: null, st: null, envT: null, ultEnv: 0, mirant: false};
const visAscii = s => String(s ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/€/g, 'E').replace(/[ñÑ]/g, c => c === 'ñ' ? 'n' : 'N').replace(/[^\x20-\x7e]/g, '?');
const vis20 = s => visAscii(s).slice(0, 20).padEnd(20, ' ');
const visNum = v => String(+(+v).toFixed(3)).replace('.', ',');
function visorAmagat() { const t = D && D.tarifas ? D.tarifas.find(x => x.c === tarifa) : null; return !!(t && t.vis); }   // tarifa «No ensenyar al visor»
async function visorConnecta(demanar) {
  if (!('serial' in navigator)) { if (demanar) toast('Este navegador no puede usar el visor USB: usa Chrome o Edge en el PC'); return false; }
  try {
    let p = null;
    if (demanar) p = await BAL.tria('vis');
    else p = await BAL.guardat('vis') || await BAL.lliure('vis');   // el que ja es va triar un altre dia: sense preguntar (mai el de la balança)
    if (!p) return false;
    if (!p.writable) await p.open({baudRate: 9600});
    VIS.port = p; VIS.w = p.writable.getWriter(); VIS.txt = '';
    visorEnvia(); if (demanar) toast('Visor conectado', 2500);
    return true;
  } catch (e) { if (demanar && e.name !== 'NotFoundError') toast('Visor: ' + e.message, 5000); return false; }
}
// 5.79 (19/12/2026, l'usuari: «en los com han de poder desconectarse»): deixa anar el port i ja no s'hi torna a connectar sol
async function visorDesconnecta() {
  const w = VIS.w, p = VIS.port; VIS.w = null; VIS.port = null; VIS.txt = '';
  if (w) { try { await w.write(new TextEncoder().encode('\x0c')); } catch (e) {} try { w.releaseLock(); } catch (e) {} }
  try { await BAL.desconnecta('vis', p); toast('Visor desconectado', 2500); } catch (e) { toast('Visor: ' + e.message, 5000); }
}
if ('serial' in navigator) navigator.serial.addEventListener('disconnect', e => { if (e.target === VIS.port) { VIS.port = null; VIS.w = null; VIS.txt = ''; } });
// Les dues línies del visor USB, a partir de l'estat
function visorLinies(s) {
  if (s.cd && s.cd.df && !s.cd.fi && !s.cd.can) return [s.cd.dev ? 'DEVOLUCION TARJETA' : 'PASE LA TARJETA', (s.cd.dev ? '- ' : 'TOTAL : ') + es(s.cd.imp)];   // 5.59: datàfon
  if (s.cd && s.cd.df) return [s.cd.fi ? 'GRACIAS' : 'TARJETA', s.cd.fi ? '' : 'NO COBRADO'];
  if (s.cd && (!s.m || s.m === 'idle')) return s.cd.can ? ['PAGO CANCELADO', ''] : s.cd.fi ? ['CASHDRO', s.cd.canvi > 0 ? 'CAMBIO : ' + es(s.cd.canvi) : 'GRACIAS'] : ['PAGUE EN CASHDRO', 'FALTA : ' + es(s.cd.falta)];   // 4.52
  if (s.m === 'lin' && s.l) return [s.l.d, visNum(s.l.can) + ' * ' + es(s.l.pre) + '= ' + es(s.l.imp)];
  if (s.m === 'tot') return ['TOTAL : ' + es(s.tot), ''];
  if (s.m === 'fi') return ['TOTAL : ' + es(s.tot), s.camb > 0 ? 'CAMBIO : ' + es(s.camb) : 'GRACIAS'];
  return [s.m1, s.m2];
}
async function visorUsb(s) {
  if (!VIS.w) return;
  const [a, b] = visorLinies(s), t = vis20(a) + vis20(b);
  if (t === VIS.txt) return; VIS.txt = t;
  const tp = (D.visor && D.visor.tipo) || 'POS';
  const pre = tp === 'DSP850' ? '\x04\x01C1X\x17\x04\x01P01\x17' : '\x0c' + (tp === 'EPSON' ? '\x1f\x01' : '\x18');
  try { await VIS.w.write(new TextEncoder().encode(pre + t)); } catch (e) { VIS.w = null; VIS.txt = ''; }
}
// Estat per a totes dues: m = idle (missatge) | lin (l'article) | tot (cobrant) | fi (cobrat, amb el canvi)
function visorEstat(s) {
  if (!D || !VIS) return;
  const v = D.visor || {};
  VIS.st = Object.assign({nom: D.nombre || '', m1: v.m1 || '', m2: v.m2 || '', media: v.media || [], idi: v.idi || 'ca', t: Date.now(), cd: VIS.cd || null}, s);   // media: imatges/vídeos de l'Oficina (2.52)
  visorEnvia();
}
// 4.52 (l'usuari: «enviar un missatge al CashDro mentre espera»: la màquina no en deixa posar cap): al visor de client, una franja amb el
// cobrament que fa el CashDro (pagui a la màquina · entrat · falta / reculli el canvi / cancel·lat). cd = {imp, ent, falta, canvi, fi, can} o null
// 5.59 (17/12/2026, l'usuari: «hacer lo que hace la pantalla, ponerla en el visor» · «como estás haciendo con la CashDro» · «una imagen
// que han de pasar la tarjeta»): mentre es cobra amb el datàfon, al visor la mateixa franja que el CashDro (cd.df) amb el que diu el banc
window.addEventListener('datafon-remot', () => { cdqPinta(); if (cob) $('payDf').style.visibility = cob.t > 0 && dfForma() ? '' : 'hidden'; dfqTreballa(); });   // 5.101: s'ha trobat el datàfon d'una altra caixa
window.addEventListener('datafon-msg', e => { const d = e.detail || {}; if (Datafon.remot) cdqPinta(); visorCd(Object.assign({df: 1, imp: Math.abs(+d.imp || 0), dev: +d.imp < 0}, d.fi ? {fi: 1} : d.can ? {can: 1} : {txt: d.txt || ''})); });
function visorCd(cd) {
  if (!D || !VIS) return;
  clearTimeout(VIS.cdT); VIS.cd = cd;
  if (cd && (cd.fi || cd.can)) VIS.cdT = setTimeout(() => visorCd(null), 7000);
  if (VIS.st) { VIS.st = Object.assign({}, VIS.st, {cd, t: Date.now()}); VIS.ultEnv = 0; visorEnvia(); } else visorEstat({m: 'idle'});
}
function visorEnvia() {
  if (!VIS.st) return;
  visorUsb(VIS.st);
  try { if (!VIS.bc && 'BroadcastChannel' in window && D.visor) VIS.bc = new BroadcastChannel('tpv-visor-' + D.visor.clau); if (VIS.bc) VIS.bc.postMessage(VIS.st); } catch (e) {}
  // tauleta: pel servidor, agrupant els canvis (si no hi ha cap tauleta mirant, com a molt cada 20 s, per saber si n'hi ha)
  clearTimeout(VIS.envT);
  VIS.envT = setTimeout(async () => {
    if (senseXarxa || (!VIS.mirant && Date.now() - VIS.ultEnv < 20000)) return;
    VIS.ultEnv = Date.now();
    try { const r = await fetchT('api.php?a=visor_estat', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify(VIS.st)}, 5000);
          const tx = await r.text(); let j = {}; try { j = JSON.parse(tx); } catch (e) { j = {error: 'HTTP ' + r.status + ' ' + tx.slice(0, 80)}; }
          VIS.mirant = !!j.mirant; VIS.res = {h: new Date(), ok: !!j.ok, e: j.error || '', ter: j.ter}; }   // 3.86: per veure-ho al botó Visor
    catch (e) { VIS.res = {h: new Date(), ok: false, e: e.message || 'sin respuesta'}; }
  }, 250);
}
function visorTicket() {
  if (!D || !VIS) return;
  if (!lines.length) { if (Date.now() < VIS.fiFins) return; visorEstat({m: 'idle'}); return; }   // acabat de cobrar: es deixa veure el canvi uns segons
  VIS.fiFins = 0;
  if (visorAmagat()) { visorEstat({m: 'idle'}); return; }
  const iSel = sel >= 0 && sel < lines.length ? sel : lines.length - 1, l = lines[iSel];
  visorEstat({m: 'lin', sel: iSel, l: {d: l.d, can: l.can, pre: l.pre, imp: impL(l)}, ls: lines.map(x => ({d: x.d, can: x.can, pre: x.pre, imp: impL(x)})), tot: total()});
}
function visorTotal(t, ent, camb) {
  if (visorAmagat()) return;
  visorEstat({m: 'tot', tot: t, ent: ent === undefined ? null : ent, camb: camb || 0, ls: lines.map(x => ({d: x.d, can: x.can, pre: x.pre, imp: impL(x)}))});
}
function visorFi(tot, camb, ent) {
  if (visorAmagat()) { visorEstat({m: 'idle'}); return; }
  VIS.fiFins = Date.now() + 5000;   // 3.88 (l'usuari): 5 s; si mentrestant es marca un article, el visor passa al tiquet nou (visorTicket)
  visorEstat({m: 'fi', tot, camb: r2(camb || 0), ent, ls: (VIS.st && VIS.st.ls) || []});   // 3.87: les línies del tiquet es queden a la vista
  clearTimeout(VIS.fiT); VIS.fiT = setTimeout(() => { VIS.fiFins = 0; if (!lines.length) visorEstat({m: 'idle'}); }, 5000);
}
function visorUrl() { return new URL('visor.php?k=' + encodeURIComponent(D.visor.clau), location.href).href; }
// 5.66: el Visor s'obre des de Gestió › COMUNICACIONS (caja.php?visor=1)
if (new URLSearchParams(location.search).get('visor')) { try { history.replaceState(null, '', 'caja.php'); } catch (e) {} setTimeout(() => $('btnVisor').onclick(), 600); }
$('btnVisor').onclick = () => {
  let m = $('mVis');
  if (!m) {
    document.body.insertAdjacentHTML('beforeend', '<div class="modal" id="mVis"><div class="box" style="max-width:640px"><h2>Visor de cliente</h2>'
      + '<p><b>Visor USB</b> (el pequeño de 2 líneas): <span id="visEst"></span><br><button type="button" id="visUsb" style="font-size:18px;padding:10px 16px;margin-top:6px">🔌 CONECTAR VISOR USB</button> <button type="button" id="visUsbNo" style="font-size:18px;padding:10px 16px;margin-top:6px;background:#fde7e5;color:#000;border:2px solid #b3261e">✖ DESCONECTAR</button></p>'
      + '<p style="margin-top:14px"><b>Pantalla HDMI</b> (2º monitor conectado a este PC, pantalla extendida): <span id="visHdmiEst"></span><br>'
      + '<button type="button" id="visHdmi" style="font-size:18px;padding:10px 16px;margin-top:6px">🖥 ABRIR EN LA PANTALLA HDMI</button>'
      + ' <button type="button" id="visHdmiNo" class="sec" style="font-size:15px;padding:8px 12px">No abrirla sola</button></p>'
      + '<p style="margin-top:14px"><b>Pantalla para el cliente</b> (a mano):<br><button type="button" id="visObre" style="font-size:18px;padding:10px 16px;margin-top:6px">🖥 ABRIR EN ESTE PC</button>'
      + ' <small>y arrástrala al monitor del cliente (F11 = pantalla completa)</small></p>'
      + '<p>En una <b>tableta</b>, abre esta dirección (es la de este terminal):<br><input type="text" id="visUrl" readonly style="width:100%;font-size:14px" onclick="this.select()"> <button type="button" id="visCopia" class="sec">Copiar</button></p>'
      + '<p><button type="button" class="sec" id="visTanca" style="font-size:18px;padding:10px 16px">Volver a la caja</button></p></div></div>');
    $('visTanca').onclick = () => shut('mVis');
    $('visUsb').onclick = async () => { await visorConnecta(true); pintaVis(); };
    $('visUsbNo').onclick = async () => { await visorDesconnecta(); pintaVis(); };
    $('visObre').onclick = () => { window.open(visorUrl(), 'tpv_visor', 'width=1024,height=700'); setTimeout(visorEnvia, 1500); };
    $('visHdmi').onclick = async () => { const ok = await visorHdmi(true); if (ok) { try { localStorage.setItem('visor_hdmi', '1'); } catch (e) {} shut('mVis'); } pintaVis(); };
    $('visHdmiNo').onclick = () => { try { localStorage.removeItem('visor_hdmi'); } catch (e) {} toast('El visor HDMI ya no se abrirá solo en este PC'); pintaVis(); };
    $('visCopia').onclick = () => { try { navigator.clipboard.writeText(visorUrl()); toast('Dirección copiada'); } catch (e) { $('visUrl').select(); } };
  }
  pintaVis(); open('mVis');
};
function pintaVis() {
  const usb = 'serial' in navigator;
  $('visEst').textContent = !usb ? 'este navegador no puede (hace falta Chrome o Edge en el PC)' : VIS.w ? '✔ conectado (' + ((D.visor && D.visor.tipo) || 'POS') + ')' : (D.visor && D.visor.on ? 'no conectado' : 'no conectado · en Gestió no está marcado «Té Visor de Client»');
  $('visUsb').disabled = !usb; $('visUsbNo').disabled = !usb || (!VIS.w && BAL.fora('vis'));
  $('visUrl').value = visorUrl();
  $('visHdmiEst').textContent = hdmiSol() ? '✔ se abre sola al entrar en la caja' : 'no se abre sola';
  // 3.86: si la caixa avisa el visor (si no, el visor diu «terminal apagado»)
  let p = $('visRes'); if (!p) { $('visUrl').closest('p').insertAdjacentHTML('afterend', '<p id="visRes" style="font-size:15px"></p>'); p = $('visRes'); }
  const r = VIS.res;
  p.textContent = !r ? 'Aviso al visor: todavía no se ha enviado ninguno (espera 1 minuto).'
    : 'Aviso al visor' + (r.ter ? ' (terminal ' + r.ter + ')' : '') + ': ' + r.h.toLocaleTimeString('es-ES') + (r.ok ? ' ✔ correcto' : ' ✖ ' + r.e);
  p.style.color = r && !r.ok ? '#b71c1c' : '';
}
// En obrir la caixa: si a Gestió hi ha visor i ja es va triar el port un altre dia, es connecta sol
function visorInicia() { if (D.visor && D.visor.on) visorConnecta(false); visorTicket(); if (hdmiSol()) visorHdmi(false); }
// 4.00 (l'usuari: «lo tengo conectado por HDMI, pantalla extendida; en el tpvwin funciona perfectamente»): VISOR A LA PANTALLA HDMI.
// Amb el programa fleca360 (finestra 1.6 o més): obre una finestra pròpia a pantalla completa al 2n monitor, sense preguntar res.
// Amb Chrome/Edge: amb el permís «gestió de finestres» es col·loca una finestra a tota la mida del 2n monitor; com que el navegador
// només deixa obrir finestres després d'un toc, si no s'ha pogut obrir en entrar s'obre amb el primer toc a la caixa.
// Es recorda per a aquest PC (localStorage 'visor_hdmi'), com el visor USB.
function hdmiSol() { try { return localStorage.getItem('visor_hdmi') === '1'; } catch (e) { return false; } }
function apiFinestra() { try { const a = window.top.pywebview && window.top.pywebview.api; return a && a.visor ? a : null; } catch (e) { return null; } }
let hdmiW = null, hdmiEspera = false;
async function visorHdmi(demanar) {
  if (!D.visor || !D.visor.clau) return false;
  const url = visorUrl();
  let a = apiFinestra();
  if (!a && !demanar) { for (let i = 0; i < 15 && !a; i++) { await new Promise(r => setTimeout(r, 200)); a = apiFinestra(); } }   // l'api del programa triga una mica
  if (a) {
    const r = await a.visor(url);
    if (r === true) { setTimeout(visorEnvia, 2000); if (demanar) toast('Visor abierto en la pantalla HDMI', 2500); return true; }
    if (demanar) toast(r === 'una' ? 'Solo se ve una pantalla: mira que el HDMI esté conectado y en «Extender estas pantallas»' : 'No se ha podido abrir el visor: ' + r, 6000);
    return false;
  }
  if (hdmiW && !hdmiW.closed) { hdmiW.focus(); return true; }
  let pos = '';
  try {
    if ('getScreenDetails' in window) {
      const sd = await window.getScreenDetails();
      const s = sd.screens.find(x => x !== sd.currentScreen) || sd.screens.find(x => !x.isPrimary);
      if (!s) { if (demanar) toast('Solo se ve una pantalla: mira que el HDMI esté conectado y en «Extender estas pantallas»', 6000); return false; }
      pos = `left=${s.availLeft},top=${s.availTop},width=${s.availWidth},height=${s.availHeight}`;
    }
  } catch (e) { if (demanar) toast('El navegador no ha dejado ver las pantallas: ' + e.message, 6000); }
  hdmiW = window.open(url, 'tpv_visor', 'popup,' + (pos || 'width=1024,height=700'));
  if (!hdmiW) {   // el navegador no deixa obrir finestres sense un toc: s'obrirà amb el primer toc a la caixa
    if (!hdmiEspera) { hdmiEspera = true; document.addEventListener('pointerdown', () => { hdmiEspera = false; visorHdmi(false); }, {once: true, capture: true}); }
    return false;
  }
  setTimeout(visorEnvia, 1500);
  if (!pos && demanar) toast('Arrastra la ventana al monitor del cliente (F11 = pantalla completa)', 6000);
  return true;
}
// 2.49: «aquesta caixa està oberta» — cada minut s'avisa el servidor encara que no hi hagi cap tauleta (el botó Visor de l'entrada
// només deixa triar terminals amb la caixa oberta). En sortir (Sortir), s'avisa que està tancada.
setInterval(() => { if (D && VIS && VIS.st && !senseXarxa) { VIS.ultEnv = 0; visorEnvia(); } }, 60000);
function visorTanca() {
  if (!D || !VIS) return Promise.resolve();
  VIS.st = Object.assign({}, VIS.st || {}, {m: 'idle', tancat: 1, t: Date.now()}); clearTimeout(VIS.envT); visorUsb(VIS.st);
  try { if (VIS.bc) VIS.bc.postMessage(VIS.st); } catch (e) {}
  return fetchT('api.php?a=visor_estat', {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify(VIS.st)}, 4000).catch(() => {});
}
// Després de cada tiquet: qui fa el següent? Si només n'hi ha una (en actiu), es queda ella i se segueix.
async function seguentDependenta() {
  try { const r = await fetch('api.php?a=presencia'); if (r.ok) D.cajeros = await r.json(); } catch (e) {}
  const lista = D.presencia ? D.cajeros.filter(c => c.a) : D.cajeros.filter(c => c.b || c.a);
  if (lista.length === 1) { cajero = lista[0]; sessionStorage.setItem('tpv_cajero', cajero.c); $('cajNom').textContent = cajero.n; miraMissatges(true); return; }
  if (lista.length > 1) { await abreCajeros(false); $('cajTit').textContent = 'Qui fa el següent tiquet?'; }
}
// 5.60 (l'usuari: «en el momento de imprimir, tendría de imprimir siempre el último ticket hecho»): si la pantalla s'ha tornat a carregar
// (Ctrl+F5, tornar a entrar) i ja no sap quin era, el demana al servidor: l'últim tiquet d'AQUEST terminal
$('btnImp').onclick = async () => {
  const w = window.open('', '_blank');   // s'obre amb el clic (després el navegador la bloquejaria)
  if (!last) { try { const j = await fetchT('api.php?a=ultim_tiquet', {}, 6000).then(x => x.json()); if (j && j.ok && j.doc) last = {z: j.z, doc: j.doc}; } catch (e) {} }
  if (!last) { if (w) w.close(); toast('Todavía no hay ningún ticket para imprimir'); return; }
  if (last.off) { if (w) imprimeOffline(w, last.off); return; }   // l'últim es va fer sense connexió
  const u = 'ticket.php?z=' + last.z + '&doc=' + last.doc + '&print=1';
  if (w) w.location = u; else window.open(u, '_blank'); };


init();
</script>
<?php foot();
