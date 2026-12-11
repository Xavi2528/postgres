-- gir001.sql.gz → PostgreSQL (esquema gir001), fet per bd/mysql_a_pg.py
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
CREATE SCHEMA IF NOT EXISTS "gir001";
SET search_path TO "gir001", public;
CREATE OR REPLACE FUNCTION "any_actual"() RETURNS smallint LANGUAGE sql STABLE AS $f$ SELECT NULLIF(current_setting('fleca.any', true), '')::smallint $f$;
CREATE OR REPLACE FUNCTION "tienda_actual"() RETURNS smallint LANGUAGE sql STABLE AS $f$ SELECT NULLIF(current_setting('fleca.tienda', true), '')::smallint $f$;
CREATE TABLE "actius" (
  "clau" char(16) NOT NULL,
  "app" varchar(4) NOT NULL,
  "tienda" integer DEFAULT NULL,
  "terminal" integer DEFAULT NULL,
  "treb" integer DEFAULT NULL,
  "usuari" varchar(40) DEFAULT NULL,
  "aparell" varchar(60) DEFAULT NULL,
  "ip" varchar(45) DEFAULT NULL,
  "entrada" timestamp NOT NULL,
  "ult" timestamp NOT NULL
);
CREATE TABLE "albcab" (
  "any" smallint NOT NULL,
  "alb_clave" varchar(12) NOT NULL,
  "alb_num" integer DEFAULT NULL,
  "alb_serie" varchar(1) DEFAULT NULL,
  "alb_cli" integer DEFAULT NULL,
  "alb_fec" date DEFAULT NULL,
  "alb_pts" numeric(15,2) DEFAULT NULL,
  "alb_mon" integer DEFAULT NULL,
  "alb_tip" varchar(1) DEFAULT NULL,
  "alb_via" varchar(1) DEFAULT NULL,
  "alb_ref" varchar(40) DEFAULT NULL,
  "alb_abo" date DEFAULT NULL,
  "alb_rep" integer DEFAULT NULL,
  "alb_com" integer DEFAULT NULL,
  "alb_cdt" numeric(15,4) DEFAULT NULL,
  "alb_ruta" integer DEFAULT NULL,
  "alb_veh" varchar(12) DEFAULT NULL,
  "alb_pago" integer DEFAULT NULL,
  "alb_dto" numeric(15,4) DEFAULT NULL,
  "alb_fact" varchar(12) DEFAULT NULL,
  "alb_bru1" numeric(15,2) DEFAULT NULL,
  "alb_bru2" numeric(15,2) DEFAULT NULL,
  "alb_bru3" numeric(15,2) DEFAULT NULL,
  "alb_bim1" numeric(15,2) DEFAULT NULL,
  "alb_bim2" numeric(15,2) DEFAULT NULL,
  "alb_bim3" numeric(15,2) DEFAULT NULL,
  "alb_iva1" numeric(15,2) DEFAULT NULL,
  "alb_iva2" numeric(15,2) DEFAULT NULL,
  "alb_iva3" numeric(15,2) DEFAULT NULL,
  "alb_req1" numeric(15,2) DEFAULT NULL,
  "alb_req2" numeric(15,2) DEFAULT NULL,
  "alb_req3" numeric(15,2) DEFAULT NULL,
  "alb_des" numeric(15,2) DEFAULT NULL,
  "alb_tiva1" numeric(15,2) DEFAULT NULL,
  "alb_tiva2" numeric(15,2) DEFAULT NULL,
  "alb_tiva3" numeric(15,2) DEFAULT NULL,
  "alb_treq1" numeric(15,2) DEFAULT NULL,
  "alb_treq2" numeric(15,2) DEFAULT NULL,
  "alb_treq3" numeric(15,2) DEFAULT NULL,
  "alb_blan" integer DEFAULT NULL,
  "alb_pts2" numeric(15,2) DEFAULT NULL,
  "alb_st" varchar(1) DEFAULT NULL,
  "alb_des2" numeric(15,2) DEFAULT NULL,
  "alb_bru12" numeric(15,2) DEFAULT NULL,
  "alb_cont" varchar(1) DEFAULT NULL,
  "alb_pag" smallint DEFAULT NULL,
  "alb_re" smallint DEFAULT NULL,
  "alb_cta" varchar(10) DEFAULT NULL,
  "alb_fecf" date DEFAULT NULL,
  "alb_cen" integer DEFAULT NULL
);
CREATE TABLE "albcob" (
  "id" integer NOT NULL,
  "any" smallint NOT NULL,
  "lin_clave" varchar(12) NOT NULL,
  "cob_fec" date NOT NULL,
  "cob_imp" numeric(15,2) NOT NULL,
  "cob_cta" varchar(30) DEFAULT NULL,
  "cob_ori" char(1) NOT NULL DEFAULT 'O',
  "cob_tie" integer DEFAULT NULL,
  "cob_ac" integer DEFAULT NULL,
  "creat" timestamp DEFAULT NULL
);
CREATE TABLE "alblin" (
  "any" smallint NOT NULL,
  "lin_clave" varchar(12) NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_serie" varchar(1) DEFAULT NULL,
  "lin_doc" integer DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_des" varchar(35) DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_can1" numeric(15,4) DEFAULT NULL,
  "lin_can2" numeric(15,4) DEFAULT NULL,
  "lin_dev" numeric(15,4) DEFAULT NULL,
  "lin_dev1" numeric(15,4) DEFAULT NULL,
  "lin_dev2" numeric(15,4) DEFAULT NULL,
  "lin_pre" numeric(15,4) DEFAULT NULL,
  "lin_iva" numeric(15,2) DEFAULT NULL,
  "lin_dto" numeric(15,4) DEFAULT NULL,
  "lin_imp" numeric(15,2) DEFAULT NULL,
  "lin_tex" integer DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_cli" integer DEFAULT NULL,
  "lin_gru1" integer DEFAULT NULL,
  "lin_via" varchar(1) DEFAULT NULL,
  "lin_rut" integer DEFAULT NULL,
  "lin_abo" date DEFAULT NULL,
  "lin_artp" integer DEFAULT NULL,
  "lin_alm" integer DEFAULT NULL,
  "lin_car" varchar(1) DEFAULT NULL,
  "lin_env" varchar(1) DEFAULT NULL,
  "lin_enc" varchar(1) DEFAULT NULL,
  "lin_imp1" numeric(15,2) DEFAULT NULL,
  "lin_imp2" numeric(15,2) DEFAULT NULL,
  "lin_veh" varchar(12) DEFAULT NULL,
  "lin_fab" varchar(1) DEFAULT NULL,
  "lin_st" smallint DEFAULT NULL,
  "lin_en1" numeric(15,2) DEFAULT NULL,
  "lin_uni" numeric(15,4) DEFAULT NULL,
  "lin_uni1" numeric(15,4) DEFAULT NULL,
  "lin_uni2" numeric(15,4) DEFAULT NULL,
  "lin_numc" integer DEFAULT NULL,
  "lin_cfab" integer DEFAULT NULL,
  "lin_mod" integer DEFAULT NULL,
  "lin_lot" varchar(25) DEFAULT NULL
);
CREATE TABLE "albmc" (
  "any" smallint NOT NULL,
  "alb_clave" varchar(12) NOT NULL,
  "alb_num" integer DEFAULT NULL,
  "alb_serie" varchar(1) DEFAULT NULL,
  "alb_cli" integer DEFAULT NULL,
  "alb_fec" date DEFAULT NULL,
  "alb_pts" numeric(15,2) DEFAULT NULL,
  "alb_mon" integer DEFAULT NULL,
  "alb_tip" varchar(1) DEFAULT NULL,
  "alb_via" varchar(1) DEFAULT NULL,
  "alb_ref" varchar(40) DEFAULT NULL,
  "alb_abo" date DEFAULT NULL,
  "alb_rep" integer DEFAULT NULL,
  "alb_com" integer DEFAULT NULL,
  "alb_cdt" numeric(15,4) DEFAULT NULL,
  "alb_ruta" integer DEFAULT NULL,
  "alb_veh" varchar(12) DEFAULT NULL,
  "alb_pago" integer DEFAULT NULL,
  "alb_dto" numeric(15,4) DEFAULT NULL,
  "alb_fact" varchar(12) DEFAULT NULL,
  "alb_bru1" numeric(15,2) DEFAULT NULL,
  "alb_bru2" numeric(15,2) DEFAULT NULL,
  "alb_bru3" numeric(15,2) DEFAULT NULL,
  "alb_bim1" numeric(15,2) DEFAULT NULL,
  "alb_bim2" numeric(15,2) DEFAULT NULL,
  "alb_bim3" numeric(15,2) DEFAULT NULL,
  "alb_iva1" numeric(15,2) DEFAULT NULL,
  "alb_iva2" numeric(15,2) DEFAULT NULL,
  "alb_iva3" numeric(15,2) DEFAULT NULL,
  "alb_req1" numeric(15,2) DEFAULT NULL,
  "alb_req2" numeric(15,2) DEFAULT NULL,
  "alb_req3" numeric(15,2) DEFAULT NULL,
  "alb_des" numeric(15,2) DEFAULT NULL,
  "alb_tiva1" numeric(15,2) DEFAULT NULL,
  "alb_tiva2" numeric(15,2) DEFAULT NULL,
  "alb_tiva3" numeric(15,2) DEFAULT NULL,
  "alb_treq1" numeric(15,2) DEFAULT NULL,
  "alb_treq2" numeric(15,2) DEFAULT NULL,
  "alb_treq3" numeric(15,2) DEFAULT NULL,
  "alb_blan" integer DEFAULT NULL,
  "alb_pts2" numeric(15,4) DEFAULT NULL,
  "alb_st" varchar(1) DEFAULT NULL,
  "alb_des2" numeric(15,2) DEFAULT NULL,
  "alb_bru12" numeric(15,2) DEFAULT NULL,
  "alb_cont" varchar(1) DEFAULT NULL,
  "alb_pag" smallint DEFAULT NULL,
  "alb_re" smallint DEFAULT NULL,
  "alb_cta" varchar(10) DEFAULT NULL,
  "alb_fecf" date DEFAULT NULL,
  "alb_cen" integer DEFAULT NULL,
  "alb_en" varchar(40) DEFAULT NULL,
  "alb_mat" smallint DEFAULT NULL,
  "alb_bru4" numeric(15,2) DEFAULT NULL,
  "alb_bim4" numeric(15,2) DEFAULT NULL,
  "alb_iva4" numeric(15,2) DEFAULT NULL,
  "alb_req4" numeric(15,2) DEFAULT NULL,
  "alb_tiva4" numeric(15,2) DEFAULT NULL,
  "alb_treq4" numeric(15,2) DEFAULT NULL,
  "alb_bru5" numeric(15,2) DEFAULT NULL,
  "alb_bim5" numeric(15,2) DEFAULT NULL,
  "alb_iva5" numeric(15,2) DEFAULT NULL,
  "alb_req5" numeric(15,2) DEFAULT NULL,
  "alb_tiva5" numeric(15,2) DEFAULT NULL,
  "alb_treq5" numeric(15,2) DEFAULT NULL
);
CREATE TABLE "albmi" (
  "id" integer NOT NULL,
  "any" smallint NOT NULL,
  "lin_clave" varchar(12) DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_in" varchar(10) DEFAULT NULL
);
CREATE TABLE "albml" (
  "any" smallint NOT NULL,
  "lin_clave" varchar(12) NOT NULL,
  "lin_num" smallint NOT NULL,
  "lin_serie" varchar(1) DEFAULT NULL,
  "lin_doc" integer DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_des" varchar(40) DEFAULT NULL,
  "lin_uni" numeric(15,4) DEFAULT NULL,
  "lin_env" numeric(15,2) DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_dev" numeric(15,4) DEFAULT NULL,
  "lin_pre" numeric(15,4) DEFAULT NULL,
  "lin_iva" numeric(15,2) DEFAULT NULL,
  "lin_dto" numeric(15,4) DEFAULT NULL,
  "lin_imp" numeric(15,2) DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_cli" integer DEFAULT NULL,
  "lin_gru1" integer DEFAULT NULL,
  "lin_artp" integer DEFAULT NULL,
  "lin_alm" integer DEFAULT NULL,
  "lin_fab" varchar(1) DEFAULT NULL,
  "lin_imp2" numeric(15,2) DEFAULT NULL,
  "lin_cen" integer DEFAULT NULL,
  "lin_numc" integer DEFAULT NULL,
  "lin_ten" integer DEFAULT NULL,
  "lin_pv" numeric(15,6) DEFAULT NULL,
  "lin_pvt" numeric(15,6) DEFAULT NULL,
  "lin_fb" integer DEFAULT NULL,
  "lin_dis" integer DEFAULT NULL,
  "lin_c1" integer DEFAULT NULL
);
CREATE TABLE "albmlp" (
  "any" smallint NOT NULL,
  "lin_clave" varchar(12) NOT NULL,
  "lin_num" smallint NOT NULL,
  "lin_serie" varchar(1) DEFAULT NULL,
  "lin_doc" integer DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_des" varchar(40) DEFAULT NULL,
  "lin_uni" numeric(15,4) DEFAULT NULL,
  "lin_env" numeric(15,4) DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_dev" numeric(15,4) DEFAULT NULL,
  "lin_pre" numeric(15,6) DEFAULT NULL,
  "lin_iva" numeric(15,2) DEFAULT NULL,
  "lin_dto" numeric(15,4) DEFAULT NULL,
  "lin_imp" numeric(15,2) DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_cli" integer DEFAULT NULL,
  "lin_gru1" integer DEFAULT NULL,
  "lin_artp" integer DEFAULT NULL,
  "lin_alm" integer DEFAULT NULL,
  "lin_fab" varchar(1) DEFAULT NULL,
  "lin_imp2" numeric(15,4) DEFAULT NULL,
  "lin_cen" integer DEFAULT NULL,
  "lin_numc" integer DEFAULT NULL,
  "lin_ten" integer DEFAULT NULL,
  "lin_pv" numeric(15,6) DEFAULT NULL,
  "lin_pvt" numeric(15,6) DEFAULT NULL,
  "lin_fb" integer DEFAULT NULL,
  "lin_dis" integer DEFAULT NULL,
  "lin_c1" integer DEFAULT NULL
);
CREATE TABLE "albmped" (
  "any" smallint NOT NULL,
  "alb_clave" varchar(12) NOT NULL,
  "alb_num" integer DEFAULT NULL,
  "alb_serie" varchar(1) DEFAULT NULL,
  "alb_cli" integer DEFAULT NULL,
  "alb_fec" date DEFAULT NULL,
  "alb_pts" numeric(15,2) DEFAULT NULL,
  "alb_mon" integer DEFAULT NULL,
  "alb_tip" varchar(1) DEFAULT NULL,
  "alb_via" varchar(1) DEFAULT NULL,
  "alb_ref" varchar(40) DEFAULT NULL,
  "alb_abo" date DEFAULT NULL,
  "alb_rep" integer DEFAULT NULL,
  "alb_com" integer DEFAULT NULL,
  "alb_cdt" numeric(15,4) DEFAULT NULL,
  "alb_ruta" integer DEFAULT NULL,
  "alb_veh" varchar(12) DEFAULT NULL,
  "alb_pago" integer DEFAULT NULL,
  "alb_dto" numeric(15,4) DEFAULT NULL,
  "alb_fact" varchar(12) DEFAULT NULL,
  "alb_bru1" numeric(15,2) DEFAULT NULL,
  "alb_bru2" numeric(15,2) DEFAULT NULL,
  "alb_bru3" numeric(15,2) DEFAULT NULL,
  "alb_bim1" numeric(15,2) DEFAULT NULL,
  "alb_bim2" numeric(15,2) DEFAULT NULL,
  "alb_bim3" numeric(15,2) DEFAULT NULL,
  "alb_iva1" numeric(15,2) DEFAULT NULL,
  "alb_iva2" numeric(15,2) DEFAULT NULL,
  "alb_iva3" numeric(15,2) DEFAULT NULL,
  "alb_req1" numeric(15,2) DEFAULT NULL,
  "alb_req2" numeric(15,2) DEFAULT NULL,
  "alb_req3" numeric(15,2) DEFAULT NULL,
  "alb_des" numeric(15,2) DEFAULT NULL,
  "alb_tiva1" numeric(15,2) DEFAULT NULL,
  "alb_tiva2" numeric(15,2) DEFAULT NULL,
  "alb_tiva3" numeric(15,2) DEFAULT NULL,
  "alb_treq1" numeric(15,2) DEFAULT NULL,
  "alb_treq2" numeric(15,2) DEFAULT NULL,
  "alb_treq3" numeric(15,2) DEFAULT NULL,
  "alb_blan" integer DEFAULT NULL,
  "alb_pts2" numeric(15,2) DEFAULT NULL,
  "alb_st" varchar(1) DEFAULT NULL,
  "alb_des2" numeric(15,2) DEFAULT NULL,
  "alb_bru12" numeric(15,2) DEFAULT NULL,
  "alb_cont" varchar(1) DEFAULT NULL,
  "alb_pag" smallint DEFAULT NULL,
  "alb_re" smallint DEFAULT NULL,
  "alb_cta" varchar(10) DEFAULT NULL,
  "alb_fecf" date DEFAULT NULL,
  "alb_cen" integer DEFAULT NULL,
  "alb_en" varchar(40) DEFAULT NULL,
  "alb_mat" smallint DEFAULT NULL,
  "alb_bru4" numeric(15,2) DEFAULT NULL,
  "alb_bim4" numeric(15,2) DEFAULT NULL,
  "alb_iva4" numeric(15,2) DEFAULT NULL,
  "alb_req4" numeric(15,2) DEFAULT NULL,
  "alb_tiva4" numeric(15,2) DEFAULT NULL,
  "alb_treq4" numeric(15,2) DEFAULT NULL,
  "alb_bru5" numeric(15,2) DEFAULT NULL,
  "alb_bim5" numeric(15,2) DEFAULT NULL,
  "alb_iva5" numeric(15,2) DEFAULT NULL,
  "alb_req5" numeric(15,2) DEFAULT NULL,
  "alb_tiva5" numeric(15,2) DEFAULT NULL,
  "alb_treq5" numeric(15,2) DEFAULT NULL
);
CREATE TABLE "albpag" (
  "id" integer NOT NULL,
  "any" smallint NOT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_cli" integer DEFAULT NULL,
  "lin_serie" varchar(1) DEFAULT NULL,
  "lin_clave" varchar(12) DEFAULT NULL,
  "lin_doc" integer DEFAULT NULL,
  "lin_num" smallint DEFAULT NULL,
  "lin_con" varchar(30) DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_can1" numeric(15,4) DEFAULT NULL,
  "lin_tot" numeric(15,2) DEFAULT NULL,
  "lin_sal" numeric(15,2) DEFAULT NULL,
  "lin_rep" integer DEFAULT NULL,
  "lin_ac" integer DEFAULT NULL
);
CREATE TABLE "albplanc" (
  "alb_clave" varchar(12) NOT NULL,
  "alb_num" integer DEFAULT NULL,
  "alb_serie" varchar(1) DEFAULT NULL,
  "alb_cli" integer DEFAULT NULL,
  "alb_fec" date DEFAULT NULL,
  "alb_pts" numeric(15,2) DEFAULT NULL,
  "alb_mon" integer DEFAULT NULL,
  "alb_tip" varchar(1) DEFAULT NULL,
  "alb_via" varchar(1) DEFAULT NULL,
  "alb_ref" varchar(40) DEFAULT NULL,
  "alb_abo" date DEFAULT NULL,
  "alb_rep" integer DEFAULT NULL,
  "alb_com" integer DEFAULT NULL,
  "alb_cdt" numeric(15,4) DEFAULT NULL,
  "alb_ruta" integer DEFAULT NULL,
  "alb_veh" varchar(12) DEFAULT NULL,
  "alb_pago" integer DEFAULT NULL,
  "alb_dto" numeric(15,4) DEFAULT NULL,
  "alb_fact" varchar(12) DEFAULT NULL,
  "alb_bru1" numeric(15,6) DEFAULT NULL,
  "alb_bru2" numeric(15,6) DEFAULT NULL,
  "alb_bru3" numeric(15,2) DEFAULT NULL,
  "alb_bim1" numeric(15,2) DEFAULT NULL,
  "alb_bim2" numeric(15,2) DEFAULT NULL,
  "alb_bim3" numeric(15,2) DEFAULT NULL,
  "alb_iva1" numeric(15,2) DEFAULT NULL,
  "alb_iva2" numeric(15,2) DEFAULT NULL,
  "alb_iva3" numeric(15,2) DEFAULT NULL,
  "alb_req1" numeric(15,2) DEFAULT NULL,
  "alb_req2" numeric(15,2) DEFAULT NULL,
  "alb_req3" numeric(15,2) DEFAULT NULL,
  "alb_des" numeric(15,2) DEFAULT NULL,
  "alb_tiva1" numeric(15,2) DEFAULT NULL,
  "alb_tiva2" numeric(15,2) DEFAULT NULL,
  "alb_tiva3" numeric(15,2) DEFAULT NULL,
  "alb_treq1" numeric(15,2) DEFAULT NULL,
  "alb_treq2" numeric(15,2) DEFAULT NULL,
  "alb_treq3" numeric(15,2) DEFAULT NULL,
  "alb_blan" integer DEFAULT NULL,
  "alb_pts2" numeric(15,2) DEFAULT NULL,
  "alb_st" varchar(1) DEFAULT NULL,
  "alb_des2" numeric(15,2) DEFAULT NULL,
  "alb_bru12" numeric(15,2) DEFAULT NULL,
  "alb_cont" varchar(1) DEFAULT NULL,
  "alb_pag" smallint DEFAULT NULL,
  "alb_re" smallint DEFAULT NULL,
  "alb_cta" varchar(10) DEFAULT NULL,
  "alb_fecf" date DEFAULT NULL,
  "alb_cen" integer DEFAULT NULL
);
CREATE TABLE "albplanl" (
  "lin_clave" varchar(12) NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_serie" varchar(1) DEFAULT NULL,
  "lin_doc" integer DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_des" varchar(35) DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_can1" numeric(15,4) DEFAULT NULL,
  "lin_can2" numeric(15,4) DEFAULT NULL,
  "lin_dev" numeric(15,4) DEFAULT NULL,
  "lin_dev1" numeric(15,4) DEFAULT NULL,
  "lin_dev2" numeric(15,4) DEFAULT NULL,
  "lin_pre" numeric(15,4) DEFAULT NULL,
  "lin_iva" numeric(15,2) DEFAULT NULL,
  "lin_dto" numeric(15,4) DEFAULT NULL,
  "lin_imp" numeric(15,2) DEFAULT NULL,
  "lin_tex" integer DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_cli" integer DEFAULT NULL,
  "lin_gru1" integer DEFAULT NULL,
  "lin_via" varchar(1) DEFAULT NULL,
  "lin_rut" integer DEFAULT NULL,
  "lin_abo" date DEFAULT NULL,
  "lin_artp" integer DEFAULT NULL,
  "lin_alm" integer DEFAULT NULL,
  "lin_car" varchar(1) DEFAULT NULL,
  "lin_env" varchar(1) DEFAULT NULL,
  "lin_enc" varchar(1) DEFAULT NULL,
  "lin_imp1" numeric(15,2) DEFAULT NULL,
  "lin_imp2" numeric(15,2) DEFAULT NULL,
  "lin_veh" varchar(12) DEFAULT NULL,
  "lin_fab" varchar(1) DEFAULT NULL,
  "lin_st" smallint DEFAULT NULL,
  "lin_en1" numeric(15,2) DEFAULT NULL,
  "lin_uni" numeric(15,4) DEFAULT NULL,
  "lin_uni1" numeric(15,4) DEFAULT NULL,
  "lin_uni2" numeric(15,4) DEFAULT NULL,
  "lin_numc" integer DEFAULT NULL,
  "lin_cfab" integer DEFAULT NULL,
  "lin_mod" integer DEFAULT NULL,
  "lin_lot" varchar(25) DEFAULT NULL
);
CREATE TABLE "almacen" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(30) DEFAULT NULL
);
CREATE TABLE "artcli" (
  "art_cod" integer NOT NULL,
  "art_cli" integer NOT NULL,
  "art_cen" integer DEFAULT NULL,
  "art_cta" varchar(9) DEFAULT NULL,
  "art_va" varchar(9) DEFAULT NULL,
  "art_c" varchar(9) DEFAULT NULL
);
CREATE TABLE "artconf" (
  "id" integer NOT NULL,
  "art_fec1" date DEFAULT NULL,
  "art_fec1f" date DEFAULT NULL,
  "art_fec2" date DEFAULT NULL,
  "art_fec2f" date DEFAULT NULL,
  "art_fec3" date DEFAULT NULL,
  "art_fec3f" date DEFAULT NULL,
  "art_fec4" date DEFAULT NULL,
  "art_fec4f" date DEFAULT NULL,
  "art_fec5" date DEFAULT NULL,
  "art_fec5f" date DEFAULT NULL,
  "art_fec6" date DEFAULT NULL,
  "art_fec6f" date DEFAULT NULL,
  "art_fec7" date DEFAULT NULL,
  "art_fec7f" date DEFAULT NULL,
  "art_fec8" date DEFAULT NULL,
  "art_fec8f" date DEFAULT NULL
);
CREATE TABLE "artcoste" (
  "art_cod" integer NOT NULL,
  "art_c1" numeric(15,6) DEFAULT NULL,
  "art_v1" numeric(15,6) DEFAULT NULL,
  "art_c1t" numeric(15,6) DEFAULT NULL,
  "art_v1t" numeric(15,6) DEFAULT NULL,
  "art_rq" smallint DEFAULT NULL,
  "ben1" numeric(15,2) DEFAULT NULL,
  "ben2" numeric(15,2) DEFAULT NULL,
  "ben3" numeric(15,2) DEFAULT NULL,
  "ben4" numeric(15,2) DEFAULT NULL,
  "ben5" numeric(15,2) DEFAULT NULL,
  "ben6" numeric(15,2) DEFAULT NULL,
  "ben7" numeric(15,2) DEFAULT NULL,
  "ben8" numeric(15,2) DEFAULT NULL,
  "ben9" numeric(15,2) DEFAULT NULL,
  "ben10" numeric(15,2) DEFAULT NULL,
  "pv1s" numeric(15,4) DEFAULT NULL,
  "pv2s" numeric(15,4) DEFAULT NULL,
  "pv3s" numeric(15,4) DEFAULT NULL,
  "pv4s" numeric(15,4) DEFAULT NULL,
  "pv5s" numeric(15,4) DEFAULT NULL,
  "pv6s" numeric(15,4) DEFAULT NULL,
  "pv7s" numeric(15,4) DEFAULT NULL,
  "pv8s" numeric(15,4) DEFAULT NULL,
  "pv9s" numeric(15,4) DEFAULT NULL,
  "pv10s" numeric(15,4) DEFAULT NULL,
  "pv1i" numeric(15,4) DEFAULT NULL,
  "pv2i" numeric(15,4) DEFAULT NULL,
  "pv3i" numeric(15,4) DEFAULT NULL,
  "pv4i" numeric(15,4) DEFAULT NULL,
  "pv5i" numeric(15,4) DEFAULT NULL,
  "pv6i" numeric(15,4) DEFAULT NULL,
  "pv7i" numeric(15,4) DEFAULT NULL,
  "pv8i" numeric(15,4) DEFAULT NULL,
  "pv9i" numeric(15,4) DEFAULT NULL,
  "pv10i" numeric(15,4) DEFAULT NULL,
  "dif1" numeric(15,2) DEFAULT NULL,
  "dif2" numeric(15,2) DEFAULT NULL,
  "dif3" numeric(15,2) DEFAULT NULL,
  "dif4" numeric(15,2) DEFAULT NULL,
  "dif5" numeric(15,2) DEFAULT NULL,
  "dif6" numeric(15,2) DEFAULT NULL,
  "dif7" numeric(15,2) DEFAULT NULL,
  "dif8" numeric(15,2) DEFAULT NULL,
  "dif9" numeric(15,2) DEFAULT NULL,
  "dif10" numeric(15,2) DEFAULT NULL
);
CREATE TABLE "artesp" (
  "art_cli" integer NOT NULL,
  "art_cod" integer NOT NULL,
  "art_des" varchar(27) DEFAULT NULL,
  "pv1" numeric(15,4) DEFAULT NULL,
  "pv1s" numeric(15,4) DEFAULT NULL,
  "dto1" smallint DEFAULT NULL
);
CREATE TABLE "artgana" (
  "g_cod" varchar(20) NOT NULL,
  "g_des" varchar(40) DEFAULT NULL
);
CREATE TABLE "articles" (
  "art_cod" integer NOT NULL,
  "art_codp" integer DEFAULT NULL,
  "art_des" varchar(27) DEFAULT NULL,
  "art_gru" integer DEFAULT NULL,
  "art_iva" smallint DEFAULT NULL,
  "art_alm" integer DEFAULT NULL,
  "art_prod" integer DEFAULT NULL,
  "art_env" varchar(1) DEFAULT NULL,
  "art_car" varchar(1) DEFAULT NULL,
  "art_enc" varchar(1) DEFAULT NULL,
  "art_cos" numeric(15,6) DEFAULT NULL,
  "art_bar" varchar(20) DEFAULT NULL,
  "art_cta" varchar(9) DEFAULT NULL,
  "art_tpv" integer DEFAULT NULL,
  "art_st" smallint DEFAULT NULL,
  "art_std" smallint DEFAULT NULL,
  "art_min" integer DEFAULT NULL,
  "art_minp" integer DEFAULT NULL,
  "art_pcom" numeric(15,6) DEFAULT NULL,
  "art_enva" integer DEFAULT NULL,
  "art_imag" varchar(25) DEFAULT NULL,
  "art_cenv" numeric(15,2) DEFAULT NULL,
  "art_fab" smallint DEFAULT NULL,
  "art_ctac" varchar(9) DEFAULT NULL,
  "art_pf" numeric(15,4) DEFAULT NULL,
  "art_ctai" varchar(9) DEFAULT NULL,
  "art_tip" smallint DEFAULT NULL,
  "art_tipc" smallint DEFAULT NULL,
  "art_ca" varchar(9) DEFAULT NULL,
  "art_va" varchar(9) DEFAULT NULL,
  "art_cos1" numeric(15,6) DEFAULT NULL,
  "art_pcom1" numeric(15,6) DEFAULT NULL,
  "art_req" smallint DEFAULT NULL,
  "art_cdia" smallint DEFAULT NULL,
  "art_imp" integer DEFAULT NULL,
  "art_codf" integer DEFAULT NULL,
  "art_col" varchar(15) DEFAULT NULL,
  "art_tex" varchar(50) DEFAULT NULL,
  "art_bmp" varchar(50) DEFAULT NULL,
  "art_texe" smallint DEFAULT NULL,
  "art_tie" smallint DEFAULT NULL,
  "art_pes" smallint DEFAULT NULL,
  "art_pts" smallint DEFAULT NULL,
  "art_unid" smallint DEFAULT NULL,
  "art_cfab" integer DEFAULT NULL,
  "art_mod" integer DEFAULT NULL,
  "art_baj" date DEFAULT NULL,
  "art_reg" varchar(50) DEFAULT NULL,
  "art_des1" varchar(50) DEFAULT NULL,
  "art_des2" varchar(50) DEFAULT NULL,
  "art_des3" varchar(50) DEFAULT NULL,
  "art_des4" varchar(50) DEFAULT NULL,
  "art_pesn" numeric(15,4) DEFAULT NULL,
  "art_cad" integer DEFAULT NULL,
  "art_bl" integer DEFAULT NULL,
  "art_blc" integer DEFAULT NULL,
  "art_sum" smallint DEFAULT NULL,
  "art_med" integer DEFAULT NULL,
  "art_eti" integer DEFAULT NULL,
  "art_eti1" integer DEFAULT NULL,
  "art_ing" text DEFAULT NULL,
  "art_xal" varchar(28) DEFAULT NULL,
  "art_uc" numeric(15,4) DEFAULT NULL,
  "art_pc" numeric(15,4) DEFAULT NULL,
  "art_tp" varchar(60) DEFAULT NULL,
  "art_up" numeric(15,4) DEFAULT NULL,
  "art_n1" varchar(40) DEFAULT NULL,
  "art_n2" varchar(40) DEFAULT NULL,
  "art_n3" varchar(40) DEFAULT NULL,
  "art_n4" varchar(40) DEFAULT NULL,
  "art_n5" varchar(40) DEFAULT NULL,
  "art_n6" varchar(40) DEFAULT NULL,
  "art_n7" varchar(40) DEFAULT NULL,
  "art_rt" integer DEFAULT NULL,
  "art_ed" smallint DEFAULT NULL,
  "art_e1" smallint DEFAULT NULL,
  "art_e2" smallint DEFAULT NULL,
  "art_e3" smallint DEFAULT NULL,
  "art_e4" smallint DEFAULT NULL,
  "art_e5" smallint DEFAULT NULL,
  "art_e6" smallint DEFAULT NULL,
  "art_e7" smallint DEFAULT NULL,
  "art_ho" numeric(15,2) DEFAULT NULL,
  "art_memo" text DEFAULT NULL,
  "art_etif" integer DEFAULT NULL,
  "art_ptot" numeric(6,2) DEFAULT NULL,
  "art_pten" numeric(6,2) DEFAULT NULL,
  "art_prep" integer DEFAULT NULL,
  "art_pfab" smallint DEFAULT NULL
);
CREATE TABLE "artnomt" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_num" numeric(15,2) DEFAULT NULL
);
CREATE TABLE "artpreu" (
  "art_cod" integer NOT NULL,
  "art_tar" integer NOT NULL,
  "pv1" numeric(15,4) DEFAULT NULL,
  "pv1s" numeric(15,4) DEFAULT NULL,
  "dto1" numeric(15,4) DEFAULT NULL,
  "ben" numeric(15,4) DEFAULT NULL,
  "pvi" numeric(15,4) DEFAULT NULL,
  "pvis" numeric(15,4) DEFAULT NULL,
  "dif" numeric(15,2) DEFAULT NULL,
  "bent" numeric(15,2) DEFAULT NULL,
  "pv2" numeric(15,4) DEFAULT NULL,
  "pv2s" numeric(15,4) DEFAULT NULL,
  "dto2" numeric(15,4) DEFAULT NULL,
  "pv3" numeric(15,4) DEFAULT NULL,
  "pv3s" numeric(15,4) DEFAULT NULL,
  "dto3" numeric(15,4) DEFAULT NULL,
  "pv4" numeric(15,4) DEFAULT NULL,
  "pv4s" numeric(15,4) DEFAULT NULL,
  "dto4" numeric(15,4) DEFAULT NULL,
  "pv5" numeric(15,4) DEFAULT NULL,
  "pv5s" numeric(15,4) DEFAULT NULL,
  "dto5" numeric(15,4) DEFAULT NULL,
  "pv6" numeric(15,4) DEFAULT NULL,
  "pv6s" numeric(15,4) DEFAULT NULL,
  "dto6" numeric(15,4) DEFAULT NULL,
  "pv7" numeric(15,4) DEFAULT NULL,
  "pv7s" numeric(15,4) DEFAULT NULL,
  "dto7" numeric(15,4) DEFAULT NULL,
  "art_gru" integer DEFAULT NULL,
  "art_cai" integer DEFAULT NULL,
  "art_fec" date DEFAULT NULL,
  "art_ant" numeric(15,4) DEFAULT NULL
);
CREATE TABLE "artprov" (
  "art_cod" integer NOT NULL,
  "art_num" integer NOT NULL,
  "art_prov" integer NOT NULL,
  "art_en" numeric(15,6) DEFAULT NULL,
  "art_des" varchar(40) DEFAULT NULL,
  "art_cen" integer DEFAULT NULL,
  "art_cta" varchar(9) DEFAULT NULL,
  "art_va" varchar(9) DEFAULT NULL,
  "art_ir" numeric(15,2) DEFAULT NULL,
  "art_irc" varchar(9) DEFAULT NULL,
  "art_cenv" numeric(15,4) DEFAULT NULL,
  "art_fab" varchar(20) DEFAULT NULL,
  "art_cfab" varchar(20) DEFAULT NULL,
  "art_uc" numeric(15,4) DEFAULT NULL,
  "art_uv" numeric(15,4) DEFAULT NULL,
  "art_mu" smallint DEFAULT NULL,
  "art_ob" smallint DEFAULT NULL,
  "art_pob" integer DEFAULT NULL,
  "art_can" numeric(15,4) DEFAULT NULL,
  "art_fec" date DEFAULT NULL,
  "art_pp" numeric(15,6) DEFAULT NULL,
  "art_dto" numeric(15,4) DEFAULT NULL,
  "art_al" date DEFAULT NULL,
  "art_ac" varchar(1) DEFAULT NULL,
  "art_baj" date DEFAULT NULL,
  "art_cos" numeric(15,6) DEFAULT NULL,
  "art_c1" smallint DEFAULT NULL,
  "art_med" integer DEFAULT NULL,
  "art_fec1" date DEFAULT NULL,
  "art_fec2" date DEFAULT NULL,
  "art_pvf" numeric(15,4) DEFAULT NULL
);
CREATE TABLE "artst" (
  "art_cod" integer NOT NULL,
  "art_alm" integer NOT NULL,
  "art_lot" varchar(25) NOT NULL,
  "art_st" numeric(15,4) DEFAULT NULL,
  "art_mov" numeric(15,2) DEFAULT NULL,
  "art_fec" date DEFAULT NULL,
  "art_cad" date DEFAULT NULL
);
CREATE TABLE "art_canvis" (
  "id" integer NOT NULL,
  "lot" varchar(20) NOT NULL,
  "data" timestamp NOT NULL,
  "usuari" varchar(40) DEFAULT NULL,
  "fitxer" varchar(120) DEFAULT NULL,
  "art_cod" integer NOT NULL,
  "camp" varchar(20) NOT NULL,
  "abans" text DEFAULT NULL,
  "despres" text DEFAULT NULL,
  "desfet" smallint NOT NULL DEFAULT 0
);
CREATE TABLE "art_control" (
  "art_cod" integer NOT NULL,
  "tipus" char(1) NOT NULL DEFAULT 'C',
  "fec1" date DEFAULT NULL,
  "fec2" date DEFAULT NULL,
  "maxim" numeric(12,3) DEFAULT NULL,
  "hores" integer DEFAULT NULL,
  "web" smallint NOT NULL DEFAULT 0,
  "rec1" date DEFAULT NULL,
  "rec2" date DEFAULT NULL,
  "wtit" varchar(37) DEFAULT NULL,
  "wlogo" text DEFAULT NULL,
  "wlogov" timestamp DEFAULT NULL
);
CREATE TABLE "art_envas" (
  "art" integer NOT NULL,
  "envas" integer NOT NULL,
  "defecte" smallint NOT NULL DEFAULT 0
);
CREATE TABLE "avisog" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "avisot" (
  "id" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_nom" varchar(40) DEFAULT NULL,
  "g_tip" integer DEFAULT NULL,
  "g_te1" varchar(30) DEFAULT NULL,
  "g_tex" varchar(70) DEFAULT NULL,
  "g_cli" integer DEFAULT NULL,
  "g_mail" varchar(50) DEFAULT NULL,
  "g_emp" integer DEFAULT NULL,
  "g_raz" varchar(40) DEFAULT NULL
);
CREATE TABLE "balance" (
  "id" integer NOT NULL,
  "bal_tip" varchar(2) DEFAULT NULL,
  "bal_cod" varchar(10) DEFAULT NULL,
  "bal_nom" varchar(100) DEFAULT NULL,
  "bal_cta" varchar(10) DEFAULT NULL,
  "bal_lis" varchar(2) DEFAULT NULL,
  "bal_mod" smallint DEFAULT NULL,
  "bal_for" varchar(250) DEFAULT NULL,
  "bal_niv" smallint DEFAULT NULL,
  "bal_des" smallint DEFAULT NULL,
  "bal_ac" varchar(1) DEFAULT NULL,
  "bal_imp1" numeric(15,2) DEFAULT NULL,
  "bal_imp2" numeric(15,2) DEFAULT NULL,
  "bal_sit" varchar(5) DEFAULT NULL
);
CREATE TABLE "banco" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(40) DEFAULT NULL,
  "g_nom" varchar(40) DEFAULT NULL,
  "g_dom" varchar(40) DEFAULT NULL,
  "g_cpo" varchar(5) DEFAULT NULL,
  "g_pob" varchar(40) DEFAULT NULL,
  "g_pro" varchar(30) DEFAULT NULL,
  "g_dni" varchar(12) DEFAULT NULL,
  "g_per" varchar(30) DEFAULT NULL,
  "g_te1" varchar(12) DEFAULT NULL,
  "g_te2" varchar(12) DEFAULT NULL,
  "g_te3" varchar(12) DEFAULT NULL,
  "g_mail" varchar(50) DEFAULT NULL,
  "g_com" numeric(15,2) DEFAULT NULL,
  "cli_con" varchar(9) DEFAULT NULL,
  "g_req" smallint DEFAULT NULL,
  "cli_for" integer DEFAULT NULL,
  "cli_pag1" varchar(2) DEFAULT NULL,
  "cli_pag2" varchar(2) DEFAULT NULL,
  "cli_reb" smallint DEFAULT NULL,
  "cli_dto" numeric(15,4) DEFAULT NULL,
  "g_par" varchar(9) DEFAULT NULL,
  "g_ctd" varchar(9) DEFAULT NULL,
  "cli_cen" integer DEFAULT NULL,
  "g_mat" smallint DEFAULT NULL,
  "g_ver" smallint DEFAULT NULL,
  "g_ban" varchar(5) DEFAULT NULL,
  "g_talo" integer DEFAULT NULL,
  "g_suf" varchar(5) DEFAULT NULL,
  "g_ref" integer DEFAULT NULL,
  "cli_iban" varchar(4) DEFAULT NULL,
  "g_iban" varchar(24) DEFAULT NULL,
  "g_ofi" varchar(5) DEFAULT NULL,
  "g_dc" varchar(2) DEFAULT NULL,
  "g_cc" varchar(10) DEFAULT NULL,
  "g_norma" varchar(20) DEFAULT NULL
);
CREATE TABLE "bdiario" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(20) DEFAULT NULL,
  "g_facw" varchar(2) DEFAULT NULL
);
CREATE TABLE "botdes" (
  "g_tie" integer NOT NULL,
  "g_lin" integer NOT NULL,
  "g_des" varchar(35) DEFAULT NULL,
  "g_imp" numeric(12,2) DEFAULT NULL,
  "g_pct" numeric(6,2) DEFAULT NULL,
  "g_bas" char(1) DEFAULT NULL,
  "g_cta" varchar(9) DEFAULT NULL
);
CREATE TABLE "btitulo" (
  "g_cod" varchar(9) NOT NULL,
  "g_des" varchar(30) DEFAULT NULL
);
CREATE TABLE "cargos" (
  "any" smallint NOT NULL,
  "lin_clave" varchar(12) NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_serie" varchar(1) DEFAULT NULL,
  "lin_doc" integer DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_cli" integer DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_pre" numeric(15,4) DEFAULT NULL,
  "lin_imp" numeric(15,2) DEFAULT NULL,
  "lin_des" varchar(27) DEFAULT NULL,
  "lin_tit" varchar(70) DEFAULT NULL,
  "lin_des1" varchar(70) DEFAULT NULL,
  "lin_des2" varchar(70) DEFAULT NULL,
  "lin_des3" varchar(70) DEFAULT NULL
);
CREATE TABLE "cen_t11alerg" (
  "art_cod" integer NOT NULL,
  "art_ale" integer NOT NULL
);
CREATE TABLE "cen_t11artb" (
  "id" integer NOT NULL,
  "art_cod" integer DEFAULT NULL,
  "art_codm" integer DEFAULT NULL,
  "art_des" varchar(25) DEFAULT NULL,
  "art_can" numeric(15,4) DEFAULT NULL,
  "art_tar" integer DEFAULT NULL
);
CREATE TABLE "cen_t11artm" (
  "id" integer NOT NULL,
  "art_cod" integer DEFAULT NULL,
  "art_codm" integer DEFAULT NULL,
  "art_des" varchar(25) DEFAULT NULL,
  "art_can" numeric(15,4) DEFAULT NULL,
  "art_tar" integer DEFAULT NULL,
  "art_pre" numeric(12,4) DEFAULT NULL
);
CREATE TABLE "cen_t11prom" (
  "art_doc" integer NOT NULL,
  "art_nom" varchar(30) DEFAULT NULL,
  "art_fec" date DEFAULT NULL,
  "art_fec1" date DEFAULT NULL,
  "art_cod" integer DEFAULT NULL,
  "art_cod1" integer DEFAULT NULL,
  "art_gru" integer DEFAULT NULL,
  "g_mhori" time DEFAULT NULL,
  "g_mhorf" time DEFAULT NULL,
  "g_thori" time DEFAULT NULL,
  "g_thorf" time DEFAULT NULL,
  "art_tar" integer DEFAULT NULL,
  "art_dto" numeric(15,4) DEFAULT NULL
);
CREATE TABLE "cen_t15conf" (
  "id" integer NOT NULL,
  "tpv_tip" varchar(2) DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_nump" integer DEFAULT NULL,
  "tpv_pos" integer DEFAULT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_pan" varchar(6) DEFAULT NULL,
  "tpv_des" varchar(15) DEFAULT NULL,
  "tpv_des1" varchar(15) DEFAULT NULL,
  "tpv_des2" varchar(15) DEFAULT NULL,
  "tpv_bmp" varchar(50) DEFAULT NULL,
  "tpv_col" varchar(15) DEFAULT NULL,
  "tpv_bold" smallint DEFAULT NULL,
  "tpv_flat" smallint DEFAULT NULL,
  "tpv_tar" integer DEFAULT NULL,
  "tpv_pda" varchar(15) DEFAULT NULL,
  "tpv_pda1" varchar(15) DEFAULT NULL,
  "tpv_pda2" varchar(15) DEFAULT NULL
);
CREATE TABLE "cen_t32cai" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_iva" integer DEFAULT NULL,
  "g_cv" varchar(9) DEFAULT NULL
);
CREATE TABLE "cen_t33pan" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_bmp" varchar(50) DEFAULT NULL,
  "g_pos" integer DEFAULT NULL
);
CREATE TABLE "cen_t49turno" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_hori" time DEFAULT NULL,
  "g_horf" time DEFAULT NULL
);
CREATE TABLE "cen_t52alerg" (
  "em_cod" integer NOT NULL,
  "des1" text DEFAULT NULL,
  "des2" text DEFAULT NULL,
  "tit2" varchar(40) DEFAULT NULL,
  "tit1" varchar(40) DEFAULT NULL
);
CREATE TABLE "clients" (
  "cli_cod" integer NOT NULL,
  "cli_raz" varchar(60) DEFAULT NULL,
  "cli_nom" varchar(60) DEFAULT NULL,
  "cli_dom" varchar(60) DEFAULT NULL,
  "cli_cpo" varchar(5) DEFAULT NULL,
  "cli_pob" varchar(40) DEFAULT NULL,
  "cli_pro" varchar(30) DEFAULT NULL,
  "cli_dni" varchar(12) DEFAULT NULL,
  "cli_te1" varchar(12) DEFAULT NULL,
  "cli_te2" varchar(12) DEFAULT NULL,
  "cli_te3" varchar(12) DEFAULT NULL,
  "cli_dto" numeric(15,4) DEFAULT NULL,
  "cli_req" smallint DEFAULT NULL,
  "cli_tar" integer DEFAULT NULL,
  "cli_cta" varchar(12) DEFAULT NULL,
  "cli_fes" varchar(1) DEFAULT NULL,
  "cli_gru" integer DEFAULT NULL,
  "cli_gcli" integer DEFAULT NULL,
  "cli_ban" integer DEFAULT NULL,
  "cli_mon" integer DEFAULT NULL,
  "cli_imp" integer DEFAULT NULL,
  "cli_impa" integer DEFAULT NULL,
  "cli_impf" integer DEFAULT NULL,
  "cli_impe" integer DEFAULT NULL,
  "cli_ncop" varchar(1) DEFAULT NULL,
  "cli_ncop1" varchar(1) DEFAULT NULL,
  "cli_nce" varchar(1) DEFAULT NULL,
  "cli_inc" smallint DEFAULT NULL,
  "cli_for" integer DEFAULT NULL,
  "cli_cop" smallint DEFAULT NULL,
  "cli_rut" integer DEFAULT NULL,
  "cli_blan" integer DEFAULT NULL,
  "cli_alb" smallint DEFAULT NULL,
  "cli_vai" varchar(5) DEFAULT NULL,
  "cli_vaf" varchar(5) DEFAULT NULL,
  "cli_mail" varchar(100) DEFAULT NULL,
  "cli_web" varchar(25) DEFAULT NULL,
  "cli_con" varchar(9) DEFAULT NULL,
  "cli_per" varchar(25) DEFAULT NULL,
  "cli_dtot" smallint DEFAULT NULL,
  "cli_dtog" smallint DEFAULT NULL,
  "cli_rep" integer DEFAULT NULL,
  "cli_veh" varchar(12) DEFAULT NULL,
  "cli_repr" integer DEFAULT NULL,
  "cli_dc" varchar(2) DEFAULT NULL,
  "cli_ofi" varchar(5) DEFAULT NULL,
  "cli_ia2" integer DEFAULT NULL,
  "cli_pag1" varchar(2) DEFAULT NULL,
  "cli_pag2" varchar(2) DEFAULT NULL,
  "cli_reb" smallint DEFAULT NULL,
  "g_ctd" varchar(9) DEFAULT NULL,
  "cli_cen" integer DEFAULT NULL,
  "cli_ialb" smallint DEFAULT NULL,
  "cli_ven" integer DEFAULT NULL,
  "cli_impr" integer DEFAULT NULL,
  "cli_ncopr" varchar(1) DEFAULT NULL,
  "cli_albc" smallint DEFAULT NULL,
  "cli_al" date DEFAULT NULL,
  "cli_baj" date DEFAULT NULL,
  "cli_esp" integer DEFAULT NULL,
  "cli_any" integer DEFAULT NULL,
  "cli_any1" integer DEFAULT NULL,
  "cli_ob" smallint DEFAULT NULL,
  "cli_serie" varchar(1) DEFAULT NULL,
  "cli_noi" varchar(20) DEFAULT NULL,
  "cli_iban" varchar(4) DEFAULT NULL,
  "g_iban" varchar(24) DEFAULT NULL,
  "cli_tex" text DEFAULT NULL,
  "cli_dom1" varchar(60) DEFAULT NULL,
  "cli_pos1" varchar(10) DEFAULT NULL,
  "cli_pob1" varchar(60) DEFAULT NULL,
  "cli_pro1" varchar(40) DEFAULT NULL,
  "cli_porm" smallint DEFAULT NULL,
  "cli_com1" varchar(60) DEFAULT NULL,
  "cli_max" numeric(15,2) DEFAULT NULL,
  "cli_var" varchar(100) DEFAULT NULL
);
CREATE TABLE "clieti" (
  "cli" integer NOT NULL,
  "art" integer NOT NULL,
  "pvp" numeric(15,4) DEFAULT NULL,
  "barras" varchar(13) DEFAULT NULL
);
CREATE TABLE "cligru" (
  "id" integer NOT NULL,
  "g_gru" integer DEFAULT NULL,
  "g_cli" integer DEFAULT NULL,
  "g_dto" numeric(15,4) DEFAULT NULL,
  "g_dto1" varchar(2) DEFAULT NULL
);
CREATE TABLE "cliplan" (
  "id" integer NOT NULL,
  "plantilla" varchar(1) DEFAULT NULL,
  "serie" varchar(1) DEFAULT NULL,
  "alb1" integer DEFAULT NULL,
  "alb2" integer DEFAULT NULL,
  "alb3" integer DEFAULT NULL,
  "alb4" integer DEFAULT NULL,
  "alb5" integer DEFAULT NULL,
  "alb6" integer DEFAULT NULL,
  "alb7" integer DEFAULT NULL,
  "alb8" integer DEFAULT NULL,
  "alb9" integer DEFAULT NULL,
  "cliente" integer DEFAULT NULL
);
CREATE TABLE "clitpv" (
  "cli_tie" integer NOT NULL,
  "cli_cod" integer NOT NULL,
  "cli_nom" varchar(30) DEFAULT NULL,
  "cli_dom" varchar(30) DEFAULT NULL,
  "cli_cpo" varchar(5) DEFAULT NULL,
  "cli_pob" varchar(30) DEFAULT NULL,
  "cli_pro" varchar(20) DEFAULT NULL,
  "cli_nom1" varchar(30) DEFAULT NULL,
  "cli_dni" varchar(12) DEFAULT NULL,
  "cli_alta" date DEFAULT NULL,
  "cli_fecs" date DEFAULT NULL,
  "cli_te1" varchar(12) DEFAULT NULL,
  "cli_te2" varchar(12) DEFAULT NULL,
  "cli_te3" varchar(12) DEFAULT NULL,
  "cli_per" integer DEFAULT NULL,
  "cli_max" numeric(15,2) DEFAULT NULL,
  "cli_dto" numeric(15,4) DEFAULT NULL,
  "cli_ban" integer DEFAULT NULL,
  "cli_prom" integer DEFAULT NULL,
  "cli_des1" varchar(10) DEFAULT NULL,
  "cli_des2" varchar(10) DEFAULT NULL,
  "cli_des3" varchar(10) DEFAULT NULL,
  "cli_ser" varchar(1) DEFAULT NULL,
  "cli_pvp" smallint DEFAULT NULL,
  "cli_va1" date DEFAULT NULL,
  "cli_va2" date DEFAULT NULL,
  "cli_fecb" date DEFAULT NULL,
  "cli_rdif" varchar(20) DEFAULT NULL,
  "cli_tarf" integer DEFAULT NULL,
  "cli_mail" varchar(50) DEFAULT NULL
);
CREATE TABLE "comcab" (
  "any" smallint NOT NULL,
  "alb_clave" varchar(12) NOT NULL,
  "alb_num" integer DEFAULT NULL,
  "alb_serie" varchar(1) DEFAULT NULL,
  "alb_cli" integer DEFAULT NULL,
  "alb_fec" date DEFAULT NULL,
  "alb_pts" numeric(15,2) DEFAULT NULL,
  "alb_mon" integer DEFAULT NULL,
  "alb_tip" varchar(1) DEFAULT NULL,
  "alb_via" varchar(1) DEFAULT NULL,
  "alb_ref" varchar(40) DEFAULT NULL,
  "alb_abo" date DEFAULT NULL,
  "alb_rep" integer DEFAULT NULL,
  "alb_com" integer DEFAULT NULL,
  "alb_cdt" numeric(15,4) DEFAULT NULL,
  "alb_ruta" integer DEFAULT NULL,
  "alb_veh" varchar(12) DEFAULT NULL,
  "alb_pago" integer DEFAULT NULL,
  "alb_dto" numeric(15,4) DEFAULT NULL,
  "alb_fact" varchar(12) DEFAULT NULL,
  "alb_bru1" numeric(15,2) DEFAULT NULL,
  "alb_bru2" numeric(15,2) DEFAULT NULL,
  "alb_bru3" numeric(15,2) DEFAULT NULL,
  "alb_bim1" numeric(15,2) DEFAULT NULL,
  "alb_bim2" numeric(15,2) DEFAULT NULL,
  "alb_bim3" numeric(15,2) DEFAULT NULL,
  "alb_iva1" numeric(15,2) DEFAULT NULL,
  "alb_iva2" numeric(15,2) DEFAULT NULL,
  "alb_iva3" numeric(15,2) DEFAULT NULL,
  "alb_req1" numeric(15,2) DEFAULT NULL,
  "alb_req2" numeric(15,2) DEFAULT NULL,
  "alb_req3" numeric(15,2) DEFAULT NULL,
  "alb_des" numeric(15,2) DEFAULT NULL,
  "alb_tiva1" numeric(15,2) DEFAULT NULL,
  "alb_tiva2" numeric(15,2) DEFAULT NULL,
  "alb_tiva3" numeric(15,2) DEFAULT NULL,
  "alb_treq1" numeric(15,2) DEFAULT NULL,
  "alb_treq2" numeric(15,2) DEFAULT NULL,
  "alb_treq3" numeric(15,2) DEFAULT NULL,
  "alb_blan" integer DEFAULT NULL,
  "alb_pts2" numeric(15,2) DEFAULT NULL,
  "alb_st" varchar(1) DEFAULT NULL,
  "alb_des2" numeric(15,2) DEFAULT NULL,
  "alb_bru12" numeric(15,2) DEFAULT NULL,
  "alb_cont" varchar(1) DEFAULT NULL,
  "alb_pag" smallint DEFAULT NULL,
  "alb_re" smallint DEFAULT NULL,
  "alb_cta" varchar(10) DEFAULT NULL,
  "alb_fecf" date DEFAULT NULL,
  "alb_cen" integer DEFAULT NULL,
  "com_tie" integer DEFAULT NULL,
  "com_ori" char(1) DEFAULT 'O',
  "com_tip" char(1) DEFAULT NULL
);
CREATE TABLE "comlin" (
  "any" smallint NOT NULL,
  "lin_clave" varchar(12) NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_serie" varchar(1) DEFAULT NULL,
  "lin_doc" integer DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_des" varchar(35) DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_can1" numeric(15,4) DEFAULT NULL,
  "lin_can2" numeric(15,4) DEFAULT NULL,
  "lin_dev" numeric(15,4) DEFAULT NULL,
  "lin_dev1" numeric(15,4) DEFAULT NULL,
  "lin_dev2" numeric(15,4) DEFAULT NULL,
  "lin_pre" numeric(15,4) DEFAULT NULL,
  "lin_iva" numeric(15,2) DEFAULT NULL,
  "lin_dto" numeric(15,4) DEFAULT NULL,
  "lin_imp" numeric(15,2) DEFAULT NULL,
  "lin_tex" integer DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_cli" integer DEFAULT NULL,
  "lin_gru1" integer DEFAULT NULL,
  "lin_via" varchar(1) DEFAULT NULL,
  "lin_rut" integer DEFAULT NULL,
  "lin_abo" date DEFAULT NULL,
  "lin_artp" integer DEFAULT NULL,
  "lin_alm" integer DEFAULT NULL,
  "lin_car" varchar(1) DEFAULT NULL,
  "lin_env" varchar(1) DEFAULT NULL,
  "lin_enc" varchar(1) DEFAULT NULL,
  "lin_imp1" numeric(15,2) DEFAULT NULL,
  "lin_imp2" numeric(15,2) DEFAULT NULL,
  "lin_veh" varchar(12) DEFAULT NULL,
  "lin_fab" varchar(1) DEFAULT NULL,
  "lin_st" smallint DEFAULT NULL,
  "lin_en1" numeric(15,2) DEFAULT NULL,
  "lin_uni" numeric(15,4) DEFAULT NULL,
  "lin_uni1" numeric(15,4) DEFAULT NULL,
  "lin_uni2" numeric(15,4) DEFAULT NULL,
  "lin_numc" integer DEFAULT NULL,
  "lin_cfab" integer DEFAULT NULL,
  "lin_mod" integer DEFAULT NULL,
  "lin_lot" varchar(25) DEFAULT NULL
);
CREATE TABLE "compra_incid" (
  "art" integer NOT NULL,
  "doc" varchar(16) DEFAULT NULL,
  "fec" date DEFAULT NULL,
  "n" integer NOT NULL DEFAULT 0,
  "nivell" varchar(10) DEFAULT NULL,
  "cost" numeric(15,6) DEFAULT NULL
);
CREATE TABLE "diario" (
  "any" smallint NOT NULL,
  "lin_clave" varchar(12) NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_doc" integer DEFAULT NULL,
  "lin_ser" varchar(1) DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_cta" varchar(10) DEFAULT NULL,
  "lin_des" varchar(30) DEFAULT NULL,
  "lin_deb" numeric(15,2) DEFAULT NULL,
  "lin_hab" numeric(15,2) DEFAULT NULL,
  "lin_par" varchar(10) DEFAULT NULL,
  "lin_tip" integer DEFAULT NULL,
  "lin_serf" varchar(1) DEFAULT NULL,
  "lin_fra" integer DEFAULT NULL,
  "lin_imp" numeric(15,2) DEFAULT NULL,
  "lin_iva" numeric(15,2) DEFAULT NULL,
  "lin_req" numeric(15,2) DEFAULT NULL,
  "lin_totr" numeric(15,2) DEFAULT NULL,
  "lin_totf" numeric(15,2) DEFAULT NULL,
  "lin_pro" integer DEFAULT NULL,
  "lin_dep" integer DEFAULT NULL,
  "lin_sec" integer DEFAULT NULL,
  "lin_gru" integer DEFAULT NULL,
  "lin_for" varchar(25) DEFAULT NULL,
  "lin_cen" integer DEFAULT NULL,
  "lin_tras" varchar(20) DEFAULT NULL,
  "lin_sal" numeric(15,2) DEFAULT NULL,
  "lin_fecf" date DEFAULT NULL,
  "lin_full" integer DEFAULT NULL,
  "lin_pc" varchar(1) DEFAULT NULL,
  "lin_fc" date DEFAULT NULL
);
CREATE TABLE "doc_pdf" (
  "id" integer NOT NULL,
  "emp" varchar(20) NOT NULL,
  "any" integer NOT NULL,
  "clau" varchar(130) NOT NULL,
  "nom" varchar(140) NOT NULL,
  "mida" integer NOT NULL DEFAULT 0,
  "sha" char(64) DEFAULT NULL,
  "tret" smallint NOT NULL DEFAULT 0,
  "data" timestamp DEFAULT NULL
);
CREATE TABLE "doc_pdf_tros" (
  "id" integer NOT NULL,
  "n" integer NOT NULL,
  "dades" bytea NOT NULL
);
CREATE TABLE "empresa" (
  "id" integer NOT NULL,
  "em_cod" varchar(3) DEFAULT NULL,
  "em_any" varchar(5) DEFAULT NULL,
  "em_nom" varchar(30) DEFAULT NULL,
  "em_tit" varchar(30) DEFAULT NULL,
  "em_dir" varchar(30) DEFAULT NULL,
  "em_pob" varchar(30) DEFAULT NULL,
  "em_pro" varchar(25) DEFAULT NULL,
  "em_pos" varchar(5) DEFAULT NULL,
  "em_te1" varchar(12) DEFAULT NULL,
  "em_te2" varchar(12) DEFAULT NULL,
  "em_fax" varchar(12) DEFAULT NULL,
  "em_dni" varchar(12) DEFAULT NULL,
  "em_idi" smallint DEFAULT NULL,
  "em_imp" integer DEFAULT NULL,
  "em_dec" smallint DEFAULT NULL,
  "em_cane" smallint DEFAULT NULL,
  "em_cand" smallint DEFAULT NULL,
  "em_pve" smallint DEFAULT NULL,
  "em_pvd" smallint DEFAULT NULL,
  "em_acop" integer DEFAULT NULL,
  "em_fcop" integer DEFAULT NULL,
  "em_fc" integer DEFAULT NULL,
  "em_mail" varchar(50) DEFAULT NULL,
  "g_imag" varchar(25) DEFAULT NULL,
  "g_asia" integer DEFAULT NULL,
  "g_asib" integer DEFAULT NULL,
  "g_apua" integer DEFAULT NULL,
  "g_apub" integer DEFAULT NULL,
  "g_fei" date DEFAULT NULL,
  "g_fef" date DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "em_cta" varchar(10) DEFAULT NULL,
  "em_cen" smallint DEFAULT NULL,
  "em_env" smallint DEFAULT NULL,
  "em_fce" integer DEFAULT NULL,
  "em_fcd" integer DEFAULT NULL,
  "em_st" smallint DEFAULT NULL,
  "em_impl" smallint DEFAULT NULL,
  "em_sep" varchar(1) DEFAULT NULL,
  "em_reb" smallint DEFAULT NULL,
  "em_pre" smallint DEFAULT NULL,
  "em_dev" smallint DEFAULT NULL,
  "em_fac" smallint DEFAULT NULL,
  "em_com" smallint DEFAULT NULL,
  "em_real" smallint DEFAULT NULL,
  "em_pdf" varchar(60) DEFAULT NULL,
  "em_rl" smallint DEFAULT NULL,
  "em_dir1" varchar(60) DEFAULT NULL,
  "em_dir2" varchar(60) DEFAULT NULL,
  "em_fec" date DEFAULT NULL,
  "em_fec1" date DEFAULT NULL,
  "em_via" varchar(9) DEFAULT NULL,
  "em_cua" smallint DEFAULT NULL,
  "em_cc" varchar(60) DEFAULT NULL,
  "em_cb" varchar(10) DEFAULT NULL,
  "em_esp" smallint DEFAULT NULL,
  "em_firma" varchar(60) DEFAULT NULL,
  "em_prod" integer DEFAULT NULL,
  "em_caja" smallint DEFAULT NULL,
  "em_conf" varchar(20) DEFAULT NULL,
  "em_verif" smallint DEFAULT 0,
  "em_calen" smallint DEFAULT NULL,
  "em_comp" smallint DEFAULT NULL,
  "em_prv1" smallint DEFAULT NULL,
  "em_prv2" smallint DEFAULT NULL,
  "em_prv3" smallint DEFAULT NULL
);
CREATE TABLE "enc_alb" (
  "tienda" smallint NOT NULL,
  "any" smallint NOT NULL,
  "tpv_doc" integer NOT NULL,
  "alb_any" smallint NOT NULL,
  "alb_clave" varchar(20) NOT NULL,
  "creat" timestamp DEFAULT NULL,
  "treb" integer DEFAULT NULL
);
CREATE TABLE "envas" (
  "codi" integer NOT NULL,
  "nom" varchar(40) NOT NULL,
  "tipus" char(1) NOT NULL DEFAULT 'S',
  "unitat" char(1) NOT NULL DEFAULT 'P',
  "files" integer DEFAULT NULL,
  "per_fila" numeric(15,4) DEFAULT NULL,
  "kg" numeric(15,4) DEFAULT NULL,
  "conte_env" integer DEFAULT NULL,
  "conte_n" numeric(15,4) DEFAULT NULL,
  "quantitat" numeric(15,4) DEFAULT NULL,
  "compra" smallint NOT NULL DEFAULT 0,
  "art" integer DEFAULT NULL,
  "baixa" date DEFAULT NULL,
  "us" char(1) NOT NULL DEFAULT 'A',
  "files2" integer DEFAULT NULL,
  "per_fila2" numeric(15,4) DEFAULT NULL
);
CREATE TABLE "faccabc" (
  "any" smallint NOT NULL,
  "alb_clave" varchar(12) NOT NULL,
  "alb_num" integer DEFAULT NULL,
  "alb_serie" varchar(1) DEFAULT NULL,
  "alb_cli" integer DEFAULT NULL,
  "alb_fec" date DEFAULT NULL,
  "alb_pts" numeric(15,2) DEFAULT NULL,
  "alb_mon" integer DEFAULT NULL,
  "alb_tip" varchar(1) DEFAULT NULL,
  "alb_via" varchar(1) DEFAULT NULL,
  "alb_ref" varchar(40) DEFAULT NULL,
  "alb_abo" date DEFAULT NULL,
  "alb_rep" integer DEFAULT NULL,
  "alb_com" integer DEFAULT NULL,
  "alb_cdt" numeric(15,4) DEFAULT NULL,
  "alb_ruta" integer DEFAULT NULL,
  "alb_veh" varchar(12) DEFAULT NULL,
  "alb_pago" integer DEFAULT NULL,
  "alb_dto" numeric(15,4) DEFAULT NULL,
  "alb_fact" varchar(12) DEFAULT NULL,
  "alb_bru1" numeric(15,2) DEFAULT NULL,
  "alb_bru2" numeric(15,2) DEFAULT NULL,
  "alb_bru3" numeric(15,2) DEFAULT NULL,
  "alb_bim1" numeric(15,2) DEFAULT NULL,
  "alb_bim2" numeric(15,2) DEFAULT NULL,
  "alb_bim3" numeric(15,2) DEFAULT NULL,
  "alb_iva1" numeric(15,2) DEFAULT NULL,
  "alb_iva2" numeric(15,2) DEFAULT NULL,
  "alb_iva3" numeric(15,2) DEFAULT NULL,
  "alb_req1" numeric(15,2) DEFAULT NULL,
  "alb_req2" numeric(15,2) DEFAULT NULL,
  "alb_req3" numeric(15,2) DEFAULT NULL,
  "alb_des" numeric(15,2) DEFAULT NULL,
  "alb_tiva1" numeric(15,2) DEFAULT NULL,
  "alb_tiva2" numeric(15,2) DEFAULT NULL,
  "alb_tiva3" numeric(15,2) DEFAULT NULL,
  "alb_treq1" numeric(15,2) DEFAULT NULL,
  "alb_treq2" numeric(15,2) DEFAULT NULL,
  "alb_treq3" numeric(15,2) DEFAULT NULL,
  "alb_blan" integer DEFAULT NULL,
  "alb_pts2" numeric(15,2) DEFAULT NULL,
  "alb_st" varchar(1) DEFAULT NULL,
  "alb_des2" numeric(15,2) DEFAULT NULL,
  "alb_bru12" numeric(15,2) DEFAULT NULL,
  "alb_cont" varchar(1) DEFAULT NULL,
  "alb_pag" smallint DEFAULT NULL,
  "alb_re" smallint DEFAULT NULL,
  "alb_cta" varchar(10) DEFAULT NULL,
  "alb_fecf" date DEFAULT NULL,
  "alb_cen" integer DEFAULT NULL,
  "alb_csv" varchar(10) DEFAULT NULL,
  "veri_id" varchar(60) DEFAULT NULL,
  "veri_mens" varchar(30) DEFAULT NULL,
  "veri_urlqr" varchar(200) DEFAULT NULL,
  "veri_hue" varchar(100) DEFAULT NULL
);
CREATE TABLE "faclin" (
  "any" smallint NOT NULL,
  "lin_clave" varchar(12) NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_serie" varchar(1) DEFAULT NULL,
  "lin_doc" integer DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_des" varchar(35) DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_can1" numeric(15,4) DEFAULT NULL,
  "lin_can2" numeric(15,4) DEFAULT NULL,
  "lin_dev" numeric(15,4) DEFAULT NULL,
  "lin_dev1" numeric(15,4) DEFAULT NULL,
  "lin_dev2" numeric(15,4) DEFAULT NULL,
  "lin_pre" numeric(15,4) DEFAULT NULL,
  "lin_iva" numeric(15,2) DEFAULT NULL,
  "lin_dto" numeric(15,4) DEFAULT NULL,
  "lin_imp" numeric(15,2) DEFAULT NULL,
  "lin_tex" integer DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_cli" integer DEFAULT NULL,
  "lin_gru1" integer DEFAULT NULL,
  "lin_via" varchar(1) DEFAULT NULL,
  "lin_rut" integer DEFAULT NULL,
  "lin_abo" date DEFAULT NULL,
  "lin_artp" integer DEFAULT NULL,
  "lin_alm" integer DEFAULT NULL,
  "lin_car" varchar(1) DEFAULT NULL,
  "lin_env" varchar(1) DEFAULT NULL,
  "lin_enc" varchar(1) DEFAULT NULL,
  "lin_imp1" numeric(15,2) DEFAULT NULL,
  "lin_imp2" numeric(15,2) DEFAULT NULL,
  "lin_veh" varchar(12) DEFAULT NULL,
  "lin_fab" varchar(1) DEFAULT NULL,
  "lin_st" smallint DEFAULT NULL,
  "lin_en1" numeric(15,2) DEFAULT NULL,
  "lin_uni" numeric(15,4) DEFAULT NULL,
  "lin_uni1" numeric(15,4) DEFAULT NULL,
  "lin_uni2" numeric(15,4) DEFAULT NULL,
  "lin_numc" integer DEFAULT NULL,
  "lin_cfab" integer DEFAULT NULL,
  "lin_mod" integer DEFAULT NULL,
  "lin_lot" varchar(25) DEFAULT NULL,
  "lin_dalb" smallint DEFAULT NULL
);
CREATE TABLE "facmc" (
  "any" smallint NOT NULL,
  "alb_clave" varchar(12) NOT NULL,
  "alb_num" integer DEFAULT NULL,
  "alb_serie" varchar(1) DEFAULT NULL,
  "alb_cli" integer DEFAULT NULL,
  "alb_fec" date DEFAULT NULL,
  "alb_pts" numeric(15,2) DEFAULT NULL,
  "alb_mon" integer DEFAULT NULL,
  "alb_tip" varchar(1) DEFAULT NULL,
  "alb_via" varchar(1) DEFAULT NULL,
  "alb_ref" varchar(40) DEFAULT NULL,
  "alb_abo" date DEFAULT NULL,
  "alb_rep" integer DEFAULT NULL,
  "alb_com" integer DEFAULT NULL,
  "alb_cdt" numeric(15,4) DEFAULT NULL,
  "alb_ruta" integer DEFAULT NULL,
  "alb_veh" varchar(25) DEFAULT NULL,
  "alb_pago" integer DEFAULT NULL,
  "alb_dto" numeric(15,4) DEFAULT NULL,
  "alb_fact" varchar(12) DEFAULT NULL,
  "alb_bru1" numeric(15,2) DEFAULT NULL,
  "alb_bru2" numeric(15,2) DEFAULT NULL,
  "alb_bru3" numeric(15,2) DEFAULT NULL,
  "alb_bim1" numeric(15,2) DEFAULT NULL,
  "alb_bim2" numeric(15,2) DEFAULT NULL,
  "alb_bim3" numeric(15,2) DEFAULT NULL,
  "alb_iva1" numeric(15,2) DEFAULT NULL,
  "alb_iva2" numeric(15,2) DEFAULT NULL,
  "alb_iva3" numeric(15,2) DEFAULT NULL,
  "alb_req1" numeric(15,2) DEFAULT NULL,
  "alb_req2" numeric(15,2) DEFAULT NULL,
  "alb_req3" numeric(15,2) DEFAULT NULL,
  "alb_des" numeric(15,2) DEFAULT NULL,
  "alb_tiva1" numeric(15,2) DEFAULT NULL,
  "alb_tiva2" numeric(15,2) DEFAULT NULL,
  "alb_tiva3" numeric(15,2) DEFAULT NULL,
  "alb_treq1" numeric(15,2) DEFAULT NULL,
  "alb_treq2" numeric(15,2) DEFAULT NULL,
  "alb_treq3" numeric(15,2) DEFAULT NULL,
  "alb_blan" integer DEFAULT NULL,
  "alb_pts2" numeric(15,2) DEFAULT NULL,
  "alb_st" varchar(1) DEFAULT NULL,
  "alb_des2" numeric(15,2) DEFAULT NULL,
  "alb_bru12" numeric(15,2) DEFAULT NULL,
  "alb_cont" varchar(1) DEFAULT NULL,
  "alb_pag" smallint DEFAULT NULL,
  "alb_re" smallint DEFAULT NULL,
  "alb_cta" varchar(10) DEFAULT NULL,
  "alb_fecf" date DEFAULT NULL,
  "alb_cen" integer DEFAULT NULL,
  "alb_bru4" numeric(15,2) DEFAULT NULL,
  "alb_bim4" numeric(15,2) DEFAULT NULL,
  "alb_iva4" numeric(15,2) DEFAULT NULL,
  "alb_req4" numeric(15,2) DEFAULT NULL,
  "alb_tiva4" numeric(15,2) DEFAULT NULL,
  "alb_treq4" numeric(15,2) DEFAULT NULL,
  "alb_bru5" numeric(15,2) DEFAULT NULL,
  "alb_bim5" numeric(15,2) DEFAULT NULL,
  "alb_iva5" numeric(15,2) DEFAULT NULL,
  "alb_req5" numeric(15,2) DEFAULT NULL,
  "alb_tiva5" numeric(15,2) DEFAULT NULL,
  "alb_treq5" numeric(15,2) DEFAULT NULL,
  "alb_fur" varchar(12) DEFAULT NULL
);
CREATE TABLE "facml" (
  "any" smallint NOT NULL,
  "lin_clave" varchar(12) NOT NULL,
  "lin_num" smallint NOT NULL,
  "lin_serie" varchar(1) DEFAULT NULL,
  "lin_doc" integer DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_des" varchar(40) DEFAULT NULL,
  "lin_uni" numeric(15,4) DEFAULT NULL,
  "lin_env" numeric(15,4) DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_dev" numeric(15,4) DEFAULT NULL,
  "lin_pre" numeric(15,6) DEFAULT NULL,
  "lin_iva" numeric(15,2) DEFAULT NULL,
  "lin_dto" numeric(15,4) DEFAULT NULL,
  "lin_imp" numeric(15,2) DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_cli" integer DEFAULT NULL,
  "lin_gru1" integer DEFAULT NULL,
  "lin_artp" integer DEFAULT NULL,
  "lin_alm" integer DEFAULT NULL,
  "lin_fab" varchar(1) DEFAULT NULL,
  "lin_imp2" numeric(15,2) DEFAULT NULL,
  "lin_cen" integer DEFAULT NULL,
  "lin_numc" integer DEFAULT NULL,
  "lin_ten" integer DEFAULT NULL,
  "lin_pv" numeric(15,6) DEFAULT NULL,
  "lin_pvt" numeric(15,6) DEFAULT NULL,
  "lin_fb" integer DEFAULT NULL,
  "lin_dis" integer DEFAULT NULL,
  "lin_c1" integer DEFAULT NULL
);
CREATE TABLE "facrec" (
  "alb_clavef" varchar(12) NOT NULL,
  "alb_any" integer NOT NULL,
  "alb_num" integer NOT NULL,
  "alb_clave" varchar(12) DEFAULT NULL,
  "alb_cli" integer DEFAULT NULL,
  "alb_fec" date DEFAULT NULL,
  "alb_fecf" date DEFAULT NULL,
  "alb_pts" numeric(15,2) DEFAULT NULL,
  "alb_fact" integer DEFAULT NULL,
  "alb_serie" varchar(1) DEFAULT NULL,
  "alb_rem" integer DEFAULT NULL,
  "alb_ptsf" numeric(15,2) DEFAULT NULL,
  "alb_est" varchar(1) DEFAULT NULL,
  "alb_cont" varchar(1) DEFAULT NULL,
  "alb_cta" varchar(10) DEFAULT NULL,
  "alb_ctab" varchar(10) DEFAULT NULL,
  "alb_facp" varchar(12) DEFAULT NULL,
  "alb_anyt" integer DEFAULT NULL,
  "alb_fecn" date DEFAULT NULL,
  "alb_hor" varchar(8) DEFAULT NULL
);
CREATE TABLE "facrem" (
  "alb_clavef" varchar(12) NOT NULL,
  "alb_any" integer NOT NULL,
  "alb_num" integer NOT NULL,
  "alb_clave" varchar(12) DEFAULT NULL,
  "alb_cli" integer DEFAULT NULL,
  "alb_fec" date DEFAULT NULL,
  "alb_fecf" date DEFAULT NULL,
  "alb_pts" numeric(15,2) DEFAULT NULL,
  "alb_fact" integer DEFAULT NULL,
  "alb_serie" varchar(1) DEFAULT NULL,
  "alb_rem" integer DEFAULT NULL,
  "alb_ptsf" numeric(15,2) DEFAULT NULL,
  "alb_est" varchar(1) DEFAULT NULL,
  "alb_cont" varchar(1) DEFAULT NULL,
  "alb_cta" varchar(10) DEFAULT NULL,
  "alb_ctab" varchar(10) DEFAULT NULL,
  "alb_facp" varchar(12) DEFAULT NULL,
  "alb_anyt" integer DEFAULT NULL,
  "alb_fecn" date DEFAULT NULL,
  "alb_hor" varchar(8) DEFAULT NULL
);
CREATE TABLE "forcab" (
  "for_cod" numeric(15,2) NOT NULL,
  "for_des" varchar(40) DEFAULT NULL,
  "for_fec" date DEFAULT NULL,
  "for_gru" integer DEFAULT NULL,
  "for_canf" numeric(15,4) DEFAULT NULL,
  "for_tcan" numeric(15,6) DEFAULT NULL,
  "for_tot1" numeric(15,2) DEFAULT NULL,
  "for_tot2" numeric(15,2) DEFAULT NULL,
  "for_tot3" numeric(15,2) DEFAULT NULL,
  "for_pts" numeric(15,2) DEFAULT NULL,
  "for_por1" numeric(15,2) DEFAULT NULL,
  "for_por2" numeric(15,2) DEFAULT NULL,
  "for_por3" numeric(15,2) DEFAULT NULL,
  "for_tex1" varchar(50) DEFAULT NULL,
  "for_tex2" varchar(50) DEFAULT NULL,
  "for_tex3" varchar(50) DEFAULT NULL,
  "for_tex4" varchar(50) DEFAULT NULL,
  "for_ob" integer DEFAULT NULL
);
CREATE TABLE "fordes" (
  "art_cod" integer NOT NULL,
  "art_des" varchar(40) DEFAULT NULL,
  "pvc" numeric(15,4) DEFAULT NULL,
  "dto" numeric(15,4) DEFAULT NULL,
  "art_base" smallint DEFAULT NULL,
  "art_fijo" smallint DEFAULT NULL,
  "art_cta1" varchar(9) DEFAULT NULL,
  "art_cta2" varchar(9) DEFAULT NULL,
  "art_cta3" varchar(9) DEFAULT NULL
);
CREATE TABLE "fordoc" (
  "id" integer NOT NULL,
  "for_num" numeric(15,2) DEFAULT NULL,
  "for_pres" numeric(15,4) DEFAULT NULL
);
CREATE TABLE "forlin" (
  "lin_for" numeric(15,2) NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_gru" integer DEFAULT NULL,
  "lin_art" numeric(15,2) DEFAULT NULL,
  "lin_des" varchar(40) DEFAULT NULL,
  "lin_pre" numeric(15,4) DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_imp" numeric(15,4) DEFAULT NULL,
  "lin_can2" numeric(15,4) DEFAULT NULL,
  "lin_dto" numeric(15,4) DEFAULT NULL,
  "lin_car" varchar(1) DEFAULT NULL,
  "lin_canf" numeric(15,4) DEFAULT NULL,
  "lin_cme" numeric(15,6) DEFAULT NULL,
  "lin_med" varchar(15) DEFAULT NULL,
  "lin_eq" numeric(15,4) DEFAULT NULL,
  "lin_codm" integer DEFAULT NULL
);
CREATE TABLE "formats_qr2" (
  "nom" varchar(120) NOT NULL,
  "contingut" bytea NOT NULL,
  "actualitzat" timestamp NOT NULL
);
CREATE TABLE "fpago" (
  "id" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_v1" varchar(3) DEFAULT NULL,
  "g_v2" varchar(3) DEFAULT NULL,
  "g_v3" varchar(3) DEFAULT NULL,
  "g_v4" varchar(3) DEFAULT NULL,
  "g_p1" varchar(3) DEFAULT NULL,
  "g_p2" varchar(3) DEFAULT NULL,
  "g_p3" varchar(3) DEFAULT NULL,
  "g_p4" varchar(3) DEFAULT NULL,
  "g_ban" varchar(9) DEFAULT NULL,
  "g_cfp" varchar(10) DEFAULT NULL,
  "g_cc" varchar(30) DEFAULT NULL
);
CREATE TABLE "furgo_gasoil" (
  "id" integer NOT NULL,
  "mat" varchar(12) NOT NULL,
  "fec" date NOT NULL,
  "km" integer DEFAULT NULL,
  "litres" numeric(10,2) DEFAULT NULL,
  "import" numeric(10,2) DEFAULT NULL,
  "doc" varchar(30) DEFAULT NULL,
  "prov" integer DEFAULT NULL,
  "treb" integer DEFAULT NULL,
  "hora" timestamp DEFAULT NULL,
  "foto" varchar(80) DEFAULT NULL,
  "lat" numeric(9,6) DEFAULT NULL,
  "lon" numeric(9,6) DEFAULT NULL,
  "prec" integer DEFAULT NULL,
  "foto_hora" timestamp DEFAULT NULL,
  "foto_km" varchar(80) DEFAULT NULL,
  "foto_sur" varchar(80) DEFAULT NULL,
  "preu" numeric(8,3) DEFAULT NULL,
  "llegit_ia" smallint DEFAULT NULL
);
CREATE TABLE "fw_renum" (
  "any" smallint NOT NULL,
  "orig" varchar(12) NOT NULL,
  "nova" varchar(12) NOT NULL,
  "creat" timestamp DEFAULT NULL
);
CREATE TABLE "gart" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_cta" varchar(9) DEFAULT NULL
);
CREATE TABLE "gcentro" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_pro" integer DEFAULT NULL,
  "g_dep" integer DEFAULT NULL,
  "g_sec" integer DEFAULT NULL,
  "g_por" numeric(15,2) DEFAULT NULL
);
CREATE TABLE "gclien" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "gcliven" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "gconce" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(30) DEFAULT NULL
);
CREATE TABLE "gcond" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(30) NOT NULL,
  "g_prep" integer DEFAULT NULL
);
CREATE TABLE "gdepar" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "gdivisa" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_clave" varchar(5) DEFAULT NULL,
  "g_valor" numeric(15,2) DEFAULT NULL,
  "g_canvi" numeric(15,4) DEFAULT NULL,
  "g_dect" varchar(1) DEFAULT NULL,
  "g_decv" varchar(1) DEFAULT NULL
);
CREATE TABLE "gfab" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "gfact" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "gform" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_fab" integer DEFAULT NULL
);
CREATE TABLE "gimpres" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_dbf" varchar(100) DEFAULT NULL,
  "g_alb" smallint DEFAULT NULL,
  "g_fac" smallint DEFAULT NULL,
  "g_ped" smallint DEFAULT NULL,
  "g_albc" smallint DEFAULT NULL,
  "g_facc" smallint DEFAULT NULL,
  "g_reb" smallint DEFAULT NULL,
  "g_eti" smallint DEFAULT NULL,
  "g_des1" varchar(60) DEFAULT NULL
);
CREATE TABLE "gjornada" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(40) DEFAULT NULL,
  "g_col" varchar(40) DEFAULT NULL,
  "g_extra" smallint DEFAULT NULL
);
CREATE TABLE "gmed" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(12) DEFAULT NULL,
  "g_med" numeric(15,4) DEFAULT NULL,
  "g_uni" smallint DEFAULT NULL
);
CREATE TABLE "godep" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(30) DEFAULT NULL,
  "g_des1" varchar(15) DEFAULT NULL,
  "g_des2" varchar(15) DEFAULT NULL,
  "g_pos" integer DEFAULT NULL,
  "g_tip" smallint DEFAULT NULL
);
CREATE TABLE "golintar" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(30) DEFAULT NULL,
  "g_des1" varchar(15) DEFAULT NULL,
  "g_des2" varchar(15) DEFAULT NULL,
  "g_pos" integer DEFAULT NULL,
  "g_tip" smallint DEFAULT NULL,
  "g_uni" smallint DEFAULT NULL
);
CREATE TABLE "gopant" (
  "tpv_tip" varchar(2) NOT NULL,
  "tpv_cai" integer NOT NULL,
  "tpv_nump" integer NOT NULL,
  "tpv_pos" integer NOT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_pan" varchar(6) DEFAULT NULL,
  "tpv_des" varchar(15) DEFAULT NULL,
  "tpv_des1" varchar(15) DEFAULT NULL,
  "tpv_des2" varchar(15) DEFAULT NULL,
  "tpv_bmp" varchar(50) DEFAULT NULL,
  "tpv_col" varchar(15) DEFAULT NULL,
  "tpv_bold" smallint DEFAULT NULL,
  "tpv_flat" smallint DEFAULT NULL,
  "tpv_tar" integer DEFAULT NULL,
  "tpv_pda" varchar(15) DEFAULT NULL,
  "tpv_pda1" varchar(15) DEFAULT NULL,
  "tpv_pda2" varchar(15) DEFAULT NULL
);
CREATE TABLE "gotarea" (
  "g_doc" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_nom" varchar(40) DEFAULT NULL,
  "g_feci" date DEFAULT NULL,
  "g_hori" time DEFAULT NULL,
  "g_fecf" date DEFAULT NULL,
  "g_horf" time DEFAULT NULL,
  "g_est" varchar(1) DEFAULT NULL,
  "g_fecp" date DEFAULT NULL,
  "g_horp" time DEFAULT NULL,
  "g_hortp" time DEFAULT NULL,
  "g_fecr" date DEFAULT NULL,
  "g_horr" time DEFAULT NULL,
  "g_hort" time DEFAULT NULL,
  "g_dep" integer DEFAULT NULL,
  "g_des" varchar(30) DEFAULT NULL,
  "g_lin" integer DEFAULT NULL,
  "g_des1" varchar(30) DEFAULT NULL,
  "g_tar" integer DEFAULT NULL,
  "g_des2" varchar(30) DEFAULT NULL,
  "g_tip" smallint DEFAULT NULL,
  "g_uni" numeric(15,4) DEFAULT NULL
);
CREATE TABLE "gprep" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) NOT NULL
);
CREATE TABLE "gprod" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_prod" smallint DEFAULT NULL
);
CREATE TABLE "gproye" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "gruta" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "gseccio" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "gserie" (
  "g_cod" varchar(1) NOT NULL,
  "g_des" varchar(15) DEFAULT NULL,
  "g_iva" smallint DEFAULT NULL,
  "g_alb" integer DEFAULT NULL,
  "g_fac" integer DEFAULT NULL,
  "g_albc" integer DEFAULT NULL,
  "g_facc" integer DEFAULT NULL,
  "g_fc" integer DEFAULT NULL,
  "g_tar" smallint DEFAULT NULL,
  "g_igi" smallint DEFAULT NULL,
  "g_nomf" varchar(10) DEFAULT NULL,
  "g_ped" integer DEFAULT NULL,
  "g_igic" smallint DEFAULT NULL
);
CREATE TABLE "gtipo" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "gtipoimp" (
  "id" integer NOT NULL,
  "num" smallint NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_imp" integer DEFAULT NULL,
  "g_nom" varchar(50) DEFAULT NULL,
  "em_let" varchar(50) DEFAULT NULL,
  "em_size" varchar(2) DEFAULT NULL
);
CREATE TABLE "horcab" (
  "g_cod" smallint NOT NULL,
  "g_dia" smallint DEFAULT NULL,
  "g_des" varchar(30) DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_cont" smallint DEFAULT NULL,
  "g_tot" numeric(15,2) DEFAULT NULL
);
CREATE TABLE "horlin" (
  "lin_doc" integer NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_dia" smallint DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_des" varchar(35) DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_for" integer DEFAULT NULL,
  "lin_can1" numeric(15,4) DEFAULT NULL
);
CREATE TABLE "huella" (
  "id" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_hue1" varchar(255) DEFAULT NULL,
  "g_hue2" varchar(255) DEFAULT NULL,
  "g_hue3" varchar(255) DEFAULT NULL,
  "g_hue4" varchar(255) DEFAULT NULL,
  "g_hue5" varchar(255) DEFAULT NULL,
  "g_hue6" varchar(255) DEFAULT NULL,
  "g_hue7" varchar(255) DEFAULT NULL,
  "g_hue8" varchar(255) DEFAULT NULL,
  "g_hue9" varchar(255) DEFAULT NULL,
  "g_hue10" varchar(255) DEFAULT NULL
);
CREATE TABLE "imp_agent" (
  "id" integer NOT NULL,
  "nom" varchar(40) NOT NULL,
  "pc" varchar(60) DEFAULT NULL,
  "token_h" char(64) DEFAULT NULL,
  "codi" char(6) DEFAULT NULL,
  "codi_fins" timestamp DEFAULT NULL,
  "imps" text DEFAULT NULL,
  "versio" varchar(10) DEFAULT NULL,
  "vist" timestamp DEFAULT NULL,
  "ip" varchar(45) DEFAULT NULL,
  "creat" timestamp DEFAULT NULL,
  "demana_imps" smallint NOT NULL DEFAULT 0
);
CREATE TABLE "imp_assign" (
  "ter" integer NOT NULL,
  "doc" varchar(20) NOT NULL,
  "agent" integer NOT NULL,
  "imp" varchar(120) NOT NULL,
  "mode" char(1) NOT NULL DEFAULT 'G',
  "copies" smallint NOT NULL DEFAULT 1,
  "calaix" smallint NOT NULL DEFAULT 0,
  "doble" smallint NOT NULL DEFAULT 0
);
CREATE TABLE "imp_cua" (
  "id" bigint NOT NULL,
  "creat" timestamp NOT NULL,
  "agent" integer NOT NULL,
  "imp" varchar(120) NOT NULL,
  "mode" char(1) NOT NULL DEFAULT 'G',
  "copies" smallint NOT NULL DEFAULT 1,
  "calaix" smallint NOT NULL DEFAULT 0,
  "doc" varchar(20) DEFAULT NULL,
  "ter" integer DEFAULT NULL,
  "usuari" varchar(40) DEFAULT NULL,
  "titol" varchar(120) DEFAULT NULL,
  "html" text DEFAULT NULL,
  "text" text DEFAULT NULL,
  "estat" char(1) NOT NULL DEFAULT 'P',
  "enviat" timestamp DEFAULT NULL,
  "fet" timestamp DEFAULT NULL,
  "error" varchar(250) DEFAULT NULL,
  "doble" smallint NOT NULL DEFAULT 0
);
CREATE TABLE "incid_hist" (
  "id" integer NOT NULL,
  "inc" integer NOT NULL,
  "treb" integer NOT NULL,
  "nom" varchar(60) DEFAULT NULL,
  "lloc" varchar(100) DEFAULT NULL,
  "data" timestamp DEFAULT NULL,
  "acc" char(1) NOT NULL
);
CREATE TABLE "incid_llegit" (
  "inc" integer NOT NULL,
  "treb" integer NOT NULL,
  "nom" varchar(60) DEFAULT NULL,
  "llegit" timestamp DEFAULT NULL,
  "lloc" varchar(100) DEFAULT NULL,
  "ures" integer NOT NULL DEFAULT 0
);
CREATE TABLE "incid_resp" (
  "id" integer NOT NULL,
  "inc" integer NOT NULL,
  "treb" integer NOT NULL,
  "nom" varchar(60) DEFAULT NULL,
  "lloc" varchar(100) DEFAULT NULL,
  "data" timestamp DEFAULT NULL,
  "txt" text DEFAULT NULL,
  "per" varchar(2000) DEFAULT NULL
);
CREATE TABLE "incid_treb" (
  "id" integer NOT NULL,
  "conc" varchar(4) DEFAULT NULL,
  "tip" varchar(4) NOT NULL,
  "cod" integer DEFAULT NULL,
  "nom" varchar(80) DEFAULT NULL,
  "data_ini" date DEFAULT NULL,
  "data_fi" date DEFAULT NULL,
  "descr" text DEFAULT NULL,
  "creat" timestamp DEFAULT NULL,
  "usuari" varchar(40) DEFAULT NULL,
  "cjor" integer DEFAULT NULL,
  "estat" char(1) DEFAULT NULL,
  "tancat" timestamp DEFAULT NULL,
  "per" varchar(2000) DEFAULT NULL,
  "de" integer DEFAULT NULL
);
CREATE TABLE "inventario" (
  "any" smallint NOT NULL,
  "lin_doc" integer NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_alm" integer DEFAULT NULL,
  "lin_des" varchar(35) DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_can1" numeric(15,4) DEFAULT NULL,
  "lin_st" numeric(15,4) DEFAULT NULL,
  "lin_com" varchar(25) DEFAULT NULL,
  "lin_fin" varchar(1) DEFAULT NULL,
  "lin_hor" time DEFAULT NULL,
  "lin_lot" varchar(35) DEFAULT NULL,
  "lin_cad" date DEFAULT NULL
);
CREATE TABLE "jornada" (
  "g_cod" integer NOT NULL,
  "g_fec" date NOT NULL,
  "g_des" varchar(40) DEFAULT NULL,
  "g_hore" time DEFAULT NULL,
  "g_hors" time DEFAULT NULL,
  "g_hore1" time DEFAULT NULL,
  "g_hors1" time DEFAULT NULL,
  "g_com1" varchar(75) DEFAULT NULL,
  "g_tie" integer DEFAULT NULL,
  "g_tip" integer DEFAULT NULL,
  "g_des1" varchar(40) DEFAULT NULL
);
CREATE TABLE "jornadap" (
  "any" smallint NOT NULL,
  "g_cod" integer NOT NULL,
  "g_fec" date NOT NULL,
  "g_hore" time NOT NULL,
  "g_hors" time DEFAULT NULL,
  "g_des" varchar(40) DEFAULT NULL,
  "g_dni" varchar(10) DEFAULT NULL,
  "g_hor" varchar(5) DEFAULT NULL
);
CREATE TABLE "lotes" (
  "lin_any" varchar(4) NOT NULL,
  "lin_clave" varchar(12) NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_nl" integer DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_des" varchar(35) DEFAULT NULL,
  "lin_uni" numeric(15,4) DEFAULT NULL,
  "lin_env" numeric(15,2) DEFAULT NULL,
  "lin_can" numeric(15,4) DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_ver" varchar(10) DEFAULT NULL,
  "lin_lot" varchar(35) DEFAULT NULL,
  "lin_tem" numeric(15,2) DEFAULT NULL,
  "lin_clave1" varchar(10) DEFAULT NULL,
  "lin_dest" varchar(12) DEFAULT NULL,
  "lin_est" integer DEFAULT NULL,
  "lin_com" varchar(80) DEFAULT NULL
);
CREATE TABLE "mail" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer DEFAULT NULL,
  "g_tra" integer DEFAULT NULL,
  "g_rem" varchar(80) DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_hor" time DEFAULT NULL,
  "g_des" varchar(80) DEFAULT NULL,
  "g_er" varchar(1) DEFAULT NULL,
  "g_tex" text DEFAULT NULL
);
CREATE TABLE "missatges" (
  "id" integer NOT NULL,
  "data_ini" date NOT NULL,
  "data_fi" date NOT NULL,
  "tie" integer NOT NULL DEFAULT 0,
  "titol" varchar(80) DEFAULT NULL,
  "text" text DEFAULT NULL,
  "adj_nom" varchar(120) DEFAULT NULL,
  "adj_tip" varchar(4) DEFAULT NULL,
  "adj_mida" integer DEFAULT NULL,
  "creat" timestamp DEFAULT NULL,
  "usuari" varchar(40) DEFAULT NULL,
  "ties" varchar(1000) DEFAULT NULL,
  "trebs" varchar(2000) DEFAULT NULL,
  "tipus" char(1) DEFAULT NULL,
  "opcions" text DEFAULT NULL,
  "multi" smallint NOT NULL DEFAULT 0
);
CREATE TABLE "missatges_adj" (
  "id" integer NOT NULL,
  "dades" bytea DEFAULT NULL
);
CREATE TABLE "missatges_inc" (
  "msg" integer NOT NULL,
  "dia" date NOT NULL,
  "fet" timestamp DEFAULT NULL
);
CREATE TABLE "missatges_llegit" (
  "id" integer NOT NULL,
  "msg" integer NOT NULL,
  "tie" integer NOT NULL DEFAULT 0,
  "treb" integer NOT NULL DEFAULT 0,
  "treb_nom" varchar(60) DEFAULT NULL,
  "llegit" timestamp DEFAULT NULL,
  "resposta" text DEFAULT NULL,
  "vots" varchar(200) DEFAULT NULL
);
CREATE TABLE "missatges_pag" (
  "id" integer NOT NULL,
  "n" integer NOT NULL,
  "dades" bytea DEFAULT NULL
);
CREATE TABLE "missatges_vist" (
  "tie" integer NOT NULL,
  "dia" date NOT NULL
);
CREATE TABLE "nit_lin" (
  "id" integer NOT NULL,
  "ordre" integer NOT NULL DEFAULT 0,
  "actiu" smallint NOT NULL DEFAULT 1,
  "tipus" varchar(8) NOT NULL,
  "nom" varchar(60) DEFAULT NULL,
  "c1" integer DEFAULT NULL,
  "c2" integer DEFAULT NULL,
  "v1" integer DEFAULT NULL,
  "v2" integer DEFAULT NULL,
  "gart" integer DEFAULT NULL,
  "pob" integer DEFAULT NULL,
  "sers" varchar(40) DEFAULT NULL,
  "darrer" timestamp DEFAULT NULL,
  "d_des" date DEFAULT NULL,
  "d_fin" date DEFAULT NULL,
  "imp_ag" integer DEFAULT NULL,
  "impr" varchar(120) DEFAULT NULL,
  "gcli" integer DEFAULT NULL,
  "cam" varchar(20) DEFAULT NULL,
  "pdep" integer DEFAULT NULL
);
CREATE TABLE "obr_dep" (
  "id" integer NOT NULL,
  "dep_prov" integer NOT NULL,
  "dep_cod" integer NOT NULL,
  "dep_des" varchar(40) NOT NULL DEFAULT '',
  "dep_gart" varchar(255) NOT NULL DEFAULT ''
);
CREATE TABLE "ofertes_ticenc" (
  "tienda" smallint NOT NULL,
  "any" smallint NOT NULL,
  "tpv_z" integer NOT NULL,
  "tpv_doc" integer NOT NULL,
  "enc" integer DEFAULT NULL
);
CREATE TABLE "pantalla_avis_tret" (
  "dia" date NOT NULL,
  "clau" char(32) NOT NULL,
  "creat" timestamp DEFAULT NULL
);
CREATE TABLE "planalb" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(20) DEFAULT NULL,
  "g_dia" integer DEFAULT NULL,
  "g_fec" date DEFAULT NULL
);
CREATE TABLE "prede" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_tip" integer DEFAULT NULL
);
CREATE TABLE "predelin" (
  "lin_clave" varchar(12) NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_doc" integer DEFAULT NULL,
  "lin_ser" varchar(1) DEFAULT NULL,
  "lin_fec" date DEFAULT NULL,
  "lin_cta" varchar(10) DEFAULT NULL,
  "lin_des" varchar(30) DEFAULT NULL,
  "lin_deb" numeric(15,2) DEFAULT NULL,
  "lin_hab" numeric(15,2) DEFAULT NULL,
  "lin_par" varchar(10) DEFAULT NULL,
  "lin_tip" integer DEFAULT NULL,
  "lin_serf" varchar(1) DEFAULT NULL,
  "lin_fra" integer DEFAULT NULL,
  "lin_imp" numeric(15,2) DEFAULT NULL,
  "lin_iva" numeric(15,2) DEFAULT NULL,
  "lin_req" numeric(15,2) DEFAULT NULL,
  "lin_totr" numeric(15,2) DEFAULT NULL,
  "lin_totf" numeric(15,2) DEFAULT NULL,
  "lin_pro" integer DEFAULT NULL,
  "lin_dep" integer DEFAULT NULL,
  "lin_sec" integer DEFAULT NULL,
  "lin_gru" integer DEFAULT NULL,
  "lin_for" varchar(25) DEFAULT NULL,
  "lin_cen" integer DEFAULT NULL,
  "lin_tras" varchar(20) DEFAULT NULL,
  "lin_sal" numeric(15,2) DEFAULT NULL,
  "lin_fecf" date DEFAULT NULL,
  "lin_full" integer DEFAULT NULL
);
CREATE TABLE "proveed" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(40) DEFAULT NULL,
  "g_nom" varchar(40) DEFAULT NULL,
  "g_dom" varchar(40) DEFAULT NULL,
  "g_cpo" varchar(5) DEFAULT NULL,
  "g_pob" varchar(40) DEFAULT NULL,
  "g_pro" varchar(30) DEFAULT NULL,
  "g_dni" varchar(12) DEFAULT NULL,
  "g_per" varchar(30) DEFAULT NULL,
  "g_te1" varchar(12) DEFAULT NULL,
  "g_te2" varchar(12) DEFAULT NULL,
  "g_te3" varchar(12) DEFAULT NULL,
  "g_mail" varchar(90) DEFAULT NULL,
  "g_com" numeric(15,2) DEFAULT NULL,
  "cli_con" varchar(9) DEFAULT NULL,
  "g_req" smallint DEFAULT NULL,
  "cli_for" integer DEFAULT NULL,
  "cli_pag1" varchar(2) DEFAULT NULL,
  "cli_pag2" varchar(2) DEFAULT NULL,
  "cli_reb" smallint DEFAULT NULL,
  "cli_dto" numeric(15,4) DEFAULT NULL,
  "g_par" varchar(9) DEFAULT NULL,
  "g_ctd" varchar(9) DEFAULT NULL,
  "cli_cen" integer DEFAULT NULL,
  "g_mat" smallint DEFAULT NULL,
  "g_ver" smallint DEFAULT NULL,
  "g_ob" smallint DEFAULT NULL,
  "g_al" date DEFAULT NULL,
  "g_baj" date DEFAULT NULL,
  "g_impc" integer DEFAULT NULL,
  "g_impf" integer DEFAULT NULL,
  "g_impa" integer DEFAULT NULL,
  "cli_serie" varchar(1) DEFAULT NULL,
  "cli_ban" integer DEFAULT NULL,
  "cli_noi" varchar(20) DEFAULT NULL,
  "cli_iban" varchar(4) DEFAULT NULL,
  "g_esp" smallint DEFAULT NULL,
  "cli_mail" varchar(90) DEFAULT NULL,
  "cli_web" varchar(60) DEFAULT NULL,
  "g_var" varchar(20) DEFAULT NULL,
  "g_ofi" varchar(5) DEFAULT NULL,
  "g_dc" varchar(2) DEFAULT NULL,
  "g_cc" varchar(10) DEFAULT NULL,
  "g_norma" varchar(20) DEFAULT NULL,
  "g_alm" integer DEFAULT NULL
);
CREATE TABLE "prvcab" (
  "id" integer NOT NULL,
  "tienda" smallint NOT NULL,
  "data" date NOT NULL,
  "via" smallint NOT NULL DEFAULT 1,
  "creat" timestamp DEFAULT NULL,
  "usuari" varchar(40) DEFAULT NULL,
  "com_key" varchar(30) DEFAULT NULL,
  "tip" char(1) NOT NULL DEFAULT 'P'
);
CREATE TABLE "prvlin" (
  "cab" integer NOT NULL,
  "num" integer NOT NULL,
  "art" integer NOT NULL,
  "des" varchar(40) DEFAULT NULL,
  "mitj" double precision DEFAULT NULL,
  "ult" double precision DEFAULT NULL,
  "dev" double precision DEFAULT NULL,
  "prop" double precision DEFAULT NULL,
  "can" double precision DEFAULT NULL,
  "prep" smallint NOT NULL DEFAULT 0,
  "enc" double precision DEFAULT NULL
);
CREATE TABLE "registre" (
  "id" bigint NOT NULL,
  "data" timestamp NOT NULL,
  "app" varchar(4) DEFAULT NULL,
  "tienda" integer DEFAULT NULL,
  "terminal" integer DEFAULT NULL,
  "aparell" varchar(12) DEFAULT NULL,
  "ip" varchar(45) DEFAULT NULL,
  "treb" integer DEFAULT NULL,
  "usuari" varchar(40) DEFAULT NULL,
  "accio" varchar(40) DEFAULT NULL,
  "detall" varchar(255) DEFAULT NULL
);
CREATE TABLE "reparte" (
  "id" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(30) DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_per" varchar(30) DEFAULT NULL,
  "g_dom" varchar(30) DEFAULT NULL,
  "g_cpo" varchar(5) DEFAULT NULL,
  "g_pob" varchar(20) DEFAULT NULL,
  "g_pro" varchar(20) DEFAULT NULL,
  "g_dni" varchar(12) DEFAULT NULL,
  "g_te1" varchar(12) DEFAULT NULL,
  "g_te2" varchar(12) DEFAULT NULL,
  "g_te3" varchar(12) DEFAULT NULL,
  "g_mail" varchar(25) DEFAULT NULL,
  "g_com" numeric(15,2) DEFAULT NULL,
  "g_con" varchar(9) DEFAULT NULL,
  "g_req" smallint DEFAULT NULL
);
CREATE TABLE "repres" (
  "id" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(30) DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_per" varchar(30) DEFAULT NULL,
  "g_dom" varchar(30) DEFAULT NULL,
  "g_cpo" varchar(5) DEFAULT NULL,
  "g_pob" varchar(20) DEFAULT NULL,
  "g_pro" varchar(20) DEFAULT NULL,
  "g_dni" varchar(12) DEFAULT NULL,
  "g_te1" varchar(12) DEFAULT NULL,
  "g_te2" varchar(12) DEFAULT NULL,
  "g_te3" varchar(12) DEFAULT NULL,
  "g_mail" varchar(25) DEFAULT NULL,
  "g_com" numeric(15,2) DEFAULT NULL,
  "g_con" varchar(9) DEFAULT NULL,
  "g_req" smallint DEFAULT NULL
);
CREATE TABLE "saldos" (
  "any" smallint NOT NULL,
  "g_clave" varchar(10) NOT NULL,
  "g_cod" varchar(12) DEFAULT NULL,
  "g_serie" varchar(1) DEFAULT NULL,
  "lin_deb" numeric(15,2) DEFAULT NULL,
  "lin_hab" numeric(15,2) DEFAULT NULL,
  "lin_sal" numeric(15,2) DEFAULT NULL,
  "lin_deb1" numeric(15,2) DEFAULT NULL,
  "lin_deb2" numeric(15,2) DEFAULT NULL,
  "lin_deb3" numeric(15,2) DEFAULT NULL,
  "lin_deb4" numeric(15,2) DEFAULT NULL,
  "lin_deb5" numeric(15,2) DEFAULT NULL,
  "lin_deb6" numeric(15,2) DEFAULT NULL,
  "lin_deb7" numeric(15,2) DEFAULT NULL,
  "lin_deb8" numeric(15,2) DEFAULT NULL,
  "lin_deb9" numeric(15,2) DEFAULT NULL,
  "lin_deb10" numeric(15,2) DEFAULT NULL,
  "lin_deb11" numeric(15,2) DEFAULT NULL,
  "lin_deb12" numeric(15,2) DEFAULT NULL,
  "lin_hab1" numeric(15,2) DEFAULT NULL,
  "lin_hab2" numeric(15,2) DEFAULT NULL,
  "lin_hab3" numeric(15,2) DEFAULT NULL,
  "lin_hab4" numeric(15,2) DEFAULT NULL,
  "lin_hab5" numeric(15,2) DEFAULT NULL,
  "lin_hab6" numeric(15,2) DEFAULT NULL,
  "lin_hab7" numeric(15,2) DEFAULT NULL,
  "lin_hab8" numeric(15,2) DEFAULT NULL,
  "lin_hab9" numeric(15,2) DEFAULT NULL,
  "lin_hab10" numeric(15,2) DEFAULT NULL,
  "lin_hab11" numeric(15,2) DEFAULT NULL,
  "lin_hab12" numeric(15,2) DEFAULT NULL,
  "lin_pre1" numeric(15,4) DEFAULT NULL,
  "lin_pre2" numeric(15,4) DEFAULT NULL,
  "lin_pre3" numeric(15,4) DEFAULT NULL,
  "lin_pre4" numeric(15,4) DEFAULT NULL,
  "lin_pre5" numeric(15,4) DEFAULT NULL,
  "lin_pre6" numeric(15,4) DEFAULT NULL,
  "lin_pre7" numeric(15,4) DEFAULT NULL,
  "lin_pre8" numeric(15,4) DEFAULT NULL,
  "lin_pre9" numeric(15,4) DEFAULT NULL,
  "lin_pre10" numeric(15,4) DEFAULT NULL,
  "lin_pre11" numeric(15,4) DEFAULT NULL,
  "lin_pre12" numeric(15,4) DEFAULT NULL
);
CREATE TABLE "seg_servidor" (
  "kid" char(8) NOT NULL,
  "des" integer NOT NULL,
  "vist" integer NOT NULL
);
CREATE TABLE "subcta" (
  "any" smallint NOT NULL,
  "g_cod" varchar(12) NOT NULL,
  "g_des" varchar(40) DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_dni" varchar(12) DEFAULT NULL,
  "g_dom" varchar(30) DEFAULT NULL,
  "g_pob" varchar(30) DEFAULT NULL,
  "g_pro" varchar(20) DEFAULT NULL,
  "g_cpo" varchar(6) DEFAULT NULL,
  "g_var" integer DEFAULT NULL
);
CREATE TABLE "t11alerg" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "art_cod" integer NOT NULL,
  "art_ale" integer NOT NULL
);
CREATE TABLE "t11art" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "art_cod" integer NOT NULL,
  "art_codp" integer DEFAULT NULL,
  "art_des" varchar(30) DEFAULT NULL,
  "art_gru" integer DEFAULT NULL,
  "art_ven" integer DEFAULT NULL,
  "art_cai" integer DEFAULT NULL,
  "art_iva" smallint DEFAULT NULL,
  "art_cos" double precision DEFAULT NULL,
  "art_st" smallint DEFAULT NULL,
  "art_min" integer DEFAULT NULL,
  "art_imag" varchar(50) DEFAULT NULL,
  "art_col" varchar(15) DEFAULT NULL,
  "art_pts" smallint DEFAULT NULL,
  "art_pes" smallint DEFAULT NULL,
  "art_conf" varchar(5) DEFAULT NULL,
  "art_bar" varchar(16) DEFAULT NULL,
  "art_dia" smallint DEFAULT NULL,
  "art_imp" integer DEFAULT NULL,
  "art_tex" varchar(50) DEFAULT NULL,
  "art_bmp" varchar(50) DEFAULT NULL,
  "art_bmpe" smallint DEFAULT NULL,
  "art_texe" smallint DEFAULT NULL,
  "art_tie" smallint DEFAULT NULL,
  "art_bl" integer DEFAULT NULL,
  "art_pesk" double precision DEFAULT NULL
);
CREATE TABLE "t11artb" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "art_cod" integer DEFAULT NULL,
  "art_codm" integer DEFAULT NULL,
  "art_des" varchar(25) DEFAULT NULL,
  "art_can" double precision DEFAULT NULL,
  "art_tar" integer DEFAULT NULL
);
CREATE TABLE "t11artm" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "art_cod" integer DEFAULT NULL,
  "art_codm" integer DEFAULT NULL,
  "art_des" varchar(25) DEFAULT NULL,
  "art_can" double precision DEFAULT NULL,
  "art_tar" integer DEFAULT NULL
);
CREATE TABLE "t11artn" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_cli" smallint DEFAULT NULL,
  "g_tra" smallint DEFAULT NULL,
  "g_num" double precision DEFAULT NULL,
  "g_vis" smallint DEFAULT NULL
);
CREATE TABLE "t11prom" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "art_doc" integer NOT NULL,
  "art_nom" varchar(30) DEFAULT NULL,
  "art_fec" date DEFAULT NULL,
  "art_fec1" date DEFAULT NULL,
  "art_cod" integer DEFAULT NULL,
  "art_cod1" integer DEFAULT NULL,
  "art_gru" integer DEFAULT NULL,
  "g_mhori" time DEFAULT NULL,
  "g_mhorf" time DEFAULT NULL,
  "g_thori" time DEFAULT NULL,
  "g_thorf" time DEFAULT NULL,
  "art_tar" integer DEFAULT NULL,
  "art_dto" double precision DEFAULT NULL
);
CREATE TABLE "t11tar" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "art_cod" integer NOT NULL,
  "art_tar" integer NOT NULL,
  "pv1" double precision DEFAULT NULL,
  "pv1s" double precision DEFAULT NULL,
  "dto1" double precision DEFAULT NULL
);
CREATE TABLE "t11tarpda" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_cli" smallint DEFAULT NULL,
  "g_tra" smallint DEFAULT NULL,
  "g_num" double precision DEFAULT NULL
);
CREATE TABLE "t12cli" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "cli_cod" integer NOT NULL,
  "cli_nom" varchar(30) DEFAULT NULL,
  "cli_dom" varchar(30) DEFAULT NULL,
  "cli_cpo" varchar(5) DEFAULT NULL,
  "cli_pob" varchar(30) DEFAULT NULL,
  "cli_pro" varchar(20) DEFAULT NULL,
  "cli_nom1" varchar(30) DEFAULT NULL,
  "cli_dni" varchar(12) DEFAULT NULL,
  "cli_alta" date DEFAULT NULL,
  "cli_fecs" date DEFAULT NULL,
  "cli_te1" varchar(12) DEFAULT NULL,
  "cli_te2" varchar(12) DEFAULT NULL,
  "cli_te3" varchar(12) DEFAULT NULL,
  "cli_per" integer DEFAULT NULL,
  "cli_max" double precision DEFAULT NULL,
  "cli_dto" double precision DEFAULT NULL,
  "cli_ban" integer DEFAULT NULL,
  "cli_prom" integer DEFAULT NULL,
  "cli_des1" varchar(10) DEFAULT NULL,
  "cli_des2" varchar(10) DEFAULT NULL,
  "cli_des3" varchar(10) DEFAULT NULL,
  "cli_ser" varchar(1) DEFAULT NULL,
  "cli_pvp" smallint DEFAULT NULL,
  "cli_va1" date DEFAULT NULL,
  "cli_va2" date DEFAULT NULL,
  "cli_fecb" date DEFAULT NULL,
  "cli_rdif" varchar(20) DEFAULT NULL,
  "cli_tarf" integer DEFAULT NULL,
  "cli_mail" varchar(50) DEFAULT NULL
);
CREATE TABLE "t12tras" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "cli_cod" integer DEFAULT NULL,
  "cli_nom" varchar(30) DEFAULT NULL,
  "cli_dom" varchar(30) DEFAULT NULL,
  "cli_cpo" varchar(5) DEFAULT NULL,
  "cli_pob" varchar(30) DEFAULT NULL,
  "cli_pro" varchar(20) DEFAULT NULL,
  "cli_nom1" varchar(30) DEFAULT NULL,
  "cli_dni" varchar(12) DEFAULT NULL,
  "cli_alta" date DEFAULT NULL,
  "cli_fecs" date DEFAULT NULL,
  "cli_te1" varchar(12) DEFAULT NULL,
  "cli_te2" varchar(12) DEFAULT NULL,
  "cli_te3" varchar(12) DEFAULT NULL,
  "cli_per" integer DEFAULT NULL,
  "cli_max" double precision DEFAULT NULL,
  "cli_dto" double precision DEFAULT NULL,
  "cli_ban" integer DEFAULT NULL,
  "cli_prom" integer DEFAULT NULL,
  "cli_des1" varchar(10) DEFAULT NULL,
  "cli_des2" varchar(10) DEFAULT NULL,
  "cli_des3" varchar(10) DEFAULT NULL,
  "cli_ser" varchar(1) DEFAULT NULL,
  "cli_pvp" smallint DEFAULT NULL,
  "cli_va1" date DEFAULT NULL,
  "cli_va2" date DEFAULT NULL,
  "cli_fecb" date DEFAULT NULL,
  "cli_rdif" varchar(20) DEFAULT NULL,
  "cli_tarf" integer DEFAULT NULL,
  "cli_mail" varchar(50) DEFAULT NULL
);
CREATE TABLE "t13hue" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer DEFAULT NULL,
  "g_hue1" varchar(255) DEFAULT NULL,
  "g_hue2" varchar(255) DEFAULT NULL,
  "g_hue3" varchar(255) DEFAULT NULL,
  "g_hue4" varchar(255) DEFAULT NULL,
  "g_hue5" varchar(255) DEFAULT NULL,
  "g_hue6" varchar(255) DEFAULT NULL,
  "g_hue7" varchar(255) DEFAULT NULL,
  "g_hue8" varchar(255) DEFAULT NULL,
  "g_hue9" varchar(255) DEFAULT NULL,
  "g_hue10" varchar(255) DEFAULT NULL
);
CREATE TABLE "t13ten" (
  "id" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_tie" integer DEFAULT NULL
);
CREATE TABLE "t13tra" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_bmp" varchar(50) DEFAULT NULL,
  "g_dom" varchar(35) DEFAULT NULL,
  "g_pob" varchar(25) DEFAULT NULL,
  "g_te1" varchar(12) DEFAULT NULL,
  "g_te2" varchar(12) DEFAULT NULL,
  "g_dni" varchar(12) DEFAULT NULL,
  "g_cat" varchar(35) DEFAULT NULL,
  "g_acc" varchar(40) DEFAULT NULL,
  "g_cla" varchar(100) DEFAULT NULL,
  "g_act" smallint DEFAULT NULL,
  "g_men" varchar(1) DEFAULT NULL,
  "g_tra" integer DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_hore" time DEFAULT NULL,
  "g_tpv" smallint DEFAULT NULL,
  "g_tie" smallint DEFAULT NULL,
  "g_caj" smallint DEFAULT NULL,
  "g_alta" date DEFAULT NULL,
  "g_baja" date DEFAULT NULL,
  "cli_va1" date DEFAULT NULL,
  "cli_va2" date DEFAULT NULL,
  "g_mail1" varchar(50) DEFAULT NULL,
  "g_smtp1" varchar(50) DEFAULT NULL,
  "g_cta1" varchar(50) DEFAULT NULL,
  "g_pw1" varchar(50) DEFAULT NULL,
  "g_au1" smallint DEFAULT NULL,
  "g_pop" varchar(50) DEFAULT NULL,
  "g_ten" integer DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_cc" varchar(50) DEFAULT NULL,
  "g_cc1" varchar(50) DEFAULT NULL
);
CREATE TABLE "t14iva" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" smallint DEFAULT NULL,
  "tpci" double precision DEFAULT NULL,
  "g_cv" varchar(9) DEFAULT NULL
);
CREATE TABLE "t15conf" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "tpv_tip" varchar(2) NOT NULL,
  "tpv_cai" integer NOT NULL,
  "tpv_nump" integer NOT NULL,
  "tpv_pos" integer NOT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_pan" varchar(6) DEFAULT NULL,
  "tpv_des" varchar(15) DEFAULT NULL,
  "tpv_des1" varchar(15) DEFAULT NULL,
  "tpv_des2" varchar(15) DEFAULT NULL,
  "tpv_bmp" varchar(50) DEFAULT NULL,
  "tpv_col" varchar(15) DEFAULT NULL,
  "tpv_bold" smallint DEFAULT NULL,
  "tpv_flat" smallint DEFAULT NULL,
  "tpv_tar" integer DEFAULT NULL,
  "tpv_pda" varchar(15) DEFAULT NULL,
  "tpv_pda1" varchar(15) DEFAULT NULL,
  "tpv_pda2" varchar(15) DEFAULT NULL
);
CREATE TABLE "t15cp" (
  "id" integer NOT NULL,
  "num" smallint NOT NULL,
  "tpv_tip" varchar(2) DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_nump" integer DEFAULT NULL,
  "tpv_pos" integer DEFAULT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_pan" varchar(6) DEFAULT NULL,
  "tpv_des" varchar(15) DEFAULT NULL,
  "tpv_des1" varchar(15) DEFAULT NULL,
  "tpv_des2" varchar(15) DEFAULT NULL,
  "tpv_bmp" varchar(50) DEFAULT NULL,
  "tpv_col" varchar(15) DEFAULT NULL,
  "tpv_bold" smallint DEFAULT NULL,
  "tpv_flat" smallint DEFAULT NULL,
  "tpv_tar" integer DEFAULT NULL,
  "tpv_pda" varchar(15) DEFAULT NULL,
  "tpv_pda1" varchar(15) DEFAULT NULL,
  "tpv_pda2" varchar(15) DEFAULT NULL
);
CREATE TABLE "t15gp" (
  "id" integer NOT NULL,
  "num" smallint NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_bmp" varchar(50) DEFAULT NULL,
  "g_pos" integer DEFAULT NULL
);
CREATE TABLE "t15pant" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(30) DEFAULT NULL,
  "g_tip" integer DEFAULT NULL,
  "g_pda" smallint DEFAULT NULL
);
CREATE TABLE "t21cab" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_z" integer NOT NULL,
  "tpv_doc" integer NOT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_ser" varchar(1) DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_nom" varchar(20) DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_hor" varchar(8) DEFAULT NULL,
  "tpv_tot" double precision DEFAULT NULL,
  "tpv_efe" double precision DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_mon" varchar(6) DEFAULT NULL,
  "tpv_tmon" double precision DEFAULT NULL,
  "tpv_cob" integer DEFAULT NULL,
  "tpv_ten" varchar(1) DEFAULT NULL,
  "tpv_win" varchar(12) DEFAULT NULL,
  "tpv_mes" integer DEFAULT NULL,
  "tpv_tur" integer DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL,
  "tpv_tot1" double precision DEFAULT NULL,
  "veri_id" varchar(60) DEFAULT NULL,
  "veri_mens" varchar(30) DEFAULT NULL,
  "veri_urlqr" varchar(200) DEFAULT NULL,
  "veri_hue" varchar(100) DEFAULT NULL
);
CREATE TABLE "t21lin" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_z" integer NOT NULL,
  "tpv_doc" integer NOT NULL,
  "tpv_num" integer NOT NULL,
  "tpv_ser" varchar(10) DEFAULT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_des" varchar(30) DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_pre" double precision DEFAULT NULL,
  "tpv_imp" double precision DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_hor" varchar(8) DEFAULT NULL,
  "tpv_gru" integer DEFAULT NULL,
  "tpv_gcai" integer DEFAULT NULL,
  "tpv_ten" varchar(1) DEFAULT NULL,
  "tpv_term" integer DEFAULT NULL,
  "tpv_mes" integer DEFAULT NULL,
  "tpv_tur" integer DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL
);
CREATE TABLE "t21tras" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_z" integer DEFAULT NULL,
  "tpv_doc" integer DEFAULT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_ser" varchar(1) DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_nom" varchar(20) DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_hor" varchar(5) DEFAULT NULL,
  "tpv_tot" double precision DEFAULT NULL,
  "tpv_efe" double precision DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_mon" varchar(6) DEFAULT NULL,
  "tpv_tmon" double precision DEFAULT NULL,
  "tpv_cob" integer DEFAULT NULL,
  "tpv_ten" varchar(1) DEFAULT NULL,
  "tpv_win" varchar(12) DEFAULT NULL,
  "tpv_mes" integer DEFAULT NULL,
  "tpv_tur" integer DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL
);
CREATE TABLE "t21trasl" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_z" integer DEFAULT NULL,
  "tpv_doc" integer DEFAULT NULL,
  "tpv_num" integer DEFAULT NULL,
  "tpv_ser" varchar(10) DEFAULT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_des" varchar(30) DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_pre" double precision DEFAULT NULL,
  "tpv_imp" double precision DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_hor" varchar(5) DEFAULT NULL,
  "tpv_gru" integer DEFAULT NULL,
  "tpv_gcai" integer DEFAULT NULL,
  "tpv_ten" varchar(1) DEFAULT NULL,
  "tpv_term" integer DEFAULT NULL,
  "tpv_mes" integer DEFAULT NULL,
  "tpv_tur" integer DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL
);
CREATE TABLE "t22cob" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_z" integer NOT NULL,
  "tpv_doc" integer NOT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_ser" varchar(1) DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_nom" varchar(20) DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_hor" varchar(5) DEFAULT NULL,
  "tpv_tot" double precision DEFAULT NULL,
  "tpv_efe" double precision DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_mon" varchar(6) DEFAULT NULL,
  "tpv_tmon" double precision DEFAULT NULL,
  "tpv_cob" integer DEFAULT NULL,
  "tpv_ten" varchar(1) DEFAULT NULL,
  "tpv_win" varchar(12) DEFAULT NULL,
  "tpv_mes" integer DEFAULT NULL,
  "tpv_tur" integer DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL
);
CREATE TABLE "t22pcab" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_z" integer NOT NULL,
  "tpv_doc" integer NOT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_ser" varchar(1) DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_nom" varchar(20) DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_hor" varchar(5) DEFAULT NULL,
  "tpv_tot" double precision DEFAULT NULL,
  "tpv_efe" double precision DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_mon" varchar(6) DEFAULT NULL,
  "tpv_tmon" double precision DEFAULT NULL,
  "tpv_cob" integer DEFAULT NULL,
  "tpv_ten" varchar(1) DEFAULT NULL,
  "tpv_win" varchar(12) DEFAULT NULL,
  "tpv_mes" integer DEFAULT NULL,
  "tpv_tur" integer DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL
);
CREATE TABLE "t22plin" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_z" integer NOT NULL,
  "tpv_doc" integer NOT NULL,
  "tpv_num" integer NOT NULL,
  "tpv_ser" varchar(10) DEFAULT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_des" varchar(30) DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_pre" double precision DEFAULT NULL,
  "tpv_imp" double precision DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_hor" varchar(5) DEFAULT NULL,
  "tpv_gru" integer DEFAULT NULL,
  "tpv_gcai" integer DEFAULT NULL,
  "tpv_ten" varchar(1) DEFAULT NULL,
  "tpv_term" integer DEFAULT NULL,
  "tpv_mes" integer DEFAULT NULL,
  "tpv_tur" integer DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL,
  "tpv_des2" varchar(80) DEFAULT NULL,
  "tpv_des3" varchar(80) DEFAULT NULL,
  "tpv_des4" varchar(80) DEFAULT NULL,
  "tpv_des5" varchar(80) DEFAULT NULL
);
CREATE TABLE "t23sal" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "num_z" double precision DEFAULT NULL,
  "num_fec" date DEFAULT NULL,
  "num_hor" varchar(5) DEFAULT NULL,
  "num_cai" integer DEFAULT NULL,
  "num_ape" integer DEFAULT NULL,
  "tot_cai" double precision DEFAULT NULL,
  "num_tic" double precision DEFAULT NULL,
  "num_pend" double precision DEFAULT NULL,
  "tic_tot" double precision DEFAULT NULL,
  "tic_zant" double precision DEFAULT NULL,
  "tic_cre" double precision DEFAULT NULL,
  "tic_sal" double precision DEFAULT NULL,
  "tot_sal" double precision DEFAULT NULL,
  "tic_can" double precision DEFAULT NULL,
  "tic_cua" double precision DEFAULT NULL,
  "tic_canc" integer DEFAULT NULL,
  "tic_efe" double precision DEFAULT NULL,
  "num_cal" integer DEFAULT NULL
);
CREATE TABLE "t24cie" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "num_z" double precision NOT NULL,
  "num_fec" date DEFAULT NULL,
  "num_hor" varchar(5) DEFAULT NULL,
  "num_cai" integer DEFAULT NULL,
  "num_ape" integer DEFAULT NULL,
  "tot_cai" double precision DEFAULT NULL,
  "num_tic" double precision DEFAULT NULL,
  "num_pend" double precision DEFAULT NULL,
  "tic_tot" double precision DEFAULT NULL,
  "tic_zant" double precision DEFAULT NULL,
  "tic_cre" double precision DEFAULT NULL,
  "tic_sal" double precision DEFAULT NULL,
  "tot_sal" double precision DEFAULT NULL,
  "tic_can" double precision DEFAULT NULL,
  "tic_cua" double precision DEFAULT NULL,
  "tic_canc" integer DEFAULT NULL,
  "tic_por" double precision DEFAULT NULL,
  "em_01" double precision DEFAULT NULL,
  "em_02" double precision DEFAULT NULL,
  "em_05" double precision DEFAULT NULL,
  "em_10" double precision DEFAULT NULL,
  "em_20" double precision DEFAULT NULL,
  "em_50" double precision DEFAULT NULL,
  "em_e1" double precision DEFAULT NULL,
  "em_e2" double precision DEFAULT NULL,
  "em_e5" double precision DEFAULT NULL,
  "em_e10" double precision DEFAULT NULL,
  "em_e20" double precision DEFAULT NULL,
  "em_e50" double precision DEFAULT NULL,
  "em_e100" double precision DEFAULT NULL,
  "em_e200" double precision DEFAULT NULL,
  "em_01c" double precision DEFAULT NULL,
  "em_02c" double precision DEFAULT NULL,
  "em_05c" double precision DEFAULT NULL,
  "em_10c" double precision DEFAULT NULL,
  "em_20c" double precision DEFAULT NULL,
  "em_50c" double precision DEFAULT NULL,
  "em_e1c" double precision DEFAULT NULL,
  "em_e2c" double precision DEFAULT NULL,
  "em_e5c" double precision DEFAULT NULL,
  "em_e10c" double precision DEFAULT NULL,
  "em_e20c" double precision DEFAULT NULL,
  "em_e50c" double precision DEFAULT NULL,
  "em_e100c" double precision DEFAULT NULL,
  "em_e200c" double precision DEFAULT NULL,
  "tic_cua1" double precision DEFAULT NULL,
  "tic_des" varchar(80) DEFAULT NULL,
  "tic_opt" integer DEFAULT NULL,
  "tic_impt" double precision DEFAULT NULL,
  "tic_dest" double precision DEFAULT NULL,
  "tic_tarj" double precision DEFAULT NULL,
  "tic_efe" double precision DEFAULT NULL
);
CREATE TABLE "t24tras" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "num_z" double precision DEFAULT NULL,
  "num_fec" date DEFAULT NULL,
  "num_hor" varchar(5) DEFAULT NULL,
  "num_cai" integer DEFAULT NULL,
  "num_ape" integer DEFAULT NULL,
  "tot_cai" double precision DEFAULT NULL,
  "num_tic" double precision DEFAULT NULL,
  "num_pend" double precision DEFAULT NULL,
  "tic_tot" double precision DEFAULT NULL,
  "tic_zant" double precision DEFAULT NULL,
  "tic_cre" double precision DEFAULT NULL,
  "tic_sal" double precision DEFAULT NULL,
  "tot_sal" double precision DEFAULT NULL,
  "tic_can" double precision DEFAULT NULL,
  "tic_cua" double precision DEFAULT NULL,
  "tic_canc" integer DEFAULT NULL,
  "tic_por" double precision DEFAULT NULL,
  "em_01" double precision DEFAULT NULL,
  "em_02" double precision DEFAULT NULL,
  "em_05" double precision DEFAULT NULL,
  "em_10" double precision DEFAULT NULL,
  "em_20" double precision DEFAULT NULL,
  "em_50" double precision DEFAULT NULL,
  "em_e1" double precision DEFAULT NULL,
  "em_e2" double precision DEFAULT NULL,
  "em_e5" double precision DEFAULT NULL,
  "em_e10" double precision DEFAULT NULL,
  "em_e20" double precision DEFAULT NULL,
  "em_e50" double precision DEFAULT NULL,
  "em_e100" double precision DEFAULT NULL,
  "em_e200" double precision DEFAULT NULL,
  "em_01c" double precision DEFAULT NULL,
  "em_02c" double precision DEFAULT NULL,
  "em_05c" double precision DEFAULT NULL,
  "em_10c" double precision DEFAULT NULL,
  "em_20c" double precision DEFAULT NULL,
  "em_50c" double precision DEFAULT NULL,
  "em_e1c" double precision DEFAULT NULL,
  "em_e2c" double precision DEFAULT NULL,
  "em_e5c" double precision DEFAULT NULL,
  "em_e10c" double precision DEFAULT NULL,
  "em_e20c" double precision DEFAULT NULL,
  "em_e50c" double precision DEFAULT NULL,
  "em_e100c" double precision DEFAULT NULL,
  "em_e200c" double precision DEFAULT NULL,
  "tic_cua1" double precision DEFAULT NULL,
  "tic_des" varchar(80) DEFAULT NULL,
  "tic_opt" integer DEFAULT NULL,
  "tic_impt" double precision DEFAULT NULL,
  "tic_dest" double precision DEFAULT NULL,
  "tic_tarj" double precision DEFAULT NULL,
  "tic_efe" double precision DEFAULT NULL
);
CREATE TABLE "t31ven" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "t32cai" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_iva" integer DEFAULT NULL,
  "g_cv" varchar(9) DEFAULT NULL
);
CREATE TABLE "t33pan" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_bmp" varchar(50) DEFAULT NULL,
  "g_pos" integer DEFAULT NULL
);
CREATE TABLE "t33panpda" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer NOT NULL,
  "g_des" varchar(15) DEFAULT NULL,
  "g_des1" varchar(15) DEFAULT NULL,
  "g_bmp" varchar(50) DEFAULT NULL,
  "g_pos" integer DEFAULT NULL
);
CREATE TABLE "t34mes" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_imp" smallint DEFAULT NULL,
  "g_col" varchar(15) DEFAULT NULL,
  "g_oc" varchar(1) DEFAULT NULL
);
CREATE TABLE "t41tip" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(20) DEFAULT NULL,
  "g_tip" integer DEFAULT NULL,
  "g_cob" smallint DEFAULT NULL,
  "g_sal" smallint DEFAULT NULL,
  "g_cobt" smallint DEFAULT NULL,
  "g_bmp" varchar(50) DEFAULT NULL,
  "g_cli" smallint DEFAULT NULL,
  "g_val" smallint DEFAULT NULL,
  "g_enc" smallint DEFAULT NULL,
  "g_cta" varchar(12) DEFAULT NULL,
  "g_off" smallint DEFAULT NULL,
  "g_offf" varchar(12) DEFAULT NULL,
  "g_tie" smallint DEFAULT NULL
);
CREATE TABLE "t42mov" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "g_numz" double precision DEFAULT NULL,
  "g_doc" integer DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_hor" varchar(5) DEFAULT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(20) DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_imp" double precision DEFAULT NULL,
  "g_cli" integer DEFAULT NULL,
  "g_nomc" varchar(30) DEFAULT NULL,
  "g_caj" integer DEFAULT NULL,
  "g_nomj" varchar(20) DEFAULT NULL,
  "g_tip" integer DEFAULT NULL,
  "g_tot" double precision DEFAULT NULL,
  "g_sal" double precision DEFAULT NULL,
  "g_pag" varchar(1) DEFAULT NULL,
  "g_any" varchar(4) DEFAULT NULL,
  "g_tra" varchar(1) DEFAULT NULL
);
CREATE TABLE "t42tras" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "g_numz" double precision DEFAULT NULL,
  "g_doc" integer DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_hor" varchar(5) DEFAULT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(20) DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_imp" double precision DEFAULT NULL,
  "g_cli" integer DEFAULT NULL,
  "g_nomc" varchar(30) DEFAULT NULL,
  "g_caj" integer DEFAULT NULL,
  "g_nomj" varchar(20) DEFAULT NULL,
  "g_tip" integer DEFAULT NULL,
  "g_tot" double precision DEFAULT NULL,
  "g_sal" double precision DEFAULT NULL,
  "g_pag" varchar(1) DEFAULT NULL,
  "g_any" varchar(4) DEFAULT NULL,
  "g_tra" varchar(1) DEFAULT NULL
);
CREATE TABLE "t43tex" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_pant" integer NOT NULL,
  "g_pos" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_bmp" varchar(50) DEFAULT NULL,
  "g_prov" integer DEFAULT NULL
);
CREATE TABLE "t43texn" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(35) DEFAULT NULL,
  "g_bmp" varchar(50) DEFAULT NULL,
  "g_prov" integer DEFAULT NULL
);
CREATE TABLE "t44cre" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_numz" double precision DEFAULT NULL,
  "g_doc" integer DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_hor" varchar(5) DEFAULT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(20) DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_imp" double precision DEFAULT NULL,
  "g_cli" integer DEFAULT NULL,
  "g_nomc" varchar(30) DEFAULT NULL,
  "g_caj" integer DEFAULT NULL,
  "g_nomj" varchar(20) DEFAULT NULL,
  "g_tip" integer DEFAULT NULL,
  "g_tot" double precision DEFAULT NULL,
  "g_sal" double precision DEFAULT NULL,
  "g_pag" varchar(1) DEFAULT NULL,
  "g_any" varchar(4) DEFAULT NULL,
  "g_tra" varchar(1) DEFAULT NULL
);
CREATE TABLE "t44tras" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "g_numz" double precision DEFAULT NULL,
  "g_doc" integer DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_hor" varchar(5) DEFAULT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(20) DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_imp" double precision DEFAULT NULL,
  "g_cli" integer DEFAULT NULL,
  "g_nomc" varchar(30) DEFAULT NULL,
  "g_caj" integer DEFAULT NULL,
  "g_nomj" varchar(20) DEFAULT NULL,
  "g_tip" integer DEFAULT NULL,
  "g_tot" double precision DEFAULT NULL,
  "g_sal" double precision DEFAULT NULL,
  "g_pag" varchar(1) DEFAULT NULL,
  "g_any" varchar(4) DEFAULT NULL,
  "g_tra" varchar(1) DEFAULT NULL
);
CREATE TABLE "t49emp" (
  "em_cod" varchar(3) NOT NULL,
  "em_nom" varchar(35) DEFAULT NULL,
  "em_dni" varchar(12) DEFAULT NULL,
  "em_cab1" varchar(40) DEFAULT NULL,
  "em_cab2" varchar(40) DEFAULT NULL,
  "em_cab3" varchar(40) DEFAULT NULL,
  "em_cab4" varchar(40) DEFAULT NULL,
  "em_lin1" varchar(40) DEFAULT NULL,
  "em_lin2" varchar(40) DEFAULT NULL,
  "em_lin3" varchar(40) DEFAULT NULL,
  "em_exc" smallint DEFAULT NULL,
  "em_exl" smallint DEFAULT NULL,
  "em_term" integer DEFAULT NULL,
  "em_imp" smallint DEFAULT NULL,
  "em_cta" varchar(9) DEFAULT NULL,
  "em_logo" varchar(60) DEFAULT NULL,
  "em_bl" varchar(6) DEFAULT NULL,
  "em_cenc" integer DEFAULT NULL
);
CREATE TABLE "t49sub" (
  "id" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_tie" integer DEFAULT NULL,
  "g_cv" varchar(9) DEFAULT NULL
);
CREATE TABLE "t49tar" (
  "id" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_cli" smallint DEFAULT NULL,
  "g_tra" smallint DEFAULT NULL,
  "g_tie" integer DEFAULT NULL,
  "g_vis" smallint DEFAULT NULL
);
CREATE TABLE "t49ten" (
  "em_cod" integer NOT NULL,
  "em_nom" varchar(30) DEFAULT NULL,
  "em_dir" varchar(30) DEFAULT NULL,
  "em_pob" varchar(30) DEFAULT NULL,
  "em_pro" varchar(25) DEFAULT NULL,
  "em_pos" varchar(5) DEFAULT NULL,
  "em_te1" varchar(12) DEFAULT NULL,
  "em_te2" varchar(12) DEFAULT NULL,
  "em_fax" varchar(12) DEFAULT NULL,
  "em_idi" smallint DEFAULT NULL,
  "em_cta" varchar(9) DEFAULT NULL,
  "em_sel" varchar(2) DEFAULT NULL,
  "em_cli" integer DEFAULT NULL,
  "em_ser" varchar(1) DEFAULT NULL,
  "em_ten1" integer DEFAULT NULL,
  "em_emp" varchar(6) DEFAULT NULL,
  "em_serc" varchar(1) DEFAULT NULL,
  "em_cai" varchar(30) DEFAULT NULL,
  "em_sum" smallint DEFAULT NULL,
  "em_env" varchar(60) DEFAULT NULL,
  "em_mes" smallint DEFAULT NULL,
  "em_pant" integer DEFAULT NULL,
  "em_pant1" integer DEFAULT NULL,
  "em_des1" varchar(35) DEFAULT NULL,
  "em_des2" varchar(35) DEFAULT NULL,
  "em_des3" varchar(35) DEFAULT NULL,
  "em_des4" varchar(35) DEFAULT NULL,
  "em_des5" varchar(35) DEFAULT NULL,
  "em_des6" varchar(35) DEFAULT NULL,
  "em_imp1" numeric(15,2) DEFAULT NULL,
  "em_imp2" numeric(15,2) DEFAULT NULL,
  "em_imp3" numeric(15,2) DEFAULT NULL,
  "em_imp4" numeric(15,2) DEFAULT NULL,
  "em_imp5" numeric(15,2) DEFAULT NULL,
  "em_imp6" numeric(15,2) DEFAULT NULL,
  "em_alm" integer DEFAULT NULL,
  "em_var" varchar(15) DEFAULT NULL,
  "em_feca" date DEFAULT NULL,
  "em_fecb" date DEFAULT NULL,
  "em_baja" smallint DEFAULT NULL,
  "em_sc" varchar(9) DEFAULT NULL,
  "em_tc" varchar(9) DEFAULT NULL,
  "em_tb" varchar(9) DEFAULT NULL,
  "em_tcu" varchar(9) DEFAULT NULL,
  "em_real" smallint DEFAULT 0
);
CREATE TABLE "t49turno" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_hori" time DEFAULT NULL,
  "g_horf" time DEFAULT NULL
);
CREATE TABLE "t50clac" (
  "g_des" varchar(40) NOT NULL,
  "g_acc" varchar(10) DEFAULT NULL
);
CREATE TABLE "t51emp" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "em_cod" integer NOT NULL,
  "em_nom" varchar(35) DEFAULT NULL,
  "em_dni" varchar(12) DEFAULT NULL,
  "em_fac" integer DEFAULT NULL,
  "em_term" varchar(2) DEFAULT NULL,
  "em_tpv" integer DEFAULT NULL,
  "em_cta" integer DEFAULT NULL,
  "em_logo" varchar(80) DEFAULT NULL,
  "em_cab1" varchar(40) DEFAULT NULL,
  "em_cab2" varchar(40) DEFAULT NULL,
  "em_cab3" varchar(40) DEFAULT NULL,
  "em_cab4" varchar(40) DEFAULT NULL,
  "em_lin1" varchar(40) DEFAULT NULL,
  "em_lin2" varchar(40) DEFAULT NULL,
  "em_lin3" varchar(40) DEFAULT NULL,
  "em_imp" smallint DEFAULT NULL,
  "em_exc" smallint DEFAULT NULL,
  "em_exl" smallint DEFAULT NULL
);
CREATE TABLE "t52acc" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "em_dir" varchar(60) DEFAULT NULL,
  "em_ser" smallint DEFAULT NULL,
  "em_any" varchar(5) DEFAULT NULL,
  "em_idi" varchar(12) DEFAULT NULL,
  "em_imp" integer DEFAULT NULL,
  "em_hor" varchar(5) DEFAULT NULL,
  "em_cli" smallint DEFAULT NULL,
  "em_tar" smallint DEFAULT NULL,
  "em_ntar" integer DEFAULT NULL,
  "em_bal" smallint DEFAULT NULL,
  "em_dep" smallint DEFAULT NULL,
  "em_vis" smallint DEFAULT NULL,
  "em_port" varchar(1) DEFAULT NULL,
  "em_din" double precision DEFAULT NULL,
  "em_max" double precision DEFAULT NULL,
  "em_pag" smallint DEFAULT NULL,
  "em_cie" smallint DEFAULT NULL,
  "em_portb" varchar(1) DEFAULT NULL,
  "em_tvis" varchar(12) DEFAULT NULL,
  "em_v1" varchar(20) DEFAULT NULL,
  "em_v2" varchar(20) DEFAULT NULL,
  "em_ap" smallint DEFAULT NULL,
  "em_pagc" smallint DEFAULT NULL,
  "em_caj" integer DEFAULT NULL,
  "em_mes" smallint DEFAULT NULL,
  "em_mdes" double precision DEFAULT NULL,
  "em_cta" varchar(9) DEFAULT NULL,
  "em_com" varchar(10) DEFAULT NULL,
  "em_pres" smallint DEFAULT NULL,
  "em_conf" varchar(20) DEFAULT NULL,
  "em_tcie" smallint DEFAULT NULL,
  "em_can" smallint DEFAULT NULL,
  "em_st" smallint DEFAULT NULL,
  "em_aper" integer DEFAULT NULL,
  "em_dev" smallint DEFAULT NULL,
  "em_rcie" smallint DEFAULT NULL,
  "em_dia" smallint DEFAULT NULL,
  "em_impz" smallint DEFAULT NULL,
  "em_au" smallint DEFAULT NULL,
  "em_env" varchar(60) DEFAULT NULL,
  "em_pc" smallint DEFAULT NULL,
  "em_sep" varchar(1) DEFAULT NULL,
  "em_cob" smallint DEFAULT NULL,
  "em_bor" smallint DEFAULT NULL,
  "em_tot" smallint DEFAULT NULL,
  "em_art" smallint DEFAULT NULL,
  "em_path" varchar(40) DEFAULT NULL,
  "em_win" integer DEFAULT NULL,
  "em_ttic" smallint DEFAULT NULL,
  "em_hue" smallint DEFAULT NULL,
  "em_ped" smallint DEFAULT NULL,
  "em_rdif" smallint DEFAULT NULL,
  "em_clif" smallint DEFAULT NULL,
  "em_act" smallint DEFAULT NULL,
  "em_ftp" smallint DEFAULT NULL,
  "em_cash" smallint DEFAULT NULL,
  "em_encc" smallint DEFAULT NULL,
  "em_enco" smallint DEFAULT NULL,
  "em_rfid" smallint DEFAULT NULL,
  "em_tpvpc" varchar(1) DEFAULT NULL,
  "em_pvp" smallint DEFAULT NULL
);
CREATE TABLE "t52alerg" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "em_cod" integer NOT NULL,
  "tit1" varchar(40) DEFAULT NULL,
  "tit2" varchar(40) DEFAULT NULL,
  "des1" varchar(255) DEFAULT NULL,
  "des2" varchar(255) DEFAULT NULL
);
CREATE TABLE "t52mail" (
  "id" integer NOT NULL,
  "g_mail1" varchar(50) DEFAULT NULL,
  "g_smtp1" varchar(50) DEFAULT NULL,
  "g_cta1" varchar(50) DEFAULT NULL,
  "g_pw1" varchar(50) DEFAULT NULL,
  "g_au1" smallint DEFAULT NULL,
  "g_pop" varchar(50) DEFAULT NULL,
  "g_ten" integer DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_cc" varchar(50) DEFAULT NULL,
  "g_cc1" varchar(50) DEFAULT NULL
);
CREATE TABLE "t54int" (
  "em_cod" integer NOT NULL,
  "em_ftp" varchar(50) DEFAULT NULL,
  "em_us" varchar(35) DEFAULT NULL,
  "em_pas" varchar(35) DEFAULT NULL,
  "em_port" varchar(4) DEFAULT NULL,
  "em_xy" smallint DEFAULT NULL,
  "em_sxy" varchar(50) DEFAULT NULL,
  "em_pxy" varchar(4) DEFAULT NULL
);
CREATE TABLE "t60pres" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "g_cod" integer NOT NULL,
  "g_fec" date NOT NULL,
  "g_hore" time NOT NULL,
  "g_hors" time DEFAULT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_act" smallint DEFAULT NULL
);
CREATE TABLE "t61apc" (
  "id" integer NOT NULL,
  "g_tie" integer DEFAULT NULL,
  "g_dep" integer DEFAULT NULL,
  "g_tra" integer DEFAULT NULL,
  "g_num" integer DEFAULT NULL,
  "g_doc" integer DEFAULT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(27) DEFAULT NULL,
  "g_t1" numeric(15,2) DEFAULT NULL,
  "g_t2" numeric(15,2) DEFAULT NULL,
  "g_tem" varchar(1) DEFAULT NULL,
  "g_mt" varchar(1) DEFAULT NULL,
  "g_z" varchar(1) DEFAULT NULL,
  "g_tex" varchar(50) DEFAULT NULL,
  "g_dia1" varchar(1) DEFAULT NULL,
  "g_dia2" varchar(1) DEFAULT NULL,
  "g_dia3" varchar(1) DEFAULT NULL,
  "g_dia4" varchar(1) DEFAULT NULL,
  "g_dia5" varchar(1) DEFAULT NULL,
  "g_dia6" varchar(1) DEFAULT NULL,
  "g_dia7" varchar(1) DEFAULT NULL
);
CREATE TABLE "t61apc1" (
  "id" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_nom" varchar(27) DEFAULT NULL,
  "g_tex" varchar(50) DEFAULT NULL
);
CREATE TABLE "t61apc2" (
  "id" integer NOT NULL,
  "tienda" smallint NOT NULL,
  "any" smallint NOT NULL,
  "g_tie" integer DEFAULT NULL,
  "g_dep" integer DEFAULT NULL,
  "g_tra" integer DEFAULT NULL,
  "g_num" integer DEFAULT NULL,
  "g_doc" integer DEFAULT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(27) DEFAULT NULL,
  "g_t1" numeric(15,2) DEFAULT NULL,
  "g_t2" numeric(15,2) DEFAULT NULL,
  "g_tem" varchar(1) DEFAULT NULL,
  "g_mt" varchar(1) DEFAULT NULL,
  "g_z" varchar(1) DEFAULT NULL,
  "g_tex" varchar(50) DEFAULT NULL,
  "g_dia1" varchar(1) DEFAULT NULL,
  "g_dia2" varchar(1) DEFAULT NULL,
  "g_dia3" varchar(1) DEFAULT NULL,
  "g_dia4" varchar(1) DEFAULT NULL,
  "g_dia5" varchar(1) DEFAULT NULL,
  "g_dia6" varchar(1) DEFAULT NULL,
  "g_dia7" varchar(1) DEFAULT NULL
);
CREATE TABLE "t61apc3" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_doc" integer DEFAULT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_des" varchar(27) DEFAULT NULL,
  "g_feci" date DEFAULT NULL,
  "g_fecf" date DEFAULT NULL,
  "g_t1" double precision DEFAULT NULL,
  "g_t2" double precision DEFAULT NULL,
  "g_est" varchar(1) DEFAULT NULL,
  "g_sn" varchar(1) DEFAULT NULL,
  "g_mt" varchar(1) DEFAULT NULL,
  "g_z" varchar(1) DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_caj" integer DEFAULT NULL,
  "g_nomj" varchar(20) DEFAULT NULL,
  "g_com" varchar(40) DEFAULT NULL,
  "g_hor" varchar(10) DEFAULT NULL,
  "g_ntem" double precision DEFAULT NULL,
  "g_dep" integer DEFAULT NULL,
  "g_tra" integer DEFAULT NULL,
  "g_inci" integer DEFAULT NULL
);
CREATE TABLE "t61dep" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL
);
CREATE TABLE "t70encl" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL,
  "tpv_dia" integer DEFAULT NULL,
  "tpv_num" integer DEFAULT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_des" varchar(30) DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_pre" double precision DEFAULT NULL,
  "tpv_imp" double precision DEFAULT NULL,
  "tpv_tar" varchar(10) DEFAULT NULL,
  "tpv_hor" varchar(5) DEFAULT NULL,
  "tpv_ex" varchar(1) DEFAULT NULL,
  "tpv_can1" double precision DEFAULT NULL,
  "tpv_fec1" date DEFAULT NULL,
  "tpv_fec2" date DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_nom" varchar(15) DEFAULT NULL,
  "tpv_fes" smallint DEFAULT NULL,
  "tpv_tur" integer DEFAULT NULL
);
CREATE TABLE "t71enc" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_doc" integer NOT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_nom" varchar(15) DEFAULT NULL,
  "tpv_nomc" varchar(25) DEFAULT NULL,
  "tpv_tot" double precision DEFAULT NULL,
  "tpv_efe" double precision DEFAULT NULL,
  "tpv_dia" varchar(2) DEFAULT NULL,
  "tpv_tic" varchar(2) DEFAULT NULL,
  "tpv_des1" varchar(36) DEFAULT NULL,
  "tpv_des2" varchar(36) DEFAULT NULL,
  "tpv_des3" varchar(36) DEFAULT NULL,
  "tpv_des4" varchar(36) DEFAULT NULL,
  "tpv_des5" varchar(36) DEFAULT NULL,
  "tpv_win" varchar(12) DEFAULT NULL,
  "tpv_hor" varchar(5) DEFAULT NULL,
  "tpv_tel" varchar(12) DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL,
  "tpv_per" double precision DEFAULT NULL,
  "tpv_ob" smallint DEFAULT NULL,
  "tpv_mov" integer DEFAULT NULL,
  "tpv_des6" varchar(36) DEFAULT NULL,
  "tpv_des7" varchar(36) DEFAULT NULL,
  "tpv_des8" varchar(36) DEFAULT NULL,
  "tpv_des9" varchar(36) DEFAULT NULL,
  "tpv_des10" varchar(36) DEFAULT NULL,
  "tpv_des11" varchar(36) DEFAULT NULL,
  "tpv_des12" varchar(36) DEFAULT NULL,
  "tpv_plan" varchar(1) DEFAULT NULL,
  "tpv_fecc" date DEFAULT NULL,
  "tpv_horc" varchar(5) DEFAULT NULL,
  "tpv_fecm" date DEFAULT NULL,
  "tpv_horm" varchar(5) DEFAULT NULL
);
CREATE TABLE "t71encl" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_doc" integer NOT NULL,
  "tpv_num" integer NOT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_des" varchar(30) DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_pre" double precision DEFAULT NULL,
  "tpv_imp" double precision DEFAULT NULL,
  "tpv_tar" varchar(10) DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_tic" varchar(2) DEFAULT NULL,
  "tpv_hor" varchar(5) DEFAULT NULL,
  "tpv_gru" integer DEFAULT NULL,
  "tpv_tur" integer DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL,
  "tpv_plan" varchar(1) DEFAULT NULL,
  "tpv_fecc" date DEFAULT NULL,
  "tpv_horc" varchar(5) DEFAULT NULL,
  "tpv_fecm" date DEFAULT NULL,
  "tpv_horm" varchar(5) DEFAULT NULL,
  "tpv_cfab" integer DEFAULT NULL,
  "tpv_obs" varchar(1) DEFAULT NULL,
  "tpv_pes" double precision DEFAULT NULL
);
CREATE TABLE "t71tras" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_doc" integer DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_nom" varchar(15) DEFAULT NULL,
  "tpv_nomc" varchar(25) DEFAULT NULL,
  "tpv_tot" double precision DEFAULT NULL,
  "tpv_efe" double precision DEFAULT NULL,
  "tpv_dia" varchar(2) DEFAULT NULL,
  "tpv_tic" varchar(2) DEFAULT NULL,
  "tpv_des1" varchar(36) DEFAULT NULL,
  "tpv_des2" varchar(36) DEFAULT NULL,
  "tpv_des3" varchar(36) DEFAULT NULL,
  "tpv_des4" varchar(36) DEFAULT NULL,
  "tpv_des5" varchar(36) DEFAULT NULL,
  "tpv_win" varchar(12) DEFAULT NULL,
  "tpv_hor" varchar(5) DEFAULT NULL,
  "tpv_tel" varchar(12) DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL,
  "tpv_per" double precision DEFAULT NULL,
  "tpv_ob" smallint DEFAULT NULL,
  "tpv_mov" integer DEFAULT NULL,
  "tpv_des6" varchar(36) DEFAULT NULL,
  "tpv_des7" varchar(36) DEFAULT NULL,
  "tpv_des8" varchar(36) DEFAULT NULL,
  "tpv_des9" varchar(36) DEFAULT NULL,
  "tpv_des10" varchar(36) DEFAULT NULL,
  "tpv_des11" varchar(36) DEFAULT NULL,
  "tpv_des12" varchar(36) DEFAULT NULL,
  "tpv_plan" varchar(1) DEFAULT NULL,
  "tpv_fecc" date DEFAULT NULL,
  "tpv_horc" varchar(5) DEFAULT NULL,
  "tpv_fecm" date DEFAULT NULL,
  "tpv_horm" varchar(5) DEFAULT NULL
);
CREATE TABLE "t71trasl" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_doc" integer DEFAULT NULL,
  "tpv_num" integer DEFAULT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_des" varchar(30) DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_pre" double precision DEFAULT NULL,
  "tpv_imp" double precision DEFAULT NULL,
  "tpv_tar" varchar(10) DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_tic" varchar(2) DEFAULT NULL,
  "tpv_hor" varchar(5) DEFAULT NULL,
  "tpv_gru" integer DEFAULT NULL,
  "tpv_tur" integer DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL,
  "tpv_plan" varchar(1) DEFAULT NULL,
  "tpv_fecc" date DEFAULT NULL,
  "tpv_horc" varchar(5) DEFAULT NULL,
  "tpv_fecm" date DEFAULT NULL,
  "tpv_horm" varchar(5) DEFAULT NULL
);
CREATE TABLE "t72ped" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "lin_fec" date NOT NULL,
  "lin_via" varchar(1) NOT NULL,
  "lin_num" integer NOT NULL,
  "lin_fec1" date DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_des" varchar(27) DEFAULT NULL,
  "lin_can" double precision DEFAULT NULL,
  "lin_can1" double precision DEFAULT NULL,
  "lin_ser" double precision DEFAULT NULL,
  "lin_env" varchar(2) DEFAULT NULL,
  "lin_alb" smallint DEFAULT NULL,
  "lin_win" varchar(12) DEFAULT NULL,
  "lin_fecc" date DEFAULT NULL,
  "lin_horc" varchar(5) DEFAULT NULL,
  "lin_fecm" date DEFAULT NULL,
  "lin_horm" varchar(5) DEFAULT NULL
);
CREATE TABLE "t72tras" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "lin_fec" date DEFAULT NULL,
  "lin_via" varchar(1) DEFAULT NULL,
  "lin_num" integer DEFAULT NULL,
  "lin_fec1" date DEFAULT NULL,
  "lin_art" integer DEFAULT NULL,
  "lin_des" varchar(27) DEFAULT NULL,
  "lin_can" double precision DEFAULT NULL,
  "lin_can1" double precision DEFAULT NULL,
  "lin_ser" double precision DEFAULT NULL,
  "lin_env" varchar(2) DEFAULT NULL,
  "lin_alb" smallint DEFAULT NULL,
  "lin_win" varchar(12) DEFAULT NULL
);
CREATE TABLE "t73alb" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_doc" integer NOT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_nom" varchar(25) DEFAULT NULL,
  "tpv_ref" varchar(25) DEFAULT NULL,
  "tpv_ser" smallint DEFAULT NULL,
  "tpv_ent" smallint DEFAULT NULL,
  "tpv_reg" varchar(1) DEFAULT NULL
);
CREATE TABLE "t73albl" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_doc" integer NOT NULL,
  "tpv_num" integer NOT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_des" varchar(27) DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_reg" varchar(1) DEFAULT NULL,
  "tpv_can1" double precision DEFAULT NULL,
  "tpv_pre1" double precision DEFAULT NULL
);
CREATE TABLE "t73tras" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_doc" integer DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_nom" varchar(25) DEFAULT NULL,
  "tpv_ref" varchar(25) DEFAULT NULL,
  "tpv_ser" smallint DEFAULT NULL,
  "tpv_ent" smallint DEFAULT NULL,
  "tpv_reg" varchar(1) DEFAULT NULL
);
CREATE TABLE "t73trasl" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_doc" integer DEFAULT NULL,
  "tpv_num" integer DEFAULT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_des" varchar(27) DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_reg" varchar(1) DEFAULT NULL,
  "tpv_can1" double precision DEFAULT NULL,
  "tpv_pre1" double precision DEFAULT NULL
);
CREATE TABLE "t80alm" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "tpv_art" integer NOT NULL,
  "tpv_des" varchar(25) DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL
);
CREATE TABLE "t90men" (
  "g_doc" integer NOT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_res" smallint DEFAULT NULL,
  "g_bmp" varchar(50) DEFAULT NULL,
  "g_bmpe" smallint DEFAULT NULL,
  "g_son" varchar(50) DEFAULT NULL,
  "g_sone" smallint DEFAULT NULL,
  "g_tex" varchar(50) DEFAULT NULL,
  "g_tip" integer DEFAULT NULL,
  "g_env" smallint DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_fecf" date DEFAULT NULL,
  "g_caj" integer DEFAULT NULL
);
CREATE TABLE "t90menc" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "g_doc" integer DEFAULT NULL,
  "g_nom" varchar(40) DEFAULT NULL,
  "g_tex1" varchar(80) DEFAULT NULL,
  "g_tex2" varchar(80) DEFAULT NULL,
  "g_tex3" varchar(80) DEFAULT NULL,
  "g_tex4" varchar(80) DEFAULT NULL,
  "g_tex5" varchar(80) DEFAULT NULL,
  "g_tex6" varchar(80) DEFAULT NULL,
  "g_caj" integer DEFAULT NULL,
  "g_nomc" varchar(40) DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_hor" time DEFAULT NULL,
  "g_cajc" integer DEFAULT NULL,
  "g_leido" smallint DEFAULT NULL
);
CREATE TABLE "t90menl" (
  "id" integer NOT NULL,
  "tienda" smallint NOT NULL,
  "any" smallint NOT NULL,
  "g_doc" integer DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_res" smallint DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_caj" integer DEFAULT NULL,
  "g_nomj" varchar(20) DEFAULT NULL,
  "g_tip" integer DEFAULT NULL,
  "g_env" varchar(1) DEFAULT NULL
);
CREATE TABLE "t90trasl" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "g_doc" integer DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_res" smallint DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_caj" integer DEFAULT NULL,
  "g_nomj" varchar(20) DEFAULT NULL,
  "g_tip" integer DEFAULT NULL,
  "g_env" varchar(1) DEFAULT NULL
);
CREATE TABLE "terminal" (
  "em_ter" integer NOT NULL,
  "em_des" varchar(20) DEFAULT NULL,
  "em_any" varchar(5) DEFAULT NULL,
  "em_emp" varchar(4) DEFAULT NULL,
  "em_ac" smallint DEFAULT NULL,
  "em_pan" integer DEFAULT NULL,
  "em_bal" integer DEFAULT NULL,
  "em_port" integer DEFAULT NULL,
  "em_prov" integer DEFAULT NULL,
  "em_ser" varchar(1) DEFAULT NULL,
  "em_ser1" varchar(1) DEFAULT NULL,
  "em_usu" varchar(40) DEFAULT NULL,
  "em_pre" smallint DEFAULT NULL,
  "em_imp" smallint DEFAULT NULL,
  "em_pda" smallint DEFAULT NULL,
  "em_pant" integer DEFAULT NULL,
  "em_pantf" integer DEFAULT NULL,
  "em_fab" integer DEFAULT NULL,
  "em_alm" integer DEFAULT NULL,
  "em_lib" integer DEFAULT NULL,
  "em_ofi" smallint DEFAULT NULL,
  "em_tpv" smallint DEFAULT NULL,
  "em_tie" integer DEFAULT NULL,
  "em_tnum" integer DEFAULT NULL,
  "em_cal" integer DEFAULT NULL,
  "em_tser" smallint DEFAULT NULL,
  "em_rcie" smallint DEFAULT NULL,
  "em_pc" varchar(40) DEFAULT NULL,
  "em_tipo" varchar(60) DEFAULT NULL,
  "em_ip" varchar(45) DEFAULT NULL,
  "em_ult" timestamp DEFAULT NULL,
  "em_disp" varchar(32) DEFAULT NULL,
  "em_obr" smallint DEFAULT NULL,
  "em_clau" varchar(10) DEFAULT NULL,
  "em_adm" smallint DEFAULT NULL,
  "em_agpc" varchar(40) DEFAULT NULL,
  "em_subst" integer DEFAULT NULL,
  "em_mida" varchar(60) DEFAULT NULL,
  "em_fix" smallint DEFAULT NULL,
  "em_pclau" varchar(64) DEFAULT NULL,
  "em_huella" varchar(200) DEFAULT NULL,
  "em_fixat" timestamp DEFAULT NULL,
  "em_pase_h" char(64) DEFAULT NULL,
  "em_pase_fins" timestamp DEFAULT NULL,
  "em_pase_act" smallint DEFAULT NULL,
  "em_nomesprog" smallint DEFAULT NULL,
  "em_flloc" integer DEFAULT NULL,
  "em_fque" varchar(5) DEFAULT NULL,
  "em_fmode" char(1) DEFAULT NULL,
  "em_fpos" varchar(120) DEFAULT NULL,
  "em_apar" char(1) DEFAULT NULL
);
CREATE TABLE "terminal_cfg" (
  "k" varchar(30) NOT NULL,
  "v" varchar(100) DEFAULT NULL,
  "canviat" timestamp DEFAULT NULL,
  "per" varchar(40) DEFAULT NULL
);
CREATE TABLE "terminal_migrat" (
  "tienda" integer NOT NULL,
  "data" timestamp DEFAULT NULL
);
CREATE TABLE "terminal_sol" (
  "id" integer NOT NULL,
  "data" timestamp DEFAULT NULL,
  "tipus" varchar(10) DEFAULT NULL,
  "tienda" integer DEFAULT NULL,
  "ter_vol" integer DEFAULT NULL,
  "nom" varchar(20) DEFAULT NULL,
  "pc" varchar(40) DEFAULT NULL,
  "tipo" varchar(60) DEFAULT NULL,
  "ip" varchar(45) DEFAULT NULL,
  "disp" varchar(32) DEFAULT NULL,
  "usuari" varchar(40) DEFAULT NULL,
  "estat" char(1) DEFAULT NULL,
  "resolt" timestamp DEFAULT NULL,
  "per" varchar(40) DEFAULT NULL,
  "usos" varchar(20) DEFAULT NULL,
  "emp" varchar(6) DEFAULT NULL,
  "adm" smallint DEFAULT NULL,
  "hue" varchar(200) DEFAULT NULL,
  "nclau" varchar(64) DEFAULT NULL,
  "nova" smallint DEFAULT NULL,
  "mida" varchar(60) DEFAULT NULL
);
CREATE TABLE "tiqcob" (
  "id" integer NOT NULL,
  "tienda" smallint NOT NULL,
  "g_numz" double precision DEFAULT NULL,
  "g_doc" integer DEFAULT NULL,
  "g_any" varchar(4) DEFAULT NULL,
  "g_cli" integer DEFAULT NULL,
  "cob_fec" date NOT NULL,
  "cob_imp" numeric(15,2) NOT NULL,
  "cob_cta" varchar(30) DEFAULT NULL,
  "creat" timestamp DEFAULT NULL
);
CREATE TABLE "tiva" (
  "g_cod" smallint NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "tpci" numeric(15,2) DEFAULT NULL,
  "tpcr" numeric(15,2) DEFAULT NULL,
  "g_cv" varchar(9) DEFAULT NULL,
  "g_cr" varchar(9) DEFAULT NULL,
  "g_cv1" varchar(9) DEFAULT NULL,
  "g_cr1" varchar(9) DEFAULT NULL
);
CREATE TABLE "tpvtemp" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "any" smallint NOT NULL DEFAULT 0,
  "tpv_z" integer DEFAULT NULL,
  "tpv_doc" integer DEFAULT NULL,
  "tpv_num" integer DEFAULT NULL,
  "tpv_ser" varchar(10) DEFAULT NULL,
  "tpv_fec" date DEFAULT NULL,
  "tpv_art" integer DEFAULT NULL,
  "tpv_des" varchar(30) DEFAULT NULL,
  "tpv_can" double precision DEFAULT NULL,
  "tpv_pre" double precision DEFAULT NULL,
  "tpv_imp" double precision DEFAULT NULL,
  "tpv_cai" integer DEFAULT NULL,
  "tpv_cli" integer DEFAULT NULL,
  "tpv_hor" varchar(5) DEFAULT NULL,
  "tpv_gru" integer DEFAULT NULL,
  "tpv_gcai" integer DEFAULT NULL,
  "tpv_ten" varchar(1) DEFAULT NULL,
  "tpv_term" integer DEFAULT NULL,
  "tpv_mes" integer DEFAULT NULL,
  "tpv_tur" integer DEFAULT NULL,
  "tpv_tra" varchar(1) DEFAULT NULL,
  "tpv_any" varchar(5) DEFAULT NULL,
  "tpv_des1" varchar(15) DEFAULT NULL,
  "tpv_tar" varchar(10) DEFAULT NULL,
  "tpv_can1" double precision DEFAULT NULL,
  "tpv_pre1" double precision DEFAULT NULL,
  "tpv_imp1" double precision DEFAULT NULL,
  "tpv_reg" varchar(1) DEFAULT NULL,
  "tpv_hor1" time DEFAULT NULL,
  "tpv_nom" varchar(30) DEFAULT NULL,
  "tpv_des2" varchar(80) DEFAULT NULL,
  "tpv_des3" varchar(80) DEFAULT NULL,
  "tpv_des4" varchar(80) DEFAULT NULL,
  "tpv_des5" varchar(80) DEFAULT NULL,
  "tpv_des6" varchar(80) DEFAULT NULL,
  "tpv_des7" varchar(80) DEFAULT NULL,
  "tpv_des8" varchar(80) DEFAULT NULL,
  "tpv_des9" varchar(80) DEFAULT NULL,
  "tpv_plan" varchar(1) DEFAULT NULL,
  "tpv_fecc" date DEFAULT NULL,
  "tpv_horc" varchar(5) DEFAULT NULL,
  "tpv_fecm" date DEFAULT NULL,
  "tpv_horm" varchar(5) DEFAULT NULL,
  "tpv_nomc" varchar(25) DEFAULT NULL,
  "tpv_per" double precision DEFAULT NULL,
  "tpv_tel" varchar(12) DEFAULT NULL
);
CREATE TABLE "tpvwin_agent" (
  "id" integer NOT NULL,
  "botiga" integer NOT NULL,
  "nom" varchar(60) DEFAULT NULL,
  "codi" char(6) DEFAULT NULL,
  "codi_fins" timestamp DEFAULT NULL,
  "token_h" char(64) DEFAULT NULL,
  "pc" varchar(60) DEFAULT NULL,
  "ip" varchar(45) DEFAULT NULL,
  "versio" varchar(10) DEFAULT NULL,
  "des" date DEFAULT NULL,
  "vist" timestamp DEFAULT NULL,
  "ult_entrada" timestamp DEFAULT NULL,
  "entrades" integer NOT NULL DEFAULT 0,
  "darrer" varchar(255) DEFAULT NULL,
  "error" varchar(255) DEFAULT NULL,
  "creat" timestamp DEFAULT NULL
);
CREATE TABLE "tpw_term" (
  "tienda" smallint NOT NULL DEFAULT 0,
  "ter_cod" integer NOT NULL,
  "ter_nom" varchar(20) DEFAULT NULL,
  "ter_ser" smallint DEFAULT NULL,
  "ter_cal" integer DEFAULT NULL,
  "ter_rcie" smallint DEFAULT NULL
);
CREATE TABLE "trabajo" (
  "g_cod" integer NOT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_bmp" varchar(50) DEFAULT NULL,
  "g_dom" varchar(35) DEFAULT NULL,
  "g_pob" varchar(25) DEFAULT NULL,
  "g_te1" varchar(12) DEFAULT NULL,
  "g_te2" varchar(12) DEFAULT NULL,
  "g_dni" varchar(12) DEFAULT NULL,
  "g_cat" varchar(35) DEFAULT NULL,
  "g_acc" varchar(40) DEFAULT NULL,
  "g_cla" varchar(100) DEFAULT NULL,
  "g_act" smallint DEFAULT NULL,
  "g_men" varchar(1) DEFAULT NULL,
  "g_tra" integer DEFAULT NULL,
  "g_fec" date DEFAULT NULL,
  "g_hore" time DEFAULT NULL,
  "g_tpv" smallint DEFAULT NULL,
  "g_tie" smallint DEFAULT NULL,
  "g_caj" smallint DEFAULT NULL,
  "g_alta" date DEFAULT NULL,
  "g_baja" date DEFAULT NULL,
  "cli_va1" date DEFAULT NULL,
  "cli_va2" date DEFAULT NULL,
  "g_hor1" numeric(15,2) DEFAULT NULL,
  "g_hor2" numeric(15,2) DEFAULT NULL,
  "g_hor3" numeric(15,2) DEFAULT NULL,
  "g_hor4" numeric(15,2) DEFAULT NULL,
  "g_hor5" numeric(15,2) DEFAULT NULL,
  "g_hor6" numeric(15,2) DEFAULT NULL,
  "g_hor7" numeric(15,2) DEFAULT NULL,
  "g_preu" numeric(15,4) DEFAULT NULL,
  "g_ob" smallint DEFAULT NULL,
  "g_ofi" smallint DEFAULT NULL,
  "g_ac" varchar(254) DEFAULT NULL,
  "g_en" smallint DEFAULT NULL,
  "g_ser" varchar(1) DEFAULT NULL,
  "g_mail" varchar(50) DEFAULT NULL,
  "g_smtp" varchar(50) DEFAULT NULL,
  "g_cta" varchar(50) DEFAULT NULL,
  "g_pw" varchar(50) DEFAULT NULL,
  "g_au" smallint DEFAULT NULL,
  "g_con" smallint DEFAULT NULL,
  "g_md" smallint DEFAULT NULL,
  "g_cco" varchar(50) DEFAULT NULL,
  "g_avis" smallint DEFAULT NULL,
  "g_cpo" varchar(5) DEFAULT NULL,
  "g_iban" varchar(24) DEFAULT NULL,
  "g_com1" varchar(75) DEFAULT NULL,
  "g_com2" varchar(75) DEFAULT NULL,
  "g_cen" integer DEFAULT NULL,
  "g_cenc" integer DEFAULT NULL,
  "g_des1" varchar(40) DEFAULT NULL,
  "g_port" integer DEFAULT NULL,
  "g_tmail" varchar(80) DEFAULT NULL,
  "g_mail1" varchar(50) DEFAULT NULL,
  "g_smtp1" varchar(50) DEFAULT NULL,
  "g_cta1" varchar(50) DEFAULT NULL,
  "g_pw1" varchar(50) DEFAULT NULL,
  "g_au1" smallint DEFAULT NULL,
  "g_pop" varchar(50) DEFAULT NULL,
  "g_ten" integer DEFAULT NULL,
  "g_nom" varchar(30) DEFAULT NULL,
  "g_cc" varchar(50) DEFAULT NULL,
  "g_cc1" varchar(50) DEFAULT NULL,
  "g_jore1" time DEFAULT NULL,
  "g_jors1" time DEFAULT NULL,
  "g_jore2" time DEFAULT NULL,
  "g_jors2" time DEFAULT NULL,
  "g_jore3" time DEFAULT NULL,
  "g_jors3" time DEFAULT NULL,
  "g_jore4" time DEFAULT NULL,
  "g_jors4" time DEFAULT NULL,
  "g_jore5" time DEFAULT NULL,
  "g_jors5" time DEFAULT NULL,
  "g_jore6" time DEFAULT NULL,
  "g_jors6" time DEFAULT NULL,
  "g_jore7" time DEFAULT NULL,
  "g_jors7" time DEFAULT NULL,
  "g_clw" varchar(255) DEFAULT NULL,
  "g_vser" smallint NOT NULL DEFAULT 0,
  "g_emps" varchar(60) DEFAULT NULL,
  "g_rfid" varchar(40) DEFAULT NULL,
  "g_acob" varchar(40) DEFAULT NULL,
  "g_prov" integer DEFAULT NULL,
  "g_correu" varchar(80) DEFAULT NULL,
  "g_incid" smallint DEFAULT NULL
);
CREATE TABLE "treball" (
  "id" integer NOT NULL,
  "nom" varchar(80) NOT NULL,
  "descr" text DEFAULT NULL,
  "urg" smallint NOT NULL DEFAULT 0,
  "treb" integer DEFAULT NULL,
  "lloc" integer DEFAULT NULL,
  "data" date NOT NULL,
  "hora" char(5) DEFAULT NULL,
  "rep" char(1) NOT NULL DEFAULT '',
  "dies" varchar(7) NOT NULL DEFAULT '',
  "data_fi" date DEFAULT NULL,
  "baixa" date DEFAULT NULL,
  "creat" timestamp DEFAULT NULL,
  "usuari" varchar(40) DEFAULT NULL
);
CREATE TABLE "treball_com" (
  "id" integer NOT NULL,
  "tie" integer NOT NULL,
  "z" integer NOT NULL,
  "doc" integer NOT NULL,
  "viu" smallint NOT NULL DEFAULT 1,
  "lot" char(12) NOT NULL,
  "taula" varchar(12) DEFAULT NULL,
  "art" integer NOT NULL,
  "des" varchar(40) NOT NULL,
  "can" numeric(10,3) NOT NULL,
  "cob" numeric(10,3) NOT NULL DEFAULT 0.000,
  "nota" varchar(160) DEFAULT NULL,
  "caixer" varchar(40) DEFAULT NULL,
  "creat" timestamp NOT NULL,
  "estat" char(1) NOT NULL DEFAULT 'P',
  "ini" timestamp DEFAULT NULL,
  "fi" timestamp DEFAULT NULL,
  "qui" varchar(40) DEFAULT NULL,
  "pos" integer DEFAULT NULL,
  "lin" integer DEFAULT NULL,
  "nom" varchar(30) DEFAULT NULL
);
CREATE TABLE "treball_fet" (
  "id" integer NOT NULL,
  "tre" integer NOT NULL,
  "data" date NOT NULL,
  "estat" char(1) NOT NULL,
  "ini" timestamp DEFAULT NULL,
  "ini_treb" integer DEFAULT NULL,
  "ini_nom" varchar(40) DEFAULT NULL,
  "fi" timestamp DEFAULT NULL,
  "fi_treb" integer DEFAULT NULL,
  "fi_nom" varchar(40) DEFAULT NULL,
  "com" varchar(200) DEFAULT NULL,
  "lloc" varchar(80) DEFAULT NULL
);
CREATE TABLE "treb_codi" (
  "g_cod" integer NOT NULL,
  "codi" char(64) DEFAULT NULL,
  "orig" char(1) NOT NULL DEFAULT 'M',
  "caduca" integer NOT NULL DEFAULT 0,
  "intents" integer NOT NULL DEFAULT 0,
  "dia" date DEFAULT NULL,
  "n" integer NOT NULL DEFAULT 0,
  "fet" integer NOT NULL DEFAULT 0
);
CREATE TABLE "treb_docs" (
  "id" integer NOT NULL,
  "g_cod" integer NOT NULL,
  "titol" varchar(80) NOT NULL,
  "data" date DEFAULT NULL,
  "creat" timestamp DEFAULT NULL,
  "usuari" varchar(40) DEFAULT NULL
);
CREATE TABLE "vehiculo" (
  "id" integer NOT NULL,
  "g_cod" integer DEFAULT NULL,
  "g_mat" varchar(12) DEFAULT NULL,
  "g_des" varchar(25) DEFAULT NULL,
  "g_mar" varchar(15) DEFAULT NULL,
  "g_km" integer DEFAULT NULL,
  "g_seg" date DEFAULT NULL,
  "g_tiq" smallint NOT NULL DEFAULT 1
);
CREATE TABLE "visor_cfg" (
  "g_tie" integer NOT NULL,
  "dir" char(20) NOT NULL
);
CREATE TABLE "visor_media" (
  "id" integer NOT NULL,
  "g_tie" integer NOT NULL,
  "nom" varchar(80) NOT NULL,
  "tipus" char(1) NOT NULL DEFAULT 'I',
  "us" char(1) NOT NULL DEFAULT 'L',
  "ordre" integer NOT NULL DEFAULT 0,
  "creat" timestamp DEFAULT NULL
);
CREATE TABLE "web_art" (
  "grup" integer NOT NULL,
  "ordre" integer NOT NULL,
  "art_cod" integer NOT NULL
);
CREATE TABLE "web_cli" (
  "tel" varchar(12) NOT NULL,
  "nom" varchar(25) NOT NULL,
  "email" varchar(80) DEFAULT NULL,
  "primer" timestamp NOT NULL,
  "ultim" timestamp NOT NULL,
  "n" integer NOT NULL DEFAULT 0,
  "total" numeric(12,2) NOT NULL DEFAULT 0.00,
  "botiga" smallint DEFAULT NULL,
  "salut" varchar(45) DEFAULT NULL
);
CREATE TABLE "web_conf" (
  "clau" varchar(20) NOT NULL,
  "valor" text DEFAULT NULL
);
CREATE TABLE "web_enc" (
  "id" integer NOT NULL,
  "tienda" smallint NOT NULL,
  "any" smallint NOT NULL,
  "tpv_doc" integer NOT NULL,
  "creat" timestamp NOT NULL,
  "ip" varchar(45) DEFAULT NULL,
  "tel" varchar(12) DEFAULT NULL,
  "total" numeric(10,2) NOT NULL DEFAULT 0.00,
  "pagat" timestamp DEFAULT NULL,
  "pagat_per" varchar(40) DEFAULT NULL,
  "lim" smallint NOT NULL DEFAULT 1,
  "email" varchar(80) DEFAULT NULL,
  "vist_bot" timestamp DEFAULT '2000-01-01 00:00:00',
  "vist_bot_per" varchar(40) DEFAULT NULL,
  "vist_of" timestamp DEFAULT '2000-01-01 00:00:00',
  "vist_of_per" varchar(40) DEFAULT NULL,
  "prep" timestamp DEFAULT NULL,
  "prep_per" varchar(40) DEFAULT NULL,
  "anul" timestamp DEFAULT NULL,
  "anul_per" varchar(40) DEFAULT NULL
);
CREATE TABLE "web_fall" (
  "id" integer NOT NULL,
  "creat" timestamp NOT NULL,
  "motiu" varchar(10) NOT NULL,
  "ip" varchar(45) DEFAULT NULL,
  "tienda" smallint DEFAULT NULL,
  "dia" date DEFAULT NULL,
  "hora" varchar(5) DEFAULT NULL,
  "nom" varchar(25) DEFAULT NULL,
  "tel" varchar(15) DEFAULT NULL,
  "email" varchar(80) DEFAULT NULL,
  "obs" varchar(360) DEFAULT NULL,
  "lin" text DEFAULT NULL,
  "total" numeric(10,2) NOT NULL DEFAULT 0.00,
  "pas" smallint DEFAULT NULL,
  "prova" smallint NOT NULL DEFAULT 0
);
CREATE TABLE "web_grup" (
  "id" integer NOT NULL,
  "nom" varchar(40) NOT NULL
);
CREATE TABLE "web_hola" (
  "id" integer NOT NULL,
  "ip" varchar(45) NOT NULL,
  "creat" timestamp NOT NULL,
  "ok" smallint NOT NULL DEFAULT 0
);
CREATE TABLE "web_logo" (
  "id" smallint NOT NULL,
  "dada" text NOT NULL,
  "canvi" timestamp NOT NULL
);
ALTER TABLE "actius" ADD PRIMARY KEY ("clau");
CREATE INDEX "actius_k_ult" ON "actius" ("ult");
ALTER TABLE "albcab" ADD PRIMARY KEY ("any","alb_clave");
ALTER TABLE "albcob" ADD PRIMARY KEY ("id");
CREATE INDEX "albcob_clau" ON "albcob" ("any","lin_clave");
ALTER TABLE "alblin" ADD PRIMARY KEY ("any","lin_clave","lin_num");
ALTER TABLE "albmc" ADD PRIMARY KEY ("any","alb_clave");
ALTER TABLE "albmi" ADD PRIMARY KEY ("id");
CREATE INDEX "albmi_extra" ON "albmi" ("any");
ALTER TABLE "albml" ADD PRIMARY KEY ("any","lin_clave","lin_num");
ALTER TABLE "albmlp" ADD PRIMARY KEY ("any","lin_clave","lin_num");
ALTER TABLE "albmped" ADD PRIMARY KEY ("any","alb_clave");
ALTER TABLE "albpag" ADD PRIMARY KEY ("id");
CREATE INDEX "albpag_extra" ON "albpag" ("any");
ALTER TABLE "albplanc" ADD PRIMARY KEY ("alb_clave");
ALTER TABLE "albplanl" ADD PRIMARY KEY ("lin_clave","lin_num");
ALTER TABLE "almacen" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "artcli" ADD PRIMARY KEY ("art_cod","art_cli");
ALTER TABLE "artconf" ADD PRIMARY KEY ("id");
ALTER TABLE "artcoste" ADD PRIMARY KEY ("art_cod");
ALTER TABLE "artesp" ADD PRIMARY KEY ("art_cli","art_cod");
ALTER TABLE "artgana" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "articles" ADD PRIMARY KEY ("art_cod");
ALTER TABLE "artnomt" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "artpreu" ADD PRIMARY KEY ("art_cod","art_tar");
ALTER TABLE "artprov" ADD PRIMARY KEY ("art_cod","art_num","art_prov");
ALTER TABLE "artst" ADD PRIMARY KEY ("art_cod","art_alm","art_lot");
ALTER TABLE "art_canvis" ADD PRIMARY KEY ("id");
CREATE INDEX "art_canvis_lot" ON "art_canvis" ("lot");
ALTER TABLE "art_control" ADD PRIMARY KEY ("art_cod");
ALTER TABLE "art_envas" ADD PRIMARY KEY ("art","envas");
CREATE INDEX "art_envas_k_env" ON "art_envas" ("envas");
ALTER TABLE "avisog" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "avisot" ADD PRIMARY KEY ("id");
ALTER TABLE "balance" ADD PRIMARY KEY ("id");
ALTER TABLE "banco" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "bdiario" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "botdes" ADD PRIMARY KEY ("g_tie","g_lin");
ALTER TABLE "btitulo" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "cargos" ADD PRIMARY KEY ("any","lin_clave","lin_num");
ALTER TABLE "cen_t11alerg" ADD PRIMARY KEY ("art_cod","art_ale");
ALTER TABLE "cen_t11artb" ADD PRIMARY KEY ("id");
ALTER TABLE "cen_t11artm" ADD PRIMARY KEY ("id");
ALTER TABLE "cen_t11prom" ADD PRIMARY KEY ("art_doc");
ALTER TABLE "cen_t15conf" ADD PRIMARY KEY ("id");
ALTER TABLE "cen_t32cai" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "cen_t33pan" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "cen_t49turno" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "cen_t52alerg" ADD PRIMARY KEY ("em_cod");
ALTER TABLE "clients" ADD PRIMARY KEY ("cli_cod");
ALTER TABLE "clieti" ADD PRIMARY KEY ("cli","art");
ALTER TABLE "cligru" ADD PRIMARY KEY ("id");
ALTER TABLE "cliplan" ADD PRIMARY KEY ("id");
ALTER TABLE "clitpv" ADD PRIMARY KEY ("cli_tie","cli_cod");
ALTER TABLE "comcab" ADD PRIMARY KEY ("any","alb_clave");
ALTER TABLE "comlin" ADD PRIMARY KEY ("any","lin_clave","lin_num");
ALTER TABLE "compra_incid" ADD PRIMARY KEY ("art");
ALTER TABLE "diario" ADD PRIMARY KEY ("any","lin_clave","lin_num");
ALTER TABLE "doc_pdf" ADD PRIMARY KEY ("id");
CREATE UNIQUE INDEX "doc_pdf_doc" ON "doc_pdf" ("emp","any","clau");
ALTER TABLE "doc_pdf_tros" ADD PRIMARY KEY ("id","n");
ALTER TABLE "empresa" ADD PRIMARY KEY ("id");
ALTER TABLE "enc_alb" ADD PRIMARY KEY ("tienda","any","tpv_doc");
CREATE INDEX "enc_alb_k_alb" ON "enc_alb" ("alb_any","alb_clave");
ALTER TABLE "envas" ADD PRIMARY KEY ("codi");
CREATE INDEX "envas_k_art" ON "envas" ("art");
ALTER TABLE "faccabc" ADD PRIMARY KEY ("any","alb_clave");
ALTER TABLE "faclin" ADD PRIMARY KEY ("any","lin_clave","lin_num");
ALTER TABLE "facmc" ADD PRIMARY KEY ("any","alb_clave");
ALTER TABLE "facml" ADD PRIMARY KEY ("any","lin_clave","lin_num");
ALTER TABLE "facrec" ADD PRIMARY KEY ("alb_clavef","alb_any","alb_num");
ALTER TABLE "facrem" ADD PRIMARY KEY ("alb_clavef","alb_any","alb_num");
ALTER TABLE "forcab" ADD PRIMARY KEY ("for_cod");
ALTER TABLE "fordes" ADD PRIMARY KEY ("art_cod");
ALTER TABLE "fordoc" ADD PRIMARY KEY ("id");
ALTER TABLE "forlin" ADD PRIMARY KEY ("lin_for","lin_num");
ALTER TABLE "formats_qr2" ADD PRIMARY KEY ("nom");
ALTER TABLE "fpago" ADD PRIMARY KEY ("id");
ALTER TABLE "furgo_gasoil" ADD PRIMARY KEY ("id");
CREATE INDEX "furgo_gasoil_mat" ON "furgo_gasoil" ("mat","fec");
ALTER TABLE "fw_renum" ADD PRIMARY KEY ("any","orig");
ALTER TABLE "gart" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gcentro" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gclien" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gcliven" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gconce" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gcond" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gdepar" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gdivisa" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gfab" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gfact" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gform" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gimpres" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gjornada" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gmed" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "godep" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "golintar" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gopant" ADD PRIMARY KEY ("tpv_tip","tpv_cai","tpv_nump","tpv_pos");
ALTER TABLE "gotarea" ADD PRIMARY KEY ("g_doc");
ALTER TABLE "gprep" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gprod" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gproye" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gruta" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gseccio" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gserie" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gtipo" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "gtipoimp" ADD PRIMARY KEY ("id");
CREATE INDEX "gtipoimp_extra" ON "gtipoimp" ("num");
ALTER TABLE "horcab" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "horlin" ADD PRIMARY KEY ("lin_doc","lin_num");
ALTER TABLE "huella" ADD PRIMARY KEY ("id");
ALTER TABLE "imp_agent" ADD PRIMARY KEY ("id");
CREATE INDEX "imp_agent_k_tok" ON "imp_agent" ("token_h");
ALTER TABLE "imp_assign" ADD PRIMARY KEY ("ter","doc");
ALTER TABLE "imp_cua" ADD PRIMARY KEY ("id");
CREATE INDEX "imp_cua_k_ag" ON "imp_cua" ("agent","estat");
ALTER TABLE "incid_hist" ADD PRIMARY KEY ("id");
CREATE INDEX "incid_hist_inc" ON "incid_hist" ("inc");
ALTER TABLE "incid_llegit" ADD PRIMARY KEY ("inc","treb");
ALTER TABLE "incid_resp" ADD PRIMARY KEY ("id");
CREATE INDEX "incid_resp_inc" ON "incid_resp" ("inc");
ALTER TABLE "incid_treb" ADD PRIMARY KEY ("id");
CREATE INDEX "incid_treb_data_fi" ON "incid_treb" ("data_fi");
ALTER TABLE "inventario" ADD PRIMARY KEY ("any","lin_doc","lin_num");
ALTER TABLE "jornada" ADD PRIMARY KEY ("g_cod","g_fec");
ALTER TABLE "jornadap" ADD PRIMARY KEY ("any","g_cod","g_fec","g_hore");
ALTER TABLE "lotes" ADD PRIMARY KEY ("lin_any","lin_clave","lin_num");
CREATE INDEX "mail_tienda" ON "mail" ("tienda");
ALTER TABLE "missatges" ADD PRIMARY KEY ("id");
CREATE INDEX "missatges_data_fi" ON "missatges" ("data_fi");
ALTER TABLE "missatges_adj" ADD PRIMARY KEY ("id");
ALTER TABLE "missatges_inc" ADD PRIMARY KEY ("msg","dia");
ALTER TABLE "missatges_llegit" ADD PRIMARY KEY ("id");
CREATE UNIQUE INDEX "missatges_llegit_msg" ON "missatges_llegit" ("msg","treb","tie");
CREATE INDEX "missatges_llegit_llegit" ON "missatges_llegit" ("llegit");
ALTER TABLE "missatges_pag" ADD PRIMARY KEY ("id","n");
ALTER TABLE "missatges_vist" ADD PRIMARY KEY ("tie","dia");
ALTER TABLE "nit_lin" ADD PRIMARY KEY ("id");
ALTER TABLE "obr_dep" ADD PRIMARY KEY ("id");
CREATE INDEX "obr_dep_dep_prov" ON "obr_dep" ("dep_prov","dep_cod");
ALTER TABLE "ofertes_ticenc" ADD PRIMARY KEY ("tienda","any","tpv_z","tpv_doc");
ALTER TABLE "pantalla_avis_tret" ADD PRIMARY KEY ("dia","clau");
ALTER TABLE "planalb" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "prede" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "predelin" ADD PRIMARY KEY ("lin_clave","lin_num");
ALTER TABLE "proveed" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "prvcab" ADD PRIMARY KEY ("id");
CREATE UNIQUE INDEX "prvcab_prv_dia" ON "prvcab" ("tienda","data","via","tip");
ALTER TABLE "prvlin" ADD PRIMARY KEY ("cab","num");
ALTER TABLE "registre" ADD PRIMARY KEY ("id");
CREATE INDEX "registre_k_data" ON "registre" ("data");
CREATE INDEX "registre_k_term" ON "registre" ("tienda","terminal","data");
ALTER TABLE "reparte" ADD PRIMARY KEY ("id");
ALTER TABLE "repres" ADD PRIMARY KEY ("id");
ALTER TABLE "saldos" ADD PRIMARY KEY ("any","g_clave");
ALTER TABLE "seg_servidor" ADD PRIMARY KEY ("kid");
ALTER TABLE "subcta" ADD PRIMARY KEY ("any","g_cod");
ALTER TABLE "t11alerg" ADD PRIMARY KEY ("tienda","art_cod","art_ale");
ALTER TABLE "t11art" ADD PRIMARY KEY ("tienda","art_cod");
CREATE INDEX "t11artb_tienda" ON "t11artb" ("tienda");
CREATE INDEX "t11artm_tienda" ON "t11artm" ("tienda");
CREATE INDEX "t11artn_tienda" ON "t11artn" ("tienda");
ALTER TABLE "t11prom" ADD PRIMARY KEY ("tienda","art_doc");
ALTER TABLE "t11tar" ADD PRIMARY KEY ("tienda","art_cod","art_tar");
ALTER TABLE "t11tarpda" ADD PRIMARY KEY ("tienda","g_cod");
ALTER TABLE "t12cli" ADD PRIMARY KEY ("tienda","cli_cod");
CREATE INDEX "t12tras_tienda" ON "t12tras" ("tienda","any");
CREATE INDEX "t13hue_tienda" ON "t13hue" ("tienda");
ALTER TABLE "t13ten" ADD PRIMARY KEY ("id");
ALTER TABLE "t13tra" ADD PRIMARY KEY ("tienda","g_cod");
CREATE INDEX "t14iva_tienda" ON "t14iva" ("tienda");
ALTER TABLE "t15conf" ADD PRIMARY KEY ("tienda","tpv_tip","tpv_cai","tpv_nump","tpv_pos");
ALTER TABLE "t15cp" ADD PRIMARY KEY ("id");
CREATE INDEX "t15cp_extra" ON "t15cp" ("num");
ALTER TABLE "t15gp" ADD PRIMARY KEY ("id");
CREATE INDEX "t15gp_extra" ON "t15gp" ("num");
ALTER TABLE "t15pant" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "t21cab" ADD PRIMARY KEY ("tienda","any","tpv_z","tpv_doc");
ALTER TABLE "t21lin" ADD PRIMARY KEY ("tienda","any","tpv_z","tpv_doc","tpv_num");
CREATE INDEX "t21tras_tienda" ON "t21tras" ("tienda","any");
CREATE INDEX "t21trasl_tienda" ON "t21trasl" ("tienda","any");
ALTER TABLE "t22cob" ADD PRIMARY KEY ("tienda","any","tpv_z","tpv_doc");
ALTER TABLE "t22pcab" ADD PRIMARY KEY ("tienda","any","tpv_z","tpv_doc");
ALTER TABLE "t22plin" ADD PRIMARY KEY ("tienda","any","tpv_z","tpv_doc","tpv_num");
CREATE INDEX "t23sal_tienda" ON "t23sal" ("tienda","any");
ALTER TABLE "t24cie" ADD PRIMARY KEY ("tienda","any","num_z");
CREATE INDEX "t24tras_tienda" ON "t24tras" ("tienda","any");
CREATE INDEX "t31ven_tienda" ON "t31ven" ("tienda");
CREATE INDEX "t32cai_tienda" ON "t32cai" ("tienda");
CREATE INDEX "t33pan_tienda" ON "t33pan" ("tienda");
ALTER TABLE "t33panpda" ADD PRIMARY KEY ("tienda","g_cod");
ALTER TABLE "t34mes" ADD PRIMARY KEY ("tienda","g_cod");
CREATE INDEX "t41tip_tienda" ON "t41tip" ("tienda");
CREATE INDEX "t42mov_tienda" ON "t42mov" ("tienda","any");
CREATE INDEX "t42tras_tienda" ON "t42tras" ("tienda","any");
ALTER TABLE "t43tex" ADD PRIMARY KEY ("tienda","g_pant","g_pos");
CREATE INDEX "t43texn_tienda" ON "t43texn" ("tienda");
CREATE INDEX "t44cre_tienda" ON "t44cre" ("tienda");
CREATE INDEX "t44tras_tienda" ON "t44tras" ("tienda","any");
ALTER TABLE "t49emp" ADD PRIMARY KEY ("em_cod");
ALTER TABLE "t49sub" ADD PRIMARY KEY ("id");
ALTER TABLE "t49tar" ADD PRIMARY KEY ("id");
ALTER TABLE "t49ten" ADD PRIMARY KEY ("em_cod");
CREATE INDEX "t49turno_tienda" ON "t49turno" ("tienda");
ALTER TABLE "t50clac" ADD PRIMARY KEY ("g_des");
ALTER TABLE "t51emp" ADD PRIMARY KEY ("tienda","em_cod");
CREATE INDEX "t51emp_tienda" ON "t51emp" ("tienda");
CREATE INDEX "t52acc_tienda" ON "t52acc" ("tienda");
ALTER TABLE "t52alerg" ADD PRIMARY KEY ("tienda","em_cod");
CREATE INDEX "t52alerg_tienda" ON "t52alerg" ("tienda");
ALTER TABLE "t52mail" ADD PRIMARY KEY ("id");
ALTER TABLE "t54int" ADD PRIMARY KEY ("em_cod");
ALTER TABLE "t60pres" ADD PRIMARY KEY ("tienda","any","g_cod","g_fec","g_hore");
ALTER TABLE "t61apc" ADD PRIMARY KEY ("id");
ALTER TABLE "t61apc1" ADD PRIMARY KEY ("id");
ALTER TABLE "t61apc2" ADD PRIMARY KEY ("id");
CREATE INDEX "t61apc2_extra" ON "t61apc2" ("tienda","any");
CREATE INDEX "t61apc3_tienda" ON "t61apc3" ("tienda");
ALTER TABLE "t61dep" ADD PRIMARY KEY ("g_cod");
CREATE INDEX "t70encl_tienda" ON "t70encl" ("tienda");
ALTER TABLE "t71enc" ADD PRIMARY KEY ("tienda","any","tpv_doc");
ALTER TABLE "t71encl" ADD PRIMARY KEY ("tienda","any","tpv_doc","tpv_num");
CREATE INDEX "t71tras_tienda" ON "t71tras" ("tienda","any");
CREATE INDEX "t71trasl_tienda" ON "t71trasl" ("tienda","any");
ALTER TABLE "t72ped" ADD PRIMARY KEY ("tienda","any","lin_fec","lin_via","lin_num");
CREATE INDEX "t72tras_tienda" ON "t72tras" ("tienda","any");
ALTER TABLE "t73alb" ADD PRIMARY KEY ("tienda","any","tpv_doc");
ALTER TABLE "t73albl" ADD PRIMARY KEY ("tienda","any","tpv_doc","tpv_num");
CREATE INDEX "t73tras_tienda" ON "t73tras" ("tienda","any");
CREATE INDEX "t73trasl_tienda" ON "t73trasl" ("tienda","any");
ALTER TABLE "t80alm" ADD PRIMARY KEY ("tienda","tpv_art");
ALTER TABLE "t90men" ADD PRIMARY KEY ("g_doc");
CREATE INDEX "t90menc_tienda" ON "t90menc" ("tienda");
ALTER TABLE "t90menl" ADD PRIMARY KEY ("id");
CREATE INDEX "t90menl_extra" ON "t90menl" ("tienda","any");
CREATE INDEX "t90trasl_tienda" ON "t90trasl" ("tienda","any");
ALTER TABLE "terminal" ADD PRIMARY KEY ("em_ter");
ALTER TABLE "terminal_cfg" ADD PRIMARY KEY ("k");
ALTER TABLE "terminal_migrat" ADD PRIMARY KEY ("tienda");
ALTER TABLE "terminal_sol" ADD PRIMARY KEY ("id");
ALTER TABLE "tiqcob" ADD PRIMARY KEY ("id");
CREATE INDEX "tiqcob_tiq" ON "tiqcob" ("tienda","g_numz","g_doc");
ALTER TABLE "tiva" ADD PRIMARY KEY ("g_cod");
CREATE INDEX "tpvtemp_tienda" ON "tpvtemp" ("tienda","any");
ALTER TABLE "tpvwin_agent" ADD PRIMARY KEY ("id");
CREATE INDEX "tpvwin_agent_token_h" ON "tpvwin_agent" ("token_h");
CREATE INDEX "tpvwin_agent_codi" ON "tpvwin_agent" ("codi");
ALTER TABLE "tpw_term" ADD PRIMARY KEY ("tienda","ter_cod");
ALTER TABLE "trabajo" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "treball" ADD PRIMARY KEY ("id");
CREATE INDEX "treball_baixa" ON "treball" ("baixa");
ALTER TABLE "treball_com" ADD PRIMARY KEY ("id");
CREATE INDEX "treball_com_estat" ON "treball_com" ("estat","tie");
CREATE INDEX "treball_com_tie" ON "treball_com" ("tie","z","doc");
CREATE INDEX "treball_com_creat" ON "treball_com" ("creat");
ALTER TABLE "treball_fet" ADD PRIMARY KEY ("id");
CREATE UNIQUE INDEX "treball_fet_tre" ON "treball_fet" ("tre","data");
CREATE INDEX "treball_fet_data" ON "treball_fet" ("data");
ALTER TABLE "treb_codi" ADD PRIMARY KEY ("g_cod");
ALTER TABLE "treb_docs" ADD PRIMARY KEY ("id");
CREATE INDEX "treb_docs_g_cod" ON "treb_docs" ("g_cod");
ALTER TABLE "vehiculo" ADD PRIMARY KEY ("id");
ALTER TABLE "visor_cfg" ADD PRIMARY KEY ("g_tie");
ALTER TABLE "visor_media" ADD PRIMARY KEY ("id");
CREATE INDEX "visor_media_k_tie" ON "visor_media" ("g_tie","ordre");
ALTER TABLE "web_art" ADD PRIMARY KEY ("grup","ordre");
ALTER TABLE "web_cli" ADD PRIMARY KEY ("tel");
CREATE INDEX "web_cli_k_ultim" ON "web_cli" ("ultim");
ALTER TABLE "web_conf" ADD PRIMARY KEY ("clau");
ALTER TABLE "web_enc" ADD PRIMARY KEY ("id");
CREATE UNIQUE INDEX "web_enc_k_doc" ON "web_enc" ("tienda","any","tpv_doc");
CREATE INDEX "web_enc_k_ip" ON "web_enc" ("ip","creat");
CREATE INDEX "web_enc_k_tel" ON "web_enc" ("tel","creat");
ALTER TABLE "web_fall" ADD PRIMARY KEY ("id");
CREATE INDEX "web_fall_k_creat" ON "web_fall" ("creat");
CREATE INDEX "web_fall_k_ip" ON "web_fall" ("ip","creat");
ALTER TABLE "web_grup" ADD PRIMARY KEY ("id");
ALTER TABLE "web_hola" ADD PRIMARY KEY ("id");
CREATE INDEX "web_hola_k_ip" ON "web_hola" ("ip","creat");
ALTER TABLE "web_logo" ADD PRIMARY KEY ("id");
ALTER TABLE "albcob" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.albcob', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "albcob";
ALTER TABLE "albmi" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.albmi', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "albmi";
ALTER TABLE "albpag" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.albpag', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "albpag";
ALTER TABLE "artconf" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.artconf', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "artconf";
ALTER TABLE "art_canvis" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.art_canvis', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "art_canvis";
ALTER TABLE "avisot" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.avisot', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "avisot";
ALTER TABLE "balance" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.balance', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "balance";
ALTER TABLE "cen_t11artb" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.cen_t11artb', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "cen_t11artb";
ALTER TABLE "cen_t11artm" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.cen_t11artm', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "cen_t11artm";
ALTER TABLE "cen_t15conf" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.cen_t15conf', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "cen_t15conf";
ALTER TABLE "cligru" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.cligru', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "cligru";
ALTER TABLE "cliplan" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.cliplan', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "cliplan";
ALTER TABLE "doc_pdf" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.doc_pdf', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "doc_pdf";
ALTER TABLE "empresa" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.empresa', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "empresa";
ALTER TABLE "fordoc" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.fordoc', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "fordoc";
ALTER TABLE "fpago" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.fpago', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "fpago";
ALTER TABLE "furgo_gasoil" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.furgo_gasoil', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "furgo_gasoil";
ALTER TABLE "gtipoimp" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.gtipoimp', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "gtipoimp";
ALTER TABLE "huella" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.huella', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "huella";
ALTER TABLE "imp_agent" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.imp_agent', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "imp_agent";
ALTER TABLE "imp_cua" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.imp_cua', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "imp_cua";
ALTER TABLE "incid_hist" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.incid_hist', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "incid_hist";
ALTER TABLE "incid_resp" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.incid_resp', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "incid_resp";
ALTER TABLE "incid_treb" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.incid_treb', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "incid_treb";
ALTER TABLE "missatges" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.missatges', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "missatges";
ALTER TABLE "missatges_llegit" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.missatges_llegit', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "missatges_llegit";
ALTER TABLE "nit_lin" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.nit_lin', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "nit_lin";
ALTER TABLE "obr_dep" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.obr_dep', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "obr_dep";
ALTER TABLE "prvcab" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.prvcab', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "prvcab";
ALTER TABLE "registre" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.registre', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "registre";
ALTER TABLE "reparte" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.reparte', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "reparte";
ALTER TABLE "repres" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.repres', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "repres";
ALTER TABLE "t13ten" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.t13ten', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "t13ten";
ALTER TABLE "t15cp" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.t15cp', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "t15cp";
ALTER TABLE "t15gp" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.t15gp', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "t15gp";
ALTER TABLE "t49sub" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.t49sub', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "t49sub";
ALTER TABLE "t49tar" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.t49tar', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "t49tar";
ALTER TABLE "t52mail" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.t52mail', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "t52mail";
ALTER TABLE "t61apc" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.t61apc', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "t61apc";
ALTER TABLE "t61apc1" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.t61apc1', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "t61apc1";
ALTER TABLE "t61apc2" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.t61apc2', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "t61apc2";
ALTER TABLE "t90menl" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.t90menl', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "t90menl";
ALTER TABLE "terminal_sol" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.terminal_sol', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "terminal_sol";
ALTER TABLE "tiqcob" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.tiqcob', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "tiqcob";
ALTER TABLE "tpvwin_agent" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.tpvwin_agent', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "tpvwin_agent";
ALTER TABLE "treball" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.treball', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "treball";
ALTER TABLE "treball_com" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.treball_com', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "treball_com";
ALTER TABLE "treball_fet" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.treball_fet', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "treball_fet";
ALTER TABLE "treb_docs" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.treb_docs', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "treb_docs";
ALTER TABLE "vehiculo" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.vehiculo', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "vehiculo";
ALTER TABLE "visor_media" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.visor_media', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "visor_media";
ALTER TABLE "web_enc" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.web_enc', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "web_enc";
ALTER TABLE "web_fall" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.web_fall', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "web_fall";
ALTER TABLE "web_hola" ALTER COLUMN "id" ADD GENERATED BY DEFAULT AS IDENTITY;
SELECT setval(pg_get_serial_sequence('gir001.web_hola', 'id'), COALESCE(MAX("id"), 0) + 1, false) FROM "web_hola";
CREATE OR REPLACE FUNCTION trg_tienda() RETURNS trigger LANGUAGE plpgsql AS $f$ BEGIN
  IF NEW.tienda = 0 THEN NEW.tienda := COALESCE(NULLIF(current_setting('fleca.tienda', true), '')::smallint, 0); END IF;
  RETURN NEW;
END $f$;
CREATE OR REPLACE FUNCTION trg_tienda_any() RETURNS trigger LANGUAGE plpgsql AS $f$ BEGIN
  IF NEW.tienda = 0 THEN NEW.tienda := COALESCE(NULLIF(current_setting('fleca.tienda', true), '')::smallint, 0); END IF;
  IF NEW."any" = 0 THEN NEW."any" := COALESCE(NULLIF(current_setting('fleca.any', true), '')::smallint, 0); END IF;
  RETURN NEW;
END $f$;
CREATE TRIGGER "mail_tienda" BEFORE INSERT ON "mail" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t11alerg_tienda" BEFORE INSERT ON "t11alerg" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t11art_tienda" BEFORE INSERT ON "t11art" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t11artb_tienda" BEFORE INSERT ON "t11artb" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t11artm_tienda" BEFORE INSERT ON "t11artm" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t11artn_tienda" BEFORE INSERT ON "t11artn" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t11prom_tienda" BEFORE INSERT ON "t11prom" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t11tar_tienda" BEFORE INSERT ON "t11tar" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t11tarpda_tienda" BEFORE INSERT ON "t11tarpda" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t12cli_tienda" BEFORE INSERT ON "t12cli" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t12tras_tienda" BEFORE INSERT ON "t12tras" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t13hue_tienda" BEFORE INSERT ON "t13hue" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t13tra_tienda" BEFORE INSERT ON "t13tra" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t14iva_tienda" BEFORE INSERT ON "t14iva" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t15conf_tienda" BEFORE INSERT ON "t15conf" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t21cab_tienda" BEFORE INSERT ON "t21cab" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t21lin_tienda" BEFORE INSERT ON "t21lin" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t21tras_tienda" BEFORE INSERT ON "t21tras" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t21trasl_tienda" BEFORE INSERT ON "t21trasl" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t22cob_tienda" BEFORE INSERT ON "t22cob" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t22pcab_tienda" BEFORE INSERT ON "t22pcab" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t22plin_tienda" BEFORE INSERT ON "t22plin" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t23sal_tienda" BEFORE INSERT ON "t23sal" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t24cie_tienda" BEFORE INSERT ON "t24cie" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t24tras_tienda" BEFORE INSERT ON "t24tras" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t31ven_tienda" BEFORE INSERT ON "t31ven" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t32cai_tienda" BEFORE INSERT ON "t32cai" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t33pan_tienda" BEFORE INSERT ON "t33pan" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t33panpda_tienda" BEFORE INSERT ON "t33panpda" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t34mes_tienda" BEFORE INSERT ON "t34mes" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t41tip_tienda" BEFORE INSERT ON "t41tip" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t42mov_tienda" BEFORE INSERT ON "t42mov" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t42tras_tienda" BEFORE INSERT ON "t42tras" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t43tex_tienda" BEFORE INSERT ON "t43tex" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t43texn_tienda" BEFORE INSERT ON "t43texn" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t44cre_tienda" BEFORE INSERT ON "t44cre" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t44tras_tienda" BEFORE INSERT ON "t44tras" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t49turno_tienda" BEFORE INSERT ON "t49turno" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t51emp_tienda" BEFORE INSERT ON "t51emp" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t52acc_tienda" BEFORE INSERT ON "t52acc" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t52alerg_tienda" BEFORE INSERT ON "t52alerg" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t60pres_tienda" BEFORE INSERT ON "t60pres" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t61apc3_tienda" BEFORE INSERT ON "t61apc3" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t70encl_tienda" BEFORE INSERT ON "t70encl" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t71enc_tienda" BEFORE INSERT ON "t71enc" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t71encl_tienda" BEFORE INSERT ON "t71encl" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t71tras_tienda" BEFORE INSERT ON "t71tras" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t71trasl_tienda" BEFORE INSERT ON "t71trasl" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t72ped_tienda" BEFORE INSERT ON "t72ped" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t72tras_tienda" BEFORE INSERT ON "t72tras" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t73alb_tienda" BEFORE INSERT ON "t73alb" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t73albl_tienda" BEFORE INSERT ON "t73albl" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t73tras_tienda" BEFORE INSERT ON "t73tras" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t73trasl_tienda" BEFORE INSERT ON "t73trasl" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "t80alm_tienda" BEFORE INSERT ON "t80alm" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t90menc_tienda" BEFORE INSERT ON "t90menc" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
CREATE TRIGGER "t90trasl_tienda" BEFORE INSERT ON "t90trasl" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "tpvtemp_tienda" BEFORE INSERT ON "tpvtemp" FOR EACH ROW EXECUTE FUNCTION trg_tienda_any();
CREATE TRIGGER "tpw_term_tienda" BEFORE INSERT ON "tpw_term" FOR EACH ROW EXECUTE FUNCTION trg_tienda();
