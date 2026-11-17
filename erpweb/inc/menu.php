<?php
// Menús, barra de iconos y ventana principal del ERP, igual que FACWIN (mismos nombres y orden).
// Cada opción: [texto, página]  — página null = todavía no hecha (sale en gris).  '-' = separador.
declare(strict_types=1);

const MENUS = [
    'Empresa' => [['Seleccionar', 'empresa.php'], ['Copiar', null], '-', ['Sense Fons', null], ['Series', null], ['Tipus d\'IVA', null], '-',
                  ['Treballadors', null], ['Llistat registre jornada', null], ['Concepte Jornada', null], '-', ['Configurar TPV', null], ['Terminal', null], ['Sortir', 'salir.php']],
    'General' => [['Articles', 'articles.php'], ['Clients', 'clients.php'], ['Proveïdors', null]],
    'Vendes' => [['Albarans de Venda', 'albara.php?nou=1'], ['Generar Albarans', null], ['Plantilles i Viatges', null], ['Comandes CSV Albarà', null], ['Lot Vendes', null], '-',
                 ['Llistat Albarans', 'albarans.php'], ['Ordre d\'Entrega', null], ['Comprovació Albarans', null], '-',
                 ['Resum Vendes', null], ['Llistat Costos', null], ['Resum Costos', null], ['Informe anual', null], '-',
                 ['Factures Emeses', null], ['Generar Factures', null], ['Llistat Factures', null], ['Cobrament Factura', null], '-',
                 ['Cobrament albarà', null], ['Llistat Cobrament', null], '-', ['Llistat Repartidor', null], ['Llistat Comisió', null]],
    'Producció' => [['Llistat de Producció', null], ['Llistat de Producció Setmana', null], ['Estadística Producció', null], '-',
                    ['Llistat de Repartiment', null], ['Configuració Llistat Repartiment', null], '-',
                    ['Llistat Devolucions', null], ['Llistat Vendes/Dev. Setmana', null], ['Llistat Encàrrecs amb Text', null], '-',
                    ['Informació Article', null], ['Llistat Incidències', null], ['Llistat Càrrega Vehicle', null], ['Imprimir Etiqueta', null], ['Imprimir Fitxa Tècnica', null]],
    'Magatzem' => [['Albarans de Compra', null], ['Llistat Albarans', null], ['Estadística Compra Anual', null], ['Generar Factures Compra', null], '-',
                   ['Incidències Articles Compra', null], '-', ['Comandes', null], ['Llistat Comandes', null], '-',
                   ['Llistat Moviments Magatzem', null], ['Inventari', null], ['Llistat Stock Actual', null], '-',
                   ['Magatzem', null], ['Llistat Lot', null], ['Llistat Traçabilitat', null], ['Llistat Fabricació', null], '-', ['Iniciar Stock', null]],
    'Comptabilitat' => [['Entrada d\'Apunts', null], ['Factures Rebudes', null], ['Llistat Factures', null], ['Llistat Factures IRPF', null],
                        ['Gestió Cobrament-Pagament', null], ['Documents a Comptabilitat', null], ['Informe anual', null], '-',
                        ['Pla General Comptable', null], ['Llistat Subcomptes', null], '-',
                        ['Llistat Llibre Major', null], ['Modificar el Major', null], ['Balanç', null], ['Impostos', null], ['Llistats Llibre Diari', null],
                        ['Llistat General Factures', null], ['Informes Anuals', null], '-', ['Apunts Predefinits', null], '-',
                        ['Utilitats d\'Apunts', null], ['Conceptes', null], ['Analítica', null], '-', ['Tancament de l\'Exercici', null]],
    'Botigues TPV' => [['Botigues Tresoreria', null], ['Botigues Desquadrament', null]],
    'Utilitats' => [],
    'Formulació' => [],
    'Ventana' => [],
    '?' => [],
];
// Barra de iconos (como FACWIN): [texto, página, icono]
const BARRA = [
    ['Viatge Plantilla', null, 'viatge'], ['Albarà Venda', 'albarans.php', 'albara'], ['Factures Emeses', null, 'factura'], ['Articles', 'articles.php', 'article'],
    ['Clients', 'clients.php', 'clients'], ['Proveïdors', null, 'proveidors'], ['Factures Rebudes', null, 'compra'], ['Cobrament Pagament', null, 'cobrament'],
    ['Apunt Comptable', null, 'apunt'], ['Llibre Major', null, 'major'], ['Botigues Tresoreria', null, 'tresoreria'], ['Botigues Desquadrament', null, 'euro'],
];
// Iconos sencillos (trazo), para no depender de imágenes
const ICONOS = [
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
const ERP_APP_HEAD = '<link rel="manifest" href="manifest.webmanifest"><meta name="theme-color" content="#8a5a1f"><link rel="icon" href="../tpvweb/assets/icon-192.png"><link rel="apple-touch-icon" href="../tpvweb/assets/icon-192.png"><meta name="mobile-web-app-capable" content="yes">';
function icono(string $n, int $px = 30): string {
    return '<svg viewBox="0 0 24 24" width="' . $px . '" height="' . $px . '" aria-hidden="true" class="ico">' . (ICONOS[$n] ?? '') . '</svg>';
}

// ---- Marco fijo (como la ventana principal de FACWIN) ----
// index.php es el marco: título, menús, barra de iconos y barra de estado se cargan UNA vez y cada pantalla se abre
// dentro (iframe "pantalla"). Así la pantalla completa no se pierde al cambiar de pantalla.
/** La petición viene de dentro del marco (el navegador lo indica con Sec-Fetch-Dest). */
function en_marc(): bool { return ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'iframe'; }

function html_inici(string $titulo, string $classe = ''): void {
    echo '<!doctype html><html lang="' . idioma() . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . h(t($titulo)) . ' - Oficina</title><link rel="stylesheet" href="assets/erp.css?v=' . rawurlencode(ERP_VERSION) . '">' . ERP_APP_HEAD . '</head><body' . ($classe ? ' class="' . $classe . '"' : '') . '>';
}
/** Título (empresa - año), menús, barra de iconos y ejercicio. $target: dónde se abren las opciones ('pantalla' en el marco). */
function capcalera(string $actual, string $target = '', string $p = ''): void {
    $f = null; try { $f = ficha_empresa(); } catch (Throwable $e) { error_log('erpweb: ' . $e->getMessage()); }
    $nomEmp = empresa_actual() . ' - ' . ($f['em_nom'] ?? '(sense empresa)') . ' - ' . any_actual();
    $tg = $target ? ' target="' . h($target) . '"' : '';
    // Com la barra de títol de FACWIN: només l'empresa i l'any (per sortir: Empresa > Sortir; pantalla completa: F11)
    echo '<header class="titol"><span class="logo">fleca360</span><b>' . h($nomEmp) . '</b><span class="sp"></span>'
       . '<a href="salir.php" target="_top" id="tancar" class="tancar" title="' . h(t('Tancar l\'Oficina')) . '" aria-label="' . h(t('Tancar l\'Oficina')) . '">'
       . '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></a></header>';
    echo '<nav class="menus" aria-label="Menú">';
    foreach (MENUS as $nom => $ops) {
        echo '<div class="menu"><button type="button" class="mb" aria-haspopup="true" aria-expanded="false">' . h(t($nom)) . '</button><div class="drop" role="menu">';
        if (!$ops) echo '<span class="op off">' . h(t('(pendent)')) . '</span>';
        $nofet = h(t('Encara no està fet'));
        foreach ($ops as $o) {
            if ($o === '-') { echo '<hr>'; continue; }
            [$t, $pg] = $o;
            echo $pg ? '<a role="menuitem" class="op' . (strtok($pg, '?') === $actual ? ' on' : '') . '" href="' . h($pg) . '"' . (str_ends_with($pg, 'salir.php') ? ' target="_top"' : $tg) . '>' . h(t($t)) . '</a>'
                     : '<span role="menuitem" aria-disabled="true" class="op off" title="' . $nofet . '">' . h(t($t)) . '</span>';
        }
        echo '</div></div>';
    }
    echo '</nav><div class="barra">';
    foreach (BARRA as [$t, $pg, $ic]) {
        $in = icono($ic) . '<span>' . h(t($t)) . '</span>';
        echo $pg ? '<a class="bt" href="' . h($pg) . '"' . $tg . '>' . $in . '</a>' : '<span class="bt off" title="' . h(t('Encara no està fet')) . '">' . $in . '</span>';
    }
    echo '<form class="exercici" method="post" action="index.php" target="_top"><input type="hidden" name="csrf" value="' . h(csrf()) . '">'
       . '<input type="hidden" name="p" id="pactual" value="' . h($p) . '"><label>' . h(t('Exercici')) . '<select name="cambiar_any" onchange="this.form.submit()">';
    $anys = []; try { $anys = anys_empresa(empresa_actual()); } catch (Throwable $e) {}
    if (!in_array(any_actual(), $anys, true)) array_unshift($anys, any_actual());
    foreach ($anys as $a) echo '<option' . ($a === any_actual() ? ' selected' : '') . '>' . $a . '</option>';
    echo '</select></label></form></div>';
}
function peu(): void {
    echo '<footer class="estat"><span id="data">' . date('d/m/Y') . '</span><span id="hora">' . date('G:i:s') . '</span><span>' . h(t('Usuari')) . ' ' . h($_SESSION['usuari'] ?? '') . '</span><span>v' . h(ERP_VERSION) . '</span></footer>';
}
/** El marco (index.php) con la pantalla $p dentro. */
function marc(string $p): void {
    html_inici('Oficina', 'marc');
    capcalera((string)strtok($p, '?'), 'pantalla', $p);
    echo '<iframe name="pantalla" id="pantalla" title="Pantalla" src="' . h($p) . '"></iframe>';
    peu();
    echo '<script src="assets/erp.js?v=' . rawurlencode(ERP_VERSION) . '"></script></body></html>';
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
    echo '<script src="assets/erp.js?v=' . rawurlencode(ERP_VERSION) . '"></script></body></html>';
}
