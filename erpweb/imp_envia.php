<?php
// Les pàgines que imprimeixen (assets/impressio.js, a l'Oficina, l'Obrador i la caixa) pregunten aquí si el seu document té impressora
// per a aquest aparell i, si en té, hi envien el document (2.149, 27/11/2026; veure inc/impressores.php):
//   GET  ?a=mira&doc=X        → {imp, pc, connectat} o {cap: 1} (aleshores la finestra d'imprimir del navegador, com sempre)
//   POST a=envia doc html text titol → {ok, id}   ·   GET ?a=estat&id=N → {estat: P/I/F/E, error}
// L'aparell es reconeix per la galeta tpv_disp (la mateixa de la caixa i l'Oficina): ha de ser un terminal de l'empresa.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/impressores.php';
header('Cache-Control: no-store');
try {
    $ter = imp_terminal_aparell();
    if (!$ter) json_out(['cap' => 1, 'motiu' => 'aparell']);
    $a = (string)($_GET['a'] ?? $_POST['a'] ?? '');
    $doc = (string)($_GET['doc'] ?? $_POST['doc'] ?? '');
    if ($a === 'estat') {
        $r = q1('SELECT estat, error FROM imp_cua WHERE id = ? AND ter = ?', [(int)($_GET['id'] ?? 0), $ter]);
        json_out($r ? ['estat' => $r['estat'], 'error' => (string)$r['error']] : ['estat' => 'E', 'error' => t('No es troba el document a la cua.')]);
    }
    if (!isset(IMP_DOCS[$doc])) json_out(['cap' => 1, 'motiu' => 'doc']);
    $as = imp_de($ter, $doc);
    if (!$as) json_out(['cap' => 1]);
    $con = imp_connectat($as['agent_vist']);
    if ($a === 'mira') json_out(['imp' => $as['imp'], 'pc' => $as['agent_nom'], 'connectat' => $con ? 1 : 0, 'mode' => $as['mode']]);
    if ($a === 'envia' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!$con) json_out(['error' => t('L\'ordinador de la impressora no està connectat') . ': ' . $as['agent_nom'], 'fora' => 1]);
        $html = (string)($_POST['html'] ?? ''); $text = (string)($_POST['text'] ?? '');
        if (strlen($html) > 12 * 1024 * 1024) json_out(['error' => t('El document és massa gran.')]);
        if ($html === '' && $text === '') json_out(['error' => t('El document és buit.')]);
        $usu = (string)($_SESSION['usuari'] ?? $_SESSION['treb_nom'] ?? '');
        // 2.161 (l'usuari: «también la dependienta»): a la caixa, la dependienta que hi ha posada (la diu la pàgina)
        $dep = mb_substr(trim(preg_replace('/\s+/', ' ', (string)($_POST['qui'] ?? ''))), 0, 30);
        if ($dep !== '' && $dep !== '—') $usu = $dep . ($usu !== '' && $usu !== $dep ? ' · ' . $usu : '');
        $usu = mb_substr($usu, 0, 40);
        $id = imp_a_la_cua($as, $doc, $ter, $html, $text, (string)($_POST['titol'] ?? ''), $usu);
        json_out(['ok' => 1, 'id' => $id, 'imp' => $as['imp'], 'pc' => $as['agent_nom']]);
    }
    json_out(['error' => 'a?'], 400);
} catch (Throwable $e) { error_log('erpweb imp_envia: ' . $e->getMessage()); json_out(['cap' => 1, 'motiu' => 'error']); }
