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
$b = (int)($_GET['b'] ?? $_POST['b'] ?? 0);
$bots = []; try { foreach (q('SELECT em_cod, em_nom, em_pant FROM t49ten ORDER BY em_cod') as $r) $bots[(int)$r['em_cod']] = $r; } catch (Throwable $e) {}
if ($b && !isset($bots[$b])) $b = 0;
if ($b && !$p && !isset($_POST['a'])) $p = (int)($bots[$b]['em_pant'] ?? 0);
$url = function (array $x = []) use (&$p, &$g, &$n, &$b): string { return 'pantalles.php?' . http_build_query(array_merge(['b' => $b, 'p' => $p, 'g' => $g, 'n' => $n], $x)); };   // amb el grup actual (es tria més avall)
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
            db()->commit(); header('Location: pantalles.php?b=' . $b . '&p=' . $c . '&ok=1'); exit;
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
            registre('pantalla_esborrar', (string)$p); db()->commit(); header('Location: pantalles.php?b=' . $b . '&ok=1'); exit;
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
            db()->commit(); header('Location: pantalles.php?b=' . $b . '&p=' . $p . '&ok=1'); exit;
        }
        elseif ($a === 'boto' || $a === 'boto_esb') {   // BOTÓ d'una casella del grup (pàgina n, posició pos)
            $pos = (int)($_POST['pos'] ?? 0); if (!$g || $pos < 1 || $pos > 25) throw new RuntimeException(t('Posició no vàlida.'));
            $wh = "num = ? AND tpv_tip = 'C' AND tpv_cai = ? AND tpv_nump = ? AND tpv_pos = ?"; $wp = [$p, $g, $n, $pos];
            if ($a === 'boto_esb') ex("DELETE FROM t15cp WHERE $wh", $wp);
            else {
                $art = (int)($_POST['art'] ?? 0); $ar = $art ? q1('SELECT art_cod, art_des FROM articles WHERE art_cod = ?', [$art]) : null;
                if (!$ar) throw new RuntimeException(t("L'article no existeix.") . ($art ? " ($art)" : ''));
                $d = trim((string)($_POST['d'] ?? '')); if ($d === '') $d = mb_substr((string)$ar['art_des'], 0, 15);   // sense text: el nom de l'article
                $col = (string)($_POST['col'] ?? ''); if (!isset(PANT_COLORS[$col])) $col = '';
                $v = [$art, mb_substr($d, 0, 15), mb_substr(trim((string)($_POST['d1'] ?? '')), 0, 15) ?: null, mb_substr(trim((string)($_POST['d2'] ?? '')), 0, 15) ?: null, $col ?: null, !empty($_POST['bold']) ? 1 : 0];
                if (q1("SELECT 1 x FROM t15cp WHERE $wh", $wp)) ex("UPDATE t15cp SET tpv_art = ?, tpv_des = ?, tpv_des1 = ?, tpv_des2 = ?, tpv_col = ?, tpv_bold = ? WHERE $wh", array_merge($v, $wp));
                else ex("INSERT INTO t15cp (tpv_art, tpv_des, tpv_des1, tpv_des2, tpv_col, tpv_bold, num, tpv_tip, tpv_cai, tpv_nump, tpv_pos) VALUES (?,?,?,?,?,?,?, 'C', ?, ?, ?)", array_merge($v, $wp));
            }
            db()->commit(); header('Location: ' . $url(['pos' => $a === 'boto_esb' ? 0 : $pos, 'ok' => 1])); exit;
        }
        db()->commit(); header('Location: ' . $url(['ok' => 1])); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb pantalles: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}

$pants = []; try { $pants = q('SELECT p.g_cod, p.g_des, (SELECT COUNT(*) FROM t15gp g WHERE g.num = p.g_cod) ng, (SELECT COUNT(*) FROM t15cp c WHERE c.num = p.g_cod) nb FROM t15pant p ORDER BY p.g_cod'); } catch (Throwable $e) { $err = $err ?: motivo_bd($e); }
$pr = null; foreach ($pants as $x) if ((int)$x['g_cod'] === $p) $pr = $x;
$grups = $pr ? q('SELECT g_cod, g_des, g_pos FROM t15gp WHERE num = ? ORDER BY g_pos, g_cod', [$p]) : [];
if ($pr && !$g && $grups) $g = (int)$grups[0]['g_cod'];
$gr = null; foreach ($grups as $x) if ((int)$x['g_cod'] === $g) $gr = $x;
$cel = []; $maxN = 1;
if ($gr) {
    foreach (q("SELECT c.*, a.art_des FROM t15cp c LEFT JOIN articles a ON a.art_cod = c.tpv_art WHERE c.num = ? AND c.tpv_tip = 'C' AND c.tpv_cai = ? AND c.tpv_nump = ?", [$p, $g, $n]) as $r) $cel[(int)$r['tpv_pos']] = $r;
    $maxN = max($n, (int)(q1("SELECT MAX(tpv_nump) m FROM t15cp WHERE num = ? AND tpv_tip = 'C' AND tpv_cai = ?", [$p, $g])['m'] ?? 1));
}
$ed = $pos ? ($cel[$pos] ?? ['tpv_art' => '', 'tpv_des' => '', 'tpv_des1' => '', 'tpv_des2' => '', 'tpv_col' => '', 'tpv_bold' => 0, 'art_des' => '']) : null;
$csrf = '<input type="hidden" name="csrf" value="' . h(csrf()) . '">';
$hid = function (array $x = []) use ($csrf, &$p, &$g, &$n, &$b): string {
    $o = $csrf; foreach (array_merge(['b' => $b, 'p' => $p, 'g' => $g, 'n' => $n], $x) as $k => $v) $o .= '<input type="hidden" name="' . h((string)$k) . '" value="' . h((string)$v) . '">'; return $o; };
head('Configuració Pantalles');
finestra('Configuració Pantalles', 'eines', [['sortir', 'Sortir', 'href:inici.php']]);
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
 <?php if ($b): ?><span><?= h(t('Pantalla de la botiga')) ?>: <b><?php $pn = ''; foreach ($pants as $x) if ((int)$x['g_cod'] === $bp) $pn = $x['g_cod'] . ' · ' . $x['g_des']; echo h($pn ?: t('cap')); ?></b></span><?php endif; ?>
</form>
<?php if ($b && $pr && $p !== $bp): ?>
<form method="post" class="cbot"><?= $hid(['a' => 'bot_pant']) ?><span class="mut"><?= h(t('Estàs veient la pantalla')) ?> <?= $p ?> · <?= h((string)$pr['g_des']) ?>.</span>
 <button type="submit" onclick="return confirm('<?= h(t('Posar aquesta pantalla a la botiga?')) ?>')">✔ <?= h(t('Posar-la a la botiga')) ?> <?= $b ?></button></form>
<?php endif; ?>
<style>.cbot{display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;margin:0 0 8px;padding:6px 8px;background:#fff;border:1px solid var(--line,#c5d0e0);border-radius:6px}.cbot select{font-size:15px;padding:3px 6px;min-width:22em}</style>
<?php if ($msg) echo '<p class="ok" role="status">✔ ' . h($msg) . '</p>'; if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>'; ?>
<div class="cpant">
 <section><h3>1. <?= h(t('Pantalles')) ?></h3>
  <div class="ll"><?php foreach ($pants as $x) echo '<a href="pantalles.php?b=' . $b . '&amp;p=' . (int)$x['g_cod'] . '"' . ((int)$x['g_cod'] === $p ? ' class="on"' : '') . '><span>' . (int)$x['g_cod'] . ' · ' . h((string)$x['g_des']) . '</span><small>' . (int)$x['ng'] . ' ' . h(t('grups')) . ' · ' . (int)$x['nb'] . ' ' . h(t('botons')) . '</small></a>'; ?></div>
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
  <div class="ll"><?php foreach ($grups as $x) echo '<a href="' . h($url(['g' => (int)$x['g_cod'], 'n' => 1, 'pos' => 0])) . '"' . ((int)$x['g_cod'] === $g ? ' class="on"' : '') . '><span>' . h((string)$x['g_des']) . '</span></a>';
   if (!$grups) echo '<p class="mut">' . h(t('Encara no té grups.')) . '</p>'; ?></div>
  <form method="post" class="inl"><?= $hid(['a' => 'grup_nou']) ?><input type="text" name="des" maxlength="25" placeholder="<?= h(t('Grup nou: nom')) ?>" required><button type="submit">➕</button></form>
  <?php if ($gr): ?>
  <form method="post" class="inl"><?= $hid(['a' => 'grup_nom']) ?><input type="text" name="des" maxlength="25" value="<?= h((string)$gr['g_des']) ?>"><button type="submit"><?= h(t('Nom')) ?></button></form>
  <form method="post" class="inl"><?= $hid(['a' => 'grup_mou']) ?><button type="submit" name="dir" value="-1">⬆ <?= h(t('Amunt')) ?></button><button type="submit" name="dir" value="1">⬇ <?= h(t('Avall')) ?></button></form>
  <form method="post" class="inl" onsubmit="return confirm('<?= h(t('Esborrar el grup amb tots els seus botons?')) ?>')"><?= $hid(['a' => 'grup_esb']) ?><button type="submit">🗑 <?= h(t('Esborrar el grup')) ?></button></form>
  <?php endif; endif; ?>
 </section>
 <section><h3>3. <?= h(t('Botons')) ?><?= $gr ? ' · ' . h((string)$gr['g_des']) : '' ?></h3>
  <?php if (!$gr): ?><p class="mut"><?= h(t('Tria un grup.')) ?></p><?php else: ?>
  <div class="pags"><?php if ($n > 1) echo '<a href="' . h($url(['n' => $n - 1, 'pos' => 0])) . '">◀</a>'; ?><b><?= h(t('Pàgina')) ?> <?= $n ?> / <?= $maxN ?></b>
   <a href="<?= h($url(['n' => $n + 1, 'pos' => 0])) ?>"><?= $n < $maxN ? '▶' : '➕ ' . h(t('Pàgina nova')) ?></a><small class="mut"><?= h(t('Toca una casella per posar-hi o canviar-ne el botó.')) ?></small></div>
  <div class="graella"><?php for ($i = 1; $i <= 25; $i++) { $c = $cel[$i] ?? null;
    $st = $c && !empty($c['tpv_col']) && isset(PANT_CSS[$c['tpv_col']]) ? 'color:' . PANT_CSS[$c['tpv_col']] . ';' : ''; if ($c && (int)$c['tpv_bold']) $st .= 'font-weight:700';
    echo '<a href="' . h($url(['pos' => $i])) . '" class="' . ($c ? '' : 'buit') . ($i === $pos ? ' sel' : '') . '"' . ($st ? ' style="' . $st . '"' : '') . '>'
       . ($c ? h(implode(' ', array_filter([(string)$c['tpv_des'], (string)$c['tpv_des1'], (string)$c['tpv_des2']]))) . '<small>' . ($c['tpv_art'] ? (int)$c['tpv_art'] : ($c['tpv_pan'] ? t('subpantalla') : '')) . '</small>' : '+') . '</a>'; } ?></div>
  <?php if ($ed !== null): ?>
  <form method="post" class="edb"><?= $hid(['pos' => $pos]) ?>
   <b><?= h(t('Botó')) ?> <?= $pos ?><?= $ed['art_des'] ? ' · ' . h((string)$ed['art_des']) : '' ?></b>
   <div class="fila"><label><?= h(t('Article (codi)')) ?><input type="number" name="art" value="<?= h((string)$ed['tpv_art']) ?>" required min="1" style="width:7em"></label>
    <label><?= h(t('Text 1')) ?><input type="text" name="d" maxlength="15" value="<?= h((string)$ed['tpv_des']) ?>" placeholder="<?= h(t('el nom de l\'article')) ?>"></label>
    <label><?= h(t('Text 2')) ?><input type="text" name="d1" maxlength="15" value="<?= h((string)$ed['tpv_des1']) ?>"></label>
    <label><?= h(t('Text 3')) ?><input type="text" name="d2" maxlength="15" value="<?= h((string)$ed['tpv_des2']) ?>"></label></div>
   <div class="fila"><label><?= h(t('Color')) ?><select name="col"><?php foreach (PANT_COLORS as $k => $v) echo '<option value="' . h($k) . '"' . ((string)$ed['tpv_col'] === $k ? ' selected' : '') . '>' . h(t($v)) . '</option>'; ?></select></label>
    <label style="flex-direction:row;align-items:center;gap:4px"><input type="checkbox" name="bold" value="1"<?= (int)$ed['tpv_bold'] ? ' checked' : '' ?>> <?= h(t('Negreta')) ?></label>
    <button type="submit" name="a" value="boto">✔ <?= h(t('Desar el botó')) ?></button>
    <?php if (isset($cel[$pos])): ?><button type="submit" name="a" value="boto_esb" formnovalidate onclick="return confirm('<?= h(t('Treure aquest botó?')) ?>')">🗑 <?= h(t('Treure')) ?></button><?php endif; ?>
    <a href="<?= h($url(['pos' => 0])) ?>"><?= h(t('Tancar')) ?></a></div>
  </form>
  <?php endif; endif; ?>
 </section>
</div>
<?php finestra_fi(); foot();
