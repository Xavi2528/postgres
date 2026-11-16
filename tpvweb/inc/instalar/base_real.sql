-- Estructura real (solo estructura) de la base del TPV en el servidor de xavi (phpMyAdmin, MariaDB 10.4, 15/11/2026).
-- inc/instalar/generar.php la toma como base y le añade las tablas que faltan.

CREATE TABLE `mail` (
  `g_cod` int(11) DEFAULT NULL,
  `g_tra` int(11) DEFAULT NULL,
  `g_rem` varchar(80) DEFAULT NULL,
  `g_fec` date DEFAULT NULL,
  `g_hor` time DEFAULT NULL,
  `g_des` varchar(80) DEFAULT NULL,
  `g_er` varchar(1) DEFAULT NULL,
  `g_tex` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t11alerg` (
  `art_cod` int(11) NOT NULL,
  `art_ale` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t11art` (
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
  `art_pesk` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t11artb` (
  `art_cod` int(11) DEFAULT NULL,
  `art_codm` int(11) DEFAULT NULL,
  `art_des` varchar(25) DEFAULT NULL,
  `art_can` double DEFAULT NULL,
  `art_tar` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t11artm` (
  `art_cod` int(11) DEFAULT NULL,
  `art_codm` int(11) DEFAULT NULL,
  `art_des` varchar(25) DEFAULT NULL,
  `art_can` double DEFAULT NULL,
  `art_tar` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t11artn` (
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_cli` tinyint(1) DEFAULT NULL,
  `g_tra` tinyint(1) DEFAULT NULL,
  `g_num` double DEFAULT NULL,
  `g_vis` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t11prom` (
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
  `art_dto` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t11tar` (
  `art_cod` int(11) NOT NULL,
  `art_tar` int(11) NOT NULL,
  `pv1` double DEFAULT NULL,
  `pv1s` double DEFAULT NULL,
  `dto1` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t11tarpda` (
  `g_cod` int(11) NOT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_cli` tinyint(1) DEFAULT NULL,
  `g_tra` tinyint(1) DEFAULT NULL,
  `g_num` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t12cli` (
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
  `cli_mail` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t12tras` (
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
  `cli_mail` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t13hue` (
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
  `g_hue10` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t13tra` (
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
  `g_cc1` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t14iva` (
  `g_cod` smallint(6) DEFAULT NULL,
  `tpci` double DEFAULT NULL,
  `g_cv` varchar(9) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t15conf` (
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
  `tpv_pda2` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t21cab` (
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
  `tpv_tra` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t21lin` (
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
  `tpv_tra` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t21tras` (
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
  `tpv_tra` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t21trasl` (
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
  `tpv_tra` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t22cob` (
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
  `tpv_tra` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t22pcab` (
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
  `tpv_tra` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t22plin` (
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
  `tpv_des5` varchar(80) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t23sal` (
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
  `num_cal` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t24cie` (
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
  `tic_efe` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t24tras` (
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
  `tic_efe` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t31ven` (
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t32cai` (
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_iva` int(11) DEFAULT NULL,
  `g_cv` varchar(9) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t33pan` (
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_bmp` varchar(50) DEFAULT NULL,
  `g_pos` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t33panpda` (
  `g_cod` int(11) NOT NULL,
  `g_des` varchar(15) DEFAULT NULL,
  `g_des1` varchar(15) DEFAULT NULL,
  `g_bmp` varchar(50) DEFAULT NULL,
  `g_pos` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t34mes` (
  `g_cod` int(11) NOT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_imp` tinyint(1) DEFAULT NULL,
  `g_col` varchar(15) DEFAULT NULL,
  `g_oc` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t41tip` (
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(20) DEFAULT NULL,
  `g_tip` int(11) DEFAULT NULL,
  `g_cob` tinyint(1) DEFAULT NULL,
  `g_sal` tinyint(1) DEFAULT NULL,
  `g_cobt` tinyint(1) DEFAULT NULL,
  `g_bmp` varchar(50) DEFAULT NULL,
  `g_cli` tinyint(1) DEFAULT NULL,
  `g_val` tinyint(1) DEFAULT NULL,
  `g_enc` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t42mov` (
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
  `g_tra` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t42tras` (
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
  `g_tra` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t43tex` (
  `g_pant` int(11) NOT NULL,
  `g_pos` int(11) NOT NULL,
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_bmp` varchar(50) DEFAULT NULL,
  `g_prov` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t43texn` (
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(35) DEFAULT NULL,
  `g_bmp` varchar(50) DEFAULT NULL,
  `g_prov` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t44tras` (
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
  `g_tra` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t49turno` (
  `g_cod` int(11) DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_hori` time DEFAULT NULL,
  `g_horf` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t60pres` (
  `g_cod` int(11) NOT NULL,
  `g_fec` date NOT NULL,
  `g_hore` time NOT NULL,
  `g_hors` time DEFAULT NULL,
  `g_des` varchar(25) DEFAULT NULL,
  `g_act` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t71enc` (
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
  `tpv_des12` varchar(36) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t71encl` (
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
  `tpv_tra` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t71tras` (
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
  `tpv_horm` varchar(5) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t71trasl` (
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
  `tpv_horm` varchar(5) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t72ped` (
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
  `lin_win` varchar(12) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t72tras` (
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
  `lin_win` varchar(12) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t73alb` (
  `tpv_doc` int(11) NOT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_nom` varchar(25) DEFAULT NULL,
  `tpv_ref` varchar(25) DEFAULT NULL,
  `tpv_ser` tinyint(1) DEFAULT NULL,
  `tpv_ent` tinyint(1) DEFAULT NULL,
  `tpv_reg` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t73albl` (
  `tpv_doc` int(11) NOT NULL,
  `tpv_num` int(11) NOT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_art` int(11) DEFAULT NULL,
  `tpv_des` varchar(27) DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_reg` varchar(1) DEFAULT NULL,
  `tpv_can1` double DEFAULT NULL,
  `tpv_pre1` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t73tras` (
  `tpv_doc` int(11) DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_nom` varchar(25) DEFAULT NULL,
  `tpv_ref` varchar(25) DEFAULT NULL,
  `tpv_ser` tinyint(1) DEFAULT NULL,
  `tpv_ent` tinyint(1) DEFAULT NULL,
  `tpv_reg` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t73trasl` (
  `tpv_doc` int(11) DEFAULT NULL,
  `tpv_num` int(11) DEFAULT NULL,
  `tpv_fec` date DEFAULT NULL,
  `tpv_cli` int(11) DEFAULT NULL,
  `tpv_art` int(11) DEFAULT NULL,
  `tpv_des` varchar(27) DEFAULT NULL,
  `tpv_can` double DEFAULT NULL,
  `tpv_reg` varchar(1) DEFAULT NULL,
  `tpv_can1` double DEFAULT NULL,
  `tpv_pre1` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t80alm` (
  `tpv_art` int(11) NOT NULL,
  `tpv_des` varchar(25) DEFAULT NULL,
  `tpv_can` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t90menc` (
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
  `g_leido` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `t90trasl` (
  `g_doc` int(11) DEFAULT NULL,
  `g_nom` varchar(30) DEFAULT NULL,
  `g_res` tinyint(1) DEFAULT NULL,
  `g_fec` date DEFAULT NULL,
  `g_caj` int(11) DEFAULT NULL,
  `g_nomj` varchar(20) DEFAULT NULL,
  `g_tip` int(11) DEFAULT NULL,
  `g_env` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tpw_term` (
  `ter_cod` int(11) NOT NULL,
  `ter_nom` varchar(20) DEFAULT NULL,
  `ter_ser` smallint(6) DEFAULT NULL,
  `ter_cal` int(11) DEFAULT NULL,
  `ter_rcie` smallint(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `t11alerg`
  ADD PRIMARY KEY (`art_cod`,`art_ale`);

ALTER TABLE `t11art`
  ADD PRIMARY KEY (`art_cod`);

ALTER TABLE `t11prom`
  ADD PRIMARY KEY (`art_doc`);

ALTER TABLE `t11tar`
  ADD PRIMARY KEY (`art_cod`,`art_tar`);

ALTER TABLE `t11tarpda`
  ADD PRIMARY KEY (`g_cod`);

ALTER TABLE `t12cli`
  ADD PRIMARY KEY (`cli_cod`);

ALTER TABLE `t13tra`
  ADD PRIMARY KEY (`g_cod`);

ALTER TABLE `t15conf`
  ADD PRIMARY KEY (`tpv_tip`,`tpv_cai`,`tpv_nump`,`tpv_pos`);

ALTER TABLE `t21cab`
  ADD PRIMARY KEY (`tpv_z`,`tpv_doc`);

ALTER TABLE `t21lin`
  ADD PRIMARY KEY (`tpv_z`,`tpv_doc`,`tpv_num`);

ALTER TABLE `t22cob`
  ADD PRIMARY KEY (`tpv_z`,`tpv_doc`);

ALTER TABLE `t22pcab`
  ADD PRIMARY KEY (`tpv_z`,`tpv_doc`);

ALTER TABLE `t22plin`
  ADD PRIMARY KEY (`tpv_z`,`tpv_doc`,`tpv_num`);

ALTER TABLE `t24cie`
  ADD PRIMARY KEY (`num_z`);

ALTER TABLE `t33panpda`
  ADD PRIMARY KEY (`g_cod`);

ALTER TABLE `t34mes`
  ADD PRIMARY KEY (`g_cod`);

ALTER TABLE `t43tex`
  ADD PRIMARY KEY (`g_pant`,`g_pos`);

ALTER TABLE `t60pres`
  ADD PRIMARY KEY (`g_cod`,`g_fec`,`g_hore`);

ALTER TABLE `t71enc`
  ADD PRIMARY KEY (`tpv_doc`);

ALTER TABLE `t71encl`
  ADD PRIMARY KEY (`tpv_doc`,`tpv_num`);

ALTER TABLE `t72ped`
  ADD PRIMARY KEY (`lin_fec`,`lin_via`,`lin_num`);

ALTER TABLE `t73alb`
  ADD PRIMARY KEY (`tpv_doc`);

ALTER TABLE `t73albl`
  ADD PRIMARY KEY (`tpv_doc`,`tpv_num`);

ALTER TABLE `t80alm`
  ADD PRIMARY KEY (`tpv_art`);

ALTER TABLE `tpw_term`
  ADD PRIMARY KEY (`ter_cod`);
