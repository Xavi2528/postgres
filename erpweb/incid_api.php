<?php
// 2.601 (08/12/2026, l'usuari): incidències del treballador que hi ha ara a l'Oficina o a l'Obrador (avís parpellejant, llegir, contestar,
// enviar-ne una a un altre treballador i donar-la per resolta). No cal permís de Treballadors: cadascú només veu les seves (inc/incid.php).
require __DIR__ . '/inc/app.php';
require_login(true);
require_once __DIR__ . '/inc/incid.php';
$c = incid_jo(); if (!$c) json_out(['ok' => 1, 'n' => 0, 'l' => [], 'ningu' => 1]);
// les fotos són a la mateixa carpeta privada que fa servir avisos_inc.php
$foto = fn(int $id, int $n): string => rtrim((string)(cfg('pdf_dir') ?: dirname(__DIR__, 2) . '/fleca360-pdf'), '/\\') . '/' . (preg_replace('/[^A-Za-z0-9_-]/', '', empresa_actual()) ?: '1') . '/incidencies_treb/' . $id . ($n > 1 ? '_' . $n : '') . '.jpg';
$f = (string)($_GET['f'] ?? '');
try {
    if ($f === 'foto') {
        $id = (int)($_GET['id'] ?? 0); $k = 0; $fit = '';
        if ($id > 0 && incid_files($c, $id)) for ($n = 1; $n <= 4; $n++) if (is_file($foto($id, $n)) && ++$k === (int)($_GET['n'] ?? 1)) { $fit = $foto($id, $n); break; }
        if ($fit === '') { http_response_code(404); exit; }
        header('Content-Type: image/jpeg'); header('Content-Length: ' . filesize($fit)); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=600'); readfile($fit); exit;
    }
    if (!in_array($f, ['n', 'llista', 'treb'], true)) { if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['error' => 'POST'], 405); csrf_check(); }
    $r = incid_peticio($c, $f, $_POST, function (int $id) use ($foto): int { $k = 0; for ($n = 1; $n <= 4; $n++) if (is_file($foto($id, $n))) $k++; return $k; });
    if (isset($r['error'])) $r['error'] = t($r['error']);
    elseif ($f === 'nova') registre('incidencia', 'nova ' . $r['id'] . ' (avís)'); elseif ($f === 'tanca') registre('incidencia', 'resolta ' . (int)($_POST['id'] ?? 0));
    json_out($r);
} catch (Throwable $e) { error_log('erpweb incid_api: ' . $e->getMessage()); json_out(['error' => t('No s\'ha pogut desar.')], 500); }
