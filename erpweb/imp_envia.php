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
    // 2.386 (l'usuari: «el tema de las impresoras y el terminal» en instal·lar el programa a un altre ordinador): el programa fleca360.exe diu
    // quin ordinador és i quines impressores té → surt a Utilitats › Impressores per assignar-les (sense el programa «fleca360 Impressió»).
    // Si l'ordinador ja hi és (amb el programa d'impressió o d'abans), només s'actualitza la llista si és dels del fleca360.exe.
    if ($a === 'exe' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $pc = mb_substr(trim((string)($_POST['pc'] ?? '')), 0, 40);
        $imps = json_decode((string)($_POST['imps'] ?? '[]'), true);
        if ($pc === '' || !is_array($imps)) json_out(['error' => 'pc?'], 400);
        $imps = array_values(array_slice(array_filter(array_map(fn($x) => mb_substr(trim((string)$x), 0, 120), $imps), 'strlen'), 0, 60));
        $ver = 'exe ' . mb_substr(preg_replace('/[^0-9.]/', '', (string)($_POST['versio'] ?? '')), 0, 5);
        imp_taules();
        $ip = mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); $ij = json_encode($imps, JSON_UNESCAPED_UNICODE);
        // 2.694 (l'usuari: «el programa se pierde con los terminales y sus impresoras»): UN ordinador = UNA fila d'imp_agent i UN programa.
        // Les files repetides del mateix ordinador (fleca360 Impressió + fleca360.exe) s'ajunten a la primera (amb les seves impressores triades).
        $tots = q('SELECT id, versio FROM imp_agent WHERE token_h IS NOT NULL AND (LOWER(nom) = LOWER(?) OR LOWER(pc) = LOWER(?)) ORDER BY id', [$pc, $pc]);
        $ag = $tots[0] ?? null;
        $vExe = (float)preg_replace('/[^0-9.]/', '', (string)($_POST['versio'] ?? ''));
        // només amb el programa 1.23 (que ja recull la cua); amb un d'abans, el «fleca360 Impressió» encara fa falta
        foreach ($vExe >= 1.23 ? array_slice($tots, 1) : [] as $x) {
            ex('UPDATE imp_assign SET agent = ? WHERE agent = ?', [(int)$ag['id'], (int)$x['id']]);
            ex("UPDATE imp_cua SET agent = ? WHERE agent = ? AND estat IN ('P', 'I')", [(int)$ag['id'], (int)$x['id']]);
            ex('DELETE FROM imp_agent WHERE id = ?', [(int)$x['id']]);
            registre('impressio_ajuntar', 'Ordinador ' . $pc . ': fila ' . (int)$x['id'] . ' → ' . (int)$ag['id']);
        }
        // el programa 1.23 fa també la feina del «fleca360 Impressió»: rep la clau (el d'abans queda donat de baixa en aquest ordinador)
        $tok = $vExe >= 1.23 ? bin2hex(random_bytes(32)) : null;
        if (!$ag) { ex('INSERT INTO imp_agent (nom, pc, token_h, imps, versio, creat, ip, vist) VALUES (?, ?, ?, ?, ?, NOW(), ?, ' . ($tok ? 'NOW()' : 'NULL') . ')',
                       [$pc, $pc, hash('sha256', $tok ?? random_bytes(32)), $ij, $ver, $ip]); $agId = (int)db()->lastInsertId(); }
        else {
            $agId = (int)$ag['id'];
            if ($tok) ex('UPDATE imp_agent SET token_h = ?, imps = ?, versio = ?, ip = ?, pc = ?, vist = NOW() WHERE id = ?', [hash('sha256', $tok), $ij, $ver, $ip, $pc, $agId]);
            elseif (strncmp((string)$ag['versio'], 'exe', 3) === 0) ex('UPDATE imp_agent SET imps = ?, versio = ?, ip = ? WHERE id = ?', [$ij, $ver, $ip, $agId]);
        }
        // i el terminal d'aquest aparell queda lligat a aquest ordinador (abans el nom s'havia d'escriure a mà)
        try { ex('UPDATE terminal SET em_agpc = ? WHERE em_ter = ?', [mb_substr($pc, 0, 40), $ter]); } catch (Throwable $e) {}
        $u = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/erpweb/imp_envia.php')) . '/impagent.php' . (!empty($_GET['w']) ? '?w=' . rawurlencode((string)$_GET['w']) : '');
        json_out(['ok' => 1, 'nou' => $ag ? 0 : 1, 'ter' => $ter, 'agent' => $agId] + ($tok ? ['token' => $tok, 'url' => $u] : []));
    }
    if (!isset(IMP_DOCS[$doc])) json_out(['cap' => 1, 'motiu' => 'doc']);
    $as = imp_de($ter, $doc);
    // 2.191 (l'usuari: «en pantalla elegir impresora: en todos los listados coge la predeterminada o la del documento, pero se puede elegir otra»):
    //   GET ?a=llista&doc=X → totes les impressores dels ordinadors (connectats o no) i la del document (per defecte)
    //   POST envia amb ag + impr → a aquesta impressora en lloc de l'assignada
    // 2.569: la Impressió de la nit (xarxa=1) veu les de la xarxa de qui ho demana; la resta, la 2.465
    $veu = fn() => !empty($_GET['xarxa']) || !empty($_POST['xarxa']) ? imp_agents_de_xarxa(imp_agents(), $ter, (string)($_SERVER['REMOTE_ADDR'] ?? '')) : imp_agents_de_ter(imp_agents(), $ter, $as ? [(int)$as['agent']] : []);
    if ($a === 'llista') {
        $l = [];
        // 2.465: només les impressores de l'ordinador d'aquest terminal (i la que ja té assignada el document)
        foreach ($veu() as $id => $ag) $l[] = ['ag' => $id, 'propi' => (int)($ag['propi'] ?? 1), 'exe' => strncmp((string)$ag['versio'], 'exe', 3) === 0 ? 1 : 0, 'pc' => (string)$ag['nom'], 'con' => imp_connectat($ag['vist']) ? 1 : 0, 'imps' => array_values(array_map('strval', $ag['llista']))];
        json_out(['agents' => $l, 'def' => $as ? ['ag' => (int)$as['agent'], 'imp' => (string)$as['imp']] : null]);
    }
    if (($a === 'envia' || $a === 'fet') && (int)($_POST['ag'] ?? 0) > 0) {   // 2.568: «fet» també, perquè quedi apuntada la impressora triada
        $ags = $veu(); $ag = $ags[(int)$_POST['ag']] ?? null;   // 2.465
        $impT = (string)($_POST['impr'] ?? '');   // 2.548: havia quedat dins del comentari i triar una altra impressora no anava
        if (!$ag || !in_array($impT, array_map('strval', $ag['llista']), true)) json_out(['error' => t('Aquesta impressora ja no hi és.')]);
        $igual = $as && (int)$as['agent'] === (int)$ag['id'] && (string)$as['imp'] === $impT;
        $as = ['agent' => (int)$ag['id'], 'imp' => $impT, 'mode' => $igual ? $as['mode'] : 'G', 'copies' => $igual ? $as['copies'] : 1, 'calaix' => $igual ? $as['calaix'] : 0, 'doble' => $igual ? (int)($as['doble'] ?? 0) : 0,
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
                  'calaix' => (int)$as['calaix'], 'doble' => (int)($as['doble'] ?? 0), 'ter' => $ter,
                  // 2.694: la impressora encara és a l'ordinador? (per a l'avís vermell de la Caixa i Comprovar aquest terminal)
                  'versio' => (string)($as['agent_versio'] ?? '')]
                  + (($li = array_map('strval', json_decode((string)($as['agent_imps'] ?? '[]'), true) ?: [])) ? ['hi_es' => in_array((string)$as['imp'], $li, true) ? 1 : 0] : []) + [ 'ter_nom' => trim((string)($tr['em_nom'] ?? '')), 'empresa' => trim($en)]);
    }
    // Caixa 4.64 (l'usuari: «para abrir el cajón no necesita imprimir»): POST a=calaix doc=tpv_tiquet → només obrir el calaix de la impressora de tiquets
    //   (si té marcat «Obrir calaix»). El programa «fleca360 Impressió» 1.12 ho fa sense paper; un d'abans imprimiria el text, per això no s'hi envia.
    if ($a === 'calaix' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!(int)$as['calaix']) json_out(['cap' => 1, 'motiu' => 'calaix']);
        if (!$con) json_out(['error' => t('L\'ordinador de la impressora no està connectat') . ': ' . $as['agent_nom']]);
        $vv = (string)(q1('SELECT versio FROM imp_agent WHERE id = ?', [(int)$as['agent']])['versio'] ?? '');
        if (strncmp($vv, 'exe', 3) !== 0 && version_compare($vv !== '' ? $vv : '0', '1.12', '<')) json_out(['error' => t('Per obrir el calaix sense imprimir cal el programa «fleca360 Impressió» 1.12 a l\'ordinador') . ' ' . $as['agent_nom']]);
        $id = imp_a_la_cua(['mode' => 'T', 'copies' => 1, 'calaix' => 1] + $as, $doc, $ter, '', '@@CALAIX', 'Obrir calaix', mb_substr(trim((string)($_POST['qui'] ?? '')), 0, 40));
        json_out(['ok' => 1, 'id' => $id]);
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
        if (!empty($_POST['nocal'])) $as['calaix'] = 0;
        if (!empty($_POST['copies'])) $as['copies'] = max(1, min(9, (int)$_POST['copies']));   // Caixa 5.13: les còpies que demana la pàgina (la Z)   // Caixa 4.96: tiquet cobrat sense efectiu o calaix ja obert
        $id = imp_a_la_cua($as, $doc, $ter, $html, $text, (string)($_POST['titol'] ?? ''), $usu);
        json_out(['ok' => 1, 'id' => $id, 'imp' => $as['imp'], 'pc' => $as['agent_nom']]);
    }
    json_out(['error' => 'a?'], 400);
} catch (Throwable $e) { error_log('erpweb imp_envia: ' . $e->getMessage()); json_out(['cap' => 1, 'motiu' => 'error']); }
