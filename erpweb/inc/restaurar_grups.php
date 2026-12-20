<?php
// 2.854 (20/12/2026, l'usuari: «en la pantalla que queda a la derecha, todos los archivos, artículos, clientes, y poder seleccionar lo que quieres copiar»;
// «marcarías todo, o solo quiero restaurar los clientes, o los artículos, o los albaranes, o la contabilidad, con poder de detalle en cada cosa»):
// els grups de taules de Restaurar còpia. El grup només serveix per ensenyar-les i marcar-les juntes; el que es restaura és la llista de taules marcades.
declare(strict_types=1);

const RES_GRUPS = [   // en aquest ordre es mira de quin grup és cada taula: la primera que encaixa
    'cli' => ['Clients', '/^(artcli|cli|gcli|t12|repres|web_cli|mkt_)/'],
    'msg' => ['Missatges i feines', '/^(missatges|aviso|treball|incid_resp|t90)/'],
    'treb' => ['Treballadors', '/^(t13|treb_|jornada|horcab|horlin|gjornada|huella|incid_treb|cen_t49turno|t49turno|trabajo)/'],
    'enc' => ['Encàrrecs i comandes de botiga', '/^(enc_|t70|t71|t72|diada_|web_enc|web_fall|tpw_enc|tpw_plan)/'],
    'est' => ['Obrador, estoc i rutes', '/^(artst|inventari|recompte|rec_|lotes|almacen|pda_|t80alm|fab_|fabricacio|materia|obr_|prvcab|prvlin|nit_lin|ruta_dia|albplan|planalb|reparte|gruta)/'],
    'caixa' => ['Vendes de la Caixa (tiquets, Z, crèdits)', '/^(t2[1-4]|t42|t44|t60|t73|tpw_tic|tpw_z|tiqcob|tres_|ofertes_)/'],
    'art' => ['Articles, preus i fórmules', '/^(art|gart|gfab|gmed|gseccio|envas|for(cab|des|doc|lin|memo|mats)|t11|cen_t11|cen_t52|t52alerg|t14iva|tiva|etiq_|web_(art|grup)|t31|t33|cen_t33|golintar|ofertes)/'],
    'comp' => ['Proveïdors i compres', '/^(proveed|comcab|comlin|compra_|alb_rebut|doc_pdf|pdf_apres|albm|facm|furgo_)/'],
    'ofi' => ['Albarans i factures de venda', '/^(alb|fac|cargos|prede)/'],
    'cont' => ['Comptabilitat', '/^(diario|bdiario|subcta|saldos|balance|btitulo|banc|sii_|vf_|hold_)/'],
    'rest' => ['Empresa, botigues i configuració', '/./'],
];
const RES_NOMS = [   // les taules que es coneixen pel nom; les altres surten amb el nom de la base
    'articles' => 'Articles', 'artpreu' => 'Preus per tarifa', 'artprov' => 'Articles per proveïdor', 'artcli' => 'Preus especials de clients', 'gart' => 'Grups d\'articles', 'forcab' => 'Fórmules', 'forlin' => 'Línies de fórmules',
    'clients' => 'Clients', 'clitpv' => 'Clients de les caixes', 'proveed' => 'Proveïdors', 'trabajo' => 'Treballadors', 'jornada' => 'Fitxatges', 'comcab' => 'Comandes a proveïdors', 'comlin' => 'Línies de comandes',
    'albcab' => 'Albarans de venda', 'alblin' => 'Línies d\'albarans de venda', 'faccabc' => 'Factures de venda', 'albmc' => 'Albarans de compra', 'albml' => 'Línies d\'albarans de compra', 'facmc' => 'Factures de compra', 'doc_pdf' => 'Documents (PDF i fotos)',
    'diario' => 'Diari', 'subcta' => 'Subcomptes', 'saldos' => 'Saldos', 't21cab' => 'Tiquets', 't21lin' => 'Línies de tiquets', 't24cie' => 'Tancaments (Z)', 't44cre' => 'Crèdits', 't71enc' => 'Encàrrecs', 't71encl' => 'Línies d\'encàrrecs',
    'empresa' => 'Dades de l\'empresa', 't49ten' => 'Botigues', 'registre' => 'Registre d\'activitat',
];

/** Taules de la còpia repartides per grups: clau del grup => [taula => files]. $fora = les que no es restauren mai. */
function res_grups(array $taules, array $fora): array {
    $g = array_fill_keys(array_keys(RES_GRUPS), []);
    foreach ($taules as $t => $n) {
        $k = strtolower((string)$t); if (isset($fora[$k])) continue;
        foreach (RES_GRUPS as $c => $d) if (preg_match($d[1], $k)) { $g[$c][(string)$t] = (int)$n; break; }
    }
    return array_filter($g);
}

/** El quadre de la dreta: cada grup amb la seva casella i, obrint-lo, cada taula amb la seva. D'entrada, tot marcat. */
function res_quadre(array $grups): string {
    $nf = fn(int $n) => number_format($n, 0, ',', '.');
    $cas = 'style="width:24px;height:24px;flex:none"';
    $bot = 'style="color:#000;background:#fff;border:2px solid #000;border-radius:8px;font-size:17px;font-weight:700;padding:8px 16px"';
    $o = '<div id="resTria" style="flex:1 1 420px;max-width:640px;border:2px solid #000;border-radius:10px;padding:12px 16px;background:#fff;color:#000">'
       . '<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><b style="font-size:20px;flex:1">' . h(t('Què vols copiar?')) . '</b>'
       . '<button type="button" id="resTot" ' . $bot . '>' . h(t('Marcar-ho tot')) . '</button><button type="button" id="resCap" ' . $bot . '>' . h(t('Desmarcar-ho tot')) . '</button></div>'
       . '<p class="mut" style="margin:6px 0">' . h(t('El que no està marcat es queda com està ara en aquesta web. Obre ▸ per triar dins de cada grup.')) . '</p>';
    foreach ($grups as $c => $ts) {
        uksort($ts, fn($a, $b) => [isset(RES_NOMS[strtolower((string)$b)]), $ts[$b], $a] <=> [isset(RES_NOMS[strtolower((string)$a)]), $ts[$a], $b]);   // primer les conegudes, i de més files a menys
        $o .= '<div data-grup style="border-top:1px solid #ccc;padding:6px 0;display:flex;gap:10px;align-items:flex-start"><input type="checkbox" data-tots checked aria-label="' . h(t(RES_GRUPS[$c][0])) . '" ' . $cas . '>'
            . '<details style="flex:1"><summary style="cursor:pointer;font-size:18px"><b>' . h(t(RES_GRUPS[$c][0])) . '</b> <small>· ' . $nf(array_sum($ts)) . ' ' . h(t('files')) . '</small></summary>';
        foreach ($ts as $t => $n) {
            $nom = RES_NOMS[strtolower((string)$t)] ?? '';
            $o .= '<label style="display:flex;gap:8px;align-items:center;padding:4px 0;font-size:16px;color:#000"><input type="checkbox" data-t="' . h((string)$t) . '" checked ' . $cas . '><span>' . ($nom !== '' ? h(t($nom)) . ' <small>(' . h((string)$t) . ')</small>' : h((string)$t)) . ' · ' . $nf($n) . '</span></label>';
        }
        $o .= '</details></div>';
    }
    return $o . '</div>';
}
