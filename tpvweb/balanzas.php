<?php
// Gestió > COMUNICACIONS > ⚖️ Balances: ARXIU DE BALANCES (04/12/2026).
// Cada fila és un model amb el seu protocol (inc/balanzas.php); el número de la fila és el que es tria a «Model balança».
// PROVAR llegeix la balança connectada a aquest PC amb els valors de la fila tal com estan a la pantalla (sense desar).
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/ajustes.php';
require_once __DIR__ . '/inc/balanzas.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $l = [];
    foreach ((array)($_POST['b'] ?? []) as $f) if (is_array($f)) $l[] = $f;
    try { balanzas_guardar($l); header('Location: gestio.php?tab=comun'); exit; }
    catch (Throwable $e) { $err = err_msg($e); }
}
$l = balanzas();
$aj = ajustes(); $actual = (int)($aj['balanza_mod'] ?? 0);
head('Balances', 'gestio.php?tab=comun', true, true);

$fila = function (int $i, array $b) use ($actual): string {
    $o = fn($v, $ops) => implode('', array_map(fn($k, $t) => '<option value="' . h((string)$k) . '"' . ((string)$v === (string)$k ? ' selected' : '') . '>' . h((string)$t) . '</option>', array_keys($ops), $ops));
    $n = "b[$i]";
    return '<tr' . ($i === $actual ? ' class="act" title="És la que té triada aquesta botiga"' : '') . '><td class="c">' . ($i + 1) . '</td>'
        . '<td><input name="' . $n . '[nom]" value="' . h($b['nom']) . '" style="width:100%"></td>'
        . '<td><select name="' . $n . '[baud]">' . $o($b['baud'], array_combine([1200, 2400, 4800, 9600, 19200, 38400, 57600, 115200], [1200, 2400, 4800, 9600, 19200, 38400, 57600, 115200])) . '</select></td>'
        . '<td><select name="' . $n . '[bits]">' . $o($b['bits'], [8 => 8, 7 => 7]) . '</select></td>'
        . '<td><select name="' . $n . '[par]">' . $o($b['par'], ['N' => 'Cap', 'E' => 'Parell', 'O' => 'Senar']) . '</select></td>'
        . '<td><select name="' . $n . '[stop]">' . $o($b['stop'], [1 => 1, 2 => 2]) . '</select></td>'
        . '<td><input name="' . $n . '[envia]" value="' . h($b['envia']) . '" style="width:90px"></td>'
        . '<td><input name="' . $n . '[des]" value="' . (int)$b['des'] . '" class="n" inputmode="numeric" style="width:50px"></td>'
        . '<td><input name="' . $n . '[lon]" value="' . (int)$b['lon'] . '" class="n" inputmode="numeric" style="width:50px"></td>'
        . '<td><input name="' . $n . '[dec]" value="' . (int)$b['dec'] . '" class="n" inputmode="numeric" style="width:40px"></td>'
        . '<td><input name="' . $n . '[nota]" value="' . h($b['nota']) . '" style="width:100%"></td>'
        . '<td><button type="button" class="pv">⚖️ PROVAR</button></td></tr>';
};
?>
<style>
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#f0f0f0}
main.wide{flex:1;display:flex;flex-direction:column;min-height:0;margin:4px 8px}
form.bz{flex:1;display:flex;flex-direction:column;min-height:0;max-width:1400px}
h1{margin:0 0 6px;font-size:22px;color:#111}
.tw{flex:1 1 auto;min-height:0;overflow:auto;border:1px solid #9a9a9a;background:#fff}
table.bl{border-collapse:collapse;width:100%}table.bl th{position:sticky;top:0;background:#e4e4e4;color:#111;font-size:14px;padding:4px;border-bottom:1px solid #999;text-align:left}
table.bl td{padding:3px 4px;border-bottom:1px solid #ddd;font-size:15px}table.bl td.c{text-align:center;font-weight:700}table.bl tr.act td{background:#fff6c8}
table.bl input,table.bl select{font-size:15px;padding:3px 5px}.n{text-align:right}
button{color:#111}
.pv,.ib{padding:6px 10px;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#111;font-weight:700;border-radius:3px;cursor:pointer;white-space:nowrap}
.res{margin-top:6px;border:1px solid #9a9a9a;background:#fbfbfb;padding:6px 10px;font-size:16px;min-height:52px}.res code{font-size:16px;background:#eee;padding:1px 4px}
.res .ok{color:#1b5e20;font-weight:700;font-size:22px}.res .ko{color:#b71c1c;font-weight:700}
.peu{display:flex;gap:12px;align-items:center;padding:6px 0}.peu .sp{flex:1}
.peu .gr{display:flex;flex-direction:column;align-items:center;justify-content:center;width:140px;height:62px;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#111;font-weight:700;font-size:17px;border-radius:3px;cursor:pointer;text-decoration:none}
.peu .v{color:#2a2;font-size:30px;line-height:1}.peu .x{color:#d00;font-size:30px;line-height:1}
#inf{display:none;border:1px solid #9a9a9a;background:#fffbe6;padding:6px 12px;margin-bottom:6px;font-size:15px}#inf.on{display:block}#inf p{margin:3px 0}
</style>
<?php if ($err) echo '<p class="err">' . h($err) . '</p>'; ?>
<form method="post" class="bz" autocomplete="off" data-sin-enter><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div style="display:flex;align-items:center;gap:10px"><h1>⚖️ Arxiu de balances</h1><button type="button" class="ib" id="bInf">INF</button></div>
<div id="inf">
  <p><b>Cada fila és un model de balança.</b> El número de l'esquerra és el que es tria a Gestió › COMUNICACIONS › «Model balança» (la groga és la d'aquesta botiga). No es poden canviar d'ordre: les noves s'afegeixen al final.</p>
  <p><b>Velocitat, Bits, Paritat, Stop:</b> com estigui configurada la balança (normalment 9600, 8, Cap, 1).</p>
  <p><b>Envia:</b> el que la Caixa envia per demanar el pes. Els caràcters especials s'escriuen amb el número entre &lt; &gt;: <code>&lt;13&gt;</code> = Intro, <code>&lt;5&gt;</code> = ENQ, <code>&lt;2&gt;</code> = STX. Si es deixa buit, el TPV només escolta (balances que envien el pes soles).</p>
  <p><b>Pes des de / Llargada:</b> a quin caràcter de la resposta comença el pes (el primer és l'1) i quants caràcters té. Ex.: la EPELSA contesta <code>?00.250&lt;13&gt;</code> → des del 2, llargada 6.</p>
  <p><b>Decimals:</b> 0 si la resposta ja porta el punt; 3 si contesta <code>00250</code> volent dir 0,250 kg.</p>
  <p><b>PROVAR:</b> llegeix la balança connectada a aquest ordinador amb els valors de la fila tal com estan (no cal desar) i ensenya exactament què contesta. Cal Chrome o Edge, i que el TPVWIN estigui tancat (si no, té el port ocupat).</p>
</div>
<div class="tw"><table class="bl"><thead><tr><th>Nº</th><th>Model</th><th>Velocitat</th><th>Bits</th><th>Paritat</th><th>Stop</th><th>Envia</th><th>Pes des de</th><th>Llargada</th><th>Decimals</th><th>Nota</th><th></th></tr></thead>
<tbody id="tb"><?php foreach ($l as $i => $b) echo $fila($i, $b); ?></tbody></table></div>
<div class="res" id="res">Toca <b>⚖️ PROVAR</b> a la fila de la balança per llegir-ne el pes.</div>
<div class="peu"><button type="button" class="ib" id="bAfe">➕ Afegir balança</button><button type="button" class="ib" id="bPort">🔌 Triar el port de la balança</button><button type="button" class="ib" id="bPortNo" style="background:#fde7e5;border-color:#b3261e">✖ Desconnectar la balança</button>
  <span class="sp"></span><a class="gr" href="gestio.php?tab=comun"><span class="x">✖</span>CANCEL·LAR</a><button class="gr"><span class="v">✔</span>ACEPTAR</button></div>
<div data-teclado></div>
</form>
<script src="assets/teclado.js"></script>
<script src="assets/balanza.js?v=3"></script>
<script>
const NOVA = <?= json_encode($fila(999, balanza_neta(['nom' => '', 'envia' => '$', 'des' => 2, 'lon' => 6]))) ?>;
const $ = id => document.getElementById(id);
const esc = s => String(s).replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
$('bInf').onclick = () => $('inf').classList.toggle('on');
$('bAfe').onclick = () => {
  const n = $('tb').rows.length;
  $('tb').insertAdjacentHTML('beforeend', NOVA.replaceAll('b[999]', 'b[' + n + ']').replace('>1000<', '>' + (n + 1) + '<'));
  $('tb').lastElementChild.querySelector('input').focus();
};
$('bPort').onclick = async () => {
  if (!('serial' in navigator)) { $('res').innerHTML = '<span class="ko">Aquest navegador no pot: cal Chrome o Edge a l\'ordinador.</span>'; return; }
  try { await BAL.tria('bal'); $('res').textContent = 'Port triat. Ara toca ⚖️ PROVAR.'; } catch (e) { if (e.name !== 'NotFoundError') $('res').innerHTML = '<span class="ko">' + esc(e.message) + '</span>'; }
};
$('bPortNo').onclick = async () => {
  if (!('serial' in navigator)) { $('res').innerHTML = '<span class="ko">Aquest navegador no pot: cal Chrome o Edge a l\'ordinador.</span>'; return; }
  try { await BAL.desconnecta('bal'); $('res').innerHTML = '<b>Balança desconnectada en aquest ordinador.</b> El pes s\'escriu a mà fins que es torni a triar el port.'; }
  catch (e) { $('res').innerHTML = '<span class="ko">' + esc(e.message) + '</span>'; }
};
if ('serial' in navigator && BAL.fora('bal')) $('res').innerHTML = '<b>Balança desconnectada en aquest ordinador.</b> Per tornar-la a connectar: 🔌 Triar el port de la balança.';
$('tb').onclick = async e => {
  const b = e.target.closest('.pv'); if (!b) return;
  const tr = b.closest('tr'), c = {};
  tr.querySelectorAll('[name]').forEach(x => { c[x.name.replace(/^b\[\d+\]\[|\]$/g, '')] = x.value; });
  $('res').innerHTML = 'Llegint la balança… (envia <code>' + esc(c.envia || '(res, només escolta)') + '</code> a ' + esc(c.baud) + ' baudis)';
  b.disabled = true;
  try {
    const {kg, raw} = await BAL.pes(c, true);
    $('res').innerHTML = '<span class="ok">' + kg.toFixed(3).replace('.', ',') + ' kg</span> &nbsp; Resposta de la balança: <code>' + esc(BAL.visible(raw)) + '</code>';
  } catch (er) {
    if (er.name === 'NotFoundError') { $('res').textContent = 'No s\'ha triat cap port.'; }
    else $('res').innerHTML = '<span class="ko">' + esc(er.message) + '</span>' + (BAL.ultim ? '<br>Resposta rebuda: <code>' + esc(BAL.visible(BAL.ultim)) + '</code> (' + BAL.ultim.length + ' caràcters)' : '');
  } finally { b.disabled = false; }
};
</script>
<?php foot();
