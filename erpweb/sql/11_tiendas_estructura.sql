-- Generado por generar_todo.ps1 el 16/11/2026 22:10
SET NAMES utf8mb4;


-- T21CAB (una tabla para todos: tienda, any; clave: tienda + any + clave de Paradox)
CREATE TABLE IF NOT EXISTS `t21cab` (
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `tpv_z` INT NOT NULL,
  `tpv_doc` INT NOT NULL,
  `tpv_fec` DATE NULL,
  `tpv_ser` VARCHAR(1) NULL,
  `tpv_cai` INT NULL,
  `tpv_nom` VARCHAR(20) NULL,
  `tpv_cli` INT NULL,
  `tpv_hor` VARCHAR(5) NULL,
  `tpv_tot` DECIMAL(15,4) NULL,
  `tpv_efe` DECIMAL(15,4) NULL,
  `tpv_can` DECIMAL(15,4) NULL,
  `tpv_mon` VARCHAR(6) NULL,
  `tpv_tmon` DECIMAL(15,4) NULL,
  `tpv_cob` INT NULL,
  `tpv_ten` VARCHAR(1) NULL,
  `tpv_win` VARCHAR(12) NULL,
  `tpv_mes` INT NULL,
  `tpv_tur` INT NULL,
  `tpv_tra` VARCHAR(1) NULL,
  `tpv_tot1` DECIMAL(15,4) NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_z`, `tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T21LIN (una tabla para todos: tienda, any; clave: tienda + any + clave de Paradox)
CREATE TABLE IF NOT EXISTS `t21lin` (
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `tpv_z` INT NOT NULL,
  `tpv_doc` INT NOT NULL,
  `tpv_num` INT NOT NULL,
  `tpv_ser` VARCHAR(10) NULL,
  `tpv_fec` DATE NULL,
  `tpv_art` INT NULL,
  `tpv_des` VARCHAR(30) NULL,
  `tpv_can` DECIMAL(15,4) NULL,
  `tpv_pre` DECIMAL(15,4) NULL,
  `tpv_imp` DECIMAL(15,4) NULL,
  `tpv_cai` INT NULL,
  `tpv_cli` INT NULL,
  `tpv_hor` VARCHAR(5) NULL,
  `tpv_gru` INT NULL,
  `tpv_gcai` INT NULL,
  `tpv_ten` VARCHAR(1) NULL,
  `tpv_term` INT NULL,
  `tpv_mes` INT NULL,
  `tpv_tur` INT NULL,
  `tpv_tra` VARCHAR(1) NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_z`, `tpv_doc`, `tpv_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T23SAL (una tabla para todos: tienda, any; clave: tienda + any + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `t23sal` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `num_z` DECIMAL(15,2) NULL,
  `num_fec` DATE NULL,
  `num_hor` VARCHAR(5) NULL,
  `num_cai` INT NULL,
  `num_ape` INT NULL,
  `tot_cai` DECIMAL(15,2) NULL,
  `num_tic` DECIMAL(15,2) NULL,
  `num_pend` DECIMAL(15,2) NULL,
  `tic_tot` DECIMAL(15,2) NULL,
  `tic_zant` DECIMAL(15,2) NULL,
  `tic_cre` DECIMAL(15,2) NULL,
  `tic_sal` DECIMAL(15,2) NULL,
  `tot_sal` DECIMAL(15,2) NULL,
  `tic_can` DECIMAL(15,4) NULL,
  `tic_cua` DECIMAL(15,2) NULL,
  `tic_canc` INT NULL,
  `tic_efe` DECIMAL(15,2) NULL,
  PRIMARY KEY (`id`),
  KEY `extra` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T24CIE (una tabla para todos: tienda, any; clave: tienda + any + clave de Paradox)
CREATE TABLE IF NOT EXISTS `t24cie` (
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `num_z` DECIMAL(15,2) NOT NULL,
  `num_fec` DATE NULL,
  `num_hor` VARCHAR(5) NULL,
  `num_cai` INT NULL,
  `num_ape` INT NULL,
  `tot_cai` DECIMAL(15,2) NULL,
  `num_tic` DECIMAL(15,2) NULL,
  `num_pend` DECIMAL(15,2) NULL,
  `tic_tot` DECIMAL(15,2) NULL,
  `tic_zant` DECIMAL(15,2) NULL,
  `tic_cre` DECIMAL(15,2) NULL,
  `tic_sal` DECIMAL(15,2) NULL,
  `tot_sal` DECIMAL(15,2) NULL,
  `tic_can` DECIMAL(15,4) NULL,
  `tic_cua` DECIMAL(15,2) NULL,
  `tic_por` DECIMAL(15,2) NULL,
  `tic_canc` INT NULL,
  `em_01` DECIMAL(15,2) NULL,
  `em_02` DECIMAL(15,2) NULL,
  `em_05` DECIMAL(15,2) NULL,
  `em_10` DECIMAL(15,2) NULL,
  `em_20` DECIMAL(15,2) NULL,
  `em_50` DECIMAL(15,2) NULL,
  `em_e1` DECIMAL(15,2) NULL,
  `em_e2` DECIMAL(15,2) NULL,
  `em_e5` DECIMAL(15,2) NULL,
  `em_e10` DECIMAL(15,2) NULL,
  `em_e20` DECIMAL(15,2) NULL,
  `em_e50` DECIMAL(15,2) NULL,
  `em_e100` DECIMAL(15,2) NULL,
  `em_e200` DECIMAL(15,2) NULL,
  `em_01c` DECIMAL(15,2) NULL,
  `em_02c` DECIMAL(15,2) NULL,
  `em_05c` DECIMAL(15,2) NULL,
  `em_10c` DECIMAL(15,2) NULL,
  `em_20c` DECIMAL(15,2) NULL,
  `em_50c` DECIMAL(15,2) NULL,
  `em_e1c` DECIMAL(15,2) NULL,
  `em_e2c` DECIMAL(15,2) NULL,
  `em_e5c` DECIMAL(15,2) NULL,
  `em_e10c` DECIMAL(15,2) NULL,
  `em_e20c` DECIMAL(15,2) NULL,
  `em_e50c` DECIMAL(15,2) NULL,
  `em_e100c` DECIMAL(15,2) NULL,
  `em_e200c` DECIMAL(15,2) NULL,
  `tic_cua1` DECIMAL(15,2) NULL,
  `tic_des` VARCHAR(80) NULL,
  `tic_efe` DECIMAL(15,2) NULL,
  `tic_opt` INT NULL,
  `tic_impt` DECIMAL(15,2) NULL,
  `tic_dest` DECIMAL(15,2) NULL,
  `tic_tarj` DECIMAL(15,4) NULL,
  PRIMARY KEY (`tienda`, `any`, `num_z`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T34MES (una tabla para todos: tienda, any; clave: tienda + any + clave de Paradox)
CREATE TABLE IF NOT EXISTS `t34mes` (
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_imp` TINYINT(1) NULL,
  `g_col` VARCHAR(15) NULL,
  PRIMARY KEY (`tienda`, `any`, `g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T42MOV (una tabla para todos: tienda, any; clave: tienda + any + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `t42mov` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `g_numz` DECIMAL(15,2) NULL,
  `g_doc` INT NULL,
  `g_fec` DATE NULL,
  `g_hor` VARCHAR(5) NULL,
  `g_cod` INT NULL,
  `g_des` VARCHAR(20) NULL,
  `g_nom` VARCHAR(30) NULL,
  `g_imp` DECIMAL(15,2) NULL,
  `g_cli` INT NULL,
  `g_nomc` VARCHAR(30) NULL,
  `g_caj` INT NULL,
  `g_nomj` VARCHAR(20) NULL,
  `g_tip` INT NULL,
  `g_tot` DECIMAL(15,2) NULL,
  `g_sal` DECIMAL(15,2) NULL,
  `g_pag` VARCHAR(1) NULL,
  `g_any` VARCHAR(4) NULL,
  `g_tra` VARCHAR(1) NULL,
  PRIMARY KEY (`id`),
  KEY `extra` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T44CRE (una tabla para todos: tienda, any; clave: tienda + any + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `t44cre` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `g_numz` DECIMAL(15,2) NULL,
  `g_doc` INT NULL,
  `g_fec` DATE NULL,
  `g_hor` VARCHAR(5) NULL,
  `g_cod` INT NULL,
  `g_des` VARCHAR(20) NULL,
  `g_nom` VARCHAR(30) NULL,
  `g_imp` DECIMAL(15,2) NULL,
  `g_cli` INT NULL,
  `g_nomc` VARCHAR(30) NULL,
  `g_caj` INT NULL,
  `g_nomj` VARCHAR(20) NULL,
  `g_tip` INT NULL,
  `g_tot` DECIMAL(15,2) NULL,
  `g_sal` DECIMAL(15,2) NULL,
  `g_pag` VARCHAR(1) NULL,
  `g_any` VARCHAR(4) NULL,
  `g_tra` VARCHAR(1) NULL,
  PRIMARY KEY (`id`),
  KEY `extra` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T52ACC (una tabla para todos: tienda, any; clave: tienda + any + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `t52acc` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `em_dir` VARCHAR(60) NULL,
  `em_ser` TINYINT(1) NULL,
  `em_any` VARCHAR(5) NULL,
  `em_idi` VARCHAR(12) NULL,
  `em_imp` INT NULL,
  `em_hor` VARCHAR(5) NULL,
  `em_cli` TINYINT(1) NULL,
  `em_tar` TINYINT(1) NULL,
  `em_ntar` INT NULL,
  `em_bal` TINYINT(1) NULL,
  `em_dep` TINYINT(1) NULL,
  `em_vis` TINYINT(1) NULL,
  `em_port` VARCHAR(1) NULL,
  `em_din` DECIMAL(15,2) NULL,
  `em_max` DECIMAL(15,2) NULL,
  `em_pag` TINYINT(1) NULL,
  `em_cie` TINYINT(1) NULL,
  `em_portb` VARCHAR(1) NULL,
  `em_tvis` VARCHAR(12) NULL,
  `em_v1` VARCHAR(20) NULL,
  `em_v2` VARCHAR(20) NULL,
  `em_ap` TINYINT(1) NULL,
  `em_pagc` TINYINT(1) NULL,
  `em_caj` INT NULL,
  `em_mes` TINYINT(1) NULL,
  `em_mdes` DECIMAL(15,2) NULL,
  `em_cta` VARCHAR(9) NULL,
  `em_com` VARCHAR(10) NULL,
  `em_pres` TINYINT(1) NULL,
  `em_conf` VARCHAR(20) NULL,
  `em_tcie` TINYINT(1) NULL,
  `em_can` TINYINT(1) NULL,
  `em_st` TINYINT(1) NULL,
  `em_aper` INT NULL,
  `em_dev` TINYINT(1) NULL,
  `em_rcie` TINYINT(1) NULL,
  `em_dia` TINYINT(1) NULL,
  `em_impz` TINYINT(1) NULL,
  `em_au` TINYINT(1) NULL,
  `em_env` VARCHAR(60) NULL,
  `em_pc` TINYINT(1) NULL,
  `em_sep` VARCHAR(1) NULL,
  `em_cob` TINYINT(1) NULL,
  `em_bor` TINYINT(1) NULL,
  `em_tot` TINYINT(1) NULL,
  `em_art` TINYINT(1) NULL,
  `em_path` VARCHAR(40) NULL,
  `em_win` INT NULL,
  `em_ttic` TINYINT(1) NULL,
  `em_hue` TINYINT(1) NULL,
  `em_ped` TINYINT(1) NULL,
  `em_rdif` TINYINT(1) NULL,
  `em_clif` TINYINT(1) NULL,
  `em_act` TINYINT(1) NULL,
  `em_ftp` TINYINT(1) NULL,
  `em_cash` TINYINT(1) NULL,
  PRIMARY KEY (`id`),
  KEY `extra` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T60PRES (una tabla para todos: tienda, any; clave: tienda + any + clave de Paradox)
CREATE TABLE IF NOT EXISTS `t60pres` (
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `g_cod` INT NOT NULL,
  `g_fec` DATE NOT NULL,
  `g_hore` TIME NOT NULL,
  `g_hors` TIME NULL,
  `g_des` VARCHAR(25) NULL,
  `g_act` TINYINT(1) NULL,
  PRIMARY KEY (`tienda`, `any`, `g_cod`, `g_fec`, `g_hore`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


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


-- T61APC3 (una tabla para todos: tienda, any; clave: tienda + any + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `t61apc3` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `g_doc` INT NULL,
  `g_cod` INT NULL,
  `g_des` VARCHAR(27) NULL,
  `g_feci` DATE NULL,
  `g_fecf` DATE NULL,
  `g_t1` DECIMAL(15,2) NULL,
  `g_t2` DECIMAL(15,2) NULL,
  `g_est` VARCHAR(1) NULL,
  `g_sn` VARCHAR(1) NULL,
  `g_mt` VARCHAR(1) NULL,
  `g_z` VARCHAR(1) NULL,
  `g_fec` DATE NULL,
  `g_caj` INT NULL,
  `g_nomj` VARCHAR(20) NULL,
  `g_com` VARCHAR(40) NULL,
  `g_hor` VARCHAR(10) NULL,
  `g_ntem` DECIMAL(15,2) NULL,
  `g_dep` INT NULL,
  `g_tra` INT NULL,
  `g_inci` INT NULL,
  PRIMARY KEY (`id`),
  KEY `extra` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T71ENC (una tabla para todos: tienda, any; clave: tienda + any + clave de Paradox)
CREATE TABLE IF NOT EXISTS `t71enc` (
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `tpv_doc` INT NOT NULL,
  `tpv_cli` INT NULL,
  `tpv_fec` DATE NULL,
  `tpv_cai` INT NULL,
  `tpv_nom` VARCHAR(15) NULL,
  `tpv_nomc` VARCHAR(25) NULL,
  `tpv_tot` DECIMAL(15,4) NULL,
  `tpv_efe` DECIMAL(15,4) NULL,
  `tpv_dia` VARCHAR(2) NULL,
  `tpv_tic` VARCHAR(2) NULL,
  `tpv_des1` VARCHAR(36) NULL,
  `tpv_des2` VARCHAR(36) NULL,
  `tpv_des3` VARCHAR(36) NULL,
  `tpv_des4` VARCHAR(36) NULL,
  `tpv_des5` VARCHAR(36) NULL,
  `tpv_win` VARCHAR(12) NULL,
  `tpv_hor` VARCHAR(5) NULL,
  `tpv_tel` VARCHAR(12) NULL,
  `tpv_tra` VARCHAR(1) NULL,
  `tpv_per` DECIMAL(15,4) NULL,
  `tpv_ob` TINYINT(1) NULL,
  `tpv_mov` INT NULL,
  `tpv_des6` VARCHAR(36) NULL,
  `tpv_des7` VARCHAR(36) NULL,
  `tpv_des8` VARCHAR(36) NULL,
  `tpv_des9` VARCHAR(36) NULL,
  `tpv_des10` VARCHAR(36) NULL,
  `tpv_des11` VARCHAR(36) NULL,
  `tpv_des12` VARCHAR(36) NULL,
  `tpv_plan` VARCHAR(1) NULL,
  `tpv_fecc` DATE NULL,
  `tpv_horc` VARCHAR(5) NULL,
  `tpv_fecm` DATE NULL,
  `tpv_horm` VARCHAR(5) NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T71ENCL (una tabla para todos: tienda, any; clave: tienda + any + clave de Paradox)
CREATE TABLE IF NOT EXISTS `t71encl` (
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `tpv_doc` INT NOT NULL,
  `tpv_num` INT NOT NULL,
  `tpv_fec` DATE NULL,
  `tpv_art` INT NULL,
  `tpv_des` VARCHAR(30) NULL,
  `tpv_can` DECIMAL(15,4) NULL,
  `tpv_pre` DECIMAL(15,4) NULL,
  `tpv_imp` DECIMAL(15,4) NULL,
  `tpv_tar` VARCHAR(10) NULL,
  `tpv_cli` INT NULL,
  `tpv_tic` VARCHAR(2) NULL,
  `tpv_hor` VARCHAR(5) NULL,
  `tpv_gru` INT NULL,
  `tpv_tur` INT NULL,
  `tpv_tra` VARCHAR(1) NULL,
  `tpv_plan` VARCHAR(1) NULL,
  `tpv_fecc` DATE NULL,
  `tpv_horc` VARCHAR(5) NULL,
  `tpv_fecm` DATE NULL,
  `tpv_horm` VARCHAR(5) NULL,
  `tpv_cfab` INT NULL,
  `tpv_obs` VARCHAR(1) NULL,
  `tpv_pes` DECIMAL(15,4) NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_doc`, `tpv_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T72PED (una tabla para todos: tienda, any; clave: tienda + any + clave de Paradox)
CREATE TABLE IF NOT EXISTS `t72ped` (
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `lin_fec` DATE NOT NULL,
  `lin_via` VARCHAR(1) NOT NULL,
  `lin_num` INT NOT NULL,
  `lin_fec1` DATE NULL,
  `lin_art` INT NULL,
  `lin_des` VARCHAR(27) NULL,
  `lin_can` DECIMAL(15,4) NULL,
  `lin_can1` DECIMAL(15,4) NULL,
  `lin_ser` DECIMAL(15,4) NULL,
  `lin_env` VARCHAR(2) NULL,
  `lin_alb` TINYINT(1) NULL,
  `lin_win` VARCHAR(12) NULL,
  `lin_fecc` DATE NULL,
  `lin_horc` VARCHAR(5) NULL,
  `lin_fecm` DATE NULL,
  `lin_horm` VARCHAR(5) NULL,
  PRIMARY KEY (`tienda`, `any`, `lin_fec`, `lin_via`, `lin_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T73ALB (una tabla para todos: tienda, any; clave: tienda + any + clave de Paradox)
CREATE TABLE IF NOT EXISTS `t73alb` (
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `tpv_doc` INT NOT NULL,
  `tpv_cli` INT NULL,
  `tpv_fec` DATE NULL,
  `tpv_nom` VARCHAR(25) NULL,
  `tpv_ref` VARCHAR(25) NULL,
  `tpv_ser` TINYINT(1) NULL,
  `tpv_ent` TINYINT(1) NULL,
  `tpv_reg` VARCHAR(1) NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T73ALBL (una tabla para todos: tienda, any; clave: tienda + any + clave de Paradox)
CREATE TABLE IF NOT EXISTS `t73albl` (
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `tpv_doc` INT NOT NULL,
  `tpv_num` INT NOT NULL,
  `tpv_fec` DATE NULL,
  `tpv_cli` INT NULL,
  `tpv_art` INT NULL,
  `tpv_des` VARCHAR(27) NULL,
  `tpv_can` DECIMAL(15,4) NULL,
  `tpv_reg` VARCHAR(1) NULL,
  `tpv_can1` DECIMAL(15,4) NULL,
  `tpv_pre1` DECIMAL(15,4) NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_doc`, `tpv_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T80ALM (una tabla para todos: tienda, any; clave: tienda + any + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `t80alm` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `tpv_art` INT NULL,
  `tpv_des` VARCHAR(25) NULL,
  `tpv_can` DECIMAL(15,4) NULL,
  PRIMARY KEY (`id`),
  KEY `extra` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T90MENC (una tabla para todos: tienda, any; clave: tienda + any + id nuevo (tabla sin clave en Paradox que junta varias fuentes))
CREATE TABLE IF NOT EXISTS `t90menc` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tienda` SMALLINT NOT NULL,
  `any` SMALLINT NOT NULL,
  `g_doc` INT NULL,
  `g_nom` VARCHAR(40) NULL,
  `g_tex1` VARCHAR(80) NULL,
  `g_tex2` VARCHAR(80) NULL,
  `g_tex3` VARCHAR(80) NULL,
  `g_tex4` VARCHAR(80) NULL,
  `g_tex5` VARCHAR(80) NULL,
  `g_tex6` VARCHAR(80) NULL,
  `g_caj` INT NULL,
  `g_nomc` VARCHAR(40) NULL,
  `g_fec` DATE NULL,
  `g_hor` TIME NULL,
  `g_cajc` INT NULL,
  `g_leido` TINYINT(1) NULL,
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

