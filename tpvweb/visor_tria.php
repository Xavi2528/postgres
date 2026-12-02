<?php
// VISOR DE CLIENT des de l'entrada (2.49, 21/11/2026): a entrar.php es tria «🖥 Visor», s'entra amb el codi i la contrasenya
// i aquí es tria de quin terminal de la botiga ha de fer de visor aquest aparell (una tauleta, un 2n monitor...).
// En triar-lo es tanca la sessió (l'aparell NO es queda amb la caixa oberta) i s'obre visor.php del terminal, que no necessita sessió.
// L'aparell recorda el darrer visor: la propera vegada, a l'entrada, «Visor» ja ofereix obrir-lo directament.
require __DIR__ . '/inc/app.php'; require_login();
$terms = term_lista();
$slug = preg_match('/^[a-z0-9_-]{1,64}$/', (string)($_GET['e'] ?? '')) ? (string)$_GET['e'] : '';
$botiga = es_multi() ? (string)($_SESSION['tienda_nom'] ?? cfg('nombre')) : (string)cfg('nombre');
$nomT = fn(array $t) => 'Terminal ' . (int)$t['ter_cod'] . (trim((string)($t['ter_nom'] ?? '')) !== '' ? ' · ' . trim((string)$t['ter_nom']) : '');

// Només els terminals amb la CAIXA OBERTA ara (2.49, demanat per l'usuari): un visor d'una caixa tancada no ensenyaria res
$actiu = fn(array $t) => visor_actiu(visor_clau((int)$t['ter_cod']));
if (isset($_GET['t'])) {
    $tr = null; foreach ($terms as $t) if ((int)$t['ter_cod'] === (int)$_GET['t'] && $actiu($t)) $tr = $t;
    if ($tr) {
        $nom = mb_substr($botiga . ' · ' . $nomT($tr), 0, 60);
        $url = 'visor.php?k=' . visor_clau((int)$tr['ter_cod']) . '&n=' . rawurlencode($nom);
        registre_tpv('visor', $nomT($tr));
        $_SESSION = []; session_destroy();   // només calia per triar: aquest aparell no es queda dins del TPV
        ?><!doctype html><meta charset="utf-8"><title>Visor</title>
<script>
const u = <?= json_encode($url) ?>, n = <?= json_encode($nom) ?>;
try { localStorage.setItem('tpv_visor_ult', JSON.stringify({u, n})); } catch (e) {}
location.replace(u);   // dins del marc tpv.html (com la caixa): així es manté la pantalla completa
</script><?php
        exit;
    }
}
?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Visor · <?= h($botiga) ?></title><link rel="stylesheet" href="assets/style.css?v=<?= h(rawurlencode(VERSION)) ?>">
<style>
.vt{max-width:640px;margin:4vh auto;padding:0 16px}.vt h1{font-size:24px;margin:0 0 4px}
.vt .ls{display:grid;gap:10px;margin:16px 0}.vt .ls a{display:block;font-size:22px;font-weight:700;padding:16px 18px;border:2px solid #c9b48f;border-radius:8px;background:#fff;color:#8a5a1f;text-decoration:none}
.vt .ls a:active,.vt .ls a:hover{background:#8a5a1f;color:#fff}
</style></head><body class="login"><div class="vt">
<h1>🖥 Visor de cliente</h1><p class="mut"><?= h($botiga) ?> · ¿De qué terminal tiene que mostrar las ventas esta pantalla?</p>
<div class="ls"><?php $n = 0; foreach ($terms as $t) {
    if ($actiu($t)) { $n++; echo '<a href="visor_tria.php?t=' . (int)$t['ter_cod'] . '">🟢 ' . h($nomT($t)) . '</a>'; }
    else { // 3.86: quan va avisar per última vegada la caixa d'aquest terminal (per saber per què surt tancada)
        $fv = visor_dir() . '/' . visor_clau((int)$t['ter_cod']) . '.json'; clearstatcache();
        $ua = is_file($fv) ? 'último aviso de la caja: ' . date('d/m H:i', (int)filemtime($fv)) : 'la caja nunca ha avisado';
        echo '<span style="display:block;font-size:18px;padding:12px 18px;border:2px dashed #ccc;border-radius:8px;color:#555">' . h($nomT($t)) . ' · caja cerrada <small>(' . h($ua) . ')</small></span>'; }
    // 25/11/2026 (l'usuari): la dirección fija del visor de cada terminal, para copiarla y guardarla en la tableta (no cambia nunca)
    echo '<div class="vurl"><input type="text" readonly data-k="' . h(visor_clau((int)$t['ter_cod'])) . '" onclick="this.select()"><button type="button" class="sec">Copiar</button></div>';
} ?></div>
<script>
document.querySelectorAll('.vurl').forEach(function (d) {
  var i = d.querySelector('input'); i.value = new URL('visor.php?k=' + i.dataset.k, location.href).href;
  d.querySelector('button').addEventListener('click', function () { var b = this; i.select(); try { navigator.clipboard.writeText(i.value).then(function () { b.textContent = '✔ Copiada'; }); } catch (e) { document.execCommand('copy'); b.textContent = '✔ Copiada'; } });
});
</script>
<style>.vt .vurl{display:flex;gap:6px;margin:-4px 0 6px}.vt .vurl input{flex:1;font-size:13px;color:#555;padding:4px 6px}.vt .vurl button{font-size:14px;padding:4px 10px}</style>
<p class="mut" style="font-size:14px">Debajo de cada terminal, la dirección de su visor: se puede guardar en la tableta y abrirla directamente, sin entrar.</p>
<?php if (!$terms) echo '<p class="err">Esta tienda aún no tiene terminales.</p>'; elseif (!$n) echo '<p class="err">Ahora no hay ninguna caja abierta en esta tienda: abre la caja en el terminal y vuelve a probar.</p>'; ?>
<p><a href="visor_tria.php">↻ Actualizar</a></p>
<p><a href="login.php?salir=1">Cancelar</a></p>
</div></body></html>
