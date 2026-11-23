<?php
// 1.68 (l'usuari): COBROS a l'Oficina, una sola pantalla amb les icones del tpvweb (Cobros): TIQUETS · ALBARANS · FACTURES.
//   TIQUETS  = el fiat de les botigues (t44cre, columna tienda): es tria la BOTIGA i el client d'aquella botiga (t12cli).
//   ALBARANS = albarans no facturats amb alguna cosa per cobrar (albcab + albpag) del client de facturació → albcob (un cobrament per fila).
//   FACTURES = venciments per cobrar (facrec sense subcompta, ni a remesa, ni entregues a compte) → liquidats (si se'n paga una part, es parteix).
//   ENTRAR DADES mostra el que té per cobrar; es marca, l'import, la DATA i la SUBCOMPTA (caixa / banc de l'Oficina) i Cobrar.
//   Al tpvweb (Cobros) és igual, però la botiga ja se sap i la forma de cobrament és la de la caixa.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/albara.php';
$api = isset($_GET['f']);
require_login($api);
albpag_taula();   // albcob (fora de cap transacció)
// 1.69 (l'usuari: «a l'Oficina tot va per subcomptes, per quan es fa l'assentament»): els TIQUETS cobrats a l'Oficina també porten
// data i subcompta: una fila per cobrament a tiqcob (botiga, Z, tiquet, any, data, import, subcompta), com albcob dels albarans.
try { ex("CREATE TABLE IF NOT EXISTS tiqcob (id INT NOT NULL AUTO_INCREMENT, tienda SMALLINT NOT NULL, g_numz DOUBLE NULL, g_doc INT NULL, g_any VARCHAR(4) NULL,
    g_cli INT NULL, cob_fec DATE NOT NULL, cob_imp DECIMAL(15,2) NOT NULL, cob_cta VARCHAR(30) NULL, creat DATETIME NULL, PRIMARY KEY (id), KEY tiq (tienda, g_numz, g_doc))
    ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"); } catch (Throwable $e) { error_log('erpweb tiqcob: ' . $e->getMessage()); }
$any = any_actual();

/** Pendents de cobrar: T (tiquets d'una botiga i client), A (albarans) o F (venciments de factura) d'un client. Els més antics primer. */
function cobros_pendents(string $t, int $any, int $cli, int $tie = 0): array {
    $o = [];
    if ($t === 'T') {
        foreach (q("SELECT g_numz, g_doc, g_any, g_fec, g_nom, g_tot, g_sal FROM t44cre WHERE tienda = ? AND g_cli = ? AND (g_pag IS NULL OR g_pag <> 'C') AND COALESCE(g_sal, 0) > 0 ORDER BY g_fec, g_doc", [$tie, $cli]) as $r)
            $o[] = ['id' => 'T|' . (float)$r['g_numz'] . '|' . (int)$r['g_doc'] . '|' . $r['g_any'], 'ref' => 'TIQ. ' . (int)$r['g_doc'] . ' · Z ' . (int)$r['g_numz'], 'fec' => (string)$r['g_fec'], 'det' => (string)$r['g_nom'], 'tot' => round((float)$r['g_tot'], 2), 'pen' => round((float)$r['g_sal'], 2)];
    } elseif ($t === 'A') {
        foreach (q("SELECT a.`any`, a.alb_clave, a.alb_serie, a.alb_num, a.alb_fec, a.alb_pts, COALESCE((SELECT SUM(p.lin_can) FROM albpag p WHERE p.`any` = a.`any` AND p.lin_clave = a.alb_clave), 0) cob
                    FROM albcab a WHERE a.alb_cli = ? AND a.`any` BETWEEN ? AND ? AND COALESCE(a.alb_fact, '') = '' AND a.alb_pts > 0 ORDER BY a.alb_fec, a.alb_num", [$cli, $any - 1, $any]) as $r) {
            $pen = round((float)$r['alb_pts'] - (float)$r['cob'], 2);
            if ($pen > 0.004) $o[] = ['id' => 'A|' . (int)$r['any'] . '|' . $r['alb_clave'], 'ref' => 'ALB ' . $r['alb_serie'] . '-' . $r['alb_num'], 'fec' => (string)$r['alb_fec'], 'det' => (float)$r['cob'] > 0 ? t('Cobrat') . ' ' . number_format((float)$r['cob'], 2, ',', '.') : '', 'tot' => round((float)$r['alb_pts'], 2), 'pen' => $pen];
        }
    } else {
        foreach (q("SELECT alb_clavef, alb_any, alb_num, alb_clave, alb_fec, alb_pts, alb_ptsf FROM facrec WHERE alb_cli = ? AND alb_clavef <> 'ACOMPTE' AND COALESCE(alb_cta, '') = '' AND COALESCE(alb_rem, 0) = 0 AND alb_pts > 0 ORDER BY alb_fec, alb_any, alb_num", [$cli]) as $r)
            $o[] = ['id' => 'F|' . $r['alb_clavef'] . '|' . (int)$r['alb_any'] . '|' . (int)$r['alb_num'], 'ref' => 'FRA ' . trim((string)$r['alb_clave']), 'fec' => (string)$r['alb_fec'], 'det' => t('Venciment'), 'tot' => round((float)$r['alb_ptsf'], 2), 'pen' => round((float)$r['alb_pts'], 2)];
    }
    return $o;
}

if ($api) {
    $f = (string)$_GET['f'];
    try {
        if ($f === 'tcli') {   // clients d'una botiga (tiquets fiats): nom, codi o telèfon
            $s = trim((string)($_GET['q'] ?? '')); $tie = (int)($_GET['tie'] ?? 0); $l = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $s) . '%';
            json_out(['ok' => 1, 'files' => q("SELECT c.cli_cod c, c.cli_nom n, c.cli_te1 tel, COALESCE((SELECT SUM(g_sal) FROM t44cre r WHERE r.tienda = c.tienda AND r.g_cli = c.cli_cod AND (r.g_pag IS NULL OR r.g_pag <> 'C')), 0) deu
                FROM t12cli c WHERE c.tienda = ? AND (? = '' OR c.cli_nom LIKE ? OR CAST(c.cli_cod AS CHAR) = ? OR REPLACE(COALESCE(c.cli_te1, ''), ' ', '') LIKE ?) ORDER BY deu DESC, c.cli_nom LIMIT 60", [$tie, $s, $l, $s, $l])]);
        }
        if ($f === 'pend') {
            $t = in_array($_GET['t'] ?? '', ['T', 'A', 'F'], true) ? $_GET['t'] : 'A'; $cli = (int)($_GET['cli'] ?? 0); $tie = (int)($_GET['tie'] ?? 0);
            $nom = $t === 'T' ? (string)(q1('SELECT cli_nom n FROM t12cli WHERE tienda = ? AND cli_cod = ?', [$tie, $cli])['n'] ?? '')
                              : (string)(q1("SELECT COALESCE(NULLIF(TRIM(cli_raz), ''), cli_nom) n FROM clients WHERE cli_cod = ?", [$cli])['n'] ?? '');
            if ($nom === '') json_out(['error' => t('Aquest client no existeix.')]);
            json_out(['ok' => 1, 'nom' => $nom, 'docs' => cobros_pendents($t, $any, $cli, $tie)]);
        }
        if ($f === 'cobrar' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            csrf_check(); $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
            $t = in_array($in['t'] ?? '', ['T', 'A', 'F'], true) ? $in['t'] : ''; $cli = (int)($in['cli'] ?? 0); $tie = (int)($in['tie'] ?? 0);
            $imp = round((float)($in['imp'] ?? 0), 2); $fec = (string)($in['fec'] ?? ''); $cta = trim((string)($in['cta'] ?? ''));
            $sel = array_values(array_filter((array)($in['docs'] ?? []), 'is_string'));
            if ($t === '' || !$cli) throw new RuntimeException('Falta el client.');
            if (!$sel) throw new RuntimeException('Marca alguna cosa per cobrar.');
            if ($imp <= 0) throw new RuntimeException("Posa l'import.");
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fec)) throw new RuntimeException('Posa la data.');
            if ($cta === '' || !q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, $cta])) throw new RuntimeException('Posa una subcompta (caixa / banc) que existeixi.');   // 1.69: també els tiquets
            $pend = array_values(array_filter(cobros_pendents($t, $any, $cli, $tie), fn($d) => in_array($d['id'], $sel, true)));
            if (!$pend) throw new RuntimeException('El que has marcat ja no està per cobrar: torna a entrar les dades.');
            $totP = round(array_sum(array_column($pend, 'pen')), 2);
            if ($imp > $totP + 0.004) throw new RuntimeException("L'import és més gran que el que falta per cobrar (" . number_format($totP, 2, ',', '.') . ').');
            db()->beginTransaction(); $resta = $imp; $fets = [];
            foreach ($pend as $d) {   // els més antics primer
                if ($resta <= 0.004) break;
                $p = round(min($d['pen'], $resta), 2); $resta = round($resta - $p, 2); $x = explode('|', $d['id']);
                if ($t === 'T') {      // tiquet fiat: el que falta (g_sal) baixa; tot pagat = 'C' (com el Cobros del tpvweb)
                    $r = q1("SELECT g_sal FROM t44cre WHERE tienda = ? AND g_numz = ? AND g_doc = ? AND g_any = ? AND (g_pag IS NULL OR g_pag <> 'C') FOR UPDATE", [$tie, (float)$x[1], (int)$x[2], $x[3]]);
                    if (!$r) throw new RuntimeException('Un tiquet marcat ja estava cobrat. Torna a entrar les dades.');
                    $nou = round((float)$r['g_sal'] - $p, 2);
                    if ($nou <= 0.004) ex("UPDATE t44cre SET g_sal = 0, g_pag = 'C' WHERE tienda = ? AND g_numz = ? AND g_doc = ? AND g_any = ?", [$tie, (float)$x[1], (int)$x[2], $x[3]]);
                    else ex('UPDATE t44cre SET g_sal = ? WHERE tienda = ? AND g_numz = ? AND g_doc = ? AND g_any = ?', [$nou, $tie, (float)$x[1], (int)$x[2], $x[3]]);
                    ex('INSERT INTO tiqcob (tienda, g_numz, g_doc, g_any, g_cli, cob_fec, cob_imp, cob_cta, creat) VALUES (?,?,?,?,?,?,?,?,NOW())', [$tie, (float)$x[1], (int)$x[2], $x[3], $cli, $fec, $p, mb_substr($cta, 0, 30)]);   // 1.69: data i subcompta
                } elseif ($t === 'A') {   // albarà: un cobrament a albcob i albpag al dia (com Gestió Cobrament-Pagament)
                    [, $ay, $k] = $x; $ay = (int)$ay;
                    if (!q1('SELECT 1 x FROM albpag WHERE `any` = ? AND lin_clave = ?', [$ay, $k])) albpag_alta($ay, $k, true);
                    $pg = q1('SELECT * FROM albpag WHERE `any` = ? AND lin_clave = ? ORDER BY id LIMIT 1 FOR UPDATE', [$ay, $k]);
                    if (!$pg) throw new RuntimeException("No s'ha pogut cobrar l'albarà " . $d['ref'] . '.');
                    albcob_nou($pg, $fec, $p, $cta, 'O');
                    albpag_saldo($ay, $cli);
                } else {                  // venciment: liquidat a la subcompta; si se'n paga una part, el que falta va a un venciment nou
                    [, $cf, $ay, $nm] = $x; $ay = (int)$ay; $nm = (int)$nm;
                    $v = q1('SELECT * FROM facrec WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ? FOR UPDATE', [$cf, $ay, $nm]); if (!$v) continue;
                    ex('UPDATE facrec SET alb_fec = ?, alb_cta = ?, alb_ctab = ?, alb_anyt = ?, alb_pts = ? WHERE alb_clavef = ? AND alb_any = ? AND alb_num = ?', [$fec, $cta, $cta, $any, $p, $cf, $ay, $nm]);
                    $rs = round((float)$v['alb_pts'] - $p, 2);
                    if ($rs > 0.004) {
                        $n2 = (int)(q1('SELECT MAX(alb_num) m FROM facrec WHERE alb_clavef = ? AND alb_any = ?', [$cf, $ay])['m'] ?? 0) + 1;
                        $nou = $v; $nou['alb_num'] = $n2; $nou['alb_clave'] = $v['alb_serie'] . '/' . $v['alb_fact'] . ' ' . $n2; $nou['alb_pts'] = $rs; $nou['alb_cta'] = ''; $nou['alb_rem'] = 0; $nou['alb_anyt'] = $any; unset($nou['id']);
                        ex('INSERT INTO facrec (`' . implode('`,`', array_keys($nou)) . '`) VALUES (' . implode(',', array_fill(0, count($nou), '?')) . ')', array_values($nou));
                    }
                }
                $fets[] = $d['ref'];
            }
            db()->commit();
            registre('cobros', $t . ($t === 'T' ? ' botiga ' . $tie : '') . ' · client ' . $cli . ' · ' . implode(', ', $fets) . ' · ' . number_format($imp, 2, ',', '.') . ' · ' . $cta);
            json_out(['ok' => 1, 'n' => count($fets), 'imp' => $imp]);
        }
        json_out(['error' => 'f?'], 400);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb cobros: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}

$bots = []; try { foreach (q('SELECT em_cod, em_nom FROM t49ten ORDER BY em_cod') as $r) $bots[(int)$r['em_cod']] = trim((string)$r['em_nom']) ?: t('Botiga') . ' ' . (int)$r['em_cod']; } catch (Throwable $e) {}
head('Cobros');
// 1.71: s'obre amb la icona «Cobrament Pagament» de la barra d'accessos; la Gestió Cobrament-Pagament (pagaments, remeses, Norma...) a un clic
finestra('Cobros', 'cobrament', [['desar', 'Cobrar', 'id:bcob'], '|', ['tresoreria', 'Gestió Cobrament-Pagament', 'href:cobpag.php'], ['sortir', 'Sortir', 'href:inici.php']]);
?>
<div class="cprot"><?= h(t('Cobros')) ?> <span id="titk"></span> <b id="nom" style="font-size:16px;color:#222"></b></div>
<?php // 1.71 (l'usuari): en entrar NOMÉS les tres icones; en clicar-ne una es demana (finestreta) la botiga i el client (tiquets) o el client
      // de facturació (albarans i factures), i surt el que té per cobrar. Per canviar de client, tornar a clicar la icona. ?>
<div class="cretip" id="creTip"><button type="button" data-k="T">🎫<b><?= h(t('TIQUETS')) ?></b></button><button type="button" data-k="A">📄<b><?= h(t('ALBARANS')) ?></b></button><button type="button" data-k="F">🧾<b><?= h(t('FACTURES')) ?></b></button></div>
<dialog id="ddades" class="dacomp"><form id="fcob" method="dialog" data-csrf="<?= h(csrf()) ?>"
  data-msg-cli="<?= h(t('Posa el client.')) ?>" data-msg-bot="<?= h(t('Tria la botiga.')) ?>" data-msg-marca="<?= h(t('Marca alguna cosa per cobrar.')) ?>" data-msg-res="<?= h(t('No té res per cobrar.')) ?>"
  data-msg-ok="<?= h(t('Cobrat')) ?>" data-msg-seg="<?= h(t('Es cobraran %s. És correcte?')) ?>">
  <h3 id="dtit"></h3>
  <label class="c" id="lbot"><span><?= h(t('Botiga')) ?></span><select id="tie"><option value=""></option><?php foreach ($bots as $c => $n) echo '<option value="' . $c . '">' . h($c . ' - ' . $n) . '</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Codi client')) ?></span><input id="cli" class="n" style="width:9ch" autocomplete="off" title="F2: <?= h(t('Cercar client')) ?>">
    <button type="button" id="btcli" class="bcopia"><?= icona_f('cercar', 16) ?> F2</button></label>
  <p class="fila"><button type="button" id="dok"><?= h(t('Acceptar')) ?></button><button type="button" class="sec" id="dno"><?= h(t('Sortir')) ?></button></p>
</form></dialog>
<div id="zona" hidden>
<div class="rej" style="max-height:52vh"><table><thead><tr><th><input type="checkbox" id="tots" checked></th><th><?= h(t('Document')) ?></th><th><?= h(t('Data')) ?></th><th><?= h(t('Detall')) ?></th><th class="n"><?= h(t('Total')) ?></th><th class="n"><?= h(t('Per cobrar')) ?></th></tr></thead>
  <tbody id="llista"></tbody></table></div>
<p class="fila" style="gap:18px;align-items:center;margin-top:8px">
  <span><?= h(t('Marcat')) ?>: <b id="sel">0,00</b></span>
  <label class="c"><span><?= h(t('Import')) ?></span><input id="imp" class="n" style="width:11ch" inputmode="decimal"></label>
  <label class="c"><span><?= h(t('Data')) ?></span><input type="date" id="fec" value="<?= date('Y-m-d') ?>" autocomplete="off" title="<?= h(t('Sempre surt el dia d\'avui; es pot canviar')) ?>"></label>
  <label class="c" id="lcta"><span><?= h(t('Subcompta (caixa / banc)')) ?></span><input id="cta" style="width:11ch" data-cerca="subctes" title="F2: <?= h(t('Cercar subcompta')) ?>"></label>
</p>
</div>
<dialog id="dtcli" class="dcerca ample"><div class="ftitol"><b id="dtclit"></b><span class="sp"></span><form method="dialog"><button class="ftancar" aria-label="<?= h(t('Tancar')) ?>">✕</button></form></div>
  <div class="dcos"><input type="search" id="tq" placeholder="<?= h(t('Nom, codi o telèfon')) ?>" autocomplete="off"><ul class="resultats cols" id="tres"></ul></div></dialog>
<style>
.cprot{font:700 17px Tahoma,Arial,sans-serif;color:#1d3f7a;padding:2px 4px 6px}
.cretip{display:flex;gap:12px;margin:0 0 10px;max-width:680px}.cretip button{flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;font-size:40px;padding:12px 4px;border:2px solid #999;border-radius:8px;background:#f6f6f6;cursor:pointer;color:#000}
.cretip button b{font-size:16px;color:#000;font-weight:700}.cretip button.on{border-color:#1d5fd0;background:#e3ecfb}
.dacomp{border:1px solid #888;padding:14px 18px;font:14px Tahoma,Arial}.dacomp h3{margin:0 0 8px}.dacomp label.c{display:flex;gap:8px;align-items:center;margin:8px 0}.dacomp label.c > span{width:9ch}
</style>
<script>
(function () {
  var f = document.getElementById('fcob'), $ = function (i) { return document.getElementById(i); };
  var K = '', NOM = '', CLI = 0, TIE = 0, TIT = { T: <?= json_encode(t('Tiquets')) ?>, A: <?= json_encode(t('Albarans')) ?>, F: <?= json_encode(t('Factures')) ?> };
  var eu = function (v) { return (+v || 0).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var api = function (q) { return fetch('cobros.php?' + q, { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) { if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json(); }); };
  function buida(txt) { $('llista').innerHTML = '<tr><td colspan="6" class="mut">' + esc(txt) + '</td></tr>'; $('sel').textContent = '0,00'; $('imp').value = ''; }
  // Clicar una icona: la finestreta demana la botiga (tiquets) i el codi del client
  function posaK(k) {
    K = k; CLI = 0; NOM = ''; $('nom').textContent = ''; $('titk').textContent = '· ' + TIT[k]; $('zona').hidden = true;
    document.querySelectorAll('#creTip [data-k]').forEach(function (b) { b.classList.toggle('on', b.dataset.k === k); });
    var tq = k === 'T'; $('lbot').hidden = !tq; $('cli').value = '';
    $('dtit').textContent = <?= json_encode(t('Cobros')) ?> + ' · ' + TIT[k];
    $('ddades').showModal(); (tq && !$('tie').value ? $('tie') : $('cli')).focus();
  }
  $('creTip').addEventListener('click', function (e) { var b = e.target.closest('[data-k]'); if (b) posaK(b.dataset.k); });
  $('dno').addEventListener('click', function () { $('ddades').close(); });
  // F2 / lupa: tiquets = clients de la botiga (primer els que deuen) · albarans i factures = clients de facturació
  function cerca() {
    if (K === 'T' && !$('tie').value) { window.erpPregunta(f.dataset.msgBot, true).then(function () { $('tie').focus(); }); return; }
    if (K !== 'T') { window.erpCercaCamp($('cli'), { tipus: 'clients' }); return; }
    $('dtclit').textContent = <?= json_encode(t('Clients de la botiga')) ?>; $('dtcli').showModal(); $('tq').value = ''; cercaT(); $('tq').focus();
  }
  var tm = null;
  function cercaT() { var q = $('tq').value.trim();
    api('f=tcli&tie=' + encodeURIComponent($('tie').value) + '&q=' + encodeURIComponent(q)).then(function (d) {
      $('tres').innerHTML = (d.files || []).map(function (c) { return '<li><a href="#" data-c="' + c.c + '"><span class="rc">' + c.c + '</span><span>' + esc(c.n) + '</span><small>' + (+c.deu ? eu(c.deu) + ' €' : esc(c.tel || '')) + '</small></a></li>'; }).join('') || '<li class="mut">—</li>';
    }).catch(function () {}); }
  $('tq').addEventListener('input', function () { clearTimeout(tm); tm = setTimeout(cercaT, 250); });
  $('tres').addEventListener('click', function (e) { var a = e.target.closest('[data-c]'); if (!a) return; e.preventDefault(); $('cli').value = a.dataset.c; $('dtcli').close(); entra(); });
  $('btcli').addEventListener('click', cerca);
  $('cli').addEventListener('keydown', function (e) {
    if (e.key === 'F2') { e.preventDefault(); e.stopPropagation(); cerca(); }
    else if (e.key === 'Enter') { e.preventDefault(); entra(); }
  }, true);
  $('cli').addEventListener('change', function () { if (K !== 'T' && $('cli').value.trim() && $('ddades').open) entra(); });   // triat amb la lupa (F2)
  $('tie').addEventListener('change', function () { $('cli').value = ''; if ($('tie').value) $('cli').focus(); });
  $('dok').addEventListener('click', entra);
  // El que té per cobrar
  function entra() {
    var c = parseInt($('cli').value, 10) || 0;
    if (K === 'T' && !$('tie').value) { window.erpPregunta(f.dataset.msgBot, true).then(function () { $('tie').focus(); }); return; }
    if (!c) { window.erpPregunta(f.dataset.msgCli, true).then(function () { $('cli').focus(); }); return; }
    api('f=pend&t=' + K + '&cli=' + c + '&tie=' + encodeURIComponent($('tie').value || 0)).then(function (d) {
      if (d.error) { window.erpPregunta(d.error, true).then(function () { $('cli').focus(); $('cli').select(); }); return; }
      if ($('ddades').open) $('ddades').close();
      CLI = c; TIE = parseInt($('tie').value, 10) || 0; NOM = d.nom;
      $('nom').textContent = ' · ' + d.nom + ' (#' + c + (K === 'T' ? ' · ' + ($('tie').selectedOptions[0] || {}).textContent : '') + ')';
      $('zona').hidden = false;
      if (!d.docs.length) { buida(f.dataset.msgRes); return; }
      $('llista').innerHTML = d.docs.map(function (x) { return '<tr><td><input type="checkbox" class="chk" checked value="' + esc(x.id) + '" data-p="' + x.pen + '"></td><td><b>' + esc(x.ref) + '</b></td><td>' + esc((x.fec || '').split('-').reverse().join('/')) + '</td><td>' + esc(x.det || '') + '</td><td class="n">' + eu(x.tot) + '</td><td class="n">' + eu(x.pen) + '</td></tr>'; }).join('');
      $('tots').checked = true; suma();
    }).catch(function () {});
  }
  function suma() { var s = 0; document.querySelectorAll('#llista .chk:checked').forEach(function (c) { s += +c.dataset.p || 0; }); s = Math.round(s * 100) / 100; $('sel').textContent = eu(s); $('imp').value = s ? String(s).replace('.', ',') : ''; }
  $('llista').addEventListener('change', suma);
  $('tots').addEventListener('change', function () { var v = this.checked; document.querySelectorAll('#llista .chk').forEach(function (c) { c.checked = v; }); suma(); });
  $('bcob').addEventListener('click', function () {
    var m = Array.prototype.map.call(document.querySelectorAll('#llista .chk:checked'), function (c) { return c.value; });
    if (!CLI || !m.length) { window.erpPregunta(f.dataset.msgMarca, true); return; }
    var iv = ($('imp').value || '').trim(), imp = parseFloat(iv.indexOf(',') >= 0 ? iv.replace(/\./g, '').replace(',', '.') : iv) || 0;
    window.erpPregunta(f.dataset.msgSeg.replace('%s', eu(imp) + ' € · ' + NOM)).then(function (si) {
      if (!si) return;
      fetch('cobros.php?f=cobrar', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF': f.dataset.csrf },
        body: JSON.stringify({ t: K, cli: CLI, tie: TIE, docs: m, imp: imp, fec: $('fec').value, cta: $('cta').value.trim() }) })
        .then(function (r) { return r.json(); }).then(function (d) {
          if (d.error) { window.erpPregunta(d.error, true); return; }
          window.erpPregunta(f.dataset.msgOk + ': ' + eu(d.imp) + ' € (' + d.n + ')', true).then(function () { $('cli').value = String(CLI); entra(); });
        }).catch(function () {});
    });
  });
})();
</script><?php finestra_fi(); foot();
