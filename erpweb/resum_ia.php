<?php
// 2.635 (10/12/2026, l'usuari: «Resumen del día»): Botigues › Resum del dia amb IA.
// Aquí es calculen les xifres del dia triat (tiquets t21cab/t21lin, Z tancades t24cie, devolucions t73albl) i les del mateix dia de les
// 4 setmanes anteriors; es veuen a la pantalla tal qual i, amb el botó, la IA (inc/ia.php, API de Claude) n'escriu el resum per a l'Oficina.
// La IA NOMÉS rep aquestes xifres ja calculades: no pot consultar ni gravar res a la base, i no se li envien noms de treballadors ni de clients.
// El resum es guarda a la sessió (mateix dia i mateixes xifres = no es torna a pagar).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/ia.php';
$esPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
require_login($esPost);

/** Les xifres del dia $d (AAAA-MM-DD) per botiga, per hores, per articles, Z i devolucions, comparades amb les setmanes anteriors. */
function resum_xifres(string $d): array {
    $r2 = fn($x) => round((float)$x, 2);
    $noms = []; foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $noms[(int)$r['em_cod']] = trim((string)$r['em_nom']);
    $nom = fn(int $t) => ($noms[$t] ?? '') !== '' ? $noms[$t] : 'Botiga ' . $t;
    $dies = []; for ($i = 0; $i <= 4; $i++) $dies[$i] = date('Y-m-d', strtotime("$d -" . (7 * $i) . ' day'));   // 0 = el dia, 1 = fa una setmana...
    $ant = $dies[1];
    $tot = tic_tot();
    // ---- vendes per botiga i dia ----
    $v = [];
    foreach (q("SELECT tienda, tpv_fec f, COUNT(*) n, SUM($tot) t, SUM(CASE WHEN $tot < 0 THEN 1 ELSE 0 END) neg FROM t21cab
                WHERE tienda > 0 AND tpv_fec IN (?, ?, ?, ?, ?) GROUP BY tienda, tpv_fec", array_values($dies)) as $r)
        $v[(int)$r['tienda']][(string)$r['f']] = ['n' => (int)$r['n'], 't' => (float)$r['t'], 'neg' => (int)$r['neg']];
    $botigues = [];
    foreach ($v as $t => $pd) {
        $a = $pd[$d] ?? ['n' => 0, 't' => 0.0, 'neg' => 0]; $s = $pd[$ant] ?? null;
        $prev = array_values(array_filter(array_map(fn($x) => $pd[$x] ?? null, array_slice($dies, 1))));   // només els dies que va obrir
        $botigues[] = ['botiga' => $nom($t), 'codi' => $t,
            'avui' => ['tiquets' => $a['n'], 'vendes' => $r2($a['t']), 'tiquet_mitja' => $a['n'] ? $r2($a['t'] / $a['n']) : 0, 'tiquets_negatius' => $a['neg']],
            'fa_una_setmana' => $s ? ['data' => $ant, 'tiquets' => $s['n'], 'vendes' => $r2($s['t'])] : null,
            'mitjana_4_setmanes' => $prev ? ['dies_oberts' => count($prev), 'tiquets' => round(array_sum(array_column($prev, 'n')) / count($prev)), 'vendes' => $r2(array_sum(array_column($prev, 't')) / count($prev))] : null];
    }
    usort($botigues, fn($x, $y) => $x['codi'] <=> $y['codi']);
    // ---- per hores (totes les botigues), el dia i fa una setmana ----
    $hores = [];
    foreach (q("SELECT tpv_fec f, tpv_hor h, $tot t FROM t21cab WHERE tienda > 0 AND tpv_fec IN (?, ?)", [$d, $ant]) as $r) {
        if (!preg_match('/^(\d{1,2}):/', (string)$r['h'], $m)) continue;
        $h = sprintf('%02d', (int)$m[1]); $k = (string)$r['f'] === $d ? 'avui' : 'fa_una_setmana';
        $hores[$h] ??= ['hora' => "$h:00", 'avui' => ['tiquets' => 0, 'vendes' => 0.0], 'fa_una_setmana' => ['tiquets' => 0, 'vendes' => 0.0]];
        $hores[$h][$k]['tiquets']++; $hores[$h][$k]['vendes'] += (float)$r['t'];
    }
    ksort($hores);
    foreach ($hores as &$x) { $x['avui']['vendes'] = $r2($x['avui']['vendes']); $x['fa_una_setmana']['vendes'] = $r2($x['fa_una_setmana']['vendes']); } unset($x);
    // ---- articles: el dia i fa una setmana (totes les botigues) ----
    $art = [];
    foreach (q('SELECT l.tpv_fec f, l.tpv_art a, MAX(COALESCE(NULLIF(a.art_des, \'\'), l.tpv_des)) d, SUM(COALESCE(l.tpv_can, 0)) q, SUM(COALESCE(l.tpv_imp, 0)) i
                FROM t21lin l LEFT JOIN articles a ON a.art_cod = l.tpv_art WHERE l.tienda > 0 AND l.tpv_fec IN (?, ?) GROUP BY l.tpv_fec, l.tpv_art', [$d, $ant]) as $r) {
        $k = (string)$r['a']; $art[$k] ??= ['article' => trim((string)$r['d']), 'avui' => ['unitats' => 0.0, 'import' => 0.0], 'fa_una_setmana' => ['unitats' => 0.0, 'import' => 0.0]];
        $art[$k][(string)$r['f'] === $d ? 'avui' : 'fa_una_setmana'] = ['unitats' => round((float)$r['q'], 3), 'import' => $r2($r['i'])];
    }
    $mesVenuts = $art; uasort($mesVenuts, fn($x, $y) => $y['avui']['import'] <=> $x['avui']['import']);
    $mesVenuts = array_values(array_filter(array_slice($mesVenuts, 0, 12), fn($x) => $x['avui']['import'] > 0));
    // els que més han canviat (en import) respecte de fa una setmana
    $canvis = array_values($art); usort($canvis, fn($x, $y) => abs($y['avui']['import'] - $y['fa_una_setmana']['import']) <=> abs($x['avui']['import'] - $x['fa_una_setmana']['import']));
    $canvis = array_slice(array_values(array_filter($canvis, fn($x) => abs($x['avui']['import'] - $x['fa_una_setmana']['import']) >= 5)), 0, 10);
    // ---- Z del dia: quadrament (positiu = sobra, negatiu = falta; null = sense comptar) ----
    $zs = []; $ambZ = [];
    foreach (q('SELECT tienda, num_z, num_hor, num_tic, tic_tot, tic_can, tic_cua FROM t24cie WHERE tienda > 0 AND num_fec = ? ORDER BY tienda, num_z', [$d]) as $r) {
        $ambZ[(int)$r['tienda']] = 1;
        $zs[] = ['botiga' => $nom((int)$r['tienda']), 'z' => (int)$r['num_z'], 'hora_tancament' => substr((string)$r['num_hor'], 0, 5), 'tiquets' => (int)$r['num_tic'], 'vendes' => $r2($r['tic_tot']),
                 'quadrament' => (float)$r['tic_can'] != 0.0 ? $r2(-(float)$r['tic_cua']) : null];
    }
    $sensZ = []; foreach ($botigues as $b) if ($b['avui']['tiquets'] > 0 && empty($ambZ[$b['codi']])) $sensZ[] = $b['botiga'];
    // ---- devolucions del dia (albarans de magatzem de les botigues, línies tpv_cli = -1) ----
    $dev = [];
    try {
        foreach (q('SELECT l.tienda, l.tpv_art a, MAX(COALESCE(NULLIF(a.art_des, \'\'), l.tpv_des)) d, SUM(l.tpv_can) q FROM t73albl l LEFT JOIN articles a ON a.art_cod = l.tpv_art
                    WHERE l.tienda > 0 AND l.tpv_fec = ? AND l.tpv_cli = -1 GROUP BY l.tienda, l.tpv_art ORDER BY q DESC', [$d]) as $r)
            if ((float)$r['q'] > 0 && count($dev) < 15) $dev[] = ['botiga' => $nom((int)$r['tienda']), 'article' => trim((string)$r['d']), 'unitats' => round((float)$r['q'], 3)];
    } catch (Throwable $e) { error_log('erpweb resum_ia devolucions: ' . $e->getMessage()); }
    $dt = strtotime($d);
    return ['data' => $d, 'dia_setmana' => ['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', $dt)],
            'total' => ['tiquets' => array_sum(array_map(fn($b) => $b['avui']['tiquets'], $botigues)), 'vendes' => $r2(array_sum(array_map(fn($b) => $b['avui']['vendes'], $botigues))),
                        'vendes_fa_una_setmana' => $r2(array_sum(array_map(fn($b) => $b['fa_una_setmana']['vendes'] ?? 0, $botigues)))],
            'botigues' => $botigues, 'hores' => array_values($hores), 'articles_mes_venuts' => $mesVenuts, 'articles_amb_mes_canvi' => $canvis,
            'z_tancades' => $zs, 'botigues_amb_vendes_sense_z' => $sensZ, 'devolucions' => $dev];
}

$re = '/^\d{4}-\d{2}-\d{2}$/';
$d = (string)($_REQUEST['d'] ?? '');
if (!preg_match($re, $d) || $d > date('Y-m-d')) $d = date('Y-m-d');

// ---- el resum de la IA (POST, JSON) ----
if ($esPost) {
    csrf_check();
    try {
        if (!ia_disponible()) throw new RuntimeException(t('Falta la clau de la IA al servidor (anthropic_api_key a config.local.php).'));
        $x = resum_xifres($d);
        if (!$x['total']['tiquets']) throw new RuntimeException(t('Aquest dia no hi ha tiquets: no hi ha res a resumir.'));
        $hash = md5(json_encode($x) . idioma());
        $c = $_SESSION['resum_ia'][$d] ?? null;
        if ($c && ($c['hash'] ?? '') === $hash && empty($_POST['nou'])) json_out(['ok' => 1] + $c + ['guardat' => 1]);
        session_write_close();   // la IA pot trigar: que no bloquegi les altres pantalles d'aquest usuari
        $r = ia_resum_dia($x, idioma());
        $c = ['hash' => $hash, 'text' => $r['text'], 'cost' => $r['cost'], 'hora' => date('H:i')];
        if (@session_start()) { $_SESSION['resum_ia'] = array_slice([$d => $c] + (array)($_SESSION['resum_ia'] ?? []), 0, 10, true); session_write_close(); }
        json_out(['ok' => 1] + $c);
    } catch (Throwable $e) {
        if (!$e instanceof RuntimeException) error_log('erpweb resum_ia: ' . $e->getMessage() . ' @' . $e->getLine());
        json_out(['error' => t($e instanceof RuntimeException ? $e->getMessage() : 'No s\'ha pogut fer el resum.')]);
    }
}

// ---- pantalla ----
$x = null; $err = '';
try { $x = resum_xifres($d); } catch (Throwable $e) { error_log('erpweb resum_ia: ' . $e->getMessage() . ' @' . $e->getLine()); $err = motivo_bd($e); }
$guardat = $_SESSION['resum_ia'][$d] ?? null;
if ($guardat && $x && ($guardat['hash'] ?? '') !== md5(json_encode($x) . idioma())) $guardat = null;   // les xifres han canviat: cal fer-lo de nou
$e2 = fn($n) => number_format((float)$n, 2, ',', '.');
$pct = fn($a, $b) => (float)$b != 0.0 ? sprintf('%+.0f %%', ((float)$a - (float)$b) / abs((float)$b) * 100) : '';
$titol = 'Resum del dia amb IA';
head($titol);
finestra($titol, 'estadistica', [['exit', 'Sortir', 'href:inici.php']]);
?>
<style>
.resia{max-width:980px}
.resia .fila{display:flex;gap:10px;align-items:end;flex-wrap:wrap}
.resia #text{white-space:pre-wrap;line-height:1.5;font-size:14px;background:#fffdf5;border:1px solid #e3d7b5;border-radius:6px;padding:12px 16px;margin:10px 0;min-height:3em}
.resia #text:empty{display:none}
.resia table{border-collapse:collapse;margin:6px 0 14px;font-variant-numeric:tabular-nums}
.resia th,.resia td{padding:3px 10px;border-bottom:1px solid #ddd;text-align:right}
.resia th:first-child,.resia td:first-child{text-align:left}
.resia .neg{color:#b3261e}.resia .pos{color:#1b7a2c}
</style>
<div class="resia">
<form class="fila" method="get">
  <label class="c"><span><?= h(t('Dia')) ?></span> <input type="date" name="d" value="<?= h($d) ?>" max="<?= date('Y-m-d') ?>" onchange="this.form.submit()"></label>
  <button type="button" class="bcopia" id="bresum"><?= icona_f('estadistica', 16) ?> <?= h(t('Fer el resum amb IA')) ?></button>
  <button type="button" class="bcopia" id="bllegir"<?= $guardat ? '' : ' hidden' ?> title="<?= h(t('Llegir el resum en veu alta (un altre clic el fa callar)')) ?>">🔊 <?= h(t('Escoltar')) ?></button>
  <span class="mut" id="estat"><?= $guardat ? h(sprintf(t('Resum fet a les %s.'), $guardat['hora'])) : '' ?></span>
</form>
<?php if (!ia_disponible()): ?><p class="err"><?= h(t('Falta la clau de la IA al servidor (anthropic_api_key a config.local.php).')) ?></p><?php endif; ?>
<div id="text"><?= $guardat ? h($guardat['text']) : '' ?></div>
<p class="mut"><?= h(t('La IA només rep les xifres d\'aquesta pantalla (sense noms de treballadors ni de clients) i no canvia res del programa. Llegeix-ho com una ajuda: les xifres bones són les de sota.')) ?></p>
<?php if ($err): ?><p class="err"><?= h($err) ?></p>
<?php elseif ($x): ?>
  <h3><?= h(t($x['dia_setmana'])) ?> <?= h(date('d/m/Y', strtotime($d))) ?> · <?= h(t('comparat amb el mateix dia de la setmana passada')) ?></h3>
  <?php if (!$x['botigues']): ?><p><?= h(t('No hi ha Dades entre aquests valors')) ?></p><?php else: ?>
  <table><thead><tr><th><?= h(t('Botiga')) ?></th><th><?= h(t('Tiquets')) ?></th><th><?= h(t('Vendes')) ?></th><th><?= h(t('Tiquet mitjà')) ?></th><th><?= h(t('Fa una setmana')) ?></th><th>%</th><th><?= h(t('Mitjana 4 setmanes')) ?></th></tr></thead><tbody>
  <?php foreach ($x['botigues'] as $b): $s = $b['fa_una_setmana']['vendes'] ?? null; $p = $s !== null ? $pct($b['avui']['vendes'], $s) : ''; ?>
    <tr><td><?= h($b['botiga']) ?></td><td><?= $b['avui']['tiquets'] ?></td><td><?= $e2($b['avui']['vendes']) ?></td><td><?= $e2($b['avui']['tiquet_mitja']) ?></td>
        <td><?= $s !== null ? $e2($s) : '' ?></td><td class="<?= str_starts_with($p, '-') ? 'neg' : 'pos' ?>"><?= h($p) ?></td><td><?= $b['mitjana_4_setmanes'] ? $e2($b['mitjana_4_setmanes']['vendes']) : '' ?></td></tr>
  <?php endforeach; $p = $pct($x['total']['vendes'], $x['total']['vendes_fa_una_setmana']); ?>
    <tr><th><?= h(t('TOTAL')) ?></th><th><?= $x['total']['tiquets'] ?></th><th><?= $e2($x['total']['vendes']) ?></th><th></th><th><?= $e2($x['total']['vendes_fa_una_setmana']) ?></th><th class="<?= str_starts_with($p, '-') ? 'neg' : 'pos' ?>"><?= h($p) ?></th><th></th></tr>
  </tbody></table>
  <?php if ($x['z_tancades']): ?>
  <table><thead><tr><th><?= h(t('Z tancades')) ?></th><th>Z</th><th><?= h(t('Hora')) ?></th><th><?= h(t('Tiquets')) ?></th><th><?= h(t('Vendes')) ?></th><th><?= h(t('Quadrament')) ?></th></tr></thead><tbody>
  <?php foreach ($x['z_tancades'] as $z): ?>
    <tr><td><?= h($z['botiga']) ?></td><td><?= $z['z'] ?></td><td><?= h($z['hora_tancament']) ?></td><td><?= $z['tiquets'] ?></td><td><?= $e2($z['vendes']) ?></td>
        <td class="<?= ($z['quadrament'] ?? 0) < 0 ? 'neg' : '' ?>"><?= $z['quadrament'] === null ? h(t('sense comptar')) : $e2($z['quadrament']) ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php endif; ?>
  <?php if ($x['botigues_amb_vendes_sense_z']): ?><p class="mut"><?= h(t('Amb vendes i sense Z tancada:')) ?> <?= h(implode(', ', $x['botigues_amb_vendes_sense_z'])) ?></p><?php endif; ?>
  <?php endif; ?>
<?php endif; ?>
</div>
<script src="assets/veu.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<script>
(function () {
  var b = document.getElementById('bresum'), out = document.getElementById('text'), est = document.getElementById('estat'), fet = <?= $guardat ? 'true' : 'false' ?>;
  // 2.636: llegir el resum en veu alta (assets/veu.js); si ja parla, el fa callar
  var bl = document.getElementById('bllegir'), ll = <?= json_encode(idioma() === 'ca' ? 'ca-ES' : 'es-ES') ?>;
  bl.addEventListener('click', function () { var S = window.speechSynthesis; if (S && (S.speaking || S.pending)) { S.cancel(); return; } window.erpParla(out.textContent, ll); });
  if (!window.speechSynthesis) bl.hidden = true;
  b.addEventListener('click', function () {
    var fd = new FormData(); fd.append('csrf', <?= json_encode(csrf()) ?>); fd.append('d', <?= json_encode($d) ?>); if (fet) fd.append('nou', '1');
    b.disabled = true; est.textContent = <?= json_encode(t('La IA està escrivint el resum... (uns segons)')) ?>;
    fetch('resum_ia.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (r.error) { est.textContent = r.error; return; }
      out.textContent = r.text; fet = true; if (window.speechSynthesis) bl.hidden = false;
      est.textContent = <?= json_encode(t('Resum fet a les %s.')) ?>.replace('%s', r.hora) + (r.cost ? ' · ' + <?= json_encode(t('Cost aproximat')) ?> + ': ' + String(r.cost).replace('.', ',') + ' $' : '');
    }).catch(function () { est.textContent = <?= json_encode(t('No s\'ha pogut fer el resum.')) ?>; }).finally(function () { b.disabled = false; });
  });
})();
</script>
<?php finestra_fi(); foot();
