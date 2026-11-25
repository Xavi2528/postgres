<?php
// 25/11/2026 (l'usuari): pestanya Gràfic de Clients i Proveïdors: el consum per anys, amb «Últims 4 anys» o «Tots».
//   Últims 4 anys: barres per mes, un color per any (paleta fixa, sempre en el mateix ordre) i llegenda amb el total de cada any.
//   Tots: una barra per any (el total), perquè amb molts anys no hi hauria prou colors. A sota, sempre la taula amb tots els mesos.
declare(strict_types=1);

/** HTML del gràfic d'un client o proveïdor. $taula: albcab (vendes) o facmc (compres); $titol: què es compta. */
function grafic_anys(string $taula, int $cod, string $titol): string {
    if (!in_array($taula, ['albcab', 'facmc'], true)) return '';
    $dades = [];   // any => [mes => import]
    try {
        foreach (q("SELECT `any` a, MONTH(alb_fec) m, SUM(alb_pts) t FROM `$taula` WHERE alb_cli = ? AND alb_fec IS NOT NULL GROUP BY `any`, MONTH(alb_fec) ORDER BY `any`", [$cod]) as $x)
            $dades[(int)$x['a']][(int)$x['m']] = (float)$x['t'];
    } catch (Throwable $e) { error_log('erpweb grafic_anys: ' . $e->getMessage()); }
    $actual = any_actual();
    $anysTots = array_keys($dades);
    $ultims = range($actual - 3, $actual);                  // sempre els 4 últims (encara que algun estigui buit)
    $tots = array_values(array_unique(array_merge($anysTots, $ultims))); sort($tots);
    $tot = fn(int $a) => array_sum($dades[$a] ?? []);
    $eur = fn(float $v) => number_format($v, 2, ',', '.') . ' €';
    $noms = ['Gen', 'Feb', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Des'];
    $COLORS = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100'];   // del més antic al més nou dels 4 (paleta validada, ordre fix)

    $h = '<div class="ganys">';
    $h .= '<div class="gsel" role="group" aria-label="' . h(t('Anys')) . '"><span class="mut">' . h(t($titol)) . '</span>'
        . '<button type="button" class="sec on" data-g="4" aria-pressed="true">' . h(t('Últims 4 anys')) . '</button>'
        . '<button type="button" class="sec" data-g="tots" aria-pressed="false">' . h(t('Tots')) . '</button></div>';

    // ---- Últims 4 anys: per mes, un color per any ----
    $max = 0.0; foreach ($ultims as $a) foreach (($dades[$a] ?? []) as $v) $max = max($max, $v); $max = $max ?: 1;
    $h .= '<div class="gv" data-v="4"><div class="gley">';
    foreach ($ultims as $i => $a) $h .= '<span><i style="background:' . $COLORS[$i] . '"></i><b>' . $a . '</b> ' . $eur($tot($a)) . '</span>';
    $h .= '</div><div class="gmax mut">' . h(t('màx.')) . ' ' . $eur($max) . '</div><div class="grafic g4">';
    for ($m = 1; $m <= 12; $m++) {
        $h .= '<div class="mes"><div class="bars">';
        foreach ($ultims as $i => $a) { $v = $dades[$a][$m] ?? 0.0;
            $h .= '<span style="height:' . round($v / $max * 100, 1) . '%;background:' . $COLORS[$i] . '" title="' . h($noms[$m - 1] . ' ' . $a . ': ' . $eur($v)) . '"></span>'; }
        $h .= '</div><small>' . $noms[$m - 1] . '</small></div>';
    }
    $h .= '</div></div>';

    // ---- Tots: el total de cada any ----
    $maxA = 0.0; foreach ($tots as $a) $maxA = max($maxA, $tot($a)); $maxA = $maxA ?: 1;
    $h .= '<div class="gv" data-v="tots" hidden><div class="grafic gtots" style="grid-template-columns:repeat(' . max(1, count($tots)) . ',1fr)">';
    foreach ($tots as $a) { $v = $tot($a);
        $h .= '<div class="bar" title="' . h($a . ': ' . $eur($v)) . '"><em>' . ($v ? number_format($v, 0, ',', '.') : '') . '</em><span style="height:' . round($v / $maxA * 100, 1) . '%"></span><small>' . $a . '</small></div>'; }
    $h .= '</div></div>';

    // ---- Taula: anys × mesos (la vista accessible, amb tots els números) ----
    $h .= '<div class="rej gtaula"><table><thead><tr><th>' . h(t('Any')) . '</th>';
    foreach ($noms as $n) $h .= '<th class="n">' . $n . '</th>';
    $h .= '<th class="n">' . h(t('Total')) . '</th></tr></thead><tbody>';
    foreach (array_reverse($tots) as $a) {
        $h .= '<tr' . (in_array($a, $ultims, true) ? '' : ' class="gvell" hidden') . '><td><b>' . $a . '</b></td>';
        for ($m = 1; $m <= 12; $m++) { $v = $dades[$a][$m] ?? 0.0; $h .= '<td class="n">' . ($v ? number_format($v, 2, ',', '.') : '') . '</td>'; }
        $h .= '<td class="n"><b>' . number_format($tot($a), 2, ',', '.') . '</b></td></tr>';
    }
    $h .= '</tbody></table></div></div>';
    $h .= '<script>(function () { var g = document.currentScript.previousElementSibling;
  g.querySelectorAll(".gsel button").forEach(function (b) { b.addEventListener("click", function () { var tots = b.dataset.g === "tots";
    g.querySelectorAll(".gsel button").forEach(function (x) { x.classList.toggle("on", x === b); x.setAttribute("aria-pressed", x === b ? "true" : "false"); });
    g.querySelectorAll(".gv").forEach(function (v) { v.hidden = (v.dataset.v === "tots") !== tots; });
    g.querySelectorAll("tr.gvell").forEach(function (r) { r.hidden = !tots; }); }); }); })();</script>';
    return $h;
}
