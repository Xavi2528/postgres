<?php
// Búsquedas al momento (fetch + JSON) para las fichas del ERP: ?f=clients&q=texto
require __DIR__ . '/inc/app.php';
require_login(true);
$q = trim((string)($_GET['q'] ?? '')); $f = (string)($_GET['f'] ?? '');
$like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
try {
    switch ($f) {
        case 'clients':
            $r = q("SELECT cli_cod c, cli_raz r, cli_nom n, cli_pob p, cli_te1 t FROM clients
                    WHERE ? = '' OR CAST(cli_cod AS CHAR) = ? OR cli_raz LIKE ? OR cli_nom LIKE ? OR cli_dni LIKE ? OR cli_te1 LIKE ? OR cli_pob LIKE ?
                    ORDER BY (cli_baj IS NOT NULL), cli_raz LIMIT 60", [$q, $q, $like, $like, $like, $like, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'proveidors':
            $r = q("SELECT g_cod c, g_des r, g_nom n, g_pob p, g_te1 t FROM proveed
                    WHERE ? = '' OR CAST(g_cod AS CHAR) = ? OR g_des LIKE ? OR g_nom LIKE ? OR g_dni LIKE ? OR g_te1 LIKE ? OR g_pob LIKE ?
                    ORDER BY (g_baj IS NOT NULL), g_des LIMIT 60", [$q, $q, $like, $like, $like, $like, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'articles':
            $r = q("SELECT art_cod c, art_des r, art_bar b FROM articles
                    WHERE ? = '' OR CAST(art_cod AS CHAR) = ? OR art_des LIKE ? OR art_bar LIKE ?
                    ORDER BY art_des LIMIT 60", [$q, $q, $like, $like]);
            json_out(['ok' => 1, 'files' => $r]);
        case 'preu':      // albarà: descripció, preu de la tarifa del client, IVA i dte d'un article
            require_once __DIR__ . '/inc/albara.php';
            $a = alb_preu_article((int)($_GET['art'] ?? 0), (int)($_GET['cli'] ?? 0));
            if (!$a) json_out(['error' => 'Aquest article no existeix.']);
            json_out(['ok' => 1] + $a);
        case 'client':    // albarà: dades del client
            $c = q1('SELECT cli_raz, cli_nom, cli_dom, cli_dni, cli_te1, cli_baj FROM clients WHERE cli_cod = ?', [(int)($_GET['c'] ?? 0)]);
            if (!$c) json_out(['error' => 'Aquest client no existeix.']);
            json_out(['ok' => 1, 'raz' => $c['cli_raz'], 'nom' => $c['cli_nom'], 'dom' => $c['cli_dom'], 'dni' => $c['cli_dni'], 'tel' => $c['cli_te1'],
                      'baixa' => $c['cli_baj']]);
    }
    json_out(['error' => 'Consulta desconeguda.'], 400);
} catch (Throwable $e) { error_log('erpweb api: ' . $e->getMessage()); json_out(['error' => motivo_bd($e)], 500); }
