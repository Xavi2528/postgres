-- Generado por generar_empresa.ps1 el 16/11/2026 22:33 desde inc/instalar/estructura.sql
-- Ejecutar en la base de la EMPRESA ({BASE}). No borra nada: crea lo que falte.

CREATE FUNCTION IF NOT EXISTS `tienda_actual`() RETURNS SMALLINT NOT DETERMINISTIC NO SQL RETURN @tienda;
CREATE FUNCTION IF NOT EXISTS `any_actual`() RETURNS SMALLINT NOT DETERMINISTIC NO SQL RETURN @any;

-- mail (de cada tienda)
CREATE TABLE IF NOT EXISTS `mail` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) DEFAULT NULL,
  `g_tra` int(11) DEFAULT NULL,
  `g_rem` varchar(80) DEFAULT NULL,
  `g_fec` date DEFAULT NULL,
  `g_hor` time DEFAULT NULL,
  `g_des` varchar(80) DEFAULT NULL,
  `g_er` varchar(1) DEFAULT NULL,
  `g_tex` text DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `mail_tienda`;
CREATE TRIGGER `mail_tienda` BEFORE INSERT ON `mail` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t11alerg (de cada tienda)
CREATE TABLE IF NOT EXISTS `t11alerg` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `art_cod` int(11) NOT NULL,
  `art_ale` int(11) NOT NULL,
  PRIMARY KEY (`tienda`, `art_cod`, `art_ale`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t11alerg_tienda`;
CREATE TRIGGER `t11alerg_tienda` BEFORE INSERT ON `t11alerg` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t11art (de cada tienda)
CREATE TABLE IF NOT EXISTS `t11art` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `art_cod` int(11) NOT NULL,
  `art_codp` int(11) DEFAULT NULL,
  `art_des` varchar(30) DEFAULT NULL,
  `art_gru` int(11) DEFAULT NULL,
  `art_ven` int(11) DEFAULT NULL,
  `art_cai` int(11) DEFAULT NULL,
  `art_iva` smallint(6) DEFAULT NULL,
  `art_cos` double DEFAULT NULL,
  `art_st` tinyint(1) DEFAULT NULL,
  `art_min` int(11) DEFAULT NULL,
  `art_imag` varchar(50) DEFAULT NULL,
  `art_col` varchar(15) DEFAULT NULL,
  `art_pts` tinyint(1) DEFAULT NULL,
  `art_pes` tinyint(1) DEFAULT NULL,
  `art_conf` varchar(5) DEFAULT NULL,
  `art_bar` varchar(16) DEFAULT NULL,
  `art_dia` tinyint(1) DEFAULT NULL,
  `art_imp` int(11) DEFAULT NULL,
  `art_tex` varchar(50) DEFAULT NULL,
  `art_bmp` varchar(50) DEFAULT NULL,
  `art_bmpe` tinyint(1) DEFAULT NULL,
  `art_texe` tinyint(1) DEFAULT NULL,
  `art_tie` tinyint(1) DEFAULT NULL,
  `art_bl` int(11) DEFAULT NULL,
  `art_pesk` double DEFAULT NULL,
  PRIMARY KEY (`tienda`, `art_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t11art_tienda`;
CREATE TRIGGER `t11art_tienda` BEFORE INSERT ON `t11art` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t11artb (de cada tienda)
CREATE TABLE IF NOT EXISTS `t11artb` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `art_cod` int(11) DEFAULT NULL,
  `art_codm` int(11) DEFAULT NULL,
  `art_des` varchar(25) DEFAULT NULL,
  `art_can` double DEFAULT NULL,
  `art_tar` int(11) DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t11artb_tienda`;
CREATE TRIGGER `t11artb_tienda` BEFORE INSERT ON `t11artb` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t11artm (de cada tienda)
CREATE TABLE IF NOT EXISTS `t11artm` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `art_cod` int(11) DEFAULT NULL,
  `art_codm` int(11) DEFAULT NULL,
  `art_des` varchar(25) DEFAULT NULL,
  `art_can` double DEFAULT NULL,
  `art_tar` int(11) DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t11artm_tienda`;
CREATE TRIGGER `t11artm_tienda` BEFORE INSERT ON `t11artm` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t11artn (de cada tienda)
CREATE TABLE IF NOT EXISTS `t11artn` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_cli` tinyint(1) DEFAULT NULL,
  `g_tra` tinyint(1) DEFAULT NULL,
  `g_num` double DEFAULT NULL,
  `g_vis` tinyint(1) DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t11artn_tienda`;
CREATE TRIGGER `t11artn_tienda` BEFORE INSERT ON `t11artn` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t11prom (de cada tienda)
CREATE TABLE IF NOT EXISTS `t11prom` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `art_doc` int(11) NOT NULL,
  `art_nom` varchar(30) DEFAULT NULL,
  `art_fec` date DEFAULT NULL,
  `art_fec1` date DEFAULT NULL,
  `art_cod` int(11) DEFAULT NULL,
  `art_cod1` int(11) DEFAULT NULL,
  `art_gru` int(11) DEFAULT NULL,
  `g_mhori` time DEFAULT NULL,
  `g_mhorf` time DEFAULT NULL,
  `g_thori` time DEFAULT NULL,
  `g_thorf` time DEFAULT NULL,
  `art_tar` int(11) DEFAULT NULL,
  `art_dto` double DEFAULT NULL,
  PRIMARY KEY (`tienda`, `art_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t11prom_tienda`;
CREATE TRIGGER `t11prom_tienda` BEFORE INSERT ON `t11prom` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t11tar (de cada tienda)
CREATE TABLE IF NOT EXISTS `t11tar` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `art_cod` int(11) NOT NULL,
  `art_tar` int(11) NOT NULL,
  `pv1` double DEFAULT NULL,
  `pv1s` double DEFAULT NULL,
  `dto1` double DEFAULT NULL,
  PRIMARY KEY (`tienda`, `art_cod`, `art_tar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t11tar_tienda`;
CREATE TRIGGER `t11tar_tienda` BEFORE INSERT ON `t11tar` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t11tarpda (de cada tienda)
CREATE TABLE IF NOT EXISTS `t11tarpda` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) NOT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_cli` tinyint(1) DEFAULT NULL,
  `g_tra` tinyint(1) DEFAULT NULL,
  `g_num` double DEFAULT NULL,
  PRIMARY KEY (`tienda`, `g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t11tarpda_tienda`;
CREATE TRIGGER `t11tarpda_tienda` BEFORE INSERT ON `t11tarpda` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t12cli (de cada tienda)
CREATE TABLE IF NOT EXISTS `t12cli` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `cli_cod` int(11) NOT NULL,
  `cli_nom` varchar(30) DEFAULT NULL,
  `cli_dom` varchar(30) DEFAULT NULL,
  `cli_cpo` varchar(5) DEFAULT NULL,
  `cli_pob` varchar(30) DEFAULT NULL,
  `cli_pro` varchar(20) DEFAULT NULL,
  `cli_nom1` varchar(30) DEFAULT NULL,
  `cli_dni` varchar(12) DEFAULT NULL,
  `cli_alta` date DEFAULT NULL,
  `cli_fecs` date DEFAULT NULL,
  `cli_te1` varchar(12) DEFAULT NULL,
  `cli_te2` varchar(12) DEFAULT NULL,
  `cli_te3` varchar(12) DEFAULT NULL,
  `cli_per` int(11) DEFAULT NULL,
  `cli_max` double DEFAULT NULL,
  `cli_dto` double DEFAULT NULL,
  `cli_ban` int(11) DEFAULT NULL,
  `cli_prom` int(11) DEFAULT NULL,
  `cli_des1` varchar(10) DEFAULT NULL,
  `cli_des2` varchar(10) DEFAULT NULL,
  `cli_des3` varchar(10) DEFAULT NULL,
  `cli_ser` varchar(1) DEFAULT NULL,
  `cli_pvp` tinyint(1) DEFAULT NULL,
  `cli_va1` date DEFAULT NULL,
  `cli_va2` date DEFAULT NULL,
  `cli_fecb` date DEFAULT NULL,
  `cli_rdif` varchar(20) DEFAULT NULL,
  `cli_tarf` int(11) DEFAULT NULL,
  `cli_mail` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `cli_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t12cli_tienda`;
CREATE TRIGGER `t12cli_tienda` BEFORE INSERT ON `t12cli` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t12tras (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t12tras` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `cli_cod` int(11) DEFAULT NULL,
  `cli_nom` varchar(30) DEFAULT NULL,
  `cli_dom` varchar(30) DEFAULT NULL,
  `cli_cpo` varchar(5) DEFAULT NULL,
  `cli_pob` varchar(30) DEFAULT NULL,
  `cli_pro` varchar(20) DEFAULT NULL,
  `cli_nom1` varchar(30) DEFAULT NULL,
  `cli_dni` varchar(12) DEFAULT NULL,
  `cli_alta` date DEFAULT NULL,
  `cli_fecs` date DEFAULT NULL,
  `cli_te1` varchar(12) DEFAULT NULL,
  `cli_te2` varchar(12) DEFAULT NULL,
  `cli_te3` varchar(12) DEFAULT NULL,
  `cli_per` int(11) DEFAULT NULL,
  `cli_max` double DEFAULT NULL,
  `cli_dto` double DEFAULT NULL,
  `cli_ban` int(11) DEFAULT NULL,
  `cli_prom` int(11) DEFAULT NULL,
  `cli_des1` varchar(10) DEFAULT NULL,
  `cli_des2` varchar(10) DEFAULT NULL,
  `cli_des3` varchar(10) DEFAULT NULL,
  `cli_ser` varchar(1) DEFAULT NULL,
  `cli_pvp` tinyint(1) DEFAULT NULL,
  `cli_va1` date DEFAULT NULL,
  `cli_va2` date DEFAULT NULL,
  `cli_fecb` date DEFAULT NULL,
  `cli_rdif` varchar(20) DEFAULT NULL,
  `cli_tarf` int(11) DEFAULT NULL,
  `cli_mail` varchar(50) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t12tras_tienda`;
CREATE TRIGGER `t12tras_tienda` BEFORE INSERT ON `t12tras` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t13hue (de cada tienda)
CREATE TABLE IF NOT EXISTS `t13hue` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) DEFAULT NULL,
  `g_hue1` varchar(255) DEFAULT NULL,
  `g_hue2` varchar(255) DEFAULT NULL,
  `g_hue3` varchar(255) DEFAULT NULL,
  `g_hue4` varchar(255) DEFAULT NULL,
  `g_hue5` varchar(255) DEFAULT NULL,
  `g_hue6` varchar(255) DEFAULT NULL,
  `g_hue7` varchar(255) DEFAULT NULL,
  `g_hue8` varchar(255) DEFAULT NULL,
  `g_hue9` varchar(255) DEFAULT NULL,
  `g_hue10` varchar(255) DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t13hue_tienda`;
CREATE TRIGGER `t13hue_tienda` BEFORE INSERT ON `t13hue` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t13tra (de cada tienda)
CREATE TABLE IF NOT EXISTS `t13tra` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) NOT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_bmp` varchar(50) DEFAULT NULL,
  `g_dom` varchar(35) DEFAULT NULL,
  `g_pob` varchar(25) DEFAULT NULL,
  `g_te1` varchar(12) DEFAULT NULL,
  `g_te2` varchar(12) DEFAULT NULL,
  `g_dni` varchar(12) DEFAULT NULL,
  `g_cat` varchar(35) DEFAULT NULL,
  `g_acc` varchar(40) DEFAULT NULL,
  `g_cla` varchar(10) DEFAULT NULL,
  `g_act` tinyint(1) DEFAULT NULL,
  `g_men` varchar(1) DEFAULT NULL,
  `g_tra` int(11) DEFAULT NULL,
  `g_fec` date DEFAULT NULL,
  `g_hore` time DEFAULT NULL,
  `g_tpv` tinyint(1) DEFAULT NULL,
  `g_tie` tinyint(1) DEFAULT NULL,
  `g_caj` tinyint(1) DEFAULT NULL,
  `g_alta` date DEFAULT NULL,
  `g_baja` date DEFAULT NULL,
  `cli_va1` date DEFAULT NULL,
  `cli_va2` date DEFAULT NULL,
  `g_mail1` varchar(50) DEFAULT NULL,
  `g_smtp1` varchar(50) DEFAULT NULL,
  `g_cta1` varchar(50) DEFAULT NULL,
  `g_pw1` varchar(50) DEFAULT NULL,
  `g_au1` tinyint(1) DEFAULT NULL,
  `g_pop` varchar(50) DEFAULT NULL,
  `g_ten` int(11) DEFAULT NULL,
  `g_nom` varchar(30) DEFAULT NULL,
  `g_cc` varchar(50) DEFAULT NULL,
  `g_cc1` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t13tra_tienda`;
CREATE TRIGGER `t13tra_tienda` BEFORE INSERT ON `t13tra` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t14iva (de cada tienda)
CREATE TABLE IF NOT EXISTS `t14iva` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` smallint(6) DEFAULT NULL,
  `tpci` double DEFAULT NULL,
  `g_cv` varchar(9) DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t14iva_tienda`;
CREATE TRIGGER `t14iva_tienda` BEFORE INSERT ON `t14iva` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t15conf (de cada tienda)
CREATE TABLE IF NOT EXISTS `t15conf` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `tpv_tip` varchar(2) NOT NULL,
  `tpv_cai` int(11) NOT NULL,
  `tpv_nump` int(11) NOT NULL,
  `tpv_pos` int(11) NOT NULL,
  `tpv_art` int(11) DEFAULT NULL,
  `tpv_pan` varchar(6) DEFAULT NULL,
  `tpv_des` varchar(15) DEFAULT NULL,
  `tpv_des1` varchar(15) DEFAULT NULL,
  `tpv_des2` varchar(15) DEFAULT NULL,
  `tpv_bmp` varchar(50) DEFAULT NULL,
  `tpv_col` varchar(15) DEFAULT NULL,
  `tpv_bold` tinyint(1) DEFAULT NULL,
  `tpv_flat` tinyint(1) DEFAULT NULL,
  `tpv_tar` int(11) DEFAULT NULL,
  `tpv_pda` varchar(15) DEFAULT NULL,
  `tpv_pda1` varchar(15) DEFAULT NULL,
  `tpv_pda2` varchar(15) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `tpv_tip`, `tpv_cai`, `tpv_nump`, `tpv_pos`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t15conf_tienda`;
CREATE TRIGGER `t15conf_tienda` BEFORE INSERT ON `t15conf` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t21cab (de cada tienda y año; columnas de FACWIN: tpv_tot1)
CREATE TABLE IF NOT EXISTS `t21cab` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_z` int(11) NOT NULL,
  `tpv_doc` int(11) NOT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_ser` varchar(1) DEFAULT NULL,
  `tpv_cai` int(11) DEFAULT NULL,
  `tpv_nom` varchar(20) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_hor` varchar(8) DEFAULT NULL,
  `tpv_tot` double DEFAULT NULL,
  `tpv_efe` double DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_mon` varchar(6) DEFAULT NULL,
  `tpv_tmon` double DEFAULT NULL,
  `tpv_cob` int(11) DEFAULT NULL,
  `tpv_ten` varchar(1) DEFAULT NULL,
  `tpv_win` varchar(12) DEFAULT NULL,
  `tpv_mes` int(11) DEFAULT NULL,
  `tpv_tur` int(11) DEFAULT NULL,
  `tpv_tra` varchar(1) DEFAULT NULL,
  `tpv_tot1` double DEFAULT NULL,
  `veri_id` varchar(60) DEFAULT NULL,
  `veri_mens` varchar(30) DEFAULT NULL,
  `veri_urlqr` varchar(200) DEFAULT NULL,
  `veri_hue` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_z`, `tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t21cab_tienda`;
CREATE TRIGGER `t21cab_tienda` BEFORE INSERT ON `t21cab` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t21lin (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t21lin` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_z` int(11) NOT NULL,
  `tpv_doc` int(11) NOT NULL,
  `tpv_num` int(11) NOT NULL,
  `tpv_ser` varchar(10) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_art` int(11) DEFAULT NULL,
  `tpv_des` varchar(30) DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_pre` double DEFAULT NULL,
  `tpv_imp` double DEFAULT NULL,
  `tpv_cai` int(11) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_hor` varchar(8) DEFAULT NULL,
  `tpv_gru` int(11) DEFAULT NULL,
  `tpv_gcai` int(11) DEFAULT NULL,
  `tpv_ten` varchar(1) DEFAULT NULL,
  `tpv_term` int(11) DEFAULT NULL,
  `tpv_mes` int(11) DEFAULT NULL,
  `tpv_tur` int(11) DEFAULT NULL,
  `tpv_tra` varchar(1) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_z`, `tpv_doc`, `tpv_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t21lin_tienda`;
CREATE TRIGGER `t21lin_tienda` BEFORE INSERT ON `t21lin` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t21tras (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t21tras` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_z` int(11) DEFAULT NULL,
  `tpv_doc` int(11) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_ser` varchar(1) DEFAULT NULL,
  `tpv_cai` int(11) DEFAULT NULL,
  `tpv_nom` varchar(20) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_hor` varchar(5) DEFAULT NULL,
  `tpv_tot` double DEFAULT NULL,
  `tpv_efe` double DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_mon` varchar(6) DEFAULT NULL,
  `tpv_tmon` double DEFAULT NULL,
  `tpv_cob` int(11) DEFAULT NULL,
  `tpv_ten` varchar(1) DEFAULT NULL,
  `tpv_win` varchar(12) DEFAULT NULL,
  `tpv_mes` int(11) DEFAULT NULL,
  `tpv_tur` int(11) DEFAULT NULL,
  `tpv_tra` varchar(1) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t21tras_tienda`;
CREATE TRIGGER `t21tras_tienda` BEFORE INSERT ON `t21tras` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t21trasl (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t21trasl` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_z` int(11) DEFAULT NULL,
  `tpv_doc` int(11) DEFAULT NULL,
  `tpv_num` int(11) DEFAULT NULL,
  `tpv_ser` varchar(10) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_art` int(11) DEFAULT NULL,
  `tpv_des` varchar(30) DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_pre` double DEFAULT NULL,
  `tpv_imp` double DEFAULT NULL,
  `tpv_cai` int(11) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_hor` varchar(5) DEFAULT NULL,
  `tpv_gru` int(11) DEFAULT NULL,
  `tpv_gcai` int(11) DEFAULT NULL,
  `tpv_ten` varchar(1) DEFAULT NULL,
  `tpv_term` int(11) DEFAULT NULL,
  `tpv_mes` int(11) DEFAULT NULL,
  `tpv_tur` int(11) DEFAULT NULL,
  `tpv_tra` varchar(1) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t21trasl_tienda`;
CREATE TRIGGER `t21trasl_tienda` BEFORE INSERT ON `t21trasl` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t22cob (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t22cob` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_z` int(11) NOT NULL,
  `tpv_doc` int(11) NOT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_ser` varchar(1) DEFAULT NULL,
  `tpv_cai` int(11) DEFAULT NULL,
  `tpv_nom` varchar(20) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_hor` varchar(5) DEFAULT NULL,
  `tpv_tot` double DEFAULT NULL,
  `tpv_efe` double DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_mon` varchar(6) DEFAULT NULL,
  `tpv_tmon` double DEFAULT NULL,
  `tpv_cob` int(11) DEFAULT NULL,
  `tpv_ten` varchar(1) DEFAULT NULL,
  `tpv_win` varchar(12) DEFAULT NULL,
  `tpv_mes` int(11) DEFAULT NULL,
  `tpv_tur` int(11) DEFAULT NULL,
  `tpv_tra` varchar(1) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_z`, `tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t22cob_tienda`;
CREATE TRIGGER `t22cob_tienda` BEFORE INSERT ON `t22cob` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t22pcab (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t22pcab` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_z` int(11) NOT NULL,
  `tpv_doc` int(11) NOT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_ser` varchar(1) DEFAULT NULL,
  `tpv_cai` int(11) DEFAULT NULL,
  `tpv_nom` varchar(20) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_hor` varchar(5) DEFAULT NULL,
  `tpv_tot` double DEFAULT NULL,
  `tpv_efe` double DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_mon` varchar(6) DEFAULT NULL,
  `tpv_tmon` double DEFAULT NULL,
  `tpv_cob` int(11) DEFAULT NULL,
  `tpv_ten` varchar(1) DEFAULT NULL,
  `tpv_win` varchar(12) DEFAULT NULL,
  `tpv_mes` int(11) DEFAULT NULL,
  `tpv_tur` int(11) DEFAULT NULL,
  `tpv_tra` varchar(1) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_z`, `tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t22pcab_tienda`;
CREATE TRIGGER `t22pcab_tienda` BEFORE INSERT ON `t22pcab` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t22plin (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t22plin` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_z` int(11) NOT NULL,
  `tpv_doc` int(11) NOT NULL,
  `tpv_num` int(11) NOT NULL,
  `tpv_ser` varchar(10) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_art` int(11) DEFAULT NULL,
  `tpv_des` varchar(30) DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_pre` double DEFAULT NULL,
  `tpv_imp` double DEFAULT NULL,
  `tpv_cai` int(11) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_hor` varchar(5) DEFAULT NULL,
  `tpv_gru` int(11) DEFAULT NULL,
  `tpv_gcai` int(11) DEFAULT NULL,
  `tpv_ten` varchar(1) DEFAULT NULL,
  `tpv_term` int(11) DEFAULT NULL,
  `tpv_mes` int(11) DEFAULT NULL,
  `tpv_tur` int(11) DEFAULT NULL,
  `tpv_tra` varchar(1) DEFAULT NULL,
  `tpv_des2` varchar(80) DEFAULT NULL,
  `tpv_des3` varchar(80) DEFAULT NULL,
  `tpv_des4` varchar(80) DEFAULT NULL,
  `tpv_des5` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_z`, `tpv_doc`, `tpv_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t22plin_tienda`;
CREATE TRIGGER `t22plin_tienda` BEFORE INSERT ON `t22plin` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t23sal (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t23sal` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `num_z` double DEFAULT NULL,
  `num_fec` date DEFAULT NULL,
  `num_hor` varchar(5) DEFAULT NULL,
  `num_cai` int(11) DEFAULT NULL,
  `num_ape` int(11) DEFAULT NULL,
  `tot_cai` double DEFAULT NULL,
  `num_tic` double DEFAULT NULL,
  `num_pend` double DEFAULT NULL,
  `tic_tot` double DEFAULT NULL,
  `tic_zant` double DEFAULT NULL,
  `tic_cre` double DEFAULT NULL,
  `tic_sal` double DEFAULT NULL,
  `tot_sal` double DEFAULT NULL,
  `tic_can` double DEFAULT NULL,
  `tic_cua` double DEFAULT NULL,
  `tic_canc` int(11) DEFAULT NULL,
  `tic_efe` double DEFAULT NULL,
  `num_cal` int(11) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t23sal_tienda`;
CREATE TRIGGER `t23sal_tienda` BEFORE INSERT ON `t23sal` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t24cie (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t24cie` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `num_z` double NOT NULL,
  `num_fec` date DEFAULT NULL,
  `num_hor` varchar(5) DEFAULT NULL,
  `num_cai` int(11) DEFAULT NULL,
  `num_ape` int(11) DEFAULT NULL,
  `tot_cai` double DEFAULT NULL,
  `num_tic` double DEFAULT NULL,
  `num_pend` double DEFAULT NULL,
  `tic_tot` double DEFAULT NULL,
  `tic_zant` double DEFAULT NULL,
  `tic_cre` double DEFAULT NULL,
  `tic_sal` double DEFAULT NULL,
  `tot_sal` double DEFAULT NULL,
  `tic_can` double DEFAULT NULL,
  `tic_cua` double DEFAULT NULL,
  `tic_canc` int(11) DEFAULT NULL,
  `tic_por` double DEFAULT NULL,
  `em_01` double DEFAULT NULL,
  `em_02` double DEFAULT NULL,
  `em_05` double DEFAULT NULL,
  `em_10` double DEFAULT NULL,
  `em_20` double DEFAULT NULL,
  `em_50` double DEFAULT NULL,
  `em_e1` double DEFAULT NULL,
  `em_e2` double DEFAULT NULL,
  `em_e5` double DEFAULT NULL,
  `em_e10` double DEFAULT NULL,
  `em_e20` double DEFAULT NULL,
  `em_e50` double DEFAULT NULL,
  `em_e100` double DEFAULT NULL,
  `em_e200` double DEFAULT NULL,
  `em_01c` double DEFAULT NULL,
  `em_02c` double DEFAULT NULL,
  `em_05c` double DEFAULT NULL,
  `em_10c` double DEFAULT NULL,
  `em_20c` double DEFAULT NULL,
  `em_50c` double DEFAULT NULL,
  `em_e1c` double DEFAULT NULL,
  `em_e2c` double DEFAULT NULL,
  `em_e5c` double DEFAULT NULL,
  `em_e10c` double DEFAULT NULL,
  `em_e20c` double DEFAULT NULL,
  `em_e50c` double DEFAULT NULL,
  `em_e100c` double DEFAULT NULL,
  `em_e200c` double DEFAULT NULL,
  `tic_cua1` double DEFAULT NULL,
  `tic_des` varchar(80) DEFAULT NULL,
  `tic_opt` int(11) DEFAULT NULL,
  `tic_impt` double DEFAULT NULL,
  `tic_dest` double DEFAULT NULL,
  `tic_tarj` double DEFAULT NULL,
  `tic_efe` double DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `num_z`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t24cie_tienda`;
CREATE TRIGGER `t24cie_tienda` BEFORE INSERT ON `t24cie` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t24tras (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t24tras` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `num_z` double DEFAULT NULL,
  `num_fec` date DEFAULT NULL,
  `num_hor` varchar(5) DEFAULT NULL,
  `num_cai` int(11) DEFAULT NULL,
  `num_ape` int(11) DEFAULT NULL,
  `tot_cai` double DEFAULT NULL,
  `num_tic` double DEFAULT NULL,
  `num_pend` double DEFAULT NULL,
  `tic_tot` double DEFAULT NULL,
  `tic_zant` double DEFAULT NULL,
  `tic_cre` double DEFAULT NULL,
  `tic_sal` double DEFAULT NULL,
  `tot_sal` double DEFAULT NULL,
  `tic_can` double DEFAULT NULL,
  `tic_cua` double DEFAULT NULL,
  `tic_canc` int(11) DEFAULT NULL,
  `tic_por` double DEFAULT NULL,
  `em_01` double DEFAULT NULL,
  `em_02` double DEFAULT NULL,
  `em_05` double DEFAULT NULL,
  `em_10` double DEFAULT NULL,
  `em_20` double DEFAULT NULL,
  `em_50` double DEFAULT NULL,
  `em_e1` double DEFAULT NULL,
  `em_e2` double DEFAULT NULL,
  `em_e5` double DEFAULT NULL,
  `em_e10` double DEFAULT NULL,
  `em_e20` double DEFAULT NULL,
  `em_e50` double DEFAULT NULL,
  `em_e100` double DEFAULT NULL,
  `em_e200` double DEFAULT NULL,
  `em_01c` double DEFAULT NULL,
  `em_02c` double DEFAULT NULL,
  `em_05c` double DEFAULT NULL,
  `em_10c` double DEFAULT NULL,
  `em_20c` double DEFAULT NULL,
  `em_50c` double DEFAULT NULL,
  `em_e1c` double DEFAULT NULL,
  `em_e2c` double DEFAULT NULL,
  `em_e5c` double DEFAULT NULL,
  `em_e10c` double DEFAULT NULL,
  `em_e20c` double DEFAULT NULL,
  `em_e50c` double DEFAULT NULL,
  `em_e100c` double DEFAULT NULL,
  `em_e200c` double DEFAULT NULL,
  `tic_cua1` double DEFAULT NULL,
  `tic_des` varchar(80) DEFAULT NULL,
  `tic_opt` int(11) DEFAULT NULL,
  `tic_impt` double DEFAULT NULL,
  `tic_dest` double DEFAULT NULL,
  `tic_tarj` double DEFAULT NULL,
  `tic_efe` double DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t24tras_tienda`;
CREATE TRIGGER `t24tras_tienda` BEFORE INSERT ON `t24tras` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t31ven (de cada tienda)
CREATE TABLE IF NOT EXISTS `t31ven` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t31ven_tienda`;
CREATE TRIGGER `t31ven_tienda` BEFORE INSERT ON `t31ven` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t32cai (de cada tienda)
CREATE TABLE IF NOT EXISTS `t32cai` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_iva` int(11) DEFAULT NULL,
  `g_cv` varchar(9) DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t32cai_tienda`;
CREATE TRIGGER `t32cai_tienda` BEFORE INSERT ON `t32cai` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t33pan (de cada tienda)
CREATE TABLE IF NOT EXISTS `t33pan` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_bmp` varchar(50) DEFAULT NULL,
  `g_pos` int(11) DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t33pan_tienda`;
CREATE TRIGGER `t33pan_tienda` BEFORE INSERT ON `t33pan` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t33panpda (de cada tienda)
CREATE TABLE IF NOT EXISTS `t33panpda` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) NOT NULL,
  `g_des` varchar(15) DEFAULT NULL,
  `g_des1` varchar(15) DEFAULT NULL,
  `g_bmp` varchar(50) DEFAULT NULL,
  `g_pos` int(11) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t33panpda_tienda`;
CREATE TRIGGER `t33panpda_tienda` BEFORE INSERT ON `t33panpda` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t34mes (de cada tienda)
CREATE TABLE IF NOT EXISTS `t34mes` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) NOT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_imp` tinyint(1) DEFAULT NULL,
  `g_col` varchar(15) DEFAULT NULL,
  `g_oc` varchar(1) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t34mes_tienda`;
CREATE TRIGGER `t34mes_tienda` BEFORE INSERT ON `t34mes` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t41tip (de cada tienda)
CREATE TABLE IF NOT EXISTS `t41tip` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(20) DEFAULT NULL,
  `g_tip` int(11) DEFAULT NULL,
  `g_cob` tinyint(1) DEFAULT NULL,
  `g_sal` tinyint(1) DEFAULT NULL,
  `g_cobt` tinyint(1) DEFAULT NULL,
  `g_bmp` varchar(50) DEFAULT NULL,
  `g_cli` tinyint(1) DEFAULT NULL,
  `g_val` tinyint(1) DEFAULT NULL,
  `g_enc` tinyint(1) DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t41tip_tienda`;
CREATE TRIGGER `t41tip_tienda` BEFORE INSERT ON `t41tip` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t42mov (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t42mov` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `g_numz` double DEFAULT NULL,
  `g_doc` int(11) DEFAULT NULL,
  `g_fec` date DEFAULT NULL,
  `g_hor` varchar(5) DEFAULT NULL,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(20) DEFAULT NULL,
  `g_nom` varchar(30) DEFAULT NULL,
  `g_imp` double DEFAULT NULL,
  `g_cli` int(11) DEFAULT NULL,
  `g_nomc` varchar(30) DEFAULT NULL,
  `g_caj` int(11) DEFAULT NULL,
  `g_nomj` varchar(20) DEFAULT NULL,
  `g_tip` int(11) DEFAULT NULL,
  `g_tot` double DEFAULT NULL,
  `g_sal` double DEFAULT NULL,
  `g_pag` varchar(1) DEFAULT NULL,
  `g_any` varchar(4) DEFAULT NULL,
  `g_tra` varchar(1) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t42mov_tienda`;
CREATE TRIGGER `t42mov_tienda` BEFORE INSERT ON `t42mov` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t42tras (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t42tras` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `g_numz` double DEFAULT NULL,
  `g_doc` int(11) DEFAULT NULL,
  `g_fec` date DEFAULT NULL,
  `g_hor` varchar(5) DEFAULT NULL,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(20) DEFAULT NULL,
  `g_nom` varchar(30) DEFAULT NULL,
  `g_imp` double DEFAULT NULL,
  `g_cli` int(11) DEFAULT NULL,
  `g_nomc` varchar(30) DEFAULT NULL,
  `g_caj` int(11) DEFAULT NULL,
  `g_nomj` varchar(20) DEFAULT NULL,
  `g_tip` int(11) DEFAULT NULL,
  `g_tot` double DEFAULT NULL,
  `g_sal` double DEFAULT NULL,
  `g_pag` varchar(1) DEFAULT NULL,
  `g_any` varchar(4) DEFAULT NULL,
  `g_tra` varchar(1) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t42tras_tienda`;
CREATE TRIGGER `t42tras_tienda` BEFORE INSERT ON `t42tras` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t43tex (de cada tienda)
CREATE TABLE IF NOT EXISTS `t43tex` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_pant` int(11) NOT NULL,
  `g_pos` int(11) NOT NULL,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_bmp` varchar(50) DEFAULT NULL,
  `g_prov` int(11) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `g_pant`, `g_pos`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t43tex_tienda`;
CREATE TRIGGER `t43tex_tienda` BEFORE INSERT ON `t43tex` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t43texn (de cada tienda)
CREATE TABLE IF NOT EXISTS `t43texn` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(35) DEFAULT NULL,
  `g_bmp` varchar(50) DEFAULT NULL,
  `g_prov` int(11) DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t43texn_tienda`;
CREATE TRIGGER `t43texn_tienda` BEFORE INSERT ON `t43texn` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t44tras (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t44tras` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `g_numz` double DEFAULT NULL,
  `g_doc` int(11) DEFAULT NULL,
  `g_fec` date DEFAULT NULL,
  `g_hor` varchar(5) DEFAULT NULL,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(20) DEFAULT NULL,
  `g_nom` varchar(30) DEFAULT NULL,
  `g_imp` double DEFAULT NULL,
  `g_cli` int(11) DEFAULT NULL,
  `g_nomc` varchar(30) DEFAULT NULL,
  `g_caj` int(11) DEFAULT NULL,
  `g_nomj` varchar(20) DEFAULT NULL,
  `g_tip` int(11) DEFAULT NULL,
  `g_tot` double DEFAULT NULL,
  `g_sal` double DEFAULT NULL,
  `g_pag` varchar(1) DEFAULT NULL,
  `g_any` varchar(4) DEFAULT NULL,
  `g_tra` varchar(1) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t44tras_tienda`;
CREATE TRIGGER `t44tras_tienda` BEFORE INSERT ON `t44tras` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t49turno (de cada tienda)
CREATE TABLE IF NOT EXISTS `t49turno` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_hori` time DEFAULT NULL,
  `g_horf` time DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t49turno_tienda`;
CREATE TRIGGER `t49turno_tienda` BEFORE INSERT ON `t49turno` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t60pres (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t60pres` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `g_cod` int(11) NOT NULL,
  `g_fec` date NOT NULL,
  `g_hore` time NOT NULL,
  `g_hors` time DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_act` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `g_cod`, `g_fec`, `g_hore`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t60pres_tienda`;
CREATE TRIGGER `t60pres_tienda` BEFORE INSERT ON `t60pres` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t71enc (de cada tienda y año; columnas de FACWIN: tpv_plan, tpv_fecc, tpv_horc, tpv_fecm, tpv_horm)
CREATE TABLE IF NOT EXISTS `t71enc` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_doc` int(11) NOT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_cai` int(11) DEFAULT NULL,
  `tpv_nom` varchar(15) DEFAULT NULL,
  `tpv_nomc` varchar(25) DEFAULT NULL,
  `tpv_tot` double DEFAULT NULL,
  `tpv_efe` double DEFAULT NULL,
  `tpv_dia` varchar(2) DEFAULT NULL,
  `tpv_tic` varchar(2) DEFAULT NULL,
  `tpv_des1` varchar(36) DEFAULT NULL,
  `tpv_des2` varchar(36) DEFAULT NULL,
  `tpv_des3` varchar(36) DEFAULT NULL,
  `tpv_des4` varchar(36) DEFAULT NULL,
  `tpv_des5` varchar(36) DEFAULT NULL,
  `tpv_win` varchar(12) DEFAULT NULL,
  `tpv_hor` varchar(5) DEFAULT NULL,
  `tpv_tel` varchar(12) DEFAULT NULL,
  `tpv_tra` varchar(1) DEFAULT NULL,
  `tpv_per` double DEFAULT NULL,
  `tpv_ob` tinyint(1) DEFAULT NULL,
  `tpv_mov` int(11) DEFAULT NULL,
  `tpv_des6` varchar(36) DEFAULT NULL,
  `tpv_des7` varchar(36) DEFAULT NULL,
  `tpv_des8` varchar(36) DEFAULT NULL,
  `tpv_des9` varchar(36) DEFAULT NULL,
  `tpv_des10` varchar(36) DEFAULT NULL,
  `tpv_des11` varchar(36) DEFAULT NULL,
  `tpv_des12` varchar(36) DEFAULT NULL,
  `tpv_plan` varchar(1) DEFAULT NULL,
  `tpv_fecc` date DEFAULT NULL,
  `tpv_horc` varchar(5) DEFAULT NULL,
  `tpv_fecm` date DEFAULT NULL,
  `tpv_horm` varchar(5) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t71enc_tienda`;
CREATE TRIGGER `t71enc_tienda` BEFORE INSERT ON `t71enc` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t71encl (de cada tienda y año; columnas de FACWIN: tpv_plan, tpv_fecc, tpv_horc, tpv_fecm, tpv_horm, tpv_cfab, tpv_obs, tpv_pes)
CREATE TABLE IF NOT EXISTS `t71encl` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_doc` int(11) NOT NULL,
  `tpv_num` int(11) NOT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_art` int(11) DEFAULT NULL,
  `tpv_des` varchar(30) DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_pre` double DEFAULT NULL,
  `tpv_imp` double DEFAULT NULL,
  `tpv_tar` varchar(10) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_tic` varchar(2) DEFAULT NULL,
  `tpv_hor` varchar(5) DEFAULT NULL,
  `tpv_gru` int(11) DEFAULT NULL,
  `tpv_tur` int(11) DEFAULT NULL,
  `tpv_tra` varchar(1) DEFAULT NULL,
  `tpv_plan` varchar(1) DEFAULT NULL,
  `tpv_fecc` date DEFAULT NULL,
  `tpv_horc` varchar(5) DEFAULT NULL,
  `tpv_fecm` date DEFAULT NULL,
  `tpv_horm` varchar(5) DEFAULT NULL,
  `tpv_cfab` int(11) DEFAULT NULL,
  `tpv_obs` varchar(1) DEFAULT NULL,
  `tpv_pes` double DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_doc`, `tpv_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t71encl_tienda`;
CREATE TRIGGER `t71encl_tienda` BEFORE INSERT ON `t71encl` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t71tras (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t71tras` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_doc` int(11) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_cai` int(11) DEFAULT NULL,
  `tpv_nom` varchar(15) DEFAULT NULL,
  `tpv_nomc` varchar(25) DEFAULT NULL,
  `tpv_tot` double DEFAULT NULL,
  `tpv_efe` double DEFAULT NULL,
  `tpv_dia` varchar(2) DEFAULT NULL,
  `tpv_tic` varchar(2) DEFAULT NULL,
  `tpv_des1` varchar(36) DEFAULT NULL,
  `tpv_des2` varchar(36) DEFAULT NULL,
  `tpv_des3` varchar(36) DEFAULT NULL,
  `tpv_des4` varchar(36) DEFAULT NULL,
  `tpv_des5` varchar(36) DEFAULT NULL,
  `tpv_win` varchar(12) DEFAULT NULL,
  `tpv_hor` varchar(5) DEFAULT NULL,
  `tpv_tel` varchar(12) DEFAULT NULL,
  `tpv_tra` varchar(1) DEFAULT NULL,
  `tpv_per` double DEFAULT NULL,
  `tpv_ob` tinyint(1) DEFAULT NULL,
  `tpv_mov` int(11) DEFAULT NULL,
  `tpv_des6` varchar(36) DEFAULT NULL,
  `tpv_des7` varchar(36) DEFAULT NULL,
  `tpv_des8` varchar(36) DEFAULT NULL,
  `tpv_des9` varchar(36) DEFAULT NULL,
  `tpv_des10` varchar(36) DEFAULT NULL,
  `tpv_des11` varchar(36) DEFAULT NULL,
  `tpv_des12` varchar(36) DEFAULT NULL,
  `tpv_plan` varchar(1) DEFAULT NULL,
  `tpv_fecc` date DEFAULT NULL,
  `tpv_horc` varchar(5) DEFAULT NULL,
  `tpv_fecm` date DEFAULT NULL,
  `tpv_horm` varchar(5) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t71tras_tienda`;
CREATE TRIGGER `t71tras_tienda` BEFORE INSERT ON `t71tras` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t71trasl (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t71trasl` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_doc` int(11) DEFAULT NULL,
  `tpv_num` int(11) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_art` int(11) DEFAULT NULL,
  `tpv_des` varchar(30) DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_pre` double DEFAULT NULL,
  `tpv_imp` double DEFAULT NULL,
  `tpv_tar` varchar(10) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_tic` varchar(2) DEFAULT NULL,
  `tpv_hor` varchar(5) DEFAULT NULL,
  `tpv_gru` int(11) DEFAULT NULL,
  `tpv_tur` int(11) DEFAULT NULL,
  `tpv_tra` varchar(1) DEFAULT NULL,
  `tpv_plan` varchar(1) DEFAULT NULL,
  `tpv_fecc` date DEFAULT NULL,
  `tpv_horc` varchar(5) DEFAULT NULL,
  `tpv_fecm` date DEFAULT NULL,
  `tpv_horm` varchar(5) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t71trasl_tienda`;
CREATE TRIGGER `t71trasl_tienda` BEFORE INSERT ON `t71trasl` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t72ped (de cada tienda y año; columnas de FACWIN: lin_fecc, lin_horc, lin_fecm, lin_horm)
CREATE TABLE IF NOT EXISTS `t72ped` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `lin_fec` date NOT NULL,
  `lin_via` varchar(1) NOT NULL,
  `lin_num` int(11) NOT NULL,
  `lin_fec1` date DEFAULT NULL,
  `lin_art` int(11) DEFAULT NULL,
  `lin_des` varchar(27) DEFAULT NULL,
  `lin_can` double DEFAULT NULL,
  `lin_can1` double DEFAULT NULL,
  `lin_ser` double DEFAULT NULL,
  `lin_env` varchar(2) DEFAULT NULL,
  `lin_alb` tinyint(1) DEFAULT NULL,
  `lin_win` varchar(12) DEFAULT NULL,
  `lin_fecc` date DEFAULT NULL,
  `lin_horc` varchar(5) DEFAULT NULL,
  `lin_fecm` date DEFAULT NULL,
  `lin_horm` varchar(5) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `lin_fec`, `lin_via`, `lin_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t72ped_tienda`;
CREATE TRIGGER `t72ped_tienda` BEFORE INSERT ON `t72ped` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t72tras (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t72tras` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `lin_fec` date DEFAULT NULL,
  `lin_via` varchar(1) DEFAULT NULL,
  `lin_num` int(11) DEFAULT NULL,
  `lin_fec1` date DEFAULT NULL,
  `lin_art` int(11) DEFAULT NULL,
  `lin_des` varchar(27) DEFAULT NULL,
  `lin_can` double DEFAULT NULL,
  `lin_can1` double DEFAULT NULL,
  `lin_ser` double DEFAULT NULL,
  `lin_env` varchar(2) DEFAULT NULL,
  `lin_alb` tinyint(1) DEFAULT NULL,
  `lin_win` varchar(12) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t72tras_tienda`;
CREATE TRIGGER `t72tras_tienda` BEFORE INSERT ON `t72tras` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t73alb (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t73alb` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_doc` int(11) NOT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_nom` varchar(25) DEFAULT NULL,
  `tpv_ref` varchar(25) DEFAULT NULL,
  `tpv_ser` tinyint(1) DEFAULT NULL,
  `tpv_ent` tinyint(1) DEFAULT NULL,
  `tpv_reg` varchar(1) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t73alb_tienda`;
CREATE TRIGGER `t73alb_tienda` BEFORE INSERT ON `t73alb` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t73albl (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t73albl` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_doc` int(11) NOT NULL,
  `tpv_num` int(11) NOT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_art` int(11) DEFAULT NULL,
  `tpv_des` varchar(27) DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_reg` varchar(1) DEFAULT NULL,
  `tpv_can1` double DEFAULT NULL,
  `tpv_pre1` double DEFAULT NULL,
  PRIMARY KEY (`tienda`, `any`, `tpv_doc`, `tpv_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t73albl_tienda`;
CREATE TRIGGER `t73albl_tienda` BEFORE INSERT ON `t73albl` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t73tras (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t73tras` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_doc` int(11) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_nom` varchar(25) DEFAULT NULL,
  `tpv_ref` varchar(25) DEFAULT NULL,
  `tpv_ser` tinyint(1) DEFAULT NULL,
  `tpv_ent` tinyint(1) DEFAULT NULL,
  `tpv_reg` varchar(1) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t73tras_tienda`;
CREATE TRIGGER `t73tras_tienda` BEFORE INSERT ON `t73tras` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t73trasl (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t73trasl` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_doc` int(11) DEFAULT NULL,
  `tpv_num` int(11) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_art` int(11) DEFAULT NULL,
  `tpv_des` varchar(27) DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_reg` varchar(1) DEFAULT NULL,
  `tpv_can1` double DEFAULT NULL,
  `tpv_pre1` double DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t73trasl_tienda`;
CREATE TRIGGER `t73trasl_tienda` BEFORE INSERT ON `t73trasl` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t80alm (de cada tienda)
CREATE TABLE IF NOT EXISTS `t80alm` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `tpv_art` int(11) NOT NULL,
  `tpv_des` varchar(25) DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  PRIMARY KEY (`tienda`, `tpv_art`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t80alm_tienda`;
CREATE TRIGGER `t80alm_tienda` BEFORE INSERT ON `t80alm` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t90menc (de cada tienda)
CREATE TABLE IF NOT EXISTS `t90menc` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_doc` int(11) DEFAULT NULL,
  `g_nom` varchar(40) DEFAULT NULL,
  `g_tex1` varchar(80) DEFAULT NULL,
  `g_tex2` varchar(80) DEFAULT NULL,
  `g_tex3` varchar(80) DEFAULT NULL,
  `g_tex4` varchar(80) DEFAULT NULL,
  `g_tex5` varchar(80) DEFAULT NULL,
  `g_tex6` varchar(80) DEFAULT NULL,
  `g_caj` int(11) DEFAULT NULL,
  `g_nomc` varchar(40) DEFAULT NULL,
  `g_fec` date DEFAULT NULL,
  `g_hor` time DEFAULT NULL,
  `g_cajc` int(11) DEFAULT NULL,
  `g_leido` tinyint(1) DEFAULT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t90menc_tienda`;
CREATE TRIGGER `t90menc_tienda` BEFORE INSERT ON `t90menc` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t90trasl (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `t90trasl` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `g_doc` int(11) DEFAULT NULL,
  `g_nom` varchar(30) DEFAULT NULL,
  `g_res` tinyint(1) DEFAULT NULL,
  `g_fec` date DEFAULT NULL,
  `g_caj` int(11) DEFAULT NULL,
  `g_nomj` varchar(20) DEFAULT NULL,
  `g_tip` int(11) DEFAULT NULL,
  `g_env` varchar(1) DEFAULT NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t90trasl_tienda`;
CREATE TRIGGER `t90trasl_tienda` BEFORE INSERT ON `t90trasl` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- tpw_term (de cada tienda)
CREATE TABLE IF NOT EXISTS `tpw_term` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `ter_cod` int(11) NOT NULL,
  `ter_nom` varchar(20) DEFAULT NULL,
  `ter_ser` smallint(6) DEFAULT NULL,
  `ter_cal` int(11) DEFAULT NULL,
  `ter_rcie` smallint(6) DEFAULT NULL,
  PRIMARY KEY (`tienda`, `ter_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `tpw_term_tienda`;
CREATE TRIGGER `tpw_term_tienda` BEFORE INSERT ON `tpw_term` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t44cre (de cada tienda)
CREATE TABLE IF NOT EXISTS `t44cre` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_numz` DOUBLE NULL,
  `g_doc` INT NULL,
  `g_fec` DATE NULL,
  `g_hor` VARCHAR(5) NULL,
  `g_cod` INT NULL,
  `g_des` VARCHAR(20) NULL,
  `g_nom` VARCHAR(30) NULL,
  `g_imp` DOUBLE NULL,
  `g_cli` INT NULL,
  `g_nomc` VARCHAR(30) NULL,
  `g_caj` INT NULL,
  `g_nomj` VARCHAR(20) NULL,
  `g_tip` INT NULL,
  `g_tot` DOUBLE NULL,
  `g_sal` DOUBLE NULL,
  `g_pag` VARCHAR(1) NULL,
  `g_any` VARCHAR(4) NULL,
  `g_tra` VARCHAR(1) NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t44cre_tienda`;
CREATE TRIGGER `t44cre_tienda` BEFORE INSERT ON `t44cre` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t52acc (de cada tienda)
CREATE TABLE IF NOT EXISTS `t52acc` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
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
  `em_din` DOUBLE NULL,
  `em_max` DOUBLE NULL,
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
  `em_mdes` DOUBLE NULL,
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
  `em_encc` TINYINT(1) NULL,
  `em_enco` TINYINT(1) NULL,
  `em_rfid` TINYINT(1) NULL,
  `em_tpvpc` VARCHAR(1) NULL,
  `em_pvp` TINYINT(1) NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t52acc_tienda`;
CREATE TRIGGER `t52acc_tienda` BEFORE INSERT ON `t52acc` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t61apc3 (de cada tienda)
CREATE TABLE IF NOT EXISTS `t61apc3` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `g_doc` INT NULL,
  `g_cod` INT NULL,
  `g_des` VARCHAR(27) NULL,
  `g_feci` DATE NULL,
  `g_fecf` DATE NULL,
  `g_t1` DOUBLE NULL,
  `g_t2` DOUBLE NULL,
  `g_est` VARCHAR(1) NULL,
  `g_sn` VARCHAR(1) NULL,
  `g_mt` VARCHAR(1) NULL,
  `g_z` VARCHAR(1) NULL,
  `g_fec` DATE NULL,
  `g_caj` INT NULL,
  `g_nomj` VARCHAR(20) NULL,
  `g_com` VARCHAR(40) NULL,
  `g_hor` VARCHAR(10) NULL,
  `g_ntem` DOUBLE NULL,
  `g_dep` INT NULL,
  `g_tra` INT NULL,
  `g_inci` INT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t61apc3_tienda`;
CREATE TRIGGER `t61apc3_tienda` BEFORE INSERT ON `t61apc3` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t70encl (de cada tienda)
CREATE TABLE IF NOT EXISTS `t70encl` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `tpv_cli` INT NULL,
  `tpv_tra` VARCHAR(1) NULL,
  `tpv_dia` INT NULL,
  `tpv_num` INT NULL,
  `tpv_art` INT NULL,
  `tpv_des` VARCHAR(30) NULL,
  `tpv_can` DOUBLE NULL,
  `tpv_pre` DOUBLE NULL,
  `tpv_imp` DOUBLE NULL,
  `tpv_tar` VARCHAR(10) NULL,
  `tpv_hor` VARCHAR(5) NULL,
  `tpv_ex` VARCHAR(1) NULL,
  `tpv_can1` DOUBLE NULL,
  `tpv_fec1` DATE NULL,
  `tpv_fec2` DATE NULL,
  `tpv_cai` INT NULL,
  `tpv_nom` VARCHAR(15) NULL,
  `tpv_fes` TINYINT(1) NULL,
  `tpv_tur` INT NULL,
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t70encl_tienda`;
CREATE TRIGGER `t70encl_tienda` BEFORE INSERT ON `t70encl` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- tpvtemp (de cada tienda y año)
CREATE TABLE IF NOT EXISTS `tpvtemp` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `any` smallint(6) NOT NULL DEFAULT 0,
  `tpv_z` INT NULL,
  `tpv_doc` INT NULL,
  `tpv_num` INT NULL,
  `tpv_ser` VARCHAR(10) NULL,
  `tpv_fec` DATE NULL,
  `tpv_art` INT NULL,
  `tpv_des` VARCHAR(30) NULL,
  `tpv_can` DOUBLE NULL,
  `tpv_pre` DOUBLE NULL,
  `tpv_imp` DOUBLE NULL,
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
  `tpv_any` VARCHAR(5) NULL,
  `tpv_des1` VARCHAR(15) NULL,
  `tpv_tar` VARCHAR(10) NULL,
  `tpv_can1` DOUBLE NULL,
  `tpv_pre1` DOUBLE NULL,
  `tpv_imp1` DOUBLE NULL,
  `tpv_reg` VARCHAR(1) NULL,
  `tpv_hor1` TIME NULL,
  `tpv_nom` VARCHAR(30) NULL,
  `tpv_des2` VARCHAR(80) NULL,
  `tpv_des3` VARCHAR(80) NULL,
  `tpv_des4` VARCHAR(80) NULL,
  `tpv_des5` VARCHAR(80) NULL,
  `tpv_des6` VARCHAR(80) NULL,
  `tpv_des7` VARCHAR(80) NULL,
  `tpv_des8` VARCHAR(80) NULL,
  `tpv_des9` VARCHAR(80) NULL,
  `tpv_plan` VARCHAR(1) NULL,
  `tpv_fecc` DATE NULL,
  `tpv_horc` VARCHAR(5) NULL,
  `tpv_fecm` DATE NULL,
  `tpv_horm` VARCHAR(5) NULL,
  `tpv_nomc` VARCHAR(25) NULL,
  `tpv_per` DOUBLE NULL,
  `tpv_tel` VARCHAR(12) NULL,
  KEY `tienda` (`tienda`, `any`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `tpvtemp_tienda`;
CREATE TRIGGER `tpvtemp_tienda` BEFORE INSERT ON `tpvtemp` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`), NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`);

-- t51emp (de cada tienda)
CREATE TABLE IF NOT EXISTS `t51emp` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `em_cod` INT NOT NULL, `em_nom` VARCHAR(35) NULL, `em_dni` VARCHAR(12) NULL, `em_fac` INT NULL, `em_term` VARCHAR(2) NULL,
  `em_tpv` INT NULL, `em_cta` INT NULL, `em_logo` VARCHAR(80) NULL,
  `em_cab1` VARCHAR(40) NULL, `em_cab2` VARCHAR(40) NULL, `em_cab3` VARCHAR(40) NULL, `em_cab4` VARCHAR(40) NULL,
  `em_lin1` VARCHAR(40) NULL, `em_lin2` VARCHAR(40) NULL, `em_lin3` VARCHAR(40) NULL,
  `em_imp` TINYINT(1) NULL, `em_exc` TINYINT(1) NULL, `em_exl` TINYINT(1) NULL, PRIMARY KEY (`em_cod`),
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t51emp_tienda`;
CREATE TRIGGER `t51emp_tienda` BEFORE INSERT ON `t51emp` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

-- t52alerg (de cada tienda)
CREATE TABLE IF NOT EXISTS `t52alerg` (
  `tienda` smallint(6) NOT NULL DEFAULT 0,
  `em_cod` INT NOT NULL, `tit1` VARCHAR(40) NULL, `tit2` VARCHAR(40) NULL, `des1` VARCHAR(255) NULL, `des2` VARCHAR(255) NULL, PRIMARY KEY (`em_cod`),
  KEY `tienda` (`tienda`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TRIGGER IF EXISTS `t52alerg_tienda`;
CREATE TRIGGER `t52alerg_tienda` BEFORE INSERT ON `t52alerg` FOR EACH ROW SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`);

