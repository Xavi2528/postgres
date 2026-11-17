-- Generado por paradox2mariadb.ps1 el 17/11/2026 02:05 desde C:\facwin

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

-- EMPRESA (18 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `empresa` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `em_cod` VARCHAR(3) NULL,
  `em_any` VARCHAR(5) NULL,
  `em_nom` VARCHAR(30) NULL,
  `em_tit` VARCHAR(30) NULL,
  `em_dir` VARCHAR(30) NULL,
  `em_pob` VARCHAR(30) NULL,
  `em_pro` VARCHAR(25) NULL,
  `em_pos` VARCHAR(5) NULL,
  `em_te1` VARCHAR(12) NULL,
  `em_te2` VARCHAR(12) NULL,
  `em_fax` VARCHAR(12) NULL,
  `em_dni` VARCHAR(12) NULL,
  `em_idi` SMALLINT NULL,
  `em_imp` INT NULL,
  `em_dec` SMALLINT NULL,
  `em_cane` SMALLINT NULL,
  `em_cand` SMALLINT NULL,
  `em_pve` SMALLINT NULL,
  `em_pvd` SMALLINT NULL,
  `em_acop` INT NULL,
  `em_fcop` INT NULL,
  `em_fc` INT NULL,
  `em_mail` VARCHAR(50) NULL,
  `g_imag` VARCHAR(25) NULL,
  `g_asia` INT NULL,
  `g_asib` INT NULL,
  `g_apua` INT NULL,
  `g_apub` INT NULL,
  `g_fei` DATE NULL,
  `g_fef` DATE NULL,
  `g_fec` DATE NULL,
  `em_cta` VARCHAR(10) NULL,
  `em_cen` TINYINT(1) NULL,
  `em_env` TINYINT(1) NULL,
  `em_fce` INT NULL,
  `em_fcd` INT NULL,
  `em_st` TINYINT(1) NULL,
  `em_impl` TINYINT(1) NULL,
  `em_sep` VARCHAR(1) NULL,
  `em_reb` TINYINT(1) NULL,
  `em_pre` TINYINT(1) NULL,
  `em_dev` TINYINT(1) NULL,
  `em_fac` TINYINT(1) NULL,
  `em_com` TINYINT(1) NULL,
  `em_real` TINYINT(1) NULL,
  `em_pdf` VARCHAR(60) NULL,
  `em_rl` TINYINT(1) NULL,
  `em_dir1` VARCHAR(60) NULL,
  `em_dir2` VARCHAR(60) NULL,
  `em_fec` DATE NULL,
  `em_fec1` DATE NULL,
  `em_via` VARCHAR(9) NULL,
  `em_cua` TINYINT(1) NULL,
  `em_cc` VARCHAR(60) NULL,
  `em_cb` VARCHAR(10) NULL,
  `em_esp` TINYINT(1) NULL,
  `em_firma` VARCHAR(60) NULL,
  `em_prod` INT NULL,
  `em_caja` TINYINT(1) NULL,
  `em_conf` VARCHAR(20) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GIMPRES (25 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gimpres` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_dbf` VARCHAR(100) NULL,
  `g_alb` TINYINT(1) NULL,
  `g_fac` TINYINT(1) NULL,
  `g_ped` TINYINT(1) NULL,
  `g_albc` TINYINT(1) NULL,
  `g_facc` TINYINT(1) NULL,
  `g_reb` TINYINT(1) NULL,
  `g_eti` TINYINT(1) NULL,
  `g_des1` VARCHAR(60) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- AVISOT (423 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `avisot` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `g_cod` INT NULL,
  `g_nom` VARCHAR(40) NULL,
  `g_tip` INT NULL,
  `g_te1` VARCHAR(30) NULL,
  `g_tex` VARCHAR(70) NULL,
  `g_cli` INT NULL,
  `g_mail` VARCHAR(50) NULL,
  `g_emp` INT NULL,
  `g_raz` VARCHAR(40) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- AVISOG (3 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `avisog` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

