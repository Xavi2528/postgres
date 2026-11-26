<?php
// Utilitats › EXTRACTE BANCARI → DIARI (2.145, 26/11/2026). L'usuari: «per fer el mateix en aquesta empresa, es podria fer una entrada
// al diari a Utilitats i obrir la carpeta per poder passar-los». Com es va fer a mà amb FACWIN (empresa 10, extractes BBVA de 2026):
//   1) Es tria la subcompta del banc (572...) i s'obren els PDF de l'extracte (BBVA, tal com es baixen: també els que venen embolicats
//      en MIME «summary--context_.data_...pdf»). El navegador llegeix el text amb pdf.js (com «Llegir PDF de la factura») i treu els
//      moviments (data, concepte, detall, import, saldo); es comprova que el saldo de cada línia quadri.
//   2) El servidor CREUA cada moviment amb els apunts del banc al diari (mateix import; mateixa data, o fins a 10 / 45 dies).
//   3) Per als que FALTEN proposa la contrapartida i la descripció APRESES: de la taula banc_regles (el que s'ha passat abans amb
//      aquesta pantalla) o dels assentaments del diari que ja quadren amb un moviment del mateix proveïdor/concepte (detall sense números).
//      Els càrrecs ANUL·LATS (càrrec + «ANUL·LACIÓ» del mateix rebut) no es passen.
//   4) «Passar al diari»: un assentament per moviment, sèrie A, número següent: banc ↔ contrapartida (com fa l'usuari). Només l'exercici
//      actual. No toca SALDOS (els llistats calculen del diari; Utilitats d'apunts › Recalcular).
require __DIR__ . '/inc/app.php';
$api = isset($_GET['f']);
require_login($api);

/** Taula de regles apreses (clau = banc + patró del detall). */
function bnc_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS banc_regles (banc VARCHAR(12) NOT NULL, patro VARCHAR(80) NOT NULL, cta VARCHAR(12) NOT NULL, des VARCHAR(30) NULL,
        n INT NOT NULL DEFAULT 1, ult DATETIME NULL, PRIMARY KEY (banc, patro)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}
/** Patró d'un moviment: el detall sense números, signes ni formes jurídiques (ESTABANELL IMPULSA, S.A. → ESTABANELL IMPULSA); si queda buit, el concepte. */
function bnc_patro(string $con, string $det): string {
    $f = function (string $s): string {
        $s = mb_strtoupper(trim($s));
        $s = strtr($s, ['À' => 'A', 'Á' => 'A', 'È' => 'E', 'É' => 'E', 'Í' => 'I', 'Ï' => 'I', 'Ò' => 'O', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ç' => 'C', 'Ñ' => 'N', '·' => '']);
        $s = preg_replace('/[^A-Z0-9 ]+/', ' ', $s);
        $w = array_filter(preg_split('/\s+/', $s), fn($x) => $x !== '' && !preg_match('/\d/', $x) && strlen($x) > 1 && !in_array($x, ['SA', 'SAU', 'SL', 'SLU', 'SLP', 'CPVR', 'NRC'], true));
        return trim(implode(' ', array_slice(array_values($w), 0, 6)));
    };
    $p = $f($det); if (strlen($p) < 3) $p = $f($con) . ($p !== '' ? ' ' . $p : '');
    return mb_substr($p, 0, 80);
}
function bnc_float($v): float { return round((float)$v, 2); }

if ($api) {
    try {
        csrf_check();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $any = any_actual(); $banc = preg_replace('/\D/', '', (string)($in['banc'] ?? ''));
        if ($banc === '' || !q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $banc])) json_out(['error' => t('Tria la subcompta del banc.')]);
        bnc_taula();

        // ---------------- CREUAR ----------------
        if ($_GET['f'] === 'creuar') {
            $movs = []; $fora = 0;
            foreach ((array)($in['movs'] ?? []) as $i => $m) {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($m['fec'] ?? ''))) continue;
                if ((int)substr($m['fec'], 0, 4) !== $any) { $fora++; continue; }   // només l'exercici en què es treballa
                $movs[] = ['i' => $i, 'fec' => $m['fec'], 'imp' => bnc_float($m['imp'] ?? 0), 'con' => mb_substr((string)($m['con'] ?? ''), 0, 80), 'det' => mb_substr((string)($m['det'] ?? ''), 0, 120)];
            }
            if (!$movs) json_out(['error' => $fora ? sprintf(t('Cap moviment és de l\'exercici %d.'), $any) : t('No s\'ha trobat cap moviment.')]);
            $f1 = min(array_column($movs, 'fec')); $f2 = max(array_column($movs, 'fec'));
            // apunts del banc al diari (sense l'obertura)
            $ap = [];
            foreach (q("SELECT lin_clave k, lin_doc doc, lin_fec fec, ROUND(COALESCE(lin_deb, 0) - COALESCE(lin_hab, 0), 2) imp, lin_des des FROM diario
                        WHERE `any` = ? AND lin_cta = ? AND lin_fec BETWEEN DATE_SUB(?, INTERVAL 45 DAY) AND DATE_ADD(?, INTERVAL 45 DAY) ORDER BY lin_fec, lin_doc", [$any, $banc, $f1, $f2]) as $a) {
                if (preg_match('/(?i)inicial|apertura|obertura|asiento de apertura/', (string)$a['des'])) continue;
                $a['usat'] = false; $ap[] = $a;
            }
            $dies = fn($a, $b) => abs((strtotime($a) - strtotime($b)) / 86400);
            foreach ([0, 10, 45] as $marge) foreach ($movs as &$m) {
                if (isset($m['k'])) continue;
                $best = null;
                foreach ($ap as $j => $a) if (!$a['usat'] && abs((float)$a['imp'] - $m['imp']) < 0.005 && $dies($a['fec'], $m['fec']) <= $marge && ($best === null || $dies($a['fec'], $m['fec']) < $dies($ap[$best]['fec'], $m['fec']))) $best = $j;
                if ($best !== null) { $ap[$best]['usat'] = true; $m['k'] = $ap[$best]['k']; $m['doc'] = (int)$ap[$best]['doc']; $m['dfec'] = $ap[$best]['fec']; }
            }
            unset($m);
            // anul·lacions: càrrec + «ANUL·LACIÓ» del mateix rebut (mateixa referència N ..., import contrari), sense apunt cap dels dos
            foreach ($movs as $a => &$m) {
                if (isset($m['k']) || !preg_match('/ANUL/u', mb_strtoupper($m['con']))) continue;
                $ref = preg_match('/\b(\d{10,})\b/', $m['det'], $x) ? $x[1] : '';
                foreach ($movs as $b => &$o) if ($b !== $a && !isset($o['k']) && empty($o['anul']) && round($o['imp'] + $m['imp'], 2) == 0.0 && ($ref === '' || str_contains($o['det'], $ref))) { $o['anul'] = 1; $m['anul'] = 1; break; }
                unset($o);
            }
            unset($m);
            // el que s'ha après: 1) banc_regles; 2) assentaments del diari que quadren amb un moviment (només banc + UNA contrapartida)
            $regles = [];
            foreach (q('SELECT patro, cta, des FROM banc_regles WHERE banc = ? ORDER BY ult', [$banc]) as $r) $regles[$r['patro']] = ['cta' => $r['cta'], 'des' => $r['des'], 'font' => 'R'];
            $apres = [];
            foreach ($movs as $m) {
                if (empty($m['k'])) continue;
                $ls = q('SELECT lin_cta, lin_des FROM diario WHERE `any` = ? AND lin_clave = ? AND lin_cta <> ?', [$any, $m['k'], $banc]);
                if (count($ls) !== 1) continue;
                $bd = q1('SELECT lin_des FROM diario WHERE `any` = ? AND lin_clave = ? AND lin_cta = ? LIMIT 1', [$any, $m['k'], $banc]);
                $apres[bnc_patro($m['con'], $m['det'])] = ['cta' => (string)$ls[0]['lin_cta'], 'des' => trim((string)($bd['lin_des'] ?? $ls[0]['lin_des'])), 'font' => 'D'];
            }
            $noms = []; foreach (q('SELECT g_cod, g_des FROM subcta WHERE `any` = ?', [$any]) as $s) $noms[(string)$s['g_cod']] = (string)$s['g_des'];
            $proposa = function (array $m) use ($regles, $apres): ?array {
                $p = bnc_patro($m['con'], $m['det']);
                if (isset($regles[$p])) return $regles[$p];
                if (isset($apres[$p])) return $apres[$p];
                // el mateix proveïdor amb una forma una mica diferent (S.A. / S.A.U.): les dues primeres paraules
                $p2 = implode(' ', array_slice(explode(' ', $p), 0, 2));
                if (strlen($p2) >= 4) foreach ([$regles, $apres] as $font) foreach ($font as $k => $v) if (str_starts_with($k, $p2)) return $v;
                return null;
            };
            $files = [];
            foreach ($movs as $m) {
                $r = ['i' => $m['i'], 'fec' => $m['fec'], 'imp' => $m['imp'], 'con' => $m['con'], 'det' => $m['det']];
                if (!empty($m['k'])) { $r['estat'] = 'ok'; $r['doc'] = $m['doc']; $r['dfec'] = $m['dfec']; }
                elseif (!empty($m['anul'])) $r['estat'] = 'anul';
                else {
                    $r['estat'] = 'falta';
                    if ($pr = $proposa($m)) { $r['cta'] = $pr['cta']; $r['des'] = $pr['des']; $r['font'] = $pr['font']; $r['nom'] = $noms[$pr['cta']] ?? ''; }
                }
                $files[] = $r;
            }
            $sobren = array_values(array_map(fn($a) => ['doc' => (int)$a['doc'], 'fec' => $a['fec'], 'imp' => (float)$a['imp'], 'des' => $a['des']],
                                             array_filter($ap, fn($a) => !$a['usat'] && $a['fec'] >= $f1 && $a['fec'] <= $f2)));
            json_out(['ok' => 1, 'files' => $files, 'sobren' => $sobren, 'fora' => $fora, 'any' => $any]);
        }

        // ---------------- PASSAR AL DIARI ----------------
        if ($_GET['f'] === 'passar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $e = ficha_empresa() ?? []; $fets = []; $avisos = [];
            $pdo = db(); $pdo->beginTransaction();
            try {
                foreach ((array)($in['files'] ?? []) as $r) {
                    $fec = (string)($r['fec'] ?? ''); $imp = bnc_float($r['imp'] ?? 0); $cta = preg_replace('/\D/', '', (string)($r['cta'] ?? ''));
                    $des = mb_substr(trim((string)($r['des'] ?? '')), 0, 30);
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec) || (int)substr($fec, 0, 4) !== $any || $imp == 0.0) continue;
                    $nomMov = $fec . ' ' . number_format($imp, 2, ',', '.');
                    if ($cta === '') { $avisos[] = $nomMov . ': ' . t('falta la subcompta.'); continue; }
                    if (!q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $cta])) { $avisos[] = $nomMov . ': ' . sprintf(t('la subcompta %s no existeix.'), $cta); continue; }
                    if (!empty($e['g_fec']) && $fec <= (string)$e['g_fec']) { $avisos[] = $nomMov . ': ' . t('període tancat.'); continue; }
                    // ja hi és (doble clic, o s'ha passat mentrestant): mateix banc, data i import
                    if (q1('SELECT 1 x FROM diario WHERE `any` = ? AND lin_cta = ? AND lin_fec = ? AND ROUND(COALESCE(lin_deb, 0) - COALESCE(lin_hab, 0), 2) = ? LIMIT 1', [$any, $banc, $fec, $imp])) { $avisos[] = $nomMov . ': ' . t('ja és al diari.'); continue; }
                    if ($des === '') $des = mb_substr(trim((string)($r['det'] ?? '')) ?: (string)($r['con'] ?? ''), 0, 30);
                    $num = (int)(q1("SELECT COALESCE(MAX(lin_doc), 0) + 1 m FROM diario WHERE `any` = ? AND lin_ser = 'A' FOR UPDATE", [$any])['m'] ?? 1);
                    $k = 'A' . $num; $mes = (int)substr($fec, 5, 2); $a = abs($imp);
                    // com l'usuari: línia 1 el banc, línia 2 la contrapartida (cobrament: banc al deure; pagament: banc a l'haver)
                    foreach ([[$banc, $imp > 0 ? $a : 0, $imp < 0 ? $a : 0, $cta], [$cta, $imp < 0 ? $a : 0, $imp > 0 ? $a : 0, $banc]] as $n => [$c, $d, $h, $par])
                        ex('INSERT INTO diario (`any`, lin_clave, lin_num, lin_doc, lin_ser, lin_fec, lin_cta, lin_des, lin_deb, lin_hab, lin_par, lin_tip, lin_pro, lin_dep, lin_sec, lin_gru, lin_cen, lin_sal)
                            VALUES (?,?,?,?,?,?,?,?,?,?,?,1,1,1,1,?,1,0)', [$any, $k, $n + 1, $num, 'A', $fec, $c, $des, $d, $h, $par, $mes]);
                    // s'aprèn per a la propera vegada
                    $p = bnc_patro((string)($r['con'] ?? ''), (string)($r['det'] ?? ''));
                    if ($p !== '') ex('INSERT INTO banc_regles (banc, patro, cta, des, n, ult) VALUES (?,?,?,?,1,NOW()) ON DUPLICATE KEY UPDATE cta = VALUES(cta), des = VALUES(des), n = n + 1, ult = NOW()', [$banc, $p, $cta, $des]);
                    $fets[] = $num;
                }
                $pdo->commit();
            } catch (Throwable $x) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $x; }
            if ($fets) registre('extracte_diari', 'banc ' . $banc . ': assentaments ' . implode(', ', $fets));
            json_out(['ok' => 1, 'fets' => $fets, 'avisos' => $avisos]);
        }
        json_out(['error' => 'f?']);
    } catch (Throwable $e) { error_log('erpweb extracte: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()]); }
}

$any = any_actual();
$bancs = []; try { foreach (q("SELECT g_cod, g_des FROM subcta WHERE `any` = ? AND g_cod LIKE '572%' ORDER BY g_cod", [$any]) as $r) $bancs[(string)$r['g_cod']] = (string)$r['g_des']; } catch (Throwable $e) {}
$TX = ['llegint' => t('Llegint els PDF...'), 'cap' => t('No s\'ha trobat cap moviment en aquests PDF (de moment només extractes de BBVA).'), 'nopdf' => t('no és un PDF'),
       'quadra' => t('Els saldos quadren'), 'noquadra' => t('ATENCIÓ: el saldo no quadra a la línia'), 'creuant' => t('Creuant amb el diari...'),
       'ok' => t('Al diari'), 'falta' => t('Falta'), 'anul' => t('Anul·lat (no es passa)'), 'apres' => t('après'), 'regla' => t('regla'),
       'passar' => t('Passar al diari'), 'segur' => t('Passar al diari els moviments marcats?'), 'fets' => t('Assentaments creats'), 'res' => t('No hi ha res marcat.'),
       'sobren' => t('Apunts del banc al diari que no surten a l\'extracte'), 'fora' => t('moviments d\'un altre any no es miren')];
head('Extracte bancari → Diari');
finestra('Extracte bancari → Diari', 'apunt', [['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.ext .ebarra{display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;padding:6px 8px;background:#fff;border:1px solid #c5d0e0;border-radius:6px;margin-bottom:8px}
.ext select{font-size:15px;padding:3px 6px}.ext .res{font-size:13px;color:#333;margin:4px 0}
.ext table{width:100%;border-collapse:collapse;font-size:13px;background:#fff}.ext th{position:sticky;top:0;background:#e3e9f3;text-align:left;padding:4px;border-bottom:1px solid #9fb3d6}
.ext td{padding:3px 4px;border-bottom:1px solid #eee;vertical-align:top}.ext td.n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.ext tr.ok td{color:#2e7d32}.ext tr.anul td{color:#999}.ext tr.falta td{background:#fff8e6}
.ext .det{color:#666;font-size:12px}.ext input.cta{width:10ch}.ext input.des{width:22ch}.ext .nom{font-size:11px;color:#1d56a5}
.ext .taula{max-height:calc(100vh - 230px);overflow:auto;border:1px solid #c5d0e0;border-radius:4px}
.ext .err{color:#b3261e;font-weight:700}.ext .okm{color:#2e7d32;font-weight:700}
.binf{font:700 12px/1 system-ui,sans-serif;padding:5px 8px;border:1px solid #1d56a5;border-radius:3px;background:#fff;color:#1d56a5;cursor:pointer}
.pmod{position:fixed;inset:0;background:rgba(0,0,0,.25);display:flex;align-items:center;justify-content:center;z-index:50}.pmod[hidden]{display:none}
.pinf{background:#fffde8;border-radius:6px;padding:12px 18px;max-width:720px;width:calc(100% - 40px);max-height:calc(100vh - 60px);overflow:auto;font-size:14px;line-height:1.45}.pinf p b{color:#1d3f73}
</style>
<div class="ext" id="ext" data-tx="<?= h(json_encode($TX, JSON_UNESCAPED_UNICODE)) ?>" data-csrf="<?= h(csrf()) ?>">
 <div class="ebarra">
  <label><b><?= h(t('Banc')) ?></b> <select id="banc"><?php foreach ($bancs as $k => $v) echo '<option value="' . h($k) . '">' . h($k . ' · ' . $v) . '</option>'; ?></select></label>
  <label><b><?= h(t('Extractes (PDF)')) ?></b> <input type="file" id="fit" accept=".pdf,application/pdf" multiple></label>
  <span class="mut"><?= h(t('Exercici')) ?> <?= $any ?></span>
  <button type="button" class="binf" onclick="document.getElementById('eInf').hidden=false">INF</button>
  <button type="button" id="bPassar" disabled style="margin-left:auto;font-weight:700;padding:6px 14px">✔ <?= h(t('Passar al diari')) ?></button>
 </div>
 <p class="res" id="res"></p>
 <div class="taula"><table><thead><tr><th></th><th><?= h(t('Data')) ?></th><th><?= h(t('Concepte')) ?></th><th class="n"><?= h(t('Import')) ?></th><th><?= h(t('Estat')) ?></th><th><?= h(t('Contrapartida')) ?></th><th><?= h(t('Descripció')) ?></th></tr></thead><tbody id="cos"></tbody></table></div>
 <div id="sob"></div>
</div>
<div class="pmod" id="eInf" hidden onclick="if (event.target === this) this.hidden = true"><div class="pinf">
 <p style="display:flex;justify-content:space-between"><b><?= h(t('Extracte bancari → Diari · com funciona')) ?></b><a href="#" onclick="document.getElementById('eInf').hidden=true;return false" style="text-decoration:none">✕</a></p>
 <?php foreach ([
   ['1. Banc i PDF', "Tria la subcompta del banc (572...) i obre els PDF de l'extracte tal com els baixes del banc (en pots triar molts a la vegada: tota la carpeta). De moment, extractes de BBVA."],
   ['2. Lectura', "Es llegeixen els moviments (data, concepte, detall, import i saldo) i es comprova que el saldo de cada línia quadri."],
   ['3. Creuament', "Cada moviment es busca al diari, a la subcompta del banc, pel mateix import (mateixa data, o uns dies abans o després). En VERD, els que ja hi són (amb el número d'assentament)."],
   ['4. Els que falten', "En GROC. Es proposa la contrapartida i la descripció que vas fer servir altres vegades per al mateix concepte («après» del diari o «regla» d'aquesta pantalla). Es poden canviar (F2 per cercar la subcompta). Els càrrecs que el banc va tornar (ANUL·LACIÓ) surten en gris i no es passen."],
   ['5. Passar al diari', "Marca els que vols i toca «Passar al diari»: un assentament per moviment (sèrie A, número següent), banc ↔ contrapartida. Queda après per a la propera vegada. Només de l'exercici en què treballes."],
   ['6. A sota', "Els apunts del banc al diari que no surten a l'extracte (potser amb una data equivocada)."],
 ] as [$tt, $tx]) echo '<p><b>' . h(t($tt)) . '</b><br>' . h(t($tx)) . '</p>'; ?>
</div></div>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, E = $('ext'), TX = JSON.parse(E.dataset.tx), CSRF = E.dataset.csrf, files = [];
  var PDFJS = new URL('assets/pdfjs/pdf.min.js?v=6.5.438', location.href).href, WORKER = new URL('assets/pdfjs/pdf.worker.min.js?v=6.5.438', location.href).href;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  var eu = function (v) { return (+v || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  var num = function (s) { return parseFloat(String(s).replace(/\./g, '').replace(',', '.')); };
  var MESOS = {GENER: 1, FEBRER: 2, 'MARÇ': 3, MARC: 3, ABRIL: 4, MAIG: 5, JUNY: 6, JULIOL: 7, AGOST: 8, SETEMBRE: 9, OCTUBRE: 10, NOVEMBRE: 11, DESEMBRE: 12,
              ENERO: 1, FEBRERO: 2, MARZO: 3, MAYO: 5, JUNIO: 6, JULIO: 7, AGOSTO: 8, SEPTIEMBRE: 9, OCTUBRE_: 10, NOVIEMBRE: 11, DICIEMBRE: 12};
  // el PDF de dins (BBVA el dona embolicat en MIME: «--uuid... Content-Type: application/pdf ... %PDF-»)
  function pdfDe(buf) {
    // 2.146: es busca a tot el fitxer (abans només als primers 4 KB)
    var u = new Uint8Array(buf), p = -1;
    for (var i = 0; i + 4 < u.length; i++) if (u[i] === 37 && u[i + 1] === 80 && u[i + 2] === 68 && u[i + 3] === 70 && u[i + 4] === 45) { p = i; break; }   // «%PDF-»
    if (p < 0) return null;
    var fi = u.length; var tail = ''; var t0 = Math.max(0, u.length - 4096); for (var j = t0; j < u.length; j++) tail += String.fromCharCode(u[j]);
    var e = tail.lastIndexOf('%%EOF'); if (e >= 0) fi = t0 + e + 5;
    return u.slice(p, fi);
  }
  // text del PDF en línies (com llegirpdf.js: mateixa altura = mateixa línia)
  function linies(bytes) {
    return import(PDFJS).then(function (pdfjs) { pdfjs.GlobalWorkerOptions.workerSrc = WORKER; return pdfjs.getDocument({data: bytes, isEvalSupported: false}).promise; })
      .then(function (doc) { var ps = []; for (var i = 1; i <= doc.numPages; i++) ps.push(doc.getPage(i).then(function (p) { return p.getTextContent(); })); return Promise.all(ps); })
      .then(function (conts) {
        var out = [];
        conts.forEach(function (tc) {
          // fora el text girat (el text legal vertical del marge de BBVA): es barrejaria amb les línies dels moviments
          var its = tc.items.filter(function (it) { return it.str && it.str.trim() !== '' && Math.abs(it.transform[1]) < 0.01 && Math.abs(it.transform[2]) < 0.01; }).map(function (it) { return {s: it.str, x: it.transform[4], y: it.transform[5], w: it.width || 0, h: Math.abs(it.transform[3]) || 8}; });
          its.sort(function (a, b) { return b.y - a.y || a.x - b.x; });
          var gs = []; its.forEach(function (it) { var g = gs[gs.length - 1]; if (g && Math.abs(g.y - it.y) <= Math.max(2, it.h * 0.35)) g.its.push(it); else gs.push({y: it.y, its: [it]}); });
          gs.forEach(function (g) { g.its.sort(function (a, b) { return a.x - b.x; }); var t = '', fi = null; g.its.forEach(function (it) { if (fi !== null) t += it.x - fi > it.h * 1.2 ? '  ' : (it.x - fi > it.h * 0.12 ? ' ' : ''); t += it.s; fi = it.x + it.w; }); if (t.trim()) out.push(t.trim()); });
        });
        return out;
      });
  }
  // extracte BBVA: «dd/mm dd/mm CONCEPTE  -1.079,20  75.756,40» i a sota el detall
  var RE_MOV = /^(\d{2})\/(\d{2})\s+(\d{2})\/(\d{2})\s+(.+?)\s+(-?[\d.]+,\d{2})\s+(-?[\d.]+,\d{2})$/;
  function bbva(ls, nomFit) {
    var any = null, mesExt = null, saldo = null, movs = [], avis = '';
    ls.forEach(function (l) { var m = /EXTRACTE DE\s+(\S+)\s+(\d{4})/i.exec(l) || /EXTRACTO DE\s+(\S+)\s+(\d{4})/i.exec(l); if (m && !any) { any = +m[2]; mesExt = MESOS[m[1].toUpperCase()] || null; } });
    if (!any) ls.forEach(function (l) { var m = /(\d{2})\/(\d{2})\/(\d{4})/.exec(l); if (m && !any) any = +m[3]; });
    for (var i = 0; i < ls.length; i++) {
      var l = ls[i];
      var sa = /SALDO ANTERIOR.*?(-?[\d.]+,\d{2})\s*$/i.exec(l); if (sa) { saldo = num(sa[1]); continue; }
      var m = RE_MOV.exec(l); if (!m) continue;
      var det = ls[i + 1] && !RE_MOV.test(ls[i + 1]) && !/^(SALDO|Tots els|EURO|R\d{10})/i.test(ls[i + 1]) ? ls[i + 1] : '';
      var a = any; if (mesExt === 1 && +m[2] === 12) a = any - 1;   // extracte de gener amb moviments de desembre
      var imp = num(m[6]), sal = num(m[7]);
      if (saldo !== null && Math.abs(saldo + imp - sal) > 0.005 && !avis) avis = TX.noquadra + ' ' + m[1] + '/' + m[2] + ' (' + nomFit + ')';
      saldo = sal;
      movs.push({fec: a + '-' + m[2] + '-' + m[1], con: m[5].trim(), det: det, imp: imp, sal: sal});
    }
    return {movs: movs, avis: avis};
  }
  // 2.145: BBVA web «Últims moviments» (transactions-document-...pdf): «24/11/2026  Concepte  -133,77 €  19.560,41 EUR», a sota
  // «F.Valor: dd/mm/aaaa» i el detall (fins a la línia següent amb data). Va del més nou al més vell.
  var RE_WEB = /^(\d{2})\/(\d{2})\/(\d{4})\s+(.+?)\s+(-?[\d.]+,\d{2})\s*€\s+(-?[\d.]+,\d{2})\s*EUR$/;
  function bbvaWeb(ls, nomFit) {
    var movs = [], avis = '';
    for (var i = 0; i < ls.length; i++) {
      var m = RE_WEB.exec(ls[i]); if (!m) continue;
      var det = [];
      for (var j = i + 1; j < ls.length && !RE_WEB.test(ls[j]); j++) {
        var t = ls[j].replace(/^F\.Valor:\s*\d{2}\/\d{2}\/\d{4}\s*/i, '').trim();
        if (/^(Últims moviments|Data\s+Concepte|Pàgina|Página)/i.test(t)) continue;
        if (t) det.push(t);
      }
      movs.push({fec: m[3] + '-' + m[2] + '-' + m[1], con: m[4].trim(), det: det.join(' ').toUpperCase(), imp: num(m[5]), sal: num(m[6])});
    }
    for (var k = 0; k + 1 < movs.length; k++)   // més nou primer: saldo − import = saldo del següent (més vell)
      if (Math.abs(movs[k].sal - movs[k].imp - movs[k + 1].sal) > 0.005 && !avis) avis = TX.noquadra + ' ' + movs[k].fec.split('-').reverse().join('/') + ' (' + nomFit + ')';
    return {movs: movs.reverse(), avis: avis};
  }
  function post(f, body) { return fetch('extracte.php?f=' + f, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify(body)}).then(function (r) { return r.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; }); }
  $('fit').onchange = function () {
    var fs = [].slice.call(this.files); if (!fs.length) return;
    $('res').textContent = TX.llegint; $('cos').innerHTML = ''; $('sob').innerHTML = ''; $('bPassar').disabled = true;
    var tots = [], avisos = [];
    fs.sort(function (a, b) { return a.name < b.name ? -1 : 1; });
    fs.reduce(function (p, f) {
      return p.then(function () { return f.arrayBuffer(); }).then(function (buf) {
        var b = pdfDe(buf);
        if (!b) {   // 2.146: per saber què arriba (mida i com comença)
          var u0 = new Uint8Array(buf), c0 = ''; for (var q = 0; q < Math.min(40, u0.length); q++) c0 += u0[q] >= 32 && u0[q] < 127 ? String.fromCharCode(u0[q]) : '.';
          avisos.push(f.name + ': ' + TX.nopdf + ' (' + u0.length + ' bytes · «' + c0 + '»)'); return;
        }
        return linies(b).then(function (ls) { var r = bbva(ls, f.name); if (!r.movs.length) r = bbvaWeb(ls, f.name); tots = tots.concat(r.movs); if (r.avis) avisos.push(r.avis); });
      }).catch(function (e) { avisos.push(f.name + ': ' + (e && e.message || e)); });
    }, Promise.resolve()).then(function () {
      if (!tots.length) { $('res').innerHTML = '<span class="err">' + esc(TX.cap) + '</span>' + (avisos.length ? '<br>' + esc(avisos.join(' · ')) : ''); return; }
      // el mateix moviment en dos fitxers (extracte del mes i «Últims moviments»): una sola vegada (data + import + saldo)
      var vist = {}; tots = tots.filter(function (m) { var k = m.fec + '|' + m.imp.toFixed(2) + '|' + m.sal.toFixed(2); if (vist[k]) return false; vist[k] = 1; return true; });
      tots.sort(function (a, b) { return a.fec < b.fec ? -1 : a.fec > b.fec ? 1 : 0; });
      files = tots;
      $('res').textContent = TX.creuant;
      return post('creuar', {banc: $('banc').value, movs: tots.map(function (m) { return {fec: m.fec, imp: m.imp, con: m.con, det: m.det}; })}).then(function (j) {
        if (j.error) { $('res').innerHTML = '<span class="err">' + esc(j.error) + '</span>'; return; }
        pinta(j, avisos);
      });
    });
  };
  function pinta(j, avisos) {
    var n = {ok: 0, falta: 0, anul: 0};
    $('cos').innerHTML = j.files.map(function (r) {
      n[r.estat]++;
      var est = r.estat === 'ok' ? '✔ ' + esc(TX.ok) + ' · ' + r.doc + (r.dfec !== r.fec ? ' (' + esc(r.dfec.split('-').reverse().join('/')) + ')' : '') : (r.estat === 'anul' ? esc(TX.anul) : '⚠ ' + esc(TX.falta));
      var ed = r.estat === 'falta';
      return '<tr class="' + r.estat + '" data-i="' + r.i + '"><td>' + (ed ? '<input type="checkbox" class="sel"' + (r.cta ? ' checked' : '') + '>' : '') + '</td>'
        + '<td>' + esc(r.fec.split('-').reverse().join('/')) + '</td><td>' + esc(r.con) + '<div class="det">' + esc(r.det) + '</div></td><td class="n">' + eu(r.imp) + '</td><td>' + est + '</td>'
        + '<td>' + (ed ? '<input class="cta" value="' + esc(r.cta || '') + '" data-cerca="subctes" inputmode="numeric">' + (r.nom ? '<div class="nom">' + esc(r.nom) + (r.font ? ' · ' + (r.font === 'R' ? TX.regla : TX.apres) : '') + '</div>' : '') : '') + '</td>'
        + '<td>' + (ed ? '<input class="des" maxlength="30" value="' + esc(r.des || r.det || r.con) + '">' : '') + '</td></tr>';
    }).join('');
    $('res').innerHTML = '<b>' + j.files.length + '</b> moviments · <span class="okm">' + n.ok + ' ' + esc(TX.ok.toLowerCase()) + '</span> · <b style="color:#b26a00">' + n.falta + ' ' + esc(TX.falta.toLowerCase()) + '</b> · ' + n.anul + ' ' + esc(TX.anul.toLowerCase())
      + (j.fora ? ' · ' + j.fora + ' ' + esc(TX.fora) : '') + (avisos.length ? '<br><span class="err">' + esc(avisos.join(' · ')) + '</span>' : ' · ' + esc(TX.quadra));
    $('sob').innerHTML = j.sobren && j.sobren.length ? '<p class="res"><b>' + esc(TX.sobren) + ':</b> ' + j.sobren.map(function (s) { return s.doc + ' (' + s.fec.split('-').reverse().join('/') + ' ' + eu(s.imp) + ' ' + esc(s.des) + ')'; }).join(' · ') + '</p>' : '';
    $('bPassar').disabled = !n.falta;
    window.__extFiles = j.files;
  }
  $('bPassar').onclick = function () {
    var sel = [].map.call(document.querySelectorAll('#cos tr.falta'), function (tr) {
      if (!tr.querySelector('.sel').checked) return null;
      var r = (window.__extFiles || []).filter(function (x) { return String(x.i) === tr.dataset.i; })[0]; if (!r) return null;
      return {fec: r.fec, imp: r.imp, con: r.con, det: r.det, cta: tr.querySelector('.cta').value.trim(), des: tr.querySelector('.des').value.trim()};
    }).filter(Boolean);
    if (!sel.length) { alert(TX.res); return; }
    if (!confirm(TX.segur + ' (' + sel.length + ')')) return;
    $('bPassar').disabled = true;
    post('passar', {banc: $('banc').value, files: sel}).then(function (j) {
      if (j.error) { $('res').innerHTML = '<span class="err">' + esc(j.error) + '</span>'; $('bPassar').disabled = false; return; }
      var m = TX.fets + ': ' + (j.fets.length ? j.fets.join(', ') : '0');
      return post('creuar', {banc: $('banc').value, movs: files.map(function (x) { return {fec: x.fec, imp: x.imp, con: x.con, det: x.det}; })}).then(function (k) {
        if (!k.error) pinta(k, []);
        $('res').innerHTML = '<span class="okm">✔ ' + esc(m) + '</span>' + (j.avisos.length ? '<br><span class="err">' + esc(j.avisos.join(' · ')) + '</span>' : '') + '<br>' + $('res').innerHTML;
      });
    });
  };
  // marcar en canviar la subcompta
  $('cos').addEventListener('input', function (e) { if (e.target.classList.contains('cta')) { var c = e.target.closest('tr').querySelector('.sel'); if (c) c.checked = e.target.value.trim() !== ''; } });
})();
</script>
<?php finestra_fi(); foot();
