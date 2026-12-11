-- gir001_tpv.sql.gz → PostgreSQL (esquema gir001_tpv), fet per bd/mysql_a_pg.py
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
CREATE SCHEMA IF NOT EXISTS "gir001_tpv";
SET search_path TO "gir001_tpv", public;
CREATE TABLE "mail" (
"g_cod" integer
,"g_tra" integer
,"g_rem" varchar(80)
,"g_fec" date
,"g_hor" time
,"g_des" varchar(80)
,"g_er" varchar(1)
,"g_tex" text
);
CREATE TABLE "t11alerg" (
"art_cod" integer
,"art_ale" integer
);
CREATE TABLE "t11art" (
"art_cod" integer
,"art_codp" integer
,"art_des" varchar(30)
,"art_gru" integer
,"art_ven" integer
,"art_cai" integer
,"art_iva" smallint
,"art_cos" double precision
,"art_st" smallint
,"art_min" integer
,"art_imag" varchar(50)
,"art_col" varchar(15)
,"art_pts" smallint
,"art_pes" smallint
,"art_conf" varchar(5)
,"art_bar" varchar(16)
,"art_dia" smallint
,"art_imp" integer
,"art_tex" varchar(50)
,"art_bmp" varchar(50)
,"art_bmpe" smallint
,"art_texe" smallint
,"art_tie" smallint
,"art_bl" integer
,"art_pesk" double precision
);
CREATE TABLE "t11artb" (
"art_cod" integer
,"art_codm" integer
,"art_des" varchar(25)
,"art_can" double precision
,"art_tar" integer
);
CREATE TABLE "t11artm" (
"art_cod" integer
,"art_codm" integer
,"art_des" varchar(25)
,"art_can" double precision
,"art_tar" integer
);
CREATE TABLE "t11artn" (
"g_cod" integer
,"g_des" varchar(25)
,"g_cli" smallint
,"g_tra" smallint
,"g_num" double precision
,"g_vis" smallint
);
CREATE TABLE "t11prom" (
"art_doc" integer
,"art_nom" varchar(30)
,"art_fec" date
,"art_fec1" date
,"art_cod" integer
,"art_cod1" integer
,"art_gru" integer
,"g_mhori" time
,"g_mhorf" time
,"g_thori" time
,"g_thorf" time
,"art_tar" integer
,"art_dto" double precision
);
CREATE TABLE "t11tar" (
"art_cod" integer
,"art_tar" integer
,"pv1" double precision
,"pv1s" double precision
,"dto1" double precision
);
CREATE TABLE "t11tarpda" (
"g_cod" integer
,"g_des" varchar(25)
,"g_cli" smallint
,"g_tra" smallint
,"g_num" double precision
);
CREATE TABLE "t12cli" (
"cli_cod" integer
,"cli_nom" varchar(30)
,"cli_dom" varchar(30)
,"cli_cpo" varchar(5)
,"cli_pob" varchar(30)
,"cli_pro" varchar(20)
,"cli_nom1" varchar(30)
,"cli_dni" varchar(12)
,"cli_alta" date
,"cli_fecs" date
,"cli_te1" varchar(12)
,"cli_te2" varchar(12)
,"cli_te3" varchar(12)
,"cli_per" integer
,"cli_max" double precision
,"cli_dto" double precision
,"cli_ban" integer
,"cli_prom" integer
,"cli_des1" varchar(10)
,"cli_des2" varchar(10)
,"cli_des3" varchar(10)
,"cli_ser" varchar(1)
,"cli_pvp" smallint
,"cli_va1" date
,"cli_va2" date
,"cli_fecb" date
,"cli_rdif" varchar(20)
,"cli_tarf" integer
,"cli_mail" varchar(50)
);
CREATE TABLE "t12tras" (
"cli_cod" integer
,"cli_nom" varchar(30)
,"cli_dom" varchar(30)
,"cli_cpo" varchar(5)
,"cli_pob" varchar(30)
,"cli_pro" varchar(20)
,"cli_nom1" varchar(30)
,"cli_dni" varchar(12)
,"cli_alta" date
,"cli_fecs" date
,"cli_te1" varchar(12)
,"cli_te2" varchar(12)
,"cli_te3" varchar(12)
,"cli_per" integer
,"cli_max" double precision
,"cli_dto" double precision
,"cli_ban" integer
,"cli_prom" integer
,"cli_des1" varchar(10)
,"cli_des2" varchar(10)
,"cli_des3" varchar(10)
,"cli_ser" varchar(1)
,"cli_pvp" smallint
,"cli_va1" date
,"cli_va2" date
,"cli_fecb" date
,"cli_rdif" varchar(20)
,"cli_tarf" integer
,"cli_mail" varchar(50)
);
CREATE TABLE "t13hue" (
"g_cod" integer
,"g_hue1" varchar(255)
,"g_hue2" varchar(255)
,"g_hue3" varchar(255)
,"g_hue4" varchar(255)
,"g_hue5" varchar(255)
,"g_hue6" varchar(255)
,"g_hue7" varchar(255)
,"g_hue8" varchar(255)
,"g_hue9" varchar(255)
,"g_hue10" varchar(255)
);
CREATE TABLE "t13tra" (
"g_cod" integer
,"g_des" varchar(25)
,"g_bmp" varchar(50)
,"g_dom" varchar(35)
,"g_pob" varchar(25)
,"g_te1" varchar(12)
,"g_te2" varchar(12)
,"g_dni" varchar(12)
,"g_cat" varchar(35)
,"g_acc" varchar(40)
,"g_cla" varchar(100)
,"g_act" smallint
,"g_men" varchar(1)
,"g_tra" integer
,"g_fec" date
,"g_hore" time
,"g_tpv" smallint
,"g_tie" smallint
,"g_caj" smallint
,"g_alta" date
,"g_baja" date
,"cli_va1" date
,"cli_va2" date
,"g_mail1" varchar(50)
,"g_smtp1" varchar(50)
,"g_cta1" varchar(50)
,"g_pw1" varchar(50)
,"g_au1" smallint
,"g_pop" varchar(50)
,"g_ten" integer
,"g_nom" varchar(30)
,"g_cc" varchar(50)
,"g_cc1" varchar(50)
);
CREATE TABLE "t14iva" (
"g_cod" smallint
,"tpci" double precision
,"g_cv" varchar(9)
);
CREATE TABLE "t15conf" (
"tpv_tip" varchar(2)
,"tpv_cai" integer
,"tpv_nump" integer
,"tpv_pos" integer
,"tpv_art" integer
,"tpv_pan" varchar(6)
,"tpv_des" varchar(15)
,"tpv_des1" varchar(15)
,"tpv_des2" varchar(15)
,"tpv_bmp" varchar(50)
,"tpv_col" varchar(15)
,"tpv_bold" smallint
,"tpv_flat" smallint
,"tpv_tar" integer
,"tpv_pda" varchar(15)
,"tpv_pda1" varchar(15)
,"tpv_pda2" varchar(15)
);
CREATE TABLE "t21cab" (
"tpv_z" integer
,"tpv_doc" integer
,"tpv_fec" date
,"tpv_ser" varchar(1)
,"tpv_cai" integer
,"tpv_nom" varchar(20)
,"tpv_cli" integer
,"tpv_hor" varchar(8)
,"tpv_tot" double precision
,"tpv_efe" double precision
,"tpv_can" double precision
,"tpv_mon" varchar(6)
,"tpv_tmon" double precision
,"tpv_cob" integer
,"tpv_ten" varchar(1)
,"tpv_win" varchar(12)
,"tpv_mes" integer
,"tpv_tur" integer
,"tpv_tra" varchar(1)
,"tpv_tot1" double precision
);
CREATE TABLE "t21lin" (
"tpv_z" integer
,"tpv_doc" integer
,"tpv_num" integer
,"tpv_ser" varchar(10)
,"tpv_fec" date
,"tpv_art" integer
,"tpv_des" varchar(30)
,"tpv_can" double precision
,"tpv_pre" double precision
,"tpv_imp" double precision
,"tpv_cai" integer
,"tpv_cli" integer
,"tpv_hor" varchar(8)
,"tpv_gru" integer
,"tpv_gcai" integer
,"tpv_ten" varchar(1)
,"tpv_term" integer
,"tpv_mes" integer
,"tpv_tur" integer
,"tpv_tra" varchar(1)
);
CREATE TABLE "t21tras" (
"tpv_z" integer
,"tpv_doc" integer
,"tpv_fec" date
,"tpv_ser" varchar(1)
,"tpv_cai" integer
,"tpv_nom" varchar(20)
,"tpv_cli" integer
,"tpv_hor" varchar(5)
,"tpv_tot" double precision
,"tpv_efe" double precision
,"tpv_can" double precision
,"tpv_mon" varchar(6)
,"tpv_tmon" double precision
,"tpv_cob" integer
,"tpv_ten" varchar(1)
,"tpv_win" varchar(12)
,"tpv_mes" integer
,"tpv_tur" integer
,"tpv_tra" varchar(1)
);
CREATE TABLE "t21trasl" (
"tpv_z" integer
,"tpv_doc" integer
,"tpv_num" integer
,"tpv_ser" varchar(10)
,"tpv_fec" date
,"tpv_art" integer
,"tpv_des" varchar(30)
,"tpv_can" double precision
,"tpv_pre" double precision
,"tpv_imp" double precision
,"tpv_cai" integer
,"tpv_cli" integer
,"tpv_hor" varchar(5)
,"tpv_gru" integer
,"tpv_gcai" integer
,"tpv_ten" varchar(1)
,"tpv_term" integer
,"tpv_mes" integer
,"tpv_tur" integer
,"tpv_tra" varchar(1)
);
CREATE TABLE "t22cob" (
"tpv_z" integer
,"tpv_doc" integer
,"tpv_fec" date
,"tpv_ser" varchar(1)
,"tpv_cai" integer
,"tpv_nom" varchar(20)
,"tpv_cli" integer
,"tpv_hor" varchar(5)
,"tpv_tot" double precision
,"tpv_efe" double precision
,"tpv_can" double precision
,"tpv_mon" varchar(6)
,"tpv_tmon" double precision
,"tpv_cob" integer
,"tpv_ten" varchar(1)
,"tpv_win" varchar(12)
,"tpv_mes" integer
,"tpv_tur" integer
,"tpv_tra" varchar(1)
);
CREATE TABLE "t22pcab" (
"tpv_z" integer
,"tpv_doc" integer
,"tpv_fec" date
,"tpv_ser" varchar(1)
,"tpv_cai" integer
,"tpv_nom" varchar(20)
,"tpv_cli" integer
,"tpv_hor" varchar(5)
,"tpv_tot" double precision
,"tpv_efe" double precision
,"tpv_can" double precision
,"tpv_mon" varchar(6)
,"tpv_tmon" double precision
,"tpv_cob" integer
,"tpv_ten" varchar(1)
,"tpv_win" varchar(12)
,"tpv_mes" integer
,"tpv_tur" integer
,"tpv_tra" varchar(1)
);
CREATE TABLE "t22plin" (
"tpv_z" integer
,"tpv_doc" integer
,"tpv_num" integer
,"tpv_ser" varchar(10)
,"tpv_fec" date
,"tpv_art" integer
,"tpv_des" varchar(30)
,"tpv_can" double precision
,"tpv_pre" double precision
,"tpv_imp" double precision
,"tpv_cai" integer
,"tpv_cli" integer
,"tpv_hor" varchar(5)
,"tpv_gru" integer
,"tpv_gcai" integer
,"tpv_ten" varchar(1)
,"tpv_term" integer
,"tpv_mes" integer
,"tpv_tur" integer
,"tpv_tra" varchar(1)
,"tpv_des2" varchar(80)
,"tpv_des3" varchar(80)
,"tpv_des4" varchar(80)
,"tpv_des5" varchar(80)
);
CREATE TABLE "t23sal" (
"num_z" double precision
,"num_fec" date
,"num_hor" varchar(5)
,"num_cai" integer
,"num_ape" integer
,"tot_cai" double precision
,"num_tic" double precision
,"num_pend" double precision
,"tic_tot" double precision
,"tic_zant" double precision
,"tic_cre" double precision
,"tic_sal" double precision
,"tot_sal" double precision
,"tic_can" double precision
,"tic_cua" double precision
,"tic_canc" integer
,"tic_efe" double precision
,"num_cal" integer
);
CREATE TABLE "t24cie" (
"num_z" double precision
,"num_fec" date
,"num_hor" varchar(5)
,"num_cai" integer
,"num_ape" integer
,"tot_cai" double precision
,"num_tic" double precision
,"num_pend" double precision
,"tic_tot" double precision
,"tic_zant" double precision
,"tic_cre" double precision
,"tic_sal" double precision
,"tot_sal" double precision
,"tic_can" double precision
,"tic_cua" double precision
,"tic_canc" integer
,"tic_por" double precision
,"em_01" double precision
,"em_02" double precision
,"em_05" double precision
,"em_10" double precision
,"em_20" double precision
,"em_50" double precision
,"em_e1" double precision
,"em_e2" double precision
,"em_e5" double precision
,"em_e10" double precision
,"em_e20" double precision
,"em_e50" double precision
,"em_e100" double precision
,"em_e200" double precision
,"em_01c" double precision
,"em_02c" double precision
,"em_05c" double precision
,"em_10c" double precision
,"em_20c" double precision
,"em_50c" double precision
,"em_e1c" double precision
,"em_e2c" double precision
,"em_e5c" double precision
,"em_e10c" double precision
,"em_e20c" double precision
,"em_e50c" double precision
,"em_e100c" double precision
,"em_e200c" double precision
,"tic_cua1" double precision
,"tic_des" varchar(80)
,"tic_opt" integer
,"tic_impt" double precision
,"tic_dest" double precision
,"tic_tarj" double precision
,"tic_efe" double precision
);
CREATE TABLE "t24tras" (
"num_z" double precision
,"num_fec" date
,"num_hor" varchar(5)
,"num_cai" integer
,"num_ape" integer
,"tot_cai" double precision
,"num_tic" double precision
,"num_pend" double precision
,"tic_tot" double precision
,"tic_zant" double precision
,"tic_cre" double precision
,"tic_sal" double precision
,"tot_sal" double precision
,"tic_can" double precision
,"tic_cua" double precision
,"tic_canc" integer
,"tic_por" double precision
,"em_01" double precision
,"em_02" double precision
,"em_05" double precision
,"em_10" double precision
,"em_20" double precision
,"em_50" double precision
,"em_e1" double precision
,"em_e2" double precision
,"em_e5" double precision
,"em_e10" double precision
,"em_e20" double precision
,"em_e50" double precision
,"em_e100" double precision
,"em_e200" double precision
,"em_01c" double precision
,"em_02c" double precision
,"em_05c" double precision
,"em_10c" double precision
,"em_20c" double precision
,"em_50c" double precision
,"em_e1c" double precision
,"em_e2c" double precision
,"em_e5c" double precision
,"em_e10c" double precision
,"em_e20c" double precision
,"em_e50c" double precision
,"em_e100c" double precision
,"em_e200c" double precision
,"tic_cua1" double precision
,"tic_des" varchar(80)
,"tic_opt" integer
,"tic_impt" double precision
,"tic_dest" double precision
,"tic_tarj" double precision
,"tic_efe" double precision
);
CREATE TABLE "t31ven" (
"g_cod" integer
,"g_des" varchar(25)
);
CREATE TABLE "t32cai" (
"g_cod" integer
,"g_des" varchar(25)
,"g_iva" integer
,"g_cv" varchar(9)
);
CREATE TABLE "t33pan" (
"g_cod" integer
,"g_des" varchar(25)
,"g_bmp" varchar(50)
,"g_pos" integer
);
CREATE TABLE "t33panpda" (
"g_cod" integer
,"g_des" varchar(15)
,"g_des1" varchar(15)
,"g_bmp" varchar(50)
,"g_pos" integer
);
CREATE TABLE "t34mes" (
"g_cod" integer
,"g_des" varchar(25)
,"g_imp" smallint
,"g_col" varchar(15)
,"g_oc" varchar(1)
);
CREATE TABLE "t41tip" (
"g_cod" integer
,"g_des" varchar(20)
,"g_tip" integer
,"g_cob" smallint
,"g_sal" smallint
,"g_cobt" smallint
,"g_bmp" varchar(50)
,"g_cli" smallint
,"g_val" smallint
,"g_enc" smallint
);
CREATE TABLE "t42mov" (
"g_numz" double precision
,"g_doc" integer
,"g_fec" date
,"g_hor" varchar(5)
,"g_cod" integer
,"g_des" varchar(20)
,"g_nom" varchar(30)
,"g_imp" double precision
,"g_cli" integer
,"g_nomc" varchar(30)
,"g_caj" integer
,"g_nomj" varchar(20)
,"g_tip" integer
,"g_tot" double precision
,"g_sal" double precision
,"g_pag" varchar(1)
,"g_any" varchar(4)
,"g_tra" varchar(1)
);
CREATE TABLE "t42tras" (
"g_numz" double precision
,"g_doc" integer
,"g_fec" date
,"g_hor" varchar(5)
,"g_cod" integer
,"g_des" varchar(20)
,"g_nom" varchar(30)
,"g_imp" double precision
,"g_cli" integer
,"g_nomc" varchar(30)
,"g_caj" integer
,"g_nomj" varchar(20)
,"g_tip" integer
,"g_tot" double precision
,"g_sal" double precision
,"g_pag" varchar(1)
,"g_any" varchar(4)
,"g_tra" varchar(1)
);
CREATE TABLE "t43tex" (
"g_pant" integer
,"g_pos" integer
,"g_cod" integer
,"g_des" varchar(25)
,"g_bmp" varchar(50)
,"g_prov" integer
);
CREATE TABLE "t43texn" (
"g_cod" integer
,"g_des" varchar(35)
,"g_bmp" varchar(50)
,"g_prov" integer
);
CREATE TABLE "t44cre" (
"g_numz" double precision
,"g_doc" integer
,"g_fec" date
,"g_hor" varchar(5)
,"g_cod" integer
,"g_des" varchar(20)
,"g_nom" varchar(30)
,"g_imp" double precision
,"g_cli" integer
,"g_nomc" varchar(30)
,"g_caj" integer
,"g_nomj" varchar(20)
,"g_tip" integer
,"g_tot" double precision
,"g_sal" double precision
,"g_pag" varchar(1)
,"g_any" varchar(4)
,"g_tra" varchar(1)
);
CREATE TABLE "t44tras" (
"g_numz" double precision
,"g_doc" integer
,"g_fec" date
,"g_hor" varchar(5)
,"g_cod" integer
,"g_des" varchar(20)
,"g_nom" varchar(30)
,"g_imp" double precision
,"g_cli" integer
,"g_nomc" varchar(30)
,"g_caj" integer
,"g_nomj" varchar(20)
,"g_tip" integer
,"g_tot" double precision
,"g_sal" double precision
,"g_pag" varchar(1)
,"g_any" varchar(4)
,"g_tra" varchar(1)
);
CREATE TABLE "t49turno" (
"g_cod" integer
,"g_des" varchar(25)
,"g_hori" time
,"g_horf" time
);
CREATE TABLE "t51emp" (
"em_cod" integer
,"em_tpv" integer
,"em_cab1" varchar(40)
,"em_lin1" varchar(40)
,"em_imp" smallint
);
CREATE TABLE "t52acc" (
"em_dir" varchar(60)
,"em_ser" smallint
,"em_any" varchar(5)
,"em_idi" varchar(12)
,"em_imp" integer
,"em_hor" varchar(5)
,"em_cli" smallint
,"em_tar" smallint
,"em_ntar" integer
,"em_bal" smallint
,"em_dep" smallint
,"em_vis" smallint
,"em_port" varchar(1)
,"em_din" double precision
,"em_max" double precision
,"em_pag" smallint
,"em_cie" smallint
,"em_portb" varchar(1)
,"em_tvis" varchar(12)
,"em_v1" varchar(20)
,"em_v2" varchar(20)
,"em_ap" smallint
,"em_pagc" smallint
,"em_caj" integer
,"em_mes" smallint
,"em_mdes" double precision
,"em_cta" varchar(9)
,"em_com" varchar(10)
,"em_pres" smallint
,"em_conf" varchar(20)
,"em_tcie" smallint
,"em_can" smallint
,"em_st" smallint
,"em_aper" integer
,"em_dev" smallint
,"em_rcie" smallint
,"em_dia" smallint
,"em_impz" smallint
,"em_au" smallint
,"em_env" varchar(60)
,"em_pc" smallint
,"em_sep" varchar(1)
,"em_cob" smallint
,"em_bor" smallint
,"em_tot" smallint
,"em_art" smallint
,"em_path" varchar(40)
,"em_win" integer
,"em_ttic" smallint
,"em_hue" smallint
,"em_ped" smallint
,"em_rdif" smallint
,"em_clif" smallint
,"em_act" smallint
,"em_ftp" smallint
,"em_cash" smallint
,"em_encc" smallint
,"em_enco" smallint
,"em_rfid" smallint
,"em_tpvpc" varchar(1)
,"em_pvp" smallint
);
CREATE TABLE "t52alerg" (
"em_cod" integer
);
CREATE TABLE "t60pres" (
"g_cod" integer
,"g_fec" date
,"g_hore" time
,"g_hors" time
,"g_des" varchar(25)
,"g_act" smallint
);
CREATE TABLE "t61apc3" (
"g_doc" integer
,"g_cod" integer
,"g_des" varchar(27)
,"g_feci" date
,"g_fecf" date
,"g_t1" double precision
,"g_t2" double precision
,"g_est" varchar(1)
,"g_sn" varchar(1)
,"g_mt" varchar(1)
,"g_z" varchar(1)
,"g_fec" date
,"g_caj" integer
,"g_nomj" varchar(20)
,"g_com" varchar(40)
,"g_hor" varchar(10)
,"g_ntem" double precision
,"g_dep" integer
,"g_tra" integer
,"g_inci" integer
);
CREATE TABLE "t70encl" (
"tpv_cli" integer
,"tpv_tra" varchar(1)
,"tpv_dia" integer
,"tpv_num" integer
,"tpv_art" integer
,"tpv_des" varchar(30)
,"tpv_can" double precision
,"tpv_pre" double precision
,"tpv_imp" double precision
,"tpv_tar" varchar(10)
,"tpv_hor" varchar(5)
,"tpv_ex" varchar(1)
,"tpv_can1" double precision
,"tpv_fec1" date
,"tpv_fec2" date
,"tpv_cai" integer
,"tpv_nom" varchar(15)
,"tpv_fes" smallint
,"tpv_tur" integer
);
CREATE TABLE "t71enc" (
"tpv_doc" integer
,"tpv_cli" integer
,"tpv_fec" date
,"tpv_cai" integer
,"tpv_nom" varchar(15)
,"tpv_nomc" varchar(25)
,"tpv_tot" double precision
,"tpv_efe" double precision
,"tpv_dia" varchar(2)
,"tpv_tic" varchar(2)
,"tpv_des1" varchar(36)
,"tpv_des2" varchar(36)
,"tpv_des3" varchar(36)
,"tpv_des4" varchar(36)
,"tpv_des5" varchar(36)
,"tpv_win" varchar(12)
,"tpv_hor" varchar(5)
,"tpv_tel" varchar(12)
,"tpv_tra" varchar(1)
,"tpv_per" double precision
,"tpv_ob" smallint
,"tpv_mov" integer
,"tpv_des6" varchar(36)
,"tpv_des7" varchar(36)
,"tpv_des8" varchar(36)
,"tpv_des9" varchar(36)
,"tpv_des10" varchar(36)
,"tpv_des11" varchar(36)
,"tpv_des12" varchar(36)
,"tpv_plan" varchar(1)
,"tpv_fecc" date
,"tpv_horc" varchar(5)
,"tpv_fecm" date
,"tpv_horm" varchar(5)
);
CREATE TABLE "t71encl" (
"tpv_doc" integer
,"tpv_num" integer
,"tpv_fec" date
,"tpv_art" integer
,"tpv_des" varchar(30)
,"tpv_can" double precision
,"tpv_pre" double precision
,"tpv_imp" double precision
,"tpv_tar" varchar(10)
,"tpv_cli" integer
,"tpv_tic" varchar(2)
,"tpv_hor" varchar(5)
,"tpv_gru" integer
,"tpv_tur" integer
,"tpv_tra" varchar(1)
,"tpv_plan" varchar(1)
,"tpv_fecc" date
,"tpv_horc" varchar(5)
,"tpv_fecm" date
,"tpv_horm" varchar(5)
,"tpv_cfab" integer
,"tpv_obs" varchar(1)
,"tpv_pes" double precision
);
CREATE TABLE "t71tras" (
"tpv_doc" integer
,"tpv_cli" integer
,"tpv_fec" date
,"tpv_cai" integer
,"tpv_nom" varchar(15)
,"tpv_nomc" varchar(25)
,"tpv_tot" double precision
,"tpv_efe" double precision
,"tpv_dia" varchar(2)
,"tpv_tic" varchar(2)
,"tpv_des1" varchar(36)
,"tpv_des2" varchar(36)
,"tpv_des3" varchar(36)
,"tpv_des4" varchar(36)
,"tpv_des5" varchar(36)
,"tpv_win" varchar(12)
,"tpv_hor" varchar(5)
,"tpv_tel" varchar(12)
,"tpv_tra" varchar(1)
,"tpv_per" double precision
,"tpv_ob" smallint
,"tpv_mov" integer
,"tpv_des6" varchar(36)
,"tpv_des7" varchar(36)
,"tpv_des8" varchar(36)
,"tpv_des9" varchar(36)
,"tpv_des10" varchar(36)
,"tpv_des11" varchar(36)
,"tpv_des12" varchar(36)
,"tpv_plan" varchar(1)
,"tpv_fecc" date
,"tpv_horc" varchar(5)
,"tpv_fecm" date
,"tpv_horm" varchar(5)
);
CREATE TABLE "t71trasl" (
"tpv_doc" integer
,"tpv_num" integer
,"tpv_fec" date
,"tpv_art" integer
,"tpv_des" varchar(30)
,"tpv_can" double precision
,"tpv_pre" double precision
,"tpv_imp" double precision
,"tpv_tar" varchar(10)
,"tpv_cli" integer
,"tpv_tic" varchar(2)
,"tpv_hor" varchar(5)
,"tpv_gru" integer
,"tpv_tur" integer
,"tpv_tra" varchar(1)
,"tpv_plan" varchar(1)
,"tpv_fecc" date
,"tpv_horc" varchar(5)
,"tpv_fecm" date
,"tpv_horm" varchar(5)
);
CREATE TABLE "t72ped" (
"lin_fec" date
,"lin_via" varchar(1)
,"lin_num" integer
,"lin_fec1" date
,"lin_art" integer
,"lin_des" varchar(27)
,"lin_can" double precision
,"lin_can1" double precision
,"lin_ser" double precision
,"lin_env" varchar(2)
,"lin_alb" smallint
,"lin_win" varchar(12)
,"lin_fecc" date
,"lin_horc" varchar(5)
,"lin_fecm" date
,"lin_horm" varchar(5)
);
CREATE TABLE "t72tras" (
"lin_fec" date
,"lin_via" varchar(1)
,"lin_num" integer
,"lin_fec1" date
,"lin_art" integer
,"lin_des" varchar(27)
,"lin_can" double precision
,"lin_can1" double precision
,"lin_ser" double precision
,"lin_env" varchar(2)
,"lin_alb" smallint
,"lin_win" varchar(12)
);
CREATE TABLE "t73alb" (
"tpv_doc" integer
,"tpv_cli" integer
,"tpv_fec" date
,"tpv_nom" varchar(25)
,"tpv_ref" varchar(25)
,"tpv_ser" smallint
,"tpv_ent" smallint
,"tpv_reg" varchar(1)
);
CREATE TABLE "t73albl" (
"tpv_doc" integer
,"tpv_num" integer
,"tpv_fec" date
,"tpv_cli" integer
,"tpv_art" integer
,"tpv_des" varchar(27)
,"tpv_can" double precision
,"tpv_reg" varchar(1)
,"tpv_can1" double precision
,"tpv_pre1" double precision
);
CREATE TABLE "t73tras" (
"tpv_doc" integer
,"tpv_cli" integer
,"tpv_fec" date
,"tpv_nom" varchar(25)
,"tpv_ref" varchar(25)
,"tpv_ser" smallint
,"tpv_ent" smallint
,"tpv_reg" varchar(1)
);
CREATE TABLE "t73trasl" (
"tpv_doc" integer
,"tpv_num" integer
,"tpv_fec" date
,"tpv_cli" integer
,"tpv_art" integer
,"tpv_des" varchar(27)
,"tpv_can" double precision
,"tpv_reg" varchar(1)
,"tpv_can1" double precision
,"tpv_pre1" double precision
);
CREATE TABLE "t80alm" (
"tpv_art" integer
,"tpv_des" varchar(25)
,"tpv_can" double precision
);
CREATE TABLE "t90menc" (
"g_doc" integer
,"g_nom" varchar(40)
,"g_tex1" varchar(80)
,"g_tex2" varchar(80)
,"g_tex3" varchar(80)
,"g_tex4" varchar(80)
,"g_tex5" varchar(80)
,"g_tex6" varchar(80)
,"g_caj" integer
,"g_nomc" varchar(40)
,"g_fec" date
,"g_hor" time
,"g_cajc" integer
,"g_leido" smallint
);
CREATE TABLE "t90trasl" (
"g_doc" integer
,"g_nom" varchar(30)
,"g_res" smallint
,"g_fec" date
,"g_caj" integer
,"g_nomj" varchar(20)
,"g_tip" integer
,"g_env" varchar(1)
);
CREATE TABLE "tpvtemp" (
"tpv_z" integer
,"tpv_doc" integer
,"tpv_num" integer
,"tpv_ser" varchar(10)
,"tpv_fec" date
,"tpv_art" integer
,"tpv_des" varchar(30)
,"tpv_can" double precision
,"tpv_pre" double precision
,"tpv_imp" double precision
,"tpv_cai" integer
,"tpv_cli" integer
,"tpv_hor" varchar(5)
,"tpv_gru" integer
,"tpv_gcai" integer
,"tpv_ten" varchar(1)
,"tpv_term" integer
,"tpv_mes" integer
,"tpv_tur" integer
,"tpv_tra" varchar(1)
,"tpv_any" varchar(5)
,"tpv_des1" varchar(15)
,"tpv_tar" varchar(10)
,"tpv_can1" double precision
,"tpv_pre1" double precision
,"tpv_imp1" double precision
,"tpv_reg" varchar(1)
,"tpv_hor1" time
,"tpv_nom" varchar(30)
,"tpv_des2" varchar(80)
,"tpv_des3" varchar(80)
,"tpv_des4" varchar(80)
,"tpv_des5" varchar(80)
,"tpv_des6" varchar(80)
,"tpv_des7" varchar(80)
,"tpv_des8" varchar(80)
,"tpv_des9" varchar(80)
,"tpv_plan" varchar(1)
,"tpv_fecc" date
,"tpv_horc" varchar(5)
,"tpv_fecm" date
,"tpv_horm" varchar(5)
,"tpv_nomc" varchar(25)
,"tpv_per" double precision
,"tpv_tel" varchar(12)
);
CREATE TABLE "tpw_term" (
"ter_cod" integer
,"ter_nom" varchar(20)
,"ter_ser" smallint
,"ter_cal" integer
,"ter_rcie" smallint
);
CREATE TABLE "tpw_tic_uuid" (
  "uuid" char(36) NOT NULL,
  "tienda" smallint NOT NULL DEFAULT 0,
  "tpv_z" integer NOT NULL,
  "tpv_doc" integer NOT NULL,
  "total" numeric(12,2) NOT NULL DEFAULT 0.00,
  "pagar" numeric(12,2) NOT NULL DEFAULT 0.00,
  "cambio" numeric(12,2) NOT NULL DEFAULT 0.00,
  "tornat" numeric(12,2) NOT NULL DEFAULT 0.00,
  "creat" timestamp NOT NULL,
  "ref" varchar(20) DEFAULT NULL,
  "fec_off" timestamp DEFAULT NULL
);
ALTER TABLE "tpw_tic_uuid" ADD PRIMARY KEY ("uuid");
DROP TABLE IF EXISTS "mail";
DROP TABLE IF EXISTS "mail";
CREATE OR REPLACE VIEW "mail" AS SELECT "gir001"."mail"."g_cod" AS "g_cod", "gir001"."mail"."g_tra" AS "g_tra", "gir001"."mail"."g_rem" AS "g_rem", "gir001"."mail"."g_fec" AS "g_fec", "gir001"."mail"."g_hor" AS "g_hor", "gir001"."mail"."g_des" AS "g_des", "gir001"."mail"."g_er" AS "g_er", "gir001"."mail"."g_tex" AS "g_tex" FROM "gir001"."mail" WHERE "gir001"."mail"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t11alerg";
DROP TABLE IF EXISTS "t11alerg";
CREATE OR REPLACE VIEW "t11alerg" AS SELECT "gir001"."t11alerg"."art_cod" AS "art_cod", "gir001"."t11alerg"."art_ale" AS "art_ale" FROM "gir001"."t11alerg" WHERE "gir001"."t11alerg"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t11art";
DROP TABLE IF EXISTS "t11art";
CREATE OR REPLACE VIEW "t11art" AS SELECT "gir001"."t11art"."art_cod" AS "art_cod", "gir001"."t11art"."art_codp" AS "art_codp", "gir001"."t11art"."art_des" AS "art_des", "gir001"."t11art"."art_gru" AS "art_gru", "gir001"."t11art"."art_ven" AS "art_ven", "gir001"."t11art"."art_cai" AS "art_cai", "gir001"."t11art"."art_iva" AS "art_iva", "gir001"."t11art"."art_cos" AS "art_cos", "gir001"."t11art"."art_st" AS "art_st", "gir001"."t11art"."art_min" AS "art_min", "gir001"."t11art"."art_imag" AS "art_imag", "gir001"."t11art"."art_col" AS "art_col", "gir001"."t11art"."art_pts" AS "art_pts", "gir001"."t11art"."art_pes" AS "art_pes", "gir001"."t11art"."art_conf" AS "art_conf", "gir001"."t11art"."art_bar" AS "art_bar", "gir001"."t11art"."art_dia" AS "art_dia", "gir001"."t11art"."art_imp" AS "art_imp", "gir001"."t11art"."art_tex" AS "art_tex", "gir001"."t11art"."art_bmp" AS "art_bmp", "gir001"."t11art"."art_bmpe" AS "art_bmpe", "gir001"."t11art"."art_texe" AS "art_texe", "gir001"."t11art"."art_tie" AS "art_tie", "gir001"."t11art"."art_bl" AS "art_bl", "gir001"."t11art"."art_pesk" AS "art_pesk" FROM "gir001"."t11art" WHERE "gir001"."t11art"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t11artb";
DROP TABLE IF EXISTS "t11artb";
CREATE OR REPLACE VIEW "t11artb" AS SELECT "gir001"."t11artb"."art_cod" AS "art_cod", "gir001"."t11artb"."art_codm" AS "art_codm", "gir001"."t11artb"."art_des" AS "art_des", "gir001"."t11artb"."art_can" AS "art_can", "gir001"."t11artb"."art_tar" AS "art_tar" FROM "gir001"."t11artb" WHERE "gir001"."t11artb"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t11artm";
DROP TABLE IF EXISTS "t11artm";
CREATE OR REPLACE VIEW "t11artm" AS SELECT "gir001"."t11artm"."art_cod" AS "art_cod", "gir001"."t11artm"."art_codm" AS "art_codm", "gir001"."t11artm"."art_des" AS "art_des", "gir001"."t11artm"."art_can" AS "art_can", "gir001"."t11artm"."art_tar" AS "art_tar" FROM "gir001"."t11artm" WHERE "gir001"."t11artm"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t11artn";
DROP TABLE IF EXISTS "t11artn";
CREATE OR REPLACE VIEW "t11artn" AS SELECT "gir001"."t11artn"."g_cod" AS "g_cod", "gir001"."t11artn"."g_des" AS "g_des", "gir001"."t11artn"."g_cli" AS "g_cli", "gir001"."t11artn"."g_tra" AS "g_tra", "gir001"."t11artn"."g_num" AS "g_num", "gir001"."t11artn"."g_vis" AS "g_vis" FROM "gir001"."t11artn" WHERE "gir001"."t11artn"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t11prom";
DROP TABLE IF EXISTS "t11prom";
CREATE OR REPLACE VIEW "t11prom" AS SELECT "gir001"."t11prom"."art_doc" AS "art_doc", "gir001"."t11prom"."art_nom" AS "art_nom", "gir001"."t11prom"."art_fec" AS "art_fec", "gir001"."t11prom"."art_fec1" AS "art_fec1", "gir001"."t11prom"."art_cod" AS "art_cod", "gir001"."t11prom"."art_cod1" AS "art_cod1", "gir001"."t11prom"."art_gru" AS "art_gru", "gir001"."t11prom"."g_mhori" AS "g_mhori", "gir001"."t11prom"."g_mhorf" AS "g_mhorf", "gir001"."t11prom"."g_thori" AS "g_thori", "gir001"."t11prom"."g_thorf" AS "g_thorf", "gir001"."t11prom"."art_tar" AS "art_tar", "gir001"."t11prom"."art_dto" AS "art_dto" FROM "gir001"."t11prom" WHERE "gir001"."t11prom"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t11tar";
DROP TABLE IF EXISTS "t11tar";
CREATE OR REPLACE VIEW "t11tar" AS SELECT "gir001"."t11tar"."art_cod" AS "art_cod", "gir001"."t11tar"."art_tar" AS "art_tar", "gir001"."t11tar"."pv1" AS "pv1", "gir001"."t11tar"."pv1s" AS "pv1s", "gir001"."t11tar"."dto1" AS "dto1" FROM "gir001"."t11tar" WHERE "gir001"."t11tar"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t11tarpda";
DROP TABLE IF EXISTS "t11tarpda";
CREATE OR REPLACE VIEW "t11tarpda" AS SELECT "gir001"."t11tarpda"."g_cod" AS "g_cod", "gir001"."t11tarpda"."g_des" AS "g_des", "gir001"."t11tarpda"."g_cli" AS "g_cli", "gir001"."t11tarpda"."g_tra" AS "g_tra", "gir001"."t11tarpda"."g_num" AS "g_num" FROM "gir001"."t11tarpda" WHERE "gir001"."t11tarpda"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t12cli";
DROP TABLE IF EXISTS "t12cli";
CREATE OR REPLACE VIEW "t12cli" AS SELECT "gir001"."t12cli"."cli_cod" AS "cli_cod", "gir001"."t12cli"."cli_nom" AS "cli_nom", "gir001"."t12cli"."cli_dom" AS "cli_dom", "gir001"."t12cli"."cli_cpo" AS "cli_cpo", "gir001"."t12cli"."cli_pob" AS "cli_pob", "gir001"."t12cli"."cli_pro" AS "cli_pro", "gir001"."t12cli"."cli_nom1" AS "cli_nom1", "gir001"."t12cli"."cli_dni" AS "cli_dni", "gir001"."t12cli"."cli_alta" AS "cli_alta", "gir001"."t12cli"."cli_fecs" AS "cli_fecs", "gir001"."t12cli"."cli_te1" AS "cli_te1", "gir001"."t12cli"."cli_te2" AS "cli_te2", "gir001"."t12cli"."cli_te3" AS "cli_te3", "gir001"."t12cli"."cli_per" AS "cli_per", "gir001"."t12cli"."cli_max" AS "cli_max", "gir001"."t12cli"."cli_dto" AS "cli_dto", "gir001"."t12cli"."cli_ban" AS "cli_ban", "gir001"."t12cli"."cli_prom" AS "cli_prom", "gir001"."t12cli"."cli_des1" AS "cli_des1", "gir001"."t12cli"."cli_des2" AS "cli_des2", "gir001"."t12cli"."cli_des3" AS "cli_des3", "gir001"."t12cli"."cli_ser" AS "cli_ser", "gir001"."t12cli"."cli_pvp" AS "cli_pvp", "gir001"."t12cli"."cli_va1" AS "cli_va1", "gir001"."t12cli"."cli_va2" AS "cli_va2", "gir001"."t12cli"."cli_fecb" AS "cli_fecb", "gir001"."t12cli"."cli_rdif" AS "cli_rdif", "gir001"."t12cli"."cli_tarf" AS "cli_tarf", "gir001"."t12cli"."cli_mail" AS "cli_mail" FROM "gir001"."t12cli" WHERE "gir001"."t12cli"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t12tras";
DROP TABLE IF EXISTS "t12tras";
CREATE OR REPLACE VIEW "t12tras" AS SELECT "gir001"."t12tras"."cli_cod" AS "cli_cod", "gir001"."t12tras"."cli_nom" AS "cli_nom", "gir001"."t12tras"."cli_dom" AS "cli_dom", "gir001"."t12tras"."cli_cpo" AS "cli_cpo", "gir001"."t12tras"."cli_pob" AS "cli_pob", "gir001"."t12tras"."cli_pro" AS "cli_pro", "gir001"."t12tras"."cli_nom1" AS "cli_nom1", "gir001"."t12tras"."cli_dni" AS "cli_dni", "gir001"."t12tras"."cli_alta" AS "cli_alta", "gir001"."t12tras"."cli_fecs" AS "cli_fecs", "gir001"."t12tras"."cli_te1" AS "cli_te1", "gir001"."t12tras"."cli_te2" AS "cli_te2", "gir001"."t12tras"."cli_te3" AS "cli_te3", "gir001"."t12tras"."cli_per" AS "cli_per", "gir001"."t12tras"."cli_max" AS "cli_max", "gir001"."t12tras"."cli_dto" AS "cli_dto", "gir001"."t12tras"."cli_ban" AS "cli_ban", "gir001"."t12tras"."cli_prom" AS "cli_prom", "gir001"."t12tras"."cli_des1" AS "cli_des1", "gir001"."t12tras"."cli_des2" AS "cli_des2", "gir001"."t12tras"."cli_des3" AS "cli_des3", "gir001"."t12tras"."cli_ser" AS "cli_ser", "gir001"."t12tras"."cli_pvp" AS "cli_pvp", "gir001"."t12tras"."cli_va1" AS "cli_va1", "gir001"."t12tras"."cli_va2" AS "cli_va2", "gir001"."t12tras"."cli_fecb" AS "cli_fecb", "gir001"."t12tras"."cli_rdif" AS "cli_rdif", "gir001"."t12tras"."cli_tarf" AS "cli_tarf", "gir001"."t12tras"."cli_mail" AS "cli_mail" FROM "gir001"."t12tras" WHERE "gir001"."t12tras"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t12tras"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t13hue";
DROP TABLE IF EXISTS "t13hue";
CREATE OR REPLACE VIEW "t13hue" AS SELECT "gir001"."t13hue"."g_cod" AS "g_cod", "gir001"."t13hue"."g_hue1" AS "g_hue1", "gir001"."t13hue"."g_hue2" AS "g_hue2", "gir001"."t13hue"."g_hue3" AS "g_hue3", "gir001"."t13hue"."g_hue4" AS "g_hue4", "gir001"."t13hue"."g_hue5" AS "g_hue5", "gir001"."t13hue"."g_hue6" AS "g_hue6", "gir001"."t13hue"."g_hue7" AS "g_hue7", "gir001"."t13hue"."g_hue8" AS "g_hue8", "gir001"."t13hue"."g_hue9" AS "g_hue9", "gir001"."t13hue"."g_hue10" AS "g_hue10" FROM "gir001"."t13hue" WHERE "gir001"."t13hue"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t13tra";
DROP TABLE IF EXISTS "t13tra";
CREATE OR REPLACE VIEW "t13tra" AS SELECT "gir001"."t13tra"."g_cod" AS "g_cod", "gir001"."t13tra"."g_des" AS "g_des", "gir001"."t13tra"."g_bmp" AS "g_bmp", "gir001"."t13tra"."g_dom" AS "g_dom", "gir001"."t13tra"."g_pob" AS "g_pob", "gir001"."t13tra"."g_te1" AS "g_te1", "gir001"."t13tra"."g_te2" AS "g_te2", "gir001"."t13tra"."g_dni" AS "g_dni", "gir001"."t13tra"."g_cat" AS "g_cat", "gir001"."t13tra"."g_acc" AS "g_acc", "gir001"."t13tra"."g_cla" AS "g_cla", "gir001"."t13tra"."g_act" AS "g_act", "gir001"."t13tra"."g_men" AS "g_men", "gir001"."t13tra"."g_tra" AS "g_tra", "gir001"."t13tra"."g_fec" AS "g_fec", "gir001"."t13tra"."g_hore" AS "g_hore", "gir001"."t13tra"."g_tpv" AS "g_tpv", "gir001"."t13tra"."g_tie" AS "g_tie", "gir001"."t13tra"."g_caj" AS "g_caj", "gir001"."t13tra"."g_alta" AS "g_alta", "gir001"."t13tra"."g_baja" AS "g_baja", "gir001"."t13tra"."cli_va1" AS "cli_va1", "gir001"."t13tra"."cli_va2" AS "cli_va2", "gir001"."t13tra"."g_mail1" AS "g_mail1", "gir001"."t13tra"."g_smtp1" AS "g_smtp1", "gir001"."t13tra"."g_cta1" AS "g_cta1", "gir001"."t13tra"."g_pw1" AS "g_pw1", "gir001"."t13tra"."g_au1" AS "g_au1", "gir001"."t13tra"."g_pop" AS "g_pop", "gir001"."t13tra"."g_ten" AS "g_ten", "gir001"."t13tra"."g_nom" AS "g_nom", "gir001"."t13tra"."g_cc" AS "g_cc", "gir001"."t13tra"."g_cc1" AS "g_cc1" FROM "gir001"."t13tra" WHERE "gir001"."t13tra"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t14iva";
DROP TABLE IF EXISTS "t14iva";
CREATE OR REPLACE VIEW "t14iva" AS SELECT "gir001"."t14iva"."g_cod" AS "g_cod", "gir001"."t14iva"."tpci" AS "tpci", "gir001"."t14iva"."g_cv" AS "g_cv" FROM "gir001"."t14iva" WHERE "gir001"."t14iva"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t15conf";
DROP TABLE IF EXISTS "t15conf";
CREATE OR REPLACE VIEW "t15conf" AS SELECT "gir001"."t15conf"."tpv_tip" AS "tpv_tip", "gir001"."t15conf"."tpv_cai" AS "tpv_cai", "gir001"."t15conf"."tpv_nump" AS "tpv_nump", "gir001"."t15conf"."tpv_pos" AS "tpv_pos", "gir001"."t15conf"."tpv_art" AS "tpv_art", "gir001"."t15conf"."tpv_pan" AS "tpv_pan", "gir001"."t15conf"."tpv_des" AS "tpv_des", "gir001"."t15conf"."tpv_des1" AS "tpv_des1", "gir001"."t15conf"."tpv_des2" AS "tpv_des2", "gir001"."t15conf"."tpv_bmp" AS "tpv_bmp", "gir001"."t15conf"."tpv_col" AS "tpv_col", "gir001"."t15conf"."tpv_bold" AS "tpv_bold", "gir001"."t15conf"."tpv_flat" AS "tpv_flat", "gir001"."t15conf"."tpv_tar" AS "tpv_tar", "gir001"."t15conf"."tpv_pda" AS "tpv_pda", "gir001"."t15conf"."tpv_pda1" AS "tpv_pda1", "gir001"."t15conf"."tpv_pda2" AS "tpv_pda2" FROM "gir001"."t15conf" WHERE "gir001"."t15conf"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t21cab";
DROP TABLE IF EXISTS "t21cab";
CREATE OR REPLACE VIEW "t21cab" AS SELECT "gir001"."t21cab"."tpv_z" AS "tpv_z", "gir001"."t21cab"."tpv_doc" AS "tpv_doc", "gir001"."t21cab"."tpv_fec" AS "tpv_fec", "gir001"."t21cab"."tpv_ser" AS "tpv_ser", "gir001"."t21cab"."tpv_cai" AS "tpv_cai", "gir001"."t21cab"."tpv_nom" AS "tpv_nom", "gir001"."t21cab"."tpv_cli" AS "tpv_cli", "gir001"."t21cab"."tpv_hor" AS "tpv_hor", "gir001"."t21cab"."tpv_tot" AS "tpv_tot", "gir001"."t21cab"."tpv_efe" AS "tpv_efe", "gir001"."t21cab"."tpv_can" AS "tpv_can", "gir001"."t21cab"."tpv_mon" AS "tpv_mon", "gir001"."t21cab"."tpv_tmon" AS "tpv_tmon", "gir001"."t21cab"."tpv_cob" AS "tpv_cob", "gir001"."t21cab"."tpv_ten" AS "tpv_ten", "gir001"."t21cab"."tpv_win" AS "tpv_win", "gir001"."t21cab"."tpv_mes" AS "tpv_mes", "gir001"."t21cab"."tpv_tur" AS "tpv_tur", "gir001"."t21cab"."tpv_tra" AS "tpv_tra", "gir001"."t21cab"."tpv_tot1" AS "tpv_tot1" FROM "gir001"."t21cab" WHERE "gir001"."t21cab"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t21cab"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t21lin";
DROP TABLE IF EXISTS "t21lin";
CREATE OR REPLACE VIEW "t21lin" AS SELECT "gir001"."t21lin"."tpv_z" AS "tpv_z", "gir001"."t21lin"."tpv_doc" AS "tpv_doc", "gir001"."t21lin"."tpv_num" AS "tpv_num", "gir001"."t21lin"."tpv_ser" AS "tpv_ser", "gir001"."t21lin"."tpv_fec" AS "tpv_fec", "gir001"."t21lin"."tpv_art" AS "tpv_art", "gir001"."t21lin"."tpv_des" AS "tpv_des", "gir001"."t21lin"."tpv_can" AS "tpv_can", "gir001"."t21lin"."tpv_pre" AS "tpv_pre", "gir001"."t21lin"."tpv_imp" AS "tpv_imp", "gir001"."t21lin"."tpv_cai" AS "tpv_cai", "gir001"."t21lin"."tpv_cli" AS "tpv_cli", "gir001"."t21lin"."tpv_hor" AS "tpv_hor", "gir001"."t21lin"."tpv_gru" AS "tpv_gru", "gir001"."t21lin"."tpv_gcai" AS "tpv_gcai", "gir001"."t21lin"."tpv_ten" AS "tpv_ten", "gir001"."t21lin"."tpv_term" AS "tpv_term", "gir001"."t21lin"."tpv_mes" AS "tpv_mes", "gir001"."t21lin"."tpv_tur" AS "tpv_tur", "gir001"."t21lin"."tpv_tra" AS "tpv_tra" FROM "gir001"."t21lin" WHERE "gir001"."t21lin"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t21lin"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t21tras";
DROP TABLE IF EXISTS "t21tras";
CREATE OR REPLACE VIEW "t21tras" AS SELECT "gir001"."t21tras"."tpv_z" AS "tpv_z", "gir001"."t21tras"."tpv_doc" AS "tpv_doc", "gir001"."t21tras"."tpv_fec" AS "tpv_fec", "gir001"."t21tras"."tpv_ser" AS "tpv_ser", "gir001"."t21tras"."tpv_cai" AS "tpv_cai", "gir001"."t21tras"."tpv_nom" AS "tpv_nom", "gir001"."t21tras"."tpv_cli" AS "tpv_cli", "gir001"."t21tras"."tpv_hor" AS "tpv_hor", "gir001"."t21tras"."tpv_tot" AS "tpv_tot", "gir001"."t21tras"."tpv_efe" AS "tpv_efe", "gir001"."t21tras"."tpv_can" AS "tpv_can", "gir001"."t21tras"."tpv_mon" AS "tpv_mon", "gir001"."t21tras"."tpv_tmon" AS "tpv_tmon", "gir001"."t21tras"."tpv_cob" AS "tpv_cob", "gir001"."t21tras"."tpv_ten" AS "tpv_ten", "gir001"."t21tras"."tpv_win" AS "tpv_win", "gir001"."t21tras"."tpv_mes" AS "tpv_mes", "gir001"."t21tras"."tpv_tur" AS "tpv_tur", "gir001"."t21tras"."tpv_tra" AS "tpv_tra" FROM "gir001"."t21tras" WHERE "gir001"."t21tras"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t21tras"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t21trasl";
DROP TABLE IF EXISTS "t21trasl";
CREATE OR REPLACE VIEW "t21trasl" AS SELECT "gir001"."t21trasl"."tpv_z" AS "tpv_z", "gir001"."t21trasl"."tpv_doc" AS "tpv_doc", "gir001"."t21trasl"."tpv_num" AS "tpv_num", "gir001"."t21trasl"."tpv_ser" AS "tpv_ser", "gir001"."t21trasl"."tpv_fec" AS "tpv_fec", "gir001"."t21trasl"."tpv_art" AS "tpv_art", "gir001"."t21trasl"."tpv_des" AS "tpv_des", "gir001"."t21trasl"."tpv_can" AS "tpv_can", "gir001"."t21trasl"."tpv_pre" AS "tpv_pre", "gir001"."t21trasl"."tpv_imp" AS "tpv_imp", "gir001"."t21trasl"."tpv_cai" AS "tpv_cai", "gir001"."t21trasl"."tpv_cli" AS "tpv_cli", "gir001"."t21trasl"."tpv_hor" AS "tpv_hor", "gir001"."t21trasl"."tpv_gru" AS "tpv_gru", "gir001"."t21trasl"."tpv_gcai" AS "tpv_gcai", "gir001"."t21trasl"."tpv_ten" AS "tpv_ten", "gir001"."t21trasl"."tpv_term" AS "tpv_term", "gir001"."t21trasl"."tpv_mes" AS "tpv_mes", "gir001"."t21trasl"."tpv_tur" AS "tpv_tur", "gir001"."t21trasl"."tpv_tra" AS "tpv_tra" FROM "gir001"."t21trasl" WHERE "gir001"."t21trasl"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t21trasl"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t22cob";
DROP TABLE IF EXISTS "t22cob";
CREATE OR REPLACE VIEW "t22cob" AS SELECT "gir001"."t22cob"."tpv_z" AS "tpv_z", "gir001"."t22cob"."tpv_doc" AS "tpv_doc", "gir001"."t22cob"."tpv_fec" AS "tpv_fec", "gir001"."t22cob"."tpv_ser" AS "tpv_ser", "gir001"."t22cob"."tpv_cai" AS "tpv_cai", "gir001"."t22cob"."tpv_nom" AS "tpv_nom", "gir001"."t22cob"."tpv_cli" AS "tpv_cli", "gir001"."t22cob"."tpv_hor" AS "tpv_hor", "gir001"."t22cob"."tpv_tot" AS "tpv_tot", "gir001"."t22cob"."tpv_efe" AS "tpv_efe", "gir001"."t22cob"."tpv_can" AS "tpv_can", "gir001"."t22cob"."tpv_mon" AS "tpv_mon", "gir001"."t22cob"."tpv_tmon" AS "tpv_tmon", "gir001"."t22cob"."tpv_cob" AS "tpv_cob", "gir001"."t22cob"."tpv_ten" AS "tpv_ten", "gir001"."t22cob"."tpv_win" AS "tpv_win", "gir001"."t22cob"."tpv_mes" AS "tpv_mes", "gir001"."t22cob"."tpv_tur" AS "tpv_tur", "gir001"."t22cob"."tpv_tra" AS "tpv_tra" FROM "gir001"."t22cob" WHERE "gir001"."t22cob"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t22cob"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t22pcab";
DROP TABLE IF EXISTS "t22pcab";
CREATE OR REPLACE VIEW "t22pcab" AS SELECT "gir001"."t22pcab"."tpv_z" AS "tpv_z", "gir001"."t22pcab"."tpv_doc" AS "tpv_doc", "gir001"."t22pcab"."tpv_fec" AS "tpv_fec", "gir001"."t22pcab"."tpv_ser" AS "tpv_ser", "gir001"."t22pcab"."tpv_cai" AS "tpv_cai", "gir001"."t22pcab"."tpv_nom" AS "tpv_nom", "gir001"."t22pcab"."tpv_cli" AS "tpv_cli", "gir001"."t22pcab"."tpv_hor" AS "tpv_hor", "gir001"."t22pcab"."tpv_tot" AS "tpv_tot", "gir001"."t22pcab"."tpv_efe" AS "tpv_efe", "gir001"."t22pcab"."tpv_can" AS "tpv_can", "gir001"."t22pcab"."tpv_mon" AS "tpv_mon", "gir001"."t22pcab"."tpv_tmon" AS "tpv_tmon", "gir001"."t22pcab"."tpv_cob" AS "tpv_cob", "gir001"."t22pcab"."tpv_ten" AS "tpv_ten", "gir001"."t22pcab"."tpv_win" AS "tpv_win", "gir001"."t22pcab"."tpv_mes" AS "tpv_mes", "gir001"."t22pcab"."tpv_tur" AS "tpv_tur", "gir001"."t22pcab"."tpv_tra" AS "tpv_tra" FROM "gir001"."t22pcab" WHERE "gir001"."t22pcab"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t22pcab"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t22plin";
DROP TABLE IF EXISTS "t22plin";
CREATE OR REPLACE VIEW "t22plin" AS SELECT "gir001"."t22plin"."tpv_z" AS "tpv_z", "gir001"."t22plin"."tpv_doc" AS "tpv_doc", "gir001"."t22plin"."tpv_num" AS "tpv_num", "gir001"."t22plin"."tpv_ser" AS "tpv_ser", "gir001"."t22plin"."tpv_fec" AS "tpv_fec", "gir001"."t22plin"."tpv_art" AS "tpv_art", "gir001"."t22plin"."tpv_des" AS "tpv_des", "gir001"."t22plin"."tpv_can" AS "tpv_can", "gir001"."t22plin"."tpv_pre" AS "tpv_pre", "gir001"."t22plin"."tpv_imp" AS "tpv_imp", "gir001"."t22plin"."tpv_cai" AS "tpv_cai", "gir001"."t22plin"."tpv_cli" AS "tpv_cli", "gir001"."t22plin"."tpv_hor" AS "tpv_hor", "gir001"."t22plin"."tpv_gru" AS "tpv_gru", "gir001"."t22plin"."tpv_gcai" AS "tpv_gcai", "gir001"."t22plin"."tpv_ten" AS "tpv_ten", "gir001"."t22plin"."tpv_term" AS "tpv_term", "gir001"."t22plin"."tpv_mes" AS "tpv_mes", "gir001"."t22plin"."tpv_tur" AS "tpv_tur", "gir001"."t22plin"."tpv_tra" AS "tpv_tra", "gir001"."t22plin"."tpv_des2" AS "tpv_des2", "gir001"."t22plin"."tpv_des3" AS "tpv_des3", "gir001"."t22plin"."tpv_des4" AS "tpv_des4", "gir001"."t22plin"."tpv_des5" AS "tpv_des5" FROM "gir001"."t22plin" WHERE "gir001"."t22plin"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t22plin"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t23sal";
DROP TABLE IF EXISTS "t23sal";
CREATE OR REPLACE VIEW "t23sal" AS SELECT "gir001"."t23sal"."num_z" AS "num_z", "gir001"."t23sal"."num_fec" AS "num_fec", "gir001"."t23sal"."num_hor" AS "num_hor", "gir001"."t23sal"."num_cai" AS "num_cai", "gir001"."t23sal"."num_ape" AS "num_ape", "gir001"."t23sal"."tot_cai" AS "tot_cai", "gir001"."t23sal"."num_tic" AS "num_tic", "gir001"."t23sal"."num_pend" AS "num_pend", "gir001"."t23sal"."tic_tot" AS "tic_tot", "gir001"."t23sal"."tic_zant" AS "tic_zant", "gir001"."t23sal"."tic_cre" AS "tic_cre", "gir001"."t23sal"."tic_sal" AS "tic_sal", "gir001"."t23sal"."tot_sal" AS "tot_sal", "gir001"."t23sal"."tic_can" AS "tic_can", "gir001"."t23sal"."tic_cua" AS "tic_cua", "gir001"."t23sal"."tic_canc" AS "tic_canc", "gir001"."t23sal"."tic_efe" AS "tic_efe", "gir001"."t23sal"."num_cal" AS "num_cal" FROM "gir001"."t23sal" WHERE "gir001"."t23sal"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t23sal"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t24cie";
DROP TABLE IF EXISTS "t24cie";
CREATE OR REPLACE VIEW "t24cie" AS SELECT "gir001"."t24cie"."num_z" AS "num_z", "gir001"."t24cie"."num_fec" AS "num_fec", "gir001"."t24cie"."num_hor" AS "num_hor", "gir001"."t24cie"."num_cai" AS "num_cai", "gir001"."t24cie"."num_ape" AS "num_ape", "gir001"."t24cie"."tot_cai" AS "tot_cai", "gir001"."t24cie"."num_tic" AS "num_tic", "gir001"."t24cie"."num_pend" AS "num_pend", "gir001"."t24cie"."tic_tot" AS "tic_tot", "gir001"."t24cie"."tic_zant" AS "tic_zant", "gir001"."t24cie"."tic_cre" AS "tic_cre", "gir001"."t24cie"."tic_sal" AS "tic_sal", "gir001"."t24cie"."tot_sal" AS "tot_sal", "gir001"."t24cie"."tic_can" AS "tic_can", "gir001"."t24cie"."tic_cua" AS "tic_cua", "gir001"."t24cie"."tic_canc" AS "tic_canc", "gir001"."t24cie"."tic_por" AS "tic_por", "gir001"."t24cie"."em_01" AS "em_01", "gir001"."t24cie"."em_02" AS "em_02", "gir001"."t24cie"."em_05" AS "em_05", "gir001"."t24cie"."em_10" AS "em_10", "gir001"."t24cie"."em_20" AS "em_20", "gir001"."t24cie"."em_50" AS "em_50", "gir001"."t24cie"."em_e1" AS "em_e1", "gir001"."t24cie"."em_e2" AS "em_e2", "gir001"."t24cie"."em_e5" AS "em_e5", "gir001"."t24cie"."em_e10" AS "em_e10", "gir001"."t24cie"."em_e20" AS "em_e20", "gir001"."t24cie"."em_e50" AS "em_e50", "gir001"."t24cie"."em_e100" AS "em_e100", "gir001"."t24cie"."em_e200" AS "em_e200", "gir001"."t24cie"."em_01c" AS "em_01c", "gir001"."t24cie"."em_02c" AS "em_02c", "gir001"."t24cie"."em_05c" AS "em_05c", "gir001"."t24cie"."em_10c" AS "em_10c", "gir001"."t24cie"."em_20c" AS "em_20c", "gir001"."t24cie"."em_50c" AS "em_50c", "gir001"."t24cie"."em_e1c" AS "em_e1c", "gir001"."t24cie"."em_e2c" AS "em_e2c", "gir001"."t24cie"."em_e5c" AS "em_e5c", "gir001"."t24cie"."em_e10c" AS "em_e10c", "gir001"."t24cie"."em_e20c" AS "em_e20c", "gir001"."t24cie"."em_e50c" AS "em_e50c", "gir001"."t24cie"."em_e100c" AS "em_e100c", "gir001"."t24cie"."em_e200c" AS "em_e200c", "gir001"."t24cie"."tic_cua1" AS "tic_cua1", "gir001"."t24cie"."tic_des" AS "tic_des", "gir001"."t24cie"."tic_opt" AS "tic_opt", "gir001"."t24cie"."tic_impt" AS "tic_impt", "gir001"."t24cie"."tic_dest" AS "tic_dest", "gir001"."t24cie"."tic_tarj" AS "tic_tarj", "gir001"."t24cie"."tic_efe" AS "tic_efe" FROM "gir001"."t24cie" WHERE "gir001"."t24cie"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t24cie"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t24tras";
DROP TABLE IF EXISTS "t24tras";
CREATE OR REPLACE VIEW "t24tras" AS SELECT "gir001"."t24tras"."num_z" AS "num_z", "gir001"."t24tras"."num_fec" AS "num_fec", "gir001"."t24tras"."num_hor" AS "num_hor", "gir001"."t24tras"."num_cai" AS "num_cai", "gir001"."t24tras"."num_ape" AS "num_ape", "gir001"."t24tras"."tot_cai" AS "tot_cai", "gir001"."t24tras"."num_tic" AS "num_tic", "gir001"."t24tras"."num_pend" AS "num_pend", "gir001"."t24tras"."tic_tot" AS "tic_tot", "gir001"."t24tras"."tic_zant" AS "tic_zant", "gir001"."t24tras"."tic_cre" AS "tic_cre", "gir001"."t24tras"."tic_sal" AS "tic_sal", "gir001"."t24tras"."tot_sal" AS "tot_sal", "gir001"."t24tras"."tic_can" AS "tic_can", "gir001"."t24tras"."tic_cua" AS "tic_cua", "gir001"."t24tras"."tic_canc" AS "tic_canc", "gir001"."t24tras"."tic_por" AS "tic_por", "gir001"."t24tras"."em_01" AS "em_01", "gir001"."t24tras"."em_02" AS "em_02", "gir001"."t24tras"."em_05" AS "em_05", "gir001"."t24tras"."em_10" AS "em_10", "gir001"."t24tras"."em_20" AS "em_20", "gir001"."t24tras"."em_50" AS "em_50", "gir001"."t24tras"."em_e1" AS "em_e1", "gir001"."t24tras"."em_e2" AS "em_e2", "gir001"."t24tras"."em_e5" AS "em_e5", "gir001"."t24tras"."em_e10" AS "em_e10", "gir001"."t24tras"."em_e20" AS "em_e20", "gir001"."t24tras"."em_e50" AS "em_e50", "gir001"."t24tras"."em_e100" AS "em_e100", "gir001"."t24tras"."em_e200" AS "em_e200", "gir001"."t24tras"."em_01c" AS "em_01c", "gir001"."t24tras"."em_02c" AS "em_02c", "gir001"."t24tras"."em_05c" AS "em_05c", "gir001"."t24tras"."em_10c" AS "em_10c", "gir001"."t24tras"."em_20c" AS "em_20c", "gir001"."t24tras"."em_50c" AS "em_50c", "gir001"."t24tras"."em_e1c" AS "em_e1c", "gir001"."t24tras"."em_e2c" AS "em_e2c", "gir001"."t24tras"."em_e5c" AS "em_e5c", "gir001"."t24tras"."em_e10c" AS "em_e10c", "gir001"."t24tras"."em_e20c" AS "em_e20c", "gir001"."t24tras"."em_e50c" AS "em_e50c", "gir001"."t24tras"."em_e100c" AS "em_e100c", "gir001"."t24tras"."em_e200c" AS "em_e200c", "gir001"."t24tras"."tic_cua1" AS "tic_cua1", "gir001"."t24tras"."tic_des" AS "tic_des", "gir001"."t24tras"."tic_opt" AS "tic_opt", "gir001"."t24tras"."tic_impt" AS "tic_impt", "gir001"."t24tras"."tic_dest" AS "tic_dest", "gir001"."t24tras"."tic_tarj" AS "tic_tarj", "gir001"."t24tras"."tic_efe" AS "tic_efe" FROM "gir001"."t24tras" WHERE "gir001"."t24tras"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t24tras"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t31ven";
DROP TABLE IF EXISTS "t31ven";
CREATE OR REPLACE VIEW "t31ven" AS SELECT "gir001"."t31ven"."g_cod" AS "g_cod", "gir001"."t31ven"."g_des" AS "g_des" FROM "gir001"."t31ven" WHERE "gir001"."t31ven"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t32cai";
DROP TABLE IF EXISTS "t32cai";
CREATE OR REPLACE VIEW "t32cai" AS SELECT "gir001"."t32cai"."g_cod" AS "g_cod", "gir001"."t32cai"."g_des" AS "g_des", "gir001"."t32cai"."g_iva" AS "g_iva", "gir001"."t32cai"."g_cv" AS "g_cv" FROM "gir001"."t32cai" WHERE "gir001"."t32cai"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t33pan";
DROP TABLE IF EXISTS "t33pan";
CREATE OR REPLACE VIEW "t33pan" AS SELECT "gir001"."t33pan"."g_cod" AS "g_cod", "gir001"."t33pan"."g_des" AS "g_des", "gir001"."t33pan"."g_bmp" AS "g_bmp", "gir001"."t33pan"."g_pos" AS "g_pos" FROM "gir001"."t33pan" WHERE "gir001"."t33pan"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t33panpda";
DROP TABLE IF EXISTS "t33panpda";
CREATE OR REPLACE VIEW "t33panpda" AS SELECT "gir001"."t33panpda"."g_cod" AS "g_cod", "gir001"."t33panpda"."g_des" AS "g_des", "gir001"."t33panpda"."g_des1" AS "g_des1", "gir001"."t33panpda"."g_bmp" AS "g_bmp", "gir001"."t33panpda"."g_pos" AS "g_pos" FROM "gir001"."t33panpda" WHERE "gir001"."t33panpda"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t34mes";
DROP TABLE IF EXISTS "t34mes";
CREATE OR REPLACE VIEW "t34mes" AS SELECT "gir001"."t34mes"."g_cod" AS "g_cod", "gir001"."t34mes"."g_des" AS "g_des", "gir001"."t34mes"."g_imp" AS "g_imp", "gir001"."t34mes"."g_col" AS "g_col", "gir001"."t34mes"."g_oc" AS "g_oc" FROM "gir001"."t34mes" WHERE "gir001"."t34mes"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t41tip";
DROP TABLE IF EXISTS "t41tip";
CREATE OR REPLACE VIEW "t41tip" AS SELECT "gir001"."t41tip"."g_cod" AS "g_cod", "gir001"."t41tip"."g_des" AS "g_des", "gir001"."t41tip"."g_tip" AS "g_tip", "gir001"."t41tip"."g_cob" AS "g_cob", "gir001"."t41tip"."g_sal" AS "g_sal", "gir001"."t41tip"."g_cobt" AS "g_cobt", "gir001"."t41tip"."g_bmp" AS "g_bmp", "gir001"."t41tip"."g_cli" AS "g_cli", "gir001"."t41tip"."g_val" AS "g_val", "gir001"."t41tip"."g_enc" AS "g_enc" FROM "gir001"."t41tip" WHERE "gir001"."t41tip"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t42mov";
DROP TABLE IF EXISTS "t42mov";
CREATE OR REPLACE VIEW "t42mov" AS SELECT "gir001"."t42mov"."g_numz" AS "g_numz", "gir001"."t42mov"."g_doc" AS "g_doc", "gir001"."t42mov"."g_fec" AS "g_fec", "gir001"."t42mov"."g_hor" AS "g_hor", "gir001"."t42mov"."g_cod" AS "g_cod", "gir001"."t42mov"."g_des" AS "g_des", "gir001"."t42mov"."g_nom" AS "g_nom", "gir001"."t42mov"."g_imp" AS "g_imp", "gir001"."t42mov"."g_cli" AS "g_cli", "gir001"."t42mov"."g_nomc" AS "g_nomc", "gir001"."t42mov"."g_caj" AS "g_caj", "gir001"."t42mov"."g_nomj" AS "g_nomj", "gir001"."t42mov"."g_tip" AS "g_tip", "gir001"."t42mov"."g_tot" AS "g_tot", "gir001"."t42mov"."g_sal" AS "g_sal", "gir001"."t42mov"."g_pag" AS "g_pag", "gir001"."t42mov"."g_any" AS "g_any", "gir001"."t42mov"."g_tra" AS "g_tra" FROM "gir001"."t42mov" WHERE "gir001"."t42mov"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t42mov"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t42tras";
DROP TABLE IF EXISTS "t42tras";
CREATE OR REPLACE VIEW "t42tras" AS SELECT "gir001"."t42tras"."g_numz" AS "g_numz", "gir001"."t42tras"."g_doc" AS "g_doc", "gir001"."t42tras"."g_fec" AS "g_fec", "gir001"."t42tras"."g_hor" AS "g_hor", "gir001"."t42tras"."g_cod" AS "g_cod", "gir001"."t42tras"."g_des" AS "g_des", "gir001"."t42tras"."g_nom" AS "g_nom", "gir001"."t42tras"."g_imp" AS "g_imp", "gir001"."t42tras"."g_cli" AS "g_cli", "gir001"."t42tras"."g_nomc" AS "g_nomc", "gir001"."t42tras"."g_caj" AS "g_caj", "gir001"."t42tras"."g_nomj" AS "g_nomj", "gir001"."t42tras"."g_tip" AS "g_tip", "gir001"."t42tras"."g_tot" AS "g_tot", "gir001"."t42tras"."g_sal" AS "g_sal", "gir001"."t42tras"."g_pag" AS "g_pag", "gir001"."t42tras"."g_any" AS "g_any", "gir001"."t42tras"."g_tra" AS "g_tra" FROM "gir001"."t42tras" WHERE "gir001"."t42tras"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t42tras"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t43tex";
DROP TABLE IF EXISTS "t43tex";
CREATE OR REPLACE VIEW "t43tex" AS SELECT "gir001"."t43tex"."g_pant" AS "g_pant", "gir001"."t43tex"."g_pos" AS "g_pos", "gir001"."t43tex"."g_cod" AS "g_cod", "gir001"."t43tex"."g_des" AS "g_des", "gir001"."t43tex"."g_bmp" AS "g_bmp", "gir001"."t43tex"."g_prov" AS "g_prov" FROM "gir001"."t43tex" WHERE "gir001"."t43tex"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t43texn";
DROP TABLE IF EXISTS "t43texn";
CREATE OR REPLACE VIEW "t43texn" AS SELECT "gir001"."t43texn"."g_cod" AS "g_cod", "gir001"."t43texn"."g_des" AS "g_des", "gir001"."t43texn"."g_bmp" AS "g_bmp", "gir001"."t43texn"."g_prov" AS "g_prov" FROM "gir001"."t43texn" WHERE "gir001"."t43texn"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t44cre";
DROP TABLE IF EXISTS "t44cre";
CREATE OR REPLACE VIEW "t44cre" AS SELECT "gir001"."t44cre"."g_numz" AS "g_numz", "gir001"."t44cre"."g_doc" AS "g_doc", "gir001"."t44cre"."g_fec" AS "g_fec", "gir001"."t44cre"."g_hor" AS "g_hor", "gir001"."t44cre"."g_cod" AS "g_cod", "gir001"."t44cre"."g_des" AS "g_des", "gir001"."t44cre"."g_nom" AS "g_nom", "gir001"."t44cre"."g_imp" AS "g_imp", "gir001"."t44cre"."g_cli" AS "g_cli", "gir001"."t44cre"."g_nomc" AS "g_nomc", "gir001"."t44cre"."g_caj" AS "g_caj", "gir001"."t44cre"."g_nomj" AS "g_nomj", "gir001"."t44cre"."g_tip" AS "g_tip", "gir001"."t44cre"."g_tot" AS "g_tot", "gir001"."t44cre"."g_sal" AS "g_sal", "gir001"."t44cre"."g_pag" AS "g_pag", "gir001"."t44cre"."g_any" AS "g_any", "gir001"."t44cre"."g_tra" AS "g_tra" FROM "gir001"."t44cre" WHERE "gir001"."t44cre"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t44tras";
DROP TABLE IF EXISTS "t44tras";
CREATE OR REPLACE VIEW "t44tras" AS SELECT "gir001"."t44tras"."g_numz" AS "g_numz", "gir001"."t44tras"."g_doc" AS "g_doc", "gir001"."t44tras"."g_fec" AS "g_fec", "gir001"."t44tras"."g_hor" AS "g_hor", "gir001"."t44tras"."g_cod" AS "g_cod", "gir001"."t44tras"."g_des" AS "g_des", "gir001"."t44tras"."g_nom" AS "g_nom", "gir001"."t44tras"."g_imp" AS "g_imp", "gir001"."t44tras"."g_cli" AS "g_cli", "gir001"."t44tras"."g_nomc" AS "g_nomc", "gir001"."t44tras"."g_caj" AS "g_caj", "gir001"."t44tras"."g_nomj" AS "g_nomj", "gir001"."t44tras"."g_tip" AS "g_tip", "gir001"."t44tras"."g_tot" AS "g_tot", "gir001"."t44tras"."g_sal" AS "g_sal", "gir001"."t44tras"."g_pag" AS "g_pag", "gir001"."t44tras"."g_any" AS "g_any", "gir001"."t44tras"."g_tra" AS "g_tra" FROM "gir001"."t44tras" WHERE "gir001"."t44tras"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t44tras"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t49turno";
DROP TABLE IF EXISTS "t49turno";
CREATE OR REPLACE VIEW "t49turno" AS SELECT "gir001"."t49turno"."g_cod" AS "g_cod", "gir001"."t49turno"."g_des" AS "g_des", "gir001"."t49turno"."g_hori" AS "g_hori", "gir001"."t49turno"."g_horf" AS "g_horf" FROM "gir001"."t49turno" WHERE "gir001"."t49turno"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t51emp";
DROP TABLE IF EXISTS "t51emp";
CREATE OR REPLACE VIEW "t51emp" AS SELECT "gir001"."t51emp"."em_cod" AS "em_cod", "gir001"."t51emp"."em_tpv" AS "em_tpv", "gir001"."t51emp"."em_cab1" AS "em_cab1", "gir001"."t51emp"."em_lin1" AS "em_lin1", "gir001"."t51emp"."em_imp" AS "em_imp" FROM "gir001"."t51emp" WHERE "gir001"."t51emp"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t52acc";
DROP TABLE IF EXISTS "t52acc";
CREATE OR REPLACE VIEW "t52acc" AS SELECT "gir001"."t52acc"."em_dir" AS "em_dir", "gir001"."t52acc"."em_ser" AS "em_ser", "gir001"."t52acc"."em_any" AS "em_any", "gir001"."t52acc"."em_idi" AS "em_idi", "gir001"."t52acc"."em_imp" AS "em_imp", "gir001"."t52acc"."em_hor" AS "em_hor", "gir001"."t52acc"."em_cli" AS "em_cli", "gir001"."t52acc"."em_tar" AS "em_tar", "gir001"."t52acc"."em_ntar" AS "em_ntar", "gir001"."t52acc"."em_bal" AS "em_bal", "gir001"."t52acc"."em_dep" AS "em_dep", "gir001"."t52acc"."em_vis" AS "em_vis", "gir001"."t52acc"."em_port" AS "em_port", "gir001"."t52acc"."em_din" AS "em_din", "gir001"."t52acc"."em_max" AS "em_max", "gir001"."t52acc"."em_pag" AS "em_pag", "gir001"."t52acc"."em_cie" AS "em_cie", "gir001"."t52acc"."em_portb" AS "em_portb", "gir001"."t52acc"."em_tvis" AS "em_tvis", "gir001"."t52acc"."em_v1" AS "em_v1", "gir001"."t52acc"."em_v2" AS "em_v2", "gir001"."t52acc"."em_ap" AS "em_ap", "gir001"."t52acc"."em_pagc" AS "em_pagc", "gir001"."t52acc"."em_caj" AS "em_caj", "gir001"."t52acc"."em_mes" AS "em_mes", "gir001"."t52acc"."em_mdes" AS "em_mdes", "gir001"."t52acc"."em_cta" AS "em_cta", "gir001"."t52acc"."em_com" AS "em_com", "gir001"."t52acc"."em_pres" AS "em_pres", "gir001"."t52acc"."em_conf" AS "em_conf", "gir001"."t52acc"."em_tcie" AS "em_tcie", "gir001"."t52acc"."em_can" AS "em_can", "gir001"."t52acc"."em_st" AS "em_st", "gir001"."t52acc"."em_aper" AS "em_aper", "gir001"."t52acc"."em_dev" AS "em_dev", "gir001"."t52acc"."em_rcie" AS "em_rcie", "gir001"."t52acc"."em_dia" AS "em_dia", "gir001"."t52acc"."em_impz" AS "em_impz", "gir001"."t52acc"."em_au" AS "em_au", "gir001"."t52acc"."em_env" AS "em_env", "gir001"."t52acc"."em_pc" AS "em_pc", "gir001"."t52acc"."em_sep" AS "em_sep", "gir001"."t52acc"."em_cob" AS "em_cob", "gir001"."t52acc"."em_bor" AS "em_bor", "gir001"."t52acc"."em_tot" AS "em_tot", "gir001"."t52acc"."em_art" AS "em_art", "gir001"."t52acc"."em_path" AS "em_path", "gir001"."t52acc"."em_win" AS "em_win", "gir001"."t52acc"."em_ttic" AS "em_ttic", "gir001"."t52acc"."em_hue" AS "em_hue", "gir001"."t52acc"."em_ped" AS "em_ped", "gir001"."t52acc"."em_rdif" AS "em_rdif", "gir001"."t52acc"."em_clif" AS "em_clif", "gir001"."t52acc"."em_act" AS "em_act", "gir001"."t52acc"."em_ftp" AS "em_ftp", "gir001"."t52acc"."em_cash" AS "em_cash", "gir001"."t52acc"."em_encc" AS "em_encc", "gir001"."t52acc"."em_enco" AS "em_enco", "gir001"."t52acc"."em_rfid" AS "em_rfid", "gir001"."t52acc"."em_tpvpc" AS "em_tpvpc", "gir001"."t52acc"."em_pvp" AS "em_pvp" FROM "gir001"."t52acc" WHERE "gir001"."t52acc"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t52alerg";
DROP TABLE IF EXISTS "t52alerg";
CREATE OR REPLACE VIEW "t52alerg" AS SELECT "gir001"."t52alerg"."em_cod" AS "em_cod" FROM "gir001"."t52alerg" WHERE "gir001"."t52alerg"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t60pres";
DROP TABLE IF EXISTS "t60pres";
CREATE OR REPLACE VIEW "t60pres" AS SELECT "gir001"."t60pres"."g_cod" AS "g_cod", "gir001"."t60pres"."g_fec" AS "g_fec", "gir001"."t60pres"."g_hore" AS "g_hore", "gir001"."t60pres"."g_hors" AS "g_hors", "gir001"."t60pres"."g_des" AS "g_des", "gir001"."t60pres"."g_act" AS "g_act" FROM "gir001"."t60pres" WHERE "gir001"."t60pres"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t60pres"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t61apc3";
DROP TABLE IF EXISTS "t61apc3";
CREATE OR REPLACE VIEW "t61apc3" AS SELECT "gir001"."t61apc3"."g_doc" AS "g_doc", "gir001"."t61apc3"."g_cod" AS "g_cod", "gir001"."t61apc3"."g_des" AS "g_des", "gir001"."t61apc3"."g_feci" AS "g_feci", "gir001"."t61apc3"."g_fecf" AS "g_fecf", "gir001"."t61apc3"."g_t1" AS "g_t1", "gir001"."t61apc3"."g_t2" AS "g_t2", "gir001"."t61apc3"."g_est" AS "g_est", "gir001"."t61apc3"."g_sn" AS "g_sn", "gir001"."t61apc3"."g_mt" AS "g_mt", "gir001"."t61apc3"."g_z" AS "g_z", "gir001"."t61apc3"."g_fec" AS "g_fec", "gir001"."t61apc3"."g_caj" AS "g_caj", "gir001"."t61apc3"."g_nomj" AS "g_nomj", "gir001"."t61apc3"."g_com" AS "g_com", "gir001"."t61apc3"."g_hor" AS "g_hor", "gir001"."t61apc3"."g_ntem" AS "g_ntem", "gir001"."t61apc3"."g_dep" AS "g_dep", "gir001"."t61apc3"."g_tra" AS "g_tra", "gir001"."t61apc3"."g_inci" AS "g_inci" FROM "gir001"."t61apc3" WHERE "gir001"."t61apc3"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t70encl";
DROP TABLE IF EXISTS "t70encl";
CREATE OR REPLACE VIEW "t70encl" AS SELECT "gir001"."t70encl"."tpv_cli" AS "tpv_cli", "gir001"."t70encl"."tpv_tra" AS "tpv_tra", "gir001"."t70encl"."tpv_dia" AS "tpv_dia", "gir001"."t70encl"."tpv_num" AS "tpv_num", "gir001"."t70encl"."tpv_art" AS "tpv_art", "gir001"."t70encl"."tpv_des" AS "tpv_des", "gir001"."t70encl"."tpv_can" AS "tpv_can", "gir001"."t70encl"."tpv_pre" AS "tpv_pre", "gir001"."t70encl"."tpv_imp" AS "tpv_imp", "gir001"."t70encl"."tpv_tar" AS "tpv_tar", "gir001"."t70encl"."tpv_hor" AS "tpv_hor", "gir001"."t70encl"."tpv_ex" AS "tpv_ex", "gir001"."t70encl"."tpv_can1" AS "tpv_can1", "gir001"."t70encl"."tpv_fec1" AS "tpv_fec1", "gir001"."t70encl"."tpv_fec2" AS "tpv_fec2", "gir001"."t70encl"."tpv_cai" AS "tpv_cai", "gir001"."t70encl"."tpv_nom" AS "tpv_nom", "gir001"."t70encl"."tpv_fes" AS "tpv_fes", "gir001"."t70encl"."tpv_tur" AS "tpv_tur" FROM "gir001"."t70encl" WHERE "gir001"."t70encl"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t71enc";
DROP TABLE IF EXISTS "t71enc";
CREATE OR REPLACE VIEW "t71enc" AS SELECT "gir001"."t71enc"."tpv_doc" AS "tpv_doc", "gir001"."t71enc"."tpv_cli" AS "tpv_cli", "gir001"."t71enc"."tpv_fec" AS "tpv_fec", "gir001"."t71enc"."tpv_cai" AS "tpv_cai", "gir001"."t71enc"."tpv_nom" AS "tpv_nom", "gir001"."t71enc"."tpv_nomc" AS "tpv_nomc", "gir001"."t71enc"."tpv_tot" AS "tpv_tot", "gir001"."t71enc"."tpv_efe" AS "tpv_efe", "gir001"."t71enc"."tpv_dia" AS "tpv_dia", "gir001"."t71enc"."tpv_tic" AS "tpv_tic", "gir001"."t71enc"."tpv_des1" AS "tpv_des1", "gir001"."t71enc"."tpv_des2" AS "tpv_des2", "gir001"."t71enc"."tpv_des3" AS "tpv_des3", "gir001"."t71enc"."tpv_des4" AS "tpv_des4", "gir001"."t71enc"."tpv_des5" AS "tpv_des5", "gir001"."t71enc"."tpv_win" AS "tpv_win", "gir001"."t71enc"."tpv_hor" AS "tpv_hor", "gir001"."t71enc"."tpv_tel" AS "tpv_tel", "gir001"."t71enc"."tpv_tra" AS "tpv_tra", "gir001"."t71enc"."tpv_per" AS "tpv_per", "gir001"."t71enc"."tpv_ob" AS "tpv_ob", "gir001"."t71enc"."tpv_mov" AS "tpv_mov", "gir001"."t71enc"."tpv_des6" AS "tpv_des6", "gir001"."t71enc"."tpv_des7" AS "tpv_des7", "gir001"."t71enc"."tpv_des8" AS "tpv_des8", "gir001"."t71enc"."tpv_des9" AS "tpv_des9", "gir001"."t71enc"."tpv_des10" AS "tpv_des10", "gir001"."t71enc"."tpv_des11" AS "tpv_des11", "gir001"."t71enc"."tpv_des12" AS "tpv_des12", "gir001"."t71enc"."tpv_plan" AS "tpv_plan", "gir001"."t71enc"."tpv_fecc" AS "tpv_fecc", "gir001"."t71enc"."tpv_horc" AS "tpv_horc", "gir001"."t71enc"."tpv_fecm" AS "tpv_fecm", "gir001"."t71enc"."tpv_horm" AS "tpv_horm" FROM "gir001"."t71enc" WHERE "gir001"."t71enc"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t71enc"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t71encl";
DROP TABLE IF EXISTS "t71encl";
CREATE OR REPLACE VIEW "t71encl" AS SELECT "gir001"."t71encl"."tpv_doc" AS "tpv_doc", "gir001"."t71encl"."tpv_num" AS "tpv_num", "gir001"."t71encl"."tpv_fec" AS "tpv_fec", "gir001"."t71encl"."tpv_art" AS "tpv_art", "gir001"."t71encl"."tpv_des" AS "tpv_des", "gir001"."t71encl"."tpv_can" AS "tpv_can", "gir001"."t71encl"."tpv_pre" AS "tpv_pre", "gir001"."t71encl"."tpv_imp" AS "tpv_imp", "gir001"."t71encl"."tpv_tar" AS "tpv_tar", "gir001"."t71encl"."tpv_cli" AS "tpv_cli", "gir001"."t71encl"."tpv_tic" AS "tpv_tic", "gir001"."t71encl"."tpv_hor" AS "tpv_hor", "gir001"."t71encl"."tpv_gru" AS "tpv_gru", "gir001"."t71encl"."tpv_tur" AS "tpv_tur", "gir001"."t71encl"."tpv_tra" AS "tpv_tra", "gir001"."t71encl"."tpv_plan" AS "tpv_plan", "gir001"."t71encl"."tpv_fecc" AS "tpv_fecc", "gir001"."t71encl"."tpv_horc" AS "tpv_horc", "gir001"."t71encl"."tpv_fecm" AS "tpv_fecm", "gir001"."t71encl"."tpv_horm" AS "tpv_horm", "gir001"."t71encl"."tpv_cfab" AS "tpv_cfab", "gir001"."t71encl"."tpv_obs" AS "tpv_obs", "gir001"."t71encl"."tpv_pes" AS "tpv_pes" FROM "gir001"."t71encl" WHERE "gir001"."t71encl"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t71encl"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t71tras";
DROP TABLE IF EXISTS "t71tras";
CREATE OR REPLACE VIEW "t71tras" AS SELECT "gir001"."t71tras"."tpv_doc" AS "tpv_doc", "gir001"."t71tras"."tpv_cli" AS "tpv_cli", "gir001"."t71tras"."tpv_fec" AS "tpv_fec", "gir001"."t71tras"."tpv_cai" AS "tpv_cai", "gir001"."t71tras"."tpv_nom" AS "tpv_nom", "gir001"."t71tras"."tpv_nomc" AS "tpv_nomc", "gir001"."t71tras"."tpv_tot" AS "tpv_tot", "gir001"."t71tras"."tpv_efe" AS "tpv_efe", "gir001"."t71tras"."tpv_dia" AS "tpv_dia", "gir001"."t71tras"."tpv_tic" AS "tpv_tic", "gir001"."t71tras"."tpv_des1" AS "tpv_des1", "gir001"."t71tras"."tpv_des2" AS "tpv_des2", "gir001"."t71tras"."tpv_des3" AS "tpv_des3", "gir001"."t71tras"."tpv_des4" AS "tpv_des4", "gir001"."t71tras"."tpv_des5" AS "tpv_des5", "gir001"."t71tras"."tpv_win" AS "tpv_win", "gir001"."t71tras"."tpv_hor" AS "tpv_hor", "gir001"."t71tras"."tpv_tel" AS "tpv_tel", "gir001"."t71tras"."tpv_tra" AS "tpv_tra", "gir001"."t71tras"."tpv_per" AS "tpv_per", "gir001"."t71tras"."tpv_ob" AS "tpv_ob", "gir001"."t71tras"."tpv_mov" AS "tpv_mov", "gir001"."t71tras"."tpv_des6" AS "tpv_des6", "gir001"."t71tras"."tpv_des7" AS "tpv_des7", "gir001"."t71tras"."tpv_des8" AS "tpv_des8", "gir001"."t71tras"."tpv_des9" AS "tpv_des9", "gir001"."t71tras"."tpv_des10" AS "tpv_des10", "gir001"."t71tras"."tpv_des11" AS "tpv_des11", "gir001"."t71tras"."tpv_des12" AS "tpv_des12", "gir001"."t71tras"."tpv_plan" AS "tpv_plan", "gir001"."t71tras"."tpv_fecc" AS "tpv_fecc", "gir001"."t71tras"."tpv_horc" AS "tpv_horc", "gir001"."t71tras"."tpv_fecm" AS "tpv_fecm", "gir001"."t71tras"."tpv_horm" AS "tpv_horm" FROM "gir001"."t71tras" WHERE "gir001"."t71tras"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t71tras"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t71trasl";
DROP TABLE IF EXISTS "t71trasl";
CREATE OR REPLACE VIEW "t71trasl" AS SELECT "gir001"."t71trasl"."tpv_doc" AS "tpv_doc", "gir001"."t71trasl"."tpv_num" AS "tpv_num", "gir001"."t71trasl"."tpv_fec" AS "tpv_fec", "gir001"."t71trasl"."tpv_art" AS "tpv_art", "gir001"."t71trasl"."tpv_des" AS "tpv_des", "gir001"."t71trasl"."tpv_can" AS "tpv_can", "gir001"."t71trasl"."tpv_pre" AS "tpv_pre", "gir001"."t71trasl"."tpv_imp" AS "tpv_imp", "gir001"."t71trasl"."tpv_tar" AS "tpv_tar", "gir001"."t71trasl"."tpv_cli" AS "tpv_cli", "gir001"."t71trasl"."tpv_tic" AS "tpv_tic", "gir001"."t71trasl"."tpv_hor" AS "tpv_hor", "gir001"."t71trasl"."tpv_gru" AS "tpv_gru", "gir001"."t71trasl"."tpv_tur" AS "tpv_tur", "gir001"."t71trasl"."tpv_tra" AS "tpv_tra", "gir001"."t71trasl"."tpv_plan" AS "tpv_plan", "gir001"."t71trasl"."tpv_fecc" AS "tpv_fecc", "gir001"."t71trasl"."tpv_horc" AS "tpv_horc", "gir001"."t71trasl"."tpv_fecm" AS "tpv_fecm", "gir001"."t71trasl"."tpv_horm" AS "tpv_horm" FROM "gir001"."t71trasl" WHERE "gir001"."t71trasl"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t71trasl"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t72ped";
DROP TABLE IF EXISTS "t72ped";
CREATE OR REPLACE VIEW "t72ped" AS SELECT "gir001"."t72ped"."lin_fec" AS "lin_fec", "gir001"."t72ped"."lin_via" AS "lin_via", "gir001"."t72ped"."lin_num" AS "lin_num", "gir001"."t72ped"."lin_fec1" AS "lin_fec1", "gir001"."t72ped"."lin_art" AS "lin_art", "gir001"."t72ped"."lin_des" AS "lin_des", "gir001"."t72ped"."lin_can" AS "lin_can", "gir001"."t72ped"."lin_can1" AS "lin_can1", "gir001"."t72ped"."lin_ser" AS "lin_ser", "gir001"."t72ped"."lin_env" AS "lin_env", "gir001"."t72ped"."lin_alb" AS "lin_alb", "gir001"."t72ped"."lin_win" AS "lin_win", "gir001"."t72ped"."lin_fecc" AS "lin_fecc", "gir001"."t72ped"."lin_horc" AS "lin_horc", "gir001"."t72ped"."lin_fecm" AS "lin_fecm", "gir001"."t72ped"."lin_horm" AS "lin_horm" FROM "gir001"."t72ped" WHERE "gir001"."t72ped"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t72ped"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t72tras";
DROP TABLE IF EXISTS "t72tras";
CREATE OR REPLACE VIEW "t72tras" AS SELECT "gir001"."t72tras"."lin_fec" AS "lin_fec", "gir001"."t72tras"."lin_via" AS "lin_via", "gir001"."t72tras"."lin_num" AS "lin_num", "gir001"."t72tras"."lin_fec1" AS "lin_fec1", "gir001"."t72tras"."lin_art" AS "lin_art", "gir001"."t72tras"."lin_des" AS "lin_des", "gir001"."t72tras"."lin_can" AS "lin_can", "gir001"."t72tras"."lin_can1" AS "lin_can1", "gir001"."t72tras"."lin_ser" AS "lin_ser", "gir001"."t72tras"."lin_env" AS "lin_env", "gir001"."t72tras"."lin_alb" AS "lin_alb", "gir001"."t72tras"."lin_win" AS "lin_win" FROM "gir001"."t72tras" WHERE "gir001"."t72tras"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t72tras"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t73alb";
DROP TABLE IF EXISTS "t73alb";
CREATE OR REPLACE VIEW "t73alb" AS SELECT "gir001"."t73alb"."tpv_doc" AS "tpv_doc", "gir001"."t73alb"."tpv_cli" AS "tpv_cli", "gir001"."t73alb"."tpv_fec" AS "tpv_fec", "gir001"."t73alb"."tpv_nom" AS "tpv_nom", "gir001"."t73alb"."tpv_ref" AS "tpv_ref", "gir001"."t73alb"."tpv_ser" AS "tpv_ser", "gir001"."t73alb"."tpv_ent" AS "tpv_ent", "gir001"."t73alb"."tpv_reg" AS "tpv_reg" FROM "gir001"."t73alb" WHERE "gir001"."t73alb"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t73alb"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t73albl";
DROP TABLE IF EXISTS "t73albl";
CREATE OR REPLACE VIEW "t73albl" AS SELECT "gir001"."t73albl"."tpv_doc" AS "tpv_doc", "gir001"."t73albl"."tpv_num" AS "tpv_num", "gir001"."t73albl"."tpv_fec" AS "tpv_fec", "gir001"."t73albl"."tpv_cli" AS "tpv_cli", "gir001"."t73albl"."tpv_art" AS "tpv_art", "gir001"."t73albl"."tpv_des" AS "tpv_des", "gir001"."t73albl"."tpv_can" AS "tpv_can", "gir001"."t73albl"."tpv_reg" AS "tpv_reg", "gir001"."t73albl"."tpv_can1" AS "tpv_can1", "gir001"."t73albl"."tpv_pre1" AS "tpv_pre1" FROM "gir001"."t73albl" WHERE "gir001"."t73albl"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t73albl"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t73tras";
DROP TABLE IF EXISTS "t73tras";
CREATE OR REPLACE VIEW "t73tras" AS SELECT "gir001"."t73tras"."tpv_doc" AS "tpv_doc", "gir001"."t73tras"."tpv_cli" AS "tpv_cli", "gir001"."t73tras"."tpv_fec" AS "tpv_fec", "gir001"."t73tras"."tpv_nom" AS "tpv_nom", "gir001"."t73tras"."tpv_ref" AS "tpv_ref", "gir001"."t73tras"."tpv_ser" AS "tpv_ser", "gir001"."t73tras"."tpv_ent" AS "tpv_ent", "gir001"."t73tras"."tpv_reg" AS "tpv_reg" FROM "gir001"."t73tras" WHERE "gir001"."t73tras"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t73tras"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t73trasl";
DROP TABLE IF EXISTS "t73trasl";
CREATE OR REPLACE VIEW "t73trasl" AS SELECT "gir001"."t73trasl"."tpv_doc" AS "tpv_doc", "gir001"."t73trasl"."tpv_num" AS "tpv_num", "gir001"."t73trasl"."tpv_fec" AS "tpv_fec", "gir001"."t73trasl"."tpv_cli" AS "tpv_cli", "gir001"."t73trasl"."tpv_art" AS "tpv_art", "gir001"."t73trasl"."tpv_des" AS "tpv_des", "gir001"."t73trasl"."tpv_can" AS "tpv_can", "gir001"."t73trasl"."tpv_reg" AS "tpv_reg", "gir001"."t73trasl"."tpv_can1" AS "tpv_can1", "gir001"."t73trasl"."tpv_pre1" AS "tpv_pre1" FROM "gir001"."t73trasl" WHERE "gir001"."t73trasl"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t73trasl"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "t80alm";
DROP TABLE IF EXISTS "t80alm";
CREATE OR REPLACE VIEW "t80alm" AS SELECT "gir001"."t80alm"."tpv_art" AS "tpv_art", "gir001"."t80alm"."tpv_des" AS "tpv_des", "gir001"."t80alm"."tpv_can" AS "tpv_can" FROM "gir001"."t80alm" WHERE "gir001"."t80alm"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t90menc";
DROP TABLE IF EXISTS "t90menc";
CREATE OR REPLACE VIEW "t90menc" AS SELECT "gir001"."t90menc"."g_doc" AS "g_doc", "gir001"."t90menc"."g_nom" AS "g_nom", "gir001"."t90menc"."g_tex1" AS "g_tex1", "gir001"."t90menc"."g_tex2" AS "g_tex2", "gir001"."t90menc"."g_tex3" AS "g_tex3", "gir001"."t90menc"."g_tex4" AS "g_tex4", "gir001"."t90menc"."g_tex5" AS "g_tex5", "gir001"."t90menc"."g_tex6" AS "g_tex6", "gir001"."t90menc"."g_caj" AS "g_caj", "gir001"."t90menc"."g_nomc" AS "g_nomc", "gir001"."t90menc"."g_fec" AS "g_fec", "gir001"."t90menc"."g_hor" AS "g_hor", "gir001"."t90menc"."g_cajc" AS "g_cajc", "gir001"."t90menc"."g_leido" AS "g_leido" FROM "gir001"."t90menc" WHERE "gir001"."t90menc"."tienda" = "gir001"."tienda_actual"() ;
DROP TABLE IF EXISTS "t90trasl";
DROP TABLE IF EXISTS "t90trasl";
CREATE OR REPLACE VIEW "t90trasl" AS SELECT "gir001"."t90trasl"."g_doc" AS "g_doc", "gir001"."t90trasl"."g_nom" AS "g_nom", "gir001"."t90trasl"."g_res" AS "g_res", "gir001"."t90trasl"."g_fec" AS "g_fec", "gir001"."t90trasl"."g_caj" AS "g_caj", "gir001"."t90trasl"."g_nomj" AS "g_nomj", "gir001"."t90trasl"."g_tip" AS "g_tip", "gir001"."t90trasl"."g_env" AS "g_env" FROM "gir001"."t90trasl" WHERE "gir001"."t90trasl"."tienda" = "gir001"."tienda_actual"() AND "gir001"."t90trasl"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "tpvtemp";
DROP TABLE IF EXISTS "tpvtemp";
CREATE OR REPLACE VIEW "tpvtemp" AS SELECT "gir001"."tpvtemp"."tpv_z" AS "tpv_z", "gir001"."tpvtemp"."tpv_doc" AS "tpv_doc", "gir001"."tpvtemp"."tpv_num" AS "tpv_num", "gir001"."tpvtemp"."tpv_ser" AS "tpv_ser", "gir001"."tpvtemp"."tpv_fec" AS "tpv_fec", "gir001"."tpvtemp"."tpv_art" AS "tpv_art", "gir001"."tpvtemp"."tpv_des" AS "tpv_des", "gir001"."tpvtemp"."tpv_can" AS "tpv_can", "gir001"."tpvtemp"."tpv_pre" AS "tpv_pre", "gir001"."tpvtemp"."tpv_imp" AS "tpv_imp", "gir001"."tpvtemp"."tpv_cai" AS "tpv_cai", "gir001"."tpvtemp"."tpv_cli" AS "tpv_cli", "gir001"."tpvtemp"."tpv_hor" AS "tpv_hor", "gir001"."tpvtemp"."tpv_gru" AS "tpv_gru", "gir001"."tpvtemp"."tpv_gcai" AS "tpv_gcai", "gir001"."tpvtemp"."tpv_ten" AS "tpv_ten", "gir001"."tpvtemp"."tpv_term" AS "tpv_term", "gir001"."tpvtemp"."tpv_mes" AS "tpv_mes", "gir001"."tpvtemp"."tpv_tur" AS "tpv_tur", "gir001"."tpvtemp"."tpv_tra" AS "tpv_tra", "gir001"."tpvtemp"."tpv_any" AS "tpv_any", "gir001"."tpvtemp"."tpv_des1" AS "tpv_des1", "gir001"."tpvtemp"."tpv_tar" AS "tpv_tar", "gir001"."tpvtemp"."tpv_can1" AS "tpv_can1", "gir001"."tpvtemp"."tpv_pre1" AS "tpv_pre1", "gir001"."tpvtemp"."tpv_imp1" AS "tpv_imp1", "gir001"."tpvtemp"."tpv_reg" AS "tpv_reg", "gir001"."tpvtemp"."tpv_hor1" AS "tpv_hor1", "gir001"."tpvtemp"."tpv_nom" AS "tpv_nom", "gir001"."tpvtemp"."tpv_des2" AS "tpv_des2", "gir001"."tpvtemp"."tpv_des3" AS "tpv_des3", "gir001"."tpvtemp"."tpv_des4" AS "tpv_des4", "gir001"."tpvtemp"."tpv_des5" AS "tpv_des5", "gir001"."tpvtemp"."tpv_des6" AS "tpv_des6", "gir001"."tpvtemp"."tpv_des7" AS "tpv_des7", "gir001"."tpvtemp"."tpv_des8" AS "tpv_des8", "gir001"."tpvtemp"."tpv_des9" AS "tpv_des9", "gir001"."tpvtemp"."tpv_plan" AS "tpv_plan", "gir001"."tpvtemp"."tpv_fecc" AS "tpv_fecc", "gir001"."tpvtemp"."tpv_horc" AS "tpv_horc", "gir001"."tpvtemp"."tpv_fecm" AS "tpv_fecm", "gir001"."tpvtemp"."tpv_horm" AS "tpv_horm", "gir001"."tpvtemp"."tpv_nomc" AS "tpv_nomc", "gir001"."tpvtemp"."tpv_per" AS "tpv_per", "gir001"."tpvtemp"."tpv_tel" AS "tpv_tel" FROM "gir001"."tpvtemp" WHERE "gir001"."tpvtemp"."tienda" = "gir001"."tienda_actual"() AND "gir001"."tpvtemp"."any" = "gir001"."any_actual"() ;
DROP TABLE IF EXISTS "tpw_term";
DROP TABLE IF EXISTS "tpw_term";
CREATE OR REPLACE VIEW "tpw_term" AS SELECT "gir001"."tpw_term"."ter_cod" AS "ter_cod", "gir001"."tpw_term"."ter_nom" AS "ter_nom", "gir001"."tpw_term"."ter_ser" AS "ter_ser", "gir001"."tpw_term"."ter_cal" AS "ter_cal", "gir001"."tpw_term"."ter_rcie" AS "ter_rcie" FROM "gir001"."tpw_term" WHERE "gir001"."tpw_term"."tienda" = "gir001"."tienda_actual"() ;
