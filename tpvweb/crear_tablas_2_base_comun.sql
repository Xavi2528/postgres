-- 2/2  Stock del MAGATZEM: tabla de la BASE COMÚN (la que pone db_comun en config.local.php, normalmente tpvwin).
-- Si esa base NO existe en el servidor (por ejemplo solo hay tpv2019), impórtalo en la base del año (tpv2019): la web la buscará allí.
-- En phpMyAdmin selecciona a la izquierda la base y en ella: Importar > este archivo. Si la tabla ya existe, no se toca.
CREATE TABLE IF NOT EXISTS t80alm (
  tpv_art INT NOT NULL PRIMARY KEY, tpv_des VARCHAR(25) NULL, tpv_can DOUBLE NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
