<?php
// ENLLAÇ ENTRE DUES WEBS (ERP 2.881): l'altra web hi consulta els nostres encàrrecs. Sense sessió: només amb la signatura de la clau
// compartida (inc/enllac.php). NOMÉS LLEGEIX. acc = cerca (q) · llista (d1, d2) · lin (tienda, any, doc).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/botigaweb.php';
require __DIR__ . '/inc/enllac.php';

function enl_out(array $d, int $st = 200): void { http_response_code($st); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

try { bw_taules(); $c = bw_conf(); } catch (Throwable $e) { enl_out(['error' => 'No funciona ara mateix.'], 500); }
$clau = (string)($c['enl_clau'] ?? '');
if (!enl_clau_ok($clau)) enl_out(['error' => "Aquesta web no té l'enllaç configurat."], 403);
if (!enl_verifica($clau, (string)($_SERVER['QUERY_STRING'] ?? ''), (string)($_SERVER['HTTP_X_F360_TS'] ?? ''), (string)($_SERVER['HTTP_X_F360_SIG'] ?? ''))) {
    usleep(800000); enl_out(['error' => 'La clau de l\'enllaç no coincideix (o el rellotge va malament).'], 403);
}
$emp = ''; try { $emp = trim((string)(q1('SELECT em_nom FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')])['em_nom'] ?? '')); } catch (Throwable $e) {}
$bots = []; try { foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $bots[(int)$r['em_cod']] = trim((string)$r['em_nom']); } catch (Throwable $e) {}
$bn = fn(int $t) => ($bots[$t] ?? '') !== '' ? $bots[$t] : 'Botiga ' . $t;
$cols = "e.tienda tda, e.`any` y, e.tpv_doc doc, e.tpv_fec f, e.tpv_hor h, e.tpv_nomc n, e.tpv_tel tel, COALESCE(e.tpv_tot,0) t, COALESCE(e.tpv_efe,0) efe,
         (CASE WHEN e.tpv_win = 'WEB' THEN 1 ELSE 0 END) wb, (CASE WHEN e.tpv_dia = 'SI' THEN 1 ELSE 0 END) pl, (CASE WHEN COALESCE(e.tpv_tic,'') <> '' THEN 1 ELSE 0 END) ser";
$posa = function (array $l) use ($bn): array { foreach ($l as &$x) $x['bn'] = $bn((int)$x['tda']); unset($x); return $l; };
$acc = (string)($_GET['acc'] ?? '');
try {
    if ($acc === 'cerca') {
        $s = trim((string)($_GET['q'] ?? '')); if (mb_strlen($s) < 2 && !ctype_digit($s)) enl_out(['emp' => $emp, 'l' => []]);
        $p = [];
        if (preg_match('/^(20\d\d)\s*-\s*(\d{1,7})$/', $s, $m)) { $w = 'e.`any` = ? AND e.tpv_doc = ?'; $p = [(int)$m[1], (int)$m[2]]; }
        else {
            $w = 'e.tpv_nomc LIKE ?'; $p[] = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $s) . '%';
            $dig = preg_replace('/\D/', '', $s);
            if (strlen($dig) >= 3) { $w .= " OR REPLACE(COALESCE(e.tpv_tel, ''), ' ', '') LIKE ?"; $p[] = '%' . $dig . '%'; }
            if (ctype_digit($s)) { $w .= ' OR e.tpv_doc = ?'; $p[] = (int)$s; }
        }
        $l = q("SELECT $cols FROM t71enc e WHERE ($w) AND COALESCE(e.tpv_tic,'') = '' AND e.tpv_fec >= ? ORDER BY e.tpv_fec, e.tpv_hor, e.tpv_doc LIMIT 20",
               array_merge($p, [date('Y-m-d', strtotime('-7 days'))]));
        enl_out(['emp' => $emp, 'l' => $posa($l)]);
    }
    if ($acc === 'llista') {
        $d1 = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d1'] ?? '')) ? (string)$_GET['d1'] : date('Y-m-d');
        $d2 = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d2'] ?? '')) ? max($d1, (string)$_GET['d2']) : $d1;
        if ((strtotime($d2) - strtotime($d1)) > 62 * 86400) enl_out(['error' => 'Com a molt dos mesos de cop.'], 400);
        $l = q("SELECT $cols FROM t71enc e WHERE e.tpv_fec BETWEEN ? AND ? ORDER BY e.tpv_fec, e.tpv_hor IS NULL, e.tpv_hor, e.tienda, e.tpv_nomc, e.tpv_doc LIMIT 3000", [$d1, $d2]);
        enl_out(['emp' => $emp, 'l' => $posa($l)]);
    }
    if ($acc === 'lin') {
        $t = (int)($_GET['tienda'] ?? 0); $y = (int)($_GET['any'] ?? 0); $d = (int)($_GET['doc'] ?? 0);
        $e = q1("SELECT $cols, e.tpv_des1, e.tpv_des2, e.tpv_des3, e.tpv_des4, e.tpv_des5, e.tpv_des6, e.tpv_des7, e.tpv_des8, e.tpv_des9, e.tpv_des10, e.tpv_des11, e.tpv_des12 FROM t71enc e WHERE e.tienda = ? AND e.`any` = ? AND e.tpv_doc = ?", [$t, $y, $d]);
        if (!$e) enl_out(['error' => 'Aquest encàrrec no existeix.'], 404);
        $obs = []; for ($i = 1; $i <= 12; $i++) { $v = trim((string)($e['tpv_des' . $i] ?? '')); if ($v !== '') $obs[] = $v; unset($e['tpv_des' . $i]); }
        $ls = q('SELECT tpv_num num, tpv_art art, tpv_des d, tpv_can c, tpv_pre p, tpv_imp i FROM t71encl WHERE tienda = ? AND `any` = ? AND tpv_doc = ? ORDER BY tpv_num', [$t, $y, $d]);
        $e['bn'] = $bn($t);
        enl_out(['emp' => $emp, 'e' => $e, 'obs' => $obs, 'l' => $ls]);
    }
} catch (Throwable $x) { error_log('enllac_api ' . $acc . ': ' . $x->getMessage()); enl_out(['error' => 'Error a l\'altra web.'], 500); }
enl_out(['error' => 'Acció no vàlida.'], 400);
