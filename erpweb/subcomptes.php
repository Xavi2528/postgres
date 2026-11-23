<?php
// Subcomptes (com FACWIN): llista de les subcomptes de l'exercici i fitxa (Dades Fiscals) per donar-ne d'alta o modificar-les.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
$any = any_actual();
const CAMPS_SUB = ['g_des' => ['t', 40], 'g_nom' => ['t', 30], 'g_dni' => ['t', 12], 'g_dom' => ['t', 30], 'g_pob' => ['t', 30], 'g_pro' => ['t', 20], 'g_cpo' => ['t', 6], 'g_var' => ['k']];
$c = preg_replace('/[^0-9]/', '', (string)($_GET['c'] ?? '')); $msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $c = preg_replace('/[^0-9]/', '', (string)($_POST['g_cod'] ?? ''));
        if (strlen($c) < 3 || strlen($c) > 12) throw new RuntimeException('La subcompta ha de tenir entre 3 i 12 xifres.');
        if (($_POST['accio'] ?? '') === 'esborrar') {
            if (q1('SELECT 1 x FROM diario WHERE `any` = ? AND (lin_cta = ? OR lin_par = ?) LIMIT 1', [$any, $c, $c])) throw new RuntimeException('Aquesta subcompta té apunts: no es pot esborrar.');
            ex('DELETE FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $c]); header('Location: subcomptes.php?esborrada=' . $c); exit;
        }
        if (!q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $c])) ex('INSERT INTO subcta (`any`, g_cod) VALUES (?, ?)', [$any, $c]);
        f_guardar('subcta', CAMPS_SUB, '`any` = ? AND g_cod = ?', [$any, $c]);
        header('Location: subcomptes.php?c=' . $c . '&desada=1'); exit;
    } catch (Throwable $e) { error_log('erpweb subcomptes: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['desada'])) $msg = t('Subcompta desada.'); if (isset($_GET['esborrada'])) $msg = t('Subcompta esborrada') . ': ' . preg_replace('/\D/', '', (string)$_GET['esborrada']);
$f = $c !== '' ? (q1('SELECT * FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $c]) ?? ['g_cod' => $c]) : null;
$cerca = trim((string)($_GET['q'] ?? ''));
$llista = q("SELECT g_cod, g_des, g_nom FROM subcta WHERE `any` = ? AND (? = '' OR g_cod LIKE ? OR g_des LIKE ?) ORDER BY g_cod LIMIT 3000", [$any, $cerca, $cerca . '%', '%' . $cerca . '%']);
head('Subcomptes');
$avis = ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : '');
finestra('Subcomptes', 'major', [['nou', 'Alta Subcompta', 'href:subcomptes.php?c=0'], ['llistat', 'Llistat Llibre Major', 'href:comptes.php?m=major'], ['sortir', 'Sortir', 'href:inici.php']], $avis);
?>
<div class="subc">
 <div class="col">
  <form method="get" class="fila"><input type="search" name="q" value="<?= h($cerca) ?>" placeholder="<?= h(t('Subcompta o nom...')) ?>" style="width:28ch" autofocus><button class="sec"><?= h(t('Buscar')) ?></button></form>
  <div class="rej subllista"><table><thead><tr><th><?= h(t('Subcompta')) ?></th><th><?= h(t('Raó Social')) ?></th><th><?= h(t('Nom')) ?></th></tr></thead><tbody>
  <?php foreach ($llista as $x) echo '<tr class="clic' . ((string)$x['g_cod'] === $c ? ' on' : '') . '" data-url="subcomptes.php?c=' . h((string)$x['g_cod']) . '&amp;q=' . h(rawurlencode($cerca)) . '"><td>' . h((string)$x['g_cod']) . '</td><td>' . h((string)$x['g_des']) . '</td><td>' . h((string)$x['g_nom']) . '</td></tr>'; ?>
  </tbody></table></div>
 </div>
 <?php if ($f !== null): ?>
 <form method="post" id="fitxa" class="fitxa subfitxa" action="subcomptes.php?c=<?= h($c) ?>" data-msg="<?= h(t('Esborrar la subcompta') . ' ' . $c . '?') ?>">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="accio" id="accio" value="desar">
  <label class="c"><span><?= h(t('Subcompta')) ?></span><input name="g_cod" data-subcta value="<?= h($c !== '0' ? $c : '') ?>" class="n" maxlength="12" style="width:13ch"<?= $c === '0' ? ' autofocus' : ' readonly' ?>></label>
  <?= f_pestanyes(['df' => 'Dades Fiscals']) ?>
  <section id="df" class="pest">
    <?= f_sel('g_var', 'Centre Cost', $f, f_opciones('gcentro')) ?><?= f_txt('g_des', 'Raó Social', $f, 40, 40) ?><?= f_txt('g_nom', 'Nom', $f, 30, 32) ?><?= f_txt('g_dni', 'D.N.I./C.I.F.', $f, 12, 14) ?>
    <?= f_txt('g_dom', 'Domicili', $f, 30, 32) ?><div class="fila"><?= f_txt('g_pob', 'Població', $f, 30, 32) ?><?= f_txt('g_cpo', 'C.Postal', $f, 6, 7) ?></div><?= f_txt('g_pro', 'Província', $f, 20, 24) ?>
  </section>
  <p class="fila"><button name="desar" value="1"><?= h(t('Desar (Ctrl+S)')) ?></button><?php if ($c !== '0'): ?><button type="button" class="sec" id="besb"><?= h(t('Esborrar')) ?></button><?php endif; ?></p>
 </form>
 <?php endif; ?>
</div>
<script>
(function () { var b = document.getElementById('besb'), f = document.getElementById('fitxa'); if (b) b.addEventListener('click', function () { window.erpPregunta(f.dataset.msg).then(function (si) { if (si) { document.getElementById('accio').value = 'esborrar'; f.submit(); } }); }); })();
</script>
<?php finestra_fi(); foot();
