-- 1/2  PREVISIO FORN, VALORACIO FULLA y REGULARITZAR: tablas de la BASE DEL AÑO.
-- En phpMyAdmin selecciona a la izquierda la base del año que usa la web (la de las ventas, p. ej. tpv2026; es el db_name
-- de config.local.php) y en esa base: Importar > este archivo. Si alguna tabla ya existe, no se toca.

CREATE TABLE IF NOT EXISTS t72ped (
  lin_fec DATE NOT NULL, lin_via CHAR(1) NOT NULL, lin_num INT NOT NULL, lin_fec1 DATE NULL, lin_art INT NULL,
  lin_des VARCHAR(27) NULL, lin_can DOUBLE NULL, lin_can1 DOUBLE NULL, lin_ser DOUBLE NULL, lin_env CHAR(2) NULL,
  lin_alb SMALLINT NULL, lin_win VARCHAR(12) NULL, lin_fecc DATE NULL, lin_horc VARCHAR(5) NULL, lin_fecm DATE NULL,
  lin_horm VARCHAR(5) NULL, PRIMARY KEY (lin_fec, lin_via, lin_num)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS t73alb (
  tpv_doc INT NOT NULL PRIMARY KEY, tpv_cli INT NULL, tpv_fec DATE NULL, tpv_nom VARCHAR(25) NULL, tpv_ref VARCHAR(25) NULL,
  tpv_ser SMALLINT NULL, tpv_ent SMALLINT NULL, tpv_reg CHAR(1) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS t73albl (
  tpv_doc INT NOT NULL, tpv_num INT NOT NULL, tpv_fec DATE NULL, tpv_cli INT NULL, tpv_art INT NULL, tpv_des VARCHAR(27) NULL,
  tpv_can DOUBLE NULL, tpv_reg CHAR(1) NULL, tpv_can1 DOUBLE NULL, tpv_pre1 DOUBLE NULL, PRIMARY KEY (tpv_doc, tpv_num)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
