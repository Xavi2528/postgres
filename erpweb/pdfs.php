<?php
// Pujar PDF de documents de cop (la carpeta PDF de FACWIN, p. ex. C:\gestio forn\usuaris\pdf2026) a la base de dades (2.519; abans, a una carpeta del servidor).
// Tries la carpeta (o els fitxers) i el navegador els va pujant d'un en un. Els que ja hi són iguals se salten.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/pdf.php';
require_login();

$anys = []; try { $anys = anys_empresa(empresa_actual()); } catch (Throwable $e) {}
if (!in_array(any_actual(), $anys, true)) array_unshift($anys, any_actual());

// Pujada d'un fitxer (fetch del navegador): respon JSON
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    // 2.519: copia a la base els documents de la carpeta d'abans, uns segons cada vegada (inici.php ho va demanant sol; també el botó d'aquí)
    if (($_POST['accio'] ?? '') === 'copiar') {
        session_write_close(); @set_time_limit(120);
        try {
            $pend = pdf_pendents(); $fets = 0; $mal = 0; $t0 = microtime(true); $pany = 'pdfcopia_' . substr(md5((string)cfg('base') . pdf_emp()), 0, 20);
            if (!empty($_POST['sol']) && !pdf_copia_sola($pend)) json_out(['ok' => 1, 'fets' => 0, 'queden' => count($pend)]);
            if (!(int)(q1('SELECT GET_LOCK(?, 0) l', [$pany])['l'] ?? 0)) json_out(['ok' => 1, 'fets' => 0, 'queden' => count($pend), 'ocupat' => 1]);
            $pend = pdf_pendents();
            foreach ($pend as [$a, $ruta]) {
                try { pdf_guardar($a, basename($ruta), $ruta); $fets++; } catch (Throwable $e) { $mal++; error_log('erpweb pdf copiar ' . basename($ruta) . ': ' . $e->getMessage()); }
                if (microtime(true) - $t0 > 4) break;
            }
            q1('SELECT RELEASE_LOCK(?) l', [$pany]);
            if ($fets) registre('documents_a_la_base', $fets . ' copiats, en queden ' . (count($pend) - $fets));
            json_out(['ok' => 1, 'fets' => $fets, 'mal' => $mal, 'queden' => count($pend) - $fets]);
        } catch (Throwable $e) { error_log('erpweb pdf copiar: ' . $e->getMessage()); json_out(['error' => motivo_bd($e)], 500); }
    }
    $any = (int)($_POST['any'] ?? 0);
    if (!in_array($any, $anys, true)) json_out(['error' => t('Exercici no vàlid.')], 400);
    $u = $_FILES['pdf'] ?? null;
    if (!$u || ($u['error'] ?? 1) !== UPLOAD_ERR_OK) json_out(['error' => ($u['error'] ?? 0) === UPLOAD_ERR_INI_SIZE ? t('El fitxer és massa gran (màxim 25 MB).') : t('No s\'ha pogut pujar el fitxer.')]);
    $nom = basename(str_replace('\\', '/', (string)$u['name']));
    if (!preg_match('/^[\p{L}\p{N} ._()\-]{1,120}\.pdf$/iu', $nom)) json_out(['error' => t('Nom de fitxer no vàlid.')]);
    if ($u['size'] > 25 * 1024 * 1024) json_out(['error' => t('El fitxer és massa gran (màxim 25 MB).')]);
    if (file_get_contents($u['tmp_name'], false, null, 0, 5) !== '%PDF-') json_out(['error' => t('El fitxer no és un PDF.')]);
    try {
        // 2.520: si el nom no és el nostre (A125), es busca pel número de factura del proveïdor i el PDF queda a la seva factura
        $sense = 0;
        if (!pdf_nom_nostre($any, $nom)) {
            $num = (string)preg_replace('/^(factura|fact|fra|fac)[\s._-]+/iu', '', (string)preg_replace('/\.pdf$/i', '', $nom));
            $fs = pdf_factures_num($any, $num);
            if (count($fs) > 1) json_out(['error' => sprintf(t('Hi ha %d factures amb aquest número de proveïdor (%s). Posa\'l des de la factura.'), count($fs), implode(', ', array_map(fn($f) => trim((string)$f['alb_serie']) . '-' . (int)$f['alb_num'], $fs)))]);
            if ($fs) {
                $te = pdf_buscar($any, pdf_noms_factura_compra($fs[0])); $doc = trim((string)$fs[0]['alb_serie']) . '-' . (int)$fs[0]['alb_num'];
                if ($te) {
                    $sha = isset($te['ruta']) ? hash_file('sha256', $te['ruta']) : (string)(pdf_fila($any, $te['nom'])['sha'] ?? '');
                    json_out($sha === hash_file('sha256', $u['tmp_name']) ? ['ok' => 1, 'estat' => 'igual'] : ['error' => sprintf(t('La factura %s ja té un document: no s\'ha canviat.'), $doc)]);
                }
                $nom = pdf_noms_factura_compra($fs[0])[0];
            } else $sense = 1;
        }
        $ja = pdf_fila($any, $nom); if ($ja && (int)$ja['tret']) $ja = null;
        if ($ja && $ja['sha'] === hash_file('sha256', $u['tmp_name'])) json_out(['ok' => 1, 'estat' => 'igual']);
        if ($ja && !preg_match('/\.pdf$/i', (string)$ja['nom'])) json_out(['error' => t('Aquest document ja té una foto: no s\'ha canviat.')]);
        pdf_guardar($any, $nom, (string)$u['tmp_name']);
    } catch (Throwable $e) { error_log('erpweb pdfs: ' . $e->getMessage()); json_out(['error' => t('No s\'ha pogut desar el PDF al servidor.')], 500); }
    json_out(['ok' => 1, 'estat' => $ja ? 'substituit' : 'nou', 'sense' => $sense]);
}

$quants = array_fill_keys($anys, 0); $pend = [];
try {
    pdf_taules(); $pend = pdf_pendents();
    foreach (q('SELECT `any` a, COUNT(*) n FROM doc_pdf WHERE emp = ? AND tret = 0 GROUP BY `any`', [pdf_emp()]) as $f) if (isset($quants[(int)$f['a']])) $quants[(int)$f['a']] = (int)$f['n'];
} catch (Throwable $e) { error_log('erpweb pdfs: ' . $e->getMessage()); }

head('Pujar PDF de documents');
finestra('Pujar PDF de documents', 'obrir', [['sortir', 'Sortir', 'href:inici.php']]);
?>
<div class="pujar">
  <p><?= h(t('Tria la carpeta PDF de FACWIN (la que diu la fitxa de l\'Empresa, per exemple')) ?> <code>C:\gestio forn\usuaris\pdf<?= any_actual() ?></code>) <?= h(t('i l\'exercici. Es pujaran tots els PDF; els que ja hi són iguals se salten.')) ?></p>
  <p><?= h(t('El PDF es pot dir com la nostra factura (A125) o amb el número de factura del proveïdor (per exemple, FV-2026-123).')) ?></p>
  <div class="fila">
    <label class="c"><span><?= h(t('Exercici')) ?></span><select id="pany"><?php foreach ($anys as $a) echo '<option value="' . $a . '"' . ($a === any_actual() ? ' selected' : '') . '>' . $a . ' (' . $quants[$a] . ' PDF)</option>'; ?></select></label>
    <label class="btn sec"><input type="file" id="pcarpeta" webkitdirectory multiple hidden><?= h(t('Triar carpeta...')) ?></label>
    <label class="btn sec"><input type="file" id="pfitxers" accept=".pdf,application/pdf" multiple hidden><?= h(t('Triar fitxers...')) ?></label>
    <button type="button" id="pparar" hidden><?= h(t('Aturar')) ?></button>
  </div>
<?php if ($pend): ?>
  <div class="fila" id="pcopia"><span><b id="pqueden"><?= count($pend) ?></b> <?= h(t('documents encara són només a la carpeta del servidor, no a la base de dades.')) ?></span>
    <button type="button" id="bcopiar"><?= h(t('Copiar-los a la base de dades')) ?></button><span id="pcmsg"></span></div>
  <?php if (pdf_carpeta_compartida()): ?><p class="err"><?= h(t('Atenció: aquesta carpeta pot ser compartida amb altres webs. Copia\'ls només si són documents d\'aquesta empresa.')) ?></p><?php endif; ?>
<?php endif; ?>
  <div id="pestat" class="pestat" hidden><progress id="pbarra" max="1" value="0"></progress><span id="ptext"></span></div>
  <ul id="perrors" class="perrors"></ul>
</div>
<script>
(function () {
  var csrf = <?= json_encode(csrf()) ?>, T = <?= json_encode(['puja' => t('Pujant'), 'de' => t('de'), 'nous' => t('nous'), 'igual' => t('ja hi eren'), 'subs' => t('substituïts'), 'err' => t('amb error'), 'fet' => t('Acabat.'), 'cap' => t('No hi ha cap PDF a la carpeta triada.'), 'aturat' => t('Aturat.'), 'sense' => t('encara sense factura'), 'copiant' => t('Copiant...'), 'quedenmal' => t('Aquests no s\'han pogut copiar; continuen a la carpeta.')], JSON_UNESCAPED_UNICODE) ?>;
  var parar = false, bP = document.getElementById('pparar');
  function pujar(llista) {
    var fs = Array.from(llista).filter(function (f) { return /\.pdf$/i.test(f.name); });
    var est = document.getElementById('pestat'), barra = document.getElementById('pbarra'), text = document.getElementById('ptext'), errs = document.getElementById('perrors');
    errs.innerHTML = ''; est.hidden = false;
    if (!fs.length) { text.textContent = T.cap; return; }
    var any = document.getElementById('pany').value, i = 0, c = { nou: 0, igual: 0, substituit: 0, err: 0, sense: 0 };
    barra.max = fs.length; barra.value = 0; parar = false; bP.hidden = false;
    function resum(fi) { text.textContent = (fi ? (parar ? T.aturat : T.fet) + ' ' : T.puja + ' ' + i + ' ' + T.de + ' ' + fs.length + ' · ') + c.nou + ' ' + T.nous + ', ' + c.igual + ' ' + T.igual + ', ' + c.substituit + ' ' + T.subs + ', ' + c.err + ' ' + T.err + (c.sense ? ' · ' + c.sense + ' ' + T.sense : ''); }
    function seg() {
      if (parar || i >= fs.length) { resum(true); bP.hidden = true; return; }
      var f = fs[i++], fd = new FormData(); fd.append('csrf', csrf); fd.append('any', any); fd.append('pdf', f, f.name);
      resum(false);
      fetch('pdfs.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { if (r.status === 401 || r.redirected) throw new Error('sessió'); return r.json(); })
        .then(function (d) { if (d.ok) { c[d.estat] = (c[d.estat] || 0) + 1; if (d.sense) c.sense++; } else { c.err++; var li = document.createElement('li'); li.textContent = f.name + ': ' + (d.error || ''); errs.appendChild(li); } })
        .catch(function (e) { c.err++; var li = document.createElement('li'); li.textContent = f.name + ': ' + e.message; errs.appendChild(li); })
        .then(function () { barra.value = i; seg(); });
    }
    seg();
  }
  document.getElementById('pcarpeta').addEventListener('change', function () { pujar(this.files); this.value = ''; });
  document.getElementById('pfitxers').addEventListener('change', function () { pujar(this.files); this.value = ''; });
  bP.addEventListener('click', function () { parar = true; });
  // 2.519: els de la carpeta d'abans, cap a la base
  var bC = document.getElementById('bcopiar');
  if (bC) bC.addEventListener('click', function () {
    var m = document.getElementById('pcmsg'); bC.disabled = true; m.textContent = T.copiant;
    (function seg() {
      var fd = new FormData(); fd.append('csrf', csrf); fd.append('accio', 'copiar');
      fetch('pdfs.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
        if (!d.ok) throw new Error(d.error || '');
        document.getElementById('pqueden').textContent = d.queden;
        if (d.queden && d.ocupat) { setTimeout(seg, 3000); return; }
        if (d.queden && d.fets) { seg(); return; }
        m.textContent = d.queden ? T.quedenmal : T.fet; bC.disabled = !d.queden;
      }).catch(function (e) { m.textContent = e.message; bC.disabled = false; });
    })();
  });
})();
</script>
<?php finestra_fi(); foot();
