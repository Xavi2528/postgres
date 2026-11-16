-- Filas mínimas para que el TPV arranque en una base vacía (las usa install.php). Solo se ponen si la tabla está vacía.
-- {NOMBRE}, {BOTIGA}, {TERMINAL}, {CLAVE_TRA} y {ACC} los pone el instalador.
INSERT INTO `t51emp` (`em_cod`, `em_nom`, `em_term`, `em_tpv`, `em_cta`) VALUES (1, {NOMBRE}, {BOTIGA}, 1, 1);
INSERT INTO `t52acc` (`em_ser`, `em_any`, `em_idi`, `em_cli`, `em_tar`, `em_ntar`, `em_cie`, `em_rcie`, `em_ftp`) VALUES (1, {ANY}, 'CATALA', 1, 1, 1, 1, 0, 1);
INSERT INTO `t11artn` (`g_cod`, `g_des`, `g_cli`, `g_tra`, `g_vis`) VALUES (1, 'TARIFA 1', 1, 0, 1);
INSERT INTO `t14iva` (`g_cod`, `tpci`, `g_cv`) VALUES (1, 4, ''), (2, 10, ''), (3, 21, ''), (4, 0, '');
INSERT INTO `t41tip` (`g_cod`, `g_des`, `g_tip`, `g_cob`, `g_sal`, `g_cobt`, `g_cli`, `g_val`, `g_enc`) VALUES
  (1, 'CREDIT', 0, 0, 0, 1, 1, 0, 0),
  (2, 'TARGETA', 0, 0, 0, 1, 0, 0, 0),
  (3, 'ENTRADA', 0, 1, 1, 0, 0, 0, 1),
  (4, 'SORTIDA', 1, 0, 1, 0, 0, 0, 0);
INSERT INTO `t13tra` (`g_cod`, `g_des`, `g_acc`, `g_cla`, `g_act`, `g_tra`, `g_caj`, `g_tpv`, `g_tie`, `g_alta`) VALUES (1, 'ENCARREGAT/DA', {ACC}, {CLAVE_TRA}, 0, 1, 1, 1, 1, CURDATE());
INSERT INTO `tpw_term` (`ter_cod`, `ter_nom`, `ter_ser`, `ter_cal`, `ter_rcie`) VALUES (1, {TERMINAL}, 1, 1, 0);
