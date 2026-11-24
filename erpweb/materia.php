<?php
// Magatzem > Magatzem (com FACWIN Alm2: «matèries en ús»), 24/11/2026 (l'usuari): pantalla tàctil de l'obrador.
//   OBRIR UN ENVÀS de matèria: s'escriu (o es llegeix amb el lector) l'etiqueta de la línia de l'albarà de compra «CLAU.LÍNIA» (p. ex. A123.2),
//   o es toca la línia a la llista d'albarans de compra recents. Surt el lot i la caducitat (taula lotes: lin_clave = albarà, lin_nl = línia);
//   si el lot està CADUCAT, avisa (com FACWIN) i cal confirmar-ho.
//   MATÈRIES EN ÚS: els envasos oberts i actius (taula materia, com MATERIA de FACWIN); ACABAT = l'envàs s'ha acabat (deixa d'estar actiu).
//   Si s'ha entrat a l'Obrador amb un obrador (proveïdor d'obrador), només surten les seves matèries en ús.
//   Base de la traçabilitat (Fase 2): de quin lot de proveïdor surt cada fabricació.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/obrador.php';
require_login();
$any = any_actual();

function mat_taula(): void {
    if (!empty($_SESSION['materia_ok'])) return;
    ex('CREATE TABLE IF NOT EXISTS materia (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, art INT NOT NULL, des VARCHAR(35) NULL, alb_any SMALLINT NOT NULL, alb_clave VARCHAR(12) NOT NULL,
        lin_num INT NOT NULL, prov INT NULL, lot VARCHAR(35) NULL, cad DATE NULL, env DECIMAL(15,4) NULL, alm INT NULL, obr INT NULL, obert DATETIME NULL, treb INT NULL,
        actiu TINYINT(1) NOT NULL DEFAULT 1, tancat DATETIME NULL, KEY k_actiu (actiu, art), KEY k_alb (alb_any, alb_clave, lin_num)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $_SESSION['materia_ok'] = 1;
}
/** Línia d'un albarà de compra amb el seu lot i caducitat (si n'hi ha a la taula lotes). */
function mat_linia(int $y, string $k, int $n): ?array {
    return q1('SELECT l.`any` y, l.lin_clave k, l.lin_num n, l.lin_art a, l.lin_des d, l.lin_env env, l.lin_can can, l.lin_alm alm, c.alb_fec f, c.alb_cli p, v.g_des pd,
                      t.lin_lot lot, t.lin_fec cad
               FROM albml l JOIN albmc c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave LEFT JOIN proveed v ON v.g_cod = c.alb_cli
               LEFT JOIN lotes t ON t.lin_any = CAST(l.`any` AS CHAR) AND t.lin_clave = l.lin_clave AND (t.lin_nl = l.lin_num OR (t.lin_nl IS NULL AND t.lin_art = l.lin_art))
               WHERE l.`any` = ? AND l.lin_clave = ? AND l.lin_num = ? LIMIT 1', [$y, $k, $n]);
}
$obr = (int)($_SESSION['obr'] ?? 0); $obrRow = $obr ? prov_obrador($obr) : null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    try {
        mat_taula();
        $f = (string)($_GET['f'] ?? '');
        if ($f === 'llista') {          // matèries en ús (de l'obrador, si se n'ha triat un en entrar)
            json_out(['ok' => 1, 'ls' => q('SELECT m.id, m.obert, m.art a, m.des d, m.lot, m.cad, m.env, m.alb_any y, m.alb_clave k, m.lin_num n, v.g_des pd, m.alm
                FROM materia m LEFT JOIN proveed v ON v.g_cod = m.prov WHERE m.actiu = 1' . ($obrRow ? ' AND (m.obr = ? OR m.obr IS NULL)' : '') . ' ORDER BY m.obert, m.art', $obrRow ? [$obr] : [])]);
        }
        if ($f === 'albarans') {        // línies d'albarans de compra recents (no les de fabricació, sèrie F), per obrir-ne un envàs
            $q = trim((string)($_POST['q'] ?? '')); $w = ["c.`any` = ?", "c.alb_serie <> 'F'", 'COALESCE(l.lin_can, 0) > 0', 'l.lin_art IS NOT NULL']; $p = [$any];
            if ($q !== '') { $w[] = '(l.lin_des LIKE ? OR v.g_des LIKE ? OR l.lin_art = ? OR l.lin_clave = ?)'; array_push($p, "%$q%", "%$q%", (int)$q, strtoupper($q)); }
            else { $w[] = 'c.alb_fec >= ?'; $p[] = date('Y-m-d', strtotime('-45 days')); }
            json_out(['ok' => 1, 'ls' => q('SELECT l.`any` y, l.lin_clave k, l.lin_num n, c.alb_serie s, c.alb_num nd, c.alb_fec f, v.g_des pd, l.lin_art a, l.lin_des d, l.lin_env env, l.lin_can can, t.lin_lot lot, t.lin_fec cad,
                (SELECT COUNT(*) FROM materia m WHERE m.alb_any = l.`any` AND m.alb_clave = l.lin_clave AND m.lin_num = l.lin_num) oberts
                FROM albml l JOIN albmc c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave LEFT JOIN proveed v ON v.g_cod = c.alb_cli
                LEFT JOIN lotes t ON t.lin_any = CAST(l.`any` AS CHAR) AND t.lin_clave = l.lin_clave AND (t.lin_nl = l.lin_num OR (t.lin_nl IS NULL AND t.lin_art = l.lin_art))
                WHERE ' . implode(' AND ', $w) . ' ORDER BY c.alb_fec DESC, l.lin_clave, l.lin_num LIMIT 150', $p)]);
        }
        if ($f === 'etiqueta') {        // l'etiqueta «CLAU.LÍNIA» (com FACWIN): la línia, amb lot i caducitat
            $c = strtoupper(trim((string)($_POST['codi'] ?? '')));
            if (!preg_match('/^([A-Z0-9]+)[.\-\/ ]+(\d+)$/', $c, $m)) throw new RuntimeException("L'etiqueta ha de ser CLAU.LÍNIA de l'albarà de compra (p. ex. A123.2).");
            $l = mat_linia($any, $m[1], (int)$m[2]) ?? mat_linia($any - 1, $m[1], (int)$m[2]);
            if (!$l) throw new RuntimeException("No hi ha cap línia d'albarà de compra amb aquesta etiqueta.");
            json_out(['ok' => 1, 'l' => $l]);
        }
        if ($f === 'obrir') {           // obrir l'envàs: queda EN ÚS
            $y = (int)($_POST['y'] ?? 0); $k = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['k'] ?? ''))); $n = (int)($_POST['n'] ?? 0);
            $l = mat_linia($y, $k, $n); if (!$l) throw new RuntimeException("No hi ha cap línia d'albarà de compra amb aquesta etiqueta.");
            $alm = $obrRow && $obrRow['alm'] ? $obrRow['alm'] : (int)($l['alm'] ?? 0);
            ex('INSERT INTO materia (art, des, alb_any, alb_clave, lin_num, prov, lot, cad, env, alm, obr, obert, treb, actiu) VALUES (?,?,?,?,?,?,?,?,?,?,?, NOW(), ?, 1)',
               [(int)$l['a'], mb_substr((string)$l['d'], 0, 35), $y, $k, $n, (int)$l['p'] ?: null, $l['lot'] ?: null, $l['cad'] ?: null, $l['env'] !== null ? (float)$l['env'] : null, $alm ?: null,
                $obrRow ? $obr : null, !empty($_SESSION['treb']) ? (int)$_SESSION['treb'] : null]);
            registre('materia_obrir', "{$l['d']} · $k.$n" . ($l['lot'] ? " · lot {$l['lot']}" : '') . ($l['cad'] && $l['cad'] < date('Y-m-d') ? ' · CADUCAT' : ''));
            json_out(['ok' => 1, 'msg' => t('Envàs obert') . ': ' . trim((string)$l['d'])]);
        }
        if ($f === 'tancar') {          // ACABAT: l'envàs s'ha acabat
            ex('UPDATE materia SET actiu = 0, tancat = NOW() WHERE id = ? AND actiu = 1', [(int)($_POST['id'] ?? 0)]);
            json_out(['ok' => 1, 'msg' => t('Envàs acabat')]);
        }
        json_out(['error' => 'f?']);
    } catch (Throwable $e) { error_log('erpweb materia: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
head('Magatzem');
?>
<div class="obpos obmat inici" id="omat" data-avui="<?= date('Y-m-d') ?>" data-msg-cad="<?= h(t('ATENCIÓ: aquest lot està CADUCAT (%s). Obrir-lo igualment?')) ?>"
  data-msg-obrir="<?= h(t('Obrir un envàs de «%s»?')) ?>" data-msg-tancar="<?= h(t('S\'ha acabat l\'envàs de «%s»?')) ?>" data-msg-ja="<?= h(t('Ja n\'hi ha %n d\'aquesta línia obert(s).')) ?>">
 <div class="obinici">
  <div class="mcap">
   <b><?= h(t('Matèries en ús')) ?></b><?= $obrRow ? '<span class="mobr">🏭 ' . h($obrRow['des']) . ($obrRow['alm'] ? ' · ' . h(t('Magatzem')) . ' ' . $obrRow['alm'] . ($obrRow['almd'] !== '' ? ' ' . h($obrRow['almd']) : '') : '') . '</span>' : '' ?>
   <label class="meti"><?= h(t('Etiqueta')) ?> <input type="text" id="mEti" placeholder="A123.2" autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus></label>
   <button type="button" class="fx" id="mEtiOk"><span class="ic">🔎</span><?= h(t('OBRIR')) ?></button>
  </div>
  <div class="mcols">
   <div class="obllista grans"><table><thead><tr><th><?= h(t('Obert')) ?></th><th><?= h(t('Matèria')) ?></th><th><?= h(t('Lot')) ?></th><th><?= h(t('Caducitat')) ?></th><th><?= h(t('Albarà')) ?></th></tr></thead><tbody id="mUs"></tbody></table></div>
   <div class="mdreta">
    <div class="mcerca"><b><?= h(t('Albarans de compra')) ?></b><input type="search" id="mQ" placeholder="<?= h(t('Buscar matèria, proveïdor o albarà...')) ?>" autocomplete="off"></div>
    <div class="obllista"><table><thead><tr><th><?= h(t('Data')) ?></th><th><?= h(t('Albarà')) ?></th><th><?= h(t('Matèria')) ?></th><th><?= h(t('Lot')) ?></th><th class="n"><?= h(t('Env.')) ?></th></tr></thead><tbody id="mAlb"></tbody></table></div>
   </div>
  </div>
  <div class="obbar">
   <button type="button" class="fx" id="mAvall"><span class="ic">⬇️</span></button><button type="button" class="fx" id="mAmunt"><span class="ic">⬆️</span></button>
   <button type="button" class="fx vermell" id="mTancar"><span class="ic">📭</span><?= h(t('ACABAT')) ?></button>
   <button type="button" class="fx" id="mRefresca"><span class="ic">🔄</span><?= h(t('REFRESCAR')) ?></button>
   <button type="button" class="fx" id="mSortir"><span class="ic">🚪</span><?= h(t('SORTIR')) ?></button>
  </div>
 </div>
 <p class="obavis" id="obavis" role="status"></p>
</div>
<style>
.obmat .obinici{flex:1;min-height:0;display:flex;flex-direction:column;gap:6px}
.obmat .mcap{display:flex;align-items:center;gap:12px;flex-wrap:wrap;font:600 17px system-ui;padding:2px 4px}
.obmat .mcap>b{font-size:20px;color:#a0522d}.obmat .mobr{color:#555;font-size:15px}
.obmat .meti{margin-left:auto;display:flex;align-items:center;gap:6px}.obmat .meti input{font:700 22px system-ui;width:9em;padding:6px 8px;text-transform:uppercase}
.obmat .mcap .fx{min-width:110px;min-height:54px}
.obmat .mcols{flex:1;min-height:0;display:grid;grid-template-columns:1.2fr 1fr;gap:8px}
.obmat .mdreta{display:flex;flex-direction:column;gap:4px;min-height:0}.obmat .mdreta .obllista{flex:1}
.obmat .mcerca{display:flex;align-items:center;gap:8px}.obmat .mcerca input{flex:1;font-size:17px;padding:6px 8px}
.obmat tr.jaobert td{color:#2e7d32}
.obmat tr.cad td{color:#b3261e;font-weight:700}.obmat tr.on.cad td{color:#fff}   /* caducat: sempre en vermell (encara que ja estigui obert) */
.obmat .obbar .vermell{color:#b3261e}
@media (max-width:900px){.obmat .mcols{grid-template-columns:1fr}}
</style>
<form id="fob" method="post" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"></form>
<script>
(function () {
  'use strict';
  var arrel = document.getElementById('omat'), D = arrel.dataset, $ = function (i) { return document.getElementById(i); }, es = document.documentElement.lang === 'es';
  var us = [], usSel = -1, albs = [], AVUI = D.avui;
  function avis(t, err) { var a = $('obavis'); a.textContent = t || ''; a.className = 'obavis' + (err ? ' err' : ''); }
  function post(f, dades) { var fd = new FormData($('fob')); Object.keys(dades || {}).forEach(function (k) { fd.append(k, dades[k]); });
    return fetch('materia.php?f=' + f, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { try { top.__deixaSortir(); } catch (x) {} top.location = 'login.php'; return '{}'; } return r.text(); })
      .then(function (t) { try { return JSON.parse(t); } catch (e) { return { error: t || 'Error' }; } }, function () { return { error: es ? 'Sin conexión con el servidor.' : 'Sense connexió amb el servidor.' }; }); }
  function pregunta(t) { return window.erpPregunta ? window.erpPregunta(t) : Promise.resolve(confirm(t)); }
  function td(tr, v, cls) { var c = document.createElement('td'); c.textContent = v == null ? '' : v; if (cls) c.className = cls; tr.appendChild(c); return c; }
  function dma(f) { return f ? String(f).slice(0, 10).split('-').reverse().join('/') : ''; }
  function q3(x) { x = +x || 0; return x ? String(Math.round(x * 1000) / 1000).replace('.', ',') : ''; }
  function caducat(c) { return c && String(c).slice(0, 10) < AVUI; }
  function carregaUs() { return post('llista').then(function (d) { if (d.error) { avis(d.error, true); return; } us = d.ls || []; if (usSel >= us.length) usSel = us.length - 1; pintaUs(); }); }
  function pintaUs() { var tb = $('mUs'); tb.innerHTML = '';
    us.forEach(function (m, i) { var tr = document.createElement('tr'); tr.dataset.i = i; tr.className = (i === usSel ? 'on ' : '') + (caducat(m.cad) ? 'cad' : '');
      td(tr, dma(m.obert) + ' ' + String(m.obert || '').slice(11, 16)); td(tr, m.d); td(tr, m.lot || '—'); td(tr, m.cad ? dma(m.cad) + (caducat(m.cad) ? ' ⚠' : '') : ''); td(tr, m.k + '.' + m.n); tb.appendChild(tr); });
    if (!us.length) { var tr = document.createElement('tr'); td(tr, es ? 'Ninguna materia en uso.' : 'Cap matèria en ús.').colSpan = 5; tb.appendChild(tr); } }
  function carregaAlb() { return post('albarans', { q: $('mQ').value.trim() }).then(function (d) { if (d.error) { avis(d.error, true); return; } albs = d.ls || []; pintaAlb(); }); }
  function pintaAlb() { var tb = $('mAlb'); tb.innerHTML = '';
    albs.forEach(function (l, i) { var tr = document.createElement('tr'); tr.dataset.i = i; tr.className = (caducat(l.cad) ? 'cad ' : '') + (+l.oberts ? 'jaobert' : '');
      tr.title = (l.pd || '') + (l.cad ? ' · ' + (es ? 'cad. ' : 'cad. ') + dma(l.cad) : '');
      td(tr, dma(l.f)); td(tr, l.k + '.' + l.n); td(tr, l.d + (+l.oberts ? ' ✔' : '')); td(tr, l.lot || ''); td(tr, q3(l.env), 'n'); tb.appendChild(tr); });
    if (!albs.length) { var tr = document.createElement('tr'); td(tr, es ? 'Ningún albarán de compra.' : 'Cap albarà de compra.').colSpan = 5; tb.appendChild(tr); } }
  // obrir un envàs (des de l'etiqueta o de la llista d'albarans); si el lot està caducat, cal confirmar-ho (com FACWIN)
  function obrir(l) {
    var pas = caducat(l.cad) ? pregunta(D.msgCad.replace('%s', dma(l.cad))) : pregunta(D.msgObrir.replace('%s', l.d) + (+l.oberts ? '\n' + D.msgJa.replace('%n', l.oberts) : ''));
    pas.then(function (si) { if (!si) return;
      post('obrir', { y: l.y, k: l.k, n: l.n }).then(function (d) { if (d.error) { avis(d.error, true); return; } avis(d.msg); $('mEti').value = ''; usSel = -1; carregaUs(); carregaAlb(); $('mEti').focus(); }); }); }
  function etiqueta() { var c = $('mEti').value.trim(); if (!c) return;
    post('etiqueta', { codi: c }).then(function (d) { if (d.error) { avis(d.error, true); $('mEti').select(); return; } obrir(d.l); }); }
  $('mEtiOk').addEventListener('click', etiqueta);
  $('mEti').addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); etiqueta(); } });   // lector de codis: escriu i fa Enter
  $('mAlb').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-i]'); if (tr) obrir(albs[+tr.dataset.i]); });
  var tq; $('mQ').addEventListener('input', function () { clearTimeout(tq); tq = setTimeout(carregaAlb, 300); });
  $('mUs').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-i]'); if (!tr) return; usSel = +tr.dataset.i; pintaUs(); });
  $('mAmunt').addEventListener('click', function () { if (usSel > 0) { usSel--; pintaUs(); } });
  $('mAvall').addEventListener('click', function () { if (usSel < us.length - 1) { usSel++; pintaUs(); } });
  $('mTancar').addEventListener('click', function () { var m = us[usSel]; if (!m) { avis(es ? 'Toca primero la materia que se ha acabado.' : "Toca primer la matèria que s'ha acabat.", true); return; }
    pregunta(D.msgTancar.replace('%s', m.d)).then(function (si) { if (!si) return; post('tancar', { id: m.id }).then(function (d) { if (d.error) { avis(d.error, true); return; } avis(d.msg); usSel = -1; carregaUs(); }); }); });
  $('mRefresca').addEventListener('click', function () { carregaUs(); carregaAlb(); });
  $('mSortir').addEventListener('click', function () { location = 'inici.php'; });
  carregaUs(); carregaAlb();
})();
</script>
<?php foot();
