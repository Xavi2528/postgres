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

if ($f === 'logo') {   // 2.497: el logo de l'empresa (Botiga web › Logo)
    $l = isset($_GET['art']) ? bw_logo_diada((int)$_GET['art']) : bw_logo(); if (!$l) { http_response_code(404); exit; }
    header('Content-Type: ' . $l['mime']); header('Cache-Control: public, max-age=604800'); header('X-Content-Type-Options: nosniff'); echo $l['bytes']; exit;
}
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
    // 2.417 (l'usuari: «qué día recoges: sola sale en verde el mes que hemos puesto en recogida, si lo eliges se marca en rojo»): els dies
    // que es pot recollir per al calendari del mòbil. Només diades = els seus dies de recollida; amb articles de cada dia = de min a max.
    $okd = []; $nd = true; $avui = date('Y-m-d'); $fi = date('Y-m-d', strtotime('+365 days'));
    foreach (bw_grups(true) as $g) if (!str_starts_with((string)$g['id'], 'd')) $nd = false;
    if ($nd) {
        foreach (bw_grups_control() as $x) {
            // 2.419 (l'usuari: «las fechas son las de recogida, sólo valen éstas»): sense dies de recollida, cap dia en verd
            if (!$x['web']) continue;   // 2.425: dies de recollida = Recollida o, si no n'hi ha, Del dia – Al dia
            $fx = min($x['r2'], $fi);
            for ($dd = max($x['r1'], bw_primer_dia((int)($x['hores'] ?? $c['hores'])), $avui); $dd <= $fx && count($okd) < 400; $dd = date('Y-m-d', strtotime($dd . ' +1 day'))) $okd[$dd] = 1;
        }
    } else {
        for ($dd = max($min, $avui); $dd <= min($max, $fi) && count($okd) < 400; $dd = date('Y-m-d', strtotime($dd . ' +1 day'))) $okd[$dd] = 1;
    }
    ksort($okd);
    bw_json(['b' => $bots, 'x' => $ext, 'g' => $gs, 'min' => max($min, date('Y-m-d')), 'max' => $max, 'dies' => $nomesDiades && $dies && count($dies) <= 14 ? array_keys($dies) : [], 'okd' => array_keys($okd)]);
}
if ($f === 'fer' || $f === 'fallit' || $f === 'client' || $f === 'hola') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') bw_json(['error' => 'Petició no vàlida.'], 405);
    // sense galeta de sessió (la pàgina és a /encarrecs): només del mateix lloc i en JSON
    $or = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($or !== '' && strtolower((string)parse_url($or, PHP_URL_HOST)) !== strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')))) bw_json(['error' => 'Petició no vàlida.'], 403);
    if (stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'json') === false) bw_json(['error' => 'Petició no vàlida.'], 400);
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in)) bw_json(['error' => 'Petició no vàlida.'], 400);
    // 2.491: encàrrec que no s'ha acabat (15 minuts o Sortir) → fallit + activitat
    // 2.495 (l'usuari: «pregunta: vols que et guardem les dades o les esborrem?») → fitxa del client web o fora
    // 2.498: «ja et coneixem» (pel telèfon, fitxa del client web)
    if ($f === 'hola') { try { $x = bw_hola((string)($in['tel'] ?? '')); bw_json($x ? (!empty($x['fora']) ? ['ok' => 0, 'fora' => 1] : ['ok' => 1] + $x) : ['ok' => 0]); } catch (Throwable $e) { error_log('encarrec_web hola: ' . $e->getMessage()); bw_json(['ok' => 0]); } }
    if ($f === 'client') { try { bw_json(['ok' => bw_cli_desar((int)($in['botiga'] ?? 0), (int)preg_replace('/^\d{4}-/', '', (string)($in['doc'] ?? 0)), (string)($in['tel'] ?? ''), !empty($in['si'])) ? 1 : 0]); } catch (Throwable $e) { error_log('encarrec_web client: ' . $e->getMessage()); bw_json(['ok' => 0]); } }
    if ($f === 'fallit') { try { bw_json(['ok' => bw_fallit($in, $prova) ? 1 : 0]); } catch (Throwable $e) { error_log('encarrec_web fallit: ' . $e->getMessage()); bw_json(['ok' => 0]); } }
    if (trim((string)($in['web'] ?? '')) !== '') bw_json(['error' => 'Petició no vàlida.'], 400);   // camp parany (robots)
    try { bw_json(['ok' => 1, 'prova' => $prova] + bw_gravar($in, $prova)); }
    catch (RuntimeException $e) {   // 2.779: per què no s'ha acceptat, també a Encàrrecs fallits; i els articles que fallen, per pintar-los en vermell
        try { bw_fallit(['pas' => 6] + $in, $prova, $e->getMessage()); } catch (Throwable $x) { error_log('encarrec_web rebutjat: ' . $x->getMessage()); }
        bw_json(['error' => $e->getMessage()] + ($e instanceof BwRebuig ? ['arts' => array_map(fn($x) => ['a' => $x[0], 'n' => $x[1], 'm' => $x[2]], $e->arts)] : []), 400);
    }
    catch (Throwable $e) { error_log('encarrec_web fer: ' . $e->getMessage()); bw_json(['error' => 'No s\'ha pogut gravar l\'encàrrec. Torna-ho a provar.'], 500); }
}

$api = (string)($_SERVER['SCRIPT_NAME'] ?? '/erpweb/encarrec_web.php');
$dir = rtrim(dirname($api), '/\\');
$bmp = rtrim(dirname($dir), '/\\') . '/tpvweb/assets/bmp/';
$v = rawurlencode(ERP_VERSION);
$titol = trim($c['titol']) ?: 'Encàrrecs';
// 2.417 (l'usuari: «primero, Diada de Reis, es como se llama el artículo»): a dalt, el nom de la diada que és a la web
$titolD = ''; $mareD = 0; if ($obert) foreach (bw_grups(true) as $g) if (str_starts_with((string)$g['id'], 'd')) { $titolD = trim((string)$g['nom']); $mareD = (int)substr((string)$g['id'], 1); break; }
$ambBizum = preg_replace('/\D/', '', $c['bizum_tel']) !== '';
header('Cache-Control: no-store');
?><!DOCTYPE html>
<html lang="ca" translate="no"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="google" content="notranslate">
<meta name="theme-color" content="#f39a4b"><meta name="format-detection" content="telephone=no">
<title><?= h($titol . ($empresa !== '' ? ' · ' . $empresa : '')) ?></title>
<link rel="stylesheet" href="<?= h($dir) ?>/assets/encarrec_web.css?v=<?= $v ?>">
</head><body>
<?php // 2.559: el logo i el missatge de la diada (fitxa de l'article › Compost Caixa) passen davant dels generals
$lv = (int)(actl_web()[$mareD]['v'] ?? 0); $logo = $lv ? ['v' => $lv] : bw_logo();
$llarg = mb_strlen($titolD !== '' ? $titolD : $titol) > 24; ?><header class="<?= $logo ? 'amblogo' : '' ?><?= $llarg ? ' llarg' : '' ?>"><?php if ($logo): ?><span class="logo"><img src="<?= h($api) ?>?f=logo<?= h($prova ? '&prova=1' : empw_w('&')) ?><?= $lv ? '&amp;art=' . $mareD : '' ?>&amp;v=<?= (int)$logo['v'] ?>" alt="<?= h($empresa) ?>"></span><?php else: ?><span class="ic">🥐</span><?php endif; ?><div><h1><?= h($titolD !== '' ? $titolD : $titol) ?></h1><p><?= h($titolD !== '' ? 'Encàrrec per internet' . ($empresa !== '' ? ' · ' . $empresa : '') : $empresa) ?></p></div>
<?php // 2.490 (l'usuari: «un botó de sortir, i pregunta: vols sortir sense fer l'encàrrec? sí o no») · 2.493 (l'usuari: «el botó de sortir no va a baix, només a dalt, però s'ha de veure sempre») ?>
<?php if ($obert): ?><button type="button" class="bsortir" data-sortir>✖ Sortir</button><?php endif; ?></header>
<main id="app">
<?php if (!$obert): ?>
  <div class="pas tancat"><div class="ic">🔒</div><p>Ara mateix no es poden fer encàrrecs per internet.<br>Pots fer-lo a la botiga o per telèfon.</p></div>
<?php else: ?>
  <?php if ($prova): ?><div class="avis">🧪 DEMO de l'Oficina<?= !bw_obert() ? ' · la botiga web encara no està activa' : '' ?> · l'encàrrec es grava a la botiga</div><?php endif; ?>
  <?php // 2.417 (l'usuari: «primero Diada de Reis, después pide tienda de recogida, icono siguiente qué día recoges, después la hora, siguiente nombre y
        // teléfono, siguiente los artículos en iconos, siguiente el ticket con el total, Bizum o tienda»): un pas cada vegada, amb ◀ i Següent ▶ ?>
  <div class="punts" id="punts"><?php for ($i = 1; $i <= 6; $i++) echo '<span data-n="' . $i . '"></span>'; ?></div>
  <section class="pas" data-p="1">
    <?php if (trim($c['text']) !== ''): ?><p class="benv"><?= nl2br(h($c['text'])) ?></p><?php endif; ?>
    <h2><span class="num">📍</span>On el recolliràs?</h2><div class="rajoles" id="bots"></div></section>
  <section class="pas" data-p="2" hidden><h2><span class="num">📅</span>Quin dia el recolliràs?</h2>
    <p class="mut">🟩 En verd, els dies que es pot recollir. Toca'n un.</p><div id="cal"></div></section>
  <section class="pas" data-p="3" hidden><h2><span class="num">🕒</span>A quina hora el recolliràs?</h2>
    <p class="tria" id="triat"></p>
    <div class="rell"><div class="rl" id="rell"><div class="rc"><button type="button" data-h="1" aria-label="Hora més">▲</button><b id="rh">--</b><button type="button" data-h="-1" aria-label="Hora menys">▼</button></div>
      <b class="dp">:</b><div class="rc"><button type="button" data-m="1" aria-label="Minuts més">▲</button><b id="rm">--</b><button type="button" data-m="-1" aria-label="Minuts menys">▼</button></div></div>
     <input type="hidden" id="hora"></div>
    <?php if (trim($c['hores_rec']) !== ''): ?><p class="mut">🕒 <?= h($c['hores_rec']) ?></p><?php endif; ?></section>
  <section class="pas" data-p="4" hidden><h2><span class="num">👤</span>Les teves dades</h2>
    <?php // 2.500 (l'usuari: «el telèfon és el primer de demanar, després nom i email») ?><div class="camps"><label class="cmp ple"><span>📞 Telèfon</span><input id="tel" type="tel" inputmode="tel" maxlength="15" autocomplete="tel"></label>
    <label class="cmp ple"><span>👤 Nom</span><input id="nom" maxlength="25" autocomplete="name" autocapitalize="words"></label>
    <label class="cmp ple"><span>✉️ Email <small>(no cal)</small></span><input id="email" type="email" inputmode="email" maxlength="80" autocomplete="email" autocapitalize="off" spellcheck="false"></label>
    <label class="cmp ple"><span>✏️ Observacions <small>(no cal)</small></span><textarea id="obs" maxlength="360"></textarea></label></div>
    <input class="parany" id="web" tabindex="-1" autocomplete="off" aria-hidden="true">
    <?php // 2.501 (l'usuari: «els clients, posa'm quin comentari els hi donem») ?>
    <div class="nota"><p>📞 <b>Amb el telèfon et reconeixem</b> si ja has fet encàrrecs amb nosaltres, i t'omplim el nom i l'email.</p>
     <p>✉️ Si poses l'email, t'hi enviarem l'encàrrec.</p>
     <p>🔒 Les teves dades només les fem servir per als teus encàrrecs. En acabar, <b>tu tries</b> si te les guardem per a la propera vegada o les esborrem.</p></div></section>
  <section class="pas" data-p="5" hidden><h2><span class="num">🥐</span>Què vols?</h2>
    <p class="mut">Toca la foto o el + per posar-ne més.</p><div id="grups"></div></section>
  <section class="pas" data-p="6" hidden><h2><span class="num">🧾</span>El teu encàrrec</h2><div id="tiq"></div>
    <h2 style="margin-top:16px"><span class="num">💶</span>Com el pagaràs?</h2><div class="rajoles" id="paga"></div>
    <p class="lim2" id="lim"></p></section>
  <p class="err" id="err"></p>
<?php endif; ?>
</main>
<?php if ($obert): ?>
<div class="dsortir" id="dsortir" hidden role="dialog" aria-modal="true" aria-labelledby="dsortirp"><div class="cx">
  <div class="ic">👋</div><p id="dsortirp">Vols sortir sense fer l'encàrrec?</p>
  <div class="bb"><button type="button" class="si" id="dsortirSi">Sí, sortir</button><button type="button" class="no" id="dsortirNo">No, continuar</button></div></div></div>
<div class="adeu" id="adeu" hidden><div class="ic" id="adeui">👋</div><h2 id="adeut">Has sortit sense fer l'encàrrec</h2><p id="adeup">Ja pots tancar aquesta pàgina.</p>
  <button type="button" class="gran" id="tornar">🔄 Tornar a començar</button></div>

<?php endif; ?>
<?php if ($obert): ?>
<div class="peu" id="peu"><button type="button" class="enr" id="enr" aria-label="Enrere">◀</button>
  <div class="cis"><span class="ic">🛒<span class="n" id="ncis" hidden>0</span></span><span class="t" id="tot">0,00 €</span></div>
  <button type="button" class="gran" id="seg" disabled>Següent ▶</button>
  <?php // 2.558 (l'usuari: «quan estem per seleccionar el producte, fletxa cap avall i fletxa cap amunt»): només a la pàgina dels articles ?>
  <div class="fletxes" id="fletxes" hidden><button type="button" id="famunt">▲ Amunt</button><button type="button" id="favall">▼ Avall</button></div></div>
<script>window.F360ENC = <?= json_encode(['api' => $api, 'bmp' => $bmp, 'prova' => $prova, 'w' => $prova ? '' : empw_w(''), 'bot' => max(0, (int)($_GET['botiga'] ?? 0)), 'biz' => $ambBizum, 'dpag' => BW_DIES_PAGAR], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<script src="<?= h($dir) ?>/assets/encarrec_web.js?v=<?= $v ?>"></script>
<?php endif; ?>
</body></html>
