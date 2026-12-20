<?php
// Fitxes generals del TPV (1.47, com FACWIN General > Grups Generals Caixa; s'hi obre des de Botigues > Utilitats):
//   ?t=gcai  Grup Caixa       (T32CAI: codi, nom, IVA)            → t32cai de cada botiga + cen_t32cai (el que fa servir l'Oficina als articles)
//   ?t=tex   Textes            (T43TEX: pantalla, posició, codi, descripció, prov. Facwin)  → t43tex de cada botiga
//   ?t=texn  Textes Encàrrecs  (T43TEXN: codi, nom)                → t43texn de cada botiga (botons de text dels encàrrecs a la caixa)
//   ?t=torn  Torn              (T49TURNO: codi, nom, hora inicial, hora final) → t49turno de cada botiga + cen_t49turno (la caixa tria el torn per l'hora)
// Com Tipus Moviments: una llista general; en desar, cada fila queda igual a TOTES les botigues. Última fila = alta (codi buit = el següent).
// 1.48 (l'usuari: «que es pugui modificar i, si està funcionant, no es pugui esborrar; que demani de passar-ho tot a un altre grup»):
//   - el CODI es pot canviar: tot el que el feia servir (articles, tiquets...) passa al codi nou;
//   - ✖ d'una fila EN ÚS no l'esborra si no es tria «Passar a» un altre: llavors primer s'hi passa tot i després s'esborra.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/obrador.php';   // proveed.g_alm (magatzem del proveïdor): ha d'existir per a la fitxa de Magatzems
require_login();
prov_alm_columna();
require_once __DIR__ . '/inc/treballs.php'; require_once __DIR__ . '/inc/entrada.php';
if (in_array($_GET['t'] ?? '', ['prep', 'cond'], true)) { try { ent_fei_cols(); tb_taules(); } catch (Throwable $e) { error_log('erpweb fitxes_tpv prep: ' . $e->getMessage()); } }   // 2.609
$ivas = []; try { foreach (q('SELECT g_cod, tpci FROM tiva ORDER BY g_cod') as $r) $ivas[(int)$r['g_cod']] = rtrim(rtrim(number_format((float)$r['tpci'], 2, ',', ''), '0'), ',') . ' %'; } catch (Throwable $e) {}
// camp => [tipus, etiqueta, mida]   tipus: n (número), t (text), h (hora), s (desplegable) · usos: [taula, columna, què és] que fan servir el codi
// 1.49 (l'usuari): també les fitxes de General > Grups Generals de FACWIN (codi i nom; taules de l'Oficina, no de cada botiga: 'bot' => false)
const FG = ['cen' => null, 'clau' => ['g_cod'], 'auto' => 'g_cod', 'bot' => false, 'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 25]]];
const FT = [
    'tar'   => FG + ['titol' => 'Nom Tarifa', 'taula' => 'artnomt', 'ic' => '🏷️', 'grup' => 'gen', 'fixa' => true, 'bloc' => true,   // 1.50 (l'usuari): el número no es pot canviar · 1.51: si està ACTIVA (en ús), no es pot tocar res
                     'usos' => [['clients', 'cli_tar', 'clients (tarifa)'], ['clients', 'cli_esp', 'clients (tarifa especial)'], ['artpreu', 'art_tar', 'preus d\'articles'], ['t49tar', 'g_cod', 'tarifes de botigues']]],
    'gart'  => FG + ['titol' => 'Grup Article', 'taula' => 'gart', 'ic' => '📦', 'grup' => 'gen',
                     'usos' => [['articles', 'art_gru', 'articles'], ['alblin', 'lin_gru1', 'línies d\'albarans'], ['faclin', 'lin_gru1', 'línies de factures']]],
    'gfact' => FG + ['titol' => 'Grup Facturació', 'taula' => 'gfact', 'ic' => '🧾', 'grup' => 'gen', 'usos' => [['clients', 'cli_gru', 'clients']]],
    'gprod' => FG + ['titol' => 'Grup Producció', 'taula' => 'gprod', 'ic' => '🥖', 'grup' => 'gen', 'usos' => [['articles', 'art_prod', 'articles']]],
    'gfcli' => FG + ['titol' => 'Grup Factura Client', 'taula' => 'gcliven', 'ic' => '📑', 'grup' => 'gen', 'usos' => [['clients', 'cli_ven', 'clients']]],
    'ruta'  => FG + ['titol' => 'Ruta', 'taula' => 'gruta', 'ic' => '🚚', 'grup' => 'tra', 'usos' => [['clients', 'cli_rut', 'clients']]],   // 2.94: apartat Transports
    'gcli'  => FG + ['titol' => 'Grup Client', 'taula' => 'gclien', 'ic' => '👥', 'grup' => 'gen', 'usos' => [['clients', 'cli_gcli', 'clients']]],
    'gfab'  => FG + ['titol' => 'Centre Fabricació', 'taula' => 'gfab', 'ic' => '🏭', 'grup' => 'cap',   // 2.94: apartat Transports · 2.365 (l'usuari: «els centres de fabricació a grups generals es pot anular»): fora de l'índex (ara hi ha els Departaments de l'obrador)
                     'usos' => [['articles', 'art_cfab', 'articles'], ['alblin', 'lin_cfab', 'línies d\'albarans'], ['terminal', 'em_fab', 'terminals']]],
    'gtipo' => FG + ['titol' => 'Tipus Article', 'taula' => 'gtipo', 'ic' => '🔖', 'grup' => 'gen', 'usos' => [['articles', 'art_mod', 'articles'], ['alblin', 'lin_mod', 'línies d\'albarans']]],
    // 1.92 (l'usuari, 24/11/2026): fitxa de MAGATZEMS (com FACWIN Galm); cada proveïdor treballa amb un (proveed.g_alm)
    'galm'  => ['titol' => 'Magatzem', 'taula' => 'almacen', 'ic' => '🏬', 'grup' => 'gen', 'cen' => null, 'clau' => ['g_cod'], 'auto' => 'g_cod', 'bot' => false,
                'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 30]],
                'usos' => [['proveed', 'g_alm', 'proveïdors'], ['articles', 'art_alm', 'articles'], ['t49ten', 'em_alm', 'botigues'], ['artst', 'art_alm', 'estoc'],
                           ['albml', 'lin_alm', 'línies d\'albarans de compra'], ['alblin', 'lin_alm', 'línies d\'albarans de venda']]],
    // 2.513 (com FACWIN Comptabilitat › Conceptes i Analítica, Gproy.pas): s'hi entra per conceptes.php i analitica.php ('pag')
    'conce' => ['titol' => 'Conceptes', 'taula' => 'gconce', 'ic' => '💬', 'grup' => 'con', 'cen' => null, 'clau' => ['g_cod'], 'auto' => 'g_cod', 'bot' => false, 'pag' => 'conceptes.php',
                'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 30]], 'usos' => []],
    'acen'  => ['titol' => 'Centre de cost', 'taula' => 'gcentro', 'ic' => '🎯', 'grup' => 'ana', 'cen' => null, 'clau' => ['g_cod'], 'auto' => 'g_cod', 'bot' => false, 'pag' => 'analitica.php',
                'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 25], 'g_pro' => ['f:gproye', 'Projecte', 0], 'g_dep' => ['f:gdepar', 'Departament', 0], 'g_sec' => ['f:gseccio', 'Secció', 0], 'g_por' => ['d', '%', 7]],
                'usos' => [['diario', 'lin_cen', 'línies d\'apunts'], ['predelin', 'lin_cen', 'apunts predefinits'], ['proveed', 'cli_cen', 'proveïdors'], ['clients', 'cli_cen', 'clients'], ['banco', 'cli_cen', 'bancs'], ['artprov', 'art_cen', 'files de proveïdor'], ['artcli', 'art_cen', 'articles de client'], ['facmc', 'alb_cen', 'factures rebudes'], ['facml', 'lin_cen', 'línies de factures rebudes'], ['albmc', 'alb_cen', 'albarans de compra'], ['albml', 'lin_cen', 'línies d\'albarans de compra'], ['albmped', 'alb_cen', 'comandes de compra']]],
    'apro'  => FG + ['titol' => 'Projecte', 'taula' => 'gproye', 'ic' => '📐', 'grup' => 'ana', 'pag' => 'analitica.php', 'usos' => [['gcentro', 'g_pro', 'centres de cost'], ['diario', 'lin_pro', 'línies d\'apunts'], ['predelin', 'lin_pro', 'apunts predefinits']]],
    'adep'  => FG + ['titol' => 'Departament', 'taula' => 'gdepar', 'ic' => '🏢', 'grup' => 'ana', 'pag' => 'analitica.php', 'usos' => [['gcentro', 'g_dep', 'centres de cost'], ['diario', 'lin_dep', 'línies d\'apunts'], ['predelin', 'lin_dep', 'apunts predefinits']]],
    'asec'  => FG + ['titol' => 'Secció', 'taula' => 'gseccio', 'ic' => '📂', 'grup' => 'ana', 'pag' => 'analitica.php', 'usos' => [['gcentro', 'g_sec', 'centres de cost'], ['diario', 'lin_sec', 'línies d\'apunts'], ['predelin', 'lin_sec', 'apunts predefinits']]],
    // 2.514 (l'usuari, foto del menú Formulació de FACWIN): s'hi entra per formula_despeses.php, formula_grups.php i mesures.php · 'nom' = columna del nom si no és g_des
    'fdes'  => ['titol' => 'Despeses Fórmula', 'taula' => 'fordes', 'ic' => '💶', 'grup' => 'for', 'cen' => null, 'clau' => ['art_cod'], 'auto' => 'art_cod', 'nom' => 'art_des', 'bot' => false, 'pag' => 'formula_despeses.php',
                'ajuda' => 'Despesa per temps: posa el Preu i deixa el % buit (cost = preu × hores o minuts). Despesa per %: posa el % i marca a què afecta: a la matèria primera, al temps o a tots dos. Si no es marca res, no suma res.',
                'camps' => ['art_cod' => ['n', 'Codi', 6], 'art_des' => ['t', 'Nom', 40], 'pvc' => ['d', 'Preu', 9], 'dto' => ['d', '%', 7], 'art_base' => ['c', 'Afecta a Matèria primera', 0], 'art_fijo' => ['c', 'Afecta a Temps', 0]],
                'usos' => [['forlin', 'lin_art', 'línies de fórmules', "lin_car = 'G'"]]],
    'gform' => FG + ['titol' => 'Grup fórmula obrador', 'taula' => 'gform', 'ic' => '🥣', 'grup' => 'for', 'pag' => 'formula_grups.php', 'usos' => [['forcab', 'for_ob', 'fórmules']]],
    'gmed'  => ['titol' => 'Mesura', 'taula' => 'gmed', 'ic' => '⚖️', 'grup' => 'for', 'cen' => null, 'clau' => ['g_cod'], 'auto' => 'g_cod', 'bot' => false, 'pag' => 'mesures.php',
                'ajuda' => 'Equivalència = quants quilos (o litres) és una unitat d\'aquesta mesura: grams 0,001; dotzena d\'ous 0,6.',
                'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 12], 'g_med' => ['d', 'Equivalència', 9], 'g_uni' => ['c', 'Per unitats', 0]],
                'usos' => [['articles', 'art_med', 'articles'], ['artprov', 'art_med', 'files de proveïdor'], ['forlin', 'lin_codm', 'línies de fórmules']]],
    'gcai' => ['titol' => 'Grup Caixa', 'ic' => '🧺', 'grup' => 'tpv', 'bot' => true, 'taula' => 't32cai', 'cen' => 'cen_t32cai', 'clau' => ['g_cod'], 'auto' => 'g_cod',
               'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 25], 'g_iva' => ['s', 'I.V.A.', 0]],
               'usos' => [['articles', 'art_tpv', 'articles de l\'Oficina'], ['t11art', 'art_cai', 'articles de les botigues'], ['t21lin', 'tpv_gcai', 'línies de tiquets']]],
    'tex'  => ['titol' => 'Textes', 'ic' => '📝', 'grup' => 'tpv', 'bot' => true, 'taula' => 't43tex', 'cen' => null, 'clau' => ['g_pant', 'g_pos'], 'auto' => 'g_cod',
               'camps' => ['g_pant' => ['n', 'Pantalla', 4], 'g_pos' => ['n', 'Posició', 4], 'g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Descripció', 25], 'g_prov' => ['n', 'Prov. Facwin', 7]], 'usos' => []],
    'texn' => ['titol' => 'Textes Encàrrecs', 'ic' => '📋', 'grup' => 'tpv', 'bot' => true, 'taula' => 't43texn', 'cen' => null, 'clau' => ['g_cod'], 'auto' => 'g_cod',
               'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 35]], 'usos' => []],
    'torn' => ['titol' => 'Torn', 'ic' => '🕘', 'grup' => 'tpv', 'bot' => true, 'taula' => 't49turno', 'cen' => 'cen_t49turno', 'clau' => ['g_cod'], 'auto' => 'g_cod',
               'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 25], 'g_hori' => ['h', 'Hora Inicial', 0], 'g_horf' => ['h', 'Hora Final', 0]],
               'usos' => [['t21cab', 'tpv_tur', 'tiquets'], ['t21lin', 'tpv_tur', 'línies de tiquets'], ['t22pcab', 'tpv_tur', 'tiquets aparcats'], ['t22plin', 'tpv_tur', 'línies aparcades']]],
    // 2.609 (l'usuari: «los sitios que pueden haber en la tienda: cafetería, cocina, almacén o trastienda… dejarlo abierto» · «crear condiciones de los artículos»): inc/treballs.php
    'prep' => FG + ['titol' => 'Llocs de preparació', 'taula' => 'gprep', 'ic' => '🍳', 'grup' => 'tpv',
               'ajuda' => 'On es prepara el que es demana a la Caixa: cafeteria, cuina, magatzem... A la fitxa de l\'article, «Demanar a» diu a quin lloc va; a la del terminal, de quins llocs rep comandes cada aparell.',
               'usos' => [['articles', 'art_prep', 'articles'], ['gcond', 'g_prep', 'condicions'], ['terminal', 'em_fpos', 'terminals', null, 'llista'], ['treball_com', 'pos', 'comandes per fer', "estat IN ('P', 'E') AND creat > NOW() - INTERVAL 16 HOUR"]]],
    'cond' => ['titol' => 'Rètols de cafeteria i cuina', 'taula' => 'gcond', 'ic' => '☕', 'grup' => 'tpv', 'cen' => null, 'clau' => ['g_cod'], 'auto' => 'g_cod', 'bot' => false,
               'ajuda' => 'El que demana el client: amb sucre, sense sucre, poc fet... Surten com a botons a la Caixa en enviar l\'article a preparar. Amb lloc de preparació, només surten per als articles d\'aquell lloc; en blanc, per a tots. A la Caixa també es pot escriure a mà.',
               'camps' => ['g_cod' => ['n', 'Codi', 6], 'g_des' => ['t', 'Nom', 30], 'g_prep' => ['f:gprep', 'Lloc de preparació', 0], 'g_ord' => ['n', 'Ordre', 4]], 'usos' => []],
];
// sense ?t=: ÍNDEX amb les icones (com el submenú de FACWIN General > Grups Generals, i a sota Grups Generals Caixa)
if (!isset(FT[$_GET['t'] ?? ''])) {
    $nomesTpv = ($_GET['g'] ?? '') === 'tpv';   // 1.52 (l'usuari): menú Botigues Caixa > Utilitats Botigues (només les de les botigues)
    $tit = $nomesTpv ? 'Utilitats Botigues' : 'Arxius Generals';   // 2.92 (l'usuari): «Grups Generals» passa a ser «Arxius Generals»
    head($tit);
    finestra($tit, 'eines', [['sortir', 'Sortir', 'href:inici.php']]);
    $ics = function (string $g): string { $o = ''; foreach (FT as $k => $x) if ($x['grup'] === $g) $o .= '<a class="botic" href="fitxes_tpv.php?t=' . $k . '" style="text-decoration:none"><span class="ic" aria-hidden="true">' . $x['ic'] . '</span>' . h(t($x['titol'])) . '</a>'; return $o; };
    if (!$nomesTpv) echo '<h3 style="margin:6px 0">' . h(t('Grups Generals')) . '</h3><div class="boticons" role="toolbar">' . $ics('gen')
       . '<a class="botic" href="envasos.php" style="text-decoration:none"><span class="ic" aria-hidden="true">📦</span>' . h(t('Envasos')) . '</a></div>'   // 1.97: fitxa d'envasos (pantalla pròpia)
       // 2.94 (l'usuari): apartat TRANSPORTS (després de Grups Generals): rutes, furgonetes, xòfers i centre de fabricació
       . '<h3 style="margin:14px 0 6px">' . h(t('Transports')) . '</h3><div class="boticons" role="toolbar">' . $ics('tra')
       . '<a class="botic" href="vehicles.php?t=veh" style="text-decoration:none"><span class="ic" aria-hidden="true">🚐</span>' . h(t('Furgonetes')) . '</a>'
       . '<a class="botic" href="vehicles.php?t=rep" style="text-decoration:none"><span class="ic" aria-hidden="true">🧑‍✈️</span>' . h(t('Xòfers')) . '</a></div>';
    echo '<h3 style="margin:' . ($nomesTpv ? '6' : '14') . 'px 0 6px">' . h(t('Grups Generals Caixa')) . ' <small class="mut">(' . h(t('comuns a totes les botigues')) . ')</small></h3><div class="boticons" role="toolbar">' . $ics('tpv')
       . '<a class="botic" href="tipmov.php" style="text-decoration:none"><span class="ic" aria-hidden="true">💳</span>' . h(t('Tipus Moviments')) . '</a></div>';
    finestra_fi(); foot(); exit;
}
$tp = (string)$_GET['t']; $F = FT[$tp];
// 2.513: les fitxes amb pantalla pròpia només s'obren per la seva (el semàfor de permisos va per pàgina)
if (!empty($F['pag']) && basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) !== $F['pag']) { header('Location: ' . $F['pag'] . '?t=' . $tp); exit; }
$desple = []; foreach ($F['camps'] as $c => [$ti]) if (str_starts_with($ti, 'f:')) $desple[$c] = f_opciones(substr($ti, 2)); $tb = $F['taula']; $cen = $F['cen']; $nomC = $F['nom'] ?? 'g_des';
$msg = ''; $err = '';
/** Les botigues que tenen fitxes (les d'aquesta taula, o les dels tipus de moviment, o les de l'Oficina). */
function ft_botigues(string $tb): array {
    if ($tb === 't49turno') {   // 2.862: els torns, a TOTES les botigues (abans només a les que ja en tenien, i les altres gravaven tot al torn 1)
        $l = []; foreach (['SELECT DISTINCT tienda t FROM t49turno WHERE tienda > 0', 'SELECT DISTINCT tienda t FROM t41tip WHERE tienda > 0', 'SELECT DISTINCT tienda t FROM t21cab WHERE tienda > 0', 'SELECT em_cod t FROM t49ten WHERE em_cod > 0'] as $sql)
            try { foreach (q($sql) as $r) $l[(int)$r['t']] = (int)$r['t']; } catch (Throwable $e) {}
        ksort($l); return array_values($l);
    }
    foreach (["SELECT DISTINCT tienda t FROM `$tb` WHERE tienda > 0", 'SELECT DISTINCT tienda t FROM t41tip WHERE tienda > 0', 'SELECT em_cod t FROM t49ten'] as $sql) {
        try { $l = array_map(fn($r) => (int)$r['t'], q($sql)); if ($l) return $l; } catch (Throwable $e) {}
    }
    return [];
}
/** On es fa servir un codi: [«12 articles de l'Oficina», ...] (les taules que no hi són, es salten). 5è element = la columna és una llista «1,2». */
function ft_usos(array $usos, int $cod): array {
    $o = [];
    foreach ($usos as $u) { [$tb, $col, $que] = $u; $mes = isset($u[3]) ? ' AND ' . $u[3] : ''; $on = isset($u[4]) ? "FIND_IN_SET(?, `$col`)" : "`$col` = ?"; try { $n = (int)(q1("SELECT COUNT(*) n FROM `$tb` WHERE $on$mes", [$cod])['n'] ?? 0); if ($n) $o[] = $n . ' ' . t($que); } catch (Throwable $e) {} }
    return $o;
}
/** Passa tot el que fa servir el codi $de al codi $a. */
function ft_passar(array $usos, int $de, int $a): void { foreach ($usos as $u) { [$tb, $col] = $u; $mes = isset($u[3]) ? ' AND ' . $u[3] : ''; try { if (isset($u[4])) ex("UPDATE `$tb` SET `$col` = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', `$col`, ','), ?, ?)) WHERE FIND_IN_SET(?, `$col`)", [",$de,", ",$a,", $de]); else ex("UPDATE `$tb` SET `$col` = ? WHERE `$col` = ?$mes", [$a, $de]); } catch (PDOException $e) { if (!in_array((int)($e->errorInfo[1] ?? 0), [1146, 1054], true)) throw $e; } } }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && empty($_POST['tcor'])) {
    csrf_check();
    try {
        $bots = $F['bot'] ? ft_botigues($tb) : []; if ($F['bot'] && !$bots) throw new RuntimeException('No hi ha cap botiga.');
        db()->beginTransaction(); $n = 0;
        $wh = implode(' AND ', array_map(fn($c) => "`$c` = ?", $F['clau']));
        $nomK = fn(array $kv) => implode('/', $kv);
        foreach ((array)($_POST['m'] ?? []) as $k => $r) {
            if (!is_array($r)) continue;
            $orig = (string)($r['orig'] ?? '');                                   // clau de la fila existent («3» o «1|12»), buida = fila nova
            $origV = $orig !== '' ? array_map('intval', explode('|', $orig)) : [];
            if ($orig !== '' && !empty($F['bloc']) && ($usB = ft_usos($F['usos'], $origV[0]))) {   // 1.51: ACTIVA → no es pot tocar (ni nom, ni número, ni treure)
                $ara = q1("SELECT g_des FROM `$tb` WHERE `g_cod` = ?", [$origV[0]]);
                if (!empty($r['x']) || (isset($r['g_des']) && trim((string)$r['g_des']) !== trim((string)($ara['g_des'] ?? ''))) || (isset($r['g_cod']) && (int)$r['g_cod'] !== $origV[0]))
                    throw new RuntimeException(t($F['titol']) . ' ' . $origV[0] . ': ' . t('està activa') . ' (' . implode(', ', $usB) . '): ' . t('no es pot tocar.'));
                continue;
            }
            if (!empty($r['x'])) {                                                // ✖ Treure
                if ($orig === '') continue;
                if ($F['usos']) {
                    $us = ft_usos($F['usos'], $origV[0]);
                    if ($us) {
                        $a = (int)($r['a'] ?? 0);
                        if ($a <= 0) throw new RuntimeException(t($F['titol']) . ' ' . $nomK($origV) . ': ' . t('està en ús') . ' (' . implode(', ', $us) . '). ' . t('Tria a quin passar-ho tot («Passar a») o no el treguis.'));
                        if ($a === $origV[0] || !q1("SELECT 1 x FROM `$tb` WHERE $wh LIMIT 1", [$a])) throw new RuntimeException(t('El codi on passar-ho no és vàlid') . ": $a.");
                        ft_passar($F['usos'], $origV[0], $a);
                        registre('fitxa_tpv_passar', "$tb {$origV[0]} → $a (" . implode(', ', $us) . ')');
                    }
                }
                ex("DELETE FROM `$tb` WHERE $wh", $origV); if ($cen) ex("DELETE FROM `$cen` WHERE $wh", $origV); $n++; continue;
            }
            $v = [];
            foreach ($F['camps'] as $c => [$ti, $et, $mi]) {
                $x = trim((string)($r[$c] ?? ''));
                if ($ti === 't') $v[$c] = mb_substr($x, 0, $mi);
                elseif ($ti === 'h') { if ($x !== '' && !preg_match('/^\d{1,2}:\d{2}$/', $x)) throw new RuntimeException("Hora no vàlida: $x."); $v[$c] = $x === '' ? null : $x . ':00'; }
                elseif ($ti === 'd') $v[$c] = $x === '' ? null : round((float)str_replace(',', '.', $x), 4);   // 2.513: número amb decimals
                elseif ($ti === 'c') $v[$c] = $x === '' ? 0 : 1;   // 2.514: casella
                else $v[$c] = $x === '' ? null : (int)$x;
            }
            if ($orig === '') {                                                   // fila nova
                if (trim((string)($v[$nomC] ?? '')) === '' && !array_filter(array_intersect_key($v, array_flip($F['clau'])))) continue;   // buida
                if ($v[$F['auto']] === null) $v[$F['auto']] = (int)(q1("SELECT COALESCE(MAX(`{$F['auto']}`), 0) + 1 n FROM `$tb`")['n'] ?? 1);
            }
            foreach ($F['clau'] as $c) if ($v[$c] === null || $v[$c] <= 0) throw new RuntimeException('Falta ' . t($F['camps'][$c][1]) . '.');
            if (trim((string)($v[$nomC] ?? '')) === '') throw new RuntimeException('Posa el nom (' . $nomK(array_map(fn($c) => $v[$c], $F['clau'])) . ').');
            if ($tp === 'tex' && ($v['g_pos'] < 1 || $v['g_pos'] > 40)) throw new RuntimeException('La posició ha de ser de 1 a 40 (botons de la pantalla).');
            $kv = array_map(fn($c) => $v[$c], $F['clau']);
            if ($orig === '' || $kv !== $origV) {                                 // alta, o CANVI DE CODI: el nou no hi pot ser
                if (q1("SELECT 1 x FROM `$tb` WHERE $wh LIMIT 1", $kv)) throw new RuntimeException(t('Ja existeix') . ': ' . $nomK($kv) . '.');
            }
            if ($orig !== '' && $kv !== $origV && !empty($F['fixa'])) throw new RuntimeException(t('El número d\'una tarifa no es pot canviar') . ' (' . $nomK($origV) . ').');
            if ($orig !== '' && $kv !== $origV) {                                 // canvi de codi: la fila (a totes les botigues) i tot el que la feia servir
                $setK = implode(', ', array_map(fn($c) => "`$c` = ?", $F['clau']));
                ex("UPDATE `$tb` SET $setK WHERE $wh", array_merge($kv, $origV));
                if ($cen) ex("DELETE FROM `$cen` WHERE $wh", $origV);
                if ($F['usos']) ft_passar($F['usos'], $origV[0], $kv[0]);
                registre('fitxa_tpv_codi', "$tb " . $nomK($origV) . ' → ' . $nomK($kv));
            }
            $set = []; foreach ($v as $c => $x) if (!in_array($c, $F['clau'], true)) $set[] = "`$c` = ?";
            $vals = array_values(array_diff_key($v, array_flip($F['clau'])));
            if (!$F['bot'] && $orig === '')                                                                             // fitxa de l'Oficina: alta
                ex("INSERT INTO `$tb` (`" . implode('`,`', array_keys($v)) . '`) VALUES (' . implode(',', array_fill(0, count($v), '?')) . ')', array_values($v));
            else ex("UPDATE `$tb` SET " . implode(', ', $set) . " WHERE $wh", array_merge($vals, $kv));                 // (TPV: a totes les botigues)
            foreach ($bots as $b) if (!q1("SELECT 1 x FROM `$tb` WHERE tienda = ? AND $wh", array_merge([$b], $kv)))  // la que no el tenia, també
                ex("INSERT INTO `$tb` (tienda, `" . implode('`,`', array_keys($v)) . '`) VALUES (?' . str_repeat(', ?', count($v)) . ')', array_merge([$b], array_values($v)));
            if ($cen) ex("INSERT INTO `$cen` (`" . implode('`,`', array_keys($v)) . '`) VALUES (' . implode(',', array_fill(0, count($v), '?')) . ') ON DUPLICATE KEY UPDATE '
                . implode(', ', array_map(fn($c) => "`$c` = VALUES(`$c`)", array_keys($v))), array_values($v));    // la còpia comuna (Oficina)
            $n++;
        }
        db()->commit(); $msg = t('Desat') . " ($n).";
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb fitxes_tpv ' . $tp . ': ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
// la llista general: una fila per clau (la de la primera botiga; si no n'hi ha cap, la comuna)
$ls = [];
try {
    $ord = implode(', ', array_map(fn($c) => "`$c`", $F['clau']));
    foreach (q("SELECT * FROM `$tb` ORDER BY $ord" . ($F['bot'] ? ', tienda' : '')) as $r) $ls[implode('|', array_map(fn($c) => (int)$r[$c], $F['clau']))] ??= $r;
    if (!$ls && $cen) foreach (q("SELECT * FROM `$cen` ORDER BY $ord") as $r) $ls[implode('|', array_map(fn($c) => (int)$r[$c], $F['clau']))] ??= $r;
} catch (Throwable $e) { error_log('erpweb fitxes_tpv llista: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }

// 2.862 (20/12/2026, l'usuari: «en el informe Z por turno 2 del día 17 no sale nada»): CORREGIR els tiquets ja gravats: el torn de cada un és el de la seva hora.
// Primer «Mirar» (només compta) i després «Corregir» (t21cab i t21lin de la botiga i les dates triades). tpv_hor és «9:05» o «09:05:12».
$tcBots = []; $tcRes = []; $tcG = ['tie' => 0, 'des' => date('Y-m-01'), 'fin' => date('Y-m-d')];
if ($tp === 'torn') {
    try { foreach (q('SELECT em_cod, em_nom FROM t49ten WHERE em_cod > 0 ORDER BY em_cod') as $r) $tcBots[(int)$r['em_cod']] = trim((string)$r['em_nom']); } catch (Throwable $e) {}
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($_POST['tcor'])) {
        csrf_check(); @set_time_limit(120);
        $tcG['tie'] = (int)($_POST['tc_tie'] ?? 0); foreach (['des', 'fin'] as $k) if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST["tc_$k"] ?? ''))) $tcG[$k] = (string)$_POST["tc_$k"];
        try {
            if (!isset($tcBots[$tcG['tie']])) throw new RuntimeException(t('Tria la botiga.'));
            if ($tcG['fin'] < $tcG['des']) [$tcG['des'], $tcG['fin']] = [$tcG['fin'], $tcG['des']];
            $hh = "(CASE WHEN SUBSTR(tpv_hor, 2, 1) = ':' THEN CONCAT('0', SUBSTR(tpv_hor, 1, 4)) ELSE SUBSTR(tpv_hor, 1, 5) END)";
            $fa = $_POST['tcor'] === 'fer'; if ($fa) db()->beginTransaction();
            foreach ($ls as $r) {
                if ($r['g_hori'] === null || $r['g_horf'] === null) continue;
                $a = substr((string)$r['g_hori'], 0, 5); $b = substr((string)$r['g_horf'], 0, 5);
                $w = 'tienda = ? AND tpv_fec BETWEEN ? AND ? AND tpv_hor IS NOT NULL AND (' . ($a <= $b ? "$hh >= ? AND $hh <= ?" : "$hh >= ? OR $hh <= ?") . ')'; $p = [$tcG['tie'], $tcG['des'], $tcG['fin'], $a, $b]; $c = (int)$r['g_cod'];
                $x = q1("SELECT COUNT(*) n, SUM(CASE WHEN COALESCE(tpv_tur, 0) <> $c THEN 1 ELSE 0 END) m FROM t21cab WHERE $w", $p);
                $tcRes[] = [$c, trim((string)$r['g_des']), "$a - $b", (int)($x['n'] ?? 0), (int)($x['m'] ?? 0)];
                if ($fa) foreach (['t21cab', 't21lin'] as $q) ex("UPDATE $q SET tpv_tur = $c WHERE $w AND COALESCE(tpv_tur, 0) <> $c", $p);
            }
            if ($fa) { db()->commit(); $tcN = array_sum(array_column($tcRes, 4)); registre('torn_corregir', "botiga {$tcG['tie']} {$tcG['des']} - {$tcG['fin']}: $tcN tiquets"); $msg = t('Tiquets corregits') . ": $tcN."; foreach ($tcRes as &$x) $x[4] = 0; unset($x); }
        } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); $tcRes = []; error_log('erpweb torn corregir: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
    }
}

head($F['titol']);
$avis = ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : '');
$torna = !empty($F['pag']) ? 'inici.php' : 'fitxes_tpv.php';   // 2.525: totes tornen a Arxius Generals (el menú Taules ja no hi és)
finestra($F['titol'], 'eines', [['desar', 'Gravar (Ctrl+S)', 'submit:desar'], ['sortir', 'Sortir', 'href:' . $torna]], $avis);
if ($F['grup'] === 'for'): // 2.822: oberta des d'una fórmula (icones Despeses i Mesures), el Sortir torna a la fórmula ?>
<script>document.addEventListener('DOMContentLoaded', function () { try { var p = JSON.parse(sessionStorage.getItem('erp_pila') || '[]'), s = location.pathname.split('/').pop(), i = p.length - 1; while (i >= 0 && p[i].u.split('?')[0] === s) i--;
  if (i >= 0 && /^formula\.php(\?|$)/.test(p[i].u)) document.querySelectorAll('.finestra .feines a.fsortir, .finestra .ftancar').forEach(function (a) { a.setAttribute('href', p[i].u); }); } catch (e) {} });</script>
<?php endif;   // 1.56: sense rètols de text a la barra (Sortir ja hi torna)
$opPassar = ''; foreach ($ls as $k => $r) if (count($F['clau']) === 1) $opPassar .= '<option value="' . (int)$k . '">' . (int)$k . ' - ' . h(trim((string)($r[$nomC] ?? ''))) . '</option>';
// 1.51: les ACTIVES (en ús) d'una fitxa bloquejada, només per mirar
$actius = []; if (!empty($F['bloc'])) foreach ($ls as $k => $r) { $u = ft_usos($F['usos'], (int)$k); if ($u) $actius[$k] = $u; }
$fila = function (string $k, array $r, bool $nou) use ($F, $ivas, $opPassar, $actius, $desple): string {
    if (!$nou && isset($actius[$k])) {
        $o = '<tr class="actiu" title="' . h(t('Activa') . ': ' . implode(', ', $actius[$k])) . '"><td style="white-space:nowrap">🔒 <small class="mut">' . h(t('activa')) . '</small></td>';
        foreach ($F['camps'] as $c => [$ti, $et, $mi]) $o .= '<td' . ($ti === 'n' ? ' class="n"' : '') . '>' . h(trim((string)($r[$c] ?? ''))) . '</td>';
        return $o . '</tr>';
    }
    $o = '<tr><td style="white-space:nowrap">' . ($nou ? '<span class="mut">' . h(t('nou')) . '</span>'
        : '<input type="hidden" name="m[' . $k . '][orig]" value="' . h($k) . '"><label class="k" title="' . h(t('Treure')) . '"><input type="checkbox" class="ftx" name="m[' . $k . '][x]" value="1"> ✖</label>'
          . ($F['usos'] ? ' <select name="m[' . $k . '][a]" class="ftpas" hidden title="' . h(t('Si està en ús, tot el que el fa servir passa a aquest')) . '"><option value="">' . h(t('Passar a...')) . '</option>' . $opPassar . '</select>' : '')) . '</td>';
    foreach ($F['camps'] as $c => [$ti, $et, $mi]) {
        $val = $r[$c] ?? ''; $nm = 'm[' . $k . '][' . $c . ']';
        if ($ti === 's') { $o .= '<td><select name="' . $nm . '"><option value=""></option>'; foreach ($ivas as $iv => $l) $o .= '<option value="' . $iv . '"' . ((string)$val !== '' && (int)$val === $iv ? ' selected' : '') . '>' . h($l) . '</option>'; $o .= '</select></td>'; }
        elseif (isset($desple[$c])) { $o .= '<td><select name="' . $nm . '"><option value=""></option>'; if ((int)$val && !isset($desple[$c][(string)(int)$val])) $o .= '<option value="' . (int)$val . '" selected>' . (int)$val . '</option>'; foreach ($desple[$c] as $dk => $dt) $o .= '<option value="' . h((string)$dk) . '"' . ((int)$val === (int)$dk ? ' selected' : '') . '>' . h($dk . ' - ' . $dt) . '</option>'; $o .= '</select></td>'; }
        elseif ($ti === 'd') $o .= '<td><input name="' . $nm . '" value="' . h((string)$val === '' ? '' : (string)(float)$val) . '" class="n" inputmode="decimal" style="width:' . ($mi + 1) . 'ch"></td>';
        elseif ($ti === 'c') $o .= '<td style="text-align:center"><input type="checkbox" name="' . $nm . '" value="1"' . ((int)$val ? ' checked' : '') . '></td>';
        elseif ($ti === 'h') $o .= '<td><input type="time" name="' . $nm . '" value="' . h($val ? substr((string)$val, 0, 5) : '') . '"></td>';
        elseif ($ti === 't') $o .= '<td><input name="' . $nm . '" value="' . h(trim((string)$val)) . '" maxlength="' . $mi . '" style="width:' . min(36, $mi + 1) . 'ch"></td>';
        else $o .= '<td><input name="' . $nm . '" value="' . h((string)$val) . '" class="n" inputmode="numeric" style="width:' . ($mi + 1) . 'ch"' . ($nou && $c === $F['auto'] ? ' placeholder="' . h(t('auto')) . '"' : '')
                 . (!$nou && !empty($F['fixa']) && in_array($c, $F['clau'], true) ? ' readonly tabindex="-1" title="' . h(t('El número d\'una tarifa no es pot canviar')) . '"' : '') . '></td>';
    }
    return $o . '</tr>';
};
?>
<?php if (($F['grup'] ?? '') === 'ana') { echo '<nav class="gfmodes">'; foreach (FT as $fk => $fx) if ($fx['grup'] === 'ana') echo '<a href="analitica.php?t=' . $fk . '"' . ($fk === $tp ? ' class="on"' : '') . '>' . h(t($fx['titol'])) . '</a>'; echo '</nav>'; } ?>
<form method="post" id="fitxa" class="fitxa"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<?php if (!empty($F['ajuda'])) echo '<p style="margin:0 0 4px;max-width:95ch">' . h(t($F['ajuda'])) . '</p>'; ?>
<p class="mut" style="margin:0 0 8px;max-width:95ch"><?= h($tp === 'cond' ? t('Toca un quadradet per canviar-ne el text, ＋ per fer-ne un de nou, 🗑 per treure\'l. El número de dalt és l\'ordre a la Caixa: els que tenen el mateix número surten junts. Després, Desar.') : (!empty($F['pag']) ? t('El codi es pot canviar (el que el feia servir passa al nou). La darrera fila és per donar-ne d\'alta una de nova; ✖ = treure-la (si està en ús, tria a quin passar-ho tot).') : t('Comuns a totes les botigues: en desar, cada fila queda igual a totes. El codi es pot canviar (el que el feia servir passa al nou). La darrera fila és per donar-ne d\'alta una de nova; ✖ = treure-la (si està en ús, tria a quin passar-ho tot).'))) ?></p>
<?php if ($tp === 'cond'):
// 2.783 (15/12/2026, l'usuari: «en letreros de cafetería o cocina, poner un botón para poner los diferentes letreros»): quadradets per lloc, com surten a la Caixa.
// Desa el mateix formulari de sempre (m[clau][g_des], g_prep); els nous porten la clau n1, n2...
$llR = []; foreach (tb_prep() as $c => $n) $llR[$c] = $n; $llR[0] = t('Per a tots els llocs');
$perL = array_fill_keys(array_keys($llR), []); foreach ($ls as $k => $r) { $c = (int)($r['g_prep'] ?? 0); $perL[isset($perL[$c]) ? $c : 0][$k] = $r; }
// 2.787 (l'usuari: «ponerle un número en características para que vayan todos los números juntos»): primer els 1, després els 2...; sense número, al final. A la Caixa el número no es veu.
foreach ($perL as &$x) uasort($x, fn($a, $b) => [(int)($a['g_ord'] ?? 0) ?: 9999, (int)$a['g_cod']] <=> [(int)($b['g_ord'] ?? 0) ?: 9999, (int)$b['g_cod']]); unset($x);
$quad = fn(string $k, string $cod, string $des, int $lloc, string $ord = ''): string => '<div class="rtq"><input type="hidden" name="m[' . $k . '][orig]" value="' . h($cod) . '"><input type="hidden" name="m[' . $k . '][g_cod]" value="' . h($cod) . '"><input type="hidden" name="m[' . $k . '][g_prep]" value="' . ($lloc ?: '') . '"><input type="hidden" class="rtx" name="m[' . $k . '][x]" value="">'
    . '<input class="rto" name="m[' . $k . '][g_ord]" value="' . h($ord) . '" inputmode="numeric" maxlength="4" autocomplete="off" placeholder="nº" title="' . h(t('Número d\'ordre')) . '" aria-label="' . h(t('Número d\'ordre')) . '">'
    . '<textarea name="m[' . $k . '][g_des]" maxlength="30" rows="1" spellcheck="false" aria-label="' . h(t('Rètol')) . '">' . h($des) . '</textarea><button type="button" class="rtt" title="' . h(t('Treure')) . '">🗑</button></div>'; ?>
<div id="rtols">
<?php foreach ($llR as $c => $n): ?>
 <section data-lloc="<?= (int)$c ?>"><h3><?= [1 => '☕ ', 2 => '🍳 ', 0 => '🏷️ '][$c] ?? '📍 ' ?><?= h($n) ?></h3><div class="rtg"><?php foreach ($perL[$c] as $k => $r) echo $quad((string)$k, (string)$k, trim((string)$r['g_des']), $c, (int)($r['g_ord'] ?? 0) ? (string)(int)$r['g_ord'] : ''); ?><button type="button" class="rtn">＋<small><?= h(t('Rètol nou')) ?></small></button></div></section>
<?php endforeach; ?>
</div>
<template id="rtm"><?= $quad('@K@', '', '', 0) ?></template>
<style>#rtols h3{margin:14px 0 6px}.rtg{display:grid;grid-template-columns:repeat(auto-fill,minmax(88px,1fr));gap:6px;max-width:1300px}.rtq{position:relative;min-height:84px;border:2px solid #f39a4b;border-radius:12px;background:#fff6ea;padding:20px 3px 6px;box-sizing:border-box;display:flex;align-items:center;justify-content:center}
.rtq textarea{width:100%;height:20px;border:0;background:transparent;resize:none;text-align:center;font:700 16px/20px system-ui,sans-serif;color:#000;padding:0;margin:0;box-sizing:border-box;overflow:hidden}.rtq textarea:focus{outline:2px solid #1d56a5;border-radius:6px;background:#fff}
.rtq{padding-top:27px;min-height:92px}input.rto{position:absolute;left:3px;top:3px;width:40px;height:22px;padding:0 2px;margin:0;border:1px solid #c9a06a;border-radius:5px;background:#fff;color:#000;font:700 14px/20px system-ui,sans-serif;text-align:center;box-sizing:border-box}
.rtt{position:absolute;right:3px;top:2px;border:0;background:transparent;color:#000;font-size:13px;line-height:16px;padding:1px 4px;cursor:pointer}.rtq.fora{background:#ffd0ca;border-color:#c00}.rtq.fora textarea{text-decoration:line-through}
.rtn{min-height:84px;border:2px dashed #999;border-radius:12px;background:#fff;color:#000;font-size:24px;font-weight:800;cursor:pointer;padding:2px}.rtn small{display:block;font-size:13px}</style>
<script>
(function () { var R = document.getElementById('rtols'), n = 0;
  // 2.784 (l'usuari: «los podrías centrar… en 2 líneas saldrían más estrechos y cabrían más»): la casella creix amb el text i queda centrada
  function alt(t) { t.style.fontSize = t.value.split(/\s+/).some(function (w) { return w.length > 10; }) ? '12px' : ''; t.style.wordSpacing = t.value.trim().split(/\s+/).length === 2 && t !== document.activeElement ? '200px' : ''; t.style.height = '20px'; t.style.height = Math.max(20, t.scrollHeight) + 'px'; }
  function tots() { Array.prototype.forEach.call(R.querySelectorAll('textarea'), alt); }
  R.addEventListener('input', function (e) { if (e.target.tagName === 'TEXTAREA') { if (/\n/.test(e.target.value)) e.target.value = e.target.value.replace(/\s*\n\s*/g, ' '); alt(e.target); } });
  R.addEventListener('focusin', function (e) { if (e.target.tagName === 'TEXTAREA') alt(e.target); }); R.addEventListener('focusout', function (e) { if (e.target.tagName === 'TEXTAREA') { var t = e.target; setTimeout(function () { alt(t); }, 0); } });   // dues paraules = dues línies (mentre s'escriu, normal)
  window.addEventListener('resize', tots); window.addEventListener('load', tots); tots();
  function canvi(e) { e.dispatchEvent(new Event('input', {bubbles: true})); e.dispatchEvent(new Event('change', {bubbles: true})); }
  function nou(b) { var d = document.createElement('div'); d.innerHTML = document.getElementById('rtm').innerHTML.replace(/@K@/g, 'n' + (++n)); var q = d.firstElementChild; q.querySelector('[name$="[g_prep]"]').value = +b.closest('section').dataset.lloc || ''; b.parentNode.insertBefore(q, b); q.querySelector('textarea').focus(); }
  R.addEventListener('click', function (e) { var b = e.target.closest('.rtn'); if (b) { nou(b); return; }
    var t = e.target.closest('.rtt'); if (!t) return; var q = t.closest('.rtq'); if (!q.querySelector('[name$="[orig]"]').value) { q.remove(); return; }
    var x = q.querySelector('.rtx'), f = !x.value; x.value = f ? '1' : ''; q.classList.toggle('fora', f); t.textContent = f ? '↩' : '🗑'; canvi(x); });
  // Intro = un altre rètol al mateix lloc (el nom va en una línia)
  // al número: Intro passa al número del quadradet següent
  R.addEventListener('keydown', function (e) { if (e.key !== 'Enter' || !e.target.classList.contains('rto')) return; e.preventDefault(); e.stopPropagation(); var l = Array.prototype.slice.call(R.querySelectorAll('.rto')), x = l[l.indexOf(e.target) + 1]; if (x) { x.focus(); x.select(); } });
  R.addEventListener('input', function (e) { if (e.target.classList.contains('rto')) e.target.value = e.target.value.replace(/\D/g, ''); });
  R.addEventListener('keydown', function (e) { if (e.key !== 'Enter' || e.target.tagName !== 'TEXTAREA') return; e.preventDefault(); e.stopPropagation(); if (e.target.value.trim()) nou(e.target.closest('section').querySelector('.rtn')); });
})();
</script>
<?php else: ?>
<div class="rej" style="max-height:none"><table><thead><tr><th></th><?php foreach ($F['camps'] as $c => [$ti, $et, $mi]) echo '<th>' . h(t($et)) . '</th>'; ?></tr></thead><tbody>
<?php foreach ($ls as $k => $r) echo $fila((string)$k, $r, false); echo $fila('nou', [], true); ?>
</tbody></table></div>
<?php endif; ?>
</form>
<?php if ($tp === 'torn'): ?>
<form method="post" class="fitxa" id="tcor" style="margin-top:18px"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<fieldset class="caixeta"><legend><?= h(t('Corregir el torn dels tiquets ja gravats')) ?></legend>
 <p class="mut" style="margin:0 0 8px;max-width:95ch"><?= h(t('Posa a cada tiquet el torn de la seva hora, amb els horaris de dalt (primer desa\'ls). «Mirar» només compta, no canvia res.')) ?></p>
 <label class="c"><span><?= h(t('Botiga')) ?></span><select name="tc_tie"><option value=""></option><?php foreach ($tcBots as $k => $v) echo '<option value="' . $k . '"' . ($k === $tcG['tie'] ? ' selected' : '') . '>' . h("$k - $v") . '</option>'; ?></select></label>
 <label class="c"><span><?= h(t('Inicial')) ?></span><input type="date" name="tc_des" value="<?= h($tcG['des']) ?>"></label>
 <label class="c"><span><?= h(t('Final')) ?></span><input type="date" name="tc_fin" value="<?= h($tcG['fin']) ?>"></label>
 <p><button type="submit" name="tcor" value="mirar" class="btn" style="color:#000">🔎 <?= h(t('Mirar')) ?></button><?php if (array_sum(array_column($tcRes, 4))): ?> <button type="submit" name="tcor" value="fer" class="btn" style="color:#000">✔ <?= h(t('Corregir')) ?> (<?= array_sum(array_column($tcRes, 4)) ?>)</button><?php endif; ?></p>
 <?php if ($tcRes): ?><table><thead><tr><th><?= h(t('Torn')) ?></th><th><?= h(t('Horari')) ?></th><th class="n"><?= h(t('Tiquets')) ?></th><th class="n"><?= h(t('Per corregir')) ?></th></tr></thead><tbody>
 <?php foreach ($tcRes as $x) echo '<tr><td>' . h($x[0] . ' ' . $x[1]) . '</td><td>' . h($x[2]) . '</td><td class="n">' . $x[3] . '</td><td class="n">' . $x[4] . '</td></tr>'; ?></tbody></table><?php endif; ?>
</fieldset></form>
<?php endif; ?>
<script>
// ✖ marcat: surt «Passar a...» (per si està en ús); el seu propi codi no s'hi pot triar
document.querySelectorAll('.ftx').forEach(function (x) { x.addEventListener('change', function () {
  var s = x.closest('td').querySelector('.ftpas'); if (!s) return; s.hidden = !x.checked;
  var me = x.closest('tr').querySelector('input[type=hidden]').value; s.querySelectorAll('option').forEach(function (o) { o.hidden = o.value === me; }); }); });
</script>
<?php finestra_fi(); foot();
