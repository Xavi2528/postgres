<?php
// CANVIAR D'EMPRESA (2.623, 08/12/2026; vegeu inc/empreses.php): es tanca la sessió de l'empresa d'ara i aquest aparell passa a l'entrada de l'altra, que
// demana el seu terminal i la contrasenya d'un treballador seu. ?w = l'empresa ('0' = la primera) · ?r = la pàgina on es va (només les d'entrar).
require __DIR__ . '/inc/app.php';
$w = is_string($_GET['w'] ?? null) ? $_GET['w'] : ''; $r = is_string($_GET['r'] ?? null) ? $_GET['r'] : '';
if (!preg_match('/^([a-z_]+\.php)(\?[^\s#]*)?$/D', $r, $m) || !in_array($m[1], EMPW_CANVIEN, true)) $r = 'entrada.php';
$e = empw_de($w);
if ($e && $w !== empw_ara()) {
    if (!empty($_SESSION['ok'])) { registre('sortir', mb_substr('canvi d\'empresa: ' . $e['nom'], 0, 255)); actiu_treure(); }
    $_SESSION = []; session_destroy();
    // el pas, el terminal i el centre eren de l'altra empresa (f360_pase no: és la clau del programa d'aquest ordinador i només val a la seva)
    foreach (['f360_ent', 'f360_usos', 'f360_term', 'f360_emp', 'f360_cen'] as $k) setcookie($k, '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => $HTTPS]);
    empw_galeta($w);
}
// des de dins del marc de l'Oficina, tota la finestra
?><!doctype html><html lang="es"><meta charset="utf-8"><title>fleca360</title><script>/* el darrer e-mail, compte o botiga d'una empresa no han de sortir a l'altra */ try { ['erp_email', 'erp_albcob_cta', 'erp_fab_ob', 'erp_cobb_t', 'erp_encb_t', 'erp_llistz_t', 'erp_prevb_t', 'erp_prv'].forEach(function (k) { localStorage.removeItem(k); }); } catch (e) {}
try { top.__deixaSortir && top.__deixaSortir(); } catch (e) {} (window.top || window).location.replace(new URL(<?= json_encode($r, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>, location.href).href);</script>
<noscript><a href="<?= h($r) ?>">Entrar</a></noscript></html>
