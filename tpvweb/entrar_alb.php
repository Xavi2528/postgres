<?php
// Funcions > MAGATZEM > ENTRAR ALBARANS (5.77, 19/12/2026): els albarans de l'Oficina per a la botiga; en tocar REBUT sumen a l'estoc. Tot el càlcul és a inc/entrar_alb.php.
require __DIR__ . '/inc/app.php'; require_login();
if (!previsio_oficina()) { header('Location: funciones.php'); exit; }
if (!puede(34)) { header('Location: funciones.php?no=34'); exit; }
require_once __DIR__ . '/inc/entrar_alb.php';
$any = (int)($_REQUEST['any'] ?? 0); $k = preg_replace('/[^A-Za-z0-9]/', '', (string)($_REQUEST['k'] ?? '')); $err = ''; $caj = (int)($_SESSION['func_caj'] ?? 0);
try {
    ea_taules();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (($_POST['acc'] ?? '') === 'desfer') { ea_desfer($any, $k); registre_tpv('alb_desfer', $any . ' ' . $k, $caj); $_SESSION['ea_ok'] = tr('Albarà desfet: torna a estar per rebre.'); }
        else {
            $nom = trim((string)(q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [$caj])['g_des'] ?? ''));
            $n = ea_rep($any, $k, (array)($_POST['q'] ?? []), (string)($_POST['quan'] ?? ''), $caj, $nom);
            registre_tpv('alb_rebut', $any . ' ' . $k . ' · ' . $n . ' linies a l\'estoc', $caj); $_SESSION['ea_ok'] = tr('Albarà rebut. Articles que han sumat a l\'estoc') . ': ' . $n;
        }
        header('Location: entrar_alb.php'); exit;
    }
} catch (RuntimeException $e) { $err = $e instanceof PDOException ? tr('No s\'ha pogut desar. Torna-ho a provar.') : $e->getMessage(); if ($e instanceof PDOException) error_log('tpvweb entrar_alb: ' . $e->getMessage()); }
  catch (Throwable $e) { error_log('tpvweb entrar_alb: ' . $e->getMessage()); $err = tr('No s\'ha pogut desar. Torna-ho a provar.'); }
$ok = (string)($_SESSION['ea_ok'] ?? ''); unset($_SESSION['ea_ok']);
$nq = fn($v): string => rtrim(rtrim(number_format((float)$v, 3, ',', ''), '0'), ',');
$dia = fn($d): string => date('d/m/Y', strtotime((string)$d));
$cab = null; $ls = []; $reb = null; $llista = []; $noD = ''; $ini = null;
try {
    $ini = ea_inici();
    if ($k !== '') $cab = ea_cab($any, $k);
    if ($cab) { $reb = ea_rebut($any, $k); if ($reb) { $ls = ea_rebut_linies($any, $k); $noD = ea_no_desfer($reb, $ls); } else $ls = ea_linies($cab); }
    else $llista = ea_llista();
} catch (Throwable $e) { error_log('tpvweb entrar_alb: ' . $e->getMessage()); $err = $err ?: tr('No es poden llegir els albarans.'); }
require_once __DIR__ . '/inc/ajustes.php'; $sense = empty(ajustes()['stock']);
$cpt = !$reb ? array_filter($ls, fn($l) => $l['st'] && $l['cpt'] && !$l['val']) : [];
head(tr('ENTRAR ALBARANS'), 'funciones.php', true, true);
?>
<style>
main.wide{max-width:1000px;margin:0 auto;padding:10px 12px 30px;color:#000;font:18px system-ui,sans-serif}
.cp{position:sticky;top:0;z-index:3;display:flex;justify-content:space-between;align-items:center;gap:10px;background:#e8d6b8;border:2px solid #8a5a1f;border-radius:12px;padding:8px 14px;margin-bottom:12px}.cp b{font-size:22px}
.cp a{color:#000;background:#ffd6d1;border:2px solid #b3261e;border-radius:10px;padding:12px 20px;font-weight:800;text-decoration:none;white-space:nowrap}
.av1,.ok1,.er1{padding:12px 14px;border-radius:10px;margin:10px 0;font-weight:700;background:#ffe6c7;border:2px solid #e07b00}.ok1{background:#c8e6c9;border-color:#2e7d32}.er1{background:#ffcdd2;border-color:#c62828}
.alb{display:flex;align-items:center;gap:14px;min-height:78px;padding:10px 16px;margin:10px 0;border:2px solid #e07b00;border-radius:14px;background:#ffd8a8;color:#000;text-decoration:none}.alb.fet{background:#c8e6c9;border-color:#2e7d32}
.alb b{font-size:22px}.alb span{flex:1}.alb small{display:block;font-size:16px}.alb i{font-style:normal;font-weight:800}
.tl{width:100%;border-collapse:collapse;background:#fff}.tl th{background:#fbe7a6;text-align:left;padding:8px;border:1px solid #c9b28a}.tl td{padding:6px 8px;border:1px solid #d5c7ac;font-size:19px}.tl .n{text-align:right;white-space:nowrap;width:1%}
.tl input{width:110px;height:52px;font:800 24px system-ui;text-align:right;border:2px solid #8a5a1f;border-radius:8px;color:#000;padding:0 8px}.tl small{display:block;font-size:14px}.tl tr.df td{background:#ffe6c7}
.bt1{flex:1 1 260px;min-height:84px;border:3px solid #2e7d32;border-radius:14px;background:#c8e6c9;color:#000;font:800 24px system-ui;cursor:pointer;padding:8px}.bt1.des{background:#f3e3cf;border-color:#8a5a1f;flex:none;min-height:60px;font-size:19px;padding:8px 24px}.bts{display:flex;flex-wrap:wrap;gap:14px;margin:16px 0}
</style>
<div class="cp"><b>🚚 <?= h(tr('ENTRAR ALBARANS')) ?></b><a class="bsurt" href="<?= $cab ? 'entrar_alb.php' : 'magatzem.php' ?>">🚪 <?= h(tr('SORTIR')) ?></a></div>
<?php
if ($err !== '') echo '<div class="er1" role="alert">' . h($err) . '</div>'; if ($ok !== '') echo '<div class="ok1" role="status">✔ ' . h($ok) . '</div>';
if ($sense) echo '<div class="av1">⚠ ' . h(tr('Control Stock no està activat a la fitxa Empresa: l\'albarà queda com a rebut, però no suma a l\'estoc.')) . '</div>';
if (!$cab) {
    foreach ($llista as $a) { $f = !empty($a['hora']);
        echo '<a class="alb' . ($f ? ' fet' : '') . '" href="entrar_alb.php?any=' . (int)$a['any'] . '&amp;k=' . h(rawurlencode((string)$a['alb_clave'])) . '"><b>' . h($a['alb_serie'] . '-' . $a['alb_num']) . '</b><span><b>' . h($dia($a['alb_fec'])) . '</b>'
           . (trim((string)$a['alb_via']) !== '' ? ' · ' . h(tr('Viatge') . ' ' . $a['alb_via']) : '') . '<small>' . (int)$a['n'] . ' ' . h(tr('línies')) . (trim((string)$a['alb_ref']) !== '' ? ' · ' . h($a['alb_ref']) : '') . '</small></span><i>'
           . ($f ? '✔ ' . h(tr('REBUT') . ' ' . date('d/m H:i', strtotime((string)$a['hora']))) . '<small>' . h((string)$a['treb_nom']) . '</small>' : h(tr('PER REBRE')) . ' ▸') . '</i></a>'; }
    if ($ini === null && $err === '') echo '<div class="av1">' . h(tr('Primer cal regularitzar l\'estoc d\'aquesta botiga. Els albarans surten a partir del dia del primer recompte.')) . '</div>';
    elseif (!$llista && $err === '') echo '<div class="av1">' . h(tr('No hi ha cap albarà de l\'Oficina en els últims 7 dies.')) . '</div>';
} elseif ($reb) {
    echo '<div class="ok1">✔ ' . h($cab['alb_serie'] . '-' . $cab['alb_num'] . ' · ' . $dia($cab['alb_fec']) . ' · ' . tr('REBUT') . ' ' . date('d/m/Y H:i', strtotime((string)$reb['hora'])) . ' · ' . $reb['treb_nom']) . '</div>'
       . '<table class="tl"><tr><th>' . h(tr('Article')) . '</th><th>' . h(tr('Albarà')) . '</th><th>' . h(tr('Ha arribat')) . '</th><th>' . h(tr('Suma')) . '</th></tr>';
    foreach ($ls as $l) echo '<tr' . (abs((float)$l['can'] - (float)$l['reb']) > 0.00005 ? ' class="df"' : '') . '><td>' . h($l['art'] . ' ' . $l['des']) . '</td><td class="n">' . $nq($l['can']) . '</td><td class="n">' . $nq($l['reb']) . '</td><td class="n">' . ((float)$l['suma'] != 0.0 ? $nq($l['suma']) : '—') . '</td></tr>';
    echo '</table>';
    if ($noD !== '') echo '<div class="av1">' . h($noD) . '</div>';
    else echo '<form method="post" data-no-pregunta onsubmit="return confirm(\'' . h(addslashes(tr('Desfer aquest albarà? El que havia sumat es treu de l\'estoc.'))) . '\')"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="any" value="' . $any . '"><input type="hidden" name="k" value="' . h($k) . '"><input type="hidden" name="acc" value="desfer"><div class="bts"><button class="bt1 des">↩ ' . h(tr('DESFER')) . '</button></div></form>';
} else {
    $vals = $_SERVER['REQUEST_METHOD'] === 'POST' ? (array)($_POST['q'] ?? []) : [];
    echo '<p><b style="font-size:22px">' . h($cab['alb_serie'] . '-' . $cab['alb_num'] . ' · ' . $dia($cab['alb_fec'])) . '</b> · ' . h(tr('Si falta alguna cosa, canvia la quantitat que ha arribat.')) . '</p>'
       . '<form method="post" autocomplete="off" id="fr"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="any" value="' . $any . '"><input type="hidden" name="k" value="' . h($k) . '">'
       . '<table class="tl"><tr><th>' . h(tr('Article')) . '</th><th>' . h(tr('Albarà')) . '</th><th>' . h(tr('Ha arribat')) . '</th></tr>';
    foreach ($ls as $l) { $nota = !$l['st'] ? ($sense ? '' : tr('Sense Control Stock: no suma')) : ($l['val'] ? tr('Ja es va sumar amb VALORACIO FULLA: no suma') : ($l['cpt'] ? '⚠ ' . tr('Ja comptat') : ''));
        echo '<tr><td>' . h($l['art'] . ' ' . $l['des']) . ($nota !== '' ? '<small>' . h($nota) . '</small>' : '') . '</td><td class="n">' . $nq($l['can']) . '</td><td class="n"><input type="text" inputmode="decimal" name="q[' . $l['num'] . ']" value="' . h((string)($vals[$l['num']] ?? $nq($l['can']))) . '" aria-label="' . h($l['des']) . '" onfocus="this.select()"></td></tr>'; }
    echo '</table>';
    if ($cpt) echo '<div class="av1">⚠ ' . h(tr('D\'aquest albarà ja s\'han comptat articles') . ' (' . count($cpt) . '). ' . tr('Quan va arribar el gènere?')) . '</div><div class="bts"><button class="bt1" name="quan" value="A">✔ ' . h(tr('REBUT')) . '<br><small>' . h(tr('Va arribar ABANS de comptar: els comptats no sumen')) . '</small></button><button class="bt1" name="quan" value="D">✔ ' . h(tr('REBUT')) . '<br><small>' . h(tr('Va arribar DESPRÉS de comptar: sumen tots')) . '</small></button></div>';
    elseif ($ls) echo '<div class="bts"><button class="bt1">✔ ' . h(tr('REBUT')) . '</button></div>';
    echo '</form><script>document.getElementById("fr").addEventListener("keydown", function (e) { if (e.key !== "Enter" || e.target.tagName !== "INPUT") return; e.preventDefault(); var c = [].slice.call(this.querySelectorAll("input[type=text]")), n = c[c.indexOf(e.target) + 1]; if (n) n.focus(); else e.target.blur(); });'
       . 'document.getElementById("fr").addEventListener("submit", function (e) { if (this.dataset.ja) { e.preventDefault(); return; } this.dataset.ja = "1"; });</script>';
}
foot();
