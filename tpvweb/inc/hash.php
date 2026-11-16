<?php
// Genera el hash de una clave para config.php (admin_password o clave_maestra), así la clave no queda escrita en claro.
// Uso, en el servidor:  php inc/hash.php 'mi clave larga'
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (($argv[1] ?? '') === '') { fwrite(STDERR, "Uso: php inc/hash.php 'mi clave larga'\n"); exit(1); }
echo password_hash($argv[1], PASSWORD_DEFAULT), "\n";
