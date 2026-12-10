<?php
// 2.594 (08/12/2026, l'usuari, dibuix: «trabajamos con el menú central, al abrir menús esta pantalla se llena»): MENÚ PER FRANGES.
// Franja → carpeta → opció, i cada una amb el seu número («un acceso de teclado abreviado»; 2.595: «con ctrl i números»): Ctrl + 1-2-1 = Vendes › Albarà › Albarans de Venda.
// 2.597 (l'usuari: «cuando estemos en submenús, todo en medio con menús más grandes»): en obrir una franja o una carpeta només es veu aquell submenú, al mig,
//   amb les icones grosses i, a la cantonada, quantes pantalles queden fins al programa (carpeta = 2, opció = 1).
// Esc, a qualsevol pantalla, torna una pantalla enrere (2.604); al menú general, Esc = sortir del programa (assets/franges.js i erp.js).
// 2.625: és el menú de tothom (ja no es tria). El d'abans només surt si aquest fallés (marc, inc/menu.php).
declare(strict_types=1);

// Cada opció és la pàgina tal com és a MENUS (el text surt d'allà) o 'pàgina|text' si se'n vol un altre. Com a molt 9 per nivell.
// L'ordre d'aquí fa els números: si es canvia, canvien les dreceres. Una opció nova de MENUS que no sigui aquí surt sola a General › Altres.
const FRANGES = [
    'Vendes' => [
        'Previsió' => ['comanda.php?nou=1', 'generar_com.php', 'previsio.php', 'plantilles.php', 'llistplan.php'],
        'Albarà' => ['albara.php?nou=1', 'generar.php', 'llistalb.php', 'comprova.php', 'ordre.php'],   // 2.634: nit.php, a Producció
        'Factura' => ['factura.php', 'generar_fac.php?m=pend', 'llistalb.php?doc=fac', 'cobrament.php']],
    'Botigues' => [
        'Botigues' => ['botigues.php', 'botiga.php', 'pantalles.php', 'imatges.php', 'informes_vendes.php?inf=stock', 'llistdesp.php', 'informes_vendes.php?inf=albmag', 'prevbotigues.php', 'resum_ia.php'],   // 2.635: Resum del dia amb IA
        'Encàrrecs' => ['encarrecs.php|Encàrrecs Botigues', 'encarrecs_display.php', 'encarrecs_llistat.php', 'diada_llistat.php', 'botiga_web.php'],
        'Caixa i Z' => ['llistz.php', 'informes_vendes.php?inf=locz', 'cobbotigues.php', 'tresoreria.php', 'tresoreria.php?m=des', 'informes_vendes.php?inf=mov', 'informes_vendes.php?inf=caixa', 'informes_vendes.php?inf=iva', 'informes_vendes.php?inf=tiq'],
        'Missatges' => ['missatges.php?nou=1', 'missatges.php', 'missatges.php?m=resp'],
        'Presència' => ['informes_vendes.php?inf=pres', 'presencia.php']],
    'Compres' => [
        'Comandes' => ['compra.php?t=com', 'llistalb.php?doc=com'],
        'Albarà' => ['compra.php?t=alb', 'llistalb.php?doc=albc', 'incidencies.php'],
        'Factura' => ['compra.php?t=fac', 'llistalb.php?doc=facc']],
    'Producció' => [
        'Producció' => ['produccio.php', 'fabricacio.php?m=info', 'llistfab.php', 'fabricacio.php?m=dev', 'fabricacio.php?m=inc', 'fabricacio.php?m=enc', 'nit.php'],   // 2.634 (l'usuari): Impressió de la nit, a Producció (al final: no canvien les dreceres)
        'Repartiment' => ['produccio.php?m=rep', 'fabricacio.php?m=car', 'repart.php?m=rep', 'repart.php?m=com'],
        'Fórmules' => ['formula.php', 'formula_llistat.php', 'formula_info.php', 'formula_despeses.php', 'formula_est.php', 'formula_grups.php', 'mesures.php'],
        'Etiquetes' => ['etiquetes.php'],
        'Magatzem' => ['materia.php', 'fitxes_tpv.php?t=galm', 'inventari.php', 'estoc.php?m=stock', 'estoc.php?m=mov', 'lots.php?m=cerca', 'lots.php?m=lot', 'lots.php?m=traz'],
        'APPCC' => ['appcc.php?m=conf', 'appcc.php?m=cat', 'appcc.php?m=llist']],
    'Comptabilitat' => [
        'Assentaments' => ['apunts.php', 'predefinits.php', 'utilapunts.php', 'diari.php', 'comptes.php?m=major', 'subcomptes.php', 'doccompta.php', 'extracte.php'],
        'Balanç' => ['comptes.php?m=sumes', 'informes.php?m=tes', 'analitica.php', 'tancament.php'],
        'Cobrar i pagar' => ['cobpag.php', 'cobrament.php', 'recollides.php'],
        'Impostos' => ['llibreiva.php', 'llistgen.php', 'irpf.php', 'holding_fiscal.php'],
        'Altres' => ['predefinits.php?llistat=1', 'modmajor.php', 'conceptes.php'],
        'Grup' => ['holding_ops.php', 'holding_grup.php']],   // 2.627: només surt a una societat holding
    'Estadística' => [
        'Vendes' => ['resum.php', 'costos.php?m=ll', 'costos.php?m=res', 'infanu.php'],
        'Botigues' => ['informes_vendes.php?inf=art', 'informes_vendes.php?inf=artdia', 'informes_vendes.php?inf=hor', 'informes_vendes.php?inf=horset', 'informes_vendes.php?inf=ben', 'informes_vendes.php?inf=anual', 'vendev.php', 'informes_vendes.php?inf=esttiq', 'informes_vendes.php?inf=caixer'],
        'Compres' => ['compranu.php'],
        'Producció' => ['setmana.php', 'formula_est.php']],
    'General' => [
        'Fitxes' => ['articles.php', 'clients.php', 'proveidors.php', 'treballadors.php', 'fitxes_tpv.php'],
        'Empresa' => ['empresa.php', 'actius.php?v=treb', 'registre.php', 'empresa.php?fitxa=1', 'avisos_inc.php?menu=1', 'treballs.php'],
        'Terminals' => ['terminal.php', 'terminal.php?codiinst=1', 'impressores.php', 'formats.php'],
        'Utilitats' => ['facwin.php', 'tpvwin.php', 'facwin.php|Actualitzar dades de FACWIN', 'pdfs.php', 'espai.php', 'menus_imp.php']],
];

// 2.597: la icona gran de cada opció als submenús (ICONES_F o ICONOS d'inc/menu.php), per pàgina. La que no hi és: 'llistat'.
const FRANGES_ICONES = [
    'comanda.php' => 'compra', 'generar_com.php' => 'calendari', 'previsio.php' => 'estadistica', 'plantilles.php' => 'viatge', 'albara.php' => 'albara', 'generar.php' => 'copiar', 'ordre.php' => 'proveidors', 'nit.php' => 'imprimir',
    'factura.php' => 'factura', 'generar_fac.php' => 'copiar', 'cobrament.php' => 'cobrament', 'botigues.php' => 'tresoreria', 'botiga.php' => 'clients', 'pantalles.php' => 'pantalla', 'imatges.php' => 'obrir', 'prevbotigues.php' => 'com_pend',
    'encarrecs.php' => 'calendari', 'encarrecs_display.php' => 'pantalla', 'botiga_web.php' => 'ftp', 'cobbotigues.php' => 'cobrament', 'tresoreria.php' => 'euro', 'missatges.php' => 'email', 'presencia.php' => 'treb_actius',
    'informes_vendes.php?inf=pres' => 'treb_actius', 'informes_vendes.php' => 'estadistica', 'compra.php' => 'compra', 'compra.php?t=alb' => 'albara', 'compra.php?t=fac' => 'factura', 'incidencies.php' => 'incid_treb',
    'produccio.php' => 'article', 'produccio.php?m=rep' => 'proveidors', 'fabricacio.php' => 'article', 'fabricacio.php?m=inc' => 'incid_treb', 'fabricacio.php?m=car' => 'proveidors', 'repart.php' => 'proveidors',
    'formula.php' => 'article', 'formula_est.php' => 'estadistica', 'formula_despeses.php' => 'euro', 'formula_grups.php' => 'obrir', 'mesures.php' => 'eines', 'etiquetes.php' => 'etiqueta', 'materia.php' => 'article', 'inventari.php' => 'albara',
    'estoc.php' => 'estadistica', 'lots.php' => 'qr', 'appcc.php' => 'ok', 'apunts.php' => 'apunt', 'predefinits.php' => 'apunt', 'predefinits.php?llistat=1' => 'llistat', 'utilapunts.php' => 'eines', 'diari.php' => 'llibre_jornada',
    'comptes.php' => 'major', 'subcomptes.php' => 'major', 'doccompta.php' => 'copiar', 'extracte.php' => 'cobrament', 'informes.php' => 'tresoreria', 'analitica.php' => 'estadistica', 'tancament.php' => 'clau_term', 'cobpag.php' => 'cobrament',
    'recollides.php' => 'euro', 'llibreiva.php' => 'llibre_jornada', 'modmajor.php' => 'major', 'conceptes.php' => 'concepte_jornada', 'resum.php' => 'estadistica', 'costos.php' => 'estadistica', 'infanu.php' => 'estadistica', 'vendev.php' => 'estadistica', 'resum_ia.php' => 'estadistica',
    'compranu.php' => 'estadistica', 'setmana.php' => 'calendari', 'articles.php' => 'article', 'clients.php' => 'clients', 'proveidors.php' => 'proveidors', 'treballadors.php' => 'treb_actius', 'fitxes_tpv.php' => 'eines', 'empresa.php' => 'tresoreria',
    'actius.php' => 'treb_actius', 'avisos_inc.php' => 'incid_treb', 'treballs.php' => 'llibre_jornada', 'registre.php' => 'llibre_jornada', 'terminal.php' => 'pantalla', 'terminal.php?codiinst=1' => 'pc_nou', 'impressores.php' => 'imprimir', 'formats.php' => 'imprimir', 'menus_imp.php' => 'imprimir',
    'holding_ops.php' => 'cobrament', 'holding_grup.php' => 'tresoreria', 'holding_fiscal.php' => 'llibre_jornada', 'facwin.php' => 'refrescar', 'tpvwin.php' => 'ftp', 'pdfs.php' => 'pdf', 'espai.php' => 'eines',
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
    $q = fn(int $n): string => '<small class="frq">' . $n . ' ' . h(t($n === 1 ? 'pantalla' : 'pantalles')) . '</small>';
    $i = 0;
    foreach (franges() as $franja => $carpetes) {
        $i++; $j = 0; $caps = ''; $cos = '';
        foreach ($carpetes as $carpeta => $ops) {
            $j++; $n = 0;
            $caps .= '<button type="button" class="frc" data-c="' . $j . '" aria-expanded="false">' . $k($j) . $q(2) . $carp . '<span>' . h(t($carpeta)) . '</span></button>';
            $cos .= '<div class="frops" data-c="' . $j . '" hidden>';
            foreach ($ops as [$txt, $p]) {
                $n++; $ic = $q(1) . icona_f(FRANGES_ICONES[$p] ?? FRANGES_ICONES[(string)strtok($p, '?')] ?? 'llistat', 48);
                $cos .= pot_entrar($p) ? '<a class="fro" data-o="' . $n . '" href="' . h($p) . '">' . $k($n) . $ic . '<span>' . h(t($txt)) . '</span></a>'
                                       : '<span class="fro off" data-o="' . $n . '" title="' . h(t('Sense permís')) . '">' . $k($n) . $ic . '<span>' . h(t($txt)) . '</span></span>';
            }
            $cos .= '</div>';
        }
        echo '<section class="fr" data-f="' . $i . '"><button type="button" class="frnom">' . $k($i) . '<b class="frtor" title="' . h(t('Tornar')) . '">←</b><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" class="ico">' . (ICONES_MENU[$franja === 'Botigues' ? 'Botigues Caixa' : $franja] ?? ICONOS[['Compres' => 'compra', 'Estadística' => 'estadistica'][$franja] ?? ''] ?? '') . '</svg><span>' . h(t($franja)) . '</span><span class="frruta"></span></button><div class="frcar">' . $caps . '</div>' . $cos . '</section>';
    }
    echo '<div class="fr buida" aria-hidden="true"></div></nav>'   // 2.595 (l'usuari): una franja buida de reserva, i fora la línia de tecles de sota
       . '<script src="assets/franges.js?v=' . rawurlencode(ERP_VERSION) . '"></script>';
}
/** El marc: la línia de l'empresa, l'usuari i l'exercici (amb una pantalla oberta només queda la línia de l'empresa) i la zona central. */
function marc_franges(string $p): void {
    html_inici('Oficina', 'marc franges' . ($p !== 'inici.php' ? ' obert' : ''));
    $f = null; try { $f = ficha_empresa(); } catch (Throwable $e) {}
    $pend = pot_entrar('terminal.php') ? terminals_pendents() : 0;
    $avis = pot_entrar('terminal.php') ? '<button type="button" class="avis-term" id="avisTerm"' . ($pend ? '' : ' hidden') . '>⚠ ' . h(t('Aparells esperant autorització')) . ': <span id="avisTermN">' . $pend . '</span></button>' : '';
    echo '<link rel="stylesheet" href="assets/franges.css?v=' . rawurlencode(ERP_VERSION) . '">'
       . '<header class="titol"><b>' . h(empresa_actual() . ' - ' . ($f['em_nom'] ?? '(sense empresa)') . ' - ' . any_actual() . capcalera_qui()) . '</b>' . $avis . avis_web_boto() . avis_inc_boto() . '<span class="sp"></span><span class="ptitol" id="ptitol" hidden></span>'
       . '<button type="button" class="fresc" id="fresc"><kbd>Esc</kbd> ' . h(t('Enrere')) . '</button>'
       . '<span class="hbase" title="' . h(t('Base de dades amb què treballa aquesta Oficina') . ': ' . (string)cfg('base')) . '">' . h(base_nom()) . (web_real() ? '' : ' · ' . h(t('PROVES'))) . '</span></header>';
    // 2.636 (l'usuari: «añade un botón en el menú general»): el micròfon (assets/veu.js): «resum d'ahir» o el nom d'una opció del menú
    $veuMsg = ['escolto' => t('T\'escolto... Digues «resum d\'ahir» o el nom d\'una opció.'), 'fent' => t('La IA està escrivint el resum... (uns segons)'),
               'noentes' => t('No t\'he entès: «%s». Digues «resum» o el nom d\'una opció del menú.'), 'res' => t('No he sentit res.'),
               'micro' => t('Cal deixar fer servir el micròfon (icona de la barra d\'adreces del navegador).'), 'nonav' => t('Aquest navegador no pot escoltar: fes servir Chrome o Edge.'),
               'error' => t('No ha funcionat. Torna-ho a provar.'), 'sensepermis' => t('No tens permís per al Resum del dia.')];
    $veu = '<span class="veuest" id="veuest" role="status" hidden></span><button type="button" class="bveu" id="bveu" data-lang="' . (idioma() === 'ca' ? 'ca-ES' : 'es-ES') . '" data-resum="' . (pot_entrar('resum_ia.php') ? '1' : '') . '"'
         . ' data-msg="' . h(json_encode($veuMsg, JSON_UNESCAPED_UNICODE)) . '" title="' . h(t('Parlar amb el programa: «resum d\'ahir», «clients»... Si està parlant, el fa callar.')) . '">'
         . '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3" fill="currentColor"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M8 21h8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>'
         . '<span>' . h(t('Veu')) . '</span></button>';
    echo '<div class="frbar"><b>' . h(t('Menú general')) . '</b><small>Ctrl + ' . h(t('número')) . '</small><span class="sp"></span>' . $veu . boto_usuari()
       . '<button type="button" class="bsurt" id="frsurt" title="' . h(t('Sortir')) . ' (Esc)">' . icona_f('sortir', 26) . '<span>' . h(t('Sortir')) . '</span></button>'   // 2.626 (l'usuari): a tots els menús, una icona de Sortir (fa el mateix que Esc)
       . '<form class="exercici" method="post" action="index.php" target="_top"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="p" id="pactual" value="' . h($p) . '"><label>' . h(t('Exercici')) . '<select name="cambiar_any" onchange="this.form.submit()">';
    $anys = []; try { $anys = anys_empresa(empresa_actual()); } catch (Throwable $e) {}
    if (!in_array(any_actual(), $anys, true)) array_unshift($anys, any_actual());
    foreach ($anys as $a) echo '<option' . ($a === any_actual() ? ' selected' : '') . '>' . $a . '</option>';
    echo '</select></label></form></div><iframe name="pantalla" id="pantalla" title="Pantalla" src="' . h($p) . '"></iframe>';
    peu();
    echo '<script src="assets/veu.js?v=' . rawurlencode(ERP_VERSION) . '"></script>';
    echo '<script>document.getElementById("frsurt").addEventListener("click", function () { var f = null; try { f = document.getElementById("pantalla").contentWindow.erpMenuSortir; } catch (e) {} if (f) f(); else document.getElementById("busuari").click(); });</script>';
    marc_fi();
}
