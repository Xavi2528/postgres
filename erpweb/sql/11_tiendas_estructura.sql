-- Generado por generar_todo.ps1 el 17/11/2026 02:10
SET NAMES utf8mb4;


-- T61APC2 (una tabla para todos: tienda, any; clave: tienda + any + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `t61apc2` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `g_tie` INT NULL,
  `g_dep` INT NULL,
  `g_tra` INT NULL,
  `g_num` INT NULL,
  `g_doc` INT NULL,
  `g_cod` INT NULL,
  `g_des` VARCHAR(27) NULL,
  `g_t1` DECIMAL(15,2) NULL,
  `g_t2` DECIMAL(15,2) NULL,
  `g_tem` VARCHAR(1) NULL,
  `g_mt` VARCHAR(1) NULL,
  `g_z` VARCHAR(1) NULL,
  `g_tex` VARCHAR(50) NULL,
  `g_dia1` VARCHAR(1) NULL,
  `g_dia2` VARCHAR(1) NULL,
  `g_dia3` VARCHAR(1) NULL,
  `g_dia4` VARCHAR(1) NULL,
  `g_dia5` VARCHAR(1) NULL,
  `g_dia6` VARCHAR(1) NULL,
  `g_dia7` VARCHAR(1) NULL,
  PRIMARY KEY (`id`),
  KEY `extra` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T90MENL (una tabla para todos: tienda, any; clave: tienda + any + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `t90menl` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `g_doc` INT NULL,
  `g_nom` VARCHAR(30) NULL,
  `g_res` TINYINT(1) NULL,
  `g_fec` DATE NULL,
  `g_caj` INT NULL,
  `g_nomj` VARCHAR(20) NULL,
  `g_tip` INT NULL,
  `g_env` VARCHAR(1) NULL,
  PRIMARY KEY (`id`),
  KEY `extra` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

