<?php
// Entrada a Plesk: redirige al panel en el puerto 8443 del mismo servidor
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$host = preg_replace('/:\d+$/', '', $host);   // quita el puerto si lo trae
$url  = 'https://' . $host . ':8443/';

header('Location: ' . $url, true, 302);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta http-equiv="refresh" content="0;url=<?= htmlspecialchars($url) ?>">
  <title>Acceso a Plesk</title>
  <style>
    body { font-family: system-ui, sans-serif; background:#f4f6f9; display:flex;
           align-items:center; justify-content:center; height:100vh; margin:0; }
    a { background:#53bce6; color:#fff; padding:14px 28px; border-radius:6px;
        text-decoration:none; font-size:18px; }
  </style>
</head>
<body>
  <a href="<?= htmlspecialchars($url) ?>">Entrar en Plesk</a>
</body>
</html>
