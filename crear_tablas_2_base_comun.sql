-- 2/2  Stock del MAGATZEM: tabla de la BASE COMÚN (la que tiene T51EMP y T44CRE; es el db_comun de config.local.php).
-- En phpMyAdmin selecciona a la izquierda esa base y en ella: Importar > este archivo. Si la tabla ya existe, no se toca.
CREATE TABLE IF NOT EXISTS t80alm (
  tpv_art INT NOT NULL PRIMARY KEY, tpv_des VARCHAR(25) NULL, tpv_can DOUBLE NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
