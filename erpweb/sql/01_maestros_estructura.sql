-- Generado por paradox2mariadb.ps1 el 17/11/2026 02:05 desde C:\facwin\1\2026

-- CLIENTS (175 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `clients` (
  `cli_cod` INT NOT NULL,
  `cli_raz` VARCHAR(40) NULL,
  `cli_nom` VARCHAR(40) NULL,
  `cli_dom` VARCHAR(40) NULL,
  `cli_cpo` VARCHAR(5) NULL,
  `cli_pob` VARCHAR(40) NULL,
  `cli_pro` VARCHAR(30) NULL,
  `cli_dni` VARCHAR(12) NULL,
  `cli_te1` VARCHAR(12) NULL,
  `cli_te2` VARCHAR(12) NULL,
  `cli_te3` VARCHAR(12) NULL,
  `cli_dto` DECIMAL(15,4) NULL,
  `cli_req` TINYINT(1) NULL,
  `cli_tar` INT NULL,
  `cli_cta` VARCHAR(12) NULL,
  `cli_fes` VARCHAR(1) NULL,
  `cli_gru` INT NULL,
  `cli_gcli` INT NULL,
  `cli_ban` INT NULL,
  `cli_mon` INT NULL,
  `cli_imp` INT NULL,
  `cli_impa` INT NULL,
  `cli_impf` INT NULL,
  `cli_impe` INT NULL,
  `cli_ncop` VARCHAR(1) NULL,
  `cli_ncop1` VARCHAR(1) NULL,
  `cli_nce` VARCHAR(1) NULL,
  `cli_inc` TINYINT(1) NULL,
  `cli_for` INT NULL,
  `cli_cop` SMALLINT NULL,
  `cli_rut` INT NULL,
  `cli_blan` INT NULL,
  `cli_alb` TINYINT(1) NULL,
  `cli_vai` VARCHAR(5) NULL,
  `cli_vaf` VARCHAR(5) NULL,
  `cli_mail` VARCHAR(50) NULL,
  `cli_web` VARCHAR(25) NULL,
  `cli_con` VARCHAR(9) NULL,
  `cli_per` VARCHAR(25) NULL,
  `cli_dtot` TINYINT(1) NULL,
  `cli_dtog` TINYINT(1) NULL,
  `cli_rep` INT NULL,
  `cli_veh` VARCHAR(12) NULL,
  `cli_repr` INT NULL,
  `cli_dc` VARCHAR(2) NULL,
  `cli_ofi` VARCHAR(5) NULL,
  `cli_ia2` INT NULL,
  `cli_pag1` VARCHAR(2) NULL,
  `cli_pag2` VARCHAR(2) NULL,
  `cli_reb` TINYINT(1) NULL,
  `g_ctd` VARCHAR(9) NULL,
  `cli_cen` INT NULL,
  `cli_ialb` TINYINT(1) NULL,
  `cli_ven` INT NULL,
  `cli_impr` INT NULL,
  `cli_ncopr` VARCHAR(1) NULL,
  `cli_albc` TINYINT(1) NULL,
  `cli_al` DATE NULL,
  `cli_baj` DATE NULL,
  `cli_esp` INT NULL,
  `cli_any` INT NULL,
  `cli_any1` INT NULL,
  `cli_ob` TINYINT(1) NULL,
  `cli_serie` VARCHAR(1) NULL,
  `cli_noi` VARCHAR(20) NULL,
  `cli_iban` VARCHAR(4) NULL,
  `g_iban` VARCHAR(24) NULL,
  `cli_tex` TEXT NULL,
  `cli_dom1` VARCHAR(60) NULL,
  `cli_pos1` VARCHAR(10) NULL,
  `cli_pob1` VARCHAR(60) NULL,
  `cli_pro1` VARCHAR(40) NULL,
  `cli_porm` TINYINT(1) NULL,
  `cli_com1` VARCHAR(60) NULL,
  `cli_max` DECIMAL(15,2) NULL,
  PRIMARY KEY (`cli_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- CLIGRU (9 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `cligru` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `g_gru` INT NULL,
  `g_cli` INT NULL,
  `g_dto` DECIMAL(15,4) NULL,
  `g_dto1` VARCHAR(2) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- CLIETI (13 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `clieti` (
  `cli` INT NOT NULL,
  `art` INT NOT NULL,
  `pvp` DECIMAL(15,4) NULL,
  `barras` VARCHAR(13) NULL,
  PRIMARY KEY (`cli`, `art`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- CLIPLAN (191 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `cliplan` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `plantilla` VARCHAR(1) NULL,
  `serie` VARCHAR(1) NULL,
  `alb1` INT NULL,
  `alb2` INT NULL,
  `alb3` INT NULL,
  `alb4` INT NULL,
  `alb5` INT NULL,
  `alb6` INT NULL,
  `alb7` INT NULL,
  `alb8` INT NULL,
  `alb9` INT NULL,
  `cliente` INT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GCLIEN (6 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gclien` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GCLIVEN (5 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gcliven` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ARTICLES (1741 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `articles` (
  `art_cod` INT NOT NULL,
  `art_codp` INT NULL,
  `art_des` VARCHAR(27) NULL,
  `art_gru` INT NULL,
  `art_iva` SMALLINT NULL,
  `art_alm` INT NULL,
  `art_prod` INT NULL,
  `art_env` VARCHAR(1) NULL,
  `art_car` VARCHAR(1) NULL,
  `art_enc` VARCHAR(1) NULL,
  `art_cos` DECIMAL(15,6) NULL,
  `art_bar` VARCHAR(20) NULL,
  `art_cta` VARCHAR(9) NULL,
  `art_tpv` INT NULL,
  `art_st` TINYINT(1) NULL,
  `art_std` TINYINT(1) NULL,
  `art_min` INT NULL,
  `art_minp` INT NULL,
  `art_pcom` DECIMAL(15,6) NULL,
  `art_enva` INT NULL,
  `art_imag` VARCHAR(25) NULL,
  `art_cenv` DECIMAL(15,2) NULL,
  `art_fab` TINYINT(1) NULL,
  `art_ctac` VARCHAR(9) NULL,
  `art_pf` DECIMAL(15,4) NULL,
  `art_ctai` VARCHAR(9) NULL,
  `art_tip` TINYINT(1) NULL,
  `art_tipc` TINYINT(1) NULL,
  `art_ca` VARCHAR(9) NULL,
  `art_va` VARCHAR(9) NULL,
  `art_cos1` DECIMAL(15,6) NULL,
  `art_pcom1` DECIMAL(15,6) NULL,
  `art_req` TINYINT(1) NULL,
  `art_cdia` TINYINT(1) NULL,
  `art_imp` INT NULL,
  `art_codf` INT NULL,
  `art_col` VARCHAR(15) NULL,
  `art_tex` VARCHAR(50) NULL,
  `art_bmp` VARCHAR(50) NULL,
  `art_texe` TINYINT(1) NULL,
  `art_tie` TINYINT(1) NULL,
  `art_pes` TINYINT(1) NULL,
  `art_pts` TINYINT(1) NULL,
  `art_unid` TINYINT(1) NULL,
  `art_cfab` INT NULL,
  `art_mod` INT NULL,
  `art_baj` DATE NULL,
  `art_reg` VARCHAR(50) NULL,
  `art_des1` VARCHAR(50) NULL,
  `art_des2` VARCHAR(50) NULL,
  `art_des3` VARCHAR(50) NULL,
  `art_des4` VARCHAR(50) NULL,
  `art_pesn` DECIMAL(15,4) NULL,
  `art_cad` INT NULL,
  `art_bl` INT NULL,
  `art_blc` INT NULL,
  `art_sum` TINYINT(1) NULL,
  `art_med` INT NULL,
  `art_eti` INT NULL,
  `art_eti1` INT NULL,
  `art_ing` TEXT NULL,
  `art_xal` VARCHAR(28) NULL,
  `art_uc` DECIMAL(15,4) NULL,
  `art_pc` DECIMAL(15,4) NULL,
  `art_tp` VARCHAR(60) NULL,
  `art_up` DECIMAL(15,4) NULL,
  `art_n1` VARCHAR(40) NULL,
  `art_n2` VARCHAR(40) NULL,
  `art_n3` VARCHAR(40) NULL,
  `art_n4` VARCHAR(40) NULL,
  `art_n5` VARCHAR(40) NULL,
  `art_n6` VARCHAR(40) NULL,
  `art_n7` VARCHAR(40) NULL,
  `art_rt` INT NULL,
  `art_ed` TINYINT(1) NULL,
  `art_e1` TINYINT(1) NULL,
  `art_e2` TINYINT(1) NULL,
  `art_e3` TINYINT(1) NULL,
  `art_e4` TINYINT(1) NULL,
  `art_e5` TINYINT(1) NULL,
  `art_e6` TINYINT(1) NULL,
  `art_e7` TINYINT(1) NULL,
  `art_ho` DECIMAL(15,2) NULL,
  PRIMARY KEY (`art_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ARTPREU (4222 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `artpreu` (
  `art_cod` INT NOT NULL,
  `art_tar` INT NOT NULL,
  `pv1` DECIMAL(15,4) NULL,
  `pv1s` DECIMAL(15,4) NULL,
  `dto1` DECIMAL(15,4) NULL,
  `ben` DECIMAL(15,4) NULL,
  `pvi` DECIMAL(15,4) NULL,
  `pvis` DECIMAL(15,4) NULL,
  `dif` DECIMAL(15,2) NULL,
  `bent` DECIMAL(15,2) NULL,
  `pv2` DECIMAL(15,4) NULL,
  `pv2s` DECIMAL(15,4) NULL,
  `dto2` DECIMAL(15,4) NULL,
  `pv3` DECIMAL(15,4) NULL,
  `pv3s` DECIMAL(15,4) NULL,
  `dto3` DECIMAL(15,4) NULL,
  `pv4` DECIMAL(15,4) NULL,
  `pv4s` DECIMAL(15,4) NULL,
  `dto4` DECIMAL(15,4) NULL,
  `pv5` DECIMAL(15,4) NULL,
  `pv5s` DECIMAL(15,4) NULL,
  `dto5` DECIMAL(15,4) NULL,
  `pv6` DECIMAL(15,4) NULL,
  `pv6s` DECIMAL(15,4) NULL,
  `dto6` DECIMAL(15,4) NULL,
  `pv7` DECIMAL(15,4) NULL,
  `pv7s` DECIMAL(15,4) NULL,
  `dto7` DECIMAL(15,4) NULL,
  `art_gru` INT NULL,
  `art_cai` INT NULL,
  `art_fec` DATE NULL,
  `art_ant` DECIMAL(15,4) NULL,
  PRIMARY KEY (`art_cod`, `art_tar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ARTCLI (75 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `artcli` (
  `art_cod` INT NOT NULL,
  `art_cli` INT NOT NULL,
  `art_cen` INT NULL,
  `art_cta` VARCHAR(9) NULL,
  `art_va` VARCHAR(9) NULL,
  `art_c` VARCHAR(9) NULL,
  PRIMARY KEY (`art_cod`, `art_cli`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ARTNOMT (24 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `artnomt` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_num` DECIMAL(15,2) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ARTCOSTE (550 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `artcoste` (
  `art_cod` INT NOT NULL,
  `art_c1` DECIMAL(15,6) NULL,
  `art_v1` DECIMAL(15,6) NULL,
  `art_c1t` DECIMAL(15,6) NULL,
  `art_v1t` DECIMAL(15,6) NULL,
  `art_rq` TINYINT(1) NULL,
  `ben1` DECIMAL(15,2) NULL,
  `ben2` DECIMAL(15,2) NULL,
  `ben3` DECIMAL(15,2) NULL,
  `ben4` DECIMAL(15,2) NULL,
  `ben5` DECIMAL(15,2) NULL,
  `ben6` DECIMAL(15,2) NULL,
  `ben7` DECIMAL(15,2) NULL,
  `ben8` DECIMAL(15,2) NULL,
  `ben9` DECIMAL(15,2) NULL,
  `ben10` DECIMAL(15,2) NULL,
  `pv1s` DECIMAL(15,4) NULL,
  `pv2s` DECIMAL(15,4) NULL,
  `pv3s` DECIMAL(15,4) NULL,
  `pv4s` DECIMAL(15,4) NULL,
  `pv5s` DECIMAL(15,4) NULL,
  `pv6s` DECIMAL(15,4) NULL,
  `pv7s` DECIMAL(15,4) NULL,
  `pv8s` DECIMAL(15,4) NULL,
  `pv9s` DECIMAL(15,4) NULL,
  `pv10s` DECIMAL(15,4) NULL,
  `pv1i` DECIMAL(15,4) NULL,
  `pv2i` DECIMAL(15,4) NULL,
  `pv3i` DECIMAL(15,4) NULL,
  `pv4i` DECIMAL(15,4) NULL,
  `pv5i` DECIMAL(15,4) NULL,
  `pv6i` DECIMAL(15,4) NULL,
  `pv7i` DECIMAL(15,4) NULL,
  `pv8i` DECIMAL(15,4) NULL,
  `pv9i` DECIMAL(15,4) NULL,
  `pv10i` DECIMAL(15,4) NULL,
  `dif1` DECIMAL(15,2) NULL,
  `dif2` DECIMAL(15,2) NULL,
  `dif3` DECIMAL(15,2) NULL,
  `dif4` DECIMAL(15,2) NULL,
  `dif5` DECIMAL(15,2) NULL,
  `dif6` DECIMAL(15,2) NULL,
  `dif7` DECIMAL(15,2) NULL,
  `dif8` DECIMAL(15,2) NULL,
  `dif9` DECIMAL(15,2) NULL,
  `dif10` DECIMAL(15,2) NULL,
  PRIMARY KEY (`art_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ARTESP (0 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `artesp` (
  `art_cli` INT NOT NULL,
  `art_cod` INT NOT NULL,
  `art_des` VARCHAR(27) NULL,
  `pv1` DECIMAL(15,4) NULL,
  `pv1s` DECIMAL(15,4) NULL,
  `dto1` SMALLINT NULL,
  PRIMARY KEY (`art_cli`, `art_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ARTGANA (0 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `artgana` (
  `g_cod` VARCHAR(20) NOT NULL,
  `g_des` VARCHAR(40) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ARTCONF (1 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `artconf` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `art_fec1` DATE NULL,
  `art_fec1f` DATE NULL,
  `art_fec2` DATE NULL,
  `art_fec2f` DATE NULL,
  `art_fec3` DATE NULL,
  `art_fec3f` DATE NULL,
  `art_fec4` DATE NULL,
  `art_fec4f` DATE NULL,
  `art_fec5` DATE NULL,
  `art_fec5f` DATE NULL,
  `art_fec6` DATE NULL,
  `art_fec6f` DATE NULL,
  `art_fec7` DATE NULL,
  `art_fec7f` DATE NULL,
  `art_fec8` DATE NULL,
  `art_fec8f` DATE NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GART (25 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gart` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_cta` VARCHAR(9) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GPROD (25 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gprod` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_prod` TINYINT(1) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GTIPO (20 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gtipo` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GFAB (6 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gfab` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GMED (10 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gmed` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(12) NULL,
  `g_med` DECIMAL(15,4) NULL,
  `g_uni` TINYINT(1) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GFORM (12 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gform` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_fab` INT NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- TIVA (6 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `tiva` (
  `g_cod` SMALLINT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `tpci` DECIMAL(15,2) NULL,
  `tpcr` DECIMAL(15,2) NULL,
  `g_cv` VARCHAR(9) NULL,
  `g_cr` VARCHAR(9) NULL,
  `g_cv1` VARCHAR(9) NULL,
  `g_cr1` VARCHAR(9) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ALMACEN (5 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `almacen` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(30) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- PROVEED (321 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `proveed` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(40) NULL,
  `g_nom` VARCHAR(40) NULL,
  `g_dom` VARCHAR(40) NULL,
  `g_cpo` VARCHAR(5) NULL,
  `g_pob` VARCHAR(40) NULL,
  `g_pro` VARCHAR(30) NULL,
  `g_dni` VARCHAR(12) NULL,
  `g_per` VARCHAR(30) NULL,
  `g_te1` VARCHAR(12) NULL,
  `g_te2` VARCHAR(12) NULL,
  `g_te3` VARCHAR(12) NULL,
  `g_mail` VARCHAR(90) NULL,
  `g_com` DECIMAL(15,2) NULL,
  `cli_con` VARCHAR(9) NULL,
  `g_req` TINYINT(1) NULL,
  `cli_for` INT NULL,
  `cli_pag1` VARCHAR(2) NULL,
  `cli_pag2` VARCHAR(2) NULL,
  `cli_reb` TINYINT(1) NULL,
  `cli_dto` DECIMAL(15,4) NULL,
  `g_par` VARCHAR(9) NULL,
  `g_ctd` VARCHAR(9) NULL,
  `cli_cen` INT NULL,
  `g_mat` TINYINT(1) NULL,
  `g_ver` TINYINT(1) NULL,
  `g_ob` TINYINT(1) NULL,
  `g_al` DATE NULL,
  `g_baj` DATE NULL,
  `g_impc` INT NULL,
  `g_impf` INT NULL,
  `g_impa` INT NULL,
  `cli_serie` VARCHAR(1) NULL,
  `cli_ban` INT NULL,
  `cli_noi` VARCHAR(20) NULL,
  `cli_iban` VARCHAR(4) NULL,
  `g_esp` TINYINT(1) NULL,
  `cli_mail` VARCHAR(90) NULL,
  `cli_web` VARCHAR(60) NULL,
  `g_var` VARCHAR(20) NULL,
  `g_ofi` VARCHAR(5) NULL,
  `g_dc` VARCHAR(2) NULL,
  `g_cc` VARCHAR(10) NULL,
  `g_norma` VARCHAR(20) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ARTPROV (2589 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `artprov` (
  `art_cod` INT NOT NULL,
  `art_num` INT NOT NULL,
  `art_prov` INT NOT NULL,
  `art_en` DECIMAL(15,6) NULL,
  `art_des` VARCHAR(40) NULL,
  `art_cen` INT NULL,
  `art_cta` VARCHAR(9) NULL,
  `art_va` VARCHAR(9) NULL,
  `art_ir` DECIMAL(15,2) NULL,
  `art_irc` VARCHAR(9) NULL,
  `art_cenv` DECIMAL(15,4) NULL,
  `art_fab` VARCHAR(20) NULL,
  `art_cfab` VARCHAR(20) NULL,
  `art_uc` DECIMAL(15,4) NULL,
  `art_uv` DECIMAL(15,4) NULL,
  `art_mu` TINYINT(1) NULL,
  `art_ob` TINYINT(1) NULL,
  `art_pob` INT NULL,
  `art_can` DECIMAL(15,4) NULL,
  `art_fec` DATE NULL,
  `art_pp` DECIMAL(15,6) NULL,
  `art_dto` DECIMAL(15,4) NULL,
  `art_al` DATE NULL,
  `art_ac` VARCHAR(1) NULL,
  `art_baj` DATE NULL,
  `art_cos` DECIMAL(15,6) NULL,
  `art_c1` TINYINT(1) NULL,
  `art_med` INT NULL,
  `art_fec1` DATE NULL,
  `art_fec2` DATE NULL,
  `art_pvf` DECIMAL(15,4) NULL,
  PRIMARY KEY (`art_cod`, `art_num`, `art_prov`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- FPAGO (15 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `fpago` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_v1` VARCHAR(3) NULL,
  `g_v2` VARCHAR(3) NULL,
  `g_v3` VARCHAR(3) NULL,
  `g_v4` VARCHAR(3) NULL,
  `g_p1` VARCHAR(3) NULL,
  `g_p2` VARCHAR(3) NULL,
  `g_p3` VARCHAR(3) NULL,
  `g_p4` VARCHAR(3) NULL,
  `g_ban` VARCHAR(9) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- BANCO (39 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `banco` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(40) NULL,
  `g_nom` VARCHAR(40) NULL,
  `g_dom` VARCHAR(40) NULL,
  `g_cpo` VARCHAR(5) NULL,
  `g_pob` VARCHAR(40) NULL,
  `g_pro` VARCHAR(30) NULL,
  `g_dni` VARCHAR(12) NULL,
  `g_per` VARCHAR(30) NULL,
  `g_te1` VARCHAR(12) NULL,
  `g_te2` VARCHAR(12) NULL,
  `g_te3` VARCHAR(12) NULL,
  `g_mail` VARCHAR(50) NULL,
  `g_com` DECIMAL(15,2) NULL,
  `cli_con` VARCHAR(9) NULL,
  `g_req` TINYINT(1) NULL,
  `cli_for` INT NULL,
  `cli_pag1` VARCHAR(2) NULL,
  `cli_pag2` VARCHAR(2) NULL,
  `cli_reb` TINYINT(1) NULL,
  `cli_dto` DECIMAL(15,4) NULL,
  `g_par` VARCHAR(9) NULL,
  `g_ctd` VARCHAR(9) NULL,
  `cli_cen` INT NULL,
  `g_mat` TINYINT(1) NULL,
  `g_ver` TINYINT(1) NULL,
  `g_ban` VARCHAR(5) NULL,
  `g_talo` INT NULL,
  `g_suf` VARCHAR(5) NULL,
  `g_ref` INT NULL,
  `cli_iban` VARCHAR(4) NULL,
  `g_iban` VARCHAR(24) NULL,
  `g_ofi` VARCHAR(5) NULL,
  `g_dc` VARCHAR(2) NULL,
  `g_cc` VARCHAR(10) NULL,
  `g_norma` VARCHAR(20) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GSERIE (8 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gserie` (
  `g_cod` VARCHAR(1) NOT NULL,
  `g_des` VARCHAR(15) NULL,
  `g_iva` TINYINT(1) NULL,
  `g_alb` INT NULL,
  `g_fac` INT NULL,
  `g_albc` INT NULL,
  `g_facc` INT NULL,
  `g_fc` INT NULL,
  `g_tar` TINYINT(1) NULL,
  `g_nomf` VARCHAR(10) NULL,
  `g_ped` INT NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GRUTA (5 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gruta` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- REPRES (0 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `repres` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `g_cod` INT NULL,
  `g_des` VARCHAR(30) NULL,
  `g_nom` VARCHAR(30) NULL,
  `g_per` VARCHAR(30) NULL,
  `g_dom` VARCHAR(30) NULL,
  `g_cpo` VARCHAR(5) NULL,
  `g_pob` VARCHAR(20) NULL,
  `g_pro` VARCHAR(20) NULL,
  `g_dni` VARCHAR(12) NULL,
  `g_te1` VARCHAR(12) NULL,
  `g_te2` VARCHAR(12) NULL,
  `g_te3` VARCHAR(12) NULL,
  `g_mail` VARCHAR(25) NULL,
  `g_com` DECIMAL(15,2) NULL,
  `g_con` VARCHAR(9) NULL,
  `g_req` TINYINT(1) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- PLANALB (9 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `planalb` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(20) NULL,
  `g_dia` INT NULL,
  `g_fec` DATE NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GFACT (12 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gfact` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- VEHICULO (0 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `vehiculo` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `g_cod` INT NULL,
  `g_mat` VARCHAR(12) NULL,
  `g_des` VARCHAR(25) NULL,
  `g_mar` VARCHAR(15) NULL,
  `g_km` INT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- REPARTE (0 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `reparte` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `g_cod` INT NULL,
  `g_des` VARCHAR(30) NULL,
  `g_nom` VARCHAR(30) NULL,
  `g_per` VARCHAR(30) NULL,
  `g_dom` VARCHAR(30) NULL,
  `g_cpo` VARCHAR(5) NULL,
  `g_pob` VARCHAR(20) NULL,
  `g_pro` VARCHAR(20) NULL,
  `g_dni` VARCHAR(12) NULL,
  `g_te1` VARCHAR(12) NULL,
  `g_te2` VARCHAR(12) NULL,
  `g_te3` VARCHAR(12) NULL,
  `g_mail` VARCHAR(25) NULL,
  `g_com` DECIMAL(15,2) NULL,
  `g_con` VARCHAR(9) NULL,
  `g_req` TINYINT(1) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- PREDE (101 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `prede` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_tip` INT NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- PREDELIN (768 registros en Paradox; clave: clave de Paradox)
CREATE TABLE IF NOT EXISTS `predelin` (
  `lin_clave` VARCHAR(12) NOT NULL,
  `lin_num` INT NOT NULL,
  `lin_doc` INT NULL,
  `lin_ser` VARCHAR(1) NULL,
  `lin_fec` DATE NULL,
  `lin_cta` VARCHAR(10) NULL,
  `lin_des` VARCHAR(30) NULL,
  `lin_deb` DECIMAL(15,2) NULL,
  `lin_hab` DECIMAL(15,2) NULL,
  `lin_par` VARCHAR(10) NULL,
  `lin_tip` INT NULL,
  `lin_serf` VARCHAR(1) NULL,
  `lin_fra` INT NULL,
  `lin_imp` DECIMAL(15,2) NULL,
  `lin_iva` DECIMAL(15,2) NULL,
  `lin_req` DECIMAL(15,2) NULL,
  `lin_totr` DECIMAL(15,2) NULL,
  `lin_totf` DECIMAL(15,2) NULL,
  `lin_pro` INT NULL,
  `lin_dep` INT NULL,
  `lin_sec` INT NULL,
  `lin_gru` INT NULL,
  `lin_for` VARCHAR(25) NULL,
  `lin_cen` INT NULL,
  `lin_tras` VARCHAR(20) NULL,
  `lin_sal` DECIMAL(15,2) NULL,
  `lin_fecf` DATE NULL,
  `lin_full` INT NULL,
  PRIMARY KEY (`lin_clave`, `lin_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GCENTRO (9 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gcentro` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_pro` INT NULL,
  `g_dep` INT NULL,
  `g_sec` INT NULL,
  `g_por` DECIMAL(15,2) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GDEPAR (4 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gdepar` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GPROYE (4 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gproye` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GSECCIO (2 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gseccio` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GCONCE (6 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gconce` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(30) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GDIVISA (2 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gdivisa` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(25) NULL,
  `g_clave` VARCHAR(5) NULL,
  `g_valor` DECIMAL(15,2) NULL,
  `g_canvi` DECIMAL(15,4) NULL,
  `g_dect` VARCHAR(1) NULL,
  `g_decv` VARCHAR(1) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ACTIVA (0 registros en Paradox; clave: id nuevo (el primer campo se repite o está vacío))
CREATE TABLE IF NOT EXISTS `activa` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `lin_art` INT NULL,
  `lin_alm` INT NULL,
  `lin_fin` TINYINT(1) NULL,
  `lin_des` VARCHAR(60) NULL,
  `lin_lot` VARCHAR(35) NULL,
  `lin_uni` DECIMAL(15,4) NULL,
  `lin_env` DECIMAL(15,2) NULL,
  `lin_can` DECIMAL(15,4) NULL,
  `lin_fec` DATE NULL,
  `g_hor` TIME NULL,
  `lin_fecc` DATE NULL,
  `g_horc` TIME NULL,
  `lin_cad` DATE NULL,
  `lin_clave` VARCHAR(12) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- GJORNADA (2 registros en Paradox; clave: primer campo (no se repite))
CREATE TABLE IF NOT EXISTS `gjornada` (
  `g_cod` INT NOT NULL,
  `g_des` VARCHAR(40) NULL,
  `g_col` VARCHAR(40) NULL,
  `g_extra` TINYINT(1) NULL,
  PRIMARY KEY (`g_cod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

