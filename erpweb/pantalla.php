<?php
// 2.303 (02/12/2026, l'usuari: «una pantalla que le daremos una dirección fija, por ejemplo dominio/pantalla/oficina»):
// PANTALLA DEL DIA A DIA de les botigues, a una adreça fixa (/pantalla/oficina, regla al .htaccess de l'arrel) per tenir-la oberta
// en una tele o un ordinador. L'usuari va triar: Vendes del dia + Encàrrecs del dia + Avisos i incidències, i que la vegi
// QUALSEVOL que tingui l'enllaç (sense clau). Per això no surten telèfons, imports d'encàrrecs ni noms sencers dels clients.
//   - Vendes d'avui per botiga (t21cab): import, tiquets, darrer tiquet i comparació amb el mateix dia de la setmana passada fins a la mateixa hora.
//   - Encàrrecs d'avui i de demà (t71enc): pendents / preparats (enc_alb) / servits (tpv_tic) per botiga i els pendents d'avui per hora.
//   - Avisos: Z d'ahir que no consta, diades/ofertes a prop del màxim (art_control), incidències urgents i importants obertes (incid_treb).
//   - Es refresca sola cada minut (?f=dades torna el JSON).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/artcontrol.php';

const PANTALLES = ['oficina' => 'Oficina'];
$v = strtolower((string)($_GET['v'] ?? 'oficina'));
if (!isset(PANTALLES[$v])) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('Aquesta pantalla no existeix.'); }

$e2 = fn($x) => number_format((float)$x, 2, ',', '.');
/** «9:05», «09:05:33» → minuts del dia (o null). */
function pt_min(string $h): ?int { return preg_match('/^(\d{1,2}):(\d{2})/', trim($h), $m) ? (int)$m[1] * 60 + (int)$m[2] : null; }

function pt_dades(): array {
    global $e2;
    $avui = date('Y-m-d'); $dema = date('Y-m-d', strtotime('+1 day')); $ahir = date('Y-m-d', strtotime('-1 day')); $set = date('Y-m-d', strtotime('-7 days'));
    $ara = (int)date('G') * 60 + (int)date('i');
    $noms = []; try { foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $noms[(int)$r['em_cod']] = trim((string)$r['em_nom']); } catch (Throwable $x) {}
    $nomB = fn(int $t) => ($noms[$t] ?? '') !== '' ? $noms[$t] : 'Botiga ' . $t;

    // ---- VENDES ----
    $bots = [];
    try { foreach (q('SELECT DISTINCT tienda FROM t21cab WHERE tienda > 0 AND tpv_fec BETWEEN ? AND ? ORDER BY 1', [date('Y-m-d', strtotime('-14 days')), $avui]) as $r) $bots[(int)$r['tienda']] = true; }
    catch (Throwable $x) { error_log('pantalla vendes: ' . $x->getMessage()); }
    $ven = []; foreach (array_keys($bots) as $t) $ven[$t] = ['t' => $t, 'n' => $nomB($t), 'imp' => 0.0, 'tiq' => 0, 'ult' => '', 'ant' => 0.0];
    try {
        foreach (q('SELECT tienda, COUNT(*) n, SUM(COALESCE(tpv_tot, 0)) t, MAX(tpv_hor) u FROM t21cab WHERE tpv_fec = ? AND tienda > 0 GROUP BY tienda', [$avui]) as $r) {
            $t = (int)$r['tienda']; $ven[$t] ??= ['t' => $t, 'n' => $nomB($t), 'imp' => 0.0, 'tiq' => 0, 'ult' => '', 'ant' => 0.0];
            $ven[$t]['imp'] = (float)$r['t']; $ven[$t]['tiq'] = (int)$r['n']; $ven[$t]['ult'] = substr(trim((string)$r['u']), 0, 5);
        }
        // el mateix dia de la setmana passada, fins a la mateixa hora
        foreach (q('SELECT tienda, tpv_hor h, COALESCE(tpv_tot, 0) t FROM t21cab WHERE tpv_fec = ? AND tienda > 0', [$set]) as $r) {
            $t = (int)$r['tienda']; if (!isset($ven[$t])) continue;
            $m = pt_min((string)$r['h']); if ($m !== null && $m <= $ara) $ven[$t]['ant'] += (float)$r['t'];
        }
    } catch (Throwable $x) { error_log('pantalla vendes: ' . $x->getMessage()); }
    ksort($ven);
    $tot = ['imp' => 0.0, 'tiq' => 0, 'ant' => 0.0];
    $vo = [];
    foreach ($ven as $r) {
        $tot['imp'] += $r['imp']; $tot['tiq'] += $r['tiq']; $tot['ant'] += $r['ant'];
        $vo[] = ['t' => $r['t'], 'n' => $r['n'], 'imp' => $e2($r['imp']), 'tiq' => $r['tiq'], 'mit' => $r['tiq'] ? $e2($r['imp'] / $r['tiq']) : '', 'ult' => $r['ult'],
                 'ant' => $e2($r['ant']), 'pc' => $r['ant'] > 0 ? round(($r['imp'] - $r['ant']) / $r['ant'] * 100) : null];
    }
    $to = ['imp' => $e2($tot['imp']), 'tiq' => $tot['tiq'], 'ant' => $e2($tot['ant']), 'pc' => $tot['ant'] > 0 ? round(($tot['imp'] - $tot['ant']) / $tot['ant'] * 100) : null];

    // ---- ENCÀRRECS (avui i demà) ----
    $hiHaEncAlb = false; try { $hiHaEncAlb = (bool)q1("SELECT 1 x FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'enc_alb'"); } catch (Throwable $x) {}
    $enc = []; $pend = [];
    try {
        $sql = 'SELECT e.tienda, e.tpv_fec f, e.tpv_hor h, e.tpv_nomc nc, (CASE WHEN COALESCE(e.tpv_tic, \'\') <> \'\' THEN 1 ELSE 0 END) ser, '
             . ($hiHaEncAlb ? '(CASE WHEN a.alb_num IS NOT NULL THEN 1 ELSE 0 END)' : '0') . ' prep,
                (SELECT COUNT(*) FROM t71encl l WHERE l.tienda = e.tienda AND l.`any` = e.`any` AND l.tpv_doc = e.tpv_doc) nl
                FROM t71enc e '
             . ($hiHaEncAlb ? 'LEFT JOIN enc_alb x ON x.tienda = e.tienda AND x.`any` = e.`any` AND x.tpv_doc = e.tpv_doc LEFT JOIN albcab a ON a.`any` = x.alb_any AND a.alb_clave = x.alb_clave ' : '')
             . 'WHERE e.tpv_fec IN (?, ?) AND e.tienda > 0 ORDER BY e.tienda, e.tpv_hor IS NULL, e.tpv_hor';
        foreach (q($sql, [$avui, $dema]) as $r) {
            $t = (int)$r['tienda']; $d = (string)$r['f'] === $avui ? 'avui' : 'dema';
            $enc[$t] ??= ['t' => $t, 'n' => $nomB($t), 'avui' => ['p' => 0, 'pr' => 0, 's' => 0], 'dema' => ['p' => 0, 'pr' => 0, 's' => 0]];
            $k = $r['ser'] ? 's' : ($r['prep'] ? 'pr' : 'p'); $enc[$t][$d][$k]++;
            if ($d === 'avui' && $k !== 's') {
                $nom = trim((string)$r['nc']); $nom = $nom === '' ? '—' : (string)strtok($nom, ' ');   // només el primer nom (pantalla oberta a tothom)
                $pend[] = ['h' => substr(trim((string)$r['h']), 0, 5), 'b' => $nomB($t), 'c' => mb_substr($nom, 0, 18), 'nl' => (int)$r['nl'], 'pr' => (int)$r['prep']];
            }
        }
    } catch (Throwable $x) { error_log('pantalla encarrecs: ' . $x->getMessage()); }
    ksort($enc);
    usort($pend, fn($a, $b) => [$a['h'] === '' ? '99' : $a['h'], $a['b']] <=> [$b['h'] === '' ? '99' : $b['h'], $b['b']]);

    // ---- AVISOS ----
    $av = [];   // ['n' => nivell (u urgent, i important, a avís), 'tx' => text]
    // Z d'ahir: botigues que van vendre ahir i no en consta el tancament
    try {
        $ambZ = array_map('intval', array_column(q('SELECT DISTINCT tienda FROM t24cie WHERE num_fec = ?', [$ahir]), 'tienda'));
        foreach (q('SELECT tienda, COUNT(*) n FROM t21cab WHERE tpv_fec = ? AND tienda > 0 GROUP BY tienda', [$ahir]) as $r)
            if (!in_array((int)$r['tienda'], $ambZ, true)) $av[] = ['n' => 'i', 'tx' => $nomB((int)$r['tienda']) . ': no consta el tancament de caixa (Z) d\'ahir (' . (int)$r['n'] . ' tiquets).'];
    } catch (Throwable $x) { error_log('pantalla Z: ' . $x->getMessage()); }
    // diades i ofertes amb quantitat màxima
    try {
        foreach (q("SELECT c.art_cod, c.tipus, c.fec1, c.fec2, c.maxim, a.art_des FROM art_control c LEFT JOIN articles a ON a.art_cod = c.art_cod
                    WHERE c.tipus IN ('D', 'O') AND c.fec1 <= ? AND (c.fec2 IS NULL OR c.fec2 >= ?) AND COALESCE(c.maxim, 0) > 0", [$avui, $avui]) as $r) {
            $p = actl_portat((int)$r['art_cod'], (string)$r['fec1'], (string)($r['fec2'] ?: '2100-12-31'));
            $mx = (float)$r['maxim']; $q = $mx - $p['tot']; $pc = $p['tot'] / $mx;
            $fq = fn($x) => abs($x - round($x)) < 0.0005 ? number_format($x, 0, ',', '.') : number_format($x, 1, ',', '.');
            $tx = ($r['tipus'] === 'D' ? 'Diada' : 'Oferta') . ' ' . trim((string)$r['art_des']) . ': ' . $fq($p['tot']) . ' de ' . $fq($mx)
                . ($q > 0 ? ' · en queden ' . $fq($q) : ' · ja s\'ha arribat al màxim');
            $av[] = ['n' => $pc >= 1 ? 'u' : ($pc >= 0.9 ? 'i' : 'a'), 'tx' => $tx];
        }
    } catch (Throwable $x) { error_log('pantalla diades: ' . $x->getMessage()); }
    // incidències urgents i importants obertes (Treballadors › Incidències)
    try {
        foreach (q("SELECT conc, nom, descr FROM incid_treb WHERE conc IN ('urg', 'imp') AND data_ini <= ? AND (data_fi IS NULL OR data_fi >= ?) ORDER BY conc = 'imp', data_ini DESC LIMIT 12", [$avui, $avui]) as $r) {
            $d = trim(preg_replace('/\s+/', ' ', (string)$r['descr'])); if (mb_strlen($d) > 90) $d = mb_substr($d, 0, 88) . '…';
            $av[] = ['n' => $r['conc'] === 'urg' ? 'u' : 'i', 'tx' => trim((string)$r['nom']) . ': ' . $d];
        }
    } catch (Throwable $x) { /* sense taula d'incidències: res */ }
    usort($av, fn($a, $b) => strpos('uia', $a['n']) <=> strpos('uia', $b['n']));

    $dies = ['diumenge', 'dilluns', 'dimarts', 'dimecres', 'dijous', 'divendres', 'dissabte'];
    return ['ok' => 1, 'ara' => date('H:i'), 'avui' => $dies[(int)date('w')] . ' ' . date('d/m/Y'), 'setd' => $dies[(int)date('w')] . ' ' . date('d/m', strtotime($set)),
            'v' => $vo, 'vt' => $to, 'e' => array_values($enc), 'ep' => array_slice($pend, 0, 40), 'epn' => count($pend), 'av' => $av];
}

if (($_GET['f'] ?? '') === 'dades') {
    try { json_out(pt_dades()); }
    catch (Throwable $e) { error_log('erpweb pantalla: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : 'No es poden llegir les dades.']); }
}

$emp = ''; try { $emp = trim((string)(q1('SELECT em_nom FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')])['em_nom'] ?? '')); } catch (Throwable $e) {}
?><!doctype html>
<html lang="ca" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Pantalla <?= h(PANTALLES[$v]) ?> · fleca360</title>
<style>
*{box-sizing:border-box}
html,body{margin:0;height:100%;background:#f4f1ea;color:#000;font:16px/1.3 system-ui,"Segoe UI",Arial,sans-serif}
body{display:flex;flex-direction:column;font-size:clamp(14px,1.15vw,24px)}
header{display:flex;align-items:center;gap:1em;padding:.5em 1em;background:#fff;border-bottom:3px solid #e07b00}
header h1{margin:0;font-size:1.5em}
header .emp{font-weight:600}
header .esp{flex:1}
header .hora{font-size:2em;font-weight:700;font-variant-numeric:tabular-nums}
button{font:inherit;color:#000;background:#fff;border:2px solid #555;border-radius:8px;padding:.25em .7em;cursor:pointer;font-weight:700}
button:hover{background:#ffe8c7}
main{flex:1;display:grid;grid-template-columns:1fr 1fr;grid-template-rows:auto 1fr;gap:.8em;padding:.8em;min-height:0}
section{background:#fff;border-radius:12px;box-shadow:0 1px 4px #0002;padding:.6em .9em;min-height:0;overflow:auto}
section h2{margin:0 0 .4em;font-size:1.2em;display:flex;gap:.6em;align-items:baseline}
section h2 small{font-weight:400;font-size:.75em;color:#333}
#sven{grid-column:1/3}
.tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(13em,1fr));gap:.6em}
.tile{border:2px solid #ddd;border-radius:10px;padding:.5em .7em;background:#fffdf8}
.tile.tot{border-color:#e07b00;background:#fff3e0}
.tile .bn{font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tile .imp{font-size:2em;font-weight:800;font-variant-numeric:tabular-nums}
.tile .det{font-size:.85em}
.pc{font-weight:700;padding:0 .3em;border-radius:4px}
.pc.up{background:#d6f5d6}.pc.dn{background:#ffd6d6}
table{border-collapse:collapse;width:100%}
th,td{padding:.25em .4em;border-bottom:1px solid #e5e5e5;text-align:left}
th{font-size:.85em}
td.n,th.n{text-align:right;font-variant-numeric:tabular-nums}
.chip{display:inline-block;min-width:2em;text-align:center;border-radius:6px;font-weight:700;padding:0 .3em}
.cp{background:#cfe3ff}.cpr{background:#ffe0b3}.cs{background:#d6f5d6}
.pend{margin-top:.6em}
.pend td.h{font-weight:700;font-variant-numeric:tabular-nums;width:4em}
.av{list-style:none;margin:0;padding:0}
.av li{padding:.4em .6em;border-radius:8px;margin-bottom:.35em;border-left:8px solid #999}
.av li.u{background:#ffd6d6;border-color:#c00}
.av li.i{background:#ffe4c4;border-color:#e07b00}
.av li.a{background:#fff6c2;border-color:#c9a400}
.buit{color:#333;font-style:italic}
#err{color:#900;font-weight:700}
dialog{max-width:40em;border:2px solid #555;border-radius:12px;color:#000}
dialog h3{margin-top:0}
@media (max-width:800px){main{grid-template-columns:1fr}#sven{grid-column:auto}}
</style></head><body>
<header>
 <h1>📊 <?= h(PANTALLES[$v]) ?></h1>
 <span class="emp"><?= h($emp) ?></span>
 <span id="dia"></span>
 <span class="esp"></span>
 <span id="err" role="status"></span>
 <span id="act"></span>
 <span class="hora" id="hora"></span>
 <button type="button" id="bfull" title="Pantalla completa">⛶</button>
 <button type="button" id="binf" title="Què ensenya aquesta pantalla">INF</button>
</header>
<main>
 <section id="sven"><h2>Vendes d'avui <small id="vsub"></small></h2><div class="tiles" id="ven"></div></section>
 <section><h2>Encàrrecs <small><span class="chip cp">pendents</span> <span class="chip cpr">preparats</span> <span class="chip cs">servits</span></small></h2><div id="enc"></div></section>
 <section><h2>Avisos</h2><ul class="av" id="av"></ul></section>
</main>
<dialog id="dinf">
 <h3>Pantalla <?= h(PANTALLES[$v]) ?></h3>
 <p><b>Vendes d'avui</b>: el que porta venut cada botiga avui (tiquets de la caixa), quants tiquets, el tiquet mitjà i a quina hora va ser l'últim.
 El percentatge compara amb el mateix dia de la setmana passada <b>fins a la mateixa hora</b> (verd = més, vermell = menys).</p>
 <p><b>Encàrrecs</b>: d'avui i de demà per botiga, pendents, preparats (amb albarà de l'obrador) i servits. A sota, els pendents d'avui per hora.
 Només surt el primer nom del client: aquesta pantalla la pot veure qualsevol que tingui l'enllaç.</p>
 <p><b>Avisos</b>: botigues que ahir van vendre i no consten el tancament (Z), diades i ofertes a prop de la quantitat màxima,
 i les incidències <b>urgents</b> i <b>importants</b> obertes (Treballadors › Incidències).</p>
 <p>Es refresca sola cada minut. ⛶ = pantalla completa.</p>
 <p><button type="button" onclick="this.closest('dialog').close()">Tancar</button></p>
</dialog>
<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var pc = function (p) { return p == null ? '' : ' <span class="pc ' + (p >= 0 ? 'up' : 'dn') + '">' + (p > 0 ? '+' : '') + p + ' %</span>'; };
  function rellotge() { var d = new Date(); $('hora').textContent = ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }
  function pinta(d) {
    $('dia').textContent = d.avui; $('act').textContent = 'Actualitzat ' + d.ara;
    $('vsub').textContent = 'comparat amb ' + d.setd + ' fins a les ' + d.ara;
    var h = '';
    d.v.forEach(function (b) {
      h += '<div class="tile"><div class="bn">' + esc(b.n) + '</div><div class="imp">' + esc(b.imp) + ' €</div>'
         + '<div class="det">' + b.tiq + ' tiquets' + (b.mit ? ' · mitjana ' + esc(b.mit) + ' €' : '') + (b.ult ? ' · últim ' + esc(b.ult) : '') + '</div>'
         + '<div class="det">setmana passada ' + esc(b.ant) + ' €' + pc(b.pc) + '</div></div>';
    });
    if (d.v.length > 1) h += '<div class="tile tot"><div class="bn">TOTAL</div><div class="imp">' + esc(d.vt.imp) + ' €</div><div class="det">' + d.vt.tiq + ' tiquets</div><div class="det">setmana passada ' + esc(d.vt.ant) + ' €' + pc(d.vt.pc) + '</div></div>';
    $('ven').innerHTML = h || '<p class="buit">Cap botiga amb vendes aquests dies.</p>';
    var ch = function (o) { return '<span class="chip cp">' + o.p + '</span> <span class="chip cpr">' + o.pr + '</span> <span class="chip cs">' + o.s + '</span>'; };
    h = '';
    if (d.e.length) {
      h = '<table><thead><tr><th>Botiga</th><th>Avui</th><th>Demà</th></tr></thead><tbody>';
      d.e.forEach(function (b) { h += '<tr><td>' + esc(b.n) + '</td><td>' + ch(b.avui) + '</td><td>' + ch(b.dema) + '</td></tr>'; });
      h += '</tbody></table>';
    } else h = '<p class="buit">Cap encàrrec per avui ni per demà.</p>';
    if (d.ep.length) {
      h += '<table class="pend"><thead><tr><th>Hora</th><th>Botiga</th><th>Client</th><th class="n">Art.</th><th></th></tr></thead><tbody>';
      d.ep.forEach(function (e) { h += '<tr><td class="h">' + esc(e.h || '—') + '</td><td>' + esc(e.b) + '</td><td>' + esc(e.c) + '</td><td class="n">' + e.nl + '</td><td>' + (e.pr ? '<span class="chip cpr">preparat</span>' : '<span class="chip cp">pendent</span>') + '</td></tr>'; });
      h += '</tbody></table>' + (d.epn > d.ep.length ? '<p class="buit">i ' + (d.epn - d.ep.length) + ' més…</p>' : '');
    }
    $('enc').innerHTML = h;
    $('av').innerHTML = d.av.length ? d.av.map(function (a) { return '<li class="' + a.n + '">' + esc(a.tx) + '</li>'; }).join('') : '<li class="buit" style="border:0">Cap avís. ✔</li>';
  }
  function carrega() {
    fetch('?f=dades', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
      if (d.error) { $('err').textContent = d.error; return; }
      $('err').textContent = ''; pinta(d);
    }).catch(function () { $('err').textContent = 'Sense connexió amb el servidor.'; });
  }
  rellotge(); setInterval(rellotge, 5000);
  carrega(); setInterval(carrega, 60000);
  $('binf').onclick = function () { $('dinf').showModal(); };
  $('bfull').onclick = function () { if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen().catch(function () {}); };
})();
</script>
</body></html>
