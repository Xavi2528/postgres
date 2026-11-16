-- Generado por paradox2mariadb.ps1 el 16/11/2026 22:32 desde C:\facwin

-- BALANCE (497 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `balance` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `bal_tip` VARCHAR(2) NULL,
  `bal_cod` VARCHAR(10) NULL,
  `bal_nom` VARCHAR(100) NULL,
  `bal_cta` VARCHAR(10) NULL,
  `bal_lis` VARCHAR(2) NULL,
  `bal_mod` SMALLINT NULL,
  `bal_for` VARCHAR(250) NULL,
  `bal_niv` SMALLINT NULL,
  `bal_des` SMALLINT NULL,
  `bal_ac` VARCHAR(1) NULL,
  `bal_imp1` DECIMAL(15,2) NULL,
  `bal_imp2` DECIMAL(15,2) NULL,
  `bal_sit` VARCHAR(5) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- BTITULO (1879 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `btitulo` (
  `g_cod` VARCHAR(9) NOT NULL,
  `g_des` VARCHAR(30) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- BDIARIO (10 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `bdiario` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(20) NULL,
  `g_facw` VARCHAR(2) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

