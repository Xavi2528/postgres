<?php
// CANVIAR D'EMPRESA (2.623, 08/12/2026; vegeu inc/empreses.php): es tanca la sessió de l'empresa d'ara i aquest aparell passa a l'entrada de l'altra, que
// demana el seu terminal i la contrasenya d'un treballador seu. ?w = l'empresa ('0' = la primera) · ?r = la pàgina on es va (només les d'entrar).
require __DIR__ . '/inc/app.php';
$w = is_string($_GET['w'] ?? null) ? $_GET['w'] : ''; $r = is_string($_GET['r'] ?? null) ? $_GET['r'] : '';
if (!preg_match('/^([a-z_]+\.php)(\?[^\s#]*)?$/D', $r, $m) || !in_array($m[1], EMPW_CANVIEN, true)) $r = 'entrada.php';
// 2.624: un terminal d'una empresa no en canvia (ni sap quines hi ha), si no és de la mare o amb la llave maestra
if ($w !== empw_ara() && empw_fixat() && !empw_mare()) {
    $err = ''; $obre = false;
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { csrf_check();
        if (es_maestra((string)($_POST['clau'] ?? ''))) $obre = true; else { usleep(600000); $err = 'La llave maestra no es correcta.'; } }
    if (!$obre) { http_response_code(403); header('Cache-Control: no-store'); ?><!doctype html><html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1"><title>fleca360</title><link rel="stylesheet" href="assets/erp.css?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></head>
<body style="height:auto;min-height:100vh;margin:0;background:#f6f4ef;color:#000;font:19px system-ui,sans-serif"><form method="post" autocomplete="off" style="max-width:520px;margin:30px auto;padding:20px 24px;background:#fff;border:2px solid #e3d3b8;border-radius:12px;box-sizing:border-box">
<h1 style="margin:0 0 10px;font-size:25px">Este terminal es de <?= h(base_nom()) ?></h1><p>Solo puede entrar en su empresa.</p><?php if ($err) echo '<p role="alert" style="background:#fde7e5;border:1px solid #b3261e;border-radius:6px;padding:8px 10px;font-weight:700">' . h($err) . '</p>'; ?>
<p><a href="entrada.php" style="display:block;text-align:center;padding:12px;border:2px solid #2e9d3a;border-radius:8px;background:#c8efc9;color:#000;font-weight:800;text-decoration:none">← Volver a la entrada</a></p>
<details<?= $err ? ' open' : '' ?>><summary style="cursor:pointer">Cambiar este aparato de empresa</summary><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><label style="display:block;margin:10px 0">Llave maestra<br><input type="text" class="pwd" name="clau" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore style="font-size:22px;padding:8px;width:100%;box-sizing:border-box"></label><button style="font-size:19px;padding:10px 16px;color:#000;background:#fff8ea;border:2px solid #c9a46b;border-radius:8px">Cambiar</button></details></form></body></html><?php exit; }
}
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
