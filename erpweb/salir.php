<?php
require __DIR__ . '/inc/app.php';
// 1.59 (l'usuari): en sortir de l'Obrador es va a la portada de la web (Botiga · Oficina · Obrador)
// 1.67 (l'usuari: «la oficina al salir se queda en pantalla trabajadores, ha de salir del todo»): l'Oficina també surt del tot, a la portada.
//   Es fa amb top.location perquè Empresa > Sortir s'obre dins del marc de l'Oficina i la portada no ha de quedar a dins.
if (!empty($_SESSION['botiga'])) { header('Location: pont.php?sortir=1'); exit; }   // sessió de botiga (des del TPV): torna a la caixa
// 2.248 (30/11/2026, l'usuari: «al salir del programa nos vamos a pantalla terminales, error» → ha d'anar a la PORTADA): si aquest aparell és
// el terminal de la sessió, se li torna a donar el pas d'entrada (30 minuts) i la portada no demana el terminal
require_once __DIR__ . '/inc/entrada.php';
$termSortir = (int)($_SESSION['term'] ?? 0);
$passPortada = function (bool $oficina = false) use ($termSortir): void {
    if ($termSortir < 1) return;
    try { $t = q1('SELECT * FROM terminal WHERE em_ter = ? AND em_disp = ?', [$termSortir, disp_token()]);
          // 2.489 (l'usuari: «només ha de tornar al menú la versió Oficina» · «des que tenim l'entrada en Python»): de l'Oficina, el terminal de la
          // sessió (el programa fleca360 hi entra amb el seu pase) encara que l'aparell no lligui → sempre al menú general
          if (!$t && $oficina) { $t = q1('SELECT * FROM terminal WHERE em_ter = ?', [$termSortir]); if ($t && (int)($t['em_ofi'] ?? 0) !== 1 && (int)($t['em_adm'] ?? 0) !== 1) $t = null; }
          if ($t && ent_tipus($t) !== '') ent_marcar($t); }
    catch (Throwable $e) { error_log('erpweb salir pas: ' . $e->getMessage()); }
};
// 25/11/2026 (l'usuari: «en la sortida d'Oficina també hem de demanar el treballador que surt, per controlar les sessions»):
// a l'Oficina (no a l'Obrador, que ja pregunta qui surt a Presència) es tria qui surt i posa la seva Clau; queda al registre.
if (!empty($_SESSION['ok']) && empty($_SESSION['obrador'])) {
    $err = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        $c = (int)($_POST['treb'] ?? 0); $clau = trim((string)($_POST['clau'] ?? ''));
        $tr = $c ? q1('SELECT g_cod, g_des, g_cla FROM trabajo WHERE g_cod = ?', [$c]) : null;
        $fre = $_SESSION['sor_fre'] ?? ['n' => 0, 't' => 0];
        if (!$tr) $err = t('Tria qui surt.');
        elseif ($fre['n'] >= 5 && time() - $fre['t'] < 300 && !es_maestra($clau)) $err = t('Massa intents. Espera 5 minuts.');
        elseif (!es_maestra($clau) && !seg_clau_treb($c, (string)$tr['g_cla'], $clau)) { $_SESSION['sor_fre'] = ['n' => $fre['n'] + 1, 't' => time()]; usleep(600000); $err = t('Clau incorrecta.'); }
        else {
            $qui = (int)$tr['g_cod'] . ' ' . trim((string)$tr['g_des']);
            registre('sortir', 'surt: ' . $qui . ((int)$tr['g_cod'] !== (int)($_SESSION['treb'] ?? 0) ? ' (la sessió era de ' . ($_SESSION['usuari'] ?? '?') . ')' : ''));
            actiu_treure(); $_SESSION = []; session_destroy(); $passPortada(true);
            header('Cache-Control: no-store');
            echo '<!doctype html><meta charset="utf-8"><title>Fleca360</title><script>try { top.__deixaSortir(); } catch (e) {} try { top.location.replace("../index.php?menu=1"); } catch (e) { location.replace("../index.php?menu=1"); }</script>'
               . '<noscript><meta http-equiv="refresh" content="0;url=../index.php?menu=1"></noscript>';
            exit;
        }
    }
    $jo = (int)($_SESSION['treb'] ?? 0); $trebs = [];
    try { $trebs = q("SELECT g_cod, g_des FROM trabajo WHERE (g_baja IS NULL OR g_baja > CURDATE()) AND (COALESCE(g_ofi, 0) = 1 OR g_cod = ?) ORDER BY g_des", [$jo]); } catch (Throwable $e) {}
    header('Cache-Control: no-store');
    ?><!doctype html><html lang="ca" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h(t('Sortir de l\'Oficina')) ?></title>
<link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>">
<style>
body{display:grid;place-items:center;min-height:100vh;margin:0;background:#f6f4ef;font:16px system-ui,sans-serif;color:#111}
.sor{background:#fff;border-radius:14px;box-shadow:0 6px 24px rgba(0,0,0,.15);width:min(440px,94vw);overflow:hidden}
.sor .cap{background:#8a5a2b;color:#fff;padding:12px 16px;font:700 20px system-ui}.sor .cos{padding:14px 16px;display:flex;flex-direction:column;gap:10px}
.sor label{display:flex;flex-direction:column;gap:4px;font-weight:700}.sor select{font-size:18px;padding:6px;color:#111}
.sor .vis{font:700 28px ui-monospace,monospace;text-align:center;letter-spacing:.3em;min-height:40px;background:#fffbea;border:1px solid #e5dcc0;border-radius:8px;color:#111}
.sor .tec{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}.sor .tec button{font:700 22px system-ui;padding:10px 0;border:1px solid #cfc8b3;border-radius:10px;background:linear-gradient(#fff,#ece6d7);color:#111;cursor:pointer}
.sor .peu{display:flex;gap:10px;justify-content:flex-end}.sor .peu button,.sor .peu a{font:700 18px system-ui;padding:10px 18px;border-radius:8px}
.sor .err{color:#b3261e;font-weight:700;margin:0}
</style></head><body>
<form method="post" class="sor" id="sor" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="clau" id="clau">
 <div class="cap">👋 <?= h(t('Qui surt de l\'Oficina?')) ?> <span style="font-weight:400">· <?= h(domini_web()) ?></span></div>
 <div class="cos">
  <?php if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
  <label><?= h(t('Treballador')) ?><select name="treb" required><option value=""></option><?php foreach ($trebs as $x) echo '<option value="' . (int)$x['g_cod'] . '"' . ((int)$x['g_cod'] === ((int)($_POST['treb'] ?? 0) ?: $jo) ? ' selected' : '') . '>' . h(trim((string)$x['g_des'])) . '</option>'; ?></select></label>
  <div><b><?= h(t('La seva Clau')) ?></b><div class="vis" id="vis"></div></div>
  <div class="tec" id="tec"><?php foreach ([7, 8, 9, 4, 5, 6, 1, 2, 3] as $k) echo '<button type="button" data-k="' . $k . '">' . $k . '</button>'; ?><button type="button" data-k="X">⌫</button><button type="button" data-k="0">0</button><button type="button" data-k="C">C</button></div>
  <div class="peu"><a class="btn sec" href="index.php" target="_top"><?= h(t('Cancel·lar')) ?></a><button class="bsurt"><?= icona_f('sortir', 26) ?><span><?= h(t('Sortir')) ?></span></button></div>
 </div>
</form>
<script>
(function () {
  var c = '', v = document.getElementById('vis'), h = document.getElementById('clau');
  function pinta() { v.textContent = c.replace(/./g, '●'); h.value = c; }
  document.getElementById('tec').addEventListener('click', function (e) { var b = e.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (k === 'X') c = c.slice(0, -1); else if (k === 'C') c = ''; else if (c.length < 40) c += k; pinta(); });
  // 2.593 (08/12/2026, l'usuari: «con mi código me dice clave incorrecta»): Intro tornava a prémer l'última xifra tocada (una de més) i no enviava.
  // Ara Intro = Sortir, el teclat de la pantalla no es queda el focus, i amb el desplegable actiu les xifres també van a la Clau
  document.getElementById('tec').addEventListener('mousedown', function (e) { e.preventDefault(); if (document.activeElement) document.activeElement.blur(); });
  document.addEventListener('keydown', function (e) {
    if (e.ctrlKey || e.altKey || e.metaKey) return;
    var sel = e.target.tagName === 'SELECT', bot = e.target.closest && e.target.closest('.peu');
    if (e.key === 'Enter') { if (bot || (sel && !c)) return; e.preventDefault(); if (c && !e.repeat) document.querySelector('#sor .peu button').click(); }
    else if (/^\d$/.test(e.key) || (!sel && /^[!-~]$/.test(e.key))) { e.preventDefault(); if (c.length < 40) c += e.key; pinta(); }   // lletres: la llave mestra
    else if (e.key === 'Backspace') { e.preventDefault(); c = c.slice(0, -1); pinta(); }
  });
  // dins del marc de l'Oficina: la pantalla de sortir ocupa tota la finestra
  try { if (window.top !== window) { try { window.top.__deixaSortir(); } catch (x) {} window.top.location.replace(location.href); } } catch (e) {}
})();
</script>
</body></html><?php
    exit;
}
if (!empty($_SESSION['ok'])) { registre('sortir'); actiu_treure(); }   // registre d'activitat i usuaris actius
// 2.250 (l'usuari: «si sales del obrador siendo el último, un buen cuadro»): de l'Obrador → pantalla gran de sortida (tanca amb la ✖)
$eraObr = !empty($_SESSION['obrador']);
// 2.252 (l'usuari: «si el terminal es administrador, cuando sales de TPV u obrador se queda en el menú general; solo si el terminal es tienda
// u obrador sale el último»): terminal Administrador → portada
// 2.489 (l'usuari: «només ha de tornar al menú la versió Oficina»): de l'Obrador només el terminal Administrador torna al menú
if ($eraObr && $termSortir > 0) { try { if (q1('SELECT 1 x FROM terminal WHERE em_ter = ? AND em_disp = ? AND COALESCE(em_adm, 0) = 1', [$termSortir, disp_token()])) $eraObr = false; } catch (Throwable $e) {} }
$_SESSION = []; session_destroy(); if (!$eraObr) $passPortada();
$desti = $eraObr ? '../adeu.php' : '../index.php?menu=1';   // 2.287: menú d'entrada amb els botons que pot obrir el terminal
header('Cache-Control: no-store');
echo '<!doctype html><meta charset="utf-8"><title>Fleca360</title><script>try { top.__deixaSortir(); } catch (e) {} try { top.location.replace("' . $desti . '"); } catch (e) { location.replace("' . $desti . '"); }</script>'
   . '<noscript><meta http-equiv="refresh" content="0;url=' . $desti . '"></noscript>';
