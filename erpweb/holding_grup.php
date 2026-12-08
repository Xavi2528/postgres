<?php
// 2.627: BALANÇ DEL GRUP (societat holding): tria de les empreses i la data; el llistat el fa holding_grup_imp.php. Aquí també es connecta cada empresa
// controlada amb la seva base (hold_emp.base): només amb la llave maestra, perquè deixa llegir la comptabilitat d'una altra empresa. Mai no s'hi escriu.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_once __DIR__ . '/inc/holding.php';
require_login();
ho_entra('comptes.php');
$any = any_actual(); $f = ficha_empresa() ?? []; $msg = (string)($_SESSION['ho_msg'] ?? ''); unset($_SESSION['ho_msg']); $err = ''; $emps = [];
try {
    ho_taules();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        $e = q1('SELECT * FROM hold_emp WHERE id = ?', [(int)($_POST['emp'] ?? 0)]); if (!$e) throw new RuntimeException(t('Tria una empresa controlada.'));
        $b = trim((string)($_POST['base'] ?? ''));
        if (freno_bloqueado('mestra')) throw new RuntimeException(t('Massa intents. Espera 15 minuts.'));
        if (!es_maestra((string)($_POST['mestra'] ?? ''))) { freno_fallo('mestra'); usleep(600000); throw new RuntimeException(t('La llave maestra no és correcta.')); }
        freno_ok('mestra');
        if ($b === '') { ex('UPDATE hold_emp SET base = NULL WHERE id = ?', [$e['id']]); registre('holding_base', $e['nom'] . ': desconnectada'); $_SESSION['ho_msg'] = $e['nom'] . ': ' . t('desconnectada.'); }
        else {
            [$m, $nom, $nif] = ho_base_prova($b); if ($m !== '') throw new RuntimeException($m);
            if (ho_nif($e['nif']) === '') throw new RuntimeException(t('Falta el NIF de l\'empresa a la fitxa de la societat.'));
            if (ho_nif($nif) !== ho_nif($e['nif'])) throw new RuntimeException(sprintf(t('En aquesta base hi ha «%s» amb un altre NIF (o sense): no s\'ha connectat.'), $nom));
            if (q1('SELECT 1 x FROM hold_emp WHERE base = ? AND id <> ?', [$b, $e['id']])) throw new RuntimeException(t('Aquesta base ja és d\'una altra empresa controlada.'));
            ex('UPDATE hold_emp SET base = ? WHERE id = ?', [$b, $e['id']]); registre('holding_base', $e['nom'] . ' → ' . $b); $_SESSION['ho_msg'] = $e['nom'] . ': ' . t('connectada.');
        }
        header('Location: holding_grup.php'); exit;
    }
} catch (Throwable $x) { if ($x instanceof PDOException) error_log('erpweb holding_grup: ' . $x->getMessage()); $err = $x instanceof PDOException ? motivo_bd($x) : $x->getMessage(); }
try { $emps = q('SELECT * FROM hold_emp WHERE baixa IS NULL OR baixa > ? ORDER BY nom, id', ["$any-01-01"]); } catch (Throwable $x) {}
$fi = substr((string)($f['g_fef'] ?? ''), 0, 10) ?: "$any-12-31"; $con = array_filter($emps, fn($e) => (string)$e['base'] !== '');
head('Balanç del grup');
finestra('Balanç del grup', 'major', array_merge([['inf', 'INF', 'id:hoinfb']], llistat_botons()), ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : ''));
?>
<div id="hoinf" hidden style="background:#fffbe6;border:1px solid #e0c96a;padding:8px 12px;border-radius:4px;margin:6px 0;color:#000"><ul>
 <li><?= h(t('Una columna per empresa, la suma, el que s\'elimina perquè és entre elles, i el grup. Només es llegeix: no es pot canviar res de les altres empreses.')) ?></li>
 <li><?= h(t('S\'elimina el que porta el NIF d\'una altra empresa del grup: clients, proveïdors i subcomptes (Dades Fiscals), i les despeses i ingressos de les seves factures. També les participacions i els dividends.')) ?></li>
 <li><b><?= h(t('Diferències entre empreses')) ?></b>: <?= h(t('una empresa ho té apuntat i l\'altra no, o hi falta el NIF. S\'ha de revisar.')) ?></li>
 <li><?= h(t('Les empreses del 50 % o menys surten sense marcar: normalment no es sumen al grup.')) ?></li>
 <li><?= h(t('És un resum per controlar el grup. No són els comptes consolidats oficials.')) ?></li></ul></div>
<form id="fitxa" class="fitxa comptes" style="flex:none" onsubmit="return false" data-llistat="holding_grup_imp.php"><div class="rs"><div class="col">
  <fieldset class="caixeta fila"><legend><?= h(t('Tipus LListat')) ?></legend><label class="k"><input type="radio" name="m" value="res" checked> <?= h(t('Resum')) ?></label><label class="k"><input type="radio" name="m" value="cta"> <?= h(t('Per comptes')) ?></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Data')) ?></legend><label class="c"><span><?= h(t('Fins a')) ?></span><input type="date" name="fin" value="<?= h($fi) ?>" autofocus></label></fieldset>
  <fieldset class="caixeta"><legend><?= h(t('Empreses')) ?></legend>
   <label class="k"><input type="checkbox" name="emp[]" value="0" checked> <?= h((string)($f['em_nom'] ?? '')) ?> (holding)</label>
   <?php foreach ($con as $e) echo '<label class="k"><input type="checkbox" name="emp[]" value="' . (int)$e['id'] . '"' . ($e['pct'] === null || (float)$e['pct'] > 50 ? ' checked' : '') . '> ' . h($e['nom'] . ($e['pct'] !== null ? ' · ' . ((float)$e['pct'] + 0) . ' %' : '')) . '</label>';
   if (!$con) echo '<p>' . h(t('Encara no hi ha cap empresa connectada.')) . '</p>'; ?></fieldset>
</div></div></form>
<?php if ($emps): ?><details style="color:#000;margin-top:10px"<?= !$con || $err ? ' open' : '' ?>><summary style="cursor:pointer"><b><?= h(t('Connectar les empreses')) ?></b></summary>
 <p><?= h(t('Escriu la base de dades de cada empresa (per exemple, seva001) i la llave maestra. En blanc, es desconnecta.')) ?></p>
 <?php foreach ($emps as $e): ?><form method="post" action="holding_grup.php" data-no-pregunta class="fila" autocomplete="off" style="align-items:end;margin:6px 0"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="emp" value="<?= (int)$e['id'] ?>">
  <b style="min-width:24ch"><?= (string)$e['base'] !== '' ? '✔' : '—' ?> <?= h($e['nom']) ?></b>
  <label class="c"><span><?= h(t('Base')) ?></span><input name="base" maxlength="64" style="width:20ch" value="<?= h((string)$e['base']) ?>"></label>
  <label class="c" style="grid-template-columns:auto auto auto"><span><?= h(t('Llave maestra')) ?></span><input type="text" class="pwd" name="mestra" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore required style="width:16ch"></label>
  <button style="color:#000;background:#eef3fb;border:1px solid #9fb3d6"><?= h(t('Connectar')) ?></button></form><?php endforeach; ?></details>
<?php else: ?><p style="color:#000"><?= h(t('Primer posa les empreses controlades a la fitxa de la societat.')) ?></p><?php endif; ?>
<script>document.getElementById('hoinfb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('hoinf'); p.hidden = !p.hidden; };</script>
<?php finestra_fi(); foot();
