<?php
// 2.594 (08/12/2026, l'usuari, dibuix: «trabajamos con el menú central, al abrir menús esta pantalla se llena»): MENÚ PER FRANGES, en proves.
// Franja → carpeta → opció, i cada una amb el seu número («un acceso de teclado abreviado»): 1-2-1 = Vendes › Albarà › Albarans de Venda.
// Esc, a qualsevol pantalla, torna al menú general; al menú general, Esc = sortir del programa (assets/franges.js i erp.js).
// Es tria amb el botó de la capçalera (galeta erp_disseny = franges). Els altres menús no es toquen.
declare(strict_types=1);

// Cada opció és la pàgina tal com és a MENUS (el text surt d'allà) o 'pàgina|text' si se'n vol un altre. Com a molt 9 per nivell.
// L'ordre d'aquí fa els números: si es canvia, canvien les dreceres. Una opció nova de MENUS que no sigui aquí surt sola a General › Altres.
const FRANGES = [
    'Vendes' => [
        'Previsió' => ['comanda.php?nou=1', 'previsio.php', 'plantilles.php', 'llistplan.php'],
        'Albarà' => ['albara.php?nou=1', 'generar.php', 'llistalb.php', 'comprova.php', 'ordre.php', 'nit.php'],
        'Factura' => ['factura.php', 'generar_fac.php?m=pend', 'llistalb.php?doc=fac', 'cobrament.php']],
    'Botigues' => [
        'Botigues' => ['botigues.php', 'botiga.php', 'pantalles.php', 'imatges.php', 'informes_vendes.php?inf=stock', 'llistdesp.php', 'informes_vendes.php?inf=albmag', 'prevbotigues.php'],
        'Encàrrecs' => ['encarrecs.php|Encàrrecs Botigues', 'encarrecs_display.php', 'encarrecs_llistat.php', 'diada_llistat.php', 'botiga_web.php'],
        'Caixa i Z' => ['llistz.php', 'informes_vendes.php?inf=locz', 'cobbotigues.php', 'tresoreria.php', 'tresoreria.php?m=des', 'informes_vendes.php?inf=mov', 'informes_vendes.php?inf=caixa', 'informes_vendes.php?inf=iva', 'informes_vendes.php?inf=tiq'],
        'Missatges' => ['missatges.php?nou=1', 'missatges.php', 'missatges.php?m=resp'],
        'Presència' => ['informes_vendes.php?inf=pres', 'presencia.php']],
    'Compres' => [
        'Comandes' => ['compra.php?t=com', 'llistalb.php?doc=com'],
        'Albarà' => ['compra.php?t=alb', 'llistalb.php?doc=albc', 'incidencies.php'],
        'Factura' => ['compra.php?t=fac', 'llistalb.php?doc=facc']],
    'Producció' => [
        'Producció' => ['produccio.php', 'fabricacio.php?m=info', 'llistfab.php', 'fabricacio.php?m=dev', 'fabricacio.php?m=inc', 'fabricacio.php?m=enc'],
        'Repartiment' => ['produccio.php?m=rep', 'fabricacio.php?m=car', 'repart.php?m=rep', 'repart.php?m=com'],
        'Fórmules' => ['formula.php', 'formula_llistat.php', 'formula_info.php', 'formula_despeses.php', 'formula_est.php', 'formula_grups.php', 'mesures.php'],
        'Etiquetes' => ['etiquetes.php'],
        'Magatzem' => ['materia.php', 'fitxes_tpv.php?t=galm', 'inventari.php', 'estoc.php?m=stock', 'estoc.php?m=mov', 'lots.php?m=lot', 'lots.php?m=traz'],
        'APPCC' => ['appcc.php?m=conf', 'appcc.php?m=cat', 'appcc.php?m=llist']],
    'Comptabilitat' => [
        'Assentaments' => ['apunts.php', 'predefinits.php', 'utilapunts.php', 'diari.php', 'comptes.php?m=major', 'subcomptes.php', 'doccompta.php', 'extracte.php'],
        'Balanç' => ['comptes.php?m=sumes', 'informes.php?m=tes', 'analitica.php', 'tancament.php'],
        'Cobrar i pagar' => ['cobpag.php', 'cobrament.php', 'recollides.php'],
        'Impostos' => ['llibreiva.php', 'llistgen.php', 'irpf.php'],
        'Altres' => ['predefinits.php?llistat=1', 'modmajor.php', 'conceptes.php']],
    'Estadística' => [
        'Vendes' => ['resum.php', 'costos.php?m=ll', 'costos.php?m=res', 'infanu.php'],
        'Botigues' => ['informes_vendes.php?inf=art', 'informes_vendes.php?inf=artdia', 'informes_vendes.php?inf=hor', 'informes_vendes.php?inf=horset', 'informes_vendes.php?inf=ben', 'informes_vendes.php?inf=anual', 'vendev.php', 'informes_vendes.php?inf=esttiq', 'informes_vendes.php?inf=caixer'],
        'Compres' => ['compranu.php'],
        'Producció' => ['setmana.php', 'formula_est.php']],
    'General' => [
        'Fitxes' => ['articles.php', 'clients.php', 'proveidors.php', 'treballadors.php', 'fitxes_tpv.php'],
        'Empresa' => ['empresa.php', 'actius.php?v=treb', 'registre.php', 'empresa.php?fitxa=1'],
        'Terminals' => ['terminal.php', 'terminal.php?codiinst=1', 'impressores.php', 'formats.php'],
        'Utilitats' => ['facwin.php', 'tpvwin.php', 'facwin.php|Actualitzar dades de FACWIN', 'pdfs.php', 'espai.php', 'menus_imp.php']],
];

/** Totes les opcions fetes dels menús de l'empresa: pàgina => text (la primera vegada que surt). Sense «Sortir» (és l'Esc). */
function franges_pagines(array $ops, array &$pg): void {
    foreach ($ops as $o) {
        if ($o === '-') continue;
        if (is_array($o[1] ?? null)) { franges_pagines($o[1], $pg); continue; }
        if (is_string($o[1] ?? null) && $o[1] !== 'salir.php' && !isset($pg[$o[1]])) $pg[$o[1]] = $o[0];
    }
}
/** El menú d'aquesta empresa: [franja => [carpeta => [[text, pàgina], ...]]]. Només el que és als seus menús (una holding en té menys). */
function franges(): array {
    $pg = []; foreach (menus() as $ops) franges_pagines($ops, $pg);
    $m = []; $vistes = [];
    foreach (FRANGES as $franja => $carpetes) foreach ($carpetes as $carpeta => $ops) foreach ($ops as $o) {
        [$p, $txt] = explode('|', $o, 2) + [1 => ''];
        if (!isset($pg[$p])) continue;
        $vistes[$p] = 1; $m[$franja][$carpeta][] = [$txt !== '' ? $txt : $pg[$p], $p];
    }
    foreach (array_diff_key($pg, $vistes) as $p => $txt) $m['General']['Altres'][] = [$txt, $p];
    return $m;
}
/** El menú central (inici.php). */
function franges_menu(): void {
    $k = fn(int $n): string => '<kbd>' . ($n <= 9 ? $n : '·') . '</kbd>';
    $carp = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M2 6h7l2 2h11v12H2z" fill="#f3cf7a" stroke="#8a5a1f" stroke-width="1.3" stroke-linejoin="round"/></svg>';
    echo '<link rel="stylesheet" href="assets/franges.css?v=' . rawurlencode(ERP_VERSION) . '"><nav class="frmenu" id="frmenu" aria-label="' . h(t('Menú general')) . '">';
    $i = 0;
    foreach (franges() as $franja => $carpetes) {
        $i++; $j = 0; $caps = ''; $cos = '';
        foreach ($carpetes as $carpeta => $ops) {
            $j++; $n = 0;
            $caps .= '<button type="button" class="frc" data-c="' . $j . '" aria-expanded="false">' . $k($j) . $carp . '<span>' . h(t($carpeta)) . '</span></button>';
            $cos .= '<div class="frops" data-c="' . $j . '" hidden>';
            foreach ($ops as [$txt, $p]) {
                $n++;
                $cos .= pot_entrar($p) ? '<a class="fro" data-o="' . $n . '" href="' . h($p) . '">' . $k($n) . '<span>' . h(t($txt)) . '</span></a>'
                                       : '<span class="fro off" data-o="' . $n . '" title="' . h(t('Sense permís')) . '">' . $k($n) . '<span>' . h(t($txt)) . '</span></span>';
            }
            $cos .= '</div>';
        }
        echo '<section class="fr" data-f="' . $i . '"><button type="button" class="frnom">' . $k($i) . '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" class="ico">' . (ICONES_MENU[$franja === 'Botigues' ? 'Botigues Caixa' : $franja] ?? ICONOS[['Compres' => 'compra', 'Estadística' => 'estadistica'][$franja] ?? ''] ?? '') . '</svg><span>' . h(t($franja)) . '</span></button><div class="frcar">' . $caps . '</div>' . $cos . '</section>';
    }
    echo '</nav><p class="frpeu" id="frpeu" role="status" data-f="' . h(t('Número de la franja')) . '" data-c="' . h(t('Número de la carpeta')) . '" data-o="' . h(t('Número de l\'opció')) . '" data-no="' . h(t('Sense permís')) . '">'
       . '<span>' . h(t('Tecles')) . ': <kbd>_</kbd><kbd>_</kbd><kbd>_</kbd></span><b></b><span class="sp"></span><span><kbd>⌫</kbd> ' . h(t('Un pas enrere')) . '</span><span><kbd>Esc</kbd> ' . h(t('Menú general / Sortir')) . '</span></p>'
       . '<script src="assets/franges.js?v=' . rawurlencode(ERP_VERSION) . '"></script>';
}
/** El marc: la línia de l'empresa, l'usuari i l'exercici (amb una pantalla oberta només queda la línia de l'empresa) i la zona central. */
function marc_franges(string $p): void {
    html_inici('Oficina', 'marc franges' . ($p !== 'inici.php' ? ' obert' : ''));
    $f = null; try { $f = ficha_empresa(); } catch (Throwable $e) {}
    $pend = pot_entrar('terminal.php') ? terminals_pendents() : 0;
    $avis = pot_entrar('terminal.php') ? '<button type="button" class="avis-term" id="avisTerm"' . ($pend ? '' : ' hidden') . '>⚠ ' . h(t('Aparells esperant autorització')) . ': <span id="avisTermN">' . $pend . '</span></button>' : '';
    echo '<link rel="stylesheet" href="assets/franges.css?v=' . rawurlencode(ERP_VERSION) . '">'
       . '<header class="titol"><b>' . h(empresa_actual() . ' - ' . ($f['em_nom'] ?? '(sense empresa)') . ' - ' . any_actual() . capcalera_qui()) . '</b>' . $avis . avis_web_boto() . '<span class="sp"></span><span class="ptitol" id="ptitol" hidden></span>'
       . '<button type="button" class="fresc" id="fresc"><kbd>Esc</kbd> ' . h(t('Menú general')) . '</button>' . boto_disseny()
       . '<span class="hbase" title="' . h(t('Base de dades amb què treballa aquesta Oficina') . ': ' . (string)cfg('base')) . '">' . h(base_nom()) . (web_real() ? '' : ' · ' . h(t('PROVES'))) . '</span></header>';
    echo '<div class="frbar"><b>' . h(t('Menú general')) . '</b><span class="sp"></span>' . boto_usuari()
       . '<form class="exercici" method="post" action="index.php" target="_top"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="p" id="pactual" value="' . h($p) . '"><label>' . h(t('Exercici')) . '<select name="cambiar_any" onchange="this.form.submit()">';
    $anys = []; try { $anys = anys_empresa(empresa_actual()); } catch (Throwable $e) {}
    if (!in_array(any_actual(), $anys, true)) array_unshift($anys, any_actual());
    foreach ($anys as $a) echo '<option' . ($a === any_actual() ? ' selected' : '') . '>' . $a . '</option>';
    echo '</select></label></form></div><iframe name="pantalla" id="pantalla" title="Pantalla" src="' . h($p) . '"></iframe>';
    peu();
    marc_fi();
}
