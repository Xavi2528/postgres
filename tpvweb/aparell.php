<?php
// Aquest aparell encara no és cap terminal (20/11/2026): abans d'obrir la caixa s'ha de dir quin terminal és, o donar-ne d'alta un.
// Així a cada línia de tiquet queda el terminal (i, a la seva fitxa, l'aparell, el nom de l'ordinador, la IP i la darrera entrada).
require __DIR__ . '/inc/app.php'; require_login();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        // Un aparell nou només pot ser terminal amb la llau mestra (el codi de la dependenta sol no basta)
        if ((isset($_POST['triar']) || isset($_POST['nou'])) && !es_maestra($_POST['maestra'] ?? '', true)) { usleep(600000); throw new RuntimeException('Cal la llau mestra correcta.'); }
        if (isset($_POST['triar'])) {
            $n = (int)$_POST['triar'];
            if (!q1('SELECT 1 x FROM tpw_term WHERE ter_cod = ?', [$n])) throw new RuntimeException('Aquest terminal no existeix.');
            term_assignar($n);
            header('Location: caja.php'); exit;
        }
        if (isset($_POST['nou'])) {
            $nom = mb_substr(trim((string)($_POST['ter_nom'] ?? '')), 0, 20);
            $pc = mb_substr(trim((string)($_POST['ter_pc'] ?? '')), 0, 40);
            if ($nom === '') throw new RuntimeException('Posa el nom del terminal.');
            $mare = term_mare();
            $n = (int)(q1('SELECT COALESCE(MAX(ter_cod), 0) + 1 m FROM tpw_term')['m'] ?? 1);
            if ($n > 99) throw new RuntimeException('Ja hi ha 99 terminals.');
            // terminal nou: amb el calaix del terminal mare i sense tancament de caixa (1 Z), com els terminals afegits al tpvwin
            ex('INSERT INTO tpw_term (ter_cod, ter_nom, ter_ser, ter_cal, ter_rcie) VALUES (?, ?, 0, ?, 1)', [$n, $nom, max(1, (int)($mare['ter_cal'] ?? 1))]);
            term_assignar($n);
            if ($pc !== '') termx_desar($n, ['ter_pc' => $pc]);
            header('Location: caja.php'); exit;
        }
    } catch (Throwable $e) { $err = err_msg($e); }
}
$lista = term_lista(); $x = termx_tots(); $jo = disp_token();
head('Aparell', '', false, true);
?>
<style>
.ap{max-width:900px;margin:0 auto;font-size:17px}.ap h1{margin:8px 0}.ap .av{background:#fff7dd;border:2px solid #d9a400;border-radius:8px;padding:10px 14px}
.ap table{width:100%;border-collapse:collapse;margin:10px 0}.ap td,.ap th{padding:7px 8px;border-bottom:1px solid #ddd;text-align:left;vertical-align:middle}
.ap .mut{color:#666;font-size:14px}.ap input[type=text]{font-size:17px;padding:6px;width:100%;max-width:320px}.ap button{font-size:17px;padding:8px 14px}
.ap .nou{background:#eef6ee;border:1px solid #9c9;border-radius:8px;padding:10px 14px;margin-top:14px}.ap label{display:block;margin:6px 0}
</style>
<div class="ap">
<h1>Quin terminal és aquest aparell?</h1>
<p class="av">Aquest aparell (<b><?= h(aparell_tipus()) ?></b>) encara no és cap terminal. Tria quin és o dona'n d'alta un de nou:
a cada tiquet quedarà apuntat des de quin terminal s'ha fet. <b>Cal la llau mestra</b> (l'encarregat).</p>
<?php if ($err) echo '<p class="err"><b>' . h($err) . '</b></p>'; ?>
<label>Llau mestra<br><input type="password" id="maestra" autocomplete="off" required style="font-size:17px;padding:6px;max-width:320px;width:100%"></label>
<table><tr><th>Terminal</th><th>Nom</th><th>Aparell</th><th>Darrera entrada</th><th></th></tr>
<?php foreach ($lista as $t): $c = (int)$t['ter_cod']; $d = $x[$c] ?? []; $altre = !empty($d['ter_disp']) && !hash_equals((string)$d['ter_disp'], $jo); ?>
<tr><td><b><?= $c ?></b><?= (int)$t['ter_ser'] === 1 ? ' <small>(mare)</small>' : '' ?></td><td><?= h($t['ter_nom']) ?><?= !empty($d['ter_pc']) ? '<br><span class="mut">' . h($d['ter_pc']) . '</span>' : '' ?></td>
  <td><?= h($d['ter_tipo'] ?? '') ?></td><td class="mut"><?= !empty($d['ter_ult']) ? h(date('d/m/Y H:i', strtotime((string)$d['ter_ult']))) . (!empty($d['ter_ip']) ? '<br>IP ' . h($d['ter_ip']) : '') : '—' ?></td>
  <td><form method="post"<?= $altre ? ' onsubmit="return confirm(\'El terminal ' . $c . ' ja és un altre aparell. Si continues, aquell aparell haurà de tornar a triar terminal. Continuar?\')"' : '' ?>>
      <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><button name="triar" value="<?= $c ?>">És aquest</button></form></td></tr>
<?php endforeach; ?>
</table>
<form method="post" class="nou"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <b>Terminal nou</b>
  <label>Nom del terminal (surt al tiquet)<br><input type="text" name="ter_nom" maxlength="20" required placeholder="p. ex. CAIXA 2, TAULETA OBRADOR"></label>
  <label>Nom de l'ordinador o aparell <span class="mut">(el que té a Windows o Android; el navegador no el deixa llegir)</span><br><input type="text" name="ter_pc" maxlength="40"></label>
  <p class="mut">El terminal nou fa servir el calaix del terminal mare i no tanca caixa (1 Z). Es pot canviar a Gestió &gt; Terminals.</p>
  <button name="nou" value="1">+ Donar d'alta i obrir la caixa</button>
</form>
</div>
<script>
// la llau mestra s'escriu una vegada a dalt i va amb el botó que es toqui
document.querySelectorAll('.ap form').forEach(function (f) {
  f.addEventListener('submit', function (ev) {
    var m = document.getElementById('maestra');
    if (!m.value) { ev.preventDefault(); m.focus(); return; }
    var i = f.querySelector('input[name=maestra]'); if (!i) { i = document.createElement('input'); i.type = 'hidden'; i.name = 'maestra'; f.appendChild(i); } i.value = m.value;
  });
});
</script>
<?php foot();
