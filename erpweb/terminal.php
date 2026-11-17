<?php
// Terminal (com FACWIN, Empresa > Terminal): com treballa cada ordinador. A l'entrada es tria el terminal (es recorda en aquell navegador).
//   Empresa i any per defecte, i per a l'obrador: presència, botiga, proveïdor, sèries de fabricació i de comanda/compra,
//   balança i port, pantalles de compra i de fabricació (t15pant), magatzem i centre de fabricació.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
terminal_taula();
const CAMPS_TERM = ['em_des' => ['t', 20], 'em_usu' => ['t', 40], 'em_emp' => ['t', 4], 'em_any' => ['t', 5], 'em_pre' => ['b'], 'em_pan' => ['n'], 'em_prov' => ['n'], 'em_ser' => ['t', 1], 'em_ser1' => ['t', 1],
                    'em_bal' => ['n'], 'em_port' => ['n'], 'em_pant' => ['n'], 'em_pantf' => ['n'], 'em_alm' => ['n'], 'em_fab' => ['n']];
$c = (int)($_GET['c'] ?? ($_SESSION['term'] ?? 0)); $msg = ''; $err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        $c = (int)($_POST['em_ter'] ?? 0); if ($c < 1) throw new RuntimeException('Codi no vàlid.');
        if (($_POST['accio'] ?? '') === 'esborrar') {
            if ($c === (int)($_SESSION['term'] ?? 0)) throw new RuntimeException('No pots esborrar el terminal amb què has entrat.');
            ex('DELETE FROM terminal WHERE em_ter = ?', [$c]); header('Location: terminal.php?esborrat=' . $c); exit;
        }
        if (trim((string)($_POST['em_des'] ?? '')) === '') throw new RuntimeException('Posa el nom.');
        if (!q1('SELECT 1 x FROM terminal WHERE em_ter = ?', [$c])) ex('INSERT INTO terminal (em_ter) VALUES (?)', [$c]);
        f_guardar('terminal', CAMPS_TERM, 'em_ter = ?', [$c]);
        header('Location: terminal.php?c=' . $c . '&desat=1'); exit;
    } catch (Throwable $e) { error_log('erpweb terminal: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['desat'])) $msg = t('Terminal desat.'); if (isset($_GET['esborrat'])) $msg = t('Terminal esborrat') . ': ' . (int)$_GET['esborrat'];
$llista = terminals();
$nou = isset($_GET['nou']);
if ($nou) $c = (int)(max(array_keys($llista) ?: [0]) + 1);
$f = (!$nou && $c) ? (q1('SELECT * FROM terminal WHERE em_ter = ?', [$c]) ?? null) : null;
if (!$f && !$nou && $llista) { $c = (int)array_key_first($llista); $f = q1('SELECT * FROM terminal WHERE em_ter = ?', [$c]); }
$f = $f ?? ['em_ter' => $c ?: 1, 'em_emp' => empresa_actual(), 'em_any' => (string)any_actual(), 'em_ser' => 'A', 'em_ser1' => 'A', 'em_bal' => 0];
$emps = []; try { foreach (q('SELECT em_cod, MAX(em_nom) em_nom FROM empresa GROUP BY em_cod ORDER BY em_cod') as $x) $emps[(string)$x['em_cod']] = $x['em_cod'] . ' - ' . $x['em_nom']; } catch (Throwable $e) {}
$balances = [0 => 'ECO o CAMPESA Basic RK10 Prot.'];
head('Terminal');
$avis = ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : '');
finestra('Terminal', 'eines', [['nou', 'Alta Terminal', 'href:terminal.php?nou=1'], ['esborrar', 'Esborrar', ($f && !$nou && isset($llista[(int)$f['em_ter']])) ? 'id:besb' : null], ['desar', 'Desar (Ctrl+S)', 'submit:desar'], ['sortir', 'Sortir', 'href:inici.php']], $avis);
?>
<div class="subc">
 <div class="col">
  <div class="rej subllista"><table><thead><tr><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Nom')) ?></th></tr></thead><tbody>
  <?php foreach ($llista as $k => $v) echo '<tr class="clic' . ($k === (int)$f['em_ter'] && !$nou ? ' on' : '') . '" data-url="terminal.php?c=' . $k . '"><td class="n">' . $k . '</td><td>' . h($v) . ($k === (int)($_SESSION['term'] ?? 0) ? ' ✔' : '') . '</td></tr>';
  if (!$llista) echo '<tr><td colspan="2" class="mut">' . h(t('Encara no hi ha cap terminal.')) . '</td></tr>'; ?>
  </tbody></table></div>
  <p class="mut"><?= h(t('✔ = el terminal amb què has entrat. Cada ordinador tria el seu terminal a l\'entrada.')) ?></p>
 </div>
 <form method="post" id="fitxa" class="fitxa" action="terminal.php?c=<?= (int)$f['em_ter'] ?>" data-msg="<?= h(t('Esborrar el terminal') . ' ' . (int)$f['em_ter'] . '?') ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" id="accio" value="desar">
  <label class="c"><span><?= h(t('Codi')) ?></span><input name="em_ter" value="<?= (int)$f['em_ter'] ?>" class="n" style="width:6ch"<?= $nou ? ' autofocus' : ' readonly' ?>></label>
  <?= f_txt('em_des', 'Nom', $f, 20, 30, $nou ? '' : ' autofocus') ?>
  <?= f_txt('em_usu', 'Usuari', $f, 40, 40) ?>
  <div class="fila"><?= f_sel('em_emp', 'Empresa', $f, $emps) ?><?= f_txt('em_any', 'Any', $f, 5, 6) ?></div>
  <fieldset class="caixeta"><legend><b><u><?= h(t('Obrador')) ?></u></b></legend>
    <?= f_chk('em_pre', 'Presencia Treballadors', $f) ?>
    <div class="fila"><?= f_num('em_pan', 'Botiga', $f, 6) ?><?= f_num('em_prov', 'Prov.', $f, 6) ?><?= f_sel('em_ser', 'Serie Fabricació', $f, f_opciones('gserie', 'g_cod', 'g_cod')) ?><?= f_sel('em_ser1', 'Serie Comanda/Compra', $f, f_opciones('gserie', 'g_cod', 'g_cod')) ?></div>
    <div class="fila"><?= f_sel('em_bal', 'Balança', $f, $balances) ?><?= f_num('em_port', 'Port', $f, 4) ?></div>
    <div class="fila"><?= f_sel('em_pant', 'Pantalla Compra', $f, f_opciones('t15pant')) ?><?= f_sel('em_alm', 'Magatzem', $f, f_opciones('almacen')) ?></div>
    <div class="fila"><?= f_sel('em_pantf', 'Pantalla Fab.', $f, f_opciones('t15pant')) ?><?= f_sel('em_fab', 'C.Fab.', $f, f_opciones('gfab')) ?></div>
  </fieldset>
  <p class="fila"><button name="desar" value="1"><?= h(t('Desar (Ctrl+S)')) ?></button></p>
 </form>
</div>
<script>
(function () { var b = document.getElementById('besb'), f = document.getElementById('fitxa'); if (b) b.addEventListener('click', function () { window.erpPregunta(f.dataset.msg).then(function (si) { if (si) { document.getElementById('accio').value = 'esborrar'; f.submit(); } }); }); })();
</script>
<?php finestra_fi(); foot();
