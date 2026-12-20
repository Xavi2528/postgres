<?php
// Botigues Caixa › MARKETING · AMICS (ERP 2.791, 18/12/2026). L'usuari: «haríamos un tema de marketing, una carpeta de marketing en tiendas, en donde
// tendríamos estas personas» · «Amics de Can Girabent» · «el regalo es uno solo por campaña, lo trabajaremos como la ficha de campaña» ·
// «pondremos el artículo y dos o tres fotos» · «la edad y si es hombre o mujer, para llevar una estadística».
// Carpetes: 🎁 Campanya (fitxa: nom, article de regal, text, fotos, botigues, dies de recollida, activa, QR) · 👥 Amics · 📊 Estadística.
// La web dels amics és /amics (amics_web.php); cada obsequi és un encàrrec de la botiga amb la marca OBS, a 0 € (inc/amics.php).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/amics.php';
require_login();
$msg = ''; $err = '';
try { am_taules(); } catch (Throwable $e) { $err = motivo_bd($e); }
if (isset($_GET['artnom'])) { header('Content-Type: text/plain; charset=utf-8'); echo am_art_nom((int)$_GET['artnom']); exit; }
$cid = (int)($_GET['c'] ?? 0);
// l'usuari: «Campanyes, Amics i Estadística podrien ser 3 icones a la pantalla de Marketing» → tres opcions del menú (?m=)
$m = in_array($_GET['m'] ?? '', ['camp', 'amics', 'est'], true) ? (string)$_GET['m'] : 'camp';
$TIT = ['camp' => 'Marketing · Campanyes', 'amics' => 'Marketing · Amics', 'est' => 'Marketing · Estadística'][$m];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !$err) {
    csrf_check();   // «esborrar» → contrasenya de l'operador (norma 2.513)
    try {
        if (isset($_POST['esborrar'])) {   // un amic: fora la fitxa, les recollides i els encàrrecs que encara no s'ha endut
            $aid = (int)$_POST['esborrar']; $a = q1('SELECT * FROM mkt_amic WHERE id = ?', [$aid]);
            if (!$a) throw new RuntimeException('Aquest amic ja no hi és.');
            foreach (q('SELECT o.tienda, o.`any`, o.tpv_doc FROM mkt_obs o WHERE o.amic = ?', [$aid]) as $o) {
                $e = q1('SELECT tpv_tic, tpv_win FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', [(int)$o['tienda'], (int)$o['any'], (int)$o['tpv_doc']]);
                if ($e && trim((string)$e['tpv_win']) === 'OBS' && (string)$e['tpv_tic'] !== 'SI') {   // 2.817: si el número ja és d'un altre client, no es toca
                    ex('DELETE FROM t71encl WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', [(int)$o['tienda'], (int)$o['any'], (int)$o['tpv_doc']]);
                    ex('DELETE FROM t71enc WHERE tienda = ? AND `any` = ? AND tpv_doc = ?', [(int)$o['tienda'], (int)$o['any'], (int)$o['tpv_doc']]);
                }
            }
            ex('DELETE FROM mkt_obs WHERE amic = ?', [$aid]); ex('DELETE FROM mkt_amic WHERE id = ?', [$aid]);
            registre('amic_esborrat', 'amic ' . $aid);
            $msg = 'Amic esborrat (' . $a['nom'] . ').';
        } elseif (isset($_POST['recupera'])) {   // 2.817
            $n = am_recupera(); $msg = $n . ($n === 1 ? ' obsequi torna' : ' obsequis tornen') . ' a ser a Encàrrecs.';
        } elseif (isset($_POST['desar'])) {
            $an = mb_substr(trim((string)($_POST['amics_nom'] ?? '')), 0, 40);   // «Amics de» + aquest nom (Can Girabent)
            ex("DELETE FROM web_conf WHERE clau = 'amics_nom'"); if ($an !== '') ex("INSERT INTO web_conf (clau, valor) VALUES ('amics_nom', ?)", [$an]);
            $nom = mb_substr(trim((string)($_POST['nom'] ?? '')), 0, 60); if ($nom === '') throw new RuntimeException('Posa un nom a la campanya.');
            $art = (int)($_POST['art'] ?? 0); if ($art > 0 && am_art_nom($art) === '') throw new RuntimeException("L'article $art no existeix.");
            $d = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST[$k] ?? '')) ? (string)$_POST[$k] : null;
            // 2.793 (l'usuari: «me tenías de poner un calendario y yo apuntaría, porque hay días de fiesta por en medio»): dies marcats un a un
            $dl = array_values(array_unique(array_filter(explode(',', (string)($_POST['dies'] ?? '')), fn($x) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $x)))); sort($dl);
            if (count($dl) > 90) throw new RuntimeException('Com a molt 90 dies de recollida.');
            $hores = (int)($_POST['hores'] ?? 24); if ($hores < 0 || $hores > 720) throw new RuntimeException('Hores d\'antelació: de 0 a 720.');   // 2.814
            $r1 = $dl[0] ?? null; $r2 = $dl ? end($dl) : null; $diesS = implode(',', $dl) ?: null;
            $bots = array_filter(array_map('intval', (array)($_POST['bot'] ?? []))); $totes = array_keys(bw_botigues(false));
            $botS = !$bots || !array_diff($totes, $bots) ? '' : implode(',', $bots);
            $actiu = !empty($_POST['actiu']) ? 1 : 0;
            $clau = ($cid > 0 ? (string)(am_camp($cid)['clau'] ?? '') : '');   // 2.792: clau del QR, es fa sola; «nova clau» la canvia (el QR d'abans ja no val)
            if ($clau === '' || !empty($_POST['clau_nova'])) $clau = am_clau_nova();
            if ($actiu && ($art < 1 || !$r1 || !$r2)) throw new RuntimeException('Per activar-la cal l\'article del regal i els dies de recollida.');
            $vals = [$nom, $art, mb_substr(trim((string)($_POST['titol'] ?? '')), 0, 120) ?: null, mb_substr(trim((string)($_POST['txt'] ?? '')), 0, 2000) ?: null, $r1, $r2, $botS ?: null, $actiu];
            if ($cid > 0 && am_camp($cid)) ex('UPDATE mkt_camp SET nom = ?, art = ?, titol = ?, txt = ?, rec1 = ?, rec2 = ?, botigues = ?, actiu = ?, clau = ?, dies = ?, hores = ? WHERE id = ?', array_merge($vals, [$clau, $diesS, $hores, $cid]));
            else { ex('INSERT INTO mkt_camp (nom, art, titol, txt, rec1, rec2, botigues, actiu, creat, clau, dies, hores) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($vals, [date('Y-m-d H:i:s'), $clau, $diesS, $hores]));
                   $cid = (int)(q1('SELECT MAX(id) m FROM mkt_camp')['m'] ?? 0); }
            if ($actiu) ex('UPDATE mkt_camp SET actiu = 0 WHERE id <> ?', [$cid]);   // només una campanya oberta a la web
            for ($n = 1; $n <= AM_FOTOS; $n++) {
                if (!empty($_POST['fora_foto'][$n])) { ex('DELETE FROM mkt_foto WHERE camp = ? AND n = ?', [$cid, $n]); continue; }
                $x = (string)($_POST['foto'][$n] ?? '');
                if ($x === '') continue;
                if (strlen($x) > 3000000 || !preg_match('#^data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$#', $x)) throw new RuntimeException("La foto $n no és bona (ha de ser JPG, PNG o WebP).");
                ex('DELETE FROM mkt_foto WHERE camp = ? AND n = ?', [$cid, $n]);
                ex('INSERT INTO mkt_foto (camp, n, dada, canvi) VALUES (?,?,?,?)', [$cid, $n, $x, date('Y-m-d H:i:s')]);
            }
            registre('marketing_campanya', 'campanya ' . $cid . ' ' . $nom . ($actiu ? ' · activa' : ''));
            header('Location: marketing.php?m=camp&c=' . $cid . '&ok=1'); exit;
        }
    } catch (Throwable $e) { $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['ok'])) $msg = 'Desat.';
$camps = []; try { $camps = q('SELECT id, nom, actiu, rec1, rec2 FROM mkt_camp ORDER BY id DESC'); } catch (Throwable $e) {}
if (!$cid && !isset($_GET['nova']) && $camps) $cid = (int)$camps[0]['id'];
$c = $cid ? am_camp($cid) : null;
if (!$c) { $cid = 0; $c = ['id' => 0, 'nom' => '', 'art' => 0, 'titol' => '', 'txt' => '', 'rec1' => null, 'rec2' => null, 'dies' => '', 'botigues' => '', 'actiu' => 0, 'hores' => 24]; }
// 2.809 (l'usuari: «no me entra… posa un nom a la campanya, ya la he puesto»): si no s'ha pogut desar, no es perd el que s'havia escrit
if ($err && isset($_POST['desar'])) { foreach (['nom', 'titol', 'txt'] as $kk) $c[$kk] = (string)($_POST[$kk] ?? ''); $c['art'] = (int)($_POST['art'] ?? 0); $c['dies'] = (string)($_POST['dies'] ?? ''); $c['hores'] = (int)($_POST['hores'] ?? 24); $c['actiu'] = !empty($_POST['actiu']) ? 1 : 0; }
if ($err && isset($_POST['desar'])) foreach (['nom', 'art', 'titol', 'txt', 'dies'] as $k) $c[$k] = $_POST[$k] ?? $c[$k];
$fotos = $cid ? am_fotos($cid) : [];
$totes = bw_botigues(false); $tri = array_filter(array_map('intval', explode(',', (string)$c['botigues'])));
$host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) . '/amics' . empw_w() . (!empty($c['clau']) ? (empw_w() ? '&' : '?') . 'k=' . $c['clau'] : '');
$empresa = am_empresa();

// amics, amb les seves recollides (recollit = el tiquet de l'encàrrec ja s'ha fet)
$amics = []; $rec = [];
try { am_quadra(); } catch (Throwable $e) { error_log('marketing dia: ' . $e->getMessage()); }   // 2.845: dies canviats a la Caixa
try {
    $amics = q('SELECT * FROM mkt_amic ORDER BY nom');
    foreach (q("SELECT o.amic, o.camp, o.tienda, o.dia, o.`any`, o.tpv_doc, (CASE WHEN e.tpv_tic = 'SI' AND e.tpv_win = 'OBS' THEN 1 ELSE 0 END) fet, (CASE WHEN e.tpv_doc IS NULL THEN 1 ELSE 0 END) sense, (CASE WHEN e.tpv_doc IS NOT NULL AND COALESCE(e.tpv_win, '') <> 'OBS' THEN 1 ELSE 0 END) pis
               FROM mkt_obs o LEFT JOIN t71enc e ON e.tienda = o.tienda AND e.`any` = o.`any` AND e.tpv_doc = o.tpv_doc ORDER BY o.dia DESC") as $r) $rec[(int)$r['amic']][] = $r;
} catch (Throwable $e) { error_log('marketing amics: ' . $e->getMessage()); }
$campNom = []; foreach ($camps as $x) $campNom[(int)$x['id']] = $x['nom'];

// estadística de la campanya triada
$est = ['n' => 0, 'fet' => 0, 'bot' => [], 'pob' => [], 'edat' => [], 'sexe' => [], 'dia' => []];
if ($cid) { try {
    foreach (q("SELECT o.tienda, o.dia, a.pob, a.edat, a.sexe, (CASE WHEN e.tpv_tic = 'SI' AND e.tpv_win = 'OBS' THEN 1 ELSE 0 END) fet FROM mkt_obs o JOIN mkt_amic a ON a.id = o.amic
                LEFT JOIN t71enc e ON e.tienda = o.tienda AND e.`any` = o.`any` AND e.tpv_doc = o.tpv_doc WHERE o.camp = ?", [$cid]) as $r) {
        $est['n']++; $est['fet'] += (int)$r['fet'];
        $b = $totes[(int)$r['tienda']] ?? 'Botiga ' . (int)$r['tienda']; $est['bot'][$b] = ($est['bot'][$b] ?? 0) + 1;
        $p = mb_convert_case(trim((string)$r['pob']), MB_CASE_TITLE) ?: '—'; $est['pob'][$p] = ($est['pob'][$p] ?? 0) + 1;
        $ed = AM_EDATS[(string)$r['edat']] ?? 'No ho diu'; $est['edat'][$ed] = ($est['edat'][$ed] ?? 0) + 1;
        $sx = AM_SEXES[(string)$r['sexe']] ?? 'No ho diu'; $est['sexe'][$sx] = ($est['sexe'][$sx] ?? 0) + 1;
        $dd = date('d/m', strtotime((string)$r['dia'])); $est['dia'][$dd] = ($est['dia'][$dd] ?? 0) + 1;
    }
    foreach (['bot', 'pob', 'edat', 'sexe'] as $k) arsort($est[$k]);
} catch (Throwable $e) { error_log('marketing estadistica: ' . $e->getMessage()); } }

head($TIT);
finestra($TIT, 'tresoreria', array_merge($m === 'camp' ? [['desar', 'Desar', 'submit:desar']] : [], [['inf', 'INF', 'id:mkinfb'], ['sortir', 'Sortir', 'href:inici.php']]),
    ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h($err) . '</span>' : ''));
?>
<style>
.mk{padding:10px 14px;max-width:1150px;color:#000}.mk h3{margin:4px 0 8px}
.mk .mkc{border:1px solid #ccc;border-radius:10px;padding:10px 14px;background:#fffdf8;margin-bottom:12px}
.mk label.c{display:grid;grid-template-columns:13em 1fr;align-items:center;gap:6px;margin:6px 0}
.mk input,.mk textarea{font:inherit;padding:4px 7px;color:#000}.mk textarea{width:100%;min-height:70px}
.mk .mut{color:#555;font-size:13px}
.mk .quadres{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:8px}
.mk .quadre{display:flex;align-items:center;gap:8px;border:2px solid #bbb;border-radius:10px;padding:10px;background:#fff;cursor:pointer;font-weight:600;color:#000}
.mk .quadre input{width:22px;height:22px}.mk .quadre:has(input:checked){background:#d8f3dc;border-color:#2d8a3e}
.mk .obrir{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700;border:2px solid #bbb;border-radius:12px;padding:10px 14px;background:#fff;cursor:pointer;color:#000;width:max-content}
.mk .obrir input{width:26px;height:26px}.mk .obrir:has(input:checked){background:#d8f3dc;border-color:#2d8a3e}
.mk .bt{color:#000;background:#fff;border:1px solid #777;border-radius:8px;padding:6px 12px;cursor:pointer;text-decoration:none;display:inline-block;font:inherit}.mk .bt:hover{background:#ffe8c7}
.mk .camps{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}.mk .camps a{padding:6px 12px;border:2px solid #ccc;border-radius:10px;color:#000;text-decoration:none;background:#fff;font-weight:600}.mk .camps a.on{border-color:#f39a4b;background:#fff1e2}.mk .camps a.act::before{content:"🟢 "}
.mk .fotos{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:10px}.mk .foto{border:1px dashed #aaa;border-radius:10px;padding:8px;background:#fff;text-align:center}
.mk .foto img{max-width:100%;max-height:160px;border-radius:8px;display:block;margin:0 auto 6px}.mk .foto .buit{height:120px;display:grid;place-items:center;color:#777;font-size:40px}
.mk .url{font:600 16px Consolas,monospace;background:#fff3e0;border:1px solid #e07b00;border-radius:6px;padding:3px 8px}
.mk .lletres{display:flex;flex-wrap:wrap;gap:4px;margin:6px 0}.mk .lletres button{min-width:34px;padding:6px;border:1px solid #bbb;border-radius:6px;background:#fff;color:#000;font-weight:700;cursor:pointer}.mk .lletres button.on{background:#ffe2c2;border-color:#f39a4b}
.mk .graella{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px}
.mk .amic{border:2px solid #bbb;border-radius:10px;padding:8px 10px;background:#fff;cursor:pointer;color:#000;text-align:left;font:inherit}.mk .amic b{display:block;font-size:16px}.mk .amic small{color:#444}
.mk .amic.fet{border-color:#2d8a3e;background:#eefaf0}.mk .amic.pen{border-color:#e0a000;background:#fff8e6}.mk .amic.on{outline:3px solid #f39a4b}
.mk .det{border:2px solid #f39a4b;border-radius:12px;padding:10px 14px;background:#fff;margin:10px 0}
.mk table{border-collapse:collapse}.mk th,.mk td{border-bottom:1px solid #e3e3e3;padding:4px 8px;text-align:left}.mk td.n{text-align:right}
.mk .barra{display:inline-block;height:14px;background:#f39a4b;border-radius:4px;vertical-align:middle}
.mk .xifres{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:12px}.mk .xifres div{border:2px solid #ddd;border-radius:12px;padding:10px 16px;background:#fff;font-size:15px}.mk .xifres b{display:block;font-size:30px}
.mk .cal{display:grid;grid-template-columns:repeat(7,minmax(44px,64px));gap:5px}.mk .cal span{font-weight:700;text-align:center;color:#555}
.mk .cal button{font:inherit;font-size:18px;font-weight:700;padding:10px 0;border:2px solid #ccc;border-radius:10px;background:#fff;color:#000;cursor:pointer}.mk .cal button.on{background:#d8f3dc;border-color:#2d8a3e}.mk .cal button.pas{color:#aaa;background:#f3f3f3}.mk .cal button.dg{color:#c00}
.mk .ests{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:12px}
</style>
<div class="mk">
 <div class="mkc" id="mkinf" hidden>
  <b>Amics de <?= h($empresa ?: 'l\'empresa') ?>.</b> Una <b>campanya</b> = un obsequi (un article) que els amics passen a recollir a la botiga.
  La gent entra a <span class="url"><?= h($host) ?></span> (posa el QR a la revista o al cartell), veu les fotos, posa telèfon, nom, població i email (l'edat i si és home o dona no cal),
  tria la botiga i el dia. Cada telèfon només s'hi pot apuntar una vegada per campanya.<br>
  L'obsequi entra a la botiga com un <b>encàrrec a 0 €</b> amb la marca <b>🎁 OBS</b>: a la Caixa surt a ENCÀRRECS el dia triat i es lliura com un encàrrec més.
  Només hi pot haver <b>una campanya activa</b>. Per provar-la sense activar-la: <b>🧪 Provar la web</b> (es grava de veritat).<br>
  <b>Carpetes:</b> 🎁 Campanya · 👥 Amics (en verd, ja l'han recollit; en groc, encara no) · 📊 Estadística de la campanya.
 </div>
 <?php if ($err): ?><div class="mkc" role="alert" style="background:#ffe0e0;border:3px solid #c00;font-weight:700;font-size:18px">✖ <?= h($err) ?></div><?php endif; ?>
 <div class="camps"><?php foreach ($camps as $x) if ($m !== 'amics') echo '<a href="marketing.php?m=' . $m . '&amp;c=' . (int)$x['id'] . '" class="' . ((int)$x['id'] === $cid ? 'on' : '') . ((int)$x['actiu'] ? ' act' : '') . '">' . h($x['nom']) . '</a>'; ?>
  <?php if ($m === 'camp'): ?><a href="marketing.php?m=camp&amp;nova=1" class="<?= $cid ? '' : 'on' ?>">➕ Campanya nova</a><?php endif; ?></div>

 <form method="post" id="fitxa" data-desar-directe="1" action="marketing.php?m=camp<?= $cid ? '&amp;c=' . $cid : '' ?>" autocomplete="off">
  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
 <section id="mkp1"<?= $m === 'camp' ? '' : ' hidden' ?>>
  <div class="mkc">
   <?php $anom = ''; try { $anom = trim((string)(q1("SELECT valor FROM web_conf WHERE clau = 'amics_nom'")['valor'] ?? '')); } catch (Throwable $e) {} ?>
   <label class="c"><span><b>Nom de la campanya</b></span><input name="nom" id="mknom" value="<?= h((string)$c['nom']) ?>" maxlength="60" placeholder="escriu-hi el nom (p. ex. Panettone Nadal)"></label>
   <label class="c"><span>«Amics de…» <small class="mut">(el nom de la fleca, per a totes)</small></span><input name="amics_nom" value="<?= h($anom) ?>" maxlength="40" placeholder="Can Girabent"></label>
   <label class="c"><span>Article del regal (codi)</span><span><input name="art" id="art" value="<?= (int)$c['art'] ?: '' ?>" inputmode="numeric" style="width:9ch" class="n" data-cerca="articles" data-cerca-extra="&amp;venda=1" data-cerca-titol="Article del regal" title="F2: cercar article"> <b id="artn"><?= h(am_art_nom((int)$c['art'])) ?></b></span></label>
   <label class="c"><span>Frase de la primera pantalla</span><input name="titol" value="<?= h((string)$c['titol']) ?>" maxlength="120" placeholder="<?= h('Un obsequi de ' . ($empresa ?: 'Can Girabent') . ' per als seus amics') ?>"></label>
   <label class="c"><span>Text <small class="mut">(no cal)</small></span><textarea name="txt" maxlength="2000"><?= h((string)$c['txt']) ?></textarea></label>
  </div>
  <div class="mkc"><h3>📅 Dies de recollida <small class="mut">(toca els dies que es pot recollir; els festius, deixa'ls sense marcar)</small></h3>
   <label class="c"><span>Antelació (hores)</span><span><input name="hores" inputmode="numeric" value="<?= (int)($c['hores'] ?? 24) ?>" style="width:7ch" class="n"> <span class="mut">24 = el dia 21 s'ha d'encarregar com a molt tard el 19 (0 = fins al mateix dia)</span></span></label>
  <input type="hidden" name="dies" id="mkdies" value="<?= h((string)($c['dies'] ?? '')) ?>">
   <p><button type="button" class="bt" id="calA">◀</button> <b id="calN" style="display:inline-block;min-width:12em;text-align:center;font-size:18px"></b> <button type="button" class="bt" id="calS">▶</button> · <b id="calQ"></b> dies marcats <button type="button" class="bt" id="calB">Treure'ls tots</button></p>
   <div class="cal" id="cal"></div>
  </div>
  <div class="mkc"><h3>📷 Fotos <small class="mut">(fins a <?= AM_FOTOS ?>; surten grans a la primera pantalla)</small></h3>
   <div class="fotos"><?php for ($n = 1; $n <= AM_FOTOS; $n++): $te = in_array($n, $fotos, true); ?>
    <div class="foto"><?= $te ? '<img id="fv' . $n . '" src="amics_web.php?f=foto&amp;n=' . $n . '&amp;prova=1&amp;c=' . $cid . '&amp;t=' . time() . '" alt="Foto ' . $n . '">' : '<div class="buit" id="fb' . $n . '">📷</div><img id="fv' . $n . '" alt="" hidden>' ?>
     <input type="file" accept="image/*" data-n="<?= $n ?>" class="ffit"><input type="hidden" name="foto[<?= $n ?>]" id="fd<?= $n ?>">
     <input type="hidden" name="fora_foto[<?= $n ?>]" id="ff<?= $n ?>" value=""><button type="button" class="bt ftreu" data-n="<?= $n ?>"<?= $te ? '' : ' hidden' ?>>🗑 Treure la foto</button></div>
   <?php endfor; ?></div></div>
  <div class="mkc"><h3>🏪 Botigues on es recull <small class="mut">(en verd, les que el donen)</small></h3>
   <div class="quadres"><?php foreach ($totes as $k => $n) echo '<label class="quadre"><input type="checkbox" name="bot[]" value="' . $k . '"' . (!$tri || in_array($k, $tri, true) ? ' checked' : '')   /* 2.795 (l'usuari): totes = totes en verd */ . '> ' . h($k . ' · ' . $n) . '</label>'; ?></div></div>
  <div class="mkc">
   <label class="obrir"><input type="checkbox" name="actiu" value="1"<?= (int)$c['actiu'] ? ' checked' : '' ?>> 🟢 Campanya activa a la web</label>
   <p>Adreça: <span class="url"><?= h($host) ?></span>
   <?php if ($cid): ?> · <a class="bt" href="amics_web.php?prova=1&amp;c=<?= $cid ?>" target="_blank" rel="noopener">🧪 Provar la web</a> · <a class="bt" href="qr_cartell.php?web=amics&amp;c=<?= $cid ?>&amp;k=<?= h((string)($c['clau'] ?? '')) ?>" target="_blank" rel="noopener">📱 Cartell amb QR</a><?php endif; ?></p>
   <?php if ($cid): ?><p class="mut">🔒 L'adreça porta una clau de 14 lletres: només s'hi entra amb el <b>QR</b> (escriure-la a mà costa molt). <label><input type="checkbox" name="clau_nova" value="1"> Fer una clau nova</label> (el QR d'abans deixarà de funcionar)</p><?php endif; ?>
   <input type="hidden" name="desar" value="1">
  </div>
 </section>
 </form>
 <section id="mkp2"<?= $m === 'amics' ? '' : ' hidden' ?>>
  <?php $pis = []; try { $pis = am_trepitjats(); } catch (Throwable $e) { error_log('amics trepitjats: ' . $e->getMessage()); }
  if ($pis): ?><form method="post" class="mkc" style="background:#fff1c9;border:2px solid #e0a000"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="recupera" value="1">
   <b>⚠ <?= count($pis) ?> obsequi(s) no surten a Encàrrecs</b>: el tpvwin de la botiga ha fet servir el mateix número per a un altre client.
   <ul><?php foreach ($pis as $o) echo '<li>' . h($o['nom'] . ' · ' . ($totes[(int)$o['tienda']] ?? 'Botiga ' . (int)$o['tienda']) . ' · ' . date('d/m/Y', strtotime((string)$o['dia'])) . ' · ' . $o['any'] . '-' . $o['tpv_doc']) . '</li>'; ?></ul>
   <button class="bt">✔ Tornar-los a posar a Encàrrecs</button></form><?php endif; ?>
  <p><input type="search" id="mkcerca" placeholder="🔍 Cerca: nom, telèfon o població" style="font:inherit;font-size:17px;padding:8px 10px;width:min(420px,100%)"></p>
  <div class="lletres" id="mkll"><button type="button" class="on" data-l="">Tots</button><?php foreach (range('A', 'Z') as $l) echo '<button type="button" data-l="' . $l . '">' . $l . '</button>'; ?></div>
  <div class="det" id="mkdet" hidden></div>
  <div class="graella" id="mkgr"><?php foreach ($amics as $a): $rs = $rec[(int)$a['id']] ?? []; $fet = $rs && !array_filter($rs, fn($r) => !(int)$r['fet']); ?>
   <button type="button" class="amic <?= $rs ? ($fet ? 'fet' : 'pen') : '' ?>" data-id="<?= (int)$a['id'] ?>" data-k="<?= h(mb_strtolower($a['nom'] . ' ' . $a['tel'] . ' ' . $a['pob'])) ?>" data-l="<?= h(mb_strtoupper(mb_substr(trim((string)$a['nom']), 0, 1))) ?>"><b><?= h($a['nom']) ?></b><small>📞 <?= h($a['tel']) ?> · <?= h((string)$a['pob']) ?></small></button>
  <?php endforeach; if (!$amics) echo '<p class="mut">Encara no s\'hi ha apuntat ningú.</p>'; ?></div>
 </section>
 <section id="mkp3"<?= $m === 'est' ? '' : ' hidden' ?>>
  <?php if (!$cid): ?><p class="mut">Tria una campanya a dalt.</p><?php else: ?>
  <h3>📊 <?= h((string)$c['nom']) ?></h3>
  <div class="xifres"><div><b><?= $est['n'] ?></b>apuntats</div><div><b><?= $est['fet'] ?></b>ja l'han recollit</div><div><b><?= $est['n'] - $est['fet'] ?></b>falten</div></div>
  <div class="ests"><?php
   $taula = function (string $tit, array $d) use ($est) { if (!$d) return ''; $mx = max($d); $o = '<div class="mkc"><h3>' . h($tit) . '</h3><table>';
     foreach (array_slice($d, 0, 20, true) as $k => $n) $o .= '<tr><td>' . h((string)$k) . '</td><td class="n">' . $n . '</td><td class="n">' . ($est['n'] ? round(100 * $n / $est['n']) : 0) . '%</td><td><span class="barra" style="width:' . max(2, (int)round(160 * $n / $mx)) . 'px"></span></td></tr>';
     return $o . '</table></div>'; };
   echo $taula('🏪 Per botiga', $est['bot']) . $taula('🏘️ Per població', $est['pob']) . $taula('🎂 Per edat', $est['edat']) . $taula('🙂 Home / dona', $est['sexe']) . $taula('📅 Per dia de recollida', $est['dia']); ?></div>
  <?php endif; ?>
 </section>
 <form method="post" id="fesb" hidden><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="esborrar" id="esbid"></form>
</div>
<script>
(function () {
  'use strict';
  var A = <?= json_encode(array_map(fn($a) => ['id' => (int)$a['id'], 'nom' => $a['nom'], 'tel' => $a['tel'], 'pob' => (string)$a['pob'], 'email' => (string)$a['email'],
      'edat' => AM_EDATS[(string)$a['edat']] ?? '', 'sexe' => AM_SEXES[(string)$a['sexe']] ?? '', 'promo' => (int)($a['promo'] ?? 0), 'alta' => date('d/m/Y', strtotime((string)$a['creat'])),
      'r' => array_map(fn($r) => ['c' => $campNom[(int)$r['camp']] ?? ('Campanya ' . (int)$r['camp']), 'b' => $totes[(int)$r['tienda']] ?? ('Botiga ' . (int)$r['tienda']), 'd' => date('d/m/Y', strtotime((string)$r['dia'])), 'doc' => $r['any'] . '-' . $r['tpv_doc'], 'fet' => (int)$r['fet'], 'sense' => (int)$r['sense'], 'pis' => (int)$r['pis']], $rec[(int)$a['id']] ?? [])], $amics), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
  var $ = function (i) { return document.getElementById(i); };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  document.getElementById('mkinfb') && (document.getElementById('mkinfb').onclick = function () { $('mkinf').hidden = !$('mkinf').hidden; });
  // fotos: el navegador les fa petites (1200 px, JPG) abans d'enviar-les
  Array.prototype.forEach.call(document.querySelectorAll('.ffit'), function (inp) {
    inp.onchange = function () { var f = inp.files && inp.files[0]; if (!f) return; var n = inp.dataset.n, r = new FileReader();
      r.onload = function () { var im = new Image(); im.onload = function () { var k = Math.min(1, 1200 / Math.max(im.width, im.height)), cv = document.createElement('canvas');
        cv.width = Math.round(im.width * k); cv.height = Math.round(im.height * k); cv.getContext('2d').drawImage(im, 0, 0, cv.width, cv.height);
        var d = cv.toDataURL('image/jpeg', 0.84); $('fd' + n).value = d; $('ff' + n).value = ''; var tb = inp.parentNode.querySelector('.ftreu'); if (tb) tb.hidden = false; var v = $('fv' + n); v.src = d; v.hidden = false; if ($('fb' + n)) $('fb' + n).hidden = true; }; im.src = r.result; };
      r.readAsDataURL(f); };
  });
  if ($('art')) $('art').addEventListener('change', function () { var v = +$('art').value; if (!v) { $('artn').textContent = ''; return; } fetch('marketing.php?artnom=' + v, {credentials: 'same-origin'}).then(function (r) { return r.text(); }).then(function (x) { $('artn').textContent = x || 'no existeix'; }); });
  // calendari dels dies de recollida (2.793): un toc marca o desmarca el dia
  (function () { var inp = $('mkdies'); if (!inp) return; var sel = {}; inp.value.split(',').forEach(function (d) { if (d) sel[d] = 1; });
    var p = Object.keys(sel).sort()[0], ara = new Date(), m = p ? new Date(+p.slice(0, 4), +p.slice(5, 7) - 1, 1) : new Date(ara.getFullYear(), ara.getMonth(), 1);
    var MES = ['gener', 'febrer', 'març', 'abril', 'maig', 'juny', 'juliol', 'agost', 'setembre', 'octubre', 'novembre', 'desembre'], avui = ara.toISOString().slice(0, 10);
    var z = function (n) { return (n < 10 ? '0' : '') + n; };
    function pinta() { var y = m.getFullYear(), mo = m.getMonth(), o = ['dl', 'dt', 'dc', 'dj', 'dv', 'ds', 'dg'].map(function (d) { return '<span>' + d + '</span>'; }).join('');
      var bl = (new Date(y, mo, 1).getDay() + 6) % 7; for (var i = 0; i < bl; i++) o += '<i></i>';
      for (var d = 1; d <= new Date(y, mo + 1, 0).getDate(); d++) { var k = y + '-' + z(mo + 1) + '-' + z(d), w = new Date(y, mo, d).getDay();
        o += '<button type="button" data-d="' + k + '" class="' + (sel[k] ? 'on ' : '') + (k < avui ? 'pas ' : '') + (w === 0 ? 'dg' : '') + '">' + d + '</button>'; }
      $('cal').innerHTML = o; $('calN').textContent = MES[mo] + ' ' + y; var ks = Object.keys(sel).sort(); inp.value = ks.join(','); $('calQ').textContent = ks.length; }
    $('cal').onclick = function (e) { var b = e.target.closest('button'); if (!b) return; var k = b.dataset.d; if (sel[k]) delete sel[k]; else sel[k] = 1; pinta(); };
    $('calA').onclick = function () { m = new Date(m.getFullYear(), m.getMonth() - 1, 1); pinta(); };
    $('calS').onclick = function () { m = new Date(m.getFullYear(), m.getMonth() + 1, 1); pinta(); };
    $('calB').onclick = function () { sel = {}; pinta(); };
    pinta(); })();
  // 2.794 (l'usuari: «para quitar una foto no me la has puesto»): botó a cada foto; es treu en desar
  Array.prototype.forEach.call(document.querySelectorAll('.ftreu'), function (b) { b.onclick = function () { var n = b.dataset.n, v = $('fv' + n);
    $('fd' + n).value = ''; $('ff' + n).value = '1'; v.hidden = true; v.removeAttribute('src'); if ($('fb' + n)) $('fb' + n).hidden = false; else { var e = document.createElement('div'); e.className = 'buit'; e.id = 'fb' + n; e.textContent = '📷'; v.parentNode.insertBefore(e, v); }
    var fi = b.parentNode.querySelector('.ffit'); if (fi) fi.value = ''; b.hidden = true; }; });
  // amics: cerca, lletres i fitxa
  var ll = '';
  function filtra() { var t = ($('mkcerca').value || '').trim().toLowerCase();
    Array.prototype.forEach.call($('mkgr').querySelectorAll('.amic'), function (b) { b.hidden = !!(t && b.dataset.k.indexOf(t) < 0) || !!(ll && b.dataset.l !== ll); }); }
  $('mkcerca').oninput = filtra;
  $('mkll').onclick = function (e) { var b = e.target.closest('button'); if (!b) return; ll = b.dataset.l; Array.prototype.forEach.call($('mkll').children, function (x) { x.classList.toggle('on', x === b); }); filtra(); };
  $('mkgr').onclick = function (e) { var b = e.target.closest('.amic'); if (!b) return; var a = A.filter(function (x) { return x.id === +b.dataset.id; })[0]; if (!a) return;
    Array.prototype.forEach.call($('mkgr').children, function (x) { x.classList.toggle('on', x === b); });
    $('mkdet').hidden = false;
    $('mkdet').innerHTML = '<h3>👤 ' + esc(a.nom) + '</h3><p>📞 ' + esc(a.tel) + ' · 🏘️ ' + esc(a.pob) + (a.email ? ' · ✉️ ' + esc(a.email) : '') + (a.edat ? ' · 🎂 ' + esc(a.edat) : '') + (a.sexe ? ' · ' + esc(a.sexe) : '') + (a.promo ? ' · 📣 vol promocions' : ' · 🚫 sense promocions') + ' · amic des del ' + esc(a.alta) + '</p>'
      + (a.r.length ? '<table><tr><th>Campanya</th><th>Botiga</th><th>Dia</th><th>Encàrrec</th><th>Estat</th></tr>' + a.r.map(function (r) { return '<tr><td>' + esc(r.c) + '</td><td>' + esc(r.b) + '</td><td>' + esc(r.d) + '</td><td>' + esc(r.doc) + '</td><td>' + (r.pis ? '⚠ No és a Encàrrecs (el tpvwin ha fet servir aquest número)' : r.fet ? '✅ Recollit' : r.sense ? '— (encàrrec esborrat)' : '⏳ Per recollir') + '</td></tr>'; }).join('') + '</table>' : '')
      + '<p><button type="button" class="bt" id="mkesb">🗑 Esborrar aquest amic</button> <small class="mut">(també els obsequis que encara no ha recollit)</small></p>';
    $('mkesb').onclick = function () { $('esbid').value = a.id; $('fesb').requestSubmit ? $('fesb').requestSubmit() : $('fesb').submit(); };
  };
})();
</script>
<?php finestra_fi(); foot();
