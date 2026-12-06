<?php
// 25/11/2026 (l'usuari): pestanya Gràfic de Clients i Proveïdors: el consum per anys.
//   Selector com el de les Sèries: «Tots» + una casella per any (un o varis). En entrar, marcats els 4 últims.
//   Fins a 8 anys triats: barres per mes, un color per any (sempre el mateix color per a cada any, encara que se'n triïn d'altres)
//   i llegenda amb el total. Més de 8 anys (o «Tots» amb molts): una barra per any amb el total, perquè no hi ha prou colors.
//   A sota, sempre la taula dels anys triats amb tots els mesos.
declare(strict_types=1);

/** HTML del gràfic d'un client o proveïdor. $taula: albcab (vendes), facmc (compres) o t21cab (tiquets de la botiga $cod); $titol: què es compta.
 *  2.537 (l'usuari: «una carpeta amb el consum amb barres dels últims 4 anys»): la pestanya es diu Estadística (l'usuari), amb els anys de costat.
 *  2.538 (l'usuari: «les tendes sortiran dels tiquets»): si el client és el d'una botiga (t49ten.em_cli), els tiquets de la botiga dels 4 últims anys. */
function grafic_anys(string $taula, int $cod, string $titol): string {
    if (!in_array($taula, ['albcab', 'facmc', 't21cab'], true)) return '';
    // 2.540 (l'usuari), dues marques a Clients; cada fila va amb què és i la sèrie, i grafic_anys.js en tria:
    //   «A»: marcada, només la sèrie A; sense marcar, A + B (totes les sèries).
    //   «Albarans»: marcada, els albarans; sense marcar, les factures (a les botigues, els tiquets). Mai sumats entre ells: res es compta dos cops.
    //   Què: a = albarans · f = factures · t = tiquets · '' = compres (Proveïdors, sense marques).
    //   2.542 (l'usuari: «total únic»): els TIQUETS no tenen A ni B: un sol total amb tot el que porta cada tiquet (tpv_tot + tpv_tmon + tpv_tot1, que el tpvwin
    //   guarda a part) i el veu tothom. Les botigues en PROVES (t49ten.em_real <> 1) només porten l'avís.
    //   La sèrie privada (B) només s'envia a qui té el permís (veu_serie).
    $dades = []; $bot = []; $prv = []; $mal = false;   // dades: "què|sèrie|any" => [mes => import]
    $posa = function (string $k, array $rs) use (&$dades): void {
        foreach ($rs as $x) { $se = strtoupper(trim((string)($x['s'] ?? ''))); if ($k !== '') { if ($k !== 't' && $se === SERIE_PRIVADA && !veu_serie()) continue; }
            $c = $k . '|' . $se . '|' . (int)$x['a']; $dades[$c][(int)$x['m']] = round(($dades[$c][(int)$x['m']] ?? 0) + (float)$x['t'], 2); }
    };
    try {
        $bot = $taula === 't21cab' ? [$cod] : []; if ($taula === 'albcab' && $cod > 0) $bot = array_map('intval', array_column(q('SELECT em_cod FROM t49ten WHERE em_cli = ? AND em_cod > 0', [$cod]), 'em_cod'));
        if ($bot) {
            if (!web_real()) { botiga_real_col(); $prv = array_map('intval', array_column(q('SELECT em_cod FROM t49ten WHERE COALESCE(em_real, 0) <> 1 AND em_cod IN (' . implode(',', $bot) . ')'), 'em_cod')); }
            $t1 = q1("SELECT 1 x FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 't21cab' AND column_name = 'tpv_tot1'") ? ' + COALESCE(tpv_tot1, 0)' : '';
            $posa('t', q('SELECT YEAR(tpv_fec) a, MONTH(tpv_fec) m, SUM(COALESCE(tpv_tot, 0) + COALESCE(tpv_tmon, 0)' . $t1 . ') t FROM t21cab WHERE tienda IN (' . implode(',', $bot) . ') AND tpv_fec BETWEEN ? AND ? GROUP BY YEAR(tpv_fec), MONTH(tpv_fec)', [(any_actual() - 3) . '-01-01', any_actual() . '-12-31']));
        }
        if ($taula === 'facmc') $posa('', q('SELECT `any` a, MONTH(alb_fec) m, SUM(alb_pts) t FROM facmc WHERE alb_cli = ? AND alb_fec IS NOT NULL GROUP BY `any`, MONTH(alb_fec)', [$cod]));
        if ($taula === 'albcab') {
            $posa('a', q('SELECT alb_serie s, `any` a, MONTH(alb_fec) m, SUM(alb_pts) t FROM albcab WHERE alb_cli = ? AND alb_fec IS NOT NULL GROUP BY alb_serie, `any`, MONTH(alb_fec)', [$cod]));
            if (!$bot) $posa('f', q('SELECT alb_serie s, `any` a, MONTH(alb_fec) m, SUM(alb_pts) t FROM faccabc WHERE alb_cli = ? AND alb_fec IS NOT NULL GROUP BY alb_serie, `any`, MONTH(alb_fec)', [$cod]));
        }
    } catch (Throwable $e) { error_log('erpweb grafic_anys: ' . $e->getMessage()); $mal = true; }
    if ($mal) return '<p class="err">' . h(t('No s\'ha pogut llegir l\'estadística. Torna-ho a provar.')) . '</p>';   // mai un total a mitges
    $actual = any_actual();
    $ultims = range($actual - 3, $actual);                  // marcats en entrar (encara que algun estigui buit)
    $js = []; $tots = $ultims;
    foreach ($dades as $c => $mm) { [$k, $se, $a] = explode('|', (string)$c); $tots[] = (int)$a; $ms = []; for ($m = 1; $m <= 12; $m++) $ms[] = $mm[$m] ?? 0; $js[] = ['k' => $k, 's' => $se, 'a' => (int)$a, 'm' => $ms]; }
    $tots = array_values(array_unique($tots)); sort($tots);

    $h = '<div class="ganys" data-base="' . ($taula === 'facmc' ? '' : ($bot ? 't' : 'f')) . '" data-g="' . h(json_encode($js)) . '" data-anys="' . h(implode(',', $tots)) . '" data-ultims="' . h(implode(',', $ultims)) . '"'
       . ' data-tx="' . h(json_encode(['max' => t('màx.'), 'any' => t('Any'), 'tot' => t('Total'), 'cap' => t('Tria algun any.'), 'a' => t('Albarans'), 'f' => t('Factures'), 't' => t('Tiquets'), 'mes' => ['Gen', 'Feb', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Des']])) . '">';
    // (l'usuari: sense barres de desplaçament) el gràfic O la taula, que omple tota la pestanya
    $h .= '<div class="gsel"><div class="gtit"><span class="mut">' . h(t($titol)) . '</span>'
        . '<button type="button" class="sec on" data-vista="g" aria-pressed="true">📊 ' . h(t('Gràfic')) . '</button>'
        . '<button type="button" class="sec" data-vista="t" aria-pressed="false">📋 ' . h(t('Taula')) . '</button></div>'
        . '<div class="gfil"><fieldset class="caixeta fila"><legend>' . h(t('Any')) . '</legend><label class="k"><input type="checkbox" class="gTots"> ' . h(t('Tots')) . '</label>';
    foreach ($tots as $a) $h .= '<label class="k"><input type="checkbox" class="gAny" value="' . $a . '"' . (in_array($a, $ultims, true) ? ' checked' : '') . '> ' . $a . '</label>';
    $h .= '</fieldset>';
    if ($taula !== 'facmc') {
        $marca = fn(string $c, string $tx, string $aj): string => '<label class="k" title="' . h(t($aj)) . '"><input type="checkbox" class="' . $c . '"> ' . h(t($tx)) . '</label>';
        $m = (!$bot && veu_serie() ? $marca('gSerA', 'Sèrie A', 'Marcada: només la sèrie A. Sense marcar: A + B.') : '')
           . ($taula === 'albcab' ? $marca('gAlb', 'Albarans', $bot ? 'Marcada: albarans. Sense marcar: tiquets.' : 'Marcada: albarans. Sense marcar: factures.') : '');
        if ($m !== '') $h .= '<fieldset class="caixeta fila"><legend>' . h(t('Marques')) . '</legend>' . $m . '<span class="mut gque"></span></fieldset>';
        if ($prv) $h .= '<b style="align-self:center;background:#ffe08a;color:#000;border-radius:8px;padding:4px 10px">' . h(t('Botiga en PROVES')) . (count($bot) > 1 ? ' (' . h(implode(', ', $prv)) . ')' : '') . '</b>';
    }
    $h .= '</div></div><div class="gvista"></div><div class="rej gtaula" hidden></div></div>';
    $h .= '<script src="assets/grafic_anys.js?v=' . h(rawurlencode(ERP_VERSION)) . '"></script>';
    return $h;
}
