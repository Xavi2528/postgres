<?php
// Configuracion del TPV web. Edita estos valores antes de usarlo.
return [
    'nombre'         => 'TPV',              // nombre que sale en pantalla y en el ticket
    'driver'         => 'mysql',            // 'mysql' (MariaDB) o 'sqlite' (solo para pruebas)
    'host'           => 'localhost',
    'port'           => 3306,
    'user'           => 'root',
    'password'       => '',
    'db_name'        => 'tpv2019',                 // nombre EXACTO de la base en tu hosting (p. ej. usuario_tpv2019); si lo dejas vacio se usa db_prefix + año
    'db_prefix'      => 'tpv',              // la base del ano 2019 se llama tpv2019
    'years'          => [2019],             // anos disponibles (bases tpv2019, tpv2020...)
    'year'           => 2019,               // ano por defecto
    'sqlite_pattern' => __DIR__ . '/data/tpv{year}.sqlite',
    'admin_password' => 'tpv', // clave para entrar en la web (texto o hash de password_hash)
    'timezone'       => 'Europe/Madrid',
    'db_comun'       => 'tpvwin',            // base comun (creditos T44CRE) en MariaDB
    'clave_maestra'  => '',                 // llave maestra: vale en cualquier sitio donde el programa pida un codigo
    'forzar_https'   => false,              // pon true cuando el servidor tenga HTTPS (recomendado si se usa desde internet)
    'terminal'       => 'tpvwin',              // se graba en el ticket (max. 12 caracteres)
    'presencia'      => true,               // true = solo atienden las dependientas que han fichado (boton Presencia); false = cualquiera
];
