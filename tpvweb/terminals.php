<?php
// Gestió > TERMINALS: cada dispositiu és un terminal (com cada ordinador del tpvwin), amb el seu calaix (Z) i si és el terminal mare (servidor).
require __DIR__ . '/inc/app.php'; require_login();
if (!puede(1)) { header('Location: funciones.php?no=1'); exit; }
$err = ''; $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (isset($_POST['assignar'])) {                       // aquest dispositiu passa a ser el terminal triat
            $n = (int)$_POST['assignar'];
            if (!in_array($n, array_map(fn($t) => (int)$t['ter_cod'], term_lista()), true)) throw new RuntimeException('Aquest terminal no existeix.');
            term_assignar($n);   // galeta + aquest aparell a la fitxa (un altre aparell que el tingués l'haurà de tornar a triar)
            header('Location: terminals.php?ok=1'); exit;
        }
        // Botiga directa: els terminals es configuren a l'Oficina (Empresa > Terminal); aquí només es consulten
        if (term_oficina() !== '') throw new RuntimeException('Els terminals es configuren a l\'Oficina: Empresa > Terminal.');
        if (isset($_POST['esborrar'])) {
            $n = (int)$_POST['esborrar'];
            if (count(term_lista()) <= 1) throw new RuntimeException('Hi ha d\'haver almenys un terminal.');
            ex('DELETE FROM tpw_term WHERE ter_cod = ?', [$n]);
            if (($tx = termx_t()) !== '') { try { ex("DELETE FROM $tx WHERE tienda = ? AND ter_cod = ?", [termx_tienda(), $n]); } catch (Throwable $e) {} }
            header('Location: terminals.php?ok=2'); exit;
        }
        $n = (int)($_POST['ter_cod'] ?? 0);
        if ($n < 1 || $n > 99) throw new RuntimeException('El número de terminal ha de ser de 1 a 99.');
        $cal = max(1, min(99, (int)($_POST['ter_cal'] ?? 1)));
        $ser = !empty($_POST['ter_ser']) ? 1 : 0; $rcie = !empty($_POST['ter_rcie']) && !$ser ? 1 : 0;
        $nom = mb_substr(trim((string)($_POST['ter_nom'] ?? '')), 0, 20);
        $orig = (int)($_POST['orig'] ?? 0);
        $pdo = db(); $pdo->beginTransaction();
        if ($ser) ex('UPDATE tpw_term SET ter_ser = 0');               // només un terminal mare
        if ($orig && $orig !== $n && q1('SELECT 1 x FROM tpw_term WHERE ter_cod = ?', [$n])) throw new RuntimeException('Ja hi ha un terminal ' . $n . '.');
        if ($orig && q1('SELECT 1 x FROM tpw_term WHERE ter_cod = ?', [$orig]))
            ex('UPDATE tpw_term SET ter_cod = ?, ter_nom = ?, ter_ser = ?, ter_cal = ?, ter_rcie = ? WHERE ter_cod = ?', [$n, $nom, $ser, $cal, $rcie, $orig]);
        elseif (q1('SELECT 1 x FROM tpw_term WHERE ter_cod = ?', [$n])) throw new RuntimeException('Ja hi ha un terminal ' . $n . '.');
        else ex('INSERT INTO tpw_term (ter_cod, ter_nom, ter_ser, ter_cal, ter_rcie) VALUES (?,?,?,?,?)', [$n, $nom, $ser, $cal, $rcie]);
        if (!q1('SELECT 1 x FROM tpw_term WHERE ter_ser = 1')) ex('UPDATE tpw_term SET ter_ser = 1 WHERE ter_cod = (SELECT m FROM (SELECT MIN(ter_cod) m FROM tpw_term) x)');
        $pdo->commit();
        // dades de l'aparell: si el terminal ha canviat de número, les seves passen al número nou; i el nom de l'ordinador
        if ($orig && $orig !== $n && ($tx = termx_t()) !== '') { try { ex("DELETE FROM $tx WHERE tienda = ? AND ter_cod = ?", [termx_tienda(), $n]); ex("UPDATE $tx SET ter_cod = ? WHERE tienda = ? AND ter_cod = ?", [$n, termx_tienda(), $orig]); } catch (Throwable $e) {} }
        if (array_key_exists('ter_pc', $_POST)) termx_desar($n, ['ter_pc' => mb_substr(trim((string)$_POST['ter_pc']), 0, 40) ?: null]);
        if ($orig && $orig !== $n && (int)($_COOKIE[term_cookie()] ?? 0) === $orig)
            setcookie(term_cookie(), (string)$n, ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
        header('Location: terminals.php?ok=3'); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); $err = err_msg($e); }
}
$lista = term_lista(); $act = term_actual(); $mare = term_mare(); $tx = termx_tots(); $jo = disp_token();
$ro = term_oficina() !== ''; $dis = $ro ? ' disabled' : '';   // botiga directa: només consulta (es configura a l'Oficina)
$zs = []; foreach (q(sal_te_calaix() ? 'SELECT num_z, COALESCE(num_cal, 1) c FROM t23sal' : 'SELECT num_z, 1 c FROM t23sal') as $r) $zs[(int)$r['c']] = (int)$r['num_z'];
head('Terminals', 'gestion.php');
$okTxt = ['1' => 'Aquest dispositiu ja és el terminal triat.', '2' => 'Terminal esborrat.', '3' => 'Terminal guardat.'][$_GET['ok'] ?? ''] ?? '';
?>
<style>
.tm{max-width:980px;margin:0 auto}.tm h1{margin:6px 0 2px}.tm .act{font-size:20px;background:#e8f0ff;border:2px solid #3557d6;border-radius:8px;padding:10px 14px;margin:10px 0}
.tm table td,.tm table th{font-size:16px;padding:6px 8px;vertical-align:middle}.tm input[type=text],.tm input[type=number]{font-size:16px;padding:5px}
.tm .yo{background:#fff7dd}.tm .ok{background:#e5f4e5;color:#060;padding:8px 12px;border-radius:8px;font-weight:bold}.tm form.inl{display:inline}
.tm .ajuda{color:#555;font-size:14px;line-height:1.45}
</style>
<div class="tm">
<h1>TERMINALS</h1>
<?php if ($okTxt) echo '<p class="ok">' . h($okTxt) . '</p>'; if ($err) echo '<p class="err"><b>' . h($err) . '</b></p>'; ?>
<div class="act">Aquest dispositiu: <b><?= h(term_txt()) ?></b><?= term_es_mare() ? ' · <b>TERMINAL MARE</b>' : '' ?><?= !term_pot_tancar() ? ' · sense tancament de caixa' : '' ?></div>
<table><tr><th>Terminal</th><th>Nom</th><th>Nom ordinador</th><th>Aparell</th><th>Calaix</th><th>Terminal mare<br>(servidor)</th><th>Sense Tancament<br>de Caixa (1 Z)</th><th>Z obert</th><th></th></tr>
<?php foreach ($lista as $t): $c = (int)$t['ter_cod']; $f = 'f' . $c; ?>
<tr class="<?= $c === (int)$act['ter_cod'] ? 'yo' : '' ?>">
  <td><form method="post" id="<?= $f ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="orig" value="<?= $c ?>"></form>
      <input form="<?= $f ?>" type="number" name="ter_cod" value="<?= $c ?>" min="1" max="99" style="width:64px"<?= $dis ?>></td>
  <td><input form="<?= $f ?>" type="text" name="ter_nom" value="<?= h($t['ter_nom']) ?>" maxlength="20" style="width:150px"<?= $dis ?>></td>
  <?php $d = $tx[$c] ?? []; $esJo = !empty($d['ter_disp']) && hash_equals((string)$d['ter_disp'], $jo); ?>
  <td><input form="<?= $f ?>" type="text" name="ter_pc" value="<?= h($d['ter_pc'] ?? '') ?>" maxlength="40" style="width:150px" placeholder="nom a Windows/Android"<?= $dis ?>></td>
  <td style="font-size:13px"><?= h($d['ter_tipo'] ?? '—') ?><?= $esJo ? ' <b>(aquest)</b>' : '' ?><?= !empty($d['ter_ult']) ? '<br><span style="color:#666">' . h(date('d/m/Y H:i', strtotime((string)$d['ter_ult']))) . (!empty($d['ter_ip']) ? ' · IP ' . h($d['ter_ip']) : '') . '</span>' : '' ?></td>
  <td><input form="<?= $f ?>" type="number" name="ter_cal" value="<?= max(1, (int)$t['ter_cal']) ?>" min="1" max="99" style="width:64px"<?= $dis ?>></td>
  <td style="text-align:center"><input form="<?= $f ?>" type="checkbox" name="ter_ser" value="1"<?= (int)$t['ter_ser'] === 1 ? ' checked' : '' ?><?= $dis ?>></td>
  <td style="text-align:center"><input form="<?= $f ?>" type="checkbox" name="ter_rcie" value="1"<?= (int)$t['ter_rcie'] === 1 ? ' checked' : '' ?><?= $dis ?>></td>
  <td>Z <?= $zs[term_calaix($t)] ?? '—' ?> <small>(calaix <?= term_calaix($t) ?>)</small></td>
  <td style="white-space:nowrap"><?php if (!$ro): ?><button form="<?= $f ?>">Guardar</button><?php endif; ?>
    <?php if ($c !== (int)$act['ter_cod']): ?><form method="post" class="inl"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><button name="assignar" value="<?= $c ?>" class="sec">Aquest dispositiu</button></form><?php endif; ?>
    <?php if (!$ro && count($lista) > 1): ?><form method="post" class="inl" onsubmit="return confirm('Esborrar el terminal <?= $c ?>?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><button name="esborrar" value="<?= $c ?>" class="bad">🗑</button></form><?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if ($ro): ?><tr><td colspan="9" class="ajuda">Els terminals d'aquesta botiga es configuren a l'<b>Oficina &gt; Empresa &gt; Terminal</b> (fitxa única de l'empresa). Aquí es poden consultar i dir quin és aquest aparell.</td></tr><?php else: ?>
<tr><td><form method="post" id="fn"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="orig" value="0"></form>
  <input form="fn" type="number" name="ter_cod" value="<?= (int)max(array_map(fn($t) => (int)$t['ter_cod'], $lista ?: [['ter_cod' => 0]])) + 1 ?>" min="1" max="99" style="width:64px"></td>
  <td><input form="fn" type="text" name="ter_nom" maxlength="20" placeholder="Nom" style="width:150px"></td>
  <td><input form="fn" type="text" name="ter_pc" maxlength="40" placeholder="nom a Windows/Android" style="width:150px"></td><td></td>
  <td><input form="fn" type="number" name="ter_cal" value="<?= (int)$mare['ter_cal'] ?>" min="1" max="99" style="width:64px"></td>
  <td style="text-align:center"><input form="fn" type="checkbox" name="ter_ser" value="1"></td>
  <td style="text-align:center"><input form="fn" type="checkbox" name="ter_rcie" value="1" checked></td><td></td>
  <td><button form="fn">+ Afegir terminal</button></td></tr><?php endif; ?>
</table>
<div class="ajuda">
<p><b>Botiga</b>: el número de botiga és el de Gestió &gt; Configuració Ticket (amb el que s'envia a la central). <b>Terminal</b>: cada dispositiu (ordinador, tauleta) que obre el TPV. Es grava al tancament del Z.
<b>Calaix</b>: els terminals amb el mateix calaix comparteixen el Z; un terminal amb calaix propi té el seu Z i es tanca a part. El número de Z és únic per a tots.</p>
<p><b>Terminal mare</b>: és el servidor; envia i rep les dades de la central. <b>Sense Tancament de Caixa (1 Z)</b>, com al tpvwin: el terminal fa servir el Z del terminal mare i no pot tancar caixa ni canviar torn/calaix.</p>
<p>Per dir quin terminal és un dispositiu, obre aquesta pantalla des d'aquell dispositiu i toca <b>Aquest dispositiu</b>. Un aparell que encara no és cap terminal,
en entrar a la caixa ha de triar-ne un o donar-ne d'alta un de nou. Un terminal = un aparell: si un altre aparell l'agafa, el primer l'ha de tornar a triar.
A cada línia de tiquet queda el número de terminal; aquí es veu de quin aparell és (tipus, nom de l'ordinador, IP i darrera entrada).
El <b>nom de l'ordinador</b> s'escriu a mà: el navegador no el deixa llegir.</p>
</div></div>
<?php foot();
