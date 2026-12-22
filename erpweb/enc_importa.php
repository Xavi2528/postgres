<?php
// 2.929 (22/12/2026, l'usuari: «podemos agregar los que no tienes, agregarlos con números nuevos en el programa nuevo» · «la copia de C:\TPVWIN es la realidad,
// aparte de los que puedas tener en la oficina que se han hecho y que se han cruzado»): entra a la Oficina encàrrecs del tpvwin d'una botiga que no hi van
// arribar, AMB NÚMEROS NOUS (MAX + 1 de la botiga i l'any). Els que ja hi ha no es toquen. Un que ja hi és (mateix dia, nom i total) se salta.
// Només amb la llave maestra. Rep JSON: {tienda, encs: [{fec, nom, nomc, tel, tot, efe, hor, des: [12], fecc, horc, orig, l: [{art, des, can, pre, imp, tar, gru, hor}]}]}
require __DIR__ . '/inc/app.php';
require_login();
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
if (empty($_SESSION['mestra'])) { http_response_code(403); echo json_encode(['error' => 'Només amb la llave maestra.']); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { echo json_encode(['ok' => 1]); exit; }
csrf_check();
$in = json_decode((string)($_POST['dades'] ?? ''), true);
$t = (int)($in['tienda'] ?? 0); $encs = (array)($in['encs'] ?? []); $prova = !empty($_POST['prova']);
if ($t <= 0 || !$encs || count($encs) > 1000) { echo json_encode(['error' => 'Dades no vàlides.']); exit; }
$nm = fn($s) => preg_replace('/[^A-Z0-9]/', '', strtoupper((string)iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$s)));
$fets = []; $salts = []; $err = [];
foreach ($encs as $e) {
    $fec = (string)($e['fec'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) { $err[] = 'data ' . $fec; continue; }
    $any = (int)substr($fec, 0, 4); $nomc = mb_substr(trim((string)($e['nomc'] ?? '')), 0, 25); $tot = round((float)($e['tot'] ?? 0), 2);
    // ja hi és? mateix dia, mateix nom (sense accents ni espais) i mateix total
    $ja = false;
    foreach (q('SELECT tpv_nomc, tpv_tot FROM t71enc WHERE tienda = ? AND tpv_fec = ?', [$t, $fec]) as $r)
        if ($nm($r['tpv_nomc']) === $nm($nomc) && abs((float)$r['tpv_tot'] - $tot) < 0.005) { $ja = true; break; }
    if ($ja) { $salts[] = $fec . ' ' . $nomc; continue; }
    if ($prova) { $fets[] = ['doc' => 0, 'fec' => $fec, 'nom' => $nomc, 'orig' => $e['orig'] ?? null]; continue; }
    $des = array_slice(array_pad(array_map(fn($x) => $x === null || $x === '' ? null : mb_substr((string)$x, 0, 36), (array)($e['des'] ?? [])), 12, null), 0, 12);
    $pdo = db(); $pdo->beginTransaction();
    try {
        $doc = (int)(q1('SELECT MAX(tpv_doc) m FROM t71enc WHERE tienda = ? AND `any` = ? FOR UPDATE', [$t, $any])['m'] ?? 0) + 1;
        ex('INSERT INTO t71enc (tienda, `any`, tpv_doc, tpv_cli, tpv_fec, tpv_cai, tpv_nom, tpv_nomc, tpv_tot, tpv_efe, tpv_dia, tpv_des1, tpv_des2, tpv_des3, tpv_des4, tpv_des5, tpv_des6, tpv_des7, tpv_des8, tpv_des9, tpv_des10, tpv_des11, tpv_des12, tpv_win, tpv_hor, tpv_tel, tpv_ob, tpv_fecc, tpv_horc)
            VALUES (' . implode(',', array_fill(0, 29, '?')) . ')',
           array_merge([$t, $any, $doc, 1, $fec, (int)($e['cai'] ?? 0), mb_substr((string)($e['nom'] ?? ''), 0, 25) ?: null, $nomc, $tot, ($e['efe'] ?? null) !== null ? round((float)$e['efe'], 2) : null, 'N'], $des,
                       [null, ($e['hor'] ?? '') !== '' ? mb_substr((string)$e['hor'], 0, 5) : null, ($e['tel'] ?? '') !== '' ? mb_substr((string)$e['tel'], 0, 15) : null, 0,
                        preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($e['fecc'] ?? '')) ? $e['fecc'] : date('Y-m-d'), ($e['horc'] ?? '') !== '' ? mb_substr((string)$e['horc'], 0, 5) : null]));
        foreach (array_values((array)($e['l'] ?? [])) as $k => $l)
            ex('INSERT INTO t71encl (tienda, `any`, tpv_doc, tpv_num, tpv_fec, tpv_art, tpv_des, tpv_can, tpv_pre, tpv_imp, tpv_tar, tpv_cli, tpv_hor, tpv_gru) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
               [$t, $any, $doc, $k + 1, $fec, (int)($l['art'] ?? 0), mb_substr((string)($l['des'] ?? ''), 0, 30), round((float)($l['can'] ?? 0), 3), round((float)($l['pre'] ?? 0), 4), round((float)($l['imp'] ?? 0), 2),
                (string)($l['tar'] ?? '1'), 1, ($l['hor'] ?? '') !== '' ? mb_substr((string)$l['hor'], 0, 5) : null, ($l['gru'] ?? null) !== null ? (int)$l['gru'] : null]);
        $pdo->commit();
        $fets[] = ['doc' => $doc, 'fec' => $fec, 'nom' => $nomc, 'orig' => $e['orig'] ?? null];
    } catch (Throwable $x) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('erpweb enc_importa: ' . $x->getMessage()); $err[] = $fec . ' ' . $nomc . ': ' . $x->getMessage(); }
}
if (!$prova && $fets) registre('encarrec_importa', "botiga $t · " . count($fets) . ' encàrrecs del tpvwin amb números nous (' . min(array_column($fets, 'doc')) . '–' . max(array_column($fets, 'doc')) . ')');
echo json_encode(['ok' => 1, 'prova' => $prova ? 1 : 0, 'fets' => $fets, 'salts' => $salts, 'err' => $err], JSON_UNESCAPED_UNICODE);
