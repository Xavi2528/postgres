-- Estructura vacía de las tablas del TPV web (generada con inc/instalar/generar.php). La usa install.php.

CREATE TABLE IF NOT EXISTS `t11alerg` (
  `art_cod` INT NULL,
  `art_ale` INT NULL,
  KEY `k1` (`art_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t11art` (
  `art_cod` INT NOT NULL,
  `art_codp` INT NULL,
  `art_des` VARCHAR(30) NULL,
  `art_gru` INT NULL,
  `art_ven` INT NULL,
  `art_cai` INT NULL,
  `art_iva` SMALLINT NULL,
  `art_cos` DOUBLE NULL,
  `art_st` TINYINT(1) NULL,
  `art_min` INT NULL,
  `art_imag` VARCHAR(50) NULL,
  `art_col` VARCHAR(15) NULL,
  `art_pts` TINYINT(1) NULL,
  `art_pes` TINYINT(1) NULL,
  `art_conf` VARCHAR(5) NULL,
  `art_bar` VARCHAR(16) NULL,
  `art_dia` TINYINT(1) NULL,
  `art_imp` INT NULL,
  `art_tex` VARCHAR(50) NULL,
  `art_bmp` VARCHAR(50) NULL,
  `art_bmpe` TINYINT(1) NULL,
  `art_texe` TINYINT(1) NULL,
  `art_tie` TINYINT(1) NULL,
  `art_bl` INT NULL,
  `art_pesk` DOUBLE NULL,
  `art_ed` TINYINT(1) NULL,
  `art_e1` TINYINT(1) NULL,
  `art_e2` TINYINT(1) NULL,
  `art_e3` TINYINT(1) NULL,
  `art_e4` TINYINT(1) NULL,
  `art_e5` TINYINT(1) NULL,
  `art_e6` TINYINT(1) NULL,
  `art_e7` TINYINT(1) NULL,
  `art_ho` DOUBLE NULL,
  PRIMARY KEY (`art_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t11artb` (
  `art_cod` INT NULL,
  `art_codm` INT NULL,
  `art_des` VARCHAR(25) NULL,
  `art_can` DOUBLE NULL,
  `art_tar` INT NULL,
  KEY `k1` (`art_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t11artm` (
  `art_cod` INT NULL,
  `art_codm` INT NULL,
  `art_des` VARCHAR(25) NULL,
  `art_can` DOUBLE NULL,
  `art_tar` INT NULL,
  KEY `k1` (`art_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t11artn` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_cli` TINYINT(1) NULL,
  `g_tra` TINYINT(1) NULL,
  `g_num` DOUBLE NULL,
  `g_vis` TINYINT(1) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t11prom` (
  `art_doc` INT NULL,
  `art_nom` VARCHAR(30) NULL,
  `art_fec` DATE NULL,
  `art_fec1` DATE NULL,
  `art_cod` INT NULL,
  `art_cod1` INT NULL,
  `art_gru` INT NULL,
  `g_mhori` TIME NULL,
  `g_mhorf` TIME NULL,
  `g_thori` TIME NULL,
  `g_thorf` TIME NULL,
  `art_tar` INT NULL,
  `art_dto` DOUBLE NULL,
  KEY `k1` (`art_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t11tar` (
  `art_cod` INT NOT NULL,
  `art_tar` INT NOT NULL,
  `pv1` DOUBLE NULL,
  `pv1s` DOUBLE NULL,
  `dto1` DOUBLE NULL,
  PRIMARY KEY (`art_cod`, `art_tar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t12cli` (
  `cli_cod` INT NOT NULL,
  `cli_nom` VARCHAR(30) NULL,
  `cli_dom` VARCHAR(30) NULL,
  `cli_cpo` VARCHAR(5) NULL,
  `cli_pob` VARCHAR(30) NULL,
  `cli_pro` VARCHAR(20) NULL,
  `cli_nom1` VARCHAR(30) NULL,
  `cli_dni` VARCHAR(12) NULL,
  `cli_alta` DATE NULL,
  `cli_fecs` DATE NULL,
  `cli_te1` VARCHAR(12) NULL,
  `cli_te2` VARCHAR(12) NULL,
  `cli_te3` VARCHAR(12) NULL,
  `cli_per` INT NULL,
  `cli_max` DOUBLE NULL,
  `cli_dto` DOUBLE NULL,
  `cli_ban` INT NULL,
  `cli_prom` INT NULL,
  `cli_des1` VARCHAR(10) NULL,
  `cli_des2` VARCHAR(10) NULL,
  `cli_des3` VARCHAR(10) NULL,
  `cli_ser` VARCHAR(1) NULL,
  `cli_pvp` TINYINT(1) NULL,
  `cli_va1` DATE NULL,
  `cli_va2` DATE NULL,
  `cli_fecb` DATE NULL,
  `cli_rdif` VARCHAR(20) NULL,
  `cli_tarf` INT NULL,
  `cli_mail` VARCHAR(50) NULL,
  PRIMARY KEY (`cli_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t13hue` (
  `g_cod` INT NOT NULL,
  `g_hue1` VARCHAR(255) NULL,
  `g_hue2` VARCHAR(255) NULL,
  `g_hue3` VARCHAR(255) NULL,
  `g_hue4` VARCHAR(255) NULL,
  `g_hue5` VARCHAR(255) NULL,
  `g_hue6` VARCHAR(255) NULL,
  `g_hue7` VARCHAR(255) NULL,
  `g_hue8` VARCHAR(255) NULL,
  `g_hue9` VARCHAR(255) NULL,
  `g_hue10` VARCHAR(255) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t13tra` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_bmp` VARCHAR(50) NULL,
  `g_dom` VARCHAR(35) NULL,
  `g_pob` VARCHAR(25) NULL,
  `g_te1` VARCHAR(12) NULL,
  `g_te2` VARCHAR(12) NULL,
  `g_dni` VARCHAR(12) NULL,
  `g_cat` VARCHAR(35) NULL,
  `g_acc` VARCHAR(40) NULL,
  `g_cla` VARCHAR(10) NULL,
  `g_act` TINYINT(1) NULL,
  `g_men` VARCHAR(1) NULL,
  `g_tra` INT NULL,
  `g_fec` DATE NULL,
  `g_hore` TIME NULL,
  `g_tpv` TINYINT(1) NULL,
  `g_tie` TINYINT(1) NULL,
  `g_caj` TINYINT(1) NULL,
  `g_alta` DATE NULL,
  `g_baja` DATE NULL,
  `cli_va1` DATE NULL,
  `cli_va2` DATE NULL,
  `g_mail1` VARCHAR(50) NULL,
  `g_smtp1` VARCHAR(50) NULL,
  `g_cta1` VARCHAR(50) NULL,
  `g_pw1` VARCHAR(50) NULL,
  `g_au1` TINYINT(1) NULL,
  `g_pop` VARCHAR(50) NULL,
  `g_ten` INT NULL,
  `g_nom` VARCHAR(30) NULL,
  `g_cc` VARCHAR(50) NULL,
  `g_cc1` VARCHAR(50) NULL,
  `g_jore1` TIME NULL,
  `g_jors1` TIME NULL,
  `g_jore2` TIME NULL,
  `g_jors2` TIME NULL,
  `g_jore3` TIME NULL,
  `g_jors3` TIME NULL,
  `g_jore4` TIME NULL,
  `g_jors4` TIME NULL,
  `g_jore5` TIME NULL,
  `g_jors5` TIME NULL,
  `g_jore6` TIME NULL,
  `g_jors6` TIME NULL,
  `g_jore7` TIME NULL,
  `g_jors7` TIME NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t14iva` (
  `g_cod` SMALLINT NOT NULL,
  `tpci` DOUBLE NULL,
  `g_cv` VARCHAR(9) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t15conf` (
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
  KEY `k1` (`tpv_tip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t21cab` (
  `tpv_z` INT NOT NULL,
  `tpv_doc` INT NOT NULL,
  `tpv_fec` DATE NULL,
  `tpv_ser` VARCHAR(1) NULL,
  `tpv_cai` INT NULL,
  `tpv_nom` VARCHAR(20) NULL,
  `tpv_cli` INT NULL,
  `tpv_hor` VARCHAR(5) NULL,
  `tpv_tot` DOUBLE NULL,
  `tpv_efe` DOUBLE NULL,
  `tpv_can` DOUBLE NULL,
  `tpv_mon` VARCHAR(6) NULL,
  `tpv_tmon` DOUBLE NULL,
  `tpv_cob` INT NULL,
  `tpv_ten` VARCHAR(1) NULL,
  `tpv_win` VARCHAR(12) NULL,
  `tpv_mes` INT NULL,
  `tpv_tur` INT NULL,
  `tpv_tra` VARCHAR(1) NULL,
  PRIMARY KEY (`tpv_z`, `tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t21lin` (
  `tpv_z` INT NOT NULL,
  `tpv_doc` INT NOT NULL,
  `tpv_num` INT NOT NULL,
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
  PRIMARY KEY (`tpv_z`, `tpv_doc`, `tpv_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t22pcab` (
  `tpv_z` INT NOT NULL,
  `tpv_doc` INT NOT NULL,
  `tpv_fec` DATE NULL,
  `tpv_ser` VARCHAR(1) NULL,
  `tpv_cai` INT NULL,
  `tpv_nom` VARCHAR(20) NULL,
  `tpv_cli` INT NULL,
  `tpv_hor` VARCHAR(5) NULL,
  `tpv_tot` DOUBLE NULL,
  `tpv_efe` DOUBLE NULL,
  `tpv_can` DOUBLE NULL,
  `tpv_mon` VARCHAR(6) NULL,
  `tpv_tmon` DOUBLE NULL,
  `tpv_cob` INT NULL,
  `tpv_ten` VARCHAR(1) NULL,
  `tpv_win` VARCHAR(12) NULL,
  `tpv_mes` INT NULL,
  `tpv_tur` INT NULL,
  `tpv_tra` VARCHAR(1) NULL,
  PRIMARY KEY (`tpv_z`, `tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t22plin` (
  `tpv_z` INT NOT NULL,
  `tpv_doc` INT NOT NULL,
  `tpv_num` INT NOT NULL,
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
  PRIMARY KEY (`tpv_z`, `tpv_doc`, `tpv_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t23sal` (
  `num_z` DOUBLE NULL,
  `num_fec` DATE NULL,
  `num_hor` VARCHAR(5) NULL,
  `num_cai` INT NULL,
  `num_ape` INT NULL,
  `tot_cai` DOUBLE NULL,
  `num_tic` DOUBLE NULL,
  `num_pend` DOUBLE NULL,
  `tic_tot` DOUBLE NULL,
  `tic_zant` DOUBLE NULL,
  `tic_cre` DOUBLE NULL,
  `tic_sal` DOUBLE NULL,
  `tot_sal` DOUBLE NULL,
  `tic_can` DOUBLE NULL,
  `tic_cua` DOUBLE NULL,
  `tic_canc` INT NULL,
  `tic_efe` DOUBLE NULL,
  num_cal INT NULL,
  KEY `k1` (`num_z`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t24cie` (
  `num_z` DOUBLE NOT NULL,
  `num_fec` DATE NULL,
  `num_hor` VARCHAR(5) NULL,
  `num_cai` INT NULL,
  `num_ape` INT NULL,
  `tot_cai` DOUBLE NULL,
  `num_tic` DOUBLE NULL,
  `num_pend` DOUBLE NULL,
  `tic_tot` DOUBLE NULL,
  `tic_zant` DOUBLE NULL,
  `tic_cre` DOUBLE NULL,
  `tic_sal` DOUBLE NULL,
  `tot_sal` DOUBLE NULL,
  `tic_can` DOUBLE NULL,
  `tic_cua` DOUBLE NULL,
  `tic_canc` INT NULL,
  `tic_por` DOUBLE NULL,
  `em_01` DOUBLE NULL,
  `em_02` DOUBLE NULL,
  `em_05` DOUBLE NULL,
  `em_10` DOUBLE NULL,
  `em_20` DOUBLE NULL,
  `em_50` DOUBLE NULL,
  `em_e1` DOUBLE NULL,
  `em_e2` DOUBLE NULL,
  `em_e5` DOUBLE NULL,
  `em_e10` DOUBLE NULL,
  `em_e20` DOUBLE NULL,
  `em_e50` DOUBLE NULL,
  `em_e100` DOUBLE NULL,
  `em_e200` DOUBLE NULL,
  `em_01c` DOUBLE NULL,
  `em_02c` DOUBLE NULL,
  `em_05c` DOUBLE NULL,
  `em_10c` DOUBLE NULL,
  `em_20c` DOUBLE NULL,
  `em_50c` DOUBLE NULL,
  `em_e1c` DOUBLE NULL,
  `em_e2c` DOUBLE NULL,
  `em_e5c` DOUBLE NULL,
  `em_e10c` DOUBLE NULL,
  `em_e20c` DOUBLE NULL,
  `em_e50c` DOUBLE NULL,
  `em_e100c` DOUBLE NULL,
  `em_e200c` DOUBLE NULL,
  `tic_cua1` DOUBLE NULL,
  `tic_des` VARCHAR(80) NULL,
  `tic_opt` INT NULL,
  `tic_impt` DOUBLE NULL,
  `tic_dest` DOUBLE NULL,
  `tic_tarj` DOUBLE NULL,
  `tic_efe` DOUBLE NULL,
  num_cal INT NULL,
  PRIMARY KEY (`num_z`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t31ven` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t32cai` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_iva` INT NULL,
  `g_cv` VARCHAR(9) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t33pan` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_bmp` VARCHAR(50) NULL,
  `g_pos` INT NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t34mes` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_imp` TINYINT(1) NULL,
  `g_col` VARCHAR(15) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t41tip` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(20) NULL,
  `g_tip` INT NULL,
  `g_cob` TINYINT(1) NULL,
  `g_sal` TINYINT(1) NULL,
  `g_cobt` TINYINT(1) NULL,
  `g_bmp` VARCHAR(50) NULL,
  `g_cli` TINYINT(1) NULL,
  `g_val` TINYINT(1) NULL,
  `g_enc` TINYINT(1) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t42mov` (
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
  KEY `k1` (`g_numz`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t43tex` (
  `g_pant` INT NULL,
  `g_pos` INT NULL,
  `g_cod` INT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_bmp` VARCHAR(50) NULL,
  `g_prov` INT NULL,
  KEY `k1` (`g_pant`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t43texn` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(35) NULL,
  `g_bmp` VARCHAR(50) NULL,
  `g_prov` INT NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t44cre` (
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
  KEY `k1` (`g_numz`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t49turno` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_hori` TIME NULL,
  `g_horf` TIME NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t52acc` (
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
  KEY `k1` (`em_dir`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t60pres` (
  `g_cod` INT NULL,
  `g_fec` DATE NULL,
  `g_hore` TIME NULL,
  `g_hors` TIME NULL,
  `g_des` VARCHAR(25) NULL,
  `g_act` TINYINT(1) NULL,
  KEY `k1` (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t61apc3` (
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
  KEY `k1` (`g_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t70encl` (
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
  KEY `k1` (`tpv_cli`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t71enc` (
  `tpv_doc` INT NOT NULL,
  `tpv_cli` INT NULL,
  `tpv_fec` DATE NULL,
  `tpv_cai` INT NULL,
  `tpv_nom` VARCHAR(15) NULL,
  `tpv_nomc` VARCHAR(25) NULL,
  `tpv_tot` DOUBLE NULL,
  `tpv_efe` DOUBLE NULL,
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
  `tpv_per` DOUBLE NULL,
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
  PRIMARY KEY (`tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t71encl` (
  `tpv_doc` INT NOT NULL,
  `tpv_num` INT NOT NULL,
  `tpv_fec` DATE NULL,
  `tpv_art` INT NULL,
  `tpv_des` VARCHAR(30) NULL,
  `tpv_can` DOUBLE NULL,
  `tpv_pre` DOUBLE NULL,
  `tpv_imp` DOUBLE NULL,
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
  PRIMARY KEY (`tpv_doc`, `tpv_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t72ped` (
  `lin_fec` DATE NOT NULL,
  `lin_via` VARCHAR(1) NOT NULL,
  `lin_num` INT NOT NULL,
  `lin_fec1` DATE NULL,
  `lin_art` INT NULL,
  `lin_des` VARCHAR(27) NULL,
  `lin_can` DOUBLE NULL,
  `lin_can1` DOUBLE NULL,
  `lin_ser` DOUBLE NULL,
  `lin_env` VARCHAR(2) NULL,
  `lin_alb` TINYINT(1) NULL,
  `lin_win` VARCHAR(12) NULL,
  `lin_fecc` DATE NULL,
  `lin_horc` VARCHAR(5) NULL,
  `lin_fecm` DATE NULL,
  `lin_horm` VARCHAR(5) NULL,
  PRIMARY KEY (`lin_fec`, `lin_via`, `lin_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t73alb` (
  `tpv_doc` INT NOT NULL,
  `tpv_cli` INT NULL,
  `tpv_fec` DATE NULL,
  `tpv_nom` VARCHAR(25) NULL,
  `tpv_ref` VARCHAR(25) NULL,
  `tpv_ser` TINYINT(1) NULL,
  `tpv_ent` TINYINT(1) NULL,
  `tpv_reg` VARCHAR(1) NULL,
  PRIMARY KEY (`tpv_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t73albl` (
  `tpv_doc` INT NOT NULL,
  `tpv_num` INT NOT NULL,
  `tpv_fec` DATE NULL,
  `tpv_cli` INT NULL,
  `tpv_art` INT NULL,
  `tpv_des` VARCHAR(27) NULL,
  `tpv_can` DOUBLE NULL,
  `tpv_reg` VARCHAR(1) NULL,
  `tpv_can1` DOUBLE NULL,
  `tpv_pre1` DOUBLE NULL,
  PRIMARY KEY (`tpv_doc`, `tpv_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t80alm` (
  `tpv_art` INT NOT NULL,
  `tpv_des` VARCHAR(25) NULL,
  `tpv_can` DOUBLE NULL,
  PRIMARY KEY (`tpv_art`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t90menc` (
  `g_doc` INT NOT NULL,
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
  PRIMARY KEY (`g_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tpvtemp` (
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
  KEY `k1` (`tpv_z`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t51emp` (
  `em_cod` INT NOT NULL, `em_nom` VARCHAR(35) NULL, `em_dni` VARCHAR(12) NULL, `em_fac` INT NULL, `em_term` VARCHAR(2) NULL,
  `em_tpv` INT NULL, `em_cta` INT NULL, `em_logo` VARCHAR(80) NULL,
  `em_cab1` VARCHAR(40) NULL, `em_cab2` VARCHAR(40) NULL, `em_cab3` VARCHAR(40) NULL, `em_cab4` VARCHAR(40) NULL,
  `em_lin1` VARCHAR(40) NULL, `em_lin2` VARCHAR(40) NULL, `em_lin3` VARCHAR(40) NULL,
  `em_imp` TINYINT(1) NULL, `em_exc` TINYINT(1) NULL, `em_exl` TINYINT(1) NULL, PRIMARY KEY (`em_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `t52alerg` (
  `em_cod` INT NOT NULL, `tit1` VARCHAR(40) NULL, `tit2` VARCHAR(40) NULL, `des1` VARCHAR(255) NULL, `des2` VARCHAR(255) NULL, PRIMARY KEY (`em_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tpw_term` (
  `ter_cod` INT NOT NULL PRIMARY KEY, `ter_nom` VARCHAR(20) NULL, `ter_ser` SMALLINT NULL, `ter_cal` INT NULL, `ter_rcie` SMALLINT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
