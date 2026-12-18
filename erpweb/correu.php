<?php
// EMPRESA › CORREU DE L'EMPRESA (ERP 2.811, 18/12/2026). L'usuari: «¿dónde tengo de tener el email que envía la empresa para estas cosas?» ·
// «en botigues… esto lo hemos hecho mal» · «entonces tendría de estar en empresa».
// És el compte de correu de tota l'empresa: la web d'encàrrecs, la web dels Amics i els llistats per e-mail (quan el treballador no en té de propi).
// Es desa al mateix lloc d'abans (web_conf: email_de, smtp_host, smtp_port, smtp_cta, smtp_pw); abans era a Botiga web › Més opcions.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/botigaweb.php';
require_login();
if (!pot_entrar('empresa.php') && !pot_entrar('botiga_web.php')) { header('Location: inici.php'); exit; }
$msg = ''; $err = '';
try { bw_taules(); } catch (Throwable $e) { $err = motivo_bd($e); }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$err) {
    csrf_check();
    try {
        if (isset($_POST['provamail'])) {
            $pa = trim((string)($_POST['provamail_a'] ?? ''));
            if (!filter_var($pa, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $pa)) throw new RuntimeException('Correu de prova: escriu l\'email on l\'has de rebre.');
            bw_conf_desar(['prova_a' => $pa]);
            $e = bw_mail_prova($pa);
            if ($e !== '') throw new RuntimeException('El correu de prova no s\'ha pogut enviar: ' . $e);
            registre('correu_provamail', $pa);
            $msg = 'Correu de prova enviat a ' . $pa . '. Mira que arribi a la safata d\'entrada (no a correu brossa).';
        } elseif (isset($_POST['desar'])) {
            $emde = strtolower(trim((string)($_POST['email_de'] ?? '')));
            if ($emde !== '' && (strlen($emde) > 80 || !filter_var($emde, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $emde))) throw new RuntimeException('L\'email que envia no és correcte.');
            $shost = strtolower(trim((string)($_POST['smtp_host'] ?? ''))); $sport = (int)($_POST['smtp_port'] ?? 587) ?: 587;
            $scta = trim((string)($_POST['smtp_cta'] ?? '')); $spw = (string)($_POST['smtp_pw'] ?? '');
            if ($shost !== '' && !preg_match('/^[a-z0-9.-]+$/', $shost)) throw new RuntimeException('El servidor de correu no és correcte (p. ex. smtp.ionos.es).');
            if ($sport < 1 || $sport > 65535) throw new RuntimeException('El port del correu no és correcte.');
            $cfA = bw_conf();   // la contrasenya guardada no s'envia mai a un servidor nou (2.548)
            if ($spw === '' && $shost !== '' && $scta !== '' && seg_canvi_servidor(['host' => $cfA['smtp_host'], 'puerto' => $cfA['smtp_port'], 'usuario' => $cfA['smtp_cta'], 'clave' => $cfA['smtp_pw']], ['host' => $shost, 'puerto' => $sport, 'usuario' => $scta])) throw new RuntimeException('Has canviat el servidor o el compte del correu. Torna a escriure la contrasenya.');
            if ($spw === '') $spw = $cfA['smtp_pw'];
            if ($shost === '' || $scta === '') { $shost = ''; $scta = ''; $spw = ''; }
            bw_conf_desar(['email_de' => $emde, 'smtp_host' => $shost, 'smtp_port' => (string)$sport, 'smtp_cta' => $scta, 'smtp_pw' => $spw]);
            registre('correu_empresa', $shost !== '' ? $scta . ' @ ' . $shost : 'pel servidor web');
            $msg = 'Correu de l\'empresa desat.';
        }
    } catch (Throwable $e) { error_log('erpweb correu: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$c = bw_conf();
$host = preg_replace('/^www\./', '', preg_replace('/[^A-Za-z0-9.-]/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
$TIT = 'Correu de l\'empresa';
head($TIT);
finestra($TIT, 'email', [['desar', 'Desar', 'submit:desar'], ['sortir', 'Sortir', 'href:inici.php']],
    ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : ''));
?>
<style>
.ce{padding:12px 16px;max-width:900px;color:#000;font-size:16px}.ce h3{margin:4px 0 8px}
.ce .box{border:1px solid #ccc;border-radius:10px;padding:12px 16px;background:#fffdf8;margin-bottom:14px}
.ce label.c{display:grid;grid-template-columns:15em 1fr;align-items:center;gap:8px;margin:8px 0}
.ce input{font:inherit;padding:5px 8px;color:#000;border:1px solid #999;border-radius:6px;background:#fff}
.ce .mut{color:#555;font-size:14px}
.ce .bt{color:#000;background:#fff;border:1px solid #777;border-radius:8px;padding:6px 12px;cursor:pointer;font:inherit}.ce .bt:hover{background:#ffe8c7}
</style>
<div class="ce">
 <?php if ($err): ?><div class="box" role="alert" style="background:#ffe0e0;border:3px solid #c00;font-weight:700">✖ <?= h($err) ?></div><?php endif; ?>
 <p class="mut">El compte de correu de tota l'empresa: d'aquí surten els correus de la <b>web d'encàrrecs</b>, de la <b>web dels Amics</b> i dels <b>llistats per e-mail</b> (quan el treballador no té un correu propi a la seva fitxa).</p>
 <form method="post" id="fitxa" data-desar-directe="1" action="correu.php" autocomplete="off">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
  <div class="box">
   <label class="c"><span>Email que envia</span><span><input name="email_de" type="email" maxlength="80" value="<?= h($c['email_de']) ?>" placeholder="p. ex. encarrecs@cangirabent.cat" autocapitalize="off" spellcheck="false" style="width:28ch"> <span class="mut">buit = oficina@<?= h($host) ?></span></span></label>
   <label class="c"><span>Servidor de correu (SMTP)</span><span><input name="smtp_host" maxlength="80" value="<?= h($c['smtp_host']) ?>" placeholder="p. ex. smtp.ionos.es" autocapitalize="off" spellcheck="false" style="width:22ch"> Port <input name="smtp_port" inputmode="numeric" value="<?= h($c['smtp_port']) ?>" style="width:7ch"><br><span class="mut">buit = pel servidor web (pot anar a correu brossa)</span></span></label>
   <label class="c"><span>Compte del correu</span><input name="smtp_cta" maxlength="80" value="<?= h($c['smtp_cta']) ?>" placeholder="p. ex. encarrecs@cangirabent.cat" autocapitalize="off" spellcheck="false" autocomplete="off" style="width:28ch"></label>
   <label class="c"><span>Contrasenya del correu</span><span><input name="smtp_pw" class="pwd" maxlength="120" value="" autocomplete="off" spellcheck="false" style="width:20ch" placeholder="<?= $c['smtp_pw'] !== '' ? '•••••• (desada)' : '' ?>"> <span class="mut"><?= $c['smtp_pw'] !== '' ? 'buit = es queda la desada' : '' ?></span></span></label>
   <input type="hidden" name="desar" value="1">
  </div>
 </form>
 <form method="post" id="fprova" action="correu.php"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"></form>
 <div class="box">
  <h3>✉️ Correu de prova</h3>
  <p class="mut">Primer desa el correu (✔ verd). Després escriu el teu email i envia la prova: ha d'arribar a la safata d'entrada, no a correu brossa.</p>
  <input form="fprova" name="provamail_a" type="email" maxlength="80" value="<?= h($c['prova_a'] ?: (string)($_POST['provamail_a'] ?? '')) ?>" placeholder="el teu email" autocapitalize="off" spellcheck="false" style="width:28ch"> <button class="bt" form="fprova" name="provamail" value="1">✉️ Enviar la prova</button>
 </div>
</div>
<?php finestra_fi(); foot();
