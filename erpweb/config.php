<?php
// Configuración del ERP (Oficina). Lo propio de cada servidor va en config.local.php (no se sube a GitHub):
// ese archivo devuelve un array solo con lo que cambia, p. ej. return ['base' => 'can001'];
// Lo que no se ponga se coge de la instalación del TPV (../tpvweb/config.local.php): servidor, usuario y clave
// de MariaDB, y la clave para entrar (la misma que la del TPV, "admin_password").
return [
    'base'      => '36001',          // base de la empresa: Oficina + tiendas (tpvweb multi.php > Base de la empresa). Abans: fleca_prueba
    'noms_base' => ['36001' => 'Can Girabent'],   // 2.516: nom que es veu a la pantalla en lloc de «Base 36001» (la base es diu igual que sempre)
    // 2.623: cuántas empresas separadas puede haber en esta web (1, 3, 10…). Se cambia en config.local.php; con 1, todo es como siempre (inc/empreses.php)
    // 'max_empresas' => 1,
    'empresa'   => '1',              // empresa que se abre al entrar (EM_COD de la tabla empresa)
    'host'      => null,             // null = el del TPV
    'port'      => null,
    'user'      => null,
    'password'  => null,
    'clave'     => null,             // clave para entrar (texto o hash de password_hash); null = la del TPV
    'timezone'  => 'Europe/Madrid',
];
