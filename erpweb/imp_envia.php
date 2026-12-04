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
    // 2.191 (l'usuari: «en pantalla elegir impresora: en todos los listados coge la predeterminada o la del documento, pero se puede elegir otra»):
    //   GET ?a=llista&doc=X → totes les impressores dels ordinadors (connectats o no) i la del document (per defecte)
    //   POST envia amb ag + impr → a aquesta impressora en lloc de l'assignada
    if ($a === 'llista') {
        $l = [];
        foreach (imp_agents() as $id => $ag) $l[] = ['ag' => $id, 'pc' => (string)$ag['nom'], 'con' => imp_connectat($ag['vist']) ? 1 : 0, 'imps' => array_values(array_map('strval', $ag['llista']))];
        json_out(['agents' => $l, 'def' => $as ? ['ag' => (int)$as['agent'], 'imp' => (string)$as['imp']] : null]);
    }
    if ($a === 'envia' && (int)($_POST['ag'] ?? 0) > 0) {
        $ags = imp_agents(); $ag = $ags[(int)$_POST['ag']] ?? null; $impT = (string)($_POST['impr'] ?? '');
        if (!$ag || !in_array($impT, array_map('strval', $ag['llista']), true)) json_out(['error' => t('Aquesta impressora ja no hi és.')]);
        $igual = $as && (int)$as['agent'] === (int)$ag['id'] && (string)$as['imp'] === $impT;
        $as = ['agent' => (int)$ag['id'], 'imp' => $impT, 'mode' => $igual ? $as['mode'] : 'G', 'copies' => $igual ? $as['copies'] : 1, 'calaix' => $igual ? $as['calaix'] : 0,
               'agent_nom' => (string)$ag['nom'], 'agent_vist' => $ag['vist']];
    }
    if (!$as) json_out(['cap' => 1]);
    $con = imp_connectat($as['agent_vist']);
    // 2.372 (l'usuari: «a ver si va más rápido» · «si le ponemos donde trabaja, empresa, terminal, igual que las impresoras que tiene»):
    // el programa fleca360.exe imprimeix ell mateix si la impressora és del seu ordinador → necessita còpies i calaix; també sap on treballa
    if ($a === 'mira') {
        $tr = terminal_per_codi($ter); $en = '';
        try { $en = (string)(q1('SELECT em_nom FROM empresa WHERE em_cod = ? LIMIT 1', [empresa_actual()])['em_nom'] ?? ''); } catch (Throwable $e) {}
        json_out(['imp' => $as['imp'], 'pc' => $as['agent_nom'], 'connectat' => $con ? 1 : 0, 'mode' => $as['mode'], 'copies' => max(1, (int)$as['copies']),
                  'calaix' => (int)$as['calaix'], 'ter' => $ter, 'ter_nom' => trim((string)($tr['em_nom'] ?? '')), 'empresa' => trim($en)]);
    }
    // 2.372: el programa ja l'ha imprès a l'ordinador: només s'apunta (carpeta Impressions del Terminal), sense el document
    if ($a === 'fet' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $err = mb_substr(trim((string)($_POST['error'] ?? '')), 0, 250);
        $usu = mb_substr(trim(preg_replace('/\s+/', ' ', (string)($_POST['qui'] ?? ''))), 0, 40);
        ex("INSERT INTO imp_cua (creat, agent, imp, mode, copies, calaix, doc, ter, usuari, titol, estat, enviat, fet, error) VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), ?)",
           [(int)$as['agent'], (string)$as['imp'], (string)$as['mode'], max(1, (int)$as['copies']), (int)$as['calaix'], $doc, $ter, $usu, mb_substr('⚡ ' . (string)($_POST['titol'] ?? ''), 0, 120), $err === '' ? 'F' : 'E', $err === '' ? null : $err]);
        json_out(['ok' => 1]);
    }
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
