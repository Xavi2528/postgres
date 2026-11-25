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
        . '<button type="button" class="sec" data-g="tots" aria-pressed="false">' . h(t('Tots')) . '</button>'
        // (l'usuari) també es pot triar UN any: els 12 mesos d'aquell any
        . '<label class="gany">' . h(t('Any')) . ' <select aria-label="' . h(t('Any')) . '"><option value="">—</option>';
    foreach (array_reverse($tots) as $a) $h .= '<option value="' . $a . '">' . $a . '</option>';
    $h .= '</select></label></div>';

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

    // ---- Un any: els 12 mesos (un sol color) ----
    foreach ($tots as $a) {
        $maxM = max($dades[$a] ?? [0]) ?: 1;
        $h .= '<div class="gv" data-v="a' . $a . '" hidden><div class="gley"><span><i style="background:var(--ac)"></i><b>' . $a . '</b> ' . $eur($tot($a)) . '</span></div><div class="grafic gtots">';
        for ($m = 1; $m <= 12; $m++) { $v = $dades[$a][$m] ?? 0.0;
            $h .= '<div class="bar" title="' . h($noms[$m - 1] . ' ' . $a . ': ' . $eur($v)) . '"><em>' . ($v ? number_format($v, 0, ',', '.') : '') . '</em><span style="height:' . round($v / $maxM * 100, 1) . '%"></span><small>' . $noms[$m - 1] . '</small></div>'; }
        $h .= '</div></div>';
    }

    // ---- Taula: anys × mesos (la vista accessible, amb tots els números) ----
    $h .= '<div class="rej gtaula"><table><thead><tr><th>' . h(t('Any')) . '</th>';
    foreach ($noms as $n) $h .= '<th class="n">' . $n . '</th>';
    $h .= '<th class="n">' . h(t('Total')) . '</th></tr></thead><tbody>';
    foreach (array_reverse($tots) as $a) {
        $h .= '<tr data-a="' . $a . '"' . (in_array($a, $ultims, true) ? ' class="gult"' : ' hidden') . '><td><b>' . $a . '</b></td>';
        for ($m = 1; $m <= 12; $m++) { $v = $dades[$a][$m] ?? 0.0; $h .= '<td class="n">' . ($v ? number_format($v, 2, ',', '.') : '') . '</td>'; }
        $h .= '<td class="n"><b>' . number_format($tot($a), 2, ',', '.') . '</b></td></tr>';
    }
    $h .= '</tbody></table></div></div>';
    // vista: "4" (últims 4 anys), "tots" o "a2024" (un any). El desplegable no compta com a canvi de la fitxa (no és cap camp).
    $h .= '<script>(function () { var g = document.currentScript.previousElementSibling, s = g.querySelector(".gany select");
  function mostra(v) {
    g.querySelectorAll(".gsel button").forEach(function (x) { var on = x.dataset.g === v; x.classList.toggle("on", on); x.setAttribute("aria-pressed", on ? "true" : "false"); });
    if (v === "4" || v === "tots") s.value = "";
    g.querySelectorAll(".gv").forEach(function (x) { x.hidden = x.dataset.v !== v; });
    g.querySelectorAll(".gtaula tr[data-a]").forEach(function (r) { r.hidden = v === "tots" ? false : v === "4" ? !r.classList.contains("gult") : "a" + r.dataset.a !== v; }); }
  g.querySelectorAll(".gsel button").forEach(function (b) { b.addEventListener("click", function () { mostra(b.dataset.g); }); });
  ["input", "change"].forEach(function (e) { s.addEventListener(e, function (ev) { ev.stopPropagation(); if (e === "change") mostra(s.value ? "a" + s.value : "4"); }); }); })();</script>';
    return $h;
}
