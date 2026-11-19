<?php
// Tornar a entrar l'Excel d'articles modificat (el que fa art_excel.php). Tres passos:
//   1) es puja el .xlsx (o .csv) i es llegeix: fila 1 = noms dels camps, columna art_cod = article;
//   2) es mostren NOMÉS els canvis (abans → després) i els errors, sense gravar res;
//   3) "Gravar canvis": s'apliquen en una transacció i es guarda cada valor antic a la taula art_canvis, per poder-ho desfer.
// Només es tenen en compte els camps de CAMPS_ART (els que es poden modificar a la fitxa); els vermells s'ignoren.
// No es donen d'alta articles nous: un codi que no existeix és un error.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/articles_camps.php';
require_login();
art_memo_columna();

function ai_taula(): void {
    ex('CREATE TABLE IF NOT EXISTS art_canvis (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, lot VARCHAR(20) NOT NULL, data DATETIME NOT NULL, usuari VARCHAR(40) NULL, fitxer VARCHAR(120) NULL,
        art_cod INT NOT NULL, camp VARCHAR(20) NOT NULL, abans TEXT NULL, despres TEXT NULL, desfet TINYINT(1) NOT NULL DEFAULT 0, KEY (lot)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
}
/** Valor de la base de dades en forma canònica (string o null) per comparar-lo amb el del fitxer. */
function ai_db(array $def, $v): ?string {
    switch ($def[0]) {
        case 'b': return !empty($v) ? '1' : '0';
        case 's': return strtoupper(trim((string)$v)) === 'S' ? 'S' : 'N';
        case 'n': case 'k': return ($v === null || trim((string)$v) === '') ? null : (string)(int)$v;
        case 'm': return ($v === null || trim((string)$v) === '' || !is_numeric($v)) ? null : ai_dec((float)$v);
        case 'd': return ($v === null || (string)$v === '' || str_starts_with((string)$v, '0000')) ? null : substr((string)$v, 0, 10);
        default: $v = trim((string)$v); return $v === '' ? null : $v;
    }
}
function ai_dec(float $f): string { $s = rtrim(rtrim(number_format(round($f, 4), 4, '.', ''), '0'), '.'); return $s === '-0' ? '0' : $s; }
/** Valor del fitxer en forma canònica. Llança RuntimeException amb el motiu si no és vàlid. */
function ai_fitxer(array $def, string $v): ?string {
    $v = trim(str_replace("\xc2\xa0", ' ', $v));
    $si = ['1', 'S', 'SI', 'SÍ', 'X', 'TRUE', 'VERDADERO', 'VERDADER', 'CERT', 'V', 'Y', 'YES'];
    $no = ['', '0', 'N', 'NO', 'FALSE', 'FALSO', 'FALS', 'F'];
    switch ($def[0]) {
        case 'b': case 's':
            $u = mb_strtoupper($v);
            if (in_array($u, $si, true)) return $def[0] === 'b' ? '1' : 'S';
            if (in_array($u, $no, true)) return $def[0] === 'b' ? '0' : 'N';
            throw new RuntimeException(t('ha de ser 1 o 0 (S o N)'));
        case 'n': case 'k':
            if ($v === '') return null;
            if ($def[0] === 'k' && preg_match('/^(-?\d+)\s*-\s/u', $v . ' ', $m)) $v = $m[1];   // triat de la llista de l'Excel: "codi - nom"
            $f = ai_num($v); if ($f === null || abs($f - round($f)) > 0.0001 || abs($f) > 999999999) throw new RuntimeException(t('ha de ser un número enter'));
            return (string)(int)round($f);
        case 'm':
            if ($v === '') return null;
            $f = ai_num($v); if ($f === null) throw new RuntimeException(t('ha de ser un número'));
            return ai_dec($f);
        case 'd':
            if ($v === '') return null;
            if (preg_match('/^\d+(\.\d+)?$/', $v) && (float)$v > 0 && (float)$v < 200000) return gmdate('Y-m-d', (int)round(((float)$v - 25569) * 86400));   // data d'Excel (número de sèrie)
            if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $v, $m)) [$a, $me, $d] = [(int)$m[1], (int)$m[2], (int)$m[3]];
            elseif (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{2}|\d{4})$#', $v, $m)) [$d, $me, $a] = [(int)$m[1], (int)$m[2], (int)$m[3] < 100 ? 2000 + (int)$m[3] : (int)$m[3]];
            else throw new RuntimeException(t('ha de ser una data (dd/mm/aaaa)'));
            if (!checkdate($me, $d, $a)) throw new RuntimeException(t('data no vàlida'));
            return sprintf('%04d-%02d-%02d', $a, $me, $d);
        case 't':
            if ($v === '') return null;
            if (mb_strlen($v) > (int)($def[1] ?? 255)) throw new RuntimeException(t('massa llarg: com a màxim') . ' ' . (int)$def[1] . ' ' . t('lletres'));
            return $v;
        default: return $v === '' ? null : $v;
    }
}
/** Número escrit amb coma o punt decimal (i punts de milers). */
function ai_num(string $v): ?float {
    $v = str_replace([' ', '€'], '', $v);
    if (str_contains($v, ',') && str_contains($v, '.')) $v = strrpos($v, ',') > strrpos($v, '.') ? str_replace(',', '.', str_replace('.', '', $v)) : str_replace(',', '', $v);
    else $v = str_replace(',', '.', $v);
    return is_numeric($v) ? (float)$v : null;
}
/** Files d'un .xlsx (primer full): llista de [índex columna => text]. */
function ai_xlsx(string $fitxer): array {
    $z = new ZipArchive(); if ($z->open($fitxer) !== true) throw new RuntimeException(t('No és un fitxer Excel (.xlsx) vàlid.'));
    $nsR = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $wb = @simplexml_load_string((string)$z->getFromName('xl/workbook.xml')); if (!$wb) throw new RuntimeException(t('No és un fitxer Excel (.xlsx) vàlid.'));
    $rid = (string)($wb->sheets->sheet[0]->attributes($nsR)['id'] ?? '');
    $cami = 'xl/worksheets/sheet1.xml';
    $rels = @simplexml_load_string((string)$z->getFromName('xl/_rels/workbook.xml.rels'));
    if ($rels && $rid !== '') foreach ($rels->Relationship as $r) if ((string)$r['Id'] === $rid) { $t = (string)$r['Target']; $cami = str_starts_with($t, '/') ? ltrim($t, '/') : 'xl/' . $t; }
    $ss = [];
    if (($x = $z->getFromName('xl/sharedStrings.xml')) !== false && ($sx = @simplexml_load_string($x))) {
        foreach ($sx->si as $si) { $txt = (string)$si->t; if ($txt === '' && isset($si->r)) foreach ($si->r as $r) $txt .= (string)$r->t; $ss[] = $txt; }
    }
    $sh = @simplexml_load_string((string)$z->getFromName($cami)); $z->close();
    if (!$sh) throw new RuntimeException(t('No es pot llegir el full de l\'Excel.'));
    $files = [];
    foreach ($sh->sheetData->row as $row) {
        $f = []; $seg = 0;
        foreach ($row->c as $c) {
            $ref = (string)$c['r']; $col = $seg;
            if (preg_match('/^([A-Z]+)/', $ref, $m)) { $col = 0; foreach (str_split($m[1]) as $l) $col = $col * 26 + (ord($l) - 64); $col--; }
            $tp = (string)$c['t'];
            if ($tp === 's') $v = $ss[(int)$c->v] ?? '';
            elseif ($tp === 'inlineStr') { $v = (string)$c->is->t; if ($v === '' && isset($c->is->r)) foreach ($c->is->r as $r) $v .= (string)$r->t; }
            else $v = (string)$c->v;
            $f[$col] = $v; $seg = $col + 1;
        }
        $files[] = $f;
    }
    return $files;
}
/** Files d'un .csv (separador ; o , o tabulador; UTF-8 o Windows-1252). */
function ai_csv(string $fitxer): array {
    $txt = (string)file_get_contents($fitxer);
    if (str_starts_with($txt, "\xEF\xBB\xBF")) $txt = substr($txt, 3);
    if (!mb_check_encoding($txt, 'UTF-8')) $txt = mb_convert_encoding($txt, 'UTF-8', 'Windows-1252');
    $l1 = strtok($txt, "\n"); $sep = ';'; foreach ([';', "\t", ','] as $s) if (substr_count((string)$l1, $s) > substr_count((string)$l1, $sep)) $sep = $s;
    $h = fopen('php://temp', 'r+'); fwrite($h, $txt); rewind($h); $files = [];
    while (($r = fgetcsv($h, 0, $sep, '"', '')) !== false) $files[] = $r;
    fclose($h); return $files;
}
/** Usuari per al registre de canvis. */
function ai_usuari(): string { return mb_substr((string)($_SESSION['treb_nom'] ?? $_SESSION['treb'] ?? $_SESSION['usuari'] ?? ''), 0, 40); }

$msg = ''; $err = ''; $vista = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $acc = (string)($_POST['acc'] ?? '');
    try {
        if ($acc === 'llegir') {
            // ---- 1 i 2: llegir el fitxer i calcular els canvis ----
            $u = $_FILES['f'] ?? null;
            if (!$u || ($u['error'] ?? 1) !== UPLOAD_ERR_OK) throw new RuntimeException(t('No s\'ha pogut pujar el fitxer.'));
            if ($u['size'] > 15 * 1024 * 1024) throw new RuntimeException(t('El fitxer és massa gran.'));
            $nom = mb_substr(basename(str_replace('\\', '/', (string)$u['name'])), 0, 120);
            $ext = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
            if ($ext === 'xlsx') { if (!class_exists('ZipArchive')) throw new RuntimeException(t('El servidor no pot llegir fitxers Excel: desa\'l com a CSV.')); $files = ai_xlsx($u['tmp_name']); }
            elseif (in_array($ext, ['csv', 'txt'], true)) $files = ai_csv($u['tmp_name']);
            else throw new RuntimeException(t('Ha de ser un fitxer .xlsx o .csv.'));
            // Capçalera: la primera fila que té art_cod
            $cap = null; $ic = null;
            foreach ($files as $n => $f) { foreach ($f as $i => $v) if (strtolower(trim((string)$v)) === 'art_cod') { $cap = $n; $ic = $i; break 2; } }
            if ($cap === null) throw new RuntimeException(t('No trobo la columna art_cod a la fila de títols: no s\'ha de canviar la fila 1 de l\'Excel.'));
            $colCamp = []; $ignorades = []; $desconegudes = [];
            $totes = []; foreach (q('SHOW COLUMNS FROM articles') as $c) $totes[$c['Field']] = true;
            foreach ($files[$cap] as $i => $v) {
                $c = strtolower(trim((string)$v)); if ($c === '' || $c === 'art_cod') continue;
                if (isset(CAMPS_ART[$c])) $colCamp[$i] = $c; elseif (isset($totes[$c])) $ignorades[] = $c; else $desconegudes[] = (string)$v;
            }
            if (!$colCamp) throw new RuntimeException(t('El fitxer no té cap columna que es pugui modificar.'));
            $db = []; foreach (q('SELECT art_cod, `' . implode('`, `', array_values(array_unique($colCamp))) . '` FROM articles') as $r) $db[(int)$r['art_cod']] = $r;
            // Camps que són el codi d'una altra taula (els desplegables de la fitxa): el codi nou ha d'existir; si no, error i es queda l'antic
            $taules = ART_TAULES;
            $valids = [];
            foreach ($taules as $c => [$tb]) if (in_array($c, $colCamp, true)) {
                try { $valids[$c] = []; foreach (q("SELECT g_cod FROM `$tb`") as $x) $valids[$c][(string)(int)$x['g_cod']] = true; }
                catch (Throwable $e) { unset($valids[$c]); error_log("erpweb art_importar $tb: " . $e->getMessage()); }   // sense taula: no es comprova
            }
            $canvis = []; $errors = []; $vistos = []; $llegides = 0;
            foreach ($files as $n => $f) {
                if ($n <= $cap) continue;
                $codTxt = trim((string)($f[$ic] ?? ''));
                $buida = $codTxt === ''; if ($buida) { foreach ($colCamp as $i => $_) if (trim((string)($f[$i] ?? '')) !== '') { $buida = false; break; } if ($buida) continue; }
                $llegides++; $fila = $n + 1;
                $cod = ai_num($codTxt);
                if ($cod === null || $cod != (int)$cod || $cod < 1) { $errors[] = [$fila, $codTxt, 'art_cod', $codTxt, t('codi d\'article no vàlid')]; continue; }
                $cod = (int)$cod;
                if (!isset($db[$cod])) { $errors[] = [$fila, $cod, 'art_cod', $cod, t('aquest article no existeix (no se\'n donen d\'alta)')]; continue; }
                if (isset($vistos[$cod])) { $errors[] = [$fila, $cod, 'art_cod', $cod, t('article repetit (també a la fila') . ' ' . $vistos[$cod] . ')']; continue; }
                $vistos[$cod] = $fila;
                foreach ($colCamp as $i => $c) {
                    $raw = (string)($f[$i] ?? '');
                    try { $nou = ai_fitxer(CAMPS_ART[$c], $raw); } catch (RuntimeException $e) { $errors[] = [$fila, $cod, $c, $raw, $e->getMessage()]; continue; }
                    $vell = ai_db(CAMPS_ART[$c], $db[$cod][$c]);
                    if ($nou !== $vell && $nou !== null && isset($valids[$c]) && !isset($valids[$c][$nou])) {
                        $errors[] = [$fila, $cod, $c, $raw, sprintf(t('el codi %s no existeix a %s: es queda l\'antic (%s)'), $nou, t($taules[$c][1]), $vell ?? t('buit'))]; continue;
                    }
                    if ($nou !== $vell) $canvis[] = [$cod, $c, $vell, $nou];
                }
            }
            $_SESSION['art_imp'] = ['tok' => bin2hex(random_bytes(8)), 'fitxer' => $nom, 'canvis' => $canvis];
            $des = []; foreach (array_unique(array_column($canvis, 0)) as $cod) $des[$cod] = (string)($db[$cod]['art_des'] ?? (q1('SELECT art_des FROM articles WHERE art_cod = ?', [$cod])['art_des'] ?? ''));
            $vista = compact('nom', 'canvis', 'errors', 'llegides', 'ignorades', 'desconegudes', 'des');
        } elseif ($acc === 'gravar') {
            // ---- 3: gravar (comprova que cada valor encara és el d'abans) i guardar la còpia ----
            $s = $_SESSION['art_imp'] ?? null;
            if (!$s || !hash_equals((string)$s['tok'], (string)($_POST['tok'] ?? ''))) throw new RuntimeException(t('Aquests canvis ja no són vàlids: torna a pujar el fitxer.'));
            unset($_SESSION['art_imp']);
            ai_taula();
            $lot = date('YmdHis') . substr(bin2hex(random_bytes(2)), 0, 3);
            $fets = 0; $saltats = [];
            db()->beginTransaction();
            foreach ($s['canvis'] as [$cod, $c, $vell, $nou]) {
                if (!isset(CAMPS_ART[$c])) continue;
                $ara = q1("SELECT `$c` v FROM articles WHERE art_cod = ? FOR UPDATE", [$cod]);
                if (!$ara) { $saltats[] = "$cod $c"; continue; }
                if (ai_db(CAMPS_ART[$c], $ara['v']) !== $vell) { $saltats[] = "$cod $c"; continue; }   // algú l'ha canviat mentrestant
                ex("UPDATE articles SET `$c` = ? WHERE art_cod = ?", [$nou, $cod]);
                ex('INSERT INTO art_canvis (lot, data, usuari, fitxer, art_cod, camp, abans, despres) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?)', [$lot, ai_usuari(), $s['fitxer'], $cod, $c, $ara['v'] === null ? null : (string)$ara['v'], $nou]);
                $fets++;
            }
            db()->commit();
            $msg = sprintf(t('Gravats %d canvis.'), $fets) . ($saltats ? ' ' . sprintf(t('%d no s\'han gravat perquè l\'article havia canviat mentrestant:'), count($saltats)) . ' ' . implode(', ', array_slice($saltats, 0, 20)) : '');
        } elseif ($acc === 'desfer') {
            // ---- Desfer una entrada: torna el valor antic on encara hi ha el que va posar l'Excel ----
            ai_taula();
            $lot = preg_replace('/[^0-9a-f]/', '', (string)($_POST['lot'] ?? ''));
            $fets = 0; $saltats = 0;
            db()->beginTransaction();
            foreach (q('SELECT id, art_cod, camp, abans, despres FROM art_canvis WHERE lot = ? AND desfet = 0 ORDER BY id DESC', [$lot]) as $r) {
                $c = (string)$r['camp']; if (!isset(CAMPS_ART[$c])) continue;
                $ara = q1("SELECT `$c` v FROM articles WHERE art_cod = ? FOR UPDATE", [(int)$r['art_cod']]);
                if (!$ara || ai_db(CAMPS_ART[$c], $ara['v']) !== ($r['despres'] === null ? null : (string)$r['despres'])) { $saltats++; continue; }
                ex("UPDATE articles SET `$c` = ? WHERE art_cod = ?", [$r['abans'], (int)$r['art_cod']]);
                ex('UPDATE art_canvis SET desfet = 1 WHERE id = ?', [(int)$r['id']]); $fets++;
            }
            db()->commit();
            $msg = sprintf(t('Desfets %d canvis.'), $fets) . ($saltats ? ' ' . sprintf(t('%d no, perquè després s\'han tornat a modificar.'), $saltats) : '');
        }
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb art_importar: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
$lots = []; try { ai_taula(); $lots = q('SELECT lot, MIN(data) data, MAX(usuari) usuari, MAX(fitxer) fitxer, COUNT(*) n, SUM(desfet) desfets FROM art_canvis GROUP BY lot ORDER BY lot DESC LIMIT 15'); } catch (Throwable $e) { error_log('erpweb art_importar lots: ' . $e->getMessage()); }

// Pantalla General > Modificació Articles (menú, sota Llistat Articles; 19/11/2026): 1) treure l'Excel, 2) entrar-lo modificat, i les últimes entrades
$titol = 'Modificació Articles';
head($titol);
finestra($titol, 'article', [['xlsbaixar', 'Excel per modificar articles (tots, amb tots els camps)', 'href:art_excel.php'], ['xlspujar', 'Entrar Excel modificat', 'id:bpujar'], '|', ['sortir', 'Sortir', 'href:inici.php']]);
$vh = fn($v) => $v === null ? '<i class="mut">(' . h(t('buit')) . ')</i>' : h((string)$v);
?>
<div class="pujar">
<?php if ($msg): ?><p class="ok"><b><?= h($msg) ?></b></p><?php endif; ?>
<?php if ($err): ?><p class="err"><b><?= h($err) ?></b></p><?php endif; ?>
<?php if ($vista): ?>
  <h3><?= h(t('Fitxer')) ?>: <?= h($vista['nom']) ?></h3>
  <p><?= sprintf(h(t('%d articles llegits · %d canvis en %d articles · %d errors.')), $vista['llegides'], count($vista['canvis']), count($vista['des']), count($vista['errors'])) ?>
     <b><?= h(t('Encara no s\'ha gravat res.')) ?></b></p>
  <?php if ($vista['ignorades']): ?><p class="mut"><?= h(t('Columnes en vermell que no es tenen en compte:')) ?> <?= h(implode(', ', $vista['ignorades'])) ?></p><?php endif; ?>
  <?php if ($vista['desconegudes']): ?><p class="err"><?= h(t('Columnes que no són camps d\'articles (no es tenen en compte):')) ?> <?= h(implode(', ', $vista['desconegudes'])) ?></p><?php endif; ?>
  <?php if ($vista['errors']): ?>
  <h3 class="err"><?= h(t('Errors (aquests valors no es gravaran)')) ?></h3>
  <div class="rej"><table><thead><tr><th class="n"><?= h(t('Fila')) ?></th><th class="n"><?= h(t('Article')) ?></th><th><?= h(t('Camp')) ?></th><th><?= h(t('Valor')) ?></th><th><?= h(t('Motiu')) ?></th></tr></thead><tbody>
  <?php foreach (array_slice($vista['errors'], 0, 500) as [$fl, $cod, $c, $v, $mot]): ?><tr class="err"><td class="n"><?= (int)$fl ?></td><td class="n"><?= h((string)$cod) ?></td><td><?= h($c) ?></td><td><?= h((string)$v) ?></td><td><?= h($mot) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
  <?php if ($vista['canvis']): ?>
  <h3><?= h(t('Canvis')) ?></h3>
  <div class="rej"><table><thead><tr><th class="n"><?= h(t('Article')) ?></th><th><?= h(t('Descripció')) ?></th><th><?= h(t('Camp')) ?></th><th><?= h(t('Abans')) ?></th><th><?= h(t('Després')) ?></th></tr></thead><tbody>
  <?php foreach (array_slice($vista['canvis'], 0, 3000) as [$cod, $c, $vell, $nou]): ?><tr><td class="n"><?= (int)$cod ?></td><td><?= h($vista['des'][$cod] ?? '') ?></td><td><?= h($c) ?></td><td><?= $vh($vell) ?></td><td><b><?= $vh($nou) ?></b></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php if (count($vista['canvis']) > 3000): ?><p class="mut"><?= sprintf(h(t('Només es mostren els 3000 primers; es gravaran tots (%d).')), count($vista['canvis'])) ?></p><?php endif; ?>
  <form method="post" class="fila">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="gravar"><input type="hidden" name="tok" value="<?= h($_SESSION['art_imp']['tok']) ?>">
    <button class="btn"><?= h(sprintf(t('Gravar els %d canvis'), count($vista['canvis']))) ?></button>
    <a class="btn sec" href="art_importar.php"><?= h(t('No gravar')) ?></a>
  </form>
  <?php else: ?><p><b><?= h(t('No hi ha cap canvi per gravar.')) ?></b></p><?php endif; ?>
<?php else: ?>
  <div class="modart">
   <fieldset class="caixeta"><legend>1. <?= h(t('Treure l\'Excel')) ?></legend>
    <p><?= h(t('Tots els articles amb tots els camps (sense filtres). En vermell, els que no es poden modificar. No canviïs la fila 1 ni la columna art_cod.')) ?></p>
    <p><a class="btn" href="art_excel.php">📊 <?= h(t('Excel per modificar')) ?></a></p>
    <p class="mut"><?= h(t('El fitxer es desa a la carpeta de Baixades (Descargas) del navegador.')) ?></p>
   </fieldset>
   <fieldset class="caixeta"><legend>2. <?= h(t('Entrar l\'Excel modificat')) ?></legend>
    <p><?= h(t('Tria el fitxer un cop modificat. Abans de gravar es mostraran els canvis.')) ?></p>
    <form method="post" enctype="multipart/form-data" class="fila">
     <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="llegir">
     <input type="file" name="f" id="fpujar" accept=".xlsx,.csv" required>
     <button class="btn">⬆ <?= h(t('Llegir el fitxer')) ?></button>
    </form>
   </fieldset>
  </div>
<?php endif; ?>
  <h3><?= h(t('Últimes entrades')) ?></h3>
  <?php if (!$lots): ?><p class="mut"><?= h(t('Encara no se n\'ha fet cap.')) ?></p><?php else: ?>
  <div class="rej"><table><thead><tr><th><?= h(t('Data')) ?></th><th><?= h(t('Usuari')) ?></th><th><?= h(t('Fitxer')) ?></th><th class="n"><?= h(t('Canvis')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($lots as $l): ?><tr><td><?= h(date('d/m/Y H:i', strtotime((string)$l['data']))) ?></td><td><?= h((string)$l['usuari']) ?></td><td><?= h((string)$l['fitxer']) ?></td><td class="n"><?= (int)$l['n'] ?></td>
    <td><?php if ((int)$l['desfets'] < (int)$l['n']): ?><form method="post" onsubmit="return confirm('<?= h(t('Desfer aquests canvis i tornar als valors d\'abans?')) ?>')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="desfer"><input type="hidden" name="lot" value="<?= h((string)$l['lot']) ?>"><button class="btn sec"><?= h(t('Desfer')) ?></button></form><?php else: ?><span class="mut"><?= h(t('desfet')) ?></span><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</div>
<script>(function () { var b = document.getElementById('bpujar'); if (b) b.addEventListener('click', function () { var f = document.getElementById('fpujar'); if (f) f.click(); else location.href = 'art_importar.php'; }); })();</script>
<?php finestra_fi(); foot();
