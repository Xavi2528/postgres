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
        'Factura' => ['factura.php', 'generar_fac.php?m=pend', 'llistalb.php?doc=fac', 'cobrament.php'],
        'Clients' => ['clients.php|Clients de facturació', 'clients_botiga.php|Clients de botigues']],   // 2.855 (20/12/2026, l'usuari: «los clientes han de ir en la línea de ventas al final, después de factura; y los proveedores en compras después de factura»)
    'Botigues' => [
        'Botigues' => ['botiga.php', 'botigues.php', 'pantalles.php', 'imatges.php', 'informes_vendes.php?inf=stock', 'llistdesp.php', 'informes_vendes.php?inf=albmag', 'prevbotigues.php', 'resum_ia.php'],   // 2.635: Resum del dia amb IA · 2.727 (l'usuari): primer Botigues, segon Dia a dia
        'Encàrrecs' => ['encarrecs.php|Encàrrecs Botigues', 'encarrecs_display.php', 'encarrecs_llistat.php', 'diada_llistat.php', 'botiga_web.php'],
        'Caixa i Z' => ['llistz.php', 'informes_vendes.php?inf=locz', 'cobbotigues.php', 'tresoreria.php', 'tresoreria.php?m=des', 'informes_vendes.php?inf=mov', 'informes_vendes.php?inf=caixa', 'informes_vendes.php?inf=iva', 'informes_vendes.php?inf=tiq', 'informes_vendes.php?inf=cre'],   // 2.789.7: crèdits, al final (no canvien les dreceres)
        'Missatges' => ['missatges.php?nou=1', 'missatges.php', 'missatges.php?m=resp'],
        'Marketing' => ['marketing.php?m=camp|Campanyes', 'marketing.php?m=amics|Amics', 'marketing.php?m=est|Estadística'],   // 2.791 (l'usuari: «una carpeta de marketing» · «presencia pasarlo al 6 y poner marketing en el 5»)
        'Presència' => ['informes_vendes.php?inf=pres', 'presencia.php']],
    'Compres' => [
        'Comandes' => ['compra.php?t=com', 'llistalb.php?doc=com'],
        'Albarà' => ['compra.php?t=alb', 'llistalb.php?doc=albc', 'incidencies.php'],
        'Factura' => ['compra.php?t=fac', 'llistalb.php?doc=facc'],
        'Proveïdors' => ['proveidors.php']],
    'Producció' => [
        'Producció' => ['produccio.php', 'fabricacio.php?m=info', 'llistfab.php', 'fabricacio.php?m=dev', 'fabricacio.php?m=inc', 'fabricacio.php?m=enc', 'nit.php'],   // 2.634 (l'usuari): Impressió de la nit, a Producció (al final: no canvien les dreceres)
        'Repartiment' => ['produccio.php?m=rep', 'fabricacio.php?m=car', 'repart.php?m=rep', 'repart.php?m=com'],
        'Fórmules' => ['formula.php', 'formula_llistat.php', 'formula_info.php', 'formula_despeses.php', 'formula_est.php', 'formula_grups.php', 'mesures.php'],
        'Etiquetes' => ['etiquetes.php'],
        'Magatzem' => ['materia.php', 'fitxes_tpv.php?t=galm', 'inventari.php', 'recompte.php', 'estoc.php?m=stock', 'estoc.php?m=mov', 'lots.php?m=cerca', 'lots.php?m=lot', 'lots.php?m=traz'],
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
        'Botigues' => ['informes_vendes.php?inf=art', 'informes_vendes.php?inf=artdia', 'informes_vendes.php?inf=hor', 'informes_vendes.php?inf=horset', 'informes_vendes.php?inf=ben', 'informes_vendes.php?inf=anual', 'vendev.php', 'informes_vendes.php?inf=esttiq', 'informes_vendes.php?inf=caixer', 'informes_vendes.php?inf=horart'],   // 2.834: horari per article, al final (no canvien les dreceres)
        'Compres' => ['compranu.php'],
        'Producció' => ['setmana.php', 'formula_est.php']],
    'General' => [
        'Articles' => ['articles.php'],   // 2.856 (20/12/2026, l'usuari: «en general 1 serían artículos, en general 2 serían trabajadores»): s'obren directament; Arxius Generals, al final d'Empresa
        'Treballadors' => ['treballadors.php'],
        'Terminals' => ['terminal.php', 'terminal.php?codiinst=1', 'impressores.php', 'formats.php'],   // 2.857 (l'usuari): 3 Terminals, 4 Empresa, 5 Utilitats (l'última: quan no surt no canvia cap número)
        'Arxius Generals' => ['fitxes_tpv.php'],   // 2.864 (20/12/2026, l'usuari: «articles, treballadors, terminals, arxius generals, y después empresa»)
        'Empresa' => ['empresa.php', 'actius.php?v=treb', 'registre.php', 'empresa.php?fitxa=1', 'avisos_inc.php?menu=1', 'treballs.php', 'correu.php|Correu de l\'empresa'],   // 2.811: correu de l'empresa
        // 2.718 (l'usuari: «no en el 7.5: dentro de Actualizar datos de FACWIN»): fora la carpeta 7.5; ara és una carpeta (pestanya) d'aquella pantalla
        // 2.864 (l'usuari: «al lado de Amagar Utilitats, en la línea de arriba»): Utilitats no surt a la franja; s'obre amb el botó de dalt (utilitats_icona) i fa el submenú al mig
        'Utilitats' => ['facwin.php', 'tpvwin.php', 'facwin.php|Actualitzar dades de FACWIN', 'pdfs.php', 'espai.php', 'menus_imp.php', 'copia.php', 'restaurar.php', 'fitxer_facwin.php']],   // 2.740: fitxer de tiquets per a FACWIN, al final   // 2.733 (l'usuari): còpia i restaurar, al final (no canvien les dreceres)
];
const FRANGES_DIRECTES = ['Proveïdors', 'Articles', 'Treballadors', 'Arxius Generals'];   // 2.855: carpetes d'una sola opció que s'obren directament, amb la icona de la pantalla
const FRANGES_VERMELLES = [];   // 2.711: carpetes amb el nom en vermell

// 2.597: la icona gran de cada opció als submenús (ICONES_F o ICONOS d'inc/menu.php), per pàgina. La que no hi és: 'llistat'.
const FRANGES_ICONES = [
    'comanda.php' => 'compra', 'generar_com.php' => 'calendari', 'previsio.php' => 'estadistica', 'plantilles.php' => 'viatge', 'albara.php' => 'albara', 'generar.php' => 'copiar', 'ordre.php' => 'proveidors', 'nit.php' => 'imprimir',
    'factura.php' => 'factura', 'generar_fac.php' => 'copiar', 'cobrament.php' => 'cobrament', 'botigues.php' => 'tresoreria', 'botiga.php' => 'clients', 'pantalles.php' => 'pantalla', 'imatges.php' => 'obrir', 'prevbotigues.php' => 'com_pend',
    'encarrecs.php' => 'calendari', 'encarrecs_display.php' => 'pantalla', 'botiga_web.php' => 'ftp', 'marketing.php' => 'clients', 'marketing.php?m=camp' => 'calendari', 'marketing.php?m=amics' => 'clients', 'marketing.php?m=est' => 'estadistica', 'cobbotigues.php' => 'cobrament', 'tresoreria.php' => 'euro', 'missatges.php' => 'email', 'correu.php' => 'email', 'presencia.php' => 'treb_actius',
    'informes_vendes.php?inf=pres' => 'treb_actius', 'informes_vendes.php?inf=cre' => 'cobrament', 'informes_vendes.php' => 'estadistica', 'compra.php' => 'compra', 'compra.php?t=alb' => 'albara', 'compra.php?t=fac' => 'factura', 'incidencies.php' => 'incid_treb',
    'produccio.php' => 'article', 'produccio.php?m=rep' => 'proveidors', 'fabricacio.php' => 'article', 'fabricacio.php?m=inc' => 'incid_treb', 'fabricacio.php?m=car' => 'proveidors', 'repart.php' => 'proveidors',
    'formula.php' => 'article', 'formula_est.php' => 'estadistica', 'formula_despeses.php' => 'euro', 'formula_grups.php' => 'obrir', 'mesures.php' => 'eines', 'etiquetes.php' => 'etiqueta', 'materia.php' => 'article', 'inventari.php' => 'albara', 'recompte.php' => 'albara',
    'estoc.php' => 'estadistica', 'lots.php' => 'qr', 'appcc.php' => 'ok', 'apunts.php' => 'apunt', 'predefinits.php' => 'apunt', 'predefinits.php?llistat=1' => 'llistat', 'utilapunts.php' => 'eines', 'diari.php' => 'llibre_jornada',
    'comptes.php' => 'major', 'subcomptes.php' => 'major', 'doccompta.php' => 'copiar', 'extracte.php' => 'cobrament', 'informes.php' => 'tresoreria', 'analitica.php' => 'estadistica', 'tancament.php' => 'clau_term', 'cobpag.php' => 'cobrament',
    'recollides.php' => 'euro', 'llibreiva.php' => 'llibre_jornada', 'modmajor.php' => 'major', 'conceptes.php' => 'concepte_jornada', 'resum.php' => 'estadistica', 'costos.php' => 'estadistica', 'infanu.php' => 'estadistica', 'vendev.php' => 'estadistica', 'resum_ia.php' => 'estadistica',
    'compranu.php' => 'estadistica', 'setmana.php' => 'calendari', 'articles.php' => 'article', 'clients.php' => 'clients', 'clients_botiga.php' => 'clients', 'proveidors.php' => 'proveidors', 'treballadors.php' => 'treb_actius', 'fitxes_tpv.php' => 'eines', 'empresa.php' => 'tresoreria',
    'actius.php' => 'treb_actius', 'avisos_inc.php' => 'incid_treb', 'treballs.php' => 'llibre_jornada', 'registre.php' => 'llibre_jornada', 'terminal.php' => 'pantalla', 'terminal.php?codiinst=1' => 'pc_nou', 'impressores.php' => 'imprimir', 'formats.php' => 'imprimir', 'menus_imp.php' => 'imprimir',
    'holding_ops.php' => 'cobrament', 'holding_grup.php' => 'tresoreria', 'holding_fiscal.php' => 'llibre_jornada', 'facwin.php' => 'refrescar', 'facwin.php?c=env' => 'ftp', 'facwin.php?c=paq' => 'refrescar', 'tpvwin.php' => 'ftp', 'fitxer_facwin.php' => 'ftp', 'pdfs.php' => 'pdf', 'espai.php' => 'eines', 'copia.php' => 'desar', 'restaurar.php' => 'refrescar',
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
        if (!isset($pg[$p]) && !($txt !== '' && str_contains($p, '?') && isset($pg[strtok($p, '?')]))) continue;   // 2.711: 'pàgina?x|text' si la pàgina és al menú
        $vistes[$p] = 1;
        if (($carpeta === 'Utilitats' && !utilitats_obert()) || nomes_mestra($p)) continue;   // 2.790.5 (l'usuari): la carpeta Utilitats, només amb la llave maestra (i no va a «Altres»)
        $m[$franja][$carpeta][] = [$txt !== '' ? $txt : $pg[$p], $p];   // 2.790.7: aquesta línia havia quedat dins del comentari (menú buit)
    }
    foreach (array_diff_key($pg, $vistes) as $p => $txt) $m['General']['Altres'][] = [$txt, $p];
    return $m;
}
/** 2.653: totes les opcions del menú per franges: pàgina => [text, número de franja]. */
function franges_ops(): array {
    $ops = []; $fi = 0;
    foreach (franges() as $carpetes) { $fi++; foreach ($carpetes as $oc) foreach ($oc as [$txt, $p]) $ops[$p] ??= [$txt, $fi]; }
    return $ops;
}
/** 2.653: la rajola gran d'una pàgina del semàfor: la mateixa opció del menú; si no, la primera de la mateixa pàgina; si no, ella mateixa.
 *  La fan servir la pantalla a mida (franges_menu) i el comptador de la fitxa del treballador, perquè comptin igual. */
function franges_rajola(string $p, array $ops): string {
    if (isset($ops[$p])) return $p;
    foreach ($ops as $po => $x) if (strtok((string)$po, '?') === strtok($p, '?')) return (string)$po;
    return $p;
}
/** El menú central (inici.php). */
function franges_menu(): void {
    $k = fn(int $n): string => '<kbd>' . ($n <= 9 ? $n : '·') . '</kbd>';
    $carp = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M2 6h7l2 2h11v12H2z" fill="#f3cf7a" stroke="#8a5a1f" stroke-width="1.3" stroke-linejoin="round"/></svg>';
    echo '<link rel="stylesheet" href="assets/franges.css?v=' . rawurlencode(ERP_VERSION) . '">';   // 2.655: el <nav> del menú de sempre, després de mirar la pantalla a mida (abans quedava a dins, amb el mateix id)
    $q = fn(int $n): string => '<small class="frq">' . $n . ' ' . h(t($n === 1 ? 'pantalla' : 'pantalles')) . '</small>';
    // 2.651 (11/12/2026, l'usuari: «si solo tiene pocos iconos en verde, la pantalla se hace a su medida con solo esos»): amb 1 a MENU_POCS opcions
    // permeses (el semàfor de la fitxa), només aquestes, en rajoles grosses que omplen la pantalla; amb més, el menú per franges de sempre
    // 2.652: es compten les línies en VERD del semàfor del treballador (g_ac), no pot_entrar(): les pantalles que no són al semàfor les pot obrir tothom
    $pocs = []; $diag = '';
    $jo = (int)($_SESSION['treb'] ?? 0);
    if ($jo > 0 && empty($_SESSION['mestra'])) {
        $ac = ''; $acn = null; try { $rt = q1('SELECT * FROM trabajo WHERE g_cod = ?', [$jo]) ?? []; $ac = (string)($rt['g_ac'] ?? ''); $acn = isset($rt['g_acn']) ? (string)$rt['g_acn'] : null; } catch (Throwable $e) { $diag = ' · ' . t('error en llegir el semàfor') . ': ' . $e->getMessage(); error_log('erpweb franges g_ac: ' . $e->getMessage()); }
        $verd = pagines_verdes($ac, $acn);
        // 2.656 (l'usuari: «con su contraseña sale igual todo»): sobre el menú de sempre es diu què ha comptat, per saber per què no surten els botons grossos
        $diag = '🟢 ' . ($_SESSION['usuari'] ?? '') . ': ' . count($verd) . ' ' . t('en verd') . ' (' . t('Accés Oficina') . ', ' . count(sem_vermelles($ac, $acn)) . ' ' . t('en vermell') . ')' . $diag;
    } else $diag = '🔑 ' . ($_SESSION['usuari'] ?? '') . ': ' . (!empty($_SESSION['mestra']) ? t('llave maestra, sense límits') : t('sense treballador')) . ' → ' . t('veurà el menú de sempre');
    if ($jo > 0 && !utilitats_obert()) {   // 2.857: amb Utilitats obertes, el menú de sempre (si no, no hi sortirien)
        if (count($verd) <= MENU_POCS * 2) {   // amb moltes en verd no cal mirar-ho (és el menú de sempre)
            $ops = franges_ops();
            foreach ($verd as $p => $tsem) { if (nomes_mestra((string)$p)) continue; $raj = franges_rajola($p, $ops); $pocs[$raj] ??= $ops[$raj] ?? [$tsem, 7]; }   // 2.655: $raj (amb $k es trepitjava la funció dels números i la pantalla no sortia)
        }
        $diag .= ' → ' . count($pocs) . ' ' . t('botons') . ' · v' . ERP_VERSION;
    }
    if ($pocs && count($pocs) <= MENU_POCS) {
        echo '<nav class="frmenu pocs" id="frmenu" data-n="' . count($pocs) . '" aria-label="' . h(t('Menú general')) . '">';
        $n = 0;
        foreach ($pocs as $p => [$txt, $fi]) echo '<a class="frp" data-o="' . ++$n . '" data-f="' . $fi . '" href="' . h($p) . '">' . $k($n) . icona_f(FRANGES_ICONES[$p] ?? FRANGES_ICONES[(string)strtok($p, '?')] ?? 'llistat', 160) . '<span>' . h(t($txt)) . '</span></a>';
        echo '</nav><script src="assets/franges.js?v=' . rawurlencode(ERP_VERSION) . '"></script>';
        return;
    }
    if ($diag !== '' && isset($_GET['diag'])) echo '<p style="margin:4px 0;font:700 15px system-ui;color:#000">' . h($diag) . '</p>';
    echo '<nav class="frmenu" id="frmenu" aria-label="' . h(t('Menú general')) . '">';
    $i = 0;
    foreach (franges() as $franja => $carpetes) {
        $i++; $j = 0; $caps = ''; $cos = '';
        foreach ($carpetes as $carpeta => $ops) {
            $j++; $n = 0;
            // 2.790.8 (17/12/2026, l'usuari: «si una persona tiene la contabilidad en rojo, ese menú no se ha de ver»): una carpeta sense cap opció permesa
            // no surt (abans sortia amb les icones en gris); si no en queda cap, tampoc la franja. Els números (Ctrl) no canvien.
            if (!array_filter($ops, fn($o) => pot_entrar($o[1]))) continue;
            $dir = in_array($carpeta, FRANGES_DIRECTES, true) && count($ops) === 1;
            $caps .= '<button type="button"' . ($dir ? ' data-d="1"' : '') . ' class="frc' . ($carpeta === 'Utilitats' ? ' frutc' : '') . (in_array($carpeta, FRANGES_VERMELLES, true) ? ' frvermell' : '') . '" data-c="' . $j . '" aria-expanded="false">' . $k($j) . $q($dir ? 1 : 2) . ($dir ? icona_f(FRANGES_ICONES[$ops[0][1]] ?? 'llistat', 24) : $carp) . '<span>' . h(t($carpeta)) . '</span></button>';
            $cos .= '<div class="frops" data-c="' . $j . '" hidden>';
            foreach ($ops as [$txt, $p]) {
                $n++; $ic = $q(1) . icona_f(FRANGES_ICONES[$p] ?? FRANGES_ICONES[(string)strtok($p, '?')] ?? 'llistat', 48);
                $cos .= pot_entrar($p) ? '<a class="fro' . '' . '" data-o="' . $n . '" href="' . h($p) . '">' . $k($n) . $ic . '<span>' . h(t($txt)) . '</span></a>'
                                       : '<span class="fro off" data-o="' . $n . '" title="' . h(t('Sense permís')) . '">' . $k($n) . $ic . '<span>' . h(t($txt)) . '</span></span>';
            }
            $cos .= '</div>';
        }
        if ($caps === '') continue;   // 2.790.8: franja sense cap carpeta permesa
        echo '<section class="fr" data-f="' . $i . '"><button type="button" class="frnom">' . $k($i) . '<b class="frtor" title="' . h(t('Tornar')) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 4 3 12l8 8M4 12h17" fill="none" stroke="#000" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>' . h(t('Tornar')) . '</b><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" class="ico">' . (ICONES_MENU[$franja === 'Botigues' ? 'Botigues Caixa' : $franja] ?? ICONOS[['Compres' => 'compra', 'Estadística' => 'estadistica'][$franja] ?? ''] ?? '') . '</svg><span>' . h(t($franja)) . '</span><span class="frruta"></span></button><div class="frcar">' . $caps . '</div>' . $cos . '</section>';
    }
    echo '<div class="fr buida" aria-hidden="true"></div></nav>'   // 2.595 (l'usuari): una franja buida de reserva, i fora la línia de tecles de sota
       . '<script src="assets/franges.js?v=' . rawurlencode(ERP_VERSION) . '"></script>';
}
/** 2.857 (l'usuari): la icona invisible de dalt. Amb doble clic (2.884; abans en passar-hi el ratolí) demana la llave maestra i surt la carpeta Utilitats; oberta, es veu el cadenat i un clic l'amaga. */
function utilitats_icona(): string {
    // 2.864: amb les Utilitats obertes (o amb la llave maestra), el botó que n'obre el submenú
    $ob = utilitats_obert();
    $bu = !$ob ? '' : '<button type="button" id="fruto" class="frut obert">🧰 ' . h(t('Utilitats')) . '</button><script>document.getElementById("fruto").addEventListener("click", function () { this.blur(); try { document.getElementById("pantalla").contentWindow.erpMenuUtilitats(); } catch (e) {} });</script>';
    if (!empty($_SESSION['mestra'])) return $bu;
    return $bu . '<button type="button" id="frut" class="frut' . ($ob ? ' obert' : '') . '"' . ($ob ? ' title="' . h(t('Amagar Utilitats')) . '"' : ' tabindex="-1" aria-hidden="true"') . '>' . ($ob ? '🔓 ' . h(t('Amagar Utilitats')) : '') . '</button>'
       . '<dialog id="frutd" class="frutd"><form method="dialog"><b>' . h(t('Llave maestra')) . '</b><input type="text" class="pwd" id="frutk" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore>'
       . '<p id="fruterr" role="alert"></p><div><button type="submit" class="si">' . h(t('Entrar')) . '</button><button type="button" id="frutno">' . h(t('Cancel·lar')) . '</button></div></form></dialog>'
       . '<script>(function () {
  var b = document.getElementById("frut"), d = document.getElementById("frutd"), k = document.getElementById("frutk"), er = document.getElementById("fruterr"), ob = b.classList.contains("obert"), es = 0, va = false;
  function envia(x) { var f = new FormData(), i; f.append("csrf", ' . json_encode(csrf()) . '); for (i in x) f.append(i, x[i]); return fetch("mestra_ut.php", { method: "POST", body: f, credentials: "same-origin" }).then(function (r) { return r.json(); }); }
  function obre() { if (d.open) return; k.value = ""; er.textContent = ""; d.showModal(); k.focus(); }
  if (ob) b.addEventListener("click", function () { envia({ tanca: 1 }).then(function () { location.reload(); }).catch(function () {}); });
  // 2.884 (21/12/2026, l\'usuari: «tendría que hacer 2 clics con el ratón para que me salga; no ha de salir solo porque paso por encima»): només amb doble clic (o dos tocs seguits)
  else { b.addEventListener("dblclick", function (e) { e.preventDefault(); obre(); }); b.addEventListener("touchend", function (e) { var t = Date.now(); if (t - es < 400) { e.preventDefault(); es = 0; obre(); } else es = t; }); }
  document.getElementById("frutno").addEventListener("click", function () { d.close(); });
  d.addEventListener("close", function () { k.value = ""; });
  d.querySelector("form").addEventListener("submit", function (e) {
    e.preventDefault(); if (va || !k.value.trim()) return; va = true; er.textContent = "";
    envia({ clau_mestra: k.value }).then(function (j) { va = false; if (j && j.ok) { location.reload(); return; } er.textContent = (j && j.error) || "?"; k.value = ""; k.focus(); }).catch(function () { va = false; er.textContent = ' . json_encode(t('Sense connexió amb el servidor.'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '; });
  });
})();</script>';
}
/** El marc: la línia de l'empresa, l'usuari i l'exercici (amb una pantalla oberta només queda la línia de l'empresa) i la zona central. */
function marc_franges(string $p): void {
    html_inici('Oficina', 'marc franges' . ($p !== 'inici.php' ? ' obert' : ''));
    $f = null; try { $f = ficha_empresa(); } catch (Throwable $e) {}
    $pend = pot_entrar('terminal.php') ? terminals_pendents() : 0;
    $avis = pot_entrar('terminal.php') ? '<button type="button" class="avis-term" id="avisTerm"' . ($pend ? '' : ' hidden') . '>⚠ ' . h(t('Aparells esperant autorització')) . ': <span id="avisTermN">' . $pend . '</span></button>' : '';
    echo '<link rel="stylesheet" href="assets/franges.css?v=' . rawurlencode(ERP_VERSION) . '">'
       . '<header class="titol"><b>' . h(empresa_actual() . ' - ' . ($f['em_nom'] ?? '(sense empresa)') . ' - ' . any_actual() . capcalera_qui()) . '</b>' . $avis . avis_web_boto() . avis_inc_boto() . imp_boto() . '<span class="sp"></span><span class="ptitol" id="ptitol" hidden></span>'
       . '<button type="button" class="fresc" id="fresc"><kbd>Esc</kbd> ' . h(t('Enrere')) . '</button>'
       . '<span class="hbase' . (web_proves() ? ' hprov' : '') . '" title="' . h(t('Base de dades amb què treballa aquesta Oficina') . ': ' . (string)cfg('base')) . '">' . h(base_nom() . ' · ' . motor_nom()) . (web_real() ? '' : ' · ' . h(t('PROVES'))) . '</span></header>';
    echo '<script>try { sessionStorage.removeItem("erp_submenu"); } catch (e) {}</script><div class="frbar"><b>' . h(t('Menú general')) . '</b><small>Ctrl + ' . h(t('número')) . '</small>' . utilitats_icona() . '<span class="sp"></span>' . boto_usuari()
       . '<button type="button" class="bsurt" id="frsurt" title="' . h(t('Sortir')) . ' (Esc)">' . icona_f('sortir', 26) . '<span>' . h(t('Sortir')) . '</span></button>'   // 2.626 (l'usuari): a tots els menús, una icona de Sortir (fa el mateix que Esc)
       . '<form class="exercici" method="post" action="index.php" target="_top"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="p" id="pactual" value="' . h($p) . '"><label>' . h(t('Exercici')) . '<select name="cambiar_any" onchange="this.form.submit()">';
    $anys = []; try { $anys = anys_empresa(empresa_actual()); } catch (Throwable $e) {}
    if (!in_array(any_actual(), $anys, true)) array_unshift($anys, any_actual());
    foreach ($anys as $a) echo '<option' . ($a === any_actual() ? ' selected' : '') . '>' . $a . '</option>';
    echo '</select></label></form></div><iframe name="pantalla" id="pantalla" title="Pantalla" src="' . h($p) . '"></iframe>';
    peu();
    echo '<script>document.getElementById("frsurt").addEventListener("click", function () { var f = null; try { f = document.getElementById("pantalla").contentWindow.erpMenuSortir; } catch (e) {} if (f) f(); else document.getElementById("busuari").click(); });</script>';
    marc_fi();
}
