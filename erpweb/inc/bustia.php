<?php
// 2.647 (11/12/2026, l'usuari: «un directorio donde dejamos los PDF que nos llegan por e-mail, escaneados o con una foto; al entrar en albaranes de
// compra los vas entrando; lo que no exista, en rojo, y un botón rojo para decir a qué artículo pertenece y hacer la línea del proveedor»):
//   · CARPETA DE DOCUMENTS DE COMPRA (bustia_compra.php): es pugen els PDF i les fotos (un o molts de cop). Queden a la BASE DE DADES
//     (doc_pdf, any 0, nom BUSTIA<id>), com els documents de les factures (2.519), i a la taula compra_bustia (estat 0 = per entrar).
//   · «Entrar com a albarà / factura» obre un document nou de compra amb el fitxer: es llegeix gratis (PDF amb text) o amb la IA. En desar-lo, el
//     fitxer queda com a Document (PDF o foto) d'aquell albarà o factura, i a la carpeta queda marcat «entrat» amb el document on ha anat.
//   · ARTICLES PENDENTS (compra_pendents.php, botó vermell): les línies llegides del document que no tenen article nostre es desen sense article i
//     queden a compra_pendent. Allà es diu quin article és: es fa (o es completa) la fila del proveïdor amb el seu codi i la línia queda amb l'article.
declare(strict_types=1);

function bustia_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS compra_bustia (id INT NOT NULL AUTO_INCREMENT, nom VARCHAR(140) NOT NULL, mida INT NOT NULL DEFAULT 0, creat DATETIME NULL, usuari VARCHAR(40) NULL,
        estat TINYINT NOT NULL DEFAULT 0, tipus VARCHAR(3) NULL, `any` INT NULL, clau VARCHAR(20) NULL, entrat DATETIME NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    ex('CREATE TABLE IF NOT EXISTS compra_pendent (id INT NOT NULL AUTO_INCREMENT, tipus VARCHAR(3) NOT NULL, `any` INT NOT NULL, clau VARCHAR(20) NOT NULL, lin_num INT NOT NULL,
        prov INT NOT NULL, ref VARCHAR(20) NULL, des VARCHAR(80) NULL, pdfk VARCHAR(80) NULL, creat DATETIME NULL, PRIMARY KEY (id), KEY doc (tipus, `any`, clau)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
/** Nom del fitxer a doc_pdf (any 0). */
function bustia_nom(int $id, string $ext = 'PDF'): string { return 'BUSTIA' . $id . '.' . $ext; }

/** Afegeix a la carpeta un fitxer pujat ($_FILES[...] d'un sol fitxer). Torna '' o el motiu. */
function bustia_afegir(string $tmp, string $nomOrig, int $mida): string {
    require_once __DIR__ . '/pdf.php';
    bustia_taules();
    if (!is_uploaded_file($tmp)) return t('No s\'ha pogut pujar el fitxer.');
    if ($mida > 25 * 1024 * 1024) return t('El fitxer és massa gran (màxim 25 MB).');
    $cap = (string)file_get_contents($tmp, false, null, 0, 5);
    if ($cap === '%PDF-') $ext = 'PDF';
    else { $m = @getimagesize($tmp)['mime'] ?? ''; $ext = strtoupper((string)array_search($m, PDF_EXT_IMG, true)); if ($ext === '') return t('El fitxer no és un PDF ni una foto (JPG, PNG).'); }
    $nom = mb_substr(trim((string)preg_replace('/[\x00-\x1f\/\\\\]+/u', ' ', $nomOrig)), 0, 140) ?: ('document.' . strtolower($ext));
    // el mateix fitxer dues vegades (p. ex. arrossegat dos cops) no s'hi posa repetit
    $sha = (string)hash_file('sha256', $tmp);
    foreach (q('SELECT id FROM compra_bustia WHERE estat = 0 AND mida = ?', [$mida]) as $r) {
        $f = pdf_buscar(0, pdf_amb_fotos([bustia_nom((int)$r['id'])])); if (!$f || !isset($f['id'])) continue;
        if ((string)(q1('SELECT sha FROM doc_pdf WHERE id = ?', [$f['id']])['sha'] ?? '') === $sha) return t('Ja és a la carpeta') . ': ' . $nom;
    }
    ex('INSERT INTO compra_bustia (nom, mida, creat, usuari, estat) VALUES (?, ?, NOW(), ?, 0)', [$nom, $mida, mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40) ?: null]);
    $id = (int)(q1('SELECT MAX(id) m FROM compra_bustia WHERE nom = ? AND mida = ?', [$nom, $mida])['m'] ?? 0);
    try { pdf_guardar(0, bustia_nom($id, $ext), $tmp); }
    catch (Throwable $e) { ex('DELETE FROM compra_bustia WHERE id = ?', [$id]); error_log('erpweb bustia: ' . $e->getMessage()); return t('No s\'ha pogut desar el PDF al servidor.'); }
    return '';
}
/** El fitxer d'un document de la carpeta (per a pdf_enviar) amb el seu tipus, o null. */
function bustia_fitxer(int $id): ?array {
    require_once __DIR__ . '/pdf.php';
    $d = pdf_buscar(0, pdf_amb_fotos([bustia_nom($id)])); if (!$d) return null;
    $ext = strtolower(pathinfo((string)$d['nom'], PATHINFO_EXTENSION));
    $d['mime'] = $ext === 'pdf' ? 'application/pdf' : (PDF_EXT_IMG[$ext] ?? 'application/octet-stream');
    return $d;
}
/** Documents per entrar (els més antics primer). */
function bustia_per_entrar(): array { bustia_taules(); return q('SELECT * FROM compra_bustia WHERE estat = 0 ORDER BY id'); }
function bustia_n(): int { try { bustia_taules(); return (int)(q1('SELECT COUNT(*) n FROM compra_bustia WHERE estat = 0')['n'] ?? 0); } catch (Throwable $e) { return 0; } }
/** El document ja s'ha entrat com a albarà o factura: queda marcat i el fitxer de la carpeta es treu (ja és el document de l'albarà o la factura). */
function bustia_entrat(int $id, string $tipus, int $any, string $clau): void {
    require_once __DIR__ . '/pdf.php';
    bustia_taules();
    if (!q1('SELECT 1 x FROM compra_bustia WHERE id = ? AND estat = 0', [$id])) return;
    ex('UPDATE compra_bustia SET estat = 1, tipus = ?, `any` = ?, clau = ?, entrat = NOW() WHERE id = ?', [$tipus, $any, $clau, $id]);
    bustia_esborrar_fitxer($id);
}
/** Treu el fitxer de la base (sense marca: el de la carpeta no existeix enlloc més). */
function bustia_esborrar_fitxer(int $id): void {
    require_once __DIR__ . '/pdf.php';
    pdf_taules();
    foreach (pdf_amb_fotos([bustia_nom($id)]) as $n) {
        $f = pdf_fila(0, $n); if (!$f) continue;
        ex('DELETE FROM doc_pdf_tros WHERE id = ?', [(int)$f['id']]); ex('DELETE FROM doc_pdf WHERE id = ?', [(int)$f['id']]);
    }
}

// ---- ARTICLES PENDENTS ----
/** En desar un albarà o una factura de compra: les línies sense article que vénen d'un document llegit (codi o concepte del proveïdor) queden pendents. */
function pendent_desar(string $tipus, int $any, string $clau, int $prov, array $ls): void {
    bustia_taules();
    ex('DELETE FROM compra_pendent WHERE tipus = ? AND `any` = ? AND clau = ?', [$tipus, $any, $clau]);
    foreach ($ls as $l) {
        if (!empty($l['art']) || (($l['pdfk'] ?? '') === '' && ($l['pdfref'] ?? '') === '')) continue;
        ex('INSERT INTO compra_pendent (tipus, `any`, clau, lin_num, prov, ref, des, pdfk, creat) VALUES (?,?,?,?,?,?,?,?,NOW())',
           [$tipus, $any, $clau, (int)$l['num'], $prov, mb_substr((string)($l['pdfref'] ?? ''), 0, 20) ?: null, mb_substr((string)($l['pdes'] ?? $l['des'] ?? ''), 0, 80) ?: null, mb_substr((string)($l['pdfk'] ?? ''), 0, 80) ?: null]);
    }
}
/** Les línies pendents d'un document: [lin_num => fila]. */
function pendent_doc(string $tipus, int $any, string $clau): array {
    try { bustia_taules(); $r = []; foreach (q('SELECT * FROM compra_pendent WHERE tipus = ? AND `any` = ? AND clau = ?', [$tipus, $any, $clau]) as $f) $r[(int)$f['lin_num']] = $f; return $r; }
    catch (Throwable $e) { return []; }
}
function pendent_n(): int { try { bustia_taules(); return (int)(q1('SELECT COUNT(*) n FROM compra_pendent')['n'] ?? 0); } catch (Throwable $e) { return 0; } }
