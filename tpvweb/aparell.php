<?php
// Aquest aparell encara no és cap terminal (20/11/2026): abans d'obrir la caixa s'ha de dir quin terminal és, o donar-ne d'alta un.
// Així a cada línia de tiquet queda el terminal (i, a la seva fitxa, l'aparell, el nom de l'ordinador, la IP i la darrera entrada).
//  - Botiga directa (fitxa única de l'Oficina): l'aparell DEMANA L'ALTA i espera; a l'Oficina surt l'avís i qui té permís l'autoritza
//    (Empresa > Terminal) dient on pot entrar. Amb la llau mestra (l'encarregat) s'autoritza a l'instant.
//  - Botiga amb base pròpia: com abans, amb la llau mestra.
require __DIR__ . '/inc/app.php'; require_login();
$ofi = term_oficina() !== '';
if (term_assignat()) { header('Location: caja.php'); exit; }   // ja autoritzat (p. ex. des de l'Oficina mentre esperava)
// 2.67 (l'usuari): amb l'Oficina, l'alta d'aparells es fa a l'ENTRADA per passos (codi de botiga → nom del terminal → espera), amb tot buit;
// si s'arriba aquí (aparell sense autoritzar amb la sessió oberta) es surt i es torna a l'entrada
if ($ofi) { registre_tpv('sortir', 'aparell sense autoritzar: a l\'entrada per passos'); $_SESSION = []; session_destroy(); header('Location: login.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        // 22/11/2026 (l'usuari): amb l'Oficina, la botiga només demana el codi de botiga i el nom de l'ordinador; sense llau mestra
        if ($ofi) {
            $tie = (int)($_POST['botiga'] ?? 0); $pc = mb_substr(trim((string)($_POST['ter_pc'] ?? '')), 0, 40);
            if ($tie < 1) throw new RuntimeException('Escriu el codi de la botiga.');
            $B = base_empresa(); if ($B !== '' && !q1("SELECT 1 x FROM `$B`.t49ten WHERE em_cod = ?", [$tie])) throw new RuntimeException('Aquesta botiga no existeix.');
            if ($pc === '') throw new RuntimeException('Escriu el nom de l\'ordinador.');
            term_demanar(null, mb_substr($pc, 0, 20), $pc, $tie);
            header('Location: aparell.php?demanat=1'); exit;
        }
        $m = trim((string)($_POST['maestra'] ?? ''));
        $nom = mb_substr(trim((string)($_POST['ter_nom'] ?? '')), 0, 20); $pc = mb_substr(trim((string)($_POST['ter_pc'] ?? '')), 0, 40);
        $n = isset($_POST['triar']) ? (int)$_POST['triar'] : 0; $fila = null;
        if ($n) { foreach (term_lista() as $t) if ((int)$t['ter_cod'] === $n) $fila = $t; if (!$fila) throw new RuntimeException('Aquest terminal no existeix.'); }
        elseif (!isset($_POST['nou'])) throw new RuntimeException('Tria un terminal o dona\'n d\'alta un de nou.');
        elseif ($nom === '') throw new RuntimeException('Posa el nom del terminal.');
        if ($ofi && $m === '') {   // sense llau mestra: sol·licitud a l'Oficina
            $vol = $fila ? (int)($fila['em_ter'] ?? 0) : 0;
            term_demanar($vol > 0 ? $vol : null, $fila ? (string)$fila['ter_nom'] : $nom, $pc);
            header('Location: aparell.php?demanat=1'); exit;
        }
        // Amb la llau mestra (l'encarregat): queda autoritzat ara mateix
        if (!es_maestra($m, true)) { usleep(600000); throw new RuntimeException('Cal la llau mestra correcta.'); }
        if (!$n) $n = term_alta($nom, $pc);   // calaix del terminal mare i sense tancament de caixa (1 Z), com al tpvwin
        term_assignar($n);
        header('Location: caja.php'); exit;
    } catch (Throwable $e) { $err = err_msg($e); }
}
$lista = term_lista(); $x = termx_tots(); $jo = disp_token();
$sol = $ofi ? term_sol_meva() : null; $esperant = $sol && $sol['estat'] === 'P'; $rebutjada = $sol && $sol['estat'] === 'R';
head('Aparell', '', false, true);
?>
<?php if ($esperant): ?><script>setTimeout(function () { location.replace('aparell.php'); }, 15000);</script><?php endif; ?>
<style>
.ap{max-width:900px;margin:0 auto;font-size:17px}.ap h1{margin:8px 0}.ap .av{background:#fff7dd;border:2px solid #d9a400;border-radius:8px;padding:10px 14px}
.ap .esp{background:#e8f0ff;border:2px solid #3557d6;border-radius:8px;padding:12px 14px;font-size:19px}
.ap table{width:100%;border-collapse:collapse;margin:10px 0}.ap td,.ap th{padding:7px 8px;border-bottom:1px solid #ddd;text-align:left;vertical-align:middle}
.ap .mut{color:#666;font-size:14px}.ap input[type=text],.ap input[type=password]{font-size:17px;padding:6px;width:100%;max-width:320px}.ap button{font-size:17px;padding:8px 14px}
.ap .nou{background:#eef6ee;border:1px solid #9c9;border-radius:8px;padding:10px 14px;margin-top:14px}.ap label{display:block;margin:6px 0}
</style>
<?php if ($ofi): // ---- Amb l'Oficina: codi de botiga + nom de l'ordinador → sol·licitud (l'autoritza l'Oficina a Empresa > Terminal) ---- ?>
<div class="ap">
<h1>Alta d'aquest aparell</h1>
<?php if ($err) echo '<p class="err"><b>' . h($err) . '</b></p>'; ?>
<?php if ($esperant): ?>
<p class="esp">⏳ Sol·licitud enviada a l'Oficina el <?= h(date('d/m/Y H:i', strtotime((string)$sol['data']))) ?>: botiga <b><?= (int)$sol['tienda'] ?></b> · <?= h((string)($sol['pc'] ?: $sol['nom'])) ?>.<br>
Quan l'autoritzin a <b>Empresa &gt; Terminal</b>, aquesta pantalla obrirà la caixa sola.</p>
<p class="mut">Si t'has equivocat, torna-la a enviar a sota (substitueix l'anterior).</p>
<?php elseif ($rebutjada): ?>
<p class="av">✖ L'Oficina ha rebutjat la sol·licitud d'aquest aparell. Parla amb l'encarregat.</p>
<?php else: ?>
<p class="av">Aquest aparell (<b><?= h(aparell_tipus()) ?></b>) encara no està autoritzat per obrir la caixa. Escriu el codi de la botiga i el nom de l'ordinador: la sol·licitud va a l'Oficina.</p>
<?php endif; ?>
<form method="post" class="nou"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <label>Codi de botiga<br><input type="text" name="botiga" inputmode="numeric" maxlength="6" required style="max-width:10ch" value="<?= h((string)($_POST['botiga'] ?? ($sol['tienda'] ?? ($_SESSION['tienda_cod'] ?? '')))) ?>"<?= $esperant ? '' : ' autofocus' ?>></label>
  <label>Nom de l'ordinador <span class="mut">(el que té a Windows o Android, p. ex. CAIXA-FIGARO; el navegador no el deixa llegir)</span><br><input type="text" name="ter_pc" maxlength="40" required value="<?= h((string)($_POST['ter_pc'] ?? ($sol['pc'] ?? ''))) ?>"></label>
  <button><?= $esperant ? '↻ Tornar a enviar' : '+ Demanar l\'alta' ?></button>
</form>
</div>
<?php foot(); return; endif; ?>
<div class="ap">
<h1>Quin terminal és aquest aparell?</h1>
<?php if ($err) echo '<p class="err"><b>' . h($err) . '</b></p>'; ?>
<?php if ($esperant): ?>
<p class="esp">⏳ Sol·licitud enviada a l'Oficina el <?= h(date('d/m/Y H:i', strtotime((string)$sol['data']))) ?> (<?= h($sol['nom']) ?>).<br>
Quan l'autoritzin a <b>Empresa &gt; Terminal</b>, aquesta pantalla obrirà la caixa sola.</p>
<p class="mut">Si l'encarregat és aquí, pot autoritzar-lo ara mateix amb la llau mestra, triant el terminal a sota.</p>
<?php elseif ($rebutjada): ?>
<p class="av">✖ L'Oficina ha rebutjat la sol·licitud d'aquest aparell. Parla amb l'encarregat.</p>
<?php else: ?>
<p class="av">Aquest aparell (<b><?= h(aparell_tipus()) ?></b>) encara no és cap terminal. Tria quin és o dona'n d'alta un de nou:
a cada tiquet quedarà apuntat des de quin terminal s'ha fet.
<?= $ofi ? 'La sol·licitud va a l\'Oficina, que l\'ha d\'autoritzar (o l\'encarregat ara mateix amb la llau mestra).' : '<b>Cal la llau mestra</b> (l\'encarregat).' ?></p>
<?php endif; ?>
<label>Llau mestra <?= $ofi ? '<span class="mut">(només si l\'encarregat l\'autoritza ara; si no, deixa-la buida)</span>' : '' ?><br><input type="text" class="pwd" id="maestra" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore></label>
<table><tr><th>Terminal</th><th>Nom</th><th>Aparell</th><th>Darrera entrada</th><th></th></tr>
<?php foreach ($lista as $t): $c = (int)$t['ter_cod']; $d = $x[$c] ?? []; $altre = !empty($d['ter_disp']) && !hash_equals((string)$d['ter_disp'], $jo); ?>
<tr><td><b><?= $c ?></b><?= (int)$t['ter_ser'] === 1 ? ' <small>(mare)</small>' : '' ?></td><td><?= h($t['ter_nom']) ?><?= !empty($d['ter_pc']) ? '<br><span class="mut">' . h($d['ter_pc']) . '</span>' : '' ?></td>
  <td><?= h($d['ter_tipo'] ?? '') ?></td><td class="mut"><?= !empty($d['ter_ult']) ? h(date('d/m/Y H:i', strtotime((string)$d['ter_ult']))) . (!empty($d['ter_ip']) ? '<br>IP ' . h($d['ter_ip']) : '') : '—' ?></td>
  <td><form method="post"<?= $altre ? ' data-altre="El terminal ' . $c . ' ja és un altre aparell. Si continues, aquell aparell ja no hi podrà entrar. Continuar?"' : '' ?>>
      <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="ter_pc" class="pc"><button name="triar" value="<?= $c ?>">És aquest</button></form></td></tr>
<?php endforeach; ?>
</table>
<form method="post" class="nou"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <b>Terminal nou</b>
  <label>Nom del terminal (surt al tiquet)<br><input type="text" name="ter_nom" maxlength="20" required placeholder="p. ex. CAIXA 2, TAULETA OBRADOR"></label>
  <label>Nom de l'ordinador o aparell <span class="mut">(el que té a Windows o Android; el navegador no el deixa llegir)</span><br><input type="text" name="ter_pc" id="ter_pc" maxlength="40"></label>
  <p class="mut">El terminal nou fa servir el calaix del terminal mare i no tanca caixa (1 Z). <?= $ofi ? 'Queda a la fitxa de terminals de l\'Oficina (Empresa &gt; Terminal), on es pot canviar.' : 'Es pot canviar a Gestió &gt; Terminals.' ?></p>
  <button name="nou" value="1"><?= $ofi ? '+ Demanar l\'alta' : '+ Donar d\'alta i obrir la caixa' ?></button>
</form>
</div>
<script>
// la llau mestra (i el nom de l'ordinador) s'escriuen una vegada i van amb el botó que es toqui
var calMestra = <?= $ofi ? 'false' : 'true' ?>;
document.querySelectorAll('.ap form').forEach(function (f) {
  f.addEventListener('submit', function (ev) {
    var m = document.getElementById('maestra');
    if (calMestra && !m.value) { ev.preventDefault(); m.focus(); return; }
    if (f.dataset.altre && !confirm(f.dataset.altre)) { ev.preventDefault(); return; }
    var i = f.querySelector('input[name=maestra]'); if (!i) { i = document.createElement('input'); i.type = 'hidden'; i.name = 'maestra'; f.appendChild(i); } i.value = m.value;
    var p = f.querySelector('input.pc'), q = document.getElementById('ter_pc'); if (p && q) p.value = q.value;
  });
});
</script>
<?php foot();
