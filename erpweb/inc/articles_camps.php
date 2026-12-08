<?php
// Camps de la fitxa Articles que es poden modificar (els desa articles.php; l'Excel per modificar els deixa en negre i la resta en vermell).
// Tipus: n enter, t text (amb llargada), m import/decimal, k codi d'una taula, d data, b casella, s S/N, x text llarg.
const CAMPS_ART = [
    // capçalera
    'art_codp' => ['n'], 'art_des' => ['t', 27], 'art_pesn' => ['m'], 'art_iva' => ['k'], 'art_baj' => ['d'], 'art_tip' => ['b'], 'art_tipc' => ['b'], 'art_tie' => ['b'],
    'art_gru' => ['k'], 'art_prod' => ['k'], 'art_cta' => ['t', 9], 'art_va' => ['t', 9], 'art_bar' => ['t', 20],
    // general
    'art_car' => ['s'], 'art_enc' => ['s'], 'art_env' => ['s'], 'art_sum' => ['b'], 'art_cfab' => ['k'], 'art_mod' => ['k'], 'art_rt' => ['n'],
    'art_minp' => ['n'], 'art_cenv' => ['m'], 'art_st' => ['b'], 'art_min' => ['n'], 'art_eti' => ['k'], 'art_etif' => ['k'],
    'art_ctai' => ['t', 9], 'art_blc' => ['n'], 'art_pf' => ['m'], 'art_med' => ['k'], 'art_fab' => ['b'], 'art_std' => ['b'], 'art_alm' => ['k'],
    // cost
    'art_pcom' => ['m'], 'art_pcom1' => ['m'], 'art_cos' => ['m'], 'art_cos1' => ['m'], 'art_req' => ['b'],
    // dades TPV
    'art_pts' => ['b'], 'art_pes' => ['b'], 'art_cdia' => ['b'], 'art_tpv' => ['k'], 'art_prep' => ['k'], 'art_pfab' => ['b'], 'art_ed' => ['b'],
    'art_e1' => ['b'], 'art_e2' => ['b'], 'art_e3' => ['b'], 'art_e4' => ['b'], 'art_e5' => ['b'], 'art_e6' => ['b'], 'art_e7' => ['b'], 'art_ho' => ['m'], 'art_ptot' => ['m'], 'art_pten' => ['m'],
    'art_bmp' => ['t', 50], 'art_tex' => ['t', 50], 'art_memo' => ['x'], 'art_texe' => ['b'], 'art_enva' => ['n'], 'art_codf' => ['n'], 'art_imp' => ['n'], 'art_bl' => ['n'],
    // traçabilitat
    'art_reg' => ['t', 50], 'art_des1' => ['t', 50], 'art_des2' => ['t', 50], 'art_des3' => ['t', 50], 'art_des4' => ['t', 50], 'art_cad' => ['n'],
    'art_uc' => ['m'], 'art_pc' => ['m'], 'art_up' => ['m'], 'art_tp' => ['t', 60], 'art_eti1' => ['k'], 'art_ing' => ['x'],
    // inf. nutricional
    'art_n1' => ['t', 40], 'art_n2' => ['t', 40], 'art_n3' => ['t', 40], 'art_n4' => ['t', 40], 'art_n5' => ['t', 40], 'art_n6' => ['t', 40], 'art_n7' => ['t', 40],
];
/**
 * Comentari de l'article com a camp MEMO (articles.art_memo, decidit 19/11/2026). A FACWIN/tpvwin el comentari era un .RTF a \MENSAJE
 * i art_tex en guardava el nom; el tpvweb, en «Rebre dades», ja els passava a la taula tpv_textos (base de vistes <base>_tpv).
 * La primera vegada es crea la columna i s'hi copien aquests textos. El TPV (tpvweb api art_info) llegeix primer art_memo.
 */
function art_memo_columna(): void {
    static $fet = false; if ($fet) return; $fet = true;
    art_etif_columna();
    try {
        if (q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'articles' AND column_name = 'art_memo'")) return;
        db()->exec('ALTER TABLE articles ADD COLUMN art_memo MEDIUMTEXT NULL');
    } catch (Throwable $e) { error_log('erpweb art_memo: ' . $e->getMessage()); return; }
    art_memo_passar();
}
/** 2.188 (l'usuari: «falta campo de etiqueta de fabricación» a la fitxa Article): art_etif = format (gimpres) de l'etiqueta que
 *  s'imprimeix en FABRICAR a l'Obrador (IMPRIMIR ETIQUETA de la fabricació acabada). La primera vegada es crea la columna. */
function art_etif_columna(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'articles' AND column_name = 'art_etif'")) db()->exec('ALTER TABLE articles ADD COLUMN art_etif INT NULL'); }
    catch (Throwable $e) { error_log('erpweb art_etif: ' . $e->getMessage()); }
    // 2.577 (l'usuari: «opció tant per cent a l'article, a la fitxa de Dades Caixa: % del total, tant per cent de tenda»): inc/enc_hores.php
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'articles' AND column_name = 'art_pten'")) db()->exec('ALTER TABLE articles ADD COLUMN IF NOT EXISTS art_ptot DECIMAL(6,2) NULL, ADD COLUMN IF NOT EXISTS art_pten DECIMAL(6,2) NULL'); }
    catch (Throwable $e) { error_log('erpweb art_ptot: ' . $e->getMessage()); }
    // 2.609: on es demana l'article des de la Caixa (cafeteria, cuina...): taula gprep, inc/treballs.php
    try { require_once __DIR__ . '/treballs.php'; tb_taules(); if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'articles' AND column_name = 'art_prep'")) db()->exec('ALTER TABLE articles ADD COLUMN IF NOT EXISTS art_prep INT NULL'); }
    catch (Throwable $e) { error_log('erpweb art_prep: ' . $e->getMessage()); }
    // 2.613: es prepara a la botiga → en cobrar-lo gasta la fórmula del magatzem de la botiga (tpvweb/inc/prep_fab.php)
    try { if (!q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'articles' AND column_name = 'art_pfab'")) db()->exec('ALTER TABLE articles ADD COLUMN IF NOT EXISTS art_pfab TINYINT(1) NULL'); }
    catch (Throwable $e) { error_log('erpweb art_pfab: ' . $e->getMessage()); }
}
/** Copia a art_memo els textos dels .RTF (tpv_textos) dels articles que encara no en tenen. Torna quants. */
function art_memo_passar(): int {
    $tx = '`' . str_replace('`', '', (string)cfg('base')) . '_tpv`.tpv_textos';
    try {
        return ex("UPDATE articles a JOIN $tx t ON t.nom = UPPER(SUBSTRING_INDEX(REPLACE(TRIM(a.art_tex), '\\\\', '/'), '/', -1))
                   SET a.art_memo = t.tex WHERE COALESCE(a.art_memo, '') = '' AND COALESCE(t.tex, '') <> ''");
    } catch (Throwable $e) { error_log('erpweb art_memo passar: ' . $e->getMessage()); return 0; }
}
/** Text del .RTF antic d'un article (per omplir el memo si encara és buit). */
function art_memo_antic(string $artTex): string {
    $nom = strtoupper(basename(str_replace('\\', '/', trim($artTex)))); if (!preg_match('/\.(RTF|TXT)$/', $nom)) return '';
    try { return (string)(q1('SELECT tex FROM `' . str_replace('`', '', (string)cfg('base')) . '_tpv`.tpv_textos WHERE nom = ?', [$nom])['tex'] ?? ''); }
    catch (Throwable $e) { return ''; }
}
// Camps que són el codi d'una altra taula (desplegables de la fitxa): [taula (g_cod, g_des), nom]. L'Excel hi posa una llista per triar
// ("codi - nom") i en tornar-lo a entrar es comprova que el codi existeix.
const ART_TAULES = ['art_iva' => ['tiva', 'IVA'], 'art_gru' => ['gart', 'Grup Article'], 'art_prod' => ['gprod', 'Grup Producció'], 'art_cfab' => ['gfab', 'Centre Fabricació'],
                    'art_mod' => ['gtipo', 'Tipus Article'], 'art_med' => ['gmed', 'Mesura'], 'art_alm' => ['almacen', 'Magatzem'], 'art_tpv' => ['cen_t32cai', 'Grup Caixa'], 'art_prep' => ['gprep', 'Demanar a'],
                    'art_eti' => ['gimpres', 'Etiqueta Venda'], 'art_etif' => ['gimpres', 'Etiqueta Fabricació'], 'art_eti1' => ['gimpres', 'Etiqueta']];
