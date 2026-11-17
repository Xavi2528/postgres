-- Generado por paradox2mariadb.ps1 el 17/11/2026 02:10 desde C:\facwin\1

-- FACREC (11160 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `facrec` (
  `alb_clavef` VARCHAR(12) NOT NULL,
  `alb_any` INT NOT NULL,
  `alb_num` INT NOT NULL,
  `alb_clave` VARCHAR(12) NULL,
  `alb_cli` INT NULL,
  `alb_fec` DATE NULL,
  `alb_fecf` DATE NULL,
  `alb_pts` DECIMAL(15,2) NULL,
  `alb_fact` INT NULL,
  `alb_serie` VARCHAR(1) NULL,
  `alb_rem` INT NULL,
  `alb_ptsf` DECIMAL(15,2) NULL,
  `alb_est` VARCHAR(1) NULL,
  `alb_cont` VARCHAR(1) NULL,
  `alb_cta` VARCHAR(10) NULL,
  `alb_ctab` VARCHAR(10) NULL,
  `alb_facp` VARCHAR(12) NULL,
  `alb_anyt` INT NULL,
  `alb_fecn` DATE NULL,
  `alb_hor` VARCHAR(8) NULL,
  PRIMARY KEY (`alb_clavef`, `alb_any`, `alb_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- FACREM (27897 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `facrem` (
  `alb_clavef` VARCHAR(12) NOT NULL,
  `alb_any` INT NOT NULL,
  `alb_num` INT NOT NULL,
  `alb_clave` VARCHAR(12) NULL,
  `alb_cli` INT NULL,
  `alb_fec` DATE NULL,
  `alb_fecf` DATE NULL,
  `alb_pts` DECIMAL(15,2) NULL,
  `alb_fact` INT NULL,
  `alb_serie` VARCHAR(1) NULL,
  `alb_rem` INT NULL,
  `alb_ptsf` DECIMAL(15,2) NULL,
  `alb_est` VARCHAR(1) NULL,
  `alb_cont` VARCHAR(1) NULL,
  `alb_cta` VARCHAR(10) NULL,
  `alb_ctab` VARCHAR(10) NULL,
  `alb_facp` VARCHAR(12) NULL,
  `alb_anyt` INT NULL,
  `alb_fecn` DATE NULL,
  `alb_hor` VARCHAR(8) NULL,
  PRIMARY KEY (`alb_clavef`, `alb_any`, `alb_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- LOTES (20480 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `lotes` (
  `lin_any` VARCHAR(4) NOT NULL,
  `lin_clave` VARCHAR(12) NOT NULL,
  `lin_num` INT NOT NULL,
  `lin_nl` INT NULL,
  `lin_art` INT NULL,
  `lin_des` VARCHAR(35) NULL,
  `lin_uni` DECIMAL(15,4) NULL,
  `lin_env` DECIMAL(15,2) NULL,
  `lin_can` DECIMAL(15,4) NULL,
  `lin_fec` DATE NULL,
  `lin_ver` VARCHAR(10) NULL,
  `lin_lot` VARCHAR(35) NULL,
  `lin_tem` DECIMAL(15,2) NULL,
  `lin_clave1` VARCHAR(10) NULL,
  `lin_dest` VARCHAR(12) NULL,
  `lin_est` INT NULL,
  `lin_com` VARCHAR(80) NULL,
  PRIMARY KEY (`lin_any`, `lin_clave`, `lin_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ALBPLANC (157 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `albplanc` (
  `alb_clave` VARCHAR(12) NOT NULL,
  `alb_num` INT NULL,
  `alb_serie` VARCHAR(1) NULL,
  `alb_cli` INT NULL,
  `alb_fec` DATE NULL,
  `alb_pts` DECIMAL(15,2) NULL,
  `alb_mon` INT NULL,
  `alb_tip` VARCHAR(1) NULL,
  `alb_via` VARCHAR(1) NULL,
  `alb_ref` VARCHAR(40) NULL,
  `alb_abo` DATE NULL,
  `alb_rep` INT NULL,
  `alb_com` INT NULL,
  `alb_cdt` DECIMAL(15,4) NULL,
  `alb_ruta` INT NULL,
  `alb_veh` VARCHAR(12) NULL,
  `alb_pago` INT NULL,
  `alb_dto` DECIMAL(15,4) NULL,
  `alb_fact` VARCHAR(12) NULL,
  `alb_bru1` DECIMAL(15,6) NULL,
  `alb_bru2` DECIMAL(15,6) NULL,
  `alb_bru3` DECIMAL(15,2) NULL,
  `alb_bim1` DECIMAL(15,2) NULL,
  `alb_bim2` DECIMAL(15,2) NULL,
  `alb_bim3` DECIMAL(15,2) NULL,
  `alb_iva1` DECIMAL(15,2) NULL,
  `alb_iva2` DECIMAL(15,2) NULL,
  `alb_iva3` DECIMAL(15,2) NULL,
  `alb_req1` DECIMAL(15,2) NULL,
  `alb_req2` DECIMAL(15,2) NULL,
  `alb_req3` DECIMAL(15,2) NULL,
  `alb_des` DECIMAL(15,2) NULL,
  `alb_tiva1` DECIMAL(15,2) NULL,
  `alb_tiva2` DECIMAL(15,2) NULL,
  `alb_tiva3` DECIMAL(15,2) NULL,
  `alb_treq1` DECIMAL(15,2) NULL,
  `alb_treq2` DECIMAL(15,2) NULL,
  `alb_treq3` DECIMAL(15,2) NULL,
  `alb_blan` INT NULL,
  `alb_pts2` DECIMAL(15,2) NULL,
  `alb_st` VARCHAR(1) NULL,
  `alb_des2` DECIMAL(15,2) NULL,
  `alb_bru12` DECIMAL(15,2) NULL,
  `alb_cont` VARCHAR(1) NULL,
  `alb_pag` TINYINT(1) NULL,
  `alb_re` TINYINT(1) NULL,
  `alb_cta` VARCHAR(10) NULL,
  `alb_fecf` DATE NULL,
  `alb_cen` INT NULL,
  PRIMARY KEY (`alb_clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ALBPLANL (1718 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `albplanl` (
  `lin_clave` VARCHAR(12) NOT NULL,
  `lin_num` INT NOT NULL,
  `lin_serie` VARCHAR(1) NULL,
  `lin_doc` INT NULL,
  `lin_art` INT NULL,
  `lin_des` VARCHAR(35) NULL,
  `lin_can` DECIMAL(15,4) NULL,
  `lin_can1` DECIMAL(15,4) NULL,
  `lin_can2` DECIMAL(15,4) NULL,
  `lin_dev` DECIMAL(15,4) NULL,
  `lin_dev1` DECIMAL(15,4) NULL,
  `lin_dev2` DECIMAL(15,4) NULL,
  `lin_pre` DECIMAL(15,4) NULL,
  `lin_iva` DECIMAL(15,2) NULL,
  `lin_dto` DECIMAL(15,4) NULL,
  `lin_imp` DECIMAL(15,2) NULL,
  `lin_tex` INT NULL,
  `lin_fec` DATE NULL,
  `lin_cli` INT NULL,
  `lin_gru1` INT NULL,
  `lin_via` VARCHAR(1) NULL,
  `lin_rut` INT NULL,
  `lin_abo` DATE NULL,
  `lin_artp` INT NULL,
  `lin_alm` INT NULL,
  `lin_car` VARCHAR(1) NULL,
  `lin_env` VARCHAR(1) NULL,
  `lin_enc` VARCHAR(1) NULL,
  `lin_imp1` DECIMAL(15,2) NULL,
  `lin_imp2` DECIMAL(15,2) NULL,
  `lin_veh` VARCHAR(12) NULL,
  `lin_fab` VARCHAR(1) NULL,
  `lin_st` TINYINT(1) NULL,
  `lin_en1` DECIMAL(15,2) NULL,
  `lin_uni` DECIMAL(15,4) NULL,
  `lin_uni1` DECIMAL(15,4) NULL,
  `lin_uni2` DECIMAL(15,4) NULL,
  `lin_numc` INT NULL,
  `lin_cfab` INT NULL,
  `lin_mod` INT NULL,
  `lin_lot` VARCHAR(25) NULL,
  PRIMARY KEY (`lin_clave`, `lin_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ARTST (2208 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `artst` (
  `art_cod` INT NOT NULL,
  `art_alm` INT NOT NULL,
  `art_lot` VARCHAR(25) NOT NULL,
  `art_st` DECIMAL(15,4) NULL,
  `art_mov` DECIMAL(15,2) NULL,
  `art_fec` DATE NULL,
  `art_cad` DATE NULL,
  PRIMARY KEY (`art_cod`, `art_alm`, `art_lot`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- FORCAB (222 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `forcab` (
  `for_cod` DECIMAL(15,2) NOT NULL,
  `for_des` VARCHAR(40) NULL,
  `for_fec` DATE NULL,
  `for_gru` INT NULL,
  `for_canf` DECIMAL(15,4) NULL,
  `for_tcan` DECIMAL(15,6) NULL,
  `for_tot1` DECIMAL(15,2) NULL,
  `for_tot2` DECIMAL(15,2) NULL,
  `for_tot3` DECIMAL(15,2) NULL,
  `for_pts` DECIMAL(15,2) NULL,
  `for_por1` DECIMAL(15,2) NULL,
  `for_por2` DECIMAL(15,2) NULL,
  `for_por3` DECIMAL(15,2) NULL,
  `for_tex1` VARCHAR(50) NULL,
  `for_tex2` VARCHAR(50) NULL,
  `for_tex3` VARCHAR(50) NULL,
  `for_tex4` VARCHAR(50) NULL,
  `for_ob` INT NULL,
  PRIMARY KEY (`for_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- FORLIN (1407 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `forlin` (
  `lin_for` DECIMAL(15,2) NOT NULL,
  `lin_num` INT NOT NULL,
  `lin_fec` DATE NULL,
  `lin_gru` INT NULL,
  `lin_art` DECIMAL(15,2) NULL,
  `lin_des` VARCHAR(40) NULL,
  `lin_pre` DECIMAL(15,4) NULL,
  `lin_can` DECIMAL(15,4) NULL,
  `lin_imp` DECIMAL(15,4) NULL,
  `lin_can2` DECIMAL(15,4) NULL,
  `lin_dto` DECIMAL(15,4) NULL,
  `lin_car` VARCHAR(1) NULL,
  `lin_canf` DECIMAL(15,4) NULL,
  `lin_cme` DECIMAL(15,6) NULL,
  `lin_med` VARCHAR(15) NULL,
  `lin_eq` DECIMAL(15,4) NULL,
  `lin_codm` INT NULL,
  PRIMARY KEY (`lin_for`, `lin_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- FORDES (8 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `fordes` (
  `art_cod` INT NOT NULL,
  `art_des` VARCHAR(40) NULL,
  `pvc` DECIMAL(15,4) NULL,
  `dto` DECIMAL(15,4) NULL,
  `art_base` TINYINT(1) NULL,
  `art_fijo` TINYINT(1) NULL,
  `art_cta1` VARCHAR(9) NULL,
  `art_cta2` VARCHAR(9) NULL,
  `art_cta3` VARCHAR(9) NULL,
  PRIMARY KEY (`art_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- FORDOC (1 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `fordoc` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `for_num` DECIMAL(15,2) NULL,
  `for_pres` DECIMAL(15,4) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GODEP (10 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `godep` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(30) NULL,
  `g_des1` VARCHAR(15) NULL,
  `g_des2` VARCHAR(15) NULL,
  `g_pos` INT NULL,
  `g_tip` TINYINT(1) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GOLINTAR (53 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `golintar` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(30) NULL,
  `g_des1` VARCHAR(15) NULL,
  `g_des2` VARCHAR(15) NULL,
  `g_pos` INT NULL,
  `g_tip` TINYINT(1) NULL,
  `g_uni` TINYINT(1) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GOPANT (55 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `gopant` (
  `tpv_tip` VARCHAR(2) NOT NULL,
  `tpv_cai` INT NOT NULL,
  `tpv_nump` INT NOT NULL,
  `tpv_pos` INT NOT NULL,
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
  PRIMARY KEY (`tpv_tip`, `tpv_cai`, `tpv_nump`, `tpv_pos`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GOTAREA (1786 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `gotarea` (
  `g_doc` INT NOT NULL,
  `g_cod` INT NULL,
  `g_nom` VARCHAR(40) NULL,
  `g_feci` DATE NULL,
  `g_hori` TIME NULL,
  `g_fecf` DATE NULL,
  `g_horf` TIME NULL,
  `g_est` VARCHAR(1) NULL,
  `g_fecp` DATE NULL,
  `g_horp` TIME NULL,
  `g_hortp` TIME NULL,
  `g_fecr` DATE NULL,
  `g_horr` TIME NULL,
  `g_hort` TIME NULL,
  `g_dep` INT NULL,
  `g_des` VARCHAR(30) NULL,
  `g_lin` INT NULL,
  `g_des1` VARCHAR(30) NULL,
  `g_tar` INT NULL,
  `g_des2` VARCHAR(30) NULL,
  `g_tip` TINYINT(1) NULL,
  `g_uni` DECIMAL(15,4) NULL,
  PRIMARY KEY (`g_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- HORCAB (0 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `horcab` (
  `g_cod` SMALLINT NOT NULL,
  `g_dia` SMALLINT NULL,
  `g_des` VARCHAR(30) NULL,
  `g_fec` DATE NULL,
  `g_cont` TINYINT(1) NULL,
  `g_tot` DECIMAL(15,2) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- HORLIN (0 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `horlin` (
  `lin_doc` INT NOT NULL,
  `lin_num` INT NOT NULL,
  `lin_dia` SMALLINT NULL,
  `lin_art` INT NULL,
  `lin_des` VARCHAR(35) NULL,
  `lin_fec` DATE NULL,
  `lin_can` DECIMAL(15,4) NULL,
  `lin_for` INT NULL,
  `lin_can1` DECIMAL(15,4) NULL,
  PRIMARY KEY (`lin_doc`, `lin_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- TRABAJO (73 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `trabajo` (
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
  `g_hor1` DECIMAL(15,2) NULL,
  `g_hor2` DECIMAL(15,2) NULL,
  `g_hor3` DECIMAL(15,2) NULL,
  `g_hor4` DECIMAL(15,2) NULL,
  `g_hor5` DECIMAL(15,2) NULL,
  `g_hor6` DECIMAL(15,2) NULL,
  `g_hor7` DECIMAL(15,2) NULL,
  `g_preu` DECIMAL(15,4) NULL,
  `g_ob` TINYINT(1) NULL,
  `g_ofi` TINYINT(1) NULL,
  `g_ac` VARCHAR(254) NULL,
  `g_en` TINYINT(1) NULL,
  `g_ser` VARCHAR(1) NULL,
  `g_mail` VARCHAR(50) NULL,
  `g_smtp` VARCHAR(50) NULL,
  `g_cta` VARCHAR(50) NULL,
  `g_pw` VARCHAR(50) NULL,
  `g_au` TINYINT(1) NULL,
  `g_con` TINYINT(1) NULL,
  `g_md` TINYINT(1) NULL,
  `g_cco` VARCHAR(50) NULL,
  `g_avis` TINYINT(1) NULL,
  `g_cpo` VARCHAR(5) NULL,
  `g_iban` VARCHAR(24) NULL,
  `g_com1` VARCHAR(75) NULL,
  `g_com2` VARCHAR(75) NULL,
  `g_cen` INT NULL,
  `g_cenc` INT NULL,
  `g_des1` VARCHAR(40) NULL,
  `g_port` INT NULL,
  `g_tmail` VARCHAR(80) NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- JORNADA (16 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `jornada` (
  `g_cod` INT NOT NULL,
  `g_fec` DATE NOT NULL,
  `g_des` VARCHAR(40) NULL,
  `g_hore` TIME NULL,
  `g_hors` TIME NULL,
  `g_hore1` TIME NULL,
  `g_hors1` TIME NULL,
  `g_com1` VARCHAR(75) NULL,
  `g_tie` INT NULL,
  `g_tip` INT NULL,
  `g_des1` VARCHAR(40) NULL,
  PRIMARY KEY (`g_cod`, `g_fec`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- HUELLA (0 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `huella` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `g_cod` INT NULL,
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
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- CLITPV (2003 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `clitpv` (
  `cli_tie` INT NOT NULL,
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
  `cli_max` DECIMAL(15,2) NULL,
  `cli_dto` DECIMAL(15,4) NULL,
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
  PRIMARY KEY (`cli_tie`, `cli_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T49TEN (9 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `t49ten` (
  `em_cod` INT NOT NULL,
  `em_nom` VARCHAR(30) NULL,
  `em_dir` VARCHAR(30) NULL,
  `em_pob` VARCHAR(30) NULL,
  `em_pro` VARCHAR(25) NULL,
  `em_pos` VARCHAR(5) NULL,
  `em_te1` VARCHAR(12) NULL,
  `em_te2` VARCHAR(12) NULL,
  `em_fax` VARCHAR(12) NULL,
  `em_idi` SMALLINT NULL,
  `em_cta` VARCHAR(9) NULL,
  `em_sel` VARCHAR(2) NULL,
  `em_cli` INT NULL,
  `em_ser` VARCHAR(1) NULL,
  `em_ten1` INT NULL,
  `em_emp` VARCHAR(6) NULL,
  `em_serc` VARCHAR(1) NULL,
  `em_cai` VARCHAR(30) NULL,
  `em_sum` TINYINT(1) NULL,
  `em_env` VARCHAR(60) NULL,
  `em_mes` TINYINT(1) NULL,
  `em_pant` INT NULL,
  `em_pant1` INT NULL,
  `em_des1` VARCHAR(35) NULL,
  `em_des2` VARCHAR(35) NULL,
  `em_des3` VARCHAR(35) NULL,
  `em_des4` VARCHAR(35) NULL,
  `em_des5` VARCHAR(35) NULL,
  `em_des6` VARCHAR(35) NULL,
  `em_imp1` DECIMAL(15,2) NULL,
  `em_imp2` DECIMAL(15,2) NULL,
  `em_imp3` DECIMAL(15,2) NULL,
  `em_imp4` DECIMAL(15,2) NULL,
  `em_imp5` DECIMAL(15,2) NULL,
  `em_imp6` DECIMAL(15,2) NULL,
  `em_alm` INT NULL,
  `em_var` VARCHAR(15) NULL,
  `em_feca` DATE NULL,
  `em_fecb` DATE NULL,
  `em_baja` TINYINT(1) NULL,
  PRIMARY KEY (`em_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T49EMP (9 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `t49emp` (
  `em_cod` VARCHAR(3) NOT NULL,
  `em_nom` VARCHAR(35) NULL,
  `em_dni` VARCHAR(12) NULL,
  `em_cab1` VARCHAR(40) NULL,
  `em_cab2` VARCHAR(40) NULL,
  `em_cab3` VARCHAR(40) NULL,
  `em_cab4` VARCHAR(40) NULL,
  `em_lin1` VARCHAR(40) NULL,
  `em_lin2` VARCHAR(40) NULL,
  `em_lin3` VARCHAR(40) NULL,
  `em_exc` TINYINT(1) NULL,
  `em_exl` TINYINT(1) NULL,
  `em_term` INT NULL,
  `em_imp` TINYINT(1) NULL,
  `em_cta` VARCHAR(9) NULL,
  `em_logo` VARCHAR(60) NULL,
  `em_bl` VARCHAR(6) NULL,
  `em_cenc` INT NULL,
  PRIMARY KEY (`em_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T49SUB (54 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `t49sub` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `g_cod` INT NULL,
  `g_tie` INT NULL,
  `g_cv` VARCHAR(9) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T49TAR (30 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `t49tar` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `g_cod` INT NULL,
  `g_cli` TINYINT(1) NULL,
  `g_tra` TINYINT(1) NULL,
  `g_tie` INT NULL,
  `g_vis` TINYINT(1) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T13TEN (26 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `t13ten` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `g_cod` INT NULL,
  `g_tie` INT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T15PANT (6 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `t15pant` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(30) NULL,
  `g_tip` INT NULL,
  `g_pda` TINYINT(1) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T50CLAC (37 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `t50clac` (
  `g_des` VARCHAR(40) NOT NULL,
  `g_acc` VARCHAR(10) NULL,
  PRIMARY KEY (`g_des`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T52MAIL (1 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `t52mail` (
  `id` INT NOT NULL AUTO_INCREMENT,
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
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T54INT (1 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `t54int` (
  `em_cod` INT NOT NULL,
  `em_ftp` VARCHAR(50) NULL,
  `em_us` VARCHAR(35) NULL,
  `em_pas` VARCHAR(35) NULL,
  `em_port` VARCHAR(4) NULL,
  `em_xy` TINYINT(1) NULL,
  `em_sxy` VARCHAR(50) NULL,
  `em_pxy` VARCHAR(4) NULL,
  PRIMARY KEY (`em_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T61APC (134 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `t61apc` (
  `id` INT NOT NULL AUTO_INCREMENT,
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
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T61APC1 (100 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `t61apc1` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `g_cod` INT NULL,
  `g_nom` VARCHAR(27) NULL,
  `g_tex` VARCHAR(50) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T61DEP (12 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `t61dep` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- T90MEN (0 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `t90men` (
  `g_doc` INT NOT NULL,
  `g_nom` VARCHAR(30) NULL,
  `g_res` TINYINT(1) NULL,
  `g_bmp` VARCHAR(50) NULL,
  `g_bmpe` TINYINT(1) NULL,
  `g_son` VARCHAR(50) NULL,
  `g_sone` TINYINT(1) NULL,
  `g_tex` VARCHAR(50) NULL,
  `g_tip` INT NULL,
  `g_env` TINYINT(1) NULL,
  `g_fec` DATE NULL,
  `g_fecf` DATE NULL,
  `g_caj` INT NULL,
  PRIMARY KEY (`g_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T15CONF (820 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `cen_t15conf` (
  `id` INT NOT NULL AUTO_INCREMENT,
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
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T33PAN (10 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `cen_t33pan` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_bmp` VARCHAR(50) NULL,
  `g_pos` INT NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T49TURNO (2 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `cen_t49turno` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_hori` TIME NULL,
  `g_horf` TIME NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T11PROM (0 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `cen_t11prom` (
  `art_doc` INT NOT NULL,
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
  `art_dto` DECIMAL(15,4) NULL,
  PRIMARY KEY (`art_doc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T11ALERG (453 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `cen_t11alerg` (
  `art_cod` INT NOT NULL,
  `art_ale` INT NOT NULL,
  PRIMARY KEY (`art_cod`, `art_ale`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T11ARTB (131 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `cen_t11artb` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `art_cod` INT NULL,
  `art_codm` INT NULL,
  `art_des` VARCHAR(25) NULL,
  `art_can` DECIMAL(15,4) NULL,
  `art_tar` INT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T11ARTM (7 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `cen_t11artm` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `art_cod` INT NULL,
  `art_codm` INT NULL,
  `art_des` VARCHAR(25) NULL,
  `art_can` DECIMAL(15,4) NULL,
  `art_tar` INT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T32CAI (9 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `cen_t32cai` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_iva` INT NULL,
  `g_cv` VARCHAR(9) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- T52ALERG (15 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `cen_t52alerg` (
  `em_cod` INT NOT NULL,
  `des1` TEXT NULL,
  `des2` TEXT NULL,
  PRIMARY KEY (`em_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

