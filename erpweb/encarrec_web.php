<?php
// BOTIGA WEB D'ENCÀRRECS per als clients (ERP 2.397, 04/12/2026): adreça fixa /encarrecs (regla al .htaccess de l'arrel), sense clau.
// Tria botiga, dia (i hora) de recollida, articles dels grups de la web (Oficina › Botigues Caixa › Botiga web), nom i telèfon.
// L'encàrrec entra a la botiga com els de la caixa (inc/botigaweb.php) i la pàgina diu el Bizum que s'ha de fer.
// ?f=dades&d=AAAA-MM-DD → JSON amb botigues, grups i articles d'aquell dia · POST ?f=fer (JSON) → grava.
// 2.399 (l'usuari: «se ha de ver en un móvil, con iconos» · «se ha de adaptar a la pantalla que lo abra, un Samsung, un iPhone»):
// rajoles grans per al mòbil (assets/encarrec_web.css / .js). ?prova=1 amb la sessió de l'Oficina = DEMO encara que no sigui activa;
// 2.400 (l'usuari: «es una empresa de pruebas, se tiene que grabar»): la DEMO també grava l'encàrrec i en acabar diu «AIXÒ ÉS UNA DEMO».
// 2.409: ?botiga=N = la botiga ja triada (hi arriben des de la botiga web d'una altra empresa); surten també les botigues d'altres empreses.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/botigaweb.php';

$f = (string)($_GET['f'] ?? '');
$prova = !empty($_GET['prova']) && !empty($_SESSION['ok']);
function bw_json(array $d, int $st = 200): void { http_response_code($st); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
try { bw_taules(); } catch (Throwable $e) { error_log('encarrec_web taules: ' . $e->getMessage()); if ($f !== '') bw_json(['error' => 'Ara mateix no funciona. Prova-ho més tard.'], 500); }
$c = bw_conf();
$obert = $prova || bw_obert();   // 2.402: Activa a Botiga web o «Botiga web activa» en una diada
$empresa = ''; try { $empresa = trim((string)(q1('SELECT em_nom FROM empresa WHERE em_cod = ? ORDER BY em_any DESC LIMIT 1', [(string)(cfg('empresa') ?? '1')])['em_nom'] ?? '')); } catch (Throwable $e) {}

if ($f === 'dades') {
    if (!$obert) bw_json(['tancat' => 1]);
    $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d'] ?? '')) ? (string)$_GET['d'] : '';
    $arts = []; try { $arts = bw_articles($d !== '' ? $d : bw_primer_dia((int)$c['hores'])); } catch (Throwable $e) { error_log('encarrec_web dades: ' . $e->getMessage()); }
    $gs = [];
    foreach (bw_grups(true) as $g) {
        $l = []; foreach ($g['arts'] as $a) if (isset($arts[$a])) { $x = $arts[$a];
            $l[] = ['a' => $a, 'n' => $x['nom'], 'p' => $x['preu'] === null ? null : round($x['preu'], 2), 'i' => $x['img'], 'ok' => $d !== '' ? $x['ok'] : null, 'm' => $x['motiu'], 'q' => $x['queden'], 'des' => $x['des']]; }
        if ($l) $gs[] = ['n' => $g['nom'], 'a' => $l];
    }
    $bots = []; foreach (bw_botigues_web() as $k => $v) $bots[] = ['c' => $k, 'n' => $v];
    // 2.409: botigues d'altres empreses → enllaç a la seva botiga web (allà es fa i es grava tot)
    $ext = []; foreach (bw_externes() as $x) $ext[] = ['e' => $x['emp'], 'n' => $x['nom'], 'u' => bw_externa_url($x)];
    $min = bw_primer_dia((int)$c['hores']); foreach ($arts as $x) if ($x['des'] < $min) $min = $x['des'];
    $max = date('Y-m-d', strtotime('+' . max(1, (int)$c['dies']) . ' days'));
    // 2.403 (l'usuari: «la recogida es cerrada»): dies de recollida de les diades de la web; si només hi ha diades (cap article de cada dia)
    // i són pocs dies, el mòbil els ensenya com a rajoles en lloc del calendari
    $dies = []; $nomesDiades = true;
    foreach (bw_grups(true) as $g) if (!str_starts_with((string)$g['id'], 'd')) $nomesDiades = false;
    foreach (bw_grups_control() as $x) {
        if (!$x['web']) continue;
        if ($x['r2'] !== '9999-12-31' && $x['r2'] > $max) $max = $x['r2'];
        if ($x['r2'] === '9999-12-31' || count($dies) > 14) { $nomesDiades = false; continue; }
        for ($dd = max($x['r1'], bw_primer_dia((int)($x['hores'] ?? $c['hores'])), date('Y-m-d')); $dd <= $x['r2'] && count($dies) <= 14; $dd = date('Y-m-d', strtotime($dd . ' +1 day'))) $dies[$dd] = 1;
    }
    ksort($dies);
    bw_json(['b' => $bots, 'x' => $ext, 'g' => $gs, 'min' => max($min, date('Y-m-d')), 'max' => $max, 'dies' => $nomesDiades && $dies && count($dies) <= 14 ? array_keys($dies) : []]);
}
if ($f === 'fer') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') bw_json(['error' => 'Petició no vàlida.'], 405);
    // sense galeta de sessió (la pàgina és a /encarrecs): només del mateix lloc i en JSON
    $or = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($or !== '' && strtolower((string)parse_url($or, PHP_URL_HOST)) !== strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')))) bw_json(['error' => 'Petició no vàlida.'], 403);
    if (stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'json') === false) bw_json(['error' => 'Petició no vàlida.'], 400);
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in)) bw_json(['error' => 'Petició no vàlida.'], 400);
    if (trim((string)($in['web'] ?? '')) !== '') bw_json(['error' => 'Petició no vàlida.'], 400);   // camp parany (robots)
    try { bw_json(['ok' => 1, 'prova' => $prova] + bw_gravar($in, $prova)); }
    catch (RuntimeException $e) { bw_json(['error' => $e->getMessage()], 400); }
    catch (Throwable $e) { error_log('encarrec_web fer: ' . $e->getMessage()); bw_json(['error' => 'No s\'ha pogut gravar l\'encàrrec. Torna-ho a provar.'], 500); }
}

$api = (string)($_SERVER['SCRIPT_NAME'] ?? '/erpweb/encarrec_web.php');
$dir = rtrim(dirname($api), '/\\');
$bmp = rtrim(dirname($dir), '/\\') . '/tpvweb/assets/bmp/';
$v = rawurlencode(ERP_VERSION);
$titol = trim($c['titol']) ?: 'Encàrrecs';
header('Cache-Control: no-store');
?><!DOCTYPE html>
<html lang="ca" translate="no"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="google" content="notranslate">
<meta name="theme-color" content="#f39a4b"><meta name="format-detection" content="telephone=no">
<title><?= h($titol . ($empresa !== '' ? ' · ' . $empresa : '')) ?></title>
<link rel="stylesheet" href="<?= h($dir) ?>/assets/encarrec_web.css?v=<?= $v ?>">
</head><body>
<header><span class="ic">🥐</span><div><h1><?= h($titol) ?></h1><?php if ($empresa !== ''): ?><p><?= h($empresa) ?></p><?php endif; ?></div></header>
<main id="app">
<?php if (!$obert): ?>
  <div class="pas tancat"><div class="ic">🔒</div><p>Ara mateix no es poden fer encàrrecs per internet.<br>Pots fer-lo a la botiga o per telèfon.</p></div>
<?php else: ?>
  <?php if ($prova): ?><div class="avis">🧪 DEMO de l'Oficina<?= !bw_obert() ? ' · la botiga web encara no està activa' : '' ?> · l'encàrrec es grava a la botiga</div><?php endif; ?>
  <?php if (trim($c['text']) !== ''): ?><p class="benv"><?= nl2br(h($c['text'])) ?></p><?php endif; ?>
  <section class="pas"><h2><span class="num">📍</span>On el recolliràs?</h2><div class="rajoles" id="bots"></div></section>
  <section class="pas"><h2><span class="num">📅</span>Quin dia?</h2>
    <div class="rajoles dies" id="dies" hidden></div>
    <label class="cmp" id="lcal"><span>📅 Dia</span><input type="date" id="dia"></label>
    <?php // 2.403 (l'usuari: «para poner la hora, poner con reloj normal»): rellotge de números grans amb ▲ ▼ (igual a Samsung i iPhone) ?>
    <div class="rell"><span class="rt">🕒 Hora <small>(si vols)</small></span>
     <div class="rl" id="rell"><div class="rc"><button type="button" data-h="1" aria-label="Hora més">▲</button><b id="rh">--</b><button type="button" data-h="-1" aria-label="Hora menys">▼</button></div>
      <b class="dp">:</b><div class="rc"><button type="button" data-m="1" aria-label="Minuts més">▲</button><b id="rm">--</b><button type="button" data-m="-1" aria-label="Minuts menys">▼</button></div>
      <button type="button" class="rx" id="rx" hidden>✖ Sense hora</button></div>
     <input type="hidden" id="hora"></div>
    <?php if (trim($c['hores_rec']) !== ''): ?><p class="mut">🕒 <?= h($c['hores_rec']) ?></p><?php endif; ?>
  </section>
  <section id="grups"></section>
  <section class="pas"><h2><span class="num">👤</span>Les teves dades</h2>
    <div class="camps"><label class="cmp"><span>👤 Nom</span><input id="nom" maxlength="25" autocomplete="name" autocapitalize="words"></label>
    <label class="cmp"><span>📞 Telèfon</span><input id="tel" type="tel" inputmode="tel" maxlength="15" autocomplete="tel"></label>
    <label class="cmp ple"><span>✉️ Email</span><input id="email" type="email" inputmode="email" maxlength="80" autocomplete="email" autocapitalize="off" spellcheck="false"></label>
    <label class="cmp ple"><span>✏️ Observacions (si vols)</span><textarea id="obs" maxlength="360"></textarea></label></div>
    <input class="parany" id="web" tabindex="-1" autocomplete="off" aria-hidden="true">
    <p class="mut"><?= preg_replace('/\D/', '', $c['bizum_tel']) !== '' ? '📱 Pagament per Bizum amb el número d\'encàrrec (en acabar et direm a quin número) o a la botiga, com a molt tard 2 dies abans de recollir-lo.' : '🏪 Es paga a la botiga, com a molt tard 2 dies abans de recollir-lo.' ?> Si poses l'email, t'hi enviarem l'encàrrec. Les dades només serveixen per a l'encàrrec.</p>
    <p class="err" id="err"></p>
  </section>
<?php endif; ?>
</main>
<?php if ($obert): ?>
<div class="peu" id="peu"><div class="cis"><span class="ic">🛒<span class="n" id="ncis" hidden>0</span></span><span class="t" id="tot">0,00 €</span></div>
  <button class="gran" id="fer" disabled>Encarregar</button></div>
<script>window.F360ENC = <?= json_encode(['api' => $api, 'bmp' => $bmp, 'prova' => $prova, 'bot' => max(0, (int)($_GET['botiga'] ?? 0))], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<script src="<?= h($dir) ?>/assets/encarrec_web.js?v=<?= $v ?>"></script>
<?php endif; ?>
</body></html>
