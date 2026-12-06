<?php
// 25/11/2026 (l'usuari): pestanya Gràfic de Clients i Proveïdors: el consum per anys.
//   Selector com el de les Sèries: «Tots» + una casella per any (un o varis). En entrar, marcats els 4 últims.
//   Fins a 8 anys triats: barres per mes, un color per any (sempre el mateix color per a cada any, encara que se'n triïn d'altres)
//   i llegenda amb el total. Més de 8 anys (o «Tots» amb molts): una barra per any amb el total, perquè no hi ha prou colors.
//   A sota, sempre la taula dels anys triats amb tots els mesos.
declare(strict_types=1);

/** HTML del gràfic d'un client o proveïdor. $taula: albcab (vendes), facmc (compres) o t21cab (tiquets d'un client de caixa, amb la botiga $tie); $titol: què es compta.
 *  2.537 (l'usuari: «una carpeta amb el consum amb barres dels últims 4 anys»): la pestanya es diu Estadística (l'usuari), també la tenen els clients de caixa, i les vendes
 *  sumen les factures fetes sense albarà (les altres ja hi són pels seus albarans).
 *  2.538 (l'usuari: «les tendes sortiran dels tiquets»; «els tiquets sumen A i B»): si el client és el d'una botiga (t49ten.em_cli), els tiquets de la botiga
 *  dels 4 últims anys en comptes dels albarans. Tots els tiquets, sense mirar la sèrie, i el mateix total que l'Informe Z (tpv_tot + tpv_tmon). */
function grafic_anys(string $taula, int $cod, string $titol, int $tie = 0): string {
    if (!in_array($taula, ['albcab', 'facmc', 't21cab'], true)) return '';
    $dades = [];   // any => [mes => import]
    try {
        $bot = $taula === 'albcab' && $cod > 0 ? array_map('intval', array_column(q('SELECT em_cod FROM t49ten WHERE em_cli = ? AND em_cod > 0', [$cod]), 'em_cod')) : [];
        if ($bot) $titol = 'Vendes de la botiga per mes (tiquets)';
        $rs = $taula === 't21cab'
            ? q('SELECT YEAR(tpv_fec) a, MONTH(tpv_fec) m, SUM(COALESCE(tpv_tot, 0) + COALESCE(tpv_tmon, 0)) t FROM t21cab WHERE tienda = ? AND tpv_cli = ? AND tpv_fec IS NOT NULL GROUP BY YEAR(tpv_fec), MONTH(tpv_fec)', [$tie, $cod])
            : ($bot ? q('SELECT YEAR(tpv_fec) a, MONTH(tpv_fec) m, SUM(COALESCE(tpv_tot, 0) + COALESCE(tpv_tmon, 0)) t FROM t21cab WHERE tienda IN (' . implode(',', $bot) . ') AND tpv_fec BETWEEN ? AND ? GROUP BY YEAR(tpv_fec), MONTH(tpv_fec)', [(any_actual() - 3) . '-01-01', any_actual() . '-12-31'])
            : q("SELECT `any` a, MONTH(alb_fec) m, SUM(alb_pts) t FROM `$taula` WHERE alb_cli = ? AND alb_fec IS NOT NULL GROUP BY `any`, MONTH(alb_fec) ORDER BY `any`", [$cod]));
        if ($taula === 'albcab' && !$bot) $rs = array_merge($rs, q('SELECT f.`any` a, MONTH(f.alb_fec) m, SUM(f.alb_pts) t FROM faccabc f LEFT JOIN (SELECT DISTINCT `any` y, alb_fact k FROM albcab WHERE alb_cli = ? AND alb_fact IS NOT NULL) x ON x.y = f.`any` AND x.k = f.alb_clave
            WHERE f.alb_cli = ? AND f.alb_fec IS NOT NULL AND x.k IS NULL GROUP BY f.`any`, MONTH(f.alb_fec)', [$cod, $cod]));
        foreach ($rs as $x) $dades[(int)$x['a']][(int)$x['m']] = round(($dades[(int)$x['a']][(int)$x['m']] ?? 0) + (float)$x['t'], 2);
    } catch (Throwable $e) { error_log('erpweb grafic_anys: ' . $e->getMessage()); }
    $actual = any_actual();
    $ultims = range($actual - 3, $actual);                  // marcats en entrar (encara que algun estigui buit)
    $tots = array_values(array_unique(array_merge(array_keys($dades), $ultims))); sort($tots);
    $js = [];
    foreach ($tots as $a) { $ms = []; for ($m = 1; $m <= 12; $m++) $ms[] = $dades[$a][$m] ?? 0; $js[] = ['a' => $a, 'm' => $ms]; }

    $h = '<div class="ganys" data-g="' . h(json_encode($js)) . '" data-ultims="' . h(implode(',', $ultims)) . '"'
       . ' data-tx="' . h(json_encode(['max' => t('màx.'), 'any' => t('Any'), 'tot' => t('Total'), 'cap' => t('Tria algun any.'), 'mes' => ['Gen', 'Feb', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Des']])) . '">';
    // (l'usuari: sense barres de desplaçament) el gràfic O la taula, que omple tota la pestanya
    $h .= '<div class="gsel"><div class="gtit"><span class="mut">' . h(t($titol)) . '</span>'
        . '<button type="button" class="sec on" data-vista="g" aria-pressed="true">📊 ' . h(t('Gràfic')) . '</button>'
        . '<button type="button" class="sec" data-vista="t" aria-pressed="false">📋 ' . h(t('Taula')) . '</button></div>'
        . '<fieldset class="caixeta fila"><legend>' . h(t('Any')) . '</legend><label class="k"><input type="checkbox" class="gTots"> ' . h(t('Tots')) . '</label>';
    foreach ($tots as $a) $h .= '<label class="k"><input type="checkbox" class="gAny" value="' . $a . '"' . (in_array($a, $ultims, true) ? ' checked' : '') . '> ' . $a . '</label>';
    $h .= '</fieldset></div><div class="gvista"></div><div class="rej gtaula" hidden></div></div>';
    $h .= '<script src="assets/grafic_anys.js?v=' . h(rawurlencode(ERP_VERSION)) . '"></script>';
    return $h;
}
