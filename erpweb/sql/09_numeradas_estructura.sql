-- Generado por generar_todo.ps1 el 16/11/2026 22:32
SET NAMES utf8mb4;


-- T15CP (una tabla para todos: num; clave: num + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `t15cp` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `num` SMALLINT NOT NULL,
  `tpv_tip` VARCHAR(2) NULL,
  `tpv_cai` INT NULL,
  `tpv_nump` INT NULL,
  `tpv_pos` INT NULL,
  `tpv_art` INT NULL,
  `tpv_pan` VARCHAR(6) NULL,
  `tpv_des` VARCHAR(15) NULL,
  `tpv_des1` VARCHAR(15) NULL,
  `tpv_des2` VARCHAR(15) NULL,
  `tpv_bmp` VARCHAR(50) NULL,
  `tpv_col` VARCHAR(15) NULL,
  `tpv_bold` TINYINT(1) NULL,
  `tpv_flat` TINYINT(1) NULL,
  `tpv_tar` INT NULL,
  `tpv_pda` VARCHAR(15) NULL,
  `tpv_pda1` VARCHAR(15) NULL,
  `tpv_pda2` VARCHAR(15) NULL,
  PRIMARY KEY (`id`),
  KEY `extra` (`num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T15GP (una tabla para todos: num; clave: num + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `t15gp` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `num` SMALLINT NOT NULL,
  `g_cod` INT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_bmp` VARCHAR(50) NULL,
  `g_pos` INT NULL,
  PRIMARY KEY (`id`),
  KEY `extra` (`num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- GTIPOIMP (una tabla para todos: num; clave: num + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `gtipoimp` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `num` SMALLINT NOT NULL,
  `g_cod` INT NULL,
  `g_imp` INT NULL,
  `g_nom` VARCHAR(50) NULL,
  `em_let` VARCHAR(50) NULL,
  `em_size` VARCHAR(2) NULL,
  PRIMARY KEY (`id`),
  KEY `extra` (`num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

