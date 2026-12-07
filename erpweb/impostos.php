<?php
// 2.565: Empresa › carpeta IMPOSTOS (dins la fitxa, ?dins=1&e=codi). Dades per a les factures electròniques (XML), VeriFactu i SII.
// Els botons de VeriFactu i del SII i les dades de VeriFactu demanen SEMPRE la llave maestra (l'usuari). No es poden tenir tots dos: qui és al SII no fa VeriFactu.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/fiscal.php';
require __DIR__ . '/inc/vf_docs.php';
require_login();
if (!pot_entrar('empresa.php')) { http_response_code(403); exit(h(t('No tens permís per entrar aquí.'))); }   // qui no pot obrir l'Empresa tampoc canvia l'IBAN
$emp =preg_replace('/\D/', '', (string)($_GET['e'] ?? empresa_actual())) ?: (string)empresa_actual(); if (!emp_permesa($emp)) $emp = (string)empresa_actual();
$AQ = 'impostos.php?dins=1&e=' . rawurlencode($emp); $msg = ''; $err = '';
try { fiscal_taula(); } catch (Throwable $e) { error_log('erpweb impostos: ' . $e->getMessage()); $err = motivo_bd($e); }
$llegeix = fn() => q1('SELECT * FROM empresa WHERE em_cod = ? ORDER BY CAST(em_any AS UNSIGNED) DESC LIMIT 1', [$emp]) ?? [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check(); $fer = (string)($_POST['fer'] ?? '');
    try {
        if (!$llegeix()) throw new RuntimeException('Aquesta empresa no existeix.');
        if ($fer === 'dades') {
            $raz = mb_substr(trim((string)($_POST['em_raz'] ?? '')), 0, 80); $iban = fiscal_iban((string)($_POST['em_iban'] ?? ''));
            ex('UPDATE empresa SET em_raz = ?, em_iban = ? WHERE em_cod = ?', [$raz ?: null, $iban ?: null, $emp]); registre('impostos_dades', 'empresa ' . $emp);
        } elseif (in_array($fer, ['verif', 'sii', 'vfconf'], true)) {
            if (freno_bloqueado('mestra')) throw new RuntimeException('Massa intents. Torna-ho a provar d\'aquí a 15 minuts.');
            if (!es_maestra((string)($_POST['clau_mestra'] ?? ''))) { freno_fallo('mestra'); throw new RuntimeException('La llave maestra no és correcta.'); }
            freno_ok('mestra');
            if ($fer === 'vfconf') {
                $nom = mb_substr(trim((string)($_POST['prod_nom'] ?? '')), 0, 120); $nif = trim((string)($_POST['prod_nif'] ?? '')); $inst = trim((string)($_POST['inst'] ?? ''));
                if ($nif !== '') { try { $nif = vf_nif($nif); } catch (InvalidArgumentException $x) { throw new RuntimeException('El NIF del productor no és correcte.'); } }
                if ($inst !== '' && !preg_match('/^[A-Za-z0-9-]{1,30}$/', $inst)) throw new RuntimeException('El codi d\'instal·lació només pot portar lletres, números i guions.');
                vf_taules(db()); foreach (['prod_nom' => $nom, 'prod_nif' => $nif, 'inst' => $inst] as $k => $v) ex('INSERT INTO vf_conf (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
                registre('verifactu_dades', 'empresa ' . $emp);
            } else {
                $on = ($_POST['posa'] ?? '') === '1'; $col = $fer === 'verif' ? 'em_verif' : 'em_sii'; $altre = $fer === 'verif' ? 'em_sii' : 'em_verif'; $f = $llegeix();
                if ($on && !empty($f[$altre])) throw new RuntimeException('VeriFactu i el SII no poden estar marcats alhora: primer treu l\'altre.');
                if ($on) foreach (fiscal_dades($f) as [$n, , $ok]) if (!$ok) throw new RuntimeException(sprintf(t('Abans s\'ha d\'arreglar: %s.'), t($n)));
                ex("UPDATE empresa SET $col = ? WHERE em_cod = ?", [$on ? 1 : 0, $emp]); registre($fer === 'verif' ? 'verifactu_boto' : 'sii_boto', 'empresa ' . $emp . ': ' . ($on ? 'SI' : 'NO'));
            }
        } else throw new RuntimeException('Acció desconeguda.');
        header('Location: ' . $AQ . '&ok=1'); exit;
    } catch (Throwable $e) { if ($e instanceof PDOException) error_log('erpweb impostos: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['ok'])) $msg = 'Desat.';
$f = []; try { $f = $llegeix(); } catch (Throwable $e) { $err = $err ?: motivo_bd($e); }
$c = []; try { $c = array_column(q('SELECT k, v FROM vf_conf'), 'v', 'k'); } catch (Throwable $e) {}   // encara sense taula
$vf = !empty($f['em_verif']); $sii = !empty($f['em_sii']); $cert = fiscal_certificat($emp) !== null; $vig = fiscal_vigila($f);
$v = fn($k, $d = null) => h((string)($_POST[$k] ?? $d ?? $f[$k] ?? ''));
head('Impostos');
?>
<style>
.imp{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:12px;align-items:start;color:#000}.imp section{background:#fff;border:1px solid #c5d0e0;border-radius:8px;padding:12px}
.imp h3{margin:0 0 8px;display:flex;align-items:center;gap:8px;color:#000}.imp label{display:block;margin:8px 0;font-size:13px}.imp label input{display:block;width:100%;box-sizing:border-box;font-size:15px;padding:5px 6px;margin-top:2px}
.imp table{border-collapse:collapse;width:100%}.imp td{padding:4px 6px;border-bottom:1px solid #e3e8f0}.imp button,.imp a.b{display:inline-block;color:#000;background:#eef3fb;border:1px solid #9fb3d6;border-radius:8px;padding:9px 14px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none;margin:4px 4px 0 0}
.imp .est{font-size:13px;font-weight:700;padding:2px 10px;border-radius:10px;background:#eee;color:#000}.imp .est.si{background:#c8efca}.imp .est.no{background:#ffe0b2}.imp details{margin-top:10px}.imp summary{cursor:pointer;font-weight:700}
#infb,#dmes .botons button{color:#000;background:#eef3fb;border:1px solid #9fb3d6;font-weight:700}
.imp .vig,#dmes .vig{background:#fff3b0;color:#000;padding:6px 10px;border-radius:6px;font-weight:700}.imp .vig.ara,.imp .vig.tard{background:#ffd0ca}#dmes .vig{max-width:36ch}
#infp{background:#fffbe6;border:1px solid #e0c96a;border-radius:6px;padding:8px 12px;margin:0 0 10px;color:#000}
</style>
<?php if ($msg) echo '<p class="okmsg" role="status">✔ ' . h(t($msg)) . '</p>'; if ($err) echo '<p class="err" role="alert">' . h(t($err)) . '</p>'; ?>
<p style="margin:0 0 8px"><button type="button" id="infb" style="color:#000">INF</button></p>
<div id="infp" hidden><ul>
 <li><b><?= h(t('Factures electròniques (XML)')) ?></b>: <?= h(t('les dades de l\'empresa que surten a l\'XML. El NIF i l\'adreça es canvien a dalt, a la fitxa.')) ?></li>
 <li><b>VeriFactu</b>: <?= h(t('un registre de cada tiquet i factura, enviat a Hisenda al moment. Es prepara aquí; el programa encara no registra ni envia res.')) ?></li>
 <li><b>SII</b>: <?= h(t('els llibres d\'IVA enviats a Hisenda en pocs dies. Només per a empreses grans, les del REDEME i les que s\'hi apunten. Pregunta-ho al gestor.')) ?></li>
 <li><?= h(t('VeriFactu i el SII no poden anar junts. Els botons demanen la llave maestra.')) ?></li></ul></div>
<div class="imp">
<section><h3><?= h(t('Factures electròniques (XML)')) ?></h3>
 <table><?php foreach (fiscal_dades($f) as [$n, $x, $ok]) echo '<tr><td>' . h(t($n)) . '</td><td>' . h($x) . '</td><td>' . ($ok ? '✔' : '<b class="err">' . h(t($x === '' ? 'Falta' : 'No és correcte')) . '</b>') . '</td></tr>'; ?></table>
 <form method="post" action="<?= h($AQ) ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="fer" value="dades">
  <label><?= h(t('Nom fiscal complet (si no hi cap a Titular)')) ?><input name="em_raz" maxlength="80" value="<?= $v('em_raz') ?>"></label>
  <label><?= h(t('IBAN on et paguen les factures')) ?><input name="em_iban" maxlength="42" value="<?= h(trim(chunk_split((string)($_POST['em_iban'] ?? $f['em_iban'] ?? ''), 4, ' '))) ?>"></label>
  <button type="submit">✔ <?= h(t('Desar')) ?></button></form>
</section>
<section><h3>VeriFactu <span class="est <?= $vf ? 'si' : '' ?>"><?= h(t($vf ? 'Marcat' : 'No marcat')) ?></span></h3>
 <p><?= h(t(VF_DISPONIBLE ? 'Amb el botó marcat, cada factura i tiquet queda registrat en desar-lo i ja no es pot canviar.' : 'En preparació: encara que el marquis, el programa no registra ni envia res a Hisenda.')) ?></p>
 <?php if ($vig !== ''): ?><p class="vig <?= $vig ?>">⏰ <?= h(fiscal_vigila_text($vig)) ?></p><?php endif; ?>
 <button type="button" data-fer="verif"<?= $vig === 'aviat' && !$vf ? ' data-avis="' . h(fiscal_vigila_text($vig)) . '"' : '' ?> data-posa="<?= $vf ? 0 : 1 ?>">🔒 <?= h(t($vf ? 'Treure VeriFactu' : 'Marcar VeriFactu')) ?></button>
 <details<?= ($_POST['fer'] ?? '') === 'vfconf' ? ' open' : '' ?>><summary><?= h(t('Dades de VeriFactu')) ?></summary><form method="post" id="fvc" action="<?= h($AQ) ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="fer" value="vfconf"><input type="hidden" name="clau_mestra" value="">
  <label><?= h(t('Productor del programa: nom')) ?><input name="prod_nom" maxlength="120" value="<?= $v('prod_nom', $c['prod_nom'] ?? '') ?>"></label>
  <label><?= h(t('Productor del programa: NIF')) ?><input name="prod_nif" maxlength="12" value="<?= $v('prod_nif', $c['prod_nif'] ?? '') ?>"></label>
  <label><?= h(t('Codi d\'instal·lació (únic per a cada empresa)')) ?><input name="inst" maxlength="30" value="<?= $v('inst', $c['inst'] ?? '') ?>"></label>
  <button type="submit">🔒 <?= h(t('Desar')) ?></button></form></details>
</section>
<section><h3>SII <span class="est <?= $sii ? 'si' : '' ?>"><?= h(t($sii ? 'Marcat' : 'No marcat')) ?></span></h3>
 <table><tr><td><?= h(t('Certificat al servidor')) ?></td><td><span class="est <?= $cert ? 'si' : 'no' ?>"><?= h(t($cert ? 'Posat' : 'No posat')) ?></span></td></tr></table>
 <p><?= h(t('Pots preparar i revisar el fitxer sense marcar-lo. Per enviar-lo cal marcar el SII i tenir el certificat al servidor.')) ?></p>
 <button type="button" data-fer="sii" data-posa="<?= $sii ? 0 : 1 ?>">🔒 <?= h(t($sii ? 'Treure el SII' : 'Marcar el SII')) ?></button>
 <?php if ($emp === (string)empresa_actual()): ?><a class="b" href="sii.php" target="_parent"><?= h(t('Preparar l\'enviament del SII')) ?></a><?php endif; ?>
</section>
</div>
<form method="post" id="fbot" action="<?= h($AQ) ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="fer"><input type="hidden" name="posa"><input type="hidden" name="clau_mestra"></form>
<dialog id="dmes" class="dpregunta"><p class="vig" hidden></p><p><?= h(t('Escriu la llave maestra.')) ?></p><p><input type="text" class="pwd" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="width:22ch;font-size:18px;padding:6px"></p>
 <div class="botons"><button type="button" class="si"><?= h(t('Acceptar')) ?></button><button type="button" class="no sec"><?= h(t('Cancel·lar')) ?></button></div></dialog>
<script>(function () {
  var d = document.getElementById('dmes'), i = d.querySelector('input'), fb = document.getElementById('fbot'), fv = document.getElementById('fvc'), desti = null;
  document.getElementById('infb').onclick = function () { var p = document.getElementById('infp'); p.hidden = !p.hidden; };
  function demana(f, avis) { var a = d.querySelector('.vig'); a.textContent = avis || ''; a.hidden = !avis; desti = f; i.value = ''; d.showModal(); i.focus(); }
  function fi() { if (!i.value.trim()) { i.focus(); return; } desti.elements.clau_mestra.value = i.value; d.close(); HTMLFormElement.prototype.submit.call(desti); }
  document.querySelectorAll('[data-fer]').forEach(function (b) { b.onclick = function () { fb.elements.fer.value = b.dataset.fer; fb.elements.posa.value = b.dataset.posa; demana(fb, b.dataset.avis); }; });
  fv.addEventListener('submit', function (ev) { ev.preventDefault(); demana(fv); });
  d.querySelector('.si').onclick = fi; d.querySelector('.no').onclick = function () { d.close(); };
  d.addEventListener('keydown', function (ev) { ev.stopPropagation(); if (ev.key === 'Enter') { ev.preventDefault(); fi(); } });
})();</script>
<?php foot();
