<?php
// CADA TREBALLADOR ES FA LA SEVA CONTRASENYA (ERP 2.550, 07/12/2026), amb el mòbil i sense entrar al programa: /contrasenya. Vegeu inc/activacio.php.
// 1) DNI i telèfon · 2) el número de 6 xifres i la contrasenya nova. La pàgina diu sempre el mateix, hi sigui o no a l'empresa: des de fora no se sap qui hi treballa.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/activacio.php';
header('X-Robots-Tag: noindex');
$torna = ['caixa' => '../tpvweb/', 'oficina' => 'login.php?m=oficina', 'obrador' => 'login.php?m=obrador'];
$de = is_string($_GET['de'] ?? null) && isset($torna[$_GET['de']]) ? $_GET['de'] : ''; $qs = $de !== '' ? '?de=' . $de : '';
if (isset($_GET['nou'])) { unset($_SESSION['act']); header('Location: activar.php' . $qs); exit; }
$err = ''; $fet = null;
$act = $_SESSION['act'] ?? null; if (!is_array($act) || (int)($act['t'] ?? 0) < time() - 3600) { $act = null; unset($_SESSION['act']); }
try {
    act_taula();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check(); $txt = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
        if (isset($_POST['dni'])) {
            $act = null; unset($_SESSION['act']);
            if (act_dni($txt('dni')) === '' || act_tel($txt('tel')) === '') $err = 'Posa el DNI sencer i un telèfon de 9 xifres.';
            elseif (!seg_intent('act1|' . seg_ip(), 'i' . bin2hex(random_bytes(6)), 20)) { http_response_code(429); $err = 'Massa intents. Espera 15 minuts.'; }
            else {
                $w = act_busca($txt('dni'), $txt('tel'));
                $_SESSION['act'] = ['c' => $w ? (int)$w['g_cod'] : 0, 't' => time()];
                header('Location: activar.php' . $qs); session_write_close(); ignore_user_abort(true);
                if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();   // el correu s'envia després de respondre: tarda igual si les dades són bones o no
                if ($w) act_envia($w);
                exit;
            }
        } elseif (!$act) $err = 'Ha passat massa estona. Torna a començar.';
        else {
            $codi = (string)preg_replace('/\s+/', '', $txt('codi')); $k = $txt('k1'); $c = (int)$act['c'];
            if ($k !== $txt('k2')) $err = 'Les dues contrasenyes no són iguals.';
            elseif (($m = act_clau_mal($k)) !== '') $err = $m;
            elseif (!seg_intent('act2|' . seg_ip(), 'i' . bin2hex(random_bytes(6)), 30)) { http_response_code(429); $err = 'Massa intents. Espera 15 minuts.'; }
            else {
                $w = $c > 0 ? q1('SELECT * FROM trabajo WHERE g_cod = ?', [$c]) : null; if ($w && !treb_actiu($w)) $w = null;
                $mestra = strlen($codi) >= 8 && es_maestra($codi);   // norma: la llave maestra val a tot arreu
                if ($w && ($mestra || act_codi_val($c, $codi)) && act_desa($c, $mestra ? null : $codi, $k)) {
                    registre('activacio', "contrasenya nova del treballador $c" . ($mestra ? ' (llave maestra)' : ''), (string)$w['g_des']);
                    unset($_SESSION['act']); $act = null; $fet = $w;
                } else { usleep(600000); $err = 'El número no és correcte o ja ha caducat.'; }
            }
        }
    }
} catch (Throwable $e) { error_log('erpweb activar: ' . $e->getMessage()); $err = 'Ara mateix no funciona. Prova-ho més tard.'; }
$emp = ''; try { $emp = trim((string)(q1('SELECT em_nom FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')])['em_nom'] ?? '')); } catch (Throwable $e) {}
$net = 'autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore';
?><!doctype html><html lang="<?= idioma() === 'es' ? 'es' : 'ca' ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="robots" content="noindex">
<meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h(t('La teva contrasenya')) ?> · fleca360</title>
<link rel="icon" type="image/png" href="../tpvweb/assets/icon-192.png?v=2">
<style>
*{box-sizing:border-box}body{margin:0;background:#faf6ef;color:#000;font:18px/1.4 system-ui,"Segoe UI",Arial,sans-serif;padding:16px}
main{max-width:460px;margin:0 auto}.cap{display:flex;align-items:center;gap:12px;margin-bottom:12px}.cap img{width:56px;height:56px;border-radius:12px}
h1{font-size:24px;margin:0;line-height:1.15}.cap small{font-size:15px}
.q{background:#fff;border:2px solid #f39a4b;border-radius:16px;padding:16px}.q p{margin:0 0 12px}
label{display:block;font-weight:700;margin:0 0 14px}input{display:block;width:100%;margin-top:4px;padding:12px;font:700 24px system-ui,Arial;color:#000;background:#fff;border:2px solid #8a8a8a;border-radius:12px}
input:focus{outline:3px solid #1f6fe0;border-color:#1f6fe0}.pwd{-webkit-text-security:disc}
button{width:100%;min-height:64px;font:800 21px system-ui,Arial;color:#000;background:linear-gradient(#e9f7ea,#bfe6c3);border:2px solid #2e7d32;border-radius:14px;cursor:pointer}
.err{background:#fde7e5;border:2px solid #b3261e;border-radius:12px;padding:12px;font-weight:700;margin:0 0 12px}
.q p.ok{font-size:64px;text-align:center;margin:0;line-height:1.2}.q p.cod{font:800 44px system-ui,Arial;text-align:center}
.peu{margin-top:16px;text-align:center}.peu a{display:inline-block;padding:10px 14px;color:#000}
</style></head><body><main>
<div class="cap"><img src="../tpvweb/assets/icon-192.png?v=2" alt=""><h1>🔑 <?= h(t('La teva contrasenya')) ?><br><small><?= h($emp) ?></small></h1></div>
<?php if ($err !== '') echo '<p class="err" role="alert">' . h(t($err)) . '</p>'; ?>
<?php if ($fet): ?>
<div class="q" role="status"><p class="ok">✅</p><p><b><?= h(trim((string)$fet['g_des'])) ?></b>: <?= h(t('Ja està! La contrasenya nova ja funciona.')) ?></p>
<p><?= h(t('El teu codi de treballador és')) ?>:</p><p class="cod"><?= (int)$fet['g_cod'] ?></p><p><?= h(t('No diguis la contrasenya a ningú. Si te n\'oblides, torna a fer el mateix.')) ?></p></div>
<?php elseif ($act): ?>
<form method="post" class="q" action="activar.php<?= h($qs) ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<p>✉️ <?= h(t('Si les dades són correctes, t\'hem enviat un número de 6 xifres a l\'e-mail de la teva fitxa. Mira també el correu brossa.')) ?></p>
<p>👤 <?= h(t('No t\'arriba, o no tens e-mail? Demana el número a l\'encarregat i posa\'l aquí.')) ?></p>
<label>🔢 <?= h(t('Número de 6 xifres')) ?><input name="codi" inputmode="numeric" maxlength="40" required autofocus <?= $net ?>></label>
<label>🔒 <?= h(t('Contrasenya nova (de 4 a 7 xifres)')) ?><input type="text" class="pwd" name="k1" inputmode="numeric" maxlength="7" required <?= $net ?>></label>
<label>🔒 <?= h(t('Torna a escriure la contrasenya')) ?><input type="text" class="pwd" name="k2" inputmode="numeric" maxlength="7" required <?= $net ?>></label>
<button>✔ <?= h(t('Desar la contrasenya')) ?></button></form>
<?php else: ?>
<form method="post" class="q" action="activar.php<?= h($qs) ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<p><?= h(t('Posa el teu DNI i el teu telèfon, els mateixos que té l\'empresa.')) ?></p>
<label>👤 DNI / NIE<input name="dni" maxlength="20" required autofocus value="<?= h(is_string($_POST['dni'] ?? null) ? $_POST['dni'] : '') ?>" <?= $net ?>></label>
<label>📱 <?= h(t('Telèfon')) ?><input name="tel" inputmode="tel" maxlength="20" required value="<?= h(is_string($_POST['tel'] ?? null) ? $_POST['tel'] : '') ?>" <?= $net ?>></label>
<button><?= h(t('Continuar')) ?> ➜</button></form>
<?php endif; ?>
<p class="peu"><?php if ($act) echo '<a href="activar.php?nou=1' . ($de !== '' ? '&amp;de=' . $de : '') . '">↺ ' . h(t('Tornar a començar')) . '</a>'; if ($de !== '') echo '<a href="' . h($torna[$de]) . '">← ' . h(t('Tornar')) . '</a>'; ?></p>
</main></body></html>
