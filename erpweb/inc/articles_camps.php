<?php
// Camps de la fitxa Articles que es poden modificar (els desa articles.php; l'Excel per modificar els deixa en negre i la resta en vermell).
// Tipus: n enter, t text (amb llargada), m import/decimal, k codi d'una taula, d data, b casella, s S/N, x text llarg.
const CAMPS_ART = [
    // capçalera
    'art_codp' => ['n'], 'art_des' => ['t', 27], 'art_pesn' => ['m'], 'art_iva' => ['k'], 'art_baj' => ['d'], 'art_tip' => ['b'], 'art_tipc' => ['b'], 'art_tie' => ['b'],
    'art_gru' => ['k'], 'art_prod' => ['k'], 'art_cta' => ['t', 9], 'art_va' => ['t', 9], 'art_bar' => ['t', 20],
    // general
    'art_car' => ['s'], 'art_enc' => ['s'], 'art_env' => ['s'], 'art_sum' => ['b'], 'art_cfab' => ['k'], 'art_mod' => ['k'], 'art_rt' => ['n'],
    'art_minp' => ['n'], 'art_cenv' => ['m'], 'art_st' => ['b'], 'art_min' => ['n'], 'art_eti' => ['k'],
    'art_ctai' => ['t', 9], 'art_blc' => ['n'], 'art_pf' => ['m'], 'art_med' => ['k'], 'art_fab' => ['b'], 'art_std' => ['b'], 'art_alm' => ['k'],
    // cost
    'art_pcom' => ['m'], 'art_pcom1' => ['m'], 'art_cos' => ['m'], 'art_cos1' => ['m'], 'art_req' => ['b'],
    // dades TPV
    'art_pts' => ['b'], 'art_pes' => ['b'], 'art_cdia' => ['b'], 'art_tpv' => ['k'], 'art_ed' => ['b'],
    'art_e1' => ['b'], 'art_e2' => ['b'], 'art_e3' => ['b'], 'art_e4' => ['b'], 'art_e5' => ['b'], 'art_e6' => ['b'], 'art_e7' => ['b'], 'art_ho' => ['m'],
    'art_bmp' => ['t', 50], 'art_tex' => ['t', 50], 'art_texe' => ['b'], 'art_enva' => ['n'], 'art_codf' => ['n'], 'art_imp' => ['n'], 'art_bl' => ['n'],
    // traçabilitat
    'art_reg' => ['t', 50], 'art_des1' => ['t', 50], 'art_des2' => ['t', 50], 'art_des3' => ['t', 50], 'art_des4' => ['t', 50], 'art_cad' => ['n'],
    'art_uc' => ['m'], 'art_pc' => ['m'], 'art_up' => ['m'], 'art_tp' => ['t', 60], 'art_eti1' => ['k'], 'art_ing' => ['x'],
    // inf. nutricional
    'art_n1' => ['t', 40], 'art_n2' => ['t', 40], 'art_n3' => ['t', 40], 'art_n4' => ['t', 40], 'art_n5' => ['t', 40], 'art_n6' => ['t', 40], 'art_n7' => ['t', 40],
];
// Camps que són el codi d'una altra taula (desplegables de la fitxa): [taula (g_cod, g_des), nom]. L'Excel hi posa una llista per triar
// ("codi - nom") i en tornar-lo a entrar es comprova que el codi existeix.
const ART_TAULES = ['art_iva' => ['tiva', 'IVA'], 'art_gru' => ['gart', 'Grup Article'], 'art_prod' => ['gprod', 'Grup Producció'], 'art_cfab' => ['gfab', 'Centre Fabricació'],
                    'art_mod' => ['gtipo', 'Tipus Article'], 'art_med' => ['gmed', 'Mesura'], 'art_alm' => ['almacen', 'Magatzem'], 'art_tpv' => ['cen_t32cai', 'Grup Caixa'],
                    'art_eti' => ['gimpres', 'Etiqueta Venda'], 'art_eti1' => ['gimpres', 'Etiqueta']];
