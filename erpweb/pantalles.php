<?php
// Utilitats > Configuració Pantalles (24/11/2026, l'usuari; com FACWIN Gpant + ArtConfPant): les PANTALLES DE BOTONS de l'Oficina i l'Obrador
// (pantalla de venda de les botigues i de l'obrador, de compra i de fabricació). Taules t15pant (pantalles), t15gp (grups, num = pantalla)
// i t15cp (botons, num = pantalla; tpv_tip 'C' = botó d'un grup, tpv_cai = grup, tpv_nump = pàgina, tpv_pos = posició 1..25).
//   1) PANTALLES: nova, canviar el nom, COPIAR-ne una altra (grups i botons) i esborrar (no si la fa servir una botiga o un terminal).
//   2) GRUPS de la pantalla: nou, nom, ordre, esborrar (amb els seus botons).
//   3) BOTONS del grup: graella de 5 × 5 per pàgina (com la caixa); tocar una casella = l'article i els textos del botó, color i negreta.
//   Les subpantalles (tpv_tip 'A') de FACWIN es mantenen com estan (aquí no es toquen).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require_login();
const PANT_COLORS = ['' => '—', 'clBlack' => 'Negre', 'clRed' => 'Vermell', 'clGreen' => 'Verd', 'clBlue' => 'Blau', 'clPurple' => 'Morat', 'clMaroon' => 'Granat', 'clTeal' => 'Turquesa', 'clOlive' => 'Oliva', 'clNavy' => 'Marí', 'clGray' => 'Gris'];
const PANT_CSS = ['clBlack' => '#000', 'clRed' => '#e00000', 'clGreen' => '#007a00', 'clBlue' => '#0030c0', 'clPurple' => '#800080', 'clMaroon' => '#800000', 'clTeal' => '#007070', 'clOlive' => '#707000', 'clNavy' => '#000080', 'clGray' => '#606060'];
$p = (int)($_GET['p'] ?? $_POST['p'] ?? 0); $g = (int)($_GET['g'] ?? $_POST['g'] ?? 0); $n = max(1, (int)($_GET['n'] ?? $_POST['n'] ?? 1)); $pos = (int)($_GET['pos'] ?? 0);
// 2.136 (l'usuari, com FACWIN: «a la primera línia tenim les botigues, codi i nom, és un desplegable, seleccionem botiga»):
// $b = la botiga triada; si no es diu quina pantalla, s'obre la seva (t49ten.em_pant, la «Pantalla Venta» de la fitxa Botiga)
$b = (int)($_GET['b'] ?? $_POST['b'] ?? 0); $mm = (int)!empty($_GET['mm'] ?? $_POST['mm'] ?? 0);   // 2.137: mm = «Modificar Menú/Submenú» obert
// 2.138 (l'usuari: «doble clic obre la fitxa del botó i l'omplim com ens interessi: com a submenú, colors o quin preu ha d'agafar»):
// $sm = SUBMENÚ que s'està veient (botons tpv_tip 'A' amb tpv_cai = sm, com la caixa); 0 = els botons del grup (tpv_tip 'C', tpv_cai = grup)
$sm = (int)($_GET['sm'] ?? $_POST['sm'] ?? 0);
$TIP = $sm ? 'A' : 'C';
$bots = []; try { foreach (q('SELECT em_cod, em_nom, em_pant FROM t49ten ORDER BY em_cod') as $r) $bots[(int)$r['em_cod']] = $r; } catch (Throwable $e) {}
if ($b && !isset($bots[$b])) $b = 0;
if ($b && !$p && !isset($_POST['a'])) $p = (int)($bots[$b]['em_pant'] ?? 0);
$url = function (array $x = []) use (&$p, &$g, &$n, &$b, $mm, $sm): string { return 'pantalles.php?' . http_build_query(array_filter(array_merge(['b' => $b, 'p' => $p, 'g' => $g, 'n' => $n, 'mm' => $mm, 'sm' => $sm], $x), fn($v, $k) => !in_array($k, ['mm', 'sm'], true) || $v, ARRAY_FILTER_USE_BOTH)); };   // amb el grup actual (es tria més avall)
$msg = isset($_GET['ok']) ? t('Desat.') : ''; $err = '';
/** Qui fa servir la pantalla (botigues i terminals): no es pot esborrar. */
function pant_usos(int $p): array {
    $u = [];
    try { foreach (q('SELECT em_cod, em_nom FROM t49ten WHERE em_pant = ?', [$p]) as $r) $u[] = t('Botiga') . ' ' . $r['em_cod'] . ' ' . trim((string)$r['em_nom']); } catch (Throwable $e) {}
    try { foreach (q('SELECT em_ter, em_des FROM terminal WHERE em_pant = ? OR em_pantf = ?', [$p, $p]) as $r) $u[] = t('Terminal') . ' ' . $r['em_ter'] . ' ' . trim((string)$r['em_des']); } catch (Throwable $e) {}
    return $u;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $a = (string)($_POST['a'] ?? '');
    try {
        db()->beginTransaction();
        if ($a === 'pant_nova') {           // PANTALLA nova (o copiada d'una altra, com FACWIN «Copiar»)
            $c = (int)($_POST['cod'] ?? 0) ?: (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 m FROM t15pant')['m'] ?? 1);
            $des = trim((string)($_POST['des'] ?? '')); if ($des === '') throw new RuntimeException(t('Posa el nom de la pantalla.'));
            if (q1('SELECT 1 x FROM t15pant WHERE g_cod = ?', [$c])) throw new RuntimeException(t('Ja hi ha una pantalla amb aquest codi.'));
            $de = (int)($_POST['copia'] ?? 0);
            $tip = $de ? (q1('SELECT g_tip FROM t15pant WHERE g_cod = ?', [$de])['g_tip'] ?? null) : null;
            ex('INSERT INTO t15pant (g_cod, g_des, g_tip) VALUES (?, ?, ?)', [$c, mb_substr($des, 0, 30), $tip]);
            if ($de) {
                ex('INSERT INTO t15gp (num, g_cod, g_des, g_bmp, g_pos) SELECT ?, g_cod, g_des, g_bmp, g_pos FROM t15gp WHERE num = ?', [$c, $de]);
                ex('INSERT INTO t15cp (num, tpv_tip, tpv_cai, tpv_nump, tpv_pos, tpv_art, tpv_pan, tpv_des, tpv_des1, tpv_des2, tpv_bmp, tpv_col, tpv_bold, tpv_flat, tpv_tar, tpv_pda, tpv_pda1, tpv_pda2)
                    SELECT ?, tpv_tip, tpv_cai, tpv_nump, tpv_pos, tpv_art, tpv_pan, tpv_des, tpv_des1, tpv_des2, tpv_bmp, tpv_col, tpv_bold, tpv_flat, tpv_tar, tpv_pda, tpv_pda1, tpv_pda2 FROM t15cp WHERE num = ?', [$c, $de]);
            }
            registre('pantalla_nova', "$c $des" . ($de ? " (còpia de $de)" : ''));
            db()->commit(); header('Location: pantalles.php?mm=' . $mm . '&b=' . $b . '&p=' . $c . '&ok=1'); exit;
        }
        if (!$p || !q1('SELECT 1 x FROM t15pant WHERE g_cod = ?', [$p])) throw new RuntimeException(t('Tria una pantalla.'));
        if ($a === 'bot_pant') {            // 2.136: aquesta pantalla passa a ser la de la botiga triada
            if (!$b) throw new RuntimeException(t('Tria una botiga.'));
            ex('UPDATE t49ten SET em_pant = ? WHERE em_cod = ?', [$p, $b]);
            registre('pantalla_botiga', "botiga $b → pantalla $p");
            db()->commit(); header('Location: ' . $url(['ok' => 1])); exit;
        }
        if ($a === 'pant_nom') { ex('UPDATE t15pant SET g_des = ? WHERE g_cod = ?', [mb_substr(trim((string)$_POST['des']), 0, 30), $p]); }
        elseif ($a === 'pant_esb') {
            if ($u = pant_usos($p)) throw new RuntimeException(t('No es pot esborrar: la fan servir') . ' ' . implode(', ', $u) . '.');
            ex('DELETE FROM t15cp WHERE num = ?', [$p]); ex('DELETE FROM t15gp WHERE num = ?', [$p]); ex('DELETE FROM t15pant WHERE g_cod = ?', [$p]);
            registre('pantalla_esborrar', (string)$p); db()->commit(); header('Location: pantalles.php?mm=' . $mm . '&b=' . $b . '&ok=1'); exit;
        }
        elseif ($a === 'grup_nou') {        // GRUP nou: el codi i la posició següents
            $des = trim((string)($_POST['des'] ?? '')); if ($des === '') throw new RuntimeException(t('Posa el nom del grup.'));
            $c = (int)(q1('SELECT COALESCE(MAX(g_cod), 0) + 1 m FROM t15gp WHERE num = ?', [$p])['m'] ?? 1);
            $o = (int)(q1('SELECT COALESCE(MAX(g_pos), 0) + 1 m FROM t15gp WHERE num = ?', [$p])['m'] ?? 1);
            ex('INSERT INTO t15gp (num, g_cod, g_des, g_pos) VALUES (?, ?, ?, ?)', [$p, $c, mb_substr($des, 0, 25), $o]);
            db()->commit(); header('Location: ' . $url(['g' => $c, 'n' => 1, 'ok' => 1])); exit;
        }
        elseif ($a === 'grup_nom') { ex('UPDATE t15gp SET g_des = ? WHERE num = ? AND g_cod = ?', [mb_substr(trim((string)$_POST['des']), 0, 25), $p, $g]); }
        elseif ($a === 'grup_mou') {        // ordre: amunt / avall (s'intercanvia la posició amb el del costat)
            $gs = q('SELECT g_cod FROM t15gp WHERE num = ? ORDER BY g_pos, g_cod', [$p]); $ids = array_map(fn($r) => (int)$r['g_cod'], $gs);
            $i = array_search($g, $ids, true); $j = $i === false ? false : $i + ((int)$_POST['dir'] < 0 ? -1 : 1);
            if ($i !== false && $j >= 0 && $j < count($ids)) { [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]]; foreach ($ids as $o => $c) ex('UPDATE t15gp SET g_pos = ? WHERE num = ? AND g_cod = ?', [$o + 1, $p, $c]); }
        }
        elseif ($a === 'grup_esb') {
            ex("DELETE FROM t15cp WHERE num = ? AND tpv_tip = 'C' AND tpv_cai = ?", [$p, $g]); ex('DELETE FROM t15gp WHERE num = ? AND g_cod = ?', [$p, $g]);
            db()->commit(); header('Location: pantalles.php?mm=' . $mm . '&b=' . $b . '&p=' . $p . '&ok=1'); exit;
        }
        elseif ($a === 'boto' || $a === 'boto_esb') {   // BOTÓ d'una casella del grup (pàgina n, posició pos)
            $cai = $sm ?: $g;
            $pos = (int)($_POST['pos'] ?? 0); if (!$cai || $pos < 1 || $pos > 25) throw new RuntimeException(t('Posició no vàlida.'));
            $wh = "num = ? AND tpv_tip = ? AND tpv_cai = ? AND tpv_nump = ? AND tpv_pos = ?"; $wp = [$p, $TIP, $cai, $n, $pos];
            if ($a === 'boto_esb') ex("DELETE FROM t15cp WHERE $wh", $wp);
            else {
                $art = (int)($_POST['art'] ?? 0); $ar = $art ? q1('SELECT art_cod, art_des FROM articles WHERE art_cod = ?', [$art]) : null;
                // 2.139: SUBMENÚ com FACWIN: casella «Submenú» → el botó obre el submenú amb el CODI DEL SEU ARTICLE (Submenú 2101 = CROISSANTS SUB MENU)
                if (!$ar) throw new RuntimeException(t("L'article no existeix.") . ($art ? " ($art)" : ''));
                $pan = !empty($_POST['sub']) ? (string)$art : '';
                $tar = (int)($_POST['tar'] ?? 0) ?: null;   // tarifa del botó (buit = la de la caixa)
                $d = trim((string)($_POST['d'] ?? '')); $d1 = trim((string)($_POST['d1'] ?? '')); $d2 = trim((string)($_POST['d2'] ?? ''));
                // 2.141 (l'usuari: «en fer clic a la icona ha d'agafar el codi de l'article i el nom; després el podem canviar o deixar»):
                // sense text, el NOM de l'article repartit a les 3 línies de 15 (sense tallar paraules)
                if ($d === '' && $d1 === '' && $d2 === '') {
                    $ls = ['', '', '']; $k = 0;
                    foreach (preg_split('/\s+/u', trim((string)$ar['art_des'])) as $par) {
                        while ($k < 3 && $ls[$k] !== '' && mb_strlen($ls[$k] . ' ' . $par) > 15) $k++;
                        if ($k >= 3) break;
                        $ls[$k] = $ls[$k] === '' ? mb_substr($par, 0, 15) : $ls[$k] . ' ' . $par;
                    }
                    [$d, $d1, $d2] = $ls;
                } elseif ($d === '') $d = mb_substr((string)$ar['art_des'], 0, 15);
                $col = (string)($_POST['col'] ?? ''); if (!isset(PANT_COLORS[$col])) $col = '';
                $v = [$art, mb_substr($d, 0, 15), mb_substr($d1, 0, 15) ?: null, mb_substr($d2, 0, 15) ?: null, $col ?: null, !empty($_POST['bold']) ? 1 : 0, $pan !== '' ? $pan : null, $tar];
                // 2.139: Icona Transparent (tpv_flat) i Imatge (tpv_bmp); el botó que ve d'arrossegar un article no els porta: es deixen com estaven
                $ext = isset($_POST['bmp']) ? [', tpv_flat = ?, tpv_bmp = ?', [!empty($_POST['flat']) ? 1 : 0, mb_substr(trim((string)$_POST['bmp']), 0, 50) ?: null]] : ['', []];
                if (q1("SELECT 1 x FROM t15cp WHERE $wh", $wp)) ex("UPDATE t15cp SET tpv_art = ?, tpv_des = ?, tpv_des1 = ?, tpv_des2 = ?, tpv_col = ?, tpv_bold = ?, tpv_pan = ?, tpv_tar = ?{$ext[0]} WHERE $wh", array_merge($v, $ext[1], $wp));
                else ex("INSERT INTO t15cp (tpv_art, tpv_des, tpv_des1, tpv_des2, tpv_col, tpv_bold, tpv_pan, tpv_tar, num, tpv_tip, tpv_cai, tpv_nump, tpv_pos) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)", array_merge($v, $wp));
                if ($ext[0] !== '') ex("UPDATE t15cp SET tpv_flat = ?, tpv_bmp = ? WHERE $wh", array_merge($ext[1], $wp));
            }
            // 2.177 (l'usuari: «con aceptar vuelve al menú de pantalla»): des d'✔ Acceptar no s'obre la fitxa del botó
            db()->commit(); header('Location: ' . $url(['pos' => $a === 'boto_esb' || !empty($_POST['tornar']) ? 0 : $pos, 'ok' => 1])); exit;
        }
        db()->commit(); header('Location: ' . $url(['ok' => 1])); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb pantalles: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}

$pants = []; try { $pants = q('SELECT p.g_cod, p.g_des, (SELECT COUNT(*) FROM t15gp g WHERE g.num = p.g_cod) ng, (SELECT COUNT(*) FROM t15cp c WHERE c.num = p.g_cod) nb FROM t15pant p ORDER BY p.g_cod'); } catch (Throwable $e) { $err = $err ?: motivo_bd($e); }
$pr = null; foreach ($pants as $x) if ((int)$x['g_cod'] === $p) $pr = $x;
$grups = $pr ? q('SELECT g_cod, g_des, g_pos, g_bmp FROM t15gp WHERE num = ? ORDER BY g_pos, g_cod', [$p]) : [];
if ($pr && !$g && $grups) $g = (int)$grups[0]['g_cod'];
$gr = null; foreach ($grups as $x) if ((int)$x['g_cod'] === $g) $gr = $x;
$cel = []; $maxN = 1;
if ($gr || ($pr && $sm)) {   // 2.138: o els botons d'un submenú (tpv_tip 'A')
    foreach (q("SELECT c.*, a.art_des FROM t15cp c LEFT JOIN articles a ON a.art_cod = c.tpv_art WHERE c.num = ? AND c.tpv_tip = ? AND c.tpv_cai = ? AND c.tpv_nump = ?", [$p, $TIP, $sm ?: $g, $n]) as $r) $cel[(int)$r['tpv_pos']] = $r;
    $maxN = max($n, (int)(q1('SELECT MAX(tpv_nump) m FROM t15cp WHERE num = ? AND tpv_tip = ? AND tpv_cai = ?', [$p, $TIP, $sm ?: $g])['m'] ?? 1));
}
$ed = $pos ? ($cel[$pos] ?? ['tpv_art' => '', 'tpv_des' => '', 'tpv_des1' => '', 'tpv_des2' => '', 'tpv_col' => '', 'tpv_bold' => 0, 'tpv_pan' => '', 'tpv_tar' => '', 'art_des' => '']) : null;
// 2.138: submenús que ja hi ha a la pantalla [nº => nom del botó que hi porta] i tarifes (per a la fitxa del botó)
$subms = []; $tarifes = [];
if ($pr) {
    try { foreach (q("SELECT DISTINCT tpv_cai c FROM t15cp WHERE num = ? AND tpv_tip = 'A' ORDER BY 1", [$p]) as $r) $subms[(int)$r['c']] = ''; } catch (Throwable $e) {}
    try { foreach (q("SELECT tpv_pan, MAX(tpv_des) d FROM t15cp WHERE num = ? AND COALESCE(tpv_pan, '') <> '' GROUP BY tpv_pan", [$p]) as $r) $subms[(int)$r['tpv_pan']] = trim((string)$r['d']); } catch (Throwable $e) {}
    ksort($subms);
    try { foreach (q('SELECT g_cod, g_des FROM artnomt ORDER BY g_cod') as $r) $tarifes[(int)$r['g_cod']] = (string)$r['g_des']; } catch (Throwable $e) {}
}
$csrf = '<input type="hidden" name="csrf" value="' . h(csrf()) . '">';
$hid = function (array $x = []) use ($csrf, &$p, &$g, &$n, &$b, $mm, $sm): string {
    $o = $csrf; foreach (array_merge(['b' => $b, 'p' => $p, 'g' => $g, 'n' => $n, 'mm' => $mm, 'sm' => $sm], $x) as $k => $v) $o .= '<input type="hidden" name="' . h((string)$k) . '" value="' . h((string)$v) . '">'; return $o; };
head('Configuració Pantalles');
// 2.140: amb la pantalla oberta, sense barra d'icones a dalt (Sortir és a baix, com FACWIN): així hi cap tot
finestra('Configuració Pantalles', 'eines', $pr ? [] : [['sortir', 'Sortir', 'href:inici.php']]);
?>
<style>
.cpant{display:grid;grid-template-columns:260px 230px 1fr;gap:10px;align-items:start}
.cpant section{background:#fff;border:1px solid var(--line,#c5d0e0);border-radius:6px;padding:8px}
.cpant h3{margin:0 0 6px;font-size:14px;color:#1d3f73}
.cpant .ll a{display:flex;justify-content:space-between;gap:6px;padding:5px 6px;border-radius:4px;text-decoration:none;color:#222}
.cpant .ll a.on{background:#1d56a5;color:#fff}.cpant .ll small{opacity:.7}
.cpant form.inl{display:flex;gap:4px;flex-wrap:wrap;margin-top:6px}.cpant form.inl input[type=text]{flex:1;min-width:6em}
.cpant .graella{display:grid;grid-template-columns:repeat(5,1fr);gap:4px}
.cpant .graella a{min-height:66px;border:1px solid #cfc8b3;border-radius:4px;background:linear-gradient(#fff,#ece6d7);display:flex;flex-direction:column;align-items:center;justify-content:center;
  font-size:12px;text-align:center;text-decoration:none;color:#222;padding:2px;text-transform:uppercase;overflow:hidden}
.cpant .graella a.buit{background:#f6f4ee;color:#bbb;border-style:dashed}.cpant .graella a.sel{outline:3px solid #e09a00}
.cpant .graella small{font-size:10px;color:#888;text-transform:none}
.cpant .pags{display:flex;gap:6px;align-items:center;margin:0 0 6px}
.cpant .edb{margin-top:10px;padding:8px;border:2px solid #e09a00;border-radius:6px;background:#fffaf0}
.cpant .edb .fila{display:flex;gap:8px;flex-wrap:wrap;align-items:end;margin-bottom:6px}.cpant .edb label{display:flex;flex-direction:column;font-size:12px;color:#555}
.cpant .err{color:#b3261e;font-weight:700}.cpant .ok{color:#2e7d32;font-weight:700}
@media (max-width:1000px){.cpant{grid-template-columns:1fr}}
</style>
<?php // 2.136: PRIMERA LÍNIA, la botiga (codi · nom) en un desplegable; triada, s'obre la seva pantalla i es pot canviar quina fa servir
  $bp = $b ? (int)($bots[$b]['em_pant'] ?? 0) : 0; ?>
<form method="get" class="cbot">
 <label><b><?= h(t('Botiga')) ?></b> <select name="b" onchange="this.form.submit()"><option value="0">— <?= h(t('totes les pantalles')) ?> —</option>
  <?php foreach ($bots as $k => $x) echo '<option value="' . $k . '"' . ($k === $b ? ' selected' : '') . '>' . $k . ' · ' . h(trim((string)$x['em_nom'])) . '</option>'; ?></select></label>
 <button type="button" class="binf" onclick="document.getElementById('pInf').hidden=false" title="<?= h(t('Com funciona aquesta pantalla')) ?>">INF</button>
 <?php if ($b): ?><span><?= h(t('Pantalla de la botiga')) ?>: <b><?php $pn = ''; foreach ($pants as $x) if ((int)$x['g_cod'] === $bp) $pn = $x['g_cod'] . ' · ' . $x['g_des']; echo h($pn ?: t('cap')); ?></b></span><?php endif; ?>
</form>
<?php if (!$pr && !$mm): ?>
<div class="cbot" style="padding:14px 10px"><span><?= h(t('Tria la botiga a la primera línia: s\'obre la pantalla de botons de la seva caixa.')) ?></span>
 <a href="pantalles.php?b=<?= $b ?>&amp;mm=1" style="margin-left:auto"><?= h(t('Modificar Menú/Submenú')) ?> (<?= h(t('pantalles i grups')) ?>)</a></div>
<?php endif; ?>
<?php if ($b && $pr && $p !== $bp): ?>
<form method="post" class="cbot"><?= $hid(['a' => 'bot_pant']) ?><span class="mut"><?= h(t('Estàs veient la pantalla')) ?> <?= $p ?> · <?= h((string)$pr['g_des']) ?>.</span>
 <button type="submit" onclick="return confirm('<?= h(t('Posar aquesta pantalla a la botiga?')) ?>')">✔ <?= h(t('Posar-la a la botiga')) ?> <?= $b ?></button></form>
<?php endif; ?>
<?php // 2.142 (l'usuari: «el que m'ha agradat és posar un botó INF a les pantalles: posa'n un aquí explicant com va la pantalla, com un manual») ?>
<div class="pmod" id="pInf" hidden onclick="if (event.target === this) this.hidden = true"><div class="pinf">
 <div class="fbcap"><b><?= h(t('Configuració Pantalla · com funciona')) ?></b><a href="#" class="fbx" onclick="document.getElementById('pInf').hidden=true;return false">✕</a></div>
 <?php foreach ([
   ['1. Botiga', "A la primera línia tria la botiga (codi · nom): s'obre la pantalla de botons que fa servir la seva caixa. Al costat surt quina és. Si mires una altra pantalla de la llista, surt el botó «Posar-la a la botiga» per canviar-la."],
   ['2. Articles (esquerra)', "La llista de tots els articles, de dalt a baix, amb la barra i el total. Amb el cercador de dalt es troben pel codi o pel nom. En VERMELL, els que ja són en algun botó d'aquesta pantalla (es poden tornar a posar: la caixa avisa «ja existent. Continuar?»)."],
   ['3. Grups (a dalt a la dreta)', "Els grups de la caixa (PANADERIA, BOLLERIA...). Toca'n un per veure els seus botons."],
   ['4. Posar un article en un botó', "Clic a l'article (es posa blau), ves al grup o submenú on el vols (l'article continua triat), clic a una casella buida (es posa verda amb el codi) i ✔ Acceptar a baix. Un altre clic a la casella verda la desmarca. També es pot arrossegar. El botó agafa el codi i el nom de l'article (repartit a les 3 línies) i s'obre la seva fitxa per canviar-lo o deixar-lo com està. Si la casella ja tenia botó, pregunta abans."],
   ['5. Fitxa del botó (doble clic)', "Descripció (3 línies), Color, Tarifa (en blanc = la tarifa general de la botiga), Submenú (el botó obre el submenú amb el codi del seu article; «Obrir el submenú» per posar-hi els botons), Icona Transparent, Lletra Negreta i Imatge. La paperera treu el botó; la ✓ verda desa; la ✕ o clicar fora tanca sense desar."],
   ['6. Pàgines i submenús', "Cada grup pot tenir més d'una pàgina de 25 botons (◀ ▶, «Pàgina nova»). Un clic a un botó ▸ Submenú l'obre, encara que hi hagi un article triat (l'article es manté triat per deixar-lo dins del submenú). Dins d'un submenú, «Tornar al grup» torna enrere."],
   ['7. A la caixa', "El botó ensenya la seva descripció; al tiquet surt el nom de l'article. Amb tarifa al botó, agafa aquell preu; sense, la tarifa de la caixa."],
   ['8. Icones de baix', "Impressora: llistat de tots els botons de la pantalla (Art. · Descripció · Menú · Art.Sub. · Tarifa). Llista: cerca un article i diu en quin menú és (agafa el triat a la llista o demana el codi). Porta: sortir."],
   ['9. Modificar Menú/Submenú', "La casella de baix a l'esquerra ensenya les pantalles i els grups: pantalla nova (buida o còpia d'una altra), canviar el nom, esborrar; grup nou, nom, ordre (amunt / avall) i esborrar."],
 ] as [$tt, $tx]) echo '<p><b>' . h(t($tt)) . '</b><br>' . h(t($tx)) . '</p>'; ?>
</div></div>
<style>.pmod{position:fixed;inset:0;background:rgba(0,0,0,.25);display:flex;align-items:center;justify-content:center;z-index:50}.pmod[hidden]{display:none}
 .pinf{background:#fffde8;border-radius:6px;padding:12px 18px;max-width:760px;width:calc(100% - 40px);max-height:calc(100vh - 60px);overflow:auto;font-size:14px;line-height:1.45;box-shadow:0 8px 30px rgba(0,0,0,.35)}
 .pinf p{margin:0 0 10px}.pinf p b{color:#1d3f73}
 .binf{font:700 12px/1 system-ui,sans-serif;padding:5px 8px;border:1px solid #1d56a5;border-radius:3px;background:#fff;color:#1d56a5;cursor:pointer}.binf:hover{background:#1d56a5;color:#fff}
 .fbcap{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}.fbx{text-decoration:none;font-size:18px;color:#333}</style>
<style>.feines:empty{display:none}
 /* 2.140: erp.css estira els formularis fills de .fcos (flex:1, en columna): la línia de la botiga no */
 .finestra > .fcos > form.cbot{flex:none;flex-direction:row}.finestra > .fcos > .cpv{flex:1;min-height:0}
 .cbot{display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;margin:0 0 8px;padding:6px 8px;background:#fff;border:1px solid var(--line,#c5d0e0);border-radius:6px}.cbot select{font-size:15px;padding:3px 6px;min-width:22em}</style>
<?php if ($msg) echo '<p class="ok" role="status">✔ ' . h($msg) . '</p>'; if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
<?php
// 2.137 (l'usuari, amb la foto de FACWIN «Configuració Pantalla CAN GIRABENT»): a l'ESQUERRA la llista d'articles (Codi · Descripció) de dalt a baix,
// com la pantalla de tiquets, amb el total; a la DRETA a dalt els GRUPS com a botons amb imatge i a sota els BOTONS del grup (5 × 5, imatge,
// text i color, com la caixa). Per posar un article en un botó: arrossegar-lo de la llista a la casella, o tocar l'article i després la casella.
// Tocar una casella sense article triat = editar el botó (textos, color, negreta). «Modificar Menú/Submenú» = pantalles i grups (nou, nom, ordre...).
// En vermell, els articles que ja són en algun botó d'aquesta pantalla.
$bmpUrl = function (?string $b): string {   // com img() de la caixa: tpvweb/assets/bmp/<nom>.png (minúscules, sense .bmp)
    $b = trim((string)$b); if ($b === '') return '';
    $f = strtolower(preg_replace('/\.bmp$/i', '', basename(str_replace('\\', '/', $b))));
    return '../tpvweb/assets/bmp/' . rawurlencode($f) . '.png';
};
$arts = []; $enPant = [];
if ($pr) {
    try { $arts = q('SELECT art_cod, art_des FROM articles WHERE art_baj IS NULL ORDER BY art_cod'); } catch (Throwable $e) {}
    try { foreach (q('SELECT DISTINCT tpv_art FROM t15cp WHERE num = ? AND tpv_art IS NOT NULL', [$p]) as $r) $enPant[(int)$r['tpv_art']] = 1; } catch (Throwable $e) {}
}
// 2.177 (l'usuari: «cuando entramos no ha de abrir la pantalla de grupos»): pantalles i grups només amb «Modificar Menú/Submenú»
$modMenu = (bool)$mm;
?>
<style>
.cpv{display:grid;grid-template-columns:minmax(300px,360px) 1fr;gap:10px;align-items:stretch}
/* 2.139: la llista fa la mateixa alçada que la dreta (grups + botons) i té la seva barra: la pàgina no ha de baixar */
.cpv .lwrap{position:relative;min-height:380px}
.cpv .larts{position:absolute;inset:0;background:#fff;border:1px solid #9fb3d6;border-radius:4px;display:flex;flex-direction:column}
.cpv .larts .cos{min-height:0}
.cpv .tbotons a.buit{font-size:0}
.pmod{position:fixed;inset:0;background:rgba(0,0,0,.25);display:flex;align-items:center;justify-content:center;z-index:50}
.pmod>form{max-width:760px;width:calc(100% - 40px);box-shadow:0 8px 30px rgba(0,0,0,.35);border-radius:6px}
.pmod .edb{background:#fffaf0!important}
.cpv .larts input[type=search]{margin:4px;padding:4px 6px;font-size:14px}
.cpv .larts .cap,.cpv .larts .fil{display:grid;grid-template-columns:5em 1fr;gap:0}
.cpv .larts .cap{background:#e3e3e3;font-weight:700;border-bottom:1px solid #999}.cpv .larts .cap span,.cpv .larts .fil span{padding:2px 4px;border-right:1px solid #ddd}
.cpv .larts .cos{flex:1;overflow-y:auto}
.cpv .larts .fil{cursor:grab;border-bottom:1px solid #eee;font-size:13px;text-transform:uppercase}.cpv .larts .fil span:first-child{text-align:right}
.cpv .larts .fil[hidden]{display:none}.cpv .larts .fil.en{color:#e00000}.cpv .larts .fil:hover{background:#eef4ff}.cpv .larts .fil.sel{background:#1d56a5;color:#fff}
.cpv .larts .peu{display:flex;justify-content:space-between;align-items:center;padding:4px 8px;background:#fff3d6;border-top:1px solid #e6d58a;font-size:13px;font-weight:600}
.cpv .dreta{display:flex;flex-direction:column;gap:8px;max-width:640px}
.cpv .tgrups,.cpv .tbotons{display:grid;grid-template-columns:repeat(5,1fr);gap:0;border:2px solid #e07020;background:#fff}
.cpv .tbotons{border-color:#999}
.cpv .tgrups a,.cpv .tbotons a{min-height:60px;border:1px solid #bbb;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;padding:3px 2px;text-decoration:none;color:#111;
  font:700 12px/1.15 system-ui,sans-serif;text-transform:uppercase;text-align:center;overflow:hidden;background:#fff}
.cpv .tgrups a{justify-content:space-between}.cpv .tgrups a.on{background:#ffe3b0;outline:3px solid #e07020;outline-offset:-3px}
.cpv .tgrups img,.cpv .tbotons img{max-height:40px;max-width:90%;object-fit:contain}
.cpv .tbotons a.buit{color:#bbb;font-weight:400;justify-content:center;background:#faf8f2}
.cpv .tbotons a.sel{outline:3px solid #e09a00;outline-offset:-3px}.cpv .tbotons a.over{background:#dbe7fb;outline:3px dashed #1d56a5;outline-offset:-3px}
.cpv .tbotons small{font-size:10px;font-weight:400;color:#888;text-transform:none}
.cpv .pags{display:flex;gap:10px;align-items:center}
.cpv .peub{display:flex;gap:6px;justify-content:flex-end;background:#fff3d6;padding:4px;border-radius:4px}
.cpv .peub a,.cpv .peub button{display:flex;align-items:center;justify-content:center;width:70px;height:44px;background:#fff;border:1px solid #bbb;border-radius:4px;cursor:pointer;font-size:22px;text-decoration:none}
.cpv .tbotons a.pend{outline:3px solid #2e9d3a;outline-offset:-3px;background:#e3f4e1!important;color:#1b5e20!important;font-size:12px!important}
.cpv .peub button#bAcc{margin-right:auto;width:auto;padding:0 12px;gap:6px;font-size:15px;font-weight:600;color:#1b5e20}.cpv .peub button#bAcc:disabled{opacity:.35;cursor:default}
.cpv .avis{font-size:12px;color:#555;margin:0}.cpv .dreta{gap:4px!important}.cpv .peub a,.cpv .peub button{height:38px!important}
.finestra > .fcos > form.cbot{margin-bottom:4px;padding:3px 8px}
/* 2.176 (l'usuari: «la pantalla iconos ha de ser grande como el sitio que hay»): la dreta ocupa tot l'ample i, amb JS, l'alçada fins a baix;
   els 25 botons s'estiren per omplir-ho (5 files iguals) i la lletra creix amb ells */
.cpv .dreta{max-width:none;min-height:0}
/* 2.178 (l'usuari: «los códigos de los artículos un poco más anchos y la pantalla un poco más cuadrada») */
.cpv{grid-template-columns:minmax(330px,400px) minmax(0,1000px)}
.cpv .larts .cap,.cpv .larts .fil{grid-template-columns:7em 1fr}
/* 2.179 (l'usuari: «lo que sea submenú que esté rodeado de una línea verde») */
.cpv .tbotons a.subm{outline:3px solid #2e9d3a;outline-offset:-4px}
.cpv .tbotons{flex:1;min-height:300px;grid-template-rows:repeat(5,1fr)}
.cpv .tgrups a{min-height:56px}
.cpv .tbotons a{min-height:0;font-size:clamp(12px,1.05vw,17px)}.cpv .tbotons small{font-size:clamp(10px,.75vw,13px)}
.cpv .tbotons img{max-height:60%}
@media (max-width:1000px){.cpv{grid-template-columns:1fr;height:auto!important}.cpv .lwrap{height:320px}.cpv .tbotons{min-height:340px}}
</style>
<?php if ($pr): ?>
<div class="cpv">
 <div class="lwrap"><div class="larts">
  <input type="search" id="aCerca" placeholder="<?= h(t('Cercar article (codi o nom)')) ?>" autocomplete="off">
  <div class="cap"><span><?= h(t('Codi')) ?></span><span><?= h(t('Descripció')) ?></span></div>
  <div class="cos" id="aLlista"><?php foreach ($arts as $a) echo '<div class="fil' . (isset($enPant[(int)$a['art_cod']]) ? ' en' : '') . '" draggable="true" data-a="' . (int)$a['art_cod'] . '"><span>' . (int)$a['art_cod'] . '</span><span>' . h((string)$a['art_des']) . '</span></div>'; ?></div>
  <div class="peu"><label><input type="checkbox" id="modMenu"<?= $modMenu ? ' checked' : '' ?>> <?= h(t('Modificar Menú/Submenú')) ?></label><span><?= h(t('Total reg.')) ?> <?= count($arts) ?></span></div>
 </div></div>
 <div class="dreta">
  <div class="tgrups"><?php foreach ($grups as $x) { $im = $bmpUrl($x['g_bmp'] ?? '');
    echo '<a href="' . h($url(['g' => (int)$x['g_cod'], 'n' => 1, 'pos' => 0, 'sm' => 0])) . '"' . ((int)$x['g_cod'] === $g && !$sm ? ' class="on"' : '') . '>' . ($im ? '<img src="' . h($im) . '" alt="" onerror="this.remove()">' : '<span></span>') . '<span>' . h((string)$x['g_des']) . '</span></a>'; }
    if (!$grups) echo '<p class="mut" style="grid-column:1/-1;padding:8px">' . h(t('Encara no té grups: marca «Modificar Menú/Submenú».')) . '</p>'; ?></div>
  <?php if ($gr || $sm): ?>
  <div class="pags"><?php if ($sm) echo '<a href="' . h($url(['sm' => 0, 'n' => 1, 'pos' => 0])) . '">⤴ ' . h(t('Tornar al grup')) . '</a>'; if ($n > 1) echo '<a href="' . h($url(['n' => $n - 1, 'pos' => 0])) . '">◀</a>'; ?>
   <b><?= $sm ? h(t('Submenú') . ' ' . $sm . (($subms[$sm] ?? '') !== '' ? ' · ' . $subms[$sm] : '')) : h((string)$gr['g_des']) ?> · <?= h(t('Pàgina')) ?> <?= $n ?> / <?= $maxN ?></b>
   <a href="<?= h($url(['n' => $n + 1, 'pos' => 0])) ?>"><?= $n < $maxN ? '▶' : '➕ ' . h(t('Pàgina nova')) ?></a></div>
  <div class="tbotons" id="tBotons"><?php for ($i = 1; $i <= 25; $i++) { $c = $cel[$i] ?? null;
    $st = $c && !empty($c['tpv_col']) && isset(PANT_CSS[$c['tpv_col']]) ? 'color:' . PANT_CSS[$c['tpv_col']] . ';' : ''; if ($c && !(int)$c['tpv_bold']) $st .= 'font-weight:500;';
    $im = $c ? $bmpUrl($c['tpv_bmp'] ?? '') : '';
    // 2.174: el botó de submenú porta data-sm (l'adreça del submenú) per obrir-lo amb un clic
    echo '<a href="' . h($url(['pos' => $i])) . '" data-pos="' . $i . '"' . ($c && $c['tpv_pan'] ? ' data-sm="' . h($url(['sm' => (int)$c['tpv_pan'], 'n' => 1, 'pos' => 0])) . '"' : '') . ' class="' . ($c ? ($c['tpv_pan'] ? 'subm' : '') : 'buit') . ($i === $pos ? ' sel' : '') . '"' . ($st ? ' style="' . $st . '"' : '') . ' title="' . h($c ? trim(($c['tpv_art'] ? $c['tpv_art'] . ' · ' : '') . (string)($c['art_des'] ?? '')) : t('Buit')) . '">'
       . ($c ? ($im ? '<img src="' . h($im) . '" alt="" onerror="this.remove()">' : '') . '<span>' . h(implode(' ', array_filter([(string)$c['tpv_des'], (string)$c['tpv_des1'], (string)$c['tpv_des2']]))) . '</span>' . ($c['tpv_pan'] ? '<small>▸ ' . h(t('Submenú') . ' ' . $c['tpv_pan']) . '</small>' : '') : '+') . '</a>'; } ?></div>
  <p class="avis"><?= h(t('Clic a l\'article, clic a una casella buida (del grup o d\'un submenú) i ✔ Acceptar a baix: s\'hi posa (o arrossega\'l). Clic a un botó ▸ Submenú: s\'obre (l\'article triat es manté). Doble clic a un botó: la seva fitxa (submenú, colors, tarifa).')) ?></p>
  <?php if ($ed !== null): ?>
  <div class="pmod" onclick="if (event.target === this) location = <?= h(json_encode($url(['pos' => 0]))) ?>"><?php // 2.139: la fitxa del botó en una finestra a sobre ?>
  <?php // 2.139 (l'usuari, foto de la FITXA DE LA ICONA de FACWIN): codi de l'article + imatge; Descripció (3 línies); paperera; Color; Tarifa
        // («en blanc per operar amb totes les tarifes»); Submenú (el botó obre el submenú amb el codi del seu article, com FACWIN: Submenú 2101);
        // Icona Transparent (tpv_flat); Lletra Negreta; Imatge (tpv_bmp); ✓ desar.
        $ep = (string)($ed['tpv_pan'] ?? ''); $eim = $bmpUrl($ed['tpv_bmp'] ?? ''); ?>
  <form method="post" class="fbot"><?= $hid(['pos' => $pos, 'a' => 'boto', 'tornar' => 1]) ?>
   <div class="fbcap"><b><?= h(t('Botó')) ?> <?= $pos ?></b><a href="<?= h($url(['pos' => 0])) ?>" class="fbx" title="<?= h(t('Tancar')) ?>">✕</a></div>
   <div class="fbdal"><input type="number" name="art" value="<?= h((string)$ed['tpv_art']) ?>" min="1" required class="n" style="width:8em" placeholder="<?= h(t('Article')) ?>" title="<?= h(t('Codi de l\'article')) ?>">
    <span class="mut"><?= h((string)($ed['art_des'] ?? '')) ?></span>
    <?php // 2.182: la fitxa de l'article; en desar (o sortir) torna aquí, a la pantalla
    if (!empty($ed['tpv_art'])): ?><a href="articles.php?c=<?= (int)$ed['tpv_art'] ?>&amp;torna=<?= h(rawurlencode($url(['pos' => 0]))) ?>" title="<?= h(t('Obrir la fitxa de l\'article; en desar torna a la pantalla')) ?>">✎ <?= h(t('Fitxa de l\'article')) ?></a><?php endif; ?>
    <div class="fbimg"><?= $eim ? '<img src="' . h($eim) . '" alt="" onerror="this.remove()">' : '' ?></div></div>
   <fieldset class="fbcos">
    <div class="fbfila"><div><label><?= h(t('Descripció')) ?></label>
      <input type="text" name="d" maxlength="15" value="<?= h((string)$ed['tpv_des']) ?>" placeholder="<?= h(t('el nom de l\'article')) ?>">
      <input type="text" name="d1" maxlength="15" value="<?= h((string)$ed['tpv_des1']) ?>">
      <input type="text" name="d2" maxlength="15" value="<?= h((string)$ed['tpv_des2']) ?>"></div>
     </div>
    <div class="fbfila"><label><?= h(t('Color')) ?> <select name="col"><?php foreach (PANT_COLORS as $k => $v) echo '<option value="' . h($k) . '"' . ((string)$ed['tpv_col'] === $k ? ' selected' : '') . (isset(PANT_CSS[$k]) ? ' style="color:' . PANT_CSS[$k] . '"' : '') . '>' . h(t($v)) . '</option>'; ?></select></label></div>
    <div class="fbtar"><label><?= h(t('Tarifa')) ?> <select name="tar"><option value=""></option>
      <?php foreach ($tarifes as $k => $v) echo '<option value="' . $k . '"' . ($k === (int)($ed['tpv_tar'] ?? 0) ? ' selected' : '') . '>' . $k . ' · ' . h($v) . '</option>'; ?></select></label>
     <label class="k"><input type="checkbox" name="sub" value="1"<?= $ep !== '' ? ' checked' : '' ?>> <b><?= h(t('Submenú')) ?></b></label>
     <small><?= h(t('(En blanc per operar amb totes les tarifes)')) ?></small>
     <?php if ($ep !== ''): ?><a href="<?= h($url(['sm' => (int)$ep, 'n' => 1, 'pos' => 0])) ?>">▸ <?= h(t('Obrir el submenú')) ?> <?= h($ep) ?></a><?php endif; ?></div>
    <label class="k"><input type="checkbox" name="flat" value="1"<?= (int)($ed['tpv_flat'] ?? 0) ? ' checked' : '' ?>> <?= h(t('Icona Transparent')) ?></label>
    <label class="k"><input type="checkbox" name="bold" value="1"<?= (int)$ed['tpv_bold'] ? ' checked' : '' ?>> <?= h(t('Lletra Negreta')) ?></label>
    <label style="display:block;margin-top:6px"><?= h(t('Imatge')) ?><br><input type="text" name="bmp" maxlength="50" value="<?= h((string)($ed['tpv_bmp'] ?? '')) ?>" style="width:24em" placeholder="<?= h(t('nom de la imatge (p. ex. croissant.bmp)')) ?>" id="fbBmp">
     <?php // 2.183: triar la imatge a la galeria (Utilitats › Imatges dels botons) ?>
     <button type="button" id="fbTriaImg" style="margin-left:6px;padding:4px 10px;cursor:pointer">🖼 <?= h(t('Triar imatge')) ?></button></label>
    <div class="pmod" id="pImgs" hidden style="z-index:60" onclick="if (event.target === this) this.hidden = true"><div class="pinf" style="max-width:1000px;width:calc(100% - 40px);height:80vh;display:flex;flex-direction:column">
     <div class="fbcap"><b><?= h(t('Imatges dels botons')) ?></b><a href="#" class="fbx" onclick="document.getElementById('pImgs').hidden=true;return false">✕</a></div>
     <iframe id="fImgs" title="<?= h(t('Imatges dels botons')) ?>" style="flex:1;border:0;width:100%"></iframe></div></div>
    <script>
    (function () {
      var I = document.getElementById('fbBmp'), V = document.querySelector('.fbimg');
      function mostra() { var n = I.value.trim().split(/[\\/]/).pop().replace(/\.bmp$/i, '').normalize('NFC').toLowerCase(); V.innerHTML = n ? '<img src="../tpvweb/assets/bmp/' + encodeURIComponent(n) + '.png" alt="" onerror="this.remove()">' : ''; }
      I.addEventListener('input', mostra);
      document.getElementById('fbTriaImg').onclick = function () { var f = document.getElementById('fImgs'); if (!f.src) f.src = 'imatges.php?triar=1'; document.getElementById('pImgs').hidden = false; };
      window.f360TriaImatge = function (n) { I.value = n; mostra(); document.getElementById('pImgs').hidden = true; };
    })();
    </script>
   </fieldset>
   <?php // 2.180 (l'usuari: «cuando abrimos el icono del artículo, el aceptar y el borrar, abajo») ?>
   <div class="fbpeu"><button type="submit" title="<?= h(t('Desar el botó')) ?>"><?= icona_f('desar', 40) ?> <?= h(t('Acceptar')) ?></button>
    <?php if (isset($cel[$pos])): ?><button type="submit" name="a" value="boto_esb" formnovalidate title="<?= h(t('Treure aquest botó')) ?>" onclick="return confirm('<?= h(t('Treure aquest botó?')) ?>')"><?= icona_f('esborrar', 34) ?> <?= h(t('Esborrar')) ?></button><?php endif; ?></div>
  </form>
  <style>.fbot{background:#fffde8;border-radius:6px;padding:10px 16px;max-width:720px;width:calc(100% - 40px);font-size:14px}
   .fbcap{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px}.fbx{text-decoration:none;font-size:18px;color:#333}
   .fbdal{display:flex;align-items:center;gap:12px;margin-bottom:8px}.fbimg{width:88px;height:68px;border:1px solid #aaa;background:#fff;display:flex;align-items:center;justify-content:center;margin-left:auto}.fbimg img{max-width:84px;max-height:64px}
   .fbcos{border:1px solid #aaa;padding:8px 12px;margin:0}.fbfila{display:flex;gap:30px;align-items:flex-start;margin-bottom:8px}.fbfila input[type=text]{display:block;width:14em;margin-top:2px}
   .fbesb{width:76px;height:50px;background:#f3f3f3;border:1px solid #aaa;cursor:pointer}
   .fbtar{display:flex;flex-wrap:wrap;gap:4px 16px;align-items:center;border:1px solid #ccc;padding:6px 8px;margin:6px 0;max-width:420px}.fbtar small{flex-basis:100%;color:#1d56a5}
   .fbcos label.k{display:flex;align-items:center;gap:4px;margin:4px 0}
   .fbpeu{display:flex;justify-content:center;gap:16px;margin-top:10px}.fbpeu button{display:flex;align-items:center;justify-content:center;gap:8px;min-width:150px;height:50px;padding:0 14px;background:#f3f3f3;border:1px solid #aaa;cursor:pointer;font-size:16px;font-weight:600}</style>
  </div>
  <?php endif; endif; ?>
  <div class="peub"><button type="button" id="bAcc" disabled title="<?= h(t('Acceptar: posar l\'article a la casella marcada')) ?>"><?= icona_f('ok', 30) ?> <?= h(t('Acceptar')) ?></button><button type="button" id="bImp" title="<?= h(t('Imprimir tots els botons de la pantalla')) ?>"><?= icona_f('imprimir', 32) ?></button><button type="button" id="bOn" title="<?= h(t('Cercar un article: en quin menú és')) ?>"><?= icona_f('llistat', 32) ?></button><a href="inici.php" class="fsortir" title="<?= h(t('Sortir')) ?>"><?= icona_f('sortir', 32) ?></a></div>
 </div>
</div>
<form method="post" id="fDrop" hidden><?= $hid(['a' => 'boto', 'd' => '', 'd1' => '', 'd2' => '', 'col' => '', 'tornar' => 1]) ?><input type="hidden" name="pos"><input type="hidden" name="art"></form>
<script>
(function () {
  var L = document.getElementById('aLlista'), Q = document.getElementById('aCerca'), T = document.getElementById('tBotons'), F = document.getElementById('fDrop'), triat = null;
  Q.addEventListener('input', function () {   // cerca a la llista (codi o nom)
    var s = Q.value.trim().toUpperCase();
    L.querySelectorAll('.fil').forEach(function (f) { f.hidden = s !== '' && f.textContent.toUpperCase().indexOf(s) < 0; });
  });
  // 2.174 (l'usuari: «cuando clicamos un artículo y lo queremos dejar en la pantalla los submenús no se abren»):
  // l'article triat es recorda en canviar de grup / obrir un submenú (sessionStorage), i el botó de submenú l'obre amb un clic
  var CLAU = 'pant_triat_<?= (int)$p ?>';
  function marca(f) {
    if (triat) triat.classList.remove('sel'); triat = f; if (triat) triat.classList.add('sel');
    try { if (triat) sessionStorage.setItem(CLAU, triat.dataset.a); else sessionStorage.removeItem(CLAU); } catch (x) {}
  }
  try { var ga = sessionStorage.getItem(CLAU), gf = ga && L.querySelector('.fil[data-a="' + ga + '"]'); if (gf) { marca(gf); gf.scrollIntoView({ block: 'center' }); } } catch (x) {}
  L.addEventListener('click', function (e) {
    var f = e.target.closest('.fil'); if (!f) return;
    marca(triat === f ? null : f);
  });
  L.addEventListener('dragstart', function (e) { var f = e.target.closest('.fil'); if (f) { e.dataTransfer.setData('text/plain', f.dataset.a); e.dataTransfer.effectAllowed = 'copy'; } });
  function posa(pos, art) {
    var ocupada = T && T.querySelector('[data-pos="' + pos + '"]:not(.buit)');
    if (ocupada && !confirm(<?= json_encode(t('Aquesta casella ja té un botó. Canviar-lo per l\'article'), JSON_UNESCAPED_UNICODE) ?> + ' ' + art + '?')) return;
    // 2.139 (com FACWIN, foto de l'usuari): l'article ja és a la pantalla (en vermell) → «601 ja existent. Continuar?»
    var fl = L.querySelector('.fil[data-a="' + art + '"]');
    if (fl && fl.classList.contains('en') && !confirm(art + ' ' + <?= json_encode(t('ja existent. Continuar?'), JSON_UNESCAPED_UNICODE) ?>)) return;
    try { sessionStorage.removeItem(CLAU); } catch (x) {}   // posat: ja no queda triat
    F.pos.value = pos; F.art.value = art; F.submit();
  }
  if (T) {
    // 2.138 (l'usuari): clic = posar-hi l'article triat (o només marcar la casella); doble clic = la fitxa del botó
    // 2.174: botó de SUBMENÚ = un clic l'obre (amb article triat o sense, com a la caixa); doble clic = la seva fitxa
    var espera = null;
    T.addEventListener('click', function (e) {
      var a = e.target.closest('[data-pos]'); if (!a) return; e.preventDefault();
      if (a.dataset.sm) { if (espera) return; espera = setTimeout(function () { espera = null; location = a.dataset.sm; }, 300); return; }
      // 2.175 (l'usuari: «clicar artículo, ir a buscar un espacio libre, menú o submenú, clicamos un icono vacío y lo validamos con el aceptar icono verde abajo»):
      // amb article triat, el clic NOMÉS marca la casella (verda, amb el codi); es desa amb ✔ Acceptar
      if (triat) { pendent(a); return; }
      T.querySelectorAll('.sel').forEach(function (x) { x.classList.remove('sel'); }); a.classList.add('sel');
    });
    T.addEventListener('dblclick', function (e) {
      var a = e.target.closest('[data-pos]'); if (!a) return;
      if (a.dataset.sm) { clearTimeout(espera); espera = null; location = a.href; return; }
      if (!triat) location = a.href;
    });
    T.addEventListener('dragover', function (e) { var a = e.target.closest('[data-pos]'); if (!a) return; e.preventDefault(); T.querySelectorAll('.over').forEach(function (x) { x.classList.remove('over'); }); a.classList.add('over'); });
    T.addEventListener('dragleave', function (e) { var a = e.target.closest('[data-pos]'); if (a) a.classList.remove('over'); });
    T.addEventListener('drop', function (e) { var a = e.target.closest('[data-pos]'); if (!a) return; e.preventDefault(); var art = e.dataTransfer.getData('text/plain'); if (art) posa(a.dataset.pos, art); });
  }
  // 2.175: casella marcada pendent d'Acceptar
  var B = document.getElementById('bAcc'), pend = null, pendHtml = '';
  function treuPendent() { if (pend) { pend.classList.remove('pend'); pend.innerHTML = pendHtml; } pend = null; B.disabled = true; }
  function pendent(a) {
    if (pend === a) { treuPendent(); return; }   // un altre clic a la mateixa casella la desmarca
    treuPendent(); pend = a; pendHtml = a.innerHTML; a.classList.add('pend');
    var nom = triat.querySelector('span:last-child'); a.innerHTML = '<span>' + triat.dataset.a + ' ' + (nom ? nom.textContent : '') + '</span>';
    B.disabled = false; B.focus();
  }
  B.onclick = function () { if (pend && triat) posa(pend.dataset.pos, triat.dataset.a); };
  L.addEventListener('click', function () { if (!triat) treuPendent(); else if (pend) { var p = pend; treuPendent(); pendent(p); } });
  // 2.176: la pantalla de botons arriba fins a baix de la finestra (es recalcula en canviar-ne la mida)
  var CPV = document.querySelector('.cpv');
  function alcada() {
    if (!CPV || innerWidth <= 1000) return;
    var peu = document.querySelector('.barraestat, .estat, footer'), baix = peu ? peu.getBoundingClientRect().height : 28;
    CPV.style.height = Math.max(460, innerHeight - CPV.getBoundingClientRect().top - baix - 22) + 'px';
  }
  alcada(); addEventListener('resize', alcada);
  var obre = function (art) { window.open('pantalles_imp.php?p=<?= $p ?>' + (art ? '&art=' + art : ''), '_blank', 'width=900,height=900'); };
  document.getElementById('bImp').onclick = function () { obre(0); };   // tots els botons de la pantalla
  document.getElementById('bOn').onclick = function () {                // l'usuari: «la icona de cercar un article ens dirà en quin menú és»
    var a = triat ? triat.dataset.a : (prompt(<?= json_encode(t('Codi de l\'article (o tria\'l a la llista):'), JSON_UNESCAPED_UNICODE) ?>) || '').trim();
    if (/^\d+$/.test(a)) obre(a);
  };
  document.getElementById('modMenu').addEventListener('change', function () {   // Modificar Menú/Submenú: pantalles i grups
    var u = new URL(location.href); if (this.checked) u.searchParams.set('mm', '1'); else u.searchParams.delete('mm'); location = u.toString();
  });
})();
</script>
<?php endif; ?>
<?php if ($modMenu): ?>
<?php // 2.143: amb la pantalla oberta, «Modificar Menú/Submenú» en una finestra a sobre (abans es pintava damunt de la llista i dels botons) ?>
<?php if ($pr): ?><div class="pmod" onclick="if (event.target === this) location = <?= h(json_encode($url(['mm' => 0]))) ?>"><div class="pinf" style="max-width:700px"><div class="fbcap"><b><?= h(t('Modificar Menú/Submenú')) ?>: <?= h(t('pantalles i grups')) ?></b><a href="<?= h($url(['mm' => 0])) ?>" class="fbx" title="<?= h(t('Tancar')) ?>">✕</a></div>
<?php else: ?><h3 style="margin:14px 0 6px;color:#1d3f73"><?= h(t('Modificar Menú/Submenú')) ?>: <?= h(t('pantalles i grups')) ?></h3><?php endif; ?>
<div class="cpant" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
 <section><h3>1. <?= h(t('Pantalles')) ?></h3>
  <div class="ll"><?php foreach ($pants as $x) echo '<a href="pantalles.php?b=' . $b . '&amp;mm=1&amp;p=' . (int)$x['g_cod'] . '"' . ((int)$x['g_cod'] === $p ? ' class="on"' : '') . '><span>' . (int)$x['g_cod'] . ' · ' . h((string)$x['g_des']) . '</span><small>' . (int)$x['ng'] . ' ' . h(t('grups')) . ' · ' . (int)$x['nb'] . ' ' . h(t('botons')) . '</small></a>'; ?></div>
  <form method="post" class="inl"><?= $hid(['a' => 'pant_nova']) ?><input type="text" name="des" maxlength="30" placeholder="<?= h(t('Nova pantalla: nom')) ?>" required>
   <input type="number" name="cod" min="1" style="width:5em" placeholder="<?= h(t('Codi')) ?>" title="<?= h(t('Buit = el següent')) ?>">
   <select name="copia" title="<?= h(t('Copiar els grups i botons d\'una altra pantalla')) ?>"><option value=""><?= h(t('buida')) ?></option><?php foreach ($pants as $x) echo '<option value="' . (int)$x['g_cod'] . '">' . h(t('còpia de') . ' ' . $x['g_cod'] . ' ' . $x['g_des']) . '</option>'; ?></select>
   <button type="submit">➕ <?= h(t('Nova')) ?></button></form>
  <?php if ($pr): ?>
  <form method="post" class="inl"><?= $hid(['a' => 'pant_nom']) ?><input type="text" name="des" maxlength="30" value="<?= h((string)$pr['g_des']) ?>"><button type="submit"><?= h(t('Canviar el nom')) ?></button></form>
  <form method="post" class="inl" onsubmit="return confirm('<?= h(t('Esborrar la pantalla amb tots els seus grups i botons?')) ?>')"><?= $hid(['a' => 'pant_esb']) ?><button type="submit">🗑 <?= h(t('Esborrar la pantalla')) ?></button>
   <?php if ($u = pant_usos($p)) echo '<small class="mut">' . h(t('La fan servir') . ': ' . implode(', ', $u)) . '</small>'; ?></form>
  <?php endif; ?>
 </section>
 <section><h3>2. <?= h(t('Grups')) ?><?= $pr ? ' · ' . h((string)$pr['g_des']) : '' ?></h3>
  <?php if (!$pr): ?><p class="mut"><?= h(t('Tria una pantalla.')) ?></p><?php else: ?>
  <div class="ll"><?php foreach ($grups as $x) echo '<a href="' . h($url(['g' => (int)$x['g_cod'], 'n' => 1, 'pos' => 0, 'mm' => 1])) . '"' . ((int)$x['g_cod'] === $g ? ' class="on"' : '') . '><span>' . h((string)$x['g_des']) . '</span></a>';
   if (!$grups) echo '<p class="mut">' . h(t('Encara no té grups.')) . '</p>'; ?></div>
  <form method="post" class="inl"><?= $hid(['a' => 'grup_nou']) ?><input type="text" name="des" maxlength="25" placeholder="<?= h(t('Grup nou: nom')) ?>" required><button type="submit">➕</button></form>
  <?php if ($gr): ?>
  <form method="post" class="inl"><?= $hid(['a' => 'grup_nom']) ?><input type="text" name="des" maxlength="25" value="<?= h((string)$gr['g_des']) ?>"><button type="submit"><?= h(t('Nom')) ?></button></form>
  <form method="post" class="inl"><?= $hid(['a' => 'grup_mou']) ?><button type="submit" name="dir" value="-1">⬆ <?= h(t('Amunt')) ?></button><button type="submit" name="dir" value="1">⬇ <?= h(t('Avall')) ?></button></form>
  <form method="post" class="inl" onsubmit="return confirm('<?= h(t('Esborrar el grup amb tots els seus botons?')) ?>')"><?= $hid(['a' => 'grup_esb']) ?><button type="submit">🗑 <?= h(t('Esborrar el grup')) ?></button></form>
  <?php endif; endif; ?>
 </section>
</div>
<?php if ($pr): ?></div></div><?php endif; ?>
<?php endif; ?>
<?php finestra_fi(); foot();
