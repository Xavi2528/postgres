<?php
// Menús, barra de iconos y ventana principal del ERP, igual que FACWIN (mismos nombres y orden).
// Cada opción: [texto, página]  — página null = todavía no hecha (sale en gris).  '-' = separador.
declare(strict_types=1);

// 2.346 (03/12/2026, l'usuari: «ordenar el menú general»): barra i opcions ordenades per temes (fitxes, documents, llistats, informes, utilitats)
// i les que encara no estan fetes (gris) al final. L'ordre d'aquí ja NO compta per als permisos: el semàfor va per SEMAFOR (més avall).
// Una opció no es mou d'un menú a un altre (el semàfor de cada treballador la busca primer al seu menú). 'nova' = opció que FACWIN no tenia.
const MENUS = [
    // 2.228 (l'usuari): fora Copiar, Sense Fons i Configurar TPV (no fets)
    'Empresa' => [['Seleccionar', 'empresa.php'], '-',   // 2.508: Sèries i Tipus d'IVA, ara carpetes de la fitxa d'Empresa
                  ['Treballadors', 'treballadors.php'], ['Treballadors actius', 'actius.php?v=treb', 'nova'], ['Incidències', 'avisos_inc.php?menu=1', 'nova'], ['Treballs a fer', 'treballs.php', 'nova'], ['Registre d\'activitat', 'registre.php', 'nova'], ['Correu de l\'empresa', 'correu.php', 'nova'], '-',
                  ['Terminal', 'terminal.php'], ['Clau per activar un terminal', 'terminal.php?codiinst=1', 'nova'], '-', ['Sortir', 'salir.php']],   // 2.390 (l'usuari: «falta pedir la clave para activar el terminal»)
    // 2.94 (l'usuari): Envasos fora del menú (és a Arxius Generals) · 1.49: fitxes de grups (com FACWIN) · els llistats i l'Excel, des de la barra de cada fitxa (22/11/2026)
    'General' => [['Articles', 'articles.php'], ['Clients', 'clients.php'], ['Proveïdors', 'proveidors.php'], '-', ['Arxius Generals', 'fitxes_tpv.php', 'nova']],
    // 1.60: comanda → albarà → factura → cobrament, com les compres · 1.71: els cobraments, també a la icona «Cobrament Pagament»
    'Vendes' => [['Previsió', 'comanda.php?nou=1', 'nova'], ['Generar Previsió', 'generar_com.php', 'nova'], '-',   // 2.526 (l'usuari): Comandes pendents, fora del menú: icona a dalt de Comandes de Venda
                 ['Albarans de Venda', 'albara.php?nou=1'], ['Generar Albarans', 'generar.php'], ['Proposta de previsió (botigues)', 'previsio.php', 'nova'], ['Llistat Albarans', 'llistalb.php'], ['Comprovació Albarans', 'comprova.php'], ['Ordre d\'Entrega', 'ordre.php'], '-',   // 2.634 (l'usuari): Impressió de la nit, ara a Producció
                 ['Plantilles i Viatges', 'plantilles.php'], ['Llistat Plantilles', 'llistplan.php', 'nova'], '-',
                 ['Factures Emeses', 'factura.php'], ['Generar Factures', 'generar_fac.php?m=pend', '', 'amagat'], ['Llistat Factures', 'llistalb.php?doc=fac', '', 'amagat'], '-',   // 2.529 (l'usuari): són icones a dalt de Factures Emeses (amagades: el permís segueix)
                 ['Llistat Cobrament', 'cobrament.php', '', 'amagat'],   // 2.535 (l'usuari: «cobraments i pagaments va al menú de Comptabilitat»): amagat aquí, pel permís
                 ['Resum Vendes', 'resum.php'], ['Llistat Costos', 'costos.php?m=ll'], ['Resum Costos', 'costos.php?m=res'], ['Informe anual', 'infanu.php'], '-',
                 ['Llistat Repartidor', 'repart.php?m=rep'], ['Llistat Comisió', 'repart.php?m=com'], '-',
                 ['Comandes CSV Albarà', null], ['Lot Vendes', null], ['Cobrament Factura', null, '', 'amagat'], ['Cobrament albarà', null, '', 'amagat']],
    // 2.193 (l'usuari, captura del menú de FACWIN): Botigues Caixa amb submenús (›)
    'Botigues Caixa' => [['Botigues', 'botiga.php', 'nova'],   // 2.525 (l'usuari): fora Taules, ja és a General › Arxius Generals
                       ['Pantalla', [['Configuració Pantalla', 'pantalles.php', 'nova'], ['Imatges dels botons', 'imatges.php', 'nova']], 'nova'], '-',
                       ['Informe Z', 'llistz.php'], ['Resum del dia amb IA', 'resum_ia.php'], ['Localitzar Z i Comanda forn', 'informes_vendes.php?inf=locz', 'nova'], ['Informe Venda-Devolucions', 'vendev.php'],
                       ['Informes Vendes', [['Informe Articles', 'informes_vendes.php?inf=art', 'nova'], ['Informe Articles per dia', 'informes_vendes.php?inf=artdia', 'nova'], ['Informe Horari', 'informes_vendes.php?inf=hor', 'nova'], ['Informe Horari Setmanal', 'informes_vendes.php?inf=horset', 'nova'], ['Horari per article', 'informes_vendes.php?inf=horart', 'nova'],
                                            ['Informe Caixa', 'informes_vendes.php?inf=caixa', 'nova'], ['Llistat d\'IVA', 'informes_vendes.php?inf=iva', 'nova'], ['Informe Moviments Caixa', 'informes_vendes.php?inf=mov', 'nova'], ['Crèdits de les botigues', 'informes_vendes.php?inf=cre', 'nova'], ['Informe Benefici', 'informes_vendes.php?inf=ben', 'nova'], ['Informe Anual Venda', 'informes_vendes.php?inf=anual', 'nova'], '-',
                                            ['Imprimir Tiquets', 'informes_vendes.php?inf=tiq', 'nova'], ['Estadística Tiquets', 'informes_vendes.php?inf=esttiq', 'nova'], ['Informe Caixer/a', 'informes_vendes.php?inf=caixer', 'nova']], 'nova'],
                       ['Informe Stock Actual', 'informes_vendes.php?inf=stock', 'nova'], ['Llistat Devolucions', 'fabricacio.php?m=dev', 'nova'], ['Llistat Albarans Magatzem', 'informes_vendes.php?inf=albmag', 'nova'], ['Llistat Encàrrecs', 'encarrecs.php', 'nova'], ['Llistat Encàrrecs amb condicions', 'encarrecs_llistat.php', 'nova'],['Llistat Articles Diada (fabricar)', 'diada_llistat.php', 'nova'],['Botiga web (encàrrecs per internet)', 'botiga_web.php', 'nova'],['Marketing · Campanyes', 'marketing.php?m=camp', 'nova'],['Marketing · Amics', 'marketing.php?m=amics', 'nova'],['Marketing · Estadística', 'marketing.php?m=est', 'nova'],['Llistat Despeses Botigues', 'llistdesp.php', 'nova'], '-',
                       ['Llistat Previsió Botigues', 'prevbotigues.php', 'nova'], '-',   // 2.528 (l'usuari): la proposta, a Vendes i a Funcions de la caixa
                       ['Informe Presència', 'informes_vendes.php?inf=pres', 'nova'], ['Modificar Presència', 'presencia.php', 'nova'], '-',
                       // 2.348 (03/12/2026, l'usuari): missatges als treballadors (surten a la caixa; PDF o foto, Llegit i resposta)
                       ['Missatge Caixer/a', 'missatges.php?nou=1', 'nova'], ['Llistat Missatge Caixa', 'missatges.php', 'nova'], ['Llistat Respostes missatges', 'missatges.php?m=resp', 'nova'], '-',
                       ['Utilitats', [['Dia a dia Botigues', 'botigues.php', 'nova'], ['Encàrrecs Botigues', 'encarrecs.php', 'nova'], ['Display Encàrrecs', 'encarrecs_display.php', 'nova'],
                                      ['Cobraments Botigues', 'cobbotigues.php', 'nova'], '-',   // 2.527 (l'usuari): fora Previsió Botigues, repetida (és Llistat Previsió-Comanda)
                                      ['Botigues Tresoreria', 'tresoreria.php'], ['Botigues Desquadrament', 'tresoreria.php?m=des']], 'nova'], '-',
                       ['Clients de les botigues', 'clients_botiga.php', 'nova'], ['Enviar Albarans (Previsió Forn)', null, 'nova'], ['Enviar Dades Facturació', null, 'nova'],
                       ['Promocions Caixa', null, 'nova']],
    // 2.360: Llistat de Producció obre l'Ordre de producció; el llistat d'abans és la icona Estadística (amb dos períodes)
    // 2.361 (l'usuari: «es pot anul·lar llistat d'estadístiques»): Estadística Producció (fabricacio.php?m=est) treta del menú
    'Producció' => [['Llistat de Producció', 'produccio.php'], ['Informació Article', 'fabricacio.php?m=info'], '-',
                    ['Llistat de Repartiment', 'produccio.php?m=rep'], ['Llistat Càrrega Vehicle', 'fabricacio.php?m=car'], ['Impressió de la nit', 'nit.php', 'nova'], '-',   // 2.634 (l'usuari: «la impressió de nits ha d'anar a producció»)
                    ['Llistat Devolucions', 'fabricacio.php?m=dev'], ['Llistat Vendes/Dev. Setmana', 'setmana.php'], ['Llistat Encàrrecs amb Text', 'fabricacio.php?m=enc'], ['Llistat Incidències', 'fabricacio.php?m=inc'], '-',
                    ['Imprimir Etiqueta', 'etiquetes.php'], '-',
                    ['Llistat de Producció Setmana', null], ['Configuració Llistat Repartiment', null], ['Imprimir Fitxa Tècnica', null]],
    // 2.514 (l'usuari, foto del menú Formulació de FACWIN)
    'Formulació' => [['Entrada Fórmula', 'formula.php'], ['Imprimir Fórmules', 'formula_llistat.php', 'nova'], ['Informació Article', 'formula_info.php', 'nova'], '-',
                     ['Despeses Fórmula', 'formula_despeses.php', 'nova'], ['Estadística Fórmula', 'formula_est.php', 'nova'], ['Grup fórmula obrador', 'formula_grups.php', 'nova'], ['Mesura', 'mesures.php', 'nova']],
    'Magatzem' => [['Comandes', 'compra.php?t=com'], ['Llistat Comandes', 'llistalb.php?doc=com'], '-',
                   ['Albarans de Compra', 'compra.php?t=alb'], ['Llistat Albarans', 'llistalb.php?doc=albc'], ['Incidències Articles Compra', 'incidencies.php'], ['Estadística Compra Anual', 'compranu.php'], '-',
                   ['Magatzem', 'materia.php'], ['Fitxa Magatzems', 'fitxes_tpv.php?t=galm', 'nova'], '-',
                   ['Inventari', 'inventari.php'], ['Iniciar Stock', 'inventari.php'], ['Regularitzar stock botigues', 'recompte.php', 'nova'], ['Llistat Stock Actual', 'estoc.php?m=stock'], ['Llistat Moviments Magatzem', 'estoc.php?m=mov'], '-',
                   ['Traçabilitat d\'un lot', 'lots.php?m=cerca'], ['Llistat Lot', 'lots.php?m=lot'], ['Llistat Traçabilitat', 'lots.php?m=traz'], ['Llistat Fabricació', 'llistfab.php'], '-',
                   ['Generar Factures Compra', null]],
    // 1.75: Gestió Cobrament-Pagament, per l'entrada (icones); els pagaments, amb el filtre Pagament de dins
    // 2.114 (l'usuari no el trobava com «Llistats Llibre Diari»): Llistat d'Apunts entre dates
    'Comptabilitat' => [['Entrada d\'Apunts', 'apunts.php'], ['Apunts Predefinits', 'predefinits.php'], ['Llistat Apunts Predefinits', 'predefinits.php?llistat=1', 'nova'], ['Utilitats d\'Apunts', 'utilapunts.php'], '-',
                        ['Pla General Comptable', 'subcomptes.php'], ['Llistat Subcomptes', 'subcomptes.php'], '-',
                        ['Factures Rebudes', 'compra.php?t=fac'], ['Llistat Factures Rebudes', 'llistalb.php?doc=facc'], ['Llistat Factures', 'llistalb.php?doc=fac'], ['Llistat General Factures', 'llistgen.php'], ['Llistat Factures IRPF', 'irpf.php'], ['Documents a Comptabilitat', 'doccompta.php'], '-',
                        ['Cobraments i Pagaments', 'cobpag.php', 'nova'], ['Llistat Cobrament', 'cobrament.php', 'nova'], ['Gestió Cobrament-Pagament', 'cobpag.php', '', 'amagat'], '-',   // 2.535: grup propi (l'amagada, pel permís)
                        ['Tresoreria', 'recollides.php', 'nova'], '-',   // 2.473 (l'usuari: «haz un menú nuevo Tesorería»): recollides de Z → bosseta, comparar i assentament
                        ['Llistat d\'Apunts entre dates', 'diari.php'], ['Llistat Llibre Major', 'comptes.php?m=major'], ['Modificar el Major', 'modmajor.php'], ['Balanç', 'comptes.php?m=sumes'], ['Impostos', 'llibreiva.php'], ['Informe anual', 'infanu.php'], ['Informes Anuals', 'informes.php?m=tes'], '-',
                        ['Conceptes', 'conceptes.php'], ['Analítica', 'analitica.php'], '-', ['Tancament de l\'Exercici', 'tancament.php']],   // 2.513: menú acabat
    // 2.145: Extracte bancari → Diari · 2.110/2.102: Espai al servidor · 2.68: paquets .MMM de FACWIN · 1.96: pantalles de botons (venda, compra, fabricació)
    'Utilitats' => [['Formats d\'impressió', 'formats.php'], ['Impressores', 'impressores.php', 'nova'], ['Configuració Pantalles', 'pantalles.php', 'nova'], ['Imatges dels botons', 'imatges.php', 'nova'], '-',
                    ['Pujar PDF de documents', 'pdfs.php'], ['Extracte bancari → Diari', 'extracte.php', 'nova'], '-',
                    // 2.515 (l'usuari): Recollir dades, Connexió tpvwin i Enviar dades, de Botigues Caixa a aquí
                    ['Revisió', [['Recollir dades', 'facwin.php', 'nova'], ['Connexió tpvwin (dades al moment)', 'tpvwin.php', 'nova'], ['Enviar dades a les botigues', 'facwin.php', 'nova'], ['Fitxer de tiquets per a FACWIN', 'fitxer_facwin.php', 'nova'], '-', ['Actualitzar dades de FACWIN', 'facwin.php', 'nova']], 'nova'],
                    // 2.524 (l'usuari): APPCC, de Botigues Caixa a aquí
                    ['APPCC', [['Configuració', 'appcc.php?m=conf', 'nova'], ['Tasca', 'appcc.php?m=cat', 'nova'], ['Llistat Resposta tasca', 'appcc.php?m=llist', 'nova']], 'nova'], '-',
                    ['Espai al servidor', 'espai.php', 'nova'], ['Fer còpia de l\'empresa', 'copia.php', 'nova'], ['Restaurar còpia', 'restaurar.php', 'nova'], '-',
                    ['Imprimir tots els menús', 'menus_imp.php', 'nova']],   // 2.447 (l'usuari: «una impresión de todos los menús con sus submenús para ordenarlo todo»)
];
// Barra de iconos (como FACWIN): [texto, página, icono]
const BARRA = [
    ['Viatge Plantilla', 'plantilles.php', 'viatge'], ['Albarà Venda', 'albara.php?nou=1', 'albara'], ['Factures Emeses', 'factura.php', 'factura'], ['Articles', 'articles.php', 'article'],
    ['Clients', 'clients.php', 'clients'], ['Proveïdors', 'proveidors.php', 'proveidors'], ['Factures Rebudes', 'compra.php?t=fac', 'compra'], ['Cobrament Pagament', 'cobpag.php', 'cobrament'],   // 1.72: una sola pantalla (icones Tiquets, Albarans, Factures, Pagaments)
    ['Apunt Comptable', 'apunts.php', 'apunt'], ['Llibre Major', 'comptes.php?m=major', 'major'], ['Botigues Tresoreria', 'tresoreria.php', 'tresoreria'], ['Botigues Desquadrament', 'tresoreria.php?m=des', 'euro'],
];
// ---- 2.588 (l'usuari): SOCIETAT HOLDING: només comptabilitat i impostos (i les factures que li calen). El semàfor de permisos és el mateix (va per pàgina).
/** L'empresa és una societat holding? (empresa.em_tipo = 'H', es tria en donar-la d'alta; les bases d'abans no tenen la columna: no ho són). */
function es_holding(?string $emp = null): bool {
    static $c = []; $emp ??= empresa_actual();
    if (!isset($c[$emp])) { try { $c[$emp] = (q1('SELECT * FROM empresa WHERE em_cod = ? ORDER BY CAST(em_any AS UNSIGNED) DESC LIMIT 1', [$emp])['em_tipo'] ?? '') === 'H'; } catch (Throwable $e) { return false; } }
    return $c[$emp];
}
/** Els menús de l'empresa amb què es treballa. */
function menus(): array {
    if (!es_holding()) return MENUS;
    $treu = fn(array $ops, array $pgs) => array_values(array_filter($ops, fn($o) => $o === '-' || (is_string($o[1] ?? null) && !in_array((string)strtok($o[1], '?'), $pgs, true))));
    $net = function (array $ops): array { $o = []; foreach ($ops as $x) if ($x !== '-' || ($o && end($o) !== '-')) $o[] = $x; while ($o && end($o) === '-') array_pop($o); return $o; };   // sense ratlles repetides
    return ['Empresa' => array_merge([['Fitxa de la societat', 'empresa.php?fitxa=1', 'nova']], MENUS['Empresa']),
        'Facturació' => [['Clients', 'clients.php'], ['Proveïdors', 'proveidors.php'], '-', ['Factures Emeses', 'factura.php'], ['Llistat Factures', 'llistalb.php?doc=fac'], '-', ['Factures Rebudes', 'compra.php?t=fac'], ['Llistat Factures Rebudes', 'llistalb.php?doc=facc']],
        'Comptabilitat' => $net($treu(MENUS['Comptabilitat'], ['recollides.php', 'llibreiva.php', 'irpf.php', 'llistgen.php', 'compra.php', 'llistalb.php'])),
        'Grup' => [['Operacions del grup', 'holding_ops.php', 'nova'], ['Balanç del grup', 'holding_grup.php', 'nova']],   // 2.627
        'Impostos' => [['Resum per al gestor', 'holding_fiscal.php', 'nova'], '-', ['Llibre Registre Factures', 'llibreiva.php'], ['Llistat Factures IRPF', 'irpf.php'], ['Llistat General Factures', 'llistgen.php']],
        'Utilitats' => $net($treu(MENUS['Utilitats'], ['pantalles.php', 'imatges.php']))];
}
/** La barra d'icones de l'empresa amb què es treballa. */
function barra(): array {
    return es_holding() ? array_values(array_filter(BARRA, fn($b) => in_array((string)strtok((string)$b[1], '?'), ['factura.php', 'clients.php', 'proveidors.php', 'compra.php', 'cobpag.php', 'apunts.php', 'comptes.php'], true))) : BARRA;
}
// Iconos sencillos (trazo), para no depender de imágenes
const ICONOS = [
    'estadistica' => '<path d="M4 20h16"/><path d="M7 20v-6M12 20V8M17 20V11"/>',   // 2.360: barres (Llistat de Producció com a estadística)
    'viatge' => '<path d="M6 3h9l4 4v14H6z"/><path d="M15 3v4h4"/><path d="M9 12h7M9 16h7"/>',
    'albara' => '<rect x="6" y="4" width="12" height="17" rx="1"/><path d="M9 4V3h6v1"/><path d="M9 9h6M9 13h6M9 17h4"/>',
    'factura' => '<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M8 7h8v3H8z"/><path d="M8 13h2M11 13h2M14 13h2M8 16h2M11 16h2M14 16h2"/>',
    'article' => '<path d="M4 15c0-5 4-9 8-9s8 4 8 9c0 2-2 3-4 3H8c-2 0-4-1-4-3z"/><path d="M9 7c1 2 1 6 0 10M15 7c-1 2-1 6 0 10M12 6v12"/>',
    'clients' => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.5 2.7-6 6-6s6 2.5 6 6"/><path d="M15 15c2.8 0 6 1.5 6 5"/>',
    'proveidors' => '<rect x="3" y="7" width="12" height="9"/><path d="M15 10h4l2 3v3h-6"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
    'compra' => '<path d="M3 4h2l3 11h10l2-8H7"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
    'cobrament' => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><circle cx="16" cy="15" r="1.5"/>',
    'apunt' => '<path d="M4 5h16v14H4z"/><path d="M4 9h16M9 9v10"/>',
    'major' => '<path d="M5 4h4v16H5zM10 4h4v16h-4zM15 5l3.5-1 3 15.5-3.5 1z"/>',
    'tresoreria' => '<rect x="4" y="4" width="16" height="17" rx="1"/><path d="M4 9h16M8 3v3M16 3v3M8 13h2M12 13h2M16 13h0M8 17h2M12 17h2"/>',
    'euro' => '<path d="M17 6a7 7 0 1 0 0 12"/><path d="M4 10h9M4 14h9"/>',
];
/** Para instalar la Oficina como aplicación (Chrome/Edge: icono de instalar en la barra de direcciones). */
const ERP_APP_HEAD = '<link rel="manifest" href="manifest.webmanifest"><meta name="theme-color" content="#8a5a1f"><link rel="icon" href="../tpvweb/assets/fleca360.ico?v=2" sizes="any"><link rel="icon" type="image/png" href="../tpvweb/assets/icon-192.png?v=2"><link rel="apple-touch-icon" href="../tpvweb/assets/apple-touch-icon.png?v=2"><meta name="mobile-web-app-capable" content="yes">';
function icono(string $n, int $px = 30): string {
    return '<svg viewBox="0 0 24 24" width="' . $px . '" height="' . $px . '" aria-hidden="true" class="ico">' . (ICONOS[$n] ?? '') . '</svg>';
}

// ---- Ventana interior de cada pantalla (como las fichas de FACWIN): barra de título, barra de iconos y contenido ----
// Iconos de color de la barra de cada ventana (como FACWIN)
const ICONES_F = [
    'pdf' => '<path d="M6 2h9l5 5v15H6z" fill="#fff" stroke="#888"/><rect x="2" y="12" width="14" height="7" rx="1" fill="#d32f2f"/><text x="9" y="17.7" font-size="5.6" font-weight="700" fill="#fff" text-anchor="middle" font-family="Arial">PDF</text>',
    // 2.81: Llegir PDF (factura del proveïdor → línies de la factura rebuda)
    'llegirpdf' => '<path d="M4 2h9l5 5v15H4z" fill="#fff" stroke="#888"/><rect x="1" y="11" width="13" height="6.5" rx="1" fill="#d32f2f"/><text x="7.5" y="16.3" font-size="5.2" font-weight="700" fill="#fff" text-anchor="middle" font-family="Arial">PDF</text><circle cx="18.5" cy="17.5" r="5" fill="#fff" stroke="#2e7d32" stroke-width="1.4"/><path d="M15.8 17.6l2 2 3.2-3.6" fill="none" stroke="#2e7d32" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
    'llegirxml' => '<path d="M4 2h9l5 5v15H4z" fill="#fff" stroke="#888"/><rect x="1" y="11" width="14" height="6.5" rx="1" fill="#a5d6a7" stroke="#2e7d32" stroke-width=".6"/><text x="8" y="16.3" font-size="5.2" font-weight="700" fill="#000" text-anchor="middle" font-family="Arial">XML</text><circle cx="18.5" cy="17.5" r="5" fill="#fff" stroke="#2e7d32" stroke-width="1.4"/><path d="M15.8 17.6l2 2 3.2-3.6" fill="none" stroke="#2e7d32" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',   // 2.562
    'facxml' => '<path d="M4 2h9l5 5v15H4z" fill="#fff" stroke="#888"/><rect x="1" y="11" width="14" height="6.5" rx="1" fill="#a5d6a7" stroke="#2e7d32" stroke-width=".6"/><text x="8" y="16.3" font-size="5.2" font-weight="700" fill="#000" text-anchor="middle" font-family="Arial">XML</text><path d="M15.5 19.5h7M19.5 16.2l3.3 3.3-3.3 3.3" fill="none" stroke="#2e7d32" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',   // 2.563
    // 2.82: Llegir amb IA (la mateixa factura, llegida per l'API de Claude)
    'llegiria' => '<path d="M4 2h9l5 5v15H4z" fill="#fff" stroke="#888"/><rect x="1" y="11" width="13" height="6.5" rx="1" fill="#d32f2f"/><text x="7.5" y="16.3" font-size="5.2" font-weight="700" fill="#fff" text-anchor="middle" font-family="Arial">PDF</text><circle cx="18.5" cy="17.5" r="5.2" fill="#6a3db8"/><text x="18.5" y="19.6" font-size="5.6" font-weight="700" fill="#fff" text-anchor="middle" font-family="Arial">IA</text>',
    'obrir' => '<path d="M2 5h7l2 2h11v13H2z" fill="#7fb2e5" stroke="#2e6da4"/><path d="M2 10h20" stroke="#2e6da4"/>',
    'refrescar' => '<path d="M19.5 13A7.5 7.5 0 1 1 16 6.2" fill="none" stroke="#1e66c8" stroke-width="2.8" stroke-linecap="round"/><path d="M17 1.5v5.5h-5.5" fill="none" stroke="#1e66c8" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>',
    'llistat' => '<path d="M4 4h16M4 8h16M4 12h16M4 16h16M4 20h16" stroke="#3b5998" stroke-width="2"/>',
    'nou' => '<path d="M5 2h10l4 4v16H5z" fill="#fff" stroke="#2e7d32" stroke-width="1.5"/><path d="M12 9v8M8 13h8" stroke="#2e7d32" stroke-width="2.6" stroke-linecap="round"/>',
    'copiar' => '<path d="M3 2h10l3 3v12H3z" fill="#fff" stroke="#8a5a1f" stroke-width="1.4"/><path d="M8 7h10l3 3v12H8z" fill="#fff" stroke="#1d56a5" stroke-width="1.5"/><path d="M11 13h7M11 16h7M11 19h5" stroke="#1d56a5" stroke-width="1.3" stroke-linecap="round"/>',   // 2.126: Copiar Article
    'esborrar' => '<path d="M5 5l14 14M19 5L5 19" stroke="#d32f2f" stroke-width="3.6" stroke-linecap="round"/>',
    // 2.904 (l'usuari: «ahí podría haber un dibujo de esborrar del al; está muy feo esto»): paperera + DEL·AL
    'esb_rang' => '<path d="M6 3.2h12M9.5 3.2V1.6h5v1.6" fill="none" stroke="#555" stroke-width="1.4" stroke-linecap="round"/><path d="M7 4.6h10l-1 10.4H8z" fill="#ffcdd2" stroke="#c62828" stroke-width="1.3" stroke-linejoin="round"/><path d="M10 7v5.8M12 7v5.8M14 7v5.8" stroke="#c62828" stroke-width="1"/><text x="12" y="22.6" font-size="6.6" font-weight="700" fill="#000" text-anchor="middle" font-family="Arial">DEL·AL</text>',
    'desar' => '<path d="M3 13l6 6L21 6" fill="none" stroke="#43a047" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round"/>',
    'cercar' => '<circle cx="10" cy="10" r="6.5" fill="#d6ecff" stroke="#1e66c8" stroke-width="2"/><path d="M15 15l6 6" stroke="#a0522d" stroke-width="3.6" stroke-linecap="round"/>',
    'ok' => '<path d="M3 13l6 6L21 6" fill="none" stroke="#2e9d3a" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>',
    'sortir' => '<path d="M4 2h10v20H4z" fill="#9e9e9e" stroke="#555"/><path d="M22.5 12h-9M17 8l-4 4 4 4" fill="none" stroke="#d32f2f" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>',
    'menys' => '<path d="M5 12h14" stroke="#d32f2f" stroke-width="3.6" stroke-linecap="round"/><text x="12" y="23" font-size="6" font-weight="700" fill="#d32f2f" text-anchor="middle" font-family="Arial">F8</text>',
    'mes' => '<path d="M12 4v14M5 11h14" stroke="#2e7d32" stroke-width="3.6" stroke-linecap="round"/><text x="12" y="23.5" font-size="6" font-weight="700" fill="#d32f2f" text-anchor="middle" font-family="Arial">Ins</text>',
    'etiqueta' => '<path d="M3 4v12M5 4v12M7.5 4v12M9 4v12M11.5 4v12M14 4v12M15.5 4v12M18 4v12M20.5 4v12" stroke="#222" stroke-width="1.3"/><text x="12" y="22.5" font-size="5.5" fill="#1d5bb8" text-anchor="middle" font-family="Arial">Etiqueta</text>',
    'qr' => '<path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3z" fill="none" stroke="#222" stroke-width="2"/><path d="M5.5 5.5h2v2h-2zM16.5 5.5h2v2h-2zM5.5 16.5h2v2h-2zM13 13h3v3h-3zM18 13h3v3h-3zM15.5 16h3v3h-3zM13 19h3v2.5h-3zM18.5 19h2.5v2.5h-2.5z" fill="#222"/>',   // 2.551
    'calendari' => '<rect x="3" y="4" width="18" height="17" rx="1" fill="#fff" stroke="#888"/><path d="M3 4h18v4H3z" fill="#2e9e4f"/><path d="M6 11h3M10.5 11h3M15 11h3M6 14.5h3M10.5 14.5h3M15 14.5h3M6 18h3M10.5 18h3" stroke="#bbb" stroke-width="1.6"/>',
    'eines' => '<path d="M4 20l9-9" stroke="#1e66c8" stroke-width="3" stroke-linecap="round"/><path d="M14 4a4 4 0 0 0 5 5l-2-1-2-2z" fill="#888" stroke="#555"/><path d="M20 20l-9-9" stroke="#d32f2f" stroke-width="3" stroke-linecap="round"/><path d="M4 4l3 1 1 3-2 1-2-2z" fill="#888" stroke="#555"/>',
    'imprimir' => '<path d="M6 3h12v6H6z" fill="#fff" stroke="#777"/><rect x="2" y="9" width="20" height="9" rx="2" fill="#9aa3ad" stroke="#555"/><path d="M6 14h12v7H6z" fill="#fff" stroke="#777"/><path d="M8 17h8M8 19h6" stroke="#aaa"/><circle cx="18.5" cy="11.5" r="1" fill="#2e9e4f"/>',
    'email' => '<rect x="2.5" y="5" width="19" height="14" rx="1.5" fill="#fff8d6" stroke="#b8860b" stroke-width="1.4"/><path d="M3 6l9 7 9-7" fill="none" stroke="#b8860b" stroke-width="1.6"/>',
    'excel' => '<rect x="3" y="2.5" width="18" height="19" rx="1.5" fill="#1d6f42"/><path d="M8 7l8 10M16 7L8 17" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>',
    'xlsbaixar' => '<rect x="1.5" y="2.5" width="14" height="15" rx="1.2" fill="#1d6f42"/><path d="M5 6l6 8M11 6l-6 8" stroke="#fff" stroke-width="2" stroke-linecap="round"/><circle cx="18" cy="17.5" r="5.5" fill="#fff" stroke="#1e66c8" stroke-width="1.4"/><path d="M18 14v6M15.5 17.8L18 20.3l2.5-2.5" fill="none" stroke="#1e66c8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
    'xlspujar' => '<rect x="1.5" y="2.5" width="14" height="15" rx="1.2" fill="#1d6f42"/><path d="M5 6l6 8M11 6l-6 8" stroke="#fff" stroke-width="2" stroke-linecap="round"/><circle cx="18" cy="17.5" r="5.5" fill="#fff" stroke="#d35400" stroke-width="1.4"/><path d="M18 21v-6M15.5 17.2L18 14.7l2.5 2.5" fill="none" stroke="#d35400" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
    'guardar' => '<path d="M3 3h15l3 3v15H3z" fill="#5b8def" stroke="#2f5fb3" stroke-width="1.2"/><rect x="7" y="3.6" width="9" height="6" fill="#fff"/><rect x="12.6" y="4.6" width="2" height="4" fill="#2f5fb3"/><rect x="6" y="12.5" width="12" height="8" fill="#fff"/><path d="M8 15h8M8 18h8" stroke="#888" stroke-width="1.2"/>',
    'csv' =>'<rect x="3" y="2.5" width="18" height="19" rx="1.5" fill="#fff" stroke="#666"/><text x="12" y="15.5" font-size="7" font-family="Arial" font-weight="700" text-anchor="middle" fill="#1d6f42">CSV</text>',
    'pantalla' => '<rect x="2.5" y="3" width="19" height="13" rx="1" fill="#5fa8e8" stroke="#2e6da4"/><path d="M9 21h6M12 16v5" stroke="#555" stroke-width="2"/>',
    'ant' => '<path d="M15.5 3.5L7 12l8.5 8.5" fill="none" stroke="#1e66c8" stroke-width="3.8" stroke-linecap="round" stroke-linejoin="round"/>',
    'seg' => '<path d="M8.5 3.5L17 12l-8.5 8.5" fill="none" stroke="#1e66c8" stroke-width="3.8" stroke-linecap="round" stroke-linejoin="round"/>',
    // 2.333 (03/12/2026, l'usuari: «las flechas se pueden poner en el menú, y más dibujadas»): fletxes plenes per a la barra (anterior / següent)
    'fant' => '<path d="M1.8 12L11.5 3v5.2H22v7.6H11.5V21z" fill="#1e66c8" stroke="#000" stroke-width="1.3" stroke-linejoin="round"/>',
    'fseg' => '<path d="M22.2 12L12.5 3v5.2H2v7.6h10.5V21z" fill="#1e66c8" stroke="#000" stroke-width="1.3" stroke-linejoin="round"/>',
    'primer' => '<path d="M5 4v16" stroke="#1e66c8" stroke-width="3.4" stroke-linecap="round"/><path d="M18.5 4L10.5 12l8 8" fill="none" stroke="#1e66c8" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/>',   // 2.148
    'darrer' => '<path d="M19 4v16" stroke="#1e66c8" stroke-width="3.4" stroke-linecap="round"/><path d="M5.5 4l8 8-8 8" fill="none" stroke="#1e66c8" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/>',
    // 25/11/2026: treballadors actius (persona + rellotge: on és i a quina hora ha entrat)
    'treb_actius' => '<circle cx="8" cy="7" r="3.2" fill="#f1e3cf" stroke="#8a5a1f" stroke-width="1.5"/><path d="M2 20c0-3.6 2.7-6.2 6-6.2 1.4 0 2.6.4 3.6 1.2" fill="none" stroke="#8a5a1f" stroke-width="1.6" stroke-linecap="round"/><circle cx="17" cy="16" r="5.2" fill="#fff" stroke="#2e7d32" stroke-width="1.7"/><path d="M17 13.2V16l2 1.4" fill="none" stroke="#2e7d32" stroke-width="1.7" stroke-linecap="round"/>',
    // 2.220 (l'usuari): a la barra de Treballadors: Llibre registre de jornada (llibre + rellotge) i Conceptes de jornada (etiquetes de colors)
    'llibre_jornada' => '<path d="M3 3h11a2 2 0 0 1 2 2v16H5a2 2 0 0 1-2-2z" fill="#f6ecd9" stroke="#8a5a1f" stroke-width="1.5"/><path d="M3 18.5a2 2 0 0 1 2-2h11" fill="none" stroke="#8a5a1f" stroke-width="1.3"/><path d="M6 7h7M6 10h7M6 13h5" stroke="#b08a5a" stroke-width="1.3"/><circle cx="17.5" cy="16.5" r="5" fill="#fff" stroke="#2e7d32" stroke-width="1.7"/><path d="M17.5 13.8v2.7l2 1.3" fill="none" stroke="#2e7d32" stroke-width="1.7" stroke-linecap="round"/>',
    'concepte_jornada' => '<rect x="2" y="3" width="20" height="5" rx="1" fill="#e53935" stroke="#8e1b18"/><rect x="2" y="9.5" width="20" height="5" rx="1" fill="#7cb342" stroke="#33691e"/><rect x="2" y="16" width="20" height="5" rx="1" fill="#42a5f5" stroke="#1565c0"/><path d="M5 5.5h9M5 12h9M5 18.5h9" stroke="#fff" stroke-width="1.5" stroke-linecap="round"/>',
    // 2.224 (l'usuari): Incidències (triangle d'avís)
    'incid_treb' => '<path d="M12 2.5L22.5 21h-21z" fill="#ffd54f" stroke="#b8860b" stroke-width="1.6" stroke-linejoin="round"/><path d="M12 9v6" stroke="#000" stroke-width="2.6" stroke-linecap="round"/><circle cx="12" cy="18" r="1.4" fill="#000"/>',
    // 2.822: Mesures (una balança) i conceptes de despeses (una moneda amb l'euro)
    'mesura' => '<path d="M12 3v16M6 20.5h12" stroke="#8a5a1f" stroke-width="1.8" stroke-linecap="round"/><path d="M4 6.5h16" stroke="#8a5a1f" stroke-width="1.8" stroke-linecap="round"/><path d="M5 6.5L2 13h6zM19 6.5L16 13h6z" fill="#d9ecfb" stroke="#1e66c8" stroke-width="1.3" stroke-linejoin="round"/>',
    // 2.155: connexió TPV de FACWIN (FTP): un globus amb un endoll
    'ftp' => '<circle cx="10" cy="10" r="7.5" fill="#d9ecfb" stroke="#1e66c8" stroke-width="1.5"/><path d="M2.5 10h15M10 2.5c-2.6 2.2-2.6 12.8 0 15M10 2.5c2.6 2.2 2.6 12.8 0 15" fill="none" stroke="#1e66c8" stroke-width="1.2"/><rect x="14" y="14" width="7" height="6" rx="1.2" fill="#f0a020" stroke="#8a5a1f" stroke-width="1.2"/><path d="M16 14v-2M19 14v-2M17.5 20v2.5" stroke="#8a5a1f" stroke-width="1.4" stroke-linecap="round"/>',
    // 2.235: contrasenya mestra dels terminals (Empresa › Terminal)
    'clau_term' => '<circle cx="7.5" cy="12" r="4.8" fill="#f6c343" stroke="#8a5a1f" stroke-width="1.5"/><circle cx="7.5" cy="12" r="1.6" fill="#fff" stroke="#8a5a1f"/><path d="M12.2 12H21.5M18 12v3.5M20.8 12v2.6" fill="none" stroke="#8a5a1f" stroke-width="2" stroke-linecap="round"/>',
    // 2.526 (l'usuari): Comandes pendents (full de comanda + rellotge)
    'com_pend' => '<path d="M3 2h10l4 4v15H3z" fill="#fff8d6" stroke="#8a5a1f" stroke-width="1.5" stroke-linejoin="round"/><path d="M6 8h8M6 11.5h6M6 15h4" stroke="#8a5a1f" stroke-width="1.4" stroke-linecap="round"/><circle cx="17" cy="16.5" r="5.8" fill="#fff" stroke="#d35400" stroke-width="1.9"/><path d="M17 13.2v3.3l2.3 1.5" fill="none" stroke="#d35400" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>',
    // 2.770: Articles › Canviar condicions en sèrie (llista + fletxa avall + llapis)
    'canvi_seq' => '<rect x="1.5" y="2.5" width="14" height="19" rx="1.2" fill="#fff" stroke="#3b5998" stroke-width="1.3"/><path d="M4 7h9M4 11h9M4 15h9M4 19h6" stroke="#3b5998" stroke-width="1.6"/><path d="M19.5 3v12" stroke="#1e66c8" stroke-width="2.6" stroke-linecap="round"/><path d="M16 12l3.5 3.8L23 12" fill="none" stroke="#1e66c8" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M15 22.5l1-3.2 5.6-5.6 2.2 2.2-5.6 5.6z" fill="#f0a020" stroke="#8a5a1f" stroke-width="1"/>',
    // 2.387: codi per instal·lar un ordinador nou (pantalla + «123»)
    'pc_nou' => '<rect x="1.5" y="3" width="17" height="12" rx="1" fill="#5fa8e8" stroke="#2e6da4"/><path d="M7 20h6M10 15v5" stroke="#555" stroke-width="2"/><rect x="11" y="12" width="12" height="9" rx="1.5" fill="#fff8d6" stroke="#b8860b" stroke-width="1.3"/><text x="17" y="19.2" font-size="6" font-weight="700" fill="#000" text-anchor="middle" font-family="Arial">123</text>',
];
function icona_f(string $n, int $px = 30): string {
    $c = ICONES_F[$n] ?? (isset(ICONOS[$n]) ? '<g fill="none" stroke="#8a5a1f" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . ICONOS[$n] . '</g>' : '');
    return '<svg viewBox="0 0 24 24" width="' . $px . '" height="' . $px . '" aria-hidden="true">' . $c . '</svg>';
}
/**
 * Obre una finestra: títol + barra d'icones. Cada botó: [icona, text, acció] on acció és
 *   'href:pagina.php' (enllaç), 'pdf:pdf.php?...' (obre el visor de PDF), 'submit:nom' (desa el formulari #fitxa), 'id:element' (botó amb id per a JS) o null (encara no fet, en gris).
 *   Un 4t element 'nav' en un 'href:' fa que, si hi ha canvis sense desar, pregunti Grabar / No grabar abans d'anar-hi (2.821).
 */
function finestra(string $titol, string $icona, array $botons, string $avis = ''): void {
    echo '<section class="finestra" aria-label="' . h(t($titol)) . '"><div class="ftitol">' . icona_f($icona, 18) . '<b>' . h(t($titol)) . '</b><span class="sp"></span>'
       . '<a class="ftancar" href="inici.php" title="' . h(t('Tancar')) . '" aria-label="' . h(t('Tancar')) . '"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></a></div>';
    // Norma general (22/11/2026, l'usuari): la lupa sempre el primer botó, a l'esquerra; Sortir sempre l'últim, a la dreta de tot.
    $lupa = array_values(array_filter($botons, fn($b) => is_array($b) && $b[0] === 'cercar'));
    $sortir = array_values(array_filter($botons, fn($b) => is_array($b) && in_array($b[0], ['sortir', 'exit'], true)));
    // 2.311 (l'usuari): el botó INF (['inf', 'INF', 'id:…']) va a la dreta, al costat de Sortir
    $sortir = array_merge(array_values(array_filter($botons, fn($b) => is_array($b) && $b[0] === 'inf')), $sortir);
    $resta = array_values(array_filter($botons, fn($b) => !is_array($b) || !in_array($b[0], ['cercar', 'sortir', 'exit', 'inf'], true)));
    while ($resta && $resta[0] === '|') array_shift($resta);
    while ($resta && end($resta) === '|') array_pop($resta);
    $botons = array_merge($lupa, $lupa && $resta ? ['|'] : [], $resta, $sortir ? [['__sortir__']] : [], $sortir);
    echo '<div class="feines" role="toolbar">';
    foreach ($botons as $b) {
        if (is_array($b) && $b[0] === '__sortir__') { echo '<span class="fdreta"></span>'; continue; }
        if ($b === '|') { echo '<span class="fsep"></span>'; continue; }
        [$ic, $tx, $acc] = $b + [2 => null];
        $tt = h(t($tx)); $in = icona_f($ic, 36) . '<span class="vh">' . $tt . '</span>';
        if ($ic === 'txt' || $ic === 'inf') $in = '<b class="ftxt">' . $tt . '</b>';   // botó de text (com «Norma 34» a FACWIN)
        // 2.66 (l'usuari): «EXIT» verd en lloc de Sortir a les pantalles on sortir NO pregunta (no treballen com les altres)
        if ($ic === 'exit') $in = '<b class="fexit">EXIT</b>';
        // 2.658 (l'usuari: «me dice que aún no está hecha»): un 4t element diu per què l'icona està apagada (si no, «Encara no està fet»)
        if ($acc === null) { echo '<span class="fb off" title="' . $tt . ' - ' . h(t($b[3] ?? 'Encara no està fet')) . '">' . $in . '</span>'; continue; }
        [$tipus, $v] = explode(':', $acc, 2);
        // 2.94 (l'usuari, NORMA GENERAL): l'icona Sortir pregunta sempre (Desar / Sortir sense desar), vagi on vagi; EXIT no pregunta (erp.js)
        if ($tipus === 'href') echo '<a class="fb' . ($ic === 'sortir' ? ' fsortir' : '') . (in_array($ic, ['fant', 'fseg'], true) || ($b[3] ?? '') === 'nav' ? ' fnav' : '') . '" href="' . h($v) . '" title="' . $tt . '">' . $in . '</a>';
        elseif ($tipus === 'pdf') echo '<button type="button" class="fb" data-pdf="' . h($v) . '" data-titol="' . $tt . '" title="' . $tt . '">' . $in . '</button>';
        // fdesar: la ✓ verda de desar (norma general 25/11/2026: pregunta Desar / No desar i deixa la pantalla en blanc, erp.js)
        elseif ($tipus === 'submit') echo '<button class="fb' . ($ic === 'desar' && $v === 'desar' && preg_match('/^(Desar|Gravar)\b/u', $tx) ? ' fdesar' : '') . '" form="fitxa" name="' . h($v) . '" value="1" title="' . $tt . '">' . $in . '</button>';
        // 2.531 (l'usuari: «la lupa als menús ja no hi ha de ser, ja és el F2»): fcercar no es veu (erp.css), menys als aparells tàctils sense teclat
        else echo '<button type="button" class="fb' . ($ic === 'cercar' && in_array($v, ['bcerca', 'bbusca'], true) ? ' fcercar' : '') . '" id="' . h($v) . '" title="' . $tt . '">' . $in . '</button>';
    }
    echo '</div>';
    if ($avis !== '') echo '<div class="favis">' . $avis . '</div>';
    echo '<div class="fcos">';
}
function finestra_fi(): void { echo '</div></section>'; }
/** 2.151: dades del document actual per als filtres de la icona Imprimir (['imprimir', 'Imprimir', 'id:bimprang']; erp.js i docs_imp.php). */
function imp_rang_dades(string $doc, ?array $cab): string {
    $c = $cab ?? [];
    // document nou (en blanc): es proposa l'últim que s'ha fet (abans sortia la data d'avui i sovint no n'hi havia cap)
    $tc = ['alb' => 'albcab', 'com' => 'comcab', 'fac' => 'faccabc', 'calb' => 'albmc', 'ccom' => 'albmped', 'cfac' => 'facmc'][$doc] ?? '';
    if (!$cab && $tc !== '') {
        try { $c = q1("SELECT alb_serie, alb_num, alb_fec FROM `$tc` WHERE `any` = ? AND COALESCE(alb_serie, '') <> 'G'" . (veu_serie() ? '' : " AND COALESCE(alb_serie, '') <> '" . SERIE_PRIVADA . "'") . ' ORDER BY alb_fec DESC, alb_num DESC LIMIT 1', [any_actual()]) ?? []; }
        catch (Throwable $e) { $c = []; }
    }
    // les sèries per triar (com el desplegable del document): les de la fitxa de sèries + les que hi ha als documents; la B només amb permís
    $ss = [];
    try { foreach (q('SELECT g_cod, g_des FROM gserie ORDER BY g_cod') as $r) $ss[strtoupper(trim((string)$r['g_cod']))] = trim((string)$r['g_des']); } catch (Throwable $e) {}
    if ($tc !== '') { try { foreach (q("SELECT DISTINCT alb_serie s FROM `$tc` WHERE COALESCE(alb_serie, '') <> ''") as $r) $ss[strtoupper(trim((string)$r['s']))] ??= ''; } catch (Throwable $e) {} }
    unset($ss['']); if (!veu_serie()) unset($ss[SERIE_PRIVADA]); ksort($ss, SORT_STRING);
    $ops = []; foreach ($ss as $k => $v) $ops[] = [$k, $v];
    // 2.169: data-vist = 1 si és el document que es veu a la pantalla (erp.js el recorda com a «l'últim visualitzat»)
    // 2.450 (l'usuari, 06/12/2026: la pantalla d'imprimir d'albarans i comandes com la de FACWIN però moderna): rutes i formats per triar
    $extra = '';
    if ($doc === 'alb' || $doc === 'com') {
        $rutes = []; try { foreach (q('SELECT g_cod, g_des FROM gruta ORDER BY g_cod') as $r) $rutes[] = [(string)$r['g_cod'], trim((string)$r['g_des'])]; } catch (Throwable $e) {}
        $fmts = [];
        try { foreach (q('SELECT g_cod, g_des, g_dbf FROM gimpres WHERE (g_alb = 1 OR g_ped = 1) AND COALESCE(g_dbf, \'\') <> \'\' ORDER BY g_cod') as $r) $fmts[] = [(string)$r['g_dbf'], trim((string)$r['g_des']) ?: (string)$r['g_dbf']]; } catch (Throwable $e) {}
        $extra = ' data-rutes="' . h(json_encode($rutes, JSON_UNESCAPED_UNICODE)) . '" data-formats="' . h(json_encode($fmts, JSON_UNESCAPED_UNICODE)) . '"';
    }
    return '<div id="imprang" hidden' . $extra . ' data-vist="' . ($cab ? 1 : 0) . '" data-series="' . h(json_encode($ops, JSON_UNESCAPED_UNICODE)) . '" data-doc="' . h($doc) . '" data-ser="' . h((string)($c['alb_serie'] ?? '')) . '" data-num="' . h((string)($c['alb_num'] ?? '')) . '" data-fec="' . h(substr((string)($c['alb_fec'] ?? ''), 0, 10)) . '"></div>';
}
/** Nodes del semàfor de permisos, en l'ordre de FACWIN: cada menú i les seves opcions (sense separadors ni Ventana / ?). */
// 2.346 (03/12/2026, l'usuari: «ordenar el menú general»): el semàfor de permisos (g_ac) va per la POSICIÓ de cada opció de FACWIN.
// Abans es treia de MENUS; ara MENUS es pot ordenar com es vulgui i aquest és l'ordre fix del semàfor (NO s'ha de canviar ni reordenar:
// una opció nova del semàfor només es pot afegir AL FINAL del seu menú... i millor no fer-ho: les opcions noves van amb 'nova' a MENUS).
const SEMAFOR = [
    'Empresa' => ['Seleccionar', 'Series', 'Tipus d\'IVA', 'Treballadors', 'Terminal', 'Sortir'],
    'General' => ['Articles', 'Clients', 'Proveïdors'],
    'Vendes' => ['Albarans de Venda', 'Generar Albarans', 'Plantilles i Viatges', 'Comandes CSV Albarà', 'Lot Vendes', 'Llistat Albarans', 'Ordre d\'Entrega', 'Comprovació Albarans',
                 'Resum Vendes', 'Llistat Costos', 'Resum Costos', 'Informe anual', 'Factures Emeses', 'Generar Factures', 'Llistat Factures', 'Cobrament Factura',
                 'Cobrament albarà', 'Llistat Cobrament', 'Llistat Repartidor', 'Llistat Comisió'],
    'Producció' => ['Llistat de Producció', 'Llistat de Producció Setmana', 'Estadística Producció', 'Llistat de Repartiment', 'Configuració Llistat Repartiment',
                    'Llistat Devolucions', 'Llistat Vendes/Dev. Setmana', 'Llistat Encàrrecs amb Text', 'Informació Article', 'Llistat Incidències', 'Llistat Càrrega Vehicle',
                    'Imprimir Etiqueta', 'Imprimir Fitxa Tècnica'],
    'Magatzem' => ['Albarans de Compra', 'Llistat Albarans', 'Estadística Compra Anual', 'Generar Factures Compra', 'Incidències Articles Compra', 'Comandes', 'Llistat Comandes',
                   'Llistat Moviments Magatzem', 'Inventari', 'Llistat Stock Actual', 'Magatzem', 'Llistat Lot', 'Llistat Traçabilitat', 'Llistat Fabricació', 'Iniciar Stock'],
    'Comptabilitat' => ['Entrada d\'Apunts', 'Factures Rebudes', 'Llistat Factures Rebudes', 'Llistat Factures', 'Llistat Factures IRPF', 'Gestió Cobrament-Pagament',
                        'Documents a Comptabilitat', 'Informe anual', 'Pla General Comptable', 'Llistat Subcomptes', 'Llistat Llibre Major', 'Modificar el Major', 'Balanç',
                        'Impostos', 'Llistat d\'Apunts entre dates', 'Llistat General Factures', 'Informes Anuals', 'Apunts Predefinits', 'Utilitats d\'Apunts', 'Conceptes',
                        'Analítica', 'Tancament de l\'Exercici'],
    'Botigues Caixa' => ['Informe Z', 'Informe Venda-Devolucions', 'Botigues Tresoreria', 'Botigues Desquadrament'],
    'Utilitats' => ['Pujar PDF de documents', 'Formats d\'impressió'],
    'Formulació' => ['Entrada Fórmula'],
];
/** La pàgina d'una opció pel seu text: primer dins del seu menú (i submenús); si no hi és, a qualsevol menú. */
function menu_pagina(string $menu, string $text): ?string {
    $busca = function (array $ops) use (&$busca, $text) {
        foreach ($ops as $o) {
            if ($o === '-') continue;
            if (is_array($o[1] ?? null)) { $r = $busca($o[1]); if ($r !== false) return $r; continue; }
            if ($o[0] === $text && ($o[2] ?? '') !== 'nova') return $o[1];
        }
        return false;
    };
    $r = $busca(MENUS[$menu] ?? []);
    if ($r !== false) return $r;
    foreach (MENUS as $ops) { $r = $busca($ops); if ($r !== false) return $r; }
    return null;
}
function menu_nodes(): array {
    $n = [];
    foreach (SEMAFOR as $menu => $textos) {
        $n[] = ['t' => $menu, 'nivell' => 0, 'p' => null];
        foreach ($textos as $t) $n[] = ['t' => $t, 'nivell' => 1, 'p' => menu_pagina($menu, $t)];
    }
    return $n;
}
/** 2.675 (11/12/2026, l'usuari: «tendrías de generar los semáforos de la pantalla de oficina, no concuerdan con el menú»): les línies del semàfor
 *  surten del menú tal com es veu (menus(): mateixos menús, ordre i submenús). Cada línia: t (text), niv (0 menú, 1 opció o submenú, 2 opció
 *  d'un submenú), p (pàgina; null als títols), amagat (opció que no surt al menú però és una icona d'una pantalla). Les grises (encara no fetes) i Sortir, fora. */
function sem_nodes(): array {
    static $o = null; if ($o !== null) return $o;
    // 2.677 (l'usuari: «ahora están con listas pero las estás poniendo mal»): el semàfor surt del MENÚ PER FRANGES (el que es veu des de la 2.625):
    //   franja (niv 0) › carpeta (niv 1) › opció (niv 2), amb el mateix ordre i els mateixos números (Ctrl + número). Es desa per pàgina com a la 2.675.
    try {
        require_once __DIR__ . '/franges.php';
        $amag = []; $marca = function (array $ops) use (&$marca, &$amag) { foreach ($ops as $x) { if (!is_array($x)) continue; if (is_array($x[1] ?? null)) { $marca($x[1]); continue; } if (is_string($x[1] ?? null) && ($x[3] ?? '') === 'amagat') $amag[$x[1]] = true; } };
        foreach (menus() as $ops) $marca($ops);
        $o = []; $fi = 0;
        foreach (franges() as $franja => $carpetes) {
            $fi++; $o[] = ['t' => $franja, 'niv' => 0, 'p' => null, 'num' => (string)$fi]; $ci = 0;
            foreach ($carpetes as $carpeta => $ops) {
                $ci++; $o[] = ['t' => $carpeta, 'niv' => 1, 'p' => null, 'num' => (string)$ci]; $oi = 0;
                foreach ($ops as [$txt, $p]) { $oi++; if (in_array((string)strtok($p, '?'), ['salir.php', 'inici.php'], true)) continue; $o[] = ['t' => $txt, 'niv' => 2, 'p' => $p, 'amagat' => isset($amag[$p]), 'num' => (string)$oi]; }
            }
        }
        if ($o) return $o;
    } catch (Throwable $e) { error_log('erpweb sem_nodes franges: ' . $e->getMessage()); }
    $o = [];
    $afegeix = function (array $ops, int $niv) use (&$afegeix, &$o) {
        foreach ($ops as $x) {
            if ($x === '-' || !is_array($x)) continue;
            if (is_array($x[1] ?? null)) { $i = count($o); $o[] = ['t' => $x[0], 'niv' => $niv, 'p' => null]; $afegeix($x[1], $niv + 1); if (count($o) === $i + 1) array_pop($o); continue; }
            if (!is_string($x[1] ?? null) || in_array((string)strtok($x[1], '?'), ['salir.php', 'inici.php'], true)) continue;
            $o[] = ['t' => $x[0], 'niv' => $niv, 'p' => $x[1], 'amagat' => ($x[3] ?? '') === 'amagat'];
        }
    };
    foreach (menus() as $menu => $ops) { $i = count($o); $o[] = ['t' => $menu, 'niv' => 0, 'p' => null]; $afegeix($ops, 1); if (count($o) === $i + 1) array_pop($o); }
    return $o;
}
/** El treballador que ha entrat pot obrir aquesta pàgina? (semàfor) */
/** 2.600: Incidències (abans només una icona de Treballadors) surt al menú de qui pot entrar a Treballadors. 2.608: i Treballs a fer. */
// 2.790.5 (17/12/2026, l'usuari: «el icono de Utilitats en Oficina solo lo puedo ver yo con la llave maestra»): les pantalles d'Utilitats,
// només amb la sessió de la llave maestra (entrada.php posa $_SESSION['mestra']); per a la resta ni surten al menú ni s'obren
const PAGINES_MESTRA = ['facwin.php', 'tpvwin.php', 'pdfs.php', 'espai.php', 'menus_imp.php', 'copia.php', 'restaurar.php', 'fitxer_facwin.php', 'registre.php'];   // registre.php (l'usuari, el mateix dia): Empresa › Registre d'activitat, també
// 2.857 (20/12/2026, l'usuari): també amb la sessió d'un treballador si s'han obert amb la icona invisible de dalt (mestra_ut.php); es tanquen soles al cap de 30 minuts sense fer-les servir
const UTILITATS_TEMPS = 1800;
function utilitats_obert(): bool { return !empty($_SESSION['mestra']) || (int)($_SESSION['mestra_ut'] ?? 0) > time(); }
function pagina_mestra(?string $pagina): bool { return $pagina !== null && $pagina !== '' && in_array(basename((string)strtok($pagina, '?')), PAGINES_MESTRA, true); }
function nomes_mestra(?string $pagina): bool { return pagina_mestra($pagina) && !utilitats_obert(); }
function pot_entrar(?string $pagina): bool { if (pagina_mestra($pagina)) return utilitats_obert(); if ($pagina && in_array(strtok($pagina, '?'), ['avisos_inc.php', 'treballs.php'], true)) $pagina = 'treballadors.php'; $pagina = ['holding_ops.php' => 'apunts.php', 'holding_grup.php' => 'comptes.php', 'holding_fiscal.php' => 'llibreiva.php'][(string)$pagina] ?? $pagina; return !$pagina || !in_array((string)strtok($pagina, '?'), (array)($_SESSION['nega'] ?? []), true); }
/** Botons dels llistats: Impressora, Pantalla, E-mail i Sortir (el formulari #fitxa porta data-llistat="pagina_imp.php"). */
function llistat_botons(): array {
    return [['imprimir', 'Impressora', 'id:bimp'], ['pantalla', 'Pantalla', 'id:bpant'], ['email', 'E-mail', 'id:bmail'], ['guardar', 'Guardar com', 'id:bgua'], ['sortir', 'Sortir', 'href:inici.php']];
}
/** 2.199 (l'usuari): l'usuari actiu (foto i nom) a la dreta del menú; en clicar-hi, «Vols sortir del programa?» (marc_fi). */
function boto_usuari(): string {
    $u = (string)($_SESSION['usuari'] ?? '');
    return '<button type="button" class="busuari" id="busuari" data-preg="' . h(t('Vols sortir del programa?') . ($u !== '' ? ' (' . $u . ')' : '')) . '" title="' . h(t('Usuari actiu') . ' · ' . t('Sortir del programa')) . '">'
         . (treb_foto_img((int)($_SESSION['treb'] ?? 0), 22) ?: '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" class="ico"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>')
         . '<span>' . h($u !== '' ? $u : t('Usuari')) . '</span></button>';
}
/** 2.199 (l'usuari): botó Tornar dels llistats oberts des d'un document (Comandes, Albarans, Factures): ?torna=pagina.php?k=... */
function boto_tornar(): ?array {
    $t = (string)($_GET['torna'] ?? '');
    return $t !== '' && pantalla_valida($t) ? ['ant', 'Tornar', 'href:' . $t] : null;
}
/** Botons d'un llistat obert des d'un document: Impressora, Pantalla i Tornar. */
function llistat_botons_tornar(): array {
    $t = boto_tornar();
    return $t ? [['imprimir', 'Impressora', 'id:bimp'], ['pantalla', 'Pantalla', 'id:bpant'], '|', $t] : llistat_botons();
}
/** Finestra de cerca (s'obre amb la lupa o F2): escrivint surt la llista al moment; fletxes i Enter per obrir. */
function finestra_cerca(string $titol, string $api, string $url, string $placeholder, string $doc = ''): void {   // 2.878: $doc = finestra de capçaleres i línies (erp.js erpCercaDocs)
    echo '<dialog id="dcerca" class="dcerca ample" aria-label="' . h(t($titol)) . '"' . ($doc !== '' ? ' data-doc="' . h($doc) . '"' : '') . '><div class="ftitol"><b>' . h(t($titol)) . '</b><span class="sp"></span>'
       . '<form method="dialog"><button class="ftancar" aria-label="' . h(t('Tancar')) . '"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></button></form></div>'
       . '<div class="dcos"><input type="search" id="cerca" placeholder="' . h(t($placeholder)) . '" autocomplete="off" data-api="' . h($api) . '" data-url="' . h($url) . '" aria-label="' . h(t($titol)) . '">'
       . '<ul id="resultats" class="resultats cols" role="listbox"></ul></div></dialog>';
}

// ---- Marco fijo (como la ventana principal de FACWIN) ----
// index.php es el marco: título, menús, barra de iconos y barra de estado se cargan UNA vez y cada pantalla se abre
// dentro (iframe "pantalla"). Así la pantalla completa no se pierde al cambiar de pantalla.
/** La petición viene de dentro del marco (el navegador lo indica con Sec-Fetch-Dest). */
function en_marc(): bool { return ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'iframe'; }

/** 1.64: dígits de les subcomptes de l'exercici (la llargada més habitual del pla de comptes; 9 si no n'hi ha). Es guarda a la sessió. */
function subcta_llargada(int $any): int {
    if (!empty($_SESSION['subl'][$any])) return (int)$_SESSION['subl'][$any];
    $l = 9;
    try { $r = q1('SELECT LENGTH(g_cod) l FROM subcta WHERE `any` = ? AND g_cod REGEXP ? GROUP BY LENGTH(g_cod) ORDER BY COUNT(*) DESC LIMIT 1', [$any, '^[0-9]+$']); if ($r && (int)$r['l'] >= 4) $l = (int)$r['l']; } catch (Throwable $e) {}
    return $_SESSION['subl'][$any] = $l;
}
/** 2.439: aspecte modern (galeta erp_aspecte, es canvia amb boto_aspecte()). */
// 2.448 (l'usuari: «de momento se queda en el anterior, así no sale bien, quita la marca en artículos»): apagat per a tothom, encara que tingui la galeta;
// el codi es queda per si es torna a provar (tornar a posar la línia de la galeta i boto_aspecte() a articles.php).
function aspecte_modern(): bool { return false; }
/** Botó per passar d'aspecte clàssic a modern i tornar (només galeta + recarregar tot el programa). */
function boto_aspecte(): string {
    $m = aspecte_modern();
    return '<button type="button" class="baspecte" title="' . h(t($m ? 'Tornar a l\'aspecte d\'abans' : 'Provar l\'aspecte modern')) . '" onclick="document.cookie=\'erp_aspecte=' . ($m ? 'classic' : 'modern') . ';path=/;max-age=31536000;SameSite=Lax\';(window.top||window).location.reload()">' . ($m ? '↩ ' . h(t('Aspecte clàssic')) : '✨ ' . h(t('Aspecte modern'))) . '</button>';
}
function html_inici(string $titulo, string $classe = ''): void {
    // translate="no" + notranslate: que Edge/Chrome no ofereixin traduir la pàgina (l'idioma el posa la fitxa de l'Empresa)
    echo '<!doctype html><html lang="' . idioma() . '" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">';
    $anyT = 0; if (!empty($_SESSION['ok'])) { try { $anyT = any_actual(); } catch (Throwable $e) {} }   // exercici de treball: erp.js avisa si un document és d'un altre any
    $subl = $anyT ? subcta_llargada($anyT) : 0;   // 1.64: dígits de les subcomptes (erp.js: 57*1 → 570000001)
    if (!empty($_SESSION['ok'])) echo '<meta name="csrf" content="' . h(csrf()) . '">';   // 2.761: per a erp.js (veure una clau amb la llave maestra) a les pantalles sense formulari amb csrf
    echo '<title>' . h(t($titulo)) . ' - Oficina</title><link rel="stylesheet" href="assets/erp.css?v=' . rawurlencode(ERP_VERSION) . '">' . ERP_APP_HEAD . imp_script() . '</head><body' . (($cl = trim($classe . (aspecte_modern() ? ' modern' : ''))) !== '' ? ' class="' . $cl . '"' : '') . ($anyT ? ' data-any="' . $anyT . '" data-cal="' . calendari_estil() . '"' : '') . ($subl ? ' data-subl="' . $subl . '"' : '') . '>';
}
/** Título (empresa - año), menús, barra de iconos y ejercicio. $target: dónde se abren las opciones ('pantalla' en el marco). */
function capcalera(string $actual, string $target = '', string $p = ''): void {
    $f = null; try { $f = ficha_empresa(); } catch (Throwable $e) { error_log('erpweb: ' . $e->getMessage()); }
    $nomEmp = empresa_actual() . ' - ' . ($f['em_nom'] ?? '(sense empresa)') . ' - ' . any_actual();
    $tg = $target ? ' target="' . h($target) . '"' : '';
    // Com la barra de títol de FACWIN: només l'empresa i l'any (per sortir: Empresa > Sortir; pantalla completa: F11)
    // ptitol: el títol de la pantalla oberta, al mig de la línia de l'empresa i en verd (el posa erp.js de la pantalla; 22/11/2026)
    // Sense la X de tancar a la línia de l'empresa (22/11/2026, norma de l'usuari: ja hi ha Sortir a cada pantalla; l'Oficina es tanca amb Empresa > Sortir)
    // Avís parpellejant a la primera fila (22/11/2026, l'usuari): aparells que esperen autorització; clic → Sí / No (avis_term.php). Només a qui pot obrir Empresa > Terminal.
    $pend = $target && pot_entrar('terminal.php') ? terminals_pendents() : 0;
    $avis = $target && pot_entrar('terminal.php') ? '<button type="button" class="avis-term" id="avisTerm"' . ($pend ? '' : ' hidden') . '>⚠ ' . h(t('Aparells esperant autorització')) . ': <span id="avisTermN">' . $pend . '</span></button>' : '';
    if ($target) $avis .= avis_web_boto() . avis_inc_boto();
    // 2.432 (l'usuari: «a dalt a l'esquerra surt el rètol fleca360, treu-lo que em confon»): l'Oficina ja no el porta
    echo '<header class="titol"><b>' . h($nomEmp . capcalera_qui()) . '</b>' . $avis .'<span class="sp"></span><span class="ptitol" id="ptitol" hidden></span>'
       . '<span class="hbase' . (web_proves() ? ' hprov' : '') . '" title="' . h(t('Base de dades amb què treballa aquesta Oficina') . ': ' . (string)cfg('base')) . '">' . h(base_nom() . ' · ' . motor_nom()) . (web_real() ? '' : ' · ' . h(t('PROVES'))) . '</span></header>';   // 22/11/2026 (l'usuari): per vigilar a quina base es treballa
    echo '<nav class="menus" aria-label="Menú">';
    foreach (menus() as $nom => $ops) {
        echo '<div class="menu"><button type="button" class="mb" aria-haspopup="true" aria-expanded="false">' . h(t($nom)) . '</button><div class="drop" role="menu">';
        if (!$ops) echo '<span class="op off">' . h(t('(pendent)')) . '</span>';
        $nofet = h(t('Encara no està fet'));
        $pinta = function (array $ops) use (&$pinta, $nofet, $actual, $tg) {
            foreach ($ops as $o) {
                if ($o === '-') { echo '<hr>'; continue; }
                if (($o[3] ?? '') === 'amagat') continue;   // 2.94: opció fora del menú (però segueix comptant al semàfor de permisos)
                [$t, $pg] = $o;
                // 2.193: SUBMENÚ (com FACWIN, amb la fletxa ›): s'obre al costat en passar-hi el ratolí o tocar-lo
                if (is_array($pg)) { echo '<div class="sub" role="none"><span role="menuitem" aria-haspopup="true" class="op opsub" tabindex="-1">' . h(t($t)) . '</span><div class="drop drop2" role="menu">'; $pinta($pg); echo '</div></div>'; continue; }
                if ($pg && !pot_entrar($pg)) { echo '<span role="menuitem" aria-disabled="true" class="op off nega" title="' . h(t('Sense permís')) . '">' . h(t($t)) . '</span>'; continue; }
                echo $pg ? '<a role="menuitem" class="op' . (strtok($pg, '?') === $actual ? ' on' : '') . '" href="' . h($pg) . '"' . (str_ends_with($pg, 'salir.php') ? ' target="_top"' : $tg) . '>' . h(t($t)) . '</a>'
                         : '<span role="menuitem" aria-disabled="true" class="op off" title="' . $nofet . '">' . h(t($t)) . '</span>';
            }
        };
        $pinta($ops);
        echo '</div></div>';
    }
    echo ($target ? '<span class="sp"></span>' . boto_usuari() : '') . '</nav><div class="barra">';
    foreach (barra() as [$t, $pg, $ic]) {
        $in = icono($ic) . '<span>' . h(t($t)) . '</span>';
        if ($pg && !pot_entrar($pg)) { echo '<span class="bt off" title="' . h(t('Sense permís')) . '">' . $in . '</span>'; continue; }
        echo $pg ? '<a class="bt" href="' . h($pg) . '"' . $tg . '>' . $in . '</a>' : '<span class="bt off" title="' . h(t('Encara no està fet')) . '">' . $in . '</span>';
    }
    echo '<form class="exercici" method="post" action="index.php" target="_top"><input type="hidden" name="csrf" value="' . h(csrf()) . '">'
       . '<input type="hidden" name="p" id="pactual" value="' . h($p) . '"><label>' . h(t('Exercici')) . '<select name="cambiar_any" onchange="this.form.submit()">';
    $anys = []; try { $anys = anys_empresa(empresa_actual()); } catch (Throwable $e) {}
    if (!in_array(any_actual(), $anys, true)) array_unshift($anys, any_actual());
    foreach ($anys as $a) echo '<option' . ($a === any_actual() ? ' selected' : '') . '>' . $a . '</option>';
    echo '</select></label></form>';
    // Sortir de l'Oficina, a la dreta de tot de la barra d'accessos (22/11/2026, l'usuari); erp.js (#tancar) tanca la sessió i la finestra
    // 2.202 (l'usuari): al marc ja no hi ha el botó Sortir: se surt clicant l'usuari actiu (a la dreta del menú). Només a la pantalla solta (sense marc).
    if (!$target) echo '<a class="bt bsortir" href="salir.php" target="_top" id="tancar" title="' . h(t('Sortir de l\'Oficina')) . '">' . icona_f('sortir', 34) . '<span>' . h(t('Sortir')) . '</span></a>';
    echo '</div>';
}
/** 2.414 (l'usuari: «al costat de l'empresa ha de sortir el terminal i l'usuari»): «· 🖥 Terminal 12 NOM · 👤 XAVI» per a la primera fila. */
function capcalera_qui(): string {
    $p = [];
    $n = (int)($_SESSION['term'] ?? 0);
    if ($n > 0) {
        $nom = ''; try { $nom = trim((string)(q1('SELECT em_des FROM terminal WHERE em_ter = ?', [$n])['em_des'] ?? '')); } catch (Throwable $e) {}
        $p[] = '🖥 ' . t('Terminal') . ' ' . $n . ($nom !== '' ? ' ' . $nom : '');
    }
    $u = trim((string)($_SESSION['usuari'] ?? ''));
    if ($u !== '') $p[] = '👤 ' . $u;
    return $p ? ' · ' . implode(' · ', $p) : '';
}
/** 2.410 (l'usuari: «encàrrec per web → avís a l'Oficina, parpellejant fins que el miren»): botó verd de la primera fila (el script, a marc_fi). */
function avis_web_boto(): string {
    if (!pot_entrar('encarrecs.php') || es_holding()) return '';
    return '<button type="button" class="avis-term avis-web" id="avisWeb" hidden>🌐 ' . h(t('Encàrrecs nous per internet')) . ': <span id="avisWebN">0</span></button>';
}
/** 2.601 (l'usuari): avís parpellejant de les incidències sense llegir de qui hi ha ara (Oficina i Obrador); sense cap pendent, el botó es queda quiet per crear-ne o mirar-les. */
/** 2.868 (l'usuari: «cada ordenador ha de tener su icono de impresoras», «en la Oficina, sin llave»): 🖨 a la primera fila, obre les impressores
 *  d'aquest aparell (impressores.php ja només ensenya les seves); no demana la llave ni el permís del semàfor. */
function imp_boto(): string {
    if (empty($_SESSION['term']) || !empty($_SESSION['botiga'])) return '';
    return '<a class="impbtn" href="impressores.php" target="pantalla" title="' . h(t('Les impressores d\'aquest ordinador')) . '">🖨 ' . h(t('Impressores')) . '</a>';
}
function avis_inc_boto(): string { return !empty($_SESSION['treb']) || !empty($_SESSION['mestra']) ? '<button type="button" class="incbtn" id="avisInc" hidden></button>' : ''; }
function avis_inc_js(): string {
    if (avis_inc_boto() === '') return '';
    $tx = []; foreach (['Incidències', 'Incidències sense llegir', 'Sense connexió amb el servidor.', 'Hi ha un text sense enviar. Torna a prémer Tancar per sortir sense enviar-lo.', 'Urgent', 'Important', 'Avís', 'Informe', 'Núm.', 'Per a', 'Sense llegir',
        'Llegida per', 'Escriu la resposta', 'Enviar la resposta', 'Resolta', 'Deixar-ho', 'Llegida', 'Contestar o resoldre', 'Per a qui és?', 'Tots els que reben incidències', 'Concepte', 'Descripció del problema', 'Enviar la incidència',
        'No tens cap incidència oberta.', 'Nova incidència', 'Totes llegides', 'Tancar', 'No s\'ha pogut desar.', 'Primer envia la resposta que tens a mitges (o prem Deixar-ho).', 'Escriu la resposta.', 'Tria per a qui és.', 'Escriu la descripció del problema.',
        'Enviar a un altre treballador', 'Enviada a', 'A qui l\'envies?', 'Comentari', 'Enviar', 'Tria a quin treballador l\'envies.', 'Cap altre treballador té Incidències en verd al semàfor.'] as $s) $tx[$s] = t($s);
    // qui: a l'Obrador canvia amb «Qui treballa ara?» (obTreb, el posa posaCur)
    return '<script src="../tpvweb/assets/incid.js?v=' . rawurlencode(ERP_VERSION) . '"></script><script>(function () { if (!window.F360Incid) return; window.obTreb = window.obTreb || ' . (int)($_SESSION['treb'] ?? 0) . ';
  window.erpIncid = F360Incid({ btn: document.getElementById("avisInc"), url: function (f) { return "incid_api.php?f=" + f; }, qui: function () { return window.obTreb; }, csrf: function () { return ' . json_encode(csrf()) . '; },
    foto: function (id, n) { return "incid_api.php?f=foto&id=" + id + "&n=" + n; }, txt: ' . json_encode($tx, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ' }); })();</script>';
}
function peu(): void {
    // (l'avís d'aparells esperant autorització ara és a la primera fila, parpellejant: capcalera())
    echo '<footer class="estat"><span id="data">' . date('d/m/Y') . '</span><span id="hora">' . date('G:i:s') . '</span>' . (!empty($_SESSION['term']) ? '<span>' . h(t('Terminal')) . ' ' . (int)$_SESSION['term'] . '</span>' : '') . '<span>' . treb_foto_img((int)($_SESSION['treb'] ?? 0), 14) . h(t('Usuari')) . ' ' . h($_SESSION['usuari'] ?? '') . '</span><span>' . h(base_nom() . ' · ' . motor_nom()) . '</span><span>v' . h(ERP_VERSION) . '</span></footer>';
}
// ---- 2.196 (29/11/2026, l'usuari, captura de Dolibarr): DISSENY NOU en proves ----
// A dalt, els menús com a icona + text; a l'esquerra, un buscador i les opcions del menú triat; la pantalla a la dreta.
// 2.625: ja no es pot triar (el menú és el de franges); marc_nou queda sense ús.
const ICONES_MENU = [
    'Inici' => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
    'Empresa' => '<path d="M4 21V5l8-2v18"/><path d="M12 8h8v13"/><path d="M7 8h2M7 12h2M7 16h2M15 12h2M15 16h2M2 21h20"/>',
    'General' => '<path d="M3 6h7l2 2h9v11H3z"/><path d="M3 10h18"/>',
    'Facturació' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>', 'Impostos' => '<circle cx="7.5" cy="7.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/><path d="M19 5L5 19"/>',   // 2.588
    'Vendes' => '<path d="M5 8h14l-1 13H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
    'Producció' => '<path d="M3 21V10l5 3V10l5 3V10l5 3V4h3v17z"/><path d="M7 17h2M12 17h2"/>',
    'Magatzem' => '<path d="M3 9l9-5 9 5v12H3z"/><path d="M7 21v-8h10v8M7 17h10"/>',
    'Comptabilitat' => '<path d="M3 9l9-5 9 5z"/><path d="M5 9v9M10 9v9M14 9v9M19 9v9M3 21h18"/>',
    'Botigues Caixa' => '<path d="M4 9l1.5-5h13L20 9"/><path d="M4 9a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0"/><path d="M5 11v10h14V11M10 21v-5h4v5"/>',
    'Grup' => '<rect x="9" y="3" width="6" height="5"/><rect x="3" y="16" width="6" height="5"/><rect x="15" y="16" width="6" height="5"/><path d="M12 8v4M6 16v-4h12v4"/>',
    'Utilitats' => '<path d="M14.5 6.5a4 4 0 0 0 5 5L12 19a2.1 2.1 0 0 1-3-3z"/><path d="M14.5 6.5L17 4l3 3-2.5 2.5"/>',
    'Formulació' => '<path d="M9 3h6M10 3v6l-5 10a1.5 1.5 0 0 0 1.3 2h11.4a1.5 1.5 0 0 0 1.3-2l-5-10V3"/><path d="M7 15h10"/>',
];
/** 2.625 (l'usuari: «deja el último menú»): el menú central per franges (inc/franges.php) és el de tothom, sense botó per canviar. Mai a l'Obrador ni a la sessió de botiga. */
function menu_franges(): bool { return empty($_SESSION['obrador']) && empty($_SESSION['botiga']); }
/** Les opcions d'un menú a la columna esquerra (els submenús, com a títol amb les seves opcions a sota). */
function columna_ops(array $ops, string $actual): void {
    foreach ($ops as $o) {
        if ($o === '-') { echo '<hr>'; continue; }
        if (($o[3] ?? '') === 'amagat') continue;
        [$t, $pg] = $o;
        if (is_array($pg)) { echo '<div class="dsub"><span class="dsubt" tabindex="0">' . h(t($t)) . '</span>'; columna_ops($pg, $actual); echo '</div>'; continue; }
        if ($pg && !pot_entrar($pg)) { echo '<span class="op off nega" title="' . h(t('Sense permís')) . '">' . h(t($t)) . '</span>'; continue; }
        echo $pg ? '<a class="op' . (strtok($pg, '?') === $actual ? ' on' : '') . '" href="' . h($pg) . '"' . (str_ends_with($pg, 'salir.php') ? ' target="_top"' : ' target="pantalla"') . '>' . h(t($t)) . '</a>'
                 : '<span class="op off" title="' . h(t('Encara no està fet')) . '">' . h(t($t)) . '</span>';
    }
}
function marc_nou(string $p): void {
    $actual = (string)strtok($p, '?');
    html_inici('Oficina', 'marc nou');
    $f = null; try { $f = ficha_empresa(); } catch (Throwable $e) {}
    $pend = pot_entrar('terminal.php') ? terminals_pendents() : 0;
    $avis = pot_entrar('terminal.php') ? '<button type="button" class="avis-term" id="avisTerm"' . ($pend ? '' : ' hidden') . '>⚠ ' . h(t('Aparells esperant autorització')) . ': <span id="avisTermN">' . $pend . '</span></button>' : '';
    $avis .= avis_web_boto() . avis_inc_boto();
    echo '<header class="titol"><b>' . h(empresa_actual() . ' - ' . ($f['em_nom'] ?? '(sense empresa)') . ' - ' . any_actual() . capcalera_qui()) . '</b>' . $avis . '<span class="sp"></span><span class="ptitol" id="ptitol" hidden></span>'
       . '<span class="hbase' . (web_proves() ? ' hprov' : '') . '" title="' . h(t('Base de dades amb què treballa aquesta Oficina') . ': ' . (string)cfg('base')) . '">' . h(base_nom() . ' · ' . motor_nom()) . (web_real() ? '' : ' · ' . h(t('PROVES'))) . '</span></header>';
    $menus = ['Inici' => null] + array_filter(menus(), fn($o, $k) => !in_array($k, ['Ventana', '?'], true), ARRAY_FILTER_USE_BOTH);
    // barra de dalt: icona + text de cada menú; a la dreta, l'exercici i Sortir
    echo '<nav class="dmenus" aria-label="Menú">';
    $i = 0;
    foreach ($menus as $nom => $ops) {
        echo '<button type="button" class="dm" data-m="' . $i++ . '"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" class="ico">' . (ICONES_MENU[$nom] ?? '') . '</svg><span>' . h(t($nom)) . '</span></button>';
    }
    echo '<span class="sp"></span>' . boto_usuari() . '<form class="exercici" method="post" action="index.php" target="_top"><input type="hidden" name="csrf" value="' . h(csrf()) . '">'
       . '<input type="hidden" name="p" id="pactual" value="' . h($p) . '"><label>' . h(t('Exercici')) . '<select name="cambiar_any" onchange="this.form.submit()">';
    $anys = []; try { $anys = anys_empresa(empresa_actual()); } catch (Throwable $e) {}
    if (!in_array(any_actual(), $anys, true)) array_unshift($anys, any_actual());
    foreach ($anys as $a) echo '<option' . ($a === any_actual() ? ' selected' : '') . '>' . $a . '</option>';
    echo '</select></label></form></nav>';   // 2.202: sense botó Sortir (es fa amb l'usuari actiu)
    // columna esquerra: buscador + les opcions de cada menú (només se'n veu una)
    echo '<div class="dmarc"><aside class="dlat" id="dlat"><div class="dbusc"><input type="search" id="dbuscar" placeholder="' . h(t('Buscar opció...')) . '" autocomplete="off" aria-label="' . h(t('Buscar opció')) . '">'
       . '<button type="button" class="dplega" id="dplega" title="' . h(t('Amagar la columna')) . '" aria-label="' . h(t('Amagar la columna')) . '">«</button></div>';
    $i = 0;
    foreach ($menus as $nom => $ops) {
        echo '<div class="drop dpanel" data-m="' . $i++ . '" hidden><h3>' . h(t($nom)) . '</h3>';
        if ($ops === null) {   // Inici: la pantalla principal i els accessos de la barra d'icones de sempre
            echo '<a class="op dacc' . ($actual === 'inici.php' ? ' on' : '') . '" href="inici.php" target="pantalla">' . '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" class="ico">' . ICONES_MENU['Inici'] . '</svg>' . h(t('Pantalla principal')) . '</a><hr>';
            foreach (barra() as [$t, $pg, $ic]) {
                if ($pg && !pot_entrar($pg)) { echo '<span class="op off dacc" title="' . h(t('Sense permís')) . '">' . icono($ic, 20) . h(t($t)) . '</span>'; continue; }
                echo '<a class="op dacc' . (strtok($pg, '?') === $actual ? ' on' : '') . '" href="' . h($pg) . '" target="pantalla">' . icono($ic, 20) . h(t($t)) . '</a>';
            }
        } else columna_ops($ops, $actual);
        echo '</div>';
    }
    echo '<p class="dres" id="dres" hidden>' . h(t('No s\'ha trobat cap opció')) . '</p></aside>';
    echo '<button type="button" class="dobre" id="dobre" hidden title="' . h(t('Mostrar la columna')) . '" aria-label="' . h(t('Mostrar la columna')) . '">»</button>';
    echo '<iframe name="pantalla" id="pantalla" title="Pantalla" src="' . h($p) . '"></iframe></div>';
    peu();
    echo '<script>(function () {
  var bs = document.querySelectorAll(".dm[data-m]"), ps = document.querySelectorAll(".dpanel"), q = document.getElementById("dbuscar"), res = document.getElementById("dres");
  function tria(m) { bs.forEach(function (b) { b.classList.toggle("on", b.dataset.m === String(m)); }); ps.forEach(function (p) { p.hidden = p.dataset.m !== String(m); }); try { localStorage.setItem("erp_dmenu", m); } catch (e) {} }
  bs.forEach(function (b) { b.addEventListener("click", function () { q.value = ""; filtra(); tria(b.dataset.m); document.body.classList.remove("dtancat"); }); });
  // buscador: busca a TOTS els menús
  function filtra() {
    var t = q.value.trim().toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, ""), n = 0;
    document.body.classList.toggle("dbusca", t !== "");
    document.querySelectorAll(".dpanel .op").forEach(function (a) { var ok = !t || a.textContent.toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "").indexOf(t) >= 0; a.classList.toggle("dno", !ok); if (t && ok) n++; });
    ps.forEach(function (p) { if (t) p.hidden = !p.querySelector(".op:not(.dno)"); });
    if (!t) tria(localStorage.getItem("erp_dmenu") || 0);
    res.hidden = !t || n > 0;
  }
  q.addEventListener("input", filtra);
  q.addEventListener("keydown", function (ev) { if (ev.key === "Enter") { var a = document.querySelector(".dpanel:not([hidden]) a.op:not(.dno)"); if (a) a.click(); } if (ev.key === "Escape") { q.value = ""; filtra(); } });
  // el menú de la pantalla oberta; si no, l\'últim triat
  var on = document.querySelector(".dpanel a.op.on:not(.dacc)"), m = on ? on.closest(".dpanel").dataset.m : null;
  try { if (m === null) m = localStorage.getItem("erp_dmenu"); } catch (e) {}
  tria(m || 0);
  // amagar / mostrar la columna
  var ob = document.getElementById("dobre");
  function plega(s) { document.body.classList.toggle("dtancat", s); ob.hidden = !s; try { localStorage.setItem("erp_dtancat", s ? "1" : ""); } catch (e) {} }
  document.getElementById("dplega").addEventListener("click", function () { plega(true); });
  ob.addEventListener("click", function () { plega(false); });
  try { if (localStorage.getItem("erp_dtancat")) plega(true); } catch (e) {}
  // en obrir una pantalla, marca la seva opció
  document.getElementById("pantalla").addEventListener("load", function () { var u = ""; try { u = this.contentWindow.location.pathname.split("/").pop(); } catch (e) {}
    document.querySelectorAll(".dpanel a.op").forEach(function (a) { a.classList.toggle("on", a.getAttribute("href").split("?")[0] === u); }); });
})();</script>';
    if (aspecte_modern()) marc_nou_modern_js();
    marc_fi();
}
/** 2.445 (l'usuari, aspecte modern + disseny nou): «el menú era el de arriba del todo; cuando sale el albarán eso va al menú de la izquierda;
 *  cuando cierras, se monta el menú de arriba a la izquierda en colores por espacios». Sense pantalla: a l'esquerra, els menús en rajoles
 *  de colors (un color per menú) i a sota les opcions del triat; la fila de dalt desapareix (usuari i exercici van a la capçalera).
 *  Amb una pantalla oberta: a l'esquerra, les icones d'aquella pantalla (lupa a dalt, Sortir a baix), amb el nom; «☰ Menú» torna a mostrar el menú. */
function marc_nou_modern_js(): void {
    echo '<script>window.F360_TXT_MENU = ' . json_encode('☰ ' . t('Menú'), JSON_UNESCAPED_UNICODE) . '; window.F360_TXT_ICONES = ' . json_encode('↩ ' . t('Icones de la pantalla'), JSON_UNESCAPED_UNICODE) . ';</script>';
    echo <<<'JS'
<script>(function () {
  var B = document.body, nav = document.querySelector("nav.dmenus"), lat = document.getElementById("dlat"), hdr = document.querySelector("header.titol"), fr = document.getElementById("pantalla");
  if (!nav || !lat || !fr) return;
  B.classList.add("dmod");
  var ar = document.createElement("div"); ar.className = "darees";
  nav.querySelectorAll(".dm[data-m]").forEach(function (b) { ar.appendChild(b); });     // es mouen amb els seus clics
  var bu = lat.querySelector(".dbusc"); bu.parentNode.insertBefore(ar, bu.nextSibling);
  var us = nav.querySelector(".busuari"), ex = nav.querySelector(".exercici");
  if (us) hdr.appendChild(us); if (ex) hdr.appendChild(ex);
  var ic = document.createElement("div"); ic.className = "dicones"; lat.appendChild(ic);
  var veureMenu = document.createElement("button"); veureMenu.type = "button"; veureMenu.className = "dmenub"; veureMenu.textContent = window.F360_TXT_MENU;
  veureMenu.onclick = function () { B.classList.add("dmenuv"); };
  var tornaIc = document.createElement("button"); tornaIc.type = "button"; tornaIc.className = "dmenub dtornaic"; tornaIc.textContent = window.F360_TXT_ICONES;
  tornaIc.onclick = function () { B.classList.remove("dmenuv"); };
  lat.insertBefore(tornaIc, lat.firstChild);
  var obs = null;
  function sincr() { try { fr.contentDocument.documentElement.classList.toggle("icesq", B.classList.contains("dicon") && !B.classList.contains("dtancat")); } catch (e) {} }
  function pinta(fe) {
    ic.innerHTML = ""; ic.appendChild(veureMenu);
    [].forEach.call(fe.children, function (c) {
      if ((c.classList.contains("fcercar") || c.classList.contains("fsep")) && fr.contentWindow.getComputedStyle(c).display === "none") return;   // 2.531: sense la lupa (F2)
      if (c.classList.contains("fsep")) { ic.appendChild(document.createElement("hr")); return; }
      if (c.classList.contains("fdreta")) { var d = document.createElement("div"); d.className = "desp"; ic.appendChild(d); return; }
      if (!c.classList.contains("fb")) return;
      var b = document.createElement("button"); b.type = "button"; b.className = "dic";
      var tt = (c.getAttribute("title") || "").trim(), vh = c.querySelector(".vh"), nom = vh ? vh.textContent.trim() : tt;
      var svg = c.querySelector("svg");
      if (svg) { b.appendChild(svg.cloneNode(true)); var s = document.createElement("span"); s.textContent = nom.replace(/\s*\(.*\)$/, ""); b.appendChild(s); }
      else b.innerHTML = c.innerHTML;
      b.title = tt || nom;
      var off = c.classList.contains("off") || c.disabled || c.classList.contains("fwbloc");
      if (off) b.classList.add("off");
      if (c.id) b.dataset.id = c.id;
      b.onclick = function () { if (!off) c.click(); };
      ic.appendChild(b);
    });
  }
  fr.addEventListener("load", function () {
    if (obs) { obs.disconnect(); obs = null; }
    B.classList.remove("dmenuv");
    var d = null, fe = null; try { d = fr.contentDocument; fe = d && d.querySelector(".finestra > .feines"); } catch (e) {}
    var u = ""; try { u = fr.contentWindow.location.pathname.split("/").pop(); } catch (e) {}
    if (!fe || u === "inici.php") { B.classList.remove("dicon"); ic.innerHTML = ""; return; }
    B.classList.add("dicon"); pinta(fe); sincr();
    obs = new MutationObserver(function () { pinta(fe); }); obs.observe(fe, {subtree: true, childList: true, attributes: true, attributeFilter: ["class", "disabled", "title", "hidden"]});
  });
  // amagar/mostrar la columna: si s'amaga, les icones tornen a dins de la pantalla
  ["dplega", "dobre"].forEach(function (id) { var x = document.getElementById(id); if (x) x.addEventListener("click", function () { setTimeout(sincr, 0); }); });
})();</script>
JS;
}
/** El marco (index.php) con la pantalla $p dentro. */
function marc(string $p): void {
    if (menu_franges()) {   // 2.594: si el menú en proves fallés, es torna sol al d'abans
        ob_start();
        try { require_once __DIR__ . '/franges.php'; franges(); marc_franges($p); ob_end_flush(); return; }
        catch (Throwable $e) { ob_end_clean(); error_log('erpweb franges: ' . $e->getMessage()); }
    }
    html_inici('Oficina', 'marc');
    capcalera((string)strtok($p, '?'), 'pantalla', $p);
    echo '<iframe name="pantalla" id="pantalla" title="Pantalla" src="' . h($p) . '"></iframe>';
    peu();
    marc_fi();
}
/** Scripts del final del marc (els dos dissenys): erp.js i l'avís d'aparells que esperen autorització. */
function marc_fi(): void {
    echo '<script src="assets/erp.js?v=' . rawurlencode(ERP_VERSION) . '"></script>';
    // 2.199 (l'usuari): l'usuari actiu, a la dreta del menú; en clicar-hi pregunta si es vol sortir del programa (Sí = Sortir de sempre)
    // 2.200 (l'usuari): amb una pantalla oberta (Articles, Albarans...) NO es pot sortir del programa (usuari, Sortir, Empresa › Sortir): primer s'ha de tancar la pantalla
    echo '<script>(function () { var b = document.getElementById("busuari"), s = document.getElementById("tancar"), msg = ' . json_encode(t('Primer tanca la pantalla oberta (Sortir o la X de la finestra) i després podràs sortir del programa.')) . ';
  document.addEventListener("click", function (ev) { var a = ev.target.closest("#busuari, #tancar, a[href=\"salir.php\"]");
    if (!a || !document.body.classList.contains("obert") || a.dataset.forca) return;
    ev.preventDefault(); ev.stopImmediatePropagation(); window.erpPregunta(msg, true); }, true);
  // 2.461 (l\'usuari): amb una comanda, un albarà o una factura de venda oberts, els menús no es poden tocar fins que se\'n surt
  var msgDoc = ' . json_encode(t('Primer surt del document (Sortir o Esc). Mentre hi ets, només es treballa a les línies.')) . ';
  // 2.462 (l\'usuari: «cuando está en las líneas no puede salir el foco fuera de la pantalla»): res de fora la pantalla es pot tocar
  // (menús, columna, capçalera, peu), només els avisos (dialog) i les icones de la mateixa pantalla (aspecte modern); i el focus hi torna sempre
  var fpant = document.getElementById("pantalla");
  function permes(t) { return t.closest("dialog, #pantalla, .dicones, .dtornaic, .dtcalp, .fresc"); }
  ["click", "pointerdown", "mousedown", "dblclick", "contextmenu"].forEach(function (tp) { document.addEventListener(tp, function (ev) {
    if (!document.body.classList.contains("docobert") || !ev.target.closest || permes(ev.target)) return;
    ev.preventDefault(); ev.stopImmediatePropagation();
    if (tp === "click" && ev.target.closest("nav.menus, nav.dmenus, aside.dlat, header.titol")) window.erpPregunta(msgDoc, true).then(function () { try { fpant.contentWindow.focus(); } catch (e) {} });
    else if (tp === "click") { try { fpant.contentWindow.focus(); } catch (e) {} } }, true); });
  document.addEventListener("focusin", function (ev) {
    if (!document.body.classList.contains("docobert") || !fpant || (ev.target.closest && permes(ev.target))) return;
    setTimeout(function () { if (!document.querySelector("dialog[open]")) try { fpant.contentWindow.focus(); } catch (e) {} }, 0); }, true);
  if (b) b.addEventListener("click", function () { if (document.body.classList.contains("obert")) return;
    window.erpPregunta(b.dataset.preg).then(function (si) { if (!si) return; try { top.__deixaSortir(); } catch (e) {} top.location.href = "salir.php"; }); }); })();</script>';
    // 2.410: avís verd d'encàrrecs web nous (cada 30 s); clic → es veuen, queden mirats i s'obre el Llistat d'Encàrrecs
    if (pot_entrar('encarrecs.php')) echo '<script>(function () {
  var b = document.getElementById("avisWeb"), n = document.getElementById("avisWebN"), CS = ' . json_encode(csrf()) . ', llista = [], ocupat = false,
      TIT = ' . json_encode(t('Encàrrecs nous fets per internet')) . ';
  if (!b) return;
  function pinta(j) { if (!j || j.error) return; llista = j.l || []; n.textContent = j.n; b.hidden = !j.n; }
  function mira() { if (ocupat) return; fetch("avis_encweb.php", {credentials: "same-origin"}).then(function (r) { return r.json(); }).then(pinta).catch(function () {}); }
  b.addEventListener("click", async function () {
    ocupat = true;
    try {
      if (!llista.length) return;
      await window.erpPregunta("🌐 " + TIT + "\n\n" + llista.map(function (x) { return x.txt; }).join("\n"), true);
      var p0 = llista[0], fd = new FormData(); fd.append("csrf", CS); llista.forEach(function (x) { fd.append("ids[]", x.id); });
      pinta(await fetch("avis_encweb.php", {method: "POST", body: fd, credentials: "same-origin"}).then(function (r) { return r.json(); }));
      // 2.427: s\'obre directament el primer encàrrec (la seva botiga, el seu dia i el detall)
      var u = "encarrecs.php" + (p0 && p0.t && p0.d ? "?t=" + p0.t + "&d=" + encodeURIComponent(String(p0.d).slice(0, 10)) + "&doc=" + p0.doc : "");
      var f = document.getElementById("pantalla"); if (f) f.src = u; else location.href = u;
    } catch (e) {} finally { ocupat = false; }
  });
  mira(); setInterval(mira, 30000);
})();</script>';
    echo avis_inc_js();   // 2.601
    // Avís de la primera fila: es mira cada 5 s; clic → una pregunta Sí / No per cada aparell que espera (Sí = autoritzar, No = rebutjar)
    if (pot_entrar('terminal.php')) echo '<script>(function () {
  var b = document.getElementById("avisTerm"), n = document.getElementById("avisTermN"), CS = ' . json_encode(csrf()) . ', ocupat = false, llista = [];
  if (!b) return;
  function pinta(j) { if (!j || j.error) return; llista = j.l || []; n.textContent = j.n; b.hidden = !j.n; }
  function mira() { if (ocupat) return; fetch("avis_term.php", {credentials: "same-origin"}).then(function (r) { return r.json(); }).then(pinta).catch(function () {}); }
  async function resol() {
    ocupat = true;
    try {
      await fetch("avis_term.php", {credentials: "same-origin"}).then(function (r) { return r.json(); }).then(pinta);
      for (var i = 0; i < llista.length; i++) {
        // 2.605: terminal nou demanat a l\'entrada: s\'obre la petició per posar-hi el codi (abans preguntava i no obria res)
        if (llista[i].obre) { var fp = document.getElementById("pantalla"), cv = false; try { cv = fp.contentWindow.erpCanvis && fp.contentWindow.erpCanvis(); } catch (e) {}
          if (!cv || await window.erpPregunta(' . json_encode(t('Hi ha dades sense desar a la pantalla oberta. Vols deixar-les i obrir la fitxa del terminal?')) . ')) fp.src = llista[i].obre;
          ocupat = false; return; }
        if (llista[i].info) { await window.erpPregunta(llista[i].txt, true); var fv = new FormData(); fv.append("csrf", CS); fv.append("id", llista[i].id); fv.append("r", "vist"); await fetch("avis_term.php", {method: "POST", body: fv, credentials: "same-origin"}); continue; }   // 2.729: terminal nou (només avís)
        var si = await window.erpPregunta(llista[i].txt, false, null); if (si === null) break;   // 2.605: Esc = ho deixa pendent (abans rebutjava l\'aparell)
        var fd = new FormData(); fd.append("csrf", CS); fd.append("id", llista[i].id); fd.append("r", si ? "si" : "no");
        var j = await fetch("avis_term.php", {method: "POST", body: fd, credentials: "same-origin"}).then(function (r) { return r.json(); });
        if (j.error) { await window.erpPregunta(j.error, true); break; }
      }
    } catch (e) {}
    ocupat = false; mira();
    try { var f = document.getElementById("pantalla"); if (f && /terminal\.php/.test(f.contentWindow.location.pathname) && !(f.contentWindow.erpCanvis && f.contentWindow.erpCanvis())) f.contentWindow.location.replace("terminal.php"); } catch (e) {}
  }
  b.addEventListener("click", resol);
  setInterval(mira, 5000);   // 1.39 (l\'usuari: «l\'alta tarda a sortir»): cada 5 s
})();</script>';
    echo '</body></html>';
}
// 2.651 (11/12/2026, l'usuari): fins a quantes icones en verd la pantalla d'inici es fa a mida, només amb aquestes (Oficina: inc/franges.php; Obrador: marc_obrador)
const MENU_POCS = 6;
// ---- Mode obrador (com FACWIN quan el terminal té Botiga): sense menús, botons grans com un TPV ----
const BOTONS_OBRADOR = [   // com la pantalla d'obrador de FACWIN (3 columnes; null = encara no fet; '' = forat)
    ['Presencia', 'obpres.php', 'clients'], ['APPCC', 'appcc.php', 'apunt'], ['Fabricació', 'obfab.php', 'article'],   // 25/11/2026: APPCC fet · 2.54: Fabricació havia quedat dins el comentari
    ['Comanda Compra', 'obcompra.php?t=com', 'proveidors'], ['ETIQUETA', 'obetiq.php', 'etiqueta'], ['Albarans de Compra', 'obcompra.php?t=alb', 'compra'],
    ['Albarà Venda', 'obalb.php', 'albara'], ['Encarrecs Botigues', 'encarrecs_display.php', 'tresoreria'], ['Factura Venda', 'factura.php', 'factura'],
    ['Buscar Lot', 'lots.php?m=cerca', 'calendari'], ['Recollir dades', null, 'euro'], ['Treballs a fer', 'treballs_fer.php', 'major'],
    ['Mov. Magatzem', 'estoc.php?m=mov', 'etiqueta'], ['Magatzem', 'materia.php', 'compra'], ['Repartiment', 'obrepart.php', 'viatge'],   // 1.92: Magatzem = matèries en ús (com FACWIN Alm2)
    ['', '', ''], ['', '', ''], ['', '', '']];   // 2.204 (l'usuari): fora el botó SORTIR: cadascú surt tocant el seu nom a dalt a la dreta (usuaris actius)   // 2.59 (25/11/2026, l'usuari): botó Repartiment (obrepart.php: Picking i Packing, encara no fets); SORTIR a baix a la dreta
/** 2.205 (l'usuari: «igual que al TPV»): TREBALLADORS ACTIUS de l'Obrador.
 *  - En entrar al programa, al treballador que entra se li fitxa l'entrada (marc_obrador). Els altres fitxen a Presència.
 *  - A dalt a la dreta, «👤 qui treballa ara» (com la dependienta del TPV); tocant-lo, la llista dels actius: el nom = treballar ell (sense clau),
 *    🚪 = fitxar la seva sortida (amb la seva clau). Quan surt l'últim, es tanca el programa. Sense botó SORTIR.
 *  - En tornar al menú (botons) amb més d'un actiu: «Qui treballa ara?». Amb un de sol, no cal. */
function obrador_usuaris(): void {
    $T = fn($s) => json_encode(t($s), JSON_UNESCAPED_UNICODE);
    echo '<style>
header.titol .obcur{display:flex;align-items:center;gap:6px;margin-left:10px;background:#c8e9cb;color:#000;border:2px solid #2e7d32;border-radius:18px;padding:4px 14px;font:700 16px system-ui;cursor:pointer}
#obTriaD{border:0;border-radius:14px;padding:0;width:auto;min-width:min(520px,94vw);max-width:96vw}#obTriaD::backdrop{background:rgba(0,0,0,.45)}
#obTriaD .cap{display:flex;align-items:center;background:#c8e9cb;color:#000;padding:10px 14px;font:700 20px system-ui}#obTriaD .cap span{flex:1}
#obTriaD .cap button{background:#fff;color:#000;border:1px solid #2e7d32;border-radius:8px;font:700 16px system-ui;padding:2px 10px;cursor:pointer}
#obTriaD .llista{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(300px,1fr);gap:8px 14px;padding:12px;overflow-x:auto}   /* 2.207: 5 files per columna; si n\'hi ha més, una altra columna */
#obTriaD .fila{display:flex;gap:8px}
#obTriaD .fila .nom{flex:1;display:flex;align-items:center;gap:10px;text-align:left;background:linear-gradient(#fff,#ece6d7);color:#000;border:2px solid #cfc8b3;border-radius:12px;padding:12px 14px;font:700 19px system-ui;cursor:pointer}
#obTriaD .fila .nom.on{background:linear-gradient(#e9f7ea,#c8e9cb);border-color:#2e7d32}
#obTriaD .fila .nom small{margin-left:auto;font:600 13px system-ui;color:#555}
#obTriaD .fila .sor{background:#f6d5d2;color:#000;border:2px solid #b3261e;border-radius:12px;padding:0 14px;font:700 15px system-ui;cursor:pointer;white-space:nowrap}
#obTriaD .buit{padding:6px 4px;font:600 16px system-ui;color:#000}
#obTriaD .peu{display:flex;justify-content:flex-end;padding:0 12px 12px}#obTriaD .peu button{background:#f6d5d2;color:#000;border:2px solid #b3261e;border-radius:10px;padding:8px 16px;font:700 16px system-ui;cursor:pointer}
#obClauD{border:0;border-radius:14px;padding:0;width:min(360px,94vw)}#obClauD::backdrop{background:rgba(0,0,0,.45)}
#obClauD .cap{background:#f6d5d2;color:#000;padding:10px 14px;font:700 18px system-ui}
#obClauD .vis{font:700 30px ui-monospace,monospace;text-align:center;letter-spacing:.3em;padding:10px;min-height:44px;background:#fffbea;border-bottom:1px solid #e5dcc0;color:#111}
#obClauD .tec{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;padding:10px}
#obClauD .tec button{font:700 24px system-ui;padding:14px 0;border:1px solid #cfc8b3;border-radius:10px;background:linear-gradient(#fff,#ece6d7);cursor:pointer;color:#111}
#obClauD .tec .ok{background:linear-gradient(#e9f7ea,#bfe5c3);border-color:#2e7d32;color:#1b5e20}#obClauD .tec .x{color:#b3261e}
#obClauD .avis{min-height:20px;padding:0 12px 10px;font:700 15px system-ui;color:#b3261e}
</style>
<dialog id="obTriaD"><div class="cap"><span id="obTriaT"></span><button type="button" id="obTriaX" aria-label="Tancar">✕</button></div><div class="llista" id="obTriaL"></div><div class="peu" id="obTriaP" hidden><button type="button" id="obSurtP"></button></div></dialog>
<dialog id="obClauD"><div class="cap" id="obClauT"></div><div class="vis" id="obClauV"></div><div class="tec" id="obClauK">';
    foreach ([7, 8, 9, 4, 5, 6, 1, 2, 3] as $k) echo '<button type="button" data-k="' . $k . '">' . $k . '</button>';
    echo '<button type="button" class="x" data-k="X">✕</button><button type="button" data-k="0">0</button><button type="button" class="ok" data-k="OK">✔</button></div><p class="avis" id="obClauA" role="status"></p></dialog>
<script>(function () {
  var B = document.getElementById("obCur"), TD = document.getElementById("obTriaD"), TL = document.getElementById("obTriaL"), D = document.getElementById("obClauD"), V = document.getElementById("obClauV"), A = document.getElementById("obClauA");
  var TXT = { qui: ' . $T('Qui treballa ara?') . ', actius: ' . $T('Treballadors actius') . ', sortir: ' . $T('Sortir') . ', sortida: ' . $T('SORTIDA') . ', des: ' . $T('des de les') . ',
    ningu: ' . $T('No hi ha ningú dins. Fitxa l\'entrada a Presència.') . ', surtP: ' . $T('Sortir del programa') . ', obert: ' . $T('Primer tanca la pantalla oberta (botó ⌂ Botons).') . ', err: ' . $T('No s\'ha pogut fitxar.') . ' };
  var llista = [], cur = 0, obligat = false, qui = null, clau = "";
  function surtPrograma() { try { top.__deixaSortir(); } catch (e) {} top.location.href = "salir.php"; }
  function posaCur(c) { cur = c; if (window.obTreb !== c) { window.obTreb = c; if (window.erpIncid) window.erpIncid.mira(); } var x = llista.filter(function (y) { return y.c === c; })[0]; B.textContent = "👤 " + (x ? x.n : "—"); }
  function carrega() { return fetch("obpres.php?dins=1", { credentials: "same-origin" }).then(function (r) { return r.json(); }).then(function (d) { if (d && d.l) { llista = d.l; posaCur(d.cur); } return llista; }).catch(function () { return llista; }); }
  function tria(c) { var fd = new FormData(); fd.append("a", "tria"); fd.append("csrf", B.dataset.csrf); fd.append("c", c);
    return fetch("obpres.php", { method: "POST", body: fd, credentials: "same-origin" }).then(function (r) { return r.json(); }).then(function (d) { if (d.ok) { posaCur(d.cur); if (typeof d.acob === "string") document.querySelectorAll(".obbotons .obt[data-i]").forEach(function (b) { b.classList.toggle("nop", d.acob.charAt(+b.dataset.i) === "1"); }); if (window.obPocs) window.obPocs(); } else if (d.error) window.erpPregunta(d.error, true); return d; }); }
  function pintaTria() {
    TL.innerHTML = ""; document.getElementById("obTriaT").textContent = obligat ? TXT.qui : TXT.actius;
    document.getElementById("obTriaX").hidden = obligat;
    TL.style.gridTemplateRows = "repeat(" + Math.max(1, Math.min(5, llista.length)) + ", auto)";   // com a molt 5 files; després, columna nova
    if (!llista.length) { var p = document.createElement("p"); p.className = "buit"; p.textContent = TXT.ningu; TL.appendChild(p); }
    llista.forEach(function (x) { var f = document.createElement("div"); f.className = "fila";
      var n = document.createElement("button"); n.type = "button"; n.className = "nom" + (x.c === cur ? " on" : ""); n.dataset.c = x.c; n.innerHTML = "🟢 <span></span><small></small>";
      n.querySelector("span").textContent = x.n; n.querySelector("small").textContent = TXT.des + " " + x.h;
      var s = document.createElement("button"); s.type = "button"; s.className = "sor"; s.dataset.c = x.c; s.dataset.n = x.n; s.textContent = "🚪 " + TXT.sortir;
      f.appendChild(n); f.appendChild(s); TL.appendChild(f); });
    var p2 = document.getElementById("obTriaP"); p2.hidden = llista.length > 0; document.getElementById("obSurtP").textContent = "🚪 " + TXT.surtP;
  }
  function obreTria(ob) { obligat = !!ob; carrega().then(function () { pintaTria(); if (!TD.open) TD.showModal(); }); }
  TD.addEventListener("cancel", function (ev) { if (obligat) ev.preventDefault(); });
  document.getElementById("obTriaX").addEventListener("click", function () { TD.close(); });
  document.getElementById("obSurtP").addEventListener("click", surtPrograma);
  B.addEventListener("click", function () { if (document.body.classList.contains("obert")) { window.erpPregunta(TXT.obert, true); return; } obreTria(false); });
  TL.addEventListener("click", function (ev) { var b = ev.target.closest("button"); if (!b) return; var c = +b.dataset.c;
    if (b.classList.contains("nom")) { tria(c).then(function (d) { if (d.ok) TD.close(); }); return; }
    qui = b; clau = ""; mostra(); A.textContent = ""; document.getElementById("obClauT").textContent = b.dataset.n + " · " + TXT.sortida; D.showModal(); });
  function mostra() { V.textContent = clau.replace(/./g, "●"); }
  function envia() { if (!qui) return; var fd = new FormData(); fd.append("csrf", B.dataset.csrf); fd.append("c", qui.dataset.c); fd.append("clau", clau);
    fetch("obpres.php", { method: "POST", body: fd, credentials: "same-origin" }).then(function (r) { return r.json(); }).then(function (d) {
      if (d.error) { A.textContent = d.error; clau = ""; mostra(); return; }
      D.close(); window.erpPregunta(d.msg, true).then(function () {
        if (d.sortida && !d.queden) { surtPrograma(); return; }   // ha sortit l\'últim: es tanca el programa
        carrega().then(function (l) {
          if (l.length === 1) { tria(l[0].c); if (TD.open) TD.close(); return; }
          if (!l.some(function (y) { return y.c === cur; })) obligat = true;   // ha sortit qui treballava: cal triar
          pintaTria(); if (!TD.open) TD.showModal();
        });
      });
    }).catch(function () { A.textContent = TXT.err; }); }
  document.getElementById("obClauK").addEventListener("click", function (ev) { var b = ev.target.closest("button[data-k]"); if (!b) return; var k = b.dataset.k;
    if (k === "X") { if (clau) { clau = ""; mostra(); } else D.close(); return; }
    if (k === "OK") { envia(); return; }
    if (clau.length < 40) { clau += k; mostra(); } });
  document.addEventListener("keydown", function (ev) { if (!D.open) return; if (/^\d$/.test(ev.key)) { clau += ev.key; mostra(); } else if (ev.key === "Enter") { ev.preventDefault(); envia(); } else if (ev.key === "Backspace") { clau = clau.slice(0, -1); mostra(); } });
  // en tornar al menú (els botons): amb més d\'un actiu, «Qui treballa ara?»; amb un de sol, ja és ell
  var fr = document.getElementById("pantalla"), primer = true;
  if (fr) fr.addEventListener("load", function () { var u = ""; try { u = fr.contentWindow.location.pathname; } catch (e) {}
    var menu = /inici\.php$/.test(u), eraPrimer = primer; primer = false;
    carrega().then(function (l) { if (!menu || eraPrimer) return;
      if (l.length === 1) { if (l[0].c !== cur) tria(l[0].c); return; }
      if (l.length > 1) obreTria(true); }); });
  // 2.208: TARGETA RFID (el lector escriu el número de pressa i un Intro): si és dins, passa a treballar ell; si no, se li fitxa l\'entrada i treballa ell
  (function () { var buf = "", t0 = 0;
    document.addEventListener("keydown", function (ev) { var ara = Date.now();
      if (ev.key === "Enter") { if (buf.length >= 4 && ara - t0 < 150) { ev.preventDefault(); ev.stopImmediatePropagation(); var codi = buf; buf = ""; if (D.open) { D.close(); clau = ""; }
          var fd = new FormData(); fd.append("csrf", B.dataset.csrf); fd.append("rfid", codi); fd.append("nomes", "entrar");
          fetch("obpres.php", { method: "POST", body: fd, credentials: "same-origin" }).then(function (r) { return r.json(); }).then(function (d) {
            if (d.error) { window.erpPregunta(d.error, true); return; }
            carrega().then(function () { posaCur(d.cur); if (TD.open) TD.close(); if (/ENTRADA/.test(d.msg)) window.erpPregunta(d.msg, true); }); }).catch(function () {});
          return; }
        buf = ""; return; }
      if (ev.key.length !== 1) return;
      if (ara - t0 > 80) buf = ""; buf += ev.key; t0 = ara; }, true); })();
  carrega(); setInterval(function () { if (!TD.open && !D.open) carrega(); }, 30000);
})();</script>';
}function marc_obrador(string $p): void {
    $f = null; try { $f = ficha_empresa(); } catch (Throwable $e) {}
    $tr = terminal_actual();
    // 2.205 (l'usuari: «el treballador que entra activa la seva presència», com al TPV): en entrar al programa se li fitxa l'entrada (una vegada)
    if (empty($_SESSION['ob_entrada']) && ($c = (int)($_SESSION['treb'] ?? 0)) > 0) {
        $_SESSION['ob_entrada'] = 1;
        try { if (ex('UPDATE trabajo SET g_act = 1, g_fec = ?, g_hore = ? WHERE g_cod = ? AND COALESCE(g_act, 0) = 0', [date('Y-m-d'), date('H:i:s'), $c]))
                  registre('presencia_entrada', $c . ' ' . ($_SESSION['usuari'] ?? '') . ' (en entrar a l\'Obrador)'); }
        catch (Throwable $e) { error_log('erpweb obrador entrada: ' . $e->getMessage()); }
    }
    html_inici('Obrador', 'marc obrador' . ($p !== 'inici.php' ? ' obert' : ''));
    // 2.298 (01/12/2026, l'usuari, foto de la tauleta: «solo dejas los iconos y sacas todo el menú de arriba (Tabl · OBRADOR PA AIGUAFREDA...);
    // el nombre del obrador solo en la línea de arriba, al lado de terminal»): fora el títol gran; el nom de l'obrador, a la barra
    $obN = ''; if (!empty($_SESSION['obr'])) { try { $obN = trim((string)(q1('SELECT g_des FROM proveed WHERE g_cod = ?', [(int)$_SESSION['obr']])['g_des'] ?? '')); } catch (Throwable $e) {} }
    echo '<header class="titol"><span class="logo">fleca360</span><b>' . h(empresa_actual() . ' - ' . ($f['em_nom'] ?? '') . ' - ' . any_actual()) . '</b><span class="term">' . h(t('Terminal') . ' ' . (int)($_SESSION['term'] ?? 0) . ' ' . ($tr['em_des'] ?? '')) . ($obN !== '' ? ' · 🏭 <b>' . h($obN) . '</b>' : '') . '</span><span class="sp"></span>'
       . '<a href="inici.php" target="pantalla" id="obtorna" class="obtorna">⌂ ' . h(t('Botons')) . '</a>' . avis_inc_boto() . imp_boto()
       . '<button type="button" class="obcur" id="obCur" data-csrf="' . h(csrf()) . '" title="' . h(t('Treballadors actius')) . '">👤 ' . h((string)($_SESSION['usuari'] ?? '—')) . '</button>'
       . '<button type="button" class="bsurt" style="margin-left:10px" onclick="document.getElementById(\'obCur\').click()" title="' . h(t('Sortir')) . '">' . icona_f('sortir', 26) . '<span>' . h(t('Sortir')) . '</span></button></header>';   // 2.626: obre els treballadors actius, on cadascú fitxa la sortida
    echo '<div class="obbotons">';   // 2.298: sense el títol gran (h2.obnom); el nom de l'obrador és a la barra de dalt
    // 2.230 (l'usuari): Accés Obrador de la fitxa del treballador (trabajo.g_acob: '1' = no, per posició)
    $acob = ''; try { $acob = (string)(q1('SELECT g_acob FROM trabajo WHERE g_cod = ?', [(int)($_SESSION['treb'] ?? 0)])['g_acob'] ?? ''); } catch (Throwable $e) {}
    foreach (BOTONS_OBRADOR as $bi => [$t, $pg, $ic]) {
        if ($t === '') { echo '<span class="obt buit"></span>'; continue; }
        $nop = $t !== '__SORTIR__' && ($acob[$bi] ?? '0') === '1';   // en canviar de treballador («Qui treballa ara?») es tornen a mirar (obpres.php a=tria → acob)
        // 25/11/2026 (l'usuari): en sortir de l'obrador es pregunta qui surt (fitxa la sortida de presència) i després se surt
        if ($t === '__SORTIR__') { echo '<a class="obt sortir" href="obpres.php?sortir=1" target="_top">' . icona_f('sortir', 56) . '<span>' . h(t('SORTIR')) . '</span></a>'; continue; }
        $in = ($ic ? ($ic === 'etiqueta' || $ic === 'calendari' ? icona_f($ic, 56) : icono($ic, 56)) : '') . '<span>' . h(t($t)) . '</span>';
        if ($pg && !pot_entrar($pg)) { echo '<span class="obt off nega" title="' . h(t('Sense permís')) . '">' . $in . '</span>'; continue; }
        echo $pg ? '<a class="obt' . ($nop ? ' nop' : '') . '" data-i="' . $bi . '" href="' . h($pg) . '" target="pantalla">' . $in . '</a>' : '<span class="obt off" title="' . h(t('Encara no està fet')) . '">' . $in . '</span>';
    }
    echo '</div><style>.obbotons .obt.nop,.obbotons .obt.nega{display:none}'
       // 2.651 (11/12/2026, l'usuari: «si solo le dejamos hacer comandas y albaranes, tendrá dos iconos»): amb 1 a MENU_POCS botons en verd, només aquests, grossos, omplint la pantalla
       . '.obbotons.pocs{grid-template-columns:repeat(var(--obc,3),1fr);grid-auto-rows:1fr;align-content:stretch;justify-content:stretch;gap:clamp(12px,2.4vh,28px);padding:clamp(12px,2.4vh,28px)}'
       . '.obbotons.pocs .obt:not(.si){display:none}.obbotons.pocs .obt{font-size:clamp(26px,min(5.5vh,3.2vw),60px);border-radius:24px;border:4px solid #8a5a1e;background:#fffaf0;min-height:0}'
       . '.obbotons.pocs .obt svg{width:clamp(80px,min(24vh,15vw),280px);height:clamp(80px,min(24vh,15vw),280px)}</style>'
       . '<script>window.obPocs = function () { var c = document.querySelector(".obbotons"); if (!c) return; var s = c.querySelectorAll("a.obt[data-i]:not(.nop)"), n = s.length;'
       . ' c.querySelectorAll(".obt").forEach(function (b) { b.classList.remove("si"); }); s.forEach(function (b) { b.classList.add("si"); });'
       . ' c.classList.toggle("pocs", n > 0 && n <= ' . MENU_POCS . '); c.style.setProperty("--obc", n === 1 ? 1 : (n === 2 || n === 4) ? 2 : 3); }; obPocs();</script>';
    echo '<iframe name="pantalla" id="pantalla" title="Pantalla" src="' . h($p) . '"></iframe>';
    peu();
    echo '<script>(function () { var fr = document.getElementById("pantalla"); fr.addEventListener("load", function () { var u = ""; try { u = fr.contentWindow.location.pathname; } catch (e) {} document.body.classList.toggle("obert", !/inici\.php$/.test(u)); }); })();</script>';
    echo avis_inc_js();   // 2.601
    obrador_usuaris();   // 2.204: després del marc (#pantalla), perquè s'actualitzi en carregar cada pantalla
    echo '<script src="assets/erp.js?v=' . rawurlencode(ERP_VERSION) . '"></script>'
       . '<script src="../tpvweb/assets/tecflot.js?v=' . rawurlencode(ERP_VERSION) . (!empty($_SESSION['obrador']) ? '&amp;s=1' : '') . '" defer></script></body></html>';   // 2.255: a l'Obrador, sempre   // 2.253: teclat flotant als buscadors de lletres (Obrador / tàctils)
}
/** Marc de la sessió de BOTIGA (des del TPV, pont.php): el nom de la botiga, Fabricació / Compres, ⬅ TPV i la pantalla a tota la finestra. */
function marc_botiga(string $p): void {
    if (!in_array((string)strtok($p, '?'), ['obfab.php', 'obcompra.php'], true)) $p = 'obfab.php';
    html_inici('Botiga', 'marc obrador obert');
    echo '<header class="titol"><span class="logo">fleca360</span><b>' . h('🏪 ' . ($_SESSION['botiga_nom'] ?? ('Botiga ' . (int)($_SESSION['botiga'] ?? 0)))) . '</b>'
       . '<span class="term">' . h((string)($_SESSION['usuari'] ?? '')) . '</span><span class="sp"></span>'
       . '<a href="index.php?p=obfab.php" class="obtorna">🏭 ' . h(t('Fabricació')) . '</a> <a href="index.php?p=' . rawurlencode('obcompra.php?t=alb') . '" class="obtorna">🛒 ' . h(t('Compres')) . '</a> '
       . '<a href="pont.php?sortir=1" target="_top" class="obtorna">⬅ Caixa</a></header>';
    echo '<iframe name="pantalla" id="pantalla" title="Pantalla" src="' . h($p) . '"></iframe>';
    echo '<script src="assets/erp.js?v=' . rawurlencode(ERP_VERSION) . '"></script>'
       . '<script src="../tpvweb/assets/tecflot.js?v=' . rawurlencode(ERP_VERSION) . (!empty($_SESSION['obrador']) ? '&amp;s=1' : '') . '" defer></script></body></html>';   // 2.255: a l'Obrador, sempre   // 2.253: teclat flotant als buscadors de lletres (Obrador / tàctils)
}
/** Inicio de cada pantalla. Dentro del marco solo pinta el contenido; abierta sola, se pasa al marco. */
function head(string $titulo): void {
    $self = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $uri = $self . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
    if (en_marc()) { html_inici($titulo, 'dins'); echo '<main>'; return; }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'document' && pantalla_valida($uri)) {
        header('Location: index.php?p=' . rawurlencode($uri)); exit;
    }
    // Navegador que no diu d'on ve la petició: la pantalla sencera, com abans (si és dins del marc, erp.js amaga la capçalera)
    html_inici($titulo); capcalera($self, '', $uri); echo '<main>';
}
/** Pie: barra de estado como FACWIN (fecha, hora, usuario). */
function foot(): void {
    echo '</main>';
    if (!en_marc()) peu();
    echo '<script src="assets/erp.js?v=' . rawurlencode(ERP_VERSION) . '"></script>'
       . '<script src="../tpvweb/assets/tecflot.js?v=' . rawurlencode(ERP_VERSION) . (!empty($_SESSION['obrador']) ? '&amp;s=1' : '') . '" defer></script></body></html>';   // 2.255: a l'Obrador, sempre   // 2.253: teclat flotant als buscadors de lletres (Obrador / tàctils)
}
