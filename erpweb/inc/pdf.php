<?php
// PDF i fotos dels documents de compra (factures, albarans) i dels proveïdors.
// 2.519 (06/12/2026, l'usuari: «no podrían estar en la base de datos también»): es desen a la BASE DE DADES (doc_pdf + doc_pdf_tros), units a la
// factura pel número d'empresa, l'any i el nom (sèrie + número). La carpeta d'abans, <vhost>/fleca360-pdf/<empresa>/<any>/ (o 'pdf_dir' de
// config.php), queda com a còpia: només s'hi LLEGEIX (el que encara no és a la base), no s'hi escriu ni s'hi esborra res.
// Noms com FACWIN: factura de compra = <sèrie><número>.PDF o "Factura <nº factura>.PDF"; proveïdor = P<codi>.PDF.
declare(strict_types=1);

const PDF_TROS = 524288;   // cada document es desa a trossos de 512 KB (així no topa amb max_allowed_packet)
function pdf_emp(): string { return preg_replace('/[^A-Za-z0-9_-]/', '', empresa_actual()) ?: '1'; }
function pdf_dir(?int $any = null): string {
    $base = (string)(cfg('pdf_dir') ?: dirname(__DIR__, 3) . '/fleca360-pdf');
    return rtrim($base, '/\\') . '/' . pdf_emp() . '/' . ($any ?? any_actual());
}
function pdf_taules(): void {
    static $fet = false; if ($fet) return;
    ex('CREATE TABLE IF NOT EXISTS doc_pdf (id INT NOT NULL AUTO_INCREMENT, emp VARCHAR(20) NOT NULL, `any` INT NOT NULL, clau VARCHAR(130) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
        nom VARCHAR(140) NOT NULL, mida INT NOT NULL DEFAULT 0, sha CHAR(64) NULL, tret TINYINT(1) NOT NULL DEFAULT 0, data DATETIME NULL, PRIMARY KEY (id), UNIQUE KEY doc (emp, `any`, clau)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    ex('CREATE TABLE IF NOT EXISTS doc_pdf_tros (id INT NOT NULL, n INT NOT NULL, dades MEDIUMBLOB NOT NULL, PRIMARY KEY (id, n)) ENGINE=InnoDB');
    $fet = true;
}
/** Clau d'un document: el nom sense extensió i en minúscules (un document és un PDF o una foto, no les dues coses). */
function pdf_clau(string $nom): string { return trim(mb_strtolower((string)preg_replace('/\.(pdf|jpe?g|png|webp)$/i', '', $nom))); }
/** La fila de la base (també si està tret: tret = 1) o null. */
function pdf_fila(int $any, string $nom): ?array {
    pdf_taules();
    return q1('SELECT id, nom, mida, sha, tret, data FROM doc_pdf WHERE emp = ? AND `any` = ? AND clau = ?', [pdf_emp(), $any, pdf_clau($nom)]);
}
/** Busca el document: primer a la base; si no hi ha estat mai, a la carpeta d'abans. Torna ['nom', 'mida', 'v', 'id' o 'ruta'] o null. */
function pdf_buscar(int $any, array $noms): ?array {
    foreach ($noms as $nom) {
        $f = pdf_fila($any, $nom);
        if ($f) { if ((int)$f['tret']) continue; return ['id' => (int)$f['id'], 'nom' => (string)$f['nom'], 'mida' => (int)$f['mida'], 'v' => (int)strtotime((string)$f['data'])]; }
        $r = pdf_trobar(pdf_dir($any), pdf_amb_fotos([$nom]));
        if ($r) return ['ruta' => $r, 'nom' => basename($r), 'mida' => (int)filesize($r), 'v' => (int)filemtime($r)];
    }
    return null;
}
/** Escriu el contingut del document (de la base, tros a tros, o de la carpeta). */
function pdf_enviar(array $d): void {
    if (isset($d['ruta'])) { readfile($d['ruta']); return; }
    for ($n = 0; $n * PDF_TROS < $d['mida']; $n++) echo (string)(q1('SELECT dades FROM doc_pdf_tros WHERE id = ? AND n = ?', [$d['id'], $n])['dades'] ?? '');
}
/** Desa el fitxer $ruta a la base amb aquest nom (si ja hi era, el substitueix). Tot o res; llança una excepció si falla. */
function pdf_guardar(int $any, string $nom, string $ruta): void {
    pdf_taules();
    $mida = (int)filesize($ruta); $sha = (string)hash_file('sha256', $ruta); $fh = fopen($ruta, 'rb');
    if (!$fh || $mida <= 0) throw new RuntimeException('document buit o no es pot llegir: ' . $nom);
    $pdo = db(); $pdo->beginTransaction();
    try {
        ex('INSERT INTO doc_pdf (emp, `any`, clau, nom, mida, sha, tret, data) VALUES (?,?,?,?,?,?,0,NOW())
            ON DUPLICATE KEY UPDATE nom = VALUES(nom), mida = VALUES(mida), sha = VALUES(sha), tret = 0, data = NOW()', [pdf_emp(), $any, pdf_clau($nom), $nom, $mida, $sha]);
        $id = (int)pdf_fila($any, $nom)['id'];
        ex('DELETE FROM doc_pdf_tros WHERE id = ?', [$id]);
        for ($n = 0; $n * PDF_TROS < $mida; $n++) ex('INSERT INTO doc_pdf_tros (id, n, dades) VALUES (?, ?, FROM_BASE64(?))', [$id, $n, base64_encode((string)stream_get_contents($fh, PDF_TROS))]);
        if ((int)(q1('SELECT SUM(LENGTH(dades)) s FROM doc_pdf_tros WHERE id = ?', [$id])['s'] ?? 0) !== $mida) throw new RuntimeException('document incomplet: ' . $nom);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; } finally { fclose($fh); }
}
/** Treu el document: queda la marca «tret», perquè el de la carpeta d'abans (que no es toca) no torni a sortir. */
function pdf_treure(int $any, array $noms): ?string {
    $d = pdf_buscar($any, $noms); if (!$d) return null;
    ex('INSERT INTO doc_pdf (emp, `any`, clau, nom, tret, data) VALUES (?,?,?,?,1,NOW()) ON DUPLICATE KEY UPDATE mida = 0, sha = NULL, tret = 1, data = NOW()', [pdf_emp(), $any, pdf_clau($d['nom']), $d['nom']]);
    if (isset($d['id'])) ex('DELETE FROM doc_pdf_tros WHERE id = ?', [$d['id']]);
    return $d['nom'];
}
/** Documents de la carpeta d'abans (tots els anys d'aquesta empresa) que encara no són a la base: [[any, ruta], ...]. */
function pdf_pendents(): array {
    $arrel = dirname(pdf_dir(2000)); if (!is_dir($arrel)) return [];
    pdf_taules(); $hi = []; $r = [];
    foreach (q('SELECT `any` a, clau FROM doc_pdf WHERE emp = ?', [pdf_emp()]) as $f) $hi[$f['a'] . '|' . $f['clau']] = 1;
    foreach ((array)@scandir($arrel) as $a) {
        if (!preg_match('/^\d{4}$/', (string)$a) || !is_dir("$arrel/$a")) continue;
        foreach ((array)@scandir("$arrel/$a") as $f) {
            $f = (string)$f; if (!preg_match('/\.(pdf|jpe?g|png|webp)$/i', $f) || !mb_check_encoding($f, 'UTF-8') || mb_strlen($f) > 130) continue;
            $k = $a . '|' . pdf_clau($f); if (isset($hi[$k]) || !is_file("$arrel/$a/$f") || !filesize("$arrel/$a/$f")) continue;
            $hi[$k] = 1; $r[] = [(int)$a, "$arrel/$a/$f"];
        }
    }
    return $r;
}
/** La carpeta d'abans pot ser la mateixa per a diverses webs del mateix abonament del Plesk (fleca360.com i els seus subdominis), i l'empresa
 *  «1» de cada una és diferent: llavors només la web principal (httpdocs) copia sola; les altres, amb el botó de «Pujar PDF de documents». */
function pdf_carpeta_compartida(): bool {
    if (cfg('pdf_dir')) return false;
    $web = dirname(__DIR__, 2); return basename($web) !== 'httpdocs' && count(glob(dirname($web) . '/*/erpweb/inc/app.php') ?: []) !== 1;
}
/** Es pot copiar sol? (carpeta pròpia i prou disc lliure: el doble del que s'ha de copiar i 1 GB més) */
function pdf_copia_sola(array $pend): bool {
    if (!$pend || pdf_carpeta_compartida()) return false;
    $b = 0; foreach ($pend as [, $r]) $b += (int)@filesize($r);
    $ll = @disk_free_space(dirname(__DIR__)); return $ll === false || $ll === null || $ll > $b * 2 + 1073741824;
}
/** Busca un dels noms a la carpeta d'abans, sense distingir majúscules (Windows no ho fa i el servidor sí). */
function pdf_trobar(string $dir, array $noms): ?string {
    if (!is_dir($dir)) return null;
    $vol = array_map('mb_strtolower', $noms);
    foreach ((array)scandir($dir) as $f) {
        if ($f === '.' || $f === '..') continue;
        if (in_array(mb_strtolower((string)$f), $vol, true) && is_file($dir . '/' . $f)) return $dir . '/' . $f;
    }
    return null;
}
/** Noms possibles del PDF d'una factura rebuda (fila de facmc). El primer és el que es fa servir en pujar-ne un. */
function pdf_noms_factura_compra(array $fac): array {
    $n = [trim((string)$fac['alb_serie']) . (int)$fac['alb_num'] . '.PDF'];
    $v = trim((string)($fac['alb_veh'] ?? ''));
    if ($v !== '') $n[] = 'Factura ' . $v . '.PDF';
    return $n;
}
// ---- 2.520 (l'usuari: «también podrían ir por el número de factura del proveedor») ----
/** Número de factura del proveïdor per comparar: majúscules i qualsevol signe = un guió («FV 2026/123», «fv-2026-123» → FV-2026-123). */
function pdf_num_prov(string $s): string { return trim((string)preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtoupper(trim($s))), '-'); }
/** Les factures rebudes de l'any que tenen aquest número de proveïdor (n'hi pot haver més d'una, de proveïdors diferents). */
function pdf_factures_num(int $any, string $num): array {
    static $m = []; $num = pdf_num_prov($num); if ($num === '') return [];
    if (!isset($m[$any])) { $m[$any] = [];
        foreach (q("SELECT alb_serie, alb_num, alb_veh FROM facmc WHERE `any` = ? AND COALESCE(alb_veh, '') <> ''", [$any]) as $f) $m[$any][pdf_num_prov((string)$f['alb_veh'])][] = $f; }
    return $m[$any][$num] ?? [];
}
/** El nom ja és el d'un document nostre? (sèrie + número d'una factura, ALB + albarà, P + proveïdor) */
function pdf_nom_nostre(int $any, string $nom): bool {
    $k = pdf_clau($nom);
    if (preg_match('/^p(\d{1,9})$/', $k, $x) && q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [(int)$x[1]])) return true;
    if (preg_match('/^alb(\D?)(\d{1,9})$/', $k, $x) && q1("SELECT 1 x FROM albmc WHERE `any` = ? AND TRIM(COALESCE(alb_serie, '')) = ? AND alb_num = ? LIMIT 1", [$any, $x[1], (int)$x[2]])) return true;
    return preg_match('/^(\D?)(\d{1,9})$/', $k, $x) && q1("SELECT 1 x FROM facmc WHERE `any` = ? AND TRIM(COALESCE(alb_serie, '')) = ? AND alb_num = ? LIMIT 1", [$any, $x[1], (int)$x[2]]);
}
/** Noms amb el número del proveïdor sol: només si cap altra factura de l'any té el mateix número i no es confon amb un nom nostre. */
function pdf_noms_num_prov(int $any, array $fac): array {
    $v = trim((string)($fac['alb_veh'] ?? '')); $n = pdf_num_prov($v);
    if ($n === '' || preg_match('/^(ALB)?\p{L}\d+$|^ALB\d+$/u', $n) || count(pdf_factures_num($any, $v)) !== 1 || pdf_nom_nostre($any, $n)) return [];
    return array_map(fn($x) => $x . '.PDF', array_values(array_unique([$n, str_replace('-', '_', $n), str_replace('-', ' ', $n), str_replace('-', '.', $n)])));
}

/** 2.444 (l'usuari: «en facturas y albaranes compra no está entrada foto o pdf»): document d'un albarà de compra (fila d'albmc). */
function pdf_noms_albara_compra(array $alb): array {
    return ['ALB' . trim((string)$alb['alb_serie']) . (int)$alb['alb_num'] . '.PDF'];
}
/** 2.562 (l'usuari): la factura electrònica (XML) d'una factura rebuda. Té nom propi (A12.XML) i conviu amb el PDF o la foto (A12.PDF). */
function pdf_nom_xml(array $fac): string { return trim((string)$fac['alb_serie']) . (int)$fac['alb_num'] . '.XML'; }
/** Desa l'XML pujat, sense tocar-ne ni un byte (la signatura deixaria de valer). Torna '' o el motiu. */
function pdf_desar_xml(?array $u, int $any, array $fac): string {
    require_once __DIR__ . '/efactura.php';
    if (!$u || ($u['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$u['tmp_name'])) return t('No s\'ha pogut pujar el fitxer.');
    if ((int)$u['size'] > EFAC_MAX) return t('El fitxer és massa gran (màxim 10 MB).');
    try { efac_llegir((string)file_get_contents((string)$u['tmp_name'])); } catch (RuntimeException $e) { return t($e->getMessage()); }
    try { pdf_guardar($any, pdf_nom_xml($fac), (string)$u['tmp_name']); } catch (Throwable $e) { error_log('erpweb xml desar: ' . $e->getMessage()); return t('No s\'ha pogut desar la factura electrònica al servidor.'); }
    return '';
}
const PDF_EXT_IMG = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
/** Els noms + els mateixos amb extensió de foto (el document pot ser un PDF o una foto). */
function pdf_amb_fotos(array $noms): array {
    $r = $noms;
    foreach ($noms as $n) { $b = preg_replace('/\.pdf$/i', '', $n); foreach (array_keys(PDF_EXT_IMG) as $e) $r[] = $b . '.' . strtoupper($e); }
    return $r;
}
/** Desa a la base un fitxer pujat ($_FILES[...]) com a document: PDF o foto (JPG, PNG, WEBP), fins a 25 MB. Si ja n'hi ha un a la base,
 *  el canvia (o el deixa, si $substituir és fals). Torna '' si ha anat bé o el motiu. */
function pdf_desar_pujat(?array $u, int $any, string $nomPdf, bool $substituir = true): string {
    if (!$u || ($u['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$u['tmp_name'])) return t('No s\'ha pogut pujar el fitxer.');
    if ((int)$u['size'] > 25 * 1024 * 1024) return t('El fitxer és massa gran (màxim 25 MB).');
    $cap = (string)file_get_contents((string)$u['tmp_name'], false, null, 0, 5);
    if ($cap === '%PDF-') $ext = 'PDF';
    else { $m = @getimagesize((string)$u['tmp_name'])['mime'] ?? ''; $ext = strtoupper((string)array_search($m, PDF_EXT_IMG, true)); if ($ext === '') return t('El fitxer no és un PDF ni una foto (JPG, PNG).'); }
    try {
        if (!$substituir && ($f = pdf_fila($any, $nomPdf)) && !(int)$f['tret']) return '';
        pdf_guardar($any, preg_replace('/\.pdf$/i', '', $nomPdf) . '.' . $ext, (string)$u['tmp_name']);
    } catch (Throwable $e) { error_log('erpweb pdf desar: ' . $e->getMessage()); return t('No s\'ha pogut desar el PDF al servidor.'); }
    return '';
}

// ---- 2.83 (25/11/2026, l'usuari): «Llegir PDF / amb IA» aprèn quin article és cada concepte de la factura de cada proveïdor ----
// clau = text del concepte al PDF, normalitzat (sense números ni dates: «CUOTA MENSUAL IONOS VPS LINUX XL»); art i des = els que s'hi han posat en desar.
function pdf_apres_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS pdf_apres (prov INT NOT NULL, clau VARCHAR(80) NOT NULL, art INT NOT NULL, num INT NULL, des VARCHAR(35) NULL, fec DATETIME NULL, PRIMARY KEY (prov, clau))');
}
/** Desa el que s'ha après de les línies d'una factura rebuda: [[clau, art, fila, des], ...]. Mai fa fallar el desat de la factura. */
function pdf_apres_desar(int $prov, array $linies): void {
    try {
        pdf_apres_taula();
        foreach ($linies as [$clau, $art, $num, $des]) {
            $clau = mb_substr(trim(preg_replace('/\s+/', ' ', (string)$clau)), 0, 80);
            if ($clau === '' || (int)$art <= 0) continue;
            ex('INSERT INTO pdf_apres (prov, clau, art, num, des, fec) VALUES (?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE art = VALUES(art), num = VALUES(num), des = VALUES(des), fec = NOW()',
               [$prov, $clau, (int)$art, $num ? (int)$num : null, mb_substr((string)$des, 0, 35)]);
        }
    } catch (Throwable $e) { error_log('erpweb pdf_apres: ' . $e->getMessage()); }
}
