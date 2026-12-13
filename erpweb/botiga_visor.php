<?php
// Botigues › VISOR (2.52 TPV, 21/11/2026; demanat per l'usuari): imatges i vídeos del visor de client de cada botiga, amb dues condicions:
//   L = LATERAL (a la dreta del tiquet, mentre es ven) · E = ESPERA (a tota la pantalla quan la caixa està parada) · A = totes dues.
//   G = GRÀCIES (2.724, l'usuari: «tiene que salir cuando acabamos el ticket»): a la dreta del tiquet en acabar de cobrar
//   C = CASHDRO (2.723, l'usuari: a la dreta del tiquet, només mentre el client paga al CashDro)
// Taules a la base de l'empresa: visor_media (una fila per fitxer) i visor_cfg (carpeta de cada botiga, a l'atzar perquè no s'endevini).
// Fitxers a tpvweb/media/visor/<carpeta>/ (públics: el visor de la tauleta els carrega directament; els vídeos amb salts, com qualsevol web).
// Es puja a trossos d'1 MB (els vídeos poden ser grans i el servidor té límit per petició). Tot es desa al moment (no cal «Desar» la fitxa).
require __DIR__ . '/inc/app.php';
require_login(true);

const VIS_EXT = ['jpg' => 'I', 'jpeg' => 'I', 'png' => 'I', 'webp' => 'I', 'mp4' => 'V', 'webm' => 'V'];
const VIS_MAX = 300 * 1024 * 1024;   // 300 MB per fitxer
function vis_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS visor_cfg (g_tie INT NOT NULL PRIMARY KEY, dir CHAR(20) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex("CREATE TABLE IF NOT EXISTS visor_media (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, g_tie INT NOT NULL, nom VARCHAR(80) NOT NULL, tipus CHAR(1) NOT NULL DEFAULT 'I',
        us CHAR(1) NOT NULL DEFAULT 'L', ordre INT NOT NULL DEFAULT 0, creat DATETIME NULL, KEY k_tie (g_tie, ordre)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
/** Carpeta pública de la botiga (es crea la primera vegada) */
function vis_dir(int $tie): array {
    $r = q1('SELECT dir FROM visor_cfg WHERE g_tie = ?', [$tie]);
    $d = $r['dir'] ?? '';
    if (!preg_match('/^[a-f0-9]{20}$/', $d)) { $d = bin2hex(random_bytes(10)); ex('REPLACE INTO visor_cfg (g_tie, dir) VALUES (?, ?)', [$tie, $d]); }
    $p = dirname(__DIR__) . '/tpvweb/media/visor/' . $d;
    if (!is_dir($p) && !@mkdir($p, 0775, true)) throw new RuntimeException('No es pot crear la carpeta del visor al servidor.');
    return [$d, $p];
}
function vis_llista(int $tie): array {
    [$d] = vis_dir($tie);
    return array_map(fn($r) => ['id' => (int)$r['id'], 'n' => $r['nom'], 't' => $r['tipus'], 'us' => $r['us'], 'u' => '../tpvweb/media/visor/' . $d . '/' . rawurlencode($r['nom'])],
        q('SELECT id, nom, tipus, us FROM visor_media WHERE g_tie = ? ORDER BY ordre, id', [$tie]));
}

try {
    vis_taules();
    $tie = (int)($_GET['c'] ?? $_POST['c'] ?? 0);
    if ($tie < 1 || !q1('SELECT 1 x FROM t49ten WHERE em_cod = ?', [$tie])) json_out(['error' => t('Desa primer la botiga.')], 400);
    $a = (string)($_GET['a'] ?? $_POST['a'] ?? 'llista');
    if ($a === 'llista') json_out(['ok' => 1, 'l' => vis_llista($tie)]);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['error' => 'POST'], 405);
    csrf_check();
    if ($a === 'us') {                                         // canviar LATERAL / ESPERA / TOTES DUES
        $us = (string)($_POST['us'] ?? ''); if (!in_array($us, ['L', 'E', 'A', 'C', 'G'], true)) json_out(['error' => 'Ús no vàlid.'], 400);
        ex('UPDATE visor_media SET us = ? WHERE id = ? AND g_tie = ?', [$us, (int)$_POST['id'], $tie]);
        json_out(['ok' => 1, 'l' => vis_llista($tie)]);
    }
    if ($a === 'moure') {                                      // ordre: amunt (-1) / avall (+1)
        $l = vis_llista($tie); $ids = array_column($l, 'id'); $i = array_search((int)$_POST['id'], $ids, true); $j = $i === false ? false : $i + ((int)$_POST['dir'] < 0 ? -1 : 1);
        if ($i !== false && $j >= 0 && $j < count($ids)) { [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]]; foreach ($ids as $o => $id) ex('UPDATE visor_media SET ordre = ? WHERE id = ?', [$o + 1, $id]); }
        json_out(['ok' => 1, 'l' => vis_llista($tie)]);
    }
    if ($a === 'treure') {
        [, $p] = vis_dir($tie);
        $r = q1('SELECT nom FROM visor_media WHERE id = ? AND g_tie = ?', [(int)$_POST['id'], $tie]);
        if ($r) { @unlink($p . '/' . basename($r['nom'])); ex('DELETE FROM visor_media WHERE id = ?', [(int)$_POST['id']]); registre('visor_treure', "Botiga $tie: " . $r['nom']); }
        json_out(['ok' => 1, 'l' => vis_llista($tie)]);
    }
    if ($a === 'pujar') {                                      // a trossos: tok (a l'atzar, del navegador), i (0..), n (total), nom, us
        [, $p] = vis_dir($tie);
        $tok = (string)($_POST['tok'] ?? ''); $i = (int)($_POST['i'] ?? -1); $n = (int)($_POST['n'] ?? 0);
        if (!preg_match('/^[a-f0-9]{16,32}$/', $tok) || $i < 0 || $n < 1 || $i >= $n || $n > 400) json_out(['error' => 'Pujada no vàlida.'], 400);
        $ext = strtolower(pathinfo((string)($_POST['nom'] ?? ''), PATHINFO_EXTENSION)); if ($ext === 'jpeg') $ext = 'jpg';
        if (!isset(VIS_EXT[$ext])) json_out(['error' => t('Només imatges (JPG, PNG, WEBP) o vídeos (MP4, WEBM).')], 400);
        $f = $_FILES['tros'] ?? null; if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) json_out(['error' => t('No ha arribat el tros del fitxer.')], 400);
        $tmp = $p . '/.pujant-' . $tok;
        if ($i === 0) @unlink($tmp);
        elseif (!is_file($tmp)) json_out(['error' => t('La pujada s\'ha tallat: torna-ho a provar.')], 400);
        file_put_contents($tmp, file_get_contents($f['tmp_name']), FILE_APPEND | LOCK_EX);
        if (filesize($tmp) > VIS_MAX) { @unlink($tmp); json_out(['error' => t('El fitxer és massa gran (màxim 300 MB).')], 400); }
        if ($i < $n - 1) json_out(['ok' => 1, 'falta' => $n - 1 - $i]);
        // últim tros: es comprova que de debò és una imatge o un vídeo
        $tipus = VIS_EXT[$ext];
        $mime = function_exists('mime_content_type') ? (string)@mime_content_type($tmp) : '';
        $okT = $tipus === 'I' ? (bool)@getimagesize($tmp) : (str_starts_with($mime, 'video/') || $mime === 'application/octet-stream' || $mime === '');
        if (!$okT) { @unlink($tmp); json_out(['error' => t('El fitxer no és una imatge o un vídeo vàlid.')], 400); }
        $base = substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)(@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', pathinfo((string)$_POST['nom'], PATHINFO_FILENAME)) ?: 'fitxer'))), '-') ?: 'fitxer', 0, 50);
        $nom = "$base.$ext"; $k = 2; while (is_file("$p/$nom")) $nom = $base . '-' . $k++ . ".$ext";
        if (!@rename($tmp, "$p/$nom")) { @unlink($tmp); json_out(['error' => t('No s\'ha pogut desar el fitxer.')], 500); }
        $us = in_array($_POST['us'] ?? '', ['L', 'E', 'A', 'C', 'G'], true) ? $_POST['us'] : 'L';
        $o = (int)(q1('SELECT COALESCE(MAX(ordre), 0) + 1 o FROM visor_media WHERE g_tie = ?', [$tie])['o'] ?? 1);
        ex('INSERT INTO visor_media (g_tie, nom, tipus, us, ordre, creat) VALUES (?, ?, ?, ?, ?, NOW())', [$tie, $nom, $tipus, $us, $o]);
        registre('visor_pujar', "Botiga $tie: $nom");
        json_out(['ok' => 1, 'l' => vis_llista($tie)]);
    }
    json_out(['error' => 'Acció desconeguda.'], 400);
} catch (Throwable $e) {
    error_log('erpweb botiga_visor: ' . $e->getMessage());
    json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()], 500);
}
