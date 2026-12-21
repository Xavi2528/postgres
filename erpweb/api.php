<?php
// Búsquedas al momento (fetch + JSON) para las fichas del ERP: ?f=clients&q=texto
require __DIR__ . '/inc/app.php';
require_login(true);
$q = trim((string)($_GET['q'] ?? '')); $f = (string)($_GET['f'] ?? '');
$like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
// Informació de la caixa d'un article (àlies de la taula articles): "Caixa 12 u. 5 kg" (art_uc Uni.Caixa, art_pc Pes Caixa)
function art_caixa_sql(string $a = ''): string {
    $uc = $a . 'art_uc'; $pc = $a . 'art_pc'; $cx = str_replace("'", '', t('Caixa'));
    return "NULLIF(CONCAT_WS(' ', IF(COALESCE($uc, 0) > 0 OR COALESCE($pc, 0) > 0, '$cx', NULL), IF(COALESCE($uc, 0) > 0, CONCAT(0 + $uc, ' u.'), NULL), IF(COALESCE($pc, 0) > 0, CONCAT(0 + $pc, ' kg'), NULL)), '')";
}
$ini = substr($like, 1);   // 2.575: el codi que comença pel que s'escriu; el codi exacte, sempre el primer (abans podia quedar fora dels 60 per nom)
try {
    switch ($f) {
        case 'clients':
            $r = q("SELECT cli_cod c, cli_raz r, cli_nom n, cli_pob p, cli_te1 t FROM clients
                    WHERE ? = '' OR CAST(cli_cod AS CHAR) LIKE ? OR cli_raz LIKE ? OR cli_nom LIKE ? OR cli_dni LIKE ? OR cli_te1 LIKE ? OR cli_pob LIKE ?
                    ORDER BY (CAST(cli_cod AS CHAR) = ?) DESC, (cli_baj IS NOT NULL), (CAST(cli_cod AS CHAR) LIKE ?) DESC, cli_raz LIMIT 60", [$q, $ini, $like, $like, $like, $like, $like, $q, $ini]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'clients_mail':   // 2.467: e-mail dels llistats › botó Client: els clients amb correu
            $r = q("SELECT cli_cod c, cli_raz r, cli_nom n, cli_mail m FROM clients
                    WHERE COALESCE(cli_mail, '') LIKE '%@%' AND (? = '' OR CAST(cli_cod AS CHAR) = ? OR cli_raz LIKE ? OR cli_nom LIKE ? OR cli_mail LIKE ?)
                    ORDER BY (cli_baj IS NOT NULL), cli_raz LIMIT 60", [$q, $q, $like, $like, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'proveidors':
            $r = q("SELECT g_cod c, g_des r, g_nom n, g_pob p, g_te1 t FROM proveed
                    WHERE ? = '' OR CAST(g_cod AS CHAR) LIKE ? OR g_des LIKE ? OR g_nom LIKE ? OR g_dni LIKE ? OR g_te1 LIKE ? OR g_pob LIKE ?
                    ORDER BY (CAST(g_cod AS CHAR) = ?) DESC, (g_baj IS NOT NULL), (CAST(g_cod AS CHAR) LIKE ?) DESC, g_des LIMIT 60", [$q, $ini, $like, $like, $like, $like, $like, $q, $ini]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'albara_num':   // albarà: existeix aquest número a la sèrie? (camp Albarà + Enter) · 1.60: &d=com, comandes de venda
            $sn = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['s'] ?? 'A'))) ?: 'A'; $tc = ($_GET['d'] ?? '') === 'com' ? 'comcab' : 'albcab';
            $r = q1("SELECT alb_clave k FROM `$tc` WHERE `any` = ? AND alb_serie = ? AND alb_num = ?", [any_actual(), $sn, (int)($_GET['n'] ?? 0)]);
            json_out(['ok' => 1, 'k' => $r['k'] ?? null]);
        case 'albarans_client':   // albarà: els últims albarans d'un client (per copiar-ne les línies) · 1.60: &d=com, les seves comandes · 2.873: + sèrie, núm., viatge, data, total, referència (finestra com el FACWIN)
            [$tc, $tl] = ($_GET['d'] ?? '') === 'com' ? ['comcab', 'comlin'] : ['albcab', 'alblin'];
            $r = q("SELECT a.alb_clave c, CONCAT(a.alb_serie, '-', a.alb_num, ' · ', DATE_FORMAT(a.alb_fec, '%d/%m/%Y')) r,
                           CONCAT(FORMAT(a.alb_pts, 2, 'de_DE'), ' € · ', (SELECT COUNT(*) FROM `$tl` l WHERE l.`any` = a.`any` AND l.lin_clave = a.alb_clave), ' lín.') n,
                           a.alb_serie s, a.alb_num nu, a.alb_via v, a.alb_fec f, a.alb_pts t, a.alb_ref rf
                    FROM `$tc` a WHERE a.`any` = ? AND a.alb_cli = ? AND a.alb_clave <> ? ORDER BY a.alb_fec DESC, a.alb_num DESC LIMIT 40",
                   [any_actual(), (int)($_GET['c'] ?? 0), (string)($_GET['no'] ?? '')]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'albarans_tots':     // 2.873 (l'usuari: «al lado de copiar, uno de modificar albarán y que salga la misma pantalla pero de todos»): els últims albarans de tots els clients
            $tc = ($_GET['d'] ?? '') === 'com' ? 'comcab' : 'albcab';
            $r = q("SELECT a.alb_clave c, a.alb_serie s, a.alb_num nu, a.alb_via v, a.alb_fec f, a.alb_pts t, a.alb_ref rf, a.alb_cli cl, c.cli_raz cn
                    FROM `$tc` a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE a.`any` = ? ORDER BY a.alb_fec DESC, a.alb_num DESC LIMIT 400", [any_actual()]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'comandesv_pend':    // 1.60: albarà › Comandes: comandes de venda del client encara no passades a albarà
            $r = q("SELECT a.alb_clave c, CONCAT(a.alb_serie, '-', a.alb_num, ' · ', DATE_FORMAT(a.alb_fec, '%d/%m/%Y'), IF(COALESCE(a.alb_via, '') <> '', CONCAT(' · V', a.alb_via), ''), IF(COALESCE(a.alb_ref, '') <> '', CONCAT(' · ', a.alb_ref), '')) r,
                           CONCAT(FORMAT(COALESCE(a.alb_pts, 0), 2, 'de_DE'), ' € · ', (SELECT COUNT(*) FROM comlin l WHERE l.`any` = a.`any` AND l.lin_clave = a.alb_clave), ' lín.') n
                    FROM comcab a WHERE a.`any` = ? AND a.alb_cli = ? AND COALESCE(a.alb_fact, '') = '' ORDER BY a.alb_fec, a.alb_serie, a.alb_num LIMIT 100",
                   [any_actual(), (int)($_GET['c'] ?? 0)]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'albara_linies':     // albarà: línies d'un albarà (per copiar-les) · 1.60: &d=com, d'una comanda (&preus=com: amb els preus de la comanda)
            $tl = ($_GET['d'] ?? '') === 'com' ? 'comlin' : 'alblin';
            // 2.460: també Caixa i Env. (lin_uni, lin_en1): sense, en una línia copiada escriure la Caixa no feia la quantitat ni recalculava
            $r = q("SELECT lin_art art, lin_des des, lin_can can, lin_pre pre, lin_iva iva, lin_dto dto, lin_artp artp, lin_alm alm, lin_cfab cfab, lin_mod `mod`, lin_uni uni, lin_en1 en1" . ($tl === 'alblin' ? ', lin_dev dev' : '') . "
                    FROM `$tl` WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", [any_actual(), (string)($_GET['k'] ?? '')]);
            // Preus de la tarifa ACTUAL del client (no els de l'albarà copiat), amb l'IVA i el dte d'ara
            require_once __DIR__ . '/inc/albara.php';
            $cli = (int)($_GET['cli'] ?? 0); $preusDoc = ($_GET['preus'] ?? '') === 'com';
            foreach ($r as &$l) {
                if (!(int)$l['art']) continue;
                $a = alb_preu_article((int)$l['art'], $cli);
                if ($a && !$preusDoc) { $l['pre'] = $a['pre']; $l['iva'] = $a['iva']; $l['dto'] = $a['dto']; $l['des'] = $l['des'] ?: $a['des']; }
                if ($a && !(float)($l['en1'] ?? 0) && $a['env']) $l['en1'] = $a['env'];   // 2.460: l'envàs de l'article si la línia no en tenia
                elseif (!$a) $l['noart'] = 1;                                // l'article ja no existeix: la línia surt en vermell
            }
            unset($l);
            json_out(['ok' => 1, 'linies' => $r]);
        case 'factures':   // cerca de factures emeses: número, client o data dd/mm
            $w = "? = ''"; $p = [$q];
            if ($q !== '') { $w = 'CAST(a.alb_num AS CHAR) = ? OR a.alb_clave = ? OR CAST(a.alb_cli AS CHAR) = ? OR c.cli_raz LIKE ?'; $p = [$q, strtoupper($q), $q, $like];
                if (preg_match('~^(\d{1,2})/(\d{1,2})$~', $q, $mm)) { $w .= ' OR a.alb_fec = ?'; $p[] = sprintf('%04d-%02d-%02d', any_actual(), $mm[2], $mm[1]); } }
            $r = q("SELECT a.alb_clave c, CONCAT(a.alb_serie, '-', a.alb_num, ' · ', DATE_FORMAT(a.alb_fec, '%d/%m/%Y'), ' · ', COALESCE(c.cli_raz, CONCAT(a.alb_cli))) r, CONCAT(FORMAT(a.alb_pts, 2, 'de_DE'), ' €') n
                    FROM faccabc a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE a.`any` = ? AND ($w) ORDER BY a.alb_fec DESC, a.alb_num DESC LIMIT 60", array_merge([any_actual()], $p));
            json_out(['ok' => 1, 'files' => $r]);
        case 'preucompra':   // compres: preu del proveïdor (artprov) o el cost de compra de l'article, i l'IVA
            $art = (int)($_GET['art'] ?? 0); $prov = (int)($_GET['prov'] ?? 0);
            $a = q1('SELECT a.art_cod, a.art_des, a.art_pcom, a.art_alm, t.tpci, t.tpcr FROM articles a LEFT JOIN tiva t ON t.g_cod = a.art_iva WHERE a.art_cod = ?', [$art]);
            if (!$a) json_out(['error' => t('Aquest article no existeix.')]);
            // 2.83: la fila del proveïdor (art_num = lin_numc, com FACWIN): la triada; si no se'n diu cap, la primera d'aquest proveïdor
            $num = (int)($_GET['num'] ?? 0);
            $ap = $prov ? q1('SELECT art_num, art_en, art_dto, art_des, art_cenv, art_pvf, art_fec1, art_fec2, art_mu, art_pp FROM artprov WHERE art_cod = ? AND art_prov = ?' . ($num ? ' AND art_num = ?' : '') . ' ORDER BY (art_baj IS NOT NULL AND art_baj <= CURDATE()), art_num LIMIT 1',
                          $num ? [$art, $prov, $num] : [$art, $prov]) : null;
            if ($num && !$ap) json_out(['error' => sprintf(t("L'article %s no té la fila %s d'aquest proveïdor."), $art, $num)]);
            json_out(['ok' => 1, 'des' => (string)(($ap['art_des'] ?? '') ?: $a['art_des']), 'pre' => (float)($ap['art_en'] ?? $a['art_pcom'] ?? 0), 'dto' => (float)($ap['art_dto'] ?? 0),
                      'env' => (float)($ap['art_cenv'] ?? 0), 'iva' => (float)($a['tpci'] ?? 0), 'req' => (float)($a['tpcr'] ?? 0), 'alm' => $a['art_alm'],
                      // 2.376 (l'usuari, com FACWIN): «Càlcul per Caixes» de la fila (el preu és per caixa: import = caixes × preu) i el punt verd de la fila
                      'mu' => !empty($ap['art_mu']) ? 1 : 0, 'pp' => (float)($ap['art_pp'] ?? 0),
                      'num' => $ap ? (int)$ap['art_num'] : null, 'pac' => $ap && (float)$ap['art_pvf'] > 0 ? ['p' => (float)$ap['art_pvf'], 'd' => $ap['art_fec1'], 'a' => $ap['art_fec2']] : null]);
        case 'proveidor':
            $c = q1('SELECT g_des, g_nom, g_dom, g_pob, g_dni, g_te1, g_req, g_mat, g_par FROM proveed WHERE g_cod = ?', [(int)($_GET['c'] ?? 0)]);
            if (!$c) json_out(['error' => t('Aquest proveïdor no existeix.')]);
            // 2.90 (l'usuari): «Factura per Totals» (g_mat) i l'IRPF són condicions del proveïdor → la factura nova ja surt així
            $ir = (float)(q1('SELECT MAX(COALESCE(art_ir, 0)) m FROM artprov WHERE art_prov = ?', [(int)($_GET['c'] ?? 0)])['m'] ?? 0);
            json_out(['ok' => 1, 'raz' => $c['g_des'], 'nom' => $c['g_nom'], 'dom' => trim($c['g_dom'] . ' ' . $c['g_pob']), 'dni' => $c['g_dni'], 'tel' => $c['g_te1'], 'req' => (int)$c['g_req'],
                      'tot' => (int)($c['g_mat'] ?? 0), 'irpf' => $ir, 'cta' => (string)($c['g_par'] ?? '')]);
        case 'prov_nif':   // 2.81 (l'usuari): «Llegir PDF» a Factures Rebudes busca el proveïdor pels NIF que surten a la factura (llista separada per comes)
            $nifs = array_values(array_unique(array_filter(array_map(fn($x) => preg_replace('/^ES/', '', strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $x))), explode(',', (string)($_GET['nifs'] ?? ''))), fn($x) => strlen($x) >= 8)));
            foreach (array_slice($nifs, 0, 20) as $n) {
                $c = q1("SELECT g_cod, g_des FROM proveed WHERE REPLACE(REPLACE(REPLACE(UPPER(COALESCE(g_dni, '')), '-', ''), ' ', ''), '.', '') IN (?, ?) ORDER BY g_cod LIMIT 1", [$n, 'ES' . $n]);
                if ($c) json_out(['ok' => 1, 'c' => (int)$c['g_cod'], 'raz' => $c['g_des'], 'nif' => $n]);
            }
            // 2.374 (l'usuari): si no hi ha NIF que coincideixi, pel NOM del proveïdor (el que ha llegit la IA, p. ex. «DISTERRI, S.A.»)
            $nom = strtoupper(trim(preg_replace('/[^A-Za-z0-9ÀÁÈÉÍÏÒÓÚÜÇÑàáèéíïòóúüçñ ]+/u', ' ', (string)($_GET['nom'] ?? ''))));
            $par = array_values(array_filter(explode(' ', $nom), fn($w) => mb_strlen($w) >= 4 && !in_array($w, ['DISTRIBUCIONES', 'DISTRIBUCIO', 'DISTRIBUCION', 'COMERCIAL', 'HERMANOS', 'GERMANS'], true)));
            if ($par) {
                $c = q1("SELECT g_cod, g_des FROM proveed WHERE UPPER(g_des) LIKE ? OR UPPER(g_nom) LIKE ? ORDER BY g_cod LIMIT 1", ['%' . $par[0] . '%', '%' . $par[0] . '%']);
                if ($c) json_out(['ok' => 1, 'c' => (int)$c['g_cod'], 'raz' => $c['g_des'], 'nif' => '', 'pernom' => 1]);
            }
            json_out(['ok' => 1, 'c' => 0]);
        case 'pdf_arts':   // 2.81: articles del proveïdor (artprov) per reconèixer les línies del PDF: descripció del proveïdor i de l'article, preu i IVA
            // 2.83: una entrada per FILA del proveïdor (article/fila), amb el codi del proveïdor (Codi Article Fabricant, art_cfab) i el preu pactat
            $r = q("SELECT a.art_cod c, p.art_num n, COALESCE(p.art_cfab, '') cf, COALESCE(p.art_des, '') dp, a.art_des da, COALESCE(a.art_bar, '') bar, COALESCE(p.art_en, a.art_pcom, 0) + 0 pre, COALESCE(t.tpci, 0) + 0 iva,
                           p.art_pvf + 0 pac, p.art_fec1 pacd, p.art_fec2 paca, IF(COALESCE(p.art_mu, 0) <> 0, 1, 0) mu, COALESCE(p.art_cenv, 0) + 0 cenv
                    FROM artprov p JOIN articles a ON a.art_cod = p.art_cod LEFT JOIN tiva t ON t.g_cod = a.art_iva
                    WHERE (p.art_prov = ? OR p.art_pob = ?) AND (p.art_baj IS NULL OR p.art_baj > CURDATE()) LIMIT 3000", [(int)($_GET['prov'] ?? 0), (int)($_GET['prov'] ?? 0)]);   // 2.374 (l'usuari): també les files amb aquest proveïdor com a «Fabricant»
            // 2.83: el que s'ha après d'aquest proveïdor (concepte del PDF → article) i les línies de la seva última factura (mateix import → mateix article)
            require_once __DIR__ . '/inc/pdf.php';
            $pv = (int)($_GET['prov'] ?? 0); $apres = []; $ultima = [];
            try { pdf_apres_taula();
                $apres = q("SELECT p.clau, p.art, p.num, COALESCE(NULLIF(p.des, ''), a.art_des) des, COALESCE(t.tpci, 0) + 0 iva FROM pdf_apres p JOIN articles a ON a.art_cod = p.art
                            LEFT JOIN tiva t ON t.g_cod = a.art_iva WHERE p.prov = ?", [$pv]);
            } catch (Throwable $e) { error_log('erpweb pdf_arts apres: ' . $e->getMessage()); }
            $uf = q1("SELECT `any`, alb_clave FROM facmc WHERE alb_cli = ? ORDER BY alb_fec DESC, alb_num DESC LIMIT 1", [$pv]);
            if ($uf) $ultima = q("SELECT lin_art art, lin_numc numc, lin_des des, lin_can + 0 can, lin_pre + 0 pre, lin_imp + 0 imp, lin_iva + 0 iva FROM facml WHERE `any` = ? AND lin_clave = ? AND lin_art IS NOT NULL ORDER BY lin_num",
                                 [$uf['any'], $uf['alb_clave']]);
            json_out(['ok' => 1, 'arts' => $r, 'apres' => $apres, 'ultima' => $ultima]);
        case 'compres':   // cerca de documents de compra (t = alb / com / fac)
            $tc = ['alb' => 'albmc', 'com' => 'albmped', 'fac' => 'facmc'][$_GET['t'] ?? 'alb'] ?? 'albmc';
            $w = "? = ''"; $p = [$q];
            if ($q !== '') { $w = 'CAST(a.alb_num AS CHAR) = ? OR a.alb_clave = ? OR a.alb_veh = ? OR CAST(a.alb_cli AS CHAR) = ? OR v.g_des LIKE ?'; $p = [$q, strtoupper($q), $q, $q, $like]; }
            // (l'usuari, 2.21) la lupa només ensenya els documents de la SÈRIE de la pantalla (si és F, només els de F)
            $sS = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['s'] ?? ''))); if ($sS !== '') { $w = "($w) AND a.alb_serie = ?"; $p[] = $sS; }
            $r = q("SELECT a.alb_clave c, CONCAT(a.alb_serie, '-', a.alb_num, ' · ', DATE_FORMAT(a.alb_fec, '%d/%m/%Y'), ' · ', COALESCE(v.g_des, CONCAT(a.alb_cli))) r, CONCAT(COALESCE(a.alb_veh, ''), ' · ', FORMAT(COALESCE(a.alb_pts, 0), 2, 'de_DE'), ' €') n
                    FROM `$tc` a LEFT JOIN proveed v ON v.g_cod = a.alb_cli WHERE a.`any` = ? AND ($w) ORDER BY a.alb_fec DESC, a.alb_num DESC LIMIT 60", array_merge([any_actual()], $p));
            json_out(['ok' => 1, 'files' => $r]);
        case 'comandes_pend':   // albarà de compra: comandes del proveïdor encara no passades a albarà (alb_fact buit), com FACWIN (AlbCop)
            $r = q("SELECT a.alb_clave c, CONCAT(a.alb_serie, '-', a.alb_num, ' · ', DATE_FORMAT(a.alb_fec, '%d/%m/%Y'), IF(COALESCE(a.alb_ref, '') <> '', CONCAT(' · ', a.alb_ref), '')) r,
                           CONCAT(FORMAT(COALESCE(a.alb_pts, 0), 2, 'de_DE'), ' € · ', (SELECT COUNT(*) FROM albmlp l WHERE l.`any` = a.`any` AND l.lin_clave = a.alb_clave), ' lín.') n
                    FROM albmped a WHERE a.`any` = ? AND a.alb_cli = ? AND COALESCE(a.alb_fact, '') = '' ORDER BY a.alb_fec, a.alb_serie, a.alb_num LIMIT 100",
                   [any_actual(), (int)($_GET['prov'] ?? 0)]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'albarans_pend':   // 2.650 (l'usuari: «en facturas tendría que buscar primero en albaranes»): albarans de compra del proveïdor encara sense factura
            $r = q("SELECT a.alb_clave c, CONCAT(a.alb_serie, '-', a.alb_num, ' · ', DATE_FORMAT(a.alb_fec, '%d/%m/%Y'), IF(COALESCE(a.alb_veh, '') <> '', CONCAT(' · ', a.alb_veh), '')) r,
                           CONCAT(FORMAT(COALESCE(a.alb_pts, 0), 2, 'de_DE'), ' € · ', (SELECT COUNT(*) FROM albml l WHERE l.`any` = a.`any` AND l.lin_clave = a.alb_clave), ' lín.') n,
                           COALESCE(a.alb_veh, '') veh, COALESCE(a.alb_pts, 0) pts
                    FROM albmc a WHERE a.`any` = ? AND a.alb_cli = ? AND COALESCE(a.alb_fact, '') = '' AND COALESCE(a.alb_serie, '') <> ? ORDER BY a.alb_fec, a.alb_serie, a.alb_num LIMIT 200",
                   [any_actual(), (int)($_GET['prov'] ?? 0), 'F']);   // fora la sèrie F (proveïdors d'obrador, sense factures)
            json_out(['ok' => 1, 'files' => $r]);
        case 'compres_prov':    // documents anteriors del mateix proveïdor (t = alb / com), per copiar-ne les línies
            [$tc, $tl] = ['alb' => ['albmc', 'albml'], 'com' => ['albmped', 'albmlp'], 'fac' => ['facmc', 'facml']][$_GET['t'] ?? 'com'] ?? ['albmped', 'albmlp'];
            $r = q("SELECT a.alb_clave c, CONCAT(a.alb_serie, '-', a.alb_num, ' · ', DATE_FORMAT(a.alb_fec, '%d/%m/%Y'), IF(COALESCE(a.alb_ref, '') <> '', CONCAT(' · ', a.alb_ref), '')) r,
                           CONCAT(FORMAT(COALESCE(a.alb_pts, 0), 2, 'de_DE'), ' € · ', (SELECT COUNT(*) FROM `$tl` l WHERE l.`any` = a.`any` AND l.lin_clave = a.alb_clave), ' lín.') n,
                           a.alb_serie s, a.alb_num nu, a.alb_fec f, a.alb_pts t, a.alb_ref rf, a.alb_cli cl
                    FROM `$tc` a WHERE a.`any` = ? AND a.alb_cli = ? AND a.alb_clave <> ? ORDER BY a.alb_fec DESC, a.alb_num DESC LIMIT 40",
                   [any_actual(), (int)($_GET['prov'] ?? 0), (string)($_GET['no'] ?? '')]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'docs':            // 2.878 (l'usuari: «en albaranes de compra, venta y facturas, cuando hacemos F2, que se vean cabeceras y líneas»): cerca de documents
                                //       amb les columnes de la finestra erpTriaDoc. doc = alb/com/fac (vendes) o calb/ccom/cfac (compres); q = text; cli = només aquest client/proveïdor
            $dd = (string)($_GET['doc'] ?? 'alb');
            $T = ['alb' => ['albcab', 0], 'com' => ['comcab', 0], 'fac' => ['faccabc', 0], 'calb' => ['albmc', 1], 'ccom' => ['albmped', 1], 'cfac' => ['facmc', 1]][$dd] ?? ['albcab', 0];
            [$tc, $esC] = $T;
            $join = $esC ? 'LEFT JOIN proveed v ON v.g_cod = a.alb_cli' : 'LEFT JOIN clients v ON v.cli_cod = a.alb_cli'; $nomC = $esC ? 'v.g_des' : 'v.cli_raz';
            $w = ['a.`any` = ?']; $p = [any_actual()];
            if ($q !== '') {
                $o = 'CAST(a.alb_num AS CHAR) = ? OR CONCAT(a.alb_serie, a.alb_num) = ? OR a.alb_clave = ? OR CAST(a.alb_cli AS CHAR) = ? OR ' . $nomC . ' LIKE ? OR a.alb_ref LIKE ?';
                $pp = [$q, strtoupper($q), strtoupper($q), $q, $like, $like];
                if (preg_match('~^(\d{1,2})/(\d{1,2})$~', $q, $mm)) { $o .= ' OR a.alb_fec = ?'; $pp[] = sprintf('%04d-%02d-%02d', any_actual(), $mm[2], $mm[1]); }
                $w[] = "($o)"; $p = array_merge($p, $pp);
            }
            if ((int)($_GET['cli'] ?? 0)) { $w[] = 'a.alb_cli = ?'; $p[] = (int)$_GET['cli']; }
            if (($_GET['no'] ?? '') !== '') { $w[] = 'a.alb_clave <> ?'; $p[] = (string)$_GET['no']; }
            if (!veu_serie()) { $w[] = 'UPPER(a.alb_serie) <> ?'; $p[] = SERIE_PRIVADA; }
            $r = [];
            foreach (q("SELECT a.*, $nomC cn FROM `$tc` a $join WHERE " . implode(' AND ', $w) . ' ORDER BY a.alb_fec DESC, a.alb_num DESC LIMIT 300', $p) as $x)
                $r[] = ['c' => $x['alb_clave'], 's' => $x['alb_serie'], 'nu' => $x['alb_num'], 'v' => $x['alb_via'] ?? '', 'f' => $x['alb_fec'], 't' => $x['alb_pts'], 'rf' => $x['alb_ref'] ?? '', 'cl' => $x['alb_cli'], 'cn' => $x['cn']];
            json_out(['ok' => 1, 'files' => $r]);
        case 'doc_linies':      // 2.878: línies d'un document per a la finestra erpTriaDoc (els preus del document)
            $dd = (string)($_GET['doc'] ?? 'alb'); $k = (string)($_GET['k'] ?? '');
            if ($dd === 'fac') { require_once __DIR__ . '/inc/factura.php'; $ls = fac_linies(any_actual(), $k); }
            else {
                $tl = ['alb' => 'alblin', 'com' => 'comlin', 'calb' => 'albml', 'ccom' => 'albmlp', 'cfac' => 'facml'][$dd] ?? 'alblin';
                $ls = q("SELECT * FROM `$tl` WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", [any_actual(), $k]);
            }
            $r = array_map(fn($l) => ['art' => (string)($l['lin_art'] ?? '') . (!empty($l['lin_numc']) ? '/' . $l['lin_numc'] : ''), 'des' => $l['lin_des'] ?? '', 'can' => $l['lin_can'] ?? 0, 'dev' => $l['lin_dev'] ?? 0,
                                      'pre' => $l['lin_pre'] ?? 0, 'dto' => $l['lin_dto'] ?? 0, 'iva' => $l['lin_iva'] ?? null, 'tot' => $l['lin_imp'] ?? null], $ls);
            json_out(['ok' => 1, 'linies' => $r]);
        case 'compres_tots':    // 2.875 (l'usuari: «en albaranes de compra también ha de estar modificar albarán»): els últims documents de tots els proveïdors
            $tc = ['alb' => 'albmc', 'com' => 'albmped', 'fac' => 'facmc'][$_GET['t'] ?? 'alb'] ?? 'albmc';
            $r = q("SELECT a.alb_clave c, a.alb_serie s, a.alb_num nu, a.alb_fec f, a.alb_pts t, a.alb_ref rf, a.alb_cli cl, v.g_des cn
                    FROM `$tc` a LEFT JOIN proveed v ON v.g_cod = a.alb_cli WHERE a.`any` = ? ORDER BY a.alb_fec DESC, a.alb_num DESC LIMIT 400", [any_actual()]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'compra_linies':   // línies d'un document de compra (t = alb / com) per copiar-les o passar-les a l'albarà, amb el dte general
            [$tc, $tl] = ['alb' => ['albmc', 'albml'], 'com' => ['albmped', 'albmlp'], 'fac' => ['facmc', 'facml']][$_GET['t'] ?? 'com'] ?? ['albmped', 'albmlp'];
            $k = (string)($_GET['k'] ?? '');
            $c = q1("SELECT alb_dto FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [any_actual(), $k]);
            if (!$c) json_out(['error' => t('Aquest document no existeix.')]);
            $r = q("SELECT lin_art art, lin_numc numc, lin_des des, lin_uni uni, lin_env env, lin_can can, lin_pre pre, lin_dto dto, lin_pv pv, lin_iva iva, lin_alm alm, lin_ten ten,
                           (SELECT IF(COALESCE(p.art_mu, 0) <> 0, 1, 0) FROM artprov p WHERE p.art_cod = lin_art AND p.art_num = lin_numc LIMIT 1) mu   -- 2.376: preu per caixa
                    FROM `$tl` WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", [any_actual(), $k]);
            json_out(['ok' => 1, 'dto' => (float)$c['alb_dto'], 'linies' => $r]);
        case 'artprov':         // lupa d'articles DEL PROVEÏDOR (artprov): una fila per cada fila del proveïdor (article/fila, com FACWIN: 706501/12)
            // 2.83 (l'usuari): cada fila és un concepte del proveïdor (línia de telèfon, sac de farina...) amb la seva descripció, preu i subcompta
            $r = q("SELECT CONCAT(a.art_cod, '/', p.art_num) c, COALESCE(NULLIF(p.art_des, ''), a.art_des) r,
                           CONCAT_WS(' · ', CONCAT(a.art_cod, '/', p.art_num), IF(COALESCE(p.art_cfab, '') <> '', CONCAT('" . t('Codi prov.') . " ', p.art_cfab), NULL),
                                     IF(COALESCE(p.art_cenv, 0) > 0, CONCAT('" . t('Env.') . " ', 0 + p.art_cenv), NULL), " . art_caixa_sql('a.') . ", CONCAT(FORMAT(COALESCE(p.art_en, a.art_pcom, 0), 3, 'de_DE'), ' €')) n
                    FROM artprov p JOIN articles a ON a.art_cod = p.art_cod
                    WHERE (p.art_prov = ? OR p.art_pob = ?) AND (p.art_baj IS NULL OR p.art_baj > CURDATE())   -- 2.374: també amb el proveïdor com a «Fabricant»
                      AND (? = '' OR CAST(a.art_cod AS CHAR) = ? OR a.art_des LIKE ? OR p.art_des LIKE ? OR a.art_bar LIKE ? OR p.art_cfab = ?)
                    ORDER BY r LIMIT 300", [(int)($_GET['prov'] ?? 0), (int)($_GET['prov'] ?? 0), $q, $q, $like, $like, $like, $q]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'artclient':       // lupa d'articles DEL CLIENT: el que ha comprat aquest exercici (els més comprats primer)
            $r = q("SELECT a.art_cod c, a.art_des r, CONCAT_WS(' · ', " . art_caixa_sql('a.') . ", CONCAT(COUNT(*), ' " . t('cops') . "'), CONCAT('" . t('últim') . " ', DATE_FORMAT(MAX(l.lin_fec), '%d/%m'))) n
                    FROM alblin l JOIN articles a ON a.art_cod = l.lin_art
                    WHERE l.`any` = ? AND l.lin_cli = ? AND (? = '' OR CAST(a.art_cod AS CHAR) = ? OR a.art_des LIKE ? OR a.art_bar LIKE ?)
                    GROUP BY a.art_cod, a.art_des, a.art_uc, a.art_pc ORDER BY COUNT(*) DESC, a.art_des LIMIT 200", [any_actual(), (int)($_GET['cli'] ?? 0), $q, $q, $like, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'factures_cli':    // factures anteriors d'un client (per copiar-ne les línies)
            $r = q("SELECT a.alb_clave c, CONCAT(a.alb_serie, '-', a.alb_num, ' · ', DATE_FORMAT(a.alb_fec, '%d/%m/%Y'), IF(COALESCE(a.alb_ref, '') <> '', CONCAT(' · ', a.alb_ref), '')) r, CONCAT(FORMAT(COALESCE(a.alb_pts, 0), 2, 'de_DE'), ' €') n
                    FROM faccabc a WHERE a.`any` = ? AND a.alb_cli = ? AND a.alb_clave <> ? ORDER BY a.alb_fec DESC, a.alb_num DESC LIMIT 40",
                   [any_actual(), (int)($_GET['c'] ?? 0), (string)($_GET['no'] ?? '')]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'factura_linies':  // línies d'una factura (dels albarans i fetes a mà) per copiar-les
            require_once __DIR__ . '/inc/factura.php';
            $r = array_map(fn($l) => ['art' => $l['lin_art'], 'des' => $l['lin_des'], 'can' => (float)$l['lin_can'] - (float)($l['lin_dev'] ?? 0), 'pre' => $l['lin_pre'], 'iva' => $l['lin_iva'], 'dto' => $l['lin_dto']],
                           fac_linies(any_actual(), (string)($_GET['k'] ?? '')));
            json_out(['ok' => 1, 'linies' => $r]);
        case 'artcompra':       // lupa de TOTS els articles, amb els proveïdors que els serveixen (per comprar-ne d'altres proveïdors)
            $r = q("SELECT a.art_cod c, a.art_des r,
                           CONCAT_WS(' · ', " . art_caixa_sql('a.') . ", (SELECT GROUP_CONCAT(DISTINCT v.g_des ORDER BY p.art_num SEPARATOR ', ') FROM artprov p JOIN proveed v ON v.g_cod = p.art_prov WHERE p.art_cod = a.art_cod)) n
                    FROM articles a WHERE (? = '' OR CAST(a.art_cod AS CHAR) = ? OR a.art_des LIKE ? OR a.art_bar LIKE ?
                           OR EXISTS (SELECT 1 FROM artprov p2 WHERE p2.art_cod = a.art_cod AND (p2.art_des LIKE ? OR p2.art_cfab = ?)))   -- 2.374: també pel nom i el codi del proveïdor
                      AND COALESCE(a.art_tipc, 0) = 1   -- només articles de compra (21/11/2026)
                    ORDER BY a.art_des LIMIT 100", [$q, $q, $like, $like, $like, $q]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'formules':   // cerca de fórmules: codi o nom
            $r = q("SELECT TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST(f.for_cod AS CHAR))) c, f.for_des r, g.g_des n FROM forcab f LEFT JOIN gform g ON g.g_cod = f.for_ob
                    WHERE ? = '' OR CAST(FLOOR(f.for_cod) AS CHAR) = ? OR f.for_des LIKE ? ORDER BY f.for_cod LIMIT 200", [$q, $q, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'formula_num':
            json_out(['ok' => 1, 'existeix' => (bool)q1('SELECT 1 x FROM forcab WHERE for_cod = ?', [round((float)($_GET['c'] ?? 0), 2)])]);
        case 'formart':    // fórmula: article (preu de compra o de fabricació, mesura)
            require_once __DIR__ . '/inc/formula.php';
            $a = for_article((int)($_GET['c'] ?? 0)); if (!$a) json_out(['error' => t('Aquest article no existeix.')]);
            json_out(['ok' => 1] + $a);
        case 'despesa':    // fórmula: despesa (fordes)
            require_once __DIR__ . '/inc/formula.php';
            $a = for_despesa((int)($_GET['c'] ?? 0)); if (!$a) json_out(['error' => t('Aquesta despesa no existeix.')]);
            json_out(['ok' => 1] + $a);
        case 'despeses':   // cerca de despeses de fórmula
            $r = q("SELECT art_cod c, art_des r, CONCAT(COALESCE(CONCAT(pvc), ''), IF(dto IS NULL, '', CONCAT(' ', dto, '%'))) n FROM fordes WHERE ? = '' OR CAST(art_cod AS CHAR) = ? OR art_des LIKE ? ORDER BY art_cod LIMIT 100", [$q, $q, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'botigues':   // fitxa Botigues (t49ten): codi o nom
            $r = q("SELECT em_cod c, em_nom r, em_pob n FROM t49ten WHERE ? = '' OR CAST(em_cod AS CHAR) = ? OR em_nom LIKE ? OR em_pob LIKE ? ORDER BY em_cod LIMIT 60", [$q, $q, $like, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'treballadors':
            $r = q("SELECT g_cod c, g_des r, g_cat n FROM trabajo WHERE ? = '' OR CAST(g_cod AS CHAR) = ? OR g_des LIKE ? OR g_des1 LIKE ? ORDER BY (g_baja IS NOT NULL), g_des LIMIT 60", [$q, $q, $like, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'subctes':   // cerca de subcomptes (apunts): codi o nom
            $r = q("SELECT g_cod c, g_des r, g_dni n FROM subcta WHERE `any` = ? AND (? = '' OR g_cod LIKE ? OR g_des LIKE ? OR g_dni LIKE ?) ORDER BY g_cod LIMIT 60",
                   [any_actual(), $q, $q . '%', $like, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'subcta':    // apunts: nom i saldo d'una subcompta a l'exercici
            $c = q1('SELECT g_cod, g_des FROM subcta WHERE `any` = ? AND g_cod = ?', [any_actual(), (string)($_GET['c'] ?? '')]);
            if (!$c) json_out(['error' => t('Aquesta subcompta no existeix.')]);
            // 1.65: &s=A|B (Entrada d'Apunts): el saldo de la subcompta en aquella sèrie, com els saldos de FACWIN (G_CLAVE = sèrie + subcompta)
            $sS = isset($_GET['s']) ? ((($_GET['s'] ?? '') === 'B' && veu_serie()) ? 'B' : 'A') : null;
            $s = q1('SELECT COALESCE(SUM(lin_deb), 0) d, COALESCE(SUM(lin_hab), 0) h FROM diario WHERE `any` = ? AND lin_cta = ?' . ($sS ? ' AND lin_ser = ?' : ''), array_merge([any_actual(), $c['g_cod']], $sS ? [$sS] : []));
            json_out(['ok' => 1, 'des' => $c['g_des'], 'deb' => (float)$s['d'], 'hab' => (float)$s['h']]);
        case 'conceptes': case 'centres': case 'projectes': case 'deparcont': case 'seccions':   // 2.513: fitxes de comptabilitat (codi i nom)
            $tbC = ['conceptes' => 'gconce', 'centres' => 'gcentro', 'projectes' => 'gproye', 'deparcont' => 'gdepar', 'seccions' => 'gseccio'][(string)$_GET['f']];
            $r = q("SELECT g_cod c, g_des r FROM `$tbC` WHERE ? = '' OR CAST(g_cod AS CHAR) = ? OR g_des LIKE ? ORDER BY g_cod LIMIT 200", [$q, $q, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'apunt_num':   // 1.65: &s=B, sèrie B (només amb el permís de veure sèries)
            $sA = (($_GET['s'] ?? '') === 'B' && veu_serie()) ? 'B' : 'A';
            $r = q1("SELECT lin_clave k FROM diario WHERE `any` = ? AND lin_ser = ? AND lin_doc = ? LIMIT 1", [any_actual(), $sA, (int)($_GET['n'] ?? 0)]);
            json_out(['ok' => 1, 'k' => $r ? (int)$_GET['n'] : null]);
        case 'apunts':    // cerca d'apunts: número, subcompta o concepte · 1.65: &s=B, sèrie B
            $sA = (($_GET['s'] ?? '') === 'B' && veu_serie()) ? 'B' : 'A';
            $r = q("SELECT lin_doc c, CONCAT(DATE_FORMAT(MIN(lin_fec), '%d/%m/%Y'), ' · ', MIN(lin_des)) r, CONCAT(FORMAT(SUM(lin_deb), 2, 'de_DE'), ' €') n
                    FROM diario WHERE `any` = ? AND lin_ser = ? AND (? = '' OR CAST(lin_doc AS CHAR) = ? OR lin_cta LIKE ? OR lin_des LIKE ?)
                    GROUP BY lin_doc ORDER BY lin_doc DESC LIMIT 5000", [any_actual(), $sA, $q, $q, $q . '%', $like]);   // 2.116 (l'usuari: «solo llega al 250»): abans 60 (del 309 al 250); ara tots els de l'any
            json_out(['ok' => 1, 'files' => $r]);
        case 'predes':    // predefinits (plantilles d'assentament)
            $r = q("SELECT g_cod c, g_des r FROM prede WHERE ? = '' OR CAST(g_cod AS CHAR) = ? OR g_des LIKE ? ORDER BY g_cod LIMIT 80", [$q, $q, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'prede':     // línies d'un predefinit, amb el % d'IVA
            $p = q1('SELECT g_cod, g_des FROM prede WHERE g_cod = ?', [(int)($_GET['c'] ?? 0)]);
            if (!$p) json_out(['error' => t('Aquest predefinit no existeix.')]);
            $ls = q('SELECT p.lin_ser dh, p.lin_cta cta, p.lin_des des, p.lin_par par, p.lin_for fo, p.lin_cen cen, p.lin_pro pro, p.lin_dep dep, p.lin_sec sec,
                            p.lin_serf serf, p.lin_tras tras, t.tpci iva FROM predelin p LEFT JOIN tiva t ON t.g_cod = p.lin_iva WHERE p.lin_clave = ? ORDER BY p.lin_num', [(string)$p['g_cod']]);
            json_out(['ok' => 1, 'des' => $p['g_des'], 'linies' => $ls]);
        case 'albarans':   // cerca d'albarans de l'exercici: número, client (codi o nom) o data dd/mm
            $w = "? = ''"; $p = [$q];
            if ($q !== '') {
                $w = 'CAST(a.alb_num AS CHAR) = ? OR CONCAT(a.alb_serie, a.alb_num) = ? OR CAST(a.alb_cli AS CHAR) = ? OR c.cli_raz LIKE ? OR c.cli_nom LIKE ?';
                $p = [$q, strtoupper($q), $q, $like, $like];
                if (preg_match('~^(\d{1,2})/(\d{1,2})$~', $q, $mm)) { $w .= ' OR a.alb_fec = ?'; $p[] = sprintf('%04d-%02d-%02d', any_actual(), $mm[2], $mm[1]); }
            }
            $com = ($_GET['d'] ?? '') === 'com';   // 1.60: comandes de venda (comcab; alb_fact = l'albarà on s'ha passat)
            $r = q("SELECT a.alb_clave c, CONCAT(a.alb_serie, '-', a.alb_num, ' · ', DATE_FORMAT(a.alb_fec, '%d/%m/%Y'), ' · ', COALESCE(c.cli_raz, CONCAT(a.alb_cli))) r,
                           CONCAT(FORMAT(a.alb_pts, 2, 'de_DE'), ' €', IF(a.alb_fact IS NULL OR a.alb_fact = '', '', CONCAT(' · ', ?, ' ', a.alb_fact))) n
                    FROM `" . ($com ? 'comcab' : 'albcab') . "` a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE a.`any` = ? AND ($w) ORDER BY a.alb_fec DESC, a.alb_num DESC LIMIT 60",
                   array_merge([$com ? 'Alb.' : 'Fra.', any_actual()], $p));
            json_out(['ok' => 1, 'files' => $r]);
        case 'articles':
            // a la línia: la caixa (unitats i pes) i el codi de barres
            // &venda=1: només els articles de venda (fitxa: Article de Venda), p. ex. a les factures emeses (21/11/2026)
            $r = q("SELECT art_cod c, art_des r, CONCAT_WS(' · ', " . art_caixa_sql() . ", NULLIF(art_bar, '')) n FROM articles
                    WHERE (? = '' OR CAST(art_cod AS CHAR) = ? OR art_des LIKE ? OR art_bar LIKE ?)" . (!empty($_GET['venda']) ? ' AND COALESCE(art_tip, 0) = 1' : '') . "
                    ORDER BY art_des LIMIT 60", [$q, $q, $like, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'preu':      // albarà: descripció, preu de la tarifa del client, IVA i dte d'un article
            require_once __DIR__ . '/inc/albara.php';
            $a = alb_preu_article((int)($_GET['art'] ?? 0), (int)($_GET['cli'] ?? 0));
            if (!$a) json_out(['error' => t('Aquest article no existeix.')]);
            json_out(['ok' => 1] + $a);
        case 'client':    // albarà: dades del client
            $c = q1('SELECT cli_raz, cli_nom, cli_dom, cli_dni, cli_te1, cli_baj FROM clients WHERE cli_cod = ?', [(int)($_GET['c'] ?? 0)]);
            if (!$c) json_out(['error' => t('Aquest client no existeix.')]);
            json_out(['ok' => 1, 'raz' => $c['cli_raz'], 'nom' => $c['cli_nom'], 'dom' => $c['cli_dom'], 'dni' => $c['cli_dni'], 'tel' => $c['cli_te1'],
                      'baixa' => $c['cli_baj']]);
    }
    json_out(['error' => 'Consulta desconeguda.'], 400);
} catch (Throwable $e) { error_log('erpweb api: ' . $e->getMessage()); json_out(['error' => motivo_bd($e)], 500); }
