<?php
// Funcions > GESTIO > CONFIGURACIO PROGRAMA: las cuatro pestañas de opciones del tpvwin (GENERAL, CONFIGURACIO, CAIXER/A, COMUNICACIONS),
// con el teclado en pantalla y CANCEL·LAR / ACEPTAR.
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/ftp.php';
require_once __DIR__ . '/inc/ajustes.php';
require_once __DIR__ . '/inc/balanzas.php';

$err = '';
// 4.61 (l'usuari: «la impresora no está configurada · ha de estar en Funcions › Gestió › Comunicacions · aquí solo hay tickets, con una impresora»):
// a COMUNICACIONS es tria la IMPRESSORA DE TIQUETS d'aquest terminal. Mateixes dades que Funcions › Terminals › Impressores i l'Oficina
// (Utilitats › Impressores): `<base empresa>`.imp_assign, ter = aquest terminal, doc = tpv_tiquet, mode Text. Es desa en canviar-la.
$tiB = term_oficina() !== '' ? base_empresa() : '';
$tiTer = $tiB !== '' ? (int)(term_actual()['em_ter'] ?? 0) : 0;
if (($_POST['a'] ?? '') === 'imp_tiquet') {
    csrf_check();
    try {
        if (!$tiTer) throw new RuntimeException('Aquest aparell no és cap terminal de l\'Oficina.');
        $vv = (string)($_POST['v'] ?? ''); $p = strpos($vv, '|'); $ag = $p ? (int)substr($vv, 0, $p) : 0; $imp = $p ? mb_substr(substr($vv, $p + 1), 0, 120) : '';
        if ($ag <= 0 || $imp === '') {
            ex("DELETE FROM `$tiB`.imp_assign WHERE ter = ? AND doc = 'tpv_tiquet'", [$tiTer]);
        } else {
            if (!q1("SELECT 1 x FROM `$tiB`.imp_agent WHERE id = ? AND token_h IS NOT NULL", [$ag])) throw new RuntimeException('Aquest ordinador ja no hi és.');
            ex("DELETE FROM `$tiB`.imp_assign WHERE ter = ? AND doc = 'tpv_tiquet'", [$tiTer]);
            ex("INSERT INTO `$tiB`.imp_assign (ter, doc, agent, imp, mode, copies, calaix) VALUES (?, 'tpv_tiquet', ?, ?, 'T', 1, ?)", [$tiTer, $ag, $imp, !empty($_POST['calaix']) ? 1 : 0]);
        }
        registre_tpv('impressora', 'Tiquet de venda · terminal ' . $tiTer . ' → ' . ($ag > 0 ? $imp : 'cap'));
        json_out(['ok' => 1]);
    } catch (Throwable $e) { error_log('tpvweb gestio impressora: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? 'Error de la base de dades.' : $e->getMessage()], 400); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $n = [];
    foreach (AJUSTES as $k => $d) {
        $p = $_POST[$k] ?? null;
        if ($d[1] === 'chk') $n[$k] = !empty($p);
        elseif ($d[1] === 'num') $n[$k] = is_int($d[4]) ? (int)$p : round((float)str_replace(',', '.', (string)$p), 2);
        elseif ($d[1] === 'sel') $n[$k] = (int)$p;
        elseif ($d[1] === 'pwd') { if ((string)$p !== '') $n[$k] = (string)$p; }    // en blanco = deja la que había
        else $n[$k] = mb_substr(trim((string)$p), 0, 60);
    }
    try {
        ajustes_guardar($n);
        $fc = ftp_cfg(); $fc['auto'] = $n['enviar_cierre']; ftp_cfg_guardar($fc);   // "Enviar dades al tancar caixa"
        $ir = in_array($_POST['ir'] ?? '', ['internet.php', 'enviardades.php', 'balanzas.php'], true) ? $_POST['ir'] : 'gestion.php';
        header('Location: ' . $ir . ($ir === 'gestion.php' ? '?ok=gestio' : '?de=gestio')); exit;
    } catch (Throwable $e) { $err = err_msg($e); }
}

$v = ajustes();
$tab = in_array($_GET['tab'] ?? '', ['general', 'config', 'caixer', 'comun'], true) ? $_GET['tab'] : 'general';
$tarifas = [];
try { foreach (q('SELECT g_cod, g_des FROM t11artn ORDER BY g_cod') as $t) $tarifas[(int)$t['g_cod']] = $t['g_des']; } catch (Throwable $e) {}
if (!$tarifas) $tarifas = [1 => 'GENERAL'];

// impressora de tiquets: ordinadors amb el programa d'impressió (fleca360 Impressió o fleca360.exe) i la que té ara aquest terminal
$tiAg = null; $tiSel = null;
if ($tiTer) {
    try {
        $tiAg = [];
        $tiSel = q1("SELECT * FROM `$tiB`.imp_assign WHERE ter = ? AND doc = 'tpv_tiquet'", [$tiTer]) ?: null;
        // 4.62 (l'usuari: «solo ha de elegir de las que hay en la red»): només els ordinadors de la mateixa xarxa que aquesta caixa
        // (la mateixa IP pública, o la mateixa /24 amb el servidor a casa; com imp_xarxa de l'Oficina) i el del propi terminal (em_agpc / em_pc).
        // La que ja té assignada es deixa veure marcada, perquè no desaparegui sense avisar.
        $xarxa = function (string $ip): string {
            $b = @inet_pton(trim($ip)); if ($b === false) return '';
            if (strlen($b) === 16 && substr($b, 0, 12) === str_repeat("\0", 10) . "\xff\xff") $b = substr($b, 12);
            if (strlen($b) === 16) return $b === inet_pton('::1') ? '' : '6:' . bin2hex(substr($b, 0, 8));
            if ($b[0] === "\x7f") return '';
            $priv = !filter_var(inet_ntop($b), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE);
            return '4:' . bin2hex($priv ? substr($b, 0, 3) : $b);
        };
        $jo = $xarxa((string)($_SERVER['REMOTE_ADDR'] ?? ''));
        $pcs = []; try { $tr = q1("SELECT * FROM `$tiB`.terminal WHERE em_ter = ?", [$tiTer]) ?: [];
            foreach (['em_agpc', 'em_pc'] as $c) { $x = strtoupper(trim((string)($tr[$c] ?? ''))); if ($x !== '') $pcs[$x] = 1; } } catch (Throwable $e) {}
        foreach (q("SELECT id, nom, pc, ip, imps, vist, versio FROM `$tiB`.imp_agent WHERE token_h IS NOT NULL ORDER BY nom, id") as $a) {
            $propi = isset($pcs[strtoupper(trim((string)$a['pc']))]) || isset($pcs[strtoupper(trim((string)$a['nom']))]);
            $enXarxa = $propi || ($jo !== '' && $xarxa((string)$a['ip']) === $jo);
            $assig = $tiSel && (int)$tiSel['agent'] === (int)$a['id'];
            if (!$enXarxa && !$assig) continue;
            $a['fora'] = !$enXarxa; $a['llista'] = json_decode((string)$a['imps'], true) ?: []; $tiAg[(int)$a['id']] = $a;
        }
    } catch (Throwable $e) { error_log('tpvweb gestio impressores: ' . $e->getMessage()); $tiAg = null; }
}
$tiImps = 0; $tiOpc = '<option value="">— Cap (finestra del navegador) —</option>';
foreach ((array)$tiAg as $id => $a) {
    $exe = strncmp((string)($a['versio'] ?? ''), 'exe', 3) === 0; $con = !empty($a['vist']) && strtotime((string)$a['vist']) > time() - 60;
    $tiOpc .= '<optgroup label="' . h($a['nom'] . ($a['fora'] ? ' · fora de la xarxa' : '') . ($exe ? ' · programa fleca360' : ($con ? '' : ' · no connectat'))) . '">'; $vist = false;
    foreach ($a['llista'] as $imp) { if (!$a['fora']) $tiImps++; $s = $tiSel && (int)$tiSel['agent'] === $id && $tiSel['imp'] === (string)$imp; $vist = $vist || $s; $tiOpc .= '<option value="' . $id . '|' . h((string)$imp) . '"' . ($s ? ' selected' : '') . '>' . h((string)$imp) . '</option>'; }
    if ($tiSel && (int)$tiSel['agent'] === $id && !$vist && $tiSel['imp'] !== '') $tiOpc .= '<option value="' . $id . '|' . h($tiSel['imp']) . '" selected>' . h($tiSel['imp']) . ' (ja no hi és)</option>';
    $tiOpc .= '</optgroup>';
}

$chk = fn($k) => '<label class="ck"><input type="checkbox" name="' . $k . '" value="1"' . ($v[$k] ? ' checked' : '') . '> ' . h(AJUSTES[$k][2]) . '</label>';
$num = fn($k, $w = 80, $lab = true) => ($lab ? '<label class="lb">' . h(AJUSTES[$k][2]) . '</label>' : '') . '<input class="n" name="' . $k . '" value="' . h(is_int(AJUSTES[$k][4]) ? (string)(int)$v[$k] : number_format((float)$v[$k], 2, '.', '')) . '" inputmode="decimal" style="width:' . $w . 'px">';
$txt = fn($k, $w = 260) => '<input name="' . $k . '" value="' . h($v[$k]) . '" style="width:' . $w . 'px">';
$radio = function ($k, $vals) use ($v) { $o = ''; foreach ($vals as $x) $o .= '<label class="ck"><input type="radio" name="' . $k . '" value="' . h($x) . '"' . ((string)$v[$k] === (string)$x ? ' checked' : '') . '> ' . h($x) . '</label>'; return $o; };
$sel = function ($k, $ops) use ($v) { $o = '<select name="' . $k . '">'; foreach ($ops as $i => $x) $o .= '<option value="' . h($i) . '"' . ((string)$v[$k] === (string)$i ? ' selected' : '') . '>' . h($x) . '</option>'; return $o . '</select>'; };

head('Gestió', 'funciones.php', true, true);
?>
<style>
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#f0f0f0}
main.wide{flex:1;display:flex;flex-direction:column;min-height:0;margin:2px 6px}
form.ge{flex:1;display:flex;flex-direction:column;min-height:0;max-width:1220px}
.tabs{display:flex;gap:2px}.tabs button{font:600 20px/1.2 system-ui,sans-serif;padding:6px 12px;border:1px solid #9a9a9a;border-bottom:0;background:#e4e4e4;color:#111;border-radius:4px 4px 0 0;cursor:pointer}
.tabs button.on{background:#f7f7f7;outline:2px solid #555;outline-offset:-4px}
.pan{border:1px solid #9a9a9a;background:#f7f7f7;padding:6px 12px;flex:1 1 auto;min-height:0;overflow:auto}
.pan section{display:none}.pan section.on{display:block}
.ck{display:flex;align-items:center;gap:6px;font-size:16px;margin:3px 0;cursor:pointer}[data-t=comun] .ck{font-size:15px;margin:1px 0}[data-t=comun] .box{padding:3px 8px}[data-t=comun] .row{margin:2px 0}[data-t=comun] input:not([type=checkbox]):not([type=radio]){padding:2px 6px}
.ml{display:grid;grid-template-columns:70px 1fr;gap:3px 6px;align-items:center}.ml .lb{font-size:14px;margin:0}.vt{display:grid;grid-template-columns:1fr 1fr;gap:0 10px}.ck input{width:20px;height:20px}
.lb{font-size:16px;font-weight:600;margin-right:8px}.n{text-align:right}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:8px}.box{border:1px solid #bbb;padding:6px 10px;background:#fbfbfb}
.box h4{margin:0 0 4px;color:#1d2fd0;font-size:16px;font-weight:600}.row{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:4px 0}
.ib{display:inline-flex;flex-direction:column;align-items:center;gap:2px;padding:6px 16px;border:1px solid #9a9a9a;background:linear-gradient(#fff,#e6e6e6);color:#1d2fd0;font-weight:700;font-size:14px;border-radius:3px;cursor:pointer}
.ib b{font-size:26px}.ib[disabled]{opacity:.45}
.aviso{color:#d00;font-size:12px;font-weight:700}
.tq{margin-top:4px;display:flex;flex-direction:column;flex:0 0 clamp(150px,33vh,330px)}
.tq-f{display:flex;flex:1}.tq button{font:700 clamp(14px,2.6vh,26px) system-ui,sans-serif;border:1px solid #aaa;background:linear-gradient(#fff,#e8e8e8);margin:0;min-width:0;cursor:pointer;color:#111}
.tq button.vac{visibility:hidden}.tq button.on{background:#ffe08a}.tq button:active{background:#ffe08a}
.peu{display:flex;justify-content:flex-end;gap:16px;padding:4px 0}
.peu button,.peu a{display:flex;flex-direction:column;align-items:center;justify-content:center;width:140px;height:66px;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#1d2fd0;font-weight:700;font-size:17px;text-decoration:none;border-radius:3px;cursor:pointer}
.peu .x{color:#d00;font-size:34px;line-height:1}.peu .v{color:#2a2;font-size:34px;line-height:1}
</style>
<?php if ($err) echo '<p class="err">' . h($err) . '</p>'; ?>
<form method="post" class="ge" data-sin-enter autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="tabs"><?php foreach (['general' => 'GENERAL', 'config' => 'CONFIGURACIO', 'caixer' => 'CAIXER/A', 'comun' => 'COMUNICACIONS'] as $t => $l) echo '<button type="button" data-t="' . $t . '"' . ($t === $tab ? ' class="on"' : '') . '>' . $l . '</button>'; ?></div>
<div class="pan">

<section data-t="general">
  <div class="row"><?= $chk('tarifa_auto') ?> <?= $sel('tarifa', $tarifas) ?> <span style="flex:1"></span><span class="lb">Pantalla Principal</span><?= $sel('pantalla', array_combine(AJUSTES['pantalla'][5], AJUSTES['pantalla'][5])) ?></div>
  <div class="g2"><div>
    <?= $chk('apagar') ?><?= $chk('sin_apertura') ?>
    <div class="row"><?= $num('max_caja', 90) ?></div><div class="row"><?= $num('max_linea', 90) ?></div>
  </div><div><div class="box" style="display:inline-block"><h4>Idioma</h4><?= $radio('idioma', AJUSTES['idioma'][5]) ?></div></div></div>
  <div class="row" style="margin-top:8px;align-items:flex-start"><button type="button" class="ib" id="bImpCfg" title="Impresoras de esta caja"><b>🖨️</b>Configuració IMPRESORA</button>
    <div><?= $chk('imp_comanda') ?><?= $chk('no_alta_cli') ?><?= $chk('fidelizacion') ?></div></div>
</section>

<section data-t="config">
  <div class="row"><?= $num('apertura', 50) ?><button type="button" class="ib" disabled title="Abrir el cajón: aún no disponible en la web"><b>🗄️</b>APERTURA</button>
    <span style="width:20px"></span><?= $num('serie', 50) ?></div>
  <div class="row"><?= $chk('tablet') ?><span style="width:120px"></span><?= $chk('cashlogy') ?></div>
  <div class="box"><div class="g2"><div><h4>Informes TANCAR CAIXA</h4><?= $chk('no_imp_ventas') ?><?= $chk('inf_grupos') ?><?= $chk('plantilla') ?></div>
    <div><?= $chk('no_imp_efe') ?><?= $chk('inf_mov') ?><?= $chk('inf_cajeros') ?><?= $chk('inf_banco') ?></div></div></div>
  <div class="box" style="margin-top:6px"><?= $chk('servidor') ?></div>
</section>

<section data-t="caixer">
  <div class="g2">
    <div class="box"><?= $chk('comp_mov') ?><?= $chk('comp_cre') ?><?= $chk('no_linea0') ?><?= $chk('sin_salir') ?></div>
    <div class="box"><?= $chk('marcar_caj') ?><?= $chk('presencia') ?><?= web_real() ? '' : $chk('sin_codigos') ?><?= $chk('saldo_ini') ?><?= $chk('sin_cajon') ?></div>
    <div class="box"><?= $chk('mesas') ?><?= $chk('pend_mesas') ?><?= $chk('sin_total') ?><?= $chk('sin_borrar') ?><?= $chk('sin_negativo') ?><?= $chk('marcar_cambio') ?></div>
    <div class="box"><?php /* Control stock ja no és de la botiga: el porta la fitxa Empresa de l'Oficina (decidit 19/11/2026) */ ?><div class="row"><?= $chk('equiv_stock') ?></div><?= $chk('devoluciones') ?><?= $chk('valoracion') ?><?= $chk('copiar_forn') ?>
      <div class="row"><?= $num('copias_enc', 50) ?></div></div>
  </div>
</section>

<section data-t="comun">
  <div style="display:grid;grid-template-columns:1.9fr 1fr;gap:8px"><div>
    <div class="row" style="align-items:stretch"><div class="box"><h4 style="color:#111">ENVIAR/REBRE DADES</h4><div class="row"><?= $radio('envio_por', AJUSTES['envio_por'][5]) ?></div></div>
      <button class="ib" name="ir" value="internet.php"><b>🌐</b>Configuració FTP</button>
      <button class="ib" name="ir" value="enviardades.php"><b>📂</b>Configuració</button></div>
    <?= $chk('rebre_auto') ?><div class="row"><?= $chk('enviar_auto') ?><span style="width:30px"></span><?= $chk('enviar_cierre') ?></div>
    <div class="box"><div class="aviso">ANTES DE ADQUIRIR PERIFERICOS SI NO SON DE SIAC CONTACTAR PARA VERIFICAR COMPATIBILIDAD.<br>ALGUNOS FABRICANTES CAMBIAN LOS PROTOCOLOS SIN PREVIO AVISO.</div>
      <div class="row"><?= $chk('balanza') ?> <?= $sel('balanza_mod', array_column(balanzas(), 'nom')) ?> <span class="lb">Port</span><?= $txt('balanza_port', 40) ?>
        <button class="ib" name="ir" value="balanzas.php" title="Arxiu de balances: protocols i provar la balança"><b>⚖️</b>Balances</button></div></div>
    <div class="box" style="margin-top:6px"><h4 style="color:#111">🖨️ IMPRESSORA DE TIQUETS</h4>
<?php if (!$tiTer): ?>      <div class="aviso" style="color:#555">Aquest aparell no és cap terminal de l'Oficina: la impressora es tria a l'Oficina › Utilitats › Impressores.</div>
<?php elseif ($tiAg === null): ?>      <div class="aviso">No es poden llegir les impressores de l'Oficina.</div>
<?php else: ?>      <div class="row"><select id="impTq" style="min-width:320px;font-size:16px"><?= $tiOpc ?></select>
        <label class="ck"><input type="checkbox" id="impCal"<?= $tiSel && (int)$tiSel['calaix'] ? ' checked' : '' ?>> Obrir calaix</label>
        <span id="impMsg" style="font-weight:700"></span></div>
<?php if (!$tiImps): ?>      <div class="aviso">No hi ha cap impressora a la xarxa d'aquesta caixa: a l'ordinador de la impressora cal el programa «fleca360 Impressió» (o fleca360.exe) donat d'alta a l'Oficina › Utilitats › Impressores.</div>
<?php endif; endif; ?>    </div>
    <div class="box" style="margin-top:6px;display:flex;gap:16px"><div>
      <div class="row"><?= $chk('visor') ?><span class="lb">Port</span><?= $txt('visor_port', 40) ?></div>
      <div class="row"><span class="lb">MISSATGE</span><?= $txt('visor_1', 240) ?></div><div class="row"><span class="lb" style="visibility:hidden">MISSATGE</span><?= $txt('visor_2', 240) ?></div></div>
      <div class="box vt"><?= $radio('visor_tipo', AJUSTES['visor_tipo'][5]) ?></div></div>
  </div><div class="box"><h4 style="text-decoration:underline">Configuració per enviar</h4>
    <div class="row"><?= $chk('mail_z') ?><span style="width:20px"></span><?= $chk('mail_enc') ?></div>
    <div class="ml"><?php foreach (['mail', 'mail_smtp', 'mail_cuenta'] as $k) echo '<span class="lb">' . h(AJUSTES[$k][2]) . '</span>' . $txt($k, 250); ?>
    <span class="lb">Pasword</span><input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore name="mail_clave" value="" placeholder="<?= $v['mail_clave'] !== '' ? '••••••' : '' ?>" style="width:250px"></div>
    <?= $chk('mail_auth') ?><div class="ml"><span class="lb">E-mail a</span><?= $txt('mail_a1', 250) ?><span></span><?= $txt('mail_a2', 250) ?></div>
  </div></div>
</section>

</div>
<div data-teclado></div>
<div class="peu"><a href="gestion.php"><span class="x">✖</span>CANCEL·LAR</a><button name="ir" value=""><span class="v">✔</span>ACEPTAR</button></div>
</form>
<script src="assets/teclado.js"></script>
<script>
const tabs = document.querySelectorAll('.tabs button'), secs = document.querySelectorAll('.pan section');
function ver(t) { tabs.forEach(b => b.classList.toggle('on', b.dataset.t === t)); secs.forEach(s => s.classList.toggle('on', s.dataset.t === t)); }
tabs.forEach(b => b.addEventListener('click', () => ver(b.dataset.t)));
ver(<?= json_encode($tab) ?>);
// 4.61: impressora de tiquets d'aquest terminal (a COMUNICACIONS), es desa en canviar-la
(function () {
  const s = document.getElementById('impTq'), c = document.getElementById('impCal'), m = document.getElementById('impMsg'); if (!s) return;
  async function desa() {
    m.textContent = '…'; m.style.color = '#555';
    const f = new FormData(); f.append('a', 'imp_tiquet'); f.append('csrf', <?= json_encode(csrf()) ?>); f.append('v', s.value); if (c.checked) f.append('calaix', '1');
    try { const r = await (await fetch('gestio.php', {method: 'POST', body: f, credentials: 'same-origin'})).json();
      if (r.ok) { m.textContent = '✔ Desada'; m.style.color = '#2e7d32'; } else { m.textContent = r.error || 'Error'; m.style.color = '#d00'; } }
    catch (e) { m.textContent = 'Error de connexió'; m.style.color = '#d00'; }
  }
  s.addEventListener('change', desa); c.addEventListener('change', () => { if (s.value) desa(); });
})();
// TPV 3.31 (27/11/2026): Configuració IMPRESORA = per on surt cada document d'aquesta caixa (es tria a l'Oficina › Utilitats › Impressores)
document.getElementById('bImpCfg').addEventListener('click', async () => {
  const D = [['tpv_tiquet', 'Ticket de venta'], ['tpv_albtic', 'Albarán del ticket'], ['tpv_z', 'Cierre de caja (Z)'], ['tpv_parcial', 'Caja parcial'], ['tpv_previsio', 'Previsión Oficina'], ['tpv_regul', 'Regularización / Devoluciones'], ['tpv_altres', 'Otros documentos']];
  let m = document.getElementById('mImpCfg');
  if (!m) { m = document.createElement('div'); m.id = 'mImpCfg'; m.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center;z-index:90';
    m.addEventListener('click', e => { if (e.target === m || e.target.closest('.tanca')) m.remove(); }); document.body.appendChild(m); }
  m.innerHTML = '<div style="background:#fff;border-radius:10px;padding:16px 20px;min-width:min(560px,92vw);font-size:17px"><b>🖨️ Impresoras de esta caja</b><table style="width:100%;margin:10px 0;border-collapse:collapse" id="tImpCfg"></table>'
    + '<p style="font-size:14px;color:#555">Se cambian en la Oficina › Utilitats › Impressores (el ordenador de la impresora necesita el programa «fleca360 Impressió»).</p><p style="text-align:right"><button type="button" class="tanca" style="font-size:17px;padding:8px 22px">Cerrar</button></p></div>';
  const t = m.querySelector('#tImpCfg');
  for (const [k, n] of D) {
    let r = {}; try { r = await (await fetch('../erpweb/imp_envia.php?<?= IMP_W !== '' ? 'w=' . IMP_W . '&' : '' ?>a=mira&doc=' + k, {credentials: 'same-origin'})).json(); } catch (e) { r = {cap: 1}; }
    const tr = document.createElement('tr'); tr.innerHTML = '<td style="padding:5px 8px;border-bottom:1px solid #eee"></td><td style="padding:5px 8px;border-bottom:1px solid #eee"></td>';
    tr.cells[0].textContent = n;
    tr.cells[1].textContent = r.imp ? r.imp + ' · ' + r.pc + (+r.connectat ? ' ●' : ' (no conectado)') : 'Ventana del navegador';
    if (r.imp) tr.cells[1].style.color = +r.connectat ? '#2e7d32' : '#b3261e';
    t.appendChild(tr);
  }
});
</script>
<?php foot();
